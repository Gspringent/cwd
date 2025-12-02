<?php
include_once("adiInclude.php");
SessionSet(false, "adiInspectorsReport");

/* 
	Allows the creation of a .csv file containing the inspections completed by individual inspectors
	  during a specific month and year and its download to the user's computer.
	If user is a client, output is limited to that client.
	if user is an inspector but not an admin, output is limited to that single inspector.
	The only session var modified is sn_pages, by PagePut & PagePop.
	
	2022-03-14
		Testing completed. File output has not been added. Will do if Myles wants it.
	2022-03-09
		Created by Bruce.
		
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser window and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("Inspectors Report: Restricted access.");

$un			= $_SESSION['sn_user_id'];
$ut   		= $_SESSION['sn_user_type'];

// PUBLIC USERS SHOULD NOT BE ON THIS PAGE.
if ($ut == "Public User" || $ut == "Insurance Agent") 
	die('<span style="color:red; font-weight:bold">Restricted access:  Inspector Report</span>');

if ($ut == "System Admin" || $ut == "Client Admin" || $ut == "Principal") $admin = true;
else $admin = false;

if (!$admin && $_SESSION['sn_can_inspect'] == 'N') {
	$txt = "You are not allowed to access this page.<br><br>"
		. '<a href="adiMain.php">Main Menu</a>';
	die($txt);
}

// Navigation
PagePut("adiInspectorsReport.php");

$action = NullPost('action');
if ($action == 'mainmenu') {
	session_write_close();
	header("Location: adiMain.php");
	die();
}
if ($action == 'back') {
	$lnk = PagePop();
	session_write_close();
	header("Location: " . $lnk);
	die();
}

// set defaults for variables
$err		= '';
$msg		= '';
$totalrecs	= 0;
$conn 		= ConnectDB();
$sql 		= '';
$camalias 	= '';
$assnname 	= '';
$showCAMs	= true; // pick list of CAMs
$showInsp 	= true; // pick list of inspectors
$inspector_name = '';
$minYear 	= 2012;
$maxYear 	= date("Y", time());

$aryCAM			= array();
$aryInspectors 	= array();
$arySort		= array();
$aryLimit		= array();


if (isset($_SESSION['sn_user_cam']) && $_SESSION['sn_user_cam'] > 0) { 
	$filterCAM = $_SESSION['sn_user_cam'];
	$showCAMs = false;
} elseif (isset($_SESSION['sn_client']) && $_SESSION['sn_client'] > 0) {
	$filterCAM = $_SESSION['sn_client'];
	$showCAMs = false;
} elseif (isset($_POST['filterCAM'])) {
	$filterCAM = $_POST['filterCAM'];
} else {										
	// CMG is default because they are the only client currently doing inspections.
	// If another is added, default to -1.
	$filterCAM = 492; 
}

if (!$admin) {
	$filterInsp = $un;
	$showInsp = false;
} elseif (isset($_POST['filterInsp'])) {
	$filterInsp = $_POST['filterInsp'];
} else {											
	$filterInsp = -1;	// All Inspectors
}

if (!isset($_POST['filterYear']) || !isset($_POST['filterMonth'])) {
	$currentdate = date('Y-m-d', time());
	$filterMonth = date('n', strtotime($currentdate . " - 1 months"));
	$filterYear = date('Y', strtotime($currentdate . " - 1 months"));
} else {
	$filterMonth = $_POST['filterMonth'];
	$filterYear = $_POST['filterYear'];
}

// other values from POST
$sort 		= NullPost('sort', "Inspector");
$direction 	= NullPost('direction', "Ascending");
$limit		= NullPost('limit', "(All)");
$start		= NullPost('start', 1);
$listtype	= NullPost('listtype', 'Summary');

if ($listtype == "Summary") {
	$sort = "Inspector";
	$direction = "Ascending";
	$limit = "(All)";
	$start = 1;
}
	
// get CAM info
$sql = "SELECT cam_id, cam_alias "
	 . "FROM cam "
	 . "WHERE cam_active = 'Y' AND cam_inspections_enable = 'Y' "
	 . "ORDER BY cam_alias";

$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("Failed to fetch client info:\r\n  Err: " . mysqli_error($conn)
		. "\r\n SQL: " . $sql . "\r\n");
	$err = "Failed to retrieve CAM info.";
	$action = '';
	
} else {
	while($row = mysqli_fetch_assoc($qry)) {
		extract($row);
		$aryCAM[$cam_id] = HTMLPrep($cam_alias);
	} // end of read while
	mysqli_free_result($qry);
	asort($aryCAM);
} // end of good query

if ($err == '' && $filterCAM > 0) $camalias = $aryCAM[$filterCAM];

if (!$admin) {
	$inspector_name = $_SESSION['sn_user_short_name'];
	$aryInspectors[$un] = $inspector_name;
	$showlist = false;
	
} else {
	$sql = "SELECT DISTINCT insp_done_by AS inspector_id, "
		.	"TRIM(CONCAT(user_first, ' ', user_last)) AS inspect_name "
		.	"FROM inspections "
		.	"INNER JOIN users ON insp_done_by = user_id "
		.	"INNER JOIN cam ON insp_cam = cam_id "
		.	"WHERE cam_active = 'Y'";
	if ($filterCAM > 0) $sql .= " AND user_cam = " . $filterCAM;
	if (is_numeric($filterYear)) {
		$sql .= " AND YEAR(insp_done_date) = " . $filterYear;
		if (is_numeric($filterMonth)) {
			$sql .= " AND MONTH(insp_done_date) = " . $filterMonth;
		}
	}
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to fetch inspector info:\r\n  Err: " . mysqli_error($conn)
			. "\r\n SQL: " . $sql . "\r\n");
		$err = "Failed to retrieve inspector list.";
		$action = '';
		
	} elseif (mysqli_num_rows($qry) == 0) {
		mysqli_free_result($qry);
		trigger_error("No inspectors found:\r\n  SQL: " . $sql . "\r\n");
		$err = "No inspectors were found.<br>If this is not correct, contact Tech Support.";
		$action = '';
		
	} else {
		// good query with return
		while($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			$aryInspectors[$inspector_id] = $inspect_name;
		}
		mysqli_free_result($qry);
		asort($aryInspectors);
		if ($filterInsp > 0) $inspector_name = $aryInspectors[$filterInsp];
	}
} // end of get inspector list

// Get oldest and newest inspection year for pull down list.
$sql = 'SELECT MIN(YEAR(insp_done_date)) AS minYear, MAX(YEAR(insp_done_date)) AS maxYear '
	.	'FROM inspections '
	.	'WHERE insp_done_date IS NOT NULL';
if ($filterCAM > 0) 	$sql .= ' AND insp_cam = ' . $filterCAM;
if ($filterInsp > 0) 	$sql .= ' AND insp_done_by = ' . $filterInsp;

$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("Min/Max year query failed:\r\n  Err: " . mysqli_error($conn)
		. "\r\n  SQL: " . $sql . "\r\n");
} else {
	$row = mysqli_fetch_assoc($qry);
	extract($row);
	mysqli_free_result($qry);
}

$arySort["Inspector"]  		= "done_by_name ASC, insp_ord_id ASC";
$arySort["Order Number"]	= "insp_ord_number ASC";
$arySort["Completed Date"] 	= "insp_done_date DESC";
$arySort["Association"] 	= "ca_alias ASC, ord_home_street ASC, ord_home_house ASC, ord_home_unit ASC";
$arySort["Address"]	= "ord_home_street ASC, ord_home_house ASC, ord_home_unit ASC, insp_done_date DESC";

$aryDir = array("Ascending", "Descending");

$aryLimit = array(25, 50, 100, "(All)");

// Build WHERE for queries 
$where = "WHERE insp_done_date IS NOT NULL AND insp_done_by IS NOT NULL";

if ($filterCAM > 0) {
	$where = addWhere("insp_cam = " . $filterCAM, $where);
}		
if ($filterInsp > 0) {
	$where = addWhere("insp_done_by = " . $filterInsp, $where);
}
if (is_numeric($filterYear)) {
	$where = addWhere("YEAR(insp_done_date) = " . $filterYear, $where);
	if (is_numeric($filterMonth)) {
		$where = addWhere("MONTH(insp_done_date) = " . $filterMonth, $where);
	}
}

if ($err == '') {
	// Get total number of records in set.
	// Build the SQL statement.
	$sql = 'SELECT COUNT(insp_id) AS NumRecs '
		.  'FROM inspections '
		.  $where;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Could not retrieve record count:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n");
		$err = "Could not retrieve inspections count.  Please try again later.<br>" 
		. "If the problem persists, contact Tech Support.";
		
	} else {
		// Get the data.
		$row = mysqli_fetch_row($qry);
		$totalrecs = $row[0];
		mysqli_free_result($qry);
	
		if ($limit == "(All)") {
			$start = 1;
		} else {
			// Set new start value.
			if (isset($_POST['cmdFirstTop']) || isset($_POST['cmdFirstBottom']))$start = 1;
			if (isset($_POST['cmdLastTop'])  || isset($_POST['cmdLastBottom'])) $start = $totalrecs - $limit;
			if (isset($_POST['cmdNextTop'])  || isset($_POST['cmdNextBottom'])) $start = $start + $limit;
			if (isset($_POST['cmdPrevTop'])  || isset($_POST['cmdPrevBottom']))	$start = ($start - $limit);
			if ($start > $totalrecs) $start = $totalrecs - $limit;
			if ($start < 1) 		 $start = 1;
		}
	} // end of good count query
} // end of blank action

if (strlen($err) == 0) {
	if ($action == 'cancel') {
		$action = "goto";
	} elseif ($action == "createfile") {
		$msg = "This function not yet operational.";
	} elseif ($action == "downloadfile") {
		$msg = "This function not yet operational.";
	}
} // end of no errors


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

<title>Inspections</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var msg = "<?php echo $msg;?>";

// alert(actn + " " + lnk);

if (msg > '') alert(msg);

if (actn == "filecreated") {
	alert("The file has been created. Click the link to download.");
	actn = '';
	document.getElementById('action').value = '';
}

if (actn == "downloaded") {
	alert("Download complete. If not on your computer, create it again.");
	actn = '';
	document.getElementById('action').value = '';
}

function ChangedSort()
{
	document.getElementById("start").value = 0;
	SubmitIt(''); 
}

function ChangedYear()
{
	yr = document.getElementById('filterYear').value;
	if (yr == 'ALL') SelectSet(document.adiInspectorsReport['filterMonth'],'ALL');
	SubmitIt('');
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	if (actn > ' ') document.getElementById('action').value = actn;
	else document.getElementById('action').value = "";
	EnableAllControls(document.adiInspectorsReport);
	document.adiInspectorsReport.submit();	
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	th { padding-left:10px; font-weight:bold }
	td { padding-left:10px } 
</style>
</head>
<body>
<div class="container"> 

<form name="adiInspectorsReport" action="adiInspectorsReport.php" method="post">
<?php 
	$txt = "Inspectors' Report";
	PageHeader($txt);
	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));		
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
		die($err);
	}	
?>

<a name="top"></a>
<input type="hidden" name="action" 			id="action" 		value="<?php echo $action;?>" />

<p class="bigblue" style="margin-top:15px; margin-bottom:0px"><?php
	if ($filterCAM > 0) {
		echo $camalias;
	} else {
		echo 'All Clients';
	} ?>
</p><?php

	$txt = '';
	if ($filterInsp > 0) {
		$txt .= "Inspections completed by " . $inspector_name . ' in ';
	} else {
		$txt .= "All inspections completed in ";
	}
	if (is_numeric($filterMonth)) $txt .= date('F', strtotime($filterMonth . "/01/2020")) . ', ';
	if (is_numeric($filterYear)) $txt .= $filterYear;
	else $txt = str_replace(" in ", " from beginning.", $txt); ?>
<p style="font-size:110%; font-weight:bold; margin-top:10px; margin-bottom:15px"><?php echo $txt;?></p>

<!-- Settings & Links -->
<table style="width:99%; border-style:none; border-spacing:0px; padding:0px; 
		margin-top:10px; margin-bottom:10px">
    <tr style="vertical-align: top"><td>
    
    	<!-- Left side -->
    	<table style="border-style:none; border-spacing:1px; padding:0px"> 
		
		<!-- DO NOT SHOW CLIENT LIST TO ANYONE BUT SYSTEM ADMINS -->
            <tr id="camRow"<?php if ($ut != "System Admin") echo ' style="display:none"';?>>
                <td style="height: 25px">Client</td>
                <td colspan="3">
                    <select name="filterCAM" id="filterCAM" onchange="javascript: SubmitIt('')" >
                    	<option value="-1"<?php if ($filterCAM == -1) echo ' selected';?>>All Clients</option>
                    	<optgroup label="--"></optgroup>
                    	<?php OptionsFromArray2($aryCAM, $filterCAM);?>
                    </select>
                </td>
            </tr>
		
			<tr>
                <td style="height: 25px">Period</td>
				<td colspan="2">
					<select name="filterMonth" id="filterMonth" onchange="SubmitIt('')"><?php
						for($x=1; $x<13; $x++) {
							echo '<option value=' . $x;
							if ($filterMonth == $x) echo ' selected';
							echo '>' . date('M', strtotime($x . "/01/2020")) . '</option>';
						} ?>
                    	<optgroup label="--"></optgroup>
						<option value="ALL"<?php if ($filterMonth == "ALL") echo ' selected';?>>(All)</option>
					</select>
					&ensp;
					<select name="filterYear" id="filterYear" onchange="ChangedYear()"><?php
						for($x = $maxYear; $x >= $minYear; $x--) {
							echo '<option value=' . $x;
							if ($x == $filterYear) echo ' selected';
							echo '>' . $x . '</option>';
						} ?>
                    	<optgroup label="--"></optgroup>
						<option value="ALL"<?php if ($filterYear == "ALL") echo ' selected';?>>(All)</option>
					</select>
				</td>
			</tr>
	
        	<tr<?php if (!$admin) echo ' style="display:none"';?>>
                <td style="height:25px">Inspector&nbsp;</td>
                <td colspan="3">
                    <select name="filterInsp" id="filterInsp" onchange="javascript: SubmitIt('')" >
                    	<option value="-1"<?php if ($filterInsp == -1) echo ' selected';?>
                    		>All Inspectors</option>
                    	<optgroup label="--"></optgroup>
                    	<?php OptionsFromArray2($aryInspectors, $filterInsp);?>
                	</select>
                </td>
            </tr>
        
        	<tr id="radios">
        		<td colspan="3" style="padding-left:30px">
        			<input type="radio" name="listtype" id="listtype" value="Summary" onclick="SubmitIt('')"
        				<?php if ($listtype == "Summary") echo ' checked';?>>Summary&emsp;
        			<input type="radio" name="listtype" id="listtype" value="Details" onclick="SubmitIt('')"
        				<?php if ($listtype == "Details") echo ' checked';?>>Details
        		</td>
        	</tr>
        	
            <tr id="sortline">
                <td style="height: 25px">Sort By&nbsp;</td>
                <td colspan="2">
                    <select name="sort" id="sort" onchange="javascript: ChangedSort()" >
                    <?php OptionsFromArray3($arySort, $sort); ?>
                    </select>
                    &ensp;
                    <select name="direction" id="direction" onchange="javascript: ChangedSort()" >
                        <option value="Ascending"<?php if ($direction == "Ascending") 
                        	echo 'selected="selected"';?>>Ascd</option>
                        <option value="Descending"<?php if ($direction == "Descending") 
                        	echo ' selected="selected"';?>>Desc</option>
                    </select>
                </td>
            </tr>
            <tr><td colspan="4" style="height: 10px"></td></tr>
            <tr id="recspecs">
                <td style="height: 25px">Recs/Page&nbsp;</td>
                <td colspan="2">
                    <select name="limit" id="limit" onChange="SubmitIt('')">
                    	<?php OptionsFromArray($aryLimit, $limit);?>
                    </select>
                	&ensp;Starting at&nbsp;
                    <input type="text" name="start" id="start" size="2" value="<?php echo $start;?>"
                    	onchange="SubmitIt('')" />
                </td>
            </tr>
        </table>
        </td>
        
        <td style="vertical-align: top">
        	<!-- Right Side -->
        	<table style="border-style:none; float:right">
        	<?php
				if (PagePrevGet() != "adiMain.php") { ?>
    			<tr><td style="text-align: left"><a href="javascript: SubmitIt('back')">Back</a></td></tr>
    			<?php } ?>
        		<tr><td style="text-align: left"><a href="javascript: SubmitIt('')">Refresh List</a></td></tr>
        		<tr>
        			<td style="text-align: left"><a href="javascript: SubmitIt('mainmenu')">Main Menu</a></td>
        		</tr>
<!--        		
        		<tr id="create">
					<td style="padding-top:15px; text-align:left">
        			<a href="javascript: SubmitIt('createfile')">Create File</a>
        		</td></tr>
        		<tr id="download"><td style="padding-top:15px; text-align:left">
        			<a href="javascript: SubmitIt('downloadfile')">Download File</a>
        		</td></tr>
-->
            </table>
        </td>
    </tr>
</table>

<table id="navTop" style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
	<tr>
        <td style="height: 45px; text-align: left"><?php
        	$showingstr = '';
        	if ($totalrecs == 0) {
				$showingstr = "(no records)";
            } else {
            	$showingstr = "Showing " . number_format($start, 0) . " to ";
				if ($limit == "(All)") $maxnum = 999999;
        		else $maxnum = $start + $limit - 1;
                if($maxnum > $totalrecs) $maxnum = $totalrecs;
                $showingstr .= number_format($maxnum,0) . " of " 
                	. number_format($totalrecs,0) . " matches.";
            }
            echo $showingstr; ?>
    	</td>
<!--
        <td style="padding-left:30px; color:red; font-style:italic; font-weight:bold; font-size:90%">
    		When a file is created <u>all</u> selected records will be included.
        </td>
-->
        <td id="navTopButtons"style="text-align: right">
        	<input type="submit" name="cmdFirstTop" id="cmdFirstTop" 	value="|<" />&nbsp;
        	<input type="submit" name="cmdPrevTop" 	id="cmdPrevTop" 	value="<" />&nbsp;
        	<input type="submit" name="cmdNextTop" 	id="cmdNextTop" 	value="&gt" />&nbsp;
        	<input type="submit" name="cmdLastTop" 	id="cmdLastTop" 	value="&gt|" />
        </td>
    </tr>
</table>

<?php 
if ($totalrecs == 0) { ?>
  <p style="text-align:center; font-style:italic">
  	<b>There are no inspections matching your search criteria.</b></p><?php
  
} elseif ($listtype == "Summary") { ?>

	<table class="main" style="width:auto; margin-left:50px; border:1px solid; border-spacing:0px; padding:0px">
		<tr>
<?php
		if ($filterCAM < 1) {	?>
    		<th>CAM</th>
<?php	} ?>
			<th>Inspector</th>
			<th style="text-align:right">Completed</th>
		</tr>
<?php
	$sql = 'SELECT cam_code, TRIM(CONCAT(user_first, " ", user_last)) AS done_by_name, '
		.  'COUNT(insp_id) AS completed '
		.  'FROM inspections '
		.  'INNER JOIN cam ON inspections.insp_cam = cam.cam_id '
		.  'LEFT JOIN users ON inspections.insp_done_by = user_id '
		.	'WHERE insp_done_date IS NOT NULL AND insp_done_by IS NOT NULL';

	if ($filterCAM > 0) {
		$sql .= " AND insp_cam = " . $filterCAM;
	}		
	if ($filterInsp > 0) {
		$sql .= " AND insp_done_by = " . $filterInsp;
	}
	if (is_numeric($filterYear)) {
		$sql .= " AND YEAR(insp_done_date) = " . $filterYear;
		if (is_numeric($filterMonth)) {
			$sql .= " AND MONTH(insp_done_date) = " . $filterMonth;
		}
	}
	$sql .= " GROUP BY cam_code, done_by_name";
	$conn = ConnectDB();
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to retrieve inspections data:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql);
		mysqli_close($conn);
		$txt = "Could not retrieve data.  Please try again later.<br>" 
			. "If the problem persists, contact Tech Support.";
		die($txt);
	} else {
		// Get the data.
		while ($row = mysqli_fetch_assoc($qry)) { 
			extract($row); ?>
		<tr>
<?php
			if ($filterCAM < 1) {	?>
    		<td><?php echo $cam_code;?></td><?php
    		} ?>
			<td><?php echo $done_by_name;?></td>
			<td style="text-align:right"><?php echo number_format($completed, 0);?></td>
		</tr>
<?php
		} // end of read while 
		mysqli_free_result($qry);
		mysqli_close($conn);?>
		<tr>
<?php
			if ($filterCAM < 1) {	?>
			<td>&nbsp;</td><?php
			} ?>
			<td style="padding-top:10px"><b>Total</b></td>
			<td style="padding-top:10px; text-align:right">
				<b><?php echo number_format($totalrecs, 0);?></b>
			</td>
		</tr>
<?php
	} // end of good Summary query ?>
	</table>
<?php

} else { 
	// show the Details table ?>
	<table class="main" style="width:99%; border:1px solid; border-spacing:0px; padding:0px">
		<tr>
<?php
	if ($filterCAM < 1) {	?>
    		<th>CAM</th><?php	
    }
	if ($filterInsp < 1) { ?>
			<th>Inspector</th><?php	
	} ?>
	
			<th>Order Number</th>
	        <th>Association</th>
	        <th>Home/Unit</th>        
	        <th>Date Done</th>
	        <th>Notes</th>
	    </tr>    
<?php    
    $conn = ConnectDB(); 
	
	$sql = 'SELECT inspections.*, '
	    . 	'orders.ord_id, orders.ord_number, orders.ord_status, orders.ord_home_house,'
	    .	' orders.ord_home_street, orders.ord_home_unit, cam.cam_code, ca1.ca_alias, '
		.	'TRIM(CONCAT(user_first, " ", user_last)) AS done_by_name '
		.  'FROM inspections '
		.  'INNER JOIN orders ON inspections.insp_ord_id = orders.ord_id '
		.  'INNER JOIN cam ON inspections.insp_cam = cam.cam_id '
		.  'INNER JOIN ca1 ON inspections.insp_ca = ca1.ca_id '
		.  'LEFT JOIN users ON inspections.insp_done_by = user_id ';
		  
    $sql .= $where;
    
	$str = '';
    if ($filterCAM < 1) $str = " ORDER BY cam_code ASC, " . $arySort[$sort];
	else $str = " ORDER BY " . $arySort[$sort];
    if ($direction == "Ascending") $str = str_replace(" DESC", " ASC", $str);
    else $str = str_replace(" ASC", " DESC", $str);
    $sql .= $str;
    
    if ($limit != "(All)") {
	    $qrystart = $start - 1;
	    $sql .=	" LIMIT " . $qrystart . "," . $limit;
	}
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to retrieve inspections data:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql);
		mysqli_close($conn);
		$txt = "Could not retrieve data.  Please try again later.<br>" 
			. "If the problem persists, contact Tech Support.";
		die($txt);
	} else {
		// Get the data.
		$first = true;
		$lastperson = '';
		$cnt = 0;
			
		while ($row = mysqli_fetch_assoc($qry)) {
			extract($row); 

		    if ($first) {
		    	$first = false;
		    	$lastperson = $done_by_name;
		    	
		    } elseif ($sort == "Inspector" && $done_by_name != $lastperson) { ?>
	    <tr>
	    	<td colspan="6" style="padding-left:20px; padding-bottom:5px">
	    		<b><?php echo number_format($cnt,0) . ' Inspections by ' . $lastperson; ?></b>
	    	</td>
	    </tr>
<?php
			    $cnt = 0;
			    $lastperson = $done_by_name;
		    } // end of name change ?>
		    
		<tr>
<?php
			if ($filterCAM < 1) {	?>
	    	<td><?php echo $cam_code;?></td><?php	
	    	}
			if ($filterInsp < 1) { ?>    
			<td style="height: 20px"><?php 
				if (strlen($done_by_name) == 0) {
					echo '(' . $insp_done_by . ')';
				} else {
					echo $done_by_name;
				} ?>
			</td><?php
			} ?>
				
			<td><?php echo $ord_number;?></td>
	        <td><?php echo $ca_alias;?></td> 
	        <td>
	        	<?php echo trim($ord_home_house . " " . $ord_home_street . " " . $ord_home_unit);?>
	        </td>
	        <td>
	        	<?php echo date('m-d-y', strtotime($insp_done_date));?>
	        </td>
	        <td><?php
	        	if ($insp_status == 9) echo 'Cancelled after completion.'; else echo '&nbsp;';?>
	       	</td>
		</tr>
<?php
			    $cnt++;
	    
		} // end of read while 
		mysqli_free_result($qry);
		mysqli_close($conn);
		
		if ($sort == "Inspector") { ?>
	    <tr>
	    	<td colspan="6" style="padding-left:20px; padding-bottom:5px">
	    		<b><?php echo number_format($cnt,0) . ' Inspections by ' . $lastperson; ?></b>
	    	</td>
	    </tr><?php	
		} // end of by inspector
	} // end of good query
?>
	</table><?php
} // end of Details
?>

<table id="navBot" style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
    <tr style="vertical-align: bottom">
    	<td style="width: 25%; height: 40px">
    		<?php echo $showingstr; ?>
        </td>
    	<td style="width: 25%; text-align: center"><a href="javascript: SubmitIt('cancel')">Back</a></td>
    	<td style="width: 25%; text-align: center"><a href="#top">Top</a></td>
    	<td id="navBotButtons" style="width: 25%; text-align: right">
            <input type="submit" name="cmdFirstBottom" id="cmdFirstBottom" 	value="|<" />&nbsp;
            <input type="submit" name="cmdPrevBottom" 	id="cmdPrevBottom" 	value="<" />&nbsp;
            <input type="submit" name="cmdNextBottom" 	id="cmdNextBottom" 	value=">" />&nbsp;
            <input type="submit" name="cmdLastBottom" 	id="cmdLastBottom" 	value=">|" />
        </td>
    </tr>
</table>

<script type="text/javascript">

	var beg 	= <?php echo $start;?>;
	var num 	= <?php echo $totalrecs;?>;
	var lim 	= "<?php echo $limit;?>";
	var insp	= document.getElementById('filterInsp').value;
	var type	= RadioGet(document.adiInspectorsReport['listtype']);
	
	if (type == "Summary") {
		document.getElementById("sortline").style.display = "none";
		document.getElementById("recspecs").style.display = "none";
		document.getElementById('navTop').style.display = "none";
		document.getElementById('navBot').style.display = "none";
		
	} else if (lim == "(All)" || num < lim) {
		// no need to show buttons
		document.getElementById("navTopButtons").style.display = "none";
		document.getElementById("navBotButtons").style.display = "none";
		
	} else {
		// show and activate the navigation controls
		document.getElementById("navTopButtons").style.display = "";
		document.getElementById("navBotButtons").style.display = "";
		document.getElementById("cmdFirstTop").disabled = false;
		document.getElementById("cmdFirstBottom").disabled = false;
		document.getElementById("cmdPrevTop").disabled = false;
		document.getElementById("cmdPrevBottom").disabled = false;		
		document.getElementById("cmdLastTop").disabled = false;
		document.getElementById("cmdLastBottom").disabled = false;
		document.getElementById("cmdNextTop").disabled = false;
		document.getElementById("cmdNextBottom").disabled = false;		
		
		// disable any controls not needed
		if (beg == 0) {
			// we're at the beginning of the list
			document.getElementById("cmdFirstTop").disabled = true;
			document.getElementById("cmdFirstBottom").disabled = true;
			document.getElementById("cmdPrevTop").disabled = true;
			document.getElementById("cmdPrevBottom").disabled = true;
		}
	
		if ((beg + lim) >= num) {
			// we're at the end of the list
			document.getElementById("cmdLastTop").disabled = true;
			document.getElementById("cmdLastBottom").disabled = true;
			document.getElementById("cmdNextTop").disabled = true;
			document.getElementById("cmdNextBottom").disabled = true;
		}
	} // end of show nav controls
	
	document.getElementById('action').value = '';

</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
