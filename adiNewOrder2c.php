<?php
include_once("adiInclude.php");
SessionSet(false, "adiNewOrder2c");

/*
	This page allows the entry of the lender's information and, if needed, the HUD
	data.  If user is a lender, their info is loaded by the page into the lender fields.

	Lender data is stored as a bar-delimited field in the orders record.
	HUD data, when required, is stored in table lender_hud_data.

	2024-08-11 - Removed references to ADI.
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))			die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))		die("NewOrder: Restricted access.");
if ($_SESSION['sn_order'] != -1) 			die("You have reached NewOrder2c in error.  Please contact Tech Support.");

// Get/Set session vars.
$ut = $_SESSION['sn_user_type'];
$un	= $_SESSION['sn_user_id'];
$_SESSION['sn_new_order'] = "Y";
$_SESSION['sn_order'] = -1;

// This allows us or Client to complete an unfinished order for a customer.
if (isset($_SESSION['sn_new_order_user']) && $_SESSION['sn_new_order_user'] > 0) {
	$user = $_SESSION['sn_new_order_user'];
} else {
	$user = $un;
}

$ord_entered_by = $user;

// $err is fatal - back to main menu
// $msg creates pop-up that shows when page loads.
$err = '';
$msg = '';
$lnk = '';
$code = '';

// defaults
$addr = '';
$csz = '';
$php_formpath = '';
$js_formpath = '';
$forminfo = '';
$GSE = false;
$GSE_lender_name 	= '';
$GSE_lender_contact	= '';
$GSE_lender_addr 	= '';
$GSE_lender_csz		= '';
$GSE_lender_phone 	= '';
$GSE_lender_fax 	= '';
$GSE_lender_email 	= '';

// HUD Fields

$approval_type		= NullPost('approval_type');
$HUD_id		  		= NullPost('HUD_id', -1);
$HUD_Section3		= NullPost('HUD_Section3', "Y");
$HUD_Section4		= NullPost('HUD_Section4');
$HUD_FHA_Case 		= NullPost('HUD_FHA_Case');
$HUD_Review 		= NullPost('HUD_Review');
$HUD_Approval 		= NullPost('HUD_Approval');
$lender_FAHC 		= NullPost('lender_FAHC');
$submitter_type 	= NullPost('submitter_type');
$submitter_company 	= NullPost('submitter_company');
$submitter_name 	= NullPost('submitter_name');
$submitter_title	= NullPost('submitter_title');
$submitter_addr 	= NullPost('submitter_addr');
$submitter_city 	= NullPost('submitter_city');
$submitter_state 	= NullPost('submitter_state');
$submitter_zip 		= NullPost('submitter_zip');
$submitter_phone 	= NullPost('submitter_phone');
$submitter_fax	 	= NullPost('submitter_fax');
$submitter_email 	= NullPost('submitter_email');
$submitter_tax_ID 	= NullPost('submitter_tax_ID');
$submitter_FHA_ID 	= NullPost('submitter_FHA_ID');

$action = NullPost('action');
$ord_rqstr_email = NullPost('ord_rqstr_email');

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

// Get order data from orders_temp and forms tables.
$sql = "SELECT orders_temp.*, lender_uploads.*, lender_forms.* "
	.	"FROM orders_temp "
	.	"LEFT JOIN lender_forms ON ord_lender_id = lender_id "
	.	"LEFT JOIN lender_uploads ON ord_entered_by = uploads_user "
	.	"WHERE ord_entered_by = " . $user;
$qry = mysqli_query($conn, $sql);

if (!$qry) {
	trigger_error("Unable to retrieve order info: " . mysqli_error($conn) . '  SQL: ' . $sql);
	$err = "Unable to retrieve order info.  Please try completing your order later.  If the "
		 . "problem persists, contact Tech Support.";

} elseif (mysqli_num_rows($qry) == 0) {
	$err = "No incomplete order information found.  Please begin a new order.";
	mysqli_free_result($qry);

} else {
	$row = mysqli_fetch_assoc($qry);
	extract($row);
	mysqli_free_result($qry);

	$GSE = ($ord_lender_id == 16 || $ord_lender_id == 17);

	if ($ord_lender_id < 0) {
		// shouldn't be on this page
	} elseif ($ord_lender_id == 0) {
		$forminfo = "Uploaded Manual Lender Form";
		if (strlen($uploads_bank) > 0) $forminfo .= " for " . $uploads_bank;
	} else {
		$forminfo = $lender_name . " " . $lender_form . " (" . $lender_version . ")";
	}
}

if ($err == '') {
	if (isset($_POST['GSE_lender_name'])) {
		// get from the page
		$GSE_lender_name 	= NullPost('GSE_lender_name');
		$GSE_lender_contact	= NullPost('GSE_lender_contact');
		$GSE_lender_addr 	= NullPost('GSE_lender_addr');
		$GSE_lender_csz		= NullPost('GSE_lender_csz');
		$GSE_lender_phone 	= NullPost('GSE_lender_phone');
		$GSE_lender_fax 	= NullPost('GSE_lender_fax');
		$GSE_lender_email 	= NullPost('GSE_lender_email');

	} elseif (count(explode("|", $ord_lender_spcl_data)) == 7) {
		// get from the order record, if there  (returning to this page)
		$a = explode("|", $ord_lender_spcl_data);
		$GSE_lender_name 	= $a[0];
		$GSE_lender_contact	= $a[1];
		$GSE_lender_addr 	= $a[2];
		$GSE_lender_csz		= $a[3];
		$GSE_lender_phone 	= $a[4];
		$GSE_lender_fax 	= $a[5];
		$GSE_lender_email 	= $a[6];

	} elseif ($ord_rqstr_id > 0) {
		// get from user record
		$sql = "SELECT * FROM users WHERE user_id = " . $ord_rqstr_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("User query failed:\n  Error: " . mysqli_error($conn)
				. "\n  SQL: " . $sql . "\n");
		} else {
			if (mysqli_num_rows($qry) == 1) {
				$row = mysqli_fetch_assoc($qry);
				$row = ReadPrep($row);
				extract($row);

				$name = trim($user_first . " " . $user_last);
				if ($user_gen > '') $name .= ", " . $user_gen;
				$csz = $user_city . ", " . $user_state . " " . $user_zip;

				$GSE_lender_name 	= $user_company;
				$GSE_lender_contact	= $name;
				$GSE_lender_addr 	= $user_address;
				$GSE_lender_csz		= $csz;
				$GSE_lender_phone 	= $user_phone_pri;
				$GSE_lender_fax		= '';
				$GSE_lender_email 	= $user_email;
			} else {
				trigger_error("Requestor with ID > 0 was not found in users table. ID was "
					. $ord_rqstr_id);
				$err = "We had an issue retrieving data. Please advise Tech Support.";
				$action = '';
				// initialize to prevent more errors being logged.
				$GSE_lender_name 	= '';
				$GSE_lender_contact	= '';
				$GSE_lender_addr 	= '';
				$GSE_lender_csz		= '';
				$GSE_lender_phone 	= '';
				$GSE_lender_fax 	= '';
				$GSE_lender_email 	= '';
			} // end of not only 1 record returned
			mysqli_free_result($qry);
		} // end of good query
	} // end of load user info
} // end of no error

if ($err == '' && stripos($GSE_lender_name, "fannie") !== false) {
	$GSE_lender_name = '';
}

$old_name = $GSE_lender_name;
$old_addr = $GSE_lender_addr;
$old_csz  = $GSE_lender_csz;
$old_contact = $GSE_lender_contact;
$old_email = $GSE_lender_email;

// Fetch HUD Data
if ($err == '' && !isset($_POST['action'])
		&& ($ord_lender_id == 114 || $ord_lender_id == 115)) {
	// Fetch any existing HUD record.
	$sql = 'SELECT * FROM lender_hud_data '
		.	'WHERE HUD_ord = -1 AND HUD_entered_by = ' . $ord_entered_by;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Query for HUD data failed:\n  Error: " . mysqli_error($conn)
			. "\n  SQL: " . $sql . "\n");
		$err = "Query for any existing HUD data failed. Please advise Tech Support.";
		$action = '';
	} else {
		$rows = mysqli_num_rows($qry);
		if ($rows == 0) {
			// NullPosts, above, initialized
		} elseif ($rows == 1) {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
			// For 9991, Section3 is now always 'Y'.
			if ($ord_lender_id == 115) $HUD_Section3 = 'Y';
		} else {
			trigger_error("Mulitple (" . $rows . ") HUD records returned:\n  SQL:  " . $sql . "\n");
			$err = "Error retrieving data. Please advise Tech Support.";
			$action = '';
		}
		mysqli_free_result($qry);
	} // end of good query
} // end of initial load and HUD form.

if ($err == '' && strlen($approval_type) == 0) {
	if ($HUD_Section4 == 'Y') {
		$approval_type = "S";
	} elseif ($HUD_Section4 == "N") {
		$approval_type = "L";
	} else {
		// it remains blank
	}
}

// Clent & CA data.
if ($err == '') {
	$sql= "SELECT cam.cam_id, cam.cam_code, cam.cam_name, cam.cam_alias, "
		. "ca1.ca_name, ca7.ca_ins_reporting, ca9.ca_loan_ineligible6, "
		. "ca9.ca_loan_FHA, ca9.ca_loan_FHA_id, ca9.ca_loan_FHA_expire "
		. "FROM cam "
		. "LEFT JOIN ca1 ON cam.cam_id = ca1.ca_cam "
		. "LEFT JOIN ca7 ON ca1.ca_id = ca7.ca_id "
		. "LEFT JOIN ca9 ON ca1.ca_id = ca9.ca_id "
		. "WHERE cam_id = " . $ord_cam . " AND ca1.ca_id = " . $ord_ca;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Unable to retrieve supplemental info: " . mysqli_error($conn) . '  SQL: ' . $sql);
		$err = "Unable to retrieve needed info.  Please try completing your order later.  If the "
			 . "problem persists, contact Tech Support.";
	} else {
		if (mysqli_num_rows($qry) > 0) {
			$row = mysqli_fetch_assoc($qry);
			$row = ReadPrep($row);
			extract($row);
			$camname = HTMLPrep($cam_name);
			$assnname = HTMLPrep($ca_name);
		} else {
			$camname = '';
			$assnname = '';
			trigger_error("No CAM/CA data returned.\n  SQL: " . $sql . "\n");
			$err = "Needed data not available. Please try again later.";
			$action = '';
		}
		mysqli_free_result($qry);
	}
}

// Build paths for locating/viewing form, one for PHP and one for JS.
$js_formpath = $siteURL . '/'; // RAY-URLS 2021-11-10

if ($err == '') {
	if ($ord_lender_id == 0) {
		$php_formpath = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/forms/"
			. $ord_entered_by . "_BlankLender.pdf";
		if (!file_exists($php_formpath)) {
			$msg = "We could not locate the form you uploaded. Please upload it again.";
			$action = "badmanual";
		} else {
			$js_formpath .= "/clients/" . $cam_code . "/" . $ord_ca . "/forms/"
				. $ord_entered_by . "_BlankLender.pdf";
		}
		clearstatcache(true);

	} else {
		$php_formpath = $siteroot . "/samples/" . $lender_file;
		if (!file_exists($php_formpath)) {
			$msg = "We encountered an error locating the form you selected. Please advise Tech Support."
			 . "\\n" . $php_formpath;
			$action = "keep";
		} else {
			$js_formpath .= "/samples/" . $lender_file;
		}
		clearstatcache(true);
	} // end of setting form view path
}

// Format home address for display.
if ($err == '') {
	$addr = trim($ord_home_house . " " . $ord_home_street);
	if ($ord_home_unit > '') $addr .= " # " . $ord_home_unit;
	if ($ord_home_city > '') $csz = $ord_home_city;
	else $csz = '';
	if ($csz > '') $csz .= ", ";
	$csz .= $ord_home_state;
	$csz = trim($csz . " " . $ord_home_zip);
}

// ACTIONS

if ($err == '' && $action == "continue") {
	$ok = true;
	// validate input.
	if ($GSE_lender_name > '' &&
		$GSE_lender_contact > '' &&
		$GSE_lender_addr > '' &&
		$GSE_lender_csz > '' &&
		$GSE_lender_phone > '' &&
		$GSE_lender_email > '') {
		// its ok
	} else {
		$ok = false;
	}

	if (!$ok) {
		$msg .= "All lender fields except fax are required.\\n";
		$action = "";
	} elseif (!validEmail($GSE_lender_email, "adiNewOrder2c")) {
		$msg .= "The email address you entered is invalid. The reason given was\\n  "
			. $_SESSION['sn_error'] . "\\n";
		$_SESSION['sn_error'] = '';
		$GSE_lender_email = '';
		$ok = false;
		$action = '';
	}

	if ($ok && $ord_lender_id == 115) {
		// HUD-9991
		$ttxt = '';
		if (strlen($approval_type) == 0) {
			$ttxt = "You must select an Approval Type";
		}
		if (strlen($HUD_FHA_Case) == 0) {
			if ($ttxt > '') $ttxt .= " and provide the FHA Case Number";
			else $ttxt = "You must provide the FHA Case Number";
		}
		if (strlen($ttxt) > 0) {
			$msg .= $ttxt . " for the HUD-9991.\\n";
			$ok = false;
			$action = '';
		} else {
			$HUD_Section3 = 'Y';
			if ($approval_type == 'S') {
				$HUD_Section4 = 'Y';
			} else {
				$HUD_Section4 = 'N';
			}
		}
	} // end of HUD-9991 tests.

	if ($ok && $ord_lender_id == 114) {
		// HUD-9992
		$a = array("HUD_Review", "HUD_Approval", "submitter_type", "submitter_email",
			"submitter_name", "submitter_title", "submitter_company", "submitter_addr", "submitter_city",
			"submitter_state", "submitter_zip", "submitter_phone", "submitter_tax_ID",
			"submitter_FHA_ID");
		foreach ($a as $f) {
			if (strlen($$f) < 2) {
				$ok = false;
				break;
			}
		}
		if ($submitter_state == '--' || $submitter_state == "??") $ok = false;
		if (!$ok) {
			$msg .= "All of the HUD fields except fax are required.\\n";
			$action = "";

		} elseif (!validEmail($submitter_email, "adiNewOrder2c")) {
			$msg .= "The submitter email address you entered is invalid. The reason given was\\n  "
				. $_SESSION['sn_error'] . "\\n";
			$_SESSION['sn_error'] = '';
			$submitter_email = '';
			$action = '';
		}
	} // end of 114
}

if ($err == '' && ($action == 'keep' || $action == 'continue')) {
	$code =
		$GSE_lender_name . "|" .
		$GSE_lender_contact . "|" .
		$GSE_lender_addr . "|" .
		$GSE_lender_csz . "|" .
		$GSE_lender_phone . "|" .
		$GSE_lender_fax . "|" .
		$GSE_lender_email;
	$sql = "UPDATE orders_temp SET "
		 . 'ord_lender_spcl_data = "' . $code . '" '
		 . "WHERE ord_entered_by = " . $ord_entered_by;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed when updating order with lender info:\n  Error: "
			. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		$err = "Failed when updating your order's data. Please contact Tech Support.";
		$action = '';
	}
	if ($ord_lender_id == 114 || $ord_lender_id == 115) {
		if ($HUD_id > 0) {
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
			$sql = "INSERT INTO lender_hud_data "
				. "( HUD_ord, HUD_entered_by, HUD_Section3, HUD_Section4, HUD_FHA_Case,"
				. " HUD_Review, HUD_Approval, lender_FAHC, submitter_type, submitter_name, "
				. "submitter_title, submitter_company, submitter_addr, submitter_city, submitter_state, "
				. "submitter_zip, submitter_phone, submitter_fax, submitter_email, "
				. "submitter_tax_ID, submitter_FHA_ID ) "
				. 'SELECT -1, ' . $ord_entered_by . ', "' . $HUD_Section3 . '", "'
				. $HUD_Section4 . '", "' . $HUD_FHA_Case . '", "' . $HUD_Review . '", "'
				. $HUD_Approval . '", "' . $lender_FAHC . '", "' . $submitter_type . '", "'
				. $submitter_name . '", "' . $submitter_title . '", "'. $submitter_company . '", "'
				. $submitter_addr . '", "' . $submitter_city . '", "' . $submitter_state . '", "'
				. $submitter_zip . '", "' . $submitter_phone . '", "' . $submitter_fax . '", "'
				. $submitter_email . '", "' . $submitter_tax_ID . '", "' . $submitter_FHA_ID . '"';
		}
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed when adding/updating HUD info:\n  Error: "
				. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
			$err = "Failed when adding/updating the special HUD information. "
				.	"Please contact Tech Support.";
			$action = '';
		} // end of bad HUD query
	}

	if ($action == 'continue') {
		$lnk = "adiNewOrder3.php";
		$action = "goto";
	}
} // end of action = continue


if ($err == '' && $action == "delete") {
	// Reset session var.
	$_SESSION['sn_new_order'] = "N";

	// Delete the orders_temp record.
	$sql = "DELETE FROM orders_temp WHERE ord_entered_by = " . $ord_entered_by;
	$qry = mysqli_query($conn, $sql);

	// Delete any lender_HUD_data record.
	$sql = "DELETE FROM lender_hud_data "
		.	"WHERE HUD_ord = -1 AND HUD_entered_by = " . $ord_entered_by;
	$qry = mysqli_query($conn, $sql);

	// Go to main page.
	$action = 'goto';
	$lnk = "adiMain.php";
}

if ($err == '' && $action == "keep") {
	$_SESSION['sn_new_order'] = "N";
	$action = 'goto';
	$lnk = "adiMain.php";
}

if ($err == '' && ($action == "newlender" || $action == "badmanual")) {
	$action = 'goto';
	$lnk = "adiNewOrder2a.php";
}

if ($ord_lender_id == -2) {
	trigger_error("On page NewOrder2c when no lender form selected. "
		. "User was ID " . $ord_entered_by);
	$action = 'goto';
	$lnk = "adiNewOrder2a.php";
}

if ($ord_lender_id == -1) {
	trigger_error("On page NewOrder2c when standard form selected. "
		. "User was ID " . $ord_entered_by);
	$action = 'goto';
	$lnk = "adiNewOrder3.php";
}

if ($err == '' && $action == "newreport") {
	$action = 'goto';
	$lnk = "adiNewOrder2.php";
}

if ($ord_lender_id == 114) 		$HUD_type = "HUD-9992";
elseif ($ord_lender_id == 115) 	$HUD_type = "HUD-9991";
else $HUD_type = '';

mysqli_close($conn);

if ($err > "") $_SESSION['sn_new_order'] = "N";
$sn_user_cam = $_SESSION['sn_user_cam'];	// used below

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

<title>Lender Details</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var msg = "<?php echo $msg;?>";
if (msg > '') alert(msg);

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function Cancelled()
{
	var msg = "If we cancel this order, all of the information you have "
			+ "entered so far will be lost.\n\n"
			+ "Click 'OK' to quit now or 'Cancel' to continue with this order.";
	if (confirm(msg)) {
		SubmitIt('delete');
	}
}

function Changed()
{
	document.getElementById('cmdContinue').disabled = true;

	var id = "<?php echo $ord_lender_id;?>";
	var bad = false;
	var corelogic = false;
	var t = '';
	var fld = '';
	var txt = '';

	// check all but fax
	var a = ['GSE_lender_name', 'GSE_lender_addr', 'GSE_lender_csz',
		'GSE_lender_contact', 'GSE_lender_phone', 'GSE_lender_email'];

	for (i=0; i < a.length || bad; i++) {
		t = document.getElementById(a[i]).value;
		if (t.length == 0) {
			bad = true;
			break;
		} else {
			fld = '';
			if (a[i] == 'GSE_lender_name') fld = "lender's name";
			if (a[i] == 'GSE_lender_addr') fld = "address";
			if (a[i] == 'GSE_lender_csz')  fld = "city/state/zip";
			if (a[i] == 'GSE_lender_contact')	fld = "contact's name";

			if (t.length < 5) {
				txt = "A minimum of 5 characters is required";
				if (fld > '') txt = txt + " for the " + fld;
				txt = txt + ".";
				alert(txt);
				document.getElementById("OLD" + a[i]).value = '';
				bad = true;
				break;

			} else {
				var b = t.split(" ");
				if (a[i] == 'GSE_lender_contact' && b.length < 2) {
					alert("Please provide both the first and last name for the contact.");
					bad = true;
					break;
				} else if (a[i] == 'GSE_lender_addr' || a[i] == 'GSE_lender_csz') {
					if (b.length < 3) {
						alert("The " + fld + " should be at least 3 words.");
						bad = true;
						break;
					}
					if (a[i] == 'GSE_lender_csz') {
						var mytxt = '';
						for (xx=0; xx<b.length; xx++) {
							if (b[xx].length == 2) {
								b[xx] = b[xx].toUpperCase();
							}
							mytxt = mytxt + " " + b[xx];
						} // end of xx for
						document.getElementById('GSE_lender_csz').value = LTrim(mytxt);
					}
				} else {
					// field not tested here
				}
			} // end of length > 5

			if (!(bad)) {
				t = t.toLowerCase();
				if (t.indexOf("corelogic") > -1 || t.indexOf("condosafe") > -1
				||  t.indexOf("core logic")> -1 || t.indexOf("condo safe") > -1) {
					document.getElementById(a[i]).value = '';
					document.getElementById("OLD" + a[i]).value = '';
					alert("You may not use Corelogic's information here. "
						+ "It must be for the institution funding the transaction.");
					bad = true;
					break;
				}
			} // end of not bad
		} // end of length > 0
	} // end of main for

	if (!(bad) && (id == 114 || id == 115) ) {
		if (id == 114) {
			var a = ['lender_FAHC', 'submitter_type',
				'submitter_name', 'submitter_title', 'submitter_company', 'submitter_addr',
				'submitter_city', 'submitter_state', 'submitter_zip', 'submitter_phone',
				'submitter_email', 'submitter_tax_ID', 'submitter_FHA_ID'];
		} else {
			// 115
			var a = ['lender_FAHC', 'HUD_FHA_Case'];
		}
		for (x=0; x<a.length; x++) {
			t = document.getElementById(a[x]).value;
			if (t.length == 0) {
				bad = true;
				break;
			}
		}
		if (id == 114) {
			if (RadioGet(document.adiNewOrder2c['HUD_Review']) == '') {
				bad = true;
				document.getElementById('reviewRadios').style.backgroundColor = 'yellow';
			} else {
				document.getElementById('reviewRadios').style.backgroundColor = 'white';
			}
			if (RadioGet(document.adiNewOrder2c['HUD_Approval']) == '') {
				bad = true;
				document.getElementById('RAPradios').style.backgroundColor = 'yellow';
			} else {
				document.getElementById('RAPradios').style.backgroundColor = 'white';
			}
		}
		if (id == 115) {
			if (RadioGet(document.adiNewOrder2c['approval_type']) == '') {
				bad = true;
				document.getElementById('approvalRadios').style.backgroundColor = 'yellow';
			} else {
				document.getElementById('approvalRadios').style.backgroundColor = 'white';
			}
		}
	} // end of 114 or 115

	if (!(bad)) document.getElementById('cmdContinue').disabled = false;

	HighlightBlankControls(document.adiNewOrder2c);

	if (!(document.getElementById('GSE_lender_fax').value > '') && !(id == 115)) {
		document.getElementById('GSE_lender_fax').style.backgroundColor = "LightBlue";
	}
	if (!(document.getElementById('submitter_fax').value > '')) {
		document.getElementById('submitter_fax').style.backgroundColor = "LightBlue";
	}
	if (id == 114) {
		if (RadioGet(document.adiNewOrder2c['HUD_Review']) == '') {
			document.getElementById('reviewRadios').style.backgroundColor = 'yellow';
		} else {
			document.getElementById('reviewRadios').style.backgroundColor = 'white';
		}
		if (RadioGet(document.adiNewOrder2c['HUD_Approval']) == '') {
			document.getElementById('RAPradios').style.backgroundColor = 'yellow';
		} else {
			document.getElementById('RAPradios').style.backgroundColor = 'white';
		}
		if (RadioGet(document.adiNewOrder2c['submitter_type']) == '') {
			document.getElementById('typesLeft').style.backgroundColor = 'yellow';
			document.getElementById('typesMid').style.backgroundColor = 'yellow';
			document.getElementById('typesRight').style.backgroundColor = 'yellow';
		} else {
			document.getElementById('typesLeft').style.backgroundColor = 'white';
			document.getElementById('typesMid').style.backgroundColor = 'white';
			document.getElementById('typesRight').style.backgroundColor = 'white';
		}
	}
	if (id == 115) {
		if (RadioGet(document.adiNewOrder2c['approval_type']) == '') {
			document.getElementById('approvalRadios').style.backgroundColor = 'yellow';
		} else {
			document.getElementById('approvalRadios').style.backgroundColor = 'white';
		}
	}
}

function ChangedApprovalType(init)
{
	if (init == undefined) init = false;
	var val = RadioGet(document.adiNewOrder2c['approval_type']);
	var fha = "<?php echo $ca_loan_FHA;?>";
	if (fha == 'N') {
		document.getElementById('FHA_N').style.display = '';
		if (val == "S") {
			document.getElementById('FHA_Spot').style.display = '';
			document.getElementById('HUD_Section4').value = 'Y';
		} else {
			document.getElementById('FHA_Spot').style.display = 'none';
		}
	} else {
		document.getElementById('FHA_N').style.display = 'none';
	}
	if (!(init)) Changed();
}

function ChangedEmail(fld)
{
	if (fld == undefined) {
		alert("Missing field identifier.");
		return;
	}

	ctl = document.getElementById(fld);
	var tst = trim(ctl.value.toLowerCase());

	// requestor email is used to complete submitter email.
	if (fld == 'ord_rqstr_email') {
		fld = 'submitter_email';
		ctl = document.getElementById('submitter_email');
	}
	ctl.value = tst;
	var lend = "<?php echo $ord_lender_id;?>";
	var ut = "<?php echo $ut;?>";

	if (tst > '') {
		var r = verifyEmail(tst);
		if (r > '') {
			alert("That email address appears to be invalid. Reason:\n  " + r);
			ctl.value = '';
			document.getElementById('cmdContinue').disabled = true;
			ctl.style.backgroundColor = "yellow";
			Changed();
			return;
		}
		var xmlhttp;
		xmlhttp = new XMLHttpRequest();
		xmlhttp.onreadystatechange=function() {
			if (xmlhttp.readyState==4 && xmlhttp.status==200) {
			    txt = trim(xmlhttp.responseText);
			    if (txt.substring(0,4) == "JSON") return;

				// User email was found. Clear/set the other fields for that email.
				// If user_notes contains a cr/lf, an error occurs when parsing.
				txt = txt.replace("\n", "<br>");
				var U = JSON.parse(txt);
				if (!(U.user_type == "Public User")) {
					alert("That email address cannot be used here.");
					ctl.value = '';
					Changed();
					return;
				}
				if (!(U.user_active == 'A')) {
					if (!(confirm("That user's account is not active, so their "
							+ "information may not be up to date.\n\n"
							+ "If you still want to load that person's info, click OK "
							+ "but be sure to verify what is shown.\n\n"
							+ "Otherwise, click Cancel and try a different email."))) {
						ctl.value = '';
						Changed();
						return;
					}
				}

				// build user's full name.
				var fullname = trim(U.user_sal + " " + U.user_first);
				fullname = trim(fullname + " " + U.user_middle);
				fullname = trim(fullname + " " + U.user_last);
				if (U.user_gen > '') fullname += ", " + U.user_gen;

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
					if (rel == "Lender") {
						RadioSet(document.adiNewOrder2c['submitter_type'], "Mortgagee");
						if (document.getElementById('GSE_lender_email').value == U.user_email) {
							document.getElementById('submitter_fax').value =
								document.getElementById('GSE_lender_fax').value;
						}
					} else if (rel == "Attorney") {
						RadioSet(document.adiNewOrder2c['submitter_type'], "Attorney");
					}
				} else {
					var csz = U.user_city + ", " + U.user_state + " " + U.user_zip;
					rel = U.user_relationship;
					if (!(rel == "Lender")) {
						alert("Only a Lender's email is allowed here and that person is not "
							+ "registered with us as a Lender.");
						ctl.value = '';
						Changed();
						return;
					}
					document.getElementById('GSE_lender_contact').value = fullname;
					document.getElementById('GSE_lender_name').value = U.user_company;
					document.getElementById('GSE_lender_addr').value = U.user_address;
					document.getElementById('GSE_lender_csz').value = csz;
					document.getElementById('GSE_lender_phone').value = U.user_phone_pri;
				}
				Changed();
			} // end of good return
		} // end of callback function.

		xmlhttp.open("GET","ajax_user_data.php?eml=" + tst, true);
		xmlhttp.send();
	} // end of email > ''.
} // end of ChangedEmail.

function ChangedText(fld)
{
	if (!(fld == undefined)) {
		var ctl = document.getElementById(fld);
		var old = document.getElementById("OLD" + fld).value;
		var now = ctl.value;
		now = now.replace('  ', ' ');
		now = now.replace('  ', ' ');
		now = trim(now);
		if (old > '') {
			// leave as edited
			ctl.value = now;
		} else {
			// make mixed case
			ctl.value = PCase(now);
		}
		document.getElementById("OLD" + fld).value = ctl.value;
	}
	Changed();
}

function ChangedText2(fld)
{
	if (!(fld == undefined)) {
		var ctl = document.getElementById(fld);
		var old = ctl.oldvalue;
		if (old > '') {
			// don't pcase
		} else {
			// make mixed case
			ctl.value = ctl.value.toLowerCase();
			ctl.value = PCase(ctl.value);
		}
		Changed();
	}
}

function ChangedPhone(ctlName)
{
	if (!(ctlName == undefined)) {
		var ctl = document.getElementById(ctlName);
		var txt = verifyPhone(ctl.value);
		if (txt == "bad") {
			ctl.value = '';
			alert("That phone number is invalid.");
		} else {
			ctl.value = txt;
		}
	}
	if (txt == "(866) 774-3282" || txt.substr(0,9) == "(877) 699") {
		alert("The phone number must be for the institution funding the transaction.");
		ctl.value = '';
	}

	Changed();
}

// These functions are for the HUD 9991 & 9992.

function Changed_FAHC()
{

	var ctl = document.getElementById('lender_FAHC');
	var val = ctl.value;
	var val = ctl.value;
	if (val > '') {
		val = val.toLowerCase();
		if (!(val.length == 10) || isNaN(parseInt(val)) ) {
			alert('The FHA Lender ID should be 10 numeric characters.');
			ctl.value = '';
		} else if (val == "1234567890" || val == "0123456789"
			 	|| val == "9876543210" || val == "0987654321") {
			alert('That number appears to be bogus. Please enter a valid one.');
			ctl.value = '';
		}
	}
	Changed();
}

function Changed_FHA_ID()
{
	var ctl = document.getElementById('submitter_FHA_ID');
	var val = ctl.value;
	var sbmt = RadioGet(document.adiNewOrder2c['submitter_type']);
	if (sbmt == "Mortgagee") {
		if (!(val.length == 10) || isNaN(parseInt(val)) ) {
			alert("The FHA Lender ID should be 10 digits.");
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
		if (val.indexOf("pend") > -1) {
			ctl.value = "(Pending)";
		} else if (!(val.length == 10) || isNaN(parseInt(val)) ) {
			alert('The FHA Case Number should be 10 numeric characters. If it has '
				+ 'not yet been assigned, enter "Pending".');
			ctl.value = '';
		} else if (val == "1234567890" || val == "0123456789"
			 	|| val == "9876543210" || val == "0987654321") {
			alert('That case number appears to be bogus. Please enter a valid one.');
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
	if (type == 'rqstr') {
		ChangedEmail('ord_rqstr_email');

	} else if (type == 'lender') {
		// no title in GSE data
		document.getElementById('submitter_email').value =
			document.getElementById('GSE_lender_email').value;
		document.getElementById('submitter_company').value =
			document.getElementById('GSE_lender_name').value;
		document.getElementById('submitter_name').value =
			document.getElementById('GSE_lender_contact').value;
		document.getElementById('submitter_addr').value =
			document.getElementById('GSE_lender_addr').value;
		document.getElementById('submitter_phone').value =
			document.getElementById('GSE_lender_phone').value;
		document.getElementById('submitter_fax').value =
			document.getElementById('GSE_lender_fax').value;
		var csz = document.getElementById('GSE_lender_csz').value;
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
		}
		document.getElementById('submitter_FHA_ID').value =
			document.getElementById('lender_FAHC').value;

		RadioSet(document.adiNewOrder2c['submitter_type'], "Mortgagee");

	} else {
		alert("Bad type.");
	}
	Changed();
}

function ChangedSubmitType()
{
	var val = RadioGet(document.adiNewOrder2c['submitter_type']);
	if (val == "Mortgagee") {
		// copy lender info
		document.getElementById('submitter_FHA_ID').disabled = false;
		HUD_Copy('lender');

	} else {
		document.getElementById('submitter_FHA_ID').value = "(n/a)";
	}
	Changed();
}

function Changed_Tax_ID()
{
	var ctl = document.getElementById('submitter_tax_ID');
	var val = trim(ctl.value);
	if (val > '') {
		val = val.replace(' ', '-');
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

function ShowForm()
{
	var url = "<?php echo $js_formpath;?>";
	if (url > '') {
		var rand = Math.floor((Math.random() * 1000) + 1);
		url += "?r=" + rand
		var atr = "width=650, height=675, screenX=100, left=100, screenY=50, top=50, scrollbars=yes, toolbar=no, location=no, directories=no, status=no, menubar=no, copyhistory=no, resizable=yes";
		var frmview = window.open(url, "frm" + rand, atr);
	} else {
		alert("No form available.");
	}
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiNewOrder2c);
	document.adiNewOrder2c.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">
<style>
	li { padding-bottom:10px }
</style>

</head>
<body>
<div class="container">
<form enctype="multipart/form-data" name="adiNewOrder2c" action="adiNewOrder2c.php" method="post">
<input type="hidden" name="MAX_FILE_SIZE" value="<?php echo 10 * 1024 * 1024;?>" />

<input type="hidden" name="action" id="action" value="<?php echo $action;?>" />

<input type="hidden" name="HUD_Section3" id="HUD_Section3" value="<?php echo $HUD_Section3;?>" />
<input type="hidden" name="HUD_Section4" id="HUD_Section4" value="<?php echo $HUD_Section4;?>" />

<input type="hidden" name="OLDGSE_lender_name" id="OLDGSE_lender_name"
	value="<?php echo $old_name;?>" />
<input type="hidden" name="OLDGSE_lender_addr" id="OLDGSE_lender_addr"
	value="<?php echo $old_addr;?>" />
<input type="hidden" name="OLDGSE_lender_csz" id="OLDGSE_lender_csz"
	value="<?php echo $old_csz;?>" />
<input type="hidden" name="OLDGSE_lender_contact" id="OLDGSE_lender_contact"
	value="<?php echo $old_contact;?>" />
<input type="hidden" name="OLDGSE_lender_email" id="OLDGSE_lender_email"
	value="<?php echo $old_email;?>" />

<input type="hidden" name="ord_rqstr_email" id="ord_rqstr_email"
	value="<?php echo $ord_rqstr_email;?>" />
<input type="hidden" name="HUD_id" id="HUD_id" value="<?php echo $HUD_id;?>" />

<?php PageHeader('New Order - Lender Details');?>

<?php
	if ($err > '') {
		echo '<br>' . $err . '<br><br>';
		echo '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
		die();
	}
?>

<table style="width:99%; border-style:none">
    <tr><td colspan="2" style="height:15px"></td></tr>
    <tr>
    	<td>
        	<table style="border-style:none; margin-left:10px">
            	<tr id="CAMRow">
                    <td style="width:150px">
                    	Ordering From:
                    </td>
			        <td><b><?php echo $camname;?></b></td>
                </tr>
                <tr>
                    <td>Association Name:</td>
                    <td><b><?php echo $assnname;?></b></td>
                </tr>
                <tr>
                    <td>Home Address:</td>
                    <td><b><?php echo $addr;?></b></td>
                </tr>
                <tr>
                    <td>City/State/Zip:</td>
                    <td><b><?php echo $csz;?></b></td>
                </tr>
                <tr>
                	<td>Custom Form:</td>
                	<td><b><?php echo $forminfo;?></b></td>
                </tr>
			</table>
        </td>
        <td style="vertical-align:top">
        	<table style="border-style:none; float:right">
             	<tr><td style="text-align:left; padding-bottom:5px">
            		<a href="javascript: Cancelled()">Cancel This Order</a>
            	</td></tr>
            	<tr><td style="text-align:left; padding-bottom:5px">
            		<a href="javascript: SubmitIt('keep')">Finish This Order Later</a>
            	</td></tr>
            	<tr><td style="text-align:left; padding-bottom:5px">
            		<a href="javascript: ShowForm()">View Custom Form</a>
            	</td></tr>
            	<tr><td style="text-align:left; padding-bottom:5px">
            		<a href="javascript: SubmitIt('newlender')">Change Custom Form</a>
            	</td></tr>
        		<tr><td style="text-align:left">
        			<a href="javascript: SubmitIt('newreport')">Change Report Type</a>
        		</td></tr>
   			</table>
        </td>
    </tr>
</table>

<table style="border-style:none; margin-top:15px; margin-left:auto; margin-right:auto">
	<tr>
    	<td class="adiblue" style="text-align:center;font-size:24px">
    		<b>Required Lending Institution Information</b>
        </td>
    </tr>

<?php if ($GSE) { ?>
    <tr>
    	<td style="padding-top:15px; padding-bottom:5px; font-weight:bold; color:red; font-size:120%; text-align:center">
    		Please note! We will not complete the insurance section on a GSE/Fannie Mae form.
    	</td>
    </tr>
    <tr>
    	<td style="padding-bottom:15px; text-align:center">
    <?php if ($ca_ins_reporting == "C") { ?>
    		Insurance Certificate(s) containing that information will be included in the documents provided.
    <?php } else { ?>
    		You will be provided with the primary insurance agency's contact information so that you can request coverages directly from them.
    <?php } ?>
    	</td>
    </tr>
<?php } // end of GSE ?>

    <tr>
    	<td class="adiblue" style="padding-top:15px; padding-bottom:10px;
    			font-weight:bold; text-align:center">
    		For us to process your order, you must provide the following information about the company funding the loan.<br>Please review/complete what is below, then click the 'Continue' button.
    	</td>
    </tr>
    <tr>
    	<td style="color:red; text-align:center; padding-top:5px;
    			padding-bottom:10px; font-weight:bold">
    	<?php if ($ord_lender_id == 115) { ?>
			All fields are required.<br>
		<?php } else { ?>
			All fields except Contact Fax are required.<br>
		<?php } ?>
    	</td>
    </tr>
</table>

<p class="adiblue" style="font-size:110%; margin-top:0px; margin-bottom:5px; font-weight:bold">
	Lender/Mortgagee Information
	<?php if ($ord_lender_id == 115) { ?>
		as it should appear in Section 1 of the HUD-9991 form:
	<?php } ?>
</p>

<table style="margin-left:10px">
    <tr>
    	<td style="color:red; width:15px; text-align:right; font-weight:bold"></td>
    	<td style="padding-right:10px">Lender Contact Email:</td>
    	<td colspan="2">
	    	<input type="text" name="GSE_lender_email" id="GSE_lender_email"
	    		size="35" onchange="ChangedEmail('GSE_lender_email')"
	    		value="<?php echo $GSE_lender_email;?>" />
    	</td>
    </tr>
    <tr>
    	<td style="color:red; width:15px; text-align:right; font-weight:bold"></td>
    	<td style="padding-right:10px">Lender Contact Name:</td>
    	<td colspan="2">
	    	<input type="text" name="GSE_lender_contact" id="GSE_lender_contact"
	    		size="35" onchange="ChangedText('GSE_lender_contact')"
	    		autocomplete="nope" value="<?php echo $GSE_lender_contact;?>" />
    	</td>
    </tr>
    <tr>
    	<td style="color:red; width:15px; text-align:right; font-weight:bold"></td>
    	<td style="width:175px; padding-right:10px">Lender Company Name:</td>
    	<td colspan="2">
	    	<input type="text" name="GSE_lender_name" id="GSE_lender_name"
	    		size="35" onchange="ChangedText('GSE_lender_name')"
	    		autocomplete="nope" value="<?php echo $GSE_lender_name;?>" />
    	</td>
    </tr>
    <tr>
    	<td style="color:red; width:15px; text-align:right; font-weight:bold"></td>
    	<td style="padding-right:10px">Lender Address:</td>
    	<td colspan="2">
	    	<input type="text" name="GSE_lender_addr" id="GSE_lender_addr"
	    		size="35" onchange="ChangedText('GSE_lender_addr')"
	    		autocomplete="nope" value="<?php echo $GSE_lender_addr;?>" />
    	</td>
    </tr>
    <tr>
    	<td style="color:red; width:15px; text-align:right; font-weight:bold"></td>
    	<td style="padding-right:10px">City/State/Zip:</td>
    	<td colspan="2">
	    	<input type="text" name="GSE_lender_csz" id="GSE_lender_csz"
	    		size="35" onchange="ChangedText('GSE_lender_csz')"
	    		autocomplete="nope" value="<?php echo $GSE_lender_csz;?>" />
    	</td>
    </tr>
    <tr>
    	<td style="color:red; width:15px; text-align:right; font-weight:bold"></td>
    	<td style="padding-right:10px">Contact Phone:</td>
    	<td>
	    	<input type="text" name="GSE_lender_phone" id="GSE_lender_phone"
	    		size="16" onchange="ChangedPhone('GSE_lender_phone')"
	    		autocomplete="nope" value="<?php echo $GSE_lender_phone;?>" />
    	</td>
    	<td class="smallnote" style="padding-left:15px">
    		Enter any extensions as " x ###" after phone number.
    	</td>
    </tr>
    <tr>
    	<td style="color:red; width:15px; text-align:right; font-weight:bold"></td>
    	<td style="padding-right:10px">
    		Contact Fax:
    	</td>
    	<td>
	    	<input type="text" name="GSE_lender_fax" id="GSE_lender_fax"
	    		size="16" onchange="ChangedPhone('GSE_lender_fax')"
	    		autocomplete="nope" value="<?php echo $GSE_lender_fax;?>" />
    	</td>
    </tr>
	<tr id="FAHC_Row" style="display:none">
    	<td style="color:red; width:15px; text-align:right; font-weight:bold"></td>
		<td>FHA Lender ID Number:</td>
		<td>
			<input type="text" name="lender_FAHC" id="lender_FAHC"
				size="16" value="<?php echo $lender_FAHC;?>"
				autocomplete="nope" onchange="Changed_FAHC()" />
		</td>
    	<td class="smallnote" style="padding-left:15px">
    		10-digit number a.k.a. "Originator ID".
    	</td>
	</tr>
</table>

<div id="HUD_Messages">
	<p class="adiblue" style="font-size:110%; margin-bottom:0px">
		<b>Additional Information for <?php echo $HUD_type;?></b>
	</p>

	<p id="FHA_R" style="margin-left:24px; margin-right:20px; margin-top:5px;
			margin-bottom:5px; font-weight:bold">
This project applied for FHA approval but was rejected, so another approval attempt may be denied. Before completing this order, you should check the reason for the rejection on the FHA website to see if it is practical to submit this <?php echo $HUD_type;?>.
	</p>
	<p id="FHA_Y" style="margin-left:24px; margin-right:20px; margin-top:5px;
			margin-bottom:5px; font-weight:bold">
	<?php if (!GoodDate($ca_loan_FHA_expire)) {
		$expdate = '';
		$expired = true;
	} else {
		$expdate = $ca_loan_FHA_expire;
		$time1 = strtotime($ca_loan_FHA_expire);
		$time2 = strtotime(date('Y-m-d', time()));
		$expired = $time1 <= $time2;
	}

	$txt = '';
	if ($ca_loan_FHA_id != "(n/a)") {
		$txt = "We show its FHA ID is " . $ca_loan_FHA_id;
	}
	if (strlen($expdate) == 0) {
		if ($ca_loan_FHA_id != "(n/a)") {
			$txt .= ". ";
		}
	} else {
		if ($ca_loan_FHA_id == "(n/a)")  $txt .= "It's approval ";
		else $txt .= " and it's approval ";
		if ($expired) $txt .= "expired ";
		else $txt .= "expires ";
		$txt .= $expdate . '. ';
	} ?>

This project has already been approved by the FHA. <?php echo $txt;?> The <?php echo $HUD_type;?> is unnecessary unless that approval has expired or is about to expire.	You should verify the expiration date before continuing with this order by visiting the <a href="https://entp.hud.gov/idapp/html/condlook.cfm" target="_blank">FHA Website</a>.
	</p>

	<p id="FHA_N" style="margin-left:24px; margin-right:20px; margin-top:5px;
			margin-bottom:5px; font-weight:bold">
We do not show that this project has been approved by the FHA. Prior to continuing with this order, you should verify that is the case by going to the <a href=https://entp.hud.gov/idapp/html/condlook.cfm target="_blank">FHA Website</a>.
		<span id="FHA_Spot">
<br>Only a certain percentage of units in a project can be "spot" approved using the <?php echo $HUD_type;?>. Before completing this order, you should verify that the limit has not already been exceeded.
		</span>
	</p>
</div>
<!-- End of HUD_messages -->

<div id="HUD_9992" style="padding-top:0px">
	<table style="margin-left:20px">
		<tr>
			<td style="width:175px">Review Type:</td>
			<td id="reviewRadios" style="padding-left:5px">
				<input type="radio" name="HUD_Review" id="HUD_Review" value="Full"
					onclick="Changed()"<?php if ($HUD_Review == "Full") echo ' checked';?> />
				Full Review&emsp;
				<input type="radio" name="HUD_Review" id="HUD_Review"
					value="Recertification" onclick="Changed()"
					<?php if ($HUD_Review == "Recertification") echo ' checked';?> />
				Recertification Review&emsp;
				<input type="radio" name="HUD_Review" id="HUD_Review" value="Phasing"
					onclick="Changed()"<?php if ($HUD_Review == "Full") echo ' checked';?> />
				Phasing Review
			</td>
		</tr>
		<tr>
			<td>Approval Process:</td>
			<td id="RAPradios" style="padding-left:5px">
				<input type="radio" name="HUD_Approval" id="HUD_Approval"
					value="DELRAP" onclick="Changed()"
					<?php if ($HUD_Approval == "DELRAP") echo ' checked';?> />
				DELRAP&emsp;
				<input type="radio" name="HUD_Approval" id="HUD_Approval" value="HRAP"
					onclick="Changed()"<?php if ($HUD_Approval == "HRAP") echo ' checked';?> />
				HRAP<?php if ($ca_loan_ineligible6 == 'Y') { ?>
				<span class="smallnote" style="padding-left:20px">
					This project has manufactured homes, so HRAP is required.
				</span><?php } ?>
			</td>
		</tr>
		<tr>
			<td colspan="2" class="adiblue" style="padding-top:10px; padding-bottom:3px">
				<b>Submitter Information as it should appear in Section 1 of the HUD-9992 form:</b>
			</td>
		</tr>
		<tr>
			<td colspan="2" style="padding-left:10px">
				<table style="width:100%">
					<tr>
						<td style="vertical-align:top">Type:</td>
						<td style="padding-right:15px; vertical-align:top">
							<table style="width:100%">
								<tr>
									<td id="typesLeft"><?php
		foreach($submitterTypesLeft as $i => $v) {
			echo '<input type="radio" name="submitter_type" id="submitter_type" '
				. 'value="' . $v[0] . '" onclick="ChangedSubmitType()"';
			if ($submitter_type == $v[0]) echo ' checked';
			echo ' />' . $v[1];
			if ($i < 3) echo '&emsp;<br>';
		} // end left foreach ?>
									</td>

									<td id="typesMid" style="padding-right:15px; vertical-align:top"><?php
		foreach($submitterTypesMiddle as $i => $v) {
			echo '<input type="radio" name="submitter_type" id="submitter_type" '
				. 'value="' . $v[0] . '" onclick="ChangedSubmitType()"';
			if ($submitter_type == $v[0]) echo ' checked';
			echo ' />' . $v[1];
			if ($i < 3) echo '&emsp;<br>';
		} // end middle foreach ?>
									</td>

									<td id="typesRight"style="vertical-align:top"><?php
		foreach($submitterTypesRight as $i => $v) {
			echo '<input type="radio" name="submitter_type" id="submitter_type" '
				. 'value="' . $v[0] . '" onclick="ChangedSubmitType()"';
			if ($submitter_type == $v[0]) echo ' checked';
			echo ' />' . $v[1];
			if ($i < 3) echo '&emsp;<br>';
		} // end right foreach ?>
									</td>
								</tr>
							</table><!-- end of radio buttons table -->
						</td>
					</tr><!-- end of submitter type row -->

					<tr>
						<td>Email:</td>
						<td>
							<input type="text" name="submitter_email" id="submitter_email"
								size="35" value="<?php echo $submitter_email;?>"
								onchange="ChangedEmail('submitter_email')" />
							<span style="font-size:80%; padding-left:20px">
								<?php if ($ut == "Public User") { ?>
									<a href="javascript: HUD_Copy('rqstr')">Load My Info</a>&emsp;
								<?php } ?>
							</span>
						</td>
					</tr>
					<tr>
						<td>Contact:</td>
						<td>
							<input type="text" name="submitter_name" id="submitter_name"
								size="30" value="<?php echo $submitter_name;?>"
								autocomplete="nope" onchange="ChangedText2('submitter_name')" />
						</td>
					</tr>
					<tr>
					<tr>
						<td>Title:</td>
						<td>
							<input type="text" name="submitter_title" id="submitter_title"
								size="30" value="<?php echo $submitter_title;?>"
								autocomplete="nope" onchange="ChangedText2('submitter_title')" />
						</td>
					</tr>
					<tr>
						<td>Organization:</td>
						<td>
							<input type="text" name="submitter_company" id="submitter_company"
								size="35" value="<?php echo $submitter_company;?>"
								autocomplete="nope" onchange="ChangedText2('submitter_company')" />
						</td>
					</tr>
					<tr>
						<td>Address:</td>
						<td>
							<input type="text" name="submitter_addr" id="submitter_addr"
								size="35" value="<?php echo $submitter_addr;?>"
								autocomplete="nope" onchange="ChangedText2('submitter_addr')" />
						</td>
					</tr>
					<tr>
						<td>City/State/Zip:</td>
						<td>
							<input type="text" name="submitter_city" id="submitter_city"
								size="20" value="<?php echo $submitter_city;?>"
								autocomplete="nope" onchange="ChangedText2('submitter_city')" />&nbsp;

				       	  	<select name="submitter_state" id="submitter_state"
				       	  		style="font-family: Arial, Helvetica, sans-serif">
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
							<span class="smallnote" style="padding-left:20px">
								##-#######
							</span>
						</td>
					</tr>
					<tr>
						<td>FHA ID:</td>
						<td>
							<input type="text" name="submitter_FHA_ID" id="submitter_FHA_ID"
								value="<?php echo $submitter_FHA_ID;?>"
								autocomplete="nope" onchange="Changed_FHA_ID()"/>
							<span class="smallnote" style="padding-left:20px">
								10-digit number
							</span>
						</td>
					</tr>
				</table><!-- end of submitter info table -->
			</td>
		</tr>
	</table>
</div>
<!-- End of HUD_9992 -->

<div id="HUD_9991" style="padding-top:0px">
	<table style="margin-left:20px; margin-top:10px">
		<tr>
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
</div>
<!-- End of HUD_9991 -->

<p id="HUD_Warning" style="text-align:center; color:red; font-weight:bold">
You are responsible for selecting the correct HUD form and options.<br>
No refunds will be made after the order is delivered.
</p>

<p style="text-align:center; margin-top:20px; margin-bottom:40px">
	<input type="button" name="cmdContinue" id="cmdContinue" onclick="javascript: SubmitIt('continue')"
    	value="Continue &gt;&gt;" />
</p>

<script type="text/javascript">

// Initialize Form
	var clntuser = "<?php if ($sn_user_cam > 0) echo 'Y'; else echo 'N';?>";
	if (clntuser == "Y") document.getElementById('CAMRow').style.display = "none";

	document.getElementById('FAHC_Row').style.display = "none";
	document.getElementById('FHA_R').style.display = "none";
	document.getElementById('FHA_Y').style.display = "none";
	document.getElementById('FHA_N').style.display = "none";
	document.getElementById('HUD_9992').style.display = "none";
	document.getElementById('HUD_9991').style.display = "none";

	var lend = "<?php echo $ord_lender_id;?>";
	if (lend == "114" || lend == "115") {
		document.getElementById('FAHC_Row').style.display = "";
		document.getElementById('HUD_Messages').style.display = '';
		var fha = "<?php echo $ca_loan_FHA;?>";
		if (fha == 'R') document.getElementById('FHA_R').style.display = "";
		else if (fha == 'Y') document.getElementById('FHA_Y').style.display = "";
		else document.getElementById('FHA_N').style.display = "";

		if (lend == "114") {
			document.getElementById('HUD_9991').style.display = "none";
			document.getElementById('HUD_9992').style.display = "";
			var manuf = "<?php echo $ca_loan_ineligible6;?>";
			if (manuf == "Y") {
				RadioSet(document.adiNewOrder2c['HUD_Approval'], "HRAP");
				DisableAll(document.adiNewOrder2c['HUD_Approval']);
			}
		} else {
			document.getElementById('HUD_9991').style.display = "";
			document.getElementById('HUD_9992').style.display = "none";
			ChangedApprovalType(true);
		}
		document.getElementById('HUD_Warning').style.display = "";

	} else {
		document.getElementById('HUD_Messages').style.display = 'none';
		document.getElementById('HUD_9992').style.display = "none";
		document.getElementById('HUD_9991').style.display = "none";
		document.getElementById('HUD_Warning').style.display = "none";
	}

	document.getElementById('cmdContinue').disabled = true;
	Changed();

</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
