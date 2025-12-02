<?php
include_once("adiInclude.php");

SessionSet(false, "adiRegister");

/*
	Allows user to test if JavaScript and popups are allowed on their browser,
	then forwards user to UserInfo page.

	2024-08-09 - Changed ADI URLs to new ones.
*/

if (isset($_GET['via'])) 			$via = $_GET['via'];
elseif (isset($_SESSION['sn_via']))	$via = $_SESSION['sn_via'];
elseif (isset($_POST['via'])) 		$via = $_POST['via'];
else $via = -1;

$tested = NullPost('tested','N');

if ($tested == 'Y') {
	// this initializes and starts the session:
	// These are the normal session variables that are required by all pages.
	$_SESSION['sn_user_name']		= '';			// "(via link)" from SessionSet
	$_SESSION['sn_user_cam_name']	= '';
	$_SESSION['sn_user_rel']		= "(Select)";	// Public user from SessionSet
	$_SESSION['sn_client']			= -1;
	$_SESSION['sn_via'] 			= $via;

	// These are the session vars required by the UserInfo page.
	$_SESSION['sn_user'] 			= -1;
	$_SESSION['sn_user_status']		= "New";

	session_write_close();
	header("location: adiUserInfo.php?new=Public&via=" . $via);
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

<title>Begin Registration</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

function Test()
{
	var url = "adiPopupTest.html";
	var atr = "width=375, height=250, screenX=500, left=500, screenY=250, top=250, resizable=yes, scrollbars=yes, toolbar=no, location=no, directories=no, status=no, menubar=no, copyhistory=no";
	var test = window.open(url, "testit", atr);
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>
<body>
<div class="container">

<form name="adiRegister" action="adiRegister.php" method="post">

<?php PageHeader('Begin Registration', "Y", "Y");?>

<input type="hidden" name="tested" id="tested" value="<?php echo $tested;?>" />
<input type="hidden" name="via" id="via" value="<?php echo $via;?>" />

<div style="margin-left:10px; margin-right:15px">
<p style="margin-top:0px; margin-bottom:15px">
	<span class="adiblue" style="font-size:150%"><b>Before Registering...</b></span><span style="float:right">
	<a href="adiLogout.php?via=<?php echo $via;?>">I don't want to register right now.</a></span>
</p>

<p><b>Important!</b> When using this website, <b>do <u>not</u> click your browser's "Back" button</b>. Doing so can cause errors, requiring you to log in again. <span style="color:rgb(#a00000)"><b>Only use the links and buttons we provide for navigation</b>.</span></p>
<p>Each person should have their own account under their own name and email address. As that person is ultimately responsible for all charges incurred for orders placed using their account, <span class="adiblue"><b>do <u>not</u> share your password with anyone else.</b></span></p>
<p>Before we can begin the registration process, we need to be sure pop-ups are allowed for our site. We use pop-ups to present you with information and to allow you to select options and view documents.  No, we won't pop-up ads. We only use pop-ups for things that are necessary for you to use our website.</p>
<p style="font-size:110%; font-weight:bold">You must test pop-ups by clicking <a href="javascript: Test()">here</a> before you can register.</p>
<p>When you click the link we will try to open a pop-up. If it doesn't open, check your browser window (usually in the upper right corner) for a blocked pop-up icon or message. Click on that, then select "always allow pop-ups from this site". If that option is not available, you'll have to go into your browser settings and add "www.resaledocpro.com" to your "always allow pop-ups" or "safe sites" list. If the pop-up then shows, close it, then click the link again to test
it one more time, just to be sure.</p>
<p class="medblue" style="margin-bottom:0px">
	You must click the &quot;Verified&quot; button in the pop-up to continue with registration.
</p>
</div>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
