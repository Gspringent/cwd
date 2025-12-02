<?php
include_once("adiInclude.php");
include_once("adiIncludeEmails.php");
include_once("adiIncludeInspEmails.php");

SessionSet(false, "adiNewOrder4");

/*
	This page allows user public user to confirm purchase.  
	NO CHANGES TO THE RECORD ARE DONE ON THIS PAGE.

	2024-08-11 - Removed references to ADI.
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))			die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))		die("NewOrder4: Restricted access.");
if ($_SESSION['sn_order'] != -1) 			die("You have reached NewOrder4 in error.  Please contact Tech Support.");

if (!isset($_SESSION['sn_user_id'])) 		die("No user ID in session.");
if (!$_SESSION['sn_user_id'] > 0)			die("Invalid user ID.");

// Get/Set session vars.
$ut = $_SESSION['sn_user_type'];
$un	= $_SESSION['sn_user_id'];
$_SESSION['sn_new_order'] = "Y";
$_SESSION['sn_order'] = -1;

if ($ut != "Public User") {
	// this is a client user/admin.
	// Client users should not be on this page but, if they end up here, this redirects them.
	header("location: adiNewOrder5.php");
}

// This allows us or Client to complete an unfinished order for a customer. 
if (isset($_SESSION['sn_new_order_user']) && $_SESSION['sn_new_order_user'] > 0) {
	$user = $_SESSION['sn_new_order_user'];
} else {
	$user = $un;
}

$ord_entered_by = $user;

$camname = "";
$assnname = "";

$err = '';
$lnk = '';
$rtn = '';
$msg = '';
$action = NullPost('action');

// Initialize to prevent PHP errors from posting unnecesarily.
$ord_payment_method = '';

$conn = ConnectDB();

// Get the data.
$sql = "SELECT orders_temp.*, products.*, "
	 . "cam.cam_id, cam.cam_code, cam.cam_name, cam.cam_type, "
	 . "ca1.ca_name, ca1.ca_inspections_enable, "
	 . "ca2.ca_rules_changes_int, ca8.ca_closing_xfer_link, "
	 . "addendums.*, lender_forms.*, lender_uploads.* "
	 . "FROM orders_temp "
	 . "INNER JOIN products ON orders_temp.ord_prod_id = products.prod_id "
	 . "INNER JOIN cam ON orders_temp.ord_cam = cam.cam_id "
	 . "INNER JOIN ca1 ON orders_temp.ord_ca = ca1.ca_id "
	 . "INNER JOIN ca2 ON orders_temp.ord_ca = ca2.ca_id "
	 . "INNER JOIN ca8 ON orders_temp.ord_ca = ca8.ca_id "
	 . "LEFT JOIN addendums ON orders_temp.ord_adden_id = addendums.adden_id "
	 . "LEFT JOIN lender_forms ON orders_temp.ord_lender_id = lender_forms.lender_id "
	 . "LEFT JOIN lender_uploads ON orders_temp.ord_entered_by = lender_uploads.uploads_user "
	 . "WHERE orders_temp.ord_entered_by = " . $user
	 . " AND (uploads_ord IS NULL OR uploads_ord = -1)";
	 
$qry = mysqli_query($conn, $sql);

if (!$qry) {
	trigger_error("Failed retrieving order info:\n  "
		 . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
	$err = "Unable to retrieve order info.  Please try completing your order later.  If the "
		 . "problem persists, contact Tech Support at (877) 278-5188.";
		 
} elseif (mysqli_num_rows($qry) > 0) {
	$row = mysqli_fetch_assoc($qry);
	$row = ReadPrep($row);
	extract($row);
	$camname = HTMLPrep($cam_name);
	$assnname = HTMLPrep($ca_name);
	mysqli_free_result($qry);
		
} else {

	$err = "No incomplete order information found. Please begin a new order.";
	trigger_error("No temp record returned for new order being entered by "
		. $ord_entered_by);
	mysqli_free_result($qry);
}

if ($err == '') {
	// Format home address for display.
	$addr = trim($ord_home_house . " " . $ord_home_street);
	if ($ord_home_unit > '') $addr .= " #" . $ord_home_unit;
	if ($ord_home_city > '') $csz = $ord_home_city;
	else $csz = '';
	if ($csz > '') $csz .= ", ";
	$csz .= $ord_home_state;
	$csz = trim($csz . "  " . $ord_home_zip);
	
	// Format product name for display.
	if ($ord_lender_id < 0)			$txt = '';
	elseif ($ord_lender_id == 0) 	$txt = "Manual";
	else 							$txt = "Automated";
	$report_name = BuildProductName($prod_display_name, $adden_name, 
		$lender_name, $uploads_bank, $ord_update_for, $txt);
}

// problems with missing payment method are trapped here.
if ($err == '' && $action == "continue" && !$ord_payment_method > '') {
	$action = "dataerror";
}

if ($err == '' && $action == "continue") {
	$success = AddNewOrder($ord_entered_by);
	if ($success == "Failed") {
		$err = $_SESSION['sn_error']; 
	} else {
		// Wrap up.
		$ord_id = $_SESSION['sn_order'];
		$_SESSION['sn_new_order'] = "N";
		
		// Get the HistID:
		$sql = 'SELECT hist_id FROM orders_history '
			.  'WHERE hist_ord_id = ' . $ord_id . ' AND hist_action = "Entered"';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed to retrieve HistID for Ack email: "
				. mysqli_error($conn) .  "  SQL: " . $sql);
			$msg = "Your order has been entered but we were unable to send you an "
				. "acknowledgement email.  Please contact Customer Service at "
				. "(877) 278-5188 and advise them of the order number, "
				. $ord_id . ". They will be happy to send you one.";
				
		} elseif (mysqli_num_rows($qry) == 0) {
			mysqli_free_result($qry);
			trigger_error("No HistID returned for Ack email:\n  SQL: " . $sql);
			$msg = "Your order has been entered but we were unable to send you an "
				. "acknowledgement email.  Please contact Customer Service at "
				. "(877) 278-5188 and advise them of the order number, "
				. $ord_id . ". They will be happy to send you one.";
		
		} else {
			$row = mysqli_fetch_row($qry);
			$hist = $row[0];
			mysqli_free_result($qry);
			
			// Send the Ack email.
			$rtn = SendEmail("Ack", $hist);
			if ($rtn == "Success!") {
				$rtn = '';	// this is tested by javascript, below.
			} else {
				trigger_error("Send of Ack email failed for order " 
					. $ord_id . ". SendEmail() returned " . $rtn);
				$msg = "Your order has been entered but we were unable to send an "
					. "acknowledgement email.  Please contact Customer Service at "
					. "(877) 278-5188 and advise them of the order number, "
					. $ord_id . ". They will be happy to send you one.";
			}
		} // end of good query for HistID.
		
		// If inspector assigned, send them an email.
		//	CMG does NOT want assignment emails!
		if ($ord_cam != 492) {
			if (isset($_SESSION['sn_insp']) && $_SESSION['sn_insp'] > 0
			&& isset($_SESSION['sn_inspector']) && $_SESSION['sn_inspector'] > 0) {
				$txt = SendInspEmail("assign", $_SESSION['sn_insp']);
				if ($txt > '') {
					trigger_error("Failed when sending inspection assignment "
						. "email for new order " . $ord_id . ". Error was " . $txt);
				}
			} // end of inspection was assigned.
		} // end of cam not 492.
			
		if (OnlinePayment($ord_payment_method) && $ord_payment_received == "N" 
				&& $ord_3rd_party_pmt == "N") { 
			$action = "goto";
			$lnk = "adiPaymentTerms.php?new=Y";
			setcookie('cc_test', 'terms', time()+3600, "/");
		} else {
			$action = "finished";
			$lnk = "adiMain.php";
		}		
			
	} // end of success for adding new order.
} // end of action = continue.

if ($action == "cancel") {
	// Delete the temp record.
	$sql = "DELETE FROM orders_temp WHERE ord_entered_by = " . $ord_entered_by;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) trigger_error("Failed deleting record from orders_temp: " 
		. mysqli_error($conn));
	
	// Remove any manual form and data.  Set session var.
	RemoveManualLenderForm($conn, $cam_code, $ord_ca, $ord_entered_by);

	// Delete any existing HUD record.
	$sql = "DELETE FROM lender_hud_data "
		.	"WHERE HUD_ord = -1 AND HUD_entered_by = " . $ord_entered_by;
	$qry = mysqli_query($conn, $sql);
	
	$action = "goto";
	$lnk = "adiMain.php";
}

if ($action == "keep") {
	$action = "goto";
	$lnk = "adiMain.php";
}
if ($action == "newhome") {
	$action = "goto";
	$lnk = "adiNewOrder1.php";
}
if ($action == "newreport") {
	$action = "goto";
	$lnk = "adiNewOrder2.php";
}
if ($action == "options") {
	$action = "goto";
	$lnk = "adiNewOrder3.php";
}

mysqli_close($conn);

if ($err > '') $_SESSION['sn_new_order'] = "N";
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

<title>Charges Summary</title>
<style>
	p.head {margin-bottom:6px;}
	p.next {margin-top:6px;}
</style>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>
<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";

//alert("action=" + actn);

if (actn == "finished") {	// This is only used for Public Users not paying by credit card.

	var esc = "<?php if ($ord_payment_method == "At Closing") echo 'Y'; else echo 'N';?>";
	var rtn = "<?php echo $rtn;?>";
	
	if (rtn == '') {
		var txt = "Your new order has been entered.  You should receive an Acknowledgement by email. \n";
	} else {
		var txt = "Your new order has been entered but we were unable to send an Acknowledgement by email. \n"
				+ "Please contact Tech Support and provide them with the following message: \n" + rtn + "\n";
	}
	txt = txt + "\n";
	
	var pmtmeth = "<?php echo $ord_payment_method;?>";
	if (esc == "N" && !(pmtmeth == "(No Charge)") ) {
		txt = txt + 'Remember: Payment must be received in 7 days or this order will be automatically cancelled.\n';
	}
	
	alert(txt);
	actn = "goto";
}

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

if (actn == "dataerror") {
	var txt = "There is important information missing from the data for this order. "
			+ "When you click OK, we will return you to the Order Options page.  Once "
			+ "there, please review all of the options to be sure that everything is "
			+ "complete.\n\n"
			+ "If you see this message when you come back here again, you should should "
			+ "copy down the information below, click Cancel to this message, then contact "
			+ "Tech Support (877) 278-5188 for assistance.\n\n"
			+ "When you call or email, please provide Tech Support with the following:\n"
			+ "  New Order 4: Missing payment method for order by user <?php echo $ord_entered_by;?>.\n"
			+ "  Order record not added.\n";
			
	if (confirm(txt)) {
		SubmitIt('options')	
	} else {
		SubmitIt('keep');
	}
}

function Cancelled()
{
	var msg = "Are you sure that you want to abandon this order?  Click 'OK' to quit now or 'Cancel' to stay on this page.";
	if (confirm(msg)) {
		SubmitIt('cancel');
	}
}

function ChangedAvail()
{
	var avail = RadioGet(document.adiNewOrder4['cardavail']);
	if (avail == 'N') {
		document.getElementById('cmdContinue').value = "Enter Order";
	} else {
		document.getElementById('cmdContinue').value = "Check Out ->";
	}
}

function Continue()
{
	document.getElementById('waitbox').focus();
	document.getElementById('cmdContinue').disabled = true;
	var meth = "<?php if (OnlinePayment($ord_payment_method)) echo "Y"; else echo "N";?>";
	if (meth == "N") {
		document.getElementById('regMsg').style.display = "none";
		document.getElementById('goMsgRow').style.display = "";
	}
	SubmitIt('continue');
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiNewOrder4);
	document.adiNewOrder4.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
</style>

</head>
<body>
<div class="container">
<form name="adiNewOrder4" action="adiNewOrder4.php" method="post">

<?php 
PageHeader('New Order - Step 4<br>Confirm Purchase');
if ($err > '') { 
	$err = '<br>' . $err . '<br><br>'
		. '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
	echo $err;
	die();
} ?>


<input type="hidden" name="action" 	id="action"		value="<?php echo $action;?>" />

<table style="width:99%">
    <tr><td colspan="2" style="height:15px"></td></tr>
    <tr>
    	<td style="vertical-align:top">
        	<table>
            	<tr id="CAMRow">
                    <td style="width:5px">&nbsp;</td>
                    <td style="width:150px"><?php
                    	if ($cam_type == "C") 	echo "Collection Agency:";
                    	else echo "Management Firm:";?>
                    </td>
			        <td><b><?php echo $camname;?></b></td>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                    <td>Association Name:</td>
                    <td><b><?php echo $assnname;?></b></td>
               </tr>
               <tr>
                    <td>&nbsp;</td>
                    <td>Home Address:</td>
                    <td><b><?php echo $addr;?></b></td>
                    <td>&nbsp;</td>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                    <td>City/State/Zip:</td>
                    <td colspan="2"><b><?php echo $csz;?></b></td>
                </tr>
                
<?php 
	if ($prod_seller_info != "N") {
		if ($ord_seller_name > '') {	?>
                <tr>
                    <td>&nbsp;</td>
                    <td>Seller(s):</td>
                    <td colspan="2"><b><?php echo $ord_seller_name;?></b></td>
                </tr><?php
		}
	} ?>
			</table>
        </td>
        <td style="text-align:right; vertical-align:top">
        	<table style="border-width:1px">
            	<tr><td style="text-align:left"><a href="javascript: Cancelled()">Cancel This Order</a></td></tr>            	
            	<tr><td style="text-align:left"><a href="javascript: SubmitIt('keep')">Finish This Order Later</a></td></tr>
            	<tr><td style="height:8px"></td></tr><?php						
				if (!$ord_update_for > '') { ?>
                    <tr><td style="text-align:left">
                        <a href="javascript: SubmitIt('newhome')">Change Home/Association</a>
                    </td></tr> 
        			<tr><td style="text-align:left">
                    	<a href="javascript: SubmitIt('newreport')">Change Report Type</a>
                    </td></tr><?php
				} ?>
	  			<tr><td style="text-align:left"><a href="javascript: SubmitIt('options')">Change Order Options</a></td></tr>
   			</table>
        </td>
    </tr>         
</table>

<p class="adiblue" style="text-align:center"><b>
	Verify your selections and charges, then click the button below.</b><?php
	if (OnlinePayment($ord_payment_method) && $ord_payment_received == "N" && $ord_3rd_party_pmt == "N") { ?>
		<br><br><span style="color:red">
        <b>There is a 10-minute limit to enter the credit card information, so please be<br>sure that you have it available before clicking &quot;Check Out&quot;.</b></span><?php
	} ?>
</p>

<table>
	<tr><td colspan="4" class="adiblue" style="height:30px; vertical-align:top; font-size:larger"><b><?php echo $report_name;?></b></td></tr>
	<tr><td colspan="4" class="adiblue" style="height:25px; vertical-align:top; font-size:larger"><b>Summary of Charges</b></td></tr>
    <tr>
    	<td style="width:10px">&nbsp;</td>
        <td style="width:150px">Report Fee</td>
        <td style="width:100px; text-align:right"><?php echo '$' . number_format($ord_fee_report + $ord_fee_lender, 2);?></td>
        <td>&nbsp;</td>
    </tr>
    
<?php
	if ($ord_fee_inspection > 0 || $prod_inspections_enable == "I") { ?>
    <tr><td>&nbsp;</td><td>Inspection Fee</td><?php
		if ($ord_fee_inspection > 0) { ?>
			<td style="text-align:right"><?php echo number_format($ord_fee_inspection, 2);
		} else { ?>
			<td style="text-align:center">(Included)<?php
		} ?></td></tr><?php		
	} ?> 
               
<?php		if ($ord_fee_rush > 0) { ?>
    <tr><td>&nbsp;</td><td>Rush Processing</td><td style="text-align:right"><?php echo number_format($ord_fee_rush, 2);?></td></tr>
<?php		} ?>                
<?php		if ($ord_fee_payment > 0) { ?>
    <tr><td style="padding-right:5px">&nbsp;</td><td>
<?php			if ($ord_cam == 6 && $ord_report_type == "Disclosure") echo "Processing Fee";
				elseif (OnlinePayment($ord_payment_method)) echo "Convenience Fee";
    			elseif ($ord_payment_method == "At Closing") echo "Payment After Closing";
    			else echo "Payment by " . $ord_payment_method; ?>
    </td><td style="text-align:right"><?php echo number_format($ord_fee_payment, 2);?></td></tr>
<?php		} ?>                
<?php		if ($ord_fee_printing > 0) { ?>
    <tr><td>&nbsp;</td><td>Printing Fee</td><td style="text-align:right"><?php echo number_format($ord_fee_printing, 2);?></td></tr>
<?php		} ?>                
<?php		if ($ord_fee_handling > 0) { ?>
    <tr><td>&nbsp;</td><td>Handling Charge</td><td style="text-align:right"><?php echo number_format($ord_fee_handling, 2);?></td></tr>
<?php		} ?>                
<?php		if ($ord_fee_shipping > 0) { ?>
    <tr><td>&nbsp;</td><td>Estimated Shipping</td><td style="text-align:right"><?php echo number_format($ord_fee_shipping, 2);?></td></tr>
<?php		} ?>  
<?php		$tax = $ord_fee_tax_state + $ord_fee_tax_county + $ord_fee_tax_local + $ord_fee_tax_fed;
if ($tax > 0) { ?>
    <tr><td>&nbsp;</td><td>Sales Tax</td><td style="text-align:right"><?php echo number_format($tax, 2);?></td></tr>
<?php		} ?>  
    <tr style="vertical-align:bottom">
    	<td>&nbsp;</td>
        <td style="height:25px"><b>Total Charges</b></td>
        <td style="text-align:right; border-top: 1px solid;"><b>$<?php echo number_format($ord_fee_total, 2);?></b></td>
    </tr>
    
    <tr id="cardavailRow">
		<td>&nbsp;</td>
        <td colspan="3" style="padding-top:15px">
        	<input type="radio" name="cardavail" id="cardavail" value="Y" onclick="ChangedAvail()" 
				<?php if ($ord_3rd_party_pmt == 'N') echo ' checked';?> />&nbsp;&nbsp;
				I have the credit card available now.<br>
 
        	<input type="radio" name="cardavail" id="cardavail" value="N" onclick="ChangedAvail()" 
				<?php if ($ord_3rd_party_pmt != 'N') echo ' checked';?> />&nbsp;&nbsp;
				Please email a link to use to make payment.
        </td>
	</tr>
</table>

<table style="width:99%">
	<tr id="regMsg">
    	<td style="height:50px; text-align:center">
        	Click the button below to continue.
        </td>
    </tr>   
	<tr id="goMsgRow">
    	<td style="height:50px; text-align:center; color:red"><b>
        	Please wait while we process your order...</b>
        </td>
    </tr>   
	<tr>
    	<td style="text-align:center">
        	<input type="button" id="cmdContinue" onclick="javascript: Continue()" 
            	value="Enter Order" />
        </td>
    </tr>
    <tr>
    	<td style="height:5px">
        	<input type="text" size="1" id="waitbox" style="border:none; font-size:1pt" />
        </td>
    </tr>
</table>    

<script type="text/javascript">

// Initialize form.
	var camtype = "<?php echo $cam_type;?>";
	var clntuser = "<?php if ($snusercam > 0) echo 'Y'; else echo 'N';?>";
	if (clntuser == "Y" || camtype == "I") document.getElementById('CAMRow').style.display = "none";

	document.getElementById('goMsgRow').style.display = "none";
	
	var meth = "<?php echo $ord_payment_method;?>";
	var third = "<?php echo $ord_3rd_party_pmt;?>";
	if (meth == "Credit Card") {
		if (third == "Y") {
			document.getElementById('cardavailRow').style.display = "";
			document.getElementById('cmdContinue').value = "Enter Order";
		} else {
			document.getElementById('cardavailRow').style.display = "none";
			document.getElementById('cmdContinue').value = "Check Out ->";
		}
	} else {
		document.getElementById('cardavailRow').style.display = "none";
		document.getElementById('cmdContinue').value = "Enter Order";
	}
	
</script>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
