<?php
include_once("adiInclude.php");
include_once("adiIncludePayments.php");
include_once("adiIncludeCancelOrder.php");
// Do NOT start a new session. It is already started by OrderInfo.

/*
	THIS PAGE MUST ALWAYS BE OPENED IN A POP-UP WINDOW.
	This page allows a customer to cancel their order. It should only be 
	called if customer CAN cancel the order.
	
	var url = "adiCustomerCancel.php?id=" + ordid + "&ordnum=" + ordnum + "&assn="
		+ caname + "&home=" + homeaddr + "&status=" + status;
	
	05-19-2025 - New page created from adiAttorneys.php.
*/

/*
	var sel=document.getElementById('select_1');
	var G=sel.getElementsByTagName('optgroup');
	and get a label with G[index].label.
	
	To get a list of the options of the second optgroup:
	var ops=G[1].getElementsByTagName('option')
	
	To get the label of the optgroup of a particular option,
	remember that the optgroup is the parent node of its options:
	
	sel.options[selectedIndex].parentNode.label
	or
	sel.options[index].parentNode.label;
*/

// load variables
$msg = '';
$err = '';
$action = NullPost('action');
$reason = NullPost('reason');
$list = NullPost('list', "none");

if (isset($_GET['id'])) $ord = $_GET['id'];
else $ord = NullPost('ord', -1);
if (isset($_GET['ordnum'])) $ordnum = $_GET['ordnum'];
else $ordnum = NullPost('ordnum');
if (isset($_GET['assn'])) $assn = $_GET['assn'];
else $assn = NullPost('assn');
if (isset($_GET['home'])) $home = $_GET['home'];
else $home = NullPost('home');

if (!is_numeric($ord) || $ord == -1) {
	$err = "No order ID. Cannot continue.";
	$action = 'return';
}

if (isset($_SESSION['sn_user_name']) && $_SESSION['sn_user_name'] > '') {
	$un = $_SESSION['sn_user_name'];	
	// Shouldn't happen - public users don't have user names.
} elseif (isset($_SESSION['sn_user_email'])) {
	$un = $_SESSION['sn_user_email'];
} else {
	$un = "(unknown)"; // this should not happen because user must be logged in.
}

if ($err == '' && $action == "DoIt") {
	if ($reason == '') {
		$err = "You must provide the reason for cancelling the order.";
		$action = '';
	}
}

if ($action == "DoIt") {

/*
function CancelOrder($id=-1, $reason='', $ckInsp='Y', $ckPrnt='Y', $ckShip='Y', $ckCC='Y')
Returns 'voided', 'notvoided', 'charge', 'credit', 'partial' or 'success' for completion, 
	or HTML error message.
*/
	$ret = CancelOrder($ord, $reason, "Y", "Y", "Y", "Y");

	if ($ret == 'success') $err = "The order was successfully cancelled.";
	elseif ($ret == "partial")	$err = "The order has been cancelled and a partial "
		. "credit has been issued to the card.";
	elseif ($ret == 'credit')	$err = "The order has been cancelled and the card "
		. "credited for the charges.";
	elseif ($ret == 'charge')	$err = "The order has been cancelled and the card "
		. "has been charged for the services performed.";
	elseif ($ret == 'notvoided')$err = "The order has been cancelled but we were "
		. "unable to remove the 'hold' on the card. It will expire on its own in "
		. "7 - 10 days.";
	elseif ($ret == "voided")	$err = "The order has been cancelled and the 'hold' "
		. "on the card has been removed.";

}

// Do NOT close the session.

?>

<!DOCTYPE HTML>
<html lang="en">
<head>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1">
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">



<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Cache-control" content="no-cache">

<title>Cancel Order</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";

function ChangedList()
{
	var sel = document.getElementById("list");
	var val = sel.value;	
	var text = sel.options[sel.selectedIndex].text;

	if (val == "none") {
		document.getElementById('reason').value = '';
		document.getElementById('reasonRow').style.display = 'none';
	} else if (val == "other") {
		document.getElementById('reasonRow').style.display = '';
		document.getElementById('reason').value = '';
	} else {
		document.getElementById('reason').value = text;
		document.getElementById('reasonRow').style.display = 'none';
	}
//	alert(document.getElementById('reason').value);
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiCustomerCancel);
	document.adiCustomerCancel.submit();
}

//-->
</script>

<!--  Add CSS file here. -->
<!-- Example: <link href="templates/ja_bellatrix/css/template_css.css" rel="stylesheet" type="text/css" /> -->


<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	th	{text-align: left; height:25px; vertical-align:bottom}
	tr	{vertical-align: top}
</style>

</head>
<body class="container">
<form name="adiCustomerCancel" action="adiCustomerCancel.php" method="post">

<?php 
//	PageHeader is not used.
?>

<input type="hidden" name="action" id="action" value="<?php echo $action;?>">
<input type="hidden" name="ord" id="ord" value="<?php echo $ord;?>">
<input type="hidden" name="ordnum" id="ordnum" value="<?php echo $ordnum;?>">
<input type="hidden" name="assn" id="assn" value="<?php echo $assn;?>">
<input type="hidden" name="home" id="home" value="<?php echo $home;?>">

<div class="row">
	<div class="col"><h4 class="lh-lg display-4">Cancel Order</h4></div>
</div>
<div class="row">
    <div class="col-4 font-size: larger">Order Number:&emsp;</div>
	<div class="col"><?php echo $ordnum;?></div>
</div>
<div class="row">
    <div class="col-4 font-size: larger">Association:&emsp;</div>
	<div class="col"><?php echo $assn;?></div>
</div>
<div class="row">
    <div class="col-4 font-size: larger">Home Address:&emsp;</div>
	<div class="col"><?php echo $home;?></div>
</div>
<br>
<div class="row">
	<div class="col">
	<p class="fw-bolder">
	Note: Cancelling an order cannot be "undone".
	If this report is needed later, you must enter a new order.
	</p>
	</div>
</div>
<div class="row">
	<div class="col">
		<p id="comments" class="danger fw-bold"></p>
	</div>
</div>

<div class="row">
    <div class="col text-center">
	<label for="list">*Reason for Cancelling:</label><br>
	<select name="list" id="list" onchange="ChangedList()">
		<option value="none" <?php if($list == "none") echo "selected";?>>(Select)</option>
		<option value="badAddr" <?php if($list == "badAddr") echo "selected";?>>Wrong address provided.</option>
		<option value="report"> <?php if($list == "report") echo "selected";?>Wrong report type ordered.</option>
		<option value="notClosing" <?php if($list == "notClosing") echo "selected";?>>Transaction cancelled.</option>
		<option value="dupOrder" <?php if($list == "dupOrder") echo "selected";?>>Dupliate order.</option>
		<option value="other" <?php if($list == "other") echo "selected";?>>Other..</option>
	</select></p>
	</div>
</div>
<div id="reasonRow" class="row text-center" style="display:none">
	<div class="col">
		<p><label for="reason">*Please explain:<br>
		<input type="text" id="reason" name="reason" style="width:400px" 
			value="<?php echo $reason;?>"></p>
	</div>
</div>
<br>
<div class="d-grid gap-2">
	<button class="btn btn-secondary" type="submit" name="submit" id="submit" value="Submit" 
		onclick="SubmitIt('DoIt')">Cancel This Order</button>
	<button class="btn btn-secondary" name="goback" id="goback" 
		onclick="javascript: window.close()" >Close This Window</button>
</div>
<div class="row">
	<div class="col">&nbsp;</div>
</div>
</form>

<script type="text/javascript">
	var err = "<?php echo $err;?>";
	if (err > '') {
		if (document.getElementById('action').value == "return") {
			alert(err);
			window.close();
		}
		var ctl = document.getElementById('comments');
		ctl.innerHTML = err;
		document.getElementById('action').value == "";
	}
	
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
