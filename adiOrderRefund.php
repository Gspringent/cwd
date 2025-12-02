<?php
include_once("adiInclude.php");
include_once("adiIncludeEmails.php");
SessionSet(false, "adiOrderRefund");

/*
	This page allows entry of a refund or notation that the customer's payment was destroyed
	or returned.  It is only accessible if the order has a status of "Refund Due".
	
	Note that customer is sending out any refund, so we do not have to recover any of our fees.
	Only exception is manual credits to cards, where it's easiest to just let them go.
	
ISSUES: 
F	Error log showing "Current order status of 'Refund Due' is invalid. Order CWD_00172247  Called by Order Refund
 		in D:\WWWRoot\adi\software\adiInclude.php on line 7241"	
F 	Email is showing card info when refund was made by check.
F	Time not being added to refund history record, changing order of display. (Show only date in email.)
F	"Chargeback" showing in Fees & Charges instead of "Refunds" on Order Info.
	
	2023-01-23
		Corrected syntax error.
	2022-12-19
		Dropped use of function StatusSet(). It was redundant and was logging error.
		Enhanced testing for valid order_id.
		Added line to show/change the reason for the refund.
		Payment date was being blanked when refund was posted, even if nothing due.
		Payment Received code was not being properly updated.
		Removed logic for cash payment and manual entry of credit card credit.
		Blocked all but system admins from entering check if payment method was credit card.
		Added refund date parameter to SendEmail() call.
	2022-03-16
		Corrected missing right paren syntax error in line 200.
	2021-06-06
		Updated to use StatusSet() vs StatusGet(). StatusSet() now automatically updates status,
		  payment received, and due date.
		Refunds to credit cards should be made automatically when order is delivered or charges
		  are updated, so advise and abort if payment was by credit card.
		Status is now updated after all other changes have been done. Errors are posted if that
		  fails or if resulting status is not correct.
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2020-11-15
		Changed to use new function StatusGet().
	2018-07-27
		Corrected bad field name.  (cknum changed to ckNum)
	2017-08-04
		Added SessionSet.  No links, window.location, $sid, or SessionLink.
	2016-01-23
		Modified for new data now required by SendEmail().
	2015-09-10
		Updated mysql_ functions.
	2015-06-24 - Session write close.
	2015-03-06 00:03:21 - Processed by HTML_to_CSS.
*/


// Test for active session:
if (!isset($_SESSION['sn_active']))			die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))		die("Order Refund: Restricted access.");

// Get session vars.
if (isset($_GET['id'])) {
	$ord = $_GET['id'];
	$_SESSION['sn_order'] = $ord;
} elseif (isset($_SESSION['sn_order'])) {
	$ord = $_SESSION['sn_order'];
} else {
	die("Order Refund: No Order ID available.");
}
if (strlen($ord) == 0) die("Order ID was blank.");
if (!is_numeric($ord)) die("Invalid Order ID: " . $ord . ".");
if ($ord < 1) die("Zero is not a valid Order ID.");

$ut 		= $_SESSION['sn_user_type'];
$un			= $_SESSION['sn_user_id'];
$err = '';
$msg = '';
$newCk = '';
$payor_company 	= '';
$payor_address 	= '';
$payor_city 	= '';
$payor_state	= '';
$payor_zip		= '';

$action 	= NullPost('action');
$reason		= NullPost('reason');
$ckNum  	= NullPost('ckNum');
$sentDate	= NullPost('sentDate');
$addr1		= NullPost('addr1');
$addr2		= NullPost('addr2');
$addr3		= NullPost('addr3');
$addr4		= NullPost('addr4');

// Get the order data.
$conn2 = ConnectDB();

$sql2 = "SELECT orders.*, cam.cam_code, cam.cam_name, ca1.ca_name, products.prod_display_name, "
	  . "addendums.adden_name, lender_forms.lender_name, lender_uploads.uploads_bank, "
	  . "inspections.insp_done_date "
	  . "FROM orders "
	  . "INNER JOIN cam ON orders.ord_cam = cam.cam_id "
	  . "INNER JOIN ca1 ON orders.ord_ca = ca1.ca_id "
	  . "INNER JOIN products ON orders.ord_prod_id = products.prod_id "
	  . "LEFT JOIN addendums ON orders.ord_adden_id = addendums.adden_id "
	  . "LEFT JOIN lender_forms ON orders.ord_lender_id = lender_forms.lender_id "
	  . "LEFT JOIN lender_uploads ON orders.ord_id = lender_uploads.uploads_ord "
	  . "LEFT JOIN inspections ON orders.ord_inspect_id = inspections.insp_id "
	  . "WHERE ord_id = " . $ord;
$qry2 = mysqli_query($conn2, $sql2);
if (!$qry2) {
	trigger_error("Failed to retrieve data:\r\n  Err: " . mysqli_error($conn2) . "\r\n"
		. "  SQL: " . $sql2 . "\r\n");
	$err = "Unable to retrieve order data.  If the problem persists, contact Tech Support.";
	$action = 'cancel';
	
} else {
	$row2 = mysqli_fetch_assoc($qry2);
	$row2 = ReadPrep($row2);
	extract($row2);
	mysqli_free_result($qry2);
}

if ($err == '') {
	$pmtAmt = NullPost('pmtAmt', number_format($ord_fee_balance_due * -1, 2));
	$status_next_in = $ord_status_next;
} else {
	$pmtAmt = '';
	$status_next_in = '';
}

if ($err == '' && strlen($ord_payor_email) > 0 && $ord_rqstr_email != $ord_payor_email) {
	$sql2 = "SELECT user_company AS payor_company, user_address AS payor_address, user_city AS payor_city, " 
	  . "user_state AS payor_state, user_zip AS payor_zip " 
	  . "FROM users WHERE user_email = '" . $ord_payor_email . "'";
	$qry2 = mysqli_query($conn2, $sql2);
	if (!$qry2) {
		trigger_error("Failed to retrieve data:\r\n  Err: " . mysqli_error($conn2) . "\r\n"
			. "  SQL: " . $sql2 . "\r\n");
		$err = "Unable to retrieve order data.  If the problem persists, contact Tech Support.";
		$action = 'cancel';
		
	} elseif (mysqli_num_rows($qry2) > 0) {
		$row2 = mysqli_fetch_assoc($qry2);
		$row2 = ReadPrep($row2);
		extract($row2);
		mysqli_free_result($qry2);
	} else {
		mysqli_free_result($qry2);				
	}
}

if ($err == '' && !isset($_POST['action'])) {
	if ($ord_fee_balance_due >= 0) {
		$err = "This order does not have a negative balance so a refund cannot be made.";

	} elseif ($ord_status != "Refund Due") {
		$err = "This order's status is not showing that a refund is due.";
	
	} elseif ($ord_status_next != 'Cancelled' && $ord_status_next != "Delivered") {
		if ($ord_status_next == "Cancelled") {
			// it's OK
		} else {
			$err = "A refund cannot not be entered until the order is ";
			if (GoodDate($ord_delivered_time)) $err .= "re-delivered";
			else $err .= "delivered";
			$err .= ", so you should not be on this page.";
		}

	} elseif ($ord_payment_method == "Credit Card" && $ut != "System Admin") {
		$err = "This order was paid by Credit Card, so the refund should have been issued automatically.";
	}
	
	if (strlen($err) > 0) {
		$err .= "<br><br>Please contact Tech Support with the order number so that they can investigate.";
		$action = 'cancel';
	} else {
		$addr1 = $ord_payor_name;
		$addr2 = $ord_payor_company;
		if ($ord_rqstr_name = $ord_payor_name) {
			$addr3 = $ord_rqstr_addr;
			$addr4 = $ord_rqstr_csz;
		} elseif (strlen($payor_address) > 0) {
			// if no email match to payor, these will be blank.
			// if payor_email matches rqstr_email, this will be rqstr.
			$addr3 = $payor_address;
			$addr4 = trim($payor_city . ", " . $payor_state . " " . $payor_zip);
		}
	}
	
	if (strlen($err) == 0) {
		// get the history & create the reason
		$txt = '';
		$delivered = '';
		$paid = '';
		$adjusted = '';
		$rsn = '';
		$sql2 = 'SELECT hist_time, hist_action, hist_note FROM orders_history '
			.	'WHERE hist_ord_id = ' . $ord_id 
			.	' AND (hist_action LIKE "%Cancel%"'
			.	' OR hist_action LIKE "%Adjust%" OR hist_action LIKE "%Discount%"'
			.	' OR hist_action LIKE "%No-Charge%" OR hist_action LIKE "%Payment%"'
			.	' OR hist_action = "Emailed" || hist_action = "Picked Up")'
			.	' AND hist_action NOT LIKE "%Reverse%" '
			.	'ORDER BY hist_time DESC';
		$qry2 = mysqli_query($conn2, $sql2);
		if (!$qry2) {
			trigger_error("Failed when fetching history actions:\r\n  Err: " 
				. mysqli_error($conn2) . "\r\n  SQL: " . $sql2 . "\r\n");
			if ($ord_status_next == "Cancelled") $reason = "Order was cancelled.";
			else $reason = "Overpayment.";
		} else {
			if (mysqli_num_rows($qry2) == 0) {
				$txt = "Overpayment.";
			} else {
				while($row2 = mysqli_fetch_assoc($qry2)) {
					extract($row2);
					if (stripos($hist_action, "cancel") !== false) {
						$txt = "Order was cancelled";
						$adjusted = strtotime($hist_time);
						$rsn = $hist_note;
					} elseif (stripos($hist_action, "no-charge") !== false) {
						$txt = "Order was no-charged";
						$adjusted = strtotime($hist_time);
						$rsn = $hist_note;
					} elseif (stripos($hist_action, "adjust") !== false
							|| stripos($hist_action, "discou") !== false) {
						$txt = "Order was discounted";
						$adjusted = strtotime($hist_time);
						$rsn = $hist_note;
					} elseif (stripos($hist_action, "payment") !== false) {
						$paid = strtotime($hist_time);
					} else {
						$delivered = strtotime($hist_time);
					}
				} // end of while
			} // end of records found
			mysqli_free_result($qry2);
				
			if ($txt == '') {
				$txt = "Excess payment";
			} elseif (strlen($adjusted) > 0) {
				if (strlen($paid) > 0) {
					if ($adjusted > $paid) {
						$txt .= " after payment was received";
					} else {
						// paid after change
						if (stripos($txt, "discount") !== false) {
							$txt .= " and payment exceeded charges";
						} else {
							$txt .= " so payment is being refunded";
						}
					}
				}
			} // end of txt is there
			$reason = $txt . ".";
		} // end of good query
	} // end of no previous errors				
} // end of initial load

if ($err == '') {
	// Format product name for display.
	$report_name = BuildProductName($prod_display_name, $adden_name, $lender_name, $uploads_bank, 
		$ord_update_for);
}

if ($err == '' && $action == "continue") {
	// Validate data.
	$reason = trim($reason);
	$pmtAmt = NumberFromText($pmtAmt, 'Y');
	$ckNum = trim($ckNum);
	
	if (strlen($reason) < 5)	$msg .= "You must enter a reason for the refund. \\n";
	if (!GoodDate($sentDate))	$msg .= "Please enter a valid mailing date. \\n";
	
	if ($pmtAmt <= 0) {
		$msg .= "The refund amount must be greater than zero. \\n";
	} elseif (abs($ord_fee_balance_due) != $pmtAmt) {
		$msg .= "The check amount must match the credit balance for the order. If further charge "
			. "adjustments are needed, make them before posting the refund.\\n";
	}

	if (strlen($ckNum) == 0) {
		$msg .= "A check number is required. \\n";
	} elseif (stripos($ckNum, "cash") !== false) {
		$msg .= "Cash refunds are not allowed. \\n";
		$ckNum = '';
	}
	$x = 0;
	if ($addr1 > '') $x++;
	if ($addr2 > '') $x++;
	if ($addr3 > '') $x++;
	if ($addr4 > '') $x++;
	if ($x < 3)					$msg .= "Please provide a name & complete mailing address.\\n";
	if (strlen($msg) > 0)		$action = '';
}

if ($err == '' && $action == "continue") {
	$new_fee_refunded = $ord_fee_refunded + $pmtAmt;
	$new_fee_balance_due = $ord_fee_balance_due + $pmtAmt;
	
	if ($new_fee_balance_due > 0) {
		$new_payment_time = "NULL";
		if ($ord_payment_method == 'E') $new_payment_received = 'E';
		else $new_payment_received = 'N';
	} else {
		if (GoodDate($ord_payment_time)) {
			$new_payment_time = "'" . date('Y-m-d H:i:s', strtotime($ord_payment_time)) . "'";
		} else {
			$new_payment_time = "'" . date('Y-m-d H:i:s', time()) . "'";
		}
		$new_payment_received = 'Y';
	}

	while (stripos($ckNum, ' ') !== false) {
		$p = stripos($ckNum, ' ');
		$ckNum = substr($ckNum, $p+1);
	}
	$ckNum = trim($ckNum, "#");
	$ckNum = trim($ckNum);
	$newCk = "Check #" . $ckNum;
	$sql2 = "UPDATE orders SET " 
		  . 'ord_status = ord_status_next, '
		  . 'ord_status_next = "", '
		  . 'ord_fee_refunded = "' . $new_fee_refunded . '", '
		  . 'ord_fee_balance_due = "' . $new_fee_balance_due . '", '
		  . 'ord_payment_time = ' . $new_payment_time . ', '			// apostrophes added above if needed
		  . 'ord_payment_received = "' . $new_payment_received . '", '
		  . 'ord_cc_refund = "' . $newCk . '" '
		  . 'WHERE ord_id = ' . $ord_id;
		
	$qry2 = mysqli_query($conn2, $sql2);
	if (!$qry2) {
		$err = "We are unable to post the refund to the order at this time. If the problem persists, please "
			 . "contact Tech Support with the order number.";
		trigger_error("Failed when updating order with refund info:\r\n  Err: " . mysqli_error($conn2) 
			. "\r\n  SQL: " . $sql2 . "\r\n");
		$action = 'cancel';
			
	} else {
		// HistoryAdd($ord=0, $actn='', $note='', $usr='', $dte='', $amt=0, $email=-1)
		$HistID = -1;
		$note = $newCk;
		if (strtotime(date('Y-m-d', time())) <= strtotime($sentDate)) {
			$note .= " will be mailed on ";
		} else {
			$note .= " was mailed on ";
		}
		$note .= date('M j, Y', strtotime($sentDate));
		
		$HistID = HistoryAdd($ord_id, "Refund Issued", $note, $_SESSION['sn_user_name'], 
			date('Y-m-d H:i:s', time()), $pmtAmt);
					
		if ($HistID == -1) {
			trigger_error("Failed to add refund history record for order "	. $ord_number . ".");
			$err = "The refund was posted to the order but we could not add the history record or "
				 . "send the email to the customer.<br><br>Advise Tech Support of this error "
				 . "and include the order number, " . $ord_number . ".";

		} else {
			// function SendEmail($type='', $id=0, $reason='', $addrs='', $voided='N', $called_by, $mailed)
			// $reason is a bar-delimited field containing the following:
			//	reason for change, conf/check #, CC last4 and up to 4 lines of mailing name and address.
			$email_reason = $reason . "|" . $ckNum . "|''";
			if ($addr1 > '') $email_reason .= "|" . $addr1;
			if ($addr2 > '') $email_reason .= "|" . $addr2;
			if ($addr3 > '') $email_reason .= "|" . $addr3;
			if ($addr4 > '') $email_reason .= "|" . $addr4;

			$txt = SendEmail('Ref', $HistID, $email_reason, '', '', "Order Refund", 
					date('Y-m-d', strtotime($sentDate)) );
			if ($txt == "Success!") {
				$msg = "The refund was posted successfully and the customer was notified "
					. "by email.";
				$action = 'cancel';
			} else {
				trigger_error("The email notifying the customer failed.\r\n"
					. "  SendEmail() returned '" . $txt . "'.\r\n");
				$err  = "The refund posted correctly, but the email to the customer failed. "
					  . "Please advise the customer that the refund has been issued.";
			} // end of send email error
		} // end of good history
	} // end of good order update
} // end of action = continue.

$camname = HTMLPrep($cam_name);
$assnname = HTMLPrep($ca_name);

mysqli_close($conn2);

$snusercam = $_SESSION['sn_user_cam'];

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

<title>Enter Payment</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>
<script type="text/javascript" src="calendar_db.js"></script>
<link rel="stylesheet" href="calendar.css">

<script type="text/javascript">

var msg = "<?php echo $msg;?>";
var actn = "<?php echo $action;?>";

if (msg > '') alert(msg);

if (actn == 'cancel') {
	self.opener.document.location = self.opener.document.location;
	window.close();
}

function CancelIt()
{
	window.close();
}

function ChangedAmt()
{
	ctl = document.getElementById('pmtAmt');
	ctl.value = NumFormat(NumFloat(ctl.value));
}

function ChangedCkNum()
{
	var ck = document.getElementById('ckNum').value;
	if (ck == '') return;
	ck = ck.toUpperCase();
	ck = trim(ck);
	document.getElementById('ckNum').value = ck;
}

function ChangedSent()
{
	var ctl = document.getElementById('sentDate');
	var d = ctl.value;
	if (d == '') return;
	ctl.value = VerifyDate(d);
}

function Continue()
{
	document.getElementById("action").value = "continue";
	document.adiOrderRefund.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
</style>

</head>
<body>
<div class="container">
<form name="adiOrderRefund" action="adiOrderRefund.php" method="post">

<?php 
	PageHeader('Enter Refund', "N");
	if ($err > '') { 
		$err = '<br><span class="warning">' . $err . '</span><br><br>'
			. '<a href="javascript: self.opener.document.location = self.opener.document.location; '
			. 'window.close();">Close</a>';
		die($err);
	} 
?>

<input type="hidden" name="action" 	id="action"	value="<?php echo $action;?>" />

<table style="border-style: none; border-spacing: 0px; padding: 0px; margin-top:10px; margin-left:10px; margin-bottom:20px">
    <?php if ($snusercam == 0) { ?>
	<tr>
    	<td>Client:</td>
        <td style="padding-left:5px"><b><?php echo $camname;?></b></td>
    </tr><?php
    } ?>
    
    <tr>
    	<td>Association:</td>
        <td style="padding-left:5px"><b><?php echo $assnname;?></b></td>
    </tr>
    <tr>
        <td>Report Type:</td>
        <td style="padding-left:5px"><b><?php echo $report_name;?></b></td>
    </tr>
    <tr>
        <td>Home/Unit:</td>
        <td style="padding-left:5px"><b><?php 
        	$a = BuildHomeAddress("Order Refund", $ord_home_house, $ord_home_street, $ord_home_unit);
        	$a = explode("|", $a);
        	echo $a[0]; ?></b>
        </td>
    </tr>
	
    <tr>
        <td style="padding-top:5px">Order Number:</td>
        <td style="padding-left:5px; padding-top:5px"><b><?php echo $ord_number;?></b></td>
    </tr>
</table>

<p class="adiblue" style="margin-top:10px">
	<b>Enter the information for the refund made to the customer:</b>
</p>
<p class="grouphead" style="margin-left:5px; margin-bottom:5px">
	Reason:&ensp;
	<input type="text" name="reason" id="reason" size="50" value="<?php echo $reason;?>" />
</p>

<table style="border-style:none; border-spacing:0px; padding:0px; margin-left:auto; margin-right:auto">
	<tr>
    	<td style="vertical-align:top">
            <table>
                <tr>
                    <td colspan="2"style="padding:2px"><b>Payment Details:</b></td>
                </tr>
                <tr>
                    <td id="datetitle" style="padding-right:10px">Date Mailed:</td>
                    <td>
                        <input type="text" name="sentDate" id="sentDate" size="10" 
                            value="<?php echo $sentDate;?>" onchange="ChangedSent()" />
                        <script type="text/javascript">
                        new tcal ({
                            'formname': 'adiOrderRefund',
                            'controlname': 'sentDate',
                            'id': 'activate'
                        });
                        </script>
                    </td>
                </tr>
                <tr>
                    <td style="padding-right:10px">Amount:</td>
                    <td>
                        <input type="text" name="pmtAmt" id="pmtAmt" size="10" style="text-align:right" 
                        	onchange="javascript: ChangedAmt()" autocomplete="off" 
                        	value="<?php echo $pmtAmt;?>" />
                    </td>
                </tr>
                <tr>
                    <td id="checktitle" style="padding-right:10px">
                    	<?php echo $cam_code;?> Check #:
                    </td>
                    <td>
                    	<input type="text" name="ckNum" id="ckNum" size="10" value="<?php echo $ckNum;?>" 
                    		autocomplete="off" onchange="ChangedCkNum()" />
                    </td>
                </tr>
            </table>
        </td>
    	<td style="vertical-align:top">
    		<table style="margin-left:40px">
    			<tr>
        			<td id="payee" style="padding:2px; font-weight:bold">Made Payable To:</td>
        		</tr>
			    <tr>
			        <td><input type="text" name="addr1" id="addr1" size="28" value="<?php echo $addr1;?>" /></td>
			    </tr>
			    <tr id="mail1">
			        <td><input type="text" name="addr2" id="addr2" size="28" value="<?php echo $addr2;?>" /></td> 
			    </tr>
			    <tr id="mail2">
			        <td><input type="text" name="addr3" id="addr3" size="28" value="<?php echo $addr3;?>" /></td>                
			    </tr>
			    <tr id="mail3">
			        <td><input type="text" name="addr4" id="addr4" size="28" value="<?php echo $addr4;?>" /></td> 
			    </tr>       
			</table>
       </td>
    </tr>
</table>

<table style="width: 98%; border-style: none; border-spacing: 0px; padding: 0px">   
	<tr>
    	<td style="width: 50%; height: 60px; text-align: center"><input type="button" id="cmdPost" onclick="javascript: Continue()" value="Post Refund" /></td>
    	<td colspan="3" style="width: 50%; text-align: center"><input type="button" id="cmdCancel" onclick="javascript: CancelIt()" value="Cancel" /></td>
    </tr>
</table>    

<script type="text/javascript">
		
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>

