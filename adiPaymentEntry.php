<?php
include_once("adiInclude.php");
include_once("adiIncludePayments.php");
include_once("adiIncludeEmails.php");		// not in adiIncludePayments
SessionSet(false, "adiPaymentEntry");

/*
	This page allows entry of a payment for a specific order, which must be in session varible.
	If Credit Card is selected as payment type, it redirects to PaymentTerms.
	
	2025-04-25 - Removed logic that allowed paying for original & update at the same time.
	2025-04-25 - Hid link to manually enter card info. This logic should be reivewed
				before activating.
	2024-08-11 - Removed references to ADI.

*/

// Test for active session:
if (!isset($_SESSION['sn_active']))			die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))		die("Post Payment: Restricted access.");
if (!isset($_SESSION['sn_order']))			die("Post Payment: Order ID missing from session.");

// Get session vars.
$ut 		= $_SESSION['sn_user_type'];
$un			= $_SESSION['sn_user_id'];
$ord		= $_SESSION['sn_order'];
$err 		= '';
$msg 		= '';
$lnk		= '';
$pmtType 	= 'Check';
$pmtAmt		= 0;
$action 	= '';
$takeCash	= 'N';
$takeChecks	= 'N';
$takeMO		= 'N';

$action 	= NullPost('action', '');
$ckNum  	= NullPost('ckNum', '');
$pmtAmt 	= NumberFromText(NullPost('pmtAmt', 0), 'Y');
$ord_payor_name 	= NullPost('ord_payor_name');
$ord_payor_company 	= NullPost('ord_payor_company');
$ord_payor_phone	= NullPost('ord_payor_phone');
$ord_payor_email	= NullPost('ord_payor_email');
$ckAdminFee = CheckBoxPost('ckAdminFee');

$etxt = '';

// These are used to manually enter credit card payments.
// That function is disabled as of 7-1-2025
$pnfref = strtoupper(NullPost('pnfref'));
$authid = strtoupper(NullPost('authid'));
$last4 = NullPost('last4');
$pmttime = NullPost('pmttime');
$transtype = NullPost('transtype');
$mancardtype = NullPost('mancardtype');

// Don't add this page to navigation

$conn = ConnectDB();

// Get the order data.
// Note that it could be an original order or an update.
$sql2 = "SELECT orders.*, cam.cam_name, ca1.ca_name, "
	  . "products.*, addendums.adden_name, lender_forms.*, lender_uploads.* "
	  . "FROM orders "
	  . "INNER JOIN cam ON orders.ord_cam = cam.cam_id "
	  . "INNER JOIN ca1 ON orders.ord_ca = ca1.ca_id "
	  . "INNER JOIN products ON orders.ord_prod_id = products.prod_id "
	  . "LEFT JOIN addendums ON ord_adden_id = addendums.adden_id "
	  . "LEFT JOIN lender_forms ON ord_lender_id = lender_forms.lender_id "
	  . "LEFT JOIN lender_uploads ON orders.ord_id = lender_uploads.uploads_ord "
	  . "WHERE ord_id = " . $ord;
$qry2 = mysqli_query($conn, $sql2);
if (!$qry2) {
	trigger_error("Unable to retrieve order data:\r\n  Err: " . mysqli_error($conn)
		. "\r\n  SQL: " . $sql2 . "\r\n");
	$err = "Unable to retrieve order data.  You can return to the order by finding it in your orders list.  If the "
		 . "problem persists, contact Tech Support.";
		 
} elseif (mysqli_num_rows($qry2) == 0) {
	trigger_error("No order data returned for order " . $ord);
	$err = "No order data returned for order " . $ord 
		. ". If problem persists, please contact Tech Support.";
	mysqli_free_result($qry2);
	
} else {
	$row2 = mysqli_fetch_assoc($qry2);
	$row2 = ReadPrep($row2);
	extract($row2);
	mysqli_free_result($qry2);
	
	// This is to prevent entered info from being overwritten.
	if (NullPost('ord_payor_name') > '') $ord_payor_name = NullPost('ord_payor_name');
	if (NullPost('ord_payor_company') > '') $ord_payor_company = NullPost('ord_payor_company');
	if (NullPost('ord_payor_phone') > '') $ord_payor_phone = NullPost('ord_payor_phone');
	if (NullPost('ord_payor_email') > '') $ord_payor_email = NullPost('ord_payor_email');
	
	// Save payment methods
	if(strpos($prod_FPO_pmt_methods, "Cash") !== false) $takeCash = "Y";
	if(strpos($prod_FPO_pmt_methods, "Check") !== false) $takeChecks = "Y";
	if(strpos($prod_FPO_pmt_methods, "Money Order") !== false) $takeMO = "Y";
	
	// Test for cancelled order & no payment necessary
	if ($ord_status == "Cancelled") {
		$msg = "This order was Cancelled so payment cannot be accepted.";
		$action = "cancel";
	} elseif ($ord_update_by > '' && $ord_payment_method == "At Closing" 
			&& $ord_fee_balance_due == 0 && $ord_fee_credits == $ord_fee_total * -1) {
		$msg = "The payment for this order is collected by its update, "
			. $ord_update_by . ". Apply the payment to that order.";
		$action = "cancel";
	} elseif ($ord_payment_method == "(No Charge)") {
		$msg = "This is a no-charge order. Payment is not necessary.";
		$action = "cancel";
	} elseif ($ord_fee_balance_due == 0) {
		$msg = "This order is already flagged as being paid.";
		$action = "cancel";
	}
}

$etxt .= '<br>after read: ' . $ord_payor_email;	

if ($err == '') {
	// Format product name for display.
	$report_name = BuildProductName($prod_display_name, $adden_name, $lender_name, $uploads_bank, $ord_update_for);

	if (isset($_POST['action'])) {
		if (OnlinePayment($ord_payment_method)) 		$tmpmeth = "Online";
		elseif ($ord_payment_method == "At Closing")	$tmpmeth = "Check";
		else $tmpmeth = $ord_payment_method;
		$pmtType = NullPost('pmtType', $tmpmeth);
		
	} else {	
		// load data from what was read.
		if (OnlinePayment($ord_payment_method)) 		$pmtType = "Online";
		elseif ($ord_payment_method == "At Closing")	$pmtType = "Check";
		else $pmtType = $ord_payment_method;
		
		$pmtAmt = $ord_fee_balance_due;
		
		if (!$ord_payor_name > '') {
			$ord_payor_name 	= $ord_rqstr_name;
			$ord_payor_company 	= $ord_rqstr_company;
			$ord_payor_email 	= $ord_rqstr_email;
			$ord_payor_phone 	= $ord_rqstr_phone;
		}		
	} // end of new load or reload
} // end of no errors

$etxt .= '<br>after blank test: ' . $ord_payor_email;	


/*
// Manual card entry is disabled. We'll do it later.
if ($err == '' && $msg == '' && $action == "manualcard") {
	if (strlen($pmttime) > 16) $pmttime = date('Y-m-d H:i:s', strtotime($pmttime));
	else $pmttime = '';
	
	if ($pmtAmt <= 0)				$msg .= " - The payment amount must be greater than zero.\\n";
	if (!$ord_payor_name > '') 		$msg .= " - You must provide the payor's name.\\n";
	if (strlen($pnfref) == 0)		$msg .= " - You must provide the reference number.\\n";
 	if (strlen($authid)	== 0)		$msg .= " - You must provide the auth id.\\n";
 	if (strlen($last4) != 4 || !is_numeric($last4))		
 		$msg .= " - Enter the last 4 digits of the card number.\\n";
 	if (!GoodDate($pmttime))		$msg .= " - The payment date/time is invalid.\\n";
	
	if ($msg > '') {
		$msg = "Please make the following corrections and try again.\\n"
				. "Get the information from Authorize.net:\\n" . $msg;
		$action = '';
		
	} else {
		// update order record
		$sql2 = "UPDATE orders SET " 
			  . 'ord_payor_name = "' 	. $ord_payor_name . '", '
			  . 'ord_payor_company = "' . $ord_payor_company . '", '
			  . 'ord_payor_phone = "' 	. $ord_payor_phone . '", '
			  . 'ord_payor_email = "' 	. $ord_payor_email . '", '
			  . 'ord_payment_method = "Credit Card", '
			  . 'ord_payment_received = "N" '
			  . 'WHERE ord_id = ' 		. $orig_ID;
			  
		$qry2 = mysqli_query($conn, $sql2);
		if (!$qry2) {
			$err = "We were unable to update the payor info in the order. The payment was not posted.";
			trigger_error("Could not update payor info for manual card entry:\\n  Err:"
				. mysqli_error($conn) . "\r\n  SQL: " . $sql2 . "\r\n");
		} else {
			// Insert pfp_data record
			
			if (GoodDate($ord_delivered_time)) $xt = "D";
			else $xt = "A";
			$cardholder = $ord_payor_name . '<br>(Manual entry.)<br><br>';
			$sql2 = "INSERT INTO pfp_data ( pfp_time, pfp_user, pfp_ord, pfp_trx, pfp_amt, pfp_card,"
				. " pfp_last4, pfp_result, pfp_pnref, pfp_auth, pfp_msg, pfp_return, pfp_card_email,"
				. " pfp_card_phone ) "
				.	"VALUES ( '" . $pmttime . "', "
				.	'"' . $_SESSION['sn_user_name'] . '", '
				.	'"' . $ord_id . '", '
				.	'"' . $xt . '", '
				.	'"' . $ord_fee_balance_due . '", '
				.	'"' . $mancardtype . '", '
				.	'"' . $last4 . '", '
				.	'"00", '
				.	'"' . $pnfref . '", '
				.	'"' . $authid . '", '
				.	'"Approved", '
				.	'"' . $cardholder . '", '
				.	'"' . $ord_payor_email . '", '
				.	'"' . $ord_payor_phone . '" )';
			
			$qry2 = mysqli_query($conn, $sql2);
			if (!$qry2) {
				$err = "We were unable to add the pfp_data record. The payment was not posted.";
				trigger_error("Could not add pfp_data for manual card entry:\\n  Err:"
					. mysqli_error($conn) . "\r\n  SQL: " . $sql2 . "\r\n");
			} else {

				if (GoodDate($ord_delivered_time)) $xt = "Charge";
				else $xt = "Hold";
				$rtn = PostPayment($ord_id, "Credit Card", $ord_fee_balance_due, 'Old', 
					$pnfref, $xt, $authid, $last4, $pmttime, false);
				if ($rtn != 'success') {
					$err = "<span class='warning'>PostPayment failed!</span><br>It returned " . $rtn
						. '<br><br>There is a pfp_data record that should be deleted.';
					$action = '';
				} else {
					$msg = "The card entry was successful.";
					$action = 'cancel';
				}
			}
		}
	}
}
*/

if ($err == '' && $msg == '' && $action == "continue") {
	$action = '';
	
$etxt .= '<br>before error test: ' . $ord_payor_email;
	
	// Validate input.  Note that JavaScript does the amount allocation validations.
	
	if ($pmtAmt <= 0)				$msg .= " - The payment amount must be greater than zero.\\n";
	if (!$pmtType > '')		 		$msg .= " - Please select a payment type.\\n";
	if (!$ckNum > '')				$msg .= " - Please enter a check/money order number.\\n";
	if (!$ord_payor_name > '') 		$msg .= " - You must provide the payor's name.\\n";
	if (!$ord_payor_email > '') 	$msg .= " - You must provide the payor's email.\\n";
	
	if ($msg > '') {
		$msg = "Please make the following corrections and try again:\\n" . $msg;
		
	} else {
		// NOTE: function PostPayment(), below, makes all other updates to orders and history.
		if ($pmtAmt > 0) {
			$sql2 = "UPDATE orders SET " 
				  . 'ord_payor_name = "' 	. $ord_payor_name . '", '
				  . 'ord_payor_company = "' . $ord_payor_company . '", '
				  . 'ord_payor_phone = "' 	. $ord_payor_phone . '", '
				  . 'ord_payor_email = "' 	. $ord_payor_email . '" '
				  . 'WHERE ord_id = ' 		. $ord_id;
//die($sql2);				  
			$qry2 = mysqli_query($conn, $sql2);
			if (!$qry2) {
				trigger_error("Failed to update payor info:\r\n  Err: " . mysqli_error($conn)
					. "\r\n  SQL: " . $sql2 . "\r\n");
				$msg = "We were unable to update the payor info in the order. Your "
					. "payment was not posted.\\n"
					. "Please contact Tech Support.";
				$action = "cancel";
			} else {
				// post the payment.
/*				
function PostPayment($pmtOrd=0, $pmtType="Credit Card", $pmtAmt=0, $pmtNew='Old', 
			$pmtNum='', $pmtHold='Charge', $pmtAuth='', $pmtLast4='', $pmtTime='',
			$autodeliver=false)
This function updates the orders record with new $ amounts and ord_status, then sends pmt email.			
*/				
				$txt = PostPayment($ord_id, $pmtType, $pmtAmt, "Old", $ckNum);
				
				if ($txt == "success" || $txt == "bademail") {
					
					$msg = "Payment of $" . number_format($pmtAmt, 2) 
								. " was successfully applied to the order.\\n";
					if ($txt == 'success') $msg .= "The customer was notified by email.\\n";
					else $msg .= "No email was sent.\\n";
					$action = "setstatus";
					if ($ckAdminFee == "Y") {
						$sql2 = "UPDATE orders SET ord_admin_xfer_flag = 'Y', "
							.	"ord_admin_xfer_date = DATE(NOW()) "
							.	"WHERE ord_id = " . $ord_id
							.	" AND ord_admin_xfer_flag = 'P'";
						$qry2 = mysqli_query($conn, $sql2);
						if (!$qry2) {
							$msg .= "\\nWe could not flag the Admin Fee as paid.\\n";
							trigger_error("PaymentEntry: Failed when updating Admin Fee flag:\r\n"
								. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql2 . "\r\n" );
						} else {
							if (mysqli_affected_rows($conn) == 1) {
								$msg .= "\\nThe Admin Fee for this order was flagged as paid.\\n";
								$histID = HistoryAdd($ord_id, "Sale Closed", "Admin Fee received.");
							} else {
								$msg .= "\\nThe Admin Fee flag was either already set or "
									. "does not apply to this order.\\n";
							}
							
							// If update, flag original order as having the admin fee paid
							//	by this order.
							if ($ord_update_for > '') {
								$sql2 = "UPDATE orders SET ord_admin_xfer_flag = 'X' "
									.	"WHERE ord_number = '" . $ord_update_for . "'"
									.	" AND ord_admin_xfer_flag = 'P'";
								$qry2 = mysqli_query($conn, $sql2);
								if (!$qry2) {
									// silent to user
									trigger_error("PaymentEntry: Update of admin xfer flag for "
										. "original order failed:\r\n" . mysqli_error($conn) );
								} else {
									$msg .= "\\nThe admin fee flag for the original order was updated.";
								}
							}
						} // end of good admin fee update
					} // end of admin fee included
				} else {
					// post of payment to current order failed.
					$msg = "There was a problem posting the payment to the order. "
						. "The message returned was:\\n   "
						 . "'" . $txt . "'.\\nNo email was sent.";
					$action = 'cancel';
				}
			} // end of good update query.
		} // end of pmtAmt > 0
	} // end of good validate input	
} // end of action = continue.

if ($action == "setstatus") {
	if (!StatusSet($ord_id, "Payment Entry", true)) {
		$msg .= "\\n\\nWe were unable to set the order's new status. Please set it manually "
			. "by clicking the Change Status link.";
	}
	$action = "cancel";
}

if ($action == "cancel") {
	$lnk = PageGet();		// Last one in stack. Should be either OrdersList or OrderInfo.
	$action = "goto";
}

//echo $etxt;

$camname = HTMLPrep($cam_name);
$assnname = HTMLPrep($ca_name);

mysqli_close($conn);

session_write_close();

if ($action == "creditcard") {
	setcookie('cc_test', 'terms', time()+3600, "/");
	$lnk = "adiPaymentTerms.php?new=N";
	$action = "goto";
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

<title>Enter Payment</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var msg = "<?php echo $msg;?>";

if (msg > '') {
	alert(msg);
}

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function CancelIt()
{
	SubmitIt('cancel');
}


function ChangedType()
{
	var txt = "Check #:";
	var un = <?php echo $un;?>;
	var sroot = "<?php echo $siteroot;?>";
	var typ = RadioGet(document.adiPaymentEntry['pmtType']);
	
	if (typ == "Online") {
			SubmitIt('creditcard');
	} else {
		if (typ == "Cash") 			txt = "Receipt #:";
		if (typ == "Money Order")	txt = "M.O. #:";
	}
	document.getElementById('pmtText').value = txt;
}

function EnterCardInfo()
{
	document.getElementById('manuallink').style.display = "none";
	document.getElementById('manualcard').style.display = "";
	document.getElementById('manualbtn').focus();
	document.getElementById('transtype').focus();
	alert("Only use this function when a card transaction\n"
		+ "was successful but the order and pfp data were\n"
		+ "not updated. Verify by looking at the tables.");
}

function PostPmt()
{
	document.getElementById('pmtType').focus();
	document.getElementById('cmdPost').disabled = true;
	document.getElementById('cmdCancel').disabled = true;
	document.getElementById('processingMsgRow').style.display = "";
	SubmitIt('continue')
}

function SubmitIt(actn) 
{
	if (actn == undefined) actn = '';
	document.getElementById("action").value = actn;
	EnableAllControls(document.adiPaymentEntry);
	document.adiPaymentEntry.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
</style>

</head>

<body>
<div class="container">

<form name="adiPaymentEntry" action="adiPaymentEntry.php" method="post">

<?php 
PageHeader('Enter Payment', "N");
if ($err > '') { 
	$err = '<br>' . $err . '<br><br>'
		. '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
	die($err);
} ?>

<input type="hidden" name="action" 		id="action"		value="<?php echo $action;?>" />

<input type="hidden" name="takeCash"	id="takeCash"	value=<?php echo $takeCash;?> />
<input type="hidden" name="takeChecks"	id="takeChecks"	value=<?php echo $takeChecks;?> />
<input type="hidden" name="takeMO"		id="takeMO"		value=<?php echo $takeMO;?> />

<table style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
    <tr><td colspan="2" style="height: 10px"></td></tr>
	<tr>
		<td style="width:50%">
			<table>
				<tr>
					<td>&nbsp;</td>
					<td>Order Number:</td>
					<td><b><?php echo $ord_number;?></b></td>
				</tr>
				<tr>
					<td>&nbsp;</td>
					<td>Association Name:</td>
					<td><b><?php echo $ca_name;?></b></td>
				</tr>
				<tr>
					<td style="width: 10px">&nbsp;</td>
					<td style="width: 150px">Managed By:</td>
					<td><b><?php echo $cam_name;?></b></td>
				</tr>
				<tr>
					<td>&nbsp;</td>
					<td>Report Type:</td>
					<td><b><?php echo $report_name;?></b></td>
				</tr>
				<tr><td colspan="3" style="height: 20px"></td></tr>
			</table>
		</td>
	</tr>
</table>

<p id="updateMsg" style="margin-left:10px; margin-bottom:10px; line-spacing:1.0; color:red"><b><?php
if($ord_update_by > "") {
	echo "This is an original order updated by order " . $ord_update_by . '.';
} elseif ($ord_update_for > '') {
	echo "This order is an update of " . $ord_update_for . '.';
} ?>
</p>
	

<p style="margin-left:10px; margin-top:0px; margin-bottom:0px; font-size:smaller">
	<b><i>Credit cards can be accepted for any payment type by selecting "Credit Card" below.</i></b>
</p>
<p style="margin-left:10px; margin-top:4px; margin-bottom:15px; font-size:smaller">
	<b><i>To change Credit Card to some other payment method, use Change Options to select
	<br>the correct type, then return here and enter the payment. Note that you may also
	<br>have to enter an adjustment for the payment method fee.</i></b>
</p>
 		
<table style="margin-left:10px; border-spacing:5px; padding:0px">
	<tr>
		<td colspan="4"><b>Payment Info:</b></td>
	</tr>
	<tr>
		<td style="width: 5px">&nbsp;</td>
		<td>Type:</td>
		<td>
		<span id="ckPmt">
			<input type="radio" name="pmtType" id="pmtType" value="Check" tabindex="1"
				onclick="ChangedType()"<?php if ($pmtType == "Check") echo ' checked';?> />
				&ensp;Check&emsp;
		</span>
		<span id="moPmt">
			<input type="radio" name="pmtType" id="pmtType" value="Money Order" tabindex="2"
				onclick="ChangedType()"<?php if ($pmtType == "Money Order") echo ' checked';?> />
				&ensp;Money Order&emsp;
		</span>
		<span id="cashPmt">
			<input type="radio" name="pmtType" id="pmtType" value="Cash" tabindex="3"
				onclick="ChangedType()"<?php if ($pmtType == "Cash") echo ' checked';?> />
				&ensp;Cash&emsp;
		</span>
		<span id="ccPmt">
			<input type="radio" name="pmtType" id="pmtType" value="Online" tabindex="4"
				onclick="ChangedType()"<?php if ($pmtType == "Online") echo ' checked';?> />
				&ensp;Credit Card
		</span>
		</td>
	</tr>
	<tr id="num">
		<td>&nbsp;</td>
		<td>
			<input type="text" name="pmtText" id="pmtText" size="8"
				onfocus="document.getElementById('ckNum').focus()"
				style="border:none;  font-weight:bold"/>
		</td>
		<td colspan="2">
			<input type="text" name="ckNum" id="ckNum" size="6" tabindex="6" />
		</td>
	</tr>
	<tr>
		<td>&nbsp;</td>
		<td>Amount:</td>
		<td colspan="2">
			<input type="text" name="pmtAmt" id="pmtAmt" size="6" style="text-align:right" 
			tabindex="5" onchange="javascript: ChangedAmt('pmtAmt');" 
			value="<?php echo number_format($pmtAmt, 2);?>" />
		</td>
	</tr>
	<tr id="adminFeeRow">
		<td>&nbsp;</td>
		<td colspan="3" style="padding-top:10px; text-align:center">
			<input type="checkbox" name="ckAdminFee" id="ckAdminFee"<?php
				if ($ckAdminFee == "Y") echo ' checked';?> />&nbsp;
				Flag Admin Fee as received. 
		</td>
	</tr>

	<tr>
		<td colspan="4" style="padding-top:10px"><b>Received From:</b></td>
	</tr>
	<tr>
	  <td>&nbsp;</td>
		<td>Name:</td>
		<td colspan="2">
			<input type="text" name="ord_payor_name" id="ord_payor_name" tabindex="9" size="30"
				value="<?php echo $ord_payor_name;?>" />
		</td>
	</tr>
	<tr>
	  <td>&nbsp;</td>
		<td>Company:&emsp;</td>
		<td colspan="2">
			<input type="text" name="ord_payor_company" id="ord_payor_company" tabindex="10" size="30"
				value="<?php echo $ord_payor_company;?>" />
		</td>
	</tr>
	<tr>
	  <td>&nbsp;</td>
		<td>Phone:</td>
		<td colspan="2">
			<input type="text" name="ord_payor_phone" id="ord_payor_phone" tabindex="11" 
				value="<?php echo $ord_payor_phone;?>" />
		</td>
	</tr>
	<tr>
	  <td>&nbsp;</td>
		<td>Email:</td>
		<td colspan="2" style="padding-bottom:20px">
			<input type="text" name="ord_payor_email" id="ord_payor_email" size="25" tabindex="12" 
				value="<?php echo $ord_payor_email;?>" />
		</td>
	</tr>

    <tr>
		<td>&nbsp;</td>
        <td style="padding-top:10px; text-align:center; padding-bottom:20px">
            <input type="button" id="cmdPost" tabindex="13" onclick="javascript: PostPmt()" 
                value="Post" />
        </td>
        <td colspan="2" style="padding-top:10px; text-align:center; padding-bottom:20px">
            <input type="button" id="cmdCancel" tabindex="14" onclick="javascript: CancelIt()" value="Cancel" />
        </td>
    </tr>
</table>	

<table>
    <tr id="processingMsgRow">
    	<td colspan="4" style="text-align: center"><span style="color: #CC0000">
        	<b>Processing payment...&ensp;Please wait.</b></span>
        </td>
    </tr>    
</table> 

<?php if ($_SESSION['sn_user_type'] == "System Admin") { ?>
	<p style="display:none; margin-top:10px; margin-left:10px; margin-bottom:10px">
		<a id="manuallink" href="javascript: EnterCardInfo()">Manual Card Entry</a>
	</p>
	<table id="manualcard" style="display:none">
		<tr>
			<td colspan="2" style="padding-top:10px; padding-bottom:5px">
				<b>Manual Credit Card Entry</b><br>
				<span style="padding-left:10px">(Get this info from Authorize.net.)</span>
			</td>
		</tr>
		<tr>
			<td style="padding-left:10px; padding-right:10px">Trans Type:</td>
			<td>
				<input type="radio" name="transtype" id="transtype" value="A" />
					Pre-Authorization&emsp;
				<input type="radio" name="transtype" id="transtype" value="A" />
					Capture
			</td>
		</tr>
		<tr>
			<td style="padding-left:10px; padding-right:10px">Card Type:</td>
			<td>
				<input type="radio" name="mancardtype" id="mancardtype" value="M" />
				MasterCard&emsp;
				<input type="radio" name="mancardtype" id="mancardtype" value="V" />
				Visa&emsp;
				<input type="radio" name="mancardtype" id="mancardtype" value="D" />
				Discover&emsp;
				<input type="radio" name="mancardtype" id="mancardtype" value="A" />
				AmEx
			</td>
		</tr>
		<tr>
			<td style="padding-left:10px; padding-right:10px">Conf #:</td>
			<td><input type="text" name="pnfref" id="pnfref" value="" /></td>
		</tr>
		<tr>
			<td style="padding-left:10px; padding-right:10px">Auth ID:</td>
			<td><input type="text" name="authid" id="authid" value="" /></td>
		</tr>
		<tr>
			<td style="padding-left:10px; padding-right:10px">Last 4:</td>
			<td><input type="text" name="last4" id="last4" value="" /></td>
		</tr>
		<tr>
			<td style="padding-left:10px; padding-right:10px">Date/Time:</td>
			<td><input type="text" name="pmttime" id="pmttime" value="" />
			</td>
		</tr>
		<tr>
			<td>&nbsp;</td>
			<td style="text-align:center; margin-top:0px">
				<span class="smallnote">mm/dd/yyyy hh:mm:ss - Be sure to use Pacific time.</span>
			</td>
		</tr>
		<tr>
			<td colspan="2" style="padding-top:10px; padding-bottom:20px; text-align:center">
				<input type="button" id="manualbtn" name="manualbtn" value="Post Transaction"  
					onclick="SubmitIt('manualcard')" />
			</td>
		</tr>
	</table><?php
} ?>

<script type="text/javascript">

	document.getElementById("ckNum").focus();
	document.getElementById('processingMsgRow').style.display = "none";
	
	if (document.getElementById('takeCash').value == "N")
		document.getElementById('cashPmt').style.display = "none";
	var txt = "Check #";
	var typ = RadioGet(document.adiPaymentEntry['pmtType']);
	var del = "<?php if (GoodDate($ord_delivered_time)) echo 'Y'; else echo 'N';?>";
	var pmt = <?php echo $ord_fee_paid;?>
	
	if 		(typ == "Online") 		txt = "";
	else if (typ == "Cash") 		txt = "Receipt #:";
	else if (typ == "Money Order") 	txt = "M.O. #:";
	else 							txt = "Check #:";
	document.getElementById('pmtText').value = txt;
	
	// Once delivered, or some other payment applied, we'll accept any type of payment.
	if (del == 'Y' || pmt < 0) {
		document.getElementById('OptMsg').style.display = "none";
	} else {
		if (typ == "Online") {
			DisableAll(document.adiPaymentEntry["pmtType"], typ, "Y");
		}
	}
	
	// show/hide admin fee checkbox
	var flag = "<?php echo $ord_admin_xfer_flag;?>";
	if (!(flag == "P")) document.getElementById('adminFeeRow').style.display = "none";
	
	var actn = "<?php echo $action;?>";
	if (actn == "success") {
		SubmitIt('cancel');
	}
	
	document.getElementById("action").value == '';

</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
