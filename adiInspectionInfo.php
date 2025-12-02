<?php

/*
	Displays details of an inspection and allows only assignment and cancelling of an inspection.
	(Form adiInspectionClose is used to enter details of an inspection and mark it as complete.)

	Accessed as a page by another page or by email link. If link, it must contain:
		id=		insp_id
		un=		user_id of email recipient.

	2024-08-08 - Replaced ADI emails with new ones.
*/

// To fix encoded parameters:
if (isset($_SERVER['QUERY_STRING'])) $paramsIn  = $_SERVER['QUERY_STRING'];
else $paramsIn = '';
$paramsOut = urldecode($paramsIn);

if ($paramsOut > '' && $paramsIn != $paramsOut) {
	header("Location: " . $_SERVER['ORIG_PATH_INFO'] . "?" . $paramsOut);
}

include_once("adiInclude.php");

// This is to handle input from both old link and LinkHandler
if (isset($_GET['id'])) SessionSet(true, "adiInspectionInfo");
else SessionSet(false, "adiInspectionInfo");

require_once 'swiftmailer-5.x/lib/swift_required.php';
include_once("adiIncludeInspEmails.php");

/*
	If sn_vialink = 'Y', the user arrived via a link. Otherwise, they were logged in.
	That session var is set by SessionSet(true) and unset on every visit to adiMain.
	In this case, SessionSet also sets all vars needed for general processing.

	If uid is included in link, it should always be an inspector arriving via a
	  email link. Inspection ID MUST accompany the user id when the user id parameter
	  is present.
	If uid is included, function UserInfo() is called to load the proper session vars.
	If no user in link, but order ID is there, visibility depends upon
	  if session vars have been set.

	2017-09-21
		Added caller param to redirects to adiSessionExpired.
	2017-09-15
		Allowed for linking from adiLinkHandler as well as old email link.
*/

$vialink = $_SESSION['sn_vialink'] == 'Y';

if (isset($_GET['id'])) 		$_SESSION['sn_insp'] = $_GET['id'];
elseif (isset($_GET['iid']))	$_SESSION['sn_insp'] = LinkDecrypt($_GET['iid']);

if (isset($_GET['un'])) {
	if (!isset($_GET['id']) && !isset($_GET['iid'])) {
		trigger_error("GET[un] without GET[id]/GET[iid]");
		SessionKill("adiInspectionInfo(1)");
		header("location: adiSessionExpired.php?why=unauthorized&caller=InspectionInfo(1)");
		trigger_error("Redirect failed (1)");
		$txt = '<span style="color:red; font-size:120%; font-weight:bold">'
			. 'Redirect Failed<br></span><br>'
			. 'Please report this error by clicking '
			. '<a href="mailto: support@resaledocpro.com?subject=Redirect%20Failed: '
			. 'InspectionInfo(1) - ' . date('Y-m-d H:i:s', time()) . '">here</a>. '
			. 'If you would like us to contact you, include your name and phone.';
		die($txt);
	}
	$un = $_GET['un'];
	if (!$un > '' || !is_numeric($un)) $un = -1;

	// function UserInfo() loads the session (including sn_user_id) with the user
	//  data if a user with the passed ID exists. If error occurs, the text of the
	//	error is returned. If user does not exist, it goes to Access Denied.
	$txt = UserInfo($un, "adiInspectionInfo");
	if ($txt > '') {
		SessionKill("adiInspectionInfo(2)");
		die($txt);
	}
}

// Validate needed session vars.
$txt = '';
if (!isset($_SESSION['sn_can_inspect'])) $txt = "sn_can_inspect";
if (!isset($_SESSION['sn_insp'])) 		 $txt .= " sn_insp";
if ($txt > '') {
	trigger_error("Missing session var: " . trim($txt));
	SessionKill("adiInspectionInfo(3)");
	header("location: adiSessionExpired.php?why=expired&caller=InspectionInfo(3)");
	trigger_error("Redirect failed (3)");
	$txt = '<span style="color:red; font-size:120%; font-weight:bold">'
		. 'Redirect Failed<br></span><br>'
		. 'Please report this error by clicking '
		. '<a href="mailto: support@resaledocpro.com?subject=Redirect%20Failed: '
		. 'InspectionInfo(3) - ' . date('Y-m-d H:i:s', time()) . '">here</a>. '
		. 'If you would like us to contact you, include your name and phone.';
	die($txt);
}

$insp 	= $_SESSION['sn_insp'];
$un		= $_SESSION['sn_user_id'];
$ut		= $_SESSION['sn_user_type'];

if (!$insp > '' || !is_numeric($insp) || !$insp > 0) {
	if (!$insp > '') $txt = "(blank)";
	else $txt = $insp;
	trigger_error("Invalid inspection ID: " . $txt);
	die ('<br>The inspection ID provided was invalid. If this '
		. 'persists, contact Tech Support.');
}

if ($_SESSION['sn_can_inspect'] == "Y") {
	$allow_edits = 'Y';
} else {
	$allow_edits = 'N';
	if (isset($_GET['id']) || isset($_GET['iid'])) {
		trigger_error("Linked user " . $un . " does not have permission to inspect");
		SessionKill("adiInspectionInfo(4)");
		header("location: adiSessionExpired.php?why=permission&caller=InspectionInfo(4)");
		trigger_error("Redirect failed (4)");
		$txt = '<span style="color:red; font-size:120%; font-weight:bold">'
			. 'Redirect Failed<br></span><br>'
			. 'Please report this error by clicking '
			. '<a href="mailto: support@resaledocpro.com?subject=Redirect%20Failed: '
			. 'InspectionInfo(4) - ' . date('Y-m-d H:i:s', time()) . '">here</a>. '
			. 'If you would like us to contact you, include your name and phone.';
		die($txt);
	}
}


PagePut("adiInspectionInfo.php");
$calledBy = PagePrevGet();

$action = NullPost('action');

if ($action == 'back') {
	session_write_close();
	header("location: " . $calledBy);
}

$actiontime 		= date('Y-m-d H:i:s', time());
$aryInspectors 		= array();
$assnname			= '';
$camname			= '';
$camalias			= '';
$cancelwhy			= NullPost('cancelwhy');
$done_by_name		= '';
$err 				= '';
$insplink 			= '';
$lnk 				= '';
$mailed 			= '';
$msg				= '';
$onhold				= true;
$reportThere 		= false;

// NOTE! oldassignnee is a NAME, not an ID! Use insp_assigned_to for ID.
$oldassignee		= '';

// newassignee is an ID.
$newassignee		= -1;

// in case no record is returned.
$insp_status		= -1;
$ord_status 		= '';
$ord_fee_inspection = 0;
$ord_payment_method = '';
$ord_payment_received = '';

// this is just for backup. Should already be adiLogout if linked from email
if ($calledBy == "index.php") $calledBy = "adiLogout.php";

if ($calledBy == "adiOrderInfo.php") $nolink = "Y";
else $nolink = "N";

if ($calledBy == "adiLogout.php") $emaillink = "Y";
else $emaillink = "N";

$conn = ConnectDB();

if ($err == '') {
	// Get inspection info.
	$sql = "SELECT inspections.*, orders.*, ca1.ca_name, "
		 . "cam.cam_code, cam.cam_name, cam.cam_alias, "
		 . "cam.cam_inspections_cam, cam.cam_inspections_us, "
		 . "users.user_first as a_first, users.user_middle AS a_middle, "
		 . "users.user_last AS a_last "
		 . "FROM inspections "
		 . "INNER JOIN orders ON inspections.insp_ord_id = orders.ord_id "
		 . "INNER JOIN cam ON inspections.insp_cam = cam.cam_id "
		 . "INNER JOIN ca1 ON inspections.insp_ca = ca1.ca_id "
		 . "LEFT JOIN users ON inspections.insp_assigned_to = users.user_id "
		 . "WHERE inspections.insp_id = " . $insp;

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$action = '';
		$err = mysqli_error($conn);
		trigger_error("Query failed when retrieving order & inspection info: "
			. $err	. " SQL: " . $sql);
		$err = "Unable to retrieve order & inspection information. Please contact "
			. "Tech Support for assistance.";

	} elseif (mysqli_num_rows($qry) == 0) {
		mysqli_free_result($qry);
		$err = "No inspection with ID " . $insp . " found.  Contact Tech Support if you "
			. "believe this be an error.\\n";

	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);

		$_SESSION['sn_order'] = $ord_id;

		$camname = HTMLPrep($cam_name);
		$camalias = HTMLPrep($cam_alias);
		$assnname = HTMLPrep($ca_name);

		$onhold = $ord_status == "On Hold" || $ord_status == "Payment";

		if (!$cam_inspections_cam > '') $cam_inspections_cam = 0;
		if (!$cam_inspections_us > '') $cam_inspections_us = 0;

		$addr = trim($ord_home_house . " " . $ord_home_street);
		if ($ord_home_unit > '') $addr .= " # " . $ord_home_unit;

		$csz = $ord_home_city;
		if ($ord_home_state > '' && $ord_home_state != "??") $csz .= ", " . $ord_home_state;
		$csz = trim($csz . "  " . $ord_home_zip);

		$oldname = '';
		if ($a_first > '') $oldname = trim(substr($a_first,0,1) . ".");
		if ($a_middle > '') $oldname = trim($oldname . " " . substr($a_middle,0,1) . ".");
		$oldname = trim($oldname . " " . $a_last);
		$oldassignee = NullPost('oldassignee', $oldname);
	}
}

// Build inspectors' array.
$aryInspectors[-1] = "(Not Selected)";
if ($err == '') {
	$sql = "SELECT user_id AS id, user_first AS ufirst, user_middle AS umiddle, "
		.	"user_last AS ulast "
		.	'FROM users WHERE (user_insp = "Y" AND user_cam = ' . $insp_cam .')'
		.	' OR (user_type = "Inspector" AND user_state = "' . $ord_home_state . '") '
		.	'ORDER BY user_first, user_last';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = mysqli_error($conn);
		trigger_error("Query failed when retrieving list of inspectors: "
			. $err	. " SQL: " . $sql);
		$err = "Unable to retrieve list of inspectors. Please contact Tech Support "
			 . 'for assistance.';
	} elseif (mysqli_num_rows($qry) == 0) {
		$msg = "You have not designated any inspectors for your company.  To do so, edit the\\n"
			.	"user's record and check the Inspector box.";
		$action = 'cancel';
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
	// see if currently-assigned inspector is in the array.
	if ($insp_assigned_to == -1) {
		$newassignee = -1;
	} elseif (array_key_exists($insp_assigned_to, $aryInspectors)) {
		$newassignee = NullPost('newassignee', $insp_assigned_to);
	} else {
		$msg .= "The inspector originally assigned to this inspection (User " . $insp_assigned_to
			. ") is no longer in your list of inspectors.\\n";
		$newassignee = -1;
	}
}

if ($err == '') {
	// see if done by inspector is in the array.
	if ($insp_done_by == -1) {
		$done_by_name = "(Not yet done.)";
	} elseif (array_key_exists($insp_done_by, $aryInspectors)) {
		$done_by_name = $aryInspectors[$insp_done_by];
	} else {
		$msg .= "The inspector who did this inspection (User " . $insp_done_by . ") is "
			. "no longer in the list of inspectors.\\n";
		$done_by_name = "(Unknown)";
	}
}

if ($err == '') {
	// see if inspection report has been uploaded.
	$inspfilename = str_pad('' . $ord_id, 8, "0", STR_PAD_LEFT) . "_Insp.pdf";
	$inspfile = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/forms/" . $inspfilename;
	if (file_exists($inspfile)) {
		$insplink = "../clients/" . $cam_code . "/" . $ord_ca . "/forms/" . $inspfilename;
		$insp_report = "Y";
		$reportThere = true;
	}
	clearstatcache(true);
}

if ($err == '' && $reportThere && $action == 'reportdelete') {
	$action = '';
	// First verify that order/inpection CAN be updated:
	if ($ord_status == "Cancelled" || $ord_status == "Delivered" || $ord_status == "Refund Due") {
		$msg = "The current status of the order will not allow the report to be removed."
			. "\\n\\nContact Tech Support if you have questions.";
	} else {
		// set the status of the order back to "Inspection"
		$sql = 'UPDATE orders SET '
			.	'ord_status_next = ord_status, ord_status = "Inspection" '
			.	'WHERE ord_id = ' . $insp_ord_id;
		$qry = mysqli_query($conn, $sql);

		if (!$qry) {
			$err = mysqli_error($conn);
			trigger_error("Query failed when updating order to reflect deleting "
				. "inspection report: " . $err	. " SQL: " . $sql);
			$err = "Failed when updating order to reflect deleting inspection report."
				. '<br>(Report was not deleted and the order status was not updated.)'
				. "<br><br>Contact Tech Support if this is a recurring error.";
		} else {
			if (file_exists($inspfile)) {
				if (!unlink($inspfile)) {
					$msg = "Could not delete the inspection report file. Please advise "
						. "Tech Support\\nof the order number: " . $insp_ord_id . ".\\n\\n"
						. "FAILURE TO HAVE THE OLD REPORT REMOVED COULD RESULT\\n"
						. "IN IT BEING INCLUDED IN THE DELIVERY.";
				}
			}
			clearstatcache(true);
			$insp_report = "P";
			if ($insp_status == 5) $insp_status = 3;
			$sql = 'UPDATE inspections '
				. 'SET insp_status = ' . $insp_status . ', insp_report = "P" '
				. 'WHERE insp_id = ' . $insp;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$err = mysqli_error($conn);
				trigger_error("Query failed when deleting inspection report from inspection "
					. "record: " . $err	. " SQL: " . $sql);
				$err = "Failed when deleting inspection report from inspection record. "
					. "<br><br>Contact Tech Support if this is a recurring error.";
			}
		} // end of good query
	}
}

if ($err == '' && $action == 'reportdrop') {
	// drops the requirement for a report to be uploaded.
	$action = '';
	// See if order record can be updated. Inspection must have
	//	status of 3 and report of "P".
	if ($insp_status != 3 && $insp_report != "P") {
		$msg = "This inspection does not qualify for removal of the report requirement:\\n"
			.	"Inspection status is " . $insp_status . ". Report is '" . $insp_report . "'.\\n\\n"
			.	"Contact Tech Support if you have questions.";

	} else {

		$insp_report = "N";
		$insp_status = 5;
		$sql = 'UPDATE inspections SET insp_status = 5, insp_report = "N", '
			. 'insp_notes = REPLACE(insp_notes, "(See inspection report.)", "") '
			. 'WHERE insp_id = ' . $insp;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = mysqli_error($conn);
			trigger_error("Query failed when dropping requirement for inspection report: "
				. $err	. " SQL: " . $sql);
			$err = "Failed when updating order to reflect dropping requirement for the "
				. "inspection report. Neither inspection data nor order data was updated."
				. "<br><br>Contact Tech Support if this is a recurring error.";

		} else {
			// if order is being held for inspection, release it.
			if ($ord_status == "Inspection") {
				$sql = 'UPDATE orders SET '
					.	'ord_status = ord_status_next, ord_status_next = "" '
					.	'WHERE ord_id = ' . $insp_ord_id;
				$qry = mysqli_query($conn, $sql);

				if (!$qry) {
					$err = mysqli_error($conn);
					trigger_error("Query failed when updating status of order: " . $err
						. " SQL: " . $sql);
					$err = "Failed when updating order to reflect dropping report. A "
						. "manual inspection status change is now required.<br><br>"
						. "Contact Tech Support if you need assistance.";
				}
			}
		}
	}
}

if ($err == '' && $action == "cancelinsp") {

	$sql = 'UPDATE `inspections` SET '
		 . "insp_status = 9, insp_cancelled_date = '" . $actiontime . "', ";

	if ($insp_report == "P") $sql .= 'insp_report = "N", ';

	$sql .='insp_cancelled_by = "' . $_SESSION['sn_user_name'] . '", '
		 . 'insp_cancelled_reason = "' . $cancelwhy . '" '
		 . 'WHERE insp_id = ' . $insp;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = mysqli_error($conn);
		trigger_error("Query failed when cancelling inspection: " . $err
			. " SQL: " . $sql);
		$err = "Unable to cancel the inspection.  Please contact Tech Support "
			. "for assistance.";
	} else {
		// update the page variables.
		$insp_status = 9;
		$insp_cancelled_reason = $cancelwhy;
		$insp_cancelled_by = $_SESSION['sn_user_name'];
		$insp_cancelled_date = $actiontime;

		// Update the orders record.
		$sql= "UPDATE orders SET "
			. 'ord_inspect = "N"';

		if ($ord_status == "Inspection") {
			$sql .= ', ord_status = ord_status_next, ord_status_next = ""';
		} elseif ($ord_status_next == "Inspection") {
			$sql .= ', ord_status_next = ""';
		}

		$sql .= ' WHERE ord_id = ' . $ord_id;
		$qry = mysqli_query($conn, $sql);

		if (!$qry) {
			$err = mysqli_error($conn);
			trigger_error("Query failed when updating order for cancelled "
				. "inspection. (Inspection was cancelled.): " . $err
				. " SQL: " . $sql);
			$err = "Inspection was cancelled, but the order record could not be updated."
				. "<br><br>Please contact Tech Support immediately with the order number.";
		} else {
			// update page variables.
			$ord_inspect = "N";
			if ($ord_status == "Inspection") {
				$ord_status = $ord_status_next;
				$ord_status_next = "";
			}

			// Recompute the order's charges.
			// Note that this also calls StatusSet() and updates the orders record.
			if (!OrderCharges($insp_ord_id, "N", "InspectionInfo")) {
				$err = $_SESSION['sn_error'];
				$err = "Error updating order charges:<br>  " . $err
					. "<br><br>Please contact Tech Support immediately.";
			} else {

				$_SESSION['sn_email_id'] = -1;
				$msg = "The inspection was cancelled.";
				if ($insp_assigned_to > -1) {
					// PER MYLES, NO EMAILS FOR CMG!!
					if ($ord_cam == 492) {
						$msg .= "  Per Myles, no email has been sent.";
					} else {
						$mailed = SendInspEmail('cancel', $insp, $cancelwhy);
						if ($mailed > '') {
							$msg .= " We could not send an email to notify the inspector: "
								. $mailed . "\\n\\n";
						} else {
							$msg .= " The inspector was notified by email.";
						}
					} // end of not CMG
				} // end of qualifies for email
			} // end of good charges update
		} // end of good orders update query
	} // end of good inspection update query
}

if ($err == '' && $action == "assign") {
	$sql = 'UPDATE `inspections` SET '
		 . "insp_status = 1, "
		 . "insp_assigned_date = '" . $actiontime . "', "
		 . 'insp_assigned_to = "' . $newassignee . '" '
		 . 'WHERE insp_id = ' . $insp;
	$qry = mysqli_query($conn, $sql);

	if (!$qry) {
		$err = mysqli_error($conn);
		trigger_error("Query failed when assigning inspector: " . $err
			. " SQL: " . $sql);
		$err = "Unable to assign the inspection.  Please try again later.  If the problem "
			 . "persists, contact Tech Support.";
		$action = '';
	} else {
		$insp_status = 1;
		$msg = "The inspector has been assigned.";
		$insp_assigned_date = $actiontime;
		$insp_assigned_to = $newassignee;
		$_SESSION['sn_email_id'] = -1;
		/* Per Myles, no emails for CMG! */
		if ($ord_cam == 492) {
			$msg .= "  Per Myles, no email has been sent.";
			$mailed = false;
		} else {
			$mailed = SendInspEmail('assign', $insp, $oldassignee);
			if ($mailed > '') $msg .= "\\n\\n" . $mailed;
		}
	}
}

if ($err == '' && ($action == "assign" || $action == "cancelinsp")) {
	// Add order history record.
	$sql = "INSERT INTO `orders_history` "
		.	"( hist_ord_id, hist_time, hist_action, hist_user, hist_note, hist_email_id ) "
		 . "VALUES ( "
		 . $insp_ord_id . ", "
		 . "'" . $actiontime . "', ";

	if ($action == "assign") {
		$sql .= '"Inspector Assigned", "' . $_SESSION['sn_user_name'] . '", "Assigned to '
			. $aryInspectors[$insp_assigned_to] . '", ';
	} else {
		$sql .= '"Inspection Cancelled", "' . $_SESSION['sn_user_name'] . '", "Reason: '
			. $cancelwhy . '", ';
	}

	$sql .= $_SESSION['sn_email_id'] . " )";

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = mysqli_error($conn);
		trigger_error("Query error when adding history record: " . $err
			. " SQL: " . $sql);
		$err = "Unable to add history record.  Please contact Tech Support "
			. "so that we can detemine cause.";
		$action = '';
	}
}

if ($action == "orderinfo") {
	$_SESSION['sn_return'] = 'adiInspectionInfo.php';
	$lnk = "adiOrderInfo.php";
	$action = "goto";
}

if ($action == "results") {
	$_SESSION['sn_return'] = 'adiInspectionInfo.php';
	$lnk = "adiInspectionClose.php";
	$action = "goto";
}

if ($action == "cancel" || $action == "close") {
	$lnk = PagePop();
	$action = "goto";
}

if ($action == "home") {
	$lnk = 'adiMain.php';
	$action = "goto";
}

$reportThere = false;
if ($err == '') {
	$inspfilename = str_pad('' . $ord_id, 8, "0", STR_PAD_LEFT) . "_Insp.pdf";
	$inspfile = $siteroot . "/clients/" . $cam_code . "/" . $insp_ca . "/forms/" . $inspfilename;
	if (file_exists($inspfile)) {
		$insplink = "../clients/" . $cam_code . "/" . $insp_ca . "/forms/" . $inspfilename;
		$reportThere = true;
	}
}

mysqli_close($conn);

if ($action == "goto" && $lnk > "") {
	if (isset($_SESSION['sn_email_id'])) unset($_SESSION['sn_email_id']);
	session_write_close();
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
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Cache-control" content="no-cache">

<title>Inspection Information</title>

<script src="adiInclude.js"></script>

<script type="text/javascript">
<!--hide

msg = "<?php echo $msg;?>";
if (msg > '') {
	alert(msg);
}

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function Assign()
{
	var who = document.getElementById("newassignee").value;
	var old = "<?php echo '' . $insp_assigned_to;?>";
	if (!(who == old)) {
		if (who > 0) {
			SubmitIt('assign');
		} else {
			alert("You must select an inspector from the list.");
		}
	}
}

function AssigneeChange()
{
//	document.getElementById("newassignee").value = -1;
	document.getElementById("asgnName").style.display = "none";
	document.getElementById("asgnCng").style.display = "";
	document.getElementById("asgnNew").style.display = "none";
}

function CancelInsp()
{
	var ords = "<?php echo $ord_status;?>";

	if (ords == "Delivered") {
		txt = "This order has already been completed and billed, so the inspection cannot be cancelled.\n\n"
			+ "If you still want to credit the customer, contact Customer Service.";
		alert(txt);
		return;
	}

	if (ords == "Cancelled") {
		txt = "This order has been cancelled so the inspection should have been cancelled, as well.\n"
			+ "Please advise Tech Support to check this order.";
		alert(txt);
		return;
	}

	var ins = "<?php echo $insp_status;?>";

	if (ins == "9") {
		// Inspection has already been cancelled.
		alert("This inspection has already been cancelled, so you should not have the option to \n"
			+ "cancel it again.  Please get Tech Support to check into this.");
		return;
	}

	var cge = "<?php if ($ord_fee_inspection > 0) echo "Y"; else echo "N";?>";
	var how = "<?php echo $ord_payment_method;?>";
	var paid = "<?php echo $ord_payment_received;?>";

	var msg = "To cancel this inspection, enter the reason for cancelling in the box "
			+ 'provided and click the "Cancel" button.  Note that cancelling '
			+ 'an inspection cannot be "undone".' + "\n\n";

	if (cge == "Y") {
		// A fee was charged.
		msg = msg + "The charges for this order will be adjusted accordingly";

		if (paid == "Y") {
			// A fee was charged and the payment collected.
			if (how == "Credit Card" || how == "PayPal") {
				msg = msg + " and a refund will be \n"
						  + "issued automatically when the order is delivered.";
			} else {
				msg = msg + ".  After the order is \ndelivered, management "
						  + "is responsible for issuing any refund due to the customer.";
			}
		} else {
			// Fee charged, but not yet paid.
			msg = msg + ".";
		}

	} else {
		// No fee was charged for the inspection.
		msg = msg + "As no inspection fee applied, no adjustment to the charges will be made.";
	}

	document.getElementById("cancelInfo").style.display = "";
	document.getElementById("CnlTxt").style.display = "none";
	document.getElementById("CnlBox").style.display = "";
	document.getElementById("CnlBtn").style.display = "";
	alert(msg);
}

function CancelDo()
{
	var why = document.getElementById("cancelwhy").value;
	if (why.length > 7) {
		SubmitIt('cancelinsp');
	} else {
		alert("You must enter a reason for canceling this inspection.\n(Minimum of 8 characters.)");
	}
}

function ChangedWhy()
{
	ctl = document.getElementById('cancelwhy');
	var txt = ctl.value;
	if (txt > '') {
		txt = txt.substr(0,1).toUpperCase() + txt.substr(1);
		if (txt.substr(txt.length - 1, 1) == ".") {
			// it's OK
		} else {
			txt = txt + ".";
		}
		ctl.value = txt;
	}
}

function ReportDrop(rptthere)
{
	// if param = "Y" a report has been uploaded.
	if (rptthere == "Y") {
		var msg = "If you click OK, the Inspection Report that has been uploaded will be "
				+ "removed from this inspection and the inspection status will be reset to "
				+ "'Report Pending'.  Click Cancel to not do this.";
		if (confirm(msg)) {
			SubmitIt('reportdelete');
		} else {
			return;
		}
	} else {
		var msg = "If you click OK, the requirement that an Inspection Report be uploaded "
				+ "for this inspection will be removed and the order status will be reset "
				+ "accordingly.  Click Cancel to not do this.";
		if (confirm(msg)) {
			SubmitIt('reportdrop');
		} else {
			return;
		}
	}
}

function ReportUpload()
{
	var url = "adiFormUpload.php?type=I";
	var atr = "width=750, height=600, screenX=100, left=100, screenY=50, top=50, scrollbars=yes, toolbar=no, location=no, directories=no, status=no, menubar=no, copyhistory=no, resizable=yes";
	var test = window.open(url, "newform", atr);
}

function ReportView()
{
	var url = "<?php echo $insplink;?>";
	if (url > '') {
		var rand = Math.floor((Math.random() * 1000) + 1);
		url += "?r=" + rand;
		var opt = "status=0, menubar=1, toolbar=0, width=800, height=750, "
				+ "scrollbars=1, resizable=1";
		window.open (url, "docview", opt);
	} else {
		alert("No link to report.");
	}
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiInspectionInfo);
	document.adiInspectionInfo.submit();
}

</script>


<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	table 		{ border-style:none; margin-top:10px }
	p.blueheading 	{ font-weight:bold; margin-top:10px; margin-bottom:0px; padding-top:0px; padding-bottom:0px; color:rgb(#a00000) }
	td.heading 	{ font-weight:bold; padding-bottom:5px; color:rgb(#a00000) }
	td.bold		{ width:140px; padding-right:2px; padding-bottom:2px; font-weight:bold;  }
	td.indent 	{ width:140px; padding-left:10px; padding-right:2px }
	td.warn		{ font-weight:bold; color:red }

</style>

</head>

<body>
<div class="container">

<form name="adiInspectionInfo" action="adiInspectionInfo.php" method="post">

<?php
	if (!$vialink) PageHeader("Inspection Information");

	if ($err > '') {

		if ($calledBy == "adiLogout.php") $lnk = "adiLogout.php";
		else $lnk = "adiMain.php";

		trigger_error(str_replace("<br>", "  ", $err));
		$err = '<br><br>' . $err . '<br><br>'
			. '<a href="' . $lnk . '">Close</a>';
		die($err);
	}
?>

<input type="hidden" name="action" 	 	id="action" 	value="<?php echo $action;?>" />
<input type="hidden" name="nolink"		id="nolink"		value="<?php echo $nolink;?>" />
<input type="hidden" name="calledBy"	id="calledBy"	value="<?php echo $calledBy;?>" />
<input type="hidden" name="oldassignee" id="oldassignee"
	value ="<?php echo $oldassignee;?>" />
<input type="hidden" name="insp_assigned_to"id="insp_assigned_to"
	value ="<?php echo $insp_assigned_to;?>" />

<?php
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
        	Inspection Details
        </td>
    </tr><?php
}

if ($vialink || $ut == "System Admin" || $ut == "Public User") { ?>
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
        <td style="padding-top:10px; padding-bottom:10px"><?php
        	if ($nolink == "Y") {
        		echo $ord_number;
        	} else { ?>
        		<a href="javascript: SubmitIt('orderinfo')"><?php echo $ord_number;?></a><?php
        	} ?>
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
	if ($ord_status == "On Hold") { ?>
		<p style="margin-top:10px; margin-bottom:10px; color:red">
        	<b>* This order is On Hold. *<br>
        	* Changes cannot be made until the Hold is released. *</b>
        </p><?php
	}
	if ($ord_status == "Payment") { ?>
		<p style="margin-top:10px; margin-bottom:10px; color:red">
        	<b>* This order is awaiting payment. *<br>
        	* Changes cannot be made until it is paid. *</b>
        </p><?php
	}
?>

<table id="cancelLnk">
	<tr>
        <td style="padding-left:10px"><a href="javascript: CancelInsp()">Cancel This Inspection</a></td>
    </tr>
</table>

<table id="cancelInfo">
    <tr>
    	<td class="heading" colspan="2">Cancellation Information</td>
    </tr>
    <tr>
        <td class="indent">Date/Time:</td>
        <td>
<?php 		if (!GoodDate($insp_cancelled_date)) echo '(n/a)';
			else echo date('D M j, Y g:i a T', strtotime($insp_cancelled_date));?>
        </td>
    </tr>
    <tr>
        <td class="indent">By:</td>
        <td><?php echo $insp_cancelled_by;?></td>
    </tr>
    <tr>
        <td class="indent">Reason:</td>
        <td id="CnlTxt"><?php
			if (!$insp_cancelled_reason > '') echo '(not provided)'; else echo $insp_cancelled_reason;?>
        </td>
        <td id="CnlBox">
        	<input type="text" name="cancelwhy"	id="cancelwhy" size="36" onchange="ChangedWhy()"/>
        </td>
    </tr>
    <tr id="CnlBtn">
    	<td class="indent" colspan="2" style="text-align:center; padding-top:8px">
            <input type="button" value="Cancel Inspection" onclick="javascript: CancelDo()" />
		</td>
    </tr>
</table>

<table id="asgnNot">
	<tr>
		<td class="heading">Assignment Information</td>
	</tr>
	<tr>
		<td class="indent">
			<?php if ($insp_status > 2) echo '(Never assigned.)'; else echo "(Not assigned)";?>
		</td>
	</tr>
</table>

<table id="asgnInfo">
	<tr>
		<td class="heading" colspan="3">Assignment Information</td>
	</tr>
    <tr>
     	<td class="indent">Date/Time:</td>
        <td colspan="2">
<?php		if (!GoodDate($insp_assigned_date)) echo '(Not yet assigned.)';
			else echo date('D M j, Y g:i a T', strtotime($insp_assigned_date));?>
        </td>

    </tr>
    <tr>
        <td class="indent"><?php if ($newassignee > 0) echo 'Assigned To:'; else echo 'Assign To:';?></td>

        <td id="asgnName"><?php echo $aryInspectors[$newassignee]; ?></td>

        <td id="asgnCng">
            <select name="newassignee" id="newassignee" onchange="Assign()" ><?php
                OptionsFromArray2($aryInspectors, $newassignee); ?>
            </select>
	    </td>
    	<td>&nbsp;</td>
	</tr>
    <tr id="asgnNew">
        <td colspan="3" style="padding-left:10px; padding-top:5px"><a href="javascript: AssigneeChange()">Change Inspector Assignment</a></td>
    </tr>
</table>

<table id="notDoneInfo">
	<tr>
		<td class="heading">Inspection Results</td>
	</tr>
	<tr>
     	<td style="padding-left:10px;"><?php
			if ($insp_status == 9) {
				echo "(Never done.)";
			} elseif ($insp_status == 0 || $insp_assigned_to == -1) {
				echo "(Inspection cannot be entered until Inspector is assigned.)";
			} else {
				echo "Inspection has not yet been done.";
			} ?>
        </td>
	</tr>
	<tr id="notDoneLnk">
        <td style="padding-left:10px">
        	<a href="javascript: SubmitIt('results')">Enter Inspection Results</a>
        </td>
    </tr>
</table>

<table id="doneInfo">
	<tr>
		<td colspan="2" class="heading">Inspection Results</td>
	</tr>
    <tr>
        <td class="indent">Inspection Date:</td>
        <td><?php
        	if (GoodDate($insp_done_date)) echo date('D, M j, Y', strtotime($insp_done_date));
			else echo '(not yet done)';?>
        </td>
    </tr>
    <tr>
        <td class="indent">Areas Inspected:</td>
        <td>
<?php 		if ($insp_done_for == "E") 		echo "Exterior Only";
			elseif ($insp_done_for == "B")	echo "Both Interior &amp; Exterior";
			else echo "(not yet done)";
?>
        </td>
    </tr>
    <tr>
        <td class="indent">Inspector:</td>
        <td><?php
			if ($insp_done_by < 1) echo "(not yet done)";
			else echo $aryInspectors[$insp_done_by];?>
        </td>
    </tr>
    <tr>
        <td class="indent">Violations Found:</td>
        <td>
<?php		switch ($insp_violation_found) {
				case "N":
					echo "None";
					break;
				case "E":
					if ($insp_reqd_for == "E") echo "Yes";
					else echo "Exterior";
					break;
				case "I":
					echo "Interior";
					break;
				case "B":
					echo "Interior &amp; Exterior";
					break;
				default:
					echo "(no data)";
					break;
			}
?>
        </td>
    </tr>
    <tr>
        <td class="indent">Details:</td>
        <td><?php
			if (!$insp_notes > '') echo "(no info)";
			else echo $insp_notes;?>
        </td>
    </tr>
	<tr id="EditLnk">
        <td colspan="2" style="padding-left:10px; padding-top:2px">
        	<a href="javascript: SubmitIt('results')">Edit Inspection Results</a>
        </td>
    </tr>
</table>

<table id="rptInfo">
	<tr>
		<td class="heading">Inspection Report</td>
	</tr>
    <tr>
        <td style="padding-left:10px"><?php
			if ($ord_status == "Cancelled" || $ord_status == "Delivered"
			|| $ord_status == "Refund Due" || $insp_status == 9) {
			// the order is no longer pending.
				if ($reportThere) {
					?>Report was uploaded.<?php
				} elseif ($insp_report == "Y") {
					?><span style="color:red"><b>Data indicates report was uploaded, but it is not there.</b></span><?php
				} else {
					?>No Report was ever uploaded.<?php
				}

			} elseif ($insp_status < 3) {
				if ($reportThere) {
					?><span style="color:red"><b>A report has already been uploaded for this inspection.<br>
					This conflicts with the inspection's current status.</b></span><?php
				} else {
					?>(Report cannot be uploaded until inspection is complete.)<?php
				}

			} elseif ($insp_status == 3) {
				if ($reportThere) {
					?><span style="color:red"><b>A report has already been uploaded for this inspection.<br>
					This conflicts with the inspection's current status.</b></span><?php
				} else {
					?><span style="color:red"><b>Order is awaiting upload of the Report.</b></span><?php
				}

			} elseif ($insp_status == 5) {
				if ($insp_report == "N") {
					if ($reportThere) {
						?><span style="color:red"><b>A report was uploaded for this inspection. This <br>
						conflicts with the data in the inspection record.</b></span><?php
					} else {
						?>(No report included with this inspection.)<?php
					}

				} elseif ($insp_report == "P") {
					if ($reportThere) {
						?><span style="color:red"><b>A report was uploaded for this inspection and the inspection<br>
						was closed, but the data still shows the report as Pending.</b></span><?php
					} else {
						?><span style="color:red"><b>This inspection is flagged as Closed, but also shows that the<br>
						inspection report is still pending. No report was found.</b></span><?php
					}

				} elseif ($insp_report == "Y") {
					if ($reportThere) {
						echo 'The Report has been uploaded.';
					} else {
						?><span style="color:red"><b>This inspection shows that a report was uploaded, but no report was found.</b></span><?php
					}

				} else {
					?><span style="color:red"><b>The report uploaded flag is invalid. Contact Tech Support.</b></span><?php

				} // end of insp_report tests for status = 5.

			} else {
				?><span style="color:red"><b>The inspection status code is invalid. Contact Tech Support.</b></span><?php

			} // end of insp_status tests. ?>
        </td>
    </tr>

    <tr>
    	<td style="padding-left:10px; padding-top:5px">
<?php
	// If report has been done, show a link to it even if cancelled.  If either inspection
	// or order has been cancelled, or order has been delivered, do not allow update or deletion.
	$txt = '';
	if ($reportThere) { ?>
        <a href="javascript: ReportView()">View Report</a><?php
		if ($ord_status == "Cancelled" || $ord_status == "Refund Due"
		|| $ord_status == "Delivered" || $insp_status == 9) {
			// nothing done
		} else { ?>&nbsp;&nbsp;
            <a href="javascript: ReportUpload()">Replace Report</a><?php
		}

	} elseif (($insp_status == 3 || $insp_report != "N")
		&& $insp_status != 9 && $ord_status != "Cancelled") {
			?><a href="javascript:ReportUpload()">Upload Inspection Report</a><?php
	} else {
		$txt = '&nbsp;';
	} ?>
    	</td>
    </tr><?php

if ($insp_status != 9 && $insp_status > 1 && $ord_status != "Cancelled"
&& $insp_report != "N" && ($ut == "Client Admin" || $ut == "System Admin")) {
	if ($reportThere) $there = "Y";
	else $there = "N"; ?>
    <tr>
    	<td style="padding-left:10px; padding-top:5px">
        	<a href="javascript:ReportDrop('<?php echo $there;?>')"><?php
				if ($reportThere) echo 'Remove Uploaded Report';
				else echo "Don't Require Report";?></a>
        </td>
	</tr><?php
} ?>
</table>

<table style="width:400px; margin-top:15px; margin-bottom:15px">
	<tr>
    	<td style="text-align:center"><?php
        	if ($calledBy == "adiLogout.php") $txt = "Log Out";
        	else $txt = "Back";	?>
        	<a href="javascript: SubmitIt('back')"><?php echo $txt;?></a>
		</td>
	</tr>
</table>

<script type="text/javascript">

var ut = "<?php echo $ut;?>";
var stus = "<?php echo $insp_status;?>";
var insp = "<?php echo $_SESSION['sn_can_inspect'];?>";
var ordstus = "<?php echo $ord_status;?>";
var onhold = <?php if ($onhold) echo 'true'; else echo 'false';?>;

// CANCEL INFO
// Cancel info is only displayed if the order has been cancelled.
document.getElementById("cancelLnk").style.display = "none";
document.getElementById("cancelInfo").style.display = "none";

if (stus == 9) document.getElementById("cancelInfo").style.display = "";
if (stus < 3 && !(ordstus == "Delivered") && !(onhold)) {
	if (ut == "System Admin" || ut == "Client Admin") {
		document.getElementById("cancelLnk").style.display = "";
	}
}


// ASSIGN INFO
// Assign info is only displayed if there is data.  Options are displayed according to user type.
// Turn off all controls.  Turn back on if needed.

document.getElementById("asgnNot").style.display = "none";
document.getElementById("asgnInfo").style.display = "none";
document.getElementById("asgnName").style.display = "none";
document.getElementById("asgnCng").style.display = "none";
document.getElementById("asgnNew").style.display = "none";

var asgn = "<?php if (!GoodDate($insp_assigned_date)) 	echo "N"; else echo "Y";?>"
var done = "<?php if (!GoodDate($insp_done_date)) 		echo "N"; else echo "Y";?>";
var ords = "<?php echo $ord_status;?>";

// Hide the cancel box and button.
document.getElementById("CnlBox").style.display = "none";
document.getElementById("CnlBtn").style.display = "none";

// Hide unwanted controls.
if (onhold) {
		document.getElementById("asgnInfo").style.display = "";
		document.getElementById("asgnName").style.display = "";

} else if (stus > 1) {
	if (asgn == "Y") {
		document.getElementById("asgnInfo").style.display = "";
		document.getElementById("asgnName").style.display = "";
	} else {
		document.getElementById("asgnNot").style.display = "";
	}

} else {
	// test for editing.
	if (ut == "System Admin" || ut == "Client Admin") {
		// show the selector and, if reqd, the link.
		document.getElementById("asgnInfo").style.display = "";
		if (stus == 1) {
			// It's been assigned.  Show the name and link.
			document.getElementById("asgnName").style.display = "";
			document.getElementById("asgnNew").style.display = "";
		} else {
			// Show only the selector.
			document.getElementById("asgnCng").style.display = "";
		}
	} else {
		// Has it been assigned?
		if (asgn == "Y") {
			// Show the table and name.
			document.getElementById("asgnInfo").style.display = "";
			document.getElementById("asgnName").style.display = "";
		} else {
			// Show the message.
			document.getElementById("asgnNot").style.display = "";
		}
	}
}

// DONE INFO
// Done info is only displayed if there is data.  Link to close is only displayed if
// order has not been cancelled and inspection has not been done.

	document.getElementById("notDoneInfo").style.display = "none";
	document.getElementById("EditLnk").style.display = "none";
	document.getElementById("doneInfo").style.display = "none";
	document.getElementById("notDoneLnk").style.display = "none";

if (done == "Y") {
	// Inspection completed.  If order not delivered or cancelled and inspection not cancelled, show edit link.
	document.getElementById("doneInfo").style.display = "block";
	if (ut == "Inspector" || ut == "System Admin" || ut == "Client Admin") {
		if ((ordstus == "New" || ordstus == "Submitted" || ordstus == "Inspection") && !(stus == 9)) {
			document.getElementById("EditLnk").style.display = "";
		}
	}
} else {
	// Inspection not done.  If neither order nor inspection has been cancelled, show the link.
	document.getElementById("notDoneInfo").style.display = "";
	if (ut == "Inspector" || ut == "System Admin" || ut == "Client Admin") {
		if (!(stus == 9) && stus > 0 && !(ordstus == "Cancelled") && !(onhold)) {
			document.getElementById("notDoneLnk").style.display = "";
		}
	}
}

var mailed = "<?php echo $mailed;?>";
if (mailed > '') alert(mailed);

document.getElementById("action").value = '';

</script>

<?php session_write_close();?>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
