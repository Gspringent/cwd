<?php

/*
	2018-01-04
		Changed all $connC to $conn for compatibility with other functions.
	2017-11-05
		Added setting of admin_xfer_flag to "N" if "P" when cancelled.
	2017-11-04
		Added test for sn_send_cancel_email being set.  If not, email is sent.
		If it is, "Y" results in email being sent, "N" bypasses email.
	2017-03-22
		PHP 7 changes by Bruce.
*/

function ComputeNewBalance($id=0, $new="N")
{
/*	
	INTENDED FOR USE AFTER INDIVIDUAL CHARGES ARE CHANGED.
	Computes taxes, total, fees for updated order, new balance due and new shares/net 
		based upon the other charges, credits, payments & refunds in order.
	If $new == "Y", $id is the user_id for the temp record, else $id is the ord_id.
	Returns 'success' or error message.
	
	CHANGED 2013-06-04:  INDIVIDUAL TRANSACTIONS FOR PREVIOUSLY-BILLED CANCELLED ORDERS
	ARE NO LONGER DONE.  THIS WAS REPLACED BY SINGLE SUMMARY TRANSACTION DONE BY adiBilling
	WHEN THE PERIOD IS CLOSED.
	
*/

	if ($id < 1) return 'ComputeNewBalance: Invalid record ID.';
	if ($new != "Y") $new = "N";
	
	$connB = ConnectDB();
	
	if ($new == "Y") {
		$sqlB = 'SELECT orders_temp.*, cam.*, products.* '
			.	'FROM orders_temp '
			.	'INNER JOIN cam ON orders_temp.ord_cam = cam.cam_id '
			.	'INNER JOIN products ON orders_temp.ord_prod_id = products.prod_id '
			.	'WHERE ord_rqstr_id = ' . $id;
	} else {
		$sqlB = 'SELECT orders.*, cam.*, products.* '
			.	'FROM orders '
			.	'INNER JOIN cam ON orders.ord_cam = cam.cam_id '
			.	'INNER JOIN products ON orders.ord_prod_id = products.prod_id '
			.	'WHERE ord_id = ' . $id;
	}
	$qryB = mysqli_query($connB, $sqlB);
	if (!$qryB) {
		mysqli_close($connB);
		return 'ComputeNewBalance: Could not retrieve data.';
	}
	if (mysqli_num_rows($qryB) != 1)	{
		mysqli_free_result($qryB);
		mysqli_close($connB);
		return 'ComputeNewBalance: Returned record count error.';
	}
	$rowB = mysqli_fetch_assoc($qryB);
	extract($rowB);
	mysqli_free_result($qryB);
	
	// compute sales tax
	$taxable = $ord_fee_report + $ord_fee_lender + $ord_fee_inspection + $ord_fee_rush + $ord_fee_printing;
	$ord_fee_tax_state	= round($taxable * $cam_tax_state_pct / 100, 2);
	$ord_fee_tax_county = round($taxable * $cam_tax_county_pct / 100, 2);
	$ord_fee_tax_local	= round($taxable * $cam_tax_local_pct / 100, 2);
	$ord_fee_tax_fed	= round($taxable * $cam_tax_federal_pct / 100, 2);
	$totaltax = $ord_fee_tax_state + $ord_fee_tax_county + $ord_fee_tax_local + $ord_fee_tax_fed;
	
	// compute balances
	$ord_fee_total = $taxable + $totaltax + $ord_fee_payment + $ord_fee_shipping + $ord_fee_handling;
	
	$totalrev = $ord_fee_total + $ord_fee_credits;
	
	$ord_fee_balance_due = $ord_fee_total + $ord_fee_refunded + $ord_fee_paid + $ord_fee_credits;
	
	// Compute our share.  Note that we take our share of available funds down to the point where
	// 	the available is less than our share.  After that, all goes to client.
	$ourShare = 0;
	
	if ($ord_update_for > '') $rptFee = $prod_update_us;
	else $rptFee = $prod_our_share;
	if ($ord_fee_report > $rptFee) 
		$ourShare = $ourShare + $rptFee;
	
	if ($ord_lender_id > 0 && $ord_lender_fee > $cam_lender_our_share)
		$ourShare = $ourShare + $cam_lender_our_share;
		
	if ($ord_fee_inspection > $cam_inspections_us) 
		$ourShare = $ourShare + $cam_inspections_us;
		
	if (OnlinePayment($ord_payment_method)) 
		$ourShare = $ourShare + $ord_fee_payment;
	
	if ($ord_print_by == "ADI")
		$ourShare = $ourShare + $ord_fee_printing + $ord_fee_shipping + $ord_fee_handling;
	
	if ($ourShare > $totalrev) $ourShare = $totalrev;
	
	$camShare = $totalrev - $ourShare;
	
	if (OnlinePayment($ord_payment_method)) $newNet = $camShare;
	else $newNet = $ourShare * -1;
	
	// Update the record.
	if ($new == "Y") 	$sqlB = "UPDATE orders_temp SET ";
	else				$sqlB = "UPDATE orders SET ";
	$sqlB .='ord_fee_tax_state = ' 		. $ord_fee_tax_state 	. ', '
		.	'ord_fee_tax_county = '		. $ord_fee_tax_county 	. ', '
		.	'ord_fee_tax_local = '		. $ord_fee_tax_local	. ', '
		.	'ord_fee_tax_fed = '		. $ord_fee_tax_fed		. ', '
		.	'ord_fee_total = '			. $ord_fee_total		. ', '
		.	'ord_fee_balance_due = '	. $ord_fee_balance_due	. ', '
		.	'ord_share_us = '			. $ourShare				. ', '
		.	'ord_share_cam = '			. $camShare				. ', '
		.	'ord_net_amount = '			. $newNet;
	if ($new == "Y") 	$sqlB .= " WHERE ord_rqstr_id = " . $id;
	else				$sqlB .= " WHERE ord_id = " . $id;
	
	$qryB = mysqli_query($connB, $sqlB);
	if (!$qryB) 	$txt = 'ComputeNewBalance: Could not update record.';
	else 			$txt = 'success';
	
	mysqli_close($connB);
	return $txt;
	
}


function CancelOrder($id=-1, $reason='', $ckInsp='Y', $ckPrnt='Y', $ckShip='Y', $ckCC='Y')
{
/*
	Cancels order, including all fee/balance updates, online payment credit/charge, adjusting 
		transaction for posted orders, history entry & email.
	
		"Y" in ck param indicates to credit for that fee, even if service was completed.
		
		Returns 'voided', 'notvoided', 'charge', 'credit', 'partial' or 'success' for completion, 
			or HTML error message.
	
		PER CLIFF:  DO NOT COLLECT CONVENIENCE FEE FROM EITHER CIENT OR CUSTOMER.

	2017-02-08
		Don't cancel inspection until AFTER successful credit card transaction.
	2016-08-10
		Added third parameter to calls to ProcessCardTransaction() so that we can
		  isolate "zero amount" errors.
		Found problem.  Void was submitting zero dollars.  Changed to ord_fee_total.
		  Not passing 'void' flag to SendEmail().
	2015-11-17
		Changed to test Payeezy return on Transaction_Approved instead of Transaction_Error.		
	2015-10-12
		Modified for Payeezy.
*/	
	$conn = ConnectDB();
	
	// Get session vars.
	if (isset($_SESSION['sn_user_name']) && $_SESSION['sn_user_name'] > '') 
			$un	= $_SESSION['sn_user_name'];
	else	$un = "SYSTEM";
	
	// Initialize other vars.
	$msg		= '';
	$online		= false;
	$inspection = false;
	$printed	= false;
	$shipped	= false;
	$credit		= 0;
	$amt		= 0;
	$refunded	= 0;
	$trxtype	= "X"; // Indicates error.
	$myDate = date('Y-m-d H:i:s', time());
	$inspEmail	= "none";
	
	// Get the order data.
	$sql2 = "SELECT orders.*, "
		  . "cam_cc_mode, cam_inspections_cam, cam_inspections_us, "
		  . "inspections.* "
		  . "FROM orders "
		  . "INNER JOIN cam on orders.ord_cam = cam.cam_id "
		  . "LEFT JOIN inspections on orders.ord_inspect_id = inspections.insp_id " 
		  . "WHERE ord_id = " . $id;
		  
	$qry2 = mysqli_query($conn, $sql2);
	if (!$qry2) {
		$txt = mysqli_error($conn);
		mysqli_close($conn);
		
		$msg = "CancelOrder(): Orders query failed.  Could not cancel order " . $id . ".\n"
			. "  Error: " . $txt . '\n  SQL was: '. $sql2;
		trigger_error($msg);
		return "Could not retrieve order data. Contact Tech Support if this persists.";
	}
	
	if (mysqli_num_rows($qry2) != 1) {
		mysqli_free_result($qry2);
		mysqli_close($conn);
		trigger_error("CancelOrder(): No orders record returned for ID " . $id 
			. ". Cancel failed.");
		return "No order data returned.  Cannot cancel order.";
	}
	$row2 = mysqli_fetch_assoc($qry2);
	extract($row2);
	mysqli_free_result($qry2);
	
	// check for online payment.  NOTE: Any unpaid order may be paid online.  For all but At Closing,
	// the payment method is changed at that time.  For At Closing, it is left as-is if the payment is made 
	// after delivery.  Only way to know for sure is to check the cc_charge field.	
	$online = OnlinePayment($ord_payment_method) || ($ord_cc_charge > '' && $ord_fee_paid < 0);
	
	// Check history to see if order was actually printed.
	if ($ord_print == "Y" || $ord_fee_printing > 0) {
		$sql2 = 'SELECT COUNT(hist_id) AS recs FROM orders_history '
			.	'WHERE hist_ord_id = ' . $ord_id . ' AND '
			.	'( hist_action = "Printing" OR hist_action = "Printed" OR hist_action = "Shipping"'
			.	' OR hist_action = "Pickup" OR hist_action = "Delivered" )';
		$qry2 = mysqli_query($conn, $sql2);
		if (!$qry2) {
			$txt = mysqli_error($conn);
			mysqli_close($conn);
			$err = "CancelOrder(): Failed to retrieve printing history.\n  Error: "
				. $txt . "\n  SQL: " . $sql;
			trigger_error($err);
			return "Unable to retrieve printing history.  Cannot cancel order.<br>"
				.	'Contact Tech Support if this error persists.';
		}
		$row2 = mysqli_fetch_row($qry2);
		$recs = $row2[0];
		mysqli_free_result($qry2);
			
		// If print record is found, see if it was shipped.  If no rec, it was never printed.
		if ($recs > 0) {  
			$printed = true;
			if ($ord_fee_shipping > 0 || $ord_fee_handling > 0) {
				$sql2 = 'SELECT COUNT(hist_id) AS recs FROM orders_history '
					.	'WHERE hist_ord_id = ' . $ord_id . ' AND hist_action = "Delivered"';
				$qry2 = mysqli_query($conn, $sql2);
				if (!$qry2) {
					$txt = mysqli_error($conn);
					mysqli_close($conn);
					$err = "CancelOrder(): Failed to retrieve shipping history.\n  Error: "
						. $txt . "\n  SQL: " . $sql;
					trigger_error($err);
					return "Unable to retrieve shipping history.  Cannot cancel order.<br>"
						.	'Contact Tech Support if this error persists.';
				}
				$row2 = mysqli_fetch_row($qry2);
				$recs = $row2[0];
				mysqli_free_result($qry2);
				if ($recs > 0) $shipped = true;
			}
		}
	}

	// See if there was an inspection.
	if ($ord_inspect_id == -1) {
		$insp_id = -1;
		$insp_status = -1;
	} else {
		$inspection = true;
	}
	
	// If inspection, determine if it was performed then cancel the inspection.
	// 0=New, 1=Assigned, 3=Done & Awaiting Report, 5=Completed, 9=Cancelled		
	if ($inspection) {
		if ($insp_status != 9 && $insp_status < 3) {
			// work has not been done, so don't charge for it.
			$inspection = false;
		}
	} // end of if inspection

// Save old primary status.
	$origStatus = $ord_status;
	
// Get name to use as cancelled by.
	$cancelledBy = '';
	if ($un == "SYSTEM") {
		$cancelledBy = "SYSTEM";
	} elseif (isset($_SESSION['sn_user_short_name']) && $_SESSION['sn_user_short_name'] > '') {
		$cancelledBy = $_SESSION['sn_user_short_name'];
	} else {
		$cancelledBy = $_SESSION['sn_user_name'];
	}
	
// If nothing has been paid on the order and we have no Online Payment Info, it it too difficult to 
// collect for services already performed.  Set all of the flags to false and credit full amount.  
	if ($ord_fee_paid == 0 && !$ord_cc_hold > '' && !$ord_cc_charge > '') {
		$inspection = false;
		$printed = false;
		$shipped = false;
		$online = false;
	}
	
// PER CLIFF: Do NOT collect the convenience from either client or customer.
	$online = false;
	
// Get amount of credit to issue.
	$credit = $ord_fee_report + $ord_fee_lender + $ord_fee_rush;
		
// Add misc. fees to credit amount if they have not been done.
	if (!$online)		$credit = $credit + $ord_fee_payment;
	if (!$inspection) 	$credit = $credit + $ord_fee_inspection;
	if (!$printed)		$credit = $credit + $ord_fee_printing;
	if (!$shipped)		$credit = $credit + $ord_fee_shipping + $ord_fee_handling;

// Credit all of the sales tax.
	$credit = $credit + $ord_fee_tax_state + $ord_fee_tax_county +
		$ord_fee_tax_local + $ord_fee_tax_fed;

// Convert credit to negative value.	
	$credit = $credit * -1;	
	
/*	
	Compute the transaction amount.  If < 0, a credit/refund is due to customer.  
	If > 0 and electronic payment, do a charge.	
	NOTE: Any previous refund should already be included in the total amount now due.
	Balance due probably positive or zero.  Var credit is negative and can be zero 
		only if order was No Charge before being cancelled.
*/
	$transamt = $ord_fee_balance_due + $credit;  
 
	// Any credit should not be allowed to exceed amount actually paid by the customer.
	// (ord_fee_paid is a negative value.)
	if ($transamt < $ord_fee_paid) $transamt = $ord_fee_paid;
		
	if ($transamt < 0) {
		// This will be changed if online credit is successful.
		$newStatus	= "Refund Due";
		$nextStatus = "Cancelled";		
	} else {
		$newStatus  = "Cancelled";
		$nextStatus = $ord_status;
	}

	
// AT THIS POINT WE KNOW HOW MUCH IS TO BE CREDITED/CHARGED. TEST FOR ONLINE REFUND/PAYMENT.

	if ($ord_cc_hold > '' && !$ord_cc_charge > '') {
		// Approved but never charged.
		if ($transamt < 0) {
			// There cannot be a credit without a charge.
			mysqli_close($conn);
			trigger_error("adiIncludeCancelOrder: Order " . $ord_number . " showing a credit of $"
				. number_format($transamt, 2) . " is due but card was never charged.");
				
			return "Order " . $ord_number . " is showing that a credit is due, but there has "
				.	"never been a charge to their card. "
				.	"As this is questionable, it should be reviewed by Tech Support to see if the "
				.	"order was paid in a different manner after the card was approved.<br><br>"
				.	"The order was NOT cancelled and NO email has been sent to the customer.<br>"
				.	"Please contact Tech Support and provide them with the message above.<br>";
				
		} elseif ($transamt == 0) {
			// Try to void the transaction.
			$amt = $ord_fee_total;
			$trxtype = "V";
			$ref = $ord_cc_hold;
			$msg = "void";
		
		} else {
			// Do a delayed capture for the balance.
			$amt = $transamt;
			$ref = $ord_cc_hold;
			$msg = "charge";
			$trxtype = "D";		// Delayed Capture
		}
		
	} elseif ($ord_cc_charge > '') {
		// already charged
		if ($transamt < 0) {
			// Issue the credit.
			if ($transamt = $ord_fee_paid) {
				// It is a full refund.
				$msg = "credit";
			} else {
				// It MUST be a partial credit.
				$msg = "partial";
			}
			$amt = $transamt * -1;
			$ref = $ord_cc_charge;
			$refunded = $amt;
			$trxtype = "C";
			
		} elseif ($transamt == 0) {
			mysqli_close($conn);
			return "Our calculations show that the customer has been charged but that "
				.  "no refund is due for order " . $ord_number . ". "
				.	"As this is questionable, it should be reviewed by Tech Support.<br>"
				.	"The order was NOT cancelled and NO email has been sent to the customer.<br>"
				.	"Please contact Tech Support and provide them with the message above.";
				
		} else {
			mysqli_close($conn);
			return "Order " . $ord_number . " was previously charged, but is showing an amount due.  "
				.	"This indicates an inconsistency in the order data.<br>"
				.	"The order was NOT cancelled, NO additional charge was made and NO email "
				.	"has been sent.<br>"
				.	"Please contact Tech Support and provide them with the message above.";
		}
		
	} // end of tests on amount and cc_ codes.

	if ($trxtype != "X") {
		// set the tender method.		
		if ($ord_payment_method == "At Closing") {
			// Original payment method was At Closing, but they paid the fee later by credit card.	
			$tender = "C";
		} else {
			$tender = substr($ord_payment_method, 0, 1);		
		}
		
		// Test critical elements.	
		if ($amt < 0 || $ref == '' || $trxtype == "X" 
				|| ($tender != "C" && $tender != "P" && $tender != "A")) { 
			mysqli_close($conn);
			$txt = "CancelOrder(): Invalid data prior to attempting call to credit card processor for "
				. "order " . $ord_number . " Fields were:"
				. "\r\n  Amt: $" . number_format($amt,2)
				. "\r\n  Ref: " . $ref 
				. "\r\n  Trxtype: " . $trxtype 
				. "\r\n  Tender: " . $tender . "\n";
			trigger_error($txt);
			return "We found a data error before attempting the electronic transaction. "
				.	"Order " . $ord_number . " was NOT cancelled, NO credit/charge was "
				. 	"made and NO email was sent.<br>"
				.	"Contact Tech Support with the order number.";
		}
		
		$comment1 = $ord_report_type . ": " . $ord_home_house . " " 
			. $ord_home_street . " " . $ord_home_unit;
		$comment2 = "Order cancelled.";
		if ($msg == "partial") $comment2 .= " Partial credit only.";
		
		$params = array('trxtype' => $trxtype, 'tender' => $tender, 'origid' => $ref, 
			'comment1' => $comment1, 'comment2' => $comment2, 'amt' => $amt, 
			'authid' => $ord_cc_auth_code, 'ord_id' => $ord_id);
			
//echo print_r($params, true);
			
		$results = ProcessCardTransaction($params, $cam_cc_mode, "Cancel Order");
		if (!is_array($results)) { 
			trigger_error("Card result not an array: " . $results);
			die("There was a card processing error. We cannot continue.<br>"
				. "If this happens again, please contact Tech Support.<br><br>"
				. '<a href="adiMain.php">Main Menu</a>');
		}
		
		extract($results);
		
		if ($Transaction_Approved == "true") {
			// The transaction was successful. 
			$pnref = $Transaction_Tag;
			$newStatus  = "Cancelled";
			$nextStatus = $ord_status;
			if ($trxtype == "V") {
				$msg = "voided";
				$ord_cc_refund = $Transaction_Tag;				
				
			} elseif ($trxtype == "C") {
				$ord_fee_refunded = $ord_fee_refunded + $amt;
				$ord_cc_refund = $Transaction_Tag;
								
			} else {
				$ord_fee_paid = $ord_fee_paid - $amt;
				$ord_cc_charge = $Transaction_Tag;
				$ord_payment_received = "Y";
			}
			
		} elseif ($trxtype == "V") {
			// A void failure is not critical.
			$msg = "notvoided";
			
		} else {
			$txt = "adiIncludeCancelOrder: Unable to ";
			if ($transamt < 0) $txt .= "issue credit";
			else $txt .= "collect charges due";
			$txt .= " for order " . $ord_number . ".";
			trigger_error($txt);
			
			$txt = "The credit card transaction failed.";
			
			$txt .= '<br><br>We were unable to ';
			if ($transamt < 0) $txt .= "issue the credit.";
			else $txt .= "collect the funds for services already performed.";
			$txt .= "<br>The order was NOT cancelled and NO email was sent to the customer.<br>"
				.	"Please contact Tech Support immediately so that this can be corrected.  "
				.	"Advise them of the message above and of the order number, " . $ord_number . ".";
			mysqli_close($conn);
			return $txt;
		}	
	/*
		AT THIS POINT, THE TRANSACTION WAS SUCCESSFUL.		
	*/
	} // END OF ONLINE PAYMENT  ($trxtype != "X")
	
	// If insepection not already cancelled, cancel it.
	if ($insp_id > -1 && $insp_status != 9) {
		$sql2 = 'UPDATE inspections SET '
			  . 'insp_status = 9, '
			  . 'insp_cancelled_by = "' . $un . '", '
			  . "insp_cancelled_date = '" . $myDate . "', "
			  . 'insp_cancelled_reason = "Order was cancelled';
		if ($insp_status > 1) $sql2 .= ' after inspection was done." ';
		else $sql2 .= ' before inspection was done." ';
		
		$sql2 .= 'WHERE insp_ord_id = ' . $ord_id;
		
		$qry2 = mysqli_query($conn, $sql2);
		if (!$qry2) {
			$txt = "CancelOrder(): Failed when cancelling inspection for order " . $ord_number
				.	":\n  Error: " .	mysqli_error($conn) . "\n  SQL: " . $sql2;
			trigger_error($txt);
			
			$txt = 'We could not cancel inspection.<br><br>'
			.	'<b><span style="color:red; font-size:120%">'
			.	'DO <u>NOT</u> TRY TO CANCEL THE ORDER AGAIN.</span></b><br><br>'
			.	'<ul>';
			$txt .= "<li>The inspection has NOT been cancelled.</li>";
			if ($insp_status == 1) {
				$txt .= "<li>The inspector has NOT been notified of the cancellation.</li>";
			}
			$txt .=	"<li>The order has NOT been cancelled.</li>"
				.	"<li>The customer has NOT been notified of the cancellation.</li>";
				
			if ($trxtype == "C") {
				$txt .= "<li>The cardholder has NOT been notified that a credit of $" . number_format($amt, 2) 
					. " was issued to thier account.</li>";
			} elseif ($trxtype == "D") {
				$txt .= "<li>The cardholder has NOT been notified that thier account was charged $" 
					. number_format($amt, 2) . ".</li>"; 
			} elseif ($trxtype == "V") {
				if ($msg == "notvoided") {
					$txt .= "</li>The cardholder has NOT been notified that we could not void the "
						.	"hold on their account.</li>";
				} else {
					$txt .= "</li>The cardholder has NOT been notified that the hold on their account "
						.	"was voided.</li>";
				}
			}
			
			$txt .= '</ul><br>'
				. 	'<span style="color:red"><b>The data in this order needs to be corrected.</b></span>'
				.	"<br><br>Please take a screen shot of this message or write down the text and "
				.	"send it to Tech Support immediately.  Include the order number, " . $ord_number 
				.	", and date/time, " . date('Y-m-d H:i:s', time()) . ".";
				
			mysqli_close($conn);
			return $txt;
						
		} elseif ($insp_status > 1) {
			// if inspection was completed, blank date in home record.
			$sql2 = 'UPDATE homes SET home_ccr_vio = "U", home_insp_date = NULL, home_insp_link = -1 '
				.	'WHERE home_id = ' . $ord_home;
			$qry2 = mysqli_query($conn, $sql2);
			if (!$qry2) {
				// post error to log, but don't stop process.
				$txt = "adiIncludeCancelOrder: Failed when removing inspection from home record for "
					. "order " . $ord_number . ": " . mysqli_error($conn) . " SQL: " . $sql2;
				trigger_error($txt);
			}
		} // end of remove inspection date from home record.
		
		// Per Myles, no cancellation emails for CMG!!
		if ($ord_cam != 492 && $insp_status == 1) {
			$inspEmail = SendInspEmail('cancel', $insp_id, 'Order was cancelled.');
			if ($inspEmail > '') $inspEmail = "failed";
			else $inspEmail = "success";
		}
	} // end of status != 9.

// Update the order record to add Cancelled status and credit.
	$ord_fee_credits = $ord_fee_credits + $credit;
	$ord_fee_balance_due = $ord_fee_total + $ord_fee_paid + $ord_fee_credits + $ord_fee_refunded;
	
	$sql2 = 'UPDATE orders SET '
		.	'ord_status = "' 			. $newStatus . '", '
		.	'ord_status_next = "' 		. $nextStatus . '", '
		.	"ord_cancelled_time = '" 	. $myDate . "', "
		.	'ord_cancelled_reason = "' 	. $reason . '", '
		.	'ord_cancelled_by = "'		. $cancelledBy . '", '
		.	'ord_payment_received = "'	. $ord_payment_received . '", '
		.	'ord_fee_total = "'			. $ord_fee_total . '", '
		.	'ord_fee_credits = ' 		. $ord_fee_credits . ', '
		.	'ord_fee_paid = '			. $ord_fee_paid . ', '
		.	'ord_fee_refunded = '		. $ord_fee_refunded . ', '
		.	'ord_fee_balance_due = ' 	. $ord_fee_balance_due . ', '
		.	'ord_cc_charge = "' 		. $ord_cc_charge . '", '
		.	'ord_cc_refund = "'			. $ord_cc_refund . '", '
		.	'ord_admin_xfer_flag = IF(ord_admin_xfer_flag = "P", "N", ord_admin_xfer_flag), '
		.	"ord_posted_time = IF(ord_posted_time IS NULL, '" . $myDate . "', ord_posted_time) "  
		.	'WHERE ord_id = '			. $id;
	
	$qry2 = mysqli_query($conn, $sql2);
	if (!$qry2) {
		$txt = "adiIncludeCancelOrder: Failed when updating order " . $ord_number
			.	" for cancellation:\n  " .	mysqli_error($conn) . "\n  SQL: " . $sql2;
		trigger_error($txt);
		
		$txt = 'Failed when cancelling order! Could not update the order record.<br><br>'
		.	'<b><span style="color:red; font-size:120%">'
		.	'DO <u>NOT</u> TRY TO CANCEL THE ORDER AGAIN.</span></b><br><br>'
		.	'<ul>';
		if ($ord_inspect_id > -1) {
			$txt .= "<li>The inspection was cancelled";
			if ($inspEmail == "success") {
				$txt .= " and the inspector was notified by email";
			} elseif ($inspEmail == "failed") {
				$txt .= " but the email to the inspector failed";
			}
			$txt .= ".</li>";
		}
		$txt .=	"<li>The order has NOT been cancelled.</li>"
			.	"<li>The customer has NOT been notified of the cancellation by email.</li>";
			
		if ($trxtype == "C") {
			$txt .= "<li>The cardholder has NOT been notified that a credit of $" . number_format($amt, 2) 
				. " was issued to thier account.</li>";
		} elseif ($trxtype == "D") {
			$txt .= "<li>The cardholder has NOT been notified that thier account was charged $" 
				. number_format($amt, 2) . ".</li>"; 
		} elseif ($trxtype == "V") {
			if ($msg == "notvoided") {
				$txt .= "</li>The cardholder has NOT been notified that we could not void the "
					.	"hold on their account.</li>";
			} else {
				$txt .= "</li>The cardholder has NOT been notified that the hold on their account "
					.	"was voided.</li>";
			}
		}
		$txt .= '</ul><br>'
			. 	'<span style="color:red"><b>The data in this order needs to be corrected.</b></span>'
			.	"<br><br>Please take a screen shot of this message or write down the text and "
			.	"send it to Tech Support immediately.  Include the order number, " . $ord_number 
			.	", and date/time, " . date('Y-m-d H:i:s', time()) . ".";
			
		mysqli_close($conn);
		return $txt;
	}
			
	// Add the history record.
	$HistID = HistoryAdd($ord_id, 'Cancelled', $reason, $un, $myDate, $transamt);
	if ($HistID < 1) {
		// silent
		$txt = "adiIncludeCancelOrder: Failed when adding cancelled history record for order " . $ord_number;
		trigger_error($txt);
	}
	
	// if not zero balance, there has been an error.
	if ($trxtype != "X" && $ord_fee_balance_due != 0) {
		$txt = "adiIncludeCancelOrder: NOT zero balance due after cancellation for order " . $ord_number 
			. ". Balance=" . $ord_fee_balance_due . ", Total=" . $ord_fee_total . ", Paid=" . $ord_fee_paid
				. ", Credits=" . $ord_fee_credits . ", Refunds=" . $ord_fee_refunded;
		trigger_error($txt);
		
		$txt = "The order was cancelled but it shows a balance due of $" 
			. 	number_format($ord_fee_balance_due, 2) . ". "
			.	"This indicates a problem making the adjustments for it being cancelled.<br><br>"
			.	'<b><span style="color:red; font-size:120%">'
			.	'DO <u>NOT</u> TRY TO CANCEL THE ORDER AGAIN.</span></b><br><br>';
			
		if ($trxtype == "C") {
			$txt .= "Note that a credit of $" . number_format($amt, 2) . " was issued to the cardholder's account "
				.	"but that credit <u>may</u> be for the wrong amount.<br><br>";
				
		} elseif ($trxtype == "D") {
			$txt .= "Note that the cardholder was charged $" . number_format($amt, 2) . " but the amount charged "
				.	"<u>may</u> not be correct.<br><br>";
				
		} elseif ($trxtype == "V") {
			if ($msg == "notvoided") {
				$txt .= "The time has expired to void the hold on the credit card, so we could not void the "
					.	"hold on their account.<br><br>";
			} else {
				$txt .= "The hold on credit card was voided.<br><br>";				
			}
		}
		$txt .= 'The customer has NOT been notified of the cancellation by email.<br><br>'
			. 	'<span style="color:red"><b>The data in this order needs to be corrected.</b></span>'
			.	"<br><br>Please take a screen shot of this message or write down the text and "
			.	"send it to Tech Support immediately.  Include the order number, " . $ord_number 
			.	", and date/time, " . date('Y-m-d H:i:s', time()) . ".";
		mysqli_close($conn);
		return $txt;
	}

// AT THIS POINT, the balances updates to the record are complete. Any online credit/charge has been processed 
//  and applied. The history record for the cancellation has been added.  No email has been sent.
	
	// Compute our share as adjusted.  First compute what is owed to us, then subtract that from what is
	// remaining after the refund.  If anything is left, it goes to the client.  If our hard costs are
	// not covered, we get it all.
	$ourShare	= 0;
	$camShare	= 0;
	$newNet		= 0;
	
	// If there is any net cash, recompute the shares.
	$net = $ord_fee_total + $ord_fee_credits;
	
	if ($net > 0) { 
	
		// If electronic payment, we no longer keep the payment fee.
//		if (OnlinePayment($ord_payment_method)) { 
//			$ourShare = $ourShare + $ord_fee_payment;
//		}
		if ($printed && $ckPrnt != "Y" && $ord_print_by == "ADI") {
			$ourShare = $ourShare + $ord_fee_printing;
		}
		if ($shipped && $ckShip != "Y" && $ord_print_by == "ADI") {
			$ourShare = $ourShare + $ord_fee_shipping + $ord_fee_handling;
		}
		if ($ourShare > $net) {
			// we keep it all
			$ourShare = $net;
			$camShare = 0;
		} else {
			$camShare = $net - $ourShare;
		}
	}


	// If the order has not been billed, update the shares/net.
	if (!GoodDate($ord_billed_time)) {
		// Order not billed. Update shares in the order record.
		// We were using ord_posted_time until 2013-06-04.  Changed to ord_billed_time.
		
		if ($online) {
			// we originally collected/refunded. Give them their part, if any.
			$newNet = $camShare; 
		} else {
			// they collected. set to what is owed us.  (Always negative.)
			$newNet = $ourShare * -1;
		}
		
		$sql2 = 'UPDATE orders SET '
			.	'ord_share_us = ' . $ourShare . ', '
			.	'ord_share_cam = ' . $camShare . ', '
			.	'ord_net_amount = '. $newNet
			.	' WHERE ord_id = ' . $ord_id;
		$qry2 = mysqli_query($conn, $sql2);
		if (!$qry2) {
			$txt = mysqli_error($conn);
			mysqli_close($conn);
			return "Order was cancelled, history record added and any online payment credit/charge processed, "
				.	'but we were unable to update our internal accounting.<br>'
				.	'The email advising the customer has NOT been sent.  Please do so manually.<br>'
				.	'Contact Tech Support immediately with the message above and the following '
				.	'information:<br>Error: ' . $txt . '<br>SQL was: '. $sql2;
		}
	} // end of already billed.
	
	mysqli_close($conn);
	
	if (!isset($_SESSION['sn_send_cancel_email'])) $sendemail = 'Y';
	else $sendemail = $_SESSION['sn_send_cancel_email'];
	
	if ($sendemail == 'Y') {
		$ret = SendEmail('Cnl', $HistID, $reason, "", "Y");
		if ($ret != "Success!") {
			trigger_error("adiIncludeCancelOrder: Email to customer failed for order " . $ord_number 
				. ". SendEmail() returned '" . $ret . "'");
			return "The order was cancelled and all accounting completed, but there was an issue "
				.	"sending the email to the customer.  You should notify them manually.";
		}
	} else { // end of sendemail = 'Y'
		$ret = "Success!";
	}
	
	if ($msg > '') return $msg;		// voided, notvoided, credit, partial, charge
	else return 'success';

} // end of function

?>