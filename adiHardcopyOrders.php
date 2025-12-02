<?php

include_once("adiInclude.php");
include_once("adiIncludePayments.php");
include_once("adiIncludeEmails.php");
SessionSet(false, "adiHardcopyOrders");

// CWD DOES NOT USE HARDCOPY DELIVERY

/*
	This page is used to mark a hardcopy order as "Downloaded", "Printed", "Ready", "Delivered".

	2022-03-22
		Added parens to addition for a number_format() to avoid warning about deprecation.
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2020-09-15
		Did away with status of Pickup. (It was used instead of "Ready" for office pickup 
		  orders.) It, like shipped orders, will now be "Ready".
		All history records containing Pickup were changed to Ready.
	2019-02-02
		Corrected bad variable names for CAM and CA.
	2019-01-14
		Pop-up asking if download was successful was being hidden by other pages.  Removed. 
		Once download link is clicked, status is changed to Downloaded.
	2017-08-02
		Added SessionSet(), verified/fixed all window.location.replace, removed
			any SessionLink due to using global $sid.
	2016-08-10
		Added third parameter to calls to ProcessCardTransaction() so that we can
		isolate "zero amount" errors.
	2015-12-31
		Test CC return on Transaction_Approved instead of Transaction_Error.
	2015-10-12
		Changed for Payeezy.
	2015-09-10
		Updated mysql_ functions.
	2015-08-26
		Transaction time was being formatted m-d-y, not Y-m-d, resulting in "0000-00.."
		date time.  Corrected.
	2015-08-11
		Bug fix based on error log: missing ;
	2015-06-24
		Added session write close.
	2015-03-06 00:03:42
		Processed by HTML_to_CSS.
	2015-02-26 23:02:27
		Processed by HTML_to_CSS.

*/

// Test for active session:
if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("Ship Order: Restricted access.");

// Get session vars.
$ut 	= $_SESSION['sn_user_type'];
$un		= $_SESSION['sn_user_name'];
$ord	= $_SESSION['sn_order'];

// Set variables.
$action 	= NullPost('action');
$err 		= '';
$msg		= '';
$lnk 		= '';
$success	= '';
$shipamt 	= 0;
$shipdate 	= NullPost('shipdate', date('Y-m-d H:i:s', time()));
$noshipfee	= CheckBoxPost('noshipfee');
$tracknum	= NullPost('tracknum');
$downloaded = false;
$printed	= false;
$packaged 	= false;
$shipped 	= false;
$downloadedBy = '';
$printedBy	= '';
$packagedBy = '';
$shippedBy	= '';
$newstatus	= NullPost('newstatus');
$zipspathF	= '';
$zipspathS	= '';
$aryDocs 	= array();
$conn 		= ConnectDB();

// Navigation
PagePut("adiHardcopyOrders.php");
//echo print_r($_SESSION['sn_pages'], true) . '<br>';

if ($ut == "Public User")	$err = "Restriced access.";
elseif (!isset($_SESSION['sn_order']))	$err = "Order ID missing from session. Cannot continue.";
elseif (!is_numeric($ord) || $ord < 1) 	$err = "Invalid order ID. Cannot continue.";

// Fetch the order data.
if ($err == '') {
	$sql =	'SELECT orders.*, cam.*, ca1.*, adden_name, misc_name, '
		.	'lender_name, uploads_bank, prod_display_name '
		.	' FROM orders '
		.	'INNER JOIN cam ON orders.ord_cam = cam.cam_id '
		.	'INNER JOIN ca1 ON orders.ord_ca = ca1.ca_id '
		.	'INNER JOIN products ON orders.ord_prod_id = products.prod_id '
		.	'LEFT JOIN addendums ON orders.ord_adden_id = addendums.adden_id '
		.	'LEFT JOIN misc_forms ON orders.ord_misc_id = misc_forms.misc_id '
		  . "LEFT JOIN lender_forms ON orders.ord_lender_id = lender_forms.lender_id "
		  . "LEFT JOIN lender_uploads ON orders.ord_id = lender_uploads.uploads_ord "
		. 	'WHERE ord_id = ' . $ord;
		
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err .= "Could not retrieve order information.  Contact Tech Support with this message:<br>" 
		. mysqli_error($conn) . '<br>' . $sql . '<br>';
	} else {
		// Get the data.
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		$camname = HTMLPrep($cam_name);
		$assnname = HTMLPrep($ca_name);
		$ord_notes = HTMLPrep($ord_notes);
		mysqli_free_result($qry);
	}
}

// Verify that user should be on this page.
if ($err == '') {
	if ($ord_status == "Approved"
	|| $ord_status == "Downloaded" 
	|| $ord_status == "Printed" 
	|| $ord_status == "Ready" 
	|| $ord_status == "Pickup" 
	|| $ord_status == "Pick Docs"
	|| $ord_status == "Delivered") {
		// It's OK
	} else {
		// Shouldn't be here.
		$err = "The status of this order is '" . $ord_status . "', so you should not be on this page.<br>"
			 . "Please advise Tech Support so that this can be fixed.";
	}
}

// Fetch the actions/users to load the "by" fields.
if ($err == '') {
	$sql =	"SELECT hist_action, hist_user FROM orders_history "
		.	'WHERE hist_ord_id = ' . $ord
		.	' ORDER BY hist_time DESC';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err .= "Could not retrieve order history.  Contact Tech Support with this message:<br>" 
		. mysqli_error($conn) . '<br>' . $sql . '<br>';
	} elseif (mysqli_num_rows($qry) > 0) {
		// search for the first occurrance of each needed action.
		while($row = mysqli_fetch_row($qry)) {
			// Start with Downloaded.
			$tst = strtolower(substr($row[0], 0, 10));
			if ($downloaded === false && $tst == "downloaded") {
				$downloaded = true;
				if ($row[1] > '') $downloadedBy = $row[1];
			} elseif ($printed === false && $tst == "printed") {
				$printed = true;
				if ($row[1] > '') $printedBy = $row[1];
			} elseif ($packaged === false && ($tst == "ready" || $tst == "pickup")) {
				$packaged = true;
				if ($row[1] > '') $packagedBy = $row[1];
			} elseif ($shipped === false && ($tst == "shipped" || $tst == "picked up")) {
				$shipped = true;
				if ($row[1] > '') $shippedBy = $row[1];
			}
		} // end of while
		mysqli_free_result($qry);
		
	} else {
		$err = "This order does not have any history records.  It cannot be processed.<br>"
			.	"Please contact Tech Support with the order number.";
		mysqli_free_result($qry);
	}
}

// Format path and file name for zip file.
if ($err == '') {
	// Build paths to folders. "F" = for file system, "S" = for web site.
	$zipspathF = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/zips";
	$zipspathS = "../clients/" . $cam_code . "/" . $ord_ca . "/zips";

	// Build the file names.
	if (strpos($ord_number, "-") === false) {
		// It is new style order number
		$zip_file = $ord_number . "_" 
			. str_pad($ord_report_version, 2, "0", STR_PAD_LEFT) . ".zip";
	} else {
		// It is the old format.
		$zip_file = strtoupper($ord_report_type);
		if ($zip_file == "ESCROW") $zip_file = "ESCROWRPT";
		if ($ord_update_for > '') $zip_file = "UPDATE";
		$zip_file .= "_" . $ord_number . "." . $ord_report_version . ".zip";
	}
	
	$zipspathF .= "/" . $zip_file;
	$zipspathS .= "/" . $zip_file;
	if (!is_file($zipspathF)) {
		$err = "No zip file could be found for this order.  Try re-approving the order.  If that<br>"
			.  "fails to fix this issue, contact Tech Support with the missing file's path:<br>  "
			.  $zipspathF;
	}
}

if ($err == '') {
	$shipamt  	= NullPost('shipamt', $ord_fee_shipping);
	
	// Format product name for display.
	$report_name = BuildProductName($prod_display_name, $adden_name, $lender_name, $uploads_bank, $ord_update_for);
	
	// Format home address for display.
	$addr = trim($ord_home_house . " " . $ord_home_street);
	if ($ord_home_unit > '') $addr .= " #" . $ord_home_unit;
	if ($ord_home_city > '') $csz = $ord_home_city;
	else $csz = '';
	if ($csz > '') $csz .= ", ";
	$csz .= $ord_home_state;
	$csz = trim($csz . "  " . $ord_home_zip);
	
	// test for already paid or payment at closing.
	if ($ord_fee_balance_due > 0 && $ord_payment_method != "At Closing") {
		if ($ord_payment_method == "Cash" 
		|| $ord_payment_method == "Check" 
		|| $ord_payment_method == "Money Order") {
			$msg .= "Payment must be entered before you can proceed with this order.\\n"
				 . "Once that has been done, return here.\\n";
			
		} elseif (!$ord_cc_hold > '' && !$ord_cc_charge > '') {
			if ($ord_payment_method == "Credit Card") 	$msg .= "The credit card";
			elseif ($ord_payment_method == "PayPal")	$msg .= "The PayPal";
			else 										$msg .= "The ACH";
			$msg .= " payment for this order has not been approved.\\n"
				 .  "This must be done before you can proceed with this order.\\n";
		}
	}
}

if ($msg > '') $action = 'cancel';

if ($err == '' && $action == 'status' && $newstatus > '') {
	$sql = 'UPDATE orders SET ord_status = "' . $newstatus . '", ord_status_next = "" '
		.	'WHERE ord_id = ' . $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Hardcopy Orders: Could not update order status to " . $newstatus 
			. ".  Contact Tech Support.<br>";
	} else {
		$action = 'cancel';
		$msg .= 'Status updated to ' . $newstatus . ".\\n";
		$HistID = HistoryAdd($ord, $newstatus, "Hardcopy processing.", $un);
		if ($HistID == -1) {
			trigger_error("Hardcopy Orders: Addition of history record for '" . $newstatus
				. "' failed for order " . $ord . ".");
				
			$msg = 'Status was updated to ' . $newstatus 
				 . " but we were unable to add the History record or send the email.\\n"
				 . "Please advise Tech Support.\\n";
		} else {
			if ($ord_ship_method == "Office Pickup" && $newstatus == "Ready") {
				// send "ready to pick up" email
				$emailsuccess = SendEmail("Rdy", $HistID);
				if ($emailsuccess != "Success!") {
					trigger_error("Hardcopy Orders: Send of 'Ready to Pick Up' email failed for "
						. "order ID" . $ord . ". SendEmail returned '" . $success . "'.");
				} else {
					$msg .= "\\nCustomer was notified by email that order is ready to pick up.\\n";
				}
			}
		} // end of history update
	} // of status update
} // end of action = status

if ($action == 'deliver' && $err == '' && $msg == '')	{	
// Validate input.
	if (!GoodDate($shipdate))					
		$msg .= " - The shipping/pickup date is required.\\n";
	if ($ord_ship_method != "Priority Mail" && !$tracknum > '') {
		if ($ord_ship_method == "Office Pickup") {	
			$msg .= " - You must enter the name of the person receiving the order.\\n";
		} else {
			$msg .= " - You must enter the tracking number.";
		}
	}
	if ($noshipfee == "N" && $shipamt <= 0)		$msg .= " - The shipping charge is required.\\n";
	if ($msg > '') {
		$msg = "Please correct the following input errors:\\n\\n" . $msg;
		$action = '';
	}	
}

if ($action == 'deliver' && $err == '' && $msg == '')	{	
	// See if shipping charges have changed.
	// For non-electronic payment, shipping charges won't be recalculated.  This avoids having to credit
	// or charge minor differences.  If electronic payment, they are recalculated and charged/credited
	// accordingly. Payment at closing orders ARE adjusted.

	if ((OnlinePayment($ord_payment_method) || $ord_payment_method == "At Closing")
	 && $shipamt != $ord_fee_shipping) {
		$ord_fee_total = $ord_fee_total - $ord_fee_shipping + $shipamt;
		$ord_fee_balance_due = $ord_fee_balance_due - $ord_fee_shipping + $shipamt;
		$ord_fee_shipping = $shipamt;
		$sql = 	"UPDATE orders SET "
			.	'ord_fee_shipping = ' 	. $ord_fee_shipping . ', '
			.	'ord_fee_total = '		. $ord_fee_total . ', '
			.	'ord_fee_balance_due = '. $ord_fee_balance_due
			.	' WHERE ord_id = ' . $ord;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Unable to update shipping charges.  Contact Tech Support.<br>"
				.  "Error: " . mysqli_error($conn) . '<br>SQL was: ' . $sql;
			$action = '';	 
		}
	}
}

if ($action == 'deliver' && $err == '' && $msg == '')	{
	
	$transtime = date('Y-m-d H:i:s', strtotime($shipdate));
	
	// If payment/credit is due, process it.
	if ($ord_fee_balance_due != 0 && OnlinePayment($ord_payment_method)) {
		// Electronic payment with non-zero amount due.	
		// Don't update the order until payment has been verified.
		// Note: function abs() may return wrong caste of number.  Don't use!
		$amtDue = $ord_fee_balance_due;
		if ($amtDue < 0) $amtDue = $amtDue * -1;
		
		// NOTE! IF THERE IS A HOLD, USE IT AS REFERENCE FOR BOTH DELAYED CAPTURE AND ADDL CGS/CREDITS.
		if($ord_cc_hold > '')	$ref = $ord_cc_hold;
		else 					$ref = $ord_cc_charge;
		
		// Prepare the transaction data.  Info may change from hold to charge.  Reload.
		
		$vals = array(
			'origid'			=> $ref,
			'amt' 				=> str_replace(',', '', number_format($amtDue, 2)),
			'comment1'			=> $ord_report_type . ": " . $addr,			// Disclosure: 121 N Main St
			'currencyCode' 		=> 'USD',				// currencyCode: ALWAYS MAKE 'USD'
			'invNum'			=> $ord_number, 		// order number (versus ID)
			'custCode'			=> $ord_rqstr_id,		// MUST BE UNIQUE IF USED.  
			'authid'			=> $ord_cc_auth_code,
			'ord_id'			=> $ord_id
		);
		
		if ($ord_cc_charge > '') {						// process as new sale/credit by reference
			// with Payeezy, you can't do sale after capture.  
			// use the original approval tag & auth with a "D" type
			if ($ord_fee_balance_due > 0) {
				$vals['trxtype'] 	= "D";
				$vals['comment2']	= "Charges added after original payment.";
			} else {
				$vals['trxtype'] 	= "C";
				$vals['comment2']	= "Credit for overpayment.";
			}
			
		} else {						// process as Delayed Capture.
			$vals['trxtype'] 	= "D";
			$vals['comment2']	= 'Hardcopy order.';
		}
		
		$vals['tender']	= "C";
				
/*
	THESE ARE NOT CURRENTLY BEING USED BY PAYEEZY.				
		// These are optional, depending upon data. They need to be re-sent in case 
		// they have changed between hold and charge.
		if 	   ($ord_payor_email > '') 	$cc_email = $ord_payor_email;
		elseif ($ord_ship_email > '')	$cc_email = $ord_ship_email;
		elseif ($ord_rqstr_email > '')	$cc_email = $ord_rqstr_email;
		else 							$cc_email = '';
		$vals['Email']	= $cc_email;
		
		$tax = $ord_fee_tax_state + $ord_fee_tax_county + $ord_fee_tax_local + $ord_fee_tax_fed;
		$vals['taxAmt']	= number_format($tax, 2);
		
		// NOTE: We only ship to US addresses.
		// There is no SHIPTOMIDDLENAME or SHIPTOCOUNTRY named pair.
		$ary = explode("|", SplitName($ord_ship_name));
		$ship1st = trim($ary[0] . ' ' . $ary[1]);
		$shipLast = $ary[2];

		$vals['freightAmt']			= number_format($ord_fee_shipping + $ord_fee_handling, 2);		
		$vals['shiptoFirstName']	= $ship1st;
		$vals['shiptoLastName']		= $shipLast;
		$vals['shiptoStreet']		= $ord_ship_addr;
		$vals['shiptoCity']			= $ord_ship_city;
		$vals['shiptoState']		= $ord_ship_state;
		$vals['shiptoZip']			= $ord_ship_zip;
*/		
		$results = ProcessCardTransaction($vals, $cam_cc_mode, "Hardcopy Orders");
		
		if (!is_array($results)) { 
			trigger_error("Card result not an array: " . $results);
			die("There was a card processing error. We cannot continue.<br>"
				. "If this happens again, please contact Tech Support.<br><br>"
				. '<a href="adiMain.php">Main Menu</a>');
		}
		
		extract($results);
		
		if ($Transaction_Approved != "true") {
			// The transaction failed.
			$txt = 'Error ' . $EXact_Resp_Code . ": " . $EXact_Message;
			
			if ($ord_fee_balance_due > 0) {				
				// Don't deliver.
				$action = 'cancel';
				$msg = "The charge to the credit card did not go through.  The reason given was:\\n'"
					. "     " . $txt . "'\\n\\n"
					 . "YOU SHOULD NOT SHIP THIS ORDER UNTIL PAYMENT IS SUCCESSFUL.\\n\\n";
				
			} else {
				// Deliver but notify.
				$success = "We could not issue the credit due for this order. "
					 . "The reason given was: \\n" 
					 . "     " . $txt . "'\\n\\n" 
					 . "THE REFUND MUST BE MADE MANUALLY. Please contact Tech Support.\\n\\n";
			}
			
		} else {
			// The transaction was successful. 
			if ($ord_fee_balance_due > 0) {
				$success .= "The account was charged for the balance due.\\n";
			} else {
				$success .= "The overpayment on the order was refunded.\\n";
			}
			// Update the order record.  Do NOT change the original PNREF number or other card fields 
			//	from the original values.  Note that, because this is a reference transaction,
			//  the last 4 of the card number are not available to use.
			
			$sql = "UPDATE orders SET ";
			if ($ord_fee_balance_due < 0) {
				$sql .= 'ord_cc_refund = "' . $Transaction_Tag . '", ';
				$sql .= "ord_fee_refunds = " 	. ($ord_fee_refunds + $amtDue) . ", ";
				
			} else {
				$sql .= 'ord_cc_charge = "'	. $Transaction_Tag . '", ';
				$sql .= 'ord_fee_paid = ' . ($ord_fee_paid - $amtDue) . ', ';
			}
			
			if (isset($Authorization_Code) && $Authorization_Code > '') {
				$sql .= 'ord_cc_auth_code = "' . $Authorization_Code . '", ';
			}
			
			$sql .= 'ord_payment_received = "Y", '
				.	"ord_payment_time = '" . $transtime . "', "
				. 	'ord_fee_balance_due = 0 '
				.	"WHERE ord_id = " . $ord_id;
			
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				if ($ord_fee_balance_due > 0) $txt = "payment";
				else $txt = "credit";
				$err = "The " . $txt . " transaction was successful but we could not update the order "
					.	"to reflect it.<br><br>"
					.	"YOU SHOULD NOT SHIP THIS ORDER UNTIL THIS IS RESOLVED.<br><br>"
					.   "Please contact Tech Support immediately with "
					.	"the following information:<br>Error: " . mysqli_error($conn)
					.	'<br>SQL was: ' . $sql;
				$action = '';
			} else {
				$ord_fee_balance_due = 0;
				$ord_payment_time = $transtime;
			} // end of good balance update query.
		} // end of succssful transaction.
	} // end of electronic payment with non-zero balance.
}

if ($action == 'deliver' && $err == '')	{

//echo 'Updating orders...<br>';

	// Add the shipped info.
	$sql = 	"UPDATE orders SET "
		.	"ord_delivered_time = '" . $transtime . "', "
		.	'ord_ship_tracking = "' . $tracknum . '", '
		.	'ord_status = "Delivered", '
		.	'ord_status_next = ""';
		
	if (!GoodDate($ord_posted_time)) {
		if ($cam_bill_as_delivered == "Y" || $ord_payment_method == "(No Charge)") {
			$sql .=	", ord_posted_time = '" . $transtime . "'";
		} elseif (GoodDate($ord_payment_time)) {
			$sql .=	", ord_posted_time = '" . $transtime . "'";
		}
	}		
	$sql .=	' WHERE ord_id = ' . $ord;
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to flag order as delivered.  Contact Tech Support.<br>"
			.  "Error: " . mysqli_error($conn) . '<br>SQL was: ' . $sql;
		$action = '';	 

	} else {
		$success = "The order has been flagged as Delivered.\\n";

//		ADD DELIVERIES RECORD
//echo 'Adding deliveries record...<br>';
		
		$delto = '';
		$delcc = '';
		if ($ord_ship_email > '') {
			$delto = $ord_ship_email;
			if ($ord_ship_email != $ord_rqstr_email) {
				$delcc = $ord_rqstr_email;
			}
			if ($ord_payor_email != $ord_ship_email) {
				if ($delcc > '') $delcc .= ";";
				$delcc .= $ord_payor_email;
			}
		
		} else {
			$delto = $ord_rqstr_email;
			$delcc = $ord_payor_email;
		}
		
		if ($ord_ship_method == "Office Pickup") $delhow = "P";
		else $delhow = "S";
		
		$sql = "INSERT INTO deliveries "
			 . " ( del_ord, del_ver, del_how, del_time, del_by, del_to, del_cc ) "
			 . "VALUES ( "
			 . $ord_id . ', ' 
			 . $ord_report_version . ', ' 
			 . '"' . $delhow . '", ' 
			 . "'" . $transtime . "', "
			 . '"' . $un . '", '
			 . '"' . $delto . '", '
			 . '"' . $delcc . '" )';
		$qry = mysqli_query($conn, $sql);
		
		if (!$qry) {
			$err = "Unable to add deliveries record.  This is required before the shipped/picked-up "
				 . "email can be sent.<br>"
				 . "Please contact Tech Support with the following information:<br>"
				 . "Error was: " . mysqli_error($conn) . '<br>'
				 . "SQL was: " . $sql;
			
		} else {

			$delID = mysqli_insert_id($conn);
			
			// build the history record action and note.
			// HISTORY RECORD WILL BE ADDED BY SendEmail!
			if ($ord_ship_method == "Office Pickup") {
				$histNote = "Picked Up";
				if ($tracknum > '') $histNote .= "|By " . $tracknum;
			} else{
				$histNote = "Shipped|" . $ord_ship_carrier . " " . $ord_ship_method;
				if ($tracknum > '') $histNote .= ": " . $tracknum;
			}

			$emailsuccess = SendEmail("Del", $delID, $histNote); 
			if ($emailsuccess == "Success!") {
				if ($delhow == "S") {
					$msg .= "\\nThe customer was emailed a notice that the order has been shipped.";
				} else {
					$msg .= "\\nA confirmation of pickup was emailed to the customer.";
				}
			} else {
				$msg .= "\\nThe delivery was posted to the system correctly, but we were unable to send "
					. "the email notifying the customer that the order had been shipped/picked up.\\n\\n"
					. "The email routine returned '" . $emailsuccess . "'.";
				trigger_error("Hardcopy Orders: Delivery/Picked Up email failed for order ID "
					. $ord_id . ". Email routine returned '" . $emailsuccess . "'.");
			}
		}

//echo 'Updating stats...<br>';

		// update the order statistics.
		$sql =	"UPDATE orders_stats "
			.	"SET stats_delivered_time = "
			.	"IF(stats_delivered_time IS NULL,"
			.	" (TIMESTAMPDIFF(SECOND, stats_entered_time, SYSDATE()) / 3600 / 24)," 
			.	" stats_delivered_time), "
			.	"stats_delivered_num = stats_delivered_num + 1 "
			.	"WHERE stats_ord = " . $ord;

		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			// error is silent to user
			trigger_error("Hardcopy Orders: Could not update statistics after delivery. "
				. "Error was: " . mysqli_error($conn) . " SQL was: " . $sql);
		} // end of bad statistics update
	} // end of good query to add shipping info
} // end of deliver/no errors test.

if ($success > '') $action = 'cancel';

if ($action == "cancel") {
	$action = "goto";
	$lnk = PagePop();
}

if ($action == "main") {
	$action = "goto";
	$lnk = "adiMain.php";
}

mysqli_close($conn);

$snusercam = $_SESSION['sn_user_cam'];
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



<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Cache-control" content="no-cache">

<title>Hardcopy Orders</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var msg = "<?php echo $msg;?>";
var success = "<?php echo $success;?>";

if (msg > '') alert(msg);
if (success > '') alert(success);

//alert("OK?");

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function ChangedAmt(ctlName)
{
	val = document.getElementById(ctlName).value;
	amt = NumFormat(NumFloat(val));
	document.getElementById(ctlName).value = amt;
}

function ChangedCk()
{
	if (document.getElementById('noshipfee').checked === true) {
		document.getElementById('shipamt').value = "0.00";
		document.getElementById('shipamt').disabled = true;
	} else {
		document.getElementById('shipamt').disabled = false;
	}
}

function DownloadIt()
{
	var zip = "<?php echo $zipspathS;?>";
	var zipwin = window.open(zip, "dnld");
	StatusChange("Downloaded");
}

function StatusChange(stus)
{
	if (stus == undefined) {
		alert("New status missing from input. Contact Tech Support.");
		return;
	}
//	var ship = "<?php echo $ord_ship_method;?>";
//	if (stus == "Ready" && ship == "Office Pickup") stus = "Pickup";
	document.getElementById('newstatus').value = stus;
	SubmitIt('status');
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiHardcopyOrders);
	document.adiHardcopyOrders.submit();
}

-->

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style>
table.reg {
	padding-left:2px;
	border-style:none; 
	border-spacing:0px; 
	padding:0px
}
td.indented {
	width:150px; padding-left:10px; padding-bottom:10px; vertical-align:top
}

</style>
</head>

<body>
<div class="container">

<form name="adiHardcopyOrders" action="adiHardcopyOrders.php" method="post">


<?php
	PageHeader('Hardcopy Processing');

	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));		
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
		die($err);
	} 
?>


<input type="hidden" name="action" 		id="action" 	value="<?php echo $action;?>" />
<input type="hidden" name="ord" 		id="ord"  		value="<?php echo $ord;?>" />
<input type="hidden" name="newstatus"	id="newstatus"	value="" />


<table class="reg" style="width:99%; margin-top:5px">
    <tr>
    	<td style="width:160px">Order Number:</td>
        <td><b><?php echo $ord_number;?></b></td>
        <td style="width: 100px"><a href="javascript: SubmitIt('cancel')">Back</a>&nbsp;</td>
    </tr>    
    <tr>
        <td>Report Type:</td>
        <td><b><?php echo $report_name;?></b></td>
        <td><a href="adiMain.php">Main Menu</a>&nbsp;</td>
    </tr>

<?php if ($snusercam < 1) { ?>    
    <tr>
    	<td style="padding-top:5px">Management:</td>
        <td colspan="2" style="padding-top:5px"><b><?php echo $camname;?></b></td>
    </tr>
<?php } ?>

    <tr>
    	<td style="padding-bottom:5px">Association:</td>
        <td colspan="2" style="padding-bottom:5px"><b><?php echo $assnname;?></b></td>
    </tr>
<?php
	if ($ord_home_acct > '') {	?>
        <tr>
            <td>Account Number:</td>
            <td colspan="2"><b><?php echo $ord_home_acct;?></b></td>
        </tr>
<?php
	}	?>
<?php
	if ($ord_home_owner > '') {	?>
        <tr>
            <td>Current Owner(s):</td>
            <td colspan="2"><b><?php echo $ord_home_owner;?></b></td>
        </tr>
<?php
	}	?>
    <tr>
    	<td>Home Address:</td>
        <td colspan="2"><b><?php 
			echo $addr;
			if ($csz > '') echo ", " . $csz;?></b>
        </td>
    </tr>
    
    <tr>
        <td style="padding-top:5px">Current Status:</td>
        <td colspan="2" style="padding-top:5px"><b><?php echo $ord_status;?></b></td>
    </tr><?php
	if ($ord_notes > '') { ?>
        <tr>
            <td style="vertical-align:top; padding-top:5px">Order Notes:</td>
            <td colspan="2" style="vertical-align:top; padding-top:5px"><?php echo $ord_notes;?></td> 
        </tr><?php
	} ?>
</table>


<table id="actionsTbl" class="reg" style="margin-top:20px">
    <tr><td class="grouphead" colspan="3" style="font-size:larger; padding-bottom:5px">Available Actions</td></tr>
    <tr>
        <td class="indented">
				<a href="javascript: DownloadIt()">Download</a>
        </td>
        <td style="padding-bottom:10px; padding-top:2px; vertical-align:top"><?php
			if ($downloaded) { 
				echo 'This order has already been downloaded';
				if ($downloadedBy > '') echo ' by ' . $downloadedBy;
				echo '.<br>';
        	} ?>
        	Click the link to save the most recent .zip file to your computer.
        </td>
    </tr>
    
<?php
	if ($downloaded) { ?>
        <tr>
	        <td class="indented">
                <a href="javascript: StatusChange('Printed')">Mark as Printed</a>
            </td>
        	<td style="padding-bottom:10px; vertical-align:top"><?php
				if ($printed) {
                	echo 'This order has already been printed';
					if ($printedBy > '') echo ' by ' . $printedBy;
					echo '.<br>';
	        	} ?>                
	        	Click the link to mark the order as printed.
            </td>
        </tr><?php
	}
	
	if ($printed) { ?>
        <tr>
	        <td class="indented"><?php
	        	if ($ord_ship_method == "Office Pickup") {
                	?><a href="javascript: StatusChange('Pickup')">Mark as Ready</a><?php
                } else {
                	?><a href="javascript: StatusChange('Ready')">Mark as Ready</a><?php
                } ?>
            </td>
        	<td><?php
				if ($packaged) {
                	echo 'This order has already been prepared for delivery';
					if ($packagedBy > '') echo ' by ' . $packagedBy;
					echo '.<br>'; 
        		} ?>
				Click the link to mark the order as ready to ship/pick up.
            </td>
        </tr><?php
	} ?>
    
</table>

<table id="deliveryTbl" class="reg" style="margin-top:20px">
    <tr>
    	<tr><td class="grouphead" colspan="2" style="font-size:larger; padding-bottom:5px">Delivery Information</td>
    </tr>
    <tr id="shipdRow">
        <td colspan="2" style="padding-left:10px; padding-bottom:10px"><b>
        	To show this order as&nbsp;<?php
				if ($ord_ship_method == "Office Pickup") echo "Picked Up";
				else echo "Shipped";?>, complete the fields below and click&nbsp; 
        		<a href="javascript: SubmitIt('deliver')">here</a>.</b> 
        </td>
    </tr>
    <tr id="alreadyShipped">
    	<td colspan="2" style="padding-left:10px; padding-bottom:10px"><b>
        	This order has already been<?php 
				if ($ord_ship_method == "Office Pickup") echo " picked up.";
				else {
					echo " shipped";
					if ($shippedBy > '') echo ' by ' . $shippedBy;
					echo ".";
				} ?></b></span>
        </td>
    </tr>
    <tr id="dateRow">
		<td class="indented"><?php 
			if ($ord_ship_method == "Office Pickeup") echo "Pickup Date:";
			else echo "Ship Date:"; ?>
        </td>
    	<td style="width:400px; vertical-align:top"><?php
			if (GoodDate($ord_delivered_time) || GoodDate($shipdate)) { ?>
        		<input type="text" name="shipdate" id="shipdate" size="20" value="<?php 
				if (GoodDate($ord_delivered_time)) echo date('Y-m-d H:i:s', strtotime($ord_delivered_time));
				else echo date('Y-m-d H:i:s', strtotime($shipdate));?>" /><?php
			} else { 
				if ($ord_ship_method == "Office Pickup") echo "(Not yet picked up.)";
				else echo '(Not yet shipped.)'; ?>
				<input type="hidden" name="shipdate" id="shipdate" value="" /><?php
			} ?>
        </td>
    </tr>

    <tr>
        <td class="indented">Delivery Via:</td>
        <td colspan="2" style="vertical-align:top"><?php 
			if ($ord_ship_method == "Office Pickup") {
				echo "Office Pickup";
			} else {
				if ($ord_ship_method == "Priority Mail" || $ord_ship_method == "Express Mail") {
					echo "USPS " . $ord_ship_method;
				} else {
					echo $cam_ship_carrier . ' ' . $ord_ship_method;
				}
			} ?>
        </td>
    </tr>
    
    <tr id="trackRow">
        <td class="indented" style="vertical-align:top"><?php
			if ($ord_ship_method == "Office Pickup") { ?>
				Received By:<?php
			} else { ?>
				Tracking Number:<?php
			} ?>
		</td>
		<td style="vertical-align:top">
        	<input type="text" name="tracknum" id="tracknum" size="32" value="<?php echo $tracknum;?>" />
        	<?php if ($ord_ship_method == "Priority Mail") { ?>
        		<span style="font-size:80%"><br>(If Certified Mail, use that number.)</span><?php
        	} ?>
        </td>
    </tr>

    <tr id="cgsRow">
    	<td class="indented" style="padding-top:10px; vertical-align:middle">Shipping Charges:&nbsp;</td>
        <td style="padding-top:10px; vertical-align:middle; padding-bottom:10px">
        	<input type="text" name="shipamt" id="shipamt" size="4" style="text-align:right"
        		onchange="ChangedAmt('shipamt')" 
            	value="<?php echo number_format($shipamt, 2);?>" /><span style="padding-left:25px">
        	<input type="checkbox" name="noshipfee" id="noshipfee" onclick="ChangedCk()"<?php
				if ($noshipfee == "Y") echo ' checked';?> />No shipping fee.</span>
        </td>	
    </tr>

    <tr id="shiptbl">
        <td class="indented"><br><?php
            if ($ord_ship_method == "Office Pickup") {
                echo 'Pickup By:';
            } else {
                echo 'Ship To:';
			} ?>
        </td>
        
        <td style="border-style:solid; border-width:thin"><?php
			if ($ord_ship_method != "Office Pickup") echo '<br>'; 
        	if ($ord_ship_name > '') echo '&nbsp;' . $ord_ship_name . '&nbsp;<br>';
            if ($ord_ship_company > '') echo '&nbsp;' . $ord_ship_company . '&nbsp;<br>';
			if ($ord_ship_method != "Office Pickup") {
				if ($ord_ship_extra > '') echo '&nbsp;' . $ord_ship_extra . '&nbsp;<br>';
                echo '&nbsp;' . $ord_ship_addr . '&nbsp;<br>';
                echo '&nbsp;' . $ord_ship_city . ', ' . $ord_ship_state . ' ' . $ord_ship_zip . '&nbsp;<br>';
			}
			echo '<br>';
			if ($ord_ship_phone > '') echo '&nbsp;' . $ord_ship_phone . '&nbsp;<br>';
			if ($ord_ship_email > '') { ?>&nbsp;
            	<a href="mailto:<?php echo $ord_ship_email;?>"><?php echo $ord_ship_email;?></a>&nbsp;<br><?php
			} 
			echo '<br>'; ?>
        </td>
    </tr>
</table>


<br>    
<p align="center">
	<input type="button" name="cmdCancel" id="cmdCancel" value="Back" onclick="SubmitIt('cancel')" />
</p>
</form>

<script type="text/javascript">
<!--hide
	var stus = "<?php echo $ord_status;?>";
	var via = "<?php echo $ord_ship_method;?>";
	
	document.getElementById('shipdRow').style.display = "none";
	document.getElementById('alreadyShipped').style.display = "none";
	document.getElementById('dateRow').style.display = "none";
	document.getElementById('cgsRow').style.display = "none";
	document.getElementById('trackRow').style.display = "none";
	
	if (stus == "Ready" || stus == "Pickup") {
		document.getElementById('shipdRow').style.display = "table-row";
		document.getElementById('dateRow').style.display = "table-row";
		document.getElementById('trackRow').style.display = "table-row";
		document.getElementById('cgsRow').style.display = "table-row";
	
	} else if (stus == "Delivered") {
		document.getElementById('alreadyShipped').style.display = "table-row";
		document.getElementById('dateRow').style.display = "table-row";
		document.getElementById('trackRow').style.display = "table-row";
		document.getElementById('cgsRow').style.display = "table-row";
		document.getElementById('noshipfee').disabled = true;
		document.getElementById('shipamt').disabled = true;
		document.getElementById('tracknum').disabled = true;
		document.getElementById('shipdate').disabled = true;
	}

	if ("<?php echo $ord_ship_method;?>" == "Office Pickup") {
		document.getElementById('noshipfee').checked = true;
		document.getElementById('shipamt').value = "0.00";
		document.getElementById('cgsRow').style.display = "none";
	}
	
	document.getElementById("action").value = '';
	
</script>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
