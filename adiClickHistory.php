<?php
include_once("adiInclude.php");
SessionSet(false, "adiClickHistory");

/* 
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2017-07-30
		Added SessionSet(), No links, no window.location's on page.
	2015-06-23
		Session write close.
	2015-06-09
		Removed two session vars that weren't being used.
		
	2015-02-26 21:02:56
		Processed by HTML_to_CSS.
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("Click History: Restricted access.");

$ut 		= $_SESSION['sn_user_type'];
$err		= '';

if ($ut == "Public User" || $ut == "Insurance Agent") {
	die("You are not allowed to view this page.");
}

if (isset($_GET['del'])) $delID = $_GET['del'];
else $err = "Sorry, no delivery ID.  Can't show the clicks.";

// Navigation.  None required.  Displayed as pop-up.
// No POST.
// Initialize.
$ord_number = '';
$del_ord = -1;
$del_ver = -1;
$del_how = '';
$del_time = '';
$del_by = '';
$del_to = '';
$del_cc = '';
$del_attch = '';
$del_visits = 0;
$del_clicks = 0;

if ($err == '') {
	$conn = ConnectDB();
	$sql = "SELECT deliveries.*, orders.ord_number, orders.ord_ca, cam.cam_code FROM deliveries "
		.	"INNER JOIN orders ON ord_id = del_ord "
		.	"INNER JOIN cam ON ord_cam = cam_id "
		.	"WHERE del_id = " . $delID;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when retrieving delivery info.  If problem persists, contact Tech Support.";
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No delivery record found.";
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
	}
	
mysqli_close($conn);
}

if ($err == '') {
	$myFile = $ord_number . "_" . str_pad($del_ver, 2, "0", STR_PAD_LEFT);
	$lnk = "../clients/" . $cam_code . "/" . $ord_ca . "/zips/" . $myFile . ".zip";
} else {
	$lnk = "(error)";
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
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW" />
<meta http-equiv="Cache-control" content="no-cache">

<title>Downloads</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">
	var err = "<?php echo $err;?>";
	if (err > '') {
		alert(err);
		window.close();
	}
</script>


<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
td
{ 
	border:none;
	font-family:Verdana, Geneva, sans-serif;
	font-size:13px;
	padding-right: 3;
}
th 
{
	background-color:rgb(#a00000);
	color:#FFF; 
	font-size:smaller;
	font-weight:bold
}
</style>

</head>
<body>
<div class="container">
<form name="adiClickHistory" action="adiClickHistory.php" method="post">
<?php
	PageHeader("Downloads", "N"); 	
?>

<a id="top"></a>


<table id="info" style="border-style: none; border-spacing: 2px; padding: 0px; margin-top:5px">
	<tr>
    	<td>Order:&nbsp;</td>
        <td>
			<b><a href="<?php echo $lnk;?>" target="_new"><?php echo $ord_number . "&nbsp;&nbsp;Ver. " . $del_ver;?></a></b>
        </td>
    </tr>
    <tr>
    	<td>Sent:&nbsp;</td>
        <td><b><?php 
			if (GoodDate($del_time)) echo date("M j, Y, H:i:s", strtotime($del_time));
			else echo '(no date)';?></b>
        </td>
    </tr>
    <tr>
    	<td>To:&nbsp;</td>
        <td><b><?php echo $del_to;?></b></td>
    </tr>
    <tr>
    	<td>Cc:&nbsp;</td>
        <td><b><?php echo $del_cc;?></b></td>
    </tr>
    <tr>
    	<td>Visits:&nbsp;</td>
        <td><b><?php echo $del_visits;?></b></td>
    </tr>
</table>
<br>
<table id="downloads" style="border-style: none; border-spacing: 0px; padding: 0px">
	<tr>
    	<th style="width: 50px">Visit</th>
    	<th style="width: 50px">Type</th>
        <th style="width: 350px">File</th>
        <th style="width: 175px">Time</th>
        <th style="width: 125px">User/IP</th>
    </tr>
<?php
$conn = ConnectDB();
$sql = "SELECT * FROM downloads WHERE dnld_del = " . $delID
	.	" ORDER BY dnld_time DESC";
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	$err = "Failed when retrieving info.  If problem persists, contact Tech Support."
	. '<br>Error: ' . mysqli_error($conn) . '<br>SQL=' . $sql;
	die($err);
} elseif (mysqli_num_rows($qry) == 0) {
	$err = "There are no downloads to view."; ?>
    <tr><td colspan="5" style="height: 30px; text-align: center">(No downloads.)</td></tr><?php
	mysqli_free_result($qry);
} else {
	while ($row = mysqli_fetch_assoc($qry)) { 
		extract($row); ?>
    <tr>
    	<td style="border-left:solid 1px; border-left-color:rgb(#a00000); text-align: center"><?php
        	if (!is_null($dnld_visit)) echo $dnld_visit;
			else echo "&nbsp;";?>
        </td>
        <td style="height: 18px; text-align: center"><?php 
			if ($dnld_type == "V") echo "View"; else echo "Dnld";?>
        </td>
        <td>&nbsp;<?php 
			$len = strlen($dnld_file);
			if ($len > 40) $txt = substr($dnld_file, 0, 40) . "...";
			else $txt = $dnld_file;
			echo $txt;?>
        </td>
        <td style="text-align: right"><?php
			if (GoodDate($dnld_time)) echo date('M j, Y H:i', strtotime($dnld_time));
			else echo '(not recorded)';?>&nbsp;
		</td>
        <td style="border-right:solid 1px; border-right-color:rgb(#a00000); text-align: right"><?php 
			echo $dnld_ip;?>&nbsp;
        </td>
	</tr><?php
	}
	mysqli_free_result($qry);
}
mysqli_close($conn);
?>
	<tr>
    	<td colspan="5" style="border-left:none; border-right:none; border-bottom:none; border-top:solid 1px; border-top-color:rgb(#a00000); height: 60px; text-align: center">
        	<input type="button" value="Close" onclick="javascript: window.close()"  />
        </td>
    </tr>
</table>

</form>
<script type="text/javascript">
	var err = "<?php echo $err;?>";
	if (err > '') {
		alert(err);
		window.close();
	}
</script>

 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
