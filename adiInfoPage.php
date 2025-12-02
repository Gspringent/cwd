<?php
include_once("adiInclude.php");
SessionSet(false, "adiInfoPage");

/*
	NOTE! THE "REALTOR" INFO HAS NOT BEEN ADDED TO THIS PAGE! ONLY APPRAISER WORKS.
	
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2017-08-07
		Fixed problem where, in Chrome, main window was closing when the print
		dialog was closed.
	2017-08-02
		Added SessionSet(), verified/fixed all window.location.replace, removed
			any SessionLink due to using global $sid.
	2017-07-29
		Added .replace to all window.location.
	Allows for searching for association by name then displaying specific data fields 
		on the page. 
	Original version is for Appraiser info for CMI, but is designed to accomodate
		other info such as NC Realtor for HMC or other "Quick Facts" type displays.
	CAM id must be in session.
	
	2017-03-22
		PHP 7 changes reviewed by Bruce.	
	2016-10-18
		Per request of CMI, added field ca_units_pct_non_residential to report.
	2015-11-01
		Fixed where last update did not show if only one match.
		Added ca_id to left of Main Menu link for System Admins only.
	2015-10-28
		Add last update date to appraiser info page and report.
		Add text for "Not for Disclosure".
		Add text for "if more info is needed, please order a Lender report."
		Add text for "For Appraisals only."
		
	2015-10-25
		Final version for deployment.	
	2015-10-22
		Original version.
*/
// Navigation.
// Back is forced to adiMain.php

//This is set when inserts are complete.
if (isset($_SESSION['sn_new_assn']))	unset($_SESSION['sn_new_assn']);	

// Load session variables.
$ut 		= $_SESSION['sn_user_type'];
$ur			= $_SESSION['sn_user_rel'];
$un			= $_SESSION['sn_user_id'];
$camname	= $_SESSION['sn_client_name'];

// Load page variables.
$cam		= -1;
$msg		= '';
$err		= '';
$lnk		= '';
$reviewed	= '';
$state		= '';
$recsFound	= 0;
$recsArray	= array();
$descArray 	= array();

// Validate.
if ($_SESSION['sn_client'] > 0) {
	$cam = $_SESSION['sn_client'];
} elseif ($_SESSION['sn_via'] > 0) {
	$cam = $_SESSION['sn_via'];
} elseif ($ut == "System Admin") {
	$err = "Please select a client before coming to this page.";
} else {
	$state = $_SESSION['sn_user_state2'];
}

if ($err == "" && $cam == -1 && $state == '') { 
	$err = "Sorry, but we cannot isolate your location. Contact Tech Support for assistance."; 
}

if (isset($_GET['type'])) $type = $_GET['type'];
else $type = NullPost('type');

if ($err == '' && !$type > '') $err = "Missing 'type' parameter. Contact Tech Support for assistance.";

if ($type == "realtor") $err = "This page is not yet set up for Realtor info.";

// Get variables from page.
$searchFor	= NullPost('searchFor');
$action 	= NullPost('action');
$selectedCA = NullPost('selectedCA', -1);

if ($type == "appraiser") {
	$descArray = array(
		"ca_units_completed" 		=> "Total number of completed homes/units:", 
		"ca_units_completed_res" 	=> "&nbsp;&nbsp;Completed residential homes/units:", 
		"ca_units_completed_non"	=> "&nbsp;&nbsp;Completed non-residential homes/units:", 
		"ca_units_pct_non_residential" => "&nbsp;&nbsp;Percentage of non-residential square footage:", 
		"ca_parking_spaces_total"	=> "Total parking/garage spaces controlled by the association:",
		"ca_parking_spaces_owner"	=> "&nbsp;&nbsp;Parking/garage spaces reserved for owners:",
		"ca_parking_spaces_guest"	=> "&nbsp;&nbsp;Visitor/guest/undesignated parking spaces:",
		"ca_const_phasing_num"		=> "Total number of phases in this project:",
		"ca_const_phasing_cmpltd"	=> "&nbsp;&nbsp;Number of phases completed:", 
		"ca_const_type"				=> "Type of construction:",
		"ca_const_year_converted"	=> "&nbsp;&nbsp;If conversion, year converted:",
		"ca_units_10_percent"		=> "Does any entity own more than 10% of the homes/units?"
	);
}

$conn = ConnectDB();

if ($err == '' && $action == 'search') {
	if (!$searchFor > '') {
		$action = '';
	} else {
		$sql = "SELECT cam_name, ca_id, ca_name, CONCAT(ca_city, ', ', ca_state) AS ca_city_state "
			.	"FROM ca1 INNER JOIN cam on ca_cam = cam_id "
			.	'WHERE ca_active = "Y" AND ca_name LIKE "%' . $searchFor . '%"';

		if ($cam > 0) $sql .= " AND ca_cam = " . $cam;
		else $sql .= " AND ca_state = '" . $state . "'";
		
		$sql .= ' ORDER BY ca_name, ca_state, ca_city';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Query for associations failed.  Unable to continue.";
			$action = '';
			trigger_error("Info Page: Query for matching associations failed: " 
				. mysqli_error($conn) . " SQL: " . $sql);
				
		} else {
			$recsFound = mysqli_num_rows($qry);
			while ($row = mysqli_fetch_assoc($qry)) {
				$recsArray[] = $row;
			}
			mysqli_free_result($qry);
			
			if ($recsFound == 1) {
				$action = 'selected';
				$selectedCA = $recsArray[0]['ca_id'];
			}
		} // end of good query
	} // end of searchFor > ''
} // end of action = search

if ($err == '' && $action == 'selected') {

	if (!$selectedCA > 0) {
		$selectedCA = -1;
		$action = '';
		$err = "Invalid selection code.  Please contact Tech Support for assistance.";
		trigger_error("Info Page: Invalid selectedCA.");
		
	} else {
		$sql = "SELECT cam_name, ca_id, ca_name, CONCAT(ca_city, ', ', ca_state) AS ca_city_state "
			.	"FROM ca1 INNER JOIN cam ON ca_cam = cam_id "
			.	"WHERE ca_id = " . $selectedCA;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Query for selected association failed.  Unable to continue. Please contact Tech Support.";
			$action = '';
			trigger_error("Info Page: Query for selected association failed: " 
				. mysqli_error($conn) . " SQL: " . $sql);
				
		} else {
			$recsFound = mysqli_num_rows($qry);
			$recsArray = array();
			
			if ($recsFound != 1) {
				$err = "Error in records returned for selected association.  Contact Tech Support for assistance.";
				trigger_error("Info Page: " . $recsFound . " records returned for selected association: "
					. "SQL: " . $sql);
				$action = '';
			} else {
				$recsArray[] = mysqli_fetch_assoc($qry);
			}
			mysqli_free_result($qry);
		} // end of good query
		
		$sql = "SELECT ca1.ca_last_update AS dte1, ca2.ca_last_update AS dte2, "
			.	"ca3.ca_last_update AS dte3, ca1.ca_last_update AS dte4 "
			.	"FROM ca1"
			.	" INNER JOIN ca2 ON ca1.ca_id = ca2.ca_id"
			.	" INNER JOIN ca3 ON ca1.ca_id = ca3.ca_id"
			.	" INNER JOIN ca4 ON ca1.ca_id = ca4.ca_id "
			.	"WHERE ca1.ca_id = " . $selectedCA;
		$qry = mysqli_query($conn, $sql);

		if (!$qry) {
			$err = "Could not retrieve last update date.  Unable to continue. Please contact Tech Support.";
			$action = '';
			trigger_error("Info Page: Query for selected oldest update failed: " 
				. mysqli_error($conn) . " SQL: " . $sql);
				
		} else {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
			mysqli_free_result($qry);
			$upt = min($dte1, $dte2, $dte3, $dte4);

			if (!GoodDate($upt)) {
				$err = "This data must be reviewed before it can be provided.  Please advise management.";
				$action = '';
			} else {
				$reviewed = date('M j, Y', strtotime($upt));
			}
		} // end of good query for dates
	} // end of selected CA > 0
} // end action = selected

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
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW" />
<meta http-equiv="Cache-control" content="no-cache">

<?php if ($type == "appraiser") echo "<title>Appraiser Info</title>"; 
else echo "<title>Association Info</title>";?>

<!-- <script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script> -->

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var msg = "<?php echo $msg;?>";
var err = "<?php echo $err;?>";

if (err > '') {
	alert(err);
	window.location.replace('adiMain.php');
}

if (msg > '') {
	alert(msg);
}


function Cancelled()
{
	window.location.replace('adiMain.php');
}

function ChangedSearchFor()
{
	var txt = document.getElementById('searchFor').value;
	txt = txt.replace('"','');
	txt = txt.replace('  ', ' ');
	if (txt > '') {
		var re = /((\s*\S+)*)\s*/;
		txt = txt.replace(re, "$1");
		if (txt > '') {
			var re = /\s*((\S+\s*)*)/;
			txt = txt.replace(re, "$1");
		}
	}
	document.getElementById('searchFor').value = txt;
	document.getElementById('resultsDiv').style.display = "none";
	
	if (txt > '') {
		document.getElementById('searchBtn').disabled = false;
		document.getElementById('searchBtn').focus();
	} else {
		document.getElementById('searchBtn').disabled = true;
	}
}

function ClearSearch()
{
	document.getElementById('searchFor').value = '';
	document.getElementById('searchFor').focus();
	document.getElementById('searchBtn').disabled = true;
	document.getElementById('resultsDiv').style.display = "none";
}

function Reset()
{
	document.getElementById('selectedCA').value = -1;
	document.getElementById('info').style.display = "none";
	document.getElementById('buttons').style.display = "none";
	SubmitIt('');
}

function Selected(ca)
{
	if (ca == undefined) ca = 0;
	if (!(ca > 0)) return;
	document.getElementById('selectedCA').value = ca;
	SubmitIt('selected');
}

function SubmitIt(cmd)
{
	if (cmd == undefined) cmd = '';
	document.getElementById('action').value = cmd;
	document.adiInfoPage.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>
<body>
<div class="container">
<form name="adiInfoPage" action="adiInfoPage.php" method="post">
<?php 
	if ($type == "appraiser") $txt = "Appraiser Information";
	else $txt = "Association Information";
	PageHeader($txt);?>

<input type="hidden" name="action"		id="action"		value="<?php echo $action;?>" />
<input type="hidden" name="type"		id="type"		value="<?php echo $type;?>" />
<input type="hidden" name="selectedCA"	id="selectedCA"	value="<?php echo $selectedCA;?>" />

<table style="width:99%; margin-right:5px; margin-top:10px">
	<tr>
		<td class="bigblue"><?php echo $camname;?></td>
		<td class="noprint" style="float:right; text-align:right">
			<span style="padding-right:100px; font-size:80%; color:gray"><?php
				if ($ut == "System Admin" && $selectedCA > 0) echo 'CA ' . $selectedCA;?>
			</span>
			<a href="javascript: window.location.replace('adiMain.php')">Main Menu</a>
		</td>
	</tr>
</table>

<div id="search" class="noprint" style="margin-top:30px">
	<p class="medblue">Search For Association</p>
	<p style="font-size:110%; font-weight:bold; margin-bottom:0px; margin-left:10px">
		Enter a &quot;Keyword&quot; that is part of the association's name in the box below, then click 'Search'.
	</p>
	<p style="margin-top:10px; margin-left:10px">
		Don't include words such as "condo" or "owners" or "HOA".  They will make it more difficult to find a match.<br>
		<span style="padding-left:10px; font-size:80%">
			Example: For &quot;Hollyview Mountain Condominium Association&quot;, enter only &quot;Hollyview&quot; or &quot;Hollyview Mountain&quot;.
		</span>
	</p>
	<p style="margin-top:10px; margin-left:50px">
		<input type="text" name="searchFor" id="searchFor" value="<?php echo $searchFor;?>"
			size="36" onchange="ChangedSearchFor()" />
		<span style="padding-left:25px">
			<input type="submit" id="searchBtn" name="searchBtn" value="Search" 
				onclick="SubmitIt('search')" />
		</span>
		<span style="padding-left:25px; font-size:80%">
			<a href="javascript: ClearSearch()">Clear Search</a>
		</span>
	</p>
</div>

<div id="resultsDiv" class="noprint" style="margin-top:25px; margin-left:10px; display:none">
	<p id="foundNone" style="font-weight:bold; color:red; margin-bottom:0px; margin-top:0px; display:none">
		We did not find any associations that matched your search. Pease try again.
	</p>
	<p id="foundTooMany" style="font-weight:bold; color:rgb(#a00000); margin-bottom:0px; margin-top:0px; display:none">
		Your search is not specific enough for us to narrow down the associations.  Please provide a more specific name.
	</p>
	<p id="foundMany" style="font-weight:bold; margin-bottom:0px; margin-top:0px; display:none">
		The following associations matched your search:
	</p>
	<table id="resultsTbl" class="main" style="text-align:left; width:auto; margin-top:20px; margin-bottom:20px; margin-left:40px; display:none">
		<tr>
			<th style="padding-left:2px">&nbsp;</th>
			<th style="padding-left:10px">Association Name</th>
			<th style="padding-left:10px">City/State</th><?php
	if ($camname == '') { ?>
			<th style="padding-left:10px">Management</th><?php
	} ?>
		</tr>
<?php
	foreach($recsArray as $i => $ary) { ?>
		<tr>
			<td style="padding-left:2px"><?php
				echo '<a href="javascript: Selected(' . "'" . $ary['ca_id'] . "'" . ')">Select</a>'; ?>
			</td>
			<td style="padding-left:10px"><?php
				echo $ary['ca_name']; ?>
			</td>
			<td style="padding-left:10px; padding-right:5px"><?php
				echo $ary['ca_city_state']; ?>
			</td><?php
		if ($camname == '') { ?>
			<td style="padding-left:10px"><?php echo $ary['cam_name'];?></td><?php
		} ?>
		</tr><?php
	} ?>			
	</table>
</div>

<table id="info" class="main" style="width:auto; margin-top:20px">
<?php
if (count($recsArray) == 1) {
	$ary = $recsArray[0];
	extract($ary); ?>
	<tr>
		<th colspan="2" style="font-size:110%; text-align:left; padding-top:10px; padding-bottom:10px">
			<?php echo $ca_name;?>
		</th>		
	</tr>
<?php
	
if ($camname == "") { ?>
	<tr>
		<th colspan="2" style="font-size:90%; text-align:left; padding-bottom:10px">
			<i><?php echo "Managed by " . $cam_name;?></i>
		</th>
	</tr><?php
} ?>
	
	<tr>
		<td colspan="2" class="adiblue" style="font-size:70%; text-align:right; padding-bottom:5px; padding-top:5px">
			<i>This data was last reviewed <?php echo $reviewed;?>.</i>
		</td>
	</tr>
	
<?php	
	if ($type == "appraiser") {
		$conn = ConnectDB();
		$sql = 'SELECT ca_units_completed, ca_units_completed_res, ca_units_completed_non, '
		 .		'IF (ca_specific_uses = "R", "(n/a)",'
		 .		' IF(ca_specific_uses = "C", "100%",'
		 .		'  IF(ca_units_sq_ft_total IS NULL OR ca_units_sq_ft_non IS NULL, "(Unknown)",'
		 .		'  CONCAT(FORMAT(ca_units_pct_non_residential, 2), "%") )))'
		 .		' AS ca_units_pct_non_residential, '
			.	'IF (ca_parking_types = "(None)", "None", IF (ca_parking_types = "(n/a)", "(n/a)",'
			.	' IF (ca_parking_spaces_total IS NULL, "(Unknown)", FORMAT(ca_parking_spaces_total, 0) ) ) )'
			.	' AS ca_parking_spaces_total, '
			.	'IF (ca_parking_types = "(None)" OR ca_parking_types = "(n/a)", "(n/a)",'
			.	' IF (ca_parking_spaces_total IS NULL, "(Unknown)", FORMAT(ca_parking_spaces_owner, 0) ) )'
			.	' AS ca_parking_spaces_owner, '
			.	'IF (ca_parking_types = "(None)" OR ca_parking_types = "(n/a)", "(n/a)",'
			.	' IF (ca_parking_spaces_guest IS NULL, "(Unknown)", FORMAT(ca_parking_spaces_guest, 0) ) )'
			.	' AS ca_parking_spaces_guest, '
		 .		'IF (ca_const_phasing_type = "Y", ca_const_phasing_num, '
		 .		' IF (ca_const_phasing_type = "N", "(Not phased.)", '
		 .		'  IF (ca_const_phasing_type = "C", "(Contact developer.)", "(Unknown)" )))'
		 .		' AS ca_const_phasing_num, '
		 .		'IF (ca_const_phasing_type = "C", "(Contact developer.)",'
		 .		' IF (ca_const_phasing_type = "N", "(n/a)", '
		 .		'  IF (ca_const_phasing_cmpltd IS NULL OR NOT ca_const_phasing_cmpltd > "", "(Unknown)",'
		 .		'  ca_const_phasing_cmpltd))) AS ca_const_phasing_cmpltd, '
		 .		'IF (ca_const_type = "U" OR NOT ca_const_type > "", "(Unknown)", '
		 .		'IF (ca_const_type = "C", "Conversion", "New Construction" ) )'
		 .		' AS ca_const_type, '
		 .		'IF (NOT ca_const_type > "" OR ca_const_type = "U", "(Unknown)",'
		 .		' IF (ca_const_year_converted IS NULL OR NOT ca_const_year_converted > "", "(Unknown)",'
		 .		'  IF (ca_const_type = "N", "(n/a)", ca_const_year_converted) ))'
		 .		' AS ca_const_year_converted, '
		 .		'IF (ca_units_10_percent = "Y", "Yes", '
		 .		'IF (ca_units_10_percent = "N", "No", "(Unknown)" ) )'
		 .		' AS ca_units_10_percent '
		 .		'FROM ca2 '
		 .		'INNER JOIN ca1 ON ca2.ca_id = ca1.ca_id '
		 .		'INNER JOIN ca3 ON ca2.ca_id = ca3.ca_id '
		 .		'INNER JOIN ca4 ON ca2.ca_id = ca4.ca_id '
		 .		'WHERE ca2.ca_id = ' . $ca_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$txt = "Info Page: Error retrieving appraiser data: " . mysqli_error($conn) . " SQL: " . $sql;
			trigger_error($txt);
			$err = "Data retrieval error.";
		} else {
			$row = mysqli_fetch_assoc($qry);
			foreach($row as $fld => $value) { 
				echo '<tr><td>' . $descArray[$fld] . '</td>';
				echo '<td style="text-align:right; padding-left:20px">' . $value . '</td></tr>';
			}
			mysqli_free_result($qry);
		}
		mysqli_close($conn);
	} // end of appraiser ?>
	
	<tr>
		<td colspan="2" class="adiblue" style="padding-top:10px; padding-bottom:10px; text-align:center; font-weight:bold; border-style:none">
			The information above is for 
			Appraisal purposes only.
		</td>
	</tr>
	<tr>
		<td colspan="2" style="padding-bottom:10px; text-align:center; color:red; font-weight:bold; border-style:none; font-size:105%">
			* Not Valid for Resale Disclosure *
		</td>
	</tr>
	<tr>
		<td colspan="2" class="adiblue" style="padding-top:0px; padding-bottom:10px; text-align:center; font-size:70%; border-style:none">
			<i>If more information is needed, please purchase our Lender report.</i>
		</td>		
	</tr>
<?php
} // end of recsArray has elements ?>
</table>

<p id="buttons" class="noprint" style="margin-top:20px; margin-left:100px; display:none">
	<input type="button" value="Print" onclick="javascript: window.print(); return true;" />
	<span style="padding-left:200px">
		<input type="button" value="Clear" onclick="Reset('')" />
	</span>
</p>

<div style="height:30px">&nbsp;</div>

<script type="text/javascript">

	var actn = "<?php echo $action;?>";
	var recs = "<?php echo $recsFound;?>";
	
	if (actn == "search") {
		if (recs == 1) {
			actn = 'selected';
		} else {
			document.getElementById('resultsDiv').style.display = "";
			if (recs == 0) {
				document.getElementById('foundNone').style.display = "";
			} else if (recs > 10) {
				document.getElementById('foundTooMany').style.display = "";
			} else {
				document.getElementById('foundMany').style.display = "";
				document.getElementById('resultsTbl').style.display = "";
			}
		}
	}
	
	if (actn == "selected") {
		document.getElementById('search').style.display = "none";
		document.getElementById('info').style.display = "";
		document.getElementById('buttons').style.display = "";
	} else {
		document.getElementById('info').style.display = "none";
		document.getElementById('buttons').style.display = "none";
	}
	
	document.getElementById('action').value = '';
	
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
