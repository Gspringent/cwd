<?php
// To fix encoded parameters:
if (isset($_SERVER['QUERY_STRING'])) $paramsIn  = $_SERVER['QUERY_STRING'];
else $paramsIn = '';
$paramsOut = urldecode($paramsIn);

if ($paramsOut > '' && $paramsIn != $paramsOut) {
	header("Location: " . $_SERVER['ORIG_PATH_INFO'] . "?" . $paramsOut);
}

include_once("adiInclude.php");

// This is to handle input from both old link and LinkHandler.
// Linkhandler sends $_GET['clse']. Old links are $_GET['id'].

if (isset($_GET['id'])) SessionSet(true, "adiInspectionClose");
else SessionSet(false, "adiInspectionClose");

require_once 'swiftmailer-5.x/lib/swift_required.php';
include_once("adiIncludeInspEmails.php");

/*
	Allows entry of inspection results.

	This page can be opened without logging in.  If that happens, the user assigned to do the inspection
	will be recorded as the user performing the inspection.
	Otherwise, if ut is admin, they may select the inspector.

	if param un is provided, it is assumed to be from an email and will be opened as a page.
		param id (the insp_id) is required.  user_type will be defaulted to "Inspector".

	2024-08-08 - Replaced ADI emails with new ones.

*/

$vialink = $_SESSION['sn_vialink'] == 'Y';

if (isset($_GET['id'])) 		$_SESSION['sn_insp'] = $_GET['id'];
elseif (isset($_GET['cid']))	$_SESSION['sn_insp'] = LinkDecrypt($_GET['cid']);

if (isset($_GET['un'])) {
	if (!isset($_GET['id']) && !isset($_GET['cid'])) {
		trigger_error("GET[un] without GET[id]/GET[cid]");
		SessionKill("adiInspectionClose(1)");
		header("location: adiSessionExpired.php?why=unauthorized&caller=InspectionClose(1)");
		trigger_error("Redirect failed (1)");
		$txt = '<span style="color:red; font-size:120%; font-weight:bold">'
			. 'Redirect Failed<br></span><br>'
			. 'Please report this error by clicking '
			. '<a href="mailto: support@resaledocpro.com?subject=Redirect%20Failed: '
			. 'InspectionClose(1) - ' . date('Y-m-d H:i:s', time()) . '">here</a>. '
			. 'If you would like us to contact you, include your name and phone.';
		die($txt);
	}
	$un = $_GET['un'];
	if (!$un > '' || !is_numeric($un)) $un = -1;

	// function UserInfo() loads the session (including sn_user_id) with the user
	//  data if a user with the passed ID exists. If error occurs, the text of the
	//	error is returned. If user does not exist, it goes to Access Denied.
	$txt = UserInfo($un, "adiInspectionClose");
	if ($txt > '') {
		SessionKill("adiInspectionClose(2)");
		trigger_error("Redirect failed (2)");
		$txt = '<span style="color:red; font-size:120%; font-weight:bold">'
			. 'Redirect Failed<br></span><br>'
			. 'Please report this error by clicking '
			. '<a href="mailto: support@resaledocpro.com?subject=Redirect%20Failed: '
			. 'InspectionClose(2) - ' . date('M-d-y H:i:s', time()) . '">here</a>. '
			. 'If you would like us to contact you, include your name and phone.';
		die($txt);
	}
}

// Validate needed session vars.
$txt = '';
if (!isset($_SESSION['sn_can_inspect'])) $txt = "sn_can_inspect";
if (!isset($_SESSION['sn_insp'])) 		 $txt .= " sn_insp";
if ($txt > '') {
	trigger_error("Missing session var: " . trim($txt));
	SessionKill("adiInspectionClose(3)");
	header("location: adiSessionExpired.php?why=expired&caller=InspectionClose(2)");
	trigger_error("Redirect failed (3)");
	$txt = '<span style="color:red; font-size:120%; font-weight:bold">'
		. 'Redirect Failed<br></span><br>'
		. 'Please report this error by clicking '
		. '<a href="mailto: support@resaledocpro.com?subject=Redirect%20Failed: '
		. 'InspectionClose(3) - ' . date('Y-m-d H:i:s', time()) . '">here</a>. '
		. 'If you would like us to contact you, include your name and phone.';
	die($txt);
}

$insp 	= $_SESSION['sn_insp'];
$un		= $_SESSION['sn_user_id'];
$ut		= $_SESSION['sn_user_type'];

if (!$insp > '' || !is_numeric($insp) || !$insp > 0) {
	if (!$insp > '') $txt = "(blank)";
	else $txt = $insp;
	trigger_error("Invalid inspection ID: " . $txt . "  User " . $un);
	die ('<br>The inspection ID provided was invalid. If this '
		. 'persists, contact Tech Support.');
}

if ($_SESSION['sn_can_inspect'] == "Y") {
	$allow_edits = 'Y';
} else {
	$allow_edits = 'N';
	if (isset($_GET['id']) || isset($_GET['iid'])) {
		trigger_error("Linked user " . $un . " does not have permission to inspect");
		SessionKill("adiInspectionClose(4)");
		header("location: adiSessionExpired.php?why=permission&caller=InspectionInfo(3)");
		trigger_error("Redirect failed (4)");
		$txt = '<span style="color:red; font-size:120%; font-weight:bold">'
			. 'Redirect Failed<br></span><br>'
			. 'Please report this error by clicking '
			. '<a href="mailto: support@resaledocpro.com?subject=Redirect%20Failed: '
			. 'InspectionClose(4) - ' . date('Y-m-d H:i:s', time()) . '">here</a>. '
			. 'If you would like us to contact you, include your name and phone.';
		die($txt);
	}
}

// Navigation
PagePut("adiInspectionClose.php");
$calledBy = PagePrevGet();

$action = NullPost('action');

if ($action == 'back') {
	session_write_close();
	header("location: " . $calledBy);
}

// if called by Order Info or Insp Info, set flag to just print order number instead of link.
// if logout is previous page, all "Back"s will be changed to "Log Out"s.

if ($calledBy == "adiOrderInfo.php" || $calledBy == "adiInspectionInfo.php") {
	$orderlink = "N";
} else {
	$orderlink = "Y";
}
if ($calledBy == "adiLogout.php") $emaillink = "Y";
else $emaillink = "N";

// Variables
$action 		= NullPost('action', 'reload');
$aryInspectors 	= array();
$assnname		= '';
$camname		= '';
$camalias		= '';
$err 			= '';
$msg	 		= '';
$donemsg 		= '';
$lnk 			= '';
$insplink 		= '';
$inspfile 		= '';
$inspfilethere  = false;
$allowreport 	= "N";
$saved 			= NullPost('saved', "Y");
$changed 		= NullPost('changed', "N");

// not on form
$insp_cam 			= NumPost('insp_cam', -1);
$insp_ca 			= NumPost('insp_ca', -1);
$insp_ord_id 		= NumPost('insp_ord_id', -1);
$insp_home_id 		= NumPost('insp_home_id', -1);
$insp_reqd_for 		= NullPost('insp_reqd_for');
$insp_status 		= NumPost('insp_status', -1);
$insp_assigned_to 	= NumPost('insp_assigned_to', -1);
$insp_assigned_date = NullPost('insp_assigned_date');

// see special logic below for this one.
$insp_report 		= NullPost('insp_report');
if (isset($_POST['reportCheck'])) $reportCheck = "P";
else ($reportCheck = "N");

/* not used by this page
$insp_cancelled_by 		= $_POST['insp_cancelled_by');
$insp_cancelled_date 	= $_POST['insp_cancelled_date');
$insp_cancelled_reason 	= $_POST['insp_cancelled_reason');
$insp_report_pages 		= $_POST['insp_report_pages');
*/

// on form
$insp_done_date 		= NullPost('insp_done_date');
$insp_done_for 			= NullPost('insp_done_for');
$insp_done_by 			= NumPost('insp_done_by', -1);
$insp_violation_found 	= NullPost('insp_violation_found');
$insp_notes 			= NullPost('insp_notes');

$conn = ConnectDB();

// do this every pass
if ($err == '') {
	$sql = "SELECT orders.*, cam.cam_name, cam.cam_code, cam.cam_alias, ca1.ca_name "
		 . "FROM orders "
		 . "LEFT JOIN cam ON orders.ord_cam = cam.cam_id "
		 . "LEFT JOIN ca1 ON orders.ord_ca = ca1.ca_id "
		 . "WHERE orders.ord_inspect_id = " . $insp;

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Error retrieving order info:\n  Err: " . mysqli_error
			. "\n  SQL: " . $sql . "\n");
		$err = "Unable to retrieve order info.  If the problem "
			 . "persists, contact Tech Support.";
	} elseif (mysqli_num_rows($qry) != 1) {
		trigger_error(mysqli_num_rows($qry) . " orders with inspection ID of " . $insp);
		$err = "No order with an Inspection ID of " . $insp . ".";
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		$_SESSION['sn_order'] = $ord_id;

		if ($ord_status == "On Hold") {
			$action = "back";
			$donemsg = "This inspection cannot be closed until the Hold on the order has been removed.";
			$err = "On Hold";
		} elseif ($ord_status == "Payment") {
			$action = "back";
			$donemsg = "This inspection cannot be closed until payment has been received.";
			$err = "Payment";
		} else {
			$camname = HTMLPrep($cam_name);
			$camalias = HTMLPrep($cam_alias);
			$assnname = HTMLPrep($ca_name);

			$addr = trim($ord_home_house . " " . $ord_home_street);
			if ($ord_home_unit > '') $addr .= " # " . $ord_home_unit;

			$csz = $ord_home_city;
			if ($ord_home_state > '' && $ord_home_state != "??") $csz .= ", " . $ord_home_state;
			$csz = trim($csz . "  " . $ord_home_zip);
		} // end of not On Hold or Payment
	} // end of good query
}



if ($err == '' && $action == 'addreport' && $insp_status != 9) {
	$action = '';
	$sql = 'UPDATE inspections SET insp_report = "P"';
	if ($insp_status > 3) $sql .= ", insp_status = 3";
	if ($insp_notes > '') $sql .= ", insp_notes = '(See report.)'";
	$sql .= " WHERE insp_id = " . $insp;

	$qry = mysqli_query($conn, $sql);

	if (!$qry) {
		$err = "Failed to add report to this inspection. If problem persists, contact Tech Support.";
		trigger_error("Inspection Close: " . $err . " " . mysqli_error($conn)
			. " SQL: " . $sql . "\n");
	} else {
		if (!StatusSet($ord_id, "Inspection Close - Add Report")) {
			$err = "Could not set new status after adding report. " . $err;

		} else {
			$histID = HistoryAdd($ord_id, "Inspection", "Added report requirement.");
			if ($histID == -1) {
				trigger_error("Inspection Close: Failed adding history record when report was added. "
					. "Order ID: " . $insp_ord_id . " Insp ID: " . $insp);
			}
			$msg = "The requirement of a report was added to the inspection.";
			$action = 'reload';
		}
	} // end of good inspections record update
} // end of addreport

if ($action == "removerpt" && $err == '' && $insp_status != 9) {
	// Remove any currently uploaded inspection report and reset the inspection to not have one.
	$action = '';
	$txt = '';
	if ($inspfile > '') {
		if (!unlink($inspfile)) {
			trigger_error("Inspection Close: Unable to delete the old inspection report file. "
				. "Insp ID: " . $insp . " Order ID: " . $ord_id);
		} else {
			$txt = "Report file was deleted.\\n";
			$inspfilethere = false;
		}
	}

	$insp_notes = trim(str_ireplace("(See report.)", "", $insp_notes));
	if ($insp_notes > '') $insp_status = 5;
	else $insp_status = 1;

	$sql = "UPDATE inspections SET insp_report = 'N', insp_report_pages = 0, "
		.	"insp_status = " . $insp_status . ", "
		.	'insp_notes = "' . $insp_notes . '" '
		.	"WHERE insp_id = " . $insp;
	$qry = mysqli_query($conn, $sql);

	if (!$qry) {
		if ($txt > '') {
			$err = "The inspection report file was deleted but we were unable to update "
				.	"the inspection record.";
		} else {
			$err = "Failed to remove the report from this inspection.";
		}
		trigger_error($err . "\r\n  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n"
			. "  Order ID: " . $insp_ord_id . "  Insp ID: " . $insp . "\r\n");
		$err .= "<br>BOTH THE INSPECTION AND THE ORDER MAY REFLECT AN INVALID STATUS."
			.	"<br>If you have questions, contact Tech Support.";

	} else {
		// this updates orders record
		if (!StatusSet($ord_id, "Inspection Close - Remove Report", true)) {
			$err = "Could not set new status after removing report. " . $err;
		}
	} // end of good insp update query

	if ($err == '') {
		if ($txt > '') $txt2 = "Deleted report and dropped requirement.";
		else $txt2 = "Dropped report requirement.";
		$histID = HistoryAdd($ord_id, "Inspection", $txt2);
		if ($histID == -1) {
			trigger_error("Inspection Close: Failed adding history record when report "
				. "was removed. "
				. "Order ID: " . $ord_id . " Insp ID: " . $insp);
		}
		$action = "reload";
		if ($txt > '') {
			$msg = "The existing report was deleted and the requirement for a report "
				.	"was dropped from the inspection.";
		} else {
			$msg = "The requirement for a report has been removed from the inspection.";
		}
	} // end of err = '' for history
} // end of removerpt

if ($err == '' && $action == 'reload') {
	$action = '';

	// Get inspection info.
	$sql = "SELECT * FROM inspections "
		 . "WHERE inspections.insp_id = " . $insp;

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to retrieve inspection info.";
	} elseif (mysqli_num_rows($qry) != 1) {
		mysqli_free_result($qry);
		$err = "No inspection with ID " . $insp;
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);

		// this sets the checkbox for uploading a report.
		if ($insp_report == "Y") $reportCheck = "P";
		else $reportCheck = "N";

		$insp_notes = SavePrep($insp_notes, false);
		$saved = 'Y';
		$changed = 'N';
	}
} // end of action = reload

if ($err == '') {

	// if values are missing, load them.
	if (!$insp_done_for > '') 	$insp_done_for 	= $insp_reqd_for;
	if (!$insp_done_by  > -1)	$insp_done_by 	= $insp_assigned_to;

	// if inspection date is blank coming in, load it with today.
	if (!GoodDate($insp_done_date) && !isset($_POST['insp_done_date'])) {
		// this is the first pass - set to today.
		$insp_done_date = date('Y-m-d', time());
	}
	if (GoodDate($insp_done_date)) {
		$insp_done_date = date('Y-m-d', strtotime($insp_done_date));
	} else {
		$insp_done_date = '';
	}
}

// Build inspectors' array.
if ($err == '') {
	$sql = "SELECT user_id AS id, user_first AS ufirst, user_middle AS umiddle, "
		.	"user_last AS ulast "
		.	'FROM users WHERE (user_insp = "Y" AND user_cam = ' . $insp_cam .')'
		.	' OR (user_type = "Inspector" AND user_state = "' . $ord_home_state . '") '
		.	'ORDER BY user_first, user_last';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to retrieve list of inspectors:"
			 . '<br>Error: ' . mysqli_error($conn) . "<br>SQL was: " . $sql;
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No inspectors found.  Please contact Tech Support with the following"
			.	" information:<br>SQL was: " . $sql;
		mysqli_free_result($qry);

	} else {
		while($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			$name = '';
			if (strlen($ufirst) < 3 && strlen($umiddle) < 3)
				$name = trim($ufirst . $umiddle . " " . $ulast);
			elseif (strlen($ufirst) > 2)
				$name = trim($ufirst . ' ' . $ulast);
			else
				$name = trim($umiddle . ' ' . $ulast);
			$aryInspectors[$id] = $name;
		}
		mysqli_free_result($qry);
	}
}

if ($err == '') {
	// insp file info.
	$inspfilename = str_pad('' . $ord_id, 8, "0", STR_PAD_LEFT) . "_Insp.pdf";
	$inspfile = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/forms/" . $inspfilename;
	if (file_exists($inspfile)) {
		$insplink = "../clients/" . $cam_code . "/" . $ord_ca . "/forms/" . $inspfilename;
		$inspfilethere = true;
	}
}

if ($err == '') {
	if ($insp_status > 3 || $ord_status == "Delivered" || $ord_status == "Cancelled"
	|| $ord_status == "Refund Due" || $insp_report == "Y" || $_SESSION['sn_can_inspect'] == "N") {
		$allowreport = "N";
	} else {
		$allowreport = "Y";
	}
}

if ($action == "save" && $msg == '' && $err == '') {
	// Validate
	if (!$insp_done_by > 0) 			$msg .= " - The inspector is required.\\n";
	if (!$insp_done_for > 0)			$msg .= " - Select which areas were inspected.\\n";

	if (!GoodDate($insp_done_date))		$msg .= " - The inspection date is missing or invalid.\\n";
	else {
		if (date('Y-m-d', strtotime($insp_done_date)) > date('Y-m-d', time()))
										$msg .= " - The inspection date cannot be in the future.\\n";
/*
	PER MYLES, THIS REQUIREMENT HAS BEEN REMOVED FOR CMG.
*/
		elseif ($insp_cam != 492 && date('Y-m-d', strtotime($insp_done_date))
			< date('Y-m-d', strtotime($insp_assigned_date)))
			$msg .= " - The inspection date cannot be before the assigned date.\\n";

	}

	if (!$insp_violation_found > '') {
		$msg .= " - No selection for violations found.\\n";

	} elseif ($insp_violation_found == "N") {
		if (!$insp_notes > '') {
			$insp_notes = "No violations found.";
		}
	} else {
		// There were violations.
		if (!$insp_notes > '') {
			if ($insp_report == "N") 	$msg .= " - No details of the violations were provided.\\n";
		}
	}

	if ($msg > '') {
		$msg = "You must correct the following errors before your changes can be saved:  \\n\\n" . $msg;
		$action = '';
	}
}

if ($action == "save" && $msg == '' && $err == '') {
	// Update inspection record.

	// 0=New, 1=Assigned, 3=Done but Report Pending, 5=Completed, 9=Cancelled

	$old_insp_status = $insp_status;
	if ($insp_report != "Y") $insp_report = $reportCheck;
	if ($insp_report == "P") $insp_status = 3;
	else $insp_status = 5;

	$sql = "UPDATE inspections SET "
		 . 'insp_status = '				. $insp_status . ', '
		 . 'insp_done_by = "' 			. $insp_done_by . '", '
		 . 'insp_done_for = "'			. $insp_done_for . '", '
		 . "insp_done_date = '"			. $insp_done_date . "', "
		 . 'insp_violation_found = "'	. $insp_violation_found . '", '
		 . 'insp_report = "'			. $insp_report . '", '
		 . 'insp_notes = "'				. SavePrep($insp_notes, false) . '" '
		 . "WHERE insp_id = "			. $insp;
	$qry = mysqli_query($conn, $sql);

	if (!$qry) {
		$err = "Unable to update inspection info.  Please try again later.  If the problem "
			 . "persists, contact Tech Support with the following information:<br>"
			 . "Error: " . mysqli_error($conn) . '<br>SQL was: ' . $sql;

	} else {
		$saved = "Y";
		$changed = "N";
		$donemsg = "The inspection has been flagged as completed.\\n\\n";
		$hNotes = "Done " . date('M j, Y', strtotime($insp_done_date)) . '. ';
		if ($insp_violation_found == "N") $hNotes .= "No violations.";
		else $hNotes .= "Violations found.";
		if ($insp_report == "P") $hNotes .= "  Report is pending.";
		$hAction = "Inspection Completed";
		$HistID = HistoryAdd($ord_id, $hAction, $hNotes, $aryInspectors[$insp_done_by]);

		// add the history record.
		if ($HistID == -1) {
			$donemsg .= "We were, however, unable to add the history record.\\n\\n";
			trigger_error("InspectionClose: Function HistoryAdd() failed. Order ID was "
				.  $ord_id . " Insp ID was " . $insp_id);
		}

		// Status stays at Inspection unless report has been uploaded or is not used.
		if (!StatusSet($ord_id, "Inspection Close - Insp Update", true)) {
			$err = "Could not set new status after flagging as completed. " . $err;

		} else {
			// Update Home record to reflect results.
			$sql = 'UPDATE homes SET '
				 . 'home_ccr_vio = "' 	. $insp_violation_found . '", '
				 . 'home_ccr_text = "' 	. substr(SavePrep($insp_notes, false), 0, 254) . '", '
				 . "home_insp_date = '" . $insp_done_date . "', "
				 . "home_insp_link = "  . $insp
				 . ' WHERE home_id = ' 	. $insp_home_id;

			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$donemsg .= "We could not update the home record to reflect the inspection.\\n\\n";
				trigger_error("Failed updating home record: \n  Err: "
					. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
			}

			if ($insp_report == "P") {
				$donemsg .= "Note that this order cannot be "
				. "delivered until the Inspection Report has been uploaded.";
			}
		} // end of good StatusSet
	} // end of good inspections update
	if ($err > '') $action = '';
	else $action = "back";
} // end of save

if ($action == "back") {
	PagePop();
	$lnk = $calledBy;
	$action = "goto";
}

if ($action == "orderinfo") {
	$_SESSION['sn_return'] = 'adiInspectionClose.php';
	$lnk = "adiOrderInfo.php";
	$action = "goto";
}

if ($action == "home") {
	$lnk = "adiMain.php";
	$action = "goto";
}

mysqli_close($conn);

$snusertype = $_SESSION['sn_user_type'];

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

<title>Enter Inspection</title>

<script src="adiInclude.js"></script>
<script src="calendar_db.js"></script>
<link rel="stylesheet" href="calendar.css">

<script type="text/javascript">
<!--hide

if (window.opener == undefined) {
	<?php $popup = false;?>
} else {
	<?php $popup = true;?>
}

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var msg = "<?php echo $donemsg;?>";

if (msg > '') alert(msg);

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function AddReport()
{
	var iStatus = "<?php echo $insp_status;?>";
	var oStatus = "<?php echo $ord_status;?>";

	if (oStatus == "9") {
		alert("This inspection has been cancelled, so it cannot be changed.");
		return;
	}

	var txt = "If you click OK, this inspection will be reset to require that an inspection report "
			+ "be uploaded for this order";
	if (oStatus == "Inspection") txt += ".";
	else txt += ", and the order's status will be reset to 'Inspection'.";

	txt += "\n\nClick 'Cancel' to abort.";

	if (confirm(txt)) SubmitIt('addreport');
}

function Changed()
{
	document.getElementById('changed').value = "Y";
	document.getElementById('saved').value = "N";
	document.getElementById('cmdSave').disabled = false;
	var vialink = "<?php if ($vialink) echo 'Y'; else echo 'N';?>";
	var emaillink = "<?php echo $emaillink;?>";

	// cancel button for unsaved
	if (emaillink == "Y") {
		// email link came to this page
		document.getElementById("cmdCancel").value = "Cancel & Log Out";
	} else {
		document.getElementById('cmdCancel').value = "Cancel & Go Back";
	}
}

function ChangedReport()
{
	document.getElementById('fileRow').style.display = "none";

	var vio = RadioGet(document.adiInspectionClose['insp_violation_found']);
	var rptuploaded = <?php if ($inspfilethere) echo 'true'; else echo 'false';?>;

	document.getElementById('reportCheck').disabled = false;

	if (!(vio > '')) {
		document.getElementById('insp_notes').value = "";
		document.getElementById('reportCheck').checked = false;
		document.getElementById('reportCheck').disabled = true;
	} else if (vio == "N") {
		document.getElementById('reportCheck').checked = false;
		document.getElementById('insp_notes').value = "No violations found.";
	} else {
		document.getElementById('insp_notes').value = "Violations found:\n";
	}

	if (rptuploaded) {
		document.getElementById('reportCheck').checked = true;
		document.getElementById('reportCheck').disabled = true;
		document.getElementById('insp_notes').value = "(See report.)";
		document.getElementById('fileRow').style.display = "none";
		document.getElementById('reportLink').style.display = "";
		document.getElementById('replaceLink').style.display = "";
		document.getElementById('removeLink').style.display = "";
		document.getElementById('uploadLink').style.display = "none";

	} else {
		if (document.getElementById('reportCheck').checked) {
			document.getElementById('insp_notes').value = "(See report.)";
			document.getElementById('fileRow').style.display = "";
			document.getElementById('reportLink').style.display = "none";
			document.getElementById('replaceLink').style.display = "none";
			document.getElementById('removeLink').style.display = "none";
			document.getElementById('uploadLink').style.display = "";
		} else {
			document.getElementById('fileRow').style.display = "none";
			document.getElementById('reportLink').style.display = "none";
			document.getElementById('replaceLink').style.display = "none";
			document.getElementById('removeLink').style.display = "none";
			document.getElementById('uploadLink').style.display = "none";
		}
	}
	Changed();
}

function ChangedType(init)
{
	if (init == undefined) init = '';

	var donefor = RadioGet(document.adiInspectionClose['insp_done_for']);
	var vio = RadioGet(document.adiInspectionClose['insp_violation_found']);

	if (donefor == "E") {
		document.getElementById('NoNoneSpan').innerHTML = "No";
		document.getElementById('ExteriorYesSpan').innerHTML = "Yes";
		if (vio == 'B' || vio == 'I') {
			OptionSet(document.adiInspectionClose['insp_violation_found'], "E")
		}
		document.getElementById('VioAddlRow').style.display = "none";
	} else {
		document.getElementById('VioAddlRow').style.display = "table-row";
		document.getElementById('NoNoneSpan').innerHTML = "None";
		document.getElementById('ExteriorYesSpan').innerHTML = "Exterior Only";
	}

	if (init == '') Changed();
}

function CloseIt()
{
	var caller 	= "<?php echo $calledBy;?>";
	var saved	= document.getElementById('saved').value;
	var changed = document.getElementById('changed').value;

	if (saved == "N" && changed == "Y") {
		var txt = "You have not saved your changes.  Click OK to exit without saving or Cancel to return so that you can save.";
		if (!(confirm(txt))) return;
	}

	if (self.opener == undefined) {
		// this is not a pop-up
		window.location.replace(caller);
	} else {
		// This causes opening window to refresh, then closes this window.
		self.opener.document.location = self.opener.document.location;
		window.close();
	}
}

function RemoveReport()
{
	var iStatus = "<?php echo $insp_status;?>";
	var oStatus = "<?php echo $ord_status;?>";

	if (iStatus == 9) {
		alert("This inspection has been cancelled so the report cannot be removed.");
		return;
	}
	if (oStatus == "Cancelled") {
		alert("This order has been cancelled so the report cannot be removed.");
		return;
	}
	if (oStatus == "Delivered" || oStatus == "Refund Due") {
		alert("This order has already been delivered with the current report, so the report "
			+ "cannot be removed.");
		return;
	}

	var txt = "ARE YOU SURE?\n\n"
			+ "If you click OK, the existing inspection report will be deleted from the inspection "
			+ "and the inspection will be updated to indicate that no report will be uploaded.\n\n"
			+ "If you only need to Replace the existing report with an updated one, click Cancel "
			+ "and use the Replace Report link, instead.\n"
	if (confirm(txt)) SubmitIt('removerpt');
}

function ReplaceReport()
{
	UploadReport();
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById("action").value = actn;
	EnableAllControls(document.adiInspectionClose);
	document.adiInspectionClose.submit();
}

function UploadReport()
{
	var url = "adiFormUpload.php?type=I";
	var atr = "width=750, height=600, screenX=100, left=100, screenY=50, top=50, scrollbars=yes, toolbar=no, location=no, directories=no, status=no, menubar=no, copyhistory=no, resizable=yes";
	var test = window.open(url, "newform", atr);
}

function ViewReport()
{
	var rand = Math.floor((Math.random() * 1000) + 1);
	var url="<?php echo $insplink;?>" + "?r=" + rand;

	if (url > '') {
		// generate a random number to force reload of document each time.
		var rand = Math.floor((Math.random() * 100) + 1);
		url += "?r=" + rand;
		var opt = "status=0, menubar=1, toolbar=0, width=800, height=750, "
				+ "scrollbars=1, resizable=1";
		window.open (url, "doc" + rand, opt);
	} else {
		alert("No link to report.");
	}
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	table 		{ border-style:none; margin-top:10px; margin-left:5px }
	p.heading 	{ font-weight:bold; margin-top:10px; margin-bottom:0px; color:rgb(#a00000) }
	td.heading 	{ font-weight:bold; padding-bottom:5px; color:rgb(#a00000) }
	td.bold		{ width:140px; padding-right:2px; padding-bottom:1px; font-weight:bold;  }
	td.indent 	{ width:140px; padding-left:10px; padding-right:2px; padding-bottom:4px }
	td.warn		{ font-weight:bold; color:red }
</style>
</head>

<body>
<div class="container">

<form name="adiInspectionClose" action="adiInspectionClose.php" method="post">

<input type="hidden" name="action" 		id="action" 	value="<?php echo $action;?>" />
<input type="hidden" name="saved" 		id="saved" 		value="<?php echo $saved;?>" />
<input type="hidden" name="changed" 	id="changed" 	value="<?php echo $changed;?>" />
<input type="hidden" name="emaillink"	id="emaillink"	value="<?php echo $emaillink;?>" />

<input type="hidden" name="insp_cam" 		id="insp_cam" 		value="<?php echo $insp_cam;?>" />
<input type="hidden" name="insp_ca" 		id="insp_ca" 		value="<?php echo $insp_ca;?>" />
<input type="hidden" name="insp_ord_id" 	id="insp_ord_id" 	value="<?php echo $insp_ord_id;?>" />
<input type="hidden" name="insp_home_id"	id="insp_home_id" 	value="<?php echo $insp_home_id;?>" />
<input type="hidden" name="insp_reqd_for"	id="insp_reqd_for" 	value="<?php echo $insp_reqd_for;?>" />
<input type="hidden" name="insp_status"		id="insp_status" 	value="<?php echo $insp_status;?>" />
<input type="hidden" name="insp_report"		id="insp_report" 	value="<?php echo $insp_report;?>" />

<input type="hidden" name="insp_assigned_to"	id="insp_assigned_to"
	value="<?php echo $insp_assigned_to;?>" />
<input type="hidden" name="insp_assigned_date"	id="insp_assigned_date"
	value="<?php echo $insp_assigned_date;?>" />

<?php
	if (!$vialink) PageHeader("Close Inspection");

	if ($err > '') {
		trigger_error(str_replace("<br>", "  ", $err));
		$err .= '<br><br>';
		if ($vialink) {
			$err .= '<a href="javascript: window.location.replace(' . "'adiLogout.php'" . ')">Logout</a>';
		} else {
			$err .= '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
		}
		die($err);
	}

if (!$vialink) { ?>
<table style="border-style:none; margin-top:0px; margin-right:10px; float:right">
	<tr>
    	<td style="padding-bottom:3px">
			<a href="javascript: SubmitIt('back')">Back</a>
		</td>
	</tr>
    <tr>
		<td>
			<a href="javascript: SubmitIt('home')">Main Menu</a>
        </td>
    </tr>
</table><?php
} ?>

<table id="orderInfo" style="margin-top:10px"><?php
if ($vialink) { ?>
	<tr>
    	<td colspan="2" style="text-align:center"><?php
    		if ($calledBy == "adiLogout.php") $txt = "Log Out";
    		else $txt = "Back"; ?>
			<a href="javascript: SubmitIt('back')"><?php echo $txt;?></a>
		</td>
    </tr>
	<tr>
        <td colspan="2" class="largerblue" style="padding-top:15px; padding-bottom:10px">
        	Close Inspection
        </td>
    </tr><?php
}

if ($vialink || $ut == "System Admin") { ?>
    <tr>
        <td class="bold" style="height: 24px">Management:</td>
        <td style="height: 24px"><?php echo $camalias;?></td>
    </tr><?php
} ?>
	<tr>
        <td class="bold">Association:</td>
        <td><?php echo $assnname;?></td>
    </tr>
    <tr>
    	<td class="bold" style="vertical-align:top">Home Address:</td>
        <td><?php echo $addr; if ($csz > '') echo "<br>" . $csz;?></td>
    </tr>
    <tr>
        <td class="bold">Owner(s):</td>
        <td><?php if ($ord_home_owner > '') echo $ord_home_owner; else echo "(no data)";?></td>
    </tr>
    <tr>
        <td class="bold" style="padding-top:10px; padding-bottom:10px">Order Number:</td>
        <td style="padding-top:10px; padding-bottom:10px">
        	<a href="javascript: SubmitIt('orderinfo')"><?php echo $ord_number;?></a>
        </td>
    </tr><?php
if ($ut == "System Admin") { ?>
	<tr>
		<td class="bold" style="padding-bottom:10px">Inspection ID:</td>
		<td style="padding-bottom:10px"><?php echo $insp;?></td>
	</tr><?php
} ?>

    <tr>
        <td class="bold">Inspection Type:</td>
        <td>
<?php		switch ($insp_reqd_for) {
				case "E":	echo 'Exterior Only';		break;
				case "B":	echo 'Both Interior &amp; Exterior';	break;
			}	?>
        </td>
    </tr>

    <tr>
        <td class="bold">Current Status:</td>
        <td>
<?php		switch ($insp_status) {
				case 0:	echo 'New';			break;
				case 1: echo 'Assigned';	break;
				case 3: echo 'Awating Report Upload';		break;
				case 5: echo 'Completed';	break;
				case 9:	echo 'Cancelled';	break;
			}	?>
       	</td>
     </tr>
</table>

<?php
	if ($ord_rush == "Y" && $insp_status < 5) { ?>
		<p style="margin-top:10px; margin-bottom:10px; color:red">
        	<b>* This is a rush order! *</b>
        </p><?php
	}
	if ($insp_status == 4 && $ord_status == "Inspection") { ?>
		<p style="margin-top:10px; margin-bottom:10px; color:red">
        	<b>* Order on Hold for Inspection Report *</b>
        </p><?php
	}
?>

<table id="doneInfo" style="margin-top:15px">
	<tr>
    	<td class="heading" colspan="4"><?php
    		if ($insp_status < 5) echo 'Enter ';?>Inspection Details:
    	</td>
    </tr>
    <tr>
        <td class="indent">Inspection Date:</td>
        <td colspan="2">
			<input type="text" name="insp_done_date" id="insp_done_date" size="11" value="<?php
				if (GoodDate($insp_done_date)) {
					echo date('M j, Y', strtotime($insp_done_date));
				} else {
					echo '';
				} ?>" onchange="Changed()" />&nbsp;
			<script type="text/javascript">
				var status 		= "<?php echo $insp_status;?>";
				if (status < 9) {
	                new tcal ({
	                    'formname': 'adiInspectionClose',
	                    'controlname': 'insp_done_date',
	                    'id': 'inspdone'
	                });
                }
            </script>
        </td>
    </tr>
    <tr>
        <td class="indent">Areas Inspected:</td>
        <td>
        	<input type="radio" name="insp_done_for" id="insp_done_for" value="E"
            	onclick="ChangedType()"<?php
				if ($insp_done_for == "E") echo ' checked';?> />Exterior Only
        </td>
        <td>
        	<input type="radio" name="insp_done_for" id="insp_done_for" value="B"
            	onclick="ChangedType()"<?php
				if ($insp_done_for == "B") echo ' checked';?> />Interior &amp; Exterior
        </td>
    </tr>
    <tr>
        <td class="indent">Inspector:</td>
        <td colspan="2"><?php
			if ($snusertype == "Client Admin" || $snusertype == "System Admin") {
				if ($insp_status < 3) $asgn = $insp_assigned_to;
				else $asgn = $insp_done_by;?>
	        	<select name="insp_done_by" id="insp_done_by" onchange="Changed()"><?php
					OptionsFromArray2($aryInspectors, $asgn);?>
	            </select>
<?php		} else {
				if ($insp_status < 3) $asgn = $insp_assigned_to;
				else $asgn = $insp_done_by;?>
				<input type="hidden" name="insp_done_by" id="insp_done_by"
					value="<?php echo $asgn;?>" /><?php
        		echo $aryInspectors[$asgn];
			} ?>
        </td>
    </tr>

    <tr>
        <td class="indent">Violations Found:</td>

        <td>
        	<input type="radio" name="insp_violation_found" id="insp_violation_found"
            	value="N" onclick="ChangedReport()"<?php
				if ($insp_violation_found == "N") echo ' checked';?> />
				<span id="NoNoneSpan">No</span>
		</td>
		<td>
         	<input type="radio" name="insp_violation_found" id="insp_violation_found"
            	value="E" onclick="ChangedReport()"<?php
				if ($insp_violation_found == "E") echo ' checked';?> />
				<span id="ExteriorYesSpan">Yes</span>
        </td>
    </tr>

    <tr id="VioAddlRow">
    	<td>&nbsp;</td>
        <td>
        	<input type="radio" name="insp_violation_found" id="insp_violation_found"
            	value="B" onclick="ChangedReport()"<?php
				if ($insp_violation_found == "B") echo ' checked';?> />
				Both
		</td>
		<td>
        	<input type="radio" name="insp_violation_found" id="insp_violation_found"
            	value="I" onclick="ChangedReport()"<?php
				if ($insp_violation_found == "I") echo ' checked';?> />
				Interior Only
        </td>
    </tr>

    <tr>
        <td colspan="3" style="padding-left:10px; vertical-align:top; padding-bottom:5px">
        	<table>
        		<tr>
        			<td style="vertical-align:top; padding-right:10px">Notes:</td>
        			<td style="vertical-align:top">
			        	<textarea name="insp_notes" id="insp_notes" rows="3" cols="40"
			            	onChange="Changed()"><?php echo $insp_notes;?></textarea>
        			</td>
        		</tr>
        	</table>
        </td>
    </tr>

	<tr>
    	<td class="heading" colspan="3" style="padding-top:5px">
    		Inspection Report
    	</td>
    </tr>
    <tr>
        <td colspan="3" style="padding-left:10px">
        	<input type="checkbox" name="reportCheck" id="reportCheck" onclick="ChangedReport()" <?php
            	if ($insp_report == "Y" || $insp_report == "P") echo 'checked ';
				if ($allowreport == "N") echo 'disabled ';?>/>

			<?php
				if ($insp_report == "Y") {
					if ($insplink > '') { ?>
						Report has been uploaded.<?php
					} else { ?>
						<span style="color:red; font-weight:bold">
							Report was uploaded but is missing!
						</span><?php
					}
				} elseif ($allowreport == "Y") { ?>
					&nbsp;I will upload an Inspection Report.<?php
				} else { ?>
					No report was included with this inspection.&nbsp;&nbsp;<?php
					if ($ord_status != "Cancelled" && $ord_status != "Delivered"
							&& $ord_status != "Refund Due") { ?>
						<a href="javascript:AddReport()">Add Report</a><?php
					}
				}
			?>
        </td>
    </tr>

    <tr id="fileRow">
    	<td colspan="3" style="padding-top:5px; text-align:center">
    		<span id="uploadLink"><a href="javascript: UploadReport()">Upload Inspection Report</a></span>
    		<span id="reportLink"><a href="javascript: ViewReport()">View Report</a></span>
    		<span id="replaceLink" style="padding-left:12px">
    			<a href="javascript: ReplaceReport()">Replace Report</a>
    		</span>
    		<span id="removeLink" style="padding-left:12px">
    			<a href="javascript: RemoveReport()">Remove Report from Inspection</a>
    		</span>
    	</td>
    </tr>
    <tr>
    	<td colspan="3">
			<table style="width:100%; margin-top:20px; margin-bottom:5px">
				<tr>
			        <td style="width:50%; text-align:center">
			        	<input type="button" name="cmdSave" id="cmdSave" value="Save" onclick="SubmitIt('save')" />
			        </td>
			        <td style="width:50%; text-align:center">
			        	<input type="button" name="cmdCancel" id="cmdCancel" value="Back"
			            	onclick="CloseIt()" />
			        </td>
			    </tr>
			</table>
    	</td>
    </tr>
</table>

<script type="text/javascript">

ChangedType("init");

var emaillink 	= "<?php echo $emaillink;?>";
var via			= "<?php if ($vialink) echo 'Y'; else echo 'N';?>";
var changed 	= document.getElementById('changed').value;
var saved 		= document.getElementById('saved').value;
var status 		= "<?php echo $insp_status;?>";
var filethere	= "<?php if ($insplink > '') echo 'Y'; else echo 'N';?>";
var cam 		= "<?php echo $ord_cam;?>";

// For CMG, if inspection has not been closed check the report box.

if (status == "9") {
	// it has been cancelled or user can't make changes.
//alert(status + " " + can_insp);
	document.getElementById('insp_done_date').disabled = true;
	DisableAll(document.adiInspectionClose['insp_done_for'], '', 'N');
	document.getElementById('insp_done_by').disabled = true;
	DisableAll(document.adiInspectionClose['insp_violation_found'], '', 'N');
	document.getElementById('reportCheck').disabled = true;
	document.getElementById('insp_notes').disabled = true;
	if (filethere == "Y") {
		document.getElementById('uploadLink').style.display = "none";
		document.getElementById('replaceLink').style.display = "none";
		document.getElementById('removeLink').style.display = "none";
	} else {
		document.getElementById('fileRow').style.display = "none";
	}
	document.getElementById('cmdSave').disabled = true;

	// cancel button
	if (emaillink == "Y") {
		document.getElementById("cmdCancel").value = "Log Out";
	} else {
		document.getElementById("cmdCancel").value = "Back";
	}

} else {
	var allow = "<?php echo $allowreport;?>";
	if (filethere == "N") {
		if (allow == "N") {
			document.getElementById('fileRow').style.display = "none";
			document.getElementById('reportCheck').style.display = "none";
		} else {
			if (document.getElementById('reportCheck').checked) {
				document.getElementById('reportLink').style.display = "none";
				document.getElementById('replaceLink').style.display = "none";
				document.getElementById('removeLink').style.display = "none";
			} else {
				document.getElementById('fileRow').style.display = "none";
			}
		}

	} else {
		// report file is there
		if (allow == "N") {
			document.getElementById('uploadLink').style.display = "none";
			document.getElementById('replaceLink').style.display = "none";
			document.getElementById('removeLink').style.display = "none";
		} else {
			document.getElementById('uploadLink').style.display = "none";
		}
	}

	// save button
	if (changed == "Y" && saved == "N") {
		document.getElementById('cmdSave').disabled = false;

		// cancel button for unsaved
		if (emaillink == "Y") {
			document.getElementById("cmdCancel").value = "Cancel &amp; Log Out";
		} else {
			document.getElementById("cmdCancel").value = "Cancel & Go Back";
		}

	} else {
		document.getElementById('cmdSave').disabled = true;
		// cancel button for unchanged.
		if (emaillink == "Y") {
			document.getElementById("cmdCancel").value = "Log Out";
		} else {
			document.getElementById("cmdCancel").value = "Back";
		}
	} // end of else not changed.
} // end of else not cancelled.

var msg = "<?php echo $msg;?>";

if (msg > '') alert (msg);

document.getElementById("action").value = '';

</script>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
