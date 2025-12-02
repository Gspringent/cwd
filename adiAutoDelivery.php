<?php

include_once("adiInclude.php");
include_once("adiIncludePayments.php");
include_once("adiIncludeEmails.php");

SessionSet(false, "adiAutoDelivery");

// NEW SYSTEM DOES NOT SUPPORT AUTO delivery
// If used, this page must me updated for Authorize.net.

/*
	Generates a report using ajax_report_generator. It returns either 'success' or 'bad'.
	If successful, this page sends the delivery email with the report attached, then does
	the charge to the card.
	If not successful, user is notified that management must issue the report. No charge or
	email is done.

	08/08/2024 - Edited old ADI email addresses.
*/

$action = '';
$err = '';
$msg = '';

if (!isset($_SESSION['sn_order'])) {
	$err = "Auto Delivery: No sn_order for IP " . UserIP();
	trigger_error($err);
	$action = "close";
	$ord = '';
} else {
	$ord = $_SESSION['sn_order'];
}

if (strlen($ord) < 5 || !is_numeric($ord) || !$ord > 0) {
	trigger_error("Auto Delivery: Invalid order ID - " . $ord . " IP was " . UserIP());
	$action = "close";
}

$action = NullPost('action', "report");

$conn = ConnectDB();

if ($err == '' && $action != "close") {
	// get the order data
	$sql = "SELECT orders.*, cam_code, cam_cc_mode, cam_auto_deliver_days, ca_name "
		.	"FROM orders "
		.	"INNER JOIN cam ON ord_cam = cam_id "
		.	"INNER JOIN ca1 ON ord_ca = ca_id "
		.	"WHERE ord_id = " . $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed to retrieve data for auto delivery of order ID " . $ord . ": "
			. mysqli_error($conn);
		trigger_error($err);
		$action = "close";
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No order record returned for auto delivery of order ID " . $ord;
		trigger_error($err);
		$action = "close";
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_assoc($qry);
		ReadPrep($row);
		extract($row);
		$assnname = HTMLPrep($ca_name);
		mysqli_free_result($qry);
	}
}

if ($err == '' && $action == "report") {
	if (!AllowAutoDelivery($cam_auto_deliver_days, $ord_ca, $ord_report_type)) {
		$action = "close";
		$err = "Auto Delivery: " . $err;
		trigger_error($err);
	}
}

if ($err == '' && $action == "report") {
	$sql = "UPDATE orders SET ord_status = 'Approved', ord_status_next = '' "
		.	"WHERE ord_id = " . $ord_id;
	$qry = mysqli_query($conn, $sql);

	if (!$qry) {
		$action = "ack";
		$err = "Auto Delivery: Could not update status to 'Approved' for order ID " . $ord;
		trigger_error($err);

	} else {
		// update local vars
		$ord_status = "Approved";
		$ord_status_next = "";

		$HistID = HistoryAdd($ord_id, "Approved", "Auto-approved.", "SYSTEM", date('Y-m-d H:i:s', time()));
		if ($HistID == -1) {
			$err = "Auto Delivery: Failed to add Approved history record for order ID " . $ord_id;
			trigger_error($err);
			$action = "ack";
		}
	}
}

// if report was generated successfully, increment the version number.
//	?? Is version incremented by Report Generator?

if ($err == '' && $action == "bill") {
	$sql = 'UPDATE orders SET ord_report_version = ord_report_version + 1 '
		.	'WHERE ord_id = ' . $ord_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Auto Delivery: Unable to update version for order " . $ord_id
			. ": " . $mysqli_error($conn);
		trigger_error($err);
		$action = "close";
	} else {
		$ord_report_version += 1;
	}
}

// if report was generated successfully, increment the version number
// and capture the funds.
if ($err == '' && $action == "bill") {

/* Some auto deliver reports may be no charge.
	if ($ord_fee_balance_due <= 0) {
		// There should be a balance due.
		$err = "Auto Delivery: No balance due for order ID " . $ord_id;
		trigger_error($err);
		$action = "ack";
*/
	if (!$ord_cc_hold > '') {
		// There should be a hold ID.
		$err = "Auto Delivery: No prior credit card approval for order ID " . $ord_id;
		trigger_error($err);
		$action = "ack";

	} elseif ($ord_cc_charge > '' || $ord_fee_paid != 0 || $ord_payment_received != "H") {
		// There should not be any previous payments.
		$err = "Auto Delivery: Previous payment found for order ID " . $ord_id;
		trigger_error($err);
		$action = "ack";
	}

	if ($err == '') {
		// Prepare the transaction data.  Info may change from hold to charge.  Reload.

		if (stripos($siteroot, "test") !== false
		||  stripos($siteroot, "adinew") !== false) $cam_cc_mode = "Test";
		$ref = $ord_cc_hold;
		$previousCharge = false;

		$vals = array(
			'origid'			=> $ref,
			'amt' 				=> $ord_fee_balance_due,
			'comment1'			=> $ord_report_type,
			'comment2'			=> $ca_name,
			'currencyCode' 		=> 'USD',				// currencyCode: ALWAYS MAKE 'USD'
			'invNum'			=> $ord_number, 		// order number (versus ID)
			'custCode'			=> $ord_rqstr_id,		// MUST BE UNIQUE IF USED.
			'trxtype'			=> "D",					// delayed capture
			'tender'			=> "C",					// credit card
			'authid'			=> $ord_cc_auth_code,
			'ord_id'			=> $ord_id
		);

		// These are optional, depending upon data. They need to be re-sent in case
		// they have changed between hold and charge.

		$tax = $ord_fee_tax_state + $ord_fee_tax_county + $ord_fee_tax_local + $ord_fee_tax_fed;
		$vals['taxAmt']	= number_format($tax, 2);

/* NOT CURRENTLY USED BY PAYEEZY
		// No shipping info for auto reports.
		$vals['freightAmt']			= "0.00";
		$vals['shiptoFirstName']	= "";
		$vals['shiptoLastName']		= "";
		$vals['shiptoStreet']		= "";
		$vals['shiptoCity']			= "";
		$vals['shiptoState']		= "";
		$vals['shiptoZip']			= "";
*/
		$results = ProcessCardTransaction($vals, $cam_cc_mode, "Auto Delivery");

		if (!is_array($results)) {
			trigger_error("Card result not an array: " . $results);
			die("There was a card processing error. We cannot continue.<br>"
				. "If this happens again, please contact Tech Support.<br><br>"
				. '<a href="adiMain.php">Main Menu</a>');
		}

		extract($results);

		// NOTE:
		//	Once a "hold" is "captured", it will not capture again.  The payment must be
		//	immediately reflected in the order, so update the orders record now, before
		//	there is any chance of some other operation failing.

		if ($Transaction_Approved == "true") {

			if (!$Transaction_Tag > '') $Transaction_Tag = "(n/a)";

				// Update the order record.  Do NOT change the original PNREF number or other
				//	card fields from the original values.  Note that, because this is a reference
				//	transaction, the last 4 of the card number are not available to use.

				$pmtTime = date('Y-m-d H:i:s', time());
				$updatePmtStat = !GoodDate($ord_payment_time);
				$ord_payment_time = $pmtTime;
				$pmtAmt = number_format($ord_fee_balance_due, 2);

				$sql = "UPDATE orders SET "
					.	'ord_cc_charge = "'	. $Transaction_Tag . '", '
					.	'ord_fee_paid = ' 	. $ord_fee_balance_due * -1 . ', '
					.	'ord_payment_received = "Y", '
					.	'ord_fee_balance_due = 0, '
					.	"ord_payment_time = '" . $pmtTime . "', "
					.	'ord_cc_auth_code = "' . $Authorization_Num . '" '
					.	"WHERE ord_id = " . $ord_id;
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					$err = "Auto Delivery: Failed to update order ID " . $ord_id . " after successfully "
						. "processing the payment: " . mysqli_error($conn)
						. "  THIS ORDER MUST BE UPDATED MANUALLY! ";
					trigger_error($err);
					$action = "ack";

				} else {
					// update local vars
					$ord_cc_charge = $Transaction_Tag;
					$ord_cc_auth_code = $Authorization_Num;
					$ord_fee_paid = $ord_fee_balance_due * -1;
					$ord_payment_received = "Y";
					$ord_fee_balance_due = 0;
					$ord_payment_time = $pmtTime;

					$HistID = HistoryAdd($ord_id, "Credit Card Charge",
						"$" . $pmtAmt . ", Conf. # " . $Transaction_Tag, "SYSTEM", $pmtTime, $pmtAmt);
					if ($HistID == -1) {
						// HistoryAdd failed
						$txt = "Auto Delivery: Failed adding history record for payment for order "
							. $ord_id . ". Cannot send email.";
						trigger_error($txt);
						if ($ut == "Public User") {
							$msg = "Your payment was applied, but we could not email the receipt.  Please "
								. "contact Customer Service at (877) 278-5188 and provide them with "
								. "the order number, " . $ord_id . ".  They'll be happy to send you one.";
						} else {
							$msg = "The payment was applied, but we could not add the history record "
								. "or send the receipt email.  Please email the order info for order "
								. $ord_id . " to the customer.<br><br>"
								. "Advise Tech Support if you see this error again.";
						}

					} else {
						// Send payment email.
						$txt = SendEmail("Pmt", $HistID);
						if ($txt != "Success!") {
							// post error, but let it go on.
							$txt = "Auto Delivery: Payment/Acknowledgement email failed for order "
								. $ord . ". (Not fatal.) SendEmail() returned " . $txt;
							trigger_error($txt);
							if ($ut == "Public User") {
								$msg = "Your payment was applied, but we could not email the receipt. "
									. "Please contact Customer Service at (877) 278-5188 and provide "
									. "them with the order number, " . $ord_id
									. ".  They'll be happy to send you one.";
							} else {
								$msg = "The payment was applied and the history record added, but we could "
									. "not send the receipt email.  Please email the order info for order "
									. $ord_id . " to the customer.<br><br>"
									. "Advise Tech Support if you see this error again.";
							}
						}
					}

					if ($updatePmtStat) {
						$sql =	"UPDATE orders_stats "
							.	"SET stats_payment_time ="
							.	" (TIMESTAMPDIFF(SECOND, stats_entered_time, SYSDATE()) / 3600 / 24) "
							.	"WHERE stats_payment_time IS NULL"
							.	" AND stats_ord = " . $ord_id;
						$qry = mysqli_query($conn, $sql);
						if(!$qry) {
							// error is not critical.
							$txt = "Auto Delivery: Orders Stats update failed: " . mysqli_error($conn);
							trigger_error($txt);
						}
					} // end of update payment stat.
				} // end of good balance update query.

				if ($err == '') $action = "deliver";

		} else {
			// The PayPal transaction failed. Just send acknowledgement email.
			$action = "ack";
			// The transaction failed.
			$err = "Auto Delivery: The delayed capture for order ID " . $ord_id . " failed: ";
			if ($EXact_Resp_Code == "00") $err .= $Bank_Message;
			else $err .= $EXact_Message;
			trigger_error($err);
		}  // end of else unsuccessful transaction

	} // end of good pre-payment tests

} // end of no error and action = 'bill'

if ($err == '' && $action == "deliver") {
	// ZIP FILE MUST BE CREATED FIRST!
	$ordname = $ord_number . "_" . str_pad($ord_report_version, 2, "0", STR_PAD_LEFT);
	$rptpath = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/reports";
	$zippath = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/zips";
	$rptfile = $rptpath . "/" . $ordname . ".pdf";
	$zipfile = $zippath . "/" . $ordname . ".zip";

	// is report there?
	if (!file_exists($rptfile)) {
		$err = "Auto Delivery: Report file " . $rptfile . " is missing.";
		trigger_error($err);
		$action = "close";
		clearstatcache(true);
	} else {
		clearstatcache(true);

		// remove any old zip file.
		if (file_exists($zipfile)) 	unlink($zipfile);
//		clearstatcache(true);

		// create folder if not already there.
		if (!is_dir($zippath))		mkdir($zippath, 0777, true);
		clearstatcache(true);

		// create the zip file
		$zip = new ZipArchive();

		if ($zip->open($zipfile, ZipArchive::CREATE)!==TRUE) {
		    $err = "Auto Delivery: Could not create zip archive " . $zipfile;
		    trigger_error($err);
		    $action = "close";

		} elseif (!$zip->addFile($rptfile, $ord_report_type . " Report.pdf")) {
			$zip->close();
			$err = "Auto Delivery: Could not add report " . $rptfile . " to archive "
				. $zipfile;
			trigger_error($err);
			$action = "close";

		} else {
			$zip->close();
			$sql = "UPDATE orders SET ord_status = 'Pick Docs' "
				.	"WHERE ord_id = " . $ord_id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$err = "Auto Delivery: Could not set status to Pick Docs for order ID "
					. $ord_id;
				trigger_error($err);
				$action = "close";
			} else {
				$ord_status = "Pick Docs";
				$ary = ZipContents($zipfile);
/*
	This will not apply to CA Docs!
				if (count($ary) != 1) {
					$err = "Auto Delivery: " . count($ary) . " files in zip file "
						.  $zipfile . ". Should be 1.";
					trigger_error($err);
					$action = "close";
				}
*/
			} // end of good status update
		} // end of good zip open
	} // end of report is there
}

if ($err == '' && $action == "deliver") {

	$myDelTime = date('Y-m-d H:i:s', time());

	$sql = "INSERT INTO deliveries "
		 . " ( del_ord, del_ver, del_how, del_time, del_by, del_to, del_cc, del_attch ) "
		 . "VALUES ( "
		 . $ord_id . ', '
		 . $ord_report_version . ', '
		 . '"E", '
		 . "'" . $myDelTime . "', "
		 . '"SYSTEM", '
		 . '"' . $ord_rqstr_email . '", '
		 . '"support@resaledocpro.com", "A" )';
	$qry = mysqli_query($conn, $sql);

	if (!$qry) {
		$err = "Auto Delivery: Unable to add deliveries record for order ID " . $ord
			. ": " . mysqli_error($conn) . "  SQL was: " . $sql;
		trigger_error($err);
		$action = "close";

	} else {
		$delID = mysqli_insert_id($conn);

		// Send email.
		$txt = SendEmail("Del", $delID, "Emailed|Attached report.");

		if ($txt != "Success!") {
			$err = "Auto Delivery: Delivery email failed for order ID " . $ord
				. ". SendEmail returned '" . $txt . "'.";
			trigger_error($err);
			$action = "close";

		} else {
			$action = "success";
			// update status, history.

			$sql = 'UPDATE orders SET ord_status = "Delivered", ord_status_next = ""';
			// Don't update delivery time unless it is blank.
			if (!GoodDate($ord_delivered_time)) {
				$sql .= ", ord_delivered_time = '" . $myDelTime . "'";
			}

			$sql .=	" WHERE ord_id = " . $ord;

			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$err = "Auto Delivery: Delivery email sent, but failed updating order status "
					. "for order ID " . $ord . ": " . mysqli_error($conn)
					. '  THIS SHOULD BE CORRECTED IMMEDIATELY!';
				trigger_error($err);
				if ($ut != "Public User") {
					$msg .= "\\nAuto Delivery: Delivery email sent, but failed updating order status "
					. "for order ID " . $ord . "\\n\\nTHIS SHOULD BE CORRECTED IMMEDIATELY!\\n"
					. "Contact Tech Support with the order number.";
				}
			}

			// update local vars
			$ord_status = "Delivered";
			$ord_status_next = "";
			if (!GoodDate($ord_delivered_time)) {
				$ord_delivered_time = $myDelTime;
			}

			// Add history record.
			$hist = HistoryAdd($ord, "Delivered", 'Attached file.', "SYSTEM", $myDelTime);
			if ($hist < 0) {
				$err = "Auto Delivery: Could not add delivery history record for order ID "
					. $ord . ".";
				trigger_error($err);
			}

			$sql =	"UPDATE orders_stats "
				.	"SET stats_delivered_time = "
				.	"IF(stats_delivered_time IS NULL,"
				.	" (TIMESTAMPDIFF(SECOND, stats_entered_time, SYSDATE()) / 3600 / 24),"
				.	" stats_delivered_time), "
				.	"stats_delivered_num = stats_delivered_num + 1 "
				.	"WHERE stats_ord = " . $ord;
			$qry = mysqli_query($conn, $sql);

			if (!$qry) {
				$err = "Auto Delivery: Could not update stats table for delivery of "
					. "order ID " . $ord . ": " . mysqli_error($conn);
				trigger_error($err);
			} // end of statistics update
		} // end of good email.
	} // end of able to add delivery record.
}

// If a failure occurred before sending the payment email, send the customer an
//	acknowledgement email.
// (That step is bypassed for CAInfo and Occupancy reports on adiOnlinePayment.)
if ($action == "ack") {
	// Get the HistID:
	$sql = 'SELECT hist_id FROM orders_history '
		.  'WHERE hist_ord_id = ' . $ord_id . ' AND hist_action = "Entered"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to retrieve HistID for Ack email.  Order "
			. "number was " . $ord_id . ".  CUSTOMER HAS NOT RECEIVED A "
			. "CONFIRMATION FOR THIS ORDER!");

	} else {
		$row = mysqli_fetch_row($qry);
		$txt = SendEmail("Ack", $row[0]);
		if ($txt != "Success!") {
			$err = "Send of acknowledgement email failed for order " . $ord_id
				. ". SendEmail() returned '" . $txt . "'.  CUSTOMER HAS NOT RECEIVED A "
				. "CONFIRMATION FOR THIS ORDER!";
			trigger_error($err);
		}
	}
	// Make order Rush to get problem resolved quickly.
	$sql = "UPDATE orders SET ord_rush = 'Y' WHERE ord_id = " . $ord_id;
	$qry = mysqli_query($conn, $sql);

	$action = "close";
}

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



<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Cache-control" content="no-cache">

<title>Preparing Order</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>
<body>
<div class="container">
<form name="adiAutoDelivery" action="adiAutoDelivery.php" method="post">

<input type="hidden" name="action" id="action" 	value="<?php echo $action;?>" />
<input type="hidden" name="ord" 	id="ord" 	value="<?php echo $ord;?>" />


<?php PageHeader("Finalizing Order"); ?>

<script type="text/javascript">

var actn = "<?php echo $action;?>";

if (actn == "close") {
	var txt = "Management must review the data for this report before it can be delivered.\n"
		+	"You will receive an email with your report attached as soon as that is done.\n\n";
	alert(txt);
	window.location.replace('adiMain.php');
}

if (actn == "success") {
	var txt = "The charge to your card was successful. A receipt and your order have been sent via email.";
	alert(txt);
	window.location.replace('adiMain.php');
}
</script>

<div style="width:100%; text-align:center">
	<p class="largerblue" style="margin-top:10px">Finalizing your order...</p>
	<p id="graphic"><img src="../../images/wait1.gif" alt="Working.." /></p>
	<p id="patient" class="adiblue" style="font-weight:bold">This could take a few seconds, so be patient.</p>
	<p id="noclose" style="color:red">&nbsp;<br><b>Please do not close this window!</b></p>
	<p id="msg">Checking your order...</p>
</div>

<script type="text/javascript">
	var ord = "<?php echo $ord_id;?>";
	var actn = document.getElementById('action').value;
	var txt = '';

	document.getElementById('msg').style.display = "none";

	if (actn == "report") {
		actn = '';
	 	document.getElementById('msg').innerHTML = "Generating report...";
		document.getElementById('msg').style.display = "";
		var xmlhttp;
		xmlhttp = new XMLHttpRequest();
		xmlhttp.open("GET","ajax_report_generator.php?ord=" + ord, false);
		xmlhttp.send();
		txt = trim(xmlhttp.responseText);
	    if (txt == "success") {
			actn = "bill";
		} else {
			actn = "ack";
		}
	}

	if (actn == "bill")		document.getElementById('msg').innerHTML = "Processing payment...";
	if (actn == "ack")		document.getElementById('msg').innerHTML = "Sending acknowledgement...";

	document.getElementById('action').value = actn;
	if (actn > '') {
		document.adiAutoDelivery.submit();
	}

</script>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
