<?php
include_once("adiInclude.php");
SessionSet(false, "adiCA5");
SessionTest("CA5");

/*/
	08/20/2025 - Added fields ca_legal_warranty, ca_legal_warranty_text, ca_lit_health, and ca_lit_health_text.

*/

/*
	Navigation is different for this group of pages.  Previous and Next refer to pages in the CAx group.  
	No PagePut is done.	Instead, PageGet is used to return the calling page.
	If CASetup is true, different navigation is shown.
*/	
if (array_search("adiAssnInfo.php", $_SESSION['sn_pages']) !== false) $CASetup = true;
else $CASetup = false;

if (PageGet() == "adiCA5.php") PagePop();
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
$lit_doc_there	= false;
$lit_doc_date	= "(Never)";
$lit_doc_path	= "";
$lit_doc_file	= "";
$foreclosures	= "";

$conn = ConnectDB();

$action = NullPost('action');
$saved  = NullPost('saved', 'Y');
$returnTo = NullPost('returnTo');
$attyAll = CheckBoxPost('attyAll');

if ($action <> 'reload' && isset($_POST['ca_id'])) {	// Load fields from form.
	$ca_id 			= $_POST['ca_id'];
	$ca_cam 		= $_POST['ca_cam'];
	$ca_last_update = $_POST['ca_last_update'];
	$ca_clients_id	= $_POST['ca_clients_id'];

	$ca_legal_year_incorp 			= NullPost('ca_legal_year_incorp');
	$ca_legal_meeting_month 		= $_POST['ca_legal_meeting_month'];
	$ca_legal_lien_subordinate 		= NullPost('ca_legal_lien_subordinate');
	$ca_legal_lien_assess_months 	= NullPost('ca_legal_lien_assess_months');
	$ca_legal_long_term_xfer		= NullPost('ca_legal_long_term_xfer');
	$ca_legal_warranty 				= NullPost('ca_legal_warranty');
	$ca_legal_warranty_text 		= $_POST['ca_legal_warranty_text'];
	$ca_mgmt_type 					= $_POST['ca_mgmt_type'];
	$ca_mgmt_site 					= NullPost('ca_mgmt_site');
	$ca_mgmt_contract_term			= NullPost('ca_mgmt_contract_term', "1 Year");
	$ca_mgmt_terminate_months 		= $_POST['ca_mgmt_terminate_months'];
	$ca_mgmt_cam_monies 			= NullPost('ca_mgmt_cam_monies');
	$ca_mgmt_cam_reserves 			= NullPost('ca_mgmt_cam_reserves');
	$ca_mgmt_cam_separate_accts 	= NullPost('ca_mgmt_cam_separate_accts');
	$ca_lit_foreclosure				= NullPost('ca_lit_foreclosure');
	$ca_lit_suits_filed 			= NullPost('ca_lit_suits_filed');
	$ca_lit_suits_filed_text 		= $_POST['ca_lit_suits_filed_text'];
	$ca_lit_plaintiff				= NullPost('ca_lit_plaintiff');
	$ca_lit_dev 					= NullPost('ca_lit_dev');
	$ca_lit_safety					= NullPost('ca_lit_safety');
	$ca_lit_attorney				= NullPost('ca_lit_attorney', -1);
	$ca_lit_judgements 				= NullPost('ca_lit_judgements');
	$ca_lit_judgements_text 		= $_POST['ca_lit_judgements_text'];
	$ca_lit_judgements_amt			= $_POST['ca_lit_judgements_amt'];
	$ca_lit_violations 				= NullPost('ca_lit_violations');
	$ca_lit_violations_text 		= $_POST['ca_lit_violations_text'];
	$ca_lit_environment 			= NullPost('ca_lit_environment');
	$ca_lit_environment_text 		= $_POST['ca_lit_environment_text'];
	$ca_lit_health		 			= NullPost('ca_lit_health');
	$ca_lit_health_text 			= $_POST['ca_lit_health_text'];
	$ca_const_finished				= $_POST['ca_const_finished'];
	$atty_name						= NullPost('atty_name');
	$atty_company					= NullPost('atty_company');
	$atty_addr						= NullPost('atty_addr');
	$atty_city						= NullPost('atty_city');
	$atty_state						= NullPost('atty_state');
	$atty_zip						= NullPost('atty_zip');
	$atty_phone						= NullPost('atty_phone');
	$atty_fax						= NullPost('atty_fax');
	$atty_email						= NullPost('atty_email');
	
} else {
	$action = '';
	$sql = "SELECT ca5.*, ca4.ca_const_finished "
		 . "FROM ca5 "
		 . "LEFT JOIN ca4 ON ca5.ca_id = ca4.ca_id "
		 . "WHERE CA5.ca_id = " . $assn;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) $err = "Error retrieving association data:<br>" . mysqli_error($conn) . '<br>';
	else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		$saved = 'Y';
	}
	$sql = 'SELECT COUNT(*) FROM homes '
		.	'WHERE home_ca = ' . $assn
		.	' AND home_active = "Y"'
		.	' AND home_foreclosure = "Y"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to retrieve foreclosures count:\n  Err: " . mysqli_error($conn)
			. "\n  SQL: " . $sql . "\n");
	} else {
		$row = mysqli_fetch_row($qry);
		$f = $row[0];
		mysqli_free_result($qry);
		if ($f > 0 && $ca_lit_foreclosure != 'Y') {
			$ca_lit_foreclosure = 'Y';
			$foreclosures = "This page was indicating no foreclosures, but " . $f;
			if ($f > 1) $foreclosures .= " homes were ";
			else $foreclosures .=	" home was ";
			$foreclosures .= "flagged as being foreclosed upon. We have changed the "
				. "foreclosures setting to Yes.\\n"
				. "Be sure to Save before leaving this page.";
			$saved = 'N';
		}
	}
}

// To test changes
$orig_atty 		= $ca_lit_attorney;
$orig_suits 	= $ca_lit_suits_filed;
$orig_text 		= $ca_lit_suits_filed_text;
$orig_plaintiff = $ca_lit_plaintiff;
$orig_dev 		= $ca_lit_dev;
$orig_safety 	= $ca_lit_safety;

if ($err == '') {
	$sql = "SELECT ca_name, ca_active, ca_clients_id, ca_type, ca_relationship, ca_state, "
		.	"cam_id, cam_code, cam_name, cam_alias, cam_auto_deliver_days "
		 . "FROM ca1 "
		 . "LEFT JOIN cam ON ca_cam = cam_id "
		 . "WHERE ca_id = " . $assn;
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

// Fetch attorney info each load - it may have changed.
if ($err == '') {
	$atty_name 		= '';
	$atty_company 	= '';
	$atty_addr 		= '';
	$atty_city 		= '';
	$atty_state 	= '';
	$atty_zip 		= '';
	$atty_phone 	= '';
	$atty_fax 		= '';
	$atty_email 	= '';
	if ($ca_lit_attorney < 1) {
		$ca_lit_attorney = -1;
	} else {
		$sql = "SELECT * FROM attorneys WHERE atty_id = " . $ca_lit_attorney;
		$qry = mysqli_query($conn, $sql);
		if  (!$qry) {
			triger_error("Attorney query failed:\r\n  Err: " . mysqli_error($conn)
				. "\r\n  SQL: " . $sql);
		} elseif (mysqli_num_rows($qry) > 0) {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
			mysqli_free_result($qry);
		}
	}
}

// Check for litigation document.
if (strlen($err) == 0) {
	$lit_doc_path = $siteroot . "/clients/" . $cam_code . "/" . $ca_id . "/cadocs";
	if (!is_dir($lit_doc_path)) {
		$lit_doc_path = '';
		clearstatcache(true);
	
	} else {
		// Check for document with "Litigation" in its name for this association.
		$sql = 'SELECT doc_uploaded, doc_file FROM documents '
			.	'WHERE doc_ca = ' . $ca_id . ' AND doc_name LIKE "%litigation%" '
			.	'ORDER BY doc_uploaded DESC';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			// assume no document
			$lit_doc_there = false;
			$lit_doc_path = '';
		} elseif (mysqli_num_rows($qry) == 0) {
			$lit_doc_there = false;
			$lit_doc_path = '';
			mysqli_free_result($qry);
		} else {
			$row = mysqli_fetch_row($qry);
			$most_recent = $row[0];
			$lit_doc_file = $row[1];
			mysqli_free_result($qry);
			$lit_doc_there = true;
			if (GoodDate($most_recent)) {
				$lit_doc_date = date('M j, Y', strtotime($most_recent));
			} else {
				$lit_doc_date = "(Unknown)";
			}
			$lit_doc_file = $lit_doc_path . "/" . $lit_doc_file;
			if (!is_file($lit_doc_file)) $lit_doc_file = "";
			else $lit_doc_file = str_ireplace($siteroot, "", $lit_doc_file);
			clearstatcache(true);
		} // end of good query
	} // end of path is there
}

if (($action == 'save' || $action == 'reviewed') && $err == '') {
// validate data
	// Legal Structure
	if ($ca_legal_year_incorp > '') { 
		if ($ca_legal_year_incorp <> "(not incorporated)") {
			if ($ca_legal_meeting_month == '' || $ca_legal_meeting_month == "n/a") {
				$val .= " - You must select the annual meeting month.\\n";
			}
		}
	} else $val .= "- Year incorporated is required.  If unknown, check that box.\\n";
	
	$val .= validRadio("Lien Subordination", $ca_legal_lien_subordinate);
	if ($ca_legal_lien_subordinate == 'N') {
		if (!$ca_legal_lien_assess_months > '' || $ca_legal_lien_assess_months == "(n/a)") {
			$val .= " - You must enter the lien priority months.\\n";
		}
	}

	$val .= validRadio("Transfer Fee Requirements", $ca_legal_long_term_xfer);
	
	//Management
	if ($ca_mgmt_type == "Self-Managed by Board of Directors") {
		// no further validation is required.
	} else {
		$val .= validRadio("manager on-site", $ca_mgmt_site);
		if ($ca_mgmt_type != "Association Staff On-Site") {
		// validate mgmt company fields.
			if ($ca_mgmt_terminate_months == "(n/a)") {
				$val .= " - Please select the contract termination months.\\n";
			}
			$val .= validRadio("management handling of funds", $ca_mgmt_cam_monies);
			$val .= validRadio("management reserves funds", $ca_mgmt_cam_reserves);
			$val .= validRadio("management separate accounts", $ca_mgmt_cam_separate_accts);
		}
	}
	
	// Attorney
	if ($ca_lit_attorney == -1) {
		$val .= " - You must select the attorney representing the association.\\n"
			. "   If not known, select 'Unknown'.\\n";
	}

	// Litigation
	$val .= validRadio("association litigation", $ca_lit_suits_filed);
	
	// Note that, depending upon main setting, some Litigation fields are not visible.
	if (strlen($ca_lit_suits_filed) > 0) {
		if ($ca_lit_suits_filed == 'Y') {
			if (strlen($ca_lit_suits_filed_text) == 0 || $ca_lit_suits_filed_text == "(n/a)"
			|| $ca_lit_suits_filed_text == "(See included document.)") {
				$ca_lit_suits_filed_text = '';
				$val .= " - Please provide the details of the associaiton litigation.\\n";
			}
			if ($ca_lit_plaintiff == "S" || $ca_lit_plaintiff == "A") $ca_lit_plaintiff = "";
			$val .= validRadio("plaintiff or defendant", $ca_lit_plaintiff);
			if ($ca_lit_dev == "S" || $ca_lit_dev == "A") $ca_lit_dev = "";
			$val .= validRadio("developer litigation", $ca_lit_dev);
			if ($ca_lit_safety == "S" || $ca_lit_safety == "A") $ca_lit_safety = "";
			$val .= validRadio("litigation involving safety", $ca_lit_safety);
		
		} elseif ($ca_lit_suits_filed == 'B') { // See Notes
			if (strlen($ca_lit_suits_filed_text) == 0 || $ca_lit_suits_filed_text == "(n/a)"
			|| $ca_lit_suits_filed_text == "(See included documents.)") {
				$ca_lit_suits_filed_text = '';
				$val .= " - Please describe the possible litigation.\\n";
			}
			$ca_lit_plaintiff = "A";
			$ca_lit_dev = "A";
			$ca_lit_safety = "A";
			
		} elseif ($ca_lit_suits_filed == 'S') {
			$ca_lit_suits_filed_text = "(See included document.)";
			$ca_lit_plaintiff = 'S';
			$ca_lit_dev = 'S';
			$ca_lit_safety = 'S';
		
		} else {
			// no litigation
			$ca_lit_suits_filed_text = "(n/a)";
			$ca_lit_plaintiff = 'A';
			$ca_lit_dev	= 'A';
			$ca_lit_safety = 'A';
		} // end suits filed tests

	} else { // end of suits filed is not blank.
		// SUITS IS BLANK
		$ca_lit_suits_filed = "N";
		$ca_lit_suits_filed_text = "(n/a)";
		$ca_lit_plaintiff = 'A';
		$ca_lit_dev	= 'A';
		$ca_lit_safety = 'A';
		$val .= " - No selection had been made for Litigation so it was set to 'No'.\\n";
	}
	
	// Foreclosures
	$val .= validRadio("foreclosure actions", $ca_lit_foreclosure);
	
	// Judgements
	$val .= validRadio("unsatified judgments", $ca_lit_judgements);
	if ($ca_lit_judgements == 'Y' || $ca_lit_judgements == 'B') {
		if (!$ca_lit_judgements_text > '' || $ca_lit_judgements_text == "(n/a)") {
			$val .= " - Please provide the details of the unsatisfied judgments.\\n";
			$ca_lit_judgements_text = '';
		}
		if (!$ca_lit_judgements_amt > '' || NumberFromText(''.$ca_lit_judgements_amt, "Y") == 0) {
			$val .= " - Enter the total dollar amount of the unsatisfied judgements.\\n";
			$ca_lit_judgements_amt = '';
		}
	}

	// Violations
	$val .= validRadio("building code violations", $ca_lit_violations);
	if ($ca_lit_violations == 'Y') {
		if (!$ca_lit_violations_text > '' || $ca_lit_violations_text == "(n/a)") {
			$val .= " - Please provide the details of the building code violations.\\n";
			$ca_lit_violations_text = '';
		}
	}
	$val .= validRadio("environmental violations", $ca_lit_environment);
	if ($ca_lit_environment == 'Y') {
		if (!$ca_lit_environment_text > '' || $ca_lit_environment_text == "(n/a)") {
			$val .= " - Please provide the details of the environmental violations.\\n";
			$ca_lit_environment_text = '';
		}
	}
	$val .= validRadio("health violations", $ca_lit_health);
	if ($ca_lit_health == 'Y') {
		if (!$ca_lit_health_text > '' || $ca_lit_health_text == "(n/a)") {
			$val .= " - Please provide the details of the health code violations.\\n";
			$ca_lit_health_text = '';
		}
	}
	
	if ($val > '') {
		$val = "You must correct the following before the changes can be saved:\\n\\n" . $val
		     . "\\nPlease review these sections and try again.";
		$action = '';
	}
}

if (($action == 'save' || $action == 'reviewed') && $err == '') {
	// post record.
	$tmpDate = date('Y-m-d H:i:s', time());
	$ca_lit_judgements_amt = NumberFromText(''. $ca_lit_judgements_amt, "Y");	
	
	$sql = 'UPDATE `ca5` SET '
	  . "ca_last_update = '" 			. $tmpDate . "', "
	  . 'ca_legal_year_incorp = "' 		. SavePrep($ca_legal_year_incorp) . '", '
	  . 'ca_legal_meeting_month = "' 	. $ca_legal_meeting_month . '", '
	  . 'ca_legal_lien_subordinate = "' . $ca_legal_lien_subordinate . '", '
	  . 'ca_legal_lien_assess_months = "' . SavePrep($ca_legal_lien_assess_months) . '", '
	  . 'ca_legal_long_term_xfer = "'	. $ca_legal_long_term_xfer . '", '
	  . 'ca_legal_warranty = "'			. $ca_legal_warranty . '", '
	  . 'ca_legal_warranty_text = "'	. SavePrep($ca_legal_warranty_text, false) . '", '
	  . 'ca_mgmt_type = "' 				. $ca_mgmt_type . '", '
	  . 'ca_mgmt_site = "' 				. $ca_mgmt_site . '", '
	  . 'ca_mgmt_contract_term ="'		. SavePrep($ca_mgmt_contract_term) . '", '
	  . 'ca_mgmt_terminate_months = "' 	. $ca_mgmt_terminate_months . '", '
	  . 'ca_mgmt_cam_monies = "' 		. $ca_mgmt_cam_monies . '", '
	  . 'ca_mgmt_cam_reserves = "' 		. $ca_mgmt_cam_reserves . '", '
	  . 'ca_mgmt_cam_separate_accts = "' . $ca_mgmt_cam_separate_accts . '", '
	  . 'ca_lit_foreclosure = "'		. $ca_lit_foreclosure . '", '
	  . 'ca_lit_suits_filed = "' 		. $ca_lit_suits_filed . '", '
	  . 'ca_lit_suits_filed_text = "' 	. SavePrep($ca_lit_suits_filed_text, false) . '", '
	  . 'ca_lit_plaintiff = "'			. $ca_lit_plaintiff . '", '
	  . 'ca_lit_dev = "' 				. $ca_lit_dev . '", '
	  . 'ca_lit_safety = "'				. $ca_lit_safety . '", '
	  . 'ca_lit_attorney = '			. $ca_lit_attorney . ', '
	  . 'ca_lit_judgements = "' 		. $ca_lit_judgements . '", '
	  . 'ca_lit_judgements_text = "' 	. SavePrep($ca_lit_judgements_text, false) . '", '
	  . 'ca_lit_judgements_amt = '		. $ca_lit_judgements_amt . ', '
	  . 'ca_lit_violations = "' 		. $ca_lit_violations . '", '
	  . 'ca_lit_violations_text = "' 	. SavePrep($ca_lit_violations_text, false) . '", '
	  . 'ca_lit_environment = "' 		. $ca_lit_environment . '", '
	  . 'ca_lit_environment_text = "' 	. SavePrep($ca_lit_environment_text, false) . '", '
	  . 'ca_lit_health = "' 			. $ca_lit_health . '", '
	  . 'ca_lit_health_text = "' 		. SavePrep($ca_lit_health_text, false) . '"';
	$sql .= " WHERE ca_id = " . $ca_id;

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to update association data:<br>" . mysqli_error($conn) 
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
	$lnk = "adiCA4.php";
	$action = "goto";
}

if ($action == "next") {
	$lnk = "adiCA6.php";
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
<meta http-equiv="Cache-control" content="no-cache">

<title>Association Settings 5</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var edtr = "<?php echo $canEdit;?>";

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function Changed()
{
	document.getElementById('cmdSave').disabled = false;
	document.getElementById('cmdCancel').disabled = false;
	document.getElementById("cmdPrev").disabled = true;
	document.getElementById('cmdNext').disabled = true;
	document.getElementById('saved').value = 'N';
	ctlChanged = false;
	HighlightBlankControls(document.adiCA5);
}

function ChangedAtty()
{
	var ctlName = "ca_lit_attorney";
	var atty = document.getElementById(ctlName).value;
	var url = '';
	
	// values of 1, 2, & 3 are only available if lit is "Y" or "S"
	if (atty == -2) {			// New was selected
		var url = "adiAttorneys.php?new=Y&pge=adiCA5&ctl=" + ctlName;
	} else if (atty == -1) {	// Select
		// skip
		return;
	} else if (atty == 1) {		// Unknown
		// Prevents missing field.
		return;
	} else if (atty == 2 || atty == 3) {	// See included document & Insurance company
		// These 2 are no longer valid.
		SelectSet(document.adiCA5['ca_lit_attorney'], -1);
		return;
	} else {					// >3 - real attorney
		var url = "adiAttorneys.php?pge=adiCA5&atty=" + atty + "&ctl=" + ctlName;
	}
			
	if (url > '') {
		var params = "toolbar=0, location=0, directories=0, status=0, menubar=0, scrollbars=1, resizable=1, width=650, height=500"; 
		window.open(url, "Attorneys", params);
	}
	Changed();
	SubmitIt();
}

function ChangedIncorp()
{
	var val = document.getElementById("ca_legal_year_incorp").value;
	if (val > '') {
		if (Number(val) == NaN) { 
			var tst = va1.toLowerCase();
			if (val.IndexOf("k") > -1) {
				document.getElementById("ukn_incorporated").checked = true;
				document.getElementById("not_incorporated").checked = false;
				ChangedIncorpCk('ukn');
			} else {
				document.getElementById("ukn_incorporated").checked = false;
				document.getElementById("not_incorporated").checked = true;
				ChangedIncorpCk('not');
			}
		}
	}
	Changed();
}

function ChangedIncorpCk(whch)
{
	if (whch == 'ukn') {
		document.getElementById("not_incorporated").checked = false;		
		if (document.getElementById("ukn_incorporated").checked == true) {
			document.getElementById("ca_legal_year_incorp").value = "(unknown)";
		} else {
			document.getElementById("ca_legal_year_incorp").value = "";
		}
	} else if (whch == 'not') {
		document.getElementById("ukn_incorporated").checked == false;
		if (document.getElementById("not_incorporated").checked == true) {
			document.getElementById("ca_legal_year_incorp").value = "(not incorporated)";
		} else {
			document.getElementById("ca_legal_year_incorp").value = "";
		}
	}
	if (document.getElementById("not_incorporated").checked == true) {
		document.getElementById("ca_legal_year_incorp").value = "(not incorporated)";
		document.getElementById("ca_legal_year_incorp").disabled = true;
		document.getElementById("ca_legal_meeting_month").value = "n/a";
		document.getElementById("ca_legal_meeting_month").disabled = true;
	} else {
		document.getElementById("ca_legal_year_incorp").disabled = false;
		document.getElementById("ca_legal_meeting_month").disabled = false;
		document.getElementById("ca_legal_year_incorp").focus();
	}
	Changed();
}

function ChangedJudgementsAmt()
{
	var ctl = document.getElementById('ca_lit_judgements_amt');
	var val = ctl.value;
	if (val > '') {
		val = NumberFromString('' + val);
		val = NumFormat(val, 2);
	}
	ctl.value = val;
	Changed();
}

function ChangedLien(val)
{
	if (val == 'N') {
		document.getElementById("ca_legal_lien_assess_months").disabled = false;
		if (document.getElementById("ca_legal_lien_assess_months").value == "(n/a)") {
			document.getElementById("ca_legal_lien_assess_months").value = "";
		}
		document.getElementById("ca_legal_lien_assess_months").focus();
	} else {
		document.getElementById("ca_legal_lien_assess_months").value = "(n/a)";
		document.getElementById("ca_legal_lien_assess_months").disabled = true;
	}
	Changed();
}

function ChangedLit(init)
{
	if (init == undefined) init = false;

	var val = RadioGet(document.adiCA5['ca_lit_suits_filed']);
	var notes = document.getElementById('ca_lit_suits_filed_text').value;
	var plaintiff = RadioGet(document.adiCA5['ca_lit_plaintiff']);
	var dev = RadioGet(document.adiCA5['ca_lit_dev']);
	var safety = RadioGet(document.adiCA5['ca_lit_safety']);
	var atty = document.getElementById('ca_lit_attorney').value;
	
	// Hide all optional controls/rows
	
	document.getElementById('ifYesRow').style.display = "none";			// answers required line
	document.getElementById('descRow').style.display = "none";			// row for lit_text
	document.getElementById('plaintiffRow').style.display = "none";		// plaintiff top row
	document.getElementById('devRow').style.display = "none";
	document.getElementById('safetyRow').style.display = "none";
	
	// (n/a) controls
	document.getElementById('plaintiffRow2').style.display = "none";	// Also See included doc
	document.getElementById('dev_na').style.display = "none";
	document.getElementById('safety_na').style.display = "none";

	// special words, lines
	document.getElementById('litStmtMissing').style.display = "none";
	document.getElementById('litStmtThere').style.display = "none";
	document.getElementById('possible').style.display = "none";
	document.getElementById('plaintiff_na').style.display = "none";
	document.getElementById('litStmtThere').style.display = "none";
	document.getElementById('litStmtMissing').style.display = "none";
	document.getElementById('notactually').style.display = "none";
	
	if (val == 'N') {
		// set all sub-fields to (n/a) and hide them.
		document.getElementById('ca_lit_suits_filed_text').value = "(n/a)";
		RadioSet(document.adiCA5['ca_lit_plaintiff'], "A");
		RadioSet(document.adiCA5['ca_lit_dev'], "A");
		RadioSet(document.adiCA5['ca_lit_safety'], "A");
			
	} else if (val == 'S') {	// See included document
		// set all sub-fields to (See attached.) and hide them.
		document.getElementById('ca_lit_suits_filed_text').value = "(See included document.)";
		RadioSet(document.adiCA5['ca_lit_plaintiff'], "S");
		RadioSet(document.adiCA5['ca_lit_dev'], "S");
		RadioSet(document.adiCA5['ca_lit_safety'], "S");
		var stmt = <?php if ($lit_doc_there) echo 'true'; else echo 'false';?>;
		if (stmt) {
			document.getElementById('litStmtThere').style.display = "";
		} else {
			document.getElementById('litStmtMissing').style.display = "";
		}
		
		if (!(init)) {
			var txt = "Be sure that a current Litigation document is uploaded and it includes:\n"
				+ "(1) If the association is the Plaintiff or Defendant, and\n"
				+ "(2) The association's attorney's information.";
			alert(txt);
		}
		
	} else if (val == 'B') {	// See Note.
		// The note should include only POSSIBLE litigation, so other fields are not needed.
		// "(See note.)" is no longer a possible value for the sub-settings.
		if (notes == "(n/a)" || notes == "(See included document.)") {
			document.getElementById('ca_lit_suits_filed_text').value = '';
		}
		document.getElementById('descRow').style.display = "";
		RadioSet(document.adiCA5['ca_lit_plaintiff'], "A");
		RadioSet(document.adiCA5['ca_lit_dev'], "A");
		RadioSet(document.adiCA5['ca_lit_safety'], "A");
			
		document.getElementById('possible').style.display = "";
				
	} else {	// Yes
		// All sub-fields must show.
		document.getElementById('notactually').style.display = "";
		document.getElementById('ifYesRow').style.display = "";			// answers required line
		document.getElementById('descRow').style.display = "";			// row for lit_text
		document.getElementById('plaintiffRow').style.display = "";		// plaintiff top row
		document.getElementById('devRow').style.display = "";			// developer row
		document.getElementById('safetyRow').style.display = "";		// safety row
	
		if (notes == '(n/a)' || notes == "(See included document.)")
			document.getElementById('ca_lit_suits_filed_text').value = '';
		if (plaintiff == "S" || plaintiff == "A") 
			RadioSet(document.adiCA5['ca_lit_plaintiff'], "");
		if (dev == 'S' || dev == 'A')
			RadioSet(document.adiCA5['ca_lit_dev'], "");
		if (safety == 'S' || safety == 'A') 
			RadioSet(document.adiCA5['ca_lit_safety'], "");
	}	
	
	var cng = '';
	
	if (!(val == RadioGet(document.adiCA5['ca_lit_suits_filed']))) 				chg = 'suits filed, '
	if (!(notes == document.getElementById('ca_lit_suits_filed_text').value)) 	cng = cng + 'suits text, '
	if (!(plaintiff == RadioGet(document.adiCA5['ca_lit_plaintiff']))) 			cng = cng + 'plaintiff, ';
	if (!(dev == RadioGet(document.adiCA5['ca_lit_dev']))) 						cng = cng + 'developer, ';
	if (!(safety == RadioGet(document.adiCA5['ca_lit_safety']))) 				cng = cng + 'safety, ';
		
	if (cng > '') {
//		alert(cng);
		Changed();
		alert("We have set some values for the Litigation fields. (Some of those fields "
			+ "may not be visible now.)\n\n"
			+ "Be sure to click Save before leaving this page.");
	}
	
	// choose plaintiff_na to show.
	var val = RadioGet(document.adiCA5['ca_lit_suits_filed']);
	if (val == "B") {
		document.getElementById('plaintiff_na').style.display = "none";
	} else {
		document.getElementById('plaintiff_na').style.display = "";
	}
		
	
		
} // end of ChangedLit()

function ChangedMgmt()
{
	var val = document.getElementById("ca_mgmt_type").value;
	
	if (val == "Association Staff on Site" || val == "Self-Managed by Board of Directors") {
		document.getElementById("ca_mgmt_terminate_months").value = "(n/a)";	
		document.getElementById("ca_mgmt_terminate_months").disabled = true;	
		DisableAll(document.adiCA5["ca_mgmt_cam_monies"], "A");
		DisableAll(document.adiCA5["ca_mgmt_cam_reserves"], "A");
		DisableAll(document.adiCA5["ca_mgmt_cam_separate_accts"], "A");
	} else {
		document.getElementById("ca_mgmt_terminate_months").disabled = false;
		if (!(SelectItemThere(document.adiCA5["ca_mgmt_terminate_months"],"Select"))) {
			SelectItemAdd(document.adiCA5["ca_mgmt_terminate_months"],"Select","");
		}
		if (document.getElementById("ca_mgmt_terminate_months").value == "(n/a)") {
			document.getElementById("ca_mgmt_terminate_months").value = "";	
		}
		EnableAll(document.adiCA5["ca_mgmt_cam_monies"], "A");
		EnableAll(document.adiCA5["ca_mgmt_cam_reserves"], "A");
		EnableAll(document.adiCA5["ca_mgmt_cam_separate_accts"], "A");
		DisableOne(document.adiCA5["ca_mgmt_cam_monies"], "U");
		DisableOne(document.adiCA5["ca_mgmt_cam_reserves"], "U");
		DisableOne(document.adiCA5["ca_mgmt_cam_separate_accts"], "U");
	}
	
	if (val == "Association Staff on Site") {
		DisableAll(document.adiCA5["ca_mgmt_site"], "Y");
	} else if (val == "Self-Managed by Board of Directors") {
		DisableAll(document.adiCA5["ca_mgmt_site"], "N");
	} else {
		EnableAll(document.adiCA5["ca_mgmt_site"], "A");
	}		
	Changed();
}

function ChangedWithText(fld)
{
	ctl = document.adiCA5[fld];
	txt = document.getElementById(fld + "_text");
	val = RadioGet(ctl);
	id = '';
	if (fld == 'ca_legal_warranty')	 id = 'warrantyDetails';
	if (fld == 'ca_lit_judgements')  id = 'judgementDetails';
	if (fld == 'ca_lit_violations')  id = 'violationDetails';
	if (fld == 'ca_lit_environment') id = 'environmentDetails';
	if (fld == 'ca_lit_health')		 id = 'healthDetails';
	
	if (!(id > '')) {
		alert("function ChangedWithText(): Missing row id.");
		return;
	}

	document.getElementById(id).style.display="";
	txt.style.display = "";
	
	if (val == 'N') {
		txt.value = '(n/a)';
		if (id > '') document.getElementById(id).style.display="none";
	} else if (val == 'S') {
		txt.value = '(See included document.)';
		if (id > '') document.getElementById(id).style.display="none";
	} else {
		if (id > '') document.getElementById(id).style.display="";
		if (txt.value == '(n/a)' || txt.value == '(See included document.)') txt.value = '';
		txt.focus();
	}
	
	if (fld == "ca_lit_judgements") {
		if (val == 'N' || val == 'S') {
			document.getElementById('ca_lit_judgements_amt').value = "0.00";
			document.getElementById('judgementAmt').style.display = "none";
		} else {
			document.getElementById('judgementAmt').style.display = "";
			document.getElementById('ca_lit_judgements_amt').value = "";
		}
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

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiCA5);
	document.adiCA5.submit();
}

function ViewDoc()
{
	var path = "<?php echo $lit_doc_file;?>";
	if (path == "") {
		alert("No file path.");
		return;
	}
	var rand = Math.floor((Math.random() * 1000) + 1);
	path += "?r=" + rand;
	var opt = "status=0, menubar=1, toolbar=0, width=800, height=600, "
			+ "scrollbars=1, resizable=1";
	window.open (path, "doc" + rand, opt);
}

//-->
</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	th	{text-align:left; padding-top:15px; font-weight:bold; color:rgb(#a00000)}
	tr	{vertical-align: top}
	td	{padding-right:5px}
</style>

</head>
<body>
<div class="container">
<form name="adiCA5" action="adiCA5.php" method="post">

<?php 
	PageHeader("Association Settings 5");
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
<input type="hidden" name="ca_const_finished" id="ca_const_finished" value = "<?php echo $ca_const_finished;?>" />
<input type="hidden" name="ca_clients_id" id="ca_clients_id" value="<?php echo $ca_clients_id;?>" />
<input type="hidden" name="returnTo" id="returnTo" value="<?php echo $returnTo;?>" />
<input type="hidden" name="atty_name" id="atty_name" value="<?php echo $atty_name;?>" />
<input type="hidden" name="atty_company" id="atty_company" value="<?php echo $atty_company;?>" />
<input type="hidden" name="atty_addr" id="atty_addr" value="<?php echo $atty_addr;?>" />
<input type="hidden" name="atty_city" id="atty_city" value="<?php echo $atty_city;?>" />
<input type="hidden" name="atty_state" id="atty_state" value="<?php echo $atty_state;?>" />
<input type="hidden" name="atty_zip" id="atty_zip" value="<?php echo $atty_zip;?>" /> 
<input type="hidden" name="atty_phone" id="atty_phone" value="<?php echo $atty_phone;?>" />
<input type="hidden" name="atty_fax" id="atty_fax" value="<?php echo $atty_fax;?>" />
<input type="hidden" name="atty_email" id="atty_email" value="<?php echo $atty_email;?>" /> 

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
	            	<td class="largerblue" style="padding-top:5px">Legal Structure, Management, Litigation</td>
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

    <tr><th colspan="4">Legal Structure</th></tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Year incorporated.</td>
        <td>
        	<input type="text" name="ca_legal_year_incorp" id="ca_legal_year_incorp" size="12" onchange="ChangedIncorp()" value="<?php echo $ca_legal_year_incorp;?>" />&nbsp;&nbsp;
            <input type="checkbox" name="ukn_incorporated" id="ukn_incorporated" onclick="ChangedIncorpCk('ukn')" 
			<?php if ($ca_legal_year_incorp == "(unknown)") echo 'checked';?> />Unknown&nbsp;&nbsp;
            <input type="checkbox" name="not_incorporated" id="not_incorporated" onclick="ChangedIncorpCk('not')" 
			<?php if ($ca_legal_year_incorp == "(not incorporated)") echo 'checked';?> />Not Incorporated
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Month of annual meeting. </td>
        <td>
        	<select name="ca_legal_meeting_month" id="ca_legal_meeting_month" onchange="Changed()" >
<?php 			if (!$ca_legal_meeting_month > '') echo '<option value="" selected="selected">Select</option>';
				$ary = array("Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec", "n/a");           		OptionsFromArray($ary, $ca_legal_meeting_month); ?>
            </select>
        </td>
    </tr>
    <tr><th colspan="4">Assessment Liens &amp; Long-Term Transfer Fees</th></tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Is the association's assessment lien subordinate to mortgage holder lien?</td>
        <td>
             <input type="radio" name="ca_legal_lien_subordinate" id="ca_legal_lien_subordinate" value="Y" onclick="ChangedLien('Y')" <?php if ($ca_legal_lien_subordinate == "Y") echo "checked ";?>/> Yes&ensp;  
             <input type="radio" name="ca_legal_lien_subordinate" id="ca_legal_lien_subordinate" value="N" onclick="ChangedLien('N')" <?php if ($ca_legal_lien_subordinate == "N") echo "checked ";?>/> No&ensp;  
             <input type="radio" name="ca_legal_lien_subordinate" id="ca_legal_lien_subordinate" value="U" onclick="ChangedLien('U')" <?php if ($ca_legal_lien_subordinate == "U") echo "checked ";?>/> (Unknown)
        </td>
    </tr>
    <tr>
        <td colspan="1">&nbsp;</td>
        <td colspan="2">&emsp;If not, how many months priority does the association's lien have?</td>
        <td><input type="text" name="ca_legal_lien_assess_months" id="ca_legal_lien_assess_months" size="4" value="<?php echo $ca_legal_lien_assess_months;?>" /></td>
    </tr>

    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Are the homes/units subject to recorded long-term Transfer Fee Requirements payable to a third party that is unrelated to the association?</td>
        <td>
             <input type="radio" name="ca_legal_long_term_xfer" id="ca_legal_long_term_xfer" value="Y" 
onclick="Changed()" <?php if ($ca_legal_long_term_xfer == "Y") echo "checked ";?>/> Yes&ensp;  
             <input type="radio" name="ca_legal_long_term_xfer" id="ca_legal_long_term_xfer" value="N" 
onclick="Changed()" <?php if ($ca_legal_long_term_xfer == "N") echo "checked ";?>/> No  
        </td>
    </tr>
    
    <tr><th colspan="4">Qualified Warranty</th></tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Are the units or common elements covered by a qualified warranty?</td>
        <td>
             <input type="radio" name="ca_legal_warranty" id="ca_legal_warranty" value="Y" 
				onclick="ChangedWithText('ca_legal_warranty')" <?php if ($ca_legal_warranty == "Y") echo "checked ";?>/> Yes&ensp;  
             <input type="radio" name="ca_legal_warranty" id="ca_legal_warranty" value="N" 
				onclick="ChangedWithText('ca_legal_warranty')" <?php if ($ca_legal_warranty == "N") echo "checked ";?>/> No&ensp;  
             <input type="radio" name="ca_legal_warranty" id="ca_legal_warranty" value="S" 
				onclick="ChangedWithText('ca_legal_warranty')" <?php if ($ca_legal_warranty == "S") echo "checked ";?>/> (See included document.)  
        </td>
    </tr>
	<tr id="warrantyDetails">
		<td colspan="1">&nbsp</td>
		<td colspan="2" style="padding-left:10px">If so, enter a history of claims known to the association as having been made under the warranty.</td>
		<td><textarea name="ca_legal_warranty_text" id="ca_legal_warranty_text" 
				cols="50" rows="3" 
				onchange="Changed()"><?php echo $ca_legal_warranty_text;?></textarea> 
		</td>
	</tr>
	
	<tr><th colspan="4">Management</th></tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">How is the association managed?</td>
        <td>
        	<select name="ca_mgmt_type" id="ca_mgmt_type" onchange="ChangedMgmt()" >
<?php 			if (!$ca_mgmt_type > '') echo '<option value="" selected="selected">Select</option>';
				$sql = "SELECT `lu_value` FROM `lu_management` ORDER BY list_order";
				OptionsFromQuery($sql, 0, 0, $ca_mgmt_type);	?>
			</select>
		</td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Is there a community association manager on-site?</td>
        <td>
             <input type="radio" name="ca_mgmt_site" id="ca_mgmt_site" value="Y" onclick="Changed()" <?php if ($ca_mgmt_site == "Y") echo "checked ";?>/> Yes&ensp;
             <input type="radio" name="ca_mgmt_site" id="ca_mgmt_site" value="N" onclick="Changed()" <?php if ($ca_mgmt_site == "N") echo "checked ";?>/> No&ensp;  
             <input type="radio" name="ca_mgmt_site" id="ca_mgmt_site" value="A" onclick="Changed()" <?php if ($ca_mgmt_site == "A") echo "checked ";?>/> (n/a)
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">What is the term of the management contract?</td>
        <td>
        	<input type="text" name="ca_mgmt_contract_term" id="ca_mgmt_contract_term"
        	size="10" value="<?php echo $ca_mgmt_contract_term;?>" onchange="Changed()" />
            &nbsp;&nbsp;<span style="font-size: smaller">("1 Year", "6 Months", etc.)</span>
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">How many months notice are required to terminate the management contract without penalty to the association?</td>
        <td>
        	<select name="ca_mgmt_terminate_months" id="ca_mgmt_terminate_months" onchange="Changed()">
			<?php 
                $ary = array("0","1","2","3","4","5","6","7","8","9","10","11","12","(n/a)","(ukn)");
                if (!$ca_mgmt_terminate_months > '') {
                    $ca_mgmt_terminate_months = '';
                    echo '<option value="" selected="selected">Select</option>';
                }
                OptionsFromArray($ary, $ca_mgmt_terminate_months);
            ?>
        	</select>
			
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Does the management firm receive and disburse all operating funds?</td>
        <td style="vertical-align: bottom">
             <input type="radio" name="ca_mgmt_cam_monies" id="ca_mgmt_cam_monies" value="Y" onclick="Changed()" <?php if ($ca_mgmt_cam_monies == "Y") echo "checked ";?>/> Yes&ensp;  
             <input type="radio" name="ca_mgmt_cam_monies" id="ca_mgmt_cam_monies" value="N" onclick="Changed()" <?php if ($ca_mgmt_cam_monies == "N") echo "checked ";?>/> No&ensp;  
             <input type="radio" name="ca_mgmt_cam_monies" id="ca_mgmt_cam_monies" value="A" onclick="Changed()" <?php if ($ca_mgmt_cam_monies == "A") echo "checked ";?>/> (n/a)
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Does the management company have authority to draw checks on or to transfer funds from the association's reserve account without Board approval?</td>
        <td style="vertical-align:top">
             <input type="radio" name="ca_mgmt_cam_reserves" id="ca_mgmt_cam_reserves" value="Y" onclick="Changed()" <?php if ($ca_mgmt_cam_reserves == "Y") echo "checked ";?>/> Yes&ensp;  
             <input type="radio" name="ca_mgmt_cam_reserves" id="ca_mgmt_cam_reserves" value="N" onclick="Changed()" <?php if ($ca_mgmt_cam_reserves == "N") echo "checked ";?>/> No&ensp;  
             <input type="radio" name="ca_mgmt_cam_reserves" id="ca_mgmt_cam_reserves" value="A" onclick="Changed()" <?php if ($ca_mgmt_cam_reserves == "A") echo "checked ";?>/> (n/a)
        </td>
    </tr>
    <tr>
        <td><a id="lit"></a>&nbsp;</td>
        <td colspan="2">Does the management firm maintain separate accounts and records for each association?</td>
        <td style="vertical-align:top">
             <input type="radio" name="ca_mgmt_cam_separate_accts" id="ca_mgmt_cam_separate_accts" value="Y" onclick="Changed()" <?php if ($ca_mgmt_cam_separate_accts == "Y") echo "checked ";?>/> Yes&ensp; 
             <input type="radio" name="ca_mgmt_cam_separate_accts" id="ca_mgmt_cam_separate_accts" value="N" onclick="Changed()" <?php if ($ca_mgmt_cam_separate_accts == "N") echo "checked ";?>/> No&ensp; 
             <input type="radio" name="ca_mgmt_cam_separate_accts" id="ca_mgmt_cam_separate_accts" value="A" onclick="Changed()" <?php if ($ca_mgmt_cam_separate_accts == "A") echo "checked ";?>/> (n/a)
        </td>
    </tr>

    <tr><th colspan="4">Association Attorney</th></tr>
	<?php
	if ($ca_lit_attorney < 1) { ?>
		<tr><td colspan="1">&nbsp;</td>
		<td colspan="3"><b>Please select the attorney for this association.</b></td></tr><?php
	} ?>
	<tr>
		<td colspan="1">&nbsp;</td>
		<td colspan="3">
			<i>If the attorney you need is not listed, select "Add New Attorney" at bottom of list.</i>
		</td>
	</tr>
	<tr>
		<td colspan="1">&nbsp;</td>
		<td colspan="2">
			<select name="ca_lit_attorney" id="ca_lit_attorney" onchange="ChangedAtty()" <?php
				if ($canEdit == "N") echo ' readonly';?>>
				<optgroup label="">
					<option value="1"<?php if ($ca_lit_attorney == 1) echo " selected";?>>(Unknown)</option>
				</optgroup>
			<?php
				$sql = "SELECT atty_id, atty_company, atty_state FROM attorneys ";
				if ($attyAll == 'N' && $ca_state > '') 
					$sql .= "WHERE (atty_state = '**' OR atty_state = '" . $ca_state . "'"
						.	" OR atty_id = " . $ca_lit_attorney . ') AND atty_ID <> 1';
				$sql .= " ORDER BY atty_state, atty_company";
				OptionGroupsFromQuery($sql, 0, 1, $ca_lit_attorney, 2);
			?>
				<optgroup label="**">
					<option value="-2">Add New Attorney</option>
				</optgroup>
			</select>
		</td>
		<?php 
		if ($ca_state > '') {	?>
			<td>
				<input type="checkbox" name="attyAll" id="attyAll" 
					onclick="javascript: document.getElementById('returnTo').value='attyAll'; SubmitIt('')" <?php
					 if ($attyAll == 'Y') echo 'checked ';?>/>
				Include All States
			</td><?php 	
		} ?>
		</td>
	</tr>
	<?php
	if ($atty_name > '') { ?>
		<tr>
			<td colspan = "1">&nbsp;</td>
			<td><?php echo $atty_name;?></td>
		</tr><?php
	}
	if ($atty_addr > '') { ?>
		<tr>
 			<td colspan = "1">&nbsp;</td>
			<td><?php echo $atty_addr;?></td>
		</tr><?php
	}
	if ($atty_city > '') { ?>
		<tr>
 			<td colspan = "1">&nbsp;</td>
			<td><?php echo $atty_city . ", " . $atty_state . " " . $atty_zip;?></td>
		</tr><?php
	}
	if ($atty_phone > '') { ?>
		<tr>
 			<td colspan = "1">&nbsp;</td>
			<td><?php echo "Phone: " . $atty_phone;?></td>
		</tr><?php
	}
	if ($atty_fax > '') { ?>
		<tr>
 			<td colspan = "1">&nbsp;</td>
			<td><?php echo "Fax: " . $atty_fax;?></td>
		</tr><?php
	}
	if ($atty_email > '') { ?>
		<tr>
 			<td colspan = "1">&nbsp;</td>
			<td>
				<a href="mailto:<?php echo $atty_email;?>"><?php echo $atty_email;?></a>
			</td>
		</tr><?php
	} ?>
					
    
    <tr><th colspan="4">Lawsuits</th></tr>
    <tr>
        <td style="padding-top:5px">&nbsp;</td>
        <td colspan="2" style="padding-right:10px; padding-top:5px; vertical-align:top">
        	Is the association a plaintiff or defendant in any current litigation or administrative action <b><i><u>other than</u></i></b> assessment collection or a related foreclosure?
        </td>
        <td style="padding-bottom:0px; vertical-align:top">
             <input type="radio" name="ca_lit_suits_filed" id="ca_lit_suits_filed" value="Y"
             	onclick="ChangedLit()" 
             	<?php if ($ca_lit_suits_filed == "Y") echo "checked ";?>/> Yes&ensp;  
             <input type="radio" name="ca_lit_suits_filed" id="ca_lit_suits_filed" value="N" 
             	onclick="ChangedLit()" 
             	<?php if ($ca_lit_suits_filed == "N") echo "checked ";?>/> No&ensp;  
             <input type="radio" name="ca_lit_suits_filed" id="ca_lit_suits_filed" value="B" 
             	onclick="ChangedLit()" 
             	<?php if ($ca_lit_suits_filed == "B") echo "checked ";?>/> See Note&ensp;  
             <input type="radio" name="ca_lit_suits_filed" id="ca_lit_suits_filed" value="S" 
             	onclick="ChangedLit()" 
             	<?php if ($ca_lit_suits_filed == "S") echo "checked ";?>/> See Included Document
             <span id="litStmtMissing" style="color:red; font-size:80%">
    			<br><b><i>We do not show that a Litigation document has been uploaded.</i></b>
    		 </span>
    		 <span id="litStmtThere" class="adiblue" style="font-size=80%">
    		 	<br><b><i>The most recent Litigation document was uploaded <?php
    		 		echo $lit_doc_date; ?>.</i></b><?php
    		 		if (strlen($lit_doc_file) > 0) { ?>
    		 			&ensp;<i><a href="javascript: ViewDoc()">View</a></i><?php
    		 		} ?>
    		 </span> 
         	<span id="notactually" style="font-size:80%">
        		<br><b><i>If the suit has not actually been filed, select (See note) and describe.</i></b>
        	</span>
       </td>
    </tr>
    
    <tr id="ifYesRow">
        <td style="padding-top:10px">&nbsp;</td>
        <td colspan="3" class="adiblue" style="padding-top:10px">
        	<b>Answers to the following are required:</b>
        </td>
    </tr>
    <tr id="descRow">
        <td colspan="2" style="padding-top:5px; vertical-align:top">&nbsp;</td>
        <td style="padding-top:5px; vertical-align:top">What is the nature of the 
			<span id="possible" style="display:none"><b><i>possible </i></b></span>litigation?
		</td>
        <td style="padding-top:5px; vertical-align:top">
            <?php 
            	$t = nl2br($ca_lit_suits_filed_text);
            	$a = explode('<br />', $t);
				$x = count($a) + 1;
				foreach ($a as $l) {
					if (strlen($l) > 49) {
						$e = intval(strlen($l) / 49) + 1;
						$x = $x + $e;
					}
				}
//				if ($x > 5) $x = 5;
			?>
			<textarea name="ca_lit_suits_filed_text" id="ca_lit_suits_filed_text" 
				cols="50" rows="<?php echo $x;?>" 
				onchange="Changed()"><?php echo $ca_lit_suits_filed_text;?></textarea> 
        </td>
    </tr>
    
    <tr id="plaintiffRow">
        <td colspan="2" style="padding-top:5px">&nbsp;</td>
        <td style="padding-top:5px; vertical-align:top">
        	Is the association the Plaintiff or the Defendant?
        </td>
        <td style="padding-top:5px; vertical-align:top">
			<input type="radio" name="ca_lit_plaintiff" id="ca_lit_plaintiff" value="P" 
				onclick="Changed()" <?php if ($ca_lit_plaintiff == "P") echo "checked ";?>/> Plaintiff&ensp;
			<input type="radio" name="ca_lit_plaintiff" id="ca_lit_plaintiff" value="D" 
				onclick="Changed()" <?php if ($ca_lit_plaintiff == "D") echo "checked ";?>/> Defendant&ensp;
			<input type="radio" name="ca_lit_plaintiff" id="ca_lit_plaintiff" value="H" 
				onclick="Changed()" <?php if ($ca_lit_plaintiff == "H") echo "checked ";?>/> Both&ensp;(Multiple Cases)
		</td>	
    </tr>
	<tr id="plaintiffRow2">
		<td colspan="3">&nbsp;</td>
		<td style="vertical-align:top">
            <input type="radio" name="ca_lit_plaintiff" id="ca_lit_plaintiff" value="S" 
				onclick="Changed"<?php if ($ca_lit_plaintiff == "S") echo "checked ";?>/> (See included document.)&ensp;
 			<span id="plaintiff_na" style="display:none"> 
				<input type="radio" name="ca_lit_plaintiff" id="ca_lit_plaintiff" onclick="Changed()"
				 	value="A" <?php if ($ca_lit_plaintiff == "A") echo "checked ";?>/> (n/a)
			</span>
		</td>
	<tr>
    <tr id="devRow">
        <td colspan="2" style="padding-top:5px">&nbsp;</td>
        <td style="padding-right:10px; padding-top:5px; vertical-align:top">
        	Is the litigation against or by the developer?</td>
        <td style="padding-top:5px; vertical-align:top">
            <input type="radio" name="ca_lit_dev" id="ca_lit_dev" value="Y" onclick="Changed()" 
             	<?php if ($ca_lit_dev == "Y") echo "checked ";?>/> Yes&ensp;  
            <input type="radio" name="ca_lit_dev" id="ca_lit_dev" value="N" onclick="Changed()" 
             	<?php if ($ca_lit_dev == "N") echo "checked ";?>/> No&ensp;  
            <span id="dev_na" style="display:none">
				<input type="radio" name="ca_lit_dev" id="ca_lit_dev" value="S" onclick="Changed()"
					<?php if ($ca_lit_dev == "S") echo "checked ";?>/> (See included document.)&ensp;
				<input type="radio" name="ca_lit_dev" id="ca_lit_dev" value="A" onclick="Changed()"
					<?php if ($ca_lit_dev == "A") echo "checked ";?>/> (n/a) 
	        </span>  
       </td>
    </tr>
    <tr id="safetyRow">
        <td colspan="2" style="padding-top:5px">&nbsp;</td>
        <td style="padding-right:10px; padding-top:5px; vertical-align:top">
        	Is the litigation related to the safety, structural soundness or habitability of the project?
        </td>
        <td style="vertical-align:top; padding-top:5px">
             <input type="radio" name="ca_lit_safety" id="ca_lit_safety" value="Y" 
             	onclick="Changed()" <?php if ($ca_lit_safety == "Y") echo "checked ";?>/> Yes&ensp;  
             <input type="radio" name="ca_lit_safety" id="ca_lit_safety" value="N" 
             	onclick="Changed()" <?php if ($ca_lit_safety == "N") echo "checked ";?>/> No&ensp;
             <span id="safety_na" style="display:none">
				 <input type="radio" name="ca_lit_safety" id="ca_lit_safety" value="S" 
					onclick="Changed" <?php if ($ca_lit_safety == "S") echo "checked ";?>/> (See included document.)&ensp;
	             <input type="radio" name="ca_lit_safety" id="ca_lit_safety" value="A"
					onclick="Changed()" <?php if ($ca_lit_safety == "A") echo "checked ";?>/> (n/a)
             </span> 
        </td>  
    </tr>
     
    <tr><th colspan="4">Other Legal Matters</th></tr>
    <tr>
        <td style="padding-bottom:0px">&nbsp;</td>
        <td colspan="2" style="padding-right:10px; padding-bottom:0px">
        	Is the association currently in the process of foreclosing on any owner's home/unit?
        <td style="padding-bottom:0px; vertical-align: top">
             <input type="radio" name="ca_lit_foreclosure" id="ca_lit_foreclosure" value="Y" 
             	onclick="Changed()" <?php if ($ca_lit_foreclosure == "Y") echo "checked ";?>/> Yes&ensp;  
             <input type="radio" name="ca_lit_foreclosure" id="ca_lit_foreclosure" value="N" 
             	onclick="Changed()" <?php if ($ca_lit_foreclosure == "N") echo "checked ";?>/> No&ensp;
             <input type="radio" name="ca_lit_foreclosure" id="ca_lit_foreclosure" value="U" 
             	onclick="Changed()" <?php if ($ca_lit_foreclosure == "U") echo "checked ";?>/> Unknown
        </td>
    </tr> 
    <tr><td colspan="4" style="height: 5px"></td></tr>
    <tr>
        <td style="padding-bottom:0px">&nbsp;</td>
        <td colspan="2" style="padding-right:10px; padding-bottom:0px">
        	Are there any unsatisfied judgments against the association?
        </td>
        <td style="padding-bottom:0px; vertical-align: top">
             <input type="radio" name="ca_lit_judgements" id="ca_lit_judgements" value="Y" onclick="ChangedWithText('ca_lit_judgements')" <?php if ($ca_lit_judgements == "Y") echo "checked ";?>/> Yes&ensp;  
             <input type="radio" name="ca_lit_judgements" id="ca_lit_judgements" value="N" onclick="ChangedWithText('ca_lit_judgements')" <?php if ($ca_lit_judgements == "N") echo "checked ";?>/> No&ensp;  
             <input type="radio" name="ca_lit_judgements" id="ca_lit_judgements" value="S" onclick="ChangedWithText('ca_lit_judgements')" <?php if ($ca_lit_judgements == "S") echo "checked ";?>/> See Included Document
        </td>
    </tr>
    <tr id="judgementDetails">
        <td colspan="2" style="padding-top:0px">&nbsp;</td>
        <td style="padding-top:0px; vertical-align:top">Please describe:</td>
		<td><?php TextAreaCreate("ca_lit_judgements_text", $ca_lit_judgements_text);?></td>
	</tr>
    <tr id="judgementAmt">
    	<td colspan="2">&nbsp;</td>
    	<td style="padding-bottom:0px">
    		Total Dollar Amount:
    	</td>
    	<td style="padding-bottom:0px"><b>$</b>
    		<input type="text" name="ca_lit_judgements_amt" id="ca_lit_judgements_amt" 
    			size="10" style="text-align:right" onchange="ChangedJudgementsAmt()"
    			value="<?php 
    				if (is_numeric($ca_lit_judgements_amt)) {
    					echo number_format(floatval($ca_lit_judgements_amt), 2);
    				}?>" />
    	</td>
    </tr>
    <tr><td colspan="4" style="height: 5px"></td></tr>
    <tr>
        <td style="padding-bottom:0px">&nbsp;</td>
        <td colspan="2" style="padding-right:10px; padding-bottom:0px">
        	Are there any violations of statute or building code of which the association has been notified but remain uncorrected?</td>
        <td style="padding-bottom:0px; vertical-align: top">
             <input type="radio" name="ca_lit_violations" id="ca_lit_violations" value="Y" 
             	onclick="ChangedWithText('ca_lit_violations')" <?php if ($ca_lit_violations == "Y") echo "checked ";?>/> Yes&ensp;  
             <input type="radio" name="ca_lit_violations" id="ca_lit_violations" value="N" 
             	onclick="ChangedWithText('ca_lit_violations')" <?php if ($ca_lit_violations == "N") echo "checked ";?>/> No&ensp;
             <input type="radio" name="ca_lit_violations" id="ca_lit_violations" value="S" 
				onclick="ChangedWithText('ca_lit_violations')" <?php if ($ca_lit_violations == "S") echo "checked ";?>/> See Included Document
        </td>
    </tr>
    <tr id="violationDetails">
        <td colspan="1">&nbsp;</td>
        <td colspan="2">&emsp;Please describe.</td>
		<td><?php TextAreaCreate("ca_lit_violations_text", $ca_lit_violations_text);?></td>
    </tr>
    <tr><td colspan="4" style="height: 5px"></td></tr>
    <tr>
        <td style="padding-bottom:0px">&nbsp;</td>
        <td colspan="2" style="padding-right:10px; padding-bottom:0px">
        	Are there any uncorrected environmental violations that affect the association as a whole or any individual units?</td>
        <td style="padding-bottom:0px; vertical-align: top">
             <input type="radio" name="ca_lit_environment" id="ca_lit_environment" value="Y" onclick="ChangedWithText('ca_lit_environment')" <?php if ($ca_lit_environment == "Y") echo "checked ";?>/> Yes&ensp;  
             <input type="radio" name="ca_lit_environment" id="ca_lit_environment" value="N" onclick="ChangedWithText('ca_lit_environment')" <?php if ($ca_lit_environment == "N") echo "checked ";?>/> No&ensp;
             <input type="radio" name="ca_lit_environment" id="ca_lit_environment" value="S" onclick="ChangedWithText('ca_lit_environment')" <?php if ($ca_lit_environment == "S") echo "checked ";?>/> See Included Document             
        </td>
    </tr>
    <tr id="environmentDetails">
        <td colspan="1">&nbsp;</td>
        <td colspan="2">&emsp;Please describe.</td>
        <td><?php TextAreaCreate("ca_lit_environment_text", $ca_lit_environment_text);?></td>
    </tr>
	
    <tr>
        <td>&nbsp;</td>
        <td colspan="2"">
        	Are there any uncorrected health violations that affect the association as a whole or any individual units?</td>
        <td>
             <input type="radio" name="ca_lit_health" id="ca_lit_health" value="Y" onclick="ChangedWithText('ca_lit_health')" <?php if ($ca_lit_health == "Y") echo "checked ";?>/> Yes&ensp;  
             <input type="radio" name="ca_lit_health" id="ca_lit_health" value="N" onclick="ChangedWithText('ca_lit_health')" <?php if ($ca_lit_health == "N") echo "checked ";?>/> No&ensp;
             <input type="radio" name="ca_lit_health" id="ca_lit_health" value="S" onclick="ChangedWithText('ca_lit_health')" <?php if ($ca_lit_health == "S") echo "checked ";?>/> See Included Document             
        </td>
    </tr>
    <tr id="healthDetails">
        <td colspan="1">&nbsp;</td>
        <td colspan="2">&emsp;Please describe.</td>
        <td><?php TextAreaCreate("ca_lit_health_text", $ca_lit_health_text);?></td>
    </tr>

    <tr>
        <td colspan="4" style="padding-top:10px"><?php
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

<script type="text/javascript">

/* INITIALIZE CONTROLS
	If user is not allowed to edit, all controls are set "readOnly" but none of them
	are disabled.  This prevents having to watch changing values during the enabling/
	disabling process or setting values that should be changed based on other values.
*/

	var allowEdits = "<?php echo $canEdit;?>";
	ctlChanged = false;		// this is defined in adiInclude.js
	var dfltTxt = '';
	
	if (allowEdits == 'Y') {
		var fore = "<?php echo $foreclosures;?>";
		if (fore > '') alert(fore);
		
		var val= document.getElementById("ca_legal_year_incorp").value
		if (val == "(not incorporated)") {
			document.getElementById("ca_legal_year_incorp").disabled = true;
			document.getElementById("not_incorporated").checked = true;			// not a data field
			document.getElementById("ca_legal_meeting_month").disabled = true;
		} else {
			document.getElementById("not_incorporated").checked = false;		// not a data field
		}
		
		var val = document.getElementById("ca_mgmt_type").value;
		if (val == "Association Staff on Site" || val == "Self-Managed by Board of Directors") {
			if (!(document.getElementById("ca_mgmt_terminate_months").value == "(n/a)")) {
				document.getElementById("ca_mgmt_terminate_months").value = "(n/a)";
				ctlChanged = true;
				dfltTxt += " - Set management contract termination months to '(n/a)'.\n";
			}
			document.getElementById("ca_mgmt_terminate_months").disabled = true;	
			DisableAll(document.adiCA5["ca_mgmt_cam_monies"], "A");
			DisableAll(document.adiCA5["ca_mgmt_cam_reserves"], "A");
			DisableAll(document.adiCA5["ca_mgmt_cam_separate_accts"], "A");
			DisableAll(document.adiCA5["ca_mgmt_site"], "A");
				
		} else {
			if (document.getElementById("ca_mgmt_terminate_months").value == "(n/a)") {
				document.getElementById("ca_mgmt_terminate_months").value = "";
				ctlChanged = true;
				dfltTxt += " - Cleared management contract termination months.\n";
			}
			DisableOne(document.adiCA5["ca_mgmt_site"], "A");	
			DisableOne(document.adiCA5["ca_mgmt_cam_monies"], "A");
			DisableOne(document.adiCA5["ca_mgmt_cam_reserves"], "A");
			DisableOne(document.adiCA5["ca_mgmt_cam_separate_accts"], "A");
			DisableOne(document.adiCA5["ca_mgmt_cam_monies"], "U");
			DisableOne(document.adiCA5["ca_mgmt_cam_reserves"], "U");
			DisableOne(document.adiCA5["ca_mgmt_cam_separate_accts"], "U");
		}
		
		var val = RadioGet(document.adiCA5["ca_legal_lien_subordinate"]);
		if (val == 'Y') {
			if (!(document.getElementById("ca_legal_lien_assess_months").value == "(n/a)")) {
				document.getElementById("ca_legal_lien_assess_months").value = "(n/a)";
				ctlChanged = true;
				dfltTxt += " - Set lien months to '(n/a)'.\n";
			}
			document.getElementById("ca_legal_lien_assess_months").disabled = true;
			
		} else if (val == 'U') {
			if (!(document.getElementById("ca_legal_lien_assess_months").value == "(ukn)")) {
				document.getElementById("ca_legal_lien_assess_months").value = "(ukn)";
				ctlChanged = true;
				dfltTxt += " - Set management contract termination months to '(ukn)'.\n";
			}
			document.getElementById("ca_legal_lien_assess_months").disabled = true;
		}
				
		// Set buttons
		var app = "<?php if ($Approving) echo 'Y'; else echo 'N';?>";
		if (app == "Y") {
			document.getElementById('cmdNext').style.display = 'none';
			document.getElementById('cmdPrev').style.display = 'none';
		}			
		document.getElementById('cmdSave').disabled = true;
		document.getElementById('cmdCancel').disabled = true;
		
		HighlightBlankControls(document.adiCA5);
		
		if (ctlChanged || document.getElementById('saved').value == "N") Changed();
		
		var firstpass = "<?php if (isset($_POST['action'])) echo 'N'; else echo 'Y';?>";
		if (firstpass == "Y") {
			if (dfltTxt > '') { 
				dfltTxt = "We set the following defaults when loading this page:\n\n" 
					+ dfltTxt + "\nPlease verify those items and save the changes before leaving.";
				alert (dfltTxt);
			} else if (ctlChanged) {
				alert ("We have set some defaults when loading this page.  Please review the page\n"
					+ "and save the changes before leaving.");
			}
		}
			
	} else {
		// Make all controls except buttons readOnly.
		ReadOnlyAllControls(document.adiCA5);
		// Hide Save & Cancel
		document.getElementById('cmdSave').style.display = "none";
		document.getElementById('cmdCancel').style.display = "none";
		// Hide verification line
		document.getElementById('verified').style.display = "none";
	}
	
	ChangedLit(true);
		
	var val = "<?php echo $val;?>";
	if (val > '') alert(val);

	// hide unneeded text boxes	
	
	var val = RadioGet(document.adiCA5['ca_legal_warranty']);
	if (val == 'N' || val == 'S') {
		document.getElementById('warrantyDetails').style.display = "none";
	}
	var val = RadioGet(document.adiCA5['ca_lit_judgements']);
	if (val == 'N' || val == 'S') {
		document.getElementById('judgementDetails').style.display = "none";
		document.getElementById('judgementAmt').style.display = "none";
	}
	var val = RadioGet(document.adiCA5['ca_lit_violations']);
	if (val == 'N' || val == 'S') {
		document.getElementById('violationDetails').style.display = "none";
	}
	var val = RadioGet(document.adiCA5['ca_lit_environment']);
	if (val == 'N' || val == 'S') {
		document.getElementById('environmentDetails').style.display = "none";
	}
	var val = RadioGet(document.adiCA5['ca_lit_health']);
	if (val == 'N' || val == 'S') {
		document.getElementById('healthDetails').style.display = "none";
	}
	
	var actn = document.getElementById("action").value;
	if (actn == "saved") alert("Your changes have been saved.");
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
