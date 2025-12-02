<?php
// ini_set('display_errors', FALSE);
// ini_set('log_errors', TRUE);
// ini_set('error_log', 'error_log.txt');
// error_reporting(E_ALL);

/* THINGS TO REMEMBER:
	$qry = mysqli_query($conn, $sql);
	$row = mysqli_fetch_assoc($qry);
	extract($row);

-	Graphic paths are defined as $_SERVER['DOCUMENT_ROOT'] . "\\images\\boa_logo.gif"
	NullPost does not "clean" values, it only allows a default to be set.
	CleanPost removes dangerous characters and, by default, CR/LFs. To retain
		CR/LF, add "N" as 3rd parameter.

	2024-08-08 - Replaced ADI emails with new ones.
	2024-08-06 - Corrected query bug in function OrderCharges.
*/

// Path information.
$siteroot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
$siteroot2 = str_replace('\\', '\\\\', $_SERVER['DOCUMENT_ROOT']);

// RAY-URLS 2021-11-10
$siteURL = ( ($_SERVER['HTTPS'] == 'on') ? 'https://' : 'http://') . $_SERVER['SERVER_NAME']; 

// RAY-URLS 2021-11-10 path for PHP scripts (note no trailing slash)
$softURL = $siteURL . '/software'; 

// Site administrator's email.
$adminemail = "bruce@resaledocpro.com";
$adminallow = "#Treerat!0357";

// Set Global for $browsername.
global $browsername;

// Used to determine the page type passed in encrypted link.
$aryEncrypt = array(0=>"", 2=>'rpts', 3=>"dlvy", 4=>"insp",
	5=>"emls", 6=>"clse", 7=>"pymt", 9=>"info");

// Used for source of blanking lender fields on SmartForms
$aryLenderBlankIf = array();
	$aryLenderBlankIf[] = array("--" 	=> '(Never blanked.)');
	$aryLenderBlankIf[] = array("(n/a)" => "Answer is '(n/a)'");
	$aryLenderBlankIf[] = array("(none)" => "Answer is '(none)'");
	$aryLenderBlankIf[] = array("Zero"	=> "Answer is Zero");
	$aryLenderBlankIf[] = array("Yes" => "Field x is 'Yes'");
	$aryLenderBlankIf[] = array("No"	=> "Field x is 'No'");

// monthAry is used on a lot of pages, so it is defined here.
$monthAry = array("Jan" => 1, "Feb" => 2, "Mar" => 3, "Apr" => 4, "May" => 5, "Jun" => 6,
	"Jul" => 7, "Aug" => 8, "Sep" => 9, "Oct" => 10, "Nov" => 11, "Dec" => 12, "???" => 0);

$monthNumAry = array(1 => "Jan", 2 => "Feb", 3 => "Mar", 4 => "Apr", 5 => "May", 6 => "Jun",
	7 => "Jul", 8 => "Aug", 9 => "Sep", 10 => "Oct", 11 => "Nov", 12 => "Dec");


// Credit card convenience fees.  These are constants that can be edited here as needed.
$convenienceMax1 = 50.01;
$convenienceMax2 = 100;
$convenienceMax3 = 150;
$convenienceFee1 = 4;
$convenienceFee2 = 6;
$convenienceFee3 = 7;
$convenienceFee4 = 8;

// Initially, we are using flat fees for ACH and PayPal.
// ACH and PayPal were never used.  Left here in case the variables still appear in the code.
$ACHFee			 = 5;
$PayPalFee		 = 5;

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

function SessionKill($caller='(unknown)')
{
	// DO NOT CALL UNLESS SESSION HAS BEEN STARTED.

	if (isset($_SESSION)) {
		$_SESSION = array();
		session_destroy();
	} else {
		trigger_error("SessionKill(): No active session.  Called by " . $caller);
	}
	setcookie("ADISESSID", '', time() - 42000, '/');
}

function SessionSet($AllowNoCurrentSession=false, $calledby='(Not Provided)')
{
/*
	THIS FUNCTION MUST BE CALLED ON EVERY PAGE LOAD THAT IS NOT A POP-UP.
	It should replace session_start(). Only exception is adiPayeezyReturn,
	which has to retrieve and send session_id beforehand.

	Sets/Retrieves session based upon:
		(1) Setting of AllowNoCurrent. If true, new session is started and initialized.
		(2) Existing session cookie. If there, session is started and loaded.

	If none of the above, it kills the newly-started session and sends the user
	to the new Expired Session page with parameter to show either Access Denied
	or Session Expired.

	2017-09-15
		If not AllowNoCurrentSession, and no session cookie exists, access is unauthorized.
	2017-09-13
		Added param "why" so that, if start fails, reason can be passed on to adiSessionExpired.
	2017-09-11 - Wincache and cookie are ONLY used by adiPayeezyReturn, which
		starts its own session. Removed cookie logic from here, except for deleting
		it, and added deletion of any Wincache entry.
	2017-09-04 - If no session from cookie, continue to AllowNoCurrent logic.
	2017-09-01 - Routine will use cookies if they are allowed by browser.
	2017-08-28 - SID from GET is no longer allowed.

*/
	global $browsername, $siteroot, $siteURL;

	// If SID was passed as URL parameter, it is NOT a valid call.
	if (isset($_GET['sid'])) {
		$txt = '<br><span style="font-size:125%; color:red; font-weight:bold">Invalid Access</span>'
			.	'<br><br>It appears that you have used an old shortcut to access our site. Please '
			.	'delete that shortcut and replace it with one containing the link below. It will '
			.	'take you to our Login page.<br><br>'
			.	'If this is not the case, please contact Tech Support at (877) 278-5188 so that we '
			.	'can investigate your difficulty.<br><br>'
			.   'The correct login link is: <span style="color:rgb(0,0,242); font-weight:bold">'
			.	'https://www.resaledocpro.com/software/adiLogin.php</span>. Please copy and '
			.	'paste that URL into your new shortcut.<br><br>'
			.	'To log in, click <a href="https://www.resaledocpro.com/software/adiLogin.php">'
			.	'here</a>. Otherwise, please close your browser.';
		die($txt);
	}

	// verify the browser
	$browsername = BrowserVerify();

	// start the session
	if (!session_start()) {
		
		$txt = "SessionSet(): Session start failed. Called by " . $calledby . ". IP was " . UserIP();
		trigger_error($txt);

		$txt = '<br><span style="color:rgb(0,0,242); font-size:120%; font-weight:bold">'
			. 'We Apologize</span><br><br>'
			. "Unfortunately, we cannot process your request at this time. Please try "
			. "completely closing your browser (all tabs) ";
		if (isset($_COOKIE['ADISESSID']) || $calledby == "adiLogin") {
			$txt .= "then logging in again.";
		} else {
			$txt .= "then clicking the link in the email again.";
			trigger_error("No session cookie.");
		}

		$txt .= "<br><br>If you continue to see this message, please contact Tech Support at "
			. "(877) 278-5188.<br><br>";
		setcookie("ADISESSID", '', time()-36000, "/");
		die($txt);
	}

	setcookie("ADISESSID", session_id(), time()+36000, "/");

	if ($AllowNoCurrentSession) {
		// User is not logged in. This should be called only by adiLogin, adiLinkHandler,
		//	and, until old emails flush out, adiInspectionInfo and adiInspectionClose.
		// Set the default session variables.

/*
	If previous session was started this will reset the user's session variables.
	Returning the program of the first session will cause a cookie error on the
	first page change.
*/
	    $_SESSION['sn_active'] 			= 'Y';

	    if ($calledby == "adiLogin") {
			$_SESSION['sn_nosession'] 	= 'N';
		    $_SESSION['sn_vialink'] 	= 'N';
			$_SESSION['sn_user_name'] 	= "";
			$_SESSION['sn_user_status']	= "New";
		} else {
			$_SESSION['sn_nosession'] 	= 'Y';
		    $_SESSION['sn_vialink'] 	= 'Y';
			$_SESSION['sn_user_name'] 	= "(via Link)";
			$_SESSION['sn_user_status']	= "";
		}
	    $_SESSION['sn_via']				= -1;
		$_SESSION['sn_pages'] 			= array("adiLogout.php");
		$_SESSION['sn_return'] 			= '';
		$_SESSION['sn_user_id'] 		= -1;
		$_SESSION['sn_user_type'] 		= "Public User";
		$_SESSION['sn_user_cam'] 		= -1;
		$_SESSION['sn_user_cam_name']	= "";
		$_SESSION['sn_user_rel']		= "";
		$_SESSION['sn_user_short_name'] = "";
		$_SESSION['sn_user_full_name'] 	= "";
		$_SESSION['sn_user_nickname']	= "";
		$_SESSION['sn_user_company']	= "";
		$_SESSION['sn_user_address']	= "";
		$_SESSION['sn_user_city']		= "";
		$_SESSION['sn_user_state']		= "";
		$_SESSION['sn_user_zip']		= "";
		$_SESSION['sn_user_state2']		= "";
		$_SESSION['sn_user_zip2']		= "";
		$_SESSION['sn_user_phone_pri']	= "";
		$_SESSION['sn_user_phone_alt']	= "";
		$_SESSION['sn_user_email']		= "";
		$_SESSION['sn_user_mgmt_reports'] = "N";
		$_SESSION['sn_can_enter']		= "N";
		$_SESSION['sn_can_submit']		= "N";
		$_SESSION['sn_can_approve']		= "N";
		$_SESSION['sn_can_deliver']		= "N";
		$_SESSION['sn_can_print']		= "N";
		$_SESSION['sn_can_ship']		= "N";
		$_SESSION['sn_can_release']		= "N";
		$_SESSION['sn_can_pay']			= "N";
		$_SESSION['sn_can_docs']		= "N";
		$_SESSION['sn_can_cancel']		= "N";
		$_SESSION['sn_can_edit']		= "N";
		$_SESSION['sn_can_inspect']		= "N";
		$_SESSION['sn_client_name']		= '';
		$_SESSION['sn_client_alias']	= '';
		$_SESSION['sn_client_submit'] 	= "N";
		$_SESSION['sn_client']			= 0;
		$_SESSION['sn_assn']			= 0;
		$_SESSION['sn_home']			= 0;
		$_SESSION['sn_user']			= 0;
		$_SESSION['sn_order']			= 0;
		$_SESSION['sn_doc']				= 0;
		$_SESSION['sn_insp']			= 0;
		$_SESSION['sn_browser']			= $browsername;
		return;

	} else {
		// Not allow no current session
		// if session cookie does not exist user is attempting an unauthorized access
		//	OR their session has expired.
		if (!isset($_COOKIE['ADISESSID'])) {
trigger_error("No session cookie found in SessionSet(false).");
			SessionKill($calledby . " via SessionSet - No cookie");
			header("location: " . $siteURL . "/software/adiSessionExpired.php?why=cookie&caller=" . $calledby);

			// Redirect failed.
			$txt = date('Y-m-d H:i:s T', time()) . chr(13) . chr(10)
				. 'SessionSet1(' . $calledby . ')' . chr(13) . chr(10)
				. 'IP ' . UserIP() . chr(13) . chr(10);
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
		}

		// cookie is there, session has been started.
		if (SessionVerify($calledby)) {
			// This is an existing session with the minimun required elements.
			return;

		} else {
			SessionKill($calledby . " via SessionSet - Not verified");
			header("location: " . $siteURL . "adiSessionExpired.php?why=expired&caller=" . $calledby);

			// Redirect failed.
			$txt = date('Y-m-d H:i:s T', time()) . chr(13) . chr(10)
				. 'SessionSet2(' . $calledby . ')' . chr(13) . chr(10)
				. 'IP ' . UserIP() . chr(13) . chr(10);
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
		} // end of bad session verify
	} // end of no current session allowed test

	// Not an existing session, and not AllowNoCurrentSession.
	SessionKill("SessionSet(): Session did not verify.");
	header("location: " . $siteURL . "adiSessionExpired.php?why=unauthorized&caller=" . $calledby);

	// Redirect failed.
	$txt = date('Y-m-d H:i:s T', time()) . chr(13) . chr(10)
		. 'SessionSet3(' . $calledby . ')' . chr(13) . chr(10)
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
}

function SessionTest($pg="")
{
	// Verifies that needed session variables are present for pages ca1 - ca9:

	$main 	= '<br><br>Click <a href="' . "'adiMain.php'" . '">here</a> to continue.';
	$txt = '';

	if ($pg == '') trigger_error("SessionTest(): Missing page id." . $main);

	if (!isset($_SESSION['sn_assn'])) {
		$txt = "No assocation ID in session.";
	} else {
		$a = $_SESSION['sn_assn'];
		if (!$a > '' || !is_numeric($a) || !$a > 0) {
			$txt = "Invalid association ID in session: (";
			if (!$a > '') $txt .= "blank)";
			else $txt .= $a . ")";
		}
	}
	if (strlen($txt) > 0) {
		die($pg . ": " . $txt . $main);
	}

	return true;
}

function SessionVerify($calledby="(unknown)")
{
	// Returns true if minimal session variables are present.
	if (!is_array($_SESSION)) 				return false;
	if (count($_SESSION) == 0) 				return false;
	if (!isset($_SESSION['sn_active']) || $_SESSION['sn_active'] != "Y") return false;
	if (!isset($_SESSION['sn_user_id'])) 	return false;
	if (!isset($_SESSION['sn_user_type']))	return false;
	if (!isset($_SESSION['sn_pages']))		return false;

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
				. "for your SmartForm. "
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
					. "for your SmartForm. "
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

function BrowserVerify($nodie=false)
{

/*
	If parameter nodie is true the browsername is returned even when the
	  function would normally die.

	2022-08-19
	  Reduced Chrome requirement to version 90.
	2022-08-18
	  Require, at least, version 100 for Chrome.
	2022-04-20
	  Dropped error logging for non-standard browser.
	2019-07-13
	  Added Mozilla Firebird to "too old" list.
	2018-08-15
	  Payeezy is no longer supporting IE 10 for hosted checkout, which we use
	    for Approvals.  Changed BrowserVerify accordingly.
	2018-08-08
	  Some browsers are not sending HTTP_USER_AGENT info. This is, apparently,
	    becoming more common due to tightening security.
	  Set to blank if missing.
	2018-04-07
		Blocked faceebookexternalhit.
	2018-04-05
		Added AOL Shield to accepted browsers.  NOTE: NOT TESTED.
	2018-03-29
		Blocked Python-urllib.
	2018-03-15
		Blocked lua-resty.
	2018-01-26
		Blocked HubSpot.
	2017-12-15
		Blocked Apache-HttpClient.
	2017-10-29
		Added DotBot.
		Dropped "/" from "crawler/" to pick up any "crawler", e.g. "IAS Crawler".
		Dropped "/" from bingbot test because they were still getting by.
	2017-10-06
		Added more bots to list.
	2017-10-01
		Added "qwant" to bot list.
	2017-09-26
		Added nodie parameter.
	2017-09-16
		Now called ONLY by SessionSet with AllowNoCurrentSession option.
		No longer sets global. Now returns string with name or (unknown).
		SessionSet loads session var and global.
		Triggers error if bad or unknown.
		Dies if bot or bad.

  NOTE! As of 04/04/2017 this routine no longer verifies the OS.
  Examples of HTTP_USER_AGENT as of 2017-04-03:

	Chrome: 	Mozilla/5.0 (Windows NT 10.0; WOW64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/57.0.2987.133 Safari/537.36

	Firefox:	Mozilla/5.0 (Windows NT 10.0; WOW64; rv:52.0) Gecko/20100101 Firefox/52.0

	Mozilla Firebird: Outdated

	Edge:		Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/51.0.2704.79 Safari/537.36 Edge/14.14393

	Safari:		Mozilla/5.0 (Macintosh; Intel Mac OS X 10_10_5) AppleWebKit/602.4.8 (KHTML, like Gecko) Version/10.0.3 Safari/602.4.8

	iPhone:		Mozilla/5.0 (iPhone; CPU iPhone OS 10_3_3 like Mac OS X) AppleWebKit/603.3.8 (KHTML, like Gecko) Version/10.0 Mobile/14G60 Safari/602.1

	Win7/IE11:	Mozilla/5.0 (Windows NT 6.1; WOW64; Trident/7.0; rv:11.0) like Gecko

	Andriod:	Dalvik/2.1.0 (Linux; U; Android 7.0; SM-G920V Build/NRD90M)

	AOL Shield: Mozilla/5.0 (Windows NT 6.0; rv:52.0) Gecko/20100101 AOLShield/52.4.2   (Added 2018-04-05)

	.NET CLR:	Mozilla/4.0 (compatible; MSIE 8.0; Windows NT 5.1; .NET CLR 2.0.50727; .NET CLR 1.1.4322; .NET CLR 3.0.04506.30; .NET CLR 3.0.04506.648)

*/

	global $browsername;

	if (empty($_SERVER['HTTP_USER_AGENT'])) {
		$browsername = '(unknown)';
		return $browsername;
	}
	$u = $_SERVER['HTTP_USER_AGENT'];
	$bad = false;
	$browser = '';
	$ver = '';

	if (stripos($u, "ahrefs.com") !== false
	 || stripos($u, "bot/") !== false
	 || stripos($u, "chimebot") !== false
	 || stripos($u, "compatible; bingbot") !== false
	 || stripos($u, "compatible; DotBot") !== false
	 || stripos($u, "crawler") !== false
	 || stripos($u, "centurybot") !== false
	 || stripos($u, "facebookexternalhit") !== false
	 || stripos($u, "hubspot") !== false
	 || stripos($u, "ia_archiver") !== false
	 || stripos($u, "ias_crawler") !== false
	 || stripos($u, "lua-resty") !== false
	 || stripos($u, "Mediapartners-Google") !== false
	 || stripos($u, "msnbot-media") !== false
	 || stripos($u, "opensiteexplorer.org") !== false
	 || stripos($u, "python-urllib") !== false
	 || stripos($u, "python-requests") !== false
	 || stripos($u, "qwant") !== false
	 || stripos($u, "slackbot") !== false
	 || stripos($u, "slurp") !== false
	 || stripos($u, "s~virustotalcloud") !== false
	 || stripos($u, "webclient/") !== false
	 || stripos($u, "Wget/") !== false
	 || stripos($u, "yahoo preview") !== false
	 || stripos($u, "yahoo link preview") !== false) {
	 	$txt = '<div style="margin-top:15px; margin-left:15px>'
	 		.	'<span style="font-size:150%; color:red; font-weight:bold">Bot Detected</span><br><br>'
	 		.	'<span style="color:rgb(0,0,248); font-weight:bold; font-size:110%">'
	 		.	'We have identified your browser as a bot.</span><br><br>'
	 		.	'If you are an actual user, please contact Tech Support at (877) 278-5188. If not, '
	 		.	'please remove our site from your scans.</div>';
	 	if ($nodie) return "bot/crawler";
	 	else die($txt);
	}

	if (stripos($u, "Apache-HttpClient") !== false) {
	 	$txt = '<div style="margin-top:15px; margin-left:15px>'
	 		.	'<span style="font-size:150%; color:red; font-weight:bold">Blocked Browser</span><br><br>'
	 		.	'<span style="color:rgb(0,0,248); font-weight:bold; font-size:110%">'
	 		.	'This browser is blocked from use on our site.</span><br><br>'
	 		.	'If you are an actual user, please contact Tech Support at (877) 278-5188. If not, '
	 		.	'please remove our site from your scans.</div>';
	 	if ($nodie) return "blocked browser";
	 	else die($txt);
	}

	if (stripos($u, "Fiddler") !== false) {
	 	$txt = '<div style="margin-top:15px; margin-left:15px>'
	 		.	'<span style="font-size:150%; color:red; font-weight:bold">Blocked Browser</span><br><br>'
	 		.	'<span style="color:rgb(0,0,248); font-weight:bold; font-size:110%">'
	 		.	'Fiddler is blocked from use on our site.</span></div>';
	 	if ($nodie) return "blocked browser";
	 	else die($txt);
	}

	if (stripos($u,"Edge/") !== false) {
		// if Edge is there, any version is good.
		$b = stripos($u, "Edge/") + 5;
		$e = stripos($u, ".", $b);
		$ver = substr($u, $b, $e-$b);
		$browser = "Edge " . $ver;

 	} elseif (stripos($u, "Mozilla Firebird") !== false) {
		// Way too old. Flag it bad.
		$browser = "Firebird (all)";
		$ver = "(all)";
		$bad = true;

 	} elseif (stripos($u, ".NET CLR") !== false) {
 		// This is MSIE, but the tag has space versus slash.
 		// Verify MSIE tab is there.
 		if (stripos($u, "MSIE ") === false) {
 			// flag it bad
 			$browser = ".NET CLR (unknown)";
 			$ver = "(unknown)";
 			$bad = true;
 		} else {
			$b = stripos($u, "MSIE ") + 5;
			$e = stripos($u, ".", $b);
			$ver = substr($u, $b, $e-$b);
			$browser = ".NET CLR/IE " . $ver;
			if ($ver == "11") {
				// it's OK
			} else {
				$bad = true;
			}
 		}

	} elseif (stripos($u, "MSIE/") !== false) {
		// Version 32 or higher.
		$b = stripos($u, "MSIE/") + 5;
		$e = stripos($u, ".", $b);
		$ver = substr($u, $b, $e-$b);
		$browser = "Internet Explorer " . $ver;
		if ($ver == "10" || $ver == "11") {
			// it's OK
		} else {
			$bad = true;
		}

	} elseif (stripos($u, "Trident/") !== false) {
		// Version 6 or higher.
		$b = stripos($u, "Trident/") + 8;
		$e = stripos($u, ".", $b);
		$ver = substr($u, $b, $e-$b);
		$browser = "Trident " . $ver;
		if ($ver < "6") $bad = true;

	} elseif (stripos($u, "Firefox/") !== false) {
		// Version 32 or higher.
		$b = stripos($u, "Firefox/") + 8;
		$e = stripos($u, ".", $b);
		$ver = substr($u, $b, $e-$b);
		$browser = "Firefox " . $ver;
		if ($ver < "32") $bad = true;

	} elseif (stripos($u, "Chrome/") !== false) {
		// Version 40 or higher.
		$b = stripos($u, "Chrome/") + 7;
		$e = stripos($u, ".", $b);
		$ver = substr($u, $b, $e-$b);
		
		$browser = "Chrome " . $ver;
		if (intval($ver) < 90) {
//			trigger_error($browser . " - Version was less than 90.");
			$bad = true;
		}

	} elseif (stripos($u, "Linux") !== false && stripos($u, "Android") !== false) {
// Linux; U; Android 7.0;
		$b = stripos($u, "Android") + 8;
		$e = stripos($u, ";", $b);
		$val = intval(substr($u, $b, $e-$b));
		if ($val < 10) $bad = true;
		$ver = '' . $val;
		$browser = "Android " . $ver;

	} elseif (stripos($u, "iPhone OS ") !== false) {
//		iPhone; CPU iPhone OS 10_3_3
		$b = stripos($u, "iPhone OS") + 10;
		$e = stripos($u, "_", $b);
		$val = intval(substr($u, $b, $e-$b));
		if ($val < 7) $bad = true;
		$ver = '' . $val;
		$browser = "iPhone " . $ver;

	} elseif (stripos($u, "Safari/") !== false) {
		// Version 500 or higher.
		$b = stripos($u, "Safari/") + 7;
		$e = stripos($u, ".", $b);
		$ver = substr($u, $b, $e-$b);
		$browser = "Safari " . $ver;
		if ($ver < "500") $bad = true;

 	} elseif (stripos($u, "Netscape/") !== false) {
 		// None allowed.
 		$browser = "Netscape (any)";
 		$ver = "(Any)";
 		$bad = true;

 	} elseif (stripos($u, "AppleWebKit/") !== false) {
 		// Mac without Safari tag. (??)
		// Version 600 or higher.
		$b = stripos($u, "AppleWebKit/") + 12;
		$e = stripos($u, ".", $b);
		$ver = substr($u, $b, $e-$b);
		$browser = "AppleWebKit " . $ver;
		if ($ver < "600") $bad = true;

	} elseif (stripos($u, "Microsoft Office Excel") !== false) {
		// Excel's built-in browser (??)
		$b = stripos($u, "Microsoft Office Excel");
		$ver = substr($u, $b + 24, 4);
		$browser = "Excel " . $ver;

	} elseif (stripos($u, "AOLShield") !== false) {
		$b = stripos($u, "AOLShield");
		$ver = substr($u, $b + 9, 2);
		$browser = "AOL Shield " . $ver;
	}

 	if ($bad) {
 		$txt = '<span style="color:rgb(0,0,242); font-size:120%; font-weight:bold">'
 			.	"Browser Too Old<br><br></span>"
 			.	"<b>Browser Detected: " . $browser . '<br><br></b>'
 			.	"We're sorry, but your browser appears to be too old to use with our site."
 			.	" Please upgrade to the latest version and try again.<br><br>"
 			.	"We support Internet Explorer 11 or higher, all versions of Edge, Trident 6 or higher, "
 			.	"Firefox 32 or higher, Chrome 90 or higher, and Safari version 7 or higher.<br><br>"
 			.	"If you are using one of these browsers/versions and see this message, please "
 			.	'<a href="mailto:support@resaledocpro.com?subject=Browser%20Too%20Old%20Message'
 			.	'&body=Browser%20Detected:%20' . $browser . '%20%20Ver.%20' . $ver .'">email us</a> '
 			.	"and we'll look into it immediately.<br>";

 		if (!$nodie) die($txt);
	}

	if (stripos($u, "Go-http-client") !== false) {
		$b = stripos($u, "Go-http-client");
		$ver = substr($u, $b + 14, 3);
		$browser = "Go-http " . $ver;
	}

	if (!$browser > '' || !$ver > '') {
		$txt = "BrowserVerify() - Non-standard browser. User agent was " . $u;
		$txt .= ".  IP was " . UserIP();
//		trigger_error($txt);
 	}

	if (!$browser > '') $browser = "(unknown)";
	$browsername = $browser;
	if ($nodie) $browser .= " " . $ver;
	return $browser;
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
				$ary['doc_desc'] 	= "Manual custom lender form.";
				$ary['doc_pages']	= $uploads_pages;
			} else {
				$ary['doc_desc'] 	= "Automated custom lender form.";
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

function Capitalize($txt)
{
// Add logic to upper letters following a dash and to remove trailing period.

// remove extra spaces.
	$txt = trim($txt);
	while(strpos($txt, "  ") !== false) {
		$txt = str_replace("  ", " ", $txt);
	}
	if($txt == "") return "";

	$txt = ucwords($txt);

/*
	Replace improperly capitalized, imbedded words with lower case version.
	Do all multi-word groups first.
*/
	// 3-word groups
    $txt = str_ireplace(" As Far As ", " as far as ", $txt);
    $txt = str_ireplace(" As Well As ", " as well as ", $txt);
    $txt = str_ireplace(" By Means Of ", " by means of ", $txt);
    $txt = str_ireplace(" In Accordance With ", " in accordance with ", $txt);
    $txt = str_ireplace(" In Addition To ", " in addition to ", $txt);
    $txt = str_ireplace(" In Front Of ", " in front of ", $txt);
    $txt = str_ireplace(" In Place Of ", " in place of ", $txt);
    $txt = str_ireplace(" In Spite Of ", " in spite of ", $txt);
    $txt = str_ireplace(" On Account Of ", " on account of ", $txt);
    $txt = str_ireplace(" On Behalf Of ", " on behalf of ", $txt);
    $txt = str_ireplace(" On Top Of ", " on top of ", $txt);
    $txt = str_ireplace(" With Regard To ", " with regard to ", $txt);
    $txt = str_ireplace(" In Case Of ", " in case of ", $txt);
    $txt = str_ireplace(" In Lieu Of ", " in lieu of ", $txt);
    $txt = str_ireplace(" In Leiu Of ", " in lieu of ", $txt);      //Common spelling mistake.
    $txt = str_ireplace(" Vis A Vis ", " vis-a-vis ", $txt);
    $txt = str_ireplace(" Vis-a-vis ", " vis-a-vis ", $txt);
    $txt = str_ireplace(" Vis-A-Vis ", " vis-a-vis ", $txt);

    // 2-word groups
    $txt = str_ireplace(" Even If ", " even if ", $txt);
    $txt = str_ireplace(" Not Only ", " not only ", $txt);
    $txt = str_ireplace(" But Also ", " but also ", $txt);
    $txt = str_ireplace(" According To ", " according to ", $txt);
    $txt = str_ireplace(" Ahead Of ", " ahead of ", $txt);
    $txt = str_ireplace(" As To ", " as to ", $txt);
    $txt = str_ireplace(" Aside From ", " aside from ", $txt);
    $txt = str_ireplace(" Because Of ", " because of ", $txt);
    $txt = str_ireplace(" Close To ", " close to ", $txt);
    $txt = str_ireplace(" Due To ", " due to ", $txt);
    $txt = str_ireplace(" Far From ", " far from ", $txt);
    $txt = str_ireplace(" In To ", " in to ", $txt);
    $txt = str_ireplace(" Inside Of ", " inside of ", $txt);
    $txt = str_ireplace(" Instead Of ", " instead of ", $txt);
    $txt = str_ireplace(" Near To ", " near to ", $txt);
    $txt = str_ireplace(" Next To ", " next to ", $txt);
    $txt = str_ireplace(" On To ", " on to ", $txt);
    $txt = str_ireplace(" Out Of ", " out of ", $txt);
    $txt = str_ireplace(" Outside Of ", " outside of ", $txt);
    $txt = str_ireplace(" Owing To ", " owing to ", $txt);
    $txt = str_ireplace(" Prior To ", " prior to ", $txt);
    $txt = str_ireplace(" Subsequent To ", " subsequent to ", $txt);

    // Single words.
    $txt = str_ireplace(" A ", " a ", $txt);
    $txt = str_ireplace(" An ", " an ", $txt);
    $txt = str_ireplace(" The ", " the ", $txt);
    $txt = str_ireplace(" And ", " and ", $txt);
    $txt = str_ireplace(" But ", " but ", $txt);
    $txt = str_ireplace(" Or ", " or ", $txt);
    $txt = str_ireplace(" So ", " so ", $txt);
    $txt = str_ireplace(" After ", " after ", $txt);
    $txt = str_ireplace(" Before ", " before ", $txt);
    $txt = str_ireplace(" When ", " when ", $txt);
    $txt = str_ireplace(" While ", " while ", $txt);
    $txt = str_ireplace(" Since ", " since ", $txt);
    $txt = str_ireplace(" Until ", " until ", $txt);
    $txt = str_ireplace(" Although ", " although ", $txt);
    $txt = str_ireplace(" Because ", " because ", $txt);
    $txt = str_ireplace(" Both ", " both ", $txt);
    $txt = str_ireplace(" Either ", " either ", $txt);
    $txt = str_ireplace(" Neither ", " neither ", $txt);
    $txt = str_ireplace(" Nor ", " nor ", $txt);

    $txt = str_ireplace(" Aboard ", " aboard ", $txt);
    $txt = str_ireplace(" About ", " about ", $txt);
    $txt = str_ireplace(" Across ", " across ", $txt);
    $txt = str_ireplace(" After ", " after ", $txt);
    $txt = str_ireplace(" Against ", " against ", $txt);
    $txt = str_ireplace(" Along ", " along ", $txt);
    $txt = str_ireplace(" Alongside ", " alongside ", $txt);
    $txt = str_ireplace(" Amid ", " amid ", $txt);
    $txt = str_ireplace(" Amidst ", " amidst ", $txt);
    $txt = str_ireplace(" Among ", " among ", $txt);
    $txt = str_ireplace(" Amongst ", " amongst ", $txt);
    $txt = str_ireplace(" Around ", " around ", $txt);
    $txt = str_ireplace(" As ", " as ", $txt);
    $txt = str_ireplace(" Aslant ", " aslant ", $txt);
    $txt = str_ireplace(" Astride ", " astride ", $txt);
    $txt = str_ireplace(" At ", " at ", $txt);
    $txt = str_ireplace(" Atop ", " atop ", $txt);
    $txt = str_ireplace(" Before ", " before ", $txt);
    $txt = str_ireplace(" Behind ", " behind ", $txt);
    $txt = str_ireplace(" Below ", " below ", $txt);
    $txt = str_ireplace(" Beneath ", " beneath ", $txt);
    $txt = str_ireplace(" Beside ", " beside ", $txt);
    $txt = str_ireplace(" Besides ", " besides ", $txt);
    $txt = str_ireplace(" Between ", " between ", $txt);
    $txt = str_ireplace(" Beyond ", " beyond ", $txt);
    $txt = str_ireplace(" But ", " but ", $txt);
    $txt = str_ireplace(" By ", " by ", $txt);
    $txt = str_ireplace(" Despite ", " despite ", $txt);
    $txt = str_ireplace(" Down ", " down ", $txt);
    $txt = str_ireplace(" During ", " during ", $txt);
    $txt = str_ireplace(" Except ", " except ", $txt);
    $txt = str_ireplace(" Following ", " following ", $txt);
    $txt = str_ireplace(" For ", " for ", $txt);
    $txt = str_ireplace(" From ", " from ", $txt);
    $txt = str_ireplace(" In ", " in ", $txt);
    $txt = str_ireplace(" Inside ", " inside ", $txt);
    $txt = str_ireplace(" Into ", " into ", $txt);
    $txt = str_ireplace(" Like ", " like ", $txt);
    $txt = str_ireplace(" Near ", " near ", $txt);
    $txt = str_ireplace(" Next ", " next ", $txt);
    $txt = str_ireplace(" Notwithstanding ", " notwithstanding ", $txt);
    $txt = str_ireplace(" Of ", " of ", $txt);
    $txt = str_ireplace(" Off ", " off ", $txt);
    $txt = str_ireplace(" On ", " on ", $txt);
    $txt = str_ireplace(" Onto ", " onto ", $txt);
    $txt = str_ireplace(" Over ", " over ", $txt);
    $txt = str_ireplace(" Since ", " since ", $txt);
    $txt = str_ireplace(" Than ", " than ", $txt);
    $txt = str_ireplace(" Through ", " through ", $txt);
    $txt = str_ireplace(" Throughout ", " throughout ", $txt);
    $txt = str_ireplace(" Till ", " till ", $txt);
    $txt = str_ireplace(" To ", " to ", $txt);
    $txt = str_ireplace(" Toward ", " toward ", $txt);
    $txt = str_ireplace(" Towards ", " towards ", $txt);
    $txt = str_ireplace(" Under ", " under ", $txt);
    $txt = str_ireplace(" Underneath ", " underneath ", $txt);
    $txt = str_ireplace(" Unlike ", " unlike ", $txt);
    $txt = str_ireplace(" Until ", " until ", $txt);
    $txt = str_ireplace(" Up ", " up ", $txt);
    $txt = str_ireplace(" Upon ", " upon ", $txt);
    $txt = str_ireplace(" Via ", " via ", $txt);
    $txt = str_ireplace(" With ", " with ", $txt);
    $txt = str_ireplace(" Within ", " within ", $txt);
    $txt = str_ireplace(" Without ", " without ", $txt);

    $txt = str_ireplace(" Betwixt ", " betwixt ", $txt);
    $txt = str_ireplace(" Circa ", " circa ", $txt);
    $txt = str_ireplace(" Cum ", " cum ", $txt);
    $txt = str_ireplace(" Per ", " per ", $txt);
    $txt = str_ireplace(" Sans ", " sans ", $txt);
    $txt = str_ireplace(" Unto ", " unto ", $txt);
    $txt = str_ireplace(" Versus ", " versus ", $txt);

	// force upper case for article following a dash + space.
	$txt = str_ireplace("- a ", "- A ", $txt);
	$txt = str_ireplace("- an ", "- An ", $txt);
	$txt = str_ireplace("- the ", "- The ", $txt);

	// force upper case for any character immediately following a dash.
	for ($i = 1; $i <= strlen($txt) -1 ; $i++) {
    	if (substr($txt, $i, 1) == "-")
    		$txt = substr($txt, 0, $i) . ucfirst(substr($txt, $i+1));
	}

	// special for court cases.
	$txt = str_ireplace(" V. ", " v. ", $txt);
	$txt = str_ireplace(" V ", " v. ", $txt);

	// special for Spanish.
	$txt = str_ireplace(" De ", " de ", $txt);
	$txt = str_ireplace(" Del ", " del ", $txt);
	$txt = str_ireplace(" El ", " el ", $txt);
	$txt = str_ireplace(" La ", " la ", $txt);

	// force upper case for first letter.
	$txt = ucfirst($txt);
	return $txt;
} // end of function Capitalize()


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
		$dte = date('Y-m-d H:i', strtotime($dte . " " . $tz . ' Hours'));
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
		
	$sql = 'SELECT COUNT(*) FROM pfp_data WHERE '
		.	'pfp_cgbk_date IS NOT NULL AND pfp_cgbk_paid IS NULL AND ';
	if (strlen($zip) > 0) {
		$sql .= 'pfp_return LIKE "% ' . $zip . '%" AND ';
	}
	
	$sql .= "( " . $where . ')';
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
	
	if ($cc != "N") {
		mysqli_close($conn);
		return $ac . "|" . $cc . "|" . $re;
	}
	
	// finally, check for matching agent
	if (strlen($dom) > 0) {
		$where = 'pfp_agent_email LIKE "%' . $dom . '" ';
	}
	if (strlen($phn) > 0 || strlen($pri_phone) > 0 || strlen($alt_phone) > 0) {
	  	if (strlen($phn) > 0) {
			if (strlen($where) > 0) $where .= "OR ";
	  		$where .= 'pfp_agent_phone LIKE "' . $phn .'%" ';
	  	}
	  	if (strlen($pri_phone) > 0) {
			if (strlen($where) > 0) $where .= "OR ";
	  		$where .= 'pfp_agent_phone LIKE "' . $pri_phone .'%" ';
	  	}
	  	if (strlen($alt_phone) > 0) {
			if (strlen($where) > 0) $where .= "OR ";
	  		$where .= 'pfp_agent_phone LIKE "' . $alt_phone .'%" ';
	  	}
	} // end of at least one phone is there
	
	// note that agent_info does not include zip. if the agent was logged in, it will
	//   have their UID.
	
	$sql = 'SELECT pfp_agent_info FROM pfp_data WHERE '
		.	'pfp_cgbk_date IS NOT NULL AND pfp_cgbk_paid IS NULL AND NOT pfp_cgbk_work = "Y"'
		.	' AND ( ' . $where . ')';
	$qry = mysqli_query($conn, $sql);

	if (!$qry) {
		trigger_error("Function Chargebacks() - Query of pfp_data for related agents failed:\n"
			. "  Err: " . mysqli_error($conn)
			. "\n  SQL: " . $sql . "\nCalled by " . $calledby);
	} else {
		$rows = mysqli_num_rows($qry);
		if ($rows == 0) {
			// no agent matches
			$pfp_agent_info = '';
		} elseif (strlen($zip) == 0) {
			// any records means agent
			$cc = "C";
			$re = "Agent";
		} else {
			while($row = mysqli_fetch_row($qry)) {
				$t = $row[0];
				// UID is in last line of pfp_agent_info, preceeded by " (UID " and followed by ")"
				// "(UID " may not be there. Could have "(linked user)";
				$t = trim($t);
				$t = trim($t, ")");
				$pos = strpos($t, "UID");
				if ($pos !== false) {
					// isolate the UID
					$uid = substr($t, $pos + 4);
					if (!is_numeric($uid)) {
						trigger_error("Function Chargebacks(): Isolated agent UID was not numeric: " . $uid);
					} else {
						$sql2 = 'SELECT user_zip FROM users WHERE user_id = ' . $uid;
						$qry2 = mysqli_query($conn, $sql2);
						if (!$qry2) {
							trigger_error("Function Chargebacks(): UID agent query failed:\n  Err:" 
								. mysqli_error($conn) . "\n  SQL: " . $sql2 . "\n");
						} else {
							if (mysqli_num_rows($qry2) > 0) {
								$cc = "C";
								$re = "Agent";
							}
							mysqli_free_result($qry2);
						} // end of good users query
					} // end of UID isolated string is numeric
				} // end of UID found
			} // end of read while
		} // end of pfp rows returned and zip > ''
		mysqli_free_result($qry);
	} // end of good query
	
	mysqli_close($conn);	
	return $ac . "|" . $cc . "|" . $re;
	
} // end of function Chargebacks

function CheckBoxPost($fld='')
{
	if ($fld > '') {
		if (isset($_POST[$fld])) return "Y";
		else return "N";
	} else {
		return '';
	}
}

function CheckboxTable($lookuptbl, $fldvalue, $changename, $cols, $nonebyitself)
{
	// Generates a table of checkboxes for standard lu_xxxxxx tables.

// CheckboxTable("lu_facilities", $ca_facilities_list, "Amenity", 3, true);
	$ckname = strtolower($changename);
	$wdth = round(100 / $cols, 0);

	echo '<table style="width:100%; border-style:none">';
	$sql2 = "SELECT lu_value, list_order FROM " . $lookuptbl . " ORDER BY list_order";

	$conn2 = ConnectDB();
	$qry2 = mysqli_query($conn2, $sql2);
	if (!$qry2) {
		mysqli_close($conn2);
		die("Unable to retrieve list from " . $lookuptbl . ".");
	}
	$cnt = 0;
	$idx = 0;
	while ($row2 = mysqli_fetch_row($qry2)) {
		if ($cnt == 0) echo '<tr>';
		echo '<td style="width:' . $wdth . '%; padding-right:8px">'
			. '<input type="checkbox" name="' . $ckname . '" id="' . $ckname
			. '" value="' . $row2[0] . '" onclick="Changed' . $changename . '(' . $idx . ')" ';
		if (stripos($fldvalue, $row2[0]) !== false) echo 'checked ';
		echo '/>&nbsp;' . $row2[0] . '</td>';
		$cnt++;
		$idx++;
		if ($cnt == $cols || ($nonebyitself && $row2[0] == "(None)")) {
			echo '</tr>';
			$cnt = 0;
		}
	}
	mysqli_free_result($qry2);
	mysqli_close($conn2);

	if ($cnt > 0) echo '</tr>';

	echo '</table>';
}

function Clean($txt)
{
	// Changes double quotes to single quotes.
	$txt = trim($txt);
	if ($txt == '') return '';
	$txt = str_replace('\\"',"'",$txt);
	$txt = str_replace("\\'","'",$txt);
	return $txt;
}

function CleanFileName($f='', $extn=true)
{
/*
	Removes all special & unprintable characters from the input string. 
	This is mainly an issue with files being uploaded by a Mac.
	Use ONLY for the file name.  Including the path will result in the path separators being removed.

		< (less than)
        > (greater than)
        : (colon)
        " (double quote)
        / (forward slash)
        \ (backslash)
        | (vertical bar or pipe)
        ? (question mark)
        * (asterisk)

    - Integer value zero, sometimes referred to as the ASCII NUL character.
    - Characters whose integer representations are in the range from 1 through
      31, except for alternate data streams where these characters are
      allowed. For more information about file streams, see File Streams.
    - Any other character that the target file system does not allow.
    
    - Do not use the following reserved names for the name of a file:
        CON, PRN, AUX, NUL, COM1, COM2, COM3, COM4, COM5, COM6, COM7, COM8,
        COM9, LPT1, LPT2, LPT3, LPT4, LPT5, LPT6, LPT7, LPT8, and LPT9.		
*/
	$f .= '';  										// forces to be string
	if (strlen($f) == 0) return '';

	$f = urldecode($f);								// Some of the file names have "%20", etc.

	$orig = $f;
	
	$bads = array("<", ">", ":", ";", ",", '"', "/", "\\", "|", "?", "*");
	// / must be doubled for PHP to find.
	// don't do "." right now
	
	foreach($bads as $c) {
		while (strpos($f, $c) !== false) {
			$f = str_replace($c, " ", $f);
		}
	}	
	
	// remove all double spaces
	while(strpos($f, "  ") !== false) {
		$f = str_replace("  ", " ", $f);
	}
	$f = trim($f);
	
	if ($extn) {
		// Verify file extension is present.  If found, force to lower case.  If not, return.
		$e = strrpos($f, ".");
		if ($e !== false) {
			// Remember: 0 relative.  $e is the locaiton of the "."
			$ext = strtolower(substr($f, $e));
			$f = substr($f, 0, $e);
		} else {
			return $f;
		}
	} else {
		// no extension
		$ext = '';
	}

	while (strpos($f, '.') !== false) {			// replace any periods in the file name with a space.
		$f = str_replace(".", " ", $f);
	}
	while (strpos($f, '  ') !== false) {			// Remove multiple spaces.
		$f = str_replace("  ", " ", $f);
	}
	while (strpos($f, '--') !== false) {			// Remove multiple dashes.
		$f = str_replace("--", "-", $f);
	}
	while (strpos($f, '__') !== false) {			// Remove multiple underscores.
		$f = str_replace("__", "_", $f);
	}
	while (strpos($f, ' - ') !== false) {			// Remove leading/trailing spaces around dash.
		$f = str_replace(" - ", "-", $f);
	}
	while(strpos($f, "+") !== false) {				// Replace any "+" with "&"
		$f = str_replace("+", "&", $f);
	}
	
	$f = trim($f, "-");								// Remove leading and trailing dashes
	$f = trim($f, "&");
	$f = trim($f);
	if (strlen($f) == 0 || $f == '_') return '';

	$f2 = '';
	for ($i = 0; $i < strlen($f); $i++) {
		$drop = false;
		$v = ord(substr($f, $i, 1));
		if ($v < 48 && $v != 32 && $v != 38 && $v != 45)	$drop = true;
			// anything before zero except for a space, &, or dash.
		if ($v > 57 && $v < 65) 							$drop = true;
			// > "9" and less than "A"
		if ($v > 90 && $v < 97 && $v != 95) 				$drop = true;
			// > "Z" and less than "a" except for underscore.
		if ($v > 122)										$drop = true;
			// anything after "z"

		if ($drop) {
			str_replace(chr($v), " ", $f);
		}
	}
	while (strpos($f, '  ') !== false) {			// Remove resulting multiple spaces.
		$f = str_replace("  ", " ", $f);
	}
	$f = trim($f, "-");
	$f = trim($f);
	
	$bads = array("CON", "PRN", "AUX", "NUL", "COM1", "COM2", "COM3", "COM4", "COM5", "COM6", "COM7", 
		"COM8", "COM9", "LPT1", "LPT2", "LPT3", "LPT4", "LPT5", "LPT6", "LPT7", "LPT8", "LPT9");		
	$tst = strtoupper($f);
	foreach($bads as $t) {
		if ($tst == $t) return '';
	}
	
//	if (stripos($orig, "*") !== false) {
//		trigger_error("Modified file name from '" . $orig . "' to '" . $f . "'");
//	}
	return $f . $ext;
}

function CleanPost($controlname='', $dflt='')
{
	if ($controlname == '') return '';
	if (isset($_POST[$controlname])) return CleanText($_POST[$controlname]);
	else return $dflt;
}

function CleanText($str='', $leaveCRLFs='N')
{
	$str = trim($str);
	if ($str == '') return '';
	if (is_numeric($str)) return $str;

	$str = str_replace("\\", "", $str);
	$str = str_replace("\0", "", $str);
	$str = str_replace("\xla", "", $str);
	$str = str_replace('"', "'", $str);
	if (strlen($str) == 0) return '';

	while (!strpos($str, "''") === false) {
		$str = str_replace("''", "'", $str);
	}
	if ($leaveCRLFs == 'N') {
		$str = str_replace("\n", " ", $str);
		$str = str_replace("\r", " ", $str);
		$str = str_ireplace("<br>", " ", $str);
	}
	return trim($str);
}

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

function ConnectDB($dbtype="")
{
	global $siteroot, $err;
	if (!isset($err)) $err = '';

	// Hard code host, user & pwd below.
	$hostname = 'localhost';
	$username= 'bruce';
	$password= 'Resales!23';
	$dbid = 'adi';

/*
	// Select proper connection.
	if (strlen($dbtype) > 0) {
		$dbtype = strtolower($dbtype);
		if (stripos($dbtype, "test") !== false) {
			$dbid = 'aditest';
		} else {
			$dbid = 'adi';
		}
	} elseif (stripos($siteroot, "aditest") !== false) {
		$dbid='aditest';
	} else {
		$dbid = 'adi';
	}
*/
	// Connect to database.
	$dbc=mysqli_connect($hostname, $username, $password);
	if (!$dbc) {
		$err .= "Could not connect to database host.";
		return false;
	} elseif (mysqli_select_db($dbc, $dbid)) {
		return $dbc;
	} else {
		die('Could not select ' . $dbid . ' database.  Please contact Tech Support.');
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

	$sql = "DELETE FROM deliveries WHERE del_ord = " . $id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) return "DeleteOrder: Failed deleting deliveries.";

	$sql = "DELETE FROM discounts WHERE dis_ord = " . $id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) return "DeleteOrder: Failed deleting discounts.";

	$sql = "DELETE FROM downloads WHERE dnld_ord = " . $id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) return "DeleteOrder: Failed deleting downloads.";

	// delete email files, too.
	$sql = "SELECT email_id, email_type FROM emails WHERE email_order = " . $id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) return "DeleteOrder: Failed retrieving list of emails.";
	while($row = mysqli_fetch_assoc($qry)) {
		extract($row);
		$fn = $siteroot . "/emails/" . $email_type . str_pad('' . $email_id, 8, "0", STR_PAD_LEFT) . ".html";
		if (is_file($fn)) unlink($fn);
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

function delTree($dir='')
{
	if (!$dir > '') return false;
   	$files = array_diff(scandir($dir), array('.','..'));
    foreach ($files as $file) {
      (is_dir("$dir/$file") && !is_link($dir)) ? delTree("$dir/$file") : unlink("$dir/$file");
    }
    return rmdir($dir);
}

function DollarAmount($num=0)
{
	if (!is_numeric($num)) $num = 0;
	if ($num < 0) return "- $" . number_format(($num * -1), 2);
	else return "$" . number_format($num, 2);
}

function EmailArray($eml='', $ary='', $name='')
{
// NOTE: if more than 1 address is found, $name will not be used.

	if (!is_array($ary)) {
		trigger_error("Function EmailArray: Variable for array is not an array.");
		return array();
	}

	$eml = EmailPrep($eml);
	if (!$eml > '') return $ary;

	$a = explode(";", $eml);
	if (count($a) == 1) {
		$ary[$eml] = $name;
		return $ary;
	}

	foreach ($a as $e) {
		$ary[$e] = '';
	}
	return $ary;
}

function EmailPrep($e='')
{
	// Removes all trash from a string of emails and returns corrected string.
	// Tests for and removes any duplicate emails from the string.
	if ($e == '') return '';

	$e = strtolower($e);

	// remove all mailto:
	$e = str_replace("mailto:", "", $e);

	// address may be "John Jones <john.jones@abc.com>"
	// below would create "John;Jones;<john.jones@abc.com>", which is wrong.
	// added filter to be sure that "..@..[period]" pattern exists before
	//	address is added to temporary array, and also removed any "<" and ">".

	// remove > and <
	$e = str_replace("<", "", $e);
	$e = str_replace(">", "", $e);

	// replace all spaces, commas and CR/LF with ";"
	$e = str_replace(",", ";", $e);
	$e = str_replace(" ", ";", $e);
	$e = str_replace('\r', ";", $e);
	$e = str_replace('\n', ";", $e);

	// replace all pairs of ; with single ;
	while (strpos($e, ";;") > -1) {
		$e = str_replace(";;", ";", $e);
	}

	// remove leading and trailing ";"
	$e = trim($e, ";");

	if (!$e > '') return '';

	// Remove any duplicates by writing to an indexed array.
	$ary1 = explode(";", $e);
	$ary2 = array();
	foreach ($ary1 as $v) {
		if (strpos($v, "@") !== false) {
			$at = strpos($v, "@");
			if (strpos($v, ".", $at) !== false) {
				$ary2[$v] = $v;
			}
		}
	}

	// rebuild the string
	$e = '';
	foreach ($ary2 as $key => $v) {
		$e .= ";" . $v;
	}
	$e = trim($e, ";");
	return $e;
}

function ErrorPage($msg='', $head='', $goto='')
{
	// Displays error with continue link to either Main or Logout.

	if (!$msg > '') return;

	if ($goto > '') {
		$lnk = $goto;
	} elseif (isset($_SESSION['sn_vialink'])) {
		if ($_SESSION['sn_vialink'] == "N") $lnk = "adiMain.php";
		else $lnk = "adiLogout.php";
	} elseif (isset($_SESSION['sn_nosession'])) {
		if ($_SESSION['sn_nosession'] == "N") $lnk = "adiMain.php";
		else $lnk = "adiLogout.php";
	} else {
		$lnk = "adiLogout.php";
	}

	$txt = '<div style="margin-top:20px; margin-left:10px">';

	if ($head > '') {
		$txt .=	'<span style="color:red; font-size:140%; font-weight:bold">'
			. $head . '</span><br><br>';
	}

	$txt .= '<span style="color:rgb(0,0,248); font-weight:bold; font-size:110%">' . $msg . '</span>'
		. '<br><br>If this error persists, contact Tech Support.<br><br>'
		. 'Click <a href="' . $lnk . '">here</a> to continue.</div>';

	die($txt);
}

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

function FormatDollars($txt)
{
	// remove dollars and commas.
	$txt = str_replace("$", "", $txt);
	$txt = str_replace(",", "", $txt);

	if (strlen($txt) == 0) return '';
	elseif (!is_numeric($txt)) return $txt;
	else return number_format($txt, 2);
}

function FormatPhone($txt)
{
	// remove all non-numeric characters.
	$txt = trim($txt);
	if ($txt == '') return '';
	$out = '';
	for ($i=0; $i < strlen($txt); $i++) {
		if (substr($txt, $i, 1) < "0" || substr($txt, $i, 1) > "9") {
			// don't transfer character
		} else {
			$out .= substr($txt,$i,1);
		}
	}
	$txt = $out;

	// test remaining length.
	if (strlen($txt) < 10) return $txt;

	// reformat.
	if (strlen($txt) == 10)
		$txt = "(" . substr($txt, 0, 3) . ") " . substr($txt, 3, 3) . "-" . substr($txt, 6);
	else
		$txt = "(" . substr($txt, 0, 3) . ") " . substr($txt, 3, 3) . "-" . substr($txt, 6, 4)
		. " x " . substr($txt, 10);

	return($txt);
}

function GenerateRandomPassword() {
    $length = 8;
    $pickfrom = "23456789abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ";
    $pwd = "";

    for ($p = 0; $p < $length; $p++) {
		$rn = mt_rand(0, strlen($pickfrom)-1);
        $pwd .= substr($pickfrom, $rn, 1);
    }

    return $pwd;
}

function GetACHFee($totalgoods=0)
{
	global $ACHFee;
	return $ACHFee;
}

function GetConvenienceFee($totalgoods=0)
{
	global $convenienceMax1, $convenienceMax2, $convenienceMax3;
	global $convenienceFee1, $convenienceFee2, $convenienceFee3, $convenienceFee4;

	if 		($totalgoods < $convenienceMax1) 	return $convenienceFee1;
	elseif 	($totalgoods < $convenienceMax2)	return $convenienceFee2;
	elseif 	($totalgoods < $convenienceMax3)	return $convenienceFee3;
	else 										return $convenienceFee4;
}

function GetFirstChunk($inp='', $maxsize=0)
{
	// returns position of last space before character count reaches $maxsize
	if (!$inp > '' || $maxsize == 0) return '';
	$pos = 0;
	$x = 0;
	while ($pos < $maxsize && $x < $maxsize) {
		if (strpos($inp, " ", $pos) === false) {
			if ($pos == 0) return substr($inp, 0, $maxsize);
			else return substr($inp, 0, $pos);
		} else {
			$new = strpos($inp, " ", $pos + 1);
			if ($new > $maxsize) return substr($inp, 0, $pos);
			$pos = $new;
		}
		$x++;
	}
	return $inp;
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

function GoodDate($dt='', $tst2000=true)
{
	if (!$dt > '') return false;
	if (date('Y-m-d', strtotime($dt)) == '1969-12-31') {
		// the passed date was invalid
		return false;
	}
	if ($tst2000) {
		if (date('Y', strtotime($dt)) > '1999') return true;
		else return false;
	}
	return true;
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

function HTMLPrep($txt='')
{
	// Re-converts data prepped by ReadPrep for HTML display.
	// Special logic forces copyright & registered to be superscripted.
	if (!$txt > '') return '';
	$txt = SavePrep($txt, false);
	$txt = str_replace("&copy;", '<span style="font-size:smaller"><sup>&copy;</sup></span>', $txt);
	$txt = str_replace("&reg;", '<span style="font-size:smaller"><sup>&reg;</sup></span>', $txt);
	return $txt;
}

function HTMLtoPlainText($t='', $calledby="(Unknown)")
{
	if (strlen($t) == 0) return '';

	if (strpos('<table', $t) !== false) {
		trigger_error("Function HTMLtoPlainText does not process tables. Called by " . $calledby);
		die("Table found in text to be converted by HTMLtoPlainText().");
	}

	$t = str_replace("<br>", "\r\n", $t);
	$t = str_replace("&nbsp;", " ", $t);
	$t = str_replace("&thinsp;", " ", $t);
	$t = str_replace("&ensp;", " ", $t);
	$t = str_replace("&emsp;", "  ", $t);
	$t = str_replace("</ol>", "\r\n</ol>", $t);
	$t = str_replace("</ul>", "\r\n</ul>", $t);
	$t = str_replace("<li", "\r\n - <li", $t);
	$t = strip_tags($t);
	$t = html_entity_decode($t, ENT_QUOTES, "UTF-8");

	return $t;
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

function is_alpha($str='')
{
	// returns true unless a digit is found.
	if (strlen($str) == 0) return true;
	for ($x = 0; $x < strlen($str); $x++) {
		$s = substr($str, $x, 1);
		if ($s >= "0" && $s <= "9") return false;
	}
	return true;
}

function is_letter($str='')
{
	// returns false if anything other than a letter is found.
	if (strlen($str) == 0) return false;
	for ($x = 0; $x < strlen($str); $x++) {
		$s = substr($str, $x, 1);
		if (($s >= "A" && $s <= "Z") || ($s >= "a" && $s <= "z")) {
			// do nothing
		} else {
			return false;
		}
	}
	return true;
}

function is_number($str='')
{
	// returns false if anything other than a digit is found.
	if (strlen($str) == 0) return false;
	for ($x = 0; $x < strlen($str); $x++) {
		$s = substr($str, $x, 1);
		if ($s < "0" || $s > "9") return false;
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

function KillFolder($path)
{
    if (is_dir($path) === true)
    {
        $files = array_diff(scandir($path), array('.', '..'));

        foreach ($files as $file)
        {
            KillFolder(realpath($path) . '/' . $file);
        }
		clearstatcache(true);
        return rmdir($path);
    }

    else if (is_file($path) === true)
    {
    	clearstatcache(true);
        return unlink($path);
    }

    return false;
}

function KillHTML($txt)
{
	// Removes all carrots and characters between them.
	// NOTE: PHP function html_entity_decode only removes
	// 	encoded CHARACTERS.  This one also remove tags.
	$c = true;
	while ($c)
	{
		if (strpos($txt,"<") === false) $c = false;
		else {
			$pos1 = strpos($txt,"<");
			if (strpos($txt,">") === false) $c = false;
			else {
				$pos2 = strpos($txt,">");
				if ($pos1 == 0) $left = '';
				else $left = substr($txt,0,$pos1);

				if ($pos2 == strlen($txt) + 1) $right = '';
				else $right = substr($txt,$pos2+1);

				$txt = $left . $right;
			}
		}
	}

	// Replaces all &..; with proper character.
	// html_entity_decode converts $nbsp; to ASCII 160,
	//	not ASCII 20, so do it separately.
	$txt = str_replace('&nbsp;', " ", $txt);
	$txt = html_entity_decode($txt, ENT_QUOTES, "UTF-8");

	// Any other &..; are removed.
	$c = true;
	while ($c)
	{
		if (strpos($txt,"&") === false) $c = false;
		else {
			$pos1 = strpos($txt,"&");
			if (strpos($txt,";") === false) $c = false;
			else {
				$pos2 = strpos($txt,";");
				// must be no more than 7 long.
				if ($pos2 - $pos1 < 8) {
					if ($pos1 == 0) $left = '';
					else $left = substr($txt,0,$pos1);

					if ($pos2 == strlen($txt) + 1) $right = '';
					else $right = substr($txt,$pos2+1);

					$txt = $left . $right;
				}
			}
		}
	}

	return $txt;
}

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

function LinkEncrypt($n="", $type="")
{
	global $aryEncrypt;
	$div = array(89, 59, 96, 72, 97, 63);
	$seq = array(3,1,5,0,2,4);
	$typ = 0;

	foreach($aryEncrypt as $i => $t) {
		if ($t == $type) {
			$typ = $i;
			break;
		}
	}

	if ($n > '' && is_numeric($n)) {
		// fill to 6 digits
		$n = str_pad($n, 6, "0", STR_PAD_LEFT);
		// divide into 6 digits
		$digits = str_split($n);
		// shuffle the digits
		$a = array();
		foreach ($seq as $oldpos => $newpos) {
			$a[] = $digits[$newpos];
		}

		$tot = 0;
		$out = "";
		for ($x=0; $x<6; $x++) {
			$item = intval($a[$x]) * $div[$x];
			$tot += $item;
			$item = str_pad($item, 3, "0", STR_PAD_LEFT);
			$out .= $item;
		}

		$ck = "" . $tot;
		$ck = substr($ck, strlen($ck) - 1);
		return $typ . substr($out, 0, 10) . $ck . substr($out, 10);

	} else {
		return "Invalid ID.";
	}
}

function LinkDecrypt($lnk="")
{
	$div = array(89, 59, 96, 72, 97, 63);
	$seq = array(3,1,5,0,2,4);

	// Remove ">" and any following info from link. Needed for bad copy/paste.
	if (stripos($lnk, ">") !== false) $lnk = substr($lnk, 0, 20);

	// Test length and content
	if (strlen($lnk) != 20 || !is_numeric($lnk)) return "Invalid link.";

	// Remove first digit (the type indicator - no longer needed)
	$lnk = substr($lnk, 1);

	// remove and save check digit.
	$cko = substr($lnk, 10, 1);
	$str = substr($lnk, 0, 10) . substr($lnk, 11);

	// split into groups of 3 and get total. Last digit of total is checkdigit.
	$ary = str_split($str, 3);
	$tot = 0;
	foreach ($ary as $val) {
		$tot += intval($val);
	}
	$ckn = "" . $tot;
	$ckn = substr($ckn, strlen($ckn)-1);

	if ($cko != $ckn) return "Invalid link.";

	// divide each group of 3 by amount from array and build
	//	single-digit string of results.
	$str = '';
	for ($x=0; $x<6; $x++) {
		$d = intval($ary[$x]) / $div[$x];
		$str .= $d;
	}

	// put digit back into proper order.
	$a = str_split($str);
	$o = array();
	$x = 0;
	$str = '';
	for ($x=0; $x<6; $x++) {
		$o[$seq[$x]] = $a[$x];
	}
	ksort($o);
	foreach($o as $c) {
		$str .= $c;
	}

	// remove any leading zeros.
	while(substr($str, 0, 1) == "0") { $str = substr($str, 1); }

	return $str;
}

function LoadStatesArray($country="USA", $filter="Select, States")
{
	// country & filter can be comma-delimited lists.
	$cWhere = '';
	$whereS = '';
	$filter = str_replace(" ", "", $filter);

	global $conn;

	$sqlS = "SELECT StateAbbr FROM lu_states ";
	$whereS = addWhere('StateAbbr <> "--"', $whereS);

	if (strtoupper($country) != "ALL") {
		$aryC = explode(",", $country);
		$cWhere = '';
		foreach($aryC as $c) {
			$cWhere = ' OR Country = "' . $c . '"';
		}
		if ($cWhere > '') {
			$cWhere = "(" . substr($cWhere, 4) . ")";
			$whereS = addWhere($cWhere, $whereS);
		}
	}

	if (strtoupper($filter) != "ALL") {
		$aryC = explode(",", $filter);
		$cWhere = '';
		foreach($aryC as $c) {
			$cWhere .= ' OR Filter = "' . $c . '"';
		}
		if ($cWhere > '') {
			$cWhere = "(" . substr($cWhere, 4) . ")";
			$whereS = addWhere($cWhere, $whereS);
		}
	}

	$sqlS .= $whereS . " ORDER BY seqn";

//die($sqlS);

	$qryS = mysqli_query($conn, $sqlS);
	if (!$qryS) {
		$err = mysqli_error($conn);
		return "Bad Query: " . $err . "  " . $sqlS;
	}
	if (mysqli_num_rows($qryS) == 0) return $sqlS;

	$ary = array();
	while ($rowS = mysqli_fetch_row($qryS)) {
		$ary[] = $rowS[0];
	}

	return $ary;
}

function NameParse($n='')
{
/*
	Takes input and splits into 2 fields, first & last.
	Returns bar-delimited string.
	
	* This does not currently alter case of letters. Add if needed. * 
	
	First test is for business. If found, all goes into last.
	Next, test for multiple "&":					Joe Smith & Roger Jones & Dwight Baker	
		No reliable way to parse, so put all in last name.
	Test for single "&"								Joe & Betty Smith, Joe Smith & Betty Jones, Jones & Smith
		One word on both sides, all last.			Smith & Jones
		If one word to left, double first.			Joe & Betty		Smith
		More, double both.							Joe/Betty		Smith/Jones
	Finally, handle single person					Joe Smith
	
	What about "John & Betty & Joe Smith"?  No, will probably be "John, Betty[,] & Joe Smith".
*/

	if (strlen($n) == 0) return "|";
	
	$prefixes = array(
		"MR" 	=> "Mr.",
		"MS" 	=> "Ms.",
		"MRS"	=> "Mrs.",
		"MISS"	=> "Miss",
		"DR"	=> "Dr.",
		"REV"	=> "Rev."
	);
	
	$suffixes = array(
		"I"		=> "I",
		"II"	=> "II",
		"III"	=> "III",
		"IV"	=> "IV",
		"V"		=> "V",
		"JR"	=> "Jr.",
		"SR"	=> "Sr.",
		"MD"	=> "M.D.",
		"PHD"	=> "Phd.",
		"ESQ"	=> "Esq.",
		"TRUSTEE"	=> "Trustee"	// John Smith, Trustee
	);
	
	$businesses = array(
		"CO"	=> "Co.",
		"INC"	=> "Inc.",
		"LLC"	=> "LLC",
		"LLP"	=> "LLP",
		"PC"	=> "PC",
		"PLLC"	=> "PLLC",			
		"TRUST"	=> "Trust",			// Joeseph Jones Trust
		"FIRM"	=> "Firm"			// Baker Law Firm
	);
	
	$names = array();
	$first = '';
	$last = '';
	$counts = array();
	
	// replace double quotes
	$n = str_replace('"', "'", $n);
	
	$a = explode(" ", $n);
	$e = count($a);
	
	if ($e == 1) return "|" . $n;
	
	// test last element for business
	$tst = strtoupper(str_replace(".", "", $a[$e-1]));
	if (array_key_exists($tst, $businesses)) {
		return "|" . $n;
	}
	
	$ands = substr_count($n, "&");
	if ($ands > 1) {
		// put all in last
		return ("|" . $n);
		
	} elseif ($ands == 1) {
		// break into parts
		$pass = 0;
		$fixed = array();
		$fulls = explode("&", $n);	
 
		foreach ($fulls as $side) {	// words has one element for each word within a group of &
			$side = trim($side);
			$words = explode(' ', $side);
			
			// if last word in words is a suffix, add it to previous one and remove last one
			if (count($words) > 1) {
				for($x=1; $x<count($words); $x++) {		// start with 2nd element
					$tst = strtoupper(str_replace(".", "", $words[$x]));
					if (array_key_exists($tst, $suffixes)) {
						$words[$x-1] .= ' ' . $words[$x];
						unset($words[$x]);
						$x--;
					}
				}
			}
			
			// now look for initials
			if (count($words) > 1) {
				for($x=1; $x<count($words); $x++) {		// start with 2nd element
					if (strlen($words[$x]) == 1 ||
							(strlen($words[$x]) == 2 && substr($words[$x],1,1) == ".") ) {
						$words[$x-1] .= ' ' . $words[$x];
						unset($words[$x]);
						$x--;
					}
				}
			}
			
			$fixed[$pass] = $words;	
			$counts[$pass] = count($words);
			$pass++;
		} // end of fulls loop
		
		$l = $fixed[0];
		$r = $fixed[1];
		
		if ($counts[0] == 1 && $counts[1] == 1) {	
			// Smith & Jones
			return "|" . trim(implode(' ', $l)) . " & " . trim(implode(" ", $r));
		}
		
		if ($counts[0] == 1) {
			// John | Betty Ann Smith
			$last = $r[count($r)-1];
			$r[count($r)-1] = '';
			$first = trim(implode(' ', $l)) . " & " . trim(implode(" ", $r));
			return $first . "|" . $last;
			$join = " & ";
		} else {
			$join = " / ";
		}
		
		$last = $l[count($l)-1] . " / " . $r[count($r)-1];
		unset($l[count($l)-1]);
		unset($r[count($r)-1]);
		$first = trim(implode(' ', $l)) . $join . trim(implode(" ", $r));
		return $first . "|" . $last;
	}
	
	// no "&"
	$words = explode(" ", $n);	
	// if last word in words is a suffix, add it to previous one and remove last one
	if (count($words) == 1) {
		return "|" . $n;
	} else {
		$tst = strtoupper(str_replace(".", "", $words[count($words)-1]));
		if (array_key_exists($tst, $suffixes)) {
			$last = $words[count($words)-2] . ' ' . $words[count($words)-1];
			unset($words[count($words)-1]);
			unset($words[count($words)-1]);
		} else {
			$last = $words[count($words)-1];
			unset($words[count($words)-1]);
		}
		$last = trim($last);
		$first = trim(implode(" ", $words));
		return $first . "|" . $last;
	}
	return "ERROR|";
} // end of function NameParse()

function NullPost($controlname='', $dflt='')
{
	if ($controlname == '') return $dflt;
	if (isset($_POST[$controlname])) return $_POST[$controlname];
	else return $dflt;
}

function NumberFromText($txt="", $zero="Y")
{

	if ($zero == "N" || $zero == "n") $zero = "N";
	else $zero = "Y";

	// remove dollars, commas and spaces.
	$txt = str_replace("$", "", $txt);
	$txt = str_replace(",", "", $txt);
	$txt = str_replace(" ", "", $txt);

	if (strlen($txt) == 0) {
		if ($zero == 'Y') return 0;
		else return '';
	}

	$txt = strtolower($txt);
	if ($txt == "(n/a)" || $txt == "(none)" || $txt == "(no data)" || $txt == "--" || $txt == "-") {
		if ($zero == 'Y') return 0;
		else return '';
	}

	$txt = str_replace("(", "-", $txt);
	$txt = str_replace(")", "", $txt);

	if (substr($txt, strlen($txt)-1, 1) == "-") {
		$txt = "-" . substr($txt, 0, strlen($txt) -1);
	}

	if (is_numeric($txt)) return $txt;
	elseif ($zero == 'Y') return 0;
	else return '';
}

function NumPost($fld='', $dflt=0)
{
	if ($fld == '') return $dflt;
	$txt = CleanPost($fld, $dflt);
	return TextToNumber($txt);
}

function NumberPrint($num, $dec=0, $zero="Y")
{
	if (strlen($num) == 0) {
		if ($zero == 'Y') return number_format(0, $dec);
		else return '';
	}
	return number_format($num, $dec);
}

function OnlinePayment($tst='')
{
	if (!$tst > '') return false;
	if ($tst == "Credit Card" || $tst == "PayPal" || $tst == "ACH") return true;
	else return false;
}

function OptYN($fld, $value)
{
	echo '&nbsp;&nbsp;';
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="Y" ';
	if ($value == 'Y') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />Yes&nbsp;&nbsp;';
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="N" ';
	if ($value == 'N') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />No&nbsp;&nbsp;';
}

function OptYNU($fld, $value)
{
	echo '&nbsp;&nbsp;';
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="Y" ';
	if ($value == 'Y') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />Yes&nbsp;&nbsp;';
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="N" ';
	if ($value == 'N') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />No&nbsp;&nbsp;';
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="U" ';
	if ($value == 'U') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />Unknown&nbsp;&nbsp;';
}

function OptYNURep($fld, $value)
{
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="Y" ';
	if ($value == 'Y') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />Yes&nbsp;&nbsp;';
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="N" ';
	if ($value == 'N') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />No<br>';
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="U" ';
	if ($value == 'U') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />No Representation';
}

function OptYNUA($fld, $value)
{
	echo '&nbsp;&nbsp;';
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="Y" ';
	if ($value == 'Y') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />Yes&nbsp;&nbsp;';
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="N" ';
	if ($value == 'N') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />No&nbsp;&nbsp;';
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="U" ';
	if ($value == 'U') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />Unknown&nbsp;&nbsp;';
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="N" ';
	if ($value == 'N') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />(n/a)&nbsp;&nbsp;';
}

function OptionsFromArray($aryIn,$arySelected)
{
	// Creates option list from single-dimensional array with array element as both
	// option value and text.
	foreach ($aryIn as $value) {
		echo '<option value="'. $value . '"';
		if ($value == $arySelected) echo ' selected="selected"';
		echo '>'.$value.'</option>';
	}
}

function OptionsFromArray2($aryIn, $arySelected)
{
	// Creates option list from mulit-dimensional array with array key as option value and array value as option text.
	foreach ($aryIn as $key => $value) {
		echo '<option value="'. $key . '"';
		if ($key == $arySelected) echo ' selected="selected"';
		echo '>'.$value.'</option>';
	}
}

function OptionsFromArray3($aryIn, $arySelected)
{
	// Creates option list from multi-dimensional array that uses array key for both option text and value.
	foreach ($aryIn as $key => $value) {
		echo '<option value="'. $key . '"';
		if ($key == $arySelected) echo ' selected="selected"';
		echo '>'.$key.'</option>';
	}
}

function OptionsFromIndexedArray($aryIn, $arySelected)
{
	// Creates option list from indexed array with array value as both option and text.
	foreach ($aryIn as $key => $value) {
		echo '<option value="'. $value . '"';
		if ($value == $arySelected) echo ' selected="selected"';
		echo '>'.$value.'</option>';
	}
}

function OptionsFromSubArray($aryIn='', $aryPos='0', $selValue='')
{
	// Creates option list from multi-dimensional array in which that array's value is a second array.
	// aryPos can be index (number) or text value.
	foreach ($aryIn as $key => $ary) {
		$txt = $ary[$aryPos];
		echo '<option value="'. $key . '"';
		if ($key == $selValue) echo ' selected="selected"';
		echo '>'.$txt.'</option>';
	}
}

function OptionsFromSubArray2($aryIn='', $selValue='')
{
	// Creates option list from multi-dimensional array in which that array's value is an associative array.
	// The key for the sub array is used as the option value and the key's value as the text.  This allows
	// for the options appearing in a predefined order instead of key order.
	foreach ($aryIn as $key => $ary) {
		$val = key($ary);
		$txt = $ary[$val];
		echo '<option value="'. $val . '"';
		if ($val == $selValue) echo ' selected';
		echo '>'.$txt.'</option>';
	}
}

function OptionsFromSubArray3($aryIn='', $selValue='', $key=0, $display=1)
{
	// Creates option list from multi-dimensional array in which that array's value is an array.
	// The last two parameters are the elements in the subarray to use for the value and text.
	foreach ($aryIn as $listorder => $ary) {
		$val = $ary[$key];
		$txt = $ary[$display];
		echo '<option value="'. $val . '"';
		if ($val == $selValue) echo ' selected';
		echo '>'. $txt . '</option>';
	}
}

function OptionsFromQuery($qryStr, $qryValueField, $qryDisplayField, $qrySelected)
{
	// Creates option list from provided query.
	$qryDBC = ConnectDB();
	$qryRst = mysqli_query($qryDBC, $qryStr);
	if (!$qryRst) {
		$err = mysqli_error($qryDBC);
		mysqli_close($qryDBC);
		echo '<option value="SQL ERROR">'.$err.'</option>';
		return;
	}
	while ($qryRow = mysqli_fetch_row($qryRst)) {
		$value = $qryRow[$qryValueField];
		$display = $qryRow[$qryDisplayField];
		if (strlen($value) > 0 && strlen($display) > 0) {
			echo '<option value="'.$value.'"';
			if ($value == $qrySelected) echo ' selected="selected"';
			echo '>'.$display.'</option>';
		}
	}
	mysqli_free_result($qryRst);
	mysqli_close($qryDBC);
}

function OptionGroupsFromQuery ($qryStr, $qryValueField, $qryDisplayField, $qrySelected, $qryGroupOn)
{
	// Creates option list with option groups from provided query.
	$qryDBC = ConnectDB();
	$qryRst = mysqli_query($qryDBC, $qryStr);
	if (!$qryRst) {
		$err = mysqli_error($qryDBC);
		mysqli_close($qryDBC);
		echo '<option value="ERROR">'.$qryStr.'</option>';
		return;
	}
	$oldGroup = '';
	$first = 'Y';
	while ($qryRow = mysqli_fetch_row($qryRst)) {
		$value = $qryRow[$qryValueField];
		$display = $qryRow[$qryDisplayField];
		$group = $qryRow[$qryGroupOn];

		if ($group != $oldGroup) {	// This is a new Group.
			echo '<option value=""></option>';
			if ($first == 'N') echo '</optgroup>';
			else $first = 'N';
			echo '<optgroup label="' . $group . '">';
			$oldGroup = $group;
		}
		if (strlen($value) > 0 && strlen($display) > 0) {
			echo '<option value="'.$value.'"';
			if ($value == $qrySelected) echo ' selected="selected"';
			echo '>'.$display.'</option>';
		}
	}
	if ($first == 'N') echo '</optgroup>';
	mysqli_close($qryDBC);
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
	if (strlen($spcl_price) > 0) {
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

function PageError($pg='', $err='(unknown)', $sub='Error on Web Page', $diag=false)
{
	$txt = str_replace("<br />", "  ", $err);
	$txt = str_replace("<br/>", "  ", $txt);
	$txt = str_replace("<br>", "  ", $txt);
	trigger_error($txt);

	if ($sub == "") $sub = 'Error on Web Page';
	$eml = str_replace("<br />", "%0D%0A", $err);
	$eml = str_replace("<br>", "%0D%0A", $eml);
	$eml = htmlentities($eml);

	$htm = $err . '<br><br>'
		. 'If the error persists, <a href="mailto: support@resaledocpro.com?subject=' . $sub
		. '&body=Re: Page ' . $pg . '%0D%0A%0D%0ADear Tech Support,%0D%0A%0D%0AI was shown the following '
		. 'error message:%0D%0A%0D%0A' . $eml . '%0D%0A%0D%0APlease call or email with '
		. 'assistance.%0D%0A%0D%0AThank you,%0D%0A%0D%0AName:%20%0D%0APhone:%20%0D%0A%0D%0A">Email Tech Support</a>'
		. '<br><br>';
	if ($diag) {
		$htm .= '<a href="javascript: window.opener.location.replace(' . "'adiMain.php'" . '); window.close()">Main Menu</a>';
	} else {
		$htm .= '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
	}
	echo $htm;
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

function PageHeader($prtText='', $cw="Y", $logout="Y", $title_only=false, $nologo=false)
{
	global $siteroot;

	if ($title_only) {
	echo '<table style="width:99%; background-color:rgb(0,0,242); color:white; border-style:none; '
		."font-weight:bold; font-family:'Georgia, Times, Times New Roman, serif'" . '">'
		.'<tr><td style="width:100%; height:75px; vertical-align:middle; padding-left:10px; font-size:165%">'
		. $prtText . '</td></tr></table>';

	} elseif ($cw == "Y") {
	echo '<div style="width:100%; height:75px; vertical-align:middle; background-color:rgb(0,0,242); color:white">'
		.'<table style="width:99%; border-style:none; border-collapse:collapse">'
			.'<tr>'
				.'<td style="width:10px; border-style:none; vertical-align:top">'
				.	'<input style="border-style:none; background-color:rgb(0,0,242); color:rgb(0,0,242); '
				.	'width:2px; height:2px; outline:none; font-size:1px; margin:0px; position:absolute" '
				.	'id="verytop" name="verytop" value="" />'
				.'</td>'
				.'<td style="height:60px; border-style:none; padding-top:2px; padding-left:5px; '
				.	'vertical-align:middle; font-size:165%">'
					.'<b>' . $prtText . '</b>'
				.'</td>'
				.'<td style="border-style:none; text-align:right; vertical-align:middle">';
				if ($nologo) {
					echo '&nbsp';
				} else {
					echo '<a href="#"><img src="images/logo.png" alt="ResaleDocPro Logo" name="Logo" '
					.'id="Logo" height="45" style="border-style:none; padding-top:10px"></a>';
				}
				echo '</td>'
				.'<td style="border-style:none; padding-left:30px; vertical-align:middle; text-align:left">'
					.'<span>'
					.'&quot;Everything you need to know about an association.&quot;&nbsp;</span>'
					. '<span style="font-size:50%"><sup>TM</sup></span>'
				.'</td>'
				.'<td style="border-style:none; padding-top:2px;text-align:right; vertical-align:top; float:right">'
				.	'<span style="font-size:60%">&copy;&nbsp;ResaleDocPro</span>';
		if ($prtText != "Please Log In" && $logout != "N") {
			echo '<br><br><a style="color:white; font-size:90%" href="adiLogout.php">Log Out</a>';
		}
		echo 	'</td>'
			.'</tr>'
		.'</table>'
		.'</div>';

	} else {

	echo '<div style="background-color:rgb(0,0,242); color:#FFF; font-family:'
		. "'Georgia, Times, Times New Roman, serif'" , '">'
		.'<table style="width:99%; border-style:none; border-collapse:collapse">'
			.'<tr>'
				.'<td style="width:10px; border-style:none; vertical-align:top">'
				.	'<input style="border-style:none; background-color:rgb(0,0,242); color:rgb(0,0,242); '
				.	'width:2px; height:2px; outline:none; font-size:1px; margin:0px; position:absolute" '
				.	'id="verytop" name="verytop" value="" />'
				.'</td>'
				.'<td style="height:60px; border-style:none; padding-top:2px; padding-left:5px; vertical-align:middle; font-size:165%; font-family:serif ">'
					.'<b>' . $prtText . '</b>'
				.'</td>'
				.'<td style="border-style:none; text-align:right; vertical-align:middle">';
				if ($nologo) {
					echo '&nbsp;';
				} else {
					echo '<a href="#"><img src="images/logo.png" alt="ResaleDocPro Logo" name="Logo" '
					.'id="Logo" height="45" style="border-style:none; padding-top:10px"></a>';
				}
				echo '</td>'
/*
				.'<td style="border-style:none; padding-top:2px; font-size:50%; text-align:right; vertical-align:top; float:right">'
				.	'&copy;&nbsp;2019 Association Data, Inc.'
				.'</td>'
*/
			.'</tr>'
		.'</table>'
		.'</div>';
	}

	if (stripos($siteroot, "aditest") !== false) {
		echo '<p style="font-size:200%; color:#F00; margin-top:10px; margin-bottom:10px">'
			. '<b>Test System - Do not use for live processing!</b></p>';
	} elseif (stripos($siteroot, "adinew") !== false) {
		echo '<p style="font-size:200%; color:#F00; margin-top:10px; margin-bottom:16px">'
			. '<b>Development System - Not for live processing!</b></p>';
	}
}

function paren_amount($amt=0, $dolsign=true, $dashesforzero=false)
{
	if (!is_numeric($amt)) $amt = 0;
	$txt = number_format($amt, 2);
	if ($amt < 0) {
		$txt = substr($txt, 1);
		if ($dolsign) $txt = "$" . $txt;
		$txt = "(" . $txt . ")";
	} else {
		if ($dolsign) $txt = "$". $txt . "&nbsp;";
	}
	if ($dashesforzero && $amt == 0) $txt = "--&nbsp;";
	return $txt;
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

function PCase($str)
{
	// forces first letter of each word of string to upper case.
	$str = ucfirst(strtolower($str));

	return($str);
}

function PDFPageCount($document='')
{
	if (strlen($document) == 0) return 0;
	if (!is_file($document)) {
		clearstatcache();
		return 0;
	}
	clearstatcache();

    // Surround with double quotes in case file name has spaces
	$document = '"' . $document . '"';

    $cmd = "D:\\WWWRoot\\aditest\\software\\PDF_Page_Counter\\bin64\\pdfinfo.exe";  // Windows

	$exe = "$cmd " . $document;

    // Parse entire output
    exec($exe, $output);

    if (!is_array($output) || count($output) == 0) return 0;

    // Iterate through lines
    $pagecount = 0;
    foreach($output as $op)
    {
        // Extract the number
        if(preg_match("/Pages:\s*(\d+)/i", $op, $matches) === 1)
        {
            $pagecount = intval($matches[1]);
            break;
        }
    }
    return $pagecount;
}

function PDFPrep($rec)
{
/*
	Converts HTML characters in input record back to text for display
		in text boxes and textareas.  Use this function after retrieving
		records from the database.
	Input can be single item with output of single item or array of fields
		retrieved by a query with output array with same indexes.

	If array, all fields in the array will be processed.  If field is to be
		displayed as HTML on the page, it must be converted back
		using SavePrep() before doing so.

	From Experts Exchange: $str = preg_replace('/(\\\r)?\\\n/', "\n", $str);

	2017-02-01 - Created from ReadPrep().  This version converts the character
		set from UTF-8 to ISO-8859-1.
*/
	if (is_null($rec)) return '';
	$ary = array();

	if (is_array($rec)) $ary = $rec;
	else $ary['val'] = $rec;

	foreach($ary as $i => $v) {
		// set nulls to blank
		if (is_null($v)) $v = '';
		// don't change numeric data
		if (!is_numeric($v)) {
			// nl2br() outputs '<br />'. It must be retained.
			$v = str_ireplace('<br />', '<br>', $v);
			$v = str_ireplace('<br >', '<br>', $v);
			$v = html_entity_decode($v, ENT_QUOTES, 'ISO-8859-1');
			$v = preg_replace('/<br>/', "\n", $v);
		}
		$ary[$i] = $v;
	}
	if (is_array($rec)) return $ary;
	else return $ary['val'];
}

function RadiosFromQuery($sqlR, $fld, $value)
{
	$connR = ConnectDB();
	$qryR = mysqli_query($connR, $sqlR);
	if (!$qryR) {
		mysqli_close($connR);
		die("Radio query for " . $fld . " failed.");
	}

	while ($rowR = mysqli_fetch_row($qryR)) {
		echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="' . $rowR[0] . '" ';
		if ($rowR[0] == $value) echo 'checked ';
		echo '/>' . $rowR[0] . '&nbsp;&nbsp;';
	}
	mysqli_free_result($qryR);
	mysqli_close($connR);
}

function ReadPrep($rec='')
{
/*
	Converts HTML characters in input record back to text for display
		in text boxes and textareas.  Use this function after retrieving
		records from the database.
	Input can be single item with output of single item or array of fields
		retrieved by a query with output array with same indexes.

	If array, all fields in the array will be processed.  If field is to be
		displayed as HTML on the page, it must be converted back
		using SavePrep() before doing so.

	From Experts Exchange: $str = preg_replace('/(\\\r)?\\\n/', "\n", $str);

	2019-08-31 - Replace html spaces codes with proper space(s).
	2015-07-25 - Fixed bug where single-item number was being returned as blank.
		This was because default for parameter was set to ''.  Left off default
		and added test for Null, instead.
*/
	if (is_null($rec)) return '';
	$ary = array();

	if (is_array($rec)) $ary = $rec;
	else $ary['val'] = $rec;

	foreach($ary as $i => $v) {
		// set nulls to blank
		if (is_null($v)) $v = '';
		// don't change numeric data
		if (!is_numeric($v)) {
			// these are to handle old data that used the expanded <br>.
			// nl2br() outputs '<br />'.
			$v = nl2br($v);
			while (strpos($v, "<br />") !== false) {
				$v = str_ireplace('<br />', '<br>', $v);
			}
			while (strpos($v, "<br >") !== false) {
				$v = str_ireplace('<br >', '<br>', $v);
			}

			$v = preg_replace('/&nbsp;/', " ", $v);
			$v = preg_replace('/&ensp;/', " ", $v);
			$v = preg_replace('/&emsp;/', "  ", $v);
			$v = html_entity_decode($v, ENT_QUOTES, 'UTF-8');
			while (strpos($v, "<br>") !== false) {
				$v = str_ireplace('<br>', "\n", $v);
			}
		}
		$ary[$i] = $v;
	}
	if (is_array($rec)) return $ary;
	else return $ary['val'];
}

function ReadText($t='')
{
	// Only replaces <br>'s with \n's
	if (strlen($t) == 0) return '';
	$t = str_ireplace("<br />", "<br>", $t);
	$t = str_ireplace("<br/>", "<br>", $t);
	$t = str_ireplace("<br >", "<br>", $t);
	$t = str_ireplace("<br>", "\n", $t);
	return $t;
}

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

function SavePrep($txt='', $remove_linefeeds=true)
{
/*
	This function replaces special characters and linefeeds with their
		HTML equivalents. It strips out any HTML tags, as well as
		removing sql injection attempts. Use this function before writing
		any user input text fields to the database.
	Input is value be prepped and flag indicating if
		carriage return codes should be removed or retained.
	Output is HTML value of input.

*/
	if ($txt == '') 		return '';
	if (is_numeric($txt)) 	return $txt;

	// check for connection
	global $conn, $conn2, $connE;

	// Remove html tag pairs. Do before converting to '<br>' or they will be removed.
	$txt = strip_tags($txt);

	// If no linefeeds allowed (text box versus textarea) remove them.
	if ($remove_linefeeds) {
		while(stripos($txt, "\r\n") !== false) {
			$txt = str_ireplace("\r\n", " ", $txt);
		}
		while(stripos($txt, "\r") !== false) {
			$txt = str_ireplace("\r", " ", $txt);
		}
		while(stripos($txt, "\n") !== false) {
			$txt = str_ireplace("\n", " ", $txt);
		}

	} else {
		// Replace line feed characters with '<br>'.

		// Remove blanks from end of lines.
		while (stripos($txt, " \r\n") !== false) {
			$txt = str_ireplace(" \r\n", "\r\n", $txt);
		}
		// Replace all EOL with <br>.
		while (stripos($txt, "\r\n") !== false) {
			$txt = str_ireplace("\r\n", "<br>", $txt);
		}
		while (stripos($txt, "\r") !== false) {
			$txt = str_ireplace("\r", "<br>", $txt);
		}
		while (stripos($txt, "\n") !== false) {
			$txt = str_ireplace("\n", "<br>", $txt);
		}
		// Only one blank line allowed between two lines.
		while (stripos($txt, "<br><br><br>") !== false) {
			$txt = str_ireplace("<br><br><br>", "<br><br>", $txt);
		}
		// Don't allow blank line at beginning.
		while(substr($txt, 0, 4) == "<br>") {
			$txt = substr($txt, 4);
		}
		// Don't allow <br> at the end. (Can mess up some of the value tests.)
		while (substr($txt, strlen($txt) - 4) == "<br>") {
			$txt = substr($txt, 0, strlen($txt) - 4);
		}
	}

	// Replace db incompatible characters with HTML values.  This
	//	is mainly "special" characters in the "extended" set, but
	//	does include some from the standard set.
	// NOTE! Include the last two parameters or it will add '&Acirc;'
	//	before special characters like reg and cw!

	$txt = htmlentities($txt, ENT_QUOTES, 'UTF-8', false);

	// htmlentities replaces the "<" & ">" with "&lt;" and "&gt;".
	//	We must put them back for "<br>" to work.
	$txt = str_ireplace("&lt;br&gt;", "<br>", $txt);

	return $txt;
}

function SaveText($t='') {
	if (strlen($t) == 0) return '';
	$t = str_ireplace("\r\n", "\n", $t);
	$t = str_ireplace("\n", '<br>', $t);
	return $t;
}

function SplitCSZ ($combined)
{
	// Not foolproof, but adequate.  Only works with US addresses.
	$n = "" . $combined;
	if ($n == "") return "||";

	$city = '';
	$state = '';
	$zip = '';

	$ary = explode(' ', $n);
	$c = count($ary);

	$zip = $ary[$c - 1];
	$zip = trim(str_replace("-", "", $zip));
	if (is_numeric($zip)) {
		$zip = $ary[$c - 1];
		$c = $c - 1;
	} else {
		$zip = "";
	}
	if ($c == 0) return "||" . $zip;

	$state = $ary[$c - 1];
	if (strlen($state) == 2) {
		$state = strtoupper($ary[$c - 1]);
		$c = $c - 1;
	} else {
		$state = "";
	}
	if ($c == 0) return "|" . $state . "|" . $zip;

	for ($i = 0; $i < $c - 1; $i++) {
		$city .= $ary[$i] . " ";
	}
	$city = trim(str_replace(",", "", $city));

	return $city . "|" . $state . "|" . $zip;
}

function SplitFullName ($combined_name='')
{
	// Returns 5 elements: Sal|First|Middle|Last|Gen

	$n = $combined_name;
	$n = trim(str_replace("  ", " ", $n));
	if ($n == "") return "||||";

	$sal = '';
	$gen = '';

	$ary = explode(' ', $n);

	// Check first element for salutation.
	$tst = strtoupper(trim(str_replace(".", "", $ary[0])));
	if ($tst == "MR" || $tst == "MS" || $tst == "MRS" || $tst == "DR" || $tst == "REV") {
		// First is sal.  Save it and blank the element.
		$sal = $ary[0];
		$ary[0] = '';
	}

	// Check for next to last element ending with comma.
	// If so, last element is generation/profession to be saved and blanked.
	$i = count($ary);
	if ($i > 1) {
		$tst = $ary[$i - 2];
		$tst = substr($tst, strlen($tst) -1, 1);
		if ($tst == ",") {
			// last element is gen/profession
			$gen = $ary[$i - 1];
			$ary[$i - 1] = '';
			$txt = $ary[$i - 2];
			$txt = substr($txt, 0, strlen($txt) - 1);
			$ary[$i - 2] = $txt;
		}
	}

	// reload array, removing blank elements.
	$ary2 = array();
	for ($i = 0; $i < count($ary); $i++) {
		if ($ary[$i] > '') $ary2[] = $ary[$i];
	}
	$ary = $ary2;
	if (count($ary) == 0) return $sal . "||||" . $gen;
	if (count($ary) == 1) return $sal . "|||" . $ary[0] . "|" . $gen;

	if (count($ary) == 2) {					// Assume 2 names: "John Doe".
		$name_first 	= $ary[0];
		$name_middle 	= '';
		$name_last  	= $ary[1];

	} elseif (count($ary) == 3) {			// Assume first, middle, last.
		$name_first 	= $ary[0];
		$name_middle 	= $ary[1];
		$name_last  	= $ary[2];

	} elseif (count($ary) == 4) {			// Assume combined first: "Mary Ann P. Doe"
		$name_first 	= $ary[0] . " " . $ary[1];
		$name_middle 	= $ary[2];
		$name_last  	= $ary[3];

	} else {
		// Unlikely, but split 2, 2, all the rest.
		$name_first		= $ary[0] . " " . $ary[1];
		$name_middle	= $ary[2] . " " . $ary[3];
		$name_last		= '';
		for ($i = 4; $i < count($ary) - 1; $i++) {
			$name_last = $ary[$i] . " ";
		}
		$name_last = trim($name_last);
	}

	return $sal . "|" . $name_first . "|" . $name_middle . "|" . $name_last . "|" . $gen;
}

function br2nl($str)
{
	// converts html new lines to plain text newlines.
	if (strlen($str) == 0) return '';
	while (strpos($str, "<br>") !== false) {
		$str = str_replace("<br>", "\r\n", $str);
	}
	while (strpos($str, "<br >") !== false) {
		$str = str_replace("<br >", "\r\n", $str);
	}
	while (strpos($str, "<br />") !== false) {
		$str = str_replace("<br />", "\r\n", $str);
	}
	while (strpos($str, "<br/>") !== false) {
		$str = str_replace("<br/>", "\r\n", $str);
	}
	return $str;
}


function SplitLine($str='', $maxlen=36, $use="html", $addleadingspace=true, $indent=false)
{
/*
	By far, the easiest way to limit line length for html output is to simply limit
	  the width of the control where it is displayed. Browsers will automatically
	  adjust the output to fit that width.
	The only practical use of this function's html output is to convert plain text
	  for that purpose. Only hard returns in the input are retained. It depends upon
	  the browser to otherwise limit line length.

	If the input contains HTML, function will force line feeds after </p>'s, </table>'s,
	  and other appropriate tags. All line feeds are converted to '\n's, all entities
	  are converted to the text equivalents, then all tags are stripped.
	THIS RESULTS IN LOSS OF ALMOST ALL HTML FORMATTING, EVEN IF HTML OUTPUT IS SELECTED.

	$use determines output format. Can be html, pdf, or something else.
	  If html, all line feeds are converted to '<br>', double-spaces to '&emsp;', and single
	    spaces to '&ensp;. Other entities are then converted to their html equivalents.
	  If pdf, output is plain text lines terminated by chr(13) + chr(10).
	  For everything else, output will be plain text with lines terminated by /n.

	$addleadingspace adds 2 blanks to beginning of 2nd and following lines.
	$indent adds 4 blanks to beginning of first line only.

	For html output, left and right padding and margins specified by styles are NOT
	  considered in the overall line length. There's just no easy way to do that.
	  If it's needed, see routine function PrintTable() in adiArchive.php. It contains
	  a way to convert an html table to plain text while maintaining the spacing. That
	  text can then be processed through this routine as "text", with $use set to html.
	  As of 09-02-2019, we do not have a routine to properly space the styles of <p>'s,
	  <ul>'s, <ol>'s, or <li>'s.
*/
	$use = strtolower($use);

	// Note that ReadPrep() does not strip tags. It only replaces html entities.
	// htmlentities ( string $string [, int $flags = ENT_COMPAT | ENT_HTML401
	//	[, string $encoding = ini_get("default_charset") [, bool $double_encode = TRUE ]]] ) : string

	$str = trim($str);
	if (strlen($str) == 0) return '';

	// Convert any html input to plain text.

	// Certain tags result in next line without a <br> being included.
	// This adds the <br> so that we add the break.
	while(strpos($str, "</div>") !== false) {
		$str = str_replace("</div>", "<br>", $str); }
	while(strpos($str, "</table>") !== false) {
		$str = str_replace("</table>", "<br>", $str); }
	while(strpos($str, "</tr>") !== false) {
		$str = str_replace("</tr>", "<br>", $str); }
	while(strpos($str, "</td>") !== false) {			// adds space after table cell so that
		$str = str_replace("</td>", " ", $str); } 		// line break can occur if needed
	while(strpos($str, "</p>") !== false) {
		$str = str_replace("</p>", "<br>", $str); }
	while(strpos($str, "</li>") !== false) {
		$str = str_replace("</li>", "<br>", $str); }
	while(strpos($str, "</ol>") !== false) {
		$str = str_replace("</ol>", "<br>", $str); }
	while(strpos($str, "</ul>") !== false) {
		$str = str_replace("</ul>", "<br>", $str); }

// NOTE: html_entities_decode(), called by ReadPrep, does not properly
//	convert &nbsp; so ReadPrep does it manually.

	$str = ReadPrep($str);
    $str = strip_tags($str);

	$a = explode("\n", $str);
	foreach ($a as $i => $v) {
		if (strlen(trim($v)) == 0) $a[$i] = '';
	}

	// remove any blank lines at top;
	$n = array();
	$beg = true;
	for($i=0; $i < count($a); $i++) {
		if ($beg && strlen($a[$i]) == 0) {
			// skip the line
		} else {
			$n[] = $a[$i];
			$beg = false;
		}
	}
	$a = $n;

	// remove any blank lines at bottom.
	$last = count($a);
	for ($i=count($a) - 1; $i > -1; $i--) {
		if (strlen($a[$i]) == 0) {
			$last = $i;
		} else {
			break;
		}
	}
	$n = array();
	for ($i = 0; $i < $last; $i++) {
		$n[] = $a[$i];
	}
	$a = $n;

	$hold = '';
	$n = array();
	for ($i = 0; $i < count($a); $i++) {
		if (strlen($a[$i]) == 0 && strlen($hold) == 0) {
			// don't copy, don't update hold
		} else {
			$n[] = $a[$i];
			$hold = $a[$i];
		}
	}
	$a = $n;

	foreach($a as $i => $ln) {
		$ln = trim($ln);
		if (strlen($ln) > $maxlen) {
			// break the line apart starting at maxlen and working backwards.
			$t = '';
			while (strlen($ln) > $maxlen) {
				// back up until space or punctuation mark is found
				for ($p=$maxlen; $p>-1; $p--) {
					$tst = substr($ln, $p, 1);
					if ($p == 0) {
						if ($addleadingspace && strlen($t) > 0) $t .= ' ';
						if ($indent && strlen($t) == 0) $t .= '  ';
						$t .= substr($ln, 0, $maxlen) . "\n";
						$ln = ltrim(substr($ln, $maxlen));
						break;
					} elseif ($tst == ' ') {
						if ($addleadingspace && strlen($t) > 0) $t .= ' ';
						if ($indent && strlen($t) == 0) $t .= '  ';
						$t .= rtrim(substr($ln, 0, $p)) . "\n";
						$ln = ltrim(substr($ln, $p+1));
						break;
					} elseif ($tst == ',' || $tst == '.' || $tst == ';' || $tst == ":") {
						if ($addleadingspace && strlen($t) > 0) $t .= ' ';
						if ($indent && strlen($t) == 0) $t .= '  ';
						$t .= rtrim(substr($ln, 0, $p+1)) . "\n";
						$ln = ltrim(substr($ln, $p+1));
						break;
					} // end of p = 0 or char is blank or punct.
			  	} // end of for
			} // end of while
			// add what's left in line.
			if ($addleadingspace && strlen($t) > 0) $t .= ' ';
			$a[$i] = $t . $ln;
		// end of line > max

		} else {
			if ($indent && strlen($a[$i]) > 0) $a[$i] = '  ' . $a[$i];
		}
	} // end of foreach line


	$str = implode("\n", $a);

	if ($use == "html") {
		while (strpos($str, "\n") !== false) {
			$str = str_replace("\n", "<br>", $str);
		}
		while (strpos($str, "  ") !== false) {
			$str = str_replace("  ", "&emsp;", $str);
		}
		while (strpos($str, " ") !== false) {
			$str = str_replace(" ", "&ensp;", $str);
		}
// CAUSES LOOP!
//		while (strpos($str, "&") !== false) {
//			$str = str_replace("&", "&amp;", $str);
//		}

		$str = htmlentities($str, ENT_QUOTES, "UTF-8", false);

	} else if ($use == "pfd") {
		while (strpos($str, "\n") !== false) {
			$str = str_replace("\n", chr(13) . chr(10), $str);
		}
	}
	return $str;
}

function SplitName ($combined_name='')
{
	// Returns 3 elements: First|Middle|Last

	$n = $combined_name;
	$n = trim(str_replace("  ", " ", $n));
	if ($n == "") return "||";

	$ary = explode(' ', $n);

	// Check first element for salutation.  If found, remove.
	$tst = strtoupper(trim(str_replace(".", "", $ary[0])));
	if ($tst == "MR" || $tst == "MS" || $tst == "MRS" || $tst == "DR" || $tst == "REV") {
		$ary[0] = '';
	}

	// Check the next-to-last element for ending with comma.
	// If so, last element is generation/profession to be removed.
	$i = count($ary);
	if ($i > 1) {
		$tst = $ary[$i - 2];
		if (strlen($tst) > 0) {
			$tst = substr($tst, strlen($tst) -1, 1);
			if ($tst == ",") $ary[$i -1] = '';
		}
	}

	// reload array, removing blank elements.
	$ary2 = array();
	for ($i = 0; $i < count($ary); $i++) {
		if ($ary[$i] > '') $ary2[] = $ary[$i];
	}
	$ary = $ary2;
	if (count($ary) == 0) return "||";
	if (count($ary) == 1) return "||" . $ary[0];

	if (count($ary) == 2) {					// Assume 2 names: "John Doe".
		$name_first 	= $ary[0];
		$name_middle 	= '';
		$name_last  	= $ary[1];

	} elseif (count($ary) == 3) {			// Assume first, middle, last.
		$name_first 	= $ary[0];
		$name_middle 	= $ary[1];
		$name_last  	= $ary[2];

	} elseif (count($ary) == 4) {			// Assume combined first: "Mary Ann P. Doe"
		$name_first 	= $ary[0] . " " . $ary[1];
		$name_middle 	= $ary[2];
		$name_last  	= $ary[3];

	} else {
		// Unlikely, but split 2, 2, all the rest.
		$name_first		= $ary[0] . " " . $ary[1];
		$name_middle	= $ary[2] . " " . $ary[3];
		$name_last		= '';
		for ($i = 4; $i < count($ary) - 1; $i++) {
			$name_last = $ary[$i] . " ";
		}
		$name_last = trim($name_last);
	}

	return $name_first . "|" . $name_middle . "|" . $name_last;
}

function StatesList ($qrySelected="??", $excludeCanada=false)
{
	// Creates states option list with groups for type and country.
	$first = 'Y';
	$qryDBC = ConnectDB();
	$qryStr = "SELECT DISTINCT StateAbbr, StateName FROM lu_states "
			. "WHERE NOT Country = 'Australia' ";
	if ($excludeCanada) $qryStr .= "AND NOT Country = 'Canada' ";
	$qryStr .= "ORDER BY Seqn";
	$qryRst = mysqli_query($qryDBC, $qryStr);
	if (!$qryRst) {
		$err = mysqli_error($qryDBC);
		mysqli_close($qryDBC);
		echo '<option value="ERROR - Contact Tech Support">ERROR - Contact Tech Support</option>';
		return;
	}
	while ($qryRow = mysqli_fetch_row($qryRst)) {
		$value = $qryRow[0];
		$group = $qryRow[1];

		if ($value == "--") {	// This is a new group.
			if ($first == 'N') echo '</optgroup>';
			else $first = 'N';
			echo '<optgroup label="' . $group . '">';
		} else {
			echo '<option value="'.$value.'"';
			if ($value == $qrySelected) echo ' selected="selected"';
			echo '>'.$value.'</option>';
		}
	}
	mysqli_close($qryDBC);
	echo '</optgroup>';
}

function StatesList2 ($qrySelected='??', $cntry='USA', $noAPO=true)
{
	// Creates states option list with NO groups.
	$qryDBC = ConnectDB();
	$qryStr = "SELECT DISTINCT StateAbbr, StateName, Seqn FROM lu_states "
			. "WHERE 1 = 1 ";
	if ($noAPO) {
		$qryStr .= "AND StateAbbr <> 'AA' AND StateAbbr <> 'AE' AND StateAbbr <> 'AP' "
				. "AND StateName <> 'US Military' AND StateName <> 'US States' ";
	}
	if ($cntry == "Canada") {
		$qryStr .= 'AND Country = "Canada" AND StateAbbr <> "--" ';
	} elseif ($cntry == "USA") {
		$qryStr .= 'AND Country = "USA" AND StateName <> "US States" ';
	} elseif ($cntry == "Australia") {
		$qryStr .= 'AND Country = "Australia" AND StateName <> "Australia" ';
	}

	$qryStr .= "ORDER BY Seqn";
	$qryRst = mysqli_query($qryDBC, $qryStr);
	if (!$qryRst) {
		$err = mysqli_error($qryDBC);
		mysqli_close($qryDBC);
		echo '<option value="ERROR - Contact Tech Support">ERROR - Contact Tech Support</option>';
		return;
	}
	while ($qryRow = mysqli_fetch_row($qryRst)) {
		$value = $qryRow[0];
		echo '<option value="'.$value.'"';
		if ($value == $qrySelected) echo ' selected';
		echo '>'.$value.'</option>';
	}
	mysqli_close($qryDBC);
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

function SystemError($type, $desc, $sql, $err)
{
	// Send email to admin describing error.
}

function TextAreaCreate($taFld='', $taValue='', $taCols=50, $taOnCng="Changed()", $taLines=5)
{
	if (strlen($taFld) == 0) return;
	echo '<textarea name="' . $taFld . '" id="' . $taFld . '" rows="' 
		. TextAreaRows($taValue, $taCols, $taLines)
		.'" cols="' . $taCols . '" onchange="' . $taOnCng . '">' . $taValue . '</textarea>';
}

function TextAreaFormatText($value='')
{
	// DO THIS AFTER RETRIEVING DATA FROM TABLE.

	$value = trim($value);
	if (strlen($value) == 0) return '';

//	$value = str_replace(array('<br>', '<br/>', '<br />'), '', $value);
	$value = htmlspecialchars_decode($value, ENT_QUOTES);

	// Remove multiple single quotes.
	while (!strpos($value, "''") === false) {
		$value = str_replace("''", "'", $value);
	}
	if ($value == '') return '';

	// replace any 3 embedded consequtive spaces with 2.
	while (strpos($value, "   ") !== false) {
		$value = str_replace("   ", "  ", $value);
	}

	// Replace any triple CRs with double CRs.
	while (strpos($value, "\r\n\r\n\r\n") !== false) {
		$value = str_replace("\r\n\r\n\r\n", "\r\n\r\n", $value);
	}
//	while (strpos($value, "\r\n") !== false) {
//		$value = str_replace("\r\n", "\r", $value);
//	}
	return trim($value);
}

function TextAreaForHTML($txt='')
{
	if (!$txt > '') return '';
	return strtr($txt, array("\r\n" => '<br>', "\r" => '<br>', "\n" => '<br>'));
}

function TextAreaForVarchar($value='', $fldsize=255, $allowCR=false)
{
	if ($value == '') return '';
	if ($allowCR) $value = CleanText($value, "Y");
	else $value = CleanText($value, "N");
	if (strlen($value) > $fldsize) $value = substr($value, 0, $fldsize - 1);
	return $value;
}

function TextAreaPrepForSave($txt='')
{
	if ($txt == '') return '';
	$txt = strtr($txt, array("\r\n" => '<br>', "\r" => '<br>', "\n" => '<br>'));
	$txt = htmlspecialchars($txt);
	return $txt;
}


function TextAreaRows($v='', $width=50, $maxlines=5)
{	// Counts number of lines in input.  Returns string of lines needed.
	if (strlen($v) == 0) return '2';
	if ($width < 2) return '2';
	$v = nl2br($v);
	$a = explode('<br />', $v);
	$x = count($a) + 2;
	foreach ($a as $l) {
		if (strlen($l) > $width -1) {
			$w = strlen($l);
			$e = intval($w / $width -1);
			$x = $x + $e;
		}
	}
	if ($x > $maxlines) $x = $maxlines;
	return '' . $x;
}

function TextToNumber($inp='')
{	// Use this function before writing form input values to database.

	if (!$inp > '')				return 0;
	$inp = '' . $inp;			// force to be a string.
	$inp = strtolower($inp);	// force to lower case.

	if ($inp == "(n/a)")		return 0;
	if ($inp == "(none)")		return 0;
	if ($inp == "(no data)")	return 0;

	$inp = str_replace('$', '', $inp);			// remove dollar sign
	$inp = str_replace(',', '', $inp);			// remove commas
	$inp = str_replace(' ', '', $inp);			// remove embedded blanks
	$inp = str_replace(')', '', $inp);			// replace paren negative notation
	$inp = str_replace('(', '-', $inp);			//   with leading minus sign
	$inp = trim($inp);							// remove leading/trailing blanks
	// Minus sign must be leading, never trailing.
	if (substr($inp, strlen($inp) - 1, 1) == "-") {
		$inp = "-" . substr($inp, 0, strlen($inp) - 1);
	}
//	$val = floatval($inp);

	if (is_numeric($inp)) return $inp;
	else return 0;

//	if (is_numeric($inp)) return strval($inp);  // DOES THIS WORK WITH NEGATIVE NUMBERS?
//	else return 0;								// any non-numeric characters cause return to be zero
}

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
		$_SESSION['sn_client_submit'] 	= "N";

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

function UserIP()
{
	if (getenv("HTTP_CLIENT_IP"))
		$ip = getenv("HTTP_CLIENT_IP");
	elseif(getenv("HTTP_X_FORWARDED_FOR"))
		$ip = getenv("HTTP_X_FORWARDED_FOR");
	elseif(getenv("REMOTE_ADDR"))
		$ip = getenv("REMOTE_ADDR");
	else $ip = "(Unknown)";
	return $ip;
}

function validRadio($name, $selected)
// Returns " - You must make a selection for xxx.\\n" if there is no selection.
{
	if (!$selected > '') return " - You must make a selection for " . $name . ".\\n";
	else return '';
}

function validEmail($email='', $calledby="(unknown)")
{
/*
	Validates an email address.
	Returns true if the email address is in proper format, is not a "faked" domain or
	  local name, the domain exists, and the domain is not for temporary email addresses.
	If email is bad, reason is loaded into sn_error.
*/
   	$_SESSION['sn_error'] = '';
   	$email = trim(strtolower($email));
	$isValid = true;
   	if (strlen($email) == 0) return true;

   	$atIndex = strrpos($email, "@");
   	if (is_bool($atIndex) && !$atIndex) {
      	$_SESSION['sn_error'] = "No '@'.";
      	return false;
    }

	// Normally, these next tests are done by JavaScript onchange events. They
	//	are included here just to be sure.
	// Bad content arrays - add to these lists for repeat offenders.
	// If changes are made to these arrays, be sure that the same changes are
	//	 made to verifyEmail() in adiInclude.js.
	$baddoms = array(
		"123",				// valid but used as spoof
		"abc",				// valid but used as spoof
		"any",
		"anyemail",
		"anywhere",
		"buyer",
		"buyers",			// valid but used as spoof
		"dummy",
		"email",			// These two are only valid if used in combination
		"emails",			//  with something else. See below.
		"idk",
		"lender",
		"na",
		"no",
		"noemail",
		"noinfo",
		"noone",
		"none",
		"nonegiven",
		"notapplicable",
		"notgiven",
		"notknown",
		"noreply",
		"notsure",
		"owner",
		"tbd",				// valid but used as spoof
		"ukn",
		"unknown",
		"unkwn",
		"xyz"				// valid but used as spoof
	);
	$badlocals = array(
		// don't include "email" or "emails" in this list.
		"abc",
		"any",
		"anybody",
		"anyone",
		"buyer",
		"buyers",
		"dummy",
		"idk",
		"lender",
		"na",
		"no",
		"nobody",
		"noemail",
		"noinfo",
		"none",
		"nonegiven",
		"noone",
		"noreply",
		"notapplicable",
		"notknown",
		"notgiven",
		"notsure",
		"owner",
		"tbd",
		"ukn",
		"unknown",
		"unkwn",
		"xyz"
	);

// DOMAIN TESTS
	// everything after the "@"
	$domain = substr($email, $atIndex+1);
  	$domainLen = strlen($domain);

	$loc = strrpos($domain, ".");
	if ($loc === false) {
		$_SESSION['sn_error'] = "No dot in domain.";
		return false;
	} else {
		$tst = substr($domain, 0, $loc);
/*
	This test was dropped on 11/09/2022
		if ($tst == "53") {
			// this is valid for Fifth Third bank.
		} elseif (is_numeric($tst)) {
			// trap "123", "9876", etc.
			$_SESSION['sn_error'] = "Probably faked domain. "
				. "Contact Tech Support if you know it to be accurate.";
			return false;
		}
*/
	}
	
	if (strpos($domain, "..") !== false) {
		// domain part has two consecutive dots
		$_SESSION['sn_error'] = "Domain has consecutive dots.";
		return false;
	}
	if ($domainLen < 1 || $domainLen > 255) {
	// domain part length error
	    if ($domainLen < 1) $_SESSION['sn_error'] = "Domain name missing.";
	  	else $_SESSION['sn_error'] = "Domain name too long.";
	    return false;
	}
	if ($domain == "resaledocpro.com") {
		if (isset($_SESSION['sn_user_email'])
		 && strpos($_SESSION['sn_user_email'], "resaledocpro.com") === false) {
			$_SESSION['sn_error'] = "That email cannot be used here.";
			return false;
		}
	}

	// test for comcast and att
	if ($domain == "att.com" || $domain == "comcast.com") {
		$_SESSION['sn_error'] = "That address should be '.net', not '.com'.";
		return false;
	}
	
    // test each dotted part of domain, except for last, for being in faked domain list.
	$a = explode(".", $domain);
	$c = count($a);
	for ($i = 0; $i < $c-1; $i++) {
		$tst = $a[$i];
		if ($tst == "email" || $tst == "emails") {
			if ($c > 2) {
				// let it go through.
				// "no.email", "ukn.email", etc. will be caught by other dot part.
			} else {
		    	$_SESSION['sn_error'] = "Faked domain.";
		    	return false;
			}
		} elseif (in_array($tst, $baddoms)) {
	    	$_SESSION['sn_error'] = "Faked domain.";
	    	return false;
		}
    } // end of for

// LOCAL NAME TESTS
    $local = substr($email, 0, $atIndex);
  	$localLen = strlen($local);

  	if ($localLen < 1 || $localLen > 64) {
    // local part length error
        if ($localLen < 1) $_SESSION['sn_error'] = "Local name missing.";
      	else $_SESSION['sn_error'] = "Local name too long.";
        return false;
    }
	if ($local[0] == '.' || $local[$localLen-1] == '.') {
	// local part starts or ends with '.'
		$_SESSION['sn_error'] = "Local part starts or ends with '.'";
		return false;
    }
    if (preg_match('/\\.\\./', $local)) {
		// local part has two consecutive dots
		$_SESSION['sn_error'] = "Local part has consecutive dots.";
		return false;
    }
    if (!preg_match('/^[A-Za-z0-9\\-\\.]+$/', $domain)) {
		// character not valid in domain part
		$_SESSION['sn_error'] = "Invalid character in local part.";
		return false;
    }
    if (!preg_match('/^(\\\\.|[A-Za-z0-9!#%&`_=\\/$\'*+?^{}|~.-])+$/',
                 str_replace("\\\\","",$local))
     && !preg_match('/^"(\\\\"|[^"])+"$/', str_replace("\\\\","",$local))) {
		// character not valid in local part unless local part is quoted
		$_SESSION['sn_error'] = "Local part has characters that must be quoted.";
		return false;
	}

	// test for local part being numeric. (faked)
/*	 dropped 2022-07-22
	if (is_numeric($local)) {
    	$_SESSION['sn_error'] = "Faked local name.";
    	return false;
	}
*/	
    // test each dotted part of local name for being in faked local names list.
	$a = explode(".", $local);
	foreach ($a as $tst) {
		if (in_array($tst, $badlocals)) {
	    	$_SESSION['sn_error'] = "Faked local name.";
	    	return false;
	    }
  	}

    if (!checkdnsrr($domain, "MX")) {
		// no MX record found for domain in DNS
		$_SESSION['sn_error'] = "Domain does not handle email.";
		return false;
	}

    // validate not temp or blocked email domain
    $conn2 = ConnectDB();
    $sql2 = 'SELECT domain_type FROM domains '
    	.	'WHERE domain = "' . $domain . '"';
    $qry2 = mysqli_query($conn2, $sql2);
    if (!$qry2) {
    	trigger_error("Failed when checking for temporary email domain:\n"
    		. "  Error: " . mysqli_error($conn2) . "\n  SQL: " . $sql2 . "\n"
    		. "Called by " . $calledby);
    	mysqli_close($conn2);
    	return true;
    }
    if (mysqli_num_rows($qry2) == 0) {
    	// not a public, blocked, or temp domain.
    	mysqli_free_result($qry2);
	    mysqli_close($conn2);
    	return true;
    	
    } else {
        $row2 = mysqli_fetch_row($qry2);
    	mysqli_free_result($qry2);
	    mysqli_close($conn2);
    	if ($row2[0] == "T") {
    		$_SESSION['sn_error'] = "Temporary/disposable email accounts are not allowed.";
    	} elseif ($row2[0] == "B") {
    		$_SESSION['sn_error'] = "Emails to domain '" . $dom . "' are blocked.";
    	}
    	if (strlen($_SESSION['sn_error']) > 0) {
	    	return false;
	    } else {
	    	return true;
	    }
    } // end of row returned
} // end of validEmail()

function validPhone($txt)
{
	// Convert this to a regular expression test with preg_match($, re)
	$reg = '/^([\(]{1}[2-9]{1}[0-9]{2}[\)]{1}[ ]{1}[2-9]{1}[0-9]{2}[\-]{1}[0-9]{4})$/';
	$test = substr($txt,0,14);
	$ln = strlen($txt);

	if ($ln < 14) return false;
	if ($ln == 14) {
		if (preg_match($reg, $test) > 0) return true;
		else return false;
	}
	if ($ln < 18) return false;

	if (preg_match($reg, $test) == 0) return false;
	if (substr($txt, 14, 3) == " x " && is_numeric(substr($txt, 18))) return true;

	return false;
}


function validZip($zip_postal='', $country_code=840)
{

	if ($zip_postal == '') 	return false;
	$zip_postal = strtoupper($zip_postal);

	if ($country_code == 0)	return false;

	$ZIPREG=array(
		840 =>"^\d{5}([\-]?\d{4})?$",							// USA
		826 =>"^(GIR|[A-Z]\d[A-Z\d]??|[A-Z]{2}\d[A-Z\d]??)[ ]??(\d[A-Z]{2})$",	// United Kingdom
		276 =>"\b((?:0[1-46-9]\d{3})|(?:[1-357-9]\d{4})|(?:[4][0-24-9]\d{3})|(?:[6][013-9]\d{3}))\b",	// Germany
		124 =>"^([ABCEGHJKLMNPRSTVXY]\d[ABCEGHJKLMNPRSTVWXYZ])\ {0,1}(\d[ABCEGHJKLMNPRSTVWXYZ]\d)$",	// Canada
		250 =>"^(F-)?((2[A|B])|[0-9]{2})[0-9]{3}$",				// France
		380 =>"^(V-|I-)?[0-9]{5}$",								// Italy
		 36 =>"^(0[289][0-9]{2})|([1345689][0-9]{3})|(2[0-8][0-9]{2})|(290[0-9])|(291[0-4])|(7[0-4][0-9]{2})|(7[8-9][0-9]{2})$",	// Australia
		528 =>"^[1-9][0-9]{3}\s?([a-zA-Z]{2})?$",				// Netherlands
		724 =>"^([1-9]{2}|[0-9][1-9]|[1-9][0-9])[0-9]{3}$",		// Spain
		208 =>"^([D-d][K-k])?( |-)?[1-9]{1}[0-9]{3}$",			// Denmark
		752 =>"^(s-|S-){0,1}[0-9]{3}\s?[0-9]{2}$",				// Sweden
		 56 =>"^[1-9]{1}[0-9]{3}$"								// Belguim
	);

	if ($ZIPREG[$country_code]) {

		if (!preg_match("/".$ZIPREG[$country_code]."/i",$zip_postal)){
			//Validation failed, provided zip/postal code is not valid.
			return false;
		} else {
			//Validation passed, provided zip/postal code is valid.
			return true;
		}

	} else {
		// Validation not available.  We must assume it is correct
		return true;
	}
}

function ZipContents($f="")
{
	// returns an array containg the file names and sizes in a .zip file, or false.
	// file size is returned in Kb.

	global $err;

	if (!$f > '') {
		$err = "Function ZipContents: No zip file provided.";
		return false;
	}

	if (!is_file($f)) {
		$err = "Function ZipContents: Zip file " . $f . " does not exist.";
		clearstatcache(true);
		return false;
	}
	clearstatcache(true);

	$zip = zip_open($f);
	if (!is_resource($zip))	{
		$err = "Function ZipContents: Could not open zip file " . $f . ".";
		return false;
	}

	$a = array();
	while ($entry = zip_read($zip)) {
		$a[] = array(zip_entry_name($entry), zip_entry_filesize($entry) / 1024);
	}
	zip_close($zip);
	return $a;
}

function ZipExtract($infile="", $outpath="", $delfiles=false)
{
/*
	Extracts the files in zip file $infile to folder $outpath.  If $outpath
	does not exist, it is recursively created.  $outpath must NOT end in "/".

	IF $delfiles IS TRUE, ALL FILES AND SUBFOLDERS IN THE OUTPUT PATH ARE DELETED!
	USE TRUE HERE VERY CAREFULLY! (That's why the default is false.)  Logic tests
	for path being at least 3 levels from the root or deletion is not allowed.

	Returns true if successful, false if not. If unsuccessful, $err contains reason.
*/
	global $err;

	if (!$infile > '') {
		$err = "Function ZipExtract: No zip file provided.";
		return false;
	}
	if (!$outpath > '') {
		$err = "Function ZipExtract: No output path provided.";
		return false;
	}
	if (!file_exists($infile)) {
		trigger_error("Function ZipExtract: File " . $infile . " does not exist. "
			. "Outpath was " . $outpath);
		$err = "Function ZipExtract: File " . $infile . " does not exist.";
		clearstatcache(true);
		return false;
	}
	clearstatcache(true);

	if ($delfiles && file_exists($outpath)) {
		if (!is_dir($outpath)) {
			$err = "Function ZipExtract: Output path " . $outpath . " is not a folder.";
			trigger_error($err . " Infile was " . $infile);
			clearstatcache(true);
			return false;
		}

		$c = explode("/", $outpath);
		if ($c < 4 || strlen($outpath) < 10) {
			$err = "Function ZipExtract: Output folder " . $outpath . " is too close to drive root.";
			trigger_error($err);
			return false;
		}

		$files = glob($outpath . '/*'); 	// get all file names
		foreach($files as $file) { 			// iterate files & delete them
		  	if (is_file($file)) {
				if (!unlink($file)) {
					$err = "Function ZipExtract: Could not delete old file " . $file . " from output folder.";
					trigger_error($err);
					return false;
				}
			}
			clearstatcache(true);
		}
	}
	clearstatcache(true);

	if (!is_dir($outpath)) {
		if (!mkdir($outpath, 0777, true)) {
			$err = "Function ZipExtract: Could not create output folder " . $outpath . ".";
			trigger_error($err . " Input file was " . $infile);
			return false;
		}
	}

	if (!file_exists($outpath)) {
		$err = "Function ZipExtract: Output folder " . $outpath . " does not exist.";
		trigger_error($err . " Input file was " . $infile);
		return false;
	}
	clearstatcache(true);

	$zip = new ZipArchive;
	$resource = $zip->open($infile);
	if ($resource !== TRUE) {
		$err = "Function ZipExtract: Could not open zip file " . $infile . ".";
		trigger_error($err);
		return false;
	}

	if ($zip->extractTo($outpath) !== TRUE) {
		$err = "Function ZipExtract: Failed to extract files from " . $infile . " to " . $outpath . ".";
		trigger_error($err);
		$zip->close();
		return false;
	} else {
		$zip->close();
		return true;
	}
}

/**
 * RAY PASEUR
 *
 * This class uses cURL to make a POST-method request to a given URL
 * The resulting object contains the response, including any errors
 *
 * This may be used to start an asynchronous process
 * Property 'title' is a comment field to identify the object
 *
 * http://php.net/manual/en/book.curl.php
 * https://curl.haxx.se/libcurl/c/
 * https://curl.haxx.se/libcurl/c/libcurl-errors.html
 */
Class POST_Response_Object
{
    public $href, $post_string, $title, $http_code, $errno, $error, $info, $document;

    public function __construct($href, $post_array=[], $title=NULL) {
        // Activate this to avoid timeout for long running script
        // set_time_limit(30);

        // Store the call information
        $this->href  = $href;
        $this->title = $title;

        // Create the referrer (non-Unix systems, REQUEST_SCHEME may not be present)
        $refer = 'https' . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];

        // Prepare the post string arguments, if any
        $this->post_string = http_build_query($post_array);

        // Make the request
        if (!$this->my_curl($href, $this->post_string, $refer)) {
            // Activate this to see the errors as they occur
            // trigger_error("Errno: $this->errno; HTTP: $this->http_code; URL: $this->href", E_USER_WARNING);
        }
    }

    // NOTE THE TIMEOUT!  It is deliberately set to a short time to keep the script from waiting for a long-running job to finish.
    protected function my_curl($url, $post_string, $refer, $timeout=2)
    {
        // Prepare the cURL call
        $curl = curl_init();
        curl_setopt( $curl, CURLOPT_URL,            $url           );
        curl_setopt( $curl, CURLOPT_REFERER,        $refer         );
        curl_setopt( $curl, CURLOPT_HEADER,         FALSE          );
        curl_setopt( $curl, CURLOPT_POST,           TRUE           );
        curl_setopt( $curl, CURLOPT_POSTFIELDS,     $post_string   );
        curl_setopt( $curl, CURLOPT_ENCODING,       'gzip,deflate' );
        curl_setopt( $curl, CURLOPT_TIMEOUT,        $timeout       );
        curl_setopt( $curl, CURLOPT_RETURNTRANSFER, TRUE           );
        curl_setopt( $curl, CURLOPT_FOLLOWLOCATION, TRUE           );
        curl_setopt( $curl, CURLOPT_FAILONERROR,    FALSE          );

        curl_setopt( $curl, CURLOPT_SSLVERSION,     CURL_SSLVERSION_DEFAULT  );
        curl_setopt( $curl, CURLOPT_SSL_VERIFYHOST, 0  ); // NO VERIFICATION
        curl_setopt( $curl, CURLOPT_SSL_VERIFYPEER, 0  ); // NO VERIFICATION

        // Set the location of the Cookie Jar (this file will be overwritten)
        curl_setopt( $curl, CURLOPT_COOKIEFILE,     'cookie.txt' );
        curl_setopt( $curl, CURLOPT_COOKIEJAR,      'cookie.txt' );

        // Run the cURL request and get the results
        $this->document  = curl_exec($curl);
        $this->errno     = curl_errno($curl);
        $this->info      = curl_getinfo($curl);
        $this->http_code = $this->info['http_code'];
        curl_close($curl);

        // Return the object
        return $this;
    }
}

?>