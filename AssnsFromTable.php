<?php
include_once("adiInclude.php");
SessionSet(false, "adiAssnNew");

// Test for active session:
if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("AssnNew: Restricted access.");

//This is set when inserts are complete.
if (isset($_SESSION['sn_new_assn']))	unset($_SESSION['sn_new_assn']);	

/*
	Creates new CA1 - CA9 records.
	Allows user to copy data from an existing CA to the new CA.
	
	NOTE: SQL errors are handled differently on this page.

*/

// Navigation.
// Page is not put because you don't want to come back here.

// Load variables.
$_SESSION['sn_assn'] = -1;
$cam 		= 6;
$un			= 3; // Bruce
$ut 		= 'System Admin';
$msg		= '';
$err		= '';
$lnk		= '';
$camname	= '';

$action 	= NullPost('action');
$selectedCA = NullPost('selectedCA', -1);
$newName 	= NullPost('newName');
$newCode	= NullPost('newCode');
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

// Get the list of new associations.
$sqlMain = 'SELECT * FROM cwdnew';
$qryMain = mysqli_query($conn, $sqlMain);
if (!$qryMain) {
	mysqli_close($conn);
	die("Main query failed.");
}
while ($aryMain = mysqli_fetch_array($qryMain)) {
	$newCode = $aryMain[0];
	$newName = $aryMain[1];
	if (strlen($aryMain[2]) == 0) continue;
	$newType = strtoupper($aryMain[2]);
	$newType = substr($newType, 0, 1);
	if ($newType != "C") $newType = 'P';
	// [3] is number of units
	$newAddr = $aryMain[4];
	// [5] is blank
	$newCity  = $aryMain[6];
	$newState = $aryMain[7];
	$newZip = $aryMain[8];
	$newCounty = $aryMain[9];
	$newEmail = $aryMain[10];
	
// check for dup ID
	$sql = "SELECT ca_name FROM ca1 "
		 . "WHERE ca_cam = " . $cam
		 . ' AND ca_clients_id = "' . $newCode . '"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Error checking for duplicate association code.  Contact Tech Support.";
	} else {
		if (mysqli_num_rows($qry) > 0) {
			$msg = "Duplicate client ID of " . $newCode . " found.";
		}
		mysqli_free_result($qry);	
	}
	if ($msg > '') {
		echo $msg . '<br>';
		continue;
	}

	// Add the records to ca1 - ca9.  If not blank records, update accordingly. 
	
	$sql = 'INSERT INTO ca1 ( ca_active, ca_name, ca_cam, ca_clients_id, ca_alias, '
		. 'ca_addr, ca_city, ca_state, ca_zip, ca_county, ca_email, ca_date_added ) '
		 . 'VALUES ( "Y", "' . $newName . '", ' . $cam . ', "' . $newCode . '", "' 
		 . $newName . '", "' . $newAddr . '", "' . $newCity . '", "' . $newState
		 . '", "' . $newZip . '", "' . $newCounty . '", "' . $newEmail . '", NOW() )';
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
				$err = mysqli_error($conn);
				if (stripos($err, "Duplicate entry") === false) {
					$err .= "\\nCould not add new record to ca" . $x . ".";
					trigger_error("Could not add new record:\n  Err: " . mysqli_error($conn)
						. "\n  SQL: " . $sql . "\n");
					echo "Failed to add record to ca" . $x . ' for ca_id ' . $id . '<br>';
				}
			}
		}
	}
	
	if ($err == '') {
		if ($newType == "C") $selectedCA = 41;
		else $selectedCA = 1290;
		
		// Update needed fields using data from selected association.
		// First, get the data.
		for ($x = 1; $x < 10; $x++) {
			$sql = "SELECT * FROM ca" . $x . " WHERE ca_id = " . $selectedCA;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$msg .= "Could not retrieve the data from ca" . $x . " to copy.<br>";
				break;
			} else {
				$row = mysqli_fetch_assoc($qry);
				extract($row);
				mysqli_free_result($qry);
			}
		}
		if ($msg > '') {
			echo $msg . "CA " . $id . " must be set up manually.<br>";
			continue;
		}
		
		if ($msg == '') {
			// Update applicable fields in records.
			// ca1:
			$sql = 'UPDATE `ca1` SET '
				.	'ca_type = "'				. $ca_type . '", '
				.	'ca_specific_uses = "'		. $ca_specific_uses . '", '
				.	'ca_age_restricted = "N", '
				.	'ca_relationship = "'		. $ca_relationship . '", '
				.	'ca_master_balances = "N", '
				.	'ca_manager = "'			. $ca_manager . '", '
				.	'ca_assistant = "'			. $ca_assistant . '", '
				.	'ca_assistant2 = "'			. $ca_assistant2 . '", '
				.	'ca_inspections_enable = "N", '
				.	'ca_inspector = "'			. $ca_inspector . '", '
				.	'ca_collections = "'		. $ca_collections . '" '
				.	'WHERE ca_id = ' . $id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				echo "Could not update ca1 for ca_id " . $id . '<br>';
				trigger_error("Could not update CA1:\n  Err: " . mysqli_error($conn)
					. "\n  SQL: " . $sql . "\n");
				continue;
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
				echo "Could not update ca2 for ca_id " . $id . '<br>';
				trigger_error("Could not update CA2:\n  Err: " . mysqli_error($conn)
					. "\n  SQL: " . $sql . "\n");
				continue;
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
				echo "Could not update ca3 for ca_id " . $id . '<br>';
				trigger_error("Could not update CA3:\n  Err: " . mysqli_error($conn)
					. "\n  SQL: " . $sql . "\n");
				continue;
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
				echo "Could not update ca4 for ca_id " . $id . '<br>';
				trigger_error("Could not update CA4:\n  Err: " . mysqli_error($conn)
					. "\n  SQL: " . $sql . "\n");
				continue;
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
				echo "Could not update ca5 for ca_id " . $id . '<br>';
				trigger_error("Could not update CA5:\n  Err: " . mysqli_error($conn)
					. "\n  SQL: " . $sql . "\n");
				continue;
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
				echo "Could not update ca6 for ca_id " . $id . '<br>';
				trigger_error("Could not update CA6:\n  Err: " . mysqli_error($conn)
					. "\n  SQL: " . $sql . "\n");
				continue;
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
				echo "Could not update ca7 for ca_id " . $id . '<br>';
				trigger_error("Could not update CA7:\n  Err: " . mysqli_error($conn)
					. "\n  SQL: " . $sql . "\n");
				continue;
			}
			
			// ca8: Except for dollar amounts, closing info also likely to be similar.
			$sql = 'UPDATE `ca8` SET '
			  . 'ca_closing_spcl_asmt = "' 	. $ca_closing_spcl_asmt . '", '
			  . 'ca_closing_xfer_fee = "250", '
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
				echo "Could not update ca8 for ca_id " . $id . '<br>';
				trigger_error("Could not update CA8:\n  Err: " . mysqli_error($conn)
					. "\n  SQL: " . $sql . "\n");
				continue;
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
				echo "Could not update ca9 for ca_id " . $id . '<br>';
				trigger_error("Could not update CA9:\n  Err: " . mysqli_error($conn)
					. "\n  SQL: " . $sql . "\n");
				continue;
			}
		} // end of $msg = ''	
	} // end of selected CA > 0
		
	echo "Added CA " . $newCode . ", " . $newName . '<br>';
	
//	break;

} // end of Main while loop

$action = "cancel";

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
