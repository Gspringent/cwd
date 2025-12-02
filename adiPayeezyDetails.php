<?php
include_once("adiInclude.php");
SessionSet(false, "adiPayeezyDetails");

/* 
	This page displays all of the credit card transactions for a given order.
	
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2018-05-10
		Created by Bruce.
		Displays Return, cardholder email & phone, and, if applicable,
		  agent and request info for transaction selected on page
		  adiPayeezyTransactions.
		Uses new structure for pfp_data implemented this week.
*/

if (!isset($_SESSION['sn_user_type']) || $_SESSION['sn_user_type'] != "System Admin")
	die("Restricted access.");

// xid is pfp_id.
if (isset($_GET['xid']))		$xid = $_GET['xid'];
else $xid = -1;

if (!$xid > 0) die ("Invalid pfp_data record ID.");

$conn3 = ConnectDB();

// Get the data
$sql3 = 'SELECT pfp_data.*, ord_number FROM pfp_data '
	.   'LEFT JOIN orders ON pfp_ord = ord_id '
	.	'WHERE pfp_id = ' . $xid;
$qry3 = mysqli_query($conn3, $sql3);
if (!$qry3) {
	echo "Couldn't get transaction details:<br><br>" . mysqli_error($conn3);
	mysqli_close($conn3);
	die();
} else {
	if (mysqli_num_rows($qry3) == 0) {
		mysqli_close($conn3);
		die("No pfp_data record returned for ID " . $xid . ".");
	} else {
		$row3 = mysqli_fetch_assoc($qry3);
		extract($row3);
	}
	mysqli_free_result($qry3);
}
	
mysqli_close($conn3);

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
<meta http-equiv="Cache-control" content="no-cache">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">

<title>Transaction Details</title>

<script src="adiInclude.js"></script>

<script type="text/javascript">

function CancelIt()
{
	window.close();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>

<body>
<div class="container">
<form name="adiPayeezyDetails" action="adiPayeezyDetails.php" method="post">

<?php PageHeader('Transaction Details', "N");?>

<input type="hidden" name="xid"  id="xid"  value="<?php echo $xid;?>" />

<a id="top"></a>

<div style="margin-left:10px">
<table style="margin-top:10px; margin-bottom:15px; font-weight:bold">
	<tr>
		<td style="padding-right:15px">Order #</td>
		<td><?php echo $ord_number;?></td>
	</tr>
	<tr>
		<td style="padding-right:15px">Type:</td>
		<td><?php 
			if ($pfp_trx == "S") echo "Sale";
			elseif ($pfp_trx == "A") echo "Approval";
			elseif ($pfp_trx == "V") echo "Void";
			elseif ($pfp_trx == "D") echo "Delayed Capture";
			else echo '<span style="color:red">Invalid</span>';?></td>
	</tr>
	<tr>
		<td style="padding-right:15px">Rec ID:</td>
		<td><?php echo $pfp_id;?></td>
	</tr>
</table>

<?php
if ($pfp_result != "Ok") { ?>
	<p style="color:red"><b>Unsuccessful</b></p><?php
} elseif (GoodDate($pfp_cgbk_date)) { ?>
	<p style="color:red; font-size:120%; font-weight:bold">Chargeback</p><?php
} ?>

<table class="main"><?php	// 2 columns
	if ($pfp_trx == "S" || $pfp_trx == "A") { ?>
		<tr>
			<th style="width:50%">CVV Code</th>
			<th>AVS Code</th>
		</tr>
		<tr>
			<td style="padding-left:15px"><?php echo $pfp_cvv_code;?></td>
			<td style="padding-left:15px"><?php echo $pfp_avs_code;?></td>
		</tr><?php
	}
	
if ($pfp_result == 'Ok') { ?>	
	<tr>
		<th style="width:50%">Cardholder</th>
		<th>Agent</th>
	</tr>
	<tr>
		<td style="padding-left:15px; vertical-align:top"><?php 
		echo $pfp_return;
		if ($pfp_card_email > '') echo '<br>' 
			. '<a href="mailto: ' . $pfp_card_email . '">' . $pfp_card_email . '</a>';
		if ($pfp_card_phone > '') echo '<br>' . $pfp_card_phone;?>
		</td>
		<td style="padding-left:15px; vertical-align:top"><?php
		if ($pfp_agent_info > '') {
			echo $pfp_agent_info; 
			if ($pfp_agent_email > '') echo '<br>' 
				. '<a href="mailto: ' . $pfp_agent_email . '">' . $pfp_agent_email . '</a>';
			if ($pfp_agent_phone > '') echo '<br>' . $pfp_agent_phone;
		} else {
			echo '(No agent info.)';
		} ?>
		</td>
	</tr>

	<?php if (GoodDate($pfp_cgbk_date)) { ?>
	<tr>
		<th>Chargeback</th>
	</tr>
	<tr>
		<td style="padding-left:15px"><?php
		echo 'Case # ' . $pfp_cgbk_case . '<br>';
		echo 'Date: '  . date('M d, Y', strtotime($pfp_cgbk_date)) . '<br>';
		if (GoodDate($pfp_cgbk_paid)) echo 'Chargeback was repaid.';
		elseif ($pfp_cgbk_work == 'Y') echo 'Customer is working with us to resolve.';
		else echo '<span style="color:red"><b>Chargeback has not been repaid.</b></span>'; ?>
		</td>
	</tr><?php
	} 
} else {
	// not a good transaction ?>
	<tr>
		<th style="width:50%">Request</th>
		<th>Return</th>
	</tr>
	<tr>
		<td style="padding-left:15px; vertical-align:top"><?php echo $pfp_request;?></td>
		<td style="padding-left:15px; vertical-align:top"><?php echo $pfp_return;?></td>
	</tr><?php
} ?>	
</table>

<table style="width:99%; border-spacing: 0px; padding: 0px; margin-top:20px">
	<tr>
		<td style="text-align:center">
			<input type="button" id="closebtn"value="Close" onclick="javascript: window.close()" />
		</td>
	</tr>
</table>
</div>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
