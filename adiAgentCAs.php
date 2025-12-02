<?php
include_once("adiInclude.php");
SessionSet(false, "adiAgentCAs");

/*
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2017-08-01
		Added SessionSet(), verified/fixed all window.location.replace, removed
			all SessionLink due to using global $sid.
	2017-07-17
		Don't include APO/FPO in states list.
	2017-04-18
		Added sid to links.
	2017-03-21
		Bruce checked for PHP 7 changes.  None needed.
	2015-09-10
		Updated mysql_ functions.
//	2015-06-23 - Added session_write_close().
// 	2015-02-26 - Processed by HTML_to_CSS.
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("AgentCAs: Restricted access.");
// if ($_SESSION['sn_user_type'] != "Insurance Agent")	die("AgentCAs: This page is only for agents.");

// Navigation.
PagePut("adiAgentCAs.php");

// Reset assn vars.  Reloaded if an association is selected.
$_SESSION['sn_assn'] = 0;

// Get session vars.
$un		= $_SESSION['sn_user_id'];
$ut 	= $_SESSION['sn_user_type'];
$uState	= $_SESSION['sn_user_state'];

// Load variables.
$action 	= NullPost('action', '');
$selectedCA = NullPost('selectedCA', '');
$saveCookie = NullPost('saveCookie', 'N');
$err 		= '';
$lnk 		= '';
$conn 		= ConnectDB();

if (isset($_POST['area']))						$area = $_POST['area'];
elseif (isset($_SESSION['sn_assn_f1']))			$area = $_SESSION['sn_assn_f1'];
elseif (isset($_COOKIE['ADI_assn_area']))		$area = $_COOKIE['ADI_assn_area'];
else											$area = "Show All";

if (isset($_POST['sort'])) 						$sort = $_POST['sort'];
elseif (isset($_SESSION['sn_assn_sort']))		$sort = $_SESSION['sn_assn_sort'];
elseif (isset($_COOKIE['ADI_assn_sort_type'])) 	$sort = $_COOKIE['ADI_assn_sort_type'];
else 											$sort = "Association Name";

if (isset($_POST['direction']))					$direction = $_POST['direction'];
elseif (isset($_SESSION['sn_assn_dir']))		$direction = $_SESSION['sn_assn_dir'];
elseif (isset($_COOKIE['ADI_assn_sort_dir']))	$direction = $_COOKIE['ADI_assn_sort_dir'];
else											$direction = "Ascending";

if (isset($_POST['searchFor']))					$searchFor = $_POST['searchFor'];
elseif (isset($_SESSION['sn_assn_s2']))			$searchFor = $_SESSION['sn_assn_s2'];
else 											$searchFor = '';

// Update Session for this page load.
$_SESSION['sn_assn_f1'] 				= $area;
$_SESSION['sn_assn_sort'] 				= $sort;
$_SESSION['sn_assn_dir'] 				= $direction;
$_SESSION['sn_assn_s2'] 				= $searchFor;

$aryArea = array("All States", "My State");	

$arySort = array();
	$arySort["Association Name"] 		= "ca_alias ASC, ca_name ASC";
	$arySort["Management Name"]			= "cam_alias ASC, cam_name ASC, ca_name ASC";

$arySearch 	= array('Name');

if ($action == '') {
	// Get total number of records in set.
	$sql = 'SELECT COUNT(ca7.ca_id) AS RecCount FROM ca7 LEFT JOIN ca1 on ca7.ca_id = ca1.ca_id ';
	
	$where = 'WHERE ca7.ca_ins_agent_user_id = ' . $un;
	
	if ($area != "Show All") {
		if ($area == "My State") {
			$where = addWhere("ca_state = '" . $uState . "'", $where);
		} else {
			$where = addWhere("ca_state = '" . $area . "'", $where);			
		}
	}

	$sch = CleanText($searchFor);

	if ($sch > '') {
		if ($searchType == 'Name') $where = addWhere('(ca_name LIKE "%' . $sch . '%" OR ca_alias LIKE "%' . $sch . '%")', $where);
	}

	$sql .= $where;	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve record count.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;" 
		. mysqli_error($conn) . '<br>' . $sql;
	} else {
		// Get the data.
		$rec = mysqli_fetch_row($qry);
		$totalrecs = $rec[0];
	}

	// Update Cookie
	if ($saveCookie == 'Y') {
		setcookie("ADI_assn_sort_type", $sort, 	  	time()+500000);
		setcookie("ADI_assn_sort_dir",  $direction, time()+500000);
		setcookie("ADI_assn_area", 	 	$area, 	  	time()+500000);
	}
	
} elseif ($action == "cancel") {
	unset($_SESSION['sn_assn_f1']);
	unset($_SESSION['sn_assn_sort']);
	unset($_SESSION['sn_assn_dir']);
	unset($_SESSION['sn_assn_s2']);
		
	$lnk = PagePop();
	$action = "goto";
		
} elseif ($action == "selected") {
	$_SESSION['sn_assn'] = $selectedCA;
	$lnk = 'adiCA7.php';
	$action = "goto";		
	
} else {
	$err = "Unexpected action '" . $action . "'.  Please contact Tech Support.";
}

$camname = HTMLPrep($cam_name);
$assnname = HTMLPrep($ca_name);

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



<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta http-equiv="Expires" content="0">
<meta http-equiv="Cache-control" content="no-cache">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">

<title>Agent Associations</title>

<script src="adiInclude.js"></script>

<script type="text/javascript">
<!--hide

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function Cancelled()
{
	document.getElementById("action").value = "cancel";
	document.adiAgentCAs.submit();
}

function ChangedOther()
{
	document.adiAgentCAs.submit(); 
}

function ChangedSearchFor()
{
	var txt = document.getElementById("searchFor").value;
	txt = txt.replace('"','');
	document.getElementById("searchFor").value = txt;
	if (txt > '') document.adiAgentCAs.submit();
}

function ClearSearch()
{
	var old = document.getElementById('searchFor').value;
	if (old > '') {
		document.getElementById('searchFor').value=''; 
		document.adiAgentCAs.submit();
	}
}

function PrintAllCAs()
{
	alert("This option is not yet available.");
}

function Refresh()
{
	document.getElementById("action").value = "";
	window.adiAgentCAs.submit();
}

function RestoreDefaults()
{
	document.getElementById('area').value = "<?php 
	if (isset($_COOKIE['ADI_assn_area']))			echo $_COOKIE['ADI_assn_area'];
	else 											echo "(All)"; ?>";
	
	document.getElementById('sort').value = "<?php 
	if (isset($_COOKIE['ADI_assn_sort_type'])) 	echo $_COOKIE['ADI_assn_sort_type'];
	else	 										echo "Name"; ?>";
	
	document.getElementById('direction').value = "<?php
	if (isset($_COOKIE['ADI_assn_sort_dir']))		echo $_COOKIE['ADI_assn_sort_dir'];
	else											echo "Ascending"; ?>";
	
	document.getElementById('searchType').value 	= "Name";
	document.getElementById('searchFor').value 		= '';
	
	document.adiAgentCAs.submit();
}

function SaveSettings()
{
	document.getElementById("saveCookie").value = "Y";
	document.adiAgentCAs.submit();
}

function SelectedAssn(ca)
{
	document.getElementById("selectedCA").value = ca;
	document.getElementById("action").value = "selected";
	document.adiAgentCAs.submit();	
}

//-->
</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
</style>

</head>
<body>
<div class="container">
<form name="adiAgentCAs" action="adiAgentCAs.php" method="post">

<?php 
	PageHeader("Assigned Associations");
	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: window.location.replace(' 
			. "'adiMain.php'" .	')">Main Menu</a>';
		die($err);
	} 
?>

<a id="top"></a>
<input type="hidden" name="saveCookie" 	id="saveCookie" value="<?php echo $saveCookie;?>" />
<input type="hidden" name="action" 		id="action" 	value="<?php echo $action;?>" />
<input type="hidden" name="selectedCA"	id="selectedCA"	value="<?php echo $selectedCA;?>" />

<p>Your associations are assigned to you by management.  If an association you are expecting is not listed here, contact management for assistance.</p>

<table id="settings" style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
    <tr style="vertical-align:top"><td>
    <table>
        <tr>
            <td style="height:25px">Limit by State</td>
            <td colspan="2">
                <select name="area" id="area" onchange="javascript: ChangedOther()" >
                    <option value="Show All"<?php if ($area == "Show All") echo ' selected';?>>Show All</option>
                    <?php StatesList2($area); ?>
                </select>
            </td>
        </tr>
        <tr>
            <td style="height:25px">Sort By</td>
            <td>
                <select name="sort" id="sort" onchange="javascript: ChangedOther()" >
                <?php OptionsFromArray3($arySort, $sort); ?>
                </select>&nbsp;&nbsp;
            </td>
            <td>
                <select name="direction" id="direction" onchange="javascript: ChangedOther()" >
                    <option value="Ascending"<?php if ($direction == "Ascending") echo ' selected="selected"';?>>Ascd</option>
                    <option value="Descending"<?php if ($direction == "Descending") echo ' selected="selected"';?>>Desc</option>
                </select>
            </td>
        </tr>
        <tr>
            <td style="height:25px">
            	Search for any part of the&nbsp;&nbsp;<br>
              	&nbsp;&nbsp;Asssociation Name
            </td>
            <td>
                <input type="text" name="searchFor" id="searchFor" size="25" value="<?php echo $searchFor; ?>" onchange="ChangedSearchFor()" />&nbsp;&nbsp;
            </td>
            <td>
                <a href="#" onclick="javascript: ClearSearch()">Clear Search</a>
            </td>
        </tr>
    </table>
    </td>
    <td style="text-align:right">
        <table style="float:right">
            <tr><td style="text-align:left"><a href="javascript: Cancelled()">Back</a></td></tr>
            <tr><td style="text-align:left"><a href="javascript: Refresh()">Refresh List</a></td></tr>
            <tr><td style="text-align:left"><a href="#" onclick="javascript: RestoreDefaults()">Restore Defaults</a></td></tr>
            <tr><td style="text-align:left"><a href="#" onclick="javascript: SaveSettings()">Save These Settings</a></td></tr>
        </table>
    </td>
    </tr>
</table>

<?php
if ($totalrecs == 0) { ?>
	<p align="center">There are no associations matching your selections.</p>
<?php
} else {	?>

<table style="border-style:none; border-spacing:0px; padding:0px; margin-top:24px; margin-bottom:10px">
	<tr style="padding-bottom:5px">
		<td>&nbsp;</td>
        <td style="padding-left:12px"><b><u>Association Name</u></b></td>
        <td style="padding-left:24px"><b><u>City</u></b></td>
   	  	<td style="padding-left:24px"><b><u>Management</u></b></td>
        <td style="padding-left:10px">&nbsp;</td>
    </tr>
<?php    
    $conn = ConnectDB();
    
    $sql = 'SELECT ca1.ca_id, ca1.ca_name, ca1.ca_alias, ca1.ca_city, ca1.ca_state, cam.cam_alias, cam.cam_name '
	    .  'FROM ca1 '
		.  'INNER JOIN ca7 ON ca1.ca_id = ca7.ca_id '
		.  'INNER JOIN cam ON ca1.ca_cam = cam.cam_id ';
	$sql .= $where;	
	
	$str = " ORDER BY " . $arySort[$sort];
    if ($direction == "Ascending") $str = str_replace(" DESC", " ASC", $str);
    else $str = str_replace(" ASC", " DESC", $str);
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = mysqli_error($conn);
		$txt = "Could not retrieve association list.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;" 
		. $txt . '<br>' . $sql;
		die($txt);
	} else {
		// Get the data.
		while ($row = mysqli_fetch_assoc($qry)) {
			extract($row); ?>

	<tr>
		<td><a href="javascript: SelectedAssn(<?php echo $ca_id;?>)">edit</a>&nbsp;</td>
        <td style="padding-left:12px"><?php if ($ca_alias > '') echo $ca_alias; else echo $ca_name;?></td>
    	<td style="padding-left:24px"><?php echo $ca_city . ", " . $ca_state;?></td>
        <td style="padding-left:24px"><?php if ($cam_alias > '') echo $cam_alias; else echo $cam_name;?>&nbsp;</td>
        <td style="padding-left:12px"><a href="javascript: PrintIt(<?php echo $ca_id;?>)">print</a></td>
    </tr>
    
<?php	}
	}
}
?>
</table>

<table id="reports" style="width: 99%">
	<tr><td style="height:10px"></td></tr>
    <tr>
      <td style="text-align:center"><a href="javascript: PrintAllCAs()">Print reports for ALL of my associations.</a></td></tr>
</table>

<script type="text/javascript">
		
	if (document.getElementById("saveCookie").value == 'Y') {
		document.getElementById("saveCookie").value = 'N';
		alert ("Updated cookie has been sent.  (You must have cookies enabled for it to take effect.)");
	}
	
	var recs = <?php echo $totalrecs;?>;
//	if (recs == 0) document.getElementById("reports").style.display = "none";
	document.getElementById("reports").style.display = "none";
	
	var actn 	= "<?php echo $action;?>";
	if (actn == "goto") {
		alert("That option is not yet available.");
		document.getElementById("action").value = '';
		document.adiAgentCAs.submit();
	}
	
	
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
