<?php

include_once("adiInclude.php");
include_once("adiIncludeEmails.php");
include_once("adiIncludeInspEmails.php");

SessionSet(false, "adiChangeOptions");

/*
	This page allows the user to change options, names, etc.  It should only be available
		to Admins or Customer Service.
	If 3rd party payment was selected on new_order3, the ord_payor_xx fields should be
		completed on arrival. If not, they will be blank. If changed to 3rd party on this
		page, those fields are shown and required.
	if (No Charge) is selected on this page, ord_3rd_party_pmt is set to "N" and related
		fields are blanked and hidden.
	If At Closing is selected, 3rd party is set to "Y" and related fields are displayed
		and required.
	IF PAYMENT HAS BEEN MADE OR HELD, 3RD PARTY IS FORCED TO "Y" BUT RELATED FIELDS ARE 
		NOT CHANGED.
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))			die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))		die("Change Options: Restricted access.");

function AddAddedNote($txt='')
{
	// Changes are not recorded unless order record is saved.
	global $addedNotes;
	if (!$addedNotes > '') {
		$addedNotes = " - Added " . $txt;
	} elseif (strpos($addedNotes, $txt) === false) {
		$addedNotes .= ", " . $txt;
	}
}
function AddChangedNote($txt='')
{
	// Changes are not recorded unless order record is saved.
	global $changedNotes;
	if (!$changedNotes > '') {
		$changedNotes = " - Changed " . $txt;
	} elseif (strpos($changedNotes, $txt) === false) {
		$changedNotes .= ", " . $txt;
	}
}
function AddDroppedNote($txt='')
{
	// Changes are not recorded unless order record is saved.
	global $droppedNotes;
	if (!$droppedNotes > '') {
		$droppedNotes = " - Removed " . $txt;
	} elseif (strpos($droppedNotes, $txt) === false) {
		$droppedNotes .= ", " . $txt;
	}
}
function AddOtherNote($txt='')
{
	// Changes are not recorded unless order record is saved.
	global $otherNotes;
	if (strpos($otherNotes, $txt) === false) {
		if ($otherNotes > '') $otherNotes .= "\r\n";
		$otherNotes .= " - " . $txt;
	}
}

// Navigation
PagePut("adiChangeOptions.php");

// Get session vars.
$ut = $_SESSION['sn_user_type'];
$un	= $_SESSION['sn_user_id'];
$ur = $_SESSION['sn_user_rel'];

// Test for Public User.
if ($ut == "Public User") {
	$err = "Please contact Tech Support to make changes to your order."
		. '<br><br>Click <a href="adiMain.php">here</a> to return to the Main Menu.';
	die($err);
}

$action = NullPost('action', 'reload');
// Neither of these actions are set until user is told about unsaved changes.
if ($action == "cancel") {
	$lnk = PagePop();
	header("location: " . $lnk);
}
if ($action == "main") {
	header("location: adiMain.php");
}

// Initialize variables.
// If these are > ''
$abort				= '';	// used upon load when info can't be edited (cancelled, archived, etc.)
$buyer_only			= true;	// used to determine if buyer can be an agent.
$err				= '';	// aborts page and shows error, link to return to previous page.
$email_msg 			= '';	// success/not messages for emails sent.

$msg 				= '';	// doesn't allow save due to missing required info. if shown, the
							//  four below are not shown.
$still_on_hold_msg 	= '';	// shows warning but allows save with missing emails.
$put_on_hold_msg 	= '';	// prompts for save & send of On Hold email, or don't save
$msg2				= '';	// additional message shown AFTER save advising of emails sent, etc.
$noapprove			= '';	// list of missing data that still allows save but, if not
							//	 corrected, order cannot be submitted or approved.

// if true, user is asked if email is to be sent.
$ask_changes = false;
$ask_charges = false;
$ask_hold	 = false;
$ask_release = false;

$changes_txt = '';
$charges_txt = '';

// on save, these are loaded with info that is added to ord_notes
$addedNotes 		= '';
$changedNotes 		= '';
$droppedNotes 		= '';
$otherNotes			= '';

$lnk 				= '';
$inspFile			= '';
$lenderFile			= '';
$draftFile			= '';
$lenderUploaded 	= "N";
$manualUploaded		= "N";
$draftThere			= "N";
$report_name		= "";

$alreadyPrinted 	= 'N';
$alreadyShipped 	= 'N';
$alreadyShippedBy 	= '';
$alreadyOnHold  	= 'N';
$alreadyDelivered	= 'N';
$alreadyCharged		= NullPost('alreadyCharged', "N");
$alreadyBilled		= NullPost('alreadyBilled', "N");

$changes_hist 		= -1;
$email_txt			= '';

$blocked_cc_rqstr	= NullPost('blocked_cc_rqstr', 'N');
$blocked_cc_payor	= NullPost('blocked_cc_payor', 'N');
$blocked_esc_rqstr	= NullPost('blocked_esc_rqstr', 'N');
$blocked_esc_payor	= NullPost('blocked_esc_payor', 'N');

// These fields are retrieved by queries. They are initialized here to prevent PHP
//	errors should the data not be found.
$cam_code				= "";
$cam_name				= "";
$cam_alias				= '';
$cam_print_who			= '';
$cam_lender_manual		= '';
$cam_lender_our_share	= 0;
$cam_lender_cam_share	= 0;
$cam_ship_methods		= '';
$cam_inspections_enable = '';

$ca_name				= "";
$ca_inspections_enable 	= '';
$ca_rules_changes_int	= '';
$ca_type				= '';
$ca_rental_prohibited	= '';
$ca_loan_FHA			= '';
$ca_loan_FHA_id 		= '';

$rqstr_type 		= "";
$rqstr_relationship = "";
$rqstr_status		= "";
$rqstr_extra		= "";
$rqstr_address		= "";
$rqstr_city			= "";
$rqstr_state		= "";
$rqstr_zip			= "";
$misc_id			= -1;
$misc_name			= '';
$misc_desc			= '';
$misc_pages			= 0;

$home_id 			= -1;
$home_acct			= '';
$home_owner_first	= '';
$home_owner_last	= '';
$home_house			= '';
$home_street		= '';
$home_unit			= '';
$home_parcel_text	= '';
$home_city			= '';
$home_state			= '';
$home_zip			= '';
$home_address 		= '';
$home_csz			= '';
$home_owner 		= '';
$home_blocked 		= "N";

$insp_id			= -1;
$insp_status		= -1;
$insp_assigned_to	= -1;
$insp_done_date 	= "";
$insp_cancelled_date= "";
$insp_pages			= 0;

$lender_id			= -2;
$lender_name		= "";
$lender_form		= "";

$changed			= NullPost('changed', 'N');
$orig_ship_method 	= NullPost('orig_ship_method');
$orig_payor_email 	= NullPost('orig_payor_email');
$orig_payor_name	= NullPost('orig_payor_name');
$agentCk			= CheckBoxPost('agentCk');

$aryHomes 		= array();
$aryLender 		= array();
$aryProducts 	= array();
$aryPayment		= array();
$aryShipping	= array();

// for HUD 9992
$submitterTypesLeft = array();
	$submitterTypesLeft[] = array("Association", "Condominium Association");
	$submitterTypesLeft[] = array("Consultant", "Project Consultant");
	$submitterTypesLeft[] = array("Management", "Management Company");

$submitterTypesMiddle = array();
	$submitterTypesMiddle[] = array("Mortgagee", "Mortgagee");
	$submitterTypesMiddle[] = array("Builder", "Builder");
	$submitterTypesMiddle[] = array("Developer", "Developer");

$submitterTypesRight = array();
	$submitterTypesRight[] = array("Attorney", "Attorney (agent)");
	$submitterTypesRight[] = array("Other", "Other Eligible Submitter");
	

$conn = ConnectDB();

// The following come from the queried data and may or may not be displayed or
//	be available for user edits.  

// Products fields needed by javascript.
// NOTE: prod_shipping_methods is NOT used!  Use cam_ship_methods, instead!
// Because this page cannot be accessed by public users, use FPO_payment_methods.

$prod_escrow_number 	= NullPost('prod_escrow_number', "N");
$prod_closing_date 	 	= NullPost('prod_closing_date', "N");
$prod_buyer_info 		= NullPost('prod_buyer_info', "N");
$prod_buyer_agent_allow = NullPost('prod_buyer_agent_allow', "Y");
$prod_seller_info 	 	= NullPost('seller_info', "N");
$prod_inspections_enable= NullPost('prod_inspections_enable', "N");
$prod_FPO_payment_methods = NullPost('prod_FPO_payment_methods', "Credit Card");
$prod_hardcopy_offer	= NullPost('prod_hardcopy_offer', "Y");
$prod_rush_offer		= NullPost('prod_rush_offer', "Y");

$lenderChanged			= NullPost('lenderChanged', 'N');
$uploads_pages			= NullPost('uploads_pages', 0);
$uploads_bank			= NullPost('uploads_bank');

$orig_inspect			= NullPost('orig_inspect');

// Orders Table
$ord_id					= NullPost('ord_id', -1);
$ord_number				= NullPost('ord_number');
$ord_entered_by			= NullPost('ord_entered_by', -1);
$ord_cam 				= NullPost('ord_cam', -1);
$ord_ca 				= NullPost('ord_ca', -1);
$ord_defaults_loaded	= NullPost('ord_defaults_loaded');

$ord_home 				= NullPost('ord_home', -1);
$ord_home_blocked 		= NullPost('ord_home_blocked', "N");
$ord_home_acct 			= NullPost('ord_home_acct');
$ord_home_owner 		= NullPost('ord_home_owner');
$ord_home_house 		= NullPost('ord_home_house');
$ord_home_street 		= NullPost('ord_home_street');
$ord_home_unit 			= NullPost('ord_home_unit');
$ord_home_city 			= NullPost('ord_home_city');
$ord_home_state 		= NullPost('ord_home_state');
$ord_home_zip 			= NullPost('ord_home_zip');
$ord_home_county		= NullPost('ord_home_county');

$ord_prod_id 			= NullPost('ord_prod_id', -1);
$ord_report_type 		= NullPost('ord_report_type');
$ord_report_form 		= NullPost('ord_report_form');
$ord_report_pages		= NullPost('ord_report_pages');
$ord_adden_id 			= NullPost('ord_adden_id', -1);
$ord_lender_id 			= NullPost('ord_lender_id', -2);
$ord_misc_id			= NullPost('ord_misc_id', -1);

$ord_update_for 		= NullPost('ord_update_for');
$ord_inspect_id			= NullPost('ord_inspect_id', -1);
$ord_inspect			= CheckBoxPost('ord_inspect');
$ord_rush				= CheckBoxPost('ord_rush');
$ord_print 				= NullPost('ord_print');
$ord_payment_received	= NullPost('ord_payment_received');
$ord_3rd_party_pmt		= CheckBoxPost('ord_3rd_party_pmt');
$ord_rqstr_id			= NullPost('ord_rqstr_id', -1);
$ord_rqstr_name 		= NullPost('ord_rqstr_name');
$ord_rqstr_company 		= NullPost('ord_rqstr_company');
$ord_rqstr_phone 		= NullPost('ord_rqstr_phone');
$ord_rqstr_email 		= NullPost('ord_rqstr_email');
$ord_payment_method 	= NullPost('ord_payment_method');
$ord_entered_time		= NullPost('ord_entered_time');
$ord_payment_time		= NullPost('ord_payment_time');
$ord_payor_name 		= NullPost('ord_payor_name');
$ord_payor_company 		= NullPost('ord_payor_company');
$ord_payor_phone 		= NullPost('ord_payor_phone');
$ord_payor_email 		= NullPost('ord_payor_email');

$ord_delivered_time		= NullPost('ord_delivered_time');
$ord_ship_method 		= NullPost('ord_ship_method', "Email");
$ord_3rd_party_ship		= NullPost('ord_3rd_party_ship', "N");
$ord_ship_name 			= NullPost('ord_ship_name');
$ord_ship_company 		= NullPost('ord_ship_company');
$ord_ship_extra			= NullPost('ord_ship_extra');
$ord_ship_addr 			= NullPost('ord_ship_addr');
$ord_ship_city 			= NullPost('ord_ship_city');
$ord_ship_state 		= NullPost('ord_ship_state');
$ord_ship_zip 			= NullPost('ord_ship_zip');
$ord_ship_phone 		= NullPost('ord_ship_phone');
$ord_ship_email 		= NullPost('ord_ship_email');

$ord_buyer_name 		= NullPost('ord_buyer_name');
$ord_buyer_phone 		= NullPost('ord_buyer_phone');
$ord_buyer_email 		= NullPost('ord_buyer_email');

$ord_fee_paid			= NullPost('ord_fee_paid', 0);
$ord_fee_balance_due	= NullPost('ord_fee_balance_due', 0);
$ord_transfer			= NullPost('ord_transfer', "N");
$ord_addl_emails 		= NullPost('ord_addl_emails');
$ord_escrow_num 		= NullPost('ord_escrow_num');
$ord_closing_date 		= NullPost('ord_closing_date');
$ord_seller_name		= NullPost('ord_seller_name');
$ord_notes 				= NullPost('ord_notes');
$ord_status				= NullPost('ord_status');
$ord_status_next		= NullPost('ord_status_next');
$ord_cc_charge			= NullPost('ord_cc_charge');
$ord_cc_hold			= NullPost('ord_cc_hold');
$ord_cc_last4			= NullPost('ord_cc_last4');
$ord_ck_number			= NullPost('ord_ck_number');

$spcl_lender_name		= NullPost('spcl_lender_name');
$spcl_lender_contact	= NullPost('spcl_lender_contact');
$spcl_lender_addr		= NullPost('spcl_lender_addr');
$spcl_lender_csz		= NullPost('spcl_lender_csz');
$spcl_lender_phone		= NullPost('spcl_lender_phone');
$spcl_lender_fax		= NullPost('spcl_lender_fax');
$spcl_lender_email		= NullPost('spcl_lender_email');

// HUD fields
$HUD_id		  		= NullPost('HUD_id', -1);

// For HUD-9991, $HUD_Section3 is forced to 'Y' & $HUD_Section4
// is set based upon $approval_type.
$HUD_Section4		= NullPost('HUD_Section4');
$approval_type		= NullPost('approval_type'); 

$HUD_FHA_Case 		= NullPost('HUD_FHA_Case');
$HUD_Review 		= NullPost('HUD_Review');
$HUD_Approval 		= NullPost('HUD_Approval');

$lender_FAHC 		= NullPost('lender_FAHC');
$submitter_type 	= NullPost('submitter_type');
$submitter_company 	= NullPost('submitter_company');
$submitter_name 	= NullPost('submitter_name');
$submitter_title 	= NullPost('submitter_title');
$submitter_addr 	= NullPost('submitter_addr');
$submitter_city 	= NullPost('submitter_city');
$submitter_state 	= NullPost('submitter_state');
$submitter_zip 		= NullPost('submitter_zip');
$submitter_phone 	= NullPost('submitter_phone');
$submitter_fax	 	= NullPost('submitter_fax');
$submitter_email 	= NullPost('submitter_email');
$submitter_tax_ID 	= NullPost('submitter_tax_ID');
$submitter_FHA_ID 	= NullPost('submitter_FHA_ID');

$bad_emails_in		= NullPost('bad_emails_in');
$bad_emails_now		= '';
$bad_emails_days	= NullPost('bad_emails_days', 0);
$bad_emails_msg		= NullPost('bad_emails_msg');

if ($err == '' && $action == "reload") {
// page just opened or manually reloaded.
	$changed = 'N';
	$action = '';
	$sql =	"SELECT orders.*, lender_hud_data.*, "
		  . "lender_uploads.uploads_bank, lender_uploads.uploads_pages "
 		  . "FROM orders "
 		  . "LEFT JOIN lender_hud_data ON orders.ord_id = lender_hud_data.HUD_ord "
		  . "LEFT JOIN lender_uploads ON orders.ord_id = lender_uploads.uploads_ord "
		  . "WHERE ord_id = "	. $_SESSION['sn_order'];
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Unable to retrieve order data:\n  Err: " . mysqli_error($conn)
			. "\n  SQL: " . $sql . "\n");
		$err = "Unable to retrieve order data.  If the problem persists, contact Tech Support with <br>"
			 . "the order ID, " . $_SESSION['sn_order'] . ".";
			 
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No data returned for order ID " . $_SESSION['sn_order']
			.	". If the problem persists, contact Tech Support.";
		mysqli_free_result($qry);
	
	} else {
		$row = mysqli_fetch_assoc($qry);
//		$row['ord_notes'] = 'Line 1<br>Line 2<br>Line 3';		
		$row = ReadPrep($row);
		extract($row);
 
		mysqli_free_result($qry);
		
		$orig_ship_method		= $ord_ship_method;
		$orig_payor_email		= $ord_payor_email;
		$orig_payor_name		= $ord_payor_name;
		$orig_inspect 			= $ord_inspect;
				
		if ($ord_lender_id > -1) {
			$a = explode("|", $ord_lender_spcl_data);
			// assure there are 7 fields
			while (count($a) < 7) { 
				$a[] = ''; 
			}
			$spcl_lender_name 	= $a[0];
			$spcl_lender_contact= $a[1];
			$spcl_lender_addr 	= $a[2];
			$spcl_lender_csz 	= $a[3];
			$spcl_lender_phone	= $a[4];
			$spcl_lender_fax 	= $a[5];
			$spcl_lender_email	= $a[6];
		}
		
		// initialize fields if no matching record was found.
		if (is_null($uploads_bank)) 	$uploads_bank = '';
		if (is_null($uploads_pages)) 	$uploads_pages = 0;
		
		if (strlen($HUD_Section4) > 0) {
			if ($HUD_Section4 == 'Y') $approval_type = 'S';
			else $approval_type = 'L';
		}
		
		// set needed vars based on data.
		if (GoodDate($ord_billed_time)) $alreadyBilled = "Y";
		if (GoodDate($ord_payment_time) && $ord_cc_charge > '') $alreadyCharged = "Y";
			
		// Validate that changes can be made to this order.
		if ($ord_status == "Cancelled") { 
			$abort = "You cannot change the options of a cancelled order.";
		}

		if (!strpos($ord_number, "-") === false) {
			$abort = "You cannot make changes to orders entered in the old AIS system.";
		}
		
		if (strlen($ord_archive_file) > 0) {
			$abort = "You cannot make changes to archived orders.";
		}

		if ($ord_payment_method == 'At Closing') {
			if ($ord_3rd_party_pmt != 'Y') {
				$ord_3rd_party_pmt = 'Y';
				$changed = 'Y';
				AddOtherNote("Set 3rd party payment for At Closing.");
				$msg .= "Forced 3rd party payment for payment at closing order.\\n";
				if (!$ord_payor_name > '') {
					$ord_payor_name = $ord_rqstr_name;
					$ord_payor_company = $ord_rqstr_company;
					$ord_payor_email = $ord_rqstr_email;
					$ord_payor_phone = $ord_rqstr_name;
				}
			}
		
		} elseif ($ord_payment_method == '(No Charge)') {
			if ($ord_3rd_party_pmt == 'Y') {
				$changed = "Y";
				AddOtherNote("Cleared 3rd party payment due to No Charge.");
				$msg .= "Cleared 3rd party payment due to No Charge.\\n";
			}
			$ord_3rd_party_pmt = 'N';
			$changed = 'Y';
			$ord_payor_name = '';
			$ord_payor_email = '';
			$ord_payor_company = '';
			$ord_payor_phone = '';
			
		} elseif ($ord_payor_email > '' && $ord_rqstr_email != $ord_payor_email
				&& $ord_3rd_party_pmt != 'Y') {
			// if emails are different it should be 3rd Party
			$ord_3rd_party_pmt = 'Y';
			$changed = 'Y';
			AddOtherNote("Emails different. Forced 3rd party payment.");
			$msg .= "Payor email different from requestor's. Forced 3rd party payment.\\n";
				
		} elseif ($ord_payor_email > '' && $ord_rqstr_email == $ord_payor_email
				&& $ord_3rd_party_pmt != 'N') {
			// emails are the same. should not be 3rd party.
			$ord_3rd_party_pmt = "N";
			$changed = 'Y';
			AddOtherNote("Emails are the same. Dropped 3rd party payment.");
			$msg .= "Payor's email same as Requestor's. Dropped 3rd party payment.\\n";
			// If payment made/held, do not clear payor info.
			if ($ord_payment_received == "N") {
				$ord_payor_name = '';
				$ord_payor_email = '';
				$ord_payor_company = '';
				$ord_payor_phone = '';
				AddOtherNote("Cleared payor info.");
				$msg .= "Cleared payor info.\\n";
			}
		} // end of not at closing, not no charge, 3rd/emails tests
		
		// check for blocked payments
		if (strlen($ord_rqstr_email) > 0) {
			$t = Chargebacks("Change Options", $ord_rqstr_email, $ord_rqstr_phone);
			$a = explode("|", $t);
			$blocked_esc_rqstr = $a[0];
			$blocked_cc_rqstr = $a[1];
		}
		if (strlen($ord_payor_email) > 0) {
			$t = Chargebacks("Change Options", $ord_payor_email, $ord_payor_phone);
			$a = explode("|", $t);
			$blocked_esc_payor = $a[0];
			$blocked_cc_payor = $a[1];
		}
		
	} // end of good query
} // end of action = reload

$notes_lines = substr_count($ord_notes, "\n") + 1;
if ($notes_lines == 1) $notes_lines = 2;

// Get CAM and CA data. (Doesn't change but fetch each load.)
if ($err == '') {
	$sql =	"SELECT ca_name, ca_inspections_enable, ca_rules_changes_int, ca_type, "
			. "cam_code, cam_name, cam_alias, cam_print_who, "
			. "cam_lender_manual, cam_lender_our_share, cam_lender_cam_share, "
			. "cam_inspections_enable, cam_ship_methods, "
			. "ca_rental_prohibited, ca_loan_FHA, ca_loan_FHA_id, ca_loan_ineligible6 "
		  	. "FROM ca1 "
		  	. "INNER JOIN cam ON ca1.ca_cam = cam.cam_id "
		  	. "INNER JOIN ca2 ON ca1.ca_id = ca2.ca_id "
		  	. "INNER JOIN ca9 ON ca1.ca_id = ca9.ca_id "
		  	. "WHERE ca1.ca_id = " . $ord_ca;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Unable to retrieve CAM and CA data:\n  Err: " . mysqli_error($conn)
			. "\n  SQL: " . $sql . "\n");
		$err = "Failed when retrieving CAM and CA info. If the problem persists, contact "
			. "Tech Support with the order number, " . $ord_number . ".";
		$action = '';
	} elseif (mysqli_num_rows($qry) != 1) {
		$rows = mysqli_num_rows($qry);
		if ($rows == 0) $t = "No data ";
		else $t = "Multiple rows ";
		trigger_error($t . "returned for CAM and CA data query:\n "
			. "  SQL: " . $sql . "\n");
		$err = "No data returned for CAM and CA.  Cannot continue. If problem persists, "
			. "contact Tech Support with the order number, " . $ord_number . ".";
		mysqli_free_result($qry);
		$action = '';
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
	}
}	

// load homes array and set initial values
if ($err == '') {
	$sql = 'SELECT home_id, home_house, home_street, home_unit, home_parcel_text, '
		.	'home_city, home_state, home_zip, home_county, home_owner_first, home_owner_last, '
		.	'home_blocked, home_acct '
		.	'FROM homes '
		.	'WHERE home_ca = ' . $ord_ca . ' AND NOT home_active = "N" '
		.	'ORDER BY home_street, home_house, home_unit, home_parcel_text';
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Query for homes data failed:\n  Err: " . mysqli_error($conn)
			. "\n  SQL: " . $sql . "\n");
		$err = "Failed when retrieving Homes data. If the problem persists, contact "
			. "Tech Support with the order number, " . $ord_number . ".";
		$action = '';
		
	} elseif (mysqli_num_rows($qry) == 0) {
		trigger_error("No homes returned for CA " . $ord_ca . ":\n"
			. "  SQL: " . $sql . "\n");
		$err = "No homes found for this association. If the problem persists, contact "
			. "Tech Support with the order number, " . $ord_number . ".";
		$action = '';
		mysqli_free_result($qry);
	} else {
		$found = false;
		while ($row = mysqli_fetch_assoc($qry)) {
			// Load the variables for the order's home.
			if ($row['home_id'] == $ord_home) {
				extract($row);
				$found = true;
			}
			// Add home to the array.
			$aryHomes[] = $row;
		}
		mysqli_free_result($qry);
		if (!$found) {
			trigger_error("Order's original home is no longer active:\n"
				. "  Order: " . $ord_number . "  home_id: " . $ord_home . "\n");
			$msg .= "The home previously selected for this order is no longer active. You "
				. "must choose another home using the link in the upper right corner.\\n";
		}
	}
}
	
// Load Products Array and set initial values.
if ($err == '') { 
	$sql = 'SELECT products.*, addendums.* FROM products '
		.	'LEFT JOIN addendums on prod_adden_id = addendums.adden_id '
		.	'WHERE prod_cam = ' . $ord_cam
		.	' AND NOT prod_avail_to = "No One" '
		.	' ORDER BY prod_display_name';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed retrieving product information. If this persists, contact "
			. "Tech Support with the order number, " . $ord_number . ".";
		trigger_error("Failed when retrieving product information:\n  Err: "
			. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		$action = '';
			
	} else {
		$found = false;
		while ($row = mysqli_fetch_assoc($qry)) {
			if (is_null($row['adden_id']))		$row['adden_id'] = -1;
			if (is_null($row['adden_name'])) 	$row['adden_name'] = '';
			if (is_null($row['adden_pages'])) 	$row['adden_pages'] = 0;
			if ($row['prod_id'] == $ord_prod_id) {
				// Load the variables for the order's product.
				extract($row);
				$found = true;
			}
			$aryProducts[] = $row;
		}
		mysqli_free_result($qry);
		if (!$found) {
			$msg .= "The report type previously selected for this order is no longer valid.  "
				. "You MUST select a new report type to make other changes to this order. "
				. "Use the link in the upper right corner.\\n";
			$ord_report_type = '';
			$ord_prod_id = -1;
			mysqli_free_result($qry);
			$action = '';
		}	
	} // end of good products query
}

// load lender array
if ($err == '') {
	if ($ord_report_type != "Lender") {
		$aryLender[] = array("lender_id"=>-2, "lender_name"=>"(n/a)", 
			"lender_form"=>"", "lender_pages"=>0, "lender_ca_types"=>"A");
		$aryLender[] = array("lender_id"=>-1, "lender_name"=>"(n/a)", 
			"lender_form"=>"", "lender_pages"=>0, "lender_ca_types"=>"A");
	} else {
		// Pages for standard lender report are already included in report_pages.
		$aryLender[] = array("lender_id"=>-2, "lender_name"=>"(Select)", 
			"lender_form"=>"", "lender_pages"=>0, "lender_ca_types"=>"A");
		$aryLender[] = array("lender_id"=>-1, "lender_name"=>"Standard Lender Form", 
			"lender_form"=>"", "lender_pages"=>0, "lender_ca_types"=>"A");
		// Some clients won't do manual lender forms. This is indicated by a zero price.
		if ($cam_lender_manual > 0) {	
			$aryLender[] = array("lender_id"=>0, "lender_name"=>"Manual Lender Form", 
				"lender_form"=>"", "lender_pages"=>$uploads_pages, "lender_ca_types"=>"A");
		}
		
		// Some clients won't do automated lender forms. This is indicated by a zero price.
		if ($cam_lender_our_share > 0 || $cam_lender_cam_share > 0) {
	
			// Add the automated forms to the array and set initial values, if needed.
			$sql = 'SELECT lender_id, lender_name, lender_form, lender_ca_types, lender_pages '
				.	'FROM lender_forms '
				.	'WHERE NOT lender_active = "N" '
				.	'ORDER BY lender_name, lender_form'; 
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Failed when retrieving list of Automated Lender Forms:\n  Err: "
					. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
				$err = "Failed retrieving list of Automated Lender Forms. If this persists, contact "
					. "Tech Support with the order number, " . $ord_number . ".";
				$action = '';
				
			} elseif (mysqli_num_rows($qry) == 0) {
				mysqli_free_result($qry);
				trigger_error("No Automated Lender Forms records returned:\n  SQL: " . $sql . "\n");
				$err = "No Automated Lender Forms found. If this persists, contact "
					. "Tech Support with the order number, " . $ord_number . ".";
				$action = '';
				
			} else {
				// Load the array.
				// NOTE: -2, -1, and 0 are not in the returned data.
				while ($row = mysqli_fetch_assoc($qry)) {
					if ($row['lender_id'] == $ord_lender_id) {
						// load the variables for the order's Automated lender report.
						extract($row);
					}
					$aryLender[] = $row;
				}
				mysqli_free_result($qry);
			} // end of records returned.
			
			// Make sure selected form is still available
			$found = false;
			foreach($aryLender as $i => $a) {
				if ($a['lender_id'] == $ord_lender_id) {
					$found = true;
					break;
				}
			}
			if ($found) {
				// remove Select from list
				foreach($aryLender as $i => $a) {
					if ($a['lender_id'] == -2) {
						unset($aryLender[$i]);
						break;
					}
				}
			} else {
				$action = '';
				$msg .= "The Automated Lender Form previously selected for this order is no longer available. "
					. "You MUST select a new custom lender report, or just the standard one, "
					. "from the pull-down list to make other changes to this order.\\n";
				$ord_lender_id = -2;
			} // end of not found
		} // end of test on auto forms being offered.
	} // end of report type is Lender
} // end of no errors before lender tests.

// Force "borrower" info settings for lender reports.
if ($err == '' && $ord_report_type == "Lender") {
	$prod_buyer_info = 'R';
	$prod_buyer_agent_allow = 'N';
}

// Inspection data is not changed until update is done.  Fetch it each load.
// Note that $ord_inspect may be changed from "Y" OR "I" to "N" by logic.
// Needed fields are initialized at top in case no record is returned.

if ($err == '' && $ord_inspect_id > 0) {
	$sql = "SELECT * FROM inspections WHERE insp_id = " . $ord_inspect_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed when retrieving inspection info:\n  Err: "
			. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		$err = "Failed retrieving inspection info. If this persists, contact "
			. "Tech Support with the order number, " . $ord_number . ".";
		$action = '';
	} elseif (mysqli_num_rows($qry) != 1) {
		$rows = mysqli_num_rows($qry);
		mysqli_free_result($qry);
		if ($rows == 0) $t = "No inspection data returned";
		else $t = "Multiple (" . $rows . ") inspection records returned";
		trigger_error($t . " for order " . $ord_number . "\n  SQL: " . $sql . "\n");
		$err = "Inspection data error. If this persists, contact "
			. "Tech Support with the order number, " . $ord_number . ".";
		$action = '';
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
	}
} // end of inspection ID > 0

if ($err == '' && $ord_misc_id > -1) {
	$sql = 'SELECT * FROM misc_forms WHERE misc_id = ' . $ord_misc_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed when retrieving misc doc info:\n  Err: "
			. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		$err = "Failed retrieving misc document info. If this persists, contact "
			. "Tech Support with the order number, " . $ord_number . ".";
		$action = '';

	} elseif (mysqli_num_rows($qry) == 0) {
		trigger_error("No misc doc info returned:\n  SQL: " . $sql . "\n");
		$err = "Miscellaneous forms data is missing. If this persists, contact "
			. "Tech Support with the order number, " . $ord_number . ".";
		mysqli_free_result($qry);
		$action = '';
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
	}
} // end of misc document included

//	Requestor cannot be changed on this page, but user type and status are not in orders record.
//  Previsous logic uses these fields, so easier just to leave it.
if ($err == '') {
	if ($ord_rqstr_id > -1) {
		$sql = "SELECT * FROM users WHERE user_id = " . $ord_rqstr_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed when retrieving requestor info:\n  Err: "
				. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
			$err = "Failed retrieving requestor info. If this persists, contact "
				. "Tech Support with the order number, " . $ord_number . ".";
			$action = '';
				
		} elseif (mysqli_num_rows($qry) == 0) {
			trigger_error("No requestor info returned for order " . $ord_number 
				. ":\n  SQL: " . $sql . "\n");
			$err = "User record for Requestor is missing. If this persists, "
				. "contact Tech Support with the order number, " . $ord_number . ".";
			mysqli_free_result($qry);
			$action = '';
			
		} else {
			$row = mysqli_fetch_assoc($qry);
			// Do NOT extract this record.
			$row = ReadPrep($row);
			$rqstr_type 		= $row['user_type'];
			$rqstr_relationship = $row['user_relationship'];
			$rqstr_status		= $row['user_status'];
			$rqstr_extra		= $row['user_extra'];
			$rqstr_address		= $row['user_address'];
			$rqstr_city			= $row['user_city'];
			$rqstr_state		= $row['user_state'];
			$rqstr_zip			= $row['user_zip'];
			mysqli_free_result($qry);
		} // end of good query
		
	} else {
		// requestor is not a registered user
		$rqstr_type 		= "Unknown";
		$rqstr_relationship = "Other";
		$rqstr_status 		= "A";
		$rqstr_extra		= "";
		$rqstr_address		= "";
		$rqstr_city			= "";
		$rqstr_state		= "";
		$rqstr_zip			= "";
	} // end of rqstr_id test
}

if ($err == '') {
	// see if order has already been printed, shippped, or put on Hold 
	//	and not released.
	
	if (GoodDate($ord_delivered_time)) $alreadyDelivered = 'Y';
	else $alreadyDelivered = 'N'; 
	
	$sql = "SELECT hist_action, hist_note FROM orders_history "
		.	'WHERE hist_ord_id = ' . $ord_id
		.	' ORDER BY hist_time';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to retrieve order history:\n  Err: " . mysqli_error($conn)
			. "\n  SQL: " . $sql . "\n");
		$err = "Failed when retrieving order's history. If this persists, contact "
				. "Tech Support with the order number, " . $ord_number . ".";
		$action = '';
			
	} else {
		while ($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			if ($hist_action == "Printed") 	$alreadyPrinted = 'Y';
			if ($hist_action == "Picked Up" || $hist_action == "Shipped") {
				$alreadyShipped = 'Y';
				$alreadyDelivered = 'Y';
				if ($hist_action == "Picked Up") {
					$alreadyShippedBy = "Picked Up";
				} else {
					$txt = $hist_note;
					$loc = strpos($txt, ":");
					if ($loc === false) $alreadyShippedBy = $txt;
					else $alreadyShippedBy = substr($txt, 0, $loc);
				}
			}
			if ($hist_action == "Emailed") {
				$alreadyDelivered = 'Y';
				$alreadyShippedBy = 'Email';
			}
			if ($hist_action == "Manual Hold") 		$alreadyOnHold = 'Y';
			if ($hist_action == "Hold Released") 	$alreadyOnHold = 'N';
		}
		mysqli_free_result($qry);
	}
}

if ($err == '' && $ord_print == 'Y' && ($cam_print_who == 'N' || $prod_hardcopy_offer == 'N')) {
	if ($alreadyPrinted == 'Y') {
		$abort = "This order has been printed but hardcopy is no longer allowed. "
			. "No changes can be made at this time.\\n"
			. "Contact Tech Support to get this resolved.\\n";
	}
	$action = '';
}

if ($err == '') {
	// Set paths and see if extra forms have been uploaded.
	$capath = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/forms/";
	$paddedord = str_pad($ord_id, 8, "0", STR_PAD_LEFT);
	$inspFile = $capath . $paddedord . "_Inspection.pdf";
	$lenderFile = $capath . $paddedord . "_Lender.pdf";
	$draftFile = $capath . $paddedord . "_DraftLender.pdf";
	$manualFile = $capath . $paddedord . "_BlankLender.pdf";
	
	if (is_file($lenderFile))	$lenderUploaded = "Y";
	clearstatcache(true);
	if (is_file($manualFile))	$manualUploaded = "Y";
	clearstatcache(true);
	if (is_file($draftFile))	$draftThere = "Y";
	clearstatcache(true);

	// Format home info for display.
	$home_owner = trim($home_owner_first . " " . $home_owner_last);

	if ($home_house > "" || $home_street > "" || $home_unit > "") {
		$home_address = trim($home_house . " " . $home_street);
		if ($home_unit > "") {
			$home_address .= " # " . $home_unit;
		}
	} else {
		$home_address = $home_parcel_text;
	}
	$home_address = trim($home_address);
	if (!$home_address > '') $home_address = "(unknown)";
	
	$home_csz = $home_city;
	if ($home_csz > '' && $home_state > '') $home_csz .= ", " . $home_state;
	$home_csz = trim($home_csz . "  " . $home_zip);
	
	// Format product name for display.
	// Note: Optional lender report is shown separately.
	$report_name = $prod_display_name;
	if ($ord_adden_id > 0) $report_name .= " with " . $adden_name . " Addendum";
	if ($ord_update_for > '') $report_name = "Updated " . $report_name;

	// Build arrary for shipping list.
	if ($ord_print == "N") {
		$aryShipping = array("Email");
	} else {
		if (GoodDate($ord_delivered_time)) $aryShipping[] = $ord_ship_method;
		else $aryShipping = explode("|", $cam_ship_methods);
	}
	
	// Build array for payment list.  Will have only one element if payment method is
	//	restricted due to No Charge, credit card hold/payment, or being already paid.
	// Note that "(No Charge)" is NOT included in the prod methods list. Page Adjust Charges
	//	must be used to do that if it has not already been done.
	if ($ord_payment_method == "(No Charge)") {
		// don't add any other methods
		$aryPayment[] = $ord_payment_method;
	} else if ($ord_cc_hold > '' ||	$ord_cc_charge > '' || $ord_payment_received == "Y") {
		// again, only the one method.
		$aryPayment[] = $ord_payment_method;
	} else {
		$aryPayment = explode("|", $prod_FPO_pmt_methods);
	}
}
	
// set any missing 3rd Party info for payment at closing orders.
if ($err == '' && $ord_payment_method == "At Closing") {
	$ord_3rd_party_pmt = "Y";
	if (strlen($ord_payor_name) == 0 && strlen($ord_payor_email) == 0
			&& ($rqstr_relationship == "Escrow / Title Company" || $rqstr_relationship == "Attorney") ) {
		$ord_payor_name 	= $ord_rqstr_name;
		$ord_payor_company 	= $ord_rqstr_company;
		$ord_payor_phone 	= $ord_rqstr_phone;
		$ord_payor_email 	= $ord_rqstr_email;
	}
}

// ALL DATA NOW AVAILABLE //
// this setting hides the 3rd party checkbox and tests any returned email
//	for being same domain as requestor.
$buyer_only = $prod_buyer_agent_allow = "N";

if ($err == '' && $action == 'update') {
	// Validate input.
	// If $msg > '', data cannot be saved.
	// If $noapprove > '', data can be saved but order cannot be approved.
	
	if ($ord_home < 0)		$msg .= " - You must select a home.\\n";
	
	// Requestor info cannot be edited on this page.
	
	// Closing info
	if (strlen($ord_escrow_num) == 0 && $prod_escrow_number == "R") { 
		if ($ord_report_type == "Lender") {
			$msg .= " - The loan number is required.\\n";
		} else {
			$msg .= " - The escrow/closing number is required.\\n";
		}
	}
	
	$ord_lender_spcl_data = '';
	if ($ord_lender_id < 0) {
		// leave blank		
	} else {
		// verify phone/fax formats
		$spcl_lender_phone = FormatPhone($spcl_lender_phone);
		$spcl_lender_fax = FormatPhone($spcl_lender_fax);
		
		if (!$spcl_lender_name > '' || !$spcl_lender_contact > ''
		 || !$spcl_lender_addr > '' || !$spcl_lender_phone > '') {
			$noapprove .= " - Some of the Lender Report Information is missing.\\n";
			
		} elseif (strlen($spcl_lender_email) > 0) { 
			if (!validEmail($spcl_lender_email, "adiChangeOptions - Lender")) {
				$msg .= " - The Lender Email is invalid.\\n"
					. "    Reason: " . $_SESSION['sn_error'] . "\\n";
				$_SESSION['sn_error'] = "";
				$spcl_lender_email = '';
			}
		} else {
			$noapprove .= " - The Lender Email is missing.\\n";
			// if email is missing, changes can still be saved. See below, after save.
		}
		if ($ord_lender_id == 115 && strlen($spcl_lender_fax) == 0) {
			$noapprove .= " - The Lender Fax number is required for the HUD-9991.\\n";
		}
		if (strlen($lender_FAHC) == 0 &&
				($ord_lender_id == 114 || $ord_lender_id == 115)) {
			$noapprove .= " - The Lender's FHA ID is missing.\\n";
		}

		$ord_lender_spcl_data = $spcl_lender_name . "|" . $spcl_lender_contact . "|"
			. $spcl_lender_addr . "|" . $spcl_lender_csz . "|" . $spcl_lender_phone . "|"
			. $spcl_lender_fax . "|" . $spcl_lender_email;
			
		if ($ord_lender_spcl_data == "||||||") $ord_lender_spcl_data = '';
		
		if ($ord_lender_id == 114) {	// HUD 9992
			// Field lender_FAHC is now optional		
			$ary = array( 
				"HUD_Review", "HUD_Approval", "submitter_type"
			);
			foreach ($ary as $f) {
				if (strlen(${$f}) < 2) {
					$noapprove .= " - You have not made selections for all of the HUD-9992 "
						. "options.\\n";
					break;
				}
			}
			
			$ary = array( 
				"submitter_email", "submitter_name", "submitter_title", "submitter_company", 
				"submitter_addr", "submitter_city", "submitter_state", "submitter_zip", 
				"submitter_phone", "submitter_tax_ID", "submitter_FHA_ID");
				
			foreach ($ary as $f) {
				if (strlen(${$f}) < 2) {
					$noapprove .= " - Some of the HUD-9992 Submitter Information is missing.\\n";
					break;
				}
			}
			
			if (strlen($submitter_email) > 0) { 
				if (!validEmail($submitter_email, "adiChangeOptions - HUD-9992")) {
					$msg .= " - The Submitter Email is invalid.\\n"
						. "    Reason: " . $_SESSION['sn_error'] . "\\n";
					$_SESSION['sn_error'] = "";
					$spcl_lender_email = '';
				}
			}
			if (strlen($submitter_state) == 0 || $submitter_state == '--' || $submitter_state == '??') {
				$noapprove .= " - Please select the Submitter's state\\n";
			}
		} // end of 114
		
		if ($ord_lender_id == 115) {	// HUD 9991
			if (strlen($approval_type) == 0) {
				$noapprove .= " - No Approval Type for the HUD-9991 has been selected.\\n";
			} elseif (strlen($HUD_FHA_Case) == 0) {
				$noapprove .= " - The FHA Case Number for the HUD-9991 is missing.\\n";
			}
		} // end of 115
	} // end of lender_id > -1

	$ord_closing_date = trim($ord_closing_date);
	if ($ord_closing_date == "(Unknown)") {
		// let it go through
	} elseif (strlen($ord_closing_date) == 0) {
		if ($prod_closing_date == "R") {
			$msg .= " - The anticipated closing date is required.\\n";
		}
	} elseif (!GoodDate($ord_closing_date)) {
		$msg .= " - The anticipated closing date is invalid.  Format is mm/dd/yyyy. \\n";
	}
	
	if ($prod_seller_info == "R" && strlen($ord_seller_name) == 0) {
		$msg .= " - The seller's name is required.\\n";
	}
	
	// NOTE! Buyer info cannot be edited on this page!
	if ($ord_transfer == 'Y' && $prod_buyer_info != 'N' && $prod_buyer_info != 'Y') {
		$b = $prod_buyer_info;
		$badbuyer = false;
		
		if (strlen($ord_buyer_name) == 0) {
			$badbuyer = true;;
		}
		if (strlen($ord_buyer_email) == 0 && ($b == 'E' || $b == 'P')) {
			$badbuyer = true;
		}
		if (strlen($ord_buyer_phone) == 0 && $b == 'P') {
			$badbuyer = true;
			
		}
		
		if ($badbuyer) {
			if ($prod_buyer_agent_allow == "Y") $txt = "Buyer/Agent";
			else $txt = "Buyer";
			$noapprove .= " - Some of the required " . $txt . " information is missing.\\n"
				. "   (Use the link on Order Info to correct.)\\n"; 
		}
	} // end of ord_transfer = 'Y' and some buyer info required. 
			
	if ($ord_print == 'Y') {	
		if (!$ord_ship_name > '') {  
			$msg .= " - We must have the name of the person receiving the order.\\n";
		}
		
		$ord_ship_phone = FormatPhone($ord_ship_phone);
		if (!$ord_ship_phone > '') {
			$msg .= " - A contact phone number for the person receiving the order is required.\\n";
		}
		
		if (strlen($ord_ship_email) > 0) {
			if (!validEmail($ord_ship_email, "adiChangeOptions - ship") ) {
				$msg .= " - The Ship To email address is invalid.\\n"
					. "    Reason: "	. $_SESSION['sn_error'] . "\\n";
				$_SESSION['sn_error'] = '';
				$ord_ship_email = '';
			}
		} else {
			// if email is missing, order can still be saved. See below save.
			$noapprove .= " - The Ship To email address is missing.\\n";
		}
		
		if ($ord_ship_method != "Office Pickup") {
			if (!$ord_ship_addr > '' || !$ord_ship_city > '' || !$ord_ship_state > ''
			 || $ord_ship_state == '--' || $ord_ship_state == "??" || !$ord_ship_zip > '') {
				$msg .= " - A complete Ship To address is required.\\n"; 
			}
		}
	} // end of ord_print = Y

// If payment has been received, method can't be changed.
// If credit card has been held, method can't be changed.
// If not received and method changes to or from At Closing, ord_payment_received 
//	must be adjusted to or from "E" to "N".
	
	if ($ord_3rd_party_pmt == "Y") {
		if ($ord_payment_method == "Credit Card") 		$p = "Cardholder";
		elseif ($ord_payment_method == "At Closing")	$p = "Billing Contact";
		else $p = "Payor";
		
		$tst = $ord_payor_email . $ord_payor_name . $ord_payor_company . $ord_payor_phone;
		if (strlen($tst) == 0) {
			$msg .= " - You must provide the " . $p . "'s information.\\n";
		} else {
			if (strlen($ord_payor_name) == 0) {
				$msg .= " - You must provide the name of the person making payment.\\n";
			}
			if ($ord_payment_method == "At Closing" && strlen($ord_payor_company) == 0) {
				$msg .= " - A company or firm name is required for payment at closing.\\n";
			}
			if (strlen($ord_payor_phone) == 0 && $ord_payment_method != "Credit Card") {
				$msg .= " - The phone number of the person making payment is required.\\n";
			}
			if (strlen($ord_payor_email) > 0) {
				if (!validEmail($ord_payor_email, "adiChangeOptions - billing")) {
					$msg .= " - The " . $p . "'s email address is invalid.\\n"
						. "    Reason: "	. $_SESSION['sn_error'] . "\\n";
					$ord_payor_email = '';
				}
				$_SESSION['sn_error'] = '';
				
			} else {
				// if email is missing, order can still be saved. See below save logic
				$noapprove .= " - The " . $p . "'s email address is missing.\\n";
			}
		} // end of some payor info is there
	} // end of 3rd party payment.
	
	if (strlen($ord_addl_emails) > 0) {
		$e = explode(";", $ord_addl_emails);
		foreach ($e as $tst) {
			if (!validEmail(trim($tst), "adiChangeOptons - addl")) {
				$msg .= " - Additional email " . $tst . " is invalid.\\n"
					  . "    Reason: "	. $_SESSION['sn_error'] . "\\n"
					  . "    It was removed.\\n";
				$ord_addl_emails = str_replace($tst, "", $ord_addl_emails);
				$_SESSION['sn_error'] = '';
			}
		} // end of foreach
		$ord_addl_emails = str_replace(";;", ";", $ord_addl_emails);
		$ord_addl_emails = trim($ord_addl_emails, ";");
	} // end of addl emails there.

	if (strlen($msg) > 0) {
		$msg = "There are missing or invalid required fields:\\n" . $msg . "\\n";
		// prevent saving and display of other messages.
		$action = '';
	} // end of missing fields found
	
} // end of data validation prior to save

if ($err == '' && $action == 'update') {
	// Fetch the old record again, then change all field names to "old_".  This will be
	//	used to compare to values posted by this page to determine what has changed.
	$sql = 'SELECT * FROM orders WHERE ord_id = ' . $ord_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Error retrieving current order record for update:\n  Err: "
			. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		$err = "Could not determine changes made. If the problem persists, contact "
			. "Tech Support with the order number, " . $ord_number . ".";
		$action = '';
	} elseif (mysqli_num_rows($qry) == 0) {
		trigger_error("No orders record returned for change comparison:\n  SQL: " . $sql . "\n");
		$err = "Could not compare data for changes made. If the problem persists, contact "
			. "Tech Support with the order number, " . $ord_number . ".";
		mysqli_free_result($qry);
		$action = '';
	} else {
		// create new array with "old_" field names.
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		$old = array();
		foreach ($row as $key => $value) {
			$i = "old_" . substr($key, 4);
			$old[$i] = $value;
		}
		mysqli_free_result($qry);
		extract($old);	
		
		$a = explode("|", $old_lender_spcl_data);
		while (count($a) < 7) { 
			$a[] = ''; 
		}
		$old_lender_name 	= $a[0];
		$old_lender_contact	= $a[1];
		$old_lender_addr 	= $a[2];
		$old_lender_csz 	= $a[3];
		$old_lender_phone	= $a[4];
		$old_lender_fax 	= $a[5];
		$old_lender_email	= $a[6];
			
	} // end of good old values query
} // end of action = update

if ($err == '' && $action == 'update') {
	// Compare 'ord' values (the new ones) to the 'old' (original) values.  If
	//	different, add to changed/dropped/added messages.
	// Keep all update code within this IF because special message is appended to
	//	$err at the end of the routine if an error has occurred.
	
	if ($ord_report_type != $old_report_type) {
		AddChangedNote('Report Type');
	}
	
	// Requestor Info - Can only be edited on this page if not a registered user.
	if ($ord_rqstr_name != $old_rqstr_name) {
		AddChangedNote("Requestor Name from " . $old_rqstr_name . " to " . $ord_rqstr_name);
	}
	if ($ord_rqstr_company != $old_rqstr_company) {
		AddChangedNote("Requestor Company");
	}
	if ($ord_rqstr_phone != $old_rqstr_phone) {
		AddChangedNote("Requestor Phone");
	}
	if ($ord_rqstr_email != $old_rqstr_email) {
		AddChangedNote("Requestor Email from " . $old_rqstr_email . " to " . $ord_rqstr_email);
	}
	
	// Seller - No status or charges
	if ($ord_seller_name != $old_seller_name) {
		if (!$ord_seller_name > '') 		AddDroppedNote("Seller Name");
		elseif (!$old_seller_name > '')		AddAddedNote("Seller Name");
		else AddChangedNote("Seller Name");
	}
	
	// Buyer info depends upon ord_transfer.
	if ($ord_transfer != $old_transfer) {
		if ($ord_transfer == "Y") {
			AddChangedNote("From refi to resale.");
		} else {
			AddChangedNote("From resale to refi.");
			$sz = strlen($ord_buyer_name) + strlen($ord_buyer_email) + strlen($ord_buyer_phone);
			if ($sz > 0) AddDeletedNote("Buyer info.");
			$ord_buyer_name = '';
			$ord_buyer_email = '';
			$ord_buyer_phone = '';
		}
	}
	
	// Buyer Info cannot be edited on this page.
	
	// Lender Forms
	// Existing manual form cannot be replaced on this page but its info
	//	can be changed. Typically (but not verified) a value -2 indicates
	//  not a lender report and -1 indicates no custom lender form.
	
	$remove_lender_data = false;	// If true, forces removal of lender_answers for order.
	
	if (($ord_lender_id < 0 && $old_lender_id < 0) || $ord_lender_id == $old_lender_id) {
		// no change
			
	} elseif ($old_lender_id > 0 && $ord_lender_id > 0) {
		// Automated Lender Form changed
		AddChangedNote("Automated Lender Form");
		$remove_lender_data = true;
		
	} else {
		if ($old_lender_id < 0) {
		// no previous custom form
			if ($ord_lender_id == 0) {
				AddAddedNote("Manual Lender Form");
			} elseif ($ord_lender_id > 0) {
				AddAddedNote("Automated Lender Form");
			}
			
		} elseif ($old_lender_id == 0) {
			// old was manual, new is different
			RemoveManualLenderForm($conn, $cam_code, $ord_ca, -1, $ord_id);
			if ($err > '') {
				trigger_error("Change Options: Error when removing manual lender form from order "
					. $ord_id . ". Error was" . $err);
				$err = '';
			}  	
			$manual_pages = 0;
			if ($ord_lender_id < 0) {
				AddDroppedNote("Manual Lender Form");
			} elseif ($ord_lender_id > 0) {
				AddOtherNote("Replaced Manual Lender Form with Automated Lender Form");
			}
			
		} else {
			// old was automated, new is different
			$remove_lender_data = true;
			if ($ord_lender_id < 0) {
				// custom dropped
				AddDroppedNote("Custom Lender Form");
				
			} elseif ($ord_lender_id == 0) {
				// auto replaced with manual
				AddOtherNote("Replaced Automated Lender Form with Manual Lender Form");
			}
		}
			
		if (is_file($draftFile)) {
			if (unlink($draftFile)) {
				AddOtherNote("Previous draft lender form was deleted.");
			} else {
				trigger_error("Could not remove old completed lender form for order "
					. $ord_number . ":\n  " . $draftFile);
			}
		}
		clearstatcache(true);
		if (is_file($lenderFile)) {
			if (unlink($lenderFile)) {
				AddOtherNote("Previous completed lender form was deleted.");
			} else {
				trigger_error("Could not remove old completed lender form for order "
					. $ord_number . ":\n  " . $lenderFile);
			}
		}
		clearstatcache(true);
		
		if ($remove_lender_data) {
			$sql = "DELETE FROM lender_answers WHERE ansr_ord = " . $ord_id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Failed to delete data for dropped/changed Automated Lender Form:\n"
					. "  Err: " . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
				// silent to user
			} elseif (mysqli_affected_rows($conn) > 0) {
				AddOtherNote("Answers to the special lender questions were deleted.");
			}
		}
			
		// Adjust for HUD data.
		if ($ord_lender_id != 114 && $ord_lender_id != 115) {
			$sql = "DELETE FROM lender_hud_data WHERE HUD_ord = " . $ord_id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Failed to delete old HUD data:\n  Err: " . mysqli_error($conn)
					. "\n  SQL: " . $sql . "\n");
				// silent to user
			} elseif (mysqli_affected_rows($conn) > 0) {
				AddDroppedNote("Special HUD data");
			}
			
		} else {
			// Order has HUD form. See if a HUD record already exists.
			if ($ord_lender_id == 115) {
				// 9991
				$HUD_Section3 = 'Y';
				if ($approval_type == 'S') $HUD_Section4 = 'Y';
				else $HUD_Section4 = 'N';
			} else {
				$HUD_Section3 = '';
				$HUD_Section4 = '';
			}
			
			$sql = "SELECT * FROM lender_hud_data WHERE HUD_ord = " . $ord_id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Failed when testing for existing HUD record:\n  Err: " 
					. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
				$err = "Failed when testing for existing HUD information. If this problem "
					. "persists, contact Tech Support with the order number, " . $ord_number . '.';
				$action = '';
			} else {
				$there = mysqli_num_rows($qry) > 0;
				mysqli_free_result($qry);
				if ($there) {
					$sql = 'UPDATE lender_hud_data SET '
						.	'HUD_Section3 = "' .	$HUD_Section3 . '", '
						.	'HUD_Section4 = "' . 	$HUD_Section4 . '", ' 
						.	'HUD_FHA_Case = "' . 	$HUD_FHA_Case . '", '
						. 	'HUD_Review = "' .		$HUD_Review . '", '
						.	'HUD_Approval = "' . 	$HUD_Approval . '", '
						.	'lender_FAHC = "' .  	$lender_FAHC . '", '
						.	'submitter_type = "' .	$submitter_type . '", '
						.	'submitter_name = "' .	$submitter_name . '", '
						.	'submitter_title = "' .	$submitter_title . '", '
						.	'submitter_company = "' . $submitter_company . '", '
						. 	'submitter_addr = "' .	$submitter_addr . '", '
						.	'submitter_city = "' .	$submitter_city . '", '
						.	'submitter_state = "' . $submitter_state . '", '
						.	'submitter_zip = "' .	$submitter_zip . '", '
						. 	'submitter_phone = "' . $submitter_phone . '", '
						.	'submitter_fax = "' .	$submitter_fax . '", '
						.	'submitter_email = "' . $submitter_email . '", '
						.	'submitter_tax_ID = "' .$submitter_tax_ID . '", '
						.	'submitter_FHA_ID = "' .$submitter_FHA_ID . '" '
						. 	'WHERE HUD_id = ' . $HUD_id;
				} else {
					// HUD form was added
					$sql = "INSERT INTO lender_hud_data "
						. "( HUD_ord, HUD_entered_by, HUD_Section3, HUD_Section4, HUD_FHA_Case,"
						. " HUD_Review, HUD_Approval, lender_FAHC, submitter_type, submitter_name, "
						. "submitter_title, submitter_company, submitter_addr, submitter_city, "
						. "submitter_state, submitter_zip, submitter_phone, submitter_fax, "
						. "submitter_email, submitter_tax_ID, submitter_FHA_ID ) "
						. 'VALUES (' . $ord_id . ', ' . $ord_entered_by . ', "' . $HUD_Section3 . '", "'
						. $HUD_Section4 . '", "' . $HUD_FHA_Case . '", "' . $HUD_Review . '", "'
						. $HUD_Approval . '", "' . $lender_FAHC . '", "' . $submitter_type . '", "'
						. $submitter_name . '", "' . $submitter_title .'", "' . $submitter_company . '", "' 
						. $submitter_addr . '", "' . $submitter_city . '", "' . $submitter_state . '", "' 
						. $submitter_zip . '", "' . $submitter_phone . '", "' . $submitter_fax . '", "' 
						. $submitter_email . '", "' . $submitter_tax_ID . '", "' . $submitter_FHA_ID . '")';
				}
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					if ($there) $t = "updating";
					else $t = "adding";
					trigger_error("Failed when " . $t . " HUD info:\n  Err: " 
						. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
					$err .= "Failed when " . $t . " the special HUD information. If this problem "
						. "persists, contact Tech Support with the order number, " . $ord_number . '.';
					$action = '';
				} elseif (mysqli_affected_rows($conn) > 0) {
					if ($there) AddChangedNote("Special HUD data");
					else AddAddedNote("Special HUD data");
				}
			} // end of good test for HUD record query	
		} // end of HUD update logic
	}	// end of custom lender form changed
	
	if ($ord_lender_id < 0) {
		if (strlen($old_lender_spcl_data) > 0) {
			AddDroppedNote("Lender contact information");
		}
	
	} elseif ($old_lender_spcl_data != $ord_lender_spcl_data) {
		if (strlen($ord_lender_spcl_data) == 0) {
			AddDroppedNote("Lender contact information");
		} elseif (strlen($old_lender_spcl_data) == 0) {
			AddAddedNote("Lender contact information");
		} else {
			AddChangedNote("Lender contact information");
		}
	}
	
	if ($old_home != $ord_home) {
		// Causes balances, payments, etc., to be reloaded when order is re-approved.
		$ord_defaults_loaded = "N";
		AddChangedNote("Home/Unit from ID " . $old_home . " to " . $ord_home);
		
		if (($ord_inspect == "Y" || $ord_inspect == "I") 
				&& $ord_inspect_id > -1 && insp_status > 1) {
			// The inspection must be redone, even if previously cancelled.
			// It can be manually cancelled if it isn't now needed.
			// Check to see if it was cancelled before being assigned and
			//	set status accordingly.
			
			$sql = "UPDATE inspections SET insp_status = ";
			if ($insp_assigned_to > -1) $sql .= "1";
			else $sql .= "0";
			$sql .= ", insp_home_id = " . $ord_home_id . ", "
				.	" insp_assigned_date = NOW(),"
				.	" insp_done_for = NULL, insp_done_by = -1,"
				.	" insp_done_date = NULL, insp_cancelled_by = NULL,"
				.	" insp_cancelled_date = NULL, insp_cancelled_reason = NULL,"
				.	" insp_violation_found = NULL, insp_report = 'N',"
				.	" insp_report_pages = 0, insp_notes = NULL "
				.	"WHERE insp_id = " . $ord_inspect_id; 
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Failed to update inspection record home changed in order "
					. $ord_number
					.	"\n  Err: " . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
				$err = "Unable to reset inspection for new home.<br>"
					. '<span style="color:red"<b>DO NOT PROCESS THIS ORDER!</b></span>'
					. '<br>Contact Tech Support with the order number, ' . $ord_number . ".";
				$action = '';
				
			} else {
				if ($insp_status == 9) {
					AddOtherNote("Uncancelled Inspection & reset its status.");
				} else {
					AddChangedNote("Inspection Status");
				}
				if (is_file($inspFile)) {
					unlink($inspFile);
					AddOtherNote("Deleted old inspection report.");
				}
				clearstatcache(true);
				
				$txt = SendInspEmail('assign', $ord_inspect_id, "Home was changed.");
				
				if (strlen($txt) > 0) { 	// Returns blank if OK
					$msg2 .= "We were unable to send the inspector an email "
						. "notification of the home change. Please advise them manually.//n";
				}
			}
		}  // end of inspection Y or I.
	} // end of home was changed.	
	
	// Payment Info.
	if ($ord_payment_method != $old_payment_method) {
		AddChangedNote("Payment Method from " . $old_payment_method . " to " . $ord_payment_method);
	}
	
	if ($ord_3rd_party_pmt != $old_3rd_party_pmt) {
		if ($ord_3rd_party_pmt == "Y") {
			AddChangedNote("To Third Party Payment");
		} else {
			AddDroppedNote("Third Party Payment");
			$ord_payor_name = '';
			$ord_payor_email = '';
			$ord_payor_company = '';
			$ord_payor_phone = '';
		}
	}
	
	if ($ord_payment_method == "Credit Card") 		$p = "Cardholder info";
	elseif ($ord_payment_method == "At Closing")	$p = "Billing contact";
	else											$p = "Payor info";
	
	if ($ord_3rd_party_pmt == 'N') {
		// don't provide details of what was changed
	
	} elseif (strlen($old_payor_email) == 0 && strlen($old_payor_name) == 0
	 && strlen($old_payor_company) == 0 && strlen($old_payor_phone) == 0) {
		// no previous payor info
		if (strlen($ord_payor_email) > 0 || strlen($ord_payor_name) > 0
		 || strlen($ord_payor_company) > 0 || strlen($ord_payor_phone) > 0) {
			AddAddedNote($p);
		}
		
	} elseif (strlen($ord_payor_email) == 0 && strlen($ord_payor_name) == 0
		 && strlen($ord_payor_company) == 0 && strlen($ord_payor_phone) == 0) {
		AddDroppedNote($p);
		
	} else {
		// something changed
		if ($ord_payment_method == "Credit Card") 		$p = "Cardholder";
		elseif ($ord_payment_method == "At Closing")	$p = "Billing";
		else											$p = "Payor";
	
		$t = $p . " Email";
		if (strlen($ord_payor_email) > 0 && strlen($old_payor_email) == 0) {
			AddAddedNote($t);
		} elseif (strlen($ord_payor_email) == 0 && strlen($old_payor_email) > 0) {
			AddDroppedNote($t . " (" . $old_payor_email . ")");
		} elseif ($ord_payor_email != $old_payor_email) { 
			AddChangedNote($t . " from " . $old_payor_email . " to " . $ord_payor_email);
		}
		
		$t = $p . " Name";
		if ($ord_payor_name > '' && !$old_payor_name > '') {
			AddAddedNote($t);
		} elseif (strlen($ord_payor_name) == 0 && strlen($old_payor_name) > 0) {
			AddDroppedNote($t);
		} elseif ($ord_payor_name != $old_payor_name) {
			AddChangedNote($t);
		}
		
		$t = $p . " Company";
		if ($ord_payor_company > '' && !$old_payor_company > '') {
			AddAddedNote($t);
		} elseif (strlen($ord_payor_company) == 0 && strlen($old_payor_company) > 0) {
			AddDroppedNote($t);
		} elseif ($ord_payor_company != $old_payor_company) {
			AddChangedNote($t);
		}
		
		$t = $p . " Phone";
		if ($ord_payor_phone > '' && !$ord_payor_phone > '') {
		 	AddAddedNote($t);
		} elseif (strlen($ord_payor_phone) == 0 && strlen($old_payor_phone) > 0) {
			AddDroppedNote($t);
		} elseif ($ord_payor_phone != $old_payor_phone) {
			AddChangedNote($t);
		}
	} // end of previous payor info

	if (GoodDate($ord_closing_date)) $dtenew = date('M-d', strtotime($ord_closing_date));
	else $dtenew = '';
	if (GoodDate($old_closing_date)) $dteold = date('M-d', strtotime($old_closing_date));
	else $dteold = '';
	if ($dtenew != $dteold) {
		if (!$dtenew > '' && $dteold > '') 		AddDroppedNote("Closing Date");
		elseif ($dtenew > '' && !$dteold > '')	AddAddedNote("Closing Date");
		else AddChangedNote("Closing Date from " . $dteold . " to " . $dtenew);
	}
	
	if ($ord_escrow_num != $old_escrow_num) {
		if ($ord_report_type == "Lender")				$t = "Loan Number";
		elseif ($ord_report_type == "Escrow/Demand")	$t = "Escrow Number";
		else 											$t = "Closing Number";
		
		if (!$old_escrow_num > '') {
			AddAddedNote($t);
		} elseif (!$ord_escrow_num > '') {
			AddDroppedNote($t);
		} else {
			AddChangedNote($t . " from " . $old_escrow_num . " to " . $ord_escrow_num);
		}	
	}
	
	// Rush - charges only (can't be changed if delivered)
	if ($ord_rush != $old_rush) {
		if ($ord_rush == "Y")	AddAddedNote("Rush Processing");
		else AddDroppedNote("Rush Processing");
	}
	
	// Delivery Info
	if ($ord_ship_method != $old_ship_method) {
		if ($ord_ship_method == "Email") {
			AddDroppedNote("Hardcopy Service & Shipping Info");
			// shipping fields are cleared by JavaScript when change is made.		
		} else {
			if ($old_ship_method == "Email") {
				AddAddedNote("Hardcopy Service & Shipping Info");
			} else {
				AddChangedNote("Shipping Method from " . $old_ship_method . " to " . $ord_ship_method);
			}
		}
	}
	if ($ord_ship_method != "Email" && $old_ship_method != "Email") {
		if ($ord_ship_method == "Office Pickup")  	$t = "Office Pickup Contact";
		else										$t = "Shipping Information";
		
		if ($ord_ship_name != $old_ship_name ||
			$ord_ship_company != $old_ship_company ||
			$ord_ship_phone != $old_ship_phone ||
			$ord_ship_extra != $old_ship_extra ||
			$ord_ship_addr != $old_ship_addr ||
			$ord_ship_city != $old_ship_city ||
			$ord_ship_state != $old_ship_state ||
			$ord_ship_zip != $old_ship_zip) {
			AddChangedNote($t);
			
		} elseif ($ord_ship_email != $old_ship_email) {
			if (strlen($old_ship_email) == 0) {
				if ($ord_ship_method == "Office Pickup") {
					AddAddedNote("Pickup Email");
				} else {
					AddAddedNote("ShipTo Email");
				}
			} elseif (strlen($ord_ship_email) == 0) {
				if ($ord_ship_method == "Office Pickup") {
					AddDroppedNote("Pickup Email (" . $old_ship_email . ")");
				} else {
					AddAddedNote("ShipTo Email (" . $old_ship_email . ")");
				}
			} else {
				if ($ord_ship_method == "Office Pickup") {
					AddChangedNote("Pickup Email from " . $old_ship_email 
						. " to " . $ord_ship_email);
				} else {
					AddChangedNote("ShipTo Email from " . $old_ship_email 
						. " to " . $ord_ship_email);
				}
			}
		}	
	}

	// additional emails
	if ($ord_addl_emails != $old_addl_emails) {
		
		$in = explode(";", $old_addl_emails);
		while(strpos($ord_addl_emails, " ") !== false) {
			$ord_addl_emails = str_replace(" ", "", $ord_addl_emails);
		}
		$out = explode(";", $ord_addl_emails);
		
		$t = '';
		foreach($in as $e) {
			if (!in_array($e, $out)) $t .= $e . ", ";
		}
		$t = trim($t, ", ");
		
		if (strlen($t) > 0) {
			if (strpos($t, ",") > 0) $t = "Cc: emails " . $t;
			else $t = "Cc: email " . $t;
			AddDroppedNote($t);
		}
		
		$t = '';
		foreach($out as $e) {
			if (!in_array($e, $in)) $t .= $e . ", ";
		}
		$t = trim($t, ", ");
		if (strlen($t) > 0) {
			$t = trim($t, ", ");
			if (strpos($t, ",") > 0) $t = "Cc: emails " . $t;
			else $t = "Cc: email " . $t;
			AddAddedNote($t);
		}
	} // end of addl emails change
	
	// number of pages
	$pages = $prod_pages + $adden_pages;
	if ($pages != $ord_report_pages) {
		$ord_report_pages = $pages;
//		AddChangedNote("Number of report pages");
	}

	// prepare closing date text for inserting into SQL.
	if (GoodDate($ord_closing_date)) {
		$my_closing_date = "'" . date("Y-m-d", strtotime($ord_closing_date)) . "'";
	} else {
		$my_closing_date = "NULL";
	}
	
	// adjust for change to payment at closing
	if ($ord_payment_method == "At Closing") {
		$mypmtrecvd = $ord_payment_received;
		if ($ord_fee_balance_due == 0) {
			$ord_payment_received = "Y";
		} else {
			$ord_payment_received = "E";
		}
		if ($mypmtrecvd != $ord_payment_received) {
			$t = "Payment received flag from " . $mypmtrecvd . " to " . $ord_payment_received;
			AddChangedNote($t);
		}
	}
		
	// Format ord_due_date - Use value from original data.
	// After new status is determined, it could change.
	if (GoodDate($old_due_date)) $new_due_date = "'" . $old_due_date . "'";
	else $new_due_date = 'NULL';
	
	// Correct lender_id
	// -2 is n/a, -1 = Standard Only, 0 = Manual, > 0 is Automated Lender Form
	if ($ord_report_type == "Lender") {
		if ($ord_lender_id < 0) $new_lender_id = -1;
		else $new_lender_id = $ord_lender_id;
	} else {
		$new_lender_id = -2;
	}
	 
} // end of examination for changes prior to update

if ($err == '' && $action == "update") {
	// build the order notes. further possible changes will be added as line
	//	items later, as found.
	$txt = '';
	if ($changedNotes > '') $txt .= $changedNotes . "\r\n";
	if ($addedNotes > '') 	$txt .= $addedNotes . "\r\n";
	if ($droppedNotes > '') $txt .= $droppedNotes . "\r\n";
	if ($otherNotes > '') 	$txt .= $otherNotes . "\r\n";
	
	if (strlen($txt) > 0) {
		$txt = date('m-d-Y', time()) . " - Changes to order options by " 
			. $_SESSION['sn_user_name'] . ":\r\n" . $txt;
		if (strlen($ord_notes) > 0) {
			$ord_notes = trim($ord_notes, "\r\n");
			$ord_notes = trim($ord_notes, "\n");
			$ord_notes = trim($ord_notes, "\r");
			$ord_notes .= "\r\n";
		}
		$ord_notes .= $txt;
		$addedNotes = '';
		$changedNotes = '';
		$droppedNotes = '';
		$otherNotes = '';
	} // end of text > ''
	$changes_txt = $txt;
	
	// update the order record.
	$sql = 'UPDATE `orders` SET '
	  . 'ord_home = "'				. $ord_home . '", '
	  . 'ord_home_acct = "'			. SavePrep($ord_home_acct) . '", '
	  . 'ord_home_owner = "'		. SavePrep($ord_home_owner) . '", '
	  . 'ord_home_house = "'		. SavePrep($ord_home_house) . '", '
	  . 'ord_home_street = "'		. SavePrep($ord_home_street) . '", '
	  . 'ord_home_unit = "'			. SavePrep($ord_home_unit) . '", '
	  . 'ord_home_city = "'			. SavePrep($ord_home_city) . '", '
	  . 'ord_home_state = "'		. $ord_home_state . '", '
	  . 'ord_home_zip = "'			. $ord_home_zip . '", '
	  . 'ord_home_county = "'		. SavePrep($ord_home_county) . '", '
	  . 'ord_home_blocked = "'		. $ord_home_blocked . '", '
	  .	'ord_prod_id = "'			. $ord_prod_id . '", '
	  . 'ord_report_type = "'		. $ord_report_type . '", '
	  . 'ord_report_form = "'		. $ord_report_form . '", '
	  . 'ord_adden_id = "'			. $ord_adden_id . '", '
	  . 'ord_lender_id = "'			. $new_lender_id . '", '
	  . 'ord_misc_id = "'			. $ord_misc_id . '", '

//	These will be done below:	  
//	  . 'ord_inspect = "' 			. $ord_inspect . '", '
//	  . 'ord_inspect_id = "'		. $ord_inspect_id . '", '

	  . 'ord_status = "'			. $ord_status . '", '
	  . 'ord_status_next = "'		. $ord_status_next . '", '
	  . 'ord_rush = "' 				. $ord_rush . '", '
	  . 'ord_print = "' 			. $ord_print . '", '
	  . 'ord_ship_method = "' 		. $ord_ship_method . '", '
	  . 'ord_3rd_party_ship = "'	. $ord_3rd_party_ship . '", '
	  . 'ord_ship_name = "' 		. SavePrep($ord_ship_name) . '", '
	  . 'ord_ship_company = "' 		. SavePrep($ord_ship_company) . '", '
	  . 'ord_ship_extra = "' 		. SavePrep($ord_ship_extra) . '", '
	  . 'ord_ship_addr = "' 		. SavePrep($ord_ship_addr) . '", '
	  . 'ord_ship_city = "' 		. SavePrep($ord_ship_city) . '", '
	  . 'ord_ship_state = "' 		. $ord_ship_state . '", '
	  . 'ord_ship_zip = "' 			. $ord_ship_zip . '", '
	  . 'ord_ship_phone = "' 		. $ord_ship_phone . '", '
	  . 'ord_ship_email = "' 		. $ord_ship_email . '", '
	  
	  . 'ord_rqstr_name = "'		. SavePrep($ord_rqstr_name) . '", '
	  . 'ord_rqstr_company = "'		. SavePrep($ord_rqstr_company) . '", '
	  . 'ord_rqstr_phone = "'		. $ord_rqstr_phone . '", '
	  . 'ord_rqstr_email = "'		. $ord_rqstr_email . '", '

	  . 'ord_addl_emails = "' 		. $ord_addl_emails . '", '
	  . 'ord_payment_method = "'	. $ord_payment_method . '", '
	  . 'ord_payment_received = "'	. $ord_payment_received . '", '
	  . 'ord_3rd_party_pmt = "'		. $ord_3rd_party_pmt . '", '
	  . 'ord_payor_name = "'		. SavePrep($ord_payor_name) . '", '
	  . 'ord_payor_company = "'		. SavePrep($ord_payor_company) . '", '
	  . 'ord_payor_phone = "'		. $ord_payor_phone . '", '
	  . 'ord_payor_email = "'		. $ord_payor_email . '", '
	  . 'ord_buyer_name = "'		. SavePrep($ord_buyer_name) . '", '
	  . 'ord_buyer_addr = "", '		// no longer used. blank any data there.
	  . 'ord_buyer_csz = "", ' 		// no longer used. blank any data there.
	  . 'ord_buyer_phone = "' 		. $ord_buyer_phone . '", '
	  . 'ord_buyer_email = "' 		. $ord_buyer_email . '", '
	  . 'ord_transfer = "'			. $ord_transfer . '", '
	  . 'ord_escrow_num = "' 		. SavePrep($ord_escrow_num) . '", '
	  . "ord_closing_date = "		. $my_closing_date . ", "  // quotes added above
	  . 'ord_seller_name = "'		. SavePrep($ord_seller_name) . '", '
	  . 'ord_lender_spcl_data = "'	. SavePrep($ord_lender_spcl_data) . '", '
	  . 'ord_due_date = ' 			. $new_due_date	. ', ' // already formatted with '' if needed.
	  . 'ord_defaults_loaded = "'	. $ord_defaults_loaded . '", '
	  . 'ord_notes = "'				. SavePrep($ord_notes, false) . '"'
	  . ' WHERE ord_id = ' 			. $ord_id;
 
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed when saving changes:\n  Err: " . mysqli_error($conn)
			. "\n  SQL: " . $sql . "\n");
		$err = "We were unable to save your changes. If this error persists, contact Tech "
			. "Support with the order number, " . $ord_number . ".";
		$action = '';
	} else {
		$changed = "N";
		if (strlen($changes_txt) > 0) $msg2 .= "Your changes were saved.\\n";
	}
	
	// Do this AFTER updating order.
	// NOTE! ord_inspect MAY be "I", or need to be "I".  
	// Inspection fields were NOT updated above.
	
	if ($err == '' && $ord_inspect != $old_inspect) {
		// There has been a change to the inspection checkbox.
		// If inspection was originally there and is not now, remove it.
		//	Note that, if already completed, javascript prevents it from being unchecked.
		//	InspectionDrop() loads $err with any error.
		//	InspectionAdd() puts any error into $_SESSION['sn_error'];
		// 	Both functions update orders record, including status.
		
		$note = '';
		if ($ord_inspect == "N") {
			if (InspectionDrop($ord_id, $inspFile, 'Removed from order.', 'adiChangeOptions')) {
				$ord_inspect 		= 'N';
				$ord_inspect_id 	= -1;
				$insp_id			= -1;
				$insp_status		= -1;
				$insp_assigned_to	= -1;
				$insp_done_date 	= "";
				$insp_cancelled_date= "";
				$insp_pages			= 0;
				$note = " - Inspection was dropped from order.";
			} else {
				$action = '';
			}
			
		} else {	
			// Inspection was added by user.  Insert new record and update order data.
			
			if (InspectionAdd($ord_id, "adiChangeOptions")) {
				$ord_inspect = 'Y';
				$ord_inspect_id = $_SESSION['sn_insp'];
				$note = " - Added inspection to order.";
				if (isset($_SESSION['sn_new_inspector']) && $_SESSION['sn_new_inspector'] == 'Y') {
					if ($ord_cam != 492) SendInspEmail("assign", $ord_inspect_id);
				}

			} else {
				$err = $err . '<br>' . $_SESSION['sn_error'];
				$_SESSION['sn_error'] = '';
				$action = '';
			}
			unset($_SESSION['sn_insp']);
			unset($_SESSION['sn_inspector']);
			unset($_SESSION['sn_new_inspector']);
			
		} // end of else inspection was added to order.
		
		// update the notes
		$sql = 'UPDATE orders SET ord_notes = CONCAT(ord_notes, "<br>' . $note . '") '
			.	'WHERE ord_id = ' . $ord_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed when updating order notes to reflect added or dropped inspection:\r\n"
				. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
			// Not fatal, but notify user.
			if (stripos($note, "added") !== false) $note = "added inspection";
			else $note = "dropped inspection";
			$msg2 .= "Order notes do not reflect " . $note . ". Add manually.\\n";
		}
	} // end of ord_inspect changed.
	
	// Recompute the charges.
	if ($err == '') {
		// function OrderCharges updates the orders record. It does NOT call StatusSet()
		//	so holds are not considered.
		if (!OrderCharges($ord_id, "N")) {  
			$err = '<span style="color:red"><b>COULD NOT UPDATE ORDER CHARGES!<br><br>'
				 . 'Do NOT do further processing this order!</b></span><br><br>'
				 . 'Contact Tech Support immediately with the order number, ' . $ord_number;
			trigger_error("Function OrderCharges() failed for order " . $ord_number 
				. ":\n  Error was: ". $_SESSION['sn_error'] . "\n");
			$_SESSION['sn_error'] = '';
			$action = '';
		}
	} // end of no errors
} // end of primary database updates

if ($err == '' && $action == 'update') {
	// Get the new order status.
	// this updates the orders record, so read that data back.
	
	global $missing_emails, $new_status, $new_status_next;
	$new_status = '';
	$new_status_next = '';
	$missing_emails = '';
	
	if (!StatusSet($ord_id, "Change Options", true)) {
		$err = '<span style="color:red"><b>COULD NOT DETERMINE CORRECT ORDER STATUS!<br>'
			. 'Due date and charges may not be correct.<br>'	
			. 'Do NOT process this order!</b></span><br>';
		$action = '';
			
	} else {
		// read back changed data
		$sql = 'SELECT * FROM orders WHERE ord_id = ' . $ord_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Readback after StatusSet() failed:\r\n  Err: " . mysqli_error($conn)
				. "\r\n  SQL: " . $sql . "\r\n");
			$err = '<span style="color:red"><b>Re-read of data after setting status failed.<br>'
				. 'The due date and charges may not be correct.<br>'
				. 'Do NOT continue processing this order! Advise Tech Support of the order'
				. 'number so that they can check the order.</b></span><br>';
			$action = '';
		} else {
			$row = mysqli_fetch_assoc($qry);
			ReadPrep($row);
			extract($row);
			mysqli_free_result($qry);
		} // end of good readback
	} // end of good status set
} // end of action = update

// new status has been set. see if hold has changed.
$txt = '';
if ($err == '' && $action == 'update') {
	if ($ord_status == 'On Hold') {
		if ($old_status == "On Hold") $txt = "<br> - Order is still on hold.";
		else $txt = "<br> - Order is now on hold";
	
	} elseif ($old_status == "On Hold") {
		$txt = "<br> - Hold was removed.";
	}
} // end of status change check.
	
// calculate the new due date.
if ($err == '' && $action == 'update' && $ord_status != 'Delivered' && $ord_status != 'Refund Due') {
	global $ord_id, $ord_entered_time, $ord_payment_time, $ord_payment_received, 
			$ord_status, $ord_rush, $ord_prod_id, $new_due_date;
	$new_due_date = '';
	if (CalcDueDate("ChangeOptions", $ord_id)) {
		if (GoodDate($new_due_date)) {
			$ord_due_date = $new_due_date;
			$new_due_date = "'" . $new_due_date . "'";
		} else {
			$new_due_date == 'NULL';
			$ord_due_date = '';
		}
		if ($ord_due_date != $old_due_date) {
			$sql = "UPDATE orders SET ord_due_date = " . $new_due_date
				. " WHERE ord_id = " . $ord_id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				// silent to user
				trigger_error("Failed to update ord_due_date for order " . $ord_number . ":\r\n"
					. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
			} else {
				if ($new_due_date != 'NULL') {
					$txt .= '<br>New due date is ' . date('M jS, Y', strtotime($ord_due_date)) . '.';
				}
			} // end of good update query
		} // end of old - new dates not the same
	} // end of CalcDueDate() was successful
} // end of recalculate due date

if ($err == '' && strlen($txt) > 0) {
	$ord_notes = $ord_notes . $txt;
	
	// Update the record
	$sql = 'UPDATE orders SET'
		.   ' ord_notes = "' . $ord_notes . '" '
		.   'WHERE ord_id = ' . $ord_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		// silent to user
		trigger_error("Failed to update notes for order " 
			. $ord_number . ":\n  Err: " . $mysqli_error($conn)
			. "\n  SQL: " . $sql . "\n");
	}
} // end of there are notes to add

$txt = '';
if ($err == '' && $action == 'update' && $ord_fee_total != $old_fee_total) {
	// Charges changed. Different email will be sent.
	
	if ($ord_discounted == 'Y') {
		// Pricing was manually adjusted in the past so new pricing may not be correct.
		// Do NOT send email.
		$msg2 .= "\\nCHARGES FOR THIS ORDER WERE PREVIOUSLY DISCOUNTED.\\n"
			. "The new charges do not reflect that adjustment and it may need "
			. "to be made again.\\nThe 'Charges Change' email was NOT sent.\\n";
	} else { 
		// build the text for the charge changes email.
		// if email is not automatically sent, save in SESSION.	
		$txt = '';
		if ($ord_report_type != $old_report_type) {
			$txt .= "Changed Report Type<br>";
		}
		if ($ord_fee_report != $old_fee_report) {
			$txt .= "Report Fee was adjusted from $" . number_format($old_fee_report, 2)
				. " to $" . number_format($ord_fee_report, 2) . "<br>";
		}
		
		if ($ord_fee_lender != $old_fee_lender) {
			if ($ord_lender_id != $old_lender_id) {
				if ($old_lender_id < 0) {
					if ($ord_lender_id == 0) {
						$txt .= 'Added Manual Lender Form<br>';
					} else {
						$txt .= 'Added Automated Lender Form<br>';
					}
				} elseif ($old_lender_id > -1 && $ord_lender_id < 0) {
					if ($old_lender_id == 0) {
						$txt .= 'Removed Manual Lender Form<br>';
					} else {
						$txt .= 'Removed Automated Lender Form<br>';
					}
				} else {
					if ($old_lender_id == 0) {
						$txt .= 'Changed from Manual Lender Form to Automated Lender Form<br>';
					} else {
						$txt .= 'Changed Manual Lender Form<br>';
					}
				}
			} else {
				// same lender ID
				$txt .= "Custom Lender Report Fee changed from $"
					. number_format($old_fee_lender, 2) . ' to $'
					. number_format($ord_fee_lender, 2) . "<br>";
			}
		} // end of lender change
		
		if ($ord_inspect == 'N' && $old_inspect != 'N') {
			$txt .= 'Removed On-Site Covenant Inspection<br>';
		} elseif ($ord_inspect != 'N' && $old_inspect == 'N') {
			$txt .= 'Added On-Site Covenant Inspection<br>';
		} elseif ($ord_fee_inspection != $old_fee_inspection) {
			$txt .= 'On-Site Covenant Inspection Fee changed from $'
				. number_format($old_fee_inspection, 2) . " to $"
				. number_format($ord_fee_inspection, 2) . '<br>';
		} // end of inspection change
		
		if ($ord_rush == 'N' && $old_rush != 'N') {
			$txt .= 'Removed Rush Processing<br>';
		} elseif ($ord_rush != 'N' && $old_rush == 'N') {
			$txt .= 'Added Rush Processing<br>';
		}
		if ($old_rush == 'Y' && $ord_rush == 'Y' && $ord_fee_rush != $old_fee_rush) {
			$txt .= 'Rush Processing Fee changed from $' . number_format($old_rush, 2)
				. " to $" . number_format($ord_rush, 2) . '<br>';
		}
		
		if ($old_print != $ord_print) {
			if ($ord_print == 'N' && $old_print != 'N') {
				$txt .= 'Removed Hardcopy Service';
				if ($old_fee_shipping > 0) {
					$txt .= " and Shipping & Handling fee";
				}
				$txt .= '<br>';
			} elseif ($ord_print == 'Y' && $old_print != 'Y') {
				$txt .= 'Added Hardcopy Service';
				if ($ord_fee_shipping > 0) {
					$txt .= " and Shipping & Handling fee";
				}
				$txt .= '<br>';
			}
		} elseif ($ord_print == 'Y') {
			// Hardcopy still applies
			if ($old_fee_printing != $ord_fee_printing) {
				$txt .= "Printing Fee changed from $" . number_format($old_fee_printing, 2)
					. " to $" . number_format($ord_fee_printing, 2) . '<br>';
			}
			if ($old_ship_method != $ord_ship_method) { 
				$txt .= "Changed Shipping Method from " . $old_ship_method . " to " 
					.	$ord_ship_method . '<br>';
			}
			$old_sh = $old_fee_handling + $old_fee_shipping;
			$ord_sh = $ord_fee_handling + $ord_fee_shipping;
			if ($old_sh != $ord_sh) {
				$txt .= "Shipping & Handling Fee changed from $"
					. number_format($old_sh, 2) . " to $" . number_format($ord_sh, 2) . "<br>";
			}
		} // end of hardcopy tests
		
		$old_taxes = ($old_fee_tax_state + $old_fee_tax_county
					+ $old_fee_tax_local + $old_fee_tax_fed);
		$new_taxes = ($ord_fee_tax_state + $ord_fee_tax_county
					+ $ord_fee_tax_local + $ord_fee_tax_fed);
		if ($old_taxes != $new_taxes) $txt .= "Sales Tax was adjusted from $"
			. number_format($old_taxes,2) . ' to $' . number_format($new_taxes, 2) . "<br>";
		
		if ($ord_fee_payment != $old_fee_payment) {
			if ($ord_payment_method != $old_payment_method) {
				$txt .= 'Changed Payment Method from ' . $old_payment_method . ' to '
					. $ord_payment_method . '<br>';
				$txt .= 'This resulted in a change in the payment fee from $'
					. number_format($old_fee_payment, 2) . ' to $' . number_format($ord_fee_payment, 2) 
					. '<br>';
			} else {
				if ($ord_payment_method == "Credit Card") {
					$txt .= 'Convenience Fee adjusted from $' . number_format($old_fee_payment, 2)
						. ' to $' . number_format($ord_fee_payment, 2) . '<br>';
				} else {
					$txt .= 'Payment Method Fee changed from $' . number_format($old_fee_payment, 2)
						. ' to $' . number_format($ord_fee_payment, 2) . '<br>';
				}
			}
		}
		
		if (strlen($txt) > 0) {
			$txt = 'These changes were made by ' . $_SESSION['sn_user_short_name']
				. ' of ' . $_SESSION['sn_user_company'] . ' on ' 
				. date('M j, Y', time()) . ' and include the following:'
				. '<p style="margin-top:3px; margin-left:40px; margin-bottom:15px">'
				. $txt . '</p>';
		}	
		$charges_txt = $txt;
	} // end of order not discounted
} // end of update + change in charges.
	
if ($err == '' && $action == 'update') {
	if (strlen($changes_txt) > 0 || strlen($charges_txt) > 0) {
		// Add the History record.
		$txt = "Changes to order options";
		if ($old_fee_total != $ord_fee_total) $txt .= " & charges";
		$txt .= ".";
		$HistID = HistoryAdd($ord_id, "Manual Changes", $txt);
		if ($HistID == -1) {
			$msg2 .= "We could not add the history record. ";
			if ($old_fee_total != $ord_fee_total) {
				$msg2 .= "The changes email was not sent. Please advise the customer of the new "
				. "charges for their order.\\n";
			}
			$msg2 .= "Please let Tech Support know of the problem.\\n";
			$txt = "Failed to add history record for changes to order "
				. $ord_number . ":\r\n";
			if (strlen($charges_txt) > 0) $txt .= "  The charges changes were:\n" . $charges_txt;
			else $txt .= "  The changes were:\r\n" . $changes_txt;
			trigger_error($txt . "\r\n");
			
		} elseif (strlen($charges_txt) > 0 && $ord_fee_total != $old_fee_total) {
			//  Only send email if charges changed.	
				
// SendEmail($type='', $id=0, $reason='', $addrs='', $voided='N', $calledby='(unknown)')

			$result = SendEmail('Cgs', $HistID, $charges_txt, '', 'N', 'adiChangeOptions');
			if ($result == "Success!") {
				$msg2 .= "An email was sent to the cardholder advising them of the change in charges.";
			} else {
				trigger_error("Email advising of change in charges for order " . $ord_number
					. " was unsuccessful:\r\n  Err: " . $result . "\r\n"
					. "  The changes were:\r\n" . $charges_txt);
				$msg2 .= "The email advising the customer of the change in "
					. "charges did NOT go out.\\n" 
					. "  Please advise them of the new charges manually.\\n";
			}
		} // end of send charges email.
	} // end of there were changes.
} // end of action = update and change in total charges

if ($err == '' && $action == 'update') {
	// Is Hold or Released email needed?
	
	$still_on_hold_msg = '';
	$put_on_hold_msg = '';
	$provided_emails = array();
	$provided_txt = '';
	
	//	Requestor (Info can only be changed if requestor is not a registered user.)
	if (strlen($ord_rqstr_email) == 0) {
		if (strlen($old_rqstr_email) == 0) {
			$still_on_hold_msg .= " - The Requestor's email address is provided.\\n";
		} else {
			$put_on_hold_msg .= " - The email address for the Requesgtor is now missing.\\n";
		}
	} elseif (strlen($old_rqstr_email) == 0) {
		$provided_emails[] = 'Requestor';
	}
	
	// Buyer
	if ($ord_transfer == 'Y') {
		if ($prod_buyer_info == 'E' || $prod_buyer_info == 'P') {
			// buyer email is required
			if ($ord_report_type == "Lender") 		$txt = "Borrower";
			elseif ($prod_buyer_agent_allow == 'Y') $txt = "Buyer/Agent";
			else 									$txt = "Buyer";
			if (strlen($ord_buyer_email) == 0) {
				if (strlen($old_buyer_email) == 0) {
					$still_on_hold_msg .= " - An email address for the " . $txt . " is provided.\\n"
										. "   (Enter from Order Info.)\\n";
				}
			} elseif (strlen($old_buyer_email) == 0) {
				$provided_emails[] = $txt; 
			}
		} // end of buyer email is required
	} // end of not refi.
	
	// Payor
	if ($ord_3rd_party_pmt == 'Y') {
		if ($ord_payment_method == "Credit Card") 		$p = "Cardholder";
		elseif ($ord_payment_method == "At Closing")	$p = "Billing Contact";
		else $p = "Payor";
		
	 	if (strlen($ord_payor_email) == 0) {
			if (strlen($old_payor_email) == 0) {
				$still_on_hold_msg .= " - The " . $p . "'s email address is provided.\\n";
			} else {
				$put_on_hold_msg .= " - The " . $p . "'s email address is now missing.\\n";
			}
		} elseif (strlen($old_payor_email) == 0) {
			$provided_emails[] = $p;
		}	
	}
	
	// Lender
	if ($ord_report_type == "Lender" && $ord_lender_id > -1) {
		if (strlen($spcl_lender_email) == 0) {
			if (strlen($old_lender_email) == 0) {
				$still_on_hold_msg .= " - An email address for the Lender is provided.\\n";
			} else {
				$put_on_hold_msg .= " - The email address for the Lender is now missing.\\n";
			}
		} elseif (strlen($old_lender_email) == 0) {
			$provided_emails[] = "Lender";
		}
	}
		
	// ShipTo
	if ($ord_print == "Y") {
		if ($ord_ship_method == "Office Pickup") {
			$t = "Hold For";
		} else {
			$t = "Ship To";
		}
		if (strlen($ord_ship_email) == 0) {
			if (strlen($old_ship_email) == 0) {
				$still_on_hold_msg .= " - A " . $t . " email address is provided.\\n";
			} else {
				$put_on_hold_msg .= " - The " . $t . " email address is now missing.\\n";
			}
		} elseif (strlen($old_ship_email) == 0) {
			$provided_emails[] = trim($t);
		}
	}

	$c = count($provided_emails);
	
	if ($c == 0) {
		$provided_txt = '';
	} else {
		if ($c == 1) {
			$provided_txt = $provided_emails[0] . " email";
		} elseif ($c == 2) {
			$provided_txt = $provided_emails[0] . " and " . $provided_emails[1] . " emails";
		} else {
			for ($x=0; $x<$c; $x++) {
				if ($x == $c - 1) $provided_txt .= ", and " . $provided_emails[$x];
				else $provided_txt .= $provided_emails[$x] . ", ";
			}
			$provided_txt .= "emails";
		}
	} // end of there are provided emails

	if (strlen($still_on_hold_msg) > 0) {
		if ($old_status == "On Hold" && $ord_status == "On Hold") {
			// prevent display of put_on_hold msg
			$put_on_hold_msg = '';
			if (strlen($provided_txt) > 0) {
				$txt = "While you provided the " . $provided_txt . ", the ";
			} else {
				$txt = "The ";
			}
			$still_on_hold_msg = "Hold on this order cannot be released until:\\n" 
				. $still_on_hold_msg;
			$action = 'success';
		} // end of both were on hold
	
	} elseif (strlen($put_on_hold_msg) > 0) {
		if ($old_status != "On Hold" && $ord_status == "On Hold") {
			// prevent display of still_on_hold msg
			$still_on_hold_msg = '';
			if (strlen($provided_txt) > 0) {
				$txt = "While you provided the " . $provided_txt . ", this ";
			} else {
				$txt = "This ";
			}
			$put_on_hold_msg = $txt . "order is now On Hold because:\\n"
				. $put_on_hold_msg . "\\n\\n"
				. "If you click OK, we will send out the 'Order On Hold' email.\\n"
				. "Click Cancel to not send the email.\\n";
			$action = 'ask_email';
		} // end of old not and new is
		
	} else {
		// Neither hold message has text so no emails remain missing.	
		if ($c > 0) {
			$provided_txt = "The missing " . $provided_txt;
			if ($c > 1) {
				$provided_txt .= " were provided.";
				$reason = "Missing emails provided.";
			} else {
				$provided_txt .= " was provided.";
				$reason = "Missing email provided.";
			}
			$msg2 .= $provided_txt . "\\n";
			$reason = $provided_txt;
		} else {
			$reason = "Needed information provided.";
		}
		
		if ($ord_status != "On Hold" && $old_status == "On Hold") {
			// Any missing emails have been added.
			// Add the Hold Released history record
			$HistID = HistoryAdd($ord_id, "Hold Released", $reason);
			if ($HistID == -1) {
				// not critical for user
				trigger_error("Failed to add Hold Released record to history for order " . $ord_number);
				$err .= "We could not add the 'Hold Released' history record.<br>"
					. "Due to this, the order may not process correctly.  Please contact "
					. "Tech Support immediately with the order number, " . $ord_number
					. ", so that the order can be reviewed.<br>"
					. "The Hold Released email was NOT sent.";
				$action = '';
			} else {
				// send the Rel email
				// Rel email routine adds Hold Released history record if one is not found. 
				
				// Return is either 'Success!' or reason for not delivering.
				
// SendEmail($type='', $id=0, $reason='', $addrs='', $voided='N', $calledby='(unknown)')
				$e = SendEmail('Rel', $ord_id, $provided_txt, '', 'N', 'adiChangeOptions');
				if ($e == "Success!") {
					$msg2 .= "The 'Hold' on the order was removed and the 'Hold Released' email was sent.\\n";
					$action = 'success';
				} else {
					$msg2 .= $e . "\\n";
					$action = '';
				} // end of unsuccessful send
			} // end of good history add
		} else {
			$action = 'success';
		} // end of no longer on hold
	} // end of both hold messages blank
	if ($action == '') $noapprove = '';
} // end of action = update

// if update was successful, action should now be 'success' or 'ask_email'.	
// if a fatal error occurred, action will be 'abort' or blank.

if ($abort > '') {
	$action = "cancel";
	$lnk = PagePop();
	$err = '';
}

if ($action == "sendHoldEmail") {
	if ($ord_status != "On Hold") {
		$err = '<span class="warning">THE ORDER SHOULD NOW BE ON HOLD BUT IS NOT.</span>'
		. '<br><br>Contact Tech Support with the order number, ' . $ord_number . '.'; 
		$action = "";
	} else {
		$b = $prod_buyer_info;
		if (($b == 'E' || $b == 'P') && strlen($ord_buyer_email) == 0) {
			if ($ord_report_type == "Lender") $a[] = array("Borrower", $ord_buyer_name);
			else $a[] = array("Buyer", $ord_buyer_name);
		}
		$p = $ord_payment_method;
		if ($ord_3rd_party_pmt == 'Y' && strlen($ord_payor_email) == 0) {
			if ($p == "Credit Card") 	$a[] = array("Cardholder", $ord_payor_name);
			elseif ($p == "At Closing")	$a[] = array("Billing", $ord_payor_name);
			else						$a[] = array("Payor", $ord_payor_name);	
		}
		if ($ord_ship_method != "Email" && strlen($ord_ship_email) == 0) {
			$a[] = array("Ship To", $ord_ship_name);
		}
		
		$txt = '';
		if (count($a) == 1) {
			$txt = $a[0][0];
			if ($a[0][1] > '') $txt .= " (" . $a[0][1] . ")";
			
		} elseif (count($a) == 2) {
			$txt = $a[0][0];
			if ($a[0][1] > '') $txt .= " (" . $a[0][1] . ") and ";
			$txt = $a[1][0];
			if ($a[1][1] > '') $txt .= " (" . $a[1][1] . ")";
			
		} else {
			foreach ($a as $i => $v) {
				$txt .= $v[0];
				if ($v[1] > '') $txt .= " (" . $v[1] . ")";
			    if ($i < count($a) - 2)  $txt .= ", ";
				if ($i == count($a) - 2) $txt .= ", and ";
			}
		} // end of foreach
		
		if (count($a) > 1) {
			$txt = "Missing emails for " . $txt;
			$rea = "Missing emails.";
		} else {
			$txt = "Missing email for " . $txt;
			$rea = "Missing email.";
		}
		
		// function HistoryAdd($ord=0, $actn='', $note='', $usr='', $dte='', $amt=0, $email=-1)
		$HistID = HistoryAdd($ord_id, "Manual Hold", $rea);
		if ($HistID == -1) {
			$email_msg = "Could not add the history record, which is needed to send the 'Hold' email.\\n"
			 	. "The Hold email was NOT sent.\\n";
			
		} else {	
			$email_msg .= "The order is now on Hold.\\n";
// function SendEmail($type='', $id=0, $reason='', $addrs='', $voided='N', $calledby='(unknown)')
			$ret = SendEmail('Hold', $HistID, $txt, '', 'N', 'adiChangeOptions');
			if ($ret == 'Success!') {
				$email_msg = "The Hold email was sent successfully.\\n";
				$action = 'success';
			} else {
				$email_msg = "The Hold email failed. The reason given was:\\n  " 
					. str_replace('"', "'", $ret);
				$action = '';
			}
		}
	} // end of order is on hold.
} // end of action is send hold email

if ($action == 'success') $lnk = PagePop();

$camname = HTMLPrep($cam_name);
$assnname = HTMLPrep($ca_name);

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

<title>Order Options - <?php echo $ord_number;?></title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var abort = "<?php echo $abort;?>";
var msg2 = "<?php echo $msg2;?>";
var still_on_hold = "<?php echo $still_on_hold_msg;?>";
var put_on_hold = "<?php echo $put_on_hold_msg;?>";
var email_msg = "<?php echo $email_msg;?>";
var msg = "<?php echo $msg;?>";
var noapprove = "<?php echo $noapprove;?>";
var status = "<?php echo $ord_status;?>";

if (abort > '') {
	alert(abort);
	actn = "goto";
	
} else {
	if (msg > '') {
		alert(msg);
	} else {
		if (actn == "success") {
			if (msg2 > '') alert(msg2);
			if (still_on_hold > '') alert(still_on_hold);
			if (noapprove > '' && !(status == "Delivered")) {
				var txt = "NOTE! Critical information is missing:\n" + noapprove
					+ "You will not be able to approve this order until these items have been fixed.";
				alert(txt);
			} 
		}
		if (email_msg > '') {
			alert(email_msg);
		}
		actn = "goto";
	}
}

if (actn == "goto" && lnk > "") {
	window.location.replace(lnk);
}

function AskCancel(main)  
{
	if (main == undefined) main = '';
	
	if (document.getElementById("changed").value == "Y") {
		var txt = "You have made changes that have not been saved.\n\n"
			+	"Click 'OK' to go back without saving them or 'Cancel' for another chance to save.";
		if (!(confirm(txt))) return;
	}
	if (main > '') SubmitIt('main');
	else SubmitIt('cancel');
}
	
function BuyerRefi(type)
{
	var rpt = "<?php echo $ord_report_type;?>";
	var tit = "Current Owner(s)";
	var byr = "<?php echo $prod_buyer_info;?>";
	
	if (type == "N") {
		document.getElementById('ord_buyer_name').value = ''; 
		document.getElementById('ord_buyer_phone').value = '';
		document.getElementById('ord_buyer_email').value = '';
		document.getElementById('buyerTbl').style.display = "none";
		if (rpt == "Lender" || rpt == "Escrow") tit = "Refinance By";
		
	} else {
		document.getElementById('buyerTbl').style.display = "";
		if (rpt == "Lender") byrtype = "Borrower";
		else brytype = "Buyer";
		
		if (byr == 'N' || byr == 'Y') {
			// no message needed
		} else if (byr == 'Y') {
			alert("If available, enter the " + brytype + " info using the link on the Order Info page.");
		} else {
			alert("Be sure enter the " + brytype + " info using the link on the Order Info page.");
		} 
		
		if (rpt == "Lender" || rpt == "Escrow") tit = "Seller(s)";
	}
	document.getElementById('sellerTitle').innerHTML = tit;
	Changed();
}

function Changed3rd(init)
{
	if (init == undefined) init = false;
	// called when box is checked/unchecked by user and by ChangedPaymentMethod().
	// box cannot be changed unless received is 'N'.
	
	var cked = document.getElementById('ord_3rd_party_pmt').checked;
	var rcvd = "<?php echo $ord_payment_received;?>";
	var meth = document.getElementById('ord_payment_method').value;
	
	// shouldn't happen because checkbox is supposed to be hidden for At Closing
	if (meth == "At Closing" && !(cked)) {
		alert("Payment at closing requires 3rd party payment info.");
		document.getElementById('ord_3rd_party_pmt').checked = true;
		return;
	}
			
	// shouldn't be needed, but just in case.
	if (rcvd == 'Y' || rcvd == 'E' || rcvd == 'H') {
//		document.getElementById('ord_3rd_party_pmt').checked = true;
		alert("If payment arrangements have already been made, this setting "
			+ "cannot be changed.");
		return;
	}
			
	if (cked) {
		document.getElementById('3rdCkBoxMsg').innerHTML = 
			"Uncheck this box to remove 3rd party payment.";
		document.getElementById('3rdMsgRow').style.display = 'none';
		document.getElementById('payorInfo').style.display = '';
		document.getElementById('payorMsgRow').style.display = '';
		if (meth == "Credit Card") var tx = "Cardholder:";
		else var tx = "Due From:";
		document.getElementById('payorMsgCol').innerHTML = tx; 
		document.getElementById('ord_payor_email').disabled = false;
		document.getElementById('ord_payor_name').disabled = false;
		document.getElementById('ord_payor_company').disabled = false;
		document.getElementById('ord_payor_phone').disabled = false;
//		document.getElementById('payorCompanyRow').style.display = "none";

	} else if (rcvd == "N") {	// box was unchecked
		// set payor fields to blank and hide them.
		document.getElementById('3rdCkBoxMsg').innerHTML = 
			"Check this box if a 3rd party is paying for this order.";
		document.getElementById('ord_payor_email').value = "";
		document.getElementById('ord_payor_name').value = "";
		document.getElementById('ord_payor_company').value = "";
		document.getElementById('ord_payor_phone').value = "";
		document.getElementById('payorInfo').style.display = "none";
	}
	Changed();
}


function ChangeHome()
{
	document.getElementById("homeAddrCol").style.display = "none";
	document.getElementById("homeListCol").style.display = "";
}

function ChangeReport()
{
	document.getElementById("reportNameCol").style.display = "none";
	document.getElementById("reportListCol").style.display = "";
}

function Changed(override)
{
	var delivered = <?php if ($ord_status == "Delivered") echo 'true'; else echo 'false';?>;
	var paid = <?php if ($ord_payment_received == "Y") echo 'true'; else echo 'false';?>;
//	if (delivered && paid) return;

	if (override == undefined) override = '';
	
	if (!(initializing) || override > '') {
		document.getElementById("changed").value = "Y";
		document.getElementById("btnUpdate").style.display = "";
		document.getElementById("cmdCancel").value = "Cancel";
	}
	
	HighlightBlankControls(document.adiChangeOptions);
	RestoreNotRequired();
}

function ChangedClosingDate()
{
	var ctl = document.getElementById('ord_closing_date');
	ctl.style.backgroundColor = "";
	
	var val = ctl.value;
	if (!(val > '')) {
		Changed();
		return;
	}
	if (val == "(Unknown)") {
		Changed();
		return;
	}
	
	var mydate = VerifyDate(val, 'Mmm dd, yyyy', false);
	if (mydate == "Invalid") {
		ctl.value = '';
		alert("Please enter a valid date in 'mm/dd/yyyy' format.");
		Changed();
		return;
	}
	
	if (isNaN(new Date(mydate))) {
		ctl.value = "";
		alert(mydate);
	} else {
		ctl.value = mydate;
	}
	Changed();
	return;
}

function ChangedEmail(fld)
{
	// NOTE: Buyer email can no longer be changed on this page.
			
	var ut = "<?php echo $ut;?>";
	var ur = "<?php echo $ur;?>";
	var ctl = document.getElementById(fld);
	var tst = ctl.value;
	var pmt = "<?php echo $ord_payment_method;?>";
	var rcvd = "<?php echo $ord_payment_received;?>";

	var oldemail = "<?php echo $orig_payor_email;?>";
	var oldname = "<?php echo $orig_payor_email;?>";
	
// remove trash from entry	
	tst = trim(tst.toLowerCase());
	while (tst.indexOf(' ') > -1) { tst = tst.replace(' ', ''); }
	while (tst.indexOf(',') > -1) { tst = tst.replace(',', ';'); }
	while (tst.indexOf(';;') > -1) { tst = tst.replace(';;', ';'); }
	if (tst.substr(0,1) == ";") tst = tst.substr(1);
	if (tst.substr(tst.length - 1, 1) == ";") tst = tst.substr(0, tst.length - 1);
	ctl.value = tst;
	
// test for blank.	
	if (!(tst > '')) {
		Changed();
		return;
	}
	
// validate only one present for all but CC:
	if (fld != "ord_addl_emails") {
		if (tst.indexOf(";") > -1) {
			alert("Only one email address is allowed here.");
			ctl.value = "";
			Changed();
			return;
		}
	}
	
// validate structure of emails.
	var r = verifyEmail(tst);
	if (r > '') {
		alert("That email address appears to be invalid.\nReason: " + r);
		ctl.value = '';
		Changed();
		return;
	}

// compare to other emails and notify of problems.
	var rqst = document.getElementById('ord_rqstr_email').value;
	var payr = document.getElementById('ord_payor_email').value;
	var ship = document.getElementById('ord_ship_email').value;
	var buyr = document.getElementById('ord_buyer_email').value;
	var lndr = document.getElementById('spcl_lender_email').value;
	var rrel = document.getElementById('rqstr_relationship').value;
	var bagt = document.getElementById('prod_buyer_agent_allow').value;
	
	var loc = tst.indexOf("@");
	var e_domain = tst.substring(loc, 128);
	var loc = rqst.indexOf("@");
	var r_domain = rqst.substring(loc, 128);
	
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
				txt = txt + "The escrow billing email is automatically included.\n";
				tst = tst.replace(payr, "");
			}
		}
		if (ship > "") {
			if (ary.indexOf(ship) > -1) {
				txt = txt + "The ship to email is automatically included.\n";
				tst = tst.replace(ship, "");
			}
		}
		if (lndr > '') {
			if (tst.indexOf(lndr) == -1) tst = tst + ";" + lndr;
		}
		
		if (txt > '') {
			tst = tst.replace(";;", "");
			if (tst.substr(0, 1) == ";") tst = tst.substr(1);
			if (tst.substr(tst.length -1) == ";") tst = tst.substr(0, tst.length -1);
			document.getElementById(fld).value = tst;
			txt = txt + "There is no need to add it again.\n";
			alert(txt);
		}
		Changed();
		return;	
	}
		
// If Credit Card hold or charged, do not update payor name. That is loaded
//	from data returned by Payeezy.

// Use JSON to look up the email in the users table.  If found, load
//	the appropriate fields.
	
	var xmlhttp;
	xmlhttp = new XMLHttpRequest();
	xmlhttp.onreadystatechange=function() {
		if (xmlhttp.readyState==4 && xmlhttp.status==200) {
		    txt = trim(xmlhttp.responseText);
		    if (txt.substring(0,4) == "JSON") {
				// no registered user with that email.
				Changed();
				return;
				
		    } else {
				// User email was found. Clear/set the other fields for that email.
				// A cr-lf in user notes will cause the parse to fail. Replace it 
				//	before parsing. (Field is not used on this page.)
				txt = txt.replace("\n", "<br>");	
				var U = JSON.parse(txt);
				
				if (U.user_type == "System Admin") {
					alert("That email cannot be used here.");
					ctl.value = '';
					Changed();
					return;		
				}
				
				if (U.user_relationship == "Client") {
					alert("That email cannot be used here.");
					ctl.value = '';
					Changed();
					return;	
				}
				
				// build user's full name.
				var fullname = trim(U.user_sal + " " + U.user_first);
				fullname = trim(fullname + " " + U.user_middle);
				fullname = trim(fullname + " " + U.user_last);
				if (U.user_gen > '') fullname += ", " + U.user_gen;
				
				var rel = U.user_relationship;
				
			} // end of good return
			
			if (fld == 'ord_ship_email') {
				document.getElementById('ord_ship_name').value = fullname;
				document.getElementById('ord_ship_company').value = U.user_company;
				document.getElementById('ord_ship_extra').value = U.user_extra;
				document.getElementById('ord_ship_addr').value = U.user_address;
				document.getElementById('ord_ship_city').value = U.user_city;
				document.getElementById('ord_ship_state').value = U.user_state;
				document.getElementById('ord_ship_zip').value = U.user_zip;
				document.getElementById('ord_ship_phone').value = U.user_phone_pri;
				Changed();
				return;
			}
			
			if (fld == 'ord_payor_email') {
				if (pmt == "Credit Card") {
					if (U.user_status == "Blocked" && rcvd == 'N') {
						alert("We're sorry, but the individual you selected is blocked from "
							+ "paying by credit card.  Please select someone else.");
						document.getElementById('ord_payor_email').value = '';
						document.getElementById('ord_payor_name').value = '';
						document.getElementById('ord_payor_company').value = '';
						document.getElementById('ord_payor_phone').value = '';
						Changed();
						return;
					}
					if (rcvd == 'H' || rcvd == 'Y') {
						if (oldemail > '' && !(ctl.value == oldemail)) {
							var txt = "Payment has already been made using an email of:\n  "
								+ oldemail + "\nThe email you entered was:\n  "
								+ U.user_email + "\n\n"
								+ "Please be certain that this email is for the CARDHOLDER.\n\n"
								+ "Click OK to accept this change or Cancel to abort.";
							if (!(confirm(txt))) {
								return;
							}
						}
					}
				} // end of pmt by credit card
				
				if (U.user_esc_block == "Y" && pmt == "At Closing" & !(rcvd == 'Y')) {
					alert("We're sorry, but the individual you selected is not allowed "
						+ "to pay at closing.  Please select someone else.");
					document.getElementById('ord_payor_email').value = '';
					document.getElementById('ord_payor_name').value = '';
					document.getElementById('ord_payor_company').value = '';
					document.getElementById('ord_payor_phone').value = '';
					Changed();
					return;
				}
				
				ctl.value = U.user_email;
				document.getElementById('ord_payor_company').value = U.user_company;
				if (pmt == "Credit Card" && (rcvd == 'H' || rcvd == 'Y')) {
					// Name should not be changed - only update the phone.
					document.getElementById('ord_payor_phone').value = U.user_phone_pri;
				} else {
					document.getElementById('ord_payor_name').value = fullname;
					document.getElementById('ord_payor_phone').value = U.user_phone_pri;
				}
				Changed();
				return;
			} // end of payor change
			
			var csz = trim(U.user_city + " " + U.user_state);
			csz =  trim(csz + " " + U.user_zip);
			var rel = U.user_relationship;
			var a = rel.substr(0,1);
			if (a == "A" || a == "E" || a == "I" || a == "O" || a == "U") {
				var ins = "an";
			} else {
				var ins = "a";
			}
			
			if (fld == 'spcl_lender_email') {
				if (U.user_relationship != "Lender") {
					alert("That email is not for a lender.  It cannot be used here.");
					ctl.value = '';
					Changed();
					return;
				}
				document.getElementById('spcl_lender_contact').value = fullname;
				document.getElementById('spcl_lender_name').value = U.user_company;
				document.getElementById('spcl_lender_addr').value = U.user_address;
				document.getElementById('spcl_lender_csz').value = csz;
				document.getElementById('spcl_lender_phone').value = U.user_phone_pri;
				Changed();
				return;
			}
			
			if (fld == 'submitter_email') {
				document.getElementById('submitter_email').value = U.user_email;
				document.getElementById('submitter_name').value = fullname;
				document.getElementById('submitter_title').value = U.user_title;
				document.getElementById('submitter_company').value = U.user_company;
				document.getElementById('submitter_addr').value = U.user_address;
				document.getElementById('submitter_city').value = U.user_city;
				document.getElementById('submitter_state').value = U.user_state;
				document.getElementById('submitter_zip').value = U.user_zip;
				document.getElementById('submitter_phone').value = U.user_phone_pri;
				// No fax number in user info.
				var rel = U.user_relationship;
				if (rel == "Lender") {
					RadioSet(document.adiChangeOptions['submitter_type'], "Mortgagee");
					if (document.getElementById('GSE_lender_email').value == U.user_email) {
						document.getElementById('submitter_fax').value = 
							document.getElementById('GSE_lender_fax').value;
					}
				} else if (rel == "Attorney") {
					RadioSet(document.adiChangeOptions['submitter_type'], "Attorney");
				} 
				Changed();
				return;								
			} // end of submitter_email
			
			if (fld == 'ord_rqstr_email') {
				document.getElementById('ord_rqstr_name').value = fullname;
				document.getElementById('ord_rqstr_company').value = U.user_company;
				document.getElementById('ord_rqstr_phone').value = U.user_phone_pri;
				document.getElementById('ord_rqstr_id').value = U.user_id;
				Changed();
				return;
			} // end of requestor email
			
	    } // end of if return is back
	} // end of callback function
	
	xmlhttp.open("GET","ajax_user_data.php?eml=" + tst, true);
	xmlhttp.send();
} // end of ChangedEmail()

function ChangedHome(newhome)
{
// Use AJAX/JSON to fetch new home info.

	if (newhome < 0) {
		alert("Invalid home id.");
		document.getElementById('ord_home').value = <?php echo $ord_home;?>;
		return;
	}
	
	document.getElementById('ajaxData').innerHTML = "Getting home data...";
	
	var owner = '';
	var csz = '';
	var xmlhttp;
	xmlhttp = new XMLHttpRequest();
	xmlhttp.onreadystatechange=function() {
		if (xmlhttp.readyState==4 && xmlhttp.status==200) {
		    txt = xmlhttp.responseText;
		    if (txt.substring(0,4) == "JSON") {
		    	alert(txt);
		    	return;
		    }
			document.getElementById('ajaxData').innerHTML = '';
			var Home = JSON.parse(txt);
			
			document.getElementById('ord_home').value 			= Home.home_id;
			document.getElementById('ord_home_acct').value		= Home.home_acct;
			document.getElementById('ord_home_house').value 	= Home.home_house;
			document.getElementById('ord_home_street').value 	= Home.home_street;
			document.getElementById('ord_home_unit').value 		= Home.home_unit;
			document.getElementById('ord_home_city').value 		= Home.home_city;
			document.getElementById('ord_home_state').value 	= Home.home_state;
			document.getElementById('ord_home_zip').value 		= Home.home_zip;
			document.getElementById('ord_home_county').value 	= Home.home_county;
			document.getElementById('ord_home_blocked').value 	= Home.home_blocked;
		
		// Address
			var addr = trim(Home.home_house + " " + Home.home_street);
			if (Home.home_unit > '') {
				if (addr > '') addr += " # " + Home.home_unit;
				else addr = "Unit " + Home.home_unit;
			}
			if (!addr > '') addr = Home.home_parcel_text;
			if (!addr > '') addr = "<b>Missing!</b>";
			document.getElementById("homeAddrCol").innerHTML = addr;	
		// CSZ			
			csz = Home.home_city;
			if (Home.home_state > '') csz += ", " + Home.home_state;
			csz = trim(csz += "  " + Home.home_zip);
			document.getElementById("homeCSZCol").innerHTML = csz;
			
		// Blocked	
			if (Home.home_blocked == "Y") {
				document.getElementById('homeBlockedRow').style.display = "";
			} else {
				document.getElementById('homeBlockedRow').style.display = "none";
			}
		// Owner name.
			var owner = trim(Home.home_owner_first + " " + Home.home_owner_last);
			document.getElementById('ord_home_owner').value = owner;
			if (owner > '') {
				document.getElementById("homeOwnerRow").style.display = '';
				document.getElementById("homeOwnerCol").innerHTML = owner;
			} else {	
				document.getElementById("homeOwnerCol").innerHTML = '';
				document.getElementById("homeOwnerRow").style.display = 'none';
			}	
		// Account Number	
			document.getElementById("homeAcctCol").innerHTML = Home.home_acct;	

			alert("The home information has been updated.");
	    } // end of if return is there
	} // end of callback function
	
	xmlhttp.open("GET","ajax_home_data.php?id=" + newhome, true);
	xmlhttp.send();
	Changed();
}

function ChangedApprovalType(init)
{
	if (init == undefined) init = false;
	var val = RadioGet(document.adiChangeOptions['approval_type']);
	var fha = "<?php echo $ca_loan_FHA;?>";
	
	if (val == 'L') {
		if (fha == 'N') {
			alert("This association does not want FHA approval, so a Loan Level "
				+ "approval is not allowed.\n"
				+ "The approval type has been changed to Single-Unit.");
			RadioSet(document.adiChangeOptions['approval_type'], "S");
			val = 'S';
			Changed();
		}
	}

	// HUD_Section3 is now always forced to 'Y' on save.
	
	if (val == 'S') document.getElementById('HUD_Section4').value = 'Y';
	else document.getElementById('HUD_Section4').value = 'N';

	if (init === false) Changed();
}

function ChangedInsp()
{
	var txt = '';
	var inspstatus = <?php echo $insp_status;?>;
	var prod = document.getElementById('prod_inspections_enable').value;
	
	if (document.getElementById("ord_inspect").checked) {
		alert("The inspection will be added to the order when you save your changes, but no "
			+ "inspector will be assigned.\n\n"
			+ "Be sure to select the inspector by clicking the link on the Order Info page "
			+ "after returning there.");
			
	} else {
		// inspection was removed.
		
		if (inspstatus > 1) {
			alert("The inspection has already been completed so it cannot be removed from the "
				+ "order.  If this is simply a matter of refunding the inspection fee, use "
				+ "Adjust Charges to remove the fee.\n");
			document.getElementById("ord_inspect").checked = true;
			return;
		}
		if (prod == "R") { 
			if (!(confirm("Inspections are required for this report type. Are you sure that "
				+ "you want to remove the inspection?\n\n"
				+ "Click OK to continue with removing the inspection or Cancel to leave the "
				+ "inspection with the order.\n\n"))) {
				document.getElementById("ord_inspect").checked = true;
				return;
			}
		}
		if (prod == "I") {
			if (!(confirm("Inspections are automatically included at no extra charge for this "
				+ "report type. Are you sure that you want to remove the inspection?\n\n"
				+ "Click OK to continue with removing the inspection or Cancel to leave the "
				+ "inspection as part of the order.\n\n"))) {
				document.getElementById("ord_inspect").checked = true;
				return;
			}
		}
				
		txt = "If you click OK, all existing inspection data will be permanently deleted "
			+ "when you save your changes.  You can come back to this page if you choose to "
			+ "add the inspection back later.\n\nClick Cancel to abort.\n\n";
		if (!(confirm(txt))) {
			document.getElementById("ord_inspect").checked = true;
			return;
		}
	}
	Changed();
	
}

function ChangedLenderForm()
{
	var formtype = document.getElementById('ord_report_type').value;
	if (!(formtype == "Lender")) {
		document.getElementById("ord_lender_id").value = -1;
		// hide the special lender fields
		document.getElementById("lenderTbl").style.display = "none";
		document.getElementById('lenderInfo').style.display = "none";
		document.getElementById('HUD_9992').style.display = "none";
		document.getElementById('HUD_9991').style.display = "none";
		return;
	}
	
	var lenderuploaded = "<?php echo $lenderUploaded;?>";
	var manualuploaded = "<?php echo $manualUploaded;?>";
	var draftthere = "<?php echo $draftThere;?>";
	var lenderchanged = document.getElementById('lenderChanged').value;
	var lenderid = document.getElementById('ord_lender_id').value;
	var oldid = "<?php echo $ord_lender_id;?>";
	var txt = '';
	
// This test was changed so that Lender orders without custom form
//	could have one added.
	if (lenderid < 0) {
		document.getElementById("lenderTbl").style.display = "";
		document.getElementById("lenderInfo").style.display = "none";
		document.getElementById('HUD_9991').style.display = "none";
		document.getElementById('HUD_9992').style.display = "none";
	} else {
		document.getElementById("lenderTbl").style.display = "";
		document.getElementById('lenderInfo').style.display = "";
		if (lenderid == "114") {
			document.getElementById('FAHC_Row').style.display = "";
			document.getElementById('HUD_9992').style.display = "";
			document.getElementById('HUD_9991').style.display = "none";
			var manuf = "<?php echo $ca_loan_ineligible6;?>";
			if (manuf == "Y") {
				RadioSet(document.adiChangeOptions['HUD_Approval'], "HRAP");
				DisableAll(document.adiChangeOptions['HUD_Approval']);
			}
			
		} else if (lenderid == "115") {
			document.getElementById('FAHC_Row').style.display = "";
			document.getElementById('HUD_9992').style.display = "none";
			document.getElementById('HUD_9991').style.display = "";

		} else {
			document.getElementById('lenderInfo').style.display = "";
			document.getElementById('FAHC_Row').style.display = "none";
			document.getElementById('HUD_9992').style.display = "none";
			document.getElementById('HUD_9991').style.display = "none";
		}
	}
	
	if (lenderid == oldid) {
		// any uploaded forms should still be valid.
		if (lenderid < 0) {
			// no message 
		} else if (lenderid == 0) {
			if (manualuploaded == "N") {
				txt = "The blank manual form has not yet been uploaded.";
			} else if (lenderuploaded == "N") {
				txt = "The blank manual form has been uploaded but not yet completed.";
			} else {
				txt = "The completed manual form has been uploaded."
			}
		} else {
			
			if (lenderuploaded == "Y") {
				txt = "The Automated Lender Form has been generated.";
			} else if (draftthere == "Y") {
				txt = "The draft Automated Lender Form has been generated.";
			} else {
				txt = "The Automated Lender Form has not yet been generated.";
			}
		}
		
	} else {
		// a different form has been selected.
		if (oldid == -1) {
			// previous was standard
			if (lenderid == 0) {
				// new is manual
				txt = "Upload the new blank form as soon as possible.";
			} else {
				// new is auto
				txt = 'The new Automated Lender Form will be generated when the order is next approved.';
			}
			
		} else if (oldid == 0) {
			// previous was manual
			if (manualuploaded == "N") {
				// no old forms to delete.
				if (lenderid < 0) {
					// new form is standard. no message needed.
				} else {
					// new form is auto.
					txt = 'The new Automated Lender Form will be generated when the order is next approved.';
				}
			} else {
				// previous was manual and old blank form is there.
				// doesn't matter what type the new one is.
				if (lenderuploaded == "N") {
					txt = "The blank form that has been uploaded will be deleted when you save your changes.";
				} else {
					txt = "Both the blank form and the completed form will be deleted when you save your changes.";
				}
			}
			
		} else {
			// old form was automated.
			if (lenderuploaded == "Y") {
				// old form was completed and saved.
				txt = "The old completed form for this order will be deleted when you save your changes."
					+ " Any data for special fields on that form will be lost.";
					
			} else if (draftthere == "Y") {
				txt = "The draft lender form for this order will be deleted when you save your changes."
					+ " Any data for the special fields on that form will be lost.";
					
			} else if (manualuploaded == "Y") {
				txt = "The blank manual form that has been uploaded will be deleted when you save your changes.";
			
			} else if (lenderid == 0) {
				// old auto, new manual
				txt = "Upload the new blank form as soon as possible so that it can be completed.";
			
			} else if (lenderid > 0) {
				// old auto with new, different auto.
				txt = 'The new Automated Lender Form you have selected will be generated '
					+ 'when the order is next approved.';
			}	
		}
		
		if (lenderid > 0) {
			var aryTypes = new Array();
			
<?php
	foreach($aryLender as $id => $ary) {
		echo 'aryTypes["' . $ary['lender_id'] . '"] = "' . $ary['lender_ca_types'] . '";';
	}
?>			
			var catype = "<?php echo $ca_type;?>";
			var lendtype = aryTypes[lenderid];
			var norent = "<?php echo $ca_rental_prohibited;?>";
			var wmsg = '';
			if (lenderid == 110) {	// Home Partners of America
				if (catype == "C") {
					wmsg = "Home Partners of America will not purchase condominiums for "
						+ "leasing and this association is a condominium.";
				} else if (norent == "Y") {
					wmsg = "Home Partners of America requires that the association allow "
						+ "leasing and this one does not.";
				}
				if (wmsg > '') {
					wmsg = wmsg + "\n\nYou should select a different form or suggest the "
						+ "order be cancelled because HPA will reject the application.";
					alert(wmsg);
				}
			} else {
				// not HPA
				if (catype == "C" && aryTypes[lenderid] == "P") {
					wmsg = "The form you have selected is for PUD/HOAs only, and this "
						+ "association is a condo.";
				} else if (catype == "P" && aryTypes[lenderid] == "C") {
					wmsg = "The form you have selected is for Condos only, and this "
						+ "association is not a condominum.";
				}
				if (wmsg > '') {
					wmsg = wmsg + "\n\nYou may want to select a different form.";
					alert(wmsg);
				}
			}
		}
		
	} // end of else different form has been selected.
	
	// show the message on the page.	
	if (txt > '') {
		document.getElementById('lenderMsgRow').style.display = "";
		document.getElementById('lenderMsgCol').innerHTML = txt;
	} else {
		document.getElementById('lenderMsgRow').style.display = "none";
	}	
			
	// pop up		
	if (!(lenderid == oldid)) {
		txt = '';
		if (lenderid < 0) {
			// Only standard form desired. Clear all lender_data fields
			//  and hide all Info fields.
			document.getElementById('spcl_lender_name').value = '';
			document.getElementById('spcl_lender_contact').value = '';
			document.getElementById('spcl_lender_addr').value = '';
			document.getElementById('spcl_lender_csz').value = '';
			document.getElementById('spcl_lender_phone').value = '';
			document.getElementById('spcl_lender_fax').value = '';
			document.getElementById('spcl_lender_email').value = '';
			document.getElementById('lenderInfo').style.display = "none";
			if (oldid > 0) txt = "Any existing data for the old Automated Lender Form will be "
				+ "deleted when you save your changes.";
			
		} else if (lenderid == 0) {
			if (oldid > 0) txt = "Any existing data for the old Automated Lender Form will be "
				+ "deleted when you save your changes.\n";
			txt += "Be sure to upload and complete the new manual lender form. "
				+ "The links can be found on the Order Info page.";
		} else {
			if (lenderid == 114 || lenderid == 115) {
				txt = txt + "Note that you will not be able to approve this order unless all of "
					+ "the required Lender and HUD fields have been completed. This will likely require "
					+ "contacting the Requestor for the information.";
					
			} else if (oldid < 1) {
				txt = "You must complete the Lender Information fields before you "
					+ "can approve this order.";
			} else {
				txt = txt + "The new Automated Lender Form you selected will be generated when the "
					+ "order is next approved.";
				if (oldid > 0) txt = txt + " Any existing data for the old form will be "
					+ "deleted when you save your changes.";
			}
		}
		if (txt > '') alert(txt);
	} // end of changed selection
	
	Changed();
}

function ChangedLoanNum()
{
	var txt = document.getElementById('ord_escrow_num').value;
	var lend = "<?php echo $ord_lender_id;?>";
	
	document.getElementById('ord_escrow_num').value = trim(txt.toUpperCase());
		
	Changed();
}

function ChangedPaymentMethod(init)
{
	// disabled if payment has been received.
	
	if (init == undefined) init = false;
	
	var sel		= document.getElementById('ord_payment_method');
	var paymeth	= sel.value;
	var oldmeth = sel.defaultValue;
	var rcvd 	= document.getElementById('ord_payment_received').value;
	var rqstr 	= "<?php echo $rqstr_relationship;?>";
	var delv 	= <?php if (GoodDate($ord_delivered_time)) echo 'true'; else echo 'false';?>;
	var txt		= "";
	var ut 		= "<?php echo $ut;?>";
	var status	= "<?php echo $ord_status;?>";
	var blocked_cc_rqstr = document.getElementById('blocked_cc_rqstr').value;
	var blocked_esc_rqstr = document.getElementById('blocked_esc_rqstr').value;

/*	
alert("ord_payment_method: " + paymeth
+ "\nold_payment_method: " + oldmeth
+ "\nthird: " + third
+ "\nrcvd: " + rcvd
+ "\nrqstr: " + rqstr
+ "\ndelv: " + delv);
*/	
	// Display all tables and rows so that values can be set/retrieved.
	document.getElementById('pmtInfoTbl').style.display = '';
	document.getElementById('pmtReceivedRow').style.display = '';
	document.getElementById('pmtMethodTextRow').style.display = '';
	document.getElementById('pmtMethodSelectRow').style.display = '';
	document.getElementById('pmtMsgRow').style.display = '';
	document.getElementById('pmtBlockedRow').style.display = '';
	
	document.getElementById('3rdPartyTbl').style.display = "";
	document.getElementById('3rdCkBoxRow').style.display = "";
	document.getElementById('3rdMsgRow').style.display = "";
	var third	= document.getElementById('ord_3rd_party_pmt').checked;
	
	document.getElementById('payorInfo').style.display = '';
	document.getElementById('payorMsgRow').style.display = '';
	document.getElementById('payorCompanyRow').style.display = "";
	
 	// Clear all messages, * for required	
	document.getElementById('pmtMethodTextCol').innerHTML = "";
 	document.getElementById('pmtReceivedCol').innerHTML = "";
	document.getElementById('pmtMsgCol').innerHTML = "";
	
	document.getElementById('payorMsgCol').innerHTML = "";

	var tx = '';
	if (!(blocked_cc_rqstr == 'N')) {
		tx = "Requestor may not pay by credit card. If selected, Third-Party Payment is required.";
	}
	if (!(blocked_esc_rqstr == 'N')) {
		if (tx > '') tx = tx + '<br>';
		tx = tx + "Requestor may not pay at closing. The person responsible must be someone different.";
	}
	if (tx > '') {
		document.getElementById('pmtBlockedCol').innerHTML = tx;
	} else {
		document.getElementById('pmtBlockedRow').style.display = 'none';
	}
	
	// enable all fields
	document.getElementById('ord_payment_method').disabled = false;
	document.getElementById('ord_3rd_party_pmt').disabled = false;
	document.getElementById('ord_payor_email').disabled = false;
	document.getElementById('ord_payor_name').disabled = false;
	document.getElementById('ord_payor_company').disabled = false;
	document.getElementById('ord_payor_phone').disabled = false;
	
	if (rcvd == 'Y' || rcvd == 'H') {
		// if payment has been received, hide the select list.
		// if paid by credit card, don't allow name to be edited
		//	because that comes from Payeezy. 
		// Allow other fields to be edited.		
		// build message
		if (paymeth == "At Closing") {
			txt = "Payment at Closing";
		} else if (paymeth == "Cash") {
			txt = "Cash Payment";
		} else if (paymeth == '(No Charge)') {
			txt = "There is no charge for this order.";
		} else {
			var methtext = sel.options[sel.selectedIndex].text;
			txt = "Payment by " + methtext;
		}
		
		// load the paid message
		document.getElementById('pmtMethodTextRow').style.display = '';
		document.getElementById('pmtMethodTextCol').innerHTML = txt;
		document.getElementById('pmtMethodSelectRow').style.display = "none";
		document.getElementById('pmtReceivedRow').style.display = "none";
		document.getElementById('pmtBlockedRow').style.display = "none";
		
		if (paymeth == "Credit Card" && !(blocked_cc_rqstr == 'N')) {
			document.getElementById('pmtBlockedRow').style.display = "";
		} 
		if (paymeth == "At Closing" && !(blocked_esc_rqstr == 'N')) {
			document.getElementById('pmtBlockedRow').style.display = "";
		} 
		
		if (third) {
			document.getElementById('3rdCkBoxRow').style.display = 'none';
			document.getElementById('3rdMsgCol').innerHTML = "A third party made this payment.";
		} else {
			document.getElementById('3rdPartyTbl').style.display = 'none';
			// if Credit Card, leave the payor info visible so that it can be edited.
			if (!(paymeth == "Credit Card")) {
				document.getElementById('payorInfo').style.display = 'none';
			}
		}
			
		if (paymeth == "(No Charge)") {
			// if no charge, only the no charge message should show.
			// All other payment info should be hidden.
			document.getElementById('pmtMsgCol').innerHTML = 
				"Once an order has been made No Charge, it cannot be changed back.";
			document.getElementById('3rdPartyTbl').style.display = "none";
			document.getElementById('payorInfo').style.display = "none";
			
		} else if (paymeth == "Credit Card") {
			document.getElementById('payorCompanyRow').style.display = "none";
			if (rcvd == 'Y') {
				document.getElementById('pmtMsgCol').innerHTML = 
					"Payment has already been charged to card -<?php echo $ord_cc_last4;?>.<br>"
					+ "If you wish to refund "
					+ "those charges and use a different card or payment method, contact "
					+ "Tech Support.";
			} else {
				document.getElementById('pmtMsgCol').innerHTML = 
					"Credit card -<?php echo $ord_cc_last4;?> has already been pre-approved for this order. "
					+ "<br>To change the payment method, you must first Void that transaction on "
					+ "the Order Info page.";
			}
			document.getElementById('payorMsgCol').innerHTML = "Cardholder:";
			document.getElementById('ord_payor_name').disabled = true;
			
		} else if (paymeth == "At Closing" || paymeth == "Check") {
			document.getElementById('pmtMsgCol').innerHTML = 
				"The check for this order has already been received, so the payment method "
				+ " can only be changed by first reversing that payment using Adjust Charges.";
				
		} else {
			document.getElementById('pmtMsgCol').innerHTML = 
				"Payment for this order has already been received, so the payment method "
				+ " can only be changed by first reversing that payment using Adjust Charges.";
		} // end of not no charge
		document.getElementById('ord_payment_method').defaultValue = paymeth;
		return;
	} // end of payment received = Y
	
	// Payment has NOT been received.

	document.getElementById('pmtReceivedRow').style.display = 'none';
			
	if (init) var changed = false;
	else var changed = !(paymeth == oldmeth);
	
	if (changed) {
		if (paymeth == "At Closing") {
			document.getElementById('ord_3rd_party_pmt').checked = true;
			third = true;
		} else {
			document.getElementById('ord_3rd_party_pmt').checked = false;
			third = false;
			document.getElementById('ord_payor_email').value = '';
			document.getElementById('ord_payor_name').value = '';
			document.getElementById('ord_payor_company').value = '';
			document.getElementById('ord_payor_phone').value = '';
		}
	}
	
	// if method changed, set received according to new method.
	if (paymeth == "At Closing") {
		document.getElementById('ord_payment_received').value = "E";
		rcvd = "E";
		
	} else if (paymeth == "Credit Card") {
		document.getElementById('ord_payment_received').value = "N";
		document.getElementById('payorCompanyRow').style.display = 'none';
		rcvd = "N";

	} else {
		document.getElementById('ord_payment_received').value = "N";
		rcvd = "N";
		document.getElementById('pmtMethodSelectRow').style.display = '';
		document.getElementById('ord_3rd_party_pmt').checked = false;
	}
	
	// test for only 1 payment method allowed.
	var sel = document.getElementById('ord_payment_method');
	if (sel.options.length == 1) {
		document.getElementById('pmtMethodSelectRow').style.display = 'none';
		document.getElementById('pmtMethodTextCol').innerHTML = 
			sel.options[0].text;
		document.getElementById('pmtMsgRow').style.display = '';
		document.getElementById('pmtMsgCol').innerHTML = 
			methtext + " is the only payment option for this report.";
			
	} else {
		document.getElementById('pmtMethodSelectRow').style.display = '';
		document.getElementById('pmtMethodTextRow').style.display = 'none';
		if (paymeth == "(Select)") {
			document.getElementById('pmtMsgCol').innerHTML = 
				"Select a payment method.";
		} else {
			document.getElementById('pmtMsgCol').innerHTML = 
				"You may change the payment method by selecting a new one from the list.";
		}
	}
	
	// Set text for other payment methods.
	if (paymeth == "At Closing") {
		// payment at closing is always considered 3rd Party.
		document.getElementById('ord_3rd_party_pmt').checked = true;
		document.getElementById('3rdPartyTbl').style.display = "none";
		
		document.getElementById('payorInfo').style.display = '';
		if (delv) document.getElementById('payorMsgCol').innerHTML = "Order was billed To:";
 		else document.getElementById('payorMsgCol').innerHTML = "To be paid after closing by:";

		document.getElementById('ord_payment_method').defaultValue = paymeth;
		if (!(init)) Changed();
		return;
	}
	
	document.getElementById('pmtMethodTextRow').style.display = 'none';
	document.getElementById('pmtReceivedRow').style.display = 'none';
	document.getElementById('ord_payment_method').disabled = false;
	document.getElementById('ord_3rd_party_pmt').disabled = false;
	document.getElementById('3rdPartyTbl').style.display = "none";
	document.getElementById('payorInfo').style.display = 'none';
	
	if (paymeth == "Credit Card") {
		document.getElementById('3rdPartyTbl').style.display = "";
		if (!(blocked_cc_rqstr == 'N')) {
			document.getElementById('3rdPartyTbl').style.display = '';
			document.getElementById('3rdCkBoxRow').style.display = '';
			document.getElementById('ord_3rd_party_pmt').checked = true;
			document.getElementById('3rdCkBoxRow').style.display = 'none';
			document.getElementById('3rdMsgRow').style.display = '';
	    	document.getElementById('3rdMsgCol').innerHTML =
	    		"Third-Party payment is required for this requestor.";
			document.getElementById('payorInfo').style.display = '';
			document.getElementById('payorMsgRow').style.display = '';
			document.getElementById('payorMsgCol').innerHTML = 
				"Cardholder:";
				
		} else if (third) {
			document.getElementById('3rdPartyTbl').style.display = '';
	    	document.getElementById('3rdCkBoxMsg').innerHTML =
	    		"Uncheck this box to remove Third-Party Payment.";
			document.getElementById('3rdMsgRow').style.display = "none";
			document.getElementById('payorInfo').style.display = '';
			document.getElementById('payorMsgRow').style.display = '';
			document.getElementById('payorMsgCol').innerHTML = 
				"Cardholder:";
		} else {
	    	document.getElementById('3rdCkBoxMsg').innerHTML =
	    		"Check this box if a third party will pay for this order.";
			document.getElementById('payorInfo').style.display = 'none';
		}
	}
	document.getElementById('ord_payment_method').defaultValue = paymeth;
		
	if (!(init)) Changed();
}

function ChangedPhone(fld)
{
	if (fld == undefined) return;
	ctl = document.getElementById(fld);
	if (ctl.value > '') {
		var txt = verifyPhone(ctl.value);
		if (txt == "bad") {
			alert("That phone number does not appear to be valid.");
			ctl.value = '';
		} else {
			ctl.value = txt;
		}
	}
	Changed();
}

function ChangedPrint(init)
{	
	if (init == undefined) init = false;
	
	var hardcopy 		= RadioGet(document.adiChangeOptions['ord_print']);

	var alreadyprinted 	= "<?php echo $alreadyPrinted;?>";
	var alreadyshipped	= "<?php echo $alreadyShipped;?>";
	var alreadyby		= "<?php echo $alreadyShippedBy;?>";
	var alreadydelivered= "<?php echo $alreadyDelivered;?>";
	
	var camprintallow 	= "<?php echo $cam_print_who;?>";
	var prodprintallow	= document.getElementById("prod_hardcopy_offer").value;
	
	var delivery		= document.getElementById('ord_ship_method').value;

	document.getElementById('OnlyEmailRow').style.display = "none";
	document.getElementById('AlreadyDeliveredRow').style.display = "none";
	document.getElementById('AlreadyPrintedRow').style.display = "none";
	document.getElementById("EmailOrPrintRow").style.display = "none";
	document.getElementById('shippingTbl').style.display = "none";

	if (camprintallow == 'N' || prodprintallow == 'N') {
		if (alreadyprinted == 'Y') {
			alert("This order has been printed but hardcopy is no longer allowed. "
				+ "No changes can be made at this time.\n"
				+ "Contact Tech Support to get this resolved.");
			window.location.replace("adiOrderInfo.php");
		}
		if (hardcopy == 'Y') {
			alert("Hardcopy is not allowed for this order. Changed to Email.");
			RadioSet(document.adiChangeOptions['ord_print'], "N");
			var ctl = document.getElementById('ord_ship_method');
			ctl.length = 0;
			var option = document.createElement("option");
			option.text = "Email";
			option.value = "Email";
			ctl.add(option);
			SelectSet(document.adiChangeOptions['ord_ship_method'], "Email");
			document.getElementById('ord_ship_email').value = '';
			document.getElementById('ord_ship_name').value = '';
			document.getElementById('ord_ship_company').value = '';
			document.getElementById('ord_ship_extra').value = '';
			document.getElementById('ord_ship_addr').value = '';
			document.getElementById('ord_ship_city').value = '';
			document.getElementById('ord_ship_state').value = '';
			document.getElementById('ord_ship_zip').value = '';
			document.getElementById('ord_ship_phone').value = '';
		}
		document.getElementById('OnlyEmailRow').style.display = '';
		document.getElementById('EmailOrPrintRow').style.display = 'none';
		document.getElementById('shippingTbl').style.display = "none";
		return;
	}
		
	if (init) {
		// only set visibility
		if (alreadydelivered == 'Y') {
			document.getElementById('AlreadyDeliveredRow').style.display = "";
			if (alreadyshipped == 'Y' && !(alreadyby == "Email") ) {
				document.getElementById('shippingTbl').style.display = "";
				document.getElementById('ord_ship_method').disabled = true;
				document.getElementById('shipHowCol').innerHTML =
					"If you need to re-ship this order to a different address contact Tech Support.";
				document.getElementById('shipSelectCol').style.display = "none";
				document.getElementById('ord_ship_email').disabled = true;
				document.getElementById('ord_ship_name').disabled = true;
				document.getElementById('ord_ship_company').disabled = true;
				document.getElementById('ord_ship_extra').disabled = true;
				document.getElementById('ord_ship_addr').disabled = true;
				document.getElementById('ord_ship_city').disabled = true;
				document.getElementById('ord_ship_state').disabled = true;
				document.getElementById('ord_ship_zip').disabled = true;
				document.getElementById('ord_ship_phone').disabled = true;
			}
			return;
			
		} else if (alreadyprinted == "Y") {
			DisableAll(document.adiChangeOptions['ord_print']);
			document.getElementById('shippingTbl').style.display = "";
			document.getElementById('AlreadyPrintedRow').style.display = "";
			return;
		
		} else {
			document.getElementById("EmailOrPrintRow").style.display = "";
			if (hardcopy == 'N') {
				document.getElementById('shippingTbl').style.display = "none";
			} else {
				document.getElementById('shippingTbl').style.display = "";
			}
			return;
		} // end of not delivered and not printed
	} // end of init
		
	// NOT init - Control has been changed.
	
	if (hardcopy == 'Y') {
		// just in case - JavaScript should prevent hardcopy option from showing.
		var txt = '';
		if (camprintallow == 'N') {
			txt = "<?php echo $cam_code;?> does not allow hardcopy orders.";
		} else {
			txt = "This report type does not allow hardcopy orders.";
		}
		if (txt > '') {
			alert(txt);
			RadioSet(document.adiChangeOptions['ord_print'], "N");
			return
		}
							
		if (alreadydelivered == 'Y' && alreadyshipped == 'N') {
			// order was previously delivered by email.
			var txt = "This order was previously delivered by Email. Changing to "
				+	"hardcopy at this point will result in additional charges "
				+	"and reset the order's status to 'New'.\n\n"
				+	"Click OK to make this change or Cancel to cancel.";
			if (!(confirm(txt))) {
				RadioSet(document.adiChangeOptions['ord_print'], "N");
				return
			}
		}
		
		document.getElementById('EmailOrPrintRow').style.display = "";
		document.getElementById('shippingTbl').style.display = "";
		document.getElementById("shipHowCol").innerHTML = 
			"<b>How is this order to be delivered?</b>";
		document.getElementById('shipMessagesRow').style.display = "";
		document.getElementById('shipTitleCol').style.display = "";
		document.getElementById('shipTitleCol').innerHTML =
			"Prepare for:";
		document.getElementById('shipRestrictionsCol').style.display = "none";
		
		// rebuild the select list options - it will currently only have Email
		ctl = document.getElementById('ord_ship_method');
		ctl.length = 0;
		var option = document.createElement("option");
		option.text = "(Select)";
		option.value = "(Select)";
		ctl.add(option);
		<?php
			$aryShipping = explode("|", $cam_ship_methods);
			foreach($aryShipping as $i) { ?>
				option = document.createElement("option");
				option.text = "<?php echo $i;?>";
				option.value = "<?php echo $i;?>";
				ctl.add(option); <?php
			} 
		?>	
		SelectSet(document.adiChangeOptions['ord_ship_method'], "(Select)");
		Changed();
		return;
	} // end of print changed to 'Y'
	
	// print changed by user to 'N'	- Can't be changed if already printed.
	document.getElementById('EmailOrPrintRow').style.display = "";
	var ctl = document.getElementById('ord_ship_method');
	ctl.length = 0;
	var option = document.createElement("option");
	option.text = "Email";
	option.value = "Email";
	ctl.add(option);
	SelectSet(document.adiChangeOptions['ord_ship_method'], "Email");
	document.getElementById('ord_ship_email').value = '';
	document.getElementById('ord_ship_name').value = '';
	document.getElementById('ord_ship_company').value = '';
	document.getElementById('ord_ship_extra').value = '';
	document.getElementById('ord_ship_addr').value = '';
	document.getElementById('ord_ship_city').value = '';
	document.getElementById('ord_ship_state').value = '';
	document.getElementById('ord_ship_zip').value = '';
	document.getElementById('ord_ship_phone').value = '';
	document.getElementById('shippingTbl').style.display = "none";
	Changed();
	
} // end of ChangedPrint

function ChangedReportType()
{
// Use AJAX/JSON to fetch new home info.

	document.getElementById('ajaxData').innerHTML = "Getting report data...";
	var owner = '';
	var csz = '';
	var xmlhttp;
	xmlhttp = new XMLHttpRequest();
	
	xmlhttp.onreadystatechange=function() {
		if (xmlhttp.readyState==4 && xmlhttp.status==200) {
		    txt = xmlhttp.responseText;
		    if (txt.substring(0,4) == "JSON") {
		    	alert(txt);
		    	return;
		    }
			document.getElementById('ajaxData').innerHTML = '';
			var prod = JSON.parse(txt);
			
document.getElementById('ord_prod_id').value 				= prod.prod_id;
document.getElementById('ord_report_type').value			= prod.prod_type;
document.getElementById('ord_report_form').value			= prod.prod_form;

document.getElementById('prod_buyer_info').value			= prod.prod_buyer_info;
document.getElementById('prod_closing_date').value			= prod.prod_closing_date;
document.getElementById('prod_escrow_number').value			= prod.prod_escrow_number;
document.getElementById('prod_FPO_payment_methods').value	= prod.prod_FPO_payment_methods;
document.getElementById('prod_inspections_enable').value	= prod.prod_inspections_enable;
document.getElementById('prod_seller_info').value			= prod.prod_seller_info;
document.getElementById('prod_hardcopy_offer').value 		= prod.prod_hardcopy_offer;
			
		// Initialize the form
		InitializeForm('called');
				
	    } // end of if return is there
	} // end of callback function
	
	prod = document.getElementById('ord_prod_id').value;
	xmlhttp.open("GET","ajax_product_data.php?id=" + prod, true);
	xmlhttp.send();
	
	Changed();
}	

function ChangedRush()
{
	if (document.getElementById('ord_rush').checked) {
		document.getElementById('rushMsg').style.color="red";
		document.getElementById('rushMsg').style.fontWeight="bold";
	} else {
		document.getElementById('rushMsg').style.color="black";
		document.getElementById('rushMsg').style.fontWeight="normal";
	}
	Changed();
}

function ChangedShipAddr()
{
	var addr = document.getElementById('ord_ship_addr').value;
	var state = document.getElementById('ord_ship_state').value;
	var ship = document.getElementById('ord_ship_method').value;
	var out = '';
	var isPO = false;
	
	if (addr > '') {
		var tst = addr.toUpperCase();
		// enter longest to shortest
		var ary = ["P.O. DRAWER", "PO DRAWER", "P.O. BOX", "P.O BOX", "PO. BOX",
			"PO BOX", "DRAWER", "POB", "BOX", "POD", "PO"];
				
		for (x=0; x < ary.length; x++) {
//			alert("testing " + ary[x] + ": x=" + x + " length=" + ary[x].length + " tst=" + tst);
			if (tst.substring(0, ary[x].length) == ary[x]) {
				isPO = true;
				if (!(addr.length > ary[x].length)) {
					out = "PO Box ";
				} else {
					out = "PO Box " + trim(addr.substring(ary[x].length));
				}
				break;
			}
		}
		
		if (state == "AP" || state == "AE" || state == "AA") {
			if (!(ship == "Priority Mail")) {
				alert("Military addresses must use Priority Mail.");
			}
		}
		 	
		if (isPO) {
			if (ship == "Priority Mail") {
				document.getElementById('ord_ship_addr').value = out;
				if (out == "PO Box ") {
					alert("Please provide the PO Box number for the mailing address.");
				}
			} else {
				alert("A street address is required for delivery by " + ship + ".");
				document.getElementById('ord_ship_addr').value = "";
			}  // if/else ship is priority mail
		} // passed PO box test
	} // addr > '';
	Changed();	
}

function ChangedShipState()
{
	var state = document.getElementById('ord_ship_state').value;
	if (state == "PR") {
		document.getElementById("shipextraHeading").innerHTML = "PRB";
	} else {
		document.getElementById("shipextraHeading").innerHTML = "Dept/Bldg/Floor";
		if (state == "AA" || state == "AE" || state == "AP") {
			if (!(document.getElementById('ord_ship_method').value == "Priority Mail")) {
				alert("Shipments to US military addresses must use Priority Mail.");
			}
		} 
	}	
}

function ChangedShipping()
{
	// Shippping can only be changed if Hardcopy is selected.
	// Don't clear the unneeded fields until saving the record.  

	if (RadioGet(document.adiChangeOptions['ord_print']) == "N") {
		alert("You cannot change shipping info for emailed orders.");
		return;
	}
	
	document.getElementById('shippingTbl').style.display = "";
	
	var meth = document.getElementById('ord_ship_method').value;
	var orig = document.getElementById('orig_ship_method').value;
	var txt = '';
	
	if (meth == "Office Pickup") {
		document.getElementById("shipTitleCol").innerHTML = "Hold For:";
		txt = "We will send an email when the order is ready.";
		document.getElementById("shipRestrictionsCol").innerHTML = txt;
		document.getElementById("shipextra").style.display = "none";
		document.getElementById("shipaddr").style.display = "none";
		document.getElementById("shipcsz").style.display = "none";
	} else {
		document.getElementById("shipextra").style.display = "";
		document.getElementById("shipaddr").style.display = "";
		document.getElementById("shipcsz").style.display = "";

		if (meth == "Priority Mail") {
			txt = "(U.S. addresses only, including APO/FPO.)";
			document.getElementById("shipRestrictionsCol").innerHTML = txt;
			document.getElementById("shipTitleCol").innerHTML = "Mail To:";
			document.getElementById("shipAddrRow").innerHTML = "Mailing Address ";
		} else {
			txt = "(U.S. street addresses only.)";
			document.getElementById("shipRestrictionsCol").innerHTML = txt;
			document.getElementById("shipTitleCol").innerHTML = "Ship To:";
			document.getElementById("shipAddrRow").innerHTML = "Street Address ";
		}
		ChangedShipAddr();	// validates PO Box not used for street address
		ChangedShipState();	// changes extra address heading based on state
	}
	
	var shipped = <?php if (GoodDate($ord_delivered_time)) echo 'true'; else echo 'false';?>;
	var txt = '';
	var opts = document.getElementById('ord_ship_method').length;
	
	document.getElementById("shipHowReqd").innerHTML = " ";
	document.getElementById('shipSelectRow').style.display = "none";
	
	if (shipped && !(orig == "Email")) {
		if (meth == "Office Pickup") {
			txt = "The order has already been picked up at our office.";
		} else {
			txt = "The order has already been shipped via " + meth + ".";
		}
		
	} else if (opts < 2) {
		if (meth == "Office Pickup") {
			txt = "This order is to be picked up at our office.";
		} else {
			txt = "This order will be shipped via " + meth + ".";
		}

	} else {
		txt = "<b>How is this order to be delivered?</b>";
		document.getElementById('shipSelectRow').style.display = "";
		document.getElementById("shipHowReqd").innerHTML = "*";
	}
	document.getElementById("shipHowCol").innerHTML = txt;
	Changed();
}

function ChangedText(fld)
{
	Changed();
	if (fld == undefined || !(fld > '')) {
		// can't do anything
		return;
	}
	
	var ctl = document.getElementById(fld);
	var oldpayor = document.getElementById('orig_payor_name').value;
	var pmtmeth = document.getElementById('ord_payment_method').value;
	var paid = "<?php echo $ord_payment_received;?>";
	
	if (fld == "ord_payor_name" && pmtmeth == "Credit Card") {
		if (oldpayor > '' && (paid == "H" || paid == "Y")) {
			alert("The cardholder's name was entered with the card. It cannot be changed here.")
			ctl.value = oldpayor;
			return;
		} else {
			ctl.defaultValue = oldpayor;
		}
	}
	
	if (ctl.defaultValue > '') {
		// do nothing
	} else {
		ctl.value = ctl.value.toLowerCase();
		ctl.value = PCase(ctl.value);
		ctl.defaultValue = ctl.value;
	}
	
	var str = ctl.value.toUpperCase();
	var tst = '';
	var flag= false;
		
	if (str > '') {
			
		ary = ['NOT KNOWN', 'UN KNOWN', 'UNKNOWN', 'UNKN', 'UKN', 'UNK', 
				"DON'T KNOW", "DONT KNOW", "DON'T KNOW YET", 
				"NOT DETERMINED", "NOT DETERMINED YET", "TO BE DETERMINED",
				"TBD", "NOT DECIDED", "NOT DECIDED YET", "TO BE DECIDED"];
		for (x=0; x < ary.length; x++) {
			if (str.indexOf(ary[x]) > -1 && !(str.length > ary[x].length + 3)) {
				flag = true;
				break;
			}
		}
		if (flag) {
			// see if field is required.
			// fetch the not required fields.
			var ary = NotRequiredFields();
			if (ary.indexOf(ctl.name) > -1) {
				// field isn't required
				ctl.value = "";
				ctl.style.backgroundColor = "lightblue";
				alert("Please provide a valid entry or leave the field blank.");

			} else {
				// field is required
				ctl.value = "";
				ctl.style.backgroundColor = "yellow";
				alert("A valid entry is required for this field.");
			}
		}
	} else {
		// field is blank.
		if (ctl.style.backgroundcolor == "yellow") {	
			alert("A valid entry is required for that information.");
		}
	}
}

function CopyRqstrToLender()
{
	document.getElementById('spcl_lender_contact').value = document.getElementById('ord_rqstr_name').value;
	document.getElementById('spcl_lender_name').value = "<?php echo $ord_rqstr_company;?>";
	document.getElementById('spcl_lender_addr').value = "<?php echo $rqstr_address;?>";
	document.getElementById('spcl_lender_csz').value = 
		"<?php echo trim(trim($rqstr_city . ' ' . $rqstr_state) . ' ' . $rqstr_zip);?>";
	document.getElementById('spcl_lender_email').value = document.getElementById('ord_rqstr_email').value;
	document.getElementById('spcl_lender_phone').value = document.getElementById('ord_rqstr_phone').value;
	Changed();
}

function CopyShipInfo()
{
	// copies shipping info to payor info.
	document.getElementById("ord_payor_name").value = document.getElementById("ord_ship_name").value;
	document.getElementById("ord_payor_company").value = document.getElementById("ord_ship_company").value;
	document.getElementById("ord_payor_phone").value = document.getElementById("ord_ship_phone").value;
	document.getElementById("ord_payor_email").value = document.getElementById("ord_ship_email").value;
	Changed();
}

function InitializeForm()
{
/*
	This code "resets" the form based upon the settings found in the javascript controls. 
	Individual controls may be shown/hidden, values changed, etc.
	It is called when the form is originally loaded/posted, and when the report type is
		changed.
*/

// Requestor info
	if (document.getElementById('ord_rqstr_id').value < 0) {
		document.getElementById('rqstrNameTxtCol').style.display = "none";
		document.getElementById('rqstrCompTxtCol').style.display = "none";
		document.getElementById('rqstrPhoneTxtCol').style.display = "none";
		document.getElementById('rqstrEmailTxtCol').style.display = "none";
		document.getElementById('rqstrNameReqd').innerHTML = "*";
		document.getElementById('rqstrPhoneReqd').innerHTML = "*";
		document.getElementById('rqstrEmailReqd').innerHTML = "*";
	} else {
		document.getElementById('rqstrNameDataCol').style.display = "none";
		document.getElementById('rqstrCompDataCol').style.display = "none";
		document.getElementById('rqstrPhoneDataCol').style.display = "none";
		document.getElementById('rqstrEmailDataCol').style.display = "none";
	}
	
// Blocked Home
	if (document.getElementById('ord_home_blocked').value == "Y") {
		document.getElementById('homeBlockedRow').style.display = "";
	} else {
		document.getElementById('homeBlockedRow').style.display = "none";
	}
	
// Owner name
	var ownr = document.getElementById('ord_home_owner').value;
	if (ownr > '') {
		document.getElementById("homeOwnerRow").style.display='';
		document.getElementById("homeOwnerCol").innerHTML = ownr;
	} else {
		document.getElementById("homeOwnerCol").innerHTML = "";
		document.getElementById("homeOwnerRow").style.display='none'; 
	}
	
// Requestor Info cannot be edited on this page. Leave it displayed.
	
// Custom Lender Report	
	ChangedLenderForm();
	
// Special Document
	if (document.getElementById('ord_misc_id').value == -1) {
		document.getElementById('miscDescRow1').style.display = "none";
	} else {
		document.getElementById('miscDescRow1').style.display = "";
	}
	
// Inspection Info
/* 
	Inspection Enable values
		Product = Yes, No, Optional, Included
		Order = Yes, No, Included
	Inspection data, if present, is loaded every pass.
*/
	var insEnab = document.getElementById("prod_inspections_enable").value;
	var insCA = "<?php echo $ca_inspections_enable;?>";
	var insCAM = "<?php echo $cam_inspections_enable;?>";
	var insStat = <?php echo $insp_status;?>;
	var ut = "<?php echo $ut;?>";
	var msgtxt = '';
	var alerttxt = '';
	var disb = false;
	var show = false;
	var check = false;
	
	if (insCAM == "N") insEnab = "N";
	else if (insCA == "N") insEnab = "N";

	if (insEnab == "N") {
		// If inspection has been done, it cannot be manually removed unless 
		//	cancelled. (It should already be checked.)
		if (insStat == 9) {
			// already cancelled.
			alerttxt = "The cancelled inspection will be deleted when you save your changes.";
			
		} else if (insStat > 1) {
			if (!(initializing)) {
				alerttxt = "The report you selected does not normally have an inspection, but one has already been completed. It will be left with this order and billed accordingly.\n\nIf you still wish to remove it, cancel your changes here, cancel the inspection, then return here and change the Report Type.";
			}
			msgtxt = "The inspection has already been completed.";
			if (!(ut == "Public User")) msgtxt += " It cannot be removed.";
			check = true;
			show = true;
			disb = true;
			
		} else {
			// product doesn't allow inspections and no inspection has been done.
			// no messages or alerts needed. leave flags set to false.
		}
			
	} else {
		// Inspections are optional, included or required.
		show = true;
		if (insStat == 9) {
			msgtxt = "The Inspection was cancelled.  It cannot be restored.";
			check = true;
			disb = true;
			
		} else if (insStat > 1) {
			msgtxt = "The Inspection has already been completed.";
			check = true;
			if (ut == "Client Admin" || ut == "System Admin") {
				disb = false;
			} else {
				msgtxt += " It cannot be removed.";
				disb = true;
			}
			
		} else if (ut == "System Admin" || ut == "Client Admin") {
			//	box may or may not already be checked.  leave as-is and
			//	enable the the checkbox.
			disb = false;
			if (document.getElementById('ord_inspect').checked) check = true;
			else check = false;
			
		} else {
			// leave box as-is, but disable.
			disb = true;
			if (document.getElementById('ord_inspect').checked) check = true;
			else check = false;
			$msgtxt = "You are not allowed to modify inspections.  Please see your supervisor if "
					+ "an inspection needs to be added or removed.";
		}
	} // end of else inspections are enabled for this report.
	
	// format the inspection info on the page.
	document.getElementById('ord_inspect').checked = check;
	document.getElementById('ord_inspect').disabled = disb;
	document.getElementById("inspMsgCol").innerHTML = msgtxt;
	
	if (show) {
		document.getElementById("inspTbl").style.display = "";
		if (msgtxt == '') document.getElementById('inspMsgRow').style.display = "none";
		
	} else {
		document.getElementById('inspTbl').style.display = "none";
	}
	if (alerttxt > '') alert(alerttxt);
			
// Closing Info
	var dte = document.getElementById('prod_closing_date').value;
	var esc = document.getElementById('prod_escrow_number').value;
	if (dte == "N") {
		document.getElementById('ord_closing_date').value = "";
		document.getElementById("closingDateCol1").style.display = "none";
		document.getElementById('closingDateCol2').style.display = "none";
		document.getElementById("closingSpacerCol").style.display = "none";
	} else {
		document.getElementById("closingDateCol1").style.display = "";
		document.getElementById('closingDateCol2').style.display = "";
		document.getElementById("closingSpacerCol").style.display = "";
		if (dte == "R") {
			document.getElementById("closingDateCol1").innerHTML = "*";
		} else {
			document.getElementById("closingDateCol1").innerHTML = "";
		}
	}
	if (esc == "N") {
		document.getElementById('ord_escrow_num').value = "";
		document.getElementById("loanNumCol1").style.display = "none";
		document.getElementById("loanNumCol2").style.display = "none";
	} else {
		document.getElementById("loanNumCol1").style.display = "";
		document.getElementById("loanNumCol2").style.display = "";
		if (esc == "R") {
			document.getElementById("loanNumCol1").innerHTML = "*";
		} else {
			document.getElementById("loanNumCol1").innerHTML = " ";
		}
	}
	
// Seller Info
	var seller = document.getElementById('prod_seller_info').value;
	if (seller == "N") {
		document.getElementById('sellerTbl').style.display = "none";
	} else {
		document.getElementById('sellerTbl').style.display = "";
		if (seller == "R") {
			document.getElementById('sellerRqd').innerHTML = "*";
		} else {
			document.getElementById('sellerRqd').innerHTML = " ";
		}
	}

// Buyer Info
	var buy = document.getElementById('prod_buyer_info').value;
	var rpt = document.getElementById('ord_report_type').value;
	var xfer = RadioGet(document.adiChangeOptions['ord_transfer']);
	var cam = "<?php echo $cam_code;?>";
	var ut = "<?php echo $ut;?>";
	var buyer_only = <?php if ($buyer_only) echo "true"; else echo "false";?>
	
	if (buy == "N" || rpt == "CADocs" || xfer == "N") {
		document.getElementById('ord_buyer_email').value = "";
		document.getElementById('ord_buyer_name').value = "";
		document.getElementById('ord_buyer_phone').value = "";
		document.getElementById("buyerTbl").style.display = "none";
	} else {
		document.getElementById("buyerTbl").style.display = "";
	}

// Seller
	var tit = "Current Owner(s)";
	if (xfer == "N") {
		if (rpt == "Lender") tit = "Refinancing By";
	} else {
		if (rpt == "Lender" || rpt == "Escrow") tit = "Seller(s)";
	}
	document.getElementById('sellerTitle').innerHTML = tit;
				
// Payment

	ChangedPaymentMethod(true);
	
// Rush Order Info
	var rush = "<?php if ($prod_rush_offer == 'Y') echo 'true'; else echo 'false';?>";
	if (document.getElementById('ord_delivered_time').value > '') var dlvd = true;
	else var dlvd = false;
	
	if (!(rush)) {
		document.getElementById("rushTbl").style.display = "none";
	} else {
		document.getElementById("rushTbl").style.display = "";
		if (dlvd == "Y") {
			document.getElementById("rushDeliveredRow").style.display = "";
			document.getElementById("ord_rush").disabled = true;
		} else {
			document.getElementById("rushDeliveredRow").style.display = "none";
			document.getElementById("ord_rush").disabled = false;
			if (document.getElementById("ord_rush").checked) {
				document.getElementById("rushMsg").style.color="red";
				document.getElementById("rushMsg").style.fontWeight="bold";
			}
		}
	}
	
// hardcopy and delivery
	ChangedPrint(true);
	
} // end of InitializeForm()

function NoClosingDate()
{
	document.getElementById('ord_closing_date').value = "(Unknown)";
}

function NotRequiredFields()
{
	// returns an array of field names that are NOT required.
	// this changes their background color from yellow to blue.
	
	// these are never required.
	ary = ['ord_rqstr_company', 'ord_ship_extra', 'ord_ship_company', 
		'ord_addl_emails', 'ord_notes'];
	
	var lenderid = document.getElementById('ord_lender_id').value;
	
	// lender fields only show when needed, so it doesn't matter if they
	//  are yellow or blue. Fax is required for Fannie Mae forms 16 and
	//	and 17 and for the HUD 9991.
	
	// GSE/HUD forms
	if (lenderid == 16 || lenderid == 17 || lenderid == 115) {
		// leave fax required
	} else {
		ary.push('spcl_lender_fax');
	}
	
	// Buyer Info
	var BuyerReqd = "<?php echo $prod_buyer_info;?>";
	var xfer = RadioGet(document.adiChangeOptions['ord_transfer']);
	if (xfer == 'N' || BuyerReqd == 'N' || BuyerReqd == 'Y') {
		// none are required
		ary.push('ord_buyer_name');
		ary.push('ord_buyer_email');
		ary.push('ord_buyer_phone');
	} else if (BuyerReqd == 'R') {
		// only name is required	
		ary.push('ord_buyer_email');
		ary.push('ord_buyer_phone');
	} else if (BuyerReqd == 'E') {
		// name and email are required
		ary.push('ord_buyer_phone');
	} else if (BuyerReqd == 'P') {
		// name, phone and email are required			
	}
	
	// Closing Info
	if (!(document.getElementById('prod_closing_date').value == 'R')) 	
		ary.push('ord_closing_date');
	if (!(document.getElementById('prod_escrow_number').value == 'R')) 	
		ary.push('ord_escrow_num');
	if (!(document.getElementById('prod_seller_info').value == 'R')) 	
		ary.push('ord_seller_name'); 
	if (xfer == 'N')
		ary.push('ord_seller_name');
		
	// Payment Method
	var meth = document.getElementById('ord_payment_method').value;
	if (meth == "At Closing") {
		// leave all as required
	} else if (meth == "Credit Card") {
		// company and phone are not required
		ary.push('ord_payor_company');
		ary.push('ord_payor_phone');	
	} else if (document.getElementById('ord_3rd_party_pmt').checked) {
		// company not required
		ary.push('ord_payor_company');
	} else {
		// none are required
		ary.push('ord_payor_name');
		ary.push('ord_payor_company');
		ary.push('ord_payor_email');
		ary.push('ord_payor_phone');
	}
	
	// Hardcopy & shipping
	// Fields don't show unless needed.
	// ship_extra and ship_company added above.
	
	return(ary);
}

function RestoreNotRequired()
{
	var ary = NotRequiredFields();

	for (x=0; x < ary.length; x++) {
		if (document.getElementById(ary[x]) == undefined) {
			alert("Missing not reqired: " + ary[x]);
		} else if (document.getElementById(ary[x]).style.backgroundColor == "yellow") {
			document.getElementById(ary[x]).style.backgroundColor = "aliceblue";
		}
	}
}

// These functions are for the HUD 9991 & 9992.

function Changed_FAHC()
{
	var ctl = document.getElementById('lender_FAHC');
	var val = ctl.value;
	if (!(val.length == 10) || isNaN(parseInt(val)) ) {
		alert("The FHA ID should be 10 digits long.");
		ctl.value = '';
	}
	ctl.value = val;
	Changed();
}

function Changed_FHA_ID()
{
	var ctl = document.getElementById('submitter_FHA_ID');
	var val = ctl.value;
	var sbmt = RadioGet(document.adiChangeOptions['submitter_type']);
	if (sbmt == "Mortgagee") {	
		if (!(val.length == 10) || isNaN(parseInt(val)) ) {
			alert("The Submitter's FHA Lender ID should be 10 digits.");
			ctl.value = '';
		}	
	} else {
		alert("This field is only used if the Submitter is a Lender.");
		ctl.value = "(n/a)";
	}
	Changed();
}

function Changed_FHA_Case()
{
	var ctl = document.getElementById('HUD_FHA_Case');
	var val = ctl.value;
	if (val > '') {
		val = val.toLowerCase();
		ctl.value = val;
		if (val == "pending") {
			ctl.value = "Pending";
		} else if (val.length == 10 && !(isNaN(parseInt(val))) ) {
			// it's OK
		} else {
			alert("The FHA Case Number must be a 10 digit number or 'Pending'.");
			ctl.value = '';
		}
	}
	Changed();
}

function HUD_Copy(type)
{
	if (type == undefined) {
		alert("No type provided.");
		return;
	}
	if (type == 'lender') {
		// no title in lender data
		document.getElementById('submitter_email').value =
			document.getElementById('spcl_lender_email').value;
		document.getElementById('submitter_company').value =
			document.getElementById('spcl_lender_name').value;
		document.getElementById('submitter_name').value =
			document.getElementById('spcl_lender_contact').value;
		document.getElementById('submitter_addr').value =
			document.getElementById('spcl_lender_addr').value;
		document.getElementById('submitter_phone').value =
			document.getElementById('spcl_lender_phone').value;
		document.getElementById('submitter_fax').value =
			document.getElementById('spcl_lender_fax').value;
		var csz = document.getElementById('spcl_lender_csz').value;	
		if (csz > '') {
			csz = csz.replace(",", "");
			var ary = csz.split(" ");
			if (ary.length > 2) {
				var num = ary.length;
				document.getElementById('submitter_zip').value = ary[num - 1];
				document.getElementById('submitter_state').value = ary[num - 2];
				var city = '';
				for (x=0; x<num-2; x++) {
					city = trim(city + " " + ary[x]);
				}
				document.getElementById('submitter_city').value = city;
			}
		} // end of csz > ''
		document.getElementById('submitter_FHA_ID').value =
			document.getElementById('lender_FAHC').value;
		
	} else {
		alert("Bad type.");
	}
	Changed();
}

function Changed_HUD_Section4()
{
	var ck = document.getElementById('HUD_Section4').checked;
	if (ck) {
		var fha = "<?php echo $ca_loan_FHA;?>";
		var id = "<?php echo $ca_loan_FHA_id;?>";
		if (fha == "Y") {
			var txt = "This project has an FHA ID";
			if (id > '') txt = txt + " (" + id + ")";
			txt = txt + ", so Section 4 does not apply.";
			alert(txt);
			document.getElementById('HUD_Section4').checked = false;
		}
	}
	Changed();
}

function ChangedSubmitType()
{
	var val = RadioGet(document.adiChangeOptions['submitter_type']);
	if (val == "Mortgagee") {
		document.getElementById('submitter_FHA_ID').disabled = false;
		HUD_Copy('lender');
	} else {
		document.getElementById('submitter_FHA_ID').value = "(n/a)";
		document.getElementById('submitter_FHA_ID').disabled = true;
	}
	Changed();
}

function Changed_Tax_ID()
{
	var ctl = document.getElementById('submitter_tax_ID');
	var val = trim(ctl.value);
	if (val > '') {
		var ary = val.split("-");
		if ( ary.length == 2 && ary[0].length == 2 && ary[1].length == 7
		 && !(isNaN(parseInt(ary[0]))) && !(isNaN(parseInt(ary[1]))) ) {
			// it's OK
		} else {
			alert("The Tax ID should be formatted '99-9999999'.");
			ctl.value = '';
		}
	}
	Changed();
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiChangeOptions);
	document.adiChangeOptions.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">

table {
	border-style: none;
	border-spacing: 0px;
}
td.grphead {
	color: rgb(#a00000);
	height: 25px;
	font-size: 115%;
	font-weight: bold;
	padding-top:20px;
	padding-bottom:6px;
}
select {
	font-family: serif;
	font-size: 100%;
}
p {
	padding: 0px;
	margin-top: 5px;
	margin-bottom: 0px;
}
</style>

</head>
<body>
<div class="container">

<form name="adiChangeOptions" action="adiChangeOptions.php" method="post">

<?php 
PageHeader('Order Options');
if ($err > '') { 
	trigger_error(str_replace("<br>", "\n", $err));		
	$err = '<br>' . $err . '<br><br>'
		. '<a href="javascript: window.location.replace(' 
		. "'adiMain.php'" .	')">Main Menu</a>';
	die($err);
} ?>

<table style="border-style:none; width:99%; margin-top:15px">
	<tr>
		<td style="text-align:left; padding-right:100px; vertical-align:top">
			<table style="border-style:none; vertical-align:top; margin-right:100px"><?php 
	if ($ord_status == "Delivered") { ?>
				<tr>
					<td style="padding-top:5px; color:red; font-weight:bold"><?php
		$paid = $ord_payment_received == 'Y';
		if ($paid) {
			$txt = "As this order has been delivered and paid, no changes can be made on this page. "
				. "If changes are needed,<br>you must change the status of the order to "
				. '"New" to make them.';
		} else {
			$txt = "As this order has been delivered but remains unpaid, the only changes that can "
				. "be made on this page are to the ";
			if ($ord_payment_method == "At Closing") $txt .= "Billing";
			elseif ($ord_payment_method == "Credit Card") $txt .= "Cardholder";
			else $txt .= "Payor";
			$txt .= "<br>Information. ";
			$txt .= "If other changes are needed, you must change the status of the order to "
			. '"New" to make them.';
		}
		if ($prod_buyer_info == "E") {
			$txt .= "<br>To change the Buyer Information, use the link on the Order Info page. ";
		}
		echo $txt;?>
					</td>
				</tr><?php
	} else { ?>
				<tr>
					<td style="font-size:110%">
						<b>Make needed changes and click the "Update" button at the bottom.<br>Click "Cancel" to abort any unsaved changes.</b>
					</td>
				</tr>				<tr>
					<td colspan="2" class="smallnote" style="padding-top:10px">
						Items marked with * are required.
					</td>
				</tr><?php
	} ?>         
			</table>
		</td>
        <td style="width:150px; text-align:right; vertical-align:top">
        	<table style="border-spacing:2px; float:right">
        		<tr>
        			<td style="text-align:left">
        				<a href="javascript: AskCancel()">Back</a>
        			</td>
        		</tr>
<?php
// No changes to home or report type for updates.
				if (strlen($ord_update_for) == 0) { ?>
            	<tr id="ChangeHomeLink">
            		<td style="text-align:left">
            			<a href="javascript: ChangeHome()">Change Home</a>
            		</td>
            	</tr>            	
        		<tr id="ChangeReportTypeLink">
        			<td style="text-align:left">
        				<a href="javascript: ChangeReport()">Change Report Type</a>
        			</td>
        		</tr><?php
        		} ?>
        		
        		<tr>
        			<td style="text-align:left">
        				<a href="javascript: AskCancel('main')">Main Menu</a>
        			</td>
        		</tr>
   			</table>
        </td>
    </tr>   
    
    <tr><td id="ajaxData" colspan="2" style="display:none">&nbsp;</td></tr> 
</table>

<input type="hidden" name="action" 			id="action" 		
	value="<?php echo $action;?>" />
<input type="hidden" name="changed"			id="changed" 		
	value="<?php echo $changed;?>" />
<input type="hidden" name="alreadyCharged"  id="alreadyCharged" 
	value="<?php echo $alreadyCharged;?>" />
<input type="hidden" name="alreadyBilled" 	id="alreadyBilled" 	
	value="<?php echo $alreadyBilled;?>" />
	
<input type="hidden" name="orig_ship_method" id="orig_ship_method" value="<?php echo $orig_ship_method;?>" />
<input type="hidden" name="orig_payor_email" id="orig_payor_email" value="<?php echo $orig_payor_email;?>" />
<input type="hidden" name="orig_payor_name"  id="orig_payor_name"  value="<?php echo $orig_payor_name;?>" />

<input type="hidden" name="blocked_cc_rqstr" id="blocked_cc_rqstr"  value="<?php echo $blocked_cc_rqstr;?>" />
<input type="hidden" name="blocked_cc_payor" id="blocked_cc_payor"  value="<?php echo $blocked_cc_payor;?>" />
<input type="hidden" name="blocked_esc_rqstr" id="blocked_esc_rqstr" value="<?php echo $blocked_esc_rqstr;?>" />
<input type="hidden" name="blocked_esc_payor" id="blocked_esc_payor" value="<?php echo $blocked_esc_payor;?>" />

<input type="hidden" name="bad_emails_in"		id="bad_emails_in"			
	value="<?php echo $bad_emails_in;?>" />
<input type="hidden" name="bad_emails_days"		id="bad_emails_days"	
	value="<?php echo $bad_emails_days;?>" />
<input type="hidden" name="bad_emails_msg"		id="bad_emails_msg"	
	value="<?php echo $bad_emails_msg;?>" />

<input type="hidden" name="ord_id" 				id="ord_id" 			
	value="<?php echo $ord_id;?>" />
<input type="hidden" name="ord_number"			id="ord_number" 		
	value="<?php echo $ord_number;?>" />
<input type="hidden" name="ord_entered_by"		id="ord_entered_by"		
	value="<?php echo $ord_entered_by;?>" />
<input type="hidden" name="ord_ca" 				id="ord_ca" 			
	value="<?php echo $ord_ca;?>" />
<input type="hidden" name="ord_cam"				id="ord_cam" 			
	value="<?php echo $ord_cam;?>" />
<input type="hidden" name="ord_defaults_loaded"	id="ord_defaults_loaded"
	value="<?php echo $ord_defaults_loaded;?>" />
	
<input type="hidden" name="ord_rqstr_id" 		id="ord_rqstr_id"		
	value="<?php echo $ord_rqstr_id;?>" />
	
<input type="hidden" name="ord_status"	 		id="ord_status"			
	value="<?php echo $ord_status;?>" />
<input type="hidden" name="ord_status_next" 	id="ord_status_next"	
	value="<?php echo $ord_status_next;?>" />
<input type="hidden" name="ord_cc_charge" 		id="ord_cc_charge"		
	value="<?php echo $ord_cc_charge;?>" />
<input type="hidden" name="ord_cc_hold" 		id="ord_cc_hold"		
	value="<?php echo $ord_cc_hold;?>" />
<input type="hidden" name="ord_cc_last4" 		id="ord_cc_last4"		
	value="<?php echo $ord_cc_last4;?>" />
<input type="hidden" name="ord_ck_number" 		id="ord_ck_number"		
	value="<?php echo $ord_ck_number;?>" />
<input type="hidden" name="ord_home_acct" 		id="ord_home_acct" 		value="<?php echo $ord_home_acct;?>" />
<input type="hidden" name="ord_home_owner" 		id="ord_home_owner" 	value="<?php echo $ord_home_owner;?>" />
<input type="hidden" name="ord_home_house" 		id="ord_home_house" 	value="<?php echo $ord_home_house;?>" />
<input type="hidden" name="ord_home_street" 	id="ord_home_street" 	value="<?php echo $ord_home_street;?>" />
<input type="hidden" name="ord_home_unit" 		id="ord_home_unit" 		value="<?php echo $ord_home_unit;?>" />
<input type="hidden" name="ord_home_city" 		id="ord_home_city" 		value="<?php echo $ord_home_city;?>" />
<input type="hidden" name="ord_home_state" 		id="ord_home_state" 	value="<?php echo $ord_home_state;?>" />
<input type="hidden" name="ord_home_zip" 		id="ord_home_zip" 		value="<?php echo $ord_home_zip;?>" />
<input type="hidden" name="ord_home_county"		id="ord_home_county"	value="<?php echo $ord_home_county;?>" />
<input type="hidden" name="ord_report_type"		id="ord_report_type"	value="<?php echo $ord_report_type;?>" />
<input type="hidden" name="ord_report_form"		id="ord_report_form"	value="<?php echo $ord_report_form;?>" />
<input type="hidden" name="ord_report_pages"	id="ord_report_pages"	value="<?php echo $ord_report_pages;?>" />
<input type="hidden" name="ord_adden_id" 		id="ord_adden_id" 		value="<?php echo $ord_adden_id;?>" />
<input type="hidden" name="ord_misc_id" 		id="ord_misc_id" 		value="<?php echo $ord_misc_id;?>" />
<input type="hidden" name="ord_home_blocked" 	id="ord_home_blocked" 	value="<?php echo $ord_home_blocked;?>" />
<input type="hidden" name="ord_update_for" 		id="ord_update_for" 	value="<?php echo $ord_update_for;?>" />
<input type="hidden" name="ord_inspect_id"		id="ord_inspect_id"		value="<?php echo $ord_inspect_id;?>" />

<input type="hidden" name="ord_fee_paid"		id="ord_fee_paid"		
	value="<?php echo $ord_fee_paid;?>" />
<input type="hidden" name="ord_fee_balance_due"	id="ord_fee_balance_due"		
	value="<?php echo $ord_fee_balance_due;?>" />
<input type="hidden" name="ord_payment_received"id="ord_payment_received"
	value="<?php echo $ord_payment_received;?>" />
	
<input type="hidden" name="ord_entered_time" 	id="ord_entered_time" 	
	value="<?php if (GoodDate($ord_entered_time)) 
	echo date('Y-m-d H:i:s', strtotime($ord_entered_time));?>" />

<input type="hidden" name="ord_payment_time" 	id="ord_payment_time" 	
	value="<?php if (GoodDate($ord_payment_time)) 
	echo date('Y-m-d H:i:s', strtotime($ord_payment_time));?>" />

<input type="hidden" name="ord_3rd_party_ship" 	id="ord_3rd_party_ship"
	value="<?php echo $ord_3rd_party_ship;?>" />
	
<input type="hidden" name="ord_delivered_time" 	id="ord_delivered_time" 	
	value="<?php if (GoodDate($ord_delivered_time)) 
	echo date('Y-m-d H:i:s', strtotime($ord_delivered_time));?>" />

<input type="hidden" name="rqstr_type" 			id="rqstr_type"
	value="<?php echo $rqstr_type;?>" />
<input type="hidden" name="rqstr_relationship"	id="rqstr_relationship"
	value="<?php echo $rqstr_relationship;?>" />
<input type="hidden" name="rqstr_status"		id="rqstr_status"
	value="<?php echo $rqstr_status;?>" />
<input type="hidden" name="rqstr_extra" 		id="rqstr_extra"
	value="<?php echo $rqstr_extra;?>" />
<input type="hidden" name="rqstr_address" 		id="rqstr_address"
	value="<?php echo $rqstr_address;?>" />
<input type="hidden" name="rqstr_city" 			id="rqstr_city"
	value="<?php echo $rqstr_city;?>" />
<input type="hidden" name="rqstr_state" 		id="rqstr_state"
	value="<?php echo $rqstr_state;?>" />
<input type="hidden" name="rqstr_zip" 			id="rqstr_zip"
	value="<?php echo $rqstr_zip;?>" />
	
<input type="hidden" name="prod_buyer_info" 		id="prod_buyer_info" 
	value="<?php echo $prod_buyer_info;?>" />
<input type="hidden" name="prod_buyer_agent_allow"	id="prod_buyer_agent_allow" 
	value="<?php echo $prod_buyer_agent_allow;?>" />
<input type="hidden" name="prod_closing_date"		id="prod_closing_date" 
	value="<?php echo $prod_closing_date;?>" />
<input type="hidden" name="prod_escrow_number"		id="prod_escrow_number" 
	value="<?php echo $prod_escrow_number;?>" />
<input type="hidden" name="prod_FPO_payment_methods"id="prod_FPO_payment_methods" 
	value="<?php echo $prod_FPO_payment_methods;?>" />
<input type="hidden" name="prod_inspections_enable" id="prod_inspections_enable" 
	value="<?php echo $prod_inspections_enable;?>" />
<input type="hidden" name="prod_seller_info"		id="prod_seller_info" 
	value="<?php echo $prod_seller_info;?>" />
<input type="hidden" name="prod_hardcopy_offer"		id="prod_hardcopy_offer" 
	value="<?php echo $prod_hardcopy_offer;?>" />
<input type="hidden" name="prod_rush_offer"			id="prod_rush_offer" 
	value="<?php echo $prod_rush_offer;?>" />

<input type="hidden" name="lenderChanged" 			id="lenderChanged"
	value="<?php echo $lenderChanged;?>" />
	
<input type="hidden" name="uploads_pages" 			id="uploads_pages" 
	value="<?php echo $uploads_pages;?>" />
<input type="hidden" name="uploads_bank" 			id="uploads_bank" 
	value="<?php echo $uploads_bank;?>" />

<input type="hidden" name="orig_inspect" 			id="orig_inspect" 
	value="<?php echo $orig_inspect;?>" />
	
<input type="hidden" name="HUD_id" id="HUD_id" value="<?php echo $HUD_id;?>" />
<input type="hidden" name="HUD_Section4" id="HUD_Section4" value="<?php echo $HUD_Section4;?>" />

<table style="width:99%">
    <tr><td class="grphead" colspan="2" style="padding-top:15px">Report Information</td></tr>
    <tr>
    	<td>
        	<table style="float:left">
                <tr>
                    <td style="height:24px; width: 5px;">&nbsp;</td>
                    <td>Order Number:</td>
                    <td><b><?php echo $ord_number;?></b></td>
                </tr>
                <tr>
                    <td style="height:24px; text-align:right; width: 5px;">&nbsp;</td>
                    <td>Report Type:</td>
                    <td id="reportNameCol" style="font-weight:bold">
                    	<?php echo $report_name;?>
                    </td>
                    <td id="reportListCol">
                        <select name="ord_prod_id" id="ord_prod_id" 
                        	onchange="ChangedReportType()" ><?php
                        	if ($ord_prod_id == -1) { ?>
                        		<option value="-1" selected>(Select)</option><?php
                        	}
                        	foreach($aryProducts as $id => $ary) {
                        		echo '<option value=' . $ary['prod_id'];
                        		if ($ary['prod_id'] == $ord_prod_id) echo ' selected';
                        		echo '>' . $ary['prod_display_name'];
                        		if ($ary['prod_adden_id'] > -1) echo ' with Addendum';
                        		echo '</option>';
                            } ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td style="width:5px; height:24px">&nbsp;</td>
                    <td>Association:</td>
                    <td id="caName"><b><?php echo $assnname;?></b></td>
                </tr>
          	<?php      
				if ($snusercam == 0) { ?>
            	<tr id="CAMRow">
                	<td style="height:24px; width: 5px;">&nbsp;</td>
                    <td>Managed By:</td>
			        <td><b><?php echo $camname;?></b></td>
                </tr><?php
			} ?>

                <tr>
                    <td style="height:24px; text-align:right; vertical-align:bottom; width: 5px;">
                    	&nbsp;
                    </td>
                    <td style="vertical-align:bottom">Home Address:</td>
                    <td id="homeAddrCol" style="vertical-align:bottom">
                    	<b><?php echo $home_address;?></b>
                    </td>
                    <td id="homeListCol" style="vertical-align:bottom">
                        <select name="ord_home" id="ord_home"  
                        	onchange="ChangedHome(this.value)"><?php
                        	
							if ($ord_home == -1) {
								echo '<option value="-1" selected>(Select)</option>';
							}
							foreach($aryHomes as $i => $ary) {
								if ($ary['home_house'] > "" || $ary['home_street'] > "" ||
									 $ary['home_unit'] > "") {
									$address 
										= trim($ary['home_house'] . " " . $ary['home_street']);
									if ($ary['home_unit'] > "") {
										$address .= " # " . $ary['home_unit'];
									}
								} else {
									$address = $ary['home_parcel_text'];
								}
								$address = trim($address);
								if (!$address > '') $address = "(missing)";
								
                        		echo '<option value=' . $ary['home_id'] . '';
                        		if ($ary['home_id'] == $ord_home) echo ' selected';
                        		echo '>' . $address . '</option>';
                            } ?>
                        </select>
                    </td>
    			</tr> 
                
                <tr>
                	<td colspan="2" style="height:24px">&nbsp;</td>
                	<td id="homeCSZCol" style="vertical-align:top; font-weight:bold">
                		<?php echo $home_csz;?>
                	</td>
                </tr>
                <tr id="homeBlockedRow">
                	<td style="width: 5px">&nbsp;</td>
                	<td colspan="2" class="smallnote" style="color:red">
                		<b><i>This home is currently blocked from public ordering.</i></b>
                	</td>
                </tr>
                <tr id="homeOwnerRow">
                    <td style="height:24px; width: 5px;">&nbsp;</td>
                    <td style="padding-right:5px">Current Owner(s):</td>
                    <td id="homeOwnerCol" style="font-weight:bold">homeOwnerCol</td>
                </tr>
                <tr>
                    <td style="height:24px; width: 5px;">&nbsp;</td>
                    <td>Account Number:</td>
                    <td id="homeAcctCol" style="font-weight:bold">
                    	<?php echo $ord_home_acct;?>
                    </td>
                </tr>
                
                <tr>
                    <td style="height:24px; text-align:right; width: 5px;">&nbsp;</td>
                    <td>Order Status:</td>
                    <td<?php 
                    	if ($ord_status == 'On Hold') echo ' class="warning"';
                    	else echo ' style="font-weight:bold"'; ?>>
                    	<?php echo $ord_status;?>
                    </td>
                </tr>
			</table>
        </td>
	</tr>
</table>

<table id="rqstrTbl">
	<tr>
    	<td class="grphead" colspan="4">Requestor Information</td>
    </tr>

	<tr>
		<td>&nbsp;</td>
		<td colspan="3" id="rqstrMsg" class="smallnote" style="padding-bottom:6px"><?php
			if ($ord_rqstr_id == -1) { ?>
				The person shown as the requestor is not a registered user. You may edit it here.<?php
			} elseif ($rqstr_type == "Public User") { ?>
				You cannot edit the Requestor's information on this page. If it has changed, follow 
				the instructions on the Order Information page.<?php
			} elseif ($rqstr_relationship == "Client" || $rqstr_type == "System Admin") { ?>
				This order was not entered by the customer. Please be sure that what is shown is accurate.<?php
			} elseif ($rqstr_type == "Unknown") {
				// don't do anything
			} else { ?>
				(You cannot edit the Requstor Information.)<?php
			} ?>
		</td>
	</tr>

    <tr>
    	<td id="rqstrNameReqd" style="width:10px; text-align:right">&nbsp;</td>
        <td style="width:120px">Name:</td>
        <td id="rqstrNameTxtCol">
        	<?php echo $ord_rqstr_name;?>
        </td>
        <td id="rqstrNameDataCol">
        	<input type="text" name="ord_rqstr_name" id="ord_rqstr_name"
        		size="36" value="<?php echo $ord_rqstr_name;?>" 
				onchange="Changed()"/>
        </td>
    </tr>
    <tr<?php if (strlen($ord_rqstr_company) == 0 && $ord_rqstr_id > 0) echo ' style="display:none"';?>>
    	<td>&nbsp;</td>
    	<td>Company:</td>
        <td id="rqstrCompTxtCol">
        	<?php echo $ord_rqstr_company;?>
        </td>
        <td id="rqstrCompDataCol">
        	<input type="text" name="ord_rqstr_company" id="ord_rqstr_company"
            	size="36" value="<?php echo $ord_rqstr_company;?>" 
				onchange="Changed()" />
        </td>
    </tr>
    <tr>
    	<td id="rqstrPhoneReqd" style="text-align:right">&nbsp;</td>
    	<td>Phone:</td>
        <td id="rqstrPhoneTxtCol">
        	<?php echo $ord_rqstr_phone;?>
        </td>
        <td id="rqstrPhoneDataCol">
        	<input type="text" name="ord_rqstr_phone" id="ord_rqstr_phone"
        		size="36" value="<?php echo $ord_rqstr_phone;?>" 
        		onchange="ChangedPhone('ord_rqstr_phone')" />
        </td>
    </tr>
    <tr>
    	<td id="rqstrEmailReqd" style="width:10px; text-align:right">&nbsp;</td>
        <td style="width:100px">Email:</td>
        <td id="rqstrEmailTxtCol"><?php 
        	if (strlen($ord_rqstr_email) > 0) {
        		echo $ord_rqstr_email;
        	} else {
        		echo '<span style="color:red"><b>Bad! Correct by editing the Requestor'
        			. "'s " . 'User info.</b></span>';
        	} ?>
        </td>
        <td id="rqstrEmailDataCol">
        	<input type="text" name="ord_rqstr_email" id="ord_rqstr_email"
        		size="36" value="<?php echo $ord_rqstr_email;?>" 
        		onchange="ChangedEmail('ord_rqstr_email')" />
        </td>
    </tr><?php
if ($blocked_cc_rqstr != 'N') { ?>
	<tr>
		<td>&nbsp;</td>
		<td colspan="3" class="smallnote" style="color:red">
			This requestor may not pay by credit card.
		</td>
	</tr><?php
}
if ($blocked_esc_rqstr != 'N') { ?>
	<tr>
		<td>&nbsp;</td>
		<td colspan="3" class="smallnote" style="color:red">
			This requestor may not pay at closing.
		</td>
	</tr><?php
} ?>
    
</table>

<table id="lenderTbl">
    <tr>
    	<td class="grphead" colspan="3">Lender Report Information</td>
    </tr>
    <tr>
        <td style="width:10px">&nbsp;</td>
        <td style="width:150px">Bank / Form:</td>
        <td>
            <select name="ord_lender_id" id="ord_lender_id" 
            	onchange="ChangedLenderForm()"><?php
 			// Array is (id, name, form, additional pages).
			// As of Dec 2014, only automated forms are selected by the query that
			//	is used to build the array.  Standard and Manual are added by PHP
			//	when it is created.
			foreach($aryLender as $key=>$ary) {
				
				echo '<option value=' . $ary['lender_id'];
				if ($ary['lender_id'] == $ord_lender_id) echo ' selected';
				echo '>';
				echo $ary['lender_name'];
				if ($ary['lender_form'] > "") echo " - " . $ary['lender_form'];
				if ($ord_cam == 999 || $ut == "System Admin") 
					echo " (" . $ary['lender_id'] . ")";
				echo '</option>';
				if (($cam_lender_manual == 0 && $ary['lender_id'] == -1)
				||	($cam_lender_manual > 0 && $ary['lender_id'] == 0)) { 
					echo '<optgroup label="Automated Forms:">';
				}
			}
			echo '</optgroup>';?> 
            </select>
		</td>
    </tr>
    <tr id="lenderMsgRow">
        <td style="width:10px">&nbsp;</td>
    	<td id="lenderMsgCol" colspan="2" class="smallnote">
    		(lenderMsgCol)
    	</td>
   	</tr>
</table>

<table id="lenderInfo" style="padding-top:10px">
	<tr>
    	<td style="width:10px; text-align:right">&nbsp;</td>
    	<td colspan="2" class="smallnote" style="padding-bottom:2px">
    		This info is needed for Custom Lender Forms.<?php 
    			if ($ord_lender_id != 115) echo " The fax number is optional.";?>
    	</td>
	</tr>
    <tr>
    	<td style="width:10px; text-align:right">&nbsp;</td>
    	<td style="width: 150px">Lender Email:</td>
    	<td>
			<input type="text" name="spcl_lender_email" id="spcl_lender_email" size="36" 
            	onchange="ChangedEmail('spcl_lender_email')" 
            	value="<?php echo $spcl_lender_email;?>" /><?php
            if ($rqstr_relationship == "Lender") { ?>
	            <span id="rqstr2lender" style="padding-left:15px; font-size:80%">
	            	<a href="javascript: CopyRqstrToLender()">Copy Requestor Info</a>
	            </span><?php
	        } ?>
		</td>
    </tr>
    <tr>
    	<td style="width:10px; text-align:right">&nbsp;</td>
    	<td>Lender Name:</td>
    	<td>
			<input type="text" name="spcl_lender_name" id="spcl_lender_name" size="36"
				autocomplete="nope"	onchange="ChangedText('spcl_lender_name')" 
				value="<?php echo $spcl_lender_name;?>" />
		</td>
    </tr>
    <tr>
    	<td style="width:10px; text-align:right">&nbsp;</td>
    	<td>Contact Name:</td>
    	<td>
			<input type="text" name="spcl_lender_contact" id="spcl_lender_contact" size="36" 
            	autocomplete="nope" onchange="ChangedText('spcl_lender_contact')" 
            	value="<?php echo $spcl_lender_contact;?>" />
		</td>
    </tr>
    <tr>
    	<td style="width:10px; text-align:right">&nbsp;</td>
    	<td>Address:</td>
    	<td>
			<input type="text" name="spcl_lender_addr" id="spcl_lender_addr" size="36" 
            	autocomplete="nope" onchange="ChangedText('spcl_lender_addr')" 
            	value="<?php echo $spcl_lender_addr;?>" />
		</td>
    </tr>
    <tr>
    	<td style="width:10px; text-align:right">&nbsp;</td>
    	<td>City/State/Zip:</td>
    	<td>
			<input type="text" name="spcl_lender_csz" id="spcl_lender_csz" size="36" 
            	autocomplete="nope" onchange="ChangedText('spcl_lender_csz')" 
            	value="<?php echo $spcl_lender_csz;?>" />
		</td>
    </tr>
    <tr>
    	<td style="width:10px; text-align:right">&nbsp;</td>
    	<td>Phone:</td>
    	<td>
			<input type="text" name="spcl_lender_phone" id="spcl_lender_phone" size="20" 
            	autocomplete="nope" onchange="ChangedPhone('spcl_lender_phone')" 
            	value="<?php echo $spcl_lender_phone;?>" />
		</td>
    </tr>
    <tr>
    	<td style="width:10px; text-align:right">&nbsp;</td>
    	<td>Fax:</td>
    	<td>
			<input type="text" name="spcl_lender_fax" id="spcl_lender_fax" size="20" 
            	autocomplete="nope" onchange="ChangedPhone('spcl_lender_fax')" 
            	value="<?php echo $spcl_lender_fax;?>" />
		</td>
    </tr>
	<tr id="FAHC_Row" style="display:none">
    	<td style="width:10px; text-align:right">&nbsp;</td>
		<td>FHA ID Number:</td>
		<td>
			<input type="text" name="lender_FAHC" id="lender_FAHC" 
				size="16" value="<?php echo $lender_FAHC;?>"
				autocomplete="nope" onchange="Changed_FAHC()" />
			<span class="smallnote" style="padding-left:25px">
				(10 digits.)
			</span>
		</td>
	</tr>
</table>

<table id="HUD_9991">
	<tr>
		<td colspan="4" class="grphead">
			Additional Information for HUD 9991
		</td>
	</tr>
	<tr>
		<td style="width:10px">&nbsp;</td>
		<td colspan="2" style="padding-bottom:5px; padding-right:10px">
			What type of Approval is being sought?
		</td>
		<td id="approvalRadios">
			<input type="radio" name="approval_type" id="approval_type" value="L"
				onclick="ChangedApprovalType()"
				<?php if ($approval_type == 'L') echo ' checked ';?>>Loan Level&emsp;
			<input type="radio" name="approval_type" id="approval_type" value="S"
				onclick="ChangedApprovalType()"
				<?php if ($approval_type == 'S') echo ' checked ';?>>Single-Unit&nbsp;
		</td>
	</tr>
	
	<tr>
		<td style="width:10px">&nbsp;</td>
		<td style="padding-right:5px">
			<span style="color:red; padding-right:1px"></span>
			FHA Case Number:
		</td>
		<td style="padding-right:10px">
			<input type="text" name="HUD_FHA_Case" id="HUD_FHA_Case"
				value="<?php echo $HUD_FHA_Case;?>" 
				autocomplete="nope" onchange="Changed_FHA_Case()" />
		</td>
    	<td class="smallnote" style="padding-left:7px">
    		10-digit number unique to each loan. Enter "Pending" if not yet assigned.
    	</td>
	</tr>
</table>

<table id="HUD_9992">
	<tr>
		<td colspan="5" class="grphead">
			Additional Information for HUD 9992
		</td>
	</tr>
	<tr>
		<td style="width:10px">&nbsp;</td>
		<td style="padding-bottom:5px">Review Type:</td>
		<td style="padding-left:10px; padding-bottom:5px">
			<input type="radio" name="HUD_Review" id="HUD_Review" value="Full"
				<?php if ($HUD_Review == "Full") echo ' checked';?> />
			Full Review
		</td>
		<td style="padding-left:10px; padding-bottom:5px">
			<input type="radio" name="HUD_Review" id="HUD_Review"
				value="Recertification"
				<?php if ($HUD_Review == "Recertification") echo ' checked';?> />
			Recertification Review
		</td>
		<td colspan="2" style="text-align:left; padding-left:10px; padding-bottom:5px">
			<input type="radio" name="HUD_Review" id="HUD_Review" value="Phasing"
				<?php if ($HUD_Review == "Full") echo ' checked';?> />
			Phasing Review
		</td>
	</tr>
	<tr>
		<td style="width:10px">&nbsp;</td>
		<td>Approval Process:</td>
		<td style="padding-left:10px">
			<input type="radio" name="HUD_Approval" id="HUD_Approval"
				value="DELRAP"
				<?php if ($HUD_Approval == "DELRAP") echo ' checked';?> />
			DELRAP
		<td colspan="3" style="padding-left:10px">
			<input type="radio" name="HUD_Approval" id="HUD_Approval" value="HRAP"
				<?php if ($HUD_Approval == "HRAP") echo ' checked';?> />
				HRAP<?php if ($ca_loan_ineligible6 == 'Y') { ?>
				<span class="smallnote" style="padding-left:20px">
					This project has manufactured homes, so HRAP is required.
				</span><?php
				} ?>
		</td>
	</tr>
	<tr>
		<td style="width:10px">&nbsp;</td>
		<td colspan="5" class="adiblue" style="padding-top:10px">
			<b>Submitter Information as it should appear in Section 1 of the HUD-9992 form:</b>
		</td>
	</tr>
	<tr>
		<td style="width:10px">&nbsp;</td>
		<td colspan="5">
			<table style="margin-left:10px; width:100%">
				<tr>
					<td colspan="2" class="smallnote">
						Note that it's possible that the Submitter may not be the Lender. You should verify any changes you make with the Requestor.
					</td>
				</tr>
				<tr>
					<td style="padding-top:3px; vertical-align:top">Type:</td>
					<td>
						<table style="margin-bottom:10px">
							<tr>
								<td style="padding-right:15px; vertical-align:top"><?php
									foreach($submitterTypesLeft as $i => $v) {
										echo '<input type="radio" name="submitter_type" id="submitter_type" '
											. 'value="' . $v[0] . '" onclick="ChangedSubmitType()"';
										if ($submitter_type == $v[0]) echo ' checked';
										echo ' />' . $v[1];
										if ($i < 3) echo '&emsp;<br>'; 
									} // end left foreach ?>
								</td>
								<td style="padding-right:15px; vertical-align:top"><?php
									foreach($submitterTypesMiddle as $i => $v) {
										echo '<input type="radio" name="submitter_type" id="submitter_type" '
											. 'value="' . $v[0] . '" onclick="ChangedSubmitType()"';
										if ($submitter_type == $v[0]) echo ' checked';
										echo ' />' . $v[1];
										if ($i < 3) echo '&emsp;<br>'; 
									} // end left foreach ?>
								</td>
								<td style="vertical-align:top"><?php
									foreach($submitterTypesRight as $i => $v) {
										echo '<input type="radio" name="submitter_type" id="submitter_type" '
											. 'value="' . $v[0] . '" onclick="ChangedSubmitType()"';
										if ($submitter_type == $v[0]) echo ' checked';
										echo ' />' . $v[1];
										if ($i < 3) echo '&emsp;<br>'; 
									} // end right foreach ?>
								</td>
							</tr>
						</table>
					</td>
				</tr>
				<tr>
					<td>Email:</td>
					<td>
						<input type="text" name="submitter_email" id="submitter_email" 
							size="35" value="<?php echo $submitter_email;?>"
							onchange="ChangedEmail('submitter_email')" />
					</td>
				</tr>
				<tr>
					<td>Contact:</td>
					<td>
						<input type="text" name="submitter_name" id="submitter_name" 
							size="30" value="<?php echo $submitter_name;?>" 
							autocomplete="nope" onchange="ChangedText('submitter_name')" />
					</td>
				</tr>
				<tr>
					<td>Title:</td>
					<td>
						<input type="text" name="submitter_title" id="submitter_title" 
							size="30" value="<?php echo $submitter_title;?>" 
							autocomplete="nope" onchange="ChangedText('submitter_title')" />
					</td>
				</tr>
				<tr>
					<td>Company:</td>
					<td>
						<input type="text" name="submitter_company" id="submitter_company" 
							size="35" value="<?php echo $submitter_company;?>"
							autocomplete="nope" onchange="ChangedText('submitter_company')" />
					</td>
				</tr>
				<tr>
					<td>Address:</td>
					<td>
						<input type="text" name="submitter_addr" id="submitter_addr" 
							size="35" value="<?php echo $submitter_addr;?>"
							autocomplete="nope" onchange="ChangedText('submitter_addr')" />
					</td>
				</tr>
				<tr>
					<td style="padding-right:3px">City/State/Zip:</td>
					<td>
						<input type="text" name="submitter_city" id="submitter_city" 
							size="20" value="<?php echo $submitter_city;?>" 
							autocomplete="nope" onchange="ChangedText('submitter_city')" />&nbsp;
							
			       	  	<select name="submitter_state" id="submitter_state">
			    			<?php StatesList2 ($submitter_state); ?>
						</select>&ensp;
							
						<input type="text" name="submitter_zip" id="submitter_zip" 
							autocomplete="nope" size="9" value="<?php echo $submitter_zip;?>" />
					</td>
				</tr>
				<tr>
					<td>Phone:</td>
					<td>
						<input type="text" name="submitter_phone" id="submitter_phone" 
							value="<?php echo $submitter_phone;?>" 
							autocomplete="nope" onchange="ChangedPhone('submitter_phone')" />
					</td>
				</tr>
				<tr>
					<td>Fax:</td>
					<td>
						<input type="text" name="submitter_fax" id="submitter_fax" 
							value="<?php echo $submitter_fax;?>" 
							autocomplete="nope" onchange="ChangedPhone('submitter_fax')" />
					</td>
				</tr>
				<tr>
					<td>Tax ID:</td>
					<td>
						<input type="text" name="submitter_tax_ID" id="submitter_tax_ID" 
							value="<?php echo $submitter_tax_ID;?>"
							autocomplete="nope" onchange="Changed_Tax_ID()" />
					</td>
				</tr>
				<tr>
					<td>FHA ID:</td>
					<td>
						<input type="text" name="submitter_FHA_ID" id="submitter_FHA_ID" 
							value="<?php echo $submitter_FHA_ID;?>" 
							autocomplete="nope" onchange="Changed_FHA_ID()"/>
					</td>
				</tr>
			</table>
		</td>
	</tr>	
</table>

<table id="miscTbl">
	<tr>
		<td class="grphead" colspan="3">Special Documents for Just this Order</td>
	</tr>

    <tr>
    	<td style="width:10px"></td>
        <td id="miscNameTitle" style="width:120px"><?php
        	if ($ord_misc_id > -1) echo 'Name';
			else echo '(None)'; ?>
        </td>
        <td id="miscName" style="width:400px"><?php
			if ($ord_misc_id > -1) { 
				echo $misc_name; 
			} elseif ($ord_status != "Delivered") { ?>
				<span class="smallnote">
					Use the link on the Order Info page to add a Special Document.
				</span><?php
			} ?>
        </td>
    </tr>
	
	<tr id="miscDescRow1">
    	<td>&nbsp;</td>
        <td>Description</td>
        <td><?php echo $misc_desc;?></td>
    </tr>

</table>

<table id="inspTbl">
    <tr>
    	<td class="grphead" colspan="2">On-Site Covenant Inspection</td>
    </tr>
    <tr id="inspMsgRow">
    	<td style="width:10px">&nbsp;</td>
    	<td id="inspMsgCol" class="smallnote">&nbsp;</td>
    </tr>
    <tr>
        <td style="width:10px; height:30px">&nbsp;</td>
        <td><input type="checkbox" name="ord_inspect" id="ord_inspect" onclick="ChangedInsp()" <?php
			if ($ord_inspect == "Y" || $ord_inspect == "I") echo 'checked ';?>/>&nbsp;
				Perform an on-site covenant inspection as part of this order.
    </tr>
</table>

<table id="closingTbl">
	<tr><td class="grphead" colspan="5">Closing Information</td></tr>
    <tr id="xferRow">
    	<td style="width:10px; height:30px; text-align:right">*</td>
    	<td colspan="4">
    		Is this report for a transfer of ownership or for a refi/payoff?&nbsp;&nbsp;
        	<input type="radio" name="ord_transfer" id="ord_transfer" value="Y"<?php 
        		if ($ord_transfer != "N") echo ' checked';?> onclick="BuyerRefi('Y')" />Transfer
            
        	<input type="radio" name="ord_transfer" id="ord_transfer" value="N"<?php 
        		if ($ord_transfer == "N") echo ' checked';?> onclick="BuyerRefi('N')" />Refi/Payoff
        </td>
    </tr>
    <tr>
        <td id="closingDateCol1" style="width:10px; text-align:right; padding-top:2px">
        	&nbsp;
        </td>
        <td id="closingDateCol2" style="padding-top:2px">Anticipated Closing Date:&nbsp;
			<input type="text" name="ord_closing_date" id="ord_closing_date" size="11" 
            	onchange="ChangedClosingDate()" value="<?php 
				if (GoodDate($ord_closing_date)) {
					echo date('M j, Y', strtotime($ord_closing_date)); 
				} ?>" />			
        </td>
        <td id="closingSpacerCol" style="width:10px; float:left">&nbsp;</td>
    	<td id="loanNumCol1" style="width:6px; text-align:center; float:left; padding-top:2px">
    		&nbsp;
    	</td>
    	<td id="loanNumCol2" style="padding-top:2px"><?php
    		if ($ord_report_type == "Escrow") echo "Escrow Number:";
    		elseif ($ord_report_type == "Lender") echo "Loan Number:";
    		else echo "File/Closing Number:"; ?>&nbsp;
            <input type="text" name="ord_escrow_num" id="ord_escrow_num" size="12"
             onchange="ChangedLoanNum()" value="<?php echo $ord_escrow_num;?>" />
		</td>
    </tr>
<?php 
    if ($prod_closing_date == "R" && $ord_transfer == "Y" && $ord_status != "Delivered") { ?>
	<tr>
		<td>&nbsp;</td>
		<td colspan="3">
			(If there is not yet an accepted offer, click <a href="javascript: NoClosingDate()">here</a>.)
		</td>
	</tr>
<?php
	} ?>
</table>

<table id="buyerTbl">
    <tr>
    	<td colspan="2" class="grphead" colspan="3" style="vertical-align:bottom"><?php
    		if ($ord_report_type == "Lender") echo "Borrower(s)";
    		else echo "Buyer(s)";?>
    	</td>
    	<td id="buyerchangemsg" class="smallnote" style="padding-bottom:5px; vertical-align:bottom"><?php
    		if ($ord_report_type == "Lender") echo "The Borrower(s) ";
    		else echo "The Buyer(s) ";?>information is edited via the link on the Order Info page.
    	</td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
        <td style="width:120px">Name(s):</td>
    	<td><?php 
    		if (strlen($ord_buyer_name) == 0 && $prod_buyer_info != "N" && $prod_buyer_info != "Y") {
    			echo '<span style="color:red">* Required but missing.</span>';
    		} else {
    			echo $ord_buyer_name;
    		} ?>
			<input type="hidden" name="ord_buyer_name" id="ord_buyer_name"
            	value="<?php echo $ord_buyer_name;?>" />
        </td>
    </tr>
    <tr id="buyerEmailRow">
    	<td>&nbsp;</td>
        <td>Email:</td>
        <td><?php
    		if (strlen($ord_buyer_email) == 0 && $prod_buyer_info != "N" 
    		 && $prod_buyer_info != "Y" && $prod_buyer_info != "R") {
    			echo '<span style="color:red">* Required but missing.</span>';
    		} else {
    			echo $ord_buyer_email;
    		} ?>
			<input type="hidden" name="ord_buyer_email" id="ord_buyer_email" 
				value="<?php echo $ord_buyer_email;?>" />
        </td>
    </tr>
    <tr id="buyerPhoneRow">
    	<td>&nbsp;</td>
        <td>Phone:</td>
        <td><?php 
    		if (strlen($ord_buyer_phone) == 0 && $prod_buyer_info == "P") { 
    			echo '<span style="color:red">* Required but missing.</span>';
    		} else {
    			echo $ord_buyer_phone;
    		} ?>
			<input type="hidden" name="ord_buyer_phone" id="ord_buyer_phone"
				value="<?php echo $ord_buyer_phone;?>" />
        </td>
    </tr>
</table>

<table id="sellerTbl" style="table-layout:fixed">
    <tr>
    	<td id="sellerTitle"class="grphead" colspan="3"><?php
    		if ($ord_transfer == 'Y') echo 'Current Owner(s)';
    		else echo 'Refinance By';?>
    	</td>
    </tr>
    <tr>
    	<td id="sellerRqd" style="width:10px; text-align:right">
    		<?php if ($prod_seller_info == "R") echo '*'; else echo '&nbsp;';?>
        </td>
    	<td style="width:120px">Name(s):</td>
    	<td>
			<input type="text" name="ord_seller_name" id="ord_seller_name" size="36" 
            	autocomplete="nope" onchange="ChangedText('ord_seller_name')" 
            	value="<?php echo $ord_seller_name;?>" />
		</td>
    </tr>
</table>

<table id="pmtInfoTbl" style="width:99%">
	<tr>
    	<td class="grphead" colspan="4">Payment Information</td>
    </tr>
	<tr id="pmtMethodTextRow">
    	<td style="width:10px">&nbsp;</td>
        <td colspan="3" id="pmtMethodTextCol" style="font-weight:bold">
        	(pmtMethodTextRow row and pmtMethodTextCol, bold black)
        </td>
    </tr>
    
    <tr id="pmtMethodSelectRow">   		
    	<td style="width:10px">&nbsp;</td>
        <td colspan="3">
        	How are the charges for this order being paid?&nbsp;&nbsp;
            <select name="ord_payment_method" id="ord_payment_method"
            	onchange="ChangedPaymentMethod()"> 
            	<?php OptionsFromArray($aryPayment, $ord_payment_method); ?>
        	</select>
		</td>
	</tr>
    <tr id="pmtReceivedRow">
    	<td style="width:10px">&nbsp;</td>
        <td colspan="3" id="pmtReceivedCol">
        	(pmtReceivedRow and pmtReceivedCol, regular black)
        </td>
	</tr>
	<tr id="pmtMsgRow">
		<td>&nbsp;</td>
        <td id="pmtMsgCol" colspan="3" class="smallnote">
        	(pmtMsgRow and pmtMsgCol, 
			smallnote)
        </td>
    </tr>
    <tr id="pmtBlockedRow">
		<td>&nbsp;</td>
        <td id="pmtBlockedCol" colspan="3" class="smallnote" style="color:red">
        	(pmtBlockedRow and pmtBlockedCol, 
			red smallnote)
        </td>
    </tr>
</table>

<table id="3rdPartyTbl">       
	<tr>
    	<td style="width:10px">&nbsp;</td>
    	<td id="3rdHeading" colspan="2" class="adiblue" style="font-weight:bold; padding-top:10px">
    		Third-Party Payment
    	</td>
    </tr>
    <tr id="3rdCkBoxRow">
    	<td style="width:10px">&nbsp;</td>
    	<td>
        	<input type="checkbox" name="ord_3rd_party_pmt" id="ord_3rd_party_pmt" onclick="Changed3rd()"
        		<?php if ($ord_3rd_party_pmt == "Y") echo ' checked';?> />
        </td>
        <td id="3rdCkBoxMsg" class="smallnote"><?php
        	if ($ord_payment_received == "Y") {
        		if ($ord_3rd_party_pmt == "Y") echo "Payment was made by a third party.";
        		else '&nbsp;';
        	} elseif ($ord_3rd_party_pmt == "Y") {
        		echo "Uncheck this box to remove third party payment.";
        	} else {
        		echo "Check this box if a third party will pay for this order.";
    		} ?>
        </td>
    </tr>
    <tr id="3rdMsgRow">
    	<td style="width:10px">&nbsp;</td>
    	<td colspan="2" id="3rdMsgCol" class="smallnote">&nbsp;</td>
    </tr>
</table>

<table id="payorInfo"> 
	<tr id="payorMsgRow">
    	<td style="width:10px">&nbsp;</td>
		<td colspan="3" id="payorMsgCol" class="adiblue" style="font-weight:bold; padding-top:10px;
			padding-bottom:10px"><?php
/*			
			if ($ord_payment_received == "Y") {
				if ($ord_payment_method == "Credit Card") echo "Cardholder:";
				else echo 'Payment was made by:';
			} elseif ($ord_payment_received == "H") {
				echo 'Payment will be charged to:';
			} else {
				echo 'Payment to be made by:';
			} 
*/ ?>
		</td>
	</tr>
    <tr>
    	<td style="width:10px">&nbsp;</td>
    	<td style="padding-right:2px">*</td>
    	<td style="padding-right:20px">Email</td>
        <td style="width:300px">
        	<input type="text" name="ord_payor_email" id="ord_payor_email" 
        	 size="42" onchange="ChangedEmail('ord_payor_email')"
        	 value="<?php echo $ord_payor_email;?>" />
        </td>
    </tr>
    <tr>
    	<td style="width:10px">&nbsp;</td>
    	<td style="padding-right:2px">*</td>
    	<td style="padding-right:20px">Name</td>
        <td>
        	<input type="text" name="ord_payor_name" id="ord_payor_name"
        	 size="36" onchange="ChangedText('ord_payor_name')" 
        	 autocomplete="nope" value="<?php echo $ord_payor_name;?>" />
        </td>
    </tr>
    <tr id="payorCompanyRow">
    	<td style="width:10px">&nbsp;</td>
    	<td style="padding-right:2px">*</td>
    	<td style="padding-right:20px">Company</td>
        <td>
        	<input type="text" name="ord_payor_company" id="ord_payor_company"
        	 size="36" onchange="ChangedText('ord_payor_company')" 
        	 autocomplete="nope" value="<?php echo $ord_payor_company;?>" />
        </td>
    </tr>
    <tr>
    	<td style="width:10px">&nbsp;</td>
    	<td style="padding-right:2px"><?php
	    	if ($ord_payment_method == "Credit Card") echo '&ensp;';
	    	else echo '*'; ?> 
    	</td>
    	<td style="padding-right:20px">Phone</td>
        <td>
        	<input type="text" name="ord_payor_phone" id="ord_payor_phone"
        	 size="20" onchange="ChangedPhone('ord_payor_phone')"
        	 autocomplete="nope" value="<?php echo $ord_payor_phone;?>" />
    	</td>
    </tr>
</table>
    
<table id="rushTbl">
    <tr>
    	<td class="grphead" colspan="2">Rush Processing</td>
    </tr>
    <tr>
    	<td style="width:10px">&nbsp;</td>
        <td>
        	<input type="checkbox" name="ord_rush" id="ord_rush" onclick="ChangedRush()" <?php if ($ord_rush == "Y") echo "checked ";?>/>&nbsp;<span id="rushMsg">Rush Service Requested</span>
		</td>
    </tr>
    <tr id="rushDeliveredRow">
    	<td>&nbsp;</td>
    	<td class="smallnote" style="vertical-align:top">
    		This order has already been delivered, so you can't change the Rush Order setting.
    	</td>
    </tr>    
</table>

<table id="delivery">
    <tr>
    	<td class="grphead" colspan="2">Report Delivery</td>
    </tr>
    
    <tr id="OnlyEmailRow" style="display:none">
        <td style="width:10px; height:30px">&nbsp;</td>
        <td>
        	<b>Email</b>
        	<span class="smallnote" style="padding-left:30px"><?php
        		if ($cam_print_who == "N") { 
        			echo $cam_code;
        		} else {
        			echo 'This report type';
        		} ?>
        		&nbsp;does not allow hardcopy orders. 
        	</span>
        </td>
    </tr>
    
    <tr id="AlreadyDeliveredRow">
    	<td style="width:10px; font-size:80%">&nbsp;</td>
    	<td><?php
			if (is_null($ord_delivered_time)) {
				echo 'This order has not yet been delivered.';
			} else {
				if ($alreadyShippedBy == "Email") {
					echo "This order was last emailed on " . date('M j, Y', strtotime($ord_delivered_time));
				} elseif ($alreadyShippedBy == 'Picked Up') {
					echo 'This order was picked up on ' . date('M j, Y', strtotime($ord_delivered_time));
				} else {	
					echo 'This order was shipped on ' . date('M j, Y', strtotime($ord_delivered_time))
						. ' via ' . $alreadyShippedBy;
				}
			}
    		echo ".";
    		if ($ord_status != "Delivered") {
    			echo ' The status was re-set and it is awaiting further processing.';
    		} ?>
    	</td>
    </tr>

    <tr id="EmailOrPrintRow">
        <td style="width:10px; height:30px">&nbsp;</td>
        <td>
        	<input type="radio" name="ord_print" id="ord_print" value="N"
	          onclick="ChangedPrint()" <?php if ($ord_print == "N") 
	          echo 'checked ';?>/>Deliver via Email&nbsp;&nbsp;
        	<input type="radio" name="ord_print" id="ord_print" value="Y"
         	  onclick="ChangedPrint()" <?php if ($ord_print == "Y") 
         	  echo 'checked ';?>/>Provide Hardcopy
        </td>
    </tr>
    
    <tr id="AlreadyPrintedRow">
    	<td>&nbsp;</td>
    	<td class="smallnote" style="vertical-align:top; padding-bottom:2px">
    		This order has already been printed, so you can't change the Hardcopy setting.
    	</td>
    </tr>
</table>

<table id="shippingTbl">   
    <tr id="shipHowRow">
    	<td style="width:10px">&nbsp;</td>
        <td id="shipHowCol" colspan="3">&nbsp;</td>
    </tr>
    <tr id="shipSelectRow">
       <td id="shipHowReqd" style="height:35px">*</td>
       <td colspan="3">
       	    <select name="ord_ship_method" id="ord_ship_method" onchange="ChangedShipping()" ><?php
       	    if ($ord_print == 'N') { ?>
            	<option value="Email" selected>Email</option><?php
       	    } else { ?>
            	<option value="(Select)">(Select)</option><?php
            	OptionsFromArray($aryShipping, $ord_ship_method);
            } ?>
            </select>
        </td>
    </tr>
        
    <tr id="shipMessagesRow">
    	<td>&nbsp;</td>
		<td id="shipTitleCol" style="height:25px; font-size:16px; font-weight:bold"> 
			(shipTitleCol)
		</td>
        <td id="shipRestrictionsCol" colspan="2" class="smallnote" style="padding-left:5px">
        	(shipRestrictionsCol)
        </td>
    </tr>
    <tr>
    	<td style="text-align:right">*</td>
        <td>Email</td>
        <td colspan="2">
        	<input type="text" name="ord_ship_email" id="ord_ship_email" 
        	size="42" value="<?php echo $ord_ship_email;?>"
        	onchange="ChangedEmail('ord_ship_email')" />
        </td>
    </tr>
	<tr>
    	<td style="width:10px; text-align:right">*</td>
    	<td style="width:120px">Name</td>
        <td colspan="2" style="width:300px">
        	<input type="text" name="ord_ship_name" id="ord_ship_name" size="36"
        		autocomplete="nope" onchange="ChangedText('ord_ship_name')" 
        		value="<?php echo $ord_ship_name;?>" />
        </td>
    </tr>
	<tr>
    	<td>&nbsp;</td>
    	<td>Company</td>
    	<td colspan="2">
    		<input type="text" name="ord_ship_company" id="ord_ship_company" 
	    		size="36" autocomplete="nope" onchange="ChangedText('ord_ship_company')" 
	    		value="<?php echo $ord_ship_company;?>" />
    	</td>
    </tr>
	<tr id="shipextra">
    	<td style="text-align:right">&nbsp;</td>
    	<td id="shipextraHeading">Dept/Bldg/Floor</td>
    	<td colspan="2">
    		<input type="text" name="ord_ship_extra" id="ord_ship_extra" size="36"
    			autocomplete="nope" onchange="ChangedText('ord_ship_extra')"  
    			value="<?php echo $ord_ship_extra;?>" />
    	</td>
    </tr>
	<tr id="shipaddr">
    	<td style="text-align:right">*</td>
    	<td id="shipAddrRow">Street/PO Box&nbsp;</td>
    	<td colspan="2">
    		<input type="text" name="ord_ship_addr" id="ord_ship_addr" size="36"
    			autocomplete="nope" onchange="ChangedShipAddr()" 
    			value="<?php echo $ord_ship_addr;?>" />
    	</td>
    </tr>
	<tr id="shipcsz">
    	<td style="text-align:right">*</td>
    	<td>City/State/Zip&nbsp;</td>
        <td colspan="2">
        	<input type="text" name="ord_ship_city" id="ord_ship_city" size="20"
        		 autocomplete="nope" onchange="ChangedText('ord_ship_city')" 
        		 value="<?php echo $ord_ship_city;?>" />&nbsp;
            <select name="ord_ship_state" id="ord_ship_state" 
            	style="font-family:sans-serif; font-size:85%" onchange="ChangedShipState()" >
            	<?php StatesList2($ord_ship_state, "USA", false);?>
            </select>&nbsp;
            <input type="text" name="ord_ship_zip" id="ord_ship_zip" size="10"
            	autocomplete="nope" onchange="ChangedText('ord_ship_zip')" 
            	value="<?php echo $ord_ship_zip;?>" />
        </td>
    </tr>
    <tr>   
    	<td style="text-align:right">*</td>
        <td>Phone Number</td>
        <td colspan="2">
        	<input type="text" name="ord_ship_phone" id="ord_ship_phone" size="20"
         		autocomplete="nope" value="<?php echo $ord_ship_phone;?>"
         		onchange="ChangedPhone('ord_ship_phone')"/></td>
    </tr>
</table>
    
<table id="emails">
    <tr>
    	<td class="grphead" colspan="2" style="padding-top:20px">CC: Email Addresses</td>
    </tr>
    <tr>
    	<td style="width:10px">&nbsp;</td>
        <td class="smallnote" style="padding-bottom:5px">
			Separate multiple email addresses with semi-colons.
		<?php 
			if (strlen($ord_buyer_email) > 0) { 
				echo "<br>The Buyer will <u>not</u> receive order-related emails unless you include their email address here.";
			} 
		?> 
		</td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
        <td>
        	<input type="text" name="ord_addl_emails" id="ord_addl_emails" size="85" 
        		autocomplete="nope" value="<?php echo $ord_addl_emails;?>" 
        		onchange="ChangedEmail('ord_addl_emails')" />
		</td>
    </tr>
</table>

<table id="notes">
    <tr>
    	<td class="grphead" colspan="2">Notes For This Order</td>
    </tr>
    <tr>
    	<td style="width:10px">&nbsp;</td>
        <td>
        	<textarea name="ord_notes" id="ord_notes" rows="<?php echo $notes_lines;?>" 
            	cols="84" onchange="Changed('')"><?php echo $ord_notes;?></textarea>
    </tr>
</table>

<table style="width:99%; margin-top:35px">    
	<tr>
    	<td id="btnUpdate" style="text-align:center">
			<input type="button" value="Update" onclick="javascript: SubmitIt('update')" />
        </td>
        <td id="btnCancel" style="text-align:center">
        	<input type="button" id="cmdCancel" value="Back" onclick="javascript: AskCancel()" />
        </td>
    </tr>
</table>  
  

<script type="text/javascript">

	var actn = "<?php echo $action;?>"
	if (actn == "ask_email") {
		if (confirm(put_on_hold)) {
			SubmitIt('sendHoldEmail');
		} else {
			alert("Hold email was NOT sent. If you do not have the correct email(s), be sure "
				+ "that the customer is notified that the order is on Hold.");
		}
	}

// Initialize form.

// Change text for 3rd Party Credit Card if needed
	var cc = document.getElementById('blocked_cc_rqstr').value;
	var ctl = document.getElementById('ord_payment_method');
	if (!(cc == 'N')) {
		for (x=0; x<ctl.length; x++) {
			if (ctl.options[x].value == "Credit Card") {
				ctl.options[x].text = "3rd Party Credit Card";
			}
			if (ctl.options[x].value == "Check") {
				ctl.options[x].text = "Cashier's Check";
			}
		}
	}

	var initializing = true;	// tells Changed() not to flag as edited.
	InitializeForm();
	initializing = false;

// Home and Report selectors
	// If turned on, leave that way until form is reposted.
	document.getElementById("homeListCol").style.display = "none";
	document.getElementById("reportListCol").style.display = "none";

// Update / Cancel buttons.	
	if (document.getElementById("changed").value == "N") {
		document.getElementById("btnUpdate").style.display = "none";
		document.getElementById("cmdCancel").value = "Back";
	} else {
		document.getElementById("cmdCancel").value = "Cancel";
	}
		
// Highlight blank fields in either yellow (required) or blue (not required).
	HighlightBlankControls(document.adiChangeOptions);
	RestoreNotRequired()	
	
// Hide Change Report Type if credit card has been charged.
	var cc = "<?php echo $ord_cc_charge;?>";
	if (cc > '') document.getElementById('ChangeReportTypeLink').style.display = "none";
	
// Reset Action.
	document.getElementById('action').value = '';

// Disable controls if order has been delivered.
var del = <?php if ($ord_status == 'Delivered') echo 'true'; else echo 'false';?>;
var paid = <?php if ($ord_payment_received == 'Y') echo 'true'; else echo 'false';?>;
var pmt = "<?php echo $ord_payment_received;?>";
var prod = "<?php echo $prod_buyer_info;?>";
var rpt = "<?php echo $ord_report_type;?>";
var meth = document.getElementById('ord_payment_method').value;
var txt = '';
var cknum = "<?php echo $ord_ck_number;?>";

if (document.adiChangeOptions['ord_3rd_party_pmt'] == undefined) {
	alert("3rd party checkbox undefined.");
	var third = false;
} else {
	var third = document.getElementById('ord_3rd_party_pmt').checked;
}

if (del) {
	HighlightBlankControls(document.adiChangeOptions, "white");
	DisableAllControls(document.adiChangeOptions);
	document.getElementById('ChangeHomeLink').style.display = "none";
	document.getElementById('ChangeReportTypeLink').style.display = "none";
	if (!(document.getElementById('rqstr2lender') == undefined)) {
		document.getElementById('rqstr2lender').style.display = "none";
	}
	if (!(document.getElementById('buyerCopyLink') == undefined)) {
		document.getElementById('buyerCopyLink').style.display = "none";
	}
	if (prod == "E") {
		document.getElementById('buyerchangemsg').style.display = "";
	}
	document.getElementById('pmtMsgRow').style.display = "none";
	if (!(paid)) {
		document.getElementById('ord_payor_email').disabled = false;
		document.getElementById('ord_payor_name').disabled = false;
		document.getElementById('ord_payor_phone').disabled = false;
		if (!(document.getElementById('ord_payor_company') == undefined)) {
			document.getElementById('ord_payor_company').disabled = false;
		}
	} else {
		if (document.getElementById('ord_payor_email').value = '')
			document.getElementById('ord_payor_email').disabled = false;
		if (document.getElementById('ord_payor_name').value = '')
			document.getElementById('ord_payor_name').disabled = false;
		if (document.getElementById('ord_payor_phone').value = '')
			document.getElementById('ord_payor_phone').disabled = false;
		if (!(document.getElementById('ord_payor_company') == undefined)
			&& document.getElementById('ord_payor_company').value == '')
			document.getElementById('ord_payor_company').disabled = false;
	}
		
	document.getElementById('cmdCancel').disabled = false;
}

if (rpt == "Lender") {
	document.getElementById('buyerEmailRow').style.display = "none";
	document.getElementById('buyerPhoneRow').style.display = "none";
}

	
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
