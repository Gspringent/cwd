<?php
include_once("adiInclude.php");
SessionSet(false, "adiOrdersHide");

/* 
	Allows completed/cancelled orders for a single CAM to be hidden based upon an entered date.
	Called from adiOrderList as pop-up.  Submits that page after completion.
	
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2017-08-04
		Added SessionSet.  No links, window.location, $sid, or SessionLink.
	2015-06-24
		Session write close.
	2015-03-06 00:03:55
		Processed by HTML_to_CSS.
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser window and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("OrdersHide: Restricted access.");

// Navigation
// (not required)

$action = NullPost('action');
$bad = '';
$cam = 0;
$err = '';
$hidecount = 0;
$hiddencount = 0;
$hidedate = NullPost('hidedate');
$conn2 = ConnectDB();

$ut = $_SESSION['sn_user_type'];
if ($ut != "System Admin" && $ut != "Client Admin") 
	$bad = "Only admins may hide orders by date.";

if (!isset($_SESSION['sn_orders_cam']) || $_SESSION['sn_orders_cam'] < 0) {
	$bad = "A CAM must be selected before you can hide orders by date.";
} else {
	$cam = $_SESSION['sn_orders_cam'];
}

if (!GoodDate($hidedate)) {
	$mydate = date('Y-m-d', time());
	$mydate = date('Y-m-d', strtotime($mydate . " - 2 months"));
	$d = intval(date('j', strtotime($mydate)));
	$m = intval(date('m', strtotime($mydate)));
	$y = intval(date('Y', strtotime($mydate)));
	if ($d > 27) {
		$hidedate = date('M j, y', strtotime($y . "-" . $m . "-01 + 1 month"));
	} else {
		$hidedate = date('M j, y', strtotime($y . "-" . $m . "-01"));
	}
}

$where = 'WHERE ord_cam = ' . $cam
		.' AND ord_display = "Y"'
		.' AND ord_fee_balance_due = 0'
		.' AND NOT ord_admin_xfer_flag = "P"'
		.' AND ('
		.'( ord_status = "Delivered" AND ord_delivered_time IS NOT NULL'
		." AND DATE(ord_delivered_time) < '" . date('Y-m-d', strtotime($hidedate)) . "' ) OR "
		.'( ord_status = "Cancelled" AND ord_cancelled_time IS NOT NULL'
		." AND DATE(ord_cancelled_time) < '" . date('Y-m-d', strtotime($hidedate)) . "' ))";

//echo $where;
		
if ($bad == '' && $action == "hide") {
	$sql = 'UPDATE orders SET ord_display = "N" ' . $where;
	$qry = mysqli_query($conn2, $sql);
	if (!$qry) {
		$bad = "Query error when updating show/hide. Please advise Tech Support.";
	} else {
		$action = "success";
		$hiddencount = mysqli_affected_rows($conn2);
	}
}

if ($bad == '') {
	$sql = 'SELECT COUNT(*) FROM orders ' . $where;
	$qry = mysqli_query($conn2, $sql);
	if (!$qry) {
		$bad = "Query error when retrieving count of matching orders.\\n"
			.	"Please advise Tech Support.";
	} else {
		$row = mysqli_fetch_row($qry);
		$hidecount = $row[0];
		mysqli_free_result($qry);
	}
}

mysqli_close($conn2);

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

<title>Hide Orders</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>
<script type="text/javascript">

var actn = "<?php echo $action;?>";
var cnt = "<?php echo number_format($hiddencount);?>";
var bad = "<?php echo $bad;?>";

if (bad > '') {
	alert(bad);
	window.close();
}

if (actn == "success") {
	if (cnt == 1) alert("One order was successfully hidden.");
	else alert(cnt + " orders were successfully hidden.");
	window.opener.SubmitIt('');
	window.close();
}

function ChangedDate()
{
	document.getElementById('hideBtn').disabled = true;
	dtetxt = document.getElementById('hidedate').value;
	if (!(dtetxt > '')) return;
	
	var dtenew = new Date(dtetxt);
	if (isNaN(dtenew)) {
		alert("Please enter a valid date.");
		document.getElementById('hidedate').value = "";
		return;
	}
	
	var dtenow = new Date();
	if (!(dtenow > dtenew)) {
		alert("Hiding date must be in the past.");
		document.getElementById('hidedate').value = "";
		return;
	}
	
	var dtetxt = dtenew.toDateString();
	dtetxt = dtetxt.substr(4,11);
	
	document.getElementById('hidedate').value = dtetxt;
	SubmitIt();
	 
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	document.adiOrdersHide.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>

<body>
<div class="container">

<form name="adiOrdersHide" action="adiOrdersHide.php" method="post">

<?php
	PageHeader("Hide Orders", "N");
?>

<input type="hidden" name="action" 	id="action" value="<?php echo $action;?>" />

<p style="color:rgb(#a00000)"><span style="font-size: medium"><b>Hide Old Orders By Date</b></span></p>

This page allows you to "hide" old orders so that they do not show in the default lists.  You should note the following:
<ul style="margin-top:4px">
<li>Only orders with a zero balance that were completed or cancelled before the date entered below will be hidden.</li>
<li>Pending orders and orders with an amount due or payable are not affected.</li>
<li>If you use Admin Fee Tracking and the admin fee is still pending, the order will not be hidden.</li>
<li>You can show hidden orders on the Order List page by checking the &quot;Include Hidden Orders&quot; box.</li>
<li>You can &quot;unhide&quot; a hidden order by clicking a link on the Order Info page for that order.</li>
<li>Once an order is hidden, it is subject to automatic &quot;Archiving&quot; by the system.</li>
<li>&quot;Hiding&quot; is different from &quot;Archiving&quot;.</li>
</ul>  
<b>About Archiving</b> - Archiving is done periodically by the system to free up resources and speed up the program.
It cannot be &quot;undone&quot;. Archived orders are only shown in the order list if you check the &quot;Include Archived Orders&quot; box. If an order is archived, it can no longer be &quot;resent&quot;. Its files are no longer available for online viewing but can be provided, if ever needed, by Tech Support.<br>
<br>
<b>Instructions</b> - To hide qualifying orders, enter a date below and click the 'Hide Orders' button. To abort, just Close this window.<br><br>
<b><?php
if ($hidecount == 0) echo "There are no unhidden orders";
elseif ($hidecount == 1) echo "There is only 1 unhidden order";
else echo "There are " . number_format($hidecount) . "unhidden orders";
?>&nbsp;with a zero balance completed or cancelled before</b>&nbsp;
<input type="text" name="hidedate" id="hidedate" size="12" onchange="ChangedDate()"
	value="<?php echo date('M j, Y', strtotime($hidedate));?>" 
    style="text-align:center; font-weight:bold" />
<br>    
<br> 


<table style="width: 99%">
	<tr>
    	<td style="width: 50%; text-align: center">
        	<input type="button" name="hideBtn" id="hideBtn" value="Hide These Orders"
            	onclick="javascript: SubmitIt('hide')"<?php
    			if ($hidecount == 0) echo " disabled";?> />
        </td>
    	<td style="width: 50%; text-align: center">
        	<input type="button" name="cancelBtn" id="cancelBtn" value="Close"
            	onclick="javascript: window.close()" />
        </td>
    </tr>
</table>

</form>  
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
