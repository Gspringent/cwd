<?php
include_once("adiInclude.php");

/*
	Called when session is expired, when user does not have necessary privledges, and
	 call is made to page that requires	a session and it is not there.

	Does not start a session.
	If needed, call SessionKill() before calling this page!

	2024-08-08 - Replaced all ADI emails with new ones.
*/

$browser = BrowserVerify(true);
$err = '';
ClearPaymentCookies(true);

if (isset($_GET['why'])) $why = $_GET['why'];
else $why = 'unauthorized';

if ($why == "expired") 			$title = "Session Expired";
elseif ($why == "permission") 	$title = "Permission Denied";
elseif ($why == "cookie")		$title = "No Session Cookie";
else $title = "Unauthorized Access";

if (isset($_GET['caller']))		$caller = $_GET['caller'];
else $caller = '(unknown)';

if ($caller == "PayeezyReturn") {
	$why = "expired";
	$title = "Session Expired";
}

$conn = ConnectDB();
$sql = 'INSERT INTO bad_sessions ('
	.	' sesn_time, sesn_why, sesn_page, sesn_user, sesn_email, sesn_ip,'
	.	' sesn_browser, sesn_agent, sesn_id ) '
	.	'SELECT '
	. "'" . date('Y-m-d H:i:s', time()) . "', "
	. '"' . $why . '", '
	. '"' . $caller . '", '
	. '"", ' 	// for user name added by bad_session_export.
	. '"", '	// for user email added by bad_session_export.
	. '"' . UserIP() . '", '
	. '"' . $browser . '", ';

if (!isset($_SERVER)) 						$sql .= '"(No server array.)", ';
elseif (!isset($_SERVER['HTTP_USER_AGENT']))$sql .= '"(No user agent.)", ';
else										$sql .= '"' . str_replace('"', '', $_SERVER['HTTP_USER_AGENT']) . '", ';

if (!isset($_COOKIE)) 						$sql .= '"(no cookie)"';
elseif (!isset($_COOKIE['ADISESSID']))		$sql .= '"(no session id)"';
elseif (stripos($_COOKIE['ADISESSID'], 'deleted') !== false)
											$sql .= '"(sid deleted)"';
else 										$sql .= '"' . $_COOKIE['ADISESSID'] . '"';

$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("Failed inserting record:\r\n  Err: " . mysqli_error($conn) . "\r\n  SQL: " 
		. $sql . "\r\n") ;
} else {
	$key = mysqli_insert_id($conn);
	$sql = 'UPDATE bad_sessions INNER JOIN users ON sesn_ip = user_last_ip '
		.	'SET sesn_user = user_name, sesn_email = user_email '
		.	'WHERE sesn_key = ' . $key;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) trigger_error("Failed adding bad session info to table:\r\n  Err: " . mysqli_error($conn) 
		. "\r\n  SQL: " . $sql . "\r\n");
}
mysqli_close($conn);

?>

<!DOCTYPE html>
<html lang="en">

<head>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1">
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">



<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta http-equiv="Expires" content="0">
<meta http-equiv="Cache-control" content="no-cache">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">

<title><?php echo $title;?></title>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>
<body>
<div class="container">
<form name="adiSessionExpired" action="adiSessionExpired.php" method="post">

<?php PageHeader("No Session", "Y", "N"); ?>

<div style="margin-left:20px; margin-right:10px"><?php

if ($why == "expired") { ?>
	<p>
		<span style="color:red; font-size:150%; font-weight:bold; margin-bottom:10px">
			Session Expired<br><br>
		</span>
		<span style="color:rgb(#a00000); font-weight:bold; font-size:130%">
			Your session has timed out.
		</span>
	</p>
	<table style="border-style:none">
		<tr><td>
If you were logged in, you can log in again by clicking the button below. If you clicked a link in an email we sent you to access our site, please completely close your browser (all tabs, not just this one), then click the link again.
		</td></tr>
		<tr><td style="padding-top:8px">
If you see this message repeatedly please let Tech Support know by emailing us at <a href="mailto: support@resaledocpro.com?subject=Session Expired">support@resaledocpro.com</a>.
		</td></tr>
		<tr><td style="text-align:center; padding-top:20px">
			<input type="button" style="font-size:100%" onclick="window.location.replace('adiLogin.php')"
				value="Log Back In" />
		</td></tr>
	</table><?php

} elseif ($why == "permission") { ?>
	<p><span style="font-size:150%; font-weight:bold; color:red">Permission Denied</span><br><br>
	<span style="color:rgb(#a00000); font-weight:bold; font-size:130%">
You were attempting to access a page for which you do not have permission.</span>
	</p>
	<table style="border-style:none">
		<tr><td>
If you need access to the information on that page, please contact your supervisor.
		</td></tr>
		<tr><td style="padding-top:8px">
If you think your permissions should allow you access to the page and you continue to see this message, please let Tech Support know by emailing us at <a href="mailto: support@resaledocpro.com?subject=Permission Denied">support@resaledocpro.com</a>.
		</td></tr>
	</table><?php

} elseif ($why == "cookie") { ?>

	<p><span style="font-size:150%; font-weight:bold; color:red">Your browser did not provide a session cookie.</span>
	</p>
	<span class="adiblue" style="font-weight:bold; font-size:110%">This error can have 3 causes:<br>
	<ul style="margin-bottom:10px; margin-top:0px">
		<li style="padding-top:2px">Your browser does not allow session cookies.</li>
		<li style="padding-top:2px">An existing session has expired.</li>
		<li style="padding-top:2px">You were attempting to access a page that requires being logged in.</li>
	</ul></span>
	<table style="border-style:none">
		<tr><td>
<b>If you were trying to log in or register</b>, or you just clicked a link in one of our emails, this indicates that your browser does not allow "session" cookies. Session cookies are stored on your computer and are sent to us so that we can recognize users as they move from page to page in our site.  They don't contain any personal or credit card information.
		</td></tr>
		<tr><td style="padding-top:2px">
Some browsers differentiate between session cookies and other types, meaning you can still block "regular" cookies while allowing session cookies.  Most browsers, however, block all cookies with a single setting.
		</td></tr>
		<tr><td style="padding-top:2px">
In order to use our website, you must change your browser settings to "always allow", at minimum, session cookies from www.adi-smartsource.com. For easy-to-follow instructions for a number of different browsers, including smartphones, see this
<a href="http://www.whatarecookies.com/enable.asp">website</a>.
		</td></tr>
		<tr><td style="padding-top:10px">
<b>If you remained on a page for a long time, and did not click a button or link, your session can expire.</b> Close your browser (all tabs) and try again.
		</td></tr>
		<tr><td style="padding-top:10px">
<b>If you were <u>not</u> trying to log in or register</b>, and did not click a link in one of our emails to come to our site, you are attempting to access a page that requires being logged in. This most often occurs when using a link that someone sent you. You should contact that person and ask for a screen shot of the page, instead.
		</td></tr>
		<tr><td style="padding-top:10px">
If you believe your browser settings are correct and you continue to see this message, please email Tech Support at <a href="mailto: support@resaledocpro.com?subject=Session Cookies">support@resaledocpro.com</a>. Be sure to include the name of the browser you are using and contact information so that we can assist you.
		</td></tr>
	</table>
<?php

} else { ?>

	<p><span style="font-size:150%; font-weight:bold; color:red">Access Denied</span><br><br>
	<span style="color:rgb(#a00000); font-weight:bold; font-size:120%">
You were attempting to access a page that is restricted.</span>
	</p>
	<table style="border-style:none">
		<tr><td>
This error normally occurs from using bookmarks or links to go directly to a page which requires being logged in or other user validation. A link for logging in can be found in the upper right corner of our home page or on our clients' websites.
		</td></tr>
		<tr><td style="padding-top:8px">
Accessing pages out of order can also cause this error, and results from using your browser's Back button. Only use the buttons and links we provide for navigating our site. This will assure that you are directed to the proper page at the proper time.
		</td></tr>
		<tr><td style="padding-top:8px">
If one of these is not the cause and you continue to see this message, please email Tech Support at <a href="mailto: support@resaledocpro.com?subject=Access Denied">support@resaledocpro.com</a>.
		</td></tr>
	</table>
<?php
}

if ($why != "expired") { ?>
	<p style="font-size:110%; padding-top:8px; padding-bottom:10px">
		<b>Please completely close your browser (all tabs) before attempting to return to our site.</b>
	</p><?php
} ?>

</div>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>


</html>
