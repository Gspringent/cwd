<?php

function LenderDataCreate($ord=-1, $lendid=-1)
{
	// Creates regular (not temporary) table with answers to special questions.
	// Stored procedure GetLenderData deletes this table upon completion.
	// Returns true if successful, false if not.

	// Create the table name.
	$tbl = "lenderrpt" . $ord;

	$conn2 = ConnectDB();

	// be sure temp table is not there
	$sql = 'DROP TABLE IF EXISTS `' . $tbl . '`';
	$qry = mysqli_query($conn2, $sql);

	$sqlc = ' CREATE TABLE `' . $tbl . '` ( '
		. '`temp_ord` INT NOT NULL';
	$sqli = 'INSERT INTO `' . $tbl . '` ( '
		. '`temp_ord`';
	$sqlv = ' ) VALUES ( ' . $ord;

	$sql = 'SELECT * FROM lender_answers '
		.	'WHERE ansr_ord = ' . $ord
		.	' AND ansr_lender = ' . $lendid;
	$qry = mysqli_query($conn2, $sql);
	if (!$qry) {
		trigger_error("Failed retrieving lender_answers for order " . $ord . ": "
			. mysqli_error($conn2) . '  SQL: ' . $sql);
		mysqli_close($conn2);
		return false;

	} else {
		while ($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			$sqlc .= ', `' . $ansr_field
				. '` MEDIUMTEXT CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL';
			$sqli .= ', `' . $ansr_field . '`';
			$sqlv .= ', "' . $ansr_value . '"';
		}
		mysqli_free_result($qry);

		$sqlc .= " ) ENGINE = INNODB";
		$sqli .= $sqlv . " )";

		$qry = mysqli_query($conn2, $sqlc);
		if (!$qry) {
			trigger_error("Could not create table " . $tbl . ": "
				. mysqli_error($conn2) . '  SQL: ' . $sqlc);
			mysqli_close($conn2);
			return false;

		} else {
			$qry = mysqli_query($conn2, $sqli);
			if (!$qry) {
				trigger_error("Failed when inserting record into lender_temp: "
					. mysqli_error($conn2) . '  SQL: ' . $sqli);
				mysqli_close($conn2);
				return false;
			} // end of bad insert
		} // end of good create query
	} // end of good query for answers

	mysqli_close($conn2);
	return true;
}

function AddNewOrder($tempID=-1)
{
/*
	Inserts a new order using the orders_temp data.
	Adds 'Entered' history record.
	Adds Inspection record if needed.
	Updates lender_hud_record, if applicable.
	Sets ord_payment_received to 'N'.

	DO NOT CALL THIS ROUTINE UNLESS EVERYTHING IS READY FOR THE ORDER TO BE ADDED.

	Existing database connection is assumed.

	NOTE: ord_rqstr_id will arrive with the ID of the user entereing the order. Session variable
		sn_rqstr holds the ID of the user who will have access to this order.  If sn_rqstr > 0, replace
		ord_rqstr_id with its value BUT ONLY IN THE ORDER RECORD.  LEAVE THE TEMP RECORD ALONE.
*/
	global $conn, $siteroot, $ord_id, $ord_status, $ord_status_next;

	if ($tempID == -1) {
		$_SESSION['sn_error'] = "Missing temp record ID.  Cannot add new order.";
		return 'Failed';
	}

	$rqstr_id = $tempID;
	$manrqstr = $tempID;
	$ord_id = -1;

	$sql = "SELECT orders_temp.*, lender_hud_data.HUD_id, homes.home_state, cam.cam_code, cam.cam_name, "
		.	"cam.cam_admin_fee_tracking, ca1.ca_inspector, ca2.ca_rules_changes_int, "
		.	"ca8.ca_closing_xfer_link, ca8.ca_closing_xfer_fee, products.prod_closing_info "
		.	"FROM orders_temp "
		.	"INNER JOIN homes ON orders_temp.ord_home = homes.home_id "
		.	"INNER JOIN cam ON orders_temp.ord_cam = cam.cam_id "
		.	"INNER JOIN ca1 ON orders_temp.ord_ca = ca1.ca_id "
		.	"INNER JOIN ca2 ON orders_temp.ord_ca = ca2.ca_id "
		.	"INNER JOIN ca8 ON orders_temp.ord_ca = ca8.ca_id "
		.	"INNER JOIN products ON orders_temp.ord_prod_id = products.prod_id "
		.	"LEFT JOIN lender_hud_data ON ord_entered_by = HUD_entered_by"
		.	" AND HUD_ord = -1 "
		.	"WHERE ord_entered_by = " . $tempID;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("AddNewOrder(): Failed to retrieve data from orders_temp: "
			. mysqli_error($conn) . '  SQL: ' . $sql);
		$_SESSION['sn_error'] = "A system error occurred so we cannot add your new order. "
			. "If the problem persists, please contact Tech Support.";
		return "Failed";
	}
	if (mysqli_num_rows($qry) == 0) {
		trigger_error("AddNewOrder(): No orders_temp record returned for rqstr_id " . $tempID);
		$_SESSION['sn_error'] = "We could not locate the data for your new order. "
			. "If the problem persists, please contact Tech Support.";
		mysqli_free_result($qry);
		return "Failed";
	}
	$row = mysqli_fetch_assoc($qry);
	extract($row);
	mysqli_free_result($qry);

	// Verify HUD record there.
	if ($ord_lender_id == 114 || $ord_lender_id == 115) {
		if (is_null($HUD_id)) {
			trigger_error("Function AddNewOrder(): No HUD data returned for user "
				. $ord_entered_by . ".");
			$_SESSION['sn_error'] = "We could not locate the HUD data you entered for your new order. "
				. "Please contact Tech Support.";
			return;
		}
	} // end of HUD order

	if (is_null($ca_closing_xfer_fee) || strlen($ca_closing_xfer_fee) == 0)
	$ca_closing_xfer_fee = 0;

	// For NV Disclosures, remove the buyer email from the cc: emails.
	if ($ord_report_type == "Disclosure" && $home_state == "NV") {
		if (strlen($ord_addl_emails) > 0 && strlen($ord_buyer_email) > 0) {
			$ord_addl_emails = str_replace($ord_buyer_email,"",$ord_addl_emails);
			$ord_addl_emails = str_replace(";;", ";", $ord_addl_emails);
			$ord_addl_emails = trim($ord_addl_emails);
			$ord_addl_emails = trim($ord_addl_emails, ";");
		}
	}
	// Save the new record to the orders table.
	$sql = 'INSERT INTO orders '
		.	'SELECT "", orders_temp.* FROM orders_temp '
		.	'WHERE ord_entered_by = "' . $tempID . '"';
	$qry = mysqli_query($conn, $sql);

	if (!$qry) {
		trigger_error("AddNewOrder(): Failed when inserting new orders record:\n  "
		. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		$_SESSION['sn_error'] = "We are unable to finalize your order at this time.  "
			. "The information you have entered so far has been saved as an incomplete "
			. "order and can be accessed from the link on the Main Menu page.<br><br>"
			. "If this problem persists, please contact Tech Support.";
		return "Failed";
	}

	if (mysqli_affected_rows($conn) == 0) {
		trigger_error("AddNewOrder(): New orders record was not inserted for "
			. "new order entered by " . $tempID . ".");
		$_SESSION['sn_error'] = "We are unable to finalize your order at this time.  "
			. "The information you have entered so far has been saved as an incomplete "
			. "order and can be accessed from the link on the Main Menu page.<br><br>"
			. "If this problem persists, please contact Tech Support.";
		return "Failed";
	}

	$ord_id = mysqli_insert_id($conn);
	$_SESSION['sn_order'] = $ord_id;

	// If we've made it to here, the temp record can be removed.
	// Delete the temp record.
	$sql = "DELETE FROM orders_temp WHERE ord_entered_by = " . $tempID;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		// Silent error, but may result in multiple orders if the customer sees the link
		//	and thinks the order did not go in.
		trigger_error("AddNewOrder(): Failed to remove temp_orders record:\n  "
			. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
	}

	// Update the new order record to reflect the new text order number, status,
	//	xfer payee, and xfer fee.
	$ord_number = '';
	$ord_number = BuildOrderNumber($cam_code, $ord_id);
	$my_date = date('Y-m-d H:i:s', time());

	// If CAM is collection agency, get the xfer payee.
	$xfer_name = $cam_name;
	if ($ca_closing_xfer_link > 0) {
		$sql = "SELECT mgmt_company FROM management_firms WHERE mgmt_id = "
			. $ca_closing_xfer_link;
		$qry = mysqli_query($conn, $sql);

		if (!$qry) {
			trigger_error("AddNewOrder(): Failed when retrieving collection agency management "
				. "company payee:\r\n  "
				. mysqli_error($conn) . "\r\n  SQL: " . $sql);
		} else {
			$row = mysqli_fetch_row($qry);
			$xfer_name = $row[0];
			mysqli_free_result($qry);
		}
	}

	// Set payment time and ord_due_date, if reqd.
	$ord_payment_time = "NULL";
	$ord_due_date = "NULL";
	$my_date = date('Y-m-d H:i:s', time());

	if ($ord_payment_method == "(No Charge)") $ord_payment_time = "'" . $my_date . "'";

	// add default admin_xfer_fee.
	$ord_admin_xfer_amt = $ca_closing_xfer_fee;

	// add above data to orders record.
	$sql = "UPDATE orders SET "
		 . 'ord_number = "' 			. $ord_number . '", '
		 . 'ord_admin_xfer_payee = "' 	. $xfer_name . '", '
		 . 'ord_admin_xfer_amt = '		. $ca_closing_xfer_fee . ', '
		 . "ord_entered_time = '" 		. $my_date . "', "
		 . "ord_payment_time = "		. $ord_payment_time . ", "	// these 2 are already formatted
		 . "ord_due_date = "			. $ord_due_date				//  with single quotes, if needed.
		 . " WHERE ord_id = " 			. $ord_id;

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("AddNewOrder(): Could not set order number, due date, etc.:\n  Err: "
			. mysqli_error($conn) . "\n  SQL:  " . $sql . "\n");
		$_SESSION['sn_error'] = "An error occurred when we tried to set some important information "
			. "for your order.  Please contact Tech Support immediately so that this can be corrected.<br>"
			. "You can leave a message at (877) 278-5188 or email us at "
			. '<a href="mailto:support@associationis.com">support@associationis.com</a>. Be sure to '
			. "provide your order number, " . $ord_number . ", and the approximate time the error "
			. "occurred.";
		return "Failed";
	}


	// determine beginning status
	if (!StatusSet($ord_id, "Function AddNewOrder()", true)) {
		trigger_error("Function AddNewOrder(): Failed when setting initial status for new order "
			. $ord_number);
		$ord_status = "New";
	}

	// If manual lender form, update the lender_uploads table with order number and set
	//	uploads_user to -1;

	if ($ord_lender_id == 0) {
		if ($manrqstr < 0) {
			trigger_error("AddNewOrder(): No user ID to use for updating lender_uploads."
				. " Order ID was " . $ord_id);
			$_SESSION['sn_error'] = "We could not update the information for your manual lender form. "
				. "This must be corrected before your order can be processed.  Please contact Tech "
				. "Support immediately so that this can be fixed.<br>"
				. "You can leave a message at (877) 278-5188 or email us at "
				. '<a href="mailto:support@associationis.com">support@associationis.com</a>. Be sure '
				. "to provide your order number, " . $ord_number
				. ", and the approximate time this error occurred.";
			return "Failed";
		}

		$sql = "UPDATE lender_uploads "
			.	"SET uploads_ord = " . $ord_id . ", uploads_user = -1 "
			.	" WHERE uploads_user = " . $manrqstr;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("AddNewOrder(): Failed when updating lender_uploads with order ID: "
				. mysqli_error($conn) . "  SQL: " . $sql);
			$_SESSION['sn_error'] = "We could not update the information for your manual lender form. "
				. "This must be corrected before your order can be processed.  Please contact Tech "
				. "Support immediately so that this can be fixed.<br>"
				. "You can leave a message at (877) 278-5188 or email us at "
				. '<a href="mailto:support@associationis.com">support@associationis.com</a>. Be sure to '
				. "provide your order number, " . $ord_number . ", and the approximate time this error occurred.";
			return "Failed";
		}

		$affected = mysqli_affected_rows($conn);

		if ($affected == 0) {
			trigger_error("AddNewOrder(): Zero records affected when updating lender_uploads with ord_id "
				. $ord_id . ' and manrqstr ' . $manrqstr);
			$_SESSION['sn_error'] = "We could not update the information for your manual lender form. "
				. "This must be corrected before your order can be processed.  Please contact Tech "
				. "Support immediately so that this can be fixed.<br>"
				. "You can leave a message at (877) 278-5188 or email us at "
				. '<a href="mailto:support@associationis.com">support@associationis.com</a>. Be sure to '
				. "provide your order number, " . $ord_number
				. ", and the approximate time this error occurred.";
			return "Failed";
		}

		if ($affected > 1) {
			trigger_error("AddNewOrder(): More than 1 records affected when updating "
				. "lender_uploads with ord_id "
				. $ord_id . ' and manrqstr ' . $manrqstr);
			$_SESSION['sn_error'] = "An error occurred when updating the information for your "
				. "manual lender form. "
				. "This must be corrected before your order can be processed.  Please contact Tech "
				. "Support immediately so that this can be fixed.<br>"
				. "You can leave a message at (877) 278-5188 or email us at "
				. '<a href="mailto:support@associationis.com">support@associationis.com</a>. Be sure '
				. "to provide your order number, " . $ord_number
				. ", and the approximate time this error occurred.";
			return "Failed";
		}

		// rename the uploaded lender form.
		$manold = $manrqstr . "_BlankLender.pdf";
		$mannew = str_pad($ord_id, 8, "0", STR_PAD_LEFT) . "_BlankLender.pdf";
		$manpath = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/forms/";

		if (!is_file($manpath . $manold)) {
			trigger_error("AddNewOrder(): Manual lender form for " . $ord_number . " is missing. "
				. "File should be located at " . $manpath . $manold);

		} elseif (!rename($manpath . $manold, $manpath . $mannew)) {
			trigger_error("AddNewOrder():  Failed when renaming file "
					. $manpath . $manold . " to " . $manpath . $mannew);
		}
		clearstatcache(true);
	} // end of manual lender form included.

	// Update the HUD record.
	if ($ord_lender_id == 114 || $ord_lender_id == 115) {
		$sql = "UPDATE lender_hud_data SET HUD_ord = " . $ord_id
			.	" WHERE HUD_id = " . $HUD_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed to update HUD record when adding new order:\n"
				. "  Error: " . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
			$_SESSION['sn_error'] = "An error occurred when updating the HUD information "
				. "for your Automated Lender Form. "
				. "This must be corrected before your order can be processed.<br>Please contact Tech "
				. "Support immediately so that this can be fixed. "
				. "You can leave a message at (877) 278-5188 or email us at "
				. '<a href="mailto:support@associationis.com">support@associationis.com</a>. Be sure '
				. "to provide your order number, " . $ord_number
				. ", and the approximate time this error occurred.";
			return "Failed";
		} else {
			$rows = mysqli_affected_rows($conn);
			if ($rows != 1) {
				trigger_error($rows . " updated when creating new order with HUD form:\n"
					. "  SQL: " . $sql . "\n");
				$_SESSION['sn_error'] = "An error occurred when updating the HUD information "
					. "for your Automated Lender Form. "
					. "This must be corrected before your order can be processed.  Please contact Tech "
					. "Support immediately so that this can be fixed.<br>"
					. "You can leave a message at (877) 278-5188 or email us at "
					. '<a href="mailto:support@associationis.com">support@associationis.com</a>. Be sure '
					. "to provide your order number, " . $ord_number
					. ", and the approximate time this error occurred.";
				return "Failed";
			} // end of affected rows != 1
		} // end of good update query
	}

	// Insert the History Record;
	if (isset($_SESSION['sn_user_name']) && $_SESSION['sn_user_name'] > '')
		$addedby = $_SESSION['sn_user_name'];
	elseif ($ord_rqstr_email > '') $addedby = $ord_rqstr_email;
	else $addedby = '';

	$note = '';
	if ($ord_3rd_party_pmt == "Y") {
		if ($ord_payment_method == "At Closing") $note = "Payment at closing.";
		else $note = "3rd Party Pmt";
	}

	$HistID = HistoryAdd($ord_id, "Entered", $note, $addedby, $my_date);
	if ($HistID == -1) {
		trigger_error("AddNewOrder(): Failed when adding 'Entered' history record for order "
			. $ord_number . ".");
		$_SESSION['sn_error'] = "An error occurred when updating the information for your order. "
			. "This must be corrected before your order can be processed.  Please contact Tech "
			. "Support immediately so that this can be fixed.<br>"
			. "You can leave a message at (877) 278-5188 or email us at "
			. '<a href="mailto:support@associationis.com">support@associationis.com</a>. Be sure '
			. "to provide your order number, " . $ord_number
			. ", and the approximate time this error occurred.";
		return "Failed";
	}

	$sql = "REPLACE INTO orders_stats ( stats_ord, stats_cam, stats_ca, stats_entered_time ) "
		 . "VALUES ( " . $ord_id . ", " . $ord_cam . ", " . $ord_ca . ", '" . $my_date . "' )";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		// Not fatal. Silent to user.
		trigger_error("AddNewOrder(): Failed when adding statistics record: "
			. mysqli_error($conn) . '  SQL: ' . $sql);
	}

	if ($ord_inspect == "Y") {
		if (!InspectionAdd($ord_id)) return "Failed";
		// If function fails, sn_error will already be loaded with message.
		// InspectionAdd does test for CMG so that inspection record is not
		//	added unless order has been paid.
	}

// Make changes needed to previous order(s):

	// If update order, update the original order with this one's number.
	if ($ord_update_for > '') {
		$sql = 'UPDATE orders SET ord_update_by = "' . $ord_number . '" '
			.	'WHERE ord_number = "' . $ord_update_for . '"';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			// Not fatal. Silent to user.
			trigger_error("AddNewOrder(): Failed when adding update order number "
				. "to previous order:  " . mysqli_error($conn) . "  SQL: " . $sql);
		}
	}

	// Set admin xfer flag for this order and change for any previous orders for the same home.
	// NOTE: Flag is set to "A" by field default.

	if ($cam_admin_fee_tracking == "Y" && $prod_closing_info == "Y") {

		// get the highest number of days for either download or update.
		$sql =	"SELECT MAX(prod_download_days) AS download_days, MAX(prod_update_days) AS update_days "
			.	"FROM products WHERE prod_cam = " . $ord_cam;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			// not fatal, but defaults to 90 days.
			trigger_error("AddNewOrder(): Failed when retrieving max download "
				. "and update days: " . mysqli_error($conn) . '  SQL: ' . $sql);
			$admin_days = 90;

		} elseif (mysqli_num_rows($qry) > 0) {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
			mysqli_free_result($qry);
			$admin_days = max($download_days, $update_days);

		} else {
			mysqli_free_result($qry);
			$admin_days = 90;
		}

		$admin_date = date('Y-m-d', strtotime(date('Y-m-d', time()) . " - " . $admin_days . " days"));

		$sql =	"UPDATE orders "
			.	"SET ord_admin_xfer_flag = 'X' "
			.	"WHERE ord_home = " . $ord_home
			.	" AND ord_closing_info = 'Y' "
			.	" AND (ord_admin_xfer_flag = 'P' OR ord_admin_xfer_flag = 'U') "
			.	" AND DATE(ord_entered_time) > '" . $admin_date . "'"
			.	" AND ord_cancelled_time IS NULL";
		$qry = mysqli_query($conn, $sql);

		if (!$qry) {
			// Again, not fatal. Could result in multiple "unclosed" orders for
			//	the same home.  This should be caught by client.
			trigger_error("AddNewOrder(): Failed when updating admin flag for previous orders "
				. "for same closing: " . mysqli_error($conn) . '  SQL: ' . $sql);
		} // end of bad query to update previous orders.

		$sql = "UPDATE orders SET ord_admin_xfer_flag = 'P' WHERE ord_id = " . $ord_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			// Not fatal. Result will be that this order does not show up in list
			//	to be closed.  MAY be caught by client.
			trigger_error("AddNewOrder(): Failed when updating admin flag to 'P' for new order: "
				. mysqli_error($conn) . '  SQL: ' . $sql);
		}
		$ord_admin_xfer_flag = "P";
	} // end of admin tracking for this order.

	// Email manual lender form to Vivian
	if ($ord_lender_id == 0) {
		$eresult = SendEmail("Frm", $ord_id);
		if ($eresult != "Success!") {
			trigger_error("AddNewOrder(): VIVIAN DID NOT GET EMAIL "
				. "WITH MANUAL LENDER FORM FOR ORDER " . $ord_number
				. "!\n  SendEmail() returned " . $eresult);
		}
	} // end of Vivian email

/*
NOT NEEDED ANY LONGER
	// if new FL estoppel, update order that it must have a special document.
	if ($ord_report_form == "FLCONDO" || $ord_report_form == "FLPUD") {
		$sql = "INSERT INTO misc_forms ( misc_ord_id, misc_name, misc_desc, misc_pages ) "
			.	'VALUES ( ' . $ord_id . ', "List of Upcoming Charges",'
			.	' "An itemized list of assessments to become due for the effective period '
			.	'of the estoppel certificate.", 0 )';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			// silent to user
			trigger_error("Failed to insert record for special document:\n  Error:  "
				. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		} else {
			$misc_id = mysqli_insert_id($conn);
			$sql = 'UPDATE orders SET ord_misc_id = ' . $misc_id
				. ' WHERE ord_id = ' . $ord_id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				// silent to user. will result in orphan record in misc_forms.
				trigger_error("Failed to update order with special document ID:\n  Error:  "
					. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
				$sql = "DELETE FROM misc_forms WHERE misc_ord_id = " . $misc_id;
				$qry = mysqli_query($conn, $sql);

			} // end of failed orders update.
		} // end of good misc_forms insert
	} // end of order is for a FL estoppel.
*/
	return $ord_number;
}

function addWhere($whereAdd='', $whereNow='', $whereType="AND")
{
	if (!$whereAdd > '') {
		return $whereNow;
	} else {
		if (!$whereNow > '') {
			return " WHERE " . $whereAdd;
		} else {
			$whereType = strtoupper($whereType);
			if ($whereType == "AND") {
				return $whereNow . " AND " . $whereAdd;
			} elseif ($whereType == "OR") {
				return $whereNow . " OR " . $whereAdd;
			} else {
				return $whereNow . " " . $whereAdd;
			}
		}
	}
}

function AllowAutoDelivery($camDays=0, $ca=0, $report='')
{
/*
	Tests to see:
		1.	Does client allow auto-delivery?
		2.	Is the ca data current enough to allow it?
		3.  Is the report type one that gets auto-delivery?

	Returns false on any one of these condition failures, or if error occurs.
	Otherwise, returns true.

	REQUIRES EXISTING DATABASE CONNECTION NAMED $conn.
*/
	global $conn, $err;

	if ($camDays == 0) {
		// client doesn't use this option.
		return false;
	}
	if ($ca == 0) {
		$err = "Missing CA ID.";
		return false;
	}
	if (!$report > '') {
		$err = "Missing report type.";
		return false;
	}
	if ($report == "CADocs" || $report == "CAInfo" || $report == "Occupancy") {
		// keep going
	} else {
		return false;
	}

	$sql =
		'SELECT ca1.ca_id AS ca_id, ca1.ca_state, ca1.ca_last_update AS last1, ca2.ca_last_update AS last2, '
		.	'ca3.ca_last_update AS last3, ca4.ca_last_update AS last4, ca5.ca_last_update AS last5, '
		.	'ca6.ca_last_update AS last6, ca7.ca_last_update AS last7, ca8.ca_last_update AS last8, '
		.	'ca9.ca_last_update AS last9, pa_data.ca_last_update AS lastPA '
		.	'FROM ca1 '
		.	'INNER JOIN ca2 ON ca1.ca_id = ca2.ca_id '
		.	'INNER JOIN ca3 ON ca1.ca_id = ca3.ca_id '
		.	'INNER JOIN ca4 ON ca1.ca_id = ca4.ca_id '
		.	'INNER JOIN ca5 ON ca1.ca_id = ca5.ca_id '
		.	'INNER JOIN ca6 ON ca1.ca_id = ca6.ca_id '
		.	'INNER JOIN ca7 ON ca1.ca_id = ca7.ca_id '
		.	'INNER JOIN ca8 ON ca1.ca_id = ca8.ca_id '
		.	'INNER JOIN ca9 ON ca1.ca_id = ca9.ca_id '
		.	'LEFT JOIN pa_data ON ca1.ca_id = pa_data.ca_id '
		.	'WHERE ca1.ca_id = ' . $ca;

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed to retrieve last updates. ";
		$txt = $err . mysqli_error($conn) . " SQL: " . $sql;
		trigger_error($txt);
		return false;

	} elseif (mysqli_num_rows($qry) != 1) {
		mysqli_free_result($qry);
		$action = "close";
		$err = "No data returned for CA " . $ca . ".";
		return false;

	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		$a = array("1", "2", "3", "4", "5", "6", "7", "8", "9");
		if ($ca_state == "PA") $a[] = "PA";
		$oldest = time();
		foreach($a as $t) {
			$fld = "last" . $t;
			if (is_null(${$fld}) || !${$fld} > '') {
				$oldest = 0;
			} else {
				$d = strtotime(${$fld});
				if ($d < $oldest) $oldest = $d;
			}
		}
		if ($oldest == 0) $ca_oldest_update = "(never)";
		else $ca_oldest_update = date('Y-m-d', $oldest);

	} // end of else 1 record returned.

	mysqli_free_result($qry);

	if (GoodDate($ca_oldest_update)) {
		if (strtotime($ca_oldest_update . " + " . $camDays . " Day") < time()) {
			$gooddate = false;
		} else {
			$gooddate = true;
		}
	} else {
		$gooddate = false;
	}
	if (!$gooddate) {
		$err = "Data for association " . $ca . " has not been reviewed "
			. "or is too old to use. " . $err;
		return false;
	}

	return true;
}

function BuildDocsPath($camcode='', $caid=0)
{
	global $siteroot2;
	if (!$camcode > '' || !$caid > 0) return '';
	$caid = '' . $caid;
	$txt = $siteroot2 . "\\clients\\" . $camcode . "\\" . $caid . "\\cadocs";
	return $txt;
//	return str_replace("\\", "/", $txt);
}

function BuildDocsArray($ord=-1)
{
	global $siteroot, $conn;
/*
	Returns an array of document specification arrays.
	$ord is the ord_id
	Element doc_id indicates where the document is found:
		-1 = main report, in /reports
		 0 = optional form, in /forms
		>0 = the doc_id in the documents table.
*/

	if ($ord < 1) return array();

	$sqlD = "SELECT ord_id, ord_ca, ord_number, ord_prod_id, ord_adden_id, ord_lender_id, "
		.	"ord_inspect_id, ord_misc_id, ord_report_type, ord_report_form, ord_report_pages, "
		.	"ord_report_version, ord_update_for, cam.cam_code, products.*, addendums.*, "
		.	"lender_forms.*, lender_uploads.*, inspections.*, misc_forms.* "
		.	"FROM orders "
		.	"LEFT JOIN cam ON orders.ord_cam = cam.cam_id "
		.	"LEFT JOIN products ON orders.ord_prod_id = products.prod_id "
		.	"LEFT JOIN addendums ON orders.ord_adden_id = addendums.adden_id "
		.	"LEFT JOIN lender_forms ON orders.ord_lender_id = lender_forms.lender_id "
		.	"LEFT JOIN lender_uploads ON orders.ord_id = lender_uploads.uploads_ord "
		.	"LEFT JOIN inspections ON orders.ord_inspect_id = inspections.insp_id "
		.	"LEFT JOIN misc_forms ON orders.ord_misc_id = misc_forms.misc_id "
		.	"WHERE ord_id = " . $ord;
	$qryD = mysqli_query($conn, $sqlD);
	if (!$qryD) {
		$_SESSION['sn_error'] = "BuildDocsArray(): Error retrieving order information:<br>"
								. mysqli_error($conn) . '<br >SQL was: ' . $sqlD;
		return array();
	}
	$numrows = mysqli_num_rows($qryD);
	if ($numrows != 1) {
		mysqli_free_result($qryD);
		$_SESSION['sn_error'] = "BuildDocsArray(): " . $numrows
			. " records returned for order " . $ord . ".";
		if ($_SESSION['sn_user_type'] == "System Admin")
			$_SESSION['sn_error'] .= '<br>SQL: ' . $sqlD;
		return array();
	}
	$rowD = mysqli_fetch_assoc($qryD);
	$rowD = ReadPrep($rowD);
	extract($rowD);
	mysqli_free_result($qryD);

	// SETUP
	$aryDocs = array();

	$ordnum = $ord_number . "_" . str_pad($ord_report_version, 2, "0", STR_PAD_LEFT);
	$othernum = str_pad($ord_id, 8, "0", STR_PAD_LEFT);

	// Build paths to various folders.
	$ca_path = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/";
	$docs_path = $ca_path  . "cadocs/";
	$order_path = $ca_path . "reports/";
	$other_path = $ca_path . "forms/";

	// Add Regular report
	$txt = '';
	if ($ord_adden_id > 0) $txt = " w/ " . $adden_name . " Addendum";
	$reportname = $prod_display_name . $txt;
	if ($ord_update_for > '') {
		$reportname = "Updated " . $reportname;
	}

/*
	Index 0 is always the Report.
*/
	// REPORT IS REQUIRED.
	$docfile = $order_path . $ordnum . ".pdf";
	$ary = array();
	$ary['doc_id']			= -1;
	$ary['doc_group_name'] 	= 'Reports';
	$ary['doc_type'] 		= "Report";
	$ary['doc_name'] 		= $reportname;
	if (file_exists($docfile)) {
		$ary['doc_exists']	= "Y";
		$ary['doc_checked']	= "Y";
		$ary['doc_desc']	= $prod_description;
		$ary['doc_file'] 	= $ordnum . ".pdf";
		$ary['doc_date']	= date('Y-m-d H:i:s', filemtime($docfile));
		$ary['doc_size']	= round(filesize($docfile) / 1024, 1);
		$ary['doc_pages']	= $ord_report_pages;
	} else {
		$ary['doc_exists']	= "N";
		$ary['doc_checked']	= "N";
		$ary['doc_desc'] 	= '<span style="color:red"><b>Missing Report!</b></span>';
		$ary['doc_file'] 	= '';
		$ary['doc_date']	= '';
		$ary['doc_size']    = 0;
		$ary['doc_pages']	= 0;
	}
	clearstatcache(true);
	$aryDocs[0] = $ary;

	// Completed Lender Form
	if ($ord_lender_id > -1) {
		$docfile = $other_path . $othernum . "_Lender.pdf";
		$ary = array();
		$ary['doc_id']			= 0;
		$ary['doc_group_name'] 	= 'Forms';
		$ary['doc_type'] 		= "Custom Forms";
		if ($ord_lender_id == 0) {
			$ary['doc_name'] 	= $uploads_bank;
		} else {
			$ary['doc_name'] 	= $lender_name;
		}
		if (file_exists($docfile)) {
			$ary['doc_exists']	= "Y";
			$ary['doc_checked']	= "Y";
			$ary['doc_file'] 	= $othernum . "_Lender.pdf";
			$ary['doc_date']	= date('Y-m-d H:i:s', filemtime($docfile));
			$ary['doc_size']	= round(filesize($docfile) / 1024, 1);
			if ($ord_lender_id == 0) {
				$ary['doc_desc'] 	= "Manual Lender Form.";
				$ary['doc_pages']	= $uploads_pages;
			} else {
				$ary['doc_desc'] 	= "Automated Lender Form.";
				$ary['doc_pages']	= $lender_pages;
			}

		} else {
			$ary['doc_exists']	= "N";
			$ary['doc_checked']	= "N";
			$ary['doc_desc'] 	= '<span style="color:red"><b>Missing Custom Lender Report!</b></span>';
			$ary['doc_file'] 	= '';
			$ary['doc_date']	= '';
			$ary['doc_size']    = 0;
			$ary['doc_pages']	= 0;
		}
		clearstatcache(true);
		$aryDocs[] = $ary;
	}

	// Special Document
	if ($ord_misc_id > 0) {
		$docfile = $other_path . $othernum . "_Misc.pdf";
		$ary = array();
		$ary['doc_id']			= 0;
		$ary['doc_group_name'] 	= 'Documents';
		$ary['doc_type'] 		= "Special Documents";
		$ary['doc_name'] 		= $misc_name;
		if (file_exists($docfile)) {
			$ary['doc_exists']	= "Y";
			$ary['doc_checked']	= "Y";
			$ary['doc_desc']	= $misc_desc;
			$ary['doc_file'] 	= $othernum . "_Misc.pdf";
			$ary['doc_date']	= date('Y-m-d H:i:s', filemtime($docfile));
			$ary['doc_size']	= round(filesize($docfile) / 1024, 1);
			$ary['doc_pages']	= $misc_pages;
		} else {
			$ary['doc_exists']	= "N";
			$ary['doc_checked']	= "N";
			$ary['doc_desc'] 	= '<span style="color:red"><b>Missing Special Document!</b></span>';
			$ary['doc_file'] 	= '';
			$ary['doc_date']	= '';
			$ary['doc_size']    = 0;
			$ary['doc_pages']	= 0;
		}
		clearstatcache(true);
		$aryDocs[] = $ary;
	}

	// Inspection Report
	if ($ord_inspect_id > 0 && $insp_report == "Y") {
		$docfile = $other_path . $othernum . "_Insp.pdf";
		$ary = array();
		$ary['doc_id']			= 0;
		$ary['doc_group_name'] 	= 'Reports';
		$ary['doc_type'] 		= "Report";
		$ary['doc_name']		= "Inspection Report";
		if (file_exists($docfile)) {
			$ary['doc_exists']	= "Y";
			$ary['doc_checked']	= "Y";
			$ary['doc_desc']	= "Results of on-site covenant inspection.";
			$ary['doc_file'] 	= $othernum . "_Insp.pdf";
			$ary['doc_date']	= date('Y-m-d H:i:s', filemtime($docfile));
			$ary['doc_size']	= round(filesize($docfile) / 1024, 1);
			$ary['doc_pages']	= $insp_report_pages;
		} else {
			$ary['doc_exists']	= "N";
			$ary['doc_checked']	= "N";
			$ary['doc_desc'] 	= '<span style="color:red"><b>Missing Inspection Report!</b></span>';
			$ary['doc_file'] 	= '';
			$ary['doc_date']	= '';
			$ary['doc_size']    = 0;
			$ary['doc_pages']	= 0;
		}
		clearstatcache(true);
		$aryDocs[] = $ary;
	}

	// CA Documents
	// Retrieve and load all documents for the selected report type.
	// Get the report include code for documents query.
	if ($ord_update_for > '' && substr($ord_report_type, 0, 7) != "Updated") {
		$testname = "Updated " . $ord_report_type;
	} else {
		$testname = $ord_report_type;
	}

	switch ($testname) {
		case "ACCert":				$rpt = "|A|";	break;
		case "CADocs":				$rpt = "|C|";	break;
		case "Closing":				$rpt = "|S|";	break;
		case "Custom":				$rpt = "|X|";	break;
		case "Demand":				$rpt = "|B|";	break;
		case "Disclosure":			$rpt = "|D|";	break;
		case "Escrow":				$rpt = "|E|";	break;
		case "Lender":				$rpt = "|L|";	break;
		case "Updated ACCert":		$rpt = "|UA|";	break;
		case "Updated Demand":		$rpt = "|UB|";	break;
		case "Updated Disclosure":	$rpt = "|UD|";	break;
		case "Updated Escrow":		$rpt = "|UE|";	break;
		case "Updated Lender":		$rpt = "|UL|";	break;
		default:					$rpt = "||";	break;		// This causes none to be flagged.
	}

	$sqlD = "SELECT doc_id, lu_document_groups.lu_text AS doc_group_name, doc_type, "
		 . 'doc_name, "Y" AS doc_exists, "Y" AS doc_checked, doc_desc, doc_file, '
		 . '(IF(NOT ISNULL(doc_uploaded), doc_uploaded,'
		 . ' IF(NOT ISNULL(doc_added), doc_added, ""))) AS doc_date,'
		 . ' "0" AS doc_size, doc_pages '
		 . "FROM documents "
		 . "LEFT JOIN lu_document_groups ON doc_group = lu_document_groups.lu_value "
		 . "WHERE doc_ca = " . $ord_ca
		 . ' AND doc_include <> "NONE"'
		 . ' AND doc_include LIKE "%' . $rpt . '%"'
		 . " AND (doc_expires IS NULL OR doc_expires > '" . date('Y-m-d', time()) ."') "
		 . "ORDER BY doc_group, doc_type, doc_name, doc_desc";
	$qryD = mysqli_query($conn, $sqlD);
	if (!$qryD) {
		$_SESSION['sn_error'] = "BuildDocsArray(): Error retrieving CA docs by report type:<br>"
								. mysqli_error($conn) . '<br >SQL was: ' . $sqlD;
		return $aryDocs;
	}

	while($row = mysqli_fetch_assoc($qryD)) {
		$row = ReadPrep($row);
		$docfile = $docs_path . $row['doc_file'];

		if (!strlen($row['doc_file']) > 0 || !is_file($docfile)) {
			clearstatcache();
			$row['doc_exists']  = "N";
			$row['doc_checked'] = "N";
			$row['doc_desc'] 	= '<span style="color:red"><b>Missing Document!</b></span>';
		} else {
			clearstatcache();
			$row['doc_size'] = round(filesize($docfile) / 1024, 2);
			if (!$row['doc_date'] > '') {
				$row['doc_date'] = date('Y-m-d', filemtime($docfile));
			}
		}
		clearstatcache(true);
		$aryDocs[] = $row;
	}
	mysqli_free_result($qryD);

	// Set max line length
	foreach($aryDocs as $i => $ary) {
		$txt = $ary['doc_desc'];
		if (stripos($txt, "Missing") === false) {
			$txt = SplitLine($txt, 50, "html", false);
			$aryDocs[$i]['doc_desc'] = $txt;
		}
	}
	return $aryDocs;
}

function BuildHomeAddress($calledby="(unknown)", $house='', $street='', $unit='',
	$city='', $state='', $zip='', $lookup=false)
{
// returns bar-delimited string of address|city/state/zip.
	$addr = '';
	$csz = '';

	// prep data
	$house = trim($house);
	$street = trim($street);
	$unit = trim($unit);
	$city = trim($city);
	$state = trim ($state);
	$zip = trim($zip);

	if (strlen($unit) > 0) {
		$remove = array(
			"apartment",
			"apt",
			"unit",
			"#"
		);
		foreach($remove as $t) {
			if (stripos($unit, $t) !== false) {
				$unit = "# " . trim(str_ireplace($t, '', $unit));
				break;
			}
		}
		$leave = array(
			"block",
			"comm",
			"lot",
			"park",
			"pent",
			"ph",
			"pkg",
			"slip",
			"sp",
			"ste",
			"suite"
		);
		foreach($leave as $t) {
			if (stripos($unit, $t) !== false) {
				$unit = ucfirst($unit);
				$pound = false;
				break;
			}
		}
	}

	// if house is not there but unit is, put unit in house.
	if (strlen($house) == 0) {
		$addr = trim($unit . ' ' . $street);
	} else {
		$addr = trim($house . ' ' . $street . ' ' . $unit);
	}

	// if state is only 1 character or known invalid, blank it.
	if (strlen($state) == 1 || $state == '--' || $state == '??') $state = '';

	if ($lookup && strlen($state) > 0) {
		// look up state in table
		$connS = ConnectDB();
		$sql = 'SELECT state_abbr FROM lu_states WHERE '
			. 'state_abbr = UPPER("' . $state . '") OR '
			. 'state_name LIKE "%' . $state . '%" OR '
			. 'Alt LIKE "%' . $state . '%"';
		$qry = mysqli_query($connS, $sql);
		if (!$qry) {
			trigger_error("Function BuildHomeAddress() - State lookup failed:\r\n"
				. "  Err: " . mysqli_error($connS) . "\r\n  SQL: " . $sql . "\r\nCalled by " . $calledby);
		} elseif (mysqli_num_rows($qry) == 0) {
			trigger_error('Function BuildHomeAddress() - No state abbreviation returned for "' . $state
				. '". Called by ' . $calledby);
			mysqli_free_result($qry);
		} else {
			$row = mysqli_fetch_row($qry);
			$state = $row[0];
			mysqli_free_result($qry);
		}
		mysqli_close($connS);
	}

	$csz = trim($city . ' ' . $state . ' ' . $zip);

	$rtnstr = $addr . "|" . $csz;
	return $rtnstr;
}

function BuildOrderNumber($clnt='', $ordnum='', $version='')
{
/*
	CCC[C|_]########_VV, where:

	CCC[C|_]	= cam_code, right padded with underscores to a length of 4.
	#	 		= ord_id from orders table, left-padded with zeros to a length of 8.
	V 			= Version ID, beginning with _01 /and incrementing by 1 each time a user generates the report.
					If not provided, this is not for a report file name.
*/
	if (!$clnt > '') 			return "No Client!";
	if (!$ordnum > '') 			return "No Order!";
	if (is_numeric($clnt)) 		return "Bad Client!";
	if (!is_numeric($ordnum)) 	return "Bad Order!";
	if ($version > '') {
		if (!is_numeric($version))	return "Bad Version!";
	}

	while (strlen($clnt) < 4) 	{ $clnt .= "_"; }
	$ord = "" . $ordnum;
	while (strlen($ord) < 8)  	{ $ord = "0" . $ord; }

	if ($version > '') {
		$ver = "" . $version;
		while (strlen($ver) < 2	)	{ $ver = "0" . $ver; }
	} else {
		return $clnt . $ord;
	}
}

function BuildProductName($rpt='', $aden='', $lend='', $man='', $upt='', $lendtype='')
{
	$txt = '';
	if ($aden > '') $txt = " with " . $aden . " Addendum";
	if ($lend > '' || $man > '') {
		if ($txt > '') $txt .= " and ";
		else $txt .= " with ";
		if ($lendtype > '') $txt .= $lendtype . " Form for ";
		else $txt .= "Custom Form for ";
		if ($lend > '') $txt .= $lend;
		if ($man > '') $txt .= $man;
	}
	$txt = $rpt . $txt;
	if ($upt > '') $txt = "Updated " . $txt;
	return $txt;
}

function BuyerEmailAllowed($b_email='', $r_email='', $r_rel='', $agent_allowed='Y',
	$report='', $calledby='(unknown)')
{
	// returns 'OK' if buyer email is allowed, otherwise why rejected
	if (strlen($b_email) == 0) return "No buyer email provided.";
	if (strlen($r_email) == 0) return "No requestor email provided.";

	$rel = '';
	$titl = '';
	$msg = '';	// not global
	if ($report == "Lender") $b = "Borrower";
	else $b = "Buyer";

	$connB = ConnectDB();
	// is the buyer entered a registered user?
	$sqlB = 'SELECT user_relationship FROM users WHERE user_email = "' . $b_email . '"';
	$qryB = mysqli_query($connB, $sqlB);
	if (!$qryB) {
		$e = mysqli_error($connB);
		mysqli_close($connB);
		trigger_error("Function BuyerEmailAllowed: Failed to get buyer relationship:\n"
			. "  Err: " . $e . "\n  SQL: " . $sqlB . "\nCalled by: " . $calledby);
		return "Query for " . $b . " relationship failed. Please advise Tech Support.";
	}
	if (mysqli_num_rows($qryB) == 0) {
		// not registered
	} else {
		// buyer is registered
		$rowB = mysqli_fetch_row($qryB);
		$rel = $rowB[0];

		if ($rel == "Real Estate Professional") $rel == "Realtor";
		$t = substr($rel, 0, 1);
		if ($t == "A" || $t == "E" || $t == "I" || $t == "O" || $t == "U") {
			$titl = "An " . $rel;
		} else {
			$titl = "A " . $rel;
		}

		// test buyer relationship
		if ($agent_allowed == 'N') {
			if ($rel == "Homeowner" || $rel == "Prospective Buyer" || $rel == "Investor") {
				$msg = 'OK';
			} else {
				$msg = $titl . " cannot be the " . $b
					. ". Please enter the email address of the " . $b . ".";
			}
		} else {
			if ($rel == "Realtor" || $rel == "Attorney") {
				$msg = 'OK';
			} else {
				$msg = $titl .= " cannot be a " . $b . "'s Agent. Please enter the email address "
					. "of the " . $b . " or their Agent.";
			}
		} // end of buyer flagged as agent
	} // end of buyer relationship found
	mysqli_free_result($qryB);

	if (strlen($msg) > 0) {
		mysqli_close($connB);
		return $msg;
	}

	// Compare domains of buyer and requestor
	$i = stripos($b_email, "@");
	if ($i === false) {
		mysqli_close($connB);
		return $b . "'s email is invalid.";
	}
	$b_dom = substr($b_email, $i + 1);

	$i = stripos($r_email, "@");
	if ($i === false) {
		mysqli_close($connB);
		return "Requestor's email is invalid.";
	}
	$r_dom = substr($r_email, $i + 1);

	if ($b_dom != $r_dom) {
		// buyer and requestor are not with same company
		mysqli_close($connB);
		return "OK";
	}

	// domains are the same - see if domain is public.
	$sqlB = 'SELECT domain_type FROM domains '
		. 'WHERE domain = "' . $r_dom . '" AND domain_type = "P"';
	$qryB = mysqli_query($connB, $sqlB);
	if (!$qryB) {
		trigger_error("Function BuyerEmailAllowed(): Query for domain type failed:\n"
			. "  Err: " . mysqli_error($connB) . "\n  SQL: " . $sqlB . "\n"
			. "Called by: " . $calledby);
		mysqli_close($connB);
		return "Domain test failed. Please advise Tech Support.";
	}
	if (mysqli_num_rows($qryB) > 0) {
		// it is a Public Domain - must accept
		$msg = "OK";
	} else {
		// use the requestor's relationship for the tests.
		$rel = $r_rel;
		if ($rel == "Real Estate Professional") $rel == "Realtor";
		if ($rel == "Realtor") $titl = "agency";
		elseif ($rel == "Attorney") $titl = "firm";
		else $titl = "company";

		if ($agent_allowed == 'N') {
			if ($rel == "Homeowner" || $rel == "Prospective Buyer" || $rel == "Investor") {
				$msg = 'OK';
			} else {
				$msg = 'Another person from your ' . $titl . ' cannot be the ' . $b . '. '
					. "Please enter the email address of the actual " . $b . ".";
			}
		} else {
			if ($rel == "Realtor" || $rel == "Attorney") {
				$msg = 'OK';
			} elseif ($rel == "Homeowner" || $rel == "Prospective Buyer" || $rel == "Investor") {
				$msg = "Typically, another " . $rel . " is not a " . $b . "'s Agent. Please enter the "
					. $b . "'s or " . $b . " Agent's email address.";
			} else {
				$msg = "Another person from your " . $titl . " cannot be the " . $b . "'s Agent. "
					. "Please enter the " . $b . "'s or " . $b . " Agent's email address.";
			}
		}
	} // end of not public domain

	mysqli_free_result($qryB);
	mysqli_close($connB);
	return $msg;

} // end of function BuyerEmailAllowed()

function CalcDueDate($calledby="(not provided)", $ord=-1) {
/*
	Calculates due date based upon data in global order data.
	Be sure that calling page sets $new_due_date to blank prior to calling.
	Returns false and sets global new_due_date to error message if error occurs.
	Otherwise, returns true and sets global new_due_date, which can be 'NULL'.
*/

	global $ord_id, $ord_entered_time, $ord_payment_time, $ord_payment_received,
			$ord_status, $ord_rush, $ord_prod_id, $new_due_date;

	if ($ord == -1) {
		if (isset($ord_id)) {
			$ord = $ord_id;
		} else {
			trigger_error("Function CalcDueDate(): No order ID available. Called by " . $calledby);
			$new_due_date = "No order ID available.";
			return false;
		}
	} elseif (!isset($ord_id)) {
		$ord_id = $ord;
	}

	// Get any fields that are missing from globals.
	$a = array('ord_entered_time', 'ord_payment_time', 'ord_payment_received',
		'ord_status', 'ord_rush', 'ord_prod_id');
	$flds = '';
	foreach ($a as $fld) {
		if (!isset(${$fld}) || strlen(${$fld}) == 0) $flds .= $fld . ', ';
	}

	// get needed data from orders, products & cam.
	$conn = ConnectDB();
	$sql = 'SELECT ord_number, ord_cam, ' . $flds
		. 'prod_reg_days, prod_reg_days_type, prod_reg_time, '
		. 'prod_rush_days, prod_rush_days_type, prod_rush_time, cam_timezone '
		. 'FROM orders '
		. 'INNER JOIN products ON prod_id = ord_prod_id '
		. 'INNER JOIN cam ON ord_cam = cam_id '
		. 'WHERE ord_id = ' . $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Data query in function CalcDueDate() failed:\r\n"
			. '  Error: ' . mysqli_error($conn) . "\r\n  SQL: " . $sql
			. "\r\nCalled by " . $calledby);
		$new_due_date = "Data query failed.";
		mysqli_close($conn);
		return false;
	}
	$row = mysqli_fetch_assoc($qry);
	extract($row);
	$tz = $cam_timezone;
	if ($ord_rush == "Y") {
		$days = $prod_rush_days;
		$days_type = $prod_rush_days_type;
		$days_time = $prod_rush_time;
	} else {
		$days = $prod_reg_days;
		$days_type = $prod_reg_days_type;
		$days_time = $prod_reg_time;
	}
	mysqli_free_result($qry);
	mysqli_close($conn);

	$a = array(
		"Cancelled" => "Order has been cancelled.",
		"Delivered" => "Order has already been delivered.",
		"On Hold"	=> "Order is on Hold.",
		"Refund Due"=> "Order has been delivered or cancelled.",
		"Payment"	=> "Order is awaiting payment.",
		"Blank Form"=> "Order is awaiting upload of manual lender form."
	);

	$new_due_date = '';
	foreach ($a as $status => $desc) {
		if ($ord_status == $status) {
			// due date can't be calculated
			$new_due_date = 'NULL';
			break;
		}
	}
	if ($new_due_date == 'NULL') {
		if ($calledby == 'Test') {
			echo '<br><br>Input status was ' . $ord_status . ". NULL returned.";
		}
		return true;
	}

	if ($calledby == 'Test') {
		if ($days_type == 'C') $mydays = "Calendar";
		else $mydays = "Business";
		echo '<br>Order Number: ' . $ord_number;
		echo '<br>Delivery in ' . $days . " " . $mydays . " Days if received by " . $days_time;
		echo '<br>Time Zone: ' . $cam_timezone;
	}

	if ($ord_payment_received == 'N') {
		$new_due_date = 'NULL';
		if ($calledby == 'Test') echo '<br>Payment received was "N".';
		return true;
	} elseif ($ord_payment_received == 'E') {
		$dte = $ord_entered_time;
		if ($calledby == 'Test') echo '<br>Using Entered Time: ' . $ord_entered_time;
	} else {
		$dte = $ord_payment_time;
		if ($calledby == 'Test') echo '<br>Using Payment Time: ' . $ord_payment_time;
	}

	// adjust for time zone (data can be 0, -1, -2, -3)
	if ($tz != 0) {
		$dte = date('Y-m-d H:i', strtotime($dte . " +" . $tz . ' Hours'));
		if ($calledby == 'Test') echo '<br>Adjusted for time zone ' . $tz . ': ' . $dte;
	}

	$intime = date('H:i', strtotime($dte));
	$intime = strtotime($intime);

	$timelimit = 0;
	if ($days_time == '00:00') {
		$toolate = false;
	} else {
		$timelimit = strtotime($days_time);
		$toolate = $intime > $timelimit;
	}

	if ($calledby == 'Test') {
		if ($toolate) echo '<br>Too Late';
		else echo '<br>Same Day';
	}

	// if after the cutoff local time, calculate based upon midnight the next morning.
	if ($toolate) $dte = date('Y-m-d', strtotime($dte . " + 1 Days"));
	else $dte = date('Y-m-d', strtotime($dte));

	// If order is received/paid on weekend or holiday, go to next business day.
	// To do this, we must fetch office closed dates and load into an array:
	$holidays = array();
	$connD = ConnectDB();
	$sql = 'SELECT holiday_first, holiday_last FROM cam_holidays '
		.	'WHERE holiday_cam = ' . $ord_cam
		.	' AND holiday_first IS NOT NULL'
		.	' AND holiday_last IS NOT NULL'
		.	" AND NOT holiday_first < '" . $dte . "' "
		.	'ORDER BY holiday_first';
	$qry = mysqli_query($connD, $sql);
	if (!$qry) {
		trigger_error("Query for office closed dates failed:\r\n  Err: "
			. mysqli_error($connD) . "\r\n  SQL: " . $sql . "\r\n");
		mysqli_close($connD);
		$new_due_date = "Query for office closings failed.";
		return false;

	} elseif (mysqli_num_rows($qry) == 0) {
		mysqli_free_result($qry);
		mysqli_close($connD);
		if ($calledby == 'Test') echo '<br>No office closed record found.';

	} else {
		while($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			$holidays[] = array($holiday_first, $holiday_last);
		}
		mysqli_free_result($qry);
		mysqli_close($connD);
		if ($calledby == 'Test') echo '<br>Office closed:<br>&emsp;' . print_r($holidays, true);
	}

	// if $dte is a holiday (order received on weekend, holiday, etc.) find next non-holiday.
	while(IsHoliday($dte, "CalcDueDate() Received/Payment date for " . $calledby, $holidays) ) {
		$dte = date('Y-m-d', strtotime($dte . " + 1 Days"));
	}
	if ($calledby == 'Test') echo '<br>New Received/Paid Date: ' . date('D, M j Y', strtotime($dte));

	// Add processing days
	if ($days > 0) {
		if ($days_type == "B") {
			// Business days
			for($x = 1; $x <= $days; $x++) {
				$dte = date('Y-m-d', strtotime($dte . " + 1 Days"));
				while(IsHoliday($dte, "CalcDueDate() Business Days for " . $calledby, $holidays) ) {
					$dte = date('Y-m-d', strtotime($dte . " + 1 Days"));
				}
			}

		} else {
			// Calendar days
			// add processing days
			$dte = date('Y-m-d', strtotime($dte . " + " . $days . " Days"));
			// calendar days - back up until not a holiday
			while(IsHoliday($dte, "CalcDueDate() Calendar Days for " . $calledby, $holidays) ) {
				$dte = date('Y-m-d', strtotime($dte . " - 1 Days"));
			}
		}
	}

	if ($calledby == 'Test') {
		echo '<br>After adding processings days: ' . date('D, M j Y', strtotime($dte));
	}

	// get total days on Hold and add to date.
	$hold_days = GetHoldDays($ord, "CalcDueDate() for " . $calledby);
	if ($hold_days === false) {
		$new_due_date = "Error when getting hold days.";
		return false;
	}
	// If date after hold is weekend/holiday, go to next business day.
	if ($hold_days > 0) {
		$dte = date('Y-m-d', strtotime($dte . " + " . $hold_days . " Days"));
		while(IsHoliday($dte, "CalcDueDate() After Adding Hold Days for " . $calledby, $holidays) ) {
			$dte = date('Y-m-d', strtotime($dte . " + 1 Days"));
		}
		if ($calledby == 'Test') {
			echo '<br>Days on Hold: ' . $hold_days;
			echo '<br>Date after applying Hold: ' . date('D, m j Y', strtotime($dte));
		}
	} elseif ($calledby == 'Test') {
		echo '<br>Never put on Hold.';
	}

	// We now have the new due date. Verify not weekend or holiday.
	if (IsHoliday($dte, "CalcDueDate() Final verification for " . $calledby, $holidays)) {
		trigger_error('Due date (' . date("l, m/d/Y", strtotime($dte)) . ') is on weekend or holiday '
			. 'for order ' . $ord_number . "!");
		if ($calledby == 'Test') echo '<br><br>Due date ('
			. date("l, m/d/Y", strtotime($dte)) . ') is on weekend or holiday!';
		return 'NULL';
	}

	$new_due_date = date('Y-m-d', strtotime($dte));

	if ($calledby == 'Test') {
		echo '<br><br>New Due Date: ' . date("l, m/d/Y", strtotime($new_due_date))
			. '<br><br>';
	}
	return true;
} // end of function CalcDueDate()

function Chargebacks($calledby='', $eml='', $phn='')
{
/*
	Searches for user accounts blocked from paying at closing,
	 blocked from using a credit card, or having a chargeback.
	 Params are:
		calledby - the page calling the function.
		eml 	- The email address to use for searches.
		phn 	- The phone number to search. This may be blank.

	Returns bar-delimited list containing 3 elements:

	The first element (at closing) will contain one of the following:
		"N" if no matches are found,
		"U" if the user's account is blocked,
		"C" if someone at that company is blocked, but not the user.
		"Y" if blocked domain or temporary email domain.
	The second element (credit cards) will contain one of the following:
		"N" if no matches are found,
		"U" if the user's account is blocked,
		"C" if someone at that company is blocked, but not the user.
		"Y" if blocked domain or temporary email domain.

	The third element (reason) will be:
		Blank if good domain and there are no esc or card blocks.
		"Bad Domain" if domain is blocked.
		"Temporary" if domain is a temporary email address.
	For Card
		"Blocked" if user is blocked but no chargebacks.
		"Cardholder" for an unpaid chargeback of that type,
		"Agent" for an unpaid chargeback where they were the agent.
		"Company" for an unpaid chargeback by someone else their company.
		(Company may or may not be limited by state.)
	For Esc
		Blank if no blocks.
		"User" for user
		"Firm" if blocked but not user.

	Card messages override Esc messages.

	NOTE: All user emails are unique but the phone numbers may not be. If the
		email is not a public domain such as GMail,	Yahoo, etc., the domain
		(only) is searched. If a public domain, the exact email plus the
		phone number is searched. Phone searches do not include any extension
		found in the number so that company numbers can be matched.

	Query errors result post to error log but are otherwise ignored,
	 resulting whatever blocks there are to that point being returned.
*/

	// validate input
	if ($calledby == '') $calledby = "(unknown)";

	if (strlen($eml) == 0 && strlen($phn) == 0) {
		return "N|N|";
	}

	if (strpos($calledby, "@") !== false || strpos($phn, "@") !== false) {
		trigger_error("Function Chargebacks() - Email address in wrong parameter."
			. 'Called by ' . $calledby);
		return "N|N|";
	}

	if (strlen($eml) > 0 && strpos($eml, "@") === false) {
		trigger_error("Function Chargebacks() - Non-email passed in email parameter. "
			. 'Called by ' . $calledby);
		return "N|N|";
	}

	// Initialize variables.
	$ac = 'N';
	$cc = 'N';
	$re = '';
	$zip = '';
	$pri_phone = '';
	$alt_phone = '';
	$is_client = false;
	$conn = ConnectDB();

	// if $dom > '' it will be used in company searches vs full email.
	// if found to be a public domain, below, it is blanked.
	$dom = substr(strrchr($eml, "@"), 1);

	// drop any extensions in passed phone number.
	$phn = substr($phn, 0, 14);

	if (strlen($dom) > 0) {
		$sql = 'SELECT * FROM domains '
			.	'WHERE domain = "' . $dom . '"';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Function Chargebacks() - Domains query failed:\n"
				. "  Error: " . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
			$dom = '';
		} else {
			if (mysqli_num_rows($qry) > 0) {
				$row = mysqli_fetch_row($qry);
				if ($row[1] == "T") {
					// never allow temp email address
					return "Y|Y|Temporary";
				} elseif ($row[1] == "B") {
					// domain is permanently blocked
					return "Y|Y|Bad Domain";
				} else {
					// public domain - won't be matched
					$dom = '';
				}
			} // end of rows returned
			mysqli_free_result($qry);
		} // end of good query
	} // end of eml > ''

	$user = -1;
	// see if email is user and get flags
	if (strlen($eml) > 0) {
		$sql = 'SELECT user_esc_block, user_status, user_phone_pri, user_phone_alt, '
			. 'user_zip, user_id, user_name '
			.  'FROM users WHERE user_email = "' . $eml . '"';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Function Chargebacks: Query for specific user failed:\n  Err: "
				. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		} else {
			if (mysqli_num_rows($qry) > 0) {
				$row = mysqli_fetch_row($qry);
				if ($row[0] == 'Y') {						// esc block
					$ac = 'U';
					$re = "User";
				}
				if ($row[1] == 'B') {						// cc block
					$cc = 'U';
					$re = "Blocked";
				}
				$pri_phone = substr($row[2], 0, 14);		// pri phone
				if ($pri_phone == $phn) $pri_phone = '';
				$alt_phone = substr($row[3], 0, 14);		// alt phone
				if ($alt_phone == $phn) $alt_phone = '';
				$zip = $row[4];								// zip code
				$user = $row[5];							// UID
				$is_client = strlen($row[6]) > 0;			// Client or ADI user
			} // end of rows > 0
			mysqli_free_result($qry);
		} // end of good query for user info
	} // end of email > ''

	if ($is_client) {
		// don't block client or ADI users
		mysqli_close($conn);
		return "N|N|";
	}
	if ($cc != 'N' && $ac != 'N') {
		// no need for further searches
		mysqli_close($conn);
		return $ac . "|" . $cc . "|" . $re;
	}

	// At this point, cc and/or es is still 'N'

	// See if someone from the same company/state/zip has esc block.
	// This needs to be done first so card message will override any message from this test.
	// If user has esc block, there is no need to do this test.
	if ($ac == 'N') {
		$where = "";
		if (strlen($dom) > 0) {
			$where = 'user_email LIKE "%' . $dom . '" ';
		}
		if (strlen($phn) > 0 || strlen($pri_phone) > 0 || strlen($alt_phone) > 0) {
			if (strlen($phn) > 0) {
				if (strlen($where) > 0) $where .= "OR ";
				$where .= 'user_phone_pri LIKE "' . $phn .'%" OR user_phone_alt LIKE "' . $phn .'%" ';
			}
			if (strlen($pri_phone) > 0) {
				if (strlen($where) > 0) $where .= "OR ";
				$where .= 'user_phone_pri LIKE "' . $pri_phone .'%" '
					. 'OR user_phone_alt LIKE "' . $pri_phone .'%" ';
			}
			if (strlen($alt_phone) > 0) {
				if (strlen($where) > 0) $where .= "OR ";
				$where .= 'user_phone_pri LIKE "' . $alt_phone .'%" '
					. 'OR user_phone_alt LIKE "' . $alt_phone .'%" ';
			}
		}

		if (strlen($where) == 0) {
			// if public domain and no phone, no further testing can be done.
			mysqli_close($conn);
			return $ac . "|" . $cc . "|" . $re;
		}

		$where = "( " . $where . " )";
		if (strlen($zip) > 0) {
			$where = 'user_zip LIKE "' . $zip . '%" AND ' . $where;
		}
		if ($user > -1) {
			$where = 'NOT user_id = ' . $user . ' AND ' . $where;
		}

		$sql = 'SELECT COUNT(*) FROM users WHERE user_esc_block = "Y" AND ' . $where;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Function Chargebacks(): Failed when querying for escrow blocks:\n  "
				. "Err: " . mysqli_error($conn) . "\n  SQL: " . $sql . "\n  Called by: " . $calledby);
			if ($sch == "Esc") {
				mysqli_close($conn);
				return $ac . "|" . $cc . "|" . $re;
			}
		} else {
			$row = mysqli_fetch_row($qry);
			if ($row[0] > 0) {
				$ac = 'C';
				if (strlen($re) == 0) $re = 'Firm';
			}
			mysqli_free_result($qry);
		} // end of esc users query
	} // end of es was N

	// if email is available, see if this specific person has a chargeback
	if (strlen($eml) > 0)  {
		$sql = 'SELECT pfp_card_email, pfp_agent_email, pfp_card_phone, pfp_agent_phone, '
			.	'pfp_cgbk_work, pfp_time '
			.	'FROM pfp_data '
			.	'WHERE pfp_cgbk_date IS NOT NULL'
			.	' AND pfp_cgbk_paid IS NULL'
			.	' AND ( pfp_card_email = "' . $eml . '" OR pfp_agent_email = "' . $eml . '" )';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Function Chargebacks: Query for specific email chargebacks failed:\n  Err: "
				. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		} else {
			while($row = mysqli_fetch_assoc($qry)) {
				extract($row);
				// "Cardholder" overrides "Agent"
				if ($pfp_card_email == $eml) {
					$cc = 'U';
					$re = 'Cardholder';
//trigger_error("Email matched chargeback cardholder:\r\n  " . print_r($row, true));
					break;
				}
				// if agent is working with us to resolve, we don't block them
				if ($pfp_agent_email == $eml && $pfp_cgbk_work != "Y") {
					$cc = 'U';
					$re = 'Agent';
//trigger_error("Email matched chargeback agent:\r\n  " . print_r($row, true));
					// let it keep going in case there is a subsequent Cardholder.
				}
			} // end of while
			mysqli_free_result($qry);
		} // end of good query
	} // end of email is there.

	// if a pfp email match was found above, there's no need to do further testing.
	if ($cc != "N") {
		mysqli_close($conn);
		return $ac . "|" . $cc . "|" . $re;
	}
/*
	The second element (credit cards) will contain one of the following:
		"N" if no matches are found,
		"U" if the user's account is blocked,
		"C" if someone at that company is blocked, but not the user.
*/
	// now look for chargebacks by related people
	// This query looks for either domain or base phone number matches for
	//   either cardholder or agent.
	// If pfp_cgbk_work is 'Y', we do not block due to agent match.

	$where = "";
	if (strlen($dom) > 0) {
		$where = 'pfp_card_email LIKE "%' . $dom . '" ';
	}
	if (strlen($phn) > 0) {
		if (strlen($where) > 0) $where .= "OR ";
		$where .= 'pfp_card_phone LIKE "' . $phn .'%" ';
	}
	if (strlen($pri_phone) > 0) {
		if (strlen($where) > 0) $where .= "OR ";
		$where .= 'pfp_card_phone LIKE "' . $pri_phone .'%" ';
	}
	if (strlen($alt_phone) > 0) {
		if (strlen($where) > 0) $where .= "OR ";
		$where .= 'pfp_card_phone LIKE "' . $alt_phone .'%" ';
	}

	if (strlen($where) == 0) {
		trigger_error("Function Chargebacks(): No domain or phone for pfp card matches. Called by "
			. $calledby);
		mysqli_close($conn);
		return $ac . "|" . $cc . "|" . $re;
	}

	if (strlen($zip) > 0) {
		$where .= 'AND (pfp_card_zip LIKE "' . $zip . '%" OR pfp_agent_zip LIKE "'
			. $zip . '%")';
	}
	$sql = 'SELECT COUNT(*) FROM pfp_data WHERE '
		.	'pfp_cgbk_date IS NOT NULL AND pfp_cgbk_paid IS NULL AND ';

	$sql .= "( " . $where . ')';
//die($sql);
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Function Chargebacks(): Query for related cardholders in pfp_data failed:\r\n  Err: "
			. mysqli_error($conn) . "\n  SQL: " . $sql . "\n  Called by: " . $calledby);
		// continue and search for agents
	} else {
		$row = mysqli_fetch_row($qry);
		if ($row[0] > 0) {
			$cc = "C";
			$re = "Company";
		}
		mysqli_free_result($qry);
	}

	mysqli_close($conn);
	return $ac . "|" . $cc . "|" . $re;

} // end of function Chargebacks

function ClearPaymentCookies($testalso=false)
{
	// delete all credit card cookies.
	$cookie_fields = array(
		'cc_id',
		'cc_session'
	);

	foreach ($cookie_fields as $fld) {
		setcookie($fld, '', time()-3600, "/");
	}
	if ($testalso) {
		setcookie('cc_test', '', time()-3600, "/");
	}
}

function DeleteOrder($id)
{
	global $conn, $siteroot;
/*
	Deletes all records associated with an order including:
		deliveries
		discounts
		downloads
		emails
		inspections
		orders
		orders_history
		orders_stats
		transactions
	Returns "Success!" if successful, or error message if not.
	Existing connection is assumed.
*/
	if (!$id > '') return "DeleteOrder: Missing order ID." ;

	// Get cam_code and ca_id for emails.
	$sql = 'SELECT ord_ca, cam_code FROM orders '
			. 'INNER JOIN cam ON cam_id = ord_cam '
			. 'WHERE ord_id = ' . $id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) return "DeleteOrder: Could not fetch cam_codee.";
	$row = mysqli_fetch_row($qry);
	$ca_id = $row[0];
	$cam_code = $row[1];
	mysqli_free_result($qry);

	$sql = "DELETE FROM deliveries WHERE del_ord = " . $id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) return "DeleteOrder: Failed deleting deliveries.";

	$sql = "DELETE FROM discounts WHERE dis_ord = " . $id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) return "DeleteOrder: Failed deleting discounts.";

	$sql = "DELETE FROM downloads WHERE dnld_ord = " . $id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) return "DeleteOrder: Failed deleting downloads.";

	// delete email files, too. They may be in the /emails filder or the
	//	/clients/ca/emails folder.
	$sql = "SELECT email_id, email_type FROM emails WHERE email_order = " . $id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) return "DeleteOrder: Failed retrieving list of emails.";
	while($row = mysqli_fetch_assoc($qry)) {
		extract($row);
		$emailfile = $email_type . str_pad('' . $email_id, 8, "0", STR_PAD_LEFT) . ".html";
		$fn = $siteroot . "/emails/" . $emailfile;
		if (is_file($fn)) {
			unlink($fn);
		} else {
			$fn = $siteroot . "/clients/" . $cam_code . "/" . $ca_id . "/emails/" . $emailfile;
			if (is_file($fn)) {
				unlink($fn);
			}
		}
		clearstatcache(true);
	}
	mysqli_free_result($qry);

	$sql = "DELETE FROM emails WHERE email_order = " . $id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) return "DeleteOrder: Failed deleting emails.";

	$sql = "DELETE FROM inspections WHERE insp_ord_id = " . $id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) return "DeleteOrder: Failed deleting inspections.";

	$sql = "DELETE FROM orders WHERE ord_id = " . $id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) return "DeleteOrder: Failed deleting order.";

	$sql = "DELETE FROM orders_history WHERE hist_ord_id = " . $id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) return "DeleteOrder: Failed deleting history.";

	$sql = "DELETE FROM orders_stats WHERE stats_ord = " . $id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) return "DeleteOrder: Failed deleting stats.";

	$sql = "DELETE FROM transactions WHERE trans_ord = " . $id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) return "DeleteOrder: Failed deleting transactions.";

	return "Success!";

}

function DeletePaymentSession($id=-1, $calledby="(not provided)")
{
	if (!$id > 0) {
		trigger_error("Function DeletePaymentSesson(): Invalid ID. Callled by " . $calledby);
		return false;
	}
	$conn = ConnectDB();
	$sql = 'DELETE FROM cc_sessions WHERE cc_id = ' . $id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Query error in function DeletePaymentSession:\r\n  Err:" . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\nCalled by " . $calledby);
		mysqli_close($conn);
		return false;
	}
	if (mysqli_affected_rows($conn) == 0) {
		trigger_error("Function DeletePaymentSession(): ID " . $id . " not in table. Called by " . $calledby);
		mysqli_close($conn);
		return false;
	}
	mysqli_close($conn);
	return true;
} // end of function DeletePaymentRecord

function EstablishedCA($ca=-1)
{
	// Returns "Yes", "No" or "Ukn", "Err" if error.
	if (!$ca > 0) return 'Err';
	$ansr = '';
	$connE = ConnectDB();
	$sql = 'SELECT ca_facilities_complete, ca_units_planned, ca_units_conveyed,'
		.	' ca_const_finished, ca_const_phasing_type '
		.	'FROM ca2 '
		.	'INNER JOIN ca3 ON ca2.ca_id = ca3.ca_id '
		.	'INNER JOIN ca4 ON ca2.ca_id = ca4.ca_id '
		.	'WHERE ca2.ca_id = ' . $ca;
	$qry = mysqli_query($connE, $sql);
	if (!$qry) {
		trigger_error('Function is_established: Query error: ' . mysqli_error($connE)
			. ' SQL: ' . $sql);
		$ansr = 'Err';
	} elseif (mysqli_num_rows($qry) == 0) {
		$ansr = 'Err';
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		if (!$ca_facilities_complete > '' || !is_numeric($ca_units_planned) || !is_numeric($ca_units_conveyed)
			|| !$ca_units_planned > 0 || !$ca_const_finished > '' || !$ca_const_phasing_type > ''
			|| $ca_const_phasing_type == 'C') {
			$ansr = 'Ukn';
		} elseif ($ca_facilities_complete == 'N' || $ca_const_finished == "(Not completed.)"
			|| $ca_const_phasing_type == 'Y' || ($ca_units_conveyed / $ca_units_planned < .9)) {
			$ansr = "No";
		} else {
			$ansr = "Yes";
		}
		mysqli_free_result($qry);
	}
	mysqli_close($connE);
	return $ansr;
}

function GetACHFee($totalgoods=0)
{
	global $ACHFee;
	return $ACHFee;
}

function GetConvenienceFee($totalgoods=0)
{
	// special for cwd
	return 0;

	global $convenienceMax1, $convenienceMax2, $convenienceMax3;
	global $convenienceFee1, $convenienceFee2, $convenienceFee3, $convenienceFee4;

	if 		($totalgoods < $convenienceMax1) 	return $convenienceFee1;
	elseif 	($totalgoods < $convenienceMax2)	return $convenienceFee2;
	elseif 	($totalgoods < $convenienceMax3)	return $convenienceFee3;
	else 										return $convenienceFee4;
}

function GetHoldDays($ord=-1, $calledby="(unknown)", $ignore_pmt=false)
{
	// Returns the total number of days order was on hold or false if error.
	// If last hold was released before advance payment was received, 0 is returned.
	// If $ignore_pmt is true, payment date is ignored and total hold days is returned.

	if (!$ord > 0) {
		trigger_error("Function GetHoldDays(): Invalid order ID passed by " . $calledby);
		return false;
	}
	$conn = ConnectDB();

	$sql = 'SELECT ord_payment_method FROM orders WHERE ord_id = ' . $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Function GetHoldDays(): Error when retrieving payment method:\r\n"
			. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n  Called by: "
			. $calledby . "\r\n");
		mysqli_close($conn);
		return false;
	}
	if (mysqli_num_rows($qry) != 1) {
		trigger_error("Function GetHoldDays(): No order payment method returned:\r\n"
			. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n  Called by: "
			. $calledby . "\r\n");
		mysqli_free_result($qry);
		mysqli_close($conn);
		return false;
	}
	$row = mysqli_fetch_row($qry);
	$ord_payment_method = $row[0];
	mysqli_free_result($qry);

	$times = array();
	$sql = 'SELECT * FROM orders_history '
		.	'WHERE hist_ord_id = ' . $ord
		.	' AND (hist_action = "Manual Hold" OR hist_action = "Hold Released")'
		.	'ORDER BY hist_time DESC';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Function GetHoldDays(): Error when retrieving history records:\r\n"
			. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n  Called by: "
			. $calledby . "\r\n");
		mysqli_close($conn);
		return false;
	}
	$rows = mysqli_num_rows($qry);
	if ($rows == 0) {
		mysqli_free_result($qry);
		mysqli_close($conn);
		return 0;
	}

	// For easier debugging, load records into array.
	$recs = array();

	// get the first record. if Hold, add entry for released.
	$row = mysqli_fetch_assoc($qry);
	extract($row);
	$hist_ord = $hist_ord_id;

	if ($hist_action == "Manual Hold") {
		$recs[] = array(time(), "Hold Released", "(for calculation)");
	}
	$recs[] = array(strtotime($hist_time), $hist_action, $hist_note);

	while ($row = mysqli_fetch_assoc($qry)) {
		// make sure first one is not duplicated
		extract($row);
		$recs[] = array(strtotime($hist_time), $hist_action, $hist_note);
	}
	mysqli_free_result($qry);

	// If not At Closing, get the date paid.
	$paidtime = 'none';
	if ($ord_payment_method != "At Closing" && $ord_payment_method != "No Charge") {

		$sql = 'SELECT hist_time FROM orders_history '
			.	'WHERE hist_ord_id = ' . $ord
			.	' AND (hist_action = "Credit Card Hold" OR hist_action = "Payment Received")'
			.	'ORDER BY hist_time DESC';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Function GetHoldDays(): Error when retrieving payment records:\r\n"
				. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n  Called by: "
				. $calledby . "\r\n");
			mysqli_close($conn);
			return false;
		}
		if (mysqli_num_rows($qry) > 0) {
			$row = mysqli_fetch_row($qry);
			$paidtime = strtotime($row[0]);
		}
		mysqli_free_result($qry);
	}

	mysqli_close($conn);

	// if last hold was released BEFORE payment was received, return zero.
	if (!$ignore_pmt && $paidtime != "none") {
		if ($paidtime > $recs[0][0]) return 0;
	}

/*
for debugging
	$txt = '';
	foreach($recs as $i => $a) {
		$txt .= "\r\n - " . date('Y-m-d H:i:s', $a[0]) . " " . $a[1] . " " . $a[2];
	}
	trigger_error($txt);
*/
	$last_release = 0;
	$totaltime = 0;
	foreach($recs as $i => $row) {
		if ($row[1] == "Hold Released") {
			$last_release = $row[0];
		} else {
			if ($last_release > 0) {
				$totaltime = $totaltime + ($last_release - $row[0]);
			} else {
				// there was a previous hold without a subsequent release.
				// this would result in a negative value, so don't include.
			}
			$last_release = 0;
		}
	}
	$t = round($totaltime / 60 / 60 / 24, 0);
	return $t;
}

function GetLastInspection($id)
{
	$conn2 = ConnectDB();
	$sql2 = "SELECT MAX(insp_id) AS last_insp FROM inspections WHERE insp_home_id = " . $id
		  . " GROUP BY insp_home_id";
	$qry2 = mysqli_query($conn2, $sql2);
	if (!$qry2) {
		$txt = mysqli_error($conn2);
		mysqli_close($conn2);
		$txt = "Error retrieving last inspection.<br>"
		. "Please contact Tech Support with this message:<br>&nbsp;&nbsp;"
		. $txt . '<br>' . $sql2;
		die($txt);
	}
	if (mysqli_num_rows($qry2) == 0) {
		mysqli_close($conn2);
		return array(-1, "");
	} else {
		$rec = mysqli_fetch_row($qry2);
		$id = $qry2[0];
	}
	$sql2 = "SELECT insp_id, insp_done_date FROM inspections WHERE insp_id = " . $id;
	$qry2 = mysqli_query($conn2, $sql2);
	if (!$qry2) {
		$txt = mysqli_error($conn2);
		mysqli_close($conn2);
		$txt = "Error retrieving last inspection info.<br>"
		. "Please contact Tech Support with this message:<br>&nbsp;&nbsp;"
		. $txt . '<br>' . $sql2;
		die($txt);
	}
	$row = mysqli_fetch_row($qry2);
	mysqli_close($conn2);
	return $row;
}

function GetOtherUtilities($main='', $other='', $except=array())
{
	$a = array();
	if ($main > '' && $main != "(None)") {
		$m = explode("|", $main);
		$a = $m;
	}
	if ($other > '' && $other != "(none)") {
		$o = explode(",", $other);
		foreach ($o as $e) {
			$a[] = trim($e);
		}
	}

	$b = array_diff($a, $except);
	if (count($b) == 0) return '(n/a)';
	if (count($b) == 1 && $b[0] == "Other") return '';

	// Remove Other, if there.
	if(($key = array_search('Other', $b)) !== false) {
	unset($b[$key]);
	}

	// Build output text.
	$txt = '';
	foreach($b as $v) {
		$txt .= $v . ", ";
	}
	return trim($txt, ", ");
}

function GetQuestionAry($tbl)
{
	$conn2 = ConnectDB();
	$sql2 = 'SHOW FULL COLUMNS FROM ' . $tbl;
	$qry2 = mysqli_query($conn2, $sql2);
	$myary = array();
	if (!$qry2) {
		$txt = mysqli_error($conn2);
		mysqli_close($conn2);
		$txt = "Error retrieving question list for table '" . $tbl . "'.<br>"
		. "Please contact Tech Support with this message:<br>&nbsp;&nbsp;"
		. $txt . '<br>' . $sql2;
		$myary[]=$txt;
	}
	$myary = array();
	while ($row2 = mysqli_fetch_row($qry2)) {
		$myary[$row2[0]] = $row2[8];
	}
	mysqli_close($conn2);
	return $myary;
}

function GetUpdatedOrderBalance($ord_num='')
{
	// expects exisiting connection.

	if (!$ord_num > '') return 0;

	$connB = ConnectDB();

	$sqlBal = 'SELECT ord_fee_balance_due, ord_status FROM orders WHERE ord_number = "' . $ord_num . '"';
	$qryBal = mysqli_query($connB, $sqlBal);
	if (!$qryBal) {
		trigger_error("Query error in function GetUpdatedOrderBalance(): "
			. mysqli_error($connB) . ".  ord_number passed was " . $ord_num . ".");
		mysqli_close($connB);
		return 0;
	}
	if (mysqli_num_rows($qryBal) == 0) {
		mysqli_free_result($qryBal);
		mysqli_close($connB);
		return 0;
	}
	$rowBal = mysqli_fetch_assoc($qryBal);
	extract($rowBal);
	mysqli_free_result($qryBal);
	mysqli_close($connB);

	if ($ord_status == "Cancelled") return 0;
	else return $ord_fee_balance_due;
}

function GetUpdatesInfo($ord='')
{
	global $conn;

	if (!$ord > '') return array();
	$sqlUpt = 'SELECT ord_number, ord_entered_time, ord_status, ord_fee_balance_due FROM orders '
			. 'WHERE ord_update_for = "' . $ord . '" '
			. 'ORDER BY ord_id';
	$qryUpt = mysqli_query($conn, $sqlUpt);
	if (!$qryUpt) {
		trigger_error("Query error in function GetUpdatesInfo(): "
			. mysqli_error($conn) . ".  ord_number passed was " . $ord . ".");
		return array();

	} elseif (mysqli_num_rows($qryUpt) == 0) {
		mysqli_free_result($qryUpt);
		return array();

	} else {
		$ary = array();
		while ($uptRow = mysqli_fetch_assoc($qryUpt)) {
			$ary[] = $uptRow;
		}
		mysqli_free_result($qryUpt);
		return $ary;
	}

}

function HistoryAdd($ord=0, $actn='', $note='', $usr='', $dte='', $amt=0, $email=-1)
{
	// returns ID of inserted history record or -1.

	$connH = ConnectDB();

	if ($ord == 0 || $actn == '') {
		trigger_error("HistoryAdd: Missing order ID or action:\n  ord_id: "
			. $ord . "  action: " . $actn . "\n");
			return -1;
	}
	if ($note > '')	$note = CleanText($note);
	if ($usr == '') {
		if (isset($_SESSION['sn_user_name']) && $_SESSION['sn_user_name'] > '') {
			$usr = $_SESSION['sn_user_name'];
		} elseif (isset($_SESSION['sn_user_type'])
			&& $_SESSION['sn_user_type'] == "Public User"
			&& isset($_SESSION['sn_user_email'])) {
			$usr = $_SESSION['sn_user_email'];
		}
		if ($usr == '') $usr = "(unknown)";
	}

	// These parameters are not required. Default if not provided.
	if ($dte == '')		$dte = date('Y-m-d H:i:s', time());
	if ($amt == 0)		$amt = "NULL";

	// Add history record.
	$sqlH = "INSERT INTO orders_history ( "
		  . "hist_ord_id, hist_time, hist_action, hist_user, hist_note, hist_amt, hist_email_id "
		. ') VALUES ( '
		. $ord .  ", '" . $dte . "', " . '"' . $actn . '", "' . $usr . '", "' . $note . '", '
		. $amt . ', ' . $email . ' )';
	$qryH = mysqli_query($connH, $sqlH);

	if (!$qryH) {
		trigger_error("Function HistoryAdd: Insert query failed.  Error was " . mysqli_error($connH));
		mysqli_close($connH);
		return -1;
	} else {
		$id = mysqli_insert_id($connH);
		mysqli_close($connH);
		return $id;
	}
}

function InspectionAdd($ord=-1, $calledby="(unknown)")
{
/*
	Creates an inspections record, assigns default inspector, adds inspect_id
		to order record and sets ord_status and ord_status_next.
	Returns true if successful, false if not. On failure, sn_error is loaded
		with reason.

	This function is called by function AddNewOrder() as well as by pages
		ChangeOptions, OnlinePayment and PaymentEntry.  The last two
		are necessary because CMG does not want the inspection added until
		the order has been paid.

	It does NOT call CalculateFees() or change fees or shares. That is done
	  by AddNewOrder() and page ChangeOptions.

	CMG does not want inspection added or assigned unless order has been paid.
	If added, force all CMG inspection types to Exterior Only. If ca1 does
	  not list inspector (ca_inspector = -1), assign Myles, UID 23.
*/
	$_SESSION['sn_insp'] = -1;
	$_SESSION['sn_inspector'] = -1;
	$_SESSION['sn_new_inspector'] = 'N';

	if ($ord < 1) {
		$_SESSION['sn_error'] = "InspectionAdd(): Invalid order ID.";
		trigger_error("InspectionAdd(): Invalid order ID: " . $ord . ". Called by " . $calledby);
		return false;
	}

	global $conn, $msg;

	$sql = "SELECT ord_id, ord_cam, ord_ca, ord_home, ord_number, ord_status, ord_status_next, "
		.	"ord_inspect, ord_inspect_id, ord_payment_received, cam_inspections_cam, "
		.	"cam_inspections_us, ca_inspector, ca_rules_changes_int, prod_inspections_enable "
		.	"FROM orders "
		.	"INNER JOIN cam on cam_id = ord_cam "
		.	"INNER JOIN ca1 on ord_ca = ca1.ca_id "
		.	"INNER JOIN ca2 ON ord_ca = ca2.ca_id "
		.	"INNER JOIN products ON ord_prod_id = products.prod_id "
		.	"WHERE ord_id = " . $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Function InspectionAdd(): Could not retrieve order info:\n"
			. "  Err: " . mysqli_error($conn) . "\n  SQL: " . $sql . "\n"
			. "  Called by: " . $calledby . "\n");
		$_SESSION['sn_error'] = "Could not retrieve order info to add inspection.";
		return false;
	}
	if (mysqli_num_rows($qry) == 0) {
		trigger_error("Function InspectionAdd(): No order record returned for ID " . $ord
			. ":\n  SQL: " . $sql . "\n  Called by: " . $calledby . "\n");
		$_SESSION['sn_error'] = "No order record with ID " . $ord . ".<br>";
		mysqli_free_result($qry);
		return false;
	}

	$row = mysqli_fetch_assoc($qry);
	extract($row);
	mysqli_free_result($qry);

	// delete any previous inspection
	$sql = "DELETE FROM inspections WHERE insp_ord_id = " . $ord_id;
	$qry = mysqli_query($conn, $sql);

	if ($prod_inspections_enable == "N") {
		$_SESSION['sn_error'] = "This report type does not allow inspections.";
		return false;
	}

	$sql = 'UPDATE orders SET ord_inspect = "Y" WHERE ord_id = ' . $ord_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Function InspectionAdd(): Failed to add inspection flag to order:\r\n"
			. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\n"
			. "  Called by: " . $calledby . "\r\n");
		$_SESSION['sn_error'] = "Failed to add Inspection to new order. Contact Tech Support "
			. "with the order number, " . $ord_number . ".";
		return false;
	}
	$ord_inspect = "Y";

	$orig_msg = $msg;
	$msg = '';
	if (!StatusSet($ord_id, "Function InspectionAdd() called by " . $calledby, true)) {
		if (strlen($msg) > 0) {
			$e = $msg;
			$msg = $orig_msg . "\n" . $msg;
			trigger_error("Function InspectionAdd() called by " . $called_by
				. ": StatusSet() failed:\r\n  " . str_replace("\n", "\r\n", $e));
		}
		$ord_status_next = $ord_status;
		$ord_status = "Inspection";
	}

	// Don't add CMG inspection record unless order has been paid.
	// DO update ord_inspect. This leaves ord_inspect_id at -1.
	if ($ord_cam == 492 && $ord_payment_received == "N") return true;

	// add the new inspection record
	if ($ca_rules_changes_int == "Y") $inspwhat = "B";
	else $inspwhat = "E";

	// force CMG inspwhat to be Exterior only
	if ($ord_cam == 492) $inspwhat = "E";

	if ($ca_inspector > 0) {
		$inspstatus = 1;
		$inspector = $ca_inspector;
		$inspasgnd = "'" . date("Y-m-d H:i:s", time()). "'";
	} else {
		$inspstatus = 0;
		$inspector = -1;
		$inspasgnd = "NULL";
	}

	$sql = "INSERT INTO inspections "
		 . "( insp_cam, insp_ca, insp_ord_id, insp_home_id, insp_ord_number, "
		 . "insp_reqd_for, insp_status, insp_assigned_to, insp_assigned_date ) "
		 . "VALUES ( "
		 . $ord_cam . ", "
		 . $ord_ca . ", "
		 . $ord_id . ", "
		 . $ord_home . ', '
		 . '"' . $ord_number . '", '
		 . '"' . $inspwhat . '", '
		 . $inspstatus . ", "
		 . $inspector . ', '
		 . $inspasgnd
		 . " )";

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Function InspectionAdd(): Failed to add inspections record:\r\n"
			. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n"
			. "  Called by: " . $calledby . "\r\n");
		$_SESSION['sn_error'] = "Could not add inspection record. Advise Tech Support.";
		return false;
	}

	// Update the order record with the inspection id.
	$ord_inspect_id = mysqli_insert_id($conn);

	if ($prod_inspections_enable == "I") $ord_inspect = "I";
	else $ord_inspect = "Y";

	$sql = "UPDATE orders SET "
		.	'ord_inspect = "' . $ord_inspect . '", '
		.	"ord_inspect_id = " . $ord_inspect_id
		.	" WHERE ord_id = " . $ord_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Function InspectionAdd(): Failed when updating order with inspection info:\r\n"
			. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n"
			. "  Called by: " . $calledby . "\r\n");
		$_SESSION['sn_error'] = "Could not update the order with the inspection ID.<br>"
			. "Please contact Tech Support immediately.<br>";
		return false;
	}
	$_SESSION['sn_insp'] = $ord_inspect_id;
	$_SESSION['sn_inspector'] = $inspector;
	if ($inspector > 0) $_SESSION['sn_new_inspector'] = 'Y';
	else $_SESSION['sn_new_inspector'] = 'N';

	return true;
}

function InspectionCheck($prod=0, $home=0)
{
	// Returns Bad for error or R(equired), O(ptional), N(o), I(ncluded)
	if ($prod < 1) {
		return "Bad";
	} else {
		$connI = ConnectDB();
		$sqlI = 'SELECT products.prod_inspections_enable, cam.cam_inspections_days, '
			.	'FROM products '
			.	'INNER JOIN	cam ON products.prod_cam = cam.cam_id '
			.	'WHERE products.prod_id	= ' . $prod;
		$qryI = mysqli_query($connI, $sqlI);
		if (!$qryI) {
			mysqli_close($connI);
			return "Bad";
		}
		$rowI = mysqli_fetch_assoc($qryI);
		extract ($rowI);
		mysqli_free_result($qryI);

		if ($home > 0) {
			$sqlI = 'SELECT home_insp_date '
				.	'FROM homes WHERE home_id = ' . $home;
			$qryI = mysqli_query($connI, $sqlI);
			if (!$qryI || mysqli_num_rows($qryI) != 1) {
				$home_insp_date = '';
			} else {
				$rowI = mysqli_fetch_assoc($qryI);
				extract ($qryI);
			}
			mysqli_free_result($qryI);
		} else {
			$home_insp_date = '';
		}
		mysqli_close($connI);
	}

	// Data is collected.
	if ($prod_inspections_enable != "R") return $prod_inspections_enable;

	// Only "Required" is left at this point.
	if ($home_insp_date > '' && $cam_inspection_days > 0) {
		if (date('Y', strtotime($home_insp_date)) > '2000') {
			if (time() > strtotime($home_insp_date . " + " . $cam_inspection_days . " days")) {
				return "R";
			} else {
				// Last inspection was within the time limit.
				return "N";
			}
		} else {
			return "R";
		}
	} else {
		return "R";
	}
}

function InspectionDrop($ord=-1, $rptfile = '', $reason='(No reason provided.)',
	$calledby="(unknown)")
{
	// Removes inspection data and any report. Verify that it should be removed
	//	before calling this function.  Function is silent unless an error occurs.
	// Function does NOT adjust any charges.

	if ($ord < 1) {
		$err = "Function Inspection Drop(): No order ID provided.";
		trigger_error("Function Inspection Drop(): No order ID provided. Called by " . $calledby);
		return false;
	}

	global $conn, $err, $msg;

	$sql = "SELECT orders.*, inspections.* "
		.	"FROM orders LEFT JOIN inspections ON ord_id = insp_ord_id "
		.	"WHERE ord_id = " . $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Function InspectionDrop(): Failed when retrieving order data:\r\n"
			. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql
			. "\r\n  Called by: " . $calledby . "\r\n");
		$err = "Function InspectionDrop(): Could not retrieve data.";
		return false;

	} elseif (mysqli_num_rows($qry) == 0) {
		trigger_error("Function InspectionDrop(): No order with ID " . $ord
			. ":\r\n  SQL: " . $sql
			. "\r\n  Called by: " . $calledby . "\r\n");
		$err = "Function InspectionDrop(): No orders record found.";
		return false;
	}
	$row = mysqli_fetch_assoc($qry);
	extract($row);
	mysqli_free_result($qry);

	if (strlen($insp_id) > 0) {
		// inspection record already created
		if ($insp_status == 1) {
			$txt = SendInspEmail('cancel', $insp_id, $reason);
			if ($txt > '') {
				$err .= $txt;
				return false;
			}
		}

		$sql = "DELETE FROM inspections WHERE insp_ord_id = " . $ord;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Function InspectionDrop(): Failed when removing inspection record:\n"
				. "  Err: " . mysqli_error($conn) . "\n  SQL: " . $sql
				. "\n  Called by: " . $calledby . "\n");
			$err = "Function InspectionDrop(): Failed to delete old Inspection data.";
			return false;
		}
	}

	if (is_file($rptfile)) {
		clearstatcache(true);
		if (!unlink($rptfile)) {
			trigger_error("Function InspectionDrop(): Could not remove old inspection report "
				. "for order ID " . $ord . ". Called by " . $calledby);
		}
	}
	clearstatcache(true);

	// update the inspection flag
	$sql = 'UPDATE orders SET ord_inspect = "N", ord_inspect_id = -1 '
		.	'WHERE ord_id = ' . $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Function InspectionDrop(): Failed to update order data:\r\n"
			. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql
			. "\r\n  Called by: " . $calledby . "\r\n");
		$err = "Function InspectionDrop(): Could not update order data.";
		return false;
	}

	$orig_msg = $msg;
	$msg = '';
	if (!StatusSet($ord_id, "Function InspectionDrop() for " . $calledby, true)) {
		if ($ord_status == "Inspection") {
			$ord_status = $ord_status_next;
			$ord_status_next = '';
		}
		if (strlen($msg) > 0) {
			$e = $msg;
			$msg = $orig_msg . "\n" . $msg;
			trigger_error("Function InspectionDrop() called by " . $calledby . ":\r\n"
				. "  StatusSet() failed: " . str_replace("\n", "\r\n", $e));
			return false;
		}
	}
	return true;
}

function IsHoliday($dte='', $calledby="(unknown)", $vacation=array()) {
/*
	01/30/2022
	  Replaced param $cam with param $vacation, an array of upcoming office
		closed dates.
	  Removed query that fetches office closed dates to reduce overhead. This
		will now be done by calling routine and passed as an array to this
		function.
	  Note that, currently, only function CalcDueDate() and page includeReminders
	    use function IsHoliday().
	12/13/2021
	  Added logic to look up info from cam_holidays to see if offices
		are closed. This required adding back use of param $cam. If it is not
		provided (-1) that step is skipped.
	07/02/2021
	  Param $cam is no longer used.

	If passed date is a Saturday, Sunday, or US federal holiday, return true.
	For date-specific holidays (versus those that fall on a specific day of the
	  week) that fall on a Saturday, make the previous Friday a holiday. If they
	  fall Sunday, make the next Monday a holiday.
	Presidential Inauguration Day is federal holiday, but is not considered one here.
	Easter is always on Sunday so there's no need to test for it. Note, however, that
	  there is a php function that will determine it, though.
*/

	if (strlen($dte) == 0) {
		trigger_error("No date passed to function IsHoliday(). Called by " . $calledby);
		return false;
	}
	if (!GoodDate($dte)) {
		trigger_error("Invalid date passed to function IsHoliday(): " . $dte
			. " Called by " . $calledby);
		return false;
	}
	$currentYear = date('Y', time());
	$dte = date('Y-m-d', strtotime($dte)); 	// This removes time.
	$dte = strtotime($dte);					// Makes numeric value.

	// Test for the client's office being closed.
	if (count($vacation) > 0) {
		foreach($vacation as $i => $a) {
			if ($dte >= strtotime($a[0]) && $dte <= strtotime($a[1])) return true;
		}
	}

	// test for date being a sat or sun. if so return true
	$dow = date('l', $dte);
	if ($dow == "Saturday" || $dow == "Sunday") return true;

	// These holidays never fall on a weekend.
	// MLK Day -
	if ($dte == strtotime("third monday of january $currentYear")) return true;
	// Presidents Day -
	if ($dte == strtotime("third monday of february $currentYear")) return true;
	// Memorial Day -
	if ($dte == strtotime("last monday of may $currentYear")) return true;
	// Labor Day
	if ($dte == strtotime("first monday of september $currentYear")) return true;
	// Columbus Day
	if ($dte == strtotime("third monday of october $currentYear")) return true;
	// Thanksgiving is always on a Thursday
	if ($dte == strtotime("fourth thursday of november $currentYear")) return true;
	// That Friday is not a federal holiday, but our clients are closed.
	if ($dte == strtotime("fourth friday of november $currentYear")) return true;

	// The following federal holidays CAN fall on a weekend. If so, the holiday is taken
	//	on Friday if it falls on a Saturday and that Monday if it falls on a Sunday.

	$federal = array(
		$currentYear . "-06-19",		// Juneteenth
		$currentYear . "-07-04",		// July 4th
		$currentYear . "-12-25",		// Christmas Day
		$currentYear + 1 . "-01-01"		// New Years Day
	);

	foreach($federal as $tst) {
		if ($dte == strtotime($tst)) return true;
		if (date('l', $dte) == "Saturday" && $dte == strtotime($tst . " - 1 Day")) {
			return true;
		}
		if (date('l', $dte) == "Sunday" && $dte == strtotime($tst . " + 1 Day")) {
			return true;
		}
	}

	return false;
} // end of function IsHoliday().


function IsNewCA($ca=-1, $calledby="(Unknown)")
{
/*
	Determines if association is "new" according to FNMA.
	Returns true if so, or if there is an error in the function.
	Otherwise, it returns false.
*/
	if (!$ca > 0) {
		trigger_error("Function IsNewCA(): Invalid ca_id.  Called by " . $calledby);
		return true;
	}
	$conn = ConnectDB();
	$sql = 'SELECT ca_units_planned, ca_units_conveyed, '
		.  'ca_const_finished, ca_facilities_complete, ca_const_phasing_type, '
		.  'ca_const_type, ca_const_year_converted, ca_control_turned_over '
		.  'FROM ca2'
		.  ' INNER JOIN ca3 ON ca2.ca_id = ca3.ca_id'
		.  ' INNER JOIN ca4 ON ca2.ca_id = ca4.ca_id '
		.  'WHERE ca2.ca_id = ' . $ca;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = 'Function IsNewCA(): Query failed.  Called by ' . $calledby
			. "\n  Error: " . mysqli_error($conn)
			. "\n  SQL: " . $sql . "\n";
		trigger_error($txt);
		mysqli_close($conn);
		return true;
	}
	$rows = mysqli_num_rows($qry);
	if ($rows != 1) {
		$txt = 'Function IsNewCA(): ';
		if ($rows == 0) $txt .= "No CA data returned by query. ";
		else $txt .= "Multiple (" . $rows . ") records returned by query. ";
		$txt .= 'Called by ' . $calledby . "\n  SQL: " . $sql . "\n";
		trigger_error($txt);
		mysqli_free_result($qry);
		mysqli_close($conn);
		return true;
	}
	$row = mysqli_fetch_assoc($qry);
	extract($row);
	mysqli_free_result($qry);
	mysqli_close($conn);

/*
	Per FNMA, a "new" association
	  Has fewer than 90% of homes conveyed to owners
	  Has homes, or amenities, or conversion, that are NOT completed
	  Is subject to additional phasing or annexation.
	  Is "newly converted"
	If ANY of these are present, it is "New". If not, it is "Established".

	NOTE: The term "newly converted" simply means that it failed one of the
	  other tests AND is a conversion. Don't know why they do it that way...
*/

	if (!is_number($ca_units_planned) || !is_number($ca_units_conveyed)) {
		trigger_error("Function IsNewCA(): One of CA " . $ca . "'s unit counts "
			. "is invalid.  Called by " . $calledby);
		return true;
	}
	if ($ca_units_planned == 0) 						return true;
	if ($ca_units_conveyed / $ca_units_planned < .9) 	return true;
	if ($ca_facilities_complete != "Y")					return true;
	if ($ca_control_turned_over != "Y")					return true;
	if ($ca_const_phasing_type != "N")					return true;
	if (GoodDate($ca_const_finished))
		$ca_const_finished = date('Y', strtotime($ca_const_finished));
	if (strlen($ca_const_finished) != 4 || !is_number($ca_const_finished)) {
		trigger_error("Function IsNewCA(): Field ca4.ca_const_finished is invalid for CA "
			. $ca . " Called by " . $calledby);
		return true;
	}

	// per Cliff, the conversion date tests are not necessary.
	return false;

// These tests only apply to a conversion, not new construction.
	if ($ca_const_type != "C")							return false;

	if (GoodDate($ca_const_year_converted))
		$ca_const_year_converted = date('Y', strtotime($ca_const_year_converted));
	if (strlen($ca_const_year_converted) != 4 || !is_number($ca_const_year_converted)) {
		trigger_error("Function IsNewCA(): Field ca4.ca_const_year_converted is invalid for CA "
			. $ca . " Called by " . $calledby);
		return true;
	}
	$doneyear = max($ca_const_finished, $ca_const_year_converted);
	$thisyear = date('Y', time());
	if ($thisyear - $doneyear < 2)						return true;

	return false;
} // end of function IsNewCA.

function LastReservesStudy($studydone='', $studydate='', $yearslimit=0) {
/*
	Returns 'Yes', 'No', or blank based upon reserves info passed.
	First 2 params come from ca6 fields ca_reserves_study & ca_last_reserves_study.
	Third param is the limit on the number of years since the study.
*/

	// evaluate the study
	if (strlen($studydone) == 0) return '';
	if ($studydone != "Y") return 'No';

	// validate the years
	if ($yearslimit == 0) {
		trigger_error("Function LastReservesStudy(): 0 years passed");
		return '';
	}

	// evaluate the date
	if (strlen($studydate) == 0) return '';
	if (stripos($studydate, "n/a") !== false) return "No";
	if (stripos($studydate, "ukn") !== false) return '';
	if (stripos($studydate, "unk") !== false) return '';

	// if date is year range (2020-2021), use just the last part.
	if (strlen($studydate) == 9 && substr($studydate,4,1) == "-") {
		$studydate = substr($studydate, 5);
	}

	// if only year is provided, date() outputs today. Add month & day.
	if (strlen($studydate) == 4 && is_numeric($studydate)) {
		// this is so current year will answer correctly.
		if ($studydate == date('Y', time())) $studydate = $studydate . "-01-01";
		else $studydate = $studydate . '-12-31';
	}

	// Fix month & year only
	$tst = explode(' ', $studydate);
	if (count($tst) == 2) {
		$studydate = date('Y-m-d', strtotime('last day of ' . $tst[0] . ' ' . $tst[1]));
	}
	$studydate = date('Y-m-d', strtotime($studydate));

	if ($studydate == '1969-12-31') {
		// the date string was invalid
		return '';
	}

	// at this point, date should be 10 characters
	if (strlen($studydate) != 10) return '';

	// checks for future date, which is invalid.
	$dte = strtotime($studydate);
	if ($dte > time()) return '';

	$now = date('Y-m-d', time());
	$now = strtotime($now . " - " . $yearslimit . " years");

	if ($now > $dte) return 'No';
	return 'Yes';

} // end of function LastReservesStudy()

function OnlinePayment($tst='')
{
	if (!$tst > '') return false;
	if ($tst == "Credit Card" || $tst == "PayPal" || $tst == "ACH") return true;
	else return false;
}

function OrderCharges($key=0, $temp="Y", $calledby="(unknown)")
{
/*
	Computes and saves the charges for the order based upon values provided in various tables.
	Returns true if successful, false if not.

	EXISTING DATABASE CONNECTION IS ASSUMED!

	12/13/2014 - Adjusted to test for ord_lender_id instead of lender_type when
					computing custom lender form price.
	09/22/2013 - Changed to NOT adjust shares or net if order has been billed.
	11/13/2108 - Added trap for missing order/user ID.
*/
	if ($key < 1) {
		if ($temp == 'Y') $txt = 'ord_entered_by';
		else $txt = 'ord_id';
		trigger_error('Function OrderCharges: Missing/Invalid ' . $txt . " provided."
			. " Called by " . $calledby);
		$_SESSION['sn_error'] = "Could not calculate charges. If this error recurs, "
			. "please contact Tech Support at (877) 278-5188.";
		return false;
	}
	global $siteroot, $conn, $err, $msg;

	$_SESSION['sn_error'] = '';
	$specialprice = false;

	if ($temp == "Y") {
		$sqlX = "SELECT * FROM orders_temp "
			.	"WHERE ord_entered_by = " . $key;
	} else {
		$sqlX = "SELECT * FROM orders "
			.	"WHERE ord_id = " . $key;
	}

	$qryX = mysqli_query($conn, $sqlX);
	if (!$qryX) {
		$txt = "Function OrderCharges - Failed when fetching order data for ";
		if ($temp == 'Y') $txt .= "new order entered by " . $key;
		else $txt .= "order " . $key;
		$txt .= ".\r\n  " . mysqli_error($conn) . "\r\n  SQL: " . $sqlX . "\r\n"
			. "  Called by " . $calledby . "\r\n";
		trigger_error($txt);
		$_SESSION['sn_error'] = "Could not calculate charges. If this error recurs, "
			. "please contact Tech Support at (877) 278-5188.";
		return false;
	}
	if (mysqli_num_rows($qryX) == 0) {
		$txt = "Function OrderCharges - No order data returned for ";
		if ($temp == 'Y') $txt .= "new order entered by " . $key;
		else $txt .= "order " . $key;
		$txt .= ".\r\n  SQL: " . $sqlX . "\r\n"
			. "  Called by " . $calledby;
		trigger_error($txt);
		$_SESSION['sn_error'] = "Could not calculate charges. If this error recurs, "
			. "please contact Tech Support at (877) 278-5188.";
		return false;
	}
	$rowX = mysqli_fetch_assoc($qryX);
	extract($rowX);
	mysqli_free_result($qryX);

	// Cancelled orders should not be updated!
	if ($ord_status == "Cancelled") {
		$_SESSION['sn_error'] = "You should not be able to recalculate charges for "
			. "a Cancelled order!  Please advise Tech Support of the order number, "
			. $ord_number . ".";
		return false;
	}

	// Use that to get balance of needed data.
	$sqlX = "SELECT cam.*, ca1.*, products.*, spcl_price "
		.	'FROM cam'
		.	' INNER JOIN ca1 ON ca_id = ' . $ord_ca
		.	' INNER JOIN products ON prod_id = ' . $ord_prod_id
		.	' LEFT JOIN special_pricing ON spcl_ca = ' . $ord_ca . ' AND spcl_prod = ' . $ord_prod_id
		.	' WHERE cam_id = ' . $ord_cam;
	$qryX = mysqli_query($conn, $sqlX);
	if (!$qryX) {
		$txt = "Function OrderCharges - Failed when fetching supplemental info for ";
		if ($temp == 'Y') $txt .= "new order entered by " . $key;
		else $txt .= "order " . $ord_number;
		$txt .= ":\r\n  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sqlX
			. "\r\nCalled by " . $calledby;
		trigger_error($txt);
		$_SESSION['sn_error'] = "Could not calculate charges. If this error recurs, "
			. "please contact Tech Support at (877) 278-5188.";
		return false;
	}
	if (mysqli_num_rows($qryX) == 0) {
		mysqli_free_result($qryX);
		$txt = "Function OrderCharges - No supplemental data returned for ";
		if ($temp == 'Y') $txt .= "new order entered by " . $key;
		else $txt .= "order " . $ord_number;
		$txt .= ".\n  SQL: " . $sqlX . "\nCalled by " . $calledby;
		trigger_error($txt);
		$_SESSION['sn_error'] = "Could not calculate charges. If this error recurs, "
			. "please contact Tech Support at (877) 278-5188.";
		return false;
	}
	$rowX = mysqli_fetch_assoc($qryX);
	extract($rowX);
	mysqli_free_result($qryX);
	if (!is_null($spcl_price) && strlen($spcl_price) > 0) {
		$newprice = $spcl_price;
		$specialprice = true;
	}

// Compute all of the dollar fields for the order.  While going along, add up our share.
// DO NOT CHANGE SHARES OR NET IF ORDER HAS BEEN BILLED!
	$adi = 0;

	if ($ord_update_for > '') {
		$ord_fee_report	= $prod_update_retail;
		if ($specialprice && $newprice > $ord_fee_report) $ord_fee_report = $newprice;
		$adi = $prod_update_us;
	} else {
		$ord_fee_report = $prod_retail;
		if ($specialprice) $ord_fee_report = $newprice;
		$adi = $prod_our_share;
	}

	if ($adi > $ord_fee_report) $adi = $ord_fee_report;

	if ($ord_lender_id == 0) {
		$ord_fee_lender = $cam_lender_manual;
	} elseif ($ord_lender_id > 0) {
		$ord_fee_lender = $cam_lender_our_share + $cam_lender_cam_share;
		$adi = $adi + $cam_lender_our_share;
	} else {
		$ord_fee_lender = 0;
	}

	if ($ord_inspect == "Y" && $prod_inspections_enable != "I") {
		$ord_fee_inspection = $cam_inspections_cam + $cam_inspections_us;
		$adi = $adi + $cam_inspections_us;
	} else {
		$ord_fee_inspection = 0;
	}

	if ($ord_rush == "Y") {
		$ord_fee_rush = $prod_rush_upcharge;
	} else {
		$ord_fee_rush = 0;
	}

	if ($ord_print == "Y") {
		$ord_fee_printing = $prod_printing_charge;
		$ord_fee_handling = $prod_handling_charge;
		switch($ord_ship_method) {
			case "Priority Mail": 	$ord_fee_shipping = $prod_ship_priority; 	break;
			case "Express Mail": 	$ord_fee_shipping = $prod_ship_express;		break;
			case "2nd Day Air": 	$ord_fee_shipping = $prod_ship_2nd_day;		break;
			case "Next Day Air": 	$ord_fee_shipping = $prod_ship_next_day;	break;
			default:				$ord_fee_shipping = 0; 						break;
		}
		if ($ord_print_by == "ADI") $adi = $adi + $ord_fee_printing + $ord_fee_handling + $ord_fee_shipping;

	} else {
		$ord_fee_printing = 0;
		$ord_fee_handling = 0;
		$ord_fee_shipping = 0;
	}

	$total_goods = $ord_fee_report + $ord_fee_lender + $ord_fee_inspection + $ord_fee_printing + $ord_fee_rush;

	if ($cam_tax_collect == "Y") {
		// Compute total cost of goods and any sales tax.
		$ord_fee_tax_state 	= round($total_goods * $cam_tax_state_pct, 2);
		$ord_fee_tax_county	= round($total_goods * $cam_tax_county_pct, 2);
		$ord_fee_tax_local 	= round($total_goods * $cam_tax_local_pct, 2);
		$ord_fee_tax_fed 	= round($total_goods * $cam_tax_federal_pct, 2);
	} else {
		$ord_fee_tax_state 	= 0;
		$ord_fee_tax_county = 0;
		$ord_fee_tax_local 	= 0;
		$ord_fee_tax_fed 	= 0;
	}

	switch ($ord_payment_method) {
		case "ACH":
			if ($cam_convenience_fee == "N") $ord_fee_payment = 0;
			else $ord_fee_payment = GetACHFee($total_goods);
			$adi = $adi + $ord_fee_payment;
		case "Cash":
			$ord_fee_payment = $cam_upcharge_cash;
			break;
		case "Check":
			$ord_fee_payment = $cam_upcharge_check;
			break;
		case "At Closing":
			$ord_fee_payment = $cam_upcharge_closing;
			break;
		case "Money Order":
			$ord_fee_payment = $cam_upcharge_moneyorder;
			break;
		case "Credit Card":
			// SPECIAL FOR CWD
			if ($ord_cam == 6) {
				if ($ord_report_type == "Disclosure") $ord_fee_payment = 25;
				else $ord_fee_payment = 0;
				break;
			}
			if ($cam_convenience_fee == "N") $ord_fee_payment = 0;
			else $ord_fee_payment = GetConvenienceFee($total_goods);
			$adi = $adi + $ord_fee_payment;
			break;
		default:
			$ord_fee_payment = 0;
			break;
	}

	// if a no-charge order zero all fields.
	if ($ord_payment_method == "(No Charge)") {
		$adi = 0;
		$ord_fee_report 	= 0;
		$ord_fee_lender 	= 0;
		$ord_fee_inspection = 0;
		$ord_fee_printing 	= 0;
		$ord_fee_rush 		= 0;
		$total_goods 		= 0;
		$ord_fee_payment  	= 0;
		$ord_fee_shipping  	= 0;
		$ord_fee_handling  	= 0;
		$ord_fee_tax_state  = 0;
		$ord_fee_tax_county = 0;
		$ord_fee_tax_local  = 0;
		$ord_fee_tax_fed	= 0;
		$ord_fee_credits	= 0;
		$ord_payment_received = "Y";
		$ord_3rd_party_pmt	= "N";
		$ord_payor_name 	= "";
		$ord_payor_company	= "";
		$ord_payor_phone	= "";
		$ord_payor_email	= "";
	}

	$ord_fee_total 	= $total_goods + $ord_fee_payment + $ord_fee_shipping + $ord_fee_handling +
			$ord_fee_tax_state + $ord_fee_tax_county + $ord_fee_tax_local + $ord_fee_tax_fed;
	$totalcharges = $ord_fee_total + $ord_fee_credits;

	// DO NOT CHANGE SHARES OR NET IF ORDER HAS BEEN BILLED!

	if (!GoodDate($ord_billed_time)) {
		if ($adi > $totalcharges) $ord_share_us = $totalcharges;
		else $ord_share_us = $adi;
		$ord_share_cam	= $totalcharges - $adi;

		if (OnlinePayment($ord_payment_method)) {
			$ord_net_amount = $ord_share_cam;
		} else {
			$ord_net_amount = $adi * -1;
		}
	}

	// Compute the new balance due.
	// NOTE! A card hold does not change ord_fee_paid!  It will still be 0.
	$ord_fee_balance_due = $ord_fee_total + $ord_fee_paid + $ord_fee_refunded;

	if ($ord_fee_balance_due > 0) {
		if (OnlinePayment($ord_payment_method)) {
			if (!$ord_cc_hold > '' && !$ord_cc_charge > '') {
				$ord_payment_received = "N";
			} else {
				$ord_payment_received = "H";
			}
		} elseif ($ord_payment_method == "At Closing") {
			$ord_payment_received = "E";
		} else {
			$ord_payment_received = "N";
		}
	} else {
		$ord_payment_received = "Y";
	}

	// update the orders record
	// Check for order status change.
	// StatusSet() only works for entered orders. If new order, do manually.
	if ($temp == 'Y') {
		if ($ord_lender_id == 0) {
			if (isset($_SESSION['sn_new_order_user']) && $_SESSION['sn_new_order_user'] > 0) {
				$user = $_SESSION['sn_new_order_user'];
			} else {
				$user = $_SESSION['sn_user_id'];
			}
			$path = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/forms/"
				. $user . "_BlankLender.pdf";
			if (!is_file($path)) $ord_status = "Blank Form";
			else $ord_status = "New";

		} elseif ($ord_inspect == 'Y') {
			$ord_status = "Inspection";

		} else {
			$ord_status = "New";
		}
		if ($ord_payment_received == "N") {
			$ord_status_next = $ord_status;
			$ord_status = 'Payment';
		}
	} // end of this is temp record.

	// Update the record and continue.
	if ($temp == "Y") {
		$sqlX = "UPDATE orders_temp SET ";
	} else {
		$sqlX = "UPDATE orders SET ";
	}
	$sqlX .= 'ord_status = "' 				. $ord_status . '"'
		   . ', ord_status_next = "'		. $ord_status_next . '"'
		   . ', ord_payment_received = "'	. $ord_payment_received . '"'
		   . ', ord_fee_report = "' 		. $ord_fee_report . '"'
		   . ', ord_fee_lender = "' 		. $ord_fee_lender . '"'
		   . ', ord_fee_inspection = "' 	. $ord_fee_inspection . '"'
		   . ', ord_fee_rush = "' 			. $ord_fee_rush . '"'
		   . ', ord_fee_payment = "' 		. $ord_fee_payment . '"'
		   . ', ord_fee_printing = "' 		. $ord_fee_printing . '"'
		   . ', ord_fee_handling = "' 		. $ord_fee_handling . '"'
		   . ', ord_fee_shipping = "' 		. $ord_fee_shipping . '"'
		   . ', ord_fee_tax_state = "' 		. $ord_fee_tax_state . '"'
		   . ', ord_fee_tax_county = "' 	. $ord_fee_tax_county . '"'
		   . ', ord_fee_tax_local = "' 		. $ord_fee_tax_local . '"'
		   . ', ord_fee_tax_fed = "' 		. $ord_fee_tax_fed . '"'
		   . ', ord_fee_total = "'			. $ord_fee_total . '"'
		   . ', ord_fee_paid = "'			. $ord_fee_paid . '"'
		   . ', ord_fee_balance_due = "'	. $ord_fee_balance_due . '"'
		   . ', ord_share_us = "'			. $ord_share_us . '"'
		   . ', ord_share_cam = "'			. $ord_share_cam . '"'
		   . ', ord_net_amount = "'			. $ord_net_amount . '"';

	if ($temp == "Y") {
		$sqlX .= ' WHERE ord_entered_by = ' . $key;
	} else {
		$sqlX .= ' WHERE ord_id = ' . $key;
	}
	$qryX = mysqli_query($conn, $sqlX);

	if (!$qryX) {
		$txt = "Function OrderCharges - Failed when updating charges for ";
		if ($temp == 'Y') $txt .= "new order entered by " . $key;
		else $txt .= "order " . $ord_number;
		$txt .= ".\r\n  " . mysqli_error($conn) . "\r\n  SQL: " . $sqlX . "\r\n"
			. "Called by " . $calledby;
		trigger_error($txt);
		$_SESSION['sn_error'] = "Could not calculate charges. If this error recurs, "
			. "please contact Tech Support at (877) 278-5188.";
		return false;
	}

	if ($temp == 'Y') return true;

	if (!StatusSet($key, "Function OrderCharges()", true)) {
		$_SESSION['sn_error'] = "Failed to determine new status: " . $err;
		$e = "Function OrderCharges(): StatusSet() failed:";
		if (strlen($msg) > 0) $e .= "\r\n  Msg: " . $msg;
		if (strlen($err) > 0) $e .= "\r\n  Err: " . $err;
		$e .= "\r\n";
		trigger_error($e);
		return false;
	}
	return true;
}

function PageGet()
{
	// Returns the last page in array.  (Entry is left on stack.)
	if (!isset($_SESSION['sn_pages'])) return "index.php";
	elseif (count($_SESSION['sn_pages']) == 0) return "index.php";
	else return $_SESSION['sn_pages'][count($_SESSION['sn_pages'])-1];
}

function PagePop()
{
	// Pops the last page entered (the current page) and returns the previous page.
	if (!isset($_SESSION['sn_pages'])) 		return "index.php";
	elseif (count($_SESSION['sn_pages']) == 0) return "index.php";
	elseif (count($_SESSION['sn_pages']) == 1) return "adiMain.php";
	else {
		array_pop($_SESSION['sn_pages']);
		return $_SESSION['sn_pages'][count($_SESSION['sn_pages'])-1];
	}

}

function PagePrevGet()
{
	// Returns the next-to-last page in array.
	if (!isset($_SESSION['sn_pages'])) 		return "index.php";
	elseif (count($_SESSION['sn_pages']) == 0) return "index.php";
	elseif (count($_SESSION['sn_pages']) == 1) return "adiMain.php";
	else return $_SESSION['sn_pages'][count($_SESSION['sn_pages'])-2];
}

function PagePut($page)
{
	// Add page to the pages stack if it is not already the last one.

	if (!isset($_SESSION['sn_pages'])) 		$ary1 = array("index.php");
	elseif (count($_SESSION['sn_pages']) == 0) $ary1 = array("adiMain.php");
	else 									$ary1 = $_SESSION['sn_pages'];

	// copy array down to new page
	$_SESSION['sn_pages'] = array();
	for ($x = 0; $x < count($ary1); $x++) {
		if ($ary1[$x] == $page) break;
		$_SESSION['sn_pages'][] = $ary1[$x];
	}
	// add new page to stack.
	$_SESSION['sn_pages'][] = $page;
	return;
}

function PaymentText($pmtLow='', $pmtHigh='', $pmtInt='') {
	// Returns long-form text of payments and interval.
	// Max size is 61 characters.
	// Should handle either text or numeric amounts and either
	//	interval code or interval word.

	$aryInt = array(
		"1" => "Single Payment",
		"M" => "Monthly",
		"Q" => "Quarterly",
		"S" => "Semi-Annually",
		"A" => "Annually",
		"V" => "(Varies)",
		"O" => "(Other)",
		"X" => "None",
		"N" => "(n/a)"
	);
	$amtText = '';
	$intText = '';
	$t = '';

	if (strlen($pmtLow) == 0)					return "(Missing low payment amount.)";
	if (strlen($pmtHigh) == 0)					return "(Missing high payment amount.)";
	if (strlen($pmtInt) == 0) 					return "(Missing payment interval.)";

	if (!is_numeric($pmtLow)) $pmtLow = TextToNumber($pmtLow);
	if (!is_numeric($pmtHigh)) $pmtHigh = TextToNumber($pmtHigh);

	if (strlen($pmtInt) == 1) {
		if (!array_key_exists($pmtInt, $aryInt)) {
			trigger_error("Invalid payment interval [" . $pmtInt . "] passed to function PaymentText()");
			return "(Invalid payment interval.)";
		} else {
			$int2 = $aryInt[$pmtInt];
		}
	} else {
		$int2 = $pmtInt;
	}
	if ($int2 == "(n/a)")						return "(n/a)";
	if ($int2 == "None") 						return "(n/a)";

	if ($pmtHigh == 0) 							return "(Max payment amount missing.)";
	if ($pmtLow == $pmtHigh) {
		$amtText = "$" . number_format($pmtHigh,2);
	} else {
		$amtText = "$" . number_format($pmtLow,2) . " - $" . number_format($pmtHigh,2);
	}
	if ($int2 == "(Varies)" || $int2 == "(Varies by Unit)") {
		$t = "Payments of " . $amtText . ". Schedule varies by unit.";
	} elseif ($int2 == "Single Payment") {
		if ($pmtLow == $pmtHigh) {
			$t = "Single payment of " . $amtText . " per unit.";
		} else {
			$t = "Single payments of " . $amtText . " per unit.";
		}
	} elseif ($pmtInt == "O") {
		$t = "Payments of " . $amtText . ". Contact management for schedule.";
	} else {
		$t = "Payments of " . $amtText . " due " . $int2 . ".";
	}
	return $t;

} // end of function PaymentText()

function RemoveManualLenderForm($conn, $camcode='', $caid=-1, $userid=-1, $ordid=-1)
{
	// Function deletes any old form from the server and deletes any
	//	requester record from the lender_updates table.  If form has
	//	been uploaded, it returns "Y". If no upload, it returns "N".
	// $err is set to any error message.

	// Expects a valid database connection as the first parameter.

	global $siteroot, $filethere, $err;
	$rtn = "N";

	if (!$camcode > ''  || !$caid > -1 || (!$userid > -1 && !$ordid > -1)) {
		$err = "Invalid parameters passed to function RemoveManualLenderForm.";
		return "N";
	}

	// temp form is saved in the CAM/CA/forms folder. Name begins with user id.
	// live form is in same place, but name begins with zero padded ord_id.
	$outfile = $siteroot . "/clients/" . $camcode . "/" . $caid . "/forms/";
	if ($ordid > -1) {
		// format ordid
		$ordstr = str_pad($ordid, 8, "0", STR_PAD_LEFT);
	} else {
		$ordstr = $userid;
	}
	$outfile .= $ordstr . "_BlankLender.pdf";

	if (file_exists($outfile)) {
		$rtn = "Y";
		if (!unlink($outfile)) {
			clearstatcache(true);
			$err = "Unable to remove previously-uploaded form. Please contact Tech Support.";
			return "Y";
		}
	}
	clearstatcache(true);

	$sql = "DELETE FROM lender_uploads WHERE ";
	if ($ordid > -1) $sql .= "uploads_ord = " . $ordid;
	else $sql .= 'uploads_user = ' . $userid . ' AND NOT uploads_ord > -1';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed to delete old manual lender form upload record. Please contact Tech Support.";
	}
	return $rtn;
}

function StatusSet($ord=-1, $calledby='(unknown)', $update=true)
{
/*
	ONLY CALL THIS FUNCTION FOR ENTERED ORDERS. Don't use for new order being entered.

	Orders record MUST be saved just prior to calling.

	If parameter $update is true, the orders record will be updated with the new values
	  for ord_status, ord_status_next, ord_payment_received, and ord_due_date.
	If $update is false, the record is not updated.

	Returns true if successful, false if it fails.

	Global variables are set for:
		$new_status, $new_status_next, $new_payment_received, $highest_status_allowed,
		$cancelled_status, $missing_emails.

	$missing_emails is a sentence-type message listing missing but required emails.

	$highest_status_allowed is set to the highest status ever achieved. This is used
	  only by Change Status to allow users to back up, then go forward again if nothing
	  has changed.

	$cancelled_status is set to the status just before an order was cancelled. This may
	  allow for "un-cancelling" later.

	Logic:
	  The working status is initially set to ord_status unless that value is "On Hold". If
	    On Hold, ord_status_next becomes the working status.
	  If neither is there and is not On Hold, the history action records are examined to determine.
	  If there are none of those, it is set to 'New'.

	  The function then examines the working status to see if it is valid. If not, the highest
	    status possible, before the working status, is used. The tests are done from highest
	    status to lowest to allow for this.

	  Afterward, the data is tested for the "holds" that can apply to payment, inspection, blank
	    lender forms, completed lender forms, and manual holds.  If found, the working status is
	    moved to status_next and the status is overwritten with the hold type.

	  Finally, the due date is determined by GetDueDate().
*/
	global $highest_status_allowed, $new_status, $new_status_next, $new_payment_received,
		$new_due_date, $cancelled_status, $missing_emails, $siteroot;

// variables internal to this function
	$cancelled = false;
	$submitted = false;
	$approved = false;
	$printed = false;
	$ready = false;
	$delivered = false;
	$held = false;
	$hold_reason = '';
	$blank_there = false;
	$bank_there = false;
	$manual = false;
	$paid = false;
	$changedto = '';
	$changedfrom = '';
	$highest_status_allowed = '';
	$cancelled_status = '';
	$status = '';
	$next = '';
	$missing_emails = '';
	if (!isset($err)) $err = '';
	if (!isset($msg)) $msg = '';

	if ($ord < 0) {
		trigger_error("Function StatusSet(): Invalid ord_id of " . $ord
			. ". Called by " . $calledby);
		return false;
	}

	$connS = ConnectDB();
	$sqlS = 'SELECT orders.*, products.*, '
		.	'cam_code, cam_timezone, cam_use_submit_step '
		.	'FROM orders '
		.	'INNER JOIN products ON prod_id = ord_prod_id '
		.	'INNER JOIN cam ON cam_id = ord_cam '
		.	'WHERE ord_id = ' . $ord;
	$qryS = mysqli_query($connS, $sqlS);
	if (!$qryS) {
		trigger_error("Function StatusSet(): Failed to retrieve order data:"
			. "\r\n  Err: " . mysqli_error($connS)
			. "\r\n  SQL: " . $sqlS
			. "\r\n  Called by: " . $calledby);
		mysqli_close($connS);
		$_SESSION['sn_error'] = "Query for order data failed.";
		return false;
	}
	if (mysqli_num_rows($qryS) == 0) {
		trigger_error("Function StatusSet(): No orders record returned:"
			. "\r\n  SQL: " . $sqlS
			. "\r\n  Called by: " . $calledby);
		mysqli_free_result($qryS);
		mysqli_close($connS);
		$_SESSION['sn_error'] = "No orders data found.";
		return false;
	}
	$rowS = mysqli_fetch_assoc($qryS);
	extract($rowS);
	mysqli_free_result($qryS);

	// If order has been archived, do not change status.
	if (strlen($ord_archive_file) > 0) {
		$_SESSION['sn_error'] = "Order has been archived.";
		return false;
	}

	// ord_status_next should not be "On Hold" unless order was cancelled after being put on hold.
	if ($ord_status_next == "On Hold" && $ord_status != "Cancelled" && $ord_status != "Refund Due") {
		trigger_error("Function StatusSet(): ord_status_next had invalid value of 'On Hold'.\r\n"
			. "Order " . $ord_number . ". Called by " . $calledby . "\r\n");
		$ord_status_next = '';
	}

	// get inspection info
	if ($ord_inspect_id > -1) {
		$sqlS = 'SELECT insp_status, insp_report '
			.	'FROM inspections WHERE insp_id = ' . $ord_inspect_id;
		$qryS = mysqli_query($connS, $sqlS);
		if (!$qryS) {
			mysqli_close($connS);
			$_SESSION['sn_error'] = "Failed to retrieve inspection data.";
			return false;
		}
		$rowS = mysqli_fetch_assoc($qryS);
		extract($rowS);
		mysqli_free_result($qryS);
	} else {
		$insp_status = -1;
		$insp_report = 'N';
	}

	// Determine the highest allowable action based upon history actions.
	// Note that there is no action for "Pick Docs".
	$sqlS = "SELECT hist_action, hist_note FROM orders_history "
		  . "WHERE hist_ord_id = " . $ord_id
		  . ' AND hist_time IS NOT NULL AND ('
		  . ' hist_action = "Manual Hold" OR'
		  . ' hist_action = "Manual Status Change" OR'
		  . ' hist_action = "Hold Released" OR'
		  . ' hist_action = "Entered" OR'
		  . ' hist_action = "Submitted" OR'
		  . ' hist_action = "Approved" OR'
		  . ' hist_action = "Downloaded" OR'
		  . ' hist_action = "Printed" OR'
		  . ' hist_action = "Ready" OR'
		  . ' hist_action = "Picked Up" OR'
		  . ' hist_action = "Shipped" OR'
		  . ' hist_action = "Emailed" OR'
		  . ' hist_action = "Cancelled") '
		  . 'ORDER BY hist_time ASC';
	$qryS = mysqli_query($connS, $sqlS);
	if (!$qryS) {
		trigger_error("Function StatusSet(): Query for history records failed:\r\n"
			. "  Err: " . mysqli_error($connS) . "\r\n  SQL: " . $sqlS . "\r\n  Called by "
			. $calledby . "\r\n");
		$_SESSION['sn_error'] = "Query for history records failed.";
		mysqli_close($connS);
		return false;
	}

	$rows = mysqli_num_rows($qryS);
	if ($rows == 0) {
		// if no history, assume "New". Don't report if adding new order.
		if (stripos($calledby, "addnew") === false) {
			trigger_error("Function StatusSet(): No valid action in History:\r\n"
				. "  Order: " . $ord_number . " Called by: " . $calledby . "\r\n");
		}
		$hist_action = 'New';

	} else {
		while($rowS = mysqli_fetch_assoc($qryS)) {
			extract($rowS);

			if ($hist_action == "Manual Status Change") { // from xx to yy
				$manual = true;
				$hist_note = str_replace("'", "", $hist_note);
				$hist_note = str_replace('From ', '', $hist_note);
				$hist_note = trim($hist_note, ".");
				$t = stripos($hist_note, " to ");
				if ($t !== false) {
					$changedto = substr($hist_note, $t + 4);
					$changedfrom = substr($hist_note, 0, $t);
					$hist_action = $changedto;
					$cancelled_status = $changedto;
				}
			} else {
				$manual = false;
				$changedto = '';
				$changedfrom = '';
			}
			if ($hist_action == "Entered") {
				$hist_action = "New";
				$cancelled_status = "New";
			}
			if ($hist_action == "Emailed" || $hist_action == "Picked Up" || $hist_action == "Shipped") {
				$hist_action = "Delivered";
				$cancelled_status = "Delivered";
			}
			if ($hist_action == "Manual Hold") {
				$held = true;
				$hold_reason = $hist_note;
			}
			if ($hist_action == "Hold Released") {
				$held = false;
			}
			if ($hist_action == "Submitted") {
				$cancelled_status = "Submitted";
				$submitted = true;
				if (!$manual) {
					$approved = false;
					$printed = false;
					$ready = false;
					$delivered = false;
				}
			}
			if ($hist_action == "Approved") {
				$cancelled_status = "Approved";
				$approved = true;
				if (!$manual) {
					$printed = false;
					$ready = false;
					$delivered = false;
				}
			}
			if ($hist_action == "Printed") {
				$cancelled_status = "Printed";
				$printed = true;
				$ready = false;
			}
			if ($hist_action == "Ready") {
				$cancelled_status = "Ready";
				$ready = true;
			}
			if ($hist_action == "Delivered") {
				$cancelled_status = "Delivered";
				$delivered = true;
			}
			if ($hist_action == "Cancelled") {
				$cancelled_status = $ord_status_next;
				$cancelled = true;
			}
		} // end of read while loop
	} // end of records there

	mysqli_free_result($qryS);

	if ($ord_print == 'N') {
		$printed = true;
		$ready = true;
	}

	if ($ord_fee_balance_due <= 0) $paid = true;
	elseif ($ord_payment_received == 'N') $paid = false;
	else $paid = true;

	// validate that files for order are present.
	$path = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/";
	$code = str_pad($ord_id, 8, "0", STR_PAD_LEFT);

	if ($cam_use_submit_step == 'N') {
		$submitted = true;
	} elseif ($submitted) {
		$submitted = is_file($path . "reports/" . $code . "_Draft.pdf");
		clearstatcache();
		if (!$submitted) {
			$msg .= "\\nThe draft report file is missing.";
			$approved = false;
			$printed = false;
			$ready = false;
			$delivered = false;
		}
	}

	if ($approved) {
		$tstpath = $path . "reports/" . $ord_number . "_"
			. str_pad($ord_report_version, 2, "0", STR_PAD_LEFT) . ".pdf";
		$approved = is_file($tstpath);
		clearstatcache();
		if (!$approved) {
			$msg .= "\\nThe report file is missing.";
			$printed = false;
			$ready = false;
			$delivered = false;
		}
	}

	$zip_there = is_file($path . "zips/" . $ord_number . "_"
		. str_pad($ord_report_version, 2, "0", STR_PAD_LEFT) . ".zip");
	clearstatcache();
	if (!$zip_there) {
		$printed = false;
		$ready = false;
		$delivered = false;
	}

	if ($ord_lender_id == 0) {
		$blank_there = is_file($path . "forms/" . $code . "_BlankLender.pdf");
		clearstatcache();
		$bank_there = is_file($path . "forms/" . $code . "_Lender.pdf");
		clearstatcache();
		if (!$blank_there || !$bank_there) {
			$printed = false;
			$ready = false;
			$delivered = false;
		}
	} elseif ($ord_lender_id > 0) {
		$blank_there = true;
		$bank_there = is_file($path . "forms/" . $code . "_Lender.pdf");
		clearstatcache();
		if (!$bank_there) {
			$approved = false;
			$printed = false;
			$ready = false;
			$delivered = false;
		}
	} else {
		$blank_there = true;
		$bank_there = true;
	}

	if (strlen($insp_status) == 0) $insp_status = -1;
	if (strlen($insp_report) == 0) $insp_report = 'N';

	$inspected = ($ord_inspect == 'N' || $insp_status == 9);
	if (!$inspected) {
		// an inspection was requested and was not cancelled.
		if ($insp_status == 5) {
			// the inspection has been done.
			if ($insp_report == 'Y') {
				// an inspection report is required
				$inspected = is_file($path . "forms/" . $code . "_Insp.pdf");
				clearstatcache();
				if (!$inspected) {
					$msg .= "\\nThe inspection report is missing.";
					if ($cam_use_submit_step == 'Y') $submitted = false;
					$approved = false;
					$printed = false;
					$ready = false;
					$delivered = false;
				}
			} else {
				$inspected = true;
			}
		} // end of insp_status = 5
	}

	// test for highest status allowed for this order
	$ary = array();
	$ary[0] = "Refund Due";
	$ary[1] = "Cancelled";
	$ary[2] = "On Hold";
	$ary[3] = "Payment";
	$ary[4] = "Inspection";
	$ary[5] = "Blank Form";
	$ary[6] = "New";
	$ary[7] = "Submitted";
	$ary[8] = "Approved";
	$ary[9] = "Bank Form";
	$ary[10] = "Pick Docs";
	$ary[11] = "Printed";
	$ary[12] = "Ready";
	$ary[13] = "Delivered";
	$ary[14] = "";

	if (!$submitted) {
		$allowed = "New";
		$next = "Submitted";
	} elseif (!$approved) {
		if ($cam_use_submit_step == 'Y') {
			$allowed = "Submitted";
			$next = "Approved";
		} else {
			$allowed = "New";
			$next = "Approved";
		}
	} elseif (!$zip_there) {
		// .zip is created by Pick Docs even if delivery is via attachments.
		$allowed = "Approved";
		$next = "Pick Docs";
	} elseif (!$printed) {
		$allowed = "Pick Docs";
		$next = "Printed";
	} elseif (!$ready) {
		$allowed = "Printed";
		$next = "Ready";
	} elseif (!$delivered) {
		if ($ord_print == 'Y') {
			$allowed = "Ready";
			$next = "Delivered";
		} else {
			$allowed = "Approved";
			$next = "Pick Docs";
		}
	} else {
		$allowed = "Delivered";
		$next = '';
	}

	// to validate allowed
	$a = array_search($allowed, $ary);
	if ($a === false) {
		$_SESSION['sn_error'] = "Determined status is invalid.";
		trigger_error("The 'allowed' status of '" . $allowed . "' was not in the array.\r\n"
			. "  Order " . $ord_number . "  Called by " . $calledby . "\r\n");
		mysqli_close($connS);
		return false;
	}
	$highest_status_allowed = $allowed;

// This is to make sure we've covered all status in the table.
	if (strlen($ord_status) > 0) {
		$c = array_search($ord_status, $ary);
		if ($c === false) {
			trigger_error("Current order status of '" . $ord_status . "' is invalid.\r\n"
				. "  Order " . $ord_number . "  Called by " . $calledby . "\r\n");
		}
	}

	$status = $allowed;

	if ($cancelled) {
		$cancelled_status = $status;
		$status = "Cancelled";
		$highest_status_allowed = "Cancelled";
		if ($ord_fee_balance_due < 0) {
			$next = "Cancelled";
			$status = "Refund Due";
		}

	} else {

		// SEE IF ANY HOLDS APPLY
		// Check for unfinished inspection, missing inspection report and missing manual lender forms.
		// Although inspection and lender should not both be on same order, inspection has priority over
		//  manual lender form because it must be done first.
		// Final hold test is for missing but required email addresses.

		// Has order been paid?
		if ($ord_fee_balance_due < 0 && $status == "Delivered") {
			$next = "Delivered";
			$status = "Refund Due";
			$held = false;

		} elseif (!$paid) {
			$next = $status;
			$status = "Payment";

		} else {
			// paid with 0 balance due.
			if (!$inspected) {
				// if already created, standard report(s) must be re-generated
				$next = "New";
				$status = "Inspection";

			} elseif (!$blank_there) {
				// blank form is not required until order has been approved. If approved
				//  set next to Pick Docs.
				if ($a > 8) {
					$next = "Pick Docs";
					$status = "Blank Form";
				}
			} elseif (!$bank_there) {
				if ($ord_lender_id == 0) {
					if ($a > 8) {
						$next = "Pick Docs";
						$status = "Blank Form";
					}
				} elseif ($ord_lender_id > 0) {
					// lender form is created when order is submitted/approved.
					$status = "New";
					if ($cam_use_submit_step == 'Y') $next = "Submitted";
					else $next = 'Approved';
				}
			}

		// Test for missing but required info.
			$held = false;
			$hold_reason = '';
			$missing_name = false;
			$missing_phone = false;

			$a = array();
			if (strlen($ord_rqstr_email) == 0) {
				$a[] = "Requestor";
			}
			if (strlen($ord_payor_email) == 0 && $ord_3rd_party_pmt == 'Y') {
				if ($ord_payment_method == "At Closing") {
					$a[] = "Billing";
				} elseif ($ord_payment_method == "Credit Card") {
					if ($ord_fee_paid != 'N') $a[] = "Cardholder";
				} else {
					if ($paid) $a[] = "3rd Party Payor";
				}
			}

			if ($ord_print == 'Y' && strlen($ord_ship_email) == 0) {
				$a[] = "Ship To";
			}
			if ($ord_transfer == 'Y') {
				if (strlen($ord_buyer_email) == 0) {
					if ($prod_buyer_info == "E" || $prod_buyer_info == "P") {
						if ($ord_report_type == "Lender") {
							// borrower email no longer required
						} elseif ($prod_buyer_agent_allow == 'Y') {
							$a[] = "Buyer/Agent";
						} else {
							$a[] = "Buyer";
						}
					}
				}
				if ($prod_buyer_info != 'N' && $prod_buyer_info != 'Y') {
					if (strlen($ord_buyer_name) == 0) $missing_name = true;
				}
				if ($prod_buyer_info == 'P' && strlen($ord_buyer_phone) == 0) {
					$missing_phone = true;
				}
			} // end of ord_transfer = 'Y'

$txt = count($a) . " missing emails.";
if ($missing_name) $txt .= " Missing name."; else $txt .= " Name there.";
if ($missing_phone) $txt .= " Missing phone."; else $txt .= " Phone there.";
//trigger_error($txt);

			// Create the missing emails message.
			if (count($a) > 0 || $missing_name || $missing_phone) {
				$held = true;
				if (count($a) == 1)
					$missing_emails = $a[0];
				elseif (count($a) == 2)
					$missing_emails = $a[0] . " and " . $a[1];
				elseif (count($a) == 3)
					$missing_emails = $a[0] . ", " . $a[1] . ", and " . $a[2];
				else
					$missing_emails = $a[0] . ", " . $a[1] . ", " . $a[2] . ", and " . $a[3];

				if (count($a) > 0) {
					if (count($a) == 1) $missing_emails .= " email is provided";
					else $missing_emails .= " emails are provided";
					if (count($a) == 1) $hold_reason = "Missing email. ";
					else $hold_reason = "Missing emails. ";
				}
				if ($missing_name || $missing_phone) {
					$missing_emails .= " and the ";
					$hold_reason .= "Missing buyer info.";
				} else {
					$missing_emails .= ".";
				}
				$hold_reason = trim($hold_reason);

				$txt = '';
				if ($missing_name) $txt .= "buyer name";
				if ($missing_phone) {
					if (strlen($txt) > 0) $txt .= " and phone";
					else $txt .= "buyer phone";
				}
				if (strlen($txt) > 0) {
					if ($missing_name && $missing_phone) $txt .= " are entered.";
					else $txt .= " is entered.";
				}

				$str = "The Hold on this order cannot be released until the " . $missing_emails	. $txt;
				$missing_emails = $str;
			}

			// Ignore hold if order has been delivered.
			if ($held) {
				if ($status != 'Delivered' && $status != "Refund Due") {
					$next = $status;
					$status = "On Hold";
				} else {
					$held = false;
				}
			}
		} // end of not waiting on payment
	} // end of not cancelled.

	// set hold released value
	$hold_released = $status == "On Hold" && !$held;

	// Load remaining globals
	if ($update && $hold_released) {
		$status = $next;
		$next = '';
	}

	$new_status = $status;
	$new_status_next = $next;

	if ($ord_fee_balance_due > 0) {
		switch($ord_payment_method) {
			case "(No Charge)":
				$new_payment_received = 'Y';
				break;
			case "At Closing":
				$new_payment_received = 'E';
				break;
			case "Credit Card":
				if (strlen($ord_cc_hold) > 0) $new_payment_received = 'H';
				else $new_payment_received = 'N';
				break;
			default:
				$new_payment_received = 'N';
		}
	} else {
		$new_payment_received = 'Y';
	}

	if ($new_status == "On Hold" || $new_status == "Cancelled" || $new_payment_received == 'N'
			|| $new_status == "Payment" || $new_status == "Blank Form") {
		$new_due_date = 'NULL';

	} elseif (!is_null($ord_due_date) && $ord_due_date != '0000-00-00' && GoodDate($ord_due_date)) {
		// if due date is already there, use it.
		$new_due_date = "'" . date('Y-m-d', strtotime($ord_due_date)) . "'";

	} else {
		// No due date
		if ($new_status == "Delivered" || $new_status == "Refund Due") {
			$new_due_date = 'NULL';

		} else {
			// calculate due date
			/*
				Calculates due date based upon data in global order data.
				Be sure that calling page sets $new_due_date to blank prior to calling.
				Returns false and sets global new_due_date to error message if error occurs.
				Otherwise, returns true and sets global new_due_date, which can be 'NULL'.
			*/

			global $ord_id, $ord_cam, $ord_entered_time, $ord_payment_time, $ord_payment_received,
					$ord_status, $ord_rush, $ord_prod_id, $new_due_date;

			$new_due_date = '';
			$ord_status = $new_status;
			$ord_payment_received = $new_payment_received;

			if (!CalcDueDate("SetStatus()", $ord_id)) {
				trigger_error("CalcDueDate() failed for StatusSet() which was called by "
					. $calledby . " for order ID " . $ord_id . ". It returned " . $new_due_date);
				$new_due_date = 'NULL';
			} elseif ($new_due_date == '0000-00-00') {
				trigger_error("CalcDueDate() returned zero date for StatusSet() which was "
					. "called by " . $calledby . " for order ID " . $ord_id);
				$new_due_date = 'NULL';
			} else {
				$new_due_date = "'" . $new_due_date . "'";
//				trigger_error("CalcDueDate() was successful for StatusSet() which was called by "
//					. $calledby . " for order ID " . $ord_id . ". It returned " . $new_due_date);
			}
		} // end of due date needs to be calculated
	} // end of no due date

// if requested by parameter, update the orders record
	if ($update) {
		$sqlS = 'UPDATE orders SET '
			.	'ord_due_date = ' . $new_due_date . ', '
			.	'ord_status = "' . $new_status . '", '
			.	'ord_status_next = "' . $new_status_next . '", '
			.	'ord_payment_received = "' . $new_payment_received . '" '
			.	'WHERE ord_id = ' . $ord_id;
		$qryS = mysqli_query($connS, $sqlS);
		if (!$qryS) {
			trigger_error("Function StatusSet(): Failed to update orders record:\r\n"
				. "  Err: " . mysqli_error($connS) . "\r\n  SQL: " . $sqlS . "\r\n  Called by "
				. $calledby . "\r\n");
			$_SESSION['sn_error'] = "Orders record update failed. Status and Due Date may not be valid.";
			mysqli_close($connS);
			return false;
		}
	}

	if ($update && $hold_released) {
		// SendEmail() adds the HoldReleased history record if one is not found.
		$em = SendEmail('Rel', $ord_id, '', '', 'N', "Needed info provided.");
		if ($em != 'Success!') {
			trigger_error('Hold Released email for ' . $ord_number
				. " failed. The reason given was:\r\n  ". $em . "\r\n");
		}
	}

	if ($new_due_date == "NULL") $new_due_date = '';

	mysqli_close($connS);
	return true;

} // end of function StatusSet().

function UserInfo($uid = -1, $calledby="(unknown)")
{
/*
	Fetches user info for when site is accessed via an email link.
	As of 2017-09-14, it is only used for InspectionInfo and InspectionClose.
	If no user is returned, shows Access Denied.
	Message is returned if user exists but account is not active.
*/
	global $browsername, $siteroot, $siteURL;

	$connU = ConnectDB();
	$sql = "SELECT users.*, lu_user_type.* "
		 . "FROM users "
		 . "INNER JOIN lu_user_type ON user_type = lu_value "
		 . "WHERE user_id = " . $uid;
	$qry = mysqli_query($connU, $sql);
	if (!$qry) {
		$err = mysqli_error($connU);
		mysqli_close($connU);
		trigger_error("Function UserInfo() via " . $calledby . " - Query failed: " . $err);
		return "An error occurred when attempting to retrieve your user info. "
			. "Please contact Tech Support if this is a recurring issue.";

	} elseif (mysqli_num_rows($qry) == 0) {
		// user id passed is not valid.
		trigger_error("Function UserInfo() via " . $calledby . ": User_id " . $uid . " does not exist.");
		SessionKill("UserInfo(): No such user.");
		header("location: " . $siteURL . "adiSessionExpired.php?why=unauthorized&caller=function%20UserInfo");

		$txt = date('Y-m-d H:i:s T', time()) . chr(13) . chr(10)
			. 'UserInfo(' . $calledby . ')' . chr(13) . chr(10)
			. 'IP ' . $ip . chr(13) . chr(10);
		if ($browsername > '') $txt .= $browsername;
		else $txt .= $_SERVER['HTTP_USER_AGENT'];
		$txt = urlencode($txt);
		$txt = str_replace("+", "%20", $txt);
		$txt = '<div style="margin-top:10px; margin-left:10px">'
			. '<span style="color:red; font-size:150%; font-weight:bold">'
			. 'Redirect Failed<br></span><br>'
			. 'Please report this error by clicking '
			. '<a href="mailto: support@resaledocpro.com?subject=Redirect%20Failed&body='
			. $txt . '">here</a>.<br><br>'
			. 'If you would like us to contact you with assistance, include your name and phone.<br>'
			. 'Please leave the information in the email in place so that we can diagnose your '
			. 'issue.<br></div>';
		die($txt);

	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);

		if ($user_status != 'A') {
			trigger_error("Function UserInfo() via " . $calledby . ": Account for user " . $uid . " is not active.");
			$txt = "<b>User account is not active.</b><br><br>";
			if ($user_status == "P") $txt .= 'You must <a href="adiLogin.php">reset your password</a> before you may access this page.';
			else $txt .= "Contact your supervisor or Tech Support for assistance.";
			return $txt;
		}
		$_SESSION['sn_user_id'] 		= $user_id;
		$_SESSION['sn_user_name'] 		= $user_name;
		$_SESSION['sn_user_email']		= $user_email;
		$_SESSION['sn_user_type'] 		= $user_type;
		$_SESSION['sn_user_rel']		= $user_relationship;
		$_SESSION['sn_user_status']		= $user_status;
		$_SESSION['sn_user_cam'] 		= $user_cam;
/*
		$_SESSION['sn_can_enter']		= $can_enter;
		$_SESSION['sn_can_submit']		= $can_submit;
		$_SESSION['sn_can_approve']		= $can_approve;
		$_SESSION['sn_can_deliver']		= $can_deliver;
		$_SESSION['sn_can_print']		= $can_print;
		$_SESSION['sn_can_ship']		= $can_ship;
		$_SESSION['sn_can_release']		= $can_release;
		$_SESSION['sn_can_pay']			= $can_pay;
		$_SESSION['sn_can_docs']		= $can_docs;
		$_SESSION['sn_can_cancel']		= $can_cancel;
		$_SESSION['sn_can_edit']		= $can_edit;
*/
		$_SESSION['sn_can_inspect']		= $can_inspect;
//		$_SESSION['sn_client_submit'] 	= "N";

		$txt = '';
		$l1 = strlen($user_first);
		$l2 = strlen($user_middle);
		if ($l1 >= 3 && $l2 < 3) {
			$txt = $user_first;
		} elseif ($l1 < 3 && $l2 >= 3) {
			$txt = $user_middle;
		} else {
			$txt = $user_first . ' ' . $user_middle;
		}
		$txt .= ' ' . $user_last;
		if ($user_gen > '') $txt .= ", " . $user_gen;
		$_SESSION['sn_user_short_name'] = $txt;
		$_SESSION['sn_user_full_name'] 	= trim($user_sal . ' ' . $txt);
		$_SESSION['sn_user_nickname']	= $user_nickname;
		$_SESSION['sn_user_company']	= $user_company;
		$_SESSION['sn_user_address']	= $user_address;
		$_SESSION['sn_user_city']		= $user_city;

		// "2" items were added for orders pages.
		$_SESSION['sn_user_state']		= $user_state;
		$_SESSION['sn_user_zip']		= $user_zip;
		$_SESSION['sn_user_state2']		= $user_state;
		$_SESSION['sn_user_zip2']		= $user_zip;

		mysqli_free_result($qry);
		mysqli_close($connU);
		return "";
	}
}