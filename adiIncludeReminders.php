<?php // software/adiIncludeReminders.php

require_once("adiInclude.php");
require_once 'swiftmailer-5.x/lib/swift_required.php';

// Reminders are only sent from OrderInfo, which also includes adiIncludeEmails.
// These items are loaded by IncludeEmails.
//require 'D:/wwwroot/composer/vendor/phpmailer/phpmailer/src/Exception.php';
//require 'D:/wwwroot/composer/vendor/PHPMailer/phpmailer/src/PHPMailer.php';
//require 'D:/wwwroot/composer/vendor/PHPMailer/phpmailer/src/SMTP.php';

//Import PHPMailer classes into the global namespace
//These must be at the top of your script, not inside a function
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

//Load Composer's autoloader
require 'D:/wwwroot/composer/vendor/autoload.php';

/*
	Sends reminder emails for payments.
	Can be called by Scheduler.  Scheduler should close form upon completion, if possible.
	SET UP THE TWO JOBS IN SCHEDULER!

	Single-pass form only.

	EMAIL TYPES:
	  Order Emails: (Logic to generate automatically has not been implemented.)
		Esc		Unpaid Escrow:		Send Sundays each week for unpaid payment at closing orders that have been delivered.
		Rem		Payment Reminder:	Send Monday, Wednesday & Friday mornings for unpaid, non-payment at closing orders.
		Admin	Admin Fees:			Send Mondays.

	If rush order or past due, send email with Importance = High.
	Separate multiple addresses with COMMA not semi-colon.
	When process is started, a new record is inserted into table "emails" and its ID is retrieved.
	Upon completion, that record is updated and a file containing the HTML of the email is written to folder "Emails".

	Passed type will be updated when this record is finalized:
		If 0 due for both order and admin fee, the email is aborted.
		If Admin and something due for order, type is changed to Esc.
		If Esc and nothing due for order, type is changed to Admin.
		If Admin and admin type not = "P", the email is aborted.
	These test are run AFTER order data is retrieved.
	
	
	2024-08-09 - Replaced ADI emails with new ones.

*/

function PayBy($cam=-1, $dte='') {
/*
	Verifies that the "pay by" date is not a weekend and holiday. If so,
	  bump date until it is a business day.
	Returns that date. If function fails, passed date is returned.
	Date passed should be formatted YYYY-mm-dd.
*/
	if (!$cam > 0) {
		trigger_error("Function PayBy: Invalid cam_id. Returned passed date.");
		return $dte;
	}
	if (strlen($dte) == 0) {
		trigger_error("Function PayBy: Missing date. Returned passed date.");
		return $dte;
	}
	If (!GoodDate($dte)) {
		trigger_error("Function PayBy: Invalid date. Returned passed date.");
		return $dte;
	}
	
	// Fetch office closed dates and load into an array:
	$holidays = array();
	$connD = ConnectDB();
	$sql = 'SELECT holiday_first, holiday_last FROM cam_holidays '
		.	'WHERE holiday_cam = ' . $cam
		.	' AND holiday_first IS NOT NULL'
		.	' AND holiday_last IS NOT NULL'
		.	" AND NOT holiday_first < '" . $dte . "' "
		.	'ORDER BY holiday_first';
	$qry = mysqli_query($connD, $sql);
	if (!$qry) {
		trigger_error("Query for office closed dates failed:\r\n  Err: "
			. mysqli_error($connD) . "\r\n  SQL: " . $sql . "\r\n" 
				. "Function PayBy returned passed date.");
		mysqli_close($connD);
		return $dte;
		
	} elseif (mysqli_num_rows($qry) == 0) {
		mysqli_free_result($qry);
		mysqli_close($connD);
		trigger_error("Function PayBy: No future holidays found. Returned passed date.");
		return $dte;
		
	} else {
		while($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			$holidays[] = array($holiday_first, $holiday_last);
		}
		mysqli_free_result($qry);
		mysqli_close($connD);
	}
	
	// if $dte is a weekend or holiday find next business day.
	while(IsHoliday($dte, "Include Reminders, function PayBy()", $holidays) ) {
		$dte = date('Y-m-d', strtotime($dte . " + 1 Days"));
	}
	return $dte;
} // end of function PayBy()


function SendReminder($type='', $id=0)
{
	global $siteroot, $siteURL, $softURL; // RAY-URLS 2021-11-10

	if (!$type > '') return "Missing email type.";
	if (!$type == "Esc" && !$type == "Rem" && !$type == "Admin") return "Invalid email type: " . $type . ".";

	if (!$id > 0)    return "Missing record ID.";

	$thissite = $siteURL; // RAY-URLS 2021-11-10

	// Set user ID.
	if (!isset($_SESSION['sn_user_type'])) 					$uid = 1;
	elseif ($_SESSION['sn_user_type'] == "Public User") 	$uid = 1;
	elseif ($_SESSION['sn_user_type'] == "Insurance Agent")	$uid = 1;
	elseif (!isset($_SESSION['sn_user_id']))				$uid = 1;
	else $uid = $_SESSION['sn_user_id'];

	$emailKey = 0;
	$connE = ConnectDB();

	$body = '';
	$to = array();
	$cc = array();
	$bcc = array();
	$toStr = '';
	$ccStr = '';
	$statustext = '';
	$ordinfo = '';
	$ordcgs = '';
	$dearname = '';
	$subj = '';
	$ordwho = '';
	$sqlType = "Order";
	$blockedCC = "N";
	// $late is for initial pending payments
	// $pastdue is for delivered but unpaid
	$duedate = "";
	$duetext = "";
	$late = false;
	$pastdue = false;

	// Get the order data.
	$sqlE  = "SELECT orders.*, cam.*, ca1.ca_id, ca1.ca_name, products.*, "
		   . "addendums.*, lender_forms.*, lender_uploads.*, "
		   . "ca1.ca_master_name, attorneys.atty_name, attorneys.atty_company, "
		   . "users.user_nickname, users.user_status, lu_text as order_status_text "
		   . "FROM orders "
		   . "LEFT JOIN users ON orders.ord_rqstr_id = users.user_id "
		   . "LEFT JOIN cam ON cam.cam_id = orders.ord_cam "
		   . "LEFT JOIN ca1 ON ca1.ca_id = orders.ord_ca "
		   . "LEFT JOIN attorneys ON ca1.ca_collections = attorneys.atty_id "
		   . "LEFT JOIN products ON products.prod_id = orders.ord_prod_id "
		   . "LEFT JOIN addendums ON orders.ord_adden_id = addendums.adden_id "
		   . "LEFT JOIN lender_forms ON orders.ord_lender_id = lender_forms.lender_id "
		   . "LEFT JOIN lender_uploads ON orders.ord_id = lender_uploads.uploads_ord "
		   . "LEFT JOIN lu_order_status ON ord_status = lu_value "
		   . "WHERE ord_id = " . $id;
	$qryE  = mysqli_query($connE, $sqlE);
	if (!$qryE) {
		$err = mysqli_error($connE);
		mysqli_close($connE);
		$txt = "Could not retrieve order info for order ID " . $id;
		trigger_error("Function SendReminder(): " . $txt .= "\r\n  Err: " . $err 
			. "\r\n  SQL: " . $sqlE . "\r\n");
		$_SESSION['sn_error'] = $txt;
		return $txt;
	}

	if (mysqli_num_rows($qryE) == 0) {
		mysqli_close($connE);
		$txt = "No orders record for ID " . $id;
		trigger_error($txt);
		$_SESSION['sn_error'] = $txt;
		return $txt;
	}
	$aryData = mysqli_fetch_assoc($qryE);
	$aryData = ReadPrep($aryData);
	extract ($aryData);
	mysqli_free_result($qryE);
	$camname = HTMLPrep($cam_name);
	$assnname = HTMLPrep($ca_name);

	$treat_as_3rd_party = $ord_3rd_party_pmt == "Y"
	 && strlen($ord_payor_name) > 0
	 && strpos($ord_payor_name, "(") === false
	 && $ord_payor_email != $ord_rqstr_email;
	
	// Insert a new email record and get its ID.
	$sqlE = 'INSERT INTO emails ( email_type, email_time, email_success, email_rec, '
			. 'email_cam, email_ca, email_order, email_by ) '
			. 'VALUES ( "' . $type . '", ' . "'" . date('Y-m-d H:i:s', time()) . "', "
			. '"N", ' . $id . ', ' . $ord_cam . ', ' . $ord_ca . ', ' . $id . ', '
			. $uid . ' )';

	$qryE = mysqli_query($connE, $sqlE);
	if (!$qryE) {
		trigger_error(mysqli_error($connE) . "\r\n  " . $sqlE);
		mysqli_close($connE);
		return "Could not add email record.";
	}

	$emailKey = mysqli_insert_id($connE);
	
	if (GoodDate($ord_delivered_time)) {

		if ($ord_payment_method != "At Closing") {
			$date1 = strtotime(date('Y-m-d', strtotime($ord_delivered_time)));
		} elseif (GoodDate($ord_closing_date)) {
			$date1 = strtotime($ord_closing_date . " + 7 days");
		} else {
			$date1 = strtotime($ord_delivered_time . " + 30 days");
		}
		$pastdue = $date1 < date('Y-m-d', time());
		$duedate = date('Y-m-d', $date1);

	} else {
		// $duedate is when it is supposed to be paid by. This is either the
		//	rush or regular delivery days after the order was entered.
		// if it is a non-business day, function PayBy moves it to the next
		//	business day.
		// Always use reg days for CWD.
		if ($ord_rush == 'Y' && $ord_cam != 6) $serv_days = $prod_rush_days;
		else $serv_days = $prod_reg_days;
		$duedate = date('Y-m-d', strtotime($ord_entered_time . " + " . $serv_days . " days"));
	} // end of order not delivered.
	
	// If the payment is past due, make duedate today.
	if (strtotime($duedate) < time()) $duedate = date('Y-m-d', time());

	// Adjust for weekends and holidays.
	$duedate = PayBy($ord_cam, $duedate);
	
	// Is the payment is due today or tomorrow, add those words to the text.
	$duetext = '';
	if (date('Y-m-d', time()) == $duedate) {
		$duetext = "<u>today</u>, ";
	}
	if (date('Y-m-d', strtotime(date('Y-m-d', time()) . " + 1 days")) == $duedate) {
		$duetext = "<u>tomorrow</u>, ";
	}
	$late = time() > strtotime($duedate);
	$duetext .= date('D, M jS', strtotime($duedate));

// Add CAM and CA to emails record.
	$sqlE = 'UPDATE emails SET email_cam = ' . $ord_cam . ', email_ca = ' . $ord_ca
		.	' WHERE email_id = ' . $emailKey;
	$qryE = mysqli_query($connE, $sqlE);
	if (!$qryE) {
		$err = mysqli_error($connE);
		mysqli_close($connE);
		$txt = "Could not update email with CAM and CA.";
		$_SESSION['sn_error'] = $txt . ':<br>&nbsp;&nbsp;' . $err;
		return $txt;
	}

// See if there is a balance from a previous order.
	if ($ord_update_for > '') $ord_fee_updated_order = GetUpdatedOrderBalance($ord_update_for);
	else $ord_fee_updated_order = 0;
	$ord_fee_balance_due = $ord_fee_balance_due + $ord_fee_updated_order;

	// Validate that needed order data is present.
	if ($sqlType == "Order") {
		if (!$cam_name > '')	return "No client data for order " . $id;
		if (!$ca_name > '') 	$ca_name = "(Deleted Association)";
		if (!$prod_type > '')	return "No product data for order " . $id;
	}

// See if the email type needs to be changed:
	$nope = '';
	$old_type = $type;
	if ($ord_payment_method != "At Closing" && $ord_fee_balance_due > 0) {
		// let it go through
	} elseif (GoodDate($ord_closing_date) && strtotime($ord_closing_date) > time()) {
		$nope = "Closing has not yet occurred.";
	} elseif (!$ord_fee_balance_due > 0 && !$ord_admin_xfer_amt > 0) {
	 	$nope = "No balance due or admin fee for type " . $type . ".";
	} elseif ($type == "Admin" && !$ord_admin_xfer_flag == "P") {
		$nope = "No admin fee tracking for this order.";
	} elseif ($type == "Admin" && !$ord_admin_xfer_amt > 0) {
		$nope = "No admin fee due for Admin email.";
	} elseif ($type == "Esc" && !$ord_fee_balance_due > 0) {
		$nope = "No balance due for Esc email.";
	}

	if ($nope > '') {
		$sqlE = 'UPDATE emails SET email_note = "' . $nope . '" '
			.	'WHERE email_id = ' . $emailKey;
		$qryE = mysqli_query($connE, $sqlE);
		// don't worry about failed query.
		mysqli_close($connE);
		return $nope;
	}

	// See if either requestor or payor is blocked from using credit card.
	// return is blocked at closing, blocked credit card, who is blocked
	$r1 = explode("|", Chargebacks('IncludeEmails[Rqstr]', $ord_rqstr_email, $ord_rqstr_phone));
	$r2 = explode("|", Chargebacks('IncludeEmails[Payor]', $ord_payor_email, $ord_payor_phone));
	if ($r1[1] != "N" || $r2[1] != "N") {
		$blockedCC = 'Y';
	} else {
		$blockedCC = 'N';
	}

	// All data has been retrieved.
	// Close the connection.
	mysqli_close($connE);

// Create the mailto list:
	if ($ord_payor_email > '') {
		$to = array($ord_payor_email => $ord_payor_name);
		$cc = array($ord_rqstr_email => $ord_rqstr_name);
	} else {
		$to = array($ord_rqstr_email => $ord_rqstr_name);
		$cc = array();
	}

/* 
Don't add addl_emails to reminders.
	$txt = '';
	if ($ord_addl_emails > '') {
		$extras = explode(";", $ord_addl_emails);
		foreach($extras as $key => $eml) {
			$txt .= $key . ": " . $eml;
			$cc[$eml] = "";
		}
	}
*/

	// Add client email to cc:
	$cc[$cam_primary_email] = $cam_primary_name;

	// Remove any "to" email address from the "cc" addresses:
	foreach($to as $em => $nm) {
		if (array_key_exists($em, $cc)) unset($cc[$em]);
	}

// Build components for body.

	// This will create HTML for a table containing the order information.
	$ordinfo = '<table style="border-style:none">'
			 . '<tr><td style="width:125px;font-size:87%"><b>Order Number:</b></td><td>'
			 . $ord_number . '</td></tr>';

	if (GoodDate($ord_entered_time)) {
		$ordinfo .= '<tr><td style="font-size:87%"><b>Order Date:</b></td><td>'
			 . date('D, M j, Y g:i a T', strtotime($ord_entered_time)) . '</td></tr>';
	}

	$report_name = BuildProductName($prod_display_name, $adden_name, $lender_name,
		$uploads_bank, $ord_update_for);
	$ordinfo .= '<tr><td style="font-size:87%"><b>Report Type:</b></font></td><td>'
		. $report_name . "</td></tr>";

	$space = "N";
	if ($ord_escrow_num > '') {
		if ($ord_report_type == "Lender") $txt = "Loan Number: ";
		elseif ($ord_report_type == "Escrow")	$txt = "Escrow Number: ";
		else $txt = "Closing Number: ";
		$ordinfo .= '<tr><td style="font-size:87%; padding-top:8px"><b>'
			. $txt . '</b></td>';
		$ordinfo .= '<td style="padding-top:8px">' . $ord_escrow_num . '</td></tr>';
		$space = "Y";
	}

	if (GoodDate($ord_closing_date)) {
		if ($space == 'Y') $ordinfo .= '<tr><td style="font-size:87%">';
		else $ordinfo .= '<tr><td style="font-size:87%; padding-top:8px">';
		$ordinfo .= '<b>Closing Date:</b></td><td>'
			. date("M d, Y", strtotime($ord_closing_date)) . '</td></tr>';
		$space = "Y";
	}

	if ($ord_buyer_name > '') {
		if ($space == 'Y') $ordinfo .= '<tr><td style="font-size:87%">';
		else $ordinfo .= '<tr><td style="font-size:87%; padding-top:8px">';
		$ordinfo .= '<b>Buyer(s):</b></td><td>' . $ord_buyer_name . '</td></tr>';
		$space = "Y";
	}

	$ordinfo .= '<tr><td style="font-size:87%; padding-top:8px"><b>Association:</b></td>'
		. '<td style="padding-top:8px">' . $assnname . '</td></tr>';

	if ($cam_type != "S") {
		$ordinfo .= '<tr><td style="font-size:87%"><b>Managed By:</b></td>'
			 .	'<td>' . $cam_name . '</td></tr>';
	}

	$homeaddr = trim($ord_home_house . " " . $ord_home_street);
	$homeaddr = trim($homeaddr . " " . $ord_home_unit);
	$homecsz  = $ord_home_city;
	if ($ord_home_state > '' && $ord_home_state != "--")
		$homecsz .= ", " . $ord_home_state;
	$homecsz = trim($homecsz . " " . $ord_home_zip);

	if ($homeaddr > '') {
		$ordinfo .=  '<tr><td style="font-size:87%; vertical-align:top">'
			. '<b>Home Address:</b></td><td style="vertical-align:top">'
			. $homeaddr . '<br>' . $homecsz . '</td></tr>';
	}
	$ordinfo .= '<tr><td style="font-size:87%; padding-top:8px; vertical-align:top"><b>Ordered By:</b>'
		. '</td><td style="padding-top:8px; vertical-align:top">' . $ord_rqstr_name;
	if (strlen($ord_rqstr_company) > 0) $ordinfo .= '<br>' . $ord_rqstr_company;
	$ordinfo .= '</td></tr>';

	if (GoodDate($ord_delivered_time)) {
		if ($ord_ship_method == "Email") {
			$txt = "Emailed To:";
			$shipto = $ord_rqstr_email;
		} elseif ($ord_ship_method == "Office Pickup") {
			$txt = "Picked Up By:";
			$shipto = $ord_ship_tracking;
		} else {
			$txt = "Shipped To:";
			if (strlen($ord_ship_company) > 0) $shipto .= '<br>' . $ord_ship_company;
			if (strlen($ord_ship_extra) > 0)	$shipto .= '<br>' . $ord_ship_extra;
			$shipto .= '<br>' . $ord_ship_addr;
			$shipto .= '<br>' . $ord_ship_city . ", " . $ord_ship_state . ' ' . $ord_ship_zip;
			if (strlen($ord_ship_country) > 0) $shipto .= '<br>' . $ord_ship_country;
			if (strlen($ord_ship_carrier) > 0) {
				$shipto .= '<br>Via ' . $ord_ship_carrier;
				if (strlen($ord_ship_tracking) > 0) $shipto .= '&emsp;Tracking Number: ' . $ord_ship_tracking;
			}
		}
		$ordinfo .= '<tr><td style="font-size:87%; padding-top:8px; vertical-align:top">'
			. '<b>' . $txt . '</b></td>'
			. '<td style="vertical-align:top">' . $shipto . '</td></tr>';

		$ordinfo .= '<tr><td style="font-size:87%"><b>On:</b></td><td>'
					. date('M j, Y', strtotime($ord_delivered_time)) . '</td></tr>';
	}

	$ordinfo .= '</table>';

	// Build charges/payments info. Again, an HTML table.
	$ordcgs .= '<table style="width:500px; border-style:none">'
		 . '<tr><td style="width:400">Report Charge</td>'
		 . '<td style="width:100;text-align:right">$'
		 . number_format($ord_fee_report, 2) . '</td></tr>';
	if ($ord_fee_lender != 0)
		$ordcgs .= '<tr><td>Custom Bank Form</td><td style="text-align:right">'
				. number_format($ord_fee_lender, 2) . '</td></tr>';
	if ($ord_fee_inspection != 0)
		$ordcgs .= '<tr><td>On-site Inspection</td><td style="text-align:right">'
				. number_format($ord_fee_inspection, 2) . '</td></tr>';
	if ($ord_fee_rush != 0)
		$ordcgs .= '<tr><td>Rush Processing</td><td style="text-align:right">'
				. number_format($ord_fee_rush, 2) . '</td></tr>';
	if ($ord_fee_payment != 0) {
		if ($ord_cam == 6 && $ord_report_type == "Disclosure") $pmt = "Processing Fee";
		elseif ($ord_payment_method == "At Closing") 		$pmt = "Payment At Closing Fee";
		elseif ($ord_payment_method == "Credit Card")	$pmt = "Credit Card Convenience Fee";
		else $pmt = "Payment By " . $ord_payment_method . " Fee";
		$ordcgs .= '<tr><td>' . $pmt . '</td><td style="text-align:right">' . number_format($ord_fee_payment, 2)
				. '</td></tr>';
	}
	if ($ord_fee_printing != 0)
		$ordcgs .= '<tr><td>Printing Charge</td><td style="text-align:right">'
				. number_format($ord_fee_printing, 2) . '</td></tr>';

	$pmt = $ord_fee_handling + $ord_fee_shipping;
	if ($pmt != 0) {
		$ordcgs .= '<tr><td>';
		if (!GoodDate($ord_delivered_time)) $ordcgs .= "Estimated ";
		$ordcgs .= 'Shipping &amp; Handling</td><td style="text-align:right">'
				. number_format($pmt, 2) . '</td></tr>';
	}

	$tax = $ord_fee_tax_state + $ord_fee_tax_county + $ord_fee_tax_local + $ord_fee_tax_fed;
	if ($tax != 0)
		$ordcgs .= '<tr><td>Sales Tax</td><td style="text-align:right">' . number_format($tax, 2) . '</td></tr>';

	$ordcgs .= '<tr><td height="5"></td><td style="border-top-style:solid;border-top-width:1px"></td></tr>'
			 . '<tr><td>Total Charges</td><td style="text-align:right">'
			 . number_format($ord_fee_total, 2) . '</td></tr>';

	if ($ord_fee_updated_order > 0) {
		$ordcgs .= '<tr><td colspan="2" height="2"></td></tr>'
			.	'<tr><td>Still due from original order ' . $ord_update_for . '</td>'
			.	'<td style="text-align:right">' . number_format($ord_fee_updated_order, 2) . '</td></tr>';
	}

	if ($ord_fee_paid != 0) {
		$ordcgs .= '<tr><td colspan="2" height="2"></td></tr>';
		$ordcgs .= '<tr><td>Payments Received</td><td style="text-align:right">'
				. number_format($ord_fee_paid, 2) . '</td></tr>';
	}

	if ($ord_fee_refunded != 0) {
		$ordcgs .= '<tr><td colspan="2" height="2"></td></tr>';
		$ordcgs .= '<tr><td>Amount Refunded</td><td style="text-align:right">'
				. number_format($ord_fee_refunded, 2) . '</td></tr>';
		if ($ord_cc_refund > '')
			$ordcgs .= '<tr><td colspan="2">&nbsp;&nbsp;Confirmation# ' . $ord_cc_refund . '</td></tr>';
	}

	$ordcgs .= '<tr><td colspan="2" height="5" style="border-top-style:solid;border-top-width:1px"></td></tr>'
		. '<tr><td><b>Balance Due</b></td><td style="text-align:right"><b>$'
		. number_format($ord_fee_balance_due, 2) . '</b></td></tr>'
		. '</table>';

// Set "Dear " name.
	if ($treat_as_3rd_party) {
		$dearname = $ord_payor_name;
	} elseif ($user_nickname > '') {
		$dearname = $user_nickname;
	} else {
		$dearname = "Customer";
	}
	$dearname = "Dear " . $dearname . ":";

// Create body of email.
	$body = '<html lang="en"><body><div class="container">';

	// View in browser link
	$code = LinkEncrypt($emailKey, "emls");
	$viewStr = '<p style="font-size:80%">To view this email using your web browser click '
			. '<a href="' . $thissite . '/software/adiLinkHandler.php?id=' . $code
			. '" target="_blank">here</a>.</p>';

	$body .= $viewStr;

	if (count($cc) > 0 && $type != "Admin") {
		$body .= '<p style="background-color:#F0FFFF; font-size:87%"><br>'
			  . 'This email was sent to you by ResaleDocPro on behalf of <b>' . $cam_name
			  . '</b> because <b>' . $ord_rqstr_name;

		if ($ord_rqstr_company > '') $body .= "</b> of <b>" . $ord_rqstr_company;

		$body .= '</b> provided your email address when placing '
			  . 'an order with our company.  ';

		if ($type == "Esc") {
			$body .= 'Once this order is paid, you will not receive further emails from ResaleDocPro '
				   . 'unless you are a party to another order.';
		} else {
			$body .= 'Once this order has been completed and delivered, you will not receive further '
			  . 'emails from ResaleDocPro unless you are a party to another order.';
		}
		$body .= '<br>&nbsp;</p>';
	}
	$body .= '<div style="width:600px">';

// Set subject line and add balance of body.
	switch($type) {
		case "Esc":
			if ($pastdue) {
				$subj = "Past Due Payment: " . $prod_display_name . " - " . $ord_number . ' ' . $date1;
				$body .= '<p style="font-size:125%; color:red; text-align:center"><b>'
					. 'Payment Past Due</b></p>';
			} else {
				$subj = "Payment Reminder: " . $prod_display_name . " - " . $ord_number;
				$body .= '<p style="font-size:125%; text-align:center">'
					. '<b>Payment Reminder</b></p>';
			}

			$body .= $ordinfo;

			$body .= '<br>' . $dearname . '<br><br>';

			$body .= "This is a reminder that payment has not yet been received for the above order";
			if (GoodDate($ord_closing_date) && strtotime($ord_closing_date) < time()) {
				$body .= " and the Closing Date has passed";
			}
			$body .= ".  Payment is "
					. "expected immediately after closing or within 30 days of delivery";
			if ($cam_collect_unclosed == "Y") {
				$body .= " and is due for this purchase <u>even if the sale does not close</u>";
			}
			$body .= ".<br><br>";

			$body .= "<p>Following is a summary of the charges:</p>"
					. '<table style="border-style:none">'
					. '<tr><td style="width:20px">&nbsp;</td><td>' . $ordcgs . '</td></tr></table><br><br>';

			$body .= "Please use the remittance coupons included with your report to send the closing "
					. "payments as soon as possible. ";

			if ($cam_collect_unclosed == "Y") {
				$code = LinkEncrypt($ord_id, 'pymt');
				$body .= "If the sale is not going through, please mail a copy of this email and the "
					   . 'Report charges of <b>$' . number_format($ord_fee_balance_due, 2)
					   . '</b> to the address below. ';
				if ($blockedCC == 'Y') {
					// don't offer credit card.
				} else {
				 	$body .= 'You can also <span style="font-size:110%><b>'
					   . '<a href="' . $thissite . "/software/adiLinkHandler.php?id=" . $code
					   . '" target="_blank">Pay Online</a></b></span> '
					   . 'with your credit card.';
				}

			} else {
				$body .= "If the sale is not going through, please "
					   . '<a href="mailto:' . $cam_primary_email . '?subject=Order '
					   . $ord_number . ' Is Not Closing'
					   . '&bcc=escrowsupport@cwdgroup.com'
					   . '&body=Dear ' . $cam_alias . ":%0d%0a%0d%0aWe have determined that Order Number "
					   . $ord_number . ' is not going to close.%0d%0a%0d%0a'
					   . "Please cancel this order.%0d%0a%0d%0aThank you!"
					   . '">email management</a> so that we can adjust our records.';
			}
			$body .= '<br><br>';
			break;

		case "Rem":
			if ($pastdue) {
				$subj = "Payment Past Due: " . $prod_display_name . " - " . $ord_number;
				$body .= '<p style="font-size:125%; color:red; text-align:center"><b>'
					. 'Payment Past Due</b></p>';
			} elseif ($late) {
				$subj = "Final Payment Reminder: " . $prod_display_name . " - " . $ord_number;
				$body .= '<p style="font-size:125%; color:red; text-align:center">'
					. '<b>Final Payment Reminder</b></p>';
			} else {
				$subj = "Payment Reminder: " . $prod_display_name . " - " . $ord_number;
				$body .= '<p style="font-size:125%; text-align:center">'
					. '<b>Payment Reminder</b></p>';
			}

			$body .= $ordinfo . '<br>'
				   . $dearname . '<br><br>';

			if (GoodDate($ord_delivered_time)) {
				$body .= "We have not yet received payment for the above order. "
				   . "The amount due is <b>$"  . number_format($ord_fee_balance_due, 2)
				   . "</b>.<br>";
				$body .= '<br><span style="color:red; font-weight:bold; font-size:110%"><i>'
					.	'As a courtesy to you, this order was delivered without advance payment, '
					.	'so please pay the amount due immediately.</i></span><br>';
			} elseif ($ord_payment_method == "Credit Card") {
				$body .= "The credit card information for the above order has not yet been "
					. "entered. A pre-authorization for <b>$"  . number_format($ord_fee_balance_due, 2)
				   . "</b> is required.<br>";
			} else {
				$body .= "We have not yet received the advance payment for the above order. "
				   . "The amount due is <b>$"  . number_format($ord_fee_balance_due, 2)
				   . "</b>.<br>";
			}

			if ($ord_payment_method == "Credit Card") {
				// add the credit card payment text
				$code = LinkEncrypt($ord_id, 'pymt');
				if (GoodDate($ord_delivered_time)) $howtext = "Pay Online";
				else $howtext = "Pre-Authorize the Charges";
				if ($treat_as_3rd_party) {
					// "Real" 3rd party.  (Has different email).
					$body .= '<br>When entering this order, ' . $ord_rqstr_name;
					if ($ord_rqstr_company > '') {
						$body .= " of " . $ord_rqstr_company;
					}
					$body .= ' listed you as being responsible for payment. ';
					if (GoodDate($ord_delivered_time)) {
						$body .= "You should ";
					} else {
						$body .= 'As the order cannot be processed without payment information, '
							. 'you should ';
					}
					$body .= '<b><a href="' . $thissite
						. "/software/adiLinkHandler.php?id=" . $code
						. '" target="_blank">click here to ' . $howtext . '</a></b> with your '
						. 'credit card as soon as posssible.'
						. '<br><br>If you believe that you are not responsible for this payment, '
						. 'please contact ';
					if ($user_nickname > '') $body .= $user_nickname;
					elseif ($ord_rqstr_company > '') $body .= $ord_rqstr_company;
					else $body .= $ord_rqstr_name;
					$body .= " so that the matter can be resolved.<br>";

//					$body .= '<br><span style="font-size:130%; color:red"><i><b>'
//					. 'This order will be cancelled if the payment ';
//					if ($ord_payment_method == "Credit Card") $body .= "information ";
//					$body .= 'is not received by close of business on June 20, 2023.</i></b></span><br>';
				// end of "real" 3rd party.

				} elseif ($ord_3rd_party_pmt == 'Y') {
					// Still credit card.
					// "Fake" 3rd party. 3rd party, but no payor email or payor same as rqstr
					$body .= '<br><span style="font-size:110%"><b><u>You are responsible '
						.	'for notifying the cardholder to make the payment</b></u>.</span><br>';
					if ($late) {
						$body .= '<br><b>'
						.	'Forward this email to them immediately and have them '
						.	'<a href="' . $thissite . "/software/adiLinkHandler.php?id="
						. 	$code . '" target="_blank">click here to ' . $howtext . '</a>.<br>'
						.	'We suggest that you follow up with them by phone to verify it '
						.	'is done.</b><br>';
					} else {
						$body .= '<br>'
						.	'Forward this email to them and have them '
						.	'<b><a href="' . $thissite . "/software/adiLinkHandler.php?id="
						. 	$code . '" target="_blank">click here to ' . $howtext . '</a>.</b><br>';
					} // end of not late

//					$body .= '<br><span style="font-size:130%; color:red"><i><b>'
//					. 'This order will be cancelled if the payment ';
//					if ($ord_payment_method == "Credit Card") $body .= "information ";
//					$body .= 'is not received by close of business on June 20, 2023.</i></b></span><br>';
					// end of credit card, "fake" 3rd party

				} else {
					// Still credit card. Not 3rd Party
					if ($late) {
						$body .= '<br>Please immediately';
					} elseif ($ord_rush == "Y") {
						$body .= '<br>As you requested "rush" processing, you should immediately';
					} else {
						$body .= '<br>Please';
					}
					$body .= ' <span style="font-size:110%"><b>'
					. '<a href="' . $thissite . "/software/adiLinkHandler.php?id=" . $code
					. '" target="_blank">' . $howtext . '</a></b></span> with '
					. 'your credit card.<br>';
				}  // end of credit card but not 3rd party

			} else {
				// not credit card
				if ($late) {
					if ($ord_payment_method == "Check" && $blockedCC == 'Y') {
						$body .= "<br>Deliver a Cashier's Check for the full amount, "
							. "payable to " . $cam_name . ", to our office. ";
					} else {
						if ($ord_payment_method == "Check") {
							$body .= "<br>We do not accept electronic checks. Make a paper check payable to "
								. $cam_name . " and deliver it to our office. ";
						} elseif ($ord_payment_method == "Money Order") {
							$body .= "<br>Have the money order made payable to " . $cam_name
								. " and deliver it to our office. ";
						} else {
							$body .= "<br>You must bring payment in full to our office. ";
						}
					}
					$body .= "Our address is below. Include a printed copy of this email with your "
						.	"payment.<br>";

				} else {
					// not credit card, not late
					if ($ord_payment_method == "Cash") {
						$body .= "<br>Please bring your payment to our office as soon as possible.<br>";
					} else {
						if ($ord_payment_method == "Check") {
							$body .= "<br>We do not accept electronic checks. Make the check payable to "
								. $cam_name . ".<br>";
						} elseif ($ord_payment_method == "Money Order") {
							$body .= "<br>Have the money order made payable to " . $cam_name . ".<br>";
						}
						$body .= "<br>Mail your payment to the address below and include a printed copy "
							. "of this email.<br>";
					}
				} // end of not late.
				
				if ($blockedCC == 'Y') {
					// don't offer credit card.
				} else {
					$code = LinkEncrypt($ord_id, 'pymt');
					$body .= '<br>You can also <span style="font-size:110%"><b>'
						   . '<a href="' . $thissite . "/software/adiLinkHandler.php?id=" . $code
						   . '" target="_blank">Pay Online</a></b></span>'
						   . ' with your credit card.<br>';
				} // end of test to print/not print payment link.
			} // end of not credit card payment

			if (!GoodDate($ord_delivered_time)) {
				//	If late, it must be paid today.
				if ($late) {
					$body .= '<br><span style="font-size:130%; color:red"><i><b>'
					. 'This order will be cancelled if the payment ';
					if ($ord_payment_method == "Credit Card") $body .= "information ";
					$body .= 'is not received by close of business on ' . $duedate . '</i></b></span><br>';

				} else {
					// not delivered, not late.
					$body .= '<br><span style="font-size:120%; color:red"><i><b>'
						. 'This order cannot be processed ';
					if ($ord_ship_method == "Email") {
						$body .= "and emailed until ";
					} elseif ($ord_ship_method == "Office Pickup") {
						$body .= "and prepared for you to pick up until ";
					} else {
						$body .= "and shipped until ";
					}
					if ($ord_payment_method == "Credit Card") {
						$body .= "a credit card has been pre-authorized.";
					} else {
						$body .= "payment has been received.";
					}
					$body .= "</i></b></span><br>";

					$body .= "<br><b><i>Note that, if this does not occur by close of business on "
						. $duetext
						. ", your order is subject to being automatically cancelled.</i></b><br>";
				} // end of not late
				// end of late payment test

				$body .= '<br>If you no longer need this order, please <a href="mailto: '
					. $cam_primary_email
					. '&cc=escrowsupport@cwdgroup.com'
					. '&subject=Cancel%20Order%20' . $ord_number
					. '&body=Dear%20' . $cam_alias . ':%0D%0A%0D%0AI%20no%20longer%20need%20the%20above'
						. '%20order.%20Please%20cancel%20it.'
					. '%0D%0A%0D%0AThank you.">send us an email</a> to let us know.<br>';
			} // end of not yet delivered

			$body .= "<br>Following is a summary of the charges:<br>"
					. '<table style="border-style:none">'
					. '<tr><td style="width:20px">&nbsp;</td><td>' . $ordcgs . '</td></tr></table><br>';
			break;

		case "Admin":
			if ($ord_fee_balance_due == 0 && $ord_due_from_seller == 0
					&& $ord_due_from_buyer == 0 && $ord_admin_xfer_amt == 0) {
				$nothingdue = true;
			} else {
				$nothingdue = false;
			}
			if ($nothingdue) {
				$subj = "Closing Reminder: " . $prod_display_name . " - " . $ord_number;
				$body .= '<p style="font-size:155%; color:rgb(#a00000)"><b>Closing Reminder</b></p>';
			} else {
				$subj = "Closing Payments Reminder: " . $prod_display_name . " - " . $ord_number;
				$body .= '<p style="font-size:155%; color:rgb(#a00000)">'
					. '<b>Funds Due - Closing Payments Reminder</b></p>';
			}

			$body .= $ordinfo . '<br>'
				   . $dearname . '<br><br>';

			if ($nothingdue) {
				$body .= "We have not yet received notification that the above closing took place.";
			} else {
				$body .= "We have not yet received the payments from the above closing.";
			}

			if (GoodDate($ord_closing_date) && strtotime($ord_closing_date) < time()) {
				$body .= " Our records show that the closing was scheduled for " . date('M d, Y', strtotime($ord_closing_date));
				if ($nothingdue) {
					$body .= ".";
				} else {
					$body .= " and payments are expected immediately afterward.";
				}
			} elseif (GoodDate($ord_delivered_time)
			&& strtotime(date('Y-m-d', strtotime($ord_delivered_time)) . " + 30 days") < time()) {
				$body .= " This report was delivered on "
					. date('M d, Y', strtotime($ord_delivered_time));
				if ($nothingdue) {
					$body .= ".";
				} else {
					$body .= " and payments are expected immediately after closing.";
				}
			} else {
				if ($nothingdue) {
					$body .= " Notification is needed immediately after closing.";
				} else {
					$body .= " Payments are expected immediately after closing.";
				}
			}

// CHECKS TABLE
			if ($nothingdue) {
				$body .= '<br><br>';
			} else {
				$body .= '<p style="margin-top:10px; margin-bottom:10px">The following checks are due from the closing:</p>'
					.	'<table style="margin-left:20px;margin-top:0px;margin-bottom:20px;'
						.	'border-style:none">'
					.	'<tr style="font-weight:bold">'
					.	'<td style="padding-bottom:2px"><u>Description</u></td>'
					.	'<td style="padding-bottom:2px"><u>Payable To</u></td>'
					.	'<td style="padding-bottom:2px;text-align:right"><u>Amount</u></td></tr>';

				// could be up to 4 rows:
				//	Attorney, Association, Master, Management
				$a = $ord_due_from_seller;
				$b = $ord_due_from_buyer;
				$c = $ord_admin_xfer_amt;
				$d = $ord_fee_balance_due;
		   		$m1= $ord_mstr_bal;
				$m2= $ord_mstr_total;
				if ($ord_transfer == "N") {
					$b = 0;
					$c = 0;
					$m2= 0;
				}
				$td = '<td style="padding-right:24px">';
				if ($ord_owner_balances == "C") {	// we don't show amount
					$body .= '<tr>'
						.	$td . 'Seller amounts due per attorney/collection agency.</td>'
						.	$td . $ca_name . '</td>'
						.	'<td style="text-align:right">(unknown)</td></tr>';
					$a = 0;
					$m1 = 0;

				} elseif ($ord_owner_balances == "P") {
					$body .= '<tr>'
						.	$td . 'Seller amounts due remitted to attorney/collection agency.</td>'
						.	$td . $atty_company . '</td>'
						.	'<td style="text-align:right">$' . number_format($a, 2) . '</td></tr>';
					$a = 0;
					$m1 = 0;

				} else {
					if ($m1 <= $a) $a = $a - $m1;
					if ($m2 <= $b) $b = $b - $m2;
					if ($a > 0 && $b > 0) 	$txt = "Buyer &amp; Seller amounts due to association.";
					elseif ($a > 0)			$txt = "Seller amounts due to association.";
					else					$txt = "Buyer amounts due to association.";
					if ($a + $b > 0) {
						$body .= '<tr>'
							.	$td . $txt . '</td>'
							.	$td . $ca_name . '</td>'
							.	'<td style="text-align:right">$' . number_format($a + $b, 2) . '</td>'
							. '</tr>';
					}
				}

				$m = $m1 + $m2;
				if ($m > 0) {
					if ($m1 > 0 && $m2 > 0)	$txt = "Buyer &amp; Seller amounts due to master association.";
					elseif ($m1 > 0)		$txt = "Seller amounts due to master association.";
					else					$txt = "Buyer amounts due to master association.";
					$body .= '<tr>'
						.	$td . $txt . '</td>'
						.	$td . $ca_master_name . '</td>'
						.	'<td style="text-align:right">$' . number_format($m, 2) . '</td></tr>';
				}

				$mgt = $c + $d;
				if ($mgt > 0) {
					if ($c > 0 && $d > 0)	$txt = "Records updating fee &amp; balance due for report.";
					elseif ($c > 0)			$txt = "Records updating fee.";
					else					$txt = "Balance due for report.";
					$body .= '<tr>'
						.	$td . $txt . '</td>'
						.	$td . $cam_name . '</td>'
						.	'<td style="text-align:right">$' . number_format($mgt, 2) . '</td></tr>';
				}
				$body .= '</table>';

			} // end of amounts table

			$code = LinkEncrypt($ord_id, 'rpts');
			if ($nothingdue) {
				$body .= '<p style="margin-top:0px; margin-bottom:10px">'
					.	'A coupon for sending the Warranty Deed was included with the report. '
					.	'If it is unavailable, you can '
					.	'<a href="' . $thissite . '/software/adiLinkHandler.php?id=' . $code
					.	'" target="_blank">'
					.	'view/download</a> a copy of the report.</p>'
					.	'If you have any questions or concerns, please contact:<br>';

			} else {
				$body .= '<p style="margin-top:0px; margin-bottom:10px">'
					.	'Remittance coupons were included with the report.  If they are '
					.	'unavailable, you can '
					.	'<a href="' . $thissite . '/software/adiLinkHandler.php?id=' . $code
					.	'" target="_blank">view/download</a> a copy of the report.</p>'
					.	'<p style="margin-top:0px; margin-bottom:10px">Please include a copy of the '
					.	'Warranty Deed with your payment.</p>'
					.	'If you believe these payments have already been made, please contact:<br>';
			}

			$body .= '<p style="margin-left:20px; margin-top:3px; margin-bottom:0">' . $cam_primary_name . '</p>'
				   . '<p style="margin-left:20px; margin-top:0; margin-bottom:0">' . $cam_primary_phone . '</p>'
				   . '<p style="margin-left:20px; margin-top:0; margin-bottom:20px">' . $cam_primary_email . '</p>';

			$body .= "If the sale did not go through, please "
				   . '<a href="mailto:' . $cam_primary_email . '?subject=Order ' . $ord_number . ' Is Not Closing'
				   . '&body=From:%0d%0a%0d%0a'
				   . 'Dear ' . $cam_alias . ":%0d%0a%0d%0aWe have determined that Order Number "
				   . $ord_number . ' is not going to close.%0d%0a%0d%0a'
				   . "Please cancel this order.%0d%0a%0d%0aThank you!"
				   . '">email management</a> so that we can adjust our records.';

			$body .= '<br><br>Thank you for your prompt attention to this matter.<br><br>'
				   . 'Sincerely,'
				   . '<p style="margin-top:5px; margin-bottom:10px; font-size:larger; color:rgb(#a00000); font-weight:bold">' . $camname .'</p>';

			break;
	}

	if ($type == "Esc" || $type == "Rem") {
		$code = LinkEncrypt($ord_id, 'info');
		$body .= "<p>You can view this order's information" . ' by clicking '
				. '<a href="' . $thissite . '/software/adiLinkHandler.php?id=' . $code
				. '" target="_blank">HERE</a>.<p>';

		$body .=  'If you believe that this payment has already been made, ';
		if ($type == "Esc") {
			$body .= "you have a new closing date and require an updated payoff, ";
		}
		$body .= 'or have any other questions relating to '
				. 'this order, please contact:';

		$body  .= '<table style="border-style:none; border-spacing:1px; margin-top:0px; margin-left:20px">'
				. '<tr><td>' . $cam_primary_name . '</td></tr>'
				. '<tr><td>' . $cam_name . '</td></tr>'
				. '<tr><td>' . $cam_addr . '</td></tr>'
				. '<tr><td>' . $cam_city . ', ' . $cam_state . '  ' . $cam_zip . '</td></tr>'
				. '<tr><td>' . $cam_primary_phone . '</td></tr>'
				. '<tr><td><a href="mailto:' . $cam_primary_email . '">'
					. $cam_primary_email . '</a></td></tr>'
				. '</table><br>';

		$body .= '<p>Thank you,</p>'
				. '<p style="color:#3300CC"><b>Escrow Customer Service</b></p>';
	}

	$body .= '</div><br>';
	$body .= '<p style="background-color:#F0FFFF; font-size:80%; text-align:center">'
		   . '<br>For technical support for our web site, '
		   . 'please call our Tech Support voice message line at (877) 278-5188 '
		   . 'or email us at '
		   . '<a href="mailto:support@resaledocpro.com?subject=Order%20Number%20'
		   . $ord_number . '">support@resaledocpro.com</a>.'
		   . '<br>Be sure to include your order number, '
		   . $ord_number . ', in your message.<br><br>';

	$body .= 'This is an automated email generated '
		   . date('D, M j, Y g:i a T', time()) . ' by ResaleDocPro'
		   . '<br><br><br></p>';

	// Don't allow test emails to go to recipient!
	if ($cam_cc_mode == "Test") {
		$subj = "Testing " . $id . ": " . $subj;

		foreach($to as $eml => $ename) {
			if (stripos($eml, "resaledocpro.com") === false) unset($to[$eml]);
		}
		if (count($to) == 0) $to["bruce@resaledocpro.com"] = "Bruce Springthorpe (ResaleDocPro)";
		foreach($cc as $eml => $ename) {
			if (stripos($eml, "resaledocpro.com") === false) {
				unset($cc[$eml]);
			}
		}
		foreach($cc as $eml =>$ename) {
			if (array_key_exists($eml, $to)) unset($cc[$eml]);
		}
	}

	// Prepare From: and ReplyTo addresses.
	$replyTo = array("escrowservices@cwdgroup.com" => "CWD Escrow Services");
	$sentBy = array("escrowservices@cwdgroup.com" => "CWD Escrow Services");

	// Importance/Priority.
	if ($type == "Rem" || $type == "Admin") {
		$mailPriority = 1;
	} elseif ($pastdue) {
		$mailPriority = 1;
	} else {
		$mailPriority = 3;
	}

	// Body Type
	$bodyType = "text/html";

/* OLD MAILER LOGIC

	// Create the message
	$message = Swift_Message::newInstance()

	  // Give the message a subject
	  ->setSubject($subj)

	  // Set the From address with an associative array
	  ->setFrom($sentBy)

	  // Set the Sender address.
	  ->setSender(array('emails@resaledocpro.com'))

	  // Set bounce notification.
	  ->setReturnPath('support@resaledocpro.com')

	  // Set the Reply To address with an associative array.
	  ->setReplyTo($replyTo)

	  // Set the To addresses with an associative array
	  ->setTo($to)

	  // Set the Cc addresses with an associative array  (See below.)
//	  ->setCc($cc)

	  // Priority
	  ->setPriority($mailPriority)

	  // Give it a body
	  ->setBody($body, $bodyType)

	  // And optionally an alternative body
//	  ->addPart('<q>Here is the message itself</q>', 'text/html')
	  ;

	if (count($cc) > 0) $message->setCC($cc);

// Setup the transport and mailer
 
	$transport = new Swift_SmtpTransport('127.0.0.1', 25);
	$mailer = Swift_Mailer::newInstance($transport);

	// send the message
	$msgsent = false;
	$emailErr = '';
	try {
		$msgsent = $mailer->send($message);
	} catch (Exception $e) {
		$emailErr = $e->getMessage();
		trigger_error('Email send failed: ' . $e->getMessage();
	}
	
	try {
		$msgsent = $mailer->send($message);
	} catch (Exception $e) {
		$err = $e->getMessage();
		trigger_error('Reminder Email send failed: ' . $e->getMessage());
	}
	
*/

// NEW MAILER LOGIC EFFECTIVE 2025
	$msgsent = false;
	//Create an instance; passing `true` enables exceptions
	$mail = new PHPMailer(true);
	try {
		//Server settings
		$mail->SMTPDebug = SMTP::DEBUG_OFF;                      	//No debug output
		$mail->isSMTP();                                            //Send using SMTP
		$mail->Host       = 'smtp.office365.com';                   //Set the SMTP server to send through
		$mail->SMTPAuth   = true;                                   //Enable SMTP authentication

		$mail->Username   = 'escrowservices@cwdgroup.com';          //SMTP username
		$mail->Password   = 'N.400010044141ay';     				//SMTP password
		$mail->setFrom('escrowservices@cwdgroup.com', 'Resale Doc Pro');
		$mail->addReplyTo('escrowsupport@cwdgroup.com', 'Support');

		$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;         //Enable implicit TLS encryption
		$mail->Port       = 587;                                    //TCP port to connect to; use 587 if you have 
		$mail->ContentType = 'text/html'; 							//Set to HTML text
		$mail->IsHTML(true);
		$mail->Priority		= $mailPriority;						//Set priority
		
		//Recipients
		foreach($to as $e => $n) {
			$mail->addAddress($e, $n);
		}
		foreach ($cc as $e => $n) {
			$mail->addCC($e, $n);
		}
/*
		foreach ($bcc as $e => $n) {
			$mail->addBCC($e, $n);
		}
*/	
	//	Reminder Emails don't have Attachments
	
	//Content
		$mail->Subject = $subj;
		$mail->Body    = $body;
		$mail->AltBody = KillHTML($body);			//Plain text for non-HTML mail clients

		$mail->send();
		$msgsent = true;
	} catch (Exception $e) {
		$emailErr = $mail->ErrorInfo;
		trigger_error("The Reminder email failed with error " . $emailErr);
	}

// END OF NEW Mailer

	if ($msgsent) {
		$err = "";
		$toStr = '';
		$ccStr = '';
		$suc = 'Y';
		foreach($to as $eml => $nam) {
			$toStr = $toStr . $eml . "; ";
		}
		foreach($cc as $eml => $nam) {
			$ccStr = $ccStr . $eml . "; ";
		}

		// Remove "view in browser" from body.
		$body = str_replace($viewStr, '<br>', $body);

		// Add HTML header to body.
		$hd =	'<!DOCTYPE HTML> '
			.	'<html lang="en">'
			.	'<head>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1">
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">


 '
			.	'<meta http-equiv="Content-Type" content="text/html; charset=utf-8" /> '
			.	'<title>Email From CWD Escrow Dept.</title> '
			.	'</head>'
			.	'<br>To:&nbsp;&nbsp;' . $toStr;

		if ($ccStr > '') $hd .= '<br>Cc:&nbsp;&nbsp;' . $ccStr;

		$hd .=	'<br>Re:&nbsp;&nbsp;' . $subj
			.	'<br>';

		$body = $hd . $body;

		// Write the HTML to a file.
		$emailfilename = $type . str_pad($emailKey, 8, "0", STR_PAD_LEFT) . ".html";
		
		$emailfolder = $_SERVER['DOCUMENT_ROOT'] . '\\adi\\clients\\' . $cam_code 
			. "\\" . $ca_id . "\\emails";
		if (!is_dir($emailfolder)) mkdir($emailfolder, 0777, true);
		
		$emailfile = $emailfolder . "\\" . $emailfilename;

		$fh = fopen($emailfile, 'w');
		if (!$fh) {
			$err .= "Could not open email file " . $emailfile . "\\n"
				.	"Copy not saved.\\n";
		} elseif (!fwrite($fh, $body)) {
			$err .= "Could not save copy of email to " . $emailfile . "\\n";
		}
		fclose($fh);
	} else {
		$suc = 'N';
	}

	// Update the emails table even if email fails.
	$connE = ConnectDB();
	$sqlE = 'UPDATE emails SET '
			. 'email_success = "' . $suc . '", '
			. 'email_to = "' . trim(substr($toStr, 0, 127)) . '", '
			. 'email_cc = "' . trim(substr($ccStr, 0, 254)) . '"';
	if ($suc == 'Y') $sqlE .= ', email_file = "' . $emailfile . '"';
	$sqlE .= ' WHERE email_id = ' . $emailKey;
	$qryE = mysqli_query($connE, $sqlE);
	if (!$qryE) {
		$err .= "Failed when updating emails table.  Browser view will not work.\\n";
		trigger_error("Function EmailReminder(): Could not update emails table. "
			. "Error was " . mysqli_error($connE) . "  SQL was: " . $sqlE);
	}

	if (strlen($err) == 0) {
		$txt = "Success!";
	}

//trigger_error('var txt is ' . $txt);

	if (!$txt == "Success!") $note = "(Email failed.)";
	else $note = "";

	$sqlE = 'INSERT INTO orders_history '
		.	'( hist_ord_id, hist_time, hist_action, hist_user, hist_note, hist_email_id )'
		.	' VALUES ( '
		.	$ord_id . ', '
		.	"'" . date('Y-m-d H:i:s', time()) . "', ";

	if ($type == "Esc") 		$sqlE .= '"Escrow Reminder", ';
	elseif ($type == "Admin") 	$sqlE .= '"Closing Reminder", ';
	else 						$sqlE .= '"Payment Reminder", ';

	$sqlE .= '"' . $_SESSION['sn_user_name'] . '", '
		.	'"' . $note . '", ' . $emailKey . " )";

	$qryE = mysqli_query($connE, $sqlE);
	if (!$qryE) {
		$err .= "Could not update history record.\\n";
		trigger_error("Function SendReminder(): Email sent but failed to update history record:  "
			. mysqli_error($connE) . "  SQL: " . $sqlE);

		if ($txt > '') $txt .= " ";
		$txt .= "Could not add history record.";
	}

	mysqli_close($connE);

	if ($txt != "Success!") $txt .= "\n\nThe email failed.";
	return $txt;
}  // end of function

?>
