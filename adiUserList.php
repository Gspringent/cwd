
<?php
include_once("adiInclude.php");
SessionSet(false, "adiUserList");

/*
	Displays list of users based upon selected filters.
	
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2020-10-31
		Added filter get users in process of entering an order.
	2020-07-09
		Removed echo of variables used when testing link from/to adiChargebackInfo.
	2020-04-13
		Added logic for call from adiChargebackInfo to list any user with matching
		  phone.
		Dropped all SearchWith variables. They weren't being used.
	2019-09-10
		If cam > 0 on arrival, make Name the default search.  Otherwise, use email.
	2019-08-19
		Forced width on date columns to prevent wrapping.
	2018-04-09
		Removed user_status from searches so that all matching records are returned.
	2018-03-30
		Changed color code boxes for better fit on screen.
	2017-08-14
		Corrected call to error_log() to be trigger_error().
	2017-08-04
		SessionSet already there. Removed all $sid. No SessionLink.
		Verified all window.location.replace. 
	2017-07-29
		Allow for search by IP Address. If used, the IP replaces the "user since" in the list.
	2016-07-04
		Display cam alias versus name.
	2016-07-02
		Use cam_alias in pick list versus cam_name.
	2016-06-29
		If both client and employees are selected, reduce state selection list to just those states.
		Changed states list method to query of users table based upon filter and status and, when
		 needed, client ID.
	2016-05-07
		Added SessionSet.
		Send sid with new user link.
	2015-09-10
		Updated mysql_ functions.
	2015-07-25
		Added relationship to stored session vars.
		Changed relationship query to accomodate modified lu_user_relationship table.
	2015-06-24 - Session write close.
	2015-04-27 11:04:56 - Processed by HTML_to_CSS.
	2015-01-19 - If the CAM is changed to > 0, automatically set user type to Employees.
*/

/*
	NOTE! 
		$_SESSION['sn_user_..'] IS USER INFO FROM LOGIN.
			sn_user_id = 3
			sn_via = -1
			sn_user_type = System Admin
			sn_user_cam = 0
			sn_user_rel = Other
			sn_user_status = A
			sn_user_name = Bruce
			
		$_SESSION['sn_users_..'] (plural/possessive) IS INFO NEEDED FOR THIS PAGE.
			ONLY EXCEPTION: sn_user = 0 (selected user)
			$_SESSION['sn_users_cam']	= $filterCAM;
			$_SESSION['sn_users_type'] 	= $filter;
			$_SESSION['sn_users_relationship'] = $relationship;
			$_SESSION['sn_users_status']= $status;
			$_SESSION['sn_users_area']  = $area;
			$_SESSION['sn_users_sort'] 	= $sort;
			$_SESSION['sn_users_dir'] 	= $direction;
			$_SESSION['sn_users_s1'] 	= $searchType;
			$_SESSION['sn_users_s2'] 	= $searchFor;
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))			die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))			die("UserList: Restricted access.");

// Unload related session variables.
$_SESSION['sn_user'] = 0;  					// Used by linked pages for filters
unset ($_SESSION['sn_users_cam']);
unset ($_SESSION['sn_insp_user']);
unset ($_SESSION['sn_orders_user']);
unset ($_SESSION['sn_orders_cam']);
unset ($_SESSION['sn_orders_archived']);
unset ($_SESSION['sn_orders_hidden']);

// Used only for filtering inspections by user_name.
if (isset($_SESSION['sn_user_filter'])) unset($_SESSION['sn_user_filter']);

if (!isset($_SESSION['sn_user_type'])) {
	if (!isset($_SESSION['sn_pages'])) {
		trigger_error("sn_pages is not set.  IP " . UserIP()
			. " SESSION=" . print_r($_SESSION, true));
	} else {
		$txt = PageGet();
		$txt2 = PagePrevGet();
		trigger_error("No sn_user_type. Accessed from page " . $txt 
			. ". Previous page was " . $txt2 . ".");
	}
}

$ut = $_SESSION['sn_user_type'];

if ($ut == "Public User" || $ut == "Insurance Agent" || $ut == "Inspector") {
	die("You are not allowed to view this page.");
}

// Navigation.
PagePut("adiUserList.php");

$action 		= NullPost('action', '');
$selectedUser	= NullPost('selectedUser', -1);
$selectedName 	= NullPost('selectedName');
$userState 		= $_SESSION['sn_user_state'];
$cam 			= $_SESSION['sn_client'];
$lnk 			= '';
$showInspect	= 'Y';
$statesServiced = '';
$conn 			= ConnectDB();


if (isset($_POST['filterCAM']))					$filterCAM = $_POST['filterCAM'];
elseif (isset($_SESSION['sn_client']) )			$filterCAM = $_SESSION['sn_client'];
elseif (isset($_SESSION['sn_user_cam']))		$filterCAM = $_SESSION['sn_user_cam'];
else											$filterCAM = 0; 

if (isset($_POST['filter']))					$filter = $_POST['filter'];
elseif (isset($_SESSION['sn_users_type']))		$filter = $_SESSION['sn_users_type'];
elseif (isset($_COOKIE['ADI_users_filter']))	$filter = $_COOKIE['ADI_users_filter'];
elseif ($cam > 0)								$filter = "Employees";
else 											$filter = "Public Users";

if (isset($_POST['area']))						$area = $_POST['area'];
elseif (isset($_SESSION['sn_users_area']))		$area = $_SESSION['sn_users_area'];
elseif (isset($_COOKIE['ADI_users_area']))		$area = $_COOKIE['ADI_users_area'];
else 											$area = "Anywhere";

if (isset($_POST['relationship']))					$relationship = $_POST['relationship'];
elseif (isset($_SESSION['sn_users_relationship']))	$relationship = $_SESSION['sn_users_relationship'];
else												$relationship = "Any";

if (isset($_POST['status']))					$status = $_POST['status'];
elseif (isset($_SESSION['sn_users_status']))	$status = $_SESSION['sn_users_status'];
elseif (isset($_COOKIE['ADI_users_status']))	$status = $_COOKIE['ADI_users_status'];
else 											$status = "Active";

if (isset($_POST['sort'])) 						$sort = $_POST['sort'];
elseif (isset($_SESSION['sn_users_sort']))		$sort = $_SESSION['sn_users_sort'];
elseif (isset($_COOKIE['ADI_users_sort_type'])) $sort = $_COOKIE['ADI_users_sort_type'];
else 											$sort = "Last Name";

if (isset($_POST['direction']))					$direction = $_POST['direction'];
elseif (isset($_SESSION['sn_users_dir']))		$direction = $_SESSION['sn_users_dir'];
elseif (isset($_COOKIE['ADI_users_sort_dir']))	$direction = $_COOKIE['ADI_users_sort_dir'];
else											$direction = "Ascending";

if (isset($_POST['searchType']))				$searchType = $_POST['searchType'];
elseif (isset($_SESSION['sn_users_s1']))		$searchType = $_SESSION['sn_users_s1'];
elseif ($filterCAM > 0)							$searchType = 'Last Name';
else 											$searchType = "Email";

if (isset($_POST['searchFor']))					$searchFor = NullPost('searchFor');
elseif (isset($_SESSION['sn_users_s2']))		$searchFor = $_SESSION['sn_users_s2'];
else 											$searchFor = '';

$start = NullPost('start', 0);
$limit = NullPost('limit', 50);
$saveCookie = NullPost('saveCookie', 'N');
$totalrecs = 0;

// Get client's inspection flag and states serviced.

if ($filterCAM > 0) {
	$sql = "SELECT cam_name, cam_alias, cam_inspections_enable AS `showInspect`, "
		.	"cam_states_serviced AS `statesServiced` "
		.	"FROM cam WHERE cam_id = " . $filterCAM;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed getting CAM details:<br>Error: " . mysqli_error($conn)
			.	"<br>SQL: " . $sql;
		$action = '';
	} else {
		if (mysqli_num_rows($qry) > 0) {
			$row = mysqli_fetch_assoc($qry);
			$row = ReadPrep($row);
			extract($row);
			$camname = HTMLPrep($cam_name);
			$camalias = HTMLPrep($cam_alias);
		} else {
			$camname = '';
			$camalias = '';
			$showInspect = '';
			$statesServiced = '';
		}
		mysqli_free_result($qry);
	}
	
} else {
	$camname = "";
	$camalias = "";
	$showInspect = '';
	$statesServiced = '';
}

//echo "Set to: " . $filterCAM . " " . $camname;

$aryFilter = array();
if ($ut == "System Admin") {
	$aryFilter["All Users"] 		= "1 = 1";
	$aryFilter["Entering Orders"]		= "1 = 1";
}
if ($ut == "Client Admin" || $ut == "System Admin") {
	$aryFilter["Public Users"] 		= 'user_type = "Public User"';
}
	$aryFilter["Employees"] 		= "user_relationship = 'Client'";
	$aryFilter["Inspectors"]		= 'user_type = "Inspector"';
	$aryFilter["Insurance Agents"]	= 'user_type = "Insurance Agent"';
	
if ($ut == "Client Admin" || $ut == "System Admin" || $ut == "Principal") {
	$aryFilter["Principals"]		= 'user_type = "Principal"';
}
if ($ut == "System Admin") {
	$aryFilter["Admins"]			= "(user_type = 'System Admin' OR user_type = 'Client Admin')";
}

$aryStatus = array();
	$aryStatus['Any']			= "1 = 1";
	$aryStatus["Active"] 		= "NOT user_status = 'D'";
	$aryStatus["Password"]		= "user_status = 'P'";
	$aryStatus["Deactivated"] 	= "user_status = 'D'";
if ($filter == "Public Users" || $filter == "All Users") {	
	$aryStatus["Blocked"]		= "user_status = 'B'";
}

$aryArea = array();
	$aryArea[] = "Anywhere";

$stateslist = '';
if ($statesServiced > '') {
	$states = explode(",", $statesServiced);
	foreach ($states as $st) {
		$stateslist .= ' OR user_state = "' . trim($st) . '"';
	}
	$stateslist = "(" . substr($stateslist, 4) . ")";
	$aryArea[] = 'States Serviced';
}

$where = 'WHERE user_state > ""';
if (array_key_exists($filter, $aryFilter)) $where = addWhere($aryFilter[$filter], $where);
if (array_key_exists($status, $aryStatus)) $where = addWhere($aryStatus[$status], $where);
if ($filterCAM > 0 && $filter != "Public Users" && $filter != "All Users") {
	$where = addWhere('user_cam = ' . $filterCAM, $where);
}
$sql = 'SELECT DISTINCT user_state FROM users ';
if ($where > '') $sql .= $where;
$sql .= ' ORDER BY user_state';

$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error(mysqli_error($conn) . '  SQL: ' . $sql);
} else {
	while ($row = mysqli_fetch_row($qry)) {
		$aryArea[] = $row[0];
	}
	mysqli_free_result($qry);
}

$arySort = array();
	$arySort["Last Name"] 		= "user_last ASC, user_first ASC, user_middle ASC";
	$arySort["First Name"]  	= "user_first ASC, user_middle ASC, user_last ASC";
	
if ($filter == "Employees" || $filter == "Admins" || $filter == "All Users") {
	$arySort["User Name"]		= "user_name ASC";
}
	$arySort["Company"] 		= "user_company ASC, user_last ASC, user_first ASC";
	$arySort["Email"] 			= "user_email ASC";
	$arySort["Domain"]			= "domain ASC, user_email ASC";
	$arySort["Relationship"] 	= "user_relationship ASC, user_company ASC,"
		. " user_last ASC, user_first ASC";
	
if ($filter != "Public Users")	{
	$arySort["User Type"]		= "user_type ASC, user_last ASC, user_first ASC";
} else {
	$arySort["State"]			= "user_state ASC, user_last ASC, user_first ASC";
}
	$arySort["Registration"] 	= "user_created DESC, user_last ASC, user_first ASC";
	$arySort["Last Login"] 		= "user_last_login DESC";
if ($ut == "System Admin") {
	$arySort["IP Address"]		= "user_last_IP ASC";
}
	
$aryDir	= array("Ascending", "Descending");

$arySearch = array();
	$arySearch["Email"]			= "user_email";
	$arySearch["Last Name"]		= "user_last";
	$arySearch["First Name"]	= "user_first";
	$arySearch["Company"] 		= "user_company";
	$arySearch["User Name"]		= "user_name";
	$arySearch["Phone"]			= "Phone";
if ($ut == "System Admin") {
	$arySearch["User ID"] 		= "user_id";
	$arySearch["IP Address"]	= "user_last_IP";
}

$aryLimit = array(25, 50, 100, 500, 1000);

if ($filter == "Public Users" && ($sort == "User Type" || $sort == "User Name")) $sort = "Last Name";


// Update Session
	$_SESSION['sn_users_cam']	= $filterCAM;
	$_SESSION['sn_users_type'] 	= $filter;
	$_SESSION['sn_users_relationship'] = $relationship;
	$_SESSION['sn_users_status']= $status;
	$_SESSION['sn_users_area']  = $area;
	$_SESSION['sn_users_sort'] 	= $sort;
	$_SESSION['sn_users_dir'] 	= $direction;
	$_SESSION['sn_users_s1'] 	= $searchType;
	$_SESSION['sn_users_s2'] 	= $searchFor;


if ($action == '') {
	// Get total number of records in set.
	$sql = 'SELECT COUNT(*) AS RecCount FROM users ';
	
	if ($filter == "Entering Orders") {
		$sql .= "INNER JOIN orders_temp ON user_id = ord_entered_by ";
	}	
	$where = '';
	
	// user type filter always applies
	// "All Users" and "Admins" is only available to System Admins
	
	// limit inspectors to those either not assigned to a cam or assigned to select cam only
	if ($filter == "Inspectors") {
		if ($filterCAM > 0) {
			$txt = '( (user_type = "Inspector" AND (user_cam < 1 OR user_cam = ' . $filterCAM . '))'
				.	' OR '
				.	'(user_cam = ' . $filterCAM . ' AND user_insp = "Y") )';
		} else {
			$txt = '(user_type = "Inspector" OR user_insp = "Y")';
		}
		$where = addWhere($txt, $where);
	
	} elseif ($filterCAM > 0 
		&& ($filter == "Employees" || $filter == "Admins" || $filter == "Principals")) {
		$where = addWhere('user_cam = ' . $filterCAM, $where);
		$where = addWhere($aryFilter[$filter], $where);
		 
	} else {
		$where = addWhere($aryFilter[$filter], $where);
	}
	
	// user status
	if ($status != "Any" && strlen($searchFor) == 0) {
		$where = addWhere($aryStatus[$status], $where);
	}
		
	// if not system admin, don't allow system admins.
	if ($ut != 'System Admin') {
		$where = addWhere('NOT user_type = "System Admin"', $where);
	}
	
	if ($searchFor > '') {
		
		if ($searchType == "User ID") {		// option only available to System Admins
			$where = addWhere ('user_id = ' . $searchFor, $where);
		
		} elseif ($searchType == "IP Address") {
			if (substr($searchFor, 0, 1) == ".") {	// find it in any element
				$where = addWhere ('(user_last_IP LIKE "%' . $searchFor . '%")', $where);
			} else {
				$where = addWhere ('(user_last_IP LIKE "' . $searchFor . '%")', $where);
			}
				
		} elseif ($searchType == "Phone") {
			$where = addWhere ('( user_phone_pri LIKE "%' . $searchFor . '%" '
						. 'OR user_phone_alt LIKE "%' . $searchFor . '%" )', $where);
		} else {
			$where = addWhere($arySearch[$searchType] . ' LIKE "%' . $searchFor . '%"', $where);
		}
		
	} else {
		// area (state), relationship and status are only included if not a search.
		
		if ($area == "Anywhere") {
			// don't do anything
		} elseif ($area == "States Serviced") {
			$where = addWhere($stateslist, $where);
		} else {
			$where = addWhere('user_state = "' . $area . '"', $where);
		}
		
		if ($filter == "Public Users" && $relationship != "Any") {
			$where = addWhere('user_relationship = "' . $relationship . '"', $where);
		}
	} // not a search

// echo $where;
	
	$sql .= $where;	
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = mysqli_error($conn);
		$err = "Could not retrieve record count.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;" 
		. $txt . '<br>' . $sql;
	} else {
		// Get the data.
		$rec = mysqli_fetch_row($qry);
		$totalrecs = $rec[0];
	}

	// Set new start value.
	if (isset($_POST['cmdFirstTop']) 	|| isset($_POST['cmdFirstBottom'])) 	$start = 0;
	if (isset($_POST['cmdLastTop']) 	|| isset($_POST['cmdLastBottom'])) 		$start = $totalrecs - $limit;
	if (isset($_POST['cmdNextTop']) 	|| isset($_POST['cmdNextBottom'])) 		$start = $start + $limit;
	if (isset($_POST['cmdPrevTop']) 	|| isset($_POST['cmdPrevBottom']))		$start = ($start - $limit) - 1;
	if ($start > $totalrecs) $start = $totalrecs - $limit;
	if ($start < 0) 		 $start = 0;

	// Update Cookie
	if ($saveCookie == 'Y') {
		setcookie("ADI_users_filter", 	 $filter,		 time()+500000);
		setcookie("ADI_users_sort_type", $sort, 	 	 time()+500000);
		setcookie("ADI_users_sort_dir",  $direction, 	 time()+500000);
		setcookie("ADI_users_area", 	 $area, 	 	 time()+500000);
		$saveCookie = 'N';
	}

} else {
	
	if ($action == "cancel") {
		unset($_SESSION['sn_users_cam']);
		unset($_SESSION['sn_users_type']);
		unset($_SESSION['sn_users_area']);
		unset($_SESSION['sn_users_relationship']);
		unset($_SESSION['sn_users_status']);
		unset($_SESSION['sn_users_sort']);
		unset($_SESSION['sn_users_dir']);
		unset($_SESSION['sn_users_s1']);
		unset($_SESSION['sn_users_s2']);
		if (isset($_SESSION['sn_orders_user'])) unset($_SESSION['sn_orders_user']);
		$lnk = PagePop();
		
	} elseif ($action == "selected") {
		// add logic to select page.
		$_SESSION['sn_user'] = $selectedUser;
		$lnk = 'adiUserInfo.php';
	
	} elseif ($action == "new") {
		if ($_SESSION['sn_user_type'] == "Customer Service") $txt = 'Public';
		elseif ($filter == "Employees") $txt = "Client";
		else $txt = "(Select)";
		$lnk = "adiUserInfo.php?new=" . $txt;
/*		
		if ($cam > 0) $lnk .= "&via=" . $cam;
		else $lnk .= "&via=-1";
*/				
		if ($filterCAM > 0) $lnk .= "&via=" . $filterCAM;
		else $lnk .= "&via=-1";
		
	} elseif ($action == "orders") {
		$_SESSION['sn_orders_user'] = $selectedUser;
		$_SESSION['sn_orders_cam']  = $_SESSION['sn_user_cam'];
		$_SESSION['sn_orders_archived'] = "Y";
		$_SESSION['sn_orders_hidden'] = "Y";
		$lnk = "adiOrderList.php";

	} elseif ($action == "inspections") {
		$_SESSION['sn_insp_user'] = $selectedUser;
		$lnk = "adiInspectionList.php?fltr=All";
	}
	$action = "goto";

} // end of action tests

mysqli_close($conn);

$snusertype = $_SESSION['sn_user_type'];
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



<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta http-equiv="Expires" content="0">
<meta http-equiv="Cache-control" content="no-cache">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<title>Users</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
if (actn == "goto" && lnk > '') window.location.replace(lnk);

function ChangedCAM()
{
	var cam = document.getElementById('filterCAM').value;
	if (cam > 0) document.getElementById('filter').value = "Employees";
	ChangedOther();
}

function ChangedFilter()
{
	var fil = document.getElementById('filter').value;
	var cam = document.getElementById('filterCAM').value;
	
	if (cam < 1 || fil == "All Users" || fil == "Public Users") { 
		document.getElementById('area').value = "Anywhere";
	}
	if (fil == "Entering Orders") {
		document.getElementById('relList').style.display = "";
		document.getElementById('relationship').value = "Any";
		document.getElementById('status').value = "Active";
		document.getElementById('sort').value = "Company";
	} else if (fil == "Public Users") {
		document.getElementById('relList').style.display = "";
		document.getElementById('status').value = "Active";
	} else {
		document.getElementById('relationship').value = "Any";
		document.getElementById('relList').style.display = "none";
	}
	
	ChangedOther();
}

function ChangedOther()
{
	document.getElementById("start").value = 0;
	SubmitIt('');
}

function ChangedSearch()
{
	var txt = document.getElementById("searchFor").value;
	var typ = document.getElementById("searchType").value;
	
	txt = txt.replace('"','');
	document.getElementById("searchFor").value = txt;
	
	if (typ == "IP Address") {
		SelectSet(document.adiUserList['sort'], "IP Address");
		SelectSet(document.adiUserList['direction'], "Ascending");
	}
	
	if (!(txt > '')) return;
	
	if (typ == "Phone") {
		dashes = txt.match(/-/g);
		if (dashes > 1) {
			alert('If area code is included, enter as "(xxx) xxx-xxxx".');
			return;
		}
		tst = txt.substr(0,2);
		if (tst == "+1" || tst == "1 ") {
			txt = txt.substr(2);
			document.getElementById("searchFor").value = txt;
		}
	}

	if (typ == "User ID") {
		if (isNaN(parseInt(txt))) {
			alert('User IDs must be all numeric.');
			return
		} else {
			var digt = parseInt(txt);
			txt = "" + digt;
		}
	}
	
	SubmitIt('');
}

function ChangedSort()
{
	var ctl = document.getElementById("direction");
	var val = document.getElementById("sort").value;
	
	if (val == "Registration" || val == "Last Login") {
		ctl.selectedIndex = 1;
	} else {
		ctl.selectedIndex = 0;
	}
	SubmitIt('');
}

function ClearSearch()
{
	document.getElementById('searchFor').value='';
	SubmitIt('');
}

function RestoreDefaults()
{
	document.getElementById('filter').value = "<?php 
	if (isset($_COOKIE['ADI_users_filter']))		echo $_COOKIE['ADI_users_filter'];
	else 											echo "Employees"; ?>";

	document.getElementById('area').value = "<?php 
	if (isset($_COOKIE['ADI_users_area']))			echo $_COOKIE['ADI_users_area'];
	else 											echo "Anywhere"; ?>";
	
	document.getElementById('sort').value = "<?php 
	if (isset($_COOKIE['ADI_users_sort_type'])) 	echo $_COOKIE['ADI_users_sort_type'];
	else	 										echo "Last Name"; ?>";
	
	document.getElementById('direction').value = "<?php
	if (isset($_COOKIE['ADI_users_sort_dir']))		echo $_COOKIE['ADI_users_sort_dir'];
	else											echo "Ascending"; ?>";
	
	document.getElementById('searchType').value 	= "Last Name";
	document.getElementById('searchFor').value 		= '';
	document.getElementById('start').value			= 0;
	document.getElementById('limit').value			= 25;
	
	SubmitIt('');
}

function SaveSettings()
{
	document.getElementById("saveCookie").value = "Y";
	SubmitIt('');
}

function SelectedUser(uid)
{
	document.getElementById("selectedUser").value = uid;
	SubmitIt('selected');
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById("action").value = actn;
//	EnableAllControls(document.adiUserList)
	document.adiUserList.submit();
}

function ViewInspections(uid)
{
	document.getElementById("selectedUser").value = uid;
	SubmitIt('inspections');
}

function ViewOrders(uid)
{
	document.getElementById("selectedUser").value = uid;
	SubmitIt('orders');
}

//-->
</script>

<!--  Add CSS file here. -->

<!-- <link href="templates/ja_bellatrix/css/template_css.css" rel="stylesheet" type="text/css" /> -->


<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">

</style>

</head>
<body>
<div class="container">
<form name="adiUserList" action="adiUserList.php" method="post">
<?php PageHeader($filter);?>

<a id="top"></a>
<input type="hidden" name="userState" 	id="userState" 	value="<?php echo $userState;?>" />
<input type="hidden" name="saveCookie" 	id="saveCookie" value="<?php echo $saveCookie;?>" />
<input type="hidden" name="action" 		id="action" 	value="<?php echo $action;?>" />
<input type="hidden" name="selectedUser" id="selectedUser" />
<input type="hidden" name="selectedName" id="selectedName" />

<table id="settings" style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
	<tr><td colspan="2" style="height: 10px"></td></tr>
    <tr style="vertical-align: top"><td>
    <table>
<?php if ($_SESSION['sn_client'] > 0) {	?>
		<tr>
        	<td colspan="4" style="height: 35px; vertical-align: top">
            	<span class="medblue"><b><?php echo $camalias;?></b></span>
				<input type="hidden" name="filterCAM" id="filterCAM" 
                	value="<?php echo $filterCAM;?>" />
            </td>
        </tr><?php
		
	} else { ?>
		<tr>
			<td style="height: 25px">Client</td>
			<td colspan="3">
				<select name="filterCAM" id="filterCAM" onchange="ChangedCAM()" >
			<?php if ($filterCAM == -1) {  ?>
					<option value="-1" selected="selected">Select</option>
			<?php }	?>
					<option value="0"<?php if ($filterCAM == 0) echo ' selected';?> >(All)</option>
<?php           	$mySQL = "SELECT cam_id, cam_alias AS cname, "
						.	"IF(cam_active = 'N', 'Inactive', 'Active') "
						.	"FROM cam ORDER BY cam_active DESC, cam_alias ASC";
					OptionGroupsFromQuery($mySQL, 0, 1, $filterCAM, 2);	?>
				</select>
			</td>
		</tr><?php
	}
?>
    <tr>
    	<td style="height: 25px">Show</td>
        <td style="padding-right:10px">
            <select name="filter" id="filter" onchange="ChangedFilter()" >
            <?php OptionsFromArray3($aryFilter, $filter); ?>
            </select>&nbsp;
        </td>
    	<td id="relList" colspan="2">
    		Type&nbsp;&nbsp;
    		<select name="relationship" id="relationship" onchange="ChangedOther()" >
    			<option value="Any"<?php 
    				if ($relationship == "Any") echo ' selected';?>>Any</option>
            <?php 
            	$sql = "SELECT lu_value FROM lu_user_relationship "
            		.	"WHERE user_list = 'Y' AND NOT lu_value = '(Select)' "
            		.	"ORDER BY list_order";
            	OptionsFromQuery($sql, 0, 0, $relationship);
            ?>
    		</select>
    	</td>
    </tr>
    
    <tr>
    	<td style="height: 25px">Status&nbsp;</td>
        <td>
            <select name="status" id="status" onchange="ChangedOther()" >
            <?php OptionsFromArray3($aryStatus, $status); ?>
            </select>
        </td>
        <td colspan="2">
        	From&nbsp;
        	<select name="area" id="area" onchange="ChangedOther()" >
    	  	<?php OptionsFromArray($aryArea, $area);?>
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
            	<option value="Ascending"<?php if ($direction == "Ascending") echo ' selected="selected"';?>>Ascd</option>
            	<option value="Descending"<?php if ($direction == "Descending") echo ' selected="selected"';?>>Desc</option>
            </select>
        </td>
    </tr>
    <tr>
        <td style="height: 25px">Search&nbsp;&nbsp;</td>
        <td>
        	<select name="searchType" id="searchType" onchange="javascript: ChangedSearch()" >
            <?php OptionsFromArray3($arySearch, $searchType); ?>
            </select>
        </td>
        <td>
            <input type="text" name="searchFor" id="searchFor" size="24" value="<?php echo $searchFor; ?>" onchange="ChangedSearch()" />&nbsp;&nbsp;
        </td>
        <td><a href="javascript: ClearSearch()">Clear Search</a></td>
    </tr>
    <tr><td colspan="4" style="height: 10px"></td></tr>
	<tr>
    	<td style="height: 25px">Recs/Page&nbsp;&nbsp;</td>
        <td>
            <select name="limit" id="limit" onchange="javascript: ChangedOther()" >
            <?php OptionsFromArray($aryLimit, $limit);?>
            </select>
        </td>
        <td colspan="2">
            Start at&nbsp;
			<input type="text" name="start" id="start" size="2" value="<?php echo $start;?>" onchange="SubmitIt('')" />
        </td>
    </tr>
    </table>
    </td>
    <td style="text-align: right">
        <table style="float:right">
            <tr><td style="text-align: left"><a href="javascript: SubmitIt('cancel');">Back</a></td></tr>
            <tr><td style="text-align: left"><a href="javascript: SubmitIt('')">Refresh List</a></td></tr>
            <tr><td style="text-align: left"><a href="#" onclick="javascript: RestoreDefaults()">Restore Defaults</a></td></tr>
            <tr><td style="text-align: left"><a href="#" onclick="javascript: SaveSettings()">Save These Settings</a></td></tr>
            <tr id="newRow"><td style="text-align: left">
            	<a href="#" onclick="javascript: SubmitIt('new')">Add New User</a></td></tr>
        	<tr><td style="text-align: left">
            	<a href="#" onclick="javascript: window.location.replace('adiMain.php')">Main Menu</a></td>
            </tr>
        </table>
    </td>
    </tr>
</table>

<table id="navTop" style="width:99%; border-style:none; border-spacing:0px; padding:0px">
	<tr>
        <td style="width:400px; height:40px; text-align:left">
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
        <td style="width:400px; text-align:center"><?php 
			if ($filter == "Public Users" || $filter == "All Users") { ?>
            <input type="text" 
            	style="width:12px; height:12px; background-color:#FF9; border: 1px solid #666" 
                readOnly onclick="javascript: document.getElementById('filter').focus()" />
            &nbsp;<span style="font-size: smaller">Payment in advance only.</span>
            &nbsp;&nbsp;<?php
			}
			if ($status != "Active") { ?>
			<input type="text" 
				style="width:12px; height:12px; background-color:#F9F; border: 1px solid #666" 
				readOnly onclick="javascript: document.getElementById('filter').focus()" />
			&nbsp;<span style="font-size: smaller">Account is deactivated.</span><?php
            } ?>
        </td>
        <td style="width:400px; text-align:right">
        	<input type="submit" name="cmdFirstTop" id="cmdFirstTop" 	value="|<" />&nbsp;
        	<input type="submit" name="cmdPrevTop" 	id="cmdPrevTop" 	value="<" />&nbsp;
        	<input type="submit" name="cmdNextTop" 	id="cmdNextTop" 	value="&gt;" />&nbsp;
        	<input type="submit" name="cmdLastTop" 	id="cmdLastTop" 	value="&gt;|" />
        </td>
    </tr>
</table>

<?php
if ($totalrecs == 0) { ?>
	<p style="text-align:center">There are no users matching your settings.<?php
	if ($status != "Any") { ?>
		<br>Try setting Status to 'Any'.<?php
	} ?>
	</p>
<?php
} else {	?>

<table class="table table-striped" style="width: 99%; padding: 0px">
	<!-- CMI uses larger font, taller cells -->
	<tr>
		<th style="height: 25px">&nbsp;</th>
        <th>&nbsp;Name&nbsp;</th>

<?php 
	if (!$filterCAM > 0 || ($filterCAM > 0 && $filter != "Employees")) { ?>
        <th>&nbsp;Company&nbsp;</th><?php
	}
	if ($filter == "All Users" || $filter == "Employees" || $filter == "Admins") { ?>
    	<th>&nbsp;User Name&nbsp;</th><?php
    }
	if ($filter == "All Users" || $filter == "Employees") { ?>
        <th>&nbsp;User Type&nbsp;</th><?php
	}
	if ($filter != "Insurance Agents" && $filter != "Inspectors" && $filter != "Employees") { ?>
    	<th>&nbsp;Relationship&nbsp;</th><?php
	}
?>
		<th style="width:65px">&nbsp;<?php 
			if ($searchType == "IP Address") echo "IP Address";
			else echo "User Since";?>&nbsp;
		</th>
        <th style="width:65px">&nbsp;Last Login&nbsp;</th>
        <th>&nbsp;Email&nbsp;</th>
<?php
	if ($filter == "Public Users" || $filter == "Insurance Agents") { ?>
		<th>&nbsp;Phone&nbsp;</th><?php
	}
	if ($filter != "Public Users" && ($ut == "System Admin" || $ut == "Principal")) { ?>
    	<th style="text-align:center">&nbsp;Fin&nbsp;</th><?php
    }		
	if ($filter != "Insurance Agents") { ?>
        <th>&nbsp;View&nbsp;</th><?php
	} 
?>
    </tr>
<?php    
    $conn = ConnectDB();
    
    $sql = 'SELECT cam_alias, user_id, user_name, user_status, user_email, user_type, '
			. 'user_last, user_first, user_middle, user_gen, user_company, user_created, '
			. 'user_relationship, user_last_login, user_insp, user_mgmt_reports, user_phone_pri, '
			. 'user_last_IP, MID(user_email,INSTR(user_email, "@") + 1) AS domain '
			. 'FROM users LEFT JOIN cam ON user_cam = cam_id ';
	if ($filter == "Entering Orders") $sql .= 'INNER JOIN orders_temp ON user_id = ord_entered_by ';
			
    $str = " ORDER BY " . $arySort[$sort] . ' ';
    if ($direction == "Ascending") $str = str_replace(" DESC", " ASC", $str);
    else $str = str_replace(" ASC", " DESC", $str);
    
    $sql .=	$where . $str . " LIMIT " . $start . "," . $limit;	
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = mysqli_error($conn);
		mysqli_close($conn);
		$txt = "Could not retrieve user list.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;" 
		. $txt . '<br>' . $sql;
		die($txt);
		
	} else {
		// Get the data.
		while ($row = mysqli_fetch_assoc($qry)) {
			extract($row); ?>

	<tr <?php 
		if ($user_status == "D") 		echo ' style="background-color:#F9F"';
		elseif ($user_status == "B") 	echo ' style="background-color:#FF9"';
		?>>
        
		<td style="height: 20px; text-align: center">
        	&nbsp;<a href="javascript: SelectedUser(<?php echo $user_id;?>)">Select</a>&nbsp;
        </td>
        <td>&nbsp;<?php
			if ($sort == 'First Name') {
				$txt = trim($user_first . " " . $user_middle);
				$txt = trim($txt . ' ' . $user_last);
				if ($user_gen > '') $txt .= ", " . $user_gen;
			} else {
				$txt = trim($user_last . ", " . $user_first . " " . $user_middle);
			}
			echo $txt . '&nbsp;';?>
        </td>

<?php if (!$filterCAM > 0 || ($filterCAM > 0 && $filter != "Employees")) { ?>
        <td>&nbsp;<?php 
				if ($user_relationship == "Client") 
					echo $cam_alias;
				elseif ($filter == "All Users" && strlen($user_company) > 24) 
					echo substr($user_company, 0, 24) . "..";
				else 
					echo $user_company;?>&nbsp;</td>
<?php } 
			
if ($filter == "All Users" || $filter == "Employees" || $filter == "Admins") { ?>
    	<td>&nbsp;<?php echo $user_name;?>&nbsp;</td>
<?php }
			
if ($filter == "All Users" || $filter == "Employees") { ?>
        <td>&nbsp;<?php echo $user_type;?>&nbsp;</td>
<?php }
			
if ($filter != "Insurance Agents" && $filter != "Inspectors" && $filter != "Employees") { ?>
    	<td>&nbsp;<?php
			switch($user_relationship) {
				case "Real Estate Professional": 	echo "Realtor";			break;
				case "Escrow / Title Company":		echo "Escrow/Title";	break;
				case "Prospective Buyer":			echo "Buyer";			break;
				default: echo $user_relationship;							break;
			} ?>&nbsp;
        </td>
<?php } ?>

		<td>&nbsp;<?php
			if ($searchType == "IP Address") echo $user_last_IP;
			elseif (GoodDate($user_created)) echo date('m-d-y', strtotime($user_created));
			else echo '(error)'; ?>&nbsp;
        </td>
            
        <td>&nbsp;<?php
        	if (GoodDate($user_last_login)) echo date('m-d-y', strtotime($user_last_login));
			else echo '(Never)'; ?>&nbsp;
        </td>
        
        <td>&nbsp;<?php echo $user_email;?>&nbsp;</td>
<?php
	if ($filter == "Public Users" || $filter == "Insurance Agents") { ?>
		<td>&nbsp;<?php echo substr($user_phone_pri, 0, 14);?>&nbsp;</td><?php
	}
	if ($filter != "Public Users" && ($ut == "System Admin" || $ut == "Principal")) { ?>
		<td style="text-align:center">&nbsp;<?php echo $user_mgmt_reports;?>&nbsp;</td><?php
	}		
	if ($filter != "Insurance Agents") { ?>
		<td><?php
				if ($user_type != "Inspector") { 
					?>&nbsp;<a href="javascript: ViewOrders('<?php 
						echo $user_id;?>')">Orders</a>&nbsp;<?php
				}
				if ($user_type == "Inspector" || $user_insp == "Y") {
					?>&nbsp;<a href="javascript: ViewInspections('<?php
						echo $user_id;?>')">Inspections</a>&nbsp;<?php
				} ?>
		</td><?php        
	} ?>
    </tr>
<?php
		} // end of while
	} // end of good query
} // end of recs > 0
?>
</table>
<table id="navBot" style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
    <tr style="vertical-align: bottom">
    	<td style="width: 400px; height: 40px">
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
    	<td style="width: 400px; text-align: center"><a href="javascript: SubmitIt('cancel')">Back</a></td>
    	<td style="width: 400px; text-align: center"><a href="#top">Top</a></td>
    	<td style="width: 400px; text-align: right">
            <input type="submit" name="cmdFirstBottom" id="cmdFirstBottom" 	value="|<" />&nbsp;
            <input type="submit" name="cmdPrevBottom" 	id="cmdPrevBottom" 	value="<" />&nbsp;
            <input type="submit" name="cmdNextBottom" 	id="cmdNextBottom" 	value="&gt;" />&nbsp;
            <input type="submit" name="cmdLastBottom" 	id="cmdLastBottom" 	value="&gt;|" />
        </td>
    </tr>
</table>

<script type="text/javascript">
	var beg = <?php echo $start;?>;
	var num = <?php echo $totalrecs;?>;
	var lim = <?php echo $limit;?>;
	
	if (num > 0) {
		document.getElementById("navTop").style.display = "block";
		document.getElementById("navBot").style.display = "block";
	} else {
		document.getElementById("navTop").style.display = "none";
		document.getElementById("navBot").style.display = "none";
	}
	
	if (beg == 0) {
		document.getElementById("cmdFirstTop").disabled = "disabled";
		document.getElementById("cmdFirstBottom").disabled = "disabled";
		document.getElementById("cmdPrevTop").disabled = "disabled";
		document.getElementById("cmdPrevBottom").disabled = "disabled";
	} else {
		document.getElementById("cmdFirstTop").disabled = false;
		document.getElementById("cmdFirstBottom").disabled = false;
		document.getElementById("cmdPrevTop").disabled = false;
		document.getElementById("cmdPrevBottom").disabled = false;		
	}
	
	if (! (beg + lim < num)) {
		document.getElementById("cmdLastTop").disabled = "disabled";
		document.getElementById("cmdLastBottom").disabled = "disabled";
		document.getElementById("cmdNextTop").disabled = "disabled";
		document.getElementById("cmdNextBottom").disabled = "disabled";
	} else {
		document.getElementById("cmdLastTop").disabled = false;
		document.getElementById("cmdLastBottom").disabled = false;
		document.getElementById("cmdNextTop").disabled = false;
		document.getElementById("cmdNextBottom").disabled = false;		
	}
		
	if (document.getElementById("saveCookie").value == 'Y') {
		document.getElementById("saveCookie").value = 'N';
		alert ("Updated cookie has been sent.  (You must have cookies enabled for it to take effect.)");
	}
	
	if (!(document.getElementById('filter').value == "Public Users")) {
		document.getElementById('relationship').value = "Any";
		document.getElementById('relList').style.display = "none";
	}

	var sType = "<?php echo $snusertype;?>";
	if (sType == "System Admin" || sType == "Client Admin" || sType == "Customer Service") {
		document.getElementById("newRow").style.display = "table-row";
	} else {
		document.getElementById("newRow").style.display = "none";
	}
	
</script>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
