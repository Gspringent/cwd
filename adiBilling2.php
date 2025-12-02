<?php
include_once("adiInclude.php");
SessionSet(false, "adiBilling2");
/*
	NOTE! Neither Public Users nor Clients should never be on this page.
	
    2023-06-24
        Switch CMG to regular monthly billing.
        Drop FCM from list.
	2022-11-02
		Temporarily show FCM in stmt list.
	2022-09-23
		Selector for statements changing to CMG-TX when CMG-NV selected. Result of only
		  testing on 1st 3 characters of code, not of id. Changed query to only fetch
		  active clients for pull-down list.
	2021-08-11
		Dropped tests on ord_posted_time, which is being eliminated. These were changed
		  to test on ord_delivered_time. Note that ord_delivered_time is set the first
		  time order is delivered and not updated afterwards.
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2020-04-11
		Added logic to add one month if 10th or 25th billing is selected.
	2018-06-04
		Added new field recap_misc_trans to table cam_recap_data.  This field is loaded
		  with sum of miscellaneous transactions - those whose description does NOT start
		  with "payment" or "net of orders".  New field will only be used on the 
		  Supplemental Report.
	2018-04-13
		There were both negative and positive values in the cam_recap_data table representing
		  the few payments we have made to PMC (495). The logic for the Supplemental report
		  was assuming that those values were always positive, causing balance errors on the
		  report that only showed up the month after we paid them.
		All of those values are now negative.  The query that adds the records to the recap
		  table from the transactions table no longer does the "*-1", (meaning they are
		  negative in the recap table, too) and the routine that creates the Supplemental 
		  was adjusted to expect them that way.
	2017-08-02
		Added SessionSet(), verified/fixed all window.location.replace, removed
			any SessionLink due to using global $sid.
	2017-03-21
		Bruce checked for PHP 7 changes.  None needed.
	2016-08-26
		Added CMG San Antonio, number 573, to CMG logic.
	2015-09-10
		Updated mysql_ functions.
	2015-07-31
		Made statement window larger when it opens.
		
	2016-06-23
		Added session_write_close().
		
	2015-05-26
		Made Date field for posting payments longer.
		Defaulted Check # field to "EFT".
		
	2015-03-06 00:03:24 - Processed by HTML_to_CSS.
	2015-02-26 21:02:09 - Processed by HTML_to_CSS.
*/

if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser window and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("Invalid user type.");

// Get user type.
$ut = $_SESSION['sn_user_type'];
if (!$ut == "System Admin") 			die("This page is for system admins only.");

// Navigation
PagePut("adiBilling2.php");

$err = '';
$msg = '';
$lnk = '';
$action 		= NullPost('action');
$view 			= NullPost('view', 'tblPayments');
$startDate 		= '';
$thruDate		= '';
$endDate 		= '';  // calculated each pass.
$orderstobill	= 0;
$orderstoprint	= 0;
$ordersforcam	= 0;
$askNoData		= NullPost('askNoData', "Y");
$period			= NullPost('period', "EOM");
$rptDate		= NullPost('rptDate');
$billCAM 		= NullPost('billCAM', -1);

$pmtAmt			= NullPost('pmtAmt');
$pmtCkNum		= CleanText(NullPost('pmtCkNum', "EFT"));
$pmtClient		= NullPost('pmtClient', -1);
$pmtDate		= NullPost('pmtDate', date('Y-m-d', time()));
$pmtDesc		= CleanText(NullPost('pmtDesc'));
$pmtType		= NullPost('pmtType', "To");

$rptCAM			= NullPost('rptCAM', 'All');
$invoiceID		= NullPost('invoiceID', 0);
$invoice		= NullPost('invoice');

$transClient	= NullPost('transClient', 0);
$transMonth		= NullPost('transMonth', -1);
$transYear		= NullPost('transYear', date('Y', time()));

$aryMonths = array(-1=>"???", 0=>"All", 1=>"Jan", 2=>"Feb", 3=>"Mar", 4=>"Apr", 5=>"May", 6=>"Jun", 
					7=>"Jul", 8=>"Aug", 9=>"Sep", 10=>"Oct", 11=>"Nov", 12=>"Dec");
	
$aryInvoices = array();

if ($view == 'tblStatements') {
	$directory = $siteroot . '/billing/';
	$fileslist = glob($directory . "*.pdf");
	foreach($fileslist as $entry) {
		$entry = basename($entry, ".pdf");
		if ($rptCAM == 'All') {
			$aryInvoices[] = $entry;
		} else {		
			if (substr($entry, 0, 3) == $rptCAM) $aryInvoices[] = $entry;
		}
	}
	rsort($aryInvoices);
}

if ($pmtAmt > '') $pmtAmt = TextToNumber($pmtAmt);

if (isset($_POST['billYear'])) $billYear = $_POST['billYear'];
else $billYear = date('Y', time());

if (isset($_POST['billMonth'])) {
	$billMonth = $_POST['billMonth'];
} else {
	$billMonth = date('m', time()) - 1;
	if ($billMonth == 0) {
		$billMonth = 12;
		$billYear = $billYear - 1;
	}
}

$conn = ConnectDB();

if ($period == "EOM") {
	$sd = "01";
	// $ed must be calculated.
	$ed = "00";
} elseif ($period == "10th") {
	$sd = "26";
	$ed = "10";
} elseif ($period == "25th") {
	$sd = "11";
	$ed = "25";
} else {
	// it's Custom -- Add logic later.  Default for now.
	$sd = date('d', time());
	$ed = date('d', time());
}

if ($period == "EOM") {
	$startDate 	= date("Y-m-d", strtotime($billYear . "-" . $billMonth . "-" . $sd));
	$thruDate 	= date("Y-m-d", strtotime($startDate . " + 1 month"));
	$thruDate 	= date("Y-m-d", strtotime($thruDate . " - 1 day")); 
} elseif ($period == "10th") {
	$startDate 	= date("Y-m-d", strtotime($billYear . "-" . $billMonth . "-" . $sd . " - 1 month"));
	$thruDate 	= date("Y-m-d", strtotime($billYear . "-" . $billMonth . "-" . $ed)); 
} else {
	$startDate 	= date("Y-m-d", strtotime($billYear . "-" . $billMonth . "-" . $sd));
	$thruDate 	= date("Y-m-d", strtotime($billYear . "-" . $billMonth . "-" . $ed)); 
}
$endDate = date("Y-m-d", strtotime($thruDate . " + 1 day")); 

// Validate input. -- Done by javascript.

// If requested, unclose the selected period.
if ($err == '' && $msg == '' && $action == 'unclose') {
	// verify that there has not been a closing since the selected period.
	$sql = "SELECT * FROM cam_balances ";
/*
	if ($period == "10th" || $period == "25th") {
		$sql .= "WHERE bal_cam = 492 OR bal_cam = 573";
	} else {
		$sql .= "WHERE NOT bal_cam = 492 AND NOT bal_cam = 573";
	}
*/
	$sql .= " ORDER BY bal_date DESC";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve last closing date:<br>" . mysqli_error($conn) . '<br>SQL: ' . $sql;
		$action = "error";
		
	} elseif (mysqli_num_rows($qry) == 0) {
		$msg = "No balance information records returned.  Cannot unclose period.";
		$action = '';
		mysqli_free_result($qry);

	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		$lastbal = date("Y-m-d", strtotime($bal_date));
		if ($lastbal > $thruDate) {
			$msg = "Can't unclose " . $thruDate . ".  It is not the most recent closing. \\n";
			$action = '';
		} else {
			// remove the date from balances, transactions, recap and orders.
			$sql = "DELETE FROM cam_balances WHERE DATE(bal_date) = '" . $thruDate . "'";
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$err = "Could not remove last balance records:<br>" . mysqli_error($conn) . '<br>SQL: ' . $sql;
				$action = "error";
			} else {
				// update the order records.
				$sql = "UPDATE orders SET ord_billed_time = NULL "
					.  "WHERE DATE(ord_billed_time) = '" . $thruDate . "'";
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					$err = "Could not remove billed date from orders:<br>" . mysqli_error($conn) 
						. '<br>SQL: ' . $sql 
						. '<br><b>DO NOT ATTEMPT FURTHER BILLING UNTIL THIS IS RESOLVED!</b>';
					$action = "error";
				} else {
					// delete the period total transactions.
					$sql =	"DELETE FROM transactions "
						.	"WHERE trans_billed_date = '" . $thruDate . "'"
						.	' AND (trans_desc = "Net of Orders Billed This Period"'
						.	' OR trans_desc = "Net of Orders Cancelled This Period")';
					$qry = mysqli_query($conn, $sql);
					if (!$qry) {
						$err = "Could not delete period totals records:<br>" . mysqli_error($conn) 
							. '<br>SQL: ' . $sql 
							. '<br><b>DO NOT ATTEMPT FURTHER BILLING UNTIL THIS IS RESOLVED!</b>';
						$action = "error";
					} else {
						// update the transactions.
						$sql = "UPDATE transactions SET trans_billed_date = NULL "	
							.	"WHERE trans_billed_date = '" . $thruDate . "'";
						$qry = mysqli_query($conn, $sql);
						if (!$qry) {
							$err = "Could not remove billed date from transactions:<br>" . mysqli_error($conn) 
								. '<br>SQL: ' . $sql 
								. '<br><b>DO NOT ATTEMPT FURTHER BILLING UNTIL THIS IS RESOLVED!</b>';
							$action = "error";
							
						} else {
							$sql = "DELETE FROM cam_recap_data WHERE recap_date = '" . $thruDate . "'";
							$qry = mysqli_query($conn, $sql);
							if (!$qry) {
								$err = "Could not remove recap records:<br>" . mysqli_error($conn) 
									. '<br>SQL: ' . $sql 
									. '<br><b>DO NOT ATTEMPT FURTHER BILLING UNTIL THIS IS RESOLVED!</b>';
								$action = "error";
							
							} else {
								$msg .= "The 'unclose' for " . $thruDate . " was successful.  \\n";
								$action = '';
							} // end of good recap delete
						} // end of good update of transactions.
					} // end of delete 'net total' record.
				} // end of good update of orders
			} // end of test for valid balance date
		} // end of good query for deleting balance records.
	} // end of good query to find last balance record.
} // end of unclose


if ($err == '' && $msg == '' && $action == 'billit') {
	// This will update all orders that were entered and delivered any time before the 
	//	end of the period, but not yet billed.
	
	$endDate = date('Y-m-d', strtotime($thruDate . " + 1 day"));
		
	$sql = "UPDATE orders SET ord_billed_time = '" . $thruDate . "' "
		.	"WHERE ord_billed_time IS NULL"
		.	" AND DATE(ord_entered_time) < '" . $endDate . "'" 
		.	" AND ord_delivered_time IS NOT NULL"
		.	" AND DATE(ord_delivered_time) < '" . $endDate . "'";
/*			
	if ($period == "10th" || $period == "25th") {
		$sql .= " AND (ord_cam = 492 OR ord_cam = 573)";
	} else {
		$sql .= " AND NOT ord_cam = 492 AND NOT ord_cam = 573";
	}
*/
	$qry = mysqli_query($conn, $sql);
	
	if (!$qry) {
		$err = "Failed when updating billed date in orders:<br>" . mysqli_error($conn) . '<br>'
			. 'SQL = ' . $sql . '<br><br><b>DO NOT CONTINUE WITH BILLING!</b>';
	} else {
		$msg .= 'Updated ' . mysqli_affected_rows($conn) . ' delivered orders with billed date of '
			. $thruDate . ". \\n";
	}
} // end of updating delivered orders

if ($err == '' && $action == 'billit') {
// This will update all orders that were cancelled any time before the 
//	end of the period, but not yet billed.
	$sql = "UPDATE orders SET ord_billed_time = '" . $thruDate . "' "
		.	"WHERE ord_billed_time IS NULL"
		.	" AND ord_cancelled_time IS NOT NULL"
		.	" AND DATE(ord_cancelled_time) < '" . $endDate . "'";
/*			
	if ($period == "10th" || $period == "25th") {
		$sql .= " AND (ord_cam = 492 OR ord_cam = 573)";
	} else {
		$sql .= " AND NOT ord_cam = 492 AND NOT ord_cam = 573";
	}
*/
	$qry = mysqli_query($conn, $sql);
	
	if (!$qry) {
		$err = "Failed when updating billed date for cancelled orders:<br>" . mysqli_error($conn) . '<br>'
			. 'SQL = ' . $sql . '<br><br><b>DO NOT CONTINUE WITH BILLING!</b>';
	} else {
		$msg .= 'Updated ' . mysqli_affected_rows($conn) . ' cancelled orders with billed date of '
			. $thruDate . ". \\n";
	}
} // end of updating cancelled orders.

if ($err == '' && $action == 'billit') {
// Insert the "total for period" records into transactions.
// Don't include cancelled orders.  They are done below.
	$txtDate = date('M j, Y', strtotime($startDate)) . " - " . date('M j, Y', strtotime($thruDate));
	
	$sql =	"INSERT INTO transactions "
		.	"( trans_cam, trans_time, trans_by, trans_desc, trans_amount, trans_reference )"
		.	" SELECT ord_cam, '" . $thruDate . " 23:59:58', " . '"SYSTEM", "Net of Orders Billed This Period",'
		.	' SUM(ord_net_amount), CONCAT("", COUNT(*), " Orders") '
		.	"FROM orders "
		.	"WHERE DATE(ord_billed_time) = '" . $thruDate . "'"
		.	" AND (ord_cancelled_time IS NULL OR DATE(ord_cancelled_time) >= '" . $endDate . "')";
/*
	if ($period == "10th" || $period == "25th") {
		$sql .= " AND (ord_cam = 492 OR ord_cam = 573)";
	} else {
		$sql .= " AND NOT ord_cam = 492 AND NOT ord_cam = 573";
	}
*/
	$sql .=	" GROUP BY ord_cam";
	$qry = mysqli_query($conn, $sql);
	
	if (!$qry) {
		$err = "Failed when inserting 'Net total for period' transactions:<br>" . mysqli_error($conn) . '<br>'
			. 'SQL = ' . $sql . '<br><br><b>DO NOT CONTINUE WITH BILLING!</b>';
	} else {
		$msg .= 'Added ' . mysqli_affected_rows($conn) . " transactions for Net total for period. \\n";
	}
}

// Insert transaction for previously-billed cancelled orders.
if ($err == '' && $action == 'billit') {
	// 2 queries are needed.  One for cancelled orders that were billed/paid previously
	// and a second one for orders cancelled this period that may have an amount due
	// to client or to us for services already rendered.
	$aryCancelled = array();
	$aryCancelledNum = array();
	
	// previously billed.
	$sql = "SELECT ord_cam AS `cam`, "
		.	'SUM(IF(ord_payment_method = "Credit Card", (ord_share_cam *-1), ord_share_us)) AS `amt1`, '
		.	'COUNT(*) AS `num1` '
		.	"FROM orders "
		.	"WHERE ord_cancelled_time IS NOT NULL"
		.	" AND DATE(ord_cancelled_time) >= '" . $startDate . "'"
		.	" AND DATE(ord_cancelled_time) < '" . $endDate . "'"
		.	" AND ord_billed_time IS NOT NULL"
		.	" AND DATE(ord_billed_time) < '" . $thruDate . "'";
/*		
	if ($period == "10th" || $period == "25th") {
		$sql .= " AND (ord_cam = 492 OR ord_cam = 573)";
	} else {
		$sql .= " AND NOT ord_cam = 492 AND NOT ord_cam = 573";
	}
*/
	$sql .=	" GROUP BY ord_cam";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when calculating amount for previously-billed cancelled orders:<br>" 
			. mysqli_error($conn) . '<br>'
			. 'SQL = ' . $sql . '<br><br><b>DO NOT CONTINUE WITH BILLING!</b>';
	} else {
		$prevCancelled = 0;
		while($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			$aryCancelled[$cam] = $amt1;
			$aryCancelledNum[$cam] = $num1;	
			$prevCancelled = $prevCancelled + $num1;
		}
		mysqli_free_result($qry);
		$msg .= 'There were ' . $prevCancelled . " previously-billed orders cancelled this period. \\n";
		
		// now get the total for unbilled cancelled orders. Note that the amounts are not times -1
		$sql = "SELECT ord_cam AS `cam`, SUM(ord_net_amount) AS `amt2`, COUNT(*) AS `num2` "
			.	"FROM orders "
			.	"WHERE ord_cancelled_time IS NOT NULL"
			.	" AND DATE(ord_cancelled_time) >= '" . $startDate . "'"
			.	" AND DATE(ord_cancelled_time) < '" . $endDate . "'"
			.	" AND ord_billed_time IS NOT NULL"
			.	" AND DATE(ord_billed_time) = '" . $thruDate . "'";
/*			
		if ($period == "10th" || $period == "25th") {
			$sql .= " AND (ord_cam = 492 OR ord_cam = 573)";
		} else {
			$sql .= " AND NOT ord_cam = 492 AND NOT ord_cam = 573";
		}
*/
		$sql .=	" GROUP BY ord_cam";
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed when calculating amount for unbilled cancelled orders:<br>" 
				. mysqli_error($conn) . '<br>'
				. 'SQL = ' . $sql . '<br><br><b>DO NOT CONTINUE WITH BILLING!</b>';

		} else {
			$nowCancelled = 0;
			while($row = mysqli_fetch_assoc($qry)) {
				extract($row);
				// see if cam is already in the array
				if (array_key_exists($cam, $aryCancelled)) {
					$aryCancelled[$cam] = $aryCancelled[$cam] + $amt2;
				} else {
					$aryCancelled[$cam] = $amt2;
				}
				if (array_key_exists($cam, $aryCancelledNum)) {
					$aryCancelledNum[$cam] = $aryCancelledNum[$cam] + $num2;
				} else {
					$aryCancelledNum[$cam] = $num2;
				}
				$nowCancelled = $nowCancelled + $num2;
			}
			mysqli_free_result($qry);
			$msg .= 'There were ' . $nowCancelled . " orders cancelled this period. \\n";
			
			// Finally, insert the transaction records.
			$x = 0;
			foreach($aryCancelled as $cam => $amt) {
				if ($amt != 0) {
					$sql =	"INSERT INTO transactions "
						.	"( trans_cam, trans_time, trans_by, trans_desc, trans_amount, trans_reference ) "
						.	" VALUES ( "
						.	$cam . ", '" . date('Y-m-d H:i:s', strtotime($thruDate . " 23:59:59")) . "', "
						.	'"SYSTEM", "Net of Orders Cancelled This Period", '
						.	$amt . ', "' . $aryCancelledNum[$cam] . ' Orders" )';
					
					$qry = mysqli_query($conn, $sql);
					if (!$qry) {
						$err = "Failed when inserting cancelled orders transaction for CAM "
							.  $cam . ":<br>" . mysqli_error($conn) . '<br>'
							. 'SQL = ' . $sql . '<br><br><b>DO NOT CONTINUE WITH BILLING!</b>';
						break;
					} else {
						$x++;
					}
				}
			}
			if ($err == '') {
				$msg .= 'Added ' . $x . " transactions for cancelled orders in this period. \\n";
			}
		}
	}
}

if ($err == '' && $action == 'billit') {
// Close the transactions.
	$sql = "UPDATE transactions SET trans_billed_date = '" . $thruDate . "' "
		.  "WHERE trans_billed_date IS NULL"
		.	" AND DATE(trans_time) < '" . $endDate . "'";
/*		
	if ($period == "10th" || $period == "25th") {
		$sql .= " AND (trans_cam = 492 OR trans_cam = 573)";
	} else {
		$sql .= " AND NOT trans_cam = 492 AND NOT trans_cam = 573";
	}
*/
	$qry = mysqli_query($conn, $sql);
	
	if (!$qry) {
		$err = "Failed when updating billed date in transactions:<br>" . mysqli_error($conn) . '<br>'
			. 'SQL = ' . $sql . '<br><br><b>DO NOT CONTINUE WITH BILLING!</b>';
	} else {
		$msg .= 'Updated ' . mysqli_affected_rows($conn) . ' transactions with billed date of '
			. $thruDate . ". \\n";
	}
}

if ($err == '' && $action == 'billit') {
// Calculate and load the new clent balances.	
	// Set up arrays to receive balances and charges/credits.
	$cam_balances 	= array();	
		// key is cam_id, sub-array is
		// [0] is previous balance
		// [1] is orders total	NO LONGER USED
		// [2] is trans total
		// [3] is active/not
	
	// Load arrays with full list of cams, active or not.
	$sql = "SELECT cam_id, cam_active FROM cam";
/*
	if ($period == "10th" || $period == "25th") {
		$sql .= " WHERE cam_id = 492 OR cam_id = 573";
	} else {
		$sql .= " WHERE NOT cam_id = 492 AND NOT cam_id = 573";
	}
*/
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when retrieving client list:<br>" . mysqli_error($conn) . '<br>'
			. 'SQL = ' . $sql . '<br><br><b>DO NOT CONTINUE WITH BILLING!</b>';
	} else {
		while ($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			$cam_balances[$cam_id] = array(0, 0, 0, $cam_active);
		}
		mysqli_free_result($qry);
	}
}

if ($err == '' && $action == 'billit') {		
// Calculate and load the new clent balances.
	// Get the last previous balances.
	// Because there are multiple records for each cam, individual queries must be done.
	foreach ($cam_balances as $key => $ary) {
		$sql =	"SELECT bal_cam, bal_amt FROM cam_balances "
			.	"WHERE bal_cam = " . $key 
			.	" ORDER BY bal_date DESC";		// last balance first
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed when retrieving last balance for client " . $key . ":<br>" 
				. mysqli_error($conn) . '<br>SQL = ' . $sql 
				. '<br><br><b>DO NOT CONTINUE WITH BILLING!</b>';
			break;	
		} elseif (mysqli_num_rows($qry) > 0) {	
			$row = mysqli_fetch_assoc($qry);
			extract($row);
			$cam_balances[$bal_cam][0] = $bal_amt;
			mysqli_free_result($qry);
		} else {
			mysqli_free_result($qry);
		}
	}
}

if ($err == '' && $action == 'billit') {		
// now get the sum of the transactions.
	$sql =	"SELECT trans_cam, SUM(trans_amount) as amt "
		.	"FROM transactions WHERE ";
/*
	if ($period == "10th" || $period == "25th") {
		$sql .= "(trans_cam = 492 OR trans_cam = 573) AND ";
	} else {
		$sql .= "NOT trans_cam = 492 AND NOT trans_cam = 573 AND ";
	}
*/
	$sql .= "trans_billed_date = '" . $thruDate . "' "
		.	"GROUP BY trans_cam";
				
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when retrieving sum of transaction amounts:<br>" . mysqli_error($conn) . '<br>'
			. 'SQL = ' . $sql . '<br><br><b>DO NOT CONTINUE WITH BILLING!</b>';
		$action = 'error';
	} else {
		while ($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			$cam_balances[$trans_cam][2] = $amt;
		}
		mysqli_free_result($qry);
	}
}

if ($err == '' && $action == 'billit') {

//echo "Before: " . print_r($cam_balances, true);
		
	// Now, add together and insert new balances record.
	foreach($cam_balances as $id => $ary) {
		
		$newBal = $ary[0] + $ary[1] + $ary[2];
		
		if ($ary[0] == 0 && $ary[1] == 0 && $ary[2] == 0 && $ary[3] == "N")	{
			// no activity this period, not active. Don't update.
		} else {
			// add the new balance record.
			$sql =	"INSERT INTO cam_balances ( bal_cam, bal_date, bal_amt ) "
				.	"VALUES ( " . $id . ", '" . $thruDate . "', " . $newBal . " )";
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$err = "Failed when updating balance for client " . $id . ":<br>" 
					. mysqli_error($conn) . '<br>' . 'SQL = ' . $sql 
					. '<br><br><b>SOME CLIENT BALANCES ARE INCORRECT!</b>'
					. '<br><b>DO NOT CONTINUE WITH BILLING!</b>';
				break;
			} 
					
		} // end of else for updating balances.
	} // end of for for updating balances.
	
	if ($err == '') {
		$msg .= "Client balances were successfully updated.\\n";
	} // end of suuccessful insert of new balance records.
}

/*
	This part gets the current period's gross sales by report and other items, and
	inserts those records (one for each CAM) into the new cam_recap_data table.
	Those records are then updated with the Discounts data and any payments by/to
	ADI for the client.  
*/
// Begin by inserting one of each kind of record (S & A) for each client being closed.
if ($err == '' && $action == 'billit') {
	foreach ($cam_balances as $i => $ary) {
		$sql = "INSERT INTO cam_recap_data (recap_cam, recap_date, recap_type) "
			.	"VALUES ( " . $i . ", '" . $thruDate . "', 'S')";
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed when inserting 'S' recap record for client " . $i . ":<br>" . mysqli_error($conn);
			$action = '';
			break;
		}
		$sql = "INSERT INTO cam_recap_data (recap_cam, recap_date, recap_type) "
			.	"VALUES ( " . $i . ", '" . $thruDate . "', 'A')";
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed when inserting 'A' recap record for client " . $i . ":<br>" . mysqli_error($conn);
			$action = '';
			break;
		}
	}
}

// Get sales numbers and update the table.
if ($err == '' && $action == 'billit') {
	$sql =  'CREATE TEMPORARY TABLE `sales` '
		.	'SELECT ord_cam AS sales_cam, '
		.	"'" . $thruDate . "' AS sales_date, "
		.	'"S" AS sales_type, '
		.	"COUNT(*) AS sales_ords, "
		.	"SUM(ord_fee_report) AS sales_basic, "
		.	"SUM(ord_fee_total - ord_fee_report) AS sales_addl, "
		.	"SUM(ord_fee_total) AS sales_result, "
		.	"SUM(ord_fee_total) AS sales_total, "
		.	"SUM(IF(ord_net_amount > 0, ord_net_amount, 0)) AS sales_adi2cam, "
		.	"SUM(IF(ord_net_amount < 0, (ord_net_amount * -1), 0)) AS sales_cam2adi, " 
		.	"SUM(ord_net_amount) AS sales_net "
		.	"FROM orders "
		.	"WHERE ord_billed_time = " . date('Ymd', strtotime($thruDate))
		.	" AND (ord_cancelled_time IS NULL OR ord_cancelled_time >= " . date('Ymd', strtotime($endDate)) . ") "
		.	"GROUP BY ord_cam";
	// Test for CMG is not needed due to using billed date.	
	$qry = mysqli_query($conn, $sql);
	
	if (!$qry) {
		$err = "Failed to retrieve recap data from orders:<br>" . mysqli_error($conn)
			. "<br>SQL: " . $sql;
		$action = '';
	} else {
		
		$sql =	"UPDATE cam_recap_data "
			.	"INNER JOIN `sales` ON recap_cam = sales_cam AND recap_date = sales_date "
			.	"SET recap_ords = sales_ords,"
			.	" recap_basic = sales_basic,"
			.	" recap_addl = sales_addl,"
			.	" recap_result = sales_result,"
			.	" recap_total = sales_total,"
			.	" recap_adi2cam = sales_adi2cam,"
			.	" recap_cam2adi = sales_cam2adi,"
			.	" recap_net = sales_net " 
			.	'WHERE recap_type = "S"';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed to update recap sales data:<br>" . mysqli_error($conn)
				. "<br>SQL: " . $sql;
			$action = '';
		} else {
			$sql = "DROP TEMPORARY TABLE `sales`";
			$qry = mysqli_query($conn, $sql);
			$msg .= "Recap sales successfully updated.\\n";
		}
	}
}

// Add the payments made this period.
if ($err == '' && $action == 'billit') {
	$sql = "CREATE TEMPORARY TABLE `pmts` "
		. "SELECT trans_cam, trans_billed_date, "
		. "SUM( IF( trans_amount < 0, trans_amount, 0 ) ) AS byADI, "
		. "SUM( IF( trans_amount > 0, trans_amount, 0 ) ) AS byCAM "
		. "FROM transactions "
		. "WHERE trans_billed_date IS NOT NULL AND trans_billed_date = " . date('Ymd', strtotime($thruDate))
		. ' AND trans_desc LIKE "payment%" '
		. 'GROUP BY trans_cam';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed to create payments info for recap:<br>" . mysqli_error($conn)
			. "<br>SQL: " . $sql;
		$action = '';
	} else {
		$sql =	"UPDATE cam_recap_data "
			.	"INNER JOIN pmts ON recap_cam = trans_cam AND recap_date = trans_billed_date "
//			.	"SET recap_adi_paid = byADI * -1, recap_adi_received = byCAM "
			.	"SET recap_adi_paid = byADI, recap_adi_received = byCAM "
			.	'WHERE recap_type = "S"';
		$qry = mysqli_query($conn, $sql);
		
		if (!$qry) {
			$err = "Failed when updating payments info for recap:<br>" . mysqli_error($conn)
				. "<br>SQL: " . $sql;
			$action = '';
		} else {
			$sql = "DROP TEMPORARY TABLE `pmts`";
			$qry = mysqli_query($conn, $sql);
			$msg .= "Recap payments successfully updated.\\n";
		}
	}
}

// Add the misc transactions.
// Added to code 2018-06-04.
if ($err == '' && $action == 'billit') {
	$sql = "CREATE TEMPORARY TABLE `pmts` "
		. "SELECT trans_cam, trans_billed_date, "
		. "SUM(trans_amount) AS misc "
		. "FROM transactions "
		. "WHERE trans_billed_date IS NOT NULL AND trans_billed_date = " . date('Ymd', strtotime($thruDate))
		. ' AND NOT trans_desc LIKE "payment%" '
		. ' AND NOT trans_desc LIKE "net of orders%" '
		. 'GROUP BY trans_cam';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed to create misc transactions info for recap:<br>" . mysqli_error($conn)
			. "<br>SQL: " . $sql;
		$action = '';
	} else {
		$sql =	"UPDATE cam_recap_data "
			.	"INNER JOIN pmts ON recap_cam = trans_cam AND recap_date = trans_billed_date "
//			.	"SET recap_adi_paid = byADI * -1, recap_adi_received = byCAM "
			.	"SET recap_misc_trans = misc "
			.	'WHERE recap_type = "S"';
		$qry = mysqli_query($conn, $sql);
		
		if (!$qry) {
			$err = "Failed when updating misc transactions info for recap:<br>" . mysqli_error($conn)
				. "<br>SQL: " . $sql;
			$action = '';
		} else {
			$sql = "DROP TEMPORARY TABLE `pmts`";
			$qry = mysqli_query($conn, $sql);
			$msg .= "Recap misc transactions successfully updated.\\n";
		}
	}
}

// Add the discount info
//echo 'Start=' . $startDate . " Thru=" . $thruDate . " End=" . $endDate;

if ($err == '' && $action == 'billit') {
	$sql =	"CREATE TEMPORARY TABLE `dis` "
		.	"SELECT dis_cam, DATE('" . $thruDate . "') AS dis_date, "
		.	"COUNT(*) as dis_num, "
		.	"SUM(dis_report) AS dis_reports, "
		.	"SUM(dis_total - dis_report) AS dis_other, "
		.	"SUM(dis_total) AS dis_amt "
		.	"FROM discounts "
		.	"WHERE DATE(dis_time) >= " . date('Ymd', strtotime($startDate)) 
		.	" AND DATE(dis_time) < " . date('Ymd', strtotime($endDate))
		.	" GROUP BY dis_cam";
	$qry = mysqli_query($conn, $sql);
	
	if (!$qry) {
		$err = "Failed retrieving discount info for recap:<br>" . mysqli_error($conn)
			. "<br>SQL: " . $sql;
		$action = '';
	} else {
		$sql =	"UPDATE cam_recap_data "
			.	"INNER JOIN dis ON recap_cam = dis_cam AND recap_date = dis_date "
			.	"SET recap_discounts = dis_amt * -1,"
			.	" recap_result = recap_result + dis_amt,"
			.	" recap_basic = recap_basic + dis_reports, "
			.	" recap_addl = recap_addl + dis_other "
			.	'WHERE recap_type = "S"';
		$qry = mysqli_query($conn, $sql);
		
		if (!$qry) {
			$err = "Failed when updating discounts info for recap:<br>" . mysqli_error($conn)
				. "<br>SQL: " . $sql;
			$action = '';
		} else {					
			$sql = "DROP TEMPORARY TABLE `dis`";
			$qry = mysqli_query($conn, $sql);
			$msg .= "Recap discounts successfully updated.\\n";
		}
	}
}

/*
	This part gets the current period's adjustments, and updates the "A" records (one for each CAM) 
	in the new cam_recap_data table. Adjustments are based upon only the "cancelled" orders.
*/
if ($err == '' && $action == 'billit') {
	// Must get from orders table so that charges/shares data can be detailed.
	$sql =  'CREATE TEMPORARY TABLE `adj` '
		.	'SELECT ord_cam AS adj_cam, '
		.	"'" . $thruDate . "' AS adj_date, "
		.	"COUNT(*) AS adj_ords, "
		.	"SUM(ord_fee_report) AS adj_basic, "
		.	"SUM(ord_fee_total - ord_fee_report) AS adj_addl, "
		.	"SUM(ord_fee_total) AS adj_result, "
		.	"SUM(ord_fee_total) AS adj_total, "
		.	"SUM(IF(ord_net_amount > 0, 0, ord_net_amount)) AS adj_adi2cam, "
		.	"SUM(IF(ord_net_amount < 0, 0, ord_net_amount)) AS adj_cam2adi, " 
		.	"SUM(ord_net_amount) AS adj_net "
		.	"FROM orders "
		.   "WHERE ord_billed_time IS NOT NULL"
		.	" AND DATE(ord_billed_time) < " . date('Ymd', strtotime($startDate))
		.	" AND ord_cancelled_time IS NOT NULL"
		.	" AND ord_cancelled_time >= " . date('Ymd', strtotime($startDate))
		.	" AND ord_cancelled_time < "  . date('Ymd', strtotime($endDate))
		.	" GROUP BY ord_cam";
	$qry = mysqli_query($conn, $sql);

	if (!$qry) {
		$err = "Failed when retrieving adjustments info for recap:<br>" . mysqli_error($conn)
			. "<br>SQL: " . $sql;
		$action = '';
	
	} else {
		
		$sql =	"UPDATE cam_recap_data "
			.	"INNER JOIN `adj` ON recap_cam = adj_cam AND recap_date = adj_date "
			.	"SET recap_ords = adj_ords,"
			.	" recap_basic = adj_basic * -1,"
			.	" recap_addl = adj_addl * -1,"
			.	" recap_result = adj_result * -1,"
			.	" recap_total = adj_total * -1,"
			.	" recap_adi2cam = adj_adi2cam * -1,"
			.	" recap_cam2adi = adj_cam2adi * -1,"
			.	" recap_net = adj_net * -1 " 
			.	'WHERE recap_type = "A"';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed when updating adjustments info for recap:<br>" . mysqli_error($conn)
				. "<br>SQL: " . $sql;
			$action = '';
		} else {
			$sql = "DROP TEMPORARY TABLE `adj`";
			$qry = mysqli_query($conn, $sql);
			$msg .= "Recap adjustments successfully updated.\\n";
		}
	}
}

/*
	ADJUSTMENTS ARE NOW ONLY CANCELLED ORDERS. MISC TRANSACTIONS ARE TOTALED ABOVE.
	
// Add misc. adjustments to A record.  Get from transactions.
//  Add data to orders, adi2cam, cam2adi and net.
if ($err == '' && $action == 'billit') {
	$sql = "CREATE TEMPORARY TABLE `adj` "
		. "SELECT trans_cam AS adj_cam, "
		. "trans_billed_date AS adj_date, "
		. "COUNT(*) AS adj_count, "
		. "SUM(trans_amount) AS adj_amt "
		. "FROM transactions "
		. "WHERE trans_billed_date IS NOT NULL AND trans_billed_date = " . date('Ymd', strtotime($thruDate))
		. ' AND NOT trans_desc LIKE "payment%" '
		. ' AND NOT trans_desc LIKE "net%" '
		. 'GROUP BY trans_cam';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed to create misc transactions info for recap:<br>" . mysqli_error($conn)
			. "<br>SQL: " . $sql;
		$action = '';
	} else {
		$sql =	"UPDATE cam_recap_data "
			.	"INNER JOIN adj ON recap_cam = adj_cam AND recap_date = adj_date "
			.	"SET recap_ords = recap_ords + adj_count,"
			.	" recap_adi2cam = recap_adi2cam + adj_amt,"
			.	" recap_net = recap_net + adj_amt " 
			.	'WHERE recap_type = "A"';
		$qry = mysqli_query($conn, $sql);
		
		if (!$qry) {
			$err = "Failed when updating payments info for recap:<br>" . mysqli_error($conn)
				. "<br>SQL: " . $sql;
			$action = '';
		} else {
			$msg .= "Recap misc. transactions successfully added.\\n";
			$sql = "DROP TEMPORARY TABLE `adj`";
			$qry = mysqli_query($conn, $sql);
			$action = '';
		}
	}
}
*/

// Calculate the number of closed, unbilled orders.
if ($err == '') {
	$sql = "SELECT COUNT(ord_id) FROM orders "
		.	"WHERE ord_delivered_time IS NOT NULL "
		.	"AND ord_billed_time IS NULL "
		.	"AND DATE(ord_delivered_time) < '" . $endDate . "'";
/*		
	if ($period == "10th" || $period == "25th") {
		$sql .= " AND (ord_cam = 492 OR ord_cam = 573)";
	} else {
		$sql .= " AND NOT ord_cam = 492 AND NOT ord_cam = 573";
	}
*/
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when counting unbilled orders:<br>" . mysqli_error($conn)
			. "<br>SQL: " . $sql;
		$action = '';
	} else {
		$row = mysqli_fetch_row($qry);
		$orderstobill = $row[0];
		mysqli_free_result($qry);
	}
}

// Calculate the number of invoice records for the period.
if ($err == '') {
	$sql = "SELECT COUNT(ord_id) FROM orders "
		.	"WHERE ord_billed_time IS NOT NULL "
		.	"AND DATE(ord_billed_time) = '" . $thruDate . "'";

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when counting total invoice records:<br>" . mysqli_error($conn)
			. "<br>SQL: " . $sql;
		$action = '';
	} else {
		$row = mysqli_fetch_row($qry);
		$orderstoprint = $row[0];
		mysqli_free_result($qry);
	}
}

// Calculate the number of invoice records for the period for the selected cam.
if ($err == '') {
	if ($billCAM > 0) {
		$sql = "SELECT COUNT(ord_id) FROM orders "
			.	"WHERE ord_billed_time IS NOT NULL "
			.	"AND DATE(ord_billed_time) = '" . $thruDate . "' "
			.	"AND ord_cam = " . $billCAM;
	
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed when counting total invoice records:<br>" . mysqli_error($conn)
				. "<br>SQL: " . $sql;
			$action = '';
		} else {
			$row = mysqli_fetch_row($qry);
			$ordersforcam = $row[0];
			mysqli_free_result($qry);
		}
	} else {
		$ordersforcam = 0;
	}
}

// Payments
if ($err == '' && $action == 'payment') {
	$ord_id = -1;
	$ord_ca = -1;
	
	if ($pmtCkNum > '') {
		if ($pmtType == "To") {
			$pmtCkNum = "Check # " . $pmtCkNum;
			$pmtAmt = $pmtAmt * -1;
		} elseif ($pmtType == "From" || is_numeric($pmtCkNum)) {
			$pmtCkNum = "Check # " . $pmtCkNum;
		} elseif ($pmtCkNum == strtoupper($pmtCkNum) && substr($pmtCkNum, 3, 1) == "_") {
			// It's probably an order number. If so, get the misc info.
			$sql = 'SELECT ord_id, ord_ca FROM orders WHERE ord_number = "' . $pmtCkNum . '"';
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				// ignore.  probably not an order number
			} elseif (mysqli_num_rows($qry) == 1) {
				$row = mysqli_fetch_assoc($qry);
				extract($row);
				mysqli_free_result($qry);
			}
		}
	}
	
	$sql =	"INSERT INTO transactions ( "
		.	"trans_cam, trans_ca, trans_ord, trans_time, trans_by, trans_desc, trans_reference, trans_amount ) "
		.	"VALUES ( "
		.	$pmtClient	. ", "
		.	$ord_ca . ", "
		.	$ord_id . ", "
		.	"'" . date('Y-m-d', strtotime($pmtDate)) . "', "
		.	'"' . $_SESSION['sn_user_name'] . '", '
		.	'"'	. $pmtDesc . '", '
		.	'"'	. $pmtCkNum . '", '
		.	'"' . $pmtAmt . '" )';
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when adding the transaction:<br>" . mysqli_error($conn)
			. "<br>SQL: " . $sql;
	} else {
		$msg = "The transaction was added.\\n";
		$pmtAmt = '';
		$pmtCkNum = 'EFT';
	}

	$action = '';
}

if ($action == "cancel") {
	$action = "goto";
	$lnk = PagePop();
}

mysqli_close($conn);

// Initialize session vars used for printing.
$_SESSION['rpt_action'] = 'print';
$_SESSION['rpt_begn']	= $startDate;
$_SESSION['rpt_thru']	= $thruDate;
$_SESSION['rpt_bfor']	= $endDate;
$_SESSION['rpt_cam']	= $billCAM;
$_SESSION['rpt_rpt']	= "Invoices";
$_SESSION['rpt_err']	= '';

//echo $startDate . ' ' . $thruDate . ' ' . $endDate;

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

<title>Client Billing</title>

<script src="adiInclude.js"></script>
<script src="calendar_db.js"></script>
<link rel="stylesheet" href="calendar.css">

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
table.blue
td
{ 
	border:none;
	font-family:Verdana, Geneva, sans-serif;
	font-size:12px
}
th 
{
	background-color:rgb(#a00000);
	border-color:rgb(#a00000);
	color:#FFF; 
	font-weight:bold;
	font-size:10px;
	text-align:left
}
</style>

<script type="text/javascript">
<!--hide

var msg = "<?php echo $msg;?>";
var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";

//alert(actn + ' ' + lnk);

if (msg > '') alert(msg);
if (actn == "goto" && lnk > '') window.location.replace(lnk);

function ChangedCAM(loading)
{
	var cam = document.getElementById('billCAM').value;
	var period = RadioGet(document.adiBilling2['period']);
	
	if (!(loading == "Y")) loading = "N";
	
	EnableAll(document.adiBilling2['period'],"","none");
	if (cam == -1) {
		document.getElementById('cmdPrint').disabled = true;
	} else {
		document.getElementById('cmdPrint').disabled = false;
	}

/*
	if (cam == 492 || cam == 573) {		// CMG
		if (period == "EOM") {
			OptionSet(document.adiBilling2['period'], "10th");
		}
		DisableOne(document.adiBilling2['period'], "EOM");
	} else 
*/
    if (cam > 0) {
		if (!(period == "EOM")) {
			OptionSet(document.adiBilling2['period'], "EOM");
		}
		DisableOne(document.adiBilling2['period'], "10th");
		DisableOne(document.adiBilling2['period'], "25th");
	}
	
	if (loading == "N") SubmitIt('');
}

function ChangedDate(flag)
{
	var period = RadioGet(document.adiBilling2['period']);
	var m = document.getElementById('billMonth').value;
	var y = document.getElementById('billYear').value;
	var monHold = m;
	var yearHold = y;
	var today = new Date();
	var dayNow = today.getDate();
	var monNow = today.getMonth() + 1;  // javascript months are 0 to 11
	var yearNow = today.getFullYear();
	
	m = parseInt(m);
	y = parseInt(y);
	monNow = parseInt(monNow);
	dayNow = parseInt(dayNow);
	yearNow = parseInt(yearNow);
	
	if (y > yearNow || (y == yearNow && m > monNow)) {
		alert("You can't select a date in the future.");
		OptionSet(document.adiBilling2['billMonth'], monNow);
		OptionSet(document.adiBilling2['billYear'], yearNow);
		return;
	}
	if (y == 2013 && m < 3) {
		alert("This program became effective in March, 2013.  Earlier dates cannot be processed.");
		OptionSet(document.adiBilling2['billMonth'], monNow);
		OptionSet(document.adiBilling2['billYear'], yearNow);
		return;
	}
	
	if (period == "EOM") {
		if (m == monNow && y == yearNow) {
			m = m - 1;
		}
	} else {
		if (m == (monNow - 1) && y == yearNow) {
			m = m + 1;
		}
	}
	
	if (m == 0) {
		m = 12;
		y = y - 1;
	} else if (m == 13) {
		m = 1;
		y = y + 1;
	}
	
	SelectSet(document.adiBilling2['billMonth'], '' + m);
	SelectSet(document.adiBilling2['billYear'], '' + y);
		
	SubmitIt('');
}

function ChangedInvoice()
{
	var doc = document.getElementById('invoice').value;
	var inv = parseInt(document.getElementById('invoiceID').value);
	
	if (doc == "* Select *") return;
	
	var rand = Math.floor((Math.random() * 1000) + 1);
	var url = "/billing/" + document.getElementById('invoice').value + ".pdf?rand=" + rand;
	
	pos = inv;
	while (pos >= 10) { pos = pos - 10; }
	pos = pos * 25;
	var posx = 50 + pos;
	var posy = 20 + pos;
	
	var opt = "status=0, menubar=1, toolbar=1, width=800, height=600, "
			+ "scrollbars=1, resizable=1, left=" + posx + ", top=" + posy;
	window.open (url, "docview" + inv, opt);
	
	document.getElementById('invoiceID').value = inv + 1;
}

function ChangedPmtAmt()
{
	var amt = StringToNumber(document.getElementById('pmtAmt').value, 2, "Y");
	document.getElementById('pmtAmt').value = amt;
	CheckPayment();
}

function ChangedPmtClient()
{
	document.getElementById('pmtAmt').focus();
	CheckPayment();
}

function ChangedPmtCopy()
{
	var txt = trim(document.getElementById('pmtCopy').value);
	var c = '';
	var bad = false;
	var ck = '';
	var amt = '';
	
	if (!(txt.length > 8)) return;
	
	// Example: # 1012 for $9,120.00
	// find "#" or digit
	for (i=0; i<txt.length; i++) {
		c = txt.substr(i,1);
		if (c == "#") {
			txt = trim(txt.substr(i+1));
			i = 0;
			break;
		} else if (!(c < "0") && !(c > "9")) {
			txt = txt.substr(i);
			i = 0;
			break;
		} else if (c == "$") {
			// only amount passed
			document.getElementById('pmtAmt').value = trim(txt.substr(i+1));
			return;
		}
	}
	if (i > 0) {
		alert("Couldn't find beginning of check number.");
		return;
	}
	
	// find next space
	for (i=0; i<txt.length; i++) {
		c = txt.substr(i,1);
		if (c == " ") {
			// found it!
			document.getElementById('pmtCkNum').value = txt.substr(0, i);
			txt = trim(txt.substr(i+1));
			i = 0;
			break;
		}
	}
	if (i>0) {
		alert("Couldn't find end of check number.");
		return;
	}
	// find $ or digit.
	for (i=0; i<txt.length; i++) {
		c = txt.substr(i,1);
		if (c == "$") {
			txt = trim(txt.substr(i+1));
			i=0;
			break;
		} else if (!c < "0" && !c > "9") {
			txt = trim(txt.substr(i));
			i=0;
			break;
		}
	}
	if (i > 0) {
		alert("Couldn't find beginning of amount.");
		return;
	}
	
	// read back to find first digit.
	for (i=txt.length - 1; i > -1; i = i - 1) {
		c = txt.substr(i,1);
		if (c == "$") {
			// it's bad
			break;
		} else if (!(c < "0") && !(c > "9")) {
			document.getElementById('pmtAmt').value = txt.substr(0, i+1);
			i=0;
			break;
		}
	}
	if (i < 0) {
		alert("Couldn't find end of amount.");
		return;
	}
		
	CheckPayment();
}

function ChangedPmtDate()
{
	var ctlVal = document.getElementById('pmtDate').value;
	if (ctlVal > '') {
	}
	document.getElementById('pmtAmt').focus();
	CheckPayment();
}

function ChangedPmtType()
{
	var typ = RadioGet(document.adiBilling2['pmtType']);	
	document.getElementById('pmtDesc').disabled = false;  // so it can be edited.
	document.getElementById('copyPmt1').style.display = "none";
	document.getElementById('copyPmt2').style.display = "none";
	document.getElementById('otherNote').style.display = "none";
	document.getElementById('reference').style.display = "none";
	document.getElementById('checknum').style.display = "none";
	document.getElementById('CkNumMsg').value = "(Number only, please.)";
	document.getElementById('descNote').style.display = "none";
	
	if (typ == "To") {
		document.getElementById('pmtDesc').value = "Payment by us to Client."
		document.getElementById('copyPmt1').style.display = "table-row";
		document.getElementById('copyPmt2').style.display = "table-row";
		document.getElementById('checknum').style.display = "table-cell";
	} else if (typ == "From") {
		document.getElementById('pmtDesc').value = "Payment received from Client."
		document.getElementById('checknum').style.display = "table-cell";
	} else {
		document.getElementById('pmtDesc').value = "";
		document.getElementById('otherNote').style.display = "table-row";
		document.getElementById('reference').style.display = "table-cell";
		document.getElementById('CkNumMsg').value = "(Order Number, etc.)";
		document.getElementById('descNote').style.display = "table-row";
	}
	
	if (typ == "Other") {
		document.getElementById('pmtDesc').disabled = false;
	} else {
		document.getElementById('pmtDesc').disabled = true;
	}
		
	document.getElementById('pmtAmt').focus();
	CheckPayment();
}

function CheckPayment()
{
	var typ = RadioGet(document.adiBilling2['pmtType']);
	
	document.getElementById('cmdPmt').disabled = false;
	
	if (typ == "Other") {
		document.getElementById('cmdPmt').value = "Post Adjustment";
	} else {
		document.getElementById('cmdPmt').value = "Post Payment";
	}
		
	if (document.getElementById('pmtClient').value < 1 ||
		!(document.getElementById('pmtDate').value > '') ||
		!(document.getElementById('pmtAmt').value > '') ||
		!(document.getElementById('pmtDesc').value > '')) {		
		document.getElementById('cmdPmt').disabled = true;
		
	} else if (!(typ == "Other") && !(document.getElementById('pmtCkNum').value > '')) {
		document.getElementById('cmdPmt').disabled = true;
	}
	
	if (document.getElementById('cmdPmt').disabled == false) {
		document.getElementById('cmdPmt').focus();
	}
}

function ClosePeriod()
{
	var typ = RadioGet(document.adiBilling2['period']);
	var m = document.getElementById('billMonth').value;
	var y = document.getElementById('billYear').value;
	var d = 0;
	
	if (typ == "EOM") {
		var cam = "For all clients except CMG, ";
		// find last day of month.
		wm = m + 1;
		wy = y;
		if (wm = 13) {
			wm = 1;
			wy = wy + 1;
		}
		var wd = new Date((wm + 1) + "/01/" + wy);
		// set to last day of previous month.
		wd.setDate(0);	// this will be milliseconds since Jan 1, 1970.
		// get the day from that date.
		d = wd.getDate();
		
	} else {
		var cam = "For CMG only, ";
		if (typ == "10th") d = 10;
		else d = 25; 
	}
	
	var dte = m + "/" + d + "/" + y;
	
	var txt = cam + "this will set the billed date of all posted but unbilled orders, "
			+ "payments and other transactions to " + dte + ".  That date can then be selected to "
			+ "run the reports for that period. \n\n"
			+ "Click OK to continue or Cancel to abort.";
			
	if (confirm(txt)) SubmitIt('billit');
}

function PrintReport(rpt)
{
	var rand = Math.floor((Math.random() * 1000) + 1);
	var opts = "status=1, toolbar=1, location=1, menubar=1, directories=1, scrollbars=1, "
			+  "height=800, width=1000, resizable=1";
	var lnk = "adiBillingGenerator.php?r=" + rand;	
	var inv = document.getElementById('invoiceID').value;
	
	// variable values are in session vars.
	generator = window.open(lnk, "Statement" + inv, opts);
	generator.moveTo(200,200);
	
	document.getElementById('invoiceID').value = inv + 1;
}	
	
	
function ViewReport()
{
	var rand = Math.floor((Math.random() * 1000) + 1);
	var url = document.getElementById("rptFile").value + "?r=" + rand;
	var opt = "status=0, menubar=1, toolbar=0, width=800, height=750, "
			+ "scrollbars=1, resizable=1";
	window.open (url, "docview" + rand, opt);
}

function SelectView(viewwhat)
{
	document.getElementById('view').value = viewwhat;
	SubmitIt('');
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	EnableAllControls(document.adiBilling2);
	document.getElementById('action').value = actn;
	document.adiBilling2.submit();	
}

function Unclose()
{
	var txt = "This would normally be done only if a System Error has occurred while attempting to close "
			+ "for the period. Do NOT do this if the error occurred during printing.  It won't help. \n\n"
			+ "Only the most recently closed period can be unclosed.  Otherwise, the client balances "
			+ "would be corrupted.  Do NOT unclose the period if the invoices have already been sent "
			+ "to the clients.  Any changes or adjustments that are needed after that time should be "
			+ "entered as an Adjustment to their account. \n\n"
			+ "Click OK to attempt to unclose the selected period or Cancel to abort.";
	if (confirm(txt)) SubmitIt('unclose');
}
</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	a:hover { font-weight:bold; font-size:105%; text-decoration:none }
</style>

</head>

<body>
<div class="container">

<form name="adiBilling2" action="adiBilling2.php" method="post">


<?php 
	PageHeader("Client Billing &amp; Payments");
	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));		
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: window.location.replace(' 
			. "'adiMain.php'" .	')">Main Menu</a>';
		die($err);
	} 
?>

<input type="hidden" name="action" 		id="action" 	value="<?php echo $action;?>" />
<input type="hidden" name="view" 		id="view" 		value="<?php echo $view;?>" />
<input type="hidden" name="askNoData"   id="askNoData"  value="<?php echo $askNoData;?>" />
<input type="hidden" name="invoiceID"   id="invoiceID"  value="<?php echo $invoiceID;?>" />

<table id="links" style="width: 99%; border-style: none; margin-top:5px">
	<tr>
    	<td style="width: 20%; text-align: center"><a href="javascript: SelectView('tblPayments')">Payments</a></td>
    	<td style="width: 20%; text-align: center"><a href="javascript: SelectView('tblBilling')">Billing</a></td>
        <td style="width: 20%; text-align: center"><a href="javascript: SelectView('tblStatements')">Statements</a></td>
    	<td style="width: 20%; text-align: center"><a href="javascript: SelectView('tblTransactions')">Transactions</a></td>
        <td style="width: 20%; text-align: center"><a href="javascript: SubmitIt('cancel')">Main Menu</a></td>
    </tr>
</table>

<table id="tblStatements" style="display:none; width: 450px; border-style: none; border-spacing: 2px; padding: 0px">
	<tr>
    	<td colspan="3" style="height: 50px"><span style="font-size: larger; color: #0000FF"><b>View Statements</b></span></td>
    </tr>
    <tr>
    	<td style="width: 20px; height: 20px">&nbsp;</td>
        <td colspan="2" style="vertical-align: top"><b>Select Client:</b></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td style="width: 20px">&nbsp;</td>
        <td>
            <select name="rptCAM" id="rptCAM" onchange="this.form.submit()">
                <option value="All"<?php if ($rptCAM == "All") echo ' selected';?>>All Clients</option><?php
                $sql = "SELECT cam_code, cam_alias FROM cam WHERE cam_active = 'Y' ORDER BY cam_alias";
                OptionsFromQuery($sql, 0, 1, $rptCAM);?>
            </select>
        </td>    
    </tr>
    <tr><td colspan="3" style="height: 10px"></td></tr>
	<tr>
    	<td>&nbsp;</td>
        <td colspan="2" style="height: 20px; vertical-align: top"><b>Select Statement:</b></td>
    </tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
        <td>
        	<select name="invoice" id="invoice" onchange="ChangedInvoice()"><?php
				echo '<option value="* Select *"';
				if ($invoice == "* Select *") echo ' selected';
				echo '>* Select *</option>';
            	OptionsFromArray($aryInvoices, $invoice);?>
            </select>
        </td>
    </tr>
</table>

<table id="tblBilling" style="display:none; width: 450px; border-style: none; border-spacing: 2px; padding: 0px">
    <tr>
    	<td style="height: 10px"></td>
        <td style="width: 215px; height: 10px"></td>
        <td style="width: 225px; height: 10px"></td>
    </tr>
    <tr>
        <td colspan="3" style="height: 30px"><span style="font-size: larger; color: #0000FF">
            <b>To close or print, select month and end of period:</b></span>
        </td>
    </tr>
    <tr>
        <td colspan="3"><b>Select Month</b></td>
    </tr>
    <tr>
        <td style="width: 12px">&nbsp;</td>
        <td colspan="2">
            <select name="billMonth" id="billMonth" onchange="ChangedDate('mon')"><?php
                foreach($monthAry as $alpha => $num) {
                    if ($num > 0) {
                        echo '<option value=' . $num;
                        if ($num == $billMonth) echo ' selected';
                        echo '>' . $alpha . '</option>';
                    }
                } ?>
            </select>&nbsp;&nbsp;
            
            <select name="billYear" id="billYear" onchange="ChangedDate('yr')"><?php
                for ($x=2013; $x<=date("Y", time()); $x++) {
                    echo '<option value=' . $x;
                    if ($x == $billYear) echo ' selected';
                    echo '>' . $x . '</option>';
                } ?>
            </select>
            &nbsp;&nbsp;
            There are&nbsp;<?php echo number_format($orderstobill,0);?> unbilled orders for this period.
        </td>
    </tr>
    <tr><td colspan="3" style="height: 35px; vertical-align: bottom"><b>Select End of Period</b></td></tr>
    <tr>
        <td style="width: 10px">&nbsp;</td>
        <td colspan="2">
            <input type="radio" name="period" id="period" value="EOM" onclick="ChangedDate('period')"<?php
                if ($period == "EOM") echo ' checked';?> />End of Month&nbsp;&nbsp;<!--
            <input type="radio" name="period" id="period" value="Custom" onclick="ChangedDate('period')"<?php
                if ($period == "Custom") echo ' checked';?> />Custom-->
                
                <span style="font-size: smaller">(10th &amp; 25th are for CMG <u>only</u>.)</span><br>
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="height: 25px">  
            <input type="radio" name="period" id="period" value="10th" onclick="ChangedDate('period')"<?php
                if ($period == "10th") echo ' checked';?> />10th of Month&nbsp;
            <input type="radio" name="period" id="period" value="25th" onclick="ChangedDate('period')"<?php
                if ($period == "25th") echo ' checked';?> />25th of Month&nbsp;
        </td>
    </tr>
    <tr>
        <td style="height: 30px">&nbsp;</td>
        <td colspan="2" style="vertical-align: bottom">
            To &quot;unclose&quot; the selected period, click <a href="javascript: Unclose()">here</a>.
        </td>
    </tr>
    <tr>
    	<td colspan="3" style="height: 50px; text-align: center">
            <input type="button" name="cmdBill" id="cmdBill" 
                value="Close Period" onclick="ClosePeriod()" />
        </td>
    </tr>
    
    <tr><td colspan="3" style="height: 25px">&nbsp;</td></tr>
    <tr>
        <td colspan="3" style="height: 30px">
            <span style="font-size: larger; color: #0000FF"><b>To  print invoices, also select a client:</b></span>
        </td>
    </tr>
    <tr>
        <td colspan="3"><b>Select Client</b></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">
            <select name="billCAM" id="billCAM" onchange="ChangedCAM()">
                <option value="-1"<?php if ($billCAM == -1) echo ' selected';?>>(Select)</option><?php
//                $sql = "SELECT cam_id, cam_alias FROM cam WHERE cam_active = 'Y' ORDER BY cam_alias";
                $sql = "SELECT cam_id, cam_alias FROM cam WHERE "
//                	.	"cam_active = 'Y' OR cam_id = 10 ORDER BY cam_alias";
                	.	"cam_active = 'Y' ORDER BY cam_alias";
                OptionsFromQuery($sql, 0, 1, $billCAM);?>
            </select>
        </td>    
    </tr>
    <tr><td colspan="3" style="height: 2px"></td></tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2"><?php
        if ($billCAM > 0) { ?>
            There are <?php echo number_format($ordersforcam,0);?> orders to print for this client.<?php
        } else { ?>
            There are <?php echo number_format($orderstoprint,0);?> orders to print for this period.<?php
        } ?>
        </td>
    </tr>
    <tr>
        <td colspan="3" style="height: 50px; text-align: center">
            <input type="button" name="cmdPrint" id="cmdPrint" 
                value="Print Report" onclick="javascript: PrintReport('Invoice')" />
        </td>
    </tr>
</table>

<table id="tblPayments" style="display:none; border-style: none; border-spacing: 2px; padding: 0px">
    <tr><td colspan="3" style="height: 10px"></td></tr>
    <tr>
        <td colspan="3" style="height: 30px"><span style="font-size: larger; color: #0000FF">
            <b>Enter a payment or adjustment:</b></span>
        </td>
    </tr>
    <tr>
        <td colspan="3"><b>Select Client:</b></td>
    </tr>
    <tr>
        <td style="width: 15px">&nbsp;</td>
        <td colspan="2">
            <select name="pmtClient" id="pmtClient" onchange="ChangedPmtClient()" >
                <option value="-1"<?php if ($pmtClient < 1) echo " selected";?>>(Select)</option><?php
                $sql = "SELECT cam_id, cam_alias FROM cam WHERE cam_active = 'Y' ORDER BY cam_alias";
                OptionsFromQuery($sql, 0, 1, $pmtClient);?>
            </select>
        </td>
    </tr>
    <tr>
        <td colspan="3" style="height: 35px; vertical-align: bottom"><b>Select a Transaction Type:</b></td>
    </tr>
    <tr>
        <td style="width: 15px">&nbsp;</td>
        <td colspan="2">
            <input type="radio" name="pmtType" id="pmtType" value="To" onclick="ChangedPmtType()"<?php
                if ($pmtType == "To") echo ' checked';?> />Pmt To Client&nbsp;
            <input type="radio" name="pmtType" id="pmtType" value="From" onclick="ChangedPmtType()"<?php
                if ($pmtType == "From") echo ' checked';?> />Pmt By Client&nbsp;
            <input type="radio" name="pmtType" id="pmtType" value="Other" onclick="ChangedPmtType()"<?php
                if ($pmtType == "Other") echo ' checked';?> />Other
        </td>
    </tr>
    <tr>
        <td colspan="3" style="height: 35px; vertical-align: bottom"><b>Enter the Date &amp; Amount:</b></td>
    </tr>
    <tr>
        <td style="width: 15px">&nbsp;</td>
        <td colspan="2">
            Date:&nbsp;
            <input type="text" name="pmtDate" id="pmtDate" size="10" onchange="ChangedPmtDate()" 
                value="<?php if(GoodDate($pmtDate)) echo date('Y-m-d', strtotime($pmtDate)); else echo '';?>" />
                <script type="text/javascript">
                    new tcal ({
                    'formname': 'adiBilling2',
                    'controlname': 'pmtDate',
                    'id': 'pmtDate'
                    }); 
                </script>            
                &nbsp;&nbsp;Amount:&nbsp;
            <input type="text" name="pmtAmt" id="pmtAmt" size="8" onchange="ChangedPmtAmt()" 
                style="text-align:right"
                value="<?php if (is_numeric($pmtAmt)) echo number_format($pmtAmt, 2); else echo "";?>" />
        </td>
    </tr>
    <tr id="otherNote">
        <td>&nbsp;</td>
        <td colspan="2" style="height: 20px"><span style="font-size: smaller">(Negative amount reduces what we owe client.)</span>
    </tr>
    <tr>
        <td colspan="3" style="height: 35px; vertical-align: bottom"><b>Enter the Transaction Details:</b></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td id="reference">Reference:</td>	<!-- One or the other is hidden by javascript. -->
        <td id="checknum">Check#:</td>
        <td style="height: 25px">
            <input type="text" name="pmtCkNum" id="pmtCkNum" size="8" onchange="CheckPayment()" 
                value="<?php echo $pmtCkNum;?>" />&nbsp;
            <input type="text" name="CkNumMsg" id="CkNumMsg" size="20" value="" readonly 
                style="border:none; font-family:'Times New Roman', Times, serif; font-size:small" /> 
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td>Description:</td>
        <td>
            <input type="text" name="pmtDesc" id="pmtDesc" size="30" onchange="CheckPayment()" 
                value="<?php echo $pmtDesc;?>"  />
        </td>
    </tr>
    <tr id="descNote">
        <td>&nbsp;</td>
        <td colspan="2"><span style="font-size: smaller">
            (If not a normal payment, enter a description above.)</span>
        </td>
    </tr>
    <tr id="copyPmt1">
        <td colspan="3" style="height: 35px; vertical-align: bottom"><b>Shortcut - Copy Payment Info from Email:</b></td>
    </tr>
    <tr id="copyPmt2">
        <td>&nbsp;</td>
        <td colspan="2">
            <input type="text" name="pmtCopy" id="pmtCopy" size="24" value="" onchange="ChangedPmtCopy()" />
        </td>
    </tr>
    <tr>
    	<td colspan="3" style="height: 50px; text-align: center">
			<input type="button" name="cmdPmt" id="cmdPmt" value="Post" 
            	onclick="SubmitIt('payment')" />
        </td>
    </tr>
</table>
            
<table id="tblTransactions" class="blue" style="display:none; border-style: none; border-spacing: 2px; padding: 1px">
    <tr>
    	<td style="width: 150px; height: 10px"></td>
        <td style="width: 250px; height: 10px"></td>
        <td></td>
    </tr>
    <tr>
        <td colspan="3" style="height: 30px"><span style="font-size: larger; color: #0000FF">
            <b>View Transactions</b></span>
        </td>
    </tr>
    <tr>
        <td style="height: 25px"><b>Select Client:</b></td>
        <td colspan="2">
            <select name="transClient" id="transClient" onchange="this.form.submit()" >
                <option value="0"<?php if ($transClient == 0) echo " selected";?>>(All)</option><?php
                $sql = "SELECT cam_id, cam_alias FROM cam WHERE cam_active = 'Y' ORDER BY cam_alias";
                OptionsFromQuery($sql, 0, 1, $transClient);?>
            </select>
        </td>
    </tr>
    <tr>
    	<td style="height: 25px"><b>Select Month &amp; Year:</b></td>
        <td colspan="2">
        	<select name="transMonth" id="transMonth" onchange="this.form.submit()"><?php
            	OptionsFromArray2($aryMonths, $transMonth);?>
            </select>&nbsp;&nbsp;
            
            <select name="transYear" id="transYear" onchange="this.form.submit()"><?php
            	for ($y = date("Y", time()); $y >= 2013; $y--) {
					echo '<option value=' . $y;
					if ($y == $transYear) echo ' selected';
					echo '>' . $y . '</option>';
				} ?>
            </select>
        </td>
    </tr>
    <tr><td colspan="3" style="height: 10px"></td></tr>
    <tr>
    	<td colspan="3">
        	<table style="width: 100%; border-style: none; border-spacing: 0px; padding: 0px">
            	<tr>
                    <th style="text-align:center; height: 20px">&nbsp;Entered&nbsp;</th><?php 
					if ($transClient == 0) { ?>                    
                    <th style="text-align:center">&nbsp;CAM&nbsp;</th><?php 
					} ?>
                    <th style="text-align:center">&nbsp;CA&nbsp;</th>
                    <th>&nbsp;User&nbsp;</th>
                    <th>&nbsp;Order Number&nbsp;&nbsp;</th>
                    <th>&nbsp;Description&nbsp;</th>
                    <th>&nbsp;Reference&nbsp;</th>
                    <th style="text-align:right; width: 100px">&nbsp;Amount&nbsp;&nbsp;</th>
                    <th style="text-align:center">&nbsp;Billed&nbsp;</th>
                </tr>
                <tr><td colspan="9" style="height: 3px"></td></tr>
<?php
	if ($view == "tblTransactions" && $transMonth != -1) {
		$conn = ConnectDB();
		$sql = "SELECT transactions.*, cam_code, ord_number "
			.	'FROM transactions '
			.	'INNER JOIN cam ON trans_cam = cam_id '
			.	'LEFT JOIN orders ON trans_ord = ord_id '
			. 	'WHERE YEAR(trans_time) = ' . $transYear;
		if ($transMonth > 0)	$sql .= " AND MONTH(trans_time) = " . $transMonth;
		if ($transClient > 0) 	$sql .= " AND trans_cam = " . $transClient;
		$sql .= " ORDER BY trans_time DESC";
		
		$qry = mysqli_query($conn, $sql);
		if (!$qry) { ?>
			<tr><td colspan="9" style="height: 10px"></td></tr>
			<tr>
            	<td colspan="9">
                	Query for transactions failed:<br>Error: <?php echo mysqli_error($conn);?><br>SQL: <?php
					echo $sql;?>
                </td>
            </tr><?php
			mysqli_close($conn);
					
		} elseif (mysqli_num_rows($qry) == 0) { ?>
			<tr><td colspan="9" style="height: 10px"></td></tr>
			<tr>
            	<td colspan="9" style="text-align: center">
                	No transactions found.
                </td>
            </tr><?php
			mysqli_free_result($qry);
			mysqli_close($conn);
			
		} else {
			while($row = mysqli_fetch_assoc($qry)) { 
				extract($row); ?>
			<tr>
                <td style="height: 18px">&nbsp;<?php echo date('Y-m-d', strtotime($trans_time));?>&nbsp;&nbsp;</td><?php
				if ($transClient == 0) { ?>
                <td>&nbsp;<?php echo $cam_code;?>&nbsp;</td><?php 
				} ?>
                <td style="text-align: right">&nbsp;<?php if ($trans_ca > 0) echo $trans_ca;?>&nbsp;</td>
                <td>&nbsp;<?php echo $trans_by;?>&nbsp;</td>
                <td>&nbsp;<?php echo $ord_number;?>&nbsp;&nbsp;</td>
                <td>&nbsp;<?php echo $trans_desc;?>&nbsp;&nbsp;</td>
                <td>&nbsp;<?php echo $trans_reference;?>&nbsp;&nbsp;</td>
                <td style="text-align: right">&nbsp;<?php echo number_format($trans_amount, 2);?>&nbsp;&nbsp;</td>
                <td>&nbsp;&nbsp;<?php 
				if (GoodDate($trans_billed_date)) echo date('Y-m-d', strtotime($trans_billed_date));?>&nbsp;
                </td>
            </tr><?php  
			}
			mysqli_free_result($qry);
			mysqli_close($conn);?>
            <tr>
            	<td colspan="9" style="height: 30px; vertical-align: bottom">
                	&lt;&lt;&nbsp;End of List&nbsp;&gt;&gt;
                </td>
            </tr><?php
		}
	}
?>				
			</table>                
        </td>
    </tr>
</table>

<br>
<table id="links2" style="width: 99%; border-style: none; margin-top:12px">
	<tr>
    	<td style="width: 20%; text-align: center"><a href="javascript: SelectView('tblPayments')">Payments</a></td>
    	<td style="width: 20%; text-align: center"><a href="javascript: SelectView('tblBilling')">Billing</a></td>
        <td style="width: 20%; text-align: center"><a href="javascript: SelectView('tblStatements')">Statements</a></td>
    	<td style="width: 20%; text-align: center"><a href="javascript: SelectView('tblTransactions')">Transactions</a></td>
        <td style="width: 20%; text-align: center"><a href="javascript: SubmitIt('cancel')">Main Menu</a></td>
    </tr>
</table>
 
</form>

<script type="text/javascript">
	
var view = document.getElementById('view').value;
document.getElementById(view).style.display = "block";
	
if (view == "tblBilling") {
	ChangedCAM("Y");
	var unbilled = <?php echo $orderstobill;?>;
	if (unbilled == 0) document.getElementById('cmdBill').disabled = true;
	
} else if (view == "tblPayments") {
	ChangedPmtType();
}
		
</script>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
