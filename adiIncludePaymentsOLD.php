<?php

// require_once 'Swift-4.2.2/lib/swift_required.php';
require_once 'swiftmailer-5.x/lib/swift_required.php';
require_once 'adiIncludeEmails.php';

require 'vendor/autoload.php';
require_once 'constants/SampleCodeConstants.php';
use net\authorize\api\contract\v1 as AnetAPI;
use net\authorize\api\controller as AnetController;

define("AUTHORIZENET_LOG_FILE", "phplog");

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
	
	if ($cam_convenience_fee == 'N') {
		$fee = 0;
	} elseif ($ord_fee_paid < 0) {
		$fee = GetConvenienceFee($ord_fee_balance_due);
	} else {
		$fee = GetConvenienceFee($ord_fee_balance_due - $ord_fee_payment);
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
		.	" AND pfp_result = '00'";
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
			.	" AND pfp_result = '00' "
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
		Credits, and amounts in addition to those already captured. 
		Pre-Authorization and Sales use page adiCheckout so card info can be entered.
		Voids are only called from OrderInfo.

	It returns an array of values unless there is an error.
	
	SET THIS FOLLOWING VALUE TO TRUE TO CAPTURE ALL CC DATA SUBMITTED.
	IT SHOULD BE FALSE FOR DAY-TO-DAY OPERATION.
	
		// Prepare the transaction data.  Info may change from hold to charge.  Reload.
		$vals = array(
			'origid'			=> $ord_cc_hold,
			'amt' 				=> str_replace(',', '', number_format($amtDue, 2)),
			'comment1'			=> $ord_report_type,	// Disclosure
			'currencyCode' 		=> 'USD',				// currencyCode: ALWAYS MAKE 'USD'
			'invNum'			=> $ord_number, 		// order number (versus ID)
			'custCode'			=> $ord_rqstr_id,		// MUST BE UNIQUE IF USED.
			'authid'			=> $ord_cc_auth_code,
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
	
	if (!is_array($vals)) return "First param was not an array.";
	extract($vals);
	
	if (!is_numeric($ord_id) || $ord_id < 1) return "Invalid order ID.";
	
	if ($trxtype == "C") 		$trans = "refundTransaction";
	elseif ($trxtype == "D") 	$trans = "priorAuthCaptureTransaction";
	elseif ($trxtype == "V") 	$trans = "voidTransaction";
	else return "Invalid transaction type: " . $trxtype . '.';
	
	if ($origid == '') return "No transaction ID provided.";
	
	// Amount is not used for Voids
	if ($amt <= 0) return "No dollar amount provided.";
	
	// API requires positive amounts. PFP record needs negative for credits.
	if ($trxtype == "C" || "V") $transAmt = $amt * -1;
	else $transAmt = $amt;
	
	if ($trxtype == "A") $pfpnote = '';
	elseif ($trxtype == "C") $pfpnote = "Ref: "  . $ord_cc_charge;
	else $pfpnote = "Ref: " . $origid;
	
	// Add the new pfp record.
	$conn = ConnectDB();
	$sql = 'INSERT INTO pfp_data (pfp_ord, pfp_user, pfp_trx, pfp_amt, pfp_note) '
			. 'VALUES (' . $ord_id . ', "' . $_SESSION['sn_user_name'] . '", "'
			. $trxtype . '", ' . $transAmt . ', "' . $pfpnote . '");';
//die($sql);
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Insert of new pfp record failed:\r\n  Error: "
			. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
		mysqli_close($conn);
		return "Could not insert pfp record.";
	} else {
		$pfpID = mysqli_insert_id($conn);
	}
	
    /* Create a merchantAuthenticationType object with authentication details
       retrieved from the constants file */
	if ($mode == "Test") {
		$merchantAuthentication = new AnetAPI\MerchantAuthenticationType();
		$merchantAuthentication->setName(\SampleCodeConstants::MERCHANT_LOGIN_ID);
		$merchantAuthentication->setTransactionKey(\SampleCodeConstants::MERCHANT_TRANSACTION_KEY);
	} else {
		// put live params here
		$merchantAuthentication = new AnetAPI\MerchantAuthenticationType();
		$merchantAuthentication->setName("7UJ89e6r8a3x");
		$merchantAuthentication->setTransactionKey("7436QZCXaEmS6r9g");
	}
	
    // Set the transaction's refId
    $refId = 'ref' . time();

    //create a transaction
// $trans = "voidTransaction";
    $transactionRequestType = new AnetAPI\TransactionRequestType();
	// set the transaction type - Void, Credit, Delayed Capture
    $transactionRequestType->setTransactionType($trans); 
    $transactionRequestType->setRefTransId($origid);

    $request = new AnetAPI\CreateTransactionRequest();
    $request->setMerchantAuthentication($merchantAuthentication);
	$request->setRefId($refId);
    $request->setTransactionRequest($transactionRequestType);
    $controller = new AnetController\CreateTransactionController($request);
	
	$response = $controller->executeWithApiResponse( \net\authorize\api\constants\ANetEnvironment::PRODUCTION);
	
    if ($response != null)
    {
	  $ResultCode = $response->getMessages()->getResultCode();
      if($ResultCode == "Ok")
      {
        $tresponse = $response->getTransactionResponse();
        
	      if ($tresponse != null && $tresponse->getMessages() != null)   
        {
			echo " Transaction Response code : " . $tresponse->getResponseCode() . "\n";
			echo " Void transaction SUCCESS AUTH CODE: " . $tresponse->getAuthCode() . "\n";
			echo " Void transaction SUCCESS TRANS ID  : " . $tresponse->getTransId() . "\n";
			echo " Code : " . $tresponse->getMessages()[0]->getCode() . "\n"; 
			echo " Description : " . $tresponse->getMessages()[0]->getDescription() . "\n";
			$ResponseCode = $tresponse->getResponseCode();
			$ResultAuth = $tresponse->getAuthCode();
			$ResultID = $tresponse->getTransId();
			$ResultMsg = $tresponse->getMessages()[0]->getDescription();
			
			// Update the orders record.
			if ($trxtype != "V") {
				// Void update is done by Order Info
				if ($trxtype == "C") {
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
					return "Order was not updated.";
				}
				
				// Add History record. This must be done before sending email.
				if ($trxtype == 'C') $actn = "Credit Card Charge";
				elseif ($trxtype == 'V') $actn = "Credit Card Void";
				else $actn = "Credit Card Credit";
				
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
			} // end of not Void
		} // end of OK with response.
        else
        { // OK with no response
          echo "Transaction Failed \n";
          if($tresponse->getErrors() != null)
          {
            echo " Error code  : " . $tresponse->getErrors()[0]->getErrorCode() . "\n";
            echo " Error message : " . $tresponse->getErrors()[0]->getErrorText() . "\n";
			$ResponseCode = $tresponse->getResponseCode();
			$ResultCode = 'Error';
			$ResultAuth = '';
			$ResultID = '';
			$ResultMsg = $tresponse->getErrors()[0]->getErrorText();
          }
        } // end of OK but null
      } // end of OK
      else
      {
        echo "Transaction Failed \n";
        $tresponse = $response->getTransactionResponse();
        if($tresponse != null && $tresponse->getErrors() != null)
        {
          echo " Error code  : " . $tresponse->getErrors()[0]->getErrorCode() . "\n";
          echo " Error message : " . $tresponse->getErrors()[0]->getErrorText() . "\n";                      
			$ResponseCode = $tresponse->getErrors()[0]->getErrorCode();
			$ResultAuth = $tresponse->getAuthCode();
			$ResultID = $tresponse->getTransId();
			$ResultMsg = $tresponse->getErrors()[0]->getErrorText();
        } // end of not OK with error code
        else
        {
			echo " Error code  : " . $response->getMessages()->getMessage()[0]->getCode() . "\n";
			echo " Error message : " . $response->getMessages()->getMessage()[0]->getText() . "\n";
			$ResponseCode = $response->getMessages()->getMessage()[0]->getCode();
 			$ResultAuth = '';
			$ResultID = '';
			$ResultMsg = $response->getMessages()->getMessage()[0]->getText();
        } // end of not OK but no error code
      }  // end of not OK   
    } // end of return there
    else
    {
      echo  "No response returned \n";
	  $ResponseCode = "";
  	  $ResultAuth = '';
	  $ResultID = '';
	  $ResultMsg = 'No response from API.';
    }
	
	$sql = 'UPDATE pfp_data SET pfp_result = "' . $ResponseCode . '", pfp_pnref = "'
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
	$ary['Exact_Resp_Code'] = $ResponseCode;
	$ary['Exact_Resp_Msg'] = $ResultMsg;
	$ary['Authorization_Num'] = $ResultAuth;
    return $ary;
  
//  if(!defined('DONT_RUN_SAMPLES')) voidTransaction("60009605785");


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

function VoidTransaction($ord=-1, $orig_trans='', $amt=0, $last4='', $trans_id='', 
		$auth_code='', $update=true, $system=false, $calledby='(unknown)',
		$mode = "Live")
{
/*
	Returns true if successful, false if not.
	Any error/reason is loaded into $_SESSION['sn_error'].
	Inserts record into pfpdata, then updates with success/failure.
	If $update is true, updates orders record.
	If $system is true, uses "SYSTEM" for user name.
	UPDATE LOGIC IS NOT COMPLETE. LACKS HISTORY ADD. IT IS CURRENTLY BYPASSED.
*/
	// verify parameters
	$e = '';
	if ($ord < 0) 					$e .= "Invalid ord_id (" . $ord . "), ";
	if (strlen($orig_trans) == 0) 	$e .= "Missing transaction type, ";
	if ($amt <= 0) 					$e .= "Invalid amount (" . $amt . "), ";
	if (strlen($last4) == 0)		$e .= "Missing card number, ";
	if (strlen($trans_id) == 0)		$e .= "Missing transaction ID, ";
	if (strlen($auth_code) == 0)	$e .= "Missing auth code, ";
	if (strlen($e) > 0) {
		$e = trim($e, ", ") . ".";
		trigger_error("Function VoidTransaction(): " . $e . "\r\n  Called by " . $calledby);
		$_SESSION['sn_error'] = $e;
		return false;
	}
	
	$return = array();
	
	global $siteroot, $creditcarddebug;
	
	// PUT AUTHORIZE.NET LOGIC HERE
	if ($mode == "Live") {
		$ExactID = "G53317-98";
		$Password = "8z57diun38ms1xw6bn2wn5b3vzge2899";
		$keyId = "443816"; //key id 
		$key = "AKbQWE8hoMAeGcCI6QmoNp070VOXrH70";	// hmac key
		$gateway = "https://api.globalgatewaye4.firstdata.com/transaction/v19";
	} else {
		$ExactID = "PA3974-14";
		$Password = "nDBPveFKUdjR97T1aNZ3";
		$keyId = "586295"; //key id 
		$key = "DrSJNuX3XgPuHiNiMN58finHeEriITeP";	// hmac key
		$gateway = "https://api.demo.globalgatewaye4.firstdata.com/transaction/v19";
	}
	// For Voids, only these parameters are used.
	$Transaction_Tag 	= $trans_id;
	$Authorization_Num 	= $auth_code;
	$DollarAmount 		= number_format($amt, 2, ".", "");  // 2 decimals but no comma
	
	if ($system) {
		$User_Name = 'SYSTEM';
	} elseif (isset($_SESSION['sn_user_name']) && $_SESSION['sn_user_name'] > '') {
		$User_Name = trim(substr($_SESSION['sn_user_name'], 0, 30));
	} else {
		$User_Name = substr(UserIP(), 0, 30);
	}
	$conn = ConnectDB();
	$sql = "INSERT INTO pfp_data ( pfp_time, pfp_user, pfp_ord, pfp_trx, pfp_amt, pfp_last4 ) "
		.	"VALUES ( "
		.	"'" . date('Y-m-d H:i:s', time()) . "', "
		.	'"' . $User_Name . '", '
		.	'"' . $ord . '", '
		.	'"V", '
		.	'"' . $amt . '", '
		.	'"' . $last4 . '" )';
		
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Function VoidTransaction(): Failed to insert pfpdata record:\r\n  Err: " 
			. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n  Called by: " . $calledby . "\r\n");
		$_SESSION['sn_error'] = "Insert query failed.";
		mysqli_close($conn);
		return false;
	} else {
		$pfpID = mysqli_insert_id($conn);
	}
	mysqli_close($conn);
	
// Data appears good.  Build and submit the transaction.

	$simpleXml = new SimpleXMLElement('<Transaction/>');
	
	$simpleXml->addChild('ExactID', $ExactID);
	$simpleXml->addChild('Password', $Password);
	$simpleXml->addChild('Transaction_Type', $Transaction_Type);
	$simpleXml->addChild('DollarAmount', $DollarAmount);
	$simpleXml->addChild('User_Name', $User_Name);
	$simpleXml->addChild('Transaction_Tag', $Transaction_Tag);
	$simpleXml->addChild('Authorization_Num', $Authorization_Num);
	
	$dom = dom_import_simplexml($simpleXml)->ownerDocument;
	$dom->formatOutput = TRUE;
	$body = $dom ->saveXML();
	$method = "POST\n";
	$type = "application/xml\n";  //must match Content-Type header
	$time = date("c");
	$url = "/transaction/v19";
	$hmac_data = $method . $type . sha1($body) . "\n" . $time . "\n" . $url;
	$base64_hash = base64_encode (hash_hmac("sha1",$hmac_data,$key, TRUE));
		
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_POST, 1);
	
	// endpoint
	curl_setopt($ch, CURLOPT_URL, $gateway); 
	
	curl_setopt($ch, CURLOPT_HTTPHEADER, array("Accept:application/xml", "Content-Type:application/xml",
	"authorization:GGE4_API ". $keyId . ":" . $base64_hash,"x-gge4-content-sha1:" . sha1($body),"x-gge4-date:" . $time));
	curl_setopt($ch, CURLINFO_HEADER_OUT, TRUE);
	curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
	
	$result = curl_exec($ch);
	$headers = curl_getinfo($ch);
	curl_close($ch);
		
	if ($result > '') {
		if (strpos($result, "<") === false) {
			$x = stripos($result, "Bad Request");
			if ($x === false) {
				$return = array(
					'Transaction_Approved' => 'false',  
					'Transaction_Error' => 'true',  
					'EXact_Resp_Code' => '',
					'trxtype' => 'V',
					'EXact_Message' => $result, 
					'Bank_Message' => '', 
					'Card_Number' => $last4,
					'Transaction_Tag' => ''
				);	
			} else {
				$code = substr($result, $x + 13, 2);
				if (array_key_exists($code, $CardErrors1)) {
					$msg = $CardErrors1[$code];
					$bank = "Card Error";
				} elseif (array_key_exists($code, $CardErrors2)) {
					$msg = $CardErrors2[$code];
					$bank = "System Error";
				} else {
					$msg = "(Invalid error code.)";
					$bank = "Unknown Error";
				}
				$return = array(
					'Transaction_Approved' => 'false',  
					'Transaction_Error' => 'true',  
					'Exact_Resp_Code' => $code,
					'trxtype' => 'V',
					'EXact_Message' => $msg, 
					'Bank_Message' => $bank, 
					'Card_Number' => $last4,
					'Transaction_Tag' => ''
				);	
			}
			
		} else {
			// $xml will equate to an associative array of the return values.
			$unformatted = $result;
			$xml = simplexml_load_string($result);
			$json = json_encode($xml);
			$return = json_decode($json,true);
		}
		
	} else {
		$return = array(
			'Transaction_Approved' => 'false',  
			'Transaction_Error' => 'true',  
			'EXact_Resp_Code' => '',
			'trxtype' => 'V',
			'EXact_Message' => 'Call to Payeezy failed.', 
			'Bank_Message' => '(Payeezy error.)',
			'Card_Number' => $last4, 
			'Transaction_Tag' => ''
		);
	}
		
	foreach ($return as $i => $v) {
		if (is_array($v) && count($v) == 0) $return[$i] = '';
	}
	if (!isset($return['Authorization_Num'])) 	$return['Authorization_Num'] = "";
	if (!isset($return['EXact_Resp_Code'])) 	$return['EXact_Resp_Code'] = '';
	
/*
	$return is what comes back from Payeezy
	$body is what we sent to Payeezy
*/		
		
// Format the request text	
	$requestText = $body;
	$simpleobj = simplexml_load_string($body);
	$jsonencoded = json_encode($simpleobj);
	$body = json_decode($jsonencoded,true);
	
// Format the return text	
	if ($unformatted > '') {
		$returnText = $unformatted;
		
	} elseif (is_array($return)) {
		$txt = '';
		foreach ($return as $key => $value) {
			if (is_array($value)) {
				$txt .= '[' . $key . '] = Array( ' . $subvalue . chr(10);
				foreach($value as $subkey => $subvalue) {
					$txt .= '  [' . $subkey . '] = ' . $subvalue . chr(10);
				}
				$txt .= ")" . chr(10);
			} else {
				$value = str_replace('"', "", $value);
				$txt .= "[" . $key . "] = " . $value . chr(10);
			}
		}
		$returnText = trim($txt);
		
	} else {
		$returnText = "(No return.)";
	}
	
	// If in debug mode, email request and return to Bruce.
	if ($creditcarddebug) {
		// Create and send email. If email fails, post notice in error log.
		// Create the message
		if (isset($return['Transaction_Error']) && $return['Transaction_Error'] == "true") {
			$subtxt = "Transaction Error";
		} elseif (isset($return['Transaction_Approved']) && $return['Transaction_Approved'] == "false") {
			$subtxt = "Transaction Declined";
		} else {
			$subtxt = "Transaction Information";
		}
		$bodytxt = "Request:\n" . $requestText . "\n\nReturn:\n" . $returnText . "\n";
		
		$message = Swift_Message::newInstance()
			// Give the message a subject
			->setSubject($subtxt)
			// Set the From address with an associative array
			->setFrom(array("support@resaledocpro.com" => "System"))
			// Set the Sender address.
			->setSender(array('emails@resaledocpro.com' => "ResaleDocPro"))		  
			// Set bounce notification.
			->setReturnPath('support@resaledocpro.com')		  
			// Set the Reply To address with an associative array.
			->setReplyTo(array("support@resaledocpro.com" => "Tech Support"))		  
			// Set the To addresses with an associative array
			->setTo(array('bruce@resaledocpro.com' => 'Bruce Springthorpe'))
			
			// Set the Cc addresses with an associative array
	//		->setCc($cc)
			
			// Priority
	//		->setPriority($mailPriority)
			
			// Give it a body
			->setBody($bodytxt, "text/plain")
		; // end of create message
		 
		$good = true;
		try {
//			$transport = Swift_SmtpTransport::newInstance('10.48.0.5', 25)
			$transport = Swift_SmtpTransport::newInstance('127.0.0.1', 25)
			  ->setTimeout(15);  // 15 seconds
			  
		} catch (Exception $e) {
			trigger_error("Failed when creating new instance of email transport: " . $e->getMessage());
			$good = false;
		}
		// Create the Mailer using your created Transport
		if ($good) {
			try {
				$mailer = Swift_Mailer::newInstance($transport);
			} catch (Exception $e) {
				trigger_error('Failed creating new instance of mailer: ' . $e->getMessage());
				$good = false;
			}
		}
		// Send the email
		if ($good) {
			try {
				$msgsent = $mailer->send($message);
			} catch (Exception $e) {
				trigger_error('Credit Card Debug email send failed: ' . $e->getMessage());
				$good = false;
			}
		}
	} // end of creditcarddebug
	
	$requestText = '';
	$returnText = '';
	
	if ($trxtype == "V") {
		if (array_key_exists('Transaction_Tag', $body)) {
			$requestText = "Voided Transaction ID: " . $body['Transaction_Tag'];
		}
	}
	
	// prepare data for record update
	// Request and Return are only recorded if the transaction fails.
	$txt = '';
	if (array_key_exists("Transaction_Approved", $return) && $return["Transaction_Approved"] == "false") {
		$update = false;
		$txt = '';
		foreach($body as $key => $value) {
			if ($key == 'Transaction_Tag' || $key == 'Authorization_Num') {
				$value = str_replace('"', "", $value);
				$txt .= "[" . $key . "] = " . $value . chr(10);
			}
		} // end of loop
		$requestText = trim($txt);
	
		$txt = '';
		foreach($return as $key => $value) {
			$show = false;
			if ($key == "FraudSuspected"
				||	substr($key, 0, 4) == "Bank"
				||	substr($key, 0, 9) == "Reference"
				||	substr($key, 0, 6) == "Exact_" 
				||	substr($key, 0, 6) == "EXact_") {
				$show = true;
			}

			if ($show) {
				if (is_array($value)) {
					$txt .= "[" . $key . "] = Array(";
					if (count($value) > 0) {
						$txt .= chr(10);
						foreach($value as $subkey => $subvalue) {
							$subvalue = str_replace('"', '', $subvalue);
							$txt .= "  [" . $subkey . "] = " . $subvalue . chr(10);
						}
						$txt .= " ";
					}
					$txt = trim($txt) . ")" . chr(10);
					
				} elseif ($value > '') {
					$value = str_replace('"', "", $value);
					$txt .= "[" . $key . "] = " . $value . chr(10);
					
				} // end of is array > '' test
			} // end of show = true
		} // end of foreach
	} // end of transaction failed
	$returnText = trim($txt);
			
	if (isset($return['CardType']) && $return['CardType'] > '') {
		$cardtype = $return['CardType'];
	} else {
		$cardtype = $cc_type;
	}
	
	if (!isset($return['EXact_Resp_Code']))		$return['EXact_Resp_Code'] = '';
	if (!isset($return['EXact_Message']))		$return['EXact_Message'] = '(none)';
	if (!isset($return['Transaction_Tag']))		$return['Transaction_Tag'] = '';
	if (!isset($return['Authorization_Num']))	$return['Authorization_Num'] = '';
	if (!isset($return["Transaction_Approved"]))$return["Transaction_Approved"] = 'false';
	 	
	if (isset($request['Cardtype']) && $request['Cardtype'] > '') {
		$cardtype = substr($request['Cardtype'], 0, 1);
	} elseif (isset($return['Cardtype']) && $return['Cardtype'] > '') {
		$cardtype = substr($return['Cardtype'], 0, 1);
	}
	
	if (isset($request['Card_Number']) && $request['Card_Number'] > '') {
		$last4 = substr($request['Card_Number'], 12);
	} elseif (isset($return['Card_Number']) && $return['Card_Number'] > '') {
		$last4 = substr($return['Card_Number'], 12);
	}
	
	if ($return['EXact_Resp_Code'] == "00") {
		$msg = $return['Bank_Message'];
		if ($return["Transaction_Approved"] == "false") $return["EXact_Resp_Code"] = $return["Bank_Resp_Code"];
	} else {
		$msg = $return['EXact_Message'];
	}

	// update the record
	if ($pfpID > 0) {
		$conn = ConnectDB();
		$sql = "UPDATE pfp_data SET "
			. 'pfp_result = "' 	. $return['EXact_Resp_Code'] . '", '
			. 'pfp_pnref = "'	. $return['Transaction_Tag'] . '", '
			. 'pfp_auth = "'	. $return['Authorization_Num'] . '", '
			. 'pfp_card = "'	. $cardtype . '", '
			. 'pfp_last4 = "'	. $last4 . '", '
			. 'pfp_msg = "'		. $msg . '", '
			. 'pfp_request = "'	. SavePrep($requestText) . '", '
			. 'pfp_return = "'	. SavePrep($returnText) . '" '
			. 'WHERE pfp_id = '	. $pfpID;
			
		$qry = mysqli_query($conn, $sql);
		
		if (!$qry) {
			$txt = "Function VoidTransaction() - Failed when updating pfp record after ";
			if ($return['EXact_Resp_Code'] == '00') $txt .= 'successful';
			else $txt .= 'unsuccessful';
			$txt .= " void of type '" . $orig_trans . "' transaction for ord_id " . $ord 
				. "\r\n  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n";
			trigger_error($txt);
		}
		mysqli_close($conn);
		
	} else {
		$txt = "Function VoidTransaction() - No pfp record ID. Could not update pfp info after ";
		if ($return['EXact_Resp_Code'] == '00') $txt .= 'successful';
		else $txt .= 'unsuccessful';
		$txt .= " void of type '" . $orig_trans . "' transaction for ord_id " . $ord;
		trigger_error($txt);
	}
	
/*
	if ($update && $return['EXact_Resp_Code'] == '00' && $return["Transaction_Approved"] == "true") {
		// update the orders record
		$conn = ConnectDB();
		
		if ($orig_trans == 'A') {
			$sql = 'UPDATE orders SET ord_payment_time = NULL, ord_cc_hold = "", ord_payment_received = "N" '
				.	'WHERE ord_id = ' . $ord;
		} else {
			// 'S' or 'D' or 'C' - fetch the order data
			$sql = 'SELECT * FROM orders WHERE ord_id = ' . $ord;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Function VoidTransaction() - Failed to retrieve order info so that it could be "
					. "updated:\r\n  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
				$_SESSION['sn_error'] .= " COULD NOT FETCH ORDERS RECORD. ORDER WAS NOT UPDATED!";
			} else {
				$row = mysqli_fetch_assoc($qry);
				extract($row);
				// $amt is always a positive value
				$newbal = $ord_fee_balance_due + $amt;
				if ($orig_trans == 'C') {
					$newpaidamt = $ord_fee_paid;
					$newcredits = $ord_fee_credits + $amt;		// ord_fee_cresits is normally negative
					$newcharge = $ord_cc_charge;
				} else {
					$newpaidamt = $ord_fee_paid + $amt; 		// ord_fee_paid is normally negative
					$newcredits = $ord_fee_credits;
					$newcharge = '';
				}
				if ($newbal > 0) {
					if (strlen($ord_cc_hold) > 0) $newpaid = 'H';
					else $newpaid = 'N';
					$newtime = "NULL";
				} else {
					$newpaid = 'Y';
					if (GoodDate($ord_payment_time)) {
						$newtime = "'" . date('Y-m-d H:i:s', strtotime($ord_payment_time)) . "'";
					} else {
						$newtime = "'" . date('Y-m-d H:i:s', time()) . "'";
					}
				}
				mysqli_free_result($qry);
			} // end of good fetch
			
			$sql = 'UPDATE orders SET ord_fee_paid = ' . $newpaidamt . ', ord_fee_credits = ' . $newcredits
				.	', ord_fee_balance_due = ' . $newbal . ', ord_fee_paid = ' . $newpaidamt
				.	', ord_cc_charge = "' . $newcharge . '", ord_payment_time = ' . $newtime
				.	' WHERE ord_id = ' . $ord;
		} // end of trans type of 'C', 'S', or 'D'
		
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Function VoidTransaction() - Failed to update order after successful void of '"
				. $trans_type . "' transaction:\r\n  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
			$_SESSION['sn_error'] .= " FAILED TO UPDATE ORDER AFTER SUCCESSFUL VOID!";
		}
		
		mysqli_close($conn);		
	} // end of update = true
*/	
	return $return;
} // end of function VoidTransaction()

?>