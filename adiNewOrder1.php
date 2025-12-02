<?php
include_once("adiInclude.php");
SessionSet(false, "adiNewOrder1");

/*
	Allows search for home or verification of update. If entering a new order (versus
	  an update), all fields are cleared and restored to defaults.  If an update, data
	  is taken from the original order and re-loaded.  Updates have numerous test to
	  validate that home and report IDs are still current.

	2024-08-08 - Replaced all ADI emails with new ones.
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("NewOrder1: Restricted access.");
if ($_SESSION['sn_order'] != -1) 		die("You have reached NewOrder1 in error.  Please contact Tech Support.");

// Navigation
PagePut("adiNewOrder1.php");

// Get session vars.
$ut 	= $_SESSION['sn_user_type'];
$un		= $_SESSION['sn_user_id'];
$uState	= $_SESSION['sn_user_state2'];

// This allows us or Client to complete an unfinished order for a customer.
if (isset($_SESSION['sn_new_order_user']) && $_SESSION['sn_new_order_user'] > 0) {
	$user = $_SESSION['sn_new_order_user'];
} else {
	$user = $un;
}

$home_ca	= '';
$home_cam	= '';
$schType	= '';
$msg 		= '';
$lnk 		= '';
$err		= '';
$where		= '';
$recs 		= 0;
$ca_relationship= '';
$ca_master_name = '';
$matches 		= array();
$mgmt_company	= '';
$mgmt_addr 		= '';
$mgmt_city		= '';
$mgmt_state		= '';
$mgmt_zip		= '';
$mgmt_phone		= '';
$mgmt_email		= '';
$mgmt_URL		= '';
$home_ca		= '';
$ord_entered_by = $_SESSION['sn_user_id'];
$ord_update_for = '';
$schHouse		= '';
$schStreet		= '';
$schUnit		= '';
$oldOrder		= '';
$noupdate 		= false;
$holiday_msg 	= '';

$_SESSION['sn_new_order'] = "Y";
$_SESSION['sn_order'] = -1;

// Set maximum number to return for multiple matches.
$max_multiples = 26;

$schCAM = $_SESSION['sn_user_cam'];
$via = $_SESSION['sn_via'];
if ($via > 0) $schCAM = $via;

$updateHide = NullPost('updateHide', 'Y');

$schCA = NullPost('schCA', 0);
$schState = NullPost('schState', '??');
$ord_rqstr_rel = NullPost('ord_rqstr_rel', '(Select)');

// $err shows message as html, then returns to Main Menu.
// $msg shows message as dialog, and stays on this page.

$conn = ConnectDB();

if ($schCAM > 0) {
	$sql = "SELECT cam_id, cam_name, cam_state, cam_states_serviced "
		.	"FROM cam WHERE cam_id = " . $schCAM;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed when retrieving client specs: " . mysqli_error($conn)
			. "  SQL: " . $sql);
		$err = "Failed when retrieving client specs. If the problem persists, please contact Tech Support.";
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
	}
} else {
	$cam_name = '';
	$cam_state = '';
	$cam_states_serviced = '';
}

// Load states array.
if ($schCAM > 0) {
	// Limit to that clent's states.
	if ($cam_states_serviced > '') {
		$a = explode(",", $cam_states_serviced);
		foreach($a as $s) {
			$aryStates[] = trim($s);
		}
	}
} else {
	$aryStates = LoadStatesArray();
}

if (!isset($_POST['action'])) {
	// This is initial load of page. See if there is a pending order.
	$action		= '';
	$origHouse	= '';
	$origStreet	= '';
	$origUnit	= '';
	$selectedHome = -1;
	
	// Attempt to load data from temp record.  If not found, this is a new order.
	$sql = "SELECT orders_temp.*, cam_id, cam_code "
		.	"FROM orders_temp LEFT JOIN cam ON ord_cam = cam_id "
		.	"WHERE ord_entered_by = " . $user;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed when looking for previous uncompleted order: "
			. mysqli_error($conn) . '  SQL: ' . $sql);
		$err = "We are not able to accept an order at this time. If the problem persists, please "
			 . "contact Tech Support.";

	} elseif (mysqli_num_rows($qry) > 0) {
		// There is an earlier incomplete order. Note that, by returning to this page,
		//	all fields except home are cleared and must be re-selected on later pages.
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);

		$schCA				= -1;
		$selectedHome 		= -1;
		if ($ord_update_for > '') {
			$oldOrder 		= $ord_update_for;
		} else {
			$schHouse 		= $ord_home_house;
			$schStreet 		= $ord_home_street;
			$schUnit 		= $ord_home_unit;
			if ($ord_home_state > '') 	$schState = $ord_home_state;
			elseif ($cam_state > '')	$schState = $cam_state;
			else 						$schState = '??';
			$ord_home_house = '';
			$ord_home_street = '';
			$ord_home_unit = '';
			$ord_home_state = '??';
		}

		// Remove any previous manual lender form.
		RemoveManualLenderForm($conn, $cam_code, $ord_ca, $user);

		// Delete the record and start over.
		$sql = "DELETE FROM orders_temp WHERE ord_entered_by = " . $user;
		$qry = mysqli_query($conn, $sql);

		// Delete any HUD record.
		$sql = "DELETE FROM lender_hud_data "
			.	"WHERE HUD_ord = -1 AND HUD_entered_by = " . $user;
		$qry = mysqli_query($conn, $sql);

	} else {
		// There is no pending order record.
		mysqli_free_result($qry);
		$schCA				= -1;
		$schHouse 			= "";
		$schStreet 			= "";
		$schUnit 			= "";
		if ($cam_state > '') 	$schState = $cam_state;
		else $schState 		= "??";
		$selectedHome 		= -1;
		$oldOrder 			= "";
	}

} else {	// Reload of page.

	$action 			= NullPost('action');
	$schCA				= NullPost('schCA');
	$schHouse 			= NullPost('schHouse');
	$schStreet 			= NullPost('schStreet');
	$schUnit 			= NullPost('schUnit');
	$schState 			= NullPost('schState');
	$selectedHome 		= NullPost('selectedHome');
	$oldOrder 			= NullPost('oldOrder');
	$origHouse			= NullPost('origHouse');
	$origStreet			= NullPost('origStreet');
	$origUnit			= NullPost('origUnit');

// PREP INPUT DATA
// To prevent SQL injections.
	$schHouse = 	trim(mysqli_real_escape_string($conn, $schHouse));
	$schStreet = 	trim(mysqli_real_escape_string($conn, $schStreet));
	$schUnit = 		trim(mysqli_real_escape_string($conn, $schUnit));
	if (strlen($schState) == 0) $schState = "??";
	$oldOrder = 	trim(strtoupper(mysqli_real_escape_string($conn, $oldOrder)));
	$oldOrder = 	str_replace("-", "_", $oldOrder);

	if (strlen($schHouse) > 0) {
		// Remove double spaces, commas, #, and periods.
		$schHouse = strtoupper($schHouse);
		$schHouse = str_replace(",", "", $schHouse);
		$schHouse = str_ireplace("unit", "", $schHouse);
		$schHouse = str_ireplace("apt", "", $schHouse);
		$schHouse = str_ireplace(".", "", $schHouse);
		$schHouse = str_ireplace("#", "", $schHouse);
		while (stripos($schHouse, "  ") !== false) {
			$schHouse = str_replace("  ", " ", $schHouse);
		}
		$schHouse = trim($schHouse);
	}
	if (strlen($schStreet) > 0) {
		// Remove any trailing period and all commas from street.
		// (Embedded periods may be for "St. John", etc.)
		$schStreet = str_replace(",", " ", $schStreet);
		while (stripos($schStreet, "  ") !== false) {
			$schStreet = str_replace("  ", " ", $schStreet);
		}
		$schStreet = trim($schStreet);
		$schStreet = trim($schStreet, ".");
	}

	if (strlen($schUnit) > 0) {
		// Remove any invalid strings and characters.
		$schUnit = strtoupper($schUnit);
		$schUnit = str_replace(",", " ", $schUnit);
		$schUnit = str_ireplace("unit", "", $schUnit);
		$schUnit = str_ireplace("apt", "", $schUnit);
		$schUnit = str_ireplace(".", "", $schUnit);
		$schUnit = str_ireplace("#", "", $schUnit);
		while (stripos($schUnit, "  ") !== false) {
			$schUnit = str_replace("  ", " ", $schUnit);
		}
		$schUnit = trim($schUnit);
	}

// remove invalid characters
	$t = array('schHouse', 'schStreet', 'schUnit');
	foreach ($t as $fld) {
		if (strlen(${$fld}) > 0) {
			$a = str_split(${$fld});
			$b = array();
			foreach($a as $c) {
				$b[] = $c;
			}
			foreach($b as $i => $c) {
				$v = ord($c);
				if ($fld == "schStreet" && $v == 46) {
					// embedded periods are OK in street
				} elseif ($v == 32 || $v == 45 || ($v >= 48 && $v <= 57)
				 || ($v >= 65 && $v <= 90) || ($v >= 97 && $v <= 122)) {
					// space, dash, numbers and letters are OK
				} else {
					$b[$i] = '';
				}
			}
			${$fld} = '';
			foreach($b as $i => $c) {
				${$fld} .= $c;
			}
			${$fld} = trim(${$fld});
			${$fld} = trim(${$fld}, ".");
			${$fld} = trim(${$fld});
		} // end of > ''
	} // end of fields foreach

} // end of data from $POST

// See if update was requested by link.
if (isset($_GET['oldOrder']) && strlen($_GET['oldOrder']) > 5) {
	$oldOrder = $_GET['oldOrder'];
	$action = 'update';
}

// If this is an Update, check for and load info from previous order.
// Javascript verifies it is at least 6 digits.

if ($err == '' && $action == "update") {
	if (strlen($oldOrder) == 0) {
		$action = '';

 	} else {
 		$oldOrder = str_replace("-", "_", $oldOrder);
		// First, does an order with that number exist?
		$sql = "SELECT orders.*, cam.cam_active, products.*, home_active "
			 . "FROM orders "
			 . "INNER JOIN cam ON ord_cam = cam_id "
			 . "LEFT JOIN homes on ord_home = home_id "
			 . "LEFT JOIN products ON orders.ord_prod_id = products.prod_id "
			 . "AND orders.ord_report_type = products.prod_type "	// prod_id may not be there
			 . 'WHERE NOT products.prod_avail_to = "No One"';
			 
		if (is_numeric(substr($oldOrder, 0, 1))) {
			$oldOrder = intval($oldOrder);
		}
		if (is_numeric($oldOrder)) {
			$sql .= ' AND ord_id = ' . $oldOrder;
		} else {
			$sql .= ' AND ord_number = "' . $oldOrder . '"';
		}	
//die($sql);
		$qry = mysqli_query($conn, $sql);

		if (!$qry) {
			trigger_error("Failed when retrieving info for update order:\r\n  Err: "
				. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
			$err = "Unable to retrieve old order info.  If the problem persists, "
				.	"please contact Tech Support.";

		} elseif (mysqli_num_rows($qry) == 0) {
			$msg = "We could not find a previous order with that number.  Please check "
				. "the previous order's number and try again, or start a new order.\\n";
			mysqli_free_result($qry);
			$oldOrder = '';

		} elseif (mysqli_num_rows($qry) > 1) {
			$msg = mysqli_num_rows($qry) . " found. Please enter the entire order number "
				. "and try again, or start a new order.\\n";
			mysqli_free_result($qry);
			$oldOrder = '';

		} else {
			// A single previous order DOES exist.
			$row = mysqli_fetch_assoc($qry);
			extract($row);	// This overwrites all of the fields in orders_temp record.
			mysqli_free_result($qry);
			$selectedHome = $ord_home;
			$orig_ord_id = $ord_id;
			$ord_entered_by = $_SESSION['sn_user_id'];

			// Perform update tests.
			if ($cam_active == 'N') {
				$err = "ResaleDocPro is no longer processing orders for " . $cam_name
					 . ".  Please contact them directly:<br><br>"
					 . "&nbsp;&nbsp;" . $cam_name . "<br>"
					 . "&nbsp;&nbsp;Phone: " . $cam_primary_phone . "<br>";
				$oldOrder = '';
				
			} elseif (strlen($prod_id) == 0) {
				$err = "The report style from the origial order is no longer available."
					. "<br><br>Please contact Tech Support at (877) 278-5188 and "
					. "provide them with the original order's number.";
				$oldOrder = '';

			} elseif ($prod_update_offer == "N") {
				$msg = "Sorry, but updates are not offered for this report.  Please enter an "
					 . "order for a new report.\\n";
				$oldOrder = '';
				$noupdate = true;

			} elseif ($ord_payment_method == "(No Charge)") {
				$msg = "No Charge orders may not be updated.  Please request a new report.\\n";
				$oldOrder = '';
				$noupdate = true;

			} elseif ($ord_status == "Cancelled") {
				$msg = "You cannot update an order that was cancelled.  "
					. "You must request a new report.\\n";
				$oldOrder = '';
				$noupdate = true;

			} elseif ($ord_status == "Refund Due") {
				trigger_error("Update order attempted for " . $oldOrder . ", which has status of 'Refund Due'");
				$err = "This Update requires personal attention.  Please contact Tech Support at "
					. "(877) 278-5188 and give them the original order's number.";

			} elseif ($ord_update_for > '') {
				// Check for update of update.
				$msg = "Updates cannot be updated, and the order you entered is an update.\\n";
				$oldOrder = '';
				if ($ord_cam == 6 || $ord_cam == 492) {
					// These 2 allow multiple updates.
					$msg .= "Please enter the original order's number.\\n";
				} else {
					$msg .= "You must request a new report.\\n";
					$noupdate = true;
				}

			// CWD Group allows multiple updates
			} elseif ($ord_update_by > '' && $ord_cam != 6) {
				$msg = "An original order can only be updated once, and an update for this one has "
					 . "already been ordered.  You must request a new report.\\n";
				$oldOrder = '';
				$noupdate = true;

			} elseif ($ord_status != "Delivered" && $ord_status != "Refund Due") {
				$err = "The original order is being processed now.  There is no reason to order an "
					. "update at this time.";

			} else {
				// Get the first delivery date.
				$sql= 'SELECT MIN(hist_time) AS first_delivery '
					. 'FROM orders_history '
					. 'WHERE hist_ord_id = ' . $ord_id
					. ' AND (hist_action = "Delivered" OR hist_action = "Emailed"'
					. ' OR hist_action = "Shipped" OR hist_action = "Picked Up") '
					. 'ORDER BY hist_time ASC';
				$qry = mysqli_query($conn, $sql);

				if (!$qry) {
					trigger_error("Failed to retrieve first delivery date of original order:\r\n"
						 . "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
					$err = "Unable to retrieve first delivery of original order. "
						 . "Please contact Tech Support at (877) 278-5188 for assistance.";

				} elseif (mysqli_num_rows($qry) == 0) {
					$err = "Could not locate a delivery record for the original order.<br>"
						. "Please contact Tech Support at (877) 278-5188 for assistance.";
					mysqli_free_result($qry);

				} else {
					$row = mysqli_fetch_row($qry);
					$delTime = $row[0];
					mysqli_free_result($qry);

					if (!GoodDate($delTime)) {
						$err = "Invalid first delivery date for the original order.<br><br>"
							. "Please contact Tech Support at (877) 278-5188 for assistance.";
					} else {
						// CWD does not allow updates after 180 days.
						
						$time1 = strtotime(date('Y-m-d', strtotime($delTime)) . " +1 day");
						$time2 = strtotime(date('Y-m-d', time()));
						$time1 = $time2 - $time1;
						$time1 = $time1 / 60 / 60 / 24;		// convert to days

						if ($time1 > 180) {
							$noupdate = true;
							$oldOrder = '';
							$msg = "Sorry, but this order is too old to update. Please enter "
								. "a new order.";
						} elseif ($time1 > $prod_update_days) {
							$msg = "Sorry, but updates for this report must be ordered within "
								. $prod_update_days . " days after the original delivery, and that "
								. "time has passed.  You must request a new report.";
							$oldOrder = '';
							$noupdate = true;
						} // end of days test
					} // end of good delivery time query
				} // end of else query for delivery time.
			} // end of update tests.

			if ($err > '') {
				$action = '';
			} elseif ($msg > '') {
				$action = '';
				if ($noupdate) {
					$schHouse = $ord_home_house;
					$schStreet = $ord_home_street;
					$schUnit = $ord_home_unit;
					$schState = $ord_home_state;
				}

			} else {
				// If original home is no longer active, try to find an active one.
				if ($home_active == 'N') {	// value was retrieved above
					$sql = 'SELECT home_id FROM homes '
						. 'WHERE  home_ca = ' . $ord_ca
						. ' AND home_active = "Y"'
						. ' AND NOT home_id = ' . $ord_home
						. ' AND home_house = "' . $ord_home_house . '"'
						. ' AND home_street = "' . $ord_home_street . '"'
						. ' AND home_city = "' . $ord_home_city . '"'
						. ' AND home_state = "' . $ord_home_state . '"';
					if (strlen($ord_home_unit) > 0) {
						$sql .= ' AND home_unit = "' . $ord_home_unit . '"';
					}
					$qry = mysqli_query($conn, $sql);
					if (!$qry) {
						trigger_error("Error when retrieving home info for new "
							. "update order:\r\n  Err: "
							. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
						$err = "Sorry, but an error has occurred.  Please contact "
							. "Tech Support at (877) 278-5188.";

					} elseif (mysqli_num_rows($qry) == 0) {
						trigger_error("No active home for Update of order "
							. $ord_number . ". Home ID was " . $ord_home . "\r\n  "
							. $ord_home_house . " " . $ord_home_street . " "
							. $ord_home_unit . "\r\n  " . $ord_home_city . ", "
							. $ord_home_state . " " . $ord_home_zip . "\r\n");
						$err = "Sorry, but the home in the original order is no "
							. "longer active in our system. It may be that its address "
							. "has been updated since the earlier order or that some "
							. "other change has occurred.<br>"
							. "Please contact Tech Support at (877) 278-5188 for help.";
						mysqli_free_result($qry);

					} else {
						$row = mysqli_fetch_row($qry);
						$selectedHome = $row[0];
						$ord_home_id = $row[0];
						mysqli_free_result($qry);
						// home data will be updated below based upon new ID.
					} // end of home found by address
				} // end of original order's home not active.
			} // end of no errors and no messages
		} // end of else the original order was found.
	} // end of oldOrder > ''.
} // end of action = update

if ($err == '' && $msg == ''
&& ($action == 'selected' || $action == 'update') ) {

	// If known, load ord_rqstr_ fields.
	if (isset($_SESSION['sn_new_order_user']) && $_SESSION['sn_new_order_user'] > 0) $rqstr = $user;
	elseif ($ut == "Public User") $rqstr = $un;
	elseif ($action == 'update') $rqstr = $ord_rqstr_id;
	else $rqstr = -1;

	if ($rqstr > 0) {
		$sql = 'SELECT * FROM users WHERE user_id = ' . $rqstr;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			// silent to user, leave any rqstr info as-is.
			trigger_error("Failed when retrieving reqstr info:\r\n  Err: "
				. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
			$ord_rqstr_id 	= -1;
			$ord_rqstr_rel 	= '(Select)';

		} elseif (mysqli_num_rows($qry) == 0) {
			mysqli_free_result($qry);
			trigger_error("No requestor data for user ID " . $rqstr);
			$err = "No info found for critical part of this order. "
				. "Please advise Tech Support at (877) 278-5188.";

		} else {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
			$ord_rqstr_id = $rqstr;
			$ord_rqstr_name = $user_first . ' ' . $user_last;
			$ord_rqstr_company = $user_company;
			$ord_rqstr_addr = $user_address;
			$ord_rqstr_csz	= ''
				. $user_city . ", "
				. $user_state . " "
				. $user_zip;
			$ord_rqstr_phone	= $user_phone_pri;
			$ord_rqstr_email	= $user_email;
			$ord_rqstr_rel		= $user_relationship;
			mysqli_free_result($qry);
		} // end of good query for requestor

	} else {
		$ord_rqstr_id 	= -1;
		$ord_rqstr_rel 	= '(Select)';
	}
	
	if ($action == "update") {
		// Don't update the other requestor info.
		// If order was for HUD form, add new HUD record with that data.
		if ($ord_lender_id == 114 || $ord_lender_id == 115) {
			$sql = 'SELECT * FROM lender_hud_data '
				.	'WHERE HUD_ord = ' . $orig_ord_id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				// data will have to be re-entered
				trigger_error("Failed when retrieving HUD info for update order:\r\n  Err: "
					. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
			} elseif (mysqli_num_rows($qry) == 1) {
				$row = mysqli_fetch_assoc($qry);
				extract($row);
				mysqli_free_result($qry);
				$HUD_id = '';
				$HUD_ord = -1;
				$HUD_entered_by = $ord_entered_by;
				$sql = 'REPLACE INTO lender_hud_data SELECT '
					. '"' . $HUD_id . '", '
					. '"' . $HUD_ord . '", '
					. '"' . $HUD_entered_by . '", '
					. '"' . $HUD_Section3 . '", '
					. '"' . $HUD_Section4 . '", '
					. '"' . $HUD_FHA_Case . '", '
					. '"' . $HUD_Review . '", '
					. '"' . $HUD_Approval . '", '
					. '"' . $lender_FAHC . '", '
					. '"' . $submitter_name . '", '
					. '"' . $submitter_company . '", '
					. '"' . $submitter_addr . '", '
					. '"' . $submitter_city . '", '
					. '"' . $submitter_state . '", '
					. '"' . $submitter_zip . '", '
					. '"' . $submitter_phone . '", '
					. '"' . $submitter_fax . '", '
					. '"' . $submitter_tax_ID . '", '
					. '"' . $submitter_FHA_ID . '"';
				$qry = mysqli_query($conn, $sql);
			} else {
				trigger_error("More than 1 old HUD record for update:"
					. "\r\n  SQL: " . $sql . "\r\n");
				mysqli_free_result($qry);
			}
		} // end of HUD form
	} else {
		// new order, not update
		// Initialize requestor fields.
		$ord_rqstr_name 	= '';
		$ord_rqstr_company 	= '';
		$ord_rqstr_addr 	= '';
		$ord_rqstr_csz		= '';
		$ord_rqstr_phone	= '';
		$ord_rqstr_email	= '';
	} // end of no reqestor & not update.

	// Get the Home, CA, & CAM Info.
	$sql = "SELECT homes.*, "
		. "cam.cam_name, cam.cam_id, cam.cam_primary_name, cam.cam_primary_phone, "
		. "cam.cam_primary_email, cam.cam_orders_end, cam.cam_print_who, cam.cam_active, "
		. "ca1.ca_id, ca_active, ca_name, ca_date_active, ca_date_inactive, "
		. "ca_relationship, ca1.ca_master_name, ca_master_mgmt_firm, "
		. "attorneys.*, management_firms.* "
		. "FROM homes "
		. "LEFT JOIN cam ON homes.home_cam = cam.cam_id "
		. "LEFT JOIN ca1 ON homes.home_ca = ca1.ca_id "
		. "LEFT JOIN attorneys ON ca_collections = atty_id "
		. "LEFT JOIN management_firms ON ca_new_management = mgmt_id "
		. "WHERE home_id = " . $selectedHome;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Query for selected home failed:\n  " . mysqli_error($conn)
			. "\n  SQL: " . $sql . "\n");
		$err = "Unable to retrieve the information for the selected home.  If the problem "
			 . "persists, contact Tech Support.";

	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		$ca_name = HTMLPrep(ReadPrep($ca_name));
		$cam_name = HTMLPrep(ReadPrep($cam_name));
		$mgmt_company = HTMLPrep(ReadPrep($mgmt_company));
		$home_owner_name = trim($home_owner_first . ' ' . $home_owner_last);

		mysqli_free_result($qry);

		// Verify retrieved data.
		if (strtoupper($cam_active) == 'N'
		|| ( GoodDate($cam_orders_end) && time() > strtotime($cam_orders_end) )	) {
			// cam is no longer active
			$err = "ResaleDocPro is no longer processing orders for " . $cam_name
				 . ".  Please contact them directly:<br><br>"
				 . "&nbsp;&nbsp;" . $cam_name . "<br>"
				 . "&nbsp;&nbsp;Phone: " . $cam_primary_phone . "<br>";

		} elseif ($ca_active == 'N' &&
				( !GoodDate($ca_date_active) || strtotime($ca_date_active) > time()) ) {
			// assn not yet active.
			$err = "We are not yet accepting orders for this association.  "
				.	"For more information, please contact:<br><br>"
					 . "&emsp;" . $cam_name . "<br>"
					 . "&emsp;" . $cam_primary_name . "<br>"
					 . "&emsp;" . "Phone: " . $cam_primary_phone . "<br>"
					 . "&emsp;" . "Email: " . $cam_primary_email;

		} elseif (strtoupper($ca_active) == "N" ||
			( GoodDate($ca_date_inactive) && time() > strtotime($ca_date_inactive)) ) {
			// assn no longer active.
			$err = $cam_name . " is no longer managing this home's association.<br><br>";
			if ($mgmt_company > '') {
				$err .= "Please contact the new management firm:<br>"
					  . "&emsp;" . $mgmt_company . "<br>";
				if (strlen($mgmt_phone) > 0) {
					$err .= "&emsp;Phone: " . $mgmt_phone . "<br>";
				}
				if (strlen($mgmt_email) > 0) {
					$err .= "&emsp;Email: " . $mgmt_email;
				}
			}

		// SPECIAL FOR CWD GROUP, WASHINGTON SQUARE
		} elseif ($home_ca == 1198) {
			$err = "Reports for units in this association are not available here.  Please "
				.	"contact:<br><br>&nbsp;&nbsp;Sergey A. Petrov, PCAM<br>"
				.	"&nbsp;&nbsp;Yalnes, Inc.<br>"
				.	"&nbsp;&nbsp;(206) 708-7777<br>"
				.	'&nbsp;&nbsp;<a href="mailto: sergey@yalnes.com">sergey@yalnes.com</a><br>';

		} elseif ($home_active == "N") {
			trigger_error("Selected home no longer active. Home ID was " . $selectedHome);
			$err = "The home for this order is no longer active in our system, "
				. "so we cannot proceed.";
			if (stripos($home_house, "lot") !== false) {
				$err .= "<br><br>It may be that a street address has been assigned to this lot. You "
					. "should contact management for assistance:<br>"
					 . "&emsp;" . $cam_name . "<br>"
					 . "&emsp;" . $cam_primary_name . "<br>"
					 . "&emsp;" . "Phone: " . $cam_primary_phone . "<br>"
					 . "&emsp;" . "Email: " . $cam_primary_email;
			} else {
				$err .= "<br><br>Please contact Tech Support for assistance.";
			}
		} else {
			// Home, assn & client have passed all tests.
			// Delete any existing record.
			$sql = 'DELETE FROM orders_temp WHERE ord_entered_by = ' . $user;
			$qry = mysqli_query($conn, $sql);

			// If not update, delete any HUD record.
			if (strlen($ord_update_for) == 0) {
				$sql = "DELETE FROM lender_hud_data "
					.	"WHERE HUD_ord = -1 AND HUD_entered_by = " . $user;
				$qry = mysqli_query($conn, $sql);
			}

			// Add new record to orders_temp. Fields not below will be defaulted.
			// Fields for updates are updated below.
			if ($ut == "Public User") 		$ord_origin = "SPO";
			elseif ($ut == "System Admin") 	$ord_origin = "RDP";
			else 							$ord_origin = "FPO";

			$sql = "INSERT INTO orders_temp ( "
				. "ord_cam, ord_ca, ord_home, ord_home_acct, ord_home_owner, "
				. "ord_home_house, ord_home_street, ord_home_unit, ord_home_city, "
				. "ord_home_state, ord_home_zip, ord_home_county, ord_home_phase, "
				. "ord_home_blocked, ord_home_declarant, ord_entered_by, ord_origin, "
				. "ord_rqstr_id, ord_rqstr_name, ord_rqstr_company, "
				. "ord_rqstr_addr, ord_rqstr_csz, ord_rqstr_phone, "
				. "ord_rqstr_email, ord_rqstr_rel, ord_print_by ) "
				. "VALUES ( "
				. $home_cam . ", " . $home_ca . ", " . $home_id . ", "
				. '"' . $home_acct . '", '
				. '"' . $home_owner_name . '", '
				. '"' . $home_house . '", '
				. '"' . $home_street . '", '
				. '"' . $home_unit . '", '
				. '"' . $home_city . '", '
				. '"' . $home_state . '", '
				. '"' . $home_zip . '", '
				. '"' . $home_county . '", '
				. '"' . $home_phase . '", '
				. '"' . $home_blocked . '", '
				. '"' . $home_declarant . '", '
				. $user . ', "' . $ord_origin . '", ' . $rqstr . ', '
				. '"' . $ord_rqstr_name . '", '
				. '"' . $ord_rqstr_company . '", '
				. '"' . $ord_rqstr_addr . '", '
				. '"' . $ord_rqstr_csz . '", '
				. '"' . $ord_rqstr_phone . '", '
				. '"' . $ord_rqstr_email . '", '
				. '"' . $ord_rqstr_rel . '", '
				. '"' . $cam_print_who . '" ) ';

			$qry = mysqli_query($conn, $sql);

			if (!$qry) {
				trigger_error("Failed when adding record for new order to orders_temp:\r\n  Err: "
					. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
				$err = "We are unable to begin a new order at this time. If the problem "
					 . "persists, please contact Tech Support.";

			} elseif ($action == 'selected') {
				$lnk = "adiNewOrder2.php";

				// check for end-of-year holidays
				$mon = date('n', time());
				$d = date('j', time());
				if ($mon == 12 && $d > 13) {
					$y = date('Y', time());
					// Note: CalcDueDate() only works with an orders record.
					$sql = 'SELECT * FROM cam_holidays WHERE holiday_cam = ' . $home_cam
						.	" AND holiday_last > NOW() AND holiday_last < '" . ($y+1) . "-01-05' "
						.	"ORDER BY holiday_first";
					$qry = mysqli_query($conn, $sql);
					if (!$qry) {
						trigger_error("Query for holidays failed:\r\n  Err: " . mysqli_error($conn)
							. "\r\n  SQL: " . $sql . "\r\n");
					} else {
						$recs = mysqli_num_rows($qry);
						if ($recs > 0) {
							$holiday_msg = "PLEASE NOTE!\\n" . $cam_name . " will be closed";
							if ($recs > 1) $holiday_msg .= ":\\n";
							else $holiday_msg .= " ";
							while($row = mysqli_fetch_assoc($qry)) {
								extract($row);
								if ($recs == 1) {
									$holiday_msg .= "for " . $holiday_text . " from "
									. date('M j, Y', strtotime($holiday_first)) . " through "
									. date('M j, Y', strtotime($holiday_last)) . ".\\n";
								} else {
									$holiday_msg .= '   ' . date('M j, Y', strtotime($holiday_first)) . " through "
									. date('M j, Y', strtotime($holiday_last)) . ' for ' . $holiday_text . "\\n";
								}
							} // end of while
							$holiday_msg .= "No orders will be processed during those days and those days will "
								. "not count toward the normal delivery days.\\n"
								. "Be sure to check the 'Expected Delivery Date' on your order "
								. "to be sure it will arrive in time for your needs.";
						} // end of records returned
						mysqli_free_result($qry);
					} // end of good query
				} // end of month = 12 & day > 13
			} // End of good insert of new orders_temp record.
		} // End of tests on cam & ca
	} // End of good query for home.
} // End of no errors, no msg, and selected or update.

if ($err == '' && $msg == '' && $action == 'update') {
	// test for blocked home/report.
	if ($home_blocked == 'Y' && $prod_blocked_allow == 'N' && $ut == 'Public User') {
		$err = "Orders for " . $ord_report_type . " reports for the home you have "
			. "selected must be entered by management. Please contact:"
			. '<p style="margin-left:10px;margin-top:5px">'
			. $cam_primary_name . "<br>"
			. $cam_name . "<br>"
			. $cam_primary_phone . "<br>"
			. $cam_primary_email . "</p>";
	} else {
		// update orders_temp using data in original order.
		if ($ord_payment_method == 'At Closing') {
			$ord_payment_received = 'E';
			$ord_status = 'New';
			$ord_status_next = '';
		} else {
			$ord_payment_received = 'N';
			$ord_status = 'Payment';
			$ord_status_next = 'New';
		}
		if (!GoodDate($ord_closing_date) || strtotime($ord_closing_date) < time()) {
			$close_on = "NULL";
		} else {
			$close_on = "'" . date('Y-m-d', strtotime($ord_closing_date)) . "'";
		}
		
		// Special for CWD to change updates for old-style WA disclosures to the new RCW form.
		if ($ord_home_state == "WA" && $ord_report_type == "Disclosure" 
			&& $ord_report_form == "DISCLOSURE") {
			$ord_report_form == "RCW_64";
			trigger_error("Form update for old WA Disclosure Update");
		}
		$sql = "UPDATE orders_temp SET "
			. 'ord_prod_id = '				. $ord_prod_id . ', '
			. 'ord_report_type = "'			. $ord_report_type . '", '
			. 'ord_report_form = "' 		. $ord_report_form . '", '
			. 'ord_report_pages = '			. $ord_report_pages . ', '
			. 'ord_adden_id = '				. $ord_adden_id . ', '
			. 'ord_lender_id = '			. $ord_lender_id . ', '
			. 'ord_misc_id = '				. $ord_misc_id . ', '
			. 'ord_update_for = "'			. $ord_number . '", '
			. 'ord_transfer = "'			. $ord_transfer . '", '
//			. 'ord_rush = "'				. $ord_rush . '", '
//			. 'ord_print = "'				. $ord_print . '", '
			. 'ord_rush = "N", '
			. 'ord_print = "N", '
			. 'ord_inspect = "N", '
			. 'ord_addl_emails = "'			. $ord_addl_emails . '", '
			. 'ord_ship_method = "'			. $ord_ship_method . '", '
			. 'ord_3rd_party_ship = "'		. $ord_3rd_party_ship . '", '
			. 'ord_ship_name = "'			. $ord_ship_name . '", '
			. 'ord_ship_company = "'		. $ord_ship_company . '", '
			. 'ord_ship_extra = "'			. $ord_ship_extra . '", '
			. 'ord_ship_addr = "'			. $ord_ship_addr . '", '
			. 'ord_ship_city = "'			. $ord_ship_city . '", '
			. 'ord_ship_state = "'			. $ord_ship_state . '", '
			. 'ord_ship_zip = "'			. $ord_ship_zip . '", '
			. 'ord_ship_country = "'		. $ord_ship_country . '", '
			. 'ord_ship_phone = "'			. $ord_ship_phone . '", '
			. 'ord_ship_email = "'			. $ord_ship_email . '", '
			. 'ord_payment_method = "'		. $ord_payment_method . '", '
			. 'ord_payment_received = "'	. $ord_payment_received . '", '
			. 'ord_3rd_party_pmt = "'		. $ord_3rd_party_pmt . '", '
			. 'ord_payor_name = "'			. $ord_payor_name . '", '
			. 'ord_payor_company = "'		. $ord_payor_company . '", '
			. 'ord_payor_phone = "'			. $ord_payor_phone . '", '
			. 'ord_payor_email = "'			. $ord_payor_email . '", '
			. 'ord_fee_updated_order = '	. $ord_fee_balance_due . ', '
			. 'ord_buyer_name = "'			. $ord_buyer_name . '", '
			. 'ord_buyer_addr = "'			. $ord_buyer_addr . '", '
			. 'ord_buyer_csz = "'			. $ord_buyer_csz . '", '
			. 'ord_buyer_phone = "'			. $ord_buyer_phone . '", '
			. 'ord_buyer_email = "'			. $ord_buyer_email . '", '
			. 'ord_escrow_num = "'			. $ord_escrow_num . '", '
			. 'ord_closing_date = '			. $close_on . ', '
			. 'ord_seller_name = "'			. $ord_seller_name . '", '
			. 'ord_closing_info = "'		. $ord_closing_info . '", '
			. 'ord_show_closing_msg = "'	. $ord_show_closing_msg . '", '
			. 'ord_advance_pmts = "'		. $ord_advance_pmts . '", '
			. 'ord_owner_balances = "'		. $ord_owner_balances . '", '
			. 'ord_lender_spcl_data = "'	. $ord_lender_spcl_data . '", '
			. 'ord_proration_text = "'		. $ord_proration_text . '", '
			. 'ord_closing_msg = "'			. $ord_closing_msg . '" '
			. 'WHERE ord_entered_by = ' . $user;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed when updating new temp record with data from "
				. "order being updated:\r\n  Err: "
				. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
			$err = "We are unable to continue with your order at this time.  "
				. "Please try again later.<br><br>"
				. "If the problem persists, contact Tech Support at (877) 278-5188.";
		} else {
			if ($ord_report_type == "Disclosure" && $ord_home_state == "NV") {
				$lnk = "adiCMG_Disclosures.php";
			} else {
				$lnk = "adiNewOrder3.php";
			}
		} // end of successful update of temp record for update order
	} // end of good query for home
} // end of no errors and action = update

if ($err == '' && $msg == '' && $lnk > ''
&& ($action == 'selected' || $action == 'update')) {
	$action = 'goto';

	// If sub, get master info
	$mgmt_company	= '';
	$mgmt_addr 		= '';
	$mgmt_city		= '';
	$mgmt_state		= '';
	$mgmt_zip		= '';
	$mgmt_phone		= '';
	$mgmt_email		= '';
	$mgmt_URL		= '';
	if ($ca_relationship == "S" && $ca_master_mgmt_firm > 0) {
		$sql = "SELECT * FROM management_firms WHERE mgmt_id = " . $ca_master_mgmt_firm;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Query for master management firm failed:\r\n  Err: "
				. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
		} elseif (mysqli_num_rows($qry) == 0) {
			// no matching data
			mysqli_free_result($qry);
		} else {
			$row = mysqli_fetch_assoc($qry);
			$row = ReadPrep($row);
			extract($row);
			mysqli_free_result($qry);
		}
	} // end of is sub assn
} // end of is selected or update

if ($err == '' && (substr($action,0,6) == "search" || ($schCA > 0 && $action == "assn"))) {

/* Search methodology:
	IF ca is selected, list comes from that CA only and includes all active homes.
	OTHERWISE, up to 4 searches are done with changes to the WHERE:
		1. Exact matchs to house & unit, street BEGINNING with what is entered. 
		2. House, street, and unit all BEGINNING with what was entered.
		3. House, street, and unit ANYWHERE in field.
		4. House & unit with both spaces & dashes removed OR with spaces & dashes reversed.
	If schStreet contains "First" or "1st", an OR is used to include both.
*/

	if ($schHouse > '')		$schHouse 	= trim(mysqli_real_escape_string($conn, $schHouse));
	if ($schStreet > '')	$schStreet 	= trim(mysqli_real_escape_string($conn, $schStreet));
	if ($schUnit > '')		$schUnit 	= trim(mysqli_real_escape_string($conn, $schUnit));

	$sql_base = 'SELECT homes.home_id, homes.home_active, homes.home_inactive_date, homes.home_cam, '
				. 'homes.home_ca, TRIM(CONCAT(homes.home_house, " ", homes.home_street)) AS home_addr, '
				. 'homes.home_unit, homes.home_city, homes.home_state, homes.home_zip, '
				. 'cam.cam_name, cam.cam_active, cam.cam_orders_beg, cam.cam_orders_end, cam.cam_phone_main, '
				. 'ca1.ca_name, ca1.ca_active, ca1.ca_date_active, ca1.ca_date_inactive, '
				. 'ca1.ca_master_mgmt_firm, ca1.ca_new_management, ca1.ca_relationship '
				.'FROM homes '
				.'INNER JOIN cam ON home_cam = cam_id '
				.'INNER JOIN ca1 ON home_ca = ca_id ';
	// Build the WHERE
	$where = '';
	if ($action == "assn" && $schCA > 0) {
		$where = addWhere('home_ca = "' . $schCA . '"', $where);
	} else {
		// Use OR for street if it contains "First" or "1st"
		$newstreet = '';
		$tststreet = strtolower($schStreet);
		$tststreet = PCase($tststreet);
		if (substr($tststreet,0,3) == "1st" || stripos($tststreet, " 1st") !== false) 	
			$newstreet = str_ireplace("1st", "First", $tststreet);
		if (substr($tststreet,0,3) == "2nd" || stripos($tststreet, " 2nd") !== false) 	
			$newstreet = str_ireplace("2nd", "Second", $tststreet);
		if (substr($tststreet,0,3) == "3rd" || stripos($tststreet, " 3rd") !== false) 	
			$newstreet = str_ireplace("3rd", "Third", $tststreet);
		if (substr($tststreet,0,3) == "4th" || stripos($tststreet, " 4th") !== false) 	
			$newstreet = str_ireplace("4th", "Fourth", $tststreet);
		if (substr($tststreet,0,3) == "5th" || stripos($tststreet, " 5th") !== false) 	
			$newstreet = str_ireplace("5th", "Fifth", $tststreet);
		if (substr($tststreet,0,3) == "6th" || stripos($tststreet, " 6th") !== false) 	
			$newstreet = str_ireplace("6th", "Sixth", $tststreet);
		if (substr($tststreet,0,3) == "7th" || stripos($tststreet, " 7th") !== false) 	
			$newstreet = str_ireplace("7th", "Seventh", $tststreet);
		if (substr($tststreet,0,3) == "8th" || stripos($tststreet, " 8th") !== false) 	
			$newstreet = str_ireplace("8th", "Eighth", $tststreet);
		if (substr($tststreet,0,3) == "9th" || stripos($tststreet, " 9th") !== false) 	
			$newstreet = str_ireplace("9th", "Ninth", $tststreet);
		if (substr($tststreet,0,4) == "10th" || stripos($tststreet, " 10th") !== false)	
			$newstreet = str_ireplace("10th", "Tenth", $tststreet);

		if (substr($tststreet,0,5) == "First" || stripos($tststreet, " First") !== false) 
			$newstreet = str_ireplace("First", "1st", $tststreet);
		if (substr($tststreet,0,6) == "Second" || stripos($tststreet, " Second") !== false) 
			$newstreet = str_ireplace("Second", "2nd", $tststreet);
		if (substr($tststreet,0,5) == "Third" || stripos($tststreet, " Third") !== false) 
			$newstreet = str_ireplace("Third", "3rd", $tststreet);
		if (substr($tststreet,0,6) == "Fourth" || stripos($tststreet, " Fourth") !== false) 
			$newstreet = str_ireplace("Fourth", "4th", $tststreet);
		if (substr($tststreet,0,5) == "Fifth" || stripos($tststreet, " Fifth") !== false) 
			$newstreet = str_ireplace("Fifth", "5th", $tststreet);
		if (substr($tststreet,0,5) == "Sixth" || stripos($tststreet, " Sixth") !== false) 
			$newstreet = str_ireplace("Sixth", "6th", $tststreet);
		if (substr($tststreet,0,7) == "Seventh" || stripos($tststreet, " Seventh") !== false)
			$newstreet = str_ireplace("Seventh", "7th", $tststreet);
		if (substr($tststreet,0,6) == "Eighth" || stripos($tststreet, " Eighth") !== false) 
			$newstreet = str_ireplace("Eighth", "8th", $tststreet);
		if (substr($tststreet,0,5) == "Ninth" || stripos($tststreet, " Ninth") !== false) 
			$newstreet = str_ireplace("Ninth", "9th", $tststreet);
		if (substr($tststreet,0,5) == "Tenth" || stripos($tststreet, " Tenth") !== false) 
			$newstreet = str_ireplace("Tenth", "10th", $tststreet);

		if ($schHouse > '')	{
			if ($action == 'search') {
				$where = addWhere('home_house LIKE "' . $schHouse . '"',	$where);
			} elseif ($action == 'search2') {
				$where = addWhere('home_house LIKE "' . $schHouse . '%"',	$where);
			} elseif ($action == 'search3' || $action == "search4") {
				$where = addWhere('home_house LIKE "%' . $schHouse . '%"',	$where);
			} elseif ($action == 'search5') {
				$t1 = '';
				$t2 = '';
				$t3 = '';
				$t4 = '';
				$t5 = '';
				// remove spaces
				if (strpos($schHouse, ' ') !== false) {
					$t1 = $schHouse;
					while (strpos($t1, ' ') !== false) {
						$t1 = str_replace(" ", "", $t1);
					}
				}
				// remove dashes
				if (strpos($schHouse, '-') !== false) {
					$t2 = $schHouse;
					while (strpos($t2, '-') !== false) {
						$t2 = str_replace('-', '', $t2);
					}
					if ($t2 == $t1) $t2 = '';
				}
				// spaces to dashes
				if (strpos($schHouse, ' ') !== false) {
					$t3 = $schHouse;
					while (strpos($t3, ' ') !== false) {
						$t3 = str_replace(' ', '-', $t3);
					}
					if ($t3 == $t1 || $t3 == $t2) $t3 = '';
				}
				// dashes to spaces
				if (strpos($schHouse, '-') !== false) {
					$t4 = $schHouse;
					while (strpos($t4, '-') !== false) {
						$t4 = str_replace('-', ' ', $t4);
					}
					if ($t4 == $t1 || $t4 == $t2 || $t4 == $t3) $t4 = '';
				}
				// remove both dashes and spaces
				if (strpos($schHouse, ' ') !== false || strpos($schHouse, '-') !== false) {
					$t5 = $schHouse;
					while (strpos($t5, ' ') !== false) {
						$t5 = str_replace(' ', '', $t5);
					}
					while (strpos($t5, '-') !== false) {
						$t5 = str_replace('-', '', $t5);
					}
					if ($t5 == $t1 || $t5 == $t2 || $t5 == $t3 || $t5 == $t4) $t5 = '';
				}
				$w = '';
				if ($t1 > '') $w = 'home_house LIKE "%' . $t1 . '%"';
				if ($t2 > '') {
					if ($w > '') $w .= ' OR ';
					$w .= 'home_house LIKE "%' . $t2 . '%"';
				}				
				if ($t3 > '') {
					if ($w > '') $w .= ' OR ';
					$w .= 'home_house LIKE "%' . $t3 . '%"';
				}				
				if ($t4 > '') {
					if ($w > '') $w .= ' OR ';
					$w .= 'home_house LIKE "%' . $t4 . '%"';
				}				
				if ($t5 > '') {
					if ($w > '') $w .= ' OR ';
					$w .= 'home_house LIKE "%' . $t5 . '%"';
				}				
				if ($w > '') $where = addWhere("(" . $w . ")", $where);
				else $where = addWhere('home_house LIKE "%' . $schHouse . '%"',	$where);
			} // end of search5
		}
		if ($newstreet > '') {
			if ($action == 'search' || $action == 'search2') {
				// street at very beginning or preceeded by space.
				$where = addWhere('(home_street LIKE "' . $schStreet . '%" '
					. 'OR home_street LIKE "' . $newstreet . ' %" '
					. 'OR home_street LIKE "% ' . $schStreet . '%" '
					. 'OR home_street LIKE "% ' . $newstreet . '%")', $where);
			} else {
				// street anywhere
				$where = addWhere('(home_street LIKE "%' . $schStreet . '%" '
					. 'OR home_street LIKE "%' . $schStreet . '%")', $where);
			}
		} elseif ($schStreet > '') { 
			if ($action == 'search' || $action == 'search2') {
				$where = addWhere('(home_street LIKE "' . $schStreet . '%" '
					. 'OR home_street LIKE "% ' . $schStreet . '%")', $where);
			} else {
				$where = addWhere('home_street LIKE "%' . $schStreet . '%"', $where);
			}
		}
		if ($schUnit > '') {
			if ($action == 'search4') {
				// unit is not added to $where
			} elseif ($action == 'search') {
				$where = addWhere('home_unit LIKE "' . $schUnit . '"',	$where);
			} elseif ($action == 'search2') {
				$where = addWhere('home_unit LIKE "' . $schUnit . '%"',	$where);
			} elseif ($action == 'search3') {
				$where = addWhere('home_unit LIKE "%' . $schUnit . '%"',	$where);
			} elseif ($action == 'search5') {
				$t1 = '';
				$t2 = '';
				$t3 = '';
				$t4 = '';
				$t5 = '';
				// remove spaces
				if (strpos($schUnit, ' ') !== false) {
					$t1 = $schUnit;
					while (strpos($t1, ' ') !== false) {
						$t1 = str_replace(" ", "", $t1);
					}
				}
				// remove dashes
				if (strpos($schUnit, '-') !== false) {
					$t2 = $schUnit;
					while (strpos($t2, '-') !== false) {
						$t2 = str_replace('-', '', $t2);
					}
					if ($t2 == $t1) $t2 = '';
				}
				// spaces to dashes
				if (strpos($schUnit, ' ') !== false) {
					$t3 = $schUnit;
					while (strpos($t3, ' ') !== false) {
						$t3 = str_replace(' ', '-', $t3);
					}
					if ($t3 == $t1 || $t3 == $t2) $t3 = '';
				}
				// dashes to spaces
				if (strpos($schUnit, '-') !== false) {
					$t4 = $schUnit;
					while (strpos($t4, '-') !== false) {
						$t4 = str_replace('-', ' ', $t4);
					}
					if ($t4 == $t1 || $t4 == $t2 || $t4 == $t3) $t4 = '';
				}
				// remove both dashes and spaces
				if (strpos($schUnit, ' ') !== false || strpos($schUnit, '-') !== false) {
					$t5 = $schUnit;
					while (strpos($t5, ' ') !== false) {
						$t5 = str_replace(' ', '', $t5);
					}
					while (strpos($t5, '-') !== false) {
						$t5 = str_replace('-', '', $t5);
					}
					if ($t5 == $t1 || $t5 == $t2 || $t5 == $t3 || $t5 == $t4) $t5 = '';
				}
				$w = '';
				if ($t1 > '') $w = 'home_unit LIKE "%' . $t1 . '%"';
				if ($t2 > '') {
					if ($w > '') $w .= ' OR ';
					$w .= 'home_unit LIKE "%' . $t2 . '%"';
				}				
				if ($t3 > '') {
					if ($w > '') $w .= ' OR ';
					$w .= 'home_unit LIKE "%' . $t3 . '%"';
				}				
				if ($t4 > '') {
					if ($w > '') $w .= ' OR ';
					$w .= 'home_unit LIKE "%' . $t4 . '%"';
				}				
				if ($t5 > '') {
					if ($w > '') $w .= ' OR ';
					$w .= 'home_unit LIKE "%' . $t5 . '%"';
				}				
				if ($w > '') $where = addWhere("(" . $w . ")", $where);
				else $where = addWhere('home_unit LIKE "%' . $schUnit . '%"',	$where);
			} // end of search5
		}
	
		if ($schState > '' && $schState != '??') {
			$where = addWhere('home_state = "' . $schState . '"', $where);
		}
	} // end of action != assn

// trigger_error($action . ": " . $where);

	$sql = $sql_base . $where . ' ORDER BY homes.home_street, homes.home_house, homes.home_unit';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to retrieve list of homes:\r\n  Err: " . mysqli_error($conn) 
			. '\r\n  SQL: ' . $sql . "\r\n");
		$err = "Failed to retrieve list of matching homes.<br>"
			.	"If the error persists, please contact Tech Support.";
	} elseif (mysqli_num_rows($qry) == 0) {
//		trigger_error("Action was " . $action . ". No matches found for:\r\n  " . $where);
		mysqli_free_result($qry);
	} else {
//		trigger_error("Action was " . $action . ". " . mysqli_num_rows($qry) . " matches found for:\r\n  " . $where);
		// Load the matching records into array $matches.
		// Flag for being active or not.
		while($row = mysqli_fetch_assoc($qry)) {
			if (GoodDate($row['cam_orders_end']) && strtotime($row['cam_orders_end']) < time()) {
				$row['cam_active'] = 'N';
			}
			if (GoodDate($row['ca_date_inactive']) && strtotime($row['ca_date_inactive']) < time()) {
				$row['ca_active'] = 'N';
			}
			if (GoodDate($row['home_inactive_date']) && strtotime($row['home_inactive_date']) < time()) {
				$row['home_active'] = 'N';
			}
			$row['flag'] = '';
			$matches[] = $row; // this maintains the query results order
		} // end of read while
	} // end of good query
	
	$MatchingHomes = count($matches);
	$badCAMcount = 0;
	$badCAMs = array();
	$badCAcount = 0;
	$badCAs = array();
	$badHomeCount = 0;
	$badHomes = array();
	
	if ($err == '' && $MatchingHomes > 0) {
		//	Scan array for active cam. If all are marked inactive, message is shown.
		foreach($matches as $id => $a) {
			if ($a['cam_active'] != 'Y') {
				$matches[$id]['flag'] = 'CAM';
				if (GoodDate($a['cam_orders_beg']) && strtotime($a['cam_orders_beg']) > time()) {
					$badCAMs[$a['cam_name']] = array('early', $a['cam_phone_main']);
				} elseif (GoodDate($a['cam_orders_end']) && strtotime($a['cam_orders_end']) < time()) {
					$badCAMs[$a['cam_name']] = array('late', $a['cam_phone_main']);
				} else {
					$badCAMs[$a['cam_name']] = array('ukn', $a['cam_phone_main']);
				}
				$badCAMcount++;
			} // end of tests
		} // end of foreach
		
		if ($badCAMcount == $MatchingHomes) {
			foreach($badCAMs as $name => $a) {
				if ($a[0] == 'early') {
					$err .= "We are not yet accepting orders for " . $name . ".<br>"
						. "For assistance, please contact them at " . $a[1] . '.<br><br>';
				} elseif ($a[0] == 'late') {
					$err .= "ResaleDocPro is no longer processing orders for " . $name . ".<br>"
						. "For assistance, please contact them at ". $a[1] . '.<br><br>';
				} else {
					$err .= "ResaleDocPro is not processing orders for " . $name . ".<br>"
						. "For assistance, please contact them at ". $a[1] . '.<br><br>';
				}
			}
		}
		
		if ($err == '') {
			//	Scan array for active ca. If all are marked inactive, message is shown.
			foreach($matches as $id => $a) {
				if ($a['ca_active'] == 'N' && strlen($a['flag']) == 0) {
					$matches[$id]['flag'] = 'CA';
					if (GoodDate($a['ca_date_active']) && strtotime($a['ca_date_active']) > time()) {
						$badCAs[$a['ca_name']] = array('early', $a['cam_name'], $a['cam_phone_main'],
							$a['ca_new_management'], $a['ca_date_active']);
					} elseif (GoodDate($a['ca_date_inactive']) && strtotime($a['ca_date_inactive']) < time()) {
						$badCAs[$a['ca_name']] = array('late', $a['cam_name'], $a['cam_phone_main'],
							$a['ca_new_management'], $a['ca_date_inactive']);
					} else {
						$badCAs[$a['ca_name']] = array('ukn', $a['cam_name'], $a['cam_phone_main'],
							$a['ca_new_management'], $a['ca_date_inactive']);
					}
					$badCAcount++;
				} // end of tests
			} // end of foreach

			if ($badCAcount == $MatchingHomes) {
				foreach($badCAs as $name => $a) {
					if ($a[0] == 'early') {
						$err .= $a[1] . " is not yet handling orders for " . $name . ".<br>"
							. "For assistance, please contact them at " . $a[2] . '.<br><br>';
					} elseif ($a[0] == 'late') {
						$err .= "As of " . date("M j, Y", strtotime($a[4])) . ', ' . $a[1] 
							. " stopped managing " . $name . "<br><br>";
						if ($a[3] > -1) {
							if ($a[3] < 2) {
								$err .= "The new management is not known.<br>";
							} elseif ($a[3] == 2) {
								$err .= "According to the information available, they "
									. "changed to self-management at that time.<br>";
							} else {
								$sqlM = 'SELECT * FROM management_firms '
									.	'WHERE mgmt_id = ' . $a[3];
								$qryM = mysqli_query($conn, $sqlM);
								if (!$qryM) {
									trigger_error("Failed to retrieve new management firm:\r\n  Err: "
										. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
									$err .= "No further information is available.<br>";
								} elseif (mysqli_num_rows($qryM) == 0) {
									mysqli_free_result($qryM);
									$err .= "No further information is available.<br>";
								} else {
									$rowM = mysqli_fetch_row($qryM);
									$err .= 'The new management firm was shown as:<br>'
										. '&emsp;' . $rowM[1] . '<br>';
									if (strlen($rowM[2]) > 0) $err .= '&emsp;' . $rowM[2] . '<br>';
									if (strlen($rowM[3]) > 0) 
										$err .= '&emsp;' . $rowM[3] . ' ' . $rowM[4] . ' ' . $rowM[5] . '<br>';
									if (strlen($rowM[6]) > 0) $err .= '&emsp;Phone: ' . $rowM[6] . '<br>';
									if (strlen($rowM[8]) > 0) $err .= '&emsp;Email: ' . $rowM[8] . '<br><br>';
									mysqli_free_result($qryM);
								} // end of records returned.
							} // end of new_management id > 1
						} // end of new_management > -1
						// end of ca no longer managed
					} else {
						$err .= $a[1] . " is not processing orders for " . $name . ".<br>"
							. "For assistance, please contact them at " . $a[2] . '.<br><br>';
					} // end of not early or late
				} // end of foreach
			} // end of all homes had bad CA
		} // end of $err still blank.
				
		if ($err == '') {
			//	Scan array for active homes. If all are marked inactive, message is shown.
			foreach($matches as $id => $a) {
				if ($a['home_active'] == 'N') {
					$matches[$id]['flag'] = 'Home';
					$badHomes[$a['cam_name']] = $a['cam_phone_main'];
					$badHomeCount++; 
				} // end of active test
			} // end of foreach
			
			if ($badHomeCount == $MatchingHomes) {
				$err = "While we found homes matching your search, none of those homes are currently "
					. "active in our system.<br>This could be a result of our client no longer managing the "
					. "association, the address being updated,<br>"
					. "or we are no longer processing orders for that management firm.<br><br>"
					. "For more information, contact:<br>";
				foreach($badHomes as $name => $phone) {
					$err .= '&emsp;' . $name . " at " . $phone . '<br>';
				}
				$err .= '<br>';
			}
		} // end of no errors before inactive homes test.
		
		if ($err == '') {
			$goodHomes = 0;
			$badHomes = array();
			foreach($matches as $id => $a) {
				if (strlen($a['flag']) == 0) {
					$goodHomes++;
				} else {
					$badHomes[$a['cam_name']] = $a['cam_phone_main'];
				}
			} // end of for

			if ($goodHomes == 0) {
				$err = "We found homes matching your search, but none of those homes are currently "
					. "active in ResaleDocPro.<br>"
					. "This could be a result of our client no longer managing the association, an address<br>"
					. "change for the home, or we no longer processing orders for that management firm.<br><br>"
					. "For more information, contact:<br>";
				foreach($badHomes as $name => $phone) {
					$err .= '&emsp;' . $name . " at " . $phone . '<br>';
				}
				$err .= '<br>';
			}
		} // end of no previous errors	
	}  // end of no prevous errors (including query) and homes found.

	if ($err == '' ) {
		// see if last search returned records
		if ($MatchingHomes == 0) {
			if ($action == "search") {
				// finished exact match for house & unit
				$action = "search2";
			} elseif ($action == "search2") {
				// finished matching to 1st characters
				$action = "search3";
			} elseif ($action == "search3") {
				// finished matching anywhere in strings
				if (strlen($schUnit) > 0) {
					$action = "search4";
				} elseif (strpos($schHouse, ' ') !== false || strpos($schHouse, '-') !== false
					|| strpos($schUnit, ' ') !== false || strpos($schUnit, '-') !== false) {
					$action = "search5";
				} else {
					$action = "search";
				}
			} elseif ($action == "search4") {
				// finished unit number not included
				if (strpos($schHouse, ' ') !== false || strpos($schHouse, '-') !== false
				 || strpos($schUnit, ' ') !== false || strpos($schUnit, '-') !== false) {
					$action = "search5";
				} else {
					$action = "search";
				}
			} elseif ($action == "search5") {
				// spaces and dashes in house and unit changed
				$action = "search";
			}

		} else {
			// records were returned
			if ($action != "assn") $action = "search";
			$recs = 0;
			foreach ($matches as $key => $a) {
				if (strlen($a['flag']) == 0) {
					$recs++;
				}
			}
			if ($recs == 0) $schType = "none";
			elseif ($action == "search" & $recs > 25) $schType = "too many";
			else $schType = 'good';
		}
	} // end of no previous error
} // end of action = search or assn

if ($action == "cancel") {
	// delete any existing orders_temp record and go back.
	$sql = "DELETE FROM orders_temp WHERE ord_entered_by = " . $user;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed when deleting record from orders_temp for cancelled new order: "
			 . mysqli_error($conn) . '  SQL: ' . $sql);
	}

	// Delete any HUD record.
		$sql = "DELETE FROM lender_hud_data "
			.	"WHERE HUD_ord = -1 AND HUD_entered_by = " . $user;
	$qry = mysqli_query($conn, $sql);
}

if ($action == "cancel") {
	$_SESSION['sn_new_order'] = "N";
	$lnk = "adiMain.php";
	$action = "goto";
}

$camname = HTMLPrep($cam_name);

mysqli_close($conn);

if ($err > '') $_SESSION['sn_new_order'] = "N";

$sn_user_id = $_SESSION['sn_user_id'];	// used below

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
 :root {
	bs-primary: #a00000;
	bs-font-sans-serif: "Mulish",Verdana,sans-serif;
 }  
   a {
        color: #a00000 !important; /* Use !important to override Bootstrap */
    }

 </style>



<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Cache-control" content="no-cache">

<title>Search for Home</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk  = "<?php echo $lnk;?>";
var msg = "<?php echo $msg;?>";
var rel = "<?php echo $ca_relationship;?>";
var ca = "<?php echo $home_ca;?>";
var cam = "<?php echo $home_cam;?>";

if (msg > '') alert(msg);

// Message for master associations.
if (actn == "goto" && rel == "M" && ca > "") {
	alert("The home/unit you have selected is for a Master association.  Normally, a transfer of ownership requires separate reports for the Master association and the Sub association.\n\n"
		+ "The same management firm may not manage both the Master and the Sub.  It may be necessary, therefore, to purchase the Sub association's report from a different company.");
}

// Message for sub associations.
if (actn == "goto" && rel == "S") {
	if (cam == 6 && !(ca == 76) && !(ca == 79)) {
		// don't show the message
	} else {
		var mname = "<?php echo $ca_master_name;?>";
		var mmgmt = "<?php echo $mgmt_company;?>";
		var maddr = "<?php echo $mgmt_addr;?>";
		var mcsz  = "<?php echo trim($mgmt_city . " " . $mgmt_state . " " . $mgmt_zip);?>";
		var mphone= "<?php echo $mgmt_phone;?>";
		var memail= "<?php echo $mgmt_email;?>";
		var mURL  = "<?php echo $mgmt_URL;?>";
		var tab = "    ";
		var txt = "The home/unit you have selected is in a Sub association.  Normally, a transfer of ownership requires separate reports for the Master association and the Sub association.\n";
		if (mname > '') {
			txt += "The following information is available for the Master Association:\n"
				+  "    Master Name:" + tab + mname + "\n";
			if (mmgmt > '')	{
				txt += "    Managed By:" + tab + "  " + mmgmt + "\n";
				if (maddr > '') {
					txt += "    Address:" + tab + tab + tab + " " + maddr + "\n"
						+  "    "  + tab + tab + tab  + tab + tab + tab + "   " + mcsz + "\n";
				}
				if (mphone > '') {
					txt += "    Phone:" + tab + tab + tab + tab + mphone + "\n";
				}
				if (memail > '') {
					txt += "    Email:" + tab + tab + tab + tab + "  " + memail + "\n";
				}
				if (mURL > '') {
					txt += "    Website:" + tab + tab + tab + "  " + mURL + "\n"
				}
			}
			txt += "If you have not already done so, you should contact them regarding the purchase of the Master association report.";

		} else {
			txt += "The same management firm may not manage both the Master and the Sub.  It may be necessary, therefore, to purchase the Master association's report from a different company.";
		}
		alert(txt);
	}
}

var holiday = "<?php echo $holiday_msg;?>";
if (actn == "goto" && holiday > '') alert(holiday);

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function Cancelled()
{
	if (document.getElementById('schHouse').value > ''
	|| document.getElementById('schStreet').value > '') {
		if (!(confirm("Are you sure that you want to abandon this order?  Click 'OK' to quit now or 'Cancel' to stay on this page."))) {
			return;
		}
	}
	SubmitIt('cancel');
}

function ChangedUpdate()
{
	var val = document.getElementById('oldOrder').value;
	val = trim(val);
	if (!(val > '')) {
		document.getElementById('oldOrder').value = '';
		return;
	}
	if (val.length < 6) {
		alert("You must enter, at least, the last 6 digits of the order number.");
		document.getElementById('oldOrder').value = '';
		return;
	}
	if (val.length > 15) {
		alert("That order number is too long. Format is 'xxx_########'.");
		document.getElementById('oldOrder').value = '';
		return;
	}

	val = val.toUpperCase();
	val = val.replace(" ", "_");
	val = val.replace("-", "_");
	document.getElementById('oldOrder').value = val;
}

function CheckForUpdate()
{
	var val = document.getElementById('oldOrder').value;
	if (!(val > '')) {
		alert("You must first enter the previous order number.");
		document.getElementById("oldOrder").focus();
		return true;
	} else {
		SubmitIt('update');
	}
}

function ClearSearch()
{
	document.getElementById("schHouse").value = '';
	document.getElementById("schStreet").value = '';
	document.getElementById("schUnit").value = '';
	document.getElementById("schState").value = '??';
	document.getElementById("oldOrder").value = '';
}

function Search()
{
	var st = document.getElementById("schState").value;
	if (st == "??" || st == "" || st == "--") {
		alert("You must select a state.");
		return;
	}

	var num = 0;
	if (document.getElementById("schHouse").value > '') num++;
	if (document.getElementById("schStreet").value > '') num++;
	if (document.getElementById("schUnit").value > '') num++;
	if (num > 1) {
		SubmitIt('search');
	} else {
		alert("You must enter at least two of the following: \n"
			+ "    street number\n"
			+ "    street name key words\n"
			+ "    unit\n")
		return;
	}
}

function SearchHelp(ancr)
{
	if (ancr == undefined) ancr = "top";
	var specs = "directories=0, height=750, location=0, menubar=0, resizable=1, " +
				"scrollbars=1, status=0, titlebar=0, toolbar=0, width=650";
	var url = "adiHomeSearchHelp.htm";
	if (ancr > '') url = url + "#" + ancr;
	var mywin = window.open(url,"help",specs);
}

function SelectedHome(id)
{
	document.getElementById("selectedHome").value = id;
	SubmitIt('selected');
}

function ShowExamples(ancr)
{
	if (ancr == undefined) ancr = "top";
	var specs = "directories=0, height=750, location=0, menubar=0, resizable=1, " +
				"scrollbars=1, status=0, titlebar=0, toolbar=0, width=650";
	var url = "adiHomeAddressExamples.htm#" + ancr;
	var mywin = window.open(url,"examples",specs);
}


function HideUpdate()
{
	document.getElementById('examples_tbl').style.display = '';
	document.getElementById('updates_tbl').style.display = 'none';
	document.getElementById('updateHide').value = 'Y';
}

function ShowUpdate()
{
	document.getElementById('examples_tbl').style.display = 'none';
	document.getElementById('updates_tbl').style.display = '';
	document.getElementById('updateHide').value = 'N';
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiNewOrder1);
	document.adiNewOrder1.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>
<body>
<div class="container">
<form name="adiNewOrder1" action="adiNewOrder1.php" method="post">

<?php PageHeader('Step 1 - Search');
if ($err > '') {
	// delete any temp record for the user.
	$conn = ConnectDB();
	$sql = "DELETE FROM orders_temp WHERE ord_entered_by = " . $user;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed deleting orders_temp record after error: "
			. mysqli_error($conn) . "  SQL: " . $sql);
	}
	$sql = "DELETE FROM lender_hud_data "
		.	"WHERE HUD_ord = -1 AND HUD_entered_by = " . $user;
	$qry = mysqli_query($conn, $sql);

	mysqli_close($conn);
	echo '<br>' . $err . '<br><br>'
		. '<a href="javascript: window.location.replace('
		. "'" . 'adiMain.php' . "'" . ')">Main Menu</a>';
	die();
} ?>

<a id="top"></a>
<input type="hidden" name="action" 		 id="action" 		value="<?php echo $action;?>" />
<input type="hidden" name="selectedHome" id="selectedHome" 	value="<?php echo $selectedHome;?>" />
<input type="hidden" name="updateHide"	 id="updateHide" 	value="<?php echo $updateHide;?>" />
<input type="hidden" name="origHouse"	 id="origHouse" 	value="<?php echo $origHouse;?>" />
<input type="hidden" name="origStreet"	 id="origStreet" 	value="<?php echo $origStreet;?>" />
<input type="hidden" name="origHouse"	 id="origUnit" 		value="<?php echo $origUnit;?>" />

<?php if ($schCAM < 1) {	?>
	<input type="hidden" name="schCA" id="schCA" value="<?php echo $schCA;?>" />
<?php }	?>


<p style="margin-left:5px; margin-top:10px; margin-bottom:0px"><?php
	if (strlen($cam_name) > 0) { ?>
		<span class="medblue"><?php echo $cam_name;?></span><?php
	} ?>
	<span style="margin-right:10px; float:right">
		<a href="javascript: Cancelled()">Don't Enter This Order</a>
	</span>
</p>
<p style="text-align:center; margin-top:0px; font_size:120%; font-weight:bold">
	Updating a previous order? Click <a href="javascript: ShowUpdate()">here.</a>
</p>

<table id="settings" style="width:99%; border-style:none; margin-top:10px">
    <tr style="vertical-align:top">
    	<td style="width:50%">
            <table>
            	<tr><td colspan="3" style="height:35px; text-align:center">
                	<span  class="bigblue"><b>New Reports</b></span>
                </td></tr>
                <tr><td colspan="3" class="adiblue" style="padding-bottom:10px; text-align:center">
                	<b>To order a new report, complete these fields and click 'Search For Home'.</b>
                </td></tr>

<?php	if ($schCAM > 0 && $ut != "Public User") {	?>
				<tr>
                	<td style="height:25px; padding-left:15px">Association</td>
                    <td colspan="2">
                    	<select name="schCA" id="schCA" onchange="SubmitIt('assn')">
                        	<option value="-1"<
								?php if ($schCA == -1) echo " selected";?>(Select an Association to List all of its Homes)
							</option>
                    <?php	$sql = "SELECT ca_id, ca_alias FROM ca1 "
								 . "WHERE ca_cam = " . $schCAM . ' AND ca_active = "Y" '
								 . " ORDER BY ca_alias";
							OptionsFromQuery($sql, 0, 1, $schCA);?>
                		</select>
                    </td>
                </tr>
<?php	} ?>

                <tr>
                    <td style="height:25px; padding-left:15px">Street Number</td>
                    <td>
                        <input name="schHouse" id="schHouse" size="8" value="<?php echo $schHouse;?>" />
                    </td>
                    <td>&nbsp;</td>
                </tr>
                <tr>
                    <td style="height:25px; padding-left:15px">Street Keywords&emsp;</td>
                    <td>
                        <input name="schStreet" id="schStreet" size="20" value="<?php echo $schStreet;?>" />
						<span style="color:#a00000; font-size:110%">&emsp;<b>See Example Searches &rarr;</b></span>
                    </td>
                </tr>
                <tr>
                    <td style="height:25px; padding-left:15px">Unit Number</td>
                    <td>
                        <input name="schUnit" id="schUnit" size="8" value="<?php echo $schUnit;?>" />
                    </td>
                </tr>
                <tr>
                    <td style="height:25px; padding-left:15px">State</td>
                    <td>
                        <select name="schState" id="schState" ><?php 
							if (count($aryStates) > 2) { ?>
								<option value="??"<?php if ($schState == "??") echo ' selected';?>
									>??</option><?php 
							} 
							OptionsFromArray($aryStates, $schState);?>
                        </select>
                        <span style="float:right; font-size:smaller">
                			<a href="javascript: ClearSearch()">Clear all search fields.</a>
						</span>
                    </td>
                </tr>

                <tr>
                    <td colspan="2" style="text-align:center; padding-top:15px">
                        <input type="button" name="cmdSearch" id="cmdSearch" value="Search For Home" onclick="Search()" />
                    </td>
                </tr>
                <tr>
                	<td colspan="3" style="padding-top:15px; text-align:center">
                    	Searching for a vacant lot, boat slip or storage locker?
                        <br>Click <a href="javascript: SearchHelp('spcl')">here</a> for info.<br>
						<p></p>
							<div class="p-1 mb-1"><a href="javascript: SearchHelp('top')" class="fw-bolder">Need Help?  Click Here</a></div>
                    </td>
                </tr>
                <tr><td colspan="3" style="height:5px"></td></tr>
            </table>
        </td>
        <td style="vertical-align:top">
        	<table id="examples_tbl" class="card float-end">
            	<tr>
            		<td colspan="3" class="card-header" style="height:35px; text-align:center">
                		<div><b>Example Searches</b></div>
                    </td>
                </tr>
        		<tr>
        			<td colspan="3" style="padding-top:0px">
        				<b>Example 1:</b>&emsp;If the address is&ensp;<b>712 Bent Creek Circle, Apt #5A</b>
        			</td>
        		</tr>
        		<tr>
        			<td style="width:20px">&nbsp;</td>
        			<td>Street Number</td>
					<td><input readonly size="8" value="712" /></td>
        		</tr>
        		<tr>
        			<td>&nbsp;</td>
        			<td>Street Keywords</td>
        			<td><input readonly size="20" value="Bent Creek" /></td>
        		</tr>
        		<tr>
        			<td>&nbsp;</td>
        			<td>Unit Number</td>
        			<td><input readonly size="8" value="5A" /></td>
        		</tr>
        		<tr>
        			<td colspan="3" style="padding-top:20px">
        				<b>Example 2:</b>&emsp;If the address is&ensp;<b>2030 15th Avenue N.W. Unit C-7</b>
        			</td>
        		</tr>
         		<tr>
        			<td>&nbsp;</td>
        			<td>Street Number</td>
					<td><input readonly size="8" value="2030" /></td>
        		</tr>
        		<tr>
        			<td>&nbsp;</td>
        			<td>Street Keywords</td>
        			<td><input readonly size="20" value="15" /></td>
        		</tr>
        		<tr>
        			<td>&nbsp;</td>
        			<td>Unit Number</td>
        			<td><input readonly size="8" value="C-7" /></td>
        		</tr>
            	<tr>
            		<td colspan="3" class="adiblue" style="padding-top:15px; text-align:center">
            			<b><a href="javascript: ShowExamples()">More Examples</a></b>
            		</td>
            	</tr>
        	</table>
        	<table id="updates_tbl">
            	<tr>
            	  <td class="bigblue" style="height:35px; text-align:center">
            	  	<b>Updates</b>
            	  </td>
            	</tr>
                <tr>
                  <td>
                    	If you have already ordered a report for a specific home/unit, you may qualify to purchase an Update Report at a lower cost.*  To determine if an Update Report is available, enter the original Order Number below and click the &quot;Update&quot; button.
              </td></tr>

                <tr style="vertical-align:middle">
                <td style="height:40px; text-align:center">
                    	<input type="text" name="oldOrder" id="oldOrder" size="16" onchange="ChangedUpdate()" value="<?php echo $oldOrder;?>" />
                </td></tr>
                <tr><td style="text-align:center">
                    	<input type="button" name="cmdUpdate" id="cmdUpdate" value="Update" onclick="CheckForUpdate()" />
                </td></tr>
                <tr>
                  <td class="smallnote" style="padding-top:25px">
           	  		*Terms for Update Report availability and prices are set by our individual clients and can vary from report type to report type. Updates are not offered for &quot;custom&quot; reports.
           	  	  </td>
           	  	</tr>
           	  	<tr>
           	  	  <td style="padding-top:20px; text-align:center">
           	  	  	<b><a href="javascript:HideUpdate()">Show Search Examples</a></b>
           	  	  </td>
           	  	</tr>
            </table>
    	</td>
    </tr>
</table>


<?php
if ($action == "search" || $action == "assn") {
	// Show the results message.
    if ($schType == "none" && $action == "assn") {
    	$txt = 'There are no homes on file for the selected association.';
    } elseif ($schType == "none") {
        $txt = 'There are no homes that match your search criteria.  Try making the '
			.	'search less specific by removing or changing one of the fields.';
    } elseif ($schType == "too many") {
        $txt = "Too many homes match your search criteria.  Try making the search more specific "
			.	"by adding information to one of the fields.";
		$recs = 0;
    } else {
        $txt = $recs . " matching homes were found. To continue, click 'Select' beside the home/unit and association for your order.";
	} ?>

	<p style="text-align:center; color:#0000FF"><b><?php echo $txt;?></b></p><?php
}

if ($recs > 0) { ?>

<table style="border-style:none; border-spacing:2px">
	<tr style="vertical-align:top">
		<th style="width:50px">&nbsp;</th>
        <th style="padding-left:5px; text-align:left">Address</th>
        <th style="padding-left:5px; padding-right:5px; text-align:left">Unit</th>
<?php 	if ($action != 'assn') { ?>
            <th style="text-align:left; padding-left:5px; padding-right:5px">City</th>
            <th style="text-align:left; padding-left:5px; padding-right:5px">State</th>
            <th style="text-align:left; padding-left:5px; padding-right:5px">Zip</th>
<?php 		if ($schCA < 1) { ?>
            	<th style="text-align:left; padding-left:5px; padding-right:5px">Association</th>
<?php		} ?>
			<th style="text-align:left; padding-left:5px; padding-right:5px">Assn. Type</th>
<?php
			if ($schCAM < 1) { ?>
				<th style="text-align:left; padding-left:5px; padding-right:5px">Managed By</th>
<?php 		}
		} ?>
    </tr>
    <tr style="border-collapse:collapse">
    	<td style="height:3px"></td>
    	<td colspan="3" style="height:3px; border-top:solid 1px"></td>
<?php 	if ($action != 'assn') { ?>
    		<td colspan="4" style="height:3px; border-top:solid 1px"></td>
<?php		if ($schCAM < 1) { ?>
    		<td style="height:3px; border-top:solid 1px"></td>
<?php 		}
		} ?>
    </tr>

<?php

	foreach($matches as $key => $a) {
		extract($a);
		if (strlen($flag) == 0) { ?>
    <tr>
        <td style="padding-left:5px; padding-right:5px; text-align:center"><a href="javascript: SelectedHome('<?php echo $home_id;?>')">Select</a></td>
        <td style="padding-left:5px; padding-right:2px"><?php echo $home_addr;?></td>
        <td style="padding-left:5px; padding-right:5px"><?php echo $home_unit;?></td>
<?php		if ($action != 'assn') {  ?>
                <td style="padding-left:5px; padding-right:5px"><?php echo $home_city;?></td>
                <td style="padding-left:5px; padding-right:5px"><?php echo $home_state;?></td>
                <td style="padding-left:5px; padding-right:5px"><?php echo $home_zip;?></td>
<?php			if ($schCA < 1) { ?>
                	<td style="padding-left:5px; padding-right:5px"><?php echo $ca_name;?></td>
<?php 			}
				$t = '';
				if ($ca_relationship == "M") $t = "Master";
				elseif ($ca_relationship == "S")	$t = "Sub";
				elseif ($ca_relationship == "L")	$t = "Landscape";
				else $t = "Independent"; ?>
                <td style="padding-left:5px; padding-right:5px"><?php echo $t;?></td>
<?php
				if ($schCAM < 1) {	?>
					<td style="padding-left:5px; padding-right:5px"><?php echo $cam_name;?></td>
<?php 			}
			} ?>
	</tr><?php
		} // end of good home
	}	// end of foreach
?>
    <tr><td colspan="9" style="height:10px; border-bottom:solid 1px"></td></tr>
    <tr>
    	<td colspan="4">End of list.&nbsp;&nbsp;<?php
	if ($schType == "assn") { ?>
    		<a href="#top">Top</a><?php
    } ?>
    	</td>
    </tr>
</table>

<?php
	if ($ut == "Public User" && $action == "search") {
		if ($recs > 1) {	?>
		<p><b><span class="adiblue">
Remember:</span></b>&ensp;A given home/unit may be a member of more than one association.  
This may be a master and sub, or a regular association and a recreation or landscape maintenance association.  
If an address is listed twice, please be sure that you are choosing the correct association. <b><i>In these 
cases you may be required to purchase both reports.</i></b>  Contact management for clarification.
	</p>
<?php
		} // end of > 1 recs
	} // end of public user
} // end of recs > 0

if ($ut == "Public User" && ($schType == "none" || $schType == "too many")) {
	$eml = "Dear Tech Support:%0d%0d"
		. "I am trying to place an order and am unable to locate the following home/unit:%0d%0d"
		. "%09Address:     %0d"
		. "%09C/S/Z:       %0d"
		. "%09Association: %0d"
		. "%09Managed By:  %0d%0d"
		. "Can you be of assistance?%0d%0dSincerely,%0d%0d%0d%0d"
		. "Phone:%0d%0d"
		. "Last Search (For use by Tech Support):%0d";

	$eml .= "%09House:  ";
	if ($schHouse > '') $eml .= $schHouse . "%0d";
	else $eml .= "(blank)%0d";

	$eml .= "%09Street: ";
	if ($schStreet > '') $eml .= $schStreet . "%0d";
	else $eml .= "(blank)%0d";

	$eml .= "%09Unit:    ";
	if ($schUnit > '') $eml .= $schUnit . "%0d";
	else $eml .= "(blank)%0d";

	$eml .= "%09State:  " . $schState . "%0d";

	$eml .= "%09" . $sn_user_id;

	$eml = str_replace(" ", "%20", $eml);
?>
<p><span class="adiblue"><b>
Can't find the home you're looking for?</b>  See our <a href="javascript: SearchHelp('')">search tips</a>.</span><br>
If you have followed the examples and the home/unit you are searching for is still not listed, it may no longer be 
managed by one of our clients or may be entered into our system incorrectly.  Feel free to 
<a href="mailto:support@resaledocpro.com?subject=Need help finding home&body=<?php echo $eml;?>">email us</a> 
if you think we can help.  Be sure to include the full USPS address of the home (including the unit number, if applicable), 
the name of the association and the name of the management company in the spaces provided in the email.</p>
<?php
} 	// end of public user and none or too many ?>

<script type="text/javascript">
	if (document.getElementById('updateHide').value = 'Y') {
		document.getElementById('examples_tbl').style.display = '';
		document.getElementById('updates_tbl').style.display = 'none';
	} else {
		document.getElementById('examples_tbl').style.display = 'none';
		document.getElementById('updates_tbl').style.display = '';
	}
	
	if (actn.substring(0,6) == 'search' && actn.length > 6) {
//		alert(actn);
		window.adiNewOrder1.submit();
	}
	document.getElementById('action').value = '';

</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
