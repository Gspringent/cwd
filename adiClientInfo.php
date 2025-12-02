<?php
include_once("adiInclude.php");
SessionSet(false, "adiClientInfo");

/*
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("ClientInfo: Restricted access.");
if (!isset($_SESSION['sn_client']))		die("ClientInfo: Missing session vars.");

PagePut("adiClientInfo.php");

$ut 		= $_SESSION['sn_user_type'];
$canEdit	= $_SESSION['sn_can_edit'];
$cam		= $_SESSION['sn_client'];

$err = '';
$lnk = '';
$val = '';
$msg = '';
$conn = ConnectDB();

$action = NullPost('action');
$saved  = NullPost('saved', 'Y');

if (!isset($_POST['cam_id'])) {
	$sql = "SELECT * FROM cam WHERE cam_id = " . $cam;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) $err = "Error retrieving client data:<br>Error: " . mysqli_error($conn) 
		. '<br>SQL was: ' . $sql;
	else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		$saved = 'Y';
		$action == '';
	}
	
} else {
	$cam_id 			= NullPost('cam_id');
	$cam_code 			= NullPost('cam_code');
	$cam_type 			= NullPost('cam_type', "M");
	$cam_name 			= NullPost('cam_name');
	$cam_alias 			= NullPost('cam_alias');
	$cam_addr 			= NullPost('cam_addr');
	$cam_city 			= NullPost('cam_city');
	$cam_state 			= NullPost('cam_state');
	$cam_zip 			= NullPost('cam_zip');
	$cam_phone_main 	= NullPost('cam_phone_main');
	$cam_URL 			= NullPost('cam_URL');
	$cam_designations 	= NullPost('cam_designations');
	$cam_states_serviced= NullPost('cam_states_serviced');
	$cam_office_hours 	= NullPost('cam_office_hours');
	$cam_year_founded 	= TextToNumber($_POST['cam_year_founded']);
	$cam_TIN 			= NullPost('cam_TIN');
	$cam_cc_mode 		= NullPost('cam_cc_mode', "Test");
	$cam_timezone		= NullPost('cam_timezone', 0);
	$cam_web_name 		= NullPost('cam_web_name');
	$cam_web_phone 		= NullPost('cam_web_phone');
	$cam_web_email 		= NullPost('cam_web_email');
	$cam_web_fax 		= NullPost('cam_web_fax');
	$cam_primary_name 	= NullPost('cam_primary_name');
	$cam_primary_phone 	= NullPost('cam_primary_phone');
	$cam_primary_mobile = NullPost('cam_primary_mobile');
	$cam_primary_email 	= NullPost('cam_primary_email');
	$cam_owner_name 	= NullPost('cam_owner_name');
	$cam_owner_phone 	= NullPost('cam_owner_phone');
	$cam_owner_email 	= NullPost('cam_owner_email');
	$cam_it_contact 	= NullPost('cam_it_contact');
	$cam_it_phone 		= NullPost('cam_it_phone');
	$cam_it_email 		= NullPost('cam_it_email');
	$cam_offices		= NullPost('cam_offices');
	$cam_active 		= NullPost('cam_active', "Y");
	$cam_orders_beg 	= NullPost('cam_orders_beg');
	$cam_orders_end 	= NullPost('cam_orders_end');
	$cam_access_end 	= NullPost('cam_access_end');
	$cam_discount_method 	= $_POST['cam_discount_method'];
	$cam_email_reminders	= $_POST['cam_email_reminders'];
	$cam_collect_unclosed	= $_POST['cam_collect_unclosed'];
	$cam_3rd_party_payments = NullPost('cam_3rd_party_payments', "Y");
	$cam_bill_as_delivered 	= $_POST['cam_bill_as_delivered'];
	$cam_tax_collect 		= NullPost('cam_tax_collect', "N");
	$cam_tax_county 		= NullPost('cam_tax_county');
	$cam_tax_state_pct 		= TextToNumber($_POST['cam_tax_state_pct']);
	$cam_tax_county_pct 	= TextToNumber($_POST['cam_tax_county_pct']);
	$cam_tax_local_pct		= TextToNumber($_POST['cam_tax_local_pct']);
	$cam_tax_federal_pct 	= TextToNumber($_POST['cam_tax_federal_pct']);
	$cam_separate_accounts	= NullPost('cam_separate_accounts', 'Y');
	$cam_software_acctng 	= NullPost('cam_software_acctng', "(Select)");
	$cam_software_other		= NullPost('cam_software_other');
	$cam_errors_omissions 	= NullPost('cam_errors_omissions');
	$cam_fidelity_coverage 	= NullPost('cam_fidelity_coverage');
	$cam_fidelity_sufficient= NullPost('cam_fidelity_sufficient');
	$cam_managers_edit 		= $_POST['cam_managers_edit'];
	$cam_inspections_enable = $_POST['cam_inspections_enable'];
	
	// Following not visible unless inspections are enabled.
		$cam_inspections_force  	= NullPost('cam_inspections_force');
		$cam_inspections_emails 	= NullPost('cam_inspections_emails');
		$cam_inspections_text 		= NullPost('cam_inspections_text');
//		$cam_inspections_days		= TextToNumber(NullPost('cam_inspections_days'));
		$cam_inspections_days		= 0;
	//
	$cam_inspections_cam 	= TextToNumber(NullPost('cam_inspections_cam'));
	$cam_inspections_us 	= TextToNumber(NullPost('cam_inspections_us'));
	$cam_admin_fee_tracking	= NullPost('cam_admin_fee_tracking', "N");
	$cam_due_ca_tracking	= NullPost('cam_due_ca_tracking', "N");
	$cam_use_submit_step 	= NullPost('cam_use_submit_step', "N");
	$cam_manager_review		= NullPost('cam_manager_review', "N");
	$cam_manager_approve	= NullPost('cam_manager_approve', "N");
	$cam_manager_deliver	= NullPost('cam_manager_deliver', "N");
	$cam_signs_lender_forms = NullPost('cam_signs_lender_forms', "-1");
	$cam_auto_deliver		= NullPost('cam_auto_deliver', "N");
	$cam_auto_deliver_days	= NullPost('cam_auto_deliver_days', 0);
	$cam_reg_service_text 	= $_POST['cam_reg_service_text'];
//	$cam_rush_enable 		= $_POST['cam_rush_enable'];
//	$cam_rush_text 			= $_POST['cam_rush_text'];
//	$cam_rush_upcharge 		= TextToNumber($_POST['cam_rush_upcharge']);
	$cam_financial_info_default = $_POST['cam_financial_info_default'];
	$cam_insurance_info_default = $_POST['cam_insurance_info_default'];
	$cam_disclosure_summary = $_POST['cam_disclosure_summary'];
	$cam_disclosure_buyer_ack = $_POST['cam_disclosure_buyer_ack'];
	$cam_closing_required_disclosure_days = 
		TextToNumber($_POST['cam_closing_required_disclosure_days']);
	$cam_lender_cam_share 	= TextToNumber($_POST['cam_lender_cam_share']);
	$cam_lender_our_share 	= TextToNumber($_POST['cam_lender_our_share']);
	$cam_lender_manual 		= TextToNumber($_POST['cam_lender_manual']);
	$cam_valid_info_text 	= NullPost('cam_valid_info_text');
	$cam_delinquent_min		= TextToNumber($_POST['cam_delinquent_min']);		
	$cam_include_master 	= $_POST['cam_include_master'];
	$cam_order_email_cc 	= $_POST['cam_order_email_cc'];
	$cam_admin_xfer_fee 	= TextToNumber($_POST['cam_admin_xfer_fee']);
	$cam_doc_upload_limit 	= round(TextToNumber($_POST['cam_doc_upload_limit']),1);
	$cam_doc_warning_days 	= TextToNumber($_POST['cam_doc_warning_days']);
	$cam_doc_sell_individually = $_POST['cam_doc_sell_individually'];
	$cam_convenience_fee 	= $_POST['cam_convenience_fee'];
	$cam_upcharge_cash 		= TextToNumber($_POST['cam_upcharge_cash']);
	$cam_upcharge_check 	= TextToNumber($_POST['cam_upcharge_check']);
	$cam_upcharge_closing 	= TextToNumber($_POST['cam_upcharge_closing']);
	$cam_upcharge_moneyorder = TextToNumber($_POST['cam_upcharge_moneyorder']);
	$cam_upcharge_account 	= TextToNumber($_POST['cam_upcharge_account']);
	$cam_print_who 			= $_POST['cam_print_who'];
	$cam_print_per_page 	= TextToNumber($_POST['cam_print_per_page']);
	$cam_print_min 			= TextToNumber($_POST['cam_print_min']);
	$cam_print_max 			= TextToNumber($_POST['cam_print_max']);
	$cam_ship_methods 		= $_POST['cam_ship_methods'];
	$cam_ship_carrier		= $_POST['cam_ship_carrier'];
	$cam_logo_small 		= $_POST['cam_logo_small'];
	$cam_logo_medium 		= $_POST['cam_logo_medium'];
	$cam_logo_large 		= $_POST['cam_logo_large'];
	$cam_site_template 		= $_POST['cam_site_template'];
	$cam_site_forecolor 	= $_POST['cam_site_forecolor'];
	$cam_site_backcolor 	= $_POST['cam_site_backcolor'];
	$cam_site_accentcolor 	= $_POST['cam_site_accentcolor'];
	$cam_update_time 		= $_POST['cam_update_time'];
	$cam_update_by 			= $_POST['cam_update_by'];
}

if ($cam_id != $cam) {
	$err = "There is a conflict between the client being edited and the client logged in:<br>"
		 . "&nbsp;&nbsp;Login = " . $cam . "&nbsp;&nbsp;Editing = " . $cam_id . '<br>'
		 . "Please log out, then close your browser completely (not just this tab).<br>"
		 . "If the error recurrs, contact Tech Support.";
}

if ($err == '') {
	// To fix bad state.
	if ($cam_state == '' || $cam_state == '--') {
		$cam_state = '??';
		$saved = 'N';
	} else {
		if (!$cam_states_serviced > '') {
			$cam_states_serviced = $cam_state;
			$saved = 'N';
			$msg = "Defaulted states serviced.\\n";
		}
	}
	
	$statesAry = LoadStatesArray();
//echo print_r($statesAry, true);
	
	// Check states serviced.
	if ($cam_states_serviced != strtoupper($cam_states_serviced)) {
		$cam_states_serviced = strtoupper($cam_states_serviced);
		$saved = "N";
	}
	if (strpos($cam_states_serviced, " ") === true) {
		$cam_states_serviced = str_replace(" ", "", $cam_states_serviced);
		$saved = "N";
	}
	if (substr($cam_states_serviced, 0, 1) == ",") {
		$cam_states_serviced = substr($cam_states_serviced, 1);
		$saved = "N";
	}
	if (substr($cam_states_serviced, strlen($cam_states_serviced)-1, 1) == ",") {
		$cam_states_serviced = substr($cam_states_serviced, 0, strlen($cam_states_serviced)-1);
		$saved = "N";
	}
	if (strpos($cam_states_serviced, ",,") === true) {
		$cam_states_serviced = str_replace(",,", ",", $cam_states_serviced);
		$saved = "N";
	}
	
	$str = '';
	if ($cam_states_serviced > '') {
		// Verify states entered.
		$ary = explode(",", $cam_states_serviced);
		foreach ($ary as $st) {
			$st = trim($st);
			if (!in_array($st, $statesAry)) {
				$msg .= "'" . $st . "' is not a valid state abbreviation. Removed.";
				$saved = "N";
			} else {
				$str .= "," . $st;
			}
		}
		if (strlen($str) > 0) $cam_states_serviced = substr($str, 1);
		else $cam_states_serviced = '';
	}
}

$aryAutoDays = array(
	"0"		=> "No Reminders",
	"30"	=> "30 Days",
	"60"	=> "60 Days",
	"90"	=> "90 Days",
	"120"	=> "120 Days",
	"365"	=> "1 year"
);

$arySignatures = array();
if ($err == '' && $cam_signs_lender_forms == -1) $arySignatures[-1] = "(Select)";
$arySignatures[-2]	= "Association Manager";
$arySignatures[0] 	= "Person Completing Form";

if ($err == '') {
	$sql = "SELECT * FROM users"
		.	" WHERE user_cam = " . $cam_id
		.	" AND user_status = 'A'"
		.	" AND user_type = 'Client Admin'"
		.	" ORDER BY user_last, user_first, user_middle";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Could not fetch signature users: " . mysqli_error($conn));
	} else {
		while ($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			$arySignatures[$user_id] = trim($user_last . ", " . $user_first . " " . $user_middle);
		}
		mysqli_free_result($qry);
	}
}


$aryInsp = array();
$aryInsp[-1] = "(Don't auto assign.)";

if ($err == '') {
	// Get inspector list.
	$sql = "SELECT user_id, user_first, user_middle, user_last, user_gen "
		.	"FROM users	"
		.	"WHERE user_cam = " . $cam_id
		.	' AND NOT user_status = "Disabled" '
		.	' AND user_insp = "Y" '
		.	'ORDER BY user_last, user_first, user_middle, user_gen';

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed to retrieve available inspectors:<br>" . mysqli_error($conn)
			.	'<br>SQL was: ' . $sql . '<br>Please advise Tech Support.';
	} else {
		while($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			$txt = trim($user_first . ' ' . $user_middle);
			$txt = trim($txt . ' ' . $user_gen);
			$txt = $user_last . ", " . $txt;
			$aryInsp[$user_id] = $txt;
		}
		mysqli_free_result($qry);
	}
}

if ($err == '') {
	if (substr($action, 0, 3) == "fin") {
		$sql = 'UPDATE ca6 SET ca_fin_reporting = "';
		if ($action == "finBudget")		$sql .= "B";
		elseif ($action == "finDocs") 	$sql .= "F";
		else 							$sql .= "V";
		$sql .= '" WHERE ca_cam = ' . $cam;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = mysqli_error($conn);
			$err = "Unable to update association financial reporting setting:<br>Error: " 
				. mysqli_error($conn) . '<br>SQL was: ' . $sql . '<br>Please contact Tech Support.';
			$lnk = PagePop();
			$action = "error";
		} else {
			$action = "save";
		}
	}
	
	if (substr($action, 0, 4) == "insr") {
		$sql = 'UPDATE ca7 SET ca_ins_reporting = "';
		if ($action == "insrVals") $sql .= "V";
		elseif ($action == "insrCert") $sql .= "C";
		else $sql .= "A";
		
		$sql .= '" WHERE ca_cam = ' . $cam;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Unable to update association insurance reporting setting:<br>Error: " . mysqli_error($conn) 
				. '<br>SQL was: ' . $sql . '<br>Please contact Tech Support.';
			$lnk = PagePop();
			$action = "error";
		} else {
			$action = "save";
		}
	}
}

if ($err == '' && $action == 'xferfee' && $cam_admin_xfer_fee > '') {
	$sql = "UPDATE ca8 SET ca_closing_xfer_fee = " . $cam_admin_xfer_fee 
		 . " WHERE ca_cam = " . $cam;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when updating transfer fee:<br>Error: " . mysqli_error($conn)
			 . "<br>SQL: " . $sql;
		$lnk = PagePop();
		$action = "error";
	} else {
		$msg = "The transfer fee for all associations has been updated to $"
			 . number_format($cam_admin_xfer_fee, 2) . ".\\n\\n"
			 . "Be sure to save this page before leaving.";
		$action = "";
	}
}

if ($err == '' && $action == 'save') {
// reset action to prevent multiple writes.	
	$action = '';
// validate data
	if (!$cam_name > '')				$val .= "- Legal name is required.\\n";
	if (!$cam_alias > '') 				$val .= "- Short name (alias) is required.\\n";
	if (!$cam_addr > '')				$val .= "- A street address is required.\\n";
	if (!$cam_city > '') 				$val .= "- The city is required.\\n";
	if (!$cam_state > '' || $cam_state == '--' || $cam_state == '??' || $cam_state == 'Select') 
										$val .= "- Please select a state.\\n";
	if (!$cam_type > '') 				$val .= "- Select a client type.\\n";
	
	if (!$cam_states_serviced > '' && $cam_states_serviced != "ALL") {
		$val .= "- Please enter the states serviced.\\n";
	}
	
	if (!$cam_office_hours > '')		$val .= "- The office hours are required.\\n";
	if (!$cam_year_founded > '')		$val .= "- The year founded is required.\\n";
	if (!$cam_TIN > '')					$val .= "- The Federal Tax ID is now required.\\n";

// Names
	for ($x=1; $x<4; $x++) {
		switch ($x) {
			case 1: $f = "primary";	$m = "Primary";	break;
			case 2:	$f = "web";		$m = "Web";		break;
			case 3: $f = "owner";	$m = "Billing";	break;
		}
		$cname = "cam_" . $f . "_name";
		$phone = "cam_" . $f . "_phone";
		$email = "cam_"	. $f . "_email";
		if (!${$cname} > '')	$val .= "- You must provide a " . $m . " contact name.\\n";
		if (!${$phone} > '')	$val .= "- You must provide a phone number for the " . $m . " contact.\\n";
		if (!${$email} > '')	$val .= "- You must provide an email address for the " . $m . " contact.\\n";
	}
	if (!$cam_primary_mobile > '') {
		$val .= "- Please provide a mobile phone number for our Primary contact.\\n";
	}
	
	if ($cam_type == "M") {
		if (!$cam_errors_omissions > '')		
			$val .= "- The E&O insurance amount is required.\\n";
		if (!$cam_fidelity_coverage > '')	
			$val .= "- The amount of fidelity coverage is required.\\n";
		if (!$cam_fidelity_sufficient > '')
			$val .= "- Make a selection for sufficient fidelity insurance coverage.\\n";
		if (!$cam_separate_accounts > '')
			$val .= "- Make a selection for separate bank accounts for your associations.\\n";
	}
	
	if (!$cam_auto_deliver > '') {
		$val .= "- You must make a selection for auto-delivery of reports.\\n";
	} elseif ($cam_auto_deliver == "Y") {
		if (strlen($cam_auto_deliver_days == 0) || $cam_auto_deliver_days == 0) {
			$val .= "- Please select the number of days since last update for auto-delivery.\\n";
		}
	}
	if (!$cam_valid_info_text > '')		$val .= "- You must enter a message for 'valid information'.\\n";
	if (!$cam_reg_service_text > '')	$val .= "- The 'regular service' description is required.\\n";
/*	
	if ($cam_rush_enable == "Y" && !$cam_rush_text > '')
										$val .= "- The 'rush service' description is required.\\n";
*/	
										
	if ($cam_inspections_enable == "Y" && !$cam_inspections_text > '')
										$val .= "- The 'inspection service' description is required.\\n";
										
	if (!$cam_ship_methods > '')		$val .= "- You must select at least one shipping method.\\n";
		
	if ($cam_signs_lender_forms == -1)	$val .= "- Please select the person to sign lender forms.\\n";
	
	if ($val > '') {
		$val = "You must correct the following errors before the changes can be saved:\\n\\n" . $val;
	
	} else {	
		$sql = "SHOW COLUMNS FROM `cam`";
		$qry = mysqli_query($conn, $sql);
		if (!$qry) die('Column fetch failed.  Contact Tech Support.');
		while ($row = mysqli_fetch_row($qry)) {
			if ($row[0] == 'cam_office_hours' || $row[0] == 'cam_inspections_text' 
//			|| $row[0] == 'cam_reg_service_text' || $row[0] == 'cam_rush_text') {
			|| $row[0] == 'cam_reg_service_text') {
				${$row[0]} = SavePrep(${$row[0]}, false);
			} elseif (isset(${$row[0]})) {
				${$row[0]} = SavePrep(${$row[0]});
			}
		}

	// post record. 
		$mytime = date('Y-m-d H:i:s', time());
		$sql = 'UPDATE `cam` SET '
		  . 'cam_code = "' 				. $cam_code . '", '
		  . 'cam_type = "' 				. $cam_type . '", '
		  . 'cam_name = "' 				. $cam_name . '", '
		  . 'cam_alias = "' 			. $cam_alias . '", '
		  . 'cam_addr = "' 				. $cam_addr . '", '
		  . 'cam_city = "' 				. $cam_city . '", '
		  . 'cam_state = "' 			. $cam_state . '", '
		  . 'cam_zip = "' 				. $cam_zip . '", '
		  . 'cam_phone_main = "' 		. $cam_phone_main . '", '
		  . 'cam_URL = "' 				. $cam_URL . '", '
		  . 'cam_designations = "' 		. $cam_designations . '", '
		  . 'cam_states_serviced = "' 	. $cam_states_serviced . '", '
		  . 'cam_office_hours = "' 		. $cam_office_hours . '", '
		  . 'cam_year_founded = "' 		. $cam_year_founded . '", '
		  . 'cam_TIN = "' 				. $cam_TIN . '", '
		  . 'cam_cc_mode = "' 			. $cam_cc_mode . '", '
		  . 'cam_timezone = '			. $cam_timezone . ', '
		  . 'cam_web_name = "' 			. $cam_web_name . '", '
		  . 'cam_web_phone = "' 		. $cam_web_phone . '", '
		  . 'cam_web_email = "' 		. $cam_web_email . '", '
		  . 'cam_web_fax = "' 			. $cam_web_fax . '", '
		  . 'cam_primary_name = "' 		. $cam_primary_name . '", '
		  . 'cam_primary_phone = "' 	. $cam_primary_phone . '", '
		  . 'cam_primary_mobile = "' 	. $cam_primary_mobile . '", '
		  . 'cam_primary_email = "' 	. $cam_primary_email . '", '
		  . 'cam_owner_name = "' 		. $cam_owner_name . '", '
		  . 'cam_owner_phone = "' 		. $cam_owner_phone . '", '
		  . 'cam_owner_email = "' 		. $cam_owner_email . '", '
		  . 'cam_it_contact = "' 		. $cam_it_contact . '", '
		  . 'cam_it_phone = "' 			. $cam_it_phone . '", '
		  . 'cam_it_email = "' 			. $cam_it_email . '", '
		  . 'cam_offices = "'			. $cam_offices . '", '
		  . 'cam_active = "' 			. $cam_active . '", ';
	
	if (GoodDate($cam_orders_beg)) {
		$sql .= "cam_orders_beg = '" . date('Y-m-d', strtotime($cam_orders_beg)) . "', ";
	} else {
		$sql .= "cam_orders_beg = NULL, ";
	}
	if (GoodDate($cam_orders_end)) {
		$sql .= "cam_orders_end = '" . date('Y-m-d', strtotime($cam_orders_end)) . "', ";
	} else {
		$sql .= "cam_orders_end = NULL, ";
	}
	if (GoodDate($cam_access_end)) {
		$sql .= "cam_access_end = '" . date('Y-m-d', strtotime($cam_access_end)) . "', ";
	} else {
		$sql .= "cam_access_end = NULL, ";
	}
	
	$sql .= 'cam_discount_method = "' 		. $cam_discount_method . '", '
		  . 'cam_email_reminders = "' 		. $cam_email_reminders . '", '
		  . 'cam_collect_unclosed = "' 		. $cam_collect_unclosed . '", '
		  . 'cam_3rd_party_payments = "' 	. $cam_3rd_party_payments . '", '
		  . 'cam_bill_as_delivered = "' 	. $cam_bill_as_delivered . '", '
		  . 'cam_tax_collect = "' 			. $cam_tax_collect . '", '
		  . 'cam_tax_county = "' 			. $cam_tax_county . '", '
		  . 'cam_tax_state_pct = "' 		. $cam_tax_state_pct . '", '
		  . 'cam_tax_county_pct = "' 		. $cam_tax_county_pct . '", '
		  . 'cam_tax_local_pct = "' 		. $cam_tax_local_pct . '", '
		  . 'cam_tax_federal_pct = "' 		. $cam_tax_federal_pct . '", '
		  . 'cam_separate_accounts = "'		. $cam_separate_accounts . '", '
		  . 'cam_software_acctng = "' 		. $cam_software_acctng . '", '
		  . 'cam_software_other = "'		. $cam_software_other . '", '
		  . 'cam_errors_omissions = "' 		. $cam_errors_omissions . '", '
		  . 'cam_fidelity_coverage = "' 	. $cam_fidelity_coverage . '", '
		  . 'cam_fidelity_sufficient = "' 	. $cam_fidelity_sufficient . '", '
		  . 'cam_managers_edit = "' 		. $cam_managers_edit . '", '
		  . 'cam_inspections_enable = "' 	. $cam_inspections_enable . '", '
		  . 'cam_inspections_text = "' 		. $cam_inspections_text . '", '
		  . 'cam_inspections_force = "' 	. $cam_inspections_force . '", '
		  . 'cam_inspections_emails = "' 	. $cam_inspections_emails . '", '
//		  . 'cam_inspections_days = ' 		. $cam_inspections_days . ', '
		  . 'cam_inspections_days = 0, '
. 'cam_inspections_cam = "' 		. $cam_inspections_cam . '", '
		  . 'cam_inspections_us = "' 		. $cam_inspections_us . '", '
		  . 'cam_admin_fee_tracking	= "'	. $cam_admin_fee_tracking . '", '
		  . 'cam_due_ca_tracking = "'		. $cam_due_ca_tracking . '", '
		  . 'cam_use_submit_step = "' 		. $cam_use_submit_step . '", '
		  . 'cam_manager_review = "' 		. $cam_manager_review . '", '
		  . 'cam_manager_approve = "' 		. $cam_manager_approve . '", '
		  . 'cam_manager_deliver = "' 		. $cam_manager_deliver . '", '
		  . 'cam_signs_lender_forms = '		. $cam_signs_lender_forms . ', '
		  . 'cam_auto_deliver = "'			. $cam_auto_deliver . '", '
		  . 'cam_auto_deliver_days = '		. $cam_auto_deliver_days . ', '
		  . 'cam_reg_service_text = "' 		. $cam_reg_service_text . '", '
//		  . 'cam_rush_enable = "' 			. $cam_rush_enable . '", '
//		  . 'cam_rush_text = "' 			. $cam_rush_text . '", '
//		  . 'cam_rush_upcharge = "' 		. $cam_rush_upcharge . '", '
		  . 'cam_financial_info_default = "' . $cam_financial_info_default . '", '
		  . 'cam_insurance_info_default = "' . $cam_insurance_info_default . '", '
		  . 'cam_disclosure_summary = "' 	. $cam_disclosure_summary . '", '
		  . 'cam_disclosure_buyer_ack = "' 	. $cam_disclosure_buyer_ack . '", '
		  . 'cam_closing_required_disclosure_days = "' 
		  									. $cam_closing_required_disclosure_days . '", '
		  . 'cam_lender_cam_share = "' 		. $cam_lender_cam_share . '", '
		  . 'cam_lender_our_share = "' 		. $cam_lender_our_share . '", '
		  . 'cam_lender_manual = "' 		. $cam_lender_manual . '", '
		  . 'cam_valid_info_text = "' 		. $cam_valid_info_text . '", '
		  . 'cam_delinquent_min = "'		. $cam_delinquent_min . '", '		
		  . 'cam_include_master = "' 		. $cam_include_master . '", '
		  . 'cam_order_email_cc = "' 		. $cam_order_email_cc . '", '
		  . 'cam_admin_xfer_fee = "' 		. $cam_admin_xfer_fee . '", '
		  . 'cam_doc_upload_limit = "' 		. $cam_doc_upload_limit . '", '
		  . 'cam_doc_warning_days = "' 		. $cam_doc_warning_days . '", '
		  . 'cam_doc_sell_individually = "' . $cam_doc_sell_individually . '", '
		  . 'cam_convenience_fee = "' 		. $cam_convenience_fee . '", '
		  . 'cam_upcharge_cash = "' 		. $cam_upcharge_cash . '", '
		  . 'cam_upcharge_check = "' 		. $cam_upcharge_check . '", '
		  . 'cam_upcharge_closing = "' 		. $cam_upcharge_closing . '", '
		  . 'cam_upcharge_moneyorder = "' 	. $cam_upcharge_moneyorder . '", '
		  . 'cam_upcharge_account = "' 		. $cam_upcharge_account . '", '
		  . 'cam_print_who = "' 			. $cam_print_who . '", '
		  . 'cam_print_per_page = "' 		. $cam_print_per_page . '", '
		  . 'cam_print_min = "' 			. $cam_print_min . '", '
		  . 'cam_print_max = "' 			. $cam_print_max . '", '
		  . 'cam_ship_methods = "' 			. $cam_ship_methods . '", '
		  . 'cam_ship_carrier = "' 			. $cam_ship_carrier . '", '
		  . 'cam_logo_small = "' 			. $cam_logo_small . '", '
		  . 'cam_logo_medium = "' 			. $cam_logo_medium . '", '
		  . 'cam_logo_large = "' 			. $cam_logo_large . '", '
		  . 'cam_site_template = "' 		. $cam_site_template . '", '
		  . 'cam_site_forecolor = "' 		. $cam_site_forecolor . '", '
		  . 'cam_site_backcolor = "' 		. $cam_site_backcolor . '", '
		  . 'cam_site_accentcolor = "' 		. $cam_site_accentcolor . '", '
		  . 'cam_update_by = "' . $_SESSION['sn_user_name'] . '" '
		  . 'WHERE cam_id = ' . $cam;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Unable to update client data:<br>Error: " . mysqli_error($conn) 
				. '<br>SQL was: ' . $sql . '<br>Please contact Tech Support.';
			$lnk = PagePop();
			$action = "error";
		} else {	
			$saved = 'Y';
			$action = 'saved';
			$cam_update_time = $mytime;
			$cam_update_by = $_SESSION['sn_user_name'];
		}
	}
}

if ($action == "inspNo") {
	$sql = 'UPDATE ca1 SET ca_inspections_enable = "N" WHERE ca_cam = ' . $cam;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$msg .= "Failure when setting association inspection option.  Contact Tech Support.";
	} else {
		$sql = 'UPDATE products SET prod_inspections_enable = "N" WHERE prod_cam = ' . $cam;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$msg .= "Failure when setting products inspection option.  Contact Tech Support.";
		} else {
			$msg .= "The Inspections module has been disabled.";
		}
	}
	$action = '';
}

if ($action == "inspYes") {
	$sql = 'UPDATE ca1 SET ca_inspections_enable = "Y" WHERE ca_cam = ' . $cam;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$msg .= "Failure when enabling inspections for associations.  Contact Tech Support.";
	} else {
		$msg .= "Inspections have been enabled for all associations.";
	}
	$action = '';
}

// Apply navigation.

if ($action == "cancel") {
	$lnk = PagePop();
	$action = "goto";
}

if ($action == "products") {
	$lnk = "adiProductList.php";
	$action = "goto";
}

$camname = HTMLPrep($cam_name);
	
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
<meta http-equiv="Cache-control" content="no-cache">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<title>Client Settings</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>
<script type="text/javascript" src="calendar_db.js"></script>
<link rel="stylesheet" href="calendar.css">

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";var edtr = "<?php echo $canEdit;?>";
	
if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function Changed()
{
	document.getElementById('cmdSave').disabled = false;
	document.getElementById('cmdCancel').disabled = false;
	document.getElementById('saved').value = 'N';
	ctlChanged = false;
	HighlightBlankControls(document.adiClientInfo);
	NotRequired();
}

function NotRequired()
{
	var nr = [
		"notreqd", "cam_designations", "cam_web_fax", "cam_it_contact", "cam_it_phone", "cam_it_email",
		"cam_software_other", "cam_orders_end", "cam_access_end", "cam_offices",     
		"cam_tax_state_pct", "cam_tax_county_pct", "cam_tax_county", "cam_tax_local_pct", 
		"cam_tax_federal_pct",  
		"cam_logo_small", "cam_logo_medium", "cam_logo_large", "cam_site_template", 
		"cam_site_forecolor", "cam_site_backcolor", "cam_site_accentcolor"
	];
	
	var sub = "<?php echo $cam_use_submit_step;?>";
	if (!(sub == "N")) nr.push("cam_manager_review");
	var sub = "<?php echo $cam_manager_review;?>";
	if (!(sub == "N")) nr.push("cam_manager_approve");
	var sub = "<?php echo $cam_manager_approve;?>";
	if (!(sub == "N")) nr.push("cam_manager_deliver");
	 
	for (x=0; x < nr.length; x++) {
		ctl = document.getElementById(nr[x]);
		if (ctl.style.backgroundColor == "yellow") {
			ctl.style.backgroundColor = "lightblue";
		}
	}
}

function ChangedAdminTracking()
{
	var val = RadioGet(document.adiClientInfo['cam_admin_fee_tracking']);
	if (val == "Y") {
		EnableAll(document.adiClientInfo['cam_due_ca_tracking']);
	} else {
		RadioSet(document.adiClientInfo['cam_due_ca_tracking'], "N");
		DisableAll(document.adiClientInfo['cam_due_ca_tracking']);
	}
	Changed();
}

function ChangedDays()
{
	var mydays = document.getElementById('cam_auto_deliver_days').value;
	if (mydays == 0) {
		RadioSet(document.adiClientInfo['cam_auto_deliver'], 'N');
		DisableAll(document.adiClientInfo['cam_auto_deliver']);
	} else {
		EnableAll(document.adiClientInfo['cam_auto_deliver']);
	}
		
	Changed();
}

function ChangedDollars(ctlName)
{
	Changed();
	var ctl = document.getElementById(ctlName);
	var amt = ctl.value;
	if (!(amt > '')) amt = "0";
	ctl.value = NumFormat(NumFloat(amt));	
}

function ChangedFinancials()
{
	var val = RadioGet(document.adiClientInfo['cam_financial_info_default']);
	var old = document.getElementById("OldFinancials").value;
	var actn = '';
	var txt = '';
	
	if (val == "V") {
		actn = 'finVals';
		txt = "If you click OK, all existing associations will be updated to print the financial values stored \n" +
		      "in our database.  Before issuing any Reports, you should review the financial \n" +
			  "information for the association, making any necessary additions or corrections.";
	} else if (val == "F") {
		actn = 'finDocs';
		txt = "If you click OK, all existing associations will be updated to print 'See financials.' on the \n" +
			  "Reports for the majority of the financial fields.\n\n" +
			  "You should review the documents for each association to assure that the financials from  \n" +
			  "the end of the last fiscal year have been uploaded.  If this document is not available \n" +
			  "for all associations, do not use this setting.";
	} else if (val == "B") {
		actn = 'finBudget';
		txt = "If you click OK, all existing associations will be updated to print 'See budget.' on the \n" +
			  "Reports for the majority of the financial fields.\n\n" +
			  "You should review the documents for each association to assure that the budget for the \n" +
			  "current year has been uploaded.  If this document is not available for all associations\n" +
			  "do not use this setting.";
	} else {
		txt = "If you click OK, you will be able to edit each different association to set its financial \n" +
			  "reporting as desired.  The previous setting and information for each association will \n" +
			  "remain in place until they are changed.";
	}
	
	txt = txt + "\n\nClick Cancel to abort this change.";
	if (confirm(txt)) {
		if (val == "V" || val == "F" || val == "B") {
			SubmitIt(actn);
		}
		Changed();
	} else {
		OptionSet(document.adiClientInfo['cam_financial_info_default'], old);
	}
}

function ChangedIns()
{
	var val = RadioGet(document.adiClientInfo['cam_insurance_info_default']);
	var old = document.getElementById("OldInsurance").value;
	var actn = '';
	var txt = '';
	
	if (val == "I") {
		actn = 'insrVals';
		txt = "If you click OK, all existing associations will be updated to print the insurance values \n" +
		      "stored in our database.  Before issuing any Reports, you should review the insurance \n" +
			  "information for the association in ResaleDocPro, making any necessary additions or corrections.";
	} else if (val == "A") {
		actn = 'insrAgcy';
		txt = "If you click OK, all existing associations will be updated to print 'Contact Agency.' on \n" +
			  "the Reports and the agency information will be shown.  You should verify that the \n" +
			  "agency information has been added to ResaleDocPro for all associations.";
	} else if (val == "C") {
		actn = 'insrCert';
		txt = "If you click OK, all existing associations will be updated to print 'See certificate.' on the \n" +
			  "Reports for the insurance information.\n\n" +
			  "You should review the documents for each association to assure that a current  \n" +
			  "insurance certificate has been uploaded to ResaleDocPro.  If this document is not available \n" +
			  "for all associations, do not use this setting.";
	} else {
		txt = "If you click OK, you will be able to edit each different association to set its insurance \n" +
			  "reporting as desired.  The previous setting and information for each association will \n" +
			  "remain in place until it is changed.";
	}
	
	txt = txt + "\n\nClick Cancel to abort this change.";
	if (confirm(txt)) {
		if (val == "I" || val == "A" || val == "C") {
			SubmitIt(actn);
		}
		Changed();
	} else {
		OptionSet(document.adiClientInfo['cam_insurance_info_default'], old);
	}
}

function ChangedInspect()
{
/* NOTE: 
	This routine will set all associations to the new CAM setting.  If "No" is selected,
	all of the CAM's products will also be set to "N".
*/
	var val = RadioGet(document.adiClientInfo['cam_inspections_enable']);
	if (val == "N") {
		var txt = "If you click OK, all associations and all product types will be set \n" +
				  "to 'No Inspections'.  Click Cancel to abort this change.";
		if (confirm(txt)) {
			Changed();
			document.getElementById('cam_inspections_text').value = 'On-site inspection service is not offered.';
			document.getElementById('cam_inspections_days').value = 0;
			document.getElementById('cam_inspections_us').value = '0.00';
			document.getElementById('cam_inspections_cam').value = '0.00';
			SubmitIt('inspNo');
		} else {
			OptionSet(document.adiClientInfo['cam_inspections_enable'], "Y");
		}
	} else {
		var txt = "If you click OK, all associations will be set to include inspections with the Report types \n" +
				  "that are flagged to have them.  Note that you must manually set the inspection option \n" +
				  "for each Report type that you want to have an inspection.  Default pricing for inspections \n" +
				  "will be set.  If you want different pricing, contact Tech Support. \n\n" +
				  "Once this update is complete, be sure that you verify the message that describes the \n" +
				  "inspection service and the number of days that the inspection is valid. \n\n" +
				  "Click Cancel to abort this change.";
		if (confirm(txt)) {
			Changed();
			document.getElementById('cam_inspections_text').disabled = false;
			document.getElementById('cam_inspections_text').value = 
				'Physical inspection of property to verify compliance with CCRs.';
			document.getElementById('cam_inspections_days').disabled = false;
			document.getElementById('cam_inspections_days').value = '45';
			
			EnableAll(document.adiClientInfo['cam_inspections_emails'], "Y");
			EnableAll(document.adiClientInfo['cam_inspections_force'], "N");
			document.getElementById('cam_inspections_us').value = '25.00';
			document.getElementById('cam_inspections_cam').value = '75.00';
			document.getElementById('insp_fee').value = '100.00';
			SubmitIt('inspYes');
		} else {
			OptionSet(document.adiClientInfo['cam_inspections_enable'], "N");
		}
	}
}

function ChangedInspFee()
{
	Changed();
	var fee1 = parseFloat(document.getElementById('cam_inspections_cam').value);
	var fee2 = parseFloat(document.getElementById('cam_inspections_us').value);
	var totlfee = fee1 + fee2;
	document.getElementById('cam_inspections_cam').value = NumFormat(NumFloat(fee1));
	document.getElementById('cam_inspections_us').value = NumFormat(NumFloat(fee2));
	document.getElementById('insp_fee').value = NumFormat(NumFloat(totlfee));
}

function ChangedLender()
{
	Changed();
	var fee1 = parseFloat(document.getElementById('cam_lender_cam_share').value);
	var fee2 = parseFloat(document.getElementById('cam_lender_our_share').value);
	var totlfee = fee1 + fee2;
	document.getElementById('cam_lender_cam_share').value = NumFormat(NumFloat(fee1));
	document.getElementById('cam_lender_our_share').value = NumFormat(NumFloat(fee2));
	document.getElementById('lender_fee').value = NumFormat(NumFloat(totlfee));
}

function ChangedNum(ctlName)
{
	Changed();
}

function ChangedPhone(ctlName)
{
	var testPhone = document.getElementById(ctlName).value;
	var phone = verifyPhone(testPhone);
	if (phone == "bad") {
		alert("Bad telephone number format.  Please correct.");
	} else {
		document.getElementById(ctlName).value = phone;
	} 
	Changed();
}

/*
function ChangedRush()
{
	Changed();
	var val = RadioGet(document.adiClientInfo['cam_rush_enable']);
	if (val == "N") {
		document.getElementById('cam_rush_text').value = 'Rush service is not offered.';
		document.getElementById('cam_rush_upcharge').value = '0.00';
		document.getElementById('cam_rush_text').disabled = true;
		document.getElementById('cam_rush_upcharge').disabled = true;
	} else {
		document.getElementById('cam_rush_text').disabled = false;
		document.getElementById('cam_rush_upcharge').disabled = false;
		document.getElementById('cam_rush_text').value = '';
	}
}
*/

function ChangedShipMethod(box)
{
	Changed();
	ChecksValueSave(document.adiClientInfo['shipmethod'], document.adiClientInfo['cam_ship_methods']);			
}

function ChangedSoftware()
{
	if (document.getElementById('cam_software_acctng').value == "Jenark") {
		document.getElementById('cam_delinquent_min').disabled = false;
	} else {
		document.getElementById('cam_delinquent_min').value = "0.00";
		document.getElementById('cam_delinquent_min').disabled = true;
	}
	Changed();
}

function ChangedSubmit(init)
{
	if (init == undefined) init = "N";
	var meth = RadioGet(document.adiClientInfo['cam_use_submit_step']);
	if (meth == "Y") {
		document.getElementById('managerreview').style.display = "";
		ChangedReview(init);
		
	} else {
		RadioSet(document.adiClientInfo['cam_manager_review'],"N");
		RadioSet(document.adiClientInfo['cam_manager_approve'],"N");
		RadioSet(document.adiClientInfo['cam_manager_deliver'],"N");
		document.getElementById('managerreview').style.display = "none";
		document.getElementById('managerapprove').style.display = "none";
		document.getElementById('managerdeliver').style.display = "none";
	}
	if (!(init == "Y")) Changed();
}

function ChangedReview(init)
{
	if (init == undefined) init = "N";
	var meth = RadioGet(document.adiClientInfo['cam_manager_review']);
	if (meth == "Y") {
		document.getElementById('managerapprove').style.display = "";
		ChangedApprove(init);
		
	} else {
		RadioSet(document.adiClientInfo['cam_manager_approve'],"N");
		RadioSet(document.adiClientInfo['cam_manager_deliver'],"N");
		document.getElementById('managerapprove').style.display = "none";
		document.getElementById('managerdeliver').style.display = "none";
	}
	if (!(init == "Y")) Changed();
}

function ChangedApprove(init)
{
	if (init == undefined) init = "N";
	var meth = RadioGet(document.adiClientInfo['cam_manager_approve']);
	if (meth == "Y") {
		document.getElementById('managerdeliver').style.display = "";
	} else {
		RadioSet(document.adiClientInfo['cam_manager_deliver'],"N");
		document.getElementById('managerdeliver').style.display = "none";
	}
	if (!(init == "Y")) Changed();
}

function ChangedType()
{
	Changed();
	var val = RadioGet(document.adiClientInfo['cam_type']);
	if (val == "M") {
		document.getElementById('cam_errors_omissions').disabled = false;
		document.getElementById('cam_fidelity_coverage').disabled = false;
		document.getElementById('separateAcctsRow').style.display = "";
		if (RadioGet(document.adiClientInfo['cam_separate_accounts']) == "A")
			RadioSet(document.adiClientInfo['cam_separate_accounts'], "");
			
		EnableAll(document.adiClientInfo['cam_fidelity_sufficient'], "A", "");
		if (document.getElementById('cam_errors_omissions').value == "(n/a)")
			document.getElementById('cam_errors_omissions').value = "";
		if (document.getElementById('cam_fidelity_coverage').value == "(n/a)")
			document.getElementById('cam_fidelity_coverage').value = "";
		DisableOne(document.adiClientInfo['cam_fidelity_sufficient'], "A");
		
	} else {
		RadioSet(document.adiClientInfo['cam_separate_accounts'], "A");
		document.getElementById('separateAcctsRow').style.display = "none";
		document.getElementById('cam_errors_omissions').value = "(n/a)";
		document.getElementById('cam_fidelity_coverage').value = "(n/a)";
		document.getElementById('cam_fidelity_sufficient').value = "A";
		document.getElementById('cam_errors_omissions').disabled = true;
		document.getElementById('cam_fidelity_coverage').disabled = true;
		DisableAll(document.adiClientInfo['cam_fidelity_sufficient'], "A");
	}
}

function ChangedXferFee()
{
	var txt = "Do you want to update ALL associations to reflect this new fee?\n\n"
			+ "Click OK to update or Cancel to not update.";
	if (confirm(txt)) {
		Changed();
		SubmitIt('xferfee');
	}
	ChangedDollars('cam_admin_xfer_fee');
}

function Cancelled()
{
	//	NOTE:  Cancel button should only be enabled if record hasn't been saved.
	
	var txt = "Click 'OK' to abort your changes or 'Cancel' to return to editing.";
	if (confirm(txt)) {
		SubmitIt('cancel');
	}
}

function ContactCopy(cTo)
{
	Changed();
	if (cTo == 'Website') {
		document.getElementById('cam_web_name').value = document.getElementById('cam_primary_name').value;
		document.getElementById('cam_web_phone').value = document.getElementById('cam_primary_phone').value;
		document.getElementById('cam_web_email').value = document.getElementById('cam_primary_email').value;

	} else if (cTo == "Billing") {
		document.getElementById('cam_owner_name').value = document.getElementById('cam_primary_name').value;
		document.getElementById('cam_owner_phone').value = document.getElementById('cam_primary_phone').value;
		document.getElementById('cam_owner_email').value = document.getElementById('cam_primary_email').value;

	} else if (cTo == "IT") {
		document.getElementById('cam_it_contact').value = document.getElementById('cam_primary_name').value;
		document.getElementById('cam_it_phone').value = document.getElementById('cam_primary_phone').value;
		document.getElementById('cam_it_email').value = document.getElementById('cam_primary_email').value;
	}
}

function ExampleAck()
{
	var rand = Math.floor((Math.random() * 1000) + 1);
	var opts = "menubar=0, status=0, toolbar=0, top=150, left=250";
	window.open("/samples/ExampleAcknowledgement.pdf?r=" + rand, "Example1", opts);
}

function ExampleEmail()
{
	var rand = Math.floor((Math.random() * 1000) + 1);
	var opts = "menubar=0, status=0, toolbar=0, top=150, left=250";
	window.open("/samples/ExampleEscEmail.html?r=" + rand, "Example2", opts);
}

function ExampleSummary()
{
	var rand = Math.floor((Math.random() * 1000) + 1);
	var opts = "menubar=0, status=0, toolbar=0, top=150, left=250";
	window.open("/samples/ExampleDisclosureSummary.pdf?r=" + rand, "Example3", opts);
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	EnableAllControls(document.adiClientInfo);
	document.getElementById('action').value = actn;
	document.adiClientInfo.submit();
}

function ViewProducts()
{
	var saved = document.getElementById("saved").value;
	if (saved == "N") {
		alert("You should save your changes before leaving this page.");
	} else {
		SubmitIt('products');
	}
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	.small {font-size:75%}
	th	{text-align: left; height:25px; vertical-align:bottom}
	td.head {color:rgb(#a00000); padding-top:10px; font-size:105%}
	td.topspace {padding-top:3px; padding-right:5px}
</style>

</head>
<body>
<div class="container">
<form name="adiClientInfo" action="adiClientInfo.php" method="post">

<?php 
	PageHeader('Client Settings');
	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));		
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: window.location.replace(' 
			. "'adiMain.php'" .	')">Main Menu</a>';
		die($err);
	} 
?>


<input type="hidden" name="action" 	id="action" value="<?php echo $action;?>" />
<input type="hidden" name="saved" 	id="saved" 	value="<?php echo $saved;?>" />

<input type="hidden" name="cam_inspections_enable" id="cam_inspections_enable" 	
	value="N" />
<input type="hidden" name="cam_inspections_text" id="cam_inspections_text" 	
	value="On-site inspection service is not offered." />
<input type="hidden" name="cam_inspections_email" id="cam_inspections_email" 	
	value="" />
<input type="hidden" name="insp_fee" id="insp_fee" 	
	value="0.00" />
<input type="hidden" name="cam_inspections_days" id="cam_inspections_days" 	
	value=0 />
<input type="hidden" name="cam_inspections_force" id="cam_inspections_force" 	
	value="N" />

<input type="hidden" name="cam_update_time" id="cam_update_time" 	
	value="<?php echo $cam_update_time;?>" />
<input type="hidden" name="cam_update_by" 	id="cam_update_by" 		
	value="<?php echo $cam_update_by;?>" />
<input type="hidden" name="cam_ship_methods" id="cam_ship_methods" 	
	value="<?php echo $cam_ship_methods;?>" />
<input type="hidden" name="OldFinancials"	id="OldFinancials"	
	value="<?php echo $cam_financial_info_default;?>" />
<input type="hidden" name="OldInsurance"	id="OldInsurance"	
	value="<?php echo $cam_insurance_info_default;?>" />
        
<input type="hidden" name="cam_collections_deliver" id="cam_collections_deliver" value="Y" />
        
<table style="width: 99%; border-style: none; margin-top:5px">
  <tr>
  	<td class="bigblue"><?php echo $camname;?></td>
  	<td style="text-align: right; vertical-align:top"><a href="adiMain.php">Main Menu</a></td>
  </tr>
  <tr><td colspan="2" style="padding-top:10px; text-align: center; font-size:80%">
  	<span style="padding-right:60px"><input type="text" id="reqd" name="reqd" style="height:8px; width:8px; border:1px silver solid" value="" />&nbsp;= Required but Missing</span>
  	<span style="padding-left:60px"><input type="text" id="notreqd" name="notreqd" style="height:8px; width:8px; border:1px silver solid" value="" />&nbsp;= Not Required but Helpful</span>
  </td></tr>
</table>

<table style="width: 99%; border-style: none; border-spacing: 4px; padding: 2px"> 
	<tr>
    	<td style="height:1px; width: 5px"></td>
        <td style="height:1px; width: 10px"></td>
        <td style="height:1px; width: 450px"></td>
        <td style="height:1px; width: 50%"></td>
    </tr>
	<tr>
		<td colspan="3" class="head">
			<b>Identification</b>
		</td>
		<td class="adiblue small">
			(Only ResaleDocPro can change these three settings.)
		</td>
	</tr>
    <tr>
        <td style="text-align: right">&nbsp;</td>
        <td colspan="2">Client ID with ResaleDocPro.</td>
        <td><input type="text" name="cam_id" id="cam_id" size="5" onchange="Changed()" value="<?php echo number_format($cam_id);?>" /></td>
    </tr>
    <tr>
        <td style="text-align: right">&nbsp;</td>
        <td colspan="2">Client Code in ResaleDocPro.</td>
        <td><input type="text" name="cam_code" id="cam_code" size="5" onchange="Changed()" value="<?php echo $cam_code;?>" /></td>
    </tr>
    <tr style="vertical-align: top">
        <td style="text-align: right">&nbsp;</td>
        <td colspan="2">Client type.</td>
        <td>
             <input type="radio" name="cam_type" id="cam_type" value="M" onclick="ChangedType()"
             <?php if ($cam_type == "M") echo "checked ";?>/>Management Firm<br>  
             <input type="radio" name="cam_type" id="cam_type" value="I" onclick="ChangedType()" 
			 <?php if ($cam_type == "I") echo "checked ";?>/>Independent Association<br>  
             <input type="radio" name="cam_type" id="cam_type" value="C" onclick="ChangedType()" 
			 <?php if ($cam_type == "C") echo "checked ";?>/>Collection Agency  
        </td>
    </tr>
	<tr><td class="head" colspan="4" style="padding-top:0px"><b>Company Information</b></td></tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Full company name.</td>
        <td><input type="text" name="cam_name" id="cam_name" size="36" onchange="Changed()" value="<?php echo $cam_name;?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">'Short' name for company.</td>
        <td><input type="text" name="cam_alias" id="cam_alias" size="36" onchange="Changed()" value="<?php echo $cam_alias;?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Physical street address.</td>
        <td><input type="text" name="cam_addr" id="cam_addr" size="36" onchange="Changed()" value="<?php echo $cam_addr;?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">City/State/Zip</td>
        <td>
        	<input type="text" name="cam_city" id="cam_city" size="24" onchange="Changed()" value="<?php echo $cam_city;?>" />&nbsp;
            <select name="cam_state" id="cam_state" onchange="Changed()" >
            	<?php StatesList2 ($cam_state);?>
            </select>&nbsp;
            <input type="text" name="cam_zip" id="cam_zip" size="10" onchange="Changed()" value="<?php echo $cam_zip;?>" />
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Main phone number. <span class="small">(Reception)</span></td>
        <td><input type="text" name="cam_phone_main" id="cam_phone_main" size="15" 
        	onchange="ChangedPhone('cam_phone_main')" value="<?php echo $cam_phone_main;?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Web site URL.</td>
        <td><input type="text" name="cam_URL" id="cam_URL" size="50" onchange="Changed()" value="<?php echo $cam_URL;?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">
        	Company designations.<span class="small" style="padding-left:10px">
        		(Leave blank if not applicable.)</span>
        </td>
        <td>
        	<input type="text" name="cam_designations" id="cam_designations" size="24" onchange="Changed()" 
        	value="<?php echo $cam_designations;?>" />
        	<span class="small" style="padding-left:10px">For copy/paste:&nbsp;&nbsp;&reg;&nbsp;&nbsp;&copy;</span>
            
        </td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
        <td colspan="2">States Serviced.&nbsp;<span class="small">(USPS abbreviations of where you have homes/units.)</span></td>
        <td><input type="text" name="cam_states_serviced" id="cam_states_serviced" onchange="Changed()" 
        	value="<?php echo $cam_states_serviced;?>" />
        &nbsp;<span class="small">(Separate with commas.)</span>
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Office hours.</td>
        <td><?php TextAreaCreate("cam_office_hours", $cam_office_hours);?></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Year company established.</td>
        <td>
        	<input type="text" name="cam_year_founded" id="cam_year_founded" size="5" onchange="Changed()" 
            	value="<?php echo $cam_year_founded;?>" />&nbsp;&nbsp;<span class="small">(YYYY)</span>
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Federal Tax ID.
        </td>
        <td><input type="text" name="cam_TIN" id="cam_TIN" size="12" onchange="Changed()" value="<?php echo $cam_TIN;?>" /><span class="adiblue small" style="padding-left:30px">(xx-xxxxxxx)</span>
        </td>
    </tr>
    
	<tr>
   	  <td class="head" colspan="3"><b>Primary Contact Info</b></td>
    	<td class="adiblue small" style="vertical-align:bottom">This is the person with which we will communicate regarding almost all issues.</td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Name of primary contact.</td>
        <td><input type="text" name="cam_primary_name" id="cam_primary_name" size="36" onchange="Changed()" value="<?php echo $cam_primary_name;?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Direct phone (or phone x extension) of primary contact.</td>
        <td><input type="text" name="cam_primary_phone" id="cam_primary_phone" size="20" 
        	onchange="ChangedPhone('cam_primary_phone')" value="<?php echo $cam_primary_phone;?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Mobile phone of primary contact.</td>
        <td><input type="text" name="cam_primary_mobile" id="cam_primary_mobile" size="20" 
        	onchange="ChangedPhone('cam_primary_mobile')" value="<?php echo $cam_primary_mobile;?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Email of primary contact.</td>
        <td><input type="text" name="cam_primary_email" id="cam_primary_email" size="50" 
        	onchange="Changed()" value="<?php echo $cam_primary_email;?>" /></td>
    </tr>
    
	<tr>
    	<td class="head" colspan="3">
        	<b>Website Contact Info</b>
            &nbsp;&nbsp;<span class="small">
        	<a href="javascript: ContactCopy('Website')">Copy from Primary Contact</a></span>
        </td>
    	<td class="adiblue small" style="vertical-align:bottom">This information is shown on the web site as the person to contact with questions.</td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Contact name to display on website.</td>
        <td><input type="text" name="cam_web_name" id="cam_web_name" size="36" onchange="Changed()" value="<?php echo $cam_web_name;?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Phone number to display on website.</td>
        <td><input type="text" name="cam_web_phone" id="cam_web_phone" size="20" 
        	onchange="ChangedPhone('cam_web_phone')" value="<?php echo $cam_web_phone;?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Email address to display on website.</td>
        <td><input type="text" name="cam_web_email" id="cam_web_email" size="50" onchange="Changed()" value="<?php echo $cam_web_email;?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Fax number to display on website. (Optional.)</td>
        <td><input type="text" name="cam_web_fax" id="cam_web_fax" size="20" 
        	onchange="ChangedPhone('cam_web_fax')" value="<?php echo $cam_web_fax;?>" /></td>
    </tr>
    
	<tr>
    	<td class="head" colspan="3" style="height: 32px">
        	<b>Billing/Payments Info</b>
            &nbsp;&nbsp;<span class="small">
        	<a href="javascript: ContactCopy('Billing')">Copy from Primary Contact</a></span>
        </td>
    	<td class="adiblue small" style="vertical-align:bottom; height: 32px;">This person will receive the invoices and billing reports we send.</td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Name of billing/payments contact.</td>
        <td><input type="text" name="cam_owner_name" id="cam_owner_name" size="36" onchange="Changed()" value="<?php echo $cam_owner_name;?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Direct phone (or phone x extension) of billing/payments contact.</td>
        <td><input type="text" name="cam_owner_phone" id="cam_owner_phone" size="20" 
        	onchange="ChangedPhone('cam_owner_phone')" value="<?php echo $cam_owner_phone;?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Email of billing/payments contact.</td>
        <td><input type="text" name="cam_owner_email" id="cam_owner_email" size="50" onchange="Changed()" value="<?php echo $cam_owner_email;?>" /></td>
    </tr>
    
	<tr>
    	<td class="head" colspan="3">
        	<b>IT Contact Info (optional)</b>
            &nbsp;&nbsp;<span class="small">
        	<a href="javascript: ContactCopy('IT')">Copy from Primary Contact</a></span>
        </td>
    	<td class="adiblue small" style="vertical-align:bottom">This person will be contacted by ResaleDocPro for issues regarding the client's website.</td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Name of IT contact.</td>
        <td><input type="text" name="cam_it_contact" id="cam_it_contact" size="36" onchange="Changed()" value="<?php echo $cam_it_contact;?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Direct phone (or phone x extension) of IT contact.</td>
        <td><input type="text" name="cam_it_phone" id="cam_it_phone" size="20" 
        	onchange="ChangedPhone('cam_it_phone')" value="<?php echo $cam_it_phone;?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Email of IT contact.</td>
        <td><input type="text" name="cam_it_email" id="cam_it_email" size="50" onchange="Changed()" value="<?php echo $cam_it_email;?>" /></td>
    </tr>

	<tr><td class="head" colspan="4" style="padding-top:24px">
    	<b>Financial Management &amp; Software</b></td>
    </tr>
    <tr id="separateAcctsRow">
        <td>&nbsp;</td>
        <td colspan="2">
        	Does your company provide separate records and bank accounts for each association you manage?
        </td>
        <td style="vertical-align:top">
        	<input type="radio" name="cam_separate_accounts" id="cam_separate_accounts" 
        		value="Y" onchange="Changed()"<?php
        		if ($cam_separate_accounts == "Y") echo ' checked';?> onchange="Changed()" />Yes&nbsp;
        	<input type="radio" name="cam_separate_accounts" id="cam_separate_accounts" 
        		value="N" onchange="Changed()"<?php
        		if ($cam_separate_accounts == "N") echo ' checked';?> onchange="Changed()" />No
        	<input type="radio" name="cam_separate_accounts" id="cam_separate_accounts" 
        		style="display:none" value="A" onchange="Changed()"<?php
        		if ($cam_separate_accounts == "A") echo ' checked';?> onchange="Changed()" />
        </td>
    </tr>
	<tr>
        <td>&nbsp;</td>
        <td colspan="2">Client's primary accounting software.</td>
        <td>
        	<select name="cam_software_acctng" id="cam_software_acctng" onchange="ChangedSoftware()"><?php
        		$ary = array("(Select)", "ATG", "Caliber", "eUnify", "Jenark", "TOPS", "Vantaca", "Other");
				OptionsFromArray($ary, $cam_software_acctng); ?>
			</select>
        </td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
        <td colspan="2">"Other" software and/or any third party  software, e.g. FULLfocus.</td>
        <td>
        	<input type="text" name="cam_software_other" id="cam_software_other" onchange="Changed()"
            	size="30" value="<?php echo $cam_software_other;?>" />
        </td>
    </tr>
	<tr>
    	<td class="head" colspan="4">
        	<b>Client Insurance Coverages</b>&nbsp;&nbsp;
        	<span class="small"><i>(If client is not an association management firm enter "(n/a)" for all values.)</i></span>
        </td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
        <td colspan="2"><b>Errors &amp; Omissions Insurance</b></td>
        <td>&nbsp;</td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Dollar amount limit of management company's E&amp;O coverage.</td>
        <td><input type="text" name="cam_errors_omissions" id="cam_errors_omissions" size="20" 
        	onchange="Changed()" value="<?php echo $cam_errors_omissions;?>" />&nbsp;&nbsp;
            <span class="small">Enter 'None' if no coverage.</span>
        </td>
    </tr>
	<tr><td colspan="4" style="height: 2px"></td></tr>
    <tr>
    	<td>&nbsp;</td>
        <td colspan="3">
        	<b>Fidelity/Crime/Employee Dishonesty ("Fidelity") Insurance</b>
        </td>
    </tr>
  	<tr>
        <td colspan="2">&nbsp;</td>
        <td>Dollar limit of Fidelity Insurance carried by the management company.</td>
        <td><input type="text" name="cam_fidelity_coverage" id="cam_fidelity_coverage" size="20" 
        	onchange="Changed()" value="<?php echo $cam_fidelity_coverage;?>" />&nbsp;&nbsp;
            <span class="small">Enter 'None' if no coverage.</span>
      	</td>
    </tr>
  	<tr>
        <td colspan="2">&nbsp;</td>
        <td>Is this limit sufficient to cover three months of assessments plus the reserve funds of the associations or an amount specified by  state law?</td>
        <td>
        	<input type="radio" name="cam_fidelity_sufficient" id="cam_fidelity_sufficient"
           	value="Y" onclick="Changed()"<?php 
			if ($cam_fidelity_sufficient == "Y") echo ' checked';?> />Yes
        	<input type="radio" name="cam_fidelity_sufficient" id="cam_fidelity_sufficient"
           	value="N" onclick="Changed()"<?php 
			if ($cam_fidelity_sufficient == "N") echo ' checked';?> />No
        	<input type="radio" name="cam_fidelity_sufficient" id="cam_fidelity_sufficient"
           	value="A" onclick="Changed()"<?php 
			if ($cam_fidelity_sufficient == "A") echo ' checked';?> />(n/a)
      	</td>
    </tr>

	<tr><td class="head" colspan="4"><b>Fees &amp; Charges that Apply to All Associations</b></td></tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2"><i>Default</i> fee for internal record changes. (a.k.a. administrative transfer fee.)</td>
        <td>$&nbsp;<input type="text" name="cam_admin_xfer_fee" id="cam_admin_xfer_fee" style="text-align:right" 
        	size="5" onchange="ChangedXferFee()" value="<?php echo number_format($cam_admin_xfer_fee, 2);?>" />
        &nbsp;&nbsp;<span class="small">(Can be overridden at association and order level.)</span>
        </td>
    </tr>
    
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Upcharge for paying cash.</td>
        <td>$&nbsp;<input type="text" name="cam_upcharge_cash" id="cam_upcharge_cash" size="5" style="text-align:right"  onchange="ChangedDollars('cam_upcharge_cash')" value="<?php echo number_format($cam_upcharge_cash, 2);?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Upcharge for check payment.</td>
        <td>$&nbsp;<input type="text" name="cam_upcharge_check" id="cam_upcharge_check" size="5" style="text-align:right"  onchange="ChangedDollars('cam_upcharge_check')" value="<?php echo number_format($cam_upcharge_check, 2);?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Upcharge for payment from escrow at closing.</td>
        <td>$&nbsp;<input type="text" name="cam_upcharge_closing" id="cam_upcharge_closing" size="5" style="text-align:right"  onchange="ChangedDollars('cam_upcharge_closing')" value="<?php echo number_format($cam_upcharge_closing, 2);?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Upcharge for payment using money order.</td>
        <td>$&nbsp;<input type="text" name="cam_upcharge_moneyorder" id="cam_upcharge_moneyorder" size="5" style="text-align:right"  onchange="ChangedDollars('cam_upcharge_moneyorder')" value="<?php echo number_format($cam_upcharge_moneyorder, 2);?>" /></td>
    </tr>

	<tr><td class="head" colspan="4"><b>Track &amp; Report Closing Payments</b></td></tr>
    <tr><td>&nbsp;</td>
    	<td colspan="3">
        	<i>This feature allows you to track and report the receipt of admin fees for property transfers<!-- 
			and, optionally, receipt of the closing payments due to the association-->. You can then produce reports showing the admin fee income, number of closings and closing rate, in total or by association, over a selectable period of time. When this feature is enabled, you must post into the program that the you have received the closing payments, the date they were received and the check numbers, and an order cannot be "hidden" until it is flagged &quot;Closed&quot; or &quot;Not Closing&quot;.</i>
        </td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
    	<td colspan="2">Track Receipt of Admin Fees?</td>
        <td>
        	<input type="radio" name="cam_admin_fee_tracking" id="cam_admin_fee_tracking"
            	value="Y"<?php if ($cam_admin_fee_tracking == "Y") echo ' checked';
				?> onClick="ChangedAdminTracking()" />Yes&nbsp;
        	<input type="radio" name="cam_admin_fee_tracking" id="cam_admin_fee_tracking"
            	value="N"<?php if ($cam_admin_fee_tracking == "N") echo ' checked';
				?> onClick="ChangedAdminTracking()" />No
        </td>
    </tr>
    <tr style="display:none">
    	<td>&nbsp;</td>
    	<td colspan="2">Track Closing Payments to Associations?</td>
        <td>
        	<input type="radio" name="cam_due_ca_tracking" id="cam_due_ca_tracking"
            	value="Y"<?php if ($cam_due_ca_tracking == "Y") echo ' checked';
				?> onClick="Changed()" />Yes&nbsp;
        	<input type="radio" name="cam_due_ca_tracking" id="cam_due_ca_tracking"
            	value="N"<?php if ($cam_due_ca_tracking == "N") echo ' checked';
				?> onClick="Changed()" />No
        </td>
    </tr>
<!--
	Access to inspections was removed 07/24/24
	Hidden fields are used at top of form.
	<tr>
	  <td class="head" colspan="4"><b>Inspections Module</b></td></tr>
	<tr>
    	<td>&nbsp;</td>
        <td colspan="3"><i>
        If the Inspections module is used, inspections will only be available for the Report types you select.&nbsp;For each of those Reports, you may select to require the purchase of an inspection, make its purchase optional, or include its cost in the cost of the Report. Each association can be set to incorporate the inspection as part of all of the selected Reports, or not offer it for any Report. A default inspector can be set for each association on its CA Settings 1 page.</i>
    	</td>
    </tr>
	<tr>
    	<td>&nbsp;</td>
        <td colspan="3" style="text-align: center; color:red; padding-top:5px; padding-bottom:10px">
        	<i><b>If an inspection is included in an order, the order cannot be delivered until the inspection results are entered.</b></i>
    	</td>
    </tr>

    <tr style="vertical-align: bottom">
        <td>&nbsp;</td>
        <td colspan="2">
        	Use the Inspections module?
        </td>
        <td>
            <input type="radio" name="cam_inspections_enable" id="cam_inspections_enable" value="Y" 
            onclick="ChangedInspect()" 
			<?php //if ($cam_inspections_enable == "Y") echo "checked ";?>/>Yes 
            <input type="radio" name="cam_inspections_enable" id="cam_inspections_enable" value="N" 
            onclick="ChangedInspect()" <?php //if ($cam_inspections_enable == "N") echo "checked ";?>/>No
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td>&nbsp;</td>
        <td>Message on ordering page explaining inspection service.</td>
        <td>//<?php TextAreaCreate("cam_inspections_text", $cam_inspections_text);?></td>
    </tr>
    <tr>
      	<td>&nbsp;</td>
      	<td>&nbsp;</td>
        <td>Send inspection-related emails to inspector?</td>
        <td>
            <input type="radio" name="cam_inspections_emails" id="cam_inspections_emails" value="Y" 
            onclick="Changed()" <?php //if ($cam_inspections_emails == "Y") echo "checked ";?>/>Yes 
            <input type="radio" name="cam_inspections_emails" id="cam_inspections_emails" value="N" 
            onclick="Changed()" <?php //if ($cam_inspections_emails == "N") echo "checked ";?>/>No
        </td>
    </tr>
    <tr>
      	<td>&nbsp;</td>
      	<td>&nbsp;</td>
        <td>Upcharge  for Inspection.</td>
        <td>$<input type="text" name="insp_fee" id="insp_fee" size="5" style="text-align:right"  
			value="<?php //echo number_format($cam_inspections_cam + $cam_inspections_us, 2);?>" disabled="true" />&nbsp;
        	<span class="small">(Contact ResaleDocPro to change pricing.)</span>
        </td>
    </tr>
    
    <tr>
    	<td>&nbsp;</td>
        <td>&nbsp;</td>
        <td colspan="2" style="vertical-align: bottom">If the report <i>requires</i> an inspection:</td>
   </tr>
   <tr>
    	<td>&nbsp;</td>
        <td>&nbsp;</td>
        <td>&nbsp;&nbsp;Number of days since last Inspection to not require one for a new order.</td>
        <td>
        	<input type="text" name="cam_inspections_days" id="cam_inspections_days" size="5" onchange="Changed()" 
            	style="text-align:right" value="<?php //echo $cam_inspections_days;?>" />
        	&nbsp;Days
         </td>
    </tr>
   <tr>
    	<td>&nbsp;</td>
        <td>&nbsp;</td>
        <td>&nbsp;&nbsp;Force inspection <u>even if</u> a pending order for that home includes one<br>
        	&nbsp;&nbsp;or an inspection has been done recently?</td>
        <td>
        	<input type="radio" name="cam_inspections_force" id="cam_inspections_force" 
            	value="Y" onclick="Changed()"<?php
				//if ($cam_inspections_force == "Y") echo " checked";?> />Yes&nbsp;
        	<input type="radio" name="cam_inspections_force" id="cam_inspections_force" 
            	value="N" onclick="Changed()"<?php
				//if ($cam_inspections_force == "N") echo " checked";?> />No
         </td>
    </tr>
-->
	<tr><td class="head" colspan="4"><b>Operational Settings - Notes</b></td></tr>
    <tr><td>&nbsp;</td>
    	<td colspan="3">
        	<b>The following options are controlled on a Report-by-Report basis:</b><br  />
        </td>
    </tr>
    <tr><td colspan="2">&nbsp;</td>
    	<td colspan="2">
            -&nbsp;Printing of owner balances and settlement information.<br>
            -&nbsp;Requesting/requiring entry of an escrow/loan number.<br>
            -&nbsp;Requesting/requiring entry of an anticipated closing date.<br>
            -&nbsp;Requesting/requiring entry of the Buyer's information.<br>
            -&nbsp;Allowed payment methods, including payment from escrow at closing.<br>
            -&nbsp;Cost and service levels for &quot;Rush&quot; processing.<br>
            -&nbsp;Offering hardcopy as an option.<br>
            -&nbsp;Printing cost for hardcopy orders.<br>
            -&nbsp;Handling charge for hardcopy orders.<br>
            -&nbsp;Shipping costs via various methods for hardcopy orders.<br>
            -&nbsp;Number of days after last delivery to allow downloading.<br>
            -&nbsp;Availability of and charges for Update Report.<br>
        </td>
    </tr>
    <tr><td style="height: 30px">&nbsp;</td>
    	<td colspan="3" style="text-align: center">
            <b>You should review each different Report type to verify that these settings are what you desire.</b>
        </td>
    </tr>
    <tr><td>&nbsp;</td>
    	<td colspan="3" style="text-align: center">
            <a href="javascript: ViewProducts()">View Report Types</a>
        </td>
    </tr>
    
	<tr><td class="head" colspan="4"><b>Client Operational Settings</b></td></tr>
    <tr>
    	<td>&nbsp;</td>
        <td colspan="3">
        The following options control how ResaleDocPro operates for you.  Changes made here will be effective as soon as you save them, or when a new order is entered, as appropriate.  For new clients, we set these to commonly-used values.  Should you have any questions regarding the best setting to use, please contact Tech Support.
        </td>
    </tr>
    <tr style="vertical-align: top">
        <td>&nbsp;</td>
        <td class="topspace" colspan="2">When an order is placed, should we send a Cc: email to the client<br>&nbsp;&nbsp;primary contact?</td>
        <td>
             <input type="radio" name="cam_order_email_cc" id="cam_order_email_cc" value="A" onclick="Changed()" <?php if ($cam_order_email_cc == "A") echo "checked ";?>/>For all orders.<br>
             <input type="radio" name="cam_order_email_cc" id="cam_order_email_cc" value="R" onclick="Changed()" <?php if ($cam_order_email_cc == "R") echo "checked ";?>/>For Rush orders, only.<br>  
             <input type="radio" name="cam_order_email_cc" id="cam_order_email_cc" value="N" onclick="Changed()" <?php if ($cam_order_email_cc == "N") echo "checked ";?>/>Never send this email.  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td class="topspace" colspan="2">
        	Enable Submit step for processing.<span style="padding-left:20px; font-size:85%">
        	(Two approvals to deliver an order.)</span>
        </td>
        <td class="topspace">
             <input type="radio" name="cam_use_submit_step" id="cam_use_submit_step" value="Y" 
             	onclick="ChangedSubmit()" <?php if ($cam_use_submit_step == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="cam_use_submit_step" id="cam_use_submit_step" value="N" 
             	onclick="ChangedSubmit()" <?php if ($cam_use_submit_step == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr id="managerreview">
    	<td colspan="2">&nbsp;</td>
    	<td>
    		Do managers review submitted orders before they are approved?
    	</td>
    	<td>
             <input type="radio" name="cam_manager_review" id="cam_manager_review" value="Y" 
             	onclick="ChangedReview()" <?php if ($cam_manager_review == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="cam_manager_review" id="cam_manager_review" value="N" 
             	onclick="ChangedReview()" <?php if ($cam_manager_review == "N") echo "checked ";?>/>No
		</td>  
    </tr>
    <tr id="managerapprove">
    	<td colspan="2">&nbsp;</td>
    	<td>
    		Allow managers to <u>approve</u> submitted orders?
    	</td>
    	<td>
             <input type="radio" name="cam_manager_approve" id="cam_manager_approve" value="Y" 
             	onclick="ChangedApprove()" <?php if ($cam_manager_approve == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="cam_manager_approve" id="cam_manager_approve" value="N" 
             	onclick="ChangedApprove()" <?php if ($cam_manager_approve == "N") echo "checked ";?>/>No
		</td>  
    </tr>
    <tr id="managerdeliver">
    	<td colspan="2">&nbsp;</td>
    	<td>
    		Allow managers to <u>deliver</u> approved orders?
    	</td>
    	<td>
             <input type="radio" name="cam_manager_deliver" id="cam_manager_deliver" value="Y" 
             	onclick="Changed()" <?php if ($cam_manager_deliver == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="cam_manager_deliver" id="cam_manager_deliver" value="N" 
             	onclick="Changed()" <?php if ($cam_manager_deliver == "N") echo "checked ";?>/>No
		</td>  
    </tr>
    
    <tr>
        <td>&nbsp;</td>
        <td colspan="3" class="head"><b>Who Signs Lender Reports?</b></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="3" style="padding-left:10px">
<p style="margin-top:0px; margin-bottom:5px"><i>This new feature allows you to select a default individual whose signature, title and contact information will appear on custom lender reports where a signature is requested. The &quot;signature&quot; will be printed electronically in script font.</i></p>
<p style="margin-top:0px; margin-bottom:5px"><i>You can pick one specific employee for all reports, the association's manager, or the person completing the form. If you choose &quot;Association Manager&quot; and no manager is selected for that association, we will use the person completing the form.  A specific employee must be an active ResaleDocPro user to be selected.</i>
		</td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td style="padding-bottom:10px">Whose signature is to appear on custom lender forms?</td>
        <td style="padding-bottom:10px">
        	<select name="cam_signs_lender_forms" id="cam_signs_lender_forms" onchange="Changed()">
        		<?php OptionsFromArray2($arySignatures, $cam_signs_lender_forms); ?>
        	</select>
        </td>
    </tr>


    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Number of days since last review of association settings to show warnings:<br>        	
        	<span class="adiblue" style="font-size:80%; font-weight:bold">
        		Automatic order delivery is <u>not</u> allowed unless a number of days is selected.
        	</span>
		</td>
        <td style="vertical-align:top">
        	<select name="cam_auto_deliver_days" id="cam_auto_deliver_days" onchange="ChangedDays()">
        		<?php OptionsFromArray2($aryAutoDays, $cam_auto_deliver_days); ?>
        	</select>
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="padding-bottom:10px">Automatically deliver orders for CA Docs, CAInfo and Occupancy reports, without your approval, when association data is current?</td>
        <td style="padding-bottom:10px; vertical-align:top">
             <input type="radio" name="cam_auto_deliver" id="cam_auto_deliver" value="Y" onclick="Changed()" <?php if ($cam_auto_deliver == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="cam_auto_deliver" id="cam_auto_deliver" value="N" onclick="Changed()" <?php if ($cam_auto_deliver == "N") echo "checked ";?>/>No  
        </td>
    </tr>

    <tr>
    	<td>&nbsp;</td>
    	<td class="topspace" colspan="2">
			Send weekly notices for unpaid payment-at-closing orders?
		</td>
        <td class="topspace">
            <input type="radio" name="cam_email_reminders" id="cam_email_reminders" value="Y" onclick="Changed()" <?php if ($cam_email_reminders == "Y") echo "checked ";?>/>Yes  
            <input type="radio" name="cam_email_reminders" id="cam_email_reminders" value="N" onclick="Changed()" <?php if ($cam_email_reminders == "N") echo "checked ";?>/>No&nbsp;&nbsp;
             <span class="small"><a href="javascript: ExampleEmail()">View Example</a></span> 
        </td> 
    </tr>

    <tr>
        <td>&nbsp;</td>
        <td class="topspace" colspan="2">
        	Offer 3rd Party Payment option to Public Users?<br><span style="font-size: smaller">
            &nbsp;&nbsp;If "No", credit card orders must be paid at time of order or order will not be added.<br>&nbsp;&nbsp;Your staff can still enter an order in-house and designate a 3rd party to pay.</span>
        </td>
        <td class="topspace" style="vertical-align: top">
             <input type="radio" name="cam_3rd_party_payments" id="cam_3rd_party_payments" value="Y" 
             	onclick="Changed()" <?php if ($cam_3rd_party_payments == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="cam_3rd_party_payments" id="cam_3rd_party_payments" value="N" 
             	onclick="Changed()" <?php if ($cam_3rd_party_payments == "N") echo "checked ";?>/>No  
        </td>
    </tr>

    <tr>
        <td>&nbsp;</td>
        <td class="topspace" colspan="2">
            Advise customers that payment-at-closing orders require payment even if the<br>sale does not close?
        </td>
        <td class="topspace" style="vertical-align: top">
             <input type="radio" name="cam_collect_unclosed" id="cam_collect_unclosed" value="Y" onclick="Changed()" <?php if ($cam_collect_unclosed == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="cam_collect_unclosed" id="cam_collect_unclosed" value="N" onclick="Changed()" <?php if ($cam_collect_unclosed == "N") echo "checked ";?>/>No  
        </td>
    </tr>

    <tr>
        <td>&nbsp;</td>
        <td class="topspace" colspan="2">
        	Allow managers to edit association settings?
        </td>
        <td class="topspace">
             <input type="radio" name="cam_managers_edit" id="cam_managers_edit" value="Y" onclick="Changed()" <?php if ($cam_managers_edit == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="cam_managers_edit" id="cam_managers_edit" value="N" onclick="Changed()" <?php if ($cam_managers_edit == "N") echo "checked ";?>/>No  
        </td>
    </tr>

    <tr>
    	<td>&nbsp;</td>
        <td class="topspace" colspan="2">
        	Number of days after a Disclosure is ordered to allow a Report including<br>&nbsp;&nbsp;closing information for that home to be ordered <i>without</i> purchasing another<br>&nbsp;&nbsp;Disclosure or a Disclosure Update.
        </td>
        <td class="topspace">
        	<input type="text" name="cam_closing_required_disclosure_days" id="cam_closing_required_disclosure_days" size="4" onchange="Changed()" style="text-align:right" value="<?php echo $cam_closing_required_disclosure_days;?>" />&nbsp;Days
            &nbsp;&nbsp;<span class="small">(0 = No requirement.)</span>
        </td> 
    </tr>    

    <tr style="vertical-align: top">
        <td>&nbsp;</td>
        <td class="topspace" colspan="2">
        	Number of days warning that an association document needs review.
        </td>
        <td class="topspace">
        	<input type="text" name="cam_doc_warning_days" id="cam_doc_warning_days" size="2" style="text-align:center"onchange="ChangedNum('cam_doc_warning_days')" value="<?php echo number_format($cam_doc_warning_days);?>" />&nbsp;Days
        </td>
    </tr>
    
    <tr>
    	<td style="height: 32px"></td>
        <td class="topspace" colspan="2" style="height: 32px">
        	Carrier used for Next Day and 2nd Day Air shipments, when offered.
        </td>
        <td class="topspace" style="height: 32px">
        	<select name="cam_ship_carrier" id="cam_ship_carrier" onchange="Changed()"><?php 
				$ary = array("FedEx", "UPS", "DHL");
				OptionsFromArray($ary, $cam_ship_carrier); ?>
			</select>
        </td>
    </tr>
    <tr>
        <td style="text-align: right">&nbsp;</td>
        <td class="topspace" colspan="2">
        	Additional charge for including custom lender report for available banks.
        </td>
        <td class="topspace">$&nbsp;<input type="text" name="lender_fee" id="lender_fee" size="5" style="text-align:right" value="<?php echo number_format($cam_lender_our_share + $cam_lender_cam_share, 2);?>" disabled="true" />&nbsp;
        	<span class="small">(Contact ResaleDocPro to change pricing.)</span></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td class="topspace" colspan="2">Client fee for manually completing lender's form.</td>
        <td class="topspace">$
        	<input type="text" name="cam_lender_manual" id="cam_lender_manual" size="5" 
        	style="text-align:right" onchange="ChangedDollars('cam_lender_manual')" value="<?php 
			echo number_format($cam_lender_manual, 2);?>" />&nbsp;
            <span class="small">(0 = You do not wish to provide this service.)</span>
        </td>
    </tr>
    
	<tr><td class="head" colspan="4"><b>Other Settings</b></td>
	<tr>
    	<td>&nbsp;</td>
        <td colspan="2">
        	Minimum past due balance at which owner is considered delinquent.
            <span class="small"><br>&nbsp;&nbsp;(Applies to Jenark software users only.)</span>
        </td>
        <td>$
        	<input type="text" name="cam_delinquent_min" id="cam_delinquent_min" size="5" 
            onchange="ChangedDollars('cam_delinquent_min')"  style="text-align:right" 
            value="<?php echo number_format($cam_delinquent_min, 2);?>" />
            &nbsp;&nbsp;<span class="small">(Zero = Any past due amount is considered delinquent.)</span>
        </td>
    </tr>

    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Default text inserted for how long information is valid.<br>
        &nbsp;&nbsp;<span class="small">Examples: 'for 30 days', 'until end of current month'.</span></td>
        <td><span class="small"><i>"The information in this report may be considered valid...</i></span><br>
        	<input type="text" name="cam_valid_info_text" id="cam_valid_info_text" size="50" 
        		value="<?php echo $cam_valid_info_text;?>" onchange="Changed()" />
        </td>
    </tr>

	<tr><td colspan="4" style="height: 5px"></td></tr>
    <tr style="vertical-align: top">
        <td>&nbsp;</td>
        <td colspan="2" style="vertical-align:top">
        	Message explaining regular (non-rush) service levels.<br>
        	<span class="adiblue" style="font-size:80%; padding-left:10px">
        		<i>Example: "Typical delivery is 7 to 10 business days after receipt of payment."</i>
        	</span>
        </td>
        <td style="vertical-align:top:"><?php TextAreaCreate("cam_reg_service_text", $cam_reg_service_text);?></td>
    </tr>
    
    <tr><td colspan="4" style="height: 5px"></td></tr>
    <tr style="vertical-align: top">
        <td>&nbsp;</td>
        <td colspan="2">Association <span class="adiblue"><b>Financial</b></span> information shown on Reports.</td>
        <td>
             <input type="radio" name="cam_financial_info_default" id="cam_financial_info_default" value="V" onclick="ChangedFinancials()" <?php if ($cam_financial_info_default == "V") echo "checked ";?>/>
             Always print the values in the ResaleDocPro database.<br>  
             <input type="radio" name="cam_financial_info_default" id="cam_financial_info_default" value="B" onclick="ChangedFinancials()" <?php if ($cam_financial_info_default == "B") echo "checked ";?>/>
             Never print financial details. Just print "See budget."<br>  
             <input type="radio" name="cam_financial_info_default" id="cam_financial_info_default" value="F" onclick="ChangedFinancials()" <?php if ($cam_financial_info_default == "F") echo "checked ";?>/>
             Never print financial details. Just print "See financials."<br>  
             <input type="radio" name="cam_financial_info_default" id="cam_financial_info_default" value="O" onclick="ChangedFinancials()" <?php if ($cam_financial_info_default == "O") echo "checked ";?>/>Optional by association.  
        </td>
    </tr>
    
    <tr><td colspan="4" style="height: 5px"></td></tr>
    <tr style="vertical-align: top">
        <td>&nbsp;</td>
        <td colspan="2">Association <span class="adiblue"><b>Insurance</b></span> information shown on Reports.</td>
        <td>
             <input type="radio" name="cam_insurance_info_default" id="cam_insurance_info_default" value="I" onclick="ChangedIns()" <?php if ($cam_insurance_info_default == "I") echo "checked ";?>/>Print the values in the ResaleDocPro database.<br>  
             <input type="radio" name="cam_insurance_info_default" id="cam_insurance_info_default" value="A" onclick="ChangedIns()" <?php if ($cam_insurance_info_default == "A") echo "checked ";?>/>Print "Contact agency." and agency info.<br>
             <input type="radio" name="cam_insurance_info_default" id="cam_insurance_info_default" value="C" onclick="ChangedIns()" <?php if ($cam_insurance_info_default == "C") echo "checked ";?>/>Print "See certificate."<br>  
             <input type="radio" name="cam_insurance_info_default" id="cam_insurance_info_default" value="O" onclick="ChangedIns()" <?php if ($cam_insurance_info_default == "O") echo "checked ";?>/>Optional by association.  
        </td>
    </tr>
    <tr><td colspan="4" style="height: 5px"></td></tr>
    
    <tr style="vertical-align: top">
        <td>&nbsp;</td>
        <td colspan="2">Include separate Disclosure Summary as first page of Disclosure?</td>
        <td>
             <input type="radio" name="cam_disclosure_summary" id="cam_disclosure_summary" value="Y" onclick="Changed()" <?php if ($cam_disclosure_summary == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="cam_disclosure_summary" id="cam_disclosure_summary" value="N" onclick="Changed()" <?php if ($cam_disclosure_summary == "N") echo "checked ";?>/>No&nbsp;&nbsp;  
            <span class="small"><a href="javascript: ExampleSummary()">View Example</a></span>  
        </td>
    </tr>
    <tr style="vertical-align: top">
        <td>&nbsp;</td>
        <td colspan="2">Include final page for buyer signature with Disclosure?</td>
        <td>
             <input type="radio" name="cam_disclosure_buyer_ack" id="cam_disclosure_buyer_ack" value="Y" onclick="Changed()" <?php if ($cam_disclosure_buyer_ack == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="cam_disclosure_buyer_ack" id="cam_disclosure_buyer_ack" value="N" onclick="Changed()" <?php if ($cam_disclosure_buyer_ack == "N") echo "checked ";?>/>No&nbsp;&nbsp;  
            <span class="small"><a href="javascript: ExampleAck()">View Example</a></span>  
        </td>
    </tr>
    
    <tr><td colspan="4" style="height: 5px"></td></tr>
    <tr style="vertical-align: top">
        <td>&nbsp;</td>
        <td colspan="2">
        	Hardcopy shipping methods offered.<br>
            <span style="font-size: smaller">(You must check at least one, even if you do not offer hardcopy.)</span>
        </td>
        <td>
			<?php CheckboxTable("lu_delivery_methods", $cam_ship_methods, 'ShipMethod', 2, false); ?>
        </td>
    </tr>
    
</table>

<table id="ADI" style="width: 99%; border-style: none; border-spacing: 4px; padding: 1px">
	<tr>
    	<td style="width: 5px; height: 5px"></td>
        <td style="width: 10px"></td>
        <td style="width: 450px"></td>
        <td style="width: 50%"></td>
    </tr>
	<tr><td colspan="4" class="head"><b>ResaleDocPro Operational Settings</b></td></tr>
	<tr>
        <td>&nbsp;</td>
        <td colspan="2"><u>Other</u> clients this client may access if user has permission.</td>
		<td>
			<input type="text" name="cam_offices" id="cam_offices" size="10"
				onchange="Changed()" value="<?php echo $cam_offices;?>" />
			<span class="adiblue" style="font-size:80%; padding-left:20px">
				(Leave blank if n/a. If more than 1, separate with bars.)
			</span>
		</td>
	</tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Timezone.</td>
        <td>
    		<select name="cam_timezone" id="cam_timezone" onchange="Changed()">
    			<option value="0"<?php if ($cam_timezone == 0) echo ' selected';?>>Eastern</option>
    			<option value="-1"<?php if ($cam_timezone == -1) echo ' selected';?>>Central</option>
    			<option value="-2"<?php if ($cam_timezone == -2) echo ' selected';?>>Mountain</option>
    			<option value="-3"<?php if ($cam_timezone == -3) echo ' selected';?>>Pacific</option>
    		</select>
		</td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Is client currently  being processed by ResaleDocPro?</td>
        <td>
             <input type="radio" name="cam_active" id="cam_active" value="Y" onclick="Changed()" <?php if ($cam_active == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="cam_active" id="cam_active" value="N" onclick="Changed()" <?php if ($cam_active == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">System credit card processing mode.</td>
        <td>
        	<input type="radio" name="cam_cc_mode" id="cam_cc_mode" value="Live" onclick="Changed()" <?php if ($cam_cc_mode == "Live") echo "checked ";?> />Live
        	<input type="radio" name="cam_cc_mode" id="cam_cc_mode" value="Test" onclick="Changed()" <?php if ($cam_cc_mode == "Test") echo "checked ";?> />Test
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Date company went live with ResaleDocPro.</td>
        <td><?php 
        	if (GoodDate($cam_orders_beg)) {
        		echo date('M j, Y', strtotime($cam_orders_beg));?>
        		<input type="hidden" name="cam_orders_beg" id="cam_orders_beg"  
            	value="<?php echo date('M j, Y', strtotime($cam_orders_beg));?>"><?php
            } else { ?>
        		<input type="text" name="cam_orders_beg" id="cam_orders_beg" size="10" 
        		onchange="Changed()" value=""><?php
        	} ?>
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Last day orders are to be accepted for this company.</td>
        <td>
        	<input type="text" name="cam_orders_end" id="cam_orders_end" size="10" onchange="Changed()" value="<?php
			if (GoodDate($cam_orders_end)) echo date('M j, Y', strtotime($cam_orders_end));?>">
			<script type="text/javascript">
            new tcal ({
                'formname': 'adiClientInfo',
                'controlname': 'cam_orders_end',
				'id': 'deactivate'
            });
            </script>            
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Last day client can access ResaleDocPro.</td>
        <td>
        	<input type="text" name="cam_access_end" id="cam_access_end" size="10" onchange="Changed()" 
            	value="<?php if (GoodDate($cam_access_end)) echo date('M j, Y', strtotime($cam_access_end));?>" />
			<script type="text/javascript">
            new tcal ({
                'formname': 'adiClientInfo',
                'controlname': 'cam_access_end',
				'id': 'noaccess'
            });
            </script>                        
        </td>
    </tr>
    <tr>
        <td style="text-align: right">&nbsp;</td>
        <td colspan="2">Largest document file size, in megabytes, that can be uploaded.</td>
        <td><input type="text" name="cam_doc_upload_limit" id="cam_doc_upload_limit" size="2" style="text-align:center" onchange="Changed()" value="<?php echo number_format($cam_doc_upload_limit);?>" />&nbsp;Megabytes
        </td>
    </tr>
    <tr style="vertical-align: top">
        <td>&nbsp;</td>
        <td colspan="2">How are discounts applied to orders?</td>
        <td>
             <input type="radio" name="cam_discount_method" id="cam_discount_method" value="A" onclick="Changed()" <?php if ($cam_discount_method == "A") echo "checked ";?>/>ResaleDocPro paid first.<br> 
             <input type="radio" name="cam_discount_method" id="cam_discount_method" value="C" onclick="Changed()" <?php if ($cam_discount_method == "C") echo "checked ";?>/>Client paid first.<br>
             <input type="radio" name="cam_discount_method" id="cam_discount_method" value="S" onclick="Changed()" <?php if ($cam_discount_method == "S") echo "checked ";?>/>
             Split loss equally. 
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Bill client for payment-at-closing orders as they are delivered?</td>
        <td>
             <input type="radio" name="cam_bill_as_delivered" id="cam_bill_as_delivered" value="Y" onclick="Changed()" <?php if ($cam_bill_as_delivered == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="cam_bill_as_delivered" id="cam_bill_as_delivered" value="N" onclick="Changed()" <?php if ($cam_bill_as_delivered == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Charge credit card convenience fee?</td>
        <td>
             <input type="radio" name="cam_convenience_fee" id="cam_convenience_fee" value="Y" onclick="Changed()" <?php if ($cam_convenience_fee == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="cam_convenience_fee" id="cam_convenience_fee" value="N" onclick="Changed()" <?php if ($cam_convenience_fee == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr>
      	<td>&nbsp;</td>
        <td colspan="2">Client's share of inspection fee.</td>
        <td>$&nbsp;<input type="text" name="cam_inspections_cam" id="cam_inspections_cam" onchange="ChangedInspFee()" size="5"  style="text-align:right" value="<?php echo number_format($cam_inspections_cam, 2);?>" /></td>
    </tr>
    <tr>
	    <td>&nbsp;</td>
        <td colspan="2">Our share of inspection fee.</td>
        <td>$&nbsp;<input type="text" name="cam_inspections_us" id="cam_inspections_us" onchange="ChangedInspFee()" size="5"  style="text-align:right" value="<?php echo number_format($cam_inspections_us, 2);?>" /></td>
    </tr>
    
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Client's share of fee for custom lender reports.</td>
        <td>$&nbsp;<input type="text" name="cam_lender_cam_share" id="cam_lender_cam_share" onchange="ChangedLender()" size="5"  style="text-align:right" value="<?php echo number_format($cam_lender_cam_share, 2);?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Our share of fee for custom lender reports.</td>
        <td>$&nbsp;<input type="text" name="cam_lender_our_share" id="cam_lender_our_share" onchange="ChangedLender()" size="5"  style="text-align:right" value="<?php echo number_format($cam_lender_our_share, 2);?>" /></td>
    </tr>
    <tr>
        <td style="text-align: right">&nbsp;</td>
        <td colspan="2">Who prints and ships hardcopy orders?</td>
        <td>
             <input type="radio" name="cam_print_who" id="cam_print_who" value="CAM" onclick="Changed()" <?php if ($cam_print_who == "CAM") echo "checked ";?>/>Client  
             <input type="radio" name="cam_print_who" id="cam_print_who" value="A" onclick="Changed()" <?php if ($cam_print_who == "ADI") echo "checked ";?>/>ResaleDocPro
             <input type="radio" name="cam_print_who" id="cam_print_who" value="N/A" onclick="Changed()" <?php if ($cam_print_who == "N/A") echo "checked ";?>/>Don't offer hardcopy.
        </td>
    </tr>

    <tr>
        <td style="text-align: right">&nbsp;</td>
        <td colspan="2">Allow documents to be purchased individually? (future use)</td>
        <td>
             <input type="radio" name="cam_doc_sell_individually" id="cam_doc_sell_individually" value="Y" onclick="Changed()" <?php if ($cam_doc_sell_individually == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="cam_doc_sell_individually" id="cam_doc_sell_individually" value="N" onclick="Changed()" <?php if ($cam_doc_sell_individually == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Per-page fee for client printing orders.</td>
        <td>$&nbsp;<input type="text" name="cam_print_per_page" id="cam_print_per_page" size="5" style="text-align:right" onchange="ChangedDollars('cam_print_per_page')" value="<?php echo number_format($cam_print_per_page, 2);?>" /></td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Minimum per-page printing fee.  (0=No min.)</td>
        <td>$&nbsp;<input type="text" name="cam_print_min" id="cam_print_min" size="5" style="text-align:right" onchange="ChangedDollars('cam_print_min')" value="<?php echo number_format($cam_print_min, 2);?>" /></td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Maximum per-page printing fee.  (0=No max.)</td>
        <td>$&nbsp;<input type="text" name="cam_print_max" id="cam_print_max" size="5" style="text-align:right" onchange="ChangedDollars('cam_print_max')" value="<?php echo number_format($cam_print_max, 2);?>" /></td>
    </tr>
        
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Upcharge for payment from invoice. (future use)</td>
        <td>$&nbsp;<input type="text" name="cam_upcharge_account" id="cam_upcharge_account" size="5" style="text-align:right" onchange="ChangedDollars('cam_upcharge_account')" value="<?php echo number_format($cam_upcharge_account, 2);?>" /></td>
    </tr>

    <tr style="vertical-align: top">
        <td>&nbsp;</td>
        <td colspan="2">If client manages both master and sub, and order is received for sub,<br>&nbsp;&nbsp;how should master information be handled? (future use)</td>
        <td>
             <input type="radio" name="cam_include_master" id="cam_include_master" value="Y" onclick="Changed()" <?php if ($cam_include_master == "Y") echo "checked ";?>/>Include master info at no charge.<br>  
             <input type="radio" name="cam_include_master" id="cam_include_master" value="N" onclick="Changed()" <?php if ($cam_include_master == "N") echo "checked ";?>/>Don't include but advise customer it is needed.<br>
             <input type="radio" name="cam_include_master" id="cam_include_master" value="C" onclick="Changed()" <?php if ($cam_include_master == "C") echo "checked ";?>/>Include master info and charge for two reports.
        </td>
    </tr>
        
	<tr><td class="head" colspan="4"><b>Sales Tax Info&nbsp;(future use)</b></td></tr>
    <tr>
        <td style="text-align: right">&nbsp;</td>
        <td colspan="2">*Collect sales tax on orders?</td>
        <td>
             <input type="radio" name="cam_tax_collect" id="cam_tax_collect" value="Y" onclick="Changed()" <?php if ($cam_tax_collect == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="cam_tax_collect" id="cam_tax_collect" value="N" onclick="Changed()" <?php if ($cam_tax_collect == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td>&nbsp;</td>
      <td>State sales tax rate percentage.</td>
      <td><input type="text" name="cam_tax_state_pct" id="cam_tax_state_pct" size="5" style="text-align:right" 
        	onchange="ChangedDollars('cam_tax_state_pct')" value="<?php echo number_format($cam_tax_state_pct, 2);?>" />&nbsp;%</td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td>&nbsp;</td>
      <td>County sales tax rate percentage.</td>
      <td><input type="text" name="cam_tax_county_pct" id="cam_tax_county_pct" size="5" style="text-align:right"
         onchange="ChangedDollars('cam_tax_county_pct')" value="<?php echo number_format($cam_tax_county_pct, 2);?>" />&nbsp;%</td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td style="width: 10px">&nbsp;</td>
        <td>County name.</td>
        <td><input type="text" name="cam_tax_county" id="cam_tax_county" size="24" onchange="Changed()" value="<?php echo $cam_tax_county;?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td>&nbsp;</td>
      <td>Local sales tax rate percentage.</td>
      <td><input type="text" name="cam_tax_local_pct" id="cam_tax_local_pct" size="5" style="text-align:right" 
        	onchange="ChangedDollars('cam_tax_local_pct')" value="<?php echo number_format($cam_tax_local_pct, 2);?>" />&nbsp;%</td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td>&nbsp;</td>
        <td>Federal sales tax rate percentage.</td>
        <td><input type="text" name="cam_tax_federal_pct" id="cam_tax_federal_pct" size="5" style="text-align:right"
         onchange="ChangedDollars('cam_tax_federal_pct')" value="<?php echo number_format($cam_tax_federal_pct, 2);?>" />&nbsp;%</td>
    </tr>

	<tr><td class="head" colspan="4"><b>Customization (future use)</b></td></tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">File name of small logo graphic.</td>
        <td><input type="text" name="cam_logo_small" id="cam_logo_small" size="24" onchange="Changed()" value="<?php echo $cam_logo_small;?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">File name of medium logo graphic.</td>
        <td><input type="text" name="cam_logo_medium" id="cam_logo_medium" size="24" onchange="Changed()" value="<?php echo $cam_logo_medium;?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">File name of large logo graphic.</td>
        <td><input type="text" name="cam_logo_large" id="cam_logo_large" size="24" onchange="Changed()" value="<?php echo $cam_logo_large;?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">File name of web site template.  (Future use.)</td>
        <td><input type="text" name="cam_site_template" id="cam_site_template" size="24" onchange="Changed()" value="<?php echo $cam_site_template;?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Color for text.</td>
        <td><input type="text" name="cam_site_forecolor" id="cam_site_forecolor" size="10" onchange="Changed()" value="<?php echo $cam_site_forecolor;?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Color for background.</td>
        <td><input type="text" name="cam_site_backcolor" id="cam_site_backcolor" size="10" onchange="Changed()" value="<?php echo $cam_site_backcolor;?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Color for accents.</td>
        <td><input type="text" name="cam_site_accentcolor" id="cam_site_accentcolor" size="10" onchange="Changed()" value="<?php echo $cam_site_accentcolor;?>" /></td>
    </tr>
</table>

<table style="width: 99%; border-style: none">
    <tr>
        <td style="width: 50%; height: 40px">
        	Last updated&nbsp;<?php if (GoodDate($cam_update_time)) echo date('Y-m-d H:i:s', strtotime($cam_update_time)); else echo '(Never)'; echo "&nbsp;by&nbsp;" . $cam_update_by;?>
        </td>
        <td style="width: 50%; text-align: right"><a href="adiMain.php">Main Menu</a></td>
    </tr>
  <tr>
  	<td style="height: 40px; text-align: center">
<?php
	if ($canEdit == 'Y') {  ?>
	    <input type="button" name="cmdSave" id="cmdSave" value="Save" onclick="SubmitIt('save')" />
<?php	
	} else echo '&nbsp;'; ?>
	</td>
	<td style="text-align: center">
<?php
	if ($canEdit == 'Y') {  ?>
        <input type="button" name="cmdCancel" id="cmdCancel" value="Cancel" onclick="Cancelled()" />
<?php	
	} else echo '&nbsp;'; ?>
    </td>
  </tr>
</table>
	
<script type="text/javascript">

/* INITIALIZE CONTROLS
	If user is not allowed to edit, all controls are set "readOnly" but none of them
	are disabled.  This prevents having to watch changing values during the enabling/
	disabling process or setting values that should be changed based on other values.
*/

	var allowEdits = "<?php echo $canEdit;?>";
	ctlChanged = false;		// this is defined in adiInclude.js
	
	var val = RadioGet(document.adiClientInfo['cam_type']);
	if (!(val == "M")) {
		document.getElementById('cam_errors_omissions').disabled = true;
		document.getElementById('cam_fidelity_coverage').disabled = true;
		DisableAll(document.adiClientInfo['cam_fidelity_sufficient'], "A");
	}

	ChangedSubmit("Y")

	if (allowEdits == 'Y') {
/*	
		var val = RadioGet(document.adiClientInfo['cam_rush_enable']);
		if (val == "N") {
			document.getElementById('cam_rush_text').disabled = true;
			document.getElementById('cam_rush_upcharge').disabled = true;
		}
*/		
		var myDays = document.getElementById('cam_auto_deliver_days').value;
		if (myDays == 0) {
			if (RadioGet(document.adiClientInfo['cam_auto_deliver']) == "Y") {
				RadioSet(document.adiClientInfo['cam_auto_deliver'], "N");
				ctlChanged = true;
			}
			DisableAll(document.adiClientInfo['cam_auto_deliver']);
		}
		
/*
		var val = RadioGet(document.adiClientInfo['cam_inspections_enable']);
		if (val == "N") {
			document.getElementById('cam_inspections_text').disabled = true;
			document.getElementById('cam_inspections_days').disabled = true;
			DisableAll(document.adiClientInfo['cam_inspections_emails'], "Y", "N");
			DisableAll(document.adiClientInfo['cam_inspections_force'], "N", "N");
		}
*/		
		var usr = "<?php echo $ut;?>";
		if (!(usr == "System Admin")) {
			document.getElementById("cam_id").disabled = true;
			document.getElementById("cam_code").disabled = true;
			DisableAll(document.adiClientInfo['cam_type']);
			document.getElementById("cam_doc_upload_limit").disabled = true;
			document.getElementById("ADI").style.display = "none";
		}
		
		if (document.getElementById('cam_software_acctng').value == "Jenark") {
			document.getElementById('cam_delinquent_min').disabled = false;
		} else {
			if (!(document.getElementById('cam_delinquent_min').value == "0.00")) {
				document.getElementById('cam_delinquent_min').value = "0.00";
				Changed();
			}
			document.getElementById('cam_delinquent_min').disabled = true;
		}
		
		var val = RadioGet(document.adiClientInfo['cam_admin_fee_tracking']);
		if (val == "Y") {
			EnableAll(document.adiClientInfo['cam_due_ca_tracking']);
		} else {
			DisableAll(document.adiClientInfo['cam_due_ca_tracking']);
		}
		
		HighlightBlankControls(document.adiClientInfo);
		NotRequired();
	
		if (document.getElementById('saved').value == "Y") {
			// Set buttons
			document.getElementById('cmdSave').disabled = true;
			document.getElementById('cmdCancel').disabled = true;
		}
				
	} else {
		// Make all controls except buttons readOnly.
		ReadOnlyAllControls(document.adiClientInfo);
	}

	var val = "<?php echo $val;?>";
	if (val > '') alert(val);

	var msg = "<?php echo $msg;?>";
	if (msg > '') alert(msg);
		
	var actn = document.getElementById("action").value;
	if (actn == "saved") alert("Your changes have been saved.");
	
	document.getElementById("action").value = '';
	
</script>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
