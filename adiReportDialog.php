<?php
include_once("adiInclude.php");
session_start();

/*
	Displays wait graphic and attempts to generate the report(s).  If successful,
	it opens the report(s) and waits for click of Yes or No button.  Depending
	upon the answer, it updates the status of order and re-submits Approve Order
	with the proper action and closes itself. That page continues the processing.

	ajax_report_generator returns either "success" or "bad".
	Button on this page sets action to "approve".

*/

function CreateCustomPath()
{
	global $siteroot, $conn, $ord, $err, $type;
	
	if (!$ord > 0) {
		trigger_error("CreateCustomPath(): Bad order ID: '" . $ord . "'");
		$err = "Bad order ID.";
		return '';
	}
	
	$sql = 'SELECT ord_ca AS ca, ord_number AS pon, ord_report_version AS ver, cam_code AS camcode '
		.	'FROM orders INNER JOIN cam ON ord_cam = cam_id '
		.	'WHERE ord_id = ' . $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error('CreateCustomPath(): Bad query: ' . mysqli_error($conn));
		$err = "Bad query.";
		return '';
	}
	if (mysqli_num_rows($qry) == 0) {
		trigger_error('CreateCustomPath(): No data.');
		$err = "No data.";
		return '';
	}
	$row = mysqli_fetch_assoc($qry);
	extract($row);
	mysqli_free_result($qry);
	
	$newver = $ver + 1;
	$version = str_pad($newver, 2, "0", STR_PAD_LEFT);
	
	// Format report file name.
	// As of 1/15/2015 the old order number format is no longer supported.
	if ($type == "Submit") {
		$filename = str_pad($ord, 8, "0", STR_PAD_LEFT) . "_Draft.pdf";
	} else {
		$filename = $pon . "_" . $version . ".pdf";
	}
	$path = $siteroot . "/clients/" . $camcode . "/" . $ca . "/reports";

	if (!is_dir($path)) {
		if (!mkdir($path, 0777, true)) {	// NOTE: MODE DOES NOT WORK FOR WINDOWS.
			trigger_error("CreateCustomPath(): Could not create report directory " . $path);
			$err = "Could not create report directory.";
			clearstatcache(true);
			return '';
		}
	}

	clearstatcache(true);
	$path .= "/" . $filename;	
		
	// If file already exists, it will be deleted.
	if (file_exists($path)) {
		if (!unlink($path)) {
			trigger_error("CreateCustomPath(): Could not delete old file " . $path);
			$err = "Could not delete old file.";
			clearstatcache(true);
			return '';
		}
	}
	clearstatcache(true);
	
	return $path;
	
} // end of function CreateCustomPath().

// Begin generate code.
if (!isset($_SESSION['sn_active'])) 	die("Restricted access.");
if (!isset($_SESSION['sn_user_id']))	die("No user ID.");
else $uid = $_SESSION['sn_user_id'];

// Report Generator sets the value of $_SESSION['sn_report_path'] 
//	for standard reports. Custom routines set it otherwise.

$ord 		= NullPost('ord', -1);
$lend		= NullPost('lend', -1);
$type		= NullPost('type');
$frm		= NullPost('frm');
$action 	= NullPost('action', 'opening');
$err 		= NullPost('err');
$rptFile	= NullPost('rptFile');
$lendFile	= NullPost('lendFile');

// Parameter validation.
if (isset($_GET['ord'])) $ord = $_GET['ord'];

if (isset($_GET['lend'])) $lend = $_GET['lend'];

if (isset($_GET['type'])) $type = $_GET['type'];

if (isset($_GET['form'])) $frm = $_GET['form'];
	
if (!$ord > 0) {
	$action = 'close';
	$err = "Order ID is required.  Cannot continue.";
}
if (!$type > '') {
	$action = 'close';
	$err = 'No approval type.';
}
if (!$frm > '') {
	$action = 'close';
	$err = 'No form name.';
}

if ($action == "goodreport") {
	$rptFile = $_SESSION['sn_report_path'];

	if (!is_file($rptFile)) {
		$err = "Report file is missing.";
		$action = "badreport";
		$rptFile = '';
	} else {
		$rptFile = str_ireplace($siteroot, "", $rptFile);
		$rptFile = "/adi/" . $rptFile;
	}
	clearstatcache(true);

	if ($action == "goodreport" && $lend > 0) {
	
		// Note: Lender form has not been generated at this point.

		$lendFile = $_SESSION['sn_report_path'];
		$x = stripos($lendFile, "reports");
		$lendFile = substr($lendFile, 0, $x) . "forms/" 
			. str_pad($ord, 8, "0", STR_PAD_LEFT);
		if ($type == "Submit") $lendFile .= "_DraftLender.pdf";
		else $lendFile .= "_Lender.pdf";
//die("sn_report_path: " . $_SESSION['sn_report_path'] . '<br>lendFile: ' . $lendFile);

		require_once("adiIncludeSetasign.php");
		$result = CreateLenderForm($ord, $uid, $lend, $lendFile);

		if ($result != "success") {
			$err = $result;
			$action = "badreport";
			
		} elseif (!is_file($lendFile)) {
			$err = "Lender form is missing.";
			$action = "badreport";
			$lendfile = "";
		} else {
			$lendFile = str_ireplace("D:/wwwroot", "", $lendFile);
//die($siteroot . '<br>' . $lendFile);
		}
		clearstatcache(true);
	}
}
	
$conn = ConnectDB();

if ($action == "badreport") {
	// delete any generated reports.
	if ($rptFile > '') {
		if (is_file($_SESSION['sn_report_path'])) unlink($_SESSION['sn_report_path']);
		clearstatcache(true);
	}
	if ($lendFile > "") {
		$lendFile = $siteroot . $lendFile;
		if (is_file($lendFile)) unlink($lendFile);
		clearstatcache(true);
	}		
}
	
if ($err == '' && $action == 'ncrealtor') {
	$rptFile = CreateCustomPath();
	if (!$rptFile > '') {
		// path error
		$action == 'badreport';
		
	} else {
		
		$_SESSION['sn_report_path'] = $rptFile;
		require_once("adiIncludeSetasign.php");
		$result = CreateNCREALTOR($ord, $uid);
	
		if ($result != "success") {
			$err = $result;
			$action = "badreport";
			$rptFile = '';
		} else {
			$action = "goodreport";
			$rptFile = str_ireplace($siteroot, "", $rptFile);
		}
	}
}

if ($err == '' && $action == 'trec_form') {
	$rptFile = CreateCustomPath();
	if (!$rptFile > '') {
		// path error
		$action == 'badreport';
		
	} else {
		$_SESSION['sn_report_path'] = $rptFile;
		require_once("adiIncludeSetasign.php");
		$result = CreateTREC($ord, $uid);
	
		if ($result != "success") {
			$err = $result;
			$action = "badreport";
			$rptFile = '';
		} else {
			$action = "goodreport";
			$rptFile = str_ireplace($siteroot, "", $rptFile);
		}
	}
}

if ($err == '' && $action == 'fl_estoppel') {
	$rptFile = CreateCustomPath();
	if (!$rptFile > '') {
		// path error
		$action == 'badreport';
		
	} else {
		$_SESSION['sn_report_path'] = $rptFile;
		require_once("adiIncludeSetasign.php");
		$result = CreateFL_Estoppel($ord, $uid);
	
		if ($result != "success") {
			$err = $result;
			$action = "badreport";
			$rptFile = '';
		} else {
			$action = "goodreport";
			$rptFile = str_ireplace($siteroot, "", $rptFile);
		}
	}
}

if ($action == 'approve') {
	if ($type == "Submit") {
		// update status
		$sql =	'UPDATE orders SET '
			.	'ord_status = "Submitted", ord_status_next = "" '
			.  	'WHERE ord_id = ' . $ord;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$txt = "Could not update to Submitted status for order ID " . $ord;
			trigger_error($txt . ': ' . mysqli_error($conn));
			$err = $txt . ". Contact Tech Support with the order number.";
			$action = 'close';
			
		} else {

			// If an error occurs in the next 2 operations, it is silent.		
			// Add history record.
			$hist = HistoryAdd($ord, "Submitted");
			if ($hist == -1) {
				trigger_error("Adding of Submitted history record failed for order ID "
					. $ord . ".");
			}

			// update the order statistics.
			$sql =	"UPDATE orders_stats "
				.	"SET stats_submitted_time = "
				.	"IF(stats_submitted_time IS NULL,"
				.	" (TIMESTAMPDIFF(SECOND, stats_submitted_time, SYSDATE()) / 3600 / 24)," 
				.	" stats_submitted_time), "
				.	"stats_submitted_num = stats_submitted_num + 1 "
				.	"WHERE stats_ord = " . $ord;
			$qry = mysqli_query($conn, $sql);
			
			if (!$qry) {
				trigger_error("Unable to update Submitted statistics for order ID " 
					. $ord . ": " . mysqli_error($conn));
			}
			$action = 'submitted';
		} // end of orders update
	
	} else {
		// type is Approve
		// update status
		$sql =	'UPDATE orders SET '
			.	'ord_status = "Approved", ord_status_next = "", ord_report_version = ord_report_version + 1 '
			.  	'WHERE ord_id = ' . $ord;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$txt = "Could not update Approved order status for order ID " . $ord;
			trigger_error($txt . ': ' . mysqli_error($conn));
			$err = $txt . ". Contact Tech Support with the order number.";
			$action = 'close';
			
		} else {
			// If an error occurs in the next 2 operations, it is silent.
			// Add history record.
			$hist = HistoryAdd($ord, "Approved");
			if ($hist == -1) {
				trigger_error("Adding of Approved history record failed for order ID "
					. $ord . ".");
			}
	
			// update the order statistics.
			$sql =	"UPDATE orders_stats "
				.	"SET stats_approved_time = "
				.	"IF(stats_approved_time IS NULL,"
				.	" (TIMESTAMPDIFF(SECOND, stats_approved_time, SYSDATE()) / 3600 / 24)," 
				.	" stats_approved_time), "
				.	"stats_approved_num = stats_approved_num + 1 "
				.	"WHERE stats_ord = " . $ord;
			$qry = mysqli_query($conn, $sql);
			
			if (!$qry) {
				trigger_error("Unable to update Approved statistics for order ID " 
					. $ord . ": " . mysqli_error($conn));
			}
			$action = 'approved';
		} // end of orders update
	} // end of type Approved	
} // end of action approved

if ($action != "goodreport") {
	unset($_SESSION['sn_report_path']);
}

mysqli_close($conn);
	
if (isset($_SESSION['sn_update_msg'])) {
	$update_msg = $_SESSION['sn_update_msg'];
	unset($_SESSION['sn_update_msg']);
} else {
	$update_msg = '';
}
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
<title><?php 
	if ($action == "opening") {
		if ($lend > 0) echo "Generating Reports";
		else echo "Generating Report";
		
	} elseif ($action == "goodreport") {
		if ($lend > 0) echo "Reports OK?";
		else echo "Report OK?";
	} elseif ($action == "badreport") {
		echo "Bad Report";
	} else {
		echo "Report Generator"; 
	} ?>
</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

if (window.opener.document.adiApproveOrder == undefined || window.opener.document.adiApproveOrder.closed) {
	window.close();
}

function CloseIt()
{
	if (!(window.opener.document.adiApproveOrder == undefined) 
	 && !(window.opener.document.adiApproveOrder.closed)) {
		var actn = document.getElementById("action").value;
		if (actn == "approved") {
			window.opener.document.adiApproveOrder['action'].value = "deliver";
		} else if (actn == "submitted") {
			window.opener.document.adiApproveOrder['action'].value = "submitted";
		} else {
			window.opener.document.adiApproveOrder['action'].value = "reload";
		}
		window.opener.document.adiApproveOrder.submit();
	}
	window.close();
}
	
function SubmitIt(actn) 
{
	if (actn == undefined) actn = '';
	document.getElementById("action").value = actn;
	document.adiReportDialog.submit();
}

function ViewLender()
{
	var rand = Math.floor((Math.random() * 1000) + 1);
	var url = document.getElementById("lendFile").value + "?r=" + rand;
	var opt = "status=0, menubar=1, toolbar=0, width=800, height=750, "
			+ "scrollbars=1, resizable=1";
	var lendwin = window.open (url, "lender" + rand, opt);
}

function ViewReport()
{
	var rand = Math.floor((Math.random() * 1000) + 1);
	var url = "<?php echo $rptFile;?>?r=" + rand;
	var opt = "status=0, menubar=1, toolbar=0, width=800, height=750, "
			+ "scrollbars=1, resizable=1";
	var mywin = window.open (url, "doc" + rand, opt);
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>

<body>
<div class="container">
<form name="adiReportDialog" action="adiReportDialog.php" method="post">

<input type="hidden" name="ord"  	id="ord"  	value="<?php echo $ord;?>" />
<input type="hidden" name="lend"  	id="lend"  	value="<?php echo $lend;?>" />
<input type="hidden" name="type"  	id="type" 	value="<?php echo $type;?>" />
<input type="hidden" name="frm"  	id="frm" 	value="<?php echo $frm;?>" />
<input type="hidden" name="action"  id="action" value="<?php echo $action;?>" />
<input type="hidden" name="err"  	id="err"  	value="<?php echo $err;?>" />
<input type="hidden" name="rptFile"	id="rptFile"value="<?php echo $rptFile;?>" />
<input type="hidden" name="lendFile"id="lendFile" value="<?php echo $lendFile;?>" />

<?php 
if ($action == "opening") {	
	if ($lend > 0) { ?>
    	<h3 style="text-align:center">Creating Reports</h3><br><?php
    } else { ?>
    	<h3 style="text-align:center">Creating Report</h3><br><?php
    } ?>
    <p style="text-align:center"><img src="../../images/wait1.gif" alt="Waiting.." /></p>
    <p style="text-align:center; color:red">&nbsp;<br><b>Please do not close this window!</b></p><?php
	
} elseif ($action == "goodreport") { 
	if ($lend > 0) { ?>
		<h3 style="text-align:center; color:#009900">Reports Created</h3><?php
	} else { ?>
		<h3 style="text-align:center; color:#009900">Report Created</h3><?php
	} ?>
	
    <p style="text-align:center"><b>Please review the report<?php
    	if ($lendFile > '') echo 's';?> before continuing.</b></p>
	    	
    <p style="text-align:center; line-height:150%; margin-bottom:40px">
    	<a href="javascript: ViewReport()">Show Report Again</a><?php
    if ($lendFile > '') { ?>
    	<br><a href="javascript: ViewLender()">Show Lender Again</a><?php
    } ?></p>
    
    <p style="text-align:center; font-size:larger; color:red"><b><?php echo $type;?> this order?</b></p>
    <table style="width:99%; border-style:none">
        <tr>
            <td style="width:25%; text-align:center">&nbsp;</td>
            <td style="width:25%; text-align:center">
                <input type="button" value="Yes" onclick="javascript: SubmitIt('approve')" />
            </td>
            <td style="width:25%; text-align:center">
                <input type="button" value="No" onclick="javascript: CloseIt()" />
            </td>
            <td style="width:25%; text-align:center">&nbsp;</td>
        </tr>
    </table><?php

} elseif ($action == "badreport") {	?>
	<h3 style="color:red">Report<?php if ($lend > 0) echo 's';?> failed!</h3>
    Reason:&nbsp;<?php echo $err;?>
    <p>If the problem persists, contact Tech Support.<p>
    <p style="text-align:center"><input type="button" value="Close" onclick="javascript: CloseIt()" /></p>
<?php

} else { ?>
	<p class="largerblue" style="text-align:center">Report Generator</p>
<?php
} ?>

<script type="text/javascript">

var actn = document.getElementById("action").value;
var ord = document.getElementById("ord").value;
var frm = document.getElementById("frm").value;
var typ = document.getElementById("type").value;
var err = "<?php echo $err;?>";

if (actn == "opening") {
	if(frm == "NCREALTOR") {
		SubmitIt('ncrealtor');
	
	} else if (frm == "TREC_32-4" || frm == "TREC_37-5") {
		SubmitIt('trec_form');		
	
	} else if (frm == "FLCONDO" || frm == "FLPUD") {
		SubmitIt('fl_estoppel');
		
	} else {
		var xmlhttp;
		xmlhttp = new XMLHttpRequest();
		xmlhttp.open("GET","ajax_report_generator.php?ord=" + ord + "&type=" + typ, false);
		xmlhttp.send();
		var txt = trim(xmlhttp.responseText);
	    if (txt == "success") {
	    	SubmitIt("goodreport");
		} else {
			document.getElementById('err').value = txt;
			SubmitIt('badreport');
		}
	}
}

if (actn == "goodreport") {
	ViewReport();
	var lndr = "<?php echo $lendFile;?>";
	if (lndr > '') ViewLender();
}

if (actn == "approved" || actn == "submitted" || actn == "close") CloseIt();

document.getElementById('action').value = '';

</script>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
