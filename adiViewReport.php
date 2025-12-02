<?php

// NO SESSION NEEDED

/*
	2024-08-08 - Replaced all ADI emails with new ones.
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
$lnk = '';
$openpath = '';
$tstsys = false;

if (stripos($_SERVER['DOCUMENT_ROOT'], "test") !== false) {
	$tstsys = true;
	$fileroot = "d:\\wwwroot\\aditest";
} elseif (stripos($_SERVER['DOCUMENT_ROOT'], "adinew") !== false) {
	$tstsys = true;
	$fileroot = "d:\\wwwroot\\adinew";
} else {
	$fileroot = "d:\\wwwroot\\adi";
}

$linkproblem =
	'There is a problem with the link. If you copied and pasted the link, please verify '
	.	'that you copied the entire link, including the number at the end.  The link should '
	.	'not have any spaces or be on more than one line.<br><br>'
	.	'If you clicked a link in an email we sent you, please forward the email to '
	.	'support@resaledocpro.com and we will do our best to resolve your problem.';

if (isset($_GET['rpt'])) {
	$id = LinkDecrypt($_GET['rpt']);	// link and browser have already been verified.

} elseif (isset($_GET['id']))	{
	$id = $_GET['id'];

} else {
	trigger_error('View Report: No ID from either GET.');
	$err = $linkproblem;
	$id = 0;
}

if ($err == '') {
	if (!$id > '' || !is_numeric($id) || $id < 1) {
		trigger_error('View Report: Invalid ID from GET: ' . $id . ".");
		$err = $linkproblem;
	}
}

if ($err == '') {
	$conn = ConnectDB($tstsys);
	$sql = "SELECT ord_ca, ord_number, ord_report_version, cam_code "
		.	"FROM orders INNER JOIN cam ON ord_cam = cam_id "
		.	"WHERE ord_id = " . $id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "We cannot retrieve your report's information.";
		trigger_error("View Report: Query error: " . mysqli_error($conn) . " " . $sql);
	} else {
		if (mysqli_num_rows($qry) != 1) {
			$err = "We could not locate your report's information.";
			trigger_error("View Report: No orders record returned for ID " . $id . ".");
		} else {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
		}
		mysqli_free_result($qry);
	}
	mysqli_close($conn);
}

if ($err == '') {
	$filename = $ord_number . "_" . str_pad($ord_report_version, 2, "0", STR_PAD_LEFT) . ".pdf";
	$filepath =  $fileroot . "\\clients\\" . $cam_code . "\\" . $ord_ca . "\\reports\\" . $filename;
	$openpath = "/clients/" . $cam_code . "/" . $ord_ca . "/reports/" . $filename;

	if (!file_exists($filepath)) {
		trigger_error("View Report: Report file not found: " . $filepath);
		$err = "We did not find your report on our server. If it's an older order, it may have "
			. 'been archived.';
	}
	clearstatcache(true);
}

if ($err > '') {
	$err .= "<br><br>If we can assist you in any way, please email Tech Support at "
		.	'<a href="mailto:support@resaledocpro.com">support@resaledocpro.com</a>.'
		.	'<br><br><a href="adiLogout.php">Exit</a>';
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

<title>View Report</title>

<script type="text/javascript">
var err = "<?php echo $err;?>";
var path = "<?php echo $openpath;?>";

if (!(err > '')) {
	window.location.replace(path);
}
</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>
<body>
<div class="container">
<form name="adiViewReport" action="adiViewReport.php" method="post">

<h2 class="adiblue">Sorry...</h2>
<?php echo $err;?>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
