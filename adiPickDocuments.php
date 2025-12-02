<?php
include_once("adiInclude.php");
SessionSet(false, "adiPickDocuments");

/*
		
	This page allows the client user to select which documents will be included in an order.  It
	appears after the order is approved and all deliveries of this order version will be limited
	to the documents selected here.  After selection, the .zip file containing those documents
	is created.
	
	Status should be "Approved" OR "Pick Docs" OR "Delivered" when arriving at this page. 
	if Continued (go on to email/hardcopy page), "Approved" is changed to "Pick Docs".  Otherwise no change. 
	If cancelled, no status change is made.
	
	No payment verification or other processing is done.  When complete, the user is taken to
	the appropriate delivery page, which handles those functions.
	
	NOTE: The packing slip file is required for both email and hardcopy delivery.  It is used to
	tell the delivery page the details of the documents included.
	
*/

// Test for active session:
if (!isset($_SESSION['sn_order']))			die("Deliver Order: Order ID missing from session.");

// Get session vars.
$ut 	= $_SESSION['sn_user_type'];
$un		= $_SESSION['sn_user_name'];
$ord	= $_SESSION['sn_order'];

if (!is_numeric($ord)) die ("Invalid order ID.");

/*
NAVIGATION
	Navigation only comes back to this page if the DocInfo page is called from here.  When that happens,
	the page is Put at that time.  Test for this page being at the top of the stack.  If found, remove.
*/
if (PageGet() == "adiPickDocuments.php") PagePop();

$err 		= "";
$lnk 		= "";
$msg		= "";
$lend_there = true;

$rptspathF = '';
$formpathF = '';
$docspathF = '';
$rptspathS = '';
$formpathS = '';
$docspathS = '';

$conn = ConnectDB();

// Get order data.
$sql = "SELECT orders.*, addendums.*, lender_forms.*, lender_uploads.*, inspections.*, misc_forms.*, "
	 . "cam.cam_code, cam.cam_name, cam_cc_mode, ca1.ca_name, ca1.ca_type, "
	 . "products.prod_display_name "
	 . "FROM orders "
	 . "LEFT JOIN addendums ON ord_adden_id = addendums.adden_id "
	 . "LEFT JOIN lender_forms ON ord_lender_id = lender_forms.lender_id "
	 . "LEFT JOIN lender_uploads ON orders.ord_id = lender_uploads.uploads_ord "
	 . "LEFT JOIN inspections ON ord_inspect_id = inspections.insp_id "
	 . "LEFT JOIN misc_forms ON ord_misc_id = misc_forms.misc_id "
	 . "INNER JOIN cam ON orders.ord_cam = cam.cam_id "
	 . "INNER JOIN ca1 ON orders.ord_ca = ca1.ca_id "
	 . "INNER JOIN products ON orders.ord_prod_id = products.prod_id "
	 . "WHERE ord_id = " . $ord;
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	$err = "Unable to retrieve order data.  If the problem persists, contact Tech Support."
		 . '<br>Error was: ' . mysqli_error($conn) . '<br>'
		 . 'SQL was: ' . $sql;
		 
} elseif (mysqli_num_rows($qry) == 0) {
	$err = "No data for order ID " . $ord . ". If problem persists, contact Tech Support.";
	mysqli_free_result($qry);
	
} else {
	$row = mysqli_fetch_assoc($qry);
	$row = ReadPrep($row);
	extract($row);
	mysqli_free_result($qry);
	if ($ord_status != "Approved" && $ord_status != "Pick Docs") {
		$err = "Status must be 'Approved' or 'Pick Docs', not '" . $ord_status . "', to use this page.<br>"
			.  "Try approving the order again.  If that fails, contact Tech Support.";
	}
}

$action 		= NullPost('action', 'new');
$docs_count		= NullPost('docs_count', 0);
$docs_size		= NullPost('docs_size', 0);
$docs_checked 	= NullPost('docs_checked', 0);
$doc_to_edit	= NullPost('doc_to_edit');
$ckBoxes		= NullPost('ckBoxes', '');	// Edited by javascript when a box is checked/unchecked.

$reqd_text		= '';

if ($err == '') {
	// Build paths to documents and various reports. "F" = for file system, "S" = for web site.
	
	$docspathF = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/cadocs";
	$rptspathF = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/reports";
	$formpathF = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/forms";
	$zipspathF = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/zips";
//	$temppathF = $siteroot . "/temp"; not used as of 2/28/25

	$docspathS = "../clients/" . $cam_code . "/" . $ord_ca . "/cadocs";
	$rptspathS = "../clients/" . $cam_code . "/" . $ord_ca . "/reports";
	$formpathS = "../clients/" . $cam_code . "/" . $ord_ca . "/forms";
	$zipspathS = "../clients/" . $cam_code . "/" . $ord_ca . "/zips";

	// Build file names.
	$report_file 		= $ord_number . "_" . str_pad($ord_report_version, 2, "0", STR_PAD_LEFT);
	$zip_file 			= $report_file . ".zip";
	$report_file .= ".pdf";
	
	// 2015-05-18 - Added to verify that custom lender has been created/uploaded.
	$lend_file = str_pad($ord_id, 8, "0", STR_PAD_LEFT) . "_lender.pdf";
	$lend_path = $formpathF . "/" . $lend_file;
	if ($ord_lender_id > -1) {
		if (!is_file($lend_path)) {
			$lend_there = false;
			if ($ord_lender_id == 0) {
				$msg = "You cannot continue with the delivery of this order until the commpleted\\n"
					.  "manual lender form has been uploaded.";
			} else {
				$msg = "You cannot continue with the delivery of this order until you have\\n"
					.  "completed and saved the automated custom lender form.";
			}
			$msg .= "\\n\\nThis can be done on the Order Information page.";
			$action = 'cancel';
		}
		clearstatcache(true);
	}
	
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
} // end of no error.

if ($err == '' && $action == 'edit') {
	if (!$doc_to_edit > '' || !is_numeric($doc_to_edit)) {
		$action = '';
	} else {
		PagePut("adiPickDocuments.php");
		$_SESSION['sn_doc'] = $doc_to_edit;
		$lnk = 'adiDocInfo.php';
		$action = 'goto';
	}
}

if ($err == '' && ($action	== 'new' || !isset($_SESSION['sn_docs_array']))) {
	// Only done on initial load or refresh, or when array is missing.
	
	$ckBoxes 		= '';
	$docs_size 		= 0;
	$docs_checked 	= 0;
	$docs_count		= 0;
	
	// Load the document array. 
	if (isset($_SESSION['sn_docs_array'])) unset($_SESSION['sn_docs_array']);
	$_SESSION['sn_error'] = '';	
	$aryDocs = BuildDocsArray($ord_id);

	if ($_SESSION['sn_error'] > '') {
		$err = $_SESSION['sn_error'];

	} else {	
		// Get the total documents and size.  Create the checkbox list.
		// Returned array does NOT include unused items (Lender, Inspection Report, Misc.)

		$docs_count = count($aryDocs);
		if ($docs_count > 0) {
			foreach ($aryDocs as $idx => $ary) {
				if ($ary['doc_exists'] == "Y") {
					$docs_checked++;  // For new load all are checked if they exist.
					$docs_size = $docs_size + $ary['doc_size'];
					$ckBoxes .= "|Y";
				} else {
					$ckBoxes .= "|N";
				}// end of exists test
			} // end of foreach
			$ckBoxes = substr($ckBoxes, 1);
		} // end of count > 0.
		
		$_SESSION['sn_docs_array'] = $aryDocs;
		
		// Build text for missing required documents.
		if ($ord_report_type == "Demand") {
			$code = "B";
		} elseif ($ord_report_type == "Closing") {
			$code = "S";
		} elseif ($ord_report_type == "Custom") {
			$code = "X";
		} else {
			$code = substr($ord_report_type, 0, 1);
		}
		if (strlen($ord_update_for) > 0) $code = "U" . $code;
		$code = "|" . $code . "|"; 
		
		$sql = "SELECT reqd_name, reqd_alt "
			.	"FROM docs_reqd "
			.	"WHERE reqd_cam = " . $ord_cam
			.	" AND reqd_report = '" . $ord_report_type . "'"
			.	" AND (reqd_ca_type = 'A' OR reqd_ca_type = '" . $ca_type . "')"
			.	" AND (reqd_state = 'ALL' OR reqd_state = '" . $ord_home_state . "')"
			.	" AND NOT EXISTS ( "
			.	"SELECT NULL FROM documents "
			.	"WHERE doc_ca = " . $ord_ca
			.	" AND doc_type = reqd_type" 
			.	" AND (doc_name = reqd_name OR doc_name = reqd_alt)"
			.	" AND (doc_review_date IS NULL OR doc_review_date > NOW())"
			.	" AND doc_include LIKE '%" . $code . "%' )";

		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			// After testing, make silent to user.
			trigger_error("Required docs query failed:\n  " . mysqli_error($conn)
				. "\n  SQL: " . $sql . "\n");
			$reqd_text = "NOTE!\n"
				. "We could not verify that all documents needed for this "
				. "report have been uploaded.  You should verify that manually.";
		} else {
			while($row = mysqli_fetch_row($qry)) {
				$reqd_text = "\\n - " . $row[0];
				if (strlen($row[1]) > 0) $reqd_text .= " or " . $row[1];
			}
			mysqli_free_result($qry);
			if (strlen($reqd_text) > 0) {
				$reqd_text = "NOTE!\\n\\n"
					. "The following document types are required for this report "
					. "but have not been uploaded for this association:\\n" . $reqd_text . "\\n\\n"
					. "If you continue with delivery they will NOT be included with the order.";
			}
		} // end of good query for missing required documents.
	} // end of no error after calling BuildDocsArray()
	$action = '';
	
} else {			
	// Load the data from the page.
	$aryDocs	= $_SESSION['sn_docs_array'];
} // end of not new/refresh.

// Apply the checkboxes to the array.
$checked = explode("|", $ckBoxes);

for ($x = 0; $x < count($checked); $x++) {
	$aryDocs[$x]['doc_checked'] = $checked[$x];
}

// Check for missing documents.
$missing = false;
if ($err == '' & isset($aryDocs)) {
	foreach ($aryDocs as $i => $a) {
		if ($a['doc_exists'] == "N") {
			$missing = true;
			break;
		}
	}
}

//echo print_r($aryDocs, true) . '<br>';

if ($action == 'new') {
}

if ($err == '' && $action == "continue") {
	// Verify association's zip folder exists.
	if (!is_dir($zipspathF)) {
		if (!mkdir($zipspathF,0777,true)) {
			$err = "Unable to create association's Zip folder (" . $zipspathF . ").<br>"
				.  "Contact Tech Support.";
		}
	}
}
	
if ($err == '' && $action == "continue") {
	// Create the zip file.
	$zipfile = $zipspathF . "/" . $zip_file;
	
	// Delete any existing archive file.
	if (file_exists($zipfile)) {
		if (!unlink($zipfile)) {
			$err = "Could not delete old zip file.  Cannot continue.  Please contact Tech Support.";
		}  
	}
	clearstatcache(true);
}
			
if ($err == '' && $action == "continue") {
	// Create the new zip file.
	$zip = new ZipArchive; 
	if (!$zip->open($zipfile, ZipArchive::CREATE)) {
		$err = "Failed on ZipArchive::CREATE.  File was " . $zipfile . ".<br>"
			.  "Please contact Tech Support.";
	} else {
				
// Add all the checked files to the archive.
/*
	Beware: calling $zip->addFile() on a file that doesn't exist will succeed and return TRUE, delaying 
	the failure until you make the final $zip->close() call, which will return FALSE and potentially 
	leave you scratching your head.
	When a file is set to be added to the archive, PHP will attempt to lock the file and it is only 
	released once the ZIP operation is done. In short, it means you can't delete an added file until 
	after the archive is closed. 
*/				
		$used_names = array();
		foreach ($aryDocs as $i => $ary) {
			if ($ary['doc_checked'] == "Y" && $ary['doc_exists'] == "Y") {
				if ($ary['doc_id'] == -1) {
					$filepath = $rptspathF . "/" . $ary['doc_file'];
				} elseif ($ary['doc_id'] == 0) {
					$filepath = $formpathF . "/" . $ary['doc_file'];
				} else {
					$filepath = $docspathF . "/" . $ary['doc_file'];
				}
				if (!file_exists($filepath)) {
					$err = "File " . $filepath . " does not exist.  Aborting.";
					die($err);
					break;
					
				} else {
					// this is to prevent overwriting files already in zip archive.
					$newname = CleanFileName($ary['doc_name'], false);
					$ext = substr(strrchr($ary['doc_file'], "."), 1);
					$item = 2;
					$itemstr = "";
					while (in_array($newname, $used_names)) {
						$newname = substr($newname, 0, strlen($newname) - strlen($itemstr));
						$itemstr = "" . $item;
						$newname .= $itemstr;
						$item ++;
					}
					$used_names[] = $newname;
					$newname .= "." . $ext;
					
					if (!$zip->addFile($filepath, $newname)) {
						$err = "Failed when adding file " . $ary['doc_file'] . " to zip archive.<br>" 
							 . "Please contact Tech Support.";
						break;
					}
				} // end of file actually exists test.	
			} // end of array item checked.
		} // end of for each.
		
		if (!$zip->close()) {
			$err .= "<br>Failed when closing zip archive.  Contact Tech Support.";
		}
	} // end of good zip open.
	
	if ($err > '') $action = '';
} // end of no error before zip open
	

if ($err == '' && $action == "continue") {
	if ($ord_status == "Approved") {
		if ($ord_print == 'Y') $next = 'Printed';
		else $next = 'Delivered';
		$sql = 'UPDATE orders SET'
			. ' ord_status = "Pick Docs",'
			. ' ord_status_next = "' . $next . '" '
			. 'WHERE ord_id = ' . $ord_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Unable to update order status to 'Pick Docs': <br>Error was: " . mysqli_error($conn) 
				. '<br>SQL was: ' . $sql 
				. '<br>If the problem persists, contact Tech Support with this message.';
			$action = '';	
		}
		// For now, no history record is added.
	}
	if ($err == '') {
		$action = "goto";
		if ($ord_print == "Y") $lnk = "adiHardcopyOrders.php";
		else $lnk = "adiEmailOrder.php";
	}
}

if ($action == 'cancel') {
	$action = "goto";
	$lnk = PageGet();
	if (isset($_SESSION['sn_docs_array'])) unset($_SESSION['sn_docs_array']); 
}

$camname = HTMLPrep($cam_name);
$assnname = HTMLPrep($ca_name);
$ord_notes = SavePrep($ord_notes, false);

mysqli_close($conn);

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

<title>Pick Documents</title>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">

</style>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>
<script type="text/javascript">


var lnk = "<?php echo $lnk;?>";
var actn = "<?php echo $action;?>";
var msg = "<?php echo $msg;?>";
var rqd = "<?php echo $reqd_text;?>";

if (msg > '') alert(msg);

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

if (rqd > '') alert(rqd);

var sizes = [];
var files = [];
var txt = '';
var txtf = '';

<?php
	// This loads the document sizes and file names into javascript arrays.
	for ($x = 0; $x < $docs_count; $x++) { ?>
		var txtSize = '<?php echo $aryDocs[$x]['doc_size'];?>';
		if (isNaN(parseFloat(txtSize))) {
			sizes[<?php echo $x;?>] = 0;
			txt = txt + "\n" + "<?php echo $x;?>" + " - NaN";
			
		} else {
			sizes[<?php echo $x;?>] = parseFloat(txtSize);
			txt = txt + "\n" + "<?php echo $x;?>" + " - " + parseFloat(txtSize);
		}
		var fname = "<?php echo $aryDocs[$x]['doc_file'];?>";
		files[<?php echo $x;?>] = fname;
		txtf = txtf + fname + "\n"; <?php
	} ?>
	
function ChangedCk()
{
	var docCount = document.getElementById('docs_count').value;
	
	if (isNaN(parseInt(docCount))) var docCount = 0;
	else var docCount = parseInt(docCount);
	
	var valNew = "";
	var chkNew = 0;
	var sizNew = 0;
	for (x = 0; x < docCount; x++) {
		// Save the disabled status.
		dis = document.getElementById("doc" + x).disabled;
		document.getElementById("doc" + x).disabled = false;
		if (document.getElementById("doc" + x).checked === true) 
		{
			valNew = valNew + "|Y";
			chkNew = chkNew + 1;
			sizNew = sizNew + sizes[x];
		} else {
			valNew = valNew + "|N";
		}
		document.getElementById("doc" + x).disabled = dis;	
	}
	if (valNew.length > 0) valNew = valNew.substr(1);
	
	// load the hidden fields.
	document.getElementById('ckBoxes').value = valNew;
	document.getElementById('docs_checked').value = chkNew;
	document.getElementById('docs_size').value = sizNew;
	
	// format total docs
	document.getElementById('checked_total').value = 'Total Documents:  ' + chkNew;
	
	// format total size
	if (sizNew > 1000) {
		sizNew = sizNew / 1024;		
		sizTxt = sizNew.toFixed(2)
		sizTyp = "  MB";
	} else {
		sizTyp = "  kb";
		sizTxt = sizNew.toFixed(1)
	}
	document.getElementById('size_total').value = "Total Size:  " + sizTxt + sizTyp + " (unzipped)";
	
	if (chkNew == 0) {
		document.getElementById('cmdContinue').disabled = true;
	} else {
		document.getElementById('cmdContinue').disabled = false;
	}
	
}

function CheckAll()
{
	var num = document.getElementById('docs_count').value;
	if (isNaN(parseInt(num))) var num = 0;
	else var num = parseInt(num);
	
	var x = 0;
	if (num > 0) {
		for (y = 0; y < num; y++) {
			if (document.getElementById("doc" + y).disabled == false) {
				document.getElementById("doc" + y).checked = true;
				x++;
			}
		}
	}
	ChangedCk();
}

function EditDoc(id)
{
	if (id == -1) {
		var txt = "To edit the report you must re-approve the order.  Click 'OK' to go to \n"
				+ "the Approve Order page or 'Cancel' to stay here.";
		if (confirm(txt)) window.location.replace('adiApproveOrder.php?action=Approve');
		
	} else if (id == 0) {
		var txt = "You can update the special documents on the Order Info page.  Click 'OK' \n"
				+ "to go there now or 'Cancel' to stay here.";
		if (confirm(txt)) window.location.replace('adiOrderInfo.php');
		
	} else {
		document.getElementById('doc_to_edit').value = id;
		SubmitIt('edit');
	}
}

function SubmitIt(actn) 
{
	if (actn == undefined) actn = '';
	EnableAllControls(document.adiPickDocuments);
	document.getElementById("action").value = actn;
	document.adiPickDocuments.submit();
}

function UncheckAll()
{
	var num = document.getElementById('docs_count').value;
	if (isNaN(parseInt(num))) var num = 0;
	else var num = parseInt(num);
	
	if (num > 0) {
		for (y = 1; y < num; y++) {		// Don't include the report.
			if (document.getElementById("doc" + y).disabled == false) {
				document.getElementById("doc" + y).checked = false;
			}
		}
	}
	ChangedCk();
}

function ViewDoc(docIdx, docID)
{
	if (docIdx == undefined) {
		alert("No doc index.");
		return;
	}
	if (docID == undefined) {
		alert("No doc ID.");
		return;
	}
	
	var myFile = files[docIdx];
	
//alert(docIdx + ' ' + docID + ' ' + myFile);
	if (docID == -1) 		url = "<?php echo $rptspathS . "/";?>" + myFile;
	else if (docID == 0)	url = "<?php echo $formpathS . "/";?>" + myFile;
	else					url = "<?php echo $docspathS . "/";?>" + myFile;
	
//alert(docIdx + " " + docID + " " + url);
	var rand = Math.floor((Math.random() * 1000) + 1);
	url += "?r=" + rand;
	var opt = "toolbar=0, titlebar=0, menubar=1, width=600, height=700, resizable=1";
	window.open (url, "doc" + rand, opt);	
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>

<body>
<div class="container">
<form name="adiPickDocuments" action="adiPickDocuments.php" method="post">
<?php 
	PageHeader("Pick Documents");
	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));		
		$err .= '<br><br>'
			. '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
		die($err);
	} 
?>

<input type="hidden" name="action" 				id="action" 			value="<?php echo $action;?>" />
<input type="hidden" name="ckBoxes"				id="ckBoxes"			value="<?php echo $ckBoxes;?>" />
<input type="hidden" name="docs_count"			id="docs_count"			value=<?php echo $docs_count;?> />
<input type="hidden" name="docs_checked"		id="docs_checked"		value=<?php echo $docs_checked;?> />
<input type="hidden" name="docs_size"			id="docs_size"			value=<?php echo $docs_size;?> />
<input type="hidden" name="doc_to_edit"			id="doc_to_edit"		value="" />

<table style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
    <tr><td colspan="4" style="height: 10px"></td></tr>
    <tr>
    	<td>
        	<table>
                <tr>
                    <td style="width: 150px">Order Number:</td>
                    <td><b><?php 
						echo $ord_number . '&nbsp;&nbsp;<span style="font-size: smaller">Ver.&nbsp;' 
							. $ord_report_version . '</span>';?></b>
                    </td>
                </tr>    
                <tr>
                    <td>Report Type:</td>
                    <td><b><?php echo $report_name;?></b></td>
                </tr>
                <tr><td colspan="2" style="height: 5px"></td></tr>
            
            <?php if ($snusercam < 1) { ?>    
                <tr>
                    <td>Management:</td>
                    <td><b><?php echo $cam_name;?></b></td>
                </tr>
            <?php } ?>
            
                <tr>
                    <td>Association:</td>
                    <td><b><?php echo $ca_name;?></b></td>
                </tr>
                <tr><td colspan="2" style="height: 5px"></td></tr>
            <?php
                if ($ord_home_acct > '') {	?>
                    <tr>
                        <td>Account Number:</td>
                        <td><b><?php echo $ord_home_acct;?></b></td>
                    </tr>
            <?php
                }	?>
            <?php
                if ($ord_home_owner > '') {	?>
                    <tr>
                        <td>Current Owner(s):</td>
                        <td><b><?php echo $ord_home_owner;?></b></td>
                    </tr>
            <?php
                }	?>
                <tr>
                    <td>Home Address:</td>
                    <td><b><?php 
						echo $addr; if ($csz > '') echo ", " . $csz;?></b>
                    </td>
                </tr>
                <tr><td colspan="2" style="height: 5px"></td></tr>
                <tr>
                    <td style="vertical-align: top">Order Notes:</td>
                    <td style="vertical-align: top"><?php echo $ord_notes;?></td> 
                </tr>
            </table>
		</td>
        
        <td style="vertical-align: top">
            <table style="float:right">
            	<tr><td style="text-align: left"><a href="javascript: SubmitIt('cancel')">Back</a>&nbsp;</td></tr>
                <tr><td style="height: 25px; text-align: left"><a href="adiMain.php">Main Menu</a>&nbsp;</td></tr>
                <tr><td style="text-align: left"><a href="javascript: SubmitIt('new')">Reload Defaults</a></td></tr>

            </table>
        </td>
    </tr>
	<tr>
		<td colspan="3" style="padding-top:20px; text-align:center">
			     
			<table id="tblDocs" style="margin-left:auto; margin-right:auto">
				<tr>
			    	<td colspan="2" style="text-align: center"><?php
						if ($docs_count == 0) { ?>
							<span style="color: red"><b>No documents could be found.  The order cannot be delivered.</b></span><?php
						} elseif ($docs_count == 1) { ?>
			               	<b>No association documents are flagged to send with this report type.</b><?php
			            } else { ?>
			       	  		<span class="adiblue"><b>Checked documents will be included with the delivery.</b></span><br>
			                <span style="font-size: smaller">(The report and any addendums are automatically included.)</span><?php
						} ?>
			        </td>
				</tr><?php
			
			if ($missing) { ?>
			    <tr>
			    	<td colspan="2" style="height: 35px; text-align: center">
			        	<span style="font-size: medium; color: red"><b>At least one document is missing!</b></span>
			        </td>
			    </tr><?php
			}
			
			if($docs_count > 0) {	?>
			    <tr>
                	<td style="width: 50%; height: 30px; text-align: center">
                    	<a href="javascript: CheckAll()">Check All</a>
                    </td>
                    <td style="width: 50%; text-align: center">
                    	<a href="javascript: UncheckAll()">Uncheck All</a>
                    </td>
                </tr>
			    <tr>
			        <td colspan="2">
			            <table class="main" style="width:99%">
			           		<tr>
			                    <th style="width:50px">&nbsp;Include&nbsp;</th>
			                    <th>Group</th>
			                    <th>Name</th>
			                    <th>Description</th>
			                    <th style="text-align:center">&nbsp;Size&nbsp;</th>
			                    <th style="text-align:center">&nbsp;View&nbsp;</th>
			                    <th style="text-align:center">&nbsp;Edit&nbsp;</th>
			                </tr>
			<?php                
							$checks = explode("|", $ckBoxes);
							foreach($aryDocs as $i => $ary) { ?>
							<tr>
			                	<td style="height: 25px; text-align: center">		
									<input type="checkbox" name="doc<?php echo $i;?>" id="doc<?php echo $i;?>" 
									   onclick="javascript: ChangedCk()"<?php
									if ($i == 0) {
										if ($aryDocs[$i]['doc_exists'] == "Y") {
											echo 'checked disabled ';
										} else {
											echo 'disabled ';
										}
									} else {
										if ($aryDocs[$i]['doc_exists'] == "N") echo 'disabled ';
										elseif ($checks[$i] == "Y") echo 'checked ';
									} ?> />
			                    </td>
								<td style="text-align:left; padding-right:10px"><?php echo $aryDocs[$i]['doc_group_name'];?></td> 
								<td style="text-align:left; padding-right:10px"><?php
									if ($aryDocs[$i]['doc_name'] == "(Other)") echo $aryDocs[$i]['doc_type'];
									else echo $aryDocs[$i]['doc_name'];?>
			                    </td>
			                    <td style="text-align:left; padding-right:10px"><?php
									echo ReadPrep($aryDocs[$i]['doc_desc']); ?> 
			                    </td>
								<td style="text-align: right">&nbsp;&nbsp;<?php 
									if ($aryDocs[$i]['doc_exists'] == "N") echo '--&nbsp;';
									else echo number_format($aryDocs[$i]['doc_size'], 1) . '&nbsp;kb';?>&nbsp;
								</td>
									
								<td style="text-align: center">&nbsp;
			                    	<input type="button" style="font-size:smaller" value="View" 
										onclick="javascript: 
										 ViewDoc(<?php echo $i . ", " . $aryDocs[$i]['doc_id'];?>)" 
										<?php
									if ($aryDocs[$i]['doc_exists'] == "N") echo ' disabled';?> />&nbsp;
			                    </td>
								<td style="font-size:75%; text-align: center"><?php
								if ($aryDocs[$i]['doc_group_name'] != "Reports") { ?>
			                    	&nbsp;<a href="javascript: 
			                    	EditDoc('<?php echo $aryDocs[$i]['doc_id'];?>')">Edit</a>&nbsp;<?php 
			                    } else { 
									echo '&nbsp;';
								} ?>
			                    </td>
			                </tr><?php 
							} // end of for/next
			?>

							<tr>
			                	<td colspan="3" style="border-top:solid 1px; border-color:rgb(#a00000);
			                		height: 30px; vertical-align: bottom; text-align: center">			
									<input type="text" name="checked_total" id="checked_total"  
			                        style="border:none; text-align:center; font-weight:bold" readonly value="" 
			                        onfocus="javascript: document.getElementById('cmdCancel').focus()"/>
			                    </td>
			                    
			                    <td colspan="4" style="border-top:solid 1px; border-color:rgb(#a00000); vertical-align: bottom; text-align: center">
			                    	<input type="text" name="size_total" id="size_total" size="48"  
			                        style="border:none; font-weight:bold; text-align:center" readonly value="" 
			                        onfocus="javascript: document.getElementById('cmdCancel').focus()"/>
			                    </td>
			                </tr>
			            </table>
			        </td>
			    </tr>
			<?php
			} // end of docs_count > 0
			?>
                
			</table>
		</td>
	</tr>
	
</table>

<table style="width: 99%">
	<tr><td colspan="3" style="height: 15px"></td></tr>   
	<tr>
    	<td style="width: 50%; text-align: center">
        	<input type="button" id="cmdCancel" onclick="javascript: SubmitIt('cancel');" value="Cancel" />
        </td>
     	<td style="width: 50%; text-align: center">
        	<input type="button" id="cmdContinue" onclick="javascript: SubmitIt('continue')" 
            	value="Continue &gt;&gt;" />
        </td>
    </tr>
</table> 
   
</form>

<script type="text/javascript">
// Initialize form.
	ChangedCk();
</script>

 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
