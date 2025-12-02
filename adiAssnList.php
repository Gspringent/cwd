<?php
include_once("adiInclude.php");
SessionSet(false, "adiAssnList");

/*
	2024-08-20 - Changed references to ADI to ResaleDocPro.
*/

// Navigation.
PagePut("adiAssnList.php");

// Reset assn vars.  These are reloaded if an association is selected.
$_SESSION['sn_assn'] 		= 0;
$_SESSION['sn_assn_new'] 	= 'N';
$_SESSION['sn_assn_cam']	= 0;

// Get session vars.
$cam    = $_SESSION['sn_client'];
$un		= $_SESSION['sn_user_id'];
$ut 	= $_SESSION['sn_user_type'];
$uZip 	= $_SESSION['sn_user_zip'];
$uState	= $_SESSION['sn_user_state'];

if ($ut == "Public User") {
	$t = '<span class="warning">You are not allowed to view this page.</span><br><br>'
		. '<span style="fontsize:larger"><a href="adiLogout.php">Exit</a></span>';
	die($t);
}

// This is to get list of manager/assistant associations.
if (isset($_SESSION['sn_assn_mgr_id'])) $mgr_id = $_SESSION['sn_assn_mgr_id'];
else $mgr_id = -1;
if (isset($_SESSION['sn_assn_mgr_name'])) $manager_name = $_SESSION['sn_assn_mgr_name'];
else $manager_name = '';

// Load variables.
$lnk = '';
$err = '';
$msg = '';

if (!isset($_GET['action'])) {
	$action = NullPost('action');
} else {
	$action = $_GET['action'];
	include_once("eUnifyInclude.php");
}

$selectedCA = NullPost('selectedCA');
$selectedCAM= NullPost('selectedCAM',6);
$start 		= NullPost('start', 0);
$inactiveCk = CheckBoxPost('inactiveCk');
$cam_auto_deliver_days = 30;

$saveCookie = NullPost('saveCookie', 'N');
$totalrecs	= 0;
$conn 		= ConnectDB();

if (isset($_POST['CAMSort']))					$CAMSort = 'Y';
else											$CAMSort = 'N';

if ($_SESSION['sn_user_cam'] > 0)				$filterCAM = $_SESSION['sn_user_cam'];
elseif (isset($_POST['filterCAM']))				$filterCAM = $_POST['filterCAM'];
elseif (isset($_SESSION['sn_assn_f2']))			$filterCAM = $_SESSION['sn_assn_f2'];
elseif ($cam > 0)								$filterCAM = $cam;
else											$filterCAM = 0;  // All associations.

if (isset($_GET['filter']))						$filter = $_GET['filter'];
elseif (isset($_POST['filter']))				$filter = $_POST['filter'];
elseif (isset($_SESSION['sn_assn_f0']))			$filter = $_SESSION['sn_assn_f0'];
elseif (isset($_COOKIE['ADI_assn_filter']))		$filter = $_COOKIE['ADI_assn_filter'];
else 											$filter = "Active";

if (isset($_GET['filterType']))					$filterType = $_GET['filterType'];
elseif (isset($_POST['filterType']))			$filterType = $_POST['filterType'];
elseif (isset($_SESSION['sn_assn_f3']))			$filterType = $_SESSION['sn_assn_f3'];
elseif (isset($_COOKIE['ADI_assn_filterType']))	$filterType = $_COOKIE['ADI_assn_filterType'];
else 											$filterType = "All";

if (isset($_POST['area']))						$area = $_POST['area'];
elseif (isset($_SESSION['sn_assn_f1']))			$area = $_SESSION['sn_assn_f1'];
elseif (isset($_COOKIE['ADI_assn_area']))		$area = $_COOKIE['ADI_assn_area'];
else 											$area = "All";

if (isset($_POST['sort'])) 						$sort = $_POST['sort'];
elseif (isset($_SESSION['sn_assn_sort']))		$sort = $_SESSION['sn_assn_sort'];
elseif (isset($_COOKIE['ADI_assn_sort_type'])) 	$sort = $_COOKIE['ADI_assn_sort_type'];
else 											$sort = "Assn Name";

if (isset($_POST['direction']))					$direction = $_POST['direction'];
elseif (isset($_SESSION['sn_assn_dir']))		$direction = $_SESSION['sn_assn_dir'];
elseif (isset($_COOKIE['ADI_assn_sort_dir']))	$direction = $_COOKIE['ADI_assn_sort_dir'];
else											$direction = "Ascending";

if (isset($_POST['searchType']))				$searchType = $_POST['searchType'];
elseif (isset($_SESSION['sn_assn_s1']))			$searchType = $_SESSION['sn_assn_s1'];
else 											$searchType = 'Name';

if (isset($_POST['searchFor']))					$searchFor = $_POST['searchFor'];
elseif (isset($_SESSION['sn_assn_s2']))			$searchFor = $_SESSION['sn_assn_s2'];
else 											$searchFor = '';

if (isset($_POST['limit']))						$limit = $_POST['limit'];
elseif (isset($_COOKIE['ADI_assn_limit']))		$limit = $_COOKIE['ADI_assn_limit'];
else											$limit = 100;

// Update Session for this page load.
$_SESSION['sn_assn_f0'] 				= $filter;
$_SESSION['sn_assn_f1'] 				= $area;
$_SESSION['sn_assn_f2']					= $filterCAM;
$_SESSION['sn_assn_f3']					= $filterType;
$_SESSION['sn_assn_sort'] 				= $sort;
$_SESSION['sn_assn_dir'] 				= $direction;
$_SESSION['sn_assn_s1'] 				= $searchType;
$_SESSION['sn_assn_s2'] 				= $searchFor;

$aryFilter = array();
	$aryFilter["Active"]	 	= "ca_active = 'Y'";
	$aryFilter["Inactive"] 		= "ca_active = 'N'";
	$aryFilter["All"]		 	= "1 = 1";

$aryFilterType = array();
	$aryFilterType["All"]			= "1 = 1";
	$aryFilterType["Masters"]		= "ca_relationship = 'M'";
	$aryFilterType["Subs"]			= "ca_relationship = 'S'";
	$aryFilterType["Independents"]	= "ca_relationship = 'I'";
	$aryFilterType["Condos"]		= "ca_type = 'C'";
	$aryFilterType["HOAs/PUDs"]		= "ca_type = 'P'";
	$aryFilterType["Needs Review"]	= "NOT ca_active = 'N'";
	// logic for ca_last_update dates added below.

$aryArea	= array("All");
$tmpAry 	= array();
$tmpAry2 	= array();

// Gets states serviced. Array is sorted after retrieving.
$sql = "SELECT cam_states_serviced FROM cam ";
	// array is sorted after loading
if ($filterCAM > 0) {
	$sql .= "WHERE cam_id = " . $filterCAM;
} else {
	$sql .= "WHERE cam_active = 'Y'";
}
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	$err = "Failed when retrieving list of states serviced.<br>"
		. "If the problem persists, please contact Tech Support.";
	$txt = "Failed when retrieving list of states serviced:\r\n  Err: " . mysqli_error($conn) 
		. "\r\n  SQL: " . $sql . "\r\n";
	trigger_error($txt);
	
} else {
	while($row = mysqli_fetch_row($qry)) {
		$str = trim($row[0]);
		while(strpos($str, ' ') !== false) {$str = str_replace(' ', ',', $str);}  // in case spaces were used
		while(strpos($str, ';') !== false) {$str = str_replace(';', ',', $str);}  // in case semi-colons were used
		$str = trim($str);
		if (strlen($str) > 0) {
			$tmpAry = explode(",", $str);
			foreach($tmpAry as $st) {
				if (strlen($st) > 0) $tmpAry2[] = trim($st);
			}
		}
		$tmpAry2 = array_unique($tmpAry2);
		asort($tmpAry2);
		foreach ($tmpAry2 as $st) {
			$aryArea[] = $st;
		}
	}
	mysqli_free_result($qry);
}
if (count($aryArea) == 2) {		// "All" plus only one other
	$aryArea = array();
	$aryArea[] = "All";
}

$arySort = array();
	$arySort["Assn Name"] 		= "ca_name";
	$arySort["Client ID"]		= "ca_clients_id";
	$arySort["ADI ID"]			= "ca_id";
if (count($aryArea) > 1 && $area == "All") {
	$arySort["State"]			= "ca_state";
}	
if ($filter == "All") {
	$arySort["Active/Not"]		= "ca_active";
}
if ($ut != "Manager") { 	
	$arySort["Manager"]			= "mgr";
}
if ($ut != "Assistant") {
	$arySort["Assistant"]		= "ast1";
	$arySort["Assistant 2"]		= "ast2";
}
	$arySort["Active Homes"] 	= "home_count";
	$arySort["Inactive Homes"]	= "inactive_count";
	$arySort["# Docs"] 			= "doc_count";
	$arySort["# Orders"]		= "order_count";
	$arySort["Last Update"]		= "ca_oldest_update";

$arySearch 	= array('Name', 'Client ID', 'ADI ID');
if ($ut != "Manager") { 	
	$arySearch[] = "Manager";
}
if ($ut != "Assistant") {
	$arySearch[] = "Assistants";
}

$aryLimit 	= array(25, 50, 100, 500, 1000);

$aryAssns = array();
$aryOrder = array();
$aryPrint = array();
$where = '';

if ($err == '' && $action == '') {
	// build the WHERE
	if ($filterCAM > 0) 	$where = addWhere('ca1.ca_cam = ' . $filterCAM, $where);
	else $where = addWhere('cam.cam_active = "Y"', $where);
	
	if ($filter != 'All')		$where = addWhere($aryFilter[$filter], $where);
	if ($filterType != 'All')	$where = addWhere($aryFilterType[$filterType], $where);
	if ($area != 'All')			$where = addWhere('ca1.ca_state = "' . $area . '"', $where);
	
/*
	User type filters
	New 01-28-2015: 
		Ability to link from UserInfo page added. Using that link shows ONLY
			those CAs to which that manager/assistant is assiged.  It does not 
			include the "no manager assigned" ones.
		If this page is NOT linked to UserInfo, manager/assistant will 
			also see unassigned associations.
		Assistants can only see those they are an assistant for.  Managers can see any for 
			which they are listed as the manager OR the assistant.
*/
	if ($mgr_id > 0) {
		$where = addWhere('(ca_manager = ' . $mgr_id 
			. ' OR ca_assistant = ' . $mgr_id 
			. ' OR ca_assistant2 = ' . $mgr_id . ')', $where);
		
	} else {
		if ($ut == "Assistant") { 
			$where = addWhere(
				'(ca_assistant = 0 OR ca_assistant = ' . $un . ' OR ca_assistant2 = ' . $un . ')',
				 $where);
		}
		if ($ut == "Manager") {
			$where = addWhere(
				'(ca_manager = 0 OR ca_manager = ' . $un 
			.	' OR ca_assistant = ' . $un . ' OR ca_assistant2 = ' . $un . ')',
			$where);
		}
	}
	if ($ut == "Inspector") 
		$where = addWhere('(ca_inspector = 0 OR ca_inspector = ' . $un . ')', $where);
	
	$sch = CleanText($searchFor);

	if ($sch > '') {
		if ($searchType == 'Name' || $searchType == "Client ID" || $searchType == "ADI ID") {
			if ($searchType == 'Name') $where = addWhere(
				'(ca_name LIKE "%' . $sch . '%" OR ca_alias LIKE "%' . $sch . '%")', $where);
			elseif ($searchType == 'Client ID') $where = addWhere('ca_clients_id = "' . $sch . '"', $where);
			elseif ($searchType == 'ADI ID')  $where = addWhere('ca1.ca_id = "' . $sch . '"', $where);
		} else {
			$n = explode(' ', $sch);
			$c = count($n);
			if ($searchType == 'Manager') {
				if ($c > 1) {
					$where = addWhere(
					'(m.user_last LIKE "%' . $n[$c-1] . '%" AND m.user_first  LIKE "%' . $n[0] . '%")', $where);
				} else {	
					$where = addWhere(
					'(m.user_last LIKE "%' . $sch . '%" OR m.user_first  LIKE "%' . $sch . '%")', $where);
				}
				
			} elseif ($searchType == 'Assistants') {
				if ($c > 1) {
					$where = addWhere(
					'((a1.user_last LIKE "%' . $n[$c-1] . '%" AND a1.user_first  LIKE "%' . $n[0] . '%") OR '
					. '(a2.user_last LIKE "%' . $n[$c-1] . '%" AND a2.user_first  LIKE "%' . $n[0] . '%"))',
					$where);
				} else {
					$where = addWhere(
					'(a1.user_last LIKE "%' . $sch . '%" OR a1.user_first  LIKE "%' . $sch . '%" OR '
					. 'a2.user_last LIKE "%' . $sch . '%" OR a2.user_first  LIKE "%' . $sch . '%")', 
					$where);
				}
			}
		}
	} // end of add search SQL
	
    $sql = 'SELECT ca1.ca_cam, ca1.ca_id, ca_clients_id, '
	.  'ca1.ca_state, ca1.ca_name, ca1.ca_alias, ca_active, ca_relationship, '
	.  'ca1.ca_manager, ca1.ca_assistant, ca1.ca_assistant2, '
	.  'IF (ca_manager = 0, "(Any)", IF (ca_manager = -1, "(None)",'
	.  ' TRIM(CONCAT(m.user_last, ", ", m.user_first, " ", m.user_middle)) )) AS mgr, '
	.  'IF (ca_assistant = 0, "(Any)", IF (ca_assistant = -1, "(None)",'
	.  ' TRIM(CONCAT(a1.user_last, ", ", a1.user_first, " ", a1.user_middle)) )) AS ast1, '
	.  'IF (a2.user_last > "", TRIM(CONCAT(a2.user_last, ", ", a2.user_first, " ", a2.user_middle)), "") AS ast2, ' 
	.  'cam.cam_code, cam.cam_alias, cam.cam_type, cam.cam_auto_deliver_days, '
	.  'SUM(IF(home_active = "Y", 1, 0)) AS home_count, SUM(IF(home_active = "Y", 0, 1)) AS inactive_count '
//	.  'SUM(IF(doc_include = "NONE", 0, 1)) AS doc_count, SUM(IF(doc_include = "NONE", 1, 0)) AS bad_docs '
	.  'FROM ca1 '
	.  'INNER JOIN cam ON ca1.ca_cam = cam.cam_id '
	.  'LEFT JOIN homes ON ca1.ca_id = homes.home_ca '
//	.  'LEFT JOIN documents ON ca1.ca_id = documents.doc_ca '
	.  'LEFT JOIN users m ON ca1.ca_manager = m.user_id '
	.  'LEFT JOIN users a1 ON ca1.ca_assistant = a1.user_id '
	.  'LEFT JOIN users a2 ON ca1.ca_assistant2 = a2.user_id ';
	$sql .= $where . ' GROUP BY ca1.ca_id';
		
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve association data. ";
		$txt = $err . mysqli_error($conn) . " SQL: " . $sql;
		trigger_error($txt);
		$err .=  "If the problem persists, please contact Tech Support.";
		
	} else {
		// Get the data.
		$totalrecs = mysqli_num_rows($qry);

		if ($totalrecs > 0) {
			while ($row = mysqli_fetch_assoc($qry)) {
				extract($row);
				$aryAssns[$ca_id] = $row;
			}
			mysqli_free_result($qry);
			
			$where2 = '';
			if ($cam > 0) $where2 = addWhere("ca_cam = " . $cam, $where2);
			$where2 = addWhere($aryFilter[$filter], $where2);
			if ($filterType != "Needs Review") $where2 = addWhere($aryFilterType[$filterType], $where2);
			if ($area != 'All') $where2 = addWhere($aryArea[$area], $where2);
			
			if ($err == '') {
				$sql = 'SELECT ca_id AS docCA, SUM(IF(doc_include = "NONE", 0, 1)) AS goods, '
					.	'SUM(IF(doc_include = "NONE", 1, 0)) AS bads '
					.	'FROM ca1 LEFT JOIN documents ON ca_id = doc_ca '
					. 	$where2 . ' GROUP BY ca_id';
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					$err = "Error when retrieving document counts.<br>"
						. "If the problem persists, please contact Tech Support.";
					trigger_error("Failed to retrieve document counts:\r\n  Err: " . mysqli_error($conn)
						. "\r\n  SQL: " . $sql . "\r\n");
				} else {
					
					while($row = mysqli_fetch_assoc($qry)) {
						extract($row);
						if (array_key_exists($docCA, $aryAssns)) {
							$aryAssns[$docCA]['doc_count'] = $goods;
							$aryAssns[$docCA]['old_docs'] = $bads;
						}
					}
					mysqli_free_result($qry);
				}		
			}

			if ($err == '') {
				// Get the order counts
				$sql = 'SELECT ca_id as ordCA, COUNT(ord_id) FROM ca1 '
					.	'LEFT OUTER JOIN orders ON ca_id = ord_ca '
					. 	$where2
					.	' GROUP BY ca_id';
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					$err = "Failed to retrieve orders counts.<br>"
						. "If the problem persists, please contact Tech Support.";
					trigger_error("Failed to retrieve order counts:\r\n  Err: " . mysqli_error($conn)
						. "\r\n  SQL: " . $sql . "\r\n");
				} else {
					while($row = mysqli_fetch_row($qry)) {
						if (array_key_exists($row[0], $aryAssns)) $aryAssns[$row[0]]['order_count'] = $row[1];
					}
					mysqli_free_result($qry);
				}
			} // end of no error before order counts.

			if ($err == '') {
				// get the oldest update from the various caX records
				$sql =
				'SELECT ca1.ca_id AS ca_id, ca1.ca_state, ca1.ca_cam, '
				.	'ca1.ca_last_update AS last1, ca2.ca_last_update AS last2, ca3.ca_last_update AS last3, '
				.	'ca4.ca_last_update AS last4, ca5.ca_last_update AS last5, ca6.ca_last_update AS last6, '
				.	'ca7.ca_last_update AS last7, ca8.ca_last_update AS last8, ca9.ca_last_update AS last9';
				$sql .= ' FROM ca1 '
				.	'INNER JOIN ca2 ON ca1.ca_id = ca2.ca_id '
				.	'INNER JOIN ca3 ON ca1.ca_id = ca3.ca_id '
				.	'INNER JOIN ca4 ON ca1.ca_id = ca4.ca_id '
				.	'INNER JOIN ca5 ON ca1.ca_id = ca5.ca_id '
				.	'INNER JOIN ca6 ON ca1.ca_id = ca6.ca_id '
				.	'INNER JOIN ca7 ON ca1.ca_id = ca7.ca_id '
				.	'INNER JOIN ca8 ON ca1.ca_id = ca8.ca_id '
				.	'INNER JOIN ca9 ON ca1.ca_id = ca9.ca_id '
				. 	'INNER JOIN cam ON ca1.ca_cam = cam.cam_id '
				.  'LEFT JOIN users m ON ca1.ca_manager = m.user_id '
				.  'LEFT JOIN users a1 ON ca1.ca_assistant = a1.user_id '
				.  'LEFT JOIN users a2 ON ca1.ca_assistant2 = a2.user_id ';
				$sql .= $where;
				
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					$err = "Failed to retrieve last updates. ";
					$txt = $err . mysqli_error($conn) . " SQL: " . $sql;
					trigger_error($txt);
					$err .=  "If the problem persists, please contact Tech Support.";
				} else {
					while($row = mysqli_fetch_assoc($qry)) {
						extract($row);
						$a = array("1", "2", "3", "4", "5", "6", "7", "8", "9");
						$oldest = time();
						foreach($a as $t) {
							$fld = "last" . $t;							
							if (is_null(${$fld})) {
								$oldest = 0;
							} else {
								$d = strtotime(${$fld});
								if ($d < $oldest) $oldest = $d;
							}
						}
						if ($oldest == 0) $txt = "(never)";
						else $txt = date('Y-m-d', $oldest);
						if (array_key_exists($ca_id, $aryAssns)) $aryAssns[$ca_id]['ca_oldest_update'] = $txt;
					} // end of while
					mysqli_free_result($qry);
					
				} // end of no error on last update query;
				
			/* Prepare aryOrder
				This is done by adding an entry, keyed on the ca_id, to aryOrder that
				contains a string that is used for sort. That array is then sorted
				according to ASC/DESC value. A third array, aryPrint, is created from
				aryOrder by scanning aryOrder and loading only the ca_id of the entries 
				in aryAssns that fall within the range of the records to be displayed. 
				aryOrder is then destroyed to free up memory.
			*/
				if ($err == '') {
					$fld = $arySort[$sort];
					foreach($aryAssns as $i => $a) {
					// if filterType is set to Needs Review, only output records that need review.
						$addtolist = true;
						if ($filterType == "Needs Review") {
							if (GoodDate($a['ca_oldest_update'])) {
								if ($cam_auto_deliver_days > 0) $mydays = $cam_auto_deliver_days;
								else $mydays = 180;
								$tsttime = strtotime($a['ca_oldest_update'] . ' + '
									. $mydays . " DAYS");
								if ($tsttime > time()) {
									$addtolist = false;
									$totalrecs = $totalrecs - 1;
								}
							}
						}
						
						if ($addtolist) {
							if (!isset($a[$fld])) {
								$a[$fld] = '';
								trigger_error($fld . " does not exist in array a for CA " . $i . ". Set to blank.");
							}
							$val = $a[$fld];
							if ($fld == 'ca_name' || $fld == 'mgr') {
								$val = str_pad($val, 50, ".");
							} elseif ($fld == 'ca_clients_id') {
								if (is_numeric($val)) $val = str_pad($val, 8, ".", STR_PAD_LEFT);
								else $val = str_pad($val, 8, ".");
							} else {
								$val = str_pad($val, 5, ".", STR_PAD_LEFT);
							}
							if ($CAMSort == 'Y') $val = str_pad($a['cam_code'], 5, ".") . $val;
							if ($fld != "ca_name") $val .= $a['ca_name'];
							$aryOrder[$i] = $val;
						}
					}
					if ($direction == "Ascending") asort($aryOrder);
					else arsort($aryOrder);	
				} // end of no error before sorting
			} // end of no error before oldest update query
		} // end of totalrecs > 0

		// Set new start & limit values. Instead of being used in a query, these will be used to
		//	constrain the number of records displayed from the array.
		if (isset($_POST['cmdFirstTop']) 	|| isset($_POST['cmdFirstBottom'])) 	$start = 0;
		if (isset($_POST['cmdLastTop']) 	|| isset($_POST['cmdLastBottom'])) 		$start = $totalrecs - $limit;
		if (isset($_POST['cmdNextTop']) 	|| isset($_POST['cmdNextBottom'])) 		$start = $start + $limit;
		if (isset($_POST['cmdPrevTop']) 	|| isset($_POST['cmdPrevBottom']))		$start = ($start - $limit) - 1;
		if ($start > $totalrecs) $start = $totalrecs - $limit;
		if ($start < 0) 		 $start = 0;
		
		// Build PrintAry
		$x = 0;
		$end = $start + $limit;
		foreach($aryOrder as $i => $v) {
			if ($x < $start || !($x < $end)) {	
				// skip it
			} else {		
				$aryPrint[] = $i;
			}
			$x++;
		} // end of foreach
		unset($aryOrder);
		
		// Update Cookie
		if ($saveCookie == 'Y') {
			setcookie("ADI_assn_filter", 	$filter, 	time()+500000);
			setcookie("ADI_assn_sort_type", $sort, 	  	time()+500000);
			setcookie("ADI_assn_sort_dir",  $direction, time()+500000);
			setcookie("ADI_assn_area", 	 	$area, 	  	time()+500000);
			setcookie("ADI_assn_limit",		$limit,		time()+500000);
			$saveCookie = 'N';
		} // end of update cookie
		
	} // end of good query for association list
	
} else {
	// action > ''
	if ($action == "cancel") {
		unset($_SESSION['sn_assn_f0']);		// active
		unset($_SESSION['sn_assn_f1']); 	// cam
		unset($_SESSION['sn_assn_f2']);		// state
		unset($_SESSION['sn_assn_f3']);		// type
		unset($_SESSION['sn_assn_sort']);
		unset($_SESSION['sn_assn_dir']);
		unset($_SESSION['sn_assn_s1']);
		unset($_SESSION['sn_assn_s2']);
		unset($_SESSION['sn_assn_mgr_id']);
		unset($_SESSION['sn_assn_mgr_name']);
		
		// NOTE: assn variables need to be maintained, not unset, to prevent PHP warnings.
		$_SESSION['sn_assn'] 		= 0;
		$_SESSION['sn_assn_new']	= 'N';
		$lnk = PagePop();
		$action = "goto";
		
	} elseif ($action == "newassn") {
		if (!$filterCAM > 0) {
			$msg = 'You must first select a Client to add a new association.';
			$action = '';
		} else {
			$_SESSION['sn_assn_cam'] = $filterCAM;
			$lnk = "adiAssnNew.php";
			$action = "goto";
		}
		
	} elseif ($action == "updatehomes") {
		$sql = 'SELECT ca_id, ca_clients_id, ca_name FROM ca1 '
			. 'WHERE ca_cam = 6 AND DATE(ca_last_update) < DATE(NOW()) '
			. 'ORDER BY ca_clients_id';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$txt = "Query for associations for eUnify update failed.";
			trigger_error($txt . "\r\n" . mysqli_error($conn) . "\r\nSQL: "
				. $sql);
			mysqli_close($conn);
			die($txt . '<br>');
			
		} elseif (mysqli_num_rows($qry) == 0) {
			echo '<br>All have been processed.<br>';
			mysqli_free_result($qry);
			mysqli_close($conn);
			die();
		} else {
			while ($row = mysqli_fetch_assoc($qry)) {
				extract($row);
				if (!CheckHomes($ca_id, $ca_clients_id)) {
					echo 'Update for CA ' . $ca_id . ', ' . $ca_clients_id
						. ', ' . $ca_name . ' FAILED<br>';
				} else {
					echo 'Updated ' . $ca_id . ', ' . $ca_name . '<br>';
					$sql2 = 'UPDATE ca1 SET ca_last_update = NOW() '
						. 'WHERE ca_id = ' . $ca_id;
					$qry2 = mysqli_query($conn, $sql2);
					if (!$qry2) echo 'CA last update failed.<br>';
				}
			}
			mysqli_free_result($qry);
			mysqli_close($conn);
			die('<br>Update completed.');
		}
	} else {	
		$_SESSION['sn_assn'] 		= $selectedCA;
		$_SESSION['sn_assn_cam']	= $selectedCAM;
		
		switch ($action) {
			case "homes":
				$lnk = "adiHomeList.php?filter=Active";
				break;
			case "inactive":
				$lnk = "adiHomeList.php?filter=Inactive";
				break;
			case "docs":
				$lnk = 'adiDocList.php?fltr2=(Any)&cam=' . $selectedCAM;
				break;
			case "unused":
				$lnk = 'adiDocList.php?fltr2=NONE';
				break;
			case "orders";
				$lnk = 'adiOrderList.php?fltr=All';
				break;
			case "edit";
				$lnk = 'adiAssnInfo.php';
				break;
			default;
				$lnk = '';
		}
		$action = "goto";
	}
}

mysqli_close($conn);
$sType 	= $_SESSION['sn_user_type'];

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
<title>Associations</title>

<script src="adiInclude.js"></script>

<script type="text/javascript">


var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var msg = "<?php echo $msg;?>";

if (msg > '') alert(msg);

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function ChangedCAM()
{
	document.getElementById('area').value = "All";
	ChangedOther();
}

function ChangedFilter()
{
	var val = document.getElementById('filter').value;
	if (val == "Needs Review") {
		document.getElementById('sort').value = "Last Update";
		document.getElementById('direction').value = "Ascending";
	}
/*
	if (val == "Active" || val == "Inactive" || val == "All" || val == "Needs Review") {
		document.getElementById("inactiveCk").checked = false;
		document.getElementById("inactiveSpan").style.display = "none";
	} else {
		document.getElementById("inactiveSpan").style.display = "";
	}
*/
	ChangedOther();
}

function ChangedOther()
{
	document.getElementById("start").value = 0;
	SubmitIt(''); 
}

function ChangedSearchType()
{
	document.getElementById('filter').value = "All";
	document.getElementById('filterType').value = "All";
	document.getElementById('area').value = "All";
	ChangedSearch(); 
}	
	
function ChangedSearch()
{
	var txt = document.getElementById("searchFor").value;
	var typ = document.getElementById("searchType").value;
	
	txt = txt.replace('"','');
	document.getElementById("searchFor").value = txt;
	if (txt > '') {
		if (typ == 'ADI ID') {
			if (NumTest(txt)) {
				SubmitIt('');
			} else {
				alert("ResaleDocPro's association IDs are always numbers. Please check your selections.");
				return;
			}
		} else { 
	 		SubmitIt('');
	 	}
	}
}

function ChangedSort()
{
	srt = document.getElementById('sort').value;
	if (srt == "ADI ID") {
		document.getElementById('direction').value = "Descending";
	} else {
		document.getElementById('direction').value = "Ascending";
	}
	if (srt == "Active/Not") document.getElementById('filter').value = "All";
	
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

function PrintAllCAs()
{
	var clnt = "<?php echo $filterCAM;?>";
	if (clnt == 0) {
		alert("You must select a single client before you can print this report.");
		
	} else {
		var fltr = "<?php echo $filter;?>";
		if (fltr == "Inactive") {
			alert('Please select either "Active" or "All" for the associations.');
		} else {
			// We need to put this on a separate form that will allow setting of options.		
			var txt = "ARE YOU SURE?\n\n" +
				"This report is VERY large, containing 6 to 7 pages for each association you manage.  When complete, \n" +
				"a box will open asking if you want to Open or Save the file.  SAVE the file to your local computer, \n" +
				"then double-click it to view or print the report.  Do not try to 'Open' the file over the internet.\n\n" +
				"Click OK to produce the report or Cancel to abort.";
			if (confirm(txt)) {
				var url = 'adiReportCAInfo.php?cam=' + clnt + '&assns=' + fltr + '&tbls=All&sort=Mgr';
				var params = "toolbar=0, location=0, directories=0, status=1, menubar=0, scrollbars=1, resizable=1, " +
							 "width=100, height=100, top=350, left=600"; 
				myHandle = window.open(url, "CASettingsReport", params);
	//			myHandle.blur();
			}
		}
	}
}

function PrintBlankReport()
{
	var ca = "blank";
	var cam = "<?php echo $filterCAM;?>";
	if (cam < "1") {
		alert("You must select a CAM.");
		return;
	}
	
	var url = 'adiReportCAInfo.php?cam=' + cam + '&assns=' + ca + '&tbls=All&sort=Name';
	var params = "toolbar=0, location=0, directories=0, status=1, menubar=0, scrollbars=1, "
				+ "resizable=1, width=100, height=100, top=350, left=600";
	myHandle = window.open(url, "CASettingsReport", params);
	myHandle.blur();
}

function RestoreDefaults()
{
	document.getElementById('filter').value 		= "Active";
	document.getElementById('area').value			= "All";
	document.getElementById('sort').value 			= "Assn Name";
	document.getElementById('direction').value 		= "Ascending";
	document.getElementById('searchType').value 	= "Name";
	document.getElementById('searchFor').value 		= '';
	document.getElementById('start').value			= 0;
	document.getElementById('limit').value			= 50;
	
	SubmitIt('');
}

function SaveSettings()
{
	document.getElementById("saveCookie").value = "Y";
	SubmitIt('');
}

function SelectedAssn(ca, type, cam)
{
	// type is "homes" OR "docs" OR "orders"
	document.getElementById("selectedCA").value = ca;
	document.getElementById("selectedCAM").value = cam;
	SubmitIt(type);
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	EnableAllControls(document.adiAssnList);
	document.getElementById('action').value = actn;	
	document.adiAssnList.submit();
}

</script>


<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">

.th3
{
	background-color:rgb(#a00000);
	border: 1px solid rgb(#a00000);
	color:#FFF; 
	vertical-align:bottom;
	font-weight:bold;
	font-size:12px;
	padding-left:4px;
	padding-right:4px;
	padding-top:2px;
	padding-bottom:2px;
	text-align:left;
}

table.cmi
	
td
{ 
	font-family:Verdana, Geneva, sans-serif;
	font-size:12px;
	border-bottom:1px rgb(#a00000) solid
}
th 
{
	height:20px;
	background-color:rgb(#a00000);
	border-color:rgb(#a00000);
	color:#FFF; 
	font-weight:bold;
	font-size:12px;
	text-align:left
}
</style>

</head>
<body>
<div class="container">
<form name="adiAssnList" action="adiAssnList.php" method="post">
<?php 
	$txt = '';
	if ($filter == "Active") 			$txt = "Active ";
	elseif ($filter == "Inactive") 		$txt = "Inactive ";
	elseif ($filter == "All") 			$txt = "All ";
	if ($filterType == "All") $txt .= " Associations";
	
	if ($filterType == "Masters")			$txt .= "Master Associations";
	elseif ($filterType == "Subs")			$txt .= "Sub-Associations";
	elseif ($filterType == "Independents")	$txt .= "Independent Assns";
	elseif ($filterType == "Needs Review") 	$txt .= "Needing Review";
	elseif ($filterType == "Condos")		$txt .= "Condominiums";
	if ($filterType == "HOAs/PUDs")			$txt .= "HOAs/PUDs";
	
	PageHeader($txt);
	if ($err > '') { 
		$err = '<br>' . date('Y-m-d H:i:s', time()) . '<br><br>' . $err . '<br><br>'
			. '<a href="javascript: window.location.replace(' 
			. "'adiMain.php'" . ')">Main Menu</a>';
		die($err);
	} 
	
?>

<a id="top"></a>
<input type="hidden" name="saveCookie" 	id="saveCookie"  value="<?php echo $saveCookie;?>" />
<input type="hidden" name="action" 		id="action" 	 value="<?php echo $action;?>" />
<input type="hidden" name="selectedCA"	id="selectedCA"	 value="<?php echo $selectedCA;?>" />
<input type="hidden" name="selectedCAM"	id="selectedCAM" value="<?php echo $selectedCAM;?>" />

<table id="settings" style="width:99%; border-style:none; padding:0px; border-spacing:0px; margin-top:10px; margin-bottom:10px">
    <tr>
      <td style="vertical-align:top">
    	<table><?php
    	if ($ut == "System Admin") {
			if ($cam > 0) { ?>
		    	<tr>
		    		<td colspan="4" class="bigblue" style="padding-bottom:12px"><?php 
					    if ($manager_name > '') echo 'Assigned to ' . $manager_name;?>
						<input type="hidden" name="filterCAM" value="<?php echo $filterCAM;?>" />
					</td>
				</tr><?php
				    
			} else { ?>
		    	<tr><td colspan="4" style="height:10px"></td></tr>
				<tr id="camRow">
					<td style="height: 25px">Client</td>
					<td colspan="3">
						<select name="filterCAM" id="filterCAM" onchange="javascript: ChangedCAM()" >
					<?php if ($filterCAM == -1) {  ?>
							<option value="-1" selected="selected">Select</option>
					<?php }	?>
							<option value = "0" <?php if ($filterCAM == 0) echo 'selected="selected"';?> >(All)</option>
		<?php           	$mySQL = "SELECT cam_id, cam_alias, IF(cam_active = 'N', 'Inactive', 'Active')"
								   . " FROM cam ORDER BY cam_active DESC, cam_alias ASC";
							OptionGroupsFromQuery($mySQL, 0, 1, $filterCAM, 2);	?>
						</select>&nbsp;&nbsp;
					</td>
				</tr><?php
			}
			
		} else { // not system admin ?>
	    	<tr>
	    		<td colspan="4"> 
					<input type="hidden" name="filterCAM" value="<?php echo $filterCAM;?>" />
				</td>
			</tr><?php
		} ?>
    
	        <tr>
	            <td style="height:25px">Show</td>
	            <td>
	                <select name="filter" id="filter" onchange="javascript: ChangedFilter()" >
	                <?php OptionsFromArray3($aryFilter, $filter); ?>
	                </select>&nbsp;
	            </td>
	            <td style="padding-left:5px; padding-right:5px">
	            	Type:&ensp;
	                <select name="filterType" id="filterType" onchange="javascript: ChangedFilter()" >
	                	<?php OptionsFromArray3($aryFilterType, $filterType); ?>
	                </select>&nbsp;<?php
					if (count($aryArea) > 1) { ?>
	                    State:&nbsp;
	                    <select name="area" id="area" onchange="javascript: ChangedOther()" >
	                    	<?php OptionsFromArray($aryArea, $area);?>
	                    </select><?php
					} else { ?>
	                	<input type="hidden" name="area" id="area" value="<?php echo $area;?>" /><?php
					} ?>
	            </td>
	        </tr>
	        
	        <tr>
	            <td style="height:25px">Sort</td>
	            <td>
	                <select name="sort" id="sort" onchange="javascript: ChangedSort()" >
	                <?php OptionsFromArray3($arySort, $sort); ?>
	                </select>&nbsp;&nbsp;
	            </td>
	            <td style="padding-left:5px">
	                <select name="direction" id="direction" onchange="javascript: ChangedOther()" >
	                    <option value="Ascending"<?php if ($direction == "Ascending") echo ' selected="selected"';?>>Ascd</option>
	                    <option value="Descending"<?php if ($direction == "Descending") echo ' selected="selected"';?>>Desc</option>
	                </select>
	<?php if ($filterCAM == 0) {	?>
					<span style="float:right">Include CAM&nbsp;
	                <input type="checkbox" name="CAMSort" id="CAMSort" onclick="javascript: ChangedOther()" <?php if ($CAMSort == 'Y') echo 'checked ';?> /></span>
	<?php }	?>                                
	            </td>
	        </tr>
	        
	        <tr>
	            <td style="height:25px">Search&nbsp;&nbsp;</td>
	            <td>
	                <select name="searchType" id="searchType" onchange="javascript: ChangedSearchType()" >
	                <?php OptionsFromArray($arySearch, $searchType); ?>
	                </select>
	            </td>
	            <td style="padding-left:5px">
	                <input type="text" name="searchFor" id="searchFor" size="20" value="<?php echo $searchFor; ?>" onchange="ChangedSearch()" />
	                <span style="padding-left:10px">
	                	<a href="#" onclick="javascript: ClearSearch()">Clear Search</a>
	            	</span>
	            </td>                
	        </tr>
	        
	        <tr>
	            <td style="height:25px; margin-bottom:10px;">Recs/Page&nbsp;&nbsp;</td>
	            <td>
	                <select name="limit" id="limit" onchange="javascript: ChangedOther()" >
	                	<?php OptionsFromArray($aryLimit, $limit);?>
	                </select>
	            </td>
	            <td>
	            	<!--
	                Start at&nbsp;
	                <input type="text" name="start" id="start" size="2" value="<?php echo $start;?>" />
	                -->
	                <input type="hidden" name="start" id="start" value="<?php echo $start;?>" />
	            </td>
	        </tr>
	    </table>
    </td> <!-- end of left column of upper table. -->
    
    <td style="vertical-align:top">
        <table style="vertical-align:top; float:right">
            <tr><td style="text-align:left"><a href="javascript: SubmitIt('cancel')">Back</a></td></tr>
            <tr><td style="text-align:left"><a href="javascript: SubmitIt('')">Refresh List</a></td></tr>
            <tr><td style="text-align:left"><a href="#" onclick="javascript: RestoreDefaults()">Restore Defaults</a></td></tr>
            <tr><td style="text-align:left"><a href="#" onclick="javascript: SaveSettings()">Save These Settings</a></td></tr>
            <tr><td style="text-align:left"><a href="#" onclick="javascript: PrintBlankReport()">Print Blank Report</a></td></tr>
            <tr id="newRow">
              <td style="text-align:left"><a href="#" onclick="javascript: SubmitIt('newassn')">Add New Assn.</a></td>
            </tr>
        	<tr><td style="text-align:left">
        	<a href="#" 
        	onclick="javascript: window.location.replace('adiMain.php')">Main Menu</a>
        	</td></tr>
        </table>
    </td> <!-- end of right column of upper table. --> 
    </tr> <!-- end of only row in upper table. -->
</table>  <!-- end of upper table. -->

<table id="navTop" style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
	<tr>
        <td style="width: 500px; height: 40px; text-align: left">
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
        <td style="width: 500px; text-align: center">&nbsp;<?php
        if ($filterType != "Needs Review" && $filter != "Inactive") { ?>
        	<input type="text" size="1" style="border:none; background-color:#FFFF66" />
        	<span style="font-size:80%; padding-left:5px">Needs Review</span>&emsp;&emsp;<?php
        }	
        	
		if ($filter != "Active" && $filter != "Needs Review") { ?>
        	<input type="text" size="1" style="border:none; background-color:#F9F" />
        	<span style="font-size:80%; padding-left:5px">Deactivated</span><?php
		} ?>
		
        </td>
        <td style="width: 500px; text-align: right">
        	<input type="submit" name="cmdFirstTop" id="cmdFirstTop" 	value="|&lt;" />&nbsp;
        	<input type="submit" name="cmdPrevTop" 	id="cmdPrevTop" 	value="&lt;" />&nbsp;
        	<input type="submit" name="cmdNextTop" 	id="cmdNextTop" 	value="&gt;" />&nbsp;
        	<input type="submit" name="cmdLastTop" 	id="cmdLastTop" 	value="&gt;|" />
        </td>
    </tr>
</table>

<?php
if ($totalrecs == 0) { ?>
	<p class="warning" style="text-align:center">There are no associations matching your selections.</p>
<?php
} else {	
	$colcount = 8;
	if ($filterCAM < 1) $colcount++;
	if (count($aryArea) > 1 && $area == "All") $colcount++;
?>

<table class="table table-striped">
<!--
	<tr>
		<th class="th1" colspan="<?php echo $colcount;?>">&nbsp;</th>
		<th class="th1" colspan="2" style="text-align:center">Homes</th>
		<th class="th1" colspan="2" style="text-align:center">Documents</th>
		<th class="th1" colspan="1">&nbsp;</th>
	</tr>
	<tr>
		<th class="th2">&nbsp;</th>
<?php 	if ($filterCAM < 1) {	?>
    	<th class="th2">CAM</th>
<?php	} ?>
        <th class="th2" style="text-align:right">ResaleDocPro ID</th>
        <th class="th2" style="text-align:center">Client ID</th>
<?php	if (count($aryArea) > 1 && $area == "All") { ?>        
        <th class="th2" style="text-align:center">State</th>
<?php	} ?>        
        <th class="th2">Association Name</th>
        <th class="th2">Type</th>
		<th class="th2">Manager</th>
		<th class="th2">Assistant</th>
		<th class="th2">Oldest Update</th>
        <th class="th2" style="text-align:right">Active</th>
        <th class="th2" style="text-align:right">Inactive</th>
        <th class="th2" style="text-align:right">Active</th>
        <th class="th2" style="text-align:right">Inactive</th>
        <th class="th2" style="text-align:right">Orders</th>
    </tr>
-->
	<tr>
		<th class="th3">&nbsp;</th>
<?php 	if ($filterCAM < 1) {	?>
    	<th class="th3"><br>CAM</th>
<?php	} ?>
        <th class="th3" style="text-align:right"><br>Our ID</th>
        <th class="th3" style="text-align:center"><br>Client ID</th>
<?php	if (count($aryArea) > 1 && $area == "All") { ?>        
        <th class="th3" style="text-align:center"><br>State</th>
<?php	} ?>        
        <th class="th3"><br>Association Name</th>
        <th class="th3"><br>Type</th>
		<th class="th3"><br>Manager</th>
		<th class="th3"><br>Assistant</th>
		<th class="th3"><br>Oldest Update</th>
        <th colspan="2" class="th3" style="text-align:center">Homes<br>Active&emsp;&emsp;Inactive</th>
        <th colspan="2" class="th3" style="text-align:center">Documents<br>&emsp;Active&emsp;&emsp;Inactive</th>
        <th class="th3" style="text-align:right">Orders</th>
    </tr>

<?php
	foreach ($aryPrint as $i => $v) { 
		$row = $aryAssns[$v];   
		extract($row); 
		$css = '';
		if ($ca_active == "N") {
			$css = 'background-color:#F9F';
		} elseif ($cam_type == "C") {
			// don't flag.
    	} elseif (!GoodDate($ca_oldest_update)) {
    		$css = 'background-color:#FFFF66';
    	} elseif ($cam_auto_deliver_days > 0) {
    		$date = date_create($ca_oldest_update);
    		$now = date_create(date('Y-m-d', time()));
			date_add($date, date_interval_create_from_date_string($cam_auto_deliver_days . ' days'));
			if ($date < $now) {
				$css = 'background-color:#FFFF66';
			}
		} else {
			$css = 'background-color:white';
        } ?>

            <tr style="<?php echo $css;?>">
                <td class="link" style="text-align: center"><?php
            if ($ut != "Doc Admin") {
				?><a href="javascript: SelectedAssn(<?php 
						echo $ca_id . ", 'edit', " . $ca_cam;?>)"><?php
                    if ($ut == "Inspector") echo "view"; else echo "edit"; ?></a><?php
			} else {
				echo '--';
			} ?>
                </td>
                
<?php 	if ($filterCAM == 0) {	?>
                <td><?php echo $cam_code;?></td>
<?php	} ?>    
                <td style="text-align: right"><?php echo $ca_id;?></td>
                <td style="text-align: center"><?php echo $ca_clients_id;?></td>
<?php	if (count($aryArea) > 1 && $area == "All") { ?>                
                <td style="text-align: center"><?php echo $ca_state;?></td>
<?php	} ?>            
                <td><?php if ($ca_alias > '') echo $ca_alias; else echo $ca_name;?></td>
                <td style="text-align:center"><?php echo $ca_relationship;?></td>
                
<?php	if ($ca_manager == -1) $mgr = '<span style="color:red">Missing!</span>';
		elseif ($ca_manager == 0) $mgr = "(Any)"; ?>
		
                <td><?php echo $mgr;?></td>
                
<?php	$ast = $ast1;
		if ($ca_assistant == -1) {
			$ast = "(None)";
		} elseif ($ca_assistant == 0) {
			$ast = "(Any)";
		} elseif ($ast2 > '') {
			$ast .= '<br>' . $ast2;
		} ?>
                <td><?php echo $ast;?></td>
                
                <td><?php
                	if (!GoodDate($ca_oldest_update)) echo '(never)';
                	else echo date('M j, Y', strtotime($ca_oldest_update)); ?>
                </td>
                
                <td style="width:50px; text-align:right; padding-right:15px"><?php
                    if (isset($home_count) && $home_count > 0) { 
                        if ($ut == "Doc Admin") echo number_format($home_count); else {	?>
                        <a href="javascript: SelectedAssn(<?php echo $ca_id . ", 'homes', " . $ca_cam;?>)"><?php 
                            echo number_format($home_count,0);?></a>
        <?php			} 
                    } else {
                    	echo '--'; 
                    } ?>
                </td>
                <td style="width:50px; text-align:right;padding-right:20px"><?php
                    if (isset($inactive_count) && $inactive_count > 0) { 
					if ($ut == "Doc Admin") echo number_format($inactive_count);  else {	?>
                        <a href="javascript: SelectedAssn(<?php echo $ca_id . ", 'inactive', " . $ca_cam;?>)"><?php 
                            echo $inactive_count;?></a>
        <?php			} 
                    } else {
                    	echo '--'; 
                    } ?>
                </td>
                <td style="width:50px; text-align:right; padding-right:7px"><?php
                    if (isset($doc_count) && $doc_count > 0) { ?>
                        <a href="javascript: SelectedAssn(<?php echo $ca_id . ", 'docs', " . $ca_cam;?>)"><?php 
                            echo number_format($doc_count,0);?></a>
        <?php		} else echo '--'; ?>                
                </td>
                <td style="width:50px; text-align:right; padding-right:10px"><?php
                    if (isset($old_docs) && $old_docs > 0) { ?>
                        <a href="javascript: SelectedAssn(<?php echo $ca_id . ", 'unused', " . $ca_cam;?>)"><?php 
                            echo number_format($old_docs,0);?></a>
        <?php		} else echo '--'; ?>                
                </td>
                <td style="text-align: right"><?php
                    if (isset($order_count) && $order_count > 0) { 
                        if ($ut == "Doc Admin") echo number_format($order_count); else { ?>
                        <a href="javascript: SelectedAssn(<?php echo $ca_id . ", 'orders', " . $ca_cam;?>)"><?php 
                            echo number_format($order_count,0);?></a>
        <?php			} 
                    } else echo '--'; ?>                
                </td>
            </tr>
<?php	
	} // end of foreach
} //end of totalrecs > 0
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
            <input type="submit" name="cmdFirstBottom" id="cmdFirstBottom" 	value="|&lt;" />&nbsp;
            <input type="submit" name="cmdPrevBottom" 	id="cmdPrevBottom" 	value="&lt;" />&nbsp;
            <input type="submit" name="cmdNextBottom" 	id="cmdNextBottom" 	value="&gt;" />&nbsp;
            <input type="submit" name="cmdLastBottom" 	id="cmdLastBottom" 	value="&gt;|" />
        </td>
    </tr>
</table>

<table id="reports" style="width: 99%">
	<tr><td style="height: 10px"></td></tr>
    <tr><td style="text-align: center"><a href="javascript: PrintAllCAs()">Print reports for ALL associations.</a></td></tr>
</table>

<script type="text/javascript">
	var beg = <?php if(isset($start))	  	echo $start;		else echo '0';?>;
	var num = <?php if(isset($totalrecs)) 	echo $totalrecs; 	else echo '0';?>;
	var lim = <?php if(isset($limit))		echo $limit;		else echo '0';?>;
	
	if (num > 0) {
		document.getElementById("navTop").style.display = "";
		document.getElementById("navBot").style.display = "";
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
	
	var sType = "<?php echo $sType;?>";
	document.getElementById("action").value = '';
	
	document.getElementById("newRow").style.display = "none";
	document.getElementById("reports").style.display = "none";
	if (sType == "System Admin" || sType == "Client Admin") {
		var mgr = <?php echo $mgr_id;?>;
		if (mgr > 0) {
			// don't show new assn link.
		} else {
			document.getElementById("newRow").style.display = "";
		}
	}
/*
	var filter = document.getElementById('filter').value;
	if (filter == "All" || filter == "Active" || filter == "Inactive" || filter == "Needs Review") {
		document.getElementById('inactiveCk').checked = false;
		document.getElementById('inactiveSpan').style.display = "none";
	} else {
		document.getElementById('inactiveSpan').style.display = "";
	}
*/	
</script>

<?php session_write_close(); ?>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
