<?php
include_once("adiInclude.php");
SessionSet(false, "adiHomeOrders");

/*
	THIS PAGE MUST ALWAYS BE OPENED IN A POP-UP WINDOW.
	Displays an abbreviated list of all orders for provided home ID.
	
	2022-03-28
		Created by Bruce.
*/

/*
*/

// load variables

$action = NullPost('action');
$msg = '';
$err = '';

if (isset($_GET['home']))				$home = $_GET['home'];
elseif (isset($_SESSION['sn_home']))	$home = $_SESSION['sn_home'];
else {
	$home = -1;
	$err = 'No home ID was provided.';
}

if (isset($_GET['ord']))				$ord = $_GET['ord'];
elseif (isset($_SESSION['sn_order']))	$ord = $_SESSION['sn_order'];
else 									$ord = -1;

$home_addr = '';

if ($ord > -1) {
	$conn = ConnectDB();
	$sql = 'SELECT home_house, home_street, home_unit, home_city, home_state, home_zip '
		.	'FROM homes WHERE home_id = ' . $home;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Query for home address failed:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n");
	} elseif (mysqli_num_rows($qry) == 0) {
		mysqli_free_result($qry);
		trigger_error("No home data returned. SQL was\r\n  " . $sql);
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		$home_addr = trim($home_house . ' ' . $home_street);
		$home_addr = trim($home_addr . " " . $home_unit);
		$home_addr .= ", " . $home_city . " " . $home_state . " " . $home_zip;
		mysqli_free_result($qry);
	}
	mysqli_close($conn);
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



<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Cache-control" content="no-cache">

<title>Home Orders</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

//-->
</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">
</head>

<body>
<div class="container">
<form name="adiHomeOrders" action="adiHomeOrders.php" method="post">

<?php 
	PageHeader('Other Orders for this Home', "N");
	if ($err > '') {
		trigger_error(str_replace("<br>", "  ", $err));		
		$err = '<br>' . $err . '<br><br>'
			. "If the problem persists, please contact Tech Support.<br><br>"
			. '<a href="javascript: window.close()">Close</a>';
		die($err);
	}
	
	if (strlen($home_addr) > 0) { ?>
		<p><b><?php echo $home_addr;?></b></p><?php
	}
	if (strlen($ord) > 0) { ?>
		<p class="smallnote">* This order</p><?php
	} 
?>

<table class="main" style="width: 99%">
	<tr>
		<th>Order Number</th>
		<th>Date Ordered</th>
		<th>Report Type</th>
		<th>Ordered By</th>
		<th>Status</th>
	</tr>
<?php
	$conn = ConnectDB();
	$sql = 'SELECT ord_id, ord_number, ord_entered_time, ord_status, ord_rqstr_company, '
		.	'ord_rqstr_name, ord_rqstr_rel, prod_display_name '
		.	'FROM orders INNER JOIN products ON ord_prod_id = prod_id '
		.	'WHERE ord_home = ' . $home
		.	' ORDER BY ord_entered_time DESC';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Query for orders for home failed:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n"); ?>
		<tr><td colspan="4" style="text-align:center; color:red; font-weight:bold; padding-top:20px">
			Error retrieving data.
		</td></tr><?php
	} elseif (mysqli_num_rows($qry) == 0) {
		mysqli_free_result($qry); ?>
		<tr><td colspan="4" style="text-align:center; color:red; font-weight:bold; padding-top:20px">
			Error retrieving data.
		</td></tr><?php
	
	} elseif (mysqli_num_rows($qry) == 1) { 
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry); ?>
		<tr><td colspan="4" style="text-align:center; color:red; font-weight:bold; padding-top:20px"><?php
			if ($ord > 0) echo 'Order ' . $ord_number . ' ';
			else echo "The current order ";?>
			is the only one we have on file for this home.
		</td></tr><?php
	
	} else {
		while ($row = mysqli_fetch_assoc($qry)) { 
			extract($row); 
			if ($ord == $ord_id) $c = ' class="smallnote"';
			else $c = ''; ?>
		<tr>
			<td<?php echo $c;?>>
				<?php echo $ord_number;?>
			</td>
			<td<?php echo $c;?>>
				<?php echo date('M j, Y', strtotime($ord_entered_time));?>
			</td>
			<td<?php echo $c;?>><?php 
				if ($prod_display_name == "Community Association Documents") echo "Documents Only";
				else echo $prod_display_name;?>
			</td>
			<td<?php echo $c;?>><?php
				if (strlen($ord_rqstr_company) > 0) echo $ord_rqstr_company;
				elseif (strlen($ord_rqstr_rel) > 0) echo $ord_rqstr_rel;
				else echo $ord_rqstr_name;?>
			</td>
			<td<?php echo $c;?>>
				<?php echo $ord_status;?>
			</td>
		</tr><?php
		} // end of read while ?>
		<tr>
			<td colspan="4" style="padding-top:10px; padding-left:10px; border-style:none"><?php
				echo mysqli_num_rows($qry) . '&nbsp;';?>Total Orders Found
			</td>
		</tr><?php
		mysqli_free_result($qry);
	} // end of good query with records
	
	mysqli_close($conn);
?>

</table>

<p style="text-align: center">
	<input type="button" name="cmdClose" id="cmdClose" value="Close" 
		onclick="JavaScript: window.close()" />
</p>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
