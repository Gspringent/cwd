<?php
include_once("adiInclude.php");
SessionSet(false, "adiLenderFormatInfo");
/*
	Shows details of special format for a lender field. 
*/

// Test for active session:
if (!isset($_SESSION['sn_lender'])) 	die("No lender ID in session.");

// Navigation
PagePut("adiLenderFormatInfo.php");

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

$conn = ConnectDB();

// Get info on form.
$sql = "SELECT * FROM lender_forms WHERE lender_id = " . $lender;
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	$err = "Error retrieving form data:<br>" . mysqli_error($conn)
		. '<br>SQL: ' . $sql;
	$action = '';
} else {
	$row = mysqli_fetch_assoc($qry);
	$row = ReadPrep($row);
	extract($row);
	mysqli_free_result($qry);
}

if (isset($_GET['id'])) {
	$fmt_id = $_GET['id'];
	if ($fmt_id == -1) {
		if ($lender_blank_na == 'Y') $fmt_blanked = "(n/a)";
		$action = "";
	} else {
		$action = "refresh";
	}
	
} else {
	$fmt_id = NullPost('fmt_id', -1);
}

if ($action == "refresh" && $fmt_id > -1) {
	$sql = 'SELECT * FROM lender_formats '	
		.	'WHERE fmt_id = ' . $fmt_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Error retrieving format data:<br>"
			. mysqli_error($conn);
			
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No format data retured for format " . $fmt_id;
		mysqli_free_result($qry);
		
	} else {
		$row = mysqli_fetch_assoc($qry);
		// The ques_text field can contain HTML, so it cannot be stripped of code.
		//	Do ReadPrep on individual fields instead of on array.
		extract($row);
		mysqli_free_result($qry);
		$old_field = $fmt_field;
		$saved = 'Y';
	}
	$action = '';
	
} else {
	// load the data from the form, or use a default.
	$fmt_lender 	= $lender;
	$fmt_field 		= NullPost('fmt_field');
	$fmt_ques		= NullPost('fmt_ques');
	$fmt_width		= NullPost('fmt_width', 30);
	$fmt_lines		= NullPost('fmt_lines', 1);
	$fmt_blanked	= NullPost('fmt_blanked', $lender_blank_na);
	$fmt_blanked_field = NullPost('fmt_blanked_field');
	$fmt_forced		= NullPost('fmt_forced');
	$old_field		= NullPost('old_field');
}

if ($err == '' && $action == 'drop') {
	$sql = "DELETE FROM lender_formats WHERE fmt_id = " . $fmt_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when deleting format ID " . $fmt_id . ":<br>"
			. mysqli_error($conn) . '<br>SQL: ' . $sql;
		$action = '';
	} else {
		$msg = "This format was successfully deleted.";
		$action = "cancel";
		$sql = "UPDATE lender_forms SET lender_last_update = NOW() "
			. "WHERE lender_id = " . $lender;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed to update lender_last_update after deleting a special format: "
				. mysqli_error($conn));
		}
	}
}

if ($err == '' && $action == 'save') {
	// be sure field name does not contain a space.
	$fmt_field = str_replace(" ", "_", $fmt_field);
	
	// validate input
	if (!$fmt_field > '' || !$fmt_ques > '' || !is_numeric($fmt_width)
	|| !is_numeric($fmt_lines) || !$fmt_blanked > '') {
		$msg = "All fields except Forced Value require an entry.\\n\\n"
			. "Please complete the missing information and try again.";
		$action = '';
	} elseif (($fmt_blanked == 'Yes' || $fmt_blanked == 'No') && !$fmt_blanked_field > '') {
		$msg = "Please enter the field to be tested for 'Yes' or 'No'.\\n\\n";
		$action = '';
	}	
}

if ($err == '' && $action == 'save' && $fmt_id == -1) {
	$sql = "INSERT INTO lender_formats ( "
		.	"fmt_lender, fmt_field, fmt_ques, fmt_width, fmt_lines, "
		.	"fmt_blanked, fmt_blanked_field, fmt_forced ) "
		.	"VALUES ( "
		.	$fmt_lender . ", "
		.	'"' . $fmt_field . '", '
		.	'"' . $fmt_ques . '", '
		.	$fmt_width . ', '
		.	$fmt_lines . ', '
		.	'"' . $fmt_blanked . '", '
		.	'"' . $fmt_blanked_field . '", '
		.	'"' . $fmt_forced . '" )';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when adding new format:<br>"
			. mysqli_error($conn) . '<br>SQL: ' . $sql;
		$action = '';
	} else {
		$fmt_id = mysqli_insert_id($conn);
		$msg = "The new format has been added.";
		$old_field = $fmt_field;
		$saved = 'Y';
		$action = '';
		
		$sql = "UPDATE lender_forms SET lender_last_update = NOW() "
			. "WHERE lender_id = " . $lender;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed to update lender_last_update after adding a new special format: "
				. mysqli_error($conn));
		}
	}	
} 

if ($err == '' && $action == 'save') {
	$sql = 'UPDATE lender_formats SET '
		. 'fmt_field = "'	. $fmt_field . '", '
		. 'fmt_ques = "'	. $fmt_ques . '", '
		. 'fmt_width = '	. $fmt_width . ', '
		. 'fmt_lines = '	. $fmt_lines . ', '
		. 'fmt_blanked = "'	. $fmt_blanked . '", '
		. 'fmt_blanked_field = "'	. $fmt_blanked_field . '", '
		. 'fmt_forced = "'	. $fmt_forced . '" '
		. 'WHERE fmt_id = ' . $fmt_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when updating format info:<br>"
			. mysqli_error($conn) . '<br>SQL: ' . $sql;
		$action = '';
	} else {
		$fmt_id = mysqli_insert_id($conn);
		$msg = "The format has been updated.";
		$saved = 'Y';
		$old_field = $fmt_field;
		$action = 'cancel';
		
		$sql = "UPDATE lender_forms SET lender_last_update = NOW() "
			. "WHERE lender_id = " . $lender;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed to update lender_last_update after updating a special format: "
				. mysqli_error($conn));
		}
	}	
}	

$in_special = 'N';
$in_lender = 'N';
$dup_format = 'N';
$lender_field_type = '';
$lender_field_size = '';

if ($err == '' & $fmt_field > '') {

	// see if field name is in Special Questions.
	$sql = 'SELECT ques_format FROM lender_questions '
		.	'WHERE ques_lender = ' . $lender
		.	' AND ques_field = "' . $fmt_field . '"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed checking field name in lender_questions: " 
			. mysqli_error($conn) . '  SQL: ' . $sql);
	} else {
		if (mysqli_num_rows($qry) > 0) $in_special = "Y";
		mysqli_free_result($qry);
	}
	
	// see if field is in Lender Data.
	$sql = 'SELECT DataType, MaxSize FROM lender_fields '
		.	'WHERE FieldName = "' . $fmt_field . '"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed checking field name in lender_fields: " 
			. mysqli_error($conn) . '  SQL: ' . $sql);
		
	} else {
		$recs = mysqli_num_rows($qry);
		if ($recs > 0) {
			$in_lender = "Y";
			$row = mysqli_fetch_row($qry);
			$lender_field_type = $row[0];
			$lender_field_size = $row[1];
		}
		mysqli_free_result($qry);
	}
	
	if ($fmt_field != $old_field) {
	// this is new or changed. Either way, the new name should not
	//	be in the lender_formats table.
		$sql = "SELECT * FROM lender_formats "
			.	'WHERE fmt_lender = ' . $lender
			.	' AND fmt_field = "' . $fmt_field . '"';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed checking for duplicate name in lender_formats: " 
			. mysqli_error($conn) . '  SQL: ' . $sql);
		} else {
			if (mysqli_num_rows($qry) > 0) {
				$dup_format = 'Y';
			}
			mysqli_free_result($qry);
		}
	} // end of dup test.
} // end of fmt_field > ''	

mysqli_close($conn);

PagePut("adiLenderFormatInfo.php");

if ($action == "cancel" || $action == "back") {		
	$lnk = PagePop();
	$action = "goto";

} elseif ($action == "home") {
	$lnk = "adiMain.php";
	$action = "goto";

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

<title>Automated Lender Form Formats</title>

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
	document.getElementById('saved').value = "N";
	document.getElementById('saveBtn').disabled = false;
	document.getElementById('cancelBtn').value = "Cancel";
}

function ChangedBlanked(init)
{
	if (init == undefined) init = false;
	
	var val = document.getElementById('fmt_blanked').value;
	if (val == 'Yes' || val == 'No') {
		document.getElementById('blankedSpan').style.display = '';
	} else {
		document.getElementById('blankedSpan').style.display = 'none';
		document.getElementById('fmt_blanked_field').value = '';
	}
	if (!(init)) Changed();
}

function ChangedField()
{
	Changed();
	SubmitIt();
}

function ChangedForced()
{
	var ctl = document.getElementById('fmt_forced');
	var val = ctl.value;
	while (val.indexOf('"') > -1) {
		val = val.replace('"', "'");
	}
	ctl.value = val;
	if (val > '') {
		SelectSet(document.adiLenderFormatInfo['fmt_blanked'],'--');
		document.getElementById('fmt_blanked').disabled = true;
		
	} else {
		// field has been cleared
		document.getElementById('fmt_blanked').disabled = false;
	}
	Changed();
}

function ChangedWidth()
{
	var mx = StringToNumber(document.getElementById('fmt_width').value);
	
	if (mx < 5 || mx > 255) {
		alert("Value must be from 5 to 255 characters. Reset to default of 30.");
		document.getElementById('fmt_width').value = 30;
	}
	
	Changed();
}

function DeleteFormat()
{
	if (confirm("ARE YOU SURE?\n\nClick OK to permanently delete this format.")) {
		SubmitIt('drop');
	}
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiLenderFormatInfo);
	document.adiLenderFormatInfo.submit();	
}

function ViewForm()
{
	var fn = "<?php echo $lender_file;?>";
	var rand = Math.floor((Math.random() * 1000) + 1);
	var url = "/lenderforms/" + fn + "?r=" + rand;
	var atr = "width=800, height=655, screenX=100, left=100, screenY=50, top=50, scrollbars=yes, toolbar=no, location=no, directories=no, status=no, menubar=no, copyhistory=no, resizable=yes";
	var view = window.open(url, "lender" + rand, atr);
}	

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>
<body>
<div class="container">
<form name="adiLenderFormatInfo" action="adiLenderFormatInfo.php" method="post">

<?php 
	if ($fmt_id == -1) $txt = "Add New Lender Data Format";
	else $txt = "Edit Lender Data Format";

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
<input type="hidden" name="fmt_id"		id="fmt_id"		value="<?php echo $fmt_id;?>" />
<input type="hidden" name="saved"		id="saved"		value="<?php echo $saved;?>" />
<input type="hidden" name="old_field"	id="old_field"	value="<?php echo $old_field;?>" />

<table id="settings" style="width:99%; margin-top:5px">
    <tr>
    	<td style="vertical-align:top; width:75%">
    		<table class="adiblue">
    			<tr>
    				<td style="font-size:150%; font-weight:bold">
    					<?php echo $lender_name;?>
    				</td>
    			</tr>
    			<tr>
    				<td style="font-size:140%; font-weight:bold">
    					<?php echo $lender_form . '&nbsp;&nbsp(' . $lender_id . ")";?>
    				</td>
    			</tr>
    			<tr>
    				<td style="padding-top:5px; color:gray; font-size:80%">
					    <?php echo $fmt_id;?>
    				</td>
    			</tr>
    			<tr>
    				<td class="adiblue" style="font-size:90%; padding-top:10px">
					    Remember: You can reduce the font size on the Automated Lender Form to include more text and lines.
    				</td>
    			</tr>
    		</table>
		</td>
    
        <td style="vertical-align:top">
            <table style="float:right"><?php 
            if ($fmt_id > -1) { ?>
                <tr><td>
                	<a href="javascript: DeleteFormat()">Delete this Format</a>
                </td></tr><?php
            } ?>
                <tr><td>
                	<a href="javascript: ViewForm()">View Lender Form</a>
                </td></tr>

                <tr><td style="padding-top:15px">
                	<a href="javascript: SubmitIt('cancel')">Back</a>
                </td></tr>
                <tr><td><a href="javascript: SubmitIt('home')">Main Menu</a></td></tr>
                
                        </table>
        </td>
    </tr>
</table> 
<p class="adiblue" style="font-size:110%; margin-left: 4px"><?php
	if ($fmt_id == -1) $txt = "Enter the information for the new format and click 'Save'.";
	else $txt = "Enter your changes and click 'Save'.";
	echo '<b>' . $txt . '</b>'; ?>
</p>

<table id="format" style="margin-top:20px;">
	<tr>
		<td style="padding-bottom:10px; padding-right:20px; font-weight:bold">Question #:</td>
		<td style="padding-bottom:10px">
			<input type="text" name="fmt_ques" id="fmt_ques" size="8" 
				value ="<?php echo $fmt_ques;?>" onchange="Changed()" />
		</td>
		<td class="adiblue" style="font-size:80%; padding-left:10px">
			This is only for your reference. It is not used by the program.
		</td>
	</tr>
	
	<tr>
		<td style="padding-bottom:10px; padding-right:20px; font-weight:bold">Field Name:</td>
		<td style="padding-bottom:10px">
			<input type="text" name="fmt_field" id="fmt_field" size="36"
				value ="<?php echo $fmt_field;?>" 
				onchange="ChangedField()" />
		</td>
		<td id="fldmsg" class="adiblue" style="font-size:80%; padding-left:10px">
			ONLY enter a field name from the Lender Fields spreadsheet.	
		</td>
	</tr>
	
	<tr>
		<td style="padding-bottom:10px; padding-right:20px">
			<b>Max Width:</b></td>
		<td style="padding-bottom:10px; vertical-align:top">
			<input type="text" name="fmt_width" id="fmt_width" size="2"
				onchange="ChangedWidth()" value="<?php echo $fmt_width;?>" />
		</td>
		<td id="width_msg" class="adiblue" style="font-size:80%; padding-left:10px">
			Set to the width available on the Automated Lender Form.
		</td>
	</tr>
	
	<tr>
		<td style="padding-bottom:10px; padding-right:20px; font-weight:bold">Max Lines:</td>
		<td style="padding-bottom:10px"><?php
			$iary = array(1,2,3,4);?>
			<select name="fmt_lines" id="fmt_lines" onchange="Changed()"><?php
				OptionsFromArray(array(1,2,3,4,5,6,7,8,9), $fmt_lines);?>
			</select>
		</td>
		<td class="adiblue" style="font-size:80%; padding-left:10px">
			Set to the number of lines available on the Automated Lender Form.
		</td>
	</tr>

	<tr>
		<td style="padding-bottom:10px; padding-right:20px">
			<b>Blank when:</b><br>
		</td>
		<td style="padding-bottom:10px">
			<select name="fmt_blanked" id="fmt_blanked" onchange="ChangedBlanked()">
				<?php OptionsFromSubArray2($aryLenderBlankIf, $fmt_blanked);?>
			</select>
			<span id="blankedSpan" style="padding-left:10px">
				<b>Field to test:</b>&nbsp;&nbsp;
				<input type="text" name="fmt_blanked_field" id="fmt_blanked_field"
					size="20" onchange="Changed()"
					value="<?php echo $fmt_blanked_field;?>" />
			</span>
		</td>
		<td class="adiblue" style="font-size:80%; padding-left:10px"><?php
			if ($lender_blank_na == 'Y') echo 'Setting to "(Never blanked.)" will allow "(n/a)" to print for this field.'; 
			else echo 'Selecting a value here will blank the answer when it meets the condition given.';?>
		</td>
	</tr>
	
	<tr>
		<td style="padding-bottom:10px; padding-right:20px; vertical-align:top">
			<b>PHP Override:</b><br>
		</td>
		<td style="padding-bottom:10px">
			<textarea name="fmt_forced" id="fmt_forced" cols="60" rows="6" 
				onchange="ChangedForced()"><?php echo $fmt_forced;?></textarea>
		</td>
		<td class="adiblue" style="font-size:80%; padding-left:10px; vertical-align:top">
			Contact Bruce if you need special logic for this field.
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

	// Set the field message.
	var in_lender = "<?php echo $in_lender;?>";
	var in_special = "<?php echo $in_special;?>";
	var dup = "<?php echo $dup_format;?>";
	var typ = "<?php echo $lender_field_type;?>";
	var siz = "<?php echo $lender_field_size;?>";
	var val = document.getElementById('fmt_field').value;
	var txt = '';
	
	if (val > '') {
		if (in_special == 'Y') {
			txt = '<span style="color:red">'
				+ '"' + val + '" is a "Special Question" field, not a Lender Data field.<br>'
				+ 'Edit that Special Question to change the format.' 
				+ '</span>';
			document.getElementById('fmt_field').value = '';
		
		} else if (dup == 'Y') {
			txt = '<span style="color:red; font-weight:bold">'
				+ '"' + val + '" is already in use for a Special Format for this form!<br>'
				+ 'Please enter a different name.'
				+ '</span>';
			document.getElementById('fmt_field').value = '';
			
		} else if (in_lender == 'N' && in_special == 'N') {
			txt = '<span style="color:red; font-weight:bold">'
				+ '"' + val + '" is not a field in the Lender Data!<br>'
				+ 'Please check the name and try again.'
				+ '</span>';
			document.getElementById('fmt_field').value = '';
			
		} else {
			txt = "This Field Name is a valid Lender Data '" 
				+ typ + "' field.<br>"
				+ "It's maximum size is " + siz + " characters.";
		}
	} else {
		txt = "Enter the name of a valid Lender Data field.";
	}
	document.getElementById('fldmsg').innerHTML = txt;
	
	var val = document.getElementById('fmt_field').value;
	if (val > '') {
		var reg = "<?php echo $lender_field_type;?>";
		if (reg == "Longtext") {
			// don't disable. Set new message.
			document.getElementById('width_msg').innerHTML =
				"Maximum number of characters <i>per line</i> in the multi-line box.";
		} else {
			if (!(document.getElementById('fmt_lines').value == 1)) {
				document.getElementById('fmt_lines').value = 1;
				document.getElementById('saved').value = "N";
				alert("Reset Max Lines to 1.  Please save change.");
			}
			document.getElementById('fmt_lines').disabled = true;
		}
		
	} else {
		// no field name - disable all fields but Question # & field name.
		document.getElementById('fmt_width').disabled = true;
		document.getElementById('fmt_lines').disabled = true;
		document.getElementById('fmt_blanked').disabled = true;
		document.getElementById('fmt_forced').disabled = true;
	}
	
	if (document.getElementById('fmt_forced').value > '') {
		if (!(document.getElementById('fmt_blanked').value == "--")) {
			SelectSet(document.adiLenderFormatInfo['fmt_blanked'], "--");
			document.getElementById('saved').value = "N";
		}
		document.getElementById('fmt_blanked').disabled = true;
	}
	
	ChangedBlanked(true);
		
	if (document.getElementById('saved').value == "Y") {
		document.getElementById('saveBtn').disabled = true;
	} else {
		document.getElementById('saveBtn').disabled = false;
		document.getElementById('cancelBtn').value = "Cancel";
	}
	
	document.getElementById('action').value = '';
	
	var un = <?php echo $un;?>;
	if (!(un == 3)) document.getElementById('fmt_forced').readOnly = true;
	
</script>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
