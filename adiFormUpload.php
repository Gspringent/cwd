<?php
include_once("adiInclude.php");
include_once("adiIncludeEmails.php");
SessionSet(false, "adiFormUpload");

/*
	2021-06-14
		Changed SetStatus() to StatusSet().
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2021-03-19
		Verified and slightly changed the routine that sends the manual lender
		  form email.
	2017-12-01
		Minor text edits.
		Die if user_id in session is not valid.
	2017-09-21
		Removed test for public users. THEY CAN ACCESS THIS PAGE VIA adiOrderInfo.
	2017-09-18
		Removed session validation made redundant by SessionSet().
	2017-07-30
		Added SessionSet(). No links or window.location's to change.
	2017-03-18
		PHP 7 changes by Bruce.
	2017-01-03
		Attempting to prevent upload of non-pdf document named .pdf. (Failed & removed.)
	2016-04-28
		Added pop-up warning for deleting old completed form. 
		Reset status to 'Approved' if a new blank form is uploaded after order has been delivered.
	2015-09-26
		When replacing manual lender form, the user ID is being loaded and the date is not.
		Modified to fix.
	2015-09-10
		Updated mysql_ functions.
	2015-09-03
		Added email to Vivian with new manual lender form.
 	2015-06-24 
 		Session write close.
	2015-06-04
		Order status problem WAS in this function.  The record was being updated but not the 
			field variables so, when SetStatus() was called, it was using the old values.
	2015-05-30
		Order status not being updated after uploading of inspection report. Traced to function
			SetStatus() in adiInclude.
	2015-05-18
		Changed message and code to allow up to 20 meg.
 	2015-03-06 00:03:27 - Processed by HTML_to_CSS.
 	2015-02-26 23:02:09 - Processed by HTML_to_CSS.
	2015-01-14 
		Removed, then put back, upload of blank lender form.  This is only used when order
			options are changed after order is entered.  Normally, blank lender form upload
			is done by adiLenderUpload when the "Add Custom Form" is used.
		The automated forms are saved automatically, so the lender_forms table was dropped from the query.
		Added lender_uploads to query to retrieve info on manual forms.
		Removed ability to remove documents.  That is handled on Order Info, Change Order Options and
			Inspection Info.
		Now uses new SetStatus() function to update status afer change.
		Updated to HTML5/CSS2.
		
	This page is accessible to non-Public Users who are logged in.  
	It is used to upload PDF forms to the system.  Requires "?type=" parameter in URL:
		"B": Uploading a blank lender form.
		"L": Uploading a completed lender form.
		"I": Uploading an inspection report.
		"M": Uploading a Special (misc) Document.
	
	Page is opened in its own window, and closes itself.
	Session variable sn_order must be set before calling.
	If successful, status in order is updated and history record is added. 
*/

// Test for active session and access rights:
if (!isset($_SESSION['sn_order'])) 	die("Upload Form: Order ID from session is required.");
else $ord = $_SESSION['sn_order'];
if (!is_numeric($ord) || !$ord > 0) die("Upload Form: Order ID is invalid.");

if (isset($_GET['type'])) 	$type = $_GET['type'];
else $type = NullPost('type');
if ($type == '') die("Upload Form: Missing type.");

if (isset($_SESSION['sn_user_id'])) $uid = $_SESSION['sn_user_id'];
else $uid = -1;
if (!is_numeric($uid) || !$uid > 0) die("Upload Form: You must be logged in to upload forms.");

// Set variables.
$err 	= '';
$msg 	= '';

$docname 	= '';
$docdesc 	= '';
$docpages 	= 0;
$filelink   = '';
$outpath 	= '';
$outfile 	= '';
$filethere 	= '';
$histnote	= '';
$uploaded	= false;

// only used if type = B
$compfile	= '';
$compthere	= 'N';
	
$action 	= NullPost('action', '');
$conn 		= ConnectDB();

// Fetch the data.
if ($msg == '') {
	$sql = 	'SELECT orders.*, lender_uploads.*, inspections.*, misc_forms.*, '
		 .	'cam.cam_code, cam_use_submit_step, ca1.ca_name ' 
		 .	'FROM orders '
		 .	'INNER JOIN cam ON orders.ord_cam = cam.cam_id '
		 .	'INNER JOIN ca1 ON orders.ord_ca = ca1.ca_id '
		 .	'LEFT JOIN lender_uploads ON orders.ord_id = lender_uploads.uploads_ord '
		 .	'LEFT JOIN inspections ON orders.ord_inspect_id = inspections.insp_id '
		 .	'LEFT JOIN misc_forms ON orders.ord_misc_id = misc_forms.misc_id '
		 .	'WHERE ord_id = ' . $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve order information.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;" 
		. mysqli_error($conn) . '<br>' . $sql;
		
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No order record returned.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support.";
		mysqli_free_result($qry);
		
	} else {
		// Get the data.
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		
		// Initialize fields not returned by query.
		if (is_null($uploads_bank))		$uploads_bank = '';
		if (is_null($uploads_pages))	$uploads_pages = 0;
		if (is_null($misc_name))		$misc_name = '';
		if (is_null($misc_desc))		$misc_desc = '';
		if (is_null($misc_pages))		$misc_pages = 0;
		if (is_null($insp_status)) 		$insp_status = -1;
		if (is_null($insp_report)) 		$insp_report = "N";
		if (is_null($insp_report_pages))$insp_report_pages = 0;
	}
}

if ($err == '') {
	if ($type == "B") {
		// NOTE: There may not be data in lender_uploads at this point.
		if ($ord_lender_id != 0) {
			$msg = "No manual custom lender form is included with this order.  To add one, use Change Order Options.";
			$action = 'close';
		} else {
			$docname 	= NullPost('docname', $uploads_bank);
			$docdesc 	= "Manually-completed custom form.";
			$docpages 	= NumPost('docpages', $uploads_pages);
		}
	}
	
	if ($type == "I") {
		if ($ord_inspect_id < 1) {
			$msg = "This order is not flagged for an inspection, so your document cannot be uploaded \\n"
				.  "as an Inspection Report.  If this is an Inspection Report but you are not using \\n"
				.  "ResaleDocPro to manage your inspections, upload the document as a Special Document.";
			$action = "close";
		} elseif ($insp_status < 3) {
			$msg = "The inspection has not been completed, so a report cannot be uploaded.";
			$action = "close";
		} elseif ($insp_status == 9) {
			$msg = "The inspection has been cancelled, so a report cannot be uploaded.";
			$action = "close";
		} else {
			$docname 	= 'Inspection Report';
			$docdesc 	= 'Details of on-site inspection.';
			$docpages 	= NumPost('docpages', $insp_report_pages);
		}
	}
	if ($type == "L") {
		if ($ord_lender_id == -1) {
			$msg = "No custom lender form is included with this order.  To add one, use Change Order Options.";
			$action = 'close';
		} elseif ($ord_lender_id > 0) {
			$msg = "This order's custom lender form is automatically uploaded when completed online.  You do not upload it.\\n";
			$action = 'close';
		} else {
			$docname 	= $uploads_bank;
			$docdesc 	= "Manually-completed custom form.";
			$docpages 	= NumPost('docpages', $uploads_pages);
		}
	}
	if ($type == "M") {
		$docname 	= NullPost('docname', $misc_name);
		$docdesc 	= NullPost('docdesc', $misc_desc);
		$docpages 	= NumPost('docpages', $misc_pages);
	}
}

if ($err == '') {
	// Format file path and name.
	$paddedord = str_pad('' . $ord_id, 8, '0', STR_PAD_LEFT);
	if ($type == "B")		$outfilename = $paddedord . "_BlankLender.pdf";
	elseif ($type == "I") 	$outfilename = $paddedord . "_Insp.pdf";
	elseif ($type == "L")	$outfilename = $paddedord . "_Lender.pdf";
	elseif ($type == "M") 	$outfilename = $paddedord . "_Misc.pdf";
	else $err = "Invalid upload type.  Can't set file name.";

	if ($err == '') {	
		$compfile = $paddedord . "_Lender.pdf";	// only used if type = "B"
		
		$outpath = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/forms";
		$outfile = $outpath . "/" . $outfilename;
		
		if (file_exists($outfile)) $filethere = "Y";
		else $filethere = "N";
		clearstatcache(true);
		
		if ($type == "B") {
			$compfile = $outpath . "/" . $compfile;
			if (file_exists($compfile)) $compthere = "Y";
			clearstatcache(true);
		}
	}
}

if ($err == '') {
	// Format home address for display.
	$addr = trim($ord_home_house . " " . $ord_home_street);
	if ($ord_home_unit > '') $addr .= " #" . $ord_home_unit;
	if ($ord_home_city > '') $csz = $ord_home_city;
	else $csz = '';
	if ($csz > '') $csz .= ", ";
	$csz .= $ord_home_state;
	$csz = trim($csz . "  " . $ord_home_zip);
}

// Process actions.
if ($err == '' && $msg == '' && ($action == 'upload' || $action == 'save')) {

	if ($type == "L") {
		// none of the text boxes will be active.  The info should already be correct.
		
	} else {
		if ($type == "B") {
			if (!$docname > '')	$msg .= "The name of the financial institution is required.\\n";
		}	
		if ($type == "M") {
			if (!$docname > '')	$msg .= "A name/title for the document is required.\\n";
			if (!$docdesc > '')	$msg .= "A brief description of the document is needed.\\n";
		}
		
		// only pages is active for Inspection Report.
		if ($docpages == 0) 	$msg .= "Please enter the number of pages in the document.\\n";
	}
}

if ($err == '' && $msg == '' && $action == 'upload') {
	// Validate selected file.
	$errNum = $_FILES["newFile"]["error"];
	if ( $errNum > 0) {
		switch($errNum) {
			case 1: $txt = "File exceeded max_filesize in .ini file.";	break;
			case 2: $txt = "File exceeded MAX_FILE_SIZE for form.";		break;
			case 3: $txt = "Incomplete upload."	;						break;
			case 4: $txt = "No file was uploaded.";						break;
			case 6: $txt = "Could not access temp upload folder.";		break;
			case 7: $txt = "Write failure.  Could not save file.";		break;
			case 8: $txt = "A PHP extension prevented the upload.";		break;
			default: $txt = "An undetermined file transfer error occurred.";	break;
		}
		$err = "File transfer error " . $errNum . ': ' . $txt;
	  
	} else {
		$filename = $_FILES["newFile"]["name"];
		$filetype = $_FILES["newFile"]["type"];
		$filesize = $_FILES["newFile"]["size"];
		$filetemp = $_FILES["newFile"]["tmp_name"];
		
		$filemax = 20 * 1024 * 1024;		// limiting to 20 meg.
		
		clearstatcache(true);
//		if ($filetype != "application/pdf" && $filetype != "application/x-download") {
		if ($filetype != "application/pdf") {
			$msg .= "Only PDF documents can be uploaded.  Please convert to .pdf and try again.\\n"
			. "Type discovered: " . $filetype . "\\n";
		}
		
/*		
		$finfo = finfo_open(FILEINFO_MIME);
		if (!$finfo) {
			$msg .= "Could not test file type.\\n";
		} else {
			$ft = finfo_file($finfo, $filetemp);
			if (!$ft == "application/pdf") {
				$msg .= "The document you uploaded is a '" . $ft . "' document disguised as a PDF. "
					. "We cannot accept this document.\\n";
			}
			finfo_close($finfo);
		}
*/		
		if ($filesize > $filemax) {
			$msg .= "The file you are trying to upload is too large. Please re-scan at a lower resolution.\\n";
		}
		
		if ($msg == '') {
			// See if folder exists.  If not, create it.
			if (!file_exists($outpath)) {
				if (!mkdir($outpath, 0777, true)) {
					$msg .= "No forms folder for this association and could not create it.\\n\\n"
						. "Please contact Tech Support.\\n";
				}
			}
			clearstatcache(true);
		}
		
		if ($msg == '') {
			// Test for form already uploaded.  To prevent possible error, delete any old file of same name.
			if (file_exists($outfile)) {
				if (!unlink($outfile)) { 
					$msg = "Unable to delete old file.  Cannot continue.\\n\\nPlease contact Tech Support.";
				}
			}
			clearstatcache(true);
		}
		
		if ($msg == '') {
			if (move_uploaded_file($filetemp, $outfile)) {
				
				// format messages
				if ($filethere == "Y") $histnote = "Replaced ";
				else $histnote = 'Uploaded ';
				
				if ($type == "B") {
					$histnote .= "blank lender form.";
					$msg = "blank lender form";
					$txt = "Blank Lender";
					
				} elseif ($type == "I") {
					$histnote .= "inspection report.";
					$msg = "report";
					$txt = "Inspection Report";
					
				} elseif ($type == "L")	{
					$histnote .= "completed manual lender form.";
					$msg = "lender form";
					$txt = "Lender Form";
					
				} elseif ($type == "M") {
					$histnote .= "special document.";
					$msg = "document";
					$txt = "Special Document";
					
				} else {
					$histnote .= "document.";
					$msg = "document";
					$txt = "Document";
				}
				
				$msg = "Your " . $msg . " was uploaded successfully.\\n";
				
				$hist = HistoryAdd($ord, $txt, $histnote);
				if (!$hist > 0) {
					$msg .= "\\nThe 'uploaded' history record was not added. If this happens again, advise Tech Support.\\n";
				}
				
				// If uploading a blank form, delete any existing completed form.
				if ($type == "B") {
					if ($compthere == "Y") {
						if (!unlink($compfile)) {
							$msg .= "\\nWe were not able to remove the old completed form.  Be sure to replace it.\\n"; 
						} else {
							$msg .= "The old completed form was deleted.\\n";
							HistoryAdd($ord, "Lender Form", "Removed completed manual form.");
						}
					}
					
					// if manual lender form is uploaded, email to Vivian.
					$eresult = SendEmail("Frm", $ord_id);
					if ($eresult != "Success!") {
						trigger_error("Form Upload: VIVIAN DID NOT GET EMAIL WITH "
							. "LENDER FORM!  "	. "ord_id was " . $ord_id 
							. ". SendEmail() returned " . $eresult);
					}
				} // end of type = B
				
				// If necessary, reset order status.
				$newstatus = '';
				if ($type == 'I' && $ord_status != 'New' && $ord_status != "Submitted") {
					$newstatus = 'New';
				} elseif ($ord_status == "Delivered" || $ord_status == "Refund Due") {
					$newstatus = 'Approved';
				}
				if ($newstatus > '') {
					$sql = "UPDATE orders SET ord_status = '" . $newstatus . "', "
						. "ord_status_next = '' "
						. "WHERE ord_id = " . $ord_id;
					$qry = mysqli_query($conn, $sql);
					if (!$qry) {
						$msg .= "Unable to reset order status.  Please set status manually.\\n";
						trigger_error("Failed when resetting status for order " . $ord_id . ": "
							. mysqli_error($conn) . '  SQL: ' . $sql );
					} else {
						$msg .= "The order's status was set to '" . $newstatus . "'.\\n";
						HistoryAdd($ord, "Status Change", "Status set to '" . $newstatus . "'.");
					}
				}
				
				$action = "save";
				$uploaded = true;
				
			} else {
				$msg = "Unable to save uploaded file.  Please contact Tech Support.";
				
			} // end of upload successful/not
		} // end of msg='' after deleting existing old file
//		clearstatcache(true);
	}
} // end of action = upload

if ($err == '' && $action == 'save') {
	// if not uploaded but saved, add a history record.
	if (!$uploaded) {
		$histnote = "Edited info for ";
		if ($type == "B") {
			$histnote .= "blank lender form.";
			$txt = "Blank Lender";
		} elseif ($type == "I")		{
			$histnote .= "inspection report.";
			$txt = "Inspection Report";
		} elseif ($type == "L")	{
			$histnote .= "completed manual lender form.";
			$txt = "Lender Form";
		} elseif ($type == "M") {
			$histnote .= "special document.";
			$txt = "Special Document";
		} else {
			$histnote .= "document.";
			$txt = "Document";
		}
		
		$hist = HistoryAdd($ord, $txt, $histnote);
		if (!$hist > 0) {
			$msg .= "\\nThe 'saved' history record was not added. If this happens again, advise Tech Support.\\n";
		}
	}
	
	if ($type == "B") {
		// If manual lender is being added by this page, the order is already entered.
		//	This means that field lender_user should be -1;
		
		if ($uploaded) {
			// delete, then re-add the lender_uploads record.
			$sql = "DELETE FROM lender_uploads WHERE uploads_ord = " . $ord_id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$msg .= "\\nWe were unable to delete the old manual form's information. "
					. "Contact Tech Support.\\n";
				trigger_error("Form Upload: Failed when deleting old manual lender info: "
					. mysqli_error($conn));
	
			} else {
				$sql =	"INSERT INTO lender_uploads ( "
					. "uploads_user, uploads_ord, uploads_bank, uploads_pages, uploads_time ) "
					.	'VALUES ( '
					. '-1, ' . $ord_id . ', "' . $docname . '", ' . $docpages . ', '
					. "'" . date('Y-m-d H:i:s', time()) . "' )";
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					$msg .= "\\nWe were unable to add the new manual form's information. "
						. "Contact Tech Support.\\n";
					trigger_error("Form Upload: Could not insert record for manual form: "
						. mysqli_error($conn) . " SQL: " . $sql);
				}
			}
			
		} else {
			// update existing record
			$sql = 'UPDATE lender_uploads SET '
				.	'uploads_bank = "' . $docname . '", uploads_pages = ' . $docpages
				.	' WHERE uploads_ord = ' . $ord_id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$msg .= "\\nFailed when updating manual form info.\\n";
				trigger_error("Form Upload: Failed when updating manual form data: "
					. mysqli_error($conn) . " SQL: " . $sql);
					
			} else {
				$affected = mysqli_affected_rows($conn);
				if ($affected == 0) {
					trigger_error("Form Upload: No affected rows when updating manual form data. "
						. "Verify record there.  SQL: " . $sql);
					
				} elseif ($affected > 1) {	
					trigger_error("Form Upload: " . $affected . " rows lender_uploads records "
						. "were updated instead of just one.  SQL: " . $sql);
				}
			}
		}
	}
	
	if ($type == "I") {
		// update insp record.
		$sql = "UPDATE inspections "
			.  'SET insp_report = "Y", insp_report_pages = ' . $docpages;
		if ($insp_status == 3) $sql .= ", insp_status = 5";
		$sql .= ' WHERE insp_id = ' . $ord_inspect_id;
		
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$msg .= "\\nWe were unable to update the inspection record. Contact Tech Support immediately.\\n";
		} else {
			$insp_status = 5;
			$insp_report = "Y";
		}	
	}
	
	if ($type == "M") {
		if ($ord_misc_id == -1)	{
			// this is a new addition.  Add the misc record and update order record.
			$sql =	"INSERT INTO misc_forms ( misc_ord_id, misc_name, misc_desc, misc_pages ) "
				.	'VALUES ( ' . $ord_id . ', "' . $docname . '", "' . $docdesc . '", ' . $docpages . " )";
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$msg .= "\\nWe were unable to add the Special Forms record or update the order.\\n"
					.	"Contact Tech Support.\\n";
				$err = "Inserting misc_forms: " . mysqli_error($conn) . '<br>' . $sql;
			} else {
				$newid = mysqli_insert_id($conn);
				// update the order record.
				$sql =	"UPDATE orders SET ord_misc_id = " . $newid
					.	" WHERE ord_id = " . $ord_id;
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					trigger_error("FormUpload: Failed adding misc form to order: " 
						. mysqli_error($conn) );
					$msg .= "We were unable to update the order record to include the special document.\\n"
						.	"Contact Tech Support immediately.";
					$err = "Updating orders for special doc: " . mysqli_error($conn) . '<br>' . $sql;
				} else {
					$ord_misc_id = $newid;
				}
			}
			
		} else {
			// just update the misc_forms data.
			$sql =	"UPDATE misc_forms SET "
				.	'misc_name = "' . $docname . '", '
				.	'misc_desc = "' . $docdesc . '", '
				.	'misc_pages = '	. $docpages
				.	' WHERE misc_id = ' . $ord_misc_id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$msg .= "\\nWe were unable to update the Special Form record with your changes.\\n"
					.	"Contact Tech Support immediately.";
				$err = "Updating misc_forms: " . mysqli_error($conn) . '<br>' . $sql;
			}
		}
	}
	
	// this updates orders record
	if (!StatusSet($ord_id, "FormUpload", true)) {
		$err = "Failed to update order status. Please advise Tech Support.";
	}
	
	if ($err == '' && !$uploaded) $msg .= "\\nYour changes have been saved.";
	
	$action = "close";
} // end of action = save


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



<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Cache-control" content="no-cache">

<title>Upload Form For Order</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var msg = "<?php echo $msg;?>";
if (msg > '') alert(msg);
		
function ChangedText(fldname)
{
	if (fldname == undefined) fldname="";
	
	if (fldname > '') {
		var ctl = document.getElementById(fldname);
		var txt = trim(ctl.value);
		var fixed = '';
		if (txt > '') {
			if (fldname == "docname") fixed = PCase(txt);
			if (fldname == "docdesc") {
				fixed = txt.substr(0,1).toUpperCase() + txt.substr(1);
				if ( !(fixed.substr(fixed.length -1) == ".") ) fixed += ".";
			}
			ctl.value = fixed;
		}
	}
	
	CheckFields();
}
		
function CheckFields()
{
	var ctla = document.getElementById("docdesc");
	var ctlb = document.getElementById("docname");
	var ctlc = document.getElementById("docpages");
	var utype = document.getElementById("type").value;
	var filethere = "<?php echo $filethere;?>";
	var disabl = false;
	
	if (ctla.value > '') {
		ctla.style.backgroundColor = "white";
	} else {
		ctla.style.backgroundColor = "lightblue";
		disabl = true;
	}
	if (ctlb.value > '') {
		ctlb.style.backgroundColor = "white";
	} else {
		ctlb.style.backgroundColor = "lightblue";
		disabl = true;
	}
	
	var c = '' + ctlc.value;
	if (c > '' && !(isNaN(parseInt(c)))) var cn = parseInt(c);
	else var cn = 0;
	if (cn > 0) {
		ctlc.style.backgroundColor = "white";
	} else {
/*
		ctlc.style.backgroundColor = "lightblue";
		disabl = true;
*/
	}
	
	if (filethere == "Y") document.getElementById('cmdSave').disabled = disabl;
	
	if ( !(document.getElementById("newFile").value > "")) disabl = true;

	document.getElementById("cmdUpload").disabled = disabl;
	
}
	
function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	EnableAllControls(document.adiFormUpload);
	document.getElementById('action').value = actn;	
	document.adiFormUpload.submit();
}

function UploadForm()
{
	var filethere = "<?php echo $filethere;?>";
	var compthere = "<?php echo $compthere;?>";
	var filetype = "<?php echo $type;?>";
	var status = "<?php echo $ord_status;?>";
	var txt = '';
	if (filethere == "Y") {
		if (filetype == "B") {
			if (compthere == 'Y') {
				txt = "ARE YOU SURE?\n\n"
					+ "A completed form has already been uploaded.  If you upload a new blank form "
					+ "the old completed form will be deleted from the order";
				if (status == "Delivered" || status == "Refund Due") {
					txt = txt + " and the order status will be re-set to 'Approved'";
				}
				txt = txt + ".\n\nClick OK to continue or Cancel to abort.";
				if (confirm(txt)) SubmitIt('upload');
				else return;
			
			} else {
				txt = "A blank Manual Lender Form for this order has already been uploaded.";
			}
		}
		if (filetype == "I") txt = "An Inspection Report has already been uploaded for this order.";
		if (filetype == "M") txt = "A Special Document has already been uploaded for this order.";
		if (filetype == "L") txt = "The completed Manual Lender Form has already been uploaded.";
		txt = txt + "\n\nClick OK to overwrite the existing document or Cancel to abort.";
		if (confirm(txt)) SubmitIt('upload');
	} else {
		SubmitIt('upload');
	}
}

</script>


<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	ol { margin-top: 0px; margin-bottom: 0px }
	li { margin-right: 20px }
	table { border-style:none; padding:0px; border-spacing:0px }
</style>

</head>

<body>
<div class="container">

<form enctype="multipart/form-data" name="adiFormUpload" action="adiFormUpload.php" method="post">
<input type="hidden" name="MAX_FILE_SIZE" value="<?php echo 20 * 1024 * 1024;?>">

<?php
	if ($type == "B")		$txt = "Upload Blank Lender Form";
	elseif ($type == "I")	$txt = "Upload Inspection Report";
	elseif ($type == "L") 	$txt = "Upload Completed Lender Form";
	elseif ($type == "M")	$txt = "Upload Special Document";
	else					$txt = "Upload Document";
	
	PageHeader($txt, "N");
	if ($err > '') {
		PageError('Form Upload', $err, 'Error on Web Page', true);
		die();
	}
	
?>

<input type="hidden" name="action" 	id="action" value="<?php echo $action;?>" />
<input type="hidden" name="type" 	id="type" 	value="<?php echo $type;?>" />

<table style="width:99%">
    <tr>
    	<td style="vertical-align:top; padding-top:10px">
        	<table>
            	<tr>
                    <td>Order Number:&nbsp;&nbsp;</td>
                    <td><b><?php echo $ord_number;?></b></td>
                </tr>
                <tr>
                    <td>Association Name:&nbsp;&nbsp;</td>
                    <td><b><?php echo $ca_name;?></b></td>
                </tr>
                <tr>
                    <td>Home Address:</td>
                    <td><b><?php echo $addr;?></b></td>
                </tr>
                <tr>
                    <td>City/State/Zip:</td>
                    <td><b><?php echo $csz;?></b></td>
                </tr>
<?php 	if ($ord_home_owner > '') {	?>
                <tr>
                    <td>Current Owner(s):</td>
                    <td><b><?php echo $ord_home_owner;?></b></td>
                </tr>
<?php 	}	
		if ($uploads_bank > '' && ($type == "B" || $type == "L")) { ?>
				<tr>
                	<td style="padding-top:10px">Institution:&nbsp;</td>
                    <td style="padding-top:10px"><b><?php echo $uploads_bank;?></b></td>
                </tr>
<?php	} ?>
			</table>
        </td>
        <td style="vertical-align:top; padding:10px">
        	<table style="float:right">
            	<tr><td><a href="javascript: window.close()">Cancel &amp; Close</a></td></tr>
            </table>
         </td>
    </tr>
</table>

<table style="width:99%; border-spacing:1px; margin-top:15px">
<?php
	if ($filethere == "Y") { ?>
        <tr>
            <td style="text-align:center; color:red; padding-bottom:10px; font-size:larger"><b><?php
            	if     ($type == "B")	echo 'A blank Manual Lender Form ';
             	elseif ($type == "I")	echo 'An Inspection Report ';
           		elseif ($type == "L") 	echo 'A completed Manual Lender Form ';
           		elseif ($type == "M")	echo 'A Special Document ';
           		else 					echo 'A document with this file name ';				
            	?>has already been uploaded.<?php
            	
            	if ($type == "B" && $compthere == "Y") { ?>
            		<br>If you upload a new blank form the completed form will be deleted!<?php
            	} ?></b>
            </td>
        </tr><?php
	} ?>
	<tr><td style="height:24px; color:rgb(#a00000)"><b>Instructions:</b></td></tr>
    <tr>
        <td>
        	<ol><?php
        	
    if 		 ($type == "B") { ?>
    			<li>Verify that the bank's document is a PDF file smaller than 10 meg in size.</li>
    			<li>Enter the lender's name below, along with the total pages in the form.</li><?php

	} elseif ($type == "I") { ?>
			  	<li>Only one Inspection Report can be uploaded for each order.</li>
			  	<li>Be sure that the report has been converted to a PDF file before uploading.</li>
				<li>Enter the number of pages in the Inspection Report where requested.<?php
				
	} elseif ($type == "L") { ?>
		    	<li>Print a hardcopy of the form uploaded by the customer.</li>
				<li>Fill in the information requested on the form.</li>
				<li>Using the smallest resolution/file size available, scan the completed form to create a PDF file.</li><?php
				
	} elseif ($type == "M") { ?>
				<li>Only one Special Document can be uploaded for each order and it must be a PDF.</li>
			  	<li>If multiple documents are needed, combine them into a single PDF document.</li>
			  	<li>Below, enter a name and a brief description of the document, and the number of pages.</li><?php
	} 
	
	if ($filethere == "N") { ?>
		    	<li>Click the &quot;Browse...&quot; button to locate and select your file.</li>
				<li>Click the &quot;Upload New Document&quot; button to upload the form <?php
					if ($type == "B") { 
						?>and have it available to be completed.<?php
					} else { 
						?>for automatic inclusion with the order.<?php 
					} ?></li><?php
		if ($type == "B" && $compthere == "Y") { ?>
				<li><b><u>The form you have already completed and uploaded will be deleted when you replace the blank form</u>.</b></li><?php
		}
	} else { ?>
		    	<li>If replacing the document, click the &quot;Browse...&quot; button to locate the new file.</li>
    			<li>Click the &quot;Replace Old Document&quot; button to upload the new form.</li><?php
		if ($type != "L") { ?>
        		<li>Click the &quot;Save Changes&quot; button to just save changes to the name, description or pages but <u>not</u> 
				upload a new document.</li><?php
		}
	} ?>
                
		  </ol>
        </td>
    </tr>
</table>

<table id="inpTable" style="margin-top:20px">
    <tr><td colspan="2" style="height:24px; color:rgb(#a00000)"><b>Required Information:</b></td></tr>
    <tr id="nameRow">  
        <td id="nameTitleCol" style="height:24px; padding-left:10px; padding-right:3px">Document Name/Title:</td>
        <td>
        	<span id="nameSpan"><?php echo $docname;?></span>
        	<input type="text" name="docname" id="docname" size="20" 
            	onchange="ChangedText('docname')" value="<?php echo $docname;?>" />
        </td>
    </tr>
    <tr id="descRow">  
        <td style="height:24px; padding-left:10px">Brief Description:&nbsp;&nbsp;</td>
        <td>
        	<span id="descSpan"><?php echo $docdesc;?></span>
        	<input type="text" name="docdesc" id="docdesc" size="72" 
            	onchange="ChangedText('docdesc')" value="<?php echo $docdesc;?>" />
        </td>
    </tr>
    <tr id="pagesRow">
        <td style="height:24px; padding-left:10px">Number of Pages:&nbsp;&nbsp;</td>
        <td>
        	<span id="pagesSpan"><?php echo $docpages;?></span>
        	<input type="text" name="docpages" id="docpages" size="2" 
            	onchange="CheckFields()" value="<?php echo $docpages;?>" />
        </td>
    </tr>
</table>

<table style="margin-top:20px">
    <tr>
    	<td class="adiblue" style="padding-bottom:5px"><b>File to Upload:</b>
    	</td>
    </tr>   
	<tr id="limitmsg">
    	<td style="padding-bottom:5px; padding-left:10px; font-size:smaller"><b>
			There is a 20 megabyte limit on uploaded documents.&nbsp;Verify size when selecting file.</b>
    	</td>
    </tr>   
    <tr>
    	<td style="height:24px; padding-left:10px">
        	<input type="file" name="newFile" id="newFile" size="80" 
            	accept="application/pdf" onchange="CheckFields()" />
        </td>
    </tr>
</table> 

<table id="oldbuttons" style="width:99%; margin-top:20px; margin-bottom:40px">
    <tr><?php
	if ($filethere == "N") { ?>
        <td style="width:50%; text-align:center">
            <input type="button" name="cmdUpload" id="cmdUpload" value="Upload New Document" 
            	onclick="UploadForm()" />
        </td>
        <td style="width:50%; text-align:center">
            <input type="button" name="cmdCancel" id="cmdCancel" value="Cancel &amp; Close" 
            	onclick="javascript: window.close()" />
        </td><?php
		
	} else { ?>
        <td style="width:33%; text-align:center">
            <input type="button" name="cmdUpload" id="cmdUpload" value="Replace Old Document" 
            	onclick="UploadForm()" />
        </td>
         <td style="width:33%; text-align:center">
            <input type="button" name="cmdSave" id="cmdSave" value="Save Changes" 
            	onclick="SubmitIt('save')" />
        </td>
       <td style="width:33%; text-align:center">
            <input type="button" name="cmdCancel" id="cmdCancel" value="Cancel &amp; Close" 
            	onclick="javascript: window.close()" />
       </td><?php
	} ?>
    </tr>
</table>
	
</form>

<script type="text/javascript">
	
	var actn = "<?php echo $action;?>";
	if (actn == "close") {
		self.opener.document.location = self.opener.document.location;
		window.close();
	}
	
	CheckFields();
	
	var typ = "<?php echo $type;?>";
	if (typ == "B") {
		document.getElementById("nameSpan").style.display = "none";
		document.getElementById("docdesc").style.display = "none";
		document.getElementById("pagesSpan").style.display = "none";
		document.getElementById("nameTitleCol").innerHTML = "Institution Name:";
	
	} else if (typ == "I") {
		document.getElementById("docname").style.display = "none";
		document.getElementById("docdesc").style.display = "none";
		document.getElementById("pagesSpan").style.display = "none";
//		document.getElementById("limitmsg").style.display = "none";
		document.getElementById("nameTitleCol").innerHTML = "Document Type:";
		
	} else if (typ == "L") {
		document.getElementById("docname").style.display = "none";
		document.getElementById("docdesc").style.display = "none";
		document.getElementById("docpages").style.display = "none";
		document.getElementById("nameTitleCol").innerHTML = "Institution Name:";
		
	} else {
		document.getElementById("nameSpan").style.display = "none";
		document.getElementById("descSpan").style.display = "none";
		document.getElementById("pagesSpan").style.display = "none";
	}
	
	document.getElementById("action").value = '';	
	
</script>
   
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
