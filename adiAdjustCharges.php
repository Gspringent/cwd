<?php
include_once("adiInclude.php");
include_once("adiIncludePayments.php");
include_once("adiIncludeEmails.php");

SessionSet(false, "adiAdjustCharges");

/*
	NOTE! To credit a charge Payeezy requires the trans id AND the auth code of 
	  the CHARGE, not of the approval! Effective 1/1/2016, all routines should
	  update the auth code ONLY when a delayed capture is done.  Do NOT update
	  it for an "additional" sale.
	
	2022-11-08
		Initialize fields to prevent posting of errors when read fails.
	2022-06-22
		Testing replace vs window.replace.
	2021-08-09
		Dropped references to ord_posted_time. No longer used.
	2021-08-05
		Removed duplicate declaration for $new_posted_time.
		Removed variable $posted. It was assigned but never used for anything.
	2021-06-14
		Corrected undefined variables.
	2021-06-06
		Adjusted for StatusSet() now also setting due date.
	2021-06-04
		Modified for new parameters for StatusSet().
	2021-05-22
		Replaced StatusGet() with StatusSet().
		Allowed System Admins to change credit card convenience fee.
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2021-01-20
		Changed to use new function StatusGet(). Instead of using $redostatus to
		  determine if needed, it is called for every 'update'.
		Changes are saved, then that function is called, the record is again updated.
		Added logic just before save to test all date fields. If date is good, it is
		  formatted with single quotes. If not, NULL is substituted.
	2020-07-09
		Finalized for removal of chargeback functionality.
	2020-06-17
		Moved all chargeback functionality to new page adiChargebackEnter. Removed
		  or commented out all related logic.
	2019-11-14
		Only block chargeback user accounts by phone number if account is currently Active.
	2019-11-13
		Modified chargeback logic to simplify and to better block users involved
		  in a chargeback order.
	2019-11-08
		Changed link for Chargebacks List to go to new page.
	2019-09-24
		Added link to ChargebacksList. Only visible to System Admins.
	2019-08-28
		Added calledby param to CalcDueDate calls.
	2019-08-26
		Added the prod_id parameter to the 2 calls to CalcDueDate.
	2019-08-23
		Added recalculation of ord_due_date when changes are saved.
	2019-04-03
		Corrected test on ord_print_by to test for "ADI" versus just "A". There
		  were no tests for "C" or "CAM".
		Default has been changed from "C" to "CAM". Orders table has been updated
		  to be sure field contains "CAM" versus just "C".
		Problem caused by field cam_print_who being just "C". cam table has been 
		  resturctured to 3 characters with default of "CAM".
		Option 'N' (don't offer) for cam_print_who has been changed to 'N/A'.
	2019-01-16
		Program was not allowing fee increase adjustment for credit card orders that
		  had no card info.  Fixed by adding ord_cc_hold test to logic.
	2018-10-04
		Allow only system admins to adjust charges after an an order is cancelled.
	2018-04-26
		Corrected bad field name in chargeback routine.
	2018-03-12
		Chargebacks info is now stored in pfp_data table. Both cardholder and
		 agent are now blocked if they are a user.
	2018-02-06
		Added recording of chargeback to new chargebacks table and blocking of
		 payor user (if user) from further credit card payments.
	2017-11-11
		Changed chargeback routine to collect only the ADI share from the client.  
		 If already billed, a transaction is used.  If not billed, the shares are
		 adjusted to reflect only the ADI share. No chargeback fee is now added.
		Added tests and die() error messages if no record for the original credit
		 card approval is found.
		Added message if the adjustment will result in charges more than twice
		 that of the original approval.  User is advised to adjust the charges to
		 no more than that amount or remove the hold and have cardholder re-enter.
	2017-08-17
		Fixed remaining "$$" to be "${$}".
	2017-08-08
		Added logic to add inspection record, if not already there, when order is
		 no charged.  
	2017-08-02
		Added SessionSet(), verified/fixed all window.location.replace, removed
			any SessionLink due to using global $sid.
	2017-03-23
		PHP 7 changes completed by Bruce.
	2017-03-04
		Removed logic that tries to get auth code from pfp_return. It should now
		 always be in the pfp_auth field in that record.
		When doing credit, search pfp_data first for a Delayed Capture. Only if  
		 one is NOT found should we search for a Sale.
	2016-08-10
		Added third parameter to calls to ProcessCardTransaction() so that we can
		isolate "zero amount" errors.
	2016-01-26
		Final adjustments for new voids system.
	2016-01-15
		Added the case number to ord_cc_refund for chargebacks.
		Completed testing.
	2016-01-02
		Added new parameter for emails to indicate if previous transaction has
		  been voided.
	2015-12-25
		All data is now prepared before any credit card transaction is attempted.
		  The values to use are loaded into the "new_" fields.
		If a credit card transaction is needed, it is done next. If a transaction
		  has already been done today (Pacific Time), that transaction is voided.
		Should the transaction(s) fail, the record is not updated.
		Should the record update fail, no email is sent and an error occurs.
		Should the email fail, the user is notified.
	2015-12-23
		Payeezy will reject a credit transaction if the charge has not yet been posted.
		Added call to new function GetLastTransaction() in adiIncludePayments to 
		test for same-day charge.  If found, the charge must be voided instead of 
		credited.  If not a full refund, a new charge must be submitted for the lower
		amount.
	2015-12-22
		If a credit card order is no-charged after being charged, keep all credit card info.
	2015-12-10
		All Payeezy transactions should refer to the APPROVAL's transaction ID and 
			authorization code. DO NOT overwrite the Authorization Code on
			subsequent transactions. [We only store 1 in the database.]
		Payeezy credits should use the charge's reference number, not the approval's.
		Voids were being rejected due to amount being zero.  Set to balance due.
		Adjusted accordingly.
	2015-10-13
		Updated for Payeezy.
	2015-09-10
		Updated mysql_ functions.
	2015-08-27
		Added "Cgs" email to net positive adjustments where there was a credit card hold.
		(Email if charges have already been captured is already in place.)
		
	2015-02-26
		Processed by HTML_to_CSS.

	2015-01-13
		Made HTML5/CSS2 compatible.
		Adjusted code for new custom lender forms (lender_id > -1 versus lender_id > 0);
		Charges for optional items no longer show if that option is not selected OR
			the record shows non-zero fee.
			
	Extensive modifications July 20, 2013.
	
	This page allows adjustments of the charges for an order. 

	NOTE: "totals", "paid", "credits" and "refunded" are not editable on this page.  They
		can only be changed by button clicks. Sales tax is recomputed for any change, but
		nothing is now done with that data.
		
	Adjustments affect up to 4 records:
		1 - The order record, in some manner
		2 - Addition of a informational-only "discounts" record.
		3 - If the order has already been posted to the client's account, 
			a transactions record is added for the net difference in charges.
		4 - An orders_history record is added to record the change.
		
	The actions taken are dependent upon the status of the order:
		If the order has not been delivered and has not been posted, the individual charges are updated,
		the new balance and shares are computed.  If a balance/credit is due, it is handled at delivery.
	 
	 	If the order has been delivered but not billed, the individual fields are updated and the new 
		balance computed.  If electronic payment, the new balance is credited/charged.  If not, the 
		client is notified to send/collect accordingly.
		
		If the order has been billed, only the amounts paid or refunded and balance due fields are changed. 
		If not a zero balance, any electronic payment credits/debits are processed.  If a change to the shares
		or net results, a transaction record is added.
		
	Separate History records are added for adjustment and automatic charge or credit.
	
*/	
	
// Test for valid session:
if (!isset($_SESSION['sn_order']))			die("AdjustCharges: Missing Order ID.");

// Get session vars.
$ut 		= $_SESSION['sn_user_type'];
$un			= $_SESSION['sn_user_name'];
$id			= $_SESSION['sn_order'];

if ($ut != "System Admin" && $ut != "Client Admin") {
	$err = "You are not authorized to use this page.";
}
if ($ut == "Public User" || !$un > '') 	die("Restricted access.");

function AddToNotes($txt='')
{
	global $new_notes;
	if ($txt == '') return;
	$txt = date('Y-m-d', time()) . " - " . $txt;
	if ($new_notes > '') {
		$new_notes .= "\r\n" . $txt;
	} else {
		$new_notes = $txt;
	}
}

function AddToPopUp($var='', $add='')
{
	if (!$var > '' || !$add > '') return;
	global ${$var};
	if (${$var} > "") ${$var} .= "\\n\\n";
	${$var} .= $add;
}

function KillLastHistory($id=-1)
{
	global $conn;
	$sql = "DELETE FROM orders_history WHERE hist_id = " . $id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed when deleting adjustment history record: " . mysqli_error($conn));
		return false;
	} elseif (mysqli_affected_rows($conn) == 0) {
		trigger_error("No history record deleted: " . $sql);
		return false;
	}
	return true;
}

// Navigation
PagePut('adiAdjustCharges.php');

$lnk = '';
$insp_id = -1;
$insp_status = -1;
$upt_status = 'Unknown';
$upt_balance_due = 0;
$prev_discounts = 0;
$posttime = date('Y-m-d H:i:s', time());
$err = '';
$msg = '';

$action 	= NullPost('action', 'reload');
$saved  	= NullPost('saved', 'Y');
$adjType	= NullPost('adjType', '');
$showinstr 	= NullPost('showinstr', "N");

if (!isset($_POST['action'])) $firstpass = 'Y';
else $firstpass = 'N';

// for credit cards
$cc_amt		= 0;
$cc_trans	= "";
$cc_id		= "";
$cc_auth	= "";
$cc_comment	= "";
$transdone	= false;

$voiddone 	= false;
$voidtext	= '';		// used for void emails.
$voidedtrx	= "";
$voidedamt	= 0;
$voidedref	= "";
$voids 		= array();

// for discounts table
$discount_adi		= 0;
$discount_cam		= 0;
$discount_total 	= 0;
$discount_desc 		= '';
$net_report			= 0;
$net_lender 		= 0;
$net_inspection		= 0;
$net_rush 			= 0;
$net_payment		= 0;
$net_printing		= 0;
$net_handling		= 0;
$net_shipping		= 0;
$net_tax_state		= 0;
$net_tax_county		= 0;
$net_tax_local		= 0;
$net_tax_fed		= 0;

// for transactions table
$transaction_amt 	= 0;
$transaction_desc 	= '';

// for history records
// array(hist_action, hist_note, hist_amount, hist_email_type, hist_reason);

$histdata		= array();
$HistID			= -1; 		// Used for adjustment history record.
$HistRec		= -1;		// Used for credit card charge/credit. 
$hist_email		= "";		// Type of email to send (Ack, Cgs, Pmt, Ref, "")

$charge_amt 	= 0;
$charge_desc	= '';
$msgtext		= '';

// for queried variables to prevent errors due to query failure.
$cam_name 			= '';
$ca_name			= '';
$cam_tax_state_pct	= 0;
$cam_tax_county_pct	= 0;
$cam_tax_local_pct	= 0;
$cam_tax_federal_pct= 0;
$ord_payment_method	= '';
$ord_payment_received='';
$ord_payment_time	= '';
$ord_fee_total 		= 0;
$ord_fee_balance_due= 0;
$ord_fee_balance_due= 0;
$ord_fee_paid		= '';
$ord_fee_credits	= 0;
$ord_update_for		= '';
$ord_update_by		= '';
$ord_lender_id		= -1;
$ord_inspect		= '';
$ord_rush			= '';
$ord_print			= '';

// flags
$billed 		= false;
$charged		= false;
$delivered		= false;
$postdiscount	= true;
$adjustshares	= false;
$specialprice	= false;

$conn = ConnectDB();

// Get the order data.
if ($err == '') {
	$sql =	"SELECT orders.*, cam.*, ca1.ca_name, ca1.ca_inspections_enable, products.*, "
		.	"inspections.*, addendums.*, lender_forms.*, lender_uploads.*, spcl_price "
		.	"FROM orders "
		.	"INNER JOIN cam ON orders.ord_cam = cam.cam_id "
		.	"INNER JOIN ca1 ON orders.ord_ca = ca1.ca_id "
		.	"INNER JOIN products ON orders.ord_prod_id = products.prod_id "
		.	"LEFT JOIN inspections ON orders.ord_inspect_id = inspections.insp_id "
		.	"LEFT JOIN addendums ON orders.ord_adden_id = addendums.adden_id "
		.	"LEFT JOIN lender_forms ON orders.ord_lender_id = lender_forms.lender_id "
		.	"LEFT JOIN lender_uploads ON orders.ord_id = lender_uploads.uploads_ord "
		.	"LEFT JOIN special_pricing ON orders.ord_ca = special_pricing.spcl_ca"
		.	" AND orders.ord_prod_id = special_pricing.spcl_prod "
		.	"WHERE ord_id = " . $id;
	$qry = mysqli_query($conn, $sql);
	
	if (!$qry) {
		trigger_error("Failed retrieving data: " . mysqli_error($conn) . "  SQL: " . $sql);
		$err = "Unable to retrieve order info.  Please try changing the charges later.  If the "
			 . "problem persists, contact Tech Support with the order ID, " . $id . ".";
			 
	} elseif (mysqli_num_rows($qry) == 0) {
		trigger_error("No records returned for order ID " . $id . ".");
		$err = "Some of the data for this order is missing. If the problem persists, contact "
			. "Tech Support with the order ID, " . $id . ".";
		mysqli_free_result($qry);
		
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		if (is_null($insp_id)) {
			$insp_id = -1;
			$insp_status = -1;
		}
		if (is_null($spcl_price)) {
			$spcl_price = 0;
			$specialprice = false;
		} else {
			$specialprice = true;
		}
		if ($ord_status == "Cancelled") {
			$err = "This order has been cancelled so no adjustments are allowed. "
				. "Please email Tech Support with the changes you need made.";
		}
	}
}  // end of no errors
	

// If this is an Update, see if the original order has a balance due.	
if ($err == '' && $ord_update_for > '') $ord_fee_updated_order = GetUpdatedOrderBalance($ord_update_for);
else $ord_fee_updated_order = 0;

// If this order was updated, get the updates info.
$aryUpdates = array();
$UpdatesTotal = 0;

if ($err == '') {
	$aryUpdates = GetUpdatesInfo($ord_number);
	if (count($aryUpdates) > 0) {
		foreach ($aryUpdates as $idx => $ary) {
			$UpdatesTotal = $UpdatesTotal + $ary['ord_fee_balance_due'];
		}
	}
}

// Get the total of any previous discounts.
if ($err == '') {
	$sql = "SELECT SUM(dis_total) AS `prev_discounts` FROM discounts WHERE dis_ord = " . $id;
	$qry = mysqli_query($conn, $sql)
;
	if (!$qry) {
		$prev_discounts = 0;
		// make silent.
		trigger_error("Unable to retrieve previous discounts: " . mysqli_error($conn)
			. "  SQL: " . $sql);
			 
	} elseif (mysqli_num_rows($qry) == 0) {
		$prev_discounts = 0;
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		if (is_null($prev_discounts)) $prev_discounts = 0;
		mysqli_free_result($qry);		
	}
}

// Get the new values.
if ($err == '') {
	if ($action == "reload") { 
		// Initialize values from record.
		$new_fee_report 	= $ord_fee_report;
		$new_fee_lender 	= $ord_fee_lender;
		$new_fee_inspection = $ord_fee_inspection;
		$new_fee_rush 		= $ord_fee_rush;
		$new_fee_payment 	= $ord_fee_payment;
		$new_fee_printing 	= $ord_fee_printing;
		$new_fee_handling 	= $ord_fee_handling;
		$new_fee_shipping 	= $ord_fee_shipping;
		$new_fee_tax_state 	= $ord_fee_tax_state;
		$new_fee_tax_county	= $ord_fee_tax_county;
		$new_fee_tax_local 	= $ord_fee_tax_local;
		$new_fee_tax_fed 	= $ord_fee_tax_fed;
		$new_fee_total		= $ord_fee_total;
		$new_fee_paid		= $ord_fee_paid;
		$new_fee_credits	= $ord_fee_credits;
		$new_fee_balance_due= $ord_fee_balance_due;
		$adjustment_reason  = '';
		$action = '';
		$saved = "Y";

	} else {
		
		$new_fee_report 	= TextToNumber($_POST['new_fee_report']);
		$new_fee_lender 	= TextToNumber($_POST['new_fee_lender']);
		$new_fee_inspection = TextToNumber($_POST['new_fee_inspection']);
		$new_fee_rush 		= TextToNumber($_POST['new_fee_rush']);
		$new_fee_payment 	= TextToNumber($_POST['new_fee_payment']);
		$new_fee_printing 	= TextToNumber($_POST['new_fee_printing']);
		$new_fee_handling 	= TextToNumber($_POST['new_fee_handling']);
		$new_fee_shipping 	= TextToNumber($_POST['new_fee_shipping']);
		$new_fee_tax_state 	= TextToNumber($_POST['new_fee_tax_state']);
		$new_fee_tax_county	= TextToNumber($_POST['new_fee_tax_county']);
		$new_fee_tax_local 	= TextToNumber($_POST['new_fee_tax_local']);
		$new_fee_tax_fed 	= TextToNumber($_POST['new_fee_tax_fed']);
		$new_fee_total		= TextToNumber($_POST['new_fee_total']);
		$adjustment_reason	= NullPost('adjustment_reason');
	}
}

// These values are initialized here, but may be changed before order record is updated.
if ($err == '') {
	// set vars dependent upon data.
	$new_ck_number		= $ord_ck_number;
	$new_cc_last4		= $ord_cc_last4;
	$new_cc_auth_code	= $ord_cc_auth_code;
	$new_cc_hold		= $ord_cc_hold;
	$new_cc_charge		= $ord_cc_charge;
	$new_cc_refund		= $ord_cc_refund;
	$new_fee_refunded 	= $ord_fee_refunded;
	$new_share_cam		= $ord_share_cam;
	$new_share_us		= $ord_share_us;
	$new_net_amount		= $ord_net_amount;
	$new_payment_method = $ord_payment_method;
	$new_payment_received = $ord_payment_received;
	$new_discount		= 0;
	$new_discounted		= $ord_discounted;
	$new_notes			= $ord_notes;
	$new_payment_time	= $ord_payment_time;
	$new_cancelled_by 	= $ord_cancelled_by;
	$new_payor_name		= $ord_payor_name;
	$new_payor_company	= $ord_payor_company;
	$new_payor_email	= $ord_payor_email;
	$new_payor_phone	= $ord_payor_phone;
	
	$new_fee_paid		= $ord_fee_paid;
	$new_fee_credits	= $ord_fee_credits;
	$new_fee_refunded	= $ord_fee_refunded;
	$new_fee_balance_due = $ord_fee_balance_due;
	
	$delivered			= GoodDate($ord_delivered_time);
	$billed				= GoodDate($ord_billed_time);
	$charged 			= $ord_cc_charge > '';
	$refunded			= $ord_cc_refund > '';
}
	
if ($err == '') {
	// Format home address for display.
	$addr = trim($ord_home_house . " " . $ord_home_street);
	if ($ord_home_unit > '') $addr .= " #" . $ord_home_unit;
	if ($ord_home_city > '') $csz = $ord_home_city;
	else $csz = '';
	if ($csz > '') $csz .= ", ";
	$csz .= $ord_home_state;
	$csz = trim($csz . "  " . $ord_home_zip);
	
	// Format product name for display.
	$report_name = BuildProductName($prod_display_name, $adden_name, $lender_name, $uploads_bank, $ord_update_for);
}

// All data is now loaded/refreshed. Test for non-adjustable order.
if ($err == '' && $ord_status == "Cancelled" && $firstpass == "Y") {
	$msg .= "This order has been cancelled, so no adjustments are permitted. If the information "
		.	"for this order is incorrect, contact Tech Support to make changes.";
	$action = "cancel";
}
// Test for already being No Charge.
if ($err == '' && $firstpass == "Y" && $ord_payment_method == "(No Charge)") {
	$msg .= "This order has already been no-charged, so no adjustments are permitted. If the information "
		.	"for this order is incorrect, contact Tech Support to make changes.";
	$action = "cancel";
}

// If no update reason given, clear action.
if ($err == '' && $action == "save") {
	if (strlen($adjustment_reason) < 6) {
		$msg .= "You must enter a reason for the change.  (Minimum of 6 characters.)";
		$action = '';
	}
}

if ($err == '' && $action == "save" && $adjType == "Payment Reversed") {
/*
	The order balance is updated, amt paid set to zero, the payment info is cleared, payment_received
		is set to either "N" or "E", as needed, and ord_status is tested/changed.
	If already billed:
		If payment by check, NO adjustment is entered.  It is up to them to collect, if needed.	
		If Credit Card, adjustment for amount paid to client is made. 
	If not billed:
		If payment by check, no further changes.
		If Credit Card, hold info is also cleared. 
	NO SHARES ARE CHANGED. No reason to.  They are computed on the products, not on what has been paid.
	NOTES are updated with the details of the reversed payment.
	NO EMAIL IS SENT. (We don't have one for reversals.)
*/
	$amt = $ord_fee_paid * -1;
	
	// Save the old payment info to be used in notes.
	$txt = "Reversed payment of $" . number_format($amt, 2) . " made ";
	
	$adjustshares = false;

	if ($ord_payment_method == "Check" || $ord_payment_method == "At Closing") {
		if ($ord_ck_number > '') $txt .= "by Check # " . $ord_ck_number;
		else $txt .= "by check";
		
	} elseif ($ord_payment_method == "Money Order") {
		$txt .= "by Money Order";
		if ($ord_ck_number > '') $txt .= " " . $ord_ck_number;
		
	} elseif ($ord_payment_method == "Cash") {
		$txt .= "in cash";
		if ($ord_ck_number > '') $txt .= ", Receipt # " . $ord_ck_number;
		
	} else {
		$txt .= "by Credit Card ending in -" . $ord_cc_last4 
			. ".\r\n  The authorization code was " . $ord_cc_auth_code
			. ".\r\n  The transaction ID was " . $ord_cc_charge; 
		// the transaction IDs should be in history, if needed.
	}
	$txt .= ".";
	AddToNotes($txt);
	
	$new_payment_time	= '';
	$new_ck_number		= '';
	$new_cc_last4		= '';
	$new_cc_auth_code	= '';
	$new_cc_hold		= '';
	$new_cc_charge		= '';
	$new_cc_refund		= '';
	$new_payor_name		= '';
	$new_payor_company	= '';
	$new_payor_email	= '';
	$new_payor_phone	= '';
	
	$msgtext = "The payment was reversed successfully.";
	
	if ($ord_payment_method == "Credit Card") {
	// For $adjType == "Payment Reversed", be sure that Credit goes against
	//	amount paid, not toward credits.	
		if ($charged) {
			
			// TEST FOR VOID BEFORE SENDING THIS EMAIL!
			$cc_amt		= $amt;
			$cc_trans	= "C";
			$cc_comment = "Reverse payment.";
			$hist_email = "Ref";
			
			if ($billed) {
				// reduce what we owe the client.
				$transaction_amt = $amt * -1;
				$transaction_desc = "Payment reversed.";
			}
			
		} else {
			// must be the original approval amount or it will fail.
			$cc_amt		= $amt;
			$cc_trans	= "V";
			$cc_comment = "Void approval.";
			$hist_email = "";
		}
		
	} else {
		$new_fee_paid = 0;
		$hist_email = "";
		// We don't have a "payment reversed" email.
		AddToPopUp("msgtext", "As the customer "
		.	"received an email when the payment was applied, you should contact them "
		.	"to let them know it was reversed and that payment is again due.");
		$action = "update";	// skips all CC activity.
	}
		
	$histdata[] = array("Payment Reversed", $adjustment_reason, $amt, $hist_email);
	
} // end of payment reversal

if ($err == '' && $action == "save" && $adjType == "Credit Remaining") {
/*
	Simple.  Converts the outstanding balance into a credit, resets the status, adds a discount record.
	No transations, no credit card charge, no email.
	Client eats entire discount, no matter what it was for.
*/
	if (!$new_fee_balance_due > 0) {
		trigger_error("Credit Remaining called when balance due is zero.");
		$msg = "There is no remaining balance to credit.";
		$action = "reload";
		
	} else {
		$new_discounted		= "Y";
		$new_adjusted		= "Y";
		$discount_total 	= $ord_fee_balance_due;
		$discount_cam		= $ord_fee_balance_due;
		$discount_adi		= 0;
		$discount_desc 		= 'Remaining balance credited.';
		
		$new_fee_credits = $ord_fee_credits - $ord_fee_balance_due;
		
		if (!$billed) {
			// adjust the shares.  client eats all. we still get our share.
			$new_share_client = $ord_share_cam - $ord_fee_balance_due;
			if ($new_share_client < 0) $new_share_client = 0;
			if ($ord_payment_method == "Credit Card") {
				$new_net_amount = $ord_net_amount - $ord_fee_balance_due;
				if ($new_net_amount < 0) $new_net_amount = 0;
			}
		}
			
		$adjustshares	= false;
		$msgtext = 	"The remaining balance was credited. There is now nothing due.";
		$histdata[] = array("Credit Remaining", $adjustment_reason, $ord_fee_balance_due, "", "");
		$action = "update";
		
	} // end of there is a remaining balance.
} // end of Credit Remaining

if ($err == '' && $action == "save" && $adjType == "No Charge") { 

	$new_payment_method 	= "(No Charge)";
	$new_payment_received 	= "Y";
	$new_discounted			= "Y";
	$new_adjusted			= "Y";
	
	$discount_total 	= $ord_fee_total;
	$discount_adi		= $ord_share_us;
	$discount_cam		= $discount_total - $discount_adi;
	$discount_desc 		= 'Order no-charged.';
	
	$msgtext = "The order has been no-charged.";
	$adjustshares 	= false;

	$refund = ($ord_fee_refunded + $ord_fee_paid) * -1;
	
	if ($refund < 0) {
		trigger_error("No-charge for order " . $ord_number . " resulted in negative refund.");
		$msg .= "The no-charge resulted in a negative refund amount, so there is a problem "
			.	"with this order's balance. Your adjustment has been cancelled.\\n\\n"
			.	"Contact Tech Support so that they can review this order.";
		$action = "reload";
			
	} elseif ($refund == 0) {
		// charges have already been refunded, so no action is needed
		//	except to try to void a credit card hold.
		if ($ord_fee_paid == 0) {
			AddToPopUp("msgtext", "Nothing was ever paid, so no refund is due.");
			
			// if a hold was done, try to void it.
			if ($ord_payment_method == "Credit Card" && $ord_cc_hold > '' && $ord_cc_charge == '') {
				$cc_amt		= $ord_fee_balance_due;
				$cc_trans	= "V";
				$cc_comment = "Order no-charged.";
				$hist_email = "";
			}
		} else {
			// This should never happen...
			trigger_error("Order " . $ord_number . ": Payment already refunded when order no-charged.");
			AddToPopUp("msgtext", "Amount paid has already been refunded.");
		}
		
	} else {
		// a refund is needed.
		if ($ord_payment_method == "Credit Card") {
			$cc_amt		= $refund;
			$cc_trans	= "C";
			$cc_comment	= "Order no-charged.";
			$hist_email = "Ref";
			
			if ($billed) {
				// the refund will be added to the record after the card credit is successful.
				// Reduce what we owe the client with a transaction.
				$transaction_amt = $refund * -1;
				$transaction_desc = 'Order no-charged.';
				AddToPopUp("msgtext", "As the order has been billed, an adjustment will "
					. "appear on your next statement for the refund.");
			}
			
		} else {
			// not credit card - the refund will post when it is entered manually.
			AddToPopUp("msgtext", "Note that you are responsible for "
				. "refunding the customer the amount of $"
				. number_format($refund, 2) . ".");
		}
	}
	
	if ($billed) {
		$new_fee_credits = $ord_fee_total * -1;
		// This should produce a negative balance.  The refund of that amount will post when
		//	the credit is issued to the card or the client mails the check.
	} else {
		// Not billed. Zero charges, credits and shares, but not paid or refunded.
		$new_fee_report = 0;
		$new_fee_lender = 0;
		$new_fee_inspection = 0;
		$new_fee_rush = 0;
		$new_fee_payment = 0;
		$new_fee_printing = 0;
		$new_fee_shipping = 0;
		$new_fee_handling = 0;
		$new_fee_tax_state = 0;
		$new_fee_tax_county = 0;
		$new_fee_tax_local = 0;
		$new_fee_tax_fed = 0;
		$new_fee_updated_order = 0;
		$new_fee_total = 0;
		$new_fee_credits = 0;
		$new_share_cam = 0;
		$new_share_us = 0;
		$new_net_amount = 0;
	}
	
	$histdata[] = array("Order No-Charged", $adjustment_reason, $ord_fee_paid, $hist_email);
	if ($cc_amt == 0) $action = "update";
	
} // end of no charge

	
if ($err == '' && $action == "save" && $adjType == "Adjustment") { 
	// all totals, sales tax calculations and convenience fee calculations
	//	are done by javascript function ChangedAmt().
	
	// NOTE: Do NOT change ord_fee_credits! ord_fee_total has been adjusted,
	//			so no credit is necessary.
	
	$msgtext = "Your adjustment has been made.";
	
	// Calculate the net changes and build text for order notes.
	$net_total = 0;
	$new_total = 0;
	$old_total = 0;
	$notestxt = '';
	$a = array(
		"report" => "Report Fee", 
		"lender" => "Custom Lender Fee",
		"inspection" => "Inspection Fee", 
		"rush" => "Rush Processing Fee", 
		"payment" => "Processing Fee",
		"printing" => "Printing Fee",
		"handling" => "Handling Charge", 
		"shipping" => "Shipping Charges"
	);
	foreach($a as $i => $v) {
		$net = "net_fee_" . $i;
		$new = "new_fee_" . $i;
		$old = "ord_fee_" . $i;

		${$net} = ${$new} - ${$old};
		$net_total = $net_total + ${$net};
		$new_total = $new_total + ${$new};
		$old_total = $old_total + ${$old};
		if (${$net} != 0) {
			$notestxt .= "\r\n - " . $v . " adjusted from " . number_format(${$old}, 2)
					. " to " . number_format(${$new}, 2) . ".";
		}
	}
		
	$tax = array(
		"tax_state", "tax_county", "tax_local", "tax_fed"
	);
	$net_sales_tax = 0;
	$new_sales_tax = 0;
	$old_sales_tax = 0;
	foreach ($tax as $i) {
		$net = "net_fee_" . $i;
		$new = "new_fee_" . $i;
		$old = "ord_fee_" . $i;
		${$net} = ${$new} - ${$old};
		$net_sales_tax = $net_sales_tax + ${$net};
		$new_sales_tax = $new_sales_tax + ${$new};
		$old_sales_tax = $old_sales_tax + ${$old};
	}
	if ($net_sales_tax > 0) {
		$notestxt .= "\r\n - Sales Tax adjusted from " . number_format(${$old}, 2)
				. " to " . number_format(${$new}, 2) . ".";
	}
	
	$net_total = $net_total + $net_sales_tax;
	$new_total = $new_total + $new_sales_tax;
	$old_total = $old_total + $old_sales_tax;
	
	if (strlen($notestxt) > 75) {
		// format notes for multiple lines with total line.
		$notestxt = "Adjustment to charges:" . $notestxt;
		if ($net_total > 0) {
			$notestxt .= "\r\n  Net upcharge: $" . number_format($net_total, 2);
		} else {
			$notestxt .= "\r\n  Net discount: $" . number_format($net_total * -1, 2);
			$new_discounted = "Y";
		}
	} else {
		$notestxt = substr($notestxt, 5);
	}

	if ($net_total == 0 && $notestxt == '') {
		$msg .= "No changes were found so no adjustment has been made.\\n\\n";
		$action = 'reload';
		
	} elseif ($new_fee_total == 0) {
		$msg .= "It appears that you are trying to 'No Charge' this order. Please "
			.  "use that button instead of making individual adjustments.  We'll "
			.  "handle everything for you.\\n\\nYour adjustment has been cancelled.\\n\\n";
		$action = 'reload';
		
	} else {
		
		AddToPopUp("msgtext", " The charges for this order were ");
		if ($net_total < 0) $msgtext .= "reduced by $" . number_format($net_total * -1, 2) . ".";
		else $msgtext .= "increased by $" . number_format($net_total, 2) . ".";

		// The "new" discount for updating the record is the total of old + new.
		$new_discount   = ($new_discount * -1) + $prev_discounts;
					
/*
	What happens next depends upon:
		(1) Has a credit card been charged?
		(2) Has the order been billed?
		(3) Has the order been delivered?

	If customer's card has already been charged, we can only refund the net difference.
	We can no longer add charges to a previously-captured card.
		If billed, add a transaction for the difference. Don't change the shares. 
		If not billed, change the share but don't do a transaction.
	
	If not already charged, adjust the shares.  
		If it is currently delivered and is credit card, capture the new balance
			either as a delayed capture or a sale. 
		If not currently delivered, nothing further is required.
*/

		if ($charged) {			
			if ($net_total > 0) {
				$msgtext = "We cannot add charges to a delivered order.\\n"
					. "The best solution is to have the customer enter a new order then, "
					. "if needed, adjust the cost of the new order before they pre-approve "
					. "their card.";
				$action = '';
				$adjType = '';
			} else {
				$cc_comment = "Discount.";
				$cc_trans = "C";
				$cc_amt = $net_total * -1;
				$cc_id = $ord_cc_charge;
				$hist_email = "Ref";
			}
			
		} else {
			// not yet charged
			// if credit card not charged, see if customer should be notified of increase.
			// if new total amount is > orginal approved amount, send an email
			if ($ord_payment_method == "Credit Card" && $net_total > 0
					&& $ord_cc_hold > '') {
				$sql = "SELECT pfp_amt FROM `pfp_data` "
					. "WHERE pfp_ord = " . $ord_id
					. " AND pfp_trx = 'A'"
					. " AND pfp_result = 'Ok'"
					. " ORDER BY pfp_time DESC";
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					trigger_error("Failed getting original approval amount: " 
						. mysqli_error($conn)
						. "  SQL: " . $sql);
					mysqli_close($conn);
					$txt = '<span style="color:red; fontsize:120%">'
						.	'<b>Cannot Adjust Charges</b></span><br><br>'
						.	"We could not retrieve the data for the original credit card "
						.	"approval so we can't make this adjustment.  Please advise "
						.	"Tech Support so that they can research and fix.<br><br>"
						.	'<a href="adiOrderInfo.php">Return to Order Info</a>';
					die($txt);
			
				} elseif (mysqli_num_rows($qry) == 0) {
					trigger_error("No record returned when getting original approval amount "
							. "for order " . $ord_id);
					mysqli_free_result($qry);
					mysqli_close($conn);
					$txt = '<span style="color:red; fontsize:120%">'
						.	'<b>Cannot Adjust Charges</b></span><br><br>'
						.	"The data for the original credit card approval is missing, "
						.	"so we can't make the adjustment. As this indicates a problem "
						.	"with the approval, please advise Tech Support "
						.	"so that they can research and fix.<br><br>"
						.	'<a href="adiOrderInfo.php">Return to Order Info</a>';
					die($txt);
					exit;
					
				} else {
					$row = mysqli_fetch_row($qry);
					$orig_approval = $row[0];
					mysqli_free_result($qry);
				}
				
				$testamt = $ord_fee_balance_due + $net_total;
				if ($testamt > ($orig_approval)) {
					$msg .= "\\nIMPORTANT!\\n\\n"
						.	"The new total charge exceeds the amount originally "
						.	"approved by the card holder. This means that the charge "
						.	"transaction will fail when you try to deliver the order.\\n\\n"
						.	"You MUST either reduce the charges to $"
						.	number_format($orig_approval * 2, 2) . " or less OR remove the "
						.	"current hold on the card and send a new Reminder to the "
						.	"cardholder so that they can approve the higher amount.\\n";
					$action = '';
					$adjType = '';				
				}
				if ($testamt < $orig_approval) {
					$hist_email = "Cgs";
				}
			} // end of credit card with increase
		} // end of not charged.
		
		if ($billed) {
			$adjustshares = false;
			if ($ord_payment_method == "Credit Card") {
				// Add to or reduce what we owe the client.
				$transaction_amt = $net_total;
				if ($net_total < 0) $transaction_desc = "Credit after charges billed.";
			}
			// if billed and not credit card, client gets/pays amount of adjustment.
		
		} else {
			// compute shares
			$adjustshares = true;
		}
		
		// set payment received
		$testamt = $ord_fee_balance_due + $net_total;
		
		if ($testamt > 0) {
			if ($ord_payment_method == "Credit Card") {
				// if already charged, update was blocked above.  If not, it won't 
				//	be collected until delivery.  Either way, payment received doesn't change
				//	at this time.
				
			} elseif ($ord_payment_method == "At Closing") {			
				$new_payment_received = "E";
				
			} else {									
				$new_payment_received = "N"; 
			}
			
		} else {
			$new_payment_received = "Y";
		}
			
		// Set the amounts to be used for discounts. Client gets/absorbs all but 
		//	convenience fee and, if we print order, printing, handling, shipping.
		
		if ($net_total > 0) $discount_desc = "Charges adjusted.";
		else $discount_desc = "Charges discounted.";
		
		$discount_total = $net_total * -1;
		if ($ord_payment_method == "Credit Card") {
			$discount_adi = 0;
		}
		if ($cam_print_who == "ADI") {
			$print_fee = $net_fee_print + $net_fee_handling + $net_fee_shipping;
			$discount_adi = $discount_adi - $print_fee;
		}
		$discount_cam = $discount_total - $discount_adi;
		
		AddToNotes($notestxt);
		$new_adjusted = "Y";
		if ($net_total < 0) {
			$net_total = $net_total * -1;
			$new_discounted = "Y";
		}
		
		$histdata[] = array("Adjustment", $adjustment_reason, $net_total, $hist_email);
		
	} // end of valid data.
	
} // end of action = "save" and adjType = "Adjustment"


/*
	Process the changes.  Do any credit card transaction FIRST so that, if it fails, 
		the other updates are not done.  If successful or not needed, proceed.
		
	1)	Update the orders record. 
	2)	Add a history record. 
	3)	Add any needed transaction record.
	4)	Add any needed discount record.
	
*/

// Load the defaults for $cc_auth and $cc_id fields from existing data in record.
if ($err == '' && $cc_amt > 0) {

	$cc_auth = $ord_cc_auth_code;	// default

	// Now fetch Auth code from most recent successful original transaction of
	//	the proper type.
	// AS OF 03/01/2017: We now have enough pfp_auth data to not have to search
	//	the pfp_return to get it.  That has been eliminated.
	
	if ($cc_trans == "C") {
		$cc_id = $ord_cc_charge;
		// look first for a delayed capture. If not found, look for a sale.
		$sql = "SELECT pfp_pnref, pfp_auth FROM `pfp_data` "
			. "WHERE pfp_ord = " . $ord_id
			. " AND pfp_result = 'Ok'"
			. " AND pfp_auth > ''"
			. " AND pfp_trx = 'D' "
			. "ORDER BY pfp_time DESC";
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed getting original 'D' pnref & auth code: " . mysqli_error($conn)
				. "  SQL: " . $sql . "  Will attempt with defaults.");
		} elseif (mysqli_num_rows($qry) > 0) {
			$row = mysqli_fetch_row($qry);
			$cc_id = $row[0];
			$cc_auth = $row[1];
			mysqli_free_result($qry);
		} else {
			trigger_error("No Delayed Capture found for order " . $ord . ". Will search for Sale.");
			// none found.  look for sale.
			mysqli_free_result($qry);
			$sql = "SELECT pfp_pnref, pfp_auth FROM `pfp_data` "
				. "WHERE pfp_ord = " . $ord_id
				. " AND pfp_result = 'Ok'"
				. " AND pfp_auth > ''"
				. " AND pfp_trx = 'S' "
				. "ORDER BY pfp_time DESC";
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Failed getting original 'S' pnref & auth code: " . mysqli_error($conn)
					. "  SQL: " . $sql . "  Will attempt with defaults.");
			} elseif (mysqli_num_rows($qry) > 0) {
				$row = mysqli_fetch_row($qry);
				$cc_id = $row[0];
				$cc_auth = $row[1];
				mysqli_free_result($qry);
			} else {
				// defaults will be used.
				trigger_error("No Sale found for order " . $ord . ", either. Will attempt Credit with defaults.");
				mysqli_free_result($qry);
			}
		} // end of no D records found
		
	} else {
		// if we're doing a void here, it's due to a no charge voiding the hold.
		$cc_id = $ord_cc_hold;
		$sql = "SELECT pfp_pnref, pfp_auth FROM `pfp_data` "
			. "WHERE pfp_ord = " . $ord_id
			. " AND pfp_result = 'Ok'"
			. " AND pfp_auth > ''"
			. " AND pfp_trx = 'A' "
			. "ORDER BY pfp_time DESC";
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed getting original 'A' pnref & auth code: " . mysqli_error($conn)
				. "  SQL: " . $sql . "  Will attempt with defaults.");
		} elseif (mysqli_num_rows($qry) > 0) {
			$row = mysqli_fetch_row($qry);
			$cc_id = $row[0];
			$cc_auth = $row[1];
			mysqli_free_result($qry);
		} else {
			trigger_error("No Approval found for order " . $ord . ". Will attempt Void with defaults.");
			mysqli_free_result($qry);
		}
	}
} // end of transaction amount > 0

// Save the original settings.
if ($err == '') {
	$orig_trans	= $cc_trans;
	$orig_auth 	= $cc_auth;
	$orig_id 	= $cc_id;
	$orig_amt 	= $cc_amt;
}

/*
	RULES FOR SAME-DAY TRANSACTIONS.
	
	If the new transaction is a sale, it cannot be done the same
	day as the delayed capture.  Void the capture and re-submit
	it with a new amount.
	
	If the capture was done before today, submit the sale using
	the APPROVAL id and auth code. Multiple sales are allowed
	on the same day.
	
	Two credits cannot be done the same day. If there is a previous
	credit today, it must be voided and re-submitted with the total
	amount. Use the CAPTURE id and auth code. The combined credits
	done on any day cannot exceed the dollar amount of the capture.
	
	So...
	
	If it is a sale, check for same-day delayed capture.  If not 
	found, process.  If found, it and any subsequent transactions
	must be voided, totaled, and a new capture submitted.
	
	If it is a credit, check for previous same day credit.  If not 
	found, process.  If found, void the previous credit and and 
	re-submit a new credit for the total.
	
	To make all this cleaner...
	
	Get all transactions done today and total them and void them.
	Add that to new transaction being submitted, then submit
	a new sale or credit (or delayed capture, if one found) for
	the total amount.
	
*/
	
$voids = array();
$voidstotal = 0;
$UseDelayedCapture = false;
	

if ($err == '' && $action == 'save' && $cc_amt > 0 && $cc_trans != "V") {
	/*
		Get all transactions done today (before midnight Pacific time) that
		 have not been voided. Ignore any authorizations in the return.
		THERE SHOULD NEVER BE MORE THAN TWO UNVOIDED TRANSACTIONS IN A SINGLE DAY!
		  That would be an Authorization followed by a Delayed Capture.
		Payeezy allows multiple Sales in a single day but we do not due to
		 showing too many ADI transactions on the statement so, if a second
		 Sale is submitted, void the first one and submit a new one.  
	*/	
	$donetoday = GetLastTransaction($ord_id, '', true);
	if (is_array($donetoday)) {
		// there are unvoided transactions today
		// if not an authorization, each one must voided and a new
		//	transaction for the net amount done. (sale, delayed capture or credit)
		$authamt = 0;
		foreach ($donetoday as $i => $ary) {
			if ($ary['pfp_trx'] == "A") {
				// Trap amount authorized, but don't void.
				// NOTE: Prior to 2016-06-16, there can be multiple approvals 
				//	returned by GetLastTransaction(). This is because if a hold 
				//	was removed after the same day it was done, it can't be voided
				//	and we can't delete the	pfp_data record because we need it to 
				//	research complaints. Beginning 2016-06-16, those Approvals
				//	have their result code updated to '00x' when the hold is removed.
				//	This prevents them from being returned by the function.
				if ($authamt == 0) $authamt = $ary['pfp_amt'];
				
			} elseif ($ary['pfp_trx'] == "S") {
				if ($cc_trans == "D") {
					// If new transaction is Delayed Capture, there
					//  is an error.
					die("Cannot have a delayed capture after a sale.");
					
				} else {
					// Void the previous transaction and submit a new one.
					$voids[] = $ary;
				}
					
			} elseif ($ary['pfp_trx'] == "C") {
				if ($cc_trans == "D") {
					// If new transaction is Delayed Capture, there
					//  is an error.
					die("Cannot have a delayed capture after a credit.");
				} else {
					// Void the previous transaction and submit a new one.
					$voids[] = $ary;
				}
			
			} else {
				// previous transaction was a Delayed Capture
				// that transaction must be voided and delayed capture used again.
				$voids[] = $ary;
				$UseDelayedCapture = true;
			}
		} // end of foreach
		
	} elseif ($donetoday == "None") {
		// There are no unvoided transactions today. Move on.
	} else {
		// an error occurred
		$err = $donetoday;
	}
}

// if there are voids needed, process them.
// DO MATH, NOTES, UPDATE AND HISTORY AS EACH VOID IS SUCCESSFUL.

if ($err == '' && $action == 'save' && count($voids) > 0) {
	foreach ($voids as $i => $v) {
	
		$vals['trxtype'] 	= "V";
		$vals['tender']		= "C";
		$vals['authid']		= $v['pfp_auth'];
		$vals['origid']		= $v['pfp_pnref'];
		$vals['amt']		= number_format($v['pfp_amt'], 2, ".", "");  //decimal but no comma
		$vals['ord_id']		= $ord_id;
		
		if ($v['pfp_trx'] == "C") $vals['comment2'] = "Voided credit."; 
		elseif ($v['pfp_trx'] == "S") $vals['comment2'] = "Voided charge.";
		elseif ($v['pfp_trx'] == "A") $vals['comment2'] = "Voided approval.";
		else $vals['comment2'] = "Voided capture.";

		$results = ProcessCardTransaction($vals, $cam_cc_mode, "Adjust Charges: Voids");
		
		if (!is_array($results)) {
			trigger_error("Card result not an array when voiding transaction: " . $results);
			$msg .= "An attempt to void a previous credit card transaction failed, "
				. "so we could not complete your adjustment.\\n\\n"
				. "If the error recurrs, advise Tech Support so that they can investigate.\\n\\n"; 
			$action = "reload";
			break;
		
		} else {
			extract($results);
			
			if ($Transaction_Approved != "true") {
				// Void failed.
				$txt = "Void of a transaction was unsuccessful. "
						. "The reason given was '" . $EXact_Message . "'.";
				$txt .= " Original transaction was type " . $v['pfp_trx'] . ".";
				$txt .= " Tag used was " . $v['pfp_pnref'] . ".";
				$txt .= " Auth Num used was " . $v['pfp_auth'] . ".";
				trigger_error($txt);
				
				$msg .= "An attempt to void a credit card transaction done earlier today failed, "
					. "so we could not complete your adjustment.\\n\\n";
				if ($voiddone) {
					$msg .= "A PREVIOUS VOID WAS SUCCESSFUL, SO THIS ORDER IS OUT OF BALANCE.\\n\\n"
						. "Please contact Tech Support immediately.";
				} else {
					$msg .= "If the error recurrs, advise Tech Support so that they can investigate.\\n\\n";
				} 
				$action = "reload";
				break;
				
			} else {
				// good transaction
				
				// update pop-up text
				if ($voiddone) $msgtext .= "\\n";
				else $msgtext .= "\\n\\n";
				$voiddone = true;
				
				if ($v['pfp_trx'] == "D" || $v['pfp_trx'] == "S") $msgtext .= "A charge";
				elseif ($v['pfp_trx'] == "A") $msgtext .= "An approval";
				else $msgtext .= "A credit";
				$msgtext .= " transaction for $" . number_format($v['pfp_amt'], 2) . " was voided.";
				
				// Add to ord_notes.
				if ($v['pfp_trx'] == "D") $txt = "Voided Capture";
				elseif ($v['pfp_trx'] == "S") $txt = "Voided Charge";
				elseif ($v['pfp_trx'] == "A") $txt = "Voided Approval";
				else $txt .= "Voided Credit";
				
				$notetxt = $txt . " of $" . number_format($v['pfp_amt'], 2) 
					. ". The void transaction ID was " . $Transaction_Tag . ".";
				AddToNotes($notetxt);
				
				$t_amt = 0;
				$t_desc = '';
				
				// Do the accounting.
				if ($v['pfp_trx'] == "A" || $v['pfp_trx'] == "V") {
					// Nothing to do.  Don't even know if it's possible for it to be here.
					
				} elseif ($v['pfp_trx'] == "C") {
					// A credit (refund) was voided.
					
					// Subtract from total of voids.
					$voidstotal = $voidstotal - $v['pfp_amt'];
					// Refunded becomes less positive so balance becomes more positive.
					$new_fee_refunded = $new_fee_refunded - $v['pfp_amt'];
					
					// If the order has been billed, funds from the voided credit
					//	were charged to the client's account, so give them back by
					//	adding to what we owe them with a transaction.
					if ($billed) {
						$t_amt = $v['pfp_amt'];
						$t_desc = 'Voided credit.';
					}
					
				} else {
					// A delayed capture or sale was voided.
					
					// Add to total of voids
					$voidstotal = $voidstotal + $v['pfp_amt'];
					// Paid becomes less negative so order balance becomes more positive
					$new_fee_paid = $new_fee_paid + $v['pfp_amt'];
					if ($v['pfp_trx'] == "D") {
						$new_payment_received = "H";
						$new_cc_charge = "";
					}
					// If the order has been billed, funds from the voided additional charge
					//	have already been added to what we owe the client, so take them back 
					//  by subtracting from their balance. (Balance is what we owe them.)
					if ($billed) {
						$t_amt = $v['pfp_amt'] * -1;
						$t_desc = "Voided charge.";
					}
				}	
				
				// Update the orders record.  This will result in a non-zero balance.
				//	These changes will get overridden by the final update, below, but this
				//	makes the record current if a failure occurs between now and then.
				
				// USE NEW FEE BALANCE DUE FOR ALL CALCULATIONS FROM NOW ON!
				
				$new_fee_balance_due = $new_fee_total + $new_fee_paid + $new_fee_credits + $new_fee_refunded;
				
				$sql = "UPDATE orders SET "
					.	"ord_fee_paid = " . $new_fee_paid . ", "
					.	"ord_fee_refunded = " . $new_fee_refunded . ", "
					.	"ord_fee_balance_due = " . $new_fee_balance_due . ", "
					.	'ord_notes = "'	. SavePrep($new_notes, false) . '" '
					.	"WHERE ord_id = " . $ord_id;
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					trigger_error("Update after void failed: " . mysqli_error($conn)
						. "  SQL: " . $sql);
				}
				
				// Add void transaction, if needed.
				if ($billed && $t_amt != 0) {
					$sql = 	"INSERT INTO transactions ( "
						.	"trans_cam, trans_ca, trans_ord, trans_time, trans_by, trans_desc, "
						.	"trans_reference, trans_amount"
						.	" ) VALUES ( "
						.	$ord_cam 	. ", "
						.	$ord_ca 	. ", "
						.	$ord_id		. ", "
						. 	"'" . $posttime . "', "
						.	'"' . $un . '", '
						.	'"' . $t_desc . '", '
						.	'"' . $ord_number . '", '
						.	$t_amt . ' )';
						
					$qry = mysqli_query($conn, $sql);
					
					if (!$qry) {
						trigger_error("Failed when inserting transaction for void for order number " 
							. $ord_number . ": " . mysqli_error($conn) . "  SQL: " . $sql);
						$err = "Your transaction was NOT processed.<br><br>"
							. "We were unable to adjust your account after voiding a previous "
							. "credit card transaction, so your account with us is out of balance."
							. "<br><br>Please advise Tech Support so that this can be corrected.";							
						$action = 'cancel';
						break;
					}
				} // end of void transaction needed.
				
				// array(hist_action, hist_note, hist_amount, hist_email_type);
				$histdata[]	= array($txt, "Conf # " . $Transaction_Tag, $v['pfp_amt'], "Void");
								
			} // end of no error doing void.
		} // end of array returned by transaction
	} // end of foreach
} // end of voids needed	


if ($err == '' && $action == 'save' && $cc_amt > 0 && $cc_trans != "V") {
	// calculate the adjustment amount based on the voids and the new transaction.
	// REMEMBER: The new_fee_xx fields for individual items and credits have 
	//	already been modified for the adjustment BUT new_fee_paid and 
	//	new_fee_refunded are not modified for the voids until a void
	//	is successful.
	if ($cc_trans == "C") {
		$tstamt = $voidstotal - $cc_amt;
	} else {
		$tstamt = $voidstotal + $cc_amt;
	}
	if ($tstamt == 0) {
		// Nothing to collect or give back. Don't do the new transaction.
		$cc_trans = '';
		$cc_amt = 0;
		$cc_auth = '';
		$cc_id = '';
		if ($adjType == "Adjustment") {
			AddToPopUp("msgtext", "The voided transactions exactly offset the "
				. "amount of your adjustment, so no new credit card transaction "
				. "will be done.");
		}
		
	} elseif ($tstamt < 0) {
		$cc_trans = "C";
		$cc_amt = $tstamt * -1;
	} else {
		$cc_trans = "D";
		$cc_amt = $tstamt;
	}
	if ($UseDelayedCapture) $cc_trans = "D";
}

// now process the (possibly revised) adjustment transaction.
if ($err == '' && $action == 'save' && $cc_amt > 0) {

	if ($cc_trans == "C") {
		// use last delayed capture codes where the amount is >= the credit.
		$mainary = GetLastTransaction($ord_id, "D", false, $cc_amt);
	} else {
		// use last approval codes. amount is not considered.
		$mainary = GetLastTransaction($ord_id, "A", false);
	}
	if (!is_array($mainary)) {
		if ($mainary == "None") {
			trigger_error("Order " . $ord_number 
				. ": No previous transaction found to use as reference for "
				. "cc_trans '" . $cc_trans . "'.");
		} else {
			trigger_error("GetLastTransaction() returned an error for order "
				. $ord_number . ": " . $mainary);
		}

		// transaction cannot be completed.
		AddToPopUp("msg", "We could not fetch a needed previous credit card transaction to use "
			.	"as a reference so we cannot complete the adjustment.\\n\\n"
			. "If the problem persists, contact Tech Support for assistance.");
		$action = "reload";
		
	} else {
	
		// array was returned. get first (most recent) transaction
		$ary = $mainary[0];
		$vals['trxtype'] 	= $cc_trans;
		$vals['tender']		= "C";
		$vals['authid']		= $ary['pfp_auth'];
		$vals['origid']		= $ary['pfp_pnref'];
		$vals['amt']		= $cc_amt;
		$vals['comment2'] 	= $cc_comment;
		$vals['ord_id']		= $ord_id;
	}
	
	// validate needed data is present.
	if ($action == "save" && $cc_trans == '' || $cc_auth == '' || $cc_id == '') {
		$txt2 = '';
		$txt = "Order ID " . $ord_number . ": Missing data for credit card transaction.";
		if ($voiddone) {
			$err = '<span style="color:red; font-weight:bold">IMPORTANT!</span><br><br>'
				. "A credit card processing error occurred while completing "
				. "your adjustment.<br><br>"
				. "THE CREDIT CARD CHARGES FOR THIS ORDER ARE NOW OUT OF BALANCE!"
				. "<br><br>Do not continue processing this order. Contact Tech Support"
				. "immediately so that the balance can be corrected.";
			$txt2 .= "  A VOID OF A PREVIOUS TRANSACTION WAS SUCCESSFUL.";
			$action = '';
		} else {
			AddToPopUp("msg", "Some of the data needed to process the credit card transaction "
				. "is missing, so we cannot continue with your adjustment.\\n\\n"
				. "If the problem persists, contact Tech Support for assistance.");
			$action = "reload";
		}
		
		trigger_error($txt . " Trans = " . $cc_trans . ", Auth = " . $cc_auth 
			. ", ID = " . $cc_id . $txt2);
	}
}

if ($err == '' && $action == 'save' && $cc_amt > 0) {

	$results = ProcessCardTransaction($vals, $cam_cc_mode, "Adjust Charges: Increase");
	if (!is_array($results)) {
		trigger_error("Card result not an array for adjustment transaction: " . $results);
		if ($voiddone) {
			$err = '<span style="color:red; font-weight:bold">IMPORTANT!</span><br><br>'
				. "A credit card processing error occurred while completing "
				. "your adjustment.<br><br>"
				. "THE CREDIT CARD CHARGES FOR THIS ORDER ARE NOW OUT OF BALANCE!"
				. "<br><br>Do not continue processing this order. Contact Tech Support"
				. "immediately so that the balance can be corrected.";
			$action = '';
		} else {
			AddToPopUp("msg", "There was a card processing error, so we cannot continue "
				. "with your adjustment.\\n\\n"
				. "If the problem persists, contact Tech Support for assistance.");
			$action = "reload";
		}
		
	} else {
		// results are an array
		extract($results);
		
		if ($Transaction_Approved == "true") {	// text, not logical
			$transdone = true;
			
			// NOTE! A cc credit is NEVER applies against ord_fee_credits. It goes
			//	against ord_fee_refunded.
			//	Additional charges always get applied to ord_fee_paid.
			
			if ($vals['trxtype'] == "V") {
				// any void here would be for approval, not charge or credit.
				
			} elseif ($vals['trxtype'] == "C") {
				$new_fee_refunded = $new_fee_refunded + $cc_amt;
				
			} else {
				$new_fee_paid = $new_fee_paid - $cc_amt;
			}
			
			if ($voiddone) {
				AddToPopUp("msgtext", "The voided transactions combined with your adjustment resulted in a ");
				if ($vals['trxtype'] == "C") $msgtext .= "credit";
				else $msgtext .= "charge";
				$msgtext .= " of $" . number_format($cc_amt, 2) . ".";
				if ($vals['trxtype'] == "D") {
					$msgtext .= " We have re-charged the cardholder for that amount.";
					AddToNotes("Re-charged card. Original charge ID was ". $ord_cc_charge . ".");
					$new_cc_charge = $Transaction_Tag;
				} else {
					$msgtext .= " That amount has been applied to the credit card.";
					if ($vals['trxtype'] == "C") {
						if ($ord_cc_refund > '') {
							AddToNotes("Additional credit posted. Original refund ID was "
								. $ord_cc_refund . ".");
						}
						$new_cc_refund = $Transaction_Tag;
					}
				}
						 
			} else {
				// no voids
				if ($vals['trxtype'] == "C") {
					if ($ord_cc_refund > '') {
						AddToPopUp("msgtext", "We have issued an additional credit of $" 
							. number_format($cc_amt, 2) . " to the cardholder's account.");
						AddToNotes("Additional credit posted. Original refund ID was "
							. $ord_cc_refund . ".");
					} else {
						// Nothing voided, no previous credit.
						AddToPopUp("msgtext", "We have issued a credit of $" . number_format($cc_amt, 2) 
							 . " to the cardholder's account.");
					}
					$new_cc_refund = $Transaction_Tag;
				
				} elseif ($vals['trxtype'] == "V") {
					AddToPopUp("msgtext", "The void was successful.");
					if ($new_payment_method == "(No Charge)" && !$ord_cc_refund > '' && !$new_cc_refund > '') {
						$new_cc_refund = $Transaction_Tag;
					}
				
				} else {
					AddToPopUp("msgtext", "The cardholder's account has been charged an "
						 . "additional $" . number_format($cc_amt, 2) 
						 . " due to this adjustment.");
					AddToNotes("Additional charges posted due to adjustment."
						. " The charge ID was ". $Transaction_Tag . ".");
				}
			}
		
			// Add second history record for transaction.
			if ($vals['trxtype'] == "C") {
				if ($ord_fee_refunded == $ord_fee_paid * -1) $act = "Credit Card Refund";
				else $act = "Partial Refund";
				$eml = "Ref";
			} elseif ($vals['trxtype'] == "V") {
				$act = "Credit Card Void";
				$eml = "";
			} else {
				$act = "Credit Card Charge";
				$eml = "Pmt";
			}
			$note = DollarAmount($cc_amt) . " - Conf # " . $Transaction_Tag;
			$posttime = date('Y-m-d H:i:s', time());
			
			// email addresses and link will be added by adiIncludeEmails.
			// array(hist_action, hist_note, hist_amount, hist_email_type);
			$histdata[]	= array($act, $note, $cc_amt, $eml);
					
		} else {
			if (!isset($EXact_Message)) $EXact_Message = "(none)";
			// Card transaction failed.
			if ($vals['trxtype'] == "V" && $adjType == "No Charge") {
				// failure is not a problem.
				AddToPopUp("msgtext", "We could not void the credit card hold for the order. It will "
					. "have to expire on it's own.");
			} else {
				// failure IS a problem.	
				if ($vals['trxtype'] == "C") {
					$msg .= "We attempted to issue a credit of $" . number_format($cc_amt, 2) 
						 . " to the customer's " . $ord_payment_method . " account, "
						 . "but the transaction failed.\\n\\n"
						 . "The reason given was '" . $EXact_Message . "'.\\n\\n";
						 
				} elseif ($vals['trxtype'] == "V") {
					trigger_error("Order " . $ord_number . ": Void in main credit card routine failed. "
						. "Reason given was '" . $EXact_Message . "'. THERE SHOULD NOT BE AN ATTEMPT "
						. "TO VOID A TRANSACTION HERE.");
					$msg .= "The system attempted to void a transaction when it should not be "
						. "necessary. Please advise Tech Support so that this can be investigated.\\n\\n";
		
				} else {
					$msg .= "The charge attempt for the additional fees due for this order failed.  The "
						 . "$" . number_format($cc_amt, 2) . " due could not be collected.\\n\\n"
						 . "The reason given was '" . $EXact_Message . "'.\\n\\n";
				}
				
				$msg .= "Your adjustment has NOT been made."
					.	"\\n\\nIf this error recurrs, contact Tech Support.\\n\\n";
				
				if ($voiddone) {
					$err = '<span style="color:red; font-weight:bold; font-size:120%">PLEASE NOTE!</span><br><br>'
						. "As part of processing your adjustment, we had to 'void' a credit card transaction "
						. "done earlier today for this order. That void cannot be 'undone', so the credit card "
						. "charges for this order are now out of balance.<br><br>"
						. "You should contact Tech Support immediately to have this fixed."
						. " Provide them with the order number, " . $ord_number . ".";
					$action = '';
					
				} else {
					$action = "reload";
				}
				
			} // end of not void of no charge hold.
		} // end of unsuccessful transaction.
	} // end of results were an array.
} // end of $charge_amt != 0 && already charged.


if ($err == '' && $action == "save") {
	// validate that the dollars changed are within range.
	if ($new_fee_refunded < 0 || $new_fee_paid > 0) {
		$txt = 'Invalid credits or payments for order ' . $ord_number . ':';
		if ($new_fee_refunded < 0) $txt .= " Refunded is $" . number_format($new_fee_refunded, 2) . ".";
		if ($new_fee_paid > 0) $txt .= " Paid is $" . number_format($new_fee_paid, 2) . ".";
		trigger_error($txt);
		if ($voiddone || $transdone) {
			$err = '<span style="color:red; font-weight:bold">IMPORTANT!</span><br><br>'
				. "A credit card processing error occurred while completing "
				. "your adjustment.<br><br>"
				. "THE CREDIT CARD CHARGES FOR THIS ORDER ARE NOW OUT OF BALANCE!"
				. "<br><br>Do not continue processing this order. Contact Tech Support"
				. "immediately so that the balance can be corrected.";
			$action = '';
			
		} else {
			$msg .= "A calculation error occurred when computing charges, payments and "
			. "balances, so we cannot continue with your adjustment.\\n\\n";
			$action = "reload";
		}
	}
}

// Adjust the shares
if ($err == '' && $action == "save" && !$billed && $adjustshares) {
	
	// only calculate our part. Use that to adjust client's part.

	// Get our share of report charge.  Was it a regular report or an update?
	if (strlen($ord_update_for) > 0) 	$new_share_adi = $prod_update_us;
	else 								$new_share_adi = $prod_our_share;
	
	if ($spcl_price > 0) $new_share_adi = min($new_share_adi, $spcl_price);
	
	// Get our share from optional items.
	// We don't get anything from manual lenders.
	if ($ord_lender_id > 0)		
		$new_share_adi = $new_share_adi + $cam_lender_our_share;
								
	if ($ord_inspect == 'Y' && $prod_inspections_enable != "I")	
		$new_share_adi = $new_share_adi + $cam_inspections_us;
		
	if ($ord_print_by == "ADI")	
		$new_share_adi = $new_share_adi + $new_fee_printing + $new_fee_handling + $new_fee_shipping;
	
	if (OnlinePayment($new_payment_method))
		$new_share_adi = $new_share_adi + $new_fee_payment;

	$net_revenue = $new_fee_total + $new_fee_credits;
	if ($net_revenue < $new_share_adi) {
		$new_share_adi = $net_revenue;
		$new_share_cam = 0;
	} else {
		$new_share_cam = $net_revenue - $new_share_adi;
	}
	if (OnlinePayment($ord_payment_method)) {
		// monies we collected may be owed to client
		$new_net_amount = $net_revenue - $new_share_adi;
	} else {
		// monies they collected are due to us
		$new_net_amount = $new_share_adi * -1;
	}
} // end of adjust shares	


if ($err == '' && ($action == "save" || $action == "update")) {
	// Update the order record. 
	// Note that new amounts have been loaded but not totaled.
	
	$new_fee_balance_due = $new_fee_total + $new_fee_credits + $new_fee_paid + $new_fee_refunded;
	
	// set the payment received value
	if ($new_fee_balance_due <= 0) {
		$new_payment_received = 'Y';
	} elseif ($new_payment_method == "(No Charge)") { 
		$new_payment_received = "Y";
	} elseif ($new_payment_method == "At Closing") {
		$new_payment_received = "E";
	} elseif ($new_payment_method == "Credit Card") {
		if ($new_cc_hold > '') $new_payment_received = "H";
		else $new_payment_received = "N";
	} else {
		$new_payment_received = "N";
	}
	
	// if needed, set new payment time
	if ($new_fee_balance_due <= 0) {
		$new_payment_received = "Y";
		if (!GoodDate($new_payment_time)) {
			$new_payment_time = date('Y-m-d H:i:s', time());
		}
	}
	
	if (GoodDate($new_payment_time)) {
		$new_payment_time = "'" . date('Y-m-d H:i:s', strtotime($new_payment_time)) . "'";
	} else {
		$new_payment_time = 'NULL';
	}
		
	$sql ='UPDATE orders SET '
		. 'ord_payment_method = "'	. $new_payment_method . '", '
		. 'ord_payment_received = "'. $new_payment_received . '", '
		. "ord_payment_time = "		. $new_payment_time . ", "
		. "ord_fee_report = " 		. $new_fee_report . ", "
		. "ord_fee_lender = " 		. $new_fee_lender . ", "
		. "ord_fee_inspection = " 	. $new_fee_inspection . ", "
		. "ord_fee_rush	= " 		. $new_fee_rush . ", "
		. "ord_fee_payment = " 		. $new_fee_payment . ", "
		. "ord_fee_printing	= " 	. $new_fee_printing . ", "
		. "ord_fee_handling	= "		. $new_fee_handling . ", "
		. "ord_fee_shipping	= "		. $new_fee_shipping . ", "
		. "ord_fee_tax_state = " 	. $new_fee_tax_state . ", "
		. "ord_fee_tax_county = " 	. $new_fee_tax_county . ", "
		. "ord_fee_tax_local = " 	. $new_fee_tax_local . ", "
		. "ord_fee_tax_fed = " 		. $new_fee_tax_fed . ", "
		. "ord_fee_total = " 		. $new_fee_total . ", "
		. 'ord_fee_paid = '			. $new_fee_paid . ', '
		. 'ord_fee_refunded = '		. $new_fee_refunded . ', '
		. 'ord_fee_credits = '		. $new_fee_credits . ', ' 
		. 'ord_fee_balance_due = ' 	. $new_fee_balance_due. ', '
		. 'ord_share_us = ' 		. $new_share_us . ", "
		. 'ord_share_cam = ' 		. $new_share_cam . ", "
		. 'ord_net_amount = ' 		. $new_net_amount . ", "
		. 'ord_discounted = "'		. $new_discounted . '", '
		. 'ord_adjusted = "Y", '
		. 'ord_cc_hold = "'			. $new_cc_hold . '", '
		. 'ord_cc_charge = "'		. $new_cc_charge . '", '
		. 'ord_cc_refund = "'		. $new_cc_refund . '", '
		. 'ord_ck_number = "'		. $new_ck_number . '", '
		. 'ord_cc_last4 = "'		. $new_cc_last4 . '", '
		. 'ord_cc_auth_code = "'	. $new_cc_auth_code . '", '
		. 'ord_payor_name = "'		. $new_payor_name . '", '
		. 'ord_payor_company = "'	. $new_payor_company . '", '
		. 'ord_payor_email = "'		. $new_payor_email . '", '
		. 'ord_payor_phone = "'		. $new_payor_phone . '", '
		. 'ord_notes = "' 			. SavePrep($new_notes, false) . '" '
		. "WHERE ord_id = " . $ord_id;
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed update of orders record: " . mysqli_error($conn) 
			.	" SQL: " . $sql);

		if ($transdone || $voiddone) {
			$err = '<span style="color:red; font-weight:bold">IMPORTANT!</span><br><br>'
				. "We were unable to update the order record to reflect your adjustment BUT "
				. "the credit card transactions were successful.<br><br>"
				. "THE ORDER DOES NOT REFLECT THE CREDIT CARD TRANSACTIONS!"
				. "<br><br>Do not continue processing this order. Contact Tech Support"
				. "immediately so that this can be corrected.";
		} else {
			$err = "We were unable to update the order record to reflect your adjustment.<br><br>"
				. "Please contact Tech Support for assistance.";
		}
		$action = "";
		
	} else {
		if ($new_fee_balance_due == 0) AddToPopUp("msgtext", "The order now has a zero balance");
		else AddToPopUp("msgtext", 
			"The order now has a balance of $" . number_format($new_fee_balance_due, 2));
		
		$_SESSION['sn_error'] = '';
		if (!StatusSet($ord_id, "Adjust Charges", true)) {
			$err = $_SESSION['sn_error'] . '<br>'
				. "We were unable to verify the status of this order or to update the due date.<br>"
				. '<span style="color:red"><b>Do NOT attempt to do anything else with this order!'
				. '<br>Contact Tech Support with the order number so that they can review it.'
				. '</b></span>';
			$_SESSION['sn_error'] = '';
			$action = '';
		
		} else {
			// re-read the data
			$sql = 'SELECT * FROM orders WHERE ord_id = ' . $ord_id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Failed read back order data after setting status:\r\n" 
					. " Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
				$err = "Unable to read back order data after setting status.<br><br>"
					. "Do not continue processing this order. Contact Tech Support"
					. "immediately.";
				$action = '';
				
			} else {
				$row = mysqli_fetch_assoc($qry);
				ReadPrep($row);
				extract($row);
				mysqli_free_result($qry);
			} // end of good read back
		} // end of good StatusSet
	} // end of good update query
	if (strlen($action) > 0) {
		$saved = 'Y';
		$action = 'save';
	}
} // end of update orders record.

if ($err == '' && $action == "save" && count($histdata) > 0) {
	// array(hist_action, hist_note, hist_amount, hist_email_type);
	
	$hist = -1;
	
	// if more than one history record, don't send an email for the first one.
	if (count($histdata) > 1) $histdata[0][3] = "";
	
	foreach($histdata as $i => $ary) {
	
		// function HistoryAdd($ord=0, $actn='', $note='', $usr='', $dte='', $amt=0, $email=-1)

		$hist = HistoryAdd($ord_id, $ary[0], $ary[1], $un, $posttime, $ary[2]);
		if (!$hist > 0) {
			$txt = "Failed when adding history record for '" . $ary[0] . "'.";
			if ($ary[3] > 0) $txt .= " Email could not be sent.";
			trigger_error($txt);
			
			$txt = "We could not add the history record for the '" . $ary[0] . "', ";
			if ($ary[3] > "") $txt .= "so the email could not be sent.";
			else $txt .= "so it will not appear in the order's history.";
			AddToPopUp("msgtext", $txt);
			
		} elseif ($ary[3] > "") {
			// Send the email.  All 4 types require a "reason".
			// Cgs 	- Changes.
			// Pmt 	- Payment collected.
			// Ref 	- Refund given. $reason is a bar-delimited field containing the following:
			//			reason for change, conf #, last4.
			// Void	- Must have both reason and array of voided transactions.
			
			If ($ary[3] == "Ref") {
				$reason = $adjustment_reason;
				if ($new_cc_refund > '') $reason .= "|" . $new_cc_refund;
				else $reason .= "|";
				if ($ord_cc_last4 > "") $reason .= "|" . $ord_cc_last4;
				else $reason .= "|";
				
			} else {
				$reason = $adjustment_reason;
			}
			
			$param = 'N';
			if (count($voids) > 0) {
				if ($ary[3] == "Void") {
					$param = array();
					foreach ($voids as $i => $v) {
				 		$param[] = array($v['pfp_trx'], $v['pfp_amt'], $v['pfp_pnref']);
				 	}
				} else {
					$param = "Y";
				}
			}
		
			// function SendEmail($type='', $id=0, $reason='', $addrs='', $voided='N')
			$emailsuccess = SendEmail($ary[3], $hist, $reason, "", $param);
			
			if ($emailsuccess == "Success!") {
				AddToPopUp("msgtext", "The customer was notified of the " . $ary[0] . " by email.");
			} else {
				AddToPopUp("msgtext", "The email to the customer advising them of the " . $ary[0]
				. " did not go out. Please advise them manually.");
				trigger_error("Email notifying customer of " . $ary[0]
					. " did not go out. SendEmail returned '" . $emailsuccess . "'");
			}
		} // end of send the email.
	} // end of for loop for $histdata
} // end of history rec needed.
	
	
// IF TRANSACTION NEEDED, ADD IT.	
// NOTE: A positive value INCREASES WHAT WE OWE THE CLIENT.
//		A negative value reduces it.	
if ($err == '' && $action == 'save' && $transaction_amt != 0) {

	$sql = 	"INSERT INTO transactions ( "
		.	"trans_cam, trans_ca, trans_ord, trans_time, trans_by, trans_desc, "
		.	"trans_reference, trans_amount"
		.	" ) VALUES ( "
		.	$ord_cam 	. ", "
		.	$ord_ca 	. ", "
		.	$ord_id		. ", "
		. 	"'" . $posttime . "', "
		.	'"' . $un . '", '
		.	'"' . SavePrep($transaction_desc) . '", '
		.	'"' . $ord_number . '", '
		.	$transaction_amt . ' )';
		
	$qry = mysqli_query($conn, $sql);
	
	if (!$qry) {
		trigger_error("Failed when inserting transaction record for order number " . $ord_number 
			. ": " . mysqli_error($conn) . "  SQL: " . $sql);
		AddToPopUp("msgtext", "We were unable to post the adjustment transction to your account.<br><br>"
			. "Please contact Tech Support so that this can be corrected.");
		$action = 'cancel';
			
	} elseif ($ut == "System Admin") {
		if ($transaction_amt < 0) {
			// This reduces what we owe the client.
			AddToPopUp("msgtext", "Due to this change, management's account has been charged $" 
				 . number_format($transaction_amt * -1, 2) . ".");
		} else {
			// This increases what we owe the client
			AddToPopUp("msgtext", "Management's account has been credited $" 
				 . number_format($transaction_amt, 2) 
				 . " due to this adjustment.");
		} // end of fee amount test
		
	} else {
		AddToPopUp("msgtext", "An adjustment for this transaction has been posted to your account.");
	} // end of good transaction post
	
} // end of transaction needed


// IF NEEDED, ADD THE DISCOUNT RECORD.	
// Reversals and New Charges are NOT discounts.  No-Charges and Adjustments ARE.
// NOTE: values in that record are positive.
if ($err == '' && $action == 'save' && $postdiscount &&
	($discount_total != 0 || $discount_adi != 0 || $discount_cam != 0)) {  
		
	$sql = 	"INSERT INTO discounts ( "
		.	"dis_cam, dis_ca, dis_ord, dis_order_num, dis_time, dis_by, dis_reason, dis_report, "
		.	"dis_lender, dis_inspection, dis_rush, dis_payment, dis_printing, dis_handling, "
		.	"dis_shipping, dis_tax_state, dis_tax_county, dis_tax_local, dis_tax_fed, dis_total, "
		.	"dis_share_us, dis_share_cam "
		.	") VALUES ( "
		. $ord_cam . ', ' 
		. $ord_ca . ', ' 
		. $ord_id . ', '
		. '"' . $ord_number . '", '
		. "'" . $posttime . "', " 
		. '"' . $un . '", '
		. '"' . SavePrep($discount_desc) . '", '
		.	($ord_fee_report - $new_fee_report) . ', '
		.	($ord_fee_lender - $new_fee_lender) . ', '
		.	($ord_fee_inspection - $new_fee_inspection) . ', '
		.	($ord_fee_rush - $new_fee_rush) . ', '
		.	($ord_fee_payment - $new_fee_payment) . ', '
		.	($ord_fee_printing - $new_fee_printing) . ', '
		.	($ord_fee_handling - $new_fee_handling) . ', '
		.	($ord_fee_shipping - $new_fee_shipping) . ', '
		.	($ord_fee_tax_state - $new_fee_tax_state) . ', '
		.	($ord_fee_tax_county - $new_fee_tax_county) . ', '
		.	($ord_fee_tax_local - $new_fee_tax_local) . ', '
		.	($ord_fee_tax_fed - $new_fee_tax_fed) . ', '
		.	$discount_total . ', ' . $discount_adi . ', ' . $discount_cam . ' )';
	
	$qry = mysqli_query($conn, $sql);
	
	if (!$qry) { 
		trigger_error("Failed adding discounts record: " . mysqli_error($conn)
			. "  SQL: " . $sql); 
	}
} // end of add discount needed.


// This is to handle CMG not wanting inspection record added until
//	after order is paid. Applies to everyone, however, due to being 
//	needed when an inspection is requested but no record exists.

if ($err == '' && ($action == 'update' || $action == 'save')) {
	if ($new_payment_received == 'Y' && $ord_inspect == "Y" && $ord_inspect_id < 1) {
		$_SESSION['sn_error'] = '';
		if (!InspectionAdd($ord_id)) {
			trigger_error($_SESSION['sn_error']);
			AddToPopUp('msg', $_SESSION['sn_error']);
			$_SESSION['sn_error'] = '';
		} else {
			$ord_inspect_id = $_SESSION['sn_insp'];
		}
		$_SESSION['sn_insp'] = 0;
		unset($_SESSION['sn_inspector']);
		unset($_SESSION['sn_new_inspector']);
	}
}
	
if ($err == '' && $action == "save") $action = 'cancel';

if ($err > '') $action = '';
	
if ($action == "cancel") {
	$lnk = PagePop();
	$action = "goto";
}

if ($action == "main") {
	$lnk = "adiMain.php";
	$action = "goto";
}

if ($msg == '') $msg = $msgtext;

$camname = HTMLPrep($cam_name);
$assnname = HTMLPrep($ca_name);

mysqli_close($conn);

session_write_close();

?>

<!DOCTYPE HTML>
<html lang="en">
<head>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1">
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">



<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Cache-control" content="no-cache">

<title>Adjust Charges</title>

<script src="adiInclude.js"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var msg = "<?php echo $msg;?>";
var lnk = "<?php echo $lnk;?>";

if (msg > '') alert(msg);

//alert("errors?");

if (actn == 'goto' && lnk > '') {
	location.replace(lnk);
}

function Adjustment()
{
	// A value could be changed, then changed back, resulting in a zero adjustment.
	// Check to be sure that there is a changed value.
	var old = <?php echo $ord_fee_balance_due;?>;
	var now = NumFloat(document.getElementById('new_fee_balance_due').value);
	var charged = "<?php if ($charged) echo "Y"; else echo "N";?>";
	
	var reason = document.getElementById('adjustment_reason').value;
	if (!(reason > '')) {
		var txt = "Please enter a reason for this adjustment, for example: \n"
				+ "    Credit Rush fee.\n"
				+ "    Add charge for report changes.\n"
				+ "    Per Brenda.\n"
				+ "    Board Member discount.\n\n"
				+ "When finished, click the Post Adjustment button again.\n";
		alert(txt);
		document.getElementById("adjustment_reason").focus();
		return;
	}
	
	var txt = "ARE YOU SURE?\n\n";
	if (now == 0) {
		txt = txt + 'It appears that you are trying to make this order "No Charge".' + "  If that is the  \n"
				  + "case, you should click 'Cancel' and use the 'Make Order No Charge' button, \n"
				  + "instead.  It will handle everything for you automatically.\n\n";
	}
	
	if (charged == "Y") {
		txt = txt + "The credit card for this order has already been charged, so each adjustment "
				  + "you post will result in an additional charge or credit being issued to that card.\n\n"
				  + "Please be sure that all adjustments needed are posted at one time.  Otherwise, "
				  + "the customer may become concerned about the activity on their card.\n\n"
				  + "If you have other adjustments to make for this order, click 'Cancel' and add "
				  + "them now so that they all can all be posted at one time.\n\n";
	}
	
	txt = txt  + "Click 'OK' to post your adjustment or 'Cancel' to abort.\n";
	
	if (!(confirm(txt))) return;
	
	BtnClick();
	document.getElementById('adjType').value = "Adjustment";
	SubmitIt('save');
}

function AskCancel()
{
	if (document.getElementById('saved').value == 'N') {
		if (!(confirm("You have unsaved changes.  Click 'OK' to exit without saving \n"
					+ "them or 'Cancel' to return to the form."))) {
			return;
		}
	}
	SubmitIt('cancel');
}

function BtnClick()
{
	document.getElementById('adjustment_reason').focus();
	document.getElementById('prevDiscountsRow').style.display = "none";
	document.getElementById('waitRow').style.display = "";
	
	document.getElementById("cmdContinue").disabled = true;
	document.getElementById("cmdNC").disabled = true;
	document.getElementById('cmdCreditBal').disabled = true;
//	document.getElementById('cmdCustRev').disabled = true;
	document.getElementById('cmdReverse').disabled = true;
	document.getElementById('cmdCancel').disabled = true;
}

function ChangedAmt()
{
	// Buttons - If an amount has been changed, only Continue & Cancel should be active.
	document.getElementById('cmdContinue').disabled = false;
	document.getElementById("cmdNC").disabled = true;
	document.getElementById('cmdCreditBal').disabled = true;
	document.getElementById('cmdReverse').disabled = true;
//	document.getElementById('cmdCustRev').disabled = true;

	document.getElementById('saved').value = 'N';

// re-add and re-format all the dollar fields.
	var pmtMeth 	= "<?php echo $ord_payment_method;?>";
	var charged		= "<?php if ($charged) echo 'Y'; else echo 'N';?>";
	var taxStr		= '';
	var vName		= '';

	var curCgs 		= <?php echo $ord_fee_total;?>;
	var ratestate 	= <?php echo $cam_tax_state_pct;?>;
	var ratecounty 	= <?php echo $cam_tax_county_pct;?>;
	var ratelocal 	= <?php echo $cam_tax_local_pct;?>;
	var ratefed		= <?php echo $cam_tax_federal_pct;?>;
	var curBal		= <?php echo $ord_fee_balance_due;?>;
	var rate		= 0;
	var cgs 		= 0;
	var taxable 	= 0;
	var totaltax	= 0;
	var tax 		= 0;
	var amt			= 0;
	var ut			= "<?php echo $ut;?>";
	
/* 
	NOTE: CWD no longer charges a convenience fee. Instead, this field is used 
		for the "Processing Fee" on WA disclosures, only, except Updates.
		Sales tax is charged on payment fee, when applicable.
*/			
	for (var i=1; i<9; i++) {
		switch (i) {
			case 1: ctl = document.adiAdjustCharges['new_fee_report'];		vName = "Report";		break;
			case 2: ctl = document.adiAdjustCharges['new_fee_lender'];		vName = "Lender";		break;
			case 3: ctl = document.adiAdjustCharges['new_fee_inspection'];	vName = "Inspection";	break;
			case 4: ctl = document.adiAdjustCharges['new_fee_rush'];		vName = "Rush";			break;
			case 5: ctl = document.adiAdjustCharges['new_fee_printing'];	vName = "Printing";		break;
			case 6:	ctl = document.adiAdjustCharges['new_fee_payment'];		vName = "Processing Fee"; break;
			case 7: ctl = document.adiAdjustCharges['new_fee_handling'];	vName = "Handling";		break;
			case 8: ctl = document.adiAdjustCharges['new_fee_shipping'];	vName = "Shipping";		break;
		}

		str = trim('' + ctl.value);
		if (!(str > '')) {
			amt = 0;
		} else {
			amt = NumberFromString(str);
			if (amt < 0) {
				alert(vName + " fee cannot be less than zero.  Calculating as zero.  Verify before saving.");
				amt = 0;
			}
		}
		
		cgs = cgs + amt;
		if (i < 7) {
			// Shipping & Handling are not taxable
			taxable = taxable + amt;
		}
		ctl.value = NumFormat(NumFloat(amt));

	} // end of for
	
	// Compute the tax.
	for (i=1; i<4; i++) {
		switch (i) {
			case 1:	rate = ratestate;	vName = "state";	break;
			case 2: rate = ratecounty;	vName = "county";	break;
			case 3: rate = ratelocal;	vName = "local";	break;
			case 4: rate = ratefed;		vName = "fed";		break;
		}
		
		tax = taxable * (rate / 100);
		taxStr = '' + tax;
		taxStr = taxStr.substr(0, 12);
		tax = parseFloat(taxStr);
		tax = NumRound(tax, 2);
		document.getElementById('new_fee_tax_' + vName).value = tax;
		totaltax = totaltax + tax;
	}
	
	if (totaltax > 0) document.getElementById('taxRow').style.display = "";
	
	document.getElementById('total_tax').value = NumFormat(NumFloat(totaltax));
	cgs = cgs + totaltax;

	
	document.getElementById('new_fee_total').value = NumDollars(NumFloat(cgs));
	document.getElementById('new_discount').value = NumDollars(NumFloat((cgs - curCgs)));
	
	cgs = cgs + NumFloat(document.getElementById('new_fee_paid').value);
	cgs = cgs + NumFloat(document.getElementById('ord_fee_refunded').value);
	cgs = cgs + NumFloat(document.getElementById('new_fee_credits').value);
	
	document.getElementById('new_fee_balance_due').value = NumDollars(cgs);			// already floated.
	document.getElementById('new_discount').value = NumDollars(cgs - curBal);	// already floated.
	if (cgs < 0) {
		document.getElementById('newbal').style.backgroundColor = "#FF99CC";
		document.getElementById('new_fee_balance_due').style.backgroundColor = "#FF99CC";
	} else {
		document.getElementById('newbal').style.backgroundColor = "#CCF";
		document.getElementById('new_fee_balance_due').style.backgroundColor = "#CCF";
	}
	
} // end of function ChangedAmt()

function ChangedReason()
{
	var ctl = document.getElementById('adjustment_reason');
	var txt = ctl.value;
	
	txt = trim(txt);

	if (!(txt > '')) {
		ctl.value = '';
		ctl.style.backgroundColor = "yellow";
		return;
	}
	
	// upper case first letter
	if (txt > '') {
		var char1 = txt.substr(0, 1);
		char1 = char1.toUpperCase();
		var rest  = txt.substr(1);
		txt = char1 + rest;
	}
	
	// add ending period if needed.
	var x = txt.substr((txt.length - 1));
	if (x == "." || x == "!" || x == "?") {
		// do nothing
	} else {
		txt = txt + ".";
	}
	
	// update field.
	ctl.value = txt;
	ctl.style.backgroundColor = "white";
}

function CreditRemaining()
{
	// Crediting remaining balance does not erase the charges for an updated order.
	
	var reason 	= document.getElementById("adjustment_reason").value;
	
	var bal 	= <?php echo $ord_fee_balance_due;?>;
	var paid	= <?php echo $ord_fee_paid;?>;
	var credits = <?php echo $ord_fee_credits;?>;
	var isupdate = "<?php if ($ord_update_for > '') echo 'Y'; else echo 'N';?>";
	var updated = "<?php if ($ord_update_by > '') echo 'Y'; else echo 'N';?>";
	
	if (bal < 0) {
		alert("You cannot credit a negative balance.");
		return
	} else if (bal == 0) {
		alert("There is no balance due to credit.");
		return;
	}
	
	if (!(paid < 0)) {
		alert("You cannot credit the remaining balance unless something has been paid on the order.\n\n"
			+ "If you are attempting to no-charge the order, use that button, instead.");
		return;
	}
	
	if (!(reason > '')) {
		var txt = "Please enter a reason for crediting the remaining balance, for example: \n"
				+ "    Check was for wrong amount.\n\n"
				+ "When finished, click the button again.\n";
		alert(txt);
		document.getElementById("adjustment_reason").focus();
		return;
	}
	
	var txt = "ARE YOU SURE?\n\n"
			+ "This action should only be used in cases such as a check being received for the wrong "
			+ "amount.\n\n"
			+ "Do NOT use it instead of adjusting an individual fee, such as when a custom "
			+ "report is added after payment is received but you are not going to charge for it. In "
			+ "that case, zero the fee instead of crediting the remaining balance.\n\n"
			+ "If you click OK, the remaining balance on this order will be credited and the \n"
			+ "associated reduction in revenue will be abosorbed by the Client.\n\n";
			
	if (isupdate == "Y") { txt = txt			
			+ "Note that this action will NOT credit the charges for the original report, only "
			+ "the remaining amounts due for this Update Report.  If an adjustment is needed "
			+ "for the original report, it must be made there, BEFORE doing this one.\n\n";
	}
	txt = txt + "Click 'OK' to continue or 'Cancel' to abort.";
	
	if (confirm(txt)) {
		BtnClick();
		document.getElementById('adjType').value = "Credit Remaining";
		SubmitIt('save');
	}
}

function MakeNoCharge()
{
	var method 	= "<?php echo $ord_payment_method;?>";
	var online 	= "<?php if(OnlinePayment($ord_payment_method)) echo "Y"; else echo "N";?>";
	var paid 	= "<?php echo $ord_payment_received;?>";
	var cgs 	= "<?php if ($ord_fee_total == 0) echo 'N'; else echo 'Y';?>";
	var billed	= "<?php if ($billed) echo "Y"; else echo "N";?>";
	var reason 	= document.getElementById("adjustment_reason").value;

	var isupdate = "<?php if ($ord_update_for > '') echo 'Y'; else echo 'N';?>";
	var updated = "<?php if ($ord_update_by > '') echo 'Y'; else echo 'N';?>";

	if (method == "(No Charge)") {
		alert("This order is already 'No Charge'.");
		return;
	}
	
	if (!(reason > '')) {
		alert("Please enter a reason for no-charging this order, for example:  \n"
			+ "    Customer courtesy.\n"
			+ "    Developer sale.\n"
			+ "    Late delivery.\n\n"
			+ "When finished, click the button again.\n");
		document.getElementById("adjustment_reason").focus();
		btn = 'cmdNC';
		
		return;
	}
	
	var txt = "ARE YOU SURE?\n\n"
			+ "If you click OK, this order will be flagged as 'No Charge'. "
			+ "This action cannot be 'undone'.\n\n";
			
	if (isupdate == "Y") { 
		txt = "Note that this will NOT no-charge the original order, only this Update. \n\n";
	}
	if (updated == "Y") { 
		txt = "Note that this will NOT no-charge the update order, only this one. \n\n";
	}
	
	if (paid == "Y") { 	
		if (online == "Y") { txt = txt
			+ "A online payment has already been received for this order, so we will issue a refund "
			+ "to the account used to make the payment. \n\n"
			
		} else { txt = txt 
			+ "Payment by " + method + " has been received for this order.  Management will be responsible "
			+ "for making the refund to the customer.\n\n"
		}
	}
	
	if (billed == "Y") { txt = txt
			+ "As this order has already been billed, an adjustment will appear on your next statement.\n\n";
	}
	
	txt = txt + "Click OK to continue or Cancel to abort.";
	
	if (confirm(txt)) {
		BtnClick();
		document.getElementById('adjType').value = "No Charge";
		SubmitIt('save');
	}
}

function ReversePayment()
{
	var pdAmt 	= <?php echo $ord_fee_paid;?>;
	var refund  = <?php echo $ord_fee_refunded;?>;
	var net		= pdAmt - refund;
	
	var pdTxt	= "<?php echo number_format(($ord_fee_paid * -1), 2);?>"
	var pdDate	= "<?php if (GoodDate($ord_payment_time)) echo 'Y'; else echo 'N';?>";
	var reason  = document.getElementById('adjustment_reason').value;
	
	if (pdAmt == 0) {
		alert("This order is not showing that there is a payment to reverse.  If this is not "
			+ "correct, contact Tech Support and have them check the order.");
		return;
	}
	
	if (!(reason > '')) {
		alert("Please enter a reason for reversing this payment, for example:  \n"
			+ "    Check bounced.\n"
			+ "    Payment applied to wrong account.\n\n"
			+ "    Customer used wrong card.\n\n"
			+ "When finished, click the button again.\n");
		document.getElementById("adjustment_reason").focus();
		btn = 'cmdReverse';
		return;
	}
	
	var txt = "ARE YOU SURE?\n\n"
			+ "This function should only be used for payments received by the Client and posted "
			+ "to this order that need to be removed.  For example, a payment was entered for "
			+ "the wrong order or the customer's check bounced.\n\n"
			+ "DO NOT use it to 'no charge' an order or as an attempt to cancel an order.\n\n"
			+ "DO NOT use it for a credit card chargeback where the customer denied the charges.\n\n" 
			+ "If you click 'OK', the total amount paid on this order will be reversed and the "
			+ "order's balance recalculated. No further adjustments will be made and no email "
			+ "will be sent to the customer.\n\n"
			+ "Click 'OK' to continue or 'Cancel' to abort.";

	if (confirm(txt)) {
		BtnClick();
		document.getElementById('adjType').value = "Payment Reversed";
		SubmitIt('save');
	}
}

function ShowAllCharges()
{
	var lend = <?php echo $ord_lender_id;?>;
	var insp = "<?php echo $ord_inspect;?>";
	var rush = "<?php echo $ord_rush;?>"
	var hard = "<?php echo $ord_print;?>";
	var pmtamt = "<?php echo $ord_fee_payment;?>";
	var pmtmeth = "<?php echo $ord_payment_method;?>";
	var ordform = "<?php echo $ord_report_form;?>";
	
	var lendamt = document.getElementById('new_fee_lender').value;
	var inspamt = document.getElementById('new_fee_inspection').value;
	var rushamt = document.getElementById('new_fee_rush').value;
	var hardamt = document.getElementById('new_fee_printing').value;
	var shipamt = document.getElementById('new_fee_shipping').value;
	var handlng = document.getElementById('new_fee_handling').value;
	var taxamt = document.getElementById('total_tax').value;

	// disable controls that don't have option selected
	if (lend < 0) {
		document.getElementById('lendCell').style.backgroundColor = "#CCF";
		document.getElementById('new_fee_lender').style.backgroundColor = "#CCF";
		document.getElementById('new_fee_lender').readOnly = true;
	}
	if (insp == "N") {
		document.getElementById('inspCell').style.backgroundColor = "#CCF";
		document.getElementById('new_fee_inspection').style.backgroundColor = "#CCF";
		document.getElementById('new_fee_inspection').readOnly = true;
	}
	if (rush == "N") {
		document.getElementById('rushCell').style.backgroundColor = "#CCF";
		document.getElementById('new_fee_rush').style.backgroundColor = "#CCF";
		document.getElementById('new_fee_rush').readOnly = true;
	}
	if (hard == "N") {
		document.getElementById('printCell').style.backgroundColor = "#CCF";
		document.getElementById('new_fee_printing').style.backgroundColor = "#CCF";
		document.getElementById('new_fee_printing').readOnly = true;
		document.getElementById('handlingCell').style.backgroundColor = "#CCF";
		document.getElementById('new_fee_handling').style.backgroundColor = "#CCF";
		document.getElementById('new_fee_handling').readOnly = true;
		document.getElementById('shippingCell').style.backgroundColor = "#CCF";
		document.getElementById('new_fee_shipping').style.backgroundColor = "#CCF";
		document.getElementById('new_fee_shipping').readOnly = true;
	}
		
	if (document.getElementById('taxRow').style.display == "none") {
		document.getElementById('lendRow').style.display = "";
		document.getElementById('inspRow').style.display = "";
		document.getElementById('rushRow').style.display = "";
		document.getElementById('printRow').style.display = "";
		document.getElementById('handlingRow').style.display = "";
		document.getElementById('shippingRow').style.display = "";
		document.getElementById('taxRow').style.display = "";
	
	} else {
		
		if (lendamt == "0.00")		
			document.getElementById('lendRow').style.display = "none";
		if (inspamt == "0.00")	
			document.getElementById('inspRow').style.display = "none";
		if (rushamt == "0.00")	
			document.getElementById('rushRow').style.display = "none";
		if (ordform == "RCW_64") {
			document.getElementById('processingRow').style.display = "";
		} else if (pmtamt == 0) {
			document.getElementById('processingRow').style.display = "none";
		}
		if (hardamt == "0.00" && shipamt == "0.00" && handlng == "0.00") {
			document.getElementById('printRow').style.display = "none";
			document.getElementById('handlingRow').style.display = "none";
			document.getElementById('shippingRow').style.display = "none";
		}
		if (taxamt == "0.00")
			document.getElementById('taxRow').style.display = "none";
	}
}

function Instructions(setting)
{
	if (setting == undefined) return;
	
	if (setting == "N") {
		document.getElementById('rules').style.display = 'none';
		document.getElementById('norules').style.display = 'block';
		document.getElementById('locate').focus();
	} else {
		document.getElementById('rules').style.display = 'block';
		document.getElementById('norules').style.display = 'none';
	}
	document.getElementById('showinstr').value = setting;
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	var reason = document.getElementById("adjustment_reason").value;
	
	if (actn == 'save' && reason == '') {
		alert("You must provide a reason for this adjustment.");
		document.getElementById("adjustment_reason").focus();
		return;
	}
		
	EnableAllControls(document.adiAdjustCharges);
	document.adiAdjustCharges.submit();
}

</script>


<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css"> 
input[type=text] { width: 65px; font-size:14px; } 
input.text { width: 65px; font-size:14px; } 
input.gray { background-color:#CCF; text-align:right; border:none }
td.lines { border:1px solid; height:24px; padding-left:5px; padding-right:5px }
td.plain { border-style:none; height:24px; padding-left:5px; padding-right:5px }
td.gray { border:1px solid; height:24px; background-color:#CCF; padding-left:5px; padding-right:5px }
li { padding-top:0; padding-bottom:7px; margin-right:50px }
</style>

</head>
<body>
<div class="container">
<form name="adiAdjustCharges" action="adiAdjustCharges.php" method="post">

<?php 
	PageHeader('Adjust Fees & Payments');
	if ($err > '') {
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
		die($err);
	} 
?>

<input type="hidden" name="action" 		id="action" 	value="<?php echo $action;?>" />
<input type="hidden" name="adjType"		id="adjType"	value="<?php echo $adjType;?>" />
<input type="hidden" name="ord_id" 		id="ord_id" 	value="<?php echo $ord_id;?>" />
<input type="hidden" name="saved"		id="saved"		value="<?php echo $saved;?>" />
<input type="hidden" name="showinstr" 	id="showinstr" 	value="<?php echo $showinstr;?>"  />

<table style="width:99%; border-style:none; padding:0px">
    <tr><td colspan="2" style="height:5px"></td></tr>
    <tr>
    	<td>
        	<table style="border-style:none; padding:0px">
            	<tr>
                    <td class="bigblue" colspan="3">
                    	<b><?php echo $camname;?></b>
                    </td>
                </tr>
                <tr>
                    <td colspan="2" style="height:35px; font-size:larger"><b>Order Number:</b></td>
					<td style="font-size: larger"><b><?php echo $ord_number;?></b></td>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                    <td>Report Type:</td>
                    <td><b><?php echo $report_name;?></b></td>
                </tr>
                <tr><td colspan="3" style="height:5px"><a name="919"></a></td></tr>
                <tr>
                    <td style="width:10px">&nbsp;</td>
                    <td style="width:125px">Association:&nbsp;</td>
                    <td><b><?php echo $ca_name;?></b></td>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                    <td>Home Address:</td>
                    <td><b><?php echo $addr . ", " . $csz;?></b></td>
                </tr>
                <tr><td colspan="3" style="height:5px"></td></tr>
                <tr>
                	<td>&nbsp;</td>
                    <td>Current Status:</td>
                    <td><?php 
						echo $ord_status . ", ";
						if (OnlinePayment($ord_payment_method)) {
							if ($charged) echo "Charged, ";
							else echo "Not Charged, ";
						} else {
							if ($ord_payment_received == "Y") echo "Paid, ";
							else echo "Not Paid, ";
						}
						if ($billed) echo "Billed";
						else echo "Not Billed"; ?>
					</td>
                </tr>
            </table>
        </td>
        <td style="vertical-align:top">
        	<table style="border-style:none; float:right">
            	<tr>
                	<td style="text-align:left"><a href="javascript: AskCancel()">Back</a></td>
                </tr>
            	<tr>
                	<td style="height:25px; text-align:left; vertical-align:bottom">
                		<a href="javascript: SubmitIt('main')">Main Menu</a>
                    </td>
                </tr>
            </table>
		</td>
    </tr>   	
</table>

<div id="norules">
<p style="margin-top:15px; margin-bottom:20px; color:rgb(#a00000); font-size:larger"><b><i>
	If you are not familiar with this page, please read the	<a href="javascript: Instructions('Y')">Adjustments Guide</a> before entering an adjustment.</i></b>
</p>
</div>
<div id="rules">
<p style="margin-top:15px; margin-bottom:20px">
	<a href="javascript: Instructions('N')">Hide Guide</a>
</p>

<p style="color:rgb(#a00000); margin-top:15px; margin-bottom:5px; font-size:larger"><b>What This Page Does</b></p>
<p style="margin-left:30px; margin-right:50px; margin-top:5px; margin-bottom:5px">This page is used to adjust the fees for individual products or services.&nbsp;&nbsp;You can also use it to &quot;no charge&quot; an order, credit any remaining balance due for an order, or reverse a payment posted to an order.&nbsp;
</p>

<p style="color:rgb(#a00000); margin-top:15px; margin-bottom:5px; font-size:larger"><b>What This Page Does <u>Not</u> Do</b></p>
<p style="margin-left:30px; margin-right:50px; margin-top:5px; margin-bottom:5px">This page does <u>not</u> change the products or services <u>included</u> with the order, it only changes what is <u>charged</u> for them.&nbsp;&nbsp;If you need to add or remove a product or service, use the &quot;Change Order Options&quot; link on the Order Info page.  It will adjust the fees for you.
</p>
<p style="margin-left:30px; margin-right:50px; margin-top:5px; margin-bottom:5px">This page does <u>not</u> let you cancel an order. Even if you set all fees to zero or credit the entire remaining balance, the order will still be active.&nbsp;&nbsp;To cancel the order, return to the Order Info page and click the &quot;Change Status&quot; link, then click the &quot;Cancel Order&quot; radio button.&nbsp;&nbsp;It will take care of all  charge adjustments and any refunds needed for you.
</p>

<p style="color:rgb(#a00000); margin-top:15px; margin-bottom:5px; font-size:larger"><b>Instructions</b></p>
<p style="margin-left:30px; margin-right:50px; margin-top:5px; margin-bottom:5px"><b><u>To Adjust Fees</u></b> - Type the new charges into the &quot;New Amount&quot; column and the totals will recalculate automatically.&nbsp;&nbsp;If you make a mistake entering an amount, just re-type the number.&nbsp;&nbsp;You can also reset the page to its original values by clicking the &quot;Reload Defaults&quot; link at the bottom of the charges list.&nbsp;&nbsp;When the new charges are all correct, click the &quot;Post Adjustment&quot; button to save your changes.</p>

<p style="margin-left:30px; margin-right:50px; margin-top:8px; margin-bottom:5px"><b><u>To &quot;No Charge&quot; an Order</u></b> - Click the "Make Order No Charge" button.&nbsp;&nbsp;All charges for all products and services for the order will be set to zero.&nbsp;&nbsp;If the order was paid by credit card, and the card has actually been charged, a refund will be issued.&nbsp;&nbsp;Any other payments received will result in a "Refund Due" status for the order.</p>

<p style="margin-left:30px; margin-right:50px; margin-top:8px; margin-bottom:5px"><b><u>To Reverse a Payment</u></b> - Click the "Reverse Payment" button.&nbsp;&nbsp;All payments previously applied will be removed and the amount due for the order will be recalculated.&nbsp;&nbsp;If the order was paid by credit card, and the card has actually been charged, that card will receive a refund.&nbsp;&nbsp;<span style="color:red"><b><i>This function should <u>only</u> be used when a payment has been entered for the wrong order&nbsp;&nbsp;<u>OR</u>&nbsp;&nbsp;when a check for the wrong amount was posted to the order and is being returned or destroyed!</i></b></span></p>

<p style="margin-left:30px; margin-right:50px; margin-top:8px; margin-bottom:5px"><b><u>To Credit Remaining Balance</u></b> - Click the "Credit Remaining Balance" button.&nbsp;&nbsp;A credit in the amount still due for the order will be added to the order, giving the order a zero balance due.&nbsp;&nbsp;<b><i>Do <u>not</u> use this function to "No Charge" an order.</i></b>&nbsp;&nbsp;The two are not the same thing.</p>

<p style="color:rgb(#a00000); margin-top:15px; margin-bottom:5px; font-size:larger"><b>Things to Remember</b></p>
<ul style="margin-top:0; margin-bottom:5px; margin-right:50px">
<li>You must enter a reason for making the change.&nbsp;&nbsp;Be brief, but clear, e.g. &quot;Per Brenda.&quot;, &quot;Check applied to wrong order.&quot; or &quot;Developer discount.&quot;&nbsp;&nbsp;<u>For additional charges, the reason you enter appears in  the emails sent to the customer</u>.</li>
<li>Fields with gray backgrounds are calculated for you and cannot be changed.</li>
<li>You can show all charge types, even if they don't apply to this order, by clicking the link above the charges table.  If a "New Amount" field for an option shown there is grayed out, it cannot be edited because that option is not part of this order. To add a needed option, cancel out of this page then click the Change Order Options link on the Order Info page.</li>
<li>If a given button you expect to see is not visible, it does not apply to this order at this time.</li>
<li>&quot;No Charge&quot;, &quot;Credit Remaining Balance&quot; and &quot;Reverse Payment&quot; have different impacts on the order and on your company's revenue.&nbsp;&nbsp;If you are not sure which to use, contact Tech Support for assistance.</li>
<li>If the order has already been billed, an adjusting transaction will be posted to your company's account for any revenue changes.</li>
<li>With the exception of adjusting a charge for an individual item, none of the actions taken on this page can be &quot;undone&quot;, so read the &quot;ARE YOU SURE?&quot; warnings carefully before you click &quot;OK&quot;.</li>
<li>You <u>cannot</u> increase the charges for Credit Card orders that have been delivered. Should that be necessary, contact Tech Support for help.</li>
<li>You <u>can</u> reduce charges for delivered Credit Card orders. If you do so, a refund will happen <u>as soon as you click &quot;OK&quot;</u>.&nbsp;&nbsp;If you accidentally issue a credit that is wrong, contact Tech Support <u>immediately</u> so that we can take corrective action.</li>
<li>If you have questions, contact Tech Support <i>before</i> posting your adjustment.</li>
</ul>
<p style="margin-top:0; margin-bottom:20px"><a href="javascript: Instructions('N')">Hide Guide</a></p>
</div>

<table>
	<tr id="updateRow">
    	<td colspan="3" style="height:40px; font-size:larger">
        	<b>This order is an update of order <?php 
				echo $ord_update_for;
				if ($ord_fee_updated_order == 0) echo ", which has been paid in full."; 
				else echo ", which has a balance due of " . DollarAmount($ord_fee_updated_order) . '.';?>
            </b>
        </td>
    </tr>
	<tr id="updatedRow">
    	<td colspan="3" style="height:40px; font-size:larger"><b><?php
			if (count($aryUpdates) == 1) {
				echo 'This order was updated by order ' . $ord_update_by . ".&nbsp;&nbsp;";
				if ($UpdatesTotal == 0) echo 'It has a zero balance due.';
				else echo 'It has a balance due of ' . DollarAmount($UpdatesTotal) . ".";
			} else {
				echo 'This order has ' . count($aryUpdates) . ' updates.&nbsp;&nbsp;';
				if ($UpdatesTotal == 0) echo 'None of them have a balance due.';
				else echo 'They have a total balance due of ' . DollarAmount($UpdatesTotal) . ".";
			} ?></b>
        </td>
    </tr>
    <tr>
        <td colspan="3" style="height:40px; font-size:larger"><b>Reason for this Adjustment:</b>&nbsp;&nbsp;
        	<input type="text" name="adjustment_reason" id="adjustment_reason" 
        		style="width:350px; background-color:yellow" 
            	value="<?php echo $adjustment_reason;?>" onchange="ChangedReason()" />
        </td>
    </tr>
  	<tr>
    	<td colspan="3" style="height:30px; font-size:larger">
        	<b>Fees &amp; Charges for this Order</b>
		</td>
    </tr>
<?php 
if (GoodDate($ord_billed_time)) { ?>
	<tr>
        <td colspan="3" style="height:45px; vertical-align:top">
            <i>This order has alredy been billed to your account.  Changes to individual charges will 
            only affect the balance due.<br>Any change in your revenue will be reflected as an 
            adjustment to your account.</i>
    	</td>
    </tr><?php
} ?>

    <tr style="vertical-align:top">
    	<td style="width:30px">&nbsp;</td>
        <td>
        	<table style="border-style:none; border-collapse:collapse">
				<tr>
					<td colspan="3" style="height:36px; text-align:center; font-size:smaller">
						<span id="showall"><a href="javascript: ShowAllCharges()">Show/Hide Unused Charge Types</a></span>
					</td>
				</tr>
            	<tr>
                	<th style="text-align:left; border-bottom:2px solid; padding-left:5px"><b>Product/Service</b></th>
                    <th style="text-align:right; line-height:1; border-bottom:2px solid"><b>Current Amount</b></th>
                    <th style="text-align:right; line-height:1; border-bottom:2px solid"><b>New Amount</b></th>
                </tr>
            	<tr>
                	<td class="plain">Report Fee</td>
                    <td class="gray" style="width:100px; text-align:right"><?php echo '$' . number_format($ord_fee_report, 2);?></td>
                    <td class="lines" style="width:100px; text-align:center">
                        <input type="text" name="new_fee_report" id="new_fee_report" 
                        	style="text-align:right; border:none" onchange="ChangedAmt()" 
                        	value="<?php echo number_format($new_fee_report, 2);?>" />
                    </td>
                </tr>
            	<tr id="lendRow">
                	<td class="plain">Special Lender Report</td>
                    <td class="gray" style="text-align:right"><?php echo number_format($ord_fee_lender, 2);?></td>
                    <td id="lendCell" class="lines" style="text-align:center">
                        <input type="text" name="new_fee_lender" id="new_fee_lender" 
                        	style="text-align:right; border:none" onchange="ChangedAmt()" 
                            value="<?php echo number_format($new_fee_lender, 2);?>" />
                    </td>
                </tr>
				<tr id="inspRow">
                	<td class="plain">Inspection Fee</td>
                	<td class="gray" style="text-align:right"><?php echo number_format($ord_fee_inspection, 2);?></td>
                    <td id="inspCell" class="lines" style="text-align:center">
                        <input type="text" name="new_fee_inspection" id="new_fee_inspection" 
                        	style="text-align:right; border:none" onchange="ChangedAmt()" 
                            value="<?php echo number_format($new_fee_inspection, 2);?>" />
                    </td>
                </tr>
				<tr id="rushRow">
                	<td class="plain">Rush Processing</td>
                    <td class="gray" style="text-align:right"><?php echo number_format($ord_fee_rush, 2);?></td>
                    <td id="rushCell" class="lines" style="text-align:center">
                        <input type="text" name="new_fee_rush" id="new_fee_rush"  
                        	style="text-align:right; border:none" onchange="ChangedAmt()"
                            value="<?php echo number_format($new_fee_rush, 2);?>" />
                    </td>
                </tr>
				<tr id="processingRow">
                	<td class="plain">
<?php					if ($ord_report_form == "RCW_64" && $ord_update_for == '')
							echo "Processing Fee"; 
						elseif ($ord_payment_method == "(No Charge)") 
							echo "Payment Method Fee";
						elseif ($ord_payment_method == "At Closing") 
							echo "Payment At Closing";
						else 
							echo "Payment by " . $ord_payment_method; 
?>
						&nbsp;&nbsp;
					</td>
                    <td class="gray" style="text-align:right"><?php echo number_format($ord_fee_payment, 2);?></td>
                    <td id="paymentCell" class="lines" style="text-align:center">
                        <input type="text" name="new_fee_payment" id="new_fee_payment" 
                        	style="text-align:right; border:none" onchange="ChangedAmt()" 
                            value="<?php echo number_format($new_fee_payment, 2);?>"  />
                    </td>
                </tr>
				<tr id="printRow">
                	<td class="plain">Printing Fee</td>
                    <td class="gray" style="text-align:right"><?php echo number_format($ord_fee_printing, 2);?></td>
                    <td id="printCell" class="lines" style="text-align:center">
                        <input type="text" name="new_fee_printing" id="new_fee_printing" 
                        	style="text-align:right; border:none" onchange="ChangedAmt()"
                            value="<?php echo number_format($new_fee_printing, 2);?>" />
                    </td>
                </tr>
				<tr id="handlingRow">
                	<td class="plain">Handling Charge</td>
                    <td class="gray" style="text-align:right"><?php echo number_format($ord_fee_handling, 2);?></td>
                    <td id="handlingCell" class="lines" style="text-align:center">
                        <input type="text" name="new_fee_handling" id="new_fee_handling" 
                        	style="text-align:right; border:none" onchange="ChangedAmt()" 
                            value="<?php echo number_format($new_fee_handling, 2);?>" />
                    </td>
                </tr>
				<tr id="shippingRow">
                	<td class="plain">Shipping</td>
                    <td class="gray" style="text-align:right"><?php echo number_format($ord_fee_shipping, 2);?></td>
                    <td id="shippingCell" class="lines" style="text-align:center">
                        <input type="text" name="new_fee_shipping" id="new_fee_shipping" 
                        	style="text-align:right; border:none" onchange="ChangedAmt()"
                            value="<?php echo number_format($new_fee_shipping, 2);?>" />
                    </td>
                </tr>

<?php	$ord_tax = $ord_fee_tax_state + $ord_fee_tax_county + $ord_fee_tax_local + $ord_fee_tax_fed;	?>
<?php	$total_tax = $new_fee_tax_state + $new_fee_tax_county + $new_fee_tax_local + $new_fee_tax_fed;	?>

				<tr id="taxRow">
                	<td class="plain">Sales Tax</td>
                    <td class="gray" style="text-align:right">
						<?php echo number_format($ord_tax, 2);?>
                    </td>
                    <td class="gray" style="text-align:center">
                    	<input type="text" name="total_tax" id="total_tax" readOnly="true" 
                    	class="gray" onfocus="document.getElementById('adjustment_reason').focus()"
                        value="<?php echo number_format($total_tax, 2);?>" />
                        
                        <input type="hidden" name="new_fee_tax_state" 	id="new_fee_tax_state" 	
                            value="<?php echo number_format($new_fee_tax_state, 2);?>" />
                        <input type="hidden" name="new_fee_tax_county" 	id="new_fee_tax_county" 
                            value="<?php echo number_format($new_fee_tax_county, 2);?>" />
                        <input type="hidden" name="new_fee_tax_local" 	id="new_fee_tax_local" 	
                            value="<?php echo number_format($new_fee_tax_local, 2);?>" />
                        <input type="hidden" name="new_fee_tax_fed" 	id="new_fee_tax_fed" 	
                            value="<?php echo number_format($new_fee_tax_fed, 2);?>" />
                    </td>
                </tr>
                
				<tr>
                	<td class="plain" style="height:28px; padding-top:2px; vertical-align:top"><b>Total Charges</b></td>
                    <td class="gray" style="height:28px; padding-top:2px; text-align:right; vertical-align:top; border-top:2px solid">
                    	<b>$<?php echo number_format($ord_fee_total, 2);?></b>
                    </td>
                    <td class="gray" style="height:28px; padding-top:2px; text-align:center; vertical-align:top; border-top:2px solid">
                    	<input type="text" name="new_fee_total" id="new_fee_total" readOnly="true" 
                        class="gray" style="font-weight:bold" 
                        onfocus="document.getElementById('adjustment_reason').focus()"
                        value="$<?php echo number_format($new_fee_total, 2);?>" />
                    </td>
                </tr>
				<tr>
                	<td class="plain" style="padding-top:2px">Total Paid</td>
                    <td class="gray" style="padding-top:2px; text-align:right"><?php echo number_format($ord_fee_paid, 2);?></td>
                    <td class="gray" style="padding-top:2px; text-align:center">
                    	<input type="text" id="new_fee_paid" name="new_fee_paid" readOnly="true" 
                        class="gray" 
                        value="<?php echo number_format($new_fee_paid, 2);?>" />
                    </td>
                </tr>
				<tr>
                	<td class="plain">Credits/Adjustments</td>
                	<td class="gray" style="text-align:right"><?php echo number_format($ord_fee_credits, 2);?></td>
                	<td class="gray" style="text-align:center">
                    	<input type="text" id="new_fee_credits" name="new_fee_credits" readOnly="true" 
                        class="gray" 
                        value="<?php echo number_format($new_fee_credits, 2);?>" />
                    </td>
                </tr>
				<tr>
                	<td class="plain">Refunds</td>
                	<td class="gray" style="text-align:right"><?php echo number_format($ord_fee_refunded, 2);?></td>
                	<td class="gray" style="text-align:center">
                    	<input type="text" id="ord_fee_refunded" name="ord_fee_refunded" readOnly="true" 
                       	class="gray" 
                        value="<?php echo number_format($ord_fee_refunded, 2);?>" />
                    </td>
                </tr>
				<tr>
                	<td class="plain" style="height:30px; padding-top:2px"><b>Balance Due</b></td>
                    <td class="gray" style="height:30px; padding-top:2px; text-align:right; 
 	border-top:2px solid">
                    	<b>$<?php echo number_format($ord_fee_balance_due, 2);?></b></td>
                    <td id="newbal" class="gray" style="height:30px; padding-top:2px; text-align:center; border-top:2px solid<?php
 	if ($new_fee_balance_due< 0) echo '; background-color:#FF99CC';?>">
                    	<input type="text" name="new_fee_balance_due" id="new_fee_balance_due" readOnly="true" 
                        	class="gray" style="font-weight:bold<?php 
                        	if ($new_fee_balance_due< 0) echo '; background-color:#FF99CC';?>" 
                            value="$<?php echo number_format($new_fee_balance_due, 2);?>" />
                    </td>
                </tr>
                <tr>
                	<td style="padding-top:10px; text-align:center; vertical-align:middle; font-size:smaller">
							<a href="javascript: SubmitIt('reload')">Reload Defaults</a>
                    </td>                	
                	<td colspan="2" style="padding-top:10px; text-align:center; vertical-align:middle; padding-left:20px">
                        <table style="border-style:none">
                        	<tr>
                                <td style="width:36px; background-color:#CCF;">&nbsp;</td>
                                <td style="font-size:smaller">&nbsp;=&nbsp;Not Editable</td>
                            </tr>
                        </table>
                    </td>
                </tr>
			</table>
        </td>
        <td style="width:300px">
        	<table style="width:100%; border-style:none">
                <tr id="prevDiscountsRow">
                	<td style="height:30px; text-align:center; color:rgb(#a00000); font-size:smaller">
                    	<b><?php
                    	if ($prev_discounts == 0) {
							echo 'This order has no previous discounts.';
						} else { 
							echo 'This order has already received<br>$'  
								. number_format($prev_discounts,2) . ' in discounts.';
						} ?></b>
                    </td>
                </tr>
                <tr id="waitRow">
                	<td style="height:30px; text-align:center; color:red; font-size:larger">
                    	<b><i>Processing adjustment...</i></b>
					</td>
                </tr>                
            	<tr>
                	<td style="text-align:center; height:30px"><b>Total of this Adjustment</b></td>
                </tr>
                <tr>
                	<td style="text-align:center">
                    	<input type="text" name="new_discount" id="new_discount" readonly
                        	style="background-color:#CCF; text-align:right; font-weight:bold; width:70px"
                        	value="$<?php echo number_format($new_discount, 2);?>" />
                	</td>
                </tr>
                <tr><td style="height:20px">&nbsp;</td></tr>
            	<tr>
                	<td style="height:50px; text-align:center">
                        <input type="button" name="cmdContinue" id="cmdContinue" value="Post Adjustment" 
                        onclick="javascript: Adjustment()" />
                    </td>
                </tr>
            	<tr id="noCge">
                	<td style="height:50px; text-align:center">
            			<input type="button" name="cmdNC" id="cmdNC" value='Make Order "No Charge"' 
                        onclick="javascript: MakeNoCharge()" />
                	</td>
                </tr>
                <tr id="creditBal">
                	<td style="height:50px; text-align:center">
             			<input type="button" name="cmdCreditBal" id="cmdCreditBal" 
                        value="Credit Remaining Balance" onclick="javascript: CreditRemaining()" />
                    </td>
                </tr>
                <tr id="reversePmt">
                	<td style="height:50px; text-align:center">
             			<input type="button" name="cmdReverse" id="cmdReverse" 
                        value="Reverse Payment" onclick="javascript: ReversePayment()" />
                    </td>
                </tr>
                <tr>
                	<td style="height:50px; text-align:center">
						<input type="button" name="cmdCancel" id="cmdCancel" value="Cancel &amp; Return" 
                        onclick="javascript: AskCancel()" />
                    </td>
                </tr>
			</table>                
        </td>
    </tr>
    <tr><td colspan="3" style="height:20px">&nbsp;</td></tr>
</table>
<input type="text" id="locate" style="font-size:1px; width:1px; height:1px; border:none" onfocus="javascript: document.getElementById('adjustment_reason').focus()"  />

<script type="text/javascript">

if (actn == "reload") SubmitIt('reload');
	
// Initialize form.
	var pmtmeth 	= "<?php echo $ord_payment_method;?>";
	var billed  	= "<?php if ($billed) echo 'Y'; else echo 'N';?>";
	var type 		= "<?php echo $ut;?>";
	var online		= "<?php if (OnlinePayment($ord_payment_method)) echo "Y"; else echo "N";?>";
	var ut 			= "<?php echo $ut;?>";
	
	var prev 		= <?php echo $prev_discounts;?>;
	var rbal 		= <?php echo $ord_fee_balance_due;?>;
	var amtpaid		= <?php echo $new_fee_paid;?>;	
	var updt 		= "<?php if ($ord_update_for > '') echo 'Y'; else echo 'N';?>";
	var updtd		= "<?php if (count($aryUpdates) > 0) echo 'Y'; else echo 'N';?>";
	var tax 		= "<?php echo $cam_tax_collect;?>";
	var rpt 		= "<?php echo $ord_report_type;?>";
	var refunded	= <?php echo $ord_fee_refunded;?>;
	
	ShowAllCharges();

	if (pmtmeth == "Credit Card") {
		if (ut == "System Admin") {
			document.getElementById("new_fee_payment").style.backgroundColor = "white";	
			document.getElementById("paymentCell").style.backgroundColor = "white";	
			document.getElementById("new_fee_payment").readOnly = false;
		} else {
			document.getElementById("new_fee_payment").style.backgroundColor = "#CCF";	
			document.getElementById("paymentCell").style.backgroundColor = "#CCF";	
			document.getElementById("new_fee_payment").readOnly = true;
		}
	}	
/*
	var rush		= "<?php echo $ord_rush;?>";
	var rush_fee	= <?php echo $ord_fee_rush;?>;
	var insp 		= "<?php echo $ord_inspect;?>";
	var insp_fee 	= <?php echo $ord_fee_inspection;?>;
	var lendid		= <?php echo $ord_lender_id;?>;
	var lend_fee	= <?php echo $ord_fee_lender;?>;
	var hardcopy	= "<?php echo $ord_print;?>";
	var hard_fee	= <?php echo $ord_fee_printing;?>;
	var hand_fee	= <?php echo $ord_fee_handling;?>;
	var ship_fee	= <?php echo $ord_fee_shipping;?>;
	
	
	if (rpt == "Lender" && lendid > -1) {
		// let the row show
	} else if (lend_fee == 0) {
		document.getElementById("new_fee_lender").value = "0.00";
		document.getElementById("lendRow").style.display = "none";
	}
	
	if (rush == "N" && rush_fee == 0) {
		document.getElementById("new_fee_rush").value = "0.00";
		document.getElementById("rushRow").style.display = "none";
	}
	
	if (insp == "N" && insp_fee == 0) {
		document.getElementById("new_fee_inspection").value = "0.00";
		document.getElementById("inspRow").style.display = "none";
	}
// background-color:#CCF
	
	if (hardcopy == "N" && hard_fee == 0 && hand_fee == 0 && ship_fee == 0) {
		document.getElementById("new_fee_printing").value = "0.00";
		document.getElementById("printRow").style.display = "none";
		
		document.getElementById("new_fee_handling").value = "0.00";
		document.getElementById("handlingRow").style.display = "none";
		
		document.getElementById("new_fee_shipping").value = "0.00";
		document.getElementById("shippingRow").style.display = "none";
	}
	
	if (tax == "N") {
		document.getElementById("taxRow").style.display = "none";		
	}
	
*/
	if (updt == "N") {
		document.getElementById("updateRow").style.display = "none";		
	}
	if (updtd == "N") {
		document.getElementById("updatedRow").style.display = "none";		
	}
	// Buttons
	if (pmtmeth == "(No Charge)") {
		// No buttons should should be active.
		document.getElementById("cmdNC").disabled = true;
		document.getElementById('cmdCreditBal').disabled = true;
//		document.getElementById('cmdCustRev').disabled = true;
		document.getElementById('cmdReverse').disabled = true;
		alert("This order is already 'No Charge', so no further adjustments can be made.");
		SubmitIt('cancel');
		
	} else {
		// even delivered && billed orders can be adjusted
	
		if (!(rbal > 0) || !(amtpaid < 0)) { 
			// there's nothing to credit or nothing has been paid.
			document.getElementById('cmdCreditBal').disabled = true;
		}
		
		if (amtpaid == 0 || amtpaid == (refunded * -1)) {
			// there is nothing to reverse or payment has already been refunded.
//			document.getElementById('cmdCustRev').disabled = true;
			document.getElementById('cmdReverse').disabled = true;
			
		} else {
			// something paid and not already refunded.
			if (online == "N") {
//				document.getElementById('cmdCustRev').disabled = true;
//			} else {
//				document.getElementById('cmdReverse').disabled = true;
			}
//			if (ut != "System Admin") {
//				document.getElementById('cmdCustRev').disabled = true;
//			}
		}
	}

	// hide unneeded rows.
	
	if (document.getElementById("cmdNC").disabled == true) {
		document.getElementById('noCge').style.display="none";
	}
		
	if (document.getElementById('cmdCreditBal').disabled == true)
		document.getElementById('creditBal').style.display="none";
	
//	if (document.getElementById('cmdCustRev').disabled == true)
//		document.getElementById('custChargeback').style.display="none";
	
	if (document.getElementById('cmdReverse').disabled == true)
		document.getElementById('reversePmt').style.display="none";

	if (document.getElementById('saved').value == 'Y')
		document.getElementById('cmdContinue').disabled = true;
	
	document.getElementById('waitRow').style.display = "none";
	
	Instructions(document.getElementById('showinstr').value);
	
	document.getElementById('adjType').value = '';
	document.getElementById('action').value = '';
	
	var first = "<?php echo $firstpass;?>";
	if (first == "Y") {
		document.getElementById('verytop').focus();
		document.getElementById('adjustment_reason').focus();
	}

	var btn = '';
	
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
