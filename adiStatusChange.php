<?php

include_once("adiInclude.php");
include_once("adiIncludeCancelOrder.php");
include_once("adiIncludeEmails.php");
include_once("adiIncludeInspEmails.php");
include_once("adiIncludePayments.php");
SessionSet(false, "adiStatusChange");

/* 
	This page allows the status of an order to be changed to any previous status or to be
      cancelled IF certain requirements are met.
      
*/

if (isset($_GET['ord'])) $_SESSION['sn_order'] = $_GET['ord'];
elseif (!isset($_SESSION['sn_order']))		die("Status Change: Order ID missing from session.");

// Get session vars. These are assigned in this manner because they are used by JavaScript
//	and it makes testing easier.
$ut 			= $_SESSION['sn_user_type'];
$un				= $_SESSION['sn_user_name'];
$ord			= $_SESSION['sn_order'];
$sncansubmit 	= $_SESSION['sn_can_submit'];
$sncanapprove 	= $_SESSION['sn_can_approve'];
$sncandeliver 	= $_SESSION['sn_can_deliver'];
$sncancancel 	= $_SESSION['sn_can_cancel'];
$sncanship 		= $_SESSION['sn_can_ship'];
$sncanrelease	= $_SESSION['sn_can_release'];
$sncaninspect	= $_SESSION['sn_can_inspect'];
$sncanprint		= $_SESSION['sn_can_print'];
$sncanedit		= $_SESSION['sn_can_edit'];

$err = '';
$msg = '';

$adminmsg	= '';
$ckInsp 	= 'N';
$ckPrnt 	= 'N';
$ckShip 	= 'N';
$ckCC		= 'N';
$InspDone	= 'N';
$PrntDone	= 'N';
$ShipDone	= 'N';
$action 	= '';
$reason 	= '';
$myDate 	= date('Y-m-d H:i:s', time());

$ord_inspect_id = -1;
$insp_id 		= -1;
$insp_status 	= -1;
$blank_there	= false;
$lender_there	= false;
$draft_there	= false;
$report_there 	= false;
$insp_there		= false;
$hold_reason	= '';
$hold_time		= 0;
$saveit 		= false;

$action 	= NullPost('action');
$status		= NullPost('status');
$newstatus	= NullPost('newstatus');
$receivedby = substr(CleanText(NullPost('receivedby', '')), 0, 32);
$tracking 	= substr(CleanText(NullPost('tracking', '')), 0, 32);
$reason 	= substr(CleanText(NullPost('reason', '')), 0, 255);
$ckInsp		= CheckBoxPost('ckInsp');
$ckPrnt		= CheckBoxPost('ckPrnt');
$ckShip		= CheckBoxPost('ckShip');

$highest_status_allowed = NullPost('highest_status_allowed');
$cancelled_status 		= NullPost('cancelled_status');
$missing_emails 		= NullPost('missing_emails');

$conn2 = ConnectDB();

// Get the order data.
$sql2 = "SELECT orders.*, cam_use_submit_step, cam_inspections_cam, cam_inspections_us, "
	  . "cam_ship_carrier, cam_admin_fee_tracking, cam_code, inspections.* "
	  . "FROM orders "
	  . "INNER JOIN cam on orders.ord_cam = cam.cam_id "
	  . "LEFT JOIN inspections on orders.ord_inspect_id = inspections.insp_id " 
	  . "WHERE ord_id = " . $ord;
	  
$qry2 = mysqli_query($conn2, $sql2);
if (!$qry2) {
	$err = "Unable to retrieve order data.  Please contact Tech Support with the following information:<br>"
		 . 'Error: ' . mysqli_error($conn2) . '<br>SQL was: '. $sql2;
} elseif (mysqli_num_rows($qry2) == 0) {
	$err = "No order with ID " . $ord . " was found.  If the problem persists, please make a note of the "
		.  "Order Number and contact Tech Support.";
} else {
	$row2 = mysqli_fetch_assoc($qry2);
	extract($row2);
	mysqli_free_result($qry2);
	if ($ord_inspect_id == -1) {
		$insp_id = -1;
		$insp_status = -1;
	}
}

// Determine if user can make changes.  This is dependent upon current order status
//  and the user's permissions. If not, show message and abort.
// Status changes are not allowed if EVER cancelled.

if ($err == '') {
	$tit = '';
	$bad = '';
				
	if ($ord_status == "Payment" && $sncancancel == "N") {
		$tit = "Payment Due";
		$bad = "This order is awaiting payment and you do not have the permissions "
			. 	"necessary to cancel it, which is the only option for an unpaid order.";
		
	} elseif ($ord_status == "Inspection" && $sncaninspect == "N") {
		$tit = "Access Denied";
		$bad = "You do not have the permissions needed to change an Inspection hold.<br><br>"
			. "The hold will be removed automatically when the inspection is completed.";
		
	} elseif ($ord_status == "Bank Form" || $ord_status == "Blank Form") {
		if ($sncanapprove == "N") {
			$tit = "Access Denied";
			$bad = "You do not have the permissions required to manually remove a Bank Form hold."
				. "<br><br>The hold will be removed automatically when the form is uploaded.";
		} 
	}

	if ($bad > '') {
		mysqli_close($conn2);
		session_write_close();
		$txt = '<div style="margin-left:10px; margin-right:20px; margin-top:15px">';
		if ($tit == "Access Denied") {
			$txt .=	'<p style="color:red; font-size:150%; font-weight:bold">'
				. 'Access Denied<br></p><p style="color:rgb(#a00000); font-weight:bold">';
		} else {
			$txt .=	'<p style="color:rgb(#a00000); font-size:150%; font-weight:bold">'
				. $tit . '<br></p><p style="color:black; font-weight:bold">';
		}
		$txt = $txt . $bad . '</p><br>'
			.	'<a href="javascript: window.close()">Close This Page</a>'
			.	'</div>';
		die($txt);
	}	
}

// Test for unchangeable status.
if ($err == '') {
	$tit = '';
	$bad = '';
	if ($ord_status == "Cancelled" || $ord_status_next == "Cancelled") {
		$tit = "Cancelled Order";
		$bad = "This order is cancelled.  No further status changes can be made.";
		
	} elseif ($ord_status == "Refund Due") {
		$tit = "Refund Due";
		$bad = "You cannot manually change the status of an order with a refund due.<br><br>"
			. "Click the 'Enter Refund' link on the Order Info page to enter the refund.";
			
	} elseif ($sncanedit == "N") {
		$tit = "Access Denied";
		$bad = "You do not have the permissions required to change order status.";

	} elseif ($ord_status == "On Hold" && $sncanrelease == "N") {
		$tit = "Access Denied";
		$bad = "You do not have the permissions required to release a manual hold.";
		
	} elseif (strlen($ord_archive_file) > 0) {
		$tit = "Archived Order";
		$bad = "This order has already been archived so no changes are allowed. "
			. "If you need something for this order, contact Tech Support.";
	}
	
	if ($bad > '') {
		mysqli_close($conn2);
		session_write_close();
		$txt = '<div style="margin-left:10px; margin-right:20px; margin-top:15px">';
		if ($tit == "Access Denied") {
			$txt .=	'<p style="color:red; font-size:150%; font-weight:bold">'
				. 'Access Denied<br></p><p style="color:rgb(#a00000); font-weight:bold">';
		} else {
			$txt .=	'<p style="color:rgb(#a00000); font-size:150%; font-weight:bold">'
				. $tit . '<br></p><p style="color:black; font-weight:bold">';
		}
		$txt = $txt . $bad . '</p><br>'
			.	'<a href="javascript: window.close()">Close This Page</a>'
			.	'</div>';
		die($txt);
	}	
}

// Don't do this for delivered orders.
if (!isset($_POST['action']) && $ord_status != "Delivered" && $ord_status != "Refund Due") {
/*
	Get the current status variables:
		$new_status will have the status order should be.
		$new_status_next will have the next status order should be.
		$new_payment_received is set to N, E, H, or Y.
		$highest_status_allowed is set to the highest status ever achieved. This is used 
		  only by Change Status to allow users to back up, then go forward again if nothing 
		  has changed.
		$cancelled_status is set to the status just before an order was cancelled. This may
		  allow for "un-cancelling" orders later but is not used at this time.
		$missing_emails contains a sentence-type message listing missing but required emails.
*/
	global $new_status, $new_status_next, $new_payment_received, $highest_status_allowed,
		$cancelled_status, $missing_emails;
	$new_status 			= '';
	$new_status_next 		= '';
	$new_payment_received 	= '';
	$highest_status_allowed = '';
	$cancelled_status 		= '';
	$missing_emails 		= '';
	
	if (!StatusSet($ord_id, "StatusChange() - Load", false)) {
		trigger_error("Call to StatusSet() failed. It returned:\r\n" . $_SESSION['sn_error'] . "\r\n");
		$err = "Could not determine what status <i>should</i> be at this time.<br>"
			.	"Please advise Tech Support.";
		$_SESSION['sn_error'] = '';
		
	} else {
		if ($ord_status != $new_status) $msg .= "This order currently has a status of '" . $ord_status 
			. "' but the calculated correct status is '" . $new_status . "'.\\n";
		if (strlen($ord_status_next) > 0 && $ord_status_next != $new_status_next) 
			$msg .= "The current next status for this order is '" . $ord_status_next . "' "
				. "but it was calculated as '" . $new_status_next . "'.\\n";
/*		
		if ($ord_status != "On Hold") {
			$msg .= "The highest status allowed for this order is '" . $highest_status_allowed . "'.\\n";
		}
*/	
	}
	if (strlen($msg) > 0) $msg .= "\\n";
	
} else {
	$new_status 			= NullPost('new_status');
	$new_status_next 		= NullPost('new_status_next');
	$new_payment_received 	= NullPost('new_payment_received');
	$highest_status_allowed = NullPost('highest_status_allowed');
	$cancelled_status 		= NullPost('cancelled_status');
	$missing_emails 		= NullPost('missing_emails');
} // end of not initial load

// see if reports have been generated
if ($err == '') {
	$path = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/forms/" 
		. str_pad($ord_id, 8, "0", STR_PAD_LEFT);
	$testpath = $path . "_BlankLender.pdf";
	$blank_there = is_file($testpath);
	clearstatcache();
	
	$testpath = $path . "_Lender.pdf";
	$lender_there = is_file($testpath);
	clearstatcache();
	
	$testpath = $path . "_Insp.pdf";
	$insp_there = is_file($testpath);
	clearstatcache();
	
	$path = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/reports/";
	$testpath = $path . str_pad($ord_id, 8, "0", STR_PAD_LEFT) . "_Draft.pdf";
	$draft_there = is_file($testpath);
	clearstatcache();
	
	$testpath = $path . $ord_number . "_" 
		. str_pad($ord_report_version, 2, "0", STR_PAD_LEFT) . ".pdf";
	$report_there = is_file($testpath);
	clearstatcache();
}

// Check for any report-related status errors. Only do this on initial load.
if ($err == '' && !isset($_POST['action']) && $ord_status != "On Hold" && $ord_status != "Payment" 
		&& $ord_status != "Inspection" && $ord_status != "Delivered") {
	
	// regular status checks
	if ($ord_status == "Submitted") {
		if (!$draft_there)
			$msg .= "The Draft standard report is missing.\\n";
		if ($ord_lender_id > 0 && !$lender_there)
			$msg .= "The Draft Automated Lender Form for this order is missing.\\n";
		if ($ord_inspect == 'Y' && $insp_report == "Y" && !$insp_there) 
			$msg .= "The Inspection Report is missing.\\n";
	}
	if ($ord_status == "Approved") {
		if (!$report_there) 
			$msg .= "The standard report for this order is missing.\\n";
		if ($ord_lender_id == 0) {
			if (!$blank_there)
				$msg .= "The blank manual lender form is missing.\\n";
			if (!$lender_there)
				$msg .= "The completed manual lender form is missing.\\n";
		}
		if ($ord_lender_id > 0 && !$lender_there)
			$msg .= "The Automated Lender Form for this order is missing.\\n";
		if ($ord_inspect == 'Y' && $insp_report == "Y" && !$insp_there) 
			$msg .= "The Inspection Report is missing.\\n";
	}
	
	if ($ord_lender_id == 0) {
		if ($ord_status == "Blank Form") {
			if ($blank_there && $lender_there) {
				$msg .= "Both the blank AND completed manual lender forms were found "
					. "so the 'Blank Form' status no longer applies.\\n";
			} elseif ($blank_there) {
				$msg .= "A blank Manual Lender Form was found so the 'Blank Form' "
					. "status no longer applies.\\n";
			}
		}
	}
	
	if ($ord_lender_id > 0) {
		if ($ord_status == "Bank Form" && $lender_there)
			$msg = "The Automated Lender Form was found so the 'Bank Form' "
				. "status no longer applies.\\n";
	}
	
	if ($ord_status == "Delivered") {
		if ($ord_lender_id == 0) {	
			if (!$blank_there && !$lender_there) {
				$msg .= "This order has been delivered but the both the blank and completed "
					. "manual lender forms are missing.\\n"
					. "If you need to re-process this order, a new blank form must be uploaded, "
					. "printed, and completed again, then the completed copy uploaded to the system.\\n";
			} elseif (!$lender_there) { 
				$msg .= "This order has been delivered but the completed manual lender form is "
					. "missing.\\n"
					. "If you need to re-process this order, you must complete the blank form "
					. "again then upload it to the system.\\n";
			} elseif (!$blank_there) {
				$err = "Order " . $ord_number . " has been delivered but the blank manual lender "
					. "form is missing.<br><br>"
					. "CONTACT TECH SUPPORT FOR ASSISTANCE BEFORE MAKING ANY CHANGES TO THIS ORDER.";
			}
			
		} elseif ($ord_lender_id > 0) {
			if (!$lender_there) {
				$msg .= "This order has been delivered but the Automated Lender Form is missing.\\n"
					. "You must re-approve this order before it can be re-issued.\\n";
			}
		} // end of lender form tests
		
		if ($ord_inspect == "Y" && $insp_status != 9) {
			if ($insp_status != 5) {
				$err = "Order " . $ord_number . " has been delivered but the inspection is showing "
					. "as incomplete.<br><br>"
					. "CONTACT TECH SUPPORT FOR ASSISTANCE BEFORE MAKING ANY CHANGES TO THIS ORDER.";
					
			} elseif (!$insp_there && $insp_report == "Y") {
				$msg .= "Order " . $ord_number . " has been delivered but the inspection report is "
					. "now missing.\\n"
					. "If you need to re-process this order, you must either re-upload the inspection "
					. "report or edit the inspection to remove the report being needed.\\n";
			}
		
		} elseif ($insp_there && $insp_report == "N") {
			$err = "Order " . $ord_number . " has an inspection report but is not flagged as "
				. "needing one.<br><br>"
				. "YOU SHOULD CONTACT TECH SUPPORT BEFORE YOU MAKE ANY CHANGES TO THIS ORDER.";
		
		} elseif ($insp_there && $insp_report == "P") {
			$err = "Order " . $ord_number . " has an inspection report but the report is showing "
				. "as still Pending.<br><br>"
				. "YOU SHOULD CONTACT TECH SUPPORT BEFORE YOU MAKE ANY CHANGES TO THIS ORDER.";
		
		} elseif (!$insp_there && $insp_report == "Y") {
			$err = "Order " . $ord_number . " shows that an inspection report was uploaded but "
				. "it is missing.<br><br>"
				. "YOU SHOULD CONTACT TECH SUPPORT BEFORE YOU MAKE ANY CHANGES TO THIS ORDER.";
		} // end of inspections		
	} // end of delivered
	
} // end of initial load and ord_status is not on hold, payment, or inspection
			
if ($err == '' && !isset($_POST['action']) && $ord_status == "Inspection") {
	if ($insp_status == 5) {
		$msg .= "The inspection for this order is complete so we have removed the inspection hold.\\n";
	}				
}

if (!isset($_POST['action']) && $ord_status != "Delivered" && $ord_status != "Refund Due") {
	if (!StatusSet($ord_id, "StatusChange() - Load", true)) {
		$err = $_SESSION['sn_error'];
		$_SESSION['sn_error'] = '';
	} else {
		// read back order data
		$sql2 = 'SELECT * FROM orders WHERE ord_id = ' . $ord_id;
		$qry2 = mysqli_query($conn2, $sql2);
		if (!$qry2) {
			trigger_error("Readback of order data failed:\r\n  Err: " . mysqli_error($conn2)
				. "\r\n  SQL: " . $sql2 . "\r\n");
			$err = "Readback of updated record failed. Please advise Tech Support.";
		} else {
			$row2 = mysqli_fetch_assoc($qry2);
			extract($row2);
			mysqli_free_result($qry2);
			$status = $ord_status;
		}
	}
}

// build array with options to show.
	// Due to drafts now being deleted when status goes to Approved,
	//  status can no longer be manually set to Submitted. If current
	//	status is NOT "Submitted", hide that row.

$aryStatusList = array();
$aryStatusShow = array();
$status_type = '';

if ($err == '') {
	$sql2 = 'SELECT lu_group, lu_value, list_order '
		.	'FROM lu_order_status ORDER BY list_order';
	$qry2 = mysqli_query($conn2, $sql2);
	if (!$qry2) {
		$err = 'Failed to retrieve status list.  Cannot continue.'
			. '<br>Please advise Tech Support.';
		$txt = "Failed to retrieve status list:\r\n  Err: "
			.	mysqli_error($conn2) . "\r\n  SQL: " . $sql2 . "\r\n";
		trigger_error($txt);
	} else {
		$type = '';
		while ($row = mysqli_fetch_row($qry2)) {
			$aryStatusList[$row[2]] = array($row[0], $row[1]);
			if ($row[1] == $ord_status) $type = $row[0];
		}
		
		if ($type == "Held") {
			$aryStatusShow[] = $ord_status;
			if (($ord_status == "Blank Form" || $ord_status == "Bank Form")
			&& ($ord_status_next == "New" || $ord_status_next == "Submitted" || $ord_status_next == "Approved")) {
				$aryStatusShow[] = "New";
				if ($cam_use_submit_step == "Y" && $ord_status_next != "New") {
					$aryStatusShow[] = "Submitted";
				}
				if ($ord_status_next == "Approved") {
					$aryStatusShow[] = "Approved";
				}
			}
		} else {	
			foreach ($aryStatusList as $i => $a) {
				if ($a[0] != "Pending") break;
				if ($ord_print == "N" && 
					($a[1] == "Downloaded" || $a[1] == "Printed" || 
					 $a[1] == "Ready" || $a[1] == "Pickup")) {
					// skip this one
				} elseif ($a[1] == "Submitted" && $cam_use_submit_step == "N") {
					// skip it.
				} else {	
					$aryStatusShow[] = $a[1];
				}
				if ($a[1] == $ord_status) break;
			}
		}
		if ($ord_status != "Delivered" && $ord_status != "Refund Due") $aryStatusShow[] = "On Hold";
	} // end of good query	
} // end of build options array

/*
	If order is cancelled and admin fee is pending, see if there is another, single, logical order
	to use. If found, make change and let the cancellation continue.
	If order is cancelled and admin fee has been paid, create text for dialog box and make user 
	confirm the cancellation.  Confirming sets the action to continue and re-submits.
*/

// if update to admin is requested, change the value tested so that cancellation can continue.
if ($err == "" && $action == "admin") {
	$sql2 = "UPDATE orders SET ord_admin_xfer_flag = 'C', ord_admin_xfer_date = NULL "
		.  "WHERE ord_id = " . $ord . " AND ord_admin_xfer_flag = 'Y'";
	$qry2 = mysqli_query($conn2, $sql2);
	if (!$qry2) {
		$err = "Failed when removing paid admin fee from order being cancelled.";
		$txt = $err . "\n  Error:  ". mysqli_error($conn2) . '\nSQL: ' . $sql2 . "\n";
		trigger_error($txt);
		$action = '';
	} else {
		$action = "continue";
		$ord_admin_xfer_flag = "X";
		$ord_admin_xfer_date = "";
	}
}

if ($err == '' && $action == "continue" && $status == "Cancelled") {
	if ($ord_admin_xfer_flag == "Y" || $ord_admin_xfer_flag == "P") {
		// check for other orders for this closing. They should:
		//	Have the same home ID.
		//	Be flagged "X" (More likely to be part of this closing.) or "U" to 
		//		reach back before deployment.
		//	Not have been cancelled.
		//  Have closing info included.
		//  Not be more than Max days old.
		
		// Get the Max days.
		$admin_days = 90;
		$sql2 = "SELECT MAX(prod_update_days) AS update_days,"
			.	" MAX(prod_download_days) AS download_days "
			.	"FROM products WHERE prod_cam = " . $ord_cam;
		$qry2 = mysqli_query($conn2, $sql2);
		if (!$qry2) {
			$err = "Failed when retrieving maximum days for admin fee tracking.";
			$txt = $err . "\n  Error: " . mysqli_error($conn2) . "\n  SQL: " . $sql2 . "\n";
			trigger_error($txt);
			$action = '';
			
		} else {
			$row = mysqli_fetch_assoc($qry2);
			extract($row);
			$admin_days = max($download_days, $update_days);
			$admin_date 
				= date('Y-m-d', strtotime(date('Y-m-d', time()) . " - " . $admin_days . " days"));

			$sql2 = "SELECT ord_id AS prev_id "
				 . "FROM orders "
				 . "WHERE ord_home = " . $ord_home . " AND ord_closing_info = 'Y'"
				 . " AND ( ord_admin_xfer_flag = 'X' OR ord_admin_xfer_flag = 'U' )"
				 . " AND NOT ord_id = " . $ord_id . " AND ord_cancelled_time IS NULL"
				 . " AND ord_entered_time > '" . $admin_date . "' "
				 . "ORDER BY ord_entered_time DESC"; // most recent first
			$qry2 = mysqli_query($conn2, $sql2);
			if (!$qry2) {
				$err = "Failed retrieving prior orders for admin fee module.";
				$txt = $err . "\n  Error: " . mysqli_error($conn2) . "\n  SQL: " . $sql2 . "\n";
				trigger_error($txt);
				$action = '';
			} else {
				$rows = mysqli_num_rows($qry2);
				if ($rows == 0) {
					// nothing was returned - no previous eligible orders
					mysqli_free_result($qry2);
					if ($ord_admin_xfer_flag == "P") {
						// let it go through as-is and be cancelled.
					} else {
						// flag it for verification when page loads.
						$action == "admin";
					}
					
				} else {
					// at least one other related order was found.  retrieve the most recent one.
					$row = mysqli_fetch_row($qry2);
					$prev_id = $row[0];
					mysqli_free_result($qry2);
					
					// change previous record to collect admin fee.
					$sql2 = 'UPDATE orders SET'
						 . ' ord_admin_xfer_flag = "' . $ord_admin_xfer_flag . '", '
						 . ' ord_admin_xfer_date = ';
					if (GoodDate($ord_admin_xfer_date)) {
						$dtestr = "'" . date('Y-m-d', strtotime($ord_admin_xfer_date)) . "'";
					} else {
						$dtestr = "NULL";
					}
					$sql2 .= $dtestr . ' WHERE ord_id = ' . $prev_id;
					$qry2 = mysqli_query($conn2, $sql2);
					if (!$qry2) {
						$err = 'Failed when transferring admin fee info to related order.';
						$txt = $err . "\n  Error: " . mysqli_error($conn2) . "\n  SQL: " . $sql2 . "\n";
						trigger_error($txt);
						$action = '';
						
					} else {
						// Update the order being cancelled. This is done here in case the 
						//	cancellation fails after the previous order has been updated.
						$sql2 = "UPDATE orders SET "
							 . "ord_admin_xfer_flag = 'C', ord_admin_xfer_date = NULL "
							 . "WHERE ord_id = " . $ord;
						$qry2 = mysqli_query($conn2, $sql2);
						if (!$qry2) {
							$err = "Failed when removing admin fee info from order being cancelled.";
							$txt = $err . "\n  Error: " . mysqli_error($conn2) 
								. "\n  SQL: " . $sql2 . "\n";
							trigger_error($txt);
								$action = '';
						} else {
							$ord_admin_xfer_flag = "C";
							$ord_admin_xfer_date = "";
							
						} // end of good query to update order being cancelled.
					} // end of good query to update previous order.
				} // end of at least one previous order.
			} // end of good query for prior orders.
		} // end of good query for update/download days.
	} // end of flag = "Y" or "P";
} // end of no errors, continue and Cancelled 

If ($err == '' && $action == "continue") {
	// NOTE: This is not used to remove a hold. That is done by action = removehold.
	if ($status == "Cancelled") {
		$action = 'success';
		$success = CancelOrder($ord_id, $reason, $ckInsp, $ckPrnt, $ckShip);
		// if not successful, return is HTML error message.
		if ($success == "success") 		$msg = "The order has been cancelled.";
		elseif ($success == "credit")	$msg = "The order has been cancelled and a credit issued.";
		elseif ($success == "partial")	$msg = "The order has been cancelled and a partial credit issued. "
											.	"(Some services had already been completed.)";
		elseif ($success == "charge")	$msg = "The order has been cancelled and a charge made for the "
											.  "services already completed.";
		elseif ($success == "voided")	$msg = "The order has been cancelled and the pre-authorization was "
											.  "voided.  (A 'void' means that the original transaction "
											.  "should not appear on the customer's statement.)";
		elseif($success == "notvoided")	$msg = "The order has been cancelled, but was too old to void the "
											.  "hold on the funds.  The customer must wait for their "
											.  "bank to release the hold.";
		else {
			$err = $success;
			$action = '';
		}
		
	} else {
		// action == 'continue' but requested new status not = 'Cancelled'
		// NOTE: javascript enables/disables options by condition.
		
		// update the record.
		// if being put on hold, put the old status into status_next.  otherwise, blank status next.
		
		// $status is the new status selected.
		
		$nextstatus = '';
		$nowstatus = $ord_status;
		$prevstatus = $ord_status_next;
		
		// Verify that status can be changed manually.
		$saveit = true;
		
		// Any status but delivered and refund due can be on hold.
		if ($status == "On Hold") {
			if ($nowstatus == "On Hold") {
				$msg = "Order is already on hold.";
				$saveit = false;
				$action = '';
			} elseif ($nowstatus == "Delivered" || $nowstatus == "Refund Due") {
				$msg = "This order has already been delivered so it cannot be put on hold.";
				$saveit = false;
				$action = '';
			} else {
				$nextstatus = $nowstatus;
			}
			// end of selected status is "On Hold"
				 	
		} elseif ($nowstatus == "On Hold"  || $nowstatus == "Payment" || $nowstatus == "Blank Form" 
				|| $nowstatus == "Bank Form" || $nowstatus == "Inspection") {
			$msg = "Please use the link provided to release the hold.  If the link does not "
				. "appear, the hold cannot be released manually.";
			$saveit = false;
			$action = '';
		
		} elseif ($status == "Payment" || $status == "Blank Form" 
					|| $status == "Bank Form" || $status == "Inspection") {
				// Order is being put on hold
				$nextstatus = $ord_status;
		} // end of tests on $status
		
		if ($saveit) {	
			$sql2 = 'UPDATE orders SET '
				.	'ord_status = "' . $status . '", '
				.	'ord_status_next = "' . $nextstatus . '"';
			if ($status == "On Hold" || $status == "Payment"
			 || $status == "Blank Form" || $status == "Bank Form") {
				$sql2 .= ', ord_due_date = NULL';
			}
			$sql2 .= " WHERE ord_id = " . $ord_id;
			$qry2 = mysqli_query($conn2, $sql2);
			if (!$qry2) {
				$err = "Failed when updating order data. The status of this order was not changed.<br><br>"
					. "Please advise Tech Support so that the issue can be addressed.";
				$txt = "Failed when updating order with new status:\n"
					 .  '  Error: ' . mysqli_error($conn2) . "\nSQL: " . $sql2 . "\n";
			} else {
				$msg = "Status for order " . $ord_number . " was updated to '" . $status . "'.";
				
				// add the history record.
				
				if ($status == "Payment" || $status == "Inspection"
						|| $status == "Blank Form" || $status == "Bank Form") {
					$histactn = $status . " Hold";
				} elseif ($status == "On Hold") {
					$histactn = "Manual Hold";
				} else {
					$histactn = $status;
				}
				if (stripos($histactn, "hold") === false) {
					if ($status == "New") {
						$histactn = "Order Reset";
					} else {
						$histactn = "Manual Status Change";
					}
				}
				
				if ($status == "New") {
					$histnote = "Previous status was '" . $ord_status . "'.";
				} elseif ($status == "On Hold") {
					$histnote = "Reason: " . $reason;
				} else {
					$histnote = "From '" . $ord_status . "' to '" . $status . "'.";
				}
				
				$HistID = HistoryAdd($ord_id, $histactn, $histnote);
				if ($HistID == -1) {
					$err = "Status was changed to '" . $status . "', but we could not record it "
						 . "in the order's history.<br>"
						 . "This could cause problems with the further processing of this order, "
						 . "so please contact Tech Support with the order number, " 
						 . $ord_number . ".";
					$txt = 'Function HistoryAdd(' . $ord_id . ', "' . $histactn . '", "'
						.	$histnote . '") failed';
					trigger_error($txt);
				} else {
					$action = 'success';
				}
			} // end of good update query & adding history record.
			
			// if put on hold, send email. (This updates the Hist rec.)
			if ($err == '' && $status == "On Hold" && $HistID > 0) {
				$txt = SendEmail("Hold", $HistID, $reason);
				if ($txt == "Success!") $msg .= "\\nThe customer was notified by email.";
				else $msg .= "\\nWe could not notify the customer of the Hold. Please "
					. "contact them and let them know what is needed.";
			} // end of send hold email.
							
		} // end of save it
	} // end of new status != Cancelled
} // end of initial no error + continue	

if ($err == "" && $action == "removehold") {
/*
	JavaScript function RemoveHold() calls this action.
	Field new_status contains what is in ord_status_next.
*/
	$HistID = HistoryAdd($ord_id, 'Hold Released', 'Hold released manually.');
	if ($HistID == -1) {
		$err = "We could not add Hold Released history record so the order remains On Hold.<br>"
			. "Contact Tech Support with the order number, " . $ord_number . ".";
		$action = '';
		
	} else {
		global $missing_emails;
		$missing_emails = '';
		
		if (!StatusSet($ord_id, "adiStatusChange", true)) {
			// StatusSet updates orders record, including setting date_due.
			$err = "Could not determine correct status to use after Hold is removed. The "
				. "order remains on Hold.<br>"
			. "For assistance, contact Tech Support with the order number, " . $ord_number . ".";
			$action = '';
			
		} else {
			// read back orders record
			$sql2 = 'SELECT * FROM orders WHERE ord_id = ' . $ord_id;
			$qry2 = mysqli_query($conn2, $sql2);
			if (!$qry2) {
				trigger_error("Read back after status update failed:\r\n  Err:  "
					. mysqli_error($conn2) . "\r\n  SQL: " . $sql2 . "\r\n");
				$err = "Could not read status to determine action to take after updating. "
					. "For assistance, contact Tech Support with the order number, " . $ord_number . ".";
				$action = '';
				
			} else {
				$row2 = mysqli_fetch_assoc($qry2);
				ReadPrep($row2);
				extract($row2);
				
				if ($ord_status == "On Hold") {
					if (strlen($missing_emails) > 0) {
						$msg .= $missing_emails;
					} else {
						$msg .= "Missing data for this order prevents us from removing the Hold.\\n";
					}
					$action = '';

				} else {
					$txt = SendEmail('Rel', $ord_id, $reason);
					if ($txt == "Success!") {
						$action = "success";
						$msg .= "\\nThe Hold was released and the customer was notified by email.";
					} else {
						$action = '';
						$msg .= "\\n" . $txt;
						trigger_error("Hold Release email failed for order " . $ord_number
							. ". SendEmail() returned " . $txt);
					} // end of unsuccessful email.
				} // end of new status is not on hold.
			} // end of successful re-read
		} // end of successful StatusSet.
	} // end of successful HistoryAdd.  
} // end of removehold

mysqli_close($conn2);

if ($action == "success") {
	$_SESSION['sn_return'] = $msg;
}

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

<title>Status Change</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var err = "<?php echo $err;?>";
var msg = "<?php echo $msg;?>";
	
if (msg > '') alert(msg);

if (actn == "admin") {
	var txt = "The order you are cancelling has been credited with the admin fee for its closing, and we could not find a previous order for that closing to use for the admin fee information.\n\n"
			+ "If you click 'OK', the order will be cancelled but all of the admin fee data for the closing will be lost.  Click 'Cancel' to abort and return to the previous page so that you can research the issue.";
	if (confirm(txt)) SubmitIt('admin');
	else window.close();
}

if (err == '' && actn == "refreshcaller") {
	self.opener.document.location = self.opener.document.location;
	document.getElementById('action').value = '';
	actn = '';
}

if (err == '' && actn == "success") { 
	// submit the opening window so that it is refreshed with the new data, then close this one.
	self.opener.document.location = self.opener.document.location;
	window.close();
}

function Changed()
{
	var selstatus = RadioGet(document.adiStatusChange['status']);
	var nowstatus = "<?php echo $ord_status;?>";
	var meth = "<?php echo $ord_ship_method;?>";
	var submt = "<?php echo $cam_use_submit_step;?>";
	
	// Turn all optional elements off.
	document.getElementById('inspCkRow').style.display = "none";
	document.getElementById('prntCkRow').style.display = "none";
	document.getElementById('shipCkRow').style.display = "none";
	document.getElementById('checkstbl').style.display = "none";
	document.getElementById('reasontbl').style.display = "none";
	
	if (selstatus == nowstatus) {
		document.getElementById('cmdContinue').disabled = true;
		
	} else {
		document.getElementById('cmdContinue').disabled = false;
		if (selstatus == "Cancelled") {
			var insp = "<?php echo $InspDone;?>";
			var prnt = "<?php echo $PrntDone;?>";
			var ship = "<?php echo $ShipDone;?>";
			var txt = '';
			
			document.getElementById('checkstbl').style.display = "";
			if (insp == 'Y') {
				document.getElementById('inspCkRow').style.display = "";
				txt += "The inspection for this order has already been completed, so the inspection fee will not be "
					+	"credited unless you check the box to do so.\n\n";
			}		
			if (prnt == 'Y') {
				document.getElementById('prntCkRow').style.display = "";
				txt += "This order has already been printed";
				if (ship == 'Y') {
					txt += " and shipped";
					document.getElementById('shipCkRow').style.display = "";
				}
				txt += ", so those charges will not be credited unless you check the box";
				if (ship == "Y") txt += "s";
				txt += " to do so.\n";
			}
			document.getElementById('reasontbl').style.display = "";
			document.getElementById('reason').focus();
			if (txt > '') alert(txt);
			
		} else {
			if (selstatus == "On Hold") {
				document.getElementById('reasontbl').style.display = "";
				document.getElementById('reason').focus();
			}
		}
	}
}

function ChangedReceivedBy()
{
	var ctl = document.getElementById('receivedby');
	if (!(ctl.defaultValue > '')) {
		ctl.value = PCase(ctl.value);
	}
}

function ChangedText(fld)
{
	ctl = document.getElementById(fld);
	txt = ctl.value;
	if (txt > '') {
		// make sure it ends with punctuation and begins with upper case letter.
		first = txt.substr(0, 1);
		rest = txt.substr(1);
		tst = rest.substr(rest.length - 1, 1);
		if (tst == "." || tst == "!" || tst == "?") {
			// it's OK as is.
		} else {
			rest = rest + ".";
		}
		txt = first.toUpperCase() + rest;
	}

	if (txt.length > 245) {
		alert("Reason can't exceed 245 characters. It has been truncated.");
		txt = txt.substr(0, 245);
	}
	ctl.value = txt;
	document.getElementById('cmdContinue').focus();
}

function ChangedTracking()
{
	var val = document.getElementById('tracking').value;
	document.getElementById('tracking').value = val.toUpperCase();
}

function RemoveHold()
{
	var nowstatus = "<?php echo $ord_status;?>";
	var nextstatus = "<?php echo $ord_status_next;?>";
	var lender = <?php echo $ord_lender_id;?>;
	var submt = "<?php echo $cam_use_submit_step;?>";
	var err = false;
	var txt = '';
	
	if (!(nextstatus > '')) {
		txt = "Cannot remove hold because the previous status to restore is missing.\n\n"
			+ "Please contact Tech Support and advise them of the problem.\n";
		alert(txt);
		return
	}
	
	if (nowstatus == "Payment") {
		if (nextstatus == "Delivered") {
			txt = "Entering the payment in the normal manner will set the status for you. "
				+ "If no payment will be made, use Adjust Charges to 'no charge' the order "
				+ "or use this page to cancel it.";
				
		} else if (nextstatus == "New") {
			txt = "This order cannot be processed until payment is received. "
				+ "If you need to deliver it without payment, use Change Order Options "
				+ "to change the payment method to 'At Closing'.";		

		} else {
			txt = "You cannot continue processing this order until payment is received. "
				+ "If you need to deliver it without payment, use Change Order Options "
				+ "to change the payment method to 'At Closing'.";		
		}
		alert(txt);
		return;
	}
	
	if (nowstatus == "Inspection") {
		if (nextstatus == "New") {
			txt = "You cannot process this order without the inspection being completed. "
				+ " To continue without the inspection, use Change Order Options to "
				+ "remove the inspection from the order.";
		} else {
			txt = "You cannot continue processing this order until the inspection results "
				+ "have been entered. "
				+ "To deliver the order without the inspection, use Change Order Options to "
				+ "remove the inspection.";
		}
		alert(txt);
		return;
	}
	
	if (lender == 0) {
		if (nowstatus == "Blank Form" || nowstatus == "Bank Form") {
			if (nextstatus == "New" || nextstatus == "Submitted" || nextstatus == "Approved") {
				txt = "Note that you can prepare the order but cannot deliver it "
					+ "until the bank's form has been manually completed and uploaded.";
				alert(txt);
			} else {
				txt = "You cannot continue processing this order until a completed manual "
					+ "lender form has been uploaded. "
					+ "If you need to deliver it now, use Change Order Options to remove the "
					+ "manual lender form from the order.";
				alert(txt);
				return;
			}
		}
	}
	
	document.getElementById('newstatus').value = nextstatus;
		
	SubmitIt('removehold');
}

function Continue()
{
	// to prevent bounce of button.
	document.getElementById('status').focus();
	
	statusnew = RadioGet(document.adiStatusChange['status']);
	if (statusnew == "Cancelled" || statusnew == "On Hold") {
		if (!(document.getElementById("reason").value > '')) { 
			alert("A reason for setting the status to " + statusnew + " is required.");
			return;
		}
	}
	
	if (statusnew == "Cancelled") {
		var insp = "<?php if ($ord_fee_inspection > 0) echo 'Y'; else echo 'N';?>";
		var inspdone = "<?php if ($insp_status > 1 && $insp_status < 9) echo 'Y'; else echo 'N';?>";
		var prnt = "<?php if ($ord_fee_printing > 0) echo 'Y'; else echo 'N';?>";
		var ship = "<?php if ($ord_fee_shipping > 0 || $ord_fee_handling > 0) echo 'Y'; else echo 'N';?>";
		var txt = "Please Note!  "
				+ "A cancelled order cannot be reinstated, so this action cannot be 'undone'.\n";
		if (inspdone == 'N') insp = 'N';
				
		if (insp == 'Y' || prnt == 'Y') {
			var x = 0;
			if (insp == 'Y') x++;
			if (prnt == 'Y') x++;
			if (ship == 'Y') x++;
			
			txt = txt + "The charges for the ";
			if (x == 3) txt = txt + "inspection, printing and shipping ";
			else {
				if (insp == 'Y') {
					txt = txt + 'inspection';
					if (x == 2) txt = txt + ' and printing';
				} else {
					if (prnt == 'Y') txt = txt + 'printing';
					if (x == 2) txt = txt + ' and shipping';
				}
			}
			txt = txt + ' will NOT be refunded UNLESS you check that box.\n';
		}
		
		txt = txt + "\nClick OK to continue and cancel the order, Cancel to make a change.";
		if (!(confirm(txt))) return;
	}
	
	document.getElementById('btnRow').style.display = "none";
	document.getElementById('msgRow').style.display = "";
	
	SubmitIt('continue');	
}

function Hardcopy()
{
	// close this page and load calling page to hardcopy page.
	self.opener.document.location = "adiHardcopyOrders.php";
	window.close();
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	EnableAllControls(document.adiStatusChange);
	document.getElementById('action').value = actn;	
	document.adiStatusChange.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	table.radios { width:450px; border-style:none; border-spacing:0px; 
		margin-top:20px; text-align:left }
	td.desc { width:295px }
	
</style>

</head>

<body>
<div class="container">
<form name="adiStatusChange" action="adiStatusChange.php" method="post">

<div style="width:100%; height:50px; margin-top:5px; margin-bottom:10px; font-size:165%; 
	font-weight:bold; background-color:rgb(#a00000); color:white; padding-left:5px; 
	padding-top:16px">
Change Order Status
</div>

<?php 
	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));		
		echo '<script type="text/javascript">';
		echo 'self.opener.document.location = self.opener.document.location;';
		echo '</script>';
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: window.close()">Close</a>';
		die($err);
	} 
?>

<input type="hidden" name="action" 		id="action"		value="<?php echo $action;?>" />
<input type="hidden" name="newstatus" 	id="newstatus"	value="<?php echo $newstatus;?>" />

<input type="hidden" name="new_status" 				id="new_status"	
	value="<?php echo $new_status;?>" />
<input type="hidden" name="new_status_next"			id="new_status_next" 
	value="<?php echo $new_status_next;?>" />
<input type="hidden" name="new_payment_received"	id="new_payment_received" 
	value="<?php echo $new_payment_received;?>" />
<input type="hidden" name="highest_status_allowed"	id="highest_status_allowed" 
	value="<?php echo $highest_status_allowed;?>" />
<input type="hidden" name="cancelled_status"		id="cancelled_status" 
	value="<?php echo $cancelled_status;?>" />
<input type="hidden" name="missing_emails"			id="missing_emails" 
	value="<?php echo $missing_emails;?>" />

<table style="border-style:none; font-weight:bold; margin-bottom:20px">
	<tr>
		<td>Order Number:</td>
		<td style="padding-left:15px"><?php echo $ord_number;?></td>
	</tr>
	<tr>
		<td>Report Type:</td>
		<td style="padding-left:15px"><?php echo $ord_report_type;?></td>
	</tr>
	<tr>
		<td>Home Address:</td>
		<td style="padding-left:15px"><?php 
			$txt = trim($ord_home_house . ' ' . $ord_home_street);
			if ($ord_home_unit > '') $txt .= ' # ' . $ord_home_unit;
			echo $txt;?>
		</td>
	</tr>
</table>

<p class="adiblue" style="font-size:115%; font-weight:bold">
	<i>The current status of this order is "<?php echo $ord_status;?>".</i>
</p>
<p class="adiblue" style="margin-top:0px; margin-bottom:10px; font-size:130%; font-weight:bold">
	Select New Status
</p>

<p style="margin-top:0px; margin-bottom:10px">
	<i>If the desired new status is not shown, it is not an option at this time.</i>
</p>

<p id="msgHardcopy" class="adiblue" style="margin-top:0px; margin-bottom:10px">
	For normal hardcopy downloading, printing and shipping, click <a href="javascript: Hardcopy()">here</a>.
</p>

<table id="approvaltbl" class="radios">
    <tr><td class="grouphead" colspan="4">Order Approval &amp; Delivery</td></tr>
    <tr id="newRow" style="display:none">
    	<td style="width:10px">&nbsp;</td>
    	<td style="width:140px"><input type="radio" name="status" id="status" value="New" 
    		onclick="Changed()" <?php if ($status == "New") echo 'checked ';?>/>
        	&nbsp;New
        </td>
        <td class="desc"><?php
        	if ($ord_status == "New") echo "- Ready to process.";
        	else echo "- Set to re-process from beginning."; ?>
        </td>
    </tr>
    
    <tr id="submittedRow" style="display:none">
    	<td>&nbsp;</td>
    	<td><input type="radio" name="status" id="status" value="Submitted" onclick="Changed()" <?php 
				if ($status == "Submitted") echo 'checked ';?>/>
        &nbsp;Submitted</td>
        <td class="desc"><?php
        	if ($ord_status == "Submitted") echo '- Awaiting final approval.';
        	else echo '- Set as Submitted.'; ?>
        </td>
    </tr>
    
    <tr id="approvedRow" style="display:none">
    	<td>&nbsp;</td>
    	<td><input type="radio" name="status" id="status" value="Approved" onclick="Changed()" <?php 
				if ($status == "Approved") echo 'checked ';?>/>
        &nbsp;Approved</td>
        <td class="desc"><?php 
        	if ($ord_status == "Approved") echo "- Awaiting selection of documents.";
	        else echo "- Set that order has been approved."; ?>
	    </td>
    </tr>

    <tr id="pickdocsRow" style="display:none">
    	<td>&nbsp;</td>
    	<td><input type="radio" name="status" id="status" value="Pick Docs" onclick="Changed()" <?php 
				if ($status == "Pick Docs") echo 'checked ';?>/>
        &nbsp;Pick Docs</td>
        <td class="desc"><?php
        	if ($ord_status == "Pick Docs") {
	        	if ($ord_print == "Y") echo "- Awaiting download for printing."; 
	        	else echo "- Awaiting email delivery.";
	        } else {
        		if ($ord_print == "Y") echo "- Set as ready to download for printing.";
        		else echo "- Set as ready to email."; 
        	} ?>
        </td>
    </tr>

    <tr id="downloadedRow" style="display:none">
    	<td>&nbsp;</td>
    	<td><input type="radio" name="status" id="status" value="Pick Docs" onclick="Changed()" <?php 
				if ($status == "Downloaded") echo 'checked ';?>/>
        &nbsp;Downloaded</td>
        <td class="desc"><?php
        	if ($ord_status == "Downloaded") echo "- Awaiting printing of order."; 
        	else echo "- Set as ready to print."; ?>
        </td>
    </tr>

    <tr id="printedRow" style="display:none">
    	<td>&nbsp;</td>
    	<td><input type="radio" name="status" id="status" value="Delivered" onclick="Changed()" <?php 
				if ($status == "Printed") echo 'checked ';?>/>
        &nbsp;Printed</td>
        <td class="desc"><?php
        	if ($ord_status == "Printed") echo "- Hardcopy has been printed.";
        	else echo "- Set as ready to package."; ?>
        </td>
    </tr>
    
    <tr id="readyRow" style="display:none">
    	<td>&nbsp;</td>
    	<td><input type="radio" name="status" id="status" value="Delivered" onclick="Changed()" <?php 
				if ($status == "Ready") echo 'checked ';?>/>
        &nbsp;Ready</td>
        <td class="desc"><?php
        	if ($ord_status == "Ready") {
        		if ($ord_ship_method == "Office Pickup") echo "- Order is ready to pick up.";
        		else echo "- Order is ready to ship.";
        	} else {
        		if ($ord_ship_method == "Office Pickup") echo "- Set as ready to pick up.";
        		else echo "- Set as ready to ship.";
        	} ?>
        </td>
    </tr>
    
    <tr id="deliveredRow" style="display:none">
    	<td>&nbsp;</td>
    	<td><input type="radio" name="status" id="status" value="Delivered" onclick="Changed()" <?php 
			if ($status == "Delivered") echo 'checked ';?>/>
        &nbsp;Delivered</td>
        <td class="desc"><?php
    		if ($ord_ship_method == "Email") echo "- Order has been emailed.";
    		elseif ($ord_ship_method == "Office Pickup") echo "- Order has been picked up.";
    		else echo "- Order has been shipped."; ?>
        </td>
    </tr>
</table>

<table id="holdstbl" class="radios">
    <tr><td class="grouphead" colspan="4">Holds</td></tr>
     <tr id="paymentRow" style="display:none">
    	<td style="width:10px">&nbsp;</td>
    	<td style="width:140px">
    		<input type="radio" name="status" id="status" value="Payment" onclick="Changed()" <?php 
				if ($status == "Payment") echo 'checked ';?>/>
        	&nbsp;Payment
        </td>
        <td class="desc">- Awaiting payment.</td>
    </tr>
    
    <tr id="inspectionRow" style="display:none">
    	<td>&nbsp;</td>
    	<td>
    		<input type="radio" name="status" id="status" value="Inspection" onclick="Changed()" <?php 
				if ($status == "Inspection") echo 'checked ';?>/>
        	&nbsp;Inspection
        </td>
        <td class="desc">- Awaiting inspection.</td>
    </tr>

    <tr id="blankformRow" style="display:none">
    	<td>&nbsp;</td>
    	<td>
    		<input type="radio" name="status" id="status" value="Blank Form" onclick="Changed()" <?php 
				if ($status == "Blank Form") echo 'checked ';?>/>
        	&nbsp;Blank Form
        </td>
        <td class="desc">- Awaiting blank manual lender form.</td>
    </tr>

    <tr id="bankformRow" style="display:none">
    	<td>&nbsp;</td>
    	<td>
    		<input type="radio" name="status" id="status" value="Bank Form" onclick="Changed()" <?php 
				if ($status == "Bank Form") echo 'checked ';?>/>
        	&nbsp;Completed Form
        </td>
        <td class="desc">- Awaiting completed lender form.</td>
    </tr>
    <tr id="onholdRow" style="display:none">
    	<td>&nbsp;</td>
    	<td style="vertical-align:top">
    		<input type="radio" name="status" id="status" value="On Hold" onclick="Changed()" <?php 
				if ($status == "On Hold") echo 'checked ';?>/>
        	&nbsp;Manual Hold
        </td>
        <td class="desc" style="vertical-align:top"><?php
        	if ($ord_status == "On Hold") echo $hold_reason;
			else echo "- Hold this order."; ?>
		</td>
    </tr>
    
    <tr id="holdremoveRow">
    	<td>&nbsp;</td>
    	<td id="holdremoveMsg"colspan="2" class="adiblue" style="padding-left:5px; padding-top:5px;
    		font-weight:bold; font-style:italic"><?php
    	if (strlen($missing_emails) > 0) {
    		echo '<span style="color:red">' . $missing_emails . '</span>';
    	} else { ?>
    		To remove the hold and set the status to '<?php echo $ord_status_next;?>', 
    		click <a href="javascript: RemoveHold()">here</a>.<?php
    	} ?>
    	</td>
    </tr>
</table>

<table id="canceltbl" class="radios">
    <tr><td class="grouphead" colspan="2">Cancel Order</td></tr>
    <tr>
    	<td style="width:10px">&nbsp;</td>
    	<td style="width:140px">
    		<input type="radio" name="status" id="status" value="Cancelled" onclick="Changed()" <?php 
				if ($status == "Cancelled") echo 'checked ';?>/>
			&nbsp;Cancelled
        </td>
        <td class="desc"><?php
        	if 		($ord_status == "Cancelled") echo "- " . $ord_cancelled_reason;
			elseif 	($sncancancel == "N") 
				echo '<span class="adiblue" style="font-size:80%">'
				. '(You are not authorized to cancel orders.)</span>';
			else 	echo "- Cancel this order."; ?>
        </td>
    </tr>
</table>

<table id="checkstbl" style="width: 425px; border-style:none; border-spacing: 0px; padding: 0px">
	<tr id="inspCkRow">
    	<td colspan="2">&nbsp;</td>
        <td colspan="2" style="padding-left:20px">
        	<input type="checkbox" name="ckInsp" id="ckInsp"<?php if ($ckInsp == "Y") echo ' checked';?> />
        	&nbsp;Credit Completed Inspection
        </td>
    </tr>
	<tr id="prntCkRow">
    	<td colspan="2">&nbsp;</td>
        <td colspan="2" style="padding-left:20px">
        	<input type="checkbox" name="ckPrnt" id="ckPrnt"<?php if ($ckPrnt == "Y") echo ' checked';?> />
        	&nbsp;Credit Printing Charge
        </td>
    </tr>
 	<tr id="shipCkRow">
    	<td colspan="2">&nbsp;</td>
        <td colspan="2" style="padding-left:20px">
        	<input type="checkbox" name="ckShip" id="ckShip"<?php if ($ckShip == "Y") echo ' checked';?> />
            &nbsp;Credit Shipping &amp; Handling
        </td>
    </tr>
</table>

<table id="reasontbl" style="margin-top:10px; margin-left:10px; width: 425px; border-style:none; border-spacing: 0px">
    <tr>
        <td style="padding-bottom:5px"><?php
			$txt = "Reason for cancelling";
			if ($ord_status != "Delivered" && $ord_status_next != "Delivered") {
				$txt .= " or manual hold";
			}
			$txt .= ":";
			echo $txt; ?>
		</td>
	</tr>
	<tr>
		<td>
			<textarea name="reason" id="reason" rows="3" cols="48" 
				onchange="ChangedText('reason')"><?php echo $reason;?></textarea>
        </td>
    </tr>
</table>

<table style="width:99%; border-style:none; border-spacing: 0px; padding: 0px">
    <tr><td colspan="2" style="height: 20px"></td></tr>
    <tr id="msgRow">
    	<td colspan="2" style="height: 40px; text-align: center">
        	<span style="font-size:larger; color:red"><b><i>Please wait...</i></b></span>
        </td>
    </tr>
	<tr id="btnRow">
    	<td style="width:50%; padding-top:20px; padding-bottom:20px; text-align: center">
        	<input type="button" id="cmdContinue" onclick="javascript: Continue()" value="Update Status" />
        </td>
    	<td style="width:50%; padding-top:20px; padding-bottom:20px; text-align: center">
        	<input type="button" name="CloseBtn" id="CloseBtn" onclick="SubmitIt('success')" value="Close" />
        </td>
    </tr>
</table>    

<script type="text/javascript">

	// Turn on/off Status radios.
	var status = "<?php echo $ord_status;?>";
	var statusnext = "<?php echo $ord_status_next;?>";
	var lender = <?php echo $ord_lender_id;?>;
	var insp = "<?php echo $ord_inspect;?>";
	var sbmt = "<?php echo $cam_use_submit_step;?>";
	var prt = "<?php echo $ord_print;?>";
	var sncancancel = "<?php echo $sncancancel;?>";
	var sncanrelease = "<?php echo $sncanrelease;?>";
	var span = "";
	
	// All rows are hidden on form load.  Unhide as needed.
	// Create JS array containing status to show.
	var statuslist = [<?php
		$txt = '';
		foreach($aryStatusShow as $name) {
			$txt .= '"' . $name . '", ';
		}
		echo trim($txt, ", ");?>];
	
	for (x=0; x<statuslist.length; x++) {
		span = statuslist[x];
		span = span.toLowerCase();
		span = span.replace(" ", "");
		span = span + "Row";
		document.getElementById(span).style.display = "";	
	}
	
	// If not hardcopy, hide that special message.
	if (prt == "N") {
		document.getElementById("msgHardcopy").style.display = "none";
	} else if (status == "New" || status == "Submitted" || status == "Approved") {
		document.getElementById("msgHardcopy").style.display = "none";
	}
	
	// If user can't cancel, hide that table.
	if (sncancancel == "N") {
		document.getElementById('canceltbl').style.display = "none";
	}
		
	// If order is on hold, hide the approvals table.
	if (status == "Payment" || status == "Inspection" || status == "On Hold"
	|| status == "Blank Form" || status == "Bank Form") {
		document.getElementById("msgHardcopy").style.display = "none";
		if (status == "Payment" || status == "Inspection" || status == "On Hold" || status == "Bank Form") {
			document.getElementById('approvaltbl').style.display = "none";
		} else if (statusnext == "New" || statusnext == "Submitted" || statusnext == "Approved") {
			// don't hide approvals
		} else {
			document.getElementById('approvaltbl').style.display = "none";
		}
		if (sncanrelease == "N") {
			document.getElementById("holdremoveMsg").innerHTML = 
				"You do not have permissions to release a hold.";
		} else if (status == "Payment" || status == "Inspection" || status == "Bank Form") {
			document.getElementById("holdremoveMsg").innerHTML = 
				"This hold cannot be released manually.";
		} else if (status == "Blank Form") {
			if (statusnext == "New" || statusnext == "Submitted") {
				// leave original message - This allows hold to be removed.
			} else {
				document.getElementById("holdremoveMsg").innerHTML = 
					"This hold cannot be released manually.";
			}
		}	
	} else {	
		// Turn off remove hold line.
		document.getElementById('holdremoveRow').style.display = "none";
	} // end of current status not a hold.
	
	// if order is delivered or refund due, hide holds table.
	if (status == "Delivered" || status == "Refund Due") {
		document.getElementById("holdstbl").style.display = "none";
	}
	
	// Enable/disable Cancel
	if (!("<?php echo $sncancancel;?>" == "Y")) {
		DisableOne(document.adiStatusChange['status'], "Cancelled");
	}
	
	// hide cancel checkboxes.
	document.getElementById('inspCkRow').style.display = "none";
	document.getElementById('prntCkRow').style.display = "none";
	document.getElementById('shipCkRow').style.display = "none";
	document.getElementById('checkstbl').style.display = "none";

	// reason fields.
	document.getElementById('reasontbl').style.display = "none";
	
	// disable Continue button
	document.getElementById('cmdContinue').disabled = true;
	
	// hide please wait message
	document.getElementById('msgRow').style.display = "none";
	
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
