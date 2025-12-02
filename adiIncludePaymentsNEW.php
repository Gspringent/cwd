<?php

// require_once 'Swift-4.2.2/lib/swift_required.php';
require_once 'swiftmailer-5.x/lib/swift_required.php';
require_once 'adiIncludeEmails.php';

require_once 'vendor/autoload.php';
//require_once 'constants/SampleCodeConstants.php';
use net\authorize\api\contract\v1 as AnetAPI;
use net\authorize\api\controller as AnetController;
use net\authorize\api\constants\ANetEnvironment;
use net\authorize\api\controller\CreateTransactionController;

define("AUTHORIZENET_LOG_FILE", "phplog");

/*
require_once 'vendor/autoload.php';
//require_once 'constants/SampleCodeConstants.php';
//require_once 'config.php';
use net\authorize\api\contract\v1 as AnetAPI;
use net\authorize\api\controller as AnetController;
use net\authorize\api\constants\ANetEnvironment;
use net\authorize\api\controller\CreateTransactionController;
//use net\authorize\api\contract\v1 as AnetAPI;
*/
global $creditcarddebug;
$creditcarddebug = false;



/*
	This include file provides the functions that post payments to the system.
*/		


// $arrayEcho = array($pmtOrd, $pmtType, $pmtAmt, $pmtNew, $pmtNum, $pmtHold, $pmtAuth, 
//		$pmtLast4, $pmtTime, $autodeliver);
// echo print_r($arrayEcho, true);
	
/* 
	GetLastTransaction() returns text of 'None' if none found, text of error if one
	 occurred, or array containing the transaction data for any matching, unvoided
	 transactions for order number. Has options to limit to a specific transaction 
	 type, only transactions processed today (based upon Pacific time), and only
	 transactions of at least a specified amount.
	 
	ProcessCardTransaction() sends the pre-auth/capture/void/credit/sale to Authorize.net. 
	 It returns an array of variables.
	   
	PostPayment() posts payment to system, updating all related tables.
	 Routine assumes that online payment has already been accepted/charged, so all tests
	 for zero amount, cancelled order, etc., should be performed BEFORE calling.
	 It returns a string with an error message, 'success' if OK, or 'bademail' if
	 the post is successful but the email fails.

	LOGIC REGARDING RECORDING OF CC TRANSACTIONS
	Table pfp_data has been restructured to remove pfp_corp (no longer used) and to 
		add pfp_user. pfp_user will be populated with user name or IP address which
		was previously (but not reliably) found in the request and/or return.
	A new record is inserted into pfp_data at the beginning of the process instead
		of at the end. pfp_request will be set to text of any error that occurs
		before the transaction is submitted, causing it to be aborted.
	The request data will only be saved to pfp_data if the transaction is a Void OR
		if the transaction fails.  All reqest data is cleaned of any sensitive data.  
	If a successful void, only [Transaction_ID] and [Authorization_Code] are saved
		because these are needed for determining what transaction was voided.
	For unsuccessful transactions, those 2 fields and the error codes and messages
		are saved.  Additionally, an email is sent to Bruce containing the entire
		request and return, including sensitive info.
		
	IF MULTIPLE PAYMENTS NEED TO BE APPLIED, THEY MUST BE SENT AS SEPARATE CALLS.  
	ENTIRE AMOUNT WILL BE POSTED TO THE ORDER ID PROVIDED.
		
	For new orders, the "Entered" history record should already be added.  A separate
	history record will be added here for the payment.  $pmtNew is still needed so that
	correct type of email will be sent.
	
	Any old transaction info (ck number, V number, etc.) in the order record will be 
	overwritten with any new info provided in the params.
		
	Inputs:
		$pmtOrd		= ord_id of order
		$pmtType 	= payment type (Check, Credit Card, etc.)
		$pmtAmt		= payment amount (Should be positive.)
		$pmtNew		= "New" or "Old" (New order is being entered now or was previously entered.)  
					  (Determines what kind of email is sent.)
		$pmtNum		= Check, money order or cash receipt number OR Credit Card/PayPal transaction ID.
		$pmtHold	= For card transactions, "Hold" or "Charge".  Default is "Charge".
		$pmtAuth	= Charge/hold authorization number.
		$pmtLast4	= Last 4 of card number.
		
	Returns "success" if successful or, if error, message formatted for alert box.
	
	PRIOR DATABASE CONNECTION IS ASSUMED
	
	2024-08-08 - Replaced ADI emails with new ones.
	
*/

/*
	PAYEEZY TRANSACTION CODES
	00 = Purchase
	01 = Pre-Authorization
	02 = Pre-Authorization Completion
	03 = Forced Post
	04 = Refund
	05 = Pre-Authorization Only
	07 = PayPal Order
	13 = Void
	32 = Tagged Pre-Authorization Completion
	33 = Tagged Void
	34 = Tagged Refund
*/

// These are the ones shown to customers.
// THIS GROUP WILL NOT APPEAR IN PAYEEZY TRANSACTION RECORDS!
$CardErrors1 = array(
	"22" => "Invalid Credit Card Number",
	"25" => "Invalid Expiration Date",
	"26" => "Invalid Amount",
	"27" => "Invalid Card Holder",
	"68" => "Restricted Card Number",
	"302"=> "Insufficient Funds",
	
// THIS GROUP IS FOR CUSTOM FRAUD FILTERS SET UP BY ResaleDocPro (IF EVER DONE).
	"F1" => "Address check failed.  Fraud suspected.",
	"F2" => "Card/Check Number check failed.  Fraud suspected.",
	"F3" => "Country check failed.  Fraud suspected.",
	"F4" => "Customer Reference check failed.  Fraud suspected.",
	"F5" => "Email Address check failed.  Fraud suspected.",
	"F6" => "IP Address check failed.  Fraud suspected."	
);

// These will show to customer only as "Processing error."	
// THIS GROUP WILL NOT APPEAR IN PAYEEZY TRANSACTION RECORDS!
$CardErrors2 = array(
	"28" => "Invalid Authorization Number",
	"31" => "Invalid Verification String",
	"32" => "Invalid Transaction Code",
	"57" => "Invalid Reference Number",
	"58" => "Invalid AVS String",  // The length of the AVS String has exceeded the max. 40 characters
	"60" => "Invalid Customer Reference Number",
	"63" => "Invalid Duplicate",
	"64" => "Invalid Refund",
	"69" => "Invalid Transaction Tag",
	"72" => "Data within the transaction is incorrect.",
	"93" => "Invalid authorization number entered on a pre-auth completion.",
	
// THIS GROUP INDICATES A PROBLEM WITH MERCHANT CONFIGURATION AT THE FINANCIAL INSTITUTION.
	"11" => "Invalid Sequence Number",
	"12" => "Message Timed-out at Host",
	"21" => "BCE Function Error",
	"23" => "Invalid Response from First Data",
	"30" => "Invalid Date From Host",
	
// THIS GROUP INDICATES A PROBLEM WITH PAYEEZY GATEWAY OR MERCHANT CONFIGURATION.
	"10" => "Invalid Transaction Description",
	"14" => "Invalid Gateway ID",
	"15" => "Invalid Transaction Number",
	"16" => "Connection Inactive",
	"17" => "Unmatched Transaction",
	"18" => "Invalid Reversal Response",
	"19" => "Unable to Send Socket Transaction",
	"20" => "Unable to Write Transaction to File",
	"24" => "Unable to Void Transaction",
	"37" => "Payment Type Not Supported By Merchant",
	"40" => "Unable to Connect",
	"41" => "Unable to Send Logon",
	"42" => "Unable to Send Transaction",
	"43" => "Invalid Logon",
	"52" => "Terminal Not Activated",
	"53" => "Terminal/Gateway Mismatch",
	"54" => "Invalid Processing Center",
	"55" => "No Processors Available",
	"56" => "Database Unavailable",
	"61" => "Socket Error",
	"62" => "Host Not Ready",
	
// THIS GROUP ARE "FINAL STATE" CODES.  CONTACT FIRST DATA.
	"08" => "CVV2/CID/CVC2 data not verified.",
	"44" => "Address not verified.",
	"70" => "Transaction placed in queue.",
	"73" => "Transaction received from bank.",
	"76" => "Reversal pending.",
	"77" => "Reversal complete.",
	"79" => "Reversal sent to bank.",	
);

function ChangeToCard($ord=-1, $update=false, $calledby='(unknown)')
{
	// Computes any differences in charges due to changing payment method to 
	//	credit card from any other method. If successful, returns true.
	//  Otherwise, returns false. 
	// If $update is false, it sets session	vars cc_amount_due and cc_pmt_fee_diff.
	// If $update is true, the orders record is updated accordingly, including the shares
	//	if the order has not been billed. If it has been billed, PayeezyReturn adds a
	//	transaction for the amount received minus the convenience fee.
	
	if ($ord < 1) {
		trigger_error("Function ChangeToCard(): Invalid order ID (" . $ord . ") "
			. "Called by " . $calledby);
		return false;
	}
	$conn = ConnectDB();
	$sql = 'SELECT orders.*, cam_convenience_fee '
		.	'FROM orders INNER JOIN cam ON ord_cam = cam_id '
		.	'WHERE ord_id = ' . $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Function ChangeToCard(): Data query failed:\r\n  Err: "
			. mysqli_error . "\r\n  SQL: " . $sql . "\r\n  Called by" . $calledby);
		mysqli_close($conn);
		return false;
	}
	if (mysqli_num_rows($qry) == 0) {
		trigger_error("Function ChangeToCard(): No data returned:\r\n  SQL: " . $sql 
			. "\r\n  Called by " . $calledby);
		mysqli_free_result($qry);
		mysqli_close($conn);
		return false;
	}
	$row = mysqli_fetch_assoc($qry);
	extract($row);
	mysqli_free_result($qry);
	mysqli_close($conn);
	
	// data is now available
	
	// if payment method is credit card, you should not be here.
	if ($ord_payment_method == "Credit Card") {
		trigger_error("Function ChangeToCard(): Payment method was already credit card for order "
			. $ord_number . "\r\n  Called by " . $calledby);
		$_SESSION['cc_amount_due'] = $ord_fee_balance_due;
		$_SESSION['cc_pmt_fee_diff'] = 0;
		return true;
	}
	
	// SPECIAL LOGIC FOR CWD 
	if ($ord_cam == 6) {
		if ($ord_report_type == "Disclosure") $fee = 25;
		else $fee = 0;
	} else {
		if ($cam_convenience_fee == 'N') {
			$fee = 0;
		} elseif ($ord_fee_paid < 0) {
			$fee = GetConvenienceFee($ord_fee_balance_due);
		} else {
			$fee = GetConvenienceFee($ord_fee_balance_due - $ord_fee_payment);
		}
	}
	
	$diff = $ord_fee_payment - $fee;
	
	if ($ord_fee_paid < 0) {
		$pmt = $ord_fee_balance_due + $fee;
	} else {
		$pmt = $ord_fee_balance_due - $ord_fee_payment + $fee;
	}
	
	// Note that $diff may be negative.
	$_SESSION['cc_amount_due'] = $pmt;
	$_SESSION['cc_pmt_fee_diff'] = $diff;
	$_SESSION['cc_addl_fee'] = $fee;
		
	if (!$update) return true;
	
	// $update is true. The orders record should be updated.
	// Create needed order notes.
	$type = strtolower($ord_payment_method);
	$notes = $ord_notes;
	if (strlen($notes) > 0) $notes .= '<br>';
	$notes .= date('Y-m-d H:i:s', time()) . ' - ';
	if ($ord_fee_paid < 0) {
		if ($type == "at closing") {
			$notes .= "Remaining balance for payment at closing order paid by credit card.";
		} else {
			$notes .= "Remaining balance for payment by " . $type . ' order paid by credit card.';
		}
		$notes .= "<br> - Convenience fee of $" . number_format($fee, 2) . " was charged.";
		
	} elseif (GoodDate($ord_delivered_time)) {
		if ($type == "at closing") {
			$notes .= "Payment at closing order paid by credit card.";
		} else {
			// This should not happen. Check, money order, & cash orders cannot be delivered
			//	until they have been paid.
			$notes .= "Payment by " . $type . ' order paid by credit card.';
			trigger_error("Function ChangeToCard(): Unpaid order with payment by " . $type
				. " had been delivered.\r\n  Order number was " . $ord_number 
				. "\r\n  Called by " . $calledby);
		}
		if ($ord_fee_payment != $fee) {
			$notes .= "<br> - Payment fee was adjusted from $" . number_format($ord_fee_payment, 2)
				. " to $" . number_format($fee, 2) . ".";
		}
		
	} else {
		// Acknowledgement was received for payment method other than credit card and user
		//	decided to pay with credit card.
		if ($type == "at closing") {
			$notes .= "Payment at closing order changed to credit card.";
		} else {
			$notes .= "Payment by " . $type . " order changed to credit card.";
		}
		if ($ord_fee_payment != $fee) {
			$notes .= "<br> - Payment fee was adjusted from $" . number_format($ord_fee_payment, 2)
					. " to $" . number_format($fee, 2) . ".";
		}
	}
	 
	// Adjust charges/credits. PostPayment() is called after this and will apply payment.
	// PostPayment() does NOT generate a transaction for delivered order OR adjust shares.
	if ($ord_fee_paid < 0) {
		$new_fee_payment = $ord_fee_payment + $fee;
		$new_fee_total = $ord_fee_total + $fee;
		$new_fee_balance_due = $ord_fee_balance_due + $fee;
	} else {
		$new_fee_payment = $fee;
		$new_fee_total = $ord_fee_total - $ord_fee_payment + $fee;
		$new_fee_balance_due = $ord_fee_balance_due - $ord_fee_payment + $fee;
	}
	
	// If order has not been billed, adjust shares. Otherwise, a transaction is added
	//	on PayeezyReturn.
	$newsharecam = $ord_share_cam;
	$newshareus = $ord_share_us;
	$newsharenet = $ord_net_amount;
	if (GoodDate($ord_billed_time)) {
		// use current values
		$newsharecam = $ord_share_cam;
		$newshareus = $ord_share_us;
		$newsharenet = $ord_net_amount;

	} else {
		$newshareus = $ord_share_us + $fee;
		$newsharecam = $ord_share_cam - $ord_fee_payment;
		$newsharenet = $ord_fee_balance_due - $newshareus;
		if ($newshareus + $newsharecam != $new_fee_balance_due) {
			trigger_error("Function ChangeToCard(): Shares do not total amount due for order "
				. $ord_number . ":\r\n"
				. "  Us: $" . number_format($newshareus, 2) . "\r\n"
				. "  CAM: $" . number_format($newsharecam, 2) . "\r\n"
				. "  Net: $" . number_format($newsharenet, 2) . "\r\n"
				. "  Due: $" . number_format($new_fee_balance_due) . "\r\n"
				. "Called by " . $calledby);
		}
	}
	
	$conn = ConnectDB();
	$sql = 'UPDATE orders SET '
		.	'ord_payment_method = "Credit Card", '
		.	'ord_payment_received = "N", '
		.	'ord_fee_payment = ' 		. $new_fee_payment . ', '
		.	'ord_fee_total = '			. $new_fee_total . ', '
		.	'ord_fee_balance_due = ' 	. $new_fee_balance_due . ', '
		.	'ord_share_us = '			. $newshareus . ', '
		.	'ord_share_cam = ' 			. $newsharecam . ', '
		.	'ord_net_amount = '			. $newsharenet . ', '
		.	'ord_notes = "'				. $notes . '" '
		.	'WHERE ord_id = ' . $ord_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Function ChangeToCard(): Update of orders record failed:\r\n"
			. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n"
			. "Called by " . $calledby);
		mysqli_close($conn);
		return false;
	}
	
	mysqli_close($conn);
	return true;
}

function GetLastTransaction($ord=-1, $trans='', $today=false, $lowest=0)
{
/*
	Updated 2016-06-15.
	Returns text or array of selected credit card transaction(s).
	If trans is specified, it will only return unvoided transactions of that type. 
	If today is true, transaction(s) must have been posted today, before
		midnight Pacific time. This is used to determine if void or credit is needed.
	If lowest > 0, the transaction must be for that amount or more. Can't remember
		why it's there, but left it in, anyway.
*/	
	if (!$ord > 0) {
		return "GetLastTransaction: Invalid order ID.";
	}
	if ($trans > '') {
		// if $trans is > '' only the selected unvoided transaction types are returned.
		if ($trans != "A" && $trans != "C" && $trans != "D" && $trans != "S") {
			return "GetLastTransaction(): Invalid transaction type.";
		}
	}
	
	$pfp = array();
	$txt = '';
	
	$conn2 = ConnectDB();
	
	// Get all non-void transactions meeting criteria specified.
	$sql =	"SELECT * FROM pfp_data "
		.	"WHERE pfp_ord = " . $ord
		.	" AND NOT pfp_trx = 'V'"
		.	" AND pfp_result = 'Ok'";
	// add optional parameters
	if ($trans > '') 	$sql .= " AND pfp_trx = '" . $trans . "'";
	if ($today)			$sql .= " AND DATE(SUBTIME(pfp_time, '03:00:00')) = DATE(SUBTIME(NOW(), '03:00:00'))"; 
	if ($lowest > 0)	$sql .= " AND NOT pfp_amt < " . $lowest;
	
	$sql .= " ORDER BY `pfp_time` DESC";
	// using DESC means that the last transaction done will be first in the output array.
	
	$qry = mysqli_query($conn2, $sql);
	if (!$qry) {
		$txt = "Error retrieving non-void transactions.  Cannot continue.";
		trigger_error($txt .= "  " . mysqli_error($conn2) . " SQL: " . $sql);
		mysqli_close($conn2);
		return $txt;
	}
	
	while($row = mysqli_fetch_assoc($qry)) {
		extract($row);
		$sql2 = "SELECT * FROM pfp_data "
			.	"WHERE pfp_ord = " . $ord 
			.	" AND pfp_amt = " . $pfp_amt
			.	" AND pfp_trx = 'V'"
			.	" AND pfp_result = 'Ok'			"
			.	" AND pfp_request LIKE '%" . $pfp_pnref . "%' "
			.	" AND pfp_request LIKE '%" . $pfp_auth . "%'";
//			.	" AND LOCATE('" . $pfp_pnref . "', pfp_request) > 0"
//			.	" AND LOCATE('" . $pfp_auth . "', pfp_request) > 0";
			
		$qry2 = mysqli_query($conn2, $sql2);
		if (!$qry2) {
			$txt = "Error searching for voided transactions.  Cannot continue.";
			trigger_error($txt .= "  " . mysqli_error($conn2) . " SQL: " . $sql2);
			mysqli_close($conn2);
			return $txt;
		}
	
		if (mysqli_num_rows($qry2) > 0) {
			// there is a void for the transaction.  don't include it.
		} else {
			// not voided. add to array.
			$pfp[] = $row;
		}
		mysqli_free_result($qry2);
		
	} // end of while
	mysqli_free_result($qry);
	mysqli_close($conn2);
	
	if (count($pfp) == 0) {
		// there are no unvoided transactions
		return "None";
	}
	
	return $pfp;
}

function ProcessCardTransaction($vals = array(), $mode = "Test", $calledBy="(unknown)") {

/*	
	This function calls the API for Approval.net. It is used for Delayed Captures,
		Credits, Voids,and amounts in addition to those already captured. 
		Pre-Authorization and Sales use page adiCheckout so card info can be entered.
		Voids are only called from OrderInfo.

	It returns an array of values unless there is an error.
	
	SET THIS FOLLOWING VALUE TO TRUE TO CAPTURE ALL CC DATA SUBMITTED.
	IT SHOULD BE FALSE FOR DAY-TO-DAY OPERATION.
	
		// Prepare the transaction data.  Info may change from hold to charge.  Reload.
		$vals = array(
			'origid'			=> $ord_cc_hold (D or V) or $ord_cc_charge (C)
			'amt' 				=> str_replace(',', '', number_format($amtDue, 2)),
			'comment1'			=> $ord_report_type,	// Disclosure
			'currencyCode' 		=> 'USD',				// currencyCode: ALWAYS MAKE 'USD'
			'invNum'			=> $ord_number, 		// order number (versus ID)
			'custCode'			=> $ord_rqstr_id,		// MUST BE UNIQUE IF USED.
			'authid'			=> $ord_cc_auth_code
			'ord_id'			=> $ord_id
		);
		if ($ord_cc_charge > '') {		// process as new sale/credit by reference
			if ($ord_fee_balance_due > 0) {
				$vals['trxtype'] 	= "S";
				$vals['comment2']	= "Additional charges.";
			} else {
				$vals['trxtype'] 	= "C";
				$vals['comment2']	= "Overpayment credit.";
			}
		} else {						// process as Delayed Capture.
			$vals['trxtype'] 		= "D";
			$vals['comment2']		= $ca_name;
		}
		
		$vals['tender']	= "C";
*/
	global $creditcarddebug;
	
	$pfpID = -1;
	$exp_date = '';
	
	if (!is_array($vals)) return "First param was not an array.";
	extract($vals);
	
	if (!is_numeric($ord_id) || $ord_id < 1) return "Invalid order ID.";

	if ($origid == '') return "No transaction ID provided.";
	
	// Amount is not used for Voids
	if ($amt <= 0) return "No dollar amount provided.";
	
	// API requires positive amounts. PFP record needs negative for credits.
	if ($trxtype == "C") {
		$transAmt = $amt * -1;
	} elseif ($trxtype == "V") {
		$transAmt = 0;	// this prevents the amount from being passed
	} else {
		$transAmt = $amt;
	}
	if ($trxtype == "A" || $trxtype == "S") $pfpnote = '';
	else $pfpnote = "Ref: " . $origid;

	$conn = ConnectDB();
	
	$sql = 'SELECT ord_cc_hold, ord_cc_charge, ord_cc_auth_code, ord_status, '
		. 'ord_fee_balance_due, ord_fee_payment, ord_delivered_time '
		. ' FROM orders WHERE ord_id = ' . $ord_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to retrieve orders record:\r\n  Error: "
			. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
		mysqli_close($conn);
		return "Error retrieving orders record.";
	} elseif (mysqli_num_rows($qry) == 0) {
		mysqli_free_result($qry);
		mysqli_close($conn);
		return "Invalid ord_id: " . $ord_id;
	} else {
		$rec = mysqli_fetch_assoc($qry);
		ReadPrep($rec);
		extract($rec);
		mysqli_free_result($qry);
	}
	
	if ($trxtype == "C") {
 		$trans = "refundTransaction";
		$orig_type = "(pfp_trx = 'D' OR pfp_trx = 'S')";
		$orig_id = $ord_cc_charge;
	} elseif ($trxtype == "D") {
		$trans = "priorAuthCaptureTransaction";
		$orig_type = "pfp_trx = 'A'";
		$orig_id = $ord_cc_hold;
	} elseif ($trxtype == "V") {
		$trans = "voidTransaction";
		$orig_type = "pfp_trx = 'A'";
		$orig_id = $ord_cc_hold;
	} else {
		trigger_error("Invalid trxtype of '" . $trxtype . "' for order " . $ord_id);
		return "Invalid transaction type: " . $trxtype . '.';
	}
		
	// Get the original pfp record
	$sql = 'SELECT * FROM pfp_data WHERE '
		. 'pfp_ord = ' . $ord_id 
		. ' AND pfp_pnref = "' . $orig_id 
		. ' AND pfp_result = "Ok"'
		. ' AND ' . $orig_type 
		. '" ORDER BY pfp_time DESC';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to retrieve pfp record:/r/n  Error: "
			. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
		mysqli_close($conn);
		return "Failed to fetch pfp_data record.";
	} elseif (mysqli_num_rows($qry) == 0) {
		trigger_error("No pfp record returned:/r/n  Err: "
			. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
		mysqli_free_result($qry);
		mysqli_close($conn);
		return("No pfp record found.");
	} else {
		$rec = mysqli_fetch_assoc($qry);
		$rec = ReadPrep($rec);
		extract ($rec);
		mysqli_free_result($qry);
	}
	
	// Verify needed fields are there.
	if ($trxtype == "C") {
		if (!$pfp_last4 > '' || strlen($pfp_last4) != 4) {
			mysqli_close($conn);
			trigger_error("Missing/Invalid last 4 in pfp_id " . $pfp_id);
			return("Missing/Invalid last 4. Cannot issue credit.");
		}
		if (!$pfp_exp_date > '' || strlen($pfp_exp_date) != 5) {
			mysqli_close($conn);
			trigger_error("Missing/Invalid exp date in pfp_id " . $pfp_id);
			return("Missing/Invalid exp date. Cannot issue credit.");
		}
	}
	
	// Add the new pfp record and get ID for updating
	$sql = 'INSERT INTO pfp_data (pfp_ord, pfp_user, pfp_trx, pfp_amt, pfp_note) '
			. 'VALUES (' . $ord_id . ', "' . $_SESSION['sn_user_name'] . '", "'
			. $trxtype . '", ' . $transAmt . ', "' . $pfpnote . '");';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Insert of new pfp record failed:\r\n  Error: "
			. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
		mysqli_close($conn);
		return "Could not insert new pfp record.";
	} else {
		$pfpID = mysqli_insert_id($conn);
	}

	// Set credentials and environment
	$config = array (
		'api_login_id'    => '7UJ89e6r8a3x',
		'transaction_key' => '3ntUQGD67j7xj53E',
		'environment'     => 'production', // Change to 'sandbox' when testing
	);
	
	$merchantAuthentication = new AnetAPI\MerchantAuthenticationType();
	$merchantAuthentication->setName($config['api_login_id']);
	$merchantAuthentication->setTransactionKey($config['transaction_key']);

	$refId = 'ref' . time();
	
    // Create a transaction request
    $transactionRequest = new AnetAPI\TransactionRequestType();
    $transactionRequest->setTransactionType($trans); 
    $transactionRequest->setRefTransId($origid);
    if (!is_null($transAmt) && $transAmt > 0) {
        $transactionRequest->setAmount($transAmt);
    }
	if ($trxtype == "C") {
		$creditCard = new AnetAPI\CreditCardType();
		$creditCard->setCardNumber($pfp_last4);
		$creditCard->setExpirationDate($pfp_exp_date); // e.g. "2026-12"
		$payment = new AnetAPI\PaymentType();
		$payment->setCreditCard($creditCard);
		$transactionRequest->setPayment($payment);
	}

    $request = new AnetAPI\CreateTransactionRequest();
    $request->setMerchantAuthentication($merchantAuthentication);
    $request->setRefId($refId);
    $request->setTransactionRequest($transactionRequest);
	
    $controller = new AnetController\CreateTransactionController($request);
	$response = $controller->executeWithApiResponse(
		$config['environment'] === 'production' ? ANetEnvironment::PRODUCTION : ANetEnvironment::SANDBOX
	);
	
    if ($response != null) {
        $tresponse = $response->getTransactionResponse();
        
		if ($tresponse != null) {
			// a return was there and getTransactionResponse is not null
			$ResultCode = $tresponse->getResponseCode();
			if ($ResultCode == "1") {
				$ResultCode = 'Ok';
				$ResultAuth = $tresponse->getAuthCode();
				$ResultID = $tresponse->getTransId();
				$ResultMsg = $tresponse->getMessages()[0]->getDescription();
				
				// Update the orders record.
				if ($trxtype == "V") {
					$sql = ' ord_cc_hold = "", ord_fee_paid = "N" ';
				} elseif ($trxtype == "C") {
					$sql = ' ord_fee_balance_due = ord_fee_balance_due + ' . $amt
						. ', ord_fee_credits = ord_fee_credits - ' . $amt
						. ', ord_payment_received = IF(ord_fee_balance_due + ' . $amt . ' > 0, "N", "Y")'
						. ', ord_cc_refund = "' . $ResultID . '" ';
				} elseif ($trxtype == "D") {
					$sql = ' ord_fee_balance_due = ord_fee_balance_due - ' . $amt
						. ', ord_payment_received = IF(ord_fee_balance_due - ' . $amt . ' > 0, "N", "Y")'
						. ', ord_cc_charge = "' . $ResultID . '"'
						. ', ord_cc_auth_code = "' . $ResultAuth . '" ';
				}
				$sql = 'UPDATE orders SET' . $sql . 'WHERE ord_id = ' . $ord_id . ';';
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					trigger_error("Could not update orders record:\r\n  Error: "
						. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n  "
						. "TRANSACTION WAS NOT APPLIED TO ORDER!\r\n");
					mysqli_close($conn);
					return "Order record was not updated.";
				}
				
				// Add History record. This must be done before sending email.
				if ($trxtype == 'D') {
					$actn = "Credit Card Charge";
				} elseif ($trxtype == 'V') {
					$actn = "Credit Card Void";
				} else {
					if ($amt == $ord_fee_paid * -1) {
						$actn = "Credit Card Refund";
					} else {
						$actn = "Partial Refund";
					}
				}
				
				// returns ID of inserted history record or -1.
				$HistID = HistoryAdd($ord_id, $actn, $ResultMsg, $_SESSION['sn_user_name'], '',
					$transAmt, -1);

				if ($HistID > -1) {
					// Send email
					if ($trxtype == 'C') {
						$type = 'Ref';
						$voided = "N";
					} elseif ($trxtype == 'D') {
						$type = 'Pmt';
						$voided = 'N';
					} else {
						// for void email, $voided is array of transID and amount.
						$type = "Void";
						$voided = array(array($transID, $amt));
					}
					// function SendEmail($type='', $id=0, $reason='', $addrs='', $voided='N',
					//		$calledby='(unknown)', $mailed='')
					$x = SendEmail($type, $HistID, '', '', $voided, 'IncludePayments', '');
				} // end of HistID > 0
				// end of transaction approved
			} else {
				// result there, but transaction failed.
				if($tresponse->getErrors() != null) {
					$ResultAuth = '';
					$ResultID = '';
					$ResultMsg = $tresponse->getErrors()[0]->getErrorText();
				}
			} // end of result code test
			// end of tresponse != null 
		} else {
			// tresponse was NULL
			$ResultCode = "Error";
			$ResultAuth = '';
			$ResultID = '';
			$ResultMsg = 'tresponse was null.';
		}
	} else {
		// respons from API was null 
		$ResultCode = "Error";
		$ResultAuth = '';
		$ResultID = '';
		$ResultMsg = 'No response from API.';
    }
	
	$sql = 'UPDATE pfp_data SET pfp_result = "' . $ResultCode . '", pfp_pnref = "'
		. $ResultID . '", pfp_auth = "' . $ResultAuth . '", pfp_msg = "'
		. $ResultMsg . '" WHERE pfp_id = ' . $pfpID . ';';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Update of pfp record failed:\r\n  Error: "
			. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
		mysqli_close($conn);
		return "Could not update pfp record.";
	}

	if ($ResultCode == 'Ok') $ary['Transaction_Approved'] = 'true';
	else $ary['Transaction_Approved'] = 'false';
	$ary['Transacion_Code'] = $trxtype;
	$ary['Transaction_Tag'] = $ResultID;
	$ary['Exact_Resp_Code'] = $ResultCode;
	$ary['Exact_Resp_Msg'] = $ResultMsg;
	$ary['Authorization_Num'] = $ResultAuth;
    return $ary;
	
} // end of ProcessCardTransaction
 

function PostPayment($pmtOrd=0, $pmtType="Credit Card", $pmtAmt=0, $pmtNew='Old', 
			$pmtNum='', $pmtHold='Charge', $pmtAuth='', $pmtLast4='', $pmtTime='',
			$autodeliver=false) {

// returns "success" or error message.

	global $new_status, $new_payment_received;
	$new_status = '';
	$new_payment_received = '';
	
	// Validate info.
	if ($pmtOrd <= 1) return 'Invalid order ID.  Cannot post payment to order.';
	if ($pmtType == "Credit Card" || $pmtType == "PayPal" || $pmtType == "ACH" ||
		$pmtType == "Check" || $pmtType == "Cash" || $pmtType == "Money Order") {
		// Type is OK
	} else {
		return 'Invalid payment type (' . $pmtType . '). Cannot post payment to order.';
	}
	if (!is_numeric($pmtAmt)) 	$pmtAmt = NumberFromText($pmtAmt, 'Y');
	if ($pmtAmt <= 0)			return "Payment amount must be greater than zero.  Posting aborted.";

	// Save current time so that all related transactions have the same value.
	if (GoodDate($pmtTime)) $timeNow = date('Y-m-d H:i:s', strtotime($pmtTime));
	else $timeNow = date('Y-m-d H:i:s', time());
	
//[0] => 63189 [1] => Credit Card [2] => 168 [3] => Yes [4] => V10A4C431ACA [5] => Hold [6] => 407PNI [7] => 4444 [8] => 2013-05-01 11:04:56 	

	
	// Get the order data.
	$connP = ConnectDB();
	
	$sqlP = "SELECT orders.*, inspections.insp_done_date "
		  . "FROM orders "
		  .	"LEFT JOIN inspections ON ord_inspect_id = insp_id "
		  . "WHERE ord_id = " . $pmtOrd;
	$qryP = mysqli_query($connP, $sqlP);
	if (!$qryP) {
		trigger_error("Function PostPayment: Could not retrieve order info.\r\nErr: "
			. mysqli_error($connP) . "\r\n  SQL: " . $sqlP . "\r\n");
		mysqli_close($connP);	
		return 'Failed to retrieve order data.  Cannot post payment to order.  No email sent.<br>'
			. $sqlP;
	}

	$recsP = mysqli_num_rows($qryP);
	if ($recsP == 0) {
		mysqli_close($connP);	
		return 'No order record returned.  Cannot post payment to order.  No email sent.';
	}
	$rowP = mysqli_fetch_assoc($qryP);
	extract($rowP);
	mysqli_free_result($qryP);
	
	// Save the current status. If On Hold before payment was posted but not On Hold after,
	//  that means Hold was due to payor email.  New code passed to SendEmail('Pmt') will
	//  trigger Hold Released or Still on Hold text being added to that email.
	$previous_status = $ord_status;
	
	// Format the action field.
	$actn = '';
	if ($pmtType == "Check" || $pmtType == "Money Order") 
									$actn = "Payment Received";
	elseif ($pmtType == "Cash")		$actn = "Cash Payment";
	elseif ($pmtType == "PayPal") 	$actn = "PayPal Payment";
	elseif ($pmtType == "ACH")		$actn = "ACH Payment";
	elseif ($pmtHold == "Hold")		$actn = "Credit Card Hold";
	else							$actn = "Credit Card Payment";
	
	// Format the notes field.
	$notes = DollarAmount($pmtAmt);
	if ($pmtNum > '') {
		$notes .= ", ";
		if 		($pmtType == "Check") 			$notes .= "Check # " . $pmtNum;
		elseif  ($pmtType == "Cash") 			$notes .= "Receipt # " . $pmtNum;
		elseif  ($pmtType == "Money Order")		$notes .= "Money Order # " . $pmtNum;
		else {
			if	($pmtType == "ACH")				$notes .= "ACH ";
			if 	($pmtType == "Credit Card")		$notes .= "";
			if	($pmtType == "PayPal")			$notes .= "PP ";
			$notes .= "Conf. # " . $pmtNum;
		}
	}

	// Format the user info.
	if (isset($_SESSION['sn_user_name']) && $_SESSION['sn_user_name'] > '') $usr = $_SESSION['sn_user_name'];
	elseif (isset($_SESSION['sn_user_email'])) $usr = $_SESSION['sn_user_email'];
	else $usr = UserIP();
	
	if (OnlinePayment($pmtType) && $pmtHold == "Hold") {
		$ord_payment_received = "H";
	} else {
		// Set new paid amount.
		$ord_fee_paid = $ord_fee_paid - $pmtAmt;
		// Set new balance due.
		$ord_fee_balance_due = $ord_fee_balance_due - $pmtAmt;
		// Should pmt_received be set to 'Y'?
		if ($ord_fee_balance_due <= 0) $ord_payment_received = 'Y';
		elseif ($ord_payment_received != "E") $ord_payment_received = "N";
	}
	
// $arrayEcho = array($pmtOrd, $pmtType, $pmtAmt, $pmtNew, $pmtNum, $pmtHold, $pmtAuth, $pmtLast4, $pmtTime);

	// Load transaction vars, assuring that existing values	don't get overridden. Following
	//	overwrites function input with current data, if it exists.
	$transID 	= $ord_cc_charge;
	$holdID		= $ord_cc_hold;
	$ckNum		= $ord_ck_number;
	$last4		= $ord_cc_last4;
	$auth		= $ord_cc_auth_code;
	
	if (OnlinePayment($pmtType)) {
		if ($pmtHold == "Charge") {
			if ($pmtNum > '')	$transID = $pmtNum;
		} else {
			if ($pmtNum > '') 	$holdID = $pmtNum;
		}
		if ($pmtLast4 > '')		$last4 = $pmtLast4;
		if ($pmtAuth > '')		$auth = $pmtAuth;
		
	} else {
		if ($pmtNum > '')		$ckNum = $pmtNum;
	}
	
	// Update the order record.
	// Don't update status or due date. Those must be done after 
	//	the update and readback because updated info is needed for StatusSet().
	$sqlP = "UPDATE orders SET "
		 . 'ord_payment_received = "'	. $ord_payment_received . '", '
		 . 'ord_fee_paid = ' 			. $ord_fee_paid 		. ', '
		 . 'ord_fee_balance_due = '		. $ord_fee_balance_due 	. ', '
		 . 'ord_cc_last4 = "' 			. $last4 				. '", '
		 . 'ord_cc_auth_code = "'		. $auth 				. '", '
		 . 'ord_cc_charge = "' 			. $transID 				. '", '
		 . 'ord_cc_hold = "' 			. $holdID 				. '", '
		 . 'ord_ck_number = "' 			. $ckNum 				. '", '
		 . "ord_payment_time = '" 		. $timeNow 				. "'"
		 . ' WHERE ord_id = '	. $pmtOrd;
		 
	$qryP = mysqli_query($connP, $sqlP);
	if (!$qryP) {
		trigger_error("Function PostPayment: Error updating order record for order ID " . $pmtOrd
			. ". Error: " . mysqli_error($connP) . "  SQL: " . $sqlP);
		mysqli_close($connP);
		return 'Failed to update order record.  Payment was not posted.  No email sent.';
	}
	
	$sqlP =	"UPDATE orders_stats "
		.	"SET stats_payment_time =" 
		.	" (TIMESTAMPDIFF(SECOND, stats_entered_time, SYSDATE()) / 3600 / 24) " 
		.	"WHERE stats_payment_time IS NULL"
		.	" AND stats_ord = " . $pmtOrd;
	$qryP = mysqli_query($connP, $sqlP);
	if (!$qryP) {
		// Error is not critical.
		trigger_error("Function PostPayment: Failed to update stats:\r\n  Err: " 
			. mysqli_error($connP) . "\r\n  SQL: " . $sqlP . "\r\n");
	}
	
	// this updates the orders record
	
	global $missing_emails;
	$missing_emails = '';
	
	// this calls GetDueDate()
	if (!StatusSet($ord_id, "function PostPayment() for order " . $ord_id, true)) {
		return "Error setting new status: " . $err . "<br>Payment was posted but payment status "
			. "may not be correct.<br>No history record was added. Advise "
			. "Tech Support immediately of the order number, " . $ord_number . ".";
	}

	// read back the updated orders record.
	$sqlP = 'SELECT * FROM orders WHERE ord_id = ' . $pmtOrd;
	$qry = mysqli_query($connP, $sqlP);
	if (!$qry) {
		trigger_error("Error on readback of orders data:\\n  Err: " . mysqli_error($connP)
			. "\\n  SQL: " . $sqlP . "\\n  Called by:" . $calledby);
		mysqli_close($connP);
		return "Could not re-read order data after updating amounts. No History record added "
			. "and order's status and due date were not updated.";
	}
	
	$row = mysqli_fetch_assoc($qry);
	extract($row);
	mysqli_close($connP);
	
	// Insert a new History Record.
	$HistID = HistoryAdd($ord_id, $actn, $notes, $usr, $timeNow, $pmtAmt);
	if ($HistID == -1) {
		$txt = "Function PostPayment(): Failed adding history record.  Payment email "
			  . "could not be sent. Order: " . $ord_id . " User: " . $usr;
		trigger_error($txt);
		return "bademail";
	}
	
	if ($autodeliver) return "success";
	
	if ($pmtNew == "New") {
		$txt = SendEmail("Ack", $HistID, '', '', "N", "IncludePayments");
	} else {
		if (strlen($missing_emails) == 0 && $previous_status == "On Hold") {
			if ($ord_status != "On Hold") {
				$missing_emails = "Released";
			} else {
				// still on Hold but reason is not emails. Find out why.
				$conn = ConnectDB();
				$sql = 'SELECT hist_note FROM orders_history '
					.	'WHERE hist_ord_id = ' . $ord_id 
					. 	' AND hist_action = "Manual Hold"'
					.	' AND hist_note LIKE "Reason:%" '
					.	'ORDER BY hist_time DESC';
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					trigger_error("Query for hold reason failed:\r\n Err: " . mysqli_error($conn)
						. "\r\n  SQL: " . $sql . "\r\n");
					$missing_emails = 'This order is still on "Hold".';
				} else {
					if (mysqli_num_rows($qry) == 0) {
						trigger_error("No reason for hold returned by query for order " . $ord_number);
						$missing_emails = 'This order is still on "Hold".';
					} else {
						$row = mysqli_fetch_row($qry);
						$missing_emails = 'This order is still on "Hold" due to '
							. str_replace('Reason: ', '', $row[0]);
					}
					mysqli_free_result($qry);
				}
				mysqli_close($conn);
			}
		}
		$txt = SendEmail("Pmt", $HistID, '', '', "N", "IncludePayments", $missing_emails);
	}
			
	if ($txt != "Success!") {
		if ($pmtNew == "New") $mytxt = "Function SendEmail('Ack', ";
		else $mytxt = "Function SendEmail('Pmt', ";
		$mytxt .= $ord_id . ") failed:  " . $txt;
		trigger_error($mytxt);
		return "bademail";
	}
	
	
	return "success";
}

function TransactionAdd($cam=0, $net=0, $desc='', $ref='', $by='', $dte='', $ca=-1, $ord=-1)
{
	
	if ($cam < 1) 			return "Invalid client ID.";
	if ($net == 0) 			return "Missing amount.";
	if (!is_numeric($net))	return "Invalid amount.";
	if ($desc == '')		return "Missing descripton.";
	else $desc = CleanText($desc);
	$ref = CleanText($ref);
	if ($by == '') {
		if (isset($_SESSION['sn_user_name']) && $_SESSION['sn_user_name'] > '')
			$by = $_SESSION['sn_user_name'];
		else $by = "SYSTEM";
	}
	if ($dte == '') $dte = date('Y-m-d H:i:s', time());
	
	$connT = ConnectDB();
	$sqlT = "INSERT INTO transactions ( "
		  . "trans_cam, trans_ca, trans_ord, trans_time, trans_by, trans_desc, trans_reference, trans_amount"
		  . " ) VALUES ( "
		  .	$cam . ", "
		  . $ca . ", "
		  . $ord . ", " 
		  . "'" . $dte . "', " 
		  . '"' . $by . '", ' 
		  . '"' . $desc . '", ' 
		  . '"' . $ref . '", ' 
		  . $net . " )";
	$qryT = mysqli_query($connT, $sqlT);
	if (!$qryT) $txt = "Query failed.";
	else $txt = "success";	
	mysqli_close($connT);
	return $txt;
	
}

function TransactionPaidToClient($cam, $amt, $ck)
{
	$amt = $amt * -1;
	
	$conn2 = ConnectDB();	
	$sql2 = "INSERT INTO transactions ( "
		  . "trans_cam, trans_time, trans_by, trans_desc, trans_reference, trans_amount ) "
		  . "VALUES ( "
		  .	$cam . ", '" . date('Y-m-d', time()) . "', " . '"' . $_SESSION['sn_user_name'] . '", '
		  . '"Payment by ResaleDocPro", "Check #' . $ck . '", ' . $amt . " )";
	
	$qry2 = mysqli_query($conn2, $qry2);
	if (!$qry2) {
		$err = mysqli_error($conn2);
		mysqli_close($conn2);
		SystemError("Transactions", "Error inserting transaction record.", $sql2, $err);
		return false;
	}
	
	mysqli_close($conn2);
	return true;
}

function TransactionReceivedFromClient($cam, $date, $amt, $ck)
{
	$conn2 = ConnectDB();	
	$sql2 = "INSERT INTO transactions ( "
		  . "trans_cam, trans_time, trans_by, trans_desc, trans_reference, trans_amount ) "
		  . "VALUES ( "
		  .	$cam . ", '" . date('Y-m-d', strtotime($date)) . "', " . '"' . $_SESSION['sn_user_name'] . '", '
		  . '"Payment received.", "Check #' . $ck . '", ' . $amt . " )";
	
	$qry2 = mysqli_query($conn2, $qry2);
	if (!$qry2) {
		$err = mysqli_error($conn2);
		mysqli_close($conn2);
		SystemError("Transactions", "Error inserting transaction record.", $sql2, $err);
		return false;
	}
	
	mysqli_close($conn2);
	return true;
}

?>