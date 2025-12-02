<?php
include_once("adiInclude.php");
SessionSet(true, "adiDownloadOrder");

if (!$browsername > '') {
	$browsername = $_SESSION['sn_browser'];
}

/* 
	This page allows the user to download a zip file containing all documents in the order.
	It does not require login.
	
	08-08-2024 - Replaced ADI emails with new ones.
*/

// Navigation does not come back to this page.
// PagePut("adiDownloadOrder.php");

$action = NullPost('action');
if ($action == "back") header("location: " . PageGet());

$delID = -1;

if (isset($_GET['did'])) {
	// from link handler
	$delID = $_GET['did'];
	$txt = "Link Handler.";
	$delID = LinkDecrypt($delID);
	
} elseif (isset($_GET['delID'])) {
	// old-style link
	$delID = $_GET['delID'];
	$txt = "old style link.";
	
} elseif (isset($_POST['delID']))	{
	$delID = $_POST['delID'];
	$txt = "POST.";
	
} elseif (isset($_SESSION['sn_delID'])) {
	// this is only used when coming from the Order Info page.
	$delID = $_SESSION['sn_delID'];
	$txt = "Order Info.";
	
} else {
//	trigger_error("No download ID provided.");
	$linkproblem = '<div style="margin-left:10px; margin-right:20px; margin-top:10px">'
		.	'<span style="font-size:150%; color:rgb(#a00000); font-weight:bold">'
		.	'Order Download</span><br><br>'
		.	'<span style="font-size:120%; font-weight:bold; color:red">'
		.	'There is a problem with the link you used.</span><br><br>'
		.	'If you copied and pasted the link, or someone '
		.	'sent it to you, please verify that you have a valid link. '
		.	'The link should not have any spaces or be on more than one line, and it should '
		.	'have a group of numbers at the very end. If those numbers are missing, we '
		.	'cannot locate your order for downloading. Please have the person that sent you '
		.	'the link forward to you the entire "Delivery" email and use that link.<br><br>'
		.	'If you clicked a link in an "Delivery" email, please forward that email to '
		.	'support@resaledocpro.com and we will do our best to resolve your problem.<br><br>'
		.	'Sincerely,<br><b>Tech Support</b><br><br></div>';

	die($linkproblem);
}

// sn_vialink SHOULD be set by SessionSet, but still getting errors. Adding this test.
if (!isset($_SESSION['sn_vialink'])) {
	trigger_error('sn_vialink not set. Access was from ' . $txt);
	$_SESSION['sn_vialink'] = 'Y';
}

if ($_SESSION['sn_vialink'] == 'Y') {
	$_SESSION['sn_user_name'] = UserIP();	// SessionSet sends back "(via Link)".
	$mode = 'Y';
} else {
	$mode = 'N';
}

$txt2 = '';
if (isset($_SESSION['sn_user_type'])) $ut = $_SESSION['sn_user_type'];
else { 
	$ut = "Public User";
	$txt2 = 'sn_user_type ';
}

if (isset($_SESSION['sn_user_name'])) $username = $_SESSION['sn_user_name'];
else {
	$username = "IP " . UserIP();
	$txt2 .= 'sn_user_name ';
}

if (isset($_SESSION['sn_pages'])) {
	if (PageGet() == 'adiOrderInfo.php') $mode = "N";
} else {
	$txt2 .= 'sn_pages';
}
$txt2 = trim($txt2);
if ($txt2 > '') trigger_error('Session var not set: ' . $txt2);

$visitNum 		= NullPost('visitNum', 0);
$zip_count 		= NullPost('zip_count', 0);
$zip_size  		= NullPost('zip_size', 0);

$action 		= NullPost('action', 'load');
$docs_count		= NullPost('docs_count', 0);
$docs_size		= NullPost('docs_size', 0);
$doc_to_view	= NullPost('doc_to_view');

$err 	= "";
$msg	= "";
$lnk 	= "";
$newest_update = "";
$conn 	= ConnectDB();
$zipName = '';
$dnldDelivery = '';
$dnldLimit = '';
$updtDelivery = '';
$updtLimit = '';
$aryDocs = array();
$ord_number = '';
$prod_download_days = 0;
$prod_update_days = 0;
$cam_name = '';
$ca_name = '';
$CMG = false;

// verify delID
if (!isset($delID)) {
	trigger_error("delID not set.");
	$delID = -1;
} elseif (!$delID > '') {
	trigger_error("delID was blank.");
	$delID = -1;
} elseif (!is_numeric($delID)) {
	trigger_error("delID not numeric: " . $delID);
	$delID = -1;
} elseif (!$delID > 0) {
	trigger_error("Invalid delID: " . $delID);
}

// Get delivery data.
$sql = "SELECT * FROM deliveries WHERE del_id = " . $delID;
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	$err = "Unable to retrieve the delivery data at this time.  Please try again later.";
	trigger_error("Failed to retrieve deliveries record:\r\n  Err: " . mysqli_error($conn)
		. '\r\n  delID was ' . $delID . ".");
		 
} elseif (mysqli_num_rows($qry) > 0) {
	$row = mysqli_fetch_assoc($qry);
	extract($row);
	mysqli_free_result($qry);
	
} else {
	$err = "Your order's file is not available at this time.  Please try again later.<br>";
	trigger_error("No delivery record returned for ID " . $delID . ". Source was " . $txt);
	mysqli_free_result($qry);
}

if ($err == '' && $action == "load") {
	// Increment the clicks count in Delivery record.
	$sql = "UPDATE deliveries SET del_visits = del_visits + 1 WHERE del_id = " . $delID;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		// don't fail user on this one.
		trigger_error("Error incrementing visits count for ID " . $delID . ": "
			. mysqli_error($conn) . "  SQL: " . $sql);
			
	}
	$sql = "SELECT del_visits FROM deliveries WHERE del_id = " . $delID;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		// again, don't fail user.
		trigger_error("Failed retrieving visit number:\n  Error:  "
			. mysqli_error($conn) . "\n  SQL:  " . "\n");
	} else {
		$row = mysqli_fetch_row($qry);
		$visitNum = $row[0];
		mysqli_free_result($qry);
	}
} // end of no error and action = load

// Using del_ord, get order data.
if ($err == '') {
	$sql = 	"SELECT orders.*, addendums.adden_name, products.*, lender_forms.*, "
		.	"lender_uploads.*, misc_forms.*, inspections.*, cam_code, cam_name, "
		.	"cam_primary_email, ca_name "
		.	"FROM orders "
		.	"LEFT JOIN addendums ON ord_adden_id = addendums.adden_id "
		.	"LEFT JOIN lender_forms ON ord_lender_id = lender_forms.lender_id "
		  . "LEFT JOIN lender_uploads ON ord_id = uploads_ord "
		.	"LEFT JOIN misc_forms ON ord_misc_id = misc_forms.misc_id "
		.	"LEFT JOIN inspections ON ord_inspect_id = inspections.insp_id "
		.	"INNER JOIN cam ON ord_cam = cam.cam_id "
		.	"INNER JOIN ca1 ON ord_ca = ca1.ca_id "
		.	"INNER JOIN products ON ord_prod_id = products.prod_id "
		.	"WHERE ord_id = " . $del_ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "We were unable to retrieve your order's information.  Please try again later.";
		trigger_error("Error querying for order data: " . mysqli_error($conn)
			. "  SQL: " . $sql);
	} elseif (mysqli_num_rows($qry) > 0) {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		$CMG = ($ord_cam == 492 && $ord_report_type == "Disclosure");
	} else {
		$err = "We could not locate your order.  Please try again later.";
		trigger_error("No order data returned for ID " . $del_ord . ".");
		mysqli_free_result($qry);
	}
}

// If an update, verify that this is the most recent one.
if ($err == '' && $ord_update_for > '') {
	$sql = 'SELECT MAX(ord_number) AS newest_update FROM orders '
 		. 'WHERE ord_status = "Delivered"'
 		. ' AND ord_update_for = "' . $ord_update_for . '"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to check for other updates.  Please try again later.";
		trigger_error("Query for newest update failed:\n  "
			. mysqli_error($conn) . "\n  " . $sql . "\n");
	} elseif (mysqli_num_rows($qry) == 0) {
		$newest_update = $ord_number;
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_row($qry);
		$newest_update = $row[0];
		mysqli_free_result($qry);
	}		
} else {
	$newest_update = $ord_number;
}

/*
	Get the first or last delivery, according to product setting.
	For CMG-NV Disclosures, first delivery is the date that the original order
	 was first delivered, not the date of any update. HOWEVER, if this is an
	 update, it may be downloaded for 30 days after it was delivered.
*/
if ($err == '') {
	if ($prod_download_base == "L") $sql = "SELECT MAX(del_time)";
	else $sql = "SELECT MIN(del_time)";
	$sql .= " FROM deliveries WHERE del_ord = " . $ord_id;
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to retrieve the deliveries information.  Please try again later.";
		trigger_error("Query for min/max delivery date failed: "
			. mysqli_error($conn) . "  Order Number was " . $ord_number);
	} else {
		$row = mysqli_fetch_row($qry);
		$dnldDelivery = $row[0];
		mysqli_free_result($qry);
	}
}

if ($err == '') {
	$updtDelivery = $dnldDelivery;	 
	if ($CMG && strlen($ord_update_for) > 0) {
		// get date original order order was delivered
		$ord = str_replace("CMG_", '', $ord_update_for);
		while (substr($ord, 0, 1) == "0") {
			$ord = substr($ord, 1);
		}
		
		$sql = "SELECT MIN(del_time) FROM deliveries WHERE del_ord = " . $ord;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Unable to retrieve first delivery date. Please try again later.";
			trigger_error("Query for min/max delivery date failed. Order Number was " 
				. $ord_number . ":\n  Error: " . mysqli_error($conn) 
				. "\n  SQL: " . $sql . "\n");
		} else {
			$row = mysqli_fetch_row($qry);
			mysqli_free_result($qry);
			$updtDelivery = $row[0];
			if (!GoodDate($updtDelivery)) $updtDelivery = $dnldDelivery;
		}
	}
}

// Set expiration dates.
$dnldLimit = date("Y-m-d", strtotime($dnldDelivery . " + " . ($prod_download_days + 1) . " days"));
$updtLimit = date('Y-m-d', strtotime($updtDelivery . " + " . ($prod_update_days + 1) . " days"));

// Verify that the order can be downloaded.
if ($err == '') {
	if ($ord_status == "Cancelled") {
		$msg = "This order has been cancelled, so it is no longer available for download.";
		$action = "cancel";
		
	} elseif ($ord_update_by > '') {
		if ($mode == "Y") {
			$msg = "The order you are trying to download was updated by order " . $ord_update_by 
				. ". To prevent receiving old information, you must use the link in the update "
				. "order's email for downloading.";
			$action = "cancel";
		} elseif ($ut == "Public User") {
			$msg = "The order you requested was updated by order " . $ord_update_by . ". To "
				.	"prevent receiving old information, you should download that order, instead.";
			$action = "cancel";
		} else {
			$msg = "NOTE! This is not the most recent update to this order.";
		}
		
	} elseif ($ord_status != "Delivered" && $ord_status != "Refund Due") {
		if ($ut == "Public User") {
			$msg = "This order is currently being revised. Please wait for the next delivery "
				. "email to arrive and use that for downloading.";
			$action = "cancel";
		} else {
			$msg = "This order is currently has a status of '" . $ord_status . "'. You may "
				. "want to wait until it is re-delivered to download.";
		}
	} // end of various test ifs
} // end of no errors for verify downloads

// Block access if download period has expired.
// 0 days indicates no expiration on downloads.
if ($err == '' && $msg == '' && $prod_download_days > 0) {		
	if (strtotime($dnldLimit) < time()) {
		$updateavail = (strtotime($updtLimit) > time() && $prod_update_offer == "Y");
		$updateuntil = date('M j, Y', strtotime($updtLimit));
		
		if ($CMG) {
			$msg = "The time allowed for downloading this ";
			if ($ord_update_for > '') $msg .= "updated ";
			$msg .= "Resale Package has expired"; 
			if ($updateavail) {
				$msg .= ". You can order ";
				if ($ord_update_for > '') $msg .= "another update ";
				else $msg .= "an updated package ";
				$msg .= "at no charge before " . $updateuntil . " by visiting the ResaleDocPro website.";
			} else {
				$msg .= ", as has the time allowed to order an updated package. "
					. "If you still need usable information, you must place a new order.";
			}
		} else {
			$msg = "Management allows " . $prod_download_days . " days from ";
			if ($prod_download_base == "F") {
				$msg .= "the first ";
			}
			$msg .= "delivery to download this order, and that time has expired.\\n\\n"
				 . "If you still need the information, ";
			
			if ($updateavail && !$ord_update_for > '' && !$ord_update_by > '') {
				$msg .= "you can order an Update Report before " . $updateuntil . ".";
			} else {
				$msg .= "you must place an order for a new Report.";
			}
		}
		$msg .= "\\n";
		$action = 'cancel';
	} // end of past last download date
} // end of expiration tests

if ($err == '') {
	// Build paths to association .zip folder and to extract (temp) folder.
	// "F" = for file system, "S" = for web site.
	$zippathF = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/zips";
	$extpathF = $siteroot . "/temp/" . str_pad($ord_id, 8, "0", STR_PAD_LEFT);
	
	$extpathS = "../temp/" . str_pad($ord_id, 8, "0", STR_PAD_LEFT);
	
	$zipfile = $ord_number . "_" . str_pad($ord_report_version, 2, "0", STR_PAD_LEFT) . ".zip";
	$zippathS = "../clients/" . $cam_code . "/" . $ord_ca . "/zips/" . $zipfile;
	
	// Format product name for display.
	$report_name = BuildProductName($prod_display_name, $adden_name, $lender_name, 
		$uploads_bank, $ord_update_for);

	// Format home address for display.
	$addr = trim($ord_home_house . " " . $ord_home_street);
	if ($ord_home_unit > '') $addr .= " #" . $ord_home_unit;
	if ($ord_home_city > '') $csz = $ord_home_city;
	else $csz = '';
	if ($csz > '') $csz .= ", ";
	$csz .= $ord_home_state;
	$csz = trim($csz . "  " . $ord_home_zip);
}

if ($err == "" && $msg == "") {		
	// Verify the zip file exists and get the names and file sizes.
	$path = $zippathF . "/" . $zipfile;
	$aryDocs = ZipContents($path);
	if ($aryDocs === false) {
		$aryDocs = array();
		trigger_error("Failed getting list of files from " . $zipfile);
		$msg = "Unable to get the list of documents for your order. Please try again later.";
		$action = 'cancel';
		
	} else {
		$zip_size = filesize($path);
		clearstatcache(true);
		if ($zip_size === false) {
			$zip_size = 0;
			trigger_error("Failed to get size of zip file " . $zipfile);
		} else {
			$zip_size = ($zip_size / 1024); // to kb
		}
	}
}			

if ($err == '' && $msg == '' && $action == "load") {
	$zip_count = count($aryDocs);
	if ($zip_count == 0) {
		$msg = "There are no documents in the zip file. Please try again later.";
		$action = 'cancel';
		
	} elseif (!ZipExtract($path, $extpathF, true)) { 
		// extract the files to temp folder.
		$msg = "Could not extract the files for your order.  Please try again later.";
		$action = 'cancel';
		trigger_error("Failed when extracting " . $path . " to " . $extpathF);
	}		
}
	
// if viewing doc, add record to downloads
if ($err == '' && $msg == '' && $action == "view" && $doc_to_view > '') {
	
	$doc_to_view = str_replace("^", "'", $doc_to_view);
	
	$doc_to_view = $extpathS . "/" . urldecode($doc_to_view);
	$sql = "INSERT INTO downloads ( dnld_ord, dnld_del, dnld_visit, "
		 . "dnld_ip, dnld_type, dnld_file, dnld_time ) "
		 . "VALUES ("
		 . $ord_id . ', ' . $del_id . ', ' . $visitNum . ', "' . $username . '", "V", "' 
		 . basename($doc_to_view) . '", ' . "'" . date('Y-m-d H:i:s', time()) . "')";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		// don't fail user.
		trigger_error("Failed when recording view of file:\n  Error: "
			. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
	}
}

if ($err == '' && $msg == '' && $action == "download") {
	// Increment the clicks count in Delivery record.
	$sql = "UPDATE deliveries SET del_clicks = del_clicks + 1 WHERE del_id = " . $delID;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		// If increment fails, processing is still allowed to continue.
		trigger_error("Failed to increment click count:\n" . mysqli_error($conn) . "\n");	
	}
	// Because a link is used to download the zip file, we have no way of knowing if they
	//	actually clicked the download link.  We assume they do, and add the download record.
	$sql = "INSERT INTO downloads ( "
		.	"dnld_ord, dnld_del, dnld_visit, dnld_ip, dnld_type, dnld_file, dnld_time ) "
		.	"VALUES ( "
		.	$ord_id . ", " . $del_id . ", " . $visitNum . ', "' . $username
		.	'", "D", "' . $zipfile . '", ' . "'" . date('Y-m-d H:i:s', time()) . "' )";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		// Allow to continue even if error.
		trigger_error("Failed to record download: \n" . mysqli_error($conn) . "\n");
	}
}		

$camname = HTMLPrep($cam_name);
$assnname = HTMLPrep($ca_name);

mysqli_close($conn);

if ($action == "cancel") {
	// Go to Home or return to the previous page.
	if ($_SESSION['sn_nosession'] == "Y") $lnk = "adiLogout.php";
	else $lnk = PageGet();
	
	$action = "goto";
	
	if (file_exists($extpathF)) {
		if (is_dir($extpathF)) {
			$files = glob($extpathF . '/*'); 	// get all file names
			foreach($files as $file) { 			// iterate files & delete them
				if ($file == "." || $file == "..") {
					// ignore
				} elseif (is_file($file)) {				 
					if (!unlink($file)) {
						trigger_error("Could not delete temp file " . $file);
					}
					clearstatcache(true);
				}
			}
			if (!rmdir($extpathF)) {
				trigger_error("Could not remove unzip folder " . $extpathF);
			}
			
		} else {
			unlink($extpathF);
		}
	}
	clearstatcache(true);	
}

session_write_close();

// $browsername = "Safari";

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

<title>Download Order</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>
<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var msg = "<?php echo $msg;?>";

if (msg > '') alert(msg);

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function OpenOne(docname)
{
	document.getElementById('doc_to_view').value = docname;
	SubmitIt('view');
}

function SubmitIt(actn) 
{
	if (actn == undefined) actn = '';
	EnableAllControls(document.adiDownloadOrder);
	document.getElementById("action").value = actn;
	document.adiDownloadOrder.submit();
}

function ViewDoc(path)
{
	if (path == undefined) {
		alert("(No document.)");
		return;
	}
	var rand = Math.floor((Math.random() * 1000) + 1);
	path += "?r=" + rand;
	var opt = "toolbar=0, location=0, directories=0, status=0, menubar=1, scrollbars=1, resizable=1, "
			+ "width=600, height=700, left=100, top=100";
	window.open (path, "doc" + rand, opt);
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	li { margin-bottom:2px }
</style>
</head>
<body>
<div class="container">
<form name="adiDownloadOrder" action="adiDownloadOrder.php" method="post">
<?php 
	PageHeader("Download Order");
	if ($err > '') { 
		$err .= '<br><br>If this issue persists, please '
			. '<a href="mailto: support@resaledocpro.com">email Tech Support</a>.  Be sure '
			. 'to include the order number and how to reach you.<br><br>'
			. '<a href="javascript: window.location.replace(' . "'adiLogout.php'" . ')">Exit</a>';
		die($err);
	} 
?>

<input type="hidden" name="delID"			id="delID"			value=<?php echo $delID;?> />
<input type="hidden" name="action" 			id="action" 		value="<?php echo $action;?>" />
<input type="hidden" name="docs_count"		id="docs_count"		value=<?php echo $docs_count;?> />
<input type="hidden" name="docs_size" 		id="docs_size"		value=<?php echo $docs_size;?> />
<input type="hidden" name="doc_to_view"		id="doc_to_view"	value=<?php echo $doc_to_view;?> />
<input type="hidden" name="report_name"		id="report_name" 	value="<?php echo $report_name;?>" />
<input type="hidden" name="visitNum"		id="visitNum" 		value="<?php echo $visitNum;?>" />
<input type="hidden" name="zip_count"		id="zip_count"		value=<?php echo $zip_count;?> />
<input type="hidden" name="zip_size" 		id="zip_size"		value=<?php echo $zip_size;?> />


<table style="width: 99%;border-style:none; border-spacing:0px; padding:0px; margin-top:10px; margin-left:5px">
	<tr>
		<td style="font-weight:bold; line-height:150%"><?php
			if ($mode == "N" && count($_SESSION['sn_pages']) > 1) { ?>
				<a href="javascript: SubmitIt('back')">Back</a><br>
				<a href="javascript: SubmitIt('cancel')">Exit</a><?php
			} else { ?>
				<a href="javascript: SubmitIt('cancel')">Close This Page</a><?php
			} ?>
		</td>
		<td style="text-align:right; padding-bottom:20px; vertical-align:middle">
			<a href="http://www.adobe.com/go/getreader" target="_blank"><img src="../images/GetReader.png" alt="GetAdobeReader" /> 
		</td>
	</tr>
    <tr>
        <td style="vertical-align:top; width:50%">
        	<table style="border-style: none; border-spacing: 1px; padding: 0px">
                <tr>
                    <td style="width: 100px">Order Number:</td>
                    <td><b><?php echo $ord_number;?></b></td>
                </tr>
                <tr>
                    <td>Report Type:</td>
                    <td><b><?php echo $report_name;?></b></td>
                </tr>
                <tr>
                    <td>Management:</td>
                    <td><b><?php echo $cam_name;?></b></td>
                </tr>
                <tr>
                	<td>Ordered By:</td>
                    <td><b><?php 
						if ($ord_rqstr_company > '') echo $ord_rqstr_company;
						else echo $ord_rqstr_name;?></b>
                    </td>
                </tr>
            </table>
        </td>
        <td style="vertical-align:top; padding-left:20px; padding-right:20px; float:right">
         	<table style="border-style: none; border-spacing: 1px; padding: 0px">
                <tr>
                    <td style="width: 120px">Association:</td>
                    <td><b><?php echo $ca_name;?></b></td>
                </tr>
                 <tr>
                    <td>Home Address:</td>
                    <td><b><?php echo $addr;?></b>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                    <td><b><?php echo $csz;?></b></td>
                </tr>
           <?php
				if ($ord_report_type == "Lender" && $ord_buyer_name > '') { ?>
                    <tr>
                        <td>Buyer(s):</td>
                        <td><b><?php echo $ord_buyer_name;?></b></td>
                    </tr>
            <?php
				} elseif ($ord_home_owner > '') {	?>
                    <tr>
                        <td>Current Owner(s):</td>
                        <td><b><?php echo $ord_home_owner;?></b></td>
                    </tr>
            <?php
                }	?>
            </table>
        </td>
    </tr>
    <tr><td colspan="3" style="height: 10px"></td></tr>
</table>

<table id="headerTbl" style="width:99%; text-align:center; margin-top:5px"><?php

    if (strtotime($dnldLimit) < time()) { ?>
        <tr>
            <td style="text-align:center;font-size:larger; color:red">
            	<b>The Download time has expired!</b>
            </td>
        </tr><?php
        
	} else { ?>
        <tr>
            <td class="adiblue" style="text-align: center;font-size:larger">
                <b>Your report and any supporting documents are made available here.</b>
            </td>
        </tr>
        <tr>
        	<td style="padding-top:10px; padding-bottom:5px; text-align:center; font-size:110%; color:red">
                <b><u>It is your repsonsibility to retrieve your documents<?php
                if ($prod_download_days > 0) { 
                    echo ' before ' . date('M j, Y', strtotime($dnldLimit)) . ', when the download period expires';
                } 
                echo "."; ?>
            	</u></b>
            </td>
        </tr><?php
} ?>
</table>
<?php
if ($browsername != "Chrome" && $browsername != "Firefox" && $browsername != "Edge") { ?>
	<p class="adiblue" style="text-align:center; font-weight:bold; margin-bottom:5px">
	Adobe Acrobat Reader<sup><span style="font-size:80%">&reg;</span></sup> is required to view the documents.  If you do not have 
	that program on your computer,<br>you can download and install it at no charge by clicking the graphic in the upper right corner 
	of this page.
	</p><?php
} ?>

<table id="instTbl" style="border-style:none; border-spacing:1px; padding:0px; margin-top:20px; margin-left:100px">
    <tr>
        <td>
        	<span class="adiblue" style="font-size:110%; padding-left:5px; padding-bottom:5px">
        		<b><?php if ($browsername != "Unknown") echo 'Using ' . $browsername . ' ';?>
        		To Download ALL Documents in ONE File:</b>
        	</span>
        	<ul style="margin-top: 2px; margin-bottom: 0px; line-height: 125%">
	            <li>Click the &quot;Download All Files&quot; link.</li>
<?php
	if ($browsername == "Chrome") { ?>
				<li>Chrome automatically begins downloading the file to your default downloads folder.</li>
				<li>A small box will appear in the lower left corner showing "Downloading" and the file name.</li>
	            <li><span  style="color:red"><b>If the download does not begin when you click the link:</b></span>
	            	<ul>
	            		<li>Look for the blocked pop-up symbol <img src="../images/chrome_blocked_popup.png" alt="Blocked Pop-Up" /> in the upper right corner of the browser window.</li>
	            		<li>Click that symbol and select "Always allow pop-ups from this site."</li>
	            		<li><b><i>Click the &quot;Download All Files&quot; link again.</i></b></li>
	            	</ul>
	            </li>				<li>When the download is complete an "up arrow" ("^") will show in that box. Click the arrow.</li>
				<li>Click 'Show in Folder' to find the file so that you can move it to a new location or open it.</li>
	            <li>Double-click the saved file to see a list of the documents provided.</li>
	            <li>Double-click an individual document in the list to open it.</li>
<?php
	} elseif ($browsername == "Edge") {  ?>
	  			<li>A box will open across the bottom of the page asking what you want to do with the file.</li>
	  			<li>Click the 'Save' button.</li>
	  			<li>Edge will then save the file to your default Downloads folder.</li> 
				<li>A message in the box will show when the download is finished.</li>
				<li>Click the 'Open Folder' button to find the file so that you can move it to a new location or open it.</li>
	            <li>Double-click the saved file to see a list of the documents provided.</li>
	            <li>Double-click an individual document in the list to open it.</li><?php
	            
	} elseif ($browsername == "Firefox" || $browsername == "MSIE") { ?>
				<li>The normal file 'Open/Save' dialog box will appear.</li>
				<li>Select the 'Save' option, then click 'OK'.</li>
				<li>Browse to a convenient location on your computer to store the file. (Be sure to note the location.)</li>
				<li>Click the 'Save' button in the file name box. (You can then close the blank 'New Tab'.)</li>
	            <li>Locate the saved file on your computer.</li>
	            <li>Double-click the saved file to see a list of the documents provided.</li>
	            <li>Double-click an individual document in the list to open it.</li><?php
	            
	} elseif ($browsername == "Safari") { ?>
				<li>Safari will automatically begin downloading the file to your Downloads folder.</li>
				<li>When complete, click the <img src="../images/SafariDownload.png" alt="Image" /> button in the upper right corner of the Safari browser.</li>
				<li>This will show a list of downloaded files, with the new file at the top of the list.</li>
				<li>Click the new file to see a list of the documents provided.</li>
	            <li>Click an individual document in the list to open it.</li><?php
				
	} else { ?>
	            <li>Save the file to your computer.</li>
	            <li>Locate the saved file on your computer.</li>
	            <li>Double-click the saved file to see a list of the documents provided.</li>
	            <li>Double-click an individual document in the list to open it.</li>
	            <li>For more comprehensive instructions, refer to your browser's Help.</li><?php
	} ?>
	        </ul><?php
	if ($browsername == "Firefox" || $browsername == "MSIE") { ?>
			<p style="margin-top:5px; margin-left:25px"><b>NOTE:</b> Clicking the 'Open' button in the file Open/Save box will <b>NOT</b> save the file to your computer! Always click <u>Save</u>!</p><?php
	} ?>
        </td>
    </tr>
    <tr>
        <td style="padding-top:10px">
        	<span class="adiblue" style="font-size:110%; padding-left:5px; padding-bottom:5px">
    			<b>To Download a Single Document:</b>
    		</span>
        	<ul style="margin-top:2px; margin-bottom:0px; line-height:125%">
            <li>Click the &quot;View&quot; button for the document.  It will open in a new window.</li>
            <li><b><i>If the document does not open:</i></b>
            	<ul>
            		<li>Look for a blocked pop-up symbol <img src="../images/chrome_blocked_popup.png" alt="Blocked Pop-Up" /> in your browser window.</li>
            		<li>Select &quot;Always allow pop-ups from this site.&quot;</li>
            		<li><b><i>Refresh the page,</i></b> then click the button again.</li>
            	</ul>
            </li>
            <li>Hover your mouse pointer in the black bar above the document to show the tool bar, then click the <img src="../images/DownloadIcon.png" alt="Image" /> icon to save the file to your computer.<br>(In some viewers you may have to use &quot;File&rArr;Save As...&quot; in the menu bar.)</li>
            </ul>
        </td>
    </tr>
</table>

<p class=largerblue style="text-align:center; margin-top:20px; margin-bottom: 20px">
	<a href="javascript: SubmitIt('download')">Download All Files</a>
</p>

<table id="docsTbl" class="main" style="width:auto; margin-left:auto; margin-right:auto; margin-bottom:20px">
    <tr>
    	<th style="padding-left:5px; padding-right:50px">Document</th>
    	<th style="padding-right:10px; text-align:right">Size</th>
    	<th>&nbsp;</th>
    </tr><?php  
             
if (count($aryDocs) == 0) { ?>
	<tr>
    	<td colspan="3" style="text-align: center">
        	<span style="font-size: larger; color: red"><b>No reports or documents available!</b></span>
        </td>
    </tr><?php
    
} else { 
    $docs_size = 0;
    foreach($aryDocs as $i => $ary) {
        echo '<tr>';
        echo '<td style="text-align:left; padding-right:50px">' . $ary[0] . '</td>';
        echo '<td style="text-align:right; padding-right:5px">'
        	. number_format($ary[1], 1) . ' kb</td>';
		echo '<td style="text-align:center; padding-left:15px; padding-right:5px">'
			. '<input type="button" value="View" onclick="OpenOne('	. "'" 
				. str_replace("'", "^", $ary[0]) . "'" . ')" /></td>';
        echo '</tr>';
        $docs_size = $docs_size + $ary[1];
    } ?>

    <tr>
        <th style="text-align:left; padding-right:20px; padding-left:10px; height:12px; vertical-align:bottom">
        	<?php echo $zip_count . "&nbsp;&nbsp;Total Documents";?>
        </th>
        <th style="text-align:right; padding-right:5px; vertical-align:bottom"><?php 
        	if ($docs_size >= 1024) {
        		$docs_size = $docs_size / 1024;
        		$txt = "&nbsp;&nbsp;Mb";
        	} else {
        		$txt = "&nbsp;&nbsp;kb";
        	}
        	echo number_format($docs_size, 1) . $txt;?>
        </th>
        <th style="text-align:center">&nbsp;</th>
    </tr>
   	<tr>
        <th style="text-align:left; padding-right:20px; padding-left:10px; padding-top:0;
        	height:12px; vertical-align:top">Compressed Size
        </th>
        <th style="text-align:right; padding-right:5px; padding-top:0px; vertical-align:top"><?php 
        	if ($zip_size >= 1024) {
        		$prt_size = $zip_size / 1024;
        		$txt = "&nbsp;&nbsp;Mb";
        	} else {
        		$prt_size = $zip_size;
        		$txt = "&nbsp;&nbsp;kb";
        	}
        	echo number_format($prt_size, 1) . $txt;?>
        </th>	
        <th>&nbsp;</th>
	</tr><?php
} ?>
</table>
<?php
	$docs_subject = $ord_number . " - Need Additional Documents";
	$docs_subject = str_replace(" ", "%20", $docs_subject);
	$docs_body = "Dear Management:%0D%0A%0D%0AI am in need of the following"
		. " documents that were not included with my order:%0D%0A";
	$docs_body = str_replace(" ", "%20", $docs_body);
	echo '<p style="padding-top:0px; text-align:center">'
		. 'If a document you believe should be included is not listed, please '
		. '<a href="mailto: ' . $cam_primary_email . '?subject='
		. $docs_subject . "&body=" . $docs_body . '">email management</a>.</p>';
?>

<div style="text-align:center; margin-top:15px; margin-bottom:15px">
	<input type="button" id="closeBtn" <?php
		if ($mode == "Y") { ?>
			onclick="SubmitIt('cancel')" value="Close This Page"<?php
		} else { ?>
			onclick="SubmitIt('back')" value="Back"<?php
		} ?> />
</div>

<script type="text/javascript">

	var expired = "<?php if (strtotime($dnldLimit) < time()) echo "Y"; else echo "N";?>";
	
	if (expired == "Y") {
		document.getElementById('docsTbl').style.display = "none";
	}

	var actn = "<?php echo $action;?>";
	var path = "<?php echo $doc_to_view;?>"
	if (actn == "view" && path > '') {
		ViewDoc(path);
		document.getElementById('doc_to_view').value = '';
		document.getElementById('closeBtn').focus();
	}
	if (actn == "download") {
		document.getElementById('closeBtn').focus();
		window.open("<?php echo $zippathS;?>", "dnld");
	}

	document.getElementById('action').value = '';
	
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
