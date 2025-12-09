<?php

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
//		$_SESSION['sn_client_submit'] 	= "N";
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

			trigger_error("No session cookie found in SessionSet(false). Called by "
				. $calledby);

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

?>