<?php
include_once("adiInclude.php");
SessionSet(false, "adiPayeezyTransactions");

/* 
	This page displays all of the credit card transactions for a given order.
	
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2019-11-14
		Corrected background-color style for chargebacks & voids.
	2018-05-15
		Don't show details for successful Delayed capture or Void.
	2018-05-07
		Cardholder email and phone are now in separate fields, and agent info
		  has been added to pfp_data. Adjust to display accordingly.
		Modified to use new page adiPayeezyDetails to show details.
	2017-12-24
		Make background color gray if transaction was voided.
	2017-08-04
		Added SessionSet. No $sid. No SessionLink. No window.location.
	2017-03-03
		Final revisions and deployment to test system.
	2017-03-01
		Created by Bruce from adiAsmtChange.php.
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))			die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']) || $_SESSION['sn_user_type'] != "System Admin")
	die("Restricted access.");

// Get session vars.
if (isset($_GET['oid']))		$oid = $_GET['oid'];
elseif (isset($_POST['oid']))	$oid = $_POST['oid'];
elseif (isset($_SESSION['sn_order'])) $oid = $_SESSION['sn_order'];
else $oid = -1;

if (!$oid > 0) die ("Invalid order ID.");

$ord_number = '';
$trans_count = 0;
$conn2 = ConnectDB();

// Get the order number
$sql2 = 'SELECT ord_number FROM orders WHERE ord_id = ' . $oid;
$qry2 = mysqli_query($conn2, $sql2);
if (!$qry2) {
	echo "Couldn't get order number:<br><br>" . mysqli_error($conn2);
	mysqli_close($conn2);
	die();
}
$row = mysqli_fetch_row($qry2);
$ord_number = $row[0];
mysqli_free_result($qry2);

//Get the number of transactions for the order.
$sql2 = 'SELECT COUNT(*) FROM pfp_data WHERE pfp_ord = ' . $oid;
$qry2 = mysqli_query($conn2, $sql2);
if (!$qry2) {
	echo "Couldn't get count of transactions:<br><br>" . mysqli_error($conn2);
	mysqli_close($conn2);
	die();
}
$row = mysqli_fetch_row($qry2);
$trans_count = $row[0];
mysqli_free_result($qry2);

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
<meta http-equiv="Cache-control" content="no-cache">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">

<title>Payeezy Transactions</title>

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
<form name="adiPayeezyTransactions" action="adiPayeezyTransactions.php" method="post">

<?php PageHeader('Payeezy Transactions', "N");?>

<a id="top"></a>
<p class="adiblue" style="font-size:120%; font-weight:bold; margin-top:0px">
	<?php echo $ord_number;?>
</p>

<?php 
if ($trans_count == 0) { ?>
	<p style="color:red; font-weight:bold; font-size:120%; text-align:center">
		There are no Payeezy transactions for this order.
	</p><?php

} else { ?>
	<table>
		<tr>
			<td colspan="2" style="text-align:center">
            <input type="text" readOnly 
            	style="background-color:#CCC; border: 1px solid #CCCCCC; height:8px; width:8px"
            	onfocus="javascript: document.getElementById('closebtn').focus()" />
                &nbsp;<span style="font-size: smaller;padding-right:40px">Transaction was later voided.</span>
            <input type="text" readOnly 
            	style="background-color:#FF99FF; border: 1px solid #FF99FF; height:8px; width:8px"
            	onfocus="javascript: document.getElementById('closebtn').focus()" />
                &nbsp;<span style="font-size: smaller">Chargeback</span>
			</td>
		</tr>
		<tr>
			<td style="width:75%; vertical-align:top">
				<table class="main" style="margin-top:0px; margin-left:10px">
					<tr>
						<th>Date/Time</th>
						<th>User</th>
						<th>Trans</th>
						<th style="text-align:right">Amount</th>
						<th>Card</th>
						<th>Last 4</th>
						<th>Result</th>
						<th>Message</th>
						<th>Tag</th>
						<th>Auth Code</th>
					</tr><?php
					
					$conn2 = ConnectDB();
					$sql2 = "SELECT * FROM pfp_data WHERE pfp_ord = " . $oid
						. ' ORDER BY pfp_id DESC';
					$qry2 = mysqli_query($conn2, $sql2);
					if (!$qry2) {
						echo '<tr><td>&nbsp;</td><td colspan="10" style="color:red">'
							. "Error retrieving data:<br>" . mysqli_error($conn2) . '</td></tr>';
						
					} elseif (mysqli_num_rows($qry2) == 0) {
						echo '<tr><td>&nbsp;</td><td colspan="10" style="color:red">'
							. 'No records returned.</td></tr>';
						mysqli_free_result($qry2); 
						
					} else {
						while($row2 = mysqli_fetch_assoc($qry2)) { 
							extract($row2); ?>
					<tr<?php
						if (GoodDate($pfp_cgbk_date)) echo ' style="background-color:#FF99FF"';?>>
						<td><?php echo date('M j, Y H:i', strtotime($pfp_time));?></td>
						<td><?php echo $pfp_user;?></td>
						<td style="text-align:center"><?php echo $pfp_trx;?></td>
						<td style="text-align:right"><?php echo number_format($pfp_amt, 2);?></td>
						<td style="text-align:center"><?php echo $pfp_card;?></td>
						<td><?php if ($pfp_last4 > '') echo "-" . $pfp_last4; else echo '&nbsp;';?></td>
						<td><?php echo $pfp_result;?></td>
						<td><?php echo $pfp_msg;?></td>
						<td><?php echo $pfp_pnref;?></td>
						<td><?php echo $pfp_auth;?></td>
					</tr><?php
							
						} // end of while
						mysqli_free_result($qry2);
					} // end of at least 1 record.
					mysqli_close($conn2); ?>
				</table>
			</td>
		</tr>
	</table>
	<p class="adiblue" style="font-size:80%; margin-left:10px">
		<i><?php 
			if ($trans_count == 0) echo "No transactions found.";
			elseif ($trans_count == 1)	echo "One transaction found.";
			else echo $trans_count . ' transactions found.&nbsp;&nbsp;'
				. 'Most recent transaction is listed first.';?>
		</i>
	</p><?php
} // end of there are records ?>  

<table style="width:99%; border-spacing: 0px; padding: 0px; margin-top:20px">
	<tr>
		<td style="font-size:80%"><a href="#top">top</a></td>
	</tr>
	<tr>
		<td style="text-align:center">
			<input type="button" id="closebtn"value="Close" onclick="javascript: window.close()" />
		</td>
	</tr>
</table>

<script type="text/javascript">
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
