<?php
include_once("adiInclude.php");
include_once("adiIncludeReminders.php");
session_start();
$_SESSION['sn_user_id'] = 1;
$_SESSION['sn_user_type'] = "System Admin";
$_SESSION['sn_user_name'] = "System";
$_SESSION['sn_error'] = '';


/*
	CHANGE WRITING OF LOG TO SENDING SUMMARY EMAIL TO CLIENT.
	CHANGE TO ONLY SEND ONE REMINDER AT 30 DAYS, THEN CANCEL ORDER AFTER 60 DAYS.
	
	If order is more than 60 days since delivery/closing date, cancel the order.
	If more than 30 days, and no reminder sent, send a reminder.
	Single pass through code, no web output. Sends email to client showing number
	  of orders cancelled and number of reminders sent.
	
	2022-02-28
		Created by Bruce.
*/

$specs = array();
$specs[8] = array("HMC", 30, 60, false);
//$specs[495] = array("PMC", 30, 60, false);

$log_file = '';
$log_text = '';

$conn = ConnectDB();


foreach ($specs as $cam_id => $ary) {
	$cam = $ary[0];
	$age = $ary[1];
	$int = $ary[2];
	$good = 0;
	$bad = 0;
	$reminders = 0;
	$cancelled = 0;
	$body = '';
	$errors = 0;
	
	// windows requires full local path for file.
	$body = $cam . " Unpaid Orders Processed " . date('D, M jS, Y H:i T', time()) . "<br>"
		. '<table style="borders: none">';
	
// Get data
	// We need to pull any unpaid orders with delivered date or closing date more than 30 days ago.
	// If closing date is there, use it. If not, use delivered date.
/*
SELECT ord_id, ord_cam, ord_number, ord_payment_received, ord_admin_xfer_flag, ord_closing_date
FROM orders
WHERE ord_cam = 8
AND ord_status = "Delivered"
AND ord_payment_method = "At Closing"
AND ord_delivered_time IS NOT NULL
AND IF(ord_closing_date IS NOT NULL,
 ord_closing_date < DATE_SUB(NOW(), INTERVAL 30 DAY),
 ord_delivered_time < DATE_SUB(NOW(), INTERVAL 30 DAY))
AND (ord_fee_balance_due > 0 OR ord_admin_xfer_flag = "N")
ORDER BY ord_closing_date, ord_delivered_time

*/
	$sql =  'SELECT ord_id, ord_cam, ord_number, ord_payment_received, ord_admin_xfer_flag, '
		.	'ord_closing_date '
		.	'FROM orders LEFT JOIN emails ON ord_id = email_order '
		.	'WHERE ord_cam = ' . $cam_id
		.	' AND ord_status = "Delivered"'
		.	' AND ord_payment_method = "At Closing"'
		.	' AND ord_delivered_time IS NOT NULL'
		.	' AND IF(ord_closing_date IS NOT NULL,' 
		.		' ord_closing_date < DATE_SUB(NOW(), INTERVAL ' . $age . ' DAY),'
		.		' ord_delivered_time < DATE_SUB(NOW(), INTERVAL ' . $age . ' DAY))'
		.	' AND (ord_fee_balance_due > 0 OR ord_admin_xfer_flag = "N")'
		.	' AND (email_type = "Admin" OR email_type = "Esc") '
		.	'ORDER BY ord_closing_date, ord_delivered_time';

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Error retrieving orders data:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n");
		break;
	}
	
	$ord_recs = mysqli_num_rows($qry);
	if ($ord_recs == 0) {
		mysqli_free_result($qry);
		break;
	}
	while($row = mysqli_fetch_assoc($qry)) {
		extract($row);
		// get last delivery
/*
SELECT MAX (hist_time) AS last_delivery FROM orders_history 
WHERE hist_ord_id = 163225
 AND (hist_action = "Emailed" OR hist_action = "Shipped" OR hist_action = "Picked Up")
*/
		$body .= '<tr><td>&ensp;' . $ord_number . '</td>';
		$last_delivery = '';		
		$sql2 = 'SELECT MAX(hist_time) AS last_delivery FROM orders_history '
			.	'WHERE hist_ord_id = ' . $ord_id
			.	' AND (hist_action = "Emailed" OR hist_action = "Shipped" OR hist_action = "Picked Up") ';
		$qry2 = mysqli_query($conn, $sql2);
		if (!$qry2) {
			trigger_error("Error retrieving last delivery for order " . $ord_number . ":\r\n  Err: " 
				. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
			$errors++;
		} elseif (mysqli_num_rows($qry2) == 0) {
			// no record - there should be
			$errors++;
			trigger_error("No MAX(hist_time) record returned for order " . $ord_id);
		} else {
			$row2 = mysqli_fetch_assoc($qry2);
			extract($row2);
			mysqli_free_result($qry2);
			if (strlen($last_delivery) == 0) {
				trigger_error("No last delivery date found for order " . $ord_number 
					. "\r\n  SQL: " . $sql2 . "\r\n");
				$errors++;
				$body .= '<td style="padding-left:5px">Error: No delivery date.</td>';
			} else {
				$last_delivery = date('Y-m-d', strtotime($last_delivery));
				if (!GoodDate($ord_closing_date)) $ord_closing_date = $last_delivery;
				if ($ord_closing_date > $last_delivery) {
					$body .= '<td style="padding-left:5px">Closing ';
					$last_delivery = $ord_closing_date;
				} else {
					$body .= '<td style="padding-left:5px">Delivered ';
				} 
				$body .= date('M d Y', strtotime($last_delivery)) . '</td>';
				if (strtotime($last_delivery . " + 60 day") < time()) {
	//				$cancel = CancelOrder($ord_id);
					$cancel = true;
					if ($cancel) {
						$cancelled++;
						$body .= '<td style="padding-left:5px">Cancelled</td>';
					} else {
						$errors++;
						trigger_error("Failed when cancelling order " . $ord_number 
							. ".\r\n  Function returned " . $cancel .  "\r\n");
						$body .= '<td style="padding-left:5px">Error: Failed to cancel</td>';
					}
				} else {
					// See if a reminder has been sent
/*
SELECT email_time FROM emails
WHERE email_order = 150770
 AND email_success = "Y"
 AND (email_type = "Esc" OR email_type = "Admin")
ORDER BY email_time DESC
*/
					$sql2 = 'SELECT email_time FROM emails '
						.	'WHERE email_order = ' . $ord_id
						.	' AND email_success = "Y"'
						.	' AND (email_type = "Esc" OR email_type = "Admin")'
						.	'ORDER BY email_time DESC';
					$qry2 = mysqli_query($conn, $sql2);
					if (!$qry) {
						trigger_error("Error retrieving emails sent for order " . $ord_number . ":\r\n  Err: "
							. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
						$errors++;
						$body .= '<td style="padding-left:5px">Error: Reminders query failed.</td>';
					} elseif (mysqli_num_rows($qry2) > 0) {
						// reminder has already been sent
						// in future, add ability to send multiple, but limited, number of reminders
						mysqli_free_result($qry2);
						$body .= '<td style="padding-left:5px">Reminder already sent.</td>';
					} else {
						// send the reminder
						mysqli_free_result($qry2);
						$type = '';
						if ($ord_payment_received == "E") {
							$type = 'Esc';
						} elseif ($ord_admin_xfer_flag == "N") {
							$type = 'Admin';
						}
						if (strlen($type) == 0) {
							trigger_error("Invalid email type for order " . $ord_number);
							$body .= '<td style="padding-left:5px">Error: Invalid email type</td>';
							$errors++;
						} else {
							$result = "Success!";
	//						$result = SendReminder($type, $ord_id);
							if ($result == "Success!") {
								$reminders++;
								$body .= '<td style="padding-left:5px">Reminder sent.</td>';
							} else {
								$errors++;
								trigger_error("Reminder email for order " . $ord_number . " failed.\r\n"
									. "  Reason: " . $result);
								$body .= '<td style="padding-left:5px">Email failed.</td>';
							}
						} // end of good email type
					} // end of good query of emails
				} // end of order not cancelled
			} // end of delivery date found
		} // end of good query for last delivery
		$body .= '</tr>';
		if ($errors > 3) break;
	} // end of while loop for orders records for this client
	$body .= '</table>';
	mysqli_free_result($qry);
	
	$body .= '<br>Processed: ' . $ord_recs 
	. '<br> Cancelled: ' . $cancelled
	. '<br> Reminders: ' . $reminders
	. '<br> Errors: ' . $errors
	. '<br><br>';
	echo $body;
} // end of foreach

mysqli_close($conn);
// ADD SENDING OF EMAIL TO CLIENT HERE.

session_write_close();

?>
