<?php
// For testing.
include_once('adiInclude.php');

/*

	Used to generate old-style billing info to table on Utilities page.  Assumes NO prior connection
	to database.  Requires that page also have adiInclude.php already loaded.
	Actual table text is generated, so include at proper place.
	
	ARRAY STRUCTURE:
	Primary array is $prtAry.  Supplemental data, such total homes, is entered as a normal element:
		prtAry['homes'] = xx
	Data lines are array elements
		prtAry['data type'] = array(['year']=>$year, ['source']=>"Report Fees", ['Jan']=> xxx, ...
		Last data line will be totals for group.
		
*/

function PrintData($ary, $title)
{
	echo '<tr><td>' . $title . '</td>';
	echo '<td align="right">' . number_format($ary['Number of Items']) . '</td>';
	echo '<td align="right">' . number_format($ary['Report Fees']) . '</td>';
	echo '<td align="right">' . number_format($ary['Additional Charges']) . '</td>';
	echo '<td align="right">' . number_format($ary['Total Charges']) . '</td>';
	echo '<td align="right">' . number_format($ary['Discounts Given']) . '</td>';
	echo '<td align="right">' . number_format($ary['Total Collected']) . '</td>';
	echo '<td align="right">' . number_format($ary['Due from us to CAM']) . '</td>';
	echo '<td align="right">' . number_format($ary['Due from CAM to us']) . '</td>';
	echo '<td align="right">' . number_format($ary['Net Due to CAM']) . '</td>';
	
	echo '</tr>';
}

function AccountRecap()
{
/*
	2021-06-01
		DIFFICULTY: Misc transactions that are a result of changes to an order billed in a
		  previous month are resulting in duplicate charges/credits. For example, a Lender
		  report order is delivered in May, billed at end of that month, then a custom form
		  is added and it is re-delivered in June.
		The system adds the transaction for the additional amount, but the order also shows
		  the additional revenue. 
	2018-06-04	
		Added array element for misc transactions from field cam_recap_data.recap_misc_trans.
	2013-09-26
		Changed to get all data from table cam_recap_data.  Runs 2 queries.  First gets sum of 
		all entries before beginning date for both (S)ales and (A)djustments.  Second retrieves
		S & A records for current period only.  This allows us to keep the correct balances even
		when prior period orders are cancelled, uncancelled, or shares are changed.
	
	NOTE: This report ALWAYS uses "Combined" dates for current period.  
*/	
	global $cam, $ca, $begDate, $thruDate, $endDate, $begComb, $endComb, $err;
	
//echo 'begDate = ' . $begDate . ' endDate = ' . $endDate . ' begComb = ' . $begComb . ' endComb = ' . $endComb . '<br>';
	
	if (strtotime($begDate) < strtotime('2013-03-17')) $thisBeg = '2013-03-17';
	else $thisBeg = $begDate;
	
	$prtAry = array();
	$conn = ConnectDB();
	$beg = str_replace("-", "", $begComb);
	$end = str_replace("-", "", $thruDate);
	
	// Get sum of prior periods
	$sql = 	"SELECT recap_cam AS `CAM`, recap_type AS `Type`, "
		.	"SUM(recap_ords) AS `Number of Items`, SUM(recap_basic) AS `Report Fees`, "
		.	"SUM(recap_addl) AS `Additional Charges`, SUM(recap_result) AS `Total Charges`, "
		.	"SUM(recap_discounts) AS `Discounts Given`, SUM(recap_total) AS `Total Collected`, "
		.	"SUM(recap_adi2cam) AS `Due from us to CAM`, SUM(recap_cam2adi) AS `Due from CAM to us`, "
		.	"SUM(recap_net) AS `Net Due to CAM`, "
		.	"SUM(recap_adi_paid) AS `Paid By us`, SUM(recap_adi_received) AS `Paid By CAM`, "
// new 2018-06-04		
		.	"SUM(recap_misc_trans) AS `Misc Adjustments` "
		.	'FROM cam_recap_data '
		.	'WHERE recap_cam = ' . $cam
//		.	' AND recap_date < ' . $beg
		.	" AND recap_date < '" . $begComb . "' "
		.	'GROUP BY recap_cam, recap_type '
		.	'ORDER BY recap_type DESC';
		
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Fetch of prior periods data failed:<br>"
			.	"Error: " . mysqli_error($conn) . '<br>SQL: ' . $sql;
		mysqli_close($conn);
		return array();
	}
	$rows = mysqli_num_rows($qry);
	if ($rows == 0) {
		$err = "There is no cam_recap_data for the period selected.";
		mysqli_close($conn);
		return array();
	}
	if ($rows != 2) {
		$err = "Wrong number of rows returned by prior periods query: " . $rows . " returned. (Expected 2.)<br>"
			.	"SQL: " . $sql;
		mysqli_close($conn);
		return array();
	}
		
	while($row = mysqli_fetch_assoc($qry)) {
		$prtAry[] = $row;
	}
	mysqli_free_result($qry);
	
// Create prior period totals line.
	$aryT = array();
	$aryT['CAM'] = $cam;
	$aryT['Type'] = "T";
	$aryT['Number of Items'] 		= $prtAry[0]['Number of Items']			+ $prtAry[1]['Number of Items'];
	$aryT['Report Fees'] 			= $prtAry[0]['Report Fees'] 			+ $prtAry[1]['Report Fees'];
	$aryT['Additional Charges'] 	= $prtAry[0]['Additional Charges'] 		+ $prtAry[1]['Additional Charges'];
	$aryT['Total Charges']			= $prtAry[0]['Total Charges'] 			+ $prtAry[1]['Total Charges'];
	$aryT['Discounts Given'] 		= $prtAry[0]['Discounts Given'] 		+ $prtAry[1]['Discounts Given'];
	$aryT['Total Collected'] 		= $prtAry[0]['Total Collected'] 		+ $prtAry[1]['Total Collected'];
	$aryT['Due from us to CAM']	= $prtAry[0]['Due from us to CAM'] 	+ $prtAry[1]['Due from us to CAM'];
	$aryT['Due from CAM to us'] 	= $prtAry[0]['Due from CAM to us'] 	+ $prtAry[1]['Due from CAM to us'];
	$aryT['Net Due to CAM'] 		= $prtAry[0]['Net Due to CAM'] 			+ $prtAry[1]['Net Due to CAM'];
	$aryT['Paid By us'] 			= $prtAry[0]['Paid By us'] 			+ $prtAry[1]['Paid By us'];
	$aryT['Paid By CAM'] 			= $prtAry[0]['Paid By CAM'] 			+ $prtAry[1]['Paid By CAM'];
// new 2018-06-04		
	$aryT['Misc Adjustments']		= $prtAry[0]['Misc Adjustments']		+ $prtAry[1]['Misc Adjustments'];

	$prtAry[] = $aryT;
		
	// Get records for current period
	$dte = date('Y-m-d', strtotime($endComb . " - 1 days"));
	$sql = 	"SELECT recap_cam AS `CAM`, recap_type AS `Type`, "
		.	"recap_ords AS `Number of Items`, recap_basic AS `Report Fees`, "
		.	"recap_addl AS `Additional Charges`, recap_result AS `Total Charges`, "
		.	"recap_discounts AS `Discounts Given`, recap_total AS `Total Collected`, "
		.	"recap_adi2cam AS `Due from us to CAM`, recap_cam2adi AS `Due from CAM to us`, "
		.	"recap_net AS `Net Due to CAM`, "
//		.	"(recap_adi_paid * -1) AS `Paid By us`, recap_adi_received AS `Paid By CAM` "
		.	"recap_adi_paid AS `Paid By us`, recap_adi_received AS `Paid By CAM`, "
// new 2018-06-04
		.	"recap_misc_trans AS `Misc Adjustments` "		
		.	'FROM cam_recap_data '
		.	'WHERE recap_cam = ' . $cam
//		.	' AND recap_date = ' . $end
		.	" AND recap_date = '" . $dte . "' "
		.	'ORDER BY recap_type DESC';

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Fetch of current period data failed:<br>"
			.	"Error: " . mysqli_error($conn) . '<br>SQL: ' . $sql;
		mysqli_close($conn);
		return array();
	}
	$rows = mysqli_num_rows($qry);
	if ($rows == 0) {
		$err = "No recap information has been entered for client " . $cam . " for the selected period.";
		mysqli_close($conn);
		return array();
	}
	
	if ($rows != 2) {
		$err = "Wrong number of rows returned by current period query:<br>"
			.	$rows . " returned. (Expected 2.)<br>SQL was: " . $sql;
		mysqli_close($conn);
		return array();
	}
		
	while($row = mysqli_fetch_assoc($qry)) {
		$prtAry[] = $row;
	}
	mysqli_free_result($qry);

//die ($sql . '<br>' . print_r($prtAry, true);

// Create current period totals line.
	$aryT = array();
	$aryT['CAM'] = $cam;
	$aryT['Type'] = "T";
	$aryT['Number of Items'] 		= $prtAry[3]['Number of Items']			+ $prtAry[4]['Number of Items'];
	$aryT['Report Fees'] 			= $prtAry[3]['Report Fees'] 			+ $prtAry[4]['Report Fees'];
	$aryT['Additional Charges'] 	= $prtAry[3]['Additional Charges'] 		+ $prtAry[4]['Additional Charges'];
	$aryT['Total Charges']			= $prtAry[3]['Total Charges'] 			+ $prtAry[4]['Total Charges'];
	$aryT['Discounts Given'] 		= $prtAry[3]['Discounts Given'] 		+ $prtAry[4]['Discounts Given'];
	$aryT['Total Collected'] 		= $prtAry[3]['Total Collected'] 		+ $prtAry[4]['Total Collected'];
	$aryT['Due from us to CAM']	= $prtAry[3]['Due from us to CAM'] 	+ $prtAry[4]['Due from us to CAM'];
	$aryT['Due from CAM to us'] 	= $prtAry[3]['Due from CAM to us'] 	+ $prtAry[4]['Due from CAM to us'];
	$aryT['Net Due to CAM'] 		= $prtAry[3]['Net Due to CAM'] 			+ $prtAry[4]['Net Due to CAM'];
	$aryT['Paid By us'] 			= $prtAry[3]['Paid By us'] 			+ $prtAry[4]['Paid By us'];
	$aryT['Paid By CAM'] 			= $prtAry[3]['Paid By CAM'] 			+ $prtAry[4]['Paid By CAM'];
// new 2018-06-04		
	$aryT['Misc Adjustments']		= $prtAry[3]['Misc Adjustments']		+ $prtAry[4]['Misc Adjustments'];
	
	$prtAry[] = $aryT;
	
	mysqli_close($conn);		
	return $prtAry;
	
} // end of AccountRecap

function AdminFees()
{
	global $cam, $ca, $begDate, $thruDate, $endDate, $err, $sort, $adminType, $sqlAdmin;

/*
	$aryAdmin = array(
		"Pending Now", 
		"Pending at End of Period", 
		"Flagged During Period", 
		"Flagged as Not Closing", 
		"Flagged as Received",
		"All Orders with Closing", 
		"Totals for Period",
		"Totals by Association"
	);

	$arySort = array(
		"Account Number" 	=> "Account Number",
		"Address"			=> "Address",
		"Association"		=> "Association",
		"Closed Date"		=> "Closed Date",
		"Delivered Date"	=> "Delivered Date",
		"Order Date"		=> "Order Date",
		"Status"			=> "Status"
	);
	
*/

	// Get the data. 
	$conn = ConnectDB();
	$a = array();
	$begYear = date("Y", strtotime($begDate));
	$thruYear = date("Y", strtotime($thruDate));
	
	for ($y = $thruYear; $y >= $begYear; $y--) {
		$sql = '';
		$select = '';
		$totals = '';
		$where = '';	
		$groupby = '';
		
		if ($adminType == "Totals for Period" || $adminType == "Totals by Association") {
			$select = "SELECT '" . $y . "' AS `Year`, cam_alias AS `Client`, ";
			if ($adminType == "Totals by Association") $select .= "ca_alias AS `Association`, ";
			$select .=	
					'SUM(IF(ord_admin_xfer_flag = "P", 1, 0)) AS `Pending`, '
				.	'SUM(IF(ord_admin_xfer_flag = "Y", 1, 0)) AS `Received`, '
				.	'SUM(IF(ord_admin_xfer_flag = "N", 1, 0)) AS `Not Closing`, '
				.	'SUM(IF(ord_admin_xfer_flag = "P" OR ord_admin_xfer_flag = "Y" OR ord_admin_xfer_flag = "N", 1, 0)) AS `Total`, '
				.	"(SUM(IF(ord_admin_xfer_flag = 'Y', ord_admin_xfer_amt, 0))) AS `Admin Fees` "
				.	"FROM orders "
				.	"INNER JOIN cam ON ord_cam = cam_id "
				.	"INNER JOIN ca1 ON ord_ca = ca_id "
				.	"LEFT JOIN lu_admin_fees ON ord_admin_xfer_flag = lu_value";
				
			$groupby = "GROUP BY YEAR(ord_entered_time), cam_alias";
			if ($adminType == "Totals by Association") $groupby .= ", ca_alias";
			
		} else {
			$select = "SELECT '" . $y . "' AS `Year`, cam_alias AS `Client`, "
				.	"ca_alias AS `Association`, ord_number AS `Order ID`, "
				.	"ord_home_acct AS `Account`, "
				.	'TRIM(CONCAT(ord_home_house, " ", ord_home_street, " ", ord_home_unit)) AS `Address`, '
				.	"DATE(ord_entered_time) AS `Entered`, "
				.	"DATE(ord_delivered_time) AS `Delivered`";
				
			if (stripos($adminType, "Pending") === false) {
				$select .= ", IF(ord_admin_xfer_flag = 'Y', ord_admin_xfer_date, NULL) AS `Closed`, "
				.	"lu_text AS `Status`, "
				// to allow for orders that actually had a zero xfer fee.
				.	"IF(ord_admin_xfer_flag = 'Y', ord_admin_xfer_amt, NULL) AS `Admin Fees`";
			}
			$select .= " FROM orders "
				.	"INNER JOIN cam ON ord_cam = cam_id "
				.	"INNER JOIN ca1 ON ord_ca = ca_id " 
				.	"LEFT JOIN lu_admin_fees ON ord_admin_xfer_flag = lu_value";
		}
	
		
		// Limit CAM.
		if ($cam > 0) 	$where = addWhere("ord_cam = " . $cam, $where);
		// Limit CA. (May or may not be in output.)
		if ($ca > 0) 	$where = addWhere("ord_ca = " . $ca, $where);
		// Get only delivered orders.
		$where = addWhere('ord_delivered_time IS NOT NULL', $where);
		// Be sure that flag has value.
		$where = addWhere('ord_admin_xfer_flag IS NOT NULL', $where);
		$where = addWhere('ord_admin_xfer_flag > ""', $where);
		
		// Add WHERE for different report types.
		
		if ($adminType == "Pending Now") {
			$where = addWhere('ord_admin_xfer_flag = "P"', $where);
			$where = addWhere('ord_cancelled_time IS NULL', $where);
			// test at end of loop causes break in for/next.  
		} 
		
		if ($adminType == "Pending at End of Period") {
			$where = addWhere("DATE(ord_delivered_time) < '" . $endDate . "'", $where);
			$where = addWhere(
				  'ord_admin_xfer_flag = "P" '
				. 'OR '		// cancelled after period but before being flagged
				.  '( ord_admin_xfer_flag = "C"'
				.  " AND DATE(ord_cancelled_time) > '" . $thruDate . "'"
				.  " AND ord_admin_xfer_date IS NULL ) "
				. "OR ( "	// flagged after end of period
				. '( ord_admin_xfer_flag = "N" OR ord_admin_xfer_flag = "Y" )'
				.  " AND ord_admin_xfer_date > '" . $thruDate . "'"
				. ' )', $where);		
			// test at end of loop causes break in for/next.  
		}
			
		if (stripos($adminType, "Flagged") !== false) {
			$where = addWhere('ord_cancelled_time IS NULL', $where);
			$where = addWhere("ord_admin_xfer_date IS NOT NULL", $where);
			$where = addWhere("YEAR(ord_admin_xfer_date) = " . $y, $where);
			$where = addWhere("ord_admin_xfer_date >= '" . $begDate . "'", $where);
			$where = addWhere("ord_admin_xfer_date < '" . $endDate . "'", $where);
				
			if ($adminType == "Flagged as Not Closing")
				$where = addWhere('ord_admin_xfer_flag = "N"', $where);
				
			if ($adminType == "Flagged as Received") 
				$where = addWhere('ord_admin_xfer_flag = "Y"', $where);
				
			if ($adminType == "Flagged During Period") 
				$where = addWhere('( ord_admin_xfer_flag = "Y" OR ord_admin_xfer_flag = "N" )', $where);
		}
		
		if ($adminType == "All Orders with Closing") {
			// even if cancelled.
			$where = addWhere('YEAR(ord_delivered_time) = ' . $y, $where);
			$where = addWhere("DATE(ord_delivered_time) >= '" . $begDate . "'", $where);
			$where = addWhere("DATE(ord_delivered_time) < '" . $endDate . "'", $where);
			$where = addWhere('ord_admin_xfer_flag IS NOT NULL', $where);
			$where = addWhere('NOT ord_admin_xfer_flag = "A"', $where);
			$where = addWhere('NOT ord_admin_xfer_flag = "U"', $where);
		}
				
		if ($adminType == "Totals for Period" || $adminType == "Totals by Association") {
			$where = addWhere('( '
			. '( ord_admin_xfer_flag = "P"'
			. " AND DATE(ord_delivered_time) < '" . $endDate . "' ) "
			. 'OR ( '
			. '( ord_admin_xfer_flag = "Y" OR ord_admin_xfer_flag = "N" )'
			. " AND ord_admin_xfer_date >= '" . $begDate . "'"
			. " AND ord_admin_xfer_date < '" . $endDate . "'"
			. " )"
			. " )", $where);
		} // end of admin type WHEREs
		
		if ($sort == "Account Number") 
			$orderby = "ord_home_acct, ord_entered_time";
		elseif ($sort == "Address")
			$orderby = "ord_home_street, ord_home_house, ord_home_unit, ord_entered_time";
		elseif ($sort	== "Association")
			$orderby = "cam_alias, ca_alias, ord_home_street, ord_home_house, ord_home_unit, ord_entered_time";
		elseif ($sort == "Closed Date")
			$orderby = "ord_admin_xfer_date, cam_alias, ca_alias, ord_home_street, ord_home_house, ord_home_unit, ord_entered_time";
		elseif ($sort == "Delivered Date")
			$orderby = "ord_delivered_time";
		elseif ($sort == "Order Date")
			$orderby = "ord_entered_time";
		elseif ($sort == "Order Number")
			$orderby = "ord_number";
		else
			$orderby = "list_order, cam_alias, ca_alias, ord_home_street, ord_home_house, ord_home_unit";
	
	// SELECT JOIN WHERE GROUPBY HAVING
	
		$sql = $select . " " . $where . " ";
		if ($groupby > '') $sql .= $groupby;
		else $sql .= "ORDER BY " . $orderby;
		
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Query for admin fee data failed:<br>"
				.	"Error: " . mysqli_error($conn) . '<br>SQL: ' . $sql;
			mysqli_close($conn); 
			return array();
			
		} elseif (mysqli_num_rows($qry) > 0) {
			while ($row = mysqli_fetch_assoc($qry)) {
				$a[] = $row;
			}
			mysqli_free_result($qry);
		} // end of good query
		
		// Only one year pass for "Pending" reports.
		if ($adminType == "Pending Now" || $adminType == "Pending at End of Period") break;
		
	} // end of for
	
	mysqli_close($conn);
	$sqlAdmin = $sql;
	return($a);
				
} // end of function AdminFees

function GetDuplicateOrdersData()
{
	global $cam, $ca, $begDate, $thruDate, $endDate, $err, $sort;
	
	$a = array();
	$where = '';
	if ($ca > 0) $where = addWhere("ord_ca = " . $ca, $where);
	elseif ($cam > 0) $where = addWhere("ord_cam = " . $cam, $where);
	$where = addWhere("(ord_entered_time > '" . $begDate 
		. "' AND ord_entered_time < '" . $thruDate . "')", $where);
		
	$conn = ConnectDB();
	$sql = "DROP TABLE IF EXISTS `temp1`";
	$qry = mysqli_query($conn, $sql);
	
	$sql =	"CREATE TABLE `temp1` "
		.	"SELECT ord_ca AS list_ca, ord_home AS list_home, "
		.	"ord_report_type AS list_report, COUNT(ord_id) as list_count "
		.	"FROM orders " . $where
		.	" GROUP BY ord_ca, ord_home, ord_report_type "
		.	"HAVING COUNT(ord_id) > 1; ";
//$err = $sql;	
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Count of duplicate orders failed:<br>"
			.	"Error: " . mysqli_error($conn) . '<br>SQL: ' . $sql;
		mysqli_close($conn); 
		return $a;
	}
	if (mysqli_affected_rows($conn) == 0) {
//$err .= "<br>No records.";
		mysqli_close($conn);
		return $a;		
	}
	
	$sql = "SELECT ord_cam, cam_code, ord_ca, ca_clients_id, ca_alias, ord_report_type, "
		.	"ord_id, ord_number, ord_home, ord_home_house, ord_home_street, ord_home_unit, ord_entered_time, "
		.	"ord_delivered_time, ord_cancelled_time, ord_status, ord_closing_date, list_count "
		.	"FROM orders "
		.	"INNER JOIN temp1 ON ord_ca = list_ca AND ord_home = list_home AND ord_report_type = list_report "
		.	"INNER JOIN ca1 ON ord_ca = ca_id "
		.	"INNER JOIN cam ON ord_cam = cam_id "
		.	$where;

// Default is "date"	
	$sortlist = "cam_code, ca_alias, ord_home_street, ord_home_house, ord_home_unit, ord_report_type, ord_entered_time, ord_delivered_time, ord_closing_date, ord_cancelled_time";

	if ($sort == "count") {
		$sortlist = "list_count DESC, " . $sortlist;
	}	
	if ($sort == "addr") {
		$sortlist = "ord_home_street, ord_home_house, ord_home_unit, ord_ca, ord_report_type, ord_entered_time, ord_delivered_time, ord_cancelled_time";
	}
	if ($sort == "delivery") {
		$sortlist = "cam_code, ca_alias, ord_home_street, ord_home_house, ord_home_unit, ord_report_type, ord_delivered_time, ord_entered_time, ord_cancelled_time";
	}
	if ($sort == "cancelled") {
		$sortlist = "cam_code, ca_alias, ord_home_street, ord_home_house, ord_home_unit, ord_report_type, ord_cancelled_time, ord_entered_time, ord_delivered_time";
	}
	if ($sort == "closing") {
		$sortlist = "cam_code, ca_alias, ord_home_street, ord_home_house, ord_home_unit, ord_report_type, ord_closing_date, ord_entered_time, ord_delivered_time, ord_cancelled_time";
	}
	
	$sql .= " ORDER BY " . $sortlist;
	
//$err .= '<br><br>' . $sql;
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Query for duplicate orders data failed:<br>"
			.	"Error: " . mysqli_error($conn) . '<br>SQL: ' . $sql;
		mysqli_close($conn); 
		return $a;
	}
	if (mysqli_num_rows($qry) == 0) {
		mysqli_free_result($qry);
		mysqli_close($conn);
		return $a;		
	}
	while($row = mysqli_fetch_assoc($qry)) {
		$a[] = $row;
	}
	mysqli_free_result($qry);
	mysqli_close($conn);
	return $a;
}

function GetCACount($asofDate)
{
	global $cam, $ca, $err;
	
	if (!$asofDate > '') return 0;
	$conn = ConnectDB();
	$sql =	"SELECT COUNT(ca_id) FROM ca1 "
		.	"WHERE ca_date_active <= '" . $asofDate . "'"
		.	" AND (ca_date_inactive IS NULL OR ca_date_inactive > '" . $asofDate . "')";
	if ($cam > 0) 	$sql .= " AND ca_cam = " . $cam;
	if ($ca > 0)	$sql .= " AND ca_id = " . $ca;
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Count of beginning number of associations failed:<br>"
			.	"Error: " . mysqli_error($conn) . '<br>SQL: ' . $sql;
		mysqli_close($conn); 
		return 0;
		
	} else {
		$row = mysqli_fetch_row($qry);
		$begCAs = $row[0];
		mysqli_free_result($qry);
		mysqli_close($conn); 
		return $begCAs;
	}
	return 0;
}

function GetHomeCount($asofDate)
{
	global $cam, $ca, $err;
	
	if (!$asofDate > '') return 0;
	$conn = ConnectDB();
	$sql =	"SELECT COUNT(home_id) FROM homes "
		.	"WHERE home_date_added <= '" . $asofDate . "'"
		.	" AND (home_inactive_date IS NULL OR home_inactive_date > '" . $asofDate . "')";
	if ($cam > 0) 	$sql .= " AND home_cam = " . $cam;
	if ($ca > 0)	$sql .= " AND home_ca = " . $ca;
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Count of beginning number of homes failed:<br>"
			.	"Error: " . mysqli_error($conn) . '<br>SQL: ' . $sql;
		mysqli_close($conn); 
		return 0;
		
	} else {
		$row = mysqli_fetch_row($qry);
		$begHomes = $row[0];
		mysqli_free_result($qry);
		mysqli_close($conn); 
		return $begHomes;
	}
	return 0;
}

function ActiveCAs()
{
	global $cam, $ca, $begDate, $thruDate, $endDate, $err;
	
	// number of assns at end of previous month is used as start.
	// added is if added_date during that month.
	// dropped is if inactive_date is during that month.
	// new total is not inactive during that month. & added_before/during that month.

	$prtAry = array();
	$conn = ConnectDB();
	$begYear = date("Y", strtotime($begDate));
	$endYear = date("Y", strtotime($thruDate));
	$begMon	 = date("n", strtotime($begDate));
	$endMon	 = date("n", strtotime($thruDate));
	$endShort = str_replace("-", "", $endDate);
	$begShort = str_replace("-", "", $begDate);
		
	// this loop sets the year.  Goes from latest to oldest.
	$offset = 0;
	for ($y = $endYear; $y >= $begYear; $y--) {
		
		$sql = 'SELECT ' . $y . ' AS `Year`, "Associations" AS `Type`, "Added" AS `Action`, ' 
			. "SUM(IF(MONTH(ca_date_active) = 1, 1, 0)) AS Jan, "
			. "SUM(IF(MONTH(ca_date_active) = 2, 1, 0)) AS Feb, "
			. "SUM(IF(MONTH(ca_date_active) = 3, 1, 0)) AS Mar, "
			. "SUM(IF(MONTH(ca_date_active) = 4, 1, 0)) AS Apr, "
			. "SUM(IF(MONTH(ca_date_active) = 5, 1, 0)) AS May, "
			. "SUM(IF(MONTH(ca_date_active) = 6, 1, 0)) AS Jun, "
			. "SUM(IF(MONTH(ca_date_active) = 7, 1, 0)) AS Jul, "
			. "SUM(IF(MONTH(ca_date_active) = 8, 1, 0)) AS Aug, "
			. "SUM(IF(MONTH(ca_date_active) = 9, 1, 0)) AS Sep, "
			. "SUM(IF(MONTH(ca_date_active) = 10, 1, 0)) AS Oct, "
			. "SUM(IF(MONTH(ca_date_active) = 11, 1, 0)) AS Nov, "
			. "SUM(IF(MONTH(ca_date_active) = 12, 1, 0)) AS `Dec` "
			. "FROM ca1 "
			. "WHERE ca_date_active IS NOT NULL"
			. " AND YEAR(ca_date_active) = " . $y
			. " AND ca_date_active >= '" . $begDate . "'" 
			. " AND ca_date_active < '" . $endDate . "'";
		if ($cam > 0) 	$sql .= " AND ca_cam = " . $cam;
		if ($ca > 0)	$sql .= " AND ca_id = " . $ca;
		
		$sql .= " UNION ";
		
		$sql .= 'SELECT ' . $y . ' AS `Year`, "Associations" AS `Type`, "Dropped" AS `Action`, ' 
			. "SUM(IF(MONTH(ca_date_inactive) = 1, 1, 0)) AS Jan, "
			. "SUM(IF(MONTH(ca_date_inactive) = 2, 1, 0)) AS Feb, "
			. "SUM(IF(MONTH(ca_date_inactive) = 3, 1, 0)) AS Mar, "
			. "SUM(IF(MONTH(ca_date_inactive) = 4, 1, 0)) AS Apr, "
			. "SUM(IF(MONTH(ca_date_inactive) = 5, 1, 0)) AS May, "
			. "SUM(IF(MONTH(ca_date_inactive) = 6, 1, 0)) AS Jun, "
			. "SUM(IF(MONTH(ca_date_inactive) = 7, 1, 0)) AS Jul, "
			. "SUM(IF(MONTH(ca_date_inactive) = 8, 1, 0)) AS Aug, "
			. "SUM(IF(MONTH(ca_date_inactive) = 9, 1, 0)) AS Sep, "
			. "SUM(IF(MONTH(ca_date_inactive) = 10, 1, 0)) AS Oct, "
			. "SUM(IF(MONTH(ca_date_inactive) = 11, 1, 0)) AS Nov, "
			. "SUM(IF(MONTH(ca_date_inactive) = 12, 1, 0)) AS `Dec` "
			. "FROM ca1 "
			. "WHERE ca_date_inactive IS NOT NULL"
			. " AND YEAR(ca_date_inactive) = " . $y
			. " AND ca_date_inactive >= '" . $begDate . "'" 
			. " AND ca_date_inactive < '" . $endDate . "'";
		if ($cam > 0) 	$sql .= " AND ca_cam = " . $cam;
		if ($ca > 0)	$sql .= " AND ca_id = " . $ca;
		
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
		$err = "Count of associations added and dropped failed:<br>"
			.	"Error: " . mysqli_error($conn) . '<br>SQL: ' . $sql;
			mysqli_close($conn);
			return array();
		}
		while($row = mysqli_fetch_assoc($qry)) {
			// Load total of changes.
			$total = 0;
			for ($m = 1; $m < 13; $m++) {
				$t = mktime(0, 0, 0, $m, 10);
				$idx = date("M", $t);
				$row[$idx] = intval($row[$idx]);
				if ($row['Action'] == "Dropped") {
					$row[$idx] = $row[$idx] * -1;
				}
				$total = $total + $row[$idx];
			}
			$row['Total'] = $total;
			$prtAry[] = $row;
		} // end of read while.
		
		mysqli_free_result($qry);
		
		// create total line.
		$total = 0;
		$ary = array();
		$ary['Year'] = $y;
		$ary['Type'] = "Associations";
		$ary['Action'] = "Net";

		$total = 0;
		for ($m = 1; $m < 13; $m++) {
			$t = mktime(0, 0, 0, $m, 15, $y);
			$idx = date("M", $t);
			$ary[$idx] = $prtAry[$offset + 0][$idx] + $prtAry[$offset + 1][$idx];
			$total = $total + $ary[$idx];
			
			if ($prtAry[$offset + 0]['Year'] == $begYear && $m < $begMon) {
				$prtAry[$offset + 0][$idx] = "--";
				$prtAry[$offset + 1][$idx] = "--";
				$ary[$idx] = "--";
			} elseif ($prtAry[$offset + 0]['Year'] == $endYear && $m > $endMon) {
				$ary[$idx] = "--";
				$prtAry[$offset + 0][$idx] = "--";
				$prtAry[$offset + 1][$idx] = "--";
			}
					
		}
		$ary['Total'] = $total;			
		$prtAry[] = $ary;
		$offset = $offset + 3;
	} // end of year loop
	
	mysqli_close($conn);
	return $prtAry;
	
} // end of ActiveCAs

function ActiveHomes()
{
	global $cam, $ca, $begDate, $thruDate, $endDate, $err;
	
	// number of assns at end of previous month is used as start.
	// added is if added_date during that month.
	// dropped is if inactive_date is during that month.
	// new total is not inactive during that month. & added_before/during that month.

	$prtAry = array();
	$conn = ConnectDB();
	$begYear = date("Y", strtotime($begDate));
	$endYear = date("Y", strtotime($thruDate));
	$begMon	 = date("n", strtotime($begDate));
	$endMon	 = date("n", strtotime($thruDate));
	$endShort = str_replace("-", "", $endDate);
	$begShort = str_replace("-", "", $begDate);
		
	// this loop sets the year.  Goes from latest to oldest.
	$offset = 0;
	for ($y = $endYear; $y >= $begYear; $y--) {
		
		$sql = 'SELECT ' . $y . ' AS `Year`, "Homes" AS `Type`, "Added" AS `Action`, ' 
			. "SUM(IF(MONTH(home_date_added) = 1, 1, 0)) AS Jan, "
			. "SUM(IF(MONTH(home_date_added) = 2, 1, 0)) AS Feb, "
			. "SUM(IF(MONTH(home_date_added) = 3, 1, 0)) AS Mar, "
			. "SUM(IF(MONTH(home_date_added) = 4, 1, 0)) AS Apr, "
			. "SUM(IF(MONTH(home_date_added) = 5, 1, 0)) AS May, "
			. "SUM(IF(MONTH(home_date_added) = 6, 1, 0)) AS Jun, "
			. "SUM(IF(MONTH(home_date_added) = 7, 1, 0)) AS Jul, "
			. "SUM(IF(MONTH(home_date_added) = 8, 1, 0)) AS Aug, "
			. "SUM(IF(MONTH(home_date_added) = 9, 1, 0)) AS Sep, "
			. "SUM(IF(MONTH(home_date_added) = 10, 1, 0)) AS Oct, "
			. "SUM(IF(MONTH(home_date_added) = 11, 1, 0)) AS Nov, "
			. "SUM(IF(MONTH(home_date_added) = 12, 1, 0)) AS `Dec` "
			. "FROM homes "
			. "WHERE home_date_added IS NOT NULL"
			. " AND YEAR(home_date_added) = " . $y
			. " AND home_date_added >= '" . $begDate . "'" 
			. " AND home_date_added < '" . $endDate . "'";
		if ($cam > 0) 	$sql .= " AND home_cam = " . $cam;
		if ($ca > 0)	$sql .= " AND home_ca = " . $ca;
		
		$sql .= " UNION ";
		
		$sql .= 'SELECT ' . $y . ' AS `Year`, "Homes" AS `Type`, "Dropped" AS `Action`, ' 
			. "SUM(IF(MONTH(home_inactive_date) = 1, 1, 0)) AS Jan, "
			. "SUM(IF(MONTH(home_inactive_date) = 2, 1, 0)) AS Feb, "
			. "SUM(IF(MONTH(home_inactive_date) = 3, 1, 0)) AS Mar, "
			. "SUM(IF(MONTH(home_inactive_date) = 4, 1, 0)) AS Apr, "
			. "SUM(IF(MONTH(home_inactive_date) = 5, 1, 0)) AS May, "
			. "SUM(IF(MONTH(home_inactive_date) = 6, 1, 0)) AS Jun, "
			. "SUM(IF(MONTH(home_inactive_date) = 7, 1, 0)) AS Jul, "
			. "SUM(IF(MONTH(home_inactive_date) = 8, 1, 0)) AS Aug, "
			. "SUM(IF(MONTH(home_inactive_date) = 9, 1, 0)) AS Sep, "
			. "SUM(IF(MONTH(home_inactive_date) = 10, 1, 0)) AS Oct, "
			. "SUM(IF(MONTH(home_inactive_date) = 11, 1, 0)) AS Nov, "
			. "SUM(IF(MONTH(home_inactive_date) = 12, 1, 0)) AS `Dec` "
			. "FROM homes "
			. "WHERE home_inactive_date IS NOT NULL"
			. " AND YEAR(home_inactive_date) = " . $y
			. " AND home_inactive_date >= '" . $begDate . "'" 
			. " AND home_inactive_date < '" . $endDate . "'";
		if ($cam > 0) 	$sql .= " AND home_cam = " . $cam;
		if ($ca > 0)	$sql .= " AND home_ca = " . $ca;
		
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
		$err = "Count of homes added and dropped failed:<br>"
			.	"Error: " . mysqli_error($conn) . '<br>SQL: ' . $sql;
			mysqli_close($conn);
			return array();
		}
		while($row = mysqli_fetch_assoc($qry)) {
			// Load total of changes.
			$total = 0;
			for ($m = 1; $m < 13; $m++) {
				$t = mktime(0, 0, 0, $m, 10);
				$idx = date('M', $t);
				$row[$idx] = intval($row[$idx]);
				if ($row['Action'] == "Dropped") {
					$row[$idx] = $row[$idx] * -1;
				}
				$total = $total + $row[$idx];
			}
			$row['Total'] = $total;
			$prtAry[] = $row;
		} // end of read while.
		
		mysqli_free_result($qry);
		
		// create total line.
		$total = 0;
		$ary = array();
		$ary['Year'] = $y;
		$ary['Type'] = "Homes";
		$ary['Action'] = "Net";

		$total = 0;
		for ($m = 1; $m < 13; $m++) {
			$t = mktime(0, 0, 0, $m, 15, $y);
			$idx = date('M', $t);
			$ary[$idx] = $prtAry[$offset + 0][$idx] + $prtAry[$offset + 1][$idx];
			$total = $total + $ary[$idx];
			
			if ($prtAry[$offset + 0]['Year'] == $begYear && $m < $begMon) {
				$prtAry[$offset + 0][$idx] = "--";
				$prtAry[$offset + 1][$idx] = "--";
				$ary[$idx] = "--";
			} elseif ($prtAry[$offset + 0]['Year'] == $endYear && $m > $endMon) {
				$ary[$idx] = "--";
				$prtAry[$offset + 0][$idx] = "--";
				$prtAry[$offset + 1][$idx] = "--";
			}
					
		}
		$ary['Total'] = $total;			
		$prtAry[] = $ary;
		$offset = $offset + 3;
	} // end of year loop
	
	mysqli_close($conn);
	return $prtAry;
	
} // end of Active Homes

function ActivityRate($yr=0)
{
	global $cam, $ca, $begDate, $thruDate, $endDate, $err;
	
/*
	Designed to be added to the Stats array.
	Shows total active associations and homes by month, plus ALL associations and homes as Total.
	Pct is percent of total that is active on last day reported. 
	System Average is that overall pct of active on last day reported.
*/

	if ($yr > 0) {
		$begYear = $yr;
		$endYear = $yr;
	} else {
		$begYear = date("Y", strtotime($begDate));
		$endYear = date("Y", strtotime($thruDate));
	}
	$begMon	 = date("n", strtotime($begDate));
	$endMon	 = date("n", strtotime($thruDate));
	$endShort = str_replace("-", "", $endDate);
	$begShort = str_replace("-", "", $begDate);
	
	$prtAry = array();
	$conn = ConnectDB();
	// this loop sets the year.  Goes from latest to oldest.
	for ($y = $endYear; $y >= $begYear; $y--) {
		
		$cam_active_cas = 0;
		$cam_total_cas = 0;
		$cam_active_homes = 0;
		$cam_total_homes = 0;
		
		$sys_active_clients = 0;
		$sys_active_cas = 0;
		$sys_total_cas = 0;
		$sys_active_homes = 0;
		$sys_total_homes = 0;
		$sys_resales = 0;
		$sys_active_clients = 0;
		
		$endDt1 = strtotime($endDate);
		$endDt2 = strtotime(($y + 1) . "-01-01");
		
		if ($endDt1 < $endDt2) $firstNextYear = str_replace("-", "", date('Y-m-d', $endDt1));
		else $firstNextYear = str_replace("-", "", date('Y-m-d', $endDt2));
		 
		// Get the system totals and store them.
		// System Total CAs
		$sql = 	"SELECT COUNT(*) FROM ca1 "
			.	"WHERE ca_date_added IS NOT NULL"
			.	" AND ca_date_added < " . $firstNextYear;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Error retrieving system total associations:<br>"
				.	"Error: " . mysqli_error($conn) . '<br>SQL: ' . $sqls;
			mysqli_close($conn);
			return array();
		}
		$row = mysqli_fetch_row($qry);
		$sys_total_cas = $row[0];
		mysqli_free_result($qry);
		
		// System Active CAs
		$sql = 	"SELECT COUNT(*) FROM ca1 "
			.	"WHERE ca_date_added IS NOT NULL"
			.	" AND ca_date_added < " . $firstNextYear
			.	" AND (ca_date_inactive IS NULL OR ca_date_inactive >= " . $firstNextYear . ")";
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Error retrieving system active associations:<br>"
				.	"Error: " . mysqli_error($conn) . '<br>SQL: ' . $sqls;
			mysqli_close($conn);
			return array();
		}
		$row = mysqli_fetch_row($qry);
		$sys_active_cas = $row[0];
		mysqli_free_result($qry);
		
		// System Total Homes
		$sql = "SELECT COUNT(*) FROM homes "
			.	"WHERE home_date_added IS NOT NULL"
			.	" AND home_date_added < " . $firstNextYear;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Error retrieving system total homes:<br>"
				.	"Error: " . mysqli_error($conn) . '<br>SQL: ' . $sqls;
			mysqli_close($conn);
			return array();
		}
		$row = mysqli_fetch_row($qry);
		$sys_total_homes = $row[0];
		mysqli_free_result($qry);
				
		// System Active homes
		$sql = "SELECT COUNT(*) FROM homes "
			.	"WHERE home_date_added IS NOT NULL"
			.	" AND home_date_added < " . $firstNextYear
			.	" AND (home_inactive_date IS NULL OR home_inactive_date >= " . $firstNextYear . ")";
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Error retrieving system active homes:<br>"
				.	"Error: " . mysqli_error($conn) . '<br>SQL: ' . $sqls;
			mysqli_close($conn);
			return array();
		}
		$row = mysqli_fetch_row($qry);
		$sys_active_homes = $row[0];
		mysqli_free_result($qry);
				
		// System Resales
		$sql = "SELECT COUNT(DISTINCT ord_home), COUNT(DISTINCT ord_cam) FROM orders "
			.	"WHERE ord_delivered_time IS NOT NULL"
			.	" AND YEAR(ord_delivered_time) = " . $y 
			.	" AND ord_delivered_time >= " . $begShort
			.	" AND ord_delivered_time < " . $firstNextYear
			.	' AND ord_status = "Delivered"';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Error retrieving system resales:<br>"
				.	"Error: " . mysqli_error($conn) . '<br>SQL: ' . $sqls;
			mysqli_close($conn);
			return array();
		}
		$row = mysqli_fetch_row($qry);
		$sys_resales = $row[0];
		$sys_active_clients = $row[1];
		mysqli_free_result($qry);
		
//echo "resales=" . $sys_resales . "cams=" . $sys_active_clients	. '<br>';

		// CAM total CAs
		$sql = 	"SELECT COUNT(*) FROM ca1 "
			.	"WHERE ca_date_added IS NOT NULL"
			.	" AND ca_date_added < " . $firstNextYear;
		if ($cam > 0) 	$sql .= " AND ca_cam = " . $cam;
		if ($ca > 0)	$sql .= " AND ca_id = " . $ca;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Error retrieving client total associations:<br>"
				.	"Error: " . mysqli_error($conn) . '<br>SQL: ' . $sqls;
			mysqli_close($conn);
			return array();
		}
		$row = mysqli_fetch_row($qry);
		$cam_total_cas = $row[0];
		mysqli_free_result($qry);
		
		// CAM active CAs
		$sql = 	"SELECT COUNT(*) FROM ca1 "
			.	"WHERE ca_date_added IS NOT NULL"
			.	" AND ca_date_added < " . $firstNextYear
			. 	" AND (ISNULL(ca_date_inactive) OR ca_date_inactive >= " . $firstNextYear .")";		
		if ($cam > 0) 	$sql .= " AND ca_cam = " . $cam;
		if ($ca > 0)	$sql .= " AND ca_id = " . $ca;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Error retrieving client total associations:<br>"
				.	"Error: " . mysqli_error($conn) . '<br>SQL: ' . $sqls;
			mysqli_close($conn);
			return array();
		}
		$row = mysqli_fetch_row($qry);
		$cam_active_cas = $row[0];
		mysqli_free_result($qry);
		
		// CAM total homes
		$sql = "SELECT COUNT(*) FROM homes "
			.	"WHERE home_date_added IS NOT NULL"
			.	" AND home_date_added < " . $firstNextYear;
		if ($cam > 0) 	$sql .= " AND home_cam = " . $cam;
		if ($ca > 0)	$sql .= " AND home_ca = " . $ca;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Error retrieving client total homes:<br>"
				.	"Error: " . mysqli_error($conn) . '<br>SQL: ' . $sqls;
			mysqli_close($conn);
			return array();
		}
		$row = mysqli_fetch_row($qry);
		$cam_total_homes = $row[0];
		mysqli_free_result($qry);
				
		// CAM active homes
		$sql = "SELECT COUNT(*) FROM homes "
			.	"WHERE home_date_added IS NOT NULL"
			.	" AND home_date_added < " . $firstNextYear
			. 	" AND (ISNULL(home_inactive_date) OR home_inactive_date >= " . $firstNextYear .")";		
		if ($cam > 0) 	$sql .= " AND home_cam = " . $cam;
		if ($ca > 0)	$sql .= " AND home_ca = " . $ca;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Error retrieving client total homes:<br>"
				.	"Error: " . mysqli_error($conn) . '<br>SQL: ' . $sqls;
			mysqli_close($conn);
			return array();
		}
		$row = mysqli_fetch_row($qry);
		$cam_active_homes = $row[0];
		mysqli_free_result($qry);
				
		
		// Get the CAM active associations and homes by month.
		// Client Active Associations
		$sql = 'SELECT ' . $y . ' AS `Year`, "Activity Rate" as `Group Heading`, "Active Assns" AS `Item Name`, ';
		for ($x=2; $x<14; $x++) {
			if ($x == 13) $m = "01";
			else $m = str_pad($x, 2, "0", STR_PAD_LEFT);
			$f = date('M', strtotime('2013-' . ($m - 1) . '-15'));
			$sql .= "SUM(IF(DATE(ca_date_added) < " . $y . $m 
				. "01 AND (ISNULL(ca_date_inactive) OR ca_date_inactive >= "
				. $y . $m . "01), 1, 0)) AS `" . $f . "`, ";
		}
		$sql = substr($sql, 0, strlen($sql) - 2);  // removes last ", "
		$sql .= " FROM ca1 "
			. "WHERE ca_date_added IS NOT NULL";
		if ($cam > 0) 	$sql .= " AND ca_cam = " . $cam;
		if ($ca > 0)	$sql .= " AND ca_id = " . $ca;
		
		$sql .= " UNION ";
		
		// Client Active Homes.
		$sql .= 'SELECT ' . $y . ' AS `Year`, "Activity Rate" as `Group Heading`, "Active Homes" AS `Item Name`, ';
		for ($x=2; $x<14; $x++) {
			if ($x == 13) $m = "01";
			else $m = str_pad($x, 2, "0", STR_PAD_LEFT);
			$f = date('M', strtotime('2013-' . ($m - 1) . '-15'));
			$sql .= "SUM(IF(DATE(home_date_added) < " . $y . $m 
				. "01 AND (ISNULL(home_inactive_date) OR home_inactive_date >= "
				. $y . $m . "01), 1, 0)) AS `" . $f . "`, ";
		}
		$sql = substr($sql, 0, strlen($sql) - 2); 	// removes last ", "
		$sql .= " FROM homes "
			. "WHERE home_date_added IS NOT NULL";
		if ($cam > 0) 	$sql .= " AND home_cam = " . $cam;
		if ($ca > 0)	$sql .= " AND home_ca = " . $ca;

		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
		$err = "Count of homes and associations failed:<br>"
			.	"Error: " . mysqli_error($conn) . '<br>SQL: ' . $sql;
			mysqli_close($conn);
			return array();
		}
		
		while($row = mysqli_fetch_assoc($qry)) {
			// Compute the percentage active
			if ($row['Item Name'] == "Active Assns") {
				$total = $cam_total_cas;
				$active = $cam_active_cas;				
			} else {
				$total = $cam_total_homes;
				$active = $cam_active_homes;
			}
			
			$row['Total'] = $total;
			if ($total == 0) {
				$row['Pct'] = 0;
			} else {
				$row['Pct'] = $active / $total * 100;
			}
			
			// Compute the system percentage.
			if ($row['Item Name'] == "Active Assns") {
				$total = $sys_total_cas;
				$active = $sys_active_cas;
			} else {
				$total = $sys_total_homes;
				$active = $sys_active_homes;
			}
			if ($total == 0) {
				$row['System Average'] = 0;
			} else {
				$row['System Average'] = $active / $total * 100;
			}
			
			for ($x=1;$x<13;$x++) {
				$dtstr = $y . "-" . str_pad($x, 2, "0", STR_PAD_LEFT) . "-01";
				$dt = date('Y-m-d', strtotime($dtstr));
				if ($dt < $begDate || $dt >= $endDate) {
					$m = date('M', strtotime($dt));
					$row[$m] = "--";
				}
			}
			
			$prtAry[] = $row;
			
		} // end of read while.
		mysqli_free_result($qry);
		
		// Now get resales and activity rate rows.
		// Activity rate is based upon the number of unique homes with an order divided by the total homes times 12.
		// First, create the array with zero values for the resales.
		$ary = array('Year'=>$y, 'Group Heading'=>"Activity Rate",'Item Name'=>"Resales");
		for ($x=1; $x<13; $x++) {
			$m = str_pad($x, 2, "0", STR_PAD_LEFT);
			$f = date('M', strtotime('2013-' . $m . '-15'));
			$ary[$f] = "--";
		}
		$ary['Total'] = 0;
		$ary['Avg'] = 0;
		$ary['System Average'] = 0;
		
		// Get the Client monthly resale count.  Can't figure out how to do as crosstab, so get as 
		//  individual records and read into array.
		$sql =	"SELECT SUBSTR(MONTHNAME(ord_delivered_time), 1, 3) as Mon, "
			.	"COUNT(DISTINCT ord_home) as Num "
			.	"FROM orders "
			.	"WHERE ord_delivered_time IS NOT NULL"
			.	" AND YEAR(ord_delivered_time) = " . $y
			.	" AND ord_delivered_time >= " . $begShort
			.	" AND ord_delivered_time < " . $firstNextYear
			.	' AND ord_status = "Delivered"';
		if ($cam > 0) 	$sql .= " AND ord_cam = " . $cam;
		if ($ca > 0)	$sql .= " AND ord_ca = " . $ca;
		$sql .= " GROUP BY SUBSTR(MONTHNAME(ord_delivered_time), 1, 3) "
			.	"ORDER BY SUBSTR(MONTHNAME(ord_delivered_time), 1, 3)";
//			.	"ORDER BY MONTH(ord_delivered_time)";
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Error retrieving client resales by month:<br>"
				.	"Error: " . mysqli_error($conn) . '<br>SQL: ' . $sqls;
				mysqli_close($conn);
				return array();
		} else {
			// load the monthly numbers for the CAM.
			$monthscount = 0;
			$dtb = strtotime($begDate);
			$dte = strtotime($endDate);
			
			while($row = mysqli_fetch_row($qry)) {
				$dtstr = $row[0] . "1, " . $y;
				$dt = strtotime($dtstr);
				if ($dt >= $dtb && $dt < $dte)  {
					$ary[$row[0]] = $row[1];
					$ary['Total'] = $ary['Total'] + $row[1];
					$monthscount++;
				} else {
					$ary[$row[0]] = "--"; 	
				}
			}
		}
		mysqli_free_result($qry);
		
		// Compute the client & system average resales for entire period.
		if ($monthscount == 0) {
			$ary['Avg'] = 0;
			$ary['System Average'] = 0;
		} else {
			$ary['Avg'] = $ary['Total'] / $monthscount;
			if ($sys_active_clients == 0) $ary['System Average'] = 0;
			else $ary['System Average'] = $sys_resales / $monthscount / $sys_active_clients;
		}
		$prtAry[] = $ary;
		// save the array element so it can be referenced.
		$idx = count($prtAry) - 1;
		
		// FINALLY, compute the annualized activity rate.  (Resales / Active Homes * 12)
		// Create the array with zero values for the rates.
		// $prtAry[$yearkey][Total] has the total resales.
		
		$ary = array('Year'=>$y, 'Group Heading'=>"Activity Rate", 'Item Name'=>"Annualized Rate");
		for ($x=1; $x<13; $x++) {
			$m = str_pad($x, 2, "0", STR_PAD_LEFT);
			$f = date('M', strtotime($y . '-' . $m . '-15'));
			
			if ($prtAry[$idx-1][$f] == "--" || $prtAry[$idx-1][$f] == 0) $ary[$f] = "--";
			elseif ($prtAry[$idx][$f] == "--") $ary[$f] = "--";
			else $ary[$f] = $prtAry[$idx][$f] / $prtAry[$idx-1][$f] * 12 * 100;
		}
		$ary['Total'] = '';		// nothing to total
		
		if ($prtAry[$idx-1]['Total'] == 0 || $cam_active_homes == 0 || $monthscount == 0) $ary['Avg'] = 0;
		else $ary['Avg'] = $prtAry[$idx]['Total'] / $cam_active_homes * 12 / $monthscount * 100;
		
		if ($sys_active_homes == 0 || $monthscount == 0)	$ary['System Average'] = 0;
		else $ary['System Average'] = $sys_resales / $sys_active_homes * 12 / $monthscount * 100;
		
		$prtAry[] = $ary;
		
	} // end of year loop
	
	mysqli_close($conn);
	return $prtAry;
	
} // end of Activity Rate

function ADIRevenue()
{
	global $cam, $ca, $begDate, $thruDate, $endDate, $err;
	
	$begYear = date("Y", strtotime($begDate));
	$endYear = date("Y", strtotime($thruDate));
	$begMon	 = date("n", strtotime($begDate));
	$endMon	 = date("n", strtotime($thruDate));
	$endShort = str_replace("-", "", $endDate);
	$begShort = str_replace("-", "", $begDate);
	
	$prtAry = array();
	
	$gtt = array('Year'=>'', 'Client'=>'Our Net', 'Description'=>'Our Net', 'Jan'=>0, 'Feb'=>0, 'Mar'=>0, 'Apr'=>0,
		'May'=>0, 'Jun'=>0, 'Jul'=>0, 'Aug'=>0, 'Sep'=>0, 'Oct'=>0, 'Nov'=>0, 'Dec'=>0, 'Total'=>0);
		
	$flg = "Revenue";
	
	$conn = ConnectDB();
	// this loop sets the year.  Goes from latest to oldest.
	for ($y = $endYear; $y >= $begYear; $y--) {
		// This loop gets the different data for year $y.
		$fld = "ord_share_us";
		$tle = "Revenue";
		$gt = array('Year'=>$y, 'Client'=>'Total', 'Description'=>'Total', 'Jan'=>0, 'Feb'=>0, 'Mar'=>0, 
		'Apr'=>0, 'May'=>0, 'Jun'=>0, 'Jul'=>0, 'Aug'=>0, 'Sep'=>0, 'Oct'=>0, 'Nov'=>0, 'Dec'=>0, 'Total'=>0);
	
		
		$sql = 'SELECT ' . $y . ' AS `Year`, cam_code AS `Client`, "' . $tle . '" as `Description`, ' 
			. "SUM(IF(MONTH(ord_billed_time) = 1, " . $fld . ", 0)) AS Jan, "
			. "SUM(IF(MONTH(ord_billed_time) = 2, " . $fld . ", 0)) AS Feb, "
			. "SUM(IF(MONTH(ord_billed_time) = 3, " . $fld . ", 0)) AS Mar, "
			. "SUM(IF(MONTH(ord_billed_time) = 4, " . $fld . ", 0)) AS Apr, "
			. "SUM(IF(MONTH(ord_billed_time) = 5, " . $fld . ", 0)) AS May, "
			. "SUM(IF(MONTH(ord_billed_time) = 6, " . $fld . ", 0)) AS Jun, "
			. "SUM(IF(MONTH(ord_billed_time) = 7, " . $fld . ", 0)) AS Jul, "
			. "SUM(IF(MONTH(ord_billed_time) = 8, " . $fld . ", 0)) AS Aug, "
			. "SUM(IF(MONTH(ord_billed_time) = 9, " . $fld . ", 0)) AS Sep, "
			. "SUM(IF(MONTH(ord_billed_time) = 10, " . $fld . ", 0)) AS Oct, "
			. "SUM(IF(MONTH(ord_billed_time) = 11, " . $fld . ", 0)) AS Nov, "
			. "SUM(IF(MONTH(ord_billed_time) = 12, " . $fld . ", 0)) AS `Dec`, "
			. "0 AS `Total` "
			. "FROM cam "
			. "LEFT OUTER JOIN orders ON cam_id = ord_cam "
			. "WHERE cam_orders_beg IS NOT NULL"
			. " AND YEAR(cam_orders_beg) <= " . $y
			. " AND (cam_orders_end IS NULL OR YEAR(cam_orders_end) >= " . $y . ")"
			. " AND ord_billed_time IS NOT NULL"
			. " AND " . $fld . " IS NOT NULL"
			. " AND YEAR(ord_billed_time) = " . $y;
			
		if ($ca > 0)		$sql .= " AND ord_ca = " . $ca;
		elseif ($cam > 0) 	$sql .= " AND ord_cam = " . $cam;
		else				$sql .= " AND NOT ord_cam = 999";
		$sql .= ' GROUP BY cam_code';
		
		$fld = "trans_amount";
		$sql .= " UNION "
			.	'SELECT ' . $y . ' AS `Year`, cam_code AS `Client`, "Adjustments" AS `Description`, '
			. "SUM(IF(MONTH(trans_billed_date) = 1, " . $fld . ", 0)) AS Jan, "
			. "SUM(IF(MONTH(trans_billed_date) = 2, " . $fld . ", 0)) AS Feb, "
			. "SUM(IF(MONTH(trans_billed_date) = 3, " . $fld . ", 0)) AS Mar, "
			. "SUM(IF(MONTH(trans_billed_date) = 4, " . $fld . ", 0)) AS Apr, "
			. "SUM(IF(MONTH(trans_billed_date) = 5, " . $fld . ", 0)) AS May, "
			. "SUM(IF(MONTH(trans_billed_date) = 6, " . $fld . ", 0)) AS Jun, "
			. "SUM(IF(MONTH(trans_billed_date) = 7, " . $fld . ", 0)) AS Jul, "
			. "SUM(IF(MONTH(trans_billed_date) = 8, " . $fld . ", 0)) AS Aug, "
			. "SUM(IF(MONTH(trans_billed_date) = 9, " . $fld . ", 0)) AS Sep, "
			. "SUM(IF(MONTH(trans_billed_date) = 10, " . $fld . ", 0)) AS Oct, "
			. "SUM(IF(MONTH(trans_billed_date) = 11, " . $fld . ", 0)) AS Nov, "
			. "SUM(IF(MONTH(trans_billed_date) = 12, " . $fld . ", 0)) AS `Dec`, "
			. "0 AS `Total`"
			. "FROM cam "
			. "LEFT OUTER JOIN transactions ON cam_id = trans_cam "
			. "WHERE cam_orders_beg IS NOT NULL"
			. " AND YEAR(cam_orders_beg) <= " . $y
			. " AND (cam_orders_end IS NULL OR YEAR(cam_orders_end) >= " . $y . ")"
			. " AND trans_billed_date IS NOT NULL"
			. " AND " . $fld . " IS NOT NULL"
			. " AND YEAR(trans_billed_date) = " . $y
			. ' AND NOT trans_desc = "Payment by us to Client."'
			. ' AND NOT trans_desc = "Payment received from Client."'
			. ' AND NOT trans_desc LIKE "%billed this period%"';
			
		if ($ca > 0)		$sql .= " AND trans_ca = " . $ca;
		elseif ($cam > 0) 	$sql .= " AND trans_cam = " . $cam;
		else				$sql .= " AND NOT trans_cam = 999";
		
		$sql .= " GROUP BY cam_code";
			
		$qry = mysqli_query($conn, $sql);
		
		if (!$qry) {
			$err = "Query for cam_share and transactions for year " . $y . " failed:<br>&nbsp;&nbsp;"
				.	mysqli_error($conn) . '<br>SQL was: ' . $sql;
			mysqli_close($conn);
			return array();	
			
		} elseif (mysqli_num_rows($qry) == 0) {
			// no data to add
			mysqli_free_result($qry);
			mysqli_close($conn);
			$err = "No Records: SQL was:<br>" . $sql;
			return array();
			
		} else { 
			
			while ($row = mysqli_fetch_assoc($qry)) {
				
				// Test for change in data type.
				if ($flg != $row['Description']) {
					// dash out the gt line.
					for($x = 1; $x < 13; $x++) {
						$dte = $y . "-" . str_pad($x, 2, "0",STR_PAD_LEFT) . "-01";
						$ele = date('M', strtotime($dte));
						$tst = strtotime($dte);
						if ($tst < strtotime($begDate) || $tst > strtotime($thruDate)) {
							$gt[$ele] = "--";
						}
					}
					// add the gt line.
					$prtAry[] = $gt;
					// reset the flag.
					$flg = $row['Description'];
					// zero the gt array to begin the new group
					$gt = array('Year'=>$y, 'Client'=>'Total', 'Description'=>'Total', 'Jan'=>0, 'Feb'=>0, 
						'Mar'=>0, 'Apr'=>0, 'May'=>0, 'Jun'=>0, 'Jul'=>0, 'Aug'=>0, 'Sep'=>0, 'Oct'=>0, 'Nov'=>0, 
						'Dec'=>0, 'Total'=>0);
				}
				
				// Add to totals and replace zeros with dashes for out of range items.
				for($x = 1; $x < 13; $x++) {
					$dte = $y . "-" . str_pad($x, 2, "0",STR_PAD_LEFT) . "-01";
					$ele = date('M', strtotime($dte));
					$tst = strtotime($dte);
					
					if (strlen($row[$ele]) == 0) $row[$ele] = 0;
					
					if ($tst < strtotime($begDate) || $tst > strtotime($thruDate)) {
						$row[$ele] = "--";
					} else {
						// updated the totals					
						$eleamt 		= $row[$ele];
						if (!is_numeric($eleamt)) $eleamt = 0;
						if (!is_numeric($gt[$ele])) $gt[$ele] = 0;
						if (!is_numeric($gtt[$ele])) $gtt[$ele] = 0;
						$row['Total'] 	= $row['Total'] + $eleamt;
						$gt[$ele] 		= $gt[$ele] + $eleamt;
						$gt['Total'] 	= $gt['Total'] + $eleamt;
						$gtt[$ele] 		= $gtt[$ele] + $eleamt;
						$gtt['Total'] 	= $gtt['Total'] + $eleamt;
					}
				}
				
				// add this row to main array				
				$prtAry[] = $row;
			} // end of fetch while
			
			// Add the final total row and the grand total row
			for($x = 1; $x < 13; $x++) {
				$dte = $y . "-" . str_pad($x, 2, "0",STR_PAD_LEFT) . "-01";
				$ele = date('M', strtotime($dte));
				$tst = strtotime($dte);
				if ($tst < strtotime($begDate) || $tst > strtotime($thruDate)) {
					$gt[$ele] = "--";
					$gtt[$ele] = "--";
				}
			}
			$prtAry[] = $gt;
			$prtAry[] = $gtt;
			
		} // end of good query

		mysqli_free_result($qry);
		if ($begYear == $endYear) break;
	} // end of year for
	
	mysqli_close($conn);
	return $prtAry;
	
} // end of ADIRevenue


function Adjustments()
{
	global $cam, $ca, $begDate, $thruDate, $endDate, $err, $combdate;
	
	// get total active associations.
	if (isset($combdate) && $combdate > '') {
		$combined = true;
		// combdate will be 'mmyyyy' format.
		if (!is_numeric($combdate)) {
			$err = "Invalid month and year: " . $combdate . ".";
			return array();
		}
		$m = substr($combdate, 0, 2);
		$y = substr($combdate, 2);
		$start = date('Y-m-d', strtotime($y . "-" . $m . "-01"));
		$end = date('Y-m-d', strtotime($start . " + 1 month"));
		$begYear = $y;
		$endYear = $y;
		$endShort = str_replace("-", "", $end);
		$begShort = str_replace("-", "", $start);
		
	} else {
		// it is a normal date range query.
		$combined = false;
		$begYear = date("Y", strtotime($begDate));
		$endYear = date("Y", strtotime($thruDate));
		$endShort = str_replace("-", "", $endDate);
		$begShort = str_replace("-", "", $begDate);
	}
	
// echo 'Date Range: ' . $begShort . " - " . $endShort;
	
	$prtAry = array();
	$conn = ConnectDB();
	
	// this loop sets the year.  Goes from latest to oldest.
	for ($y = $endYear; $y >= $begYear; $y--) {
		$sql =	"SELECT " . $y . " AS `Year`, cam_code AS `Client`, DATE(trans_time) AS `Date`,"
			.	" trans_desc AS `Description`, trans_reference AS `Reference`,"
			.	" trans_billed_date AS `Billed`, trans_amount AS `Amount` "
			.	"FROM transactions "
			.	"INNER JOIN cam ON trans_cam = cam_id "
			.	'WHERE NOT trans_desc = "Payment by us to Client."'
			.	' AND NOT trans_desc = "Payment received from Client."'
			.	' AND NOT trans_desc LIKE "%net of orders billed%"';
			
		if ($combined) {
			$sql .=	' AND trans_billed_date IS NOT NULL'
				.	' AND YEAR(trans_billed_date) = ' . $y
				.	' AND trans_billed_date >= ' . $begShort
				.	' AND trans_billed_date < ' . $endShort;
		} else {
			$sql .= ' AND trans_time IS NOT NULL'
				.	' AND YEAR(trans_time) = ' . $y
				.	' AND trans_time >= ' . $begShort
				.	' AND trans_time < ' . $endShort
				.	' AND NOT trans_desc LIKE "%net of orders cancelled%"';
		}
			
		if ($cam > 0) 	$sql .= " AND trans_cam = " . $cam;
		if ($ca > 0)	$sql .= " AND trans_ca = " . $ca;
		
		$sql .= " ORDER BY trans_cam, trans_time, trans_desc";

		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed retrieving transactions:<br>" . mysqli_error($conn) . '<br>SQL was: ' . $sql;
			mysqli_close($conn);
			return array();
			
		} else {
			while($row = mysqli_fetch_assoc($qry)) {
				$prtAry[] = $row;
			} // end of read while
		} // end of good query
		mysqli_free_result($qry);
	} // end of year loop
	
	mysqli_close($conn);
	return($prtAry);
} // end of Adjustments

function DailyStats()
{
/*
	Get Entered, Delivered & Cancelled for each day of month.
	begDate will be used to determine what month, and set to first.
	endDate will be calculated to last day of that month.
*/

	global $cam, $ca, $begDate, $err;
	
	$prtAry = array();
	$conn = ConnectDB();
	
	$begYear = date("Y", strtotime($begDate));
	$begMon	 = date("n", strtotime($begDate));
	$begDay	 = 1;
	$begDate = date('Y-m-d', strtotime($begYear . "-" . $begMon . "-01"));
	$endDate = date('Y-m-d', strtotime($begDate . " + 1 month"));
	if ($endDate > date('Y-m-d', time())) $endDate = date('Y-m-d', time());
	$thruDate= date('Y-m-d', strtotime($endDate . " - 1 day"));
	$thruDay = date('d', strtotime($thruDate));
	
	$endShort = str_replace("-", "", $endDate);
	$begShort = str_replace("-", "", $begDate);
	
	
	// This loop gets the different data for day.
	for ($x=1; $x<8; $x++) {
		$tle = "";
		$fld = "";
		$whr = "";
		switch ($x) {
			case 1:
				$tle = "Disclosure";
				$whr = ' AND ord_report_type = "Disclosure"';
				break;
			case 2:
				$tle = "Escrow";
				$whr = ' AND ord_report_type = "Escrow"';
				break;
			case 3:
				$tle = "Lender";
				$whr = ' AND ord_report_type = "Lender"';
				break;
			case 4:
				$tle = "Other";
				$whr =	' AND NOT ord_report_type = "Disclosure"'
					.	' AND NOT ord_report_type = "Escrow" '
					.	' AND NOT ord_report_type = "Lender"';
				break;
			case 5:
				$tle = "Total";
				break;
			case 6:
				$tle = "Bank Form";
				$whr = ' AND ord_lender_id > 0';
				break;
			case 7:
				$tle = "Rush";
				$whr = ' AND ord_rush = "Y"';
				break;
		}
		
		$ary = array();
		$rowTotal = 0;
		
		$sql =	'SELECT DAY(ord_entered_time) AS `DOM`, '
			.	'COUNT(ord_id) AS `num` '
			.	'FROM orders '
			.	'WHERE ord_entered_time IS NOT NULL'
			.	' AND ord_entered_time >= ' . $begShort
			.	' AND ord_entered_time < ' . $endShort;
		if ($cam > 0) 	$sql .= " AND ord_cam = " . $cam;
		if ($ca > 0)	$sql .= " AND ord_ca = " . $ca;
		$sql .= $whr;
		$sql .=	' GROUP BY DAY(ord_entered_time)'; 
		
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Query for " . $tle . " orders for month of " . $begMon . " failed:<br>&nbsp;&nbsp;"
				.	mysqli_error($conn) . '<br>SQL was: ' . $sql;
			mysqli_close($conn);
			return array("query failed");	
			
		} elseif (mysqli_num_rows($qry) == 0) {
			// no data.  Create array entries manually
			for ($d = 1; $d <= $thruDay; $d++) {
				$ary[$d] = '-';
			}
			mysqli_free_result($qry);
			
		} else {
			$d = 1;
			while($row = mysqli_fetch_assoc($qry)) {
				extract($row);
				while($d < $DOM) {
					$ary[$d] = "-";
					$d++;
				}
				$ary[$DOM] = $num;
				$rowTotal = $rowTotal + $num;
				$maxDay = $DOM;
				$d = $DOM + 1;
			}
			mysqli_free_result($qry);
			
			if ($maxDay == $thruDay) {
				// do nothing
			} else {
				$maxDay++;
				while ($maxDay <= $thruDay) {
					$ary[$maxDay] = "-";
					$maxDay++;
				}
			}
		}
		$ary['Total'] = $rowTotal;
		$prtAry[$tle] = $ary;
	
	} // end of for x
	
	mysqli_close($conn);
	return($prtAry);
	
} // end of Daily Stats

function Discounts()
{
	global $cam, $ca, $begDate, $thruDate, $endDate, $err, $combdate;
	
	// get total active associations.
	if (isset($combdate) && $combdate > '') {
		// combdate will be 'mmyyyy' format.
		if (!is_numeric($combdate)) {
			$err = "Invalid month and year: " . $combdate . ".";
			return array();
		}
		$m = substr($combdate, 0, 2);
		$y = substr($combdate, 2);
		$start = date('Y-m-d', strtotime($y . "-" . $m . "-01"));
		$end = date('Y-m-d', strtotime($start . " + 1 month"));
		$begYear = $y;
		$endYear = $y;
		$endShort = str_replace("-", "", $end);
		$begShort = str_replace("-", "", $start);
		
	} else {
		// it is a normal date range query.
		$begYear = date("Y", strtotime($begDate));
		$endYear = date("Y", strtotime($thruDate));
		$endShort = str_replace("-", "", $endDate);
		$begShort = str_replace("-", "", $begDate);
	}
	
// echo 'Date Range: ' . $begShort . " - " . $endShort;
	
	$prtAry = array();
	$conn = ConnectDB();
	
	// this loop sets the year.  Goes from latest to oldest.
	for ($y = $endYear; $y >= $begYear; $y--) {
		$sql = "SELECT " . $y . " AS `Year`, discounts.*, cam_code, cam_alias,"
			.	" ord_report_type, ord_payment_method "
			.	"FROM discounts "
			.	"LEFT JOIN cam ON dis_cam = cam_id "
			.	"LEFT JOIN orders ON dis_ord = ord_id "
			.	"WHERE dis_time IS NOT NULL"
			.	" AND YEAR(dis_time) = " . $y
			.	" AND dis_time >= " . $begShort
			.	" AND dis_time < " . $endShort;
		if ($cam > 0) 	$sql .= " AND dis_cam = " . $cam;
		if ($ca > 0)	$sql .= " AND dis_ca = " . $ca;
		$sql .= " ORDER BY cam_code, dis_order_num, dis_time";
	
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Query for Discounts failed:<br>Error: "
				.	mysqli_error($conn) . '<br>SQL was: ' . $sql;
			mysqli_close($conn);
			return array();	
			
		} elseif (mysqli_num_rows($qry) == 0) {
			// there is nothing to add to the array.	
			
		} else {
			while($row = mysqli_fetch_assoc($qry)) {
				extract($row);
				$a = array();
				$a["Year"]			= $Year;
				$a["Client"] 		= $cam_code;
				$a["ord_id"]		= $dis_ord;
				$a["Order Number"]	= $dis_order_num;
				$a["Report Type"]	= $ord_report_type;
				
				if ($ord_payment_method == "(No Charge)") $a["No Cge"] = "Y";
				else $a["No Cge"] = "N";
				
				$a["Date Done"]		= date("m/d/y", strtotime($dis_time));
				$a["Reason"]		= $dis_reason;
				$a["Report Fees"]	= $dis_report;
				$a["Bank Form"]		= $dis_lender;
				$a["Inspection"]	= $dis_inspection;
				$a["Rush Fees"]		= $dis_rush;
				$a["Pmt Method"]	= $dis_payment;
				$a["Printing"]		= $dis_printing;
				$a["Handling"]		= $dis_handling;
				$a["Shipping"]		= $dis_shipping;
				$a["Tax"]			= ($dis_tax_state + $dis_tax_county + $dis_tax_local + $dis_tax_fed);
				$a["Total"]			= $dis_total;
				$a["Client Share"]	= $dis_share_cam;
				$a["ADI Share"]		= $dis_share_us;
				
				$prtAry[] = $a;
							
			} // end of read while
			mysqli_free_result($qry);
		} // end of good main query.
	} // end of for year
	mysqli_close($conn);
	return $prtAry;
} // end of Discounts

// Generate Average Processing Times report.
function ProcessingTimes()
{
	global $cam, $ca, $begDate, $thruDate, $endDate, $err;
	
	// for this report, $thruDate determines the range.
	$prtAry = array();
	
	// get total active associations.
	$conn = ConnectDB();
	$begYear = date("Y", strtotime($begDate));
	$endYear = date("Y", strtotime($thruDate));
	$begMon	 = date("n", strtotime($begDate));
	$endMon	 = date("n", strtotime($thruDate));
	$endShort = str_replace("-", "", $endDate);
	$begShort = str_replace("-", "", $begDate);
	
	// this loop sets the year.  Goes from latest to oldest.
	for ($y = $endYear; $y >= $begYear; $y--) {
				
		// This loop gets the different data for year $y.
		for ($x=1; $x<5; $x++) {
			switch ($x) {
				case 1:
					$fld = "stats_submitted_time";
					$tle = "Days to Submitted";
					break;
				case 2:
					$fld = "stats_approved_time";
					$tle = "Days to Approval";
					break;
				case 3:
					$fld = "stats_delivered_time";
					$tle = "Days to Delivery";
					break;
				case 4:
					$fld = "stats_payment_time";
					$tle = "Days to Payment";
					break;
			}
			
			// create the subarray.
			$aryStats = array("Year"=>$y, "Time Reported"=>$tle);
			
			// this loop adds each month's field to the array.
			for ($z = 1; $z < 13; $z++) {
				$t = mktime(0, 0, 0, $z, 1, $y);
				$m = date("M", $t);
				if ($y == $begYear && $z < $begMon) 	$aryStats[$m] = "--";
				elseif ($y == $endYear && $z > $endMon) $aryStats[$m] = "--";
				else {
					$sql =	'SELECT AVG(' . $fld . ') AS `month_avg` '
						.	'FROM orders_stats '
						. 	"WHERE YEAR(stats_entered_time) = " . $y
						.	" AND MONTH(stats_entered_time) = " . $z
						.	" AND " . $fld . " IS NOT NULL"
						.	" AND " . $fld . " > 0";
						
					if ($cam > 0) 	$sql .= " AND stats_cam = " . $cam;
					if ($ca > 0)	$sql .= " AND stats_ca = " . $ca;
					
					$qry = mysqli_query($conn, $sql);
					if (!$qry) {
						$err = "Stats query for '" . $fld . "' for " . $m . " " . $y . " failed:<br>&nbsp;&nbsp;"
							.	mysqli_error($conn) . '<br>SQL was: ' . $sql;
						mysqli_close($conn);
						return array();	
				
					} elseif (mysqli_num_rows($qry) == 0) {
						// no data to add
						mysqli_free_result($qry);
						$aryStats[$m] = "--";
						
					} else {
						$row = mysqli_fetch_row($qry);
						$stat = $row[0];
						if ($fld == "stat_payment_time") {
							if (!$stat > '' || $stat[0] == 0) $aryStats[$m] = "n/a";
							else $aryStats[$m] = $stat;
						} else {
							if (!$stat > '') $aryStats[$m] = 0;
							else $aryStats[$m] = $stat;
						}
						mysqli_free_result($qry);
					}
				} // of test for out of range dates
			} // end of month loop
			
			// Get client average for year.
			$sql = "SELECT AVG(" . $fld . ") FROM orders_stats "
				. 	"WHERE YEAR(stats_entered_time) = " . $y
				.	" AND stats_entered_time >= " . $begShort
				.	" AND stats_entered_time < " . $endShort
				.	" AND " . $fld . " IS NOT NULL"
				. 	" AND " . $fld . " > 0";
			if ($cam > 0) 	$sql .= " AND stats_cam = " . $cam;
			
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$err = "Stats query for client average for '" . $fld . "' for " . $y . " failed:<br>"
					.	"Error: " . mysqli_error($conn) . '<br>SQL: ' . $sql;
				mysqli_close($conn);
				return array();
					
			} elseif (mysqli_num_rows($qry) == 0) {
				$aryStats["Client Average"] = "--";
				mysqli_free_result($qry);
				
			} else {
				$row = mysqli_fetch_row($qry);
				$aryStats["Client Average"] = $row[0];
				mysqli_free_result($qry);
			
				// Get the system average for the year.
				$sql = "SELECT AVG(" . $fld . ") FROM orders_stats "
					.	"WHERE YEAR(stats_entered_time) = " . $y
					.	" AND stats_entered_time >= " . $begShort
					.	" AND stats_entered_time < " . $endShort
					.	" AND " . $fld . " IS NOT NULL"
					.	" AND " . $fld . " > 0";
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					$err = "System wide stats query for '" . $fld . "' for year " . $y . " failed:<br>&nbsp;&nbsp;"
						.	mysqli_error($conn) . '<br>SQL was: ' . $sql;
					mysqli_close($conn);
					return array();
						
				} elseif (mysqli_num_rows($qry) == 0) {
					$aryStats["System Average"] = "--";
					mysqli_free_result($qry);
					
				} else {
					$row = mysqli_fetch_row($qry);
					$aryStats["System Average"] = $row[0];
					mysqli_free_result($qry);

					if ($aryStats["Client Average"] > '') {
						// add row to arrary
						$prtAry[] = $aryStats;
					}
				} // end of system average query
			} // end of client average query
		} // end of for x
	} // end for y	
	
	mysqli_close($conn);
	return $prtAry;
} // end of Processing Times


// Generate client revenue by month for prior two years.
function RevenueByMonth()
{
	global $cam, $ca, $begDate, $thruDate, $endDate, $err;
	
	// for this report, $thruDate determines the range.
	$prtAry = array();
	$begYear = date("Y", strtotime($begDate));
	$endYear = date("Y", strtotime($thruDate));
	$begMon	 = date("n", strtotime($begDate));
	$endMon	 = date("n", strtotime($thruDate));
	
	$conn = ConnectDB();
	
	// this loop sets the year.  Goes from latest to oldest.
	for ($y = $endYear; $y >= $begYear; $y--) {
		
		// This loop gets the different data for year $y.
		$fld = "ord_share_cam";
		$tle = "Revenue";
		$gt = array('Year'=>$y, 'Description'=>'Grand Total', 'Jan'=>0, 'Feb'=>0, 'Mar'=>0, 'Apr'=>0,
			'May'=>0, 'Jun'=>0, 'Jul'=>0, 'Aug'=>0, 'Sep'=>0, 'Oct'=>0, 'Nov'=>0, 'Dec'=>0, 'Total'=>0);
		
		$sql = 'SELECT ' . $y . ' AS `Year`, "Revenue" AS `Description`, ' 
			. "SUM(IF(MONTH(ord_billed_time) = 1, " . $fld . ", 0)) AS Jan, "
			. "SUM(IF(MONTH(ord_billed_time) = 2, " . $fld . ", 0)) AS Feb, "
			. "SUM(IF(MONTH(ord_billed_time) = 3, " . $fld . ", 0)) AS Mar, "
			. "SUM(IF(MONTH(ord_billed_time) = 4, " . $fld . ", 0)) AS Apr, "
			. "SUM(IF(MONTH(ord_billed_time) = 5, " . $fld . ", 0)) AS May, "
			. "SUM(IF(MONTH(ord_billed_time) = 6, " . $fld . ", 0)) AS Jun, "
			. "SUM(IF(MONTH(ord_billed_time) = 7, " . $fld . ", 0)) AS Jul, "
			. "SUM(IF(MONTH(ord_billed_time) = 8, " . $fld . ", 0)) AS Aug, "
			. "SUM(IF(MONTH(ord_billed_time) = 9, " . $fld . ", 0)) AS Sep, "
			. "SUM(IF(MONTH(ord_billed_time) = 10, " . $fld . ", 0)) AS Oct, "
			. "SUM(IF(MONTH(ord_billed_time) = 11, " . $fld . ", 0)) AS Nov, "
			. "SUM(IF(MONTH(ord_billed_time) = 12, " . $fld . ", 0)) AS `Dec`, "
			. "0 AS `Total` "
			. "FROM orders "
			. "WHERE ord_billed_time IS NOT NULL"
			. " AND " . $fld . " IS NOT NULL"
			. " AND YEAR(ord_billed_time) = " . $y;
			
		if ($cam > 0) 	$sql .= " AND ord_cam = " . $cam;
		else $sql .= " AND NOT ord_cam = 999";
		if ($ca > 0)	$sql .= " AND ord_ca = " . $ca;

		
		$fld = "trans_amount";
		$sql .= " UNION "
			.	'SELECT ' . $y . ' AS `Year`, "Adjustments" AS `Description`, '
			. "SUM(IF(MONTH(trans_billed_date) = 1, " . $fld . ", 0)) AS Jan, "
			. "SUM(IF(MONTH(trans_billed_date) = 2, " . $fld . ", 0)) AS Feb, "
			. "SUM(IF(MONTH(trans_billed_date) = 3, " . $fld . ", 0)) AS Mar, "
			. "SUM(IF(MONTH(trans_billed_date) = 4, " . $fld . ", 0)) AS Apr, "
			. "SUM(IF(MONTH(trans_billed_date) = 5, " . $fld . ", 0)) AS May, "
			. "SUM(IF(MONTH(trans_billed_date) = 6, " . $fld . ", 0)) AS Jun, "
			. "SUM(IF(MONTH(trans_billed_date) = 7, " . $fld . ", 0)) AS Jul, "
			. "SUM(IF(MONTH(trans_billed_date) = 8, " . $fld . ", 0)) AS Aug, "
			. "SUM(IF(MONTH(trans_billed_date) = 9, " . $fld . ", 0)) AS Sep, "
			. "SUM(IF(MONTH(trans_billed_date) = 10, " . $fld . ", 0)) AS Oct, "
			. "SUM(IF(MONTH(trans_billed_date) = 11, " . $fld . ", 0)) AS Nov, "
			. "SUM(IF(MONTH(trans_billed_date) = 12, " . $fld . ", 0)) AS `Dec`, "
			. "0 AS `Total` "
			. "FROM transactions "
			. "WHERE trans_billed_date IS NOT NULL"
			. " AND " . $fld . " IS NOT NULL"
			. " AND YEAR(trans_billed_date) = " . $y
			. ' AND NOT trans_desc = "Payment by us to Client."'
			. ' AND NOT trans_desc = "Payment received from Client."'
			. ' AND NOT trans_desc LIKE "%billed this period%"';
			
		if ($ca > 0)		$sql .= " AND trans_ca = " . $ca;
		elseif ($cam > 0) 	$sql .= " AND trans_cam = " . $cam;
		else 				$sql .= " AND NOT trans_cam = 999";
			
		$qry = mysqli_query($conn, $sql);
		
		if (!$qry) {
			$err = "Query for cam_share and transactions for year " . $y . " failed:<br>&nbsp;&nbsp;"
				.	mysqli_error($conn) . '<br>SQL was: ' . $sql;
			mysqli_close($conn);
			return array("ERROR" => $err);	
			
		} elseif (mysqli_num_rows($qry) == 0) {
			// no data to add
			mysqli_free_result($qry);
			mysqli_close($conn);
			return array("ERROR" => "No records matched your selections.");
			
		} else { 
			
			while ($row = mysqli_fetch_assoc($qry)) {
				
				// Add to totals and replace zeros with dashes for out of range items.
				for($x = 1; $x < 13; $x++) {
					$dte = $y . "-" . str_pad($x, 2, "0",STR_PAD_LEFT) . "-01";
					$ele = date('M', strtotime($dte));
					$tst = strtotime($dte);
					
					if (is_null($row[$ele])) $row[$ele] = 0;
					
					if ($tst < strtotime($begDate) || $tst > strtotime($thruDate)) {
						$row[$ele] = "--";
					} else {
						// updated the totals					
						$eleamt 		= $row[$ele];
						$row['Total'] 	= $row['Total'] + $eleamt;
						$gt[$ele] 		= $gt[$ele] + $eleamt;
						$gt['Total'] 	= $gt['Total'] + $eleamt;
					}
				}
				
				// add this row to main array				
				$prtAry[] = $row;
			} // end of fetch while
			
			// Add the final total
			for($x = 1; $x < 13; $x++) {
				$dte = $y . "-" . str_pad($x, 2, "0",STR_PAD_LEFT) . "-01";
				$ele = date('M', strtotime($dte));
				$tst = strtotime($dte);
				if ($tst < strtotime($begDate) || $tst > strtotime($thruDate)) {
					$gt[$ele] = "--";
				}
			}
			$prtAry[] = $gt;
			
		} // end of good query

		mysqli_free_result($qry);
	} // end of for x
	
	// Pct is not used for this report.
	mysqli_close($conn);
	return $prtAry;
} // end of Revenue By Month


// Generate cam revenue by association.
function RevenueByAssn()
{
	global $cam, $ca, $begDate, $thruDate, $endDate, $err, $sort;
	
	// This report is not monthly, but a total for a period.
	
	$prtAry = array();
	$begYear = date("Y", strtotime($begDate));
	$endYear = date("Y", strtotime($thruDate));
	$begMon	 = date("n", strtotime($begDate));
	$endMon	 = date("n", strtotime($thruDate));
	$lessDate = date('Y-m-d', strtotime($thruDate . " + 1 day"));
	
	$conn = ConnectDB();
	
	// No loop needed.
	$sql = 'SELECT ord_cam, cam_alias, ord_ca, ca_clients_id AS `ID`, '
		.	'ca_active AS `Active`, ca_alias AS `Association`, '
		.	'COUNT(ord_id) AS `Orders`, SUM(ord_share_cam) AS `Revenue`, '
		.	'SUM(ord_admin_xfer_amt) AS `Xfer Fees`, '
		.	'SUM(ord_share_cam + ord_admin_xfer_amt) AS `Total` '
		.	'FROM orders '
		.	'INNER JOIN ca1 ON orders.ord_ca = ca1.ca_id '
		.	'INNER JOIN cam ON orders.ord_cam = cam.cam_id '
		.	'WHERE ord_fee_refunded = 0'
		.	' AND ord_cancelled_time IS NULL'
		.	' AND ord_payment_time IS NOT NULL'
		.	' AND ord_billed_time IS NOT NULL'
		.	" AND ord_billed_time >= '" . $begYear . "-" . $begMon . "-01 00:00:00" . "'"
		.	" AND ord_billed_time < '" . $lessDate . " 00:00:00'";
		
	if ($cam > 0) 	$sql .= " AND ca_cam = " . $cam;
	if ($ca > 0)	$sql .= " AND ca_id = " . $ca;
	$sql .= ' GROUP BY ord_cam, ord_ca';
	
	if ($sort == "revup") 		$sql .= ' ORDER BY cam_alias, SUM(ord_share_cam), ca_alias';
	elseif ($sort == "revdn")	$sql .= ' ORDER BY cam_alias, SUM(ord_share_cam) DESC, ca_alias';
	else				 		$sql .= ' ORDER BY cam_alias, ca_alias';

	$qry = mysqli_query($conn, $sql);
	
	if (!$qry) {
		$err = "Query for revenue by association failed:<br>&nbsp;&nbsp;"
			.	mysqli_error($conn) . '<br>SQL was: ' . $sql;
		mysqli_close($conn);
		return array("ERROR" => $err);	
		
	} elseif (mysqli_num_rows($qry) == 0) {
		// no data to add
		mysqli_free_result($qry);
		mysqli_close($conn);
		return array("ERROR" => "No records matched your selections.");
		
	} else { 
		$cam_orders 	= 0;
		$cam_revenue 	= 0;
		$cam_xfer_fees	= 0;
		$cam_total		= 0;
		$total_revenue 	= 0;
		$total_orders 	= 0;
		$total_xfer		= 0;
		$total_total	= 0;
		$this_cam 		= -1;
		while ($row = mysqli_fetch_assoc($qry)) {
			if ($row['ord_cam'] != $this_cam) {
				if ($this_cam != -1) {
					// write the total record.
					$prtAry[] = array('ord_cam' => $this_cam, 'cam_alias' => $hold_cam_name, 'ord_ca' => -1,
						'ID' => '', 'Active' => '', 'Association' => 'Client Total',  
						'Orders' => $cam_orders, 'Revenue' => $cam_revenue, 
						'Xfer Fees' => $cam_xfer_fees, 'Total' => $cam_total);
				}
				// reset the counters
				$this_cam = $row['ord_cam'];
				$cam_orders = 0;
				$cam_revenue = 0;
				$cam_xfer_fees = 0;
				$cam_total = 0;
				$hold_cam_name = $row['cam_alias'];
			}
			
			$prtAry[] = $row;
			
			// update the totals.
			$cam_orders = $cam_orders + $row['Orders'];
			$cam_revenue = $cam_revenue + $row['Revenue'];
			$cam_xfer_fees = $cam_xfer_fees + $row['Xfer Fees'];
			$cam_total = $cam_total + $row['Total'];
			$total_orders = $total_orders + $row['Orders']; 
			$total_revenue = $total_revenue + $row['Revenue'];
			$total_xfer = $total_xfer + $row['Xfer Fees'];
			$total_total = $total_total + $row['Total'];
			
		} // end of fetch while
		
		// write the last totals record.
		$prtAry[] = array('ord_cam' => $this_cam, 'cam_alias' => $hold_cam_name, 'ord_ca' => -1,
			'ID' => '', 'Active' => '', 'Association' => 'Client Total',  
			'Orders' => $cam_orders, 'Revenue' => $cam_revenue, 
			'Xfer Fees' => $cam_xfer_fees, 'Total' => $cam_total);
		// write the grand totals record.
		if ($cam > 0) {
			// not needed
		} else {
			$prtAry[] = array('ord_cam' => -1, 'cam_alias' => 'All Clients', 'ord_ca' => -1,
				'ID' => '', 'Active' => '', 'Association' => 'All Clients',  
				'Orders' => $total_orders, 'Revenue' => $total_revenue,
				'Xfer Fees' => $total_xfer, 'Total' => $total_total);
		}
	} // end of good query
	mysqli_free_result($qry);
	mysqli_close($conn);
	return $prtAry;
} // end of assn revenue

// Generate sales by month for prior two years.
function SalesByMonth()
{
	global $cam, $ca, $begDate, $thruDate, $endDate, $err;
	
	// for this report, $thruDate determines the range.
	$prtAry = array();
	
	// get total active associations.
	$conn = ConnectDB();
	$sql = "SELECT COUNT(ca_id) AS assns FROM ca1 "
		.	'WHERE ca_active = "Y"';
	if ($cam > 0) $sql .= ' AND ca_cam = ' . $cam;
	if ($ca > 0)  $sql .= " AND ca_id = " . $ca;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed retrieving association count:<br>" . mysqli_error($conn)
			.	"<br>SQL=" . $sql;
		mysqli_close($conn);
		return array();
		
	} else {
		$row = mysqli_fetch_row($qry);
		$prtAry['assns'] = $row[0];
		mysqli_free_result($qry);
	}
	
	// get total active homes.
	$sql = "SELECT COUNT(home_id) AS `homes` FROM homes "
		.	"INNER JOIN ca1 ON homes.home_ca = ca1.ca_id "
		.	'WHERE ca_active = "Y" AND home_active = "Y"';
	if ($cam > 0) $sql .= ' AND ca_cam = ' . $cam;
	if ($ca > 0)  $sql .= " AND home_ca = " . $ca;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed retrieving home count:<br>" . mysqli_error($conn)
			.	"<br>SQL=" . $sql;
		mysqli_close($conn);
		return array();
		
	} else {
		$row = mysqli_fetch_row($qry);
		$prtAry['homes'] = $row[0];
		mysqli_free_result($qry);
	}
	
	$begYear = date("Y", strtotime($begDate));
	$endYear = date("Y", strtotime($thruDate));
	$begMon	 = date("n", strtotime($begDate));
	$endMon	 = date("n", strtotime($thruDate));
	
	// this loop sets the year.  Goes from latest to oldest.
	for ($y = $endYear; $y >= $begYear; $y--) {
		
		// This loop gets the different data for year $y.
		for ($x=1; $x<10; $x++) {
			switch ($x) {
				case 1:
					$fld = "ord_fee_report";
					$tle = "Report Fees";
					break;
				case 2:
					$fld = "ord_fee_lender";
					$tle = "Bank Forms";
					break;
				case 3:
					$fld = "ord_fee_inspection";
					$tle = "Inspections";
					break;
				case 4:
					$fld = "ord_fee_rush";
					$tle = "Rush Fees";
					break;
				case 5:
					$fld = "ord_fee_payment";
					$tle = "Pmt. Fees";
					break;
				case 6:
					$fld = "ord_fee_printing";
					$tle = "Printing";
					break;
				case 7:
					$fld = "ord_fee_handling";
					$tle = "Handling";
					break;
				case 8:
					$fld = "ord_fee_shipping";
					$tle = "Shipping";
					break;
				case 9:
					$fld = "ord_fee_total";
					$tle = "Grand Total";
			}
			$sql = 'SELECT ' . $y . ' AS `Year`, "' . $tle . '" as `Income Source`, ' 
				. "SUM(IF(MONTH(ord_billed_time) = 1, " . $fld . ", 0)) AS Jan, "
				. "SUM(IF(MONTH(ord_billed_time) = 2, " . $fld . ", 0)) AS Feb, "
				. "SUM(IF(MONTH(ord_billed_time) = 3, " . $fld . ", 0)) AS Mar, "
				. "SUM(IF(MONTH(ord_billed_time) = 4, " . $fld . ", 0)) AS Apr, "
				. "SUM(IF(MONTH(ord_billed_time) = 5, " . $fld . ", 0)) AS May, "
				. "SUM(IF(MONTH(ord_billed_time) = 6, " . $fld . ", 0)) AS Jun, "
				. "SUM(IF(MONTH(ord_billed_time) = 7, " . $fld . ", 0)) AS Jul, "
				. "SUM(IF(MONTH(ord_billed_time) = 8, " . $fld . ", 0)) AS Aug, "
				. "SUM(IF(MONTH(ord_billed_time) = 9, " . $fld . ", 0)) AS Sep, "
				. "SUM(IF(MONTH(ord_billed_time) = 10, " . $fld . ", 0)) AS Oct, "
				. "SUM(IF(MONTH(ord_billed_time) = 11, " . $fld . ", 0)) AS Nov, "
				. "SUM(IF(MONTH(ord_billed_time) = 12, " . $fld . ", 0)) AS `Dec` "
				. "FROM orders "
				. "WHERE ord_billed_time IS NOT NULL"
//				. " AND ord_cancelled_time IS NULL"
				. " AND " . $fld . " IS NOT NULL"
				. " AND YEAR(ord_billed_time) = " . $y;
				
			if ($ca > 0)		$sql .= " AND ord_ca = " . $ca;			
			elseif ($cam > 0) 	$sql .= " AND ord_cam = " . $cam;
			else 				$sql .= " AND NOT ord_cam = 999";

			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$err = mysqli_error($conn) . '<br>' . $sql;
				mysqli_close($conn);
				return array();	
				
			} elseif (mysqli_num_rows($qry) == 0) {
				// no data to add
				mysqli_free_result($qry);			
				
			} else {
				$row = mysqli_fetch_assoc($qry);
				$rowTotal = 0;
				foreach($row as $i => $v) {
					// substitute zeros for nulls in dollar values.
					if (is_null($v)) {
						if ($i == "Income Source") $row[$i] = "(unknown)";
						else $row[$i] = "0";
					}
					// Test for month being before start or after end.  If so, zero amount.
					if ($y == $begYear) {
						switch($i) {
							case "Jan": if ($begMon > 1) $row['Jan'] = 0; break;
							case "Feb": if ($begMon > 2) $row['Feb'] = 0; break;
							case "Mar": if ($begMon > 3) $row['Mar'] = 0; break;
							case "Apr": if ($begMon > 4) $row['Apr'] = 0; break;
							case "May": if ($begMon > 5) $row['May'] = 0; break;
							case "Jun": if ($begMon > 6) $row['Jun'] = 0; break;
							case "Jul": if ($begMon > 7) $row['Jul'] = 0; break;
							case "Aug": if ($begMon > 8) $row['Aug'] = 0; break;
							case "Sep": if ($begMon > 9) $row['Sep'] = 0; break;
							case "Oct": if ($begMon > 10) $row['Oct'] = 0; break;
							case "Nov": if ($begMon > 11) $row['Nov'] = 0; break;
						}
					}
					if ($y == $endYear) {
						switch($i) {
							case "Feb": if ($endMon < 2) $row['Feb'] = 0; break;
							case "Mar": if ($endMon < 3) $row['Mar'] = 0; break;
							case "Apr": if ($endMon < 4) $row['Apr'] = 0; break;
							case "May": if ($endMon < 5) $row['May'] = 0; break;
							case "Jun": if ($endMon < 6) $row['Jun'] = 0; break;
							case "Jul": if ($endMon < 7) $row['Jul'] = 0; break;
							case "Aug": if ($endMon < 8) $row['Aug'] = 0; break;
							case "Sep": if ($endMon < 9) $row['Sep'] = 0; break;
							case "Oct": if ($endMon < 10) $row['Oct'] = 0; break;
							case "Nov": if ($endMon < 11) $row['Nov'] = 0; break;
							case "Dec": if ($endMon < 12) $row['Dec'] = 0; break;
						}
					}
					// Get new total with months zeroed out.
					if ($i != "Income Source" && $i != "Year") {
						$rowTotal = $rowTotal + $row[$i];
					}
					// Replace zeros with dashes for out of range items.
					if ($y == $begYear) {
						switch($i) {
							case "Jan": if ($begMon > 1) $row['Jan'] = "--"; break;
							case "Feb": if ($begMon > 2) $row['Feb'] = "--"; break;
							case "Mar": if ($begMon > 3) $row['Mar'] = "--"; break;
							case "Apr": if ($begMon > 4) $row['Apr'] = "--"; break;
							case "May": if ($begMon > 5) $row['May'] = "--"; break;
							case "Jun": if ($begMon > 6) $row['Jun'] = "--"; break;
							case "Jul": if ($begMon > 7) $row['Jul'] = "--"; break;
							case "Aug": if ($begMon > 8) $row['Aug'] = "--"; break;
							case "Sep": if ($begMon > 9) $row['Sep'] = "--"; break;
							case "Oct": if ($begMon > 10) $row['Oct'] = "--"; break;
							case "Nov": if ($begMon > 11) $row['Nov'] = "--"; break;
						}
					}
					if ($y == $endYear) {
						switch($i) {
							case "Feb": if ($endMon < 2) $row['Feb'] = "--"; break;
							case "Mar": if ($endMon < 3) $row['Mar'] = "--"; break;
							case "Apr": if ($endMon < 4) $row['Apr'] = "--"; break;
							case "May": if ($endMon < 5) $row['May'] = "--"; break;
							case "Jun": if ($endMon < 6) $row['Jun'] = "--"; break;
							case "Jul": if ($endMon < 7) $row['Jul'] = "--"; break;
							case "Aug": if ($endMon < 8) $row['Aug'] = "--"; break;
							case "Sep": if ($endMon < 9) $row['Sep'] = "--"; break;
							case "Oct": if ($endMon < 10) $row['Oct'] = "--"; break;
							case "Nov": if ($endMon < 11) $row['Nov'] = "--"; break;
							case "Dec": if ($endMon < 12) $row['Dec'] = "--"; break;
						}
					}
				} // end of for for row data update.
				// Add the Total column.
				$row['Total'] = $rowTotal;
				$row['Pct'] = 0;
				// Pct can't be done until total for year is known.
				// using year and order as key allows proper sorting.				
				$prtAry["" . $y . "-" . str_pad($x, 2, "0", STR_PAD_LEFT)] = $row;
			}
			
			mysqli_free_result($qry);
			
			
		} // end of for x
		// Compute Pct of income for each item.
		// Get grand total for year.
		$yearTotal = $prtAry['' . $y . "-09"]['Total'];
		
		foreach($prtAry as $i => $v) {
			if ($i != 'assns' && $i != 'homes') {
				if ($v['Year'] == $y && $v['Total'] != "--") {
					// compute percentage of revenue
					if ($yearTotal == 0) {
						$v['Pct'] = 0;
					} else {
						$prtAry[$i]['Pct'] = round(($v['Total'] / $yearTotal * 100), 1);					
					}
				}
			}
		}
		

		$fld = "trans_amount";
		$sql = 'SELECT ' . $y . ' AS `Year`, "Adjustments" AS `Income Source`, '
			. "SUM(IF(MONTH(trans_billed_date) = 1, " . $fld . ", 0)) AS Jan, "
			. "SUM(IF(MONTH(trans_billed_date) = 2, " . $fld . ", 0)) AS Feb, "
			. "SUM(IF(MONTH(trans_billed_date) = 3, " . $fld . ", 0)) AS Mar, "
			. "SUM(IF(MONTH(trans_billed_date) = 4, " . $fld . ", 0)) AS Apr, "
			. "SUM(IF(MONTH(trans_billed_date) = 5, " . $fld . ", 0)) AS May, "
			. "SUM(IF(MONTH(trans_billed_date) = 6, " . $fld . ", 0)) AS Jun, "
			. "SUM(IF(MONTH(trans_billed_date) = 7, " . $fld . ", 0)) AS Jul, "
			. "SUM(IF(MONTH(trans_billed_date) = 8, " . $fld . ", 0)) AS Aug, "
			. "SUM(IF(MONTH(trans_billed_date) = 9, " . $fld . ", 0)) AS Sep, "
			. "SUM(IF(MONTH(trans_billed_date) = 10, " . $fld . ", 0)) AS Oct, "
			. "SUM(IF(MONTH(trans_billed_date) = 11, " . $fld . ", 0)) AS Nov, "
			. "SUM(IF(MONTH(trans_billed_date) = 12, " . $fld . ", 0)) AS `Dec`, "
			. "0 AS `Total`"
			. "FROM transactions "
			. "WHERE trans_billed_date IS NOT NULL"
			. " AND " . $fld . " IS NOT NULL"
			. " AND YEAR(trans_billed_date) = " . $y
			. ' AND NOT trans_desc = "Payment by us to Client."'
			. ' AND NOT trans_desc = "Payment received from Client."'
			. ' AND NOT trans_desc LIKE "%billed this period%"';
			
		if ($ca > 0) 		$sql .= " AND trans_ca = " . $ca;
		elseif ($cam > 0) 	$sql .= " AND trans_cam = " . $cam;
		else 				$sql .= " AND NOT trans_cam = 999";
		
		$qry = mysqli_query($conn, $sql);
		
		if (!$qry) {
			$err = "Query for adjustments for year " . $y . " failed:<br>&nbsp;&nbsp;"
				.	mysqli_error($conn) . '<br>SQL was: ' . $sql;
			mysqli_close($conn);
			return array();	
			
		} elseif (mysqli_num_rows($qry) == 0) {
			// no data to add
			mysqli_free_result($qry);
			mysqli_close($conn);
			$err = "No Records: SQL was:<br>" . $sql;
			return array();
			
		} else { 
			// load grand totals row from total sales row.
			$gtt = $prtAry['' . $y . "-09"];
			$gtt['Income Source'] = "Net Sales";
			$gtt['Pct'] = "";
						
			$row = mysqli_fetch_assoc($qry);
			// Add to totals and replace zeros with dashes for out of range items.
			for($x = 1; $x < 13; $x++) {
				$dte = $y . "-" . str_pad($x, 2, "0",STR_PAD_LEFT) . "-01";
				$ele = date('M', strtotime($dte));
				$tst = strtotime($dte);
				
				if (is_null($row[$ele])) $row[$ele] = 0;
				
				if ($tst < strtotime($begDate) || $tst > strtotime($thruDate)) {
					$row[$ele] = "--";
				} else {
					// updated the totals					
					$eleamt 		= $row[$ele];
					$row['Total'] 	= $row['Total'] + $eleamt;
					$gtt[$ele] 		= $gtt[$ele] + $eleamt;
					$gtt['Total'] 	= $gtt['Total'] + $eleamt;
				}
			}
			$prtAry['' . $y . "-10"] = $row;
			$prtAry['' . $y . "-11"] = $gtt;
		}	
			 		
	} // end for y	
	mysqli_close($conn);
	return $prtAry;
} // end of Sales By Month

function Stats($yeartodo=0)
{
/*
	Group							Stat
	-----							----	
	Orders Summary					Total Entered
									Cancelled
									Delivered
									Paid
									Billed
									Rush
									
	Report by Type					Disclosure
									Escrow
									Lender
									  w/Custom
									ACCert
									Bank Demand
									CA Docs
									Updated Demand
									Updated Disclosure
									Updated Escrow
									Updated Lender
	
	Inspections						Total Inspections
									Cancelled before done
									Cancelled after done
									Revenue
																
	Order Origin					SPO (online)
									FPO (in house)
									RDP (ResaleDocPro)																											
	
	Payment Method					Credit Card
									3rd Party
									Check
									At Closing
									
	Output Media					Email
									Print	

	Get monthly numbers, then total and do comparasons.
	Comparasons are done to Total Entered for year.
	Comparasons also done to "system wide", for everyone.  Get that as separate query.																
*/

	global $cam, $ca, $begDate, $thruDate, $endDate, $err;
	
	$prtAry = array();
	$conn = ConnectDB();
	
	if ($yeartodo > 0) {
		$begYear = $yeartodo;
		$endYear = $yeartodo;
	} else {
		$begYear = date("Y", strtotime($begDate));
		$endYear = date("Y", strtotime($thruDate));
	}
	$begMon	 = date("n", strtotime($begDate));
	$endMon	 = date("n", strtotime($thruDate));
	
	$endShort = str_replace("-", "", $endDate);
	$begShort = str_replace("-", "", $begDate);
	
	// this loop sets the year.  Goes from latest to oldest.
	for ($y = $endYear; $y >= $begYear; $y--) {
		$yearAry = array();
		$totalEntered = 0;
		
		// Get the total orders for the year.
		$sql = 'SELECT COUNT(ord_id) AS SystemOrders '
			.	'FROM orders WHERE YEAR(ord_entered_time) = ' . $y;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Query for system annual orders for year " . $y . " failed:<br>&nbsp;&nbsp;"
				.	mysqli_error($conn) . '<br>SQL was: ' . $sql;
			mysqli_close($conn);
			return array();	
		} else {
			$row = mysqli_fetch_row($qry);
			$system_orders = $row[0];
			if ($system_orders == 0) {
				$err = "There are no orders in the database for " . $y . ".";
				mysqli_free_result($qry);
				mysqli_close($conn);
				return array();
			}
		}
	
		// This loop gets the different data for year $y.
		for ($x=1; $x<13; $x++) {
			$gtp = "";
			$tle = "";
			$fld = "";
			$whr = "";
			$grp = "";
			
			switch ($x) {
				case 1:
					$gtp = "Orders Summary";
					$tle = "Total Entered";
					$fld = "ord_entered_time";
					break;
				case 2:
					$gtp = "Orders Summary";
					$tle = "Cancelled";
					$fld = "ord_cancelled_time";
					break;
				case 3:
					$gtp = "Orders Summary";
					$tle = "Delivered";
					$fld = "ord_delivered_time";
					break;
				case 4:
					$gtp = "Orders Summary";
					$tle = "Paid";
					$fld = "ord_payment_time";
					break;
				case 5:
					$gtp = "Orders Summary";
					$tle = "Billed";
					$fld = "ord_billed_time";
					break;
				case 6:
					$gtp = "Reports By Type";
					$tle = "(grouped)";
					$fld = "ord_entered_time";
					$grp = "ord_report_type";
					break;
				case 7:
					$gtp = "Other Stats";
					$tle = "Rush Orders";
					$fld = "ord_entered_time";
					$whr = 'ord_rush = "Y"';
					break;
				case 8:
					$gtp = "Other Stats";
					$tle = "Custom Lender";
					$fld = "ord_entered_time";
					$whr = 'ord_lender_id > -1';
					break;
				case 9:
					$gtp = "Other Stats";
					$tle = "Updates";
					$fld = "ord_entered_time";
					$whr = 'ord_update_for > ""';
					break;
				case 10:
					$gtp = "Other Stats";
					$tle = "3rd Party Pmt.";
					$fld = "ord_entered_time";
					$whr = 'ord_3rd_party_pmt = "Y"';
					break;
				case 11:
					$gtp = "Order Origin";
					$tle = "(grouped)";
					$fld = "ord_entered_time";
					$grp = 'ord_origin';
					break;
				case 12:
					$gtp = "Payment Method";
					$tle = "(grouped)";
					$fld = "ord_entered_time";
					$grp = 'ord_payment_method';
					break;
				case 13:
					$gtp = "Output Media";
					$tle = "(grouped)";
					$fld = "ord_entered_time";
					$grp = 'ord_print';
					break;
			}
			$sql = 'SELECT ' . $y . ' AS `Year`, ' 
				 . '"' . $gtp . '" AS `Group Heading`, ';
			if ($grp > '') {
				$sql .= $grp . " AS `Item Name`, ";
			} else {
				$sql .= '"' . $tle . '" as `Item Name`, ';
			}
			
			$sql .= "SUM(IF(MONTH(" . $fld . ") = 1, 1, 0)) AS Jan, "
				. "SUM(IF(MONTH(" . $fld . ") = 2, 1, 0)) AS Feb, "
				. "SUM(IF(MONTH(" . $fld . ") = 3, 1, 0)) AS Mar, "
				. "SUM(IF(MONTH(" . $fld . ") = 4, 1, 0)) AS Apr, "
				. "SUM(IF(MONTH(" . $fld . ") = 5, 1, 0)) AS May, "
				. "SUM(IF(MONTH(" . $fld . ") = 6, 1, 0)) AS Jun, "
				. "SUM(IF(MONTH(" . $fld . ") = 7, 1, 0)) AS Jul, "
				. "SUM(IF(MONTH(" . $fld . ") = 8, 1, 0)) AS Aug, "
				. "SUM(IF(MONTH(" . $fld . ") = 9, 1, 0)) AS Sep, "
				. "SUM(IF(MONTH(" . $fld . ") = 10, 1, 0)) AS Oct, "
				. "SUM(IF(MONTH(" . $fld . ") = 11, 1, 0)) AS Nov, "
				. "SUM(IF(MONTH(" . $fld . ") = 12, 1, 0)) AS `Dec` "
				. "FROM orders "
				. "WHERE " . $fld . " IS NOT NULL"
				. ' AND YEAR(' . $fld . ') = ' . $y
				. ' AND ' . $fld . " >= " . $begShort
				. ' AND ' . $fld . " < " . $endShort; 
			
			if ($cam > 0) 	$sql .= " AND ord_cam = " . $cam;
			if ($ca > 0)	$sql .= " AND ord_ca = " . $ca;
			if ($whr > '')	$sql .= " AND " . $whr;
			if ($grp > '') {
				$sql .= " GROUP BY " . $grp;
			}

			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$err = "Query for '" . $fld . "' for year " . $y . " failed:<br>&nbsp;&nbsp;"
					.	mysqli_error($conn) . '<br>SQL was: ' . $sql;
				mysqli_close($conn);
				return array();	
				
			} elseif (mysqli_num_rows($qry) == 0) {
				// no data to add
				mysqli_free_result($qry);
				
			} else {
				$z = 0;
				$dtb = strtotime($begDate);
				$dte = strtotime($endDate);
				
				while($row = mysqli_fetch_assoc($qry)) {
					$z++;
					$rowTotal = 0;
					foreach($row as $i => $v) {
						// substitute zeros for nulls in dollar values.
						if ($i == "Year" || $i == "Total" || $i == "System Average") {
							// do nothing.
						} elseif ($i == "Group Heading" || $i == "Item Name") {
							// very little editing.
							if (is_null($v)) $row[$i] = "(unknown)";
						} else {
							// all other elements
							if (is_null($v)) $row[$i] = 0;
							
							// Test for month being before start or after end.  If so, zero amount.
							$dtstr = $i . "1, " . $y;
							$dt = strtotime($dtstr);
							if ($dt < $dtb || $dt >= $dte) $row[$i] = 0; 	
						
							// Add to row total.
							$rowTotal = $rowTotal + $row[$i];
													
							// Replace zeros with dashes for out of range items.
							if ($dt < $dtb || $dt >= $dte) $row[$i] = "--"; 	

						}  // end of not Group Heading or Item Name
					} // end of for for row data update.
					
					// Add the Total column.
					$row['Total'] = $rowTotal;
					// Capture the total entered for the year.
					if ($x == 1) $totalEntered = $rowTotal;
					
					// Compute Pct of Entered for each item.
					if ($totalEntered > 0) {
						$row['Pct'] = number_format((round($rowTotal/$totalEntered, 3) * 100), 1); 
					} else {
						$row['Pct'] = 0;
					}
					
					// Get the system-wide number.  Must be done before fixing exceptions, below.		
					$sql2 = "SELECT (COUNT(ord_id) / " . $system_orders . ") AS `System` FROM orders "
						.	"WHERE " . $fld . " IS NOT NULL"
						.	' AND YEAR(' . $fld . ') = ' . $y;
					if ($whr > '')	$sql2 .= " AND " . $whr;
					if ($grp > '') {
						$sql2 .= " AND `" . $grp . '` = "' . $row['Item Name'] . '"';
					}
									
					$qry2 = mysqli_query($conn, $sql2);
					if (!$qry2) {
						$err = "Query for '" . $fld . "' ";
						if ($grp > '') $err .= ' and ' . $grp . ' = ' . $row['Item Name'] . ' ';
						$err .= "for year " . $y . " failed:<br>&nbsp;&nbsp;"
							.	mysqli_error($conn) . '<br>SQL was: ' . $sql2;
						mysqli_close($conn);
						return array();	
					} else {
						// Don't add to array until after client percentage is done.
						$row2 = mysqli_fetch_row($qry2);
						$row['System Average'] = round($row2[0], 3) * 100;
						mysqli_free_result($qry2);
					}
					
					// Fix exceptions.
					if ($row['Group Heading'] == "Output Media") {
						if ($row['Item Name'] == "N") $row["Item Name"] = "Electronic";
						else $row["Item Name"] = "Printed";
					}
					if ($row['Group Heading'] == "Order Origin" && $row['Item Name'] != "ADI") {
						if ($row['Item Name'] == "FPO") $row["Item Name"] = "Client";
						else $row["Item Name"] = "Public";
					}
					
					// Save the row to the array.
					$prtAry[] = $row;		
					
				} // end of while for records returned
				mysqli_free_result($qry);
							
			} // end of good records returned
		} // end of for x

	} // end for y	
	
	mysqli_close($conn);
	return($prtAry);
}

?>