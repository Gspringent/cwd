<?php

// Session is not started until after successful login or just before
// beginning registration.

// uncomment the following when doing maintenance:
// header("Location: maintenance.html");

include_once("adiInclude.php");
include_once("adiIncludeEmails.php");

$maxAttempts= 3;
$autologin	= 0;
$badboys	= "N";
$cam_header = '';
$disabled 	= '';
$success 	= '';
$err 		= '';
$msg 		= '';
$publicUser = true;
$publicText = "email address";
$nojs 		= false;
$user_relationship	= '';
$user_terms_accepted= '';


$action 	= NullPost('action');
$uname  	= NullPost('uname');
$qryname	= '';
$pwd    	= NullPost('pwd');
$attempts 	= NullPost('attempts', 0);
$ord_number = NullPost('ord_number');
$ord_id		= NullPost('ord_id', -1);

// Tells which client was used to link to our site. This is sent by the forwarding page.
if (isset($_GET['via'])) $via = $_GET['via'];
else $via = NullPost('via', -1);

// To check for invalid $via.
if ($via != 6 && $via != 999) $via = -1;

if ($action == 'register') {
	ini_set('session.gc_maxlifetime', 60 * 60);	// 1 hour
	SessionSet(true, 'adiLogin(register)');
	$_SESSION['sn_via'] = $via;
	session_write_close();
	header("location: adiRegister.php");
	die("Past redirect to registration page.");
}

try {
    $conn = ConnectDB();
}
catch (exception $e) {
    trigger_error("DB connection failed: " . $e);
	die($e);
}

// If Pay button was clicked and ord_id > -1, set session vars and go to adiPaymentTerms
// Note that cookie 'test' is set at end of PHP.
if ($action == 'pay') {
	if (strlen($ord_id) == 0 || $ord_id == -1) {
		$msg = "Please enter an order number.";
	} else {
		if (strlen($ord_number) == 12) {
			$orig_ord = $ord_number;
			$ord_number = '';
		} else {
			$orig_ord = '';
			$ord_number = '';
		}
		$sql = 'SELECT ord_payment_received, ord_cc_last4, ord_status, ord_status_next, '
			.	'ord_payment_method, ord_cancelled_time, ord_number '
			.	'FROM orders WHERE ord_id = ' . $ord_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed when searching for order to pay:\r\n  Err: " . mysqli_error($conn)
				. "\r\n  SQL: " . $sql . "\r\n");
			$err = "We could not retrieve the order's information. If this problem\\n"
				.	"persists, please contact Tech Support at (877) 278-5188.";
		} elseif (mysqli_num_rows($qry) == 0) {
			$msg = "We could not find an order with that number. Please try again.";
			$ord_number = '';
			$ord_id = -1;
			$action = 'noord';
		} else {
			$row = mysqli_fetch_assoc($qry);
			extract($row);

			if (strlen($orig_ord) == 12 && $orig_ord != $ord_number) {
				$msg = "That order number does not match our records. Please verify the "
					. "letters and numbers you entered and try again.";
				$ord_number = '';
				$ord_id = -1;
				$action = 'noord';
			} elseif ($ord_status == "Cancelled" || $ord_status_next == "Cancelled") {
				$msg = "Order " . $ord_number . " was cancelled on " 
					. date('m d, Y', strtotime($ord_cancelled_time))
					. ". If you have questions, please contact ADI Support at (877) 278-5188.";
				$ord_number = '';
				$ord_id = -1;
				$action = 'abort';
			} elseif ($ord_payment_method == "(No Charge)") {
				$msg = "There is no charge for that order so no payment is needed.";
				$ord_number = '';
				$ord_id = -1;
				$action = 'abort';
			} elseif ($ord_payment_received == 'Y') {
				$msg = "Order " . $ord_number . " has already been paid.";
				$ord_number = '';
				$ord_id = -1;
				$action = 'abort';
			} elseif ($ord_payment_received == "H") {
				$msg = "A credit card ending in -" . $ord_cc_last4 . " has already been pre-approved "
					. "for order " . $ord_number . ".\\n"
					. "If you wish to use a different card, please contact ADI Support at "
					. "(877) 278-5188.";
				$ord_number = '';
				$ord_id = -1;
				$action = 'abort';
			} else {
				// start session and set needed vars
				SessionSet(true, 'adiLogin(pay)');
				$_SESSION['sn_order'] = $ord_id;
				$_SESSION['sn_user_name'] = "(Pay only)";
				session_write_close();
				setcookie('cc_test', 'terms', time()+3600, "/");
				setcookie('cc_from', 'adiLogin', time()+3600, "/");
				// redirect occurs after page header
			}
		} // end of record returned.
	} // end of good ord_id
} // end of action = pay

// if user name is provided - meaning a client - get CAM name.
// if not, validate the email address provided.

if (strlen($uname) > 0) {
	// Add SQL injection protection
	// Email address is mostly validated by JavaScript when entered.
	// Can't use PHP because ValidEmail() requires active session, which does not yet exist.

	$qryname = mysqli_real_escape_string($conn, $uname);
	$qryname = CleanText($qryname);
	$qryname = strtolower($qryname);
	if (!strpos($qryname, "@") && !strpos($qryname, ".") ) {
		$publicUser = false;
		$publicText = "user name";
	}
}

if (strlen($pwd) > 0) {
	// double quotes and backslashes are not allowed.
	// don't change case.
	$pwd = mysqli_real_escape_string($conn, $pwd);
	$pwd = CleanText($pwd);
}

if ($err > '' || $action == "pay" || $action == "abort") {
	// skip this
} elseif (strlen($action) > 0 && strlen($qryname) > 0) {
	$sql = "SELECT users.*, lu_user_type.* "
		 . "FROM users INNER JOIN lu_user_type ON users.user_type = lu_user_type.lu_value WHERE ";
	if ($publicUser) $sql .= 'LOWER(user_email) = "' . $qryname . '"';
	else $sql .= 'LOWER(user_name) = "' . $qryname . '"';
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Query for user info failed:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n");
		$err = "We are unable to verify your " . $publicText . " at this time.  Please "
			. "try again later.<br>"
			. "If the problem persists, contact Tech Support.";
		$action = '';
		
	} elseif (mysqli_num_rows($qry) == 0) {
		mysqli_free_result($qry);
		$uname = '';
		$msg = "We could not find an account with that " . $publicText . ".";
		if ($action == 'pwd') {
			if ($publicUser) {
				$msg .= "\\nIf you think you ARE registered under that email, contact Tech Support.";
				$msg .= "\\nIf you're not registered, you can create an account "
					. "by clicking the 'Not a registered user?' link on this page."
					. "\\nIf you think you ARE registered under that email, contact Tech Support.";
			} else {
				$msg .= "\\nIf you're certain that you ARE registered under that user name, "
					. "contact your supervisor.";
			}
		}
		$action = '';
		$attempts++;
			
	} elseif (mysqli_num_rows($qry) > 1) {
		// This should never happen, but just in case.
		mysqli_free_result($qry);
		$uname = '';
		$pwd = '';
		$action = '';
		trigger_error("Multiple user records returned for " . $publicText . " '" . $uname . "'.");
		$err = "We are unable to verify your " . $publicText . " at this time.  Please "
			. "try again later.<br>"
			. "If the problem persists, contact Tech Support.";
		
	} else {
		// good query - only 1 record returned
		$row = mysqli_fetch_assoc($qry);
		ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		
		if ($user_status == 'D') {
			$msg = "Your user account is currently disabled.\\n\\nIf you would like to re-activate"
				. "your account, click the 'Account Disabled?' link, below.";
			$action = '';
		
		} elseif (!$publicUser && $via > -1 && $via != $user_cam) {
			trigger_error("Via does not match user_cam:\r\n  User: " . $user_name . "\r\n Via: "
				. $via . "\r\n  CAM: " . $user_cam . "\r\n");
			$err = "There is a discrespency in your client settings. Please contact Tech Support.";
			$action = '';
			 	
		} elseif ($publicUser && $action == "login" && strlen($user_name) > 0) {
			$action = "warn";
				
		} elseif ($action == "login" || $action == "override") {
			// good UID, good PWD				
			$action = "login";
		}
		
		if ($action == "pwd") {
			$mailed = SendEmail("Pwd", $user_id);
			if ($mailed == "Success!") {
				$msg = "A password email has been sent by emails@adi-smartsource.com.\\n"
					. "If you do not find it in your inbox be sure to check your spam folder.";
			} else {
				$err = "Sorry, but the password email did not go out.<br>"
					. "Please contact Tech Support at (877) 278-5188.";
				trigger_error("Password email failed: " . $mailed);
			}
			$action = '';
			$pwd = '';
			
		} elseif ($action == "login") {
		
			if ($pwd != $user_pwd) {
				$msg = "That is not the correct password for this account. Please try "
					. "again or request the password using the link provided.";
				$pwd = '';
				$action = '';
				$attempts++;
			}
		} // end of status and action tests
	} // end of 1 record returned

} elseif (isset($_POST['action'])) {
	$msg = 'Please enter your user information and try again.';
	$action = '';
} // end of action and user name there

//if ($via > 0 && !$publicUser) {
if ($via > 0) {
	$sql = "SELECT cam_name, cam_phone_main FROM cam WHERE cam_id = " . $via;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		// silent to user
		trigger_error("Error retrieving CAM name:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n");
		$via = -1;
		$cam_phone = '';
		$cam_name = '';
	} elseif (mysqli_num_rows($qry) == 1) {
		$row = mysqli_fetch_row($qry);
		$cam_phone = $row[1];
		$cam_name = ReadPrep($row[0]);
		$cam_header = $row[0];
		$cam_header = ReadPrep($cam_header);
		$cam_header = "For " . HTMLPrep($cam_header);
		mysqli_free_result($qry);
	} else {
		$cam_header = "";
		mysqli_free_result($qry);
	}
} else {
	$via = -1;
}

if ($err == '' && $msg == '' && $action == 'login') {
	// Update last login.
	$sql = "UPDATE users "
		.	"SET user_last_login = '" . date('Y-m-d h:i:s', time()) . "', "
		.	'user_last_IP = "' . UserIP() . '" '
		. 	"WHERE user_id = " . $user_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		// not fatal
		trigger_error("Could not update last login:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n");
	}

	if ($publicUser) $session_life = 60*60;		// 1 hour
	else $session_life = 12*60*60;				// 12 hours
	// set max session life. (can't be more than 64K)
	ini_set('session.gc_maxlifetime', $session_life);

	// Load session variables.
	SessionSet(true, "adiLogin");

	$_SESSION['sn_user_id']	 		= $user_id;
	$_SESSION['sn_via']				= $via;
	$_SESSION['sn_user_email']		= $user_email;
	$_SESSION['sn_user_phone_pri']	= $user_phone_pri;
	$_SESSION['sn_user_phone_alt']	= $user_phone_alt;

	// This allows someone with a user_name to log in as a public user
	//  by entering their email instead of their user name.
	if ($publicUser &&
			($user_relationship == "Client" || $user_type == "System Admin")) {
		$user_type = "Public User";
		$user_name = "";
		$user_relationship = "Other";
		$user_mgmt_reports = "N";
		$user_cam  = 0;
		$user_insp = 'N';
		$user_mgr  = 'N';
		$user_asst = 'N';
		$can_enter = 'N';
		$can_submit = 'N';
		$can_approve = 'N';
		$can_deliver = 'N';
		$can_print = 'N';
		$can_ship = 'N';
		$can_release = 'N';
		$can_pay = 'N';
		$can_docs = 'N';
		$can_cancel = 'N';
		$can_edit = 'N';
		$can_inspect = 'N';
	}

	$_SESSION['sn_user_type'] 		= $user_type;
	$_SESSION['sn_user_cam'] 		= $user_cam;
	$_SESSION['sn_user_rel']		= $user_relationship;
	$_SESSION['sn_user_status']		= $user_status;
	$_SESSION['sn_user_name'] 		= $user_name;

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
	if (strlen($user_nickname) == 0) $_SESSION['sn_user_nickname'] = $txt;
	else $_SESSION['sn_user_nickname'] = $user_nickname;
	
	$_SESSION['sn_user_company']	= $user_company;
	$_SESSION['sn_user_address']	= $user_address;
	$_SESSION['sn_user_city']		= $user_city;

	// "2" items were added for orders pages.
	$_SESSION['sn_user_state']		= $user_state;
	$_SESSION['sn_user_zip']		= $user_zip;
	$_SESSION['sn_user_state2']		= $user_state;
	$_SESSION['sn_user_zip2']		= $user_zip;

	$_SESSION['sn_user_mgmt_reports'] = $user_mgmt_reports;

	// From lu_user_type.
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
	$_SESSION['sn_can_inspect']		= $can_inspect;

	// If client, get client settings.
	if ($user_cam > 0) {
		$sql = 'SELECT cam_id, cam_name, cam_alias, cam_active, cam_managers_edit, '
			.  'cam_inspections_enable, cam_states_serviced, '
			.  'cam_use_submit_step, cam_doc_warning_days, '
			.  'cam_code, cam_manager_review, cam_manager_approve, cam_manager_deliver '
			.  'FROM cam WHERE cam_id = ' . $user_cam;
		$qry