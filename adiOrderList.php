<?php
include_once("adiInclude.php");
include_once("adiIncludeReminders.php");
SessionSet(false, "adiOrderList");

/*
	Lists orders using a multitude of special filters and sorts.
	
	2025-04-16 - Chaged SmartForm to Automated Lender Form. Testing necessary
		due to inclusion of "SmartForm" in logic.
	2024-08-11 - Removed all references to ADI.
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser window and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("OrderList: Restricted access.");

// Navigation
PagePut("adiOrderList.php");

if (!$_SESSION['sn_return'] > '') {
	$_SESSION['sn_order'] = 0;
	$_SESSION['sn_order_hold'] = 0;
	$return = '';
} else {
	$return = $_SESSION['sn_return'];
}

$_SESSION['sn_insp'] = 0;

// these are for the user logged in.
$un	= $_SESSION['sn_user_id'];
$ut = $_SESSION['sn_user_type'];
$ue	= $_SESSION['sn_user_email'];

// these are for the user being referenced
$user = 0;
$username = '';
$useremail = '';

// set variables
if (isset($_GET['action']))	{
	$action = $_GET['action'];
	$firstpass = "Y";
} elseif (isset($_POST['action'])) {
	$action = $_POST['action'];
	$firstpass = "N";
} else {
	$action = '';
	$firstpass = "Y";
}

// Use defaults from cookies if requested.
if ($action == 'cookie') {
	if (isset($_COOKIE['ADI_orders_hardcopy']))	$_POST['hardcopy'] 	= $_COOKIE['ADI_orders_hardcopy'];
	if (isset($_COOKIE['ADI_orders_filter']))	$_POST['filter'] 	= $_COOKIE['ADI_orders_filter'];
	if (isset($_COOKIE['AIS_orders_area']))		$_POST['area'] 		= $_COOKIE['AIS_orders_area'];
	if (isset($_COOKIE['AIS_orders_hidden']))	$_POST['hidden'] 	= $_COOKIE['AIS_orders_hidden'];
	if (isset($_COOKIE['AIS_orders_archived']))	$_POST['archived'] 	= $_COOKIE['AIS_orders_archived'];
	if (isset($_COOKIE['ADI_orders_sort_type'])) $_POST['sort'] 	= $_COOKIE['ADI_orders_sort_type'];
	if (isset($_COOKIE['ADI_orders_sort_dir']))	$_POST['direction'] = $_COOKIE['ADI_orders_sort_dir'];
	if (isset($_COOKIE['ADI_orders_limit']))	$_POST['limit'] 	= $_COOKIE['ADI_orders_limit'];
	$action = '';
}

$err 		= '';
$lnk 		= '';
$msg		= '';
$totalrecs  = 0;
$filterSQL	= '';
$conn = ConnectDB();

// These session variables are used when another page requests specific records.  If any are > 0, 
//	some filters may be forced and/or their controls locked.  Note that these values are different
//	from the regular filter values used by this page.

$admintracking = 'N';
$cam = 0;
$camalias = '';
$camname = '';
$assn = 0;
$assnname = '';
$home = 0;
$specific_home = false;
$specific_assn = false;
$specific_cam  = false;
$specific_user = false;
$cam_inspections_enable = "N";

$sel_assn	= NullPost('selectedAssn', -1);
$sel_home	= NullPost('selectedHome', -1);
$sel_insp	= NullPost('selectedInsp', -1);
$sel_order 	= NullPost('selectedOrder', -1);
$sel_user	= NullPost('selectedUser', -1);

// If this page is called by a detail page, load the variables based upon the data in the session.
$sql = '';

if ($_SESSION['sn_home'] > 0) {
	$specific_home = true;
	$specific_assn = true;
	$specific_cam  = true;
	$sql = "SELECT home_id AS home, cam_id AS cam, cam_name AS camname, "
		.	"ca_id AS assn, ca_name as assnname "
		.	"FROM homes "
		.	"INNER JOIN cam ON home_cam = cam_id "
		.	"INNER JOIN ca1 ON home_ca = ca_id "
		.	"WHERE home_id = " . $_SESSION['sn_home'];
	
} elseif ($_SESSION['sn_assn'] > 0) {
	$specific_assn = true;
	$specific_cam  = true;
	$sql = "SELECT cam_id AS cam, cam_name AS camname, cam_inspections_enable, "
		.	"ca_id AS assn, ca_name as assnname "
		.	"FROM ca1 "
		.	"INNER JOIN cam ON ca_cam = cam_id "
		.	"WHERE ca_id = " . $_SESSION['sn_assn'];
	
} elseif (isset($_SESSION['sn_orders_user']) && $_SESSION['sn_orders_user'] > 0) {
	$specific_user = true;
	$user = $_SESSION['sn_orders_user'];
	$sql = "SELECT user_cam AS cam, cam_name AS camname, cam_alias AS camalias, "
		.	"user_id AS user, user_email AS useremail, "
		.	"TRIM(CONCAT(TRIM(CONCAT(user_first, ' ', user_middle)), ' ', user_last)) AS username "
		.	"FROM users "
		.	"LEFT JOIN cam ON user_cam = cam_id "
		.	"WHERE user_id = " . $user
		.	"FROM users "
		.	"LEFT JOIN cam ON user_cam = cam_id "
		.	"WHERE user_id = " . $user;
		
} elseif (isset($_SESSION['sn_client']) && $_SESSION['sn_client'] > 0)  {
	$specific_cam  = true;
	$sql = "SELECT cam_id AS cam, cam_name AS camname, cam_alias AS camalias "
		.	"FROM cam "
		.	"WHERE cam_id = " . $_SESSION['sn_client'];
}

if ($sql > '') {
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve needed information.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support.";
		trigger_error("Failed to retrieve CAM and CA info:\n  Error: " . mysqli_error($conn) 
			. "\n  SQL: " . $sql . "\n");
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		
		// this is for no match to cam on user query.
		if (!strlen($cam) > 0) 				$cam = 0;
		if (!strlen($camname) > 0)			$camname = '';
		if (!strlen($camalias) > 0)			$camalias = '';
	}
}

if (isset($_POST['hardcopy']))					$hardcopy = $_POST['hardcopy'];
elseif (isset($_SESSION['sn_orders_hardcopy']))	$hardcopy = $_SESSION['sn_orders_hardcopy'];
elseif (isset($_COOKIE['ADI_orders_hardcopy']))	$hardcopy = $_COOKIE['ADI_orders_hardcopy'];
else											$hardcopy = "N";

if ($ut == "Public User")						$filterCAM = 0;
elseif ($_SESSION['sn_user_cam'] > 0)			$filterCAM = $_SESSION['sn_user_cam'];
elseif ($cam > 0)								$filterCAM = $cam;
elseif (isset($_POST['filterCAM']))				$filterCAM = $_POST['filterCAM'];
elseif (isset($_SESSION['sn_orders_cam']))		$filterCAM = $_SESSION['sn_orders_cam'];
else											$filterCAM = 0;  // (All).

if ($ut == "Public User")						$filterCA = 0;
elseif ($assn > 0)								$filterCA = $assn;
elseif (isset($_POST['filterCA']))				$filterCA = $_POST['filterCA'];
elseif (isset($_SESSION['sn_orders_ca']))		$filterCA = $_SESSION['sn_orders_ca'];
else											$filterCA = 0;  // (All).

if ($ut == "Public User")						$filterCk = "N";
elseif (isset($_POST['action'])) 				$filterCk = CheckBoxPost('filterCk');
elseif (isset($_SESSION['sn_orders_ck']))		$filterCk = $_SESSION['sn_orders_ck'];
else											$filterCk = "N";

if (isset($_GET['fltr'])) {
	$filter = $_GET['fltr'];
	if ($filter == "HardOnly") {
		$filter = "Pending";
		$hardcopy = "Y";
	} else {
		$hardcopy = "N";
	}
	
// for error trapping
	if ($filter == "Unpaid Closings") {
		$txt = "Filter is Unpaid Closings. Pages: \r\n" 
			. print_r($_SESSION['sn_pages'], true) . "\r\n";
		trigger_error($txt);
	}	
	
} else {
	if (isset($_POST['filter']))					$filter = $_POST['filter'];
	elseif (isset($_SESSION['sn_orders_filter']))	$filter = $_SESSION['sn_orders_filter'];
	elseif (isset($_COOKIE['ADI_orders_filter']))	$filter = $_COOKIE['ADI_orders_filter'];
	elseif ($ut == "Inspector")						$filter = "Inspection";
	elseif ($ut == "Submitter")						$filter = "New";
	elseif ($ut == "Approver")						$filter = "Submitted";
	elseif ($ut == "Preparer")						$filter = "Approved";
	elseif ($assn > 0 || $home > 0 || $user > 0 || $ut == "Public User") $filter = "All";
	else  											$filter = "Pending";
}
if (substr($filter,0,1) == '-')	$filter = "Pending";
$oldfilter = $filter;

if ($ut == "Public User")						$area = "(All)";
elseif (isset($_POST['area']))					$area = $_POST['area'];
elseif (isset($_SESSION['sn_orders_area']))		$area = $_SESSION['sn_orders_area'];
elseif (isset($_COOKIE['AIS_orders_area']))		$area = $_COOKIE['AIS_orders_area'];
else 											$area = "(All)";

if (isset($_POST['filterRpt']))					$filterRpt = $_POST['filterRpt'];
elseif (isset($_SESSION['sn_orders_report']))	$filterRpt = $_SESSION['sn_orders_report'];
else 											$filterRpt = "All Reports";

if ($ut == "Public User")						$hidden = 'Y';
elseif (isset($_POST['hidden']))				$hidden = $_POST['hidden'];
elseif (isset($_SESSION['sn_orders_hidden']))	$hidden = $_SESSION['sn_orders_hidden'];
elseif (isset($_COOKIE['AIS_orders_hidden']))	$hidden = $_COOKIE['AIS_orders_hidden'];
else											$hidden = "N";

if ($ut == "Public User")						$archived = 'Y';
elseif (isset($_POST['archived']))				$archived = $_POST['archived'];
elseif (isset($_SESSION['sn_orders_archived']))	$archived = $_SESSION['sn_orders_archived'];
elseif (isset($_COOKIE['AIS_orders_archived']))	$archived = $_COOKIE['AIS_orders_archived'];
else											$archived = "N";

if (isset($_GET['sort']))						$sort = $_GET['sort'];
elseif (isset($_POST['sort'])) 					$sort = $_POST['sort']; 
elseif (isset($_SESSION['sn_orders_sort']))		$sort = $_SESSION['sn_orders_sort'];
elseif (isset($_COOKIE['ADI_orders_sort_type'])) $sort = $_COOKIE['ADI_orders_sort_type'];
elseif ($ut == "Public User")					$sort = "Status";
else 											$sort = "Due Date";

if (isset($_POST['direction'])) 				$direction = $_POST['direction'];
elseif (isset($_SESSION['sn_orders_dir']))		$direction = $_SESSION['sn_orders_dir'];
elseif (isset($_COOKIE['ADI_orders_sort_dir']))	$direction = $_COOKIE['ADI_orders_sort_dir'];
elseif ($ut == "Public User")					$direction = "Ascending";
elseif ($assn > 0 || $home > 0 || $user > 0)	$direction = "Descending";
else											$direction = "Ascending";

if (isset($_POST['searchType']))				$searchType = $_POST['searchType'];
elseif (isset($_SESSION['sn_orders_sch_fld']))	$searchType = $_SESSION['sn_orders_sch_fld'];
else 											$searchType = 'Number';

if (isset($_POST['searchFor']))					$searchFor = $_POST['searchFor'];
elseif (isset($_SESSION['sn_orders_sch_for']))	$searchFor = $_SESSION['sn_orders_sch_for'];
else 											$searchFor = '';

if (isset($_POST['page'])) 						$page = $_POST['page'];
elseif (isset($_SESSION['sn_orders_page'])) 	$page = $_SESSION['sn_orders_page'];
else											$page = 1;

if (isset($_POST['limit']))						$limit = $_POST['limit'];
elseif (isset($_SESSION['sn_orders_limit']))	$limit = $_SESSION['sn_orders_limit'];
elseif (isset($_COOKIE['ADI_orders_limit']))	$limit = $_COOKIE['ADI_orders_limit'];
else											$limit = 100;

if (isset($_POST['saveCookie']))				$saveCookie = $_POST['saveCookie'];
else											$saveCookie = 'N';

if (isset($_POST['CAMSort']))					$CAMSort = 'Y';
else											$CAMSort = 'N';

if (isset($_POST['filterMonth']))				$filterMonth = $_POST['filterMonth'];
elseif (isset($_SESSION['sn_orders_month']))	$filterMonth = $_SESSION['sn_orders_month'];
else											$filterMonth = 0;

if (isset($_POST['filterYear']))				$filterYear = $_POST['filterYear'];
elseif (isset($_SESSION['sn_orders_year']))		$filterYear = $_SESSION['sn_orders_year'];
else											$filterYear = 0;

if ($ut == "Public User" && $sort == "Due Date") {
	$sort = "Entered";
	$dir = "Ascending";
}

// Set value of admintracking.
if ($filterCAM > 0) {
	$sql = "SELECT cam_admin_fee_tracking AS admintracking FROM cam WHERE cam_id = " . $filterCAM;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$admintracking = "Y";
		trigger_error("Failed to retrieve cam_admin_fee_tracking.");
	} elseif (mysqli_num_rows($qry) == 0) {
		$admintracking = "Y";
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
	}
} else {
	$admintracking = "Y";
}

if (($ut == "System Admin" || $ut == "Client Admin") 
		&&  ($filter == "Completed" || $filter == "Cancelled"	|| $filter == "All" 
		|| $filter == "Delivered" 	|| $filter == "Hardcopy" 	|| $filter == "Rush" 
		|| $filter == "Updates" 	|| substr($filter, 0, 2) == "w/" 
		|| $filter == "Closed" 		|| $filter == "Unclosed")) { 
	$showAdmin = true;
} else {
	$showAdmin = false;
}

// unset session vars read when returning from another page.
if (isset($_SESSION['sn_orders_page'])) 		unset($_SESSION['sn_orders_page']);
if (isset($_SESSION['sn_orders_limit']))		unset($_SESSION['sn_orders_limit']);
if (isset($_SESSION['sn_orders_month'])) 		unset($_SESSION['sn_orders_month']);
if (isset($_SESSION['sn_orders_year'])) 		unset($_SESSION['sn_orders_year']);
if (isset($_SESSION['sn_orders_hardcopy']))		unset($_SESSION['sn_orders_hardcopy']);
$_SESSION['sn_return'] = '';

// Load the arrays used for lookups.
$aryMonth = array(0=>"All", 1=>"Jan", 2=>"Feb", 3=>"Mar", 4=>"Apr", 5=>"May", 6=>"Jun", 7=>"Jul",
					8=>"Aug", 9=>"Sep", 10=>"Oct", 11=>"Nov", 12=>"Dec");
					
$aryYear = array(0=>"All");
for($y = date('Y', time()); $y >= 2013; $y--) {
	$aryYear[$y] = $y;
}

if ($ut == "Approver") {
	$aryFilter = array("Critical Orders", "New");
	if ($_SESSION['sn_client_submit'] != 'N') {
		$aryFilter[] = "Submitted";
	}
	$aryFilter[] = "Approved";
	$aryFilter[] = "Pick Docs";
	$aryFilter[] = "Delivered";
	
} elseif ($ut == "Submitter") {
	$aryFilter = array("Critical Orders", "New", "Delivered");
	
} elseif ($ut == "Preparer") {
	$aryFilter = array("Critical Orders", "Pick Docs", "Downloaded", "Printed", "Ready", 
		"Pickup", "Hardcopy");
	
} elseif ($ut == "Public User") {
	$aryFilter = array("All", "Pending", "Payment Due", "Held", "Completed",  
		"Delivered but Unpaid", "Cancelled");
	
} else {
	$aryFilter = array("Critical Orders", "Pending", "Held", "Completed");
	
	if ($admintracking == "Y") {
		$aryFilter[] = "Closed";
		$aryFilter[] = "Unclosed";
	}
	
	$aryFilter[] = "Cancelled";
	if ($ut == "System Admin") $aryFilter[] = "Chargebacks";
	$aryFilter[] = "All";
	$aryFilter[] = "New";
	
	if ($ut == "System Admin" || $_SESSION['sn_client_submit'] != 'N') {
		$aryFilter[] = "Submitted";
	}
	$aryFilter[] = "Approved";
	$aryFilter[] = "Pick Docs";
	$aryFilter[] = "Downloaded";
	$aryFilter[] = "Printed";
	$aryFilter[] = "Ready";
	$aryFilter[] = "Pickup";
	$aryFilter[] = "Payment Due";
	if ($ut == "System Admin" || $cam_inspections_enable != 'N') { 
		$aryFilter[] = "Inspection";
	}
	$aryFilter[] = "Bank Form";
	$aryFilter[] = "On Hold";
	$aryFilter[] = "Delivered";
	$aryFilter[] = "Delivered but Unpaid";
	$aryFilter[] = "Refund Due";
	$aryFilter[] = "Hardcopy";
	$aryFilter[] = "Rush (Pending)";
	$aryFilter[] = "Rush (All)";
	$aryFilter[] = "Updates";
	if ($ut == "System Admin") {
		$aryFilter[] = "No Charge";
	}
	if ($ut == "System Admin" || $cam_inspections_enable != 'N') { 
		$aryFilter[] = "w/ Inspection";
	}
	$aryFilter[] = "w/ Automated Lender Form";
	$aryFilter[] = "w/ Manual Lender Form";
	$aryFilter[] = "w/ Update";
	if ($ut == "System Admin") {
		$aryFilter[] = "w/ Admin Fees";
	}
}

// This is used to add/not add new due days sort as primary sort.
$aryDueDates = array("Pending", "New", "Submitted", "Approved", "Inspection",
	"Pick Docs", "Downloaded", "Printed", "Ready", "Pickup"
);

 
// For determining which optional columns are shown.
$aryColumns = array();
	$aryColumns["Pending"] = 
		array(0=>"Status", 1=>"Ordered", 2=>"Paid", 3=>"Due", 4=>"Closing");
	$aryColumns["Critical Orders"] = 
		array(0=>"Status", 1=>"Ordered", 2=>"Paid", 3=>"Critical", 4=>"Due");
	$aryColumns["Held"] = 
		array(0=>"Status", 1=>"Ordered", 2=>"Paid", 3=>"Due", 4=>"Closing");
	$aryColumns["Completed"] = 
		array(0=>"Status", 1=>"Ordered", 2=>"Paid", 3=>"Delivered");
	$aryColumns["Closed"] = 
		array(0=>"Status", 1=>"Ordered", 2=>"Delivered", 3=>"Paid");
	$aryColumns["Unclosed"] = 
		array(1=>"Ordered", 2=>"Delivered", 3=>"Closing");
	$aryColumns["Cancelled"] = 
		array(1=>"Ordered", 2=>"Delivered", 3=>"Paid", 4=>"Cancelled");
	$aryColumns["Chargebacks"] = 
		array(1=>"Ordered", 2=>"Paid", 3=>"Chargeback", 4=>"Repaid");
	$aryColumns["All"] = 
		array(0=>"Status", 1=>"Ordered", 2=>"Paid", 3=>"Due", 4=>"Delivered", 5=>"Closing");
	$aryColumns["New"] = 
		array(1=>"Ordered", 2=>"Paid", 3=>"Due", 4=>"Closing");
	$aryColumns["Submitted"] = 
		array(1=>"Ordered", 2=>"Paid", 3=>"Due", 4=>"Closing");
	$aryColumns["Approved"] = 
		array(1=>"Ordered", 2=>"Paid", 3=>"Due", 4=>"Closing");
	$aryColumns["Pick Docs"] = 
		array(1=>"Ordered", 2=>"Paid", 3=>"Due", 4=>"Closing");
	$aryColumns["Downloaded"] = 
		array(1=>"Ordered", 2=>"Paid", 3=>"Due", 4=>"Closing");
	$aryColumns["Printed"] = 
		array(1=>"Ordered", 2=>"Paid", 3=>"Due", 4=>"Closing");
	$aryColumns["Ready"] = 
		array(1=>"Ordered", 2=>"Paid", 3=>"Due", 4=>"Closing");
	$aryColumns["Pickup"] = 
		array(1=>"Ordered", 2=>"Paid", 3=>"Due", 4=>"Closing");
	$aryColumns["Payment Due"] = 
		array(1=>"Pmt Method", 2=>"Ordered");
	$aryColumns["Inspection"] = 
		array(1=>"Ordered", 2=>"Paid", 3=>"Due", 4=>"Closing", 5=>"Insp Status");
	$aryColumns["Bank Hold"] = 
		array(1=>"Ordered", 2=>"Paid", 3=>"Due", 4=>"Closing");
	$aryColumns["On Hold"] = 
		array(1=>"Ordered", 2=>"Paid", 3=>"Due", 4=>"Closing");
	$aryColumns["Delivered"] = 
		array(1=>"Ordered", 2=>"Paid", 3=>"Due", 4=>"Delivered");
	$aryColumns["Delivered but Unpaid"] = 
		array(1=>"Ordered", 4=>"Delivered", 5=>"Closing");
	$aryColumns["Refund Due"] = 
		array(1=>"Ordered", 2=>"Paid", 4=>"Delivered", 5=>"Card", 6=>"Amt");
	$aryColumns["Hardcopy"] = 
		array(0=>"Status", 1=>"Ordered", 2=>"Paid", 3=>"Due", 4=>"Delivered", 5=>"Closing");
	$aryColumns["Rush (Pending)"] = 
		array(0=>"Status", 1=>"Ordered", 2=>"Paid", 3=>"Due", 5=>"Closing");
	$aryColumns["Rush (All)"] = 
		array(0=>"Status", 1=>"Ordered", 2=>"Paid", 3=>"Due", 4=>"Delivered", 5=>"Closing");
	$aryColumns["Updates"] = 
		array(0=>"Status", 1=>"Ordered", 2=>"Paid", 3=>"Due", 4=>"Delivered", 5=>"Closing");
	$aryColumns["No Charge"] = 
		array(0=>"Status", 1=>"Ordered", 3=>"Due", 4=>"Delivered", 5=>"Closing");
	$aryColumns["w/ Inspection"] = 
		array(0=>"Status", 1=>"Ordered", 2=>"Paid", 3=>"Due", 4=>"Delivered", 5=>"Insp Status");
	$aryColumns["w/ Automated Lender Form"] = 
		array(0=>"Status", 1=>"Ordered", 2=>"Paid", 3=>"Due", 4=>"Delivered", 5=>"Closing");
	$aryColumns["w/ Manual Form"] = 
		array(0=>"Status", 1=>"Ordered", 2=>"Paid", 3=>"Due", 4=>"Delivered", 5=>"Closing");
	$aryColumns["w/ Admin Fees"] = 
		array(0=>"Status", 1=>"Ordered", 2=>"Paid", 3=>"Due", 4=>"Delivered", 5=>"Closing");
 
// For grouping display of Show Me ($filter)
$aryShowMe = array();	
	if (in_array("Pending", $aryFilter)) 
		$aryShowMe[] = array("Groups", "Pending");
	if (in_array("Critical Orders", $aryFilter)) 
		$aryShowMe[] = array("Groups", "Critical Orders");
	if (in_array("Held", $aryFilter)) 
		$aryShowMe[] = array("Groups", "Held");
	if (in_array("Completed", $aryFilter)) 
		$aryShowMe[] = array("Groups", "Completed");
	if (in_array("Closed", $aryFilter)) 
		$aryShowMe[] = array("Groups", "Closed");
	if (in_array("Unclosed", $aryFilter)) 
		$aryShowMe[] = array("Groups", "Unclosed");
	if (in_array("All", $aryFilter)) 
		$aryShowMe[] = array("Groups", "All", "All Orders");
	
	if (in_array("Payment Due", $aryFilter)) 
		$aryShowMe[] = array("Status of", "Payment Due", "Payment");	// currently "Payment Due"
	if (in_array("Inspection", $aryFilter)) 
		$aryShowMe[] = array("Status of", "Inspection");
	if (in_array("New", $aryFilter)) 
		$aryShowMe[] = array("Status of", "New");
	if (in_array("Submitted", $aryFilter)) 
		$aryShowMe[] = array("Status of", "Submitted");
	if (in_array("Approved", $aryFilter)) 
		$aryShowMe[] = array("Status of", "Approved");
	
if ($hardcopy == "Y") {
	if (in_array("Pick Docs", $aryFilter)) 
		$aryShowMe[] = array("Status of", "Pick Docs");
	if (in_array("Downloaded", $aryFilter)) 
		$aryShowMe[] = array("Status of", "Downloaded");
	if (in_array("Printed", $aryFilter)) 
		$aryShowMe[] = array("Status of", "Printed");
	if (in_array("Ready", $aryFilter)) 
		$aryShowMe[] = array("Status of", "Ready");
	if (in_array("Pickup", $aryFilter)) 
		$aryShowMe[] = array("Status of", "Pickup");
}
	if (in_array("Delivered", $aryFilter)) 
		$aryShowMe[] = array("Status of", "Delivered");
	if (in_array("Bank Hold", $aryFilter)) 
		$aryShowMe[] = array("Status of", "Bank Hold");
	if (in_array("On Hold", $aryFilter)) 
		$aryShowMe[] = array("Status of", "On Hold");
	if (in_array("Cancelled", $aryFilter)) 
		$aryShowMe[] = array("Status of", "Cancelled");
	if (in_array("Refund Due", $aryFilter)) 
		$aryShowMe[] = array("Status of", "Refund Due");
	
	if (in_array("Delivered but Unpaid", $aryFilter)) 
		$aryShowMe[] = array("Other Groups", "Delivered but Unpaid");
	if (in_array("Hardcopy (Pending)", $aryFilter)) 
		$aryShowMe[] = array("Other Groups", "Hardcopy (Pending)");	// was just plain "Hardcopy"
	if (in_array("Rush (Pending)", $aryFilter)) 
		$aryShowMe[] = array("Other Groups", "Rush (Pending)");
	if (in_array("Rush (All)", $aryFilter)) 
		$aryShowMe[] = array("Other Groups", "Rush (All)");
	if (in_array("Updates", $aryFilter)) 
		$aryShowMe[] = array("Other Groups", "Updates");
	if (in_array("No Charge", $aryFilter)) 
		$aryShowMe[] = array("Other Groups", "No Charge");
	
//	if (in_array("w/ Inspection", $aryFilter)) 
//		$aryShowMe[] = array("Including", "w/ Inspection", "Inspection");
	if (in_array("w/ Automated Lender Form", $aryFilter)) 
		$aryShowMe[] = array("Including", "w/ Automated Lender Form", "Automated Lender Form");
	if (in_array("w/ Manual Lender Form", $aryFilter)) 
		$aryShowMe[] = array("Including", "w/ Manual Form", "Manual Form");
	if (in_array("w/ Admin Fees", $aryFilter)) 
		$aryShowMe[] = array("Including", "w/ Admin Fees", "Admin Fees");
	
	if (in_array("Chargebacks", $aryFilter)) 
		$aryShowMe[] = array("ResaleDocPro Only", "Chargebacks");	

	
// Build array for heading.
$aryHeadings = array();
$aryHeadings["All"] 			= "All Orders";
$aryHeadings["Critical Orders"] = "Critical Orders";
$aryHeadings["Pending"] 		= "Pending Orders";
$aryHeadings["Payment Due"]		= "Orders Awaiting Payment";
$aryHeadings["Chargebacks"]		= "Credit Card Chargebacks";
$aryHeadings["Held"]			= "Held Orders";
$aryHeadings["Hardcopy"] 		= "Hardcopy Orders";
$aryHeadings["Delivered but Unpaid"] = "Delivered But Unpaid Orders";
$aryHeadings["Completed"] 		= "Completed Orders";
$aryHeadings["Unclosed"]		= "Unclosed Orders";
$aryHeadings["Closed"]			= "Closed Orders";
$aryHeadings["Rush (Pending)"]	= "Pending Rush Orders";
$aryHeadings["Rush (All)"]		= "Rush Orders";
$aryHeadings["Updates"] 		= "Update Orders";
$aryHeadings["No Charge"]		= "No-Charge Orders";
$aryHeadings["w/ Custom Lender Form"] 	= "Orders With Custom Lender Form";
$aryHeadings["w/ Manual Form"] 	= "Orders With Manual Lender Form";
$aryHeadings["w/ Inspection"]  	= "Orders With Inspection";
$aryHeadings["w/ Update"]		= "Orders With Updates";
$aryHeadings["w/ Admin Fees"] 	= "Orders With Admin Fees"; 
$aryHeadings["Unpaid"]			= "Unpaid Orders";

$sql = "SELECT lu_value, lu_heading FROM lu_order_status";
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	$err = "Could not retrieve needed information.  Please try again later.<br>" 
	. "If the problem persists, please contact Tech Support.";
	trigger_error("Could not retrieve headings:\n  Error: " . mysqli_error($conn) 
		. "\n  SQL: " . $sql . "\n");

} else {
	while ($row = mysqli_fetch_row($qry)) {
		$aryHeadings[$row[0]] = $row[1];
	}
	mysqli_free_result($qry);
}

$showStates = false;
$aryArea = array("(All)");

if ($home > 0 || $user > 0 || $assn > 0 || $filterCA > 0) {
	// Don't add to the array.  Display data for all states.
} elseif ($err == '') {
	$sql = "SELECT cam_id, cam_state, cam_states_serviced FROM cam";
	if ($cam > 0) $sql .= " WHERE cam_id = " . $cam;
	elseif ($filterCAM > 0) $sql .= " WHERE cam_id = " . $filterCAM;
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve needed information.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support.";
		trigger_error("Bad query for states list:\n  Error: " . mysqli_error($conn) 
			. "\n  SQL: " . $sql . "\n");
	} else {
		while ($row = mysqli_fetch_row($qry)) {
			$aryS = explode(",", $row[2]);
			foreach ($aryS as $s) {
				if (!in_array($s, $aryArea)) {
					$aryArea[] = $s;
				}
			}
		}
		sort($aryArea);
		if (count($aryArea) > 2) $showStates = true;   // "(All)" plus at least two more.
	}	
}

$aryReports = array('All Reports');
if ($home > 0 || $user > 0 || $assn > 0 || $filterCA > 0) {
	// Don't add to the array.  Display data for all reports.
} elseif ($err == '') {
	$sql = "SELECT DISTINCT prod_type FROM products";
	if ($cam > 0) $sql .= " WHERE prod_cam = " . $cam;
	elseif ($filterCAM > 0) $sql .= " WHERE prod_cam = " . $filterCAM;
	$sql .= " ORDER BY prod_type";
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve needed information.  Please try again later.<br>" 
			. "If the problem persists, please contact Tech Support.";
		trigger_error("Bad query for report types:\n  Error: " . mysqli_error($conn) 
			. "\n  SQL: " . $sql . "\n");
	} else {
		while ($row = mysqli_fetch_row($qry)) {
			$aryReports[] = $row[0];
		}
	} // end of good query
}

// NOTE: Critical orders will always be sorted to top for any "pending" setting.
$arySort = array();
if ($filter == "Chargebacks") {
	$arySort['Cgbk Case'] 	= "pfp_cgbk_case ASC";
	$arySort['Cgbk Date']	= "pfp_cgbk_date DESC, pfp_cgbk_case ASC";
	$arySort['Cgbk Repaid']	= "pfp_cgbk_paid ASC, pfp_cgbk_case ASC"; // Puts unpaid at top of list
	$arySort['-']			= "";
}
if ($ut != "Public User") {
	$arySort['Due Date']	= "crit_days ASC, ord_due_date ASC, ord_entered_time";
}
	$arySort["Number"]		= "ord_number DESC";
	$arySort["Entered"] 	= "ord_entered_time DESC";
	$arySort["Paid"]		= "ord_payment_time DESC, ord_entered_time DESC";
	$arySort["Delivered"]	= "ord_delivered_time DESC, ord_entered_time DESC";
	$arySort["Closing"] 	= "ord_closing_date ASC, ord_entered_time ASC";
	$arySort["Cancelled"]	= "ord_cancelled_time DESC, ord_entered_time DESC";
	$arySort["--"]			= "";
	$arySort["Report"]		= "ord_report_type ASC, ord_entered_time ASC";
	$arySort["Status"] 	 	= "list_order ASC, ord_payment_time ASC";
	$arySort["Home"] 		= "ord_home_street ASC, LPAD(ord_home_house,8,' ') ASC, "
								. "LPAD(ord_home_unit,8,' ') ASC";
	
if ($ut == "Public User") {
	$arySort["---"]		= "";
	$arySort["My Role"]		= 'IF(ord_rqstr_id = ' . $un . ' OR ord_rqstr_email = "' . $ue . '", 1, '
							. 'IF(ord_ship_email = "' . $ue . '", 2, '
							. 'IF(ord_payor_email = "' . $ue . '", 3, '
							. 'IF(INSTR(ord_addl_emails, "' . $ue . '") > 0, 4, 5'
							. ')))) ASC, ord_number ASC';
} else {
	$arySort['Requestor']	= "ord_rqstr_name ASC, ord_entered_time DESC";
	$arySort["---"]			= "";
	$arySort["How Paid"] 	= "ord_payment_method DESC, ord_payment_time DESC";
	$arySort["Payor Name"]  = "ord_payor_name ASC, ord_payment_time ASC";
	$arySort["Credit Card"]	= "ord_cc_last4 ASC, ord_payment_time ASC";
	$arySort["Hold ID"]		= "ord_cc_hold ASC";
	$arySort["----"]		= "";
	$arySort["Manual Lender Form"] 	= "lender_short ASC";
	$arySort["User"] 		= "user_last ASC, user_first ASC";
}
if ($assn == 0) { 
	$arySort["Assn."] 	= "ca_alias ASC, ord_home_street ASC, LPAD(ord_home_house,8,' ') ASC, LPAD(ord_home_unit,8,' ') ASC";
}

$aryDir = array("Ascending", "Descending");

$arySearch = array();
	$arySearch["Order Number"]	= "ord_number";
	$arySearch["Full Address"]	= "ord_home_street";
	$arySearch["Street Number"]	= "ord_home_house";
	$arySearch["Street Name"]	= "ord_home_street";
	$arySearch["Unit"]			= "ord_home_unit";
	$arySearch["Association"]	= "ca_name";
	$arySearch["Escrow/Loan #"]	= "ord_escrow_num";
	$arySearch["Check Number"]  = "ord_ck_number";
	$arySearch["All Emails"]	= "ord_rqstr_email";
	
if ($ut != "Public User") {	
	$arySearch["Rqstr Company"]	= "ord_rqstr_company";
	$arySearch["Rqstr Name"]	= "ord_rqstr_name";
	$arySearch["Rqstr Email"]	= "ord_rqstr_email";
	$arySearch["Manual Lender Form"]			= "lender_short";
	$arySearch["Automated Lender Form ID"]  	= "ord_lender_id";
	$arySearch["Lender Name"] 	= "uploads_bank";
	$arySearch["Payor Name"]	= "ord_payor_name";
	$arySearch["Last 4 of CC"]	= "ord_cc_last4";
	$arySearch["Hold ID"]		= "ord_cc_hold";
	$arySearch["Charge ID"]		= "ord_cc_charge";
	$arySearch["Home ID"]		= "ord_home";
}

$aryLimit = array(50, 100, 500, 1000);

if ($filter == "Closed") $hidden = "Y";

// Save session vars	
$_SESSION['sn_orders_cam']		= $filterCAM;
$_SESSION['sn_orders_ca']		= $filterCA;
$_SESSION['sn_orders_filter'] 	= $filter;
$_SESSION['sn_orders_ck']		= $filterCk;
$_SESSION['sn_orders_area'] 	= $area;
$_SESSION['sn_orders_report']	= $filterRpt;
$_SESSION['sn_orders_hidden']	= $hidden;
$_SESSION['sn_orders_archived']	= $archived;
$_SESSION['sn_orders_sort'] 	= $sort;
$_SESSION['sn_orders_dir']		= $direction;
$_SESSION['sn_orders_sch_fld'] 	= $searchType;
$_SESSION['sn_orders_sch_for']	= $searchFor;
$_SESSION['sn_orders_hardcopy']	= $hardcopy;

// Show/Hide should be done before querying for list.
// Also hide original order if this is an update.
	
if ($action == "show" || $action == "hide") {
	$selectedOrder	= NullPost('selectedOrder', -1);
	$updatedOrder	= NullPost('updatedOrder', "");
	if (!$selectedOrder > 0) {
		$err = "No order ID available for show/hide.  Please advise Tech Support.";
	} else {
		if ($action == "show") {
			$sql = 'UPDATE orders SET ord_display = "Y" WHERE ord_id = ' . $selectedOrder;
		} else {
			$sql =  'UPDATE orders SET ord_display = "N" '
				.	'WHERE ord_fee_balance_due = 0'
				.	' AND NOT ord_admin_xfer_flag = "P"'
				.	' AND (ord_id = ' . $selectedOrder;
			if ($updatedOrder > '') {
				$sql .= ' OR ord_number = "' . $updatedOrder . '"';
			}
			$sql .= ")";
		}
		
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed on show/hide update.<br>"
				 . "Please advise Tech Support of the problem.";
			trigger_error("Failed show/hide update:\n  Error: " . mysqli_error($conn) 
				. "\n  SQL: " . $sql . "\n");
		}
	} // end of selected order > 0
	$action = '';
} // end of hide/show

$totalrecs = 0;

if ($err == '') {
/*
	Create the chargebacks temp table.
	Table name is chargebacks_list. It contains pfp_ord, pfp_pnref, pfp_cgbk_code, pfp_cgbk_date,
	  and pfp_cgbk_paid.
	REMEMBER: temporary tables are dropped when connection is closed. This table must be
	  re-created when printing the list of orders.
*/
	$sql = 'DROP TEMPORARY TABLE IF EXISTS chargebacks_dates, chargebacks_list';
	$qry = mysqli_query($conn, $sql);
	
	$sql = 'CREATE TEMPORARY TABLE chargebacks_dates AS '
		.	'SELECT pfp_ord AS pfp_ordID, MAX(pfp_time) AS pfp_dte FROM pfp_data '
		.	'WHERE pfp_cgbk_case > "" '
		.	'GROUP BY pfp_ord';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = "Failed to get list of chargeback dates. Unable to create chargebacks_list table.\r\n"
			. " Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n";
		trigger_error($txt);
		$err = "Failed to retrieve necessary data. Contact Tech Support.";
		
	} else {
		$sql = 'CREATE TEMPORARY TABLE chargebacks_list AS '
			.	'SELECT pfp_ord, pfp_cgbk_case, pfp_cgbk_date, pfp_cgbk_paid FROM pfp_data '
			.	'INNER JOIN chargebacks_dates ON pfp_ord = pfp_ordID AND pfp_time = pfp_dte '
			.	'ORDER BY pfp_ord';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$txt = "Unable to create chargebacks_list table:\r\n  Err: "
				. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n";
			trigger_error($txt);
			$err = "Failed to retrieve necessary data. Contact Tech Support.";
		}
	}
}

if ($err == '') {
	// Create the create the critical_days table.
	// REMEMBER: temporary tables are dropped when connection is closed.
	$sql = "CALL CriticalDays_Create()";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = "Call to CriticalDays_Create() failed. Unable to create critical_days "
			. "table for counts:\r\n  Err: " . mysqli_error($conn) . "\r\n";
		trigger_error($txt);
		$err = "Failed to retrieve necessary data. Contact Tech Support.";
	}
}

if ($err == '') {
	// Get total number of records in set.
	// Build the SQL statement.
	
	$sql = 'SELECT COUNT(orders.ord_id) AS NumRecs '
		.  'FROM orders '
		.  'INNER JOIN ca1 ON orders.ord_ca = ca1.ca_id '
		.  'INNER JOIN cam ON orders.ord_cam = cam.cam_id '
		.  'LEFT JOIN lender_forms ON ord_lender_id = lender_id '
		.  'LEFT JOIN lender_uploads ON orders.ord_id = lender_uploads.uploads_ord '
		.  'LEFT JOIN inspections ON orders.ord_inspect_id = inspections.insp_id '
		.  'LEFT JOIN chargebacks_list ON orders.ord_id = pfp_ord '
		.  'LEFT JOIN critical_days ON orders.ord_id = critical_days.crit_id';
	
	// Build WHERE statement.  
	$where = '';
	
	// If this page was called by an association, home or user page, the following 
	//	limits are made for all queries, searches or not.
	if ($home > 0) {
		$where = addWhere("ord_home = " . $home, $where);

	} elseif ($user > 0) {	
		$where = addWhere('( ord_rqstr_id = ' . $user 
			. ' OR ord_rqstr_email = "' . $useremail . '"'
			. ' OR ord_ship_email = "' . $useremail . '"'
			. ' OR ord_payor_email = "'	. $useremail . '"'
			. ' OR ord_addl_emails LIKE "%' . $useremail . '%")', $where);
//			. ' OR LOCATE("' . $useremail . '", ord_addl_emails) > 0 )', $where);
	} elseif ($assn > 0) {
		$where = addWhere("ord_ca = " . $assn, $where);
	} elseif ($cam > 0) {
		$where = addWhere("ord_cam = " . $cam, $where);
	}
	
	if ($filterCAM == 0) $where = addWhere("cam_active = 'Y'", $where);
	
	// This limits certain user types to only their orders.  Applies if search or not.
	
	// Managers and Assistants can see orders for the associations to which they are 
	//	assigned, plus orders for associations to which no specific manager/assistant
	//	is assigned.  Managers can be flagged as either manager or assistant for the
	//	association.
	if ($ut == "Manager") {
		$where =  addWhere('( ca_manager = 0 OR ca_manager = ' . $un 
			. ' OR ca_assistant = ' . $un . ' OR ca_assistant2 = ' . $un . " )", $where);
			
	} elseif ($ut == "Assistant") {
		$where = addWhere('( ca_assistant = 0 OR ca_assistant = ' . $un 
			. ' OR ca_assistant2 = ' . $un . " )", $where);
	
	// Inspector USER TYPES can only see orders that include an inspection done by them.
	// (Client users that are flagged as inspectors are not affected by this.)
	} elseif ($ut == "Inspector") {
		$where = addWhere('( ord_inspect = "Y"'
		. ' AND ((insp_assigned_to IS NOT NULL AND insp_assigned_to = ' . $un . ")"
		. ' OR (insp_done_by IS NOT NULL AND insp_done_by = ' . $un . ')) )', $where);
	
	// Public users can see any order for which they were the requestor or for which
	//	their email address appears in any email field.
	} elseif ($ut == "Public User") {
		$where = addWhere('( ord_rqstr_id = ' . $un 
			. ' OR ord_rqstr_email = "' . $ue . '"'
			. ' OR ord_ship_email = "' . $ue . '"'
			. ' OR ord_payor_email = "' . $ue . '"'
			. ' OR ord_addl_emails LIKE "%' . $ue . '%")', $where);
//			. ' OR LOCATE("' . $ue . '", ord_addl_emails) > 0)', $where);
	}
	
	$searchFor = CleanText($searchFor);
							
	if ($ut != "Public User") {
		// Public users always see all hidden and archived orders.  Clients do not.
		// Limit to selected association & client, if any.
		if ($filterCA > 0) {
			$where = addWhere('ord_ca = ' . $filterCA, $where);
		} elseif ($filterCAM > 0) {
			$where = addWhere('ord_cam = ' . $filterCAM, $where);
		}
		
		// If searching for a specific order number or check number, include all orders.
		if ($searchType == "Order Number" && $searchFor > "") {
			// Don't add filter
		} elseif ($searchType == "Check Number" && $searchFor > "") {
			// Don't add filter
		} elseif ($ut == "Public User" || $user > 0) {
			// Don't add filter
		} else {
			if ($hidden == "N") 	$where = addWhere('ord_display = "Y"', $where);
			if ($archived == "N")	$where = addWhere('NOT ord_archive_file > ""', $where);
		}
		if ($sort == "Automated Lender Form")	$where = addWhere('ord_lender_id > 0', $where);
		if ($sort == "Credit Card") $where = addWhere('ord_payment_method = "Credit Card"', $where);
	}

	if ($filter != 'All') {
		$txt = '';
		switch ($filter) {
			case "Critical Orders":
				$txt = "( crit_days IS NOT NULL AND crit_days < 2 )";
				break;
				
			case "Payment Due":
				$txt = 'ord_status = "Payment"';
				break;
				
			case "Pending":
				$txt = '( NOT ord_status = "Cancelled"'
					. ' AND NOT ord_status = "Delivered" )';
				break;
				
			case "Held":
				$txt = "( ord_status = 'Payment' OR ord_status = 'Inspection' "
					 . "OR ord_status = 'Bank Form' OR ord_status = 'Blank Form' "
					 . "OR ord_status = 'On Hold' )";
				break;
				
			case "Completed":
				$txt = '( ord_status = "Delivered" OR ord_status = "Refund Due" )'; 
				break;
			
			case "Unclosed":
				$txt = '( ord_admin_xfer_flag = "P"'
					. ' AND ord_cancelled_time IS NULL'
					. ' AND ord_delivered_time IS NOT NULL )';
				break;
					
			case "Closed":
				$txt = '( ord_admin_xfer_flag = "Y"'
					. ' OR ord_admin_xfer_flag = "N" )';
				break;
					
			case "Cancelled":
				$txt = '( ord_status = "Cancelled"'
					. ' OR ord_status_next = "Cancelled" )';
				break; 

			case "Chargebacks":
//				$txt = '( cgbks_ord IS NOT NULL AND cgbks > 0 )';
				$txt = '( pfp_cgbk_date IS NOT NULL )';
				break;
				
			case "Hardcopy":
				$txt = '( ord_print = "Y" )';
				break;
				
			case "Delivered but Unpaid":
				$txt = '( ord_status = "Delivered"'
					. ' AND ord_fee_balance_due > 0 )';
				break;
			
			case "Refund Due":
				$txt =	'( ord_status = "Refund Due" OR'
					.	' (ord_fee_balance_due < 0 AND NOT ord_status = "Cancelled") )';
				break;
				
			case "Rush (Pending)":
				$txt = '( ord_rush = "Y"'
					. ' AND ord_delivered_time IS NULL'
					. ' AND ord_cancelled_time IS NULL )';
				break;
			
			case "Rush (All)":
				$txt = '( ord_rush = "Y" )';
				break;
			
			case "Updates":
				$txt = '( ord_update_for > "" )';
				break;
			
			case "No Charge":
				$txt = '( ord_payment_method = "(No Charge)" )';
				break;
				
			case "w/ Inspection":
				$txt = '( NOT ord_inspect = "N" )';
				break;
			
			case "w/ Automated Lender Form":
				$txt = '( ord_lender_id > 0 )';
				break;
					
			case "w/ Manual Form":
				$txt = '( ord_lender_id = 0 )';
				break;
					
			case "w/ Update":	
				$txt = '( ord_update_by > "" )';
				break;
				
			case "w/ Admin Fees":
				$txt = '( ord_admin_xfer_amt > 0 )';
				break;
				
			default:
				$txt = '( ord_status = "' . $filter . '" )';
				break;
		}
		$filterSQL = $txt;
	} 		
	
// Build the regular WHERE.
	$regWhere = '';	
	// NOT a search.  Apply the filters.
	$regWhere = addWhere($filterSQL, $regWhere);
	
	// testing assn & cam prevents duplicate filters.
	if ($assn == 0 && $filterCA > 0) {
		$regWhere = addWhere("ord_ca = " . $filterCA, $regWhere);
	} elseif ($cam == 0 && $filterCAM > 0) {
		$regWhere = addWhere("ord_cam = " . $filterCAM, $regWhere);
	}
	if ($hardcopy == "Y")		$regWhere = addWhere('ord_print = "Y"', $regWhere);
	
	if ($area != "(All)") 
		$regWhere = addWhere('ord_home_state = "' . $area . '"', $regWhere);
	
	if ($filterYear > 0) {
		if ($filter == "Cancelled") $regWhere = 
			addWhere('( ord_cancelled_time IS NOT NULL'
				. ' AND YEAR(ord_cancelled_time) = ' . $filterYear . ' )', $regWhere);
		elseif ($filter == "Delivered" || $filter == "Completed") $regWhere =
			addWhere('( ord_delivered_time IS NOT NULL'
				. ' AND YEAR(ord_delivered_time) = ' . $filterYear . ' )', $regWhere);
		else $regWhere = 
			addWhere('( ord_entered_time IS NOT NULL'
				. ' AND YEAR(ord_entered_time) = ' . $filterYear . ' )', $regWhere);
		
		// Month filter only applies if Year filter is used.
		if ($filterMonth > 0) {
			if ($filter == "Cancelled") $regWhere = 
				addWhere('( ord_cancelled_time IS NOT NULL'
				. ' AND MONTH(ord_cancelled_time) = ' . $filterMonth . ' )', $regWhere);
			elseif ($filter == "Delivered") $regWhere =
				addWhere('( ord_delivered_time IS NOT NULL'
				. ' AND MONTH(ord_delivered_time) = ' . $filterMonth . ' )', $regWhere);
			else $regWhere = 
				addWhere('( ord_entered_time IS NOT NULL'
				. ' AND MONTH(ord_entered_time) = ' . $filterMonth . ' )', $regWhere);
		}
	}
	$regWhere = str_ireplace("WHERE ", '', $regWhere);
	
	if (!$searchFor > '') {
		$where = addWhere($regWhere, $where);
	} else {	
		if ($filterCk == 'Y') $where = addWhere($regWhere, $where);
		$sch = $searchFor;
		if ($searchType == "Order Number") {
			$txt = '( ord_number LIKE "%' . $sch . '%" OR ord_update_for LIKE "%' . $sch . '%" '
				. 'OR ord_update_by LIKE "%' . $sch . '%" )';
			$where = addWhere($txt, $where);
		
		} elseif ($searchType == "Full Address" && $searchFor > '') {
			// NOTE: House and unit numbers must be numeric to be included.
			$h = '';
			$s = '';
			$u = '';
			$addr = str_replace("#", '', $searchFor);
			$addr = explode(' ', $addr);
			if (is_numeric($addr[0])) {
				$h = $addr[0];
				unset($addr[0]);
				$a = array();
				foreach ($addr as $t) { $a[] = $t; }
				$addr = $a;
			}
			$i = count($addr) - 1;
			if (count($addr) > 1 && is_numeric($addr[$i])) {
				$u = $addr[$i];
				unset($addr[$i]);
			}
			foreach ($addr as $t) { $s .= $t . ' ';	}
			$s = trim($s);
			$txt = '';
			if ($h > '') $txt = 'ord_home_house LIKE "%' . $h . '%"';
			if ($s > '') {
				if ($txt > '') $txt .= " AND ";
				$txt .= 'ord_home_street LIKE "%' . $s . '%"';
			}
			if ($u > '') {
				if ($txt > '') $txt .= " AND ";
				$txt .= 'ord_home_unit LIKE "%' . $u . '%"';
			}
			if ($txt > '') {
				$txt = "(" . $txt . ")";
				$where = AddWhere($txt, $where);
			}		
			
		} elseif ($searchType == "Lender Name") {
			$where = addWhere('( uploads_bank LIKE "%' . $sch . '%" '
							.'OR lender_short LIKE "%' . $sch . '%" )', $where);
		} elseif ($searchType == "All Emails") {
			$where = addWhere('( ord_rqstr_email LIKE "%' . $sch . '%" '
							.'OR ord_ship_email LIKE "%'  . $sch . '%" '
							.'OR ord_payor_email LIKE "%' . $sch . '%" '
							.'OR ord_buyer_email LIKE "%' . $sch . '%" '
							.'OR ord_addl_emails LIKE "%'   . $sch . '%" )', $where);
		
		} else {
			$where = addWhere($arySearch[$searchType] . ' LIKE "%' . $sch . '%"', $where);
		}
	}
	
	// this one applies to both searches and filters
	if ($filterRpt != "All Reports") {
		$where = addWhere('ord_report_type = "' . $filterRpt . '"', $where);
	}

// if ($un == 3) echo "finished where: " . $where . "<br>";
	
	$sql .= $where;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve needed information.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support.";
		trigger_error("Could not retrieve order count:\n  Error: " . mysqli_error($conn) 
			. "\n  SQL: " . $sql . "\n");
		$totalrecs = 0;
	} else {
		// Get the data.
		$row = mysqli_fetch_row($qry);
		$totalrecs = $row[0];
		mysqli_free_result($qry);
	}
}

if ($err == '' && $action == "searchall") {
	// This retrieves all orders in which a selected user may have been involved.
	$sql = "SELECT * FROM users WHERE user_id = " . $user;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve needed information.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support.";
		trigger_error("Could not retrieve user information for 'all orders' search:\n  " 
		. "Error: " . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
		
		// Get the count.	
		$sqlAll = 'SELECT COUNT(orders.ord_id) AS NumRecs '
			.  'FROM orders '
			.  'INNER JOIN ca1 ON orders.ord_ca = ca1.ca_id '
			.  'INNER JOIN cam ON orders.ord_cam = cam.cam_id';
			
		$whereAll = ' WHERE orders.ord_rqstr_id = ' . $user 
			.  ' OR orders.ord_rqstr_email = "' . $user_email . '"'
			.  ' OR orders.ord_ship_email = "' . $user_email . '"'
			.  ' OR orders.ord_payor_email = "' . $user_email . '"'
			.  ' OR orders.ord_buyer_email = "' . $user_email . '"';
		
		$sql = $sqlAll . $whereAll;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Could not retrieve needed information.  Please try again later.<br>" 
			. "If the problem persists, please contact Tech Support.";
			trigger_error("Could not retrieve order count for 'all' search:\n  Error: " 
				. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		} else {
		// Get the data.
			$row = mysqli_fetch_row($qry);
			$totalrecs = $row[0];
			mysqli_free_result($qry);
		}
	}
}

// Set new start value.
$pdbl = $totalrecs / $limit;
if ($pdbl == 0) {
	$pages = 1;
} else {
	$pint = intval($totalrecs / $limit);
	$pdbl = $pdbl - $pint;
	if ($pdbl > 0) $pages = $pint + 1;
	else $pages = $pint;
}
// if more than 100 pages, increase recs/page to get 100;
// limit must be 1000, 500, 100)
if ($pages > 100) {
	// tst is number per page to get 100 pages
	$tst = $totalrecs / 100;
	if ($tst > 500) 	$limit = 1000;
	elseif ($tst > 100) $limit = 500;
	else				$limit = 100;
	$pint = intval($totalrecs / $limit);
	$pdbl = $pdbl - $pint;
	if ($pdbl > 0) $pages = $pint + 1;
	else $pages = $pint;	
}
	
if (isset($_POST['cmdFirstTop']) || isset($_POST['cmdFirstBottom'])) 	$page = 1;
if (isset($_POST['cmdLastTop'])  || isset($_POST['cmdLastBottom'])) 	$page = $pages;
if (isset($_POST['cmdNextTop'])  || isset($_POST['cmdNextBottom'])) 	$page = $page + 1;
if (isset($_POST['cmdPrevTop'])  || isset($_POST['cmdPrevBottom']))		$page = $page - 1;
if ($page < 1) $page = 1;
if ($page > $pages) $page = $pages;

$start = ($page - 1) * $limit;

$aryPages = array();
for ($x = 0; $x < $pages; $x++) {
	$aryPages[$x] = $x + 1;
}

// Update Cookie to timeout in 30 days.
if ($saveCookie == 'Y') {
	setcookie("ADI_orders_filter", 		$filter, 	time()+5000000);
	setcookie("ADI_orders_area", 		$area, 		time()+5000000);
	setcookie("ADI_orders_sort_type", 	$sort, 		time()+5000000);
	setcookie("ADI_orders_sort_dir", 	$direction, time()+5000000);
	setcookie("ADI_orders_limit",		$limit,		time()+5000000);
	setcookie("ADI_orders_hardcopy",	$hardcopy, 	time()+5000000);
	setcookie("ADI_orders_hidden", 		$hidden, 	time()+5000000);
	$saveCookie = 'N';
}

// Handle actions.
if ($action == "Reminder") {
	$emlord = NullPost('selectedOrder');
	if ($emlord > 0) {
		$_SESSION['sn_error'] = '';
		$txt = SendReminder("Rem", $emlord);
		if ($txt == "Success!") {
			$msg = "The payment reminder was sent.";
		} elseif ($_SESSION['sn_error'] > '') {
			$msg = "An email error occurred and the payment reminder email was NOT sent.";
		} else {
			$msg = $txt;
		}
	}
	$action = '';
}

if ($err == '' && $action == "Assn") {
	if (!$sel_assn > 0) {
		trigger_error("No assn_id when action 'Assn' selected.");
		$action = '';
	} else {
		$_SESSION['sn_assn'] = $sel_assn;
		$lnk = "adiAssnInfo.php";
		$action = "goto";
	}
}

if ($err == '' && $action == "Home") {
	if (!$sel_home > 0) {
		trigger_error("No home_id when action 'Home' selected.");
		$action = '';
	} else { 
		$_SESSION['sn_home'] = $sel_home;
		$lnk = "adiHomeInfo.php";
		$action = "goto";
	}
}

// Inspection actions.
if ($err == '' && ($action == "Assign" || $action == "Enter" || $action == "Details" || $action == "Report")) {
	// Assign & Report use pop-ups opened by JavaScript below, so don't use $lnk or $goto here.
	// Report requires the order_id, not the insp_id.
	if ($action == "Report") {
		if (!$sel_order > 0) {
			trigger_error("No ord_id when 'Report' was selected.");
			$action = '';
		} else {
			$_SESSION['sn_order'] = $sel_order;
		}
	
	} elseif (!$sel_insp > 0) {
		trigger_error("No insp_id when inspection action selected.");
		$action = '';
		
	} else {
		$_SESSION['sn_insp'] = $sel_insp;
		if ($action == "Details")  {
			$lnk = "adiInspectionInfo.php";
			$action = "goto";
		} elseif ($action == "Enter") { 					
			$lnk = "adiInspectionClose.php";
			$action = "goto";
		}
	}
}

if ($action == "User") {
	if (!$sel_user > 0) {
		trigger_error("No user_id when action 'User' selected.");
		$action = '';
	} else {
		$_SESSION['sn_user'] = $sel_user;
		$lnk = "adiUserInfo.php";
		$action = "goto";
	}
}

if ($err == '' && $action > '' && $action != "goto" && $action != "searchall" 
	&& $action != "cancel" && $action != "Assign" && $action != "Report") {
	if (!$sel_order > 0) {
		trigger_error("No selected order when there should be. Action '" . $action . "' was ignored.");
		$action = '';		
	} else {
		switch ($action) {
			case "selected":
				$lnk = "adiOrderInfo.php";
				break;
			case "Submit":
				$lnk = "adiApproveOrder.php?action=Submit";
				break;
			case "Approve":
				$lnk = "adiApproveOrder.php?action=Approve";
				break;
			case "Pick Docs":
				$lnk = "adiPickDocuments.php";
				break;
			case "Receive":	
				$lnk = "adiPaymentEntry.php";
				break;
			case "Download":
				$lnk = "adiHardcopyOrders.php";
				break;
			case "Print":
				$lnk = "adiHardcopyOrders.php";
				break;
			case "Ready":
				$lnk = "adiHardcopyOrders.php";
				break;
			case "Ship":
				$lnk = "adiHardcopyOrders.php";
				break;
			case "Pickup":
				$lnk = "adiHardcopyOrders.php";
				break;
			case "Deliver":
				$lnk = "adiEmailOrder.php";
				break;
			case "Restore":
				$lnk = "adiRestoreOrder.php";
				break;			
			case "Email":
				$lnk = "adiEmailOrder.php";
				break;
			case "Resend":
				$lnk = "adiEmailOrder.php";
				break;
			default:
				trigger_error("Invalid remaining action code of '" . $action . "'");
				$action = '';
		} // end of switch
		if ($action > '') $action = "goto";
	} // end of good ord_id
} // end of other tests

if ($action == "cancel") {
	$_SESSION['sn_order'] = 0;
	if (isset($_SESSION['sn_orders_cam']))		unset($_SESSION['sn_orders_cam']);
	if (isset($_SESSION['sn_orders_ca']))		unset($_SESSION['sn_orders_ca']);
	if (isset($_SESSION['sn_orders_filter']))	unset($_SESSION['sn_orders_filter']);
	if (isset($_SESSION['sn_orders_area']))		unset($_SESSION['sn_orders_area']);
	if (isset($_SESSION['sn_orders_report']))	unset($_SESSION['sn_orders_report']);
	if (isset($_SESSION['sn_orders_sort']))		unset($_SESSION['sn_orders_sort']);
	if (isset($_SESSION['sn_orders_dir']))		unset($_SESSION['sn_orders_dir']);
	if (isset($_SESSION['sn_orders_sch_fld']))	unset($_SESSION['sn_orders_sch_fld']);
	if (isset($_SESSION['sn_orders_sch_for']))	unset($_SESSION['sn_orders_sch_for']);
	if (isset($_SESSION['sn_orders_page'])) 	unset($_SESSION['sn_orders_page']);
	if (isset($_SESSION['sn_orders_limit'])) 	unset($_SESSION['sn_orders_limit']);
	if (isset($_SESSION['sn_orders_month'])) 	unset($_SESSION['sn_orders_month']);
	if (isset($_SESSION['sn_orders_year'])) 	unset($_SESSION['sn_orders_year']);
	if (isset($_SESSION['sn_user_filter'])) 	unset($_SESSION['sn_user_filter']);
	$_SESSION['sn_return'] = '';
	$lnk = PagePop();
	$action = "goto";
	
} elseif ($err == '' && $action == "goto") {
	$_SESSION['sn_order'] 			= $sel_order;
	$_SESSION['sn_order_hold']		= $sel_order;
	$_SESSION['sn_orders_page'] 	= $page;
	$_SESSION['sn_orders_limit']	= $limit;
	$_SESSION['sn_orders_month'] 	= $filterMonth;
	$_SESSION['sn_orders_year']		= $filterYear;
	$_SESSION['sn_orders_hidden']	= $hidden;
	$_SESSION['sn_orders_archived'] = $archived;
} // end of "go to a page" action

// Get counts of current "special" items.
if ($err == '') {
	// Set up array:
	$pend = array();
	// Set up base sql:
	$txt =	'SELECT COUNT(*) FROM orders '
		.	'WHERE (NOT ord_status = "Cancelled" AND NOT ord_status = "Delivered")';
	if ($filterCAM > 0) $txt .= ' AND ord_cam = ' . $filterCAM;
	
	for($x=0;$x<8;$x++) {
		switch($x) {
			case 1:	
				$t = "Rush";
				$w = 'ord_rush = "Y"';
				break;
			case 2:
				$t = "Hardcopy";
				$w = 'ord_print = "Y"';
				break;
			case 3:
				$t = "RushHardcopy";
				$w = 'ord_rush = "Y" AND ord_print = "Y"';
				break;
			case 4:
				$t = "Refunds";
				$w = 'ord_fee_balance_due < 0';
				break;
			case 5:
				$t = "Blocked";
				$w = 'ord_home_blocked = "Y"';
				break;
			case 6:
				$t = "Normal";
				$w = 'NOT ord_rush = "Y" AND NOT ord_print = "Y" AND NOT ord_home_blocked = "Y"';
				break;
			case 7:
				$t = "Old";
				$w = 'NOT ord_rush = "Y"'
				.	' AND NOT ord_status = "Cancelled"'
				.	' AND NOT ord_status = "Delivered"'
				.	' AND NOT ord_status = "Refund Due"'
				.	' AND DATE_ADD(DATE(ord_entered_time), INTERVAL 7 DAY) '
				.	'< DATE(NOW())';
				break;
			default:
				$t = '';
				$w = '';
				break;	
		} // end of switch
		
		if ($t > '' && $w > '') {
			$s = $txt . " AND " . $w;
			$q = mysqli_query($conn, $s);
			if (!$q) {
				break;
			}
			$r = mysqli_fetch_row($q);
			$pend[$t] = $r[0];
			mysqli_free_result($q);
		}
	} // end of loop
}

mysqli_close($conn);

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
<meta http-equiv="Refresh" content="600">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Cache-control" content="no-cache">

<title>Orders</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">
<!--hide

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";

if (actn == "goto" && lnk > '') window.location.replace(lnk);

if (actn == "Assign") {
	var lnk = "adiInspectionAssign.php";
	var params = "toolbar=0, location=0, directories=0, status=0, menubar=0, scrollbars=0, " +
				 "width=375, height=350, top=200, left=300, resizable=1"; 
	var dialog = window.open(lnk, "Assign Dialog", params);
}

if (actn == "Report") {
	var url = "adiFormUpload.php?type=I";
	var atr = "width=750, height=600, screenX=100, left=100, screenY=50, top=50, scrollbars=yes, toolbar=no, location=no, directories=no, status=no, menubar=no, copyhistory=no, resizable=yes";
	var test = window.open(url, "InspReportDiag", atr);
}

actn = '';

var msg = "<?php echo $msg;?>";
if (msg > '') alert(msg);

function Action(actnType, actnID)
{
	if (actnType == "Details" || actnType == "Enter" || actnType == "Assign") {
		document.getElementById("selectedInsp").value = actnID;
	} else if (actnType == "Assn") {
		document.getElementById("selectedAssn").value = actnID;
	} else if (actnType == "Home") {
		document.getElementById("selectedHome").value = actnID;
	} else if (actnType == "User") {
		document.getElementById("selectedUser").value = actnID;
	} else {
		document.getElementById("selectedOrder").value = actnID;
	}
	SubmitIt(actnType);	
}

function AdminFee(id)
{
	if (id == undefined) {
		alert("No order ID.  Can't open Admin Fee pop-up.");
		return;
	}
	var opts = "status=0, toolbar=0, location=0, menubar=0, directories=0, resizable=1, scrollbars=1, height=600, width=900, left=250, top=50";
	var url = "adiAdminFeeClose.php?id=" + id;
	adminwindow = window.open(url, "adminwindow", opts);
}

function CancelUnpaid()
{
	var opts = "status=0, toolbar=0, location=0, menubar=0, directories=0, resizable=1, scrollbars=1, height=600, width=700, left=100, top=50";
	var url = "adiCancelUnpaidOrders.php";
	cancelwindow = window.open(url, "cancelwindow", opts);
}

function ChangedOther()
{
	document.getElementById("page").value = 1;
	var sch = document.getElementById('searchType').value;
	var txt = document.getElementById('searchFor').value;
	SubmitIt('');
}

function ChangedCheck(ctlname)
{
	if (document.getElementById(ctlname + "Ck").checked) {
		document.getElementById(ctlname).value = "Y";
	} else {
		document.getElementById(ctlname).value = "N";
	}
	ChangedOther();
}

function ChangedFilter()
{
	var ord = document.getElementById("filter").value;
	var oldfilter = document.getElementById("oldfilter").value;
	
	if (ord.substr(0,1) == "-") {
		SelectSet(document.adiOrderList['filter'], oldfilter);
		return;
	}
	
	if (ord == "Pending" || ord == "Held" || ord == "Unclosed" || ord == "New" || ord == "Submitted"
	|| ord == "Approved" || ord == "Pick Docs" || ord == "Downloaded" || ord == "Printed"
	|| ord == "Ready" || ord == "Pickup" || ord == "Payment" || ord == "Inspection" 
	|| ord == "Bank Form" || ord == "On Hold" || ord == "Delivered but Unpaid" || ord == "Refund Due"
	|| ord == "Rush (Pending)") {
		document.getElementById('hidden').value = "N";
		document.getElementById('archived').value = "N";
//		document.getElementById('hiddenCk').checked = false;
//		document.getElementById('archivedCk').checked = false;
	}
	
	if (ord == "Cancelled") 		document.getElementById("sort").value = "Cancelled";
	else if (ord == "Delivered")	document.getElementById("sort").value = "Delivered";
	else if (ord == "Unclosed")		document.getElementById("sort").value = "Closing";
	else if (ord == "Chargebacks")  document.getElementById("sort").value = "Payor Name";
	else document.getElementById("sort").value = "Entered";
	
	if (ord == "Completed" || ord == "Cancelled" || ord == "Delivered" || ord == "Updates" 
	|| ord == "All" || ord == "Hardcopy" || ord == "Refund Due" || ord == "Rush" 
	|| ord.substr(0, 2) == "w/") {
		document.getElementById("direction").value = "Descending";
	} else {
		document.getElementById("direction").value = "Ascending";
	}
	
	if (ord == "All" || ord == "Cancelled" || ord == "Delivered" || ord.substr(0, 2) == "w/" 
	|| ord == "Hardcopy" || ord == "Completed" || ord == "Updates") {
		document.getElementById('dateFilterCol').style.display = "";
		if (!(ord == "Hardcopy") && !(ord == "Updates")) {
			dte = new Date();
			myYear = dte.getFullYear();
			document.getElementById('filterYear').value = myYear;
			document.getElementById('filterMonth').value = "All";
		}
		
	} else {
		document.getElementById('filterMonth').value = 0;
		document.getElementById('filterYear').value = 0;
		document.getElementById('dateFilterCol').style.display = "none";
	}
	
	if (ord == "Delivered but Unpaid") {
		document.getElementById("filterRpt").value = "All Reports";
		document.getElementById("sort").value = "Closing";
		document.getElementById("direction").value = "Ascending";
	}
	
	if (ord == "Critical Orders") {
		document.getElementById("filterRpt").value = "All Reports";
		document.getElementById("sort").value = "Due Date";
		document.getElementById("direction").value = "Ascending";
	}
			
	if (ord == "Pending") {
		document.getElementById("filterRpt").value = "All Reports";
		document.getElementById("sort").value = "Due Date";
		document.getElementById("direction").value = "Ascending";
	}
			
	document.getElementById("page").value = 1;
	if (ord == "Unclosed" && document.getElementById('limit').value < 100) {
		document.getElementById('limit').value = 100;
	}

	document.getElementById("oldfilter").value = ord;
	
	SubmitIt('');
}

function ChangedMonth()
{
	var y1 = document.getElementById('filterYear').value;
	var y2 = <?php echo date('Y', time());?>;
	if (y1 == 0) document.getElementById('filterYear').value = y2;
	document.getElementById("searchFor").value = '';
	SubmitIt('');
}

function ChangedSearchFor()
{
	var txt = document.getElementById("searchFor").value;
	txt = txt.replace('"','');
	document.getElementById("searchFor").value = txt;
	document.getElementById("page").value = 1;
	document.getElementById('filterMonth').value = 0;	
	document.getElementById('filterYear').value = 0;
	SubmitIt('');
}

function ChangedSearchType()
{
	var typ = document.getElementById('searchType').value;
	if (typ == "Last 4 of CC") {
		document.getElementById('filter').value = "All";
		document.getElementById('sort').value = "Entered";
		document.getElementById('direction').value = "Descending";	
	}
	if (document.getElementById('searchFor').value > '') {
		SubmitIt('');
	} else {
		document.getElementById('searchFor').focus()
	}
}

function ChangedSort()
{
	var txt = document.getElementById("sort").value;
	
	if (txt.substring(0, 1) == "-") return;
	
	if (txt == "Entered" || txt == "Delivered" || txt == "Cancelled" || txt == "Paid" || txt == "Cgbk Date") {
		document.getElementById("direction").value = "Descending";
	} else {
		document.getElementById("direction").value = "Ascending";
	}

	document.getElementById("page").value = 1;
	SubmitIt(''); 
}

function ChangedYear()
{
	var y = document.getElementById('filterYear').value;
	if (y == 0) {
		document.getElementById('filterMonth').value = 0;
		document.getElementById('filterMonth').disabled = true;
	} else {
		document.getElementById('filterMonth').disabled = false;
	}
	document.getElementById("searchFor").value = '';
	SubmitIt('');
}

function ClearDates()
{
	document.getElementById('filterMonth').value = 0;	
	document.getElementById('filterYear').value = 0;
	SubmitIt('');
}

function ClearSearch()
{
	if (document.getElementById('filter').value == "Chargebacks") {
		document.getElementById('searchFor').value = '';
		document.getElementById('searchType').value = "Order Number";
		SubmitIt('');
	}
	
	if (!(document.getElementById('searchFor').value > '')) {
		return;
	} else {
//		document.getElementById('searchType').value = "Order Number";
		document.getElementById('searchFor').value='';
		document.getElementById('filter').value = "Pending";
		document.getElementById('direction').value = "ASCD"; 
		if (!(document.getElementById('filterCk') == undefined)) {
			document.getElementById('filterCk').checked = false;
		}
		SubmitIt('');
	}
}

function EnterRefund(ord)
{
	var opts = "status=0, toolbar=0, location=0, menubar=0, directories=0, resizable=0, scrollbars=1, height=575, width=550";
	mywindow = window.open("adiOrderRefund.php?id=" + ord, "mywindow", opts);
	mywindow.moveTo(350, 125); 
}

function HeadingSort(key)
{
	if (key == undefined) key = '';
	if (key > "") {
		if (key == document.getElementById("sort").value) {
			// just change the direction
			if (document.getElementById('direction').value == "Descending") {
				document.getElementById('direction').value = "Ascending";
			} else {
				document.getElementById('direction').value = "Descending";
			}
			ChangedOther();
			
		} else {
			// load the new key and its default
			document.getElementById("sort").value = key;
			if (key == "Delivered" || key == "Cancelled" || key == "Closing" || key == "Paid"
				|| key == "Cgbk Date" || key == "Cgbk Repaid") {
				document.getElementById('direction').value = "Descending";
			} else {
				document.getElementById('direction').value = "Ascending";
			}	
			ChangedSort();
		}
	}	
}

function HideOrders()
{
	var opts = "status=0, toolbar=0, location=0, menubar=0, directories=0, resizable=0, scrollbars=1, height=575, width=900";
	hidewindow = window.open("adiOrdersHide.php", "hidewindow", opts);
	hidewindow.moveTo(350, 125); 
}

function RestoreDefaults()
{
	var ut = "<?php echo $ut;?>";
	if (ut == "Public User") {
		document.getElementById('direction').value 		= "Descending";
		document.getElementById('filter').value 		= "All";
		document.getElementById('filterRpt').value 		= "All Reports";

	} else {
		document.getElementById('direction').value 		= "Ascending";
		document.getElementById('filter').value 		= "Pending";
		document.getElementById('filterRpt').value 		= "All Reports";
	}
	
	document.getElementById('sort').value 			= "Entered";
	document.getElementById('area').value 			= "(All)";
	document.getElementById('hidden').value 		= "N";
	document.getElementById('archived').value 		= "N";
	document.getElementById('filterCA').value 		= 0;
//	document.getElementById('filterCAM').value		= 0;
	document.getElementById('searchType').value 	= "Order Number";
	document.getElementById('searchFor').value 		= '';
	document.getElementById('page').value			= 1;
	document.getElementById('limit').value			= 100;

	if (!(document.getElementById('filterCk') == undefined)) {
		document.getElementById('filterCk').checked	= false;
	}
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

function ShowHide(ord, cngto, num, orig)
{
	if (ord == undefined) {
		alert("Missing order ID.  Can't show/hide.  Please advise Tech Support.");
		return;
	}
	if (cngto == undefined) cngto = "H";
	if (num == undefined) 	num = "";
	if (orig == undefined)	orig = "";
	
	if (cngto == "H") {
		var txt = "";
		
		if (!(num > '')) {
			txt = "Hide this order?";
		} else {
			if (orig > '') txt = "Hide Update order " + num + " ?";
			else txt = "Hide order " + num + " ?";
		}
		
		if (confirm(txt)) {
			document.getElementById('selectedOrder').value = ord;
	
			if (orig > '') {
				if (confirm("Also hide original order " + orig + "," 
							+ "\nif not already hidden?")) {
					document.getElementById('updatedOrder').value = orig;
				}
			}
			SubmitIt('hide');
			
		} else {
			return;
		}
		
	} else {
		document.getElementById('selectedOrder').value = ord;
		SubmitIt('show');
	}
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiOrderList);
	document.adiOrderList.submit();
}

//-->
</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	td.padleft {padding-left:5px}
</style>

</head>
<body>
<div class="container"> 

<form name="adiOrderList" action="adiOrderList.php" method="post">

<a id="top"></a>
<?php 
	$txt = '';
	if (isset($aryHeadings) && isset($filter) && substr($filter,0,1) != '-') {
		if (array_key_exists($filter, $aryHeadings)) {
			$txt = $aryHeadings[$filter];
			if ($hardcopy == "Y") $txt .= " - Hardcopy";
		} else {
			trigger_error("Filter '" . $filter . "' is missing from aryHeadings.");
			$txt = "Orders";
		}
	}
	PageHeader($txt);
	
	if ($err > '') {
		trigger_error(str_replace("<br>", "  ", $err));		
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: window.location.replace(' . "'adiMain.php'" .')">Main Menu</a>';
		die($err);
	}
	$action = '';
?>

<input type="hidden" name="saveCookie" 	id="saveCookie" value="<?php echo $saveCookie;?>" />
<input type="hidden" name="oldStatus"	id="oldStatus" />
<input type="hidden" name="newStatus"	id="newStatus" />
<input type="hidden" name="action" 		id="action" 	value="<?php echo $action;?>" />
<input type="hidden" name="selectedOrder" id="selectedOrder" value="0" />
<input type="hidden" name="updatedOrder"  id="updatedOrder" value="" />
<input type="hidden" name="selectedInsp"  id="selectedInsp" value="0" />
<input type="hidden" name="selectedAssn"  id="selectedAssn" value="0" />
<input type="hidden" name="selectedHome"  id="selectedHome" value="0" />
<input type="hidden" name="selectedUser"  id="selectedUser" value="0" />
<input type="hidden" name="hidden" 		id="hidden" 	value="<?php echo $hidden;?>" />
<input type="hidden" name="archived" 	id="archived" 	value="<?php echo $archived;?>" />
<input type="hidden" name="hardcopy" 	id="hardcopy" 	value="<?php echo $hardcopy;?>" />
<input type="hidden" name="oldfilter" 	id="oldfilter" 	value="<?php echo $oldfilter;?>" />

<?php
if ($specific_cam) { ?>
	<input type="hidden" name="filterCAM" value="<?php echo $filterCAM;?>" /><?php
} 
if ($specific_assn) { ?>
	<input type="hidden" name="filterCA" value="<?php echo $filterCA;?>" /><?php
} ?>

<table style="width:99%">
    <tr style="vertical-align:top">
    	<td style="width:60%; vertical-align:top">
    		<table>
    	
<?php
	// left side table 
	if ($username > '') { ?>
			  	<tr>
			    	<td colspan="3" class="largerblue" style="padding-bottom:5px">
			        	<b>Orders Involving&nbsp;<?php echo $username;?></b>
			        </td>
			    </tr> 
<?php
	} 

	if (isset($_SESSION['sn_homes_addr']) && $_SESSION['sn_homes_addr'] > '') { ?>
			  	<tr>
	            	<td colspan="3" class="largerblue" style="padding-bottom:5px">
	                	<b><?php if ($username > '') echo '&nbsp;&nbsp;for&nbsp;';
	                		else echo 'Orders for&nbsp;';
	                		echo $_SESSION['sn_homes_addr'];?>
	                	</b>
	                </td>
	            </tr><?php            
	}
	 	
	if ($ut == "System Admin") {
		if ($cam > 0) {	?>
				<tr>
					<td colspan="3" style="padding-bottom:5px">
						<span class="largerblue"><?php echo $camalias;?></span>
						<input type="hidden" name="filterCAM" value="<?php echo $filterCAM;?>" />
					</td>
				</tr><?php
				
		} else { ?>
	            <tr id="camRow">
	                <td style="padding-bottom:5px">Client</td>
	                <td colspan="2" style="padding-bottom:5px">
	                    <select name="filterCAM" id="filterCAM" onchange="javascript: ChangedOther()" >
	                    	<option value = "0" <?php if ($filterCAM == 0) 
	                    		echo 'selected="selected"';?> >(All)</option><?php
					$SQLtx = "SELECT cam_id, cam_alias, IF(cam_active = 'N', 'Inactive', 'Active')"
						   . " FROM cam ORDER BY cam_active DESC, cam_alias ASC";
	                OptionGroupsFromQuery($SQLtx, 0, 1, $filterCAM, 2);	?>
	                    </select>
	                </td>
            	</tr>
				<?php
        } // end of cam = 0			
	} // end of system admin
	
	if ($specific_assn) { ?>
				<tr>
					<td colspan="3" class="largerblue" style="padding-bottom:7px; height: 32px;">
						<?php echo $assnname;?>
					</td>
				</tr><?php
			
	} else { ?>
	            <tr id="assnRow">
	                <td style="padding-bottom:5px; padding-right:5px">Association</td>
	                <td colspan="2">
	                    <select name="filterCA" id="filterCA" onchange="javascript: ChangedOther()" >
	                        <option value = "0" <?php if ($filterCA == 0) echo 'selected="selected"';?> >(All)</option>           
    <?php
		if ($user > 0) {
			// orders shown are for a specific user of any type.
			$SQLtx = "SELECT DISTINCT orders.ord_ca, ca1.ca_alias "
				   . "FROM orders INNER JOIN ca1 ON orders.ord_ca = ca1.ca_id "
				   . "WHERE (orders.ord_rqstr_id = " . $user
				   . ' OR orders.ord_rqstr_email LIKE "' . $useremail . '"'
				   . ' OR orders.ord_ship_email LIKE "' . $useremail . '"'
				   . ' OR orders.ord_payor_email LIKE "' . $useremail . '")';
				   
			// if this is a specific client, limit to only orders associations managed by that client. 
			if ($filterCAM > 0) $SQLtx .= " AND orders.ord_cam = " . $filterCAM;
			$SQLtx .= " ORDER BY ca1.ca_alias";
			OptionsFromQuery($SQLtx, 0, 1, $filterCA);
			
		} elseif ($filterCAM > 0) {
			$SQLtx = "SELECT ca_id, ca1.ca_alias, IF(ca_active = 'N', 'Inactive', 'Active') AS Active "
					."FROM ca1 ";
			$whereCA = "";
			if ($filterCAM > 0) $whereCA = addWhere("ca_cam = " . $filterCAM, $whereCA);
			if ($ut == "Manager")
				$whereCA = addWhere("( ca_manager = 0 OR ca_manager = " . $un 
						. " OR ca_assistant = " . $un . " OR ca_assistant2 = " . $un . " )", 
						$whereCA);
			if ($ut == "Assistant")
				$whereCA = addWhere("(ca_assistant = 0 OR ca_assistant = " . $un 
					. " OR ca_assistant2 = " . $un . ")", $whereCA);
				
			$SQLtx .= $whereCA . " ORDER BY ca_active DESC, ca_alias ASC";
			OptionGroupsFromQuery($SQLtx, 0, 1, $filterCA, 2);	
		} ?>
		                    </select>
		                </td>
		            </tr>
<?php
	} ?>
    	
		            <tr>
		                <td style="height:25px; padding-right:5px">Show Me</td>
		                <td style="width: 47px">
		                    <select name="filter" id="filter" onchange="ChangedFilter()" >
		                    <?php //OptionsFromArray($aryFilter, $filter); ?>
		                    <?php 
		                    	$last = '';
		                    	foreach($aryShowMe as $i => $a) { 
		                    		if ($a[0] != $last) {
		                    			if ($last > '') echo '</optgroup>';
		                    			echo '<optgroup label="' . $a[0] . '">';
		                    			$last = $a[0];
		                    		}
		                    		echo '<option value="' . $a[1] . '"';
		                    		if ($a[1] == $filter) echo ' selected';
		                    		echo '>';
		                    		if (isset($a[2])) echo $a[2];
		                    		else echo $a[1];
		                    		echo '</option>';
		                    	} // end of loop
		                    	echo '</optgroup>'; ?>
		                    </select>
		                </td>	
						
		                <td class="padleft" id="dateFilterCol">For Year
		                	<select name="filterYear" id="filterYear" onchange="ChangedYear()" ><?php
								OptionsFromArray2($aryYear, $filterYear);?>
		                    </select>&nbsp;&nbsp;Month
		                	<select name="filterMonth" id="filterMonth" onchange="ChangedMonth()" ><?php
								OptionsFromArray2($aryMonth, $filterMonth);?>
		                    </select>&nbsp;&nbsp;
		                    <span style="font-size:smaller"><a href="javascript: ClearDates()">Clear Dates</a></span>
		                </td>
		            </tr>
            
<?php
		if ($ut != "Public User") { ?>
		            <tr>
		            	<td>Include:</td>
		                <td colspan="2" style="font-size:smaller">
		                	<input type="checkbox" name="hardcopyCk" id="hardcopyCk"<?php
		                    	if ($hardcopy == "Y") echo ' checked';
								?> onClick="ChangedCheck('hardcopy')" />Only Hardcopy
		
		                    &nbsp;&nbsp;
		                	<input type="checkbox" name="hiddenCk" id="hiddenCk" <?php
		                    	if ($hidden == "Y") echo 'checked ';?>onClick="ChangedCheck('hidden')" />Hidden Orders
		
		                    &nbsp;&nbsp;
		                	<input type="checkbox" name="archivedCk" id="archivedCk" <?php
		                    	if ($archived == "Y") echo 'checked ';?>onClick="ChangedCheck('archived')" />Archived Orders
		                </td>
		            </tr>
<?php	} ?>
            
		            <tr style="height:25px">
		            	<td style="padding-right:5px">Report Type&nbsp;</td>
		                <td style="width: 47px">
		                	<select name="filterRpt" id="filterRpt" onchange="SubmitIt('')" >
		                    	<?php OptionsFromArray($aryReports, $filterRpt);?>
		                    </select>
		                </td>
		                <td id="statescol" class="padleft">State:&nbsp;
		                    <select name="area" id="area" onchange="javascript: ChangedOther()" >
		                    <?php OptionsFromArray($aryArea, $area);?>
		                    </select>
		                </td>
		            </tr>
		                
		            <tr>
		                <td style="height:25px">Sort By&nbsp;</td>
		                <td style="width: 47px">
		                    <select name="sort" id="sort" onchange="javascript: ChangedSort()" >
		                    <?php OptionsFromArray3($arySort, $sort); ?>
		                    </select>&nbsp;&nbsp;
		                </td>
		                <td colspan="2" class="padleft">
		                    <select name="direction" id="direction" onchange="javascript: ChangedOther()" >
		                        <option value="Ascending"<?php 
		                        	if ($direction == "Ascending") echo ' selected="selected"';?>>
		                        	Ascd</option>
		                        <option value="Descending"<?php 
		                        	if ($direction == "Descending") echo ' selected="selected"';?>>
		                        	Desc</option>
		                    </select>&nbsp;&nbsp;
		<?php if ($filterCAM == 0) {	?>
		                	<input type="checkbox" name="CAMSort" id="CAMSort" 
		                		onclick="javascript: ChangedOther()" 
		                		<?php if ($CAMSort == 'Y') echo 'checked="checked" ';?> />
		                	Include Management Firm
		<?php }	?>                                
		                </td>
		            </tr>
		            <tr id="searchLine">
		                <td style="height:25px">Search&nbsp;</td>
		                <td style="width: 47px">
		                    <select name="searchType" id="searchType" onchange="ChangedSearchType()">
		                    <?php OptionsFromArray3($arySearch, $searchType); ?>
		                    </select>
		                </td>
		                <td class="padleft">
		                    <input type="text" name="searchFor" id="searchFor" size="20" 
		                    	value="<?php echo $searchFor;?>" onchange="ChangedSearchFor()" />
							<span style="font-size:smaller;float:right">&nbsp;&nbsp;
								<a href="javascript: ClearSearch()">Clear Search</a>
							</span>
		                </td>
		            </tr>
<?php if ($ut != "Public User") { ?>		            
		            <tr>
		            	<td>&nbsp;</td>
		            	<td colspan="2" class="adiblue" style="font-size:80%; padding-bottom:1px">
		            		<input type="checkbox" name="filterCk" id="filterCk"
		            			<?php if ($filterCk == "Y") echo ' checked ';?>
		            			onclick="SubmitIt()" />
		            		Include only orders matching other filters in search results.<br>
		            		<span style="padding-left:25px">
		            			(If not checked, all orders matching search will be returned.)
		            		</span>
		            	</td>
		            </tr>
<?php } ?>		            
		            <tr id="recsperpage">
		                <td style="height:25px">Recs/Page&nbsp;</td>
		                <td colspan="2">
		                    <select name="limit" id="limit" onchange="SubmitIt('')" >
		                    <?php OptionsFromArray($aryLimit, $limit);?>
		                    </select>
		                    <span style="padding-left:10px">
								Page&nbsp;
			                    <select name="page" id="page" onchange="SubmitIt('')" ><?php 
									foreach($aryPages as $key => $val) {
										echo '<option value="' . $val . '"';
										if ($val == $page) echo ' selected';
										echo '>' . $val . '</option>';
									} ?>
			                    </select>
			                </span>
			                <span style="font-size:smaller; float:right">
			                	<a href="javascript: SubmitIt('cookie')">Use My Default Settings</a>
			                </span>
		                </td>
		            </tr><?php
            
            if ($ut == "System Admin" && $searchFor > "" && ($filterCAM > 0 || $filterCA > 0)) { ?>
		            <tr>
		            	<td colspan="3" style="height:30px; text-align:center"><?php
		 				if ($filterCA > 0) {
							echo "Search results are limited to a single association.";
						} else {
							echo "Search results are limited to a single client.";
						}?>
						</td>
		           	</tr><?php
			} ?>
		        </table>
		    </td>
        
        <td style="width:25%; text-align:left; padding-top:2px">
        
<?php
		if ($showAdmin) { ?>
            <table id="flagsTbl" style="border-spacing: 0px; padding: 0px">
                <tr><td style="font-size: smaller"><b>Hide Codes:</b></td></tr><?php
				
			if ($filter != "Unclosed") { ?>
                <tr><td style="font-size: smaller">Click H to Hide order.</td></tr><?php
			}
			if ($hidden == "Y" || $searchFor > '') { ?>
                <tr><td style="font-size: smaller">Click U to Unhide order.</td></tr><?php
			}
			if ($filterCAM > 0 && $admintracking == "N") { 
				// don't display
			} elseif ($filter == "Closed") { 
				// don't display
			} else { ?>
                <tr><td style="font-size: smaller">Click C to Close order.</td></tr><?php
			} ?>
            </table>
<?php	} ?>
            
        </td>
		</span>        
<?php // end of middle column, beginning of right column. ?>        
        <td style="float:right">
        	<table>
        		<tr><td style="text-align:left"><a href="adiMain.php">Main Menu</a></td></tr>
        		<tr><td style="text-align:left"><a href="#" 
        			onclick="document.adiOrderList.submit(); return false;">Refresh List</a>
        		</td></tr>
        		<tr><td style="text-align:left"><a href="#" onclick="document.getElementById('saveCookie').value = 'Y'; document.adiOrderList.submit(); return false;">
        			Save Page Settings</a></td></tr>
        		<tr id="defaults"><td style="text-align:left">
        			<a href="#" onclick="javascript: RestoreDefaults()">Restore Defaults</a>
        		</td></tr>
<?php
	if ($filterCAM > 0 && $_SESSION['sn_can_edit'] == "Y" 
		&& ($filter == "Completed" || $filter == "All" || $filter == "Delivered")) { ?>                
				<tr>
					<td style="text-align:left; padding-top:10px">
                		<a href="javascript: HideOrders()">Hide Orders by Date</a>
                	</td>
                </tr><?php
	}
	
//	if ($filter != "Cancelled" && ($ut == "System Admin" || $ut == "Client Admin")) { 
//		if ($filterCAM == 8 || $filterCAM == 495) { 
	if ($filter != "Cancelled" && $ut == "System Admin") { ?>
				<tr>
					<td style="text-align:left; padding-top:10px">
                		<a href="javascript: CancelUnpaid()">Cancel Unpaid Orders</a>
                	</td>
                </tr><?php	//	}        
	}
	
	if (PagePrevGet() != "adiMain.php") { ?>
    			<tr>
    				<td style="text-align:left; padding-top:5px">
    					<a href="javascript: SubmitIt('cancel')">Back</a>
    				</td>
    			</tr><?php
    }
?>		
            </table>

			<span style="vertical-align:bottom">
	        	<table id="colors" style="padding:1px; padding-top:25px">
	                <tr>
	                	<td style="height:18px; text-align:left; font-size:smaller">
	                		<b>Color Key:</b>
	                	</td><?php
						if ($ut != "Public User") { ?>
	                    	<td style="height:30px; font-size:smaller">Pending</td><?php
						} ?>
	                </tr>
		<?php if ($pend['Normal'] > 0) { ?>	                
	                <tr>
	                	<td style="text-align:left; border:solid 1px; border-color:#999; font-size:smaller">
	                		Normal Order
	                	</td><?php
						if ($ut != "Public User") { ?>
	                    	<td style="text-align:center; font-size:smaller">
	                    		<b><?php echo $pend['Normal'];?></b>
	                    	</td><?php
						} ?>
	                </tr>
		<?php } 
			  if ($pend['Rush'] > 0) { ?>	       
	                <tr>
	                	<td style="text-align:left; background:#F9F; font-size:smaller">
	                		Rush Order
	                	</td><?php
						if ($ut != "Public User") { ?>
		                    <td style="text-align:center; font-size:smaller">
		                    	<b><?php echo $pend['Rush'];?></b>
		                    </td><?php
						} ?>
	                </tr><?php
			  }
			  if ($pend['Hardcopy'] > 0) { ?>	                
	                <tr>
	                	<td style="text-align:left; background:#6CF; font-size:smaller">
	                		Hardcopy Order
	                	</td><?php
						if ($ut != "Public User") { ?>
	                    	<td style="text-align:center; font-size:smaller">
	                    		<b><?php echo $pend['Hardcopy'];?></b>
	                    	</td><?php
						} ?>
	                </tr><?php
	          }
	          if ($pend['RushHardcopy'] > 0) { ?>
	                <tr>
	                	<td style="text-align:left; background:#C9F; font-size:smaller">
	                		Rush Hardcopy
	                	</td><?php
						if ($ut != "Public User") { ?>
	                    	<td style="text-align:center; font-size:smaller">
	                    		<b><?php echo $pend['RushHardcopy'];?></b>
	                    	</td><?php
						} ?>
	                </tr><?php
	           }
	           if ($ut != "Public User") { 
	           	 if ($pend['Old'] > 0) { ?>
	                <tr>
	                	<td style="background:#FF9; text-align:left; font-size:smaller">7+ Days Old</td>
	                    <td style="text-align:center; font-size:smaller">
	                    	<b><?php echo $pend['Old'];?></b>
	                    </td>
	                </tr><?php
	             }
	             if ($pend['Refunds'] > 0) { ?>
	                <tr>
	                	<td style="text-align:left; background:#9F3; font-size:smaller">
	                		Refund Due
	                	</td>
	                	<td style="text-align:center; font-size:smaller">
	                		<b><?php echo $pend['Refunds'];?></b>
	                	</td>
	                </tr><?php
	             }
	             if ($pend['Blocked'] > 0) { ?>
	                <tr>
	                	<td style="text-align:left; background:#FC9; font-size:smaller">
	                		Blocked Home
	                	</td>
	                	<td style="text-align:center; font-size:smaller">
	                		<b><?php echo $pend['Blocked'];?></b>
	                	</td>
	                </tr><?php
	             }
	           } ?>
            	</table>
	        </span>
	    </td>
    </tr>
</table>

<table id="navTop" style="width:99%; border-style:none">
	<tr>
        <td style="height:40px; width:25%; text-align:left; font-size:smaller">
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
        <td style="width:50%; text-align:center; font-size:smaller"><i><?php
			if ($showAdmin) {
        		echo "Note: An order with active closing info cannot be hidden until the closing is recorded.";
			} else {
				echo "&nbsp;";
			} ?></i>
        </td>
        <td style="width:25%; text-align:right">
        	<input type="submit" name="cmdFirstTop" id="cmdFirstTop" 	value="|<" />&nbsp;
        	<input type="submit" name="cmdPrevTop" 	id="cmdPrevTop" 	value="<" />&nbsp;
        	<input type="submit" name="cmdNextTop" 	id="cmdNextTop" 	value="&gt;" />&nbsp;
        	<input type="submit" name="cmdLastTop" 	id="cmdLastTop" 	value="&gt;|" />
        </td>
    </tr>
</table>
<?php
if ($totalrecs == 0) { ?>
  <p style="text-align:center">There are no orders matching your search criteria.</p>
<?php
} else {	

	if ($ut == "Public User" && $filter == "Payment Due") { ?>
  <p style="text-align:center; color:red; font-weight:bold; font-size:120%; margin-top:5px">
  	No work can be done on these orders until payment is received.
  </p><?php
  	} ?>

<table class="table table-striped" style="width:99%">
	<tr>
		<th onclick="HeadingSort('Number')" style="height:25px">Order #</th>
        <th onclick="HeadingSort('Report')">Report</th>
<?php
	if ($filter != "Chargebacks") {	?>
        <th>Extras</th><?php
    } ?>
<?php
	if ($sort == "Credit Card" || $searchType == "Last 4 of CC") { ?>
    	<th onclick="HeadingSort('Order Status')">Status</th>
        <th style="width:65px" onclick="HeadingSort('Paid')">Trans Date</th>
		<th>Card Holder</th>
		<th style="width:30px; padding-right:5px; text-align:center">Last 4</th>
		<th style="padding-right:5px; text-align:right">Amount</th>
		<th style="width:75px">Charge Status</th>
		<th>Reference</th>
        <th onclick="HeadingSort('Home')">Home/Unit</th><?php

	} else { 
		// NOT last4 of credit card 
		if ($filter == "Payment Due" || $sort == "How Paid") { ?>
			<th style="padding-right:5px" onclick="HeadingSort('How Paid')">Payment By</th><?php
		}
		// The next columns shown are determined by $aryColumns
		if (!array_key_exists($filter, $aryColumns)) {
			trigger_error("Filter " . $filter . " is not in aryColumns.");
		} else {
			$a = $aryColumns[$filter];
			foreach($a as $i => $col) {
				switch($col) {
				case "Status": ?>				
			    	<th onclick="HeadingSort('Status')">Status</th><?php
			    	break;
			    case "Ordered": ?>	
			        <th style="width:65px" onclick="HeadingSort('Entered')">Ordered</th><?php
			        break;
			    case "Paid": ?>	
			        <th style="width:65px" onclick="HeadingSort('Paid')"><?php
			        if ($filter == "Chargebacks") echo "Charged";
			        else echo "Appr/Paid";?></th><?php
			        break;
			    case "Due": ?>
			        <th style="width:65px" onclick="HeadingSort('Due Date')">Due</th><?php
			    	break;
			    case "Closing": ?>
			        <th style="width:65px" onclick="HeadingSort('Closing')">Closing</th><?php
			        break;
			    case "Delivered": ?>
			        <th style="width:65px" onclick="HeadingSort('Delivered')">Delivered</th><?php
			    	break;
			    case "Cancelled": ?>
			        <th style="width:65px" onclick="HeadingSort('Cancelled')">Cancelled</th><?php 
			        break;
			    case "Chargeback": ?>
			    	<th onclick="HeadingSort('Cgbk Case')">Case Number</th>
			    	<th style="width:65px" onclick="HeadingSort('Cgbk Date')">Cgbk Date</th>
			    	<th style="width:65px" onclick="HeadingSort('Cgbk Repaid')">Repaid</th><?php
			    	break;
			    case "Insp Status": ?>
			    	<th>Insp Status</th><?php
			    	break;
			    case "Card": ?>
					<th style="padding-right:5px; text-align:center">Last4/Ck#</th><?php
					break;
				case "Amt": ?>
					<th>Amount</th><?php
					break;
			    case "Critical": ?>
			        <th style="padding-right:5px">Critical</th><?php
			    	break;
				} // end switch
			} // end foreach col in array
		} // end of in aryColumns	
	
		// All selections get the ones that follow 
if ($filter != "Critical Orders" & !($filter == "Chargebacks" && $sort == "Requestor")) {	?>
		<th style="padding-right:5px" onclick="HeadingSort('Assn.')">Association</th><?php
} ?>
        <th onclick="HeadingSort('Home')">Home/Unit</th><?php
        
		if ($ut == "Public User") { ?>
			<th onclick="HeadingSort('My Role')">My Role</th><?php
		} else { 
			if ($filter == "Chargebacks") { ?>
	        	<th onclick="HeadingSort('Payor Name')">Cardholder</th><?php
	        	if (substr($searchType, 0, 5) == "Rqstr" || $sort == "Requestor") { ?>
	        		<th onclick="HeadingSort('Requestor')">Requestor</th><?php
	        	} 
			} else {
				if ($searchType == "Payor Name" || $sort == "Payor Name") { ?>      
	        		<th onclick="HeadingSort('Payor Name')">Payor Name</th><?php
	        	} elseif (substr($searchType, 0, 5) == "Rqstr" || $sort == "Requestor") { ?>
	        		<th onclick="HeadingSort('Requestor')">Requestor</th><?php
	        	} ?>
	    		<th style="text-align:center">Action</th><?php
				if ($showAdmin) { ?>
					<th><?php
		            	if ($filter == "Unclosed") echo 'Close';
						else echo 'Hide';?>
		            </th><?php
		        }
		    }
		} 
	} ?>
    </tr>
    
<?php    
    $conn = ConnectDB(); 
/*
	Create the chargebacks temp table.
	Table name is chargebacks_list. It contains pfp_ord, pfp_pnref, pfp_cgbk_code, pfp_cgbk_date,
	  and pfp_cgbk_paid.
	REMEMBER: temporary tables are dropped when connection is closed. This table must be
	  re-created when printing the list of orders.
*/
	$sql = 'DROP TEMPORARY TABLE IF EXISTS chargebacks_dates, chargeback_list';
	$qry = mysqli_query($conn, $sql);
	
	$sql = 'CREATE TEMPORARY TABLE chargebacks_dates AS '
		.	'SELECT pfp_ord AS pfp_ordID, MAX(pfp_time) AS pfp_dte FROM pfp_data '
		.	'WHERE pfp_cgbk_case > "" '
		.	'GROUP BY pfp_ord';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = "Unable to create chargebacks_dates table:\r\n"
			. " Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n";
		trigger_error($txt);
		$err = "Failed to retrieve necessary data. Contact Tech Support.";
		
	} else {
		$sql = 'CREATE TEMPORARY TABLE chargebacks_list AS '
			.	'SELECT pfp_ord, pfp_cgbk_case, pfp_cgbk_date, pfp_cgbk_paid FROM pfp_data '
			.	'INNER JOIN chargebacks_dates ON pfp_ord = pfp_ordID AND pfp_time = pfp_dte '
			.	'ORDER BY pfp_ord';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$txt = "Unable to create chargebacks_list table:\r\n  Err: "
				. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n";
			trigger_error($txt);
			$err = "Failed to retrieve necessary data. Contact Tech Support.";
		}
	}

	// Create the create the critical_days table.
	// REMEMBER: temporary tables are dropped when connection is closed.
	$sql = "CALL CriticalDays_Create()";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = "Failed to create critical_days table for detail:\n  Error: "
			. mysqli_error($conn);
		trigger_error($txt);
		mysqli_close($conn);
		die("<br>Failed to retrieve necessary data. Contact Tech Support.");
	}
	
	$sql =	'SELECT orders.*, lender_forms.lender_short, lender_uploads.uploads_bank, '
		.	'inspections.*, addendums.adden_form, '
		.	'cam.cam_code, cam.cam_admin_fee_tracking, cam.cam_use_submit_step, '
		.	'pfp_cgbk_case, pfp_cgbk_date, pfp_cgbk_paid, '
		.	'products.prod_display_name, '
		.	'ca1.ca_name AS assnName, ca1.ca_alias as alias, '
		.	'users.user_last AS enteredbyname, users.user_email as enteredbyemail, '
		.	'lu_order_status.list_order AS statusOrder, '
		.	'IF(ord_rqstr_id = ' . $user . ' OR ord_rqstr_email = "' . $ue . '", 1,'
		.	 ' IF(ord_ship_email = "' . $ue . '", 2,'
		.	  ' IF(ord_payor_email = "' . $ue . '", 3,'
		.	   ' IF(INSTR(ord_addl_emails, "' . $ue . '") > 0, 4, 5'
		.	')))) AS user_role, '
		.	'IF(crit_days IS NULL, 999, IF(crit_days < 0, -1, IF(crit_days = 0, 0,'
		.	' IF(crit_days = 1, 1, 2)))) AS crit_days';
	
	$sql .=	' FROM orders '
		.	'LEFT JOIN lender_forms ON orders.ord_lender_id = lender_forms.lender_id '
		.   'LEFT JOIN lender_uploads ON orders.ord_id = lender_uploads.uploads_ord '
		.	'LEFT JOIN users ON orders.ord_rqstr_id = users.user_id '
		.	'LEFT JOIN inspections ON orders.ord_id = inspections.insp_ord_id '
		.	'LEFT JOIN addendums ON orders.ord_adden_id = addendums.adden_id '
		.	'INNER JOIN cam ON orders.ord_cam = cam.cam_id '
		.	'INNER JOIN ca1 ON orders.ord_ca = ca1.ca_id '
		.	'INNER JOIN products ON orders.ord_prod_id = products.prod_id '
		.	'LEFT JOIN lu_order_status ON orders.ord_status = lu_order_status.lu_value '
		.	'LEFT JOIN chargebacks_list ON orders.ord_id = pfp_ord '
		.	'LEFT JOIN critical_days ON ord_id = crit_id ';
		  
    $sql .= $where;
    
    $str = '';
    if ($CAMSort == 'Y') $str .= "cam_code ASC, ";
    if (!array_key_exists($sort, $arySort)) {
    	trigger_error("Key '" . $sort . "' is not in arySort");
    	$str .= "ord_entered_time";
    } else {
    	$str .= $arySort[$sort];
    }
    if ($direction == "Ascending") $str = str_replace(" DESC", " ASC", $str);
    else $str = str_replace(" ASC", " DESC", $str);
    
    $str = " ORDER BY " . $str;
    $sql .= $str;
    $sql .=	" LIMIT " . $start . "," . $limit;

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = mysqli_error($conn);
		mysqli_close($conn);
		trigger_error("Could not retrieve orders for list:\n  Error: " 
			. $txt . "\n  SQL: " . $sql . "\n");
		$err = "Could not retrieve orders.  Please try again later.<br>" 
			. "If the problem persists, please contact Tech Support.";
		die($err);
		
	} else {
		// Get the data.
		while ($row = mysqli_fetch_assoc($qry)) {
			extract($row); 
			if (is_null($pfp_cgbk_case)) $pfp_cgbk_case = '';
			$lend_there = true;
			$blank_there = true;
			$misc_there = true;
			$insp_there = true;
			$formspath = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/forms/"
				. str_pad($ord_id, 8, "0", STR_PAD_LEFT);
			if ($ord_lender_id > -1) {
				$lend_there = is_file($formspath . "_Lender.pdf");
				clearstatcache(true);
			}
			if ($ord_lender_id == 0) {
				$blank_there = is_file($formspath . "_BlankLender.pdf");
				clearstatcache(true);
			} 
			if ($ord_misc_id > -1) {
				$misc_there = is_file($formspath . "_Misc.pdf");
				clearstatcache(true);
			} 
			if ($ord_inspect_id > -1 && $insp_report == "Y") {
				$insp_there = is_file($formspath . "_Inspection.pdf");
				clearstatcache(true);
			} 
			$cgbk = strlen($pfp_cgbk_case) > 0;
			?>
<!-- NOTE:  Row background color should change based on specific criteria. 
			Rush, Hardcopy, -->
				
	<tr<?php 
			if ($ord_rush == 'Y') 						
				echo ' style="background-color:#F9F"';
			elseif ($ord_print == 'Y') 						
				echo ' style="background-color:#6CF"';
			elseif ($ord_rush == "Y" && $ord_print == "Y") 	
				echo ' style="background-color:#C9F"';
				
			elseif ($ut != "Public User") {
				if (strlen($ord_archive_file) > 0) 					
						echo ' style="background-color:#999"';
				elseif ($ord_status == "Refund Due") 			
					echo ' style="background-color:#9F3"';
				elseif ($ord_status != "Cancelled" 
					&& $ord_status != "Delivered" 
					&& date('Y-m-d', strtotime($ord_entered_time . " + 7 days")) 
						< date('Y-m-d', time()) )
					echo ' style="background-color:#FF9"';
				elseif ($ord_home_blocked == 'Y') 				
					echo ' style="background-color:#FC9"';
			}
	?>>
		<td style="height:22px; padding-right:5px">
        	<a href="javascript: Selected(<?php echo $ord_id;?>)"><?php echo $ord_number;?></a>
        </td>
        
        <td style="padding-right:5px"><?php
			$txt = '';
			if ($ord_report_type == "Custom") $txt .= $prod_display_name;
			else $txt .= $ord_report_type;
			if ($ord_update_for > '') $txt .= " Update";
			echo $txt;?>
        </td>

<?php
	if ($filter != "Chargebacks") { ?>
        <td style="padding-right:5px"><?php
			$txt = '';
			if ($ord_lender_id > -1) {
				if ($ord_lender_id == 0) {
					$txt = $uploads_bank;
					if (strlen($txt) > 23) $txt = substr($txt, 0, 22) . "..";
					$txt = "Manual Lender Form -<br>" . $txt;
				} else {
					$txt = $lender_short;
					if (strlen($txt) > 23) $txt = substr($txt, 0, 22) . "..";
					$txt = "Automated Lender Form -<br>" . $txt . " (" . $ord_lender_id . ")";
				}
			}
			if ($ord_adden_id > 0) {
				if ($txt > '') $txt .= '<br>';
				$txt .= $adden_form;	
			}
			if ($ord_misc_id > 0) {
				if ($txt > '') $txt .= '<br>';
				$txt .= "Special Doc";	
			}
			if ($ord_inspect != "N") {
				if ($txt > '') $txt .= '<br>';
				$txt .= 'Inspection';	
			}
			if ($ord_payment_method == "(No Charge)") {
				if ($txt > '') $txt .= '<br>';
				$txt .= 'No Charge';
			}
			echo $txt . '&nbsp;';?>
        </td><?php
	} ?>

<?php
			
	// If search is for last 4, show CC info and street address.  
	// Otherwise, show dates, association and street address.	
 	if ($sort == "Credit Card" || $searchType == "Last 4 of CC") { ?>
 		<td style="padding-right:5px"><?php
			if ($ord_status == "On Hold") {
				echo '<span style="color:red"><b>On Hold</b></span>';
			} elseif ($cgbk) {
				echo '<span style="color:red"><b>Chargeback</b></span>';
			} else {
				echo $ord_status;
			} ?>
 		</td>
		<td style="padding-right:5px"><?php
			if (GoodDate($ord_payment_time)) echo date('m-d-y', strtotime($ord_payment_time));
			else echo '&nbsp;'; ?>
		</td>
		<td style="padding-right:5px"><?php
       		if ($ord_payor_name > '') echo $ord_payor_name;
        	else echo $ord_rqstr_name;?>
        </td>	    
        <td style="text-align:center; padding-right:5px">
        	<?php echo "-" . $ord_cc_last4; ?>
        </td>
		<td style="padding-right:5px; text-align:right"><?php
			echo number_format($ord_fee_total, 2);?>
		</td>
		<td style="padding-right:5px"><?php
			if ($ord_cc_refund > '') {
				if ($ord_fee_refunded == ($ord_fee_paid * -1)) {
					echo "Full Refund";
				} else {
					echo "Partial Credit";
				}
			} elseif ($ord_cc_charge > '') {
				echo "Charged";
			} elseif ($ord_cc_hold > '') {
				echo "Approved";
			} else {
				echo '&nbsp;';
			} ?>
		</td>
		<td style="padding-right:5px"><?php
			if ($ord_cc_refund > '') echo $ord_cc_refund;
			elseif ($ord_cc_charge > '') echo $ord_cc_charge;
			elseif ($ord_cc_hold > '') echo $ord_cc_hold;
			else echo '&nbsp;'; ?>
		</td>
		
		<td style="padding-right:5px"><?php
			echo trim($ord_home_house . " " . $ord_home_street . " " . $ord_home_unit);?>			
		</td>
<?php
	} else { 
		// search_type NOT Last 4 of CC
		
		if ($filter == "Payment Due" || $sort == "How Paid") { ?>
			<td style="padding-right:5px">
				<?php echo $ord_payment_method; ?>
			</td><?php
		}

// The next columns shown are determined by $aryColumns
if (array_key_exists($filter, $aryColumns)) {
	$a = $aryColumns[$filter];
	foreach($a as $i => $col) {
		switch($col) {
		case "Status": ?>				
	    	<td style="padding-right:5px"><?php 
				if ($ut == "Public User") {
					if ($ord_status == "Payment") {
						echo '<span style="color:red; font-weight:bold">Payment Needed</span>';
					} elseif ($ord_status == "Cancelled") {
						echo '<b>Cancelled</b>';
					} elseif ($ord_status == "Delivered" || $ord_status == "Refund Due") {
						echo 'Completed';
					} elseif ($ord_status == "On Hold") {
						echo '<span style="color:red"><b>On Hold</b></span>';
					} elseif ($ord_status == "Inspection") {
						echo 'Awaiting Inspection';
					} elseif ($ord_status != "Bank Form" || $ord_lender_id > 0) {
						echo 'Processing';
					} else {
						if ($blank_there) echo 'Completing Manual Form';
						else echo '<span style="color:red; font-weight:bold">Need Bank Form</span>';
					}
				} else {
					if ($ord_status == "On Hold") {
						echo '<span style="color:red"><b>On Hold</b></span>';
					} elseif ($cgbk) {
						echo '<span style="color:red"><b>Chargeback</b></span>';
					} else {
						echo $ord_status;
					}
				} ?>
	        </td><?php
	    	break;
	    	
	    case "Ordered": ?>	
	        <td style="padding-right:5px">
	        	<?php echo date('m-d-y', strtotime($ord_entered_time));?>
	        </td><?php
	        break;
	        
	    case "Paid": ?>	
			<td style="padding-right:5px"><?php
				if (GoodDate($ord_payment_time)) echo date('m-d-y', strtotime($ord_payment_time)); 
				echo '&nbsp;'; ?>
			</td><?php
	        break;
	        
	    case "Due": ?>
	    	<td style="padding-right:5px"><?php
	    		if (GoodDate($ord_due_date)) echo date('m-d-y', strtotime($ord_due_date));
	    		else echo '&nbsp;'; ?>
	        </td><?php
	    	break;
	    	
	    case "Closing": ?>
			<td style="padding-right:5px"><?php	
				if (GoodDate($ord_closing_date)) echo date('m-d-y', strtotime($ord_closing_date));
				else echo '&nbsp;'; ?>
			</td><?php
			break;
			
	    case "Delivered": ?>
	        <td style="padding-right:5px"><?php
				if (GoodDate($ord_delivered_time)) echo date('m-d-y', strtotime($ord_delivered_time));
				else echo '&nbsp;';?>
	        </td><?php
	    	break;
	    	
	    case "Cancelled": ?>
	        <td style="padding-right:5px"><?php
				if (GoodDate($ord_cancelled_time)) echo date('m-d-y', strtotime($ord_cancelled_time));
				else echo '&nbsp;';?>
	        </td><?php
	        break;
	        
	    case "Chargeback": ?>
	    	<td><?php echo $pfp_cgbk_case;?></td>
	    	<td><?php if (GoodDate($pfp_cgbk_date)) echo date('m-d-y', strtotime($pfp_cgbk_date));
	    			else echo '&nbsp;'?></td>
	    	<td><?php if (GoodDate($pfp_cgbk_paid)) echo date('m-d-y', strtotime($pfp_cgbk_paid));
	    			else echo '--';?></td><?php
	    	break;
	    	
	    case "Insp Status": ?>
	    	<td><?php 
			if (strlen($insp_status) == 0) echo '&nbsp;';
			elseif ($insp_status == 0) echo 'Not Assigned';	    	
			elseif ($insp_status == 1) echo 'Assigned';
	    	elseif ($insp_status == 3) echo 'Awaiting Report';
	    	elseif ($insp_status == 5) echo 'Completed';
	    	elseif ($insp_status == 9) echo 'Cancelled';?>
	    	</td><?php
	    	break;
	    	
	    case "Card": ?>
			<td style="padding-right:5px; text-align:center"><?php
				if ($ord_cc_last4 > '') echo $ord_cc_last4;
				elseif ($ord_ck_number > '') echo $ord_ck_number;
				else echo '&nbsp;'; ?>
			</td><?php
			break;
			
		case "Amt": ?>
			<td style="text-align:right">
				<?php echo number_format($ord_fee_balance_due * -1, 2); ?>
			</td><?php
			break;
			
	    case "Critical": ?>
	        <td style="padding-right:5px"><?php
	        	if ($crit_days == 999) echo '&nbsp;';
	        	elseif ($crit_days == -1) echo
	        		'<span style="color:red"><b>Past Due</b></span>';
	        	elseif ($crit_days == 0) echo
	        		'<span style="color:red"><b>Today</b></span>';
	        	elseif ($crit_days == 1) echo
	        		'<span style="color:red"><b>Tomorrow</b></span>';
	        	else echo '--'; ?>
	        </td><?php
	    	break;
			
		} // end switch
	} // end foreach col in array
} // end of array key exists

if ($filter != "Critical Orders" && !($filter == "Chargebacks" && $sort == "Requestor")) { ?>
        <td style="padding-right:5px"><?php 
			if ($alias > '') $txt = $alias; else $txt = $assnName;
			if (strlen($txt) > 28) $txt = substr($txt, 0, 26) . "..";
			if ($ut == "Public User") {
				echo $txt;
			} else { ?>
            <a href="javascript: Action('Assn', '<?php echo $ord_ca;?>')"><?php echo $txt;?></a><?php
			} ?>
        </td><?php
} ?>       
       
        <td style="padding-right:5px"><?php 
			$txt = trim($ord_home_house . " " . $ord_home_street . " " . $ord_home_unit);			
			if ($ut == "Public User") {
				echo $txt;
			} else { ?>
            <a href="javascript: Action('Home', '<?php echo $ord_home;?>')"><?php echo $txt;?></a><?php
			} ?>
        </td><?php
        
		// Do not show last two columns for Public Users.
		if ($ut == "Public User") {	
			if ($user_role == 1)		$txt = "Requestor";
			elseif ($user_role == 2)	$txt = "Recipient";
			elseif ($user_role == 3)	$txt = "Payor";
			elseif ($user_role == 4)	$txt = "Cc:";
			else 						$txt = "&nbsp;"; ?>
	        <td style="padding-right:5px"><?php echo $txt;?></td>    
<?php
	    } else { 
	    	// not a public user 
	    	if ($filter == "Chargebacks") { ?>
		        <td style="padding-right:5px"><?php
	        		echo $ord_payor_name; ?>
		        </td><?php
		        if ($sort == "Requestor" || substr($searchType, 0, 5) == "Rqstr") { ?>
			        <td style="padding-right:5px"><?php
		        		echo $ord_rqstr_name; ?>
			        </td><?php
			    }
	    	
	    	} else {
	    		if ($searchType == "Payor Name" || $sort == "Payor Name") { ?>
		        <td style="padding-right:5px"><?php
	        		echo $ord_payor_name; ?>
		        </td><?php
	        	} elseif (substr($searchType, 0, 5) == "Rqstr" || $sort == "Requestor") { ?>
			        <td style="padding-right:5px"><?php
		        		echo $ord_rqstr_name; ?>
			        </td><?php
			    }
	        } 
	        
	        if ($filter != "Chargebacks") { ?>
	        
	        <td style="text-align:center"><?php		// Only certain user types can process orders.
			$txt = '--';
			$goto = 'N';
			$myID = $ord_id;
			
			switch ($ord_status) {
				case "New":	
					if ($cam_use_submit_step == "Y") {
						if ($_SESSION['sn_can_submit'] == 'Y') {
							$txt = "Submit";
							$goto = 'Y';
						}
					} elseif ($_SESSION['sn_can_approve'] == 'Y') {
						$txt = "Approve";
						$goto = 'Y';
					}
					break;
					
				case "Payment":
					$txt = 'Reminder';
					$goto = 'Y';
					break;
					
				case "Submitted":
					if ($_SESSION['sn_can_approve'] == 'Y') {
						$txt = "Approve";
						$goto = 'Y';
					}
					break;
					
				case "Approved":
					if ($_SESSION['sn_can_deliver'] == 'Y') {
						if ($ord_lender_id > -1 && !$lend_there) {
							$txt = "(lender)";
							$goto = "N";
						} elseif ($ord_misc_id > -1 && !$misc_there) {
							$txt = "(misc)";
							$goto = "N";
						} elseif ($ord_inspect_id > -1 && !$insp_there) {
							$txt = "(insp)";
							$goto = "N";
						} else {
							$txt = "Pick Docs";
							$goto = 'Y';
						}
					}
					break;
					
				case "Pick Docs":
					if ($ord_print == 'Y') {
						if ($_SESSION['sn_can_print'] == 'Y') {
							$txt = "Download";
							$goto = 'Y';
						}
					} elseif ($_SESSION['sn_can_deliver'] == 'Y') {
						$txt = "Deliver";
						$goto = 'Y';
					}
					break;
				
				case "Downloaded":
					if ($ord_print == 'Y' && $_SESSION['sn_can_print'] == 'Y') {
						$txt = "Print";
						$goto = 'Y';
					}
					break;
					
				case "Printed":
					if ($_SESSION['sn_can_ship'] == 'Y') {
						$txt = "Ready";
						$goto = "Y";
					}
					break;
					
				case "Ready":
					if ($ord_print == 'Y' && $_SESSION['sn_can_ship'] == 'Y') {
						$txt = "Ship";
						$goto = 'Y';
					} elseif ($ord_print == 'N' && $_SESSION['sn_can_deliver'] == 'Y') {
						$txt = "Deliver";
						$goto = 'Y';
					}
					break;
					
				case "Pickup":
					if ($ord_print == 'Y' && $_SESSION['sn_can_ship'] == 'Y') {
						$txt = "Deliver";
						$goto = 'Y';
					}
					break;
					
				case "Delivered":
					if ($ord_fee_balance_due > 0 && $_SESSION['sn_can_pay'] == 'Y') {
						$txt = "Receive";
						$goto = 'Y';
						
					} elseif ($_SESSION['sn_can_deliver'] == 'Y') {
						if ($ord_print == 'Y') $txt = "Email";
						else $txt = "Resend";
						$goto = 'Y';
					}
					break;
					
				case "On Hold":
					// Option removed 2020-08-28.
					$txt = '';
					$goto = '';
					break;
					
				case "Cancelled":
					// Don't allow restoring, at all.
					/*
					if ($_SESSION['sn_user_type'] == "System Admin" 
					|| $_SESSION['sn_user_type'] == "Client Admin") {
						// Can it be restored?  NOT if already refunded.
						if ($ord_fee_refunded == 0) { 
							$txt = "Restore";
							$goto = 'Y';
						}
					} */
					break;
					
				case "Inspection":
					if ($ord_inspect_id == -1) {
						$txt = 'ERROR';
						$goto = 'N';
					
					} elseif ($insp_status == 3 || 
						($insp_status != 9  && $insp_report == "P")) {
							$myID = $ord_id;
							$txt = "Report";
							$goto = "Y";
							
					} else {
						$myID = $ord_inspect_id;
						$txt = "Details";
						$goto = 'Y';
						
						if ($_SESSION['sn_can_inspect'] == 'Y') {
							if ($insp_status == 0) {
								$txt = "Assign";
							} elseif ($insp_status == 1) {
								$txt = "Enter";
							}
						}
					}
					break;
					
				case "Refund Due":
					if ($_SESSION['sn_can_pay'] == "Y") {
						$txt = "Pay";
						$goto = "javascript: EnterRefund(" . $ord_id . ")";
					}
					break;
			} // end of switch
			
			if (strlen($ord_archive_file) > 0) {
				$goto = "N";
				$txt = "(Archived)";
			}
			
			if ($goto == 'N') { 
				echo $txt;
				
			} elseif ($goto == 'Y') { 
				?><a href="javascript: Action('<?php 
					echo $txt . "'," . $myID;?>)"><?php echo $txt;?></a>

<?php		} else { 	
				?><a href="<?php echo $goto;?>"><?php echo $txt;?></a>
<?php		} ?>
		</td>
        
<?php
	} // end of not Chargebacks
	
	if ($showAdmin) { ?>
        
        <td style="text-align:center">
<?php			if (strlen($ord_archive_file) > 0) {
					echo '--';
				} elseif ($cam_admin_fee_tracking == "Y" && $ord_admin_xfer_flag == "P"
					&& $ord_status != "Cancelled") {
					?><a href="javascript: AdminFee('<?php echo $ord_id;?>')">C</a><?php
				} elseif ($ord_display == "N") {
					?><a href="javascript: ShowHide('<?php echo $ord_id;?>', 'S')">U</a><?php
					
				} elseif ($ord_status == "Cancelled" ||
						($ord_status == "Delivered" || $ord_fee_balance_due == 0 
						 && $ord_admin_xfer_flag != "P")) { 
					?><a href="javascript: ShowHide('<?php 
						echo $ord_id . "', 'H', '" . $ord_number . "', '" . $ord_update_for . "'";
					?>)">H</a><?php
				} else {
					echo '--';
				}
?>
		</td>
<?php
			} // end of if showadmin
		} // end of not public user 
    } // end of not last 4 of cc
?>
    </tr>
    
<?php	} // end of while records returned ?>
	</table>
<?php
	}	// end of good query
} // end of records > 0
?>

<table id="navBot" style="width:99%; border-style: none; border-spacing: 0px; padding: 0px">
    <tr style="vertical-align:bottom">
    	<td style="height:35px; width:25%; font-size:smaller">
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
    	<td style="width:25%; text-align: center"><a href="javascript: SubmitIt('cancel')">Back</a></td>
    	<td style="width:25%; text-align: center"><a href="#top">Top</a></td>
    	<td style="width:25%; text-align: right">
            <input type="submit" name="cmdFirstBottom" id="cmdFirstBottom" 	value="|<" />&nbsp;
            <input type="submit" name="cmdPrevBottom" 	id="cmdPrevBottom" 	value="<" />&nbsp;
            <input type="submit" name="cmdNextBottom" 	id="cmdNextBottom" 	value="&gt;" />&nbsp;
            <input type="submit" name="cmdLastBottom" 	id="cmdLastBottom" 	value="&gt;|" />
        </td>
    </tr>
</table>

</form>

<script type="text/javascript">

	var ret		= "<?php echo $return;?>";
	var beg 	= <?php echo $start;?>;
	var page	= <?php echo $page;?>;
	var pages	= <?php echo $pages;?>;
	var num 	= <?php if(isset($totalrecs)) echo $totalrecs; else echo 0;?>;
	var lim 	= <?php echo $limit;?>;
	var caID 	= <?php echo $assn;?>;
	var homeID 	= <?php echo $home;?>;
	var UID		= <?php echo $user;?>;
	var fltr	= "<?php echo $filter;?>";
	var ut		= "<?php echo $ut;?>";
	var cam		= <?php echo $cam;?>;
	var states	= "<?php if ($showStates) echo "Y"; else echo "N";?>";
	
//	if (ret > '') alert(ret);

	if (page == 1) {
		document.getElementById("cmdFirstTop").disabled = "disabled";
		document.getElementById("cmdFirstBottom").disabled = "disabled";
		document.getElementById("cmdPrevTop").disabled = "disabled";
		document.getElementById("cmdPrevBottom").disabled = "disabled";
	}
	
	if (page == pages) {
		document.getElementById("cmdLastTop").disabled = "disabled";
		document.getElementById("cmdLastBottom").disabled = "disabled";
		document.getElementById("cmdNextTop").disabled = "disabled";
		document.getElementById("cmdNextBottom").disabled = "disabled";
	}
	
	if (ut == "Public User") {
		document.getElementById('assnRow').style.display = "none";
		document.getElementById('recsperpage').style.display = "none";
	}
	
	if (num == 0) {
		document.getElementById("navTop").style.display = "none";
		document.getElementById("navBot").style.display = "none";
		
		var firstpass = "<?php echo $firstpass;?>";
		
		if (firstpass == "Y") {
			if (fltr == "All") {
				if (ut == "Public User")	alert("You have no previous orders.");
				else if (homeID > 0) 		alert("There are no orders for that home.");
				else if (caID > 0)			alert("There are no orders for that association.");
				else if (UID > 0)			alert("There are no orders for that user.");
				else if (cam > 0)			alert("There are no orders for your company."); 
				SubmitIt('cancel');
			}
			
		} else {
			alert("No orders meet your search criteria.");
		}
	}
	
	if (states == "N") {
		document.getElementById('statescol').style.display = "none";
	}
	
	if (document.getElementById("saveCookie").value == 'Y') {
		document.getElementById("saveCookie").value = 'N';
		alert ("Updated cookie has been sent.");
	}
	
	if (fltr == "All" || fltr == "Cancelled" || fltr == "Delivered" || fltr == "Hardcopy" 
	|| fltr == "Completed" || fltr == "Updates" || fltr.substr(0, 2) == "w/") {
		document.getElementById('dateFilterCol').style.display = "table-cell";
		if (document.getElementById('filterYear').value == 0) {
			document.getElementById('filterMonth').disabled = true;
		}
	} else {
		document.getElementById('filterMonth').value = 0;
		document.getElementById('filterYear').value = 0;
		document.getElementById('dateFilterCol').style.display = "none";
	}
	
	document.getElementById('searchFor').focus();	
	document.getElementById('action').value = '';
	
</script>

 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
