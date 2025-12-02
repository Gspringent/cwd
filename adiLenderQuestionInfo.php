<?php
include_once("adiInclude.php");
SessionSet(false, "adiLenderQuestionInfo");

/*
	Shows details of non-ADI custom lender form questions. 
	
	2022-05-11
		Added loading of $aryInt & $aryInt2 so that they can be used when testing PHP.
	2022-04-04
		Added links to test PHP code for skip and default.
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2020-08-16
		Changed "%" format from 3 decimals to 2.
	2019-09-26
		Was getting duplicate cr/lf added to PHP fields each time they were saved. No 
		  SavePrep on them, so I dropped the ReadPrep to see if that was it. Didn't 
		  fix.
	2018-11-01
		Changed reminder text PHP Override. Reformatted to put all PHP fields in
		  table in far right column.
	2018-10-25
		Added field ques_blanked_field. If blanked is 'Yes' or 'No', this field will
		  be tested for that value and, if found, the subject field will be blanked.
		  Note that test may be 'Y' or 'Yes', 'N' or 'No'.
	2018-08-10
		Added lender ID following form name.
	2018-07-10
		Changed use of field ques_forced from a forced answer to be
		  PHP code to set a value based upon specific conditions.
	2017-08-03
		Added SessionSet. Verified all window.location.replace.
	2017-07-17
		Removed test below because the data fields are not available to this page.
	2017-07-15
		Added logic to test syntax of PHP skip and default logic. (Not working.)
	2017-03-26
		Added new first param of connection to function mysqli_real_escape_string.
	2017-03-23
		PHP 7 changes completed by Bruce.
	2017-03-04
		PHP_Skip not showing for headings.  Moved to line with Presentation.
	2017-03-08
		Added "Always skip." option. Requires a default for the question.
	2017-03-07
		Added lender question format type of "H" for "Heading Only".  Selecting 
		 blanks/defaults all other fields except ques_text, where the heading 
		 will be entered. Always shows on Approve Order in bold with top pad.
	2017-01-10
		Update lender_last_update with any additions, changes or deletions.
	2016-12-07
		Final revisions.
	2016-11-30
		Added new field ques_lines, ques_blanked, ques_forced.
	2016-11-23
		Added field ques_width. Defaults to 30 for text field. 0 = n/a.
	2016-11-20
		Added option (C) to skip question when construction is a Conversion.
		Added fields ques_disable and ques_dflt_PHP.
		Added format TT (text tiny) for very small text boxes.
	2016-11-15
		Added field ques_skip to select what database fields control
		  the display of the question on Approve Order. Options provide for
		  None, Litigation, Special Assessment, Phasing and PHP Code.
		Added field ques_skip_PHP, which is only editable by Bruce,
		  to hold PHP code that results in the field not being displayed 
		  on Approve Order.
		Added field ques_submit.  If 'Y' (checked), Approve Order is re-submitted
		  when the value of the field changes.
	2016-08-11
		Expanded ques_title to allow 32 characters.
		Don't reorder questions when updating or saving.
	2016-08-08
		ques_text expanded from 255 to 64K characters.
		Allow Question Text to be HTML.
	2016-04-15
		Added fields ques_indent, used to control indentation of question,
		and ques_title, allowing a bold question title/number.
	2016-03-04
		Changed order of the fields, putting Question Text just below Field Order.
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("Lender Forms: Restricted access.");
if (!isset($_SESSION['sn_lender'])) 	die("No lender ID in session.");

// Navigation
PagePut("adiLenderQuestionInfo.php");

// Get session vars.
$ut 	= $_SESSION['sn_user_type'];
$un		= $_SESSION['sn_user_id'];
$lender	= $_SESSION['sn_lender'];

if (!$ut == "System Admin") die("You are not authorized to view this page.");

$err 		= '';
$msg 		= '';
$lnk 		= '';
$action 	= NullPost('action');
$saved		= NullPost('saved', 'Y');
$orig_order	= NullPost('orig_order', 1);
$max_order	= 1;

$aryFormats = array();
	$aryFormats['R'] = "Radio Buttons";
	$aryFormats['L'] = "Pull-Down List";
	$aryFormats['TT'] = "Tiny Text - Up to 4 characters";
	$aryFormats['TS'] = "Short Text - Up to 16 characters";
	$aryFormats['TM'] = "Medium Text - Up to 255 characters";
	$aryFormats['TL'] = "Long Text - Displayed as text area";
	$aryFormats['I']  = "Integer - No decimal point";
	$aryFormats['N1'] = "Number - 1 decimal point";
	$aryFormats['N2'] = "Number - 2 decimal points";
	$aryFormats['N3'] = "Number - 3 decimal points";
	$aryFormats['D']  = "Dollar Amount - '$' and 2 decimal points";
	$aryFormats['P']  = "Percentage - 2 decimal points followed by '%'";
	$aryFormats['H']  = "Group Heading - No data.";

$conn = ConnectDB();

$aryInt = array();
$aryInt2 = array();
$intSQL = "SELECT lu_value, lu_text FROM lu_interval "
		. "ORDER BY list_order";
$qry = mysqli_query($conn, $intSQL);
if (!$qry) die("Interval query failed. Contact Tech Support.");
while ($row = mysqli_fetch_row($qry)) {
	$aryInt[] = array($row[0] => $row[1]);
	$aryInt2[$row[0]] = $row[1];
}
mysqli_free_result($qry);

// Get info on form.
$sql = "SELECT * FROM lender_forms WHERE lender_id = " . $lender;
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	$err = "Error retrieving custom lender form data:<br>" . mysqli_error($conn)
		. '<br>SQL: ' . $sql;
	$action = '';
} else {
	$row = mysqli_fetch_assoc($qry);
	$row = ReadPrep($row);
	extract($row);
	mysqli_free_result($qry);
}

// Find the highest question sequence number for this form.
if ($err == '') {
	$sql = 'SELECT MAX(ques_listorder) FROM lender_questions '
		.	'WHERE ques_lender = ' . $lender;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Error retrieving last question number for this form:<br>"
			. mysqli_error($conn) . '<br>SQL: ' . $sql;
		
	} else {
		$row = mysqli_fetch_row($qry);
		if (is_null($row[0])) {
			$max_order = 0;
		} else {
			$max_order = $row[0];
		}
		mysqli_free_result($qry);
	}
}

if (isset($_GET['id'])) {
	$ques_id = $_GET['id'];
	if ($ques_id == -1) {
		$action = "";
		$orig_order = $max_order + 1;
	} else {
		$action = "refresh";
	}
	
} else {
	$ques_id = NullPost('ques_id', -1);
}

if ($action == "refresh" && $ques_id > -1) {
	$sql = 'SELECT * FROM lender_questions '	
		.	'WHERE ques_id = ' . $ques_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Error retrieving question data:<br>"
			. mysqli_error($conn);
			
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No question data retured for question " . $ques_id;
		mysqli_free_result($qry);
		
	} else {
		$row = mysqli_fetch_assoc($qry);
		// The ques_text field can contain HTML, so it cannot be stripped of code.
		//	Do ReadPrep on individual fields instead of on array.
		foreach($row as $i => $v) {
			if ($i == "ques_text" || $i == "ques_title") {
				// Can contain HTML - don't prep
			} elseif ($i == "ques_dflt_PHP" || $i == "ques_skip_PHP" || $i == "ques_forced") {
				//only fix cr/lf
				$row[$i] = ReadText($v);
			} else {
				$row[$i] = ReadPrep($v);
			}
		}
		extract($row);
		mysqli_free_result($qry);
		$orig_order = $ques_listorder;
	}
	$action = '';
	
} else {
	// load the data from the form, or use a default.
	$ques_lender 	= NullPost('ques_lender', $lender);
	$ques_listorder = NullPost('ques_listorder', $orig_order);
	$ques_field 	= NullPost('ques_field');
	$ques_indent	= NullPost('ques_indent', 1);
	$ques_title		= NullPost('ques_title');
	$ques_text 		= NullPost('ques_text');
	$ques_format 	= NullPost('ques_format', 'TS');
	$ques_options	= NullPost('ques_options');
	$ques_width		= NullPost('ques_width', 30);
	$ques_lines		= NullPost('ques_lines', 1);
	$ques_blanked 	= NullPost('ques_blanked', '--');
	$ques_blanked_field = NullPost('ques_blanked_field');
	$ques_forced	= NullPost('ques_forced');
	$ques_dflt		= NullPost('ques_dflt');
	$ques_dflt_PHP	= NullPost('ques_dflt_PHP');
	$ques_reqd 		= CheckBoxPost('ques_reqd');
	$ques_submit 	= CheckBoxPost('ques_submit');
	$ques_disable	= CheckBoxPost('ques_disable');
	$ques_skip		= NullPost('ques_skip');
	$ques_skip_PHP	= NullPost('ques_skip_PHP');
}

if ($err == '' && $action == 'drop') {
	$sql = "DELETE FROM lender_questions WHERE ques_id = " . $ques_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when deleting question ID " . $ques_id . ":<br>"
			. mysqli_error($conn) . '<br>SQL: ' . $sql;
		$action = '';
	} else {
		$msg = "This question was successfully deleted.";
		$action = "cancel";
		$sql = "UPDATE lender_forms SET lender_last_update = NOW() "
			. "WHERE lender_id = " . $lender;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed to update lender_last_update after deleting a special question: "
				. mysqli_error($conn));
		}
	}
}

if ($err == '' && $action == 'save') {
	// clean all text entries.
	// remove leading, trailing & double spaces and quote marks.
//	$vals = array('ques_field', 'ques_text', 'ques_options', 'ques_forced');
	$vals = array('ques_field', 'ques_text', 'ques_options');
	foreach($vals as $f) {
		$$f = trim($$f);
		while(stripos($$f, "  ") !== false) { 
			$$f = str_replace("  ", " ", $$f); 
		}
		$$f = str_replace('"', "'", $$f);
	}
	
	// be sure field name does not contain a space.
	$ques_field = str_replace(" ", "_", $ques_field);

	// remove any double, leading or trailing bars from options.
	$ques_options = str_ireplace(" |", "|", $ques_options);
	$ques_options = str_ireplace("| ", "|", $ques_options);
	
	while(stripos($ques_options, "||") !== false) {
		$ques_options == str_replace("||", "|", $ques_options);
	}
	$ques_options = trim($ques_options, "|");
	
	if ($ques_forced > '') {
		$ques_forced = trim($ques_forced);
		$ques_forced = str_replace('"', "'", $ques_forced);
	}
	if ($ques_skip_PHP > '') {
		$ques_skip_PHP = trim($ques_skip_PHP);
		$ques_skip_PHP = str_replace('"', "'", $ques_skip_PHP);
	}	
	
	if ($ques_dflt_PHP > '') {
		$ques_dflt_PHP = trim($ques_dflt_PHP);
		$ques_dflt_PHP = str_replace('"', "'", $ques_dflt_PHP);
	}	
	
	// validate input - different for heading only
	if ($ques_format == "H") {
		if (!$ques_listorder > 0 || !$ques_text > '') {
			$msg = "You must provide the order and the text to be printed.\\n"
				. "Please complete the missing information and try again.";
			$action = '';
		}
	} elseif ($ques_skip == "A" && !$ques_dflt > '' && !$ques_dflt_PHP > '') {
		$msg = "If a question is always skipped it must have an answer, either from a "
			. "Forced Value, a Default value, or a PHP default.\\n";
		$action = '';
	} else {
		if (!$ques_listorder > 0 || !$ques_field > '' || !$ques_text > ''
		|| !$ques_format > '' || !$ques_indent > 0 || !$ques_skip > ''
		|| !is_numeric($ques_width) || !is_numeric($ques_lines)) {
			$msg = "All fields except the title, default value, and PHP Code are required.\\n"
				. "Please complete the missing information and try again.";
			$action = '';
		} elseif (($ques_format == "R" || $ques_format == "L") 
				&& stripos($ques_options, "|") === false) {
			$msg = "You must enter at least two options for a Radio Button or a Pull-Down List.";
			$action = '';
		} elseif (($ques_blanked == 'Yes' || $ques_blanked == 'No') && !$ques_blanked_field > '') {
			$msg = "Please enter the field to be tested for 'Yes' or 'No'.\\n\\n";
			$action = '';
		}
	}
}

if ($err == '' && $action == 'save' && $ques_format != "H") {
	// validate no duplicate field name for this form.
	$sql = 'SELECT COUNT(*) FROM lender_questions '
		.	'WHERE ques_lender = ' . $ques_lender
		. 	' AND ques_field = "' . $ques_field . '"';
	if ($ques_id > -1) {
		$sql .= ' AND NOT ques_id = ' . $ques_id;
	}
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when verifying no duplicate field name:<br>"
			. mysqli_error($conn) . '<br>SQL: ' . $sql;
		$action = '';
	
	} else {
		$row = mysqli_fetch_row($qry);
		if ($row[0] > 0) {
			$msg = "That field name is already in use for a question for this form. "
				. "Please select a different field name.";
			$action = '';
		}
		mysqli_free_result($qry);
	}
}

$renumbered = $ques_listorder != $orig_order;

if ($err == '' && $action == 'save' && $ques_id == -1) {
	$sql = "INSERT INTO lender_questions ( "
		.	"ques_lender, ques_listorder, ques_field, ques_indent, ques_title, "
		.	"ques_text, ques_format, ques_options, ques_width, ques_lines, "
		.	"ques_blanked, ques_blanked_field, ques_forced, ques_dflt, ques_dflt_PHP, "
		.	"ques_reqd, ques_submit, ques_disable, ques_skip, ques_skip_PHP ) "
		.	"VALUES ( "
		.	$ques_lender . ", "
		.	$ques_listorder . ", "
		.	'"' . $ques_field . '", '
		.	$ques_indent . ', '
		.	'"' . $ques_title . '", '
		.	'"' . mysqli_real_escape_string($conn, $ques_text) . '", '
		.	'"' . $ques_format . '", '
		.	'"' . $ques_options . '", '
		.	$ques_width . ', '
		.	$ques_lines . ', '
		.	'"' . $ques_blanked . '", '
		.	'"' . $ques_blanked_field . '", '
		.	'"' . SaveText($ques_forced) . '", '
		.	'"' . $ques_dflt . '", '
		.	'"' . SaveText($ques_dflt_PHP) . '", '
		.	'"' . $ques_reqd . '", '
		.	'"' . $ques_submit . '", '
		.	'"' . $ques_disable . '", '
		.	'"' . $ques_skip . '", '
		.	'"' . SaveText($ques_skip_PHP) . '" )';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when adding new question:<br>"
			. mysqli_error($conn) . '<br>SQL: ' . $sql;
		$action = '';
	} else {
		$ques_id = mysqli_insert_id($conn);
		$msg = "The new question has been added.";
		if ($renumbered) $msg .= " The order of the questions was modified accordingly.";
		$saved = 'Y';
		$action = 'questionsave';
		$sql = "UPDATE lender_forms SET lender_last_update = NOW() "
			. "WHERE lender_id = " . $lender;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed to update lender_last_update after adding a new special question: "
				. mysqli_error($conn));
		}
	}	
} 

if ($err == '' && $action == 'save') {
	$sql = 'UPDATE lender_questions SET '
		. 'ques_listorder = ' 	. $ques_listorder . ', '
		. 'ques_field = "'		. $ques_field . '", '
		. 'ques_indent = '		. $ques_indent . ', '
		. 'ques_title = "'		. $ques_title . '", '
		. 'ques_text = "'		. mysqli_real_escape_string($conn, $ques_text) . '", '
		. 'ques_format = "'		. $ques_format . '", '
		. 'ques_options = "'	. $ques_options . '", '
		. 'ques_width = '		. $ques_width . ', '
		. 'ques_lines = '		. $ques_lines . ', '
		. 'ques_blanked = "'	. $ques_blanked . '", '
		. 'ques_blanked_field = "' . $ques_blanked_field . '", '
		. 'ques_forced = "'		. SaveText($ques_forced) . '", '
		. 'ques_dflt = "'		. $ques_dflt . '", '
		. 'ques_dflt_PHP = "'	. SaveText($ques_dflt_PHP) . '", '
		. 'ques_reqd = "'		. $ques_reqd . '", '
		. 'ques_submit = "'		. $ques_submit . '", '
		. 'ques_disable = "'	. $ques_disable . '", '
		. 'ques_skip = "'		. $ques_skip . '", '
		. 'ques_skip_PHP = "' 	. SaveText($ques_skip_PHP) . '" '
		. 'WHERE ques_id = ' . $ques_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when updating question info:<br>"
			. mysqli_error($conn) . '<br>SQL: ' . $sql;
		$action = '';
	} else {
		$ques_id = mysqli_insert_id($conn);
		$msg = "The question has been updated.";
		if ($renumbered) $msg .= " The order of the questions was modified accordingly.";
		$saved = 'Y';
		$action = 'questionsave';
		$sql = "UPDATE lender_forms SET lender_last_update = NOW() "
			. "WHERE lender_id = " . $lender;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed to update lender_last_update after updating a special question: "
				. mysqli_error($conn));
		}
	}	
}	

if ($err == '' && $action == 'questionsave') {
	if ($renumbered) {				
		// update the other list order values for this lender form
		$a = array();
		$sql = 'SELECT ques_listorder, ques_id '
			.	'FROM lender_questions '
			.	'WHERE ques_lender = ' . $ques_lender
			.	' ORDER BY ques_listorder, ques_id DESC';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Couldn't retrieve special questions order for lender ID " . $ques_lender
				. ': ' . mysqli_error($conn));
		} else {
			while($row = mysqli_fetch_row($qry)) {
				$a[] = $row;
			}
			$last = $a[0][0];
			$changed = false;
			
			for ($x = 1; $x < count($a); $x++) {
				if ($a[$x][0] == $last) {
					$changed = true;
					echo '<br>Added 1 to ques ' . $a[$x][0] . ", index " . $a[$x][1];
					$a[$x][0] = $a[$x][0] + 1;
				}
				$last = $a[$x][0];
			}
			if ($changed) {
				foreach ($a as $i => $b) {
					$sql = 'UPDATE lender_questions '
						.	'SET ques_listorder = ' . $b[0]
						.	' WHERE ques_id = ' . $b[1];
					$qry = mysqli_query($conn, $sql);
					if (!$qry) {
						trigger_error("Couldn't update special questions order for lender ID " 
							. $ques_lender	. ': ' . mysqli_error($conn));
						break;
					}
				}
			} // end of one listorder was changed
		} // end of good query for list	
	} // end of was renumbered
	$action = 'cancel';
//	$action = '';
}	

mysqli_close($conn);
 
if ($action == "cancel") {		
	$lnk = PagePop();
	$action = "goto";

} elseif ($action == "home") {
	$lnk = "adiMain.php";
	$action = "goto";

} else {
	$action = "";	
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

<title>Special Lender Question</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var msg = "<?php echo $msg;?>";
if (msg > '') alert(msg);

var actn = "<?php echo $action;?>";
var lnk  = "<?php echo $lnk;?>";
if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function Changed()
{
	document.getElementById('saved').value == "N";
	document.getElementById('saveBtn').disabled = false;

	if (document.getElementById('ques_id').value > -1) {
		document.getElementById('cancelBtn').value = "Cancel Changes";		 
		document.getElementById('cancelBtn').setAttribute('onclick', "SubmitIt('refresh')");
	} else {
		document.getElementById('cancelBtn').value = "Don't Add";		 
		document.getElementById('cancelBtn').setAttribute('onclick', "SubmitIt('cancel')");
	}
}

function ChangedBlanked(init)
{
	if (init == undefined) init = false;
	
	var val = document.getElementById('ques_blanked').value;
	if (val == 'Yes' || val == 'No') {
		document.getElementById('blankedSpan').style.display = '';
	} else {
		document.getElementById('blankedSpan').style.display = 'none';
		document.getElementById('ques_blanked_field').value = '';
	}
	if (!(init)) Changed();
}

function ChangedDflt(fld)
{
	if (fld == undefined) return;
	var reg = document.getElementById('ques_dflt');
	var php = document.getElementById('ques_dflt_PHP');
	var txt = '';
	var usr = "<?php echo $_SESSION['sn_user_id'];?>";
	
	if (fld == "reg") {
		if (reg.value > '' && php.value > '') {
			if (usr == "3") {
				reg.value = "(PHP Code)";
			} else {
				txt = "If you change the default, the PHP code for the default will be cleared.\n";
				txt += "Only a programmer can restore that code if you delete it.\n";
				txt += "\nClick OK to continue or Cancel to abort.";
				if (Confirm(txt)) {
					php.value = '';
				} else {
					reg.value = "(PHP Code)";
				}
			}
		}
	} else {
		if (php.value > '') {
			reg.value = "(PHP Code)";
		} else {
			reg.value = '';
		}
	}
		
	Changed();
	document.getElementById('saveBtn').focus();

}

function ChangedFormat(init)
{
	if (init == undefined) init = "N";
	var opt = document.getElementById('ques_format').value;
	
// hide all of the optional info.
	document.getElementById('rowOptions').style.display = "none";
	document.getElementById('widthline').style.display = "none";
	document.getElementById('linesctl').style.display = "none";
	
	if (opt == "H") {
		document.getElementById('ques_options').value = "";
		document.getElementById('optionDefaultMsg').style.display = "none";
		document.getElementById('selectDefaultMsg').style.display = "none";
		document.getElementById('ques_title').value = '';
		document.getElementById('ques_field').value = '';
		document.getElementById('ques_dflt').value = '';
		document.getElementById('ques_dflt_PHP').value = '';
		document.getElementById('ques_reqd').checked = false;
		document.getElementById('ques_disable').checked = false;
		document.getElementById('ques_submit').checked = false;
		document.getElementById('ques_width').value = "0";
		document.getElementById('ques_lines').value = "1";
		document.getElementById('ques_blanked').value = '--';
		
		document.getElementById('spanQuesText').innerHTML = "Heading Text:";
		document.getElementById('titleRow').style.display = "none";
		document.getElementById('fieldRow').style.display = "none";
		document.getElementById('defaultRow').style.display = "none";
		document.getElementById('extrasRow').style.display = "none";
		document.getElementById('formatRow').style.display = "none";
		document.getElementById('HTMLspan').style.display = "";
		document.getElementById('PHPdefaultRow').style.display = "none";
		document.getElementById('PHPoverrideRow').style.display = "none";

	} else {
		document.getElementById('spanQuesText').innerHTML = "Question Text:";
		document.getElementById('titleRow').style.display = "";
		document.getElementById('fieldRow').style.display = "";
		document.getElementById('defaultRow').style.display = "";
		document.getElementById('extrasRow').style.display = "";
		document.getElementById('formatRow').style.display = "";
		document.getElementById('HTMLspan').style.display = "none";
		document.getElementById('PHPdefaultRow').style.display = "";
		document.getElementById('PHPoverrideRow').style.display = "";
	
		if (opt == "R" || opt == "L") {
			document.getElementById('rowOptions').style.display = "";
			if (opt == "L") {
				document.getElementById('selectDefaultMsg').style.display = "";
				document.getElementById('optionDefaultMsg').style.display = "none";
				document.getElementById('ques_reqd').checked = false;
				document.getElementById('ques_reqd').disabled = true;
			} else {
				document.getElementById('selectDefaultMsg').style.display = "none";
				document.getElementById('optionDefaultMsg').style.display = "";
				document.getElementById('ques_reqd').disabled = false;
			}
			
		} else {
			document.getElementById('ques_options').value = "";
			document.getElementById('optionDefaultMsg').style.display = "none";
			document.getElementById('selectDefaultMsg').style.display = "none";
			document.getElementById('ques_reqd').disabled = false;
			document.getElementById('widthline').style.display = "";
			if (opt == "TL") {
				document.getElementById('linesctl').style.display = "";
			}
		}
	}
	
	if (init == "N") {
		document.getElementById('ques_lines').value = "1";
		if (opt == "R" || opt == "L" || opt == "H") {
			document.getElementById('ques_width').value = "0";
			document.getElementById('ques_blanked').value = '-';
			if (opt == "R") document.getElementById('ques_options').value = "Yes|No";
			
		} else if (opt == "TT") {
			document.getElementById('ques_width').value = "16";
		} else if (opt == "TL") {
			document.getElementById('ques_width').value = "80";
			document.getElementById('ques_lines').value = "2";
		} else {
			document.getElementById('ques_width').value = "30";
		}
		Changed();
	}
}

function ChangedQuesText()
{
	var titl = document.getElementById('ques_title').value;
	var ques = document.getElementById('ques_text').value;
	var txt = ques;
	
	if (document.getElementById('ques_format').value == "H") {
		txt = "<span style='font-size:110%'><b>" + txt + '</b></span>';
	} else if (titl > '') {
		txt = '<b>' + titl + '</b>&nbsp;-&nbsp;' + txt;
	}
	document.getElementById('quesDisplay').innerHTML = txt;
	
	Changed();
}

function ChangedSeqn()
{
	var ctl = document.getElementById('ques_listorder');
	var biggest = <?php echo $max_order + 1;?>;
	if (!(ctl.value > "")) ctl.value = biggest;
	Changed();
}
	
function DeleteQuestion()
{
	if (confirm("ARE YOU SURE?\n\nClick OK to permanently delete this question.")) {
		SubmitIt('drop');
	}
}

function ChangedWidth()
{
	// can only be changed if a text field is selected.
	
	var mx = StringToNumber(document.getElementById('ques_width').value);
	var f = document.getElementById('ques_format').value;
	
	if (mx < 3) {
		if (f == 'TT') mx = 16;
		else mx = 30;
		document.getElementById('ques_width').value = mx;
		alert("Too small. Have set to default.");
	}

	Changed();
}

function SubmitIt(actn)
{
	
	if (actn == undefined) actn = '';

	document.getElementById('action').value = actn;
	EnableAllControls(document.adiLenderQuestionInfo);
	document.adiLenderQuestionInfo.submit();	
}

function TestIt(type)
{
	var frm = <?php echo $lender_id;?>;
	var ques = <?php echo $ques_id;?>;
	var url = "adiTestLenderPHP.php?frm=" + frm + "&ques=" + ques + "&type=" + type;
	var atr = "width=500, height=400, screenX=100, left=100, screenY=50, top=50, scrollbars=yes, " +
		"toolbar=no, location=no, directories=no, status=no, menubar=no, copyhistory=no, resizable=yes";
	var test = window.open(url, "test", atr);
}

function ViewForm()
{
	var fn = "<?php echo $lender_file;?>";
	var rand = Math.floor((Math.random() * 1000) + 1);
	var url = "/lenderflattened/" + fn + "?r=" + rand;
	var atr = "width=800, height=655, screenX=100, left=100, screenY=50, top=50, scrollbars=yes, toolbar=no, location=no, directories=no, status=no, menubar=no, copyhistory=no, resizable=yes";
	var view = window.open(url, "lender" + rand, atr);
}	

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>
<body>
<div class="container">
<form name="adiLenderQuestionInfo" action="adiLenderQuestionInfo.php" method="post">

<?php 
	if ($ques_id == -1) $txt = "Add New Question";
	else $txt = "Edit Special Question";

	PageHeader($txt);
	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));		
		$err = '<br>' . $err . '<br><br>'
			. "If the problem persists, please contact Tech Support.<br><br>"
			. '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
		die($err);
	} 
?>

<input type="hidden" name="action" 		id="action" 	value="<?php echo $action;?>" />
<input type="hidden" name="orig_order"	id="orig_order"	value="<?php echo $orig_order;?>" />
<input type="hidden" name="ques_id"		id="ques_id"	value="<?php echo $ques_id;?>" />
<input type="hidden" name="ques_lender"	id="ques_lender"value="<?php echo $ques_lender;?>" />
<input type="hidden" name="saved"		id="saved"		value="<?php echo $saved;?>" />

<table id="settings" style="width:99%; margin-top:5px">
    <tr>
    	<td style="vertical-align:top; width:75%">
    		<table>
    			<tr>
    				<td style="padding-right:20px"><b>Lender Name:</b></td>
    				<td><?php echo $lender_name;?></td>
    			</tr>
    			<tr>
    				<td style="padding-right:20px"><b>Form Name:</b></td>
    				<td><?php echo $lender_form . " (" . $ques_lender . ")";?></td>
    			</tr>
    			<tr>
    				<td style="padding-right:20px"><b>Version Info:</b></td>
    				<td><?php echo $lender_version;?></td>
    			</tr>
    			<tr>
    				<td style="padding-right:20px"><b>Active:</b></td>
    				<td><?php if ($lender_active == "Y") echo "Yes"; else echo "No";?></td>
    			</tr>
    		</table>
		</td>
    
        <td style="vertical-align:top">
            <table style="float:right">
                <tr><td><a href="javascript: SubmitIt('cancel')">Back</a></td></tr>
                <tr><td><a href="javascript: SubmitIt('home')">Main Menu</a></td></tr>
                
            <?php 
            if ($ques_id > -1) { ?>
                <tr><td style="padding-top:10px">
                	<a href="javascript: DeleteQuestion()">Delete this Question</a>
                </td></tr><?php
            } ?>
            </table>
        </td>
    </tr>
</table> 
<p class="adiblue" style="font-size:110%"><?php
	if ($ques_id == -1) $txt = "Enter the information for the new queston and click 'Save'.";
	else $txt = "Enter your changes and click 'Save'.";
	echo '<b>' . $txt . '</b>'; ?>
</p>

<?php
	if (stripos($lender_name, "Quicken") !== false) { ?>
		<p class="adiblue" style="font-size:80%">
			Note: Any field beginning with "ql_bc" will <u>not</u> show on the Approve Order page.
		</p><?php
	}
?>

<table id="question" style="margin-top:20px;">
	<tr id="fieldRow">
		<td style="padding-bottom:5px; padding-right:20px; font-weight:bold; width:15%">Field Name:</td>
		<td style="padding-bottom:5px; width:35%">
			<input type="text" name="ques_field" id="ques_field" size="30"
				value ="<?php echo $ques_field;?>" onchange="Changed()" />
		</td>
		<td>&nbsp;</td>
	</tr>
	<tr>
		<td style="padding-bottom:5px; padding-right:20px; font-weight:bold">Presentation:</td>
		<td style="padding-bottom:5px">
			<select name="ques_format" id="ques_format" onchange="ChangedFormat()">
				<?php OptionsFromArray2($aryFormats, $ques_format);?>
			</select>
		</td>
		<td rowspan="9" style="padding-left:15px">
			<table id="PHPCode">
				<tr>
					<td>
						<b>PHP Code to Skip Question:</b><?php
						if (strlen($ques_skip_PHP) > 0) { ?>
							<span style="float:right">
								<a href="javascript:TestIt('skip')">Test Code</a>
							</span><?php
						} ?><br>	
						<span class="adiblue" style="font-size:80%">
							A return of "true" means that this Special Question will NOT be shown.<br>
						</span>
						<textarea name="ques_skip_PHP" id="ques_skip_PHP" onchange="Changed()" 
							rows="10" cols="56"	tabindex="99"
							<?php if ($_SESSION['sn_user_id'] != 3) echo ' disabled';
							?>><?php echo $ques_skip_PHP;?></textarea>
					</td>
				</tr>
				<tr id="PHPdefaultRow">
					<td style="padding-top:10px; vertical-align:top">
						<b>PHP Code for Default:</b><?php
						if (strlen($ques_dflt_PHP) > 0) { ?>
							<span style="float:right">
								<a href="javascript:TestIt('default')">Test Code</a>
							</span><?php
						} ?><br>
							<span class="adiblue" style="font-size:80%; line-height:150%">
								Value returned by any code here will become the field's default.<br>
							</span>
						<textarea name="ques_dflt_PHP" id="ques_dflt_PHP" 
							onchange="ChangedDflt('php')" 
							rows="8" cols="56"	tabindex="100"
							<?php if ($_SESSION['sn_user_id'] != 3) echo ' disabled';
							?>><?php echo $ques_dflt_PHP;?></textarea>
					</td>
				</tr>
				<tr id="PHPoverrideRow">
					<td style="vertical-align:top; padding-top:10px">
						<b>PHP Code to Override Answer:</b><br>
						<span class="adiblue" style="font-size:80%; line-height:150%">
							This is the last logic applied. (All fields are now $data['xx'] values.)
						</span><br>
						<textarea name="ques_forced" id="ques_forced" onchange="Changed()" 
							rows="8" cols="56"	tabindex="100"
							<?php if ($_SESSION['sn_user_id'] != 3) echo ' disabled';
							?>><?php echo $ques_forced;?></textarea>
					</td>
			</table>
		</td>
	</tr>
	<tr id="rowOptions">
		<td style="padding-bottom:5px; padding-right:20px; vertical-align:top">
			<b>Option List:</b><br>
			<span style="font-size:75%">Min of 2 options.<br>Separate with bars.</span>
		</td>
		<td style="padding-bottom:5px">
			<textarea name="ques_options" id="ques_options" rows="3" cols="48"
				onchange="Changed()"><?php echo $ques_options;?></textarea> 
		</td>
	</tr>
	<tr>
		<td style="padding-bottom:5px; padding-right:20px; font-weight:bold">Question Order:</td>
		<td style="padding-bottom:5px">
			<input type="text" name="ques_listorder" id="ques_listorder" size="2" 
				value ="<?php echo $ques_listorder;?>" onchange="ChangedSeqn()" />
			<span style="padding-left:40px; padding-right:5px; font-weight:bold">Indent:</span><?php
			$iary = array(1,2,3,4);?>
			<select name="ques_indent" id="ques_indent" onchange="Changed()"><?php
				OptionsFromArray(array(1,2,3,4), $ques_indent);?>
			</select>
			
		</td>
	</tr>
	<tr id="titleRow">
		<td style="padding-bottom:5px; vertical-align:top; padding-right:20px">
			<b>Question Title:</b></td>
		<td style="padding-bottom:5px; vertical-align:top">
			<input type="text" name="ques_title" id="ques_title" onchange="ChangedQuesText()"
				size="30" value="<?php echo $ques_title;?>" />
		</td>
	</tr>
	<tr>
		<td style="padding-bottom:5px; vertical-align:top; padding-right:20px;">
			<span id='spanQuesText' style="font-weight:bold"><?php 
				if ($ques_format == "H") echo 'Heading Text:'; else echo 'Question Text:';?>
			</span><br>
			<span id="HTMLspan"style="font-size:75%">Always printed bold.</span></td>
		<td style="padding-bottom:5px">
			<textarea name="ques_text" id="ques_text" rows="5" cols="48"
				onchange="ChangedQuesText()"><?php echo $ques_text;?></textarea> 
		</td>
	</tr>
	<tr>
		<td style="padding-bottom:5px; vertical-align:top; padding-right:20px">
			<b>Appearance:</b></td>
		<td id="quesDisplay"style="padding-bottom:10px"><?php 
			if ($ques_title > '') echo '<b>' . $ques_title . '</b>&nbsp;-&nbsp;' . $ques_text;
			elseif ($ques_format == "H" && $ques_indent == 1) echo '<b>' . $ques_text . '</b>';
			else echo $ques_text;?>
		</td>
	</tr>
	<tr id="defaultRow">
		<td style="padding-bottom:5px; padding-top:10px; vertical-align:top; padding-right:20px">
			<b>Default Value:</b><br>
			<span style="font-size:75%">(Max of 255 chars.)</span>
		</td>
		<td style="padding-top:10px; vertical-align:top">
			<input type="text" name="ques_dflt" id="ques_dflt" size="64"
				onchange="ChangedDflt('reg')" value="<?php echo $ques_dflt;?>" /><br> 
			<span id="selectDefaultMsg" class="adiblue" style="font-size:80%; padding-top:5px">
				The first item in the Option List will be the default if you do not enter one.
			</span>
			<span id="optionDefaultMsg" class="adiblue" style="font-size:80%; padding-top:5px">
				Any entry here must <u>exactly</u> match one of the Option List items.
			</span>
		</td>
	</tr>
	<tr>
		<td style="padding-top:10px; padding-right:20px; vertical-align:top">
			<b>On Approve Order:</b><br>
		</td>
	
		<td style="padding-top:10px; vertical-align:top; 
			line-height:175%">
			Skip this Question if there is no:&nbsp;&nbsp;
			<select name="ques_skip" id="ques_skip" onchange="Changed()"><?php
				$ary = array(
					"N" => "(Never skip.)", "A" => "(Always skip.)", "C" => "Conversion", 
					"L" => "Litigation", "P" => "Phasing", "S" => "Special Asmt"
				);
				OptionsFromArray2($ary, $ques_skip); ?>
			</select>
			<span id="extrasRow"><br>
				<input type="checkbox" name="ques_reqd" id="ques_reqd" onclick="Changed()" 
					<?php if($ques_reqd == "Y") echo ' checked';?> />
				An entry for this field is required.<br>
				<input type="checkbox" name="ques_disable" id="ques_disable" onclick="Changed()" 
					<?php if($ques_disable == "Y") echo ' checked';?> />
				Disable this field if the default answer is 'Yes'.<br>
				<input type="checkbox" name="ques_submit" id="ques_submit" onclick="Changed()" 
					<?php if($ques_submit == "Y") echo ' checked';?> />
				Submit Approve Order when value is changed.<br>
			</span>		
		</td>
	</tr>
    
	<tr id="formatRow">
		<td style="padding-right:20px; padding-top:10px; vertical-align:top">
			<b>On the Report:</b>
		</td>
		<td style="padding-top:10px; vertical-align:top">
			<table style="margin-top:0px">
				<tr>
					<td>Blank when:</td>
					<td>
						<select name="ques_blanked" id="ques_blanked" 
							onchange="ChangedBlanked()" >
							<?php OptionsFromSubArray2($aryLenderBlankIf, $ques_blanked);?>
						</select>
					</td>
				<tr id="blankedSpan">
					<td style="padding-left:10px">Field to test:</td>
					<td>
						<input type="text" name="ques_blanked_field" id="ques_blanked_field"
							size="20" onchange="Changed()"
							value="<?php echo $ques_blanked_field;?>" />
					</td>
				</tr>
				
				<tr id="widthline">
					<td style="padding-top:10px; padding-right:10px">Max Line Width:</td>
					<td style="padding-top:10px">
						<input type="text" name="ques_width" id="ques_width" onchange="ChangedWidth()"
							size="2" style="text-align:center" value="<?php echo $ques_width;?>" />
						<span id="linesctl" style="padding-left:10px">Max Lines:&nbsp;
							<select name="ques_lines" id="ques_lines" onchange="Changed()"><?php
								$ary = array(1,2,3,4,5,6,7,8,9);
								OptionsFromArray($ary, $ques_lines);?>
							</select>
						</span>
					</td>
				</tr>
			</table>
		</td>
	</tr>
    <tr>
    	<td colspan="2" style="padding-top:25px; padding-bottom:40px">
    		<table style="width:100%">
    			<tr>
    				<td style="width:50%; text-align:center;">
						<input type="button" name="saveBtn" id="saveBtn" value="Save" 
							onclick="SubmitIt('save')" />
    				</td>
    				<td style="width:50%; text-align:center;">
						<input type="button" name="cancelBtn" id="cancelBtn" value="Back" 
							onclick="SubmitIt('cancel')" />
    				</td>
    			</tr>
    		</table>
    	</td>
    </tr>
</table>

<script type="text/javascript">

	document.getElementById('action').value = '';
	ChangedFormat("Y");
	if (document.getElementById('saved').value == "Y") {
		document.getElementById('saveBtn').disabled = true;
		if (document.getElementById('ques_id').value > -1) {
			document.getElementById('cancelBtn').value = "Back";
		} else {
			document.getElementById('cancelBtn').value = "Don't Add";
		}
	} else {
		document.getElementById('saveBtn').disabled = false;
		if (document.getElementById('ques_id').value > -1) {
			document.getElementById('cancelBtn').value = "Cancel Changes";
		} else {
			document.getElementById('cancelBtn').value = "Don't Add";
		}
	}
	
	ChangedBlanked(true);
		
</script>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
