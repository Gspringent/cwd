<?php
include_once("adiInclude.php");
SessionSet(false, "adiMgmtFirms");

/*
	2024-08-09 - Replaced ADI emails with new ones.


	THIS PAGE MUST ALWAYS BE OPENED IN A POP-UP WINDOW.
	If specific record is requested, select list is not shown.
	If 'new' is requested, a new record is inserted, then displayed for entry.
	Otherwise, the select list is presented and no record is initially displayed.
	Any record with "**" for the state cannot be edited.  (These are special cases
		for "unknown" and "self-managed".)
*/

// load variables
$err = '';
$val = '';
$display = '';	// the message displayed at the top.
$canEdit = $_SESSION['sn_can_edit'];
$conn = ConnectDB();

// ctl not being blank means that select control on calling page will be updated when this page is closed.
if (isset($_GET['ctl'])) 	$ctl = $_GET['ctl'];
else 						$ctl = NullPost('ctl');

if (isset($_GET['pge']))	$pge = $_GET['pge'];
else						$pge = NullPost('pge');

if (isset($_GET['mgmt'])) 	$mgmt = $_GET['mgmt'];
else 						$mgmt = NullPost('mgmt', 0);

$newMgmt = NullPost('newMgmt', "N");	// if "Y", new record is being added.

// if oneMgmt is "Y", do not show the pick list
if (isset($_POST['oneMgmt'])) 	$oneMgmt = $_POST['oneMgmt'];
elseif ($ctl > '')				$oneMgmt = 'Y';
else							$oneMgmt = 'N';

if (isset($_POST['ListOrder'])) $ListOrder = $_POST['ListOrder'];
elseif ($_SESSION['sn_user_state'] > '') $ListOrder = "MyState";
else $ListOrder = "State";

$action 		= NullPost('action', "reload");
$saved 			= NullPost('saved', "Y");
$mgmt_company 	= NullPost('mgmt_company');
$mgmt_addr 		= NullPost('mgmt_addr');
$mgmt_city 		= NullPost('mgmt_city');
$mgmt_state 	= NullPost('mgmt_state', '??');
$mgmt_zip 		= NullPost('mgmt_zip');
$mgmt_phone 	= NullPost('mgmt_phone');
$mgmt_fax 		= NullPost('mgmt_fax');
$mgmt_email 	= NullPost('mgmt_email');
$mgmt_URL 		= NullPost('mgmt_URL');

if (isset($_GET['new'])) {
	$mgmt = -1;

} elseif (isset($_GET['mgmt'])) {	// a specific company was requested so show info only for it.
	$mgmt = $_GET['mgmt'];
	$oneMgmt = 'Y';
	$newMgmt = 'N';
}

if ($action == 'remove') {
	// delete the record just added.
	$sql = 'DELETE FROM management_firms WHERE mgmt_id = ' . $mgmt;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not remove management firm record " . $mgmt . ".";
		$action = '';
	} elseif ($ctl > '') {
		$action = "removed";
	} else {
		$action = "";
		$oneMgmt = "N";
	}
	$newMgmt = "N";
	$saved = "Y";
	$mgmt = 0;
	$mgmt_company 	= '';
	$mgmt_addr 		= '';
	$mgmt_city 		= '';
	$mgmt_state 	= '??';
	$mgmt_zip 		= '';
	$mgmt_phone 	= '';
	$mgmt_fax 		= '';
	$mgmt_email 	= '';
	$mgmt_URL 		= '';
}

if ($mgmt == -1) {
	// Insert new record and retrieve the ID.
	$sql = 'INSERT INTO management_firms (mgmt_state) VALUES ( "??" )';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not add new management firm.<br>Error:  "
			. mysqli_error($conn) . "<br>SQL was:  " . $sql;
		$action = '';
	} else {
		$mgmt = mysqli_insert_id($conn);
		$action 	= 'reload';
		$oneMgmt 	= 'Y';  // don't show the pick list.
		$newMgmt 	= 'Y';  // this is a new record.
		$saved		= 'N';
	}
}

if ($action == "reload" && $mgmt > 0) {
	$action = '';
	$sql = "SELECT * FROM management_firms "
		 . "WHERE mgmt_id = " . $mgmt;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) $err = "Error retrieving management firm data:<br>" . mysqli_error($conn);
	else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
		$saved = "Y";
		if ($canEdit == "Y") {
			if (is_null($mgmt_company)) $mgmt_company = '';
			if (strlen($mgmt_company) == 0 || strlen($mgmt_state) == 0
			|| $mgmt_state == '--' || $mgmt_state == "??") $saved = 'N';
		}
		$action = '';
	}
}

if ($action == 'save' && $err == '' && $mgmt > 0) {
// reset action to prevent multiple writes.
	$action = '';
// validate data
	if ($mgmt_company > '') {}
	else $val .= "- Company/firm is required.\\n";
	if (strlen($mgmt_state) == 0 || $mgmt_state == "??" || $mgmt_state == '--')
		$val .= "- You must select a state.\\n";
	if (strlen($mgmt_email) > 0) {
		if (!validEmail($mgmt_email, "adiMgmtFirms")) {
			$val .= "- The email address is invalid.\\n";
			$val .= "  Reason: " . $_SESSION['sn_error'] . "\\n";
			$_SESSION['sn_error'] = '';
			$mgmt_email = '';
		}
	}
	if ($val > '')
		$val = "One or more required fields are missing or invalid:\\n\\n" . $val
			 . "\\nPlease correct and try again.";

	if ($val == '') {
	// post record.
		$sql = 'UPDATE `management_firms` SET '
		  . 'mgmt_company = "' 	. $mgmt_company . '", '
		  . 'mgmt_addr = "' 	. $mgmt_addr . '", '
		  . 'mgmt_city = "' 	. $mgmt_city . '", '
		  . 'mgmt_state = "' 	. $mgmt_state . '", '
		  . 'mgmt_zip = "' 		. $mgmt_zip . '", '
		  . 'mgmt_phone = "' 	. $mgmt_phone . '", '
		  . 'mgmt_fax = "' 		. $mgmt_fax . '", '
		  . 'mgmt_email = "' 	. $mgmt_email . '", '
		  . 'mgmt_URL = "' 		. $mgmt_URL . '"';
		$sql .= " WHERE mgmt_id = " . $mgmt;

		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Unable to update management firm data:<br>Error: " . mysqli_error($conn)
				. '<br>SQL was: ' . $sql;
		} else {
			$saved		= 'Y';
			$action 	= 'saved';
			$newMgmt	= 'N';
			// if control on another page is being updated, don't show the pick list.
			if (!$ctl > '') $oneMgmt = 'N';
		}
	}
}

if ($newMgmt == 'Y') $display = "New Management Firm";
elseif ($oneMgmt == 'Y') $display = $mgmt_company;
else $display = 'Select the management firm from the list below:';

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



<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW" />
<meta http-equiv="Cache-control" content="no-cache">

<title>Management Firms</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var mgmt = <?php echo $mgmt;?>;
var val  = "<?php echo $val;?>";
var ctln = "<?php echo $ctl;?>";
var pgen = "<?php echo $pge;?>";

var mgmtname	= "<?php echo $mgmt_company;?>";
var mgmtstate 	= "<?php echo $mgmt_state;?>";

if (ctln > '' && pgen > '') {
	if (pgen == "adiCA1") 		var ctl = opener.document.adiCA1[ctln];
	else if (pgen == "adiCA8")  var ctl = opener.document.adiCA8[ctln];
}

if (val > '') alert(val);

if (actn == "selected") {

	if (ctln > '' && !(mgmtstate == "**")) {
		// "**" state indicates a special item.
		if (SelectItemThere(ctl, mgmt)) {
			// update the name in the list in case it was changed.
			var idx = ctl.selectedIndex;
			ctl.options[idx].text = mgmtname;

		} else {
			// add the new value to the list and select it.
			// Does its state group already exist?
			var groupThere = false;
			selGroups = ctl.getElementsByTagName('optgroup');
			for (g=0; g<selGroups.length; g++) {
				if (selGroups[g].label == mgmtstate) {
					groupThere = true;
					newGroup = selGroups[g];
					break;
				}
			}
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
			if (!(groupThere)) {
				// no group found.  add it.
				newGroup = document.createElement('optgroup');
				newGroup.label = mgmtstate;
				ctl.appendChild(newGroup);
			}
			newOption = document.createElement('option');
			newOption.value = mgmt;
			newOption.text = mgmtname;
			newGroup.appendChild(newOption);
			SelectSet(ctl, mgmt);
		}
		// remove "Select" from list.
		SelectItemRemove(ctl, "(Select)");
	}
	actn = "close";
}

if (actn == "removed") {
	// remove is only used if adding a new mgmt is cancelled.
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
	var eml = document.getElementById("mgmt_email").value;
	eml = trim(eml.toLowerCase());
	document.getElementById("mgmt_email").value = eml;

	if (eml > '') {
		if (eml.indexOf("resaledocpro.com.com") > -1) {
			alert("That email cannot be used here.");
			document.getElementById("mgmt_email").value = '';
			return;
		}
		var r = verifyEmail(eml);
		if (r > '') {
			alert("That email address is invalid.\n  Reason: " + r);
			document.getElementById("mgmt_email").value = '';
		}
	}
}

function ChangedListOrder()
{
//	document.getElementById('mgmt').value = 0;
	SubmitIt('reload');
}

function ChangedPhone(fld)
{
	Changed();
	if (fld == "phone") var ctl = document.getElementById("mgmt_phone");
	else var ctl = document.getElementById("mgmt_fax");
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
	var ctl = document.getElementById("mgmt_zip");
	if (ctl.value > '') {
		if (!verifyZip(ctl.value, 840)) alert("Please double-check the postal code.  If U.S., it appears to be invalid.");
	}
}

function Cancelled()
{
	var saved = document.getElementById("saved").value;
	var myNew = document.getElementById("newMgmt").value;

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
	EnableAllControls(document.adiMgmtFirms);
	document.adiMgmtFirms.submit();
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
<form name="adiMgmtFirms" action="adiMgmtFirms.php" method="post">

<?php
	PageHeader('Management Firms', "N");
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
<input type="hidden" name="oneMgmt"	id="oneMgmt" value="<?php echo $oneMgmt;?>" />
<input type="hidden" name="newMgmt"	id="newMgmt" value="<?php echo $newMgmt;?>" />

<table style="width: 99%">
	<tr>
    	<td style="color:rgb(#a00000); height: 26px; vertical-align: top"><span style="font-size: larger"><b>
<?php 		echo $display;?></b></span>
		</td>
        <td style="color:rgb(#a00000); text-align: right"><?php
			if ($oneMgmt == 'Y') { ?>
				<input type="hidden" name="mgmt" id="mgmt" value="<?php echo $mgmt;?>" />
                <span style="font-size: medium"><?php echo $mgmt;?></span><?php
  			} else { ?>
            	&nbsp; <?php
			} ?>
        </td>
    </tr>

<?php
if ($oneMgmt != 'Y') { ?>
    <tr>
    	<td colspan="2">&nbsp;
            <select name="mgmt" id="mgmt" onchange="SubmitIt('reload')">
                <option value="0"<?php	if ($mgmt == 0) echo ' selected';?>>(Select)</option><?php
			if ($canEdit == "Y") { ?>
                <option value="-1">Add New Management Firm</option><?php
            }

				$sql = 'SELECT mgmt_id, mgmt_company, mgmt_state, "*" FROM management_firms '
					  . 'WHERE mgmt_id > 2 AND mgmt_company > "" ' ;

				if ($ListOrder == "MyState")
					$sql .= 'AND mgmt_state = "' . $snuserstate . '" ';

				if ($ListOrder == "Company") {
					$sql .= 'ORDER BY mgmt_company, mgmt_id';
					$grp = 3;
				} else {
					$sql .= 'ORDER BY mgmt_state, mgmt_company';
					$grp = 2;
				}

				OptionGroupsFromQuery($sql, 0, 1, $mgmt, $grp); ?>
			</select>
        </td>
    </tr>
    <tr style="height: 24px">
    	<td colspan="2" style="font-size:smaller; vertical-align: bottom">&nbsp;&nbsp;
            Order List By:&nbsp;
            <input type="radio" name="ListOrder" id="ListOrder" value="State"
                onclick="javascript: ChangedListOrder()"
            	<?php if ($ListOrder == "State") echo ' checked';?> />State&nbsp;
            <input type="radio" name="ListOrder" id="ListOrder" value="Company"
                onclick="javascript: ChangedListOrder()"
				<?php if ($ListOrder == "Company") echo ' checked';?> />Company Name&nbsp;
	<?php
            if ($snuserstate > '') {	?>
                <input type="radio" name="ListOrder" id="ListOrder" value="MyState"
                    onclick="javascript: ChangedListOrder()"
                <?php if ($ListOrder == "MyState") echo ' checked';?> />Just My State
    <?php	} ?>
    	</td>
	</tr>
	<tr>
    	<td colspan="2" style="color:red; padding-bottom:20px">&nbsp;
        	<b><u>Please</u> be sure the company is not already in the list before adding a new entry.</b>
        </td>
	</tr><?php
} // end of oneMgmt != "Y" ?>
</table>

<table id="tbl" style="border-style: none; border-spacing: 2px; padding: 1px">
	<tr>
    	<td style="width: 10px; height: 10px"></td>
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
        <td>Name of management firm:&nbsp;&nbsp;</td>
        <td>
        	<input type="text" name="mgmt_company" id="mgmt_company" size="42"
        		autocomplete="nope" onchange="Changed()" value="<?php echo $mgmt_company;?>" />
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td>Address:</td>
        <td>
        	<input type="text" name="mgmt_addr" id="mgmt_addr" size="42" onchange="Changed()"
        		autocomplete="nope"
            	value="<?php if ($mgmt_state == "**") echo "&nbsp;&nbsp;(This record cannot be edited.)";
							  else echo $mgmt_addr;?>" />
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td>City/*State/Postal Code:</td>
        <td>
        	<input type="text" name="mgmt_city" id="mgmt_city" size="18" onchange="Changed()"
            	autocomplete="nope" value="<?php echo $mgmt_city;?>" />
			<select name="mgmt_state" id="mgmt_state" onchange="ChangedState()" >
            	<option value="??"<?php if ($mgmt_state == "??") echo ' selected'?>;>??</option>
       			<?php StatesList2($mgmt_state); ?>
        	</select>
            <input type="text" name="mgmt_zip" id="mgmt_zip" size="10" onchange="ChangedZip()"
            	autocomplete="nope" value="<?php echo $mgmt_zip;?>" />
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td>Phone number:</td>
    	<td>
        	<input type="text" name="mgmt_phone" id="mgmt_phone" size="15"
        		autocomplete="nope" onchange="ChangedPhone('phone')"
        		value="<?php echo $mgmt_phone;?>" />
    	</td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td>Fax number:</td>
        <td>
        	<input type="text" name="mgmt_fax" id="mgmt_fax" size="15"
        		autocomplete="nope" onchange="ChangedPhone('fax')" value="<?php echo $mgmt_fax;?>" />
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td>Email address:</td>
        <td>
        	<input type="text" name="mgmt_email" id="mgmt_email" size="50" onchange="ChangedEmail()" value="<?php echo $mgmt_email;?>" />
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td>Web site:</td>
        <td>
        	<input type="text" name="mgmt_URL" id="mgmt_URL" size="50" autocomplete="nope"
        		onchange="Changed()" value="<?php echo $mgmt_URL;?>" />
        </td>
    </tr>
</table>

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
	var addit = document.getElementById("newMgmt").value;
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

	if (document.getElementById("mgmt").value == 0) {
		document.getElementById("tbl").style.display = "none";
	}

	if (actn == "saved") {
		var ary = new Array();
		var txt = '';
		if (document.getElementById("mgmt_addr").value == '') ary.push("address");
		if (document.getElementById("mgmt_city").value == '') ary.push("city");
		if (document.getElementById("mgmt_phone").value == '') ary.push("phone");
		if (document.getElementById("mgmt_email").value == '') ary.push("email address");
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

	var mgmtstate = "<?php echo $mgmt_state;?>";
	if (mgmtstate == "**") {
//		document.getElementById('saveBtn').disabled = true;
		DisableAllControls(document["adiMgmtFirms"]);
		document.getElementById('mgmt').disabled = false;
//		document.getElementById("cmdCancel").disabled = false;
	}

	document.getElementById("action").value = '';

</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
