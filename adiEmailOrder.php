<?php
include_once("adiInclude.php");
include_once("adiIncludePayments.php");
include_once("adiIncludeEmails.php");
SessionSet(false, "adiEmailOrder");

/* 
	This page allows the user to deliver the "download" email or an "attachments" email.
	If electronic payment and the remaining balance is not 0, the payment/credit is 
	processed.
	
	del_attch values
			"N" No attachment. Send email with download link.
			"Z" Send email with .zip file as attachment.
			"A" Send email with individual files as separate attachments.
			"Y" Send email with ONLY report attached.  (This option is only allowed if 
				there has been a previous delivery.)

*/	  

// Test for active session:
if (!isset($_SESSION['sn_active']))			die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))		die("Deliver Order: Restricted access.");
if (!isset($_SESSION['sn_order']))			die("Deliver Order: Order ID missing from session.");

function AddEmail($add='', $now='') 
{
	if (!$add > '') return $now;
	if (substr($add, 0, 1) == ";") $add = substr($add, 1);
	if (!$add > '') return $now;
	if (substr($add, strlen($add) - 1) == ";") $add = substr($add, 0, strlen($add) - 1);
	if (!$add > '') return $now;
	
	if ($now > '') $now .= ";";
	$now .= $add;
	return $now;
}
	
// Get session vars.
$ut 	= $_SESSION['sn_user_type'];
$un		= $_SESSION['sn_user_name'];
$err 	= "";

if (!isset($_SESSION['sn_order']) || !is_numeric($_SESSION['sn_order'])) die ("Invalid order ID.");
else $ord = $_SESSION['sn_order'];
if ($ord < 1) $err = "Zero is not a valid order ID.";

// Navigation does not come back to this page.
// PagePut("adiEmailOrder.php");

$already_delivered = "N";
$delivery_count = 0;
$firstdel	= '';
$lastdel	= '';
$msg		= "";	// causes cancel
$success	= "";
$warn		= "";	// does not cause cancel
$lnk 		= "";
$delTime 	= date('Y-m-d H:i:s', time());
$action 	= '';
$infothere	= false;
$aryFiles	= array();
$override	= "N";
$pri_email 	= "";
$cc_emails 	= "";
$zip_size	= 0;
$zip_list	= '';
$zip_count 	= 0;
$transID 	= "";
$last4		= "";
$cgeAmt		= "";

$ord_cc_charge = '';
$ord_report_type = '';
$ord_buyer_email = '';
$ord_payor_email = '';
$ord_rqstr_email = '';
$ord_addl_emails = '';
$home_state = '';

$conn = ConnectDB();

if ($err == '') {
	// Get the data.
	$sql = "SELECT orders.*, addendums.adden_name, lender_forms.lender_name, lender_uploads.uploads_bank, "
		 . "inspections.insp_done_date, inspections.insp_report, misc_forms.misc_name, "
		 . "cam.cam_code, cam.cam_name, cam.cam_bill_as_delivered, ca1.ca_name, cam_cc_mode, "
		 . "products.prod_display_name, products.prod_download_base, products.prod_download_days, "
		 . "products.prod_update_offer, home_state "
		 . "FROM orders "
		 . "LEFT JOIN addendums ON ord_adden_id = addendums.adden_id "
		 . "LEFT JOIN lender_forms ON ord_lender_id = lender_forms.lender_id "
		 . "LEFT JOIN lender_uploads ON ord_id = lender_uploads.uploads_ord "
		 . "LEFT JOIN inspections ON ord_inspect_id = inspections.insp_id "
		 . "LEFT JOIN misc_forms ON ord_misc_id = misc_forms.misc_id "
		 . "INNER JOIN cam ON orders.ord_cam = cam.cam_id "
		 . "INNER JOIN ca1 ON orders.ord_ca = ca1.ca_id "
		 . "INNER JOIN products ON orders.ord_prod_id = products.prod_id "
		 . "INNER JOIN homes ON orders.ord_home = homes.home_id "
		 . "WHERE ord_id = " . $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to retrieve order data.  If the problem persists, contact Tech Support."
			 . '<br>Error was: ' . mysqli_error($conn) . '<br>'
			 . 'SQL was: ' . $sql;
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No order info returned for Order ID " . $ord . ".";
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		
		$sql = "SELECT COUNT(*) AS delivery_count FROM deliveries "
			.	"WHERE del_ord = " . $ord_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$already_delivered = "N";
		} else {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
			if ($delivery_count == 0) $already_delivered = "N";
			else $already_delivered = "Y";
			mysqli_free_result($qry);
			
	 		if ($delivery_count > 1 && $ord_report_type == "Disclosure" && $ord_home_state == "NV") {
	 			$sql = "SELECT COUNT(*) FROM emails "
	 				.  'WHERE email_order =	' . $ord_id . ' AND email_type = "Byr"'
	 				.  ' AND email_success = "Y"';
	 			$qry = mysqli_query($conn, $sql);
	 			if (!$qry) {
	 				trigger_error("Count of Buyer emails failed:\n  Err:" . mysqli_error($conn)
	 					. "\n  SQL: " . $sql . "\n");
	 			} else {
	 				$row = mysqli_fetch_row($qry);
	 				$delivery_count = $delivery_count - $row[0];
	 				mysqli_free_result($qry);
	 			}
	 		}
		}
	}
} // end of no previous errors
	
// Prep info for display on page.
if ($err == '') {
	// Format product name for display.
	$report_name = 
		BuildProductName($prod_display_name, $adden_name, $lender_name, $uploads_bank, $ord_update_for);
	
	// Format home address for display.
	$addr = trim($ord_home_house . " " . $ord_home_street);
	if ($ord_home_unit > '') $addr .= " #" . $ord_home_unit;
	if ($ord_home_city > '') $csz = $ord_home_city;
	else $csz = '';
	if ($csz > '') $csz .= ", ";
	$csz .= $ord_home_state;
	$csz = trim($csz . "  " . $ord_home_zip);
	
	// misc
	$camname = HTMLPrep($cam_name);
	$assnname = HTMLPrep($ca_name);
	// Notes are display only on this page, in HTML.  Convert back to HTML.
	$ord_notes = SavePrep($ord_notes, false);
	$hardcopy = $ord_print;
	
	// Build email list containing all order emails.
	if ($ord_ship_email > '') {
		$pri_email = $ord_ship_email;
		$cc_emails = AddEmail($ord_rqstr_email, $cc_emails);
		$cc_emails = AddEmail($ord_payor_email, $cc_emails);
	} else {
		$pri_email = $ord_rqstr_email;
		$cc_emails = AddEmail($ord_ship_email, $cc_emails);
		$cc_emails = AddEmail($ord_payor_email, $cc_emails);
	}
	$cc_emails = AddEmail($ord_addl_emails, $cc_emails);
	
} // end of no error.

// Get values from form.
$action 	= NullPost('action', 'new');
if (!isset($_POST['action'])) $firstpass = 'Y'; 
else $firstpass = 'N';
$buyerCk	= CheckBoxPost('buyerCk');
$buyer_email= NullPost('buyer_email', 'A');
$delhow 	= NullPost('delhow', 'A');
$hardcopy	= NullPost('hardcopy', 'N');
$pri_email 	= NullPost('pri_email', $pri_email);
$cc_emails 	= NullPost('cc_emails', $cc_emails);
$override	= NullPost('override', 'N');
$warnshown	= NullPost('warnshown', 'N');
$spclMsg	= NullPost('spclMsg');

// Format paths and file names for report and zip files.
if ($err == '' && $msg == '') {
	$zipspathF = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/zips";
	$zipspathS = "../adi/clients/" . $cam_code . "/" . $ord_ca . "/zips";
	
	// Build file names.
	$report_file 		= $ord_number . "_" . str_pad($ord_report_version, 2, "0", STR_PAD_LEFT);
	$zip_file 			= $report_file . ".zip";
	$report_file .= ".pdf";
	
	// 04/24/2015 - Only the zip file is now needed.
	
	$zip = new ZipArchive();
	
	// Verify the zip file exists and get the names and file sizes.
	$path = $zipspathF . "/" . $zip_file;
	if (!is_file($path)) {
		$msg = "The zip file is missing. Try approving the order again.";
	} else {
		$zip_list = ZipContents($path);
		if ($zip_list === false) {
			$zip_list = array();
			$msg = "Unable to get document list: " . $err . "\\nTry approving the order again.";
			$err = '';
		} else {
			$zip_size = filesize($path);
			clearstatcache(true);
			if ($zip_size === false) $zip_size = 0;
			$zip_size = ($zip_size / 1024); // to kb
			if ($zip_size / 1024 > 10) {	// to Mb
				if ($delhow != "N" && $override == "N") $delhow = "N";
			}
			
			$zip_count = count($zip_list);
			if ($zip_count == 0) {
				$msg = "There are no documents in the zip file.  Try approving the order again.";
			} elseif ($delhow == "A" && $zip_count > 10 && $override == "N") {
				$delhow = "N";
			} // end of count > 0
			
		} // end of successful file list
	} // end of zip file is there			
} // end of no errors

// Validate the email addresses.
if ($err == '') {
	$pri_email = trim($pri_email);	
	$pri_email = str_replace(" ", ";", $pri_email);
	while (strpos($pri_email, ";;") !== false) { 
		$pri_email = str_replace(";;", ";", $pri_email); 
	}
	$pri_email = trim($pri_email);
	$pri_email = trim($pri_email,";");
	$pri_email = trim($pri_email);
		
	$cc_emails = trim($cc_emails);
	$cc_emails = str_replace(" ", ";", $cc_emails);
	while (strpos($cc_emails, ";;") !== false) {
		$cc_emails = str_replace(";;", ";", $cc_emails);
	}
	$cc_emails = trim($cc_emails);
	$cc_emails = trim($cc_emails,";");
	$cc_emails = trim($cc_emails);
		
	if (!strlen($pri_email) > 0) {
		$warn .= "You must provide a primary email address.\\n";
		$action = '';
		
	} else {		
		// remove any duplicate email addresses in each type.
		
		$aryPri = explode(";", $pri_email);
		$aryCC 	= explode(";", $cc_emails);
		
		$aryPri = array_unique($aryPri);
		$aryCC	= array_unique($aryCC);
		
		$pri_email = '';
		$cc_emails = '';
		
		// remove from cc any pri emails that are also in cc.
		foreach($aryPri as $eml) {
			if (array_search($eml, $aryCC) !== false) {
				$key = array_search($eml, $aryCC);
				unset($aryCC[$key]);
			}
		}
		
		// recreate each email string
		foreach($aryPri as $eml) {
			if ($eml > '') {
				if (!validEmail($eml, "adiEmailOrder - primary")) {
					if (isset($_POST['action']) && $action != "cancel") {
						$warn .= $eml . " is not a valid email address.\\n"
							. "Reason: " . $_SESSION['sn_error'] . "\\n";
						$_SESSION['sn_error'] = "";
					}
				} else {
					$pri_email .= ";" . $eml;
				}
			}
		}
		$pri_email = trim($pri_email, ";");
		
		foreach($aryCC as $eml) {
			if ($eml > '') {
				if (!validEmail($eml, "adiEmailOrder - CC")) {
					$warn .= $eml . " is not a valid email address.\\n"
						. "Reason: " . $_SESSION['sn_error'] . "\\n";
					$_SESSION['sn_error'] = "";
				} else {
					$cc_emails .= ";" . $eml;
				}				
			}
		}
		$cc_emails = trim($cc_emails, ";");
	}
} // end of no errors
			
// If hardcopy order has never been paid it may not be emailed.
if ($err == '') {
	if ($ord_print == "Y" && $ord_fee_balance_due > 0 && !$ord_payment_method == "At Closing") {
		$msg = "This is a hardcopy order with a balance due.  It cannot be emailed.";
	}
}

if ($err == '') {
// Get the first & last deliveries.
	$sql = "SELECT MIN(del_time) AS firstdel, MAX(del_time) AS lastdel";
	$sql .= " FROM deliveries WHERE del_ord = " . $ord_id;
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to retrieve first/last delivery dates.  Please try again later.  If the problem "
			 . "persists, contact Tech Support with the following information:<br>"
			 . mysqli_error($conn) . '<br>'
			 . "Order ID is " . $ord_number;
			 
	} elseif (mysqli_num_rows($qry) > 0) {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
	 	if ($prod_download_base == "F") {
	 		$deliveryTime = $firstdel;
	 	} else {
	 		$deliveryTime = $lastdel;
	 	}
	 
	} else {
		// no prior deliveries on file
		$deliveryTime = date('Y-m-d', time());
	}

// prod_download_base = F or L	
	if ($err == '' && GoodDate($deliveryTime)) {
		$tst = strtotime($deliveryTime . " + " . $prod_download_days . " days");
		if ($tst < time() && $warnshown == "N") {
			$warnshown = "Y";
			
			$warn = "ACCESS TIME HAS EXPIRED.\\n\\n"
				. "The access time for this order has expired. If you deliver it "
				. "again, you will be delivering 'old' data which could be used by "
				. "the customer. "
				. "It is advised that you require the customer to order ";
			if ($prod_update_offer == "Y" && $ord_update_for == '' && $ord_update_by == '') {
				$warn .= "an Update.\\n\\n";
			} else {
				$warn .= "a new Report.\\n\\n";
			}
				
			if ($prod_download_base == "L") {
				$warn .= "Re-delivering this order will extend the access time until "
					.	$prod_download_days . " days from now.";
					
			} else {
				if (!isset($_POST['action']) && $ut == "System Admin" || $ut == "Client Admin") {
					$warn .= "Because the access time has expired, sending a new 'download' email "
						.	"will not allow the customer to view or download the order.  If you "
						.	"still want to re-send this order, click OK, then select one of the "
						.	"two 'attachment' options at the bottom of the page.";
				} else {
					$warn = '';
					$msg = "The access time for this order has already expired.  Only an admin "
						.	"may re-send this delivery, so contact your supervisor if it must be sent again.";
				}
			}
		}
	}
}

// If order has not been billed, and is not hardcopy, bill it.  If billing fails, do not deliver.
if ($warn == '' && $msg == '' && $err == '' && $action == "continue" && $ord_print == "N") {
	// See if payment has been made.
	// Note: function abs() may return wrong caste of number.  Don't use!
	$amtDue = $ord_fee_balance_due;
	if ($amtDue < 0) $amtDue = $amtDue * -1;
	
	if ($ord_fee_balance_due == 0 || $ord_payment_method == "At Closing") {
		// No payment/credit is required before delivery.  Go on.
		
	} elseif (!OnlinePayment($ord_payment_method) && $ord_fee_balance_due > 0) {
		// Hasn't been paid
		$msg = "Payment must be entered before you can deliver the order.\\n"
			 . "Once that has been done, return here to deliver it.";
	
	} elseif (!OnlinePayment($ord_payment_method)) {
		// Not electronic payment and either nothing due or refund due.  Go on.
			
	} elseif (OnlinePayment($ord_payment_method) && !$ord_cc_hold > '') {
		// No hold to use for processing.
		$msg = "No payment has been approved.  Advise the customer to go online and make \\n"
			 . "the payment or enter a payment from another source.";
				
	} else {	// It is electronic payment with a credit or balance due.
		
		// Test for payment already made and order already billed.  If that is the case, a transaction 
		// must be posted for the additional amount.  Note that credits are done when delivered order
		// is changed, not when re-delivered.
		
		if (GoodDate($ord_payment_time) && $ord_cc_charge > '' && $ord_fee_balance_due > 0) {
			$previousCharge = true;
		} else {
			$previousCharge = false;
		}
		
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

		$results = ProcessCardTransaction($vals, $cam_cc_mode, "Email Order");
		if (!is_array($results)) { 
			trigger_error("Card result not an array: " . $results);
			die("There was a card processing error. We cannot continue.<br>"
				. "If this happens again, please contact Tech Support.<br><br>"
				. '<a href="adiMain.php">Main Menu</a>');
		}
		
		// NOTE: Once a "hold" is "captured", it will not capture again.  The payment must be immediately
		//		reflected in the order, so update the orders record now, before there is any chance
		//		of some other operation failing.

//die(print_r($vals, true) . '<br><br>' . print_r($results, true));
// echo print_r($results, true);
		
		extract($results);
		
		if ($Transaction_Approved == "true") {
			// The transaction was successful. 
			if ($ord_fee_balance_due > 0) {
				$success = "The account was charged for the balance due.\\n";
			} else {
				$success = "The overpayment on the order was refunded.\\n";
			}
			
			$transID 	= $Transaction_Tag;
			$last4		= $ord_cc_last4;
			$cgeAmt		= "$" . number_format($amtDue, 2);
			
			// Update the order record.  Do NOT change the original PNREF number or 
			//  other card fields from the original values.  Note that, because this 
			//  is a reference transaction, the last 4 of the card number are not 
			//  available to use.
			
			$sql = "UPDATE orders SET ";
			if ($ord_fee_balance_due < 0) {
				$sql .= "ord_fee_refunds = " . ($ord_fee_refunds + $amtDue) . ", ";
				
				if (!$ord_cc_refund > '') {
					$sql .= 'ord_cc_refund = "' . $Transaction_Tag . '", ';
				} else {
					if ($ord_notes > '') $ord_notes .= "<br>";
					$ord_notes .= date('m-d-Y H:i:s', time()) 
						. " - Supplemental credit transaction ID was " . $Transaction_Tag . ".";
				}
				
			} else {
				$sql .= 'ord_fee_paid = ' . ($ord_fee_paid - $amtDue) . ', ';
				
				if (!$ord_cc_charge > '') {
					$sql .= 'ord_cc_charge = "'	. $Transaction_Tag . '", ';
				} else {
					if ($ord_notes > '') $ord_notes .= "<br>";
					$ord_notes .= date('m-d-Y H:i:s', time()) 
						. " - Supplemental charge transaction ID was " . $Transaction_Tag . ".";
				}
			}
			
			$sql .= 'ord_notes = "' . SavePrep($ord_notes, false) . '", ';
			
			if (!$ord_cc_auth_code > '' && $Authorization_Num > '') {
				$sql .= 'ord_cc_auth_code = "' . $Authorization_Num . '", ';
			}
			
			$sql .= 'ord_payment_received = "Y", '
				  . 'ord_fee_balance_due = 0';
			
			$updatePmtStat = !GoodDate($ord_payment_time);
			
			$sql .= ", ord_payment_time = '" . $delTime . "'";
			$ord_payment_time = $delTime;
						
			$sql .=	" WHERE ord_id = " . $ord_id;
			
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				if ($ord_fee_balance_due > 0) {
					$err = "The payment transaction was successful but we could not update "
						.	"the order to reflect it.  You will not be able to deliver the "
						.	"order until this is resolved.<br>"
						.	"Please contact Tech Support immediately with the order number.";
					trigger_error("Successful payment transaction but failed when updating "
						.	"the orders record:\n  Error: " . mysqli_error($conn)
						.	'\n  SQL: ' . $sql . "\n");
				} else {
					$err = "The credit transaction was successful but we could not update the "
						.	"order to reflect it.  You should not deliver the order until this "
						.	"is resolved.<br><br>"
						.	"Please contact Tech Support immediately with the order number.";
					trigger_error("Successful credit transaction but failed when updating "
						.	"the orders record:\n  Error: " . mysqli_error($conn)
						.	'\n  SQL: ' . $sql . "\n");
				}
				
			} else {
				// good orders update query
				if (GoodDate($ord_billed_time)) {
					// All "new" income from previously-billed order is normally 
					//  client's, so just do that.
					$sql = "INSERT INTO transactions "
						.	'( trans_cam, trans_ca, trans_ord, trans_time, trans_by, trans_desc,'
						.	' trans_reference, trans_amount ) '
						.	' VALUES ('
						.	$ord_cam . ', '
						.	$ord_ca . ', '
						.	$ord_id . ', '
						.	'NOW(), '
						.	'"SYSTEM", '
						.	'"Charges added after order was billed.", '
						.	'"' . $ord_number . '", '
						.	$ord_fee_balance_due . ' )';
						
					$qry = mysqli_query($conn, $sql);
					if(!$qry) {
						$err = "Failed when adding transaction for new charges/credit on "
							. 	"previously-billed order:<br>"
							.	"Order Number: " . $ord_number . "<br>"
							.	"Amount: $" . number_format($ord_fee_balance_due,2) . "<br><br>"
							.	"The charge was successful, but no delivery email was sent "
							.	"to the customer.  Please advise "
							.	"Tech Support so that the accounting for this order can be "
							.	"adjusted.";
						trigger_error("Failed when adding record to transactions table for "
							.	"previously-billed order:\n  Error: "
							.   mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
					} else {
						$success .= "As this order has already been billed, the additional "
						.	"charge/credit will show as an adjustment to your account on "
						.	"your next statement.\\n";
					}
				}
				
				$ord_fee_balance_due = 0;
				
				if ($updatePmtStat) {
					$sql =	"UPDATE orders_stats "
						.	"SET stats_payment_time =" 
						.	" (TIMESTAMPDIFF(SECOND, stats_entered_time, SYSDATE()) / 3600 / 24) " 
						.	"WHERE stats_payment_time IS NULL"
						.	" AND stats_ord = " . $ord_id;
					$qry = mysqli_query($conn, $sql);
					if(!$qry) {
						// error is not critical.
					}
				} // end of update payment stat.
			} // end of good balance update query.
						
		} else {

			// The transaction failed.
			$curl = $Exact_Resp_Code;
			$txt = $Exact_Resp_Msg;
			
			trigger_error("Credit card failure for order " . $ord_number
				. ".  Code " . $curl
				. "  " . $txt . "  Order could not be delivered.");
				
			if ($ord_fee_balance_due > 0) {				
				// Don't deliver.
				$msg = "The credit card payment did not process:\\nCode: " . $curl . "\\n"
					 . $txt . "\\n\\n"
					 . "The order cannot be delivered until paid, so this delivery was "
					 . "cancelled.\\n\\n";
				
			} else {
				// Deliver but notify.
				$success .= "The credit to the card due for this order did not process. "
					 . "The reason given was:\\n\\n"
					 . $txt . "\\n\\n" 
					 . "Please contact Customer Service so that they can issue the "
					 . "credit manually.\\n\\n";
			
			} // end of charge/credit test
		}  // end of else unsuccessful transaction
	} // end of balance due/payment method test
} // end of no warnings, not hardcopy and continue.

// If needed, send the email to the buyer
if ($warn == '' && $msg == '' && $err == '' && $action == "continue"
	&& $ord_report_type == "Disclosure" && $ord_home_state == "NV"
	&& $buyerCk == 'Y') {
	
	if (strlen($ord_buyer_email) > 0 && $ord_buyer_email != $ord_rqstr_email
	 && $ord_buyer_email != $ord_payor_email && strpos($ord_addl_emails, $ord_buyer_email) === false ) {
	 
		$sql = "INSERT INTO deliveries "
			 . " ( del_ord, del_ver, del_how, del_time, del_by, del_to, del_cc, del_attch ) "
			 . "VALUES ( "
			 . $ord_id . ', ' 
			 . $ord_report_version . ', ' 
			 . '"E", ' 
			 . "'" . $delTime . "', "
			 . '"' . $un . '", '
			 . '"' . $ord_buyer_email . '", '
			 . '"", '
			 . '"' . $delhow . '" )';
		$qry = mysqli_query($conn, $sql);
		
		if (!$qry) {
			$err = "Unable to add deliveries record for buyer email.  This is required before "
				.	"the buyer's email can be sent.<br>"
				 . "Contact Tech Support for assistance.";
			trigger_error("Failed when adding deliveries record for buyer email:\n"
				 . "  Error: " . mysqli_error($conn) . '\n'
				 . "  SQL: " . $sql . "\n");
			
		} else {
		
			$delID = mysqli_insert_id($conn);
			
			// Build text for history action and notes.
			$histNote = "Emailed|";
			if ($delhow == "N") { 
				$histNote .= "Buyer Delivery: " 
					. "<a href='javascript: ViewDnlds(" . $delID . ")'>View Downloads</a>";
			} elseif ($delhow == "Z") {
				$histNote .= 'Buyer Delivery: Attached zip file.';
			} elseif ($delhow == "Y") {
				$histNote .= 'Buyer Delivery: Attached report.';
			} else {
				$histNote .= 'Buyer Delivery: Individual files.';
			}
	
			// Send the email.
			// function SendEmail($type='', $id=0, $reason='', $addrs='', $voided='N')
			$txt = SendEmail("Byr", $delID, $histNote, $ord_buyer_email);
			
			if ($txt == "Success!") {
				// update status, history.
				$success .= "The Buyer's email was sent successfully.\\n";
			} else {
				$msg = "Buyer's email was not sent. Email routine returned:\\n'" . $txt . "'.\\n";
			}
		} // end of good deliveries record insert
	} // end of buyer email needed.
} // end of no errors before buyer delivery attempt.


// add deliveries record and send email.
if ($warn == '' && $msg == '' && $err == '' && $action == "continue") {
/* 
	2105-04-25 - $attch changed from just Y or N to use same codes as deliveries table:
		"N" No attachment. Send email with download link.
		"Z" Send email with .zip file as attachment.
		"A" Send email with individual files as separate attachments.
		"Y" Send email with ONLY report attached.		
*/
	
	$sql = "INSERT INTO deliveries "
		 . " ( del_ord, del_ver, del_how, del_time, del_by, del_to, del_cc, del_attch ) "
		 . "VALUES ( "
		 . $ord_id . ', ' 
		 . $ord_report_version . ', ' 
		 . '"E", ' 
		 . "'" . $delTime . "', "
		 . '"' . $un . '", '
		 . '"' . $pri_email . '", '
		 . '"' . $cc_emails . '", '
		 . '"' . $delhow . '" )';
	$qry = mysqli_query($conn, $sql);
	
	if (!$qry) {
		$err = "Unable to add deliveries record.  This is required before the delivery email can be sent.<br>"
			 . "Contact Tech Support with the following information:<br>"
			 . "Error was: " . mysqli_error($conn) . '<br>'
			 . "SQL was: " . $sql;
		
	} else {
	
		$delID = mysqli_insert_id($conn);
		
		// Build text for history action and notes.
		$histNote = "Emailed|";
		if ($delhow == "N") { 
			$histNote .= "Download link.&nbsp;&nbsp;" 
				. "<a href='javascript: ViewDnlds(" . $delID . ")'>View Downloads</a>";
		} elseif ($delhow == "Z") {
			$histNote .= 'Attached zip file.';
		} elseif ($delhow == "Y") {
			$histNote .= 'Attached report.';
		} else {
			$histNote .= 'Attached individual files.';
		}
		
		if ($transID > '') {
			$histNote .= "|Credit Card -" . $last4 . " was charged " . $cgeAmt 
				. ", Conf # " . $transID;
		}
		
		// Save the special message.
		$_SESSION['sn_email_msg'] = $spclMsg;
		
		// Send the email.
		$txt = SendEmail("Del", $delID, $histNote);
		
		if ($txt == "Success!") {
			// update status, history.
			$success .= "The delivery email was sent successfully.\\n";
			$lnk = PageGet();  
			$action = "goto";
			
			// Update the order to reflect the delivery.  
			// NOT HARDCOPY. It can't be emailed until it has been shipped.
			
			if ($ord_print == "N") {
				$sql = 'UPDATE orders SET ';
				
				if ($ord_fee_balance_due < 0) {
					
					$sql .= 'ord_status = "Refund Due", ord_status_next = "Delivered"';
					$success .= 'This order has a refund due of $'
						. ($ord_fee_balance_due * -1) . " which must be sent manually.  ";
					if (OnlinePayment($ord_payment_method)) {
						$success .= "Please contact Customer Service to have that done.\\n";
					} else {
						$success .= "Please be sure that it is sent and entered into ResaleDocPro.\\n";
					}
					
				} else {
					$sql .= 'ord_status = "Delivered", ord_status_next = ""';
					$success .= "The delivery was successful.\\n";
				}
				
				// Don't update delivery time unless it is blank.
				if (!GoodDate($ord_delivered_time)) {
					$sql .= ", ord_delivered_time = '" . $delTime . "'";
				}
				
				if (!GoodDate($ord_posted_time)) {
					// See if it should be posted.
					if ($cam_bill_as_delivered == "Y" || $ord_payment_method == "(No Charge)") {
						$sql .=	", ord_posted_time = '" . $delTime . "'";
						
					} elseif (GoodDate($ord_payment_time)) {
						$sql .=	", ord_posted_time = '" . $delTime . "'";
					}
				}
				
				$sql .=	" WHERE ord_id = " . $ord;
				
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					$err = "Delivery email sent, but we were unable to update the order's status. "
						 . "This must be corrected.<br>"
						 . "Contact Tech Support immediately with the following information:<br>" 
						 . "Error: " . mysqli_error($conn) . '<br>SQL was: ' . $sql;
				}
			} // end of not printed output
			
			// update the stats data.
			
			$sql =	"UPDATE orders_stats "
				.	"SET stats_delivered_time = "
				.	"IF(stats_delivered_time IS NULL,"
				.	" (TIMESTAMPDIFF(SECOND, stats_entered_time, SYSDATE()) / 3600 / 24)," 
				.	" stats_delivered_time), "
				.	"stats_delivered_num = stats_delivered_num + 1 "
				.	"WHERE stats_ord = " . $ord;
			$qry = mysqli_query($conn, $sql);
			
			if (!$qry) {
				// make this one silent.
				trigger_error("EmailOrder: Email was sent, order's status and history were updated, "
					.	"but the update of the order's statistics failed: "
					. mysqli_error($conn) . '  SQL was: ' . $sql);
			} // end of statistics update
		
		} else {
			$msg .= "Could not send delivery email.  Email routine returned:\\n'" . $txt . "'.\\n"
				.	"Please contact Tech Support with this information.\\n";
		} // end of sending delivery email.
	} // end of able to add delivery record.
} // end of no errors before delivery attempt.

if ($msg > '') $action = 'cancel';

if ($action == "cancel") {
	// Return to the previous page.
	$lnk = PageGet();
	$action = "goto";
}

mysqli_close($conn);

if ($err == '' && $action == 'new' && $ord_cc_charge > '' && $ord_fee_balance_due > 0) {
	$msg .= "\\nThis order has already been charged to the credit card.  There is an additional amount due of $"
		. number_format($ord_fee_balance_due, 2) . " that will be charged to the same card upon delivery.  Be "
		. "sure that you have authorization for the additional charge before emailing the order.";
}

if ($err == '' && $action == "goto" && $lnk > '') {
	unset($_SESSION['sn_email_msg']);
	unset($_SESSION['sn_docs_array']);
	unset($_SESSION['sn_email_to']);
	session_write_close();
}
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

<title>Email Order</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var lnk = "<?php echo $lnk;?>";
var msg = "<?php echo $msg;?>";
var warn = "<?php echo $warn;?>";
var suc = "<?php echo $success;?>";
var actn = "<?php echo $action;?>";

if (msg > '') {
	if (suc > '') msg = msg + "\n\n" + suc;
	alert(msg);
} else if (suc > '') {
	alert(suc);
}

if (warn > '') alert(warn);

if (actn == "goto" && lnk > '') {
	var st = "<?php echo $home_state;?>";
	var rpt = "<?php echo $ord_report_type;?>";
	var nvb = "<?php echo $buyer_email;?>";
	if (st == "NV" && rpt == "Disclosure" && nvb == 'N') {
		$action = "buyer";
		$lnk = '';
	} else { 
		window.location.replace(lnk);
	}
}

function AddUserToCC()
{
	var cc = document.getElementById('cc_emails').value;
	if (cc > '') cc = cc + ";";
	cc = cc + "<?php echo $_SESSION['sn_user_email'];?>";
	document.getElementById('cc_emails').value = cc.toLowerCase();
}

function ChangedBuyerCk()
{
	var byr = "<?php echo $ord_buyer_email;?>";
	var pay = "<?php echo $ord_payor_email;?>";
	var req = "<?php echo $ord_rqstr_email;?>";
	var ccs = "<?php echo $ord_addl_emails;?>";
	var ckd = document.getElementById('buyerCk').checked;
	
	document.getElementById('buyer0').style.display = "none";
	document.getElementById('buyer1').style.display = "none";
	document.getElementById('buyer2').style.display = "none";
	document.getElementById('buyer3').style.display = "none";
	document.getElementById('buyer4').style.display = "none";
		
	if (byr == "") {
		document.getElementById('buyer3').style.display = "";
	} else if ((pay > '' && byr == pay) || (req > '' && byr == req)) {
		document.getElementById('buyer2').style.display = "";
	} else if (ccs > '' && ccs.indexOf(byr) > -1) {
		document.getElementById('buyer2').style.display = "";
	} else if (ckd) {
		document.getElementById('buyer0').style.display = "";
		document.getElementById('buyer1').style.display = "";
	} else {
		document.getElementById('buyer0').style.display = "";
		document.getElementById('buyer4').style.display = "";
	}
} // end of ChangedBuyerCk()

function ChangedDelivery()
{
	var typ = RadioGet(document.adiEmailOrder['delhow']);
	var ovr = document.getElementById('override').value;
	var toomany = "<?php if ($zip_count > 10) echo 'Y'; else echo 'N';?>";
	var toobig = "<?php if ($zip_size > 20000) echo 'Y'; else echo 'N';?>";
/*	
		"N" No attachment. Send email with download link.
		"Z" Send email with .zip file as attachment.
		"A" Send email with individual files as separate attachments.
		"Y" Send email with ONLY report attached.
*/
	if (typ == "Z" || typ == "A") {
		if (toobig == "Y") {
			var txt = "NOTE: The attachments are larger than what many mail servers will allow, so you should \n"
					+ "consider sending a download email, instead. \n\n"
					+ "Click OK to switch to downloaded file or Cancel to leave as attachments. ";
			if (confirm(txt)) {
				OptionSet(document.adiEmailOrder['delhow'],"N");
			} else {
				document.getElementById("override").value = "Y";
			}
			
		} else if (typ == "A" && toomany == "Y") {			
			var txt = "The number of attachments may result in the recipient missing some of them when saving \n"
					+ "the attachments, so you should consider using a download email, instead. \n\n"
					+ "Click OK to switch to download or Cancel to leave as separate attachments. ";
			if (confirm(txt)) {
				OptionSet(document.adiEmailOrder['delhow'],"N");
			} else {
				document.getElementById("override").value = "Y";
			}
		}
	}	
	if (RadioGet(document.adiEmailOrder['delhow']) == "Z" 
	&& document.getElementById("override").value == "N") {
		txt = "Many business users that work for banks and title companies cannot receive .zip"
			+ " files.\nYou should consider sending a download email, instead.\n\n"
			+ "Click OK to switch to download or Cancel to leave as attached .zip file.";
		if (confirm(txt)) {
			OptionSet(document.adiEmailOrder['delhow'],"N");
		} else {
			document.getElementById("override").value = "Y";
		}
	}
}

function DeliverToUser()
{
	document.getElementById("pri_email").value = "<?php echo $_SESSION['sn_user_email'];?>";
	document.getElementById("cc_emails").value = "";
}

function ChangedEmail(ctlname)
{
	var ctl = document.getElementById(ctlname);
	var eml = ctl.value;
	eml = eml.toLowerCase();
	ctl.value = eml;
	var ary = eml.split(";");
	for (var i=0; i < ary.length; i++) {
		if (ary[i] > '') {
			var r = verifyEmail(ary[i]);
			if (r > '') {
				eml = eml.replace(ary[i], '');
				eml = eml.replace(";;", ";");
				if (eml.substr(0,1) == ";") eml = eml.substr(1,255);
				if (eml.substr(eml.length -1, 1) == ";") eml = eml.substr(0, eml.length -1);
				ctl.value = eml;
				alert(ary[i] + " is an invalid email address and will be removed.\n  Reason: " + r);
			}
		} 
	} // end for
}

function SubmitIt(actn) 
{
	if (actn == undefined) actn = '';
	EnableAllControls(document.adiEmailOrder);
	document.getElementById("action").value = actn;
	document.adiEmailOrder.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	td.groupheadbig {
		color:rgb(#a00000);
		font-size:110%;
		font-weight:bold; 
		padding-bottom:5px;
	}
</style>

</head>
<body>
<div class="container">
<form name="adiEmailOrder" action="adiEmailOrder.php" method="post">
<?php 
	PageHeader("Email Order");
	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));		
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
		die($err);
	} 
?>

<input type="hidden" name="action" 		id="action" 	value="<?php echo $action;?>" />
<input type="hidden" name="override"	id="override"	value="<?php echo $override;?>" />
<input type="hidden" name="warnshown"	id="warnshown"	value="<?php echo $warnshown;?>" />
<input type="hidden" name="buyer_email"	id="buyer_email"value="<?php echo $buyer_email;?>" />

<table style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
    <tr><td colspan="4" style="height: 10px"></td></tr>
    <tr>
    	<td style="width: 5px">&nbsp;</td>
    	<td style="width: 150px">Order Number:</td>
        <td><b><?php echo $ord_number . "&nbsp;&nbsp;Ver.&nbsp;" . $ord_report_version;?>&nbsp;</b></td>
        <td style="width: 100px; text-align: right"><a href="javascript: SubmitIt('cancel')">Back</a>&nbsp;</td>
    </tr>    
    <tr>
    	<td style="width: 5px">&nbsp;</td>
        <td style="width: 150px">Report Type:</td>
        <td><b><?php echo $report_name;?></b></td>
        <td style="width: 100px; text-align: right"><a href="adiMain.php">Main Menu</a>&nbsp;</td>
    </tr>
    <tr><td colspan="4" style="height: 5px"></td></tr>

<?php if ($_SESSION['sn_client'] < 1) { ?>    
    <tr>
    	<td style="width: 5px">&nbsp;</td>
    	<td style="width: 150px">Management:</td>
        <td><b><?php echo $cam_name;?></b></td>
        <td style="width: 100px">&nbsp;</td>
    </tr>
<?php } ?>

    <tr>
    	<td style="width: 5px">&nbsp;</td>
    	<td style="width: 150px">Association:</td>
        <td><b><?php echo $ca_name;?></b></td>
        <td style="width: 100px">&nbsp;</td>
    </tr>
    <tr><td colspan="4" style="height: 5px"></td></tr>
<?php
	if ($ord_home_acct > '') {	?>
        <tr>
    		<td style="width: 5px">&nbsp;</td>
            <td style="width: 150px">Account Number:</td>
            <td><b><?php echo $ord_home_acct;?></b></td>
            <td style="width: 100px">&nbsp;</td>
        </tr>
<?php
	}	?>
<?php
	if ($ord_home_owner > '') {	?>
        <tr>
    		<td style="width: 5px">&nbsp;</td>
            <td style="width: 150px">Current Owner(s):</td>
            <td><b><?php echo $ord_home_owner;?></b></td>
            <td style="width: 100px">&nbsp;</td>
        </tr>
<?php
	}	?>
    <tr>
    	<td style="width: 5px">&nbsp;</td>
    	<td style="width: 150px">Home Address:</td>
        <td><b><?php 
			echo $addr;
			if ($csz > '') echo ", " . $csz;?></b>
        </td>
        <td style="width: 100px">&nbsp;</td>
    </tr>
	<tr>
    	<td style="width: 5px">&nbsp;</td>
        <td style="width:150px; vertical-align:top; padding-top:10px">Order Notes:</td>
        <td style="vertical-align:top; padding-top:10px">
        	<?php if (strlen($ord_notes) == 0) echo "(No notes.)"; else echo $ord_notes;?>
        </td>
        <td style="width: 100px">&nbsp;</td> 
    </tr>
</table>

<?php
if ($ord_print == "Y") { ?>
	<p style="text-align:center; margin-bottom:0px"><span style="font-size: 120%; color: red">
		<b>This is a hardcopy order!</b></span>
	</p><?php
} ?>

<table style="margin-top:25px; margin-left:5px">
	<tr>
		<td class="groupheadbig">
			Delivery History
		</td>
	</tr>
	<tr>
		<td style="padding-left:15px"><?php
		// Adjust count for Buyer emails.
		if ($delivery_count == 0) {
			echo "This order has never been delivered.";
		} elseif ($delivery_count == 1) {
			echo "This order was previously delivered on " . date('M j, Y', strtotime($firstdel));
		} else {
			echo "This order has been delivered " . $delivery_count . " times "
				. "between " . date('M j, Y', strtotime($firstdel)) . " and "
				. date('M j, Y', strtotime($lastdel)) . ".";
		} ?>
		</td>
	</tr>

	<tr id="buyerHdr" style="display:none">
		<td class="adiblue" style="padding-top:20px; font-size:110%">
			<b>Buyer Email</b>
		</td>
	</tr>
	<tr id="buyer0" style="display:none">
        <td style="padding-top:5px; padding-left:12px">
        	<input type="checkbox" name="buyerCk" id="buyerCk" onclick="ChangedBuyerCk()">
        	<span class="adiblue">
        		<b>Send separate email to Buyer with this delivery.</b>
        	</span>
		</td>
	</tr>
	<tr id="buyer1" style="display:none">
        <td style="padding-top:5px">
			<span class="adiblue" style="font-weight:bold; padding-bottom:5px;">
				&emsp;Email will be sent to:&ensp;
			</span>
			<span style="font-weight:bold">
				<?php echo $ord_buyer_email;?>
			</span>
		</td>
	</tr>
	<tr id="buyer2" style="display:none">
		<td class="adiblue" style="padding-top:5px">
			&emsp;There is no need to send a separate email to the Buyer because their email address is included below.  
		</td>
	</tr>
	<tr id="buyer3" style="display:none">
		<td style="color:red; padding-top:5px">
			&emsp;<b>No designated Buyer email was provided.</b>   
		</td>
	</tr>
	<tr id="buyer4" style="display:none">
		<td style="color:red; padding-top:5px">
			&emsp;<b>Email to Buyer will NOT be sent with this delivery.</b>   
		</td>
	</tr>
	
	<tr>
		<td class="groupheadbig" style="padding-top:20px"><?php
			if ($home_state == "NV" && $ord_report_type == "Disclosure") { 
				echo "The normal Delivery email will be sent to:";
			} else {
				echo "Who should receive the delivery email?";
			} ?>
		</td>
	</tr>
	<tr>
		<td style="padding-left:15px">   
			<table>
				<tr>
			        <td><b>To:</b></td>
			        <td style="padding-left:10px; padding-right:10px">
			        	<input type="text" name="pri_email" id="pri_email" size="36" 
			            	onchange="ChangedEmail('pri_email')" value="<?php echo $pri_email;?>" />
			        </td>
			        <td style="font-size: smaller; padding-left:20px">
			            <a href="javascript: DeliverToUser()">Email to me, only.</a>
			        </td>
			    </tr>
			    <tr>
			        <td><b>Cc:&nbsp;</b></td>
			        <td colspan="2" style="padding-left:10px; padding-right:10px">
			        	<textarea name="cc_emails" id="cc_emails" rows="2" cols="48"
			        		onchange="ChangedEmail('cc_emails')"
			        	><?php echo $cc_emails;?></textarea>
			        </td>
			    </tr>
			    <tr>
			    	<td>&nbsp;</td>
			        <td style="font-size:smaller; padding-left:10px">
			        	Separate email addresses with a semi-colon (;).
			        </td>
			        <td style="font-size:smaller; padding-left:20px">
			            <a href="javascript: AddUserToCC()">Add my email.</a>
			        </td>
			    </tr>
			</table>
		</td>
	</tr>

	<tr id="msgRow1">
		<td class="groupheadbig" style="padding-top:20px; padding-bottom:2px">
			Additional Message to Include
		</td>
	</tr>
	<tr id="msgRow3">
		<td class="smallnote" style="padding-left:15px; padding-top:0px; padding-bottom:1px">
			Any text entered here will appear near the top of the email in a large bold red font.
		</td>
	</tr>
	<tr id="msgRow3">
		<td style="padding-left:15px">
			<textarea id="spclMsg" name="spclMsg" rows="4" cols="65"><?php echo $spclMsg;?></textarea>
		</td>
	</tr>

	<tr>
        <td class="groupheadbig" style="padding-top:20px">
			The following documents will be included in this delivery:
		</td>
	</tr>

    <tr>
        <td style="padding-left:15px">
            <table class="main" style="width:auto">
                <tr>
                    <th>Document</th>
                    <th style="text-align:right; padding-right:20px">Size</th>
                </tr><?php 
                $docs_size = 0;
                if (is_array($zip_list) && count($zip_list) > 0) {
	                foreach($zip_list as $i => $ary) {
	                    echo '<tr>';
	                    echo '<td style="text-align: left; padding-right:50px">' . $ary[0] . '</td>';
	                    echo '<td style="text-align: right; padding-right:5px">'
	                    	. number_format($ary[1], 1) . ' kb</td>';
	                    echo '</tr>';
	                    $docs_size = $docs_size + $ary[1];
	                }
	                
				} else { ?>
					<tr>
						<td colspan="2" style="color:red; text-align:center">
							<b>No files found.</b>
						</td>
					</tr><?php
				} ?>
                <tr>
                    <th style="text-align:left; padding-right:20px; padding-left:10px; height:12px; vertical-align:bottom">
                    	<?php echo $zip_count . "&nbsp;&nbsp;Total Documents";?>
                    </th>
                    <th style="text-align:right; padding-right:5px; vertical-align:bottom"><?php 
                    	if ($docs_size >= 1024) {
                    		$docs_size = $docs_size / 1024;
                    		$txt = "&nbsp;&nbsp;Mb";
                    	} else {
                    		$txt = "&nbsp;&nbsp;kb";
                    	}
                    	echo number_format($docs_size, 1) . $txt;?>
                    </th>
                </tr>
               	<tr>
                    <th style="text-align:left; padding-right:20px; padding-left:10px; padding-top:0;
                    	height:12px; vertical-align:top">Compressed Size
                    </th>
                    <th style="text-align:right; padding-right:5px; padding-top:0px; vertical-align:top"><?php 
                    	if ($zip_size >= 1024) {
                    		$prt_size = $zip_size / 1024;
                    		$txt = "&nbsp;&nbsp;Mb";
                    	} else {
                    		$prt_size = $zip_size;
                    		$txt = "&nbsp;&nbsp;kb";
                    	}
                    	echo number_format($prt_size, 1) . $txt;?>
                    </th>
                </tr>                
            </table>
        </td>
    </tr>
    
    <tr>
        <td style="padding-top:12px; font-size:90%">
        	<i>To add or remove documents you must <?php
            if ($_SESSION['sn_can_approve'] == "Y") { ?>
            	<a href="adiApproveOrder.php?action=Approve">re-approve this order</a><?php
			} else { ?>
				have this order re-approved<?php
			} ?>.</i>
        </td>
    </tr>
    
    <tr>
    	<td class="groupheadbig" style="padding-top:20px">
			<b>How would you like to deliver the documents?</b>
		</td>
	</tr>
    <tr>
    	<td style="padding-left:15px">
        	<input type="radio" name="delhow" id="delhow" value="A" onclick="ChangedDelivery()" 
				<?php if ($delhow == "A") echo " checked";?> />
                All files as individual attachments.<br>
        	<input type="radio" name="delhow" id="delhow" value="N" onclick="ChangedDelivery()" 
				<?php if ($delhow == "N") echo " checked";?> />
                Download link.<br>
            <input type="radio" name="delhow" id="delhow" value="Z" onclick="ChangedDelivery()" 
				<?php if ($delhow == "Z") echo " checked";?> />
                Attached .zip file. (Some email servers may not accept.)
		</td>
    </tr>           
    	
	<tr>
		<td style="padding-top:20px; padding-bottom:10px">
			<table style="width:100%">
				<tr>
			     	<td style="width: 50%; text-align: center">
			        	<input type="button" id="cmdContinue" onclick="javascript: SubmitIt('continue')"
			            	value="Send Email" />
			        </td>
			    	<td style="width: 50%; text-align: center">
			        	<input type="button" id="cmdCancel" onclick="javascript: SubmitIt('cancel')" value="Cancel" />
			        </td>
			    </tr>
			</table>
		</td>
	</tr>
</table> 
   
<script type="text/javascript">
// Initialize form.

	var rpt = "<?php echo $ord_report_type;?>";
	var st = "<?php echo $home_state;?>";
	var firstpass = "<?php echo $firstpass;?>";
		
	if (rpt == "Disclosure" && st == "NV" && firstpass == 'Y') {
		document.getElementById('buyerCk').checked = true;
	}
	if (rpt == "Disclosure" && st == "NV") {
		document.getElementById('buyerHdr').style.display = '';
		ChangedBuyerCk();
	}
	var good = "<?php if ($zip_count == 0) echo "N"; else echo "Y";?>";
	if (good == "N") document.getElementById('cmdContinue').style.display = "none";
	ChangedDelivery();
	
</script>

<?php session_write_close();?>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
