<?php
include_once("adiInclude.php");
SessionSet(false, "adiCA4");
SessionTest("CA4");

/*
	2025-04-13
		Added 2 new fields, ca_deferred_maint and ca_deferred_maint_text.
*/

/*
	Navigation is different for this group of pages.  Previous and Next refer to pages in the CAx group.  
	No PagePut is done.	Instead, PageGet is used to return the calling page.
	If CASetup is true, different navigation is shown.
*/	
if (array_search("adiAssnInfo.php", $_SESSION['sn_pages']) !== false) $CASetup = true;
else $CASetup = false;

if (PageGet() == "adiCA4.php") PagePop();
$Approving = in_array("adiApproveOrder.php", $_SESSION['sn_pages']);

$ut 		= $_SESSION['sn_user_type'];
$assn		= $_SESSION['sn_assn'];
$canEdit	= $_SESSION['sn_can_edit'];
$uid		= $_SESSION['sn_user_id'];

if (isset($_SESSION['sn_assn_new'])) $newCA	= $_SESSION['sn_assn_new'];
else $newCA  = 'N';

$err = '';
$lnk = '';
$val = '';
$msg = '';
$assnname	= '';
$assncode	= '';
$cam		= 0;
$camname	= '';

$conn = ConnectDB();

$monthAry = array("Jan"=>1, "Feb"=>2, "Mar"=>3, "Apr"=>4, "May"=>5, "Jun"=>6, "Jul"=>7, "Aug"=>8, "Sep"=>9, "Oct"=>10, "Nov"=>11, "Dec"=>12);

$action = NullPost('action', "reload");
$saved  = NullPost('saved', 'Y');

if (isset($_SESSION['ca4_fields']) && $action != 'reload' && isset($_POST['ca_id'])) {	
	// Load fields from form.
	$ca_id 						= $_POST['ca_id'];
	$ca_cam						= $_POST['ca_cam'];
	$ca_last_update 			= $_POST['ca_last_update'];
	$ca_land_ownership			= NullPost('ca_land_ownership');
	$ca_land_special_tax_district	= NullPost('ca_land_special_tax_district');
	$ca_land_use_conforming 	= NullPost('ca_land_use_conforming');
	$ca_land_use_no_rebuild 	= NullPost('ca_land_use_no_rebuild');
	$ca_land_use_inclusionary 	= NullPost('ca_land_use_inclusionary');
	$ca_land_use_restricted 	= NullPost('ca_land_use_restricted');
	$ca_land_use_restrictions 	= $_POST['ca_land_use_restrictions'];
	$ca_const_type 				= NullPost('ca_const_type');
	$ca_const_previous_use		= NullPost('ca_const_previous_use');
	$ca_const_year_built	 	= NullPost('ca_const_year_built');
	$ca_const_year_converted 	= NullPost('ca_const_year_converted');
	$ca_const_substantial_rehab = NullPost('ca_const_substantial_rehab');
	$ca_const_engineers_report 	= NullPost('ca_const_engineers_report');
	$ca_const_repairs_complete 	= NullPost('ca_const_repairs_complete');
	$ca_const_bldgs_qty 		= NullPost('ca_const_bldgs_qty', 0);
	$ca_const_bldgs_sq_ft_not_HOA	= NullPost('ca_const_bldgs_sq_ft_not_HOA', 0);
	$ca_const_multi_unit_deed	= NullPost('ca_const_multi_unit_deed');
	$ca_const_bldgs_2to4 		= NullPost('ca_const_bldgs_2to4');
	$ca_const_400_or_less		= NullPost('ca_const_400_or_less');
	$ca_const_bldgs_height 		= NullPost('ca_const_bldgs_height');
	$ca_const_bldgs_max_stories = NullPost('ca_const_bldgs_max_stories');
	$ca_const_bldgs_attached 	= NullPost('ca_const_bldgs_attached');
	$ca_const_started 			= NullPost('ca_const_started');
	$ca_const_finished 			= NullPost('ca_const_finished');	
	$ca_const_finished_future	= NullPost('ca_const_finished_future');
	$ca_legal_lien_construction = NullPost('ca_legal_lien_construction');
	$ca_const_developer_name	= NullPost('ca_const_developer_name');
	$ca_const_developer_phone	= NullPost('ca_const_developer_phone');
	$ca_const_developer_email	= NullPost('ca_const_developer_email');
	$ca_const_phasing_legal		= NullPost('ca_const_phasing_legal');
	$ca_const_phasing_type 		= NullPost('ca_const_phasing_type');
	$ca_const_phasing_num 		= NullPost('ca_const_phasing_num');
	$ca_const_phasing_cmpltd 	= NullPost('ca_const_phasing_cmpltd');
	$ca_const_phasing_text 		= $_POST['ca_const_phasing_text'];
	$ca_control_turned_over 	= NullPost('ca_control_turned_over');
	$ca_control_turnover_month 	= NullPost('ca_control_turnover_month');
	$ca_control_turnover_year 	= NullPost('ca_control_turnover_year');
	$ca_control_master 			= NullPost('ca_control_master');
	$ca_control_ownership_retained = NullPost('ca_control_ownership_retained');
	$ca_control_ownership_retained_text = NullPost('ca_control_ownership_retained_text');
// new fields
	$ca_deferred_maint			= NullPost('ca_deferred_maint');
	$ca_deferred_maint_text		= NullPost('ca_deferred_maint_text');

	$orig_values = $_SESSION['ca4_fields'];
	
} else {
	$sql = "SELECT * FROM ca4 WHERE ca_id = " . $assn;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Error retrieving association data.<br>Cannot continue.<br>";
		trigger_error("Error retrieving association data: " . mysqli_error($conn));
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		$orig_values = $row;
		$_SESSION['ca4_fields']	= $orig_values;	
		extract($row);
		mysqli_free_result($qry);
		$saved = 'Y';
		// set phasing type. Note field could be NULL.
		if (strlen($ca_const_phasing_type) == 0) $ca_const_phasing_type = '';
	}
}

if ($err == '') {
	$sql = "SELECT ca_name, ca_active, ca_clients_id, ca_type, ca_relationship, ca_state, "
		 . "ca_units_planned, ca_units_conveyed, cam_id, cam_name, cam_alias, cam_auto_deliver_days "
		 . "FROM ca1 "
		 . "INNER JOIN ca3 ON ca1.ca_id = ca3.ca_id "
		 . "LEFT JOIN cam ON ca1.ca_cam = cam_id "
		 . "WHERE ca1.ca_id = " . $assn;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) $err = "Error retrieving association data:<br>" . mysqli_error($conn) . '<br>'
					. $sql;
	else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
		$assncode		= $ca_clients_id;
		$cam			= $cam_id;
		
		if (strlen($ca_units_planned) == 0 || $ca_units_planned == 0) {
			$ca_units_planned = 0;  // to prevent JS errors
			$action = "nounits";
		}
		if (strlen($ca_type) == 0 || $ca_type == "U") {
			$ca_type = "P";  // not saved - included to prevent JS errors
			$action = "notype";
		}
	}
}

if ($err == '') {
	if (!$ca_control_turnover_month > '') $ca_control_turnover_month == "???";
	if (!$ca_control_turnover_year > '') $ca_control_turnover_year == "????";
}

if (($action == 'save' || $action == 'reviewed') && $err == '') {
// validate data
	if ($ca_land_ownership > '') {
		if ($ca_land_use_conforming > ''		&& $ca_land_use_no_rebuild > '' &&
			$ca_land_special_tax_district > ''	&& $ca_land_use_inclusionary > '' &&
			$ca_land_use_restricted > ''		&& $ca_land_use_restrictions > '') {
			// OK
		} else { 
			$val .= "- One or more of the Land Use fields has been left blank.\\n";
		}
	} else {
		$val .= "- No Land Ownership type was selected.\\n";
	}
	if (!is_numeric($ca_const_bldgs_qty)) 	
		$val .= "- Please enter the number of association-owned buildings.\\n";
	if (!is_numeric($ca_const_bldgs_sq_ft_not_HOA)) 	
		$val .= "- Please enter the number of commercial square feet in the buildings(s) that is not part of the HOA.\\n";
	if (!$ca_const_bldgs_2to4 > '')			
		$val .= "- Please make a selection for only a 2-4 unit building.\\n";
	if (!$ca_const_multi_unit_deed > '')	
		$val .= "- Please make a selection for multi-unit deeds.\\n";
	if (!$ca_const_400_or_less > '')		
		$val .= "- Please make a selection for units less than 400 square feet .\\n";
	if (!$ca_const_bldgs_height > '')		
		$val .= "- Please select the building height(s).\\n";
	if (!$ca_const_bldgs_max_stories > '')	
		$val .= "- Please enter the number of stories in the tallest building.\\n";
	if (!$ca_const_bldgs_attached > '')		
		$val .= "- Please make a selection for attached/detached units.\\n";
	if ($ca_type == "C") {
		if (!$ca_const_type > '')				
			$val .= "- Please make a selection for new construction or conversion.\\n";
		if (!$ca_const_previous_use > '')
			$val .= "- The previous use of the structure is required.\\n";
		if (!$ca_const_year_built > '')
			$val .= "- The year the structure was originally built is required.\\n";
		if (!$ca_const_year_converted > '')		
			$val .= "- The conversion year is required.\\n";
		if (!$ca_const_substantial_rehab > '')	
			$val .= "- Please make a selection for substantial rehab.\\n";
		if (!$ca_const_engineers_report > '')	
			$val .= "- Please make a selection for rehab engineer's report.\\n";
		if (!$ca_const_repairs_complete > '')	
			$val .= "- Please make a selection for rehab repairs.\\n";
	}
	if (!$ca_const_started > '' || !$ca_const_finished > '' 
			|| !$ca_const_finished_future > '') {
		$val .= "- The construction dates are required.\\n";
	}
	
	if ($ca_type == "C" && $ca_const_year_built > '' 
	&& $ca_const_year_converted > '' &&  $ca_const_finished > '') {
		if (is_numeric($ca_const_year_built) && is_numeric($ca_const_year_converted)) {
			if ($ca_const_year_built >= $ca_const_year_converted) {
				$val .= "- The year built must be before the year converted.\\n";
			}
		}
		if (is_numeric($ca_const_finished) && is_numeric($ca_const_year_converted)) {
			if ($ca_const_finished < $ca_const_year_converted) {
				$val .= "- The year project completed cannot be before the year converted.\\n";
			}
		}
	}
	
	if (!$ca_deferred_maint > '') {
		$val .= "- You must make a selection for deferred maintenace.\\n";
	} elseif ($ca_deferred_maint == "Y" && $ca_deferred_maint_text == '') {
		$val .= "- Please describe the deferred maintenance.\\n";
	}
	
	if (!$ca_legal_lien_construction > '') {
		$val .= "- You must make a selection for construction liens and taxes.\\n";
	}
	
	if (strlen($ca_const_phasing_legal) == 0) {
		$val .= "- You must select if the project was ever subject to phasing.\\n";
	} else {
		if ($ca_const_phasing_legal == 'Y') {
			if (strlen($ca_const_phasing_num) == 0) {
				$val .= "- Please enter the number of phases originally planned.\\n";
			}
			if (strlen($ca_const_phasing_type) == 0) {
				$val .= "- Please select if the project is still subject to phasing.\\n"; 
			} elseif ($ca_const_phasing_type == "Y") {
				if (strlen($ca_const_phasing_cmpltd) == 0) {
					$val .= "- Enter the number of phases that have been completed.\\n";
				}
			}
		}
	}

	if (strlen($ca_const_developer_name) == 0 || strlen($ca_const_developer_phone) == 0
	 || strlen($ca_const_developer_email) == 0) {
		$val .= "- Please complete the Developer contact information. If unknown, click that link.\\n";	
	} else {
		$email = $ca_const_developer_email;
		if (strlen($email) > 0 && $email != "(unknown)") {
			if (!validEmail($email)) {
				$val .= "- The Developer's email is invalid. Reason:\\n   "
					. $_SESSION['sn_error'];
				$ca_const_developer_email = '';
				$_SESSION['sn_error'] = '';
			}
		}
	}
	
	if ($ca_control_turned_over > '' && $ca_control_turnover_month > '' 
			&& $ca_control_master > '' && $ca_control_ownership_retained > ''
			&& $ca_control_ownership_retained_text > '') {
		if ($ca_control_turnover_year > '' && $ca_control_turnover_year != "????") {
			if ($ca_control_turned_over == 'N') {
				// check anticipated turnover date for being before now
				$yr = date('Y', time());
				if ($ca_control_turnover_year < $yr) {
					$val .= "- The anticipated turnover date is in the past.\\n";
				} elseif ($ca_control_turnover_year == $yr && $ca_control_turnover_month <> "???") {
					if ($monthAry[$ca_control_turnover_month] < date("m", time())) {
						$val .= "- The anticipated turnover date is in the past.\\n";
					}
				}
			}
		} elseif ($ca_control_turned_over <> 'U') {
			$val .= "- Please provide the turnover year.\\n" ;
		}
		if ($ca_control_ownership_retained == "Y" && $ca_control_ownership_retained_text == "(n/a)") {
			$val .= "- Please explain what developer ownership is retained.\\n";
		}
	} else {
		$val .= "- One or more of the Developer Control fields has been left blank.\\n";
	}
	
	if ($val > '') { 
		$val = "All fields are required.  You must correct the following before the changes can be saved:\\n\\n" . $val
		     . "\\nPlease review these sections and try again.";
		$action = '';
	}
}

if (($action == 'save' || $action == 'reviewed') && $err == '') {
	// post record.
	$tmpDate = date('Y-m-d H:i:s', time());
	if ($ca_const_type == 'C') $ca_const_started = $ca_const_year_converted;
		
	$sql = 'UPDATE `ca4` SET '
	  . "ca_last_update = '" 			. $tmpDate . "', "
	  . 'ca_land_ownership = "'			. $ca_land_ownership . '", '
	  . 'ca_land_special_tax_district = "'	. $ca_land_special_tax_district . '", '
	  . 'ca_land_use_conforming = "' 	. $ca_land_use_conforming . '", '
	  . 'ca_land_use_no_rebuild = "' 	. $ca_land_use_no_rebuild . '", '
	  . 'ca_land_use_inclusionary = "'	. $ca_land_use_inclusionary . '", '
	  . 'ca_land_use_restricted = "' 	. $ca_land_use_restricted . '", '
	  . 'ca_land_use_restrictions = "' 	. SavePrep($ca_land_use_restrictions, false) . '", '
	  . 'ca_const_type = "' 			. $ca_const_type . '", '
	  .	'ca_const_previous_use = "'		. SavePrep($ca_const_previous_use) . '", '
	  . 'ca_const_year_built = "' 		. SavePrep($ca_const_year_built) . '", '
	  . 'ca_const_year_converted = "' 	. SavePrep($ca_const_year_converted) . '", '
	  . 'ca_const_substantial_rehab = "' . $ca_const_substantial_rehab . '", '
	  . 'ca_const_engineers_report = "' . $ca_const_engineers_report . '", '
	  . 'ca_const_repairs_complete = "' . $ca_const_repairs_complete . '", '
	  . 'ca_const_bldgs_qty = "' 		. SavePrep($ca_const_bldgs_qty) . '", '
	  . 'ca_const_bldgs_sq_ft_not_HOA = "' 	. SavePrep($ca_const_bldgs_sq_ft_not_HOA) . '", '
	  . 'ca_const_multi_unit_deed = "'	. $ca_const_multi_unit_deed . '", '
	  . 'ca_const_bldgs_2to4 = "' 		. $ca_const_bldgs_2to4 . '", '
	  . 'ca_const_400_or_less = "'		. $ca_const_400_or_less . '", '
	  . 'ca_const_bldgs_height = "' 	. $ca_const_bldgs_height . '", '
	  . 'ca_const_bldgs_max_stories = "' . SavePrep($ca_const_bldgs_max_stories) . '", '
	  . 'ca_const_bldgs_attached = "' 	. $ca_const_bldgs_attached . '", '
	  . 'ca_const_started = "' 			. SavePrep($ca_const_started) . '", '
	  . 'ca_const_finished = "' 		. SavePrep($ca_const_finished) . '", '
	  . 'ca_const_finished_future = "'	. SavePrep($ca_const_finished_future) . '", '
	  . 'ca_deferred_maint = "'			. SavePrep($ca_deferred_maint) . '", '
	  . 'ca_deferred_maint_text = "' 	. SavePrep($ca_deferred_maint_text, false) . '", '
	  . 'ca_legal_lien_construction = "'. $ca_legal_lien_construction . '", '
	  . 'ca_const_developer_name = "'	. SavePrep($ca_const_developer_name) . '", '
	  . 'ca_const_developer_phone = "'	. SavePrep($ca_const_developer_phone) . '", '
	  . 'ca_const_developer_email = "'	. SavePrep($ca_const_developer_email) . '", '
	  . 'ca_const_phasing_legal = "' 	. $ca_const_phasing_legal . '", '
	  . 'ca_const_phasing_type = "' 	. $ca_const_phasing_type . '", '
	  . 'ca_const_phasing_num = "' 		. SavePrep($ca_const_phasing_num) . '", '
	  . 'ca_const_phasing_cmpltd = "' 	. SavePrep($ca_const_phasing_cmpltd) . '", '
	  . 'ca_const_phasing_text = "' 	. SavePrep($ca_const_phasing_text, false) . '", '
	  . 'ca_control_turned_over = "' 	. $ca_control_turned_over . '", '
	  . 'ca_control_turnover_month = "' . $ca_control_turnover_month . '", '
	  . 'ca_control_turnover_year = "' 	. $ca_control_turnover_year . '", '
	  . 'ca_control_master = "' 		. $ca_control_master . '", '
	  . 'ca_control_ownership_retained = "' . $ca_control_ownership_retained . '", '
	  . 'ca_control_ownership_retained_text = "' . SavePrep($ca_control_ownership_retained_text, false) . '"';
	$sql .= " WHERE ca_id = " . $ca_id;

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to update association data. Please contact Tech Support.";
		trigger_error("CA4 record update failed:\n  Err: " . mysqli_error($conn) . "\n  SQL: "
			. $sql . "\n");
		$action = "error";
	} else {	
		$saved = 'Y';
		$ca_last_update = $tmpDate;
				
		// B = set all n/a to blank.
		// U = set all n/a to ukn.
		// A = set all to n/a.
		$sql = '';
		$msgphase = '';
		if ($ca_const_phasing_legal == 'N') {
			$sql = "UPDATE homes SET home_phase = '(n/a)' "
				.	"WHERE home_ca = " . $ca_id;
			$msgphase = " homes had phase set to '(n/a)'.";
		} elseif ($ca_const_phasing_type == "Y") {
			$sql = "UPDATE homes SET home_phase = '' "
				.	"WHERE home_ca = " . $ca_id
				.	" AND (home_phase = '(n/a)' OR home_phase = '(ukn)')";
			$msgphase = " homes had phase set to blank.";
		} else {
			$sql = "UPDATE homes SET home_phase = '(ukn)' "
				.	"WHERE home_ca = " . $ca_id
				.	" AND (home_phase = '' OR home_phase = '(n/a)')";
			$msgphase = " homes had phase set to '(ukn)'.";
		}
		if ($sql > '') {
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Failed to update home_phase for homes: " . mysqli_error($conn)
					. " SQL: " . $sql);
				$msg .= "Failed to update phase number for homes.\\n";
			} else {
				$recs = mysqli_affected_rows($conn);
				if ($recs > 0) {
					$msg .= $recs . $msgphase . "\\n";
				}
			}
		}
		
		// re-read and re-extract the data.
		$sql = "SELECT * FROM ca4 WHERE ca_id = " . $assn;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Error reading updated data.<br>Cannot continue.<br>";
			trigger_error("Error retrieving association data: " . mysqli_error($conn));
		} else {
			$row = mysqli_fetch_assoc($qry);
			$row = ReadPrep($row);
			$orig_values = $row;
			$_SESSION['ca4_fields']	= $orig_values;	
			extract($row);
			mysqli_free_result($qry);
			$saved = 'Y';
		}
	}
}

// Check phasing of homes & set $action.
if ($err == "") {
	if ($action == "reload")				$action = "";
	elseif ($action == 'reviewed') 			$action = 'next';
	elseif ($action == 'save')				$action = 'saved';	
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

// Check for record that has not been reviewed.
if (!GoodDate($ca_last_update)) {
	$newCA = 'Y';
	$_SESSION['sn_assn_new'] = 'Y';
}

// Apply navigation.

if ($action == "notype") {
	$lnk = "adiCA1.php";
	$action = "goto";
	$msg .= "You must enter the type of this association before you can enter the settings on this page.\\n"
		. "Click OK to go to CA Settings 1 to do so.\\n";
}
if ($action == "nounits") {
	$lnk = "adiCA3.php";
	$action = "goto";
	$msg .= "You must enter the number of homes/units planned for this association before you can enter the settings on this page.\\n"
		. "Click OK to go to CA Settings 3 to do so.\\n";
}

if ($action == "cainfo") {
	$lnk = "adiAssnInfo.php";
	$action = "goto";
}

if ($action == "cancel") {
	$lnk = PageGet();
	$action = "goto";
}

if ($action == "previous") {
	$lnk = "adiCA3.php";
	$action = "goto";
}

if ($action == "next") {
	$lnk = "adiCA5.php";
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

if ($action == "approving") {
	$lnk = "adiApproveOrder.php";
	$action = "goto";
}

$camname = HTMLPrep($cam_alias);
$assnname = HTMLPrep($ca_name);

mysqli_close($conn);

if ($action == "goto") unset($_SESSION['ca4_fields']);
session_write_close();

// TESTING
// $ca_type = "L";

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
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW" />
<meta http-equiv="Cache-control" content="no-cache">

<title>Association Settings 4</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var edtr = "<?php echo $canEdit;?>";
var msg = "<?php echo $msg;?>";

if (msg > '') {
	alert(msg);
}

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function Changed(who)
{
/* For debugging
	if (who == undefined) msg = "Changed (no caller)";
	else msg = "Changed by " + who;
	alert(msg);
*/	
	document.getElementById('cmdSave').disabled = false;
	document.getElementById('cmdCancel').disabled = false;
	document.getElementById("cmdPrev").disabled = true;
	document.getElementById('cmdNext').disabled = true;
	document.getElementById('saved').value = 'N';
	HighlightBlankControls(document.adiCA4);
	
	// for new phasing field. ID origphasing is the table column
	var pha = RadioGet(document.adiCA4['ca_const_phasing_legal']);
	if (pha > '') document.getElementById('origphasing').style.backgroundColor = "white";
	else document.getElementById('origphasing').style.backgroundColor = "yellow";
	
	// for new deferred maintenace field.
	var def = RadioGet(document.adiCA4['ca_deferred_maint']);
	var dtx = document.getElementById('ca_deferred_maint_text').value;
	if (def == "N") {
		document.getElementById('ca_deferred_maint_text').style.backgroundColor = "white";
	} else if (dtx > '') {
		document.getElementById('ca_deferred_maint_text').style.backgroundColor = "white";
	}
}

function Changed2to4()
{
	// this setting is not visible unless buildings > 0.
	// it is inactive if buildings > 1
	var val = RadioGet(document.adiCA4['ca_const_bldgs_2to4']);
	if (val == "Y") {
		DisableAll(document.adiCA4['ca_const_bldgs_attached'], "A");
	} else {
		EnableAll(document.adiCA4['ca_const_bldgs_attached'], "N", "");
	}
	Changed('2to4');
}

function ChangedBldgs(init)
{
	if (init == undefined) init = false;
	
	// show all rows so that values can be fetched.
	document.getElementById('bldgsRow2').style.display = "";
	document.getElementById('bldgsRow3').style.display = "";
	document.getElementById('bldgsRow4a').style.display = "";
	document.getElementById('bldgsRow4b').style.display = "";
	document.getElementById('bldgsRow5').style.display = "";
	document.getElementById('bldgsRow6').style.display = "";
	document.getElementById('bldgsRow7').style.display = "";
	document.getElementById('bldgsRow8').style.display = "";
	document.getElementById('bldgsRow9').style.display = "";
	
	var atch = RadioGet(document.adiCA4["ca_const_bldgs_attached"]);
	var catype = "<?php echo $ca_type;?>";
	var condo = (catype == "C" || catype == "O");
	var bldgstxt = document.getElementById('ca_const_bldgs_qty').value;
	if (!(bldgstxt > '') || isNaN(parseInt(bldgstxt))) var bldgs = 0;
	else var bldgs = parseInt(bldgstxt);
	
	if (catype == "L") {
		// no need to disable controls because rows won't be visible due to 
		// there being zero buildings.
		if (bldgs > 0) {
			document.getElementById('ca_const_bldgs_qty').value = 0;
			bldgs = 0;
			dfltTxt += " - LPA's don't have unit-containing buildings. Set to zero.\n";				
			ctlChanged = true;
		}
	}
	
	if (condo && bldgs == 0) {
		if (init) {
			dfltTxt += " - Condos & co-ops must have at least one building. Set to 1.\n";
			ctlChanged = true;
		} else {
			alert("At least one building is required for a condo or a co-op. Set to 1.\n");
		}
		document.getElementById('ca_const_bldgs_qty').value = 1;
		bldgs = 1;
	}

	if (bldgs == 0) {
		if (!(document.getElementById("ca_const_bldgs_height").value == '(n/a)')) {
			OptionSet(document.adiCA4["bldgheight"], "(n/a)");
			ChecksValueSave(document.adiCA4["bldgheight"], document.adiCA4['ca_const_bldgs_height']);
			dfltTxt += " - Set building heights to 'n/a'.\n";				
			ctlChanged = true;
		}
		
		if (!(document.getElementById("ca_const_bldgs_max_stories").value == '(n/a)')) {
			document.getElementById("ca_const_bldgs_max_stories").value = '(n/a)';
			dfltTxt += " - Set max stories to 'n/a'.\n";				
			ctlChanged = true;
		}
		
		if (!(RadioGet(document.adiCA4["ca_const_type"]) == "A")) {		// "N", "C", "A"
			RadioSet(document.adiCA4["ca_const_type"], "A");
			dfltTxt += " - Set construction type to 'n/a'.\n";				
			ctlChanged = true;
		}

		if (!(RadioGet(document.adiCA4["ca_const_bldgs_2to4"]) == 'A')) {
			RadioSet(document.adiCA4["ca_const_bldgs_attached"],"A");
			dfltTxt += " - Set single 2-4 unit building to 'n/a'.\n";				
			ctlChanged = true;
		}
		
		// Unless a LMA, zero buildings means "Detached".
		if (catype == 'L') {
			// skip this test - already done above.
		} else {
			if (!(RadioGet(document.adiCA4["ca_const_bldgs_attached"]) == 'D')) {
				// A=Attached D=Detached N=n/a
				atch = 'D';
				RadioSet(document.adiCA4["ca_const_bldgs_attached"],"D");
				dfltTxt += " - Set attached/detached units to 'Detached'.\n";				
				ctlChanged = true;
			}
		}
		
		if (!(RadioGet(document.adiCA4["ca_const_400_or_less"]) == 'A')) {
			RadioSet(document.adiCA4["ca_const_400_or_less"],"A");
			dfltTxt += " - Set 400 sq.ft. or less units to 'n/a'.\n";				
			ctlChanged = true;
		}
		
		if (!(RadioGet(document.adiCA4["ca_const_multi_unit_deed"]) == 'A')) {
			RadioSet(document.adiCA4["ca_const_multi_unit_deed"],"A");
			dfltTxt += " - Set multi-unit deeds to 'n/a'.\n";				
			ctlChanged = true;
		}
		// hide all related rows.
		document.getElementById('bldgsRow2').style.display = "none";
		document.getElementById('bldgsRow3').style.display = "none";
		document.getElementById('bldgsRow4a').style.display = "none";
		document.getElementById('bldgsRow4b').style.display = "none";
		document.getElementById('bldgsRow5').style.display = "none";
		document.getElementById('bldgsRow6').style.display = "none";
		document.getElementById('bldgsRow7').style.display = "none";
		document.getElementById('bldgsRow8').style.display = "none";
		document.getElementById('bldgsRow9').style.display = "none";
		
		// Conversion/New Construction
		RadioSet(document.adiCA4["ca_const_type"], "A");
		ChangedConstType(init);
		return;

	} else {
		// at least one building.
		
		if (IsChecked(document.adiCA4["bldgheight"],"(n/a)")) {
			UncheckOne(document.adiCA4["bldgheight"],"(n/a)");
			ChecksValueSave(document.adiCA4["bldgheight"], 
				document.adiCA4['ca_const_bldgs_height']);
			ctlChanged = true;
			dfltTxt += " - Cleared n/a from building heights.\n";			
			initTxt += " - Please check at least one building height.\n";	
		}
		
		if (document.getElementById('ca_const_bldgs_max_stories').value == "(n/a)") {
			document.getElementById('ca_const_bldgs_max_stories').value = "";
			ctlChanged = true;
			dfltTxt += " - Cleared n/a from max stories.\n";			
		}
		if (!(document.getElementById('ca_const_bldgs_max_stories').value > "")) {
			initTxt += " - Please enter the number of floors in the tallest building.\n";
		}

		if (RadioGet(document.adiCA4["ca_const_type"]) == "A") {
			RadioSet(document.adiCA4["ca_const_type"], "");
			ctlChanged = true;
		}
		if (RadioGet(document.adiCA4["ca_const_type"]) == "") {
			initTxt += " - Please make a selection for construction type.\n";
		}
		ChangedConstType(init);
		
		var twotofour = <?php if ($ca_units_planned > 1 && $ca_units_planned < 5) echo 'true'; else echo 'false';?>;
		if (twotofour) {
			EnableAll(document.adiCA4["ca_const_bldgs_2to4"], "A");
			if (RadioGet(document.adiCA4["ca_const_bldgs_2to4"]) == "A") {
				RadioSet(document.adiCA4["ca_const_bldgs_2to4"], "Y");
				dfltTxt += " - 2-4 units in association. Assumed all in same building.\n"
				ctlChanged = true;
			}
			if (RadioGet(document.adiCA4["ca_const_bldgs_2to4"]) == "") {
				initTxt += " - Please make a selection for association being a single 2-4 unit building.\n"
			}
		} else {
			if (!(RadioGet(document.adiCA4["ca_const_bldgs_2to4"]) == "A")) {
				RadioSet(document.adiCA4["ca_const_bldgs_2to4"], "A");
				dfltTxt += " - Set single 2-4 unit building to n/a.\n"
				ctlChanged = true;
			}
			document.getElementById('bldgsRow6').style.display = "none";
		}
		
		if (RadioGet(document.adiCA4["ca_const_bldgs_attached"]) == "N") {
			RadioSet(document.adiCA4["ca_const_bldgs_attached"], "");
			ctlChanged = true;
			initTxt += " - (n/a) not allowed for attached/detached homes/units.\n"
		}
		if (RadioGet(document.adiCA4["ca_const_bldgs_attached"]) == "") {
			if (condo) {
				RadioSet(document.adiCA4["ca_const_bldgs_attached"],"A");
				ctlChanged = true;
				dfltTxt += " - Defaulted attached/detached units to 'Attached'.\n";
			} else {
				RadioSet(document.adiCA4["ca_const_bldgs_attached"],"D");
				ctlChanged = true;
				dfltTxt += " - Defaulted attached/detached homes to 'Detached'.\n";
			}
		}
		
		if (RadioGet(document.adiCA4["ca_const_400_or_less"]) == "A") {
			RadioSet(document.adiCA4["ca_const_400_or_less"], "");
			ctlChanged = true;
			initTxt += " - (n/a) not allowed for 400 square foot units.\n"
		}
		if (RadioGet(document.adiCA4["ca_const_400_or_less"]) == "") {
			initTxt += " - Please make a selection for homes/units having 400 or less square feet.\n"
		}
		
		if (RadioGet(document.adiCA4["ca_const_multi_unit_deed"]) == "A") {
			RadioSet(document.adiCA4["ca_const_multi_unit_deed"], "");
			initTxt += " - (n/a) not allowed for multi-unit deeds.\n"
			ctlChanged = true;
		}
		if (RadioGet(document.adiCA4["ca_const_multi_unit_deed"]) == "") {
			initTxt += " - Please make a selection for multi-unit deeds.\n"
		}
	
		EnableAll(document.adiCA4["bldgheight"], "(n/a)");
		EnableAll(document.adiCA4["ca_const_type"], "A");
		EnableAll(document.adiCA4["ca_const_bldgs_attached"], "N");
		EnableAll(document.adiCA4["ca_const_400_or_less"], "A");
		EnableAll(document.adiCA4["ca_const_multi_unit_deed"], "A");

		ChangedConstType(init);
		
	} // end of one or more buildings
	
	if (!(init)) Changed('bldgs');
	
}

function ChangedBldgHeight()
{
	// this setting is not visible unless bldgs > 0
	ChecksValueSave(document.adiCA4["bldgheight"], document.adiCA4["ca_const_bldgs_height"]);
	Changed('heights');
}

function ChangedConstStarted()
{
	// this setting is not visible unless bldgs > 0 and project is NOT a conversion.
	// if no bldgs, it is forced to n/a.
	// if conversion, it is forced to conversion year.
	
	ctl = document.getElementById("ca_const_started");
	var val = ctl.value.toLowerCase();
	
	if (val == '' || val.indexOf("unk") > -1 || val.indexOf("ukn") > -1 
			|| val.indexOf("?") > -1) {
		ctl.value = "(unknown)";
	} else {
		ctl.value = val;
		ChangedYear('ca_const_started', 'past');
	}
	Changed('const started');
}

function ChangedConstStartedUknCk()
{
	// this link is not visible unless bldgs > 0
	document.getElementById("ca_const_started").value = "(unknown)";
	Changed('started unknown');
}

function ChangedConstFinished(init)
{
	// this setting is not visible unless bldgs > 0
	// this is only called when a change is made on the form.
	
	if (init == undefined) init = false;
	if (init) {
		alert("Function ChangedConstFinished() should not be called during initialization.\n"
			+ "Please advise Tech Support.");
		return;
	}
	
	var lien = RadioGet(document.adiCA4['ca_legal_lien_construction']);
	var ctl = document.getElementById("ca_const_finished");
	var val = trim(ctl.value.toLowerCase());
	var msg = "";
	
	if (!(val > '')) {
		ctl.value = '';
	
	} else if (!(isNaN(parseInt(val)))) {
		// a number was entered
		if (ChangedYear("ca_const_finished", "past")) {
			// it's a valid year
		} else {
			// not a valid year
			ctl.value = '';
		}		
	
	} else if (val.indexOf("unk") > -1 || val.indexOf("ukn") > -1 || val.indexOf("?") > -1) {
		// if finished date is unknown, we assume it is completed.
		ctl.value = "(unknown)";
		msg = 'By entering "unknown", we assume that construction is complete but that you simply '
			+ "do not know the year it was completed.\n\n"
			+ "Is that correct? If so, click OK. If not, click Cancel.";
		if (!(confirm(msg))) {
			ctl.value = '';
		} else {	 
			var msg = "As an actual completion year is required by many lenders for loan underwriting, "
				+ "please return here as soon as an actual year is available and enter it.\n";
			alert(msg);
		}
			
	} else if (val.indexOf(" comp") > -1 || val.indexOf(" fini") > -1 || val.indexOf("not ") > -1) {
		// construction is not complete
		ctl.value = "(Not completed.)";
	
	} else {
		ctl.value = '';
	}
	
	if (ctl.value == '' || ctl.value == "(Not completed.)") {
		// not a good value
		document.getElementById("const_lien_row").style.display = "";
		lien = RadioGet(document.adiCA4['ca_legal_lien_construction']);
		if (lien == "A") RadioSet(document.adiCA4['ca_legal_lien_construction'], "");
		DisableOne(document.adiCA4['ca_legal_lien_construction'], "A");
		
		if (ctl.value == "(Not completed.)") {
			document.getElementById("not_complete_msg").style.display = "none";
			document.getElementById("constnot").style.display = "none";
		} else {
			document.getElementById("not_complete_msg").style.display = "";
			document.getElementById("constnot").style.display = "";
		}
		// set up for completing future date.
		document.getElementById('const_future_row').style.display = "";
		if (document.getElementById("ca_const_finished_future").value == "(n/a)") {
			document.getElementById("ca_const_finished_future").value = "";
		}
		if (ctl.value == "(Not completed.)") {
			if (RadioGet(document.adiCA4['ca_const_phasing_legal']) == 'Y'
			 && RadioGet(document.adiCA4['ca_const_phasing_type']) == 'N') {
				RadioSet(document.adiCA4['ca_const_phasing_type'], "");
				txt += "Verify the Phasing information.";
				alert(txt);
				ChangedPhasing();
			}
		} // end of "(Not completed.)"
		Changed('const finished1');
		return;
	
	} else {
		// good value
		document.getElementById("ca_const_finished_future").value = "(n/a)";
		document.getElementById('const_future_row').style.display = "none";
		RadioSet(document.adiCA4['ca_legal_lien_construction'], "A");
		document.getElementById("not_complete_msg").style.display = "none";
		document.getElementById("constnot").style.display = "none";
		RadioSet(document.adiCA4['ca_legal_lien_construction'], "A");
		document.getElementById("const_lien_row").style.display = "none";
	}
		
	// set phasing fields.
	val = RadioGet(document.adiCA4['ca_const_phasing_type']);
	if (val == '' || val == "N") {
		// it was not subject to phasing.
		Changed('const finished2');
		return;
	} else {
		var txt = "By marking the construction as complete, this association will no longer "
			+ "be considered to be subject to phasing.\n\n"
			+ "Click 'OK' to continue or 'Cancel' to abort.";
		if (confirm(txt)) {
			RadioSet(document.adiCA4['ca_legal_lien_construction'], "A");
			document.getElementById("const_lien_row").style.display = "none";
			RadioSet(document.adiCA4['ca_const_phasing_type'], "N");
			ChangedPhasing();
		} else {
			ctl.value = '';
			if (RadioGet(document.adiCA4['ca_legal_lien_construction']) == "A")
				RadioSet(document.adiCA4['ca_legal_lien_construction'], "");
			DisableOne(document.adiCA4['ca_legal_lien_construction'], "A");
			document.getElementById("const_lien_row").style.display = "";
			document.getElementById("not_complete_msg").style.display = "";
			document.getElementById("constnot").style.display = "";
			document.getElementById("ca_const_finished_future").value = "";
			Changed('const finished3');
		}
	}		
}

function ChangedConstFinishedNotCk()
{
	document.getElementById("ca_const_finished").value = "(Not completed.)";
	ChangedConstFinished();	
}

function ChangedConstFinishedFuture()
{
	// this field is only visible if bldgs > 0 and completed year is (Not completed.)
	
	var ctl = document.getElementById("ca_const_finished_future");
	var val = ctl.value.toLowerCase();
	
	if (val.indexOf("unk") > -1 || val.indexOf("ukn") > -1 
	|| val.indexOf("?") > -1 || val.indexOf("dev") > -1) {
		ctl.value = "(Contact developer.)";
	}
	
	if (ctl.value == "(Contact developer.)") {
		document.getElementById('contdev').style.display = "none";
	
	} else {
		ctl.disabled = false;
		if (ctl.value > '') {
			if (ChangedYear("ca_const_finished_future", "future")) {
				dte = new Date();
				yr1 = dte.getFullYear();
				yr2 = parseInt(ctl.value);
				if (yr2 > yr1 + 10) {
					alert("That date may be too far in the future.  Please verify.");
				}
				document.getElementById('contdev').style.display = "none";
			} else {
				document.getElementById('contdev').style.display = "";
			}
		} else {
			document.getElementById('contdev').style.display = "";
		}
	}
	Changed('const finished future');
}

function ChangedConstFinishedFutureUknCk()
{
	document.getElementById("ca_const_finished_future").value = "(Contact developer.)";
	document.getElementById('contdev').style.display = "none";
	Changed('future unknown');
}

function ChangedConstType(init)
{
	if (init == undefined) init = false;
	// this setting is not visible unless bldgs > 0
	// if visible, option n/a is disabled.
	var sel = RadioGet(document.adiCA4["ca_const_type"]);
	
	// ConstBeganRow only shows if NOT a conversion. If a conversion, info entered
	//	into ca_const_year_converted is copied into that field.	

	// make all rows visible
	document.getElementById('ConstBeganRow').style.display = "";
	document.getElementById('convRow1').style.display = "";
	document.getElementById('convRow2').style.display = "";
	document.getElementById('convRow3').style.display = "";
	document.getElementById('convRow4').style.display = "";
	document.getElementById('convRow5').style.display = "";
	document.getElementById('convRow6').style.display = "";
	
	// enable all radio buttons.
	EnableAll(document.adiCA4["ca_const_substantial_rehab"]);
	EnableAll(document.adiCA4["ca_const_engineers_report"]);
	EnableAll(document.adiCA4["ca_const_repairs_complete"]);
		
	
	if (sel == "C")	{
		// this is a conversion
		var missing = false;

		if (document.getElementById('ca_const_previous_use').value == '(n/a)') {
			document.getElementById('ca_const_previous_use').value = "";
			dfltTxt += " - Removed (n/a) from Conversion previous use.\n";
			ctlChanged = true;
		}
		if (!(document.getElementById('ca_const_previous_use').value > "")) {
			missing = true;
		}
		
		if (document.getElementById('ca_const_year_built').value == "(n/a)") {
			document.getElementById('ca_const_year_built').value = "";
			ctlChanged = true;
			dfltTxt += " - Removed (n/a) from Conversion year built.\n";
		}
		if (!(document.getElementById('ca_const_year_built').value > "")) {
			missing = true;
		}
		
		if (!(document.getElementById('ca_const_started').value > "")) {
			initTxt += " - Year Coversion was started is needed.\n";
			missing = true;
		}
		
		if (document.getElementById('ca_const_year_converted').value == "(n/a)") {
			document.getElementById('ca_const_year_converted').value = "";
			ctlChanged = true;
			dfltTxt += " - Removed (n/a) from Conversion year converted.\n";
		}
		if (!(document.getElementById('ca_const_year_converted').value > "")) {
			missing = true;
		}
		document.getElementById('ConstBeganRow').style.display = "none";
		
		if (RadioGet(document.adiCA4["ca_const_substantial_rehab"]) == "A") {	// Y/N/A
			RadioSet(document.adiCA4["ca_const_substantial_rehab"], "");
			ctlChanged = true;
			dfltTxt += " - Removed (n/a) from Conversion substantial rehab.\n";
		}
		if (RadioGet(document.adiCA4["ca_const_substantial_rehab"]) == "") {
			missing = true;
		}
		
		if (RadioGet(document.adiCA4["ca_const_engineers_report"]) == "A") {	// Y/N/A
			RadioSet(document.adiCA4["ca_const_engineers_report"], "");
			ctlChanged = true;
			dfltTxt += " - Removed (n/a) from Conversion engineer's report.\n";
		}
		if (RadioGet(document.adiCA4["ca_const_engineers_report"]) == "") {
			missing = true;
		}
		
		if (RadioGet(document.adiCA4["ca_const_repairs_complete"]) == "A") {	// Y/N/A
			RadioSet(document.adiCA4["ca_const_repairs_complete"], "");
			ctlChanged = true;
			dfltTxt += " - Removed (n/a) from Conversion repairs complete.\n";
		}
		if (RadioGet(document.adiCA4["ca_const_repairs_complete"]) == "") {
			missing = true;
		}
		
		// This field is not shown for a conversion.
		if (document.getElementById('ca_const_started').value == "(unknown)") {
			document.getElementById('ca_const_started').value = "";
			ctlChanged = true;
			dfltTxt += " - Removed (unknown) from Construction Started.\n";
		} 
		
		if (!(document.getElementById('ca_const_year_converted').value == 
			document.getElementById('ca_const_started').value)) {
			ctlChanged = true;
			dfltTxt += " - Copied Construction Started Year to Converted Year.\n";
			document.getElementById('ca_const_year_converted').value =
				document.getElementById('ca_const_started').value;
		}
		if (!(document.getElementById('ca_const_year_converted').value > '')) {
			missing = true;
		}
		
		// disable n/a radio buttons.
		DisableOne(document.adiCA4["ca_const_substantial_rehab"], "A");
		DisableOne(document.adiCA4["ca_const_engineers_report"], "A");
		DisableOne(document.adiCA4["ca_const_repairs_complete"], "A");
		
		if (missing) {
			initTxt += " - Please enter the missing Conversion info.\n";
		}
		
		// hide const started row
		document.getElementById('ConstBeganRow').style.display = "none";
						
	} else {
		// there are no buildings or it is new construction
		
		if (!(document.getElementById('ca_const_previous_use').value == '(n/a)')) {
			document.getElementById('ca_const_previous_use').value = "(n/a)";
			dfltTxt += " - Set Conversion previous use to 'n/a'.\n";				
			ctlChanged = true;
		}
		
		if (!(document.getElementById('ca_const_year_built').value == "(n/a)")) {
			document.getElementById('ca_const_year_built').value = "(n/a)";
			dfltTxt += " - Set Conversion year built to 'n/a'.\n";				
			ctlChanged = true;
		}
		
		var tst = document.getElementById('ca_const_year_converted').value;
		if (init) {
			// only test for it not being (n/a)
			if (!(tst == "(n/a)")) { 
				document.getElementById('ca_const_year_converted').value = "(n/a)";
				dfltTxt += " - Set Conversion Year to 'n/a'.\n";				
				ctlChanged = true;
			}
		} else {
			// control on form was changed.		
			if (!(isNaN(parseInt(tst)))) { 
				document.getElementById('ca_const_started').value == tst;
			} else { 
				document.getElementById('ca_const_started').value == '';
			}
			document.getElementById('ca_const_year_converted').value = "(n/a)";
		}
		
		if (!(RadioGet(document.adiCA4["ca_const_substantial_rehab"]) == "A")) {	// Y/N/A
			RadioSet(document.adiCA4["ca_const_substantial_rehab"], "A");
			dfltTxt += " - Set Conversion substantial rehab to 'n/a'.\n";				
			ctlChanged = true;
		}
		
		if (!(RadioGet(document.adiCA4["ca_const_engineers_report"]) == "A")) {	// Y/N/A
			RadioSet(document.adiCA4["ca_const_engineers_report"], "A");
			dfltTxt += " - Set conversion engineer's report to 'n/a'.\n";				
			ctlChanged = true;
		}
		
		if (!(RadioGet(document.adiCA4["ca_const_repairs_complete"]) == "A")) {	// Y/N/A
			RadioSet(document.adiCA4["ca_const_repairs_complete"], "A");
			dfltTxt += " - Set conversion repairs complete to 'n/a'.\n";				
			ctlChanged = true;
		}
		document.getElementById('convRow1').style.display = "none";
		document.getElementById('convRow2').style.display = "none";
		document.getElementById('convRow3').style.display = "none";
		document.getElementById('ConstBeganRow').style.display = "";
		document.getElementById('convRow4').style.display = "none";
		document.getElementById('convRow5').style.display = "none";
		document.getElementById('convRow6').style.display = "none";
	}
	
	if (init) return;
	 
	Changed('const type');
	
	if (sel == "C") {
		document.getElementById("ca_const_previous_use").focus();
	} else {
		document.getElementById('ca_const_started').focus();
	}
}

function ChangedConvertedDate()
{
	ChangedYear('ca_const_year_converted', 'past');
	var yr = document.getElementById('ca_const_year_converted').value;
	document.getElementById('ca_const_started').value = yr;
	Changed('converted date');
}

function ChangedDeferred()
{
	var def = RadioGet(document.adiCA4['ca_deferred_maint']);
	var dtx = document.getElementById('ca_deferred_maint_text').value;
	if (def == "Y") {
		document.getElementById('defmaint').style.display = '';
		document.getElementById('ca_deferred_maint_text').focus();
	} else {
		if (dtx > '') {
			if (confirm("Clear the description?")) {
				document.getElementById('ca_deferred_maint_text').value = '';
				document.getElementById('defmaint').style.display = 'none';
			} else {
				RadioSet(document.adiCA4['ca_deferred_maint'], "Y");
			}
		} else {
			document.getElementById('defmaint').style.display = 'none';
		}
	}
	Changed('deferred maint');
}

function ChangedDeveloper()
{
	var ctl = document.getElementById('ca_const_developer_name');
	var old = document.getElementById('orig_dev');
	if (!(old.value > '')) {
		ctl.value = PCase(ctl.value);
		old.value = ctl.value;
	}
	Changed('developer name');
}

function ChangedDevPhone()
{
	var ctl = document.getElementById('ca_const_developer_phone');
	var val = verifyPhone(ctl.value);
	if (val == 'bad') ctl.value = "";
	else ctl.value = val;
	Changed('developer phone');
}

function ChangedDevEmail()
{
	var ctl = document.getElementById('ca_const_developer_email');
	ctl.value = ctl.value.toLowerCase();
	var val = verifyEmail(ctl.value);
	if (val > '') {
		ctl.value = "";
		alert(val);
	}
	Changed('developer email');
}

function ChangedLandOwnership(init)
{

	if (init == undefined) init = false;
	var val = document.getElementById("ca_land_ownership").value;
	var type = "<?php echo $ca_type;?>";
	var landcng = false;
	
	// fields should start out visible.
	document.getElementById('land1').style.display = "";
	document.getElementById('land2').style.display = "";
	document.getElementById('land3').style.display = "";
	document.getElementById('land4').style.display = "";
	document.getElementById('land5').style.display = "";
	document.getElementById('land6').style.display = "";
	
	// save existing values
	var owner 	= val;
	var tax 	= RadioGet(document.adiCA4['ca_land_special_tax_district']);
	var conform = RadioGet(document.adiCA4['ca_land_use_conforming']);
	var rebuild = RadioGet(document.adiCA4['ca_land_use_no_rebuild']);
	var incl 	= RadioGet(document.adiCA4['ca_land_use_inclusionary']);
	var restricted   = RadioGet(document.adiCA4['ca_land_use_restricted']);
	var restrictions = document.getElementById('ca_land_use_restrictions').value;
			
	if (val == "A") {	// (No land owned or leased.)
		// these won't be visible.
		if (tax == 'A' && conform == 'A' && rebuild == 'A' && incl == 'A'
		 && restricted == 'A' && restrictions == '(n/a)') {
			// no setting changes
		} else {
			dfltTxt += " - Set land ownership & use fields to 'n/a' due to no land owned.\n";
			RadioSet(document.adiCA4["ca_land_special_tax_district"],"A");
			RadioSet(document.adiCA4['ca_land_use_conforming'],"A");
			RadioSet(document.adiCA4['ca_land_use_no_rebuild'],"A");
			RadioSet(document.adiCA4['ca_land_use_inclusionary'],"A");
			RadioSet(document.adiCA4['ca_land_use_restricted'],"A");
			document.getElementById("ca_land_use_restrictions").value = "(n/a)";
		}
		
	} else {
	
		if (tax == 'A' || conform == 'A' || rebuild == 'A' || incl == 'A'
		 || restricted == 'A') {
			// test the individual fields	
			if (tax == "A") {
				RadioSet(document.adiCA4["ca_land_special_tax_district"],"");
			}
			if (conform == "A") {
				RadioSet(document.adiCA4['ca_land_use_conforming'],"");
			}
			if (rebuild == "A") {
				RadioSet(document.adiCA4['ca_land_use_no_rebuild'],"");
			}
			if (type == "L") {
				if (!(incl == 'A')) {
					RadioSet(document.adiCA4['ca_land_use_inclusionary'],"A");
					dfltTxt += " - Inclusionary land use does not apply to LPAs. Changed to (n/a).\n";
				}
			} else if (incl == "A") {
				RadioSet(document.adiCA4['ca_land_use_inclusionary'],"");
			}
			if (restricted == "A") {
				RadioSet(document.adiCA4['ca_land_use_restricted'],"");
			}
			initTxt += " - Please complete any missing land use & ownership fields.\n";
		} // end of A setting found.
		
		var sel = RadioGet(document.adiCA4["ca_land_use_restricted"]);
		var tst = restrictions.toLowerCase();
		
		if (sel == '') {
			// already handled above
			document.getElementById('land6').style.display = "";
			
		} else if (sel == "Y") {
			document.getElementById('land6').style.display = "";
			if (tst.indexOf("n/a") > -1 || tst.indexOf("unknown") > -1 ) {
				document.getElementById('ca_land_use_restrictions').value = "";
			}
			if (document.getElementById('ca_land_use_restrictions').value == "") {
				initTxt += " - A description of land use restrictions is required.\n";
			}
			
		} else if (sel == "U") {
			if (tst.indexOf("unknown") < 0) {
				document.getElementById('ca_land_use_restrictions').value = '(unknown)';
				dfltTxt += " - Set description of land use restrictions to '(unknown)'.\n";
			}
			document.getElementById('land6').style.display = "none";
			
		} else {	// No or N/A
			if (tst.indexOf("n/a") < 0) {
				document.getElementById('ca_land_use_restrictions').value = '(n/a)';
				dfltTxt += " - Set description of land use restrictions to '(n/a)'.\n";
			}				
			document.getElementById('land6').style.display = "none";
		}
	} // end of val != 'A'

	// see if anything changed
	if (!(owner 	== document.getElementById('ca_land_ownership').value)
	 || !(tax 		== RadioGet(document.adiCA4['ca_land_special_tax_district']))
	 || !(conform 	== RadioGet(document.adiCA4['ca_land_use_conforming']))
	 || !(rebuild 	== RadioGet(document.adiCA4['ca_land_use_no_rebuild']))
	 || !(incl 		== RadioGet(document.adiCA4['ca_land_use_inclusionary']))
	 || !(restricted   == RadioGet(document.adiCA4['ca_land_use_restricted']))
	 || !(restrictions == document.getElementById('ca_land_use_restrictions').value) ) {
		if (init) ctlChanged = true;
		else Changed('land ownership');
	}
	
	// hide/disable
	if (val == "A") {	
		// No land owned or leased. Fields shouldn't show
		document.getElementById('land1').style.display = "none";
		document.getElementById('land2').style.display = "none";
		document.getElementById('land3').style.display = "none";
		document.getElementById('land4').style.display = "none";
		document.getElementById('land5').style.display = "none";
		document.getElementById('land6').style.display = "none";
		
	} else {
		// land is owned or leased
		DisableOne(document.adiCA4["ca_land_special_tax_district"],"A");
		DisableOne(document.adiCA4['ca_land_use_conforming'],"A");
		DisableOne(document.adiCA4['ca_land_use_no_rebuild'],"A");
		if (type == "L") {
			DisableAll(document.adiCA4['ca_land_use_inclusionary']);
			EnableOne(document.adiCA4['ca_land_use_inclusionary'], "A");
		} else {
			DisableOne(document.adiCA4['ca_land_use_inclusionary'],"A");
		}
		DisableOne(document.adiCA4['ca_land_use_restricted'],"A");
	}	
}

function ChangedLandRestr(init)
{
	// This one is not called during initialization.
	if (init == undefined) init = false;
	if (init) {
		alert("ChangedLandRestr() should not called for form initialization. Please "
			+ "advise Tech Support.");
		return;
	}
	
	sel = RadioGet(document.adiCA4['ca_land_use_restricted']);	
	res = document.getElementById("ca_land_use_restrictions").value;
	res = res.toLowerCase();
	
	if (sel == '') {
		alert("Make a selection for Restricted Land Use.");
		return;
		
	} else if (sel == "Y") {
		document.getElementById("land6").style.display = "";
		if (res.indexOf("n/a") > -1 || res.indexOf("unknown") > -1) {
			document.getElementById("ca_land_use_restrictions").value = '';
		}
		document.getElementById("ca_land_use_restrictions").focus();
		
	} else if (sel == "U") {
		if (!(res == "(unknown)")) {
			document.getElementById("ca_land_use_restrictions").value = '(unknown)';
		}
		document.getElementById("land6").style.display = "none";
		
	} else {
		if (!(res == "(n/a)")) {
			document.getElementById("ca_land_use_restrictions").value = '(n/a)';
		}
		document.getElementById("land6").style.display = "none";
	}
	Changed('land restricted');
}

function ChangedOwnershipRetained()
{
	var val = RadioGet(document.adiCA4['ca_control_ownership_retained']);
	if (val == "N") {
		document.getElementById('ca_control_ownership_retained_text').value = "(n/a)";
		document.getElementById('devretainedrow').style.display = "none";
	} else {
		document.getElementById('ca_control_ownership_retained_text').value = "";
		document.getElementById('devretainedrow').style.display = "";
	}
	Changed('ownerhip retained');
}

function ChangedPhasingLegal(init)
{
	if (init == undefined) init = false;
	
	var legal = RadioGet(document.adiCA4['ca_const_phasing_legal']);
	var typ = RadioGet(document.adiCA4['ca_const_phasing_type']);
	var planned = document.getElementById('ca_const_phasing_num').value;
	var cmpltd = document.getElementById('ca_const_phasing_cmpltd').value;
	var notes = document.getElementById('ca_const_phasing_text').value;
	var catype = "<?php echo $ca_type;?>";
	
	for (x=0;x<5;x++) {
		document.getElementById('phasing' + x).style.display = "";
	}
	
	if (legal.length == 0 && (typ == 'Y' || typ == 'C')) {
		RadioSet(document.adiCA4['ca_const_phasing_legal'],'Y');
		if (init) {
			ctlChanged = true;
			dfltTxt += " - Set legally phased to Yes.\n";			
		} else {
			Changed('phasing legal 1');
		}
		legal = 'Y';
	}
	
	if (catype == "L") {
		document.getElementById('phasingMsg').style.display = "";
		RadioSet(document.adiCA4['ca_const_phasing_legal'], "N");
		RadioSet(document.adiCA4['ca_const_phasing_type'], "N");
		document.getElementById('ca_const_phasing_num').value = "(n/a)";
		document.getElementById('ca_const_phasing_cmpltd').value = "(n/a)";
		document.getElementById('ca_const_phasing_text').value = "(n/a)";
		for (x=0;x<5;x++) {
			document.getElementById('phasing' + x).style.display = "none";
		}
		
	} else if (legal.length == 0) {
		// Was not subject to phasing when legal field was added.
		if (init) initTxt += " - Please select if this project was originally phased.\n";
		for (x=2;x<5;x++) {
			document.getElementById('phasing' + x).style.display = "none";
		}
		
	} else if (legal == 'Y') {
		document.getElementById('legal_ukn').style.display = 'none';
		if (!(init) && typ == "N") {
			if (isNaN(parseInt(planned)) || planned == 0) {
				document.getElementById('ca_const_phasing_num').value = '';
				alert("Most lenders want to know the number of phases originally planned. If available, "
					+ "please enter that number. If not, enter '(ukn)'.");
			}
		}
		if (notes.length == 0 || notes == "(n/a)") {
			document.getElementById('ca_const_phasing_text').value = "(none)"
		}
		// other settings are done by ChangedPhasing()
		
	} else if (legal == 'U') {
		// If legal is U, association is no longer subject to phasing.
		// This option only shows if legal is blank.
		if (!(init)) {
			var txt = "\nMost Lender Reports ask if the project was phased.\n\n"
				+	"Normally, the association's Declaration will indicate this is the case. "
				+	"If it does not specifically state phasing, check with the Developer to "
				+	"be sure or select 'No'. If it does, select 'Yes'.\n\n"
				+	"Meanwhile, you can leave the '(Unknown)' setting, but this question "
				+	"will not be answered on the reports.";
			alert(txt);
			document.getElementById('ca_const_phasing_num').value = "(ukn)";
			document.getElementById('ca_const_phasing_cmpltd').value = "(ukn)";
			document.getElementById('ca_const_phasing_text').value = "(none)";
			for(x=2;x<5;x++) {
				document.getElementById("phasing" + x).style.display = "none";
			}
			if (!(init)) {
				alert("All homes will have a phase number of '(ukn)'.");
			}
		}
	
	} else if (legal == 'N') {
		document.getElementById('legal_ukn').style.display = 'none';
		RadioSet(document.adiCA4['ca_const_phasing_type'], "N");
		document.getElementById('ca_const_phasing_num').value = "(n/a)";
		document.getElementById('ca_const_phasing_cmpltd').value = "(n/a)";
		document.getElementById('ca_const_phasing_text').value = "(n/a)";
		for(x=1;x<5;x++) {
			document.getElementById("phasing" + x).style.display = "none";
		}
		if (!(init)) {
			alert("All homes will have a phase number of '(n/a)'.");
		}
	}
	
	var cngd = false;
	var txt = '';
	if (!(legal == RadioGet(document.adiCA4['ca_const_phasing_legal'])) ) {
		txt += "\n  ca_const_phasing_legal from '" + legal 
			+ "' to '" + RadioGet(document.adiCA4['ca_const_phasing_legal']) + "'";
		cngd = true;
	}
	if (!(typ == RadioGet(document.adiCA4['ca_const_phasing_type'])) ) {
		txt += "\n  ca_const_phasing_type from '" + typ 
			+ "' to '" + RadioGet(document.adiCA4['ca_const_phasing_type']) + "'";
		cngd = true;
	}
	if (!(planned == document.getElementById('ca_const_phasing_num').value)) {
		txt += "\n  ca_const_phasing_num from '" + planned 
			+ "' to '" + document.getElementById('ca_const_phasing_num').value + "'";
		cngd = true;
	}
	if (!(cmpltd == document.getElementById('ca_const_phasing_cmpltd').value)) {
		txt += "\n  ca_const_phasing_cmpltd from '" + cmpltd 
			+ "' to '" + document.getElementById('ca_const_phasing_cmpltd').value + "'";
		cngd = true;
	}
	if (!(notes == document.getElementById('ca_const_phasing_text').value)) {
		txt += "\n  ca_const_phasing_text from '" + notes 
			+ "' to '" + document.getElementById('ca_const_phasing_text').value + "'";
		cngd = true;
	}
	if (init && cngd) {
		ctlChanged = true;
		txt = txt.substring(2,250);
		dfltTxt += "Changes to Legal Phasing:" + txt + "\n";			
	} else if (cngd) {
		Changed('phasing legal 2');
	}
	
	if (legal == 'Y') {
		ChangedPhasing(init);
	}
}

function ChangedPhasing(init)
{
	// If here, phasing_legal is 'Y' or has been changed.
	
	if (init == undefined) init = false;
	
	var legal = RadioGet(document.adiCA4['ca_const_phasing_legal']);
	var typ = RadioGet(document.adiCA4['ca_const_phasing_type']);
	var cmpt = document.getElementById('ca_const_finished').value;
	var catype = "<?php echo $ca_type;?>";
	var dev = document.getElementById('ca_const_developer_name').value; 
	var planned = document.getElementById('ca_const_phasing_num').value;
	var complete = document.getElementById('ca_const_phasing_cmpltd').value;
	var notes = document.getElementById("ca_const_phasing_text").value;
	var lien = RadioGet(document.adiCA4['ca_legal_lien_construction']);
	
	if (legal.length > 0 && !(legal == 'Y')) {
		return;
	}
	
	if (typ.length == 0) {
		for(x=2;x<5;x++) {
			document.getElementById("phasing" + x).style.display = "none";
		}
		if (init) dfltTxt += " - Please select if this project is still subject to phasing.\n";
		else alert("Please select if this project is still subject to phasing.");
		return;
	
	} else if (typ == "C") {
		if (cmpt == "(Not completed.)") {
			// no message is needed.
		} else if (!(init)) {	
			var txt = "Are you sure?\n"
					+ "If you change this setting to 'Contact developer' we will assume that the "
					+ "project is NOT complete and will adjust other settings accordingly.\n\n"
					+ "Click OK to continue or Cancel to abort your change.";
			if (!(confirm(txt))) {
				RadioSet(document.adiCA4['ca_const_phasing_type'], '');
				Changed('phasing type 0');
				alert("Please make a new selection for Still Subject to Phasing.");
				return;
			}
		}
		if (isNaN(parseInt(planned)) || planned == "0") {
			document.getElementById('ca_const_phasing_num').value = "(ukn)";
		} 
		
		document.getElementById("ca_const_phasing_cmpltd").value = "(ukn)";
		document.getElementById("ca_const_finished").value = "(Not completed.)";
		document.getElementById("ca_const_finished_future").value = "(Contact developer.)";
		if (lien == "A") {
			RadioSet(document.adiCA4['ca_legal_lien_construction'], "");
		}
		DisableOne(document.adiCA4['ca_legal_lien_construction'], "A");

		if (!(init)) {
			var txt = "Any homes with a phase number of '(n/a)' will have their phase number \n"
					+ "changed to '(ukn)' when you save your changes.\n";
			alert(txt);
		}
			
	} else if (typ == "N") {
		if (cmpt == "(Not completed.)" 
		 || document.getElementById("ca_const_finished_future").value == "(Contact developer.)") {
			if (!(init)) {
				var txt = "By saying that the project is no longer subject to phasing, you are indicating "
						+ "that the project is now complete.  Is that true?\n\n"
						+ "If so, click 'OK' and we'll make the needed adjustments.\n"
						+ "To abort, click 'Cancel'.\n";
				if (!(confirm(txt))) {
					RadioSet(document.adiCA4['ca_const_phasing_type'], '');
					alert("Please make a new selection for Still Subject to Phasing.");
					Changed('phasing type 1');
					return;
				}
			}
		}
		if (isNaN(parseInt(planned)) || planned == "0") {
			if (planned == '(ukn)') {
				// leave it that way
			} else {
				document.getElementById('ca_const_phasing_num').value = "";
			}
			if (isNaN(parseInt(complete)) || complete == "0") {
				document.getElementById('ca_const_phasing_cmpltd').value = "(all)";
			}
		} else {
			document.getElementById('ca_const_phasing_cmpltd').value = planned;
		}

		if (notes.length == 0) {
			document.getElementById("ca_const_phasing_text").value = "(none)";
		} else if (!(init)) {
			alert("Be sure to make any necessary adjustments to the phasing notes.");
		}
			
		if (!(init)) {
			var dte = new Date();
			var newcmpt = dte.getFullYear();
			document.getElementById('ca_const_finished').value = newcmpt;
		}
		document.getElementById("ca_const_finished_future").value = "(n/a)";
		RadioSet(document.adiCA4['ca_legal_lien_construction'], "A");
		
	 	// end of no longer subject to phasing.
		 	
	} else if (typ == "Y") {
		// still subject to phasing
		if (cmpt == "(Not completed.)") {
			// no message is needed.
		} else if (!(init)) {	
			var txt = "By saying that the project is still subject to phasing, you are indicating "
					+ "that the project is NOT complete.  Is that true?\n\n"
					+ "If so, click 'OK' and we'll make the needed adjustments.\n"
					+ "To abort, click 'Cancel'.\n";
			if (!(confirm(txt))) {
				RadioSet(document.adiCA4['ca_const_phasing_type'], '');
				alert("Please make a new selection for Still Subject to Phasing.");
				return;
			}
		}
		RadioSet(document.adiCA4['ca_const_phasing_legal'], "Y");
		document.getElementById('ca_const_finished').value = "(Not completed.)";
		if (document.getElementById("ca_const_finished_future").value == "(n/a)") {
			document.getElementById("ca_const_finished_future").value = "";
		}
		if (lien == "A") {
			RadioSet(document.adiCA4['ca_legal_lien_construction'], "");
		}
		DisableOne(document.adiCA4['ca_legal_lien_construction'], "A");
		
		if (isNaN(parseInt(planned)) || planned == "0") {
			document.getElementById('ca_const_phasing_num').value = "";
		}
		if (isNaN(parseInt(complete)) || complete == "0") {
			document.getElementById('ca_const_phasing_cmpltd').value = "";
		}
		
		if (notes.length == 0) {
			document.getElementById("ca_const_phasing_text").value = "(none)";
		}
	} // end of phasing type tests
	
	if (!(legal == RadioGet(document.adiCA4['ca_const_phasing_legal']))
	 || !(typ == RadioGet(document.adiCA4['ca_const_phasing_type']))
	 || !(lien == RadioGet(document.adiCA4['ca_legal_lien_construction']))
	 || !(cmpt == document.getElementById('ca_const_finished').value)
	 || !(dev == document.getElementById('ca_const_developer_name').value) 
	 || !(planned == document.getElementById('ca_const_phasing_num').value)
	 || !(complete == document.getElementById('ca_const_phasing_cmpltd').value)
	 || !(notes == document.getElementById("ca_const_phasing_text").value)) {
		if (init) {
			ctlChanged = true;
			dfltTxt += " - Changes were made to Phasing Type.\n";			
		} else {
			Changed('phasing type 2');
		}
	}
	
	legal = RadioGet(document.adiCA4['ca_const_phasing_legal']);
	if (legal == 'N') {
		// all rows are hidden
		for (x=1; x<5; x++) {
			document.getElementById('phasing' + x).style.display = "none";
		}
	} else {
		// are are visible
		for (x=1; x<5; x++) {
			document.getElementById('phasing' + x).style.display = "";
		}
	}	
}	// end of ChangedPhasing()


function ChangedPhasesCompleted()
{
	// only shows if subject to phasing is "Y" or "C"
	//  and is only called if value is changed.
	
	var val = document.getElementById('ca_const_phasing_cmpltd').value;
	val = val.toLowerCase();
	var numtxt = document.getElementById('ca_const_phasing_num').value;
	numtxt = numtxt.toLowerCase();
	
	if (val.indexOf("none") > -1) val = "0";
	else if (val.indexOf("zero") > -1) val = "0";
	
	if (val.length == 0 || isNaN(parseInt(val)) ) {
		alert ("Please enter a valid number.");
		document.getElementById('ca_const_phasing_cmpltd').value = "";
		Changed('phases completed 1');
		return;
	}
	
	if (numtxt.length == 0 || isNaN(parseInt(numtxt)) ) return;
	
	var numnum = parseInt(numtxt);
	var valnum = parseInt(val);
	
	if (valnum > numnum) {
		alert("Completed phases cannot exceed declared phases.");
		document.getElementById('ca_const_phasing_cmpltd').value = "";
		Changed('phases completed 2');
		return;
	}
	
	document.getElementById('ca_const_phasing_cmpltd').value = val;
	
	if (numnum == valnum) {
		var txt = "By setting the completed phases equal to the declared phases, you are \n"
				+ "saying that construction of the homes is complete.\n\n"
				+ "If you click 'OK', we will flag this association accordingly and set \n"
				+ "the project completed year to the current year.\n\n"
				+ "Click cancel to abort.";
		if (confirm(txt)) {
			var dte = new Date();
			document.getElementById('ca_const_finished').value = dte.getFullYear();
			document.getElementById('ca_const_finished_future').value = "(n/a)";
		
		} else {
			document.getElementById('ca_const_phasing_cmpltd').value =
				document.getElementById('ca_const_phasing_cmpltd').defaultValue;
			return;
		}
	} else {
		document.getElementById('ca_const_finished').value = "(Not completed.)";
	}
	
	ChangedConstFinished();
}

function ChangedPhasesNum()
{
	// only shows if subject to phasing is "Y" or "C"
	//  and is only called if value is changed.
	
	var val = document.getElementById('ca_const_phasing_num').value;
	var cmp = document.getElementById('ca_const_phasing_cmpltd').value;
	var typ = RadioGet(document.adiCA4['ca_const_phasing_type']);
	
	val = val.toLowerCase();
	if (val.indexOf("n/a") > -1 || val.indexOf("none") > -1) val == "";
	if (val.indexOf("ukn") > -1 || val.indexOf("unk") > -1) val = "(ukn)";
	
	if (val == "(ukn)") {
		document.getElementById('ca_const_phasing_num').value = "(ukn)";
		Changed('phases num 1');
		return;
	}
		
	if (!(val > '') || isNaN(parseInt(val)) ) {
		alert ("Please enter a valid number for the declared legal phases.");
		document.getElementById('ca_const_phasing_num').value = "";
		Changed('phases num 2');
		return;
	}
	val = parseInt('' + val);
	
	if (val == 0) {
		alert("If there are no phases, please select 'No' for legal phasing. Otherwise, please \n"
			+ "enter a valid number of phases.\n");
		document.getElementById('ca_const_phasing_num').value = "";
		Changed('phases num 3');
		return;
	}
	document.getElementById('ca_const_phasing_num').value = val;
	
	if (cmp == "(all)") {
		Changed('phases num 4');
		return;
	}
	
	if (cmp.length == 0 || isNaN(parseInt(cmp)) ) {
		Changed('phases num 5');
		return;
	}
	
	cmp = parseInt(cmp);
	if (cmp > val) {
		alert("Number of phases cannot be less than completed phases.");
		document.getElementById('ca_const_phasing_num').value = 
			document.getElementById('ca_const_phasing_num').defaultValue;
		return;
	}
		
	if (val == cmp) {
		var txt = "By setting the declared phases equal to the completed phases, you are \n"
				+ "saying that construction of the homes is complete.\n\n"
				+ "If you click 'OK', we will flag this association accordingly and set \n"
				+ "the project completed year to the current year.\n\n"
				+ "Click cancel to abort.";
		if (confirm(txt)) {
			var dte = new Date();
			document.getElementById('ca_const_finished').value = dte.getFullYear();
			document.getElementById('ca_const_finished_future').value = "(n/a)";
		
		} else {
			document.getElementById('ca_const_phasing_num').value = 
				document.getElementById('ca_const_phasing_num').defaultValue;
			return;
		}
		
	} else {
		document.getElementById('ca_const_finished').value = "(Not completed.)";
	}
	
	ChangedConstFinished();

}

function ChangedTurnover()
{
	// Developer turnover (Y or N)
	var turned = RadioGet(document.adiCA4['ca_control_turned_over']);
	var ctl = document.getElementById('turnoverMsg');
	if (turned == "Y")	ctl.innerHTML = "Date of turnover:";
	else 				ctl.innerHTML = "Date of anticipated turnover:";

	Changed('turnover');
}

function ChangedYear(ctlname, when)
{
	if (ctlname == undefined) {
		alert("Function ChangedYear(): Control name is missing.\n"
			+ "Please advise Tech Support.");
		return;
	}
	if (when == undefined) when = '';
	
	var ctl = document.getElementById(ctlname);
	var val = trim(ctl.value);
	ctl.value = val;
	
	if (val.length == 0) {
		ctl.value = "";
		Changed('changed year 1');
		return false;
	}
	 
	if (!(val.length == 4) || isNaN(parseInt(val)) ) {
		ctl.value = "";
		Changed('changed year 2');
		alert("Please enter a valid year.");
		return false;
	}
	
	dte = new Date();
	yr1 = dte.getFullYear();
	yr2 = parseInt(val);
	
	if (when == '') {
		if (yr2 < 1960 || yr2 > yr1 + 25) {
			alert("That year may be out of range.  Please verify.");
		}
		Changed('changed year 3');
		return true;
	}
	 
	if (when == "past") {
		if (yr2 > yr1) {
			alert("The year cannot be in the future.");
			ctl.value = "";
			Changed('changed year 4');
			return false;
		} else {
			Changed('changed year 5');
			return true;
		}
		
	} else {
		if (yr2 < yr1) {
			alert("The year cannot be in the past.");
			ctl.value = "";
			Changed('changed year 6');
			return false;
		} else {
			Changed('changed year 7');
			return true;
		}
	}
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
		if (typ == "prev") 		destn = " and go to the previous setup page";
		if (typ == "next") 		destn = " and go to the next setup page";
		if (typ == "calist")	destn = " and go to the list of associations";
		if (typ == "home")		destn = " and go to the Main Menu";
		if (typ == "cainfo")	destn = " and go to the Association Info page";
		if (typ == "approving")	destn = " and go back to the Approve Order page";
		
		txt = "You have unsaved changes. (The program may have made some changes automatically.)\n\nTo abort these changes" + destn + ", click OK.  Click Cancel to stay on this page so that you can save the changes.";
	}
	
	if (!(svdte > '')) {
		txt2 = "\n\nNOTE: You must review and save these settings before any orders are processed.";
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

function DeveloperUnknown()
{
	var val = document.getElementById('ca_const_developer_name').value;
	if (val.length == 0) document.getElementById('ca_const_developer_name').value = "(unknown)";
	var val = document.getElementById('ca_const_developer_phone').value;
	if (val.length == 0) document.getElementById('ca_const_developer_phone').value = "(unknown)";
	var val = document.getElementById('ca_const_developer_email').value;
	if (val.length == 0) document.getElementById('ca_const_developer_email').value = "(unknown)";
	Changed('developer unknown');
}

function SetConstructionVisibility()
{
	var typ = "<?php echo $ca_type;?>";
	var condo = (typ == "C" || typ == "O");
	var constr = RadioGet(document.adiCA4['ca_const_type']);
	var notcmplt = document.getElementById('ca_const_finished').value == "(Not completed.)";
	var phasing = RadioGet(document.adiCA4['ca_const_phasing_type']);
	
	var bldgstxt = document.getElementById('ca_const_bldgs_qty').value;
	if (!(bldgstxt > '') || isNaN(parseInt(bldgstxt))) var bldgs = 0;
	else var bldgs = parseInt(bldgstxt);
	
	var units = "<?php echo $ca_units_planned;?>";
	
	// hide all lines.
	for (x=1; x<10; x++) {
		document.getElementById("bldgsRow" + x).style.display = "none";
	}
	
	// if not LPA, unhide # buildings.
	if (!(typ == "L")) {
		document.getElementById("bldgsRow1").style.display = "";
	}
	
	// if no buildings, nothing should show except bldgs and beginning and completion lines.
	if (bldgs == 0) {
		// leave everything hidden.
		
	} else {
		// there are buildings.
		document.getElementById("bldgsRow2").style.display = "";
		document.getElementById("bldgsRow3").style.display = "";
		document.getElementById("bldgsRow4a").style.display = "";
		document.getElementById("bldgsRow4b").style.display = "";
		
		ChangedConstType();
				
		if (condo && !(RadioGet(document.adiCA4['ca_const_bldgs_2to4']) == "A")) {
			document.getElementById("bldgsRow5").style.display = "";
		}
		
		document.getElementById("bldgsRow6").style.display = "";
		document.getElementById("bldgsRow7").style.display = "";
		document.getElementById("bldgsRow8").style.display = "";
		document.getElementById("bldgsRow9").style.display = "";
	}
	
// not complete/unknowns
	if (notcmplt) {
		document.getElementById('const_future_row').style.display = "";
		document.getElementById("const_lien_row").style.display = "";
		if (RadioGet(document.adiCA4['ca_legal_lien_construction']) == "A")
			RadioSet(document.adiCA4['ca_legal_lien_construction'], "");
		DisableOne(document.adiCA4['ca_legal_lien_construction'], "A");
		document.getElementById('ca_const_finished').disabled = true;
		
	} else {
		document.getElementById('const_future_row').style.display = "none";
		document.getElementById('ca_const_finished').disabled = false;
		document.getElementById("const_lien_row").style.display = "";
		RadioSet(document.adiCA4['ca_legal_lien_construction'], "A");
		document.getElementById("const_lien_row").style.display = "none";
	}
	if (document.getElementById('ca_const_finished_future').value == "(Contact developer.)") {
		document.getElementById('ca_const_finished_future').disabled = true;
	} else {
		document.getElementById('ca_const_finished_future').disabled = false;
	}
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiCA4);
	document.adiCA4.submit();
}

//-->
</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	table {border-style:none; padding:0px; border-spacing:0px}
	th	{text-align:left; padding-top:15px; font-weight:bold; color:rgb(#a00000)}
	tr	{vertical-align: top}
	td  {padding-right:10px}
.auto-style1 {
	text-align: right;
}
</style>

</head>
<body>
<div class="container">
<form name="adiCA4" action="adiCA4.php" method="post">

<?php 
	PageHeader("Association Settings 4");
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
<input type="hidden" name="ca_id" 	id="ca_id" 	value="<?php echo $ca_id;?>" />
<input type="hidden" name="ca_cam" 	id="ca_cam" value="<?php echo $ca_cam;?>" />
<input type="hidden" name="ca_last_update" 	id="ca_last_update"	value="<?php echo $ca_last_update;?>" />
<input type="hidden" name="attached_old" 	id="attached_old"
	value="<?php echo $ca_const_bldgs_attached;?>" />
<input type="hidden" name="orig_dev" id="orig_dev" value="<?php echo $ca_const_developer_name;?>" />

<input type="hidden" name="ca_const_bldgs_height"	id="ca_const_bldgs_height" 
	value="<?php echo $ca_const_bldgs_height;?>" />

<table style="width: 99%; border-style: none; border-spacing: 2px; padding: 1px; 
	margin-top:5px; text-align:left">    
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
	            	<td class="largerblue" style="padding-top:5px">Land Ownership &amp; Use, Buildings &amp; Construction, Phasing, Developer Control</td>
                </tr>
           </table>
        </td>
                
      	<td class="noright" style="vertical-align: top">
        	<table style="border-style: none; border-spacing: 0px; padding: 0px; float:right">
<?php
	if ($CASetup || $Approving) { ?>
				<tr> 
					<td class="adiblue noright" style="text-align: center">
				        &larr;&nbsp;<a href="javascript: Cancelled('previous')">Prev</a>&nbsp;&nbsp;
				        <a href="javascript: Cancelled('next')">Next</a>&nbsp;&rarr;
					</td>
				</tr>
				<tr>
					<td class="noright" style="text-align: center">
						<a href="javascript: Cancelled('cainfo')">Assn Info</a>
					</td>
				</tr><?php
	}
	if ($Approving) { ?>
                <tr>
                	<td class="noright" style="text-align: center">
                		<a href="javascript: Cancelled('approving')">Approve Order</a>
                	</td>
                </tr><?php
	} else { ?>          
	          	<tr>
	            	<td class="noright" style="text-align: center">
	            		<a href="javascript: Cancelled('calist')">Association List</a>
	            	</td>
	          	</tr><?php
	} ?>
				<tr>
                	<td class="noright" style="text-align: center">
                		<a href="javascript: Cancelled('home')">Main Menu</a>
                	</td>
              	</tr>  
	        </table>
      	</td>
  	</tr>
</table>

<table style="width:99%; border-style:none; border-spacing:1px; padding:1px; 
	margin-top:12px; text-align:left">
<?php 	  
if ($ca_active == "N") { ?>
	<tr>
      	<td colspan="2" style="text-align: center; font-size: larger; color: red; padding-bottom:5px">
        	<b>This association is not active.</b>
        </td>	  
    </tr><?php
}
if (!GoodDate($ca_last_update)) { ?>
	<tr>
      	<td colspan="2" class="warning" style="text-align:center; padding-top:5px; padding-bottom:5px">
        	The information on this page has never been reviewed!	
        </td>  
    </tr><?php
} elseif ($needsreview) { ?>
	<tr>
    	<td colspan="2" class="warning" style="text-align:center; padding-top:5px; padding-bottom:5px">
        	The information on this page needs to be reviewed.
    	</td>	  
    </tr><?php
}
if ($canEdit == 'N') { ?>
	<tr>
      	<td colspan="2" class="adiblue" style="text-align: center; padding-bottom:5px">
			See your supervisor if any of these settings need to be changed.
		</td>
    <tr><?php
} ?>

	<tr>
    	<td style="width:50%; text-align: center; padding-bottom:5px">ResaleDocPro ID:&nbsp;<?php echo $ca_id;?></td>
    	<td style="width:50%; text-align: center; padding-bottom:5px">
    		Client ID:&nbsp;<?php echo $ca_clients_id;?>
    	</td>
    </tr>
	<tr>
    	<th colspan="2" class="adiblue" style="padding-top:10px; font-weight:bold; font-size:110%">
    		This association <?php 
    		if ($ca_type == "C") 		echo "is a Condominium.";
    		elseif ($ca_type == "O")	echo "is a Co-op.";
    		elseif ($ca_type == "P")	echo "is a Planned Community, HOA or PUD.";
    		elseif ($ca_type == "L")	echo "is a NV Limited Purpose Association.";
    		else						echo "has an invalid association type. (See CA Settings 1.)";?>
    	</th>
    </tr>
   
</table>
    
<table style="border-style:none; border-spacing:1px; padding:1px; text-align:left">
	<tr>
    	<td style="width:10px; height:1px"></td>
    	<td style="width:10px; height:1px"></td>
    	<td style="height:1px"></td><!-- width:500px -->
    	<td style="width:450px; height:1px"></td>
	</tr>
    <tr><th colspan="4" style="padding-top:5px; padding-bottom:5px">Land Ownership &amp; Use</th></tr>
    <tr id="land0">
        <td>&nbsp;</td>
        <td colspan="2">Select the land ownership type.</td>
        <td colspan="1">
             <select name="ca_land_ownership" id="ca_land_ownership" onchange="ChangedLandOwnership()" >
<?php 			if (!$ca_land_ownership > '') echo '<option value="" selected="selected">Select</option>';
             	$sql = "SELECT lu_value, lu_text FROM lu_land_ownership ORDER BY list_order";
				OptionsFromQuery($sql, 0, 1, $ca_land_ownership); ?>
             </select>
        </td>
    </tr>
    <tr id="land1">
        <td>&nbsp;</td>
        <td colspan="2">Is the association part of a special tax district?</td>
        <td colspan="1">
             <input type="radio" name="ca_land_special_tax_district" id="ca_land_special_tax_district" value="Y" onclick="Changed()" <?php if ($ca_land_special_tax_district == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_land_special_tax_district" id="ca_land_special_tax_district" value="N" onclick="Changed()" <?php if ($ca_land_special_tax_district == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_land_special_tax_district" id="ca_land_special_tax_district" value="U" onclick="Changed()" <?php if ($ca_land_special_tax_district == "U") echo "checked ";?>/>(Unknown)
             <input type="radio" name="ca_land_special_tax_district" id="ca_land_special_tax_district" value="A" onclick="Changed()" <?php if ($ca_land_special_tax_district == "A") echo "checked ";?>/>(n/a)
      </td>
    </tr>
    <tr id="land2">
        <td>&nbsp;</td>
        <td colspan="2">Is the association constructed on land re-zoned for non-conforming use, i.e. residential construction permitted on land zoned for commercial use?</td>
        <td colspan="1">
             <input type="radio" name="ca_land_use_conforming" id="ca_land_use_conforming" value="Y" onclick="Changed()" <?php if ($ca_land_use_conforming == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_land_use_conforming" id="ca_land_use_conforming" value="N" onclick="Changed()" <?php if ($ca_land_use_conforming == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_land_use_conforming" id="ca_land_use_conforming" value="U" onclick="Changed()" <?php if ($ca_land_use_conforming == "U") echo "checked ";?>/>(Unknown)
             <input type="radio" name="ca_land_use_conforming" id="ca_land_use_conforming" value="A" onclick="Changed()" <?php if ($ca_land_use_conforming == "A") echo "checked ";?>/>(n/a)
      </td>
    </tr>
    <tr id="land3">
        <td>&nbsp;</td>
        <td colspan="2">Do zoning regulations prohibit rebuilding in the event of partial or total destruction?</td>
        <td colspan="1">
             <input type="radio" name="ca_land_use_no_rebuild" id="ca_land_use_no_rebuild" value="Y" onclick="Changed()" <?php if ($ca_land_use_no_rebuild == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_land_use_no_rebuild" id="ca_land_use_no_rebuild" value="N" onclick="Changed()" <?php if ($ca_land_use_no_rebuild == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_land_use_no_rebuild" id="ca_land_use_no_rebuild" value="U" onclick="Changed()" <?php if ($ca_land_use_no_rebuild == "U") echo "checked ";?>/>(Unknown)
             <input type="radio" name="ca_land_use_no_rebuild" id="ca_land_use_no_rebuild" value="A" onclick="Changed()" <?php if ($ca_land_use_no_rebuild == "A") echo "checked ";?>/>(n/a)
        </td>
    </tr>
    <tr id="land4">
        <td>&nbsp;</td>
        <td colspan="2">
        	Is the association subject to Inclusionary Zoning, e.g. Affordable Housing Mandate?
        </td>
        <td colspan="1">
             <input type="radio" name="ca_land_use_inclusionary" id="ca_land_use_inclusionary" value="Y" onclick="Changed()" <?php if ($ca_land_use_inclusionary == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_land_use_inclusionary" id="ca_land_use_inclusionary" value="N" onclick="Changed()" <?php if ($ca_land_use_inclusionary == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_land_use_inclusionary" id="ca_land_use_inclusionary" value="U" onclick="Changed()" <?php if ($ca_land_use_inclusionary == "U") echo "checked ";?>/>(Unknown)
             <input type="radio" name="ca_land_use_inclusionary" id="ca_land_use_inclusionary" value="A" onclick="Changed()" <?php if ($ca_land_use_inclusionary == "A") echo "checked ";?>/>(n/a)
        </td>
    </tr>
    <tr id="land5">
        <td>&nbsp;</td>
        <td colspan="2">Is any of the association land subject to restrictions that run with the land, e.g. wetlands or cultural monument?</td>
        <td colspan="1">
             <input type="radio" name="ca_land_use_restricted" id="ca_land_use_restricted" value="Y" onclick="ChangedLandRestr()" <?php if ($ca_land_use_restricted == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_land_use_restricted" id="ca_land_use_restricted" value="N" onclick="ChangedLandRestr()" <?php if ($ca_land_use_restricted == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_land_use_restricted" id="ca_land_use_restricted" value="U" onclick="ChangedLandRestr()" <?php if ($ca_land_use_restricted == "U") echo "checked ";?>/>(Unknown)
             <input type="radio" name="ca_land_use_restricted" id="ca_land_use_restricted" value="A" onclick="ChangedLandRestr()" <?php if ($ca_land_use_restricted == "A") echo "checked ";?>/>(n/a)
        </td>
    </tr>
    <tr id="land6">
        <td colspan="2">&nbsp;</td>
        <td colspan="1" style="width: 450px">If so, please describe.<br><a id="conststatus"></a></td>
        <td colspan="1"><textarea name="ca_land_use_restrictions" id="ca_land_use_restrictions" 
        	rows="3" cols="50" onchange="Changed()"><?php echo $ca_land_use_restrictions;?></textarea>
        </td>
    </tr>

    <tr>
    	<th id="bldgsTitle" colspan="4" style="padding-top:5px; padding-bottom:5px">
    		Buildings &amp; Construction
    	</th>
    </tr>
    <tr id="bldgsRow1">
        <td>&nbsp;</td>
        <td colspan="2" style="vertical-align:top; padding-top:2px; padding-bottom:2px">
        	Number of unit-containing buildings for which the association is responsible<br>for maintenance 
			and insurance:
        </td>
        <td style="vertical-align:middle; padding-top:2px; padding-bottom:2px; vertical-align:top">
        	<input type="text" name="ca_const_bldgs_qty" id="ca_const_bldgs_qty" size="4" 
        	onchange="ChangedBldgs()" value="<?php echo number_format(intval($ca_const_bldgs_qty));?>" />
        	<span class="smallnote" style="padding-left:20px">
        		If typical single-family detached HOA enter zero.
        	</span>
        </td>
    </tr>
    <tr id="bldgsRow2">
        <td>&nbsp;</td>
        <td colspan="2" style="padding-top:5px; vertical-align:top">
        	Type(s) of building(s):<br>
        	<span class="smallnote">Check all that apply.</span>
        </td>
        <td style="padding-top:5px">       
			<?php CheckboxTable("lu_bldg_height", $ca_const_bldgs_height, "BldgHeight", 2, true);	?>
        </td>
    </tr>
    <tr id="bldgsRow3">
        <td>&nbsp;</td>
        <td colspan="2" style="padding-top:10px">Number of stories in tallest building:</td>
        <td style="padding-top:10px">
        	<input type="text" name="ca_const_bldgs_max_stories" id="ca_const_bldgs_max_stories" size="4" 
        	onchange="Changed()" value="<?php echo $ca_const_bldgs_max_stories;?>" />
        </td>
    </tr>

    <tr id="bldgsRow4a">
        <td>&nbsp;</td>
        <td colspan="2" style="padding-top:10px">
        	Commercial square footage in building(s) that is <b>NOT</b> part of the association:<br>
        </td>
        <td rowspan="2" style="padding-top:10px; vertical-align:top">
        	<input type="text" name="ca_const_bldgs_sq_ft_not_HOA" id="ca_const_bldgs_sq_ft_not_HOA" size="8" 
        	onchange="Changed()" value="<?php echo $ca_const_bldgs_sq_ft_not_HOA;?>" />
        </td>
    </tr>
    <tr id="bldgsRow4b">
        <td>&nbsp;</td>
        <td colspan="2" class="smallnote" style="padding-left:15px">
        	Include above and below grade space used for commercial purposes, such as public parking facilities, retail space, apartments, commercial offices and so on.
        </td>
        <td>&nbsp;</td>
    </tr>
    
    <tr id="bldgsRow5">
      	<td>&nbsp;</td>
        <td colspan="2" style="padding-top:5px; padding-bottom:5px">Were the buildings New Construction or a Conversion from other use?</td>
        <td style="padding-top:5px; padding-bottom:5px">
          	<input type="radio" name="ca_const_type" id="ca_const_type" value="N" onclick="ChangedConstType()" 
          		<?php if ($ca_const_type == "N") echo "checked ";?>/>New Construction&nbsp;&nbsp; 
            <input type="radio" name="ca_const_type" id="ca_const_type" value="C" onclick="ChangedConstType()" 
            	<?php if ($ca_const_type == "C") echo "checked ";?>/>Conversion&nbsp;&nbsp; 
            <input type="radio" name="ca_const_type" id="ca_const_type" value="A" onclick="ChangedConstType()" 
            	<?php if ($ca_const_type == "A") echo "checked ";?>/>(n/a)
        </td>
    </tr>
    <tr id="convRow1">
        <td colspan="2">&nbsp;</td>
        <td colspan="1">
        	What was the previous use of the structure?
        	<span class="smallnote" style="padding-left:20px">
        		Apartments, Textile Mill, Warehouse, etc.
        	</span>
        </td>
        <td colspan="1"><input type="text" name="ca_const_previous_use" id="ca_const_previous_use" size="22" 
        	onchange="Changed()" value="<?php echo $ca_const_previous_use;?>" />
        </td>
    </tr>

    <tr id="convRow2">
        <td colspan="2">&nbsp;</td>
        <td colspan="1" style="width: 450px">Year structure was originally built:</td>
        <td colspan="1">
        	<input type="text" name="ca_const_year_built" id="ca_const_year_built" size="4"
        		onchange="ChangedYear('ca_const_year_built', 'past')" 
        		value="<?php echo $ca_const_year_built;?>" />
        </td>
    </tr>
    <tr id="convRow3">
        <td colspan="2">&nbsp;</td>
        <td colspan="1" style="width: 450px">Year conversion from other use began:</td>
        <td colspan="1">
        	<input type="text" name="ca_const_year_converted" 
        		id="ca_const_year_converted" size="4" 
        		onchange="ChangedConvertedDate()" 
        		value="<?php echo $ca_const_year_converted;?>" />
        </td>
    </tr>
    <tr id="convRow4">
        <td colspan="2">&nbsp;</td>
        <td colspan="1" style="padding-bottom: 6px; width: 450px;">Was substantial (&quot;gut&quot;) rehab performed?</td>
        <td colspan="1" style="padding-bottom: 6px">
             <input type="radio" name="ca_const_substantial_rehab" id="ca_const_substantial_rehab" value="Y" onclick="Changed()" <?php if ($ca_const_substantial_rehab == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_const_substantial_rehab" id="ca_const_substantial_rehab" value="N" onclick="Changed()" <?php if ($ca_const_substantial_rehab == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_const_substantial_rehab" id="ca_const_substantial_rehab" value="A" onclick="Changed()" <?php if ($ca_const_substantial_rehab == "A") echo "checked ";?>/>(n/a)
        </td>
    </tr>
 
    <tr id="convRow5">
        <td colspan="2">&nbsp;</td>
        <td colspan="1" style="padding-bottom: 6px; width: 450px;">Does a report from a licensed engineer indicate that the project is structurally sound, and that the condition and remaining useful life of the project's major components are sufficient?</td>
        <td colspan="1" style="padding-bottom: 6px">
             <input type="radio" name="ca_const_engineers_report" id="ca_const_engineers_report" 
             	value="Y" onclick="Changed()" <?php 
             	if ($ca_const_engineers_report == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_const_engineers_report" id="ca_const_engineers_report"
             	value="N" onclick="Changed()" <?php 
             	if ($ca_const_engineers_report == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_const_engineers_report" id="ca_const_engineers_report"
             	value="U" onclick="Changed()" <?php 
             	if ($ca_const_engineers_report == "U") echo "checked ";?>/>(No report.)
             <input type="radio" name="ca_const_engineers_report" id="ca_const_engineers_report" 
             	value="A" onclick="Changed()" <?php 
             	if ($ca_const_engineers_report == "A") echo "checked ";?>/>(n/a)
        </td>
    </tr>
    
    <tr id="convRow6">
        <td colspan="2">&nbsp;</td>
        <td colspan="1" style="padding-bottom: 6px; width: 450px;">
        	Are all repairs affecting safety, soundness, and structural integrity complete?
        </td>
        <td colspan="1" style="padding-bottom: 6px">
             <input type="radio" name="ca_const_repairs_complete" id="ca_const_repairs_complete" 
             	value="Y" onclick="Changed()" <?php 
             	if ($ca_const_repairs_complete == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_const_repairs_complete" id="ca_const_repairs_complete"
             	value="N" onclick="Changed()" <?php 
             	if ($ca_const_repairs_complete == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_const_repairs_complete" id="ca_const_repairs_complete"
             	value="U" onclick="Changed()" <?php 
             	if ($ca_const_repairs_complete == "U") echo "checked ";?>/>(No representation.)  
             <input type="radio" name="ca_const_repairs_complete" id="ca_const_repairs_complete" 
             	value="A" onclick="Changed()" <?php 
             	if ($ca_const_repairs_complete == "A") echo "checked ";?>/>(n/a)
        </td>
    </tr>
    
	<tr id="ConstBeganRow">
        <td>&nbsp;</td><?php
        	if ($ca_type == "L") {
        		$txt1 = "Year LPA was established.";
        	} else {
        		$txt1 = "Year construction began on this association.";
        	} ?>
        <td colspan="2" style="padding-top:5px">
        	<?php echo $txt1;?>
        </td>
        <td style="padding-top:5px">
        	<input type="text" name="ca_const_started" id="ca_const_started" size="16" value="<?php echo $ca_const_started;?>" onchange="ChangedConstStarted()" />
        	<span id="startukn" style="font-size:80%; padding-left:20px; vertical-align:middle">
        		<a href="javascript:ChangedConstStartedUknCk()">Unknown</a>
        	</span>
        </td>
    </tr>
    <tr id="ConstFinishedRow">
        <td>&nbsp;</td><?php
        	if ($ca_type == "L") {
        		$txt1 = "Year fully operational.";
        		$txt2 = "<br>If not yet fully operational, click that link.";
        	} elseif ($ca_const_type == "C") {
        		$txt1 = "Year conversion completed.";
        		$txt2 = "<br>If any homes, common areas or phases are incomplete, click that link.";
        	} else {
        		$txt1 = "Year project completed.";
        		$txt2 = "<br>If any homes, common areas or phases are incomplete, click that link.";
        	} ?>
        <td colspan="2"><?php echo $txt1;?>
        	<span id="not_complete_msg"class="adiblue" style="font-size:80%; padding-left:15px">
        		<b><i><?php echo $txt2;?></i></b>	
        	</span>  
        </td>
        <td style="vertical-align:middle">
        	<input type="text" name="ca_const_finished" id="ca_const_finished" size="16"
        		onchange="ChangedConstFinished()" value="<?php echo $ca_const_finished;?>" />
        	<span id="constnot" style="font-size:80%; padding-left:20px; vertical-align:middle">
        		<a href="javascript:ChangedConstFinishedNotCk()">Not Yet Completed</a>
        	</span>
        </td>
    </tr>
    <tr id="const_future_row">
        <td colspan="2">&nbsp;</td>
        <td>In what year is completion expected?</td>
        <td>
        	<input type="text" name="ca_const_finished_future" id="ca_const_finished_future" 
        		size="16" onchange="ChangedConstFinishedFuture()" 
        		value="<?php echo $ca_const_finished_future;?>" />
        	<span id="contdev" style="font-size:80%; padding-left:20px; vertical-align:middle">
        		<a href="javascript:ChangedConstFinishedFutureUknCk()">Contact Developer</a>
        	</span>
        </td>
    </tr>
    
    <tr id="const_lien_row">
        <td>&nbsp;</td>
        <td colspan="2">Do all liens and taxes attach only to the units and not to the association as a whole?</td>
        <td>
             <input type="radio" name="ca_legal_lien_construction" id="ca_legal_lien_construction" value="Y" onclick="Changed()" <?php if ($ca_legal_lien_construction == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_legal_lien_construction" id="ca_legal_lien_construction" value="N" onclick="Changed()" <?php if ($ca_legal_lien_construction == "N") echo "checked ";?>/>No
             <input type="radio" name="ca_legal_lien_construction" id="ca_legal_lien_construction" value="A" onclick="Changed()" <?php if ($ca_legal_lien_construction == "A") echo "checked ";?>/>(Not still under construction.)
        </td>
    </tr>
    
    <tr id="bldgsRow6">
        <td>&nbsp;</td>
        <td colspan="2" style="padding-top:5px">Is the <u>entire association</u> a single 2-4 unit building?&nbsp;</td>
        <td style="padding-top:5px">
             <input type="radio" name="ca_const_bldgs_2to4" id="ca_const_bldgs_2to4" value="Y" onclick="Changed2to4()" <?php if ($ca_const_bldgs_2to4 == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_const_bldgs_2to4" id="ca_const_bldgs_2to4" value="N" onclick="Changed2to4()" <?php if ($ca_const_bldgs_2to4 == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_const_bldgs_2to4" id="ca_const_bldgs_2to4" value="A" onclick="Changed2to4()" <?php if ($ca_const_bldgs_2to4 == "A") echo "checked ";?>/>(n/a)
        </td>
    </tr>
    
    <tr id="bldgsRow7">
        <td>&nbsp;</td>
        <td colspan="2" style="padding-top:5px">Are the homes/units Attached, Detached or a mix of Both?</td>
        <td style="padding-top:5px">
             <input type="radio" name="ca_const_bldgs_attached" id="ca_const_bldgs_attached" value="A" onclick="ChangedBldgs()" 
             	<?php if ($ca_const_bldgs_attached == "A") echo "checked ";?>/>Attached&nbsp;&nbsp;
             <input type="radio" name="ca_const_bldgs_attached" id="ca_const_bldgs_attached" value="D" onclick="ChangedBldgs()" 
             	<?php if ($ca_const_bldgs_attached == "D") echo "checked ";?>/>Detached&nbsp;&nbsp;  
             <input type="radio" name="ca_const_bldgs_attached" id="ca_const_bldgs_attached" value="B" onclick="ChangedBldgs()" 
             	<?php if ($ca_const_bldgs_attached == "B") echo "checked ";?>/>Both&nbsp;&nbsp;
             <input type="radio" name="ca_const_bldgs_attached" id="ca_const_bldgs_attached" value="N" onclick="ChangedBldgs()" 
             	<?php if ($ca_const_bldgs_attached == "N") echo "checked ";?>/>(n/a)  
      </td>
    </tr>
    <tr id="bldgsRow8">
        <td>&nbsp;</td>
        <td colspan="2">Does the association contain any residential homes/units that are 400 sq. ft. or less in size?</td>
        <td colspan="1">
             <input type="radio" name="ca_const_400_or_less" id="ca_const_400_or_less" value="Y" onclick="Changed()" <?php if ($ca_const_400_or_less == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_const_400_or_less" id="ca_const_400_or_less" value="N" onclick="Changed()" <?php if ($ca_const_400_or_less == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_const_400_or_less" id="ca_const_400_or_less" value="A" onclick="Changed()" <?php if ($ca_const_400_or_less == "A") echo "checked ";?>/>(n/a)
        </td>
    </tr>
    <tr id="bldgsRow9">
        <td><a id="phasinginfo"></a></td>
        <td colspan="2">Can an owner have a single deed evidencing ownership of more than one dwelling unit?</td>
        <td colspan="1">
             <input type="radio" name="ca_const_multi_unit_deed" id="ca_const_multi_unit_deed" value="Y" onclick="Changed()" <?php if ($ca_const_multi_unit_deed == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_const_multi_unit_deed" id="ca_const_multi_unit_deed" value="N" onclick="Changed()" <?php if ($ca_const_multi_unit_deed == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_const_multi_unit_deed" id="ca_const_multi_unit_deed" value="A" onclick="Changed()" <?php if ($ca_const_multi_unit_deed == "A") echo "checked ";?>/>(n/a)
        </td>
    </tr>

    <th colspan="4">Deferred Maintenance</th>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="padding-right:20px">
        	Does this association have deferred maintenance?
        </td>
		<td>
			<input type="radio" name="ca_deferred_maint" id="ca_deferred_maint" 
             	value="Y" onclick="ChangedDeferred()" 
             	<?php if ($ca_deferred_maint == "Y") echo "checked ";?>/>Yes  
            <input type="radio" name="ca_deferred_maint" id="ca_deferred_maint" 
             	value="N" onclick="ChangedDeferred()" 
             	<?php if ($ca_deferred_maint == "N") echo "checked ";?>/>No
		</td>
	</tr>
    <tr id="defmaint">
        <td>&nbsp;</td>
        <td colspan="2" style="padding-left:20px;padding-right:20px">
        	If so, describe:
        </td>
		<td colspan="1">
			<textarea name="ca_deferred_maint_text" id="ca_deferred_maint_text" 
				rows="3" cols="50" onchange="Changed()"><?php echo $ca_deferred_maint_text;?></textarea>
		</td>
	</tr>
	
    <th colspan="4">Phasing</th>
    <tr id="phasingMsg" style="display:none">
        <td>&nbsp;</td>
    	<td colspan="3" class="adiblue" style="padding-top:5px; font-size:90%">
    		<b><i>As this is a Landscape Management Association, phasing does not apply.</i></b>
    	</td>
    </tr>
    <tr id="phasing0">
        <td>&nbsp;</td>
        <td colspan="2" style="padding-right:20px">
        	Was this association ever legally phased?
        </td>
        <td id="origphasing">
			<input type="radio" name="ca_const_phasing_legal" id="ca_const_phasing_legal" 
             	value="Y" onclick="ChangedPhasingLegal()" 
             	<?php if ($ca_const_phasing_legal == "Y") echo "checked ";?>/>Yes  
            <input type="radio" name="ca_const_phasing_legal" id="ca_const_phasing_legal" 
             	value="N" onclick="ChangedPhasingLegal()" 
             	<?php if ($ca_const_phasing_legal == "N") echo "checked ";?>/>No
            <span id="legal_ukn">  
	           	<input type="radio" name="ca_const_phasing_legal" id="ca_const_phasing_legal" 
	             	value="U" onclick="ChangedPhasingLegal()" 
	             	<?php if ($ca_const_phasing_legal == "U") echo "checked ";?>/>(Unknown)
	        </span>
        </td>
    </tr>
        
    <tr id="phasing1">
        <td>&nbsp;</td>
        <td colspan="2" style="padding-right:20px">
        	Is the project <b><i>still</i></b> subject to phasing, annexations, or add-ons?
        </td>
        <td>
             <input type="radio" name="ca_const_phasing_type" id="ca_const_phasing_type" value="Y" 
             	onclick="ChangedPhasing()" <?php if ($ca_const_phasing_type == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_const_phasing_type" id="ca_const_phasing_type" value="N" 
             	onclick="ChangedPhasing()" <?php if ($ca_const_phasing_type == "N") echo "checked ";?>/>No
             <input type="radio" name="ca_const_phasing_type" id="ca_const_phasing_type" value="C" 
             	onclick="ChangedPhasing()" <?php 
             	if ($ca_const_phasing_type == "C") echo "checked ";?>/>(Contact developer.)
        </td>
    </tr>
    
    <tr id="phasing2">
        <td colspan="2">&nbsp;</td>
        <td>Total phases planned:</td>
        <td>
        	<input type="text" name="ca_const_phasing_num" id="ca_const_phasing_num" 
        		size="2" onchange="ChangedPhasesNum()" 
            	style="text-align:center" value="<?php echo $ca_const_phasing_num;?>" />
        </td>
    </tr>
    <tr id="phasing3">
        <td colspan="2">&nbsp;</td>
        <td>Phases completed to date:</td>
        <td>
        	<input type="text" name="ca_const_phasing_cmpltd" id="ca_const_phasing_cmpltd" size="2" 
            	style="text-align:center" onchange="ChangedPhasesCompleted()" 
            	value="<?php echo $ca_const_phasing_cmpltd;?>" />
        </td>
    </tr>
    <tr id="phasing4">
        <td colspan="2"><a id="devcontrol"></a></td>
        <td id="phasesTxt" style="width: 450px;line-height:150%">Phasing Notes:</td>
        <td>
        	<textarea name="ca_const_phasing_text" id="ca_const_phasing_text" rows="3" cols="50" 
        		onchange="Changed()"><?php echo $ca_const_phasing_text;?></textarea>
        </td>
    </tr>
    
    <tr>
    	<th colspan="3">Developer &amp; Control</th>
    	<td id="devukn" style="font-size:80%; vertical-align:bottom">
			<a href="javascript:DeveloperUnknown()"><b><i>Click to enter (unknown) for blank fields.</i></b></a>
    	</td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="padding-right:20px">
        	Developer's name:
		</td>
        <td>
			<input type="text" name="ca_const_developer_name" id="ca_const_developer_name" size="36"
				onchange="ChangedDeveloper()" value="<?php echo $ca_const_developer_name;?>" />
		</td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">
        	Developer's phone number:
        </td>
        <td>
			<input type="text" name="ca_const_developer_phone" id="ca_const_developer_phone" size="12"
				onchange="ChangedDevPhone()" value="<?php echo $ca_const_developer_phone;?>" />
		</td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="padding-bottom:10px">
        	Developer's email address:
        </td>
        <td style="padding-bottom:10px">
			<input type="text" name="ca_const_developer_email" id="ca_const_developer_email" size="36"
				onchange="ChangedDevEmail()" value="<?php echo $ca_const_developer_email;?>" />
		</td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Has control of the association been turned over to the owners?</td>
        <td colspan="1">
             <input type="radio" name="ca_control_turned_over" id="ca_control_turned_over" value="Y" 
             	onclick="ChangedTurnover()" <?php if ($ca_control_turned_over == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_control_turned_over" id="ca_control_turned_over" value="N" 
             	onclick="ChangedTurnover()" <?php if ($ca_control_turned_over == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2" id="turnoverMsg">
        	Date of turnover:
        </td>
        <td colspan="1">Month&nbsp;
        	<select name="ca_control_turnover_month" id="ca_control_turnover_month" onchange="Changed()">
    	<?php 
				if ($ca_control_turnover_month == '') echo '<option value="" selected="selected">Select</option>';
				$ary = array("???", "Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec");
				if ($ca_control_turned_over == 'U') $ary[] = "(unknown)";
				OptionsFromArray($ary, $ca_control_turnover_month);	
		?>
        	</select>&nbsp;&nbsp;Year
            <select name="ca_control_turnover_year" id="ca_control_turnover_year" 
            	onchange="Changed()" ><?php
            	$max = date('Y', time());
            	$max = $max + 10;
				$ary = array("????");
				for ($x = $max; $x >= 1945; $x--) {
					$ary[] = $x;
				}
				OptionsFromArray($ary, $ca_control_turnover_year); ?>
            </select>
		</td>
    </tr>
    <tr id="mstrControl">
        <td>&nbsp;</td>
        <td colspan="2">Has control of the master association been turned over to the owners?</td>
        <td colspan="1">
             <input type="radio" name="ca_control_master" id="ca_control_master" value="Y" onclick="Changed()" <?php if ($ca_control_master == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_control_master" id="ca_control_master" value="N" onclick="Changed()" <?php if ($ca_control_master == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_control_master" id="ca_control_master" value="A" onclick="Changed()" <?php if ($ca_control_master == "A") echo "checked ";?>/>(n/a)
        </td>
    </tr>
    <tr>
        <td style="height: 24px"></td>
        <td colspan="2" style="height: 24px">
        	Does the developer retain any ownership in the association?<?php
        	if ($ca_type != "L" && $ca_units_planned > $ca_units_conveyed) { 
        		echo '<br>';?>
        		<span class="smallnote" style="padding-left:15px">
        			<br>Do not consider unconveyed units when answering.
        		</span><?php
        	} ?>
        </td>
        <td style="height: 24px">
             <input type="radio" name="ca_control_ownership_retained" id="ca_control_ownership_retained" 
             	value="Y" onclick="ChangedOwnershipRetained()" 
             	<?php if ($ca_control_ownership_retained == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_control_ownership_retained" id="ca_control_ownership_retained" 
             	value="N" onclick="ChangedOwnershipRetained()" 
             	<?php if ($ca_control_ownership_retained == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr id="devretainedrow">
        <td colspan="2">&nbsp;</td>
        <td>
        	Please explain what ownership is retained:
        </td>
        <td>
        	<textarea name="ca_control_ownership_retained_text" id="ca_control_ownership_retained_text" rows="3" cols="50"
        		onchange="Changed()"><?php echo $ca_control_ownership_retained_text;?></textarea>
        </td>
    </tr>
    <tr>
        <td colspan="4" style="padding-top:20px"><?php
        	if (GoodDate($ca_last_update)) { ?>
        		<span class="adiblue"><b><i>The information on this page was last updated&nbsp;
				<?php echo date('Y-m-d H:i', strtotime($ca_last_update));?>.</i></b></span><?php
			} else { ?>
				<span class="warning">The information on this page has not been reviewed!</span><?php
			} ?>
        </td>
    </tr>
</table>

<p id="verified" style="margin-top:10px; font-weight:bold; font-size:105%; text-align:center">
      	<input type="checkbox" name="ckReviewed" id="ckReviewed"
      		onclick="SubmitIt('reviewed')">&nbsp;
      	I have reviewed the settings on this page and they are correct.
</p>

<table style="width:99%; border-style:none; margin-top:25px; margin-bottom:10px">
	<tr>
		<td style="width:25%; text-align:center">
			<input type="button" name="cmdPrev" id="cmdPrev" value="&larr; Previous" 
				onclick="Cancelled('previous')" />
		</td>
		<td style="width:25%; text-align:center">
			<input type="button" name="cmdSave" id="cmdSave" value="Save" 
		    	onclick="SubmitIt('save')" />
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
<p id="changeslist" style="text-align:left"></p>

<script type="text/javascript">

/* INITIALIZE CONTROLS
	If user is not allowed to edit, all controls are set "readOnly" but none of them
	are disabled.  This prevents having to watch changing values during the enabling/
	disabling process or setting values that should be changed based on other values.
*/

	var allowEdits = "<?php echo $canEdit;?>";
	ctlChanged = false;		// this is defined in adiInclude.js
	var dfltTxt = '';
	var initTxt = '';
	
	if (allowEdits == 'Y') {

	// Land Ownership & Use
		ChangedLandOwnership(true)

	// Buildings
	// ChangedBldgs calls ChangedConstType
	// Both call SetConstructionVisibility()
	
		ChangedBldgs(true);		
	
	// Phasing
		if (RadioGet(document.adiCA4['ca_const_phasing_legal']).length == 0) {
			document.getElementById('legal_ukn').style.display = '';
		} else {
			document.getElementById('legal_ukn').style.display = 'none';
		}
		ChangedPhasingLegal(true);
			
	// Developer info.
		if (document.getElementById('ca_const_developer_name').value == ""
		 || document.getElementById('ca_const_developer_phone').value == ""
		 || document.getElementById('ca_const_developer_email').value == "") {
		 	initTxt += " - You must complete the Developer information.";
		}
		
	// Developer control.
		var val = RadioGet(document.adiCA4["ca_control_turned_over"]);
		if (val == "U") {
			// an old value which is no longer allowed.
			RadioSet(document.adiCA4['ca_control_turned_over'], '');
			ctlChanged = true;
			dfltTxt += " - 'Unknown' is no longer allowed for Developer Control. Blanked.\n";
			val = '';
		}
		if (val.length == 0) {
			initTxt += " - Make a selection for Developer Control.\n";
		}
	
	// Turnover date
		// ukn is no longer allowed. It is replaced by ???.
		mn = document.getElementById('ca_control_turnover_month').value;
		yr = document.getElementById('ca_control_turnover_year').value;
		
		if (mn.length == 0) {
			ctlChanged = true;
			mn.value = "???";
			dfltTxt += " - Turnover month was blank. Set to '???'.\n";			
		}
		if (yr.length == 0 || isNaN(parseInt(yr)) ) {
			initTxt += " - The year of the ";
			if (val == 'N') initTxt += "anticipated ";
			initTxt += "turnover date is required.";
			if (yr.length > 0) {
				ctlChanged = true;
				document.getElementById('ca_control_turnover_year').value = '';
				dfltTxt += " - Turnover year was invalid. Cleared.\n";
			}			
		} else {
			var dte = new Date();
			var yrnow = dte.getFullYear();
			if (val == 'N' && yr < yrnow) {
				initTxt += " - The anticipated turnover date is in the past.\n";
			} else if (val == 'Y' && yr > yrnow) {
				initTxt += " - Control has been turned over but the date is in the future.\n";
			}
		}
				
		var rel = "<?php echo $ca_relationship;?>";
		if (rel == "S") {
			DisableOne(document.adiCA4['ca_control_master'],"A");
		} else {
			if (!(RadioGet(document.adiCA4['ca_control_master']) == "A")) {
				RadioSet(document.adiCA4['ca_control_master'], "A")
				ctlChanged = true;
				dfltTxt += " - Set master association turnover to '(n/a)'.\n";
			}
		}
		
		var val = RadioGet(document.adiCA4['ca_control_ownership_retained']);
		var ctl = document.getElementById('ca_control_ownership_retained_text');
		if (val == "N") {
			if (!(ctl.value == "(n/a)")) {
				ctl.value = "(n/a)";
				ctlChanged = true;
				dfltTxt += " - Set developer retained ownership notes to '(n/a)'.\n";
			}
			document.getElementById('devretainedrow').style.display = "none";
		} else {
			document.getElementById('devretainedrow').style.display = "";
		}
			
		HighlightBlankControls(document.adiCA4);

		// for new phasing field. ID origphasing is the table column
		var pha = RadioGet(document.adiCA4['ca_const_phasing_legal']);
		if (pha > '') document.getElementById('origphasing').style.backgroundColor = "white";
		else document.getElementById('origphasing').style.backgroundColor = "yellow";
		
		// Set buttons 
		var app = "<?php if ($Approving) echo 'Y'; else echo 'N';?>";
		if (app == "Y") {
			document.getElementById('cmdNext').style.display = 'none';
			document.getElementById('cmdPrev').style.display = 'none';
		}			
		document.getElementById('cmdSave').disabled = true;
		document.getElementById('cmdCancel').disabled = true;
		
/*
// For debugging
	if (ctlChanged) var txt = "ctlChanged is true.";
	else var txt = "ctlChanged is false.";
	var val = document.getElementById('saved').value;
	txt += "\nSaved is '" + val + ".";
	alert(txt);
*/
		if (ctlChanged || document.getElementById('saved').value == "N") {
			Changed('initialization');
		}
		
		var firstpass = "<?php if (isset($_POST['action'])) echo 'N'; else echo 'Y';?>";
		if (firstpass == "Y") {
			if (dfltTxt > '') { 
				dfltTxt = "We set the following defaults when loading this page:\n" 
					+ dfltTxt + "\nPlease review the page and save the changes before leaving.";
				alert (dfltTxt);
			} else if (ctlChanged) {
				alert ("We have set some defaults when loading this page.  Please review the page "
					+ "and save the changes before leaving.");
			}
			if (initTxt > '') {
				txt = " following require your attention:\n" + initTxt;
				if (ctlChanged) txt = "In addition, the" + txt;
				else txt = "The" + txt;
				alert(txt);
			}
		}
		
	} else {
		// user not allowed to edit
		// land use visibility
		
		var val = document.getElementById('ca_land_ownership').value;
		var typ = "<?php echo $ca_type;?>";
		var catype = "<?php echo $ca_type;?>";

		if (val == "A") {	// (No land owned or leased.)
			for (x=1; x<7; x++) {
				document.getElementById('land' + x).style.display = "none";
			}	
	
		} else {
			for (x=1; x<7; x++) {
				document.getElementById('land' + x).style.display = "";
			}	
			// if LPA, hide inclusionary zoning line.
			if (typ == "L") document.getElementById('land4').style.display = "none";
			if (!(RadioGet(document.adiCA4['ca_land_restricted']) == 'Y')) {
				document.getElementById('land6').style.display = "none";
			}		
		}
	
		SetConstructionVisibility();

		// Make all controls except buttons readOnly.
		ReadOnlyAllControls(document.adiCA4);
		// Hide Save & Cancel
		document.getElementById('cmdSave').style.display = "none";
		document.getElementById('cmdCancel').style.display = "none";
		// Hide verification line
		document.getElementById('verified').style.display = "none";
		
		// hide links that change settings
		document.getElementById('startukn').style.display = "none";
		document.getElementById('constnot').style.display = "none";
		document.getElementById('contdev').style.display = "none";
		document.getElementById('devukn').style.display = "none";
	
	} // end can't edit
	
// for all users
		
	var typ = "<?php echo $ca_type;?>";
	if (typ == "L") document.getElementById('bldgsTitle').innerHTML = "LPA Dates";
	
	var val = document.getElementById('ca_const_started').value;
	if (!(isNaN(parseInt(val))) || val == "(unknown)") {
		document.getElementById('startukn').style.display = "none";
	}
	var val = document.getElementById('ca_const_finished').value;
	if (val == "(unknown)" || !(isNaN(parseInt(val))) ) {
		document.getElementById("not_complete_msg").style.display = "none";
		document.getElementById("constnot").style.display = "none";
		document.getElementById("const_lien_row").style.display = "";
		document.getElementById("const_future_row").style.display = "none";
	}
	var val = document.getElementById('ca_const_finished_future').value;
	if (!(isNaN(parseInt(val))) || val == "(Contact developer.)") {
		document.getElementById('contdev').style.display = "none";
	}
	if (document.getElementById('ca_const_developer_name').value > ''
	 && document.getElementById('ca_const_developer_phone').value > ''
	 && document.getElementById('ca_const_developer_email').value > '') {
		document.getElementById('devukn').style.display = "none";
	}	
		
	var turned = RadioGet(document.adiCA4['ca_control_turned_over']);
	var ctl = document.getElementById('turnoverMsg');
	if (turned == "Y") {
		ctl.innerHTML = "Date of turnover:";
	} else if (turned == "N") {
		ctl.innerHTML = "Date of anticipated turnover:";
	} else {
		ctl.innerHTML = 'Date of turnover or, if not turned over, anticipated turnover:';
	}
	
	var rel = "<?php echo $ca_relationship;?>";
	if (!(rel == "S")) document.getElementById('mstrControl').style.display = "none";	

	var def = RadioGet(document.adiCA4['ca_deferred_maint']);
	if (def == "N") {
		document.getElementById('ca_deferred_maint_text').style.backgroundColor = "white";
		document.getElementById('defmaint').style.display = "none";
	} else {
		document.getElementById('defmaint').style.display = "";
		if (document.getElementById('ca_deferred_maint_text').value > '') {
			document.getElementById('ca_deferred_maint_text').style.backgroundColor = "white";
		} else {
			document.getElementById('ca_deferred_maint_text').style.backgroundColor = "yellow";
		}
	}
	
	var val = "<?php echo $val;?>";
	if (val > '') alert(val);
	
	var txt = '';
	var actn = document.getElementById("action").value;
	if (actn == "saved") {
		if (initTxt.length > 0) {
			txt = "Your changes have been saved but the following still need your attention:\n" + initTxt;
		} else {
			txt = "Your changes have been saved.";
		}
		alert(txt);
	}
	 
	document.getElementById("action").value = '';
/*
//For debugging
	var usr = <?php echo $uid;?>;
	if (usr == 3) {
		if (dfltTxt > '') {
			alert("dfltTxt has the following:\n" + dfltTxt);
		} else {
			alert("No defaults text.");
		}
		if (initTxt > '') {
			alert("initTxt has the following:\n" + dfltTxt);
		} else {
			alert("No initialization text.");
		}
	}

	txt = '';	
<?php
	foreach($orig_values as $fld => $val) { ?>
		var tst1 = document.getElementById('<?php echo $fld;?>').value;
		var tst2 = "<?php echo $val;?>";
		if (!(tst1 == tst2)) txt += "<?php echo $fld;?> - In: " + tst2 + "  Out: " + tst1 + "<br>";<?php
	}
?>
	if (txt == '') {
		txt = "(No changes.)";
		document.getElementById('saved').value = 'Y';
		document.getElementById('cmdSave').disabled = true;
		document.getElementById('cmdCancel').disabled = true;
	} else {
		txt = "Changes:<br>" + txt;
	}
	if (usr == 3) document.getElementById("changeslist").innerHTML = txt;
	var exclude = ["verytop", "ckReviewed"];
	var ary = FetchControlValues(document.adiCA4, exclude);
	rtn = '';
	for (var i in ary) {
	    rtn = rtn + '<br>' + i + ': ' + ary[i];
	}
	document.getElementById("changeslist").innerHTML = rtn;
*/
			
</script>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>

	