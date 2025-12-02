<?php
include_once("adiInclude.php");
SessionSet(false, "adiDocList");

/*
	2023-01-24
		Not included checkbox not working. Fixed.
	2022-12-08
		Made default Sent With option "(Any)" versus "(All)".
		Added Sent With option of NONE and removed that checkbox.
		Added test for no docs for assn/client.
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2021-02-09
		Changed link text for Bulk Updates to Bulk Documents.
	2020-10-05
		Display "(Never)" versus "(ukn)" for NULL upload date.
	2020-09-07
		Allowed for linking from Order Info.
	2020-07-22
		Added grouping to filter pull-down with elements for doc_group and
		  no expiration date.
	2019-06-26
		Removed logic that hid recs/page and page number.
	2018-07-15
		Added ability to filter by include code being there or not there.
	2017-09-01
		Echoed $where so I could check against dashboard, then commented out.
	2017-08-07
		Don't include deactivated associations unless specifically selected.
	2017-08-02
		Added SessionSet(), verified/fixed all window.location.replace, removed
			any SessionLink due to using global $sid.
	2017-04-21
		Added messages for Expires Date sort and Only Included checkbox being used.
	2016-08-03
		Use CAM alias in list instead of CAM name.
	2106-07-04
		Show cam alias versus name.
	2016-06-29
		Added state filter for CAMs in multiple states.
	2016-04-12
		Changed to where checkbox must be checked to exclude unused documents.
		(Was checked to INCLUDE unused documents.)
	2015-09-10
		Updated mysql_ functions.
	2015-08-22
		Added 'No Page Count' to filter selector.
		Show total pages and number of docs missing page count at top of list.
		Added sort by number of pages.
		Added check box to remove "NONE" documents from list.
		Added include code to possible sorts.
	2015-08-12
		Added logic to support new field ca_assistant2.
	2015-08-02
		Remove SQL from top of form.
	2015-07-28
		Fix filter for expiring docs to handle use of cam_doc_warning_days.
	2015-06-23
		Session write close.
	2015-06-04
		Showing all docs for cam if manager, assistant or ins agent.  Fixed filter.
	2015-05-29
		File names with apostrophes were causing bad links.  Replaced apostrophes with "``"
			in file name, then changed back in ViewDoc function code.
		Fixed bug caused by HTML characters in file name by adding ReadPrep before extract.
	2015-05-24
		Force no cam sort and no ca sort when sort for expires date, upload date
			or file name is initially selected.
		Filter out deactivated clients when All clients is selected.
	2015-03-06 00:03:29 - Processed by HTML_to_CSS.
	2015-02-26 22:02:13 - Processed by HTML_to_CSS.
*/

// Test for active session:
if (!isset($_SESSION['sn_user_type']))	die("DocList: Restricted access.");

// Navigation
PagePut("adiDocList.php");

// Reset vars.  These are reloaded if a document is selected.
$_SESSION['sn_doc'] = 0;

// These session variables are used when another page requests specific records.  If any are > 0, 
// some filters are forced and their controls locked.
$ut 	= $_SESSION['sn_user_type'];
$un		= $_SESSION['sn_user_id'];

// Initialize
$lnk = '';
$err = '';
$msg = '';
$isActive = "U";
$cam_name = '';
$camname = '';
$cam_code = '';
$cam_states_serviced = '';
$ca_name = '';
$assnname = '';
$sql   = '';
$join  = '';
$where = '';
$totalrecs = 0;
$totalpages = 0;
$badpages = 0;
$caDocs 	= 1;  // Setting these to 1 prevents message if there is an error.
$camDocs 	= 1;

$conn = ConnectDB();

// set variables
$action 	= NullPost('action', '');
$start 		= NullPost('start', 0);
$limit 		= NullPost('limit', 25);
$saveCookie = NullPost('saveCookie', "N");
$firstpass  = NullPost('firstpass', "Y");  // tells page it was opened for the first time.

if (isset($_POST['CAMSort'])) 	$CAMSort = "Y";
else $CAMSort = "N";
if (isset($_POST['CASort']))	$CASort = "Y";
else $CASort = "N";

if (isset($_GET['cam']))						$filterCAM = $_GET['cam'];
elseif ($_SESSION['sn_user_cam'] > 0)			$filterCAM = $_SESSION['sn_user_cam'];
elseif ($_SESSION['sn_client'] > 0)				$filterCAM = $_SESSION['sn_client'];
elseif (isset($_POST['filterCAM']))				$filterCAM = $_POST['filterCAM'];
elseif (isset($_SESSION['sn_docs_cam']))		$filterCAM = $_SESSION['sn_docs_cam'];
else											$filterCAM = -1;  // This forces selection of CAM.

if (isset($_GET['assn']))						$filterCA = $_GET['assn'];
elseif ($_SESSION['sn_assn'] > 0)				$filterCA = $_SESSION['sn_assn'];
elseif (isset($_POST['filterCA']))				$filterCA = $_POST['filterCA'];
elseif (isset($_SESSION['sn_docs_ca']))			$filterCA = $_SESSION['sn_docs_ca'];
else											$filterCA = -1;  // This forces selection of association.

if (isset($_GET['fltr'])) 						$filter = $_GET['fltr'];
elseif (isset($_POST['filter'])) 				$filter = $_POST['filter'];
elseif (isset($_SESSION['sn_docs_filter']))		$filter = $_SESSION['sn_docs_filter'];
elseif (isset($_COOKIE['ADI_docs_filter'])) 	$filter = $_COOKIE['ADI_docs_filter'];
else 											$filter = "(All)";

//die('filter: ' . $filter . ' cam: ' . $filterCAM);

if (isset($_GET['fltr2']))						$filter2 = $_GET['fltr2'];
elseif (isset($_POST['filter2']))				$filter2 = $_POST['filter2'];
elseif (isset($_SESSION['sn_docs_filter2']))	$filter2 = $_SESSION['sn_docs_filter2'];
else											$filter2 = "(Any)";

if (isset($_POST['filter3']))					$filter3 = $_POST['filter3'];
elseif (isset($_SESSION['sn_docs_filter3']))	$filter3 = $_SESSION['sn_docs_filter3'];
else											$filter3 = "(All)";

if ($filter == "Expired" || $filter == "Expiring" || $filter == "Both"
		|| $filter == "Never" || $filter == "No Page Count") {
	$filter3 = "(All)";
}

if (isset($_POST['action'])) {
	if (isset($_POST['filterNot']))				$filterNot = 'Y';
	else 										$filterNot = 'N';
} elseif (isset($_SESSION['sn_docs_filterNot'])) {
	$filterNot = $_SESSION['sn_docs_filterNot'];
} else {
	$filterNot = 'N';
}

if (isset($_POST['filterArea']))				$filterArea = $_POST['filterArea'];
elseif (isset($_SESSION['sn_docs_area']))		$filterArea = $_SESSION['sn_docs_area'];
else											$filterArea = "(All)";

// $sort controls which fields are shown in list.
if (isset($_GET['sort']))						$sort = $_GET['sort'];
elseif (isset($_POST['sort'])) 					$sort = $_POST['sort'];
elseif (isset($_SESSION['sn_docs_sort']))		$sort = $_SESSION['sn_docs_sort'];
elseif (isset($_COOKIE['ADI_docs_sort_type'])) 	$sort = $_COOKIE['ADI_docs_sort_type'];
else 											$sort = "Group/Type/Name";

if (isset($_POST['direction'])) 				$direction = $_POST['direction'];
elseif (isset($_SESSION['sn_docs_dir']))		$direction = $_SESSION['sn_docs_dir'];
elseif (isset($_COOKIE['ADI_docs_sort_dir']))	$direction = $_COOKIE['ADI_docs_sort_dir'];
else											$direction = "Ascending";

if (isset($_POST['searchType']))				$searchType = $_POST['searchType'];
elseif (isset($_SESSION['sn_docs_s1']))			$searchType = $_SESSION['sn_docs_s1'];
else 											$searchType = 'Doc Name';

if (isset($_POST['searchFor']))					$searchFor = $_POST['searchFor'];
elseif (isset($_SESSION['sn_docs_s2']))			$searchFor = $_SESSION['sn_docs_s2'];
else 											$searchFor = '';

if (isset($_POST['limit']))						$limit = $_POST['limit'];
elseif (isset($_COOKIE['ADI_docs_limit']))		$limit = $_COOKIE['ADI_docs_limit'];
else											$limit = 25;

if ($filterCAM == -1) $filterCA = -1;
/*
if ($filterCA > 0) {		// for single association, show all documents.
	$start = 0;
	$limit = 100;
}
*/
if ($filter2 == "(All)") $filterNot = "N";

//if ($filter != "(All)" && $filterCA == -1) $filterCA = 0;

// Save session vars	
$_SESSION['sn_docs_cam']	= $filterCAM;
$_SESSION['sn_docs_area']	= $filterArea;
$_SESSION['sn_docs_ca']		= $filterCA;
$_SESSION['sn_docs_filter'] = $filter;
$_SESSION['sn_docs_filter2'] = $filter2;
$_SESSION['sn_docs_filter3'] = $filter3;
$_SESSION['sn_docs_filterNot'] = $filterNot;
$_SESSION['sn_docs_sort'] 	= $sort;
$_SESSION['sn_docs_dir']	= $direction;
$_SESSION['sn_docs_s1'] 	= $searchType;
$_SESSION['sn_docs_s2']		= $searchFor;

$aryFilter = array();
	$aryFilter[] = array("Document Groups", "Developer", 'doc_group = "D"');
	$aryFilter[] = array("Document Groups", "Financial", 'doc_group = "F"');
	$aryFilter[] = array("Document Groups", "Governing", 'doc_group = "G"');
	$aryFilter[] = array("Document Groups", "Informational", 'doc_group = "I"');
	$aryFilter[] = array("Document Groups", "Master Assn", 'doc_group = "M"');
	$aryFilter[] = array("Document Groups", "Operational", 'doc_group = "O"');
	$aryFilter[] = array("Document Groups", "Miscellaneous", 'doc_group = "X"');
	
	$aryFilter[] = array("Expiration", "Expired", "(doc_review_date IS NOT NULL "
		. "AND doc_review_date <= NOW() + INTERVAL 1 DAY)");
		
	$aryFilter[] = array("Expiration", "Expiring", "(doc_review_date IS NOT NULL "
		. "AND doc_review_date <= NOW() + INTERVAL `cam_doc_warning_days` DAY "
		. "AND doc_review_date > NOW() )");
		
	$aryFilter[] = array("Expiration", "Both", "(doc_review_date IS NOT NULL "
		. "AND doc_review_date <= NOW() + INTERVAL `cam_doc_warning_days` DAY) ");
		
	$aryFilter[] = array("Expiration", "Never", "doc_review_date IS NULL");
	
	$aryFilter[] = array("Misc.", "No Page Count", '(doc_pages IS NULL OR doc_pages = 0)');

$aryFilter2 = array(
	"(Any)" => "(Any Report)",
	"A" => "ACCert/Closing Stmt",
	"C" => "CA Docs",
	"D" => "Disclosure",
	"E" => "Escrow",
	"L" => "Lender",
	"UD"=> "Updated Disclosure",
	"UE"=> "Updated Escrow",
	"UL"=> "Updated Lender",
	"X" => "Custom Report",
	"NONE" => "(Not Used)",
	"(All)" => "(Show All)"
);	
	
$arySort = array();
	$arySort["Association"]		= "ca_alias ASC, doc_name ASC, doc_desc ASC";
	$arySort["Doc Name"]		= "doc_name ASC, doc_group ASC, doc_type ASC";
	$arySort["Group/Type/Name"]	= "doc_group ASC, doc_type ASC, doc_name ASC, doc_desc ASC";
	$arySort["File Name"]		= "doc_file ASC";
	$arySort["Expires Date"]	= "doc_review_date ASC, ca_alias ASC, doc_name ASC";
	$arySort["Upload Date"]		= "doc_uploaded ASC, ca_alias ASC, doc_name ASC";
	$arySort["Include Code"]	= "doc_include ASC, doc_group ASC, doc_type ASC, doc_name ASC";
	$arySort["Page Count"]		= "doc_pages ASC, ca_alias ASC, doc_name ASC";

$arySearch = array();
	$arySearch["Doc Name"]		= "doc_name";
	$arySearch["Description"] 	= "doc_desc";
	$arySearch["File Name"]  	= "doc_file";

$aryLimit = array(25, 50, 100, 500, 1000);

if ($action == '') {
	if ($filterCA > 0) {
		$sql = "SELECT ca_name, ca_alias, ca_active AS isActive, ca_cam AS filterCAM, "
			.	"cam_name, cam_alias, cam_code, cam_doc_warning_days "
			.	"FROM ca1 INNER JOIN cam ON ca_cam = cam_id "
			.	"WHERE ca_id = " . $filterCA;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Could not retrieve client & association info.";
		} else {
			$row = mysqli_fetch_assoc($qry);
			$row = ReadPrep($row);
			extract($row);
			$camname = HTMLPrep($cam_alias);
			$assnname = HTMLPrep($ca_name);
		}
		
		$sql = 'SELECT COUNT(*) AS caDocs FROM documents WHERE doc_ca = ' . $filterCA;
		$qry = mysqli_query($conn, $sql);
		if ($qry) {
			$row = mysqli_fetch_row($qry);
			$caDocs = $row[0];
			mysqli_free_result($qry);
		}
		
	} elseif ($filterCAM > 0) { 
		$sql = "SELECT cam_alias, cam_code, cam_doc_warning_days, cam_states_serviced "
			.	"FROM cam WHERE cam_id = " . $filterCAM;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Could not retrieve client info.";
		} else {
			$row = mysqli_fetch_assoc($qry);
			$row = ReadPrep($row);
			extract($row);
			$camname = HTMLPrep($cam_alias);
			$assnname = "";
		}

		$sql = 'SELECT COUNT(*) AS caDocs FROM documents WHERE doc_cam = ' . $filterCAM;
		$qry = mysqli_query($conn, $sql);
		if ($qry) {
			$row = mysqli_fetch_row($qry);
			$camDocs = $row[0];
			mysqli_free_result($qry);
		}
	} else {
		$cam_doc_warning_days = 30;
	}
		
} else {
	$cam_doc_warning_days = 30;
}

$aryFilter3 = array();
if ($filter != "(All)" && $filter != "Expired" && $filter != "Expiring" && $filter != "Both"
		&& $filter != "Never" && $filter != "No Page Count") {
		
	if ($filter == "Miscellaneous") {
		$f = "X";
	} else {
		$f = substr($filter, 0, 1);
	}
	$sql = 'SELECT DISTINCT newdoc_type FROM lu_document_info '
		.	'WHERE newdoc_group = "' . $f . '" '
		.	'ORDER BY newdoc_type';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to retrieve doc types related to doc group:\n"
			. "  Err: " . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		$err .= "Failed to retrieve group/type data. Contact Tech Support.";
	} else {
		while ($row = mysqli_fetch_row($qry)) {
			$aryFilter3[] = $row[0];
		}
		mysqli_free_result($qry);
	}
}

$aryArea[] = "(All)";

if ($err == '') {
	if (strlen($cam_states_serviced) > 3) {
		$a = explode(",", $cam_states_serviced);
		foreach ($a as $v) {
			$aryArea[] = trim($v);
		}
	}
}

if ($err == '' && $action == '') {
	$sql   = '';
	$join = 'INNER JOIN ca1 ON documents.doc_ca = ca1.ca_id '
		.	'INNER JOIN cam on documents.doc_cam = cam.cam_id';
	$where = '';
	$totalrecs = 0;
	
	// Get total number of records in set.
	if ($filterCAM > 0) {
		$where = addWhere("doc_cam = " . $filterCAM, $where);
		
	} elseif ($filterCAM == -1) {
		// prevents any records from being returned.
		$where = addWhere("1 = 2", $where);
	}
	
	if ($filterCA > 0 || $filterArea != "(All)") {
		
		if ($filterCA > 0) {
			$where = addWhere("doc_ca = " . $filterCA, $where);
		} elseif ($filterArea != "(All)") {
			$where = addWhere("ca_state = '" . $filterArea . "'", $where);
		}
		if ($ut == "Manager") {
		 	$where = addWhere('(ca_manager = 0 OR ca_manager = ' . $un 
			. " OR ca_assistant = " . $un . " OR ca_assistant2 = " . $un . ")", $where);
		}
		if ($ut == "Assistant") {
			$where = addWhere(
				'(ca_assistant = 0 OR ca_assistant = ' . $un 
			.	' OR ca_assistant2 = ' . $un . ")", $where);
		}
		if ($ut == "Inspector") {
			$where = addWhere('(ca_inspector = 0 OR ca_inspector = ' . $un . ")", $where);
		}
		
	} elseif ($filterCA == -1 && $filterArea == "(All)") {
		// prevents any records from being returned.
		$where = addWhere("1 = 2", $where);
	}
	
	if ($filterCA == 0) {
		$where = addWhere('(ca_active = "Y")', $where);
	}
	
	if ($searchFor > '') {
		$where = addWhere($arySearch[$searchType] . ' LIKE "%' . CleanText($searchFor) . '%"', $where);
		
	} else {
		if ($filterCAM == 0) {
			$where = addWhere('cam_active = "Y"', $where);
		}
		
		if (strlen($filter) > 0 && $filter != "(All)") {
			foreach ($aryFilter as $i => $a) {
				if ($a[1] == $filter) {
					$where = addWhere($a[2], $where);
					break;
				}
			}
		}
		
		if (strlen($filter3) > 0 && $filter3 != "(All)") {
			$where = addWhere('doc_type = "' . $filter3 . '"', $where);
		}		
			 
		if ($sort == "Expires Date")	$where = addWhere("doc_review = 'Y'", $where);
		
		if ($filter2 == "(All)") {
			// don't add to WHERE
		} elseif ($filter2 == "(Any)") {
			$where = addWhere('(NOT doc_include = "NONE" AND NOT doc_include = "")', $where);
		} elseif ($filter2 == "NONE") {
			$where = addWhere('(doc_include = "NONE" OR doc_include = "")', $where);
		} elseif ($filterNot == "Y") {
			$where = addWhere('NOT doc_include LIKE "%|' . $filter2 . '|%"', $where);
		} else {
			$where = addWhere('doc_include LIKE "%|' . $filter2 . '|%"', $where);
		}
	}

	$sql = 'SELECT COUNT(doc_id), '
		.	'SUM(IF(doc_pages IS NOT NULL AND doc_pages > 0, doc_pages, 0)), '
		.	'SUM(IF(doc_pages IS NULL OR doc_pages = 0, 1, 0)) '
		.	'FROM documents ' . $join . $where;

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = mysqli_error($conn);
		$err = "Could not retrieve record count.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support.";
		trigger_error("Failed getting record count:\r\n  Err: " . $txt . "\r\n  SQL: " . $sql . "\r\n");
	} else {
		// Get the data.
		$row = mysqli_fetch_row($qry);
		$totalrecs = $row[0];
		$totalpages = $row[1];
		$badpages = $row[2];
		
		// Set new start value.
		if (isset($_POST['cmdFirstTop']) || isset($_POST['cmdFirstBottom'])) 	$start = 0;
		if (isset($_POST['cmdLastTop'])  || isset($_POST['cmdLastBottom'])) 	$start = $totalrecs - $limit;
		if (isset($_POST['cmdNextTop'])  || isset($_POST['cmdNextBottom'])) 	$start = $start + $limit;
		if (isset($_POST['cmdPrevTop'])  || isset($_POST['cmdPrevBottom']))		$start = ($start - $limit) - 1;
		if ($start > $totalrecs) $start = $totalrecs - $limit;
		if ($start < 0) 		 $start = 0;
		
		// Update Cookie
		if ($saveCookie == 'Y') {
			setcookie("ADI_docs_filter", 		$filter, 	time()+500000);
			setcookie("ADI_docs_sort_type", 	$sort, 		time()+500000);
			setcookie("ADI_docs_sort_dir", 		$direction, time()+500000);
			setcookie("ADI_docs_limit",			$limit,		time()+500000);
			setcookie("ADI_docs_area",			$filterArea,time()+500000);
			$saveCookie = 'N';
		}
	}

} elseif ($err == '') {
	if ($action == "cancel") {
		unset($_SESSION['sn_docs_cam']);
		unset($_SESSION['sn_docs_area']);
		unset($_SESSION['sn_docs_ca']);
		unset($_SESSION['sn_docs_filter']);
		unset($_SESSION['sn_docs_filter2']);
		unset($_SESSION['sn_docs_filter3']);
		unset($_SESSION['sn_docs_filterNot']);
		unset($_SESSION['sn_docs_sort']);
		unset($_SESSION['sn_docs_dir']);
		unset($_SESSION['sn_docs_s1']);
		unset($_SESSION['sn_docs_s2']);
		unset($_SESSION['sn_docs_s3']);
		$lnk = PagePop();
		$msg = $lnk;
		$action = "goto";
		
	} elseif ($action == "main") {
		$lnk = "adiMain.php";
		$action = "goto";

	} elseif ($action == "bulkupdate") {
		$lnk = "adiDocUpdate.php";
		$action = "goto";
		
	} else {	

		if ($action == "new") $doc = -1;
		else $doc = NullPost('selectedDoc', -1);
		$_SESSION['sn_doc'] = $doc;

		if ($action == "replace")  $lnk = "adiDocUpload.php?action=replace";
		else $lnk = "adiDocInfo.php?id=" . $doc;
		
		$action = "goto";
	}
} else {
//	die('Err: ' . $err);
}

mysqli_close($conn);

$snassn = $_SESSION['sn_assn'];
$snclient = $_SESSION['sn_client'];

session_write_close();

?>

<!DOCTYPE HTML>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta http-equiv="Expires" content="0">
<meta http-equiv="Cache-control" content="no-cache">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">

<title>Documents</title>

<script src="adiInclude.js"></script>

<script type="text/javascript">
<!--hide

var msg = "<?php echo $msg;?>";
// if (msg > '') alert(msg);

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";if (actn == "goto") {
	window.location.replace(lnk);
}

function Action(actnType, actnID)
{
	document.getElementById("selectedDoc").value = actnID;
	SubmitIt(actnType);	
}

function ChangedAssn()
{
	if (document.getElementById('filterCA').value == 0) {
		document.getElementById('spanCA').style.display = "block";
		document.getElementById('CASort').checked = true;
	} else {
		document.getElementById('spanCA').style.display = "none";
		document.getElementById('CASort').checked = false;
	}
	ChangedOther();
}

function ChangedCAM()
{
	document.getElementById('filterCA').value = "-1";
	document.getElementById('CASort').checked = false;
	document.getElementById('spanCA').style.display = "none";
	
	if (document.getElementById('filterCAM').value == 0) {
		document.getElementById('CAMSort').checked = true;
	}
	SubmitIt('');
}

function ChangedOther()
{
	document.getElementById("start").value = 0;
	SubmitIt('');
}

function ChangedFilter()
{
	document.getElementById("sort").value = "Date";
	document.getElementById("direction").value = "Ascending";
	ChangedOther(); 
}

function ChangedFilter2()
{
	var filter2 = document.getElementById('filter2').value;
	if (filter2 == "NONE" || filter2 == "(Any)" || filter2 == "(All)") {
		document.getElementById('filterNot').checked = false;
	}
	SubmitIt();
}

function ChangedSearchFor()
{
	var txt = document.getElementById("searchFor").value;
	txt = txt.replace('"','');
	document.getElementById("searchFor").value = txt;
	ChangedOther(); 
}

function ChangedSearchType()
{
	document.getElementById('searchFor').value = ''; 
	document.getElementById('searchFor').focus();
	var type = document.getElementById('searchType').value;
	if (type == "File Name") document.getElementById('sort').value = "File Name";
	else document.getElementById('sort').value = "Doc Name";
}

function ChangedSort()
{
	var txt = document.getElementById("sort").value;
	
	if (txt == "Upload Date") {
		document.getElementById("direction").value = "Descending";
	} else {
		document.getElementById("direction").value = "Ascending";
	}
	
	if (document.getElementById('filterCAM').value == 0) {
		document.getElementById('CAMSort').checked = true;
	} else {
		document.getElementById('CAMSort').checked = false;
	}
	
	if (document.getElementById('filterCA').value == 0) {
		document.getElementById('CASort').checked = true;
	} else {
		document.getElementById('CASort').checked = false;
	}
	
	if (txt == "File Name" || txt == "Upload Date" || txt == "Expires Date") {
		document.getElementById('CAMSort').checked = false;
		document.getElementById('CASort').checked = false;
	}
	if (txt == "Association") {
		document.getElementById('CASort').checked = false;
	}
	
	ChangedOther(); 
}

function ClearSearch()
{
	var old = document.getElementById('searchFor').value;
	if (old > '') {
		document.getElementById('searchFor').value=''; 
		SubmitIt('');
	}
}

function NewDoc()
{
	var cam = document.getElementById("filterCAM").value;
	var ca = document.getElementById("filterCA").value;
	if (cam < 1) {
		alert("Please select a Client first.");
	} else if (ca < 1) {
		alert("Please select an association.");
	} else {
		SubmitIt('new');
	}
}

function RestoreDefaults()
{
	document.getElementById('filter').value = "<?php 
		if (isset($_COOKIE['ADI_docs_filter']))		echo $_COOKIE['ADI_docs_filter'];
		else 										echo "(All)"; ?>";

	document.getElementById('filter2').value ="(Any)";
	
	document.getElementById('sort').value = "<?php 
		if (isset($_COOKIE['ADI_docs_sort_type'])) 	echo $_COOKIE['ADI_docs_sort_type'];
		else	 									echo "Doc Name"; ?>";
	
	document.getElementById('direction').value = "<?php
		if (isset($_COOKIE['ADI_docs_sort_dir']))	echo $_COOKIE['ADI_docs_sort_dir'];
		else										echo "Ascending"; ?>";
	
	document.getElementById('filterCA').value 		= <?php echo $snassn;?>;
	document.getElementById('searchType').value 	= "Doc Name";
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

function Selected(id)
{
	document.getElementById("selectedDoc").value = id;
	SubmitIt('selected');
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	EnableAllControls(document.adiDocList);
	document.getElementById('action').value = actn;	
	document.adiDocList.submit();
}

function ViewDoc(cam, ca, name)
{
	var rand = Math.floor((Math.random() * 1000) + 1);
	name = name.replace("``", "'");
	var url = "../clients/" + cam + "/" + ca + "/cadocs/" + name + "?r=" + rand;
	var opt = "location=0, status=0, toolbar=0, menubar=1, directories=0, width=750, height=900, resizable=1";
	window.open(url, "doc" + rand, opt);
}

//-->
</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>
<body> 

<form name="adiDocList" action="adiDocList.php" method="post">
<?php 
	PageHeader("Documents");
	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));		
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
		die($err);
	} 
?>

<a id="top"></a>
<input type="hidden" name="saveCookie" 	id="saveCookie" value="<?php echo $saveCookie;?>" />
<input type="hidden" name="action" 		id="action" 	value="<?php echo $action;?>" />
<input type="hidden" name="selectedDoc" id="selectedDoc" />
<input type="hidden" name="firstpass"	id="firstpass" 	value="<?php echo $firstpass;?>"  />

<?php
if (count($aryArea) < 2) { ?>
	<input type="hidden" name="filterArea" id="filterArea" value="(All)" /><?php
} ?>

<table style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
	<tr><td colspan="4" style="height: 10px"></td></tr>
    <tr><td style="vertical-align: top">
        <table><?php 
		if ($snclient > 0) {	?>
    		<tr>
            	<td colspan="4" class="bigblue">
            		<?php echo $camname;?>
					<input type="hidden" name="filterCAM" id="filterCAM" 
						value="<?php echo $filterCAM;?>" />                </td>
            </tr><?php
            
		} else { ?>
            <tr id="camRow">
                <td>Client</td>
                <td colspan="3">
                    <select name="filterCAM" id="filterCAM" onchange="javascript: ChangedCAM()" >
						<option value="-1"<?php 
							if ($filterCAM == -1) echo ' selected';?>>(Select)</option>
                    	<option value = "0" <?php 
                    		if ($filterCAM == 0) echo ' selected';?> >(All)</option>
	<?php           	$mySQL = "SELECT cam_id, cam_alias FROM cam "
							.	"WHERE cam_active = 'Y' "
							.	"ORDER BY cam_alias ASC";
                        OptionsFromQuery($mySQL, 0, 1, $filterCAM);	?>
                    </select>
                </td>
            </tr><?php
        }
	
		if ($snassn > 0) {	?>
    		<tr>
            	<td colspan="4"  class="bigblue" style="padding-top:5px">
                	<?php echo $assnname;?>
					<input type="hidden" name="filterCA" id="filterCA" 
						value="<?php echo $filterCA;?>" />                
                </td>
            </tr><?php
			
		} else { 
			if (count($aryArea) > 1) { ?>
			<tr id="areaRow">
				<td style="padding-top:5px">State</td>
                <td colspan="3"  style="padding-top:5px">
                    <select name="filterArea" id="filterArea" 
                    	onchange="javascript: SubmitIt('')" ><?php
                    	OptionsFromArray($aryArea, $filterArea);?>
					</select>
				</td>
			</tr><?php
			} ?>
            <tr id="assnRow">
                <td  style="padding-top:5px">Assn.</td>
                <td colspan="3"  style="padding-top:5px">
                    <select name="filterCA" id="filterCA" onchange="javascript: ChangedAssn()" >
					  <option value="-1"<?php if ($filterCA == -1) echo ' selected';?>>(Select)</option>
                      <option value="0"<?php if ($filterCA == 0) echo ' selected';?>>(All)</option>
<?php	                
				$mySQL =  "SELECT ca_id, ca1.ca_alias, IF(ca_active = 'N', 'Inactive', 'Active') "
						. "FROM ca1 ";
						
				$listWhere = "";
				if ($filterCAM != 0) 
					$listWhere = addWhere("ca_cam = " . $filterCAM, $listWhere);
				
				if ($filterArea != "(All)")
					$listWhere = addWhere("ca_state = '" . $filterArea . "'", $listWhere);
							
				if ($ut == "Manager") 
					$listWhere = addWhere('(ca_manager = 0 OR ca_manager = ' . $un 
						. " OR ca_assistant = " . $un . " OR ca_assistant2 = " . $un . ")",
						 $listWhere);
						
				if ($ut == "Assistant") 
					$listWhere = addWhere('(ca_assistant = 0 OR ca_assistant = ' 
						. $un . " OR ca_assistant2 = " . $un . ")", $listWhere);
						
				$mySQL .= $listWhere . " ORDER BY ca_active DESC, ca_alias ASC";
				OptionGroupsFromQuery($mySQL, 0, 1, $filterCA, 2);	?>
                    </select>
                </td>
            </tr>
    <?php	}	
    		if ($isActive == "N") { ?>
    		<tr>
    			<td style="padding-top:5px">&nbsp;</td>
    			<td colspan="3" style="font-weight:bold; padding-top:5px; color:red">
    				This association is not active.
    			</td>
    		</tr><?php
    		} ?>
            <tr>
                <td style="padding-top:5px">Show&nbsp;</td>
                <td colspan="1" style="padding-top:5px">
                    <select name="filter" id="filter" onchange="javascript: ChangedFilter()" >
	                    <option value="(All)"<?php if ($filter == "(All)") echo ' selected';?>
	                    	>(All)</option><?php
						$oldGroup = '';
						$first = 'Y';
						foreach($aryFilter as $i => $a) {
							$value = $a[1];
							$display = $a[1];
							$group = $a[0];
					
							if ($group != $oldGroup) {	// This is a new Group.
								echo '<option value=""></option>';
								if ($first == 'N') echo '</optgroup>';
								else $first = 'N';
								echo '<optgroup label="' . $group . '">';
								$oldGroup = $group;
							}
							if (strlen($value) > 0 && strlen($display) > 0) {
								echo '<option value="'.$value.'"';
								if ($value == $filter) echo ' selected';
								echo '>'.$display.'</option>';
							}
						}
						if ($first == 'N') echo '</optgroup>'; ?>           	
                    </select>
                </td>
                <td colspan="2" id="typesCol" style="padding-top:5px">
                	with Type of&nbsp;
                	<select name="filter3" id="filter3" onchange="SubmitIt()" >
                    	<option value="(All)"<?php if ($filter3 == "(All)") echo ' selected';?>>
                    		(All)</option><?php
                    	OptionsFromArray($aryFilter3, $filter3); ?>
                	</select>
                </td>
            </tr>
            
            <tr>
                <td style="padding-top:5px">Sent With&nbsp;</td>
                <td colspan="1" style="padding-top:5px">
                    <select name="filter2" id="filter2" onchange="ChangedFilter2()" >
                    	<?php OptionsFromArray2($aryFilter2, $filter2); ?>
                    </select>
                </td>
				<td id="notIncludedCell" colspan="2" style="padding-top:5px">&emsp;
					<input type="checkbox" name="filterNot" id="filterNot" 
						onclick="SubmitIt('')"<?php 
						if ($filterNot == "Y") echo ' checked';?> />
						Check for <b><i><u>not</u></i></b> included with this report.
                </td>
			</tr>            

            <tr>
                <td style="padding-top:5px">Sort By&nbsp;</td>
                <td style="padding-top:5px">
                    <select name="sort" id="sort" onchange="ChangedSort()" >
                    <?php OptionsFromArray3($arySort, $sort); ?>
                    </select>&nbsp;&nbsp;
                </td>
                <td colspan="2" style="padding-top:5px">
                    <select name="direction" id="direction" onchange="ChangedOther()" >
                        <option value="Ascending"<?php 
                        	if ($direction == "Ascending") echo ' selected';?>>Ascd</option>
                        <option value="Descending"<?php 
                        	if ($direction == "Descending") echo ' selected';?>>Desc</option>
                    </select>
                    
                    <span id="spanCAM">&nbsp;&nbsp;
                    <input type="checkbox" name="CAMSort" id="CAMSort"
                    onclick="ChangedOther()" <?php
					if ($CAMSort == 'Y') echo 'checked ';?> />Inlcude CAM
                   	</span>
                    
                    <span id="spanCA">&nbsp;&nbsp;
                    <input type="checkbox" name="CASort" id="CASort" 
                    onclick="ChangedOther()" <?php 
					if ($CASort == 'Y') echo 'checked ';?> />Include Association
                   	</span>
    				&nbsp;                                
                </td>
            </tr>
            
            <tr id="searchLine">
                <td style="padding-top:5px">Search&nbsp;</td>
                <td style="padding-top:5px">
                    <select name="searchType" id="searchType" onchange="javascript: ChangedSearchType()">
                    <?php OptionsFromArray3($arySearch, $searchType); ?>
                    </select>&nbsp;&nbsp;
                </td>
                <td style="padding-top:5px">
                    <input type="text" name="searchFor" id="searchFor" size="16" 
                    	value="<?php echo $searchFor; ?>" onchange="ChangedSearchFor()" />&nbsp;&nbsp;
                </td>
                <td style="padding-top:5px">
                   <a href="#" onclick="javascript: ClearSearch()">Clear Search</a>
                </td>
            </tr>
          
			<tr>
                <td style="padding-top:15px">Recs/Page&nbsp;</td>
                <td colspan="2" style="padding-top:15px">
                    <select name="limit" id="limit" onchange="SubmitIt('')">
                    <?php OptionsFromArray($aryLimit, $limit);?>
                    </select>&emsp;
                    Starting at&nbsp;
                    <input type="text" name="start" id="start" size="2" value="<?php 
                    echo $start;?>" />
                </td>
			</tr>
        </table>  <!-- end of left column table -->
		</td>
        
        <td style="vertical-align: top">
            <table style="border-style: none; border-spacing: 0px; padding: 0px">
            	<tr><td colspan="2" style="height: 5px"></td></tr>
            	<tr>
                	<td colspan="2" style="height: 16px; vertical-align: top"><span style="font-size: smaller">
                    	<b>*Include Codes:</b></span>
                    </td>
                </tr>
                <tr><td style="width: 35px; text-align: center"><span style="font-size: smaller">A</span></td>
                	<td><span style="font-size: smaller">ACCerts</span></td></tr>
                <tr><td style="text-align: center"><span style="font-size: smaller">B</span></td>
                	<td><span style="font-size: smaller">Bank Demand</span></td></tr>
                <tr><td style="text-align: center"><span style="font-size: smaller">C</span></td>
                	<td><span style="font-size: smaller">CA Docs</span></td></tr>
                <tr><td style="text-align: center"><span style="font-size: smaller">D</span></td>
                	<td><span style="font-size: smaller">Disclosures</span></td></tr>
                <tr><td style="text-align: center"><span style="font-size: smaller">E</span></td>
                	<td><span style="font-size: smaller">Escrow/Demands</span></td></tr>
                <tr><td style="text-align: center"><span style="font-size: smaller">L</span></td>
                	<td><span style="font-size: smaller">Lender Reports</span></td></tr>
                <tr><td style="text-align: center"><span style="font-size: smaller">S</span></td>
                	<td><span style="font-size: smaller">Closing Statements</span></td></tr>
                <tr><td style="text-align: center"><span style="font-size: smaller">X</span></td>
                	<td><span style="font-size: smaller">Custom Forms</span></td></tr>
                <tr>
                	<td style="text-align: center"><span style="font-size: smaller">Ux</span></td>
                	<td><span style="font-size: smaller">Updated Reports</span></td></tr>
                <tr>
                	<td style="height: 26px; text-align: center; padding-right:5px">
                		<span style="font-size: smaller">NONE</span></td>
                	<td><span style="font-size: smaller">Not Used</span></td></tr>
            </table>
        </td>
                
        <td style="vertical-align: top">
        	<table style="float:right">
    			<tr><td style="height: 23px; text-align: left"><a href="javascript: SubmitIt('cancel')">Back</a></td></tr>
        		<tr><td style="text-align: left"><a href="javascript: SubmitIt('')">Refresh List</a></td></tr>
                <tr id="newDocRow"><td style="text-align: left">
                	<a href="javascript: NewDoc()">Add New Document</a>
                </td></tr>
                
            <?php if ($ut == "System Admin") { ?>
                <tr><td style="text-align:left">
                	<a href="javascript: SubmitIt('bulkupdate')">Bulk Documents</a>
                </td></tr>
            <?php } ?>
            
        		<tr><td style="text-align: left"><a href="javascript: SaveSettings()">Save These Settings</a></td></tr>
        		<tr id="defaults"><td style="text-align: left"><a href="javascript: RestoreDefaults()">Restore Defaults</a></td></tr>
        		<tr><td style="text-align: left"><a href="javascript: SubmitIt('main')">Main Menu</a></td></tr>
            </table>
        </td>
    </tr>
</table>

<?php
if ($totalrecs > 0) { ?>
	<p class="adiblue" style="text-align:center; margin-top:5px; margin-bottom:1px">
		<i>There are <?php echo number_format($totalpages);?> total pages in your selection<?php
		if ($badpages > 0) {
			echo ', but ' . number_format($badpages) . " documents have no page count.";
		} else {
			echo '.';
		} ?></i><?php
		
	if ($filterCAM == 0 || $filterCA == 0) { ?>
		<br>Documents for a deactivated association do not show unless that association is selected.<?php
	}
	
	if ($sort == "Expires Date") echo '<br><b>Only documents flagged for review are shown.</b>';
	elseif ($filter2 == "(Any)") echo '<br><b>Only documents included with at least one report type are shown.</b>'; 
	elseif ($filter2 == "NONE")	 echo '<br><b>These documents are not included with any report type.</b>';?>
	</p><?php
} ?>
	
<table id="navTop" style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
	<tr>
        <td style="width: 33%; height: 40px; text-align: left">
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
        <td style="width: 34%; text-align: center">
        	<input type="text" size="1" style="background-color:#FF9; border:none" value=""
            	readonly="readonly" />&nbsp;<span style="font-size: smaller">Document needs review.</span>
        	&nbsp;&nbsp;
        	<input type="text" size="1" style="background-color:#F9F; border:none" value="" 
            	readonly="readonly" />&nbsp;<span style="font-size: smaller">Document has expired.</span>
        </td>
        <td style="width: 33%; text-align: right">
        	<input type="submit" name="cmdFirstTop" id="cmdFirstTop" 	value="|<" />&nbsp;
        	<input type="submit" name="cmdPrevTop" 	id="cmdPrevTop" 	value="&lt;" />&nbsp;
        	<input type="submit" name="cmdNextTop" 	id="cmdNextTop" 	value="&gt;" />&nbsp;
        	<input type="submit" name="cmdLastTop" 	id="cmdLastTop" 	value="&gt;|" />
        </td>
    </tr>
</table>
<?php
	if ($totalrecs == 0) { ?>
		<p class="warning" style="text-align:center"><?php
			if ($filterCAM == -1) echo 'Please select a client or "(All)".';
			elseif ($filterCA == -1) echo 'Please select an association or "(All)".';
			else echo 'There are no documents matching your search criteria.';?>
		</p><?php
	} else {
		$colcount = 3;
?>

    <table class="main">
        <tr>
            <th>&nbsp;</th>
<?php	if ($filterCAM == 0) { 	?>
			<th><b>CAM</b></th>
<?php	}                        
		if ($filterCA == 0) { 
			$colcount++;	?>        
            <th><b>Association</b></th>
<?php	}
        if ($sort == "Group/Type/Name")	{
        	$colcount++; $colcount++;		// only show group & type if that sort is selected. ?>   
            <th><b>Group</b></th>
            <th><b>Type</b></th>
<?php	}  ?>
            <th><b>Name</b></th>
<?php	if ($sort != "File Name") {
			$colcount++;					// show description for all but File Name sort. ?>            
            <th><b>Description</b></th>
<?php	}
        if ($sort == "File Name") {			
        	$colcount++; 					// only show file name if that is the sort.  ?>            
            <th><b>File Name</b></th>
<?php	} ?>
            <th><b>Include Codes*</b></th>           
            <th style="text-align:right"><b>Uploaded</b></th>
            <th style="text-align:right"><b>Expires</b></th>
            <th style="text-align:right"><b>Pages</b></th>
            <th style="text-align:right"><b>KB</b></th>
            
<?php	if ($ut == "Doc Admin" || $ut == "System Admin" || $ut == "Client Admin") {	
			$colcount++; ?>		
            <th style="text-align:center"><b>View</b></th>
<?php	}  ?>
        </tr>
<?php    
	$conn = ConnectDB(); 
	
	$sql = 'SELECT documents.*, cam.cam_code, cam.cam_doc_warning_days, '
		.	'ca1.ca_alias, ca1.ca_active, lu_document_groups.lu_text AS grpName '
		.  'FROM documents'
		.  ' INNER JOIN lu_document_groups ON documents.doc_group = lu_document_groups.lu_value'
		.  ' INNER JOIN ca1 ON documents.doc_ca = ca1.ca_id'
		.  ' INNER JOIN cam ON documents.doc_cam = cam.cam_id';

	$sql .= $where;
	
	$str = " ORDER BY ";
    if ($CAMSort == 'Y') 	$str .= "cam_code ASC, ";
	if ($CASort == 'Y')		$str .= "ca_name ASC, ";
	$str .= $arySort[$sort];
	if ($direction == "Ascending") $str = str_ireplace(" DESC", " ASC", $str);
	else $str = str_ireplace(" ASC", " DESC", $str);
	$sql .= $str;
	
	$sql .=	" LIMIT " . $start . "," . $limit;
	
// echo $start . ' - ' . $limit;
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve documents.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support with this message:<br>" 
		. "Error: " . mysqli_error($conn) . '<br>SQL was: ' . $sql;
		mysqli_close($conn);
		die($err);
	} else {
		// Get the data.
		$pgs = 0;
		$pgsmsg = '';
		while ($row = mysqli_fetch_assoc($qry)) {
			$row = ReadPrep($row);
			extract($row);
			if (is_numeric($doc_pages) && $doc_pages > 0) $pgs = $pgs + $doc_pages; 
			else $pgsmsg = "(Some document page counts were missing.)";
			$bkgnd = '';
            if (GoodDate($doc_review_date)) {
                $date = date('Y-m-d', time());
				$review = date('Y-m-d', strtotime($doc_review_date));
				if ($review <= $date) {
					$bkgnd = ' style="background-color:#F9F"';
				} elseif ($review >= $date && $review < date("Y-m-d", strtotime($date . " +1 month"))) {
					$bkgnd= ' style="background-color:#FF9"';
				}
			} 
 			// set background color based upon review date. ?>
 			<tr<?php echo $bkgnd;?>>
             
                <td class="link">
                	<a href="javascript: Selected(<?php echo $doc_id;?>)">Select</a>
                </td>
                
<?php		if ($filterCAM == 0) { 			// only show cam if multiple clients selected ?>
                <td><?php echo $cam_code;?></td>
<?php       }                        
			if ($filterCA == 0) { 			// only show association if multiple associations selected. ?>          
                <td id="assnCol"><?php echo $ca_alias;?></td>
<?php		}
        
            if ($sort == "Group/Type/Name")	{	// only show group & type if that sort is selected. ?>   
                <td id="grpCol"><?php  echo $grpName;?></td>
                <td id="typeCol"><?php echo $doc_type;?></td>
<?php		}	?>
                
                <td id="nameCol"><?php echo $doc_name;?></td>
    
<?php		if ($sort != "File Name") {			// show description for all but File Name sort. ?>            
                <td id="descCol"><?php 
                    if (strlen($doc_desc) > 40) echo substr($doc_desc, 0, 39) . "..";
                    else echo $doc_desc;?>
                </td>    
<?php		}
            if ($sort == "File Name") {			// only show file name if that is the sort. ?>            
                <td id="fileCol"><?php
                    if (strlen($doc_file) > 32) echo substr($doc_file, 0, 32) . "..";
                    else echo $doc_file;?>
                </td><?php
			} ?>
			
               	<td id="inclCol"><?php echo $doc_include;?></td>
               	
                <td id="upldCol" style="text-align: right"><?php 
					if (GoodDate($doc_uploaded)) echo date('m/d/y', strtotime($doc_uploaded));
					else echo '<span style="color:red"><b>(Never)</b></span>';?>
                </td>
    
                <td id="refrCol" style="text-align: right"><?php 
					if (GoodDate($doc_review_date)) {
						echo date('m/d/y', strtotime($doc_review_date));
					} else {
						echo "--";
					} ?>
                </td>
                
                <td style="text-align: right"><?php 
					if ($doc_pages == 0) echo "-";
					else echo $doc_pages;?>&nbsp;
                </td>
                
<?php
	$Path1 = $siteroot . "/clients/" . $cam_code . "/" . $doc_ca . "/cadocs/" . $doc_file;
	$Path2 = "../clients/" . $cam_code . "/" . $doc_ca . "/cadocs/" . $doc_file;

			if (is_file($Path1)) { 
				$docsize = round(filesize($Path1) / 1024, 1); 
				clearstatcache(true); ?>
            	<td style="text-align: right"><?php echo number_format(round($docsize,0));?></td>
            	<td class="link">
                	<a href="javascript: ViewDoc('<?php echo $cam_code;?>', '<?php
                	echo $doc_ca;?>', '<?php echo str_replace("'", "``", $doc_file);?>')">View</a>
                </td><?php
			} else {	?>
            	<td colspan="2" style="text-align: center"><span style="color: red"><b>Missing!</b></span><br><?php echo $Path1;?></td><?php
            }
			clearstatcache(true);  ?>            
            </tr>
<?php
		}	// end of while. 
	}	// end of else no database error.
	mysqli_close($conn);
?>   
	</table>
<?php    
}  // end of else there are records.
?>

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
            <input type="submit" name="cmdPrevBottom" 	id="cmdPrevBottom" 	value="&lt;" />&nbsp;
            <input type="submit" name="cmdNextBottom" 	id="cmdNextBottom" 	value="&gt;" />&nbsp;
            <input type="submit" name="cmdLastBottom" 	id="cmdLastBottom" 	value="&gt;|" />
        </td>
    </tr>
</table>

<script type="text/javascript">
	var beg 	= <?php echo $start;?>;
	var num 	= <?php if(isset($totalrecs)) echo $totalrecs; else echo 0;?>;
	var lim 	= <?php echo $limit;?>;
	var caID 	= <?php echo $filterCA;?>;
	var camID	= <?php echo $filterCAM;?>;

//alert("CAM=" + camID + " CA=" + caID);

	if (!(camID == 0)) 	document.getElementById('spanCAM').style.display = "none";
	if (!(caID == 0)) 	document.getElementById('spanCA').style.display = "none";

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
	}
	
	if (document.getElementById("saveCookie").value == 'Y') {
		document.getElementById("saveCookie").value = 'N';
		alert ("Updated cookie has been sent.");
	}

	var filter = document.getElementById('filter').value;
	if (filter == "(All)" || filter == "Expired" || filter == "Expiring" 
			|| filter == "Both" || filter == "Never" || filter == "No Page Count") {
		document.getElementById('typesCol').style.display = "none";
	}
	
	var filter2 = document.getElementById('filter2').value;
	if (filter2 == "NONE" || filter2 == "(Any)" || filter2 == "(All)") {
		document.getElementById("notIncludedCell").style.display = "none";
	}

	var caDocs = <?php echo $caDocs;?>;
	var camDocs = <?php echo $camDocs;?>;
	if (camDocs = 0) alert("There are no documents uploaded to ResaleDocPro for this client.");
	else if (caDocs = 0) alert("There are no documents uploaded to ResaleDocPro for this association.");	
		
</script>

</form>
</body>
</html>
