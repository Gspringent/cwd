<?php
include("adiInclude.php");
include("adiIncludeEmails.php");
include("adiIncludeReminders.php");
include("adiIncludePayments.php");

// Link Handler should establish session for users linking in.
if (isset($_GET['id'])) {
	SessionSet(true, "adiOrderInfo");
	trigger_error("_GET['id'] was set. Pages: " . print_r($_SESSION['sn_pages'], true));		
} else {
	SessionSet(false, "adiOrderInfo");
}

/* 
	Displays the details of an order, including the history.  Accessed from adiOrderList or
		via link from logged in user orders list.
	NO DIRECT EDITS PERFORMED ON THIS PAGE.	Buttons and links to perform various functions are 
    	presented dependent upon user type.

	2024-08-11 - Replaced ADI emails with new ones and removed all references to ADI.
*/

unset($_SESSION['sn_terms']);
unset($_SESSION['sn_cgbk_data']);
unset($_SESSION['sn_product_cam']);
unset($_SESSION['sn_client_name']);
unset($_SESSION['sn_client_alias']);
unset($_SESSION['sn_delID']);
unset($_SESSION['sn_product']);
$_SESSION['sn_home'] = 0;
$_SESSION['sn_user'] = 0;
	
$linkedhere = false;
$linkedfrom = '';

if (isset($_GET['oid'])) {
	// This came from link handler
	$id = LinkDecrypt($_GET['oid']);	// this has already been tested and is known good.
	if ($id == "Invalid link.") $id = "Bad Link";
	$_SESSION['sn_order'] = $id;
	$linkedhere = true;
	$linkedfrom = 'Link Handler';

} elseif (isset($_GET['id'])) {
	// coming from old style link.
	$id = $_GET['id'];
	$linkedhere = true;
	$linkedfrom = 'Old Style';
	$_SESSION['sn_order'] 			= $id;
	$_SESSION['sn_insp']			= -1;
	$_SESSION['sn_user_id'] 		= 0;  	// set to -1 by SessionSet
	$_SESSION['sn_user_name'] 		= "";	// set to "(via link)" by SessionSet

} elseif (isset($_GET['ord'])) {
	// came from adiMain order number search
	$_SESSION['sn_order'] = $_GET['ord'];
	$_SESSION['sn_return'] = 'adiMain.php';
	$linkedfrom = "Main Menu";
}

if (!isset($_SESSION['sn_order']))		$_SESSION['sn_order'] = -1;

// valid sn_order is tested below, in case user switches to/from update.

if (!$_SESSION['sn_user_email'] > '') 	$_SESSION['sn_user_email'] = UserIP();
$can_edit = $_SESSION['sn_can_edit'] == "Y";

if (isset($_SESSION['sn_delID'])) unset($_SESSION['sn_delID']);

if (isset($_SESSION['sn_user_id'])) $un = $_SESSION['sn_user_id'];
else $un = 0;

$ut = $_SESSION['sn_user_type'];
$ur = $_SESSION['sn_user_rel'];
$admin	= $ut == "Client Admin" || $ut == "System Admin";    // || $ut == "Customer Service";
$p_user = $ut == "Public User";


// Navigation
PagePut("adiOrderInfo.php");

if (PagePrevGet() == 'adiOrderList.php' || PagePrevGet() == 'adiMain.php'
 || PagePrevGet() == 'adiChargebackInfo.php') {
	$nolinks = false;
	$closelink = false;
} else {
	$nolinks = true;
	if ($_SESSION['sn_return'] > '') $closelink = false;
	else $closelink = true;
}

$action  		= NullPost('action', '');
$emailto 		= NullPost('emailto', '');
$bouncedBuyerCAM = NullPost('bouncedBuyerCAM');

if ($action == "chargeback") {
	header("location: adiChargebackEnter.php");
}

$agent_name		= '';
$agent_company	= '';
$agent_email	= '';
$agent_phone	= '';
$assignee_name 	= '';
$buyer_to		= '';
$buyer_cc		= '';
$buyer_subj		= '';
$buyer_body		= '';
$buyer_link		= '';
$deliveries 	= array();
$del_id			= -1;
$del1st			= '';
$delLast		= '';
$delNum			= 0;
$del_how 		= '';
$del_attch 		= '';
$email_subject	= '';
$expired		= true;
$rptdraftfile	= '';
$rptdraftlink	= '';
$lenddraftfile 	= '';
$lenddraftlink 	= '';
$rptfile 		= '';
$rptlink 		= '';
$zipfile 		= '';
$ziplink 		= '';
$blankfile		= '';
$blanklink		= '';
$lendfile		= '';
$lendlink		= '';
$compfile		= '';
$complink		= '';
$inspfile		= '';
$insplink		= '';
$miscfile		= '';
$misclink		= '';
$nextstep		= '';
$nextlink		= '';
$ord_update_for = '';
$ord_update_by  = '';
$feeauto 		= "0.00";
$feemanual 		= "0.00";
$prod_description = '';
$mgr_name 		= '';
$mgr_email		= '';
$mgr_nickname 	= '';
$asst_email		= '';
$pastDue 		= false;
$pfp_recs 		= 0;
$hold_reason	= "This order is on hold for needed information.";
$blockedPayorCC	= 'N';
$blockedRqstrCC	= 'N';
$blockedPayorEsc= 'N';
$blockedRqstrEsc= 'N';
$cgbk_id		= -1;
$chargeback		= false;
$chargeback_paid= true;
$nochanges		= false;

$lnk = '';	// Used with action="goto" for navigation.
$err = '';	// fatal.  displayed before page is generated.
$msg = '';	// displayed via javascript alert near end of page code.

$aryUpdates = array();
$updatesTotal = 0;

// Initialize to prevent PHP errors from posting on bad read.
$cam_name			= '';
$cam_alias			= '';
$cam_cc_mode		= '';
$cam_use_submit_step= '';
$cam_addr			= '';
$cam_city			= '';
$cam_state			= '';
$cam_zip			= '';
$camname			= '';
$cam_admin_fee_tracking = '';
$cam_primary_phone 	= '';

$ca_name 			= '';
$prod_seller_info	= '';

$ord_number			= '';
$ord_report_type	= '';
$ord_rqstr_id		= -1;
$ord_lender_id		= -1;
$ord_status			= '';
$ord_cam			= -1;
$ord_rush			= '';
$ord_transfer		= '';
$ord_rqstr_email 	= '';
$ord_ship_email 	= '';
$ord_payor_email 	= '';
$ord_addl_emails 	= '';
$ord_buyer_name		= '';
$ord_cc_charge 		= '';
$ord_cc_refund		= '';
$ord_entered_time	= '';
$ord_payment_time 	= '';
$ord_delivered_time	= '';
$ord_cancelled_time = '';
$ord_billed_time	= '';
$ord_payment_method = '';
$ord_payment_received= '';
$ord_inspect		= 'N';
$ord_inspect_id		= -1;
$ord_print 			= '';
$ord_archive_file	= '';
$ord_notes			= '';
$ord_fee_report		= 0;
$ord_fee_rush		= 0;
$ord_fee_payment	= 0;
$ord_fee_updated_order 	= 0;
$ord_fee_credits	= 0;
$ord_fee_balance_due= NullPost('ord_fee_balance_due', 0);
$ord_fee_paid		= NullPost('ord_fee_paid', 0);
$ord_fee_refunded	= 0;
$ord_fee_total		= 0;
$ord_fee_tax_state	= 0;
$ord_fee_tax_local	= 0;
$ord_fee_tax_fed	= 0;
$ord_share_cam		= 0;
$ord_share_us		= 0;
$ord_net_amount		= 0;
$ord_cc_charge		= NullPost('ord_cc_charge');
$ord_cc_hold		= NullPost('ord_cc_hold');
$ord_cc_auth_code	= NullPost('ord_cc_auth_code');
$ord_admin_xfer_flag= '';
$ord_admin_xfer_date= '';
$ord_home			= -1;

$rqstr_status 		= "";
$rqstr_id			= -1;
$onlinepmt			= false;

$conn = ConnectDB();

if ($err == '' && $action == "update") {
	// Reload with Update order info.
	$newnum = NullPost('update');
	if ($newnum > '') {
		$sql= "SELECT ord_id FROM orders "
			. "WHERE ord_number = '" . $newnum . "'";
	
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$msg = "Query error when retrieving update order " . $newnum . "\\n\\n";
		} else {
			if (mysqli_num_rows($qry) > 0) {
				$row = mysqli_fetch_row($qry);
				$_SESSION['sn_order'] = $row[0];
			} else {
				$msg = "Order " . $newnum . " was not found.\\n\\n";
			}
			mysqli_free_result($qry);
		}
	}
	$action = '';
}
	
$ord_id = $_SESSION['sn_order'];

if (!$ord_id > '' || !is_numeric($ord_id) || !$ord_id > 0) {
	if (!$ord_id > '') $err = "Missing";
	else $err = "Invalid (" . $ord_id . ")";
	$err .= " Order Number";
	if ($linkedfrom > '') $err .= ' from ' . $linkedfrom . " link";
	trigger_error($err);
}

if ($err == '' && ($action == "Show" || $action == "Hide")) {
	if ($action == "Show") $txt = "Y";
	else ($txt = "N");
	$action = '';
	$sql = 'UPDATE orders SET ord_display = "' . $txt . '" '
		.  'WHERE ord_id = ' . $ord_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$msg .= "Query error when updating show/hide.  Cannot update.\\n\\n";
	} else {
		if ($txt == "Y") $msg .= "This order will now appear in the default lists.\\n\\n";
		else $msg .= "This order will now be hidden in the default lists.\\n\\n";
	}
}

if ($err == '' && $action == "adminreverse") {
	$action = '';
	$sql = 'UPDATE orders SET ord_display = "Y", ord_admin_xfer_flag = "P", ord_admin_xfer_date = NULL '
		.  'WHERE ord_id = ' . $ord_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$msg .= "Query error when reversing admin fee close.  Cannot update.\\n\\n";
	} else {
		$msg .= "This closing status for this order is again Pending and the order has been unhidden.\\n\\n";
		$HistID = HistoryAdd($ord_id, 'Closing Reversed', 'Admin Fee is again pending.');
	}
}

if ($err == '' && $action == "removemiscdoc" && $ord_id > 0) {
	$sql = 'SELECT cam_code AS camcode, ord_ca AS caid, ord_misc_id AS miscid '
			. 'FROM orders '
			. 'INNER JOIN cam on ord_cam = cam_id '
			. 'WHERE ord_id = ' . $ord_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Query for special document data failed:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n");
		$msg .= "Could not remove the Special Document. Advise Tech Support.\\n\\n";
		$action = '';
	} elseif (mysqli_num_rows($qry) == 0) {
		mysqli_free_result($qry);
		trigger_error("No data returned when trying to remove Special Document:\r\n  SQL: " . $sql . "\r\n");
		$msg .= "Could not remove the Special Document. Advise Tech Support.\\n\\n";
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
		
		// remove the document file
		$pth = $siteroot . "/clients/" . $camcode . "/" . $caid . "/forms/" 
			. str_pad($ord_id,8,"0",STR_PAD_LEFT) . "_Misc.pdf";
		if (file_exists($pth)) {
			if (!unlink($pth)) {
				trigger_error("Failed to delete Special Document " . $pth);
			}
			$misclink = '';
			$miscfile = '';
		} else {
			trigger_error("Special Document " . $pth . " did not exist.");
		}
		clearstatcache();
		
		// remove the data record
		$sql = 'DELETE FROM misc_forms WHERE misc_id = ' . $miscid;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Deletion of dropped special document record failed:\r\n  Err: "
				. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
			$msg .= "Could not remove the Special Document. Advise Tech Support.\\n\\n";
		} else {
			// remove the code from orders record
			$sql = 'UPDATE orders SET ord_misc_id = -1 WHERE ord_id = ' . $ord_id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Failed when clearing special document ID from order:\r\n"
					. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
				$msg .= "Could not remove the Special Document. Advise Tech Support.\\n\\n";
			} else {
				HistoryAdd($ord_id, "Special Document", "Removed special document.");
				$msg .= "The Special Document was removed from the order.\\n\\n";
			}
		} // end of drop misc_forms record
	} // end of good query for special document data
	$action = '';
} // end of action = removemiscdoc

if ($err == '' && $action == 'welcomeemail') {
	$action = '';
	$good = true;
	$sql = 'SELECT ord_buyer_email FROM orders WHERE ord_id = ' . $ord_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$msg .= "Error when retrieving Buyer email. The Welcome email was not sent.\\n\\n";
		$good = false;
	} elseif (mysqli_num_rows($qry) == 0) {
		$msg .= "No orders record returned. The Welcome email was not sent.\\n\\n";
		mysqli_free_result($qry);
		$good = false;
	} else {
		$row = mysqli_fetch_row($qry);
		mysqli_free_result($qry);
		$ord_buyer_email = $row[0];
	}
	
	if ($good) {	
		$HistID = HistoryAdd($ord_id, 'Welcome Email', 'Resent Welcome email.');
		if ($HistID > 0) {
			// function SendEmail($type='', $id=0, $reason='', $addrs='', $voided='N')
			$success = SendEmail('Wel', $HistID, '', $ord_buyer_email);
			if ($success == "Success!") {
				$msg .= "The Welcome email was sent.\\n\\n";
			} else {
				$msg .= "The Welcome email was NOT sent. The reason given was:\\n  "
					. $success . "\\n";
			}
		} else {
			$msg .= "Could not add History record so Welcome email was not sent.\\n\\n";
		}
	}
} // end of send welcome email


// load the data for display
// NOTE: Products data must be retrieved separately to retain formatting for description.
if ($err == '' && $ord_id > 0) {
	$sql= "SELECT orders.*, homes.home_active, addendums.adden_name, lender_forms.*, "
		. "lender_uploads.*, products.*, inspections.*, misc_forms.*, cam.*, "
		. "ca1.ca_clients_id, ca1.ca_active, ca1.ca_date_inactive, ca1.ca_email, ca1.ca_URL, "
		. "ca1.ca_name, ca1.ca_manager, ca1.ca_assistant, ca8.ca_closing_xfer_fee, "
		. "ca1.ca_cam, lu_order_status.lu_text AS status_text, "
		. "users.user_first AS assignee_first, users.user_middle AS assignee_middle, "
		. "users.user_last AS assignee_last, rqstr.user_status AS rqstr_status, "
		. "rqstr.user_nickname AS rqstr_nickname, "
		. "rqstr.user_esc_block AS rqstr_no_escrow, payor.user_status AS payor_status, "
		. "payor.user_esc_block AS payor_no_escrow "
		. "FROM orders"
		. " LEFT JOIN homes ON orders.ord_home = homes.home_id"
		. " INNER JOIN cam ON orders.ord_cam = cam.cam_id"
		. " INNER JOIN ca1 ON orders.ord_ca = ca1.ca_id"
		. " INNER JOIN ca8 ON orders.ord_ca = ca8.ca_id"
		. " LEFT JOIN lu_order_status ON orders.ord_status = lu_order_status.lu_value"
		. " LEFT JOIN products ON orders.ord_prod_id = products.prod_id"
		. " LEFT JOIN inspections ON orders.ord_inspect_id = inspections.insp_id"
		. " LEFT JOIN addendums ON orders.ord_adden_id = addendums.adden_id"
		. " LEFT JOIN lender_forms ON orders.ord_lender_id = lender_forms.lender_id"
		. " LEFT JOIN lender_uploads ON orders.ord_id = lender_uploads.uploads_ord"
		. " LEFT JOIN misc_forms ON orders.ord_misc_id = misc_forms.misc_id"	
		. " LEFT JOIN users ON inspections.insp_assigned_to = users.user_id "
		. " LEFT JOIN users rqstr ON orders.ord_rqstr_id = rqstr.user_id "
		. " LEFT JOIN users payor ON orders.ord_payor_email = payor.user_email "
		. "WHERE orders.ord_id = " . $ord_id;
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve order information.  Please try again later.";
		trigger_error("Failed when fetching order data:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n");
		$action = 'cancel';
	} else {	
		// Good query.  See if a record was returned.
		if (mysqli_num_rows($qry) == 0) {		// Not found
			mysqli_free_result($qry);
			$err = "No order data found.  Cannot continue.<br>";
			$action = 'cancel';
		} else {
			// Get the data.
			$row = mysqli_fetch_assoc($qry);
			$row = ReadPrep($row);
			extract($row);			
			mysqli_free_result($qry);
			
			if (strlen($assignee_first) < 3 && strlen($assignee_middle) < 3) 
				$assignee_name = trim($assignee_first . $assignee_middle . " " . $assignee_last);
			elseif (strlen($assignee_first) > 2)
				$assignee_name = trim($assignee_first . ' ' . $assignee_last);
			else 
				$assignee_name = trim($assignee_middle . ' ' . $assignee_last);
			
			if (is_null($rqstr_status)) $rqstr_status = '';
			
			if (is_null($home_active)) $home_active = "Y";
			$ord_notes = SavePrep($ord_notes, false);
			if (strlen($insp_id) == 0) {
				// no inspection record.
				// CMG orders with an inspection will not have an inspections record
				//	until the order has been paid.
				$insp_id = -1;
				$insp_status = -1;
				if ($ord_cam != 492) $insp_report = "N";
			}
			if (GoodDate($ord_delivered_time)) {
				$dte = strtotime(date('Y-m-d', strtotime($ord_delivered_time . " + 30 Days")));
				$pastDue = time() > $dte;
			}	
			$nochanges = $ord_status == "Approved" || $ord_status == "Pick Docs" 
				|| $ord_status == "Delivered" || $ord_status == "Cancelled" || $ord_status == "Refund Due";
			
			$email_subject = "Re: ResaleDocPro Order Number " . $ord_number;
    		$email_subject .= " - " . trim($ord_home_house . ' ' . $ord_home_street);
    		if (strlen($ord_home_unit) > 0) $email_subject .= ' ' . $ord_home_unit;
    		
    		if (strlen($ord_escrow_num) > 0) {
    			$email_subject .= " - ";
    			if ($ord_report_type == 'Lender') $email_subject .= 'Loan #';
    			elseif ($ord_report_type == 'Escrow') $email_subject .= 'Escrow #';
    			else $email_subject .= 'Closing #';
    			$email_subject .= $ord_escrow_num;
    		}
    		$email_subject = '?subject=' . str_replace(' ', '%20', $email_subject);

		// Buyer Bounce Notices
			if ($ut == "System Admin" && $ord_status == "Delivered" && strlen($ord_buyer_email) > 0) {
				if ($ord_cam == 12 && $ord_report_type == "Escrow" && $ord_fee_balance_due <= 0) {
					$buyer_link = '<a href="javascript: BouncedBuyer(' . "'CMI'" . ')">'
						. 'Bounced Welcome Email</a>';
				
				} elseif ($ord_cam == 492 && $ord_report_type == "Disclosure") {
					$buyer_link = '<a href="javascript: BouncedBuyer(' . "'CMG'" . ')">'
						. 'Bounced Buyer Email</a>';
				}
			} // end of bounced buyer tests
	 	} // end of record returned
	}
}

if ($ord_cc_hold > '') {
	// get latest pre-approval id
	$sql = 'SELECT MAX(pfp_id) FROM pfp_data '
		. 'WHERE pfp_ord = ' . $ord_id . ' AND pfp_trx = "A"';
	$qry = mysqli_query($conn, $sql);
	if ($qry && mysqli_num_rows($qry) == 1) {
		$row = mysqli_fetch_row($qry);
		$id = $row[0];
		mysqli_free_result($qry);
		$sql = 'SELECT pfp_agent_email, pfp_agent_phone, pfp_agent_name, pfp_agent_company '
			. 'FROM pfp_data WHERE pfp_id = ' . $id;
		$qry = mysqli_query($conn, $sql);
		if ($qry) {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
			$agent_email = $pfp_agent_email;
			$agent_phone = $pfp_agent_phone;
			$agent_name  = $pfp_agent_name;
			$agent_company = $pfp_agent_company;
			mysqli_free_result($qry);
		} else {
			trigger_error("Failed when retrieving agent info:\r\n SQL: " . $sql);
		}
	} // end of pfp_id returned
} // end of card pre-approval

$home_orders = 0;
if ($err == '') {
	$sql = 'SELECT COUNT(*) AS home_orders FROM orders WHERE ord_home = ' . $ord_home;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Query to fetch previous orders for home failed:\r\n  Err: "
			. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
	} else {
		$row = mysqli_fetch_row($qry);
		$home_orders = $row[0];
		mysqli_free_result($qry);
	}
}

// see if requestor or payor is blocked from paying by credit card.
// differentiate between just being blocked and actually having unpaid chargeback.
if ($err == '') {
	if (strlen($rqstr_status) > 0) {
		if ($rqstr_status == 'B') $blockedRqstrCC = 'Y'; 
		else $blockedRqstrCC = 'N';
		$blockedRqstrEsc = $rqstr_no_escrow;
	}
	if (strlen($payor_status) > 0) {
		if ($payor_status == 'B') $blockedPayorCC = 'Y'; 
		else $blockedPayorCC = 'N';
		$blockedPayorEsc = $payor_no_escrow;
	}
	if (strlen($ord_rqstr_email) > 0) {		
		$sql = 'SELECT COUNT(*) FROM pfp_data '
			.	'WHERE pfp_cgbk_date IS NOT NULL'
			.	' AND pfp_cgbk_paid IS NULL'
			.	' AND (pfp_card_email = "' . $ord_rqstr_email . '"'
			.	' OR pfp_agent_email = "' . $ord_rqstr_email . '")';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Query for unpaid requestor chargebacks failed:\r\n  Err: "
				. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
		} else {
			$row = mysqli_fetch_row($qry);
			if ($row[0] > 0) $blockedRqstrCC == "C";
			mysqli_free_result($qry);
		}
	}
	if (strlen($ord_payor_email) > 0) {		
		$sql = 'SELECT COUNT(*) FROM pfp_data '
			.	'WHERE pfp_cgbk_date IS NOT NULL'
			.	' AND pfp_cgbk_paid IS NULL'
			.	' AND (pfp_card_email = "' . $ord_payor_email . '"'
			.	' OR pfp_agent_email = "' . $ord_payor_email . '")';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Query for unpaid requestor chargebacks failed:\r\n  Err: "
				. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
		} else {
			$row = mysqli_fetch_row($qry);
			if ($row[0] > 0) $blockedPayorCC == "C";
			mysqli_free_result($qry);
		}
	}
} // end of no error before blocked tests.

// see if this order has a chargeback.
if ($err == '') {
	$sql = 'SELECT pfp_id, IF(pfp_cgbk_paid IS NULL, "N", "Y") as paid '
		.	'FROM pfp_data '
		.	'WHERE pfp_ord = ' . $ord_id
		.	' AND pfp_cgbk_date IS NOT NULL';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Query for order chargeback failed:\r\n  Err: "
			. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
	} else {
		if (mysqli_num_rows($qry) > 0) {
			$chargeback = true;
			$row = mysqli_fetch_row($qry);
			$cgbk_id = $row[0];
			$chargeback_paid = $row[1] == 'Y';
		}		
		mysqli_free_result($qry);
	}
}

if ($err == '' && $action == 'cgbkpayment') {
	header("location: adiChargebackInfo.php?cgbk=" . $cgbk_id);
	exit();
}

// See if there are any pfp records.
if ($err == '' && $ord_payment_method == "Credit Card" && strlen($ord_payor_name) == 0 
		&& strlen($ord_payor_email) == 0 && strlen($ord_payor_phone) == 0) {
	$sql = 'SELECT COUNT(*) FROM pfp_data WHERE pfp_ord = ' . $ord_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Count of pfp_data records failed:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n");
		$pfp_recs = 0;
	} else {
		$row = mysqli_fetch_row($qry);
		$pfp_recs = $row[0];
		mysqli_free_result($qry);
	}
} else {
	$pfp_recs = 0;
}

// Get the products data. DON'T use ReadPrep() so that description will remain in HTML format.
if ($err == '') {
	$sql = 'SELECT * FROM products WHERE prod_id = ' . $ord_prod_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed when retrieving product info for order " . $ord_number
			. "\n  Error: " . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		$err = "Failed when retrieving product info.";
	} else {
		if (mysqli_num_rows($qry) == 0) {
			$err = "Unable to retrieve product info.";
			trigger_error("No record returned from products table for ord_prod_id "
				. $ord_prod_id . ". Order number was " . $ord_number);
		} else {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
		}
		mysqli_free_result($qry);
	}
}

// if manual hold, get the reason
if ($err == '' && $ord_status == "On Hold") {
	$sql = "SELECT hist_note FROM orders_history "
		.	'WHERE hist_ord_id = ' . $ord_id
		.	' AND hist_action = "Manual Hold" ' 
		.	"ORDER BY hist_time DESC";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		// ignore the error.
	} elseif (mysqli_num_rows($qry) == 0) {
		// ignore the error.
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_row($qry);
		$hold_reason = $row[0];		
		mysqli_free_result($qry);
	}
}

// get count of pfp records.
if ($err == '') {
	$sql = "SELECT COUNT(*) FROM pfp_data WHERE pfp_ord = " . $ord_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve count of card transactions.  Please try again later.<br>"
			.  "Error: " . mysqli_error($conn) . '<br>SQL was: ' . $sql;
			$action = 'cancel';
	} else {
		$row = mysqli_fetch_row($qry);
		$pfp_recs = $row[0];
		mysqli_free_result($qry);
	}
}

// assign values based upon cam data.
if ($err == '') {
	$feemanual = number_format($cam_lender_manual, 2);
	$feeauto = number_format($cam_lender_cam_share + $cam_lender_our_share, 2);
}

if ($err == '' && $ord_update_for > '' && !$ord_status == 'Cancelled' && !$ord_status_next == 'Cancelled') {
	// Fetch amount due from previous order.
	$ord_fee_updated_order = GetUpdatedOrderBalance($ord_update_for);
} else {
	$ord_fee_updated_order = 0;
} // end of test for updated order

if ($err == '') {
	$aryUpdates = GetUpdatesInfo($ord_number);
	if (count($aryUpdates) > 0) {
		foreach($aryUpdates as $idx => $ary) {
			$updatesTotal = $updatesTotal + $ary['ord_fee_balance_due'];
		}
	}
}


// Get manager name and email.
if ($err == '' && $ca_manager > 0) {
	$sql = "SELECT user_first AS mgr_first, user_middle AS mgr_middle, "
		.	"user_last AS mgr_last, user_gen AS mgr_gen, "
		.	"user_nickname AS mgr_nickname, user_email AS mgr_email "
		.	"FROM users WHERE user_id = " . $ca_manager;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed to retrieve manager info.<br>Error: " . mysqli_error($conn)
			. '<br>SQL: ' . $sql;
	} elseif (mysqli_num_rows($qry) == 0) {
		if ($ut == "Public User") {
			$mgr_name = '';
		} else {
			$mgr_name = '<span style="color:red; font-weight:bold">Invalid!</span>';
		}
		$mgr_nickname = '';
		$mgr_email = '';
		trigger_error('Order ' . $ord_number . ': Invalid Manager selected!');
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_assoc($qry);
		ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		$mgr_name = trim($mgr_first . " " . $mgr_middle);
		$mgr_name .= " " . $mgr_last;
		if ($mgr_gen > '') $mgr_name .= ", " . $mgr_gen;
	}
}

// Get any assistant's email.		
if ($err == '' && $ca_assistant > 0) {
	$sql = "SELECT user_email AS asst_email "
		.	"FROM users WHERE user_id = " . $ca_assistant;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed to retrieve assistant's email.<br>Error: " . mysqli_error($conn)
			. "<br>SQL: " . $sql;
	} elseif (mysqli_num_rows($qry) == 0) {
		$asst_email = '';
		trigger_error('Order ' . $ord_number . ': Invalid Assistant selected.');
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_row($qry);
		$asst_email = $row[0];
		mysqli_free_result($qry);
	}
}
	
if ($err == '') {
	// Get the deliveries for this order.
	$sql = 'SELECT hist_time, hist_action, hist_id FROM orders_history '
		. 'WHERE hist_ord_id = ' . $ord_id
		. ' AND (hist_action = "Emailed" OR hist_action = "Picked Up" OR hist_action = "Shipped")'
		. ' AND NOT hist_note LIKE "%Buyer Delivery%" ORDER BY hist_time ASC';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to retrieve order deliveries:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n");
		$err = "Failed to retrieve history of order deliveries.";
	} else {
		$delNum = mysqli_num_rows($qry);
		if ($delNum == 0) {
			mysqli_free_result($qry);
		} else {
			while($row = mysqli_fetch_row($qry)) {
				$deliveries[] = array($row[0], strtolower($row[1]));
				if (!GoodDate($del1st)) $del1st = $row[0];
				if (!GoodDate($delLast)) {
					$delLast = $row[0];
				} elseif (strtotime($row[0]) > strtotime($delLast)) {
					$delLast = $row[0];
				}
			}
			mysqli_free_result($qry);
			
			// get the last delivery ID
			$sql = 'SELECT MAX(del_id) FROM deliveries WHERE del_ord = ' . $ord_id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Failed to retrieve last order delivery ID:\r\n  Err: " . mysqli_error($conn)
					. "\r\n  SQL: " . $sql . "\r\n");
				$err = "Failed to retrieve last order delivery.";
			} else {
				$row = mysqli_fetch_row($qry);
				$del_id = $row[0];
				mysqli_free_result($qry);
			}
		}
	}
}

if ($err == '') {
	// set needed values.
	if ($emailto == '') $emailto = $ord_rqstr_email;
	
	$cancelled = $ord_status == "Cancelled" || $ord_status_next == "Cancelled";
	$delivered = $ord_status == "Delivered" || $ord_status == "Refund Due";
	$onlinepmt = OnlinePayment($ord_payment_method);
	
	if ($delNum == 0) {
		$expired = false;
	} elseif ($ord_status != "Delivered" && $ord_status != "Refund Due") {
		$expired = false;
	} else {
		if ($prod_download_base == "F") $expdate = $del1st;
		else $expdate = $delLast;
		
		$expdays = $prod_download_days + 1;
		$expdate = strtotime($expdate . " + " . $expdays . " days");
		$expired = $expdate < time();
		$expdate = date('M j, Y', $expdate);
	}

	// set cam/ca path
	$capath = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca;
	$calink = "../clients/" . $cam_code . "/" . $ord_ca;
	$ordstr = str_pad('' . $ord_id, 8, '0', STR_PAD_LEFT);
//die($calink);
	// "rpt"  is the computer-generated report for the order.
	// "rptdraft" is the computer-generated draft for the order.	
	// "lend" is the uncompleted bank form.
	// "lenddraft" is the draft Auto Lender Form.
	// "comp" is the completed bank form.
	// "insp" is the uploaded inspection report.
	// "misc" is the miscellaneous order document.
	// "zip"  is the zipped delivery file.
	
	// Format report file name.
	if (strpos($ord_number, "-") === false) {
		// It is new style order number
		$rptname = $ord_number . "_" . str_pad($ord_report_version, 2, "0", STR_PAD_LEFT);
	} else {
		// It is the old format.
		$rptname = strtoupper($ord_report_type);
		if ($rptname == "ESCROW") $rptname = "ESCROWRPT";
		if ($ord_update_for > '') $rptname = "UPDATE";
		$rptname .= "_" . $ord_number;
	}
	$zipname = $rptname . ".zip";
	$rptname .= ".pdf";
	
	// report file info.
	$rptfile = $capath . "/reports/" . $rptname;

	if (file_exists($rptfile)) $rptlink = $calink . "/reports/" . $rptname;
	$rptlink = str_replace("/adi/adi/", "/adi/", $rptlink);
//	echo $rptlink;
	clearstatcache(true);

	// report draft info.
	$rptdraftfile = $capath . "/reports/" . $ordstr . "_Draft.pdf";
	if (file_exists($rptdraftfile)) {
		$rptdraftlink = str_ireplace($siteroot, "", $rptdraftfile);
	}
	clearstatcache(true);
	
	// zip file info.
	$zipfile = $capath . "/zips/" . $zipname;
	if (file_exists($zipfile)) $ziplink = $calink . "/zips/" . $zipname;
	clearstatcache(true);
	
	// lender file info.
	if ($ord_lender_id == 0) {
		// uploaded blank form
		$blankfile = $capath . "/forms/" . $ordstr . "_BlankLender.pdf";
		if (file_exists($blankfile)) {
			$blanklink = $calink . "/forms/" . $ordstr . "_BlankLender.pdf";
		}
		clearstatcache(true);
	}	
	if ($ord_lender_id > 0 && $lender_file > '') {
		// sample blank Auto Lender Form for clients 
		$lendfile = $siteroot . "/samples/" . $lender_file;
		if (file_exists($lendfile)) {
			$lendlink = "../samples/" . $lender_file;
		}
		clearstatcache(true);
		
		// draft Auto Lender Form
		$lenddraftfile = $capath . "/forms/" . $ordstr . "_DraftLender.pdf";
		if (file_exists($lendfile)) {
			$lenddraftlink = str_replace($siteroot, "", $lenddraftfile);
		}
		clearstatcache(true);		
	}

	// completed lender form (both manual and custom)
	$compfile = $capath . "/forms/" . $ordstr . "_Lender.pdf";
	if (file_exists($compfile)) {
		$complink = $calink . "/forms/" . $ordstr . "_Lender.pdf";
	}
	clearstatcache(true);
	
	// insp file info.
	$inspfile = $capath . "/forms/" . $ordstr . "_Insp.pdf";
	if (file_exists($inspfile)) $insplink = $calink . "/forms/" . $ordstr . "_Insp.pdf";
	clearstatcache(true);
	
	// misc file info.
	$miscfile = $capath . "/forms/" . $ordstr . "_Misc.pdf";
	if (file_exists($miscfile)) $misclink = $calink . "/forms/" . $ordstr . "_Misc.pdf";	
	clearstatcache(true);
		
	// determine next processing step.
	if ($ut != "Public User") {
		switch ($ord_status) {
			case "New":	
				if ($cam_use_submit_step == 'Y' && $_SESSION['sn_can_submit'] == 'Y') {
					$nextstep = "Submit";
					$nextlink = "adiApproveOrder.php?action=Submit";
				} elseif ($_SESSION['sn_can_approve'] == 'Y') {
					$nextstep = "Approve";
					$nextlink = "adiApproveOrder.php?action=Approve";
				}
				break;
				
			case "Submitted":
				if ($_SESSION['sn_can_approve'] == 'Y') {
					$nextstep = "Approve";
					$nextlink = "adiApproveOrder.php?action=Approve";
				}
				break;
				
			case "Approved":
				if ($ord_print == 'Y') {
					if ($_SESSION['sn_can_print'] == 'Y') {
						$nextstep = "Download";
						$nextlink = "adiHardcopyOrders.php";
					}
				} elseif ($_SESSION['sn_can_deliver'] == 'Y') {
					$nextstep = "Deliver";
					$nextlink = "adiEmailOrder.php";
				}
				break;
				
			case "Ready":
				$nextstep = "Ship/Pick Up";
				$nextlink = "adiHardcopyOrders.php";
				break;
				
			case "Pick Up":
				$nextstep = "Ship/Pick Up";
				$nextlink = "adiHardcopyOrders.php";
				break;
				
		} // end of switch
	} // end of not public user.
}

if ($err == '' && $action == 'bounced_buyer') {
	if (strlen($bouncedBuyerCAM) == 0) {
		$msg = "No CAM code provided for bounced Buyer email.\\n\\n";
		$action = '';
	
	} elseif ($bouncedBuyerCAM != 'CMI' && $bouncedBuyerCAM != "CMG") {
		$msg .= $bouncedBuyerCAM . " is not a valid code for a bounced Buyer email.\\n\\n";
		$action = '';
		
	} else {
		$HistID = HistoryAdd( $ord_id, "Bounced Buyer", "Emailed Buyer bounce notice.", 
				$_SESSION['sn_user_name'], date('Y-m-d H:i:s', time()) );
		if ($HistID > 0) {
			$success = SendEmail("BadByr", $HistID, $bouncedBuyerCAM);
			if ($success == "Success!") {
				$msg .= "The email was sent.\\n\\n";
			} else {
				$msg .= "There was a problem when sending the email.  The error was:\\n  " 
					. $success . "\\n\\n";
			}
			$action = 'reload';
			
		} else {
			$msg .= "\\nCould not add history record for bounced Buyer email.\\n"
				.	"The email was not sent.\\n\\n";
			$action = '';
		}
	}

} // end of bounced buyer

if ($err == '' && $action == "updateowner") {
	$action = '';
	$sql = "SELECT * FROM homes WHERE home_id = " . $ord_home;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err =	"Failed when retrieving new home information:<br>"
			.	"Error: " . mysqli_error($conn) . '<br>'
			.	"SQL: " . $sql;
		$action = 'cancel';
			
	} elseif (mysqli_num_rows($qry) == 0) {
		$msg = "Could not locate home with ID of " . $home_id . ".  This means that the original "
			.  "home record has been removed.  Cannot update the information.\\n\\n";
		mysqli_free_result($qry);
		
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
		if ($home_owner_last > '') {
			$newname = $home_owner_last;
			if ($home_owner_first > '') $newname .= ", " . $home_owner_first;
		} else {
			$newname = $home_owner_first;
		}
		$sql = "UPDATE orders "
			.	'SET ord_home_owner = "' . $newname . '", '
			.	'ord_home_acct = "' 	. $home_acct . '", '
			.	'ord_home_house = "' 	. $home_house . '", '
			.	'ord_home_street = "'	. $home_street . '", '
			.	'ord_home_unit = "'		. $home_unit . '", '
			.	'ord_home_city = "'		. $home_city . '", '
			.	'ord_home_state = "'	. $home_state . '", '
			.	'ord_home_zip = "'		. $home_zip	. '", '
			.	'ord_home_county = "'	. $home_county . '", '
			.	'ord_home_blocked = "'	. $home_blocked . '" '
			.	'WHERE orders.ord_id = ' . $ord_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$txt = "Failed when updating order home info:\r\n  Err: " . $mysqli_error($conn)
				.	"\r\n  SQL: " . $sql . "\r\n";
			trigger_error($txt);
			$msg = "We could not update the order with the new home information.\\n\\n"
				.	"Please advise Tech Support.\\n\\n";
		} else {
			$msg = "The home information for this order was updated.\\n\\n";
			$action = 'reload';
		}
	}
}

if ($err == '' && $action == "updaterqstr" && $ord_rqstr_id > 0) {
	$action = '';
	$notes = $ord_notes;
	if (strlen($notes) > 0) $notes .= '<br>';
	$notes .= date('m-d-Y', time()) . " - " . $_SESSION['sn_user_name'] 
		. " updated Requestor info from user data.";
	$sql = "UPDATE orders INNER JOIN users ON user_id = ord_rqstr_id SET "
		.	"ord_rqstr_name = CONCAT(user_first, ' ', "
		.		"IF(user_middle > '', CONCAT(user_middle, ' '), ''), user_last, "
		.		"IF(user_gen > '', CONCAT(', ', user_gen), '')), "
		.	"ord_rqstr_company = user_company, "
		.	"ord_rqstr_phone = user_phone_pri, "
		.	"ord_rqstr_email = user_email, "
		.	'ord_notes = "' . $notes . '" '
		.	"WHERE ord_id = " . $ord_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = "Update of requestor information failed:\r\n  Err: " . $mysqli_error($conn)
			.	"\r\n  SQL: " . $sql . "\r\n";
		trigger_error($txt);
		$msg = "Could not update this order with the changed requestor information.\\n\\n"
			.  "Please advise Tech Support.\\n\\n";
	} else {
		$msg = "The Requestor information for this order was updated.\\n\\n";
		$hist = HistoryAdd($ord_id, 'Manual Changes', 'Updated requestor info', 
			$_SESSION['sn_user_name'], date('Y-m-d H:i:s', time()), 0, -1);
		
		if (strlen($ord_rqstr_email) == 0) {
			global $highest_status_allowed, $new_status, $new_status_next, $new_payment_received, 
				$new_due_date, $cancelled_status, $missing_emails, $siteroot;
			StatusSet($ord_id, "Order Info", true);
			if ($ord_status == "On Hold" && $new_status != "On Hold") {
				$msg .= "The Hold on the order for bad requestor email was released.\\n\\n";
				// SendEmail() adds the Hold Released history record if it is not there.
				$em = SendEmail('Rel', $ord_id, 'Bounced requestor email.', '', 'N', 'OrderInfo');
				if ($em == 'Success!') $msg .= "Those involved with this order were notified by email.\\n\\n";
				else $msg .= "THE EMAIL TO THE USERS FAILED.\\n\\n";
			} elseif ($ord_status == "On Hold" && $new_status == "On Hold") {
				$msg .= "This order remains on Hold.\\n\\n";
			}
		}
		$action = 'reload';
	}
}

if ($err == '' && $action == "removehold" && $ord_cc_charge == '') {
	// Create the variables array
	// Amount is not needed by Authorize.net for Voids, only the trans ID.	
	// The other fields are used by pfp_data table update in ProcessCardTransaction.

	// Get the amount for the void.
	$sql = 'SELECT pfp_amt FROM pfp_data WHERE pfp_ord = ' . $ord_id 
		. ' AND pfp_pnref = "' . $ord_cc_hold . '";';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Query for amount of pre-auth failed.\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n");
		$pfp_amt = $ord_fee_total;
	} elseif (mysqli_num_rows($qry) == 0) {
		trigger_error("Did not find a pre-approval with trans ID " . $ord_cc_hold);
		mysqli_free_result($qry);
		$pfp_amt = $ord_fee_total;
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
	}
	$vals = array();
	$vals['ord_id']		= $ord_id;
	$vals['origid']		= $ord_cc_hold;
	$vals['trxtype'] 	= "V";
	$vals['amt']		= $pfp_amt;
	$vals['comment2'] 	= "Voided pre-authorization.";
	$voidid = '';	

	$results = ProcessCardTransaction($vals, $cam_cc_mode, "Order Info: Remove Hold");

	if (!is_array($results)) {
		trigger_error("Card result not an array when voiding hold on order "
			. $ord_number . ":\r\n  " . $results . "\r\n");
		$msg .= "\\nThe attempt to void the pre-authorization on the credit card failed. "
			. "It will expire on its on in the next 7-10 days.\\n\\n"
			. "The previous pre-authorization was removed from the order, so new card "
			. "information will need to be entered before the order can be processed."; 
		$voidid = "(Bad return.)";
		
	} else {
		extract($results);
		if ($Transaction_Approved != "true") {
			// Void failed.
			$txt = "Void of the transaction for order " . $ord_number . " was unsuccessful:\r\n"
					. print_r($results, true);
			trigger_error($txt);

	 		$msg .= "\\nWe could not remove the pre-authorization from "
	 			. "the cardholder's account. It will expire on its own in 7-10 days.\\n\\n"
				. "The previous pre-authorization was removed from the order, so new card "
				. "information will need to be entered before the order can be processed."; 
			$voidid = "(Transaction failed.)";
			
	 	} else {
	 		$msg .= "\\nThe pre-authorization was removed from the cardholder's account.\\n"
	 			.	"New card information will need to be entered before the order can be processed.";
	 		$voidid = "Conf # " . $Transaction_Tag;
	 	}
	} // end of results was/was not an array
	
	if ($ord_status == "On Hold") {
		$ord_status_next = "Payment";
	} else {
		$ord_status_next = $ord_status;
		$ord_status = "Payment";
	}
	
	$sql = "UPDATE orders SET "
		.	"ord_payment_time = NULL, ord_due_date = NULL, ord_payment_received = 'N', "
		.	'ord_status = "' . $ord_status . '", ord_status_next = "' . $ord_status_next . '", '
		.	"ord_payor_name = '', ord_payor_company = '', ord_payor_phone = '', ord_payor_email = '', "
		.	"ord_cc_last4 = '', ord_cc_auth_code = '', ord_cc_hold = '' "
		.	"WHERE ord_id = " . $ord_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$msg .= "\\nWe could not remove the hold from the order.  Please contact Tech Support "
			. "to have it removed.\\n";
		trigger_error("Failed when updating order to remove hold information:\r\n"
			. "  Err: " . mysqli_error($conn) . "\r\n"
			. "  SQL: " . $sql . "\r\n");
		$voidid = "(orders update failed)";
	}

	// Add the history record.
	if (strlen($voidid) == 0) $voidid = "(Transaction failed.)";
	if (isset($_SESSION['sn_user_name']) && $_SESSION['sn_user_name'] > '') {
		$uname = $_SESSION['sn_user_name'];
	} else {
		$uname = "(ukn)";
	}
	
//	trigger_error("Adding history rec for void on order " . $ord_id);
	$HistID = HistoryAdd($ord_id, "Credit Card Void", $voidid, $uname, date('Y-m-d H:i:s', time()), 
		number_format($ord_fee_total * -1, 2));
	if ($HistID > 0) {
//		trigger_error("Successfully added history rec for void on order " . $ord_id);
		if(substr($voidid, 0, 1) != "(") {
//		trigger_error("Attempting void email for order " . $ord_id);

//function SendEmail($type='', $id=0, $reason='', $addrs='', $voided='N', $calledby='(unknown)', $mailed='')
			$success = SendEmail("Void", $HistID, "", "", "Y", "OrderInfo");
			if ($success == "Success!") {
				$msg .= "\\nThe Void email was sent successfully.";
				trigger_error("The email as sent successfully.");
			} else {
				trigger_error("The email as NOT sent successfully.");
				$msg .= "\\nThere was a problem when sending the Void email.\\n"
					. 'The reason given was: "' . $success . '".';
			}
		}
	} else {
		trigger_error("Failed adding history rec for void on order " . $ord_id);
		$msg .= "\\nCould not add history record for the Void.  Email was not sent.\\n";
	}
	$action = 'reload';
}

if ($err == '' && $action == "sendemail") {
	// The email sent is the normal "Acknowledgement/Receipt".
	$emailto = trim($emailto);
	while (strpos($emailto, " ") !== false) { $emailto = str_replace(" ", "", $emailto); }
	$emailto = str_replace(",", ";", $emailto);
	$ary = explode(";", $emailto);
	foreach($ary as $email) {
		if (!validEmail($email, "adiOrderInfo")) {
			$msg .= "'" . $email . "' is not a valid email address.\\n"
				. "  Reason: " . $_SESSION['sn_error'] . "\\n";
			$_SESSION['sn_error'] = '';
		}
	}
	if ($msg == '') {
		$HistID = HistoryAdd( $ord_id, "Info Email", "Emailed order info.", 
				$_SESSION['sn_user_name'], date('Y-m-d H:i:s', time()) );
		if ($HistID > 0) {
			$success = SendEmail("Info", $HistID, "info", $emailto);
			if ($success == "Success!") {
				$msg = "The email was sent.\\n";
			} else {
				$msg = "There was a problem when sending the email.  The error was: \\n\\n" . $success
					  . "\\n\\nIf the problems persists please contact Tech Support with this message.";
			}
		} else {
			$msg .= "\\nCould not add history record for Info Email.  Email not sent.\\n";
		}
	} else {
		$msg .= "\\nPlease correct the bad address and try sending the email again.\\n";
	}
	$action = '';
}

if ($err == '' && $action == "adminremind") {
	$success = SendReminder("Admin", $ord_id);
	if ($success == "Success!") {
		$msg = "The email was sent.";
	} else {
		$msg = "There was a problem when sending the email.  The error was: \\n\\n" . $success
			  . "\\n\\nIf the problems persists please contact Tech Support with this message.\\n";
	}
	$action = '';
}

if ($err == '' && $action == "escremind") {
	$success = SendReminder("Esc", $ord_id);
	if ($success == "Success!") {
		$msg = "The email was sent.\\n";
	} else {
		$msg = "There was a problem when sending the email.  The error was: \\n\\n" . $success
			  . "\\n\\nIf the problems persists please contact Tech Support with this message.\\n";
	}
	$action = '';
}

if ($err == '' && $action == "pmtremind") {
	$success = SendReminder("Rem", $ord_id);
	if ($success == "Success!") {
		$msg = "The email was sent.";
	} else {
		$msg = "There was a problem when sending the email.  The error was: \\n\\n" . $success
			  . "\\n\\nIf the problems persists please contact Tech Support with this message.\\n\\n";
	}
	$action = '';
}

if ($err == '' && $action == "capture") {
	if ($ord_cc_hold == '') {
		$msg = "There is no hold, so we cannot charge the card.\\n"
			. "Have the cardholder re-enter their info.\\n";
		$action = '';
	} elseif (!$ord_fee_balance_due > 0) {
		$msg = "There is no balance due to collect.\\n";
		$action = '';
	} else {
		$msg = "This function is not yet active.\\n";
		$action = '';
	}
}

// Count the number of instances of this page in the pages array.
$ary = $_SESSION['sn_pages'];
$x = 0;
foreach($ary as $val) {
	if (stripos($val, "adiOrderInfo.php") !== false) $x++;
}
if ($x == 1) {
	// this is the only instance in the stack.
	$_SESSION['sn_order_hold'] = 0;
} else {
	$_SESSION['sn_order_hold'] = $_SESSION['sn_order'];
}

$camname = HTMLPrep($cam_name);
$camalias = HTMLPrep($cam_alias);
$assnname = HTMLPrep($ca_name);
$homeaddr = $ord_home_house . ' ' . $ord_home_street;
if ($ord_home_unit > '') $homeaddr .= ' ' . $ord_home_unit;
$homeaddr = HTMLPrep($homeaddr);

if ($action == "cancel") {
	$lnk = PagePop();
	if (stripos($lnk, "adiInspectionInfo") !== false) $_SESSION['sn_insp'] = $ord_inspect_id;

} elseif ($action == 'lenderfields') {
	$lnk = "adiLenderFieldsList.php?ord=" . $ord_id . "&lender=" . $ord_lender_id;
	
} elseif ($action == 'nextstep') {
	$lnk = $nextlink;

} elseif ($action == "reload") {
	// don't do anything
	
} elseif ($action > '') {
	$lnk = '';
	if ($action == "cainfo") {
		$_SESSION['sn_assn'] = $ord_ca;
	 	$lnk = 'adiAssnInfo.php';
	}
//	if ($action == "cancelorder") 	$lnk = 'adiCancelOrder.php';
	if ($action == "ccpmt") {
		$lnk = "adiPaymentTerms.php?new=N";
		setcookie('cc_test', 'terms', time()+3600, "/");
		setcookie('cc_from', 'adiOrderInfo', time()+3600, "/");
	}
	if ($action == "changelender") 	$lnk = 'adiChangeOptions.php';
	if ($action == "charges")		$lnk = 'adiAdjustCharges.php?type=old&id=' . $ord_id;
	if ($action == "close")			$lnk = 'adiLogout.php';
	if ($action == "deliver") {
		if ($ord_print == "Y")		$lnk = 'adiHardcopyOrders.php';
		else						$lnk = 'adiEmailOrder.php';
	}
	if ($action == "docsinfo") {
		$aryReports = array(
			"ACCert"		=> "A",
			"CADocs"		=> "C",
			"Disclosure" 	=> "D",
			"Escrow"		=> "E",
			"Lender"		=> "L"
		);
		$r = $aryReports[$ord_report_type];
		if (strlen($ord_update_for) > 0) $r = "U" . $r; 
		$lnk = 'adiDocList.php?cam=' . $ord_cam . '&assn=' . $ord_ca . '&fltr2=' . $r;
	}
	if ($action == "download") {
		$_SESSION['sn_delID'] = $del_id;		
		$lnk = 'adiDownloadOrder.php';
	}
	if ($action == "homeinfo") { 		
		$_SESSION['sn_home'] = $ord_home;
		$lnk = 'adiHomeInfo.php';
	}
	if ($action == "inspclose") {
		$lnk = 'adiInspectionClose.php';
		$_SESSION['sn_insp'] = $ord_inspect_id;		
	}
	if ($action == "inspection") {
		$lnk = 'adiInspectionInfo.php';
		$_SESSION['sn_insp'] = $ord_inspect_id;		
	}
	if ($action == "main")			$lnk = 'adiMain.php';
	if ($action == "options")		$lnk = 'adiChangeOptions.php';
	if ($action == 'orderupdate') {
		$lnk = "adiNewOrder1.php?oldOrder=";
		if ($ord_update_for > '') $lnk .= $ord_update_for;
		else $lnk .= $ord_number;
		$_SESSION['sn_pages'] = array('adiMain.php');
		$_SESSION['sn_order'] = -1;
	}
	if ($action == "payment") {
		$lnk = "adiPaymentEntry.php";
	}
	if ($action == "prodinfo") {
		$_SESSION['sn_product'] = $ord_prod_id;
		$_SESSION['sn_product_cam'] = $ord_cam;
		$_SESSION['sn_client_name'] = $camname;
		$_SESSION['sn_client_alias'] = $camalias;
		$lnk = 'adiProductInfo.php';
	}
	if ($action == "resend") 		$lnk = 'adiEmailOrder.php';
	if ($action == "rqstrinfo") {
		$lnk = 'adiUserInfo.php';
		$_SESSION['sn_user'] = $ord_rqstr_id;
	}
}

if ($lnk > '') {
//	$txt = "Link: " . $lnk . '<br>' . print_r($_SESSION['sn_pages'], true);
//	die($txt);
	$action = "goto";
} elseif ($action != "reload") {
	$action = '';
}

mysqli_close($conn);

if ($action == "goto" && $lnk > '') {
	session_write_close();
}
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

<title>Order Info<?php echo " - " . $ord_number;?></title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>
<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var msg = "<?php echo $msg;?>";
var err = "<?php echo $err;?>";
var ut = "<?php echo $ut;?>";

if (ut == "System Admin" && err.indexOf("No order data found.") > -1) {
	var pg = "<?php echo PagePop();?>";
	if (pg == "adiMain.php") {
		alert("The order ID you entered is not valid.");
		window.location.replace(pg);
	}
}

if (!(err > '') && actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

mywindow = new Object();
mywindow.closed = true;
 
//if (msg > '') alert(msg);

function AddLender()
{
	// Add a lender form to an undelivered order.
	var ut = "<?php echo $ut;?>";
	var ce = "<?php if ($can_edit) echo 'Y'; else echo 'N';?>";
	
	if (ut == "Public User") {
		var txt = "Please contact management to add a custom lender form to your order.";
	} else if (ce == "N") {
		var txt = "You are not authorized for this activity.  See your supervisor if you have questions.";
	} else {
		var txt = "To add a custom lender form to this order, click 'Change Order Options', below.";
	}
	alert(txt);
}

function AddLenderDelivered()
{
	// Add a lender form to a delivered order.  This can only be done if
	//	order was paid by credit card and order is less than 30 days old.
	
	// Should not be here if employee with can_edit = "N".
	
	// Test for order date.
	var dt = "<?php echo date('m/d/Y', strtotime($ord_entered_time));?>";
	var ordDate = new Date(dt);
	var nowDate = new Date();
	var lapse = nowDate - ordDate;
	lapse = lapse/1000/60/60/24;

	if (lapse > 30) { 
		alert("This order is more than 30 days old so you cannot request a custom lender form based upon this order. If one is still required, a new order must be entered.");
		return;
	}
	
	var pmt = "<?php echo $ord_payment_method;?>";
	if (!(pmt == "Credit Card")) {
		alert("A custom lender form can only be added to a delivered order if the order was paid by credit card.");
		return;
	}
	
	// open proper form as pop-up.
	var url = "adiLenderAdd.php?x=0";
	var opts = "status=0, toolbar=0, location=0, menubar=0, directories=0, resizable=1, scrollbars=1, height=500, width=1025";
	mywindow = window.open(url, "mywindow", opts);
	mywindow.moveTo(100,100); 
	return;
}

function AdminFee()
{
	var opts = "status=0, toolbar=0, location=0, menubar=0, directories=0, resizable=1, scrollbars=1, height=600, width=900, top=50, left=250";
	var url = "adiAdminFeeClose.php?id=<?php echo $ord_id;?>";
	adminwindow = window.open(url, "adminwindow", opts);
}

function BadEmail()
{
	var opts = "status=0, toolbar=0, location=0, menubar=0, directories=0, resizable=1, scrollbars=1, height=600, width=550, top=50, left=250";
	var url = "adiBadEmails.php?x=0";
	bademails = window.open(url, "emailswindow", opts);
}

function BouncedBuyer(byrcam)
{
	if (byrcam == undefined) {
		alert('No CAM code provided.');
		return;
	}
	if (byrcam == 'CMI' || byrcam == 'CMG') {
		// it's OK
	} else {
		alert('Invalid CAM code.');
		return;
	}
	
	if (!(confirm("Send bounced buyer email?"))) {
		return;
	}
	
	document.getElementById('bouncedBuyerCAM').value = byrcam;
	SubmitIt('bounced_buyer');
}

function CancelOrder()
{
	var ut = "<?php echo $ut;?>";
	var uid = "<?php echo $un;?>";
	var rqs = "<?php echo $ord_rqstr_id;?>";
	var linkedhere = <?php if ($linkedhere) echo "true"; else echo "false";?>;
	var txt = '';
	var status = "<?php echo $ord_status;?>";
	var paid = <?php if ($ord_fee_paid < 0) echo "true"; else echo "false";?>;
/*
	if (!(ut == "Public User")) {
		StatusChange();
		return;
	}
*/
	if (linkedhere) {
		txt = "You must be logged into your account to request order cancellation.";
		alert(txt);
		return;
	} else if (ut == "Public User") {
		if (!(uid == rqs)) {
			alert("Only the person who placed the order may cancel it.");
			return;
		} else if (status == "Cancelled") {
			alert("This order has already been cancelled.");
			return;
		} else if (paid || (status != "New" && status != "Payment")) {
			alert("Contact management to have your order cancelled.");
			return;
		}
	} 
	
	// open proper form as pop-up.
	var caname = "<?php echo $assnname;?>";
	var homeaddr = "<?php echo $homeaddr;?>";
	var ordnum = "<?php echo $ord_number;?>";
	var ordid = "<?php echo $ord_id;?>";
	var status = "<?php echo $ord_status;?>";
	
	var url = "adiCustomerCancel.php?id=" + ordid + "&ordnum=" + ordnum + "&assn="
		+ caname + "&home=" + homeaddr + "&status=" + status;
	var opts = "status=0, toolbar=0, location=0, menubar=0, directories=0, resizable=1, scrollbars=1, height=600, width=650";
	mywindow = window.open(url, "mywindow", opts);
	mywindow.moveTo(100,100); 
	return;

}

function ChangeBuyer()
{
	var opts = "status=0, toolbar=0, location=0, menubar=0, directories=0, resizable=1, scrollbars=1, height=590, width=750";
	mywindow = window.open("adiBuyerChange.php?x=0", "mywindow", opts);
	mywindow.moveTo(300, 75); 
}

function Download()
{
	SubmitIt("download");
}

function CC_Transactions()
{
	var ord = "<?php echo $ord_id;?>";
	var opts = "status=0, toolbar=0, menubar=0, resizable=1, scrollbars=1, height=500, width=1100, top=100, left=100";
	mywindow = window.open("adiPayeezyTransactions.php?oid=" + ord, "mywindow", opts);
}

function EditNotes()
{
	var opts = "status=0, toolbar=0, location=0, menubar=0, directories=0, resizable=1, scrollbars=1, height=725, width=600";
	mywindow = window.open("adiNotesEdit.php?x=0", "mywindow", opts);
	mywindow.moveTo(50, 200); 
}

function EmailPage()
{
	var em1 = "<?php echo $ord_rqstr_email;?>";
	var em2 = "<?php echo $ord_ship_email;?>";
	var em3 = "<?php echo $ord_payor_email;?>";
	var em4 = "<?php echo $ord_addl_emails;?>";
	
	var ptxt = "Enter the email address(es) to receive a copy of this order's information. \n\nWhen finished, "
			+ "click OK. Click Cancel to abort. \n\n";
	var etxt = em1;
	if (em2 > '' && !(em2 == em1)) etxt += "; " + em2;
	if (em3 > '' && !(em3 == em1)) etxt += "; " + em3;
	if (em4 > '' && !(em4 == em1)) etxt += "; " + em4;

	var emails = prompt(ptxt, etxt);
	if (emails != null && emails > '') {
		document.getElementById('emailto').value = emails;
		if (emails > '') SubmitIt('sendemail');
	}	
		
}

function EnterRefund()
{
	var url = "adiOrderRefund.php?x=0";
	var opts = "status=0, toolbar=0, location=0, menubar=0, directories=0, resizable=0, scrollbars=1, height=550, width=600";
	mywindow = window.open(url, "mywindow", opts);
	mywindow.moveTo(350, 125); 
}

function InspAssign()
{
	var insp = "<?php echo $ord_inspect_id;?>";
	var url = "adiInspectionAssign.php?insp=" + insp;
	var params = "toolbar=0, location=0, directories=0, status=0, menubar=0, scrollbars=1, resizable=1, " +
				 "width=500, height=350, top=200, left=400"; 
	window.open(url, "Assign", params);
}

function MissingDraft()
{
	var action = "<?php echo $ord_status;?>";
	if (action == "Submitted") {
		alert("To re-create the draft, "
			+ "change the order status back to 'New' and submit the order again.");
	} else {
		alert("Drafts should only apply to orders with a status of 'Submitted'. "
			+ "Please advise Tech Support that you are seeing the 'Missing Draft' message.");
	}
}

function NextStep()
{
	var lnk = "<?php echo $nextlink;?>";
	if (lnk > '') {
		window.location.replace(lnk);
	} else {
		alert('Missing link for NextStep().  Advise Tech Support.');
	}
}

function OrdersThisHome()
{
	var url = "adiHomeOrders.php?home=<?php echo $ord_home . '&ord=' . $ord_id;?>"
	var params = "toolbar=0, location=0, directories=0, status=0, menubar=0, scrollbars=1, resizable=1, " +
				 "width=700, height=350, top=200, left=400"; 
	window.open(url, "OtherOrders", params);
}

function PrintPage()
{
	alert("For best results, select Landscape orientation.");
	window.print();
}

function RefundCC()
{
	alert("This feature is not yet active.");
	return;
	var txt = "Process the credit card refund?";
	if (confirm(txt)) SubmitIt('ccrefund');
}

function RemoveHold()
{
	var amtpaid = <?php echo $ord_fee_paid;?>;
	var holdid = "<?php echo $ord_cc_hold;?>";
	var cgeid = "<?php echo $ord_cc_charge;?>";
	var pmttime = "<?php echo $ord_payment_time;?>";
	var remove = '';
	
	if (!(holdid > '')) {
		alert("There is no hold to remove.");
		return;
	}
	if (cgeid > '') {
		alert("The hold on this order has aleady been 'captured' (paid).  You cannot remove it. \n");
		return;
	}
	if (!(pmttime > '')) {
		alert("There is no hold date to use to see if the hold can be removed.\n\n"
			+ "PLEASE ADVISE TECH SUPPORT OF THIS PROBLEM.");
		return;
	}

/*
	12/2/2022 - attempt void even if old date	
	<?php
		if (!GoodDate($ord_payment_time)) {
			echo 'remove = "N";';
		} elseif (date('Y-m-d', strtotime($ord_payment_time)) != date('Y-m-d', time())) {
			echo 'remove = "C";';
		} else {
			echo 'remove = "Y";';
		}
	?>
	
	if (remove == "N") {
		alert("The date the hold was done is invalid so we cannot remove the hold.\n\n"
			+ "PLEASE ADVISE TECH SUPPORT OF THIS PROBLEM.");
		return;
	}
	
	if (remove == "C") {
		var txt = "The 'hold' on the cardholder's account cannot be removed because it was "
			+ "done prior to today. It will expire on its own 7-10 days after the date the hold "
			+ "was done.\n\n"
			+ "If you click OK, we will simply remove the credit card "
			+ "information from this order so that new payment information can be entered. "
			+ "Click Cancel to abort.\n";
	} else {
		var txt = "If you click OK, we will attempt to 'void' the hold placed on the card earlier "
			+ "today and reset the order so that new payment information may be entered.\n\n"
			+ "Click Cancel to abort.\n";
	}
*/	
	var txt = "If you click OK, we will attempt to 'void' the pre-authorization for the credit card "
		+ "and reset the order so that new payment information may be entered.\n\n"
		+ "Click Cancel to abort.\n";
		
	if (confirm(txt)) SubmitIt('removehold');
}

function RemoveMiscDoc()
{
	if (confirm("Are you sure?\n\nClick 'OK' to remove the Special Document from the order.\n"
			+ "Click 'Cancel' to leave the document included.")) {
		SubmitIt("removemiscdoc");
	}
}

function ResendWelcomeEmail()
{
	if (confirm("Verify/Update Buyer information, then click OK to send the email. Click Cancel to abort.")) {
		SubmitIt('welcomeemail');
	}
}

function ShowHide(ele)
{
	var admin = "<?php if ($admin) echo 'Y'; else echo 'N';?>";
	
	if (document.getElementById(ele).style.display == "none") {
		document.getElementById(ele).style.display = "";
		document.getElementById(ele).className="printit";
		if (ele == "chgsRow" && admin == "Y") {
			document.getElementById('billedRow').style.display = "";
		}
		
	} else {
		document.getElementById(ele).style.display = "none";
		document.getElementById(ele).className="noprint";
		if (ele == "chgsRow") {
			document.getElementById('billedRow').style.display = "none";
		}
	}
}

function ShowHideOrder(cngto)
{
	if (cngto == undefined) cngto = "Hide";
	
	if (cngto == "Hide") {
		var txt = "Hide This Order?\n\n"
				+ "Hiding an order will prevent it from being displayed in default lists.\n\n"
				+ "If you still wish to hide this order, click OK.  Click Cancel to abort.";
		if (confirm(txt)) SubmitIt("Hide");
	} else {
		SubmitIt("Show");
	}
}

function StatusChange()
{
	var hgt = 675;
	var hdc = "<?php echo $ord_print;?>";
	var ins = "<?php echo $ord_inspect;?>";
	if (hdc == "Y") hgt += 50;	
	if (ins == "Y") hgt += 25;
	var url = "adiStatusChange.php?x=0";
	var opts = "status=0, toolbar=0, location=0, menubar=0, directories=0, scrollbars=1, "
			+  "height=" + hgt + ", width=525";
	mywindow = window.open(url, "mywindow", opts);
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	// there are no controls to re-enable.
	document.adiOrderInfo.submit();
}

function UncancelOrder()
{
	alert("This function not yet available.");
/*
	Edit orders record.
	Delete(?) cancelled orders_history record.
	Restore ord_fee_xx fields
	Restore share fields.
*/
}

function UncloseOrder()
{
	var txt = "If you click OK, the closing for this order will again be flagged as 'Pending' "
			+ "and the admin fee received date/not closing date will be cleared. If the order "
			+ "was previously hidden, it will be unhidden. \n\n"
			+ "Click Cancel to abort.";
	if (confirm(txt)) {
		SubmitIt('adminreverse');
	} 
}

function Update(type, ordnum)
{
	document.getElementById("update").value = ordnum;
	SubmitIt('update');
}

function UpdateOwner()
{
	var txt = "Click OK to update this order with the home's current information in ResaleDocPro.  \n\n"
			+ "If you have not already entered the new information in the ResaleDocPro home record, "
			+ "you should click 'Cancel' and do so by clicking the 'Home/Unit' link. \n\n"
			+ "IF THE HOME SELECTED IS TOTALLY NOT THE CORRECT ONE, YOU SHOULD "
			+ "USE THE  'Change Order Options'  LINK TO SELECT THE CORRECT HOME.\n";

	if (confirm(txt)) SubmitIt('updateowner');
}

function UpdateRqstr()
{
	var r = <?php echo $ord_rqstr_id;?>;
	var s = "<?php echo $ord_status;?>";
	if (r < 1) { 
		if (s == "Delivered" || s == "Cancelled") {
			var txt = "You cannot change the requestor information for an order that "
				+ "has been " + s + ".";
			if (s == "Delivered") {
				txt = txt + " Change the status to 'New', make the change, then "
					+ "re-deliver the order.";
			}
			alert(txt);
		} else {
			SubmitIt('options');
		}
	} else {
		var em = "<?php echo $ord_rqstr_email;?>";
		var txt = "Click OK to update this order with the requestor's current information. \n\n";
		if (em > '') {
			txt = txt + "If you have not already entered the new information in the user record, "
				+ "you should click 'Cancel' and do so by clicking the 'Requestor' link.";
		} else {
			txt = txt + "Do NOT click OK if you have not corrected the bad Requestor email address!";
		}		
		if (confirm(txt)) SubmitIt('updaterqstr');
	}
}

function UploadBlankLender()
{
	var url = "adiLenderAdd.php?x=0";
	var atr = "width=800, height=655, screenX=100, left=100, screenY=50, top=50, scrollbars=yes, toolbar=no, location=no, directories=no, status=no, menubar=no, copyhistory=no, resizable=yes";
	var test = window.open(url, "newform", atr);	
}

function UploadForm(type)
{
	if (!(type > '')) {
		alert("Missing form type.  Cannot upload.  Please advise Tech Support.");
		return;
	}
	
	var status = "<?php echo $ord_status;?>";
	if (type == "L") {
		if (!(status == "Approved")) {
			if (confirm("If you have not already approved the order, you should do so and use the "
				+ "info on the standard lender report to complete manual lender form. This will "
				+ "assure consistency between the reports.\n\n"
				+ "Click OK to continue with the upload or Cancel to abort.\n")) {
				// keep going
			} else {
				return;
			}
		}
	}
	
	var url = "adiFormUpload.php?type=" + type;
	var lnk = '';
	if (type == "B") {
		var complt = "<?php if ($complink > '') echo 'Y'; else echo 'N';?>";
		var status = "<?php echo $ord_status;?>";
		
		if (complt == 'Y') {
			var txt = "ARE YOU SURE?\n\n"
					+ "If you replace the blank form, the completed form will be deleted from the order";
			if (status == "Delivered" || status == "Refund Due") {
				txt = txt + " and the order status will be set to 'Approved'. You will need to complete "
					+ "and upload the new form, then re-deliver the order.\n";
			} else {	
				txt = txt + ".";
			}
			txt = txt + "\n\nClick OK to continue or Cancel to keep the existing completed form.";
			if (!(confirm(txt))) return;
		}
		lnk = "<?php echo '-1';?>";
		
	} else if (type == "L") {
	 	lnk = "<?php echo $complink;?>";
	} else if (type == "I")	{
		lnk = "<?php echo $insplink;?>";
	} else {
		lnk = "<?php echo $misclink;?>";
	}
	var atr = "width=775, height=600, screenX=100, left=100, screenY=50, top=50, scrollbars=yes, "
			+ "toolbar=no, location=no, directories=no, status=no, menubar=no, copyhistory=no, resizable=yes";
	var test = window.open(url, "newform", atr);	
}

function ViewDnlds(del)
{
	if (!(del > 0)) {
		alert("Sorry, no delivery ID.");
		return;
	}
	var atr = "width=720, height=500, screenX=100, left=100, screenY=50, top=50, scrollbars=yes, "
			+ "toolbar=no, location=no, directories=no, status=no, menubar=no, copyhistory=no, "
			+ "resizable=yes";
	var url = "adiClickHistory.php?del=" + del;
	var clicks = window.open(url, "clicks", atr);	
}

function ViewEditRqstr()
{
	var txt = "IMPORTANT!\n\n"
			+ "If the Requestor is totally the wrong person, you should contact Tech Support for assistance. "
			+ "Do NOT change a user's record to be another person.\n\n"
			+ "If you change the Requestor's email address you MUST notify them of the change or they will "
			+ "not be able to log in.\n\n"
			+ "Click OK to continue to the Requestor's page or Cancel to stay here.\n";
	if (confirm(txt)) { 
		SubmitIt('rqstrinfo');
	}
}

function ViewEmails()
{
	var ord = "<?php echo $ord_id;?>";
	var atr = "width=700, height=500, screenX=100, left=100, screenY=50, top=50, "
			+ "toolbar=0, location=0, directories=0, status=0, menubar=0, copyhistory=0, "
			+ "resizable=1, scrollbars=1";
	var url = "adiEmailHistory.php?ord=" + ord;
	var emails = window.open(url, "emails", atr);	
}

function ViewLenderData()
{
	var comp = "<?php echo $ord_status;?>";
	
	if (comp == "Delivered") {
		txt = "NOTE! There will be differences between what the Lender Data shows NOW, not what "
			+ "it was at the time the report was generated. You should view the reports to see "
			+ "what was sent to the customer.";
		alert(txt);
	}
	
	SubmitIt('lenderfields');
}

function ViewPDF(rpt)
{
	var comp = "<?php echo $ord_status;?>";
	var sbmt = "<?php echo $cam_use_submit_step;?>";
	var txt = '';
	
	if (!(ut == "Public User") && rpt == "manual") {
		if (comp == "New") {
			if (sbmt == "Y") {
				txt = "You should submit the order before completing the manual lender form.  That way, "
					 + "you will have the most current data.";
			} else {
				txt = "You should approve the order before completing the manual lender form.  That way, "
					 + "you will have the most current data.";
			}
		} else if (comp == "Payment") {
			txt = "You may want to wait until the order is paid to complete the manual form.";
		}
		if (txt > '') alert(txt);
	}

	var url = '';
	if (rpt == 'draftrpt')	url = "<?php echo $rptdraftlink;?>";
	if (rpt == 'report') 	url = "<?php echo $rptlink;?>";
	if (rpt == 'manual')	url = "<?php echo $blanklink;?>";
	if (rpt == 'lender') 	url = "<?php echo $lendlink;?>";
	if (rpt == 'draftlend') url = "<?php echo $lenddraftlink;?>";
	if (rpt == 'completed')	url = "<?php echo $complink;?>";
	if (rpt == 'misc')		url = "<?php echo $misclink;?>";
	if (rpt == 'inspect')	url = "<?php echo $insplink;?>";
	if (rpt == 'zip')		url = "<?php echo $ziplink;?>";
	if (url > '') {
		var rand = Math.floor((Math.random() * 1000) + 1);
		url += "?r=" + rand;
		var opt = "status=0, menubar=1, toolbar=0, width=800, height=600, "
				+ "scrollbars=1, resizable=1";
		window.open (url, "doc" + rand, opt);
	}
}

</script>


<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">

table.embedded
{
	width:100%; 
	border-style:none; 
}
td
{
	border-width:1px; 
	border-style:inset;
	border-color:black;
	padding:3px; 
	border-spacing:0px;
}
td.plain
{
	border-style:none;
	padding:0px
}

a.ani { color:rgb(#a00000); text-decoration:none }
a.ani:hover { color:rgb(#a00000); font-weight:bold; font-size:105%; text-decoration:underline }

</style>

</head>
<body>
<div class="container">

<form name="adiOrderInfo" action="adiOrderInfo.php" method="post">

<?php
	PageHeader("Order Information");
	if ($err > '') {
		$txt = $err; // save for trigger_error
		if ($linkedhere) {
			$txt = '<div style="margin-top:10px; margin-left:15px"><span class="medblue">'
				. 'The link you used to access this page is invalid.</span><br><br>'
				. 'If you clicked a link in an email you received from ResaleDocPro, please forward that '
				. 'email to support@resaledocpro.com.  Include your contact information so '
				. 'that we can assist you.<br><br>'
				. 'If you used a link you received from someone else, ask them to '
				. 'send it again, being sure that they send the entire link. It should end in a '
				. 'group of numbers.<br><br>'
				. '<a href="javascript: window.location.replace(' . "'adiLogout.php'" . ')">Exit</a>'
				. '</div>';
		} else {
			$txt = '<div style="margin-top:10px; margin-left:15px">'
				. '<span style="color:red; font-size:140%; font-weight:bold">'
				. 'An error has occurred.</span><br><br>'
				. "If the problem persists, please contact Tech Support at (877) 278-5188.<br><br>"
				. '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>'
				. '</div>';
		}
		
		$err = str_ireplace("<br>", "PHP_EOL", $err);
		
		$err .= "\r\n  User: ";
		if (!isset($_SESSION['sn_user_id'])) $err .= "(no session var)";
		else $err .= $_SESSION['sn_user_id'];
		
		$err .= "  CAM: ";
		if (!isset($_SESSION['sn_orders_cam'])) $err .= "(no session var)";
		else $err .= $_SESSION['sn_orders_cam'];
		
		$err .= "  Page Log: ";
		if (!isset($_SESSION['sn_pages'])) 		$err .= "(no session var)";
		elseif (count($_SESSION['sn_pages']) == 0)	$err .= "(no elements)";
		else {
			foreach($_SESSION['sn_pages'] as $i => $v) {
				$err .= "\r\n  [" . $i . "] => " . $v;
			}
		}
		$err .= "\r\n";
		trigger_error($err);
		die($txt);
	} // end of err > ''
?>

<input type="hidden" name="action" 	id="action"	value="<?php echo $action;?>" />
<input type="hidden" name="update" 	id="update" />
<input type="hidden" name="status"	id="status" value="" />
<input type="hidden" name="emailto" id="emailto" value="" />
<input type="hidden" name="bouncedBuyerCAM" id="bouncedBuyerCAM" value="<?php echo $bouncedBuyerCAM;?>" />

<!-- These are needed for processing refunds -->
<input type="hidden" name="ord_fee_balance_due" id="ord_fee_balance_due" 
	value="<?php echo $ord_fee_balance_due;?>" />
<input type="hidden" name="ord_fee_paid" id="ord_fee_paid" 
	value="<?php echo $ord_fee_paid;?>" />
<input type="hidden" name="ord_cc_hold" id="ord_cc_hold" 
	value="<?php echo $ord_cc_hold;?>" />
<input type="hidden" name="ord_cc_charge" id="ord_cc_charge" 
	value="<?php echo $ord_cc_charge;?>" />
<input type="hidden" name="ord_cc_auth_code" id="ord_cc_auth_code" 
	value="<?php echo $ord_cc_auth_code;?>" />

<table style="border-style:none; width:99%; margin-top:5px">
	<tr><?php
if ($camname > '') { ?>		
    	<td class="plain largerblue" style="padding-left:2px"><?php 
    		if ($cam_offices > '') echo $camalias;
    		else echo $camname;?>
    	</td><?php
} else { ?>
		<td class="plain">&nbsp;</td><?php
} ?>
        <td class="plain" style="float:right; text-align:right; font-size:smaller"><?php
			if (GoodDate($ord_last_update)) {
				echo "Last updated " . date('M j, Y H:i:s', strtotime($ord_last_update));
			} else {
				echo '&nbsp;';
			} ?>
		</td>
    </tr>
</table>

<table style="width:99%; border-style:none; text-align:center; margin-top:10px; margin-bottom:10px">
    <tr>
<?php
    if ($p_user && $nolinks)	$w = "50%";
    elseif ($p_user)			$w = "33%";
    elseif ($nolinks)			$w = "25%";
    else 						$w = "20%"; 
?>
    	<td class="plain" style="width:<?php echo $w;?>"><?php
    		if ($closelink) { ?> 
	        	<a class="ani" href="javascript: SubmitIt('close')">Close This Page</a><?php
			} else { ?>
	        	<a class="ani" href="javascript: SubmitIt('cancel')">Back</a><?php 
			} ?>
        </td>
                
        <td class="plain" style="width:<?php echo $w;?>">
        	<a class="ani" href="javascript: ShowHide('chgsRow')">Show/Hide Charges</a>
        </td>
<?php 	
	if (!$p_user) { ?>
        <td class="plain" style="width:<?php echo $w;?>">
        	<a class="ani" href="javascript: ShowHide('histRow')">Show/Hide History</a>
        </td>
        <td class="plain" style="width:<?php echo $w;?>">
        	<a class="ani" href="javascript: ShowHide('notesRow')">Show/Hide Notes</a>
        </td><?php
    }
    if (!$nolinks) { ?>
		<td class="plain" style="width:<?php echo $w;?>">
            <a class="ani" href="javascript: SubmitIt('main')">Main Menu</a>
        </td><?php 	
    } 
?>   
    </tr>
</table>

<table style="width:99%; border-style:solid; border-width:1px; margin-top:5px">
	<tr>
    	<td style="width:150px">Order Number</td>
        <td><b><?php 
			echo $ord_number; ?>&nbsp;&nbsp;</b><span style="font-size: smaller"><?php
			if ($ord_report_version == 0) {
				echo '(New)';
			} else {
				echo '(Ver. ' . $ord_report_version . ')';
			} ?></span>
        </td>
        <td colspan="2"><?php
        	
			$updatesOffered = $prod_update_offer == "Y";
			$updatesApply	= $updatesOffered && $ord_status == "Delivered"  
								&& GoodDate($ord_delivered_time);
								
			// CWD doesn't allow updates beyond 180 days.
			$updatesExpired = false;
		
			if ($updatesApply) {
				$mydate = date('Y-m-d', strtotime($ord_delivered_time 
					. " + 181 days"));
				$updatesExpired = strtotime($mydate) < time();
				
				if (!$updatesExpired) {
					$mydate = date('Y-m-d', strtotime($ord_delivered_time . " + " 
						. ($prod_update_days + 1) . " days"));
					$updatesExpired = strtotime($mydate) < time();
				}
			}
			
			// Updated by and update of should show even if updates are no longer offered.		
        	if ($ord_update_for > '') { ?>
				Update of order&nbsp;
     			<a href="javascript: Update('of', '<?php echo $ord_update_for;?>')"><?php 
					echo $ord_update_for;?></a><?php
                
			} elseif (count($aryUpdates) > 0) {
				foreach($aryUpdates as $idx => $ary) {
					echo 'Updated ' . date('M d, Y', strtotime($ary['ord_entered_time'])) 
						. '&nbsp;by&nbsp;';?>
                	<a href="javascript: Update('by', '<?php echo $ary['ord_number'];?>')"><?php 
					echo $ary['ord_number'];?></a><?php
					if ($ary['ord_status'] == "Cancelled") echo '&nbsp;&nbsp;(Cancelled)';
					elseif ($ary['ord_status'] != "Delivered") echo '&nbsp;&nbsp;(Pending)';
					if ($idx < (count($aryUpdates) - 1)) echo '<br>';
				}
			} else {
				echo '&nbsp;';
			}
/*
			} elseif (!$updatesOffered) {
				echo '&nbsp;';
				
			} elseif ($cancelled) {
				if ($updatesApply) { ?>
					<span style="font-size:smaller">(You cannot update a cancelled order.)</span><?php
				} else {
					echo '&nbsp;';
				}
				                
			} elseif ($updatesExpired) { ?>
				<i>The update period for this order has expired.</i><?php

			} elseif ($updatesOffered && $ord_status == "Delivered") {
				if ($nolinks && $p_user) {
					echo '<i>An update for this order may be entered by <a href="';
					echo $softURL;
					echo '/adiLogin.php">logging into ResaleDocPro.</a></i>.';
				} elseif ($nolinks) {
					echo '<i>An update for this order may be entered on the Main Menu page.</i>';
				} else {
					echo '<i>To order an update for this report, click the link at right.</i>';
				}
			} else {
				echo '&nbsp;';
			} 
*/
 		?>
        </td>
        
        <td style="text-align:center; width:200px"><?php
        	// don't allow update of an update
			if ($nolinks && $p_user) {
				echo '&nbsp;';
				
			} elseif ($updatesOffered && !$updatesExpired && $ord_status == "Delivered") {
				echo '&nbsp;';
/*
				?><a href="javascript: SubmitIt('orderupdate')"><?php 
				if (count($aryUpdates) > 0) echo "Order Another Update";
				else echo "Order An Update";
				?></a><?php
*/
				
			} elseif (!$p_user && $ord_status == "Submitted") {
				// a draft copy is present
				if ($ord_lender_id > 0) $txt = "Create New Drafts";
				else $txt = "Create A New Draft"; ?>
				<a href="javascript: window.location.replace('adiApproveOrder.php?action=Submit')"><?php
					echo $txt;?></a><?php
					
 			} else {
				echo '&nbsp;';
			} ?>
        </td>
    </tr>
    
    <tr>
        <td><?php
        	if ($ut == 'System Admin') { ?>
        		<a href="javascript: SubmitIt('prodinfo')">Report Type</a><?php
        	} else { ?>
        		Report Type<?php
        	} ?>
        <td><?php
        	if ($ord_update_for > '') echo "Updated ";
        	echo $prod_display_name; ?>
        </td>
        <td colspan="2">
			<?php
				$formstext = '';
				if ($p_user) {
					$formstext = $prod_description;
					// SPECIAL FOR CMG Disclosure Updates
					if ($ord_cam == 492 && $ord_report_type == "Disclosure"
					 		&& $ord_update_for > '') {
					 	if (strpos($formstext, "<i>") !== false) {
					 		$formstext = substr($formstext, 0, strpos($formstext, "<i>"));
					 	}
					}
					if ($ord_adden_id > 0) $formstext .= "<br>Includes " . $adden_name . ".";
					
				} else {
					if ($ord_adden_id > 0) $formstext .= "Includes " . $adden_name . ".<br>";
					if (($ut == "System Admin" 
							|| stripos($_SESSION['sn_user_email'], "resaledocpro.com") !== false)
					 && $ord_lender_id > -1) {
						$formstext .= '<a href="javascript: ViewLenderData()">View Lender Data</a>';
						
					} elseif ($ord_lender_id > -1 && $ord_status != "Delivered") {
						$formstext .= '<a href="javascript: ViewLenderData()">View Lender Data</a>';
					}
				}
				if ($formstext == "") $formstext = "&ensp;"; 
				echo $formstext;
			?>
        </td>
        <td style="text-align:center"><?php
        	if ($p_user) {
        		if ($cancelled) {
        			echo "&nbsp;";
        		} elseif ($expired) { 
        			echo '&nbsp;';
				} elseif ($ziplink > '') { ?>
					<a href="javascript: ViewPDF('report')">View Report</a><?php
				} elseif (strlen($ord_archive_file) > 0) { ?>
					(Archived)<?php
				} else {
					echo '&nbsp;';
        		}
        		
           	} elseif (strlen($ord_archive_file) > 0) { 
            		if ($ut == "System Admin") echo $ord_archive_file . ' Archive';
            		else echo '(Archived)';			
            		
            } elseif ($delivered || $ord_status == "Downloaded" || $ord_status == "Printed" 
						|| $ord_status == "Pickup" || $ord_status == "Ready") {
				if ($rptlink > '') { ?>
					<a href="javascript: ViewPDF('report')">View Report</a>&nbsp;&nbsp;<?php
	        		if ($ziplink > '') { ?>
	            		<a href="javascript: ViewPDF('zip')">.Zip File</a><?php
		            } else { ?>
						<span style="color:red; font-weight:bold">Missing Zip File!</span><?php
		            }
	            } else { ?>
					<span style="color:red; font-weight:bold">Missing Report!</span><?php
            	}
				
			} elseif ($ord_status == "Approved" || $ord_status == "Pick Docs") {
				if ($rptlink > '') { ?>
					<a href="javascript: ViewPDF('report')">View Report</a><?php
				} else { ?>
				
					<span style="color:red; font-weight:bold">Missing Report!</span><?php
				}
			
			} elseif ($ord_status == "Submitted") {
				if ($rptdraftlink > '') { ?>	
					<a href="javascript: ViewPDF('draftrpt')">View Report Draft</a><?php
				} else { ?>
					<a style="color:red" 
						href="javascript: MissingDraft()">Missing Draft!</a><?php
				}
			} else { ?>
				<span style="font-size:80%">(Not yet generated.)</span><?php
			} ?>
        </td>
    </tr>
    
<?php
	if ($ord_report_type == "Lender") {
	
		/* There are 2 differents types of custom lender forms:
				Manual: Form is uploaded, completed by hand, then scanned.
				Auto Lender Form: Special PDFs with data from ResaleDocPro + data
					typed in by client on the Approve Order page. 
					
			Provided that an order hasn't been cancelled and is not more than
				30 days old, a custom form can be added to an order after it 
				has been delivered.
				
			Each type requires different cells and info in this line.
		*/
			
		// Set var for changing lender form info.
		$lendedit = !$nolinks && ($admin || $ut == "Submitter" || $ut == "Approver"); ?>
		
        <tr><?php
        	
		if ($ord_lender_id < 0) { ?>
        	<td>Custom Lender Form</td>        	
        	<td>(none)</td><?php
        	if ($nochanges) { ?>
        		<td colspan="2">No custom lender form was included with this order.</td><?php
        	} else { ?>
        		<td colspan="2">No custom lender form is included with this order.</td>
	 			<td style="text-align:center"><?php
	 			if ($lendedit) {
					if ($delivered) { ?>
		    			<a href="javascript: AddLenderDelivered()">Add Custom Form</a><?php
					} else { ?>
		        		<a href="javascript: AddLender()">Add Custom Form</a><?php
		        	} 
	 			} else {
	 				echo '&nbsp;';
	 			} 
		 	} ?>
        	</td><?php
			// end of no custom lender form
			
        } elseif ($ord_lender_id == 0) { 
        	// Manual form ?> 
        	<td>Manual Lender Form</td><?php	        	
        	if (is_null($uploads_id) || $uploads_id < 1) { 
        		// Blank form has not been uploaded? ?>

        		<td>(not uploaded)</td>
	        	<td colspan="2" style="color:red">Blank form has not been uploaded.</td>
	        	<td style=text-align:center><?php
	        		if ($nolinks || $nochanges) { 
	        			echo '&nbsp;';
	        		} else { ?>
	        			<a href="javascript:UploadForm('B')">Upload Blank Form</a><?php
	        		} ?>
	        	</td><?php
        	
        	} else { 
        		// blank has been supposedly uploaded.
        		// (col 1) ?>
				<td><?php 
				if($uploads_bank > '') {
					echo $uploads_bank;
				} else {
					echo "(Lender unknown.)";
				} ?>
				</td><?php

				// cols 2, 3 & 4   
				// 2 & 3 can be merged, but not 4
				// is uploaded form there?
				
				if (!$blanklink > '') { 
					// promised form not found ?>
					<td colspan="2" style="color:red">
						<b>Uploaded form is missing!</b>
					</td>
					<td style="text-align:center"><?php
						if (!$lendedit || $nochanges) {
							echo '&nbsp;';
						} else { ?>
							<a href="javascript: UploadForm('B')">Upload Blank Form</a><?php
						} ?>
					</td><?php
				
				} else { 
					// Blank form is there.
					// Is completed form there?
					if ($complink > '') { 
						if ($cancelled || !$lendedit) { ?>
							<td colspan="2"><?php
								if ($nochanges) echo 'The manual form was completed and uploaded.';
								else echo 'The manual form has been completed and uploaded.'; ?>
							</td><?php
						} elseif (!$nochanges) { ?>
							<td colspan="2">
								Completed and uploaded.<span style="float:right; padding-right:20px">
								<!-- <a href="">Delete Completed Form</a>&nbsp;&nbsp; -->
								<a href="javascript: UploadForm('L')">Replace Completed Form</a></span>
							</td><?php
						} else { ?>
							<td colspan="2">
								The manual form has been completed and uploaded.
							</td><?php
						}?>
						<td style="text-align:center"><?php
							if ($ut == "Public User" && ($cancelled || $ord_payment_received == "N")) {
								echo '&nbsp;';
							} else { ?>
								<a href="javascript: ViewPDF('completed')">View Completed Form</a><?php
							} ?>
						</td><?php
						
					} else { 
						// Blank uploaded but not completed.
						if ($nochanges || !$lendedit) { ?> 
							<td colspan="2"><?php
								if ($cancelled) echo "The uploaded manual form was not completed.";
								else echo "The uploaded manual form has not been completed."; ?>
							</td>
							<td>&nbsp;</td><?php
							
						} else {
							// Uploaded, not completed, not cancelled, and user can edit. ?>
							<td colspan="2">
								<span style="color:red">Completed form not yet uploaded.</span>&emsp;
								<a href="javascript: ViewPDF('manual')">Print Blank Form</a>&emsp;
								
								<!--<br><a href="">Delete Blank Form</a>&nbsp;&nbsp; -->	
								
								<a href="javascript: UploadForm('B')">Replace Blank Form</a>
							</td>
							<td style="text-align:center">
								<a href="javascript: UploadForm('L')">Upload Completed Form</a>
							</td><?php
						}
						
					} // end of else completed not there.
				} // end of else blank form is there.	 
			} // end of there is an upload id
			
			// end of elseif form is manual
			
		} else {
			// Auto Lender Form ?>
			<td>Auto Lender Form</td>
			<?php
			// Test for missing info.
			if (is_null($lender_id)) { 
				// data is supposed to be there, but isn't		?>
				<td style="color:red"><b>Automated Lender Form data is missing!</b></td>
				<td colspan="2" style="color:red">
					<b><?php echo $txt . ' ID=' . $ord_lender_id;?></b>
				</td>
				<td style="text-align:center; color:red">
					<b>Contact Tech Support</b>
				</td><?php
				
			} else {
				// PDF info & file are there 
				if (!$lender_name > '') $lender_name = "(No bank info.)";
				
				if ($nolinks && $ord_status == "Delivered") {
					$txt = '';?>
					<td colspan="3"><?php echo $lender_name;?></td><?php
				} else { ?>
					<td><?php echo $lender_name;?></td><?php
					$txt = $lender_form;
					if ($lender_active == 'Y') {
						$lnk = '<a href="javascript: ViewPDF(' . "'lender'" . ')">View Sample Form</a>';
						if ($txt > '' && $lender_version > '') {
							$txt .= " (" . $lender_version . ")";
						}
						if ($txt > '') $txt .= '<span style="margin-left:20px">' . $lnk . '</span>';
		 				else $txt = $lnk;
	 				} else {
	 					$txt .= '<span style="color:red; padding-left:20px; font-weight:bold">'
	 						. '(Not active.)</span>';
	 				} ?>
	 				<td colspan="2"><?php echo $txt;?></td><?php
				} ?>
 				
 				<td style="text-align:center"><?php

					if ($ut == "Public User") {
						if ($ord_status == "Delivered" && $ord_payment_received != "N") {
							?><a href="javascript: ViewPDF('completed')">View Manual Form</a><?php
						} else {
							echo '&nbsp;';
						}
					
					} elseif ($ord_status == "Submitted") {
						// a draft copy should be present 
					 	if ($lenddraftlink > '') {
							?><a href="javascript: ViewPDF('draftlend')">View Auto Lender Form Draft</a><?php
						} else {
							?><a style="color:red"
								href="javascript: MissingDraft()">Missing Draft!</a><?php
						} 
						
					} elseif ($ord_status != "New" && $complink > '') { 
						// Final form has been generated		?>
							<a href="javascript: ViewPDF('completed')">View Final Form</a><?php
					
					} else {
						// final form has NOT been generated ?>	
						<span style="font-size:80%">(Not yet generated.)</span><?php
					} ?>
				</td><?php
			} // end of Auto Lender Form info and file are there. 
 		} // end of else it's a Auto Lender Form ?>
 		</tr><?php
	} // end of report type = "Lender" 
	
	if ($ut == "Public User" && $ord_misc_id < 1) {
		// skip this row
	} else { ?>
	    <tr>
	        <td>Special Document</td>
	        <td><?php 
				if ($ord_misc_id < 1) {
					echo '(none)';
					
				} elseif ($misclink == '') {
					if ($cancelled) {
						echo '&nbsp;';
					} else { ?>
						<span style="color:red"><b>Missing!</b></span><?php
					} 
					
				} elseif ($misc_name == '') {
					echo '(No name.)';
				
				} else {
					echo $misc_name;
				} ?>
	        </td>
	        
	        <td colspan="2"><?php
				if ($ord_misc_id < 1) {
					echo 'No special documents are included with this order.';
					
				} elseif ($misc_desc > '') {
					echo $misc_desc; 
	            	if ($nochanges || $p_user || $ut == "Customer Service" || $nolinks) { 
	            		// don't add link
					} else { ?>
		       			&emsp;<a href="javascript: UploadForm('M')">Edit/Replace</a><?php
		       			if ($ord_status != "Delivered" && $ord_status != "Refund Due") { ?>
		       				&emsp;<a href="javascript: RemoveMiscDoc()">Remove Document</a><?php
		       			}
					}
				} else { ?>
					<span style="color:red"><b>Upload the document again or remove it from the order.</b></span><?php
	            } ?>
	        </td>
	        
	        <td style="text-align:center"><?php
	 
	            if ($nochanges || $p_user || $ut == "Customer Service" || $nolinks) { 
	            	echo '&nbsp;';
	            } elseif ($misclink > '') { ?>
					<a href="javascript: ViewPDF('misc')">View Document</a><?php
				} elseif ($ord_misc_id < 1) { ?>
	        		<a href="javascript: UploadForm('M')">Add Special Document</a><?php
	       		} else { ?>
	       			&nbsp;<?php
	            } ?>
	        </td>
	    </tr><?php
	} ?>
    
    <tr>
    	<td>Current Status</td>
        <td><?php 
        	if ($ord_status == "Cancelled") {
        		echo '<span style="color:red; font-weight:bold">Cancelled</span>';
        	} elseif ($ord_status == "On Hold") {
        		echo '<span style="color:red; font-weight:bold">On Hold</span>';
        	} elseif ($ord_status == "Refund Due") {
        		echo '<span style="color:red; font-weight:bold">Refund Due</span>';
        	} elseif ($expired) {
        		echo 'Expired';
        	} else {
        		echo $ord_status;
        	} ?>
        </td>
        <td colspan="2"><?php 
			if ($ord_status == "Refund Due") {
//				echo $status_text . '&nbsp;&nbsp;';
				if (GoodDate($ord_cancelled_time)) {  
					?>Order was cancelled <?php echo date('M j, Y  H:i:s T', strtotime($ord_cancelled_time));
				} elseif ($ord_payment_method == "(No Charge)") { 
					?>Order was no-charged after payment was made.<?php
				} elseif ($ord_status_next == "Delivered" && GoodDate($ord_delivered_time)) { 
					?>Order has been delivered.<?php
				} else {
					?>Status will be <?php echo $ord_status_next;?> after refund.<?php
				}
					
			} elseif ($ord_status == "Cancelled") {
				if (GoodDate($ord_cancelled_time)) {
					?>This order was cancelled <?php echo date('M j, Y  H:i:s T', strtotime($ord_cancelled_time));
					if ($ord_cancelled_by > '') echo ' by ' . $ord_cancelled_by;
					echo ".";
				} else {
					?><span style="color:red">Order has been cancelled but date is missing!</span><?php
				}
				
			} elseif ($ord_status == "Inspection") {
				// CMG orders with an inspection will not have an inspections record
				//	until the order has been paid, so insp_status will be -1.
				// The order status should be "Payment" until payment is received, 
				//	so we should not be here if unpaid.
				if ($insp_status == 0) {
					?>This order is awaiting assignment of an inspector.<?php
				} elseif ($insp_status == 1) {
					?>This order is awaiting completion of the on-site inspection.<?php
					
				} elseif ($p_user) {
					if ($insp_status == 3 && $insp_report == "P") {
						?>This order is awaiting upload of the inspection report.<?php
					} else {
						echo '&nbsp;';
					}
					
				} elseif ($insp_status == 3) {
					if ($insp_report == "P") {
						?>This order is awaiting upload of the inspection report.<?php
					} elseif ($insp_report == "N") {
						?><span style="color:red">
							No inspection report is included so order status should not be "Inspection".
						</span><?php
					}
					
				} elseif ($insp_status == 9) {
					?><span style="color:red">
						Inspection has been cancelled so order status should not be "Inspection".
					</span><?php
					
				} elseif ($insp_status == 5) {
					if ($insp_report == "Y") {
						if ($insplink > '') {
							?><span style="color:red">
								Report has been uploaded so order status should not be "Inspection".
							</span><?php
						} else {
							?><span style="color:red">
								Inspection shows report has been uploaded but it is missing.
							</span><?php
						}
						
					} elseif ($insp_report == "P") {
							?><span style="color:red">
								Inspection status should not be "Completed" with report still pending.
							</span><?php
							
					} elseif ($insp_report == "N") {
							?><span style="color:red">
								Inspection shows completed with no report. Order status should not be "Inspection".
							</span><?php
					}
					
				} else {
					?><span style="color:red">The Inspection has a status error.</span><?php
				}
				
			} elseif ($ord_status == "Payment") {
				?><span style="color:red; font-weight:bold"><?php
				if (GoodDate($ord_delivered_time)) {
					?>Payment needed for delivered order!<?php
				} elseif ($ord_payment_method == "Credit Card") {
					?>This order cannot be processed until credit card info is provided.<?php
				} else {
					?>This order cannot be processed until payment has been received.<?php
				}
				?></span><?php
			
			} elseif ($ord_status == "Submitted" && $cam_manager_review == "Y") {
				if ($admin && $mgr_email > '') {
					// build text for manager emails 
					$to = $mgr_email;
					$cc = $asst_email;
					if ($ord_rush == "Y") $subj = "Review RUSH Order " . $ord_number;
					else $subj = "Review Order " . $ord_number;
					$subj = str_replace(" ", "%20", $subj);
					
					if ($mgr_nickname > '') $body = "Dear " . $mgr_nickname . ",";
					else $body = "Dear " . $mgr_name;
					
					$body .= "%0D%0A%0D%0AOrder " . $ord_number . " has been submitted for your review.";
					if ($ord_rush == "Y") $body .= '%0D%0A%0D%0ATHIS IS A RUSH ORDER!  '
						. "It requires your immediate attention!";
					$body .= '%0D%0A%0D%0APlease note my following questions/concerns:'
						. '%0D%0A%0D%0A%0D%0A%0D%0A';
					$body .= 'Please go to the ResaleDocPro website at www.resaledocpro.com to '
						. 'log in and review this order. ';
					if ($cam_manager_approve == "N") {
						$body .= 'When you have completed your review, please reply to this email with any '
						. 'changes that need to be made.';
					} elseif ($cam_manager_deliver == "N") {
						$body .= 'When you have completed your review and made any changes, '
							.	'please approve the order.';
					} else {
						$body .= 'When you have completed your review and made any changes, '
							.	'please approve and deliver the order.';
					}

					$body .= '%0D%0A%0D%0AThank you,%0D%0A' . $_SESSION['sn_user_nickname'];
					$body = str_replace(" ", "%20", $body); 
					
					?><a href="mailto: <?php echo $to;?>?subject=<?php echo $subj;
					?>&amp;body=<?php echo $body;if ($cc > '') echo '&amp;cc=' . $cc;
					?>">Send email to Manager to review DRAFT Lender Form.</a><?php
					
				} else { 
					?>Order is being reviewed by the manager.<?php
				}
					
			} elseif ($ord_status == "Approved" && $ord_lender_id > -1 && !$complink > '') { 
				?>Order is awaiting preparation of the Manual Lender Form.<?php
					
			} elseif ($ord_status == "On Hold") {
				echo $hold_reason;
				
			} elseif ($ord_print == "Y" && $ord_status == "Pick Docs") {
				?>Order is ready to be downloaded for printing.<?php
				
			} elseif ($p_user && $ord_status == "Delivered") {
				// Was order emailed with no attachments?  (download)
				if ($del_how == "E" && $del_attch == "N") {
					if ($expired) {
						?><span style="color:red"><b>The download period for this order has expired.
						  </b></span><?php
					} elseif ($del_visits == 0) {
						?><span style="color:red"><b>You must download your order before <?php
						echo $expdate;?>.</b></span><?php
					} else { ?>
						This order is available for downloading until <?php
						echo $expdate . ".";
					}
				
				} else {
					echo $status_text;
					if ($ord_payment_received == "N" && $ord_status != "Payment") {
						echo '<br>That cannot be done until payment is made.';
					}
				}

			} else {
				echo $status_text;
				if ($ord_payment_received == "N" && $ord_status != "Payment") {
					echo '<br>That cannot be done until payment is made.';
				}
			} ?>
        </td>
        
        <td style="text-align:center"><?php 
			if ($ord_status == "Cancelled") {
				echo '&nbsp;';
			} elseif ($p_user) {
				if ($delivered) {
					if (!$expired) { ?>
            			<a href="javascript: Download()">Download Order</a><?php
            		} else { ?>
            			<span style="color:red"><b>No Longer Available</b></span><?php
            		}
				} else {
					echo "&nbsp;";
				}
			
			} elseif ($ut == "Customer Service" || $ord_status == "Delivered") {
				echo "&nbsp;";
				
			} elseif ($ord_status == "Inspection") {
				if (!$p_user && $insp_status > 3) {
					// order status should not be Inspection
					?><span style="color:red">Contact Tech Support</span><?php
				} else {
					echo '&nbsp;';
				}
			
			// hardcopy status values
			} elseif ($nolinks) {
				echo '&nbsp;';
				
			} elseif ($ord_status == "New") {
				if ($ord_payment_received == 'N') {
					echo '&nbsp;';
				} elseif ($cam_use_submit_step == "N") {
					if ($_SESSION['sn_can_approve'] == "Y") { ?> 
<!--<a href="javascript: window.location.replace('adiApproveOrder.php?action=Approve')">Approve Order</a>-->
						<a href="javascript: SubmitIt('nextstep')">Approve Order</a>
<?php
					} else {
						echo '&nbsp;';
					}
				} else {
					if ($_SESSION['sn_can_submit'] == "Y") { ?>
<!--<a href="javascript: window.location.replace('adiApproveOrder.php?action=Submit')">Submit Order</a>-->
						<a href="javascript: SubmitIt('nextstep')">Submit Order</a>
<?php
                    } else {
						echo '&nbsp;'; 
					}
				}
				
			} elseif ($ord_status == "Submitted" && $_SESSION['sn_can_approve'] == "Y") { 
				if ($ord_payment_received == 'N') {
					echo '&nbsp;';
				} else { ?>
<!-- <a href="javascript: window.location.replace('adiApproveOrder.php?action=Approve')">Approve Order</a>-->
					<a href="javascript: SubmitIt('nextstep')">Approve Order</a>
<?php
				}
				
			} elseif ($ord_status == "Approved" && $_SESSION['sn_can_deliver'] == "Y") {
				// don't show PickDocs unless custom lender form is there
				if ($ord_lender_id > -1 && $complink == '') {
					echo '(Need Lender Form)';
				} elseif ($ord_payment_received == 'N') {
					echo '(Awaiting Payment)';
				} else { 
	    			?><a href="javascript: window.location.replace('adiPickDocuments.php')">Pick Documents</a><?php
	    		}
	    		
			} elseif ($ord_print == "Y") {
				// all links go to adiHardcopyOrders.php
				$txt = '';
			 	if ($ord_status == "Pick Docs" && $_SESSION['sn_can_deliver'] == "Y") {	
			 		$txt = "Download for Printing";
				} elseif ($ord_status == "Downloaded" && $_SESSION['sn_can_print'] == "Y") {
					$txt = "Flag as Printed";
				} elseif ($ord_status == "Printed" && $_SESSION['sn_can_ship'] == "Y") {
					$txt = "Flag as Ready";
				} elseif ($ord_status == "Ready" && $_SESSION['sn_can_ship'] == "Y") {
					if ($ord_payment_received == 'N') {
						// don't show link
					} else { 
						$txt = "Flag as Shipped";
					}
				} elseif ($ord_status == "Pickup" && $_SESSION['sn_can_ship'] == "Y") {
					$txt = "Flag as Picked Up";
				}
				if (strlen($txt) == 0) {
					echo '&nbsp;';
				} else { ?>
					<a href="javascript: window.location.replace('adiHardcopyOrders.php')"><?php
						echo $txt;?></a><?php
				}
				// end of hardcopy
				
			} elseif ($ord_status == "Pick Docs" && $_SESSION['sn_can_deliver'] == "Y") {
				if ($ord_payment_received == "N") {
					echo '(Awaiting Payment)';
				} else { 
					?><a href="javascript: window.location.replace('adiEmailOrder.php')">Email Order</a><?php
				}		
			} elseif ($ord_status == "On Hold" && !$nolinks && $_SESSION['sn_can_release'] == "Y") {
				?><a href="javascript: StatusChange()">Release Hold</a><?php
				
			} else {
				echo '&nbsp;'; 
			} ?>
		</td>
    </tr><?php
    
if (!isset($_SESSION['sn_user_cam']) || $_SESSION['sn_user_cam'] < 1) { ?>						
	<tr>
    	<td>Ordered From</td>
        <td><?php echo $camname;?></td>
        <td><?php echo $cam_city . ", " . $cam_state;?></td>
        <td><?php
			if ($cam_primary_email > '') { ?>
            	<a href="mailto:<?php echo $cam_primary_email . '?subject=Order%20' . $ord_number
					. '&body=Dear%20' . $cam_alias . ",";?>"><?php 
					echo $cam_primary_email;?></a><?php
			} ?>
			<span style="margin-left:10px; margin-right:10px; float:right; font-size:90%"><?php 
				echo $cam_primary_phone;?>
			</span>
        </td>
		<td style="text-align:center">&nbsp;</td>
	</tr><?php
} 

// NOTE!   
// After updating database to load the requestor id based upon their email and making changes to 
//	adiNewOrder3, this logic needs to be changed.
?>
	<tr>
    	<td><?php
        	if (!$nolinks && $admin && $rqstr_status > '' && $ord_rqstr_id > -1) { ?>
            	<a href="javascript: ViewEditRqstr()">Requestor</a><?php
			} else { ?>
				Requested By<?php
			} ?>
        </td>
        <td><?php 
        	echo $ord_rqstr_name;?>
        </td>
		<td>
			<?php echo $ord_rqstr_company;?>
		</td>
        
        <td colspan="1"><?php
        	if ($admin && $ord_rqstr_id < 0) { ?>
        		(Not registered.)&emsp; <?php
        	}
	    	if ($admin && $rqstr_status == "D") { ?>
	    		<span style="color:red"><b>Not active.&ensp;</b></span>&emsp;<?php
	    	}
	    	if (strlen($ord_rqstr_email) == 0) {
	    		echo '<span style="color:red"><b>Bad Email</b></span>&emsp;';
	    	} else {
				echo '<a href="mailto:' . $ord_rqstr_email . $email_subject . '">' 
					. $ord_rqstr_email . '</a>'; 
	    	}
	    	echo '<span style="margin-left:10px; margin-right:10px; float:right; '
				. 'font-size:90%">' . $ord_rqstr_phone . '</span>';?>
        </td>
        
        <td style="text-align:center"><?php 
			if ($admin && $_SESSION['sn_vialink'] == 'N') {
			 	if (!$nochanges) { ?> 
					<a href="javascript: UpdateRqstr()">Update Rqstr Info</a><?php
				} else {
					echo '&nbsp;';
				}
			} else {
				echo '&nbsp;'; 
			} ?>
        </td>
	</tr>

    <tr>        
        <td><?php 
			if (!$nolinks && $admin) { ?>
            	<a href="javascript: SubmitIt('cainfo')">Association</a><?php
			} else { ?>
            	Association<?php
			} ?>
        </td>
        <td colspan="2"><b><?php echo $assnname;?></b></td>
        <td><?php
        	if ($ca_active == "N") {
				echo '<span style="color=:#CC0000"><b>';
				if (GoodDate($ca_date_inactive)) { 
					echo 'Deactivated as of ' . date('M d, Y', strtotime($ca_date_inactive)) . ".";
				} else {
					echo 'This association is no longer active.';
				}
				echo '</b></span>';
				
			} elseif (GoodDate($ca_date_inactive)) { 
				echo '<span style="color=:#CC0000"><b>';
				echo 'No new orders after '	. date('M d, Y', strtotime($ca_date_inactive)) . ".</b></span>";
				
			} elseif ($p_user) {
				if ($ca_URL > '') {
					?><a href="<?php echo $ca_URL;?>" target="_new"><?php echo $ca_URL;?></a><?php
				} 
				
			} elseif ($ca_manager > 0) {
				if ($ca_email > '') $mgr_email = $ca_email;
				?>Manager: <a href="mailto: <?php echo $mgr_email . '?subject=Order%20Number%20'
					. $ord_number;?>"><?php echo $mgr_name;?></a><?php
			} else {
                echo '&nbsp;';
			} ?>
		</td>
        <td style="text-align:center; font-size:80%; color:#666666"><?php 
			if ($p_user) {
				echo '&nbsp;';
			} else {
				echo $ord_id . " / " . $ord_ca . " / " . $ord_home . " / " . $ord_rqstr_id;
				if ($ord_lender_id > 0) echo " / " . $ord_lender_id; 
			} ?>
      	</td>
    </tr>
    
    <tr>
    	<td><?php
        	if (!$nolinks && $admin) { ?>
				<a href="javascript: SubmitIt('homeinfo')">Home/Unit</a><?php
			} else { ?>
            	Home/Unit<?php
            } ?>
        </td>
        <td colspan="2"><?php 
			if ($ord_home_street > '') {
				echo '<b>' . trim($ord_home_house . " " . $ord_home_street);
				if ($ord_home_unit > '') echo ' # ' . $ord_home_unit;
				echo ', ' . trim($ord_home_city . ' ' . $ord_home_state . ' ' . $ord_home_zip) . '</b>';
			} else echo '(n/a - Association Documents Only)'; ?>
        </td>
        <td><?php
        	if ($p_user) {
        		echo '&nbsp;';
			} elseif ($home_active == "N") {
				?><span style="color:red; font-weight:bold">Home is deactivated!</span><?php
			} elseif ($ord_home_blocked == "Y") {
				?><span style="color:red; font-weight:bold">Blocked home!</span><?php
			} elseif ($home_orders > 1) { ?>
				<a href="javascript: OrdersThisHome()">Other Orders for this Home</a><?php
			} else { ?>
				This is the only order on file for this home.<?php
			} ?>
        </td>
        <td style="text-align:center"><?php 
			if ($nolinks || $p_user || $ut == "Customer Service" || $nochanges) { ?>
            	&nbsp;<?php
			} else { ?>
            	<a href="javascript: UpdateOwner()">Update Home Info</a><?php
			} ?>
        </td>
    </tr>
    <tr>
    	<td>Owner(s)</td>
        <td colspan="2"><?php 
			if (!$ord_home_owner > '') echo "(not available)";
			else echo $ord_home_owner;?>
        </td>
        <td><?php
        	if (!$ord_home_acct > '') echo '&nbsp';
			else echo "Acct #&nbsp;" . $ord_home_acct;?>
        </td>
        <td>&nbsp;</td>
    </tr>
    
    <tr id="sellerRow">
    	<td>Seller(s)</td>
        <td colspan="2"><?php
			if ($ord_seller_name > '') echo $ord_seller_name;
			else echo '(Not provided.)';?>
        </td>
        <td><?php
        	if ($ord_seller_name > '') echo '(As provided by requestor.)';?>
        </td>
        <td>&nbsp;</td>
    </tr>
    
    <tr id="buyerRow"><?php

	$name_reqd  = $prod_buyer_info != "N" && $prod_buyer_info != "Y";
	$phone_reqd = $prod_buyer_info == "P";
	$email_reqd = $prod_buyer_info == "E" || $prod_buyer_info == "P"; 
	if ($ord_report_type == "Lender") $t = 'Borrower';
	else $t = 'Buyer';?>
	
	   	<td><?php echo $t . "(s)";?></td>
        <td colspan="2"><?php
		if ($name_reqd && strlen($ord_buyer_name) == 0) {
			echo '<span style="color:red"><b>Name is required!</b></span>';
		} elseif (strlen($ord_buyer_name) == 0) {
			echo '(Not provided.)';
		} else {
		 	echo $ord_buyer_name;
		} ?>
        </td><!-- end of column 2 -->
        
	 	<td><?php
		if ($email_reqd && strlen($ord_buyer_email) == 0) {
			echo '<span style="color:red"><b>Email address is required!</b></span>';
		} else {
			echo $ord_buyer_email;
		}
		echo '<span style="margin-right:10px; float:right';
		if ($phone_reqd && strlen($ord_buyer_phone) == 0) {
			echo '; color:red"><b>Phone is required!</b></span>';
		} else {
			echo '">' . $ord_buyer_phone . '</span>';
		} ?>
	 	</td>
        
        <!-- Buyer far right column -->
        <td style="text-align:center"><?php
		if ($prod_buyer_info == "N") {
			echo '&nbsp;';
		} else {
			if ($ord_status == "Cancelled" || $ord_status_next == "Cancelled") {
				echo '&nbsp;';
				
			} elseif ($ord_status == "New" || $ord_status == "Submitted" 
				   || $ord_status == "Payment" || $ord_status == "On Hold") { ?>
				<a href="javascript: ChangeBuyer()">Change <?php echo $t;?> Info</a><?php
			
			} elseif ($admin && $ord_status == "Delivered" && $ord_cam == 12
				 && $ord_report_type == "Escrow") { ?>
				<a href="javascript: ChangeBuyer()">Change <?php echo $t;?> Info</a><?php
				if (strlen($ord_buyer_email) > 0 && $ord_fee_balance_due <= 0) { ?>
					<br><a href="javascript: ResendWelcomeEmail()">Resend Welcome Email</a><?php
				}
				if (strlen($buyer_link) > 0) {
					echo '<br>' . $buyer_link;
				}
			
			} elseif ($ut == "System Admin" && strlen($buyer_link) > 0) {
				echo $buyer_link;
				
			} else {
				echo '&nbsp;';
			}
		} // end of buyer info != 'N' ?>
        </td>
    </tr>

    <tr id="inspectRow">
    	<td>Covenant Inspection</td>
        <td colspan="2">The inspection&nbsp;<?php
			if ($insp_status == 9) {
				echo 'was cancelled&nbsp;';
				if (!GoodDate($insp_done_date)) echo 'before completion.';
				else echo 'after completion.';
			
			} elseif ($insp_status == -1) {
				echo 'record will not be created until the order is paid.';
				
			} elseif ($insp_status == 0) {
				echo 'is awaiting assignment of an inspector.';

			} elseif ($insp_status == 1) {
				echo 'has been assigned ';
				if ($admin && strlen($assignee_name) > 0) echo 'to ' . $assignee_name . ' ';
				echo 'but not completed.';
				
			} else {
				echo 'has been completed.';
				if (!$p_user) {
					if ($insp_violation_found > '') {
						if ($insp_violation_found == "N") echo ' No violations were found.';
						else echo ' Violations were found.';
					}
					if ($insp_report == "P") {
						if ($insp_status == 3) {
							echo ' <b>The Report has not been uploaded.<b>';
						} else { 
							echo ' <span style="color:red"><b>Inspection status error 3-P.</b></span>';
						}
					} elseif ($insp_report == "Y") {
						if ($insp_status == 3) {
							echo ' <span style="color:red"><b>Inspection status error 3-Y.</b></span>';
						}
					}
				}
			} ?>
        </td>
        <td><?php
        	if ($nolinks && $_SESSION['sn_can_inspect'] == 'N') { 
        		echo '&nbsp;';
			} elseif ($insplink > '') { ?>
            	<a href="javascript: ViewPDF('inspect')">View Inspection Report</a><?php
			} elseif (($admin || $can_edit) && !$delivered && !$cancelled) {
				if ($ord_status == "On Hold" || $ord_status == "Payment") {
					$txt = '';
					if ($insp_status == 0) $txt = "Inspector cannot be assigned";
					elseif ($insp_status == 1) $txt = "Results cannot be entered";
					elseif ($insp_report == "P" && $insp_status == 3)
						$txt = "Report cannot be uploaded";
					if ($txt > '') {
						$txt .= " until ";
						if ($ord_status == "On Hold") $txt .= "Hold is released.";
						else $txt .= "payment is made.";
					} else {
						$txt = '&nbsp;';
					}
					echo '<span style="color:red"><b>' . $txt . '</b></span>';
					
				} elseif ($nochanges) {
					echo '&nbsp';
				} elseif ($insp_status == 0) { ?> 
					<a href="javascript: InspAssign()">Assign Inspector</a><?php
				} elseif ($insp_status == 1) { ?>
					<a href="javascript: SubmitIt('inspclose')">Enter Inspection Results</a><?php
				} elseif ($insp_report == "P" && $insp_status == 3) { ?>
            		<a href="javascript: UploadForm('I')">Upload Inspection Report</a><?php
            	} elseif ($insp_report == "Y") { ?>
            		<span style="color:red"><b>Report is missing!</b></span><?php
            	} else {
            		echo '&nbsp;';
            	}
			} else {
				echo '&nbsp;';
			} ?>
		</td>
 		<td style="text-align:center"><?php
        	if ($_SESSION['sn_can_inspect'] == 'N' || $ord_inspect_id < 1) { ?>
            	&nbsp;<?php
			} else { 
				?><a href="javascript: SubmitIt('inspection')">Inspection Details</a><?php
			} ?>
        </td>
    </tr>
<?php
	// Other row logic    
	$x = 0;
	$rushtext	= '';
	$loantext	= '';
	$datetext	= '';
	$prnttext	= '';
	$xfertext	= '';
	
	$rushprinted = true;
	$loanprinted = true;
	$dateprinted = true;
	$prntprinted = true;
	$xferprinted = true;
	if ($ord_rush == 'Y') 		{ $rushprinted = false; $x++; }
	if ($ord_escrow_num > '') 	{ $loanprinted = false; $x++; }
	if ($ord_closing_date > '') { $dateprinted = false; $x++; }
	if ($ord_print == 'Y') 		{ $prntprinted = false; $x++; }
	if ($ord_transfer == "N") 	{ $xferprinted = false; $x++; }
	
	switch ($x) {
		// col 4 is always 1
		case 0:
			$col1 = 3; $col2 = 0; $col3 = 0; break;
		case 1: 
			$col1 = 3; $col2 = 0; $col3 = 0; break;
		case 2: 
			$col1 = 1; $col2 = 2; $col3 = 0; break;
		default:	
			$col1 = 1; $col2 = 1; $col3 = 1; break;
	} 
	
	$rushtext = '<span style="color:red"><b>* Rush Order *</b></span>';
	
	if ($ord_report_type == "Lender") 		$loantext = "Loan #&nbsp;" . $ord_escrow_num; 
	elseif ($ord_report_type == "Escrow")	$loantext = 'Escrow #&nbsp;' . $ord_escrow_num;
	else									$loantext = 'Closing #&nbsp;' . $ord_escrow_num;
	
	if (GoodDate($ord_closing_date))
		$datetext = 'Closing Date:&nbsp;&nbsp;' . date('M j, Y', strtotime($ord_closing_date));
	
	$prnttext = '<b>* Hardcopy Order *</b>';
	$xfertest = 'Refinance/Payoff'; 

	if ($ut == "Public User" && $ord_report_type != "CADocs" && $ord_rush != "Y" && $ord_print != "Y" 
	&& !$ord_escrow_num > '' && !$datetext > '' && $ord_transfer == "Y") {
		// skip this line
	} else { ?>
	     
    <tr id="otherRow">
		<td>Other Info</td><?php
if ($ord_report_type == "CADocs") { ?>
		<td colspan="2">Association documents only!  No other information is provided.</td>
        <td style="text-align:center"><?php
			if ($ord_rush == 'Y') echo '<span style="color:red"><b>* Rush Order *</b></span>';
			else echo '&nbsp;';?>
        </td>
		<td>&nbsp;</td><?php
		
} else { ?>
		<td colspan="<?php echo $col1;?>"><?php
			if (!$rushprinted) { 
				echo $rushtext;
				$rushprinted = true;
			} elseif (!$loanprinted) { 
				echo $loantext; 
				$loanprinted = true;
			} elseif (!$dateprinted) {
				echo $datetext;
				$dateprinted = true;
			} elseif (!$prntprinted) {
				echo $prnttext;
				$prntprinted = true;
			} elseif (!$xferprinted) {
				echo 'This order is for a refi/payoff.';
				$xferprinted = true;
			} else {
				echo "&nbsp;";
			} ?>
        </td><?php
		if ($col2 > 0) {	?>
            <td colspan="<?php echo $col2;?>"><?php
			if (!$loanprinted) { 
				echo $loantext; 
				$loanprinted = true;
			} elseif (!$dateprinted) {
				echo $datetext;
				$dateprinted = true;
			} elseif (!$prntprinted) {
				echo $prnttext;
				$prntprinted = true;
			} elseif (!$xferprinted) {
				echo 'This order is for a refi/payoff.';
				$xferprinted = true;
			} else {
				echo '&nbsp;';
			} ?>
            </td><?php
		}
		if ($col3 > 0) { ?>
			<td><?php
			if (!$dateprinted) {
				echo $datetext;
				$dateprinted = true;
			} elseif (!$prntprinted) {
				echo $prnttext;
				$prntprinted = true;
			} elseif (!$xferprinted) {
				echo 'This order is for a refi/payoff.';
				$xferprinted = true;
			} else {
				echo '&nbsp;';
			} ?>
            </td><?php
		} 
		
	if ($x > 3) { ?>
            <td style="text-align:center"><?php
                if (!$prntprinted) echo $prnttext;
                elseif (!$xferprinted) echo 'Refi/Payoff';
				else echo '&nbsp;'; ?>
            </td><?php
	} else { ?>
            <td style="text-align:right; font-size:80%; color:#666666"><?php
				if ($ut != "Public User" && $insp_id > 0) echo $insp_id;
				else echo '&nbsp;'; ?>
			</td><?php
	}
} ?>
    </tr><?php
} 
?>
        
	<tr>
    	<td>Delivery Method</td>
        <td><?php
        	if ($ord_ship_method == "Next Day Air" || $ord_ship_method == "2nd Day Air") {
        		echo $cam_ship_carrier . ' ';
        	}		
        	echo $ord_ship_method;
			if (strlen($ord_ship_tracking) > 0) {
				echo '<br><br>';
				$track_link = '';
				$track_num = trim(strtoupper(str_replace(" ", "", $ord_ship_tracking)));
				if ($ord_ship_method == "Priority Mail" || $ord_ship_method == "Express Mail") {
					if (strlen($track_num) == 22) {
						$track_link = "https://tools.usps.com/go/TrackConfirmAction?tLabels="
							. $track_num;
					}
				} elseif ($cam_ship_carrier == "UPS") {
					if (strlen($track_num) == 16) $track_num = "1Z" . $track_num;
					if (strlen($track_num) == 18) {
						$track_link = 
							"http://wwwapps.ups.com/WebTracking/track?track=yes&trackNums=" 
							. $track_num;
						
					}
				} elseif ($cam_ship_carrier == "FedEx") {
					if (strlen($track_num) == 15) {
						$track_link = "www.fedex.com/Tracking?action=track&tracknumbers="
							. $track_num;
					}
				} elseif ($cam_ship_carrier == "DHL") {
					if (strlen($track_num) == 17) {
						$track_link = "http://track.dhl-usa.com/TrackByNbr.asp?ShipmentNumber="
							. $track_num;
					}
				}
				if (strlen($track_link) > 0) {
					echo '<a href="' . $track_link . '" target="_blank">' 
						. $ord_ship_tracking . '</a>';
				} else {
					echo $ord_ship_tracking;
				} 
			} ?>
        </td>
        
<?php // These 3 columns vary by delivery method
	if ($ord_ship_method == 'Office Pickup') { 	?>
        <td colspan="2"><?php	
			if (GoodDate($ord_delivered_time))	echo '(Picked up at our office.)';
			elseif($ord_status != "Cancelled")	echo '(To be picked up at our office.)'; ?>		
        </td>
		<td style="text-align:center"><?php	
			if (GoodDate($ord_delivered_time))	echo date('m/d/Y', strtotime($ord_delivered_time));
			else echo '&nbsp;'; ?>
		</td>            
<?php	
	} elseif ($ord_print != 'Y') { 		// Non-printed orders ?>
        <td colspan="2"><?php
			$aryEmail = array();
			$aryEmail[] = $ord_rqstr_email;
			if ($ord_ship_email > '') 	$aryEmail[] = $ord_ship_email;
			if ($ord_payor_email > '')	$aryEmail[] = $ord_payor_email;
			$aryEmail = array_merge($aryEmail, explode(";", $ord_addl_emails));
			$aryEmail = array_unique($aryEmail);
			$txt = '';
			$x = 0;
			foreach($aryEmail as $email) { 
				if ($email > '') {
					if ($x == 3) {
						$txt .= '<br>';
						$x = 0;
					}
					$txt .= '<a href="mailto:' . $email . $email_subject . '">' . $email . '</a>; ';
					$x++;
				}
			} 
			$txt = trim($txt);
			$txt = trim($txt, ";");
			echo $txt; ?>
        </td>
<?php	
	} else { 	// All other hardcopy orders. ?>
        <td><?php 	echo $ord_ship_name;
			if ($ord_ship_company > '') echo '<br>' . $ord_ship_company;
			if ($ord_ship_extra > '')	echo '<br>' . $ord_ship_extra;
			echo '<br>' . $ord_ship_addr;
			echo '<br>' . $ord_ship_city . ", " . $ord_ship_state . " " . $ord_ship_zip; ?>
        </td>
        
        <td><?php
			if ($ord_ship_email > '') {
				echo '<a href="mailto:' . $ord_ship_email . $email_subject . '">' . $ord_ship_email . '</a>';
			} ?>
			<span style="margin-left:10px; margin-right:10px; float:right; font-size:90%"><?php 
				echo $ord_ship_phone; ?>
			</span>
        </td>
<?php
	}
// Far right (links) column	
?>
        <td style="text-align:center"><?php
        	$showit = true;
        	if ($nolinks || $p_user) $showit = false;
			if (!isset($_SESSION['sn_can_deliver']) || $_SESSION['sn_can_deliver'] != 'Y')
				$showit = false;
			if ($ord_fee_paid < 0 && $ord_fee_balance_due > 0)
				$showit = false;
			if ($showit) {
				if ($ziplink > '' && GoodDate($ord_delivered_time)
				&& ($ord_status == "Delivered" || $ord_status == "Refund Due")) { 
					if ($ord_ship_method == "Email") $txt = "Resend Delivery Email";
					else $txt = "Send Download Email"; ?>
					<a href="javascript: SubmitIt('resend')"><?php echo $txt;?></a><?php
					
				} elseif (!$nochanges && $ord_ship_method != "Office Pickup" && $ord_ship_method != "Email") {
					?><a href="javascript: SubmitIt('options')">Change Shipping Info</a><?php
				}
			} else {
				echo '&nbsp;';
			} ?>
        </td>
	</tr>
    
    <tr>
    	<td>Delivery Status</td>
    	<td><?php
    		if (GoodDate($ord_delivered_time) && $ord_status == "Delivered") {
    			echo "Delivered";
    		} elseif ($ord_status == "Cancelled") {
    			echo "(Cancelled)";
    		} elseif ($ord_payment_received == "N") {
    			echo "Awaiting Payment";
    		} else {
    			echo "Pending";
    		} ?>
    	</td>
    	<td colspan="2">
    	
<?php
$mymsg = '';
$hold_days = GetHoldDays($ord_id, "Order Info");
if ($hold_days === false) $hold_days = 0;
	
if (count($deliveries) > 0) {
	if (count($deliveries) == 1) {
		$mymsg = "This order was " . $deliveries[0][1] . ' ' 
			. date('D, M j, Y g:i a', strtotime($deliveries[0][0]));
		if (date("I", strtotime($deliveries[0][0])) == 1) $mymsg .= " EDT";
		else $mymsg .= " EST";
	} else {
		foreach($deliveries as $i => $a) {
			if (strlen($mymsg) > 0) $mymsg .= '<br>';
			if ($i == 0) {
				$mymsg .= "This order was originally " . $a[1] . " " 
					. date('D, M j, Y g:i a', strtotime($a[0])); 
			} else {
				$mymsg .= "It was also " . $a[1] . " " . date('D, M j, Y g:i a', strtotime($a[0])); 
			}
			if (date("I", strtotime($a[0])) == 1) $mymsg .= " EDT";
			else $mymsg .= " EST";
		}
	}
	if ($ord_status == "Cancelled") {
		$mymsg .= "<br>It was Cancelled after delivery.";
	} elseif ($ord_status != "Delivered" && $ord_status != "Refund Due") {
		$mymsg .= "<br>(Contact management for next delivery date.)";
	}
		
} elseif ($ord_status == "Cancelled") {
	$mymsg = "(This order was cancelled before delivery.)";
	
} elseif ($ord_status == "Payment" || $ord_payment_received == "N") {
	$mymsg = "Delivery date cannot be determined until payment is received.";

} elseif ($ord_status == "On Hold") {
	$mymsg .= "Delivery date cannot be determined until Hold issue is resolved.";

} elseif ($ord_status == "Blank Form") {
	$mymsg = "Delivery cannot be determined until manual lender form is uploaded.";

} elseif (!GoodDate($ord_due_date)) {
	if ($ut == "Public User") {
		$mymsg = '';
	} else {
		$mymsg = '<span style="color:red; font-weight:bold">'
			. 'Missing! Contact ResaleDocPro for assistance.</span>';
	}
	
} else {
	// good due date
	$dte = $ord_due_date;
	if ($ut == "Public User") {
		$mymsg .= "Expect delivery by " . date('D, M j, Y', strtotime($dte)) . ".";
	} else {
		if (time() > strtotime($dte)) {
			$mymsg .= '<span style="color:red; font-weight:bold">Delivery was expected by '
				. date('D, M j, Y', strtotime($dte)) . " !</span>";
		} else {
			$mymsg .= "Delivery is expected by " . date('D, M j, Y', strtotime($dte)) . ".";
		}
	} // end of not public user
} // end of tests on ord_status


if ($hold_days > 0) {
	if (strlen($mymsg) > 0) $mymsg .= '<br>';
	$mymsg .= "This order ";
	if ($ord_status == "On Hold") $mymsg .= "has been ";
	else $mymsg .= "was ";
	$mymsg .= "on Hold a total of " . $hold_days;
	if ($hold_days > 1) $mymsg .= " days.";
	else $mymsg .= " day.";
}

if (strlen($mymsg) == 0) echo '&nbsp;';
else echo $mymsg;
?>
    	</td>
    	<td style="text-align:center"><?php 
		if ($ord_status != "Cancelled") { ?>
			<a href="javascript: CancelOrder()">Cancel This Order</a><?php 
		} else {
			echo '&nbsp;';
		} ?>
		</td>
    </tr>
    <tr>
       	<td>Payment Method</td>
        <td><?php 
        	// if method is credit card, BUT there is also a check/receipt number,
        	//	show both.
        	if ($ord_payment_method == "Credit Card") {
				if ($ord_cc_last4 > '') echo "Credit Card&nbsp;&nbsp;(-" . $ord_cc_last4 . ")";
				elseif ($ord_3rd_party_pmt == "Y") echo '3rd Party Credit Card';
				else echo 'Credit Card';
      					
				if ($ord_ck_number > '') {
        			echo '&amp;<br>Cash/Check/Money Order';
				}
			} elseif ($ord_payment_method == "Check" && 
				((strlen($ord_payor_email) == 0 && $blockedRqstrEsc != "N") 
				  || (strlen($ord_payor_email) > 0 && $blockedPayorEsc != 'N')) ) {
				echo "Cashier's Check";
			} else {
				echo $ord_payment_method;
			} ?>
        </td>
<?php
	$txt = '';
	if ($ord_status == "Cancelled" && $ord_payment_received == "N" && $ord_fee_balance_due > 0 
			&& stripos($ord_notes, "chargeback") !== false) {
		$txt = '';

	} elseif ($ord_status == "Cancelled") {
		if ($ord_fee_paid < 0 && ($ord_fee_total + $ord_fee_credits + $ord_fee_refunded + $ord_fee_paid) != 0) {
			$txt = '<span style="color:red"><b>This order requires adjustment!</b></span>';
		} elseif ($ord_payment_method == "(No Charge)") {
			$txt = '(Nothing due.)';
		} elseif ($ord_fee_paid == 0) {
			if ($ord_cc_hold > '' && !$ord_cc_charge > '') {
				$txt = "Approved but never charged.&ensp;";
				if ($ord_cc_refund > '') $txt .= "The hold was voided.";
				else $txt .= "The hold could not be voided.";
			} else {
				$txt = "Order was cancelled before payment was received.";
			}
		}
	
	} elseif ($ord_payment_method == "(No Charge)") {
		if ($ord_fee_balance_due != 0) {
			$txt = '<span style="color:red"><b>This order requires adjustment!</b></span>';
		} else {
			$txt = '(Nothing due.)';
		}
	}
	
	if ($txt > '') { 	// use 1 double column ?>
        <td colspan="2"><?php echo $txt;?></td><?php
		
	} else { 			// use two single columns ?>
        <td><?php
			// Payment method details
			if ($ord_cc_charge > '') {
				echo "Charged - " . $ord_cc_charge;
				if ($ord_ck_number > '') {
					echo "<br># " . $ord_ck_number;
				}
			} elseif ($ord_cc_hold > '') {
				echo "Pre-Auth - " . $ord_cc_hold;
			} elseif ($onlinepmt) {
				if ($ord_fee_balance_due > 0) {
					if ($ord_status_next == "Delivered") {
						echo '<span style="color:red"><b>Delivered but not paid.</b></span>';
					} else {
						echo '<span style="color:red"><b>No credit card info.</b></span>';
					}
				} else {
					echo '(Missing transaction ID.)';
				}
				
			} elseif ($ord_ck_number > '') {
				if ($ord_payment_method == "Money Order") {
					echo "# " . $ord_ck_number;
				} elseif ($ord_payment_method == "Cash") {
					echo "Receipt # " . $ord_ck_number;
				} else {
					echo "Check # " . $ord_ck_number;
				}
			} elseif ($ord_payment_method == "(No Charge)") {
				echo "(Nothing due.)";
				
			} elseif (!$ord_fee_balance_due > 0) {
				echo 'Paid in full.';
			
			} elseif ($ord_payment_method == "At Closing") {
				if ($pastDue) {
					echo '<span style="color:red"><b>Payment is Past Due!</b></span>';
				} elseif (GoodDate($ord_delivered_time)) {
					echo '(Not yet received.)';
				} else {
					echo "(Due upon closing.)";
				}
			
			} elseif ($ord_status == "Payment") {
				echo '<span style="color:red"><b>Awaiting Payment</b></span>';
				
			} else {
				echo '<span style="color:red"><b>No payment info!</b></span>';
			} ?>
        </td> <!-- end of column 1 of 2 -->
                
        <td><?php
			// column 2 of 2 - payment date or action.
			if ($ord_fee_balance_due <= 0) {
				
				if (GoodDate($ord_payment_time)) {
					if (date('H:i:s',strtotime($ord_payment_time)) == '00:00:00') { 
						echo date('M j, Y',strtotime($ord_payment_time));
					} else {
						echo date('M j, Y  H:i T', strtotime($ord_payment_time));
					}
				} else {
					echo '&nbsp;';
				}
			
			// Balance due > 0.
			} elseif ($ord_payment_method == "(No Charge)") {
				echo '<span style="color:red"><b>Charges adjustment needed.</b></span>';				
					
			} elseif ($p_user) {
				if ($ord_payment_received == "E") {
					if ($pastDue) {
						echo '<span style="color:red"><b>Payment is Past Due!</b>';
					} else {
						echo "Please mail payment after the closing.";
					}
				} elseif ($ord_payment_received == "Y") {
					echo '<span style="color:red">Payment status conflict! Contact support.</span>';
					
				} elseif ($ord_payment_received == "H") {
					if (!$onlinepmt || !$ord_cc_hold > '') {
						echo '<span style="color:red">'
							. 'Payment status conflict! Contact support.</span>';
							
					} else {
						echo 'Card has been pre-approved but not charged.';
					}
					
				} elseif ($onlinepmt) {
					// no card hold and payment not received
					if (GoodDate($ord_delivered_time)) {
						$txt = "Please make payment immediately.";
						$txt2= "Pay Now";
					} else {
						$txt = "Order cannot be processed until card is approved.";
						$txt2= "Enter Card Info";
					}
					echo '<span style="color:red; font-weight:bold">'
						. $txt . '</span>&nbsp;&nbsp;'; 
//					<a href="javascript: SubmitIt('ccpmt')"><?php echo $txt2;<?php
	
				} elseif (GoodDate($ord_delivered_time)) {
					echo '<span style="color:red; font-weight:bold">'
						. 'Please send payment immediately!'
						. '</span>';
				} else {
					// not paid, not credit card, not delivered.
					echo '<span style="color:red; font-weight:bold">'
						. 'Order cannot be processed until payment is received.'
						. '</span>';
							
				} // end of public user section
				
			} elseif (!isset($_SESSION['sn_can_pay']) || $_SESSION['sn_can_pay'] != "Y") {
				// not public user but can't take payments or remove holds
				echo '&nbsp;';
				if ($onlinepmt) {
					if (!$ord_cc_hold > '') {
						echo '(Awaiting customer card info.)';
					} else {
						echo '(Card has been pre-approved but not charged.)';
					}
				} elseif ($ord_payment_method == "At Closing") {
					echo '&nbsp;';
				} else {
					echo '(Awaiting customer payment.)';
				}
				
			} else {
				// balance due, can take payments and not public user
				if ($nolinks) {
					// don't show links
					echo '&nbsp;';
					
				} elseif (!$onlinepmt) {
					// not credit card
					?><a href="javascript: SubmitIt('payment')">Enter Payment</a><?php
					
				} else {
					// amount due and payment by credit card
					if (GoodDate($ord_payment_time)) {
						// hold info there
						if (date('H:i:s',strtotime($ord_payment_time)) == '00:00:00') { 
							echo date('M j, Y',strtotime($ord_payment_time));
						} else {
							echo date('M j, Y  H:i T', strtotime($ord_payment_time));
						}
					} else {
						// amount due, credit card, not yet paid.
						$txt = '';
						if (strlen($ord_payor_email) == 0) {
							if ($blockedRqstrCC == 'Y') {
								$txt = 'Requestor may not pay by Credit Card.'; 
							} elseif ($blockedRqstrCC == 'C') {
								$txt = 'Requestor has unpaid chargeback.';
							}
						} else {
							if ($blockedPayorCC == 'Y') {
								$txt = "Payor may not pay by Credit Card.";
							} elseif ($blockedPayorCC == 'C') {
								$txt = "Payor has unpaid chargeback.";
							}
						}
						if ($txt > '') { ?>
							<span style="color:red"><b><?php echo $txt;?></b></span><?php
						} else { 
							if ($ord_status == "Delivered" || $ord_status_next == "Delivered") { ?>
								<a href="javascript: SubmitIt('ccpmt')">Pay With Credit Card</a><?php
							} else { ?>
								<a href="javascript: SubmitIt('ccpmt')">Pre-Approve Card</a><?php
								if ($ut == "System Admin") { ?>
									&emsp;<a href="javascript: SubmitIt('payment')">Card Failure</a><?php
								}
							}
						}
					} // end of amount due and not yet paid
				} // end of not nolinks and not online payment
			} // end of balance due, can take payments and not public user ?>                
        </td> <!-- end of payment date or action column -->
<?php		
	} // end of use 2 single columns vs 1 double column ?>
	
        <td id="pmtmethrightcol" style="text-align:center"><?php
			// Right-most cell of Payment Method line.
			if ($p_user) {
				if ($ord_status == "Cancelled" || $ord_status == "Refund Due"
				 || $ord_fee_balance_due <= 0) {
					echo '&nbsp;';
					
				} elseif ($ord_payment_method == "Credit Card") {
					if ($ord_cc_charge > '') {
						// some charges have already been collected. If there is still a balance
						//  it will be collected at re-delivery. If not, show message.
						if ($ord_status == "Delivered") {
							echo '<span style="color:red"><b>Balance Due<br>Contact Management</b></span>';
						} else {
							echo '&nbsp;';
						}
					} elseif ($ord_cc_hold > '') {
						// we already have cc info
						echo '&nbsp;';
					} else {
						?>&nbsp;<a href="javascript: SubmitIt('ccpmt')">Enter Card Info</a><?php
					}
					
				} elseif ($ord_payment_method == "At Closing" && !GoodDate($ord_delivered_time)) { 
					echo '&nbsp;';

				} elseif (strlen($ord_payor_email) == 0 && $blockedRqstrCC != "N" ) {	
					// don't show credit card link.
					echo '&nbsp;';
				} elseif (strlen($ord_payor_email) > 0 && $blockedPayorCC != "N" ) {	
					// don't show credit card link.
					echo '&nbsp;';
				} else {
					// public user, bal > 0, not online payment, not CC blocked ?>
					<a href="javascript: SubmitIt('ccpmt')">Pay By Credit Card</a><?php
				}
				
			} else {
				// not public user
				if ($nolinks) {
					echo '&nbsp;';
					
                } elseif ($ord_status == "Cancelled") {
                	if ($chargeback) {
                		if ($chargeback_paid) { 
                			?><span style="color:red"><b>Repaid Chargeback</b></span><?php
                		} else {
                			?><span style="color:red"><b>Unpaid Chargeback</b></span><?php
                		}
                	} else {
                		echo '&nbsp;';
                	}
                	
                } else {
                	// not cancelled, not public user
					if ($ord_payment_received == "E" && GoodDate($ord_delivered_time)) {
                		?><a href="javascript: SubmitIt('escremind')">Send Closing Reminder</a><?php
                		
					} elseif ($ord_status == "Payment") {
	                	?><a href="javascript: SubmitIt('pmtremind')">Email Reminder</a><?php
						if (isset($_SESSION['sn_can_pay']) || $_SESSION['sn_can_pay'] == "Y") {
		                	if ($blockedRqstrCC == 'Y' || $blockedPayorCC == 'Y') { ?>
		                		<br><a href="javascript: SubmitIt('ccpmt')">Enter Card Info</a><?php
		                	}
	                	}
	                	
					} elseif (!isset($_SESSION['sn_can_pay']) || $_SESSION['sn_can_pay'] != "Y") {
						// can't take payments or remove holds
						echo '&nbsp;';
	                
	                } elseif (!GoodDate($ord_delivered_time)) {
	                	// not yet delivered
	                	if ($ord_payment_method == "Credit Card" && $ord_payment_received == "H"
	                	 && $ord_cc_hold > '') {
							?><a href="javascript: RemoveHold()">Void Pre-Authorization</a><?php
						} else {
							echo '&nbsp;';
						}
					
					} elseif ($ord_payment_method == "Credit Card" && $ord_status == "Delivered") {
						if ($ord_fee_balance_due > 0) {
		                	if ($ord_cc_hold > '') {
								if (($ord_3rd_party_pmt == 'N' && $blockedRqstrCC != "N") 
		               				|| ($ord_3rd_party_pmt == 'Y' && $blockedPayorCC != 'N')) {
		               				?><span style="color:red"><b>Contact ResaleDocPro</b></span><?php
		               			} else {
		               			    ?><a href="javascript: SubmitIt('capture')">Charge to Card</a><?php
		                		}
		                	} else {
		            			?><a href="javascript: SubmitIt('pmtremind')">Email Reminder</a><?php
		                	}
						
						} elseif ($ord_fee_balance_due == 0 && $ut == "System Admin") {
							?><a href="javascript: SubmitIt('chargeback')">Enter Chargeback</a><?php
							
						} else {
							echo '&nbsp;';
						}
						
					} else {
						// not cancelled, not public user, delivered, not credit card.
						echo '&nbsp;';
					}
				} // end of not cancelled, not public user
			} // end of not public user ?>
        </td> <!-- end of right-most cell on Payment Method line. -->
	</tr>

<?php if ($ord_fee_total > 0 && ($ord_payor_name > '' || $ord_payor_email > '')) { ?>
	<!-- Payment Info Line -->
	<tr>
    	<td><?php
    		if ($ord_payment_received == "N") echo "Needed From";
    		if ($ord_payment_received == "Y") echo "Payment Made By";
    		if ($ord_payment_received == "E") echo "Payment Due From";
    		if ($ord_payment_received == "H") echo "Cardholder"; ?>
    	</td>
        <td><?php 
        	if ($ord_payor_name > '') echo $ord_payor_name;
        	elseif ($ord_payment_received == "Y") echo "(Not on file.)";
        	else echo "(Pending)"; ?>
        </td>
        <td><?php echo $ord_payor_company;?></td>
        <td><?php
			if (strlen($ord_payor_email) > 0) { ?>
	        	<a href="mailto:<?php echo $ord_payor_email . $email_subject;?>"><?php echo $ord_payor_email;?></a>
	        <?php
	        } else { ?>
	        	<span style="color:red"><b>(Email is missing.)</b></span><?php
	        } ?>
			<span style="margin-left:10px; margin-right:10px; float:right; font-size:90%"><?php 
	        	echo $ord_payor_phone;?>
	        </span>
	    </td>
	    
		<td style="text-align:center"><?php
			if ($admin) {
				$txt = '';
				if (strlen($ord_payor_email) > 0) {
					if ($blockedPayorCC != 'N') $txt = "No Credit Cards";
					if ($blockedPayorEsc != 'N') {
						if ($txt > '') $txt .= "<br>";
						$txt .= "No Payment at Closing";
					}
				} else {
				 	if ($blockedRqstrCC != 'N') $txt = "No Credit Cards";
					if ($blockedRqstrEsc != 'N') {
						if ($txt > '') $txt .= "<br>";
						$txt .= "No Payment at Closing";
					}
				}
				if ($txt > '') { ?>
					<span style="color:red; font-weight:bold"><?php echo $txt;?></span><?php
				}
				if ($ut == "System Admin" && $ord_payment_method == "Credit Card" && $pfp_recs > 0) { 
					if ($txt > '') echo '<br>'; ?>
					<a href="javascript: CC_Transactions()">Card Transactions</a><?php
				}
				if ($txt == '' && $ut != "System Admin") echo '&nbsp;';
			} else {
				echo '&nbsp;';
			} ?>
		</td>
	</tr><?php
} // end of print payment info line

if (!$onlinepmt && $ord_payment_received != "Y") { ?>
	<tr>
    	<td>Payment Address</td>
        <td colspan="3"><?php 
			$addrStr = $cam_addr . ", " . $cam_city . ", " . $cam_state . " " . $cam_zip;
			echo $camname . ", " . $addrStr;?>
        </td>
        <td style="text-align:center"><?php
			if ($ord_cam == 495) { ?>
            	&nbsp; <?php
			} else { ?>
        		<a href="http://maps.google.com/?q=<?php echo $addrStr;?>" target="_new">Map</a><?php
			} ?>
        </td>
    </tr><?php
} // end of payment address line

// Card Agent line
if ($ord_payment_method == 'Credit Card' && $ord_fee_paid != 'N' 
		&& $agent_name > '' && $agent_name != $ord_payor_name) { ?>
	<tr>
		<td>&emsp;Entered By</td>
		<td><?php 
			if (strlen($agent_name) > 0) {
				echo $agent_name;
				if ($agent_email == $ord_rqstr_email) echo '&ensp;(Requestor)';
			} else {
				echo '&nbsp;';
			} ?>
		</td>
		<td><?php if (strlen($agent_company) > 0) echo $agent_company; else echo '&nbsp;';?></td>
		<td><?php 
			$lnk = '';
			if (strlen($agent_email) > 0) {
				$lnk = '<a href="mailto: ' . $agent_email . '?subject=Order%20' . $ord_number 
					. '&body=Dear%20' . str_replace(' ', '%20', trim($agent_name));
				$ccs = '';
				if ($ord_payor_email != $agent_email || $ord_rqstr_email != $agent_email) {
					if ($ord_payor_email != $agent_email) $ccs = $ord_payor_email;
					if ($ord_rqstr_email != $agent_email) {
						if (strlen($ccs) > 0) $ccs .= ';';
						$ccs .= $ord_rqstr_email;
					}
					if (strlen($ccs) > 0) $lnk .= '&cc=' . $ccs;
				}
				$lnk .= '">' . $agent_email . '</a>';
			} // end of agent email test
			
			echo $lnk;

			if (strlen($agent_phone) > 0) {
				echo '<span style="margin-left:10px; margin-right:10px; float:right; '
					. 'font-size:90%">' . $agent_phone . '</span>';
			}
			if (strlen($lnk) == 0 && strlen($agent_phone) == 0) echo '&ensp;'; ?>
		</td>
		<td>&ensp;</td>
	</tr><?php
} // end of agent line
	
if ($ord_cc_refund > '' || $ord_fee_refunded > 0 || $ord_fee_balance_due < 0) {	?>
    <tr>
    	<td>&emsp;Refunds</td>
        <td><?php
			if ($ord_fee_refunded < 0) 
				echo '<span style="color:red"><b>Refund Error!</b></span>';
				
			elseif ($ord_cc_refund == "Chargeback" || substr($ord_cc_refund, 0, 4) == "Case") 
				echo '<span style="color:red"><b>Chargeback</b></span>';
				
			elseif ($ord_cc_hold > '' && !$ord_cc_charge > '' && $ord_cc_refund > '')
				echo 'Approval was voided.'; 
				 
			elseif ($ord_fee_paid + $ord_fee_refunded == 0) 
				echo 'Full refund.';
				
			elseif ($ord_fee_balance_due < 0)				
				echo '<span style="color:red"><b>Refund Due!</b></span>';
				
			else echo 'Partial refund.'; ?>
        </td>
        <td><?php 
        	if (substr($ord_cc_refund, 0, 4) == "Case") {
        		echo $ord_cc_refund;
        		
			} elseif ($ord_cc_charge > '' && !$ord_cc_refund > '' && $ord_fee_balance_due > 0 
					&& stripos($ord_notes, "chargeback") !== false) { 
				echo '<span style="color:red"><b>Credit Card Chargeback</b></span>';
				
			} elseif ($ord_cc_refund > '') {
				if ($ord_cc_charge > '') echo "Conf - " . $ord_cc_refund; 
				elseif ($ord_cc_hold > '') echo "Void - " . $ord_cc_refund;
				else echo $ord_cc_refund;
				
			} else {
				echo '&nbsp;';			
			} ?>
        </td>
        <td><?php 
			if ($ord_payment_method == "(No Charge)" && $ord_cc_last4 > '') {
				echo 'Card -' . $ord_cc_last4;
			} else {
				echo '(See history and/or notes.)';
			} ?>
        </td>
        <td style="text-align:center"><?php
        	if ($ord_cc_charge > '' && $ord_fee_balance_due < 0) { ?>
        		<a href="javascript: RefundCC()">Refund to Card</a><?php
        	} elseif ($chargeback && !$chargeback_paid && $ut == "System Admin") { ?>
        		<a href="javascript: SubmitIt('cgbkpayment')">Enter Repayment</a><?php
        	} else {
        		echo '&nbsp;'; 
        	} ?>
        </td>
	</tr><?php
} ?>
  	
    <tr id="adminfeeRow">
    	<td>Admin Fee</td>
        <td colspan="3"><?php
			$txt = '';
			$dtetxt = "";
			$agotxt = "";
			
			if (GoodDate($ord_admin_xfer_date)) {
				$dtetxt = " on " . date('M j, Y', strtotime($ord_admin_xfer_date));
			} elseif (GoodDate($ord_delivered_time)) {
				$ago = (time() - strtotime($ord_delivered_time)) /60/60/24;
				$ago = round($ago, 0);
				if ($ago > 1) $agotxt = "&nbsp;&nbsp;It has been pending for " . $ago . " days.";	
			}
			
			if ($cam_admin_fee_tracking == "N") {
				$txt = "(You do not use ResaleDocPro to track admin fees.)";
			} elseif ($ord_admin_xfer_flag == "A") {
				if ($ord_transfer == "N") {
					$txt = "(This report is not for a property transfer.)";
				} elseif ($ord_closing_info == "N") {
					$txt = "(This report does not include closing information.)";
				} elseif ($ca_closing_xfer_fee > 0 && $ord_admin_xfer_amt == 0) {
					$txt = "(Admin fees were waived for this order.)";
				} else {
					$txt = "(Admin fees are not applicable to this order.)";
				}
			} elseif ($ord_admin_xfer_flag == "N") {
				$txt = "This order was flagged 'Not Closing'" . $dtetxt . ".";
			} elseif ($ord_admin_xfer_flag == "P") {
				if ($ord_admin_xfer_amt == 0) {
					$txt = "The warranty deed for this order has not yet been received.";
				} else {
					$txt = "The admin fee for this order has not yet been received.";
				}
				$txt .= $agotxt;
			} elseif ($ord_admin_xfer_flag == "U") {
				$txt = "This order was entered before you began tracking admin fees.";
			} elseif ($ord_admin_xfer_flag == "X") {
				$txt = "The admin fee for this closing will be entered on another order.";
			} elseif ($ord_admin_xfer_flag == "C" ||$ord_status == "Cancelled") {
				$txt = "This order was cancelled, so no admin fee applies.";
			} elseif ($ord_admin_xfer_flag == "Y") {
				if ($ord_admin_xfer_amt > 0) {
					$txt = "This admin fee for this order was received" . $dtetxt . ".";
				} else {
					$txt = "This sale was flagged as being closed" . $dtetxt . ".";
				}
			} else {
				$txt = '<span style="color:red"><b>&quot;' . $ord_admin_xfer_flag 
					. '&quot; is an invalid admin fee flag!</b></span>';
			}
			echo $txt; ?>
        </td>
        <td style="text-align:center"><?php
			if ($nolinks || !$admin) {
				echo '&nbsp;';
				
			} elseif ($ord_admin_xfer_flag == "P") { ?>
				<a href="javascript: AdminFee()">Post Closing</a><br>
            	<a href="javascript: SubmitIt('adminremind')">Closing Reminder</a><?php
            
			} elseif ($ord_admin_xfer_flag == "Y") {
				?><a href="javascript: UncloseOrder()">Unclose Order</a><?php
						
			} else {
				echo "&nbsp;";
			} ?>
        </td>
    </tr>
      
<?php
   	if ($ut == "System Admin" && $ord_status != "Cancelled") { ?>
   	<tr>
   		<td colspan="5" class="adiblue" style="text-align:center; border-style:none">
   			<i>If emails for this order have bounced, click <a href="javascript:BadEmail()">here</a> to drop them and send email.</i>
   		</td>
   	</tr>
<?php
	} 
	if ($admin) { ?>
   	<tr>
   		<td colspan="5" class="adiblue" style="text-align:center; border-style:none<?php
   		if ($ut == "System Admin") echo '; padding-top:0px';?>"><?php
	
		if (GoodDate($ord_delivered_time)) {
			echo '<i>See the Delivery email for documents included with this order.</i>';
		} elseif ($ord_status != "Cancelled") { ?>
   			<i>Click <a href="javascript: SubmitIt('docsinfo')">here</a> to see a list of association documents to be included with this order.</i><?php
   		} ?>
   		</td>
   	</tr><?php
   } ?>
   	
    <tr id="chgsRow">
    	<td>Fees &amp; Charges</td>
        <td colspan="3">
        	<table class="embedded">
<?php		if ($ord_payment_method == "At Closing" && $ord_update_by > ''
			 && $updatesTotal > 0) { ?>
            	<tr>
                	<td colspan="2" style="text-align:center;
 		border-left:none; border-right:none; border-top:none">
                    	<b><i><?php
						if (count($aryUpdates) == 1) {
							echo 'The Update order also has a balance due of ';
						} else {
							echo 'The Updates to this order also have a balance due of ';
						}
						echo DollarAmount($updatesTotal) . '.'; ?>
                    	</i></b>
                    </td>
                </tr>
<?php		} ?>
<?php		if ($ord_payment_method == "At Closing" && $ord_update_for > '') { ?>
				<tr>
					<td>Balance Due from Original Order</td>
					<td style="text-align:right">
						<?php echo "$" . number_format($ord_fee_updated_order, 2);?>
					</td>
				</tr>
<?php		} ?>
						
            	<tr><td>Report Fee</td><td style="width:40%; text-align:right"><?php
            		if ($ord_update_for > '') {
            			if ($prod_update_retail == 0) {
            				echo "(No Charge)";
	            		} else {
		            		if ($ord_payment_method == "At Closing" && $ord_update_for > '') {
		            			// don't print $. It was printed above.
		            		} else {
		            			echo "$";
		            		} 
							echo number_format($ord_fee_report, 2);
						} 
					} else {
						echo '$' . number_format($ord_fee_report, 2);
					} ?>
                </td></tr>
                
<?php		if ($ord_lender_id > -1) { ?>
				<tr><td>Auto Lender Form</td>
                	<td style="text-align:right"><?php 
                		echo number_format($ord_fee_lender, 2);?>
                	</td>
                </tr><?php
			}
			
			// NOTE! Inspection ID may not have been assigned because order has not been paid.
			// Leave BOTH tests in place.  BS
			if ($ord_inspect != "N") { ?>
				<tr>
					<td>Inspection Fee</td>
					<td style="text-align:right"><?php
						if ($ord_inspect == "I" && $ord_fee_inspection == 0) echo "(Included)";
						else echo number_format($ord_fee_inspection, 2);?>
					</td>
				</tr>
<?php		}                 
			if ($ord_rush == "Y" || $ord_fee_rush != 0) { ?>
				<tr>
					<td>Rush Processing</td>
					<td style="text-align:right">
						<?php echo number_format($ord_fee_rush, 2);?>
					</td>
				</tr>
<?php		} 

			// CWD does not charge a credit card convenience fee so, for RCW_64, this 
			//	field is used for the Processing Fee.
			$ord_fee_payment = NumberFromText($ord_fee_payment);
			$txt = '';
			if ($ord_fee_payment > 0) {
				if ($ord_report_form == "RCW_64") $txt = "Processing Fee";
				elseif ($ord_payment_method == "At Closing") $txt = "Payment at Closing";
				else $txt = "Payment by " . $ord_payment_method;
?>
				<tr>
					<td><?php echo $txt;?></td>         	
					<td style="text-align:right">
						<?php echo number_format($ord_fee_payment, 2);?>
					</td>
				</tr>
<?php		}  
            
			if ($ord_print == "Y") { ?>
				<tr>
					<td>Printing Fee</td>
					<td style="text-align:right">
						<?php echo number_format($ord_fee_printing, 2);?>
					</td>
				</tr>
				<tr>
					<td>Handling Charge</td>
					<td style="text-align:right">
						<?php echo number_format($ord_fee_handling, 2);?>
					</td>
				</tr>
				<tr>
					<td><?php
						if (!GoodDate($ord_delivered_time)) echo "Estimated ";?>Shipping</td>
					<td style="text-align:right">
						<?php echo number_format($ord_fee_shipping, 2);?>
					</td>
				</tr>
<?php		} 
  
			$tax = $ord_fee_tax_state + $ord_fee_tax_local + $ord_fee_tax_fed;
			if ($tax > 0) { ?>
				<tr>
					<td>Sales Tax</td>
					<td style="text-align:right">
						<?php echo number_format($tax, 2);?>
					</td>
				</tr>
<?php		} ?>
			
				<tr>
                	<td style="height:25px"><b>Total Charges</b></td>
                    <td style="text-align:right">
						<b>$<?php echo number_format($ord_fee_total, 2);?></b>
					</td>
                </tr>
                
				<tr>
                	<td>Total Paid</td>
                	<td style="text-align:right">
						<?php echo number_format($ord_fee_paid, 2);?>
					</td>
                </tr>
                
<?php		if ($ord_fee_credits != 0) {	?>                
				<tr>
					<td>Credits/Adjustments</td>
					<td style="text-align:right">
						<?php echo number_format($ord_fee_credits, 2);?>
                	</td>
                </tr>
<?php		}    
            
			if ($ord_fee_refunded != 0) {	?>                
				<tr>
					<td>
						<?php if ($chargeback) echo 'Chargeback';
						else echo 'Refunds';?>
					</td>
					<td style="text-align:right">
						<?php echo number_format($ord_fee_refunded, 2);?>
					</td>
				</tr>
<?php		} ?> 
               
				<tr>
					<td style="height:30px"><b><?php
                	if ($ord_fee_balance_due < 0) {
						echo '<span style="color:red">';
						if ($ord_status == "Cancelled" || 
							$ord_status == "Delivered" || 
							$ord_status == "Refund Due") {
							echo 'Refund Due';
						} else {
							echo 'To Be Refunded At Delivery&nbsp;</b>(Pending other charges.)<b>';
						}
						echo '</span>';
					} else {
						echo 'Total Due';
						if ($ord_fee_balance_due > 0) {
							if ($ord_payment_received == "H") {
								echo '</b><br><span class="smallnote">'
									. 'Card shown above will be charged this amount upon delivery.</span><b>';
							} elseif ($ord_payment_method == "At Closing") {
								echo '</b>&emsp;(To be paid at closing.)';
							} else {
								echo '</b>&emsp;<span style="color:red"?=><b>(Due immediately.)</b></span>';
							}
						}
					} ?></b>
					</td>
					<td style="text-align:right"><b><?php 
					if ($ord_fee_balance_due < 0) {
						echo '<span style="color:red">' . 						
						number_format($ord_fee_balance_due, 2) . '</span>';
					} else {
						echo '$' . number_format($ord_fee_balance_due, 2);
					} ?></b>
					</td>
				</tr><?php
			if ($ut == "System Admin") { ?>
				<tr class="noprint">
					<td colspan="2" style="text-align:center; padding-top:5px"><?php
						echo 'Client Share: $' . number_format($ord_share_cam, 2)
							. '<span style="padding-left:25px">ResaleDocPro Share: $' 
							. number_format($ord_share_us, 2) . '</span>'
							. '<span style="padding-left:25px">Net to Client: $' 
							. number_format($ord_net_amount, 2) . '<span>'; ?>
					</td>
				</tr><?php
			} ?>
			</table>
        </td>
        
        <td style="text-align:center; vertical-align:middle; line-height:25px"><?php
        
		if (!$nolinks && !$p_user) { ?>
			<a href="javascript: ViewEmails()">View Order Emails</a><?php
			
			if ($admin && $ord_status != "Refund Due" && $ord_status != "Cancelled")  { 
				?><br><a href="javascript: StatusChange()">Change Status</a><?php
			}

			if ($ut == "System Admin" || (
				$can_edit && $ord_status != "Delivered" 
				&& $ord_status != "Refund Due" && $ord_status != "Cancelled")) { 
				?><br><a href="javascript: SubmitIt('options')">Change Order Options</a><?php
			}
			
			if ($admin && $ord_status != "Cancelled" && $ord_payment_method != "(No Charge)") { 
				?><br><a href="javascript: SubmitIt('charges')">Adjust Charges</a><?php
			}
			
			if ($ord_status == "Cancelled" || $ord_status == "Delivered" || $ord_status == "Refund Due") {
				if ($admin && $ord_fee_balance_due < 0) { 
					?><br><a href="javascript: EnterRefund()">Refund by Check</a><?php
				}
			}
			
			if ($admin && $ord_fee_balance_due == 0 && strlen($ord_archive_file) == 0 
				&& $ord_admin_xfer_flag != "P"
				&& ($ord_status == "Cancelled" || $ord_status == "Delivered")) {
				if ($ord_display == "Y") {
					$lnk2 = "Hide";
				} else {
					$lnk2 = "Unhide";
				}
				?><br><a href="javascript: ShowHideOrder('<?php echo $lnk2;?>')"><?php 
				echo $lnk2;?> This Order</a><?php
			}
			
		} else {
			echo '&nbsp;';
		} ?>
        </td>
    </tr>

	<tr id="billedRow" class="noprint">
	    <td colspan="5" style="text-align:center"><i><?php
        if (GoodDate($ord_billed_time)) {
			echo 'This order was included on the ResaleDocPro invoice dated ' 
				. date('M j, Y', strtotime($ord_billed_time)) . '.';
		} elseif (GoodDate($ord_cancelled_time)) {
			echo 'This order was cancelled before it was billed.';
		} else {
			echo 'This order has not yet been invoiced to your company.'; 
		} ?></i>
    	</td>
    </tr>

    <tr id="notesRow">
    	<td>Notes</td>
        <td colspan="3" style="padding-left:5px"><?php
			if ($ord_notes > '') echo $ord_notes;
			else echo '(no notes)'; ?>
        </td>
        <td style="text-align:center"><?php
        	if (!$nolinks && $admin) { 
				?><a href="javascript: EditNotes()">Edit Notes</a><?php
			} else {
				echo '&nbsp;';
			} ?>
		</td>
    </tr>
    
    <tr id="histRow">
    	<td>Order History</td>
        <td colspan="4">
        	<table class="embedded">
            <tr>
            	<td><b>Date/Time</b>&nbsp;(Eastern)</td>
            	<td><b>Action</b></td>
            	<td><b>User</b></td>
            	<td><b>Notes</b></td>
            	<td><b>Email To</b></td>
            	<td><b>Link</b></td>
            </tr>
<?php
			$conn = ConnectDB();
			$sql = "SELECT orders_history.*, "
				. "email_id, email_type, email_to, email_cc "
				. "FROM orders_history "
				. "LEFT JOIN emails ON hist_email_id = email_id "
				. "WHERE hist_ord_id = '" . $ord_id . "' "
				. "ORDER BY hist_time, hist_id";
		
			$qry = mysqli_query($conn, $sql);
			if (!$qry) { ?>
            	<tr>
            		<td colspan="6" style="text-align:center; height:30px">
						(Could not retrieve order history.)
                	</td>
                </tr><?php
			} else {
				// Get the data.
				while ($row = mysqli_fetch_assoc($qry)) {
					extract($row);
					$emails = "";
					if (is_null($email_to)) $email_to = '';
					if (is_null($email_id)) $email_id = '';
					if (is_null($email_type)) $email_type = '';
					if (strlen($email_to) > 0) {
						if (substr($email_to, strlen($email_to) -1, 1) == ";") {
							$emails = substr($email_to, 0, strlen($email_to) -1);
						} else {
							$emails = $email_to;
						}
						if (strlen($email_cc) > 0) {
							$emails .= ';' . $email_cc;
						}
						
						$emails = str_replace(';', '<br>', $emails);
					}
					if ($emails == "") $emails = "&nbsp;";

					if (strlen($email_id) == 0 || strlen($email_type) == 0) {
						$lnk = '&nbsp;';
					} else {
						$emailfile = $email_type 
							. str_pad('' . $email_id, 8, "0", STR_PAD_LEFT) . '.html';
						if (is_file($siteroot . "/clients/" . $cam_code . "/" 
								. $ord_ca . "/emails/" . $emailfile)) {
							$epath = "../clients/" . $cam_code . "/" . $ord_ca . "/emails/";
							$lnk = '<a href="' . $epath . $emailfile 
								. '" target="_blank">View</a>';
						} elseif (is_file($siteroot . "/emails/" . $emailfile)) {
							$epath = "../emails/";
							$lnk = '<a href="' . $epath . $emailfile 
									. '" target="_blank">View</a>';
						} elseif (strlen($ord_archive_file) > 0) {
							$lnk = '<span style="color:red">(archived)</span>';
						} else {
							$lnk = '<span style="color:red">(missing)</span>';
						}
						clearstatcache();
//						echo '<td>' . $lnk . '</td>';
					}
					if (GoodDate($hist_time)) {
						if (date('H:i:s', strtotime($hist_time)) == "00:00:00") {
							$hist_time = date('Y-m-d', strtotime($hist_time));
						} else {
							$hist_time = date('Y-m-d H:i', strtotime($hist_time));
						}
					} else {
						$hist_time = "&nbsp;";
					}
					if (!$hist_action > '') $hist_action = "&nbsp;";
					if (!$hist_user > '') 	$hist_user = "&nbsp;";
					if (!$hist_note > '')	$hist_note = "&nbsp;";
					echo '<tr><td>' . $hist_time . '</td>';
					echo '<td>' . $hist_action . '</td>';
					echo '<td>' . $hist_user . '</td>';
					echo '<td>' . $hist_note . '</td>';
					echo '<td>' . $emails . '</td>';
					echo '<td>' . $lnk . '</td></tr>';
				}
				mysqli_free_result($qry);
			}
			mysqli_close($conn); ?>
            </table>
        </td>
    </tr>
</table>

<table style="width:99%; border-style:none; text-align:center; margin-top:5px">
    <tr>
<?php
    if ($p_user && $nolinks)	$w = "50%";
    elseif ($p_user)			$w = "33%";
    elseif ($nolinks)			$w = "25%";
    else 						$w = "20%"; 
?>
    	<td class="plain" style="width:<?php echo $w;?>"><?php
    		if ($closelink) { ?> 
	        	<a class="ani" href="javascript: SubmitIt('close')">Close This Page</a><?php
			} else { ?>
	        	<a class="ani" href="javascript: SubmitIt('cancel')">Back</a><?php 
			} ?>
        </td>
                
        <td class="plain" style="width:<?php echo $w;?>">
        	<a class="ani" href="javascript: ShowHide('chgsRow')">Show/Hide Charges</a>
        </td>
<?php 	
	if (!$p_user) { ?>
        <td class="plain" style="width:<?php echo $w;?>">
        	<a class="ani" href="javascript: ShowHide('histRow')">Show/Hide History</a>
        </td>
        <td class="plain" style="width:<?php echo $w;?>">
        	<a class="ani" href="javascript: ShowHide('notesRow')">Show/Hide Notes</a>
        </td><?php
    }
    if (!$nolinks) { ?>
		<td class="plain" style="width:<?php echo $w;?>">
            <a class="ani" href="javascript: SubmitIt('main')">Main Menu</a>
        </td><?php 	
    } 
?>   
    </tr>
</table>

<?php 	
if ($p_user) { ?>
<table style="width:99%; border-style:none; margin-top:16px; margin-bottom:16px">
	<tr>
        <td class="plain" style="width:100%; text-align:center">
        	<input type="button" name="cmdPrint" id="cmdPrint" value="Print This Page" onclick="javascript: PrintPage()" />
    </tr>
</table><?php

} else { ?>

<table style="width:99%; border-style:none; margin-top:16px; margin-bottom:16px">
	<tr>
        <td class="plain" style="width:50%; text-align:center">
        	<input type="button" name="cmdPrint" id="cmdPrint" value="Print This Page" onclick="javascript: PrintPage()" />
        </td>
        <td class="plain" style="width:50%; text-align:center">
        	<input type="button" name="cmdEmail" id="cmdEmail" value="Email Order Info" onclick="javascript: EmailPage()" />
        </td>
    </tr>
</table><?php
} ?>

<?php session_write_close();?>
  
</form>

<script type="text/javascript">

	var err = "<?php echo $err;?>";
	var msg = "<?php echo $msg;?>";

	if (msg > '' && err == '') alert(msg);

	var ut  = "<?php echo $ut;?>";
	var actn = "<?php echo $action;?>";
	var track= "<?php echo $cam_admin_fee_tracking;?>";

	if (actn == 'reload') {
		SubmitIt('');
	}
	

	// Turn off unneeded elements
	var inspn = "<?php echo $ord_inspect;?>";
	if (inspn == "N") document.getElementById("inspectRow").style.display = "none";
	
	var notes = "<?php echo trim($ord_notes);?>";
	if (notes > '' || ut == "System Admin") document.getElementById('notesRow').style.display = "";
	else document.getElementById('notesRow').style.display = "none";
	
	// Buyer/Seller Info
	var rpt = "<?php echo $ord_report_type;?>";
	var cam = "<?php echo $ord_cam;?>";
	var seller = "<?php echo $prod_seller_info;?>";
	if (seller == "N") document.getElementById('sellerRow').style.display = "none"; 
	
	var buyer = "<?php echo $ord_buyer_name;?>";
	if (!(buyer > '') && !(rpt == "Disclosure") && !(rpt == "Escrow")) {
		document.getElementById('buyerRow').style.display = "none";
	}

	var xfer = "<?php echo $ord_transfer;?>";
	if (xfer == 'N') {
		document.getElementById('sellerRow').style.display = "none";
		document.getElementById('buyerRow').style.display = "none";
	}
	
	var ut = "<?php echo $ut;?>";
	var nl = "<?php if ($nolinks) echo 'Y'; else echo 'N';?>";
	if (nl == "Y" || ut == "Public User") {
		document.getElementById('histRow').style.display = "none";
		document.getElementById('notesRow').style.display = "none";
	}

	var admin = "<?php if ($admin) echo "Y"; else echo "N";?>";
	if (admin == "N") {
		document.getElementById('billedRow').style.display = "none";
	}
	
	var delivered = "<?php if (GoodDate($ord_delivered_time)) echo "Y"; else echo "N";?>";
	if (track == "N" || delivered == "N" || ut == "Public User") {
		document.getElementById("adminfeeRow").style.display = "none";
	}
	
	// extra link to credit card transactions.
	// only needed if no cardholder info avail.
	paymeth = "<?php echo $ord_payment_method;?>";
	pfp = <?php echo $pfp_recs;?>;
	if (pfp > 0 && ut == "System Admin" && paymeth == "Credit Card") { 
		pname = "<?php echo trim($ord_payor_name);?>";
		pemail= "<?php echo $ord_payor_email;?>";
		pphone= "<?php echo $ord_payor_phone;?>";
		str = pname + pemail + pphone;
		if (str.length == 0) {
			txt = document.getElementById('pmtmethrightcol').innerHTML;
			if (txt == '&nbsp;') txt = '';
			if (txt > '') txt = txt + '<br>';
			txt = txt + '<a href="javascript: CC_Transactions()">Previous Card Transactions</a>';
			document.getElementById('pmtmethrightcol').innerHTML = txt;
		}
	}			
	document.getElementById('action').value = '';
	document.getElementById('bouncedBuyerCAM').value = '';
</script>

 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
