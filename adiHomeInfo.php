<?php
include_once("adiInclude.php");
SessionSet(false, "adiHomeInfo");

/*
	2025-08-23
		Changed use of home_code_vio to include building, enviornmental, and health violations.
		Removed fields home_env_issue & home_env_text from table, this form, and adiApproveOrder.
		Added field home_ev_charging.
				  
	home_addr_notes is a display-only field for Jenark users.
*/

// Get user type.
$ut = $_SESSION['sn_user_type'];
$user_name = $_SESSION['sn_user_name'];

// Navigation
PagePut("adiHomeInfo.php");

$action = NullPost('action');
$saved	= NullPost('saved', "Y");

$err = '';
$msg = '';
$lnk = '';
$val = '';

// NOTE! Public Users should never be on this page.
if ($_SESSION['sn_user_type'] == "Public User") {
	session_write_close();
	SessionKill('adiHomeInfo');
	header("location: adiSessionExpired.php?why=permission&caller=adiHomeInfo");
	exit();
}

// initialize to prevent logging errors.
$home_id 				= -1;
$cam_name 				= '';
$cam_software_acctng 	= '';
$home_cam				= -1;
$ca_name				= '';
$ca_closing_mstr_desc	= '';
$ca_closing_addl_desc	= '';
$ca_closing_spcl_desc	= '';
$ca_closing_park_desc	= '';
$ca_closing_other_desc	= '';
$ca_closing_mstr_pmt	= 0;
$ca_closing_addl_pmt	= 0;
$ca_closing_spcl_pmt	= 0;
$ca_closing_park_pmt	= 0;
$ca_closing_other_pmt	= 0;
$ca_asmt_reg_low		= 0;
$ca_asmt_reg_high		= 0;
$ca_fin_special_low		= 0;
$ca_fin_special_high	= 0;

if (isset($_GET['id'])) $_SESSION['sn_home'] = $_GET['id'];

if (isset($_GET['new'])) {
	
	if (isset($_GET['cam'])) 				$home_cam = $_GET['cam'];
	elseif (isset($_SESSION['sn_client'])) 	$home_cam = $_SESSION['sn_client'];
	else $home_cam = -1;

	if (isset($_GET['assn'])) 				$home_ca = $_GET['assn'];
	elseif (isset($_SESSION['sn_assn']))	$home_ca = $_SESSION['sn_assn'];
	else $home_ca = -1;

	if ($home_cam < 1) $err = "You must select a client ";
	if ($home_ca < 1)	{
		if ($err > '') $err .= "and association ";
		else $err = "You must select an association ";
	}
	if (strlen($err) > 0) {
		session_write_close();
		$err = '<span style="color:rgb(#a00000); font-weight:bold; font-size:120%">'
			. '<br>' . $err . "before you can add a home.<br></span><br>Click "
			. '<a href="' . PagePop() . '">here</a> to return to the previous page.';
		die($err);
	}
	
	$action 			= "caRefresh";
	$saved 				= 'N';
	$home_id 			= -1;
	$home_active		= 'Y';
	$home_blocked		= 'N';
	$home_acct			= '';
	$home_type			= 1;
	$home_use			= 1;
	$home_lien			= 'N';
	$home_reo			= 'N';
	$home_declarant		= 'N';
	$home_affordable	= 'N';
	$home_stabilized	= 'N';
	$home_parcel_text	= '';
	$home_phase			= '';
	$home_house			= '';
	$home_street		= '';
	$home_unit			= '';
	$home_city			= '';
	$home_state			= '';
	$home_zip			= '';
	$home_county		= '';
	$home_addr_notes	= '';
	$home_notes			= '';
	$home_owner_last	= '';
	$home_owner_first	= '';
	$home_asmt_pmt		= 0;
	$home_spcl_pmt		= 0;
	$home_mstr_pmt		= 0;
	$home_park_pmt		= 0;
	$home_addl_pmt		= 0;
	$home_other_pmt		= 0;
	$home_asmt_int		= '0';
	$home_spcl_int		= 'N';
	$home_mstr_int		= 'N';
	$home_park_int		= 'N';
	$home_addl_int		= 'N';
	$home_other_int		= 'N';
	$home_mstr_desc		= '';
	$home_addl_desc		= '';
	$home_spcl_desc		= '';
	$home_park_desc		= '';
	$home_other_desc	= '';
	$home_balances_date = '';
	$home_asmt_bal		= 0;
	$home_mstr_bal		= 0;
	$home_spcl_bal		= 0;
	$home_park_bal		= 0;
	$home_addl_bal		= 0;
	$home_other_bal		= 0;
	$home_fines			= 0;
	$home_late_fees		= 0;
	$home_interest		= 0;
	$home_demand_fees	= 0;
	$home_atty_fees		= 0;
	$home_delin_bal		= 0;
	$home_collection	= 'N';
	$home_foreclosure	= 'N';
	$home_ccr_vio		= 'U';
	$home_ccr_text		= '';
	$home_code_vio		= 'U';
	$home_code_text		= '';
	$home_land_use		= 'U';
	$home_land_use_text	= '';
	$home_suits_filed	= 'U';
	$home_suits_text	= '';
	$home_date_added 	= date('Y-m-d', time());
	$home_inactive_date = '';
	$home_inactive_reason = '';
	$home_last_update 	= '';
	
} elseif (isset($_GET['home'])) {
	$home_id = $_GET['home'];
	
} elseif (isset($_POST['home_id'])) {
	$home_id = $_POST['home_id'];
	
} elseif (isset($_SESSION['sn_home'])) { 	
	$home_id = $_SESSION['sn_home'];
	
} else {
	session_write_close();
	$err = '<span style="color:red; font-weight:bold; font-size:120%">'
		. '<br>This page requires a home ID be provided.<br></span><br>Click '
		. '<a href="' . PagePop() . '">here</a> to return to the previous page.';
	die($err);
}

$conn = ConnectDB();

if (isset($_POST['action'])) { 					
	// Get data from form.
	$home_cam				= $_POST['home_cam'];
	$home_ca				= $_POST['home_ca'];
	$home_acct				= NullPost('home_acct');
	$home_type				= NullPost('home_type', 1);
	$home_use				= NullPost('home_use', 0);
	$home_phase				= NullPost('home_phase');
	$home_parcel_text		= NullPost('home_parcel_text');
	$home_house				= NullPost('home_house');
	$home_street			= NullPost('home_street');
	$home_unit				= NullPost('home_unit');
	$home_city				= NullPost('home_city');
	$home_state				= $_POST['home_state'];
	$home_zip				= NullPost('home_zip');
	$home_county			= NullPost('home_county');
	$home_addr_notes		= $_POST['home_addr_notes'];		// display only
	$home_notes				= $_POST['home_notes'];
	$home_owner_last		= NullPost('home_owner_last');
	$home_owner_first		= NullPost('home_owner_first');
	$home_asmt_pmt			= NumberFromText($_POST['home_asmt_pmt']);
	$home_spcl_pmt			= NumberFromText($_POST['home_spcl_pmt']);
	$home_park_pmt			= NumberFromText($_POST['home_park_pmt']);
	$home_addl_pmt			= NumberFromText($_POST['home_addl_pmt']);
	$home_other_pmt			= NumberFromText($_POST['home_other_pmt']);
	$home_asmt_int			= $_POST['home_asmt_int'];
	$home_spcl_int			= $_POST['home_spcl_int'];
	$home_park_int			= $_POST['home_park_int'];
	$home_addl_int			= $_POST['home_addl_int'];
	$home_other_int			= $_POST['home_other_int'];
	$home_mstr_desc			= NullPost('home_mstr_desc', '(n/a)');
	$home_addl_desc			= NullPost('home_addl_desc', '(n/a)');
	$home_spcl_desc			= NullPost('home_spcl_desc', '(n/a)');
	$home_park_desc			= NullPost('home_park_desc', '(n/a)');
	$home_other_desc		= NullPost('home_other_desc', '(n/a)');
	$home_balances_date		= NullPost('home_balances_date');
	$home_asmt_bal			= NumberFromText($_POST['home_asmt_bal']);
	$home_spcl_bal			= NumberFromText($_POST['home_spcl_bal']);
	$home_addl_bal			= NumberFromText($_POST['home_addl_bal']);
	$home_park_bal			= NumberFromText($_POST['home_park_bal']);
	$home_other_bal			= NumberFromText($_POST['home_other_bal']);
	$home_fines				= NumberFromText($_POST['home_fines']);
	$home_late_fees			= NumberFromText($_POST['home_late_fees']);
	$home_interest			= NumberFromText($_POST['home_interest']);
	$home_demand_fees		= NumberFromText($_POST['home_demand_fees']);
	$home_atty_fees			= NumberFromText($_POST['home_atty_fees']);
	$home_delin_bal			= NumberFromText($_POST['home_delin_bal']);
	$home_ccr_text			= NullPost('home_ccr_text');
	$home_code_text			= NullPost('home_code_text');
	$home_land_use_text		= NullPost('home_land_use_text');
	$home_suits_text		= NullPost('home_suits_text');
	$home_ev_charging		= NullPost('home_ev_charging',"It is unknown if this unit has an EV charging station.");
	$home_date_added		= $_POST['home_date_added'];
	$home_last_update		= $_POST['home_last_update'];
	$home_inactive_date		= $_POST['home_inactive_date'];
	$home_active			= $_POST['home_active'];
	$home_inactive_reason	= $_POST['home_inactive_reason'];
	
	// Master info may be hidden on form.
	$home_mstr_bal		= NumberFromText(NullPost('home_mstr_bal', 0));
	$home_mstr_pmt		= NumberFromText(NullPost('home_mstr_pmt', 0));
	$home_mstr_int		= NullPost('home_mstr_int', "A");
	
	// Checkboxes
	$home_blocked 		= CheckBoxPost('home_blocked');
	$home_reo			= CheckBoxPost('home_reo');
	$home_declarant		= CheckBoxPost('home_declarant');
	$home_affordable 	= CheckBoxPost('home_affordable');
	$home_stabilized	= CheckBoxPost('home_stabilized');
	$home_collection 	= CheckBoxPost('home_collection');
	$home_lien		 	= CheckBoxPost('home_lien');
	$home_foreclosure 	= CheckBoxPost('home_foreclosure');

	// Radio Buttons
	$home_ccr_vio		= NullPost('home_ccr_vio');
	$home_code_vio		= NullPost('home_code_vio');
	$home_land_use		= NullPost('home_land_use');
	$home_suits_filed	= NullPost('home_suits_filed');

} elseif ($home_id > -1) {
	// Get from table and prep.
	$sql = 'SELECT * FROM homes WHERE home_id = ' . $home_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve home information. Cannot continue.";
		$txt = "Failed when retrieving home data:\n"
			. "  Error: " . mysqli_error($conn) . '\n  SQL was: ' . $sql . "\n";
		trigger_error($txt);
		
	} elseif (mysqli_num_rows($qry) == 0) {		// Not found
		mysqli_free_result($qry);
		$err = "The Home ID provided is invalid.  Cannot continue.";
		trigger_error("Invalid home ID of " . $home_id);
		
	} else {
		// Get the data.
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		$saved = 'Y';
		
		// Prep dollar fields.
		$home_asmt_bal			= floatval($home_asmt_bal);
		$home_mstr_bal			= floatval($home_mstr_bal);
		$home_spcl_bal			= floatval($home_spcl_bal);
		$home_park_bal			= floatval($home_park_bal);
		$home_addl_bal			= floatval($home_addl_bal);
		$home_other_bal			= floatval($home_other_bal);
		$home_fines				= floatval($home_fines);
		$home_late_fees			= floatval($home_late_fees);
		$home_interest			= floatval($home_interest);
		$home_demand_fees		= floatval($home_demand_fees);
		$home_atty_fees			= floatval($home_atty_fees);
		$home_delin_bal			= floatval($home_delin_bal);		
	}
}

if ($err == '') {
	// Get and prep CA info needed for this page.
	$sql = "SELECT ca1.ca_alias AS ca_name, ca1.ca_relationship, ca1.ca_master_name, ca1.ca_master_balances, "
	 . "ca1.ca_addl_assn, ca1.ca_addl_assn_name, ca1.ca_addl_assn_type, ca1.ca_addl_assn_fees, "
	 . "ca1.ca_city, ca1.ca_state, ca1.ca_zip, ca1.ca_clients_id, ca1.ca_active, ca1.ca_date_inactive, "
	 . "ca1.ca_inspections_enable, "
	 . "ca2.ca_parking_fee, " // Note: this is Y/N, not an amount.
	 . "ca3.ca_asmt_reg_low, ca3.ca_asmt_reg_high, "
	 . "ca6.ca_fin_special_now, ca6.ca_fin_special_low, ca6.ca_fin_special_high, "
	 . " ca8.* FROM ca1 "
	 . "INNER JOIN ca2 ON ca1.ca_id = ca2.ca_id "
	 . "INNER JOIN ca3 ON ca1.ca_id = ca3.ca_id "
	 . "INNER JOIN ca6 ON ca1.ca_id = ca6.ca_id "
	 . "INNER JOIN ca8 ON ca1.ca_id = ca8.ca_id "
	 . "WHERE ca1.ca_id = " . $home_ca;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve association data.  Cannot continue.";
		$txt = "Failed retrieving association data:\n"
			. "  Error: " . mysqli_error($conn) . '\n  SQL was: ' . $sql . "\n";
		trigger_error($txt);	
	} elseif (mysqli_num_rows($qry) == 0) {		// Not found
		mysqli_free_result($qry);
		$err = "Association ID is invalid.  Cannot continue.";
		trigger_error("Invalid home_ca: " . $home_ca);
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
		$ca_closing_asmt_pmt 	= floatval($ca_closing_asmt_pmt);
		$ca_closing_spcl_pmt 	= floatval($ca_closing_spcl_pmt);
		$ca_closing_mstr_pmt 	= floatval($ca_closing_mstr_pmt);
		$ca_closing_park_pmt 	= floatval($ca_closing_park_pmt);
		$ca_closing_addl_pmt 	= floatval($ca_closing_addl_pmt);
		$ca_closing_other_pmt 	= floatval($ca_closing_other_pmt);
		$ca_asmt_reg_low 		= floatval($ca_asmt_reg_low);
		$ca_asmt_reg_high		= floatval($ca_asmt_reg_high);
		$ca_fin_special_low 	= floatval($ca_fin_special_low);
		$ca_fin_special_high	= floatval($ca_fin_special_high);
	}
}

$ca_fin_closing_spcl_desc = "Special Assessment";
$home_spcl_desc = "Special Assessment";

if ($err == '') {
	// Get CAM info needed for this page.
	$sql = "SELECT cam_alias AS cam_name, cam_state, cam_software_acctng FROM cam WHERE cam_id = " . $home_cam;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not fetch client info. Cannot continue.";
		$txt = "Failed fetching client data:\n"
			. "  Error: " . mysqli_error($conn) . "\n  SQL Was: " . $sql . "\n";
		trigger_error($txt);	
	} elseif (mysqli_num_rows($qry) == 0) {		// Not found
		mysqli_free_result($qry);
		$err = "The Client ID is invalid.  Cannot continue.";
		trigger_error("Invalid client ID of " . $home_cam);
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
	}
}		

// Test eUnify first name
if ($err == '' && $cam_software_acctng == 'eUnify') {
	if (strlen($home_owner_first) > 0) {
		$home_owner_last = trim($home_owner_first . ' ' . $home_owner_last);
		$home_owner_first = '';
	}
}

if ($err == '') {
	// Get inspections count.
	if (isset($_POST['inspections'])) 	$inspections = $_POST['inspections'];
	else {
		$sql = "SELECT COUNT(*) FROM inspections "
				. "WHERE insp_home_id = " . $home_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Could not retrieve inspections for this home. Cannot continue.";
			$txt = "Failed retrieving inspections count:\r\n"
				. "  Err: " . mysqli_error($conn) . '\r\n  SQL: ' . $sql . "\r\n";
			trigger_error($txt);
		} elseif (mysqli_num_rows($qry) == 0) {
			// this should not happen, but has.
			$txt = "No COUNT(*) record returned when querying for number of inspections:\r\n"
				. "  SQL: " . $sql . "\r\n";
			trigger_error($txt);
			$inspections = 0;
			mysqli_free_result($qry);
		} else {
			$row = mysqli_fetch_row($qry);
			$inspections = $row[0];
			mysqli_free_result($qry);
		}
	}
}

// Load Interval arrays
$aryIntNA 	= array("N" => "(n/a)");

$sql = "SELECT lu_value, lu_text "
	 . "FROM lu_interval "
	 . "WHERE NOT lu_value = 'V' AND NOT lu_value = '1' AND NOT lu_value = 'N' "
	 . "ORDER BY list_order";
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	$err = "Could not retrieve Intervals for payments:<br>" 
		. "Error: " . mysqli_error($conn) . '<br>SQL was: ' . $sql;
} else {
	$aryIntStd = array();
	while ($row = mysqli_fetch_row($qry)) {
		$aryIntStd[$row[0]] = $row[1];
	}
	mysqli_free_result($qry);
	
	$aryIntSA = $aryIntStd;
	$aryIntSA["1"] = "Single Pmt";
	
	$aryIntReg = $aryIntStd;
	unset($aryIntReg["X"]);
	unset($aryIntReg["N"]);
	
	$aryIntOther = $aryIntStd;
	$aryIntOther["N"] = "(n/a)";
}

if ($err == '') {
	// Compute total balance for display.
	$TotalBalance = $home_asmt_bal + $home_spcl_bal + $home_mstr_bal + $home_park_bal + $home_addl_bal +
		 $home_other_bal + $home_fines + $home_late_fees + $home_interest + $home_demand_fees + $home_atty_fees;
	
	if ($action == "caRefresh") {
		$c = $ca_closing_asmt_int;
		if ($c == "V" || $c == "X" || $c == "U" || $c == "N") {
			$home_asmt_int = "U";
		} else {
			$home_asmt_int = $c;
		}
		$p = $ca_closing_asmt_pmt;
		if ($p != 0) $home_asmt_pmt = $p;
		
		if ($ca_master_balances == "Y") {
			$c = $ca_closing_mstr_int;
			if ($c == "V" || $c == "X" || $c == "U" || $c == "N") {
				if ($home_mstr_int == "N" || $home_mstr_int == "V") $home_mstr_int = "U";
			} else {
				$home_mstr_int = $c;
			}
			$p = $ca_closing_mstr_pmt;
			if ($p != 0) $home_mstr_pmt = $p;
		} else {
			// home_mstr not used for master association
			$home_mstr_desc = $ca_closing_mstr_desc;
			$home_mstr_int = $ca_closing_mstr_int;
			if ($ca_closing_mstr_pmt != 0) $home_mstr_pmt = $ca_closing_mstr_pmt;
		}
		
		if ($ca_addl_assn_fees	== "Y") {
			$c = $ca_closing_addl_int;
			if ($c == "V" || $c == "X" || $c == "U" || $c == "N") {
				if ($home_addl_int == "N" || $home_addl_int == "V") $home_addl_int = "U";
			} else {
				$home_addl_int = $c;
			}
			$p = $ca_closing_addl_pmt;
			if ($p != 0) $home_addl_pmt = $p;
		} else {
			// home_addl not used for addl association
			$home_addl_desc = $ca_closing_addl_desc;
			$home_addl_int = $ca_closing_addl_int;
			if ($ca_closing_addl_pmt != 0) $home_addl_pmt = $ca_closing_addl_pmt;
		}
		
		if ($ca_fin_special_now == "Y") {
			$c = $ca_closing_spcl_int;
			if ($c == "N") {
				$home_spcl_int = "N";
			} elseif ($c == "V" || $c == "X" || $c == "U") {
				$home_spcl_int = "U";
			} else {
				$home_spcl_int = $c;
			}
			$p = $ca_closing_spcl_pmt;
			if ($p != 0) $home_spcl_pmt = $p;
		} else {
			// home_spcl not used for SA
			$home_spcl_desc = $ca_closing_spcl_desc;
			$home_spcl_int = $ca_closing_spcl_int;
			if ($ca_closing_spcl_pmt != 0) $home_spcl_pmt = $ca_closing_spcl_pmt;
		}
		
		if ($ca_parking_fee	== "Y") {
			$c = $ca_closing_park_int;
			if ($c == "V" || $c == "X" || $c == "U" || $c == "N") {
				if ($home_park_int == "N" || $home_park_int == "V") $home_park_int = "U";
			} else {
				$home_park_int = $c;
			}
			$p = $ca_closing_park_pmt;
			if ($p != 0) $home_park_pmt = $p;
			
		} else {
			// home_park not used for parking
			$home_park_desc = $ca_closing_park_desc;
			$home_park_int = $ca_closing_park_int;
			if ($ca_closing_park_pmt != 0) $home_park_pmt = $ca_closing_park_pmt;
		}
		
		$p = $ca_closing_other_pmt;
		if ($ca_closing_other_int != "N" || $p != 0) {
			$c = $ca_closing_other_int;
			if ($c == "V" || $c == "X" || $c == "U" || $c == "N") {
				if ($home_other_int == "N" || $home_other_int == "V") $home_other_int = "U";
			} else {
				$home_other_int = $c;
			}
			if ($p != 0) $home_other_pmt = $p;
		} else {
			$home_other_desc = $ca_closing_other_desc;
			$home_other_int = $ca_closing_other_int;
			if ($ca_closing_other_pmt != 0) $home_other_pmt = $ca_closing_other_pmt;
		}
		
		$action = "";
		$saved = "N";
	} // end of action = caRefresh
	
	if (!$home_city > '') $home_city = $ca_city;
	if (!$home_state > '' || $home_state == "--") {
		$home_state = $ca_state;
		if (!$home_state > '') $home_state = "--";
	}
	if (!$home_zip > '') $home_zip = $ca_zip;
	
	$showAddr = '';
	if ($home_house > '' && $home_street > '') {
		$showAddr = $home_house . " " . $home_street;
		if ($home_unit > '') $showAddr .= " # " . $home_unit;
	} else {
		if ($home_parcel_text > '') $showAddr = $home_parcel_text;
	}
	
//	if (!$home_other_desc > '') $home_other_desc = "(n/a)";
}

// Load array for home use.
$aryUse = array();
if ($err == '') {
	switch ($home_type) {
		case 0:
			$aryUse[0] = "(Select Type first.)";
		case 1:
			$aryUse[1] = "Primary Residence";
			$aryUse[2] = "Second Home";
			$aryUse[3] = "Rental";
//			$aryUse[4] = "Business Use";
			$aryUse[5] = "Vacant";
//			$aryUse[99]= "Other"
			if ($home_use != 1 && $home_use != 2 && $home_use != 3 && $home_use != 5) $home_use = 1;
			break;
		case 2:
		case 3:
		case 4:
			$aryUse[4] = "Business Use";
			$aryUse[5] = "Vacant";
			if ($home_use != 4 && $home_use != 5) $home_use = 4;
			break;
		case 9:
			$aryUse[5] = "Vacant";
			$home_use = 5;
			break;
		default:
			$aryUse[99] = "Other";
			$home_use = 99;
			break;
	}
}

if ($err == '' && $action == "delete" && $home_id > 0) {
	$orders_count = 0;
	$home_addr  = trim($home_house . ' ' . $home_street);
	if (strlen($home_unit) > 0) $home_addr .= " " . $home_unit;
	
	if ($action == "delete") {
		// check for this home being used in an order.	
		$sql = "SELECT COUNT(ord_id) FROM orders WHERE ord_home = " . $home_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$msg = "Could not get count of orders for this home.  Cannot delete at this time.";
			$txt = "Failed getting count of orders for home:\n"
				.	"  Error was: " . mysqli_error($conn) . '\n  SQL was: ' . $sql . "\n";
			trigger_error($txt);
		} else {
			$row = mysqli_fetch_row($qry);
			$orders_count = $row[0];
			mysqli_free_result($qry);
			
			if ($orders_count == 0) {
				// delete the record.
				$action = '';
				$sql = "DELETE FROM homes WHERE home_id = " . $home_id;
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					$msg = "Failed when deleting the home. If this recurrs, contact Tech Support.";
					$txt = "Failed deleting home.\n  Error was: "
						.	mysqli_error($conn) . "\n  SQL was: " . $sql . "\n";
					trigger_error($txt);
					$action = '';
				} else {
					$action = "cancel";
					$msg = "\\nThe home was deleted.\\n";
					if ($cam_software_acctng == "Jenark") {
						$msg .= "\\nNote: If the home appears in a future Jenark file, it "
							.	"will be added again as a new home.\\n";
					}
				}
			} else {
				$action = "";
				$msg = "\\nThere is a previous order for this home, so it cannot be deleted. "
					. "Try deactivating the home, instead.\\n";
			}
		} // end of good delete query
	} // end of action = delete
}

if ($action == 'reactivate') {

	// if association has been active before, but is not now, home cannot be reactivated.
	if ($ca_active == "N" || (GoodDate($ca_date_inactive) && strtotime($ca_date_inactive) < time()) ) {
		$msg = "This home's association is not active so this home cannot be reactivated.";
		$action = '';
	
	} else {
		// see if there are any other active homes with the same address for same assn.
		$sql = 'SELECT home_id AS Dup_ID, home_acct AS Dup_Acct, '
			.	'TRIM(CONCAT(home_owner_first, " ", home_owner_last)) AS Dup_Owner, '
			.	'home_date_added AS Dup_Added, home_active AS Dup_Active '
			.	'FROM homes '
			.	'WHERE NOT home_id = ' . $home_id
			.	' AND home_cam = ' . $home_cam
			.	' AND home_ca = ' . $home_ca
			.	' AND home_house = "' . $home_house . '"'
			.	' AND home_street = "' . $home_street . '"'
			.	' AND home_unit = "' . $home_unit . '"'
			.	' AND home_active = "Y"';
		
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$msg = "Failed when searching for duplicate homes.  Cannot reactivate this home.";
			$txt = "Search for duplicate home failed when attempting re-activation:\n"
				.	"  Error: " . mysqli_error($conn) . "\n  SQL: " . $sql . "\n";
			trigger_error($txt);
			$action = '';
	
		} else {
			$homes_found = mysqli_num_rows($qry);
			if ($homes_found == 0) {
				// OK to reactivate
				mysqli_free_result($qry);
				$home_active = "Y";
				$home_inactive_date = '';
				
			} else {
				// Duplicate home found
				$row = mysqli_fetch_assoc($qry);
				extract($row);
				mysqli_free_result($qry);
				
				$msg = "This home cannot be reactivated because there is a matching home "
					.	"in this association that is active:\\n\\n"
					.	"ResaleDocPro ID: " . $Dup_ID . " Acct: " . $Dup_Acct;
				if (GoodDate($Dup_Added)) 
					$msg .= " Added on: " .	date('M d, Y', strtotime($Dup_Added));
				$msg .= "\\nOwner: ";
				if ($Dup_Owner > '') $msg .= $Dup_Owner . "\\n";
				else $msg .= "(none entered)\\n";
				
				$action = '';
			} // end of returned records tests
		} // end of good query
	} // end of assn is active
} // end of reactivate

if ($err == '' && ($action == "save" || $action == "reactivate")) {
// Validate input.
	$val = '';
	if ($home_street == '' && $home_parcel_text == '') 					
		$val .= "<li>You must provide at least a street address or section/parcel/lot information.</li>";
	if ($home_city == '' || $home_state == '')
		$val .= "<li>The city and state are required.  (Postal code is optional.)</li>";
	elseif ($home_state == '??' || $home_state == '--')
		$val .= "<li>Please select a state.</li>";
		
	if ($home_type == 0) { 
		$home_use = 0;
		$val .= "<li>Please select a home type.</li>";
	} elseif (!array_key_exists($home_use, $aryUse)) {
		$home_use = 0;
		$val .= "<li>Please select the current use of the home.</li>";
	}

//	if ($home_asmt_pmt == 0)
//		$val .= "<li>You must enter a payment amount for the regular assessment.</li>";
	if ($home_asmt_pmt < 0) 
		$val .= "<li>The regular assessment payment amount cannot be negative.";
	if ($home_asmt_int == "U")
		$val .= "<li>You must select a payment interval for the regular assessment.</li>";
		
	for ($x=0; $x<5; $x++) {
		$t = '';
		$w = '';
		switch($x) {
			case 0:	
				if ($ca_master_balances == "Y") {
					$t = "mstr"; 
					$w = "Master Association Assessment";
				}
				break;
			case 1: 
				if ($ca_addl_assn_fees == "Y") {
					$t = "addl";
					$w = "Additional Association";
				}
				break;
			case 2:
				if ($ca_fin_special_now == "Y") {
					$t = "spcl"; 
					$w = "Special Assessment";
				}
				break;
			case 3: 
				if ($ca_parking_fee	== "Y") {
					$t = "park"; 
					$w = "Parking Fee";
				}
				break;
			case 4: 
				$t = "other"; 
				$w = "Other Recurring Payment";
				break;
		}
		if ($t > '') {
			if (${"home_" . $t . "_int"} != "N" && ${"home_" . $t . "_int"} != "X") {
				if (${"home_" . $t . "_pmt"} == '') {
					$val .= "<li>The " . $t . " recurring payment amount is blank.";
				} elseif (${"home_" . $t . "_pmt"} == 0) {
					$val .= "<li>The " . $t . " recurring payment amount is zero.";
				} elseif (${"home_" . $t . "_pmt"} < 0) {
					$val .= "<li>The " . $t . " recurring payment amount is negative.";
				}
			}
	
			if (${"home_" . $t . "_int"} == "V" || ${"home_" . $t . "_int"} == "U") {
				$val .= "<li>The " . $t . " recurring payment interval is invalid.";
			}
			if (${"home_" . $t . "_pmt"} > 0 && 
				(${"home_" . $t . "_desc"} == '' || ${"home_" . $t . "_desc"} == '(n/a)')) {
				$val .= "<li>The description of the " . $t . " recurring payment is missing.";
			}
		}
	}
	
	if ($home_other_bal != 0 || $home_other_pmt != 0) {
		if (!$home_other_desc > '' || $home_other_desc == "(n/a)") {
			$val .= "<li>Please provide a specific description for the Other Recurring Payment.";
		}
	}
	
	if ($home_ccr_vio == '')
		$val .= "<li>Please make a selection for CCR violations.</li>";
	if ($home_ccr_vio == 'Y' && strlen($home_ccr_text) < 5)
		$val .= "<li>Please describe the CCR violations.</li>";
		
	if ($home_code_vio == '')
		$val .= "<li>Please make a selection for code violations.</li>";
	if ($home_code_vio == 'Y' && strlen($home_code_text) < 5)
		$val .= "<li>Please describe the Code violations.</li>";
		
	if ($home_land_use == '')
		$val .= "<li>Please make a selection for land use issues.</li>";
	if ($home_land_use == 'Y' && strlen($home_land_use_text) < 5)
		$val .= "<li>Please describe the Land Use issues.</li>";
		
	if ($home_suits_filed == '')
		$val .= "<li>Please make a selection for lawsuits against the home.</li>";
	if ($home_suits_filed == 'Y' && strlen($home_suits_text) < 5)
		$val .= "<li>Please describe the Suits Filed.</li>";
	if ($val > '') {
		if ($action == "reactivate") {
			$msg .= "\\nWe cannot reactivate this home until the missing or "
				. "invalid data has been corrected.\\n\\n"
				. "Once that has been done, click the Re-Activate link again.\\n";
		} else {
			$msg .= "\\nWe cannot save your changes until the missing or "
				. "invalid data shown at the top of this page has been corrected.";
		}
		$action = '';
	}
}

if ($err == '' && ($action == 'save' || $action == "deactivate" || $action == "reactivate")) {
	if ($home_id == -1) {						// This is a new record.
		$q = '", "';
		$n = ', ';
		$sql = "INSERT INTO homes ( "
		 . "home_cam, home_ca, home_blocked, home_acct, home_type, home_use, home_reo, home_declarant, "
		 . "home_affordable, home_stabilized, home_parcel_text, home_phase, home_house, "
		 . "home_street, home_unit, home_city, home_state, home_zip, home_county, home_notes, "
		 . "home_owner_last, home_owner_first, home_collection, "
		 . "home_asmt_pmt, home_spcl_pmt, home_mstr_pmt, home_addl_pmt, home_park_pmt, home_other_pmt, "
		 . "home_asmt_int, home_spcl_int, home_mstr_int, home_addl_int, home_park_int, home_other_int, "
		 . "home_asmt_bal, home_spcl_bal, home_mstr_bal, home_addl_bal, home_park_bal, home_other_bal, "
		 . "home_fines, home_late_fees, home_interest, home_demand_fees, home_atty_fees, "
		 . "home_balances_date, home_delin_bal, home_lien, home_foreclosure, "
		 . "home_ccr_vio, home_ccr_text, home_code_vio, home_code_text, home_land_use, home_land_use_text, "
		 . "home_suits_filed, home_suits_text, "
		 . "home_mstr_desc, home_addl_desc, home_spcl_desc, home_park_desc, home_other_desc, home_date_added "

		 . ") VALUES ( "
		 . $home_cam 			. $n 
		 . $home_ca 			. ', "' 
		 . $home_blocked 		. $q
		 . $home_acct 			. $q
		 . $home_type 			. $n 
		 . $home_use 			. ', "'
		 . $home_reo 			. $q
		 . $home_declarant 		. $q
		 . $home_affordable 	. $q 
		 . $home_stabilized 	. $q 
		 . SavePrep($home_parcel_text) 	. $q 
		 . $home_phase		 	. $q 
		 . $home_house 			. $q
		 . $home_street 		. $q 
		 . $home_unit 			. $q 
		 . $home_city 			. $q 
		 . $home_state			. $q 
		 . $home_zip 			. $q 
		 . $home_county 		. $q 
		 . SavePrep($home_notes, false)	. $q 
		 . $home_owner_last 	. $q
		 . $home_owner_first 	. $q 
		 . $home_collection 	. '", ' 
		 . $home_asmt_pmt		. $n
		 . $home_spcl_pmt		. $n
		 . $home_mstr_pmt		. $n
		 . $home_addl_pmt		. $n
		 . $home_park_pmt		. $n
		 . $home_other_pmt		. ', "'
		 . $home_asmt_int		. $q
		 . $home_spcl_int		. $q
		 . $home_mstr_int		. $q
		 . $home_addl_int		. $q
		 . $home_park_int		. $q
		 . $home_other_int		. '", '
		 . $home_asmt_bal		. $n
		 . $home_spcl_bal		. $n
		 . $home_mstr_bal		. $n
		 . $home_addl_bal		. $n
		 . $home_park_bal		. $n
		 . $home_other_bal		. $n
		 . $home_fines			. $n
		 . $home_late_fees		. $n
		 . $home_interest		. $n
		 . $home_demand_fees	. $n
		 . $home_atty_fees		. $n;
			 
		if (!GoodDate($home_balances_date)) $sql .= 'NULL, ';
		else $sql .= "'" . date('Y-m-d', strtotime($home_balances_date)) . "', ";
		
		$sql .= $home_delin_bal	. ', "'
			 . $home_lien 			. $q
			 . $home_foreclosure 	. $q		
			 . $home_ccr_vio		. $q
			 . $home_ccr_text		. $q
			 . $home_code_vio		. $q
			 . $home_code_text		. $q
			 . $home_land_use		. $q
			 . $home_land_use_text	. $q
			 . $home_suits_filed	. $q
			 . $home_suits_text		. $q
			 . $home_mstr_desc		. $q
			 . $home_addl_desc		. $q
			 . $home_spcl_desc		. $q
			 . $home_park_desc		. $q
			 . $home_other_desc		. '", '
			 . "'" . Date('Y-m-d', time()) . "' )";
			 
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$err = "Unable to add a new home.  Cannot continue.";
				$txt = "Failed inserting new home record:\n"
					. "  Error: " . mysqli_error($conn) 
					. "\n  SQL was: " . $sql . "\n";
				trigger_error($txt);
				
			} else {
				$home_id = mysqli_insert_id($conn);
				$saved 	= 'Y';
				$msg .= "\\nThe new home was added.\\n";
			
			// Add the prepayment defaults.
			}
			
	} else {		// Update an existing record.
	
		$q = '", ';
		$c = ', ';
		$sql = 'UPDATE homes SET '
			 . 'home_cam = ' 			. $home_cam 		. $c 
			 . 'home_ca = ' 			. $home_ca 			. $c
			 . 'home_blocked = "' 		. $home_blocked 	. $q 
			 . 'home_acct = "' 			. $home_acct 		. $q
			 . 'home_type = ' 			. $home_type 		. $c 
			 . 'home_use = ' 			. $home_use 		. $c
			 . 'home_reo = "' 			. $home_reo 		. $q 
			 . 'home_declarant = "' 	. $home_declarant	. $q
			 . 'home_affordable = "' 	. $home_affordable 	. $q 
			 . 'home_stabilized = "' 	. $home_stabilized 	. $q 
			 . 'home_parcel_text = "' 	. SavePrep($home_parcel_text) . $q 
			 . 'home_phase = "'		 	. $home_phase	 	. $q 
			 . 'home_house = "' 		. $home_house 		. $q
			 . 'home_street = "' 		. $home_street 		. $q 
			 . 'home_unit = "' 			. $home_unit 		. $q 
			 . 'home_city = "' 			. $home_city 		. $q 
			 . 'home_state = "' 		. $home_state 		. $q 
			 . 'home_zip = "' 			. $home_zip 		. $q 
			 . 'home_county = "' 		. $home_county 		. $q 
			 . 'home_notes = "' 		. SavePrep($home_notes, false) . $q 
			 . 'home_owner_last = "' 	. $home_owner_last 	. $q
			 . 'home_owner_first = "' 	. $home_owner_first . $q 
			 . 'home_collection = "' 	. $home_collection  . $q
			 
			 . 'home_asmt_pmt = ' 		. $home_asmt_pmt	. $c
			 . 'home_spcl_pmt = ' 		. $home_spcl_pmt	. $c
			 . 'home_mstr_pmt = ' 		. $home_mstr_pmt	. $c
			 . 'home_addl_pmt = ' 		. $home_addl_pmt	. $c
			 . 'home_park_pmt = ' 		. $home_park_pmt	. $c
			 . 'home_other_pmt = ' 		. $home_other_pmt	. $c
			 
			 . 'home_asmt_int = "' 		. $home_asmt_int	. $q
			 . 'home_spcl_int = "' 		. $home_spcl_int	. $q
			 . 'home_mstr_int = "'		. $home_mstr_int	. $q
			 . 'home_addl_int = "' 		. $home_addl_int	. $q
			 . 'home_park_int = "' 		. $home_park_int	. $q
			 . 'home_other_int = "' 	. $home_other_int	. $q
			 
			 . 'home_spcl_desc = "' 	. $home_spcl_desc	. $q
			 . 'home_mstr_desc = "'		. $home_mstr_desc	. $q
			 . 'home_addl_desc = "' 	. $home_addl_desc	. $q
			 . 'home_park_desc = "' 	. $home_park_desc	. $q
			 . 'home_other_desc = "' 	. $home_other_desc	. $q;
			 
		if (GoodDate($home_balances_date)) 
			$sql .= "home_balances_date = '" . date('Y-m-d', strtotime($home_balances_date)) . "', ";
		else
			$sql .= 'home_balances_date = NULL, ';
				 
		$sql.= 'home_asmt_bal = ' 		. $home_asmt_bal	. $c
			 . 'home_spcl_bal = ' 		. $home_spcl_bal	. $c
			 . 'home_mstr_bal = '		. $home_mstr_bal	. $c
			 . 'home_addl_bal = ' 		. $home_addl_bal 	. $c
			 . 'home_park_bal = ' 		. $home_park_bal	. $c
			 . 'home_other_bal = ' 		. $home_other_bal	. $c

			 . 'home_fines = '			. $home_fines		. $c
			 . 'home_late_fees = ' 		. $home_late_fees	. $c
			 . 'home_interest = '		. $home_interest	. $c
			 . 'home_demand_fees = ' 	. $home_demand_fees . $c
			 . 'home_atty_fees = ' 		. $home_atty_fees	. $c
			 . 'home_delin_bal = ' 		. $home_delin_bal	. $c
			 
			 . 'home_addl_desc = "'		. $home_addl_desc	. $q
			 . 'home_other_desc = "'	. $home_other_desc	. $q
					 
			 . 'home_lien = "' 			. $home_lien 		. $q 
			 . 'home_foreclosure = "' 	. $home_foreclosure . $q
			 . 'home_ccr_vio	 = "' 	. $home_ccr_vio		. $q
			 . 'home_ccr_text	 = "' 	. $home_ccr_text 	. $q
			 . 'home_code_vio	 = "' 	. $home_code_vio	. $q
			 . 'home_code_text	 = "' 	. $home_code_text	. $q
			 . 'home_land_use	 = "' 	. $home_land_use	. $q
			 . 'home_land_use_text = "' . $home_land_use_text	. $q
			 . 'home_suits_filed = "' 	. $home_suits_filed	. $q
			 . 'home_suits_text	 = "' 	. $home_suits_text 	. '" ';
			 
		if ($action == "deactivate") {
			$sql .= ', home_active = "N", '
				.	"home_inactive_date = NOW(), "
				.	'home_inactive_reason = "' . $home_inactive_reason . '"';
		}
		if ($action == "reactivate") {
			$sql .= ', home_active = "Y", '
				.	"home_inactive_date = NULL, "
				.	'home_inactive_reason = ""';
		}
		
		$sql .= " WHERE home_id = " . $home_id;

//trigger_error($sql);
			 
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			if ($action == "deactivate") {
				$err = "Failed when saving changes to deactivate the home.";
			} elseif ($action == "reactivate") {
				$err = "Failed when saving changes to re-activate the home.";
			} else { 
				$err = "Failed when saving your changes.";
			}
			$txt = $err . "\n  Error: " . mysqli_error($conn) 
				. '\n  SQL was: ' . $sql . "\n";
			trigger_error($txt);
			
			$err .= " Any changes made since the last save have been lost.";
			$action = '';
			
		} else {
			$saved = 'Y';
			$home_last_update = date('Y-m-d H-i-s', time());
			if ($action == "deactivate") {
				$msg .= "\\nThe home was successfully deactivated. No further orders "
					. "may be entered for this home.\\n";
				if ($cam_software_acctng == "Jenark") {
					$msg .= "\\nThe Jenark routine will NOT automatically re-activate "
						. "this home. If it needs to be reactivated, you must do so "
						. "manually.\\n";
				}
				$action = "cancel";
				
			} elseif ($action == "reactivate") {
				$msg .= "\\nThe home was successfully re-deactivated.\\n";
				if ($cam_software_acctng == "Jenark") {
					$msg .= "\\nNOTE! The Jenark routine will automatically deactivate "
						. "this home again if a home with a matching account number is not "
						. "in the Jenark file. To prevent this, be sure that you immediately "
						. "verify that a home with this account number is set up in Jenark.\\n";
				}
				$action = '';
				
			} else {
				$msg .= "\\nYour changes have been saved.\\n";
				if ($cam_software_acctng == "Jenark") {
					$msg .= "\\nIf you changed the name, address, balance or delinquent "
						. "amount, those fields will be updated with the values in Jenark "
						. "the next time their file is processed.  If you have not already "
						. "done so, you should immediately update the home in Jenark so "
						. "that your changes here will not be overwritten.\\n";
				}
				$action = '';
			}
		}
	} // end of else update
} // end of test of cmdSave

if ($action == "home") {
	$action = "goto";
	$lnk = "adiMain.php";
}

if ($action == "cancel") {
	$_SESSION['sn_home'] = 0;
	$action = "goto";
	$lnk = PagePop();
}

if ($action == "caInfo") {
	$action = "goto";
	$_SESSION['sn_assn'] = $home_ca;
	$lnk = "adiCA8.php";
}

$camname = HTMLPrep($cam_name);
$assnname = HTMLPrep($ca_name);

mysqli_close($conn);

// Get questions for fields from database.
$aryQuestions = GetQuestionAry("homes");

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

<title>Home Information</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>
<script type="text/javascript" src="calendar_db.js"></script>
<link rel="stylesheet" href="calendar.css">

<script type="text/javascript">

var msg = "<?php echo $msg;?>";
var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
if (msg > '') alert(msg);

if (actn == "goto" && lnk > '') window.location.replace(lnk);

function AskCancel()
{
	var homeid = "<?php echo $home_id;?>";	
	var saved = document.getElementById("saved").value;
	
	if (saved == 'N') {
		if (homeid == -1) {
			if (confirm("Click OK to abort adding this home or Cancel to return to the form.")) SubmitIt('cancel');
		} else {
			if (confirm("Click OK to abandon your changes or Cancel to return to the form.")) SubmitIt('cancel');
		}
	} else {
		SubmitIt('cancel');
	}
}

function Changed()
{
	document.getElementById("saved").value = 'N';
	document.getElementById("cmdCancel").value = "Cancel";
	document.getElementById("cmdSave").disabled = false;
	HighlightBlankControls(document.adiHomeInfo, "lightblue");
	CheckMissingInfo();
}

function ChangedAcct(ctl)
{
	var soft = "<?php echo $cam_software_acctng;?>";
	var cam = "<?php echo $home_cam;?>";
	var txt = ctl.value;
	
	txt = txt.replace('"', '');
	txt = txt.toUpperCase();
	ctl.value = txt;
	Changed();
}

function ChangedAcctCode(ctl)
{
	var soft = "<?php echo $cam_software_acctng;?>";
	var cam = "<?php echo $home_cam;?>";
	var txt = ctl.value;
	
	txt = txt.replace('"', '');
	txt = txt.toUpperCase();
	ctl.value = txt;
	Changed();

	if (soft == "Jenark" && txt > '' && (cam == 8 || cam == 495)) {
		if (txt.length == 12) {
			ctl.value = txt.substr(0, 10);
		} else if (!(txt.length == 10)) {
			alert("The Home/Unit Code should be 10 characters.");
			return;
		}
		alert("This 10-character code is used to update this home to reflect the "
			+ " proper account number.  Be sure that it is correct.");
	}
}

function ChangedBal(ctl)
{
	ctl.value = NumFormat(NumFloat(ctl.value));
	var b = '';
	var tot = 0;
	for (x = 0; x < 11; x++) {
		switch (x) {
			case 0: b = "home_asmt_bal";	break;
			case 1: b = "home_spcl_bal";	break;
			case 2: b = "home_mstr_bal";	break;
			case 3: b = "home_addl_bal";	break;
			case 4: b = "home_park_bal";	break;
			case 5: b = "home_other_bal";	break;
			case 6: b = "home_fines";		break;
			case 7: b = "home_late_fees";	break;
			case 8: b = "home_interest";	break;
			case 9: b = "home_demand_fees"; break;
			case 10: b = "home_atty_fees";	break;
		}
		tot = tot + NumFloat(document.getElementById(b).value);
	}
	document.getElementById("total_bal").value = NumFormat(tot);	// tot has already been through NumFloat
	
	Changed();
}

function ChangedBlock()
{
	Changed();
		
	if (document.getElementById('home_active').value == "N") return;
		
	if (document.getElementById('home_blocked').checked) {
		document.getElementById('blockedRow').style.display = "";
		document.getElementById('activeRow').style.display = "none";
	} else {
		document.getElementById('blockedRow').style.display = "none";
		document.getElementById('activeRow').style.display = "";
	}
}

function ChangedDesc(ctl)
{
	Changed();
	
	var ctl = document.getElementById(ctl);
	if (ctl == undefined) {
		alert("function ChangedDesc(): Control is undefined.");
		return;
	}
	var dflt = '';
	if (ctl == "home_mstr_desc")  dflt = "<?php echo $ca_closing_mstr_desc;?>";
	if (ctl == "home_addl_desc")  dflt = "<?php echo $ca_closing_addl_desc;?>";
	if (ctl == "home_spcl_desc")  dflt = "<?php echo $ca_closing_spcl_desc;?>";
	if (ctl == "home_park_desc")  dflt = "<?php echo $ca_closing_park_desc;?>";
	if (ctl == "home_other_desc") dflt = "<?php echo $ca_closing_other_desc;?>";
	
	if (dflt > '') {
		if (ctl.value.length == 0) {
			ctl.style.color = "red";
			ctl.style.fontWeight = "bold";
		} else {
			ctl.style.fontWeight = "normal";
			if (ctl.value == dflt) ctl.style.color = "black";
			else ctl.style.color = "rgb(#a00000)";
		}
	} 
}

function ChangedInt(ctl)
{
	var i = ctl.value;
	if (i == "V" || i == "U") {
		alert("\nYou must select a specific interval for this particular home/unit.\n");
		ctl.value = "U";
		Changed();
		return;
	}
	if (ctl.name == 'home_other_int') {
		bal = document.getElementById('home_other_bal').value;
		bal = NumFloat(bal);
		if (i == "N" || i == "X") {
			if (bal == 0) {
				document.getElementById('home_other_desc').value = "(n/a)";
				ctl.value = "N";
				i = "N";
			} else {
				alert("\nPayment type cannot be changed because the balance is not zero.\n");
				ctl.value = "X";
				i = "X";
			}
		}
	}
	if (i == "N" || i == "X") {
		pmtname = ctl.name;
		pmtname = pmtname.replace("_int", "_pmt");
		document.getElementById(pmtname).value = "0.00";
	}
	
	Changed();
}

function ChangedPhase()
{
	var val = document.getElementById('home_phase').value;
	p = val.toLowerCase();
	if (p.indexOf("n/a") > -1) val = "(n/a)";
	if (p.indexOf("unk") > -1 || p.indexOf("ukn") > -1) val = "(Unknown)";
	val = val.substr(0,1).toUpperCase() + val.substr(1);
	document.getElementById('home_phase').value = val; 
}

function ChangedPmt(ctl)
{
	var amt = NumFloat(ctl.value);
	ctl.value = NumFormat(amt,2);
	
	var fld = ctl.name;
	var intfld = fld.replace("_pmt", "_int");
	var balfld = fld.replace("_pmt", "_bal");
	var	bal = NumFloat(document.getElementById(balfld).value);
	
	if (amt == 0) {
		if (fld == "home_mstr_pmt") {
			var txt = "\nIt's very unusual for the Master Association payment to be zero.\n\n"
				+ "If this home/unit actually does not pay Master Association fees, click "
				+ "'OK'. Otherwise, click 'Cancel'.\n";
			if (confirm(txt)) {
				document.getElementById('home_mstr_int').value = "X";
			} else {
				document.getElementById('home_mstr_pmt').value =
					document.getElementById('home_mstr_pmt').defaultValue;
			}
		}
		if (fld == "home_addl_pmt") {
			document.getElementById('home_addl_int').value = "X";
		}
		if (fld == "home_other_pmt") {
			document.getElementById(intfld).value = "N";
			if (bal == 0) document.getElementById('home_other_desc').value = "(n/a)";
		}
		if (fld == "home_park_pmt") {
			document.getElementById('home_park_int').value = "X";
		}
	} else {	// new payment not zero
		var pmt = 0;
		if (fld == "home_addl_pmt") 		pmt = <?php echo $ca_closing_addl_pmt;?>;
		else if (fld == "home_other_pmt")	pmt = <?php echo $ca_closing_other_pmt;?>;
		else if (fld == "home_park_pmt")	pmt = <?php echo $ca_closing_park_pmt;?>;
		if (pmt > 0 && !(pmt == amt)) {
			alert("\nNOTE: Amount is different from the $" + NumFormat(pmt,2) + " entered on CA 8.\n");
		}
	}
	
	if (fld == "home_asmt_pmt") {
		var low = <?php echo $ca_asmt_reg_low;?>;
		var high = <?php echo $ca_asmt_reg_high;?>;
		var fixed = low == high;
		var pmtlow = NumFormat(low, 2);
		var pmthigh = NumFormat(high, 2);
		
		if (fixed && high == 0) {
			alert("\nThe regular assessment payment range for this association has not been set "
				+ "on CA 3 so we cannot verify the payment amount.\n\n"
				+ "You must set those values before you can process any orders.\n");
		} else if (fixed && !(amt == high)) {
			alert("\nAccording to page CA 3, the payment amount for this association is $"
				+ pmt + ". You must change the settings on CA 3 to use a "
				+ "different amount.\n");
			document.getElementById("home_asmt_pmt").value = pmt;
		} else if (amt < low || amt > high) {
			alert("\nThe amount you entered is outside of the payment range of $"
				+ pmtlow + " - $" + pmthigh + " on CA 3. You must update CA 3 if an "
				+ "amount outside of that range is needed.");
			document.getElementById("home_asmt_pmt").value =
				document.getElementById("home_asmt_pmt").defaultValue;
		}
	}
	
	if (fld == "home_spcl_pmt") {
		var low = <?php echo $ca_fin_special_low;?>;
		var high = <?php echo $ca_fin_special_high;?>;
		var fixed = low == high;
		var pmtlow = NumFormat(low, 2);
		var pmthigh = NumFormat(high, 2);

//alert("Low:" + low + " High:" + high);		
		if (fixed && high == 0) {
			alert("\nThe special assessment payment range for this association has not been set "
				+ "on CA 6 so we cannot verify the payment amount.\n\n"
				+ "You must set those values before you can process any orders.\n");
		} else if (fixed && !(amt == high)) {
			alert("\nAccording to page CA 6, the special assessment payment amount for this "
				+ "association is $" + pmt + ". You must change the settings on CA 6 to use a "
				+ "different amount.\n");
			document.getElementById("home_spcl_pmt").value = 
				document.getElementById("home_spcl_pmt").defaultValue;
		} else if (amt < low || amt > high) {
			alert("\nThe amount you entered is outside of the payment range of $"
				+ pmtlow + " - $" + pmthigh + " on page CA 6. You must update CA 6 if an "
				+ "amount outside of that range is needed.");
			document.getElementById("home_spcl_pmt").value =
				document.getElementById("home_spcl_pmt").defaultValue;
		}
	}
	Changed();
}


function ChangedRadio(ctlName)
{
	var val = '';
	var nameTxt = '';
	var f = document.adiHomeInfo;
	for (i=0; i<f[ctlName].length; i++) {
		if (f[ctlName][i].checked) val = f[ctlName][i].value;
	}
	

	switch (ctlName) {
		case "home_ccr_vio":
			nameTxt = "home_ccr_text";
			break;
		case "home_code_vio":
			nameTxt = "home_code_text";
			break;
		case "home_land_use":
			nameTxt = "home_land_use_text";
			break;
		case "home_suits_filed":
			nameTxt = "home_suits_text";
			break;
		default:
			nameTxt = "";
			break;
	}
	
	if (nameTxt > '') {
		if (val == "N") document.getElementById(nameTxt).value = '';
		else if (val == "Y") document.getElementById(nameTxt).focus();
	}

	Changed();
}

function ChangedText(ctl)
{
	var txt = ctl.value;
	ctl.value = txt.replace('"', '');
	Changed();
}

function ChangedUnitType()
{
	Changed();
	document.getElementById('home_use').value = 0;
	SubmitIt('');
}

function CheckMissingInfo()
{
	for (i=0; i<3; i++) {
		switch(i) {
			case 0:	var ctl1 = "home_ccr_vio";		var ctl2 = "home_ccr_text"; 	break;
			case 1: var ctl1 = "home_code_vio";		var ctl2 = "home_code_text";	break;
			case 2: var ctl1 = "home_land_use";		var ctl2 = "home_land_use_text";break;
			case 3: var ctl1 = "home_suits_filed";	var ctl2 = "home_suits_text";	break;
		}
		
		var val1 = RadioGet(document.adiHomeInfo[ctl1]);
		var val2 = document.getElementById(ctl2).value;
		
		if (val2 > '') {
			document.getElementById(ctl2).style.backgroundColor = "white";	
		} else if (val1 == "Y") {
			document.getElementById(ctl2).style.backgroundColor = "yellow";
		} else {
			document.getElementById(ctl2).style.backgroundColor = "lightblue";
		}
	}
}

function DeactivateHome()
{
	var txt = "ARE YOU SURE? \n\n"
			+ "If you click OK, this home will no longer be available for placing orders, "
			+ "either internally or by the public.\n\n"
			+ "Click Cancel to abort.\n\n";
			
	if (confirm(txt)) {
		var reason = '';
		reason = prompt("Reason for deactivating:", "");
		reason = reason.replace('"', "'");
		reason = trim(reason);
		if (!(reason.length > 5)) {
			alert("A reason is required. Deactivation was cancelled.");
			return;
		}
		document.getElementById('home_inactive_reason').value = reason;
		Changed();
		SubmitIt('deactivate');
	}
}

function DeleteHome()
{
	var txt = "ARE YOU SURE? \n\n"
			+ "if you click OK we will verify that this home was not part of an order.  If no orders \n"
			+ "are found, it will be deleted.  If it was part of an order, it will be deactivated. \n\n"
			+ "If deleted, that action cannot be 'undone'. \n\n"
			+ "Click Cancel to abort.";
			
	if (confirm(txt)) SubmitIt('delete');
}

function ShowHide(divName)
{
	if (document.getElementById(divName).style.display == "none")
		document.getElementById(divName).style.display = "block";
	else
		document.getElementById(divName).style.display = "none"
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiHomeInfo);
	document.adiHomeInfo.submit();	
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>

<body>
<div class="container">

<form name="adiHomeInfo" action="adiHomeInfo.php" method="post">
<?php 
	PageHeader("Home Information");
	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));		
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
		die($err);
	} 
?>

<input type="hidden" name="action" 		id="action" 	value="<?php echo $action;?>" />
<input type="hidden" name="saved"   	id="saved"  	value="<?php echo $saved;?>" />
<input type="hidden" name="home_id" 	id="home_id" 	value="<?php echo $home_id;?>" />
<input type="hidden" name="inspections" id="inspections" value="<?php echo $inspections;?>" />

<input type="hidden" name="home_active" 		id="home_active" 
	value="<?php echo $home_active;?>" />
<input type="hidden" name="home_addr_notes" 	id="home_addr_notes" 
	value="<?php echo $home_addr_notes;?>" />
<input type="hidden" name="home_date_added"		id="home_date_added"	value="<?php 
	if (GoodDate($home_date_added)) echo date('Y-m-d', strtotime($home_date_added));
	else echo '';?>" />
<input type="hidden" name="home_last_update"	id="home_last_update" value="<?php 
	if (GoodDate($home_last_update)) echo date('Y-m-d H:i:s', strtotime($home_last_update));
	else echo '';?>" />
<input type="hidden" name="home_inactive_date"	id="home_inactive_date" value="<?php 
	if (GoodDate($home_inactive_date)) echo date('Y-m-d', strtotime($home_inactive_date));
	else echo '';?>" />
<input type="hidden" name="home_inactive_reason" id="home_inactive_reason" 
	value="<?php echo $home_inactive_reason;?>" />

<?php
	if ($val > '' || $home_id == -1) {
		if ($val > '') { ?>
			<p class="warningmed" style="margin-left:10px; margin-bottom:0px">
				You must correct the following input problems before you can save your changes:
			</p>
			<ul style="margin-top:3px; margin-bottom:10px"><?php echo $val;?></ul><?php
		} elseif ($home_id == -1) { ?>
			<p class="medblue" style="padding-left:10px">
				Please complete the information below and click "Save".</p><?php
		} 
	}
?>

<table style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
	<tr>
    	<td colspan="2" style="height:16px; vertical-align:top; text-align:right; font-size:65%; color: #666666; padding-bottom:2px">
    		<?php echo $home_id . "/" . $home_cam . "/" . $home_ca;?>
        </td>
    </tr>
    <tr>
    	<td style="vertical-align: top">
        	<table style="border-style: none; border-spacing: 1px; padding: 0px">
				<tr>
					<td colspan="6" class="medblue">
						<?php if ($snusercam < 1) echo $camname;?>
						<input type="hidden" name="home_cam" id="home_cam" value="<?php echo $home_cam;?>" />
					</td>
				</tr>
                <tr>
                    <td colspan="6" class="medblue" style="padding-bottom:2px">
                    	<?php echo $assnname;?>
                        <input type="hidden" name="home_ca" id="home_ca" value="<?php echo $home_ca;?>" />
                    </td>
                </tr><?php
                
if ($showAddr > '') { ?>
                <tr>
                	<td colspan="6" class="largerblue" style="padding-top:2px">
                    	<?php echo $showAddr;?>
                	</td>
                </tr><?php
} ?>
                <tr><td colspan="6"><?php echo $err;?></td></tr><?php
                
if ($cam_software_acctng == "Jenark") { ?>
				<tr>
			    	<td colspan="6" class="adiblue" style="padding-top:15px; padding-bottom:5px">
			    		<b>Note!</b>&nbsp;&nbsp;Any changes made here to the name, address, regular assessment balance, or delinquent amount<br>will be overwritten when the next Jenark file is processed. You should update Jenark immediately.
			    	</td>
				</tr>
<?php
			
	if (strlen($home_addr_notes) > 0) { ?>
			    <tr>
			    	<td colspan="6" style="color:red; padding-left:10px; padding-top:10px">
			        	<b><i>The address for this home in Jenark has the following problem which 
			        	should be corrected:</i></b>
			        </td>
			    </tr>
			    <tr>
			        <td colspan="6" style="padding-left:15px">
			        	<?php echo $home_addr_notes;?>
			        </td>
			    </tr><?php
    } // end of Jenark address problem
} // end of Jenark text

if ($cam_software_acctng == "eUnify") { ?>
				<tr>
			    	<td colspan="6" class="adiblue" style="padding-top:15px; padding-bottom:10px">
			    		<b>Note!</b>&ensp;Any changes made here to the name or address will be overwritten when the next eUnify file is processed.<br>You should update eUnify immediately with the same changes.
			    	</td>
				</tr><?php
} ?>				           
            </table>
        </td>
        <td style="vertical-align: top; text-align: right">
			<table style="border-style: none; border-spacing: 0px; padding: 0px; float:right">
            	<tr><td style="height: 25px; vertical-align: top; text-align: left"><a href="javascript: AskCancel()">Back</a></td></tr>
            	<tr><td style="text-align: left"><a href="javascript: ShowHide('finTable')">Show/Hide Balances</a></td></tr>
            	<tr><td style="text-align: left"><a href="javascript: ShowHide('litTable')">Show/Hide Litigation</a></td></tr>
            	<tr id="delRow"><td style="height: 35px; text-align: left"><a href="javascript: DeleteHome()">Delete This Home</a></td></tr>
            	<tr><td style="text-align: left"><a href="javascript: SubmitIt('home')">Main Menu</a></td></tr>
            </table>
        </td>
    </tr>
</table>

<table style="width: 700px; border-style: none; border-spacing: 0px; padding: 0px">
	<tr>
		<td style="width: 85px; height: 2px"></td>
		<td style="width: 85px; height: 2px"></td>
		<td style="width: 130px; height: 2px"></td>
		<td colspan="2" style="height: 2px"></td>
		<td style="height: 2px"></td>
    </tr>
 
<?php if (GoodDate($home_inactive_date) || $home_blocked == "Y") { ?>
	<tr>
		<td colspan="6" style="color:red; font-weight:bold; text-align:center"><?php
			if ($home_active == 'N') {
				echo 'This home is deactivated.';
			} elseif ($home_blocked == "Y") {
				echo 'Public cannot enter orders for this home.';
			} ?>
		</td>
	</tr>
<?php } ?>   

  	<tr>
    	<td>Account #&nbsp;</td>
        <td colspan="2">
       	  <input type="text" name="home_acct" id="home_acct" size="20" 
       	  	onchange="ChangedAcct(this)" value="<?php echo $home_acct;?>" />
        </td>
		<td>&nbsp;</td>
    </tr>
   	<tr><td colspan="6" style="height: 10px"></td></tr>
    <tr>
    	<td>&nbsp;</td><?php
    	if ($cam_software_acctng == "eUnify") { ?>
    	<td colspan="5" style="font-size:smaller; font-weight:bold">Full Name(s)</td><?php
    	} else { ?>
        <td colspan="2"><span style="font-size: smaller"><b>First Name(s)</b></span></td>
        <td colspan="3"><span style="font-size: smaller"><b>Last Name(s)</b></span></td><?php
        } ?>
        <td>&nbsp;</td>
    </tr>
    <tr>
    	<td>Owner(s)&nbsp;</td><?php
    	if ($cam_software_acctng == "eUnify") { ?>
    	<td colspan="5">
        	<input type="text" name="home_owner_last" id="home_owners_last" size="34"
            	onchange="ChangedText(this)" value="<?php echo $home_owner_last;?>" />&nbsp;
        	<input type="hidden" name="home_owner_first" id="home_owners_first" size="24"
            	value="<?php echo $home_owner_first;?>" />&nbsp;
            	
    	</td><?php
    	} else { ?>
        <td colspan="2">
        	<input type="text" name="home_owner_first" id="home_owners_first" size="24"
            	onchange="ChangedText(this)" value="<?php echo $home_owner_first;?>" />&nbsp;
        </td>
        <td colspan="3">
        	<input type="text" name="home_owner_last" id="home_owners_last" size="28"
            	onchange="ChangedText(this)" value="<?php echo $home_owner_last;?>" />&nbsp;
        </td><?php
        } ?>
    </tr>
    <tr><td colspan="6" style="height: 10px"></td></tr>
    
    <tr>
    	<td>&nbsp;</td>
        <td colspan="1"><span style="font-size: smaller"><b>House #</b></span></td>
        <td colspan="2"><span style="font-size: smaller"><b>Street Name</b></span></td>
        <td colspan="2"><span style="font-size: smaller"><b>Unit</b></span></td>
    </tr>
    <tr>
        <td rowspan="7" style="vertical-align: top">Physical<br>Address<br>of Unit</td>
  		<td><input type="text" name="home_house" id="home_house" size="8" onchange="ChangedText(this)" value="<?php echo $home_house;?>" /></td>
        <td colspan="2">
        	<input type="text" name="home_street" id="home_street" onchange="ChangedText(this)" 
            	size="20" value="<?php echo $home_street;?>" />
        </td>
        <td colspan="2">
        	<input type="text" name="home_unit" id="home_unit" size="10" onchange="ChangedText(this)" 
            	value="<?php echo $home_unit;?>" />&nbsp;&nbsp;
            <span class="adiblue" style="font-size: 80%">(Don't include 'Apt', 'Unit' or '#')</span>
        </td>
    </tr>

    <tr><td colspan="5" style="height: 5px"></td></tr>
    <tr>
        <td colspan="2"><span style="font-size: smaller"><b>City</b></span></td>
        <td><span style="font-size: smaller"><b>State</b></span></td>
        <td><span style="font-size: smaller"><b>Zip</b></span></td>
        <td><span style="font-size: smaller"><b>County</b></span></td>
    </tr>
    <tr>
        <td colspan="2">
       	  	<input type="text" name="home_city" id="home_city" value="<?php echo $home_city;?>" onchange="ChangedText(this)" />
        </td>
        <td>
       	  	<select name="home_state" id="home_state" >
    		<?php	StatesList2 ($home_state); ?>
			</select>
        </td>
        <td>
        	<input type="text" name="home_zip" id="home_zip" size="10" value="<?php echo $home_zip;?>" onchange="Changed()" />
		</td>
        <td>
        	<input type="text" name="home_county" id="home_county" size="12" value="<?php echo $home_county;?>" onchange="ChangedText(this)" />
        </td>
    </tr>
    <tr><td colspan="5" style="height: 10px"></td></tr>
    <tr>
        <td colspan="5"><span style="font-size: smaller"><b>Section/Parcel/Lot</b></span>
        	<span class="adiblue" style="font-size:80%; padding-left:30px">(Not required unless there is no assigned street address.)</span>
        </td>
    </tr>
    <tr>
        <td colspan="5">
            <input type="text" name="home_parcel_text" id="home_parcel_text" size="48"
            	onchange="ChangedText(this)" value="<?php echo $home_parcel_text;?>" />
        </td>
    </tr>
    
    <tr>
    	<td style="padding-top:10px">
    		Phase
    	</td>
    	<td colspan="2" style="padding-top:10px">
    		<input type="text" id="home_phase" name="home_phase" onchange="ChangedPhase()"
    			value="<?php echo $home_phase;?>" />
    	</td>
    	<td colspan="3" class="adiblue" style="font-size:80%; padding-top:10px">
   			Enter '(n/a)', '(Unknown)' or the phase ID/Number/Name.	
    	</td>
    </tr>
    
    <tr><td colspan="6">&nbsp;</td></tr>
    
    <tr><td colspan="6" style="height: 25px">Select Home/Unit Type &amp; Use:</td></tr>
    <tr  id = "typeRow">
    	<td style="text-align: right">Type:&nbsp;</td>
        <td colspan="2">
        	<select name="home_type" id="home_type" onchange="ChangedUnitType()"><?php
        	$sql = "SELECT lu_value, lu_text FROM lu_home_type ORDER BY list_order";
			OptionsFromQuery($sql, 0, 1, $home_type); ?>
            </select>
        </td>
        <td colspan="3">Use:&nbsp;
        	<select name="home_use" id="home_use" onchange="Changed()"><?php
        	OptionsFromArray2($aryUse, $home_use); ?>
            </select>
        </td>
    </tr>
    <tr><td colspan="6">&nbsp;</td></tr>
    
    <tr>
   	  <td colspan="6" style="height: 25px">Check all that apply:</td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
        <td colspan="5">
	    	<table style="width: 100%; border-style: none; border-spacing: 0px; padding: 0px">
            	<tr>
                    <td style="width: 33%">
                        <input type="checkbox" name="home_collection" id="home_collection" <?php 
						if ($home_collection == 'Y') echo ' checked';?> onclick="Changed()" />
						In Collection
                    </td>
                    <td style="width: 33%">
                        <input type="checkbox" name="home_affordable" id="home_affordable" <?php 
						if ($home_affordable == 'Y') echo ' checked';?> onclick="Changed()" />
						Affordable Housing
                    </td>
                    <td style="width: 33%">
                        <input type="checkbox" name="home_declarant" id="home_declarant" <?php 
						if ($home_declarant == 'Y') echo ' checked';?> onclick="Changed()" />
						Declarant Owned
                    </td>
                </tr>
                <tr>
                    <td>
                        <input type="checkbox" name="home_lien" id="home_lien" <?php 
						if ($home_lien == 'Y') echo ' checked';?>  onclick="Changed()"/>
						Association Lien
                    </td>
                    <td style="width: 33%">
                        <input type="checkbox" name="home_stabilized" id="home_stabilized" <?php 
						if ($home_stabilized == 'Y') echo ' checked';?> onclick="Changed()" />
						Rent Stabilized
                    </td>
                    <td>
                        <input type="checkbox" name="home_reo" id="home_reo" <?php 
						if ($home_reo == 'Y') echo ' checked';?> onclick="Changed()" />
						Bank Owned (REO)
                    </td>
                </tr>
                <tr>
                    <td>
                        <input type="checkbox" name="home_foreclosure" id="home_foreclosure" <?php 
						if ($home_foreclosure == 'Y') echo ' checked';?> onclick="Changed()" />
						Assn. Foreclosure
                    </td>
                    <td colspan="2">
                        <input type="checkbox" name="home_blocked" id="home_blocked" onclick="ChangedBlock()" 
                        	<?php if ($home_blocked == 'Y') echo " checked";?> />
                        	Public users cannot enter orders for this home.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
    <tr>
    	<td colspan="6" style="height: 10px"></td>
    </tr>
    <tr>
    	<td style="padding-top:10px; padding-bottom:10px">History:</td>
		<td colspan="2" style="padding-top:10px; padding-bottom:10px">Added:&nbsp;&nbsp;<?php
			if ($home_id == -1) {
				echo '&nbsp;';
			} elseif (!GoodDate($home_date_added)) {
				echo '(missing)';		
			} else {
				echo date("M j, Y", strtotime($home_date_added));
			} ?>
        </td>
        <td colspan="3" style="padding-top:10px; padding-bottom:10px">
        	Last Update:&nbsp;&nbsp;<?php
			if (GoodDate($home_last_update)) echo date("M j, Y H:i:s", strtotime($home_last_update));
			else echo "(Never)";?>
        </td>
    </tr>

	<tr id="inactiveRow"<?php if ($home_active != 'N') echo ' style="display:none"';?>>
    	<td style="vertical-align:top">Status:</td>
    	<td style="color:red; vertical-align:top; font-weight:bold">Inactive</td>
    	<td colspan="3" class="adiblue" style="vertical-align:top">
        	<i>Deactivated <?php 
			if (GoodDate($home_inactive_date)) {
				echo date('M d, Y', strtotime($home_inactive_date));
			} else {
				echo '&ensp;(Date unknown.)';
			}
			if (strlen($home_inactive_reason) > 0) {
				echo '<br>Reason:&ensp;' . $home_inactive_reason;
			} ?>
			</i>
		</td>
		<td style="vertical-align:top"><?php
			if ($ut == "Customer Service" || $ca_active = 'N' || $cam_active = 'N') echo '&nbsp';
			else echo '<a href="javascript: SubmitIt(' . "'reactivate'" . ')">Re-Activate</a>';?>
		</td>
    </tr>
    
    <tr id="activeRow"<?php if ($home_active == 'N' || $home_blocked == 'Y') echo ' style="display:none"';?>>
    	<td style="vertical-align:top">Status:</td>
    	<td colspan="2" style="vertical-align:top">Active</td>
		<td colspan="3" style="vertical-align:top"><?php
			if ($ut == "Customer Service") echo '&nbsp';
			else echo '<a href="javascript: DeactivateHome()">Deactivate this home.</a>';?>
        </td>
    </tr>
    
    <tr id="blockedRow"<?php if ($home_active == 'N' || $home_blocked != 'Y') echo ' style="display:none"';?>>
    	<td style="vertical-align:top">Status:</td>
    	<td style="vertical-align:top; font-weight:bold; color:red">Blocked</td>
		<td colspan="3" class="adiblue" style="vertical-align:top">
				<i>Public users cannot enter orders for this home</i>.<br>
				<span style="font-size:80%"><i>(Uncheck the box above to remove block.)</i></span>
        </td>
        <td style="vertical-align:top"><?php
			if ($ut == "Customer Service") echo '&nbsp';
			else echo '<a href="javascript: DeactivateHome()">Deactivate this home.</a>';?>
        </td>
    </tr>
    
  	<tr>
    	<td style="vertical-align:top; padding-top:10px;padding-bottom:20px">Notes:</td>
    	<td colspan="5" style="vertical-align:top;padding-top:10px;padding-bottom:20px">
    		<?php TextAreaCreate("home_notes", $home_notes, 75);?>
    	</td>
    </tr>
</table> 

<a id="acctinfo"></a>
<table id="finTable" style="border-style: none; border-spacing: 0px; padding: 0px">
	<tr>
    	<td colspan="4"><span style="font-size: larger"><b>Account Information</b></span></td>
        <td colspan="2">&nbsp;</td>
    </tr>

    <tr>
    	<td style="width: 10px">&nbsp;</td>
    	<td style="padding-top:5px">As-Of Date</td>
        <td colspan="3" style="padding-top:5px">
        	<input type="text" name="home_balances_date" id="home_balances_date" 
				style="width:110px" value="<?php
			if (date('Y', strtotime($home_balances_date)) < '2010') 
				echo ''; 
			else 
				echo date('M j, Y', strtotime($home_balances_date));
			?>" onchange="Changed()" />&nbsp;
		  <script type="text/javascript">
            new tcal ({
                'formname': 'adiHomeInfo',
                'controlname': 'home_balances_date',
				'id': 'deactivate'
            });
            </script>        
        </td>
        <td rowspan="11" style="text-align:left; vertical-align:top; padding-left:15px; padding-top:0px">
        	<table class="adiblue" style="border-style:none; text-align:center">
				<tr>
					<td style="text-align:center; font-weight:bold; padding-top:20px"><?php
						if ($ut != "Customer Service") { ?>
							<a href="javascript: SubmitIt('caRefresh')">Load Association Defaults</a>&emsp;<?php
						} else {
							echo '&nbsp;';
						} ?>
					</td>
				</tr>
				<tr><td style="height:20px">&nbsp;</td></tr> 
        		<tr>
        			<td style="padding-bottom:5px;text-align:center; font-weight:bold">
						Setting Payments &amp; Intervals&emsp;
        			</td>
        		</tr>
        		<tr>
			    	<td style="text-align:left; font-size:80%">
If a needed payment type does not show, it has not<br>
been properly set up on page CA Settings 8.
					</td>
        		</tr>
        		<tr>
			    	<td style="text-align:left; font-size:80%">
If a payment amount or interval cannot be changed,<br>
it is fixed for all homes.
					</td>
        		</tr>
        		<tr>
			    	<td style="text-align:left; font-size:80%">
Select "None" for the Interval if this home does not<br>
pay that fee. This will zero out the Payment.
					</td>
        		</tr>
        		<tr>
			    	<td style="text-align:left; font-size:80%; padding-top:2px">
Likewise, changing the Payment Amount to zero will<br>set
the Interval to "None".
			    	</td>			    	
        		</tr>
        		<tr>
			    	<td style="text-align:left; font-size:80%; padding-top:2px">
To load the defaults for all Types, Intervals, and<br>
Payments from page CA Settings 8, click the link above.<br>If
no default is set, the value here won't be changed.
			    	</td>			    	
        		</tr>
				<tr>
					<td style="padding-top:5px; font-size:90%">
						<b><a href="javascript: SubmitIt('caInfo')">Go to CA Settings 8</a></b>
					</td>
				</tr>
        	</table>
        </td>
    </tr>
	<tr>
    	<td style="padding-top:5px">&nbsp;</td>
    	<td><span style="font-size:smaller"><b>Charge Type</b></span></td>
    	<td style="text-align: center"><span style="font-size: smaller"><b>Payment</b></span></td>
    	<td style="text-align: center"><span style="font-size: smaller"><b>Interval</b></span></td>
    	<td style="text-align: center"><span style="font-size: smaller"><b>Balance</b></span></td>
	</tr>
    <tr>
    	<td>&nbsp;</td>
    	<td style="height: 25px">Regular Assessment&nbsp;&nbsp;</td>
        <td style="text-align: center"><?php
        	if ($ca_asmt_reg_low == $ca_asmt_reg_high) {
        		$txt = "Everyone pays $" . number_format($ca_asmt_reg_high, 2);
        	} else {
        		$txt = "$" . number_format($ca_asmt_reg_low, 2) . " - $"
        			. number_format($ca_asmt_reg_high, 2);
        	} ?>
            <span title="<?php echo $txt;?>">
				<input type="text" name="home_asmt_pmt" id="home_asmt_pmt" size="6" style="text-align: right" 
				value="<?php echo number_format($home_asmt_pmt,2);?>" 
				onchange="javascript: ChangedPmt(this)" />&nbsp;&nbsp;
			</span>
        </td>
        <td style="text-align: center">
        	<select name="home_asmt_int" id="home_asmt_int" onchange="ChangedInt(this)"> <?php
				OptionsFromArray2($aryIntReg, $home_asmt_int); ?>
            </select>&nbsp;&nbsp;
        </td>
        <td style="text-align: right">
			<input type="text" name="home_asmt_bal" id="home_asmt_bal" size="8" style="text-align: right" value="<?php echo number_format($home_asmt_bal,2);?>" onchange="javascript: ChangedBal(this)" />
        </td>
    </tr>
    <tr id="mstrRow">
    	<td>&nbsp;</td>
    	<td style="height: 25px"><?php echo $home_mstr_desc;?>&nbsp;&nbsp;</td>
        <td style="text-align: center">
        	<input type="text" name="home_mstr_pmt" id="home_mstr_pmt" size="6" style="text-align: right" value="<?php echo number_format($home_mstr_pmt,2);?>" onchange="javascript: ChangedPmt(this)" />&nbsp;&nbsp;
        </td>
        <td style="text-align: center">
        	<select name="home_mstr_int" id="home_mstr_int" onchange="ChangedInt(this)" > <?php
				if ($ca_master_balances == 'Y') OptionsFromArray2($aryIntReg, $home_mstr_int);
				else OptionsFromArray2($aryIntNA, $home_mstr_int) ?>
            </select>&nbsp;&nbsp;
        </td>
        <td style="text-align: right">
			<input type="text" name="home_mstr_bal" id="home_mstr_bal" size="8" style="text-align: right" 
				value="<?php echo number_format($home_mstr_bal,2);?>" onchange="javascript: ChangedBal(this)" />
        </td>
        <td>&nbsp;</td>
    </tr>
    <tr id="addlRow">
    	<td>&nbsp;</td>
    	<td style="height: 25px"><?php 
			echo $home_addl_desc;?>&nbsp&nbsp
			<input type="hidden" name="home_addl_desc" id="home_addl_desc" 
			value="<?php echo $home_addl_desc;?>" />
		</td>
        <td style="text-align: center">
			<input type="text" name="home_addl_pmt" id="home_addl_pmt" size="6" style="text-align:right" 
			value="<?php echo number_format($home_addl_pmt,2);?>" 
			onchange="javascript: ChangedPmt(this)" />&nbsp;&nbsp;
        </td>
        <td style="text-align: center">
        	<select name="home_addl_int" id="home_addl_int" onchange="ChangedInt(this)" > <?php
        		if ($ca_addl_assn == 'Y') OptionsFromArray2($aryIntStd, $home_addl_int); 
        		else OptionsFromArray2($aryIntNA, $home_addl_int);?>
            </select>&nbsp;&nbsp;
        </td>
        <td style="text-align: right">
			<input type="text" name="home_addl_bal" id="home_addl_bal" size="8" style="text-align: right" 
				value="<?php echo number_format($home_addl_bal,2);?>" onchange="javascript: ChangedBal(this)" />
        </td>
        <td>&nbsp;</td>    
	</tr>
	
    <tr id="spclRow">
    	<td>&nbsp;</td>
      	<td style="height: 25px">Special Assessment&nbsp;&nbsp;</td>
		<td style="text-align: center"><?php
			if ($ca_fin_special_low == $ca_fin_special_high) {
				$txt = "Everyone pays $" . number_format($ca_fin_special_high, 2);
			} else {
				$txt = "$" . number_format($ca_fin_special_low, 2) . " - $"
					. number_format($ca_fin_special_high, 2);
			} ?>
			<input type="text" name="home_spcl_pmt" id="home_spcl_pmt" size="6" 
				style="text-align: right" value="<?php echo number_format($home_spcl_pmt,2);?>"
				onchange="javascript: ChangedPmt(this)" />&nbsp;&nbsp;
        </td>
		<td style="text-align: center">
			<select name="home_spcl_int" id="home_spcl_int" onchange="ChangedInt(this)" > <?php
				if ($ca_fin_special_now == "Y") OptionsFromArray2($aryIntSA, $home_spcl_int);
				else OptionsFromArray2($aryIntNA, $home_spcl_int); ?>
			</select>&nbsp;&nbsp;
		</td>
		<td style="text-align: right">
			<input type="text" name="home_spcl_bal" id="home_spcl_bal" size="8" style="text-align:right" 
			value="<?php echo number_format($home_spcl_bal,2);?>" onchange="javascript: ChangedBal(this)" />
		</td>
    </tr>
	
    <tr id="parkRow">
    	<td>&nbsp;</td>
    	<td style="height: 25px"><?php echo $home_park_desc;?>&nbsp;&nbsp;</td>
        <td style="text-align: center">
			<input type="text" name="home_park_pmt" id="home_park_pmt" size="6" style="text-align:right" 
			value="<?php echo number_format($home_park_pmt,2);?>" 
			onchange="javascript: ChangedPmt(this)" />&nbsp;&nbsp;
        </td>
        <td style="text-align: center">
        	<select name="home_park_int" id="home_park_int" onchange="ChangedInt(this)" > <?php
				if ($ca_parking_fee == 'Y') OptionsFromArray2($aryIntStd, $home_park_int);
				else OptionsFromArray2($aryIntNA, $home_park_int); ?>
            </select>&nbsp;&nbsp;
        </td>
        <td style="text-align: right">
			<input type="text" name="home_park_bal" id="home_park_bal" size="8" style="text-align: right" value="<?php echo number_format($home_park_bal,2);?>" onchange="javascript: ChangedBal(this)" />
        </td>
    </tr>
    
    <tr id="otherRow">
    	<td>&nbsp;</td>
    	<td>
			<?php echo $home_other_desc;?>&nbsp;&nbsp;
        	<input type="hidden" name="home_other_desc" id="home_other_desc"  
        		value="<?php echo $home_other_desc;?>" />
		</td>
        <td style="text-align: center">
			<input type="text" name="home_other_pmt" id="home_other_pmt" size="6" style="text-align: right" value="<?php echo number_format($home_other_pmt,2);?>" onchange="javascript: ChangedPmt(this)" />&nbsp;&nbsp;
        </td>
        <td style="text-align: center">
        	<select name="home_other_int" id="home_other_int" onchange="ChangedInt(this)" > <?php
				OptionsFromArray2($aryIntNA, $home_other_int); ?>
            </select>&nbsp;&nbsp;
        </td>
        <td style="text-align: right">
			<input type="text" name="home_other_bal" id="home_other_bal" size="8" style="text-align: right" 
				value="<?php echo number_format($home_other_bal,2);?>" onchange="javascript: ChangedBal(this)" />
        </td>
    </tr>
	<tr>
		<td colspan="4" style="height:10px; font-size:80%">&nbsp;</td>
	</tr>
    <tr>
    	<td>&nbsp;</td>
    	<td >Unpaid Late Fees</td>
        <td colspan="3" style="text-align: right">
			<input type="text" name="home_late_fees" id="home_late_fees" size="8" style="text-align: right" value="<?php echo number_format($home_late_fees,2);?>" onchange="javascript: ChangedBal(this)" />
        </td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
    	<td>Unpaid Interest</td>
        <td colspan="3" style="text-align: right">
			<input type="text" name="home_interest" id="home_interest" size="8" style="text-align: right" value="<?php echo number_format($home_interest,2);?>" onchange="javascript: ChangedBal(this)" />
        </td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
    	<td>Unpaid Compliance Charges</td>
        <td colspan="3" style="text-align: right">
			<input type="text" name="home_fines" id="home_fines" size="8" style="text-align: right" value="<?php echo number_format($home_fines,2);?>" onchange="javascript: ChangedBal(this)" />
        </td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
    	<td>Unpaid Demand Letter Fees</td>
        <td colspan="3" style="text-align: right">
			<input type="text" name="home_demand_fees" id="home_demand_fees" size="8" style="text-align: right" value="<?php echo number_format($home_demand_fees,2);?>" onchange="javascript: ChangedBal(this)" />
        </td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
    	<td>Unpaid Attorney / Collection Fees&nbsp;&nbsp;</td>
        <td colspan="3" style="text-align: right">
			<input type="text" name="home_atty_fees" id="home_atty_fees" size="8" style="text-align: right" value="<?php echo number_format($home_atty_fees,2);?>" onchange="javascript: ChangedBal(this)" />
        </td>
    </tr>
    <tr style="vertical-align:middle">
    	<td>&nbsp;</td>
    	<td style="height: 30px"><b>Total Account Balance</b></td>
        <td colspan="3" style="text-align:right">
			<input type="text" name="total_bal" id="total_bal" size="8" 
				style="text-align: right; font-weight:bold; border-top:2px solid black" 
				value="<?php echo number_format($TotalBalance,2);?>" locked="locked" />
        </td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
    	<td>Amount Considered Delinquent</td>
        <td colspan="3" style="text-align: right">
			<input type="text" name="home_delin_bal" id="home_delin_bal" size="8" style="text-align: right" value="<?php echo number_format($home_delin_bal,2);?>" onchange="javascript: ChangedBal(this)" />
        </td>
    </tr> 
	<tr><td colspan="3">&nbsp;</td></tr>
</table>

<table id="litTable" style="margin-top:15px; border-style: none; border-spacing: 0px; padding: 0px">
	<tr>
    	<td colspan="2" style="height: 30px"><span style="font-size: larger">
			<b>Violations, Land Use, &amp; Litigation</b></span>
		</td>
        <td style="width: 10px">&nbsp;</td>
    	<td style="text-align: center"><?php
    		if ($ca_inspections_enable == 'N') {
    			echo '&nbsp'; 
			} elseif ($inspections > 0) { ?>
				 <a href="adiInspectionList.php">View prior inspections.</a>
<?php		} else {
				echo "There are no inspections for this home.";	
			} ?>
		</td>        
    </tr>
	<tr>
    	<td style="width: 10px">&nbsp;</td>
    	<td style="height: 50px">
			<?php echo $aryQuestions["home_ccr_vio"];?><br>&nbsp;&nbsp;If so, explain:&nbsp;
        	<input type="text" name="home_ccr_text" id="home_ccr_text" size="68" value="<?php echo $home_ccr_text;?>" onchange="javascript: ChangedText(this)" />
        </td>
        <td>&nbsp;</td>
        <td style="vertical-align:top"><?php OptYN('home_ccr_vio', $home_ccr_vio);?></td>
    </tr>
	<tr>
    	<td>&nbsp;</td>
    	<td style="height: 50px">
			<?php echo $aryQuestions["home_code_vio"];?><br>&nbsp;&nbsp;If so, explain:&nbsp;
        	<input type="text" name="home_code_text" id="home_code_text" size="68" value="<?php echo $home_code_text;?>" onchange="javascript: ChangedText(this)" />
		</td>
        <td>&nbsp;</td>
        <td style="vertical-align:top"><?php OptYN('home_code_vio', $home_code_vio);?></td>
    </tr>
	<tr>
    	<td>&nbsp;</td>
    	<td style="height: 50px">
			<?php echo $aryQuestions["home_land_use"];?><br>&nbsp;&nbsp;If so, explain:&nbsp;
        	<input type="text" name="home_land_use_text" id="home_land_use_text" size="68" value="<?php echo $home_land_use_text;?>" onchange="javascript: ChangedText(this)" />
        </td>
        <td>&nbsp;</td>
        <td style="vertical-align:top"><?php OptYN("home_land_use", $home_land_use);?></td>
    </tr>
    
	<tr>
    	<td>&nbsp;</td>
    	<td style="height: 50px">
			<?php echo $aryQuestions["home_suits_filed"];?><br>&nbsp;&nbsp;If so, explain:&nbsp;
        	<input type="text" name="home_suits_text" id="home_suits_text" size="68" 
            	value="<?php echo $home_suits_text;?>" onchange="javascript: ChangedText(this)" />
        </td>
        <td>&nbsp;</td>
        <td style="vertical-align:top"><?php OptYN("home_suits_filed", $home_suits_filed);?></td>
    </tr>
</table>

<table style="margin-top:15px; border-style: none; border-spacing: 0px; padding: 0px">
	<tr>
    	<td colspan="2" style="height: 30px"><span style="font-size: larger">
			<b>EV Charging Station</b></span>
		</td>
	</tr>
	<tr>
        <td style="width: 10px">&nbsp;</td>
    	<td>Select the option that best applies:
	</tr>
	<tr>
        <td style="width: 10px">&nbsp;</td>
		<td>
			<select name="home_ev_charging" id="home_ev_charging" onchange="Changed()"><?php
				OptionsFromIndexedArray($aryEV, $home_ev_charging);?>
			</select>
		</td>
	</tr>
</table>
<br>
<table style="width: 99%; border-style: none">
	<tr>
    	<td style="width:50%; text-align:center; padding-bottom:25px">
			<input type="button" name="cmdSave" id="cmdSave" value="Save" onclick="SubmitIt('save')" />
        </td>
    	<td style="width:50%; text-align:center; padding-bottom:25px">
			<input type="button" name="cmdCancel" id="cmdCancel" value="Back" onclick="AskCancel()" />
        </td>
    </tr>
</table>

<script type="text/javascript">

	<!-- Turn off unneeded optional elements 
	var mstrPay = "<?php echo $ca_master_balances;?>";
	var addlPay = "<?php echo $ca_addl_assn_fees;?>";
	var spclPay = "<?php echo $ca_fin_special_now;?>";
	var parkPay = "<?php echo $ca_parking_fee;?>";
	var mstrBal = "<?php echo number_format($home_mstr_bal, 2);?>";
	var addlBal = "<?php echo number_format($home_addl_bal, 2);?>";
	var spclBal = "<?php echo number_format($home_spcl_bal, 2);?>";
	var parkBal = "<?php echo number_format($home_park_bal, 2);?>";
	var cam = "<?php echo $home_cam;?>";
	
	<?php 
	$ca8 = array("asmt", "mstr", "addl", "spcl", "park", "other");
	foreach($ca8 as $fld) {
		$amt = "ca_closing_" . $fld . "_pmt";
		$int = "ca_closing_" . $fld . "_int";
		$desc = "ca_closing_" . $fld . "_desc";
		
		if (${$amt} > 0) echo "document.getElementById('home_" . $fld . "_pmt').disabled=true;\n";
		else echo "document.getElementById('home_" . $fld . "_pmt').disabled=false;\n";
		
		if (${$int} != "U" && ${$int} != "N" && ${$int} != "V")
			echo "document.getElementById('home_" . $fld . "_int').readOnly=true;\n";
		else echo "document.getElementById('home_" . $fld . "_int').readOnly=false;\n";
		
		if ($fld != 'asmt' && ${$desc} == "(n/a)") 
			echo "document.getElementById('" . $fld . "Row').style.display='none';\n";

	} ?>
	
	var caSA = "<?php echo $ca_fin_special_now;?>";
	if (caSA == "Y") document.getElementById('spclRow').style.display="";
	
	var ut = "<?php echo $ut;?>";
	var id = <?php echo $home_id;?>;
	
	if (ut == "Customer Service") {
		DisableAllControls(document.adiHomeInfo);
	} else {
		HighlightBlankControls(document.adiHomeInfo, "lightblue");
		CheckMissingInfo();
	}
	
	if (!(ut == "System Admin") && !(ut == "Client Admin")) {
		document.getElementById('delRow').style.display = "none";
	}
	if (!(id > 0)) {
		document.getElementById('delRow').style.display = "none";
	}
	
	var saved = "<?php echo $saved;?>";
	if (saved == 'Y') {
		document.getElementById("cmdCancel").value = "Back";
		document.getElementById("cmdSave").readOnly = "readOnly";
	} else {
		document.getElementById("cmdCancel").value = "Cancel";
	}
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>

