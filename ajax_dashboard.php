<?php

include_once("adiInclude.php");

/*
	Generates the HTML code for the Dashboard. No session needed.

		07/20/2024 - Removed use of pa_data table.
*/

function bad($close=true)
{	
	global $connAJAX;
	
	if ($close) mysqli_close($connAJAX);
	echo '<span style="color:red; text-align:center"><b>An Error Occurred</b></span><br>'
		. '<span style="text-align:center">Please advise Tech Support.</style>';
	exit();
} // end of function bad

function prtline($fld = '', $printzero = false)
{	// Creates HTML for single dashboard entry by interpreting values in array

	global $aryStats, $tbl;
	
	if ($fld == '') {
		$tbl .= '<tr><td colspan="2" align="center">(Missing field name.)</td></tr>';
		return;
	} elseif (!array_key_exists($fld, $aryStats)) {
		$tbl .= '<tr><td colspan="2">(Invalid key: ' . $fld . ')</td></tr>';
		return;
	}
	
	$ary = $aryStats[$fld];
	
	if (count($ary) == 0) {
		$tbl .= '<tr><td colspan="2">(No elements: ' . $fld . ')</td></tr>';
		return;
	}
	$val = "--";
	$lnk = "";
	$ind = false;
	$spc = false;
	$bld = false;
	$red = false;
	
	$eles = count($ary);
	$val = $ary[0];
	if ($eles > 1) $lnk = $ary[1];
	if ($eles > 2) $ind = $ary[2];
	if ($eles > 3) $spc = $ary[3];
	if ($eles > 4) $bld = $ary[4];
	if ($eles > 5) $red = $ary[5];
/*	
td.dashspace {
	padding-top:8px;
}
td.dashind {
	padding-left:10px;
}
td.dashbold {
	font-weight:bold;
}
td.dashright {
	text-align:right;
}
td.dashred {
	color:red;
}
*/
	if ($ary[0] != "--" || $printzero) {
	//	Subarray:	count/dollars, link, indent, space BEFORE, bold, red

		$cls = '';
		if ($spc) $cls .= ' dashspace';
		if ($ind) $cls .= ' dashind';
		if ($bld) $cls .= ' dashbold';
		if ($red) $cls .= ' dashred';
		$cls = trim($cls);
		if ($cls > '') $cls = ' class="' . $cls . '"';
		
		$tbl .= '<tr><td' . $cls . '>';
				
		if (!$lnk > '') {
			$tbl .= $fld;
		} else {
			$tbl .= '<a ';
			if ($red) $tbl .= 'class="red"';
			else $tbl .= 'class="black"';
			$tbl .= ' href="' . $lnk . '">' . $fld . '</a>';
		}
		$tbl .= '</td>';
		
		
		$cls = ' dashright';
		if ($spc) $cls .= ' dashspace';
//		if ($ind) $cls .= ' dashind';
		if ($bld) $cls .= ' dashbold';
		if ($red) $cls .= ' dashred';
		$cls = trim($cls);
		if ($cls > '') $cls = ' class="' . $cls . '"';
		$tbl .= '<td' . $cls . '>' . $val . '</td></tr>';
	}
} // end of function prtline

// Begin page logic
if (isset($_GET['id'])) $id = $_GET['id'];
elseif (isset($_SESSION['sn_user_id']) && $_SESSION['sn_user_id'] > 0) $id = $_SESSION['sn_user_id'];
else $id = -1;

if (isset($_GET['cam'])) $cam = $_GET['cam'];
else $cam = -1;

if (isset($_GET['ut']))	 $ut = $_GET['ut'];
else $ut = '';

if (!is_numeric($cam) || $cam < 0) {
	$txt = "JSON dashboard: cam " . $cam . " is invalid.";
	trigger_error($txt);
	bad(false);
}

// NOTE: $cam is 0 on adiMain if no cam has been selected.  This should only be the
//		case if a System Admin or Public User.

$cam_code = '';
$cam_use_submit_step = "N";	
$cam_doc_warning_days = 30;
$cam_insurance_info_default = "I";
$cam_inspections_enable = "N";
$cam_collect_unclosed = "Y";
$cam_auto_deliver_days = 0;
$errmsg = '<span style="color:red; text-align:center">An Error Occurred</span><br>'
	. '<span style="text-align:center">Contact Tech Support</style>';

$txt = '';
$connAJAX = ConnectDB();

if ($id > 0) {
	$sql = 'SELECT user_name, user_cam, user_type, user_relationship, user_email, user_insp, '
		.	'user_mgmt_reports '
		.	'FROM users '
		.	'WHERE user_id = ' . $id;
} else {
	$txt = 'JSON dashboard: Missing/Invalid required parameter.';
	bad(); 
}

$qry = mysqli_query($connAJAX, $sql);

if (!$qry) {
	trigger_error("JSON dashboard user query failed:\n  Err: " . mysqli_error($connAJAX) 
		. "\n  SQL: " . $sql . "\n"); 
	bad();
	
} elseif (mysqli_num_rows($qry) == 0) {
	mysqli_free_result($qry);
	trigger_error("JSON dashboard user query: No record returned for user ID " . $id);
	bad();
	
} else {
	$row = mysqli_fetch_assoc($qry);
	extract($row);
	mysqli_free_result($qry);
}

// this overrides the passed cam with the user's cam when user has a cam.
if ($cam < 1 && $user_cam > 0) $cam = $user_cam;

if ($cam > 0) {
	$sql = 'SELECT cam_code, cam_use_submit_step, cam_doc_warning_days, cam_auto_deliver_days, '
		.	'cam_insurance_info_default, cam_inspections_enable, cam_collect_unclosed '
		.	'FROM cam WHERE cam_id = ' . $cam;
	$qry = mysqli_query($connAJAX, $sql);
	if (!$qry) {
		$txt = 'JSON dashboard cam query failed. ';
		trigger_error("JSON dashboard cam query failed:\n  Err: " . mysqli_error($connAJAX) 
			. "\n  SQL: " . $sql . "\n"); 
		bad();
		
	} elseif (mysqli_num_rows($qry) == 0) {
		mysqli_free_result($qry);
		trigger_error('JSON dashboard cam query: No record returned for cam ' . $cam . ".");
		bad();		
		
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
	}
}


// For compatibility with copied code.
$un 		= $id;
if ($ut == '') $ut = $user_type;	
$uname		= $user_name;
$useremail	= $user_email;

/*
$showinsp 	= $user_insp == 'Y';
if ($cam > 0 && $cam_inspections_enable == "N" && $ut != "Inspector") $showinsp = false;
*/
$showinsp = false;

/*
Initialize the dashboard data array.  This will set the correct order for display.  
	Subarray:	count/dollars, link, indent, space BEFORE, bold, red
*/
$aryStats = array();
$err = '';

$aryStats['Rush Orders'] = array(0, "adiOrderList.php?fltr=Rush%20(Pending)", false, false, true, true);

$aryStats['Pending Orders'] 	= array(0, "adiOrderList.php?fltr=Pending", false, false, true);
$aryStats['New'] 				= array("--", "adiOrderList.php?fltr=New", true);
$aryStats['Submitted'] 			= array("--", "adiOrderList.php?fltr=Submitted", true);
$aryStats['Approved']			= array("--", "adiOrderList.php?fltr=Approved", true);
$aryStats['Pick Docs'] 			= array("--", "adiOrderList.php?fltr=Pick%20Docs", true);
$aryStats['Held for Payment'] 	= array("--", "adiOrderList.php?fltr=Payment%20Due", true);
$aryStats['Awaiting Inspection'] = array("--", "adiOrderList.php?fltr=Inspection", true);
$aryStats['On Hold'] 			= array("--", "adiOrderList.php?fltr=On%20Hold", true);

$aryStats['Hardcopy Orders'] = array(0, "adiOrderList.php?fltr=HardOnly", false, true, true);
$aryStats['Downloaded'] 		= array("--", "adiOrderList.php?fltr=Downloaded", true);
$aryStats['Printing'] 			= array("--", "adiOrderList.php?fltr=Printing", true);
$aryStats['Ready to Ship'] 		= array("--", "adiOrderList.php?fltr=Ready", true);
$aryStats['Waiting for Pickup']	= array("--", "adiOrderList.php?fltr=Pickup", true);

// Public Users Only
$aryStats['Completed'] 			= array(0, "adiOrderList.php?fltr=Completed", false, true);	

$aryStats['Unpaid Orders'] 		= array("--", "adiOrderList.php?fltr=Delivered%20but%20Unpaid", 
	false, true);	
$aryStats['Unclosed Orders'] 	= array("--", "adiOrderList.php?fltr=Unclosed");

// Public Users Only
$aryStats['Cancelled'] 			= array("--", "adiOrderList.php?fltr=Cancelled", false, true);	

// CAs needing review
$aryStats['Assns Needing Review'] 	= 
	array("--", "adiAssnList.php?filter=Review%20Needed", false, true, true, true);

// Expiring docs
$aryStats['Expired Assn Docs'] 	= 
	array("--", "adiDocList.php?fltr=Expired", false, true, true, true);
$aryStats['Expiring Assn Docs'] = array("--", "adiDocList.php?fltr=Expiring");

$aryStats['Assigned Associations']		= array(0, "adiAssnList.php");
$aryStats['Expired Prop Ins Policies'] = 
	array("--", "adiInsurance.php?fltr=Expired", false, true, true, true);
$aryStats['Expiring Prop Ins Policies'] = 
	array("--", "adiInsurance.php?fltr=Expiring", false, true, true, false);

$aryStats['Rush Inspections Due']	= 
	array("--", "adiInspectionList.php?fltr=Rush%20Pending", false, true, true, true);
$aryStats['Total Pending Now']		= 
	array("--", "adiInspectionList.php?fltr=All%20Pending", false, false, true);
$aryStats['Assigned To You']		= 
	array("--", "adiInspectionList.php?fltr=Assigned", true);
$aryStats['Report Needed']			= 
	array("--", "adiInspectionList.php?fltr=Report%20Due", true);
$aryStats['Total Inspections']		= 
	array("--", "adiInspectionList.php?fltr=All", false, true);
$aryStats['Total Assigned']			= 
	array("--", "adiInspectionList.php?fltr=Ever%20Assigned");
$aryStats['Total Completed']		= 
	array("--", "adiInspectionList.php?fltr=Ever%20Completed");
$aryStats['Total Cancelled']		= 
	array("--", "adiInspectionList.php?fltr=Cancelled");

$aryStats['Completed This Period']	= array(0, "");
$aryStats['Estimated Balance Now']	= array(0, "");
$aryStats['YTD Revenue'] 		= array(0, "");
$aryStats['Total Revenue'] 		= array(0, "");
$aryStats['Issued But Unpaid']	= array(0, "adiOrderList.php?fltr=Delivered%20but%20Unpaid");
$aryStats['Your Potential Revenue']	= array(0, "");	// unpaid orders dollars

//Subarray:	count/dollars, link, indent, space BEFORE, bold, red

$aryStats['Cash Required']		= array(0, "", false, true);
$aryStats['Unbilled Charges']	= array(0, "", false, true);
$aryStats['Our YTD Revenue']		= array(0, "");
$aryStats['Our Total Revenue']		= array(0, "");
$aryStats['All Issued But Unpaid']	= array(0, "adiOrderList.php?fltr=Delivered%20but%20Unpaid", 
	false, true);
$aryStats['Our Potential Revenue']	= array(0, "");	// unpaid orders dollars

// Get the status counts.

$sql 		= "SELECT orders.ord_status AS status, COUNT(orders.ord_id) AS num FROM orders ";
$join 		= '';		
$where 		= '';
$groupby 	= " GROUP BY orders.ord_status";		

if ($ut == "Public User") {
	$where = 'WHERE (ord_rqstr_email = "' . $useremail . '"'
			.' OR ord_ship_email = "' . $useremail . '"'
			.' OR ord_payor_email = "' . $useremail . '"'
			.' OR INSTR(ord_addl_emails, "' . $useremail . '") > 0)';

} else {
	
	if ($ut == "Manager") {
		$join 	= "INNER JOIN ca1 ON orders.ord_ca = ca1.ca_id";
		$where 	= addWhere("(ca1.ca_manager = " . $un 
			. " OR ca1.ca_assistant = " . $un 
			. " OR ca1.ca_assistant2 = " . $un . ") ", $where);
	}
	
	if ($ut == "Assistant") {
		$join 	= "INNER JOIN ca1 ON orders.ord_ca = ca1.ca_id ";
		$where 	= addWhere("( ca1.ca_assistant = " . $un
					.	" OR ca1.ca_assistant2 = " . $un . " )", $where);
	}
	
	if ($ut == "Approver") {
		if ($cam_use_submit_step == "Y") {
			$where = addWhere('ord_status = "Submitted"', $where);
		} else {
			$where = addWhere('ord_status = "New"', $where);
		}
	}
	
	if ($ut == "Submitter") {
		$where = addWhere('ord_status = "New"', $where);
	}
		
	if ($ut == "Preparer") {
		$where = addWhere('ord_print = "Y"');
	}
} // end of setting where by user type

// Order Status Counts
if ($ut != "Inspector" && $ut != "Insurance Agent" && $ut != "Doc Admin") {
// nothing is done here for these 3 - see below.

	$where2 = $where;
	if ($cam > 0) {
		$where2 = addWhere("orders.ord_cam = " . $cam, $where2);
	}
	
	if ($ut != "Public User") {
		$where2 = addWhere('NOT ord_status = "Delivered"', $where2);
		$where2 = addWhere('NOT ord_status = "Cancelled"', $where2);
	}
		
	$sql .= $join . $where2 . $groupby;
	
	$qry = mysqli_query($connAJAX, $sql);
	if (!$qry) {
		$aryStats["Error"][0] = "(Pending Orders Data Not Available)";
		trigger_error("JSON dashboard: Failed when retrieving order status counts:\n  Err: "
			. mysqli_error($connAJAX) . "\n  SQL: " . $sql . "\n");
		bad();
		
	} else {
		while($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			
			if ($status == "Payment") 	$status = "Held for Payment";
			if ($status == "Ready")		$status = "Ready to Ship";
			if ($status == "Inspection") $status = "Awaiting Inspection";
			if ($status == "Pickup")	$status = "Waiting for Pickup";
			if ($status == "Delivered") $status = "Completed";
			
			if (strlen($num) == 0)	$txt = "error";
			elseif ($num == 0) 		$txt = "--";
			else $txt = number_format($num);
			
			$aryStats[$status][0] = $txt;
				
			if (is_numeric($txt)) {
				if ($status != "Completed" && $status != "Cancelled") {
					$aryStats['Pending Orders'][0] = $aryStats['Pending Orders'][0] + intval($txt);
				}
				
	//					if ($status == "Approved" || $status == "Downloaded" || $status == "Pickup" || 
				
				if ($status == "Downloaded" || $status == "Pickup" || 
						$status == "Printed" || $status == "Ready to Ship") {
					$aryStats['Hardcopy Orders'][0] = 
						$aryStats['Hardcopy Orders'][0] + intval($txt);
				}
			}
		} // end of while
		
		mysqli_free_result($qry);		
	} // end of good status counts query
	
	// Rush Orders
	$where3 = addWhere('ord_rush = "Y" AND ord_delivered_time IS NULL', $where2);
	$where3 = addWhere('NOT ord_status = "Cancelled"', $where3); 
	
	$sql = 'SELECT COUNT(*) AS num FROM orders ';
	
	$sql .= $join . $where3;
	
	$qry = mysqli_query($connAJAX, $sql);
	if (!$qry) {
		trigger_error("JSON dashboard: Rush orders query failed:\n  Err: "
			. mysqli_error($connAJAX) . "\n  SQL: " . $sql . "\n");
		bad();
	} else {
		$row = mysqli_fetch_row($qry);
		$aryStats['Rush Orders'][0] = number_format($row[0]);
		mysqli_free_result($qry);
	} // end of good rush query
	
	// unpaid orders count (not dollars) (already delivered)
	$where2 = str_replace( 'NOT ord_status = "Delivered" AND ', "", $where2);
	$where3 = addWhere('ord_status = "Delivered"', $where2);
	$where3 = addWhere('ord_fee_balance_due IS NOT NULL AND ord_fee_balance_due > 0', $where3);
	
	$sql = 'SELECT Count(ord_id) AS num FROM orders ';
	$sql .= $join . $where3;
	$qry = mysqli_query($connAJAX, $sql);
	if (!$qry) {
		trigger_error("JSON dashboard: Unpaid orders query failed:\n  Err: "
			. mysqli_error($connAJAX) . "\n  SQL: " . $sql . "\n");
		bad();
	} else {
		$row = mysqli_fetch_row($qry);
		if (strlen($row[0]) == 0 || $row[0] == 0) $txt = "--";
		else $txt = number_format($row[0], 0);
		$aryStats['Unpaid Orders'][0] = $txt;
		mysqli_free_result($qry);
	}
	
} // end of not inspector or insurance or doc admin

// CA Setup Reviews
$baddates = 0;
if ($ut == "Client Admin" || $ut == "Manager" || $ut == "Assistant"
		|| $ut == "Principal" || $ut == "System Admin") {
	
	// see if this is needed.
	if ($cam > 0 && $cam_auto_deliver_days == 0) {
		// no need to run query
	} else {
		$where3 = addWhere('ca_active = "Y"', $where);
		$where3 = addWhere('NOT cam_type = "C"', $where3);
		$where3 = addWhere('cam_auto_deliver_days > 0', $where3);
		if ($cam > 0) $where3 = addWhere('ca1.ca_cam = ' . $cam, $where3);
		$sql =
			'SELECT ca1.ca_id AS ca_id, ca1.ca_state, cam.cam_auto_deliver_days, '
			.	'ca1.ca_last_update AS last1, ca2.ca_last_update AS last2, '
			.	'ca3.ca_last_update AS last3, ca4.ca_last_update AS last4, ca5.ca_last_update AS last5, '
			.	'ca6.ca_last_update AS last6, ca7.ca_last_update AS last7, ca8.ca_last_update AS last8, '
			.	'ca9.ca_last_update AS last9 '
			.	'FROM ca1 '
			.	'INNER JOIN cam on ca1.ca_cam = cam.cam_id '
			.	'INNER JOIN ca2 ON ca1.ca_id = ca2.ca_id '
			.	'INNER JOIN ca3 ON ca1.ca_id = ca3.ca_id '
			.	'INNER JOIN ca4 ON ca1.ca_id = ca4.ca_id '
			.	'INNER JOIN ca5 ON ca1.ca_id = ca5.ca_id '
			.	'INNER JOIN ca6 ON ca1.ca_id = ca6.ca_id '
			.	'INNER JOIN ca7 ON ca1.ca_id = ca7.ca_id '
			.	'INNER JOIN ca8 ON ca1.ca_id = ca8.ca_id '
			.	'INNER JOIN ca9 ON ca1.ca_id = ca9.ca_id ';
		$sql .= $where3;
				
		$qry = mysqli_query($connAJAX, $sql);
		if (!$qry) {
			trigger_error("JSON dashboard: CAs needing review count query failed:\n  Err: "
				. mysqli_error($connAJAX) . "\n  SQL: " . $sql . "\n");
			bad();
			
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
				$oldest = $oldest + ($cam_auto_deliver_days * 60 * 60 * 24);
				if ($oldest < time()) $baddates++;
			} // end of while
			
			mysqli_free_result($qry);
					
		} // end of no error on last updates query;
	} // end of test to see if query is needed.
	
//	Subarray:	count/dollars, link, indent, space BEFORE, bold, red
	if ($baddates == 0) $baddates = "--";
	$aryStats['Assns Needing Review'][0] = $baddates;
	if ($baddates == 0) {
		$aryStats['Assns Needing Review'][4] = false;
		$aryStats['Assns Needing Review'][5] = false;
	} else {
		$aryStats['Assns Needing Review'][4] = true;
		$aryStats['Assns Needing Review'][5] = true;
	}
} // end of admins, principals, mgrs, assistants 
	
// Doc Reviews
if ($ut == "Client Admin" || $ut == "Doc Admin" || $ut == "Manager" || $ut == "Assistant"
		|| $ut == "Principal" || $ut == "System Admin") {

	$join2 	= "INNER JOIN ca1 ON documents.doc_ca = ca1.ca_id ";
	
	$where3 = addWhere('ca_active = "Y" AND doc_review = "Y" AND doc_review_date IS NOT NULL', $where);
	
	if ($cam > 0) {
		$where3 = addWhere('doc_cam = ' . $cam, $where3);
	} else {
		$where3 = addWhere('cam_active = "Y"', $where3);
		$join2 .= "INNER JOIN cam ON doc_cam = cam.cam_id ";
	}
		
	$sql = "SELECT " 
		.	"SUM(IF(doc_review_date < NOW(), 1, 0)) AS `Expired Assn Docs`, "
		.	"SUM(IF(doc_review_date > NOW() AND"
		.	" doc_review_date < NOW() + INTERVAL " . $cam_doc_warning_days . " DAY, 1, 0))"
		.	" AS `Expiring Assn Docs` "
		.	"FROM documents " 
		. 	$join2 . $where3;
		
	$qry = mysqli_query($connAJAX, $sql);
	if (!$qry) {
		$aryStats['Expired Assn Docs'][0] = "error";
		$aryStats['Expiring Assn Docs'][0] = "error";
		$err .= "JSON dashboard: Expired CA docs query failed.  ";
		trigger_error("JSON dashboard: Expired CA docs query failed: "
			. mysqli_error($connAJAX) . '  SQL: ' . $sql);
	} else {
		$row = mysqli_fetch_assoc($qry);
		foreach($row as $item => $val) {
			if (strlen($val) == 0 || $val == 0) $val = "--";
			$aryStats[$item][0] = $val;
		}
		mysqli_free_result($qry);
	}

	// Expiring Prop Ins Policies
	$join2 	= "INNER JOIN ca1 ON ca7.ca_id = ca1.ca_id ";
	
	$where3 = addWhere(
			'ca1.ca_active = "Y" AND '
		.	'ca_ins_prop = "Y" AND '
		.	'ca_ins_prop_expires IS NOT NULL', $where);
		
	if ($cam > 0) {
		$where3 = addWhere("ca7.ca_cam = " . $cam, $where3);
	} else {
		$join2 .= "INNER JOIN cam on ca7.ca_cam = cam_id ";
		$where3 = addWhere("cam_active = 'Y'", $where3);
	}
	
	$sql = "SELECT "
		.	"SUM(IF(ca_ins_prop_expires < NOW(), 1, 0)) AS `Expired Prop Ins Policies`, "
		.	"SUM(IF(ca_ins_prop_expires > NOW() AND"
		.	" ca_ins_prop_expires < NOW() + INTERVAL 30 DAY, 1, 0)) AS `Expiring Prop Ins Policies` "
		.	"FROM ca7 ";
	$sql .= $join2 . $where3;
	
	$qry = mysqli_query($connAJAX, $sql);
	if (!$qry) {
		$aryStats['Expired Prop Ins Policies'][0] = "(error)";
		$aryStats['Expiring Prop Ins Policies'][0] = "(error)";
		$err .= "JSON dashboard: Expiring Prop Insurance query failed.  ";
		trigger_error("JSON dashboard: Expiring Prop Insurance query failed: "
			. mysqli_error($connAJAX) . '  SQL: ' . $sql);

	} else {
		$row = mysqli_fetch_assoc($qry);
		foreach($row as $item => $val) {
			if (strlen($val) == 0 || $val == 0) $txt = "--";
			else $txt = number_format($val);
			$aryStats[$item][0] = $txt;
		}
		mysqli_free_result($qry);
	}
} // end of admins, principals, mgrs, assistants, & doc admins 

// CAM Revenue & Unclosed
if ($cam > 0 & $ut == "System Admin") {
	if ($ut == "System Admin" || $ut == "Principal"
	|| ($ut == "Client Admin" && $user_mgmt_reports == "Y")) {
			
		// unclosed orders count
		$where3 = addWhere('ord_admin_xfer_flag = "P"', $where2);
	
		$sql = 'SELECT Count(*) AS num FROM orders '
			.	'INNER JOIN cam ON ord_cam = cam_id ';
		$sql .= $join . $where3;
		
		$qry = mysqli_query($connAJAX, $sql);
		if (!$qry) {
			$aryStats['Unclosed Orders'][0] = "error";
			$err .= "JSON dashboard: Unclosed orders query failed.  ";
			trigger_error("JSON dashboard: Unclosed orders query failed: "
				. mysqli_error($connAJAX) . '  SQL: ' . $sql);
		} else {
			$row = mysqli_fetch_row($qry);
			if (strlen($row[0]) == 0 || $row[0] == 0) $txt = "--";
			else $txt = number_format($row[0], 0);
			$aryStats['Unclosed Orders'][0] = $txt;
			mysqli_free_result($qry);
		} // end of unclosed orders
		
		// CAM Revenue
		$bal = 0;
		$ytd = 0;
		$tot = 0;
		
		// cam share of completed orders (since beginning and YTD)
		$sql = 'SELECT '
			. 'SUM(ord_share_cam) AS `Total`, '
			. 'SUM( IF(ord_billed_time IS NULL, 0,'
			. ' IF(YEAR(ord_billed_time) = YEAR(NOW()), ord_share_cam, 0)) ) AS `YTD` '
			. 'FROM `orders` '
			. 'WHERE ord_cam = ' . $cam
			. ' AND NOT ord_status = "Cancelled"'
			. ' AND ord_payment_received = "Y"'
			. ' AND ord_share_cam IS NOT NULL'
			. ' AND ord_payment_time IS NOT NULL'
			. ' AND ord_delivered_time IS NOT NULL'
			. ' AND ord_billed_time IS NOT NULL';
	
		$qry = mysqli_query($connAJAX, $sql);
		if (!$qry) {
			trigger_error("JSON dashboard: Total and YTD shares query failed for CAM "
				. $cam . ":\n  Err: " . mysqli_error($connAJAX) . "\n  SQL: " . $sql . "\n");
			bad();
			
		} else {
			$row = mysqli_fetch_row($qry);
			$tot = $row[0];
			$ytd = $row[1];
			if ($tot == 0) $tot = "--";
			else $tot = "$" . number_format($tot, 2);
			$aryStats['Total Revenue'][0] = $tot;
			
			if ($ytd == 0) $ytd = "--";
			else $ytd = "$" . number_format($ytd, 2);
			$aryStats['YTD Revenue'][0] = $ytd;
			mysqli_free_result($qry);
		} // end of good Total/YTD query
	
		// Get date of last balance
		$sql = 'SELECT MAX(bal_date) AS `last_date` FROM cam_balances '
			. 'WHERE bal_cam = ' . $cam;
		$qry = mysqli_query($connAJAX, $sql);
		if (!$qry) {
			trigger_error("JSON dashboard: Last balance date query failed for CAM "
				. $cam . ":\n  Err: "
				. mysqli_error($connAJAX) . "\n  SQL: " . $sql . "\n");
			bad();
		} else {
			$row = mysqli_fetch_row($qry);
			$last_date = $row[0];
			mysqli_free_result($qry);
			
			if (strlen($last_date) == 0) {
				$last_date = '1999-12-31';
				trigger_error("JSON dashboard: No last balance date returned for CAM " . $cam
					. $cam . " Used 1999-12-31");
			}
		}
		
		// orders Completed This Period
		$sql = 'SELECT COUNT(ord_id) FROM orders '
			. 'WHERE ord_cam = ' . $cam
			. ' AND ord_status = "Delivered"'
			. ' AND ord_billed_time IS NULL'
			. ' AND ord_delivered_time IS NOT NULL'
			. " AND ord_delivered_time > '" . $last_date . "'";
		$qry = mysqli_query($connAJAX, $sql);
		if (!$qry) {
			trigger_error("JSON dashboard: Completed This Period query failed for CAM "
				. $cam . ":\n  Err: " . mysqli_error($connAJAX) . "\n  SQL: " . $sql . "\n");
			bad();
		} else {
			$row = mysqli_fetch_row($qry);
			$del = $row[0];
			mysqli_free_result($qry);
			if (strlen($del) == 0 || $del == 0) $del = '--';
			else $del = number_format($del,0);
			$aryStats['Completed This Period'][0] = $del;
		}
		
		// compute estimated revenue
		$bal 		= 0;
		$begbal 	= 0;
		$cards 		= 0;
		$cancelled	= 0;
		
		// get dollar amount of last balance
		$sql = "SELECT bal_amt FROM cam_balances "
			. "WHERE bal_cam = " . $cam . " AND bal_date = '" . $last_date . "'";
		$qry = mysqli_query($connAJAX, $sql);
		if (!$qry) {
			trigger_error("JSON dashboard: Last balance amount query failed for CAM "
				. $cam . ":\n" . mysqli_error($connAJAX) . '  SQL: ' . $sql . "\n");
			bad();
		} else {
			if (mysqli_num_rows($qry) == 1) {
				$row = mysqli_fetch_row($qry);
				$bal = $row[0];
				$begbal = $bal;
			}
			mysqli_free_result($qry);
		}
		$last_date = substr($last_date, 0, 10) . ' 23:59:59';
		
		// get sum of transactions since last invoice
		$sql = 'SELECT SUM(trans_amount) FROM transactions '
			. 'WHERE trans_cam = ' . $cam
			. " AND trans_time IS NOT NULL"
			. " AND trans_time > '" . $last_date . "'";
		$qry = mysqli_query($connAJAX, $sql);
		if (!$qry) {
			trigger_error("JSON dashboard: Recent transactions query failed for CAM "
				. $cam . ":\n  Err:" . mysqli_error($connAJAX) . '\n  SQL: ' . $sql . "\n");
			bad();
		} else {
			$row = mysqli_fetch_row($qry);
			$trans = $row[0];
			mysqli_free_result($qry);
			if (is_null($trans) || $trans == '') $trans = 0;
			$bal = $bal + $trans;
		}
			
		// amounts due cam from unbilled orders.
		$sql = 'SELECT SUM(ord_net_amount) FROM orders '
			. 'WHERE ord_cam = ' . $cam
			. ' AND ord_net_amount IS NOT NULL'
			. ' AND ord_delivered_time IS NOT NULL'
			. ' AND ord_billed_time IS NULL'
			. ' AND ord_status = "Delivered"'
			. ' AND (ord_payment_received = "Y" OR ord_payment_received = "E")';
		$qry = mysqli_query($connAJAX, $sql);

		if (!$qry) {
			trigger_error("JSON dashboard: Delivered orders query failed for CAM "
				. $cam . "\n Err: " . mysqli_error($connAJAX) 
				. "\n  SQL: " . $sql . "\n");
			bad();
		} else {
			$row = mysqli_fetch_row($qry);
			$cards = $row[0];
			mysqli_free_result($qry);
			if (is_null($cards) || $cards == '') $cards = 0;
			$bal = $bal + $cards;
		}

		// orders cancelled this period but billed in a previous period.
		$sql = 'SELECT SUM(ord_net_amount) FROM orders '
			.	'WHERE ord_cam = ' . $cam 
			.	' AND ord_status = "Cancelled"'
			.	' AND ord_net_amount IS NOT NULL'
			.	' AND ord_cancelled_time IS NOT NULL'
			.	" AND ord_cancelled_time > '" . $last_date . "'"
			.	" AND ord_billed_time IS NOT NULL"
			.	' AND (ord_payment_received = "Y" OR ord_payment_received = "E")';
		$qry = mysqli_query($connAJAX, $sql);
		if (!$qry) {
			trigger_error("JSON dashboard: Cancelled orders query failed: "
				. mysqli_error($connAJAX) . '  SQL: ' . $sql);
			bad();
		} else {
			$row = mysqli_fetch_row($qry);
			$cancelled = $row[0];
			mysqli_free_result($qry);
			if (is_null($cancelled) || $cancelled == '') $cancelled = 0;
			$cancelled = $cancelled * -1;
			$bal = $bal + $cancelled;
		}

	// orders cancelled this period that were never delivered but still had charges.
		$sql = 'SELECT SUM(ord_net_amount), COUNT(*) FROM orders '
			.	'WHERE ord_cam = ' . $cam 
			.	' AND ord_status = "Cancelled"'
			.	' AND ord_net_amount IS NOT NULL'
			.	' AND NOT ord_net_amount = 0'
			.	' AND ord_delivered_time IS NULL'
			.	' AND ord_cancelled_time IS NOT NULL'
			.	" AND ord_cancelled_time > '" . $last_date . "'"
			.	' AND ord_payment_time IS NOT NULL'
			.	" AND ord_payment_time > '" . $last_date . "'"
			.	" AND ord_billed_time IS NULL"
			.	' AND ord_payment_received = "Y"';
		$qry = mysqli_query($connAJAX, $sql);
		if (!$qry) {
			trigger_error("JSON dashboard: Cancelled orders with collected amounts query failed: "
				. mysqli_error($connAJAX) . '  SQL: ' . $sql);
			bad();
		} else {
			$row = mysqli_fetch_row($qry);
			$due_from_cancelled = $row[0];
			mysqli_free_result($qry);
			if (is_null($due_from_cancelled) || $due_from_cancelled == '') $due_from_cancelled = 0;
// trigger_error($cam . " - " . $row[1] . ' orders totaling ' . $due_from_cancelled);			
			$cancelled = $cancelled + $due_from_cancelled;
			$bal = $bal + $due_from_cancelled;
		}

	
	$txt = $cam_code . " as of " . $last_date . ":"
	. "\nBeginning Balance:  " . str_pad(number_format($begbal)    ,7," ",STR_PAD_LEFT)
	. "\nTransactions:       " . str_pad(number_format($trans)     ,7," ",STR_PAD_LEFT)	
	. "\nUnbilled Delivered: " . str_pad(number_format($cards)     ,7," ",STR_PAD_LEFT)
	. "\nCancelled Refunds:  " . str_pad(number_format($cancelled) ,7," ",STR_PAD_LEFT)
	. "\n---------------------------" 
	. "\nCurrent Balance:    " . str_pad(number_format($bal),7," ",STR_PAD_LEFT) . "\n";
//	trigger_error($txt);
		
		if ($bal == 0) $bal = "--";
		else $bal = "$" . number_format($bal, 2);
		$aryStats['Estimated Balance Now'][0] = $bal;

		// CAM count and dollar total of delivered but unpaid orders.	
		$sql = 'SELECT COUNT(ord_id), SUM(ord_share_cam) '
			 . 'FROM orders '
			 . 'WHERE ord_cam = ' . $cam
			 . ' AND ord_payment_method = "At Closing"'
			 . ' AND ord_share_cam IS NOT NULL '
			 . ' AND ord_share_cam > 0'
			 . ' AND ord_fee_balance_due IS NOT NULL'
			 . ' AND ord_fee_balance_due > 0'
			 . ' AND ord_status = "Delivered"';
	
		$qry = mysqli_query($connAJAX, $sql);
		if (!$qry) {
			trigger_error("JSON dashboard: Issued but Unpaid Amount query failed: "
				. mysqli_error($connAJAX) . '  SQL: ' . $sql);
			bad();
		} else {
			$row = mysqli_fetch_row($qry);
			$cnt = $row[0];
			$amt = $row[1];
			mysqli_free_result($qry);
			
			if (strlen($cnt) == 0 || $cnt == 0) $cnt = "--";
			else $cnt = number_format($cnt,0);
			$aryStats['Issued But Unpaid'][0] = $cnt;
			
			if (is_null($amt) || $amt == '') $amt = "--";
			else $amt = "$" . number_format($amt,2);
			$aryStats['Your Potential Revenue'][0] = $amt;
			
		} // end of good unpaid orders query
	} // end of user sees financial reporting
} // end of cam > 0

$tst = strtolower($uname);
if ($cam == 0 && $ut == "System Admin") {
// Company revenue this year/month to date.
	$sql = 'SELECT '
		. 'SUM(ord_share_us), '
		. 'SUM( IF(ord_billed_time IS NULL, 0,'
		. ' IF(YEAR(ord_billed_time) = YEAR(NOW()), ord_share_us, 0)) ) '
		. 'FROM `orders` '
		. 'WHERE ord_share_us IS NOT NULL'
		. ' AND ord_payment_time IS NOT NULL'
		. ' AND ord_delivered_time IS NOT NULL'
		. ' AND ord_billed_time IS NOT NULL';

	$qry = mysqli_query($connAJAX, $sql);
	if (!$qry) {
		trigger_error("JSON dashboard: Company Total/YTD query failed: "
			. mysqli_error($connAJAX) . '  SQL: ' . $sql);
		bad();
	} else {
		$row = mysqli_fetch_row($qry);
		$tot = $row[0];
		$ytd = $row[1];
		mysqli_free_result($qry);
		
		if ($tot == 0) $tot = "--";
		else $tot = "$" . number_format($tot, 2);
		$aryStats['Our Total Revenue'][0] = $tot;
		
		if ($ytd == 0) $ytd = "--";
		else $ytd = "$" . number_format($ytd, 2);
		$aryStats['Our YTD Revenue'][0] = $ytd;
	} // end of good total/YTD query for ADI

// Cash Required. This is net of unbilled, delivered orders.
/* NO LONGER NEEDED
	$tot = 0;
	$sql = 'SELECT SUM(ord_net_amount) FROM orders '
		.	'WHERE ord_status = "Delivered"'
		.	' AND ord_net_amount IS NOT NULL'
		.	' AND ord_billed_time IS NULL';
	$qry = mysqli_query($connAJAX, $sql);
	if (!$qry) {
		trigger_error("JSON dashboard: Cash Required query failed: "
			. mysqli_error($connAJAX) . '  SQL: ' . $sql);
		bad();
	} else {
		$row = mysqli_fetch_row($qry);
		$tot = $row[0];
		mysqli_free_result($qry);
	}
	if ($tot == 0) $tot = "--";
	else $tot = "$" . number_format($tot, 2);
	$aryStats['Cash Required'][0] = $tot;
*/	
// Company's Revenue from Delivered but Unbilled orders.
	$sql = 'SELECT SUM(ord_share_us) FROM orders '
		. 	'WHERE ord_share_us IS NOT NULL'
		.	' AND ord_payment_time IS NOT NULL'
		.	' AND ord_delivered_time IS NOT NULL'
		.	' AND ord_billed_time IS NULL'
		. 	' AND ord_status = "Delivered"';
	$qry = mysqli_query($connAJAX, $sql);
	if (!$qry) {
		trigger_error("JSON dashboard: Query for company Share of Unbilled Orders failed:\n  Err: "
			. mysqli_error($connAJAX) . "\n  SQL: " . $sql . "\n");
		bad();
	} else {
		$row = mysqli_fetch_row($qry);
		if (is_null($row[0])) $adirev = 0;
		else $adirev = $row[0];
		mysqli_free_result($qry);
	}
	if ($adirev == 0) $adirev = "--";
	else $adirev = "$" . number_format($adirev, 2);
	$aryStats['Unbilled Revenue'][0] = $adirev;		
	
} // end of cam = 0 && system admins only

/* NO LONGER USED
	// Expiring Prop Ins Policies for insurance agents only
	if ($ut == "Insurance Agent") {
	
		$sql = "SELECT "
			.	"COUNT(*) AS `Assigned Associations`, "
			.	"SUM(IF(DATE(ca_ins_prop_expires) < DATE(NOW()), 1, 0))"
			.	" AS `Expired Prop Ins Policies`, "
			.	"SUM(IF(DATE(ca_ins_prop_expires) < NOW() + INTERVAL 30 DAY, 1, 0))"
			.	' AS `Expiring Prop Ins Policies` '
			.	"FROM ca7 INNER JOIN ca1 on ca7.ca_id = ca1.ca_id "
			.	'WHERE ca1.ca_active = "Y"'
			.	' AND ca_ins_agent_user_id = ' . $un 
			.	' AND ca_ins_prop = "Y"'
			.	' AND ca_ins_prop_expires IS NOT NULL';
		
		$qry = mysqli_query($connAJAX, $sql);
		if (!$qry) {
			trigger_error("JSON dashboard: Insurance Agent expiring policies query failed:\n  Err: "
				. mysqli_error($connAJAX) . "\n  SQL: " . $sql . "\n");
			bad();
		} else {
			$row = mysqli_fetch_assoc($qry);
			foreach($row as $item => $val) {
				if (strlen($val) == 0 || $val == 0) $txt = "--";
				else $txt = number_format($val);
				$aryStats[$item][0] = $txt;
			}
			if (is_numeric($aryStats['Expired Prop Ins Policies'][0]) 
			&& is_numeric($aryStats['Expiring Prop Ins Policies'][0])) {
				$aryStats['Expiring Prop Ins Policies'][0] = 
					$aryStats['Expiring Prop Ins Policies'][0] 
					- $aryStats['Expired Prop Ins Policies'][0];
			}
			mysqli_free_result($qry);
		} // good query
	} // insurance agent
	

Removed by Bruce 07-25-2024
	// Inspectors Only insp_status insp_assigned_to insp_done_by insp_done_date
	if ($ut == "Inspector") {
		$sql =	"SELECT "
			.	'SUM(IF(insp_assigned_to = ' . $un
			.	' OR insp_done_by = ' . $un . ', 1, 0))'
			.	' AS `Total Inspections`, '
			
			.	'SUM(IF(insp_assigned_to = ' . $un . ', 1, 0))'
			.	' AS `Total Assigned`, '
			
			.	'SUM(IF(insp_done_by = ' . $un . ', 1, 0))'
			.	' AS `Total Completed`, '
			
			.	'SUM(IF(insp_assigned_to = ' . $un  
			.	' AND (insp_status < 5 OR (NOT insp_status = 9 AND insp_report = "P"))'
			.	' AND NOT ord_status = "Cancelled"'
			.	' AND NOT ord_status = "Delivered"'
			.	' AND NOT ord_status = "Refund Due", 1, 0)) '
			.	'AS `Total Pending Now`, '
			
			.	'SUM(IF(insp_assigned_to = ' . $un 
			. 	' AND insp_status = 1, 1, 0)) '
			.	'AS `Assigned To You`, '
			
			.	'SUM(IF(insp_assigned_to = ' . $un . ' OR insp_done_by = ' . $un . ')'
			.	' AND (insp_status > 1 AND insp_status < 9)'
			.	' AND insp_report = "P"'
			.	' AND NOT ord_status = "Cancelled"'
			.	' AND NOT ord_status = "Delivered"'
			.	' AND NOT ord_status = "Refund Due", 1, 0)) '
			.	'AS `Report Needed`, '
			
			.	'SUM(IF(insp_status < 5'
			.	' AND insp_assigned_to = ' . $un
			.	' AND ord_rush = "Y", 1, 0)) '
			.	'AS `Rush Inspections Due`, '
			
			.	'SUM(IF( (insp_status = 9 OR ord_status = "Cancelled")'
			.	' AND (insp_assigned_to = ' . $un . " OR insp_done_by = " . $un . '), 1, 0)) '
			.	'AS `Total Cancelled` '
			
			.	'FROM inspections '
			.	'INNER JOIN orders ON insp_ord_id = ord_id '
			.	'WHERE insp_assigned_to IS NOT NULL'
			.	' AND insp_done_by IS NOT NULL';
		if ($cam > 0) $sql .= " AND insp_cam = " . $cam;

		$qry = mysqli_query($connAJAX, $sql);
		if (!$qry) {
			trigger_error("JSON dashboard: Inspector's stats query failed:\n  Err: "
				. mysqli_error($connAJAX) . "\n  SQL: " . $sql . "\n");
			bad();
		} else {
			$row = mysqli_fetch_assoc($qry);
			foreach($row as $item => $val) {
				if (strlen($val) == 0 || $val == 0) $txt = "--";
				else $txt = number_format($val);
				$aryStats[$item][0] = $txt;
			}
			mysqli_free_result($qry);
		} // good query
	} // Inspector or not
*/
/*
	ORDERS NEEDING IMMEDIATE ATTENTION
*/
	$criticals = 0;
	if ($ut == "Client Admin" || $ut == "Principal" || $ut == "System Admin") {
		$sql = "SELECT SUM(IF(DATEDIFF(ord_due_date, NOW()) < 0, 1, 0)) AS 'Late', "
			. "SUM(IF(DATEDIFF(ord_due_date, NOW()) = 0, 1, 0)) AS 'Today', "
			. "SUM(IF(DATEDIFF(ord_due_date, NOW()) = 1, 1, 0)) AS 'Tomorrow' "
			. "FROM orders WHERE ";
		if ($cam > 0) $sql .= "ord_cam = " . $cam . " AND ";
		$sql .= "ord_due_date IS NOT NULL AND "
/*
	Order may have been delivered before but was reset and is now due again.
	Don't include this line.		
			.	"ord_delivered_time IS NULL AND "
*/
			.	"NOT ord_status = 'Cancelled' AND "
			.	"NOT ord_status = 'Delivered' AND "
			.	"NOT ord_status = 'Refund Due'";
		$qry = mysqli_query($connAJAX, $sql);
		if (!$qry) {
			trigger_error("Failed when getting critical orders:\n  Err: "
				. mysqli_error($connAJAX) . "\n  SQL: " . $sql . "\n");
			bad();
		} else {
			$row = mysqli_fetch_row($qry);
			$criticals = $row[0] + $row[1] + $row[2];
			if ($row[0] == 0) $row[0] = "--";
			if ($row[1] == 0) $row[1] = "--";
			if ($row[2] == 0) $row[2] = "--";
			$aryStats['Late Delivering'] = array($row[0], '', false, false, false, false);
			$aryStats['Deliver Today'] = array($row[1], '', false, false, false, false);
			$aryStats['Deliver Tomorrow'] = array($row[2], '', false, false, false, false);
			mysqli_free_result($qry);
		} // end of good query
	} // end of user type test

mysqli_close($connAJAX);

// build the text for the table.
$tbl = '';
							
       
    $txt = '';
    $big = false;
    $details = false;
    $rush = false;
        
    if ($ut == "Public User") {
        $txt = "Your Orders";
        
    } elseif ($ut == "Doc Admin") {
        $txt = "Documents Needing Your Attention";

    } elseif ($ut == "Insurance Agent") {
        $txt = "Your Associations & Policies";
        
    } elseif ($ut == "Inspector") {
        $txt = "Your Inspections";
        
    } elseif ($ut == "Approver" || $ut == "Preparer" || $ut == "Submitter") {
        $txt = "Orders Needing Your Attention";
        $rush = true;
        
    } else {
        $details = true;
        $txt = "System Status";
        $rush = true;
    }
    
    $tbl .= '<p class="adiblue" style="margin-top:0px; margin-bottom:0px; text-align:center;';
	if ($big) $tbl .= ' font-size:135%; '; else $tbl .= ' font-size:118%; ';
	$tbl .= 'font-family:Segoe, Verdana, sans-serif">';
    $tbl .= '<b>' . $txt . '</b></p>';
        
	$tbl .= '<table style="font-family:Segoe, Verdana, sans-serif; font-size:12px; width:100%; margin-top:5px">';
	
// if needed, show special message for CMG
	if ($criticals > 0) {	// the fields were generated
	
    	$tbl .= '<tr><td colspan="2" '
    		. 'style="color:red; font-size:120%; text-align:center"><b>'
    		. '<a class="red" href="adiOrderList.php?fltr=Critical%20Orders&sort=Due%20Date">'
    		. 'Critical Orders</a>'
    		. '</b></td></tr><tr>'
        	. '<td class="dashbold">LATE being delivered</td>'
        	. '<td class="dashbold dashright">' . $aryStats['Late Delivering'][0] . '</td>' 
        	. '</tr><tr>'
        	. '<td class="dashbold">Should be delivered Today</td>'
        	. '<td class="dashbold dashright">' . $aryStats['Deliver Today'][0] . '</td>' 
         	. '</tr><tr>'
        	. '<td class="dashbold" style="padding-bottom:7px">Deliver by Tomorrow</td>'
        	. '<td class="dashbold dashright" style="padding-bottom:5px">' 
        		. $aryStats['Deliver Tomorrow'][0] . '</td>'
        	. '</tr>'; 
	} 
	     	
    if ($rush && $aryStats['Rush Orders'][0] > 0) { 
    	$tbl .= '<tr><td class="dashbold dashspace">'
        	. '<a class="red" href="' . $aryStats['Rush Orders'][1]
        	. '">Pending Rush Orders</a></td>'
        	. '<td class="dashbold dashred dashright">' 
        	. $aryStats['Rush Orders'][0] . '</td></tr>';
        }
        
        if ($details) {
            // Print all items with a value not = "--";
            if ($aryStats["Pending Orders"][0] == 0) { 
            	$tbl .= '<tr><td colspan="2">';
                if ($ut == "Manager" || $ut == "Assistant" || $ut == "Public User") {
                    $tbl .= "You have no pending orders.";
                } else {
                    $tbl .= "There are no pending orders.";
                }
            	$tbl .= '</td></tr>';
            	
            } else {
                foreach($aryStats as $item => $ary) {
                    if ($item == "Rush Orders" || ($item == "Hardcopy Orders" && $ary[0] == 0)) {
                        // don't print
                    } elseif ($item == "Expired Assn Docs" || $item == "Assns Needing Review") {
                        break;
                    } else {
                        prtline($item);
                    }
                } // end of foreach
            } // end of pending orders
            
            // This one only prints if it has an actual value because
            //	some clients don't use this option.
            if ($aryStats['Assns Needing Review'][0] != "--") { 
            	prtline('Assns Needing Review');
            }
            		
            if ($aryStats['Expiring Assn Docs'][0] == "--" 
            && $aryStats['Expired Assn Docs'][0] == "--") {
                $tbl .= '<tr><td colspan="2" class="dashspace">';
                    if ($cam == 0) {
                    	$tbl .= 'No expired/expiring Assn Documents.';
                    } else {
                    	$tbl .= 'There are no CA documents that have expired or will within the next ' 
                    		. $cam_doc_warning_days . ' days.';
                    }
                $tbl .= '</td></tr>';
                
            } else {
                prtline('Expired Assn Docs');
                prtline('Expiring Assn Docs');
            }
                
            if ($cam_insurance_info_default == "I") { 
            	if ($aryStats['Expiring Prop Ins Policies'][0] == "--" 
	            && $aryStats['Expired Prop Ins Policies'][0] == "--") {
	                $tbl .= '<tr><td colspan="2" class="dashspace">No expired/expiring Prop Ins Policies.</td></tr>';
                
	            } else {
	                prtline('Expired Prop Ins Policies');
	                prtline('Expiring Prop Ins Policies');
	            }
	        }
            
        } elseif ($ut == "Submitter" && $aryStats["New"][0] != "--") { 
                $tbl .= '<tr>';
            if ($aryStats['New'][0] == "--") { 
                $tbl .= '<td colspan="2" class="dashspace">You have no pending orders.</td>';
                
            } else {
            	$url = $aryStats['New'][1]; 
                $tbl .= '<td class="dashspace">Total Pending Orders</td>'
                	. '<td class="dashspace dashright"><a href="' . $url . '">' 
                		. $aryStats['New'][0] . '</a></td>';
            }
            $tbl .= '</tr>';
            
        } elseif ($ut == "Approver") {
            // What to show depends upon if cam uses 2-step approval process.
            if ($cam_use_submit_step == "Y") $ary = $aryStats["Submitted"];
            else $ary = $aryStats["New"];
            
            $tbl .= '<tr>';
            
            if ($ary[0] == "--") {
            	$tbl .= '<td colspan="2" class="dashspace">You have no pending orders.</td>'; 
            } else { 
            	$url = $ary[1];
                $tbl .= '<td class="dashspace">Total Pending Orders</td>'
                	.	'<td class="dashspace dashright">'
                    .	'<a href="' . $url . '">' . $ary[0] . '</a></td>';
            } 
            $tbl .= '</tr>';
            
        } elseif ($ut == "Preparer") { 
            if ($aryStats['Hardcopy Orders'][0] == 0) {
                $tbl .= '<tr><td colspan="2" class="dashspace">You have no pending orders.</td></tr>';
            } else {
                $tbl .= '<tr><td colspan="2" class="dashspace dashbold">Hardcopy Orders</td></tr>';
                $ary1 = array("Approved", "Downloaded", "Printing", 
                            "Ready to Ship", "Waiting for Pickup");
                foreach ($ary1 as $item) {
                    prntline($item);
                }
            }
            
        } elseif ($ut == "Doc Admin") {
            if ($aryStats['Expired Assn Docs'][0] == "--"
            && $aryStats['Expiring Assn Docs'][0] == "--") {
                $tbl .= '<tr><td colspan="2" class="dashspace">No association docs need review.</td></tr>';
                
            } else {
                $flds = array('Expired Assn Docs', 'Expiring Assn Docs');
                foreach ($flds as $item) {
                    prtline($item);
                }
            }
            
        } elseif ($ut == "Insurance Agent") {
            if ($aryStats['Assigned Associations'] == "--") {
                $tbl .= '<tr><td colspan="2" class="dashspace">You currently have no associations assigned.'
                	.	'</td><tr>';
            } else {
                prtline("Assigned Associations");
                if ($aryStats["Expired Prop Ins Policies"] == "--" &&
                    $aryStats["Expiring Prop Ins Policies"] == "--") {
                    $tbl .= '<tr><td colspan="2" class="dashspace">You have no expired/expiring policies.'
                    	.	'</td></tr>';
                } else {
                    prtline("Expired Prop Ins Policies");
                    prtline("Expiring Prop Ins Policies");
                } // end of something to print
            } // end of associations assigned.
                
        } elseif ($ut == "Public User") {
            $total = 0;
            $total = $total + $aryStats['Pending Orders'][0];
            if (is_numeric($aryStats['Completed'][0])) 
                $total = $total + $aryStats['Completed'][0];
            if (is_numeric($aryStats['Cancelled'][0])) 
                $total = $total + $aryStats['Cancelled'][0];
            if ($total == 0) { 
            	$tbl .= '<tr><td colspan="2" class="dashspace">You are not yet involved in an order.</td></tr>';
            	
            } else {
                $aryStats['Total Orders'] = array($total, "adiOrderList.php?fltr=All",false, false, true);
                $ary1 = array("Pending Orders", "Completed", "Cancelled", "Total Orders");
                foreach ($ary1 as $item) { 
                    prtline($item); 
                } // end of foreach
                              
				// held for payment       
                if ($aryStats['Held for Payment'][0] > 0) {
                    $tbl .= '<tr><td colspan="2" class="dashbold dashred dashspace">You have ';
                    if ($aryStats['Held for Payment'][0] == 1) {
                        $tbl .= "one order ";
                    } else {
                        $tbl .= $aryStats['Held for Payment'][0] . " orders ";
                    } 
                    $tbl .= 'that cannot be processed until payment is received.&nbsp;&nbsp;';
                    
                    $url = "adiOrderList.php?fltr=Payment%20Due";
                    $tbl .= 'Click <a style="color:red" href="' . $url . '"><u>here</u></a> to view.'
                    	. '</td></tr>';
                } 
                
                // delivered but unpaid
                if ($aryStats['Unpaid Orders'][0] != "--") {
                    $tbl .= '<tr><td colspan="2" class="dashspace dashbold">You have ';
                    if ($aryStats['Unpaid Orders'][0] == 1) {
                        $tbl .= "one order which has";
                    } else {
                        $tbl .= $aryStats['Unpaid Orders'][0] . " orders which have";
                    } 
                    $tbl .= ' been delivered to you but for which we have not received payment.';
                    $url = "adiOrderList.php?fltr=Unpaid";
                    $tbl .= '&nbsp;&nbsp;Click <a class="black" href="' . $url . '">here</a> to view.</td></tr>';
                    $tbl .= '<tr><td colspan="2">';
                    if ($cam_collect_unclosed == "Y") {
                        $tbl .= "Note that payment is expected even if the order does not close.";
                    } else {
                        $tbl .= "Please remit payment immediately upon closing.";
                    }
                    $tbl .= '</td></tr>';
                }
            } // end of total orders > 0
        } // end of user type test
/*
Inspection info removed by Bruce 07-25-2024
        if ($ut != "Public User" && ($showinsp || $ut == "Inspector")) { 
            if ($aryStats['Total Inspections'][0] == "--") { 
                $tbl .= '<tr><td colspan="2" class="dashspace">'
                	.	'You do not have any inspections';
                if ($cam > 0 && ($ut == "Inspector" || $ut == "System Admin")) $tbl .= ' for ' . $cam_code;
                $tbl .= '.</td></tr>';
            } else { 
                if ($ut != "Inspector") {
                    $tbl .= '<tr>'
                        .	'<td colspan="2" class="adiblue dashspace dashbold" style="text-align:center">'
                        .	'Your Inspections</td></tr>';
                }
                if ($aryStats['Total Pending Now'][0] != "--") {
                    $flds = array('Rush Inspections Due', 'Total Pending Now', 
                        'Assigned To You', 'Report Needed');
                    foreach ($flds as $item) {
                        prtline($item);
                    }
            
                } else {
                    $tbl .= '<tr><td colspan="2">You have no pending inspections.</td></tr>';
                }
                $flds = array('Total Inspections', 'Total Assigned', 
                            'Total Completed', 'Total Cancelled');
                foreach ($flds as $item) {
                    prtline($item);
                } 
            }
        } // end of show inspections
*/        
        if ($cam > 0 && $ut == "System Admin") {
	        if ($ut == "System Admin" || $ut == "Principal"
	         || ($ut == "Client Admin" && $user_mgmt_reports == "Y")) {
	         
                $tbl .= '<tr><td colspan="2" class="adiblue dashspace" style="text-align:center">';
                if ($ut == "System Admin") {
                	if ($cam == 492) $mycode = "CMG NV";
                	elseif ($cam == 573) $mycode = "CMG TX";
                	else $mycode = $cam_code;
                	$tbl .= '<b><a href="javascript: ShowRevenueDialog()">' . $mycode 
                		. ' Revenue</a></b></td></tr>';
                } else {
                	$tbl .= '<b><a href="javascript: ShowRevenueDialog()">Your Revenue</a>'
                		. '</b></td></tr>';
                }
	            $ary = array('Completed This Period', 'Estimated Balance Now', 'YTD Revenue', 
	            	'Total Revenue');
	            foreach($ary as $item) {
	                prtline($item, true);
	            }
	            
	            if ($aryStats['Issued But Unpaid'][0] == "--") {
		            $tbl .= '<tr><td colspan=2 style="padding-top:6px; text-align:center">'
		            	.	'<b>There are no payment-at-closing<br>'
		            	.	'orders that have not been paid.</b></td></tr>';
	            } else {
		            $tbl .= '<tr><td colspan=2 style="padding-top:5px; text-align:center">'
		            	.	'<b>Payment at Closing Orders</b></td></tr>';
		            	
		            $ary = array('Issued But Unpaid', 'Your Potential Revenue');
		            foreach($ary as $item) {
		                prtline($item, true);
		            }
		            $tbl .= '<tr><td colspan=2 style="padding-top:2px; text-align:center; color:red;'
		            	.	'font-size:90%">'
		            	.	'<b><i>Please be sure that At Closing<br>payments are posted to this program.</i></b>'
		            	.	'</td></tr>';
		        }
	        } // end of user type test
        } // end of cam > 0
    
        $tst = strtolower($uname);
        if ($cam == 0 && $ut == "System Admin") {
            $ary = array('Cash Required', 'Unbilled Charges', 'Our YTD Revenue', 
            	'Our Total Revenue');
//            	'Our Total Revenue', 'All Issued But Unpaid', 'Our Potential Revenue');
            foreach($ary as $item) {
                prtline($item, true);
            }
        }
    $tbl .= '</table>';

	echo trim($tbl);
	exit();

?>
