<?php 
// header("location: adiLogin.php");
// adiLinkHandler.php
// error_log($_SERVER['QUERY_STRING']);

/*
	This page:
	1. Translates the link parameters if they have been converted to URL characters.
	2. Verifies browser compatibility.
	3. Creates a session.
	4. Decrypts the code passed by the email's URL.
	5. Redirects to the user to the correct page based upon the code.

	2024-08-08 - Replaced all ADI emails with new ones.
	
*/

include_once("adiInclude.php");

ini_set('session.gc_maxlifetime', 30*60);		// 30 minutes);

SessionSet(true, "adiLinkHandler");

$err = '';		// for trigger_error()
$msg = '';		// shown to user
$key = '';
$code = '';
$type = '';
$test = '';
$lnk = '';
$un = -1;
$key = NullPost('key');
$code = NullPost('code');
$type = NullPost('type');
$un = NullPost('un', -1);
$_SESSION['sn_user_type'] = "Public User";
$user_type = "Public User";

// Clear any existing payment cookies
// ClearPaymentCookies(true);

// Test input.
if (!isset($_POST['code'])) {
	if (!isset($_GET['id'])) {
		$msg = "Missing link data.";
		$err = "No code from GET.";
	} else {
		$code = $_GET['id'];
		$test = LinkDecrypt($code);
		if (!is_numeric($test)) {
			$msg = "Invalid data in link.";
			$err = "Bad link: " . $test;
		} else {
			$key = intval(substr($code, 0, 1));
			if (!isset($aryEncrypt[$key])) {
				// $aryEncrypt = array(0=>"", 2=>"rpts", 3=>"dlvy", 4=>"insp", 5=>"emls", 6=>"clse",
				//  7=>"pymt", 9=>"info");
				$msg = "Invalid destination.";
				$err = "Invalid page key.";
			} else {
				// good key
				$type = $aryEncrypt[$key];
			} // end of good key on first pass
		} // end of key is numeric
	} // end of GET['id'] is there
	
} else {
	// 2nd pass
	if 	   ($type == "info")	$lnk = "adiOrderInfo.php?oid=" . $code;
	elseif ($type == "insp") 	$lnk = "adiInspectionInfo.php?iid=" . $code . '&un=' . $un;
	elseif ($type == "clse")	$lnk = "adiInspectionClose.php?cid=" . $code . '&un=' . $un;
	elseif ($type == "dlvy")	$lnk = "adiDownloadOrder.php?did=" . $code;
	elseif ($type == "emls")	$lnk = "adiViewEmail.php?eid=" . $code;
	elseif ($type == "rpts")	$lnk = "adiViewReport.php?rpt=" . $code;
	elseif ($type == "pymt") {
		setcookie('cc_test', 'terms', time()+3600, "/");
		setcookie('cc_from', 'adiLinkHandler', time()+3600, "/");
		$lnk = "adiPaymentTerms.php?pid=" . $code;
	} else {
		$msg = "Destination unavailable.";
		$err = "Page key not set up.";
		$lnk = "adiLogout.php";
	}
} // end of 2nd pass

if ($err > '') {
	$txt = $err . " IP:" . UserIP();
	if ($code > '') $txt .= " Input:" . $code . " Decrypted:" . $test
		. " Key:" . $key . " Type:" . $type;
	if ($err != "No code from GET." && substr($err, 0, 8) != "Bad link"
			&& $err != "Cookie not found.") trigger_error($txt);
	$msg = '<p style="margin-left:10px; margin-top:10px">'
		.   '<span style="color:red; font-weight:bold; font-size:120%">' . $msg
		.	'<br><br></span>';
	if ($err != "Cookie not found.") {
		$msg .=	"If you copied and pasted the link into your browser, please confirm "
		.	"that you have the entire link.  It should end in a long group of numbers.<br>"
		.	"If you received the link from someone else, please ask them to send you "
		.	"the entire link.<br><br>"
		.	"If you clicked a link in an email we sent you, please forward that email to "
		.	"<u>support@resaledocpro.com</u> and advise them of the problem you are encountering. "
		.	"<br>They will assist you in resolving the issue.<br><br>";
	}
	$msg .= '<a style="font-size:125%" href="adiLogout.php">Exit</a></p>';
} // end of error found

/*
	As of 2017-09-12, $_GET['un'] is only used by inspection emails. If present,
	use it to retrieve user info and set additional session vars.
*/

if (strlen($err) == 0 && isset($_POST['un']) && $un > 0) {
	$conn = ConnectDB();
	$sql = "SELECT * FROM users WHERE user_id = " . $un;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to retrieve inspector info:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n");
		mysqli_close($conn);
		$err = "Inspector query failed.";
		$msg = "Could not retrieve your user info.";
		
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No inspector record.";
		$msg = "Did not find your user info.";
		mysqli_free_result($qry);
		mysqli_close($conn);
		
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
		mysqli_close($conn);
		
		$_SESSION['sn_user_id']	 		= $user_id;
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
		$_SESSION['sn_user_nickname']	= $user_nickname;
		$_SESSION['sn_user_company']	= $user_company;
		$_SESSION['sn_user_address']	= $user_address;
		$_SESSION['sn_user_city']		= $user_city;

		// "2" items were added for orders pages.
		$_SESSION['sn_user_state']		= $user_state;
		$_SESSION['sn_user_zip']		= $user_zip;
		$_SESSION['sn_user_state2']		= $user_state;
		$_SESSION['sn_user_zip2']		= $user_zip;

		$_SESSION['sn_user_phone_pri']	= $user_phone_pri;
		$_SESSION['sn_user_email']		= $user_email;
		$_SESSION['sn_user_mgmt_reports'] = $user_mgmt_reports;

		$_SESSION['sn_can_inspect']		= 'Y';

		// Set session defaults for temp values passed from screen to screen.
		$_SESSION['sn_client']			= 0;
		$_SESSION['sn_client_name']		= '';
		$_SESSION['sn_client_alias']	= '';
		$_SESSION['sn_client_submit']	= '';
		$_SESSION['sn_user_cam_name']	= '';
		$_SESSION['sn_assn']			= 0;
		$_SESSION['sn_home']			= 0;
		$_SESSION['sn_user']			= 0;
		$_SESSION['sn_order']			= 0;
		$_SESSION['sn_doc']				= 0;
		$_SESSION['sn_insp']			= 0;
		session_write_close();
		header("location: " . $lnk, true);
		die('<span style="color:red; font-size:larger">Failed inspection redirect.</span>');
	} // end of good query
} // end of un > 0

if (!$_SESSION['sn_user_id'] > 0) $_SESSION['sn_user_name'] = "IP " . UserIP();

if (strlen($err) == 0 && isset($_POST['type']) && $type == "emls") {
	// Viewing an email does not require a session.
	$_SESSION = array();
	session_destroy();
	header("location: " . $lnk, true);
	die('<span style="color:red; font-size:larger">Failed emails redirect.</span>');
}

// This assures that "sn_can_.." vars are set.
$conn = ConnectDB();
$sql = 'SELECT * FROM lu_user_type WHERE lu_value = "' . $user_type . '";';
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("Query of lu_user_type failed:\r\n  Error: " . mysqli_error($conn)
		. "\r\n  SQL: " . $sql . "\r\n");
	$_SESSION['sn_can_pay'] = "Y";
} elseif (mysqli_num_rows($qry) != 1) {
	trigger_error(mysqli_num_rows($qry) . " rows returned from lu_user_type:\r\n  Error: " 
		. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
	mysqli_free_result($qry);
	$_SESSION['sn_can_pay'] = "Y";
} else {
	$row = mysqli_fetch_assoc($qry);
	$row = ReadPrep($row);
	extract($row);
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
	mysqli_free_result($qry);
}
mysqli_close($conn);

session_write_close();

if (strlen($err) == 0 && strlen($lnk) > 0 && isset($_POST['type'])) {
	header("location: " . $lnk, true);
	die('<span style="color:red; font-size:larger">Failed redirect to ' . $lnk . '</span>');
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

<title>Link Handler</title>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">
<script type="text/javascript">

function HelpSite()
{
	if (confirm('You are about to go to "whatismybrowser.com", a site that is not part of ResaleDocPro.\n'
			+ 'Click OK to continue to that site or Cancel to not open that page.')) {
		var url = "https://www.whatismybrowser.com/detect";
		var rand = Math.floor((Math.random() * 1000) + 1);
		var atr = "left=450, width=650, height=750, resizable=yes, scrollbars=yes, toolbar=no, location=no, directories=no, status=no, menubar=no";
		window.open(url,"help",atr);
	}
}
</script>

</head>

<body>
<div class="container">

<form name="adiLinkHandler" action="adiLinkHandler.php" method="post">

<?php
	PageHeader('Link Handler');
	if ($msg > '') die($msg);
?>

<input type="hidden" name="code" id="code" value="<?php echo $code;?>" />
<input type="hidden" name="key" id="key" value="<?php echo $key;?>" />
<input type="hidden" name="type" id="type" value="<?php echo $type;?>" />
<input type="hidden" name="un" id="un" value="<?php echo $un;?>" />

<div id="all" style="margin-left:10px">
	<p class="bigblue" style="margin-top:10px; margin-bottom:0px">
		Welcome to ResaleDocPro!
	</p>
	<p style="margin-top:5px; margin-bottom:5px">
		In order to use our site, your browser must have the following settings:
	</p>
	<ul style="margin-top:0px; margin-bottom:5px">
		<li>JavaScript enabled,</li>
		<li>Cookies allowed,</li>
		<li>Pop-ups allowed.
		</li>
	</ul>
	<p class="adiblue" style="margin-top:10px; margin-bottom:10px; font-weight:bold">
		You can test your settings at <a href="javascript: HelpSite()">this site</a>.
		If changes are needed, it has links to instructions for your browser.
	</p>
</div>

<noscript>
	<p style="margin-left:10px; color:red; font-weight:bold; font-size:110%; margin-bottom:10px">
	We have detected that JavaScript is not enabled in your browser. You must enable it for the page you requested to work properly.</p>
</noscript>

<table id="main" style="width:99%; margin-left:10px; border-style:none">
	<tr>
		<td style="padding-top:5px">
			You should verify that pop-ups are allowed for our site. If something is not working the way you think it should, check your browser for a blocked pop-up. If found, click the blocked pop-up indicator and select "always allow" for our site, <b><i>then click the button or link that did not work again.</i></b>
		</td>
	</tr>
	<tr>
		<td class="adiblue" style="padding-top:10px; font-weight:bold; text-align:center;font-size:110%">
			Do not use your browser's Back/Forward buttons when navigating our site. Use only the buttons and links we provide.
		</td>
	</tr>
	<tr>
		<td style="padding-top:25px; text-align:center">
			<input type="submit" value="I'm Good!  Go to the page I requested."
				style="font-weight:bold" />
		</td>
	</tr>
	<tr>
		<td style="padding-top:25px; padding-bottom:5px; text-align:center">
			<a href="adiLogout.php">Nope, I'm not ready. I'll come back later.</a>
		</td>
	</tr>
</table>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
