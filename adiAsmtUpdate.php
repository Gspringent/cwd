<?php
include_once("adiInclude.php");
SessionSet(false, "adiAsmtUpdate");

/* This page allows for updating the buyer info on an order already entered.
	
	2021-12-20
		Added not null test to query for min/max payments.
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2017-11-01
		Bug fix for homes update query caused by blank amount.
		Added ca_closing_special_asmt to CA query.
	2017-10-27
		Slight mods to text.
		Added Close This Page link at top.
		Don't force cursor to 1st new asmt box on load.
	2017-08-02
		Added SessionSet(), verified/fixed all window.location.replace, removed
			any SessionLink due to using global $sid.
	2017-03-21
		Bruce checked for PHP 7 changes.  None needed.
	2015-06-23
		Added session_write_close().
	2015-02-26
		Processed by HTML_to_CSS.
*/

// Get session vars.
if (isset($_SESSION['sn_assn'])) {
	$assn = $_SESSION['sn_assn'];
} else {
	die("Assessment Update: Association ID missing from session.");
}

$ut 		= $_SESSION['sn_user_type'];
$un			= $_SESSION['sn_user_id'];
$err = '';
$msg = '';
$pmts = array();
$action = NullPost('action');
$assnname = '';
$camname = '';
$pmtType = NullPost('pmtType', "home_asmt_pmt");

if (!$ut == "System Admin" && !$ut == "Client Admin") {
	die("You are not authorized to use this page.");
}

$conn2 = ConnectDB();

if ($err == '') {
// Get the payment data.

	$sql2 = 'SELECT ' . $pmtType . ' AS current_pmt, "" AS new_pmt, COUNT(*) AS num_homes '
		.	'FROM homes '
		.	'WHERE home_ca = ' . $assn . ' AND NOT home_active = "N" '
		.	'GROUP BY ' . $pmtType . ' ';
	$qry2 = mysqli_query($conn2, $sql2);
	if (!$qry2) {
		$err = "Unable to retrieve payment data.  If the problem persists, contact Tech Support<br>"
			 . "with the following information:<br>"
			 . mysqli_error($conn2) . '<br>' . $sql2;
	
	} elseif (mysqli_num_rows($qry2) == 0) {
		mysqli_free_result($qry2);
		mysqli_close($conn2);
		die("No homes on file.");
		
	} else {
		while ($row2 = mysqli_fetch_assoc($qry2)) {
			$pmts[] = $row2;
		}
		mysqli_free_result($qry2);
	}
}

// get the new payment amounts from post
if ($err == '') {
	foreach($pmts as $i => $ary) {
		$v = NullPost('p' . $i);
		if ($v > '') $v = floatval($v);
		$pmts[$i]['new_pmt'] = $v;
	}
}

if ($err == '') {
	$sql2 = 'SELECT ca_name, ca_type, ca_relationship, ca_addl_assn_fees, '
		.	'ca_parking_fee, ca_fin_special_now, ca_closing_spcl_asmt, cam_name '
		.	'FROM ca1 '
		.	'INNER JOIN ca2 on ca1.ca_id = ca2.ca_id '
		.	'INNER JOIN ca6 on ca1.ca_id = ca6.ca_id '
		.	'INNER JOIN ca8 on ca1.ca_id = ca8.ca_id '
		.	'INNER JOIN cam ON ca1.ca_cam = cam_id '
		.	'WHERE ca1.ca_id = ' . $assn;
	$qry2 = mysqli_query($conn2, $sql2);
	if (!$qry2) {
		$err = "Failed when retrieving association details: " . mysqli_error($conn2);
	} elseif (mysqli_num_rows($qry2) == 0) {
		$assnname = '(unavailable)';
		$camname = '(unavailable)';
		mysqli_free_result($qry2);
	} else {
		$row2 = mysqli_fetch_assoc($qry2);
		extract($row2);
		mysqli_free_result($qry2);
		$camname = HTMLPrep($cam_name);
		$assnname = HTMLPrep($ca_name);
	}		
}

if ($err == '') {
	$aryPmtTypes = array();
	$aryPmtTypes[] = array("home_asmt_pmt" => "Regular Assessment");
	if ($ca_fin_special_now == "Y") {
		$aryPmtTypes[] = array("home_spcl_pmt" => "Special Assessment");
	}
	if ($ca_relationship == "S") {
		$aryPmtTypes[] = array("home_mstr_pmt" => "Master Assessment");
	}
	if ($ca_addl_assn_fees == "Y") {
		$aryPmtTypes[] = array("home_addl_pmt" => "Additional Associations");
	}
	if ($ca_parking_fee == "Y") {
		$aryPmtTypes[] = array("home_park_pmt" => "Parking Fees");
	}
	$aryPmtTypes[] = array("home_other_pmt" => "Other Recurring Fees");
}

if ($err == '' && $action == "save") {
	// assuming that all validation was done by JavaScript.
	$sql2 = 'UPDATE homes SET ' . $pmtType . ' = '
		.	'CASE ' . $pmtType;
		
	foreach($pmts as $ary) {
		$sql2 .= ' WHEN ' . $ary['current_pmt'] . ' THEN ' . $ary['new_pmt'];
	}
	$sql2 .= ' END '
		.	'WHERE home_ca = ' . $assn;
	
	$qry2 = mysqli_query($conn2, $sql2);
	if (!$qry2) {
		$err = 'Home update error.  Please contact Tech Support with the following information:<br>' 
			. mysqli_error($conn2);
		$action = '';

	} else {
		$msg .= number_format(mysqli_affected_rows($conn2)) . " home records were updated.\\n";
	}
}

// if reg asmt, update the payment ranges and amounts in the CA3 record.
if ($err == '' && $action == 'save' && $pmtType == "home_asmt_pmt") {	
	$sql2 = 'SELECT MIN(home_asmt_pmt) AS pmtmin, MAX(home_asmt_pmt) AS pmtmax '
		.	'FROM homes '
		.	'WHERE home_ca = ' . $assn 
		.	' AND home_asmt_pmt IS NOT NULL'
		.	' AND home_asmt_pmt > 0' 
		.	' AND NOT home_active = "N"';
	$qry2 = mysqli_query($conn2, $sql2);
	if (!$qry2) {
		$err = "Failed retrieving min and max regular assessment payment amounts:<br>" . mysqli_error($conn2);
		$action = '';
	} elseif (mysqli_num_rows($qry2) == 0) {

		$msg .= "\\nNo min/max amounts returned from query of homes. If this persists, "
			. "contact Tech Support.\\n";
		mysqli_free_result($qry2);
	} else {
		$row2 = mysqli_fetch_assoc($qry2);
		extract($row2);
		mysqli_free_result($qry2);
		$pmtmin = floatval($pmtmin);
		$pmtmax = floatval($pmtmax);
		if (!$pmtmax > 0) {
			$msg .= "\\nNo max payment amount was returned.  Cannot update CA3 or CA8.\\n"
				. "If this persists, contact Tech Support.\\n";
		} else {
			// update ca3
			$sql2 = 'UPDATE ca3 SET ca_asmt_reg_low = ' . $pmtmin . ', '
				.	'ca_asmt_reg_high = ' . $pmtmax
				.	' WHERE ca_id = ' . $assn;
			$qry2 = mysqli_query($conn2, $sql2);
			if (!$qry2) {
				$err = 'Failed to update min and max payments in CA3:<br>' . mysqli_error($conn2);
				$action = '';
			} else {
				$msg .= "Updated minimum and maximum regular assessment payments in CA Settings 3.\\n";
				// update CA8
				if ($pmtmin == $pmtmax) $newpmt = $pmtmax;
				else $newpmt = 0;
				$sql2 = 'UPDATE ca8 SET ca_closing_asmt_pmt = ' . $newpmt
					.	' WHERE ca_id = ' . $assn;
				$qry2 = mysqli_query($conn2, $sql2);
				if (!$qry2) {
					$err = 'Failed to update regular assessment payment amount in CA8:<br>' 
						. mysqli_error($conn2);
					$action = '';
				
				} else {
					$msg .= "Updated regular assessment payment amount in CA Settings 8.\\n";
				}
			}
		}
	}
}		

// if spcl asmt, update the payment ranges and amounts in the CA records.
if ($err == '' && $action == 'save' && $pmtType == "home_spcl_pmt") {	
	$sql2 = 'SELECT MIN(home_spcl_pmt) AS pmtmin, MAX(home_spcl_pmt) AS pmtmax '
		.	'FROM homes '
		.	'WHERE home_ca = ' . $assn . ' AND home_spcl_pmt > 0';
	$qry2 = mysqli_query($conn2, $sql2);
	if (!$qry2) {
		$err = "Failed retrieving min and max special assessment payment amounts:<br>" . mysqli_error($conn2);
		$action = '';
	
	} else {
		$row2 = mysqli_fetch_assoc($qry2);
		extract($row2);
		mysqli_free_result($qry2);
		
		// update ca6
		$sql2 = 'UPDATE ca6 SET ca_fin_special_low = ' . $pmtmin . ', '
			.	'ca_fin_special_high = ' . $pmtmax
			.	' WHERE ca_id = ' . $assn;
		$qry2 = mysqli_query($conn2, $sql2);
		if (!$qry2) {
			$err = 'Failed to update min and max payments in CA6:<br>' . mysqli_error($conn2);
			$action = '';
		
		} else {
			$msg .= "Updated minimum and maximum special assessment payments in CA Settings 6.\\n";
			// update CA8
			if ($pmtmin == $pmtmax) $newpmt = $pmtmax;
			else $newpmt = 0;
			$sql2 = 'UPDATE ca8 SET ca_closing_spcl_pmt = ' . $newpmt
				.	' WHERE ca_id = ' . $assn . ' AND ca_closing_spcl_desc = "Special Assessment"';
			$qry2 = mysqli_query($conn2, $sql2);
			if (!$qry2) {
				$err = 'Failed to update special assessment payment amount in CA8:<br>' . mysqli_error($conn2);
				$action = '';
			
			} elseif (mysqli_affected_rows($qry) == 1) {
				if ($ca_closing_spcl_asmt == "N") {
					$msg .= "Updated special assessment payment amount in CA Settings 8.\\n";
				}
			}
		}
	}
}		
	
mysqli_close($conn2);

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
<meta http-equiv="Cache-control" content="no-cache">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">

<title>Update Assessments</title>

<script src="adiInclude.js"></script>
<link rel="stylesheet" href="calendar.css">

<script type="text/javascript">

var msg = "<?php echo $msg;?>";
var actn = "<?php echo $action;?>";

if (msg > '') alert(msg);

if (actn == 'cancel') {
	self.opener.document.location = self.opener.document.location;
	window.close();
}

if (actn == 'save') {
	// refresh the calling page
	self.opener.document.location = self.opener.document.location;

//	window.close();
}

function AddAmount(fld)
{
	if (fld == undefined) return;
	ctl = document.getElementById(fld);
	if (ctl == undefined) {
		Changed();
		return;
	}
	var amt = ctl.value;
	amt = amt.replace(",", "");
	
	if (isNaN(parseFloat(amt))) {
		alert("Please enter only digits 0-9, decimal point and, when needed, a leading minus sign.");
		ctl.value = '';
		Changed();
		return;
	}
	
	amt = parseFloat(amt);
	var	oldamt = '';
	var addit = 0;
	var amtnew = 0;
	
	for (x=0; x < 250; x++) {
		// see if we're past last one.
		ctls = document.getElementById('s' + x);
		if (ctls == undefined) break;
		
		oldamt = ctls.innerHTML;
		oldamt = oldamt.replace(",", "");
		if (isNaN(parseFloat(oldamt))) oldamt = 0;
		else oldamt = parseFloat(oldamt);
		
		if (fld == 'addfixed') addit = amt;
		else addit = (amt * oldamt / 100);
			
		amtnew = oldamt + addit;
		if (amtnew < 0) amtnew = 0;
		document.getElementById('p' + x).value = amtnew.toFixed(2);
	}
	Changed();
}

function Changed()
{
	HighlightBlankControls(document.adiAsmtUpdate);
	document.getElementById('top').style.backgroundColor="white";
	document.getElementById('top').focus();
	document.getElementById('cmdPost').disabled = false;
	var alldone = false;
	for (x=0; x<250; x++) {
		ctl = document.getElementById('p' + x);
		if (ctl == undefined) {
			alldone = true;
			break;
		}
		if (!(ctl.value > '')) {
			document.getElementById('cmdPost').disabled = true;
			ctl.focus();
			break;
		}
	}
	if (alldone && !(document.getElementById('cmdPost').disabled)) {
		document.getElementById('cmdPost').focus();
	}
}

function ChangedAmt(ctlid)
{
	if (ctlid == undefined) return;
	ctl = document.getElementById('p' + ctlid);
	if (ctl == undefined) {
		alert("No 'p" + ctlid + "' text box defined.");
		return;
	}
	if (!(ctl.value > '')) {
		Changed();
		return;
	}	
	if (isNaN(parseFloat('' + ctl.value))) {
		ctl.value = '';
		Changed();
		return;
	}
	ctl.value = Number(ctl.value).toFixed(2);
	ctlid = ctlid + 1;
	ctl = document.getElementById('p' + ctlid);
	Changed();
}

function ChangedType()
{
	for (x=0; x<250; x++) {
		ctl = document.getElementById('p' + x);
		if (ctl == undefined) {
			break;
		} else {
			ctl.value = '';
		}
	}
	document.adiAsmtUpdate.submit();
}

function Continue()
{
	var vals = true;
	for (x=0; x<250; x++) {
		ctl = document.getElementById('p' + x);
		if (ctl == undefined) break;
		if (!(ctl.value > '')) {
			vals = false;
			break;
		}
	}
	if (!(vals)) {
		alert("You have not completed all of the new payment amounts.");
		Changed();
		return;
	}
	var ctl = document.getElementById('pmtType');
	var txt = ctl.options[ctl.selectedIndex].text;
	
	if (!(confirm("You are about to update ALL of the " + txt
					+ " payment amounts for ALL of the homes in this association."
					+ " Are you sure you want to do that?\n\n"
					+ "Click OK to do the update or Cancel to abort."))) {
		return;
	}
	document.getElementById('action').value = "save";
	document.adiAsmtUpdate.submit();
}

function CopyAmt(ctlid)
{
	document.getElementById('p' + ctlid).focus();
	document.getElementById('p' + ctlid).value = document.getElementById('s' + ctlid).innerHTML;
	document.getElementById('p0').focus();
	Changed();
}
	
function FormatAmount(fld)
{
	if (fld == undefined) return;
	ctl = document.getElementById(fld);
	if (ctl == undefined) return;
	var amt = ctl.value;
	amt = amt.replace("$", "");
	if (isNaN(parseFloat(amt))) {
		alert("Please enter only digits 0-9, decimal point and, when needed, a leading minus sign.");
		ctl.value = '';
		Changed();
		return;
	}
	if (fld == 'addfixed') {
		amt = parseFloat(amt);
		amt = amt.toFixed(2);
	} else {
		// if percent < 3 decimals, make 3
		// if it is more than 4, make 4
		if (amt.lastIndexOf(".") == -1) {
			amt = amt + ".000";
		} else {
			decm = amt.lastIndexOf(".");
			if (decm < amt.length - 5) {
				amt = parseFloat(amt);
				amt = amt.toFixed(4);
			} else {
				amt = parseFloat(amt);
				amt = amt.toFixed(3);
			}
		}
	}
	ctl.value = amt;
	Changed();
}

</script>


<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
table.blue
{
	border-style: solid;
	border-width: 2px;
	border-color: rgb(#a00000);
	border-collapse:collapse;
}

table.blue th 
{
	background-color:rgb(#a00000);
	border-style:solid;
	border-width:1px;
	border-color:rgb(#a00000);
	color:#FFF; 
	font-weight:bold;
	font-size:12px;
	padding-left:5px;
	text-align:left;
}

table.blue td
{ 
	font-family:Verdana, Geneva, sans-serif;
	font-size:12px;
	border-style:none;
}

input[type=text]
{
	font-family:Verdana, Geneva, sans-serif;
	font-size:12px;	
}

p 
{
	margin-top:0px;
	margin-bottom:0px;
}
</style>

</head>
<body>
<div class="container">
<form name="adiAsmtUpdate" action="adiAsmtUpdate.php" method="post">

<?php 
	PageHeader('Update Assessment Amounts', "N");
	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));		
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: self.opener.document.location = self.opener.document.location; '
			. 'window.close();">Close</a>';
		die($err);
	} 
?>

<input type="hidden" name="action" 	id="action"	value="<?php echo $action;?>" />


<input type="text" id="top" style="border-style:none; height:2px; width:2px; font-size:1px" value="" /><br>
<div class="bigblack" style="margin-top:0px; margin-bottom:0px; font-size:140%; margin-right:10px">
	<?php echo $assnname;?>
	<span style="font-size:14px; font-weight:normal; float:right">
		<a href="javascript: window.close()">Close This Window</a>
	</span> 
</div>
<table style="border-spacing: 0px; padding: 0px; margin-top:10px; margin-left:10px">
	<tr>
    	<td id="top" style="padding-top:12px; padding-bottom:0px; color:rgb(#a00000); font-size:120%"><b>
			What this page does.</b>
		<td>
	</tr>
	<tr>
		<td style="padding-left:30px; padding-top:5px">
			This page allows you to update any of the recurring payments <b><i>based upon the current payment amount for each home</i></b>. All payments at the &quot;old&quot; amount will be updated to the &quot;new&quot; amount you enter here. For regular and special assessments, it will also update the payment ranges in the appropriate association settings tables.
		</td>
	</tr>
</table>
<table style="border-spacing: 0px; padding: 0px; margin-top:10px; margin-left:10px">
	<tr>
    	<td style="padding-top:12px; padding-bottom:0px; color:rgb(#a00000); font-size:120%"><b>
        	How to Update Payment Amounts</b>
        </td>
    </tr>
    <tr>
        <td>
        	<ol style="margin-left:5px; margin-top:5px">
				<li>Choose the payment type to update from the pull-down list.</li>
        		<li>The different current payment amounts and the number of home/units at that amount will show below.</li>
        		<li>Enter the new amount in the blank beside the old amount.</li>
        		<li><b>To perform the update, none of the 'New Amount' fields can be blank.</b></li>
        		<li>To complete the New Amount, you can do any or all of the following, in any order:<ol style="list-style-type:lower-alpha">
        			<li>Enter the new amount manually,</li>
        			<li>Click the 'Copy' link to copy the old amount to the new amount,</li>
        			<li>Enter a fixed dollar amount to add or subract from every old amount, or</li>
        			<li>Enter a percentage by which to increase or decrease every old amount.</li></ol></li>
        		<li>When all of the New Amount fields have been completed, click the Update button.</li>
        		<li>Click the Cancel button to abort the update and close this page.</li>
        	</ol>
        </td>
    </tr>
</table>

<table style="border-spacing: 0px; padding: 0px; margin-top:10px; margin-bottom:15px;margin-left:10px">
	<tr>
		<td style="color:rgb(#a00000); font-size:120%">
			<b>Payment to Adjust</b>
		</td>
	</tr>
	<tr>
		<td style="padding-left:35px">
			<table>
				<tr>
					<td class="adiblue" style="padding-bottom:5px; font-size:80%">
						A particular payment type will not be included in the list unless it is 'active' for this association.  For example,<br>'Special Assessment' will not be listed unless a special assessment is currently in repayment.
					</td>
				</tr>
				<tr>
					<td>
						<select name="pmtType" id="pmtType" onchange="ChangedType()">
							<?php OptionsFromSubArray2($aryPmtTypes, $pmtType);?>
						</select>
					</td>
				</tr>
			</table>
		</td>
	</tr>
</table>

<table style="border-spacing: 0px; padding: 0px; margin-top:10px; margin-left:10px">
	<tr>
		<td style="color:rgb(#a00000); font-size:120%; vertical-align:bottom">
			<b>Current &amp; New Payment Amounts</b>
		</td>
		<td style="vertical-align:bottom; padding-left:60px; color:rgb(#a00000); font-size:120%">
			<b>Adjust All Payment Amounts</b>
		</td>
	</tr>
	<tr>
		<td style="vertical-align:top">
			<table class="blue" style="margin-left:35px; margin-top:10px">
				<tr>
					<th style="text-align:right; padding-right:5px">Old Amount</th>
					<th style="text-align:right; padding-right:5px">New Amount</th>
					<th style="text-align:right; padding-right:5px">Homes</th>
					<th style="text-align:center; padding-right:5px">Copy</th>
				</tr><?php
				 
			foreach ($pmts as $i => $ary) { ?>
				<tr>
					<td style="text-align:right; padding-right:10px">
						<span id="s<?php echo $i;?>"><?php
							$a = $ary['current_pmt'];
							if ($a > '') echo number_format(floatval($a), 2);
							else echo '&nbsp;'?>
						</span>
					</td>
					<td style="text-align:right; padding-right:2px">
						<input type="text" name="p<?php echo $i;?>" id="p<?php echo $i;?>" size="8" 
							style="text-align:right" value="<?php
								if (is_numeric($ary['new_pmt'])) echo number_format($ary['new_pmt'], 2);
								else echo $ary['new_pmt'];?>"  
							onblur="ChangedAmt(<?php echo $i;?>)" />
					</td>
					<td style="text-align:right; padding-right:10px">
						<?php echo $ary['num_homes'];?>
					</td>
					<td style="text-align:center; padding-left:8px; padding-right:8px"><a href="javascript:CopyAmt(<?php echo $i;?>)">Copy</a></td>
				</tr><?php
			} ?>					
			</table>
		</td>
		<td style="vertical-align:top">
			<table style="margin-left:90px">
				<tr>
					<td class="adiblue" colspan="2" style="padding-bottom:12px; font-size:80%">
						To reduce the payment amounts, use a leading minus ('-') sign.
					</td>
				</tr>
				<tr>
					<td style="padding-bottom:12px">Adjust by
						<input type="text" id="addfixed" style="text-align:right" size="6" 
							value="0.00" onchange="FormatAmount('addfixed')" />&nbsp;Dollars
					</td>
					<td style="padding-bottom:12px; padding-left:20px; font-size:80%">
						<a href="javascript:AddAmount('addfixed')">Adjust Using Dollars</a>
					</td>
				</tr>
				<tr>
					<td>Adjust by
						<input type="text" id="addpct" style="text-align:right" size="6" 
							value="0.000" onchange="FormatAmount('addpct')" />&nbsp;Percent
					</td>
					<td style="padding-left:20px; font-size:80%">
						<a href="javascript:AddAmount('addpct')">Adjust Using Percent</a>
					</td>
				</tr>
			</table>
		</td>
	</tr>
</table>

<table style="width: 98%; border-style: none; border-spacing: 0px; padding: 0px">   
	<tr>
    	<td style="width: 50%; height: 60px; text-align: center"><input type="button" id="cmdPost" onclick="javascript: Continue()" value="Update" /></td>
    	<td colspan="3" style="width: 50%; text-align: center"><input type="button" id="cmdCancel" onclick="javascript: window.close()" value="Cancel" /></td>
    </tr>
</table>    

<script type="text/javascript">
/*
	Changed();
	// go back to top of page
	document.getElementById('top').focus();	
	// now go to first box.
	ctl = document.getElementById('p0');
	if (!(ctl == undefined)) document.getElementById('p0').focus();
	document.getElementById('action').value = '';
*/
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
