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

<table class="main" style="width:99%">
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
			        <th style="width:65px" onclick="HeadingSort('Due Date')">Due By</th><?php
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
					$txt = "Lender SmartForm -<br>" . $txt . " (" . $ord_lender_id . ")";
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