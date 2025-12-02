<?php
include_once("adiInclude.php");
SessionSet(false, "adiNewOrder2b");

/*
	This page allows the entry of the 3 special barcode fields for Quicken Loans form.
	
	2024-08-11 - Removed references to ADI.
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))			die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))		die("NewOrder: Restricted access.");
if ($_SESSION['sn_order'] != -1) 			die("You have reached NewOrder2a in error.  Please contact Tech Support.");

// Get/Set session vars.
$ut = $_SESSION['sn_user_type'];
$un	= $_SESSION['sn_user_id'];
$_SESSION['sn_new_order'] = "Y";
$_SESSION['sn_order'] = -1;

// This allows us or Client to complete an unfinished order for a customer. 
if (isset($_SESSION['sn_new_order_user']) && $_SESSION['sn_new_order_user'] > 0) {
	$user = $_SESSION['sn_new_order_user'];
} else {
	$user = $un;
}

$ord_entered_by = $user;

// $err is fatal - back to main menu
// $msg creates pop-up that shows when page loads.

$err = '';
$msg = '';
$lnk = '';
$code = '';

// defaults
$addr = '';
$csz = '';
$formfile = '';

$bc1 	= NullPost('bc1');
$bc2 	= NullPost('bc2');
$bc3 	= NullPost('bc3');
$action = NullPost('action');

$conn = ConnectDB();

// Get order data from orders_temp.
$sql = "SELECT * FROM orders_temp WHERE ord_entered_by = " . $user;
$qry = mysqli_query($conn, $sql);

if (!$qry) {
	trigger_error("Unable to retrieve order info: " . mysqli_error($conn) . '  SQL: ' . $sql);
	$err = "Unable to retrieve order info.  Please try completing your order later.  If the "
		 . "problem persists, contact Tech Support.";
		 
} elseif (mysqli_num_rows($qry) == 0) {
	$err = "No incomplete order information found.  Please begin a new order.";
	mysqli_free_result($qry);
	
} else {
	$row = mysqli_fetch_assoc($qry);
	extract($row);
	mysqli_free_result($qry);
	
	// load the special fields, if already there.
	if ($ord_lender_spcl_data > '') {
		$a = explode("|", $ord_lender_spcl_data);
		if (count($a) > 0)	$bc1 = $a[0];
		if (count($a) > 1) 	$bc2 = $a[1];
		if (count($a) == 3) $bc3 = $a[2];
	} 
}

// Clent & CA data.  Load prices for manual and custom lender forms.
if ($err == '') {
	$sql= "SELECT cam.cam_id, cam.cam_code, cam.cam_name, cam.cam_alias, ca1.ca_name "
		. "FROM cam LEFT JOIN ca1 ON cam.cam_id = ca1.ca_cam "
		. "WHERE cam_id = " . $ord_cam . " AND ca_id = " . $ord_ca;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Unable to retrieve supplemental info: " . mysqli_error($conn) . '  SQL: ' . $sql);
		$err = "Unable to retrieve needed info.  Please try completing your order later.  If the "
			 . "problem persists, contact Tech Support.";
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		$camname = HTMLPrep($cam_name);
		$assnname = HTMLPrep($ca_name);
	}
}

// Format home address for display.
if ($err == '') {
	$addr = trim($ord_home_house . " " . $ord_home_street);
	if ($ord_home_unit > '') $addr .= " #" . $ord_home_unit;
	if ($ord_home_city > '') $csz = $ord_home_city;
	else $csz = '';
	if ($csz > '') $csz .= ", ";
	$csz .= $ord_home_state;
	$csz = trim($csz . "  " . $ord_home_zip);
}

if ($err == '' && $action == "continue") {
	// validate input (already done by JS, but this is a final test.
	if (strlen($bc1) != 10 || !is_number($bc1)) {
		$msg .= "\\nThe code from the lower left must be 10 numeric characters.";
		$action = "";
	} 
	if (strlen($bc2) != 4 || !is_number($bc2)) {
		$msg .= "\\nThe code on the left under the barcode must be 4 numeric characters.";
		$action = "";
	} 
	if (strlen($bc3) != 3 || !is_number($bc3)) {
		$msg .= "\\nThe code on the right under the barcode must be 3 numeric characters.";
		$action = "";
	}
}

if ($err == '' && $action == 'continue') {
	$code = $bc1 . '|' . $bc2 . '|' . $bc3;
		
	$sql = "UPDATE orders_temp SET "
		 . 'ord_lender_spcl_data = "' . $code . '" '
		 . "WHERE ord_entered_by = " . $ord_entered_by;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed when updating order with Quicken data: " 
			. mysqli_error($conn) . '  SQL: ' . $sql);
		$err = "Failed when updating your order information. Please contact Tech Support.";
		$action = '';
		
	} else {
		$lnk = "adiNewOrder3.php";
		$action = "goto";
//		$msg = $code;
	} // end of action type tests
} // end of action = continue

if ($err == '' && $action == "delete") {
	// Reset session var.
	$_SESSION['sn_new_order'] = "N";
	
	// Delete the orders_temp record.
	$sql = "DELETE FROM orders_temp WHERE ord_entered_by = " . $ord_entered_by;
	$qry = mysqli_query($conn, $sql);
			
	// Go to main page.
	$action = 'goto';
	$lnk = "adiMain.php";
}

if ($err == '' && $action == "keep") {
	$_SESSION['sn_new_order'] = "N";
	$action = 'goto';
	$lnk = "adiMain.php";
}

if ($err == '' && $action == "newreport") {
	$action = 'goto';
	$lnk = "adiNewOrder2.php";
}

mysqli_close($conn);

if ($err > "") $_SESSION['sn_new_order'] = "N";
$sn_user_cam = $_SESSION['sn_user_cam'];	// used below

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

<title>Quicken Loans Barcode</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var msg = "<?php echo $msg;?>";
if (msg > '') alert(msg);

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function Cancelled()
{
	var msg = "Are you sure that you want to abandon this order?  "
			+ "Click 'OK' to quit now or 'Cancel' to stay on this page.";
	if (confirm(msg)) {
		SubmitIt('delete');
	}
}

function ChangedBC()
{
	document.getElementById('bc1').focus();
	document.getElementById('cmdContinue').disabled = true;
	
	var bc1 = true;
	var bc2 = true;
	var bc3 = true;
	var bad = false;
	var chars = 0;
	var val = "";
	
	for (x=1; x<4; x++) {
		ctl = document.getElementById('bc' + x);
		ctl.style.backgroundColor = "yellow";
		val = ctl.value;

		if (val.length > 0) {
			if (val.length == ctl.maxLength && IsNumeric(val) ) {
				if (x == 1) {
					if (val == "0000000000" || val == "1111111111" || val == "2222222222" ||
						val == "3333333333" || val == "4444444444" || val == "5555555555" ||
						val == "6666666666" || val == "7777777777" || val == "8888888888" ||
						val == "9999999999" || val == "1234567890" || val == "0123456789" ||
					 	val == "9876543210" || val == "0987654321") {
						bad = true;
					}
				} else if (x == 2) {
					if (val == "0000" || val == "1111" || val == "2222" ||
						val == "3333" || val == "4444" || val == "5555" ||
						val == "6666" || val == "7777" || val == "8888" ||
						val == "9999" || val == "1234" || val == "0123" ||
					 	val == "9876" || val == "4321") {
						bad = true;
					}
				} else if (x == 3) {
					if (val == "000" || val == "111" || val == "222" ||
						val == "333" || val == "444" || val == "555" ||
						val == "666" || val == "777" || val == "888" ||
						val == "999" || val == "123" || val == "012" ||
					 	val == "987" || val == "321") {
						bad = true;
					}
				}
				if (bad) {
					alert("The number you entered is NOT valid!\n\n"
						+ "Please see the instructions on this page regarding the "
						+ "importance of these numbers being accurate.\n\n"
						+ "If you do not have the information needed at this time "
						+ "please wait until it is available to complete your order.");
					ctl.value = "";
					break;
					
				} else {	
					ctl.style.backgroundColor = "white";
					eval("bc" + x + " = false");
				}
					
			} else {
				// either wrong length or not numeric
				chars = ctl.maxLength;
			} // end of len & numeric tests
			
		} else {
			ctl.style.backgroundColor = "lightblue";
			
		} // end of len > 0
	}
	
	if (chars > 0) {
		alert("This field must have " + chars + " numeric characters.");
	}
	
	if (bc1 || bc2 || bc3) {
		return;
	}
	document.getElementById('cmdContinue').disabled = false;
	document.getElementById('cmdContinue').focus();
}

function LenTest(c)
{
	ctl = document.getElementById('bc' + c);
	max = ctl.maxLength;
	if (ctl.value.length == max) {
		ChangedBC();
	}
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiNewOrder2b);
	document.adiNewOrder2b.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">
<style>
	li { padding-bottom:10px }
</style>

</head>
<body>
<div class="container">
<form enctype="multipart/form-data" name="adiNewOrder2b" action="adiNewOrder2b.php" method="post">
<input type="hidden" name="MAX_FILE_SIZE" value="<?php echo 10 * 1024 * 1024;?>" />

<input type="hidden" name="action" id="action" value="<?php echo $action;?>" />

<?php PageHeader('New Order - Quicken Loans');?>

<?php
	if ($err > '') {
		echo '<br>' . $err . '<br><br>';
		echo '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
		die();
	}
?>

<table style="width:99%; border-style:none">
    <tr><td colspan="2" style="height:15px"></td></tr>
    <tr>
    	<td>
        	<table style="border-style:none; margin-left:10px">
            	<tr id="CAMRow">
                    <td style="width:150px">
                    	Ordering From:
                    </td>
			        <td><b><?php echo $camname;?></b></td>
                </tr>
                <tr>
                    <td>Association Name:</td>
                    <td><b><?php echo $assnname;?></b></td>
                </tr>
                <tr>
                    <td>Home Address:</td>
                    <td><b><?php echo $addr;?></b></td>
                </tr>
                <tr>
                    <td>City/State/Zip:</td>
                    <td colspan="2"><b><?php echo $csz;?></b></td>
                </tr>
			</table>
        </td>
        <td style="vertical-align:top">
        	<table style="border-style:none; float:right">
            	<tr><td style="text-align:left; padding-bottom:5px">
            		<a href="javascript: Cancelled()">Cancel This Order</a>
            	</td></tr>            	
            	<tr><td style="text-align:left; padding-bottom:5px">
            		<a href="javascript: SubmitIt('keep')">Finish This Order Later</a>
            	</td></tr>
        		<tr><td style="text-align:left">
        			<a href="javascript: SubmitIt('newreport')">Change Report Type</a>
        		</td></tr>
   			</table>
        </td>
    </tr>         
</table>

<table style="border-style:none; margin-top:15px; margin-left:auto; margin-right:auto">
	<tr>
    	<td style="text-align:center;font-size:24px;color:red">
    		<b>Quicken Loans Lender Form</b>
        </td>
    </tr>
    <tr>
    	<td class="adiblue" style="padding-top:20px; font-size:115%; text-align:center">
    		<b>Your Quicken Loans Lender Form will be completed electronically.</b>
    	</td>
    </tr>
     <tr>
    	<td style="padding-top:15px">
    		In order to do so, you must provide the following information <u>exactly as it appears at the bottom of <b>page 1</b></u> of the Quicken form <b><u>for this applicant</u></b>:
    	</td>
    </tr>
   <tr>
    	<td style="padding-top:10px; padding-left:30px">
    		In Box #1 below - Enter the 10-digit number as it appears on the bottom left of page 1 <u>for this applicant</u>.
    	</td>
    </tr>
   <tr>
     	<td style="padding-top:10px; padding-left:30px">
    		In Box #2 below - Enter the 4-digit number as it appears under the barcode on page 1 <u>for this applicant</u>.
    	</td>
    </tr>
   <tr>
    	<td style="padding-top:10px; padding-left:30px">
    		In Box #3 below - Enter the 3-digit number as it appears under the barcode on page 1 <u>for this applicant</u>.
    	</td>
    </tr>
   <tr>
    	<td style="padding-top:10px">
    		<b>Do <u>NOT</u></b> enter &quot;dummy&quot; information like the numbers in the examples above the boxes!<br>
    	</td>
    </tr>
   <tr>
    	<td style="padding-top:10px">
    		<b>Do <u>NOT</u></b> enter numbers from another applicant's lender form!
    	</td>
    </tr>
   <tr>
    	<td style="padding-top:10px">
    		Entering inaccurate information could cause the loan for this applicant to be delayed or rejected.
    	</td>
    </tr>
</table>

<div style="margin-top:10px; margin-left:auto; margin-right:auto; position:relative; height:175px; width:1000px; 
	background-image:url('../images/Quicken_Loans_Barcode.gif'); 
    background-size:100%; background-position:left top; background-color:rgb(#a00000)">
	<input type="text" name="bc1" id="bc1" style="position:absolute; left:180px; top:100px; font-size:110%"
		size="10" value="<?php echo $bc1;?>" maxLength="10" 
		onchange="ChangedBC()" />
	<span style="position:absolute; left:220px; top:130px; font-size:80%">
		<b>Box #1</b>
	</span>
	<span style="position:absolute; left:315px; top:105px; font-size:80%">
		&larr; This is <u>NOT</u> the loan number.
	</span>
	<input type="text" name="bc2" id="bc2" style="position:absolute; left:645px; top:125px; font-size:110%"
		size="3" value="<?php echo $bc2;?>" maxLength="4" 
		onchange="ChangedBC()" />
	<span style="position:absolute; left:657px; top:152px; font-size:80%">
		<b>Box #2</b>
	</span>
	<input type="text" name="bc3" id="bc3" style="position:absolute; left:800px; top:125px; font-size:110%"
		size="2" value="<?php echo $bc3;?>" maxLength="3" 
		onchange="ChangedBC()" />
	<span style="position:absolute; left:810px; top:153px; font-size:80%">
		<b>Box #3</b>
	</span>
</div>

<p style="text-align:center">
	<input type="button" name="cmdContinue" id="cmdContinue" onclick="javascript: SubmitIt('continue')" 
    	value="Continue &gt;&gt;" />
</p>    

<script type="text/javascript">
// Initialize Form
	var clntuser = "<?php if ($sn_user_cam > 0) echo 'Y'; else echo 'N';?>";
	if (clntuser == "Y") document.getElementById('CAMRow').style.display = "none";
	ChangedBC();
	
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
