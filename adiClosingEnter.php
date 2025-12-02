<?php
include_once("adiInclude.php");
SessionSet(false, "adiClosingInfo");

/*
	New 2015-04-23.  Created from adiAdminClose. Still needs more thorough thought and
		addition of new table for closings.  Pushed back due to trying to get new version
		deployed.
	
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2017-07-30
		Added SessionSet(). No links or window.location's used.
	2016-02-19
		Needs to fixed for modified JavaScript function VerifyDate().
	2015-06-23
		Session write close.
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
$report_name = '';
$home_addr 	= '';
$home_csz	= '';
$backtime	= "- 1 years";
$disclosure_there = false;
$related_orders = array();
$closing_atty = "Y";

$xfer_due 	= 0;
$xfer_paid 	= 0;
$xfer_date 	= '';
$xfer_check	= '';

$rpt_due 	= 0;
$rpt_paid 	= 0;
$rpt_date 	= '';
$rpt_check	= '';

$mstr_due 	= 0;
$mstr_paid 	= 0;
$mstr_date 	= '';
$mstr_check	= '';

$assn_due 	= 0;
$assn_paid 	= 0;
$assn_date 	= '';
$assn_check	= '';

$mgmt_due	= 0;
$mgmt_paid	= 0;
$mgmt_date 	= '';
$mgmt_check	= '';

$conn 		= ConnectDB();
$action 	= NullPost('action');

if (isset($_GET['id']))	{
	$ord = $_GET['id'];
	$hide = "Y";
} else {
	$ord = NullPost('ord');
	$hide = CheckBoxPost('hide');
}
	
if (strlen($ord) == 0)	$err = "Admin Fees: Missing order ID.";

// Get the info on the passed order.
if ($err == '') {
	$sql = "SELECT orders.*, cam.cam_name, cam.cam_type, cam_due_ca_tracking, "
		  . "ca1.ca_name, ca1.ca_relationship, products.prod_display_name, "
		  . "addendums.adden_name, lender_forms.lender_name, lender_uploads.uploads_bank "
		  . "FROM orders "
		  . "INNER JOIN cam ON orders.ord_cam = cam.cam_id "
		  . "INNER JOIN ca1 ON orders.ord_ca = ca1.ca_id "
		  . "INNER JOIN products ON orders.ord_prod_id = products.prod_id "
		  . "LEFT JOIN addendums ON ord_adden_id = addendums.adden_id "
		  . "LEFT JOIN lender_forms ON ord_lender_id = lender_forms.lender_id "
		  . "LEFT JOIN lender_uploads ON ord_id = uploads_ord "
		  . "LEFT JOIN lu_admin_fees ON ord_admin_xfer_flag = lu_value "
		  . "WHERE ord_id = " . $ord;
	$qry = mysqli_query($conn, $sql);
	
	if (!$qry) {
		$err = "Unable to retrieve order data.  You can return to the order by finding it in your orders list.  If the problem persists, contact Tech Support with the following information:<br>"
			 . mysqli_error($conn) . '<br>' . $sql;
		$action = '';
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
	}
}


// Format product name and home address for display.
if ($err == '') {
	$report_name = BuildProductName($prod_display_name, $adden_name, $lender_name, $uploads_bank, $ord_update_for);
	$home_addr = trim($ord_home_house . ' ' . $ord_home_street);
	if ($ord_home_unit > '') $home_addr .= ' # ' . $ord_home_unit;
	$home_csz = $ord_home_city . ', ' . $ord_home_state . '  ' . $ord_home_zip;
}

// Retrieve list of related orders and load into array.
if ($err == '') {
	$schTime = date("Y-m-d", strtotime($backtime));
	$sql = "SELECT ord_id AS list_id, ord_number AS list_number, ord_update_for AS list_update_for,"
		  . " ord_report_type AS list_report_type, ord_entered_time AS list_entered_time,"
		  . " ord_delivered_time AS list_delivered_time, ord_fee_balance_due AS list_balance,"
		  . " ord_admin_xfer_flag AS list_xfer_flag,"
		  . " ord_closing_info AS list_closing_info,"
		  . " ord_owner_balances AS list_owner_balances," 
		  . " ord_admin_xfer_amt AS list_xfer_fee,"
		  . " ord_due_from_seller - ord_mstr_bal + ord_due_from_buyer - ord_mstr_total AS list_due_to_ca,"
		  . " ord_mstr_bal + ord_mstr_total AS list_due_to_mstr,"
		  . " ord_status AS list_status,"
		  . " IF (ord_id = " . $ord_id . ", 'Y', '') AS list_this_order,"
		  . " IF (ord_id = ord_primary_id, 'Y', '') AS list_original_order,"
		  . " '' AS list_use_for_closing "
		  . "FROM orders "
		  . "WHERE ord_id = " . $ord 
		  . " OR ((ord_home = " . $ord_home 
		  	. " OR (ord_primary_id > 0 AND ord_primary_id = " . $ord_primary_id . ")"
		  	. ' OR (ord_home_house = "' . $ord_home_house . '" AND ord_home_street = "' . $ord_home_street . '"'
		  		. ' AND ord_home_unit = "' . $ord_home_unit . '"))'
		  	. " AND NOT ord_entered_time < '" . $schTime . "') "
//		  	. " AND NOT ord_admin_xfer_flag = 'A' "
//		  	. " AND NOT ord_status = 'Cancelled' "
//		  	. " AND NOT ord_report_type = 'Lender' "
//		  	. " AND NOT ord_report_type = 'CA Docs' "
		  . "ORDER BY ord_delivered_time DESC";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed getting orders list: " . mysqli_error($conn) . '<br>' . 'SQL: ' . $sql;
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No orders returned:<br>SQL: " . $sql;
		mysqli_free_result($qry);
	} else {
		while($row = mysqli_fetch_assoc($qry)) {
			$related_orders[] = $row;
		}
		mysqli_free_result($qry);
	}
}

// edit the array
$closing_order = '';
$last_closing = '';
$first_order = '';
$remove_beginning_with = count($related_orders);

if ($err == '') {
	// prepare data
	foreach($related_orders AS $i => $a) {
		// if admin_xfer_flag = "P" (paid) || "N" (not closing) || "U" (not tracked), 
		//  then current and previous orders are for a previous closing.
		if ($a['list_xfer_flag'] == "Y" || $a['list_xfer_flag'] == "N" || $a['list_xfer_flag'] == "U") {
			$remove_beginning_with = $i;
			break;
		}
		// save order number (they are descending order)
		$first_order = $a['list_id'];
		
		// if disclosure, set that flag.
		if ($a['list_report_type'] == "Disclosure") $disclosure_there = true;
		
		// never use closing info from lender form.
		if ($a['list_report_type'] == "Lender") $related_orders[$i]['list_closing_info'] = "N";
		
		// if no closing info, blank related fields.
		if ($related_orders[$i]['list_closing_info'] == "N") {
			$related_orders[$i]['list_xfer_fee'] = '';
			$related_orders[$i]['list_due_to_ca'] = '';
			$related_orders[$i]['list_due_to_mstr'] = '';
			
		} elseif (GoodDate($a['list_delivered_time'])) {
		// save the date of newest order with closing info.
			if (!GoodDate($last_closing)) {
				$last_closing = date('Y-m-d H:i:s', strtotime($a['list_delivered_time']));
			} elseif (strtotime($a['list_delivered_time']) > strtotime($last_closing)) {
				$last_closing = date('Y-m-d H:i:s', strtotime($a['list_delivered_time']));
			}
		}
	}
	// remove prior closings
	if ($remove_beginning_with < count($related_orders)) {
		for ($x=count($related_orders) - 1; $x >= $remove_beginning_with; $x--) {
			unset($related_orders[$x]);
		}
	}
	
	// flag order to be used for closing and get amounts.
	$rpt_due = 0;
	foreach ($related_orders as $i => $a) {
		$rpt_due += $a['list_balance'];	// applies to ALL orders remaining in array.
		
		if ($a['list_closing_info'] == "Y" 
		&& date('Y-m-d H:i:s', strtotime($last_closing)) == 
		   date('Y-m-d H:i:s', strtotime($a['list_delivered_time']))) {
		   
			$related_orders[$i]['list_use_for_closing'] = "Y";			
			$closing_order = $a['list_id'];
			$closing_atty = $a['list_owner_balances'];
			
		    // load amounts due
			$xfer_due = $a['list_xfer_fee'];
			$assn_due = $a['list_due_to_ca'];
			$mstr_due = $a['list_due_to_mstr'];
		}
	}
}

// load paid fields. (If values come from post they are not overwritten.)
if ($err == '') {
	if (!isset($_POST['xfer_paid']))	$xfer_paid = $xfer_due;
	if (!isset($_POST['assn_paid']))	$assn_paid = $assn_due;
	if (!isset($_POST['mstr_paid']))	$mstr_paid = $mstr_due;
	if (!isset($_POST['rpt_paid']))		$rpt_paid  = $rpt_due;
	if (!isset($_POST['mgmt_paid']))	$mgmt_paid = $xfer_paid + $rpt_paid;
	$mgmt_due = $xfer_due + $rpt_due;
}

if ($err == '') {
	// if check number is in orders record, use data from orders record and make fields read-only.
	// if not, use data from post.  if no post, default.
	// NOTE: when a closing payment is posted, all related records are updated accordingly.
	
	if ($ord_admin_xfer_cknum > '') {
		$xfer_check = $ord_admin_xfer_cknum;
		$xfer_date = date('M d, Y', strtotime($ord_admin_xfer_date));
		$xfer_paid = $ord_admin_xfer_pd;
	} else {
		$xfer_check = NullPost('xfer_check');
		$xfer_date = NullPost('xfer_date', date('M d, Y', time()));
		$xfer_paid = NullPost('xfer_paid', $xfer_due);
	}
	
	if ($ord_mstr_pmt_cknum > '') {
		$mstr_check = $ord_mstr_pmt_cknum;
		$mstr_date = date('M d, Y', strtotime($ord_mstr_pmt_date));
		$mstr_paid = $ord_mstr_pmt_pd;
	} else {
		$mstr_check = NullPost('mstr_check');
		$mstr_date = NullPost('mstr_date', date('M d, Y', time()));
		$mstr_paid = NullPost('mstr_paid', $mstr_due);
	}
	
	if ($ord_assn_pmt_cknum > '') {
		$assn_check = $ord_assn_pmt_cknum;
		$assn_date = date('M d, Y', strtotime($ord_assn_pmt_date));
		$assn_paid = $ord_assn_pmt_pd;
	} else {
		$assn_check = NullPost('assn_check');
		$assn_date = NullPost('assn_date', date('M d, Y', time()));
		$assn_paid = NullPost('assn_paid', $assn_due);
	}
	
// FIGURE THIS OUT WITH NEW METHOD.
	$rpt_due 	= 0;
	$rpt_paid 	= NullPost('rpt_paid', 0);
	$rpt_date 	= NullPost('rpt_date', date('M d, Y', time()));
	$rpt_check	= NullPost('rpt_check');
	
}

if ($err == '' && $action == "notclosing") {
	$sql = "UPDATE orders SET ord_admin_xfer_flag = 'N', "
		.	"ord_admin_xfer_date = '" . date("Y-m-d", time()) . "'";
	if ($hide == "Y") $sql .= ', ord_display = "N"';
	$sql .= " WHERE ";
	$where = '';
	foreach ($related_orders as $i => $a) {
		$where .= "OR ord_id = " . $a['list_id'];
	}
	$where = substr($where, 3);
	$sql .= $where;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when setting orders to 'Not Closing':<br>"
			.	"Error: " . mysqli_error($conn) . '<br>SQL: ' . $sql;
	}
	if ($err == '') {
		$msg = "The orders shown in the list have been closed";
		if ($hide == "Y") $msg .= " and hidden.";
		else $msg .= " but not hidden.";
		$action = "close";
	}
}

if ($err == '' && $action == "post") {
	if (strlen($postDate) == 0) {
		$msg = "Please enter the payment date.";
	} elseif (!GoodDate($postDate)) {
		$msg = "The date you entered is invalid.  Please try again.";
	} else {
		$sql = "UPDATE orders SET ord_admin_xfer_flag = '" . $postType . "',"
			  . " ord_admin_xfer_date = '" . date('Y-m-d', strtotime($postDate)) . "'";
			  
		if ($hideIt == "Y") $sql .= ", ord_display = 'N'";
		
		$sql .= " WHERE ord_id = " . $ord;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed when updating Admin info:<br>Error: " . mysqli_error($conn)
				.  "<br>SQL: " . $sql;
			$action = '';
		} else {
			$ord_admin_xfer_flag = $postType;
			$ord_admin_xfer_date = date('Y-m-d', strtotime($postDate));
			$msg = "The order was updated";
			if ($hideIt == "Y") $msg .= " and hidden";
			$action = "close";
			
			if ($postType == "Y") {
				$txt = "Admin fee received on " . date('M d, Y', strtotime($postDate)) . ".";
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
			if ($hideIt == "Y") {
				$sql = 'UPDATE orders SET ord_display = "N", ord_admin_xfer_flag = "X" '
					.	'WHERE ord_number = "' . $ord_update_for . '"';
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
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
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Cache-control" content="no-cache">

<title>Enter Closing</title>

<script src="adiInclude.js"></script>
<script src="calendar_db.js"></script>
<link rel="stylesheet" href="calendar.css">

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var msg = "<?php echo $msg;?>";

if (msg > '') 	alert(msg);

if (actn == "close") {
	window.opener.location = window.opener.location;
	window.close();
}

function Changed()
{
}

function ChangedDate(id) {
	if (id == undefined) {
		alert("No id for ChangedDate().");
	} else {
		var val = VerifyDate(document.adiClosingEnter[id + "_date"]);
		document.getElementById(id + "_date").value = val;
	}
	Changed();
}

function ChangedPaid(id) {
	if (id == undefined) {
		alert("No id for ChangedPaid().");
	} else {
		var fld = document.getElementById(id + "_paid");
		var val = NumFormat(NumFloat(fld.value));
		fld.value = val;
		
		if (id == "xfer" || id == "rpt") {
			var xfer = document.getElementById('xfer_paid').value;
			var rpt  = document.getElementById('rpt_paid').value;
			var tot = NumFloat(xfer) + NumFloat(rpt);
			tot = NumFormat(tot);	// already been through NumFloat.
			document.getElementById('mgmt_paid').value = tot;
		}
	}
	Changed();
}

function NotClosing()
{
	txt = "If you click OK, all orders shown in the list will be flagged as 'Not Closing'. Any unpaid report "
		+ "charges will remain due and payable.\n\nClick Cancel to abort.";
	if (confirm(txt)) SubmitIt('notclosing');
}

function PostIt()
{
	// test for payments > 0 for each type.  If there, check # and date
	//	(today or earlier) must be present.  Show message if needed
	//	data is missing.
	var txt = '';
	var txt2 = '';
	var flds = ["xfer", "rpt", "mstr", "assn"];
	var msg = ["Admin Fee", "Report Fees", "Master Payment", "Assn Payment"];
	
	for (x=0; x < 4; x++) {
		var due	= document.getElementById(flds[x] + "_due").innerHTML;
		if (due == "(unknown)") due = 1;
		else due = NumFloat(due);
		var pd	= NumFloat(document.getElementById(flds[x] + "_paid").value);
		var ck	= document.getElementById(flds[x] + "_check").value;
		var dt	= new Date(document.getElementById(flds[x] + "_date").value);
		if (due > 0) {
			if (pd > 0) {
				if (!(ck > '')) txt += "- The check number for the " + msg[x] + " is missing.\n";
				if (dt == "Invalid Date") {
					txt += "- The date for the " + msg[x] + " is invalid.\n";
				} else if (dt > new Date()) {
					txt += "- The date for the " + msg[x] + " cannot be in the future.\n";
				} else {
					dt = dt.setFullYear(dt.getFullYear() + 1);
					if (dt < new Date()) {
						txt += "- The date for the " + msg[x] + " is too far in the past.\n";
					}
				}
			} else {
				document.getElementById(flds[x] + "_check").value = '';
				document.getElementById(flds[x] + "_date").value = '';
				document.getElementById("hide").checked = false;
				txt2 = "If you click 'OK', we will record the payments you provided but the closing cannot "
					+ "be posted nor the orders hidden until all fees due have been received. \n"
					+ "If the missing payment is NOT going to be provided, click 'Cancel' and contact Tech "
					+ "Support for assistance.";
			}
		}
	}

	if (txt > '') {
		txt = "You must correct the following before the closing can be posted:\n\n" + txt;
		alert(txt);
	} else if (txt2 > '') {
		if (confirm(txt2)) SubmitIt('post');
	} else {
		SubmitIt('post');
	}
		
}

function SubmitIt(val) 
{
	if (val == undefined) val="";
	document.getElementById('action').value = val;
	EnableAllControls(document.adiClosingEnter);
	document.adiClosingEnter.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">

p {
	margin-top:5px;
	margin-bottom:0px;
	margin-left:5px;
}

th.subhead {
	color:rgb(#a00000);
	text-align:left;
	font-size:90%;
	font-weight:normal;
	padding-left:5px;
	padding-right:5px;
	padding-bottom:2px;
}

td.detail {
	padding-left:5px;
	padding-right:5px;
}
td.totals {
	padding-left:5px;
	padding-right:5px;
	padding-top:5px;
	font-weight:bold;
}
</style>

</head>
<body>
<div class="container">

<form name="adiClosingEnter" action="adiClosingEnter.php" method="post">

<?php 
PageHeader('Enter Closing', "N");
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
    	<td style="vertical-align: top; padding-left:5px">
            <table style="border-style: none; border-spacing: 0px; padding: 0px"><?php
            if ($ut == "System Admin") { ?>
                <tr>
                    <td>Client:</td>
                    <td><b><?php echo $camname;?></b></td>
                </tr><?php
            } ?>
            	
                <tr>
                    <td style="padding-bottom:2px; padding-right:10px">Association:</td>
                    <td style="padding-bottom:2px"><b><?php echo $assnname;?></b></td>
                </tr>
                <tr>
                    <td style="padding-right:10px">Closing For:</td>
                    <td><b><?php echo $home_addr;?></b></td>
                </tr>
            </table>
        </td>
        
        <td style="vertical-align: top; text-align: right; padding-right:5px">
        	<a href="javascript: window.close()">Close This Window</a>
        </td>
    </tr>
</table>

<p class="adiblue" style="margin-top:20px">
	<b>If you have been informed that this closing is not going to take place click <a href="javascript: NotClosing()">here</a>.</b>
</p>
<p style="color:red; font-weight:bold">
	If the check amounts do not agree with what is shown here contact your supervisor before posting.
</p>

<?php if ($closing_atty == "C") { ?>
	<p>The seller balance is unknown due to home/unit being in collection, so the total 
	due to the association is not known.</p><?php
} ?>
	
<?php if ($cam_type != "C" && !$disclosure_there) { ?>
	<p><b>No Disclosure/Resale report has been issued for this closing!</b></p><?php
} ?>


<table style="margin-top:15px">	<!-- 2 row 3 cols -->
	<tr>
		<td class="grouphead" style="padding-bottom:2px"><u>Due to Management</u></td>
		<td id="assn_heading" class="grouphead" style="padding-bottom:2px; padding-left:40px"><u>Due to Association</u></td>
	</tr>
	<tr>
		<td id="mgmt_nothing" style="vertical-align:top; display:none">
			(There is nothing due to management for this closing.)
		</td>
		<td id="mgmt_tbl" style="vertical-align:top; padding-left:5px">
			<table style="border-collapse:collapse">
				<tr id="mgmt_headings">
					<th class="subhead">Item</th>
					<th class="subhead" style="text-align:right">Amt Due</th>
					<th class="subhead" style="text-align:right">Amt Paid</th>
					<th class="subhead">Check #</th>
					<th class="subhead">Date Rcvd</th>
				</tr>
				<tr id="no_admin" style="display:none">
					<td class="detail">Admin Fees</td>	
					<td colspan="4" class="detail" style="font-size:80%">
						(There are no admin fees due for this closing.)
					</td>
				</tr>
				<tr id="admin_row">
					<td class="detail">Admin Fees</td>	
					<td id="xfer_due" class="detail" style="text-align:right">
						<?php echo number_format($xfer_due, 2);?>
					</td>
					<td id="xfer_pd_col"class="detail" style="text-align:right">
						<input type="text" id="xfer_paid" name="xfer_paid" size="7" 
							value="<?php echo number_format($xfer_paid, 2);?>"
							style="text-align:right"
							onchange="ChangedPaid('xfer')" />
					</td>
					<td id="xfer_ck_col"class="detail">
						<input type="text" id="xfer_check" name="xfer_check" size="8" 
							value="<?php echo $xfer_check;?>"
							onchange="Changed()" />
					</td>
					<td id="xfer_dt_col"class="detail">
						<input type="text" id="xfer_date" name="xfer_date" size="10" 
							value="<?php echo date('M d, Y', strtotime($xfer_date));?>"
							onchange="ChangedDate('xfer')" />	            
							<script type="text/javascript">
					            new tcal ({
					                'formname': 'adiClosingEnter',
					                'controlname': 'xfer_date',
					                'id': 'xfer_date'
					            });
				            </script>

					</td>
				</tr>
				<tr id="report_row">
					<td class="detail">Report Fees</td>	
					<td id="rpt_due" class="detail" style="text-align:right">
						<?php echo number_format($rpt_due, 2);?>
					</td>
					<td id="rpt_pd_col" class="detail" style="text-align:right">
						<input type="text" id="rpt_paid" name="rpt_paid" size="7" 
							value="<?php echo number_format($rpt_paid, 2);?>"
							style="text-align:right"
							onchange="ChangedPaid('rpt')" />
					</td>
					<td id="rpt_ck_col"class="detail">
						<input type="text" id="rpt_check" name="rpt_check" size="8" 
							value="<?php echo $rpt_check;?>"
							onchange="Changed()" />
					</td>
					<td id="rpt_dt_col" class="detail">
						<input type="text" id="rpt_date" name="rpt_date" size="10" 
							value="<?php echo date('M d, Y', strtotime($rpt_date));?>"
							onchange="ChangedDate('rpt')" />
						<script type="text/javascript">
				            new tcal ({
				                'formname': 'adiClosingEnter',
				                'controlname': 'rpt_date',
				                'id': 'rpt_date'
				            });
			            </script>
					</td>
				</tr>
				<tr id="totals_row">
					<td class="totals">Total</td>	
					<td class="totals" style="text-align:right">
						$<?php echo number_format($mgmt_due, 2);?>
					</td>
					<td id="mgmt_pd_col"class="totals" style="text-align:right">
						<input type="text" id="mgmt_paid" name="mgmt_paid" size="7" 
							value="<?php echo number_format($mgmt_paid, 2);?>"
							readonly style="text-align:right; font-weight:bold; background-color:#CCCCCC" />
					</td>
					<td colspan="2" id="copypmt" class="totals" style="text-align:center; font-weight:normal; font-size:80%; display:none">
						<a href="javascript: CopyPmt()">Copy payment info.</a>
					</td>
				</tr>
			</table>
		</td>

		<td id="assn_nothing" style="padding-left:40px; vertical-align:top; display:none">
			(There is nothing due to the association for this closing.)
		</td>
		<td id="ca_tbl" style="vertical-align:top; padding-left:40px">
			<table style="border-collapse:collapse">
				<tr>
					<th class="subhead" id="ca_desc_head">Assn.</th>
					<th class="subhead" style="text-align:right">Amt Due</th>
					<th class="subhead" style="text-align:right">Amt Paid</th>
					<th class="subhead">Check #</th>
					<th class="subhead">Date Rcvd</th>
				</tr>
				<tr id="mstr_row">
					<td class="detail" id="mstr_desc">Master</td>
					<td id="mstr_due" class="detail" style="text-align:right"><?php 
						if ($closing_atty == "C") echo '(unknown)';
						else echo number_format($mstr_due, 2);?>
					</td>
					<td class="detail" style="text-align:right">
						<input type="text" id="mstr_paid" name="mstr_paid" size="7" 
							value="<?php echo number_format($mstr_paid, 2);?>"
							style="text-align:right"
							onchange="ChangedPaid('mstr')" />
					</td>
					<td class="detail">
						<input type="text" id="mstr_check" name="mstr_check" size="8" 
							value="<?php echo $mstr_check;?>"
							onchange="Changed()" />
					</td>
					<td class="detail">
						<input type="text" id="mstr_date" name="mstr_date" size="10" 
							value="<?php echo date('M d, Y', strtotime($mstr_date));?>"
							onchange="ChangedDate('mstr)" />
							<script type="text/javascript">
					            new tcal ({
					                'formname': 'adiClosingEnter',
					                'controlname': 'mstr_date',
					                'id': 'mstr_date'
					            });
				            </script>
					</td>
				</tr>
				<tr id="assn_row">
					<td class="detail" id="assn_desc">Sub</td>
					<td id="assn_due" class="detail" style="text-align:right"><?php 
						if ($closing_atty == "C") echo '(unknown)';
						else echo number_format($assn_due, 2);?>
					</td>
					<td class="detail" style="text-align:right">
						<input type="text" id="assn_paid" name="assn_paid" size="7" 
							value="<?php echo number_format($assn_paid, 2);?>"
							style="text-align:right"
							onchange="ChangedPaid('assn')" />
					</td>
					<td class="detail">
						<input type="text" id="assn_check" name="assn_check" size="8" 
							value="<?php echo $assn_check;?>"
							onchange="Changed()" />
					</td>
					<td class="detail">
						<input type="text" id="assn_date" name="assn_date" size="10" 
							value="<?php echo date('M d, Y', strtotime($assn_date));?>"
							onchange="ChangedDate('assn')" />
							<script type="text/javascript">
					            new tcal ({
					                'formname': 'adiClosingEnter',
					                'controlname': 'assn_date',
					                'id': 'assn_date'
					            });
				            </script>
					</td>
				</tr>
			</table>
		</td>
	</tr>
	<tr>
		<td <?php if ($cam_due_ca_tracking == "Y") echo 'colspan="2" ';?>style="padding-top:20px; padding-bottom:20px; text-align:center">
			<input type="button" name="cmdPost" id="cmdPost" value="Post Closing"
				onclick="PostIt()" />
			<span style="padding-left:40px"></span>
			<input type="checkbox" name="hide" id="hide" <?php if ($hide == "Y") echo 'checked ';?> />
			Hide after closing.
		</td>
	</tr>
</table>

<p class="adiblue" style="margin-top:18px; margin-bottom:5px; margin-left:0px; margin-right:5px; font-weight:bold">
	Orders Delivered for This Home and Association Since the Last Closing<span style="float:right; font-size:80%; font-weight:normal; display:inline">* Order that should have been used for closing.</span>
</p>

<table id="ordsTbl" class="main" style="width:99%; border-spacing:0px; padding:0px">
    <tr>
        <th>&nbsp;</th>
        <th>&nbsp;Order Number&nbsp;</th>
        <th>&nbsp;Report Type&nbsp;</th>
        <th>&nbsp;Date Ordered&nbsp;</th>
        <th>&nbsp;Date Issued&nbsp;</th>
        <th style="text-align:right">&nbsp;Admin Fee</th>
        <th style="text-align:right">&nbsp;Report</th><?php
        if ($mstr_due > 0) { ?>
        	<th style="text-align:right">&nbsp;Due Mstr</th><?php
        } ?>
        <th style="text-align:right">&nbsp;<?php 
        	if ($mstr_due > 0) echo "Due Sub"; else echo "Due CA";?>
        </th>
        
        <th style="width: 5px">&nbsp;</th>
        
        <th>Order Status&nbsp;</th>
        <th style="text-align:center">&nbsp;Flag&nbsp;</th>
    </tr><?php
	$report_charges = 0;
	foreach($related_orders as $i => $a) {
		extract($a);
		$report_charges += $list_balance;?>
    <tr<?php if ($list_status != "Delivered") echo ' style="background-color:yellow"';?>>
        <td style="text-align:right"><?php
            if ($list_use_for_closing == 'Y') echo '*';
            else echo '&nbsp;';?>
		</td>
    	<td><?php echo $list_number;?></td>
        <td><?php 
			echo $list_report_type;
			if ($list_update_for > '') echo " Update";?>
        </td>
        <td><?php 
			if (GoodDate($list_entered_time)) echo date('M d, Y', strtotime($list_entered_time));
			else echo '&nbsp;';?>
        </td>
        <td><?php 
			if (GoodDate($list_delivered_time)) echo date('M d, Y', strtotime($list_delivered_time));
			else echo '&nbsp;';?>
        </td>
        <td style="text-align:right"><?php 
			if (is_numeric($list_xfer_fee)) echo number_format($list_xfer_fee, 2);
			else echo $list_xfer_fee;?>
        </td>
        <td style="text-align:right"><?php 
			echo number_format($list_balance, 2);?>
        </td><?php
        if ($mstr_due > 0) { ?>
	        <td style="text-align:right"><?php 
				if (is_numeric($list_due_to_mstr)) echo number_format($list_due_to_mstr, 2);
				else echo $list_due_to_mstr;?>
	        </td><?php
	    } ?>

        <td style="text-align:right"><?php 
			if (is_numeric($list_due_to_ca)) echo number_format($list_due_to_ca, 2);
			else echo $list_due_to_ca;?>
        </td>
        <td>&nbsp;</td>
        <td><?php echo $list_status;?></td>
        
        <td style="text-align:center"><?php echo $list_xfer_flag;?></td>
    </tr><?php
	} // end of foreach
?>
</table>

<script type="text/javascript">
	
	var rpts = <?php echo $rpt_due;?>;
	var xfer = <?php echo $xfer_due;?>;
	if (rpts == 0 && xfer <= 0) {
		// hide input table and show message.
		document.getElementById('mgmt_tbl').style.display = "none";
		document.getElementById('mgmt_nothing').style.display = "";
		
	} else if (rpts == 0) {
		// hide report & totals payment fields
		document.getElementById('report_row').style.display = "none";
		document.getElementById('totals_row').style.display = "none";
		
	} else if (xfer <= 0) {
		// hide xfer and totals payment fields, show "no admin"
		document.getElementById('no_admin').style.display = "";
		document.getElementById('admin_row').style.display = "none";
		document.getElementById('totals_row').style.display = "none";
	}
	
	var trk = "<?php echo $cam_due_ca_tracking;?>";
	var rel = "<?php echo $ca_relationship;?>";
	var assn = <?php echo $assn_due;?>;
	var mstr = <?php echo $mstr_due;?>;
	
	if (trk == "N") {
		// cam does not track assn payments.  hide that side.
		document.getElementById('ca_tbl').style.display = "none";
		document.getElementById('assn_nothing').style.display = "none";
		document.getElementById('assn_heading').style.display = "none";
		
	} else if (assn <= 0 && mstr <= 0) {
		// nothing is due to the association
		document.getElementById('ca_tbl').style.display = "none";
		document.getElementById('assn_nothing').style.display = "";
		
	} else if (rel == "I" || rel == "M" || mstr <= 0) { 
		// not a sub, or nothing due for mstr 
		document.getElementById('ca_desc_head').style.display = "none";
		document.getElementById('mstr_row').style.display = "none";
		document.getElementById('assn_desc').style.display = "none";
	}
	
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
