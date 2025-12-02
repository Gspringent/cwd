<?php
include_once("adiInclude.php");
SessionSet(false, "adiAttorneys");

/*
	THIS PAGE MUST ALWAYS BE OPENED IN A POP-UP WINDOW.
	If specific record is requested, select list is not shown.
	If 'new' is requested, a new record is inserted, then displayed for entry.
	Otherwise, the select list is presented and no record is initially displayed.
	Any record with "**" for the state cannot be edited.  (These are special cases
		for "unknown" and "self-managed".)
	
	2025-08-13
		Added field for atty_name (contact). Edited table to fill that data where available.
		

*/

/*
	var sel=document.getElementById('select_1');
	var G=sel.getElementsByTagName('optgroup');
	and get a label with G[index].label.
	
	To get a list of the options of the second optgroup:
	var ops=G[1].getElementsByTagName('option')
	
	To get the label of the optgroup of a particular option,
	remember that the optgroup is the parent node of its options:
	
	sel.options[selectedIndex].parentNode.label
	or
	sel.options[index].parentNode.label;
*/

// load variables
$err = '';
$val = '';
$display = '';	// the message displayed at the top.
$canEdit = $_SESSION['sn_can_edit'];
$conn = ConnectDB();

// ctl not being blank means that select control on calling page will be updated when this page is closed.
if (isset($_GET['ctl'])) 		$ctl = $_GET['ctl'];
elseif (isset($_POST['ctl']))	$ctl = $_POST['ctl'];
else $ctl = '';

if (isset($_GET['pge']))		$pge = $_GET['pge'];
elseif (isset($_POST['pge']))	$pge = $_POST['pge'];
else $pge = '';

$newAtty = NullPost('newAtty', "N");	// if "Y", new record is being added.

// if oneAtty is "Y", do not show the pick list
if (isset($_POST['oneAtty'])) 	$oneAtty = $_POST['oneAtty'];
elseif ($ctl > '')				$oneAtty = 'Y';		
else							$oneAtty = 'N';

if (isset($_POST['ListOrder'])) $ListOrder = $_POST['ListOrder'];
elseif ($_SESSION['sn_user_state'] > '') $ListOrder = "MyState";
else $ListOrder = "State";

$action 		= NullPost('action', "reload");
$saved 			= NullPost('saved', "Y");
$atty 			= NullPost('atty', 0);
$atty_name		= NullPost('atty_name');
$atty_company 	= NullPost('atty_company');
$atty_addr 		= NullPost('atty_addr');
$atty_city 		= NullPost('atty_city');
$atty_state 	= NullPost('atty_state', '??');
$atty_zip 		= NullPost('atty_zip');
$atty_phone 	= NullPost('atty_phone');
$atty_fax 		= NullPost('atty_fax');
$atty_email 	= NullPost('atty_email');
$atty_URL 		= NullPost('atty_URL');

if (isset($_GET['new'])) { 
	$atty = -1;
	
} elseif (isset($_GET['atty'])) {	// a specific company was requested so show info only for it.
	$atty = $_GET['atty'];
	$oneAtty = 'Y';
	$newAtty = 'N';
}

if ($action == 'remove') {
	// delete the new record that was just added.
	$sql = 'DELETE FROM attorneys WHERE atty_id = ' . $atty;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not remove attorney/agency record " . $atty . ".";
		$action = '';
	} elseif ($ctl > '') {
		$action = "removed";
	} else {
		$action = "";
		$oneAtty = "N";
	}
	$newAtty = "N";
	$saved = "Y";
	$atty = 0;
	$atty_name		= '';
	$atty_company 	= '';
	$atty_addr 		= '';
	$atty_city 		= '';
	$atty_state 	= '??';
	$atty_zip 		= '';
	$atty_phone 	= '';
	$atty_fax 		= '';
	$atty_email 	= '';
	$atty_URL 		= '';
}

if ($atty == -1) {
	// Insert new record and retrieve the ID.
	$sql = 'INSERT INTO attorneys (atty_state) VALUES ( "??" )';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not add new attorney/agency.<br>Error:  " 
			. mysqli_error($conn) . "<br>SQL was:  " . $sql;
		$action = '';
	} else {
		$atty = mysqli_insert_id($conn);
		$action 	= 'reload';
		$oneAtty 	= 'Y';  // don't show the pick list.
		$newAtty 	= 'Y';  // this is a new record.
		$saved		= 'N';
	}
}	

if ($action == "reload") {
	if ($atty > 0) {	
		$action = '';
		$sql = "SELECT * FROM attorneys "
			 . "WHERE atty_id = " . $atty;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Error retrieving attorney/agency data:<br>" . mysqli_error($conn);
		} else {
			if (mysqli_num_rows($qry) == 0) {
				// echo 'No rows returned.<br>';
			} else {
				$row = mysqli_fetch_assoc($qry);
				$row = ReadPrep($row);
				extract($row);
				$saved = "Y";
				if ($canEdit == "Y") {
					if (strlen($atty_company) == 0 || strlen($atty_addr) == 0 || strlen($atty_city) == 0 ||
						strlen($atty_state) == 0 || $atty_state == '??' || $atty_state == "--") $saved = 'N';
				}
			}
			mysqli_free_result($qry);
			$action = '';
		}
	} else {
		// atty is zero
	} // end of atty test.		
} // end of reload

$firmname = SavePrep($atty_company);

if ($action == 'save' && $err == '' && $atty > 0) {
// reset action to prevent multiple writes.	
	$action = '';
// validate data
	if (strlen($atty_company) == 0 && strlen($atty_name) == 0) $val .= "- Either Name or Firm is required.\\n";
	if (strlen($atty_addr) == 0)	$val .= "- Address is required.\\n";
	if (strlen($atty_city) == 0)	$val .= "- The city is required.\\n";
	if (strlen($atty_state) == 0 || $atty_state == "??" || $atty_state == '--') 
									$val .= "- You must select a state.\\n";
	if (strlen($atty_email) > 0) {
		if (!validEmail($atty_email, "adiAttorneys")) {
			$val .= " - The email you entered is invalid.\\n"
				. "   Reason: " . $_SESSION['sn_error'] . "\\n";
			$_SESSION['sn_error'] = '';
			$atty_email = '';
		}
	}
	
	if ($val > '')
		$val = "One or more required fields are missing or invalid:\\n\\n" . $val 
			 . "\\nPlease correct and try again.";
			 
	if ($val == '') {
	// post record.
		$sql = 'UPDATE `attorneys` SET '
		  . 'atty_name = "'		. SavePrep($atty_name) . '", '
		  . 'atty_company = "' 	. SavePrep($atty_company) . '", '
		  . 'atty_addr = "' 	. SavePrep($atty_addr) . '", '
		  . 'atty_city = "' 	. SavePrep($atty_city) . '", '
		  . 'atty_state = "' 	. SavePrep($atty_state) . '", '
		  . 'atty_zip = "' 		. SavePrep($atty_zip) . '", '
		  . 'atty_phone = "' 	. SavePrep($atty_phone) . '", '
		  . 'atty_fax = "' 		. SavePrep($atty_fax) . '", '
		  . 'atty_email = "' 	. SavePrep($atty_email) . '", '
		  . 'atty_URL = "' 		. SavePrep($atty_URL) . '"';
		$sql .= " WHERE atty_id = " . $atty;

		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Unable to update attorney/agency data:<br>Error: " . mysqli_error($conn) 
				. '<br>SQL was: ' . $sql;
		} else {	
			$saved		= 'Y';
			$action 	= 'saved';
			$newAtty	= 'N';
			// if control on another page is being updated, don't show the pick list.
			if (!$ctl > '') $oneAtty = 'N';
		}
	}
}

if ($newAtty == 'Y') $display = "New Attorney/Collection Agency";
elseif ($oneAtty == 'Y') $display = $atty_company;
else $display = 'Select an Attorney/Collection Agency from the list below:';

mysqli_close($conn);

$snuserstate = $_SESSION['sn_user_state'];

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

<title>Attorneys</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var atty = <?php echo $atty;?>;
var val  = "<?php echo $val;?>";
var ctln = "<?php echo $ctl;?>";
var pgen = "<?php echo $pge;?>";

var attyname	= "<?php echo $atty_company;?>";
var attystate 	= "<?php echo $atty_state;?>";

if (ctln > '' && pgen > '') {
	if (pgen == "adiCA1") 		var ctl = opener.document.adiCA1[ctln];
	else if (pgen == "adiCA5")	var ctl = opener.document.adiCA5[ctln];
	else if (pgen == "adiCA8")  var ctl = opener.document.adiCA8[ctln];
	else {
		alert("Page " + pgen + " is not set up for this page.");
		window.close();
	}
}

if (val > '') alert(val);

if (actn == "selected") {
	if (ctln > '' && !(attystate == "**")) {
		// "**" state indicates a special item that is not updated.
		if (SelectItemThere(ctl, atty)) {
			// update the name in the list in case it was changed.
			var idx = ctl.selectedIndex;
			ctl.options[idx].text = attyname;
			
		} else {
			// add the new value to the list and select it.
			// Does its state group already exist?
			var groupThere = false;
			selGroups = ctl.getElementsByTagName('optgroup');
			for (g=0; g<selGroups.length; g++) {
				if (selGroups[g].label == attystate) {
					groupThere = true;
					newGroup = selGroups[g];
					break;
				}
			}
			if (!(groupThere)) {
				// no group found.  add it.
				newGroup = document.createElement('optgroup');
				newGroup.label = attystate;
				ctl.appendChild(newGroup);
			}
			newOption = document.createElement('option');
			newOption.value = atty;
			newOption.text = attyname;
			newGroup.appendChild(newOption);		
			SelectSet(ctl, atty);
		}
		// remove "Select" from list.
		SelectItemRemove(ctl, "(Select)");
	}
	actn = "close";
}

if (actn == "removed") {
	// remove is only used if adding a new atty is cancelled.
	if (ctln > '') {
		// be sure that "Select" is available in the list.
		SelectItemAdd(ctl, "(Select)", -1, 0);
		// set list to that value.
		SelectSet(ctl, -1);
		actn = "close";
	}
}

if (actn == "close") window.close();

function Changed()
{
	document.getElementById('cmdSave').disabled = false;
	document.getElementById('cmdCancel').disabled = false;
	document.getElementById('cmdClose').disabled = true;
	document.getElementById('saved').value = 'N';
}

function ChangedEmail()
{
	Changed();
	var ctl = document.getElementById("atty_email");
	var eml = ctl.value;
	eml = trim(eml.toLowerCase());
	ctl.value = eml;
	if (eml > '') {
		var r = verifyEmail(eml);
		if (r > '') {
			alert("That email address appears to be invalid.\n  Reason: " + r);
			ctl.value = '';
			return;
		}
		var xmlhttp;
		xmlhttp = new XMLHttpRequest();
		xmlhttp.onreadystatechange=function() {
			if (xmlhttp.readyState==4 && xmlhttp.status==200) {
			    txt = trim(xmlhttp.responseText);
			    if (txt.substring(0,4) == "JSON") return '';

				// User email was found. Clear/set the other fields for that email.	
				var U = JSON.parse(txt);
				
				if (U.user_type == "System Admin") {
					alert("That email cannot be used here.");
					ctl.value = '';
					return;		
				}
				
				if (U.user_relationship == "Client") {
					alert("That email cannot be used here.");
					ctl.value = '';
					return;	
				}
				
				// build user's full name.
				var fullname = trim(U.user_sal + " " + U.user_first);
				fullname = trim(fullname + " " + U.user_middle);
				fullname = trim(fullname + " " + U.user_last);
				if (U.user_gen > '') fullname = fullname + ", " + U.user_gen;

			    var rel = U.user_relationship;
			    
				if (!(rel == "Attorney")) {
					alert("The email you entered is not for an attorney.  Please enter "
						+	"a different one.");
					ctl.value = '';
				} else {
					if (U.user_company > '') {
						document.getElementById('atty_company').value = U.user_company;
					} else {
						document.getElementById('atty_company').value = fullname;
					}
					document.getElementById('atty_addr').value = U.user_address;
					document.getElementById('atty_city').value = U.user_city;
					document.getElementById('atty_state').value = U.user_state;
					document.getElementById('atty_zip').value = U.user_zip;
					document.getElementById('atty_phone').value = U.user_phone_pri;
					alert("Be sure to add the Fax Number and Web Site, if you have them available.");
				} // end of user is attorney
			} // end of good return
		} // end of callback function
	
		xmlhttp.open("GET","ajax_user_data.php?eml=" + eml, true);
		xmlhttp.send();
		
	} // end of email > ''
}

function ChangedListOrder()
{
//	document.getElementById('atty').value = 0;
	SubmitIt('reload');
}

function ChangedPhone(fld)
{
	Changed();
	if (fld == "phone") var ctl = document.getElementById("atty_phone");
	else var ctl = document.getElementById("atty_fax");
	if (ctl.value > "") ctl.value = verifyPhone(ctl.value);
}

function ChangedState()
{
	var ctl = document.getElementById('atty_state');
	if (ctl.value == "--") ctl.value = "??";
	Changed();
}

function ChangedZip()
{
	Changed();
	var ctl = document.getElementById("atty_zip");
	if (ctl.value > '') {
		if (!(verifyZip(ctl.value, 840))) alert("Please double-check the postal code.  If U.S., it appears to be invalid.");
	}
}

function Cancelled()
{
	var saved = document.getElementById("saved").value;
	var myNew = document.getElementById("newAtty").value;
	
	if (saved == 'N') {
		var txt = "Click 'OK' to abort your changes or 'Cancel' to return to editing.";
		if (confirm(txt)) {
			SubmitIt('reload');
		}
	}
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiAttorneys);
	document.adiAttorneys.submit();
}

//-->
</script>

<!--  Add CSS file here. -->
<!-- Example: <link href="templates/ja_bellatrix/css/template_css.css" rel="stylesheet" type="text/css" /> -->


<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	th	{text-align: left; height:25px; vertical-align:bottom}
	tr	{vertical-align: top}
</style>

</head>
<body>
<div class="container">
<form name="adiAttorneys" action="adiAttorneys.php" method="post">

<?php 
	PageHeader('Attorneys and Collection Agencies', "N");
	if ($err > '') {
		trigger_error(str_replace("<br>", "  ", $err));		
		$err = '<br>' . $err . '<br><br>'
			. "If the problem persists, please contact Tech Support.<br><br>"
			. '<a href="javascript: window.close()">Close</a>';
		die($err);
	}
?>

<input type="hidden" name="action" 	id="action" value="<?php echo $action;?>" />
<input type="hidden" name="saved" 	id="saved" 	value="<?php echo $saved;?>" />
<input type="hidden" name="ctl"		id="ctl" 	value="<?php echo $ctl;?>" />
<input type="hidden" name="pge"		id="pge" 	value="<?php echo $pge;?>" />
<input type="hidden" name="oneAtty"	id="oneAtty" value="<?php echo $oneAtty;?>" />
<input type="hidden" name="newAtty"	id="newAtty" value="<?php echo $newAtty;?>" />


<table style="width: 99%">
	<tr>
    	<td style="color:rgb(#a00000); margin-bottom:12px"><span style="font-size: larger"><b>
<?php 		echo $display;?></b></span>
		</td>
        <td style="color:rgb(#a00000); text-align: right"><?php	
			if ($oneAtty == 'Y') { ?>
				<input type="hidden" name="atty" id="atty" value="<?php echo $atty;?>" />
                <span style="font-size: medium"><?php echo $atty;?></span><?php
  			} else { ?>
            	&nbsp; <?php
			} ?>
        </td>
    </tr>
</table>

<?php	
if ($oneAtty != 'Y') { ?>
<table style="width: 99%">
	<tr style="font-size:100%; font-weight:bold; color:#F00">
        <td style="width: 10px">&nbsp;</td>
    	<td>Before adding a new entry, check BOTH Contact <u>and</u> Firm to be sure the attorney<br>
		you're looking for is not already in the list.
		</td>
	</tr>    
    <tr>
    	<td>&nbsp;</td>
    	<td style="font-size:smaller; padding-top:5px">
            Order List By:&nbsp;
            <input type="radio" name="ListOrder" id="ListOrder" value="State" 
                onclick="javascript: ChangedListOrder()"
            	<?php if ($ListOrder == "State") echo ' checked';?> /> State&emsp;
            <input type="radio" name="ListOrder" id="ListOrder" value="Company" 
                onclick="javascript: ChangedListOrder()"
				<?php if ($ListOrder == "Company") echo ' checked';?> /> Firm&emsp;
            <input type="radio" name="ListOrder" id="ListOrder" value="Contact" 
                onclick="javascript: ChangedListOrder()"
				<?php if ($ListOrder == "Contact") echo ' checked';?> /> Contact&emsp;
	<?php
            if ($snuserstate > '') {	?>
                <input type="radio" name="ListOrder" id="ListOrder" value="MyState" 
                    onclick="javascript: ChangedListOrder()"
                <?php if ($ListOrder == "MyState") echo ' checked';?> />Show Just My State      
    <?php	} ?>
    	</td>
	</tr>
	<tr>
    	<td>&nbsp;</td>
    	<td style="padding-top:10px">
            <select name="atty" id="atty" onchange="SubmitIt('reload')">
            	<optgroup label="*">
                	<option value="0"<?php	if ($atty == 0) echo ' selected';?>>(Select)</option><?php
				if ($canEdit == "Y") { ?>
	                <option value="-1">Add New Attorney Agency</option><?php
	            } ?>
				</optgroup><?php
				
				if ($ListOrder == "Contact") {
					$sql = 'SELECT atty_id, atty_name, atty_state, "*" FROM attorneys '
						  . 'WHERE atty_id > 1 AND atty_name > "" ' ;
				} else {
					$sql = 'SELECT atty_id, atty_company, atty_state, "*" FROM attorneys '
						  . 'WHERE atty_id > 1 AND atty_company > "" ' ;
				} 
				if ($ListOrder == "MyState") 	
					$sql .= 'AND atty_state = "' . $snuserstate . '" ';
			
				if ($ListOrder == "Company") {
					$sql .= 'ORDER BY atty_company, atty_name, atty_id';
					$grp = 3;
				} elseif ($ListOrder == "Contact") {
					$sql .= 'ORDER BY atty_name, atty_id';
					$grp = 3;
				} else {
					$sql .= 'ORDER BY atty_state, atty_company, atty_name';
					$grp = 2;
				}
// function OptionGroupsFromQuery ($qryStr, $qryValueField, $qryDisplayField, $qrySelected, $qryGroupOn)
			
				OptionGroupsFromQuery($sql, 0, 1, $atty, $grp); ?>
			</select>
        </td>
    </tr>
<?php
} // end of oneAtty != "Y" ?>        	            
</table>    
  
<table id="tbl" style="border-style: none; border-spacing: 2px; padding: 1px">
	<tr>
    	<td style="width: 10px; height: 5px"></td>
        <td></td>
        <td></td>
    </tr>
<?php
if ($canEdit == "Y") { ?>
	<tr style="font-size:smaller; color:rgb(#a00000); font-weight:bold">
    	<td>&nbsp;</td>
        <td colspan="2">Please use mixed case and confirm information before saving.</td>
    </tr><?php
} ?>
    <tr>
        <td style="text-align: right">*</td>
        <td>Contact Name:&nbsp;&nbsp;</td>
        <td>
        	<input type="text" name="atty_name" id="atty_name" size="42" 
        		autocomplete="none" onchange="Changed()" value="<?php echo $atty_name;?>" />
        </td>
    </tr>
    <tr>
        <td style="text-align: right">*</td>
        <td>Name of firm:&nbsp;&nbsp;</td>
        <td>
        	<input type="text" name="atty_company" id="atty_company" size="42" 
        		autocomplete="none" onchange="Changed()" value="<?php echo $atty_company;?>" />
        </td>
    </tr>
    <tr>
        <td style="text-align: right">*</td>
        <td>Address:</td>
        <td>
        	<input type="text" name="atty_addr" id="atty_addr" size="42" 
        		autocomplete="none" onchange="Changed()" 
            	value="<?php if ($atty_state == "**") echo "&nbsp;&nbsp;(This record cannot be edited.)";
							  else echo $atty_addr;?>" />
        </td>
    </tr>
    <tr>
        <td style="text-align: right">*</td>
        <td>City/State/Postal Code:</td>
        <td>
        	<input type="text" name="atty_city" id="atty_city" size="18" 
        		autocomplete="none" onchange="Changed()" 
            	value="<?php echo $atty_city;?>" />
			<select name="atty_state" id="atty_state" onchange="ChangedState()" >
            	<option value="??"<?php if ($atty_state == "??") echo ' selected'?>;>??</option>
       			<?php StatesList2($atty_state); ?>
        	</select>
            <input type="text" name="atty_zip" id="atty_zip" size="10" 
            	autocomplete="none" onchange="ChangedZip()" 
            	value="<?php echo $atty_zip;?>" />
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td>Phone number:</td>
    	<td>
        	<input type="text" name="atty_phone" id="atty_phone" size="15" 
        		autocomplete="none" onchange="ChangedPhone('phone')" 
        		value="<?php echo $atty_phone;?>" />
    	</td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td>Fax number:</td>
        <td>
        	<input type="text" name="atty_fax" id="atty_fax" size="15" 
        		autocomplete="none" onchange="ChangedPhone('fax')" 
        		value="<?php echo $atty_fax;?>" />
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td>Email address:</td>
        <td>
        	<input type="text" name="atty_email" id="atty_email" size="50" 
        		onchange="ChangedEmail()" 
        		value="<?php echo $atty_email;?>" />
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td>Web site:</td>
        <td>
        	<input type="text" name="atty_URL" id="atty_URL" size="50" 
        		autocomplete="none" onchange="Changed()" value="<?php echo $atty_URL;?>" />
        </td>
    </tr>
</table>
<br>
<table style="width: 99%; border-style: none">
  <tr>
	<td style="text-align: center">
    	<input type="button" name="cmdClose" id="cmdClose" value="Close" onclick="SubmitIt('selected')" />
    </td>
    <td style="text-align: center">
	    <input type="button" name="cmdSave" id="cmdSave" value="Save" onclick="SubmitIt('save')" />
	</td>
	<td id="cancelBtnCol" style="text-align: center">
        <input type="button" name="cmdCancel" id="cmdCancel" value="Cancel" onclick="Cancelled()" />
    </td>
    <td id="removeBtnCol" style="text-align: center">
    	<input type="button" name="cmdNoAdd" id="cmdNoAdd" value="Don't Add" onclick="SubmitIt('remove')"/>
    </td>
  </tr>
  
</table>

<script type="text/javascript">

// INITIALIZE CONTROLS
	var actn = document.getElementById("action").value;
	var saved = document.getElementById("saved").value;
	var addit = document.getElementById("newAtty").value;
	var ctln  = document.getElementById("ctl").value;
	
// Set buttons
	if (ctln > '') {
		if (addit == "N") document.getElementById("cmdClose").value = "Confirm";
		else document.getElementById("cmdClose").value = "Select";
	}
	
	if (addit == 'Y') {
		document.getElementById("removeBtnCol").style.display = "table-cell";
		document.getElementById("cancelBtnCol").style.display = "none";
		document.getElementById("cmdClose").disabled = true;
	} else {
		document.getElementById("removeBtnCol").style.display = "none";
		document.getElementById("cancelBtnCol").style.display = "table-cell";
	}
	
	if (saved == "N") {
		document.getElementById('cmdClose').disabled = true;
	} else {
		document.getElementById('cmdSave').disabled = true;
		document.getElementById('cmdCancel').disabled = true;
	}
		
	if (document.getElementById("atty").value == 0) {
		document.getElementById("tbl").style.display = "none";
	}
	
	if (actn == "saved") {
		var ary = new Array();
		var txt = '';
		if (document.getElementById("atty_phone").value == '') ary.push("phone");
		if (document.getElementById("atty_email").value == '') ary.push("email address");
		switch (ary.length) {
			case 1:	txt = ary[0]; break;
			case 2: txt = ary[0] + " and " + ary[1]; break;
			case 3: txt = ary[0] + ", " + ary[1] + " and " + ary[2]; break;
			case 4: txt = ary[0] + ", " + ary[1] + ", " + ary[2] + " and " + ary[3]; break;			
		}
		if (txt > '') {
			txt = "Your changes have been saved.\n\nHaving the " + txt + ", while not required, is " +
				  "very helpful. Please consider adding ";
			if (ary.length > 1) txt = txt + "them.";
			else txt = txt + "it.";
		} else {
			txt = "Your changes have been saved.";
		}
		alert(txt);
		document.getElementById("removeBtnCol").style.display = "none";
		document.getElementById("cancelBtnCol").style.display = "table-cell";
	}
	
	var attystate = "<?php echo $atty_state;?>";
	if (attystate == "**") {
//		document.getElementById('saveBtn').disabled = true;
		DisableAllControls(document["adiAttorneys"]);
		document.getElementById('atty').disabled = false;
//		document.getElementById("cmdCancel").disabled = false;
	}
	
	document.getElementById("action").value = '';
	
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
