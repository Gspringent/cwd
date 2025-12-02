<?php
include_once("adiInclude.php");
SessionSet(false, "adiInspectionList");

/* 
	REMEMBER: 
	$cam is forced cam, set by calling page and loaded from $_SESSION['sn_client']. 
	$filterCAM is the client currently selected on this page, if made available.
	Same for $assn & $filterCA, and $insp & filterInsp.
	$home does not have a filter field, but is collected from session if there.
	
	2022-03-14
		Report link now opens adiInspectorsReport.php as a page.
	2022-03-09
		Added link to pop-up adiInspectorsReport.php.
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2020-03-18
		If single client & admin, allow changing of inspector via pull-down in each row.
	2020-02-25
		If order is on hold, print "(On Hold)" in action column instead of link and
		  make order number link go to Order Info instead of Inspections Info.
	2017-08-02
		Added SessionSet(), verified/fixed all window.location.replace.
	2017-03-22
		PHP 7 changes reviewed by Bruce.
	2016-07-04
		Show cam alias versus cam name.
	2016-06-28
		Added area (state) to list filter. (Was only being used for inspector list.)
		Corrected various WHERE statements and other minor issues.
	2015-09-10
		Updated mysql_ functions.
	2015-05-25
		Open inspection close as page versus pop-up.
		
	2015-06-24 - Session write close.
	2015-03-06 00:03:36 - Processed by HTML_to_CSS.

	2014-03-02
		Inspections record was changed to use the user_id instead of the
		user name for insp_approved_by and insp_done_by.
		
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser window and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("Inspection List: Restricted access.");

// Navigation
PagePut("adiInspectionList.php");

// Reset orders vars.  These are reloaded if a document is selected.
$_SESSION['sn_order']	= 0;
$_SESSION['sn_insp'] 	= 0;

$un			= $_SESSION['sn_user_id'];
$ut   		= $_SESSION['sn_user_type'];
$userState 	= $_SESSION['sn_user_state'];

// PUBLIC USERS SHOULD NOT BE ON THIS PAGE.
if ($ut == "Public User" || $ut == "Insurance Agent") die("Restricted access:  Inspections");

if ($ut == "System Admin" || $ut == "Client Admin" || $ut == "Principal") $admin = true;
else $admin = false;

$aryAssignee = array();
$aryAssignee[] = array(-1, "(Select)");
$editassignee = NullPost('editassignee');
$editinspection = NullPost('editinspection');

$statusMsg 	= '';
$lnk 		= '';
$err		= '';
$msg		= '';
$totalrecs	= 0;
$action 	= NullPost('action');
$err 		= '';
$conn 		= ConnectDB();
	
$sql = '';
$cam = 0;
$camname = '';
$camalias = '';
$camstate = '';
$camstatesserviced = '';
$assn = 0;
$assnname = '';
$home = 0;

$inspector_id	= 0;
$inspector_cam	= 0;
$inspector_name	= '';
$rush = "N";

$showlist = $admin && $_SESSION['sn_client'] > 0;

if (isset($_GET['action']))	$action = $_GET['action'];
else $action = NullPost('action');

if ($action == 'newinspector'
 && strlen($editinspection) > 0 && $editinspection > 0
 && strlen($editassignee) > 0 && is_numeric($editassignee)) {
 	if ($editassignee == -1) {
		$sql = "UPDATE inspections SET "
			.	"insp_status = 0, "
			.	"insp_assigned_to = -1, "
			.	"insp_assigned_date = NULL ";
 	} else {
		$sql = "UPDATE inspections SET "
			.	"insp_status = 1, "
			.	"insp_assigned_to = " . $editassignee . ", "
			.	"insp_assigned_date = NOW() ";
	}
	$sql .=	"WHERE insp_id = " . $editinspection;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Query failed when updating inspector:\n  Error: " . mysqli_error($conn)
			. "\n  SQL: " . $sql . "\n");
		$msg = "Update failed. New inspector was not assigned.";
	} else {
		$rows = mysqli_affected_rows($conn);
		if ($rows == 0) {
			trigger_error("New inspector was not assigned. SQL was\n  " . $sql . "\n");
			$msg = "New inspector was NOT assigned.";
		} elseif ($rows == 1) {
			if ($editassignee == -1) {
				$msg = "The inspector assignment was removed.";
			} else {
				$msg = "The new inspector was assigned.";
			}
		} else {
			die($rows . " inspections were updated to " . $editassignee . "!!<br>"
				. "Do NOT attempt this again.  Contact Tech Support immediately.");
		}
	}
	$action = '';
}
if ($action == 'newinspector') die("Still newinspector"); 

// This determines if all items are to be shown or just ones for the user.
if (isset($_GET['from']))	$from = $_GET['from'];
else $from = NullPost('from');
if ($from == "main" && $admin) unset($_SESSION['sn_insp_user']);

// The session variables below are used when another page requests specific records.  If any  
// are > 0, some filters may be forced and/or their controls locked or hidden.

if ($_SESSION['sn_home'] > 0) {
	$sql = "SELECT home_id AS home, ca_id AS assn, ca_name AS assnname, "
		.	"cam_id AS cam, cam_name AS camname, cam_alias AS camalias "
		 . "FROM homes "
		 . "INNER JOIN ca1 ON home_ca = ca_id "
		 . "INNER JOIN cam ON home_cam = cam_id "
		 . "WHERE home_id = " . $_SESSION['sn_home'];
	
} elseif ($_SESSION['sn_assn'] > 0) {
	$sql = "SELECT ca_id AS assn, ca_name AS assnname, cam_id AS cam, "
		.	"cam_name AS camname, cam_alias AS camalias "
		 . "FROM ca1 "
		 . "INNER JOIN cam ON ca_cam = cam_id "
		 . "WHERE ca_id = " . $_SESSION['sn_assn'];	  

} elseif ($_SESSION['sn_client'] > 0) {
	$sql = "SELECT cam_id AS cam, cam_name AS camname, cam_alias AS camalias "
		 . "FROM cam "
		 . "WHERE cam_id = " . $_SESSION['sn_client'];
		 
} elseif (isset($_SESSION['sn_user_cam']) && $_SESSION['sn_user_cam'] > 0) {
	$sql = "SELECT cam_id AS cam, cam_name AS camname "
		 . "FROM cam "
		 . "WHERE cam_id = " . $_SESSION['sn_user_cam'];
}

if ($sql > '') {
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed to retrieve CAM and CA info:<br>Error: " . mysqli_error($conn);
		$action = '';
		
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
	}
}

if ($ut == "Inspector") {
	$inspector_id	= $_SESSION['sn_user_id'];
	$inspector_cam  = $_SESSION['sn_user_cam'];
	$inspector_name = $_SESSION['sn_user_short_name'];
	$inspector_state= $_SESSION['sn_user_state'];
	$username		= $_SESSION['sn_user_name'];
		
} else {
	
	if (isset($_SESSION['sn_insp_user']) && $_SESSION['sn_insp_user'] > 0) {
		$inspector_id = $_SESSION['sn_insp_user'];
	} else {
		$inspector_id = 0;
	}
	
	if ($inspector_id > 0) { 
		$sql = "SELECT user_name AS username, user_cam AS inspector_cam, "
			.	"user_state AS inspector_state, "
			.	"TRIM(CONCAT(user_first, ' ', user_last)) AS inspector_name "
			.	"FROM users "
			.	"WHERE user_id = " . $inspector_id;
			
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed retrieving inspector info:<br>Error: " 
				. mysqli_error($conn) . '<br>SQL: ' . $sql;
			$action = '';
			
		} elseif (mysqli_num_rows($qry) == 0) {
			mysqli_free_result($qry);
			$err = "No user info for selected inspector ID " . $inspector_id . ".";
			$action = '';
			
		} else {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
			mysqli_free_result($qry);
		} // good query
	} // inspector_id > 0
} // ut inspector


if ($showlist) {
	$sql = "SELECT user_id, CONCAT(user_first, ' ', user_last) AS asignee_name "
		.  "FROM users "
		.  "WHERE user_cam = " . $cam . " AND user_insp = 'Y' "
		.  "ORDER BY user_first, user_last";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to retrieve inspector list:\n  Error: " . mysqli_error($conn)
			. "\n  SQL: " . $sql . "\n");
		$showlist = false;
	} elseif (mysqli_num_rows($qry) == 0) {
		trigger_error("No inspectors returned:\n  SQL: " . $sql . "\n");
		$showlist = false;
		mysqli_free_result($qry);
	} else {
		while($row = mysqli_fetch_row($qry)) {
			$aryAssignee[] = array($row[0], $row[1]);
		}
		mysqli_free_result($qry);
	}
}

// set variables
if ($cam > 0)									$filterCAM = $cam;
elseif ($inspector_cam > 0)						$filterCAM = $inspector_cam;
elseif (isset($_POST['filterCAM']))				$filterCAM = $_POST['filterCAM'];
else											$filterCAM = 0;  // (All).

if ($assn > 0)									$filterCA = $assn;
elseif (isset($_POST['filterCA']))				$filterCA = $_POST['filterCA'];
elseif (isset($_SESSION['sn_insp_ca']))			$filterCA = $_SESSION['sn_insp_ca'];
else											$filterCA = 0;  // (All).

if (isset($_SESSION['sn_insp_user']))			$filterInsp = $_SESSION['sn_insp_user'];
elseif (isset($_POST['filterInsp']))			$filterInsp = $_POST['filterInsp'];
else  											$filterInsp = 0;	// Any

if (isset($_GET['fltr']))						$filter = $_GET['fltr']; 
elseif (isset($_POST['filter']))				$filter = $_POST['filter'];
elseif (isset($_SESSION['sn_insp_f0']))			$filter = $_SESSION['sn_insp_f0'];
elseif (isset($_COOKIE['ADI_insp_filter']))		$filter = $_COOKIE['ADI_insp_filter'];
elseif ($assn > 0 || $home > 0)					$filter = "All";
else  											$filter = "All Pending";

if (isset($_POST['area']))						$area = $_POST['area'];
elseif (isset($_SESSION['sn_insp_f1']))			$area = $_SESSION['sn_insp_f1'];
elseif (isset($_COOKIE['ADI_insp_area']))		$area = $_COOKIE['ADI_insp_area'];
elseif ($filterCAM > 0)							$area = "All States Serviced";
else											$area = "Anywhere";

if (isset($_POST['sort'])) 						$sort = $_POST['sort'];
elseif (isset($_SESSION['sn_insp_sort']))		$sort = $_SESSION['sn_insp_sort'];
elseif (isset($_COOKIE['ADI_insp_sort_type'])) 	$sort = $_COOKIE['ADI_insp_sort_type'];
else 											$sort = "Status";

if (isset($_POST['direction'])) 				$direction = $_POST['direction'];
elseif (isset($_SESSION['sn_insp_dir']))		$direction = $_SESSION['sn_insp_dir'];
elseif (isset($_COOKIE['ADI_insp_sort_dir']))	$direction = $_COOKIE['ADI_insp_sort_dir'];
else											$direction = "Descending";

if (isset($_POST['searchType']))				$searchType = $_POST['searchType'];
elseif (isset($_SESSION['sn_insp_s1']))			$searchType = $_SESSION['sn_insp_s1'];
else 											$searchType = 'Number';

if (isset($_POST['searchFor']))					$searchFor = NullPost('searchFor');
elseif (isset($_SESSION['sn_insp_s2']))			$searchFor = $_SESSION['sn_insp_s2'];
else 											$searchFor = '';

$start 		= NullPost('start', 0);
$limit 		= NullPost('limit', 25);
$saveCookie = NullPost('saveCookie', "N");

if (isset($_POST['CAMSort']))					$CAMSort = 'Y';
else											$CAMSort = 'N';

if ($filter != "All" && $filter != "All Pending") {
	if ($sort == "Status") $sort = "Order Date";
}

$aryFilter = array();
	$aryFilter["All"] = "1 = 1";
	$aryFilter["All Pending"] 	= '(insp_status < 5 OR '
		.	'(NOT insp_status = 9 AND insp_report = "P"))';
								
	$aryFilter["Rush Pending"] 	= 'ord_rush = "Y" AND (insp_status < 5 OR '
		.	'(NOT insp_status = 9 AND insp_report = "P"))';
		
	if (!$filterInsp > 0) {
		$aryFilter["New"] 		= "insp_status = 0";
	}
	$aryFilter["Assigned"] 		= "insp_status = 1";
	$aryFilter["Report Due"]	= "(insp_status > 1 AND insp_status < 9 AND insp_report = 'P')";
	$aryFilter["Completed"] 	= "(insp_status = 5 AND NOT insp_report = 'P')";
	$aryFilter["Cancelled"] 	= '(insp_status = 9 OR ord_status = "Cancelled")';

if ($filterInsp > 0) {
	$aryFilter["Ever Assigned"]  = "insp_assigned_to = " . $filterInsp;
	$aryFilter["Ever Completed"] = "insp_done_by = " . $filterInsp;
}

$aryCAMStates = array();
$CAMStates = '';
$InspStates = '';

if ($err == '') {
	$sql = "SELECT cam_states_serviced FROM cam";
	if ($filterCAM > 0) $sql .= " WHERE cam_id = " . $filterCAM;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not get states from cam:<br>Err: " . mysqli_error($conn)
			. '<br>SQL: ' . $sql;
	} else {
		while ($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			if ($cam_states_serviced > '') 	$txt = $cam_states_serviced;
			else 							$txt = '';
			if ($txt > '') {
				$ary = explode(",", $txt);
				foreach ($ary as $st) {
					$aryCAMStates[] = trim($st);
				}
			}
		}
		mysqli_free_result($qry);
	}
}

if (count($aryCAMStates) > 0) {
	// remove duplicates and alphabetise the array.
	$ary = array_unique($aryCAMStates);
	sort($ary);
	
	// create the new array and the sql wheres.
	$aryCAMStates = array();
		
	foreach ($ary as $st) {
		$CAMStates .= 'OR home_state = "' . $st . '" ';
		$InspStates .= 'OR user_state = "' . $st . '" ';
		$aryCAMStates[] = $st;
	}
	if ($CAMStates > '') {
		$CAMStates = '(' . substr($CAMStates, 3) . ')';
		$InspStates = '(' . substr($InspStates, 3) . ')';
	}
}
	
if ($filterCAM == 0) $aryArea = array("Anywhere");
else $aryArea = array("All States Serviced");

foreach ($aryCAMStates as $st) {
	$aryArea[] = $st;
}

// Inspector pick list.
$aryInspectors = array(0 => "Anyone", -1 => "--");

if ($inspector_id == 0) {
	$sql = "SELECT user_id AS id, "
		.	"TRIM( CONCAT( TRIM(CONCAT(user_first, ' ', user_middle)), ' ', user_last ) )"
		.	" AS inspector "
		.  "FROM users "
		.  "WHERE user_id > 2 AND user_insp = 'Y'";
		
	if ($filterCAM > 0) {
		$sql .= " AND (user_cam IS NULL OR user_cam = " . $filterCAM . ')';
		if ($InspStates > '') $sql .= " AND " . $InspStates;
		
	} elseif ($area != "Anywhere" && $area != "States Serviced") {
		$sql .= ' AND user_state = "' . $area . '"';
	}
	
	$sql .= " ORDER BY user_first, user_middle, user_last";
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed to retrieve inspector list:<br>Err: " . mysqli_error($conn)
			. "<br>SQL: " . $sql;
	} else {
		while ($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			$aryInspectors[$id] = $inspector;
		}
		mysqli_free_result($qry);
	}
}

$arySort = array();
if ($filter == "All" || $filter == "All Pending") {
	$arySort["Status"]  		= "insp_status ASC, insp_ord_id ASC";
}
	$arySort["Completed Date"]	= "insp_done_date DESC, insp_ord_number ASC";
	$arySort["Order Number"]	= "insp_ord_number ASC";
	$arySort["Order Date"] 		= "ord_entered_time DESC";
	$arySort["Payment Date"]	= "ord_payment_time DESC";
	$arySort["Cancelled Date"]	= "insp_cancelled_date DESC";

if ($filterInsp < 1) {
	$arySort["Assigned To"]		= "assign_to_name ASC, insp_status ASC, ord_number ASC";
	$arySort["Done By"]			= "done_by_name ASC, insp_status ASC, ord_number ASC";
}
if ($assn == 0 && $home == 0) {
	$arySort["Association"] 	= "ca_alias ASC, home_street ASC, home_house ASC, home_unit ASC";
}
if ($home == 0) { 
	$arySort["Home Address"]	= "home_street ASC, home_house ASC, home_unit ASC";
	$arySort["City"]			= "home_city ASC, home_street ASC, home_house ASC, home_unit ASC";
}

$aryDir = array("Ascending", "Descending");

$arySearch = array();
	$arySearch["Order Number"]	= "insp_ord_number";
	
if ($home == 0) {
	$arySearch["Street Number"]	= "home_house";
	$arySearch["Street Name"]	= "home_street";
	$arySearch["Unit"]			= "home_unit";
	$arySearch["City"]			= "home_city";
}

$aryLimit = array(5, 10, 25, 50, 100);

// set default sort for initial load.
if (!isset($_POST['action']) && $sort != "Status") {
	if ($cam == 492) $sort = "Payment Date";
	else $sort = "Order Date";
	$direction = "Descending";
}

// Save session vars	
$_SESSION['sn_insp_cam']	= $filterCAM;
$_SESSION['sn_insp_ca']		= $filterCA;
$_SESSION['sn_insp_f0'] 	= $filter;
$_SESSION['sn_insp_name'] 	= $filterInsp;
$_SESSION['sn_insp_f1'] 	= $area;
$_SESSION['sn_insp_sort'] 	= $sort;
$_SESSION['sn_insp_dir']	= $direction;
$_SESSION['sn_insp_s1'] 	= $searchType;
$_SESSION['sn_insp_s2']		= $searchFor;
$_SESSION['sn_insp_user']	= $inspector_id;

if ($err == '' && ($action == '' || $action == "upload")) {
	// Get total number of records in set.
	// Build the SQL statement.
	$sql = 'SELECT COUNT(inspections.insp_id) AS NumRecs '
		.  'FROM inspections '
		.  'INNER JOIN cam ON inspections.insp_cam = cam.cam_id '
		.  'INNER JOIN ca1 ON inspections.insp_ca = ca1.ca_id '
		.  'INNER JOIN orders ON inspections.insp_ord_id = orders.ord_id '
		.  'INNER JOIN homes ON inspections.insp_home_id = homes.home_id ';
		
//		.  'LEFT JOIN users AS u1 ON inspections.insp_assigned_to = u1.user_id '
//		.  'LEFT JOIN users AS u2 ON inspections.insp_done_by = u2.user_id ';
	
	// Build WHERE statement.  First group applies to ALL settings.  
	//	Second only when search is requested.
	
// APPLIES TO ALL - EVEN SEARCHES.
	$where = "";
	if ($cam > 0) {
//		echo $cam;
		$where = addWhere("insp_cam = " . $filterCAM, $where);
	}
		
	if (isset($_SESSION['sn_insp_user']) && $_SESSION['sn_insp_user'] > 0) {
		$id = $_SESSION['sn_insp_user'];
		if ($filter != 'Ever Assigned' && $filter != "Ever Completed") {
			$where = addWhere('(insp_assigned_to = ' . $id . ' OR '
				. '(insp_done_by IS NOT NULL AND insp_done_by = ' . $id . '))', $where);
		}
	}
	
	if ($searchFor > '') {
		$where = addWhere($arySearch[$searchType] 
			. ' LIKE "%' . $searchFor . '%"', $where);
			
	} else {
		// ONLY APPLIES IF NOT A SEARCH
		
		$where = addWhere($aryFilter[$filter], $where);
		
		// special for CMG - Myles does not want if not paid.	
		if ($cam == 492 && $filter != "Ever Assigned" && $filter != "Ever Completed") {		
			$where = addWhere('NOT ord_status = "Payment"', $where);
		}
		
		// In case order was cancelled but Inspection was not.
		if ($filter != "All" && $filter != "Cancelled" 
		&& $filter != "Ever Assigned" && $filter != "Ever Completed") {
			$where = addWhere('NOT ord_status = "Cancelled"', $where);
			$where = addWhere('NOT ord_status = "Delivered"', $where);
			$where = addWhere('NOT ord_status = "Refund Due"', $where);
		} 
		
		if ($cam == 0 && $filterCAM > 0)	$where = addWhere("insp_cam = " . $filterCAM, $where);
				
		if ($home > 0)	{
			$where = addWhere("insp_home_id = " . $home, $where);
		} elseif ($assn > 0) {
			$where = addWhere("insp_ca = " . $assn, $where); 
		} elseif ($filterCA > 0) {
			$where = addWhere("insp_ca = " . $filterCA, $where);
		} elseif ($area == "Anywhere" || $area == "All States Serviced") {
			// don't add to filter
		} else {
			$where = addWhere("home_state = '" . $area . "'", $where);
		}
		
		if ($inspector_id == 0 && $filterInsp > 0) {
			$where = addWhere("(insp_assigned_to = " . $filterInsp
			. ' OR (insp_done_by IS NOT NULL AND insp_done_by = ' . $filterInsp . "))", $where);
		}
	}

// echo $where;

	$sql .= $where;

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve record count.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support with this message:<br>" 
		. "Error: " . mysqli_error($conn) . '<br>SQL was: ' . $sql;
		
	} else {
		// Get the data.
		$row = mysqli_fetch_row($qry);
		$totalrecs = $row[0];
	}
	
	// Set new start value.
	if (isset($_POST['cmdFirstTop']) || isset($_POST['cmdFirstBottom'])) 	$start = 0;
	if (isset($_POST['cmdLastTop'])  || isset($_POST['cmdLastBottom'])) 	$start = $totalrecs - $limit;
	if (isset($_POST['cmdNextTop'])  || isset($_POST['cmdNextBottom'])) 	$start = $start + $limit;
	if (isset($_POST['cmdPrevTop'])  || isset($_POST['cmdPrevBottom']))		$start = ($start - $limit) - 1;
	if ($start > $totalrecs) $start = $totalrecs - $limit;
	if ($start < 0) 		 $start = 0;
	
	// Update Cookie
	if ($saveCookie == 'Y') {
		setcookie("ADI_orders_filter", 		$filter, 	time()+500000);
		setcookie("ADI_orders_area", 		$area, 		time()+500000);
		setcookie("ADI_orders_sort_type", 	$sort, 		time()+500000);
		setcookie("ADI_orders_sort_dir", 	$direction, time()+500000);
		$saveCookie = 'N';
	}
	
	if ($action == "upload") {
		$order = $_POST['selectedOrder'];
		$_SESSION['sn_order'] = $order;
	}

} else {
	
	if ($action == "cancel") {
		unset($_SESSION['sn_insp_cam']);
		unset($_SESSION['sn_insp_ca']);
		unset($_SESSION['sn_insp_f0']);
		unset($_SESSION['sn_insp_f1']);
		unset($_SESSION['sn_insp_f2']);
		unset($_SESSION['sn_insp_sort']);
		unset($_SESSION['sn_insp_dir']);
		unset($_SESSION['sn_insp_s1']);
		unset($_SESSION['sn_insp_s2']);
//		unset($_SESSION['sn_insp_user']);
		$lnk = PagePop();
		
	} elseif ($action == "orderinfo") {
		$_SESSION['sn_order'] = NullPost('selectedOrder', 0);
		if ($_SESSION['sn_order'] > 0) $lnk = "adiOrderInfo.php";
	
	} elseif ($action == "closeinsp") {
		$_SESSION['sn_insp'] = NullPost('selectedInsp', 0);
		if ($_SESSION['sn_insp'] > 0) $lnk = "adiInspectionClose.php";
		
	} else {
		$_SESSION['sn_insp'] = NullPost('selectedInsp', 0);
		if ($_SESSION['sn_insp'] > 0) $lnk = "adiInspectionInfo.php";
	}
	
	$action = "goto";
}


$camname = HTMLPrep($camname);
$camalias = HTMLPrep($camalias);
$assnname = HTMLPrep($assnname);

mysqli_close($conn);

if (!isset($_SESSION['sn_insp_user'])) $sninspuser = -1;
else $sninspuser = $_SESSION['sn_insp_user'];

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
<!--hide

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var msg = "<?php echo $msg;?>";

// alert(actn + " " + lnk);

if (msg > '') alert(msg);

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function Assign(insp)
{
	var url = "adiInspectionAssign.php?insp=" + insp;
	var params = "toolbar=0, location=0, directories=0, status=0, menubar=0, scrollbars=1, "
			+ "resizable=1, width=500, height=350, top=200, left=400"; 
	window.open(url, "Assign", params);
}

function ChangedAssignee(id, assigned)
{
	if (id == undefined) return;
	if (assigned == undefined) return;
	document.getElementById('editassignee').value = assigned;
	document.getElementById('editinspection').value = id;
	SubmitIt('newinspector');
}

function ChangedFilter()
{
	document.getElementById("sort").value = "Date";
	var ord = document.getElementById("filter").value;
	
	if (ord == "Completed" || ord == "Cancelled" || ord == "All") {
		document.getElementById("direction").value = "Descending";
	} else {
		document.getElementById("direction").value = "Ascending";
	}
	document.getElementById("start").value = 0;
	ChangedOther();
}

function ChangedInspector()
{
	var val1 = document.getElementById('filterInsp').value;
	var val2 = document.getElementById('filter').value;
	
	if (val1 == 0 && (val2 == "Ever Assigned" || val2 == "Ever Completed")) {
		document.getElementById('filter').value = "All Pending";
		ChangedFilter();
	} else {
		SubmitIt('');
	}
}

function ChangedOther()
{
	document.getElementById("start").value = 0;
	SubmitIt(''); 
}

function ChangedSearchFor()
{
	var txt = document.getElementById("searchFor").value;
	txt = txt.replace('"','');
	document.getElementById("searchFor").value = txt;
	document.getElementById("start").value = 0;
	SubmitIt(''); 
}

function ChangedSearchType()
{
	var txt = document.getElementById("searchFor").value;
	if (txt > '') SubmitIt('');
}

function ChangedSort()
{
	document.getElementById("start").value = 0;
	SubmitIt(''); 
}

function ChangedSortBy()
{
	srt = document.getElementById("sort").value;
	if (srt == "Completed Date" || srt == "Order Date" || srt == "Cancelled Date") {
		document.getElementById("direction").value = "Descending";
	} else {
		document.getElementById("direction").value = "Ascending";
	}
		
	document.getElementById("start").value = 0;
	SubmitIt(''); 
}

function ClearSearch()
{
	var old = document.getElementById('searchFor').value;
	if (old > '') {
		document.getElementById('searchFor').value=''; 
		SubmitIt(''); 
	}
}

function CreateReport()
{
	alert("Under development");
}

function Inspect(insp)
{
	if (insp == undefined) return;
	if (insp > 0) {
		document.getElementById("selectedInsp").value = insp;
		SubmitIt('closeinsp');
	}
}

function Order(id)
{
//	alert(id);
	document.getElementById("selectedOrder").value = id;
	SubmitIt('orderinfo');
}

function Report(id)
{
	document.getElementById("selectedOrder").value = id;
	SubmitIt('upload');
}

function RestoreDefaults()
{
	document.getElementById('sort').value = "<?php 
	if (isset($_COOKIE['ADI_insp_sort_type'])) 		echo $_COOKIE['ADI_insp_sort_type'];
	else	 										echo "Status"; ?>";
	
	document.getElementById('direction').value = "<?php
	if (isset($_COOKIE['ADI_insp_sort_dir']))		echo $_COOKIE['ADI_insp_sort_dir'];
	else											echo "Ascending"; ?>";
	
	document.getElementById('filter').value = "<?php 
	if (isset($_COOKIE['ADI_insp_filter']))			echo $_COOKIE['ADI_insp_filter'];
	else 											echo "All Pending"; ?>";

	document.getElementById('area').value = "<?php 
	if (isset($_COOKIE['ADI_insp_area']))			echo $_COOKIE['ADI_insp_area'];
	else 											echo "All States"; ?>";
	
	document.getElementById('filterCA').value 		= 0;
	document.getElementById('filterCAM').value		= 0;
	document.getElementById('searchType').value 	= "Number";
	document.getElementById('searchFor').value 		= '';
	document.getElementById('start').value			= 0;
	document.getElementById('limit').value			= 10;
	
	SubmitIt(''); 
}

function SaveSettings()
{
	document.getElementById("saveCookie").value = "Y";
	SubmitIt(''); 
}

function Selected(id)
{
	document.getElementById("selectedOrder").value = id;
	SubmitIt('selected'); 
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	if (actn > ' ') document.getElementById('action').value = actn;
	else document.getElementById('action').value = "";
	EnableAllControls(document.adiInspectionList);
	document.adiInspectionList.submit();	
}

function View(id)
{
	if (id == undefined) return;
	document.getElementById('selectedInsp').value = id;
	SubmitIt('insp');
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">

</style>

</head>
<body>
<div class="container"> 

<form name="adiInspectionList" action="adiInspectionList.php" method="post">
<?php 
	$txt = $filter . " Inspections";
	if ($home > 0) $txt .= " for Home";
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
<input type="hidden" name="saveCookie" 		id="saveCookie" 	value="<?php echo $saveCookie;?>" />
<input type="hidden" name="oldStatus"		id="oldStatus" />
<input type="hidden" name="newStatus"		id="newStatus" />
<input type="hidden" name="selectedOrder" 	id="selectedOrder" />
<input type="hidden" name="inspector_id"	id="inspector_id" 	value = "<?php echo $inspector_id;?>" />
<input type="hidden" name="from"			id="from"			value="<?php echo $from;?>" />
<input type="hidden" name="selectedInsp" 	id="selectedInsp" />
<input type="hidden" name="editinspection"	id="editinspection" />
<input type="hidden" name="editassignee"	id="editassignee" />


<table style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px; margin-top:10px">
    <tr style="vertical-align: top"><td>
    	<table style="border-style: none; border-spacing: 1px; padding: 0px"><?php
		
		// DO NOT SHOW CLIENT LIST TO ANYONE BUT SYSTEM ADMINS
		if ($cam > 0) { ?>
			<tr>
            	<td colspan="4" class="largerblue" style="height: 35px; vertical-align: top">
                	<?php echo $camalias;?>
                    <input type="hidden" name="filterCAM" id="filterCAM" 
                    	value="<?php echo $filterCAM;?>" />
                </td>
            </tr><?php
			
		}

		if ($assn > 0) { ?>
			<tr>
            	<td colspan="4" style="height: 30px; vertical-align: top">
                	<span style="font-size: larger"><b><?php echo $assnname;?></b></span>
					<input type="hidden" name="filterCA" id="filterCA" 
                    	value="<?php echo $filterCA;?>" />
                </td>
			</tr><?php
			
		}
		
		if ($sninspuser > 0) { ?>
			<tr>
            	<td colspan="4" style="height: 30px; vertical-align: top">
                	<input type="hidden" name="inspector_id" id="inspector_id" 
                    	value="<?php echo $inspector_id;?>" />
                	<span style="font-size: larger"><b><?php 
						echo "Inspector:&nbsp;&nbsp;" . $inspector_name;?></b></span>
                </td>
            </tr><?php
		}
		
        if (!$cam > 0) {
			if ($ut == "System Admin") { ?>
            <tr id="camRow">
                <td style="height: 25px">Client</td>
                <td colspan="3">
                    <select name="filterCAM" id="filterCAM" onchange="javascript: ChangedOther()" >
                    	<option value = "0" <?php if ($filterCAM == 0) 
							echo 'selected="selected"';?> >(All)
                        </option><?php         
			$mySQL = "SELECT DISTINCT insp_cam, cam_alias, "
					. "IF(cam_active = 'N', 'Inactive', 'Active') "
				   . "FROM inspections INNER JOIN cam ON insp_cam = cam_id "
				   . "ORDER BY cam_active DESC, cam_alias ASC";
			OptionGroupsFromQuery($mySQL, 0, 1, $filterCAM, 2);	?>

                    </select>&nbsp;&nbsp;
                </td>
            </tr><?php
			
			} else { ?>
			<tr style="display:none">
            	<td colspan="4">
                    <input type="hidden" name="filterCAM" id="filterCAM" value="0" />
                </td>
            </tr><?php
			}
		}
	
		// ONLY SHOW INSPECTORS	ASSOCIATIONS THEY HAVE DONE INSPECTIONS FOR.
		if (!$assn > 0) { ?>
            <tr id="assnRow">
                <td style="height: 25px">Assn.</td>
                <td colspan="3">
                    <select name="filterCA" id="filterCA" onchange="ChangedOther()" >
                        <option value = "0" <?php if ($filterCA == 0) 
							echo 'selected="selected"';?> >(All)</option><?php
							
			$mySQL = "SELECT DISTINCT insp_ca, ca1.ca_alias, "
				.	"IF(ca_active = 'N', 'Inactive', 'Active') AS Active "
				.	"FROM inspections INNER JOIN ca1 ON insp_ca = ca_id ";
				
			$where2 = 'WHERE NOT ca1.ca_inspections_enable = "N"';
				
			if ($filterCAM > 0) { 
				$where2 = addWhere("ca_cam = " . $filterCAM, $where2);
			}

			$mySQL .= $where2 . " ORDER BY ca_active DESC, ca_alias ASC";
		
			OptionGroupsFromQuery($mySQL, 0, 1, $filterCA, 2);?>
        
                    </select>
                </td>
            </tr>
<?php } 
		if ($sninspuser < 1) { ?>
        	<tr>
                <td style="height: 25px">Inspector&nbsp;</td>
                <td colspan="3">
                    <select name="filterInsp" id="filterInsp" onchange="javascript: ChangedInspector()" >
                    <?php OptionsFromArray2($aryInspectors, $filterInsp); ?>
                	</select>
                </td>
            </tr><?php
		} ?>
        
        	<tr><td colspan="4" style="height: 10px"></td></tr>
            <tr>
                <td style="height: 25px">Show&nbsp;</td>
                <td>
                    <select name="filter" id="filter" onchange="javascript: ChangedFilter()" >
                    <?php OptionsFromArray3($aryFilter, $filter); ?>
                    </select>&nbsp;&nbsp;<?php 
                    if ($home == 0 && $assn == 0 && count($aryCAMStates) > 1) echo 'from&nbsp;';?>
                </td>
                <td colspan="2">
				<?php if ($home == 0 && $assn == 0 && count($aryCAMStates) > 1) {	?> 
                    <select name="area" id="area" onchange="javascript: ChangedOther()" >
                    <?php OptionsFromArray($aryArea, $area);?>
                    </select>
                <?php } else {	?>
                	<input type="hidden" name="area" id="area" value="<?php echo $area;?>" />
                <?php }	?>
                	&nbsp;&nbsp;
                </td>
            </tr>
            
            <tr>
                <td style="height: 25px">Sort By&nbsp;</td>
                <td>
                    <select name="sort" id="sort" onchange="javascript: ChangedSortBy()" >
                    <?php OptionsFromArray3($arySort, $sort); ?>
                    </select>&nbsp;&nbsp;
                </td>
                <td colspan="2">
                    <select name="direction" id="direction" onchange="javascript: ChangedOther()" >
                        <option value="Ascending"<?php if ($direction == "Ascending") echo ' selected="selected"';?>>Ascd</option>
                        <option value="Descending"<?php if ($direction == "Descending") echo ' selected="selected"';?>>Desc</option>
                    </select>&nbsp;&nbsp;
<?php if ($filterCAM == 0) {	?>
				&nbsp;&nbsp;Include CAM&nbsp;
                <input type="checkbox" name="CAMSort" id="CAMSort" onclick="javascript: ChangedOther()" <?php if ($CAMSort == 'Y') echo 'checked="checked" ';?> />
<?php }	?>                                
                </td>
            </tr>
            <tr id="searchLine">
                <td style="height: 25px">Search&nbsp;</td>
                <td>
                    <select name="searchType" id="searchType" onchange="ChangedSearchType()" >
                    <?php OptionsFromArray3($arySearch, $searchType); ?>
                    </select>&nbsp;&nbsp;
                </td>
                <td>
                    <input type="text" name="searchFor" id="searchFor" size="16" value="<?php echo $searchFor; ?>" onchange="ChangedSearchFor()" />&nbsp;&nbsp;
                </td>
                <td>
                   <a href="#" onclick="javascript: ClearSearch()">Clear Search</a>
                </td>
            </tr>
            <tr><td colspan="4" style="height: 10px"></td></tr>
            <tr>
                <td style="height: 25px">Recs/Page&nbsp;</td>
                <td>
                    <select name="limit" id="limit" onChange="SubmitIt('')">
                    <?php OptionsFromArray($aryLimit, $limit);?>
                    </select>&nbsp;&nbsp;
                </td>
                <td colspan="2">Starting at&nbsp;
                    <input type="text" name="start" id="start" size="2" value="<?php 
						echo $start;?>" onchange="SubmitIt('')" />
                </td>
            </tr>
            </table>
        </td>
        
        <td style="vertical-align: top">
        	<table style="border-style: none; float:right">
        		<tr><td style="text-align:left">
        				<a href="adiInspectorsReport.php">Inspectors' Report</a>
        			</td>
        		</tr>
        	<?php
				if (PagePrevGet() != "adiMain.php") { ?>
    			<tr><td style="text-align: left"><a href="javascript: SubmitIt('cancel')">Back</a></td></tr><?php
				} ?>
        		<tr><td style="text-align: left"><a href="javascript: SubmitIt('')">Refresh List</a></td></tr>
        		<tr><td style="text-align: left"><a href="javascript: SaveSettings()">Save These Settings</a></td></tr>
        		<tr><td style="text-align: left"><a href="javascript: RestoreDefaults()">Restore Defaults</a></td></tr>
        		<tr><td style="text-align: left"><a href="javascript: SubmitIt('cancel')">Main Menu</a></td></tr>
                <tr><td style="height: 20px"></td></tr>
                <tr><td style="background:#F9F; text-align: left"><span style="font-size: smaller">Pending Rush Order</span></td></tr>
                <tr><td style="background:#FF9; text-align: left"><span style="font-size: smaller">Pending 7+ Days</span></td></tr>
                <tr><td style="background:#9FF; text-align: left"><span style="font-size: smaller">Awaiting Report</span></td></tr>
            </table>
        </td>
    </tr>
</table>

<table id="navTop" style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
	<tr>
        <td style="height: 45px; text-align: left">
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
        	<input type="submit" name="cmdFirstTop" id="cmdFirstTop" 	value="|<" />&nbsp;
        	<input type="submit" name="cmdPrevTop" 	id="cmdPrevTop" 	value="<" />&nbsp;
        	<input type="submit" name="cmdNextTop" 	id="cmdNextTop" 	value=">" />&nbsp;
        	<input type="submit" name="cmdLastTop" 	id="cmdLastTop" 	value=">|" />
        </td>
    </tr>
</table>

<?php 
if ($totalrecs == 0) { ?>
  <p align="center">There are no inspections matching your search criteria.</p><?php
  
} else { ?>

<table class="main" style="width: 99%; border: 1px solid; border-spacing: 0px; padding: 0px">
	<tr>
		<th>&nbsp;Inspection&nbsp;</th>
		<th style="text-align: center">&nbsp;Action</th>
        
<?php 	if ($filterCAM < 1) { ?>
			<th>&nbsp;CAM&nbsp;</th><?php
		} ?>

        <th>&nbsp;Ordered&nbsp;</th>
        <th>&nbsp;Paid&nbsp;</th>
<?php
		if ($filter == "All" || $filter == "All Pending") { ?>
			<th>&nbsp;Status&nbsp;</th><?php
		}
		if ($filter != "New") { ?>
			<th>&nbsp;Assigned To&nbsp;</th><?php
		}
		if ($filter == "Completed" || $filter == "Cancelled" || $filter == "All") { ?>	        
        	<th>&nbsp;Compl'd&nbsp;</th>
			<th>&nbsp;Report&nbsp;</th><?php
		}	?>
        
        <th>&nbsp;Association&nbsp;</th>
        <th>&nbsp;Home Address&nbsp;</th>
        <th>&nbsp;City&nbsp;</th>
    </tr>
    
<?php    
    $conn = ConnectDB(); 
	
	$sql = 'SELECT inspections.*, '
	    . 	'orders.ord_id, orders.ord_status, orders.ord_entered_time, orders.ord_payment_time, '
		.	'orders.ord_payment_received, '
		.	'orders.ord_rush, orders.ord_inspect, homes.home_house, homes.home_street, '
		.	'homes.home_unit, homes.home_city, homes.home_state, cam.cam_code, ca1.ca_alias, '
		.	'TRIM(CONCAT(u1.user_first, " ", u1.user_last)) AS assign_to_name, '
		.	'TRIM(CONCAT(u2.user_first, " ", u2.user_last)) AS done_by_name '
		.  'FROM inspections '
		.  'INNER JOIN orders ON inspections.insp_ord_id = orders.ord_id '
		.  'INNER JOIN cam ON inspections.insp_cam = cam.cam_id '
		.  'INNER JOIN ca1 ON inspections.insp_ca = ca1.ca_id '
		.  'INNER JOIN homes ON inspections.insp_home_id = homes.home_id '
		.	'LEFT JOIN users AS u1 ON inspections.insp_assigned_to = u1.user_id '
		.	'LEFT JOIN users AS u2 ON inspections.insp_done_by = u2.user_id ';
		  
    $sql .= $where;
    
	$str = '';
    if ($CAMSort == 'Y') $str = " ORDER BY cam_code ASC, " . $arySort[$sort];
	if ($str > '') $str .= ', ' . $arySort[$sort];
	else $str = " ORDER BY " . $arySort[$sort];
    if ($direction == "Ascending") $str = str_replace(" DESC", " ASC", $str);
    else $str = str_replace(" ASC", " DESC", $str);
    $sql .= $str;
    
    $sql .=	" LIMIT " . $start . "," . $limit;

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = mysqli_error($conn);
		mysqli_close($conn);
		$txt = "Could not retrieve orders.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;" 
		. $txt . '<br>' . $sql;
		die($txt);
	} else {
		// Get the data.
		while ($row = mysqli_fetch_assoc($qry)) {
			extract($row); ?>

<!-- NOTE:  Row background color should change if pending rush or pending report. -->
	<tr <?php
			if ($ord_rush == 'Y' && $insp_status < 5 || ($insp_status != 9 && $insp_report == "P")) 
				echo ' style="background-color:#F9F"';
			elseif (($insp_status < 5 || ($insp_status != 9 && $insp_report == "P")) 
				&& $ord_payment_received != "N" 
				&& GoodDate($ord_payment_time) 
				&& strtotime($ord_payment_time . " + 7 days") < time()) 
				echo ' style="background-color:#FF9"';
			elseif ($insp_report == "P" && $insp_status < 9) 	
				echo ' style="background-color:#9FF"'; ?>>
                
		<td style="height: 20px">&nbsp;<?php
			if ($ord_status == "On Hold" || $ord_status == "Payment" || $ord_status == "Manual Form") { ?>
				<a href="javascript: Order('<?php echo $ord_id;?>')"><?php
					echo $insp_ord_number;?></a><?php 
			} else { ?>
				<a href="javascript: View('<?php echo $insp_id;?>')"><?php 
					echo $insp_ord_number;?></a><?php
			} ?>
			&nbsp;
        </td>
		<td style="text-align: center">&nbsp;<?php
			if ($ord_status == "On Hold" || $ord_status == "Payment" || $ord_status == "Manual Form") {
				echo '<span style="color:red">(On Hold)</span>';
			} else {
				if ($insp_status == 0) {
					echo '<a href="javascript: Assign(' . "'" . $insp_id . "'" . ')">Assign</a>'; 
				} elseif ($insp_status == 1) {
					echo '<a href="javascript: Inspect(' . "'" . $insp_id . "'" . ')">Enter</a>';
				} elseif ($insp_report == "P" && ($insp_status == 3 || $insp_status == 5)) {
					echo '<a href="javascript: Report(' . "'" . $ord_id . "'" . ')">Report</a>';
				} else {
					echo '--'; 
				}
			} ?>&nbsp;
        </td><?php
		
		if ($filterCAM < 1) {	?>
    		<td>&nbsp;<?php echo $cam_code;?>&nbsp;</td>
<?php	}	?>

        <td>&nbsp;<?php echo date('m-d-y', strtotime($ord_entered_time));?>&nbsp;</td>
        <td>&nbsp;<?php
			if (GoodDate($ord_payment_time)) echo date('m-d-y', strtotime($ord_payment_time));
			else echo '--';?>&nbsp;
        </td>
        
<?php	if ($filter == "All" || $filter == "All Pending") {	?>
        	<td>&nbsp;<?php 
			switch ($insp_status) {
				case 0: $txt = "New";			break;
				case 1: $txt = "Assigned";		break;
				case 3: 
					if ($insp_report == "P") {
						$txt = "Report Due";
					} else {
						$txt = "Completed";
					}
					break;
				case 5: 
					if ($insp_report == "P") {
						$txt = "Report Due";
					} else {
						$txt = "Completed";
					}
					break;
				case 9: $txt = "Cancelled";	 	break;
				default: $txt = "(Bad Status)";	break;
			}
			echo $txt;	?>
            &nbsp;
            </td>
<?php 	}	?>	
		
<?php	if ($filter != "New") { 
			if ($showlist && $insp_status < 3) { ?>
		        <td>
		            <select name="new_inspector" id="new_inspector" 
		            	onchange="ChangedAssignee(
		            		<?php echo $insp_id;?>, this.value)"><?php
		                OptionsFromSubArray3($aryAssignee, $insp_assigned_to); ?>
		            </select>
			    </td><?php
			} else { ?>
				<td>&nbsp;<?php echo $assign_to_name;?>&nbsp;</td><?php
			}
		}	?>
        
<?php	if ($filter == "Completed" || $filter == "Cancelled" || $filter == "All") {	?>        
            <td>&nbsp;<?php 
                if (!GoodDate($insp_done_date)) echo '&nbsp;';
                else echo date('m-d-y', strtotime($insp_done_date));?>
                &nbsp;
            </td>
            <td style="text-align: center"><?php echo $insp_report;?></td>
<?php	}	?>        
        
        <td>&nbsp;<?php 
			if (strlen($ca_alias) > 24) echo substr($ca_alias, 0, 24) . "..";
			else echo $ca_alias;?>&nbsp;
        </td>
        <td>&nbsp;<?php echo trim($home_house . " " . $home_street . " " . $home_unit);?>&nbsp;</td>
        <td>&nbsp;<?php echo $home_city;?>&nbsp;</td>        
    </tr>
    
<?php	}
	}
}
?>
</table>

<table id="navBot" style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
    <tr style="vertical-align: bottom">
    	<td style="width: 25%; height: 40px">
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
	var num 	= <?php if(isset($totalrecs)) echo $totalrecs; else echo 0;?>;
	var lim 	= <?php echo $limit;?>;
	var caID 	= <?php echo $assn;?>;
	var homeID 	= <?php echo $home;?>;
	var UID		= <?php echo $inspector_id;?>;
	var fltr	= "<?php echo $filter;?>";
	var statmsg = "<?php echo $statusMsg;?>";
	var ut		= "<?php echo $ut;?>";
	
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
	
	if (num == 0) {
		document.getElementById("navTop").style.display = "none";
		document.getElementById("navBot").style.display = "none";
		if (fltr == "All") {
			if (homeID > 0) 	alert("There are no inspections for that home.");
			else if (caID > 0)	alert("There are no inspections for that association.");
			else if (UID > 0)	alert("There are no inspections for that inspector.");
		}
	}
	
	if (document.getElementById("saveCookie").value == 'Y') {
		document.getElementById("saveCookie").value = 'N';
		alert ("Updated cookie has been sent.  (You must have cookies enabled for it to take effect.)");
	}
		
	var actn	= document.getElementById('action').value;
	
	if (actn == "upload") {
		var url = "adiFormUpload.php?type=I";
		var atr = "width=700, height=550, screenX=100, left=100, screenY=50, top=50, scrollbars=yes, toolbar=no, location=no, directories=no, status=no, menubar=no, copyhistory=no, resizable=yes";
		var upld = window.open(url, "upload", atr);	
	}
		
	document.getElementById('action').value = '';

	
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
