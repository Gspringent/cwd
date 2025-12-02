<?php
session_start();

include_once("adiInclude.php");
include_once("adiIncludeEmails.php");
include_once("adiIncludeCancelOrder.php");
include_once("adiIncludeInspEmails.php");

if (!isset($_SESSION['sn_active']) || $_SESSION['sn_active'] != "Y") {
	SessionKill();
	header("location: adiSessionExpired.php?caller=adiCancelUnpaidOrders&type=unauthorized");
	exit();
}

/*
	THIS PAGE MUST ALWAYS BE OPENED IN A POP-UP WINDOW.

	Provides 2 options to do bulk cancellation of orders:
		1) Action code "new": Entered more than 10 days ago but never paid.
		2) Action code "delivered": Delivered more than 45 days ago but never paid.

	if $cam > 0, only that CAM will be affected.
	if $cam = 0, CAM must be selected.
	if $cam = -1, ALL cams will be processed.

	Calls regular cancel order function in adiIncludeCancelOrder.

	08-08-2024 - Updated ADI email addresses.
*/

// Test for active session:

// load variables
$action 		= NullPost('action');
$cam_id			= 0;
$cam_alias		= '';
$camname		= '';
$cancelled		= 0;
$cancelledtext	= '';
$cancellist		= array();
$days			= intval(NullPost('days', "45"));
$err 			= '';
$errors			= 0;
$errorstext		= '';
$failed			= 0;
$failedtext		= 0;
$msg 			= '';
$recs			= 0;
$result			= "";
$selectedCAM	= NullPost('selectedCAM', 0);
$ut				= $_SESSION['sn_user_type'];

unset($_SESSION['sn_send_cancel_email']);

if (isset($_POST['cam']))	$cam = $_POST['cam'];
elseif (isset($_SESSION['sn_orders_cam']) && $_SESSION['sn_orders_cam'] > 0)
							$cam = $_SESSION['sn_orders_cam'];
else 						$cam = $_SESSION['sn_user_cam'];

if (!$cam > 0 && $ut == "Client Admin") {
	$txt = "User verification failed. Contact Tech Support.<br><br>"
		. '<a href="javascript: window.close()">Close This Window</a>';
	die($txt);
}
if ($ut != "Client Admin" && $ut != "System Admin") {
	$txt = "You are not authorized to access this page.<br><br>"
		. '<a href="javascript: window.close()">Close This Window</a>';
	die($txt);
}

$conn 	= ConnectDB();

if ($action == "new") {
	$_SESSION['sn_send_cancel_email'] = "Y";
	if ($cam == 0) {
		$msg = "You must select a CAM or 'All'.";
		$action = '';
	} else {
		// cancel unpaid new orders
		$sql = "SELECT ord_id, ord_number FROM orders "
			. "WHERE ord_payment_time IS NULL"
			. " AND ord_payment_received = 'N'"
			. " AND ord_status = 'Payment'"
			. " AND DATE_ADD(ord_entered_time, INTERVAL 10 DAY) < NOW()";
		if ($cam > 0) {
			$sql .= " AND ord_cam = " . $cam;
		}
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$msg = "\\nAn error occurred when getting the list of new orders. Advise "
				. "Tech Support if this continues.\\n";
			$txt = "Query failed when retrieving New orders to be cancelled: "
				. mysqli_error($conn) . "\n SQL: " . $sql;
		} else {
			$recs = mysqli_num_rows($qry);
			if ($recs == 0) {
				$msg .= "\\nThere are no new, unpaid orders that are at least 10 days old.\\n";
			} else {
				while ($row = mysqli_fetch_row($qry)) {
					$cancellist[$row[0]] = $row[1];
				}
			}
			mysqli_free_result($qry);
		}
	} // end of valid CAM
} // end of "new"

if ($action == "delivered") {
	// cancel unpaid delivered orders
	$_SESSION['sn_send_cancel_email'] = "N";
	if ($cam < 1) {
		$msg = "\\nThis action cannot be done for all Clients. "
			. "You must select a specific CAM.\\n";
		$action = '';
	} elseif ($days < 30) {
		$msg = "\\nPlease enter a number of days that is 30 or more.\\n";
		$action = '';
	} else {
		$sql = "SELECT ord_id, ord_number, ord_closing_date, ord_delivered_time "
			. "FROM orders "
			. "WHERE ord_cam = " . $cam
			. " AND ord_payment_method = 'At Closing'"
			. " AND ord_payment_time IS NULL"
			. " AND ord_status = 'Delivered'";
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$msg .= "\\nAn error occurred when getting the list of delivered orders. Advise "
				. "Tech Support if this continues.\\n";
			$txt = "Query failed when retrieving Delivered orders to be cancelled: "
				. mysqli_error($conn) . "\n SQL: " . $sql;
			trigger_error($txt);
		} else {
			$recs = mysqli_num_rows($qry);
			if ($recs == 0) {
				$msg .= "\\nThere are no delivered, unpaid orders that are at least "
					. $days . " days old.\\n";

			} else {
				while ($row = mysqli_fetch_row($qry)) {
					$sql2 = "SELECT MAX(hist_time) FROM orders_history "
						.	"WHERE hist_ord_id = " . $row[0]
						.	" AND hist_time IS NOT NULL"
						.	" AND (hist_action = 'Emailed' OR hist_action = 'Shipped')";
					$qry2 = mysqli_query($conn, $sql2);
					if (!$qry2) {
						// ignore
						$msg .= "\\nThe query for the last delivery date failed for order "
							. $row[0] . ". Please "
							.	"advise Tech Support.\\nThe job was aborted.\\n";
						$txt = "Last delivery query failed - Error: " . mysqli_error($conn)
							. "\n  SQL: " . $sql2;
						trigger_error($txt);
						break;
					} elseif (mysqli_num_rows($qry2) == 0) {
						// delivery date in orders will be used
						mysqli_free_result($qry2);
					} else {
						$row2 = mysqli_fetch_row($qry2);
						$row[3] = $row2[0];
						mysqli_free_result($qry2);
					}
					$dte1 = strtotime($row[2]);
					$dte2 = strtotime($row[3]);
					// use newest date
					if ($dte1 > $dte2) $dte = $dte1;
					else $dte = $dte2;
					$today = time();
					$days_since = intval((time() - $dte) / 60 / 60 / 24);
					if ($days_since > $days) {
						// add to array of orders to be cancelled.
						$cancellist[$row[0]] = $row[1];
					}
				} // end of while
			}
			mysqli_free_result($qry);
			if (count($cancellist) == 0) {
				$msg = "\\nThere are no delivered, unpaid orders that are at least "
					. $days . " days old.\\n";
			}
		} // end of good query tests
	} // end of valid CAM and days
}

if (count($cancellist) > 0) {
	$recs = count($cancellist);
	if ($recs == 1) $msg .= "\\nOne qualifying record was found.\\n";
	else $msg .= "\\n" . number_format($recs,0) . " qualifying records were found.\\n";
	// CancelOrder($id=-1, $reason='', $ckInsp='Y', $ckPrnt='Y', $ckShip='Y', $ckCC='Y')
	// "Y" in ck param indicates to credit for that fee, even if service was completed.
	// Returns 'voided', 'notvoided', 'charge', 'credit', 'partial' or 'success' for completion,
	//	or HTML error message.

	foreach($cancellist as $ord => $num) {
		$success = '';
		if ($action == "new") {
			$success = CancelOrder($ord, "Payment not received within 10 days.");
		} elseif ($action == "delivered") {
			$success = CancelOrder($ord, "Payment never received.");
		} else {
			$msg .= "\\nThe action code '" . $action . "' is invalid. Please advise "
				. "Tech Support.\\n";
			break;
		}
		if ($success == "success") {
			$cancelled++;

		} elseif (strlen($success) > 10) {
			// something failed in when cancelling the order
			$failed++;
			$failedtext .= "<br>" . $num . " - " . $success . "<br>";

		} else {
			/*
				None of the remaining success codes should ever appear for this page.
				They all mean that a charge was already in place for that order, which
				should never be the case.
			*/
			$errors++;
			$errorstext .= '<br>' . $num . ' - Cancellation resulted in return of "'
				. $success . '". This indicates an error because, supposedly, this '
				. "order was never paid.<br>"
				. "This job was cancelled to prevent further errors.  Please contact "
				. "Tech Support with this message so that they can investigate.<br>";
			break;
		}
	} // end of foreach

	if ($cancelled == 0) 		$msg .= "\\nNo " . $action . " orders were cancelled.\\n";
	elseif ($cancelled == 1)	$msg .= "\\nOne " . $action . " order was cancelled.\\n";
	else $msg .= "\\n" . number_format($cancelled, 0) . " " . $action . " orders were cancelled.\\n";
	if ($failed > 0 || $errors > 0) {
		$msg .= "\\nERRORS OCCURRED WHEN CANCELLING ORDERS!\\n\\n"
			. 'Check below for the orders affected.  You should email this '
			. 'information to Tech Support by clicking the link provided.\\n';
	}
} // end of action > '' and count > 0

mysqli_close($conn);
$person = $_SESSION['sn_user_short_name'];
$company = $_SESSION['sn_user_company'];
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

<title>Cancel Unpaid Orders</title>

<script src="adiInclude.js"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var msg  = "<?php echo $msg;?>";

if (msg > '') alert(msg);

if (actn == "close") {
	if (!(window.opener == undefined)) window.opener.SubmitIt('');
	window.close();
}

function ChangedCAM()
{
	var ctl = document.getElementById("cam");
	var cam = ctl.value;

	var camname = '';
	if (cam == -1) {
		camname = '<span style="color:red; font-weight:bold">Processing ALL Clients</span>';
	} else if (cam == 0) {
		camname = '<span style="color:black; font-weight:bold">(No CAM selected.)</span>';
	} else {
		camname = ctl.options[ctl.selectedIndex].text
	}
	document.getElementById('camdisplay').innerHTML = camname;
}

function DoIt()
{
	var cam = document.getElementById('cam').value;
	var day = document.getElementById('days').value;
	var typ = RadioGet(document.adiCancelUnpaidOrders['task']);
	if (!(cam > '') || cam == "--" || cam == "-" || cam == "0") {
		alert("You must select a Client.");
		return;
	}
	if (!(typ > '')) {
		alert("Please select an update type.");
		return;
	}
	if (typ == "new") {
		SubmitIt('new');

	} else if (typ == "delivered") {
		if (!(day > '')) {
			alert("Please enter a number of days to use.");
			return;
		}
		day = Number(day);
		cam = Number(cam);
		if (cam < 1) {
			alert("That action cannot be performed for all clients. Please select "
				+ "a specific one.");
			return;
		}
		if (day < 30) {
			alert("For your protection, the number of days must be 30 or more.");
			return;
		}
		SubmitIt('delivered');
		return;

	} else {
		alert("The type is invalid. Please advise Tech Support.");
	}
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiCancelUnpaidOrders);
	document.adiCancelUnpaidOrders.submit();
}

function TaskSet()
{
	RadioSet(document.adiCancelUnpaidOrders['task'],'delivered');
	return true;
}

//-->
</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
</style>

</head>
<body>
<div class="container">
<form name="adiCancelUnpaidOrders" action="adiCancelUnpaidOrders.php" method="post">

<?php
	PageHeader('Cancel Unpaid Orders', "N");
	if ($err > '') {
		trigger_error(str_replace("<br>", "  ", $err));
		$err = '<br>' . $err . '<br><br>'
			. "If the problem persists, please contact Tech Support.<br><br>"
			. '<a href="javascript: window.close()">Close</a>';
		die($err);
	}
?>

<input type="hidden" name="action" 	id="action" value="<?php echo $action;?>" />

<div style="margin-left:10px; margin-right:10px; margin-top:10px; margin-bottom:15px">
	<table style="width:100%">
		<tr id="camrow">
			<td id="camdisplay" class="bigblue">
				&nbsp;
			</td>
			<td style="text-align:right">
				<a href="javascript: SubmitIt('close')">Close This Window</a><br>
			</td>
		</tr>
		<tr>
			<td colspan="2" id="camselect" style="display:none; padding-top:10px">
				<select name="cam" id="cam" onchange="ChangedCAM()">
					<option value="0"<?php if ($cam == 0) echo ' selected';?>>(Select)</option>
					<option value="-">-</option>
					<option value="-1"<?php if ($cam == -1) echo ' selected';?>>All Clients</option>
					<option value="--">--</option>
					<?php $camSQL = 'SELECT cam_id, cam_alias FROM cam WHERE cam_active = "Y"'
							. ' ORDER BY cam_alias';
					OptionsFromQuery ($camSQL, 0, 1, $cam); ?>
				</select>
			</td>
		</tr>
	</table>

	<table style="margin-top:20px">
		<tr>
			<td colspan="2" class="medblue">
				Types of Orders That Can Be Cancelled
			</td>
		</tr>
		<tr>
			<td colspan="2">
				<ul>
					<li>
						<b>New Orders</b>
						<ul style="padding-left:15px">
							<li>Cancels all orders entered more than 10 calendar days ago<br>
							that remain unpaid.</li>
							<li>No-charge and payment at closing orders are not affected.</li>
							<li>An email will be sent to the customer advising them.</li>
						</ul>
					</li>
					<li style="padding-top:10px">
						<b>Delivered Orders</b>
						<ul style="padding-left:15px">
							<li>Cancels all payment-at-closing orders which were delivered<br>
							more than the days specified ago but have not been paid.</li>
							<li>The date used will be calculated on the Closing Date or the<br>
							Last Delivery Date, whichever is most recent.</li>
							<li>No email will be sent to the customer.</li>
						</ul>
					</li>
				</ul>
			</td>
		</tr>
		<tr>
			<td colspan="2" class="medblue" style="padding-top:15px; padding-bottom:10px">
				What orders do you want to cancel?
			</td>
		</tr>
		<tr>
			<td style="padding-left:10px; padding-right:2px">
				<input type="radio" name="task" id="task" value="new" />
			</td>
			<td>New Orders Not Paid Within 10 Days</td>
		</tr>
		<tr>
			<td style="padding-left:10px; padding-right:2px">
				<input type="radio" name="task" id="task" value="delivered" />
			</td>
			<td>
				Delivered Orders Not Paid Within <input type="text" name="days" id="days"
				onfocus="javascript: TaskSet()"
				style="width:25px; text-align:center" value="<?php echo $days;?>" /> Days
			</td>
		</tr>
		<tr>
			<td colspan="2" style="text-align:center; padding-top:20px">
				<input type="button" name="btn" id="btn"
				value="Cancel Selected Orders" onclick="javascript:DoIt()" />
			</td>
		</tr>
	</table>

<?php
	if ($errors > 0 || $failed > 0) {
		$runtime = 'Run Time: ' . date('Y-m-d H:i:s', time()); ?>
		<p class="warning">
			There were errors when processing your request.<br>
			<i>Click the link below immediately to email this info to Tech Support.</i>
		</p>
		<p style="margin-left:10px"><?php echo $runtime;?></p><?php

		if ($failed > 0) {
			$txt = "|Failed Cancellations:" . $failedtext . "<br>"; ?>
			<p style="margin-left:10px"><b>These cancellations failed:</b><?php
				echo $failedtext;?>
			</p><?php
		}
		if ($errors > 0) {
			$txt .= "|Hard Errors:" . $errorstext . "<br>"?>
			<p style="margin-left:10px"><b>These cancellations had "hard" errors:</b><?php
				echo $errorstext;?>
			</p><?php
		}
		$txt = str_replace("|", "%0D%0A", $txt);
		$txt = str_replace("<br>", "%0D%0A  ", $txt);
		$txt = "Tech Support:<br><br>I encountered the following errors when cancelling orders:"
			. "<br><br>" . $runtime . "<br>" . $txt
			. '<br>Thanks,<br>' . $person . '<br>' . $company;
		$txt = str_replace("<br>", "%0D%0A", $txt);
		$txt = str_replace(" ", "%20", $txt); ?>
		<p style="margin-left:10px">
		<a href="mailto: support@resaledocpro.com?subject=Error%20Cancelling%20Orders&body=<?php echo $txt;?>">Email Tech Support</a>
		</p><?php
	} ?>

</div>
<script type="text/javascript">

var ut = "<?php echo $ut;?>";
if (ut == "System Admin") document.getElementById('camselect').style.display="";

ChangedCAM();

document.getElementById('action').value = '';

</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
