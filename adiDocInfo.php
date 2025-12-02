<?php
include_once("adiInclude.php");
SessionSet(false, "adiDocInfo");
/*
	2025-07-11
		Increased max upload size to 128 meg
*/

// Navigation
PagePut("adiDocInfo.php");

$ut = $_SESSION['sn_user_type'];
$un = $_SESSION['sn_user_name'];

if (!$_SESSION['sn_can_docs'] == "Y") die("<br>You are not authorized to edit documents."
	. '<br><br><a href="adiMain.php">Main Menu</a>');

// Set variable defaults.
$err 	= '';
$msg 	= '';
$lnk 	= '';
$uploaded 	= 'N';			// a document was uploaded successfully
$updated	= 'N';			// existing data was updated.
$newdoc		= 'N';
$newrec		= 'N';
$filelink   = '';
$filename	= '';			// if blank, no new file uploaded.
$camname	= '';
$doc_interval = 0;

// to prevent php errors when closing page.
$doc_file 	= '';
$cam_doc_upload_limit = 0;
$doc_id		= -1;

$action	= NullPost('action');
$saved 	= NullPost('saved', 'Y');

// build Intervals array
$aryIntervals = array(0 => "n/a");
for ($i = 1;$i < 13; $i++) {
	$aryIntervals[$i] = '' . $i;
}
$aryIntervals[24] = "24";
$aryIntervals[36] = "36";
	
if (isset($_GET['id'])) {
	$doc_id = $_GET['id'];
	$tst = "From GET: " . $doc_id;
//	echo $tst;
} elseif (isset($_POST['doc_id'])) {
	$doc_id = $_POST['doc_id'];
	$tst = "From POST: " . $doc_id;
//	echo $tst;
} elseif (isset($_SESSION['sn_doc'])) {
	$doc_id = $_SESSION['sn_doc'];
	$tst = "From SESSION: " . $doc_id;
//	echo $tst;
} else {
	$err = "No doc id available.  Cannot continue.";
	$tst = '';
}

if ($err == '' && $doc_id == 0) {
	$err = $tst . ' Invalid document ID provided.  Cannot continue.';
	die($err);
} else {
	$_SESSION['sn_doc'] = $doc_id;
}

// newlist will be passed if automatically loading Multiple Owners List on CA3
if (isset($_GET['newlist'])) {
	$newlist = $_GET['newlist'];
	$_SESSION['sn_docs_cam'] = $_SESSION['sn_assn_cam'];
	$_SESSION['sn_docs_ca'] = $_SESSION['sn_assn'];
} else {
	$newlist = '';
}
 
$conn = ConnectDB();

if ($err == '') {
	if (isset($_GET['id']) && $doc_id == -1) {
//echo 'Loading for new doc.';		
		// a new record is being added
		// verify session vars
		if (!isset($_SESSION['sn_docs_cam']) || !$_SESSION['sn_docs_cam'] > 0
		|| !isset($_SESSION['sn_docs_ca'])  || !$_SESSION['sn_docs_ca'] > 0) {
			$err = 'Cannot add document without valid session info.';
			
		} else {
			// load new record defaults
			$newrec 		= "Y";
			$doc_cam 		= $_SESSION['sn_docs_cam'];
			$doc_ca 		= $_SESSION['sn_docs_ca'];
			$doc_group 		= "-";
			$doc_type 		= "(Select)";
			$doc_name 		= "(Select)";
			$doc_desc 		= "";
			$doc_pages 		= 0;
			$doc_file 		= "";
			$doc_include 	= "|D|L|";
			$doc_added 		= "";
			$doc_uploaded 	= "";
			$doc_review		= "Y";
			$doc_review_date= "";
			$doc_individual = "N";
			$doc_price 		= "0";
			$doc_expires	= "";
			$saved 			= "N";
			
			if ($newlist > '') {
				$doc_group 		= "X";
				$doc_type 		= "Rosters";
				if ($newlist == "multiowners") {
					$doc_name 		= "Multiple Unit Owners";
					$doc_desc 		= "List of persons/entities owning more than one home/unit.";
					$doc_review 	= "Y";
					$doc_review_date = date('Y-m-d', strtotime(date('Y-m-d', time()) . " + 1 months"));
				} elseif ($newlist == "liveworks") {
					$doc_name 		= "Live-Work Units";
					$doc_desc 		= "List of live-work units.";
					$doc_review 	= "N";
					$doc_review_date = "";
				}
				$doc_added 		= date("Y-m-d H:i:s", time());
			}
		}
		
	} elseif (isset($_POST['action'])) {
//echo 'Loading from POST';	
		// load from form
		$doc_cam 		= $_POST['doc_cam'];
		$doc_ca 		= $_POST['doc_ca'];
		$doc_group 		= NullPost('doc_group', '-');
		$doc_type 		= NullPost('doc_type', '(Select)');
		$doc_name 		= NullPost('doc_name', '(Select)');
		$doc_desc 		= NullPost('doc_desc');
		$doc_pages 		= $_POST['doc_pages'];
		$doc_file 		= $_POST['doc_file'];
		$doc_include	= NullPost('doc_include', "|D|L|");
		$doc_added 		= $_POST['doc_added'];
		$doc_uploaded 	= $_POST['doc_uploaded'];
		$doc_review		= $_POST['doc_review'];
		$doc_review_date= $_POST['doc_review_date'];
		$doc_expires	= $_POST['doc_expires'];
		$doc_interval 	= $_POST['doc_interval'];
		if (isset($_POST['ckSell']))
			$doc_individual = 'Y';
		else
			$doc_individual = 'N';
		$doc_price 		= $_POST['doc_price'];
		
	} elseif ($doc_id > 0) {
//echo 'Loading from table: doc_id:' . $doc_id;
		// read from file
		$sql = 'SELECT * FROM documents WHERE doc_id = ' . $doc_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Could not retrieve document information.  Please try again later.<br>" 
			. "If the problem persists, please contact Tech Support with this message:<br>"
			. "&nbsp;&nbsp;" . mysqli_error($conn) . '<br>' . $sql;
		
		} elseif (mysqli_num_rows($qry) == 0) {
			$err = "No record found for document ID " . $doc_id . ".  Cannot continue.";
			
		} else {
			// Get the data.
			$row = mysqli_fetch_assoc($qry);
			$row = ReadPrep($row);
			extract($row);
			mysqli_free_result($qry);
			$saved = 'Y';
		}
	} else {
//		echo 'no load';
	}
}
	
// $aryProducts contains the list of POSSIBLE report types to include the document.
// $doc_include contains a bar-delimited list of the selected report types.

$aryProducts = array();

if ($err == '' && $doc_cam > 0) {
	// Get the cam info.
	$sql = "SELECT cam_code, cam_name, cam_alias, cam_doc_warning_days, cam_doc_upload_limit "
		.	"FROM cam WHERE cam_id = " . $doc_cam;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$cam_doc_upload_limit = 0;			
		$err = "Could not retrieve client info.  Please try again later.<br>" 
		. "Error was: " . mysqli_error($conn) . "<br>SQL was:  " . $sql;
		$action = "";
		
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		$camname = HTMLPrep($cam_alias);
	
		// Build the default include list ($aryProducts). This determines which checkboxes are shown.
		$sql = "SELECT DISTINCT prod_type, prod_update_offer "
			 . "FROM products "
			 . "WHERE prod_cam = " . $doc_cam
			 . " AND NOT prod_avail_to = 'No One'";
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Could not retrieve product list.  Please try again later.<br>" 
				. "Error was: " . mysqli_error($conn) . "<br>SQL was:  " . $sql;
			$action = '';
		} else {
			// Get the data.
			while ($row = mysqli_fetch_row($qry)) {
				$aryProducts[] = $row[0];
				if ($row[1] == "Y") $aryProducts[] = "Updated " . $row[0];
			}
			mysqli_free_result($qry);
		}
	}
	
} else {
	$doc_cam = -1;
	$cam_code = '';
	$cam_name = '';
	$cam_upload_limit = 0;
	$cam_doc_warning_days = 0;
	$camname = '';
}

if ($err == '' && $doc_ca > 0) {
	// Get the assn info.
	$sql = "SELECT ca_name FROM ca1 WHERE ca_id = " . $doc_ca;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve association info.  Please try again later.<br>" 
		. "Error was: " . mysqli_error($conn) . "<br>SQL was:  " . $sql;
		$action = "";
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		$assnname = HTMLPrep($ca_name);
	}
} else {
	$ca_name = '';
	$doc_ca = -1;
	$assnname = '';
}
	
// Make corrections to input.

if ($err == '' && $doc_name != "(Select)" && $doc_desc == '') {
	// Look up default description.
	$sql = "SELECT newdoc_desc FROM lu_document_info "
	     . 'WHERE newdoc_group = "' . $doc_group 
		 . '" AND newdoc_type = "' . $doc_type 
		 . '" AND newdoc_name = "' . $doc_name . '"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		// ignore error
	} else {
		$row = mysqli_fetch_row($qry);
		$doc_desc = $row[0];
	}
}

if ($err == '') {
	
	if (!$doc_price > '') $doc_price = 0;
	
	// Clear invalid dates.
	if (!GoodDate($doc_uploaded)) 		$doc_uploaded = '';
	if (!GoodDate($doc_review_date))	$doc_review_date = '';
	
	// Get file size. (Also determines if file exists.)
	if ($cam_code > '' && $doc_ca > 0 && $doc_file > '') {
		$path = BuildDocsPath($cam_code, $doc_ca) . "\\" . $doc_file;
		if (is_file($path)) {
			$doc_size = filesize($path);
		} else {
			$doc_size = 0;
		}
		clearstatcache(true);
	} else {
		$doc_size = 0;
	}
}

if ($action == "upload" && $err == '') {
	// Validate
	if ($_FILES["newFile"]["error"] > 0) {
		$msg = "File error: " . $_FILES["newFile"]["error"] . ":\\n  ";
		switch($_FILES["newFile"]["error"]) {
			case 1: $msg .= "upload_max_filesize exceeded";		break;
			case 2: $msg .= "MAX_FILE_SIZE exceeded";			break;
			case 3:	$msg .= "Incomplete file.";					break;
			case 4: $msg .= "No file.";							break;
			case 5: $msg .= "(Invalid error code.)";			break;
			case 6: $msg .= "Missing temporary folder.";		break;
			case 7: $msg .= "Could not write file to disk.";	break;
			case 8: $msg .= "Extension error. (Check phpinfo.)"; break;
			default: $msg .= "(Unknown reason.)";				break;
		}
	  
	} else {
		$filename = $_FILES["newFile"]["name"];
		$filetype = $_FILES["newFile"]["type"];
		$filesize = $_FILES["newFile"]["size"];
		$filetemp = $_FILES["newFile"]["tmp_name"];
		$filemax  = 128000000;  // limit is stored as meg in php.ini.
		$filepath = BuildDocsPath($cam_code, $doc_ca);	// this adds the "cadocs"
		  
		if ($doc_size > 0 && $doc_file > '') {
			// this is a replace
			$fileold  = $filepath . "\\" . $doc_file;
		} else {
			// this is a new upload
			$fileold  = "";
		}
		
		clearstatcache(true);
		if ($filetype != "application/pdf" &&
			$filetype != "application/excel" &&
			$filetype != "application/vnd.ms-excel" &&
			$filetype != "application/x-excel" &&
			$filetype != "application/x-msexcel" &&
			$filetype != "application/x-download" &&
			$filetype != "application/msword" &&
			$filetype != "application/plain" &&
			$filetype != "text/plain" &&
			$filetype != "image/jpeg" &&
			$filetype != "image/pjpeg" &&
			$filetype != "image/plain" &&
			$filetype != "image/tiff" &&
			$filetype != "image/x-tiff") {
			
			$tst = substr($filetype, 0, 45);
			if ($tst != "application/vnd.openxmlformats-officedocument") {
				$msg .= "The file type you are uploading (" . $filetype . ") is not accepted.\\n"
					  . "Please convert to .pdf and try again.\\n";
			}
		}
	
		if ($filesize > $filemax) {
			$msg .= "The file you are trying to upload is too large.\\n"
				  . "Please re-scan at a lower resolution and try again.\\n";
		}
		
		$filename = CleanFileName($filename);
		
		if (strlen($filename) == 0) {
			$msg .= "The name of the file you are uploading is not compatible with our server.\\n"
			. "Please remove any special characters from the file name and try again.\\n";
		}
			
		if ($msg == '') {
			$newfullpath = $filepath . "\\" . $filename;
			 
			if ($fileold > '') {
				// The file is being replaced.  Delete the old one.
				if (file_exists($fileold)) {
					if (!unlink($fileold)) {
						$msg .= "Unable to delete old file.  Please contact Tech Support.\\n";
					}
				}
			} else {
				// Does the new file already exist on the server?
				if (file_exists($newfullpath)) {
					// query to see if a file with that name is in the documents table for this
					//	association.  If not, delete it from the server. If it does, and it is 
					//  not for this doc_id, show a warning and abort.  If it IS for this doc_id,
					//  delete it and continue with the upload.
					$sql2 = "SELECT doc_id FROM documents "
						.	'WHERE doc_file = "' . $filename . '"'
						.	' AND doc_ca = ' . $doc_ca;
					$qry2 = mysqli_query($conn, $sql2);
					if (!$qry2) {
						trigger_error("Failed when checking for duplicate doc name:\n"
							. "  Error: " . $mysqli_error($conn) . "\n"
							. "  SQL: " . $sql2 . "\n");
						$msg .= "We could not validate that the file name you selected is not a "
							. "duplicate file.  Please contact Tech Support for assistance.\\n";
					} else {
						$recs = mysqli_num_rows($qry2);
						if ($recs == 0) {
							// no matching record
							if (!unlink($newfullpath)) {
								$msg .= "There is an old document for this association with "
									.	"the same name and we could not delete it.  Please email "
									.	"Tech Support for assistance. Be sure to attach the "
									.	"file you need to upload and to provide the "
									.	"association name/ID.\\n\\n";
								trigger_error("The file name " . $newfullpath . " was found "
									. "when there was no matching documents record and "
									. "deleting it failed. The doc_id was " . $doc_id);
							}
						} elseif ($recs == 1) {		
							$del_rec = mysqli_fetch_row($qry2);
							if ($del_rec[0] == $doc_id) {
								if (!unlink($newfullpath)) {
									$msg .= "We could not delete this document's old file so "
										. 	"that the new one could be copied. Please email Tech "
										.	"Support for assistance. Be sure to attach the "
										.	"file you need to upload and to provide the "
										.	"association name/ID.\\n";
									trigger_error("Could not delete file " . $newfullpath 
										. " so that the replacement file could be copied.");
								}
								clearstatcache();
							} else {
								// file name used by a different document.
/*								
								trigger_error("Attempted upload of " . $newfullpath 
									. " failed because a different doc_id (" . $doc_id
									. ") used a file of the same name.");
*/									
								$msg .= "The file name you are uploading is being used by another "
									. "document for this association. Please make sure that you "
									. "selected the correct file.\\n"
									. "It may be that, instead of creating a new document record, you need "
									. "to update an existing one. Please check for that.\\n"
									. "If not, and you are sure of the file name, you will need to "
									. "rename the new file on your computer or delete the other document "
									. "record before this document will upload.\\n";
							}
						} else {
							// more than one record returned.
							trigger_error("Attempted upload of " . $newfullpath 
								. " failed because multiple doc_ids used a file of the same "
								. "name.");
							$msg .= "The file name you are uploading is being used by another "
								. "document for this association. Please make sure that you "
								. "selected the correct file.\\n"
								. "If so, you will need to rename the new file on your computer "
								. "or delete the other document before the new "
								. "file will upload.\\n";
						}
						
						mysqli_free_result($qry2);
						
					} // end of good query
				}
			}
			clearstatcache(true);
		}
		
		if ($msg == '') {
			// See if folder exists.  If not, create it.
			if (!file_exists($filepath)) {
				if (!mkdir($filepath, 0777, true)) {
					$msg .= "Unable to create cadocs folder for this association. "
						. "Please contact Tech Support for assistance.\\n";
				}
			}
		}
		
		if ($msg == '') {
			
			if (move_uploaded_file($filetemp, $newfullpath)) {
				$uploaded = "Y";
				$doc_uploaded = date('Y-m-d H:i:s', time());
				if (!GoodDate($doc_added)) $doc_added = $doc_uploaded;
				$doc_file = $filename;
				$doc_size = $filesize;
				$doc_pages = PDFPageCount($newfullpath);
				$action = 'save';
			} else {
				$msg .= "Unable to save uploaded file.  Please contact Tech Support.\\n";
				trigger_error("move_uploaded_file failed for temp file "
					. $filetemp . " being moved to " . $newfullpath);
			}
		}
		clearstatcache(true);
	}
}

if ($action == "save" && $err == '' && $msg == '')	{	// Add/Save the record.
	if ($doc_id == -1) {						
		// This is a new record.
		$sql = 'INSERT INTO `documents` ( '
			. 'doc_cam, doc_ca, doc_group, doc_type, doc_name, doc_desc, doc_pages, doc_file, '
			. 'doc_include, doc_added, doc_uploaded, doc_review, doc_review_date, doc_expires, '
			. 'doc_individual, doc_price ) '
			. 'VALUES ( '
			. $doc_cam . ', '
			. $doc_ca . ', '
			. '"' . $doc_group . '", '
			. '"' . $doc_type . '", '
			. '"' . $doc_name . '", '
			. '"' . SavePrep($doc_desc, false) . '", '
			. '"' . $doc_pages . '", '
			. '"' . $doc_file . '", '
			. '"' . $doc_include . '", '
			. "'" . date('Y-m-d H:i:s', time()) . "', "
			. "'" . date('Y-m-d H:i:s', time()) . "', "
			. "'" . $doc_review . "', ";
		
		if (GoodDate($doc_review_date))		$sql .= "'" . date('Y-m-d H:i:s', strtotime($doc_review_date)) . "', ";
		else 							$sql .= "NULL, ";
		if (GoodDate($doc_expires))		$sql .= "'" . date('Y-m-d H:i:s', strtotime($doc_expires)) . "', ";
		else 							$sql .= "NULL, ";
		
		$sql .=  ''
			. '"' . $doc_individual . '", '
			. $doc_price . " )";

		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "We could not insert the new document record. Please try again.<br>"
				. "If the error persists, contact Tech Support.";
			trigger_error("Failed to insert new documents record:\n  Error: "
				. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
			$action = '';
		} else {
			$saved 	= 'Y';
			$doc_id = mysqli_insert_id($conn);
			$_SESSION['sn_doc'] = $doc_id;
		}

	} else {		// Update an existing record.
		/* NOTE:  	doc_id, doc_cam & doc_ca are not overwritten after record is originally saved.
					doc_file is not user editable.  It is loaded by browse/save process.
					doc_individual and doc_price are not being used at this time.
		*/
		$sql = 'UPDATE `documents` SET '						
		  . 'doc_group = "' 	. $doc_group . '", '
		  . 'doc_type = "' 		. $doc_type . '", '
		  . 'doc_name = "' 		. $doc_name . '", '
		  . 'doc_desc = "' 		. SavePrep($doc_desc, false) . '", '
		  . 'doc_pages = "' 	. $doc_pages . '", '
		  . 'doc_file = "' 		. $doc_file . '", '	
		  . 'doc_include = "' 	. $doc_include . '", '
		  . 'doc_review = "'	. $doc_review . '", '
		  . "doc_uploaded = ";
		  
		if (GoodDate($doc_uploaded))	$sql .= "'" . date('Y-m-d H:i:s', strtotime($doc_uploaded)) . "', ";
		else 							$sql .= "NULL, ";
		$sql .= 'doc_review_date = ';
		if (GoodDate($doc_review_date)) $sql .= "'" . date('Y-m-d', strtotime($doc_review_date)) . "', ";
		else 							$sql .= "NULL, ";
		$sql .= 'doc_expires = ';
		if (GoodDate($doc_expires))  	$sql .= "'" . date('Y-m-d', strtotime($doc_expires)) . "', ";
		else 							$sql .= "NULL, ";
		  
		$sql.= ''
			. 'doc_price = ' 		. $doc_price . ' '
			. ' WHERE doc_id = ' 	. $doc_id;
		
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Could not update document data.  Please try again later.<br>"
				. "If the error persists, contact Tech Support.";
			trigger_error("Update of documents table failed:\n  Error: " 
				. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
			$action = "";
		} else {
			$saved = 'Y';
			$updated = 'Y';
		}		
	} // end of else update	
} // end of test of cmdSave

if ($err == '' && $action == "delete") {	
	// This action is confirmed using javascript.  See code below.
	// Delete the document file from the server.
	if ($cam_code > '' && $doc_ca > 0 && $doc_file > '') {
		// BuildDocsPath intentionally uses "\\" vs "/". 
		$fileold  = BuildDocsPath($cam_code, $doc_ca) . "\\" . $doc_file;
		if (file_exists($fileold)) {
			clearstatcache(true);
			if (!unlink($fileold)) {
				$err = "We were unable to remove the old document fiel. Please advise "
					.	"Tech Support of the association and the document you were "
					.	"attempting to delete.";
				clearstatcache(true);
			}
		}
	} // end of good cam code, ca, and file name.
	
	// Drop the record from the database.
	if ($err == '' && $doc_id > 0) {
		$sql = "DELETE FROM documents WHERE doc_id = " . $doc_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Could not delete document record.  Contact Tech Support and "
				. "advise them of time this error occurred, "
				. date('Y-m-d H:i:s', time()) . " Eastern Time.";
			trigger_error("Failed to delete document record:\n  Error: " 
				. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		} else {
			$action = "cancel";
		}
	}
} // end of action delete

if ($err == '' && $cam_code > '' && $doc_ca > 0 && $doc_file > '') {
	$Path1 = $siteroot . "/clients/" . $cam_code . "/" . $doc_ca . "/cadocs/" . $doc_file;
	$Path2 = "../clients/" . $cam_code . "/" . $doc_ca . "/cadocs/" . $doc_file;
	
	if (is_file($Path1)) {
		$doc_size = filesize($Path1);
		$filelink = $Path2;
	} else {
		$doc_size = 0;
		$filelink = '';
	}
	clearstatcache(true);
} else {
	$doc_size = 0;
	$filelink = '';
}

if ($action != "cancel" && $action != "replace" && $action != "upload" 
&& $doc_file > '' && $doc_pages == 0) {
	$saved = "N";
}

// NOTE! Public Users should never be on this page.
if ($ut == "Public User") {
	$msg = "You are not authorized to view this page.";
	$action = "main";
}

if ($action == "main") {
	$action = "goto";
	$lnk = "adiMain.php";
}

if ($action == "cancel") {
	$action = "goto";
	$lnk = PagePop();
}

mysqli_close($conn);

$upt = $_SESSION['sn_can_edit'];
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

<title>Document Information</title>

<script src="adiInclude.js"></script>
<script src="calendar_db.js"></script>
<link rel="stylesheet" href="calendar.css">

<script type="text/javascript">
<!--hide

var msg = "<?php echo $msg;?>";
var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
if (msg > '') alert(msg);

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function AskCancel()
{
	var saved = document.getElementById("saved").value;	
	var id = document.getElementById('doc_id').value;
	if (saved == 'N') {
		if (id == -1) {
			if (confirm("Click OK to abort adding this document or Cancel to return to the form.")) SubmitIt('cancel');
		} else {
			if (confirm("Click OK to abandon your changes or Cancel to return to the form.")) SubmitIt('cancel');
		}
	} else SubmitIt('cancel');
}

function Changed()
{
	document.getElementById("saved").value = 'N';
	document.getElementById("cmdCancel").value = "Cancel";
	document.getElementById("cmdSave").disabled = false;
	HighlightBlankControls(document.adiDocInfo);
	if (document.getElementById('doc_review_date').style.backgroundColor == "yellow") {
		document.getElementById('doc_review_date').style.backgroundColor = "lightblue";
	}
	if (document.getElementById('doc_group').disabled) {
		document.getElementById('doc_review_date').style.backgroundColor = "honeydew";
	}	
	var ctl = document.getElementById('doc_pages');
	if (ctl.value == 0) ctl.style.backgroundColor = "yellow";
}

function ChangedCAM()
{
	document.getElementById("doc_ca").value = -1;
	document.getElementById("doc_include").value = '';
	SubmitIt('newcam');
}

function ChangedExpire()
{
	if (!(document.getElementById("ckExpire").checked)) {
		document.getElementById("doc_expires").value = '';
		document.getElementById("doesexpire").style.display = "none";
		document.getElementById("neverexpires").style.display = "";
	} else {
		document.getElementById("doesexpire").style.display = "";
		document.getElementById("neverexpires").style.display = "none";
	}
	Changed();
}
		
function ChangedGroup()
{
	document.getElementById("doc_type").value = "(Select)";
	document.getElementById("doc_name").value = "(Select)";
	ClearIncludes();
	if (!(document.getElementById("ckA") == undefined)) 
		document.getElementById('ckA').checked = false;
	if (!(document.getElementById("ckB") == undefined)) 
		document.getElementById('ckB').checked = false;
	if (!(document.getElementById("ckC") == undefined)) 
		document.getElementById('ckC').checked = true;
	if (!(document.getElementById("ckD") == undefined)) 
		document.getElementById('ckD').checked = true;
	if (!(document.getElementById("ckE") == undefined)) 
		document.getElementById('ckE').checked = false;
	if (!(document.getElementById("ckL") == undefined)) 
		document.getElementById('ckL').checked = true;
	if (!(document.getElementById("ckUD") == undefined)) 
		document.getElementById('ckUD').checked = true;
	if (!(document.getElementById("ckUE") == undefined)) 
		document.getElementById('ckUE').checked = false;
	if (!(document.getElementById("ckUL") == undefined)) 
		document.getElementById('ckUL').checked = true;
	document.getElementById('ckNone').checked = false;
	ChangedInclude();
	var group = document.getElementById('doc_group').value;
	if (group == "F") {
		RadioSet(document.adiDocInfo['doc_review'], "Y");
	} else {
		RadioSet(document.adiDocInfo['doc_review'], "N");
	}
	ChangedReview();
	SubmitIt('');
}

function ChangedInclude()
{
	var tst = false;
	var val = '';
	if (!(document.getElementById("ckA") == undefined) && document.getElementById('ckA').checked == true) {
		tst = true;
		val += '|A';
	}
	if (!(document.getElementById("ckB") == undefined) && document.getElementById('ckB').checked == true) {
		tst = true;
		val += '|B';
	}
	if (!(document.getElementById("ckC") == undefined) && document.getElementById('ckC').checked == true) {
		tst = true;
		val += '|C';
	}
	if (!(document.getElementById("ckD") == undefined) && document.getElementById('ckD').checked == true) {
		tst = true;
		val += '|D';
	}
	if (!(document.getElementById("ckE") == undefined) && document.getElementById('ckE').checked == true) {
		tst = true;
		val += '|E';
	}
	if (!(document.getElementById("ckL") == undefined) && document.getElementById('ckL').checked == true) {
		tst = true;
		val += '|L';
	}
	if (!(document.getElementById("ckX") == undefined) && document.getElementById('ckX').checked == true) {
		tst = true;
		val += '|X';
	}
	if (!(document.getElementById("ckUD") == undefined) && document.getElementById('ckUD').checked == true) {
		tst = true;
		val += '|UD';
	}
	if (!(document.getElementById("ckUE") == undefined) && document.getElementById('ckUE').checked == true) {
		tst = true;
		val += '|UE';
	}
	if (!(document.getElementById("ckUL") == undefined) && document.getElementById('ckUL').checked == true) {
		tst = true;
		val += '|UL';
	}
	if (!(document.getElementById("ckUX") == undefined) && document.getElementById('ckUX').checked == true) {
		tst = true;
		val += '|UX';
	}
	document.getElementById('ckNone').checked = !(tst);
	if (val > '') val += "|";
	else val = "NONE";
	document.getElementById('doc_include').value = val;
	
	Changed();
}

function ChangedName()
{
	Changed();
	SubmitIt('');
}
	
function ChangedReview()
{
	var rev = RadioGet(document.adiDocInfo['doc_review']);
	if (rev == "Y") {
		document.getElementById('review1Row').style.display = "";
		document.getElementById('review2Row').style.display = "";
	} else {
		document.getElementById('doc_interval').value = 0;
		document.getElementById('doc_review_date').value = '';
		document.getElementById('review1Row').style.display = "none";
		document.getElementById('review2Row').style.display = "none";
	}
	Changed();
}

function ChangedReviewDate()
{
	var dte = document.getElementById('doc_review_date').value;
	if (dte > '') {
		var now = new Date();
		var thn = new Date(dte);
		if (thn == "Invalid Date") {
			alert("The date you entered is invalid.  Please try again using 'mm/dd/yyyy' format.");
			document.getElementById('doc_review_date').value = "";
			
		} else if (thn < now) {
			alert("The review date cannot be in the past.");
			document.getElementById('doc_review_date').value = "";
			
		} else {
			var str = thn.toDateString();
			str = str.substr(4);
			str = str.substr(0,6) + "," + str.substr(6);
			if (str.substr(4,1) == "0") str = str.substr(0,4) + str.substr(5);
			document.getElementById('doc_review_date').value = str; 
		}
	}
	Changed();
}

function ChangedReviewInterval()
{
	var interval = document.getElementById('doc_interval').value;
	if (interval > 0) {
		var dte = new Date();
		interval = parseInt(interval + '');
		if (interval == 12) {
			dte.setFullYear(dte.getFullYear() + 1);
		} else if (interval == 24) {
			dte.setFullYear(dte.getFullYear() + 2);
		} else if (interval == 36) {
			dte.setFullYear(dte.getFullYear() + 3);
		} else {
			m = dte.getMonth();
			m = m + interval;
			if (m > 11) {
				dte.setFullYear(dte.getFullYear + 1);
				dte.setMonth(m - 12);
			} else {
				dte.setMonth(m);
			}
		}
		
		var d = dte.getDate();
		if (d > 15) dte.setMonth(dte.getMonth() + 1);
		dte.setDate(1);
		var str = dte.toDateString();
		str = str.substr(4);
		str = str.substr(0,6) + "," + str.substr(6);
		if (str.substr(4,1) == "0") str = str.substr(0,4) + str.substr(5);
		document.getElementById('doc_review_date').value = str; 
		document.getElementById('doc_interval').value = 0;
	}
	Changed();
}

function ChangedSell()
{
	if (document.getElementById("ckSell").checked == true)
		document.getElementById("doc_price").style.display = "block";
	else
		document.getElementById("doc_price").style.display = "none";
	Changed();
}

function ChangedText(ctl)
{
	var txt = ctl.value;
	ctl.value = txt.replace('"', '');
	Changed();
}

function ChangedType()
{
	Changed();
	document.getElementById("doc_name").value = "(Select)";
	SubmitIt('');
}

function ClearIncludes()
{
	if (document.getElementById('ckNone').checked == true) {
	
		if (!(document.getElementById("ckA") == undefined)) document.getElementById('ckA').checked = false;
		if (!(document.getElementById("ckB") == undefined)) document.getElementById('ckB').checked = false;
		if (!(document.getElementById("ckC") == undefined)) document.getElementById('ckC').checked = false;
		if (!(document.getElementById("ckD") == undefined)) document.getElementById('ckD').checked = false;
		if (!(document.getElementById("ckE") == undefined)) document.getElementById('ckE').checked = false;
		if (!(document.getElementById("ckL") == undefined)) document.getElementById('ckL').checked = false;
		if (!(document.getElementById("ckX") == undefined)) document.getElementById('ckX').checked = false;
		if (!(document.getElementById("ckUD") == undefined)) document.getElementById('ckUD').checked = false;
		if (!(document.getElementById("ckUE") == undefined)) document.getElementById('ckUE').checked = false;
		if (!(document.getElementById("ckUL") == undefined)) document.getElementById('ckUL').checked = false;
		document.getElementById('doc_include').value = "NONE";
	}
	Changed();
}

function DeleteDoc()
{
	var txt = "ARE YOU SURE?\n\n" +
			  "If you click OK, this document and all of its information will be \n" +
			  "permanently deleted.  This action cannot be 'undone'.\n" +
			  "Click Cancel to not delete.";
	if (confirm(txt)) SubmitIt('delete');
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	if (actn == "upload" || actn == "save") {
		if (!(ValidateInput())) return false;
	}
	if (!(actn == "upload")) document.getElementById("newFile").value = ''; 
	
	document.getElementById("neverexpires").style.display = "none";
	document.getElementById("doesexpire").style.display = "table-cell";
	EnableAllControls(document.adiDocInfo);
	document.getElementById('action').value = actn;	
	document.adiDocInfo.submit();
}

function UploadDoc()
{
	var name = document.getElementById("doc_name").value;
	var newfile = document.getElementById("newFile").value;
	if (!(newfile > '')) {
		alert("Please browse and select the file to be uploaded.");
	} else if (!(name > '') || name == "(Select)") {
		alert("Please select the name of the document from the list.\n"
			+ "(The document name is different from the file name.)");
	} else {
		Changed();
		SubmitIt('upload');
	}
}

function UploadHelp()
{
	var url = "adiDocUploadHelp.php?max=<?php echo number_format($cam_doc_upload_limit);?>"
//	alert(lnk);
	var opt = "location=0, status=0, toolbar=0, menubar=0, directories=0, width=750, height=650, " +
			  "top=100, left=300, scrollbars=0";
	window.open(url, "help", opt);	
}

function ValidateInput()
{
// Validate input must be done by javascript so that bad is not submitted for upload.
	
	var doc_cam = document.getElementById('doc_cam').value;
	var doc_ca = document.getElementById('doc_ca').value;
	var doc_group = document.getElementById('doc_group').value;
	var doc_type = document.getElementById('doc_type').value;
	var doc_name = document.getElementById('doc_name').value;

	var doc_desc = document.getElementById('doc_desc').value.length;
	var doc_pages = document.getElementById('doc_pages').value;
	var doc_interval = document.getElementById('doc_interval').value;
	var doc_individual = document.getElementById('doc_individual').value;
	var doc_price = document.getElementById("doc_price").value;
	var doc_file = document.getElementById("doc_file").value;
	
	var err = '';
	
	if (doc_cam < 1)
		err = err + " - You must select a Client.\n";
	if (doc_ca < 1)
		err = err + " - You must select an Association.\n";
	if (doc_group == '-' || doc_type == '(Select)' || doc_name == '(Select)') 	
		err = err + " - You must select a Group, Type and Name for this document.\n";
		
	if (doc_desc.length < 10)
		err = err + " - You must enter a Description for this document. (At least 10 characters.)\n";
	if (doc_pages.length == 0) doc_pages = 0;
	if (doc_pages == 0 && doc_file > '')
		err = err + " - Please enter the number of pages in this document.\n";
	if (doc_interval.length == 0)
		err = err + " - Please enter an update interval for this document.\n";
	if (doc_individual == 'Y' && (doc_price.length == 0 || doc_price == 0))
		err = err + " - Please enter a price for this document.\n";
	if (err > '') {
		err = "Please correct the following input problems:\n\n" + err;
		alert(err);
		return false;
	} else {
		return true;
	}
}

function ViewDoc()
{
	var rand = Math.floor((Math.random() * 1000) + 1);
	var url = "<?php echo $filelink;?>" + "?r=" + rand;
	var opt = "location=0, status=0, toolbar=0, menubar=1, directories=0, width=750, height=900, resizable";
	window.open(url, "doc" + rand, opt);
}
</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
</style>

</head>

<body>
<div class="container">

<form enctype="multipart/form-data" name="adiDocInfo" action="adiDocInfo.php" method="post">
<input type="hidden" id="MAX_FILE_SIZE" name="MAX_FILE_SIZE" value="40000000" />

<?php 
	PageHeader("Document Information");
	if ($err > '') { 
		$err .= "<br>CAM: " . $doc_cam . ' CA: ' . $doc_ca . 'User: ' . $un;
		trigger_error(str_replace("<br>", '  ', $err));		
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
		die($err);
	} 
?>

<input type="hidden" name="action" 	id="action" value="<?php echo $action;?>" />
<input type="hidden" name="saved"   id="saved"  value="<?php echo $saved;?>" />
<input type="hidden" name="doc_id" 	id="doc_id" value="<?php echo $doc_id;?>" />
<input type="hidden" name="doc_file" 	id="doc_file" value="<?php echo $doc_file;?>" />
<input type="hidden" name="doc_include" id="doc_include" value="<?php echo $doc_include;?>" />
<input type="hidden" name="doc_added" 	id="doc_added" value="<?php echo $doc_added;?>" />
<input type="hidden" name="doc_uploaded" id="doc_uploaded" value="<?php echo $doc_uploaded;?>" />
<input type="hidden" name="doc_individual" id="doc_individual" value="<?php echo $doc_individual;?>" />
<input type="hidden" name="newdoc" id="newdoc" value="<?php echo $newdoc;?>" />

<a id="top"></a>

<table style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px; margin-top:10px">
    <tr>
    	<td>
        	<table style="border-style: none; border-spacing: 0px; padding: 0px">
                <tr id="camRow"><?php 
                if ($doc_cam > 0) {	?>
                    <td colspan="2" class="bigblue">
                        <?php echo $camname;?>
                        <input type="hidden" name="doc_cam" id="doc_cam" value="<?php echo $doc_cam;?>" />
                    </td><?php
                        
                } else { ?>
                    <td style="height: 25px">Client</td>
                    <td>
                        <select name="doc_cam" id="doc_cam" onchange="javascript: ChangedCAM()" >
                    <?php if ($doc_cam == -1) {  ?>
                            <option value="-1" selected="selected">(Select)</option>
                    <?php }
                            $mySQL = "SELECT cam_id, cam_name FROM cam "
                                    .'WHERE cam_active = "Y" ORDER BY cam_name ASC';
                            OptionsFromQuery($mySQL, 0, 1, $doc_cam, 2);	?>
                        </select>
                    </td>
            <?php	}	?>
                </tr>
                
                <tr id="assnRow"><?php	
                if ($doc_ca > 0) {	?>
                    <td colspan="2" style="height: 30px">
                        <span class="bigblack"><?php echo $ca_name;?></span>
                        <input type="hidden" name="doc_ca" id="doc_ca" value="<?php echo $doc_ca;?>" />
                    </td><?php
                        
                } else { ?>
                    <td style="height: 25px">Assn.</td>
                    <td colspan="2">
                        <select name="doc_ca" id="doc_ca" onchange="SubmitIt('')" >
                    <?php if ($doc_ca == -1) {  ?>
                            <option value="-1" selected="selected">(Select)</option>
                    <?php }	
                            $mySQL = "SELECT ca_id, ca_alias "
                                   . "FROM ca1 WHERE ca_cam = " . $doc_cam 
                                   . ' AND ca_active = "Y" ORDER BY ca_alias ASC';
                            OptionsFromQuery($mySQL, 0, 1, $doc_ca);	?>
                        </select>
                    </td><?php	
                }	?>
        		</tr>
            </table>
        </td>
        <td style="vertical-align: top">
        	<table style="float:right">
    			<tr><td style="text-align: left"><a href="javascript: SubmitIt('cancel')">Back</a></td></tr>
        		<tr><td style="text-align: left"><a href="javascript: SubmitIt('main')">Main Menu</a></td></tr>
				<tr>
                	<td style="text-align: left"><span style="font-size: small; color: #666666"><?php 
						echo $doc_id . "/" . $doc_cam . "/" . $doc_ca; ?></span>
                    </td>
                </tr>
            </table>
        </td>
	</tr>
</table>

<?php
	if($err > '') {	
		if ($saved == 'N') { ?>
            <p style="error">Please correct the following input problems:</p>
            <ul style="error">
<?php		echo $err; ?>
			</ul>
<?php	} else echo $err;  
		$saved = 'N';          
	} else {
		if ($doc_id == -1) { ?>
			<p align="center">Please complete the information below and click 'Save'.&nbsp;&nbsp;After saving, the file upload fields will be available.<br>Entering the number of pages is not required until the document has been uploaded.</p>
<?php
		}
	}
?>
<table style="border-style: none; border-spacing: 0px; padding: 0px">
     <tr>
    	<td style="vertical-align:top; width: 100px; height: 50px">Classification</td>
    	<td style="text-align:center; vertical-align:top">
    		<span style="float:left; padding-right:25px">Group&nbsp;
			<select name="doc_group" id="doc_group" onchange="ChangedGroup()" >
            <?php if ($doc_group == '-') echo '<option value="-" selected="selected">(Select)</option>';
			$sql = "SELECT lu_value, lu_text FROM lu_document_groups "
				.	"WHERE list_order > 9 "
				.	"ORDER BY list_order";
			OptionsFromQuery($sql, 0, 1, $doc_group);?>
            </select></span>
        	
            Type&nbsp;
			<select name="doc_type" id="doc_type" onchange="ChangedType()" >
            <?php if ($doc_type == '(Select)') echo '<option value="(Select)" selected="selected">(Select)</option>';
			$sql = "SELECT DISTINCT newdoc_type FROM lu_document_info "
				.  "WHERE newdoc_group = '" . $doc_group . "' ORDER BY newdoc_type";
			OptionsFromQuery($sql, 0, 0, $doc_type);?>
            </select>

			<span style="float:right; padding-left:25px">Name&nbsp;
			<select name="doc_name" id="doc_name" onchange="ChangedName()" >
            <?php if ($doc_name == "(Select)") echo '<option value="(Select)" selected="selected">(Select)</option>';
			$sql = "SELECT DISTINCT newdoc_name FROM lu_document_info "
				.  "WHERE newdoc_group = '" . $doc_group . "' AND newdoc_type = '" . $doc_type . "' "
				.  "ORDER BY newdoc_name";
			OptionsFromQuery($sql, 0, 0, $doc_name);?>
            </select></span>
		</td>
    </tr>
    
    <tr>
    	<td style="vertical-align: top">Description&nbsp;</td>
        <td style="vertical-align:top">
        	<?php TextAreaCreate("doc_desc", $doc_desc, 80);?>
    	</td>
    </tr>
    <tr>
    	<td style="vertical-align: top"># of Pages</td>
        <td style="vertical-align:top">
			<input type="text" name="doc_pages" id="doc_pages" size="2" 
			  style="text-align:center" value="<?php echo $doc_pages;?>" 
			  onchange="Changed()" />
		</td>
	</tr>
    <tr><td colspan="2" style="height: 15px"></td></tr>
    
    <tr id="fileinfo" style="vertical-align: middle">
    	<td>File Name</td>
        <td colspan="2"><?php 
        	if ($doc_file > '') echo $doc_file; 
        	else echo '<span style="color:red"><b>(Never Uploaded)</b></span>';?>
        	
        	<span style="padding-left:35px">Size&nbsp;<?php echo number_format($doc_size/1024, 1) . " kb";?></span>
        	<span style="padding-left:35px"><?php
			if ($doc_size > 0) { ?>
				<a href="javascript: ViewDoc()">View Document</a><?php
			} elseif ($doc_id > 0) { ?>
				<span style="color: #FF0000"><b>Missing document!</b></span><?php
			} ?></span>
		</td>
    </tr>
    <tr><td colspan="2" style="height: 15px"></td></tr>

<?php	
if ($doc_id > 0) {	?>    
    <tr id="datesRow">
    	<td>Dates</td>
        <td>
        	<b>Added:</b>&nbsp;<?php
			if (GoodDate($doc_added)) {
				if (date('H:i', strtotime($doc_added)) != "00:00") $fmt = 'M j, Y g:i a T';
				else $fmt = "M j, Y";
				echo date($fmt, strtotime($doc_added));
			} elseif ($newdoc == "Y") echo '&nbsp;'; 
			  else echo '(Unknown)';?>
              
        	<span style="padding-left:35px"><b>Last Upload:</b>&nbsp;<?php 
			if (GoodDate($doc_uploaded)) {
				if (date('H:i', strtotime($doc_uploaded)) != "00:00") $fmt = 'M j, Y g:i a T';
				else $fmt = "M j, Y";
				echo date($fmt, strtotime($doc_uploaded));
			} elseif ($newdoc == "Y") echo '&nbsp;'; 
			  else echo '(Never)';?>
			</span>
        </td>
    </tr>
    <tr><td colspan="2" style="height: 15px"></td></tr><?php	
} ?>

	<tr id="uploadRow">
    	<td style="height: 25px; vertical-align: top"><?php 
			if ($doc_size == 0) echo "Upload File"; else echo "Replace File";?>
        </td>
        <td style="vertical-align: top; height: 25px;">
        	Browse for the <?php if ($doc_size > 0) echo "replacement "; else echo "new ";
			?>document file, then click <a href="javascript: UploadDoc()">here</a>.            
        	<span style="float:right">
        		<a href="javascript: UploadHelp()">Document Upload Help</a>
        	</span>
		</td>
    </tr>    
	<tr id="uploadRow2">
    	<td>&nbsp;</td>
    	<td colspan="2">
        	<input type="file" name="newFile" id="newFile" size="80" />
        </td>
    </tr>
    <tr><td colspan="2" style="height: 20px"></td></tr>

	<tr id="boxesrow">
    	<td style="vertical-align: top">Include With&nbsp;</td>
        <td colspan="2" style="vertical-align: top">
<?php	$items = count($aryProducts);
		if ($items == 0) {
			echo '<span style="color:red; font-weight:bold">Please select a client.</span>'; 
		} else {
			$items = 0;       
		 	if (array_search("ACCert", $aryProducts) !== false) {
		 		$items++;	?>
	        	<input type="checkbox" name="ckA" id="ckA" onclick="ChangedInclude()" <?php
				if (strpos($doc_include, "|A|") !== false) echo 'checked ';?>/>
	            ACCert&nbsp;&nbsp;
	<?php	}	
		 	if (array_search("Demand", $aryProducts) !== false) {
		 		$items++;	?>
	        	<input type="checkbox" name="ckB" id="ckB" onclick="ChangedInclude()" <?php
				if (strpos($doc_include, "|B|") !== false) echo 'checked ';?>/>
	            Demand&nbsp;&nbsp;
	<?php	}	
			if (array_search("CADocs", $aryProducts) !== false) {
				$items++;	?>
	        	<input type="checkbox" name="ckC" id="ckC" onclick="ChangedInclude()" <?php
				if (strpos($doc_include, "|C|") !== false) echo 'checked ';?>/>
	            CADocs&nbsp;&nbsp;
	<?php	}	
			if (array_search("Closing", $aryProducts) !== false) {
				$items++; ?>
	        	<input type="checkbox" name="ckS" id="ckS" onclick="ChangedInclude()" <?php
				if (strpos($doc_include, "|S|") !== false) echo 'checked ';?>/>
	            Closing Statement&nbsp;&nbsp;
	<?php	}	
			if (array_search("Disclosure", $aryProducts) !== false) {	
				$items++; ?>
	        	<input type="checkbox" name="ckD" id="ckD" onclick="ChangedInclude()" <?php
				if (strpos($doc_include, "|D|") !== false) echo 'checked ';?>/>
	            Disclosure&nbsp;&nbsp;
	<?php	}	
			if (array_search("Escrow", $aryProducts) !== false) {
				$items++; 
				if ($items == 7) {
					echo '<br>';
					$items = 0; 
				} ?>
	        	<input type="checkbox" name="ckE" id="ckE" onclick="ChangedInclude()" <?php
				if (strpos($doc_include, "|E|") !== false) echo 'checked ';?>/>
	            Escrow&nbsp;&nbsp;
	<?php	}	
			if (array_search("Lender", $aryProducts) !== false) {
				$items++; 				
				if ($items == 7) {
					echo '<br>';
					$items = 0; 
				} ?>
	        	<input type="checkbox" name="ckL" id="ckL" onclick="ChangedInclude()" <?php
				if (strpos($doc_include, "|L|") !== false) echo 'checked ';?>/>
	            Lender&nbsp;&nbsp;
	<?php	}
			if (array_search("Custom", $aryProducts) !== false) {
				$items++; 				
				if ($items == 7) {
					echo '<br>';
					$items = 0; 
				} ?>
	        	<input type="checkbox" name="ckX" id="ckX" onclick="ChangedInclude()" <?php
				if (strpos($doc_include, "|X|") !== false) echo 'checked ';?>/>
	            Custom&nbsp;&nbsp;
	<?php	}
			if (array_search("Updated Disclosure", $aryProducts) !== false) {
				$items++; 				
				if ($items == 7) {
					echo '<br>';
					$items = 0; 
				} ?>
	        	<input type="checkbox" name="ckUD" id="ckUD" onclick="ChangedInclude()" <?php
				if (strpos($doc_include, "|UD|") !== false) echo 'checked ';?>/>
	            Updated Disclosure&nbsp;&nbsp;
	<?php	}
			if (array_search("Updated Escrow", $aryProducts) !== false) {
				$items++; 				
				if ($items == 7) {
					echo '<br>';
					$items = 0; 
				} ?>
	        	<input type="checkbox" name="ckUE" id="ckUE" onclick="ChangedInclude()" <?php
				if (strpos($doc_include, "|UE|") !== false) echo 'checked ';?>/>
	            Updated Escrow&nbsp;&nbsp;
	<?php	}	
			if (array_search("Updated Lender", $aryProducts) !== false) {
				$items++; 				
				if ($items == 7) {
					echo '<br>';
					$items = 0; 
				} ?>
	        	<input type="checkbox" name="ckUL" id="ckUL" onclick="ChangedInclude()" <?php
				if (strpos($doc_include, "|UL|") !== false) echo 'checked ';?>/>
	            Updated Lender&nbsp;&nbsp;
	<?php	}
			if (array_search("Updated Custom", $aryProducts) !== false) {
				$items++; 				
				if ($items == 7) {
					echo '<br>';
					$items = 0; 
				} ?>
	        	<input type="checkbox" name="ckUX" id="ckUX" onclick="ChangedInclude()" <?php
				if (strpos($doc_include, "|UX|") !== false) echo 'checked ';?>/>
	            Updated Custom&nbsp;&nbsp;
	<?php	}
			
			if ($items > 4) echo '<br>'; ?>
        	<input type="checkbox" name="ckNone" id="ckNone" onclick="ClearIncludes()" <?php
			if ($doc_include == '' || $doc_include == 'NONE') echo 'checked ';?>/>
            Do not include with any report.
<?php } ?>
        </td>
    </tr>
    	
	<tr>
		<td style="padding-top:20px">Review</td>
		<td style="padding-top:20px">
			Does this document require periodic review or updating?&nbsp;&nbsp;
			<input type="radio" name="doc_review" id="doc_review" value="Y" <?php 
				if ($doc_review == "Y") echo 'checked ';?>onclick="ChangedReview()"/>Yes&nbsp;
			<input type="radio" name="doc_review" id="doc_review" value="N" <?php 
				if ($doc_review == "N") echo 'checked ';?>onclick="ChangedReview()"/>No
		</td>
	</tr>
    <tr id="review1Row">
        <td>&nbsp;</td>
        <td style="text-align:center; padding-top:7px">
        	<span style="padding-right:10px; float:left">
        		Review Date&nbsp;		
            	<input type="text" name="doc_review_date" id="doc_review_date" size="11" 
            		onchange="ChangedReviewDate()" 
            		value="<?php 
            		if (GoodDate($doc_review_date)) echo date('M j, Y', strtotime($doc_review_date));
            		else echo '';?>" />
	            <script type="text/javascript">
	            new tcal ({
	                'formname': 'adiDocInfo',
	                'controlname': 'doc_review_date',
	                'id': 'nextreview'
	            });
	            </script>
            </span>
            <span class="adiblue" style="font-size: smaller">
            	&larr;&nbsp;&nbsp;Enter/Select date&nbsp;&nbsp;<u>or</u>&nbsp;&nbsp;have it calculated for you.&nbsp;&nbsp;&rarr;
            </span>
            <span style="padding-left:10px; float:right">
				Review In&nbsp;
        		<select name="doc_interval" id="doc_interval" onchange="ChangedReviewInterval()"><?php
					OptionsFromArray2($aryIntervals, $doc_interval);?>
            	</select>
				&nbsp;Months
			</span>
        </td>
    </tr>
    <tr id="review2Row">
    	<td>&nbsp;</td>
    	<td style="padding-top:5px"><?php
		$mydate = strtotime($doc_review_date . " -" . $cam_doc_warning_days . " day");
    	if (GoodDate($doc_review_date) && strtotime($doc_review_date) < time()) { ?>
			<span style="color:red; font-weight:bold">
				The Review Date for this document has passed.
			</span><br>
			<span style="font-size:80%">
				When the review is completed, adjust the Review Date for the next review.
			</span><?php
		
		} elseif (GoodDate($doc_review_date) && $mydate < time()) { ?>
			<span class="adiblue" style="font-weight:bold">
				The Review Date for this document is approaching.
			</span><br>
			<span style="font-size:80%">
				When the review is completed, adjust the Review Date for the next review.
			</span><?php

    	} else { ?>    		
	    	<span class="adiblue" style="padding-top:4px; font-size:80%">
	    		When typing in dates, please format as 'Jan 1 2016',&nbsp;&nbsp;'1/1/2016',&nbsp;or&nbsp;&nbsp;'2016-01-01'.&nbsp;&nbsp;A 4-digit year is required for all formats.
	    	</span><?php
	    } ?>
	    </td>
    </tr>
    <tr><td colspan="2" style="height: 20px"></td></tr>
    <tr id="expiresRow">
    	<td>Expiration&nbsp;</td>
        <td colspan="2">
        	<input type="checkbox" id="ckExpire" name="ckExpire" onclick="ChangedExpire()" <?php
			if (GoodDate($doc_expires)) echo "checked";?> />
            Stop including this document after:
        	<span id="neverexpires" style="padding-left:20px">
           		<input type="text" name="noexpire" id="noexpire" size="10" readonly 
           			style="border:none" value="(Never)" />
           	</span>
           	<span id="doesexpire" style="padding-left:20px">
            	<input type="text" name="doc_expires" id="doc_expires" size="11" onchange="Changed()" 
            		value="<?php 
	            if (GoodDate($doc_expires)) echo date('M j, Y', strtotime($doc_expires));
	            else echo '';?>" />
	            <script type="text/javascript">
	            new tcal ({
	                'formname': 'adiDocInfo',
	                'controlname': 'doc_expires',
	                'id': 'expires'
	            });
	            </script>
	        </span>
	        <span style="float:right"><?php 
				if ($upt == "Y") { ?>
					<a href="javascript: DeleteDoc()">Delete This <?php 
					if ($doc_size == 0) echo "Record"; else echo "Document";?></a><?php
				}	?>
			</span>
        </td>
    </tr>
    
    <tr id="priceRow">
    	<td style="height: 50px">&nbsp;</td>
        <td colspan="2">
        	<input type="checkbox" name="ckSell" id="ckSell" onclick="ChangedSell()" <?php if ($doc_individual == 'Y') echo 'checked ';?>/>
            &nbsp;Sell Individually
        	<span id="priceCol" style="padding-left:40px">
        		Price&nbsp;
            	<input type="text" name="doc_price" id="doc_price" 
            		value="<?php echo number_format($doc_price, 2);?>" />
            </span>
		</td>
    </tr>
    <tr><td colspan="2" style="height: 20px"></td></tr>
</table>

<table style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
    <tr>
    	<td style="width: 50%; text-align: center">
    		<input type="button" name="cmdSave" id="cmdSave" value="Save" onclick="SubmitIt('save')" />
        </td>
        <td style="width: 50%; text-align: center">
            <input type="button" name="cmdCancel" id="cmdCancel" value="Back" onclick="AskCancel()" />
    	</td>
    </tr>
</table> 

<script type="text/javascript">
	
	// prevent changing of some settings if a multi-owner list or live-work list.
	if (document.getElementById('doc_group').value == "X"
		  && document.getElementById('doc_type').value == "Rosters") {
		var nm = document.getElementById('doc_name').value;
		if (nm == "Live-Work Units" || nm == "Multiple Unit Owners") {
			document.getElementById('doc_group').disabled = true;
			document.getElementById('doc_type').disabled = true;
			document.getElementById('doc_name').disabled = true;
			document.getElementById('doc_desc').disabled = true;
			document.getElementById('ckD').disabled = true;
			document.getElementById('ckL').disabled = true;
			document.getElementById('ckNone').disabled = true;
		}
	}
	
	var sell = "<?php echo $doc_individual;?>";
	document.getElementById('priceRow').style.display = "none";
	
/*	ADD LOGIC HERE TO CHECK CLIENT SETTING FOR INDIVIDUAL SALE. 	
	if (sell == 'N') document.getElementById("priceCol").style.display = "none";
	
	if (doc == "-1") {
		document.getElementById("fileinfo").style.display = "none";
	}

	if (cam == "-1") {
		document.getElementById("boxesrow").style.display = "none";
	}

*/
	if (document.getElementById("ckExpire").checked == false) {
		document.getElementById("doesexpire").style.display = "none";
		document.getElementById("neverexpires").style.display = "";
	} else {
		document.getElementById("doesexpire").style.display = "";
		document.getElementById("neverexpires").style.display = "none";
	}

// Set for viewing only.
	var editr = "<?php echo $upt;?>";
	if (editr == "N") {
		document.getElementById("uploadRow").style.display = "none";
		document.getElementById("uploadRow2").style.display = "none";
		document.getElementById("cmdSave").disabled = false;
		
		// Disable pages if document not uploaded.
		if (!(document.getElementById('doc_file').value > '')) {
			document.getElementById('doc_pages').disabled = true;
		}
		
		ReadOnlyAllControls(document.adiDocInfo);
		
	} else {
		// Hide upload row if new document record.
		var adding = "<?php if ($doc_id == -1) echo 'Y'; else echo 'N';?>";
		if (adding == "Y") {
			document.getElementById('uploadRow').style.display = "none";
			document.getElementById('uploadRow2').style.display = "none";
		}		
		HighlightBlankControls(document.adiDocInfo);
		if (document.getElementById('doc_review_date').style.backgroundColor == "yellow") {
			document.getElementById('doc_review_date').style.backgroundColor = "lightblue";
		}
		var ctl = document.getElementById('doc_pages');
		if (ctl.value == 0) ctl.style.backgroundColor = "yellow";
	
	}

// Show/hide review info.
	var rev = RadioGet(document.adiDocInfo['doc_review']);
	if (rev == "Y") {
		document.getElementById('review1Row').style.display = "";
		document.getElementById('review2Row').style.display = "";
	} else {
		document.getElementById('doc_interval').value = 0;
		document.getElementById('doc_review_date').value = '';
		document.getElementById('review1Row').style.display = "none";
		document.getElementById('review2Row').style.display = "none";
	}

// Show message, if needed.
	var uploaded = "<?php echo $uploaded;?>";	// a document was uploaded successfully
	var updated  = "<?php echo $updated;?>";	// existing data was updated.
	var newrec   = "<?php echo $newrec;?>";		// a new record was added.
	
	if (newrec == "Y") {
		alert("Please enter the details for the new document, then click 'Save'.  After saving, you will be able to upload the document.");
		Changed();
		
	} else if (updated == "Y") {
		if (uploaded == "Y") {
			var txt = "The new document was uploaded";
			if (document.getElementById('doc_pages').value == 0) {
				txt = txt + ".  Please enter the number of pages, then save the change. ";
				document.getElementById("saved").value = "N";
			} else {
				txt = txt + " and any changes have been saved. ";
			}
			alert(txt);
			
		} else {
			alert("Your changes have been saved.");
		}
		
	} else if (uploaded == "Y") {
		alert("The new document was successfully uploaded."); 
	}

// Set buttons.
	var saved = "<?php echo $saved;?>";
	if (saved == 'Y') {
		document.getElementById("cmdCancel").value = "Back";
		document.getElementById("cmdSave").disabled = true;
	} else {
		document.getElementById("cmdCancel").value = "Cancel";
		document.getElementById("cmdSave").disabled = false;
	}

	document.getElementById("action").value = '';
	
//-->
</script>
   
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
