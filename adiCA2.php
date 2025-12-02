<?php
include_once("adiInclude.php");
SessionSet(false, "adiCA2");
SessionTest("CA2");

/*
	08/20/2025 - Added fields ca_rules_ev_charging, ca_rules_ev_charging_text, ca_facilities_pending_sale,
		and ca_facilities_pending_sale_text.
*/

/*
	Navigation is different for this group of pages.  Previous and Next refer to pages in the CAx group.  
	No PagePut is done.	Instead, PageGet is used to return the calling page.
	If CASetup is true, different navigation is shown.
*/	
if (array_search("adiAssnInfo.php", $_SESSION['sn_pages']) !== false) $CASetup = true;
else $CASetup = false;

if (PageGet() == "adiCA2.php") PagePop();
$Approving = PageGet() == "adiApproveOrder.php";

$ut 		= $_SESSION['sn_user_type'];
$assn		= $_SESSION['sn_assn'];
$canEdit	= $_SESSION['sn_can_edit'];

if (isset($_SESSION['sn_assn_new'])) $newCA	= $_SESSION['sn_assn_new'];
else $newCA  = 'N';

$err = '';
$lnk = '';
$val = '';
$assnname	= '';
$assncode	= '';
$cam		= 0;
$camname	= '';

$conn = ConnectDB();

$action = NullPost('action');
$saved  = NullPost('saved', 'Y');

if ($action <> 'reload' && isset($_POST['ca_id'])) {	// Load fields from form.
	$ca_id 					= NullPost('ca_id');
	$ca_last_update 		= NullPost('ca_last_update');
	$ca_clients_id			= NullPost('ca_clients_id');
	
	$ca_facilities_list 	= NullPost('ca_facilities_list');
	$ca_facilities_other 	= NullPost('ca_facilities_other');
	$ca_facilities_complete = NullPost('ca_facilities_complete');
	$ca_facilities_incomplete_note = NullPost('ca_facilities_incomplete_note');
	$ca_facilities_bond 	= NullPost('ca_facilities_bond');
	$ca_facilities_ownership		= NullPost('ca_facilities_ownership');
	$ca_facilities_pending_sale		= NullPost('ca_facilities_pending_sale');
	$ca_facilities_pending_sale_text= NullPost('ca_facilities_pending_sale_text');
	$ca_facilities_sole_use = NullPost('ca_facilities_sole_use');
	$ca_facilities_sole_use_note = NullPost('ca_facilities_sole_use_note');
	$ca_facilities_required = NullPost('ca_facilities_required');
	$ca_facilities_security = NullPost('ca_facilities_security');
	$ca_maintenance_provided= NullPost('ca_maintenance_provided', "Common Areas");
	$ca_parking_types 		= NullPost('ca_parking_types');
	
	$ca_parking_spaces_total= NullPost('ca_parking_spaces_total');
	$ca_parking_spaces_owner= NullPost('ca_parking_spaces_owner');
	$ca_parking_spaces_guest= NullPost('ca_parking_spaces_guest');
	
	$ca_parking_spaces_unknown = CheckBoxPost('ca_parking_spaces_unknown');
	$ca_parking_fee			= NullPost('ca_parking_fee');
	$ca_parking_attached 	= NullPost('ca_parking_attached');
	$ca_parking_ownership 	= NullPost('ca_parking_ownership');
	$ca_parking_assigned 	= NullPost('ca_parking_assigned');
	$ca_parking_restrictions= NullPost('ca_parking_restrictions');
	$ca_utilities_included 	= NullPost('ca_utilities_included');
	$ca_utilities_common 	= NullPost('ca_utilities_common');
	$ca_utilities_gas 		= NullPost('ca_utilities_gas');
	$ca_utilities_electricity = NullPost('ca_utilities_electricity');
	$ca_utilities_water 	= NullPost('ca_utilities_water');
	$ca_rules_restrictions 	= NullPost('ca_rules_restrictions');
	$ca_rules_changes_ext 	= NullPost('ca_rules_changes_ext');
	$ca_rules_changes_int 	= NullPost('ca_rules_changes_int');
	$ca_rules_ev_charging	= NullPost('ca_rules_ev_charging');
	$ca_rules_ev_charging_text	= NullPost('ca_rules_ev_charging_text');
	$ca_rules_application 	= NullPost('ca_rules_application');
	$ca_rules_refusal 		= NullPost('ca_rules_refusal');
	$ca_rules_lien_asmts 	= NullPost('ca_rules_lien_asmts');
	$ca_rules_foreclose 	= NullPost('ca_rules_foreclose');
	$ca_rules_grievance_method = NullPost('ca_rules_grievance_method');
	
	$ca_rental_rules		= NullPost('ca_rental_rules');
	$ca_rental_prohibited 	= NullPost('ca_rental_prohibited');
	$ca_rental_application 	= NullPost('ca_rental_application');
	$ca_rental_daily 		= NullPost('ca_rental_daily');
	$ca_rental_weekly 		= NullPost('ca_rental_weekly');
	$ca_rental_limited_num 	= NullPost('ca_rental_limited_num');
	$ca_rental_limited_owner= NullPost('ca_rental_limited_owner');
	$ca_rental_changes		= NullPost('ca_rental_changes');
	$ca_rental_notes		= NullPost('ca_rental_notes');
	$ca_rental_services_provided = NullPost('ca_rental_services_provided');
	$ca_rental_required 	= NullPost('ca_rental_required');
	$ca_rental_desk 		= NullPost('ca_rental_desk');
	$ca_rental_pool 		= NullPost('ca_rental_pool');
	$ca_rental_pool_mandatory 	= NullPost('ca_rental_pool_mandatory');
	$ca_rental_pool_number 		= NullPost('ca_rental_pool_number');

	$ca_type = NullPost('ca_type');
	
} else {
	$action = '';
	$sql = "SELECT * FROM ca2 "
		 . "WHERE ca_id = " . $assn;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Error retrieving association data:<br>" . mysqli_error($conn) . '<br>'
					. $sql;
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		$saved = 'Y';
		if (!strlen($ca_parking_spaces_total) > 0) $ca_parking_spaces_total = '';
		if (!strlen($ca_parking_spaces_owner) > 0) $ca_parking_spaces_owner = '';
		if (!strlen($ca_parking_spaces_guest) > 0) $ca_parking_spaces_guest = '';
		if ($ca_facilities_complete == "Y" && !$ca_facilities_incomplete_note > '') {
			$ca_facilities_incomplete_note = "(n/a)";
		}
		if ($ca_rental_changes == 'U') $ca_rental_changes = '';
		if ($ca_rental_limited_num == 'U') $ca_rental_limited_num = '';
		if ($ca_rental_limited_owner == 'U') $ca_rental_limited_owner = '';		
	}
}

if ($err == '') {
	$txt = '';
	$a = explode("\n", $ca_utilities_common);
	for ($x=0; $x < count($a); $x++) {
		$txt .= ucfirst(strtolower($a[$x])) . "\n";
	}
	$ca_utilities_common = substr($txt, 0, strlen($txt) -1);
}

if ($err == '') {
	$sql = "SELECT ca_name, ca_clients_id, ca_type, ca_active, ca_relationship, ca_state, "
		.  "cam_id, cam_name, cam_alias, cam_auto_deliver_days, ca_const_finished "
		 . "FROM ca1 "
		 . "LEFT JOIN cam ON ca_cam = cam_id "
		 . "LEFT JOIN ca4 ON ca1.ca_id = ca4.ca_id "
		 . "WHERE ca1.ca_id = " . $assn;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) $err = "Error retrieving association data:<br>" . mysqli_error($conn) . '<br>'
					. $sql;
	else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		$assncode	= $ca_clients_id;
		$cam		= $cam_id;
	}
}

if ($err == '' && ($action == 'save' || $action == 'reviewed')) {
// validate data
	// error messages are presented by section versus individually.
	$t1 = strtolower($ca_facilities_list);
	$t2 = strtolower($ca_facilities_other);
	$t3 = strtolower($ca_maintenance_provided);	
	$t4 = strtolower($ca_facilities_incomplete_note);
	$t5 = strtolower($ca_facilities_sole_use_note);
	
	if ($ca_facilities_list > '' && $ca_facilities_complete > '' && $ca_facilities_bond > '' 
	&&  $ca_facilities_ownership > '' && $ca_facilities_sole_use > '' && $ca_facilities_required > ''
	&&  $ca_maintenance_provided > '' && $ca_facilities_incomplete_note > '') {
		
		if (strpos($t4, "n/a") !== false) {
			$ca_facilities_incomplete_note = "(n/a)";
		}
		if ($ca_facilities_sole_use == "N") {
			if (!$ca_facilities_sole_use_note > '' || $ca_facilities_sole_use_note == "(n/a)") {
				$val .= " - Please describe why the members do not have sole use of the facilities.\\n";
			}
		}
		if (strpos($t1, "none") !== false) {
			$ca_facilities_other = "(none)";
			 
		} else {
			if ($ca_facilities_complete == "N") {
				if (!$ca_facilities_incomplete_note > '' || $ca_facilities_incomplete_note == "(n/a)") {
					$ca_facilities_incomplete_note = '';
					$val .= " - Please describe which facilities are incomplete.\\n";
				}
			}
			
			if (strpos($t1, "other") !== false) {
				if (strlen($t2) == 0 || strpos($t2, "n/a") !== false || strpos($t2, "none") !== false) {
					$val .= " - Please enter a description of the Other facilities.\\n";
				}
			}
		}
	} else {
		$val .= " - All Facilities & Maintenance fields must be completed.\\n";
		$txt = '';
		if (!$ca_facilities_list > '') $txt .= "facilities list  ";
		if (!$ca_facilities_complete > '') $txt .= "facilities complete  ";
		if (!$ca_facilities_bond > '') $txt .= "facilities bond  ";
		if (!$ca_facilities_ownership > '') $txt .= "facilities ownership  ";
		if (!$ca_facilities_sole_use > '') $txt .= "facilities sole use  ";
		if (!$ca_facilities_required > '') $txt .= "facilities required  ";
		if (!$ca_maintenance_provided > '') $txt .= "maintenance provided  ";
		if (!$ca_facilities_incomplete_note > '') $txt .= "incomplete note";
		if ($txt > '') $val .= "   (Check " . trim($txt) . ")\\n";
	}
	
	if (!($ca_facilities_security > '') || !($ca_utilities_included > '') 
	 || !($ca_utilities_electricity > '') || !($ca_utilities_gas > '') 
	 || !($ca_utilities_water > '') || !($ca_maintenance_provided > '') )
		$val .= " - All Services & Utilities fields must be completed.\\n";
		
	
	if (!($ca_parking_types > '') ||  !($ca_parking_assigned > '') || !($ca_parking_attached > '') || 
	    !($ca_parking_ownership > '') || !($ca_parking_restrictions > '') || !($ca_parking_fee > '')) {
		$val .= " - All Parking fields must be completed.\\n";
			
	} elseif ($ca_parking_types == "(None)" || $ca_parking_types == "(n/a)" || $ca_parking_spaces_unknown == "Y") {
		// just blank values
		$ca_parking_spaces_total = '';
		$ca_parking_spaces_owner = '';
		$ca_parking_spaces_guest = '';
	} else {
		// test the values
		$ca_parking_spaces_total = intval('' . $ca_parking_spaces_total);
		$ca_parking_spaces_owner = intval('' . $ca_parking_spaces_owner);
		$ca_parking_spaces_guest = intval('' . $ca_parking_spaces_guest);
		if ($ca_parking_spaces_total == 0) {
			$val .= " - Please enter the total parking spaces and their breakdown.\\n";
		} elseif ($ca_parking_spaces_owner + $ca_parking_spaces_guest != $ca_parking_spaces_total) {
			$val .= " - The owner/guest parkings spaces do not total properly.\\n";
		}
	}
	
	if (!($ca_rules_application > '') || !($ca_rules_changes_ext > '') || !($ca_rules_changes_int > '') ||
	    !($ca_rules_foreclose > '') || !($ca_rules_grievance_method > '') || !($ca_rules_lien_asmts > '') ||
		!($ca_rules_refusal > ''))
		$val .= " - All Rules & Restrictions fields must be completed.\\n";
	
	$tstbads = array('ca_rental_rules', 'ca_rental_prohibited', 'ca_rental_application',
			'ca_rental_daily', 'ca_rental_weekly', 'ca_rental_limited_num', 'ca_rental_limited_owner',
			'ca_rental_changes', 'ca_rental_services_provided', 'ca_rental_required', 
			'ca_rental_desk', 'ca_rental_pool', 'ca_rental_pool_mandatory', 'ca_rental_pool_number');
	foreach($tstbads as $badfld) {
		if (strlen(${$badfld}) == 0) {
			$val .= " - All Rental fields must be completed.\\n";
			break;
		}
	}
		
	if ($val > '') {
		$val = "You must correct the following errors before the changes can be saved:\\n\\n" . $val
		     . "\\nPlease review these sections and try again.";
		$action = '';
	}
}

if ($err == '' && ($action == "save" || $action == 'reviewed')) {
	// post record. 
	$tmpDate = date('Y-m-d H:i:s', time());
	if (!$ca_parking_spaces_total > '') {
		$spaces_total = "NULL";
		$spaces_owner = "NULL";
		$spaces_guest = "NULL";
	} else {
		$spaces_total = intval('' . $ca_parking_spaces_total);
		$spaces_owner = intval('' . $ca_parking_spaces_owner);
		$spaces_guest = intval('' . $ca_parking_spaces_guest);
	}
	
	$conn = ConnectDB();
	$sql = 'UPDATE `ca2` SET '
	  . "ca_last_update = '" 			. $tmpDate . "', "
	  . 'ca_facilities_list = "' 		. $ca_facilities_list . '", '
	  . 'ca_facilities_other = "' 		. SavePrep($ca_facilities_other, false) . '", '
	  . 'ca_facilities_complete = "' 	. $ca_facilities_complete . '", '
	  . 'ca_facilities_incomplete_note = "' . SavePrep($ca_facilities_incomplete_note, false) . '", '
	  . 'ca_facilities_bond = "' 		. $ca_facilities_bond . '", '
	  . 'ca_facilities_ownership = "' 	. $ca_facilities_ownership . '", '
	  . 'ca_facilities_pending_sale = "'. $ca_facilities_pending_sale . '", '
	  . 'ca_facilities_pending_sale_text = "' . SavePrep($ca_facilities_pending_sale_text) . '", '
	  . 'ca_facilities_sole_use = "' 	. $ca_facilities_sole_use . '", '
	  .	'ca_facilities_sole_use_note = "' . SavePrep($ca_facilities_sole_use_note, false) . '", '
	  . 'ca_facilities_required = "' 	. $ca_facilities_required . '", '
	  . 'ca_facilities_security = "' 	. $ca_facilities_security . '", '
	  . 'ca_maintenance_provided = "'	. $ca_maintenance_provided . '", '
	  . 'ca_parking_fee = "'			. $ca_parking_fee . '", '
	  . 'ca_parking_types = "' 			. $ca_parking_types . '", '
	  . 'ca_parking_spaces_total = '	. $spaces_total . ', '
	  . 'ca_parking_spaces_owner = ' 	. $spaces_owner . ', '
	  . 'ca_parking_spaces_guest = ' 	. $spaces_guest . ', '
	  . 'ca_parking_spaces_unknown = "'	. $ca_parking_spaces_unknown . '", '
	  . 'ca_parking_attached = "' 		. $ca_parking_attached . '", '
	  . 'ca_parking_ownership = "' 		. $ca_parking_ownership . '", '
	  . 'ca_parking_assigned = "' 		. $ca_parking_assigned . '", '
	  . 'ca_parking_restrictions = "' 	. $ca_parking_restrictions . '", '
	  . 'ca_utilities_included = "' 	. $ca_utilities_included . '", '
	  . 'ca_utilities_common = "' 		. SavePrep($ca_utilities_common, false) . '", '
	  . 'ca_utilities_gas = "' 			. $ca_utilities_gas . '", '
	  . 'ca_utilities_electricity = "' 	. $ca_utilities_electricity . '", '
	  . 'ca_utilities_water = "' 		. $ca_utilities_water . '", '
	  . 'ca_rules_restrictions = "' 	. SavePrep($ca_rules_restrictions, false) . '", '
	  . 'ca_rules_changes_ext = "' 		. $ca_rules_changes_ext . '", '
	  . 'ca_rules_changes_int = "' 		. $ca_rules_changes_int . '", '
	  . 'ca_rules_ev_charging = "'		. $ca_rules_ev_charging . '", '
	  . 'ca_rules_ev_charging_text = "'	. SavePrep($ca_rules_ev_charging_text, false) . '", '
	  . 'ca_rules_application = "' 		. $ca_rules_application . '", '
	  . 'ca_rules_refusal = "' 			. $ca_rules_refusal . '", '
	  . 'ca_rules_lien_asmts = "' 		. $ca_rules_lien_asmts . '", '
	  . 'ca_rules_foreclose = "' 		. $ca_rules_foreclose . '", '
	  . 'ca_rules_grievance_method = "' . SavePrep($ca_rules_grievance_method, false) . '", '
	  . 'ca_rental_rules = "' 			. $ca_rental_rules . '", '
	  . 'ca_rental_prohibited = "' 		. $ca_rental_prohibited . '", '
	  . 'ca_rental_changes = "'			. $ca_rental_changes . '", '
	  . 'ca_rental_limited_num = "' 	. $ca_rental_limited_num . '", '
	  . 'ca_rental_limited_owner = "'	. $ca_rental_limited_owner . '", '
	  . 'ca_rental_notes = "'			. SavePrep($ca_rental_notes, false) . '", '
	  . 'ca_rental_application = "' 	. $ca_rental_application . '", '
	  . 'ca_rental_daily = "' 			. $ca_rental_daily . '", '
	  . 'ca_rental_weekly = "' 			. $ca_rental_weekly . '", '
	  . 'ca_rental_required = "' 		. $ca_rental_required . '", '
	  . 'ca_rental_services_provided = "' . $ca_rental_services_provided . '", '
	  . 'ca_rental_desk = "' 			. $ca_rental_desk . '", '
	  . 'ca_rental_pool = "' 			. $ca_rental_pool . '", '
	  . 'ca_rental_pool_mandatory = "' 	. $ca_rental_pool_mandatory . '", '
	  . 'ca_rental_pool_number = "' 	. SavePrep($ca_rental_pool_number) . '"';
	$sql .= " WHERE ca_id = " . $ca_id;

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = mysqli_error($conn);
		$err = "Unable to update association data for CA " . $ca_id . ":<br>" . $err 
			. '<br>SQL was: ' . $sql . '<br>Please contact Tech Support.';
		$action = "error";
	} else {	
		$saved = 'Y';
		if ($action == 'reviewed') {
			$action = 'next';
		} else {
			$action = 'saved';
		}
		$ca_last_update = $tmpDate;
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

// Check for record that has not been reviewed.
if (!GoodDate($ca_last_update)) {
	$newCA = 'Y';
	$_SESSION['sn_assn_new'] = 'Y';
}

// Apply navigation.

if ($action == "cainfo") {
	$lnk = "adiAssnInfo.php";
	$action = "goto";
}

if ($action == "cancel") {
	$lnk = PageGet();
	$action = "goto";
}

if ($action == "previous") {
	$lnk = "adiCA1.php";
	$action = "goto";
}

if ($action == "next") {
	$lnk = "adiCA3.php";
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
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW" />
<title>Association Settings 2</title>

<script src="adiInclude.js"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var edtr = "<?php echo $canEdit;?>";

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

var norulesmsg = "There are no association rules regarding renting/leasing.";
var dfltTxt = '';

// if rules is Yes.
var cngYmsg = "The association is currently considering changing its rental rules.";
var cngNmsg = "The association is not currently considering changing its rental rules.";
var cngUmsg = "It is unknown if the association is considering changes to its rental rules.";

// if rules is No.
var addYmsg = "The association is currently considering adding rental rules.";
var addNmsg = "The association is not currently considering adding rental rules.";
var addUmsg = "It is unknown if the association is considering adding rental rules.";

var proYmsg = "Renting/Leasing is prohibited by this association.";

var numUmsg = "It is unknown if there is a limit on the total number of rental units.";
var numNmsg = "There is no limit on the total number of rental units.";
var ownUmsg = "It is unknown if there is a limit on the number of rental units per owner.";
var ownNmsg = "There is no limit on the number of rental units per owner.";

function Changed()
{
	document.getElementById('cmdSave').readOnly = false;
	document.getElementById('cmdCancel').readOnly = false;
	document.getElementById("cmdPrev").readOnly = true;
	document.getElementById('cmdNext').readOnly = true;
	document.getElementById('saved').value = 'N';
	HighlightBlankControls(document.adiCA2);
	if (document.getElementById('ca_rental_notes').style.backgroundColor == "yellow") {
		document.getElementById('ca_rental_notes').style.backgroundColor = "lightblue";
	}
}

function ChangedComplete()
{
	if (RadioGet(document.adiCA2["ca_facilities_complete"]) == 'Y') {
		DisableAll(document.adiCA2["ca_facilities_bond"], "A");
		document.getElementById('ca_facilities_incomplete_note').value = "(n/a)";
		document.getElementById('ca_facilities_incomplete_note').readOnly = true;
		var findate = "<?php echo $ca_const_finished;?>";
		if (findate == "(Not completed.)" || findate == "") {
			alert("Be sure to enter a construction finished date on page CA Settings 4.");
		}
	} else {
		EnableAll(document.adiCA2["ca_facilities_bond"], "A");
		document.getElementById('ca_facilities_incomplete_note').readOnly = false;
		if (document.getElementById('ca_facilities_incomplete_note').value == "(n/a)") {
			document.getElementById('ca_facilities_incomplete_note').value = "";
		}
	}
	Changed();	
} // end of ChangedComplete()

function ChangedEV() 
{
	var val = RadioGet(document.adiCA2["ca_rules_ev_charging"]);
	var ctl = document.getElementById("ca_rules_ev_charging_text");
	ctl.readOnly = false;
	if (val == "N") ctl.value = "(n/a)";
	else if (val == "S") ctl.value = "(See included document.)";
	else ctl.value = "";
	if (!(val == "Y")) {
		ctl.style.backgroundColor = "white";
		ctl.readOnly = true;
	}
	Changed();
}

function ChangedEVtext()
{
	var ctl = document.getElementById("ca_rules_ev_charging_text");
	var val = ctl.value;
	Changed();
	if (val.length < 20) {
		alert("Please provide a complete description.");
		ctl.style.backgroundColor = "yellow";
	}
}	

function ChangedFacilities(num)
{
	ctl = document.adiCA2["facilities"];
	
	if (ctl[num].value == "(None)") {
		if (ctl[num].checked == true) {
			DisableAll(ctl, "(None)", "Y");
			DisableAll(document.adiCA2["facilities_owned_by"], 	"(n/a)");
			DisableAll(document.adiCA2["ca_facilities_bond"], "A");
			
			document.getElementById("ca_facilities_other").value 		= "(none)";
			document.getElementById("ca_facilities_other").readOnly		= true;
			
		} else {
			
			EnableAll(ctl)
			EnableAll(document.adiCA2["ca_facilities_bond"], 	 "A");
			EnableAll(document.adiCA2["facilities_owned_by"], 	 "(n/a)");
			
			if (document.getElementById("ca_facilities_other").value == "(n/a)") {
				document.getElementById("ca_facilities_other").value = "(none)";
			}
		}
		
	} else if (ctl[num].value == "Other") {
		if (ctl[num].checked == true) {
			document.getElementById("ca_facilities_other").readOnly	= false;
			document.getElementById("ca_facilities_other").value 	= '';
			document.getElementById("ca_facilities_other").focus();
		} else {
			document.getElementById("ca_facilities_other").readOnly	= true;
			document.getElementById("ca_facilities_other").value 	= '(none)';
		}
		
	} else {
		// neither (None) nor Other was checked.
		// see if anything remains checked
		var noneChecked = 'Y';
		for(var i = 0; i < ctl.length; i++) {
			if (ctl[i].value == "(None)")
			    var ctlNone = ctl[i];
			else if (ctl[i].checked == true)
				noneChecked = 'N';
		}
		if (noneChecked == 'Y') {
			ctlNone.checked = true;
			DisableAll(document.adiCA2["ca_facilities_bond"], 		"A");
			DisableAll(document.adiCA2["facilities_owned_by"], 		"(n/a)");
			
		} else {
			ctlNone.checked = false; 
		}
	}
	ChecksValueSave(ctl, document.getElementById("ca_facilities_list"));
	ChecksValueSave(document.adiCA2["facilities_owned_by"], 
		document.getElementById("ca_facilities_ownership"));
	
	// if no amenities, uncheck and disable Amenities box under maintenance
	var facil = document.getElementById("ca_facilities_list").value;
	// find the "Recreational Amenities" index in maintenance.
	var maint = document.adiCA2['maintenance'];
	var maintID = -1;
	for (x=0; x < maint.length; x++) {
		if (maint[x].value == "Recreational Amenities") {
			maintID = x;
			break;
		}
	}

	if (facil == "(None)" && maintID > 0) {
		maint[maintID].checked = false;
		maint[maintID].readOnly = true;
		ChecksValueSave(ctl, document.getElementById("ca_maintenance_provided"));
	} else {
		maint[maintID].readOnly = false;
	}

	Changed();
	
} // end of ChangedFacilities()

function ChangedMaintenance(num)
{
	ctl = document.adiCA2["maintenance"];
	if (ctl[num].value == "(None)") {
		if (ctl[num].checked == true) {
			DisableAll(ctl, "(None)", "Y");			
		} else {
			EnableAll(ctl);
		}
	} else {
		noneChecked = 'Y';
		for(var i = 0; i < ctl.length; i++) {
			if (ctl[i].value == "(None)") 		var ctlNone = ctl[i];
			else if (ctl[i].checked == true)	noneChecked = 'N';
		}
		if (noneChecked == 'Y') DisableAll(document.adiCA2["maintitems"], "(None)", "Y");
		else ctlNone.checked = false;
//		ctlNA.readOnly = true;  Put back after reconverting.
	}
	ChecksValueSave(ctl, document.getElementById("ca_maintenance_provided"));
	Changed();
} // end of ChangedMaintenance()

function ChangedOwnership()
{
	ChecksValueSave(document.adiCA2["facilities_owned_by"], document.getElementById("ca_facilities_ownership"));
	Changed()
}

function ChangedParkingFee()
{
	if (RadioGet(document.adiCA2["ca_parking_fee"]) == "N") {
		document.getElementById("spanParkingMsg").style.display = "none";
	} else {
		document.getElementById("spanParkingMsg").style.display = "table-row";
	}
	Changed();
}

function ChangedParkingSpaces(ctlname)
{
	if (!(ctlname > '')) return;
	var totl = document.getElementById('ca_parking_spaces_total').value;
	var ownr = document.getElementById('ca_parking_spaces_owner').value;
	var gest = document.getElementById('ca_parking_spaces_guest').value;
	if (isNaN(parseInt(totl))) totl = 0;
	else totl = parseInt(totl);
	if (isNaN(parseInt(ownr))) ownr = 0;
	else ownr = parseInt(ownr);
	if (isNaN(parseInt(gest))) gest = 0;
	else gest = parseInt(gest);
	
	if (totl < 0 || ownr < 0 || gest < 0) {
		alert("Entry cannot be less than zero.");
		return;
	}
	
	if (ctlname == "total" || ctlname == "owner") gest = totl - ownr;
	else ownr = totl - gest;
	
	if (ownr < 0 || gest < 0) {
		alert("Number of parking spaces cannot be less than zero. Please re-enter.");
		ownr = 0;
		gest = 0;
	}
	
	document.getElementById('ca_parking_spaces_total').value = totl;
	document.getElementById('ca_parking_spaces_owner').value = ownr;
	document.getElementById('ca_parking_spaces_guest').value = gest;
	
	Changed();
} // end of ChangedParkingSpaces()

function ChangedParkRestr(num)
{
	ctl = document.adiCA2["parkrestr"];
	if (ctl[num].value == "(None)") {
		if (ctl[num].checked == true) {
			DisableAll(ctl, "(None)", "Y");
		} else {
			EnableAll(ctl, "(n/a)");
		}
	} else {
		noneChecked = 'Y';
		for(var i = 0; i < ctl.length; i++) {
			if (ctl[i].value == "(None)") 		var ctlNone = ctl[i];
			else if (ctl[i].value == "(n/a)")	var ctlNA	= ctl[i];
			else if (ctl[i].checked == true)	noneChecked = 'N';
		}
		if (noneChecked == 'Y') DisableAll(document.adiCA2["parkrestr"], "(None)", "Y");
		else ctlNone.checked = false;
//		ctlNA.readOnly = true;  Put back after reconverting.
	}
	ChecksValueSave(ctl, document.getElementById("ca_parking_restrictions"));
	ChangedParkingFee();
} // end of ChangedParkRestr()

function ChangedParkingUnknown(init)
{
	if (init == undefined) init = false;
	
	var check = document.getElementById('ca_parking_spaces_unknown').checked;
	var disab = document.getElementById('ca_parking_spaces_unknown').readOnly;
	
	if (check) {
		if (!(init)) {
			document.getElementById('ca_parking_spaces_total').value = '';
			document.getElementById('ca_parking_spaces_owner').value = '';
			document.getElementById('ca_parking_spaces_guest').value = '';
			Changed();
		}
		document.getElementById('ca_parking_spaces_total').readOnly = true;
		document.getElementById('ca_parking_spaces_owner').readOnly = true;
		document.getElementById('ca_parking_spaces_guest').readOnly = true;
		if (!(init)) Changed();
		
	} else {
		// unknown is not checked but may be readOnly.
		// enable/disable count fields based upon unknown field
		document.getElementById('ca_parking_spaces_total').readOnly = disab;
		document.getElementById('ca_parking_spaces_owner').readOnly = disab;
		document.getElementById('ca_parking_spaces_guest').readOnly = disab;
		if (!(init)) {
			document.getElementById('ca_parking_spaces_total').value = '0';
			document.getElementById('ca_parking_spaces_owner').value = '0';
			document.getElementById('ca_parking_spaces_guest').value = '0';
			Changed();
		}
	}
} // end of ChangedParkingUnknown()

function ChangedParkType(num)
{
	ctl = document.adiCA2["parktype"];
	
	if (ctl[num].value == "(None)") {
		if (ctl[num].checked == true) {
			DisableAll(ctl, "(None)", "Y");
			document.getElementById('ca_parking_spaces_unknown').checked = false;		
			document.getElementById('ca_parking_spaces_unknown').readOnly = true;
			ChangedParkingUnknown(false);	
						
			DisableAll(document.adiCA2["ca_parking_attached"], "A");
			DisableAll(document.adiCA2["ca_parking_assigned"], "A");
			DisableAll(document.adiCA2["ca_parking_ownership"], "(n/a)");
			for(x=1;x<9;x++) {
				document.getElementById("park" + x).style.display = "none";
			}			
		} else {	// None was turned off. Turn everything else on.
			
			EnableAll(ctl)
			document.getElementById('ca_parking_spaces_unknown').readOnly = false;
			document.getElementById('ca_parking_spaces_unknown').checked = false;		
			ChangedParkingUnknown(false);			
			EnableAll(document.adiCA2["ca_parking_attached"], "A", "none");
			EnableAll(document.adiCA2["ca_parking_assigned"], "A", "none");
			EnableAll(document.adiCA2["ca_parking_ownership"], "(n/a)", "none");
			for(x=1;x<9;x++) {
				document.getElementById("park" + x).style.display = "";
			}			
		}
		
	} else if (ctl[num].value == "(n/a)") {
		
		if (ctl[num].checked == true) {
			DisableAll(ctl, "(n/a)", "Y");
			document.getElementById('ca_parking_spaces_unknown').checked = false;		
			document.getElementById('ca_parking_spaces_unknown').readOnly = true;
			ChangedParkingUnknown(false);	
			
			DisableAll(document.adiCA2["ca_parking_attached"], "A");
			DisableAll(document.adiCA2["ca_parking_assigned"], "A");
			DisableAll(document.adiCA2["ca_parking_ownership"],"(n/a)");
			DisableAll(document.adiCA2["parkrestr"],"(n/a)");			
			
		} else {	// n/a was turned off. Turn everything else on and check None.
			
			EnableAll(ctl, "", "(None)");
			document.getElementById('ca_parking_spaces_unknown').checked = false;		
			document.getElementById('ca_parking_spaces_unknown').readOnly = true;
			ChangedParkingUnknown(false);	
					
			EnableAll(document.adiCA2["ca_parking_attached"], "A", "none");
			EnableAll(document.adiCA2["ca_parking_assigned"], "A", "none");
			EnableAll(document.adiCA2["ca_parking_ownership"], "A", "none");
			EnableAll(document.adiCA2["parkrestr"], "(n/a)", "(None)");			
		}
		
		
	} else {
		// Something other than (None) or (n/a) was checked or unchecked.  
		// If all off, check None.  (n/a) can't be there.  It only appears by itself.
		var noneChecked = 'Y';
		for(var i = 0; i < ctl.length; i++) {
			if (ctl[i].value == "(None)") 		{	var ctlNone = ctl[i];  }
			else if (ctl[i].value == "(n/a)") 	{ 	var ctlNA   = ctl[i];  }
			else if (ctl[i].checked == true) {
				noneChecked = 'N';
			}
		}
		if (noneChecked == 'Y')  {
			ctlNone.checked = true;
			document.getElementById('ca_parking_spaces_unknown').checked = false;		
			document.getElementById('ca_parking_spaces_unknown').readOnly = true;
			ChangedParkingUnknown(false);
						
			DisableAll(document.adiCA2["ca_parking_attached"], "A");
			DisableAll(document.adiCA2["ca_parking_assigned"], "A");
			DisableAll(document.adiCA2["ca_parking_ownership"],"(n/a)");
			for(x=1;x<9;x++) {
				document.getElementById("park" + x).style.display = "none";
			}			
			
		} else {
			// none is not checked
			ctlNone.checked = false; 
			document.getElementById('ca_parking_spaces_unknown').readOnly = false;
			document.getElementById('ca_parking_spaces_unknown').checked = false;		
			ChangedParkingUnknown(true);
			for(x=1;x<9;x++) {
				document.getElementById("park" + x).style.display = "";
			}			
		}
	}	
	ChecksValueSave(ctl, document.getElementById("ca_parking_types"));
	ChecksValueSave(document.adiCA2["parkrestr"], document.getElementById("ca_parking_restrictions"));
	ChangedParkingFee();
} // end of ChangedParkType()

function ChangedRentalLimits(init)
{
	if (init == undefined) init = false;
	
	// Should be here ONLY if rentals are not prohibited.
	
	var lnum = RadioGet(document.adiCA2['ca_rental_limited_num']);
	var lown = RadioGet(document.adiCA2['ca_rental_limited_owner']);
	var txt  = document.getElementById('ca_rental_notes').value;
	var rentmsg = '';

/*	
	if (lnum == '') {
		RadioSet(document.adiCA2['ca_rental_limited_num'], "U");
		if (init) {
			ctlChanged = true;
			dfltTxt += " - Limited Rental Totals changed from blank to Unknown.\n";
		}
	}
*/
	if (lnum == 'A') {
		RadioSet(document.adiCA2['ca_rental_limited_num'], "");
		if (init) {
			ctlChanged = true;
			dfltTxt += " - Total Rentals Limit changed from (n/a) to blank.\n";
		}
	}
	if (lnum == 'U') {
		// this should not happen after 9/6/21
		if (txt.indexOf(numNmsg) > -1) {
			txt = txt.replace(numNmsg, '');
			txt = txt.replace("\n\n", "\n");
			txt = trim(txt);
			if (init) {
				ctlChanged = true;
				dfltTxt += " - Removed No Limit text for Total Rentals Limit from Rental Notes.\n";
			}
		}	
		if (txt.indexOf(numUmsg) < 0) {
			if (txt > '') txt = txt + "\n";
			txt = txt + numUmsg;
			if (init) {
				ctlChanged = true;
				dfltTxt += " - Added Unknown text for Total Rentals Limit to Rental Notes.\n";
			}
		}
		
	} else if (lnum == 'N') {
		if (txt.indexOf(numUmsg) > -1) {
			txt = txt.replace(numUmsg, '');
			txt = txt.replace("\n\n", "\n");
			txt = trim(txt);
			if (init) {
				ctlChanged = true;
				dfltTxt += " - Removed Unknown text for Total Rentals Limit from Rental Notes.\n";
			}
		}	
		if (txt.indexOf(numNmsg) < 0) {
			if (txt > '') txt = txt + "\n";
			txt = txt + numNmsg;
			if (init) {
				ctlChanged = true;
				dfltTxt += " - Added No Limit text for Total Rentals Limit to Rental Notes.\n";
			}
		}
		
	} else if (lnum == 'Y') {
		// if other messages are there, remove them.
		if (txt.indexOf(numUmsg) > -1) {
			txt = txt.replace(numUmsg, '');
			txt = txt.replace("\n\n", "\n");
			txt = trim(txt);
			if (init) {
				ctlChanged = true;
				dfltTxt += " - Removed Unknown text for Total Rentals Limit from Rental Notes.\n";
			} else {
				alert("Please provide details in the Rental Notes.");
			}
		}
		if (txt.indexOf(numNmsg) > -1) {
			txt = txt.replace(numNmsg, '');
			txt = txt.replace("\n\n", "\n");
			txt = trim(txt);
			if (init) {
				ctlChanged = true;
				dfltTxt += " - Removed No Limit text for Total Rentals Limit from Rental Notes.\n";
			} else {
				alert("Please provide details in the Rental Notes.");
			}
		}
	}

	if (lown == '') {
		if (txt.indexOf(ownNmsg) > -1) {
			txt = txt.replace(ownNmsg, '');
			txt = txt.replace("\n\n", "\n");
			txt = trim(txt);
			if (init) {
				ctlChanged = true;
				dfltTxt += " - Removed No Limit text for Max Owner Rentals from Rental Notes.\n";
			}
		}
		if (txt.indexOf(ownUmsg) > -1) {
			txt = txt.replace(ownUmsg, '');
			txt = txt.replace("\n\n", "\n");
			txt = trim(txt);
			if (init) {
				ctlChanged = true;
				dfltTxt += " - Removed Unknown text for Max Owner Rentals from Rental Notes.\n";
			}
		}	
	}
	if (lown == 'A') {
		RadioSet(document.adiCA2['ca_rental_limited_owner'], "");
		if (init) {
			ctlChanged = true;
			dfltTxt += " - Changed (n/a) Max Owner Rentals to blank.\n";
		}
	}
	if (lown == 'U') {
		// should not happen after 9-6-2021
		if (txt.indexOf(ownNmsg) > -1) {
			txt = txt.replace(ownNmsg, '');
			txt = txt.replace("\n\n", "\n");
			txt = trim(txt);
			if (init) {
				ctlChanged = true;
				dfltTxt += " - Removed No Limit text for Max Owner Rentals from Rental Notes.\n";
			}
		}
		if (txt.indexOf(ownUmsg) < 0) {
			if (txt > '') txt = txt + "\n";
			txt = txt + ownUmsg;
			if (init) {
				ctlChanged = true;
				dfltTxt += " - Added Unknown text for Max Owner Rentals to Rental Notes.\n";
			}
		}
		
	} else if (lown == 'N') {
		if (txt.indexOf(ownUmsg) > -1) {
			txt = txt.replace(ownUmsg, '');
			txt = txt.replace("\n\n", "\n");
			txt = trim(txt);
			if (init) {
				ctlChanged = true;
				dfltTxt += " - Removed Unknown text for Max Owner Rentals from Rental Notes.\n";
			}
		}	
		if (txt.indexOf(ownNmsg) < 0) {
			if (txt > '') txt = txt + "\n";
			txt = txt + ownNmsg;
			if (init) {
				ctlChanged = true;
				dfltTxt += " - Added No Limit text for Max Owner Rentals to Rental Notes.\n";
			}
		}
	
	} else if (lown == 'Y') {
		// if other messages are there, remove them.
		if (txt.indexOf(ownUmsg) > -1) {
			txt = txt.replace(ownUmsg, '');
			txt = txt.replace("\n\n", "\n");
			txt = trim(txt);
			if (init) {
				ctlChanged = true;
				dfltTxt += " - Removed Unknown text for Max Owner Rentals from Rental Notes.\n";
			} else {
				alert("Please provide details in the Rental Notes.");
			}
		}
		if (txt.indexOf(ownNmsg) > -1) {
			txt = txt.replace(ownNmsg, '');
			txt = txt.replace("\n\n", "\n");
			txt = trim(txt);
			if (init) {
				ctlChanged = true;
				dfltTxt += " - Removed No Limit text for Max Owner Rentals from Rental Notes.\n";
			} else {
				alert("Please provide details in the Rental Notes.");
			}
		}
	} // end of owner value tests.
	
	txt = txt.replace("\n\n", "\n");
	txt = trim(txt);
	document.getElementById('ca_rental_notes').value = txt;
	
	if (!(init)) Changed();
} // end of ChangedRentalLimits()

function ChangedRentalMandatory(val)
{
	// not called as part of initialization.
	
	ctl = document.getElementById("ca_rental_pool_number");
	if (val == 'Y') {
		ctl.value = "All";
		ctl.readOnly = true;
	} else if (val == 'A') {
		ctl.value = "(n/a)";
		ctl.readOnly = true;
	} else {
		ctl.value = "";
		ctl.readOnly = false;
		ctl.focus();
	}
	Changed();
}
		
function ChangedRentalPool(init)
{
	// If here, renting is allowed.
	if (init == undefined) init = false;
	var val = RadioGet(document.adiCA2['ca_rental_pool']);
	
	if (val == 'A' || val == 'N') {
		RadioSet(document.adiCA2['ca_rental_pool_mandatory'], 'A');
		document.getElementById('ca_rental_pool_number').value = "(n/a)";
		document.getElementById('rent13').style.display = "none";
		document.getElementById('rent14').style.display = "none";
		if (!(init)) Changed();
		return;
	}
	
	// rental pool is "Y"
	document.getElementById('rent13').style.display = "";
	document.getElementById('rent14').style.display = "";
	if (RadioGet(document.adiCA2['ca_rental_pool_mandatory']) == "A") {
		RadioSet(document.adiCA2['ca_rental_pool_mandatory'], 'N');
	}
	
	if (!(init)) {
		document.getElementById('ca_rental_pool_number').value = '';
		Changed();
	}
	return;
} // end of ChangedRentalPool()

function ChangedRentalProhibited(init)
{
	if (init == undefined) init = false;
	var pro = RadioGet(document.adiCA2['ca_rental_prohibited']);
	if (pro == '') {
		alert("Please makke a selection prohibited rentals.");
		return;
	}
	
	// If init and rentals prohibited is N, only hides/unhides are needed.
	// Don't change values.
	// Otherwise, set all radios according to rentals prohibited. If Y, all 
	// are set to A and hidden. If not, values are defaulted and some are hidden.
	// Note that changes (2) and notes (5) are never changed and always visible.
	
	if (pro == "Y") {
		const flds = [
			["limited_num", "Y"],
			["limited_owner", "Y"],
			["application", "N"],
			["daily", "Y"],
			["weekly", "Y"],
			["required", "N"],
			["services_provided", "N"],
			["pool", "N"],
			["pool_mandatory", "A"]
		];
		const hides = [
			["limited_num", 3],
			["limited_owner", 4],
			["application", 6],
			["daily", 7],
			["weekly", 8],
			["required", 9],
			["services_provided", 10],
			["desk", 11],
			["pool", 12],
			["pool_mandatory", 13]
		];
		for (x=0; x<flds.length; x++) {
			RadioSet('document.adiCA2["ca_rental_" + flds[x][0]]', "A");
		}
		for (x=0; x<hides.length; x++) {
			document.getElementById("rent" + hides[x][1]).style.display = "none";
		}
		document.getElementById('ca_rental_pool_number').value = "(n/a)";	// pool number
		document.getElementById("rent2").style.display = "";  	// changes
		document.getElementById("rent5").style.display = "";  	// notes
		document.getElementById("rent14").style.display = "none"; // pool_number
		
		return;
	} // end of prohibited is Y

	// prohibited is N
	const flds = [
		["limited_num", "N"],
		["limited_owner", "N"],
		["application", "N"],
		["daily", "Y"],
		["weekly", "Y"],
		["required", "N"],
		["services_provided"], "N",
		["pool"], "N",
		["pool_mandatory", "A"]
	];
	const hides = [
		["limited_num", 3],
		["limited_owner", 4],
		["application", 6],
		["daily", 7],
		["weekly", 8],
		["required", 9],
		["services_provided", 10],
		["desk", 11],
		["pool", 12]
	];
	if (!(init)) {
		for (x=0; x<flds.length; x++) {
			RadioSet('document.adiCA2["ca_rental_" + flds[x][0]', flds[x][1]);
		}
	}
	for (x=0; x < hides.length; x++) {
		document.getElementById("rent" + hides[x][1]).style.display = "";
	}

	document.getElementById("rent2").style.display = "";  		// changes
	document.getElementById("rent5").style.display = "";  		// notes
	ChangedRentalPool(init);

	return;
	
} // end of ChangedRentalProhibited()

function ChangedRentalRules(init)
{
	if (init == undefined) init = false;
	var rules = RadioGet(document.adiCA2['ca_rental_rules']);
	if (rules == '') {
		alert("Please make a selection for there being any Rental Rules.");
		return;
	}

	if (rules == "Y") {
		RadioSet(document.adiCA2['ca_rental_prohibited'], "N");
	} else {
		RadioSet(document.adiCA2['ca_rental_prohibited'], "Y");
	}

	ChangedRentalProhibited(init);
	return;

} // end of ChangedRentalRules()

function ChangedSale()
{
	var val = RadioGet(document.adiCA2['ca_facilities_pending_sale']);
	var ctl = document.getElementById('ca_facilities_pending_sale_text');
	ctl.readOnly = false;
	if (val == 'N') {
		ctl.value = '(n/a)';
		ctl.readOnly = true;
	} else {
		ctl.value = '';
	}
	Changed();
}

function ChangedSecurity(num)
{
	ctl = document.adiCA2["security"];
	
	if (ctl[num].value == "(None)") {
		if (ctl[num].checked == true) {
			DisableAll(ctl, "(None)", "Y");
		} else {
			for (var i = 0; i < ctl.length; i++) {
				ctl[i].readOnly = false;
			}
		}
	} else {
		noneChecked = 'Y';
		for(var i = 0; i < ctl.length; i++) {
			if (ctl[i].value == "(None)") 		var ctlNone = ctl[i];
			else if (ctl[i].checked == true)	noneChecked = 'N';
		}
		if (noneChecked == 'Y') DisableAll(document.adiCA2["security"], "(None)", "Y");
		else ctlNone.checked = false;
	}
	ChecksValueSave(ctl, document.getElementById("ca_facilities_security"));
	Changed();
}

function ChangedSoleUse()
{
	var val = RadioGet(document.adiCA2['ca_facilities_sole_use']);
	if (val == 'N') {
		document.getElementById('ca_facilities_sole_use_note').readOnly = false;
		document.getElementById('ca_facilities_sole_use_note').value = '';
	} else {
		document.getElementById('ca_facilities_sole_use_note').value = '(n/a)';
		document.getElementById('ca_facilities_sole_use_note').readOnly = true;
	}
	Changed();
}

function ChangedUtilities(num)
{
	ctl = document.adiCA2["utilities"];
	
	if (ctl[num].value == "(None)") {
		if (ctl[num].checked == true) {
			DisableAll(ctl, "(None)", "Y");
			OptionSet(document.adiCA2["ca_utilities_gas"], "Y");
			OptionSet(document.adiCA2["ca_utilities_electricity"], "Y");
			OptionSet(document.adiCA2["ca_utilities_water"], "Y");
		} else {
			EnableAll(ctl);
		}
		
	} else {
		if (ctl[num].value == "Gas" && ctl[num].checked == true) 			OptionSet(document.adiCA2["ca_utilities_gas"], "N");
		if (ctl[num].value == "Electric" && ctl[num].checked == true) 		OptionSet(document.adiCA2["ca_utilities_electricity"], "N");
		if (ctl[num].value == "Water (only)" && ctl[num].checked == true) 	OptionSet(document.adiCA2["ca_utilities_water"], "N");
		if (ctl[num].value == "Water & Sewer" && ctl[num].checked == true) 	OptionSet(document.adiCA2["ca_utilities_water"], "N");
		
		noneChecked = 'Y';
		for(var i = 0; i < ctl.length; i++) {
			if (ctl[i].value == "(None)") 		var ctlNone = ctl[i];
			else if (ctl[i].checked == true)	noneChecked = 'N';
		}
		if (noneChecked == 'Y') DisableAll(ctl, "(None)", "Y");
		else ctlNone.checked = false;
	}
	ChecksValueSave(ctl, document.getElementById("ca_utilities_included"));
	Changed();
}

function ChangedUtilitiesCommon()
{
	if (!(document.getElementById('ca_utilities_common').value > '')) {
		document.getElementById('ca_utilities_common').value = "(none)";
	}
	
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
		if (typ == "prev") 		destn = " and go to the previous setup page";
		if (typ == "next") 		destn = " and go to the next setup page";
		if (typ == "calist")	destn = " and go to the list of associations";
		if (typ == "home")		destn = " and go to the Main Menu";
		if (typ == "cainfo")	destn = " and go to the Association Info page";
		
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

function SaveRec()
{
	SubmitIt('save');
}

function HideRow(item, index, arr) {
	document.getElementById("rent" + item).style.display = "none";
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiCA2);
	document.adiCA2.submit();
}

function ChangeIfRadioVal(ctl, val, dsbl, note)
{
	if (ctl == undefined || val == undefined) return;
	if ( !(ctl > '') || !(val > '') ) return;
	if (dsbl == undefined || !(dsbl > '') ) dsbl = "N";
	if (note == undefined || !(note > '') ) note = ctl;
	
	// If radio group IS equal to val, change to blank and flag as changed.
	if (RadioGet(ctl) == val) {
		OptionSet(ctl, "");
		ctlChanged = true;
		dfltTxt += " - Set " + ctl + " to blank.\n";
	}
	// If requested, disable the specific option value.
	if (dsbl == "Y") {
		DisableOne(ctl, val);
	}	
}

function ChangeIfNotRadioVal(ctl, val, dsbl, note)
{
	if (ctl == undefined || val == undefined) return;
	if ( !(ctl > '') || !(val > '') ) return;
	if (dsbl == undefined || !(dsbl > '') ) dsbl = "N";
	if (note == undefined || !(note > '') ) note = ctl;
	
	// If radio group is NOT equal to val, set it that way and flag as changed.
	if (!(RadioGet(ctl) == val)) {
		OptionSet(ctl, val);
		ctlChanged = true;
		dfltTxt += " - Set " + ctl + " to '" + val + "'.\n";
	}
	// If requested, disable all options.
	if (dsbl == "Y") {
		DisableAll(ctl, "");
	}	
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	th	{text-align:left; padding-top:10px; font-weight:bold; color:rgb(#a00000)}
	tr	{vertical-align: top}
</style>

</head>
<body>
<div class="container">
<form name="adiCA2" action="adiCA2.php" method="post">

<?php 
	PageHeader("Association Settings 2");
	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));		
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: window.location.replace(' 
			. "'adiMain.php'" .	')">Main Menu</a>';
		die($err);
	} 
?>

<input type="hidden" name="action" 		id="action" value="<?php echo $action;?>" />
<input type="hidden" name="saved" 		id="saved" 	value="<?php echo $saved;?>" />
<input type="hidden" name="ca_id" 		id="ca_id" 	value="<?php echo $ca_id;?>" />
<input type="hidden" name="ca_last_update" 	id="ca_last_update" 
	value="<?php echo $ca_last_update;?>" />
<input type="hidden" name="ca_type" id="ca_type" value="<?php echo $ca_type;?>" />
<input type="hidden" name="ca_clients_id" id="ca_clients_id" value="<?php echo $ca_clients_id;?>" />

<input type="hidden" name="ca_facilities_list" id="ca_facilities_list" 	value="<?php echo $ca_facilities_list;?>" />
<input type="hidden" name="ca_facilities_ownership" id="ca_facilities_ownership" value="<?php echo $ca_facilities_ownership;?>" />
<input type="hidden" name="ca_maintenance_provided" id="ca_maintenance_provided" value="<?php echo $ca_maintenance_provided;?>" />
<input type="hidden" name="ca_facilities_security" id="ca_facilities_security" value="<?php echo $ca_facilities_security;?>" />
<input type="hidden" name="ca_parking_types" id="ca_parking_types" value="<?php echo $ca_parking_types;?>" />
<input type="hidden" name="ca_parking_restrictions" id="ca_parking_restrictions" value="<?php echo $ca_parking_restrictions;?>" />
<input type="hidden" name="ca_utilities_included" id="ca_utilities_included" value="<?php echo $ca_utilities_included;?>" />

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
	            	<td class="largerblue" style="padding-top:5px">Facilities &amp; Amenities,  Services &amp; Utilities, Parking,  Rules &amp; Restrictions, Renting/Leasing
	            	</td>
	          	</tr>
           </table>
        </td>
                
      	<td class="noright" style="vertical-align: top">
        	<table style="border-style: none; border-spacing: 0px; padding: 0px; float:right">
<?php
	if ($CASetup) { ?>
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
	} else { ?>
                <tr>
                	<td class="noright" style="text-align: center">
                		<a href="javascript: Cancelled('cancel')">Back</a>
                	</td>
                </tr>
<?php
	} 
	
	if (!$Approving) { ?>          
	          	<tr>
	            	<td class="noright" style="text-align: center">
	            		<a href="javascript: Cancelled('calist')">Association List</a>
	            	</td>
	          	</tr>
                <tr>
                	<td class="noright" style="text-align: center">
                		<a href="javascript: Cancelled('home')">Main Menu</a>
                	</td>
              	</tr>  
<?php } ?>              
	        </table>
      	</td>
  	</tr>
</table>

<table style="border-style:none; border-spacing:1px; padding:1px; margin-top:12px">
	<tr>
    	<td style="width: 10px; height: 1px"></td>
    	<td style="width: 10px; height: 1px"></td>
    	<td style="height: 1px"></td>
    	<td style="width: 50%; height: 1px"></td>
	</tr>
<?php 	  
if ($ca_active == "N") { ?>
	<tr>
      	<td colspan="4" style="text-align: center; font-size: larger; color: red; padding-bottom:5px">
        	<b>This association is not active.</b>
        </td>	  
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
if ($canEdit == 'N') { ?>
	<tr>
      	<td colspan="4" class="adiblue" style="text-align: center; padding-bottom:5px">
			See your supervisor if any of these settings need to be changed.
		</td>
    <tr><?php
} ?>

	<tr>
    	<td colspan="3" style="text-align: center; padding-bottom:5px">ResaleDocPro ID:&nbsp;<?php echo $ca_id;?></td>
    	<td style="text-align: center; padding-bottom:5px">Client ID:&nbsp;<?php echo $ca_clients_id;?></td>
    </tr>

    <tr><th colspan="4">Facilities &amp; Amenities</th></tr>
    <tr>
        <td>&nbsp;</td>
      	<td colspan="2">
        	Association's facilities/amenities/recreation areas:
        </td>
        <td rowspan="2">
<?php		CheckboxTable("lu_facilities", $ca_facilities_list, "Facilities", 3, true);	?>
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td>&nbsp;</td>
    	<td class="adiblue" style="vertical-align: top;font-size: smaller">Check all that apply.  If no facilities, check None.<br>Uncheck None to activate other checkboxes.<br><br>
    		<b><i>Note! If cabanas, boat slips, etc., are sold to individual owners versus being available to all owners they should be entered on page CA Settings 1 as non-residential units.</i></b>
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
      	<td>Description of &quot;Other&quot; facilities/amenities.</td>
        <td><textarea name="ca_facilities_other" id="ca_facilities_other" rows="3" cols="50" 
        	onchange="Changed()"><?php echo $ca_facilities_other;?></textarea></td>
    </tr>
  <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="padding-top:10px">Are all common areas/elements and, if applicable, facilities/amenities complete?</td>
        <td style="padding-top:10px">
            <input type="radio" name="ca_facilities_complete" id="ca_facilities_complete" value="Y" onclick="ChangedComplete()" <?php if ($ca_facilities_complete == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_facilities_complete" id="ca_facilities_complete" value="N" onclick="ChangedComplete()" <?php if ($ca_facilities_complete == "N") echo "checked ";?>/> No&emsp;  
        </td>
    </tr>
  	<tr>
        <td colspan="2">&nbsp;</td>
        <td>If not, please describe what is not yet complete:</td>
        <td>
        	<textarea name="ca_facilities_incomplete_note" id="ca_facilities_incomplete_note" rows="3" cols="50"
        		onchange="Changed()"><?php echo $ca_facilities_incomplete_note;?></textarea>
        </td>
    </tr>
  <tr>
        <td colspan="2">&nbsp;</td>
        <td>If not, is there a bond or other financial guarantee to ensure completion?</td>
        <td>
            <input type="radio" name="ca_facilities_bond" id="ca_facilities_bond" value="Y" onclick="Changed()" <?php if ($ca_facilities_bond == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_facilities_bond" id="ca_facilities_bond" value="N" onclick="Changed()" <?php if ($ca_facilities_bond == "N") echo "checked ";?>> No&emsp;  
            <input type="radio" name="ca_facilities_bond" id="ca_facilities_bond" value="A" onclick="Changed()" <?php if ($ca_facilities_bond == "A") echo "checked ";?>/> (n/a)
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="padding-top:10px">
        	Who owns the facilities/amenities/recreation areas that an owner may use?<span style="font-size: smaller">
        	<br>&nbsp;&nbsp;(Check all that apply.)</span>
        </td>
        <td style="padding-top:10px">
             <input type="checkbox" name="facilities_owned_by" id="facilities_owned_by"
             	value="Association" onclick="ChangedOwnership()" <?php
             	if (strpos($ca_facilities_ownership, "Association") !== false) echo 'checked ';?>/>
             	Association&nbsp;&nbsp;
<?php
	if ($ca_relationship == "S") { ?>
             <input type="checkbox" name="facilities_owned_by" id="facilities_owned_by" 
             	value="Master" onclick="ChangedOwnership()" <?php
             	if (strpos($ca_facilities_ownership, "Master") !== false) echo 'checked ';?>/>
             	Master&nbsp;&nbsp;<?php
    }
?>
             <input type="checkbox" name="facilities_owned_by" id="facilities_owned_by" 
             	value="Developer" onclick="ChangedOwnership()" <?php
             	if (strpos($ca_facilities_ownership, "Developer") !== false) echo 'checked ';?>/>
             	Developer&nbsp;&nbsp;
			              	
             <input type="checkbox" name="facilities_owned_by" id="facilities_owned_by" 
             	value="Other" onclick="ChangedOwnership()" <?php
             	if (strpos($ca_facilities_ownership, "Other") !== false) echo 'checked ';?>/>
             	Other&nbsp;&nbsp;
             <input type="checkbox" name="facilities_owned_by" id="facilities_owned_by" 
             	value="(n/a)" onclick="ChangedOwnership()" <?php
             	if (strpos($ca_facilities_ownership, "(n/a)") !== false) echo 'checked ';?>/>
             	(n/a)
        </td>
    </tr>
	
	<tr>
		<td>&nbsp;</td>
		<td colspan = "2" style="padding-top:10px">Is there is a pending sale or other encumbrance of the common elements?</td>
        <td style="padding-top:10px">
            <input type="radio" name="ca_facilities_pending_sale" id="ca_facilities_pending_sale" value="Y" 
            	onclick="ChangedSale()" <?php if ($ca_facilities_pending_sale == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_facilities_pending_sale" id="ca_facilities_pending_sale" value="N" 
            	onclick="ChangedSale()" <?php 
            	if ($ca_facilities_pending_sale == "N") echo "checked";?>> No  
        </td>
	</tr>
	<tr>
		<td colspan="2">&nbsp;</td>
		<td>If so, please describe.</td>
        <td>
        	<textarea name="ca_facilities_pending_sale_text" id="ca_facilities_pending_sale_text" rows="3" cols="50"
        		onchange="Changed()"><?php echo $ca_facilities_pending_sale_text;?></textarea>
        </td>
	</tr>
	
	<tr>
		<td>&nbsp;</td>
        <td colspan="2" style="padding-top:10px">Do the owners have sole interest in and exclusive use of the common areas/elements and any facilities/amenities/recreational areas?</td>
        <td style="padding-top:10px">
            <input type="radio" name="ca_facilities_sole_use" id="ca_facilities_sole_use" value="Y" 
            	onclick="ChangedSoleUse()" <?php if ($ca_facilities_sole_use == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_facilities_sole_use" id="ca_facilities_sole_use" value="N" 
            	onclick="ChangedSoleUse()" <?php 
            	if ($ca_facilities_sole_use == "N") echo "checked";?>> No  
        </td>
    </tr>
  	<tr>
        <td colspan="2">&nbsp;</td>
        <td style="vertical-align:top">
        	If not, please describe:
        </td>
        <td style="padding-bottom:10px">
        	<textarea name="ca_facilities_sole_use_note" id="ca_facilities_sole_use_note" rows="3" cols="50"
        		onchange="Changed()"><?php echo $ca_facilities_sole_use_note;?></textarea>
        </td>
    </tr>

	<tr>
        <td>&nbsp;</td>
        <td colspan="2" style="padding-right:10px">
Are the owners required to purchase a mandatory membership in, belong to, or pay an assessment to any golf, social or other recreational facility owned by an outside party?</td>
        <td>
            <input type="radio" name="ca_facilities_required" id="ca_facilities_required" value="Y" onclick="Changed()" <?php if ($ca_facilities_required == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_facilities_required" id="ca_facilities_required" value="N" onclick="Changed()" <?php if ($ca_facilities_required == "N") echo "checked ";?>> No&emsp;  
        </td>
    </tr>
    
    <tr><th colspan="4">Maintenance, Security, Services &amp; Utilities</th></tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="padding-right:10px">
        	<b>Maintenance Services</b> provided by this association.
        	<span style="font-size: smaller; padding-left:20px">(Check all that apply.)</span>
        </td>
      	<td rowspan ="2" id="maintChecksCol"style="padding-bottom:20px">
<?php		CheckboxTable("lu_maintenance", $ca_maintenance_provided, "Maintenance", 2, true); ?>	
        </td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
    	<td>&nbsp;</td>
    	<td class="adiblue" style="font-size: smaller; padding-bottom:20px; padding-right:10px">
        	<b>Note!</b> "Common Areas" is the general maintenance of all <u>common</u> property, e.g. roofs, elevators and other building systems, mowing and landscaping of the grounds, sign and gate maintenance, etc., <i><u>except for</u></i> the other items shown. Check any of those that are applicable and the association is responsible for its maintenance. Any exceptions to the association's responsibility should be noted below.
    	</td>
    </tr>
    
    <tr>
        <td>&nbsp;</td>
        <td colspan="2"><b>Security Services</b> provided by the association.&nbsp;&nbsp;<span style="font-size: smaller">(Check all that apply.)</span>
        </td>
      	<td style="padding-bottom:20px">
<?php		CheckboxTable("lu_security", $ca_facilities_security, "Security", 2, true);	?>
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2"><b>Utilities &amp; Related Services</b> <i><u>provided to individual homes/units</u></i> and billed to and paid by the association.&nbsp;&nbsp;
        	<span style="font-size: smaller">(Check all that apply.)</span>
        	<table class="adiblue" style="font-size: smaller; margin-left:25px; margin-right:5px; margin-top:10px">
        		<tr>
        			<td>
        				NOTE:&nbsp;&nbsp;If Heat and/or Air Conditioning is provided, but other Electric or Gas is not, be sure that Electric and Gas are <u>not</u> checked here and that "Individually Metered", below, <u>is</u> checked.
        			</td>
        		</tr>
        	</table>
        </td>
      	<td style="padding-bottom:5px">
<?php		CheckboxTable("lu_utilities", $ca_utilities_included, "Utilities", 3, true);	?>
        </td>
    </tr>
  <tr>
        <td colspan="2">&nbsp;</td>
        <td>Is electricity individually metered?</td>
        <td>
            <input type="radio" name="ca_utilities_electricity" id="ca_utilities_electricity" value="Y" onclick="Changed()" <?php if ($ca_utilities_electricity == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_utilities_electricity" id="ca_utilities_electricity" value="N" onclick="Changed()" <?php if ($ca_utilities_electricity == "N") echo "checked ";?>> No&emsp;  
        </td>
    </tr>
  <tr>
        <td colspan="2">&nbsp;</td>
        <td>Is water individually metered?</td>
        <td>
            <input type="radio" name="ca_utilities_water" id="ca_utilities_water" value="Y" onclick="Changed()" <?php if ($ca_utilities_water == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_utilities_water" id="ca_utilities_water" value="N" onclick="Changed()" <?php if ($ca_utilities_water == "N") echo "checked ";?>> No&emsp;  
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Is gas individually metered?</td>
        <td>
            <input type="radio" name="ca_utilities_gas" id="ca_utilities_gas" value="Y" onclick="Changed()" <?php if ($ca_utilities_gas == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_utilities_gas" id="ca_utilities_gas" value="N" onclick="Changed()" <?php if ($ca_utilities_gas == "N") echo "checked ";?>> No&emsp;  
            <input type="radio" name="ca_utilities_gas" id="ca_utilities_gas" value="A" onclick="Changed()" <?php if ($ca_utilities_gas == "A") echo "checked ";?>/> (n/a)  
        </td>
    </tr>
    <tr>
    	<td><a id="parking"></a>&nbsp;</td>
        <td colspan="2" style="padding-top:10px; vertical-align:top"><b>Other Services</b> provided and paid for by the association but not listed anywhere above, and any notes regarding maintenance, utilities or security:</td>
        <td style="padding-top:10px">
        	<textarea name="ca_utilities_common" id="ca_utilities_common" rows="3" cols="50" 
        		onchange="ChangedUtilitiesCommon()"><?php echo $ca_utilities_common;?></textarea>
        </td>
    </tr>
    
    <tr><th colspan="4">Parking</th></tr>
    <tr>
    	<td>&nbsp;</td>
    	<td colspan="3" style="padding-bottom:15px">
    		<b>Note:</b> All parking questions refer to parking or garage spaces owned by this association or by a home/unit owner in this association. Please do not consider parking owned by other entities in the same building, nearby garages, or on public streets.
    	</td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="padding-bottom:10px">What types of parking are part of the association and available exclusively to the owners and/or guests?&nbsp;&nbsp;<span style="font-size: smaller">(Check all that apply.)</span></td>
        <td style="padding-bottom:10px">
<?php		CheckboxTable("lu_parking_types", $ca_parking_types, "ParkType", 4, false);	?>
        </td>
    </tr>
    
    <tr id="park1">
    	<td>&nbsp;</td>
        <td colspan="2" class="adiblue">
        	<i>If you do not know the parking/garage spaces counts, check this box</i> &rarr;<br>
        	<i>Otherwise, enter them below.</i>
        </td>
        <td style="padding-left:2px">
        	<input type="checkbox" name="ca_parking_spaces_unknown" id="ca_parking_spaces_unknown"
        		onclick="ChangedParkingUnknown()" 
        		<?php if ($ca_parking_spaces_unknown == "Y") echo 'checked';?> />&nbsp;Unknown
        </td>
    </tr>

    <tr id="park2">
    	<td colspan="2">&nbsp;</td>
        <td>Total number of parking/garage spaces:</td>
        <td>
        	<input type="text" id="ca_parking_spaces_total" name="ca_parking_spaces_total"
        		size="4" style="text-align:right" onchange="ChangedParkingSpaces('total')"
         		value="<?php if ($ca_parking_spaces_unknown == "Y") echo '';
        				elseif (strlen($ca_parking_spaces_total) == 0) echo "";
        				elseif (!is_numeric($ca_parking_spaces_total)) echo $ca_parking_spaces_total;
        				else echo number_format($ca_parking_spaces_total,0);?>" />
        	<span class="smallnote">(Enter the total number first.)</span>
        </td>
    </tr>
    <tr id="park3">
    	<td colspan="2">&nbsp;</td>
        <td>Number of parking/garage spaces reserved for owners:</td>
        <td>
        	<input type="text" id="ca_parking_spaces_owner" name="ca_parking_spaces_owner"
        		size="4" style="text-align:right" onchange="ChangedParkingSpaces('owner')"
         		value="<?php if ($ca_parking_spaces_unknown == "Y") echo '';
        				elseif (strlen($ca_parking_spaces_owner) == 0) echo "";
        				else echo number_format($ca_parking_spaces_owner,0);?>" />
        </td>
    </tr>
    <tr id="park4">
    	<td colspan="2">&nbsp;</td>
        <td style="padding-bottom:5px">Number of visitor/guest/unassigned parking/garage spaces:</td>
        <td style="padding-bottom:5px">
        	<input type="text" id="ca_parking_spaces_guest" name="ca_parking_spaces_guest"
        		size="4" style="text-align:right" onchange="ChangedParkingSpaces('guest')"
        		value="<?php if ($ca_parking_spaces_unknown == "Y") echo '';
        				elseif (strlen($ca_parking_spaces_guest) == 0
        					|| !is_numeric($ca_parking_spaces_guest)) echo '';
        				else echo number_format($ca_parking_spaces_guest,0);?>" />
        </td>
    </tr>
    <tr id="park5">
    	<td>&nbsp;</td>
        <td colspan="2">Does the association collect a separate fee for parking?</td>
        <td>
            <input type="radio" name="ca_parking_fee" id="ca_parking_fee" value="Y" 
            	onclick="ChangedParkingFee()" <?php if ($ca_parking_fee == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_parking_fee" id="ca_parking_fee" value="N" 
            	onclick="ChangedParkingFee()" <?php if ($ca_parking_fee == "N") echo "checked ";?>> No&emsp;&nbsp;
            <span class="smallnote" id="spanParkingMsg">&nbsp;
        		Verify the Parking payment information on page Association Settings 8.
        	</span>
		</td>        
    </tr>
  	<tr id="park6">
        <td>&nbsp;</td>
        <td colspan="2">Is the parking attached to the home/unit structure(s)?</td>
        <td>
            <input type="radio" name="ca_parking_attached" id="ca_parking_attached" value="Y" onclick="Changed()" <?php if ($ca_parking_attached == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_parking_attached" id="ca_parking_attached" value="N" onclick="Changed()" <?php if ($ca_parking_attached == "N") echo "checked ";?>> No&emsp;  
            <input type="radio" name="ca_parking_attached" id="ca_parking_attached" value="B" onclick="Changed()" <?php if ($ca_parking_attached == "B") echo "checked ";?>/> Both&ensp;
            <input type="radio" name="ca_parking_attached" id="ca_parking_attached" value="A" onclick="Changed()" <?php if ($ca_parking_attached == "A") echo "checked ";?>/> (n/a)
      </td>
    </tr>
    <tr id="park7">
        <td>&nbsp;</td>
        <td colspan="2">Are parking spaces assigned?</td>
        <td>
            <input type="radio" name="ca_parking_assigned" id="ca_parking_assigned" value="Y" onclick="Changed()" <?php if ($ca_parking_assigned == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_parking_assigned" id="ca_parking_assigned" value="N" onclick="Changed()" <?php if ($ca_parking_assigned == "N") echo "checked ";?>> No&emsp;  
            <input type="radio" name="ca_parking_assigned" id="ca_parking_assigned" value="B" onclick="Changed()" <?php if ($ca_parking_assigned == "B") echo "checked ";?>/> Both&ensp; 
            <input type="radio" name="ca_parking_assigned" id="ca_parking_assigned" value="A" onclick="Changed()" <?php if ($ca_parking_assigned == "A") echo "checked ";?>/> (n/a)
        </td>
    </tr>
    <tr id="park8">
        <td>&nbsp;</td>
        <td colspan="2">Ownership of parking spaces?</td>
        <td>
            <input type="radio" name="ca_parking_ownership" id="ca_parking_ownership" value="By Home" onclick="Changed()" <?php
            	if ($ca_parking_ownership == "By Home") echo "checked ";?>/> By Home&nbsp;&nbsp;
            <input type="radio" name="ca_parking_ownership" id="ca_parking_ownership" value="By Assn" onclick="Changed()" <?php
            	if ($ca_parking_ownership == "By Assn") echo "checked ";?>/> By Assn&nbsp;&nbsp;
            <input type="radio" name="ca_parking_ownership" id="ca_parking_ownership" value="By Both" onclick="Changed()" <?php
            	if ($ca_parking_ownership == "By Both") echo "checked ";?>/> By Both&nbsp;&nbsp;
            <input type="radio" name="ca_parking_ownership" id="ca_parking_ownership" value="(n/a)"   onclick="Changed()" <?php
            	if ($ca_parking_ownership == "(n/a)") echo "checked ";?>/> (n/a)
		</td>
    </tr>
  <tr>
        <td>&nbsp;</td>
        <td colspan="2">
        	Restrictions related to vehicles and parking within the association.<span style="font-size: smaller">
            <br>(Check all that apply.)</span>
        </td>
        <td>
<?php		CheckboxTable("lu_parking_restrictions", $ca_parking_restrictions, "ParkRestr", 2, true); ?>	
			<a id="firstrefusal"></a>
			
        </td>
    </tr>
    <tr>
      <th colspan="4">Rules &amp; Restrictions</th></tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Does the owner need permission from the association to alter any aspect of the exterior of the home/unit or lot?</td>
        <td>
            <input type="radio" name="ca_rules_changes_ext" id="ca_rules_changes_ext" value="Y" onclick="Changed()" <?php if ($ca_rules_changes_ext == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_rules_changes_ext" id="ca_rules_changes_ext" value="N" onclick="Changed()" <?php if ($ca_rules_changes_ext == "N") echo "checked ";?>/> No&emsp;  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Does the owner need permission from the association to alter any aspect of the interior of the home/unit?</td>
        <td>
            <input type="radio" name="ca_rules_changes_int" id="ca_rules_changes_int" value="Y" onclick="Changed()" <?php if ($ca_rules_changes_int == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_rules_changes_int" id="ca_rules_changes_int" value="N" onclick="Changed()" <?php if ($ca_rules_changes_int == "N") echo "checked ";?>/> No&emsp;  
            <input type="radio" name="ca_rules_changes_int" id="ca_rules_changes_int" value="A" onclick="Changed()" <?php if ($ca_rules_changes_int == "A") echo "checked ";?>/> (n/a)
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Are there rules specific to EV charging stations?</td>
        <td>
            <input type="radio" name="ca_rules_ev_charging" id="ca_rules_ev_charging" value="Y" onclick="ChangedEV()" <?php if ($ca_rules_ev_charging == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_rules_ev_charging" id="ca_rules_ev_charging" value="N" onclick="ChangedEV()" <?php if ($ca_rules_ev_charging == "N") echo "checked ";?>/ > No &ensp;
            <input type="radio" name="ca_rules_ev_charging" id="ca_rules_ev_charging" value="S" onclick="ChangedEV()" <?php if ($ca_rules_ev_charging == "S") echo "checked ";?>/> (See included document.)
        </td>
    </tr>
	<tr id="ev_notes">
        <td>&nbsp;</td>
        <td>&nbsp;</td>
       <td colspan="1">If so, describe. Include application requirements, insurance and maintenance responsibilities, and any associated costs.</td>
        <td>
        	<textarea name="ca_rules_ev_charging_text" id="ca_rules_ev_charging_text" rows="3" cols="50" 
        		onchange="ChangedEVtext()"><?php echo $ca_rules_ev_charging_text;?></textarea>
        </td>
	</tr>
	
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Describe any other important restrictions recorded in the CC&amp;Rs or rules, e.g. no smoking, no pets over a certain size, limitations on signs or flags, etc.<br>
        	<span style="font-size: smaller">(Please put on individual lines and 
		briefly summarize the restriction.)</span></td>
        <td>
        	<textarea name="ca_rules_restrictions" id="ca_rules_restrictions" rows="3" cols="50" 
        		onchange="Changed()"><?php echo $ca_rules_restrictions;?></textarea>
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Is application/approval required of a potential new owner?</td>
        <td>
            <input type="radio" name="ca_rules_application" id="ca_rules_application" value="Y" onclick="Changed()" <?php if ($ca_rules_application == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_rules_application" id="ca_rules_application" value="N" onclick="Changed()" <?php if ($ca_rules_application == "N") echo "checked ";?>> No&emsp;  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Does the association have a right of first refusal?</td>
        <td>
            <input type="radio" name="ca_rules_refusal" id="ca_rules_refusal" value="Y" onclick="Changed()" <?php if ($ca_rules_refusal == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_rules_refusal" id="ca_rules_refusal" value="N" onclick="Changed()" <?php if ($ca_rules_refusal == "N") echo "checked ";?>> No&emsp;  
        </td>
    </tr>
  <tr>
        <td>&nbsp;</td>
        <td colspan="2">Can the association lien for unpaid assessments?</td>
        <td>
            <input type="radio" name="ca_rules_lien_asmts" id="ca_rules_lien_asmts" value="Y" onclick="Changed()" <?php if ($ca_rules_lien_asmts == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_rules_lien_asmts" id="ca_rules_lien_asmts" value="N" onclick="Changed()" <?php if ($ca_rules_lien_asmts == "N") echo "checked ";?>> No&emsp;  
        </td>
    </tr>
  <tr>
        <td>&nbsp;</td>
        <td colspan="2">Can the association foreclose for unpaid assessments?</td>
        <td>
            <input type="radio" name="ca_rules_foreclose" id="ca_rules_foreclose" value="Y" onclick="Changed()" <?php if ($ca_rules_foreclose == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_rules_foreclose" id="ca_rules_foreclose" value="N" onclick="Changed()" <?php if ($ca_rules_foreclose == "N") echo "checked ";?>> No&emsp;  
        </td>
    </tr>
    <tr>
        <td><a id="rentinganchor"></a></td>
        <td colspan="2">Describe the association's dispute resolution procedure.  (Mediation, arbitration, etc.)</td>
        <td>
        	<textarea name="ca_rules_grievance_method" id="ca_rules_grievance_method" rows="3" cols="50" 
        		onchange="Changed()"><?php echo $ca_rules_grievance_method;?></textarea>
        </td>
    </tr>
    <tr><th colspan="4">Renting/Leasing</th></tr>
  	<tr id="rent0">
        <td>&nbsp;</td>
        <td colspan="2">
        	Are there <b><i>any</i></b> rules or policies governing the renting/leasing of homes/units?
        </td>
        <td>
            <input type="radio" name="ca_rental_rules" id="ca_rental_rules" value="Y" 
            	onclick="ChangedRentalRules()" <?php if ($ca_rental_rules == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_rental_rules" id="ca_rental_rules" value="N" 
            	onclick="ChangedRentalRules()" <?php if ($ca_rental_rules == "N") echo "checked ";?>> No&emsp;  
            <span id="na0" style="display:none">  
	            <input type="radio" name="ca_rental_rules" id="ca_rental_rules" value="A"
	            	onclick="ChangedRentalRules()" 
	            	<?php if ($ca_rental_rules == "A") echo "checked ";?>/> (n/a)
	        </span>
        	<span class="smallnote" style="padding-left:15px">This setting is almost always "Yes".</span>
        </td>
    </tr>
  	<tr id="rent1">
        <td colspan="2">&nbsp;</td>
        <td>Do the governing documents prohibit <b><i>all</i></b> renting/leasing?</td>
        <td>
            <input type="radio" name="ca_rental_prohibited" id="ca_rental_prohibited" value="Y" 
            	onclick="ChangedRentalProhibited()" 
            	<?php if ($ca_rental_prohibited == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_rental_prohibited" id="ca_rental_prohibited" value="N" 
            	onclick="ChangedRentalProhibited()" 
            	<?php if ($ca_rental_prohibited == "N") echo "checked ";?>> No&emsp;
            <span id="na1" style="display:none">  
	            <input type="radio" name="ca_rental_prohibited" id="ca_rental_prohibited" 
	            	value="A" 
	            	<?php if ($ca_rental_prohibited == "A") echo "checked ";?>/> (n/a)
	        </span>
        </td>
    </tr>
  	<tr id="rent2">
        <td colspan="2">&nbsp;</td>
        <td>
        	<span id="changesMsg">
        		Is the association currently considering changes to its renting/leasing rules?
        	</span><br>
        	<span style="padding-left:20px">
        		(Discussions recorded in the minutes in the last 6 months.)
			</span>
        </td>
        <td>
            <input type="radio" name="ca_rental_changes" id="ca_rental_changes" value="Y"
             onclick="Changed()" <?php if ($ca_rental_changes == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_rental_changes" id="ca_rental_changes" value="N"
             onclick="Changed()" <?php if ($ca_rental_changes == "N") echo "checked ";?>> No&emsp;  
			<span class="smallnote" style="padding-left:20px">If "Yes", provide details in the notes.</span>           <span id="na2" style="display:none">  
	            <input type="radio" name="ca_rental_changes" id="ca_rental_changes" value="A"
	             <?php if ($ca_rental_changes == "A") echo "checked ";?>/> (n/a)
	            <input type="radio" name="ca_rental_changes" id="ca_rental_changes" value="U"
	             <?php if ($ca_rental_changes == "U") echo "checked ";?>/>Unknown
	        </span>
	             
        </td>
    </tr>
  	<tr id="rent3">
        <td colspan="2">&nbsp;</td>
        <td>Does the association restrict the total number of homes rented at a given time?
		</td>
        <td>
            <input type="radio" name="ca_rental_limited_num" id="ca_rental_limited_num" 
            	value="Y" onclick="Changed()" 
            	<?php if ($ca_rental_limited_num == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_rental_limited_num" id="ca_rental_limited_num" 
            	value="N" onclick="Changed()" 
            	<?php if ($ca_rental_limited_num == "N") echo "checked ";?>> No&emsp;  
            <span id="na3" style="display:none">  
	            <input type="radio" name="ca_rental_limited_num" id="ca_rental_limited_num" 
	            	value="A"
	             	<?php if ($ca_rental_limited_num == "A") echo "checked ";?>/> (n/a)
	        </span>
        	<span class="smallnote" style="padding-left:20px">If "Yes", provide details in the notes.</span>
		</td>
    </tr>
  	<tr id="rent4">
        <td colspan="2">&nbsp;</td>
        <td>
        	Does the association limit the number of rental units owned by a single entity?
		</td>
        <td>
            <input type="radio" name="ca_rental_limited_owner" id="ca_rental_limited_owner" 
            	value="Y" onclick="Changed()" 
            	<?php if ($ca_rental_limited_owner == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_rental_limited_owner" id="ca_rental_limited_owner" 
            	value="N" onclick="Changed()" 
            	<?php if ($ca_rental_limited_owner == "N") echo "checked ";?>> No&emsp;  
            <span id="na4" style="display:none">  
	            <input type="radio" name="ca_rental_limited_owner" id="ca_rental_limited_owner" 
	            	value="A" 
	            	<?php if ($ca_rental_limited_owner == "A") echo "checked ";?>/> (n/a)
	        </span>
         	<span class="smallnote" style="padding-left:20px">If "Yes", provide details in the notes.</span>
       </td>
    </tr>
  	<tr id="rent6">
        <td colspan="2">&nbsp;</td>
        <td style="padding-top:5px">
        	Does the association require application/approval for renting/leasing or for prospective tenants?
        </td>
        <td style="padding-top:5px">
            <input type="radio" name="ca_rental_application" id="ca_rental_application" 
            	value="Y" onclick="Changed()" 
            	<?php if ($ca_rental_application == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_rental_application" id="ca_rental_application" 
            	value="N" onclick="Changed()" 
            	<?php if ($ca_rental_application == "N") echo "checked ";?>> No&emsp;  
            <span id="na6" style="display:none">  
            	<input type="radio" name="ca_rental_application" id="ca_rental_application" 
            		value="A" onclick="Changed()" 
            		<?php if ($ca_rental_application == "A") echo "checked ";?>/> (n/a)
            </span>
        </td>
    </tr>
  	<tr id="rent7">
        <td colspan="2">&nbsp;</td>
        <td>Are daily rentals allowed?</td>
        <td>
            <input type="radio" name="ca_rental_daily" id="ca_rental_daily" value="Y" 
            	onclick="Changed()" <?php if ($ca_rental_daily == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_rental_daily" id="ca_rental_daily" value="N" 
            	onclick="Changed()" <?php if ($ca_rental_daily == "N") echo "checked ";?>> No&emsp;  
            <span id="na7" style="display:none">  
	            <input type="radio" name="ca_rental_daily" id="ca_rental_daily" value="A" 
	            	onclick="Changed()" <?php if ($ca_rental_daily == "A") echo "checked ";?>/> (n/a)
	        </span>
        </td>
    </tr>
  	<tr id="rent8">
        <td colspan="2">&nbsp;</td>
        <td>Are weekly rentals allowed?</td>
        <td>
            <input type="radio" name="ca_rental_weekly" id="ca_rental_weekly" value="Y" 
            	onclick="Changed()" <?php if ($ca_rental_weekly == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_rental_weekly" id="ca_rental_weekly" value="N" 
            	onclick="Changed()" <?php if ($ca_rental_weekly == "N") echo "checked ";?>> No&emsp;  
            <span id="na8" style="display:none">  
	            <input type="radio" name="ca_rental_weekly" id="ca_rental_weekly" value="A" 
	            	onclick="Changed()" <?php if ($ca_rental_weekly == "A") echo "checked ";?>/> (n/a)
            </span>
        </td>
    </tr>
    <tr id="rent9">
        <td colspan="2">&nbsp;</td>
        <td>Are there any requirements that an owner rent his unit at any time or that he give a management firm control of the occupancy?</td>
        <td>
            <input type="radio" name="ca_rental_required" id="ca_rental_required" value="Y"
             onclick="Changed()" <?php if ($ca_rental_required == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_rental_required" id="ca_rental_required" value="N"
             onclick="Changed()" <?php if ($ca_rental_required == "N") echo "checked ";?>> No&emsp;  
            <span id="na9" style="display:none">  
	            <input type="radio" name="ca_rental_required" id="ca_rental_required" value="A"
	             onclick="Changed()" <?php if ($ca_rental_required == "A") echo "checked ";?>/> (n/a)
	        </span>
        </td>
    </tr>
  	<tr id="rent10">
        <td colspan="2">&nbsp;</td>
        <td>Are rental services provided by either the association or an entity contracted by the association?</td>
        <td>
            <input type="radio" name="ca_rental_services_provided" id="ca_rental_services_provided" 
	            value="Y" onclick="Changed()" 
	            <?php if ($ca_rental_services_provided == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_rental_services_provided" id="ca_rental_services_provided" 
            	value="N" onclick="Changed()" 
            	<?php if ($ca_rental_services_provided == "N") echo "checked ";?>> No&emsp;  
            <span id="na10" style="display:none">  
            	<input type="radio" name="ca_rental_services_provided" id="ca_rental_services_provided"
            		value="A" onclick="Changed()" 
            		<?php if ($ca_rental_services_provided == "A") echo "checked ";?>/> (n/a)
            </span>
        </td>
    </tr>
    <tr id="rent11">
        <td colspan="2">&nbsp;</td>
        <td>Does the association have a rental desk?</td>
        <td>
            <input type="radio" name="ca_rental_desk" id="ca_rental_desk" value="Y" 
            	onclick="Changed()" <?php if ($ca_rental_desk == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_rental_desk" id="ca_rental_desk" value="N" 
            	onclick="Changed()" <?php if ($ca_rental_desk == "N") echo "checked ";?>> No&emsp;  
            <span id="na11" style="display:none">  
	            <input type="radio" name="ca_rental_desk" id="ca_rental_desk" value="A" 
	            	onclick="Changed()" <?php if ($ca_rental_desk == "A") echo "checked ";?>/> (n/a)
            </span>
        </td>
    </tr>
    <tr id="rent12">
        <td colspan="2">&nbsp;</td>
        <td>Does the association have a rental pool?</td>
        <td>
            <input type="radio" name="ca_rental_pool" id="ca_rental_pool" value="Y"
             	onclick="ChangedRentalPool()"
             	<?php if ($ca_rental_pool == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_rental_pool" id="ca_rental_pool" value="N"
             	onclick="ChangedRentalPool()" 
             	<?php if ($ca_rental_pool == "N") echo "checked ";?>> No&emsp;  
            <span id="na12" style="display:none">  
            	<input type="radio" name="ca_rental_pool" id="ca_rental_pool" value="A"
            	 	<?php if ($ca_rental_pool == "A") echo "checked ";?>/> (n/a)
            </span>
        </td>
    </tr>
  <tr id="rent13">
        <td colspan="2">&nbsp;</td>
        <td>&nbsp;&nbsp;If so, is rental pool participation mandatory?</td>
        <td>
            <input type="radio" name="ca_rental_pool_mandatory" id="ca_rental_pool_mandatory" 
            	value="Y" onclick="Changed()" 
            	<?php if ($ca_rental_pool_mandatory == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_rental_pool_mandatory" id="ca_rental_pool_mandatory" 
            	value="N" onclick="Changed()" 
            	<?php if ($ca_rental_pool_mandatory == "N") echo "checked ";?>> No&emsp;  
            <span id="na13" style="display:none">  
            	<input type="radio" name="ca_rental_pool_mandatory" id="ca_rental_pool_mandatory" 
            		value="A" 
            		<?php if ($ca_rental_pool_mandatory == "A") echo "checked ";?>/> (n/a)
            </span>
        </td>
    </tr>
    <tr id="rent14">
        <td colspan="2">&nbsp;</td>
        <td id="poolnumtitle">&nbsp;&nbsp;If not mandatory, how many owners now participate?</td>
        <td><input type="text" name="ca_rental_pool_number" id="ca_rental_pool_number" size="4"
         onclick="Changed()" value="<?php echo $ca_rental_pool_number;?>" /></td>
    </tr>
    <tr id="rent5">
        <td colspan="2">&nbsp;</td>
        <td>Notes regarding renting/leasing rules, policies, &amp; changes:</td>
        <td>
        	<textarea name="ca_rental_notes" id="ca_rental_notes" rows="4" cols="50" 
        		onchange="Changed()"><?php echo $ca_rental_notes;?></textarea>
        </td>
    </tr>
    <tr>
        <td colspan="4" style="padding-top:15px"><?php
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
      	<input type="checkbox" onclick="SubmitIt('reviewed')">&nbsp;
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
	are readOnly.  This prevents having to watch changing values during the enabling/
	disabling process or setting values that should be changed based on other values.
*/
 
	var allowEdits = "<?php echo $canEdit;?>";
	ctlChanged = false;		// this is defined in adiInclude.js
	
	var hasHomes = document.getElementById("ca_type").value = "L";
	if (allowEdits == 'Y') {
	// Facilities
		var val = document.getElementById("ca_facilities_list").value;
		if (val == "(None)") 	{
			DisableAll(document.adiCA2["facilities"], "(None)", "Y");
			DisableAll(document.adiCA2["facilities_owned_by"], "(n/a)");
			
			// find the "Recreational Amenities" index in maintenance.
			var maint = document.adiCA2['maintenance'];
			var maintID = -1;
			for (x=0; x < maint.length; x++) {
				if (maint[x].value == "Recreational Amenities") {
					maintID = x;
					break;
				}
			}
		
			if (maintID > 0) {
				maint[maintID].checked = false;
				maint[maintID].readOnly = true;
			}
			
		} else {
			if (RadioGet(document.adiCA2["ca_facilities_complete"]) == "N") {
				DisableOne(document.adiCA2["ca_facilities_bond"], "A");
			} else {
				DisableAll(document.adiCA2["ca_facilities_bond"], "A");
				document.getElementById("ca_facilities_incomplete_note").readOnly = true;
			}
			DisableOne(document.adiCA2["facilities_owned_by"], "(n/a)");
		}
		
		// other facilities			
		var ctl = document.getElementById("ca_facilities_other");
		if (val.indexOf("Other") > -1) {
			if (ctl.value == "(none)" || ctl.value == "(n/a)") {
				ctl.value = "";
				ctlChanged = true;
				dfltTxt += " - Cleared Other Facilities.\n";
			}
		} else {
			if (!(ctl.value == "(none)")) {
				ctl.value = "(none)";
				ctlChanged = true;
				dfltTxt += " - Changed other facilities to '(none)'.\n";
			}
			ctl.readOnly = true;
		}

		// sole use
		if (RadioGet(document.adiCA2['ca_facilities_sole_use']) == "Y") {
			soleuse = document.getElementById('ca_facilities_sole_use_note');
			if (!(soleuse.value == "(n/a)")) {
				soleuse.value = '(n/a)';
				ctlChanged = true;
				dfltTxt += " - Set Sole Use Notes to '(n/a)'.\n";				
			}
			document.getElementById('ca_facilities_sole_use_note').readOnly = true;
		}
		
		// facilities complete
		if (RadioGet(document.adiCA2['ca_facilities_complete']) == 'Y') {
			document.getElementById('ca_facilities_incomplete_note').readOnly = true;
			DisableAll(document.adiCA2['ca_facilities_bond'], 'A');
		}
		
		// facilities ownership
		var tmp = document.getElementById("ca_facilities_ownership").value;
		ChecksValueSave(document.adiCA2["facilities_owned_by"],
			 document.getElementById("ca_facilities_ownership"));
		if (!(tmp == document.getElementById("ca_facilities_ownership").value)) {
			ctlChanged = true;
			dfltTxt += " - Updated facilities ownership.\n";
		}
		
		// Utilities
		ctl = document.getElementById("ca_utilities_common");
		if (ctl.value == "") {
			ctl.value = "(none)";
			ctlChanged = true;
			dfltTxt += " - Changed common utilities to '(none)'.\n";
		}
	
	// Security
		val = document.getElementById("ca_facilities_security").value;
		if (val == "(None)") {
			DisableAll(document.adiCA2["security"], "(None)", "Y");
		}
		
	// Parking
		val = document.getElementById("ca_parking_types").value;
		if (val == "(None)" || val == "(n/a)") 	{
			DisableAll(document.adiCA2["parktype"], "(None)", "Y");			
			DisableAll(document.adiCA2["ca_parking_attached"], "A");
			DisableAll(document.adiCA2["ca_parking_assigned"], "A");
			DisableAll(document.adiCA2["ca_parking_ownership"], "(n/a)");
			if (val == "(n/a)") { 
				DisableAll(document.adiCA2["parkrestr"], "(n/a)"); 
			}
			document.getElementById('ca_parking_spaces_unknown').checked = false;
			document.getElementById('ca_parking_spaces_unknown').readOnly = true;
			ChangedParkingUnknown(true);
			for(x=1;x<9;x++) {
				document.getElementById("park" + x).style.display = "none";
			}			
			
		} else {
			document.getElementById('ca_parking_spaces_unknown').readOnly = false;
			ChangedParkingUnknown(true);
		
			DisableOne(document.adiCA2["ca_parking_attached"],	"A");
			DisableOne(document.adiCA2["ca_parking_assigned"], 	"A");
			DisableOne(document.adiCA2["ca_parking_ownership"],	"(n/a)");
			DisableOne(document.adiCA2["parkrestr"], "(n/a)");
			for(x=1;x<9;x++) {
				document.getElementById("park" + x).style.display = "";
			}			
		}
		if (RadioGet(document.adiCA2["ca_parking_fee"]) == "N") {
			document.getElementById("spanParkingMsg").style.display = "none";
		}
	
	// Utilities
		val = document.getElementById("ca_utilities_included").value;
		val = val.replace("Irrigation Water", "Irrigation");
		if (val == "(None)") {
			DisableAll(document.adiCA2["utilities"], "(None)", "Y");
			OptionSet(document.adiCA2["ca_utilities_gas"], "Y");
			OptionSet(document.adiCA2["ca_utilities_electricity"], "Y");
			OptionSet(document.adiCA2["ca_utilities_water"], "Y");
		} else {
			if (val.indexOf("Gas") > -1)		OptionSet(document.adiCA2["ca_utilities_gas"], "N");
			if (val.indexOf("Electric") > -1) 	OptionSet(document.adiCA2["ca_utilities_electricity"], "N");
			if (val.indexOf("Water") > -1) 		OptionSet(document.adiCA2["ca_utilities_water"], "N");
		}
	
	// Rules & Restrictions.
		if (hasHomes == false) {
			ChangeIfNotRadioVal(document.adiCA2["ca_rules_changes_int"], "A", "Y", "interior change rules");
		} else {
			ChangeIfRadioVal(document.adiCA2["ca_rules_changes_int"], "A", "Y", "interior change rules");
		}

		ctl = document.getElementById("ca_rules_restrictions");
		if (ctl.value == '') {
			ctl.value = "(none)";
			ctlChanged = true;
			dfltTxt += " - Changed rules and restrictions to '(none)'.\n";
		}
		
		var val = RadioGet(document.adiCA2["ca_facilities_pending_sale"]);
		var ctl = document.getElementById("ca_facilities_pending_sale_text");
		if (!(val == "Y")) {
			ctl.readOnly = true;
		}


	// Rentals
		ChangedRentalRules(true);
		
		HighlightBlankControls(document.adiCA2); 
		if (document.getElementById('ca_rental_notes').style.backgroundColor == "yellow") {
			document.getElementById('ca_rental_notes').style.backgroundColor = "lightblue";
		}
		// Set buttons
		var app = "<?php if ($Approving) echo 'Y'; else echo 'N';?>";
		if (app == "Y") {
			document.getElementById('cmdNext').style.display = 'none';
			document.getElementById('cmdPrev').style.display = 'none';
		}			
		document.getElementById('cmdSave').readOnly = true;
		document.getElementById('cmdCancel').readOnly = true;
		
		if (ctlChanged) {
			document.getElementById('saved').value == "N";
			document.getElementById('cmdSave').readOnly = false;
			document.getElementById('cmdCancel').readOnly = false;
		}
		
		var firstpass = "<?php if (isset($_POST['action'])) echo 'N'; else echo 'Y';?>";
		if (firstpass == "Y") {
		
			if (dfltTxt > '') { 
				dfltTxt = "We set the following defaults when loading this page:\n" 
					+ dfltTxt + "\nPlease verify those items and save the changes before leaving.";
				alert (dfltTxt);
			} else if (ctlChanged) {
				alert ("We have set some defaults when loading this page.  Please review the page "
					+ "and save the changes before leaving.");
			}
		}
			
	} else {
	
		ReadOnlyAllControls(document.adiCA2);
		// Hide Save & Cancel
		document.getElementById('cmdSave').style.display = "none";
		document.getElementById('cmdCancel').style.display = "none";
		// Hide verification line
		document.getElementById('verified').style.display = "none";
	}
	
	var val = "<?php echo $val;?>";
	if (val > '') alert(val);
	
	var actn = document.getElementById("action").value;
	if (actn == "saved") {
		txt = "Your changes have been saved";
		if (ctlChanged) txt += ", but the program also made changes.\nYou must Save again.";
		else txt += ".";
		alert(txt);
	}
	document.getElementById("action").value = '';
	
</script>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
