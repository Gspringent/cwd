<?php
include_once("adiInclude.php");
include_once("eUnifyInclude.php");
SessionSet(false, "adiHomeList");

/*
	2024-09-13 - Added link and include for eUnify updates.
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))	die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("HomeList: Restricted access.");

// Reset home_id var.  This is reloaded if another homes is selected.
$_SESSION['sn_home'] = 0;
unset($_SESSION['sn_homes_addr']);

// Navigation
PagePut("adiHomeList.php");

// Get session vars.
$ut 		= $_SESSION['sn_user_type'];
$un			= $_SESSION['sn_user_id'];
$uZip 		= $_SESSION['sn_user_zip'];
$uState		= $_SESSION['sn_user_state'];

// Public Users, Insurance Agents and Inspectors should never be on this page.
if ($ut == "Public User" || $ut == "Insurance Agent" || $ut == "Inspector") {
	die("Unauthorized access.  Please contact Tech Support.");
}

$err = '';
$msg = '';
$start 		= 0;
$totalrecs 	= 0;
$maxacct 	= 0;
$maxhouse 	= 0;
$maxunit 	= 0;
$assn 		= 0;
$assnname 	= '';
$cam 		= 0;
$camname 	= '';
$clientsID	= '';
$sql 		= '';
$lnk		= '';
$cam_states_serviced = '';
$cam_software_acctng = '';
$action = NullPost('action');

$conn = ConnectDB();

// If this page is called by a detail page, load the variables based upon the data in the session.
if (isset($_POST['firstpass'])) 				$firstpass  = "N";
else 											$firstpass = "Y";

if ($_SESSION['sn_user_cam'] > 0)				$cam = $_SESSION['sn_user_cam'];
elseif (isset($_SESSION['sn_assn_cam']) && $_SESSION['sn_assn_cam'] > 0)		
												$cam = $_SESSION['sn_assn_cam'];
elseif (isset($_SESSION['sn_client'])) 			$cam = $_SESSION['sn_client'];
else 											$cam = 0;

if (isset($_SESSION['sn_assn'])) 				$assn = $_SESSION['sn_assn'];
else 											$assn = 0;

if ($cam > 0)									$filterCAM = $cam;
elseif (isset($_POST['filterCAM']))				$filterCAM = $_POST['filterCAM'];
elseif (isset($_SESSION['sn_homes_cam']))		$filterCAM = $_SESSION['sn_homes_cam'];
else											$filterCAM = -1;  	
// -1 forces selection of CAM before first list.
																	
if ($assn > 0)									$filterCA = $assn;
elseif (isset($_POST['filterCA']))				$filterCA = $_POST['filterCA'];
elseif (isset($_SESSION['sn_homes_assn']))		$filterCA = $_SESSION['sn_homes_assn'];
else											$filterCA = -1;
// -1 forces selection of CA before first list.

if (isset($_GET['filter']))						$filter = $_GET['filter'];
elseif (isset($_POST['filter']))				$filter = $_POST['filter'];
elseif (isset($_SESSION['sn_homes_f0']))		$filter = $_SESSION['sn_homes_f0'];
elseif (isset($_COOKIE['ADI_homes_filter']))	$filter = $_COOKIE['ADI_homes_filter'];
else 											$filter = "Active";

if (isset($_POST['filterArea']))				$filterArea = $_POST['filterArea'];
elseif (isset($_SESSION['sn_homes_area']))		$filterArea = $_SESSION['sn_homes_area'];
elseif (isset($_COOKIE['ADI_homes_area']))		$filterArea = $_COOKIE['ADI_homes_area'];
else 											$filterArea = "";

if (isset($_POST['filterType']))				$filterType = $_POST['filterType'];
elseif (isset($_SESSION['sn_homes_f1']))		$filterType = $_SESSION['sn_homes_f1'];
else 											$filterType = 0;	

if (isset($_POST['filterUse']))					$filterUse = $_POST['filterUse'];
elseif (isset($_SESSION['sn_homes_f2']))		$filterUse = $_SESSION['sn_homes_f2'];
else 											$filterUse = 0;	

if (isset($_POST['filterOther']))				$filterOther = $_POST['filterOther'];
elseif (isset($_SESSION['sn_homes_f3']))		$filterOther = $_SESSION['sn_homes_f3'];
else 											$filterOther = "Declarant Owned";	

if (isset($_POST['sort'])) 						$sort = $_POST['sort'];
elseif (isset($_SESSION['sn_homes_sort']))		$sort = $_SESSION['sn_homes_sort'];
elseif (isset($_COOKIE['ADI_homes_sort_type'])) $sort = $_COOKIE['ADI_homes_sort_type'];
else 											$sort = "Street/House/Unit";

if (isset($_POST['direction']))					$direction = $_POST['direction'];
elseif (isset($_SESSION['sn_homes_dir']))		$direction = $_SESSION['sn_homes_dir'];
elseif (isset($_COOKIE['ADI_homes_sort_dir']))	$direction = $_COOKIE['ADI_homes_sort_dir'];
else											$direction = "Ascending";

if (isset($_POST['searchType']))				$searchType = $_POST['searchType'];
elseif (isset($_SESSION['sn_homes_s1']))		$searchType = $_SESSION['sn_homes_s1'];
else 											$searchType = 'Address';

if (isset($_POST['searchFor']))					$searchFor = $_POST['searchFor'];
elseif (isset($_SESSION['sn_homes_s2']))		$searchFor = $_SESSION['sn_homes_s2'];
else 											$searchFor = '';

if (isset($_POST['limit']))						$limit = $_POST['limit'];
elseif (isset($_GET['limit']))					$limit = $_GET['limit'];
elseif (isset($_COOKIE['ADI_homes_limit']))		$limit = $_COOKIE['ADI_homes_limit'];
else											$limit = 100;

if (isset($_POST['page'])) 						$page = $_POST['page'];
elseif (isset($_SESSION['sn_homes_page'])) 		$page = $_SESSION['sn_homes_page'];
else											$page = 1;

if (isset($_POST['saveCookie']))				$saveCookie = $_POST['saveCookie'];
else											$saveCookie = 'N';

if (isset($_POST['CAMSort']))					$CAMSort = 'Y';
else											$CAMSort = 'N';

$aryFilter = array("All", "Active", "Blocked", "Not Blocked", "Inactive", "Types", "Use", "Other");

$aryUse = array();
	$aryUse[1] 						= "Primary Residence";
	$aryUse[2] 						= "Second Home";
	$aryUse[3] 						= "Rental";
	$aryUse[4] 						= "Vacant";
	$aryUse[99] 					= "Other";
	
$aryType = array();
	$aryType[1]						= "Residence";
	$aryType[2] 					= "Commercial";
	$aryType[3] 					= "Industrial";
	$aryType[4] 					= "Retail";
	$aryType[5] 					= "Boat Dock/Slip";
	$aryType[6] 					= "Storage Locker";
	$aryType[7] 					= "Parking Space";
	$aryType[8] 					= "Garage Space";
	$aryType[9] 					= "Vacant Lot";
	$aryType[99] 					= "Other";

$aryOther = array();
	$aryOther["Declarant Owned"] 	= "home_declarant";
	$aryOther["Bank REO"]			= "home_reo";
	$aryOther["Affordable Housing"] = "home_affordable";
	$aryOther["Rent Stabilized"] 	= "home_stabilized";
	$aryOther["Assn. Lien"]			= "home_lien";
	$aryOther["Assn. Foreclosure"]	= "home_foreclosure";

switch ($filter) {
	case "All":			$title = "All Homes"; 			break;
	case "Active":		$title = "Active Homes";		break;
	case "Inactive":	$title = "Inactive Homes";		break;
	case "Blocked":		$title = "Blocked Homes";		break;
	case "Not Blocked":	$title = "Homes Not Blocked";	break;
	case "Types":
		switch ($filterType) {
			case 2:		$title = "Commercial Units";			break;
			case 3:		$title = "Industrial Units";			break;
			case 4:		$title = "Retail Units";				break;
			case 5:		$title = "Boat Docks/Slips";			break;
			case 99:	$title = "Other Types";					break;
			default:	$title = $aryType[$filterType] . "s";	break;
		}
		break;
		
	case "Use":
		switch ($filterUse) {
			case 3:			$title = "Rental Homes/Units";			break;
			case 4:			$title = "Vacant Homes";				break;
			case 99:		$title = "Other Uses";					break;
			default:		$title = $aryUse[$filterUse] . "s";		break;
		}
		break;
		
	case "Other":
		switch ($filterOther) {
			case "Declarant Owned":		$title = "Declarant Homes";			break;
			case "Bank REO":			$title = "Bank-Owned Homes";		break;
			case "Affordable Housing":	$title = "Affordable Housing";		break;
			case "Rent Stabilized":		$title = "Rent Stabilized Homes";	break;
			case "Assn. Lien":			$title = "Association Liens";		break;
			case "Assn. Foreclosure":	$title = "Association Foreclosures";break;
			default:					$title = "Homes";					break;
		}
		break;
		
	default:			$title = "Homes";				break;
}

$aryArea = array();
	$aryArea[""]					= "(All)";

$arySort = array();
	$arySort["Street/House/Unit"]	= "home_street ASC, LPAD(home_house,16,' ') ASC, LPAD(home_unit,16,' ') ASC";
	$arySort["Unit/Street/House"] 	= "LPAD(home_unit,16,' ') ASC, home_street ASC, LPAD(home_house,16,' ') ASC";
	$arySort["House/Unit/Street"]  	= "LPAD(home_house,16,' ') ASC, LPAD(home_unit,16,' ') ASC, home_street ASC";
	$arySort["Association"] 		= "assnname ASC, home_street ASC, LPAD(home_house,16,' ') ASC, "
										. "LPAD(home_unit,16,' ') ASC";
	$arySort["Owner Last Name"]		= "home_owner_last ASC, home_owner_first ASC, home_acct, assnname ASC";
	$arySort["Account Number"]		= "LPAD(home_acct,16,' ') ASC, home_owner_last ASC";
	$arySort["Payment Amount"]		= "home_asmt_pmt ASC, home_street ASC, LPAD(home_house,16,' ') ASC, LPAD(home_unit,16,' ') ASC";

$aryDir	= array("Ascending", "Descending");

$arySearch = array();
	$arySearch["Account Number"]	= "home_acct";
	$arySearch["Address"]			= "home_house";
	$arySearch["Street Number"]		= "home_house";
	$arySearch["Street Name"]		= "home_street";
	$arySearch["Unit"]				= "home_unit";
	$arySearch["Last Name"]			= "home_owner_last";
	$arySearch["Record ID"]			= "home_id";

$aryLimit = array(25, 50, 100, 500, 1000);
$aryPages = array();	// completed below

// Save session vars
$_SESSION['sn_homes_cam']	= $filterCAM;	
$_SESSION['sn_homes_assn'] 	= $filterCA;
$_SESSION['sn_homes_f0'] 	= $filter;
$_SESSION['sn_homes_area']	= $filterArea;
$_SESSION['sn_homes_f1'] 	= $filterType;
$_SESSION['sn_homes_f2'] 	= $filterUse;
$_SESSION['sn_homes_f3'] 	= $filterOther;
$_SESSION['sn_homes_sort'] 	= $sort;
$_SESSION['sn_homes_dir']	= $direction;
$_SESSION['sn_homes_s1'] 	= $searchType;
$_SESSION['sn_homes_s2']	= $searchFor;

// Get CAM info, if selected.
if ($err == "" && $action == '' && $filterCAM > 0) {
	$sql = "SELECT cam_alias AS camname, cam_code, cam_states_serviced, cam_software_acctng "
		.	"FROM cam WHERE cam_id = " . $filterCAM;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when retrieving CAM info:<br>&nbsp;&nbsp;" . mysqli_error($conn);
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		
		$s = explode(",", $cam_states_serviced);
		if (count($s) > 1) {
			foreach ($s as $v) {
				$aryArea[$v] = $v;
			}
		}
	}
}

// Get CA info, if selected.
if ($filterCA > 0 && $err == '') {
	$sql = "SELECT ca_name AS assnname, ca_active, ca_clients_id FROM ca1 WHERE ca_id = " . $filterCA;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when retrieving CA info:<br>&nbsp;&nbsp;" . mysqli_error($conn);
	} else {
		$row = mysqli_fetch_row($qry);
		$assnname = ReadPrep($row[0]);
		$isActive = $row[1];
		$clientsID = $row[2];
		mysqli_free_result($qry);
	}
}

if ($action == "eUnify") {
	if (!CheckHomes($filterCA, $clientsID)) {
		$msg .= "eUnify update failed.";
	} else {
		$msg .= "The update was successful.";
	}
	$action = '';
}

if ($err == '' && $action == '') {
	// Get total number of records in set.
	$sql = 'SELECT COUNT(home_id) as RecCount, MAX(LENGTH(home_acct)) AS maxacct, '
		. 	'MAX(LENGTH(home_house)) AS maxhouse, MAX(LENGTH(home_unit)) as maxunit '
		.	'FROM homes '
		.   'INNER JOIN ca1 ON homes.home_ca = ca1.ca_id '
		.	'INNER JOIN cam ON homes.home_cam = cam.cam_id';
	
	$where = '';

	// if search, change "Select" to "All"
	if ($searchFor > '') {
		if ($filterCA == -1) $filterCA = 0;
		if ($filterCAM == -1) $filterCAM = 0;
	}
	
// Force for all queries.
	// ca & cam
	if ($assn > 0) $filterCA = $assn;
	if ($cam > 0) $filterCAM = $cam;

	if ($filterCA > 0) {
		$where = addWhere("home_ca = " . $filterCA, $where);
//	} elseif ($filterCA == -1) {
//		$where = addWhere("1 = 2", $where);
	} elseif ($filterCAM > 0) {
		$where = addWhere("home_cam = " . $filterCAM, $where);
	} elseif ($filterCAM == -1) {
		$where = addWhere("1 = 2", $where);
	}
	
	// user type 
	if ($ut == "Manager") 	$where = addWhere('(ca_manager = 0 OR ca_manager = ' 
		. $un . " OR ca_assistant = " . $un . " OR ca_assistant2 = " . $un . ")", $where);
	if ($ut == "Assistant") $where = addWhere('(ca_assistant = 0 OR ca_assistant = ' 
		. $un . " OR ca_assistant2 = " . $un . ")", $where);
	if ($ut == "Inspector") $where = addWhere('(ca_inspector = 0 OR ca_inspector = ' 
		. $un . ")", $where);
	
	// if search, include only the search parameter
	$searchFor = CleanText($searchFor);
	$searchFor = trim($searchFor);
	
	if ($searchFor > '') {
		if ($searchType == "Record ID") {
			$where = addWhere("home_id = '" . $searchFor . "'", $where);
		} elseif ($searchType == "Address") {
			$searchFor = str_replace("#", '', $searchFor);
			$h = '';
			$s = '';
			$u = '';
			$a = explode(' ', $searchFor);

			if (is_numeric($a[0])) {
				$h = $a[0];
				unset($a[0]);
				$b = array();
				foreach($a as $i) { $b[] = $i; }
				$a = $b;
			}

			if (count($a) > 1) {
				$i = count($a) - 1;
				if (is_numeric($a[$i])) {
					$u = $a[$i];
					unset($a[$i]);
					$b = array();
					foreach($a as $i) { $b[] = $i; }
					$a = $b;
				}
			}

			foreach($a as $i) {	$s .= ' ' . $i; }
			$s = trim($s);

			if ($h > '') $where = addWhere('home_house LIKE "%' . $h . '%"', $where);
			if ($s > '') $where = addWhere('home_street LIKE "%' . $s . '%"', $where);
			if ($u > '') $where = addWhere('home_unit LIKE "%' . $u . '%"', $where);
			
		} else {
			$where = addWhere($arySearch[$searchType] 
			. ' LIKE "%' . $searchFor . '%"', $where);
		}
	
	} else {					
		// add other filters
		
		if ($filter != 'All') {
			$txt = '';
			if ($filter == "Active") {
				$txt = 'home_active = "Y"';
			} elseif ($filter == "Inactive") {
				$txt = 'home_active = "N"';
			} elseif ($filter == "Blocked") {
				$txt = 'home_blocked = "Y" AND home_active = "Y"';
			} elseif ($filter == "Not Blocked") {
				$txt = 'home_blocked = "N" AND home_active = "Y"';
			} else {
				switch ($filter) {
					case "Types":
						$txt = "home_type = " . $filterType;
						break;
					case "Use":
						$txt = "home_use = " . $filterUse;
						break;
					case "Other":	 								
						$txt = $aryOther[$filterOther] . " = 'Y' AND home_active = 'Y'";
						break;
				}
			}
			$where = addWhere($txt, $where);
		} // end of filter != "All 
		
		if ($filterArea > "") {
			$where = addWhere("home_state = '" . $filterArea . "'", $where);
		}		
	} // end of search test

	$sql .= $where;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve record count.  Please try again later.<br>" 
		. "Error: " . mysqli_error($conn) . '<br>SQL was: ' . $sql;
	} else {
		// Get the data.
		$row = mysqli_fetch_row($qry);
		$totalrecs	= $row[0];
		$maxacct 	= $row[1];
		$maxhouse 	= $row[2];
		$maxunit 	= $row[3];
	}
}
	
if ($err == '' && $action > '') {
	if ($action == "cancel") {
		$_SESSION['sn_home'] = 0;
		unset($_SESSION['sn_homes_cam']);
		unset($_SESSION['sn_homes_assn']);
		unset($_SESSION['sn_homes_addr']);
		unset($_SESSION['sn_homes_area']);
		unset($_SESSION['sn_homes_f0']);
		unset($_SESSION['sn_homes_f1']);
		unset($_SESSION['sn_homes_f2']);
		unset($_SESSION['sn_homes_f3']);
		unset($_SESSION['sn_homes_sort']);
		unset($_SESSION['sn_homes_dir']);
		unset($_SESSION['sn_homes_s1']);
		unset($_SESSION['sn_homes_s2']);
		unset($_SESSION['sn_homes_s3']);
		unset($_SESSION['sn_homes_limit']);
		unset($_SESSION['sn_homes_page']);
		$lnk = PagePop();
		$action = "goto";

	} elseif ($action == "newhome") {
		$lnk = "adiHomeInfo.php?new=Y&cam=" . $filterCAM . "&assn=" . $filterCA;
		$action = "goto";
	
	} elseif ($action == "home") {
		$lnk = "adiMain.php";
		$action = "goto";
		
	} elseif (NullPost('selectedHome', 0) > 0) {
		// show selected home's details.
		$_SESSION['sn_home'] = $_POST['selectedHome'];
		$sql = "SELECT home_house, home_street, home_unit, home_city, home_state "
			.  "FROM homes WHERE home_id = " . $_SESSION['sn_home'];
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Could not retrieve info for selected home:<br>Error: "
				. mysqli_error($conn) . '<br>SQL: ' . $sql;
				
		} elseif (mysqli_num_rows($qry) == 0) {
			$err = "No home on file with ID " . $_SESSION['sn_home'] . ".";
			mysqli_free_result($qry);
			
		} else {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
			mysqli_free_result($qry);
			$addr = trim ($home_house . ' ' . $home_street);
			if ($home_unit > '') $addr .= " # " . $home_unit;
			$addr .= ", " . $home_city . ", " . $home_state;
			$_SESSION['sn_homes_addr'] = $addr;

			if ($action == 'selected') {
				$lnk = "adiHomeInfo.php";
				$action = "goto";
			} elseif ($action == 'orders') {
				$lnk = "adiOrderList.php?fltr=All";
				$action = "goto";
			}
		}
	}
} // end of no errors and action > ''

if ($err == '' && $action == '') {
// Update Cookie
	if ($saveCookie == 'Y') {
		setcookie("ADI_homes_filter", 		$filter, 	time()+500000);
		setcookie("ADI_homes_sort_type", 	$sort, 		time()+500000);
		setcookie("ADI_homes_sort_dir", 	$direction, time()+500000);
		setcookie("ADI_homes_limit",		$limit,		time()+500000);
	}

	// Get number of pages based on limit (limit is number per page.)
	$pages = intval($totalrecs / $limit) + 1;
	if ($pages > 1 && ($pages * $limit == $totalrecs)) $pages--;
	
	// if more than 100 pages, increase recs/page to get < 100 up to a
	// 	max per page is 1000. If over that, go more than 100 pages.
	// limit must be 1000, 500, 100, 50 or 25)
	if ($pages > 100) {
		// tst is number per page to get 100 pages
		$tst = $totalrecs / 100;
		if ($tst > 500) 	$limit = 1000;
		elseif ($tst > 100) $limit = 500;
		elseif ($tst > 50)	$limit = 100;

		$pages = intval($totalrecs / $limit) + 1;
		if ($pages > 1 && ($pages * $limit == $totalrecs)) $pages--;
	}
	
	// adjust starting page for nav button click.
	if (isset($_POST['cmdFirstTop']) || isset($_POST['cmdFirstBottom'])) 	$page = 1;
	if (isset($_POST['cmdLastTop'])  || isset($_POST['cmdLastBottom'])) 	$page = $pages;
	if (isset($_POST['cmdNextTop'])  || isset($_POST['cmdNextBottom'])) 	$page = $page + 1;
	if (isset($_POST['cmdPrevTop'])  || isset($_POST['cmdPrevBottom']))		$page = $page - 1;
	if ($page < 1) $page = 1;
	if ($page > $pages) $page = $pages;
		
	// Set new start value.
	$start = ($page - 1) * $limit;
	
	// Load pages array.	
	$aryPages = array();
	for ($x = 0; $x < $pages; $x++) {
		$aryPages[] = $x + 1;
	}
	
	$_SESSION['sn_homes_page'] 	= $page;
	$_SESSION['sn_homes_limit'] = $limit;

} // end of no errors


$camname = HTMLPrep($camname);
$assnname = HTMLPrep($assnname);

mysqli_close($conn);

$canedit = $_SESSION['sn_can_edit'];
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
 <style>
    a {
        color: #a00000 !important; /* Use !important to override Bootstrap */
    }
 </style>

<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Cache-control" content="no-cache">

<title>Homes</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">
<!--hide

actn = "<?php echo $action;?>";
lnk  = "<?php echo $lnk;?>";
//alert(lnk + " - " + "<php echo print_r($_SESSION['sn_pages'], true);?>");

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

var msg = "<?php echo $msg;?>";
if (msg > '') alert(msg);

function Blocked()
{
	document.getElementById('filter').value = "Blocked";
	SubmitIt('');
}

function Deactivated()
{
	document.getElementById('filter').value = "Inactive";
	SubmitIt('');
}

function ChangedCAM()
{
	if (document.getElementById('filterCA').value > 0) {
		if (!(SelectItemThere(document.adiHomeList['filterCA'], -1))) {
			SelectItemAdd(document.adiHomeList['filterCA'], "Select", -1);
		}
		document.getElementById("filterCA").value = -1;
	}
	ChangedOther();
}

function ChangedFilter()
{
	var multistate = <?php if(strlen($cam_states_serviced) > 2) echo 'true'; else echo 'false';?>;
	var filter = document.getElementById("filter").value;
	
	document.getElementById("f0").style.display = "none";
	document.getElementById("f1").style.display = "none";
	document.getElementById("f2").style.display = "none";
	document.getElementById("f3").style.display = "none";

	if (filter == 'Types') 		document.getElementById("f1").style.display = "";
	else if (filter == 'Use') 	document.getElementById("f2").style.display = "";
	else if (filter == 'Other')	document.getElementById("f3").style.display = "";
	else if (multistate) document.getElementById("f0").style.display = "";
	
	if (document.getElementById("filterCA").value > 0) {
		document.getElementById("f0").style.display = "none";
	}
	if (document.getElementById("f0").style.display == "none") {
		document.getElementById("filterArea").value = "";
	}
		
	SubmitIt('');
}

function ChangedOther()
{
	document.getElementById("page").value = 1;
	SubmitIt('');
}

function ChangedSearchFor()
{
	var txt = document.getElementById("searchFor").value;
	txt = txt.replace('"','');
	
	if (txt > '') {
		document.getElementById("searchFor").value = txt;
		document.getElementById("page").value = 1;
		
		if (document.getElementById('filterCA').value == -1) 	
			document.getElementById('filterCA').value = 0;
			
		if (document.getElementById('filterCAM').value == -1)	
			document.getElementById('filterCAM').value = 0;
		
		SubmitIt('');
	}
}

function ChangedSearchType()
{
	var txt = document.getElementById("searchFor").value;
	if (txt > '') SubmitIt('');	
}

function ChangedSort()
{
	var srt = document.getElementById('sort').value;
	if (srt == "Payment Amount") document.getElementById('direction').value = "Descending";
	ChangedOther();
}

function ClearSearch()
{
	var old = document.getElementById('searchFor').value;
	if (old > '') {
		document.getElementById('searchFor').value='';
	}
	if (document.getElementById('filterCA').value == 0) {
		document.getElementById('filterCA').value = -1;
	}
	if (document.getElementById('filterCAM').value == 0) {
		document.getElementById('filterCAM').value = -1;
	}
		
	SubmitIt('');
}

function eUnify()
{
	var txt = "If you click OK:\n"
		+ "  Homes for this association in ResaleDocPro will be updated\n"
		+ "    from eUnify,\n"
		+ "  Homes in eUnify that are NOT in ResaleDocPro will be added.\n"
		+ "  ResaleDocPro homes no longer in eUnify will be deactivated.\n\n"
		+ "Click OK to continue or Cancel to abort.";
	if (confirm(txt)) {
		SubmitIt('eUnify');
	}
}

function RestoreDefaults()
{
	document.getElementById('sort').value = "<?php 
	if (isset($_COOKIE['ADI_homes_sort_type'])) 	echo $_COOKIE['ADI_homes_sort_type'];
	else	 										echo "Street/House/Unit"; ?>";
	
	document.getElementById('direction').value = "<?php
	if (isset($_COOKIE['ADI_homes_sort_dir']))		echo $_COOKIE['ADI_homes_sort_dir'];
	else											echo "Ascending"; ?>";
	
	document.getElementById('filter').value = "<?php 
	if (isset($_COOKIE['ADI_homes_filter']))		echo $_COOKIE['ADI_homes_filter'];
	else 											echo "All"; ?>";

//	document.getElementById('adminCAM').value		= "All"
	document.getElementById('searchType').value 	= "Address";
	document.getElementById('searchFor').value 		= '';
	document.getElementById('page').value			= 1;
	document.getElementById('limit').value			= 100;
	SubmitIt('');
}

function SaveSettings()
{
	document.getElementById("saveCookie").value = "Y";
	SubmitIt('');
}

function SelectedHome(type, id)
{
	document.getElementById("action").value = type;
	document.getElementById("selectedHome").value = id;
	SubmitIt(type);
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiHomeList);
	document.adiHomeList.submit();	
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<!--
<style type="text/css">

table.cmi
	
td
{ 
	font-family:Verdana, Geneva, sans-serif;
	font-size:12px;
	height:22px;
}
th 
{
	background-color:rgb(#a00000);
	border-color:rgb(#a00000);
	color:#FFF; 
	font-weight:bold;
	font-size:12px;
	height:24px;
	text-align:left
}
</style>
-->

</head>
<body>
<div class="container">
<form name="adiHomeList" action="adiHomeList.php" method="post">
	<div class="container">

<?php 
	PageHeader($title);
	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));		
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
		die($err);
	} 
?>

<a name="top"></a>
<input type="hidden" name="saveCookie" 	id="saveCookie" value="<?php echo $saveCookie;?>" />
<input type="hidden" name="action" 		id="action" 	value="<?php echo $action;?>" />
<input type="hidden" name="firstpass"	id="firstpass" 	value="<?php echo $firstpass;?>"  />
<input type="hidden" name="selectedHome" id="selectedHome" />

<table id="settings" style="width:99%">
	<tr>
		<td colspan="4" style="height:10px; text-align:right; font-size:80%; color:silver"><?php 
			$txt = '';
			if ($filterCAM > 0) $txt .= $filterCAM;
			if ($filterCA > 0) {
				if ($txt > '') $txt .= "/";
				$txt .= $filterCA;
				$txt .= "/" . $clientsID;
			}
			echo $txt; ?>
		</td>
	</tr>
	
    <tr style="vertical-align: top">
    	<td>
            <table><?php 
        if ($ut == "System Admin") {
			if ($cam > 0) { ?>	
				<tr>
                	<td colspan="4" class="bigblue" style="padding-bottom:3px">
                    	<b><?php echo $camname;?></b>
						<input type="hidden" name="filterCAM" id="filterCAM" 
							value="<?php echo $cam;?>" />
                    </td>
                </tr><?php
			} else { ?>
                <tr id="camRow">
                    <td style="height: 25px">Client</td>
                    <td colspan="3">
                        <select name="filterCAM" id="filterCAM" onchange="ChangedCAM()" >
                            <option value="-1"<?php 
                            	if ($filterCAM == -1) echo " selected";?>>Select</option>
                            <option value = "0"<?php 
                                if ($filterCAM == 0) echo " selected";?> >(All)</option>
        <?php           	$mySQL = "SELECT cam_id, cam_alias, "
								. "IF(cam_active = 'N', 'Inactive', 'Active')"
                                . " FROM cam ORDER BY cam_active DESC, cam_alias ASC";
                            OptionGroupsFromQuery($mySQL, 0, 1, $filterCAM, 2);	?>
                        </select>
                    </td>
                </tr><?php
            }
            	
		} else { ?>
				<tr>
                	<td colspan="4">
						<input type="hidden" id="filterCAM" name="filterCAM" value="<?php echo $cam;?>" />
                    </td>
                </tr><?php
		} 
		
		if ($assn > 0) { ?>
                <tr>
                    <td colspan="4" class="bigblue" style="padding-bottom:3px">
                        <b><?php echo $assnname;?></b>
                        <input type="hidden" id="filterCA" name="filterCA" value="<?php echo $assn;?>" />
                    </td>
                </tr><?php
		
		} else { ?>
                <tr id="assnRow">
                    <td style="height: 25px">Assn.</td>
                    <td colspan="3">
                        <select name="filterCA" id="filterCA" onchange="ChangedOther()"
                        	<?php if ($filterCAM == -1) echo ' disabled';?> ><?php
                    	if ($filterCAM < 0) { ?>
                    		<option value="-1" selected=>(Select client first.)</option><?php
                    	} else { ?>
                    		 <option value="-1"<?php 
                    		 	if ($filterCA == -1) echo ' selected';?>>Select</option>
                            <option value = "0" <?php if ($filterCA == 0) echo 'selected';?> >(All)</option>
                            <?php

		                    $mySQL = "SELECT ca_id, ca1.ca_alias, "
									. "IF(ca_active = 'N', 'Inactive', 'Active') "
		                    		. "FROM ca1 ";
		                            
							$listWhere = "";
							if ($filterCAM > 0) 
								$listWhere = addWhere("ca_cam = " . $filterCAM, $listWhere);
									
							if ($ut == "Manager") 
							 	$listWhere = addWhere('(ca_manager = 0 OR ca_manager = ' . $un 
									. " OR ca_assistant = " . $un 
									. " OR ca_assistant2 = " . $un . ")", $listWhere);
									
							if ($ut == "Assistant") 
								$listWhere = addWhere('(ca_assistant = 0 OR ca_assistant = ' 
									. $un . " OR ca_assistant2 = " . $un . ")", $listWhere);
				
							$mySQL .= $listWhere . " ORDER BY ca_active DESC, ca_alias ASC";
							OptionGroupsFromQuery($mySQL, 0, 1, $filterCA, 2);	
						} ?>
                        </select>
                    </td>
                </tr><?php	
    	} ?>
				<tr><td colspan="4" style="height: 5px"></td></tr>
				
                <tr>
                    <td style="height: 25px">Show</td>
                    <td>
                        <select name="filter" id="filter" onchange="javascript: ChangedFilter()" >
                        <?php OptionsFromArray($aryFilter, $filter); ?>
                        </select>&nbsp;
                    </td>
                    
                    <!-- Only 1 of the following 4 will be displayed. -->
                    
                    <td id="f0">State:&nbsp;
                        <select name="filterArea" id="filterArea" onchange="javascript: ChangedOther()" >
                        <?php OptionsFromArray2($aryArea, $filterArea);?>
                        </select>
                    </td>
                    <td id="f1">
                        <select name="filterType" id="filterType" onchange="javascript: ChangedOther()" >
                        <?php OptionsFromArray2($aryType, $filterType);?>
                        </select>
                    </td>
                    <td id="f2">
                        <select name="filterUse" id="filterUse" onchange="javascript: ChangedOther()" >
                        <?php OptionsFromArray2($aryUse, $filterUse);?>
                        </select>
                    </td>
                    <td id="f3">
                        <select name="filterOther" id="filterOther" onchange="javascript: ChangedOther()" >
                        <?php OptionsFromArray3($aryOther, $filterOther);?>
                        </select>
                    </td>
                </tr>
                
                <tr>
                    <td style="height: 25px">Sort</td>
                    <td>
                        <select name="sort" id="sort" onchange="javascript: ChangedSort()" >
                        <?php OptionsFromArray3($arySort, $sort); ?>
                        </select>&nbsp;&nbsp;
                    </td>
                    <td colspan="2">
                        <select name="direction" id="direction" onchange="javascript: ChangedOther()" >
                            <option value="Ascending"<?php 
                                if ($direction == "Ascending") echo ' selected="selected"';?>>Ascd</option>
                            <option value="Descending"<?php 
                                if ($direction == "Descending") echo ' selected="selected"';?>>Desc</option>
                        </select>
        <?php if ($filterCAM == 0) {	?>
                            &nbsp;&nbsp;Include CAM&nbsp;
                            <input type="checkbox" name="CAMSort" id="CAMSort" onclick="javascript: ChangedOther()" <?php if ($CAMSort == 'Y') echo 'checked="checked" ';?> />
        <?php }	?>                                
                    </td>
                </tr>
                
                <tr>
                    <td style="height: 25px">Search&nbsp;&nbsp;</td>
                    <td>
                        <select name="searchType" id="searchType" onchange="javascript: ChangedSearchType()" >
                        <?php OptionsFromArray3($arySearch, $searchType); ?>
                        </select>
                    </td>
                    <td>
                        <input type="text" name="searchFor" id="searchFor" size="20" value="<?php echo $searchFor; ?>" onchange="ChangedSearchFor()" />&nbsp;&nbsp;
                    </td>
                    <td>
                        <a href="#" onclick="javascript: ClearSearch()">Clear Search</a>
                    </td>                    
                </tr>
                <tr>
                	<td></td>
                	<td colspan="4" class="adiblue" style="font-size:80%; padding-bottom:5px">
                		Address search will not work if street number or unit entered has letters.
                	</td>
                </tr>
 
            </table>
        </td>
    
        <td style="float: right">
		    <table>
                <tr><td style="text-align: left"><a href="javascript: SubmitIt('cancel')">Back</a></td></tr>
                <tr><td style="text-align: left"><a href="javascript: SubmitIt('')">Refresh List</a></td></tr>
                <tr><td style="text-align: left"><a href="#" onclick="document.getElementById('saveCookie').value = 'Y'; SubmitIt('');">Save These Settings</a></td></tr>
                <tr><td style="text-align: left"><a href="#" onclick="javascript: RestoreDefaults()">Restore Defaults</a></td></tr>
                <tr id="newhome">
                    <td style="vertical-align: bottom; text-align: left">
                        <a href="#" onclick="javascript: SubmitIt('newhome')">Add New Home</a>
                    </td>
                </tr>
			<?php if ($filterCA > 0) { ?>
                <tr id="eUnify">
                    <td style="vertical-align: bottom; text-align: left">
                        <a href="#" onclick="javascript: eUnify()">Update from eUnify</a>
                    </td>
                </tr>
			<?php } ?>
                <tr><td style="text-align: left"><a href="#" onclick="javascript: SubmitIt('home')">Main Menu</a></td></tr>
            </table>
        </td>
    </tr>
</table>

		<table style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
    <tr>
        <td style="width: 25%; height: 25px">Recs/Page&nbsp;
            <select name="limit" id="limit" onchange="ChangedOther()" >
            <?php OptionsFromArray($aryLimit, $limit);?>
            </select>
            &nbsp;&nbsp;Page&nbsp;
            <select name="page" id="page" onchange="SubmitIt('')" ><?php
                OptionsFromArray($aryPages, $page); ?>
            </select>
        </td>
        
        <td style="width: 50%; text-align: center">
            <input type="text" size="2" readOnly onclick="Blocked()"
            	style="background-color:#FC9; border: 1px solid #666" />&nbsp;&nbsp;
            <span style="font-size: smaller">Home is blocked from public ordering.</span><?php
			
        if ($filter != "Active") { ?>
            &nbsp;&nbsp;
            <input type="text" size="2" readOnly onclick="Deactivated()"
            	style="background-color:#CCC; border: 1px solid #666" />
                &nbsp;&nbsp;<span style="font-size: smaller">Home is deactivated.</span><?php
        } ?>
        </td>
        <td class="adiblue" style="width:25%; font-size:85%; text-align:center"><?php 
        	if ($filterCA < 1 && ($ut == "System Admin" || $ut == "Client Admin")) {
        		echo 'Select an association to add a new home.';
        	} else {
        		echo '&nbsp;';
        	} ?>
        </td>
    </tr>
</table>

<table id="navTop" style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
	<tr>
        <td style="height: 36px; text-align: left">
	<?php	if ($totalrecs == 0) echo "(no records)";
            else {	?>
                Showing&nbsp;
        <?php	echo number_format($start + 1, 0);?>
                &nbsp;to&nbsp;
        <?php	$maxnum = $start + $limit;
                if($maxnum > $totalrecs) $maxnum = $totalrecs;
                echo number_format($maxnum,0);?>
                &nbsp;of&nbsp;
        <?php 	echo number_format($totalrecs,0);?>
                &nbsp;matches.
    <?php	}	?>
    	</td>
        <td style="text-align: right">
        	<input type="submit" name="cmdFirstTop" id="cmdFirstTop" value="|<" />&nbsp;
        	<input type="submit" name="cmdPrevTop" 	id="cmdPrevTop"  value="<" />&nbsp;
        	<input type="submit" name="cmdNextTop" 	id="cmdNextTop"  value=">" />&nbsp;
        	<input type="submit" name="cmdLastTop" 	id="cmdLastTop"  value=">|" />
        </td>
    </tr>
</table>

<?php
if ($totalrecs == 0) { ?><p align="center">There are no homes matching your selections.</p><?php
} else { ?>

    <table class="table table-striped" id="listTbl">
        <tr>
            <th>&nbsp;Details&nbsp;</th>
            
    <?php	if ($filterCAM < 1 && $ut == "System Admin") { ?>
    			<th>&nbsp;CAM&nbsp;</th><?php 
    		} 
            if ($filterCA < 1 && count($aryArea) > 1) { ?>
            	<th>&nbsp;State&nbsp;</th><?php
            }
    		if ($filterCA < 1) { ?>
    			<th>&nbsp;Association&nbsp;</th><?php
    		} ?>
            <th>&nbsp;Account #&nbsp;</th>
            <th>&nbsp;Owner(s)&nbsp;</th>
            <th>&nbsp;Home/Unit Address&nbsp;</th>
            
    <?php	if ($filterCAM > 0 && $filterCA > 0) { ?>
    		<th>&nbsp;City/State/Zip&nbsp;</th>
    		<th>&nbsp;County&nbsp;</th><?php 
    		}?> 
    		
    <?php 	if ($filterCA > 0) { ?><th>&nbsp;Home Type&nbsp;</th><?php }?>
            <th style="text-align:right; padding-right:20px">&nbsp;Payment</th>
            <th style="text-align:center">&nbsp;Orders&nbsp;</th>
        </tr>
<?php    
	$conn = ConnectDB(); 
	$sql = 'SELECT homes.home_id, homes.home_ca, homes.home_blocked, '
		 .	'homes.home_owner_first, homes.home_owner_last, '
		 . 	'homes.home_street, homes.home_house AS homehouse, homes.home_unit AS homeunit, '
		 .	'CONCAT(homes.home_city, ", ", homes.home_state, " ", homes.home_zip) AS homecsz, '
		 .	'homes.home_state AS homestate, homes.home_county AS homecounty, '
		 .	'homes.home_acct AS homeacct, homes.home_active, homes.home_asmt_pmt AS pmtamt, '
		 .	'ca1.ca_name AS assnName, ca1.ca_alias as alias, cam.cam_code, '
		 .	'lu_home_type.lu_text AS hometype '
		 . 'FROM homes '
		 . 'INNER JOIN ca1 ON homes.home_ca = ca1.ca_id '
		 . 'INNER JOIN cam ON homes.home_cam = cam.cam_id '
		 . 'LEFT JOIN lu_home_type ON homes.home_type = lu_home_type.lu_value';
		 
	$sql .= $where;
	 
	if ($CAMSort == 'Y') $str = " ORDER BY cam_code ASC, " . $arySort[$sort];
	else $str = " ORDER BY " . $arySort[$sort];
	if ($direction == "Ascending") $str = str_replace(" DESC", " ASC", $str);
	else $str = str_replace(" ASC", " DESC", $str);
	$sql .= $str;
		
	$sql .=	" LIMIT " . $start . "," . $limit;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = mysqli_error($conn);
		mysqli_close($conn);
		$txt = "Could not retrieve homes.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;" 
		. $txt . '<br>' . $sql;
		die($txt);
	} else {
	    // <!-- NOTE:  Row background color should change if home is blocked. -->
		// Get the data.
		while ($row = mysqli_fetch_assoc($qry)) {
			$row = ReadPrep($row);
			extract($row);
    		$assnName = HTMLPrep($alias); ?>
    
        <tr <?php 
			$style = "";
			if ($home_active == "N") $style = "background-color:#CCC";
			elseif ($home_blocked == 'Y') $style = "background-color:#FC9";
			if ($style > '') echo ' style="' . $style . '"';
			?>>
        
            <td>&nbsp;<a href="javascript: SelectedHome('selected', <?php echo $home_id;?>)">Select</a></td>
            
    <?php 	if ($filterCAM < 1 && $ut == "System Admin") { ?><td>&nbsp;<?php echo $cam_code;?>&nbsp;</td><?php } 
            if ($filterCA < 1 && count($aryArea) > 1) { ?>
            	<td <?php if (!$homestate > '') echo ' style="background-color:yellow"';?>>
            		&nbsp;<?php echo $homestate;?>
            	</td><?php
            }
    		if ($filterCA < 1) { ?><td>&nbsp;<?php echo $alias;?>&nbsp;</td><?php }?>
    
            <td>&nbsp;<?php echo $homeacct;?>&nbsp;</td>
            <td>&nbsp;<?php
            	echo $home_owner_last;
            	if ($filter == "Other") {
            		if (strlen($home_owner_first) > 0 && strlen($home_owner_last) > 0) {
            			echo  ', ' . $home_owner_first;
            		}
            	} ?>&nbsp;
            </td>
            <?php
				$txt = trim($homehouse . ' ' . $home_street);
				if ($homeunit > '') {
					if (strpos($homeunit, "#") === false
					&& strpos($homeunit, "apt") === false 
					&& strpos($homeunit, "unit") === false 
					&& strpos($homeunit, "ste") === false) { 
						$txt .= ' # ' . $homeunit;
					} else {
						$txt .= ' ' . $homeunit;
					}
				}
				$txt = trim($txt);
            ?>
            <td<?php if (!$txt > '') echo ' style="background-color: yellow"'?>>&nbsp;<?php 
				echo $txt; ?>&nbsp;
            </td>
            
    <?php	if ($filterCAM > 0 && $filterCA > 0) { ?>
	    		<td<?php if (!$homecsz > '') echo ' style="background-color: yellow"'?>>
	    			&nbsp;<?php echo $homecsz;?>&nbsp;
	    		</td>
	    		<td<?php if (!$homecounty > '') echo ' style="background-color: yellow"'?>>
	    			&nbsp;<?php echo $homecounty;?>&nbsp;
	    		</td><?php
    		} ?>
    		
    <?php	if ($filterCA > 0) { ?><td>&nbsp;<?php echo $hometype;?>&nbsp;</td><?php } ?>
        
            <td style="text-align:right; padding-right:20px"><?php 
            	if (!$pmtamt > '' || !is_numeric($pmtamt) || $pmtamt == 0) echo "--";
            	else echo number_format($pmtamt, 2);?>
            </td>
            <td style="text-align: center">
            	<a href="javascript: SelectedHome('orders', <?php echo $home_id;?>)">View</a>
            </td>
        </tr>
<?php	
		} // end of while ?>

	</table><?php
		
	} // end of good query
} // end of count > 0 ?>

<table id="navBot" style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
    <tr style="vertical-align: bottom">
    	<td style="width: 25%; height: 35px">
		<?php	if ($totalrecs == 0) echo "(no records)";
				else {	?>
        			Showing&nbsp;
			<?php	echo number_format($start + 1, 0);?>
            		&nbsp;to&nbsp;
			<?php	$maxnum = $start + $limit;
					if($maxnum > $totalrecs) $maxnum = $totalrecs;
					echo number_format($maxnum,0);?>
                    &nbsp;of&nbsp;
			<?php 	echo number_format($totalrecs,0);?>
            		&nbsp;matches.
        <?php	}	?>
        </td>
    	<td style="width: 25%; text-align: center"><a href="javascript: SubmitIt('cancel')">Back</a></td>
    	<td style="width: 25%; text-align: center"><a href="#top">Top</a></td>
    	<td style="width: 25%; text-align: right">
            <input type="submit" name="cmdFirstBottom" id="cmdFirstBottom" 	value="|<" />&nbsp;
            <input type="submit" name="cmdPrevBottom" 	id="cmdPrevBottom" 	value="<" />&nbsp;
            <input type="submit" name="cmdNextBottom" 	id="cmdNextBottom" 	value=">" />&nbsp;
            <input type="submit" name="cmdLastBottom" 	id="cmdLastBottom" 	value=">|" />
        </td>
    </tr>
</table>
<script type="text/javascript">

	var beg 	= <?php echo $start;?>;
	var num 	= <?php if (isset($totalrecs)) echo $totalrecs; else echo '0';?>;
	var lim 	= <?php echo $limit;?>;
	var ut		= "<?php echo $ut;?>";
	var canedit = "<?php echo $canedit;?>";
	var cam		= <?php echo $filterCAM;?>;
	var ca		= <?php echo $filterCA;?>;
	var software = "<?php echo $cam_software_acctng;?>";
	var actn 	= "<?php echo $action;?>";
	
	document.getElementById("newhome").style.display = "none";
	if (canedit == "Y") {
		if (ut == "System Admin" || ut == "Client Admin" || ut == "Customer Service") {
			if (cam > 0 && ca > 0) {
				document.getElementById("newhome").style.display = "";
			}
		}
	}

	if (num < 1) {
		document.getElementById("navTop").style.display = "none";
		document.getElementById("navBot").style.display = "none";
	}
	
	if (beg == 0) {
		document.getElementById("cmdFirstTop").disabled = "disabled";
		document.getElementById("cmdFirstBottom").disabled = "disabled";
		document.getElementById("cmdPrevTop").disabled = "disabled";
		document.getElementById("cmdPrevBottom").disabled = "disabled";
	}
	
	if (!((beg + lim) < num)) {
		document.getElementById("cmdLastTop").disabled = "disabled";
		document.getElementById("cmdLastBottom").disabled = "disabled";
		document.getElementById("cmdNextTop").disabled = "disabled";
		document.getElementById("cmdNextBottom").disabled = "disabled";
	}
	
	var multistate = <?php if(strlen($cam_states_serviced) > 2) echo 'true'; else echo 'false';?>;
	var filter = document.getElementById("filter").value;
	document.getElementById("f0").style.display = "none";
	document.getElementById("f1").style.display = "none";
	document.getElementById("f2").style.display = "none";
	document.getElementById("f3").style.display = "none";

	if (filter == 'Types') 		document.getElementById("f1").style.display = "";
	else if (filter == 'Use') 	document.getElementById("f2").style.display = "";
	else if (filter == 'Other')	document.getElementById("f3").style.display = "";
	else if (multistate) document.getElementById("f0").style.display = "";
	
	if (document.getElementById("filterCA").value > 0) {
		document.getElementById("f0").style.display = "none";
	}
	if (document.getElementById("f0").style.display == "none") {
		document.getElementById("filterArea").value = "";
	}
	
	if (num == 0) {
		// Determine message to show.
		var fltr = document.getElementById("filter").value;
		var srch = document.getElementById("searchFor").value;
		var	firstpass = document.getElementById('firstpass').value;
		var assn = document.getElementById('filterCA').value;
		var cam = document.getElementById('filterCAM').value;		

		if (firstpass == "N") {
			if (srch > '') {
				alert("There are no homes matching your search.");
			} else if (cam < 0) {
				alert ("Please select a CAM, or 'All'.");
			} else if (assn < 0) {
				alert ("Please select an Association, or 'All'.");
			} else if (assn > 0 && fltr == "All") {
				alert ("There are no homes for the selected association.");
			} else {
				alert ("No homes - Previous tests failed.");
			}
		
		} else { 	
			// this is the first pass
			if (ut == "System Admin") {
				if (cam == -1 && assn == -1) {
					// don't reset first pass
				} else {
					document.getElementById('firstpass').value = "N";
				}
			} else {
				// reset first pass
				document.getElementById('firstpass').value = "N";
			}
		}
	}
	
	if (document.getElementById("saveCookie").value == 'Y') {
		document.getElementById("saveCookie").value = 'N';
		alert ("Updated cookie has been sent.");
	}

	document.getElementById("action").value == '';
		
</script>

</form>
</div>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
