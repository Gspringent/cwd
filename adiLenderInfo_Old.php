<?php
include_once("adiInclude.php");
SessionSet(false, "adiLenderInfo");

/*
	NOTE! This page should only be accessed by System Admins!

	2024-08-09 - Replaced ADI emails with new ones.
*/


// Test for active session and access rights:
if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("Lender Form Info: Restricted access.");

// Set variables.
if (isset($_GET['new'])) {
	$newdoc = "Y";
	$lender_id = -1;
	$_SESSION['sn_lender'] = -1;

} elseif (isset($_SESSION['sn_lender'])) {
	$lender_id = $_SESSION['sn_lender'];
	$newdoc = NullPost('newdoc', "N");

} else {
	die("Lender Form Info: ID from session is required.");
}

$ut = $_SESSION['sn_user_type'];
if ($ut == "System Admin") {
	$canEdit = true;
} else {
	if (stripos($_SESSION['sn_user_email'], "resaledocpro.com") === false) {
		die("You do not have user rights to view this page.");
	}
	$canEdit = false;
}

$allowliveupdate = false;
$updatemsg = '';
$upt	= "Y";
$err 	= '';
$msg 	= '';
$lnk 	= '';
$uploadedBy	= 'N';			// a document was uploaded successfully
$filelink   = '';
$filethere 	= "A";  		// n/a
$draftlink	= '';
$draftthere = "A";
$samplelink = '';
$samplethere= "A";
$newfullpath = '';

$action 	= NullPost('action', '');
$saved  	= NullPost('saved', "Y");
$selected 	= NullPost('selected', -1);
$viewtype	= NullPost('viewtype', '');
$uploadtype = NullPost('uploadtype', '');

$aryFormats = array();
	$aryFormats['R'] = "Radio Buttons";
	$aryFormats['L'] = "Pull-Down List";
	$aryFormats['TT'] = "Tiny Text";
	$aryFormats['TS'] = "Short Text";
	$aryFormats['TM'] = "Medium Text";
	$aryFormats['TL'] = "Long Text";
	$aryFormats['I']  = "0 decimals";
	$aryFormats['N1'] = "1 decimal";
	$aryFormats['N2'] = "2 decimals";
	$aryFormats['N3'] = "3 decimals";
	$aryFormats['D'] = "Dollar Amount";
	$aryFormats['P'] = "Percentage";
	$aryFormats['H'] = "Heading";

// Navigation
PagePut("adiLenderInfo.php");

$conn = ConnectDB();

// Initialize, Post or Fetch the data.
if (isset($_GET['new'])) {
	$lender_active 		= "Y";
	$lender_short		= "";
	$lender_name 		= "";
	$lender_form 		= "";
	$lender_file 		= "";
	$lender_version		= "";
	$lender_pages 		= 0;
	$lender_ca_types	= 'A';
	$lender_date		= "";
	$lender_phasing 	= "";
	$lender_blank_na	= "";
	$lender_last_update = '';
	$lender_last_install = '';
	$lender_last_final 	= '';
	$saved				= "N";

} elseif (isset($_POST['lender_id'])) {

	$lender_id 		= $_POST['lender_id'];
	$lender_active 	= NullPost('lender_active', "Y");
	$lender_short	= NullPost('lender_short');
	$lender_name 	= NullPost('lender_name');
	$lender_form 	= NullPost('lender_form');
	$lender_version	= NullPost('lender_version');
	$lender_file 	= $_POST['lender_file'];
	$lender_pages 	= NullPost('lender_pages', 0);
	$lender_ca_types = NullPost('lender_ca_types', 'A');
	$lender_date	= $_POST['lender_date'];
	$lender_phasing = NullPost('lender_phasing');
	$lender_blank_na= NullPost('lender_blank_na');
	$lender_last_install = NullPost('lender_last_install');
	$lender_last_update = NullPost('lender_last_update');
	$lender_last_final = NullPost('lender_last_final');

} else {		// get from table.

	$sql = 'SELECT * FROM lender_forms WHERE lender_id = ' . $lender_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve form information.  Please try again later.<br>"
		. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;"
		. mysqli_error($conn) . '<br>' . $sql;
	} else {
		// Get the data.
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		$saved = 'Y';
		mysqli_free_result($qry);
	}
}

$formats = 0;
if ($err == '') {
	$sql = 'SELECT COUNT(*) FROM lender_formats WHERE fmt_lender = ' . $lender_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve special formats information.  Please try again later.<br>"
		. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;"
		. mysqli_error($conn) . '<br>' . $sql;
	} else {
		// Get the data.
		$row = mysqli_fetch_row($qry);
		$formats = $row[0];
		mysqli_free_result($qry);
	}
}

// Validate
if ($action == "upload" && $_FILES["newFile"]["error"] > 0) {
	switch ($_FILES["newFile"]["error"]) {
		case 1: $msg = "The file you are trying to upload is too large.  If it is a scanned document, \\n"
					. "try scanning it at a lower resolution or scanning a 'cleaner' copy. (1)";
				break;
		case 2: $msg = "The file you are trying to upload is too large.  If it is a scanned document, \\n"
					. "try scanning it at a lower resolution or scanning a 'cleaner' copy. (2)";
				break;
		case 3: $msg = "Only part of the file was uploaded.  This could be caused by a temporary drop \\n"
					. "in your Internet connection to our server.  Try the upload again.  If you get \\n"
					. "the same error, contact Tech Support.";
				break;
		case 8: $msg = "Only Adobe PDF documents may be uploaded.  Please convert the document to PDF \\n"
					. "and try the upload again.";
				break;
		default: $msg = "A system error is preventing you from uploading the form.  Please contact \\n"
					. "Tech Support for assistance.";
				break;
	}
	$action = '';
}

if ($err == '') {
	if ($action == 'save' || $action == 'upload'
	 || $action == 'enable' || $action == 'formats') {

		if (strlen($lender_short) < 3 || strlen($lender_short) > 32)
			$msg .= " - Short name must be between 3 and 32 characters.\\n";

		if (strlen($lender_name) < 5 || strlen($lender_name) > 64)
			$msg .= " - Institution's name must be between 5 and 64 characters.\\n"
				 .	"   - Name given was " . $lender_name . "\\n";

		if (strlen($lender_form) < 5 || strlen($lender_form) > 64)
			$msg .= " - Form name/ID must be between 6 and 64 characters.\\n";

		if (strlen($lender_version) == 0)
			$msg .= " - Version/Date is missing.  If not known, enter '(Unknown)'.\\n";

		if (strlen($lender_pages) == 0 || !is_numeric($lender_pages))
			$msg .= " - The number of pages is invalid.\\n";

		if (strlen($lender_ca_types) == 0)
			$msg .= " - You must select a CA Type for this form.\\n";

		if (strlen($lender_phasing) == 0)
			$msg .= " - The Phasing Info question must be answered.\\n";

		if (strlen($lender_blank_na) == 0)
			$msg .= " - The Blank if (n/a) question must be answered.\\n";

		if ($msg > '') {
			$msg = "Please correct the following input problems:\\n\\n" . $msg;
			$action = '';
		}
	}
}

if ($action == "upload" && $msg == '' && $err == '') {
	$filename = $_FILES["newFile"]["name"];
	$filetype = $_FILES["newFile"]["type"];
	$filesize = $_FILES["newFile"]["size"];
	$filetemp = $_FILES["newFile"]["tmp_name"];
	$filemax  = 1024 * 1024 * 10;  					// limiting to 10 meg.

	if ($uploadtype == "SmartForm") $filepath = $siteroot . "/lenderforms";
	elseif ($uploadtype == "Draft")	$filepath = $siteroot . "/lenderdrafts";
	elseif ($uploadtype == "Sample")$filepath = $siteroot . "/samples";

	// See if folder exists.  If not, create it.
	if (!file_exists($filepath)) {
		if (!mkdir($filepath, 0777, true)) {
			$err .= "No " . $uploadtype . "s folder.  Cannot continue.";
		}
	}
	clearstatcache(true);

	if ($err == '') {
		if ($filetype != "application/pdf" && $filetype != "application/x-download") {
			$msg .= "Only PDF documents are accepted.\\n";
		}

		if ($filesize > $filemax) {
			$msg .= "The file you are trying to upload is too large.\\n";
		}

		if ($msg == '') {
			$newfullpath = $filepath . "/" . $lender_file;

			// Test for duplicates already completed.  To prevent possible error, delete any old file of same name.
			if (file_exists($newfullpath)) {
				if (!unlink($newfullpath))
				$err .= "Unable to delete old file with same name.  Cannot continue.";
			}
			clearstatcache(true);
		}

		if ($err == '') {
			if (move_uploaded_file($filetemp, $newfullpath)) {
				if ($uploadtype == "SmartForm") {
					$lender_date = date('Y-m-d H:i:s', time());
					$lender_last_final = $filename;
				}
			} else {
				$err .= "Unable to save uploaded file.";
				$action = '';
			}
		}
		clearstatcache(true);
	} // end of no error when testing for folder
} // end of action = upload

if ($err == '' && $lender_file > '') {
	if (file_exists($siteroot . "/lenderforms/" . $lender_file)) {
		$filethere = "Y";
		$filelink = "/lenderforms/" . $lender_file;
	} else {
		$filethere = "N";
	}
	clearstatcache(true);

	if (file_exists($siteroot . "/lenderdrafts/" . $lender_file)) {
		$draftthere = "Y";
		$draftlink = "/lenderdrafts/" . $lender_file;
	} else {
		$draftthere = "N";
	}
	clearstatcache(true);

	if (file_exists($siteroot . "/samples/" . $lender_file)) {
		$samplethere = "Y";
		$samplelink = "/samples/" . $lender_file;
	} else {
		$samplethere = "N";
	}
	clearstatcache(true);
}

if ($msg == '' && $err == '' && $action == 'liveupdate') {
	$msg = "The Live system update was NOT successful! The following error occurred:\\n\\n";
	$success = true;
	// Insert/replace the record in the live database
	$sql = "REPLACE INTO adi.lender_forms "
		.	"SELECT * FROM aditest.lender_forms "
		.	"WHERE aditest.lender_forms.lender_id = " . $lender_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$msg .= "Failed to insert/update settings for form.";
		trigger_error("Failed when inserting/updating live system data: "
			. mysqli_error($conn) . '  SQL: ' . $sql);
		$success = false;
	}

	if ($success) {
		// delete any Special Questions in the live system.
		$sql = "DELETE FROM adi.lender_questions "
			.	"WHERE adi.lender_questions.ques_lender = " . $lender_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$msg .= "Failed when removing old special questions in live system.";
			trigger_error("Failed when removing old special questions from live system: "
				. mysqli_error($conn) . '  SQL: ' . $sql);
			$success = false;
//		} else {
//			echo 'Removed ' . mysqli_affected_rows($conn) . '<br>';
		}
	}

	if ($success) {
		// add the lender questions from test to live.
		// NOTE: the primary keys will be different!
		$sql = "INSERT INTO adi.lender_questions "
			.	"SELECT '',"
			.	" aditest.lender_questions.ques_lender,"
			.	" aditest.lender_questions.ques_listorder,"
			.	" aditest.lender_questions.ques_field,"
			.	" aditest.lender_questions.ques_indent,"
			.	" aditest.lender_questions.ques_title,"
			.	" aditest.lender_questions.ques_text,"
			.	" aditest.lender_questions.ques_format,"
			.	" aditest.lender_questions.ques_options,"
			.	" aditest.lender_questions.ques_width,"
			.	" aditest.lender_questions.ques_lines,"
			.	" aditest.lender_questions.ques_blanked,"
			.	" aditest.lender_questions.ques_blanked_field,"
			.	" aditest.lender_questions.ques_forced,"
			.	" aditest.lender_questions.ques_dflt,"
			.	" aditest.lender_questions.ques_dflt_PHP,"
			.	" aditest.lender_questions.ques_reqd,"
			.	" aditest.lender_questions.ques_submit,"
			.	" aditest.lender_questions.ques_disable,"
			.	" aditest.lender_questions.ques_skip,"
			.	" aditest.lender_questions.ques_skip_PHP "
			.	"FROM aditest.lender_questions "
			.	"WHERE aditest.lender_questions.ques_lender = " . $lender_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$msg .= "Failed when adding special questions to live system.";
			trigger_error("Failed when adding special questions to live system: "
				. mysqli_error($conn) . '  SQL: ' . $sql);
			$success = false;
//		} else {
//			echo "Added " . mysqli_affected_rows($conn) . '<br>';
		}
	}

	if ($success) {
		// delete any special formats
		$sql = "DELETE FROM adi.lender_formats "
			.	"WHERE adi.lender_formats.fmt_lender = " . $lender_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$msg .= "Failed when removing old special formats in live system.";
			trigger_error("Failed when removing old special formats from live system: "
				. mysqli_error($conn) . '  SQL: ' . $sql);
			$success = false;
		}
	}

	if ($success) {
		// add the format records
		$sql = "INSERT INTO adi.lender_formats "
			.	"SELECT '',"
			.	" aditest.lender_formats.fmt_lender,"
			.	" aditest.lender_formats.fmt_field,"
			.	" aditest.lender_formats.fmt_ques,"
			.	" aditest.lender_formats.fmt_width,"
			.	" aditest.lender_formats.fmt_lines,"
			.	" aditest.lender_formats.fmt_blanked,"
			.	" aditest.lender_formats.fmt_blanked_field,"
			.	" aditest.lender_formats.fmt_forced "
			.	"FROM aditest.lender_formats "
			.	"WHERE aditest.lender_formats.fmt_lender = " . $lender_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$msg .= "Failed when adding special formats to live system.";
			trigger_error("Failed when adding special formats to live system: "
				. mysqli_error($conn) . '  SQL: ' . $sql);
			$success = false;
		}
	}

	if ($success) {
		// copy the 3 documents
		$livepath = "D:/WWWRoot/ADI/";
		$testpath = "D:/WWWRoot/ADITest/";

		$fary = array("lenderforms/", "lenderdrafts/", "samples/");
		foreach($fary as $ele) {
			$livedoc = $livepath . $ele . $lender_file;
			$testdoc = $testpath . $ele . $lender_file;
			$del = true;
			if (is_file($livedoc)) {
				if (!unlink($livedoc)) {
					if ($ele == "lenderforms/") 	 $txt = "SmartForm";
					elseif ($ele == "lenderdrafts/") $txt = "Draft";
					else $txt = "Sample";
					$msg .= "Could not delete old " . $txt . " from Live system.\\n";
					trigger_error("Could not delete old form '" . $lender_name
						. "' from Live system.");
					$del = false;
					$success = false;
					break;
				}
			}
			clearstatcache(true);

			if ($del) {
				if (!copy($testdoc, $livedoc)) {
					if ($ele == "lenderforms/") $txt = "SmartForm";
					elseif ($ele == "lenderdrafts/") $txt = "Draft";
					else $txt = "Sample";
					$msg .= "Failed to copy " . $txt . " to Live system.\\n";
					trigger_error("Could not copy form '" . $lender_name
						. "' to Live system.");
					$success = false;
					break;
				}
			} // end of del = true
		} // end of foreach
	} // end of success = true

	$str = date('Y-m-d H:i:s', time());
	if ($success) {
		// update the install dates.
		$sql = 'UPDATE aditest.lender_forms '
			.	"SET aditest.lender_forms.lender_last_install = '" . $str . "' "
			.	"WHERE aditest.lender_forms.lender_id = " . $lender_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$msg .= "Failed when updating last install date in test system.";
			trigger_error("Failed when updating last install date in test system: "
				. mysqli_error($conn) . '  SQL: ' . $sql);
			$success = false;
		}
	}
	if ($success) {
		// update the install dates.
		$sql = 'UPDATE adi.lender_forms '
			.	"SET adi.lender_forms.lender_last_install = '" . $str . "' "
			.	"WHERE adi.lender_forms.lender_id = " . $lender_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$msg .= "Failed when updating last install date in live system.";
			trigger_error("Failed when updating last install date in live system: "
				. mysqli_error($conn) . '  SQL: ' . $sql);
			$success = false;
		}
	}

	if ($success) {
		$msg = "The SmartForm was installed on the live system.";
		$lender_last_install = $str;
	} else {
		$msg .= "\\n\\nContact Tech Support with the message above.";
	}
} // end of update live site.

if ($msg == '' && $err == '' && $action == 'disable' && $lender_id > 0) {
	$sql = 'UPDATE lender_forms SET lender_active = "N", lender_last_update = NOW() '
		.	'WHERE lender_id = ' . $lender_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$action = '';
		$err = "Failed to deactivate lender form:<br>" . mysqli_error($conn);
	} else {
		$action = 'cancel';
		$msg = 'The form has been deactivated.';
	}
}

if ($msg == '' && $err == '' && $action == 'enable' && $lender_id > 0) {
	$sql = 'UPDATE lender_forms SET lender_active = "Y", lender_last_update = NOW() '
		.	'WHERE lender_id = ' . $lender_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$action = '';
		$err = "Failed to activate lender form:<br>" . mysqli_error($conn);
	} else {
		$action = 'cancel';
		$msg = 'The form has been re-activated.';
	}
}

if (($action == "save" || $action == "upload" || $action == "fanniefull")
 && $msg == '' && $err == '')	{	// Add/Save the record.
	if ($lender_id == -1) {
		// This is a new record.
		// See if the new file's name is already in use.
		$sql = 'SELECT COUNT(*) FROM `lender_forms` '
			.	'WHERE lender_file = "' . $lender_file . '"';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Could not verify that new form's file name is not already in use.<br>Error: "
				. mysqli_error($conn) . '<br>SQL was: ' . $sql;
		} else {
			$row = mysqli_fetch_row($qry);
			if ($row[0] > 0) {
				$msg = "File names cannot be duplicated and another form is already using the "
					. "name entered. Please enter a different name.";
			}
			mysqli_free_result($qry);
		}

		$updttime = date('Y-m-d H:i:s', time());
		if ($msg == '') {
			$sql = 'INSERT INTO `lender_forms` ( '
				.	'lender_active, lender_short, lender_name, lender_form, '
				.	'lender_version, lender_file, lender_pages, lender_ca_types, '
				.	'lender_date, lender_phasing, lender_blank_na, '
				.  'lender_last_install, lender_last_update, lender_last_final ) '
			  . 'VALUES ( '
			  . '"N", '
			  . '"' . SavePrep($lender_short) . '", '
			  . '"' . SavePrep($lender_name) . '", '
			  . '"' . SavePrep($lender_form) . '", '
			  . '"' . SavePrep($lender_version) . '", '
			  . '"' . SavePrep($lender_file) . '", '
			  . '"' . SavePrep($lender_pages) . '", '
			  . '"' . SavePrep($lender_ca_types) . '", '
			  . 'NOW(), '
			  . '"' . $lender_phasing . '", '
			  . '"' . $lender_blank_na . '", '
			  . "NULL, '" . $updttime . "', "
			  . '"' . $lender_last_final . '" )';

			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$err = "Form successfully uploaded, but unable to add record.<br>Error: " . mysqli_error($conn)
					 . '<br>SQL was: ' . $sql;
			} else {
				$lender_id = mysqli_insert_id($conn);
				$_SESSION['sn_lender'] = $lender_id;
				$newdoc = "N";
				$saved = "Y";
				$action = "";
				$msg = "The new form was successfully uploaded and saved.\\n\\n";
				$lender_last_update = $updttime;
			}
		} // end of not duplicate file name

	} else {		// Update an existing record.
		if (!GoodDate($lender_last_install)) $last_install = "NULL";
		else $last_install = "'" . date('Y-m-d H:i:s', strtotime($lender_last_install)) . "'";
		$updated = date('Y-m-d H:i:s', time());

		$sql = 'UPDATE `lender_forms` SET '
		  . 'lender_active = "' 	. $lender_active . '", '
		  . 'lender_short = "'		. SavePrep($lender_short) . '", '
		  . 'lender_name = "' 		. SavePrep($lender_name) . '", '
		  . 'lender_form = "' 		. SavePrep($lender_form) . '", '
		  . 'lender_version = "' 	. SavePrep($lender_version) . '", '
		  . 'lender_file = "' 		. SavePrep($lender_file) . '", '
		  . 'lender_pages = "' 		. SavePrep($lender_pages) . '", '
		  . 'lender_ca_types = "'	. SavePrep($lender_ca_types) . '", '
		  . "lender_date = '" 		. date('Y-m-d H:i:s', strtotime($lender_date)) . "', "
		  . 'lender_phasing = "'	. $lender_phasing . '", '
		  . 'lender_blank_na = "' 	. $lender_blank_na . '", '
		  . 'lender_last_install = ' . $last_install . ", "
		  . "lender_last_update = '" . $updated . "', "
		  . 'lender_last_final = "'	. $lender_last_final . '" '
		  . "WHERE lender_id = "	. $lender_id;

		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed to update form data.";
			trigger_error("Could not update form data:\n  Err:" . mysqli_error($conn)
				. "\n  SQL: " . $sql . "\n");
		} else {
			$saved = 'Y';
			$newdoc = 'N';
			$lender_last_update = $updated;
		}

		if ($err == '' && $action == "fanniefull") {

			if ($lender_phasing != 'Y') {
				$sql = 'UPDATE `lender_forms` SET lender_phasing = "Y" '
					.	'WHERE lender_id = ' . $lender_id;
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					$err = "Failed to update lender_phasing.";
					trigger_error("Failed to update lender_phasing:\n  Err: "
						. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
				}
			}
			if ($err == '') {
				$sql = 'DELETE FROM lender_questions WHERE ques_lender = ' . $lender_id;
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					$err = "Could not delete old Special Questions.";
					trigger_error("Could not delete old Special Questions:\n  Err: "
						. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
				}
			}
			if ($err == '') {
				$sql = 'INSERT INTO lender_questions '
					.	'SELECT "", ' . $lender_id . ', fannie_questions.* '
					.	'FROM fannie_questions';
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					$err = "Could add Fannie Full Special Questions.";
					trigger_error("Could not add Fannie Full Special Questions:\n  Err: "
						. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
				}
			}

			if ($err == '') {
				$sql = 'DELETE FROM lender_formats WHERE fmt_lender = ' . $lender_id;
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					$err = "Could not delete old Special Formats.";
					trigger_error("Could not delete old Special Formats:\n  Err: "
						. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
				}
			}
			if ($err == '') {
				$sql = 'INSERT INTO lender_formats '
					.	'SELECT "", ' . $lender_id . ', fannie_formats.* '
					.	'FROM fannie_formats';
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					$err = "Could add Fannie Full Special Formats.";
					trigger_error("Could not add Fannie Full Special Formats:\n  Err: "
						. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
				}
			}
			if ($err == '') $msg = "The Fannie Full items were installed successfully.";
		} // end of fannie full logic

		$action = '';

	} // end of else update
} // end of test of cmdSave

// Live system updates may only be done from the Test system.
if ($err == '' && $canEdit
//		&& stripos($siteroot, 'test') !== false
		&& $saved == 'Y'
		&& $lender_active > '' && $lender_short > '' && $lender_name > ''
		&& $lender_form > '' && $lender_version > '' && $lender_file > ''
		&& $lender_pages > '' && $lender_ca_types > ''
		&& $lender_date > '' && $lender_phasing > ''
		&& is_file($siteroot . '/lenderforms/' . $lender_file)
		&& is_file($siteroot . '/lenderdrafts/' . $lender_file)
		&& is_file($siteroot . '/samples/' . $lender_file))	{
	$allowliveupdate = true;
}

if ($ut == "System Admin") $allowliveupdate = true;

if (!$allowliveupdate && $canEdit) {
// && stripos($siteroot, 'test') !== false) {
	$updatemsg = "(Live system cannot be updated until ";
	if (!$saved == 'Y') {
		$updatemsg .= 'changes have been saved.)';
	} elseif (!$lender_active > '' || !$lender_short > '' || !$lender_name > ''
		|| !$lender_form > '' || !$lender_version > '' || !$lender_file > ''
		|| !$lender_pages > '' || !$lender_ca_types > '' || !$lender_date > ''
		|| !$lender_phasing > '') {
		$updatemsg .= 'all fields have been completed.)';
	} elseif (!is_file($siteroot . '/lenderforms/' . $lender_file)
		|| !is_file($siteroot . '/lenderdrafts/' . $lender_file)
		|| !is_file($siteroot . '/samples/' . $lender_file)) {
		$updatemsg .= 'all forms have been uploaded.)';
	}
}

if (GoodDate($lender_last_install)) $lender_last_install = date('Y-m-d H:i:s', strtotime($lender_last_install));
else $lender_last_install = "";
if (GoodDate($lender_last_update)) $lender_last_update = date('Y-m-d H:i:s', strtotime($lender_last_update));
else $lender_last_update = "";


if ($action == 'formats') {
	$lnk = "adiLenderFormatsList.php";
	$action = 'goto';
}

if ($action == "selected") {
	$lnk = "adiLenderQuestionInfo.php?id=" . $selected;
	$action = "goto";
}

if ($action == "new") {
	$lnk = "adiLenderQuestionInfo.php?id=-1";
	$action = "goto";
}

if ($action == "cancel") {
	$lnk = PagePop();
	$action = "goto";
}

if ($action == "home") {
	$lnk = "adiMain.php";
	$action = "goto";
}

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
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Cache-control" content="no-cache">

<title>Lender SmartForm</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">
<!--hide

var msg = "<?php echo $msg;?>";
var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";

if (msg > '') alert(msg);

if (actn == "goto" && lnk > '') window.location.replace(lnk);

function AskCancel()
{
	var saved = document.getElementById("saved").value;
	if (saved == 'N') {
		if (confirm("Click OK to abandon your changes or Cancel to return to the form.")) SubmitIt('cancel');
	} else {
		SubmitIt('cancel');
	}
}

function Changed(firstpass)
{
	if (firstpass == undefined) firstpass = "N";
	var canEdit = "<?php if ($canEdit) echo 'Y'; else echo 'N';?>";

	if (canEdit == 'N') {
		document.getElementById("cmdSave").style.display = "none";
		document.getElementById("cmdCancel").value = "Close";
		return;
	}

	if (firstpass == "N") document.getElementById('liveInstall').style.display = "none";

	document.getElementById("saved").value = firstpass;
	document.getElementById("cmdSave").disabled = false;
	document.getElementById("cmdCancel").disabled = false;
	document.getElementById("cmdContinue").disabled = false;
	document.getElementById("cmdNoAdd").disabled = false;

	var a = ['lender_short', 'lender_name', 'lender_form', 'lender_version', 'lender_file'];
	var good = true;

	for (i=0; i<5; i++) {
		ctl = document.getElementById(a[i]);
		if (ctl.value > '') {
			ctl.style.backgroundColor = "white";
		} else {
			ctl.style.backgroundColor = "yellow";
			good = false;
		}
	}
	ctl = document.getElementById('lender_pages');
	if (ctl.value > 0) {
		ctl.style.backgroundColor = "white";
	} else {
		ctl.style.backgroundColor = "yellow";
		good = false;
	}

	if (!(good)) {
		document.getElementById("cmdSave").disabled = true;
		document.getElementById("cmdContinue").disabled = true;
	}
}

function ChangedType(code)
{
	if (code == undefined) code = '';
	var txt = '';
	var A = document.getElementById('typeA').checked;
	var C = document.getElementById('typeC').checked;
	var L = document.getElementById('typeL').checked;
	var O = document.getElementById('typeO').checked;
	var P = document.getElementById('typeP').checked;

	if (code == 'A') {
		document.getElementById('typeC').checked = false;
		document.getElementById('typeL').checked = false;
		document.getElementById('typeO').checked = false;
		document.getElementById('typeP').checked = false;
	} else {
		if ((C && code == "C") || (L && code == "L")
		 || (O && code == "O") || (P && code == "P")) {
			document.getElementById('typeA').checked = false;
		}
	}

	// reload values
	var A = document.getElementById('typeA').checked;
	var C = document.getElementById('typeC').checked;
	var L = document.getElementById('typeL').checked;
	var O = document.getElementById('typeO').checked;
	var P = document.getElementById('typeP').checked;

	if (!A && !C && !L && !O && !P) {
		alert("Please select at least one association type.");
		document.getElementById('lender_ca_types').value = '';
	} else if (A) {
		document.getElementById('lender_ca_types').value = 'A';
	} else {
		if (C) txt += "|C";
		if (L) txt += "|L";
		if (O) txt += "|O";
		if (P) txt += "|P";
		txt	= txt.substring(1,99);
		document.getElementById('lender_ca_types').value = txt;
	}
	Changed();
}

function CleanFileName(oldname)
{
	if (oldname == undefined) oldname = document.getElementById('lender_file').value;

	if (oldname.length == 0) return;

	if (document.getElementById('newdoc').value == "Y") {
		var ary = oldname.split("");
		var outstr = '';
		for(x=0; x<ary.length; x++) {
			tst = ary[x];
			if (tst == "/") {
				outstr += "-";
			} else if (tst == " " || tst == "-" || tst == "."
			|| (tst >= "0" && tst <= "9")
			|| (tst >= "A" && tst <= "[")
			|| tst == "]" || tst == "_"
			|| (tst >= "a" && tst <= "z")) {
				outstr += tst;
			}
		}
		while (outstr.indexOf("  ") > -1) {
			outstr = outstr.replace("  ", " ");
		}
		outstr = trim(outstr);
		tst = outstr.substr(outstr.length - 4);
		tst = tst.toLowerCase();
		if (!(tst == ".pdf")) outstr += ".pdf";

		document.getElementById('lender_file').value = outstr;
		Changed();
	}
}

function ChangedName(ctlid)
{
	if (ctlid == undefined) return;

	var ctlold = document.getElementById('old_' + ctlid);
	var ctlnew = document.getElementById(ctlid);

	// if previously blank, force proper case.
	if (!(ctlold.value > '')) {
		ctlnew.value = trim(PCase(ctlnew.value));
		ctlold.value = ctlnew.value;
	}

/* Dropped per Vivian 2017-02-16
	// Update the file name for new uploads only.
	if (document.getElementById('newdoc').value == "Y") {
		var txt1 = document.getElementById('lender_name').value;
		var txt2 = document.getElementById('lender_form').value;
		var txt = txt1;
		if (txt2 > '') txt += " " + txt2;
		txt += ".pdf";
		CleanFileName(txt);
	}
*/
	Changed();
}

function ChangedPages()
{
	var ctlc = document.getElementById("lender_pages");
	var c = '' + ctlc.value;
	if (!(isNaN(parseInt(c))) ) {
		var cn = parseInt(c);
	} else {
		var cn = 0;
	}
	ctlc.value = cn;
	Changed();
}

function DisableForm()
{
	var txt = "Are You Sure?\n\n"
		+	"If you click OK, this form will no longer be offered to users.\n\n"
		+	"This is normally only done if the form is found to be outdated.\n\n"
		+	"Click Cancel to abort this action.";
	if (confirm(txt)) SubmitIt('disable');
}

function EnableForm()
{
	var txt = "Are You Sure?\n\n"
		+	"If you click OK, this form will again be offered to users.\n\n"
		+	"This would normally only be done if an outdated form has been replaced. "
		+	"Before re-activating, sure that the new version has been uploaded and any programming needed "
		+	"in the SouthData forms management system has been completed.\n\n"
		+	"Click Cancel to abort this action.";
	if (confirm(txt)) SubmitIt('enable');
}

function FannieMaeFull()
{
	var txt = "ARE YOU SURE?\n\n"
			+ "If you click OK, all current Special Questions and Special Formats will be deleted "
			+ "and the default settings for the Fannie Mae Full form will be added to this form.\n\n"
			+ "Click Cancel to abort.";
	if (confirm(txt)) {
		SubmitIt('fanniefull');
	}
}

function GetBankAbbr(bname)
{
	var str = '';
	var cha = '';
	if (bname.length < 3) return bname.toUpperCase();
	for (i = 0; i < bname.length - 1; i++) {
		cha = bname.substr(i, 1);
		if (!(cha < "A") && !(cha > "Z")) {
			str = str + cha;
			if (str.length > 6) break;
		}
	}
	return str;
}

function SaveIt()
{
	var txt = document.getElementById('newFile').value;
	if (txt > '') {
		SubmitIt('upload');
	} else {
		SubmitIt('save');
	}
}

function Selected(id)
{
	if (id == undefined) return;
	document.getElementById("selected").value = id;
	SubmitIt('selected');
}


function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	EnableAllControls(document.adiLenderInfo);
	document.getElementById('action').value = actn;
	document.adiLenderInfo.submit();
}

function ViewDoc(whichone)
{
	if (whichone == undefined) return;

	var rand = Math.floor((Math.random() * 1000) + 1);
	var url = "";
	if (whichone == "SmartForm") 	url="<?php echo $filelink;?>";
	if (whichone == "Draft")		url="<?php echo $draftlink;?>";
	if (whichone == "Sample")		url="<?php echo $samplelink;?>";
	if (url > '') {
		url += "?r=" + rand;
		var opt = "location=0, status=0, toolbar=0, menubar=1, directories=0, width=750, height=900, resizable=1";
		window.open(url, "doc" + rand, opt);
	}
}

function UpdateLive()
{
	var txt = "ARE YOU SURE?\n\n"
			+ "If you click 'OK', the data in the Live system will be updated to reflect what "
			+ "is above, and the SmartForm, the Draft, and the Sample installed on the Test "
			+ "system will be copied to the Live system.\n\n"
			+ "Do NOT do this unless the forms have been verified to be printing correctly!\n\n"
			+ "Click 'Cancel' to abort.";

	if (confirm(txt)) SubmitIt('liveupdate');
}

function Upload(whichone)
{
	if (whichone == undefined) return;
	document.getElementById('uploadtype').value = whichone;
	document.getElementById('uploadTblRow').style.display = "";
	document.getElementById('newbuttons').style.display = '';
	document.getElementById('oldbuttons').style.display = 'none';
	document.getElementById('lender_file').disabled = false;
	if (whichone == "SmartForm") whichone = "Final";
	var txt = "You are uploading the " + whichone + " form.";
	document.getElementById('uploadMsg').innerHTML = txt;
}

function UploadCancel()
{
	if (document.getElementById('newFile').value > '') {
		document.getElementById('newFile').value = '';
		SubmitIt('');
	} else {
		document.getElementById('uploadTblRow').style.display = "none";
		document.getElementById('newbuttons').style.display = 'none';
		document.getElementById('oldbuttons').style.display = '';
		document.getElementById('lender_file').disabled = true;
		document.getElementById('uploadMsg').innerHTML = "";
	}
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	input[type=text] { border:1px silver solid; padding: 2px 2px 2px 4px; font-family:Arial, Helvetica, sans-serif; font-size:14px }
</style>

</head>

<body>
<div class="container">

<form enctype="multipart/form-data" name="adiLenderInfo" action="adiLenderInfo.php" method="post">
<input type="hidden" name="MAX_FILE_SIZE" value="<?php echo 1024 * 1024 * 10;?>" />
<?php
	if ($lender_id == -1) $txt = "Add New SmartForm";
	else $txt = "SmartForm Setup";
	PageHeader($txt);
	if ($err > '') {
		trigger_error(str_replace("<br>", "  ", $err));
		echo '<br>' . $err . '<br><br>';
		echo '<a href="adiMain.php">Close</a>';
		die();
	}
?>

<input type="hidden" name="action" 	id="action" 	value="<?php echo $action;?>" />
<input type="hidden" name="selected"id="selected"	value="" />
<input type="hidden" name="saved"   id="saved"  	value="<?php echo $saved;?>" />
<input type="hidden" name="newdoc" 	id="newdoc" 	value="<?php echo $newdoc;?>" />

<input type="hidden" name="viewtype"	id="viewtype"	value="" />
<input type="hidden" name="uploadtype"	id="uploadtype"	value="" />

<input type="hidden" name="old_lender_name"		id="old_lender_name"
	value="<?php echo $lender_name;?>" />
<input type="hidden" name="old_lender_form"		id="old_lender_form"
	value="<?php echo $lender_form;?>" />
<input type="hidden" name="old_lender_version"	id="old_lender_version"
	value="<?php echo $lender_version;?>" />
<input type="hidden" name="oldFile"				id="oldFile"
	value="<?php echo $lender_file;?>" />
<input type="hidden" name="lender_id" 		id="lender_id"
	value="<?php echo $lender_id;?>" />
<input type="hidden" name="lender_ca_types"	id="lender_ca_types"
	value="<?php echo $lender_ca_types;?>" />
<input type="hidden" name="lender_active" 	id="lender_active"
	value="<?php echo $lender_active;?>" />
<input type="hidden" name="lender_date" 	id="lender_date"
 	value="<?php echo $lender_date;?>" />
<input type="hidden" name="lender_last_install" id="lender_last_install"
	value="<?php echo $lender_last_install;?>" />
<input type="hidden" name="lender_last_update" id="lender_last_update"
	value="<?php echo $lender_last_update;?>" />
<input type="hidden" name="lender_last_final" id="lender_last_final"
	value="<?php echo $lender_last_final;?>" />

<table style="width: 99%; margin-top:5px; border-style: none; border-spacing: 0px; padding: 0px">
    <tr>
    	<td style="vertical-align:top">
    		<table>
    			<tr>
     				<td class="adiblue" style="font-size:130%"><?php
     					if ($lender_id > 0) { ?>
    						<b><?php echo $lender_short . " - " . $lender_form;?></b><?php
    					} else { ?>
    						<b>Add New Lender SmartForm</b><?php
    					} ?>
    				</td>
    			</tr><?php

    		if ($lender_id > 0) { ?>
    			<tr>
    				<td class="adiblue" style="font-size:110%; padding-top:5px">
    					Lender ID:&nbsp;<?php echo $lender_id;?>
    				</td>
    			</tr><?php
    		} ?>

    			<tr>
    				<td style="font-size:110%; font-weight:bold; padding-top:10px;"><?php
    					if ($lender_active == "N") { ?>
    						<span style="color:red">This form is deactivated. It is not available to users.</span><?php
    					} elseif ($lender_id < 0) { ?>
    						<span class="adiblue">How to Upload an Automated Lender Form</span><?php

        				} elseif ($filethere == "N") { ?>
							<span style="color: red">Missing file! Advise Tech Support.</span><?php

    					} else { ?>
    						&nbsp;<?php
    					} ?>
    				</td>
    			</tr>
    		</table>
    	</td>

        <td style="vertical-align:top">
        	<table style="float:right">
            	<tr><td style="text-align: left"><a href="javascript: SubmitIt('cancel')">Back</a></td></tr>
        		<tr><td style="text-align: left"><a href="javascript: SubmitIt('home')">Main Menu</a></td></tr>
        		<tr id="installRow" style="display:none">
        			<td style="text-align:left; padding-top:10px">
        				<a href="javascript: SubmitIt('install')">Install to Live System</a>
        			</td>
        		</tr>
            </table>
         </td>
    </tr>
</table>

<?php
if ($lender_id == -1) { ?>
<table style="border-spacing: 1px; padding: 0px; margin-top:10px">
    <tr><td colspan="2"><b>Preparation:</b></td></tr>
    <tr>
        <td style="width: 35px; vertical-align: top; text-align: right">1.&nbsp;</td>
        <td><b><span style="font-size: smaller; color: red">DO NOT UPLOAD A FORM WITH <u>ANY</u> OF THE BLANKS COMPLETED.  NO BORROWER NAME.  NO PROPERTY ADDRESS.  NOTHING.</span></b>
        </td>
    </tr>
    <tr>
        <td style="text-align: right; height: 23px;">2.&nbsp;</td>
        <td style="height: 23px">All pages must be in a single .pdf file.  If separate files, use Acrobat Pro to combine them into one .pdf file before uploading.</td>
    </tr>
    <tr>
        <td style="text-align: right">3.&nbsp;</td>
        <td>File size is limited to 10 megabytes. Verify size when browsing for file.</td>
    </tr>

    <tr><td colspan="2" style="padding-top:10px"><b>Instructions:</b></td></tr>
    <tr>
        <td style="text-align: right">1.&nbsp;</td>
        <td>Complete the Required information below.</td>
    </tr>
    <tr>
        <td style="text-align: right">2.&nbsp;</td>
        <td>Click the 'Save' button to save your new form.</td>
    </tr>
    <tr>
        <td style="text-align: right">3.&nbsp;</td>
        <td>After the form data is saved, you can upload the forms.</td>
    </tr>
</table>
<?php
} ?>

<table style="border-spacing: 0px; padding: 0px; margin-top:10px">
	<tr>
		<td colspan="3" style="height: 25px; vertical-align: top">
			<b>Required Information:</b>
		</td>
	</tr>
    <tr>
        <td style="padding-left:10px">Short Name:</td>
  		<td style="height:20px">
            <input type="text" name="lender_short" id="lender_short" size="50"
            	value="<?php echo $lender_short;?>" onchange="Changed()" />&nbsp;
        </td>
        <td colspan="2" style="font-size: smaller; padding-left:10px">(3 to 32 characters.)</td>
    </tr>
    <tr>
        <td style="padding-left:10px">Lender Name:</td>
  		<td style="height: 20px">
            <input type="text" name="lender_name" id="lender_name" size="50"
            	value="<?php echo $lender_name;?>" onchange="ChangedName('lender_name')" />&nbsp;
        </td>
        <td colspan="2" style="font-size: smaller; padding-left:10px">(Please spell out. 5 to 64 characters.)</td>
        <td>&nbsp;</td>
    </tr>
    <tr>
        <td style="padding-left:10px">Name/ID for this Form:&nbsp;</td>
        <td style="height: 20px">
            <input type="text" name="lender_form" id="lender_form" size="50"
            	value="<?php echo $lender_form;?>" onchange="ChangedName('lender_form')" />
        </td>
        <td colspan="2" style="font-size:smaller; padding-left:10px">
        	(The title of form.)
        </td>
        <td>&nbsp;</td>
    </tr>
    <tr id="dataTableRow">
        <td style="height: 20px; padding-left:10px">Version ID/Date:</td>
        <td>
            <input type="text" name="lender_version" id="lender_version" size="50"
            	onchange="ChangedName('lender_version')" value="<?php echo $lender_version;?>" />
        </td>
        <td colspan="2" style="font-size:smaller; padding-left:10px">
        	(If not on form, enter '(Unknown)'.)
        </td>
        <td>&nbsp;</td>
    </tr>
    <tr id="fileNameRow">
        <td style="height: 20px; padding-left:10px">File Name on System:&nbsp;</td>
        <td colspan="3">
        	<input type="text" name="lender_file" id="lender_file" style="width:100%"
        		onchange="Changed()" value="<?php echo $lender_file;?>" />
        </td>
        <td>&nbsp;</td>
    </tr>
    <tr>
        <td style="padding-top:5px; height: 20px; padding-left:10px">Total Pages in Form:</td>
        <td style="padding-top:5px">
        	<input type="text" name="lender_pages" id="lender_pages" size="2"
        	onchange="ChangedPages()" value="<?php echo number_format($lender_pages);?>" />
        </td>
    </tr>

	<tr>
		<td style="padding-top:5px; padding-left:10px">
			Association Types:
		</td>
		<td colspan="2" style="padding-top:5px">
			<input type="checkbox" name="typeA" id="typeA" <?php
				if (stripos($lender_ca_types, "A") !== false) echo 'checked ';?>
				onclick="ChangedType('A')"/>All CA Types
			<span style="padding-left:20px">
				<input type="checkbox" name="typeC" id="typeC" <?php
					if (stripos($lender_ca_types, "C") !== false) echo 'checked ';?>
					onclick="ChangedType('C')"/>Condos&nbsp;&nbsp;
				<input type="checkbox" name="typeP" id="typeP" <?php
					if (stripos($lender_ca_types, "P") !== false) echo 'checked ';?>
					onclick="ChangedType('P')"/>PUDs&nbsp;&nbsp;
				<input type="checkbox" name="typeL" id="typeL" <?php
					if (stripos($lender_ca_types, "L") !== false) echo 'checked ';?>
					onclick="ChangedType('L')"/>LMAs&nbsp;&nbsp;
				<input type="checkbox" name="typeO" id="typeO" <?php
					if (stripos($lender_ca_types, "O") !== false) echo 'checked ';?>
					onclick="ChangedType('O')"/>Co-Ops&nbsp;&nbsp;
			</span>
		</td>
	</tr>

    <tr>
        <td style="padding-top:5px; height: 20px; padding-left:10px">Special Lender Data Formats&nbsp;</td>
        <td style="padding-top:5px"><?php
        	if($formats == 0) {
        		$txt1 = "are no special formats";
        		$txt2 = "Add a special Lender Data format.";
        	} elseif ($formats == 1) {
        		$txt1 = "is one special Lender Data format.";
        		$txt2 = "View/Edit Lender Data formats.";
        	} else {
        		$txt1 = 'are ' . $formats . " special Lender Data formats.";
        		$txt2 = "View/Edit Lender Data formats.";
        	} ?>
        	There <?php echo $txt1;?>
        </td>

        <td colspan="2"><?php
        	// link only shows for test system.
	        if(stripos($siteroot, "test") !== false) { ?>
	        	<a href="javascript: SubmitIt('formats')"><?php echo $txt2;?></a><?php
	        } ?>
        </td>
    </tr>

    <tr>
        <td style="padding-top:5px; height: 20px; padding-left:10px">
        	'Subject Phase' on Form?&nbsp;
        </td>
        <td style="padding-top:5px">
        	<input type="radio" name="lender_phasing" id="lender_phasing" onclick="Changed()"
        		value="Y"<?php if ($lender_phasing == "Y") echo ' checked';?> />Yes
        	<input type="radio" name="lender_phasing" id="lender_phasing" onclick="Changed()"
        		value="N"<?php if ($lender_phasing == "N") echo ' checked';?> />No
        </td>
        <td><?php
        	if ($lender_id > 0) { ?>
        		<a href="javascript:FannieMaeFull()">Make this a Fannie Mae Full form.</a><?php
        	} else {
        		echo '&nbsp;';
        	} ?>
        </td>
    </tr>

    <tr>
        <td style="padding-top:5px; height: 20px; padding-left:10px">
        	Blank all '(n/a)' answers?&nbsp;
        </td>
        <td style="padding-top:5px">
        	<input type="radio" name="lender_blank_na" id="lender_blank_na" onclick="Changed()"
        		value="Y"<?php if ($lender_blank_na == "Y") echo ' checked';?> />Yes
        	<input type="radio" name="lender_blank_na" id="lender_blank_na" onclick="Changed()"
        		value="N"<?php if ($lender_blank_na == "N") echo ' checked';?> />No
        </td>
        <td id="liveInstall" colspan="3" style="padding-top:5px"><?php
        	if ($allowliveupdate) { ?>
        		<b><a href="javascript: UpdateLive()">Update Live System From Test System</a></b><?php
        	} else {
        		echo '<span class="adiblue" style="font-size:80%">' . $updatemsg . '</span>';
        	} ?>
        </td>
    </tr>

    <tr>
        <td style="padding-top:10px; padding-left:10px">Date Added:</td>
        <td style="padding-top:10px; padding-left:5px;font-family :Arial, Helvetica, sans-serif; font-size: 14px">
			<?php
				if (GoodDate($lender_date)) echo date('Y-m-d H:i:s T', strtotime($lender_date));
				else echo '(Not yet uploaded.)';
			?>
        </td><?php

    if ($canEdit) { ?>
        <td><?php
    	if ($lender_active == "N") { ?>
    		<a href="javascript: EnableForm()">Activate this form</a>.<?php
    	} elseif ($newdoc != "Y") { ?>
    		<a href="javascript: DisableForm()">Deactivate this form</a>.<?php
    	} else { ?>
    		&nbsp;<?php
    	} ?>
        </td><?php
	} ?>

	</tr>

	<tr>
		<td style="padding-top:5px; padding-left:10px">Last Updated:</td>
		<td style="padding-top:5px; padding-left:5px; font-size:14px;
			font-family:Arial, Helvetica, sans-serif"><?php
			if (GoodDate($lender_last_update)) {
				echo date('Y-m-d H:i:s T', strtotime($lender_last_update));
			} else {
				echo '&nbsp;';
			} ?>
		</td><?php
    if ($canEdit) { ?>
        <td id="addNewCol"><?php
        	if (GoodDate($lender_date)) { ?>
				<a href="javascript: SubmitIt('new')">Add new question</a>.<?php
			} else {
				echo '&nbsp;';
			} ?>
		</td><?php
	} ?>
	</tr>
	<tr>
		<td style="padding-top:5px; padding-left:10px">Last Installed:</td>
		<td style="padding-top:5px; padding-left:5px;font-family :Arial, Helvetica, sans-serif; font-size: 14px">
			<?php
			if (GoodDate($lender_last_install)) echo date('Y-m-d H:i:s T', strtotime($lender_last_install));
			else echo '(never)'; ?>
		</td>
	</tr><?php

if ($lender_last_final > '') { ?>
	<tr>
		<td style="padding-top:5px; padding-left:10px">Last Final File Name:</td>
		<td colspan="3" style="padding-top:5px; padding-left:5px; font-family:Arial, Helvetica, sans-serif;
				font-size: 14px">
			<?php echo $lender_last_final; ?>
		</td>
	</tr><?php
}

if ($canEdit) { ?>

	<tr id="viewLinks">
		<td style="padding-left:10px; padding-top:10px">View Form:</td>
		<td><?php
		if ($samplelink > '' || $draftlink > '' || $filelink > '') { ?>
			<table style="margin-top:10px">
				<tr>
					<td style="width:100px"><?php
					if ($samplelink > '') { ?>
						<a href="javascript:ViewDoc('Sample')">Sample</a><?php
					} else {
						echo '&nbsp;';
					} ?>
					</td>
					<td style="width:100px"><?php
					if ($draftlink > '') { ?>
						<a href="javascript:ViewDoc('Draft')">Draft</a><?php
					} else {
						echo '&nbsp;';
					} ?>
					</td>
					<td style="width:100px"><?php
					if ($filelink > '') { ?>
						<a href="javascript:ViewDoc('SmartForm')">Final</a><?php
					} else {
						echo '&nbsp;';
					} ?>
					</td>
				</tr>
			</table><?php
		} else { ?>
			<span style="color:red">(No forms have been uploaded.)</span><?php
		} ?>
		</td>
		<td colspan="2">&nbsp;</td>
	</tr><?php
}

if ($canEdit) { ?>

	<tr id="uploadLinks">
		<td style="padding-top:10px; padding-left:10px">Upload File:</td>
		<td>
			<table style="margin-top:10px">
				<tr>
					<td style="width:100px">
						<a href="javascript:Upload('Sample')">Sample</a>
					</td>
					<td style="width:100px">
						<a href="javascript:Upload('Draft')">Draft</a>
					</td>
					<td style="width:100px">
						<a href="javascript:Upload('SmartForm')">Final</a>
					</td>
				</tr>
			</table>
		</td>
		<td colspan="2" id="uploadMsg" style="padding-top:10px; color:red; font-weight:bold;
				font-style:italic; font-size:110%">&nbsp;
		</td>
	</tr>
    <tr id="uploadTblRow">
    	<td style="padding-left:10px; padding-top:10px">File to Upload:</td>
        <td colspan="3" style="padding-top:10px">
        	<input type="file" name="newFile" id="newFile" style="width:100%; border:1px silver solid"
                accept="application/pdf" onchange="Changed()" />
        </td>
    </tr>

    <tr id="newbuttons">
    	<td colspan="4" style="padding-top:20px; padding-bottom:20px">
    		<table style="width:100%">
    			<tr>
    				<td style="width: 50%; text-align: center">
	                	<input type="button" name="cmdContinue" id="cmdContinue" value="Upload"
	                    	onclick="javascript: SaveIt('upload')" />
                	</td>
                	<td style="width: 50%; text-align: center">
	                	<input type="button" name="cmdNoAdd" id="cmdNoAdd" value="Cancel - Don't Upload Form"
	                    	onclick="UploadCancel()" />
                	</td>
                </tr>
			</table>
		</td>
        <td>&nbsp;</td>
	</tr><?php
} ?>

    <tr id="oldbuttons">
    	<td colspan="4" style="padding-top:20px; padding-bottom:20px">
            <table style="width: 100%; border-style: none; border-spacing: 0px; padding: 0px">
                <tr>
                    <td style="width: 50%; text-align: center">
                        <input type="button" name="cmdSave" id="cmdSave" value="Save" onclick="SaveIt()" />
                    </td>
                    <td style="width: 50%; text-align: center">
                        <input type="button" name="cmdCancel" id="cmdCancel" value="Cancel" onclick="AskCancel()" />
                    </td>
                </tr>
            </table>
        </td>
        <td>&nbsp;</td>
    </tr>

<?php if ($lender_id > 0) { ?>
    <tr id="questionsTitle">
    	<td colspan="2" class="medblue">Special Questions for this Lender Form</td>
    	<td colspan="3" class="adiblue" style="text-align:right">
    		<i>Questions are listed here in the order shown on the Approve Order page.</i>
    	</td>
    </tr>

	<tr>
		<td colspan="5" class="adiblue" style="text-align:center; font-size:80%; padding-top:5px; padding-bottom:5px">
			Skip: PHP = PHP Code, C = Conversion, L = Litigation, P = Phasing, S = Spcl Asmt
			<span style="padding-left:30px; padding-right:30px">
				Special: R = Required, D = Disable, S = Submit
			</span>
			Formats: W = Width, L = Lines, B = Blanked, O = PHP Override
		</td>
	</tr>

	<tr id="questions">
		<td colspan="5" style="padding-top:5px; padding-bottom:30px">
			<table class="main" style="width:100%">
			    <tr><?php
			if ($canEdit) { ?>
			    	<th>&nbsp;</th><?php
			} ?>
			        <th style="padding-right:10px">Order</th>
			        <th style="padding-right:10px; text-align:center">Indent</th>
			        <th style="padding-right:10px">Field Name</th>
			        <th style="padding-right:10px">Format</th>
			        <th style="padding-right:10px">Options</th>
			        <th style="padding-right:10px">Title</th>
			        <th style="padding-right:10px">Question Text</th>
			        <th style="padding-right:10px">Default Answer</th>
			        <th style="padding-right:10px">Skip</th>
			        <th style="padding-right:10px">Special</th>
			        <th style="padding-right:10px">Formats</th>
			    </tr>

			<?php
				$conn = ConnectDB();

				$sql = 'SELECT * FROM lender_questions '
					.	'WHERE ques_lender = ' . $lender_id
					.	' ORDER BY ques_listorder';
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					$txt = mysqli_error($conn);
					mysqli_close($conn);
					$txt = "Failed when retrieving questions.  If the problem persists, please contact Tech Support "
						. "with this message:<br>&nbsp;&nbsp;" . $txt . '<br>' . $sql; ?>
				<tr>
					<td colspan="12" style="font-weight:bold; color:red; text-align:center; padding-top:10px; padding-bottom:10px; padding-left:10px">
						<?php echo $txt;?>
					</td>
				</tr><?php

				} elseif (mysqli_num_rows($qry) == 0) {
					// no records returned
					mysqli_free_result($qry); ?>
				<tr>
					<td colspan="12" style="font-weight:bold; text-align:center; padding-top:10px; padding-bottom:10px; padding-left:10px">
						There are no special questions for this form. <?php
				if($canEdit) { ?>
						Click <a href="javascript: SubmitIt('new')">here</a> to add one.<?php
				} ?>
					</td>
				</tr><?php

				} else {
					// Show the data.
					while ($row = mysqli_fetch_assoc($qry)) {
						$q_count = substr_count($row['ques_text'], '<br>') + 1;
						$d_count = substr_count($row['ques_dflt'], '<br>') + 1;
						// The ques_text field can contain HTML, so it cannot be stripped of code.
						//	Do ReadPrep on individual fields instead of on array.
						foreach($row as $i => $v) {
							if ($i == "ques_text" || $i == "ques_title") {
								// Can contain HTML - don't prep
							} else {
								$row[$i] = ReadPrep($v);
							}
						}
//			 			$row = ReadPrep($row);
						extract($row); ?>

			   <tr><?php
			if ($canEdit) { ?>
			        <td class="link" style="vertical-align:top; width:50px; text-align:center">
			            <a href="javascript: Selected(<?php echo $ques_id;?>)">Edit</a>
			        </td><?php
			} ?>
			        <td style="vertical-align:top; text-align:right; padding-right:10px">
			        	<?php echo $ques_listorder;?>
			        </td>
			        <td style="vertical-align:top; text-align:center; padding-right:10px">
			        	<?php echo $ques_indent;?>
			        </td>
		        	<td style="vertical-align:top; padding-right:10px"><?php
		        		if ($ques_format == "H") echo "--"; else echo $ques_field;?>
		        	</td>

			        <td style="width:115px; vertical-align:top; padding-right:10px">
			        	<?php echo $aryFormats[$ques_format];
			        	if (substr($ques_format, 0, 1) == "T") {
			        		if ($ques_format == 'TL') $txt = $ques_width . "x" . $ques_lines;
			        		else $txt = $ques_width;
			        		echo ' (' . $txt . ')';
			        	} ?>
			        </td>
			        <td style="vertical-align:top; padding-right:10px; text-align:left"<?php
			        	if (!$ques_options > '') echo '; text-align:center';?>"><?php
			        	if ($ques_options == "") echo "--"; else echo $ques_options;?>
			        </td>

			        <td style="width:100px; vertical-align:top; padding-right:10px">
			        	<?php echo $ques_title;?>
			        </td>

			        <td style="vertical-align:top; padding-right:10px">
			        	<?php if ($ques_format == "H") echo '<b>' . $ques_text . '</b>';
			        	else echo $ques_text;?>
			        </td>
			        <td style="vertical-align:top; padding-right:10px">
			        	<textarea rows="<?php echo $d_count;?>" cols="24" style="border:none"
			        		readonly><?php echo $ques_dflt;?></textarea>
			        </td>
			        <td style="vertical-align:top; padding-right:10px; text-align:center"><?php
			        	$txt = '';
			        	if ($ques_skip != 'N') $txt = $ques_skip;
			        	if ($ques_skip_PHP > '') $txt .= ' PHP';
			        	echo trim($txt);?>
			        </td>
			        <td style="vertical-align:top; padding-right:10px; text-align:center"><?php
			        	$txt = '';
			        	if ($ques_reqd == 'Y') $txt .= 'R ';
			        	if ($ques_disable == 'Y') $txt .= 'D ';
			        	if ($ques_submit == 'Y') $txt .= 'S';
			        	echo trim($txt);?>
			        </td>
			        <td style="vertical-align:top; padding-right:10px; text-align:center"><?php
			        	$txt = '';
		        		if ($ques_format == 'TT' && $ques_width != 16) $txt .= "W ";
		        		elseif ($ques_format != 'R' && $ques_format != 'N'
		        			&& $ques_width != 30 && $ques_width != 0)
		        			$txt .= 'W ';
			        	if ($ques_lines != 1)		$txt .= "L ";
			        	if ($ques_blanked != '--') 	$txt .= 'B ';
			        	if ($ques_forced > '') 		$txt .= "F";
		        		if ($txt > '') $txt = trim($txt);
		        		else $txt = "&nbsp;";
		        		echo $txt;?>
			        </td>
			   </tr>
			<?php
					} // end of while
					mysqli_free_result($qry);
					mysqli_close($conn);
				} // end of records returned
			?>

			</table>
		</td>
	</tr><?php
} // end of questions area ?>
</table>

<script type="text/javascript">

	var firstpass = "<?php if (isset($_POST['action'])) echo $saved; else echo 'Y';?>";

	Changed(firstpass);

	var canEdit = "<?php if ($canEdit) echo 'Y'; else echo 'N';?>";
	var site = "<?php
		if ((stripos($siteroot, 'test') === false && stripos($siteroot, 'adinew') === false)
		|| $filethere == 'N'
		|| $draftthere == 'N'
		|| $samplethere == 'N') echo 'none';
		else echo '';
	?>";

	var tst = "<?php
		if(stripos($siteroot, 'test') === false && stripos($siteroot, 'adinew') === false) echo 'N';
		else echo 'Y';
	?>";

	// document.getElementById('lender_file').disabled = true;
	document.getElementById('uploadTblRow').style.display = "none";
	document.getElementById('newbuttons').style.display = "none";

	if (tst == 'N') {
		document.getElementById('liveInstall').style.display = "none";
		document.getElementById('uploadLinks').style.display = "none";
		document.getElementById('uploadTblRow').style.display = "none";
		document.getElementById('addNewCol').style.display = "none";
	}
	if (canEdit == 'Y') {
		document.getElementById('oldbuttons').style.display = "";

		if (document.getElementById('newdoc').value == "Y") {
			document.getElementById('lender_file').disabled = false;
			document.getElementById('viewlinks').style.display = "none";
		} else {
			if (document.getElementById('saved').value == "Y") {
				document.getElementById('cmdSave').disabled = true;
				if (tst == 'Y') {
					document.getElementById('uploadLinks').style.display = "";
				}
			}
		}

	} else {
		DisableAllControls(document.adiLenderInfo);
		var elem = document.adiLenderInfo.elements;
		for(var i = 0; i < elem.length; i++) {
			if (elem[i].type == "textarea") elem[i].disabled = false;
		}
	}

	document.getElementById("action").value = '';

</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>


