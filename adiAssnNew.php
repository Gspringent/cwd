<?php
include_once("adiInclude.php");
SessionSet(false, "adiAssnNew");

// Test for active session:
if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("AssnNew: Restricted access.");

//This is set when inserts are complete.
if (isset($_SESSION['sn_new_assn']))	unset($_SESSION['sn_new_assn']);	

/*
	Creates new CA1 - CA9 records, plus NC & PA records when needed.
	Allows user to copy data from an existing CA to the new CA.
	
	NOTE: SQL errors are handled differently on this page.

	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2020-07-01
		Set certain defaults for HMC/PMC when creating new assn.
		Had not allowed for ca_legal_lien_construction being moved from ca5 to ca4. Fixed.
	2020-02-08
		Don't copy FHA values to new association.
	2020-01-28
		Removed ca_loan_FNMA & ca_loan_FNMA_expire from copy. They are no 
		  longer included in CA9.
	2017-09-07
		Removed all logic relating to table nc_realtors. It is no longer used.
	2017-08-02
		Added SessionSet(), verified/fixed all window.location.replace, removed
			any SessionLink due to using global $sid.
	2017-03-21
		Bruce checked for PHP 7 changes.  None needed.
	2016-02-17
		Added new field field ca_ins_flood_NFIP_max.
		Renamed old field ca_ins_flood_100_pct to ca_ins_flood_80_pct.
	2015-08-12
		Added logic to support new field ca_assistant2.
	2015-06-09
		Added another field.  Added write_close for session.
	2015-06-05
		Added new fields to CA7, CA9.  
		Bypassed all NC Realtor logic.
	2014-12-22
		Upgraded to HTML 5/CSC 2.2.
		Fixed bug logging error when PA association added.
	2015-03-05 23:03:02
		Processed by HTML_to_CSS.
	2015-02-26 21:02:33
		Processed by HTML_to_CSS.
*/

// Navigation.
// Page is not put because you don't want to come back here.

// Get session vars.
if ($_SESSION['sn_client'] > 0) {
	$cam 		= $_SESSION['sn_client'];
} else {
	$cam 		= $_SESSION['sn_assn_cam']; 
}

// Load variables.
$_SESSION['sn_assn'] = -1;

$un			= $_SESSION['sn_user_id'];
$ut 		= $_SESSION['sn_user_type'];
$msg		= '';
$err		= '';
$lnk		= '';
$camname	= '';

$action 	= NullPost('action');
$selectedCA = NullPost('selectedCA', -1);
$newName 	= NullPost('newName');
$oldName	= NullPost('oldName');
$newCode	= NullPost('newCode');
$oldCode	= NullPost('oldCode');
$newState 	= NullPost('newState', '??');
$conn 		= ConnectDB();
$aryStates	= array();

if ($action == "cancel") 
	$err = 'Operation cancelled.  New association was not added.';
if ($un < 1 || $cam < 1)
	$err = 'Invalid info passed.  Cannot add new association.';
if ($ut <> "Client Admin" && $ut <> "System Admin")	
	$err = 'You are not authorized to add a new association.';


if ($err == '') {
	$sql = "SELECT cam_alias, cam_states_serviced FROM cam WHERE cam_id = " . $cam;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve states serviced.";
	} else {
		$row = mysqli_fetch_row($qry);
		$row = ReadPrep($row);
		$camname = HTMLPrep($row[0]); 
		$states = $row[1];

		if ($states > '') $aryStates = explode(",", $states);	
		else $err = "You must complete States Serviced on the Client Setup "
			. "page before you can add an association.";

		mysqli_free_result($qry);
	}
}

if (count($aryStates) == 1) {
	$newState = $aryStates[0];
}

// VALIDATION
if ($err == '' && isset($_POST['cmdSubmit'])) {
	if (!$newState > '' || $newState == "??") {
		$msg = "\\nPlease enter/select a state.";
	}
	if (!$newName > '') $msg .= "\\nYou must enter the name of the new association.";
	if ($newCode > '') {
		$newUpper = strtoupper($newCode);
		$sql = "SELECT ca_name FROM ca1 "
			 . "WHERE ca_cam = " . $cam
			 . ' AND UCASE(ca_clients_id) = "' . $newUpper . '"';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Error checking for duplicate association code.  Contact Tech Support.";
		} else {
			if (mysqli_num_rows($qry) > 0) {
				$row = mysqli_fetch_row($qry);
				$msg .= "\\n" . $row[0] . " already uses code '" . $newCode . "'.\\n"
					. "Please pick another code for the new association or cancel adding this "
					. "one and change the one in the current association.";
			}
			mysqli_free_result($qry);	
		}
		
	} else {
		$msg .= "\\nYou must provide the code in your accounting system for the new association.";
	}
	if ($msg > '') $msg = "Please correct the following, then try again:" . $msg;
}

if ($err == '' && $msg == '' && isset($_POST['cmdSubmit'])) {
	// Add the records to ca1 - ca9.  If not blank records, update accordingly. 
	// Test for NC and, if found, add NC Realtor.
	// Test for PA and, if found, add PA Data.	
	
	$sql = 'INSERT INTO ca1 ( ca_active, ca_name, ca_cam, ca_clients_id, ca_alias, ca_state, ca_date_added ) '
		 . 'VALUES ( "Y", "' . $newName . '", ' . $cam . ', "' . $newCode . '", "' . $newName . '", '
		 . '"' . $newState . '", '
		 .  "'" . date('Y-m-d H:i:s', time()) . "' )";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not add new record to ca1.  Cannot continue. Please contact Tech Support.";
	} else {
		$id = mysqli_insert_id($conn);
	}

	if ($err == '') {
		// Add other records:
		for ($x = 2; $x <= 9; $x++) {
			$sql = 'INSERT INTO ca' . $x . ' ( ca_id, ca_cam ) VALUES ( ' . $id . ', ' . $cam  . ' )';
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$txt = mysqli_error($conn);
				if (stripos($txt, "Duplicate entry") === false) {
					$err .= "\\nCould not add new record to ca" . $x . ".";
					trigger_error("Could not add new record:\n  Err: " . mysqli_error($conn)
						. "\n  SQL: " . $sql . "\n");
				}
			}
		}
		if ($newState == "PA") {
			// Defaults set all other applicable fields.
			$sql = 'INSERT INTO pa_data ( ca_id, ca_cam ) VALUES ( ' . $id . ', ' . $cam  . ' )';
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$err .= "\\nCould not add new record to PA Addendum table.";
			}
		}
		
		if ($err > '') $err .= "\\n\\nPlease contact Tech Support."; 
	}
	
	if ($err == '' && $selectedCA > 0) {
		// Update needed fields using data from selected association.
		// First, get the data.
		for ($x = 1; $x < 10; $x++) {
			$sql = "SELECT * FROM ca" . $x . " WHERE ca_id = " . $selectedCA;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$msg .= "Could not retrieve the data from ca" . $x . " to copy.\\n";
			} else {
				$row = mysqli_fetch_assoc($qry);
				extract($row);
				mysqli_free_result($qry);
			}
		}
		if ($msg > '') $msg .= "\\nYou must enter the new association's information manually.";
		
		if ($msg == '') {
			// Update applicable fields in records.
			// ca1:
			$sql = 'UPDATE `ca1` SET '
				.	'ca_type = "'				. $ca_type . '", '
				.	'ca_specific_uses = "'		. $ca_specific_uses . '", '
				.	'ca_age_restricted = "'		. $ca_age_restricted . '", '
				.	'ca_relationship = "'		. $ca_relationship . '", '
				.	'ca_master_balances = "'	. $ca_master_balances . '", '
				.	'ca_manager = "'			. $ca_manager . '", '
				.	'ca_assistant = "'			. $ca_assistant . '", '
				.	'ca_assistant2 = "'			. $ca_assistant2 . '", '
				.	'ca_inspections_enable = "'	. $ca_inspections_enable . '", '
				.	'ca_inspector = "'			. $ca_inspector . '", '
				.	'ca_collections = "'		. $ca_collections . '" '
				.	'WHERE ca_id = ' . $id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$msg .= "\\nCould not update new data in ca1.";
				trigger_error("Could not update CA1:\n  Err: " . mysqli_error($conn)
					. "\n  SQL: " . $sql . "\n");
			}
			
			// ca2: All but ca_rental_pool_number.
			$sql = 'UPDATE `ca2` SET '
			  . 'ca_facilities_list = "' . $ca_facilities_list . '", '
			  . 'ca_facilities_other = "' . $ca_facilities_other . '", '
			  . 'ca_facilities_complete = "' . $ca_facilities_complete . '", '
			  . 'ca_facilities_bond = "' . $ca_facilities_bond . '", '
			  . 'ca_facilities_ownership = "' . $ca_facilities_ownership . '", '
			  . 'ca_facilities_sole_use = "' . $ca_facilities_sole_use . '", '
			  . 'ca_facilities_required = "' . $ca_facilities_required . '", '
			  . 'ca_facilities_security = "' . $ca_facilities_security . '", '
			  . 'ca_parking_types = "' . $ca_parking_types . '", '
			  . 'ca_parking_fee = "' . $ca_parking_fee . '", '
			  . 'ca_parking_attached = "' . $ca_parking_attached . '", '
			  . 'ca_parking_ownership = "' . $ca_parking_ownership . '", '
			  . 'ca_parking_assigned = "' . $ca_parking_assigned . '", '
			  . 'ca_parking_restrictions = "' . $ca_parking_restrictions . '", '
			  . 'ca_utilities_included = "' . $ca_utilities_included . '", '
			  . 'ca_utilities_common = "' . $ca_utilities_common . '", '
			  . 'ca_utilities_gas = "' . $ca_utilities_gas . '", '
			  . 'ca_utilities_electricity = "' . $ca_utilities_electricity . '", '
			  . 'ca_utilities_water = "' . $ca_utilities_water . '", '
			  . 'ca_rules_restrictions = "' . $ca_rules_restrictions . '", '
			  . 'ca_rules_changes_ext = "' . $ca_rules_changes_ext . '", '
			  . 'ca_rules_changes_int = "' . $ca_rules_changes_int . '", '
			  . 'ca_rules_application = "' . $ca_rules_application . '", '
			  . 'ca_rules_refusal = "' . $ca_rules_refusal . '", '
			  . 'ca_rules_lien_asmts = "' . $ca_rules_lien_asmts . '", '
			  . 'ca_rules_foreclose = "' . $ca_rules_foreclose . '", '
			  . 'ca_rules_grievance_method = "' . $ca_rules_grievance_method . '", '
			  . 'ca_rental_rules = "' . $ca_rental_rules . '", '
			  . 'ca_rental_prohibited = "' . $ca_rental_prohibited . '", '
			  . 'ca_rental_application = "' . $ca_rental_application . '", '
			  . 'ca_rental_daily = "' . $ca_rental_daily . '", '
			  . 'ca_rental_weekly = "' . $ca_rental_weekly . '", '
			  . 'ca_rental_limited_num = "' . $ca_rental_limited_num . '", '
			  . 'ca_rental_services_provided = "' . $ca_rental_services_provided . '", '
			  . 'ca_rental_required = "' . $ca_rental_required . '", '
			  . 'ca_rental_desk = "' . $ca_rental_desk . '", '
			  . 'ca_rental_pool = "' . $ca_rental_pool . '", '
			  . 'ca_rental_pool_mandatory = "' . $ca_rental_pool_mandatory . '" '
			  . 'WHERE ca_id = ' . $id;			
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$msg .= "\\nCould not update new data in ca2.";
				trigger_error("Could not update CA2:\n  Err: " . mysqli_error($conn)
					. "\n  SQL: " . $sql . "\n");
			}
			
			// ca3: Limited fields are updated.
			$sql = 'UPDATE `ca3` SET '
			  . 'ca_asmt_how = "' . $ca_asmt_how . '", '
			  . 'ca_asmt_reg_int = "' . $ca_asmt_reg_int . '", '
			  . 'ca_asmt_declarant = "' . $ca_asmt_declarant . '", '
			  . 'ca_asmt_declarant_reserves = "' . $ca_asmt_declarant_reserves . '", '
			  . 'ca_late_type = "' . $ca_late_type . '", '
			  . 'ca_late_percent = "' . $ca_late_percent . '", '
			  . 'ca_late_fixed = "' . $ca_late_fixed . '", '
			  . 'ca_late_days = "' . $ca_late_days . '", '
			  . 'ca_late_min = "' . $ca_late_min . '", '
			  . 'ca_late_max = "' . $ca_late_max . '", '
			  . 'ca_late_interest = "' . $ca_late_interest . '", '
			  . 'ca_late_notes = "' . $ca_late_notes . '" '
			  . 'WHERE ca_id = ' . $id;			
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$msg .= "\\nCould not update new data in ca3.";
				trigger_error("Could not update CA3:\n  Err: " . mysqli_error($conn)
					. "\n  SQL: " . $sql . "\n");
			}
			
			// ca4: Don't update dates.
			$sql = 'UPDATE `ca4` SET '
			  . 'ca_land_ownership = "' 			. $ca_land_ownership . '", '
			  . 'ca_land_special_tax_district = "' 	. $ca_land_special_tax_district . '", '
			  . 'ca_land_use_conforming = "' 		. $ca_land_use_conforming . '", '
			  . 'ca_land_use_no_rebuild = "' 		. $ca_land_use_no_rebuild . '", '
			  . 'ca_land_use_restricted = "' 		. $ca_land_use_restricted . '", '
			  . 'ca_land_use_restrictions = "' 		. $ca_land_use_restrictions . '", '
			  . 'ca_legal_lien_construction = "'	. $ca_legal_lien_construction . '", '
			  . 'ca_const_multi_unit_deed = "' 		. $ca_const_multi_unit_deed . '", '
			  . 'ca_const_bldgs_2to4 = "' 			. $ca_const_bldgs_2to4 . '", '
			  . 'ca_const_400_or_less = "' 			. $ca_const_400_or_less . '", '
			  . 'ca_const_bldgs_height = "' 		. $ca_const_bldgs_height . '", '
			  . 'ca_const_bldgs_max_stories = "' 	. $ca_const_bldgs_max_stories . '", '
			  . 'ca_const_bldgs_attached = "' 		. $ca_const_bldgs_attached . '", '
			  . 'ca_control_turned_over = "' 		. $ca_control_turned_over . '", '
			  . 'ca_control_master = "' 			. $ca_control_master . '" '
			  . 'WHERE ca_id = ' . $id;			
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$msg .= "\\nCould not update new data in ca4.";
				trigger_error("Could not update CA4:\n  Err: " . mysqli_error($conn)
					. "\n  SQL: " . $sql . "\n");
			}
			
			// ca5: Limited update.
			$sql = 'UPDATE `ca5` SET '
			  . 'ca_legal_meeting_month = "' . $ca_legal_meeting_month . '", '
			  . 'ca_legal_lien_subordinate = "' . $ca_legal_lien_subordinate . '", '
			  . 'ca_legal_lien_assess_months = "' . $ca_legal_lien_assess_months . '", '
			  . 'ca_legal_long_term_xfer = "' . $ca_legal_long_term_xfer . '", '
			  . 'ca_mgmt_type = "' . $ca_mgmt_type . '", '
			  . 'ca_mgmt_site = "' . $ca_mgmt_site . '", '
			  . 'ca_mgmt_contract_term = "' . $ca_mgmt_contract_term . '", '
			  . 'ca_mgmt_terminate_months = "' . $ca_mgmt_terminate_months . '", '
			  . 'ca_mgmt_cam_monies = "' . $ca_mgmt_cam_monies . '", '
			  . 'ca_mgmt_cam_reserves = "' . $ca_mgmt_cam_reserves . '", '
			  . 'ca_mgmt_cam_separate_accts = "' . $ca_mgmt_cam_separate_accts . '" '
			  . 'WHERE ca_id = ' . $id;			
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$msg .= "\\nCould not update new data in ca5.";
				trigger_error("Could not update CA5:\n  Err: " . mysqli_error($conn)
					. "\n  SQL: " . $sql . "\n");
			}
			// ca6: Very limited update due to financial info.
			$sql = 'UPDATE `ca6` SET '
			  . 'ca_fin_reporting = "' . $ca_fin_reporting . '", '
			  . 'ca_fin_budget_beg_month = "' . $ca_fin_budget_beg_month . '", '
			  . 'ca_fin_reserves_10_pct = "' . $ca_fin_reserves_10_pct . '", '
			  . 'ca_fin_bank_stmts = "' . $ca_fin_bank_stmts . '", '
			  . 'ca_fin_separate_accts = "' . $ca_fin_separate_accts . '", '
			  . 'ca_fin_annual_exam_type = "' . $ca_fin_annual_exam_type . '", '
			  . 'ca_fin_sigs_operating = "' . $ca_fin_sigs_operating . '", '
			  . 'ca_fin_funds_access = "' . $ca_fin_funds_access . '", '
			  . 'ca_fin_reserves_2_sigs = "' . $ca_fin_reserves_2_sigs . '", '
			  . 'ca_fin_reserves_study = "' . $ca_fin_reserves_study . '" '
			  . 'WHERE ca_id = ' . $id;			
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$msg .= "\\nCould not update new data in ca6.";
				trigger_error("Could not update CA6:\n  Err: " . mysqli_error($conn)
					. "\n  SQL: " . $sql . "\n");
			}
			
			// ca7: Insurance coverages are likely to be similar, so almost all fields are copied.
			if (!GoodDate($ca_ins_prop_expires)) $prop_expires = "NULL";
			else $prop_expires = "'" . date('Y-m-d', strtotime($ca_ins_prop_expires)) . "'";
			if (strlen('' . $ca_ins_prop_premium) == 0) 	$ca_ins_prop_premium = "NULL";
			if (strlen('' . $ca_ins_prop_fincge) == 0) 		$ca_ins_prop_fincge = "NULL";
			if (strlen('' . $ca_ins_prop_limit) == 0) 		$ca_ins_prop_limit = "NULL";
			if (strlen('' . $ca_ins_prop_ded) == 0) 		$ca_ins_prop_ded = "NULL";
			if (strlen('' . $ca_ins_liability_limit) == 0) 	$ca_ins_liability_limit = "NULL";
			if (strlen('' . $ca_ins_liability_ded) == 0) 	$ca_ins_liability_ded = "NULL";
			if (strlen('' . $ca_ins_umbrella_limit) == 0) 	$ca_ins_umbrella_limit = "NULL";
			if (strlen('' . $ca_ins_umbrella_ded) == 0) 	$ca_ins_umbrella_ded = "NULL";
			if (strlen('' . $ca_ins_directors_limit) == 0) 	$ca_ins_directors_limit = "NULL";
			if (strlen('' . $ca_ins_directors_ded) == 0) 	$ca_ins_directors_ded = "NULL";
			if (strlen('' . $ca_ins_fidelity_limit) == 0) 	$ca_ins_fidelity_limit = "NULL";
			if (strlen('' . $ca_ins_fidelity_ded) == 0) 	$ca_ins_fidelity_ded = "NULL";
			if (strlen('' . $ca_ins_fidelity_premium) == 0) $ca_ins_fidelity_premium = "NULL";
			
			$sql = 'UPDATE `ca7` SET '
			  . 'ca_ins_owner_type = "' 		. $ca_ins_owner_type . '", '
			  . 'ca_ins_ded_funds = "' 			. $ca_ins_ded_funds . '", '
			  . 'ca_ins_ded_large = "' 			. $ca_ins_ded_large . '", '
			  . 'ca_ins_ded_owner = "' 			. $ca_ins_ded_owner . '", '
			  . 'ca_ins_ded_budgeted = "' 		. $ca_ins_ded_budgeted . '", '
			  . 'ca_ins_reporting = "' 			. $ca_ins_reporting . '", '
			  . 'ca_ins_agent_user_id = "' 		. $ca_ins_agent_user_id . '", '
			  . 'ca_ins_agency_contact = "' 	. $ca_ins_agency_contact . '", '
			  . 'ca_ins_agency_name = "' 		. $ca_ins_agency_name . '", '
			  . 'ca_ins_agency_addr = "' 		. $ca_ins_agency_addr . '", '
			  . 'ca_ins_agency_csz = "' 		. $ca_ins_agency_csz . '", '
			  . 'ca_ins_agency_phone = "' 		. $ca_ins_agency_phone . '", '
			  . 'ca_ins_agency_fax = "' 		. $ca_ins_agency_fax . '", '
			  . 'ca_ins_agency_email = "' 		. $ca_ins_agency_email . '", '
			  . 'ca_ins_prop = "' 				. $ca_ins_prop . '", '
			  . 'ca_ins_prop_expires = ' 		. $prop_expires . ', '
			  .	'ca_ins_prop_carrier = "'		. $ca_ins_prop_carrier . '", '
			  .	'ca_ins_prop_premium = '		. $ca_ins_prop_premium . ', '
			  . 'ca_ins_prop_fincge = '			. $ca_ins_prop_fincge . ', '
			  . 'ca_ins_prop_common_units = "' 	. $ca_ins_prop_common_units . '", '
			  . 'ca_ins_prop_walls_in = "' 		. $ca_ins_prop_walls_in . '", '
			  . 'ca_ins_prop_pooled = "' 		. $ca_ins_prop_pooled . '", '
			  . 'ca_ins_prop_coinsurance = "' 	. $ca_ins_prop_coinsurance . '", '
			  . 'ca_ins_prop_primary = "' 		. $ca_ins_prop_primary . '", '
			  . 'ca_ins_prop_lost_rent = "' 	. $ca_ins_prop_lost_rent . '", '
			  . 'ca_ins_prop_first_named = "' 	. $ca_ins_prop_first_named . '", '
			  . 'ca_ins_prop_replacement = "' 	. $ca_ins_prop_replacement . '", '
			  . 'ca_ins_prop_agreed_amt = "' 	. $ca_ins_prop_agreed_amt . '", '
			  . 'ca_ins_prop_limit = ' 			. $ca_ins_prop_limit . ', '
			  . 'ca_ins_prop_ded = ' 			. $ca_ins_prop_ded . ', '
			  . 'ca_ins_prop_blanket = "'		. $ca_ins_prop_blanket . '", '
			  
			  . 'ca_ins_liability = "' 			. $ca_ins_liability . '", '
			  . 'ca_ins_liability_limit = ' 	. $ca_ins_liability_limit . ', '
			  . 'ca_ins_liability_ded = ' 		. $ca_ins_liability_ded . ', '
			  
			  . 'ca_ins_umbrella = "' 			. $ca_ins_umbrella . '", '
			  . 'ca_ins_umbrella_limit = ' 		. $ca_ins_umbrella_limit . ', '
			  . 'ca_ins_umbrella_ded = ' 		. $ca_ins_umbrella_ded . ', '
			  . 'ca_ins_umbrella_extend = "'	. $ca_ins_umbrella_extend . '", '
			  
			  . 'ca_ins_directors = "' 			. $ca_ins_directors . '", '
			  . 'ca_ins_directors_limit = ' 	. $ca_ins_directors_limit . ', '
			  . 'ca_ins_directors_ded = ' 		. $ca_ins_directors_ded . ', '
			  . 'ca_ins_directors_cam_named = "' . $ca_ins_directors_cam_named . '", '
			  
			  . 'ca_ins_fidelity = "' 			. $ca_ins_fidelity . '", '
			  . 'ca_ins_fidelity_limit = ' 		. $ca_ins_fidelity_limit . ', '
			  . 'ca_ins_fidelity_ded = ' 		. $ca_ins_fidelity_ded . ', '
			  . 'ca_ins_fidelity_cam_named = "' . $ca_ins_fidelity_cam_named . '", '
			  . 'ca_ins_fidelity_premium = '	. $ca_ins_fidelity_premium . ', '
			  . 'ca_ins_fidelity_carrier = "'	. $ca_ins_fidelity_carrier . '", '
			  
			  . 'ca_ins_flood_reqd = "' 		. $ca_ins_flood_reqd . '", '
			  . 'ca_ins_flood_policy = "' 		. $ca_ins_flood_policy . '", '
			  . 'ca_ins_flood_80_pct = "' 		. $ca_ins_flood_80_pct . '", '
			  . 'ca_ins_flood_NFIP_max = "'		. $ca_ins_flood_NFIP_max . '", '
			  
			  . 'ca_ins_earthquake = "' 		. $ca_ins_earthquake . '", '
			  . 'ca_ins_earthquake_ded = "' 	. $ca_ins_earthquake_ded . '", '
			  . 'ca_ins_windstorm = "' 			. $ca_ins_windstorm . '", '
			  . 'ca_ins_windstorm_ded = "' 		. $ca_ins_windstorm_ded . '", '
			  . 'ca_ins_mechanical = "' 		. $ca_ins_mechanical . '", '
			  . 'ca_ins_workers_comp = "' 		. $ca_ins_workers_comp . '", '
			  . 'ca_ins_other = "' 				. $ca_ins_other . '", '
			  .	'ca_ins_notes = "'				. $ca_ins_notes . '" '
			  . 'WHERE ca_id = ' . $id;			
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$msg .= "\\nCould not update new data in ca7.";
				trigger_error("Could not update CA7:\n  Err: " . mysqli_error($conn)
					. "\n  SQL: " . $sql . "\n");
			}
			
			// ca8: Except for dollar amounts, closing info also likely to be similar.
			$sql = 'UPDATE `ca8` SET '
			  . 'ca_closing_spcl_asmt = "' 	. $ca_closing_spcl_asmt . '", '
			  . 'ca_closing_xfer_fee = "' 	. $ca_closing_xfer_fee . '", '
			  . 'ca_closing_xfer_link = "' 	. $ca_closing_xfer_link . '", '
			  . 'ca_closing_advance = "' 	. $ca_closing_advance . '", '
			  . 'ca_closing_asmt_num = "' 	. $ca_closing_asmt_num . '", '
			  . 'ca_closing_spcl_num = "' 	. $ca_closing_spcl_num . '", '
			  . 'ca_closing_mstr_num = "' 	. $ca_closing_mstr_num . '", '
			  . 'ca_closing_addl_num = "' 	. $ca_closing_addl_num . '", '
			  . 'ca_closing_park_num = "' 	. $ca_closing_park_num . '", '
			  . 'ca_closing_other_num = "' 	. $ca_closing_other_num . '", '
			  . 'ca_closing_asmt_int = "' 	. $ca_closing_asmt_int . '", '
			  . 'ca_closing_spcl_int = "' 	. $ca_closing_spcl_int . '", '
			  . 'ca_closing_mstr_int = "' 	. $ca_closing_mstr_int . '", '
			  . 'ca_closing_addl_int = "' 	. $ca_closing_addl_int . '", '
			  . 'ca_closing_park_int = "' 	. $ca_closing_park_int . '", '
			  . 'ca_closing_other_int = "'	. $ca_closing_other_int . '", '
			  . 'ca_closing_addl_desc = "' 	. $ca_closing_addl_desc . '", '
			  . 'ca_closing_other_desc = "' . $ca_closing_other_desc . '", '
			  . 'ca_closing_capital_amt = "' 	. $ca_closing_capital_amt . '", '
			  . 'ca_closing_capital_desc = "' 	. $ca_closing_capital_desc . '", '
			  . 'ca_closing_deposit_amt = "' 	. $ca_closing_deposit_amt . '", '
			  . 'ca_closing_deposit_desc = "' 	. $ca_closing_deposit_desc . '", '
			  . 'ca_closing_fixed_amt = "' 		. $ca_closing_fixed_amt . '", '
			  . 'ca_closing_fixed_desc = "' 	. $ca_closing_fixed_desc . '", '
			  . 'ca_closing_proration = "' 		. $ca_closing_proration . '", '
			  . 'ca_closing_msg = "' 			. $ca_closing_msg . '" '
			  . 'WHERE ca_id = ' . $id;			
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$msg .= "\\nCould not update new data in ca8.";
				trigger_error("Could not update CA8:\n  Err: " . mysqli_error($conn)
					. "\n  SQL: " . $sql . "\n");
			}
			
			// ca9: Copy everything but ID numbers, unit counts and bankruptcy info.
			$sql = 'UPDATE `ca9` SET '
			  . 'ca_loan_foreclosure = "' . $ca_loan_foreclosure . '", '
			  . 'ca_loan_foreclosure_months = "' . $ca_loan_foreclosure_months . '", '
			  . 'ca_loan_ineligible1 = "' . $ca_loan_ineligible1 . '", '
			  . 'ca_loan_ineligible2 = "' . $ca_loan_ineligible2 . '", '
			  . 'ca_loan_ineligible3 = "' . $ca_loan_ineligible3 . '", '
			  . 'ca_loan_ineligible4 = "' . $ca_loan_ineligible4 . '", '
			  . 'ca_loan_ineligible5 = "' . $ca_loan_ineligible5 . '", '
			  . 'ca_loan_ineligible6 = "' . $ca_loan_ineligible6 . '", '
			  . 'ca_loan_ineligible7 = "' . $ca_loan_ineligible7 . '", '
			  . 'ca_loan_ineligible8 = "' . $ca_loan_ineligible8 . '", '
			  . 'ca_loan_ineligible9 = "' . $ca_loan_ineligible9 . '", '
			  . 'ca_loan_restricted_occupancy = "' . $ca_loan_restricted_occupancy . '", '
			  . 'ca_loan_hotel_services = "' . $ca_loan_hotel_services . '", '
			  . 'ca_loan_bus_ownership = "' . $ca_loan_bus_ownership . '", '
			  . 'ca_loan_common_leased = "' . $ca_loan_common_leased . '", '
			  . 'ca_loan_securities = "' . $ca_loan_securities . '", '
			  . 'ca_loan_promotion = "' . $ca_loan_promotion . '", '
			  . 'ca_loan_nonconforming = "' . $ca_loan_nonconforming . '", '
			  . 'ca_loan_seller_excesses = "' . $ca_loan_seller_excesses . '" '
			  . 'WHERE ca_id = ' . $id;			
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$msg .= "\\nCould not update new data in ca9.";
				trigger_error("Could not update CA9:\n  Err: " . mysqli_error($conn)
					. "\n  SQL: " . $sql . "\n");
			}
			
			if ($newState == "PA" && $ca_state == "PA") {
				$sql = "SELECT * FROM pa_data WHERE ca_id = " . $selectedCA;
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					$msg .= "\\nError retrieving new PA Data record.  Update that info manually.";
					trigger_error("Could not fetch PA data:\n  Err: " . mysqli_error($conn)
						. "\n  SQL: " . $sql . "\n");
				} elseif ($mysqli_num_rows($qry) == 0) {
					$msg .= "\\nNo new PA Data record found. Add that info manually if it is needed.";
					mysqli_free_result($qry);
				
				} else {
					$row = mysqli_fetch_assoc($qry);
					extract($row);
					$sql = 'UPDATE `pa_data` SET '
					  . 'pa_next_fiscal_year = "' . $pa_next_fiscal_year . '", '
					  . 'pa_reserves_capital_expenditures = "' . $pa_reserves_capital_expenditures . '", '
					  . 'pa_first_project_text = "' . $pa_first_project_text . '", '
					  . 'pa_first_project_amount = "' . $pa_first_project_amount . '", '
					  . 'pa_second_project_text = "' . $pa_second_project_text . '", '
					  . 'pa_second_project_amount = "' . $pa_second_project_amount . '", '
					  . 'pa_association_voting_type = "' . $pa_association_voting_type . '", '
					  . 'pa_terminate_agreement = "' . $pa_terminate_agreement . '", '
					  . 'pa_terminate_agreement_outstanding = "' . $pa_terminate_agreement_outstanding . '", '
					  . 'pa_can_be_master = "' . $pa_can_be_master . '", '
					  . 'pa_part_of_master = "' . $pa_part_of_master . '", '
					  . 'pa_special_declarant_right = "' . $pa_special_declarant_right . '", '
					  . 'pa_special_declarant_right_text = "' . $pa_special_declarant_right_text . '", '
					  . 'pa_financial_statement = "' . $pa_financial_statement . '", '
					  . 'pa_financial_statement_date = "' . $pa_financial_statement_date . '", '
					  . 'pa_operating_budget = "' . $pa_operating_budget . '", '
					  . 'pa_judgement_statement = "' . $pa_judgement_statement . '", '
					  . 'pa_insurance_schedule = "' . $pa_insurance_schedule . '" '
					  . 'WHERE ca_id = ' . $id;						
					$qry = mysqli_query($conn, $sql);
					if (!$qry) {
						$msg .= "\\nCould not update the new PA Data record. Please do so manually.";
						trigger_error("Could not update PA Data:\n  Err: " . mysqli_error($conn)
							. "\n  SQL: " . $sql . "\n");
					} // end of error							}			
				} // end of else new record returned for updating
			} // end of is PA test
			
			if ($msg > '') {
				$msg = "The new association was added but some of the information from the existing association could not be copied:\\n" 
					 . $msg . "\\n\\nYou should review all of the settings for the new association.";
			}
  		}
	} // end of selected CA > 0
	
	if ($cam == 8 || $cam == 495) {
		/*
			Per Tish, set defaults for HMC/PMC
			Age restricted (55+) = no for all 	(ca1.ca_age_restricted)
			Right of first refusal = no for all	(ca2.ca_rules_refusal)
			ca5.ca_mgmt_site: Manager on site = no for all
			ca5.ca_mgmt_cam_monies: Does the management firm receive and disburse all funds = yes for all
			ca5.ca_mgmt_cam_reserves: Authority to draw checks on and transfer without 
				board approval = yes for all
			
			(cam) Maintain separate accounts and records for each association = yes for all
		*/
		$txt = '';
		$sql = 'UPDATE ca1 SET ca_age_restricted = "N" WHERE ca_id = ' . $id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$txt .= "\\n - Age restriction.";
			trigger_error("HMC/PMC CA1 Did not update: " . $mysqli_error($conn));
		} // end of error							}			
		$sql = 'UPDATE ca2 SET ca_rules_refusal = "N" WHERE ca_id = ' . $id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$txt .= "\\n - Right of First Refusal.";
			trigger_error("HMC/PMC CA2 Did not update: " . $mysqli_error($conn));
		} // end of error							}			
		$sql = 'UPDATE ca5 SET ca_mgmt_site = "N",'
			.	' ca_mgmt_cam_monies = "Y",'
			.	' ca_mgmt_cam_reserves = "Y",'
			.	' ca_mgmt_cam_separate_accts = "Y" '
			.	'WHERE ca_id = ' . $id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$txt .= "\\n - Management defaults for on-site manager, receive and disburse funds, "
				. "and draw checks without approval.";
			trigger_error("HMC/PMC CA5 Did not update: " . $mysqli_error($conn));
		} // end of error
		
		if (strlen($txt) > 0) {
			$txt = "\\n\\nCould not set specific defaults for HMC/PMC:" . $txt;
			$msg .= $txt . "\\nPlease set these manually.";					}			
	} // end of HMC/PMC	
	
	if ($err == '') {
		$action 					= "added";
		$_SESSION['sn_new_assn'] 	= "Y";
		$_SESSION['sn_assn'] 		= $id;
	}
}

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
 <style>
    a {
        color: #a00000 !important; /* Use !important to override Bootstrap */
    }
 </style>



<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW" />
<meta http-equiv="Cache-control" content="no-cache">

<title>Add New Association</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var msg = "<?php echo $msg;?>";
var err = "<?php echo $err;?>";

if (err > '') {
	alert(err);
	window.location.replace('adiAssnList.php');
}

if (msg > '') {
	alert(msg);
}

if (actn == "added") {
	var txt = "The new association has been added.\n\n" +
		      "Please review the information on the following screens, making any corrections " +
			  "needed.\nYou will not be able to process an order for the new association until " +
			  "all of the settings screens have been reviewed.";
	alert(txt);
	window.location.replace('adiCA1.php');
}

function Cancelled()
{
	document.getElementById("action").value = "cancel";
	document.adiAssnNew.submit();
}

function ChangedCode()
{
	var ID = document.getElementById('newCode').value;
	var old = document.getElementById('oldCode').value;
	if (!(old > '')) {
		document.getElementById('newCode').value = ID.toUpperCase();
		document.getElementById('oldCode').value = 'x';
	}
}

function ChangedName()
{
	var ca = document.getElementById('newName').value;
	var old = document.getElementById('oldName').value;
	if (!(old > '')) {
		document.getElementById('newName').value = PCase(ca);
		document.getElementById('oldName').value = 'x';
	}
}

//-->
</script>

<!--  Add CSS file here. -->

<!-- <link href="templates/ja_bellatrix/css/template_css.css" rel="stylesheet" type="text/css" /> -->


<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
</style>

</head>
<body>
<div class="container">
<form name="adiAssnNew" action="adiAssnNew.php" method="post">
<?php PageHeader('Add New Association');?>

<input type="hidden" name="action"	id="action"		value="<?php echo $action;?>" />
<input type="hidden" name="oldName"	id="oldName" 	value="<?php echo $oldName;?>" />
<input type="hidden" name="oldCode" id="oldCode" 	value="<?php echo $oldCode;?>" />

<div width="100%">
	<p class="bigblue" style="float:left; margin-top:10px; margin-bottom:0px"><?php echo $camname;?></p>
	<p style="float:right; margin-top:10px; margin-bottom:0px; margin-right:5px">
		<a href="javascript: window.location.replace('adiAssnList.php')">Cancel/Back</a>
	</p>
</div>
<div style="clear: both;"></div>

<table id="settings" style="border-style:none; margin-top:10px">
	<tr>
		<td class="adiblue" colspan="3" style="padding-bottom:10px; font-size:110%">
			<b>New Association's Identification:</b>
		</td>
	</tr>
    <tr>
    	<td style="width:15px; height:25px; text-align:right">*&nbsp;</td>
    	<td style="width:190px">Full Legal Name:&nbsp;</td>
        <td>
        	<input type="text" name="newName" id="newName" size="50" 
        		value="<?php echo $newName;?>" 
         		onchange="javascript: ChangedName()" />
        </td>
    </tr>
    <tr>
    	<td style="height:25px; text-align:right">*&nbsp;</td>
    	<td>ID in Your System:&nbsp;</td>
        <td><input type="text" name="newCode" id="newCode" size="6" value="<?php echo $newCode;?>"
        		onchange="ChangedCode()"  onblur="ChangedCode()" /></td>
    </tr>
    <tr>
    	<td style="height:25px; text-align:right">*&nbsp;</td>
        <td>State where Located:&nbsp;</td>
        <td><?php
		if (count($aryStates) > 1) { ?>
        	<select name="newState" id="newState"><?php
				if (count($aryStates) > 1) { 
					echo '<option value="??"';
					if ($newState == "??") echo ' selected';
					echo '>??</option>';
				}
				OptionsFromArray($aryStates, $newState); ?>
			</select><?php
		} else { ?>
            <input type="text" name="newState" id="newState" size="3" 
            	style="border-style:none" value="<?php echo $newState;?>" 
            	onfocus="javascript: document.getElementById('selectedCA').focus()" /><?php
		} ?>
        </td>
    </tr>

    <tr><td colspan="3" style="height:20px">&nbsp;</td></tr>
    <tr>
    	<td colspan="3" style="height:25px; vertical-align:top; color:rgb(#a00000)">
        	<b>You can copy the settings of a current association or enter all settings manually:</b>
        </td>
    </tr>
    <tr>
    	<td style="height:25px">&nbsp;</td>
        <td colspan="2">
        	<select name="selectedCA" id="selectedCA">
            	<option value="-1" <?php if ($selectedCA == -1) echo 'selected ';?>>(Don't Copy - Enter Manually)</option>
<?php			$mySQL = "SELECT ca_id, ca1.ca_alias, IF(ca_active = 'N', 'Inactive', 'Active') "
					   . "FROM ca1 WHERE ca_cam = " . $cam
					   . " ORDER BY ca_active DESC, ca_alias ASC";
				OptionGroupsFromQuery($mySQL, 0, 1, $selectedCA, 2);	?>
        	</select>
        </td>
    </tr>
    <tr style="vertical-align:bottom">
    	<td>&nbsp;</td>
    	<td style="height:50px; text-align:center">
        	<input type="submit" name="cmdSubmit" id="cmdSubmit" value="Add New Association" />
        </td>
        <td style="text-align:center">
        	<input type="button" name="cmdCancel" id="cmdCancel" value="Cancel" onclick="javascript: Cancelled()" />
		</td>
    </tr>
</table>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
