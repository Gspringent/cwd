<?php
include("adiInclude.php");
include("adiIncludeEmails.php");
SessionSet(false, "adiBadEmails");

/*
	THIS PAGE MUST ALWAYS BE OPENED IN A POP-UP WINDOW.

	Displays emails included in an order and allows user to select those that are
	  invalid. When saved, those emails are removed from the order and an email
	  is generated to the Requestor listing the bad emails and advising that the
	  order has been put on Hold.
	Only ADI System Admins can see the link on Order Info or access this page.

	08-08-2024 - Updated ADI email addresses.
*/

// validate session info.
if (!isset($_SESSION['sn_order'])) 		die ("No order ID in session.");
if (!isset($_SESSION['sn_user_type']))	die("No user type in session.");
if ($_SESSION['sn_user_type'] != "System Admin")
	die("Only system admins can access this page.");

// load variables
$ord = $_SESSION['sn_order'];
$emails = array();
$action = NullPost('action');
$conn = ConnectDB();
$msg = '';
$saved = 'Y';
$already_delivered = 'N';

// get the order data
$sql = 'SELECT ord_number, ord_status, ord_payment_method, ord_notes, '
	.	' ord_rqstr_name, ord_rqstr_email, '
	.	' ord_payor_name, ord_payor_email, '
	.	' ord_buyer_name, ord_buyer_email, '
	.	' ord_ship_method, ord_ship_name, ord_ship_email, '
	.	'ord_addl_emails '
	.	'FROM orders WHERE ord_id = ' . $ord;
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("Failed to retrieve order data:\r\n  Err: " . mysqli_error($conn)
		. "\r\n  SQL: " . $sql . "\r\n");
	mysqli_close($conn);
	die("Couldn't fetch order data. No changes made, no email sent. Advise support.");
}
if (mysqli_num_rows($qry) == 0) {
	mysqli_close($conn);
	die("No order with ID of " . $ord . " was found. Advise support.");
}
$row = mysqli_fetch_assoc($qry);
// don't use ReadPrep()
extract($row);
mysqli_free_result($qry);

if ($ord_status == "Delivered" || $ord_status == "Refund Due") {
	$msg = "This order has been delivered, so it cannot be put on Hold.\\n\\n"
		. "The bounced email must be handled manually.";
	$action = 'close';
}

// load array
// Elements 0 - 3 are always there. Any after that are CC's.

if ($ord_payment_method == "Credit Card") $txt = "Cardholder";
elseif ($ord_payment_method == "At Closing") $txt = "Billing";
else $txt = "Payor";

$emails[0] = array($ord_rqstr_email, "Requestor", "N", $ord_rqstr_name);
$emails[1] = array($ord_payor_email, $txt, "N", $ord_payor_name);
$emails[2] = array($ord_buyer_email, "Buyer", "N", $ord_buyer_name);
$emails[3] = array($ord_ship_email, "Shipping", "N", $ord_ship_name);
if ($ord_ship_method != "Email") $emails[3][0] = '';

// requestor matches
	// to payor
if ($emails[1][0] > '' && $emails[1][0] == $emails[0][0]) {
	$emails[0][1] = $emails[0][1] . " & " . $emails[1][1];
	$emails[1][0] = '';
}
	// to buyer
if ($emails[2][0] > '' && $emails[2][0] == $emails[0][0]) {
	$emails[0][1] = $emails[0][1] . " & Buyer";
	$emails[2][0] = '';
}
	// to shipping
if ($emails[3][0] > '' && $emails[3][0] == $emails[0][0]) {
	$emails[0][1] = $emails[0][1] . " & Shipping";
	$emails[3][0] = '';
}

// payor matches
	// to buyer
if ($emails[2][0] > '' && $emails[2][0] == $emails[1][0]) {
	$emails[1][1] = $emails[1][1] . " & Buyer";
	$emails[2][0] = '';
}
	// to shipping
if ($emails[3][0] > '' && $emails[3][0] == $emails[1][0]) {
	$emails[1][1] = $emails[1][1] . " & Shipping";
	$emails[3][0] = '';
}

// buyer matches
	// to shipping
if ($emails[3][0] > '' && $emails[3][0] == $emails[2][0]) {
	$emails[2][1] = $emails[2][1] . " & Shipping";
	$emails[3][0] = '';
}

// Note: Only Buyer can also have a Cc:, but its email may have been added to
//  to requestor or payor and is now blank.
if (strlen($ord_addl_emails) > 0) {
	$ccs = explode(";", $ord_addl_emails);
	foreach ($ccs as $e) {
		$e = trim($e);
		$match = false;
		for($x=0; $x<4; $x++) {
			if ($e == $emails[$x][0]) {
				$match = true;
				break;
			}
		}
		if ($match) $emails[$x][1] .= " & Buyer Cc:";
		else $emails[] = array($e, "Cc:", "N", "");
	}
}

if ($action == 'save') {
	$dropped = '';
	$bads = 0;
	$histnote = '';
	$ccs_only = true;
	$cc_list = '';
	$cc_count = 0;

	// blank the bad email and add to text
	foreach($emails as $idx => $a) {
		if (isset($_POST['ck' . $idx])) {
			// $a is (email, type[Payor, etc.], drop[Y/N], person's name)
			$emails[$idx][2] = 'Y';
			$bads++;

			if (strlen($histnote) > 0) $histnote .= ", ";
			$histnote .= $a[1];

			if (strlen($dropped) > 0) $dropped .= " and ";
			$dropped .= $a[1];
			if (strlen($a[3]) > 0) $dropped .= " (" . $a[3] . ")";
			$dropped .= " " . $a[0];

			if (stripos($a[1], "Requestor") !== false) {
				$ord_rqstr_email = '';
				$ccs_only = false;
			}
			if (stripos($a[1], "Payor") !== false
			 || stripos($a[1], "Cardholder") !== false
			 || stripos($a[1], "Billing") !== false) {
				$ord_payor_email = '';
				$ccs_only = false;
			}
			if (stripos($a[1], "Buyer") !== false) {
				$ord_buyer_email = '';
				$ccs_only = false;
			}
			if (stripos($a[1], "Shipping") !== false) {
				$ord_ship_email = '';
				$ccs_only = false;
			}
			if (stripos($a[1], "Cc:") !== false) {
				$cc_count++;
				$cc_list .= ", " . $a[0];
				$ord_addl_emails = str_ireplace($a[0], '', $ord_addl_emails);
			}
		}
	}

	if ($bads == 0) {
		$msg = "No email addresses were checked as bouncing.";
		$action = '';
	}
} // end of save

if ($err == '' && $action == "save") {
	if ($cc_count > 0) {
		while (strpos($ord_addl_emails, ";;") !== false) {
			$ord_addl_emails = str_replace(";;", ";", $ord_addl_emails);
		}
		$ord_addl_emails = trim($ord_addl_emails,";");
	}
	$cc_list = trim($cc_list, ", ");

	if (strlen($ord_notes) > 0) $ord_notes .= '<br>';
	$ord_notes .= date('m-d-Y', time()) . " - " . $_SESSION['sn_user_name']
		. " dropped bounced email";
	if ($bads > 1) $ord_notes .= "s";
	$ord_notes .= ":";
	for($x=0; $x<4; $x++) {
		$a = $emails[$x];
		if ($a[2] == "Y") $ord_notes .= '<br> - ' . $a[1] . ", " . $a[0];
	}
	if ($cc_count > 0) {
		$ord_notes .= '<br>  Cc: Email';
		if ($cc_count > 1) $ord_notes .= "s";
		$ord_notes .= ", " . $cc_list;
	}

	if ($ord_status == "On Hold") $ord_notes .= '<br> - Order is still on Hold.';
	elseif (!$ccs_only) $ord_notes .= "<br> - Order placed on Hold.";

	// update the orders record.
	$sql = 'UPDATE orders SET';
	if (!$ccs_only) {
		$sql .= ' ord_status = "On Hold", ';
		if ($ord_status != "On Hold") $sql .= ' ord_status_next = "' . $ord_status . '", ';
	}
	$sql .= ' ord_rqstr_email = "' . $ord_rqstr_email . '", '
		. ' ord_payor_email = "' . $ord_payor_email . '", '
		. ' ord_buyer_email = "' . $ord_buyer_email . '", '
		. ' ord_ship_email = "' . $ord_ship_email . '", '
		. ' ord_addl_emails = "' . $ord_addl_emails . '", '
		. ' ord_notes = "' . $ord_notes . '" '
		. 'WHERE ord_id = ' . $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to update order:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n");
		mysqli_close($conn);
		die ("Failed to update order. No email sent.");
	}

	// add the history record.
	if ($ccs_only) {
		$t = "Manual Changes";
	} else {
		$t = "Manual Hold";
	}

	if ($bads == 1) $note = "Bounced " . $histnote . " email.";
	else $note = "Bounced emails to " . $histnote . ".";

	$hist_id = HistoryAdd($ord, $t, $note, $_SESSION['sn_user_name']);
	if ($hist_id == -1) {
		mysqli_close($conn);
		die("Order was updated but system failed to add History record.<br>"
			. "Email was not sent.");
	}

	// send the email
	$addrs = "";
	if (strlen($ord_rqstr_email) > 0) $addrs .= $ord_rqstr_email . ";";
	if (strlen($ord_payor_email) > 0) $addrs .= $ord_payor_email . ";";

// Do not include the Buyer email in the delivery.
//	if (strlen($ord_buyer_email) > 0) $addrs .= ";" . $ord_buyer_email;

	if (strlen($ord_ship_email) > 0)  $addrs .= $ord_ship_email . ";";
	if (strlen($ord_addl_emails) > 0) $addrs .= $ord_addl_emails . ";";

// Remove after we know we're happy with what's going out.
	$addrs .= 'support@resaledocpro.com';
	$addrs = trim($addrs, ";");

	if (strlen($addrs) == 0 || $addrs == 'support@resaledocpro.com') {
		$msg = "Your changes were saved but there were no email addresses remaining to "
			. "use to send the email.\\n\\nYou must phone the requestor to advise them.";
	} else {
		if ($ccs_only) $type = "BadCC";
		else $type = "Hold";

		if ($bads > 1) $enote = "Bounced emails to " . $dropped;
		else $enote = "Bounced email to " . $dropped;

// trigger_error($bads . " " . $type . " " . $enote . "\r\n  " . $addrs . "\r\n");

		$success = SendEmail($type, $hist_id, $enote, $addrs);
		if ($success == "Success!") {
			$msg = "The order was updated and the email sent.";
		} else {
			$msg = "The order was updated but the email failed. The reason given was:\\n  "
				. $success;
		}
	} // end of email addresses remaining

	$action = 'close';
} // end of action = save

mysqli_close($conn);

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

<title>Bad Emails</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var msg = "<?php echo $msg;?>";
if (msg > '') alert(msg);

var actn = "<?php echo $action;?>";
if (actn == "close") {
	window.opener.location.reload(true);
	window.close();
}

function ChangedCk(id)
{
	document.getElementById('cmdSave').disabled = false;
	document.getElementById('cmdClose').value = "Cancel";
	document.getElementById('saved').value = 'N';
}

function Cancelled()
{
	var saved = document.getElementById("saved").value;

	if (saved == 'N') {
		var txt = "Click 'OK' to abort your changes or 'Cancel' to return to the form.";
		if (!(confirm(txt))) {
			return;
		}
	}
	SubmitIt('close');
}

function DoIt()
{
	var txt = "The emails you have flagged will be removed from the order and, if a "
		+ "critical email is being removed, the order will be placed on 'Hold'.\n"
		+ "Others involved in the order will be notified by email. "
		+ "The Buyer will not be copied unless they are also the Requestor, Payor, or a Cc.\n\n"
		+ "Click OK to continue or Cancel to abort.";
	if (confirm(txt)) {
		SubmitIt('save');
	}
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiBadEmails);
	document.adiBadEmails.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>
<body>
<div class="container">
<form name="adiBadEmails" action="adiBadEmails.php" method="post">

<?php PageHeader('Remove Bad Emails', "N");?>

<input type="hidden" name="action" 	id="action" value="<?php echo $action;?>" />
<input type="hidden" name="saved" 	id="saved" 	value="<?php echo $saved;?>" />

<div style="margin-left:10px; margin-right:10px">
<p style="margin-bottom:20px"><b>Order Number:&ensp;<?php echo $ord_number;?></b></p>
<p class="adiblue" style="text-align:center; font-size:130%"><b>Remove Bounced Email Addresses</b></p>
<p class="adiblue" style="text-align:center; margin-bottom:0px">
	<b>Check the email address(es) that bounced, then click 'Save'.</b>
</p>
<p class="adiblue" style="text-align:center; margin-top:10px">
	<b>The checked email(s) will be removed from the order. If a critical email is dropped, the order will be placed on "Hold".</b>
</p>
<p class="adiblue" style="text-align:center; margin-top:10px">
	<b>An email will be sent to all other parties. The Buyer will only be copied if they are also the Requestor, Payor, or a Cc:.</b>
</p>

<table class="main" style="width:auto; margin-left:auto; margin-right:auto">
	<tr>
		<th style="text-align:center">&#10003;</th>
		<th style="padding-left:10px">Email Address</th>
		<th style="padding-left:10px">Relationship(s)</th>
	</tr><?php
foreach($emails as $idx => $a) {
	if (strlen($a[0]) > 0) { ?>
	<tr>
		<td style="text-align:center">
			<input type="checkbox" name="ck<?php echo $idx;?>" id="ck<?php echo $idx;?>"
				onclick="ChangedCk(<?php echo $idx;?>)"
				<?php if ($a[2] == 'Y') echo ' checked';?> />
		</td>
		<td style="padding-left:10px"><?php echo $a[0];?></td>
		<td style="padding-left:10px"><?php echo $a[1];?></td>
	</tr><?php
	}
} ?>
	<tr>
		<td colspan="3" style="padding-top:20px; padding-bottom:20px">
			<table style="width: 100%; border-style: none">
			  <tr>
			    <td style="border-style:none; text-align:center; width:50%">
				    <input type="button" name="cmdSave" id="cmdSave" value="Save"
				    	onclick="DoIt()" />
				</td>
				<td style="border-style:none; text-align:center; width:50%">
			    	<input type="button" name="cmdClose" id="cmdClose" value="Close"
			    		onclick="Cancelled()" />
			    </td>
			  </tr>
			</table>
		</td>
	</tr>
</table>

</div>
<script type="text/javascript">
	if (document.getElementById('saved').value == 'Y')
		document.getElementById('cmdSave').disabled = true;
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
