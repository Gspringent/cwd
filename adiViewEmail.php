<?php

/*
	Allows user to view an email in their browser.
	
	SESSION NOT REQUIRED FOR THIS PAGE.
	
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2017-09-04
		Removed BrowserVerify() due to this page now being called by adiLinkHandler.
	2015-12-22
		Removed session.
	2015-08-14
		Bug fix: relocated one of the session_write_close.
		Was calling the parameter clean up twice.
	2015-06-30
		Modified for encrypted link.
		Added repair of HTML link.
		Added BrowserVerify();
*/ 

// To fix encoded parameters:
if (isset($_SERVER['QUERY_STRING'])) $paramsIn  = $_SERVER['QUERY_STRING'];
else $paramsIn = '';
$paramsOut = urldecode($paramsIn);

if ($paramsOut > '' && $paramsIn != $paramsOut) {
	session_write_close();
	header("Location: " . $_SERVER['ORIG_PATH_INFO'] . "?" . $paramsOut);
}

require_once("adiInclude.php");

$err = '';

if (isset($_GET['eid'])) {
	$id = LinkDecrypt($_GET['eid']);	// link & browser have already been verified
	
} elseif (isset($_GET['id'])) {
	$id = $_GET['id'];
	
} else {
	$id = 0;
	trigger_error("View Email: No data from GET.");
}

if (strlen($id) == 0 || !is_numeric($id) || !$id > 0) {
	trigger_error("View Email: GET data was invalid.");
	$err = 'There is a problem with the link.  We cannot retrieve your email.';
	$id = 0;
}

if ($err == '' && $id > 0) {
	$conn = ConnectDB();
	$sql = "SELECT emails.*, cam_code FROM emails "
			. "INNER JOIN cam ON email_cam = cam_id "
			. "WHERE email_id = " . $id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "We cannot retrieve your email.";
		trigger_error("View Email: Query error: " . mysqli_error($conn) . "  ID was " . $id . ".");
	} else {
		if (mysqli_num_rows($qry) != 1) {
			$err = "We could not locate your email's information.";
			trigger_error("View Email: No record returned for ID " . $id . ".");
			mysqli_free_result($qry);
		} else {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
			mysqli_free_result($qry);
			if (!$email_type > '') {
				$err = "Some of the information we need to retrieve your email is missing.";
				trigger_error("View Email: No email type returned for ID " . $id . ".");
			}
		}
	}
	mysqli_close($conn);
}
				
if ($err == '') {
	// There are 2 possible locations for emais:
	// "User" emails are in /adi/emais/.
	// All others are in the adi/clients/camcode/ca/emails folder.
	$emailfile = $email_type . str_pad($email_id, 8, "0", STR_PAD_LEFT) . ".html";
	if (!$email_ca > 0) {
		$emailpath = $siteroot . "/emails/" . $emailfile;
		$viewpath = $siteURL . "../emails/" . $emailpath;
	} else {
		$emailpath = $siteroot . "/clients/" . $cam_code . "/" . $email_ca
			. "/emails/" . $emailfile;
		$viewpath = $siteURL . "/clients/" . $cam_code . "/" . $email_ca
			. "/emails/" . $emailfile;
	}
	if (!file_exists($emailpath)) {
		clearstatcache(true);
		$err = "We did not find your email on our system. It may have already been deleted.";
		trigger_error("View Email: File " . $emailpath . " is missing.");
	} else {
		clearstatcache(true);
		session_write_close();
		header("Location: " . $viewpath);
	}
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
<title>Retrieve Email</title>
<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">
</head>

<body>
<div class="container">
<p class="bigblue">Sorry...</p>
<p style="margin-left:10px"><?php echo $err;?></p>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>


</html>
