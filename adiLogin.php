<?php

include_once("adiInclude.php");
include_once("adiIncludeEmails.php");

// trigger_error("Opening Login");

/*
	Session is not started until after successful login or just before
		beginning registration.

// uncomment the following when doing maintenance:
// header("Location: maintenance.html");


/*
	2024-09-05 - Corrected JS error that prevented email login for client user.
	2024-08-09 - Corrected commented out include file.
	2024-08-08 - Replaced all ADI emails with new ones.
*/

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


// Tells which client was used to link to our site.  This is sent by the forwarding page.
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
	// If JS is disabled, ord_id won't be set. We get it from ord_number.
	if ($ord_id == -1 && !empty($ord_number)) {
		$safe_ord_number = mysqli_real_escape_string($conn, $ord_number);
		$sql_find = "SELECT ord_id FROM orders WHERE ord_number = '$safe_ord_number'";
		$qry_find = mysqli_query($conn, $sql_find);
		if ($qry_find && mysqli_num_rows($qry_find) > 0) {
			$row_find = mysqli_fetch_assoc($qry_find);
			$ord_id = $row_find['ord_id'];
			mysqli_free_result($qry_find);
		}
	}

	if (strlen($ord_id) == 0 || $ord_id == -1) {
		$msg = "Please enter a valid order number.";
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
					. ". If you have questions, please contact Tech Support at (877) 278-5188.";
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
					. "If you wish to use a different card, please contact Tech Support at "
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
				$msg = "A password email has been sent by escrowsupport@cwdgroup.com.\\n"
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

if ($via > 0 && !$publicUser) {
// if ($via > 0) {
	$sql = "SELECT cam_name, cam_phone_main FROM cam WHERE cam_id = " . $via;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		// silent to user
		trigger_error("Error retrieving CAM name:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n");
//		$via = -1;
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
		$can_pay = 'Y';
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
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Could not retrieve client settings.<br>"
				. "If the problem persists, please contact Tech Support.";
			$action = '';
			
		} elseif (mysqli_num_rows($qry) == 0) {
			mysqli_free_result($qry);
			$err = "Could not validate client settings.<br>"
				. "If the problem persists, please contact Tech Support.";
			$action = '';
			
		} else {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
			mysqli_free_result($qry);
			if ($cam_active == 'N') {
				$err = "Your company's account with ResaleDocPro is not active. Please contact "
					. "your supervisor.";
				trigger_error("Attempted login by disabled client:\r\n  CAM: "
					. $user_cam . " (" . $cam_code . "), User: " . $user_name . ", " 
					. $user_email . "\r\n");
				$action = '';
				
			} else {
				if ($cam_inspections_enable == "N") $_SESSION['sn_can_inspect'] = "N";
				elseif ($user_insp == 'N') $_SESSION['sn_can_inspect'] = 'N';

				$_SESSION['sn_client']				= $cam_id;
				$_SESSION['sn_client_name']			= $cam_name;
				$_SESSION['sn_client_alias']		= $cam_alias;
				$_SESSION['sn_client_submit']		= $cam_use_submit_step;
				$_SESSION['sn_user_cam_name']		= $cam_alias;

				// Force via to be cam_id.
				$_SESSION['sn_via']					= $cam_id;

				// Restrict managers from editing.
				if ($_SESSION['sn_user_type'] == "Manager" 
				 || $_SESSION['sn_user_type'] == "Assistant") {
					if ($cam_managers_edit == "N") $_SESSION['sn_can_edit'] = "N";
				}

				// Allow managers to edit, approve or deliver according to cam settings.
				if ($_SESSION['sn_user_type'] == "Manager") {
					if ($cam_manager_approve == "Y") {
						$_SESSION['sn_can_edit'] 	= "Y";
						$_SESSION['sn_can_approve'] = "Y";
					}
					if ($cam_manager_deliver == "Y")	$_SESSION['sn_can_deliver'] = "Y";
				}
			} // end of active client account.
		} // end of client query tests.

	} else {
		// User CAM < 1.
		// Public users and system admins do not use zip or state filters.
		if ($user_type != "Insurance Agent") {
			$_SESSION['sn_user_state']		= '';
		}
		$_SESSION['sn_user_zip']			= '';

		if ($user_type == "Public User") {
			$_SESSION['sn_user'] 	 = $user_id;
		}
	} // end of user_cam > 0 / Insurance Agent / Public User.
	
	session_write_close();
	
	// Special for CoreLogic. Results in terms being shown every login.
	$tst = strtolower($user_first . $user_last . $user_company
		. $user_address . $user_email);
	if (strpos($tst, "corelogic") !== false
	|| strpos($tst, "core logic") !== false
	|| strpos($tst, "condosafe") !== false
	|| strpos($tst, "condo safe") !== false) {
		$badboys = "Y";
	}

	$success = $user_status;

} // end of user passed all tests.

mysqli_close($conn);

?>

<!DOCTYPE HTML>
<html lang="en">
<head>

<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-14XXSRMS85"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'G-14XXSRMS85');
</script>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
 <style>
    a {
        color: #a00000 !important; /* Use !important to override Bootstrap */
    }
 </style>



<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta http-equiv="Refresh" content="300;url=adiLogout.php">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Expires" content="0">
<meta http-equiv="Cache-control" content="no-cache">

<title>Resale Log In</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>
<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Quicksand">
<link href=???https://cdn.jsdelivr.net/npm/bootstrap@5.1.1/dist/css/bootstrap.min.css??? rel=???stylesheet??? integrity=???sha384-F3w7mX95PdgyTmZZMECAngseQB83DfGTowi0iMjiWaeVhAn4FJkqJByhZMI3AhiU??? crossorigin=???anonymous???>
<script type="text/javascript">

var actn = "<?php echo $action;?>";
var via = <?php echo $via;?>;
var msg = "<?php echo $msg;?>";

if (msg > '') alert(msg);
msg = '';
	
if (actn == "abort") window.location.replace("adiLogout.php");

<?php
	if ($attempts > $maxAttempts) { ?>
    	alert("Max tries exceeded.  Click OK to Exit.");
    	var lnk = "adiLogout.php?via=" + via";
		window.location.replace(lnk);<?php
	}	
?>

var redir = "<?php echo $success;?>";	
// this is user_status
// A=Active P=Password D=Disabled B=Blocked

if (actn == 'login' && (redir == 'A' || redir == 'B')) {
	var ur = "<?php echo $user_relationship;?>";
	var dt = "<?php if (GoodDate($user_terms_accepted)) echo 'Y'; else echo 'N';?>";
	var bb = "<?php echo $badboys;?>";
	if (bb == "Y") {
		var lnk = "adiLenderConfirm.php";
	} else if (ur == "Lender" && dt == "N") {
		var lnk = "adiUserInfo.php?terms=Y";
	} else {
		var lnk = "adiMain.php?from=login";
	}
	window.location.replace(lnk);
}

if (actn == 'login' && redir == 'P') {
	var lnk = "adiPwdChange.php?fwd=main&via=" + via;
	window.location.replace(lnk);
}

function CancelLogin()
{
	var via = document.getElementById("via").value;
	var url="index.php?via=" + via;						// go to page
	window.location.replace(url);
}

function ChangedInput()
{
	var u = document.getElementById('uname').value;
	var p = document.getElementById('pwd').value;
	if (u > '') {
		document.getElementById('activateLink').href =
			"mailto: support@resaledocpro.com?subject=Deactivated Account"
			+ "&body=Please re-activate the account for the following user: "
			+ document.getElementById('uname').value;
/*
		if (p > '') {
			document.getElementById('cmdSubmit').disabled = false;
			document.getElementById('cmdSubmit').focus();
		} else {
			document.getElementById('pwd').focus();
			document.getElementById('cmdSubmit').disabled = true;
		}
*/
	} else {
		document.getElementById('activateLink').href = "";
		document.getElementById('uname').focus();
//		document.getElementById('cmdSubmit').disabled = true;
	}
}

function NewUser()
{
	var via = document.getElementById("via").value;
	var url="adiRegister.php?via=" + via;	// go to page
	window.location.replace(url);
}

function SendPwd()
{
	var info = document.getElementById('uname').value;
	if (info == '') {
		alert("Please enter your email address, then click the link again.");
		document.getElementById('uname').focus();
	} else {
		var tst = verifyEmail(info);
		if (tst > '') {
			alert("The email address does not appear to be valid.\n"
				+ "Reason: " + tst + "\n\nPlease try again.");
		} else {
			SubmitIt('pwd');
		}
	}
}

function ShowPrivacy()
{
	var rand = Math.floor((Math.random() * 1000) + 1);
	var url = "adiPrivacy.html?r=" + rand;
	var atr = "width=650, height=750, resizable=yes, scrollbars=yes, toolbar=no, location=no, directories=no, status=no, menubar=no";
	window.open(url,"privacy" + rand,atr);
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	document.adiLogin.submit();
}

function VerifyOrderNum()
{
	document.getElementById('ord_id').value = -1;
	document.getElementById('PayBtn').disabled = true;
	
	var ctl = document.getElementById('ord_number');
	var ord = ctl.value;
	ord = trim(ord);
	var len = ord.length;
	if (len == 0) {
		return;
	}
	
	// CMG_00123456
	ord = ord.toUpperCase();
	ord = ord.replace("-", "_");
	ord = ord.replace(" ", "_");
	
	ctl.value = ord;
	
	if (len == 12 || len == 8 || len == 6) {
		// it's OK
	} else {
		alert("That order number is not valid.\nPlease try again.");
		ctl.value = '';
		return;
	}
	if (len == 12) {
		var tst = ord.substring(0,3);
/*
		For multiple clients
		const clients = ['CMI', 'CMG', 'CWD', 'PVM'];
		if (clients.includes(tst)) {
			// it's OK
			ord = ord.substr(5,16);
*/
		if (tst == "CWD" || tst == "TST") {
			// it's OK
		} else {
			alert("That order number is not valid.\nPlease try again.");
			ctl.value = '';
			return;
		}
	}
	while (ord.substr(0,1) == "0") {
		ord = ord.substr(1,16);
	}
	if (isNaN(ord)) {	
		alert("That order number is not valid.\nPlease try again.");
		ctl.value = '';
		return;
	}
	document.getElementById('ord_id').value = ord;
	document.getElementById('PayBtn').disabled = false;
	document.getElementById('PayBtn').focus();
	
} // end of VerifyOrderNum()

</script>

</head>
<body id="myBody">
<div class="container">

<form name="adiLogin" action="adiLogin.php" method="post">

<input type="hidden" name="action" id="action" value="<?php echo $action;?>" />
<input type="hidden" name="via" id="via" value="<?php echo $via;?>" />
<input type="hidden" name="ord_id" id="ord_id" value="<?php echo $ord_id;?>" />

<?php
	PageHeader('Please Log In');
	if ($cam_header > '') { ?>
		<p class="adiblue" style="font-size:150%; padding-left:5px"><b><?php
			echo $cam_header;?></b></p><?php
	}
	if ($err > '') {
		trigger_error(str_replace("<br>", "  ", $err));
		$err = '<br>' . $err . '<br><br>We can be reached by phone at (877) 278-5188 or '
			. 'by email at <a href="mailto:support@resaledocpro.com">support@resaledocpro.com</a>.';
		
		$err .= '<br><br><span style="font-size:larger">'
			. '<a href="javascript: window.location.replace(' . "'adiLogout.php?via=" . $via . "'" . ')">Exit</a>';
		die($err);
	}
?>

<div id="info" class="adiblue">
	<p style="margin-top:5px; margin-bottom:5px">
		<b>In order to use our site, your browser must have the following settings:</b>
	</p>
	<ul style="margin-top:0px; margin-bottom:5px">
		<li>JavaScript enabled,</li>
		<li>Cookies allowed,</li>
		<li>Pop-ups allowed.</li>
	</ul>
	<p class="adiblue" style="margin-top:5px; margin-bottom:15px">
		You can test your settings at <a href="https://www.whatismybrowser.com/detect">this site</a>.
		If changes are needed, it has links to instructions for your browser.
	</p>
<!--
	<p style="color:red; font-size:130%; margin-bottom:0px"><b>
		NOTE!
	</p>
	<p style="color:red; font-size:130%; margin-top:8px; margin-bottom:0px; margin-left:10px"><b>
		ResaleDocPro is no longer accepting new orders (including Updates) or new users. If you need to place a<br>
		new order or update a previous order, contact 
		<?php if (!isset($via) || $via < 1) {
			echo "the management company for the home involved.";
		} else {
			echo $cam_name . " at " . $cam_phone . " for assistance.";
		} ?></b>
	</p>
	<p style="margin-top:8px; margin-bottom:0px; color:red; font-size:130%; margin-left:10px"><b>
		You can, however, list &amp; view your previous orders and download a completed order until<br>
		June 30, 2023. After that date, our system will not be available.</b>
	</p>
	<p style="margin-top:8px; margin-bottom:20px; color:red; font-size:130%; margin-left:10px"><b>
		Remember! You must download all orders no later than June 30, 2023.</b>
	</p>
-->
</div>


<noscript>
    <p style="color:red; font-weight:bold; font-size:110%; margin-bottom:10px">
    We have detected that JavaScript is not enabled in your browser.
    Our site is designed to work without it, but for the best experience, we recommend enabling it.
    </p>
</noscript>

<div id="mypage">
<table id="login" style="border-style: none; border-spacing: 0px; padding: 0px">
	<tr>
		<!-- Left side -->
		<td style="vertical-align: top">
			<table id="leftside">
				<tr><td>
					<label for="uname" style="font-size: smaller"><b>Email Address:</b></label>
					<label for="uname" style="font-size: smaller"><b>Email Address:</b></label>
					<label for="uname" style="font-size: smaller"><b>Email Address:</b></label>
					<label for="uname" style="font-size: smaller"><b>Email Address:</b></label>
				</td></tr>
                <tr><td style="padding-top:5px">
                	<input type="text" size="40" name="uname" id="uname" autocomplete="none"
				value="<?php echo $uname;?>" onchange="ChangedInput()" placeholder="Email Address" />
				value="<?php echo $uname;?>" onchange="ChangedInput()" placeholder="Enter your email address" />
                </td></tr>
                <tr><td style="padding-top:15px">
			<label for="pwd" style="font-size: smaller"><b>Password:</b></label>
					<label for="uname" style="font-size: smaller"><b>Email Address:</b></label>
				</td></tr>
                <tr><td style="padding-top:5px">
			<input type="text" size="40" name="uname" id="uname" autocomplete="email"
                		value="<?php echo $uname;?>" onchange="ChangedInput()" />
                </td></tr>
                <tr><td style="padding-top:15px">
			<label for="pwd" style="font-size: smaller"><b>Password:</b></label>
                </td></tr>
                <tr><td style="padding-top:5px"><input type="password" size="20" autocomplete="current-password"
					<label for="uname"><span style="font-size: smaller"><b>Email Address:</b></span></label>
					<label for="uname" style="font-size: smaller"><b>Email Address:</b></label>
					<label for="uname" style="font-size: smaller"><b>Email Address:</b></label>
				</td></tr>
                <tr><td style="padding-top:5px">
			<input type="text" size="40" name="uname" id="uname" autocomplete="username"
                		value="<?php echo $uname;?>" onchange="ChangedInput()" />
                </td></tr>
                <tr><td style="padding-top:15px">
			<label for="pwd" style="font-size: smaller"><b>Password:</b></label>
			<label for="pwd" style="font-size: smaller"><b>Password:</b></label>
			<label for="pwd" style="font-size: smaller"><b>Password:</b></label>
			<label for="pwd"><span style="font-size: smaller"><b>Password:</b></span></label>
			<label for="pwd" style="font-size: smaller"><b>Password:</b></label>
			<label for="pwd" style="font-size: smaller"><b>Password:</b></label>
                </td></tr>
                <tr><td style="padding-top:5px"><input type="password" size="20" autocomplete="current-password"
                	maxlength="16" name="pwd" id="pwd" value="<?php echo $pwd;?>"
			onchange="ChangedInput()" placeholder="Password" />
			onchange="ChangedInput()" placeholder="Enter your password" />
			onchange="ChangedInput()" placeholder="Enter your password" required/>
                </td></tr>
                <tr><td style="padding-top:15px; text-align: center">
						<button type="submit" name="action" value="login" id="cmdSubmit">Log In</button>
                </td></tr>			            
                <tr><td style="padding-top:15px; line-height:95%; height: 40px; text-align: center">
                	<span style="font-size: smaller">
                		<b>Forgotten your password?</b>
                		<br>Enter your email address above and click
                		<a href="javascript: SendPwd()">here</a>.
                	</span>
                </td></tr>

				<tr><td style="line-height:95%; height: 40px; text-align: center">
                	<span style="font-size: smaller"><b>Not a registered user?</b><br>
                	Click <a href="javascript: SubmitIt('register')">here</a> to sign up!</span>
                </td></tr>

                <tr><td style="line-height:95%; height: 40px; text-align: center; font-size: smaller">
                    	<b>Account Disabled?</b><br>
                    	Enter your email above, then click <a id="activateLink" href="mailto: support@resaledocpro.com?subject=Deactivated Account&body=Please re-activate the account for the following email address: ">here</a>.
                </td></tr>
                <tr><td style="height: 30px; font-size: 120%; font-weight:bold; text-align: center"><span style="font-size: smaller">
                        <a href="javascript: ShowPrivacy()">Privacy Policy</a></span>
                </td></tr>
            </table>
        </td><!-- End of left side -->
		
		<!-- Right side -->	  
		    
        <td style="vertical-align:top; padding-left:50px">
        	<table id="rightside" class="card text-center">
        		<tr><td class="adiblue" style="font-size:125%">
        				<div class="card-header"><b>Just need to pay for an order?</b></div>
        		</td></tr>
        		<tr><td class="adiblue" style="padding-top:5px">
        			<div class="card-body">There's no need to register or log in. Enter the order number<br>
        			in the box below and click the "Pay" button.
        		</td></tr>
        		<tr><td style="padding-top:10px">
        			<input type="text" name="ord_number" id="ord_number" 
        				style="font-weight:bold" size="12"
					value="<?php echo $ord_number;?>" onchange="VerifyOrderNum()"
					placeholder="e.g. CWD_123456" />
        			&emsp;
				<input type="button" name="PayBtn" id="PayBtn" value="Pay" disabled title="Please enter an order number to pay"
        				onclick="SubmitIt('pay')" />
				<button type="submit" name="action" value="pay" id="PayBtn">Pay</button>
					<p></p></div>
        		</td></tr>
        	</table>
        </td><!-- End of right side -->
	</tr>
</table>
</div>

<script type="text/javascript">

	var actn = "<?php echo $action;?>";
	
	if (actn == "pay") {
		window.location.replace("adiPaymentTerms.php");
	}
	
	var eml = document.getElementById('uname').value;
	var pwd = document.getElementById('pwd').value;
	if (eml > '' && pwd > '') document.getElementById('cmdSubmit').disabled = false;

	ChangedInput();

	var disabled = "<?php if($disabled > '') echo "Y"; else echo "N";?>"

	if (disabled == "Y") {
		document.getElementById('cmdSubmit').style.display = "none";
	}

	if (actn == "warn") {
		if (confirm("If you log in using your email instead of your user name, "
				+	"the program will treat you as a 'Public User' and you will "
				+	"not have access to your normal functionality.\n\n"
				+	"Click OK to continue as a Public User or Cancel to try again.")) {
			SubmitIt('override');
		} else {
			document.getElementById('uname').value = '';
		}
	}
	
	document.getElementById('action').value = '';
	document.getElementById('cmdSubmit').disabled = false;
	document.getElementById('cmdSubmit').focus();

</script>

</form>
</div>
<script src=???https://cdn.jsdelivr.net/npm/bootstrap@5.1.1/dist/js/bootstrap.bundle.min.js??? integrity=???sha384-/bQdsTh/da6pkI1MST/rWKFNjaCP5gBSY4sEBT38Q/9RBh9AH40zEOg7Hlq2THRZ??? crossorigin=???anonymous???></script>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
