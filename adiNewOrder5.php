<?php
include_once("adiInclude.php");
include_once("adiIncludeEmails.php");
include_once("adiIncludeInspEmails.php");

SessionSet(false, "adiNewOrder5");

/* 
	This page displays the order for approval and allows for charge adjustments and payments.
	It is only shown to clients and system admins, not public users.  (They see adiNewOrder4.)
	
	Adjustments and payments with order require that order already be entered, so order
	 record is created upon arriving at this page (if that has not already been done)
	 by calling AddNewOrder(). The order so created has a status of "Payment". 
	 
	Entry of a payment by check on this page updates the status accordingly. If charges
	 are adjusted, including making order No Charge, page AdjustCharges updates the status
	 then sends user back here. 
	
	2024-08-11 - Removed references to ADI.		
*/

// Test needed session vars:
if (!isset($_SESSION['sn_order']))			die("NewOrder5: Order ID missing from session.");

$lnk = '';
$err = '';
$msg = '';
$report_name = '';
$lendertext = '';
$addr = '';
$csz = '';
$ord = -1;
if (isset($_POST['cardavailck'])) $cardavail = true;
else $cardavail = false;

if (!isset($_SESSION['sn_goodorder'])) $_SESSION['sn_goodorder'] = "N";
if (!isset($_SESSION['sn_goodemail'])) $_SESSION['sn_goodemail'] = "N";
if (!isset($_SESSION['sn_goodinsp']))  $_SESSION['sn_goodinsp'] = "N";

// Get session vars.
$ut = $_SESSION['sn_user_type'];
$un	= $_SESSION['sn_user_id'];

// This allows us or Client to complete an unfinished order for a customer. 
if (isset($_SESSION['sn_new_order_user']) && $_SESSION['sn_new_order_user'] > 0) {
	$user = $_SESSION['sn_new_order_user'];
} else {
	$user = $un;
}

$ord_entered_by = $user;

// DO NOT CHANGE sn_new_order ON THIS PAGE.
// (It may be irrelevant to any page but Online Payment.  Verify this.)

if (!isset($_SESSION['sn_new_order'])) {
	$err = "The session variable for new order is missing.  Please try completing this order again.<br>"
		.	"If the problem persists, advise Tech Support of this message.";
}

// Navigation.  Needed due to leaving this page for AdjustCharges and ChangeOptions.
PagePut("adiNewOrder5.php");

$action = NullPost('action', '');
$conn = ConnectDB();

// if there is a temp record for the user, convert to live record and delete temp.
$sql = "SELECT ord_entered_by, ord_inspect, ord_notes, ord_ca "
	.  "FROM orders_temp WHERE ord_entered_by = " . $ord_entered_by;
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	$err = "Failed when retrieving temporary order record "
		. "entered by " . $ord_entered_by . ". See error log.";
	trigger_error("Failed when retrieving record from orders_temp for user " . $ord_entered_by
		. ":\r\n  Err: "  . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
		 
} elseif (mysqli_num_rows($qry) == 0) {
	// You are returning to this page after a previous visit. Temp record has
	//  already been saved as live record and deleted.
	mysqli_free_result($qry);
	
} else {
	// Add the new order record. ("Y" deletes the temp record.)
	$row = mysqli_fetch_assoc($qry);
	extract($row);
	mysqli_free_result($qry);
	
	// adjust order_notes for PMC boat slip
	if ($ord_ca == 1205) {
		$PMCSlip = '';
		$d = explode("|", $ord_notes);
		if (count($d) < 2 || strlen(trim($d[1])) == 0) {
			$msg .= "A boat slip will be transferred with this order, but the slip "
				. "number is missing. Be sure to update the order notes before "
				. "delivering the order.";
		} else {	
			// Remove the PMCSlip info from notes, then add back as sentence.
			$ord_notes = trim($d[0]);
			$PMCSlip = trim($d[1]);
			$txt = "Boat " . $PMCSlip . " will be transferred with this home/unit.";
			if (strlen($ord_notes) > 0) $txt .= "\n";
			$ord_notes = $txt . $ord_notes;
			$ord_notes = SavePrep($ord_notes);

			$sql = 'UPDATE orders_temp SET ord_notes = "' . $ord_notes . '" '
		 		.  "WHERE orders_temp.ord_entered_by = " . $ord_entered_by;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Failed to update order notes for PMC Boat Slip:\r\n  Err: "
					. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
				$err = "We could not save the boat slip information. Please advise "
					. "Tech Support at (877) 278-5188.<br>"
					. "<br>Your order has been saved so that you can finish it "
					. "after the issue has been resolved.";
				$action = '';
			} // end of bad query
		} // end of > 1 element in notes		
	} // of PMC 1205
	
	if ($err == '') {
		$ret = AddNewOrder($ord_entered_by);
		
		if ($ret == "Failed") {
			trigger_error($_SESSION['sn_error']);
			$err = $_SESSION['sn_error'];
		} else {
			$_SESSION['sn_goodorder'] = 'Y';
			// $_SESSION['sn_order'] should have been set by AddNewOrder. 
		} // end of good AddNewOrder
	}
}

// orders record and sn_order should now exist.  Retrieve the data.
if ($err == '') {
	if (!isset($_SESSION['sn_order']) || !$_SESSION['sn_order'] > 0) {
		trigger_error("No order ID in session for new order being entered by "
			. $ord_entered_by . ". Cannot retrieve the order data.");
		$err = "No order ID in session.  Cannot retrieve the order data.  If this "
			.	"problem persists, contact Tech Support and advise them of this message.";
			
	} else {
		$ord = $_SESSION['sn_order'];
		// retrieve the order data.
		$sql = "SELECT orders.*, addendums.*, lender_forms.*, lender_uploads.* "
			.  "FROM orders "
			.  "LEFT JOIN addendums ON orders.ord_adden_id = addendums.adden_id "
			.  "LEFT JOIN lender_forms ON orders.ord_lender_id = lender_forms.lender_id "
			.  "LEFT JOIN lender_uploads ON orders.ord_id = lender_uploads.uploads_ord "
			.  "WHERE orders.ord_id = " . $ord;
		$qry = mysqli_query($conn, $sql);
		
		if (!$qry) {
			trigger_error("Failed retrieving order data after converting to live order:\r\n" 
				. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
			$err = "This new order has been entered, but the system could not retrieve it. "
				.	"Once you return to the Main Menu page, you should find it in your "
				.	"list of Pending orders.<br><br>"
				.	"Go to the Order Information page for the new order and you can "
				. 	"click the link there to enter any payment.<br><br>"
				.	"If you see this same error on another new order, please contact Tech "
				.	"Support.";
				 
		} elseif (mysqli_num_rows($qry) == 0) {
			trigger_error("No orders record was returned for order ID " . $ord . " when "
				. "reading back after save.");
			$err = "This new order has been entered, but the system could not retrieve it. "
				.	"Once you return to the Main Menu page, you should find it in your "
				.	"list of Pending orders.<br><br>"
				.	"Go to the Order Information page for the new order and you can "
				. 	"click the link there to enter any payment.<br><br>"
				.	"If you see this same error on another new order, please contact Tech "
				.	"Support.";
			mysqli_free_result($qry);
			
		} else {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
			mysqli_free_result($qry);
		} // end of query for order data
	} // end of valid sn_order
} // end of no errors

if ($err == '') {
// Get the other data.
	$sql = "SELECT ca_name, ca_inspections_enable, ca_rules_changes_int, cam.* " 
		.	"FROM ca1 "
		.	"INNER JOIN ca2 ON ca1.ca_id = ca2.ca_id "
		.	"INNER JOIN cam ON ca1.ca_cam = cam.cam_id "
		.	"WHERE ca1.ca_id = " . $ord_ca;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to retrieve supplemental data:\r\n  Err: "
			 . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
		$err = "Unable to retrieve supplemental data.  You can return to the order by finding "
			 . "it in your orders list.  If the "
			 . "problem persists, contact Tech Support.";
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		$camname = HTMLPrep($cam_name);
		$assnname = HTMLPrep($ca_name);
		mysqli_free_result($qry);
	}
}

if ($err == '') {
// Get the product data.
	$sql = "SELECT * FROM products WHERE prod_id = " . $ord_prod_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to retrieve product data:\r\n  Err: " 
			. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
		$err = "Unable to retrieve product data.  You can return to the order by finding "
			 . "it in your orders list.  If the "
			 . "problem persists, contact Tech Support.";
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
	}
}

if ($err == '') {
	// Format home address for display.
	$addr = trim($ord_home_house . " " . $ord_home_street);
	if ($ord_home_unit > '') $addr .= " #" . $ord_home_unit;
	if ($ord_home_city > '') $csz = $ord_home_city;
	else $csz = '';
	if ($csz > '') $csz .= ", ";
	$csz .= $ord_home_state;
	$csz = trim($csz . "  " . $ord_home_zip);
	
	// Format product name for display.
	if ($ord_lender_id < 0)			$txt = '';
	elseif ($ord_lender_id == 0) 	$txt = "Manual";
	else 							$txt = "Automated";
	$report_name = BuildProductName($prod_display_name, $adden_name, $lender_name, $uploads_bank, $ord_update_for, $txt);
}

// If the order has no charges and is not flagged no charge, change to no charge.
if ($err == '' && $action == "continue" && $ord_fee_total == 0) {
	$ord_payment_method = "(No Charge)";
}	
if ($err == '' && $action == "continue" && $ord_payment_method == "(No Charge)") {
	$ord_payment_received = 'Y';
	if ($ord_inspect == "Y") {
		$ord_status = "Inspection";
		$ord_status_next = "New";
	} else {
		$ord_status = "New";
		$ord_status_next = "";
	}
	$sql = 'UPDATE orders SET '
		.	'ord_payment_method = "(No Charge)", '
		.	'ord_payment_received = "Y", '
		.	'ord_status = "' . $ord_status . '", '
		.	'ord_status_next = "' . $ord_status_next . '" '
		.	'WHERE ord_id = ' . $ord_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed when setting order " . $ord_number . " to 'No Charge':\r\n  Err: "
			. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
		$err = "This order has no charges, but we were unable to update it accordingly.<br>"
			. "Please contact Tech Support immediately so that this can be corrected."; 
		$action = '';
	}
}

// If payment was received with order, update Entered history record.
if ($err == '' && $action == "continue" && $ord_fee_paid < 0) {
	
	$amt = number_format($ord_fee_paid * -1, 2);

	if ($ord_payment_method == "Cash") {
		$txt = "$" . $amt . " Cash received with order.";
		if ($ord_ck_number > '' && $ord_ck_number != "(n/a)") {
			$txt .= " Receipt # " . $ord_ck_number;
		}

	} else {
		if ($ord_payment_method == "Check") 			
			$txt = "Check # " . $ord_ck_number . ' for ';
		elseif ($ord_payment_method == "Money Order")	
			$txt = "Money Order " . $ord_ck_number . ' for ';
		else 											
			$txt = "";
		$txt .= "$" . $amt . " received with order.";
	}
	
	$sql = 'UPDATE orders_history SET '
		.	'hist_note = "' . $txt . '", '
		.	'hist_amt = ' . $amt
		.	' WHERE hist_ord_id = ' . $ord_id . ' AND hist_action = "Entered"';
	$qry = mysqli_query($conn, $sql);
	
	if (!$qry) {
		trigger_error("Failed to update history record with payment for order " 
			. $ord_number . ".\r\n  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
		$err = "Failed when updating history record with payment information.<br>"
			. "The order has been entered but no acknowledgement/receipt has been sent. "
			. "Please send manually by using the Email Order Info button on the Order "
			. "Information page.  (Be sure to check that all order options are "
			. "correct before doing so.<br><br>"
			. "If you see this error again please advise Tech Support so that we can "
			. "investigate.";
	}
}

if ($err == '' && $action == "continue") {
	if ($cardavail) {
		// Go to credit card page.
		// Note: action = goto prevents "complete" dialog box.
		$action = "goto";
		$lnk = "adiPaymentTerms.php?new=Y";
		setcookie('cc_test', 'terms', time()+3600, "/");
		
	} else {
		// We're done.  Send the emails.
		$sql = 'SELECT hist_id FROM orders_history '
			.	'WHERE hist_ord_id = ' . $ord_id . ' AND hist_action = "Entered"';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Query to retrieve HistID for Ack email failed:\r\n  Err: "
				. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
			$err = "The order has been entered but we were unable to send the "
				. "acknowledgement email.  Please send it manually using the button "
				. "on the Order Info page.  The order number is " . $ord_id . ".";
				
		} elseif (mysqli_num_rows($qry) == 0) {
			trigger_error("No history record returned for sending of Ack email for "
				. "Order " . $ord_number);
			$err = "The order has been entered but we were unable to retrieve the history "
				. "record needed to send the "
				. "acknowledgement email.  Please send it manually using the button "
				. "on the Order Info page.  The order number is " . $ord_id . ".";
		} else {
			$row = mysqli_fetch_row($qry);
			$histid = $row[0];
			mysqli_free_result($qry);
			$txt = SendEmail("Ack", $histid);
			if ($txt == "Success!") {
				$action = "finished";		
				$lnk = "adiMain.php";
				$_SESSION['sn_goodemail'] = "Y";
			} else {
				trigger_error("Send of Ack email failed for order " 
					. $ord_number . ". SendEmail() returned " . $txt);
				$err = "The order has been entered but we were unable to send the "
					. "acknowledgement email.  Please send it manually using the button "
					. "on the Order Info page.  The order number is " . $ord_number . ".";
			}
		}
		
		// if inspection assigned, send email to inspector.
		// Do NOT do this for CMG.
		if ($ord_cam != 492) {
			if (isset($_SESSION['sn_insp']) && $_SESSION['sn_insp'] > 0
			&& isset($_SESSION['sn_inspector']) && $_SESSION['sn_inspector'] > 0) {
				$txt = SendInspEmail("assign", $_SESSION['sn_insp']);
				if ($txt > '') {
					trigger_error("Send of Inspection Assignement email failed for order" 
						. $ord_number . ". SendInspEmail() returned\r\n  " . $txt . "\r\n");
					$err .= "<br><br>We were unable to send the Inspection Assignment email. "
						.  "Please advise the inspector manually.";
					$action = "";
					$lnk = "";	
				} else {
					$_SESSION['sn_goodinsp'] = "Y";
				}
			} // end of inspection was assigned
		} // end of cam not 492
		
	} // end of online payment or not
	
	// Won't be coming back here, so remove this page from the stack.
	PagePop();
}

if ($err == '' && $action == "cancel") {
	// This order has been cancelled.  Remove all related records.
	
	$sql = "DELETE FROM orders WHERE ord_id = " . $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to delete the orders record for cancelled order " 
			. $ord_number . ":\r\n  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
		$err = "Unable to delete the order record for cancelled order "
			. $ord_number . ". Please contact Tech Support so "
			.	"that they can delete it manually.";
	} else {
		$msg = "The order record was successfully deleted.\\n";
	}
	
	// Delete any existing HUD record.
	$sql = "DELETE FROM lender_hud_data "
		.	"WHERE HUD_ord = " . $ord;
	$qry = mysqli_query($conn, $sql);
	
	$sql = "DELETE FROM inspections WHERE insp_ord_id = " . $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to delete the inspection record for cancelled order " 
			. $ord_number . ":\r\n  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
		$err .= "<br>Unable to delete the inspection record.  Please contact Tech "
			. "Support so that they can delete it manually.";
	} elseif (mysqli_affected_rows($conn) > 0) {
		$msg .= "The inspection record was successfully deleted.\\n";
	}
	
	// This function resets $err, so save that value before calling.
	$err_hold = $err;
	$err = '';
	$txt = RemoveManualLenderForm($conn, $cam_code, $ord_ca, $ord_entered_by, $ord);
	if ($txt == "Y" && strlen($err) == 0) {
		$msg .= "Removed uploaded manual lender form.\\n";
	}
	if (strlen($err_hold) > 0) $err_hold .= '<br>';
	$err = $err_hold . $err;
	
	if ($err == '') {
		$sql = "DELETE FROM orders_history WHERE hist_ord_id = " . $ord;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed to delete the history records for cancelled order "
				. $ord_number . ":\r\n  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
			$err = "Unable to delete the history records.  Please contact Tech Support so "
				.	"that they can delete them manually.";
		} else {
			$msg .= "\\nThe order was successfully deleted.";
		}
	}
		
	// Where to go?
	if ($err > '') {
		$action = '';
	} else {
		$lnk = "adiMain.php";
		$action = "goto";
	}
}

// Apply any payment received with order.
if ($err == '' & $action == "payment") {
	$ord_ck_number 	= NullPost('ord_ck_number');
	$ord_fee_paid	= TextToNumber($_POST['ord_fee_paid']);
	
	if (!is_numeric($ord_fee_paid) || ($ord_fee_paid == 0 && $ord_fee_balance_due != 0)) {
		$msg .= " - You must enter the amount of the payment.\\n";
	}
	
	if (!$ord_ck_number > '') {
		if ($ord_payment_method == "Money Order") 	
			$msg .= " - Please enter the ID number.\\n";
		elseif ($ord_payment_method == "Check")	
			$msg .= " - Please enter the check number.\\n";
		elseif ($ord_payment_method == "Cash")		
			$msg .= " - Please enter the receipt number.\\n";
	}
	if ($msg > '') {
		$msg = "Please correct the following for the payment:\\n" . $msg
			.  "\\nWhen finished, click the Post Payment button again.";
		$action = '';
		$ord_fee_paid = 0;
		$ord_ck_number = '';
		
	} else {
		// post the payment.
		
		if ($ord_fee_paid > 0) $ord_fee_paid = $ord_fee_paid * -1;
		$ord_fee_balance_due = 
			$ord_fee_total + $ord_fee_paid + $ord_fee_credits + $ord_fee_refunded;
		
		// order must be saved before due date can be calculated or inspection can be added.
		$sql = 'UPDATE orders SET'
			.	' ord_ck_number = "' . $ord_ck_number . '",'
			.	' ord_fee_paid = ' . $ord_fee_paid . ','
			.	' ord_fee_balance_due = ' . $ord_fee_balance_due;
			
		if ($ord_fee_balance_due <= 0) {
			$sql .= ', ord_payment_received = "Y"'
				.	", ord_payment_time = NOW()";
			if ($ord_inspect == "Y") {
				$sql .= ', ord_status = "Inspection", ord_status_next = "New"';
			} else {
				$sql .= ', ord_status = "New", ord_status_next = ""';
			}
			
		} else {
			$sql .= ', ord_payment_received = "N"'
				.	', ord_status = "Payment"'
				.	", ord_payment_time = NULL"
				.	", ord_due_date = NULL";
			if ($ord_inspect = 'Y') {
				$sql .= ', ord_status_next = "Inspection"';
			} else {
				$sql .= ', ord_status_next = "New"';
			}
		}
		$sql .=	' WHERE ord_id = ' . $ord_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed when posting payment to order " . $ord_number
				. ":\r\n  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
			$err = "Failed when posting payment to order. Please advise Tech Support.";
		} else {
			$msg = "The payment has been posted to the order. "
				. "Please verify the amount before continuing.\\n";
			if ($ord_fee_balance_due <= 0 && $ord_inspect == 'Y' && $ord_inspect_id < 1) {
				$_SESSION['sn_error'] = '';
				if (!InspectionAdd($ord_id)) {
					trigger_error($_SESSION['sn_error']);
					$_SESSION['sn_error'] = '';
					$msg .= "\\nNOTE: Could not add inspection record!\\n"
						. "Please advise Tech Support so that order can be corrected.";
				} else {
					$ord_inspect_id = $_SESSION['sn_insp'];
					$sql = 'UPDATE orders SET ord_inspect_id = ' . $_SESSION['sn_insp']
						.	' WHERE ord_id = ' . $ord_id;
					$qry = mysqli_query($conn, $sql);
					if (!$qry) {
						trigger_error('Failed when adding insp ID of ' . $_SESSION['sn_insp']
							. ' to order ' . $ord_number . "\r\n  Err: "
							. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
						$msg .= "\\nNOTE: System failed to add the inspection ID to the order."
							. "Please advise Tech Support so that order can be corrected.";
					}
				} // end of failed to add inspection to order
				$_SESSION['sn_insp'] = 0;
				unset($_SESSION['sn_inspector']);
				unset($_SESSION['sn_new_inspector']);
			} // end of update for inspection
			
			// read back data
			$sql = 'SELECT * FROM orders WHERE ord_id = ' . $ord_id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Readback prior to calling CalcDueDate() failed:\r\n  Err: "
					. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\nOrder will not have "
					. "a valid due date.");
			} else {
				$row = mysqli_fetch_assoc($qry);
				extract($row);
				
				// get the new due date and update the order (payment info must be saved beforehand)
				global $ord_id, $ord_entered_time, $ord_payment_time, $ord_payment_received, 
						$ord_status, $ord_rush, $ord_prod_id, $new_due_date;
				$new_due_date = '';
				
				if (!CalcDueDate("NewOrder5", $ord_id)) {
					trigger_error("Due date calculation failed when check entered with order " . $ord_number);
				} else {
					if (GoodDate($new_due_date)) {
						$sql = "UPDATE orders SET ord_due_date = '" . date('Y-m-d', strtotime($new_due_date)) . "' "
							. "WHERE ord_id = " . $ord_id;
						$qry = mysqli_query($conn, $sql);
						if (!$qry) {
							trigger_error("Failed to add Due Date to order:\r\n  Err: " 
								. mysqli_error($conn) . "/r/n  SQL: " . $sql . "\r\n");
							$msg .= "\\nNOTE: System failed to add due date of '" . $new_due_date 
								.	"' to the order. Please advise Tech Support so that order can be corrected.";
						} // end of failed due date update to order
					} else {
						trigger_error("Function CalcDueDate() did not return a valid date (" . $new_due_date 
							. ") for order " . $ord_id);
					} // end of bad due date returned
				} // end of failed CalcDueDate()
			} // end of good readback
		} // end of payment was posted
	} // end of good payment info provided
} // end of action = payment

if ($err == '' && $action == "adjust") {
	$lnk = "adiAdjustCharges.php";
	$action = "goto";
}
if ($err == '' && $action == "options") {
	$lnk = "adiChangeOptions.php";
	$action = "goto";
}

mysqli_close($conn);

if ($action == "finished") {
	$msg = '';
	if ($_SESSION['sn_goodorder'] == "Y") $msg .= "Your order was entered successfully.";
	if ($_SESSION['sn_goodemail'] == "Y") {
		if ($ord_payment_method == "(No Charge)" || $ord_payment_method == "At Closing") {
			$msg .= "\\n An acknowledgement was emailed to the customer.";
		} elseif ($ord_payment_received == "Y") {
			$msg .= "\\nA receipt was emailed to the customer.";
		} else {
			$msg .= "\\nA request for payment was emailed to the customer.";
		}
	} else {
		$msg .= "\\nThe customer did NOT receive an email.  Please send it manually.";
	}
	if ($_SESSION['sn_goodinsp'] == "Y") {
		$msg .= "\\nThe inspector was sent an email to proceed with the inspection.";
	}
	$action = "goto";
	$lnk = "adiMain.php";
}

if ($err > '') $msg = '';

$snusercam = $_SESSION['sn_user_cam'];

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

<title>Adjustments &amp; Payments</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var msg = "<?php echo $msg;?>";

if (msg > '') {
	alert(msg);
}

if (actn == "goto" && lnk > '') {
//	alert('OK?');
	window.location.replace(lnk);
}

function Cancelled()
{
// NOTE: At this point, order has been entered.	
	var msg = "Are you sure? \n\n"
			+ "If you click 'OK' the order will be deleted from the system and you will have to " 
			+ "re-enter the order.\nClick 'Cancel' to stay on this page.";
	if (!(confirm(msg))) return;
	SubmitIt('cancel');
}

function ChangedCardAvail()
{
	var avail = document.getElementById('cardavailck').checked;
	if (avail) document.getElementById('cmdContinue').value = "Enter Card Info";
	else document.getElementById('cmdContinue').value = "Enter Order";
}

function ChangedCkNum()
{
	var ck = document.getElementById('ord_ck_number').value;
	document.getElementById('ord_ck_number').value = ck.toUpperCase();
}

function ChangedPaymentAmt()
{
	var newamt = document.getElementById('ord_fee_paid').value;
	document.getElementById('ord_fee_paid').value = NumFormat(NumFloat(newamt));
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiNewOrder5);
	document.getElementById('cmdContinue').disabled = true;
	document.adiNewOrder5.submit();
}

</script>

<style>
</style>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>
<body>
<div class="container">
<form name="adiNewOrder5" action="adiNewOrder5.php" method="post">

<?php 
PageHeader('New Order - Step 4 - Adjustments & Payments');
if ($err > '') { 
	$err = '<br>' . $err . '<br><br>'
		. '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
	echo $err;
	die();
} 
?>


<input type="hidden" name="action" 	id="action" value="<?php echo $action;?>" />

<table style="width:99%">
    <tr>
    	<td style="vertical-align:top">
        	<table>
				<tr>
                    <td style="width:5px">&nbsp;</td>
                	<td>Order Number:&nbsp;&nbsp;</td>
                    <td><b><?php echo $ord_number;?></b></td>
				</tr>
				<tr>
                    <td style="width:5px">&nbsp;</td>
                	<td>Report Type:&nbsp;&nbsp;</td>
                    <td><b><?php echo $report_name;?></b></td>
				</tr>
            	<tr><td colspan="3" style="height:5px"></td></tr>
            	<tr id="CAMRow">
                    <td style="width:5px">&nbsp;</td>
                    <td style="width:150px"><?php
                    	if ($cam_type == "C") 	echo "Collection Agency:";
                    	else echo "Management Firm:";?>
                    </td>
			        <td><b><?php echo $camname;?></b></td>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                    <td>Association Name:</td>
                    <td><b><?php echo $assnname;?></b></td>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                    <td>Home Address:</td>
                    <td><b><?php echo $addr;?></b></td>
                    <td>&nbsp;</td>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                    <td>City/State/Zip:</td>
                    <td colspan="2"><b><?php echo $csz;?></b></td>
                </tr>
            	<tr><td colspan="3" style="height:5px"></td></tr>
                <tr>
                    <td>&nbsp;</td>
                    <td>Current Owner(s):&nbsp;</td>
                    <td><b><?php 
						if ($ord_home_owner > '') echo $ord_home_owner;
						else echo '(None on file.)';?></b></td>
                </tr><?php

	if ($prod_seller_info != "N") { ?>
                <tr>
                    <td>&nbsp;</td>
                    <td>Seller(s):&nbsp;</td>
                    <td><b><?php 
						if ($ord_seller_name > '') echo $ord_seller_name;
						else echo '(Not provided.)';?></b></td>
                </tr><?php
	} ?>
            	<tr><td colspan="3" style="height:5px"></td></tr>
                <tr>
                    <td>&nbsp;</td>
                	<td>Requestor:</td>
                    <td><b><?php echo $ord_rqstr_name;?></b></td>
                </tr><?php
				
			if ($ord_rqstr_company > '') { ?>
                <tr>
                    <td>&nbsp;</td>
                	<td>Company:</td>
                    <td><b><?php echo $ord_rqstr_company;?></b></td>
                </tr><?php
			} ?>
                <tr>
                	<td>&nbsp;</td>
                    <td style="padding-top:5px">Order Notes:</td>
                    <td style="padding-top:5px"><?php echo $ord_notes;?></td>
                </tr>
            </table>
        </td>
                
        <td style="text-align:right; vertical-align:top">
        	<table style="float:right; border-spacing:1px">
            	<tr>
                	<td style="text-align:left; height:25px"><a href="javascript: Cancelled()">Cancel This Order</a></td>
                </tr>	
            	<tr>
                	<td style="text-align:left; height:25px"><a href="javascript: SubmitIt('adjust')">Adjust Charges</a></td>
                </tr>	
            	<tr>
                	<td style="text-align:left; height:25px"><a href="javascript: SubmitIt('options')">Change Options</a></td>
                </tr>	
            </table>
        </td>
    </tr>
	<tr>
    	<td colspan="2" style="text-align:center; padding-top:10px; padding-bottom:20px; 
 		color:rgb(#a00000); font-size:larger">
    		<b>Verify your selections and charges, then click the button below.</b>
        </td>
    </tr>
	 
</table>

<table>
	<tr>
    	<td style="vertical-align:top">
            <table>
                <tr><td colspan="4" class="grouphead" style="font-size:110%; padding-bottom:5px"><b>Summary of Charges</b></td></tr>
                <tr>
                    <td style="width:10px">&nbsp;</td>
                    <td>Report Fee</td>
                    <td style="width:100px; text-align:right"><?php echo '$' . number_format($ord_fee_report, 2);?></td>
					<td>&nbsp;</td>
                </tr>
            <?php if ($ord_lender_id > -1) 
            {	?>
                <tr id="lendRow">
                    <td style="width:10px">&nbsp;</td>
                    <td>Special Lender Report</td>
                    <td style="text-align:right"><?php 
                    	echo number_format($ord_fee_lender, 2);?>
                    </td>
                    <td>&nbsp;</td>
                </tr>
            <?php
            }
            
			if ($ord_payment_method != "(No Charge)") { ?>
                <tr>
                	<td>&nbsp;</td>
                    <td><?php			
						if (OnlinePayment($ord_payment_method)) {
							echo "Processing Fee";
                        } else {
                        	echo "Payment ";
                        	if (!$ord_payment_method == "At Closing");
                        	else echo "by " . $ord_payment_method; 
                        } ?>
                    </td>
                    <td style="text-align:right"><?php 
						echo number_format($ord_fee_payment, 2);?>
                    </td>
                    <td>&nbsp;</td>
                </tr><?php
            }
			
                if ($cam_inspections_enable == 'N' || $ca_inspections_enable == 'N' || $prod_inspections_enable == "N" || $prod_inspections_enable == "I") { 
                    // Don't show this row.
                } else {	?>
                <tr id="inspRow" style="display:none">
                    <td>&nbsp;</td>
                    <td>Inspection Fee</td>
                    <td style="text-align:right"><?php 
                    	echo number_format($ord_fee_inspection, 2);?>
                    </td>
                    <td>&nbsp;</td>
                </tr>
            <?php
                }	?>
                                
                <tr>
                	<td>&nbsp;</td>
                    <td>Rush Fee</td>
                    <td style="text-align:right"><?php 
                    	echo number_format($ord_fee_rush, 2);?>
                    </td>
                    <td>&nbsp;</td>
				</tr>
                
                <tr style="display:none">
					<td>&nbsp;</td>
                    <td>Printing Fee</td>
                    <td style="text-align:right"><?php 
                    	echo number_format($ord_fee_printing, 2);?>
                    </td>
                    <td>&nbsp;</td>
                </tr>
                <tr style="display:none">
                	<td>&nbsp;</td>
                    <td>Handling Charge</td>
                    <td style="text-align:right"><?php 
                    	echo number_format($ord_fee_handling, 2);?>
                    </td>
                    <td>&nbsp;</td>
                </tr>
                <tr style="display:none">
                	<td>&nbsp;</td>
                    <td>Shipping</td>
                    <td style="text-align:right"><?php 
                    	echo number_format($ord_fee_shipping, 2);?>
                    </td>
                    <td>&nbsp;</td>
                </tr>
                
		<?php
            $tax = $ord_fee_tax_state + $ord_fee_tax_county + $ord_fee_tax_local + $ord_fee_tax_fed;
            if ($tax > 0) {  ?>
                <tr>
                	<td>&nbsp;</td>
                    <td>Sales Tax</td>
                    <td style="text-align:right"><?php 
                    	echo number_format($tax, 2);?>
                    </td>
                    <td>&nbsp;</td>
                </tr>
		<?php 
            }	?>
            
                <tr>
                    <td>&nbsp;</td>
                    <td style="height:25px"><b>Total Charges</b></td>
                    <td style="text-align:right;border-top-style:solid;
 		 border-top-width:thin"><b>$<?php 
						echo number_format($ord_fee_total, 2);?></b></td>
                    <td id="adjust" style="padding-left:25px"><?php
                    	if ($ord_payment_method == "(No Charge)") { ?>
                    		No Charge Order<?php
                    	} elseif ($ord_fee_balance_due > 0) { ?>
                    		<a href="javascript: SubmitIt('adjust')">Adjust Charges</a><?php
                    	} ?>	
                    </td>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                    <td>Total Paid</td>
                    <td style="text-align:right"><?php 
                    	echo number_format($ord_fee_paid, 2);?>
                    </td>
                    <td>&nbsp;</td>
                </tr>
<?php		if ($ord_fee_credits < 0) { ?>
				<tr>
                    <td>&nbsp;</td>
                    <td>Credits</td>
                    <td style="text-align:right"><?php 
                    	echo number_format($ord_fee_credits, 2);?>
                    </td>
                    <td>&nbsp;</td>
                </tr><?php
		} ?>
                <tr style="vertical-align:bottom">
                    <td>&nbsp;</td>
                    <td style="height:25px"><b>Total Due</b></td>
                    <td style="text-align:right; border-top-style:solid; border-top-width:thin">
                    	<b>$<?php echo number_format($ord_fee_balance_due, 2);?></b>
                    </td>
					
					<td id="cardavailCol" style="padding-left:25px">
					<?php if ($ord_payment_method == "Credit Card") { ?>
						<input type="checkbox" name="cardavailck" id="cardavailck" 
							onclick="ChangedCardAvail('')"
							<?php if ($cardavail) echo ' checked';?>>
			 				I have the credit card information.<?php 
					} ?>
                    </td>
                </tr>
				<tr><td  colspan="4">&ensp;</td></tr>
            </table>
		</td>  <!-- end of left side -->
        
        <td style="vertical-align:top">	<!-- Begin right side -->
            <table id="pmts" style="border-spacing:2px; margin-left:50px">
                <tr>
                	<td colspan="3" class="grouphead" style="height:25px; vertical-align:top; text-align:center">
                		<b>Enter Payment Received With Order</b>
                	</td>
                </tr>
                <tr>
                	<td colspan="3" class="adiblue" style="text-align:center; font-size:smaller">
						Only <u>one</u> payment can be posted here.<br>
						If more than one was received with the order, it's<br> 
						best to post them all after the order is entered.
                    </td>
                </tr>
                <tr><td colspan="3" style="height:10px"></td></tr>
                <tr>
                    <td style="width:30px">&nbsp;</td>
                    <td><?php
						if ($ord_payment_method == "Check") 			echo "Check #";
						elseif ($ord_payment_method == "Money Order") 	echo "Serial #";
						elseif ($ord_payment_method == "Cash")			echo "Receipt #"; ?>
                    </td>
                    <td>
                    	<input type="text" name="ord_ck_number" id="ord_ck_number" size="8" 
                        	onchange="ChangedCkNum()" value="<?php echo $ord_ck_number; ?>"  />
                    </td>
                </tr>
                <tr>
                	<td>&nbsp;</td>
                    <td>Amount</td>
                    <td><input type="text" name="ord_fee_paid" id="ord_fee_paid" size="8"
                    	onchange="ChangedPaymentAmt()"
                    		style="text-align:right" value="<?php 
							if ($ord_fee_paid < 0) echo '';
							elseif ($ord_fee_balance_due == 0) echo '';
							else echo number_format($ord_fee_balance_due, 2);?>" />
                    </td>
                </tr>
                <tr>
                	<td colspan="3" style="height:50px; text-align:center">
                    	<input type="button" name="cmdPmt" id="cmdPmt" value="Post Payment"
                        	onclick="SubmitIt('payment')"  />
                    </td>
                </tr>
                <tr>
                	<td colspan="3" class="adiblue" style="font-size:80%; text-align:center">
 	If you make a mistake, simply enter the corrected<br>information and post the payment again.<br>(This will not result in it being applied twice.)
                    </td>
                </tr>
            </table>
        </td>
	</tr>
	<tr>
    	<td colspan="3" style="height:40px; text-align:center;
 			vertical-align:bottom">
<?php        	
		if (OnlinePayment($ord_payment_method) && $ord_3rd_party_pmt != "Y"
				&& $cardavail) {
			$btn = "Enter Card Info";
		} else {
			$btn = 'Enter Order';
		}
?>			
        	<input type="button" id="cmdContinue" onclick="javascript: SubmitIt('continue')" value="<?php echo $btn;?>" />
        </td>
    </tr>
</table>    

<script type="text/javascript">
// Initialize form.
	// remove any previously entered check number
	document.getElementById('ord_ck_number').value = '';
		
	var camtype = "<?php echo $cam_type;?>";
	var clntuser = "<?php if ($snusercam > 0) echo 'Y'; else echo 'N';?>";
	var amtdue = parseFloat("<?php echo $ord_fee_balance_due;?>");
	if (clntuser == "Y" || camtype == "I") document.getElementById('CAMRow').style.display = "none";

	var meth = "<?php echo $ord_payment_method;?>";
	if (amtdue == 0) {
		// hide both the payment table and the checkbox
		document.getElementById("cardavailCol").style.display = "none";
		document.getElementById("pmts").style.display = "none";
		
	} else if (meth == "Credit Card") {
		// show the card available check box
		document.getElementById("cardavailCol").style.display = "";
		document.getElementById("pmts").style.display = "none";
		
	} else if (meth == "Check" || meth == "Cash" || meth == "Money Order") {
		// Show the pmt received with order table, hide the checkbox.
		document.getElementById("pmts").style.display = "";
		document.getElementById("cardavailCol").style.display = "none";
	}

	document.getElementById('action').value = '';

</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
