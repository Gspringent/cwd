<?php
include_once("adiInclude.php");
SessionSet(false, "adiLenderList");

/*
	2024-08-09 - Replaced ADI emails with new ones.

	Created January, 2015 to accomodate new lender forms system.
	Created from adiLenderList.php.  All filters have been removed.  Sorts are
		done by clicking the column heading.
	Automated forms are no longer classified by state or by association type.  Those
		fields will be dropped from the lender_forms table after the conversion is done.
	Field lender_type has been re-tasked for lender_active.  All forms in lender_forms
		table are now Automated forms. Manual forms are no longer stored in lender_forms.
	Field lender_form has been re-tasked to hold the background pdf file name.
	Field lender_table has been dropped. We will no longer have "programmed" forms like
		Bank of America.
	Field form_version was added to hold the form's version ID and/or date.
	A lender_id of 0 now indicates a Manual form.
	A lender_id of greater than 0 indicates a new form.
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("Lender Forms: Restricted access.");

// Navigation
PagePut("adiLenderList.php");

// Get session vars.
$ut 		= $_SESSION['sn_user_type'];
$un			= $_SESSION['sn_user_id'];

$err 		= '';
$msg 		= '';
$lnk 		= '';

if (strpos($siteroot, "test") !== false) $tstsys = true;
else $tstsys = false;

$action 	= NullPost('action', '');

if (isset($_SESSION['sn_lend_sort_by'])) $sortfield = $_SESSION['sn_lend_sort_by'];
else $sortfield	= NullPost('sortfield', 'lender_name');

if (isset($_SESSION['sn_lend_sort_dir'])) $sortdir = $_SESSION['sn_lend_sort_dir'];
else $sortdir = NullPost('sortdir', "ASC");

if (isset($_SESSION['sn_lend_srchtxt'])) $srchtxt = $_SESSION['sn_lend_srchtxt'];
else $srchtxt = NullPost('srchtxt');

if ($sortfield == "lender_name") {
	$sorttext = "lender_name ASC, lender_form ASC";
} elseif ($sortfield == "lender_date") {
	$sorttext = "DATE(lender_date) ASC, lender_name ASC, lender_form ASC";
} else {
	$sorttext = $sortfield . " ASC, lender_name ASC, lender_form ASC";
}
if ($sortdir == "DESC") $sorttext = str_replace(" ASC", " DESC", $sorttext);

if (strlen($srchtxt) > 0) {
	$srchSQL = 'WHERE lender_name LIKE "%' . $srchtxt . '%" OR lender_id = "' . $srchtxt . '" ';
} else {
	$srchSQL = '';
}
 
if ($action == "cancel") {
	$lnk = PagePop();
	$action = "goto";

} elseif ($action == "home") {
	$lnk = "adiMain.php";
	$action = "goto";

} elseif ($action == "selected") {
	// action = selected
	$_SESSION['sn_lender'] = $_POST['selectedForm'];
	$_SESSION['sn_lend_sort_by'] = $sortfield;
	$_SESSION['sn_lend_sort_dir'] = $sortdir;
	$_SESSION['sn_lend_srchtxt'] = $srchtxt;
	
	$lnk = "adiLenderInfo.php";
	$action = "goto";

} elseif ($action == "new") {
	$lnk = "adiLenderInfo.php?new=Y";
	$action = "goto";

} else {
	unset($_SESSION['sn_lender']);
	unset($_SESSION['sn_lend_sort_by']);
	unset($_SESSION['sn_lend_sort_dir']);
	unset($_SESSION['sn_lend_srchtxt']);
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

<title>Automated Lender Forms</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

actn = "<?php echo $action;?>";
lnk  = "<?php echo $lnk;?>";
if (actn == "goto" && lnk > '') window.location.replace(lnk);

function ClearSearch()
{
	document.getElementById('srchtxt').value = '';
	SubmitIt();
}

function selectedForm(id)
{
	document.getElementById("selectedForm").value = id;
	SubmitIt('selected');
}

function SortIt(fld)
{
	var srt = '';
	var oldfld = document.getElementById('sortfield').value;
	var olddir = document.getElementById('sortdir').value;

	if (fld == undefined) 		fld = "lender_name";
	if (fld == document.getElementById('sortfield').value) {
		if (olddir == "ASC") document.getElementById('sortdir').value = "DESC";
		else document.getElementById('sortdir').value = "ASC";
	} else {
		document.getElementById('sortdir').value = "ASC";
	}

	document.getElementById('sortfield').value = fld;

	SubmitIt('');
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiLenderList);
	document.adiLenderList.submit();
}

function ViewForm(fn)
{
	if (fn == undefined) return;
	var rand = Math.floor((Math.random() * 1000) + 1);
	var url = "/adi/samples/" + fn + "?r=" + rand;
	var atr = "width=800, height=655, screenX=100, left=100, screenY=50, top=50, scrollbars=yes, toolbar=no, location=no, directories=no, status=no, menubar=no, copyhistory=no, resizable=yes";
	var view = window.open(url, "lender" + rand, atr);
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>
<body>
<div class="container">
<form name="adiLenderList" action="adiLenderList.php" method="post">

<?php
	PageHeader("Automated Lender Forms");
	if ($err > '') {
		trigger_error(str_replace("<br>", "  ", $err));
		$err = '<br>' . $err . '<br><br>'
			. "If the problem persists, please contact Tech Support.<br><br>"
			. '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
		die($err);
	}
?>

<a id="top"></a>
<input type="hidden" name="action" 			id="action" 		value="<?php echo $action;?>" />
<input type="hidden" name="selectedForm" 	id="selectedForm" />
<input type="hidden" name="sortfield"		id="sortfield"		value="<?php echo $sortfield;?>" />
<input type="hidden" name="sortdir"			id="sortdir"		value="<?php echo $sortdir;?>" />

<table id="settings" style="width:99%; margin-top:5px">
    <tr>
    	<td style="vertical-align:top; width:75%">
        	<table>
                <tr>
                	<td>
                		This page lists all of the &quot;Automated&quot; lender forms currently offered by ResaleDocPro.  To see the form, click the 'View' link at left.
                	</td>
                <tr>
                	<td style="padding-top:5px">
                		Only ResaleDocPro can edit the information for an automated form.  Should you discover an error, please contact Tech Support and they will make the adjustment.
                	</td>
                </tr>
                <tr>
                	<td style="padding-top:5px">
                		If you should receive a newer version of one of these forms, or a customer advises you that the form we have is outdated, <b><i>please</i></b> let us know so that we can prepare the newer version.
                	</td>
                </tr>

                <tr>
                	<td style="padding-top:5px">
                		<b><i>If you have a high-volume custom form that is not shown here and you would like it added, email a PDF of the form to Tech Support.</i></b>
                	</td>
                </tr>
			</table>
		</td>

        <td>
            <table style="float:right">
                <tr><td><a href="javascript: SubmitIt('cancel')">Back</a></td></tr>
                <tr><td><a href="javascript: SubmitIt('')">Refresh List</a></td></tr>
                <tr><td><a href="javascript: SubmitIt('home')">Main Menu</a></td></tr>
<?php
	if ($ut == "System Admin") { ?>
                <tr>
                    <td style="padding-top:10px">
                        <a href="javascript: SubmitIt('new')">Add New Form</a>
                    </td>
                </tr>
<?php
	} ?>
            </table>
        </td>
    </tr>
</table>

<div style="width:100%; margin-top:10px">
	<p style="margin-left:5px; margin-top:0px; margin-bottom:5px">
		<span class="adiblue">Search Name or ID:&nbsp;</span>
		<input type="text" name="srchtxt" id="srchtxt" value="<?php echo $srchtxt;?>"
			size="40" onchange="SubmitIt()" />
		<span style="padding-left:25px"><a href="javascript: ClearSearch()">Clear Search</a></span>
	</p>
</div>

<div style="width:100%; text-align:center; margin-top:10px">
	<table style="font-size:75%; margin-left:auto; margin-right:auto">
		<tr>
			<td class="adiblue" style="text-align:right; vertical-align:middle; height:15px">
				<b>Click column heading to sort. Click again to reverse.</b>
			</td>
			<td style="height:15px; vertical-align:top; text-align:left; padding-left:80px">
				<input type="text" id="keybox" style="height:12px; width:12px; margin:0px; border-style:none;
					padding:0px; outline:none; background:#FC9; font-size:1px; position:absolute" value=""
					onfocus="javascript: document.getElementById('cmd').focus();"/>
			</td>
			<td class="adiblue" style="height:15px; vertical-align:middle; float:left; padding-left:12px">
				&nbsp;= Not offered at this time.
			</td>
		</tr>
	</table>
</div>

<table class="main" style="margin-top:10px">
    <tr>
    	<th>&nbsp;</th>
        <th style="text-align:right; padding-left:5px; padding-right:10px"
        	onclick="javascript:SortIt('lender_id')">ID</th>
        <th onclick="javascript:SortIt('lender_name')">Institution Name</th>
        <th onclick="javascript:SortIt('lender_form')">Form Name / ID</th>
        <th onclick="javascript:SortIt('lender_version')">Version / Date</th>
        <th onclick="javascript:SortIt('lender_pages')">Pages</th>
<?php
	if ($ut == "System Admin") { ?>
		<th onclick="javascript:SortIt('lender_file')">File Name</th>
		<th onclick="javascript:SortIt('lender_last_update')">Updated</th>
		<th onclick="javascript:SortIt('lender_last_install')">Installed</th>
		<th>&nbsp;</th><?php
	} ?>
    </tr>
<?php
	$conn = ConnectDB();

	$sql = 'SELECT * FROM lender_forms ' . $srchSQL . 'ORDER BY ' . $sorttext;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = mysqli_error($conn);
		mysqli_close($conn);
		trigger_error("Failed retrieving lender forms list:\r\n  Err: " . $txt
			. "\r\n  SQL: " . $sql . "\r\n");
		$txt = "Could not retrieve lender forms list.  If the problem persists, contact Tech Support."?>
	<tr>
		<td colspan="6" style="font-weight:bold; color:red; text-align:center; padding-top:10px; padding-bottom:10px; padding-left:10px">
			<?php echo $txt;?>
		</td>
	</tr><?php

	} elseif (mysqli_num_rows($qry) == 0) {
		$txt = "No matches for '" . $srchtext . "' found.";?>
		mysqli_free_result($qry);
	<tr>
		<td colspan="6" style="font-weight:bold; color:red; text-align:center; padding-top:10px; padding-bottom:10px; padding-left:10px">
			<?php echo $txt;?>
		</td><?php
		
	} else {
		// Show the data.
		while ($row = mysqli_fetch_assoc($qry)) {
			extract($row); ?>
    <tr <?php if ($lender_active == "N") echo ' style="background-color:#FC9"';?>>
        <td class="link" style="width:50px">
            <a href="javascript: ViewForm('<?php echo $lender_file;?>')">View</a>
        </td>
        <td style="text-align:right; padding-left:5px; padding-right:10px"><?php
        	echo $lender_id;?>
		</td>
        <td><?php echo $lender_name;?></td>
        <td><?php echo $lender_form;?></td>
        <td><?php echo $lender_version;?></td>
        <td><?php echo $lender_pages;?></td><?php

	if ($ut == "System Admin") { ?>

		<td><?php echo $lender_file;?></td>
		<td><?php
			if (GoodDate($lender_last_update)) echo date('m/d/Y', strtotime($lender_last_update));
			else echo '--';?>
		</td>
		<td><?php
			if (GoodDate($lender_last_install)) echo date('m/d/Y', strtotime($lender_last_install));
			else echo '--';?>
		</td>
		<td class="link" style="width:50px">
			<a href="javascript: selectedForm('<?php echo $lender_id;?>')">Edit</a>
		</td><?php
	} ?>
    </tr>
<?php
		} // end of while
		mysqli_free_result($qry);
		mysqli_close($conn); ?>

</table><?php

	} // end of good query
?>

<p style="margin-top:7px; margin-bottom:0px; margin-left:10px; font-size:smaller">
</p>

<p style="text-align:center">
	<input type="button" name="cmd" id="cmd" value="Back" onclick="javascript: SubmitIt('cancel')" />
</p>

<script type="text/javascript">

	document.getElementById('action').value = '';

</script>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
