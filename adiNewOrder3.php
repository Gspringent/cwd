<?php
include_once("adiInclude.php");
SessionSet(false, "adiNewOrder3");

/*			
	This page allows the user to select options and enter required info.  
	When saved, charges are recomputed.
	Product, Addendum and Lender IDs should already be in data from
	  selections made on previous pages.
	If Requestor or Buyer phone or email is changed, page must be re-submitted
	  to see if they are blocked. This should probably be changed to use
	  an AJAX routine to verify, but has to be developed.
	If ord_3rd_party_pmt is NOT selected, the ord_payor_xx fields are blanked and
	  and they are hidden.
	If it IS selected, entry of those fields are shown and required.

	08/06/2024 - Corrected bug in special pricing query.
*/

function FullName($sal="", $first="", $middle="", $last="", $gen="") 
{
	$name = trim($sal . " " . $first);
	$name = trim($name . " " . $middle);
	$name = trim($name . " " . $last);
	if ($gen > '') $name .= ", " . $gen;
	return $name;
}

function SetFocus($fld='')
{ 
	global $focus_ctl;
	if (strlen($focus_ctl) == 0) $focus_ctl = $fld;
}

if (!isset($_SESSION['sn_user_id']) || !$_SESSION['sn_user_id'] > 0) {
	$txt = "Your session has expired. Please close your browser and log back in to continue.";
	session_write_close();
	header("Location:adiLogout.php?err=" . urlencode($txt));
	exit();
}

if (!isset($_SESSION['sn_order']) || $_SESSION['sn_order'] != -1) {			
	$txt = "You reached NewOrder3 in error. Please close your browser and log back in to continue.";
	session_write_close();
	header("Location:adiLogout.php?err=" . urlencode($txt));
	exit();
}

// Get/Set session vars.
$un		= $_SESSION['sn_user_id'];
$ut 	= $_SESSION['sn_user_type'];
$ur		= $_SESSION['sn_user_rel'];

// in case they are coming back to complete.
$_SESSION['sn_new_order'] = "Y";
$_SESSION['sn_order'] = -1;

// This allows us or Client to complete an unfinished order for a customer. 
if (isset($_SESSION['sn_new_order_user'])) {
	if (strlen($_SESSION['sn_new_order_user']) > 0 && $_SESSION['sn_new_order_user'] > 0) {
		$user = $_SESSION['sn_new_order_user'];
	} else {
		$user = $un;
	}
} else {
	$user = $un;
}

$ord_entered_by = $user;

// initialize all fields to prevent logging of error when no order found.
// utility
$err	= '';
$msg	= '';
$lnk	= '';
$price  = 0;
$rqstr_msg  = '';
$closed_msg = '';

$aryPayment  = array();
$aryPmtFees  = array();
$txtPmtFees	 = '';
$aryPmtRqstr = array();
$txtPmtRqstr = '';
$focus_ctl 	 = NullPost('focus_ctl');

if (isset($_POST['action'])) {
	$action = $_POST['action'];
	$newload = false;
} else {
	$action = '';
	$newload = true;
}
	
$conn = ConnectDB();

// lender
$lender_form	= '';
$lender_name 	= '';
$lender_file 	= '';
$uploads_bank	= '';
$viewpath		= '';

// addendum
$adden_name		= '';

//products data
$prod_ship_priority = 0;
$prod_ship_express 	= 0;
$prod_ship_2nd_day 	= 0;
$prod_ship_next_day	= 0;
$prod_escrow_number = 'N';
$prod_closing_date 	= 'N';
$prod_buyer_info 	= 'N';
$prod_buyer_agent_allow = 'Y';
$prod_seller_info 	= 'N';
$prod_reg_days		= 10;
$prod_reg_text		= '';
$prod_rush_days		= 3;
$prod_rush_text		= '';

// cam
$cam_3rd_party_payments	= "Y";
$cam_collect_unclosed 	= "N";
$cam_reg_service_text	= "";
$camname				= "";

// ca
$assnname				= "";
$ca_inspections_enable  = "N";

$old_rqstr_email		= NullPost('old_rqstr_email');

// Payment method blocking flags.  These are set below with every page load.
$blocked_cc_rqstr		= 'N';
$blocked_cc_payor		= 'N';
$blocked_esc_rqstr		= 'N';
$blocked_esc_payor		= 'N';
	
// orders record
$ord_entered_by			= NullPost('ord_entered_by');
$ord_cam 				= NullPost('ord_cam', -1);
$ord_ca 				= NullPost('ord_ca', -1);
$ord_home 				= NullPost('ord_home', -1);
$ord_home_acct 			= NullPost('ord_home_acct');
$ord_home_owner 		= NullPost('ord_home_owner');
$ord_home_house 		= NullPost('ord_home_house');
$ord_home_street 		= NullPost('ord_home_street');
$ord_home_unit 			= NullPost('ord_home_unit');
$ord_home_city 			= NullPost('ord_home_city');
$ord_home_state 		= NullPost('ord_home_state');
$ord_home_zip 			= NullPost('ord_home_zip');
$ord_home_blocked 		= NullPost('ord_home_blocked', "N");
$ord_prod_id 			= NullPost('ord_prod_id', -1);
$ord_report_type 		= NullPost('ord_report_type');
$ord_report_form 		= NullPost('ord_report_form');
$ord_adden_id 			= NullPost('ord_adden_id', -1);
$ord_lender_id 			= NullPost('ord_lender_id', -1);
$ord_update_for 		= NullPost('ord_update_for');
$ord_transfer			= NullPost('ord_transfer', "Y");
$ord_status_next		= NullPost('ord_status_next');

// Check boxes
$ord_inspect 			= CheckBoxPost('ord_inspect');
$ord_rush				= CheckBoxPost('ord_rush');
$ord_print				= CheckBoxPost('ord_print');
$ord_3rd_party_pmt		= CheckBoxPost('ord_3rd_party_pmt');
$ord_3rd_party_ship		= CheckBoxPost('ord_3rd_party_print');

$ord_rqstr_id			= NullPost('ord_rqstr_id', -1);
$ord_rqstr_name 		= NullPost('ord_rqstr_name');
$ord_rqstr_company 		= NullPost('ord_rqstr_company');
$ord_rqstr_addr			= NullPost('ord_rqstr_addr');
$rqstr_city				= NullPost('rqstr_city');
$rqstr_state			= NullPost('rqstr_state');
$rqstr_zip				= NullPost('rqstr_zip');
$ord_rqstr_phone 		= NullPost('ord_rqstr_phone');
$ord_rqstr_email 		= NullPost('ord_rqstr_email');
$ord_rqstr_rel			= NullPost('ord_rqstr_rel', '(Select)');

$ord_payment_method 	= NullPost('ord_payment_method', "Credit Card");
$ord_payor_name 		= NullPost('ord_payor_name');
$ord_payor_company 		= NullPost('ord_payor_company');
$ord_payor_phone 		= NullPost('ord_payor_phone');
$ord_payor_email 		= NullPost('ord_payor_email');
$payor_relationship		= NullPost('payor_relationship');

$ord_ship_method 		= NullPost('ord_ship_method', "Email");
$ord_ship_name 			= NullPost('ord_ship_name');
$ord_ship_company 		= NullPost('ord_ship_company');
$ord_ship_extra			= NullPost('ord_ship_extra');
$ord_ship_addr 			= NullPost('ord_ship_addr');
$ord_ship_city 			= NullPost('ord_ship_city');
$ord_ship_state 		= NullPost('ord_ship_state', '??');
$ord_ship_zip 			= NullPost('ord_ship_zip');
$ord_ship_phone 		= NullPost('ord_ship_phone');
$ord_ship_email 		= NullPost('ord_ship_email');

$ord_buyer_name 		= NullPost('ord_buyer_name');
$ord_buyer_phone 		= NullPost('ord_buyer_phone');
$ord_buyer_email 		= NullPost('ord_buyer_email');
$buyer_type				= "Buyer(s)";

$ord_fee_report			= NullPost('ord_fee_report', 0);
$ord_fee_lender			= NullPost('ord_fee_lender', 0);
$ord_fee_inspection		= NullPost('ord_fee_inspection', 0);
$ord_fee_rush			= NullPost('ord_fee_rush', 0);
$ord_fee_printing		= NullPost('ord_fee_printing', 0);

$ord_addl_emails 		= NullPost('ord_addl_emails');
$ord_escrow_num 		= NullPost('ord_escrow_num');
$ord_closing_date 		= NullPost('ord_closing_date');
$ord_seller_name		= NullPost('ord_seller_name');
$ord_notes 				= NullPost('ord_notes');

// Utility
$shipoption				= NullPost('shipoption', "Priority Mail");
$PMCSlip	 			= NullPost('PMCSlip');

// NOTE: ord_entered_by contains the user_id of the person ENTERING the order.
//		 Field ord_rqstr_id is now only used for the requestor.
	
if ($newload) {

	$sql = "SELECT orders_temp.*, user_id AS test_id, "
		.	"user_relationship AS test_rel, cam_alias "
		.	"FROM orders_temp "
		.	"LEFT JOIN users ON ord_rqstr_email = user_email "
		.	"INNER JOIN cam ON ord_cam = cam_id "
		.	"WHERE ord_entered_by = " . $user;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to retrieve order info.  Please try completing your order later.  If the "
			 . "problem persists, contact Tech Support.";
		trigger_error("Failed retrieving temp order record:\n  Error: " . mysqli_error($conn) 
			. "\n  SQL: " . $sql . "\n");
			 
	} elseif (mysqli_num_rows($qry) == 0) {
		trigger_error("No incomplete order information found for user " . $user);
		$err = "No incomplete order information found. Please begin a new order.";
		mysqli_free_result($qry);
		
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);

		if (strlen($ord_rqstr_csz) > 0) {
			$rqstr_city = '';
			$rqstr_state = '??';
			$rqstr_zip = '';
			$addr = str_replace(',', '', $ord_rqstr_csz);
			$a = explode(' ', $addr);
			$elements = count($a);
			if ($elements > 1) {
				for($x = $elements -1; $x > -1; $x--) {
					if (strlen($rqstr_zip) == 0 && (strlen($a[$x]) == 5 || strlen($a[$x]) == 10)) {
						$rqstr_zip = $a[$x];
					} elseif (strlen($a[$x]) == 2 && $a[$x] == strtoupper($a[$x])) {
						$rqstr_state = $a[$x];
					} else {
						$rqstr_city = $a[$x] . ' ' . $rqstr_city;
					}
				}
				$rqstr_city = trim($rqstr_city);
			} // end of multiple elements
		} // end of csz > ''
		
		// Initialize fields in order record based upon settings in product record.
		// Only clear if product doesn't allow.  This is to accomodate a change
		//	to the report type after having already been on this page.
		
		if ($ord_ship_method == "Email") $shipoption = "Priority Mail";
		else $shipoption = $ord_ship_method;

		// If update order, get the previous order's emails and remove them 
		//  from the current CC: in case they are there.		
		if ($ord_update_for > '') {
			$orig_rqstr_email = '';
			$orig_payor_email = '';
			$orig_ship_email = '';
			$orig_buyer_email = '';
			// get the requestor email from the original order.
			$sql = 'SELECT ord_rqstr_email AS orig_rqstr_email, '
				.	'ord_payor_email AS orig_payor_email, '
				.	'ord_ship_email AS orig_ship_email, '
				.	'ord_buyer_email AS orig_buyer_email '
				.	'FROM orders WHERE ord_number = "' . $ord_update_for . '"';
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				// silent to user, but post to log
				trigger_error("Failed when retrieving original order's emails:\n"
					. "  Error: " . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
			} else {
				if (mysqli_num_rows($qry) == 0) {
					trigger_error("No original order record returned for " . $ord_update_for
						. "\n  SQL: " . $sql . "\n");
				} else {
					$row = mysqli_fetch_assoc($qry);
					extract($row);
				}
				mysqli_free_result($qry);
			} // end of good query
		
			// remove all current & previous order emails from cc: emails.
			if ($ord_rqstr_email > '') 
				$ord_addl_emails = str_replace($ord_rqstr_email, "", $ord_addl_emails);
			if ($orig_rqstr_email > '') 
				$ord_addl_emails = str_replace($orig_rqstr_email, "", $ord_addl_emails);
			if ($ord_payor_email > '') 
				$ord_addl_emails = str_replace($ord_payor_email, "", $ord_addl_emails);
			if ($orig_payor_email > '') 
				$ord_addl_emails = str_replace($orig_payor_email, "", $ord_addl_emails);
			if ($ord_ship_email > '') 
				$ord_addl_emails = str_replace($ord_ship_email, "", $ord_addl_emails);
			if ($orig_ship_email > '') 
				$ord_addl_emails = str_replace($orig_ship_email, "", $ord_addl_emails);
			if ($ord_buyer_email > '') 
				$ord_addl_emails = str_replace($ord_buyer_email, "", $ord_addl_emails);
			if ($orig_buyer_email > '') 
				$ord_addl_emails = str_replace($orig_buyer_email, "", $ord_addl_emails);
				
			$ord_addl_emails = str_replace("; ;",";",$ord_addl_emails);
			$ord_addl_emails = str_replace(";;",";",$ord_addl_emails);
			$ord_addl_email = trim($ord_addl_emails);
			$ord_addl_emails = trim(";", $ord_addl_emails);
			$ord_addl_email = trim($ord_addl_emails);
			$ord_addl_emails = trim(";", $ord_addl_emails);
		 	
		 	if ($orig_rqstr_email != $ord_rqstr_email) {
		 		$ord_addl_emails = $orig_rqstr_email . ";" . $ord_addl_emails;
		 	}
		} // end of this is an update

		if ($ord_report_type == "Disclosure") {
			$ord_transfer = 'Y';
		} elseif ($ord_report_type == "ACCert" && $ord_cam == 12) {
			$ord_transfer = 'N';
		}
	} // end of good order info found
} // end of initial load

if ($err == '') {
// Validate critical fields
	if (!$ord_cam > 0 || !$ord_ca > 0) {
		mysqli_close($conn);
		session_write_close();
		header("Location:adiNewOrder1.php");
		exit();
	}
	if (!$ord_prod_id > 0) {
		mysqli_close($conn);
		session_write_close();
		header("Location:adiNewOrder2.php");
		exit();
	}
}

if ($err == '' && !$newload && strlen($ord_rqstr_email) > 0 
		&& $ord_rqstr_email != $old_rqstr_email) {
	// verify domain of the new email
	if (!validEmail($ord_rqstr_email, "NewOrder3-Rqstr")) {
		$msg .= "\\nThe Requestor's email is not valid. Reason: "
			. $_SESSION['sn_error'] . "\\n";
		$_SESSION['sn_error'] = '';
		$ord_rqstr_email = '';
		$action = '';
	
	} else {
		// see if requestor is registered
		$sql = 'SELECT * FROM users WHERE user_email = "' . $ord_rqstr_email . '"';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = 'Unable to verify the Requestor information. Please advise Tech Support.';
			trigger_error("Query for Requestor data failed:\n  Err: " . mysqli_error($conn)
				. "\n  SQL: " . $sql . "\n");
				
		} elseif (mysqli_num_rows($qry) == 0) {
			// requestor is not a user - clear the fields.
			$msg .= "\\nThis email is not a registered user. Please complete their info.\\n";
			mysqli_free_result($qry);
			$ord_rqstr_id = -1;
			$action = '';
			$blocked_esc_rqstr = 'N';
			$blocked_cc_rqstr = 'N';
			$ord_rqstr_id = -1;
			$ord_rqstr_name = '';
			$ord_rqstr_company = '';
			$ord_rqstr_addr = '';
			$rqstr_city = '';
			$rqstr_state = '??';
			$rqstr_zip = '';
			$ord_rqstr_phone = '';
			$ord_rqstr_rel = "(Select)";
			$focus_ctl = "ord_rqstr_name";
				
		} else {
			// email is for user
			$row = mysqli_fetch_assoc($qry);
			$rqstr_type			= $row['user_type'];
			if ($rqstr_type != 'Public User') {
				$msg .= "\\nThis person is a ResaleDocPro or Client employee. They cannot be "
					. "a requestor for a order.  Please enter the email of someone else.\\n";
				$action = '';
				$rqstr_status = '';
				$ord_rqstr_email = '';
				$ord_rqstr_id = -1;
				$blocked_esc_rqstr = 'N';
				$blocked_cc_rqstr = 'N';
				$ord_rqstr_id = -1;
				$ord_rqstr_name = '';
				$ord_rqstr_company = '';
				$ord_rqstr_addr = '';
				$rqstr_city = '';
				$rqstr_state = '??';
				$rqstr_zip = '';
				$ord_rqstr_phone = '';
				$ord_rqstr_rel = "(Select)";
				$focus_ctl = 'ord_rqstr_email';
				
			} else {
				$ord_rqstr_id		= $row['user_id'];
				$ord_rqstr_rel 		= $row['user_relationship'];
				$rqstr_status 	 	= $row['user_status'];
				
				$ord_rqstr_name 	= $row['user_sal'] . ' ' . $row['user_first'];
				$ord_rqstr_name		= trim($ord_rqstr_name);
				$ord_rqstr_name .= ' ' . $row['user_middle'];
				$ord_rqstr_name		= trim($ord_rqstr_name);
				$ord_rqstr_name .= ' ' . $row['user_last'];
				$ord_rqstr_name		= trim($ord_rqstr_name);
				if ($row['user_gen'] > '') $ord_rqstr_name .= ", " . $row['user_gen'];
				
				$ord_rqstr_company	= $row['user_company'];
				$ord_rqstr_addr		= $row['user_address'];
				$rqstr_city 		= $row['user_city'];
				$rqstr_state		= $row['user_state'];
				$rqstr_zip			= $row['user_zip'];
				$ord_rqstr_phone	= $row['user_phone_pri'];
			} // end of user is Public User
			
			unset($row);
			mysqli_free_result($qry);
			
			if ($rqstr_status == "D") {
				$msg .= "\\nThe user account for this person is no longer active. "
					. "Please verify all of the requestor's information to be sure that "
					. "it is still current.\\n"
					. "This user may only access the order by using the links in our emails.\\n";
			} // end of status tests
		} // end of row returned
	} // end of email is valid
} // end of no errors and rqstr email change.

/*
	DO NOT load old_rqstr_email with ord_rqstr_email until after blocking tests.
*/
// Verify payor email.
if ($err == '' && strlen($ord_payor_email) > 0) {
	if (!validEmail($ord_payor_email, "NewOrder3-Payor")) {
		if ($ord_payment_method == "At Closing") $t = "\\nThe Billing";
		else $t = "\\nThe Cardholder's";
		$msg .= $t . " email is not valid. Reason: "
			. $_SESSION['sn_error'] . "\\n";
		$_SESSION['sn_error'] = '';
		$action = '';
		$blocked_esc_payor = 'N';
		$blocked_cc_payor = 'N';
		$payor_relationship = '';
		$ord_payor_email = '';
		$ord_payor_name = '';
		$ord_payor_company = '';
		$ord_payor_phone = '';
		$focus_ctl = "ord_payor_email";
	}
}

if (strlen($rqstr_state) == 0 || $rqstr_state == "--") $rqstr_state = "??";

$NV_Resale = $ord_home_state == "NV" && $ord_report_type = "Disclosure";

// Get the supplemental data.
// Get other data.
if ($err == '') {
	$sql = "SELECT * FROM cam WHERE cam_id = " . $ord_cam;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed retrieving client info for new order entered by " 
			. $ord_entered_by . ":\n  " 
			 . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		$err = "Unable to retrieve needed info.  Please try completing your order later. "
			 . "If the problem persists, contact Tech Support at (877) 278-5188.";
		$camname = "ERROR";
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		$camname = HTMLPrep($cam_name);
		mysqli_free_result($qry);
	}
}

if ($err == '') {
	$sql = "SELECT ca_name, ca_inspections_enable FROM ca1 WHERE ca_id = " . $ord_ca;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed retrieving association info for new order entered by " 
			. $ord_entered_by . ":\n  " 
			 . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		$err = "Unable to retrieve needed info.  Please try completing your order later. "
			 . "If the problem persists, contact Tech Support at (877) 278-5188.";
		$assnname = "ERROR";
		$ca_inspections_enable = '';
		
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		$assnname = HTMLPrep($ca_name);
		mysqli_free_result($qry);
	}
}

if ($err == '') {
	$sql = "SELECT * FROM products WHERE prod_id = " . $ord_prod_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed retrieving product info for new order entered by " 
			. $ord_entered_by . ":\n  " 
			 . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		$err = "Unable to retrieve needed info.  Please try completing your order later. "
			 . "If the problem persists, contact Tech Support at (877) 278-5188.";
			 
	} elseif (mysqli_num_rows($qry) == 0) {
		trigger_error("No product info returned for product ID " . $ord_prod_id 
			. " for new order being entered by user " . $user . ".");
		$err = "Unable to retrieve needed info.  Please try completing your order later. "
			 . "If the problem persists, contact Tech Support at (877) 278-5188.";
		mysqli_free_result($qry);		
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
		
		// buyer required fields
		switch ($prod_buyer_info) {
			case 'R':
				$buyer_name_reqd = 'Y';
				$buyer_email_reqd = 'N';
				$buyer_phone_reqd = 'N';
				break;
			case 'E':
				$buyer_name_reqd = 'Y';
				$buyer_email_reqd = 'Y';
				$buyer_phone_reqd = 'N';
				break;
			case 'P':
				$buyer_name_reqd = 'Y';
				$buyer_email_reqd = 'Y';
				$buyer_phone_reqd = 'Y';
				break;
			default:
				$buyer_name_reqd = 'N';
				$buyer_email_reqd = 'N';
				$buyer_phone_reqd = 'N';
				break;
		} // end of switch
	}
}

if ($newload) {
	// Check for office closed dates
	$sql = 'SELECT * FROM cam_holidays '
		.	'WHERE holiday_cam = ' . $ord_cam
		.	' AND NOT DATE(NOW()) > holiday_last'
		.	' AND DATE_SUB(holiday_first, INTERVAL ' . $prod_reg_days . ' DAY) <= DATE(NOW()) '
		.	'ORDER BY holiday_first';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Query for office closed dates failed:\r\n  Err: "
			. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
	} elseif (mysqli_num_rows($qry) == 0) {
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
		$reg_days = $prod_reg_days + 1;
		$rush_days = $prod_rush_days + 1;
		$reg_time = strtotime($holiday_first . " - " . $reg_days . " day");
		$rush_date = strtotime($holiday_first . " - " . $rush_days . " day");
		$now = strtotime(date('Y-m-d', time()));
		
		if (time() > strtotime($holiday_first)) {
			// during holiday
			$closed_msg = $cam_alias . " is currently closed for " . $holiday_text 
				. ". Your order will not be considered as 'received' until they return "
				. 'to work on ' . date("l, M. jS", strtotime($holiday_last . " + 1 day"))
				. ".";
		} else { 
			// before holiday
			$closed_msg = $cam_alias . " will be closed for " . $holiday_text 
				. ' from ' . date("l, M. jS", strtotime($holiday_first)) . " through " 
				. date("l, M. jS", strtotime($holiday_last)) . ".\\n";
			
			if ($prod_rush_offer == "N") {
				if ($reg_time < $now) {
					$closed_msg .= "This order will not be processed until after they return to the office.";
				}
			} else {
				if ($rush_date < $now) {
					$closed_msg .= "Your order, even if rush processing is requested, will not be "
						. "processed until after they return to the office.";
				} else {
					$closed_msg .= "To receive your order prior to their offices closing you should "
						. "select 'rush' processing.";
				}
			} // end of rush is offered
		} // end of before holiday
	} // end of good holidays query
} // end of is new load.
			
// Make adjustments needed due to retrieved info.

if ($err == '') {
	if ($prod_rush_offer == "N") {
		$ord_rush = "N";
	}
	
	// For updates, adjust settings for inspections.
	if (strlen($ord_update_for) > 0) {
		$cam_inspections_force == 'N';
		if ($prod_inspections_enable != "N") $prod_inspections_enable = 'Y';
	}	
	if ($prod_inspections_enable == "N") {
		$ord_inspect = "N";
	} elseif ($prod_inspections_enable == "Y") {
		// leave current optional setting (Y or N)
	} else {
		$ord_inspect = "Y";
	}
	
	if ($prod_hardcopy_offer == "N") {
		$ord_print = "N";
		$ord_ship_method = "Email";
		$ord_ship_name = "";
		$ord_ship_company = "";
		$ord_ship_extra = "";
		$ord_ship_addr = "";
		$ord_ship_city = "";
		$ord_ship_state = "";
		$ord_ship_zip = "";
		$ord_ship_country = "";
		$ord_ship_email = "";
		$ord_ship_phone = "";
	}
	
	// Lender reports force certain settings.
	if ($ord_report_type == "Lender") {
		$lender = true;
		// seller info is required if refi.
		if ($ord_transfer == 'N') $prod_seller_info = "R";
		else $prod_seller_info = "N";
		$buyer_type = "Borrower(s)";
//		$prod_closing_date = "N";
		$prod_escrow_number = "R";
		$prod_buyer_agent_allow = "N";
	} else {
		$lender = false;
		$buyer_type = "Buyer(s)";
	}

	if ($ord_report_type == "Escrow") {
		$prod_seller_info = "R";
	}

	if ($prod_buyer_info == "N") {
		$ord_buyer_name = "";
		$ord_buyer_phone = "";
		$ord_buyer_email = "";
	}

	if ($prod_seller_info == "N") {
		$ord_seller_name = "";
	} elseif (strlen($ord_seller_name) == 0) {
		$n = $ord_home_owner;
		if ($n == strtoupper($n)) {
			$n = strtolower($n);
			$n = ucwords(($n));
		}
		$ord_seller_name = $n;
	}

	if ($prod_closing_date == "N") {
		$ord_closing_date = "";
	}
	if ($prod_escrow_number == "N") {
		$ord_escrow_num = "";
	}
} // end of make adjustments to retrieved info.

if ($err == '' && ($ord_report_type == "CAInfo" || $ord_report_type == "Occupancy")) {
	// Credit Card payment and delivery via email are required.
	$prod_rush_offer = "N";
	$prod_FPO_payment_methods = "Credit Card";
	$prod_SPO_payment_methods = "Credit Card";
	$prod_inspections_enable = "N";
	$cam_3rd_party_payments = "N";
	$ord_rush = "N";
	$prod_rush_offer = "N";
	$ord_payment_method = "Credit Card";
	$ord_ship_method = "Email";
	$ord_transfer = "N";
	$blocked_esc_payor = 'N';
	$blocked_cc_payor = 'N';
	$payor_relationship = '';
	$ord_payor_email = '';
	$ord_payor_name = '';
	$ord_payor_company = '';
	$ord_payor_phone = '';
}

// If 3rd party pmts are not allowed, set 3rd to No.
if ($err == '' && $cam_3rd_party_payments == "N") $ord_3rd_party_pmt = "N";

// Get addendum info.
if ($err == '' && $ord_adden_id > -1) {
	$sql = "SELECT * FROM addendums WHERE adden_id = " . $ord_adden_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed retrieving addendum info for new order entered by " 
			. $ord_entered_by . ":\n  " 
			 . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		$err = "Unable to retrieve needed info.  Please try completing your order later. "
			 . "If the problem persists, contact Tech Support at (877) 278-5188.";
	} elseif (mysqli_num_rows($qry) == 0) {
		trigger_error("No addendum record returned for new order entered by " 
			. $ord_entered_by . ".\n  SQL: " . $sql . "\n");
		$err = "Unable to retrieve needed info.  Please try completing your order later. "
			 . "If the problem persists, contact Tech Support at (877) 278-5188.";
		mysqli_free_result($qry);		
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
	}
}

// Get lender form info.	
if ($err == '' && $ord_lender_id > -1) {
	if ($ord_lender_id == 0) {
		// manual form
		$sql = "SELECT * FROM lender_uploads "
			.	"WHERE uploads_user = " . $ord_entered_by 
			. 	" AND uploads_ord = -1";
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed retrieving manual lender form info for new order entered by " 
				. $ord_entered_by . ":\n  " 
				 . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
			$err = "Unable to retrieve needed info.  Please try completing your order later. "
				 . "If the problem persists, contact Tech Support at (877) 278-5188.";
		
		} else {
			$rows = mysqli_num_rows($qry);
			if ($rows == 0) {
				// there is no manual lender form record.  
				trigger_error("No manual lender form data found for new order "
					. "being entered by user " . $ut);
				$err = "Your order indicates that you need a manually-completed "
					. "custom lender form, but we cannot locate the data for the "
					. "uploaded form.  Please click <a href='adiNewOrder2a.php'>"
					. "Here</a> to return to complete that info.<br><br>";
				$ord_lender_id = -1;
				mysqli_free_result($qry);
			} elseif ($rows > 1) {
				// multiple records returned and shouldn't be.
				trigger_error("Multiple manual lender form records returned for "
					. "user " . $ord_entered_by);
				$err = "We found multiple manual forms uploaded for this new order, so we can't "
					. "continue. Please contact Tech Support at (877) 278-5188 for assistance.";
			} else {
				// only one record returned.
				$row = mysqli_fetch_assoc($qry);
				extract($row);
				mysqli_free_result($qry);
			}
		}
		
	} else {
		// automated form
		$sql = "SELECT * FROM lender_forms WHERE lender_id = " . $ord_lender_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed retrieving Automated Lender Form info for new order entered by " 
				. $ord_entered_by . ":\n  " 
				 . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
			$err = "Unable to retrieve needed info.  Please try completing your order later. "
				 . "If the problem persists, contact Tech Support at (877) 278-5188.";
		
		} elseif (mysqli_num_rows($qry) == 0) {
			$ord_lender_id = -1;
			mysqli_free_result($qry);
			$err = "Your order indicates that you selected a "
				. "Automated Lender Form, but we cannot locate the data for the "
				. "form.  Please click <a href='adiNewOrder2a.php'>"
				. "Here</a> to return select it again.<br><br>";
			
		} else {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
			mysqli_free_result($qry);
		}
	}
}

$pendingInspection = false;
$recentInspection = false;
$iDate = '';

// Build arrays for lists.
if ($err == '') {
	$shipary = explode("|", $cam_ship_methods);
	$aryShipping = array();
	
	foreach ($shipary as $ele) {
		switch ($ele) {
			case "Priority Mail":
				$aryShipping["Priority Mail"]	= $prod_ship_priority; break;
			case "Express Mail":
				$aryShipping["Express Mail"] 	= $prod_ship_express; break;
			case "Next Day Air":
				$aryShipping["Next Day Air"] 	= $prod_ship_next_day; break;
			case "2nd Day Air":
				$aryShipping["2nd Day Air"]		= $prod_ship_2nd_day; break;
			case "Office Pickup":
				$aryShipping["Office Pickup"]	= 0; break;
			default:
				$aryShipping[$ele]				= 0; break;
		}
	} // end of Shipping Methods for
	
	// Build the payment fee messages
	$aryPmtFees["At Closing"] 	= number_format($cam_upcharge_closing, 2);
	$aryPmtFees["Check"] 		= number_format($cam_upcharge_check, 2);
	$aryPmtFees["Money Order"] 	= number_format($cam_upcharge_moneyorder, 2);
	$aryPmtFees["Cash"] 		= number_format($cam_upcharge_cash, 2);
	foreach ($aryPmtFees as $idx => $txt) {
		if ($txt == "0.00") $aryPmtFees[$idx] = "(no additional fee)";
		else $aryPmtFees[$idx] = "($" . $txt . " fee)";
	}
	if ($cam_convenience_fee == "N") $txt = "(no additional fee)";
	else $txt = "(additional fee)";
	$aryPmtFees["Credit Card"] = $txt;
/*	
	if ($cam_convenience_fee == "N") $txt = "(no additional fee)";
	else $txt = "(additional fee)";
	$aryPmtFees["ACH"] = $txt;
*/	
	$aryPmtFees["(Select)"] 	= "Please select a payment method.";
	$aryPmtFees["(No Charge)"] 	= "(There is no fee for this report.)";

	// If base price of product is 0 and ALL 3 extra-charge options are zero,
	//	flag order as no charge.
	if ($ord_update_for > '') $price = $prod_update_retail;
	else $price = $prod_retail;
	
	if ($price == 0) {
		if ($ord_rush == 'N' && $ord_inspect == 'N' && $ord_print == 'N') {
			$ord_payment_method = "(No Charge)";
		} else {
			$ord_payment_method = "Credit Card";
		}  
	}
	
	// Build default array for payment options.
	if ($ut == "Public User") $payment_options = $prod_SPO_pmt_methods;
	else $payment_options = $prod_FPO_pmt_methods;
	$pmtary = explode("|", $payment_options);
	$aryPayment = array();
	
	if (count($pmtary) == 0) {
		trigger_error("No payment methods available for new order being entered by " 
			. $ord_entered_by . ":\n" 
			. " Product: " . $ord_prod . " CAM: " .	$ord_cam . " CA: " . $ord_ca . "\n");
		$err = "Unable to retrieve needed info.  Please try completing your "
			. " order later. If the problem persists, contact Tech Support "
			. "at (877) 278-5188.";
			
	} else {
		if ($ord_payment_method == "(No Charge)") {
			$aryPayment = array("(No Charge)" => "(No Charge)");
		} else {
			if (count($pmtary) > 1) $aryPayment["(Select)"] = "(Select)";
			foreach($pmtary as $t) {
				$aryPayment[$t] = $t;
			}
		} // end of not no charge
	} // end of payment methods found.
}

// Get blocking flags
// Return is blocked at closing, blocked credit card, reason
if ($err == '' && strlen($ord_rqstr_email) > 0) {
	$txt = Chargebacks("NewOrder3[Rqstr]", $ord_rqstr_email, $ord_rqstr_phone); 
	$b = explode("|", $txt);
	if ($b[0] == 'N')	$blocked_esc_rqstr = 'N'; else $blocked_esc_rqstr = 'Y';
	if ($b[1] == 'N')	$blocked_cc_rqstr = 'N';  else $blocked_cc_rqstr = 'Y';
	
	if ($ut != "Public User" && $ord_rqstr_email != $old_rqstr_email) {
		if ($b[2] == "Bad Domain" || $b[2] == "Temporary") {
			if ($b[2] == "Bad Domain") {
				$msg .= "\\nThat email domain is permanently blocked and may not be used for "
					. "the Requestor. Please enter an email with a different domain.\\n";
			} else {
				$msg .= "\\nWe do not allow 'temporary' email addresses. Please enter a different "
					. "email for the Requestor.\\n";
			}
			$action = '';
			$blocked_esc_rqstr = 'N';
			$blocked_cc_rqstr = 'N';
			$ord_rqstr_id = -1;
			$ord_rqstr_email = '';
			$old_rqstr_email = '';
			$ord_rqstr_name = '';
			$ord_rqstr_company = '';
			$ord_rqstr_addr = '';
			$rqstr_city = '';
			$rqstr_state = '??';
			$rqstr_zip = '';
			$ord_rqstr_phone = '';
			$ord_rqstr_rel = "(Select)";
			$focus_ctl = "ord_rqstr_email";
			
		} elseif ($ord_rqstr_email != $old_rqstr_email) {
			$bmsg = '';
			if ($blocked_cc_rqstr == 'Y') {
				$bmsg .= "\\nThe Requestor you have selected is not allowed to pay by credit card.";
				if ($ord_payment_method == "Credit Card" && $ord_3rd_party_pmt == 'N') {
					$bmsg .= " We have forced 3rd Party Payment.\\n";
					$ord_3rd_party_pmt = 'Y';
					$action = '';
				}
				
			} elseif ($blocked_esc_rqstr == 'Y') {
				$bmsg .= "\\nThe Requestor you have selected is not allowed to pay at closing.";
				if ($ord_payment_method == "At Closing") {
					$msg .= " Please enter someone else's email.\\n";
					$action = '';
					$blocked_esc_payor = 'N';
					$payor_relationship = '';
					$ord_payor_email = '';
					$ord_payor_name = '';
					$ord_payor_company = '';
					$ord_payor_phone = '';
					$focus_ctl = "ord_payor_email";
				}
			} // end of messages tests
			if (strlen($bmsg) > 0) {
				$bmsg .= "\\nShould the Requestor have questions, have them contact "
					. "us at (877) 278-5188.\\n";
				$msg .= $bmsg;
			}
		} // end of email changed		
	} // end of not public user
} // end of rqstr tests

if ($err == '' && strlen($ord_payor_email) > 0 && $ord_3rd_party_pmt == 'Y') {	
	$bad3rd = false;
	$txt = Chargebacks("NewOrder3[Agent]", $ord_payor_email, $ord_payor_phone);
	$b = explode("|", $txt);
	if ($b[0] == 'N')	$blocked_esc_payor = 'N'; else $blocked_esc_payor = 'Y';
	if ($b[1] == 'N')	$blocked_cc_payor = 'N'; else $blocked_cc_payor = 'Y';
	
	if ($b[2] == "Bad Domain" || $b[2] == "Temporary") {
		if ($b[2] == "Bad Domain") {
			$msg .= "\\nThat email address may not be used for the person making payment.\\n";
		} else {
			$msg .= "\\nWe do not allow 'temporary' email addresses. Please enter a "
				. "different email for the person making payment.\\n";
		}
		$bad3rd = true;
	
	} elseif ($ord_payment_method == "At Closing") {
		if ($payor_relationship > '' && $payor_relationship != "Attorney" 
				&& $payor_relationship != "Escrow / Title Company") {
			$msg .= "\\nOnly Attorneys and Title Companies are allowed to pay at closing. "
				. "Please choose someone else or change the method of payment.\\n";
			$bad3rd = true;
		} elseif ($blocked_esc_payor == 'Y') {
			$msg .= "\\nRegretfully, the person you selected is not allowed to pay at closing. "
				. "Please choose someone else or change the method of payment.\\n"
				. "Should that person have questions, have them contact us at (877) 278-5188.\\n";
			$bad3rd = true;
		}
		
	} elseif ($ord_payment_method == "Credit Card") {	
		if (strlen($ord_payor_email) > 0 && $ord_rqstr_email == $ord_payor_email) {
			$msg .= "\\nOne cannot be a Third Party payor for their own order. Please enter "
				. "a different email or uncheck Third Party Payment.\\n";
			$bad3rd = true;
		} elseif ($blocked_cc_payor == 'Y') {
			$msg .= "\\nUnfortunately, the person you selected is not allowed to pay by "
				. "credit card. "
				. "Please choose a different payment method or uncheck Third Party Payment.\\n"
				. "Should they have questions, have them contact us at (877) 278-5188.\\n"; 
			$bad3rd = true;
		}
	} // end of credit card
		
	if ($bad3rd) {
		$action = '';
		$blocked_esc_payor = 'N';
		$blocked_cc_payor = 'N';
		$payor_relationship = '';
		$ord_payor_email = '';
		$ord_payor_name = '';
		$ord_payor_company = '';
		$ord_payor_phone = '';
		$focus_ctl = "ord_payor_email";
		$bad3rd = false;
	} // end of bad payor
} // end of payor tests.

if ($err == '') $old_rqstr_email = $ord_rqstr_email;

if ($err == '') {
	// if rqstr is blocked, modify the select list text.
	if ($blocked_cc_rqstr == "Y") {
		$aryPayment['Credit Card'] = "3rd Party Credit Card";
		if (array_key_exists("Check", $aryPayment)) {
			$aryPayment['Check'] = "Cashier's Check";
		}
	}
	
	// Special for CWD association Parks North. Make At Closing available for demands
	//	and flag it as the default method.
	if ($ord_ca == 1765 && $ord_report_type == "Escrow") {
		if (!array_key_exists("At Closing", $aryPayment)) {
			$aryPayment['At Closing'] = "At Closing";
		}
		if ($ord_payment_method == '(Select)') $ord_payment_method = "At Closing";
	}
}

if (count($aryPayment) < 3) {
	// only a single payment option is available.
	// remove (Select) and force only option.
	unset($aryPayment["(Select)"]);
	foreach ($aryPayment as $i => $t) {
		$ord_payment_method = $i;
	}
}

if ($err == '') {	
	// Format home address for display.
	$addr = trim($ord_home_house . " " . $ord_home_street);
	if ($ord_home_unit > '') $addr .= " #" . $ord_home_unit;
	if ($ord_home_city > '') $csz = $ord_home_city . ", ";
	else $csz = '';
	$csz .= $ord_home_state;
	$csz = trim($csz . "  " . $ord_home_zip);
	
	// Format product name for display.
	if ($ord_lender_id < 0)			$txt = '';
	elseif ($ord_lender_id == 0) 	$txt = "Manual";
	else 							$txt = "Automated";
	if ($lender) {
		$report_name = "Standard Lender Report";
		if ($ord_lender_id == 0) {
			$report_name .= " with Manually-Completed Form for " . $uploads_bank;
		} elseif ($ord_lender_id > 0) $report_name .= " with " . $lender_form 
			. ' Automated Lender Form';
	} else {
		$report_name = 
	  BuildProductName($prod_display_name, $adden_name, $lender_form, $uploads_bank, $ord_update_for, $txt);
	}
}

if ($err == '' && $ord_lender_id > -1) {   
	if ($ord_lender_id == 0) { 		
		$viewpath = "/clients/" . $cam_code . "/" . $ord_ca . "/forms/" . $ord_entered_by . "_BlankLender.pdf";
	} else {
		$viewpath = "/samples/" . $lender_file;
	}
} 
	 		
if ($err == '' && $action == "continue") {
	// Validate input.
	if ($ut != "Public User") {
		if ($ord_rqstr_email > '') {
			if (!validEmail($ord_rqstr_email, "adiNewOrder3 - requestor")) {
				$msg .= " - The requestor's email address is invalid.\\n - "
					. $_SESSION['sn_error'] . "\\n";
				$_SESSION['sn_error'] = '';
				$ord_rqstr_email = '';
				SetFocus('ord_rqstr_email');
			}		
		} else {
			$msg .= " - The requestor's email address is required.\\n";
		}
		if (!$ord_rqstr_name > '') {
			$msg .= " - The requestor's name is required.\\n";
			SetFocus('ord_rqstr_name');
		}
		if (!$ord_rqstr_addr > '') {
			$msg .= " - The requestor's address is required.\\n";
			SetFocus('ord_rqstr_addr');
		}
		if (strlen($rqstr_city) == 0 || strlen($rqstr_zip) == 0 ||
				strlen($rqstr_state) == 0 || $rqstr_state == "??" || $rqstr_state == "--") {
			$msg .= " - The requestor's city/state/zip is required.\\n";
			SetFocus('rqstr_city');
		}
		if (!$ord_rqstr_phone > '') {
			$msg .= " - The requestor's phone number is required.\\n";
			SetFocus('ord_rqstr_phone');
		}
		if ($ord_rqstr_rel == "(Select)") {
			$msg .= " - You must select the requestor's relationship.\\n";
			SetFocus('ord_rqstr_rel');
		}
	} // end of not public user
	
// Seller Info.		
	if ($prod_seller_info == "R" && !$ord_seller_name > '') { 
		$msg .= " - The seller's name is required.\\n";
		SetFocus('ord_seller_name');
	}
		
// Closing Info
	if ($prod_escrow_number == "R") {
		$tst = trim(strtolower($ord_escrow_num));
		if (strlen($tst) < 5 || strpos($tst, "?") !== false || stripos($tst, "n/a") !== false 
		|| stripos($tst, "ukn") !== false || stripos($tst, "unkn") !== false || $tst == "na") {
				
			if (strpos($prod_type, "Lend") === false) { 
				$msg .= " - A valid escrow number is required.\\n";
			} else {
				$msg .= " - A valid loan number is required.\\n";
			}
			SetFocus('ord_escrow_num');
		}
	}
	
	if ($prod_closing_date == "R" && $ord_closing_date == '') {
		$msg .= " - The anticipated closing date is required.\\n";
		SetFocus('ord_closing_date');
	} elseif ($ord_closing_date == "(Unknown)") {
		// It's OK.  Will be adjusted before record is saved.
	} elseif ($ord_closing_date > '' && !GoodDate($ord_closing_date)) {
		$msg .= " - The anticipated closing date is invalid.  Format is mm/dd/yyyy. \\n";
		SetFocus('ord_closing_date');
	}
/*		
	// SPECIAL FOR PREMIER	
	if ($ord_ca == 1205 && (strlen($PMCSlip) == 0 || $PMCSlip == "(Select)") 
	&& ($ord_report_type == "Disclosure" || $ord_report_type == "ACCert" 
			|| $ord_report_type == "Escrow" || $ord_report_type == "Demand")) {
		$msg .= " - You must select the boat slip to be transferred with this unit.\\n";
		SetFocus('PMCSlip');
	}
*/	
// Buyer Info.		
	if ($ord_transfer != "N") {
		if ($prod_buyer_info != 'N' && $prod_buyer_info != "Y" && strlen($ord_buyer_name) == 0) {
			$msg .= " - The " . $buyer_type . " name is required.\\n";
			SetFocus('ord_buyer_name');
		}
		
		if (strlen($ord_buyer_email) == 0) {
			if ($prod_buyer_info == 'E' || $prod_buyer_info == 'P') {
				$msg .= " - An email address for the buyer is required.\\n";
				SetFocus('ord_buyer_email');
			}
		} else {
			if (!validEmail($ord_buyer_email, "adiNewOrder3 - buyer")) {
				$msg .= " - The buyer's email address is invalid and was removed.\\n - "
					. $_SESSION['sn_error'] . "\\n";
				$_SESSION['sn_error'] = '';
				$ord_buyer_email = '';
				SetFocus('ord_buyer_email');
			}
		}
		
		if (strlen($ord_buyer_phone) == 0 && $prod_buyer_info == "P") {
			$msg .= " - A phone number for the buyer is required.\\n";
			SetFocus('ord_buyer_phone');
		}	
	} // end of buyer info not = 'N'

// Shipping
	if ($ord_print == 'Y') {
		if ($ord_ship_method == "Office Pickup") {
			if (strlen($ord_ship_name) == 0) {
				$msg .= " - You must provide the name of the person picking up the order.\\n"; 
				SetFocus('ord_ship_name');
			}
			if (strlen($ord_ship_phone) == 0) {
				$msg .= " - You must provide the phone number of the person picking "
					. "up the order.\\n"; 
				SetFocus('ord_ship_name');
			}
			if ($ord_ship_email > '') {
				if (!validEmail($ord_ship_email, "adiNewOrder3 - ship")) {
					$msg .= " - The email address of the person picking up the order "
						. "is invalid.\\n - " . $_SESSION['sn_error'] . ")\\n";
					$_SESSION['sn_error'] = '';
					$ord_ship_email = '';
					SetFocus('ord_ship_email');
				}		
			} else {
				$msg .= " - You must provide an email address for the person "
					. "picking up the order.\\n";
				SetFocus('ord_ship_email');
			}
		
		} else {	// not office pickup
				
			if (strlen($ord_ship_name) == 0) {
				$msg .= " - You must provide a 'Ship To' name.\\n";
				SetFocus('ord_ship_name');
			}
			// company and xtra address are optional
			
			if (strlen($ord_ship_addr) == 0) {
				$msg .= " - You must provide a 'Ship To' address.\\n";
				SetFocus('ord_ship_addr');
			} else {
				$tst = strtoupper(substr($ord_ship_addr, 0, 3));
				if ($tst == "PO " || $tst == "P.O" || $tst == "P. " 
				 || $tst == "POB" || $tst == "BOX") {
					if ($ord_ship_method != "Priority Mail") {
						$msg .= " - " . $ord_ship_method . " requires a street address "
							. "for delivery.\\n";
						$ord_ship_addr = '';
						SetFocus('ord_ship_addr');
					}
				}
			}
			
			if ($ord_ship_city == '') {
				$msg .= " - A 'Ship To' city is required.\\n";
				SetFocus('ord_ship_city');
			}
			if (strlen($ord_ship_state) == 0 || $ord_ship_state == '--' || $ord_ship_state == "??") {
				$msg .= " - A 'Ship To' state is required.\\n";
				SetFocus('ord_ship_state');
			}
			if (strlen($ord_ship_zip) == 0) {
				$msg .= " - A 'Ship To' postal code is required.\\n";
				SetFocus('ord_ship_zip');
			} elseif (strlen($ord_ship_zip) != 5 && strlen($ord_ship_zip) != 10) {
				$msg .= " - The 'Ship To' zip code is invalid.\\n";
				$ord_ship_zip = '';
				SetFocus('ord_ship_zip');
			}
				
			if (strlen($ord_ship_phone) == 0) {
				$msg .= " - A 'Ship To' phone number is required.\\n";
				SetFocus('ord_ship_phone');
			}
	
			if ($ord_ship_email > '') {
				if (!validEmail($ord_ship_email, "adiNewOrder3 - ship")) {
					$msg .= " - The 'Ship To' email address is invalid.\\n - "
						. $_SESSION['sn_error'] . ")\\n";
					$_SESSION['sn_error'] = '';
					$ord_ship_email = '';
					SetFocus('ord_ship_email');
				}		
			} else {
				$msg .= " - You must provide a 'Ship To' email address.\\n";
				SetFocus('ord_ship_email');
			}	
		} // end of not office pickup		
	} // end of print = 'Y'
	
// Payment Method	
	if (strlen($ord_payment_method) == 0 || $ord_payment_method == "(Select)") {
		$msg .= " - Please select a payment method.\\n";
		SetFocus('ord_payment_method');
	}
	
	if ($ord_3rd_party_pmt == "Y") {
		if ($ord_payment_method == "At Closing") $typ = "billing contact";
		else $typ = "cardholder";
		
		if (strlen($ord_payor_email) == 0)	{
			$msg .= " - An email address for the " . $typ . " must be provided.\\n";
			SetFocus('ord_payor_email');
		} elseif (!validEmail($ord_payor_email, "adiNewOrder3 - payor")) {
			$msg .= " - The " . $typ . "'s email address is invalid.\\n - "
				. $_SESSION['sn_error'] . "\\n";
			$_SESSION['sn_error'] = '';
			$ord_payor_email = '';
			SetFocus('ord_payor_email');
		}
		if (strlen($ord_payor_name) == 0) {
			$msg .= " - You must provide the name of the " . $typ . ".\\n";
			SetFocus('ord_payor_name');
		}
		if ($ord_payment_method == "At Closing" && strlen($ord_payor_company) == 0) {
			$msg .= " - The name of the escrow/title company or law firm is required.\\n";
			SetFocus('ord_payor_company');
		}
		if (strlen($ord_payor_phone) == 0) { 
			$msg .= " - You must provide the phone number of the " . $typ . ".\\n";
			SetFocus('ord_payor_phone');
		}		
	} // end of is 3rd party payment.
	
	if ($ord_addl_emails > '') {
		$e = explode(";", $ord_addl_emails);
		foreach ($e as $tst) {
			if (!validEmail(trim($tst), "adiNewOrder3 - CC")) {
				$msg .= " - Additional email " . $tst . " is not valid.\\n - "
					. $_SESSION['sn_error'] . "\\n - It was removed.";
				$_SESSION['sn_error'] = '';
				$ord_addl_emails = str_replace($tst, "", $ord_addl_emails);
				$ord_addl_emails = str_replace(";;", ";", $ord_addl_emails);
				$ord_addl_emails = trim($ord_addl_emails, ";");
				SetFocus('ord_addl_emails');
			}
		}
	}
	if ($msg > '') {
		$msg = "There are some required fields that are missing:\\n" . $msg;
		$action = '';
	}
} // end input validation

if ($action == "continue" || $action == "later" || $action == "newhome" 
		|| $action == "newreport" || $action == 'changelender') {
		
	// Set status fields.
	// Note: When record is inserted status is defaulted to "Payment" and status_old to "New"
	//	unless it is At Closing or No Charge.
	if ($ord_payment_method == "At Closing" || $ord_payment_method == "(No Charge)") {
		if ($ord_inspect == "N") {
			$ord_status = "New";
			$ord_status_next = "";
		} else {
			$ord_status = "Inspection";
			$ord_status_next = "New";
		}
	} else {
		$ord_status = "Payment";
		if ($ord_inspect == "N") {
			$ord_status_next = "New";
		} else {
			$ord_status_next = "Inspection";
		}
	}

	if ($ord_payment_method == "At Closing") {
		$ord_payment_received = "E";
	} elseif ($ord_payment_method == "(No Charge)") {
		$ord_payment_received = "Y";
	} else {
		$ord_payment_received = "N";
	}
		
	// Build rqstr_csz.
	$ord_rqstr_csz = $rqstr_city . ', ' . $rqstr_state . ' ' . $rqstr_zip;

	// If not 3rd party payment, load the requestor info into payor info.
	if ($ord_3rd_party_pmt == 'N') {
		$ord_payor_name = '';		//$ord_rqstr_name;
		$ord_payor_company = '';	//$ord_rqstr_company;
		$ord_payor_email = '';		//$ord_rqstr_email;
		$ord_payor_phone ='';		//$ord_rqstr_phone;
	}
	
	// Save the record, then call the calculation function.
	if (GoodDate($ord_closing_date)) 
		$my_closing_date = "'" . date('Y-m-d', strtotime($ord_closing_date)) . "'";
	else $my_closing_date = "NULL";
	
	if ($ord_ship_state == "??") $ord_ship_state = '';
				
	$sql = 'UPDATE `orders_temp` SET '
	  . 'ord_inspect = "' 			. $ord_inspect . '", '
	  . 'ord_rush = "' 				. $ord_rush . '", '
	  . 'ord_print = "' 			. $ord_print . '", '
	  . 'ord_ship_method = "' 		. $ord_ship_method . '", '
	  . 'ord_ship_name = "' 		. SavePrep($ord_ship_name) . '", '
	  . 'ord_ship_company = "' 		. SavePrep($ord_ship_company) . '", '
	  . 'ord_ship_extra = "' 		. SavePrep($ord_ship_extra) . '", '
	  . 'ord_ship_addr = "' 		. SavePrep($ord_ship_addr) . '", '
	  . 'ord_ship_city = "' 		. SavePrep($ord_ship_city) . '", '
	  . 'ord_ship_state = "' 		. $ord_ship_state . '", '
	  . 'ord_ship_zip = "' 			. SavePrep($ord_ship_zip) . '", '
	  . 'ord_ship_phone = "' 		. SavePrep($ord_ship_phone) . '", '
	  . 'ord_ship_email = "' 		. SavePrep($ord_ship_email) . '", '
	  . 'ord_rqstr_id = '			. $ord_rqstr_id . ', '
	  . 'ord_rqstr_name = "'		. SavePrep($ord_rqstr_name) . '", '
	  . 'ord_rqstr_company = "'		. SavePrep($ord_rqstr_company) . '", '
	  . 'ord_rqstr_addr = "'		. SavePrep($ord_rqstr_addr) . '", '
	  . 'ord_rqstr_csz = "'			. SavePrep($ord_rqstr_csz) . '", '
	  . 'ord_rqstr_phone = "'		. SavePrep($ord_rqstr_phone) . '", '
	  . 'ord_rqstr_email = "'		. SavePrep($ord_rqstr_email) . '", '
	  . 'ord_rqstr_rel = "'			. $ord_rqstr_rel . '", '
	  . 'ord_addl_emails = "' 		. SavePrep($ord_addl_emails) . '", '
	  . 'ord_payment_method = "'	. $ord_payment_method . '", '
	  . 'ord_payment_received = "'	. $ord_payment_received . '", '
	  . 'ord_3rd_party_pmt = "'		. $ord_3rd_party_pmt . '", '
	  . 'ord_payor_name = "'		. SavePrep($ord_payor_name) . '", '
	  . 'ord_payor_company = "'		. SavePrep($ord_payor_company) . '", '
	  . 'ord_payor_phone = "'		. SavePrep($ord_payor_phone) . '", '
	  . 'ord_payor_email = "'		. SavePrep($ord_payor_email) . '", '
	  . 'ord_buyer_name = "'		. SavePrep($ord_buyer_name) . '", '
	  . 'ord_buyer_addr = "", '		// no longer used
	  . 'ord_buyer_csz = "", '		// no longer used
	  . 'ord_buyer_phone = "' 		. SavePrep($ord_buyer_phone) . '", '
	  . 'ord_buyer_email = "' 		. SavePrep($ord_buyer_email) . '", '
	  . 'ord_escrow_num = "' 		. SavePrep($ord_escrow_num) . '", '
	  . 'ord_closing_date = '		. $my_closing_date . ', '
	  . 'ord_seller_name = "'		. SavePrep($ord_seller_name) . '", '
	  . 'ord_notes = "' 			. SavePrep($ord_notes, false) . '", '
	  . 'ord_transfer = "'			. $ord_transfer . '" '
	  . 'WHERE ord_entered_by = ' 	. $ord_entered_by;
	  
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Unable to add selected options to new order entered by " . $ord_entered_by  
				. "\n  " . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		$err = "Unable to add your selected options to the order.  If the problem persists,<br>"
				. "please contact Tech Support.";
				
	} elseif ($action == "newhome") {
		$lnk = "adiNewOrder1.php";
		$action = "goto";
		
	} elseif ($action == "newreport") {
		$lnk = "adiNewOrder2.php";
		$action = "goto";
	
	} elseif ($action == "changelender") {
		$lnk = "adiNewOrder2a.php";
		$action = "goto";
		
	} else {
		// Note that OrderCharges() calls StatusSet() unless "temp" param is 'Y'.
		$good = OrderCharges($ord_entered_by, "Y", "NewOrder3");
		if (!$good) {
			// error is posted by OrderCharges().
			$err =	"Our system failed to properly compute the charges for this order. "
				. "Please contact Tech Support at (877) 278-5188 for assistance.";
			$_SESSION['sn_error'] = '';
		} else {
			if ($action == "continue") {
				if ($ut == "Public User") {
					$lnk = "adiNewOrder4.php";
				} else {
					$lnk = "adiNewOrder5.php";
				}
			} else {
				$lnk = "adiMain.php";
				$_SESSION['sn_new_order'] = "N";
			}
			$action = "goto";
		} 
	} // end of good update query
}

if ($action == "cancel") {
	// Remove any manual form info.
	RemoveManualLenderForm($conn, $cam_code, $ord_ca, $ord_entered_by);
	
	// Delete the temp record.
	$sql = "DELETE FROM orders_temp WHERE ord_entered_by = " . $ord_entered_by;
	$qry = mysqli_query($conn, $sql);

	// Delete any HUD record.
	$sql = "DELETE FROM lender_hud_data "
		.	"WHERE HUD_ord = -1 AND HUD_entered_by = " . $ord_entered_by;
	$qry = mysqli_query($conn, $sql);
	
	// clear session info.
	$_SESSION['sn_new_order'] = "N";
	
	// Go to main page.
	$action = "goto";
	$lnk = "adiMain.php";
}

if ($action == "rqstr" && strlen($ord_rqstr_email) > 0) {
	PagePut("adiNewOrder3.php");
	$lnk = 'adiUserInfo.php?eml=' . urlencode($ord_rqstr_email);
	$action = "goto";
}

if ($action == "goto") {
	if (isset($_SESSION['sn_error'])) unset($_SESSION['sn_error']);
	if (stripos($lnk, "UserInfo") === false) unset($_SESSION['sn_new_rqstr']);
}

mysqli_close($conn);

// This builds the text needed by JS to define the pmtfees object.
if (!isset($aryPmtFees) || count($aryPmtFees) == 0) {
	$err .= "<br>No payment option cost data available. Please advise Tech Support "
		. "and include the following reference number: " . $ord_entered_by . ".";
	if (!isset($aryPmtFees)) {
		$txt = "Array aryPmtFees did not exist ";
	} else {
		$txt = "Array aryPmtFees had zero elements ";
	} 
	trigger_error($txt . "for order being entered by user " . $ord_entered_by);

} else {
	foreach($aryPmtFees as $i => $v) { $txtPmtFees .= '"' . $i . '": "' . $v . '", '; }
	$txtPmtFees = trim($txtPmtFees, " ,");
}

if ($err > '')	$_SESSION['sn_new_order'] = "N";

// Session vars used by JavaScript below.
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
 <style>
    a {
        color: #a00000 !important; /* Use !important to override Bootstrap */
    }
 </style>


<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Cache-control" content="no-cache">

<title>Order Options</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

//alert('OK?');

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function BuyerUnknown()
{
	document.getElementById('ord_buyer_name').value = "(Not yet known.)";
	document.getElementById('ord_buyer_phone').value = "";
	document.getElementById('ord_buyer_email').value = "";
	Changed();
}

function Cancelled()
{
	var msg = "Are you sure that you want to abandon this order?  Click 'OK' to quit now or 'Cancel' to stay on this page.";
	if (confirm(msg)) {
		SubmitIt('cancel');
	}	
}

function Changed()
{
	HighlightFields();
}

function Changed3rd()
{
/*
	Only called when box on form is clicked.
	All it does is validate that the setting is allowed.  If problem found, 
	  it sets payment method to Select.
	If successful, it calls ChangedPmtMethod(), which sets all visiblilty and 
	  text to display.
*/
	var third = document.getElementById('ord_3rd_party_pmt').checked;
	var blocked = document.getElementById('blocked_cc_rqstr').value;
	var methctl = document.adiNewOrder3['ord_payment_method'];
	var allow = "<?php echo $cam_3rd_party_payments;?>";
	var txt = '';
	var ut = "<?php echo $ut;?>";
	
	if (third) {
		// 3rd party was checked
		if (allow == "N") {
			// this should never happen, but just in case.
			alert("Third Party Payment is not allowed for this order.");
			document.getElementById('ord_3rd_party_pmt').checked = false;
		}
	} else {
		// 3rd party was unchecked
		if (blocked == "Y" && methctl.value == "Credit Card") {
			alert("Due to payment issues with a previous order, we cannot accept your credit card. "
				+ "Please contact Customer Service at (877) 278-5188 to get this resolved.\n\n"
				+ "Meanwhile, you must have someone else pay by credit card or select a different "
				+ "payment method for this order.");
			document.getElementById('ord_3rd_party_pmt').checked = true;
			return;
		}
	}	
	ChangedPmtMethod(false);
}

function ChangedBuyer()
{	
	var ctl = document.getElementById('ord_buyer_name');
	var rpt = "<?php echo $ord_report_type;?>";
	var opt = "<?php echo $prod_buyer_info;?>";
	var buy = ctl.value;

	if (opt == 'N') document.getElementById('ord_buyer_name').value = '';
	else if (opt != 'Y' && buy == "(Not yet known.)") document.getElementById('ord_buyer_name').value = '';
	
	var buy = ctl.value;
	if (buy == '') {
		HighlightFields();
		return;
	}

	ProperCase('ord_buyer_name');	// Sets value in control & calls Changed().
	buy = buy.toLowerCase();
	var a = [
		"buyer",
		"can't",
		"don't",
		" know",
		"not provided",
		"not known",
		"ukn",
		"unknown",
		"won't",
	];
	
	for (var i=0; i < a.length; i++) {
		if (buy.indexOf(a[i]) > -1) {
			if (rpt == "Lender") var t = "Borrower name is invalid.";
			else var t = "Buyer name is invalid.";
			alert(t);
			ctl.value = '';
			break;
		}
	}
	HighlightFields();
}

function ChangedBuyerEmail()
{
	// tests for Fidelity email that is allowed elsewhere but not for buyer.
	var ctl = document.getElementById('ord_buyer_email');
	var tst = ctl.value;
	if (tst == '') return;
	tst = tst.toLowerCase();
	while (tst.indexOf(' ') > -1) { tst = tst.replace(' ', ''); }
	while (tst.indexOf(',') > -1) { tst = tst.replace(',', ';'); }
	if (tst.substr(0,1) == ";") tst = tst.substr(1);
	if (tst.substr(tst.length - 1, 1) == ";") tst = tst.substr(0, tst.length - 1);
	if (tst == 'fidelitylv@yahoo.com') {
		ctl.value = '';
		alert("That email cannot be used for the Buyer.");
		return;
	} else {
		ctl.value = tst;
		ChangedEmail('ord_buyer_email');
	}	
}

function ChangedClosingDate()
{
	ctl = document.getElementById('ord_closing_date');
	var val = ctl.value;
	
	if (!(val > '') || val == '(Unknown)') {
		Changed('ChangedClosingDate1');
		return;
	}
	var txt = VerifyDate(val, "Mmm dd, yyyy", false, true);
	
	if (txt == "Invalid") {
		ctl.value = "";
		Changed('ChangedClosingDate2');
		alert("Please enter a valid date in 'mm/dd/yyyy' format.");
		return false;
	}
	
	if (isNaN(new Date(txt))) {
		ctl.value = "";
		Changed('ChangedClosingDate3');
		alert("The anticipated closing date cannot be in the past.");
		return false;
	}
	
	ctl.value = txt;
		
	// See if rush service is needed to meet closing date.
	var deldate = GetRegDelDate("<?php echo $cam_reg_service_text;?>");
	var closedate = new Date(txt);
	if (deldate > closedate && !(document.getElementById('ord_rush').checked)) {
		var txt = "NOTE!  Because this order is being placed very near the Closing Date, "
			+ "there is a risk that it may not be received before the Closing Date."
			+ "\n\nYou should consider 'Rush' service for faster delivery.\n";
			alert(txt);
	}
	Changed('ChangedClosingDate4');
}

function ChangedEmail(fld)
{	
	var ut = "<?php echo $ut;?>";
	var ur = "<?php echo $ur;?>";
	var un = "<?php echo $un;?>";
	var ctl = document.getElementById(fld);
	var pmt = document.getElementById('ord_payment_method').value;
	var tst = ctl.value;
	
	tst = tst.toLowerCase();
	while (tst.indexOf(' ') > -1) { tst = tst.replace(' ', ''); }
	while (tst.indexOf(',') > -1) { tst = tst.replace(',', ';'); }
	if (tst.substr(0,1) == ";") tst = tst.substr(1);
	if (tst.substr(tst.length - 1, 1) == ";") tst = tst.substr(0, tst.length - 1);
	ctl.value = tst;
	
// test for blank.
	if (tst == '') {
		Changed('ChangedEmail-Blank');
		return;
	}

	if (!(PrepEmail(fld, true))) {
		Changed('ChangedEmail-Prep');
		return;
	}
	
// reload corrected value
	tst = ctl.value;
	
// validate only one present for all but CC:
	if (fld == "ord_payor_email" || fld == "ord_ship_email" 
	 || fld == "ord_rqstr_email" || fld == "ord_buyer_email") {
		if (tst.indexOf(";") > -1) {
			alert("Only one email address is allowed here, so we've used the first one. "
				+ "If more are needed, add "
				+ "them to the Additional Emails at the bottom of this page.");
			var ary = tst.split(";");
			tst = ary[0];
		}
	}
	
// update control.
	ctl.value = tst;
	
// compare to other emails and notify of problems.
	var rqst = document.getElementById('ord_rqstr_email').value;
	var payr = document.getElementById('ord_payor_email').value;
	var ship = document.getElementById('ord_ship_email').value;
	var buyr = document.getElementById('ord_buyer_email').value;

	if (fld == 'ord_addl_emails') {
		var txt = '';
		// can be multiple email addresses
		var ary = tst.split(';');

		if (rqst > "") {
			if (ary.indexOf(rqst) > -1) {
				txt = "The requestor automatically receives all emails.\n";
				tst = tst.replace(rqst, "");
			}
		}
		if (payr > "") {
			if (ary.indexOf(payr) > -1) {
				if (pmt == "At Closing") {
					txt = txt + "The billing email is automatically included.\n";
				} else if (pmt == "Credit Card") {
					txt = txt + "The cardholder email is automatically included.\n";
				} else {
					txt = txt + "The person making payment is automatically included.\n";
				}
				tst = tst.replace(payr, "");
			}
		}
		if (ship > "") {
			if (ary.indexOf(ship) > -1) {
				txt = txt + "The Ship To email address is automatically included.\n";
				tst = tst.replace(ship, "");
			}
		}
		if (txt > '') {
			tst = tst.replace(";;", "");
			if (tst.substr(0, 1) == ";") tst = tst.substr(1);
			if (tst.substr(tst.length -1) == ";") tst = tst.substr(0, tst.length -1);
			document.getElementById(fld).value = tst;
			txt = txt + "There is no need to add them to Additional Emails.\n";
			alert(txt);
		}
		
		if (buyr > "" && ary.indexOf(buyr) > -1) {
			var typ = "<?php echo $ord_report_type;?>";
			if (typ == "Lender") txt = "If the Borrower's ";
			else txt = "If the Buyer's ";
			txt = txt + "email is included here, they will receive copies "
				+ "of ALL emails for this order, not just those specifically intended "
				+ "for them. If you do not want that to happen, remove "
				+ "that email address from Additional Emails before continuing.\n";
			alert(txt);
		}
		Changed('ChangedEmail-CCs');	 
		return;	
	}
	
// Use JSON to look up the email in the users table.  If found, load
//	the appropriate fields.
// Changes to either Requestor or Payor require the form be resubmitted so that
//	blocking flags can be re-checked.

	var xmlhttp;
	xmlhttp = new XMLHttpRequest();
	xmlhttp.open("GET","ajax_user_data.php?eml=" + tst, false);
	xmlhttp.send();
    txt = trim(xmlhttp.responseText);
    if (txt.substring(0,4) == "JSON") {
    	// No data returned by call. Email is not a user.
    	var eml = '';
    	var phn = '';
    	var rel = '';
    	var foc = '';
    	
		if (fld == "ord_payor_email") {
			eml = tst;
			phn = document.getElementById('ord_payor_phone').value;
			foc = "ord_payor_name";
			document.getElementById('payor_relationship').value = '';
			
		} else if (fld == "ord_buyer_email") {
			eml = tst;
			phn = document.getElementById('ord_buyer_phone').value;
			foc = "ord_buyer_phone";
			document.getElementById('payor_relationship').value = '';
		
		} else if (fld == "ord_ship_email") {
			Changed('ChangedEmail-Ship To, No Return');
			document.getElementById('ord_ship_name').focus();
	    	return;
	    	
		} else {
			// just in case
			Changed('ChangedEmail-Other/Unknown, No Return');
			return;
		}
		
		if (eml == '' && phn == '') {
			// can't do tests
			document.getElementById(foc).focus();
			return;
		}
			
		var params = "?eml=" + tst + "&phn=" + phn;
		
		var xmlhttp2;
		xmlhttp2 = new XMLHttpRequest();
		xmlhttp2.open("GET","ajax_relationship_from_domain.php" + params, false);
		xmlhttp2.send();
	    txt = trim(xmlhttp2.responseText);
	    if (txt.length == 0 || txt.substring(0,4) == "JSON") {
	    	// error occurred - can't test further
			document.getElementById(foc).focus();
			return;
	    }
    	var a = txt.split("|");
    	rel = a[0];
    	cc 	= a[1];
    	esc = a[2];
	    	
		if (rel == "Client" || rel == "Other") {
			alert("That email address cannot be used here. Please enter a different email.");
			document.getElementById(fld).value = '';
			document.getElementById(fld).focus();
			Changed('ChangedEmail - Rqstr, invalid');
			return;
		}  	
		
		if (rel == "Unknown") {
			document.getElementById(foc).focus();
			Changed('ChangedEmail - Unknown Relationship');
			return;
		}
			
		var rpt = "<?php echo $ord_report_type;?>";
		if (rpt == "Lender") typ = "Borrower";
		else typ = "Buyer";
		
		if (rel == "Real Estate Professional") rel = "Realtor";
		var first = rel.substr(0,1);
		var art = 'a';
		if (first == "A" || first == "E" || first == "I" || first == "O" || first == "U") art = 'an';
		
		msg = '';
		
		if (fld == "ord_buyer_email") {
			allow = "<?php echo $prod_buyer_agent_allow;?>";
			if (rel == 'Homeowner' || rel == "Investor" 
					|| rel == "Potential Buyer" || rel == "Public") {
				// it's OK for any buyer email
				
			} else if (allow == 'N') {
				if (ut == "System Admin") {
					var t2 = "That email is for " + art + " " + rel + ". Click OK to allow "
						+ "or Cancel to refuse.";
					if (!(confirm(t2))) { 
						msg = "The email you entered is for " + art + " " + rel + ". Please enter "
							+ "the email of the " + typ + ".";
					}
				} else {
					msg = "The email you entered is for " + art + " " + rel + ". Please enter "
						+ "the email of the " + typ + ".";
				}
				
			} else if (rel == "Realtor" || rel == "Attorney") {
				// it's OK for agent
				
			} else {
				msg = "Only Attorneys or Realtors can act as " + art + "'s agent. Please "
					+ "enter a different email address.";
			}
			if (msg > '') {
				alert(msg);
				document.getElementById(fld).value = '';
				Changed('ChangedEmail - Buyer Not found, Bad Rel');
				document.getElementById(fld).focus();
				return;
			}
			if (rel == "Public") rel = '';
			Changed('ChangedEmail - Buyer Not Found, Good Rel');
			document.getElementById('ord_buyer_phone').focus();
			return;
		} // end of buyer email
		
		if (fld == "ord_payor_email") {
	    	if (meth == "At Closing") {
	    		if (rel == "Public") {
					msg = "To pay At Closing, we require a business email address, not one "
						+	"for a public domain such as Gmail.com or Yahoo.com.\n"
						+	"Please enter a company/firm email for an "
						+	"Attorney or a Title Company.";
				} else if (rel == "Attorney" || rel == "Escrow / Title Company") {
					// it's OK
				} else {
					msg = "Only Attorneys and Title Companies can pay at closing. Please "
						+ "enter an email address for one of these.";
				}
				if (msg == '' && esc == 'Y') {
					msg = "We regret that the person you selected is blocked from paying "
						+ "at closing. They should contact Customer Service at "
						+ "(877) 278-5188 to get this resolved.\n"
						+ "Please enter a different person's email address.";
				}
				if (msg > '') {
					alert(msg);
					document.getElementById('payor_relationship').value = '';
					document.getElementById(fld).value = '';
					document.getElementById('ord_payor_name').value = '';
					document.getElementById('ord_payor_company').value = '';
					document.getElementById('ord_payor_phone').value = '';
					Changed('ChangedEmail - Payor Not found, Bad Rel or Blocked');
					document.getElementById(fld).focus();
				} else {
					Changed('ChangedEmail - Payor Not found, Good Rel, Not blocked');
					document.getElementById(foc).focus();
				}
				return;
			} // end of At Closing
			
			// credit card
			if (cc == 'Y') {
	    		if (meth == "Credit Card") {
					msg = "Unfortunately, we cannot accept this person's credit card. "
						+ "Please select someone else to make the payment and have "
						+ "this person contact Customer Service at (877) 278-5188 "
						+ "to get this resolved.";
				} else {
					msg = "Unfortunately, there are payment issues for this "
						+ "account. Please contact Customer Service at (877) 278-5188 "
						+ "to get this resolved.";
				}
				alert(msg);
				document.getElementById('payor_relationship').value = '';
				document.getElementById(fld).value = '';
				document.getElementById('ord_payor_name').value = '';
				document.getElementById('ord_payor_company').value = '';
				document.getElementById('ord_payor_phone').value = '';
				Changed('ChangedEmail - Payor Not found, Cardholder Blocked');
				document.getElementById(fld).focus();
				return;
			} // end of blocked

			Changed('ChangedEmail - Payor Not found, Good Rel, Not blocked');
			document.getElementById(foc).focus();
			return;
		} // end of payor email		
		
		// should not be here, but just in case
		Changed('ChangedEmail - Other Email Not User, Rel Does Not Matter');
		return;
		
    } else {
		// Email was found in users. Clear/set the other fields for that email.	
		var U = JSON.parse(txt);
		if (U.user_type == "System Admin" || U.user_relationship == "Client") {
			alert("That email cannot be used here.");
			ctl.value = '';
			Changed('ChangedEmail - Admin Returned');
			return;
		}
		
		// build user's full name.
		var fullname = trim(U.user_sal + " " + U.user_first);
		fullname = trim(fullname + " " + U.user_middle);
		fullname = trim(fullname + " " + U.user_last);
		if (U.user_gen > '') fullname += ", " + U.user_gen;
		
		var csz = U.user_city + ", " + U.user_state + " " + U.user_zip;
		var br = U.user_relationship;
		var ut = "<?php echo $ut;?>";
		var allow = "<?php echo $prod_buyer_agent_allow;?>";
					
		if (fld == 'ord_buyer_email') {
			var rpt = "<?php echo $ord_report_type;?>"
			if (rpt == 'Lender') var bt = "Borrower";
			else var bt = "Buyer";
			var t = '';
			if (br == "Real Estate Professional") br = "Realtor";
			
			if (br == "Homeowner" || br == "Prospective Buyer" || br == "Investor") {
			 	// it's OK
			} else {
				var a = 'a ';
				var r = br.substr(0,1);
				if (r=='A' || r=='E' || r=='I' || r=='O' || r=='U') a = 'an ';
				if (allow == 'N') {
					var t = "The email entered is that of " + a + br + ". This email address "
						+ "MUST be that of the " + bt + ".";
					ctl.value = '';
				} else {
					if (br == "Realtor" || br == "Attorney") {
						var t = "Make sure that the email you entered is for the Realtor or "
							+ "Attorney representing the " + bt + ".";
						// it's OK
					} else {
						var t = "The email entered is that of " + a + br + ", so it cannot be "
							+ "used here. Please enter the email of the actual " + bt + " or of "
							+ "the Realtor or Attorney representing them.";
						ctl.value = '';
					}
				} // end of agent not allowed
				alert(t);
			} // end of not buyer relationship
			Changed('ChangedEmail-Buyer');
			return;
		} // end of buyer email.
		
		if (fld == 'ord_rqstr_email') {
			$err = 'Should not be in this function.';
		}
					
		if (fld == 'ord_ship_email') {
			document.getElementById('ord_ship_name').value = fullname;
			document.getElementById('ord_ship_company').value = U.user_company;
			document.getElementById('ord_ship_extra').value = U.user_extra;
			document.getElementById('ord_ship_addr').value = U.user_address;
			document.getElementById('ord_ship_city').value = U.user_city;
			document.getElementById('ord_ship_state').value = U.user_state;
			document.getElementById('ord_ship_zip').value = U.user_zip;
			document.getElementById('ord_ship_phone').value = U.user_phone_pri;
			ChangedShipAddress();	// calls Changed()
			return;
		}
		
		if (fld == 'ord_payor_email') {
			// field is only visible for 3rd Party Payment, which is only CC or At Closing
			var bad = false;
			document.getElementById('payor_relationship').value = '';
			if (pmt == "Credit Card") {
				if (rqst == payr) {
					var t = "You can't use your own email address for third-party payment. Please "
						+ "enter a different email";
					if (U.user_status == "B") t = t + " or select a different Payment Methohd.";
					else t = t + " or uncheck Third Party Payment.";
					alert(t);
					$bad = true;
					
				} else if (U.user_status == "B") {
					alert("We're sorry, but the individual you selected is not allowed "
						+	"to pay by credit card. Please select someone else.\n\n"
						+ "Should they have questions, have them contact us at "
						+ "(877) 278-5188.");
					bad = true;
				}
				
			} else if (pmt == "At Closing") {
				if (U.user_esc_block == "Y") {
					if (rqst == payr) {
						var t = "We're sorry, but your account is blocked from paying At Closing "
							+ "so you must enter a different person's email address.\n\n"
							+ "Please call Customer at (877) 278-5188 to get this resolved.";
						alert(t);
						bad = true;
					} else {
						alert("We're sorry, but the individual you selected is not allowed "
							+	"to pay at closing.  Please select someone else.\n\n"
							+ "Should this person have questions, have them contact us at "
							+ "(877) 278-5188.");
						bad = true;
					}
				}
			}
			
			if (!(bad)) {
				document.getElementById('ord_payor_name').value = fullname;
				document.getElementById('ord_payor_company').value = U.user_company;
				document.getElementById('ord_payor_phone').value = U.user_phone_pri;
				document.getElementById('payor_relationship').value = U.user_relationship;
				SubmitIt();
				
			} else {
				document.getElementById('ord_payor_email').value = '';
				document.getElementById('ord_payor_name').value = '';
				document.getElementById('ord_payor_company').value = '';
				document.getElementById('ord_payor_phone').value = '';
				Changed('ChangedEmail-Bad Payor');
				return;
			}
		} // end of payor change
	} // end of user was found.
} // end of function ChangedEmail()

function ChangedLoanNum()
{
	var txt = document.getElementById('ord_escrow_num').value;
	var lend = "<?php echo $ord_lender_id;?>";
	
	document.getElementById('ord_escrow_num').value = trim(txt.toUpperCase());

	if (lend == "12") {		// This is Quicken
		if (!(txt.length == 10) || !(IsNumeric(txt))) {
			alert("Quicken Loans account numbers MUST be 10 numeric characters.");
			document.getElementById('ord_escrow_num').value = "";
		}
	}
	
	Changed('LoanNum');
}

function ChangedOption(which)
{
/*	
	Needed to handle orders where report fee is zero. Only time this
	applies is to "free" updates. In those cases, the payment method 
	is set to "(No Charge)" when the page is loaded.
	
	This shows pop-up advising the user that even though there is no
	fee for the report, they must pay for the additional service.
	
	When they click OK, the payment method is changed to Credit Card,
	the service remains checked, and function returns true.
*/

	if (which == undefined) return true;

	var nocg = <?php if($price == 0) echo 'true'; else echo 'false';?>;	
	if (!(nocg)) return true;

	var meth = document.getElementById('ord_payment_method').value;
	var insp = document.getElementById('ord_inspect').checked;
	var rush = document.getElementById('ord_rush').checked;
	var hard = document.getElementById('ord_print').checked;
	
	var ctl = document.getElementById(which);
	
	if (ctl.checked) {
		if (meth == "(No Charge)") {
			var txt = "Although there is no charge for the report being ordered, "
				+	"additional services are chargeable and payable in advance by "
				+	"credit card before the order can be processed.\n\n";
			alert(txt);
			// Set payment method to credit card, load payor info from original
			//	order, and submit to refresh form.
			var methctl = document.getElementById('ord_payment_method');
			var option = document.createElement("option");
			option.value = "Credit Card";
			option.text = "Credit Card";
			methctl.add(option);
			SelectSet(methctl, "Credit Card");
			ChangedPmtMethod(false, "Credit Card");
			
		} else {
			// meth not no charge, meaning another option is still checked.
			return true;
		}
	} else {
		// option has been unchecked. if there are no other optional services checked,
		//	set payment method back to No Charge and clear payor info.
		if (insp || rush || hard) {	
			return true;
		} else {
			ChangedPmtMethod(false, "(No Charge)");
			return true;
		}
	}
	return true;										 
}

function ChangedPmtMethod(init, meth)
{
/*
	Sets display of fields/options based upon Payment Method selected.
	
	Available options are loaded into arrays by PHP, then the proper array is used to
	  load those options into the select list when page is loaded.
	Selection is validated based upon requestor info.  3rd party payor is validated
	  when page is submitted due to email change.
	Third-party payment is only available when Credit Card is selected. If third-party 
	  payment is not allowed, not applicable, or order is no charge, all third-party 
	  controls are hidden. 
	If payment method is At Closing, or is Credit Card & Third Party, related controls
	  for entry of info are shown. Otherwise, they are hidden.
	We must allow for page code changing payment method to/from No Charge & Credit Card.
	  This is needed in case a No Charge Update has billable options selected, and then 
	  un-selecting those options. If billable options are selected, Credit Card is the
	  only allowed payment method.
 
	As of 5/2/21 - For public users, $aryPayment will contain ONLY the options available 
	  to this Requestor. Admins will see all options from FPO list but, if they select
	  one that is blocked, they will be warned and it is changed back to Select.
	  $aryPayment no longer contains "additional charge" text. That now comes from
	  $aryPmtFees, keyed on the selected option.
	  $aryPayment contains only key and description. This allows for changing "Check"
	  to "Cashier's Check" and "Credit Card" to "3rd Party Credit Card" if requestor
	  is blocked.
	  
*/

	if (init == undefined) init = false;
	var txt = '';
	var methctl = document.adiNewOrder3['ord_payment_method'];
	
	if (meth == undefined) {
		meth = methctl.value;
	} else {
		// Make passed value the only option.  
		// Will be only "(No Charge)" or "Credit Card"
		var option = document.createElement("option");
		option.value = meth;
		option.text = meth;
		methctl.length = 0;
		methctl.add(option);
		SelectSet(methctl, meth);
	}
	
	var firstpass = <?php if (isset($_POST['action'])) echo 'false'; else echo 'true';?>	
	var reqd = "<?php echo $cam_collect_unclosed;?>";
	var ut = "<?php echo $ut;?>";
	var ur = "<?php echo $ord_rqstr_rel;?>";
	var cam = "<?php echo $ord_cam;?>";
	var blocked_cc_r = document.getElementById('blocked_cc_rqstr').value;
	var blocked_cc_e = "<?php echo $blocked_cc_payor;?>";
	var blocked_esc = "<?php echo $blocked_esc_payor;?>";
	var allow	= "<?php echo $cam_3rd_party_payments;?>";
	var rel = document.getElementById('ord_rqstr_rel').value;
	var prel = document.getElementById('payor_relationship').value;
	var rep = "<?php echo $ord_report_type;?>";
	var third = GetThird();
	var showrush = <?php if ($prod_rush_offer == "Y" && $ord_payment_method != "At Closing") echo 'true'; else echo 'false';?>;
	var pmtfees = { <?php echo $txtPmtFees;?> };
	


	if (meth == "Check" || meth == "Money Order" || meth == "Cash") {
		third = false;
		if (!(document.getElementById('ord_3rd_party_pmt') == undefined)) {
			document.getElementById('ord_3rd_party_pmt').checked = false;
		}
	}

	// Hide all tables and text:
	
	// payment due by
	document.getElementById('paymenttime').style.display = "none";
	
	// cell containing pull-down list of methods
	document.getElementById("pmtmethlist").style.display = "none";
	
	// cell containing message to right of pull-down list.
	// this one is never hidden, just blanked.
	document.getElementById("pmtmethmsg").style.color = "black";
	document.getElementById("pmtmethmsg").innerHTML = "";
	
	// message for payment by cash, check or money order
	document.getElementById('pmtmethpublic').style.display = "none";
	// message for non-third party credit cards.
	document.getElementById('pmtmethcard').style.display = "none";
	// table for at closing, payor info
	document.getElementById('PmtAtClosingTbl').style.display = "none";
	// instructions for payment at closing
	document.getElementById('PmtAtClosingInfo').style.display = "none";	
	// row with payment required even if order does not close text
	document.getElementById('PmtAtClosingReqd').style.display = "none";
	
	// table for all 3rd party info
	document.getElementById("3rdPartyPmtTbl").style.display = "none";
	// row containing checkbox, short message
	document.getElementById('3rdPartyCheckboxRow').style.display = "none";
	// the checkbox cell
	document.getElementById('3rdPartyCheckbox').style.display = "none";
	// the cell for short message to right of checkbox
	document.getElementById('3rdPartyCkMsg').innerHTML = "";
	// rows with message about being responsible for payment
	document.getElementById("3rdPartyMsg0").style.display = "none";
	// row with multi-line instructions for 3rd party pmt
	document.getElementById("3rdPartyMsg1").style.display = "none";

	if (meth == "(No Charge)") {
		// table for all 3rd party info
		document.getElementById("3rdPartyPmtTbl").style.display = "";
		// row containing checkbox, short message
		document.getElementById('3rdPartyCheckboxRow').style.display = "";
		// the checkbox cell
		document.getElementById('3rdPartyCheckbox').style.display = "";
		
		if (!(document.getElementById('ord_3rd_party_pmt') == undefined)) {
			document.getElementById('ord_3rd_party_pmt').checked = false;
		}
		third = false;
		document.getElementById("ord_payor_email").value = "";
		document.getElementById("ord_payor_name").value = "";
		document.getElementById("ord_payor_company").value = "";
		document.getElementById("ord_payor_phone").value = "";
		
		document.getElementById('3rdPartyCheckboxRow').style.display = "none";
		document.getElementById('3rdPartyCheckbox').style.display = "none";
		document.getElementById("3rdPartyPmtTbl").style.display = "none";
		
		document.getElementById("pmtmethmsg").innerHTML = pmtfees['(No Charge)'];
		return;
	}
	
	// set 3rd party values
	if (meth == "At Closing") {
		third = true;
		allow = 'Y';
	} else if (meth == "(Select)") {
		third = false;
		allow = 'N';
	} else if (meth == "Credit Card") {
		if (!(third) && blocked_cc_r == 'Y') {
			third = true;
			allow = 'Y';
		}
	} else {
		third = false;
		allow = 'N';
	}
	
	if (third) {
		// table for all 3rd party info
		document.getElementById("3rdPartyPmtTbl").style.display = "";
		// row with message about being responsible for payment
		document.getElementById('PmtAtClosingTbl').style.display = "";
		document.getElementById('3rdPartyCheckbox').style.display = "";
		document.getElementById('ord_3rd_party_pmt').checked = true;
		
		if (meth == "At Closing") {
			// 3rd party checkbox does not show. It is changed by selecting
			//	a different payment method.
			document.getElementById('3rdPartyCheckbox').style.display = "none";
			
			// instructions for payment at closing
			document.getElementById('PmtAtClosingInfo').style.display = "";	
			// row with payment required even if order does not close text
			if (reqd == "Y") {
				// show the "payment required even if sale does not close" message.
				document.getElementById('PmtAtClosingReqd').style.display = "";
			}
			if (!(init)) {
				document.getElementById('ord_payor_email').value = '';
				document.getElementById('ord_payor_name').value = '';
				document.getElementById('ord_payor_company').value = '';
				document.getElementById('ord_payor_phone').value = '';
				document.getElementById('ord_payor_email').focus();
			}
			
		} else {
			// payment responsibility
			document.getElementById("3rdPartyMsg0").style.display = "";
			// row with multi-line instructions for 3rd party pmt
			document.getElementById("3rdPartyMsg1").style.display = "";
			// row containing checkbox, short message
			document.getElementById('3rdPartyCheckboxRow').style.display = "";
			// the checkbox cell
			document.getElementById('3rdPartyCheckbox').style.display = "";
			// the cell for short message to right of checkbox
			document.getElementById('3rdPartyCkMsg').innerHTML = 
				"Uncheck this box to remove third party payment.";

			if (!(init)) {
				document.getElementById('ord_payor_email').value = '';
				document.getElementById('ord_payor_name').value = '';
				document.getElementById('ord_payor_company').value = '';
				document.getElementById('ord_payor_phone').value = '';
				document.getElementById('ord_payor_email').focus();
			}
		} // end of 3rd party credit call
		
	} else {
		// not third
		// All 3rd party controls were hidden above
		document.getElementById('ord_payor_email').value = '';
		document.getElementById('ord_payor_name').value = '';
		document.getElementById('ord_payor_company').value = '';
		document.getElementById('ord_payor_phone').value = '';
		document.getElementById('ord_payor_email').focus();
		Changed();
		
		if (allow == 'Y') {
			document.getElementById('pmtmethlist').style.display = "";
			document.getElementById("3rdPartyPmtTbl").style.display = "";
			document.getElementById('3rdPartyCheckboxRow').style.display = "";
			document.getElementById('3rdPartyCheckbox').style.display = "";
			document.getElementById('3rdPartyCkMsg').style.display = "";
			document.getElementById('3rdPartyCkMsg').innerHTML = 
				"Check this box if a third party will be making the payment.";
			if (!(document.getElementById('ord_3rd_party_pmt') == undefined)) {	
				document.getElementById('ord_3rd_party_pmt').checked = false;
			}
			third = false;
		} 
		
		if (showrush && (meth == "Cash" || meth == "Check" || meth == "Money Order")) {
			// payment due by
			document.getElementById('paymenttime').style.display = "";
			document.getElementById('paymenttimetext').innerHTML = 
				"Delivery date is calculated from day payment is received by management.";
			document.getElementById('pmtmethpublic').style.display = "";
			if (meth == "Check") {
				document.getElementById('public_pmt').innerHTML =
					"Make check payable to <?php echo $cam_name;?>.<br>";
			} else if (meth == "Money Order") {
				document.getElementById('public_pmt').innerHTML =
					"Make money order payable to <?php echo $cam_name;?>.<br>";
			} else if (meth == "Cash") {
				document.getElementById('public_pmt').innerHTML =
					"<u>Do NOT mail cash!</u> Hand deliver to <?php echo $cam_name;?>.<br>";
			} else {
				document.getElementById('public_pmt').innerHTML = '';
			}
				
		} else if (meth == "Credit Card") {
			document.getElementById('pmtmethcard').style.display = "";
		}
	}
	
	var only1 = methctl.length == 1;
	if (only1) {
		// Only 1 payment option availabe to the user.
		SelectSet(methctl,meth);
		var t = "Payment must be made by ";
		t = t + methctl.options[methctl.selectedIndex].text + ' ';
		
	} else {
		// more than one item in list.
		document.getElementById("pmtmethlist").style.display = "";
		// more than one in list.
		// make sure that No Charge is NOT an option.
		// make sure that the selected item IS an option.
		// if selected item is not an option, make sure Select is there, then set to Select
		
		// make sure no charge is NOT an option.
		for (x=0; x < methctl.length; x++) {
			if (methctl.options[x].value == "(No Charge)") {
				methctl.remove(x);
				break;
			}
		}
		// make sure Select IS an option
		there = false;
		for (x=0; x < methctl.length; x++) {
			if (methctl.options[x].value == "(Select)") {
				there = true;
				break;
			}
		}
		// if Select not the first option, remove it.
		if (there && x > 0) {
			methctl.remove(x);
			there = false;
		}
		// if Select not there, add it as first option.
		if (!(there)) {
			var option = document.createElement("option");
			option.value = "(Select)";
			option.text = "(Select)";
			methctl.add(option, 0);
		}
		
		// make sure meth is an option.
		there = false;
		for (x=0; x < methctl.length; x++) {
			if (methctl.options[x].value == meth) {
				there = true;
				break;
			}
		}
		// if not, set to Select.
		if (!(there)) {
			meth = "(Select)";
			SelectSet(methctl, "(Select)");
		} else {
			SelectSet(methctl, meth);
		}
	} // end of 1/more-than-1 options test
			
	// Now test for valid settings.
	var clear3rdinfo = false;
	
	if (meth == "At Closing") {
		// third is already slected
		// payment due by
		document.getElementById('payorcompanyrow').style.display = '';
		document.getElementById('payoremailtitle').innerHTML = "*Email Address";
		document.getElementById('payornametitle').innerHTML = "*Contact Name";
		document.getElementById('payorphonetitle').innerHTML = "*Contact Phone";
		if (blocked_esc == "Y") {
			if (ut == "Public User") {
				ereq = document.getElementById('ord_rqstr_email').value;
				e3rd = document.getElementById('ord_payor_email').value;
				if (e3rd > '' && e3rd == ereq) {
					txt = "We regret that we cannot allow you pay at closing. "
						+	"Please select someone else to be responsible for the payment.\n\n"
						+	"Should you have questions, contact us at (877) 278-5188.";
				} else if (e3rd > '') {
					txt = "We regret that we cannot allow the person entered to "
						+ 	"pay at closing. Please select a different person.\n\n"
						+	"Should they have questions, have them contact us at (877) 278-5188.";
				}	
			} else {
				txt = "The person that is selected is not allowed to pay at closing. "
					+	"Please select someone else.\n\n"
					+	"Should that person have questions, have them contact us at (877) 278-5188.";
			}
			clear3rdinfo = true;

		} else if (prel > '' && document.getElementById('ord_payor_email').value > '') {
			// At Closing and not blocked
			if (prel == "Attorney" || prel == "Escrow / Title Company") {
				// it's OK
			} else {
				txt = "Only attorneys and title companies are allowed to pay at closing.\n"
					+ "Please select someone else.\n";
				clear3rdinfo = true;
			} // end of relationship test
		} // end of At Closing and not blocked

	} else if (meth == "Credit Card") {
		// payment due by
		if (showrush) {
			document.getElementById('paymenttime').style.display = "";
			document.getElementById('paymenttimetext').innerHTML = 
				"Delivery date is calculated from day credit card is pre-approved.";
		}
		document.getElementById('payorcompanyrow').style.display = "none";
		document.getElementById('payoremailtitle').innerHTML = "*Cardholder Email";
		document.getElementById('payornametitle').innerHTML = "*Cardholder Name";
		document.getElementById('payorphonetitle').innerHTML = "*Cardholder Phone";
	
		if (third && blocked_cc_e == "Y") {
			txt = "We regret that we cannot accept this person's credit card until "
				+ "payment issues with a previous order have been resolved. "
				+ "Should they have questions, they should contact us at "
				+ "(877) 278-5188.\n\nPlease select someone different to make the payment.";
			clear3rdInfo = true;

		} else if (!(third) && blocked_cc_r == 'Y') {
			// this should not happen, but testing for it anyway.
			if (ut == "Public User") {
				txt = "We regret that we cannot accept your credit card until "
					+ "payment issues with a previous order have been resolved. "
					+ "Please contact contact us at (877) 278-5188 to get this resolved.\n\n";
					+ "You must select a different payment method.";
			} else {
				txt = "Requestor is blocked from using credit cards. Have them contact us "
					+ "at (877) 278-5188 to get this resolved.\n\n";
					+ "You must select a different payment method.";
			}
			SelectSet(document.adiNewOrder3['ord_payment_method'], "(Select)");
		} // end of not 3rd and blocked cc
	} // end of At Closing or Credit card
	if (!(init) && txt > '') alert(txt);

	if (meth != "At Closing" && meth != "Credit Card") clear3rdinfo = true;
		
	// if needed, clear the payor fields.
	if (clear3rdinfo) {
		document.getElementById("ord_payor_email").value = "";
		document.getElementById("ord_payor_name").value = "";
		document.getElementById("ord_payor_company").value = "";
		document.getElementById("ord_payor_phone").value = "";
	}	
	
	document.getElementById("pmtmethmsg").innerHTML += " " + pmtfees[meth];

	Changed('PaymentMethod');
}

function ChangedPhone(fld)
{
	ctl = document.getElementById(fld);
	tst = ctl.value;
	if (tst > '') {
		tst = verifyPhone(tst);
		if (tst == "bad") {
			alert("That phone number does not appear to be valid.\n\n"
				+ "If using an extension, type 'x', followed by the extension.\n"
				+ "Example: (999) 999-9999 x 102.");
			tst = '';
		}
	}
	focs = fld.replace("phone", "name");
	
	ctl.value = tst;
	if (tst == '') {
		Changed('ChangedPhone -' + fld + " was blank");
		document.getElementById(focs).focus();
		return;
	}

	// Requestor phone is handled by ChangedRqstr().
	
	if (fld == "ord_payor_phone" || fld == "ord_buyer_phone") {
		// keep going
	} else {
		Changed('ChangedPhone - Not Payor or Buyer');
		document.getElementById(focs).focus();
		return;
	}
	
	rphone = document.getElementById('ord_rqstr_phone').value;
	rphone = rphone.substr(0,14);
	remail = document.getElementById('ord_rqstr_email').value;
	rrel = document.getElementById('ord_rqstr_rel').value;
	
	pphone = document.getElementById('ord_payor_phone').value;
	pphone = pphone.substr(0,14);
	pemail = document.getElementById('ord_payor_email').value;
	prel = document.getElementById('payor_relationship').value;
	meth = document.getElementById('ord_payment_method').value;
	
	bemail = document.getElementById('ord_buyer_email').value;
	binfo = "<?php echo $prod_buyer_info;?>";
	ballow = "<?php echo $prod_buyer_agent_allow;?>";
	
	rpt = "<?php echo $ord_report_type;?>";
	if (rpt == "Lender") btype = "Borrower";
	else btype = "Buyer";
	
	tst = tst.substr(0,14);
	
	if (fld == "ord_buyer_phone") {
		// if agents are not allowed, phone can only be for Homeowner, Investor, or Prospective Buyer.
		// Otherwise, it must be one of above or Attorney or Realtor.

		if (bphone == rphone) {
			var bad = false;
			if (rrel == "Homeowner" || rrel == "Investor" || rrel == "Prospective Buyer") {
				// it's OK
			} else if (ballow == 'Y') {
				if (rrel == "Real Estate Professional" || rrel == "Attorney") {
					// it's OK
				} else {
					bad = true;
				}
			} else {
				// agents not allowed
				bad = true;
			}
			if (bad) {
				if (binfo == "P") {
					txt = "This phone number must be that of the " + btype + ", only. It cannot be "
						+ "for an Attorney, Realtor, Lender, etc.\n"
						+ "Please enter a different phone number.";
				} else {
					txt = "While this phone number is optional, if it is provided it must be "
						+ "the number of the " + btype + ", only. It cannot be that of an "
						+ "Attorney, Realtor, Lender, etc.\n"
						+ "Please enter a different phone number or leave it blank.";
				}
				alert(txt);
				document.getElementById('ord_buyer_phone').value = '';
				Changed('ChangedPhone - Buyer Match to Invalid Rqstr');
				document.getElementById('ord_buyer_phone').focus();
				return;
			} else {
				// go to the next field
				return;
			}
		} // end of phones match
			
		// doesn't match requestor
		if (ballow == 'N') {
			area = tst.substr(1,3);
			if (area == "800" || area == "888" || area == "877" || area == "866"
					|| area == "855" || area == "844" || area == "833") {
				if (binfo = "P") {
					txt = "Toll-free phone numbers cannot be used for a " + btype + ". Please "
						+ "enter a different phone number.";
				} else {
					txt = "Toll-free phone numbers cannot be used for a " + btype + ". Please "
						+ "enter a different phone number or leave the field blank.";
				}
				alert(txt);
				document.getElementById('ord_buyer_phone').value = '';
				document.getElementById(focs).focus();
				Changed('ChangedPhone - Buyer Toll-Free number');
			}
		} // end of no agents
		return;
	} // end of buyer phone
	
	if (fld == "ord_payor_phone") {
		if (meth == "At Closing") {
			// phone must be Attorney or Title		
			if (!(rrel == '(Select)') && pphone == rphone) {
				if (rrel == "Attorney" || rrel == "Escrow / Title Company") {
					// it's OK - further tested for blocking below
				} else {
					alert("This phone number must be for an Attorney or a Title Company.\n"
						+ "Please try again.");
					document.getElementById("ord_payor_phone").value = '';
					Changed('ChangedPhone - At Closing, Payor Match to Rqstr, Wrong Relationship');
					document.getElementById('ord_payor_phone').focus();
					return;
				}
			}
			
		} else { 	// Credit Card
			if (pphone == rphone) {
				// if rqstr and payor phones are the same, they could be from the same company.
				// if domains are the same, allow the same phone number.
				var bad = false;
				if (remail > '' && pemail > '') {
					rdom = remail.substr(remail.indexOf('@'));
					pdom = pemail.substr(pemail.indexOf('@'));
					if (!(rdom == pdom)) bad = true;
				} else {
					// can't test, so assume bad
					bad = true;
				}
				if (bad) {
					// rqstr phone not allowed for third party phone
					if (ut == "Public User") {
						txt = "You cannot use your own phone number here. Please enter the cardholder's "
							+ "phone number or uncheck Third Party Payment.";
					} else {
						txt = "This is the requestor's phone, so it can't be used here. "
							+ "Please enter a different phone number or uncheck Third Party Payment.";
					}
					alert(txt);
					document.getElementById("ord_payor_phone").value = '';
					Changed('ChangedPhone - CC, Payor Match to Rqstr');
					document.getElementById("ord_payor_phone").focus();
					return;
				} // end of bad
			} // end of phones match
		} // end of At Closing or Credit Card
	} // end of Payor Phone

	// If emails are there, and person is registered, we should already have the 
	//	relationship and the blocking. A change to the phone, however, could alter
	//  the blocking flags. 
	// Note that requestor relationship could be (Select) and payor relationship could be blank.
	// Only test if blocking flags are 'N' and/or relationship is needed.
	
	var fetch = false;
	
	var xmlhttp2;
	xmlhttp2 = new XMLHttpRequest();
	xmlhttp2.open("GET","ajax_relationship_from_domain.php?phn=" + tst, false);
	xmlhttp2.send();
    txt = trim(xmlhttp2.responseText);
    if (txt.length == 0 || txt.substring(0,4) == "JSON") {
    	// error occurred - can't test further
		Changed('ChangedPhone - Ajax failed');
		document.getElementById(focs).focus();
		return;
    }
	var a = txt.split("|");
	rel = a[0];
	cc 	= a[1];
	esc = a[2];
	if (rel == "Unknown" || rel == "Public") {
		// we have to assume relationship and blocking are OK.
		Changed('ChangedPhone - Unknown or Public Relationship');
		return;
	}
	
	if (fld == "ord_payor_phone") {
		if (meth == "At Closing") {
			// check for blocked
			if (esc == 'Y') {
				alert("The phone number you entered is for someone who is blocked from paying "
					+ "At Closing, so we cannot accept it.\n"
					+ "Please enter a different phone number.");
				document.getElementById("ord_payor_phone").value = '';
				Changed('ChangedPhone - At Closing, User is blocked');
				document.getElementById(focs).focus();
				return;
			}
			// phone must be Attorney or Title
			if (rel == "Attorney" || rel == "Escrow / Title Company") {
				// it's OK
				Changed('ChangedPhone - At Closing, Payor Match to JSON');
				return;
			} else {
				alert("This phone number must be for an Attorney or a Title Company.\n"
					+ "Please try again.");
				document.getElementById("ord_payor_phone").value = '';
				Changed('ChangedPhone - At Closing, Payor Match to JSON, Wrong Relationship');
				document.getElementById(focs).focus();
				return;
			}		
			
		} else { 	
			// Credit Card - Only test is for blocked
			if (cc == "Y") {
				txt = "Unfortunately, the phone number you entered is for a person/company "
					+ "that is not allowed to pay by credit card. Should they have questons, "
					+ "have them contact Customer Service at (877) 278-5188.\n"
					+ "Please enter a different phone number.";
				alert(txt);
				document.getElementById("ord_payor_phone").value = '';
				Changed('ChangedPhone - CC, JSON blocked Card');
				document.getElementById(focs).focus();
				return;
			} else {
				Changed('ChangedPhone - CC, JSON not blocked');
				return;
			}
		} // end of At Closing or Credit Card
		alert("JSON tests for payor phone fell through.");
		Changed('ChangedPhone - Payor, JSON fell through');
		return;
	} // end of Payor Phone

	if (fld == "ord_buyer_phone") {
		// if agents are not allowed, phone can only be for Homeowner, Investor, or Prospective Buyer.
		// Otherwise, it must be one of above or Attorney or Realtor.
		if (rel == "Homeowner" || rel == "Investor" || rel == "Prospective Buyer") {
			// these are good for any buyer type.
			Changed('ChangedPhone - Buyer, Good JSON Rel');
			return;
			
		} else if (ballow == 'Y') {
			// can be Realtor or Attorney
			if (rel == "Real Estate Professional" || rel == "Attorney") {
				// it's OK
				Changed('ChangedPhone - Buyer, Good JSON Agent Match');
				return;
			} else {
				if (binfo == 'P') {
					txt = "This phone number must be that of the " + btype + " or of their Attorney "
						+ "or Realtor.\n"
						+ "Please enter a different phone number.";
				} else {
					txt = "While this phone number is optional, if it is provided it must be that "
						+ "of the " + btype + " or of their Attorney or Realtor.\n"
						+ "Please enter a different phone number or leave the field blank.";
				}
				alert(txt);
				document.getElementById('ord_buyer_phone').value = '';
				Changed('ChangedPhone - Buyer, Bad JSON Agent Match');
				document.getElementById(focs).focus();
				return;
			}
				
		} else {
			// No agents
			if (binfo == "P") {
				txt = "This phone number must be that of the " + btype + ", only. It cannot be that "
					+ "of an Attorney, Realtor, or other business.\n"
					+ "Please enter a different phone number.";
			} else {
				txt = "While this phone number is optional, if it is provided it must be that of the "
					+ btype + ", only. It cannot be for an Attorney, Realtor, or other business.\n"
					+ "Please enter a different phone number or leave the field blank.";
			}
			alert(txt);
			document.getElementById('ord_buyer_phone').value = '';
			Changed('ChangedPhone - Buyer, Bad JSON No Agents Match');
			document.getElementById(focs).focus();
			return;
		} // end of relationship tests		
		alert("JSON tests for buyer phone fell through.");
		Changed('ChangedPhone - Buyer, JSON fell through');
		return;
	} // end of buyer phone
	
	Changed('ChangedPhone - Function Fell Through to End');
} // end of function ChangedPhone()

function ChangedPrint(init)
{
	if (init == undefined) init = false;
	
	prnt = document.getElementById("ord_print").checked;
	meth = document.getElementById("shipoption").value;
	
	var shipamttext = "";
	if (meth == "Priority Mail") 
		shipamttext = "<?php echo number_format($prod_ship_priority, 2);?>";
	else if (meth == "Express Mail")
		shipamttext = "<?php echo number_format($prod_ship_express, 2);?>";
	else if (meth == "2nd Day Air")
		shipamttext = "<?php echo number_format($prod_ship_2nd_day, 2);?>";
	else if (meth == "Next Day Air")
		shipamttext = "<?php echo number_format($prod_ship_next_day, 2);?>";
	else
		shipamttext = "0.00";
			
	if (shipamttext == "0.00" || shipamttext == "") shipamttext = "(n/a)";
	else shipamttext = "$" + shipamttext;
		
	document.getElementById("shipfeetext").value = shipamttext;
	
	if (prnt) {
		if (!(init)) ChangedOption('ord_print');
		document.getElementById("ord_3rd_party_ship").value = "Y";
		document.getElementById("deliveryinfo").style.display = "";
		document.getElementById("emailedordermsg").style.display = "none";
		document.getElementById("ord_ship_method").value = meth;
		document.getElementById("shiptable").style.display = "";
		// Show/hide extra fields based upon shipping type.
		ChangedShipping(init);
		
		if (!(init) && !(document.getElementById('ord_ship_email').value > '')) {
			document.getElementById('ord_ship_email').value 
				= document.getElementById('ord_rqstr_email').value;
			ChangedEmail('ord_ship_email');
		}
		
	} else {
		document.getElementById("ord_3rd_party_ship").value = "N";
		document.getElementById("emailedordermsg").style.display = "";
		document.getElementById("ord_ship_method").value = "Email";
		// clear shipto info.
		document.getElementById("ord_ship_email").value = "";
		document.getElementById("ord_ship_name").value = "";
		document.getElementById("ord_ship_company").value = "";
		document.getElementById("ord_ship_extra").value = '';
		document.getElementById("ord_ship_addr").value = '';
		document.getElementById("ord_ship_city").value = '';
		document.getElementById("ord_ship_state").value = '??';
		document.getElementById("ord_ship_zip").value = '';
		document.getElementById("ord_ship_phone").value = "";
		
		document.getElementById("deliveryinfo").style.display = "none";
		// hide shipto table & payment copy shipping info button.
		document.getElementById("shiptable").style.display = "none";
	}
	
	if (!(init)) Changed('ChangedPrint');	
}

function ChangedRefi()
{
	var xfer = RadioGet(document.adiNewOrder3['ord_transfer']);
	var rpt = document.getElementById('ord_report_type').value;
	var buyer = document.getElementById('ord_buyer_name').value;
	var seller = document.getElementById('ord_seller_name').value;
	var binfo = "<?php echo $prod_buyer_info;?>";

	if (xfer == "N") {  // This is a refi.
		var nm = '';
		if (buyer > '' && !(buyer == "(Not yet known.)")) {
			// leave it there
		} else {
			if (seller > '') {
				nm = document.getElementById('ord_seller_name').value;
			} else if (document.getElementById('ord_home_owner').value > '') {
				nm = document.getElementById('ord_home_owner').value;
			}
			document.getElementById('ord_buyer_name').value = nm;
		}
		document.getElementById('buyer').style.display = "";
		document.getElementById('buyer2').style.display = "";
		document.getElementById('BuyerUnknownLink').style.display = "none";

	} else {
		document.getElementById('ord_buyer_name').value = "";
		document.getElementById('ord_buyer_email').value = "";
		document.getElementById('ord_buyer_phone').value = "";

		if (binfo == 'N') {
			document.getElementById('buyer').style.display = "none";
			document.getElementById('buyer2').style.display = "none";
		} else {
			document.getElementById('buyer').style.display = "";
			document.getElementById('buyer2').style.display = "";
			if (binfo == 'Y') {
				document.getElementById('BuyerUnknownLink').style.display = "";
			} else {
				document.getElementById('BuyerUnknownLink').style.display = "none";
			}
		}
	}
	HighlightFields();
}

function ChangedRqstr(fld)
{
//	If here, field has CHANGED. Only Admins can change one of these fields.

	if (fld == undefined) {
		alert('Function ChangedRqstr(): Missing field name.'
			+ " Advise Tech Support.");
		return;
	}
	
	if (fld == 'ord_rqstr_rel') {
		// if payment at closing is allowed for FPO, it will still be available in the
		//	list UNLESS the specific requestor is blocked. Changing the requestor
		//	reloads the option list so nothing is required here.
		// if they choose At Closing and the current requestor is not Attorney or 
		//  Title Company, they are warned.
		meth = document.getElementById('ord_payment_method').value;
		rel = document.getElementById('ord_rqstr_rel').value;
		if (rel == "Attorney" || rel == "Escrow / Title Company") {
			// it's ok
		} else if (meth == "At Closing") {
			alert("Payment at Closing is selected below but the Relationship type you've just "
				+ "picked is not allowed to pay at closing. Please select a different Relationship "
				+ "or choose a different payment method before selecting the Relationship again.");
			SelectSet(document.adiNewOrder3['ord_rqstr_rel'], "(Select)");
		}
		return;
	}
	
	if (fld == 'ord_rqstr_email') {
		PrepEmail('ord_rqstr_email', true);
				
		eml = document.getElementById('ord_rqstr_email').value;
		document.getElementById('ord_rqstr_id').value = -1;
		document.getElementById('ord_rqstr_name').value = '';
		document.getElementById('ord_rqstr_company').value = '';
		document.getElementById('ord_rqstr_addr').value = '';
		document.getElementById('rqstr_city').value = '';
		document.getElementById('rqstr_state').value = '';
		document.getElementById('rqstr_zip').value = '';
		document.getElementById('ord_rqstr_phone').value = '';
		SelectSet(document.adiNewOrder3['ord_rqstr_rel'], "(Select)");
		
		SubmitIt();
		return;
		
	}
		
	alert("Field " + fld + " is not set up in ChangedRqstr(). Advise Tech Support.")
}

function ChangedRush()
{
	var rush = document.getElementById('ord_rush').checked;
	var third = GetThird();
	var meth = document.getElementById('ord_payment_method').value;
	var payor = document.getElementById('ord_payor_email').value;
	var ut = "<?php echo $ut;?>";
	
	var online = meth == "Credit Card";
	
	if (ut == "Public User") {
		if (rush) {
		
			ChangedOption('ord_rush');
		
			var txt = "\n" + 'Note that the timeframe for "Rush" service does not begin until '
					+ "payment has been received.\n";
			if (third && payor > '') {
				txt = txt + "\nBe sure that you follow up with the person making the "
					+ "payment to verify that they received our email.\n"; 
			}
			alert(txt);
			
		} else if (document.getElementById('ord_closing_date').value > '') { 
			ChangedClosingDate();
			return;
		}
	}
	Changed('Rush');		
}

function ChangedSeller()
{
	ProperCase('ord_seller_name');
	if (RadioGet(document.adiNewOrder3["ord_transfer"]) == 'N') {
		document.getElementById('ord_buyer_name').value = document.getElementById('ord_seller_name').value;
	}
	HighlightFields();
}

function ChangedShipAddress()
{
	CheckForPOBox();
	ProperCase('ord_ship_addr');
	HighlightFields();
}

function ChangedShipping(init)
{
	// NOTE: Shippping method can only be changed if Hardcopy is selected, but
	//	this routine is also called for change in 3rd party delivery.  
	
	if (init == undefined) init = false;
	
	var val = document.getElementById("shipoption").value;
	document.getElementById('ord_ship_method').value = val;
	var shipamttext = "";

	if (val == "Office Pickup") {
		shipamttext = "(n/a)";
		document.getElementById("ord_ship_extra").value = '';
		document.getElementById("ord_ship_addr").value = '';
		document.getElementById("ord_ship_city").value = '';
		document.getElementById("ord_ship_state").value = '';
		document.getElementById("ord_ship_zip").value = '';
		document.getElementById("shipextraRow").style.display = "none";
		document.getElementById("shipaddrRow").style.display = "none";
		document.getElementById("shipcszRow").style.display = "none";
		
	} else {
		document.getElementById("shipextraRow").style.display = "";
		document.getElementById("shipaddrRow").style.display = "";
		document.getElementById("shipcszRow").style.display = "";
		
		if (val == "Priority Mail") 
			shipamttext = "<?php echo number_format($prod_ship_priority, 2);?>";
		if (val == "Express Mail")
			shipamttext = "<?php echo number_format($prod_ship_express, 2);?>";
		if (val == "2nd Day Air")
			shipamttext = "<?php echo number_format($prod_ship_2nd_day, 2);?>";
		if (val == "Next Day Air")
			shipamttext = "<?php echo number_format($prod_ship_next_day, 2);?>";
		
		if (shipamttext == "" || shipamttext == "0.00") shipamttext = "(no charge)";
		else shipamttext = "$" + shipamttext;
		
	}
	
	// Update shipping fee
	
	document.getElementById("shipfeetext").readOnly = false;
	document.getElementById("shipfeetext").value = shipamttext;
	document.getElementById("shipfeetext").readOnly = true;
	
	CheckForPOBox();
	if (!(init)) Changed('Shipping');
}

function ChangedZip(fld)
{
	var zip = document.getElementById(fld).value;
	if (!(zip.length == 5) && !(zip.length == 10)) {
		var txt = "Zip is not valid for a US address.";
		alert(txt);
	}
	Changed('Zip');
}

function CheckForPOBox()
{
	var addr = document.getElementById('ord_ship_addr').value;
	var meth = document.getElementById('ord_ship_method').value;
	var tst = addr.substr(0,3).toUpperCase();
	
	if (!(addr > '')) return;
	if (meth == "Email" || meth == "Priority Mail" || meth == "Office Pickup") return;
	
	if (tst == "PO " || tst == "P.O" || tst == "P. " || tst == "P.O" || tst == "BOX") {
		alert("PO Boxes are not allowed for " + meth + ".  Please enter a street address.");
		document.getElementById('ord_ship_addr').value = '';
	}
}

function ClearPayor()
{
	document.getElementById('ord_payor_email').value = '';
	document.getElementById('ord_payor_name').value = '';
	document.getElementById('ord_payor_company').value = '';
	document.getElementById('ord_payor_phone').value = '';
	document.getElementById('payor_relationship').value = '';
	Changed('ClearPayor');
	document.getElementById('ord_payor_email').focus();
}

function ClearRqstr()
{
	document.getElementById('ord_rqstr_id').value = -1;
	document.getElementById('ord_rqstr_email').value = '';
	document.getElementById('ord_rqstr_name').value = '';
	document.getElementById('ord_rqstr_addr').value = '';
	document.getElementById('rqstr_city').value = '';
	SelectSet(document.adiNewOrder3['rqstr_state'], '??');
	document.getElementById('rqstr_zip').value = '';
	document.getElementById('ord_rqstr_phone').value = '';
	SelectSet(document.adiNewOrder3['ord_rqstr_rel'], '(Select)');
	document.getElementById('old_rqstr_email').value = '';
	document.getElementById('blocked_cc_rqstr').value = 'N';
	document.getElementById('blocked_esc_rqstr').value = 'N';
	document.getElementById('focus_ctl').value = 'ord_rqstr_email';
	SubmitIt();
}

function CopyBuyerToPayor()
{
	var tst = '';
	tst = document.getElementById('ord_buyer_name').value;
	if (tst.indexOf("(") == -1) {
		document.getElementById('ord_payor_name').value = tst;
		document.getElementById('ord_payor_phone').value = document.getElementById('ord_buyer_phone').value;
		document.getElementById('ord_payor_email').value = document.getElementById('ord_buyer_email').value;
		Changed('CopyBuyerToPayor');
	} else {
		alert("No info to copy.");
	}
}

function GetBlocking(eml, phn, st)
{
	if (eml == undefined) {
		alert("Email is missing. Can't verify status.");
		return "";
	} else if (phn == undefined) {
		alert("Phone is missing. Can't verify status.");
		return "";
	} else if (st == undefined) {
		alert("State is missing. Can't verify status.");
		return "";
	}
	var params = ""
	if (eml > '') params = params + "eml=" + eml;
	if (phn > '') {
		if (params > '') params = params + "&";
		params = params + "phn=" + phn;
	}
	if (st > '') {
		if (params > '') params = params + "&";
		params = params + "st=" + st;
	}
	if (params = '') {
		alert("No parameters for call.");
		return;
	}
	
	alert("Function GetBlocking not yet complete.");
	
} // end of function GetBlocking

function GetThird()
{
	if (document.getElementById('ord_3rd_party_pmt') == undefined) return false;
	return document.getElementById('ord_3rd_party_pmt').checked;
}

function HighlightFields()
{	
// FLAG BLANK REQUIRED FIELDS	
	var ut = "<?php echo $ut;?>";
	var reqd = new Array('ord_rqstr_name', 'ord_rqstr_phone', 'ord_rqstr_email');
	var esc = "<?php echo $prod_escrow_number;?>";
	var dte = "<?php echo $prod_closing_date;?>";
	var buy = "<?php echo $prod_buyer_info;?>";
	var rpt = "<?php echo $ord_report_type;?>";
	var meth = document.getElementById('ord_ship_method').value;
	var paymeth = document.getElementById('ord_payment_method').value;
	var third = GetThird();
	var cam = "<?php echo $ord_cam;?>";
	var seller = "<?php echo $prod_seller_info;?>";
	var buyer = "<?php echo $prod_buyer_info;?>";
	var xfer = RadioGet(document.adiNewOrder3['ord_transfer']);
	var pmt = document.getElementById('ord_payment_method');
	var lend = <?php echo $ord_lender_id;?>;
	if (lend > -1 && !(ut == "Public User")) addlend = true;
	else addlend = false;

	if (!(ut == "Public User")) reqd.push('ord_rqstr_rel');
	
	if (seller == "R") reqd.push('ord_seller_name');

// Buyer Info
	if (buy == 'R' || buy == 'E' || buy == "P") reqd.push('ord_buyer_name');
	if (buy == 'E' || buy == "P") reqd.push('ord_buyer_email');
	if (buy == "P") reqd.push('ord_buyer_phone');

	var prnt = "N";
	if (document.getElementById('ord_print').checked == true) prnt = "Y";
	
	var prty = "N";	
	if (!(document.getElementById('ord_3rd_party_pmt') == undefined)
	&& document.getElementById('ord_3rd_party_pmt').checked == true
	&& document.getElementById('ord_payment_method').value == "At Closing") prty = "Y";
		
	var trd = "N";
	if (document.getElementById('ord_3rd_party_ship').checked == true) trd = "Y";
	
	if (dte == "R") 						reqd.push('ord_closing_date');
	if (esc == "R" || rpt == "Lender")		reqd.push('ord_escrow_num');

// Requestor Info
//	var rqstr = <?php echo $ord_rqstr_id;?>;
//	if (rqstr == -1) {
		reqd.push('ord_rqstr_email');
		reqd.push('ord_rqstr_name');
		var rel = document.getElementById('ord_rqstr_rel').value;
		if (rel == "Homeowner" || rel == "Prospective Buyer" || rel == "Investor") {
			// company is not required
		} else {
			reqd.push('ord_rqstr_company');
		}
		reqd.push('ord_rqstr_addr');
		reqd.push('rqstr_city');
		reqd.push('rqstr_state');
		reqd.push('rqstr_zip');
		reqd.push('ord_rqstr_phone');
//	}
	
	// payor
	if (prty == "Y") {
		reqd.push('ord_payor_name');
		reqd.push('ord_payor_email');
		reqd.push('ord_payor_phone');
		reqd.push('ord_payor_company');
	}
	
	// shipping
	if (trd == "Y" || prnt == "Y") {
		reqd.push('ord_ship_name');		
		reqd.push('ord_ship_phone');
		reqd.push('ord_ship_email');
		if (prnt == "Y") {
			if (!(meth == "Office Pickup")) {
				reqd.push('ord_ship_addr');
				reqd.push('ord_ship_city');
				reqd.push('ord_ship_state');
				reqd.push('ord_ship_zip');
			}
		}
	}

// Payment Method
	reqd.push('ord_payment_method');
// These are done above if needed.
//	reqd.push('ord_payor_name');
//	reqd.push('ord_payor_email');
//	reqd.push('ord_payor_phone');
//	reqd.push('ord_payor_company');
		
	HighlightBlankControls(document.adiNewOrder3, "#e8effc");
	
	var txt = '';

	for(i=0; i < reqd.length; i++) {
		txt = txt + reqd[i] + "\n";
		if (document.getElementById(reqd[i]).value == ''
		|| document.getElementById(reqd[i]).value == "(Select)"
		|| document.getElementById(reqd[i]).value == "??"
		|| document.getElementById(reqd[i]).value == "--") {
			document.getElementById(reqd[i]).style.backgroundColor = "yellow";
			document.getElementById(reqd[i]).disabled = false;
		} else {
			document.getElementById(reqd[i]).style.backgroundColor = "white";
		}
	}
//	alert(txt);
	document.getElementById("shipfeetext").style.backgroundColor = "white";
	
	var cam = "<?php echo $ord_cam;?>";
	var rpt = "<?php echo $ord_report_type;?>";
}

function NoClosingDate()
{
	document.getElementById('ord_closing_date').value = "(Unknown)";
}

function NoRefi() 
{
	var rpt = "<?php echo $prod_display_name;?>";
//	if (rpt.indexOf("Report") < 0) rpt = rpt + " Report";
	var txt = "A " + rpt + " is NOT needed for a re-fi / payoff.\n\n"
		+ "If re-financing, the lender should order the report they need. When\n"
		+ "the closing or payoff occurs, the escrow company or closing attorney should order the report they need.\n\n"
		+ "Click OK to continue ordering this " + rpt + " or Cancel to abort this order.";
	if (confirm(txt)) return;
	SubmitIt('cancel');
}

function NoTransfer() 
{
	var rpt = "<?php echo $prod_display_name;?>";
//	if (rpt.indexOf("Report") < 0) rpt = rpt + " Report";
	var txt = "This report is NOT used for re-financing or ownership transfer.\n\n"
		+ "If re-financing, the lender should order the report they need. When\n"
		+ "the closing or payoff occurs, the escrow company or closing attorney should order the report they need.\n\n"
		+ "Click OK to continue ordering this report or Cancel to abort this order.";
	if (confirm(txt)) return;
	SubmitIt('cancel');
}

function NV_Buyer()
{
	document.getElementById('ord_buyer_email').value = '';
	document.getElementById('ord_buyer_name').value = '';
	var url = "adiCMG_BuyerInfo.php?key=<?php echo $ord_entered_by;?>";
	var opt = "status=0, menubar=0, toolbar=0, width=950, height=600, "
			+ "scrollbars=1, resizable=1";
	var mywin = window.open (url, "Terms", opt);
}

function PrepEmail(fld, blankifbad)
{
	// cleans up and reloads email address in passed field.
	// returns true if email is blank or good, false if not.
	// if blankifbad is true, and email does not verify,
	//  control is set to blank before returning.
	
	if (fld == undefined) {
		alert("Function PrepEmail: No control name.");
		return false;
	} else if (document.getElementById(fld) == undefined) {
		alert("Function PrepEmail: Field does not exist.");
		return false;
	}
	if (blankifbad == undefined) blankifbad = true;
	
	var ctl = document.getElementById(fld);
	var tst = trim(ctl.value.toLowerCase());
	ctl.value = tst;
	var good = true;
	
	if (tst == '') return true;
	
// remove trash from entry	
	while (tst.indexOf(' ') > -1) { tst = tst.replace(' ', ''); }
	while (tst.indexOf(',') > -1) { tst = tst.replace(',', ';'); }
	while (tst.substr(0,1) == ";"){ tst = tst.substr(1); };
	while (tst.substr(tst.length - 1, 1) == ";") { tst = tst.substr(0, tst.length - 1); }
	tst = trim(tst);
	if (tst == '') {
		ctl.value = '';
		return true;
	}
	
// validate structure of emails.
	if (tst.search(";") == -1) var emails = tst.split();
	else var emails = tst.split(";");
	var bads = [];
	var txt = "";
	for (i=0;i<emails.length;i++) {
		eml = emails[i];
		etst = verifyEmail(eml);
		if (etst > '') {
// alert(etst);		
			bads.push(eml);
		}
	}
	if (bads.length > 0) {
		if (bads.length == 1) {
			if (fld == "ord_addl_emails") txt = "The Additional Email ";
			else txt = "The email ";
			txt = txt + bads[0] + " is invalid";
			if (blankifbad) {
				txt = txt + " and has been removed.";
				tst = tst.replace(bads[0], "");
			} else {
				txt = txt + ".";
			}
		} else {
			txt = "The following emails are invalid:\n";
			for(i=0;i<bads.length;i++) {
				txt = "  " + bads[i] + "\n"; 
				if (blankifbad) tst = tst.replace(bads[i], "");
			}
			if (blankifbad) {
				txt = txt + "These emails have been removed.";
				while (tst.indexOf(' ') > -1) { 
					tst = tst.replace(' ', ''); 
				}
				while (tst.substr(0,1) == ";") { 
					tst = tst.substr(1); 
				}
				while (tst.substr(tst.length - 1, 1) == ";") { 
					tst = tst.substr(0, tst.length - 1); 
				}
			}
		}
		alert(txt);
		if (blankifbad) good = true;
		else good = false;
	} // end of there were bad emails.
	
	ctl.value = tst;
	if (tst == '') good = false;
	return good;
}

function ProperCase(fldName)
{
	fld = document.getElementById(fldName);
	if (fld.defaultValue == '') {
		fld.value = PCase(fld.value);
	}
	fld.defaultValue = fld.value;
	Changed('ProperCase-' + fldName);
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	document.getElementById('ord_payment_method').style.display = "";
	EnableAllControls(document.adiNewOrder3);
	document.adiNewOrder3.submit();
}

function ViewLender()
{
	var url = "<?php echo $viewpath;?>";
	var rand = Math.floor((Math.random() * 1000) + 1);
	url += "?r=" + rand
	var atr = "width=650, height=675, screenX=100, left=100, screenY=50, top=50, scrollbars=yes, toolbar=no, location=no, directories=no, status=no, menubar=no, copyhistory=no, resizable=yes";
	var frmview = window.open(url, "frm" + rand, atr);
}

</script>

<link rel="stylesheet" href="adi.css?rnd=<?php echo rand();?>" type="text/css">

<style type="text/css">
ol
{
padding-top:1px;
padding-left:20px;
padding-bottom:10px;
padding-right:0px;
margin-top:0px;
margin-left:0px;
margin-bottom:0px;
margin-right:0px;
font-size:80%; 
}

li
{
padding-top:0px;
padding-bottom:3px;
}

p.head {margin-bottom:6px;}
p.next {margin-top:6px;}

table
{
border-style:none;
}
td.grphead {
	color:rgb(#a00000);
	font-size:110%;
	font-weight:bold;
	padding-top:20px;
}
</style>

</head>
<body>
<div class="container">
<form name="adiNewOrder3" action="adiNewOrder3.php" autocomplete="nope" method="post">
<input  name="hidden" type="text" style="display:none">

<?php 
if ($ord_report_type == "Occupancy" || $ord_report_type == "CAInfo") {
	$txt = "Confirm Order Options";
} else {
	$txt = "Select Order Options";
}

PageHeader('Step 3 -' . $txt);
if ($err > '') { 
	$err = '<br>' . $err . '<br><br>'
		. '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
	die($err);
} ?>

<input type="hidden" name="action" 			id="action" 			value="<?php echo $action;?>" />
<input type="hidden" name="focus_ctl" 		id="focus_ctl" 			value="<?php echo $focus_ctl;?>" />

<input type="hidden" name="ord_entered_by"	id="ord_entered_by"		value="<?php echo $ord_entered_by;?>" />
<input type="hidden" name="ord_cam" 		id="ord_cam" 			value="<?php echo $ord_cam;?>" />
<input type="hidden" name="ord_ca" 			id="ord_ca" 			value="<?php echo $ord_ca;?>" />
<input type="hidden" name="ord_home" 		id="ord_home" 			value="<?php echo $ord_home;?>" />
<input type="hidden" name="ord_home_acct" 	id="ord_home_acct" 		value="<?php echo $ord_home_acct;?>" />
<input type="hidden" name="ord_home_owner" 	id="ord_home_owner" 	value="<?php echo $ord_home_owner;?>" />
<input type="hidden" name="ord_home_house" 	id="ord_home_house" 	value="<?php echo $ord_home_house;?>" />
<input type="hidden" name="ord_home_street" id="ord_home_street" 	value="<?php echo $ord_home_street;?>" />
<input type="hidden" name="ord_home_unit" 	id="ord_home_unit" 		value="<?php echo $ord_home_unit;?>" />
<input type="hidden" name="ord_home_city" 	id="ord_home_city" 		value="<?php echo $ord_home_city;?>" />
<input type="hidden" name="ord_home_state" 	id="ord_home_state" 	value="<?php echo $ord_home_state;?>" />
<input type="hidden" name="ord_home_zip" 	id="ord_home_zip" 		value="<?php echo $ord_home_zip;?>" />
<input type="hidden" name="ord_home_blocked" id="ord_home_blocked" 	value="<?php echo $ord_home_blocked;?>" />
<input type="hidden" name="ord_prod_id" 	id="ord_prod_id" 		value="<?php echo $ord_prod_id;?>" />
<input type="hidden" name="ord_report_type" id="ord_report_type" 	value="<?php echo $ord_report_type;?>" />
<input type="hidden" name="ord_report_form" id="ord_report_form" 	value="<?php echo $ord_report_form;?>" />
<input type="hidden" name="ord_adden_id" 	id="ord_adden_id" 		value="<?php echo $ord_adden_id;?>" />
<input type="hidden" name="ord_lender_id" 	id="ord_lender_id" 		value="<?php echo $ord_lender_id;?>" />
<input type="hidden" name="ord_update_for" 	id="ord_update_for" 	value="<?php echo $ord_update_for;?>" />
<input type="hidden" name="ord_status_next" id="ord_status_next"	value="<?php echo $ord_status_next;?>" />
<input type="hidden" name="ord_fee_report"	id="ord_fee_report"		value="<?php echo $ord_fee_report;?>" />
<input type="hidden" name="ord_fee_lender"	id="ord_fee_lender"		value="<?php echo $ord_fee_lender;?>" />
<input type="hidden" name="ord_fee_inspection" id="ord_fee_inspection" value="<?php echo $ord_fee_inspection;?>" />
<input type="hidden" name="ord_fee_rush"	id="ord_fee_rush"		value="<?php echo $ord_fee_rush;?>" />
<input type="hidden" name="ord_fee_printing" id="ord_fee_printing"	value="<?php echo $ord_fee_printing;?>" />
<input type="hidden" name="ord_ship_method" id="ord_ship_method" 	value="<?php echo $ord_ship_method;?>" />
<input type="hidden" name="ord_3rd_party_ship" id="ord_3rd_party_ship" 
	value="<?php echo $ord_3rd_party_ship;?>" />

<input type="hidden" name="ord_rqstr_id" 	id="ord_rqstr_id"		value="<?php echo $ord_rqstr_id;?>" />
<input type="hidden" name="old_rqstr_email" id="old_rqstr_email" 	value="<?php echo $old_rqstr_email;?>" />

<input type="hidden" name="blocked_cc_rqstr"	id="blocked_cc_rqstr"	
	value="<?php echo $blocked_cc_rqstr;?>" />
<input type="hidden" name="blocked_esc_rqstr"	id="blocked_esc_rqstr"	
	value="<?php echo $blocked_esc_rqstr;?>" />

<input type="hidden" name="payor_relationship"	id="payor_relationship"	
	value="<?php echo $payor_relationship;?>" />

<table style="width:99%">
    <tr><td colspan="2" style="height:15px"></td></tr>
    <tr>
    	<td style="vertical-align:top">
        	<table>
            	<tr id="CAMRow">
                    <td style="width:5px">&nbsp;</td>
                    <td style="width:150px"><?php
                    	if ($cam_type == "C") 	echo "Collection Agency:";
                    	else echo "Management Firm:";?>
                    </td>
			        <td><b><?php echo $camname;?></b></td>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                    <td>Association Name:</td>
                    <td><b><?php echo $assnname;?></b></td>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                    <td>Home Address:</td>
                    <td><b><?php echo $addr;?></b></td>
                    <td>&nbsp;</td>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                    <td>City/State/Zip:</td>
                    <td colspan="2"><b><?php echo $csz;?></b></td>
                </tr><?php
			if ($ord_update_for > '') { ?>
                <tr>
                    <td>&nbsp;</td>
                    <td>Update For:</td>
                    <td colspan="2"><b><?php echo $ord_update_for;?></b></td>
                </tr><?php
            } ?>
                
			</table>
        </td>
        <td style="vertical-align:top">
        	<table style="padding:1px; float:right">
            	<tr><td style="text-align:left"><a href="javascript: Cancelled()">Don't Enter This Order</a></td></tr>            	
            	<tr><td style="text-align:left"><a href="javascript: SubmitIt('later')">Finish This Order Later</a></td></tr>
            	<tr><td style="height:8px"></td></tr><?php						
				if (!$ord_update_for > '') { ?>
                    <tr><td style="text-align:left">
                        <a href="javascript: SubmitIt('newhome')">Change Home/Association</a>
                    </td></tr> 
        			<tr><td style="text-align:left">
                    	<a href="javascript: SubmitIt('newreport')">Change Report Type</a>
                    </td></tr><?php
                    if ($lender) { ?>
                    	<tr><td style="text-align:left"><?php
                    	if ($ord_lender_id == -1) { ?>
                    		<a href="javascript: SubmitIt('changelender')">Add Custom Lender Form</a><?php
                    	} else { ?>
                    		<a href="javascript: SubmitIt('changelender')">Change Custom Lender Form</a><?php
                    	} ?>
                    	</td></tr><?php
                    }
				} ?>
   			</table>
        </td>
    </tr>         

<?php
if ($ord_report_type == "Occupancy" || $ord_report_type == "CAInfo") { ?>
	<tr>
    	<td colspan="2" style="text-align:center; height:35px; 
 		vertical-align:bottom; color:rgb(#a00000); font-size:larger">
        	<b>Confirm the report information and click the button at the bottom to continue.</b>
        </td>
    </tr><?php
		
	} else { ?>
	<tr>
    	<td colspan="2" style="text-align:center; height:35px; 
 		vertical-align:bottom; color:rgb(#a00000); font-size:larger">
        	<b>Select your order options and click the button at the bottom to continue.</b>
        </td>
    </tr><?php
		if (strlen($ord_update_for) > 0) { ?>
		<tr>
			<td colspan="2" style="color:red; padding-top:10px; padding-bottom:10px; 
				font-size:110%; text-align:center">
				<b>Updated reports have limited options available.</b>
			</td>
		</tr><?php
		} ?>	
    <tr>
    	<td colspan="2" class="adiblue" style="text-align:center; height:25px">
        	<b>A yellow background indicates missing required information.</b>
        </td>
    </tr>	
    <?php 
    if ($ut == "Public User") { ?>
	    <tr>
	    	<td colspan="2" style="color:red; text-align:center; padding-top:10px; padding-bottom:0px">
	        	<span style="font-size:115%">
	        		<b>Be sure that all email addresses provided are 
				current and correct.</b>
	        	</span>
	        </td>
	    </tr>
	    <tr>
	    	<td colspan="2" class="adiblue" style="text-align:center; padding-top:5px; padding-bottom:0px">
	    		<b>If an email address you provide here bounces, your order will be placed on &quot;Hold&quot;.<br>No work will be done on your order until a correction is received.</b>
	        </td>
	    </tr>
<?php
	} // end of public user
} // end of not occupancy or ca_info ?> 
</table>

<table>
	<tr>
    	<td class="grphead" colspan="2">Report Type</td>
    </tr>
    <tr>
    	<td style="width:10px">&nbsp;</td>
        <td style="font-size:110%">
        	<b><?php echo $report_name;
//        	if ($ord_lender_id > 0) echo '<br>' . $lender_form;?></b>
        </td>
    </tr>
    
<?php if ($ord_lender_id > -1) { 
	if ($ord_lender_id == 0) $txt = "View Uploaded Form";
	else $txt = 'View Sample Automated Lender Form'; ?>
    <tr>
    	<td style="width:10px">&nbsp;</td>
        <td>
        	<a href="javascript: ViewLender()"><?php echo $txt;?></a>
    </tr><?php
} ?>
    
</table>

<table id="rqstrTbl">
	<tr>
    	<td style="vertical-align:top">
        	<table>
				<tr>
					<td class="grphead" colspan="3" style="padding-bottom:5px">
						Requestor Information
					</td>
				</tr>
                <tr>
                    <td style="text-align:right">*</td>
                    <td style="height:30px">Email</td>
                    <td>
                    	<input type="text" name="ord_rqstr_email" id="ord_rqstr_email" 
                    		autocomplete="nope" value="<?php echo $ord_rqstr_email;?>"
                    		size="40" onchange="ChangedRqstr('ord_rqstr_email')" />
                	</td>
                </tr>
                <tr>
                    <td style="text-align:right">*</td>
                    <td style="width:120px">Name</td>
                    <td>
                    	<input type="text" name="ord_rqstr_name" id="ord_rqstr_name"  
                        	size="30" autocomplete="nope" 
                        	onchange="ProperCase('ord_rqstr_name')" 
                        	value="<?php echo $ord_rqstr_name;?>" 
                        />
                        <span style="font-size:75%; color:silver; padding-left:20px">
                        	<?php echo $ord_rqstr_id;?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                    <td>Company</td>
                    <td>
                    	<input type="text" name="ord_rqstr_company" id="ord_rqstr_company" 
                    		size="30" autocomplete="nope" 
                    	    onchange="ProperCase('ord_rqstr_company')" 
                    	    value="<?php echo $ord_rqstr_company;?>" 
                    	/>
                	</td>
                </tr>
                <tr id="rowRqstrAddr">
                    <td style="text-align:right">*</td>
                    <td>Address</td>
                    <td>
                    	<input type="text" name="ord_rqstr_addr" id="ord_rqstr_addr" 
                    		size="30" autocomplete="nope"
	                        onchange="ProperCase('ord_rqstr_addr')" 
	                        value="<?php echo $ord_rqstr_addr;?>" 
	                    />
                    </td>
                </tr>
                <tr id="rowRqstrCSZ">
                    <td style="text-align:right">*</td>
                    <td>City/State/Zip</td>
                    <td>
                    	<input type="text" name="rqstr_city" id="rqstr_city" size="20"
                    		autocomplete="nope" value="<?php echo $rqstr_city;?>" 
                    		onchange="ProperCase('rqstr_city')" />&nbsp;
                    	<select name="rqstr_state" id="rqstr_state" onchange="Changed()">
                    		<option value="??"<?php 
                    			if ($rqstr_state == "??") echo ' selected';?>>??</option>
		            	<?php StatesList2($rqstr_state, "USA", false);?>
                    	</select>&nbsp;
                    	<input type="text" name="rqstr_zip" id="rqstr_zip" size="7"
                    		autocomplete="nope" value="<?php echo $rqstr_zip;?>" 
                    		onchange="ChangedZip('rqstr_zip')" />
                    </td>
                </tr>
                <tr>
                    <td style="text-align:right">*</td>
                    <td>Phone</td>
                    <td style="padding-bottom:10px">
                    	<input type="text" name="ord_rqstr_phone" id="ord_rqstr_phone" 
                        	size="20" autocomplete="nope" 
                    		value="<?php echo $ord_rqstr_phone;?>"
                    		onchange="ChangedPhone('ord_rqstr_phone')" 
                    	/>
                    </td>
                </tr>
                <tr>
                	<td style="text-align:right">*</td>
                    <td>Relationship:</td>
                    <td>
                    	<select name="ord_rqstr_rel" id="ord_rqstr_rel"
                    		onchange="ChangedRqstr('ord_rqstr_rel')" ><?php
                    		$sql = "SELECT lu_value FROM lu_user_relationship "
                    			. "WHERE user_list = 'Y'";
                    		OptionsFromQuery($sql, 0, 0, $ord_rqstr_rel);?>
                    	</select>&nbsp;&nbsp;
                    </td>           
                </tr>
            </table>
        </td>
        <td style="width:25px">&nbsp;</td>
        
        <td id="colUserAdd" style="vertical-align:top">
        	<table>
        		<tr>
        			<td style="color:red; font-weight:bold; padding-top:20px; padding-bottom:5px">
        				* Enter Requestor information first. *
        			</td>
        		</tr>
            	<tr>
            		<td>
                  		<b>Instructions for Requestor Info:</b>
                  	</td>
                </tr>
      			<tr>
                	<td>
                    	<ol style="margin-left:10px">
                        	<li>Enter the email address of the Requestor and hit Tab.</li>
                            <li>We will search for that email in the user database. If found, the info will be loaded.</li>
                            <li>If not found, double-check the email address. If correct, they are not currently a user<br>and you must type in the other information.</li>
                        </ol>
                    </td>
                </tr>
                <tr>
                	<td colspan="2">
                    	<span style="font-size:80%; padding-left:10px">
                    		<a href="javascript: ClearRqstr()">Clear Requestor Info</a>
                    	</span>
                	</td>
                </tr>
            </table>
        </td>

        <td id="rqstr_is_user" style="vertical-align:top">
        	<table>
        		<tr>
        			<td style="font-size:110%; padding-top:20px; padding-bottom:5px">
        				&nbsp;
        			</td>
        		<tr>
        			<td class="adiblue">
        				<b>Requestor is a registered user.</b>
        			</td>
        		</tr>
			    <tr id="rowRqstrNoCC" style="display:none">
			        <td colspan="3" style="text-align:left; padding-top:5px; 
			        	color:red; font-weight:bold">
						This requestor is blocked from paying by credit card.
			        </td>
			    </tr>
			    <tr id="rowRqstrNoAtClosing" style="display:none">
			        <td colspan="3" style="text-align:left; padding-top:5px; 
			        	color:red; font-weight:bold">
						This requestor is blocked from paying at closing.
			        </td>
			    </tr>
        		<tr>
        			<td style="padding-top:5px; font-size:85%"><b>If the reqestor's information needs to be edited, use the link<br>on the Order Information page after the order is entered.</b></td>
        		</tr>
                <tr>
                	<td style="font-size:80%; padding-top:10px">
                    		<a href="javascript: ClearRqstr()">Change Requestor</a>
                	</td>
                </tr>
        	</table>
        </td>
    </tr>
</table>

<table id="closing">
	<tr><td class="grphead" colspan="4">
<?php
		if ($lender) { ?>
			Loan Information<?php
		} else { ?>
			Closing Information<?php
		} ?>
	</td></tr>

    <tr id="xferRow">
    	<td style="width:10px">&nbsp;</td>
    	<td colspan="3" style="height:30px"><?php 
    		if ($ord_report_type == "Disclosure") { ?>
				<span style="color:red; font-weight:bold">
					This report is for a transfer of ownership <u>only</u>. If needing a re-fi / payoff, click 
					<a style="color:red; font-weight:bold" href="javascript: NoRefi()">here</a>.</span>
			<?php
			} elseif ($ord_report_type == "ACCert" && $ord_cam == 12) { ?>
				<span style="color:red; font-weight:bold">
					This report is for an assessment payoff <u>only</u>. If re-financing or ownership is being transferred, click 
					<a style="color:red; font-weight:bold" href="javascript: NoTransfer()">here</a>.</span>
			<?php
			} elseif ($lender) { ?>
    			Is this report for a purchase or for a refinance?<?php
    		} else { ?>
    			Is this report for a transfer of ownership or for a re-fi / payoff?<?php
    		} ?>
			<span id="refiRadios">
				&nbsp;
				<input type="radio" name="ord_transfer" id="ord_transfer" value="Y" 
					<?php if ($ord_transfer != "N") echo 'checked ';?>onclick="ChangedRefi()" />
					<?php if ($lender) echo 'Purchase';
					else echo "Transfer";?>
				&nbsp;
				<input type="radio" name="ord_transfer" id="ord_transfer" value="N" 
					<?php if ($ord_transfer == "N") echo 'checked ';?>onclick="ChangedRefi()" />
					<?php if ($lender) echo "Refinance"; 
					else echo "Re-fi / Payoff";?>
			</span>
        </td>
    </tr>

	<tr id="escNumRow">
    	<td id="esc1" style="width:10px; text-align:right"><?php 
			if ($prod_escrow_number == "R") echo "*";?>
        </td>
    	<td id="esc2" style="width:190px"><?php 
			if ($lender) 							echo "Loan Number:&nbsp;";
			elseif ($ord_report_type == "Escrow") 	echo "Escrow Number:&nbsp;";
			else echo "Closing/Escrow Number:&nbsp;"; ?>
		</td>
		<td id="esc3" colspan="2">
            <input type="text" name="ord_escrow_num" id="ord_escrow_num" size="12" 
            	onchange="javascript: ChangedLoanNum()" 
                value="<?php echo $ord_escrow_num;?>" />
		</td>
    </tr>
	<tr id="closeDateRow">
        <td id="dte1" style="width:10px; text-align:right"><?php if ($prod_closing_date == "R") echo "*";?></td>
        <td id="dte2" style="width:190px">Anticipated Closing Date:&nbsp;</td>
		<td id="dte3" colspan="2">
			<input type="text" name="ord_closing_date" id="ord_closing_date" size="12" value="<?php 
				if (GoodDate($ord_closing_date)) 
					echo date("M d, Y", strtotime($ord_closing_date));
				else echo '';?>" onchange="ChangedClosingDate()" />
                <span style="font-size:80%; color:rgb(#a00000)">&nbsp;mm/dd/yyyy</span>
        </td>
	</tr>
<?php 
    if ($prod_closing_date == "R" && $ord_transfer == "Y" && !$ord_report_type == "Escrow") { ?>
	<tr>
		<td>&nbsp;</td>
		<td colspan="3">
			(If there is not yet an accepted offer, click <a href="javascript: NoClosingDate()">here</a>.)
		</td>
	</tr>
<?php
	} ?>
</table>


<?php 
// This section contains special logic for CMI, HMC, PMC and RMI.
?>
<table id="sellerTbl" style="table-layout:fixed">
    <tr>
    	<td class="grphead" colspan="3">
			<?php if ($ord_report_type == "Escrow") echo "Seller Information"; else echo "Current Owner(s)";?>
		</td>
    </tr>
    <tr id="sellerReqdRow">
    	<td style="height:30px; width:10px">&nbsp;</td>
        <td colspan="2">The name(s) of the current owner(s) are required for this order.</td>
    </tr>
    <tr id="sellerOptRow">
    	<td style="height:30px; width:10px">&nbsp;</td>
        <td colspan="2">Please enter the name(s) of the current owner(s), if known.</td>
    </tr>
    <tr>
    	<td style="width:10px; text-align:right"><?php
        	if ($prod_seller_info == "R") echo '*';
			else echo "&nbsp;";?>
        </td>
    	<td style="width:120px">Name(s):</td>
    	<td style="width:450px">
			<input type="text" name="ord_seller_name" id="ord_seller_name" 
				size="30" autocomplete="nope"     
            	onchange="ChangedSeller()" 
            	value="<?php echo $ord_seller_name;?>" />
		</td>
    </tr>
</table>

<table id="buyer" style="width:99%">
    <tr>
    	<td class="grphead" colspan="3"><?php
    		if ($lender) {
    			echo "Borrower(s)";
    		} else {
    			echo "Buyer Information";
    		} ?>
    	</td>
    </tr>
    <tr id="buyerMsg">
    	<td style="width:10px">&nbsp;</td>
        <td colspan="3" style="padding-bottom:5px"><?php
        	if ($prod_buyer_info == "N" || $prod_buyer_info == "Y") {
				echo 'If known, please provide information on the ' . $buyer_type . ':';
			} else {
				echo 'Management requires that you provide information on the ' . $buyer_type . ':';
			}  ?>
		</td>
    </tr>
    <tr id="CMGmsg" style="display:none">
    	<td style="width:10px">&nbsp;</td>
    	<td class="adiblue" style="font-size:90%; font-weight:bold; padding-bottom:10px">
<i>Management requires the name(s) and a valid email address for the Buyer(s). Each time this order is delivered, the email address you provide here will be sent a separate email with a link used for downloading the Resale Package.</i>
    	</td>
    </tr>
    <tr id="CMImsg" style="display:none">
    	<td style="width:10px">&nbsp;</td>
    	<td class="adiblue" style="font-size:90%; font-weight:bold; padding-bottom:10px">
    		<i>Management requires the name(s) and a valid email address for the Buyer(s) so that they can be sent a &quot;Welcome Package&quot; after the closing. In addition, the email address will be used in the future to provide important association information to the 
			Buyer(s).</i>
    	</td>
    </tr>
    <tr id="HMCmsg" style="display:none">
    	<td style="width:10px">&nbsp;</td>
    	<td class="adiblue" style="font-size:90%; font-weight:bold; padding-bottom:10px">
    		<i>Management requires the name(s), phone number, and valid email address of the Buyer(s).</i>
    	</td>
    </tr>
    <tr>
    	<td style="width:10px">&nbsp;</td>
    	<td style="color:red; font-weight:bold; padding-bottom:5px"><?php
    		if ($lender) { ?>
    			The name(s) you enter here will appear as the "Borrower" on the Lender Report<?php 
    				if ($ord_lender_id > -1) echo ' and on your Custom Form';
    		} else { ?>
    			The name(s) you enter here will appear as the "Buyer" on the <?php echo $prod_display_name;
    		} ?>.
    	</td>
    </tr>
    <tr id="buyerInstr">
    	<td>&nbsp;</td>
    	<td class="mednote">
    		<ul style="margin-left:0px; margin-top:5px">
<li>For the Name<?php
if ($prod_buyer_agent_allow == "N") {
	if ($prod_buyer_info == "E") echo " and Email";
	if ($prod_buyer_info == "P") echo ", Email, and Phone";
} ?>, do <u>not</u> enter info for an Attorney, Realtor, or Title Company/Lender employee - Only that of the Buyer(s).</li>
<li id="buyerlistagent">You may enter the email address and/or phone number of an Attorney or Realtor representing the <?php echo $buyer_type;?>.</li>
<li>The email address and phone number are for management's use and do not appear on the report, but may be exposed to others who are copied on this order.</li>
<li>The email address you enter will <u>not</u> be copied on &quot;regular&quot; emails for this order unless you include it under &quot;Additional Emails&quot;, below.</li>
<li id="buyerlistreqd">If you do not have information that is required, click 'Finish This Order Later', above right, and come back when it is available.</li>
<li>If the name you provide is incorrect on the report, you must order, and pay for, a new report.</li>
			</ul>
		</td>
	</tr>
	
	<tr id="borrowerInstr">
    	<td>&nbsp;</td>
    	<td class="mednote">
    		<ul style="margin-left:0px; margin-top:0px; margin-bottom:0px">
				<li>Do <u>not</u> enter the name of an Attorney, Realtor, or Lender employee - Only that of the Borrower.</li>
				<li>This person will <u>not</u> be sent emails related to this order unless you include them in "Additional Email Addresses", below.</li>
			</ul>
		</td>
 	</tr>
</table>

<table id="buyer2">
    <tr id="buyername">
    	<td id="buyernamereqd" style="text-align:right; font-weight:bold">&nbsp;</td>
        <td style="width:150px"><?php echo $buyer_type;?> Name(s):</td>
    	<td>
			<input type="text" name="ord_buyer_name" id="ord_buyer_name" 
				size="30" autocomplete="nope"
            	onchange="ChangedBuyer()" 
            	value="<?php echo $ord_buyer_name;?>" />&emsp;
        </td>
    	<td id="BuyerUnknownLink" style="vertical-align:middle">
            	<a href="javascript: BuyerUnknown()"><?php echo $buyer_type;?> not yet known.</a>
        </td>
    </tr>
    <tr id="buyeremail">
    	<td id="buyeremailreqd" style="text-align:right; font-weight:bold; height: 30px;"></td>
        <td style="height: 30px"><?php
        	if ($prod_buyer_agent_allow == 'Y') {
        		echo "Contact ";
        	} else {
        		echo $buyer_type . " ";
        	} ?>Email:
        </td>
        <td style="height: 30px">
			<input type="text" name="ord_buyer_email" id="ord_buyer_email" 
				size="40" autocomplete="nope" value="<?php echo $ord_buyer_email;?>"
				onchange="ChangedBuyerEmail()" />
        </td>
        <td style="height: 30px"></td>
    </tr>
    <tr id="buyerphone">
    	<td id="buyerphonereqd" style="text-align:right; font-weight:bold">&nbsp;</td>
        <td><?php
        	if ($prod_buyer_agent_allow == 'Y') {
        		echo "Contact ";
        	} else {
        		echo $buyer_type . " ";
        	} ?>Phone:
		</td>
        <td>
			<input type="text" name="ord_buyer_phone" id="ord_buyer_phone" 
				size="25" autocomplete="nope" 
				value="<?php echo $ord_buyer_phone;?>"
				onchange="ChangedPhone('ord_buyer_phone')" />
		</td>
		<td>&nbsp;</td>
    </tr>
</table>

<table id="inspect">
<!--
    Showing of table is controlled by javascript based upon CA setting.
    If "N", this table doesn't show.  If "Y", it does.
    If Y, inspection is optional unless required/included by product.	
-->
    <tr>
    	<td class="grphead" colspan="2">Covenant Inspection</td>
    </tr>
    <tr>
    	<td style="width:10px; height:25px">&nbsp;</td>
        <td><?php
			$Imsg = 'no insp info';
			if ($prod_inspections_enable == "R") {
				if ($ord_inspect == "Y") {
					$Imsg = "<b>Note: For this report, the association requires " 
						. strtolower(substr($cam_inspections_text, 0, 1)) 
						. substr($cam_inspections_text, 1) . "</b><br>The fee of $"
						. number_format($cam_inspections_cam + $cam_inspections_us, 2) 
						. " will be added to the cost of this order.";
/*						
					if ($cam_inspections_force == "Y") {
						$Imsg .= '<br><b><i>If an inspection has been completed in the last ' 
							. $cam_inspections_days . ' days, this charge will be removed.</i></b>';
					}
*/					
				} else {
					$Imsg = "No additional inspection is required for this order.";
				}
			} elseif ($prod_inspections_enable == "I") {
				if ($ord_inspect == "Y") {
					$Imsg = "An on-site inspection is included in the cost of this report.";
				} else {
					$Imsg = "No additional inspection is required for this order.";
				}
			} else {
				$Imsg = "For an additional fee, management offers a " 
					. strtolower(substr($cam_inspections_text, 0, 1)) 
					. substr($cam_inspections_text, 1);
			}
			echo $Imsg; ?>
        </td>
    </tr>
    
    <tr id="inspectcheck"><!-- Note: this only shows if prod_inspections_enable = "Y". -->
        <td style="height:30px">&nbsp;</td>
        <td>
        	<input type="checkbox" name="ord_inspect" id="ord_inspect" <?php
        		if ($ord_inspect == "Y") echo 'checked ';?>
        		onclick="ChangedOption('ord_inspect')"/>
        	<span id="insp_msg">
        		&nbsp;Covenant Inspection Requested - $<?php 
        		echo number_format($cam_inspections_cam + $cam_inspections_us, 2);?>&nbsp; additional charge.
        	</span>
    	</td>
    </tr>
</table>

<table id="rush">	<!-- This is only visible if rush processing is offered by the client. -->
    <tr>
    	<td class="grphead" colspan="2">Rush Processing</td>
    </tr>
	<tr>
    	<td style="width:10px">&nbsp;</td>
        <td style="line-height:1.25">
        	<span id="stdDelMsg">
        		Standard delivery is <b><i>"<?php echo $prod_reg_text;?>"</i></b>
        	</span>
        	<span id="rushDelMsg"><?php
            	if ($prod_rush_offer == "Y") {	
            		echo '<br>Rush Service is <b><i>"' . $prod_rush_text . '"</i></b>'; 
            	} ?>
            </span>
        </td>
    </tr>
    
	<tr id="paymenttime">
		<td>&nbsp;</td>
		<td id="paymenttimetext" class="mednote" syle="padding-bottom:2px">
			Delivery date is calculated from day credit card is pre-approved or other payment is received by management.
		</td>
	</tr>
 
    <tr>
    	<td>&nbsp;</td>
        <td><?php
        	if ($prod_rush_offer == "Y") { ?>
	        	<input type="checkbox" name="ord_rush" id="ord_rush" onclick="ChangedRush()"<?php 
					if ($ord_rush == "Y") echo " checked";?> />&nbsp;<?php 
					echo 'Rush Service Requested - $' . number_format($prod_rush_upcharge, 2)
						. ' additional charge.';
			} else { ?>
				<input type="hidden" name="ord_rush" id="ord_rush" value="N" />
				(Rush service is not available for this report.)<?php
			} ?>
		</td>
    </tr>

<?php
if ($ord_home_blocked == "Y") {	?>
	<tr>
		<td>&nbsp;</td>
        <td style="font-size:80%; color:#FF0000"><b>Due to issues with this home, rush service levels cannot be guaranteed but we will process your order as quickly as possible.</b>
        </td>
    </tr><?php 
} ?>
    
</table>

<table>
	<tr>
		<td class="grphead">Report Delivery</td>
	</tr>
</table>

<table id="hardcopyNo" style="margin-left:20px">
	<tr><?php
		if ($ord_report_type == "CAInfo" || $ord_report_type == "Occupancy") { ?>
		<td>You will receive an email with your report attached.</td><?php
		} else { ?>
        <td>Your order will be delivered via email.</td><?php
        } ?>
    </tr>
</table>


<table id="hardcopyOffered" style="margin-left:20px">
	<tr id="emailedordermsg" style="height:30px">
        <td>Delivery via email/file download is included in the report cost.&ensp;You can add CC:'s in <?php
			if ($ord_home_state == "NV" && $ord_report_type == "Escrow") {
				echo 'Other Interested Parties, below.';
			} else {
				echo 'Additional Email Addresses, below.';
			} ?>
        </td>
    </tr>
    <tr>
       	<td><input type="checkbox" name="ord_print" id="ord_print" onclick="ChangedPrint()" <?php 
			if ($ord_print == "Y") echo 'checked ';?>/>&nbsp;Provide Hardcopy  ($<?php 
			echo number_format($prod_printing_charge + $prod_handling_charge, 2);
			?>&nbsp;charge for printing &amp; handling.  Shipping is additional.)
        </td>
    </tr>
    <tr>
        <td class="mednote" style="padding-top:5px">
            <b>&nbsp;Hardcopy can only be shipped to US addresses.</b>
        </td>
    </tr>
</table>

<table id="deliveryinfo" style="margin-left:20px; margin-top:10px">
    <tr>
        <td>How would you like your order delivered?&nbsp;&nbsp;</td>
        <td>
       	    <select name="shipoption" id="shipoption" onchange="ChangedShipping()" ><?php
       	    	OptionsFromArray3($aryShipping, $shipoption);?>
            </select>&nbsp;
        </td>
     </tr>
     <tr>
        <td>Estimated Shipping Charge</td>
        <td>
        	<input type="text" name="shipfeetext" id="shipfeetext" value="" 
            	size="24" style="border:none; color: #000000" readonly />
 		</td>
     </tr>
</table>

<table id="shiptable" style="margin-left:20px">
    <tr>
    	<td colspan="3">Deliver To:</td>
    </tr>
    <tr>
    	<td style="width:10px; text-align:right">&nbsp;</td>
		<td colspan="2" class="adiblue" style="height:30px; font-size:80%">
			<b><u><i>Please</i></u> be certain that the email address you provide is accurate.</b>
        </td>
    </tr>
    <tr>
    	<td style="text-align:right">*</td>
        <td>Email</td>
        <td>
        	<input type="text" name="ord_ship_email" id="ord_ship_email" 
        		size="40" value="<?php echo $ord_ship_email;?>"
        		onchange="ChangedEmail('ord_ship_email')" />
        </td>
    </tr>
	<tr>
    	<td style="text-align:right">*</td>
    	<td>Name</td>
        <td>
        	<input type="text" name="ord_ship_name" id="ord_ship_name" 
        		size="30" autocomplete="nope"
            	onchange="ProperCase('ord_ship_name')" 
            	value="<?php echo $ord_ship_name;?>" />
        </td>
    </tr>
	<tr>
    	<td>&nbsp;</td>
    	<td>Company</td>
    	<td><input type="text" name="ord_ship_company" id="ord_ship_company" 
    			size="30" autocomplete="nope"
        		onchange="ProperCase('ord_ship_company')" 
        		value="<?php echo $ord_ship_company;?>" />
        </td>
    </tr>
	<tr id="shipextraRow">
    	<td style="text-align:right">&nbsp;</td>
    	<td>Extra Address</td>
    	<td><input type="text" name="ord_ship_extra" id="ord_ship_extra" 
    			size="30" autocomplete="nope"
        		onchange="ProperCase('ord_ship_extra')" 
        		value="<?php echo $ord_ship_extra;?>" />
        </td>
    </tr>
	<tr id="shipaddrRow">
    	<td style="text-align:right">*</td>
    	<td>Street/PO Box&nbsp;&nbsp;</td>
    	<td><input type="text" name="ord_ship_addr" id="ord_ship_addr" 
    			size="30" autocomplete="nope"
        		onchange="ChangedShipAddress()" 
        		value="<?php echo $ord_ship_addr;?>" />
        </td>
    </tr>
	<tr id="shipcszRow">
    	<td style="text-align:right">*</td>
    	<td>City/State/Zip&nbsp;&nbsp;</td>
        <td>
        	<input type="text" name="ord_ship_city" id="ord_ship_city" 
        		size="20" autocomplete="nope"
            	onchange="ProperCase('ord_ship_city')" 
            	value="<?php echo $ord_ship_city;?>" />&nbsp;
            <select name="ord_ship_state" id="ord_ship_state" onchange="Changed('ShipState')" >
            	<option value="??"<?php if ($ord_ship_state == "??") 
            		echo ' selected';?>>??</option>
            	<?php StatesList2($ord_ship_state, "USA", false);?>
            </select>&nbsp;
            <input type="text" name="ord_ship_zip" id="ord_ship_zip" 
            	size="10" autocomplete="nope"
            	onchange="ChangedZip('ord_ship_zip')" 
            	value="<?php echo $ord_ship_zip;?>" />
        </td>
    </tr>
    <tr>   
    	<td style="text-align:right">*</td>
        <td>Phone&nbsp;&nbsp;</td>
        <td>
        	<input type="text" name="ord_ship_phone" id="ord_ship_phone" 
        		size="20" autocomplete="nope"
        		value="<?php echo $ord_ship_phone;?>" 
        		onchange="ChangedPhone('ord_ship_phone')"/>
        </td>
    </tr>
</table>

<table id="pmt" style="margin-bottom:0px">
	<tr>
    	<td class="grphead" colspan="3">Payment Method</td>
    </tr>
    
    <tr>
    	<td style="width:10px; padding-bottom:0px; padding-left:10px">&nbsp;</td>
        <td style="padding-bottom:0px; text-align:left">
        	<span id="pmtmethlist" style="padding-right:5px">
                <select name="ord_payment_method" id="ord_payment_method"
                	onchange="ChangedPmtMethod(false)" ><?php
        			OptionsFromArray2($aryPayment, $ord_payment_method);?>               		 
            	</select>
            </span>
        	<span id="pmtmethmsg" style="font-weight:bold"></span>
        </td>
    </tr>
    
    <tr id="pmtmethpublic">
    	<td style="width:10px">&nbsp;</td>
    	<td style="padding-top:2px, padding-bottom:5px">
    		<span style="color:red">
	    		<b>Payment must be received at management's office before any work can be done on this order.</b>
	    	</span>
	    	<ul class="mednote" style="margin-top:5px; margin-bottom:0px">
	    		<li id="public_pmt" style="padding-bottom:2px">(pmt type)</li><?php
	   				if ($ord_payment_method == "Check") { ?>
				<li>We do not accept electronic checks.</li><?php
					} ?>
				<li>The address will be provided on your order acknowlegement.</li>
				<li>Include a copy of the acknowledgement with your payment.</li>
    			<li>If payment is not received within 7 days of placing the order, the order may be automatically cancelled.</li>
    		</ul>
    	</td>
    </tr>
    
    <tr id="pmtmethcard">
    	<td style="width:10px">&nbsp;</td>
    	<td style="padding-top:2px, padding-bottom:5px">
    		<span style="color:red">
	    		<b>Please note:</b>
	    	<span>
	    	<ul class="mednote" style="margin-top:5px; margin-bottom:0px">
    			<li>Card info must be provided within 7 days of entering this order or the order may be automatically cancelled.</li>
    			<li>Our transactions will appear on the card statement as &quot;<?php echo $cam_alias;?>&quot;.</li>
    		</ul>
    	</td>
    </tr>
</table>

<table id="3rdPartyPmtTbl" style="margin-left:10px; margin-top:0px">
    <tr id="3rdPartyCheckboxRow">
    	<td style="width:10px; padding-bottom:0px">&nbsp;</td>
    	<td id="3rdPartyCheckbox" style="width:10px; padding-top:0px; vertical-align:top">
        	<input type="checkbox" name="ord_3rd_party_pmt" id="ord_3rd_party_pmt"
        		onclick="Changed3rd()"<?php 
        		if ($ord_3rd_party_pmt == "Y") echo ' checked';?> />
        </td>
        <td id="3rdPartyCkMsg" style="text-align:left; padding-top:0px; font-weight:bold">
        	Check this box if a third party will be paying for this order.
        </td>
    </tr>
    <tr id="3rdPartyMsg0"> <!-- Does not show if At Closing. -->
    	<td>&nbsp;</td>
    	<td colspan="2" style="padding-top:5px; padding-bottom:0px; color:red">
        	<b>By selecting 3rd Party Payment, you agree to pay all charges for this order should the third party's payment be reversed.</b>
    </tr>
    <tr id="3rdPartyMsg1"> <!-- Does not show if At Closing. -->
    	<td>&nbsp;</td>
    	<td colspan="2" style="padding-top:5px; padding-bottom:5px">
        	<span class="adiblue"><b>Please note the following:</b></span>
    		<ul class="mednote" style="margin-top:5px; margin-bottom:0px">
    			<li>Enter the <u>cardholder's</u> information, <u>only</u>. All fields are required.</li>
    			<li>If you enter information for someone other than the cardholder, it will be the payment default and may confuse the cardholder.</li>
    			<li><u>No work will be done on the order until the card information has been provided</u>.</li>
    			<li>The cardholder will be sent an email with a link to have their card pre-approved.</li>
    			<li>If the card is not pre-approved within 7 days of entering this order, the order may be automatically cancelled.</li>
    			<li>If you do not have, or are not willing to disclose, the cardholder's information, <u>uncheck 3rd Party Payment</u>.</li>
    			<li>You will then be responsibe for forwarding our emails with the payment link to the person making the payment.</li>
				<li>Be sure the cardholder knows that our transactions will appear as &quot;<?php echo $cam_alias;?>&quot; on their statement.</li>
			</ul>
        </td>
    </tr>
</table>

<table id="PmtAtClosingTbl" style="margin-left:35px; margin-top:5px">   
    <tr id="PmtAtClosingReqd">
    	<td style="padding-top:5px; font-size:110%; color:red">
    		<b><u>Note that payment for this order is expected even if the sale does not close.</u></b>
    	</td>
    </tr>
    <tr id="PmtAtClosingInfo">
    	<td class="mednote" style="padding-top:5px">
        	Enter the billing contact information for the escrow/title company or closing attorney.  This person <br>will be automatically copied on all emails relating to this order.
        </td>
    </tr>
    <tr>
		<td class="adiblue" style="padding-top:5px; line-height:1.5">
			<b><u><i>Please</i></u> be certain that the email address you provide is accurate.<?php
			if ($ut == "Public User") { ?>
				<br><span style="color:red">Bounced emails will result in your order being placed "On Hold", delaying delivery.</span><?php
			} ?>
			</b>
        </td>
    </tr>
    <tr>
    	<td>    
        	<table style="margin-top:2px">
            	<tr>
                	<td id="payoremailtitle" style="padding-right:15px">*Email Address</td>
                    <td>
                    	<input type="text" name="ord_payor_email" id="ord_payor_email"
                    	size="40" autocomplete="nope" onchange="ChangedEmail('ord_payor_email')" 
                    	value="<?php echo $ord_payor_email;?>" />
                    </td><?php
                if (!$lender) { ?>
                    <td style="padding-left:15px; font-size:80%">
				            	<a href="javascript: CopyBuyerToPayor()">Copy Buyer Info</a>
					</td><?php
				} ?>
                </tr>
                <tr>
                	<td id="payornametitle"style="padding-right:15px">*Contact Name</td>
                    <td>
                    	<input type="text" name="ord_payor_name" id="ord_payor_name"
                    	size="30" autocomplete="nope" 
                    	onchange="ProperCase('ord_payor_name')" 
                    	value="<?php echo $ord_payor_name;?>" />
                    </td>
                </tr>
                <tr id="payorcompanyrow">
                	<td style="padding-right:15px">*Company/Firm</td>
                    <td>
                    	<input type="text" name="ord_payor_company" id="ord_payor_company"
                    	size="30" autocomplete="nope" 
                    	onchange="ProperCase('ord_payor_company')" 
                    	value="<?php echo $ord_payor_company;?>" />
                    </td>
                </tr>
                <tr>
                	<td id="payorphonetitle" style="padding-right:15px">*Phone Number</td>
                    <td>
                    	<input type="text" name="ord_payor_phone" id="ord_payor_phone"
	                    	size="20" autocomplete="nope" 
	                    	onchange="ChangedPhone('ord_payor_phone')" 
	                    	value="<?php echo $ord_payor_phone;?>" />
                    </td>
                    <td style="font-size:80%; padding-left:15px">
                    		<a href="javascript:ClearPayor()">Clear These Fields</a>                    
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
    
<table id="emails">
    <tr>
    	<td class="grphead" colspan="2" style="padding-top:20px"><?php
    		if ($ord_home_state == "NV" && $ord_report_type == "Escrow") {
    			echo 'Other Interested Parties:';
    		} elseif ($ord_home_state == "NV" && $ord_report_type == "Disclosure"
    		  	   && $ord_update_for > '') {
    		  	echo 'Email Addresses';
    		} else {
    			echo 'Additional Email Addresses';
    		} ?>
    	</td>
    </tr>
    <tr id="addl_text">
    	<td style="width:10px; height:35px">&nbsp;</td>
        <td style="padding-bottom:5px">
<b>If you would like a CC: of this order's emails sent to other addresses, enter them here.</b>
			<ul class="mednote" style="margin-left:0px; margin-top:5px; margin-bottom:5px">
				<li>There is no need to add the emails that were entered above. <?php 
					if ($lender) echo "They are copied automatically.";
					else echo "Except for the Buyer, they are copied automatically.";?>
				</li>
				<li><u>Please verify that the email addresses you enter are accurate</u>.</li>
				<li>Separate multiple email addresses with a semi-colon.</li>
				<li>Additional Email Addresses that bounce will be dropped from the order without notifying you.</li> 
			</ul>
		</td>
    </tr>
    <tr id="addl_reg">
    	<td style="width:10px">&nbsp;</td>
        <td>
        	<input type="text" name="ord_addl_emails" id="ord_addl_emails" 
        		size="72" autocomplete="nope" 
        		value="<?php echo $ord_addl_emails;?>" 
        		onchange="ChangedEmail('ord_addl_emails')" />
		</td>
    </tr>
</table>

<table id="notes">
    <tr>
    	<td class="grphead" colspan="2">
    		Notes For This Order<span class="mednote" style="padding-left:20px">
    		(Notes are not visible to customer and do not appear on reports.)</span>
    	</td>
    </tr>
    <tr><td colspan="2" style="height:5px"></td></tr>
    <tr>
    	<td style="width:10px">&nbsp;</td>
        <td><?php TextAreaCreate("ord_notes", $ord_notes, 72);?></td>
    </tr>
    <tr><td colspan="2" style="height:20px"></td></tr>               
</table>

<table style="width:99%">    
	<tr>
    	<td style="text-align:center; height:50px">
			<input type="button" value="Next Step -&gt;" onclick="javascript: SubmitIt('continue')" />
        </td>
    </tr>
</table>    

<script type="text/javascript">
var closed_msg = "<?php echo $closed_msg;?>";
if (closed_msg > '') {
	closed_msg = "NOTE!\n" + closed_msg + "\nIf you wish to continue with this order, click OK. "
		+ "To abort this order now, click Cancel.";
	if (!(confirm(closed_msg))) {
		Cancelled();
	}
}
		
// Initialize form.
	var cam = "<?php echo $ord_cam;?>";
	var camtype = "<?php echo $cam_type;?>";
	var clntuser = "<?php if ($snusercam > 0) echo 'Y'; else echo 'N';?>";
	if (clntuser == "Y" || camtype == "I") document.getElementById('CAMRow').style.display = "none";

	var ownr = "<?php echo $ord_home_owner;?>";
	var esc = "<?php echo $prod_escrow_number;?>";
	var dte = "<?php echo $prod_closing_date;?>";
	var buy = "<?php echo $prod_buyer_info;?>";
	var agnt = "<?php echo $prod_buyer_agent_allow;?>";
	var rpt = "<?php echo $ord_report_type;?>";
	var meth = "<?php echo $ord_ship_method;?>";
	var seller = "<?php echo $prod_seller_info;?>";
	var xfer = RadioGet(document.adiNewOrder3['ord_transfer']);
	var ut = "<?php echo $ut;?>"

// Requestor Info. Not shown if Public User
	if (ut == "Public User") {
		document.getElementById("rqstrTbl").style.display = "none";
	} else {
		document.getElementById("rqstrTbl").style.display = "";
		cc = document.getElementById('blocked_cc_rqstr').value;
		es = document.getElementById('blocked_esc_rqstr').value;
		if (cc == 'Y') cc = ''; else cc = "none";
		if (es == 'Y') es = ''; else es = "none";
		document.getElementById('rowRqstrNoCC').style.display = cc;
		document.getElementById('rowRqstrNoAtClosing').style.display = es;
		
		var good = document.getElementById('ord_rqstr_id').value > -1;
		if (good) {
			document.getElementById('colUserAdd').style.display = "none";
			document.getElementById('rqstr_is_user').style.display = "";
			document.getElementById('ord_rqstr_email').style.borderStyle="none";
			document.getElementById('ord_rqstr_name').style.borderStyle="none";
			document.getElementById('ord_rqstr_company').style.borderStyle="none";
			document.getElementById('ord_rqstr_addr').style.borderStyle="none";
			document.getElementById('rqstr_city').style.borderStyle="none";
			document.getElementById('rqstr_state').style.borderStyle="none";
			document.getElementById('rqstr_zip').style.borderStyle="none";
			document.getElementById('ord_rqstr_phone').style.borderStyle="none";
			document.getElementById('ord_rqstr_rel').style.borderStyle="none";
			document.getElementById('ord_rqstr_email').disabled = true;
			document.getElementById('ord_rqstr_name').disabled = true;
			document.getElementById('ord_rqstr_company').disabled = true;
			document.getElementById('ord_rqstr_addr').disabled = true;
			document.getElementById('rqstr_city').disabled = true;
			document.getElementById('rqstr_state').disabled = true;
			document.getElementById('rqstr_zip').disabled = true;
			document.getElementById('ord_rqstr_phone').disabled = true;
			document.getElementById('ord_rqstr_rel').disabled = true;
			
		} else {
			document.getElementById('colUserAdd').style.display = "";
			document.getElementById('rqstr_is_user').style.display = "none";
			document.getElementById('ord_rqstr_email').disabled = false;			
			document.getElementById('ord_rqstr_name').disabled = false;
			document.getElementById('ord_rqstr_company').disabled = false;
			document.getElementById('ord_rqstr_addr').disabled = false;
			document.getElementById('rqstr_city').disabled = false;
			document.getElementById('rqstr_state').disabled = false;
			document.getElementById('rqstr_zip').disabled = false;
			document.getElementById('ord_rqstr_phone').disabled = false;
			document.getElementById('ord_rqstr_rel').disabled = false;
		}
	}
	
// Closing info.
	if (rpt == "CADocs" || rpt == "CAInfo" || rpt == "Occupancy") {
		document.getElementById('closing').style.display = "none";
		document.getElementById('sellerTbl').style.display = "none";
		document.getElementById('buyer').style.display = "none";
		document.getElementById('buyer2').style.display = "none";
		document.getElementById("ord_inspect").checked = false;
		document.getElementById("inspect").style.display = "none";
	} else {

	// Closing Date	& Escrow/Loan Number
		if (dte == "N") {
			document.getElementById("CloseDateRow").style.display = "none";
		}
		if (esc == "N") {
			document.getElementById("escNumRow").style.display = "none";
		}

	// Seller Info
		var ask = "<?php echo $prod_seller_info;?>";
		if (ask == "N") {
			document.getElementById('sellerTbl').style.display = "none";
		} else if (ask == "Y") {
			document.getElementById('sellerReqdRow').style.display = "none";
		} else {
			// Required
			document.getElementById('sellerOptRow').style.display = "none";
		}
			
	// Buyer Info	
		var NVResale = <?php if ($NV_Resale) echo "true"; else echo "false";?>;

		if (buy == "N" || xfer == 'N') {
			document.getElementById('buyer').style.display = "none";
			document.getElementById('buyer2').style.display = "none";
		
		} else {
			document.getElementById('buyer').style.display = "";
			document.getElementById('buyer2').style.display = "";
			
			if (cam == 12 && rpt == "Escrow") {
				document.getElementById("buyerMsg").style.display = "none";
				document.getElementById('CMImsg').style.display = "";
			}
			if (cam == 8 || cam == 495) {
				var rpt = "<?php echo $ord_report_type;?>";
				if (rpt != "NCRealtor") {
					document.getElementById("buyerMsg").style.display = "none";
					document.getElementById('HMCmsg').style.display = "";
				}
			}
			if (NVResale) {
				document.getElementById("buyerMsg").style.display = "none";
				document.getElementById('CMGmsg').style.display = "";
				// CMG does not allow buyer to be changed on an Update.
				// Admins CAN change it ChangeOrderOptions.
				var upt = "<?php echo $ord_update_for;?>";
				if (upt > '') {
					document.getElementById("ord_buyer_name").disabled = true;
					document.getElementById("ord_buyer_email").disabled = true;
					document.getElementById("ord_buyer_name").disabled = true;
				}
			}
			
			if (rpt == "Lender") {
				document.getElementById('buyerMsg').style.display = "none";
				document.getElementById('buyerInstr').style.display = "none";
				document.getElementById('buyernamereqd').innerHTML = "*";
				document.getElementById('BuyerUnknownLink').style.display = "none";
				document.getElementById('buyeremail').style.display = "none";
				document.getElementById('buyerphone').style.display = "none";
				
			} else {
				document.getElementById('borrowerInstr').style.display = "none";
				if (buy == 'Y' || buy == 'N') {
					document.getElementById('BuyerUnknownLink').style.display = "";
				} else {
					document.getElementById('BuyerUnknownLink').style.display = "none";
				}
			
				if (buy == 'Y') {
					document.getElementById('buyerlistreqd').style.display = "none";
				} else {
					document.getElementById('buyerlistreqd').style.display = "";
				}
				if (agnt == 'Y') {
					document.getElementById('buyerlistagent').style.display = "";
				} else {
					document.getElementById('buyerlistagent').style.display = "none";
				}
				
				if (buy == 'R' || buy == 'E' || buy == "P") {
					document.getElementById('buyernamereqd').innerHTML = "*";
				}
				if (buy == 'E' || buy == "P") {
					document.getElementById('buyeremailreqd').innerHTML = "*";
				}
				if (buy == "P") {
					document.getElementById('buyerphonereqd').innerHTML = "*";	
				}
			} // end of not Lender report
		} // end of buyer info displayed

	
	// Inspections	
		var ins2 = "<?php echo $ca_inspections_enable;?>";
		var ins3 = "<?php echo $prod_inspections_enable;?>";
		var updt = "<?php if ($ord_update_for > '') echo 'Y'; else echo 'N';?>";
		var cmg_update = (cam == 492 && rpt == "Disclosure" && updt == 'Y');
		// CA = Y / N
		// Prod = Yes (optional), No, Required, Included	
		// Messages printed for required and optional are controlled by PHP in control area.
		// Table is hidden if CA = No.
		if (ins2 == "N" || ins3 == "N" || cmg_update == 'Y') {
			// Don't show ANY inspection info.
			document.getElementById("ord_inspect").checked = false;
			document.getElementById("inspect").style.display = "none";
		} else {
			// Table is showing.  Should checkbox show?
			if (ins3 == "R" || ins3 == "I") {
				// Force checkbox to "Y" and hide it.
				document.getElementById("ord_inspect").checked = true;
				document.getElementById("inspectcheck").style.display = "none";
			} else {
				// The inspection is Optional.  Nothing is hidden.
			}
		} // end of inspection info is displayed
	} // end of not CADocs, CAInfo, or Occupancy

// Rush service.
	var rush = "<?php echo $prod_rush_offer;?>";
	if (rush == "N") document.getElementById("rush").style.display = "none";
	

// HARDCOPY OPTION	
	var prntoffer = "<?php echo $prod_hardcopy_offer;?>";
	var prnt = "<?php echo $ord_print;?>";
	
	// If hardcopy is not offered for this product, hide related fields.
	if (prntoffer == "N") {
		// hide all hardcopy tables and rows.
		document.getElementById("ord_print").checked = false;
		document.getElementById("hardcopyOffered").style.display = "none";
		
	} else {
		// hide the email only message
		document.getElementById("hardcopyNo").style.display = "none";
	}	
	ChangedPrint(true);
		

// Additional Emails.
	// Addl emails are not allowed for these two reports.
	if (rpt == "CAInfo" || rpt == "Occupancy") {
		document.getElementById("emails").style.display = "none";
	}

// Initialize payment fields	
	
	var nocg = <?php if($price == 0) echo 'true'; else echo 'false';?>;
	if (nocg) {	
		var insp = document.getElementById('ord_inspect').checked;
		var rush = document.getElementById('ord_rush').checked;
		var hard = document.getElementById('ord_print').checked;
		var first = <?php if (!isset($_POST['action'])) echo 'true'; else echo 'false';?>;
		var ut = "<?php echo $ut;?>";
		if (insp || rush || hard) {
			if (first) {
				var txt = "Although there is no charge for the report being ordered, "
					+	"the additional services selected earlier are chargeable and payable "
					+ 	"in advance by credit card before this order can be processed.";
				if (ut == "Public User") {
					txt = txt +	"\n\nIf you do not wish to pay for these services, uncheck them "
						+ 	"before clicking 'Next Step'.";
				}
				alert(txt);
			}
			ChangedPmtMethod(true, "Credit Card");
		} else {
			ChangedPmtMethod(true, "(No Charge)");
		}
	} else {
		ChangedPmtMethod(true);
	}
			
	HighlightFields();
	
	// Hide notes from Public Users.
	if (ut == "Public User") document.getElementById("notes").style.display = "none";

	// Pop up any validation errors.
	var msg = "<?php echo str_replace('"', "'", $msg);?>";
	if (msg > '') {
		alert(msg);
	}
	
	var actn = document.getElementById('action').value;
	if (actn == "focusShip") {
		document.getElementById('ord_ship_phone').focus();
		if (document.getElementById('ord_ship_email').value > '') {
			document.getElementById('ord_ship_name').focus();
		} else {
			document.getElementById('ord_ship_email').focus();
		}
	}
	
// if CMG Disclosure update, hide sections that cannot be changed.
	var NV = <?php if ($NV_Resale) echo 'true'; else echo 'false';?>;
	var ut = "<?php echo $ut;?>";
	var upt = <?php if (strlen($ord_update_for) > 0) echo 'true'; else echo 'false';?>;
	
	if (NV && upt && ut == "Public User") {
		document.getElementById('rqstrTbl').style.display = "none";
		document.getElementById('xferRow').style.display = "none";
		document.getElementById('sellerTbl').style.display = "none";
		document.getElementById('buyer').style.display = "none";
		document.getElementById('buyer2').style.display = "none";
		document.getElementById('hardcopyNo').style.display = "";
		document.getElementById('hardcopyOffered').style.display = "none";
		document.getElementById('deliveryinfo').style.display = "none";
		document.getElementById('shiptable').style.display = "none";
		document.getElementById('addl_text').style.display = "none";
		document.getElementById('addl_reg').style.display = "none";
	} 
	
	// hide refi buttons if a Disclosure
	var rpt = "<?php echo $ord_report_type;?>";
	var cam = <?php echo $ord_cam;?>;
	if (rpt == "Disclosure" || (rpt == "ACCert" && cam == 12)) 
		document.getElementById('refiRadios').style.display = "none";

	var myfocus = document.getElementById('focus_ctl').value;
	if (myfocus > '') document.getElementById(myfocus).focus();
	document.getElementById('focus_ctl').value = '';

	document.getElementById('action').value = '';
		
	msg = "<?php echo $rqstr_msg;?>";
	if (msg > '') alert(msg);
			
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
