<?php
include_once("adiInclude.php");
SessionSet(false, "adiDocUpdate");

/*
	2021-12-02
		Fixed error in variable used to delete old bulk document (doc_old vs old_file).
		After removing, reset all page vars.
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2021-02-09
		Extensive mods to processing.
	2018-06-10
		Extensive mods to:
		  allow uploading of doc to CAM folder,
		  selecting which association types & relationships are to be done,
		  allow updating, replacing, adding new, or deleting existing, and
		  setting of document options.

	2018-05-24
		Modified for new Reserves Study Disclosure for CWD.
	2017-08-02
		Added SessionSet(), verified/fixed all window.location.replace, removed
			any SessionLink due to using global $sid.
	2017-03-27 - PHP 7 final review. One fix done.
	2016-08-31 - Added logic to add doc to all non-expired associations.
	2016-08-03 - Test for ca_docs folder and create if not there.
	2015-08-05 - Now set for CWD Requesting Customer Specific Forms.
	2015-06-23 - Session write close.
	2015-03-06 00:03:47 - Processed by HTML_to_CSS.
	2015-02-26 23:02:30 - Processed by HTML_to_CSS.
*/

// UPDATE existing document(s) to all associations for a client.

$ut = $_SESSION['sn_user_type'];
if (!$ut == "System Admin") die("This page is restricted to System Admins only.<br><br>"
	. '<a href="adiDocsList.php">Documents List</a>');

if (isset($_SESSION['sn_docs_cam']) && $_SESSION['sn_docs_cam'] > 0) {
	$cam = $_SESSION['sn_docs_cam'];
} else {
	die("Select Client before calling this page.<br><br>"
	. '<a href="adiDocsList.php">Documents List</a>');
}

/*
if (isset($_POST['cam'])) 				$cam = $_POST['cam'];
elseif ($_SESSION['sn_user_cam'] > 0) 	$cam = $_SESSION['sn_user_cam'];
elseif ($_SESSION['sn_client'] > 0) 	$cam = $_SESSION['sn_client'];
else $cam = -1;
if ($cam == 0) $cam = -1;

if (isset($_POST['ca'])) 				$ca = $_POST['ca'];
elseif ($_SESSION['sn_assn'] > 0) 		$ca = $_SESSION['sn_assn'];
else $ca = -1;
*/

$action = NullPost('action');
$msg = '';

$campath = '';
$cam_state = '';
$camcode = '';

$old_file 		= NullPost('old_file', "(Select)");
$update_type 	= NullPost('update_type');
$upload_file 	= NullPost('upload_file');
$specs_count	= NullPost('specs_count', 0);
$ckExpires		= CheckBoxPost('ckExpires');
$ckRemove 		= CheckBoxPost('ckRemove');
$focusAt		= NullPost('focusAt');

$doc_file 		= NullPost('doc_file',"(Select)");
$doc_group 		= NullPost('doc_group', '-');
$doc_type 		= NullPost('doc_type', "(Select)");
$doc_name 		= NullPost('doc_name', "(Select)");
$doc_desc 		= NullPost('doc_desc');
$doc_pages 		= NullPost('doc_pages', 1);
$doc_include 	= NullPost('doc_include');
$doc_review 	= NullPost('doc_review');
$doc_review_date = NullPost('doc_review_date');
$doc_expires 	= NullPost('doc_expires');
$doc_interval 	= NullPost('doc_interval', 0);

$docs_deleted 	= 0;
$docs_copied 	= 0;
$recs_updated 	= 0;
$recs_found 	= 0;
$recs_deleted 	= 0;
$recs_added 	= 0;

// build Intervals array
$aryIntervals = array(0 => "n/a");
for ($i = 1;$i < 13; $i++) {
	$aryIntervals[$i] = '' . $i;
}
$aryIntervals[24] = "24";
$aryIntervals[36] = "36";

$aryFiles = array();
$oldFiles = array();
$filesary = array();

$conn = ConnectDB();

if ($cam > 0) {
	$sql = "SELECT cam_name, cam_code, cam_alias, cam_state FROM cam WHERE cam_id = " . $cam;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		mysqli_close($conn);
		die("Query for CAM info failed.<br><br>"
			. '<a href="adiDocsList.php">Documents List</a>');
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		$camname = $cam_name;
		$camcode = $cam_code;
		$camstate = $cam_state;
		$camalias = $cam_alias;
		mysqli_free_result($qry);
	}
}
$campath = $siteroot . "/clients/" . $camcode . "/";

$ca_type = NullPost('ca_type', '-');
$aryType = array(
	"-" => "All Association Types",
	"C" => "Just Condominiums",
	"P" => "Just HOAs/PUDs"
);

$ca_relationship = NullPost('ca_relationship', '-');
$aryRel = array(
	"-" => "All Relationships",
	"M" => "Master Associations Only",
	"S" => "Sub Associations Only",
	"I" => "Independent Associations Only"
);

// Build the include list ($aryProducts). This determines which checkboxes are shown.
$aryProducts = array();
$sql = "SELECT DISTINCT prod_type, prod_update_offer "
	 . "FROM products "
	 . "WHERE prod_cam = " . $cam
	 . " AND NOT prod_avail_to = 'No One'";
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	mysqli_close($conn);
	die("Could not retrieve CAM's product list.<br><br>"
		. '<a href="adiDocsList.php">Documents List</a>');
}

// Get the data.
while ($row = mysqli_fetch_row($qry)) {
	$aryProducts[] = $row[0];
	if ($row[1] == "Y") $aryProducts[] = "Updated " . $row[0];
}
mysqli_free_result($qry);

if ($action == 'getdocdesc') {
	// doc name has changed so query for description
	$sql = 'SELECT newdoc_desc AS doc_desc, newdoc_interval AS doc_interval '
		.	'FROM lu_document_info '
		.	'WHERE newdoc_group = "' . $doc_group . '"'
		.	' AND newdoc_type = "' . $doc_type . '"'
		.	' AND newdoc_name = "' . $doc_name . '"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		// silent to user
		trigger_error("Query for document description failed:\n  Err: "
			. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
	} else {
		if (mysqli_num_rows($qry) > 0) {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
		}
		mysqli_free_result($qry);
	}
	$action = '';
}

// Get the uploaded file first so it can be included in list.
if ($action == "upload") {
	// Validate
	if ($_FILES["upload_file"]["error"] > 0) {
		$msg = "File error: " . $_FILES["upload_file"]["error"] . ":\\n  ";
		switch($_FILES["upload_file"]["error"]) {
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
		$filename = $_FILES["upload_file"]["name"];
		$filetype = $_FILES["upload_file"]["type"];
		$filesize = $_FILES["upload_file"]["size"];
		$filetemp = $_FILES["upload_file"]["tmp_name"];
		$filemax  = 25000000;  // limit is stored as meg.
		$filepath = $campath;
		clearstatcache(true);

		if ($filetype != "application/pdf") {
			$msg .= "The file type you are uploading (" . $filetype . ") is not accepted.\\n"
					  . "Please convert to .pdf and try again.\\n";
		}

		if ($filesize > $filemax) {
			$msg .= "The file you are trying to upload is too large.\\n"
				  . "Please re-scan at a lower resolution.\\n";
		}

		if ($msg == '') {
			$newfullpath = $filepath . $filename;
			if (file_exists($newfullpath)) {
				if (!unlink($newfullpath)) {
					$msg .= "Unable to delete old file.  Please contact Tech Support.\\n";
				}
			}
			clearstatcache(true);
		}

		if ($msg == '') {
			// See if folder exists.  If not, create it.
			if (!file_exists($filepath)) $msg .= "No CAM folder found! Can't upload document.\\n";
		}

		if ($msg == '') {
			if (move_uploaded_file($filetemp, $newfullpath)) {
				$doc_file = $filename;
				$msg .= "The file was successfully uploaded.";
			} else {
				$msg .= "Unable to save uploaded file.  Please contact Tech Support.\\n";
				$doc_file = "(Select)";
			}
		}
		clearstatcache(true);
		$action = "";
	}
}

// Load the arrays for the file select lists.
$ary = scandir($campath);

if (!$ary) {
	mysqli_close($conn);
	trigger_error("Failed to get list of bulk documents for " . $cam_code);
	die("Could not get list of CAM's current bulk documents.<br><br>"
		. '<a href="adiDocsList.php">Documents List</a>');}

foreach ($ary as $i => $f) {
	if (stripos($f, ".pdf") !== false) {
		$filesary[] = $f;
	}
}

$aryFiles = array("(Select)", "(Upload a new .pdf document.)");

if (count($filesary) == 0) {
	// the (Select) is necessary to trigger changed.
	// $doc_file = "(Upload a new .pdf document.)";
	$oldFiles = array("(No .pdf files in CAM folder.)");
	$old_file = "(No .pdf files in CAM folder.)";

} else {
	$oldFiles = array("(Select)");
	foreach($filesary as $f) {
		$aryFiles[] = $f;
		$oldFiles[] = $f;
	}
}

$filein = $campath . $doc_file;

if (!isset($_POST['action']) && substr($old_file, 0, 1) != "(") $action = "changedfile";

if ($action == "changedfile") {
	$doc_group 		= '-';
	$doc_type 		= '(Select)';
	$doc_name 		= '(Select)';
	$doc_desc 		= '';
	$doc_pages 		= 0;
	$doc_include 	= '';
	$doc_review 	= '';
	$doc_review_date = '';
	$doc_expires 	= '';
	$doc_interval 	= 0;
	$specs_count	= 0;

	// if old doc is selected, fetch its specs.
	if (substr($old_file, 0, 1) != "(") {
		// don't get doc_file - it should not be overwritten
		$sql = 'SELECT DISTINCT doc_group, doc_type, doc_name, doc_desc, doc_include,'
			. ' doc_review, doc_review_date, doc_expires FROM documents '
			. 'WHERE doc_cam = ' . $cam
			. ' AND LOWER(doc_file) = "' . SavePrep(strtolower($old_file)) . '" '
			. 'ORDER BY doc_uploaded DESC';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Query for old document settings failed:\n  Err: "
				. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
			mysqli_close($conn);
			die("Failed when retrieving settings for current document.<br><br>"
				. '<a href="adiDocsList.php">Documents List</a>');
		}

		$specs_count = mysqli_num_rows($qry);
		if ($specs_count > 0) {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
		}
		mysqli_free_result($qry);
	} // end of valid file name

	$action = '';
} // end of action = changedfile

if ($action == "doit") {
	if ($update_type == 'Update') 		$action = 'update';
	elseif ($update_type == 'Replace') 	$action = 'replace';
	elseif ($update_type == 'New') 		$action = 'new';
	elseif ($update_type == 'Delete')	$action = 'delete';
	else $action = '';

	// JavaScript should not allow this, but just in case...
	if ($action == 'new') {
		if (substr($doc_file,0,1) == "(") {
			$msg = "Invalid selection for file to be added.";
			$action = '';
		}
	} elseif ($action == 'delete') {
		if (substr($old_file,0,1) == "(") {
			$msg = "Invalid selection for file to be removed.";
			$action = '';
		}
	} else {
		if (substr($old_file,0,1) == "(") {
			$msg = "Invalid selection for OLD file.\\n";
			$action = '';
		}
		if (substr($doc_file,0,1) == "(") {
			$msg = "Invalid selection for NEW file.";
			$action = '';
		}
	}
}

if ($action == "update" || $action == "replace" || $action == "new" || $action == "delete") {

	// build array of active CA's that already have this document.
	// if action is not "new", delete the document.
	$aryThere = array();
	$sql = 'SELECT doc_ca FROM documents '
		.	'INNER JOIN ca1 ON doc_ca = ca_id '
		.	'WHERE doc_cam = ' . $cam
		.	' AND ca_active = "Y"'
		.	' AND LOWER(doc_file) = "' . SavePrep(strtolower($old_file)) . '"';

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = mysqli_error($conn);
		mysqli_close($conn);
		trigger_error("Query for associations using old document failed:\n  Err: "
			. $err . "\n  SQL: " . $sql . "\n");
		die("Query for associations using old document failed.<br><br>"
			. '<a href="adiDocsList.php">Documents List</a>');
	}
	$rows = mysqli_num_rows($qry);
	$recs_found = $rows;
	$failed = 0;
	if ($rows > 0) {
		if ($action == 'new') {
			$msg .= "\\nThe new document you selected is NOT new!\\n"
				. $rows . " associations currently have a documents record for it.\\n"
				. "Use 'Update' or 'Replace', instead.";
			$action = '';

		} else {
			while ($row = mysqli_fetch_assoc($qry)) {
				extract($row);
				$ca = $doc_ca;
				$path = $campath . $ca . "/cadocs/" . $old_file;
				if (file_exists($path)) {
					if (!unlink($path)) {
						$aryThere[$ca] = "Failed";
						$failed++;
					} else {
						$aryThere[$ca] = "Deleted";
						$docs_deleted++;
					}
				} else {
					$aryThere[$ca] = "Missing";
				} // end of file doesn't exist
				clearstatcache();
			} // end of while
		} // end of not 'new'
	} // end of rows > 0
	mysqli_free_result($qry);

	if ($failed > 0) {
		$msg .= "\\n" . $failed . " existing documents could not be deleted."
			. "Check the Windows security settings for the following '/cadocs/' folders"
			. " and try again:";
		foreach ($aryThere as $ca => $t) {
			if ($t == "Failed") $msg .= "\\n  " . $ca;
		}
		$action = '';
	}
} // end action = update, replace, add, or delete

if ($action == 'delete') {
	$sql2 = 'DELETE documents.* FROM documents '
		.	'INNER JOIN ca1 ON doc_ca = ca_id '
		.	'WHERE doc_cam = ' . $cam
		.	' AND ca_active = "Y"'
		.	' AND LOWER(doc_file) = "' . SavePrep(strtolower($old_file)) . '"';
	$qry2 = mysqli_query($conn, $sql2);
	if (!$qry2) {
		$err = mysqli_error($conn);
		mysqli_close($conn);
		trigger_error("Query to delete documents records failed:\n  Err: "
			. $err . "\n  SQL: " . $sql2 . "\n");
		die('<span style="color:red"><b>Query to delete documents records failed!'
			. "</b></span><br><br>"
			. '<a href="adiDocsList.php">Documents List</a>');
	} else {
		$recs_deleted = mysqli_affected_rows($conn);
		if ($recs_deleted != $docs_deleted) {
			$msg .= "\\nNOTE! " . $docs_deleted . ' documents were deleted but '
				. $recs_deleted . ' records were deleted.';
		}
		if ($ckRemove == 'Y') {
			if (strlen($old_file) == 0 || substr($old_file,0,1) == "(") {
				$msg .= "\\nNo old file name for deletion.";
			} elseif (!is_file($campath . $old_file)) {
				$msg .= "\\nCould not locate file " . $campath . $old_file . " to remove it.";
			} elseif (unlink($campath . $old_file)) {
				$msg .= "\\nFile " . $old_file . " was removed from the CAM folder.";
			} else {
				$msg .= "\\nCould not remove the file from the CAM folder. Advise "
					. "Tech Support to check folder permissions.";
			}
		} else {
			$msg .= "\\nThe file in the CAM folder remains on the server.";
		}
		$action = "success";
		$update_type = '';
		$old_file = "(Select)";
	} // end of good delete query
} // end of action = delete


if ($action == 'replace' || $action == 'new') {
	// get list of CA's that should get this document.
	$sql = "DROP TABLE IF EXISTS `docs_new`";
	$qry = mysqli_query($conn, $sql);

	$sql = 'CREATE TABLE `docs_new` AS '
		.	'SELECT ca_id FROM ca1 '
		.	'WHERE ca_cam = ' . $cam
		.	' AND ca_active = "Y"';
	if ($ca_type != "-") 			$sql .= ' AND ca_type = "' . $ca_type . '"';
	if ($ca_relationship != "-")	$sql .= ' AND ca_relationship = "' . $ca_relationship . '"';
	$sql .= ' AND ca_id NOT IN ( '
		.	'SELECT doc_ca FROM documents '
		.	'WHERE doc_cam = ' . $cam
		.	' AND LOWER(doc_file) = "' . SavePrep(strtolower($old_file)) . '" )';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to create table with list of associations to add:\n  Err: "
			. mysqli_error($conn) . "\n  SQL: " . $sql . "\n"
			. "  All of the old documents previously uploaded were deleted and the new document, "
			. $doc_file . ", was not copied for any association.\n");
		mysqli_close($conn);
		die ("Unable to get list of associations that did not have this documents record.<br>"
			. "Any old documents previously uploaded "
			. "were deleted and the new document, " . $doc_file . ", was <u>NOT</u> copied "
			. "for any association.");
	}

	// now add the basically blank documents records for those associations.
	$sql = 'INSERT INTO documents '
		.	'( doc_cam, doc_ca, doc_file ) '
		.	'SELECT ' . $cam . ', ca_id, "' . $old_file . '" '
		.	'FROM docs_new';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to add associations without the document to the documents table:\n  Err: "
			. mysqli_error($conn) . "\n  SQL: " . $sql . "\n"
			. "Any old documents previously uploaded "
			. "were deleted and the new document, " . $doc_file . ", was not copied "
			. "for any association.");
		mysqli_close($conn);
		die ("Failed to add documents records for associations that did not have this document.<br>"
			. "Any old documents previously uploaded "
			. "were deleted and the new document, " . $doc_file . ", was not copied "
			. "for any association.");
	} else {
		$docs_added = mysqli_affected_rows($conn);
	}
/*
For now, leave the docs_new table in database.

	$sql = 'DROP TABLE IF EXISTS `docs_new`';
	$qry = mysqli_query($conn, $sql);
*/
} // end of replace or new

if ($action == 'update' || $action == 'replace' || $action == 'new') {
	// update the documents records to the new specs.

	if (GoodDate($doc_review_date)) $review_date = "'" . $doc_review_date . "'";
	else $review_date = 'NULL';
	if (GoodDate($doc_expires)) $expires_date = "'" . $doc_expires . "'";
	else $expires_date = 'NULL';
	$pages = PDFPageCount($campath . $doc_file);

	$sql = 'UPDATE documents SET'
		.	' doc_group = "'	. $doc_group . '",'
		. 	' doc_type = "' 	. $doc_type . '",'
		.	' doc_name = "' 	. $doc_name . '",'
		.	' doc_desc = "'		. SavePrep($doc_desc) . '",'
		.	' doc_file = "'		. SavePrep($doc_file) . '",'
		.	' doc_pages = '		. $pages . ","
		.	' doc_include = "'	. $doc_include . '",'
		.	" doc_uploaded = '"	. date('Y-m-d H:i:s', time()) . "',"
		.	' doc_review = "'	. $doc_review . '",'
		.	" doc_review_date = " . $review_date . ','
		.	" doc_expires = "	. $expires_date
		.	' WHERE doc_cam = ' . $cam
		.	' AND LOWER(doc_file) = "' . SavePrep(strtolower($old_file)) . '"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to update documents records with new specs:\n  Err: "
			. mysqli_error($conn) . "\n  SQL: " . $sql . "\n"
			. "Any old documents were deleted and the new document, " . $doc_file
			. ", was not copied for any association.\n");
		mysqli_close($conn);
		die ("The update of the documents table failed.<br><br>"
			. "Any old documents were deleted and the new document, " . $doc_file
			. ", was not copied for any association.");
	}

	if (mysqli_affected_rows($conn) == 0) {
		$msg .= "\\nThere were no changes to the documents records.";
	} else {
		$msg .= "\\nThe records update was successful.";
	}

	// get a list of all associations needing this document.
	$sql = 'SELECT doc_ca FROM documents '
		.	'WHERE doc_cam = ' . $cam
		.	' AND LOWER(doc_file) = "' . SavePrep(strtolower($doc_file)) . '"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to get list of documents records needing new document "
			. "copied:\n  Err: "
			. mysqli_error($conn) . "\n  SQL: " . $sql . "\n"
			. "The documents records were updated to reflect the new document.\n"
			. "Any old documents were deleted but the new document, " . $doc_file
			. ", was not copied for any association.\n");
		mysqli_close($conn);
		die ("Failed to get list of documents records needing new document "
			. "copied.<br><br>"
			. "The documents records were updated to reflect the new document.\n"
			. "Any old documents were deleted but the new document, " . $doc_file
			. ", was not copied for any association.\n");
	} // end of bad query

	if (mysqli_num_rows($qry) == 0) {
		$msg .= "\\nThere are no documents records that use this document. Check to be "
			.	"sure that you have selected the correct 'Old' document.";
	} else {
		// copy the new file to the ca folder.
		$in_file = $campath . $doc_file;
		$aryCopies = array();
		while ($row = mysqli_fetch_row($qry)) {
			$ca = $row[0];
			$aryCopies[$ca] = '';
			$err_txt = '';
			$outpath = $campath . $ca . "\\cadocs\\";
			$outfile = $campath . $ca . "\\cadocs\\" . $doc_file;

			if (!is_dir($outpath)) {
				mkdir($outpath, "0777", true);
			}
			clearstatcache();


			if (!is_dir($outpath)) {
				$err_txt = "Folder " . $outpath . " does not exist and could not be created.";
			} elseif (copy($in_file, $outfile)) {
				$docs_copied++;
				$aryCopies[$ca] = 'Copied';
			} else {
				$err_txt = "File copy failed:\n  Source: " . $in_file . "\n  "
					. "Destination: " . $outfile . "\n";
			}
			clearstatcache();

			if (strlen($err_txt) > 0) {
				mysqli_close($conn);
				trigger_error($err_txt);
				$txt2 = '';
				foreach($aryCopies as $ca => $t) {
					if ($t == "Copied") $txt2 .= "&emsp;" . $ca . '<br>';
				}
				$txt = "File copy for CA " . $ca . " failed. Job aborted.<br>";
				if (strlen($txt2) == 0) {
					$txt .= "No files were successfully copied.";
				} else {
					$txt .= "Files for the following associations were successfuly copied:<br>"
						. $txt2;
				}
				$txt .= '<br><br><a href="adiDocsList.php">Documents List</a>';
				die($txt);
			} // end of error there
		} // end of foreach
	} // end of affected rows > 0

	$action = "success";
} // end of action = update, replace, or add

mysqli_close($conn);

$user_cam = $_SESSION['sn_user_cam'];
$sesn_cam = $_SESSION['sn_client'];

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
<title>Update Documents</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>
<script type="text/javascript" src="calendar_db.js"></script>
<link rel="stylesheet" href="calendar.css">

<script type="text/javascript">

function ChangedExpire()
{
	if (!(document.getElementById("ckExpires").checked)) {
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
	document.getElementById("doc_desc").value = "";
	document.getElementById("focusAt").value = "docSpecs";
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
	val += "|";
	document.getElementById('doc_include').value = val;
	Changed();
}

function ChangedName()
{
	document.getElementById("doc_desc").value = "";
	document.getElementById("focusAt").value = "docSpecs";
	SubmitIt('getdocdesc');
}

function ChangedNewFile()
{
	var tst = document.getElementById('doc_file').value;
	if (tst == "(Upload a new .pdf document.)") {
		document.getElementById("uploadTbl").style.display = "";
	} else {
		document.getElementById("uploadTbl").style.display = "none";
	}
	if (tst.substr(0,1) == '(') {
		document.getElementById('newdoclink').style.display = 'none';
	} else {
		document.getElementById('newdoclink').style.display = '';
	}
	Changed();
}

function ChangedOldFile()
{
	document.getElementById('focusAt').value = "docFiles";
	SubmitIt('changedfile');
}

function ChangedReview()
{
	var rev = RadioGet(document.adiDocUpdate['doc_review']);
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
		if (isNaN(thn)) {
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
		document.getElementById("doc_price").style.display = "";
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
	document.getElementById("doc_name").value = "(Select)";
	document.getElementById("doc_desc").value = "";
	document.getElementById("focusAt").value = "docSpecs";
	SubmitIt('');
}


function Changed(init)
{
	if (init == undefined) init = false;

	document.getElementById('totalsDiv').style.display = "none";
	document.getElementById('docFiles').style.display = 'none';
	document.getElementById('caSpecs').style.display = 'none';
	document.getElementById('docSpecs').style.display = 'none';

	document.getElementById('totalsDiv').tabIndex = 0;
	document.getElementById('docFiles').tabIndex = 0;
	document.getElementById('caSpecs').tabIndex = 0;
	document.getElementById('docSpecs').tabIndex = 0;
	document.getElementById('goMsg').style.display = '';
	document.getElementById('goMsg').innerHTML = '';
	document.getElementById('goBtn').disabled = true;

	var tst = RadioGet(document.adiDocUpdate['update_type']);
	if (tst == '') {
		document.getElementById('goMsg').innerHTML = "Select Update Type";
		return;
	}

	document.getElementById('docFiles').style.display = "";
	document.getElementById('totalsDiv').tabIndex = 0;
	document.getElementById('docFiles').tabIndex = -1;
	document.getElementById('caSpecs').tabIndex = 0;
	document.getElementById('docSpecs').tabIndex = 0;
	document.getElementById('docFiles').focus();
	// Update, Replace, New, Delete

	if (tst == "New") {
		document.getElementById('bothDocsMsg').style.display = 'none';
		document.getElementById('oldDocInfo').style.display = 'none';
		document.getElementById('goBtn').value = "Add New Document";

	} else if (tst == "Delete") {
		document.getElementById('oldDocInfo').style.display = '';
		document.getElementById('oldTitle').innerHTML = "Select the OLD document to be deleted:";
		document.getElementById('newDocInfo').style.display = 'none';
		document.getElementById('goBtn').value = "Remove Old Doc";

	} else {
		document.getElementById('bothDocsMsg').style.display = '';
		document.getElementById('oldDocInfo').style.display = '';
		document.getElementById('newDocInfo').style.display = '';

		if (tst == "Update") {
			document.getElementById('oldTitle').innerHTML = "Select the OLD document to be updated:";
			document.getElementById('goBtn').value = "Update Existing";
		} else if (tst == "Replace") {
			document.getElementById('oldTitle').innerHTML = "Select the OLD document to be replaced:";
			document.getElementById('goBtn').value = "Replace and Add";
		} else {
			document.getElementById('oldTitle').innerHTML =
				'<span style="color:red">Invalid Update Type</span>';
			document.getElementById('goMsg').innerHTML = "Invalid Update Type - Contact Tech Support";
			return;
		}
	}

	// verify needed files are selected
	var oldfile = document.getElementById('old_file').value;
	var newfile = document.getElementById('doc_file').value;
	if (oldfile.substring(0,1) == "(") goodOld = false;
	else goodOld = true;
	if (newfile.substring(0,1) == "(") goodNew = false;
	else goodNew = true;

	if (goodOld) document.getElementById('olddoclink').style.display = '';
	else document.getElementById('olddoclink').style.display = 'none';
	if (goodNew) document.getElementById('newdoclink').style.display = '';
	else document.getElementById('newdoclink').style.display = 'none';

	if (goodOld && tst == 'Delete') {
		document.getElementById('goBtn').disabled = false;
		return;
	}

	if (!(tst == "New") && !(goodOld)) {
		if (document.getElementById('old_file').value == "(No .pdf files in CAM folder.)") {
			document.getElementById('goMsg').innerHTML = "Upload a document to use as reference.";
		} else {
			document.getElementById('goMsg').innerHTML = "Select the Old document.";
		}
		return;
	}

	if (!(goodNew)) {
		document.getElementById('goMsg').innerHTML = "Select the New document.";
		return;
	}

	document.getElementById('caSpecs').style.display = "";
	document.getElementById('totalsDiv').tabIndex = 0;
	document.getElementById('docFiles').tabIndex = 0;
	document.getElementById('caSpecs').tabIndex = -1;
	document.getElementById('docSpecs').tabIndex = 0;
	document.getElementById('caSpecs').focus();

	if (tst == 'Delete') {
		document.getElementById('caSpecsTitle').innerHTML =
			"Step 3 - Which associations should have this document removed?";
	} else if (tst == 'Replace') {
		document.getElementById('caSpecsTitle').innerHTML =
			"Step 3 - Which associations should have this document replaced?";
	} else if (tst == 'New') {
		document.getElementById('caSpecsTitle').innerHTML =
			"Step 3 - Which associations should have this document added?";
	} else {
		document.getElementById('caSpecsTitle').innerHTML =
			"Step 3 - The following associations will be updated.";
		SelectSet(document.adiDocUpdate['ca_type'], "-");
		SelectSet(document.adiDocUpdate['ca_relationship'], "-");
		document.getElementById('ca_type').disabled = true;
		document.getElementById('ca_relationship').disabled = true;
	}

	if (document.getElementById('ca_type').value == '') {
		document.getElementById('goMsg').innerHTML = "Select Association Type.";
		return;
	}
	if (document.getElementById('ca_relationship').value == '') {
		document.getElementById('goMsg').innerHTML = "Select Association Relationship.";
		return;
	}

	document.getElementById('docSpecs').style.display = '';
	document.getElementById('totalsDiv').tabIndex = 0;
	document.getElementById('docFiles').tabIndex = 0;
	document.getElementById('caSpecs').tabIndex = 0;
	document.getElementById('docSpecs').tabIndex = -1;
	document.getElementById('docSpecs').focus();

	// verify doc specifications
	var group = document.getElementById('doc_group').value;
	var type = document.getElementById('doc_type').value;
	var name = document.getElementById('doc_name').value;
	var desc = document.getElementById('doc_desc').value;
	var review = RadioGet(document.adiDocUpdate['doc_review']);
	var rdte = document.getElementById('doc_review_date').value;

	if (review == '') {
		if (rdte == '') {
			RadioSet(document.adiDocUpdate['doc_review'], "N");
			review = 'N';
		} else {
			RadioSet(document.adiDocUpdate['doc_review'], "Y");
			review = 'Y';
		}
	}

	if (review == 'Y') {
		document.getElementById('review1Row').style.display = '';
		document.getElementById('review2Row').style.display = '';
	} else {
		document.getElementById('doc_review_date').value = '';
		document.getElementById('review1Row').style.display = 'none';
		document.getElementById('review2Row').style.display = 'none';
	}

	if (document.getElementById('ckExpires').checked) {
		document.getElementById('neverexpires').style.display = 'none';
		document.getElementById('doesexpire').style.display = '';
	} else {
		document.getElementById('doc_expires').value = '';
		document.getElementById('neverexpires').style.display = '';
		document.getElementById('doesexpire').style.display = 'none';
	}

	if (group == '(Select)') {
		document.getElementById('goMsg').innerHTML = "Select the Document Group.";
		return;
	}
	if (type == '(Select)') {
		document.getElementById('goMsg').innerHTML = "Select the Document Type.";
		return;
	}
	if (name == '(Select)') {
		document.getElementById('goMsg').innerHTML = "Select the Document Name.";
		return;
	}
	if (desc == '') {
		document.getElementById('goMsg').innerHTML = "Enter the Document Description";
		return;
	}

	// checkboxes - at least one must be checked. IDs are ck[x].
	// Don't test ckExpires or ckRemove.

	var elem = document.adiDocUpdate.elements;
	var there = false;
	for (var i = 0; i < elem.length; i++) {
		if (elem[i].type == "checkbox") {
			if (elem.id == "ckExpires" || elem.id == 'ckRemove') {
				// don't test
			} else if (elem[i].checked == true) {
				there = true;
				break;
			}
		}
	}
	if (!(there)) {
		document.getElementById('goMsg').innerHTML = "Check at least 1 report type.";
		return;
	}


	if (review == 'Y' && rdte == '') {
		document.getElementById('goMsg').innerHTML = "Enter or select a Review Date.";
		return;
	}

	if (document.getElementById('ckExpires').checked
	 && document.getElementById('doc_expires').value == '') {
		document.getElementById('goMsg').innerHTML = "Enter an Expiration Date.";
		return;
	}

	document.getElementById('goBtn').disabled = false;
}

function UploadDoc()
{
	var newfile = document.getElementById("upload_file").value;

	if (!(newfile > '')) {
		alert("Please click 'Choose File', then browse for the file on your computer and select it.");
		Changed();
	} else {
		SubmitIt('upload');
	}
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	document.adiDocUpdate.submit();
}

function ViewNew()
{
	var rand = Math.floor((Math.random() * 1000) + 1);
	var url = "<?php echo $siteURL;?>/clients/<?php echo $camcode;?>/"
		+ document.getElementById('doc_file').value + "?r=" + rand;
	var opt = "location=0, status=0, toolbar=0, menubar=1, directories=0, width=750, height=900, resizable";
	window.open(url, "newdoc" + rand, opt);
}

function ViewOld()
{
	var rand = Math.floor((Math.random() * 1000) + 1);
	var url = "<?php echo $siteURL;?>/clients/<?php echo $camcode;?>/"
		+ document.getElementById('old_file').value + "?r=" + rand;
	var opt = "location=0, status=0, toolbar=0, menubar=1, directories=0, width=750, height=900, resizable";
	window.open(url, "olddoc" + rand, opt);
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>

<body>
<div class="container">
<form enctype="multipart/form-data" name="adiDocUpdate" action="adiDocUpdate.php" method="post">
<input type="hidden" id="MAX_FILE_SIZE" name="MAX_FILE_SIZE" value="25000000" />


<?php PageHeader('Bulk Documents');?>

<input type="hidden" name="action" 		id="action" 		value="<?php echo $action;?>">
<input type="hidden" name="doc_include" id="doc_include" 	value="<?php echo $doc_include;?>">
<input type="hidden" name="focusAt"		id="focusAt"		value="<?php echo $focusAt;?>">

<table style="width:99%; margin-top:10px; margin-bottom:0px">
	<tr>
		<td class="adiblue" style="vertical-align:top; padding-right:50px; font-weight:bold">
			This page allows you to add, update, or remove "bulk" documents for multiple associations.<br>Note carefully the difference between "Update" and "Replace".
		</td>
		<td style="vertical-align:top; padding-right:10px; float:right">
			<table>
				<tr><td style="text-align: left"><a href="adiDocList.php">Docs List</a></td></tr>
				<tr><td style="text-align: left"><a href="adiMain.php">Main Menu</a></td></tr>
			</table>
		</td>
	</tr>
</table>

<table style="border-style: none; border-spacing: 0px; padding: 0px; margin-top:15px">
	<tr>
		<td colspan="2" class="bigblue">
			<?php echo $camname;?>
			<input type="hidden" name="cam" id="cam" value="<?php echo $cam;?>">
		</td>
	</tr>
</table>

<div id="totalsDiv" style="padding:5px; margin-top:15px">
	<p id="success" class="bigblue" style="margin-top:0px;margin-bottom:10px; color:green">Success!</p>
	<table style="border-style:none">
		<tr>
			<td style="padding-right:5px"><b>Matching records found:</b></td>
			<td style="text-align:right"><b><?php echo $recs_found;?></b></td>
		</tr>
		<tr>
			<td style="padding-right:5px"><b>Updated document records:</b></td>
			<td style="text-align:right"><b><?php echo $recs_updated;?></b></td>
		</tr>
		<tr>
			<td style="padding-right:5px"><b>Deleted document records:</b></td>
			<td style="text-align:right"><b><?php echo $recs_deleted;?></b></td>
		</tr>
		<tr>
			<td style="padding-right:5px; padding-bottom:5px"><b>Added document records:</b></td>
			<td style="text-align:right; padding-bottom:5px"><b><?php echo $recs_added;?></b></td>
		</tr>
		<tr>
			<td style="padding-right:5px"><b>Documents deleted:</b></td>
			<td style="text-align:right"><b><?php echo $docs_deleted;?></b></td>
		</tr>
		<tr>
			<td style="padding-right:5px"><b>Documents copied:</b></td>
			<td style="text-align:right"><b><?php echo $docs_copied;?></b></td>
		</tr>
	</table>
</div>

<div id="actionType" style="margin-top:20px; padding:5px">

	<p class="adiblue" style="font-weight:bold; font-size:larger; margin-top:20px; margin-bottom:10px">
		Step 1 - What type of action should be done?
	</p>
	<p style="margin-top:0px; margin-bottom:0px; line-height:150%; margin-left:20px">
		<input type="radio" name="update_type" id="update_type" value="Update" onclick="Changed()"
			<?php if ($update_type == "Update") echo ' checked';?> />
				&nbsp;Update the old document with the new one for <b><u>only</u></b> those associations that already have it.
	<br>
		<input type="radio" name="update_type" id="update_type" value="Replace" onclick="Changed()"
			<?php if ($update_type == "Replace") echo ' checked';?> />
			&nbsp;Replace any of the old documents found with the new one <b><u>and</u></b> add the new one to any of the associations selected below that don't already have it.

	<br>
		<input type="radio" name="update_type" id="update_type" value="New"
			onclick="Changed()"
			<?php if ($update_type == "New") echo ' checked';?> />
			&nbsp;New document to be added to <b><u>all</u></b> of the associations selected below.
	<br>
		<input type="radio" name="update_type" id="update_type" value="Delete"
		 onclick="Changed()"
			<?php if ($update_type == "Delete") echo ' checked';?> />
			&nbsp;Remove an old document from <b><u>all</u></b> associations.
	</p>
</div>

<div id="docFiles" style="margin-top:20px; padding:5px">
	<p class="adiblue" style="font-weight:bold; font-size:larger; margin-bottom:0px">
		Step 2 - Select the documents:
	</p><?php
if (count($filesary) == 0) { 	// just (Select) ?>
	<p style="color:red; font-weight:bold; margin-top:5px;
		margin-bottom:0px; margin-left:15px">
		No "Bulk" documents have been uploaded for <?php echo $cam_code;?>.
	</p><?php
} ?>
	<p id="bothDocsMsg" class="adiblue" style="font-size:80%; margin-top:5px; margin-bottom:0px;
		margin-left:15px">
	The two file names will be the same if you are replacing an old document with a newer one that has<br>
	the same file name. Be sure to upload the newer version before running the program.
	</p>

	<div id="oldDocInfo" style="margin-top:15px">
		<p id="oldTitle" class="adiblue" style="font-weight:bold; margin-top:0px;
			margin-bottom:5px; margin-left:15px">
			Select the OLD document to be replaced:
		</p>
		<select style="margin-left:20px" name="old_file" id="old_file"
			onchange="ChangedOldFile()"><?php OptionsFromArray($oldFiles, $old_file);?>
		</select>
		<span id="olddoclink" style="padding-left:30px">
			<a href="javascript: ViewOld()">View Old Document</a>
		</span>
		<p id="remove_deleted_row" style="margin-top:2px; margin-left:30px; margin-bottom:5px">
			<input type="checkbox" name="ckRemove" id="ckRemove"<?php
				if ($ckRemove == 'Y') echo ' checked';?> />&nbsp;
			<span style="font-size:85%">
				Remove file from CAM folder after processing.
			</span>
		</p>
	</div>

	<div id="newDocInfo">
		<p class="adiblue" style="font-weight:bold; margin-bottom:10px; margin-left:15px">
			Select the NEW document to be installed:
		</p>
		<select style="margin-left:20px" name="doc_file" id="doc_file" onchange="ChangedNewFile()"><?php
			OptionsFromArray($aryFiles, $doc_file);?>
		</select>
		<span id="newdoclink" style="padding-left:30px"><a href="javascript: ViewNew()">View New Document</a></span>

		<table id="uploadTbl" style="border-style:none; margin-top:10px; margin-left:20px">
			<tr>
		        <td>
		        	Browse for the document file on your computer, then click <a href="javascript: UploadDoc()">here</a>.<br>
		        	<span style="padding-left:10px; color:red"><b>Any file with same name will be overwritten.</b></span>
				</td>
		    </tr>
			<tr>
		    	<td style="padding-top:15px; padding-left:10px">
		        	<input type="file" accept=".pdf" name="upload_file" id="upload_file" size="50">
		        </td>
		    </tr>
	    </table>
	</div>
</div>

<div id="caSpecs" style="margin-top:20px; padding:5px">
	<p id="caSpecsTitle" class="adiblue" style="font-weight:bold; font-size:larger;
			margin-top:0px; margin-bottom:10px">
		Step 3 - Which associations should have this document?
	</p>
	<table style="border-style: none; border-spacing: 0px; padding: 0px; margin-left:10px">
		<tr>
			<td>Association Type</td>
			<td style="vertical-align:middle">
				<select name="ca_type" id="ca_type" onchange="Changed()"><?php
					OptionsFromArray2($aryType, $ca_type);?>
				</select><?php
				if ($cam_state == "NV") { ?>
					<span class="adiblue" style="padding-left:25px; font-size:80%">
						LMA's will be included in "All Associations".
					</span><?php
				} ?>
			</td>
		</tr>

		<tr>
			<td style="padding-top:5px; padding-right:20px">Association Relationship</td>
			<td style="padding-top:5px">
				<select name="ca_relationship" id="ca_relationship" onchange="Changed()"><?php
					OptionsFromArray2($aryRel, $ca_relationship);?>
				</select>
			</td>
		</tr>
	</table>
</div>

<div id="docSpecs" style="margin-top:20px; padding:5px">
	<p class="adiblue" style="font-weight:bold; font-size:larger; margin-top:0px; margin-bottom:10px">
		Step 4 - Enter the document's specifications:
	</p>
	<table style="border-style: none; border-spacing: 0px; padding: 0px; margin-left:15px">
	     <tr>
	    	<td style="width: 100px; height: 50px">Classification</td>
	    	<td style="text-align:center">
	    		<span style="float:left; padding-right:25px">Group&nbsp;
				<select name="doc_group" id="doc_group" onchange="ChangedGroup()" >
				<option value="-"<?php if ($doc_group == "-") echo ' selected';?>>(Select)</option>
	            <?php
					$sql = "SELECT lu_value, lu_text FROM lu_document_groups "
						.	"WHERE list_order > 9 "
						.	"ORDER BY list_order";
					OptionsFromQuery($sql, 0, 1, $doc_group);
				?>
	            </select></span>

	            Type&nbsp;
				<select name="doc_type" id="doc_type" onchange="ChangedType()" >
	            <option value="(Select)"
	            	<?php if ($doc_type == '(Select)') echo ' selected';?>>(Select)</option>
	            <?php
					$sql = "SELECT DISTINCT newdoc_type FROM lu_document_info "
						.  'WHERE newdoc_group = "' . $doc_group . '" '
						.  "ORDER BY newdoc_type";
					OptionsFromQuery($sql, 0, 0, $doc_type);
				?>
	            </select>

				<span style="float:right; padding-left:25px">Name&nbsp;
					<select name="doc_name" id="doc_name" onchange="ChangedName()" >
			            <option value="(Select)"
			            	<?php if ($doc_name == '(Select)') echo ' selected';?>>(Select)</option>
			            <?php
						$sql = "SELECT DISTINCT newdoc_name FROM lu_document_info "
							.  'WHERE newdoc_group = "' . $doc_group . '"'
							.  ' AND newdoc_type = "' . $doc_type . '" '
							.  "ORDER BY newdoc_name";
						OptionsFromQuery($sql, 0, 0, $doc_name);?>
	            	</select>
	            </span>
			</td>
	    </tr>

	    <tr>
	    	<td style="vertical-align: top">Description&nbsp;</td>
	        <td style="vertical-align:top">
	        	<?php TextAreaCreate("doc_desc", $doc_desc, 50);?>
	        	<span style="display:none">Number of Pages&nbsp;
					<input type="text" name="doc_pages" id="doc_pages" size="2"
					value="<?php echo $doc_pages;?>" onchange="Changed()" />
				</span>
	    	</td>
	    </tr>
	    <tr><td colspan="2" style="height: 15px"></td></tr>

		<tr id="boxesrow">
	    	<td style="vertical-align: top">Include With&nbsp;</td>
	        <td colspan="2" style="vertical-align: top">
	<?php	$items = 0;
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
				if ($items == 6) {
					echo '<br>';
					$items = 0;
				} ?>
	        	<input type="checkbox" name="ckE" id="ckE" onclick="ChangedInclude()" <?php
				if (strpos($doc_include, "|E|") !== false) echo 'checked ';?>/>
	            Escrow&nbsp;&nbsp;
	<?php	}
			if (array_search("Lender", $aryProducts) !== false) {
				$items++;
				if ($items == 6) {
					echo '<br>';
					$items = 0;
				} ?>
	        	<input type="checkbox" name="ckL" id="ckL" onclick="ChangedInclude()" <?php
				if (strpos($doc_include, "|L|") !== false) echo 'checked ';?>/>
	            Lender&nbsp;&nbsp;
	<?php	}
			if (array_search("Custom", $aryProducts) !== false) {
				$items++;
				if ($items == 6) {
					echo '<br>';
					$items = 0;
				} ?>
	        	<input type="checkbox" name="ckX" id="ckX" onclick="ChangedInclude()" <?php
				if (strpos($doc_include, "|X|") !== false) echo 'checked ';?>/>
	            Custom&nbsp;&nbsp;
	<?php	}
			if (array_search("Updated Disclosure", $aryProducts) !== false) {
				$items++;
				if ($items == 6) {
					echo '<br>';
					$items = 0;
				} ?>
	        	<input type="checkbox" name="ckUD" id="ckUD" onclick="ChangedInclude()" <?php
				if (strpos($doc_include, "|UD|") !== false) echo 'checked ';?>/>
	            Updated Disclosure&nbsp;&nbsp;
	<?php	}
			if (array_search("Updated Escrow", $aryProducts) !== false) {
				$items++;
				if ($items == 6) {
					echo '<br>';
					$items = 0;
				} ?>
	        	<input type="checkbox" name="ckUE" id="ckUE" onclick="ChangedInclude()" <?php
				if (strpos($doc_include, "|UE|") !== false) echo 'checked ';?>/>
	            Updated Escrow&nbsp;&nbsp;
	<?php	}
			if (array_search("Updated Lender", $aryProducts) !== false) {
				$items++;
				if ($items == 6) {
					echo '<br>';
					$items = 0;
				} ?>
	        	<input type="checkbox" name="ckUL" id="ckUL" onclick="ChangedInclude()" <?php
				if (strpos($doc_include, "|UL|") !== false) echo 'checked ';?>/>
	            Updated Lender&nbsp;&nbsp;<?php
		    } ?>
	        </td>
	    </tr>

		<tr>
			<td colspan="2" style="padding-top:20px">
				Does this document require periodic review or updating?&nbsp;&nbsp;
				<input type="radio" name="doc_review" id="doc_review" value="Y" <?php
					if ($doc_review == "Y") echo 'checked ';?>onclick="ChangedReview()"/>Yes&nbsp;
				<input type="radio" name="doc_review" id="doc_review" value="N" <?php
					if ($doc_review == "N") echo 'checked ';?>onclick="ChangedReview()"/>No
			</td>
		</tr>
	    <tr id="review1Row">
	        <td style="padding-top:5px">Review Date</td>
	        <td colspan="2" style="padding-top:5px">
	        	<input type="text" name="doc_review_date" id="doc_review_date" size="11"
	        		onchange="ChangedReviewDate()"
	        		value="<?php
	        		if (GoodDate($doc_review_date)) echo date('M j, Y', strtotime($doc_review_date));
	        		else echo '';?>" />
	            <script type="text/javascript">
	            new tcal ({
	                'formname': 'adiDocUpdate',
	                'controlname': 'doc_review_date',
	                'id': 'nextreview'
	            });
	            </script>
		    	<span class="adiblue" style="vertical-align:middle; font-size:80%; padding-left:10px">
		    		Format as 'Jan 1 2018',&nbsp;&nbsp;'1/1/2018',&nbsp;&nbsp;or&nbsp;&nbsp;'2018-01-01'.
		    	</span>
		    </td>

		</tr>
		<tr id="review2Row">
			<td style="padding-top:5px; text-align:center"><b><u>or</u></b>&nbsp;&nbsp;</td>
			<td colspan="2" style="padding-top:5px">
	            <span class="adiblue" style="vertical-align:middle; font-size: 80%; padding-right:20px">
	            	Have the date calculated for you:&nbsp;&nbsp;
	            </span>
				Review In&nbsp;
	    		<select name="doc_interval" id="doc_interval" onchange="ChangedReviewInterval()"><?php
					OptionsFromArray2($aryIntervals, $doc_interval);?>
	        	</select>
				&nbsp;Months
	        </td>
	    </tr>
	    <tr id="expiresRow">
	        <td colspan="2" style="padding-top:20px">
	        	<input type="checkbox" id="ckExpires" name="ckExpires" onclick="ChangedExpire()" <?php
				if (GoodDate($doc_expires)) echo "checked";?> />
	            Stop including this document after:
	        	<span id="neverexpires" style="padding-left:20px">
	        		(Never)
	           	</span>
	           	<span id="doesexpire" style="padding-left:20px">
	            	<input type="text" name="doc_expires" id="doc_expires" size="11" onchange="Changed()"
	            		value="<?php
		            if (GoodDate($doc_expires)) echo date('M j, Y', strtotime($doc_expires));
		            else echo '';?>" />
		            <script type="text/javascript">
		            new tcal ({
		                'formname': 'adiDocUpdate',
		                'controlname': 'doc_expires',
		                'id': 'expires'
		            });
		            </script>
		        </span>
	        </td>
	    </tr>
	</table>
</div>

<table style="width:500px; border-style:none; margin-top:30px; margin-bottom:50px">
	<tr>
		<td colspan="2" id="goMsg" style="text-align:center; color:red;
			font-weight:bold; padding-bottom:10px">
			message
		</td>
	</tr>
	<tr>
		<td style="text-align:center; width:33%">
			<input id="goBtn" type="button" value="Execute" onclick="SubmitIt('doit')" />
		</td>
		<td style="text-align:center; width:33%">
			<input type="button" id="exitBtn" value="Exit"
				onclick="window.location.replace('adiDocList.php')" />
		</td>
	</tr>
</table>

<script type="text/javascript">

	Changed(true);

	var a = <?php echo $recs_found;?>;
	var b = <?php echo $recs_updated;?>;
	var c = <?php echo $recs_added;?>;
	var d = <?php echo $recs_deleted;?>;
	var e = <?php echo $docs_deleted;?>;
	var f = <?php echo $docs_copied;?>;

	var recs = a + b + c + d + e + f;
	var actn = 	document.getElementById('action').value;
	var msg = "<?php echo $msg;?>";

	document.getElementById("uploadTbl").style.display = "none";
//	document.getElementById("goBtn").disabled = true;

	if (recs > 0 || actn == "success") {
		document.getElementById('totalsDiv').style.display = "";
	} else {
		document.getElementById('totalsDiv').style.display = "none";
	}
	if (actn == "success") document.getElementById('success').style.display = "";
	else document.getElementById('success').style.display = "none";
	document.getElementById('action').value = '';

	if (msg > '') alert(msg);

	var tst = <?php echo $docs_deleted + $docs_copied + $recs_updated + $recs_found + $recs_deleted +$recs_added;?>;

	if (tst > 0) {
		document.getElementById('totalsDiv').tabIndex = -1;
		document.getElementById('docFiles').tabIndex = 0;
		document.getElementById('caSpecs').tabIndex = 0;
		document.getElementById('docSpecs').tabIndex = 0;
		document.getElementById('totalsDiv').focus();

	} else {
		var fcs = document.getElementById('focusAt').value;
		if (fcs > '') {
			document.getElementById(fcs).focus();
			document.getElementById('focusAt').value = '';
		}
	}

</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
