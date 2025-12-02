<?php
include_once("adiInclude.php");
SessionSet(false, "adiAdminFeeClose");

/*
	This page allows a user to flag the admin fee info in an order as paid or "never closed".
	
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2017-08-02
		SessionSet already there. Verified/fixed all window.location.replace.
		Removed	all SessionLink due to using global $sid.
	2017-07-03
		Added SessionLink to lnk.
	2017-06-13
		PHP var $sid not found, causing JavaScript error in function. 
		Changed session_start to SetSession.
	2017-04-18
		Added sid to link that changes order displayed.
	2017-03-21
		Bruce checked for PHP 7 changes.  None needed.
	2016-02-27
		Added logic to change messages and hide info if the order had no Admin Fee.
		History and Notes will show different message.
	2016-02-21
		Added field for check number.  That data is added to the history record.
	2015-09-11
		Show all orders for the home (not just ones with closing info) in the list.
		Added link/logic to switch orders for applying payment.
		Added logic to hide all other orders where the payment for the order has been received.
	2015-09-10
		Updated mysql_ commands.
	2015-06-23
		Added session_write_close().
	2015-04-23 14:04:59
		Processed by HTML_to_CSS.
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))			die("Session expired.  Please close browser and log in again.");

if (!isset($_SESSION['sn_user_type']))		die("Admin Fees: Restricted access.");

// Get session vars.
$ut 		= $_SESSION['sn_user_type'];
$un			= $_SESSION['sn_user_id'];
$ord		= $_SESSION['sn_order'];

// Instantiate variables.
$err 		= '';
$msg 		= '';
$lnk		= '';
$action 	= '';
$postDate	= '';
$ckNum		= '';
$report_name = '';
$home_addr 	= '';
$home_csz	= '';

$conn = ConnectDB();

$action 	= NullPost('action');
$postDate 	= NullPost('postDate', date('M j, Y', time()));
$postType	= NullPost('postType');
$ckNum		= NullPost('ckNum');

if (isset($_GET['id']))	{
	$ord = $_GET['id'];
	$hideIt = "Y";
} else {
	$ord = NullPost('ord');
	if (isset($_POST['hideIt'])) $hideIt = "Y";
	else $hideIt = "N";
}
	
if (strlen($ord) == 0)	$err = "Admin Fees: Missing order ID.";

// Get the order data. (Overwritten by POSTS, below.)
if ($err == '') {
	$sql2 = "SELECT orders.*, cam.cam_name, ca1.ca_name, "
		  . "products.*, addendums.adden_name, lender_forms.* "
		  . "FROM orders "
		  . "INNER JOIN cam ON orders.ord_cam = cam.cam_id "
		  . "INNER JOIN ca1 ON orders.ord_ca = ca1.ca_id "
		  . "INNER JOIN products ON orders.ord_prod_id = products.prod_id "
		  . "LEFT JOIN addendums ON ord_adden_id = addendums.adden_id "
		  . "LEFT JOIN lender_forms ON ord_lender_id = lender_forms.lender_id "
		  . "LEFT JOIN lu_admin_fees ON ord_admin_xfer_flag = lu_value "
		  . "WHERE ord_id = " . $ord;
	$qry2 = mysqli_query($conn, $sql2);
	
	if (!$qry2) {
		$err = "Unable to retrieve order data.  You can return to the order by finding it in your orders list.  If the problem persists, contact Tech Support with the following information:<br>"
			 . mysqli_error($conn) . '<br>' . $sql2;
		$action = '';
	} else {
		$row2 = mysqli_fetch_assoc($qry2);
		extract($row2);
		mysqli_free_result($qry2);
	}
}

$updatedDisplayed 	= 'Y';		// This is the original order.
$updatedBalance 	= 0;
$updatedFlag	 	= "";
$updatedStatus		= "";
$updatedThere 		= false;
$updatedMsg			= '';
$updatedUpdate		= false;

if ($err == '' && $ord_update_for > '') {
	$sql2 = "SELECT ord_status AS updatedStatus, ord_display AS updatedDisplayed, "
		.	"ord_fee_balance_due AS updatedBalance, ord_admin_xfer_flag AS updatedFlag "
		.	'FROM orders WHERE ord_number = "' . $ord_update_for . '"';
	$qry2 = mysqli_query($conn, $sql2);
	if (!$qry2) {
		$err = "Unable to retrieve info on updated order. Please close this box and try again."
			 . "If the problem persists, contact Tech Support with the following information:<br>"
			 . mysqli_error($conn) . '<br>' . $sql2;
		$action = '';
	} else {
		$row2 = mysqli_fetch_assoc($qry2);
		extract($row2);
		mysqli_free_result($qry2);
		$updatedThere = true;
	}
}

if ($updatedThere) {
	if ($updatedDisplayed == "N") 
		$updatedMsg = 'The original order has already been hidden.';
	elseif ($updatedFlag == "P" || $updatedFlag == "Y" || $updatedFlag == "N") 
		$updatedMsg = 'The original order has an invalid Admin flag.';
	elseif ($updatedBalance != 0 || ($updatedStatus != "Delivered" && $updatedStatus != "Cancelled"))
		$updatedMsg = 'The original order cannot be hidden.';
	else {
		$updatedMsg = 'We will also hide the original order.';
		$updatedUpdate = true;
	}
} 
		
// Format product name for display.
if ($err == '') {
	$report_name = $prod_display_name;
	$txt = '';
	if ($ord_adden_id > 0 || $ord_lender_id > 0) {
		if ($ord_adden_id > 0) {
			$txt = " with " . $adden_name . " Addendum";
		}
		if ($ord_lender_id > 0) {
			if ($txt > '') $txt .= " and ";
			else $txt .= " with ";
			$txt .= $lender_name;
			if ($lender_type == "M") $txt .= " Manual Form";
			else $txt .= " Automated Form";
		}
		$report_name .= $txt;
	}
	if ($ord_update_for > '') $report_name = "Updated " . $report_name;
}

// format home address for display
if ($err == '') {
	$home_addr = trim($ord_home_house . ' ' . $ord_home_street);
	if ($ord_home_unit > '') $home_addr .= ' # ' . $ord_home_unit;
	$home_csz = $ord_home_city . ', ' . $ord_home_state . '  ' . $ord_home_zip;
}

if ($err == '' && $action == "post") {
	if (strlen($postDate) == 0) {
		$msg = "Please enter the payment date.";
	} elseif (!GoodDate($postDate)) {
		$msg = "The date you entered is invalid.  Please try again.";
	} else {
		$sql2 = "UPDATE orders SET ord_admin_xfer_flag = '" . $postType . "',"
			  . " ord_admin_xfer_date = '" . date('Y-m-d', strtotime($postDate)) . "'";
			  
		if ($hideIt == "Y") $sql2 .= ", ord_display = 'N'";
		
		$sql2 .= " WHERE ord_id = " . $ord;
		$qry2 = mysqli_query($conn, $sql2);
		if (!$qry2) {
			$err = "Failed when updating Admin info:<br>Error: " . mysqli_error($conn)
				.  "<br>SQL: " . $sql2;
			$action = '';
		} else {
			$ord_admin_xfer_flag = $postType;
			$ord_admin_xfer_date = date('Y-m-d', strtotime($postDate));
			$msg = "The order was updated";
			if ($hideIt == "Y") $msg .= " and hidden";
			$action = "close";
			
			if ($postType == "Y") {
				if ($ord_admin_xfer_amt > 0) {
					$txt = "Admin fee received.";
				} else {
					$txt = "Closing was entered.";
				}
				if ($ckNum > '') $txt .= " Ck# " . $ckNum;
				$actn = "Sale Closed";
				$amt = $ord_admin_xfer_amt;
			} else {
				$txt = "No closing for this report.";
				$actn = "Not Closing";
				$amt = 0;
			}
			$hist = HistoryAdd($ord, $actn, $txt, $_SESSION['sn_user_name'], 
				date('Y-m-d H:i:s', time()), $amt);
			if ($hist > 0) $msg .= ".";
			else $msg .= " but the History record was not added. If this problem persists, "
						. "please advise Tech Support.";
			
			// Hide related updated order.
			if ($updatedUpdate && $hideIt == "Y") {
				$sql2 = 'UPDATE orders SET ord_display = "N", ord_admin_xfer_flag = "X" '
					.	'WHERE ord_number = "' . $ord_update_for . '"';
				$qry2 = mysqli_query($conn, $sql2);
				if (!$qry2) {
					$msg .= "\\n\\nWe could not hide the original order.";
				} else {
					$msg .= "\\n\\nWe also hid the original order.";
				}
			}
		}
	}
}
	
$camname = HTMLPrep($cam_name);
$assnname = HTMLPrep($ca_name);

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
<meta http-equiv="Cache-control" content="no-cache">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<title>Admin Fees</title>

<script src="adiInclude.js"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var msg = "<?php echo $msg;?>";

if (msg > '') 	alert(msg);

if (actn == "close") {
	window.opener.location = window.opener.location;
	window.close();
}

function Changed()
{
	var typ = RadioGet(document.adiAdminFeeClose['postType']);
	var dte = document.getElementById('postDate').value;
	
	if (isNaN(new Date(dte))) {
		document.getElementById('cmdSubmit').disabled = true;
	} else {
		document.getElementById('cmdSubmit').disabled = false;
	}
	
	if (typ == "Y") {
		// allow entry of date and check number;
		document.getElementById('postDate').disabled = false;
		document.getElementById('ckNum').disabled = false;
		if (document.getElementById('postDate').value > '') {
			if (document.getElementById('ckNum').value > ''
			&& document.getElementById('cmdSubmit').disabled == false) {
				document.getElementById('cmdSubmit').focus();
			} else {
				document.getElementById('ckNum').focus();
			}
		} else {
			document.getElementById('postDate').focus();
		}
		
	} else if (typ == "N") {
		// force date to today and disable
		document.getElementById('postDate').value = "<?php echo date("M j, Y", time());?>";
		document.getElementById('postDate').disabled = true;
		document.getElementById('ckNum').value = "";
		document.getElementById('ckNum').disabled = false;
	} else {
		document.getElementById('cmdSubmit').disabled = true;
	}
}

function ChangedHide()
{
	var updt = "<?php if ($updatedThere) echo 'Y'; else echo 'N';?>";
	
	if (document.getElementById('hideIt').checked == true) {
		
		if (updt == "Y") document.getElementById('updatedRow').style.display = "table-row";
		else document.getElementById('updatedRow').style.display = "none";

	} else {
		document.getElementById('updatedRow').style.display = "none";
	}
}

function ChangeOrder(id)
{
	var id = "<?php echo $ord;?>";
	window.location.replace("adiAdminFeeClose.php?id=" + id);
}

function SubmitIt(val) 
{
	if (val == undefined) val="";
	document.getElementById('action').value = val;
	EnableAllControls(document.adiAdminFeeClose);
	document.adiAdminFeeClose.submit();
}

</script>


<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">

table.list
	
td
{ 
	font-family:Verdana, Geneva, sans-serif;
	font-size:12px;
	height:20px;
	padding-left:3px;
	padding-right:3px;
	text-align:left;
}
th 
{
	background-color:rgb(#a00000);
	border-color:rgb(#a00000);
	color:#FFF; 
	font-weight:bold;
	font-size:12px;
	height:22px;
	text-align:left
}

</style>


</head>
<body>
<div class="container">

<form name="adiAdminFeeClose" action="adiAdminFeeClose.php" method="post">

<?php 
PageHeader('Admin Fees', "N");
if ($err > '') { 
	trigger_error(str_replace("<br>", "  ", $err));		
	$err = '<br>' . $err . '<br><br>'
		. '<a href="javascript: window.close()">Close</a>';
	die($err);
} ?>

<input type="hidden" name="action"	id="action"	value="<?php echo $action;?>" />
<input type="hidden" name="ord" 	id="ord"	value="<?php echo $ord;?>" />



<table style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
    <tr>
    	<td style="width: 10px; height: 5px"></td>
        <td></td>
    </tr>
	<tr>
    	<td>&nbsp;</td>
    	<td style="vertical-align: top">
            <table style="border-style: none; border-spacing: 0px; padding: 0px">
                <tr>
                    <td style="width: 10px">&nbsp;</td>
                    <td style="width: 150px">Home Address:</td>
                    <td><b><?php echo $home_addr;?></b></td>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td><b><?php echo $home_csz;?></b></td>
                </tr>
                <tr><td colspan="3" style="height: 5px"></td></tr>
                <tr>
                    <td>&nbsp;</td>
                    <td>Association Name:</td>
                    <td><b><?php echo $ca_name;?></b></td>
                </tr>
                <tr><td colspan="3" style="height: 5px"></td></tr>
                <tr>
                    <td>&nbsp;</td>
                    <td>Order Number:</td>
                    <td><b><?php echo $ord_number;?></b></td>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                    <td>Report Type:</td>
                    <td><b><?php echo $report_name;?></b></td>
                </tr>
            </table>
        </td>
        
        <td style="vertical-align: top; text-align: right">
        	<a href="javascript: window.close()">Close This Window</a>
        </td>
    </tr>
</table>
<br>
<table>
	<tr>
    	<td style="width: 5px">&nbsp;</td>
    	<td>
        	<table>
                <tr><td colspan="2" ; style="height:10px"></td></tr>
                <tr>
                    <td id="titleCol" colspan="2" class="medblue" style="height:24px">
                        Post the Admin Fee for this Closing
                    </td>
                </tr>
                <tr>
                    <td style="padding-top:10px; padding-bottom:10px">
                        <input type="radio" name="postType" id="postType" value="Y"<?php
                            if ($postType == "Y") echo ' checked';?> 
                            onClick="Changed()" /><span id="radioText">Fee was paid.</span>
					</td>
                    <td style="padding-top:10px; padding-bottom:10px">
                        <input type="radio" name="postType" id="postType" value="N"<?php
                            if ($postType == "N") echo ' checked';?> 
                            onClick="Changed()" />Sale never closed.
                    </td>
				</tr>
                <tr> 
                    <td style="text-align: center">
                        Date Posted<br>
                        <input type="text" name="postDate" id="postDate" size="12" 
                            value="<?php echo date('M j, Y', strtotime($postDate));?>" 
                            onchange="Changed()" 
                            style="text-align:center" />
                    </td>
                    <td id="checkInfo" style="text-align:center">
                    	Check #<br>
                        <input type="text" name="ckNum" id="ckNum" size="12" 
                            value="<?php echo $ckNum;?>" 
                            onchange="Changed()" 
                            style="text-align:center" />
                    	
                    </td>
                </tr>
                <tr id="hideRow">
                    <td colspan="2" style="padding-top:15px; text-align: center">
                        <input type="checkbox" name="hideIt" id="hideIt"
                        	onClick="ChangedHide()"<?php if ($hideIt == "Y") echo ' checked';?> />
                            &nbsp;Hide this order after updating.
                    </td>
                </tr>
                <tr id="cantHideRow">
                	<td colspan="2" class="adiblue" style="padding-top:15px; text-align:center; font-size:80%">
                		(Orders cannot be hidden until they are paid.)
                	</td>
                </tr>
                <tr id="updatedRow">
                	<td colspan="2" style="font-size:smaller; font-style:italic; padding-top:20px; text-align:center"><?php 
						echo $updatedMsg;
					?></td>
                </tr>

                <tr>
                    <td colspan="2" style="padding-top:30px; text-align:center">
                        <input type="button" name="cmdSubmit" id="cmdSubmit" value="Post Closing"
                            onClick="SubmitIt('post')" style="height:32px; font-weight:bold" />
                    </td>
                </tr>
            </table>
     	</td>
    </tr>
 </table>

<table id="ordsTbl" class="list" style="width: 99%; border-spacing: 0px; padding: 0px">
	<tr>
    	<td colspan="4" class="adiblue" style="font-weight:bold; padding-top:20px; padding-bottom:10px">
        	Orders for This Home in the Last 180 Days
        </td>
    	<td colspan="4" class="adiblue" 
    		style="text-align:right; padding-top:20px; padding-bottom:10px; font-size:70%">
        	To apply admin fee to a different order, click its Order Number.
        </td>
    </tr>
    <tr>
        <th style="width: 110px">&nbsp;Order Number&nbsp;</th>
        <th style="width: 130px">&nbsp;Report Type&nbsp;</th>
        <th style="width: 100px">&nbsp;Date Ordered&nbsp;</th>
        <th style="width: 100px">&nbsp;Date Issued&nbsp;</th>
        <th style="width: 100px">&nbsp;Date Paid&nbsp;</th>
        <th>&nbsp;Order Status&nbsp;&nbsp;</th>
        <th>&nbsp;&nbsp;Closing Status&nbsp;&nbsp;</th>
        <th>&nbsp;Notes&nbsp;</th>
    </tr><?php
	
	$conn = ConnectDB();
	$schTime = date('Y-m-d', time());
	$schTime = date('Y-m-d', strtotime($schTime . ' - 180 days'));
	$sql2 = "SELECT ord_id AS list_id, ord_number AS list_number, ord_update_for AS list_update_for,"
		  . " ord_report_type AS list_report_type, ord_entered_time AS list_entered_time,"
		  . " ord_delivered_time AS list_delivered_time, ord_payment_time AS list_payment_time,"
		  . " ord_status AS list_status, ord_closing_info AS list_closing, "
		  . " ord_admin_xfer_flag AS list_admin, lu_text AS list_admin_flag "
		  . "FROM orders "
		  . "LEFT JOIN lu_admin_fees ON ord_admin_xfer_flag = lu_value "
		  . "WHERE ord_home = " . $ord_home 
		  . " AND ord_entered_time > '" . $schTime . "' "
//		  . " AND NOT ord_admin_xfer_flag = 'A' "
		  . "ORDER BY ord_id DESC";
	$qry2 = mysqli_query($conn, $sql2);
	if (!$qry2) { ?>
		<tr>
        	<td>&nbsp;</td>
        	<td colspan="7" style="text-align: left">
            	<span style="color: red"><b><i>There was an error retrieving the data.</i></b></span>
                <br>Error: <?php echo mysqli_error($conn) . '<br>SQL: ' . $sql2;?>
            </td>
		</tr><?php
	
	} elseif (mysqli_num_rows($qry2) == 0) { ?>
    	<tr>
        	<td colspan="8" style="text-align:center">
            	<i>(There are no orders for this home that were entered in the last 90 days.)</i>
            </td>
        </tr><?php
		mysqli_free_result($qry2);
		
	} else {
		while($row2 = mysqli_fetch_assoc($qry2)) {
			extract($row2);?>
        <tr>
        	<td><?php 
        		if ($list_closing == "Y" && $list_admin == "P" && $list_id != $ord) {
        			echo '<a href="javascript: ChangeOrder(' . $list_id . ')">'
        				. $list_number . '</a>';
        		} else {
        			echo $list_number;
        		} ?>
        	</td>
            <td><?php 
				echo $list_report_type;
				if ($list_update_for > '') echo " Update";?>
            </td>
            <td><?php 
				if (GoodDate($list_entered_time)) echo date('M j, Y', strtotime($list_entered_time));
				else echo '&nbsp;';?>
            </td>
            <td><?php 
				if (GoodDate($list_delivered_time)) echo date('M j, Y', strtotime($list_delivered_time));
				else echo '&nbsp;';?>
            </td>
            <td><?php 
				if (GoodDate($list_payment_time)) echo date('M j, Y', strtotime($list_payment_time));
				else echo '&nbsp;';?>
            </td>
            <td><?php echo $list_status;?>&nbsp;</td>
            
            <td style="text-align:left">&nbsp;<?php echo $list_admin_flag;?></td>
            
            <td><?php		
				if ($ord_entered_time < $list_entered_time && $list_status != "Cancelled"
						&& $list_closing == "Y") { ?>
	            	<span style="color:#F00"><b>* Newer *</b></span><?php
				} elseif ($ord_id == $list_id) { ?>
	            	(This order.)<?php
				} else { ?>
					&nbsp;<?php
				} ?>
			</td>
        </tr><?php
		} // end of while
		mysqli_free_result($qry2);
	} 
	mysqli_close($conn);?>
</table>

<script type="text/javascript">

	if (!(RadioGet(document.adiAdminFeeClose['postType']) > '') 
	|| !(document.getElementById('postDate').value > '')) {
		document.getElementById('cmdSubmit').disabled = true;
	}
	
	var paid = "<?php if ($ord_fee_balance_due == 0) echo 'Y'; else echo 'N';?>";
	var updt = "<?php if ($updatedThere) echo 'Y'; else echo 'N';?>";
	var admin = "<?php if ($ord_admin_xfer_amt > 0) echo 'Y'; else echo 'N';?>";
	
	if (admin == "N") {
		document.getElementById('titleCol').innerHTML = "No Admin Fee - Enter Closing";
		document.getElementById('radioText').innerHTML = "Sale Closed";
		document.getElementById('checkInfo').style.display = "none";
	}
	if (paid == "N") {
		document.getElementById('hideIt').checked = false;
		document.getElementById('hideRow').style.display = "none";
		document.getElementById('updatedRow').style.display = "none";
	} else {
		document.getElementById('cantHideRow').style.display = "none";
		if (updt == "N") {
			document.getElementById('updatedRow').style.display = "none";
		}
	}

</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
