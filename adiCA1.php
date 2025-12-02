<?php
include_once("adiInclude.php");
SessionSet(false, "adiCA1");
SessionTest("CA1");

/*
	2023-03-28
		Fixed bug that was not showing addl assn use when it should.
	2022-11-23
		Test for no record returned to prevent undefined variables.
		Save button still active after saving due to wrong value being tested for
		  in ca_management_fees.
	2022-08-15
		Corrected typo in a field description.
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2020-08-21
		Remove new entry (Insurance Company) from attorneys list.
	2020-08-16
		The value of 2 in table attorneys was changed to be "(See included document.)". Added
		  JS to this page to remove that and "(n/a)" (1) as options after the page is loaded.
	2019-09-29
		Added instructions for field ca_master_subs.
	2019-09-06
		Modified ChangedEmail() to accomodate new text return vs true/false.
	2019-08-30
		Data validation was blocking "U" for ca_master_facilities. Fixed.
		(Looks like it's been that way for just over a year.)
	2019-07-31
		Made "deactivate" link all upper-case to be more visible.
	2018-08-01
		Added option for Unknown to ca_master_facilities.
	2018-07-12
		Fixed bug where Changed() wasn't being called when ca_type was changed.
	2018-07-03
		Added link to Fannie Mae Selling Guide for non-residential uses.
		Enhanced some of the text and formatting.
	2018-06-25
		Corrected bug wherein collection atty in URL was not being properly passed
		  to page adiAttorneys.php, resulting in blank page.
	2018-02-22
		Added new field ca_email.
	2017-11-26
		Changed name of home_date_inactive to home_inactive_date.
		Added message to new field home_inactive_reason if association
		  is deactivated.
	2017-10-31
		Added new field ca_master_facilities. Answer is required.
	2017-10-27
		Added anchor for Relationships.
	2017-10-22
		Typo fix.
	2017-10-01
		Added new field ca_addl_assn_type.  This data was previously entered 
		 on CA8.  That page now just reads this new value and loads it into
		 ca_closing_addl_desc. It cannot be edited on CA8.
		Used query to update data from CA8 to CA1.
	2017-08-02
		Added SessionSet(), verified/fixed all window.location.replace, removed
			any SessionLink due to using global $sid.
	2017-07-17
		Altered function StatesList2 to restrict USA and no APO/FPO.
	2017-06-02
		If there is an additional association, always display the addl fees and addl management 
		lines.  If not, hide them.
	2017-03-28
		PHP 7 final review: New SQL not allowing '' for integer value.  Changed
			all numeric POST values to NullPost() using default value from table.
	2016-09-19
		Corrected bug in ca_addl_assn_mgmt that left it highlighted if "No" was 
		selected for collecting payments.
	2016-07-23
		Added new field ca_addl_assn_mgmt as links to management_firms table.
	2016-07-16
		CR/LFs were being removed from multi-line fields. Fixed.
	2016-04-04
		Display ca alias versus name.
	2016-07-01
		Removed ca_office field. We will use separate clients, instead.
	2016-06-23
		Added new field ca_office as pull-down list.
	2016-05-16
		Added user_status filter to manager/assistant pull-down lists.
	2016-04-21
		Edited instructions for non-residential uses.
	2016-02-19
		Changes for modified JavaScript function VerifyDate().
	2015-12-28
		Added language to clarify non-residential uses.  Added pop-up on load
		to test last update date.  If before 2015-12-29, it will show.
	2015-11-06
		Fixed JS bug in ReadOnlyAllControls.
	2015-10-20
		Added new field ca_master_subs.  MedText to hold list of sub-associations
			if this one is a Master.
		Show/Hide master controls based upon ca_relationship setting.
	2015-09-10
		Updated mysql_ functions.
	2015-08-12
		Added logic to support new field ca_assistant2.
	2015-08-03
		Needs review was being determined in wrong place.  Moved.
	2015-08-01
		Added old/no update message at top.
		Enhanced last update message at bottom.
	2015-07-31
		Automatically go to next page when reviewing.
	2015-07-20
		Added checkbox and logic for verification of info.
	2015-06-19
		Added control and validation logic for new field ca_TIN.
		Added session_write_close at end of PHP.
	2015-06-09
		Fixed bug where Prev/Next links were not showing on new association setup.
		Added link to go back to AssnInfo page when doing setup.
	2015-06-03
		Added CA type and relationship to required fields.  They must be completed before
			leaving the page.
		Forced AMS as ca_attorney for new AMS associations.
		
	2015-03-06 00:03:55 - Processed by HTML_to_CSS.

	Navigation is different for this group of pages.  Previous and Next refer to pages in the CAx group.  
	No PagePut is done.	Instead, PageGet is used to return the calling page.
	If CASetup is true, different navigation is shown.

	On this setup page ONLY, the user can save without completing all of the fields.  This is so that 
	the manager/assistant can be assigned without the admin knowing the other info.
*/

if (isset($_SESSION['sn_new_assn']) || array_search("adiAssnInfo.php", $_SESSION['sn_pages']) !== false)
	$CASetup = true;
else 
	$CASetup = false;

if (PageGet() == "adiCA1.php") PagePop();
$Approving = PageGet() == "adiApproveOrder.php";

$ut 		= $_SESSION['sn_user_type'];
$assn		= $_SESSION['sn_assn'];
$canEdit	= $_SESSION['sn_can_edit'];
$err = '';
$lnk = '';
$reqd = '';
$val = '';
$msg = '';
$ca_state  = "";
$assnname  = "(unknown)";
$expiredText = "";
$last_order = "";

$conn = ConnectDB();

$can_leave 	= NullPost('can_leave', "Y");
$disable_ca = NullPost('disable_ca', "N");

if (isset($_POST['mstrMgmtAll'])) $mstrMgmtAll = 'Y';
else $mstrMgmtAll = 'N';

if (isset($_POST['addlMgmtAll'])) $addlMgmtAll = 'Y';
else $addlMgmtAll = 'N';

if (isset($_POST['realMgmtAll'])) $realMgmtAll = 'Y';
else $realMgmtAll = 'N';

if (isset($_POST['attyAll'])) $attyAll = 'Y';
else $attyAll = 'N';

$action = NullPost('action');
$saved  = NullPost('saved', 'Y');
$returnTo = NullPost('returnTo');

// echo 'saved upon load: ' . $saved . '<br>';

if ($action != 'reload' && isset($_POST['ca_id'])) {	// Load fields from form.
	// These can just be read.
	$ca_id 					= NullPost('ca_id', -1);
	$ca_cam 				= NullPost('ca_cam', -1);
	$ca_last_update 		= NullPost('ca_last_update');
	$ca_clients_id 			= NullPost('ca_clients_id');
	$ca_TIN					= NullPost('ca_TIN');
	$ca_active 				= NullPost('ca_active');
	$ca_alias 				= NullPost('ca_alias');
	$ca_name 				= NullPost('ca_name');
	$ca_addr 				= NullPost('ca_addr');
	$ca_city 				= NullPost('ca_city');
	$ca_state 				= NullPost('ca_state');
	$ca_zip 				= NullPost('ca_zip');
	$ca_cross_streets 		= NullPost('ca_cross_streets');
	$ca_county 				= NullPost('ca_county');
	$ca_email				= NullPost('ca_email');
	$ca_URL 				= NullPost('ca_URL');
	$ca_description 		= NullPost('ca_description');
	$ca_type 				= NullPost('ca_type');
	$ca_specific_uses   	= NullPost('ca_specific_uses');
	$ca_non_residential_uses= NullPost('ca_non_residential_uses', 'None');
	$ca_age_restricted  	= NullPost('ca_age_restricted');
	$ca_relationship 		= NullPost('ca_relationship');
	$ca_master_name 		= NullPost('ca_master_name');
	$ca_master_subs			= NullPost('ca_master_subs');
	$ca_master_facilities	= NullPost('ca_master_facilities');
	$ca_master_balances 	= NullPost('ca_master_balances', "N");
	$ca_addl_assn			= NullPost('ca_addl_assn');
	$ca_addl_assn_name		= NullPost('ca_addl_assn_name');
	$ca_addl_assn_type		= NullPost('ca_addl_assn_type');
	$ca_addl_assn_fees		= NullPost('ca_addl_assn_fees');
	$ca_inspections_enable 	= NullPost('ca_inspections_enable');
	$ca_notes 				= NullPost('ca_notes');
	$ca_warning				= NullPost('ca_warning');
	$ca_date_added 			= NullPost('ca_date_added');
	$ca_date_active 		= NullPost('ca_date_active');
	$ca_date_inactive 		= NullPost('ca_date_inactive');
	$last_order				= NullPost('last_order');

	$ca_master_mgmt_firm	= NullPost('ca_master_mgmt_firm', -1);
	$ca_addl_assn_mgmt		= NullPost('ca_addl_assn_mgmt', -1);
	$ca_manager 			= NullPost('ca_manager', -1);
	$ca_assistant 			= NullPost('ca_assistant', 0);
	$ca_assistant2 			= NullPost('ca_assistant2', -1);
	$ca_inspector 			= NullPost('ca_inspector', -1);
	$ca_collections 		= NullPost('ca_collections', -1);
	$ca_new_management 		= NullPost('ca_new_management', 0);
		
} else {
	$action = '';
	$sql = "SELECT * FROM ca1 WHERE ca_id = " . $assn;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Error retrieving association data.";
		trigger_error("Failed to retrieve association data:\r\n  Err: " . mysqli_error($conn) 
			. "\r\n  SQL: " . $sql . "\r\n");
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No association with ID " . $assn;
		trigger_error("No association with ID " . $assn);
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		$saved = "Y";
		$changed = "N";
		
		// Get date of last order for this association.
		$sql = "SELECT MAX(ord_entered_time) FROM orders "
			. "WHERE ord_entered_time IS NOT NULL"
			. ' AND NOT ord_status = "Cancelled"'
			. ' AND NOT ord_status = "Refund Due"'
			. " AND ord_ca = " . $assn;
		$qry = mysqli_query($conn, $sql);
		
		if (!$qry) {
			$err = "Error retrieving last order for CA " . $assn . ".<br>";
			
		} elseif (mysqli_num_rows($qry) == 0) {
			mysqli_free_result($qry);
			
		} else {
			$row = mysqli_fetch_row($qry);
			if (GoodDate($row[0])) $last_order = date('M j, Y', strtotime($row[0])); 
			else $last_order = "";
			mysqli_free_result($qry);
		}
	}
}

$tstfields = array(
	'ca_master_name' => $ca_master_name,
	'ca_master_facilities' => $ca_master_facilities,
	'ca_master_balances' => $ca_master_balances,
	'ca_master_mgmt_firm' => $ca_master_mgmt_firm,
	'ca_master_subs' => $ca_master_subs
);
	
// Get client info.
if ($err == "") {
	$sql = "SELECT cam_id AS cam, cam_name, cam_alias, cam_city, cam_state, cam_inspections_enable, "
		 . "cam_auto_deliver_days "
		 . "FROM cam WHERE cam_id = " . $ca_cam;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to retrieve client information for this association.<br>"
			 . "Please contact Tech Support with the following:<br>&nbsp;&nbsp;"
			 . mysqli_error($conn);
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
	}
}

// Set variables based upon retrieved data.
if ($err == '') {
	
	// To fix bad/missing state.
	if (!strlen($ca_state) > 0 || $ca_state == '--' || $ca_state == "??") {
		$ca_state  = $cam_state;
		$saved = 'N';
	}
	
	// displayed association name
	if (!$ca_name > '') $ca_name = "(Unnamed Association)";
	
	// master management firm setting
	if (strlen($ca_master_mgmt_firm) == 0) $ca_master_mgmt_firm = -1;
	if ($ca_relationship != "S" && $ca_master_mgmt_firm != 0) {
		$ca_master_mgmt_firm = 0;
	}
	
	// people
	if (strlen($ca_collections) == 0) $ca_collections = -1;
	if (strlen($ca_manager) == 0) $ca_manager = -1;
	if (strlen($ca_assistant) == 0) $ca_assistant = -1;
	if (strlen($ca_assistant2) == 0) $ca_assistant2 = -1;
	
	// To fix old added date.
	if (!GoodDate($ca_date_added)) {
		if (GoodDate($ca_date_active)) {
			$ca_date_added = $ca_date_active;
		} else {
			$ca_date_added = date('Y-m-d H:i:s', time());
			$ca_date_active = $ca_date_added;
		}
		$saved = 'N';
	}
	
	// Test inactive date.
	if (GoodDate($ca_date_inactive)) {
		// If inactive date has passed and assn is still flagged as active mark it inactive.
		if (date('Y-m-d', strtotime($ca_date_inactive)) < date('Y-m-d', time()) 
		&& $ca_active == 'Y') {
			$expiredText = "The 'Do not accept new orders after' date has passed.  Please deactivate this association or clear/extend that date.\\n\\n";
		}
		// If inactive date there & new mgmt not selected force selection of new mgmt company.
		if ($ca_new_management == 0 || $ca_new_management == -1) {
			if ($ca_new_management == 0) {
				$ca_new_management = -1;
				$saved = 'N';
			}
			$expiredText .= "Be sure to select the new management company for this association.\\n\\n";
		}
	}

	if ($ca_active == "N" && $ca_new_management == 0) {
		$ca_new_management == -1;
		$saved = "N";
	}
	
	// To load inspections enable field if it is missing.
	if ($cam_inspections_enable == "N") {
		if ($ca_inspections_enable != "N" && 
			($ut == "System Admin" || $ut == "Client Admin")) {
			$ca_inspections_enable = "N";
			$saved = "N";
		}
	}
	
	// To set AMS as collection agency for AMS.
	if ($ca_cam == 493 && $ca_collections < 1) {
		$ca_collections = 2;
		$saved = "N";
	}
}

if ($err == '' && ($action == 'save' || $action == 'reviewed')) {
	// The following are REQUIRED due to use on other set up pages.
	$txt = '';
	if (!$ca_clients_id > '')	$txt .= "- Your ID Code for this association.\\n";
	if (!$ca_name > '')			$txt .= "- The name of the association.\\n";
	if (!$ca_state > ''	|| $ca_state == '--') 		
								$txt .= "- The state where the association is located.\\n";
	if (!$ca_type > '') 		$txt .= "- The association type: HOA, Condo, etc.\\n";
	if (!$ca_relationship > '')	$txt .= "- The association's relationship: Master, Sub or Independent.\\n";
	if ($txt > '') {
		$reqd .= "REQUIRED INFORMATION MISSING\\n\\n"
			. "The following information determines settings on other pages, so it is\\n"
			. "required before we can let you go on:\\n\\n"
			. $txt;
		$action = '';
		$can_leave = "N";
	}
}

if ($err == '' && ($action == 'save' || $action == 'reviewed') && $disable_ca != "Y") {
	// validate data
	if (!$ca_alias > '') 			$val .= "- Short name (alias) is required.\\n";
	if (!$ca_city > '') 			$val .= "- The city is missing.\\n";
	if (!$ca_TIN > '')				$val .= "- The TIN is needed for lender forms.\\n";
	if (!$ca_specific_uses > '') {
								 	$val .= "- Select the specific uses.\\n";
	} elseif ($ca_specific_uses == "R") {
		if (!$ca_non_residential_uses > "") {
			$ca_non_residential_uses = "None";
		}
	} else {
		if (!$ca_non_residential_uses > "" || $ca_non_residential_uses == "None") {
									$val .= "- Select at least one non-residential use.\\n";
		}
	}
									
	if (!$ca_age_restricted > '')	$val .= "- Answer the age restriction question.\\n";
	
	if (!$ca_relationship > '') {
		$val .= "- Select the relationship of the association.\\n";
	} elseif ($ca_relationship == 'S') {
		if (!$ca_master_name > '')		$val .= "- Enter the master association's name.\\n";
		if (!$ca_master_mgmt_firm > 0)	$val .= "- Select the master's management firm.\\n";
		if (strlen($ca_master_facilities) == 0)
			$val .= "- Select if master association's facilities are complete.\\n";
		if (!$ca_master_balances > '')	
			$val .= "- Select if master association's balances appear on closing statements.\\n";
	} elseif ($ca_relationship == 'M') {
		if (!$ca_master_subs > '')		$val .= "- Please list the sub-associations for this master.\\n";
	}
	
	if (!$ca_addl_assn > '')			$val .= "- Please answer the additional association question.\\n";
	elseif ($ca_addl_assn == "Y") {
		if (!$ca_addl_assn_name > '')	$val .= "- Please enter the name of the additional association.\\n";
		if (!$ca_addl_assn_type > '')	$val .= "- Please enter the type of the additional association.\\n";
		if (!$ca_addl_assn_fees > '')	$val .= "- Please answer the additional association fee question.\\n";
		if ($ca_addl_assn_mgmt < 1)		$val .= "- Select the additional association's management firm.\\n";
	}
	
	if ($ca_manager == -1)			$val .= "- Select a manager or 'All'.\\n";
	if ($ca_collections == -1)		$val .= "- Select an attorney/collection agency.\\n";
	if (!GoodDate($ca_date_active))	$val .= "- Enter the date to begin accepting orders.\\n";
									
	// This was changed 1/21/13 to allow saving without completing all of the fields.									
	if ($val > '') {
		if ($action == "save") {
			$val = "\\n\\nPlease remember to correct the following errors before processing any orders:\\n\\n" . $val;
		} else {
			$val = "\\nPlease correct the following before continuing:\\n\\n" . $val;
			$action = '';
		}
	}
}

if ($err == '' && ($action == "save" || $action == 'reviewed')) {
		
	$tmpDate = date('Y-m-d H:i:s', time());
	// save record. 
	$sql = 'UPDATE `ca1` SET '
	  . "ca_last_update = '" 		. $tmpDate . "', "
	  . 'ca_clients_id = "' 		. SavePrep($ca_clients_id) . '", '
	  . 'ca_TIN = "'				. SavePrep($ca_TIN) . '", '
	  . 'ca_active = "' 			. $ca_active . '", '
	  . 'ca_alias = "' 				. SavePrep($ca_alias) . '", '
	  . 'ca_name = "' 				. SavePrep($ca_name) . '", '
	  . 'ca_addr = "' 				. SavePrep($ca_addr) . '", '
	  . 'ca_city = "' 				. SavePrep($ca_city) . '", '
	  . 'ca_state = "' 				. $ca_state . '", '
	  . 'ca_zip = "' 				. SavePrep($ca_zip) . '", '
	  . 'ca_cross_streets = "' 		. SavePrep($ca_cross_streets) . '", '
	  . 'ca_county = "' 			. SavePrep($ca_county) . '", '
	  . 'ca_email = "' 				. SavePrep($ca_email) . '", '
	  . 'ca_URL = "' 				. SavePrep($ca_URL) . '", '
	  . 'ca_description = "' 		. SavePrep($ca_description) . '", '
	  . 'ca_type = "' 				. $ca_type . '", '
	  . 'ca_specific_uses = "' 		. $ca_specific_uses . '", '
	  . 'ca_non_residential_uses = "' . $ca_non_residential_uses . '", '
	  . 'ca_age_restricted = "' 	. $ca_age_restricted . '", '
	  . 'ca_relationship = "' 		. $ca_relationship . '", '
	  . 'ca_master_name = "' 		. SavePrep($ca_master_name) . '", '
	  . 'ca_master_mgmt_firm = "' 	. $ca_master_mgmt_firm . '", '
	  . 'ca_master_subs = "'		. SavePrep($ca_master_subs, false) . '", '
	  . 'ca_master_facilities = "'	. $ca_master_facilities . '", '
	  . 'ca_master_balances = "'  	. $ca_master_balances . '", '
	  . 'ca_addl_assn = "'			. $ca_addl_assn . '", '
	  . 'ca_addl_assn_name = "'		. SavePrep($ca_addl_assn_name) . '", '
	  . 'ca_addl_assn_type = "'		. SavePrep($ca_addl_assn_type) . '", '
	  . 'ca_addl_assn_fees = "'		. $ca_addl_assn_fees . '", '
	  . 'ca_addl_assn_mgmt = "'		. $ca_addl_assn_mgmt . '", '
	  . 'ca_manager = "' 			. $ca_manager . '", '
	  . 'ca_assistant = "' 			. $ca_assistant . '", '
	  . 'ca_assistant2 = "' 		. $ca_assistant2 . '", '
	  . 'ca_inspections_enable = "' . $ca_inspections_enable . '", '
	  . 'ca_inspector = "' 			. $ca_inspector . '", '
	  . 'ca_collections = "' 		. $ca_collections . '", '
	  . 'ca_new_management = "' 	. $ca_new_management . '", '
	  . 'ca_notes = "' 				. SavePrep($ca_notes, false) . '", '
	  . 'ca_warning = "'			. SavePrep($ca_warning, false) . '"';
	
	if (GoodDate($ca_date_added)) {
		$sql .= ", ca_date_added = '" . date('Y-m-d H:i:s', strtotime($ca_date_added)) . "'";
	} else {
		$sql .= ", ca_date_added = NULL";
	}
	if (GoodDate($ca_date_active)) {
		$sql .= ", ca_date_active = '" . date('Y-m-d', strtotime($ca_date_active)) . "'";
	} else {
		$sql .= ", ca_date_active = NULL";
	}
	if (GoodDate($ca_date_inactive)) {
		$sql .= ", ca_date_inactive = '" . date('Y-m-d', strtotime($ca_date_inactive)) . "'";
	} else {
		$sql .= ", ca_date_inactive = NULL";
	}
	$sql .= " WHERE ca_id = " . $ca_id
		. " LIMIT 1";

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to update this association's data. Please contact Tech Support.";
		$txt = "Failed updating association data:\r\n  Error: "
			.	mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n";
		trigger_error($txt);
		$action = '';
		
	} else {
		$saved = 'Y';
		$val = "Your changes have been saved." . $val;
		$ca_last_update = $tmpDate;
		if ($action == 'reviewed') {
			$action = 'next';
		} else {
			$action = '';
		}
		
		if ($disable_ca == "Y") {
			$disable_ca = "N";
			$sql = 'UPDATE homes SET '
				.	'home_active = "N", '
				.	"home_inactive_date = '" . date('Y-m-d', strtotime($ca_date_inactive)) . "', "
				.	"home_inactive_reason = 'Association was deactivated.' "
				.	'WHERE home_ca = ' . $ca_id 
				.	' AND home_inactive_date IS NULL';
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$err = "The association was deactivated but we were unable to deactivate its homes. "
					.	"Please advise Tech Support so that this can be done.";
				$txt = "Failed deactivating homes when association was deactivated:\n"
					.	"  Error: " . mysqli_error($conn) . "\n  SQL: " . $sql . "\n";
				trigger_error($txt);
				
			} else {
				$val .= "\\n\\nThis association has been deactivated. ";
				$recs = mysqli_affected_rows($conn);
				if ($recs == 0) $val .= "There were no active homes to deactivate.";
				else $val .= "The " . number_format($recs) 
					. " active homes for it were also deactivated.";
				$val .= "\\n\\nNo further orders may be entered for this association.\\n";
			}
		}
	}
}
	
$needsreview = false;
if ($err == '') {
	if (!GoodDate($ca_last_update)) {
		$needsreview = true;
	} elseif ($cam_auto_deliver_days > 0) {
		$tstdte = strtotime($ca_last_update . " + " . $cam_auto_deliver_days . " day");
		if ($tstdte < time()) {
			$needsreview = true;
		}
	}
} 

// Apply navigation.
if ($action == "cancel") {
	$lnk = PageGet();
	$action = "goto";
}

if ($action == "previous") {
	$lnk = "adiAssnInfo.php";
	$action = "goto";
}

if ($action == "next") {
	$lnk = "adiCA2.php";
	$action = "goto";
}

if ($action == "cainfo") {
	$lnk = "adiAssnInfo.php";
	$action = "goto";
}

if ($action == "calist") {
	$_SESSION['sn_pages'] = array("adiMain.php", "adiAssnList.php");
	$lnk = "adiAssnList.php";
	$action = "goto";
}

if ($action == "home") {
	$lnk = "adiMain.php";
	$action = "goto";
}
	
$camname = HTMLPrep($cam_alias);
$assnname = HTMLPrep($ca_name);

mysqli_close($conn);

/*
foreach($tstfields as $f => $v) {
	echo $f . ': orig: ' . $v . '&emsp;now: ' . ${$f} . '<br>';
}
*/
// echo 'at end of PHP: ' . $saved;

session_write_close();

if ($action == "goto") {
	$expiredText = "";
	$val = "";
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
<meta http-equiv="Cache-control" content="no-cache">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW" />
<title>Association Settings 1</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var edtr = "<?php echo $canEdit;?>";
var reqd = "<?php echo $reqd;?>";

if (actn == "goto" && lnk > '') {
	var id = "<?php echo $ca_clients_id;?>";
	var ca = "<?php echo $ca_name;?>";
	var st = "<?php echo $ca_state;?>";
	var tp = "<?php echo $ca_type;?>";
	var rl = "<?php echo $ca_relationship;?>";
	if (edtr == "Y") {
		if (!(id > '') || !(ca > '') || !(st > '') || !(tp > '') || !(rl > '')) {
			alert("You must provide the association's code, name, state, type and relationship before leaving.");
			actn = '';
			lnk = '';
		} else {
			window.location.replace(lnk);
		}
	} else {
		window.location.replace(lnk);
	}
}

function Changed()
{
	document.getElementById('cmdSave').disabled = false;
	document.getElementById('cmdCancel').disabled = false;
	document.getElementById("cmdPrev").disabled = true;
	document.getElementById('cmdNext').disabled = true;
	document.getElementById('saved').value = 'N';
	HighlightBlankControls(document.adiCA1);
	RestoreNotRequired();
	ctlChanged = false;
}

function DeactivateCA()
{
	var txt = "Deactivating an association means that no orders can be entered or processed for this association and that all homes for this association will be flagged as inactive. Only Tech Support can 'undo' this change.\n\n"
	+ "Are you sure that you want to do this?  If so, click 'OK'.  Click 'Cancel' to abort. \n";
				
	if (confirm(txt)) {
		// test for valid no more orders date.
		var dte = document.getElementById('ca_date_inactive').value;
		if (!(dte > '')) {
			txt = "Please enter a 'Do not accept orders after' date and try again. (This is normally the last day of the last month you will service this association.)";
			alert(txt);
			document.getElementById('ca_date_inactive').focus();
			return;
		}
	
		// Test for a selected management company.
		if (document.getElementById('ca_new_management').value < 1) {
			txt = 'You must select the new management company for this this association.  If you do not yet know the new managment firm, select "Unknown" for now but be sure to return later and select the correct one.';
			alert(txt);
			document.getElementById('ca_new_management').focus();
			return;
		}
		
		document.getElementById('disable_ca').value = "Y";
		document.getElementById('ca_active').value = "N";
		SubmitIt('save');
		
	} // end of deactivation was confirmed
			
}

function ChangedAddl()
{
	var newVal = RadioGet(document.adiCA1['ca_addl_assn']);
	
	if (newVal == "Y") {
		document.getElementById('addlAssnName').style.display = "";
		document.getElementById('addlAssnType').style.display = "";
		document.getElementById('addlAssnFees').style.display = "";
		document.getElementById('addlAssnMgmt').style.display = "";
		if (document.getElementById("ca_addl_assn_name").value == "(n/a)") {
			document.getElementById("ca_addl_assn_name").value = "";
		}
		if (document.getElementById("ca_addl_assn_type").value == "(n/a)") {
			document.getElementById("ca_addl_assn_type").value = "";
		}
		SelectSet(document.adiCA1['ca_addl_assn_mgmt'], -1);  // (Select)
		
	} else {
		document.getElementById("ca_addl_assn_name").value = "(n/a)";
		document.getElementById("ca_addl_assn_type").value = "(n/a)";
		RadioSet(document.adiCA1['ca_addl_assn_fees'], "N");
		SelectSet(document.adiCA1['ca_addl_assn_mgmt'], 0);		// n/a
		document.getElementById('addlAssnName').style.display = "none";
		document.getElementById('addlAssnType').style.display = "none";
		document.getElementById('addlAssnFees').style.display = "none";
		document.getElementById('addlAssnMgmt').style.display = "none";
	}
	Changed();
}

function ChangedAtty(ctlName)
{
	var atty = document.getElementById(ctlName).value;
	var url = '';
	if (atty > 1) {
		var url = "adiAttorneys.php?pge=adiCA1&atty=" + atty + "&ctl=" + ctlName;
	} else if (atty == -2) {			// New was selected
		var url = "adiAttorneys.php?new=Y&pge=adiCA1&ctl=" + ctlName;
	}
	if (url > '') {
		var params = "toolbar=0, location=0, directories=0, status=0, menubar=0, scrollbars=1, resizable=1, width=650, height=500"; 
		window.open(url, "Attorneys", params);
	}
	Changed();
}

function ChangedEmail(fld)
{

	if (fld == undefined) fld = '';
	if (fld == '') {
		alert("No field name passed for ChangedEmail().");
		return;
	}
	
	eml = document.getElementById(fld).value;
	eml = trim(eml.toLowerCase());
	document.getElementById(fld).value = eml;

	if (eml > '') {
		var r = verifyEmail(eml);
		if (r > '') {
			alert("That email address appears to be invalid.\nReason: " + r);
			document.getElementById(fld).value = '';
		} else {
			alert("Please Note:\nThis email address will replace the manager's normal email on all "
				+ "reports. If you do not want this to happen, clear this field before saving.");
		}
	}
	Changed();
}

function ChangedInactiveDate()
{
	var ctl = document.getElementById('ca_date_inactive');
	var val = ctl.value;
	
// reset any previous formatting
	ctl.style.color = "black";
	ctl.style.fontWeight = "normal";
	document.getElementById('activeWord').style.color = "black";
	
// test for blank entry
	if (!(val > '')) {
		var tst = "<?php echo $ca_active;?>";
		if (tst == "N") {
			alert("This association has already been deactivated so you "
				+ "MUST have a valid date here.");
			Changed();
			return;
		}
		SelectSet(document.adiCA1['ca_new_management'], 0);
		Changed();
		SubmitIt('');
		return;
	}
	
// verify that active date is valid.
	var tst = VerifyDate(document.getElementById('ca_date_active').value);
	if (tst == "Invalid") {
		alert("The Active Date must be valid for the association can be deactivated.\n"
			+ "Please correct the Active Date and try again.");
		ctl.value = "";
		Changed();
		return;
	} 
		
	var txt = VerifyDate(val);
	ctl.value = txt;
	if (txt == "Invalid") {
		ctl.style.color = "red";
		ctl.style.fontWeight = "bold";
		alert("Please enter a valid date. (mm/dd/yyyy)");
		Changed();
		return;
	}
	
	// Because neither "future" or "past" was passed to the
	//	verify function, txt should now be a valid date.
	
	// test active date
	dte = new Date(txt);
	dte2 = new Date(document.getElementById('ca_date_active').value);
	if (dte < dte2) {
		alert("Deactivation cannot be before activation.");
		ctl.value = "";
		Changed();
		return;
	}
	
	// test last order date
	tst = "<?php echo $last_order;?>";
	if (tst > '') {
		tst = VerifyDate(tst);
		if (tst == "Invalid") {
			alert("There is problem with the date of the last order. Please "
				+ "advise Tech Support so that they can fix.\n\n"
				+ "You will not be able to deactivate this association until "
				+ "the issue has been resolved.");
			ctl.value = "";
			SubmitIt('cancel');
			
		} else {
			dte2 = new Date(tst);
			if (dte2 > dte) {
				alert('An order was entered on ' + tst  
					+ ', so the inactive date must be after that.');
				ctl.value = '';
				Changed();
				return;
			}
		}
	}	
	
	// all tests have passed, so set up for deactivation.
	ctl.value = txt;
	
	// if the date is in the future, the assocaition is still active.
	//	otherwise, it is not.
	tday = new Date();
	if (dte > tday) {
		document.getElementById('ca_active').value = "Y";
		document.getElementById('activeWord').innerHTML = "Yes (temporarily)";
		document.getElementById('activeWord').style.color = "black";
	} else {
		document.getElementById('ca_active').value = "N";
		document.getElementById('activeWord').innerHTML = "No";
		document.getElementById('activeWord').style.color = "red";
	}
	
	// allow editing of the new mgmt company.
	// new management has only (n/a) and is hidden until date is there.
	// resubmit form to load list.
	Changed();
	SubmitIt();
}

function ChangedInsp()
{
	Changed();
	var insp = RadioGet(document.adiCA1['ca_inspections_enable']);
	if (insp == "N") {
		document.getElementById('ca_inspector').value = 0;
		document.getElementById('ca_inspector').disabled = true;
	} else {
		document.getElementById('ca_inspector').disabled = false;
	}
}

function ChangedManager()
{
	var mgr = document.getElementById('ca_manager');
	var ast1 = document.getElementById('ca_assistant');
	var ast2 = document.getElementById('ca_assistant2');
	
	if (ast2.value > 0 && (ast2.value == ast1.value || ast2.value == mgr.value)) {
	 	ast2.value = -1;
	 	alert("No reason to duplicate managers.");
	}
	if (ast1.value > 0 && ast1.value == mgr.value) {
		ast1.value = -1;
	 	alert("No reason to duplicate managers.");
	}
	if (ast1.value < 1) {
		ast2.value = -1;
		ast2.disabled = true;
	} else {
		ast2.disabled = false;
	}
	Changed();
}

function ChangedMgmt(ctlName)
{
	Changed();
	var mgmt = document.getElementById(ctlName).value;
	var url = '';
	var rel = RadioGet(document.adiCA1['ca_relationship']);
	
	if (mgmt == "-" || mgmt == "--") {
		if (document.getElementById('ca_active').value == "N" 
		|| document.getElementById('ca_date_inactive').value > ''
		|| rel == "S") {
			SelectSet(document.adiCA1[ctlName], -1);
		} else {
			SelectSet(document.adiCA1[ctlName], 0);
		}
		return;
	}
	
	if (rel == "S" && mgmt == 0 && ctlName == "ca_master_mgmt_firm") {
		alert("'(n/a)' is not a valid selection.");
		SelectSet(document.adiCA1[ctlName], -1);
		return;
	}	
	
	if (mgmt == 0 && ctlName == "ca_new_management" &&
			(document.getElementById('ca_active').value == "N" 
			|| document.getElementById('ca_date_inactive').value > '') ) {
		alert("'(n/a)' is not a valid selection.");
		SelectSet(document.adiCA1[ctlName], -1);
		return;
	}
			
	if (mgmt > 2) {
		var url = "adiMgmtFirms.php?pge=adiCA1&mgmt=" + mgmt + "&ctl=" + ctlName;
		
	} else if (mgmt == -2) {			// New was selected
		var url = "adiMgmtFirms.php?new=Y&pge=adiCA1&ctl=" + ctlName;
	}
	if (url > '') {
		var params = "toolbar=0, location=0, directories=0, status=0, menubar=0, scrollbars=1, resizable=1, width=675, height=520"; 
		var newWin = window.open(url, "MgmtFirms", params);
		newWin.moveTo(150, 75);
	}
}

function ChangedNonResidentialUses(num)
{
	ctl = document.adiCA1["nonresidentialuses"];
	ChecksValueSave(ctl, document.getElementById("ca_non_residential_uses"));
	Changed();
}

function ChangedRel(val)
{
	// this assures that values can be set
	document.getElementById('mstrName').style.display = "";
	document.getElementById('mstrMgmt').style.display = "";
	document.getElementById('mstrBals').style.display = "";
	document.getElementById('mstrComp').style.display = "";
	document.getElementById('mstrSubs').style.display = "";
	
	if (val == "S") {
		document.getElementById("ca_master_name").value = '';
		SelectSet(document.adiCA1["ca_master_mgmt_firm"], "-1");
		RadioSet(document.adiCA1["ca_master_facilities"],'');
		RadioSet(document.adiCA1["ca_master_balances"],'');
		document.getElementById('ca_master_subs').value = "(n/a)";
		document.getElementById('mstrSubs').style.display = "none";
		
		document.getElementById('addlAssnTxt').innerHTML = 
			"<b><i><u>Aside from the Master Association</u></i></b>, can any member of this "
				+ "association be required to be a member of another association, "
				+ "e.g., recreation, landscape, etc.?";
		
	} else {
		// not a sub
		document.getElementById("ca_master_name").value = '(n/a)';
		SelectSet(document.adiCA1["ca_master_mgmt_firm"], "0");
		RadioSet(document.adiCA1["ca_master_facilities"],'A');
		RadioSet(document.adiCA1["ca_master_balances"],'A');
/*		
		document.getElementById('mstrName').style.display = "none";
		document.getElementById('mstrMgmt').style.display = "none";
		document.getElementById('mstrBals').style.display = "none";
		document.getElementById('mstrComp').style.display = "none";
*/
		if (val == "M") {
			// Master Association
			document.getElementById('ca_master_subs').value = "";
			document.getElementById('addlAssnTxt').innerHTML = 
				"<b><i><u>Not including normal Sub Associations</u></i></b>, can any member of this "
				+ "Master Association be required to be a member of another association?";
	
		} else {
			// independent or no selection			
			document.getElementById('ca_master_subs').value = "(n/a)";
//			document.getElementById('mstrSubs').style.display = "none";
			
			if (val == 'I') {
				document.getElementById('addlAssnTxt').innerHTML = 
					"Can any member of this association be required to be a member of another association, "
					+ "e.g., recreation, landscape, etc.?";
			} else {
				document.getElementById('addlAssnTxt').innerHTML = 
					'<span style="color:red"><b>Please select the association relationship.</b></span>';
			}
		}
	}
	Changed();	
}


function ChangedSpecificUses()
{
	var val = document.getElementById('ca_specific_uses').value;
	var ctl = document.adiCA1["nonresidentialuses"];
	if (val == "R") {
		DisableAll(ctl, "None", "N");
	} else {
		EnableAll(ctl);
		ctl[0].checked = false;
		DisableOne(ctl, "None");
	}
	ChecksValueSave(ctl, document.getElementById("ca_non_residential_uses"));
	Changed();
}

function ChangedTIN()
{
	var ctl = document.getElementById('ca_TIN');
	var val = ctl.value;
	var good = true;
	if (val > '') {
		while (val.search(" ") > -1) { val = val.replace(" ", ""); }
		if (val.length == 10) {
			ary = val.split("-");
			if (ary.length == 2) {
				if (ary[0].length == 2 && ary[1].length == 7) {
					if (isNaN(Number(ary[0])) || isNaN(Number(ary[1]))) {
						good = false;
					}	
				} else {
					good = false;
				}
			} else {
				good = false;
			}
		} else {
			good = false;
		}
	} else {
		ctl.value = "";
	}
	
	if (!(good)) {
		alert("The TIN should be formatted '99-9999999'.");
		ctl.value = "";
	}
	Changed();
}

function ChangedURL(fld)
{
	var val = document.getElementById(fld).value.toLowerCase();
	
	if (val > "") {
		var beg = val.substr(0,4);
		if (beg == "www." || beg == "http") {
			// It's OK
			document.getElementById(fld).value = val;
		} else {
			alert("The URL you entered does not appear to be valid. Please try again.");
		}
	}
	
	Changed();
}

function ChangedWarning()
{
	var txt = document.getElementById('ca_warning').value.toLowerCase();
	if (txt == "n/a" || txt == "(n/a)" || txt == "none" || txt == "(none)") 
		document.getElementById('ca_warning').value = '';
	Changed();
}

function Cancelled(typ)
{
	//  This routine is also called by all navigation links and buttons.
	
	if (typ == undefined) {
		typ = "cancel";
	}

	var destn = "";
	var txt = "";
	var txt2 = "";
	var saved = document.getElementById('saved').value;
	var setup = "<?php if ($CASetup) echo "Y"; else echo "N";?>";
	var svdte = document.getElementById("ca_last_update").value;
	
	if (saved == "N") {
		if (typ == "cancel")	destn = " and go back to the previous page";
		if (typ == "prev") 		destn = " and go to the Association Settings page";
		if (typ == "next") 		destn = " and go to the next setup page";
		if (typ == "calist")	destn = " and go to the list of associations";
		if (typ == "home")		destn = " and go to the Main Menu";
		if (typ == "cainfo")	destn = " and go to the Association Info page";
		
		txt = "You have unsaved changes. (The program may have made some changes automatically.)\n\nTo abort these changes" + destn + ", click OK.  Click Cancel to stay on this page so that you can save the changes.";
	}
	
	if (!(svdte > '')) {
		txt2 = "\n\nNOTE: You must review and save this association's settings before any orders for it can be processed.";
		if (!(document.getElementById('ca_date_active').value > "")) {
			txt2 = txt2 + "  No orders can be entered, at all, until the 'Do not accept new orders before' date is completed.";
		}
	}
	
	if (txt > "") {
		if (!(confirm(txt + txt2))) {
			return;
		}
	} else if (txt2 > "") {
		alert(txt2);
	}
	
	SubmitIt(typ);
}

function RestoreNotRequired()
{
	if (document.getElementById('ca_email').style.backgroundColor == "yellow")
		document.getElementById('ca_email').style.backgroundColor = "lightblue";
	if (document.getElementById('ca_URL').style.backgroundColor == "yellow")
		document.getElementById('ca_URL').style.backgroundColor = "lightblue";
	if (document.getElementById('ca_notes').style.backgroundColor == "yellow")
		document.getElementById('ca_notes').style.backgroundColor = "lightblue";
	if (document.getElementById('ca_date_inactive').style.backgroundColor == "yellow")
		document.getElementById('ca_date_inactive').style.backgroundColor = "lightblue";
	if (document.getElementById('ca_new_management').style.backgroundColor == "yellow") {
		if (!(document.getElementById('ca_active').value == "N")
		&& !(document.getElementById('ca_date_inactive') > '')) {
			document.getElementById('ca_new_management').style.backgroundColor = "lightblue";
		}
	}
	if (document.getElementById('ca_warning').style.backgroundColor == "yellow")
		document.getElementById('ca_warning').style.backgroundColor = "lightblue";
}

function SaveRec()
{
	SubmitIt('save');
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiCA1);
	document.adiCA1.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	th	{text-align:left; padding-top:10px; font-weight:bold; color:rgb(#a00000)}
</style>

</head>
<body>
<div class="container">
<form name="adiCA1" action="adiCA1.php" method="post">
  <?php 
	PageHeader("Association Settings 1");
	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));		
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: window.location.replace(' 
			. "'adiMain.php'" .	')">Main Menu</a>';
		die($err);
	} 
?>
  
  <input type="hidden" name="action"	id="action" value="<?php echo $action;?>" />
  <input type="hidden" name="saved" 	id="saved" 	value="<?php echo $saved;?>" />
  <input type="hidden" name="ca_id" 	id="ca_id" 	value="<?php echo $ca_id;?>" />
  <input type="hidden" name="ca_cam" 	id="ca_cam"	value="<?php echo $ca_cam;?>" />
  <input type="hidden" name="can_leave" 		id="can_leave" 		value="<?php echo $can_leave;?>"  />
  <input type="hidden" name="disable_ca" 		id="disable_ca" 	value="<?php echo $disable_ca;?>"  />
  <input type="hidden" name="ca_date_added" 	id="ca_date_added" 	value="<?php echo $ca_date_added;?>" />
  <input type="hidden" name="ca_last_update" 	id="ca_last_update" value="<?php echo $ca_last_update;?>" />
  <input type="hidden" name="old_specific_use" 		id="old_specific_use" 
	value="<?php echo $ca_specific_uses;?>" />
  <input type="hidden" name="ca_non_residential_uses" id="ca_non_residential_uses" 
	value="<?php echo $ca_non_residential_uses;?>" />
  <input type="hidden" name="last_order" id="last_order" value="<?php echo $last_order;?>" />
  <input type="hidden" name="returnTo" id="returnTo" value="<?php echo $returnTo;?>" />
 
  <table style="width: 99%; border-style: none; border-spacing: 2px; padding: 1px; margin-top:5px">    
    <tr>
      	<td style="vertical-align:top">
        	<table style="border-style: none; border-spacing: 0px; padding: 0px">
	         	<tr>
	            	<td class="bigblack"><?php echo $assnname; ?></td>
	          	</tr>
        	<?php
        	if ($ut == "System Admin") { ?>
	          	<tr>
	            	<td style="padding-top:5px; font-size:110%; font-weight:bold">
	            		<?php echo $camname;?>
	            	</td>
	         	</tr><?php
	        } ?>
	          	<tr>
	            	<td class="largerblue" style="padding-top:5px">Identification, Location, Relationships, Operational Setttings</td>
	          	</tr>
        	</table>
      </td>
      
      <td class="noright" style="vertical-align: top">
        <table style="border-style: none; border-spacing: 0px; padding: 0px; float:right">
          <?php
            if ($CASetup) { ?>
          <tr> 
            <td class="adiblue noright" style="text-align: center"><a href="javascript: Cancelled('next')">Next</a>&nbsp;&rarr;</td>
          </tr>
          <tr>
            <td class="noright" style="text-align: center"><a href="javascript: Cancelled('cainfo')">Assn Info</a></td>
          </tr>
          <?php
			} else { ?>
          <tr>
            <td class="noright" style="text-align: center"><a href="javascript: Cancelled('cancel')">Back</a></td>
          </tr><?php
			} ?>
<?php if (!$Approving) { ?>          
          <tr>
            <td class="noright" style="text-align: center"><a href="javascript: Cancelled('calist')">Association List</a></td>
          </tr>
          <tr>
            <td class="noright" style="text-align: center"><a href="javascript: Cancelled('home')">Main Menu</a></td>
          </tr>
<?php } ?>          
        </table></td>
    </tr>
</table>

<table style="border-style:none; margin-top:12px">
    <tr>
      <td style="width:10px; height:1px"></td>
      <td style="width:10px; height:1px"></td>
      <td style="height:1px"></td>
      <td style="width:50%; height:1px"></td>
    </tr>
<?php
	if ($ca_active == "N") { ?>
    	  <tr>
          	<td colspan="4" style="text-align:center; font-size:125%; color:red; padding-top:5px; padding-bottom:5px">
            	<b>This association is not active.</b>	  
          </tr><?php
	}
	if (!GoodDate($ca_last_update)) { ?>
    	<tr>
          	<td colspan="4" class="warning" style="text-align:center; padding-top:5px; padding-bottom:5px">
            	The information on this page has never been reviewed!	
            </td>  
        </tr><?php
	} elseif ($needsreview) { ?>
    	<tr>
        	<td colspan="4" class="warning" style="text-align:center; padding-top:5px; padding-bottom:5px">
            	The information on this page needs to be reviewed.
        	</td>	  
        </tr><?php
	}
	
	if ($canEdit == 'N') {
		$txt1 = 'See your supervisor if any of these settings need to be changed.';
	} else {
		$txt1 = '<b><u>Please</u> do not add a new management firm or attorney without first verifying that it is not already in the list.</b>';
	}
?>
    <tr>
      <td colspan="4" class="adiblue" style="text-align: center"><?php echo $txt1;?></td>
    </tr>
    <tr>
      <th colspan="4" style="padding-top:10px">Identification</th>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td colspan="2">ResaleDocPro association ID.</td>
      <td><?php echo $ca_id;?></td>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td colspan="2">ID in client's accounting software.</td>
      <td><input type="text" name="ca_clients_id" id="ca_clients_id" size="10" value="<?php echo $ca_clients_id;?>" <?php if ($ut != "System Admin" && $ut != "Client Admin") echo ' readonly="readonly"';?> onchange="Changed()" /></td>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td colspan="2">'Short' name (alias) of association.</td>
      <td><input type="text" name="ca_alias" id="ca_alias" size="30" onchange="Changed()" value="<?php echo $ca_alias;?>" /></td>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td colspan="2">'Legal' name of association.</td>
      <td><input type="text" name="ca_name" id="ca_name" size="50" onchange="Changed()" value="<?php echo $ca_name;?>" /></td>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td colspan="2">Association's Tax ID.</td>
      <td><input type="text" name="ca_TIN" id="ca_TIN" size="12" onchange="ChangedTIN()" value="<?php echo $ca_TIN;?>" /></td>
    </tr>
    
    <tr>
      <th colspan="4" style="height:25px; vertical-align:bottom; font-weight:bold">
      	Location
      </th>
    </tr>
    <tr>
    	<th>&nbsp;</th>
    	<th colspan="3" style="vertical-align:top; font-size:smaller; padding-top:0px">
    		Physical address of the association.&nbsp;&nbsp;
    		(Do <u>not</u> enter the management company's address.)<br>
    		If not a single address, enter street of main entrance 
			or an address range, e.g. "100-198 S Main St."
    	</th>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td colspan="2">Street address of association.</td>
      <td><input type="text" name="ca_addr" id="ca_addr" size="25" onchange="Changed()" value="<?php echo $ca_addr;?>" /></td>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td colspan="2">City, State &amp; Postal Code.</td>
      <td><input type="text" name="ca_city" id="ca_city" size="15" onchange="Changed()" value="<?php echo $ca_city;?>" />
        &nbsp;&nbsp;
        <select name="ca_state" id="ca_state" onchange="Changed()" >
          <?php 
                StatesList2($ca_state);
            ?>
        </select>
        &nbsp;&nbsp;
        <input type="text" name="ca_zip" id="ca_zip" size="10" onchange="Changed()" value="<?php echo $ca_zip;?>" /></td>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td colspan="2">Cross streets or nearby roads.<br>
        <span style="font-size: smaller">Example: 'Intersection of Elm &amp; Eugene' or 'US 1 South between Sprague &amp; Carter'.</span></td>
      <td><input type="text" name="ca_cross_streets" id="ca_cross_streets" size="50" onchange="Changed()" value="<?php echo $ca_cross_streets;?>" /></td>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td colspan="2">County where association is located.</td>
      <td><input type="text" name="ca_county" id="ca_county" size="25" onchange="Changed()" value="<?php echo $ca_county;?>" /></td>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td colspan="2">
      	Association's email address.
      	<span class="adiblue" style="font-size:80%; padding-left:15px">
		    <br><b>Note: If entered, this email will replace that of the manager in all reports.</b>
		  </span>      
      </td>
      <td style="vertical-align:top">
      	<input type="text" name="ca_email" id="ca_email" size="50" onchange="ChangedEmail('ca_email')" 
      		value="<?php echo $ca_email;?>" />
      </td>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td colspan="2">URL of association website, if different from management company.</td>
      <td><input type="text" name="ca_URL" id="ca_URL" size="50" onchange="ChangedURL('ca_URL')" value="<?php echo $ca_URL;?>" /></td>
    </tr>
    <tr>
      <th colspan="4">Description</th>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td colspan="2"> Short description of association.
        <span style="font-size: smaller">&nbsp;&nbsp;  (For Buyers &amp; Realtors.)<br>Example: 'A luxury high-rise condominium located in metropolitan Seattle.'</span></td>
      <td style="vertical-align:top"><input type="text" name="ca_description" id="ca_description" size="50" onchange="Changed()" 
    	value="<?php echo $ca_description;?>" /></td>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td colspan="2">Association type.</td>
      <td><select name="ca_type" id="ca_type" onchange="Changed();SubmitIt('')">
          <?php 
			if ($ca_type == '') echo '<option value="" selected="selected">Select</option>';
			$sql = "SELECT lu_value, lu_text FROM lu_ca_type ";
			if ($ca_state != "NV") $sql .= 'WHERE NOT lu_value = "L" ';
			$sql .= "ORDER BY list_order";
			OptionsFromQuery($sql, 0, 1, $ca_type); 
		?>
        </select></td>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td colspan="2">Select the Specific Use of the association property.</td>
      <td><select name="ca_specific_uses" id="ca_specific_uses" onchange="ChangedSpecificUses()">
          <?php 
			if ($ca_specific_uses == '') echo '<option value="" selected="selected">Select</option>';
			$sql = "SELECT lu_value, lu_text FROM lu_specific_uses ORDER BY list_order";
			OptionsFromQuery($sql, 0, 1, $ca_specific_uses); 
		?>
        </select></td>
    </tr>
    <tr>
      <td colspan="4" style="height: 4px"></td>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td colspan="2" style="vertical-align: top">Non-Residential Uses
      <td class="adiblue" style="text-align:center;font-size:85%">
Check all that apply. If a non-residential use you need is not<br> 
listed, check "Other" and contact us to have it added.
	  </td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
    	<td colspan="2" class="adiblue" style="padding-left:20px; padding-right:10px; font-size:85%; vertical-align:top">
    		<b>NOTE: These are not "amenities" or "services". They refer to separate "units" an owner may purchase. For example, "Retail" would mean that the association has Retail units. "Swimming Pool" would refer to a recreation association for a pool. "Storage Lockers" would mean that a buyer must purchase the locker separately from his/her unit, not just have the locker available because he/she is a member of an association.<br><br>
For more information on non-residential uses, see page 632 of the <a href="https://www.fanniemae.com/content/guide/sel060518.pdf#page=652">Fannie Mae Selling Guide</a>.
    	</td>
      <td><?php	
		CheckboxTable("lu_non_residential_uses", $ca_non_residential_uses, "NonResidentialUses", 3, true);	
		?></td>
    </tr>
    <tr>
      <td><a id="assnnotes"></a>&nbsp;</td>
      <td colspan="2" style="height: 40px">Is this an age-restricted (55+) association?</td>
      <td><input type="radio" name="ca_age_restricted" id="ca_age_restricted" onclick="Changed()" 
     	value="Y" <?php if ($ca_age_restricted == 'Y') echo 'checked ';?>/>
        Yes
        <input type="radio" name="ca_age_restricted" id="ca_age_restricted" onclick="Changed()" 
      	value="N" <?php	if ($ca_age_restricted == 'N') echo 'checked ';?> />
        No </td>
    </tr>
    <tr>
      <td><a id="relations"></a>&nbsp;</td>
      <td colspan="2" style="vertical-align: top"> Notes about this association.<br>
        <span class="adiblue" style="font-size: smaller">&nbsp;&nbsp;What is here will be printed on the reports.</span></td>
      <td>
      	<a id="relationships"></a>
      	<textarea name="ca_notes" id="ca_notes" rows="4" cols="64" onchange="Changed()"><?php 
      		echo $ca_notes;?></textarea>
      </td>
    </tr>
    <tr>
      <th colspan="4">Relationships</th>
    </tr>
    
    <tr>
      <td>&nbsp;</td>
      <td colspan="2">Is this a Master, Sub or Independent association?</td>
      <td>
      	<input type="radio" name="ca_relationship" id="ca_relationship" value="M" 
      		onclick="ChangedRel('M')"<?php if ($ca_relationship == "M") echo ' checked';?> />
        Master&nbsp;
        <input type="radio" name="ca_relationship" id="ca_relationship" value="S" 
        	onclick="ChangedRel('S')"<?php if ($ca_relationship == "S") echo ' checked';?> />
        Sub&nbsp;
        <input type="radio" name="ca_relationship" id="ca_relationship" value="I" 
        	onclick="ChangedRel('I')"<?php if ($ca_relationship == "I") echo ' checked';?> />
        Independent
      </td>
    </tr>
    
    <tr id="mstrName">
      <td colspan="2">&nbsp;</td>
      <td>Name of the master association.</td>
      <td><input type="text" name="ca_master_name" id="ca_master_name" size="35" onchange="Changed()" value="<?php echo $ca_master_name;?>" /></td>
    </tr>
    
    <tr id="mstrMgmt">
      <td colspan="2">&nbsp;</td>
      <td style="vertical-align: top">Select the company which manages the master association.</td>
      <td><select name="ca_master_mgmt_firm" id="ca_master_mgmt_firm" 
      		onchange="ChangedMgmt('ca_master_mgmt_firm')"><?php
         
	  	// -2 = New, -1 = Select, 0 = NA, 1 = Unknown
			$sql = "SELECT mgmt_id, mgmt_company, mgmt_state FROM management_firms ";
			if ($mstrMgmtAll == 'N') { 
				$sql .= 'WHERE mgmt_state = "' . $ca_state . '"'
					 .  " OR mgmt_id < 3"
					 .  " OR mgmt_id = " . $ca_master_mgmt_firm . " ";
			}
			$sql .= "ORDER BY mgmt_order DESC, mgmt_state, mgmt_company";
			
			OptionGroupsFromQuery($sql, 0, 1, $ca_master_mgmt_firm, 2); ?>
            
			<optgroup label="***">
				<option value="-2">Add New Management Company</option>
            </optgroup>
        </select>
        &nbsp;
        <input type="checkbox" name="mstrMgmtAll" id="mstrMgmtAll" 
        	onclick="javascript: document.getElementById('returnTo').value='mstrMgmtAll'; 
            SubmitIt('')"<?php 
			if ($mstrMgmtAll == 'Y') echo 'checked ';?>/>Show All States
      </td>
    </tr>
    
	<tr id="mstrComp">
      <td colspan="2"></td>
      <td>
      	Are all facilities and amenities of the Master Association complete?<br>
      </td>
      <td><input type="radio" name="ca_master_facilities" id="ca_master_facilities" value="Y" <?php 
	  		if ($ca_master_facilities == "Y") echo "checked";?> onclick="Changed()" />
        Yes&nbsp;
        <input type="radio" name="ca_master_facilities" id="ca_master_facilities" value="N" <?php 
			if ($ca_master_facilities == "N") echo "checked";?> onclick="Changed()" />
        No&nbsp;
        <input type="radio" name="ca_master_facilities" id="ca_master_facilities" value="U" <?php 
			if ($ca_master_facilities == "U") echo "checked";?> onclick="Changed()" />
        Unknown&nbsp;
        <input type="radio" name="ca_master_facilities" id="ca_master_facilities" value="A" 
        	style="display:none"<?php 
			if ($ca_master_facilities == "A") echo " checked";?> onclick="Changed()" />  
      	<span class="adiblue" style="font-size:80%; padding-left:10px">
      		<b><i>Answer 'Yes' if Master has no facilities or amenities.</i></b>
      	</span>
      </td>
    </tr>    
    
    <tr id="mstrBals">
      <td colspan="2">&nbsp;</td>
      <td>Show master association balances and/or advance payments on closing statements?</td>
      <td><input type="radio" name="ca_master_balances" id="ca_master_balances" value="Y" <?php 
	  		if ($ca_master_balances == "Y") echo "checked";?> onclick="Changed()" />
        Yes&nbsp;
        <input type="radio" name="ca_master_balances" id="ca_master_balances" value="N" <?php 
			if ($ca_master_balances == 'N') echo "checked";?> onclick="Changed()" />
        No
        <input type="radio" name="ca_master_balances" id="ca_master_balances" value="A" 
        	style="display:none"<?php 
			if ($ca_master_balances == 'A') echo " checked";?> onclick="Changed()" />
      </td>
    </tr>
    
    <tr id="mstrSubs">
      	<td colspan="2">&nbsp;</td>
    	<td style="vertical-align:top; padding-top:5px">
    		List all of the sub-associations under this Master:<br>
    		<span class="adiblue" style="font-size:85%">
    			Enter each one on a separate line.
    		</span>
    	</td>
    	<td style="padding-top:5px">
    		<textarea name="ca_master_subs" id="ca_master_subs" rows="4" cols="64"
    			onchange="Changed()"><?php echo $ca_master_subs;?></textarea>
    	</td>
    </tr>
    
    <tr id="addlAssnMain">
      <td>&nbsp;</td>
      <td colspan="2" id="addlAssnTxt" style="padding-top:15px; padding-right:15px; vertical-align:top">
      	&nbsp;
      </td>
      <td style="padding-top:15px; vertical-align:top">
      	<input type="radio" name="ca_addl_assn" id="ca_addl_assn" value="Y" onclick="ChangedAddl()" 
	  		<?php if ($ca_addl_assn == "Y") echo ' checked';?> />
        Yes&nbsp;
        <input type="radio" name="ca_addl_assn" id="ca_addl_assn" value="N" onclick="ChangedAddl()" 
        	<?php if ($ca_addl_assn == "N") echo ' checked';?> />
        No
        <input type="radio" name="ca_addl_assn" id="ca_addl_assn" value="A" onclick="ChangedAddl()" 
        	<?php if ($ca_addl_assn == "A") echo ' checked';?> style="display:none" />
      </td>
    </tr>
    <tr id="addlAssnName">
      <td colspan="2">&nbsp;</td>
      <td>Name of the additional association:</td>
      <td>
      	<input type="text" name="ca_addl_assn_name" id="ca_addl_assn_name" size="35" 
      		value="<?php echo $ca_addl_assn_name;?>" onchange="Changed()" />
      </td>
    </tr>
    <tr id="addlAssnType">
      <td colspan="2">&nbsp;</td>
      <td>Additional association type (Recreation, Landscape Maint., etc.):</td>
      <td>
      	<input type="text" name="ca_addl_assn_type" id="ca_addl_assn_type" size="35" 
      		value="<?php echo $ca_addl_assn_type;?>" onchange="Changed()" />
      </td>
    </tr>
    <tr id="addlAssnFees">
      <td colspan="2">&nbsp;</td>
      <td>Does <?php if ($ca_alias > '') echo $ca_alias; else echo 'the subject association';?>
      	&nbsp;also collect the fees for this additional association?</td>
      <td>
      	<input type="radio" name="ca_addl_assn_fees" id="ca_addl_assn_fees" value="Y" onclick="Changed()" 
	  		<?php if ($ca_addl_assn_fees == "Y") echo ' checked';?> />
        Yes&nbsp;
        <input type="radio" name="ca_addl_assn_fees" id="ca_addl_assn_fees" value="N" onclick="Changed()" 
        	<?php if ($ca_addl_assn_fees == "N") echo ' checked';?> />
        No 
        <input type="radio" name="ca_addl_assn_fees" id="ca_addl_assn_fees" value="A" onclick="Changed()" 
        	<?php if ($ca_addl_assn_fees == "A") echo ' checked';?> style="display:none" />
      </td>
    </tr>
    <tr id="addlAssnMgmt">
      <td colspan="2">&nbsp;</td>
	  <td>
	  	Select the company which manages the additional association.
	  </td>
      <td><select name="ca_addl_assn_mgmt" id="ca_addl_assn_mgmt" 
      		onchange="ChangedMgmt('ca_addl_assn_mgmt')"><?php
         
	  	// -2 = New, -1 = Select, 0 = NA, 1 = Unknown
	  		$sql = "SELECT mgmt_id, mgmt_company, mgmt_state FROM management_firms ";
			if ($addlMgmtAll == 'N') { 
				$sql .= 'WHERE mgmt_state = "' . $ca_state . '"'
					 .  " OR mgmt_id < 3"
					 .  " OR mgmt_id = " . $ca_master_mgmt_firm . " ";
			}
			$sql .= "ORDER BY mgmt_state, mgmt_company";
			
			OptionGroupsFromQuery($sql, 0, 1, $ca_addl_assn_mgmt, 2); ?>
            
			<optgroup label="***">
				<option value="-2">Add New Management Company</option>
            </optgroup>
        </select>
        &nbsp;
        <input type="checkbox" name="addlMgmtAll" id="addlMgmtAll" 
        	onclick="javascript: document.getElementById('returnTo').value='addlMgmtAll'; 
            SubmitIt('')"<?php 
			if ($addlMgmtAll == 'Y') echo 'checked ';?>/>Show All States
      </td>
    </tr>

    <tr>
      <th colspan="4">Operational**</th>
    </tr>
    <tr>
      	<td>&nbsp;</td>
      	<td colspan="2">
	      	Is this association active in ResaleDocPro?
	        <input type="hidden" name="ca_active" id="ca_active" value="<?php
				echo $ca_active;?>" />
		</td>
    	<td id="activeWord" style="font-weight:bold"><?php 
			if ($ca_active == "N") {
				echo "No"; 
			} else {
				echo "Yes"; 
				if (GoodDate($ca_date_inactive)) echo " (temporarily)";
			} ?>
		</td>
    </tr>
    
    <tr>
      <td>&nbsp;</td>
      <td colspan="2">Do not accept new orders before:</td>
      <td>
      	<input type="text" name="ca_date_active" id="ca_date_active" size="11" onchange="Changed()" 
      	<?php 
			if (GoodDate($ca_date_active))  
				echo 'value="' . date('M j, Y', strtotime($ca_date_active)). '" '; 
	        if ($ca_date_active > '' && GoodDate($last_order)) echo 'disabled ';
			?>/>
	        &nbsp;
	        <?php
			if (GoodDate($ca_date_active)) {
				if (strtotime($ca_date_active) > time()) { ?>
					<span style="font-size: smaller; color: #0000FF">
						<b>No orders can be placed before this date.</b>
					</span><?php
				}
			} else { ?>
	        	<span style="font-size: smaller; color: red">
	        		<b>&larr;&nbsp;No orders can be placed for this association until this date is entered.</b> 
	        	</span><?php
			} ?>
		</td>
    </tr>
    <?php
  
  if ($ca_active == "N") { ?>
    <tr id="deactivatedRow">
      <td>&nbsp;</td>
      <td colspan="3" style="height: 24px; vertical-align: top"><span style="font-size: smaller; color: red"> <b>No orders can be processed for this association and it will not appear on any default lists.</b></span></td>
    </tr>
    <?php
  } ?>
    <tr id="deactivateLink">
      <td>&nbsp;</td>
      <td colspan="3" class="adiblue" style="padding-top:15px; padding-bottom:5px"><b><?php
	      	$txt = "To deactivate this association, ";
		  	if (!GoodDate($ca_date_inactive)) {
			  	$txt .= "enter a &quot;Do not accept new orders&quot; date ";
				$txt .= "and select the new management firm.&nbsp;&nbsp;When completed, ";
			} elseif ($ca_new_management < 1) {
				$txt .= ", select the new management firm and ";
			}
	 		echo $txt;?>click <a href="javascript:DeactivateCA()">HERE</a>.</b>
        </td>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td>&nbsp;</td>
      <td>Do not accept new orders after:&nbsp;&nbsp;<span style="font-size: smaller">(Usually the last day of a month.)</span></td>
      <td><input type="text" name="ca_date_inactive" id="ca_date_inactive" size="11" 
      		onchange="javascript: ChangedInactiveDate()" value="<?php 
		if (GoodDate($ca_date_inactive)) { 
			echo date('M j, Y', strtotime($ca_date_inactive));
		} ?>" <?php
        if ($ut != "System Admin" && $ut != "Client Admin") {
			echo 'disabled ';
		}?>/>
        &nbsp;
        <?php
		
		if (GoodDate($ca_date_inactive)) { 
			?>
        <span style="font-size: smaller; color: #0000FF"> <b>(No new orders will be accepted after this date.)</b></span>
        <?php
		} elseif ($ut == "System Admin" || $ut == "Client Admin") {
			if ($ca_active == "Y") {
				?>
        <span style="font-size: smaller; color: red"><b>&larr;&nbsp;Do not enter a date here unless you are losing this association!</b></span>
        <?php
			}
		} ?></td>
    </tr>
    <tr id="newmgmtRow">
      <td colspan="2">&nbsp;</td>
      <td style="vertical-align:top">Select the new management firm.</td>
      <td style="vertical-align:top">
        <select name="ca_new_management" id="ca_new_management" 
      		onchange="ChangedMgmt('ca_new_management')" ><?php 
			if (!GoodDate($ca_date_inactive)) {
				echo '<option value="0" selected>(n/a)</option>';
			} else {
	  			// -2 = New, -1 = Select, 0 = NA, 1 = Unknown
				OptionGroupsFromQuery($sql, 0, 1, $ca_new_management, 2); ?>
				<optgroup label="***">
					<option value="-2">Add New Management Company</option>
	            </optgroup><?php
	        } ?>
        </select>
        <span style="color:red; font-size:80%; font-weight:bold">
        	<br><i>Please</i> verify that the company you need is not already in the list
        	before you add it.
        </span>
      </td>
    </tr>
    
    <tr>
      <th colspan="4">Manager &amp; Assistants</th>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td colspan="3" class="adiblue" style="font-size:80%; padding-bottom:5px">
      	(All) means that any user of type Manager or Assistant, as applicable, can view this association.<br>
      	(None) for First Assistant means that no Assistant will have this association included in their list.<br>
      	If a specific manager/assistant is selected, this association will show only in their list.  Other<br>managers/assistants will not see it in their list.
      	(Admins can always view all associations.)<br>
      	To select a Second Assistant, you must first select a specific First Assistant.
      </td>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td colspan="2">Select the Manager assigned to this association.</td>
      <td>
      	<select name="ca_manager" id="ca_manager" onchange="ChangedManager()"<?php
      		if ($ut != "System Admin" && $ut != "Client Admin") echo ' readonly';?> >
          <?php
	  	if ($ca_manager == -1) { ?>
			<option value="-1" selected>(Select)</option><?php
		} ?>
        	<option value="0"<?php if ($ca_manager == 0) echo ' selected';?>>(Any)</option><?php
			
			$sql = "SELECT user_id, "
				 . "TRIM(CONCAT(user_last, ', ', user_first, ' ', user_middle)) AS username, "
				 . "IF (user_mgr = 'Y', 'Managers', 'Assistants') AS usergroup "
				 . "FROM users "
				 . "WHERE user_cam = " . $cam . " AND user_mgr = 'Y' "
				 . "AND NOT user_status = 'D' "
				 . "ORDER BY user_mgr, user_last, user_first, user_middle";
			OptionGroupsFromQuery($sql, 0, 1, $ca_manager, 2);
	  ?>
        </select></td>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td colspan="2">Select the First Assistant assigned to this association.</td>
      <td>
      	<select name="ca_assistant" id="ca_assistant" onchange="ChangedManager()"<?php
		  if ($ut != "System Admin" && $ut != "Client Admin") echo ' readonly';?> >
		  
			<option value="-1"<?php if ($ca_assistant == -1) echo ' selected';?>>(None)</option>
			<option value="0"<?php if ($ca_assistant == 0) echo ' selected';?>>(Any)</option><?php
			
			$sql = "SELECT user_id, "
				 . "TRIM(CONCAT(user_last, ', ', user_first, ' ', user_middle)) AS username, "
				 . "IF (user_mgr = 'Y', 'Managers', 'Assistants') AS usergroup "
				 . "FROM users "
				 . "WHERE user_cam = " . $cam . " AND (user_asst = 'Y' OR user_mgr = 'Y') "
				 . "AND NOT user_status = 'D' "
				 . "ORDER BY user_mgr, user_last, user_first, user_middle";
			OptionGroupsFromQuery($sql, 0, 1, $ca_assistant, 2);
		  ?>
        </select>
      </td>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td colspan="2">Select any Second Assistant assigned to this association.</td>
      <td>
      	<select name="ca_assistant2" id="ca_assistant2" onchange="ChangedManager()"<?php
		  if ($ut != "System Admin" && $ut != "Client Admin") echo ' readonly';?> >
			<option value="-1"<?php if ($ca_assistant2 == -1) echo ' selected';?>>(None)</option><?php
			
			$sql = "SELECT user_id, "
				 . "TRIM(CONCAT(user_last, ', ', user_first, ' ', user_middle)) AS username, "
				 . "IF (user_mgr = 'Y', 'Managers', 'Assistants') AS usergroup "
				 . "FROM users "
				 . "WHERE user_cam = " . $cam . " AND (user_asst = 'Y' OR user_mgr = 'Y') "
				 . "AND NOT user_status = 'D' "
				 . "ORDER BY user_mgr, user_last, user_first, user_middle";
			OptionGroupsFromQuery($sql, 0, 1, $ca_assistant2, 2);
		  ?>
        </select>
      </td>
    </tr>
    <tr>
      <th colspan="4">Other Settings</th>
    </tr>
    <tr id="MgmtAgency">
      <td>&nbsp;</td>
      <td colspan="2">Select the attorney/agency that handles accounts in collection. </td>
      <td>
      	<select name="ca_collections" id="ca_collections" <?php
			if ($canEdit == "N") echo 'readonly ';?>onchange="ChangedAtty('ca_collections')">
			<optgroup label=""><?php
			if ($ca_collections == -1) {	?>
				<option value="-1" selected="selected">(Select)</option><?php 
			} ?>
        	</optgroup>
        <?php
			$sql = "SELECT atty_id, atty_company, atty_state "
				. "FROM attorneys ";
			if ($attyAll == 'N' && $ca_state > '') 
				$sql .= "WHERE atty_state = '**' OR atty_state = '" . $ca_state . "'"
					.	" OR atty_id = " . $ca_collections . ' ';
			$sql .= "ORDER BY atty_state, atty_company";
			OptionGroupsFromQuery($sql, 0, 1, $ca_collections, 2);
?>
          	<optgroup label="**">
          		<option value="-2">Add New Agency/Firm</option>
          	</optgroup>
        </select>
        <?php 
		if ($ca_state > '') {	?>
        &nbsp;
        <input type="checkbox" name="attyAll" id="attyAll" 
        	onclick="javascript: document.getElementById('returnTo').value='attyAll'; SubmitIt('')" <?php
			 if ($attyAll == 'Y') echo 'checked ';?>/>
        Show All States
        <?php 	} ?></td>
    </tr>
    <tr id="inspectionsRow1">
      <td>&nbsp;</td>
      <td colspan="2"> Enable inspections for this association?<span style="font-size: smaller"><br>
        &nbsp;&nbsp;The offering/requirement of an inspection is determined by the Report type.</span></td>
      <td><input type="radio" name="ca_inspections_enable" id="ca_inspections_enable" value="Y" 
        	onclick="ChangedInsp('')" <?php
	  	if ($ca_inspections_enable == "Y") echo 'checked ';
	    if ($ut != "System Admin" && $ut != "Client Admin") echo 'readonly="readonly" ';?>/>
        Yes&nbsp;&nbsp;
        <input type="radio" name="ca_inspections_enable" id="ca_inspections_enable" value="N" 
        	onclick="ChangedInsp('')" <?php 
	  	if ($ca_inspections_enable == "N") echo 'checked ';
	    if ($ut != "System Admin" && $ut != "Client Admin") echo 'readonly="readonly" ';?>/>
        No </td>
    </tr>
    <tr id="inspectionsRow2">
      <td>&nbsp;</td>
      <td>&nbsp;</td>
      <td>Select the inspector assigned to this association.</td>
      <td><select name="ca_inspector" id="ca_inspector" onchange="Changed()"<?php 
	  if($ca_inspections_enable == 'N') echo 'readonly="readonly" ';
	  elseif ($ut != "System Admin" && $ut != "Client Admin") echo 'readonly="readonly" ';?>>
          <?php
	  	if ($ca_inspector == -1) echo '<option value="-1" selected="selected">(Select)</option>';
		echo '<option value="0"';
		if ($ca_inspector == 0) echo ' selected="selected"';
		echo '>(Any)</option>';
		$sql = "SELECT user_id, TRIM(CONCAT(user_last, ', ', user_first, ' ', user_middle)) AS username "
			 . "FROM users "
		     . "WHERE user_cam = " . $cam . " AND user_insp = 'Y' "
			 . "ORDER BY user_last, user_first, user_middle";
		OptionsFromQuery($sql, 0, 1, $ca_inspector);
	  ?>
        </select></td>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td colspan="2" style="padding-bottom:5px; padding-top:5px">
      	Reminder shown on Approve Order page:
      </td>
      <td rowspan="4" style="vertical-align:top; padding-top:5px">
      	<textarea name="ca_warning", id="ca_warning" rows="5" cols="64" 
      		onchange="ChangedWarning()"><?php echo $ca_warning;?></textarea>
      </td>
    </tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
    	<td style="font-size:smaller; margin-bottom:5px">
    		Text here will appear as a pop-up whenever approving an order for this association.
    	</td>
    </tr>
    <tr>
     	<td colspan="2">&nbsp;</td>
   		<td style="font-size:smaller; padding-left:10px">
        	<b>This info does <u>not</u> print on the reports.</b>
        </td>
	</tr>
	<tr>
    	<td colspan="2">&nbsp;</td>
   		<td style="font-size:smaller; padding-left:10px; margin-bottom:15px; color:rgb(#a00000)">
			<b>Leave <u>totally blank</u> or the reminder will pop up each time you approve an order.</b>
		</td>
    </tr>
    <tr>
      <th colspan="4">History</th>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td colspan="2">Date this association was set up in ResaleDocPro.</td>
      <td><?php if (GoodDate($ca_date_added)) echo date('Y-m-d', strtotime($ca_date_added)); else echo '(unknown)';?></td>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td colspan="2">Last order entered.</td>
      <td><?php 	
		if (GoodDate($last_order)) echo date('Y-m-d', strtotime($last_order)); 
				else echo "(Never)";?></td>
    </tr>
    
    <tr>
      <td>&nbsp;</td>
      <td colspan="2">Last update to this page.</td>
      <td><?php 	
      	if (GoodDate($ca_last_update)) echo date('Y-m-d H:i', strtotime($ca_last_update)); 
		else echo '<span style="color:red"><b>(Never)</b></span>';?>
	  </td>
    </tr>
</table>
 
<p id="verified" style="margin-top:10px; font-weight:bold; font-size:105%; text-align:center">
      	<input type="checkbox" onclick="SubmitIt('reviewed')">&nbsp;
      	I have reviewed the settings on this page and they are correct.
</p>

<table style="width:99%; border-style:none; margin-top:25px; margin-bottom:10px">
	<tr>
		<td style="width:25%; text-align:center">
			<input type="button" name="cmdPrev" id="cmdPrev" value="All Settings" 
				onclick="Cancelled('previous')" />
		</td>
		<td style="width:25%; text-align:center">
		    <input type="button" name="cmdSave" id="cmdSave" value="Save" 
		    	onclick="SaveRec()" />
		</td>
		<td style="width:25%; text-align:center">
			<input type="button" name="cmdCancel" id="cmdCancel" value="Cancel" 
		    	onclick="Cancelled('cancel')" />
		</td> 
		<td style="width:25%; text-align:center">
			<input type="button" name="cmdNext" id="cmdNext" value="Next &rarr;" 
				onclick="Cancelled('next')"/>
		</td>
	</tr>
</table>

<script type="text/javascript">

/* INITIALIZE CONTROLS
	If user is not allowed to edit, all controls are set "readOnly" but none of them
	are disabled.  This prevents having to watch changing values during the enabling/
	disabling process or setting values that should be changed based on other values.
*/
	
	ctlChanged = false;		// this is defined in adiInclude.js
	var allowEdits = "<?php echo $canEdit;?>";
	var dfltTxt = '';
	var val  = "<?php echo $ca_relationship;?>";
	var txt = '';
	
	if (val == "S") {
		txt = "<b><i><u>Aside from the Master Association</u></i></b>, can "
			+ "any member of this association be required to be a member of another association, "
			+ "e.g., recreation, landscape, etc.?";
	} else if (val == "M") {
		txt = "<b><i><u>Not including a normal Sub Association</u></i></b>, can any member of this "
			+ "association be required to be a member of another association, "
			+ "e.g., recreation, landscape, etc.?";
	} else if (val == "I") {
		txt = "Can any member of this association required to be a member of another association, "
			+ "e.g., recreation, landscape, etc.?";
	} else if (val == "L") {
		// leave blank
	} else {
		txt = '<span style="color:red; font-weight:bold">'
			"Please select this association's relationship.</span>";
	}
	document.getElementById('addlAssnTxt').innerHTML = txt;
	
	if (allowEdits == 'Y') {
		var actv = "<?php echo $ca_active;?>";
		var inac = "<?php echo $ca_date_inactive;?>";
		var uses = "<?php echo $ca_specific_uses;?>";
		var val  = "<?php echo $ca_relationship;?>";
		var ut   = "<?php echo $ut;?>";

		if (val == "S") {
			if (document.getElementById("ca_master_name").value == "(n/a)") {
				document.getElementById("ca_master_name").value = '';
				ctlChanged = true;
				dfltTxt += " - Cleared master association name.\n";
			}
	  		// -2 = New, -1 = Select, 0 = NA, 1 = Unknown
			if (document.getElementById("ca_master_mgmt_firm").value == 0) {
				SelectSet(document.adiCA1["ca_master_mgmt_firm"], "-1");
				ctlChanged = true;
				dfltTxt += " - Master management firm was '(n/a)'. Set to '(Select)'. Please select the firm.\n";
			}
			
			var comp = RadioGet(document.adiCA1['ca_master_facilities']);
			if (comp == 'A') {
				RadioSet(document.adiCA1['ca_master_facilities'], '');
				ctlChanged;
				comp = '';
			}
			if (comp == '') {
				dfltTxt += " - Please answer Master Association facilities question.\n";
			}
			if (!(document.getElementById('ca_master_subs').value == "(n/a)")) {
				document.getElementById('ca_master_subs').value = "(n/a)";
				ctlChanged = true;
				dfltTxt += " - Set list of sub-associations to '(n/a)'.\n";
			}
			document.getElementById('mstrSubs').style.display = "none";
						
		} else {
			if (!(document.getElementById("ca_master_name").value == "(n/a)")) {
				document.getElementById("ca_master_name").value = "(n/a)";
				ctlChanged = true;
				dfltTxt += " - Set the master association name to '(n/a)'.\n";
			}
			if (!(document.getElementById("ca_master_mgmt_firm").value == 0)) {
				SelectSet(document.adiCA1["ca_master_mgmt_firm"], "0");
				ctlChanged = true;
				dfltTxt += " - Cleared the master association management firm.\n";
			}
			
			if (!(RadioGet(document.adiCA1["ca_master_facilities"]) == "A")) {
				OptionSet(document.adiCA1["ca_master_facilities"], "A");
				ctlChanged = true;
				dfltTxt += " - Master facilities set to '(n/a)' due to relationship.\n";
			}

			if (!(RadioGet(document.adiCA1["ca_master_balances"]) == "A")) {
				OptionSet(document.adiCA1["ca_master_balances"], "A");
				ctlChanged = true;
				dfltTxt += " - Master balances set to 'N' due to relationship.\n";
			}

			document.getElementById('mstrName').style.display = "none";
			document.getElementById('mstrMgmt').style.display = "none";
			document.getElementById('mstrBals').style.display = "none";
			document.getElementById('mstrComp').style.display = "none";
			
			if (val == 'M') {
				// skip
			} else {
				if (!(document.getElementById('ca_master_subs').value == "(n/a)")) {
					document.getElementById('ca_master_subs').value = "(n/a)";
					ctlChanged = true;
					dfltTxt += " - Set list of sub-associations to '(n/a)'.\n";
				}
				document.getElementById('mstrSubs').style.display = "none";
			}
		}

		// Active or Inactive Association
		document.getElementById('deactivateLink').style.display = "none";
		document.getElementById('ca_date_inactive').disabled = true;
		document.getElementById('newmgmtRow').style.display = "none";
		
		if (actv == "N") {
			// Association is inactive. 
			// Date should already be there, so leave disabled.
			// Allow new management to be changed.
			document.getElementById('newmgmtRow').style.display = "";
			if (!(document.getElementById('ca_new_management').value > 0)) {
				SelectSet(document.adiCA1['ca_new_management'], -1);
				ctlChanged = true;
				dfltTxt += " - Please select the new management firm for the association.\n";
			}
		
		} else {
			// Association is active. Is it pending deactivation?
			if (inac > '') {
				// deactivation is pending.
				document.getElementById('newmgmtRow').style.display = "";
				if (!(document.getElementById('ca_new_management').value > 0)) {
					SelectSet(document.adiCA1['ca_new_management'], -1);
					ctlChanged = true;
					dfltTxt += " - Please select the new management firm for the association.\n";
				}
				if (ut == "System Admin" || ut == "Client Admin") {
					document.getElementById('deactivateLink').style.display = "";
					document.getElementById('ca_date_inactive').disabled = false;
				}
			} else {
				// active, not pending.
				if (!(document.getElementById('ca_new_management').value == 0)) {
					SelectSet(document.adiCA1['ca_new_management'], 0);
					ctlChanged = true;
					dfltTxt += " - Set new management firm to '(n/a)'.\n";
				}
				if (ut == "System Admin" || ut == "Client Admin") {
					document.getElementById('ca_date_inactive').disabled = false;
				}
			}
		}
		
		if (uses == "R") {
			if (!(document.getElementById('ca_non_residential_uses').value > "")) {
				document.getElementById('ca_non_residential_uses').value = "None";
				ctlChanged = true;
			}	
			DisableAll(document.adiCA1['nonresidentialuses'], 'None', "N");
		} else {
			DisableOne(document.adiCA1['nonresidentialuses'], 'None');
		}
		
		if (val == "L") {
			RadioSet(document.adiCA1['ca_addl_assn'], "N");
		}
		var addl = "<?php echo $ca_addl_assn;?>";
		var addlname = document.getElementById("ca_addl_assn_name").value;
		var addltype = document.getElementById("ca_addl_assn_type").value;
		var addlfees = RadioGet(document.adiCA1['ca_addl_assn_fees']);
		var addlmgmt = document.getElementById("ca_addl_assn_mgmt").value;

		document.getElementById('addlAssnMain').style.display = "";
		
		if (addl == "Y") {
			document.getElementById('addlAssnName').style.display = "";
			document.getElementById('addlAssnType').style.display = "";
			document.getElementById('addlAssnFees').style.display = "";
			document.getElementById('addlAssnMgmt').style.display = "";
			if (addlname == "(n/a)") {
				document.getElementById("ca_addl_assn_name").value = "";
				ctlChanged = true;
				dfltTxt += " - Cleared '(n/a)' from the additional association name.  Please enter the name.\n";
			}
			if (addltype == "(n/a)") {
				document.getElementById("ca_addl_assn_type").value = "";
				ctlChanged = true;
				dfltTxt += " - Cleared '(n/a)' from the additional association type.  Please enter the type.\n";
			}
			
			if (addlfees == 'A') {
				RadioSet(document.adiCA1['ca_addl_assn_fees'], '');
				addlfees = '';
				ctlChanged;
				dfltTxt += " - Cleared (n/a) from additional association fees.\n";
			}
			if (!(addlfees > '')) {
				dfltTxt += " - Please make a selection for who collects the fees for the additional "
					+ "association.\n";
			}
			if (addlmgmt < 1) {
				SelectSet(document.adiCA1['ca_addl_assn_mgmt'], -1);
				dfltTxt += " - Please select the additional association's mangement firm.\n";
				ctlChanged = true;
			}
			
		} else if (addl == "N") {
			if (!(addlname == "(n/a)")) {
				document.getElementById("ca_addl_assn_name").value = "(n/a)";
				ctlChanged = true;
				dfltTxt += " - Set additional association name to '(n/a)'.\n";
			}
			if (!(addltype == "(n/a)")) {
				document.getElementById("ca_addl_assn_type").value = "(n/a)";
				ctlChanged = true;
				dfltTxt += " - Set additional association type to '(n/a)'.\n";
			}
			if (!(addlfees == "A")) {
				RadioSet(document.adiCA1['ca_addl_assn_fees'], 'A');
				ctlChanged = true;
				dfltTxt += " - Set collecting additional association fees to '(n/a)'.\n";
			}
			if (!(addlmgmt == 0)) {
				SelectSet(document.adiCA1['ca_addl_assn_mgmt'], 0);
				ctlChanged = true;
				dfltTxt += " - Set additional association management to '(n/a)'.\n";
			}
			if (val == "L") {
				document.getElementById('addlAssnMain').style.display = "none";
			}
			document.getElementById('addlAssnName').style.display = "none";
			document.getElementById('addlAssnType').style.display = "none";
			document.getElementById('addlAssnFees').style.display = "none";
			document.getElementById('addlAssnMgmt').style.display = "none";
		}
		
		// inspections
		var insp = "<?php echo $ca_inspections_enable;?>";
		if (insp == "N") {
			document.getElementById('ca_inspector').disabled = true;
		}
		
		// assistants
		var ast1 = document.getElementById('ca_assistant');
		var ast2 = document.getElementById('ca_assistant2');
		if (ast1.value < 1) {
			if (!(ast2.value == -1)) {
				ast2.value = -1;
				ctlChanged = true;
			}
			ast2.disabled = true;
		}
		
		HighlightBlankControls(document.adiCA1);
		RestoreNotRequired();
	
		// Set buttons
		var app = "<?php if ($Approving) echo 'Y'; else echo 'N';?>";
		if (app == "Y") {
			document.getElementById('cmdNext').style.display = 'none';
			document.getElementById('cmdPrev').style.display = 'none';
		}			
		document.getElementById('cmdSave').disabled = true;
		document.getElementById('cmdCancel').disabled = true;

		if (ctlChanged || document.getElementById('saved').value == "N") {
			Changed();
		}
		
		var firstpass = "<?php if (isset($_POST['action'])) echo 'N'; else echo 'Y';?>";
		if (firstpass == "Y") {
			if (dfltTxt > '') { 
				dfltTxt = "We set the following defaults when loading this page:\n" 
					+ dfltTxt + "\nPlease verify those items and save the changes before leaving.";
				alert (dfltTxt);
			} else if (ctlChanged) {
				alert ("We have set some defaults when loading this page.  Please review the page\n"
					+ "and save the changes before leaving.");
			}
		}
		
		if (firstpass == "Y") {
			var dte1 = new Date('<?php echo date('Y-m-d', strtotime($ca_last_update));?>');
			var dte2 = new Date('2015-12-29');
			var test = "<?php echo $ca_non_residential_uses;?>";
			
			if (dte1 < dte2 && !(test == "(None)")) {
				alert("Please review the Non-Residential Uses to be sure that you are not "
					+ "including an 'amenity' or a 'service' as a non-residential use.");
			} 
		}
				
	} else {
		// Make all controls except buttons readOnly.
		ReadOnlyAllControls(document.adiCA1); 
		// Hide Save & Cancel
		document.getElementById('cmdSave').style.display = "none";
		document.getElementById('cmdCancel').style.display = "none";
		// Hide verification line
		document.getElementById('verified').style.display = "none";
	}
	
	if (document.getElementById('ca_active').value == "N") {
		document.getElementById('activeWord').style.color = "red";
	}
	
	var insp = "<?php echo $cam_inspections_enable;?>"
	if (insp == "N") {
		document.getElementById('inspectionsRow1').style.display = "none";
		document.getElementById('inspectionsRow2').style.display = "none";		
	}
	
	var reqd = "<?php echo $reqd;?>";
	if (reqd > '') alert(reqd);
		
	var txt = "<?php echo $val;?>";
	if (txt > '') alert(txt);

	var txt2 = "<?php echo $expiredText;?>";
	if (txt2 > '') alert(txt2);
	
// Remove "(n/a)" and "(See included document.") from Attorneys list.	
	SelectItemRemove(document.adiCA1['ca_collections'], '(n/a)');
	SelectItemRemove(document.adiCA1['ca_collections'], '(See included document.)');
	SelectItemRemove(document.adiCA1['ca_collections'], '(Insurance Company)');
	
	document.getElementById("action").value = '';
	
	var rtn = document.getElementById('returnTo').value;
	if (rtn > '') {
		document.getElementById(rtn).focus();
		document.getElementById('returnTo').value = '';
	}
	
</script>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
