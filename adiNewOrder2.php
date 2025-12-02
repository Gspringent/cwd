<?php

include_once("adiInclude.php");
SessionSet(false, "adiNewOrder2");

/*
This page allows the user to select the report type.
For Updates, user is automatically forwarded to options page and this one is bypassed.

	2025-08-25	Added to logic to show different disclosure report for WA homes.
				NOTE: Logic is dependent upon prod_id.
	2025-01-20	Added new modal boxes.

*/

// Get/Set session vars.
if ($_SESSION['sn_order'] != -1) 
	die("You have reached NewOrder2 in error.  Please contact Tech Support.");
$ut = $_SESSION['sn_user_type'];
$un	= $_SESSION['sn_user_id'];
$ur = $_SESSION['sn_user_rel'];

$_SESSION['sn_order'] = -1;
$_SESSION['sn_new_order'] = "Y";

// This allows us or Client to complete an unfinished order for a customer. 
if (isset($_SESSION['sn_new_order_user']) && $_SESSION['sn_new_order_user'] > 0) {
	$user = $_SESSION['sn_new_order_user'];
} else {
	$user = $un;
}

$ord_entered_by = $user;

// $err is fatal - back to main menu
// $msg creates pop-up after page load.

$err = '';
$msg = '';
$lnk = '';

// defaults
$lendprice = 0;
$last_insp = '2000-01-01';
$insp_msg = "N";  
$insp_amt = 0;
$datamsg = '';
$addr = '';
$csz = '';
$action   = NullPost('action', '');
$selected = NullPost('selected', -1);
$escrowName = NullPost('escrowName');
$escrowEmail = NullPost('escrowEmail');
$escrowPhone = NullPost('escrowPhone');

// to prevent undefined variables in ShowIncludedDocs()
$ord_cam = -1;
$ord_ca = -1;

$conn = ConnectDB();

// Get the info to delete any previous lender form.
$sql =	"SELECT ord_ca, ord_entered_by, cam_code "
	.	"FROM orders_temp LEFT JOIN cam ON ord_cam = cam_id "
	.	"WHERE ord_entered_by = " . $user;
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("Failed retrieving temp order record: " . mysqli_error($conn) . '  SQL: ' . $sql);
	$err = "Unable to retrieve order info.  Please try completing your order later.  If the "
		 . "problem persists, contact Tech Support.";
	
} elseif (mysqli_num_rows($qry) == 0) {
	$err = "No incomplete order information found.  Please begin a new order.";
	mysqli_free_result($qry);
	
} else {
	$row = mysqli_fetch_assoc($qry);
	extract($row);
	mysqli_free_result($qry);
	
	RemoveManualLenderForm($conn, $cam_code, $ord_ca, $ord_entered_by);
	
	// remove any previous report settings and clear all charges.
	//	echo 'Clearing record.<br>';
	$sql = "UPDATE orders_temp SET"
		.	' ord_prod_id = -1, ord_report_type = "", ord_report_form = "",'
		.	' ord_report_pages = 0, ord_adden_id = -1, ord_lender_id = -2,'
		.	' ord_misc_id = -1, ord_update_for = "", ord_update_by = "",'
		.	' ord_payment_received = "N",'
		.	' ord_fee_report = 0, ord_fee_lender = 0, ord_fee_inspection = 0,'
		.	' ord_fee_rush = 0, ord_fee_payment = 0, ord_fee_printing = 0,'
		.	' ord_fee_handling = 0, ord_fee_shipping = 0, ord_fee_updated_order = 0,'
		.	' ord_fee_total = 0, ord_fee_paid = 0, ord_fee_credits = 0, ord_fee_refunded = 0,'
		.	' ord_fee_balance_due = 0, ord_share_us = 0, ord_share_cam = 0, ord_net_amount = 0,'
		.	' ord_lender_spcl_data = ""'
		.	' WHERE ord_entered_by = ' . $ord_entered_by;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Unable to reset order for report type change: " . mysqli_error($conn) . '  SQL: ' . $sql);
		$err = "Unable to reset order for report type change. Cannot continue. "
			. "If the problem persists, please contact Tech Support.";
		$action = '';
	}
	
	// Delete any existing HUD record.
	$sql = "DELETE FROM lender_hud_data "
		.	"WHERE HUD_ord = -1 AND HUD_entered_by = " . $ord_entered_by;
	$qry = mysqli_query($conn, $sql);
}
	 
// Get order data from orders_temp.
if ($err == '') {
	$sql =	"SELECT * FROM orders_temp "
		.	"WHERE ord_entered_by = " . $ord_entered_by;
	$qry = mysqli_query($conn, $sql);
	
	if (!$qry) {
		trigger_error("Failed when retrieving temp order record: " . mysqli_error($conn) . '  SQL: ' . $sql);
		$err = "Unable to retrieve order info.  Please try completing your order later.  If the "
			 . "problem persists, contact Tech Support.";
		
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No incomplete order information found.  Please begin a new order.";
		mysqli_free_result($qry);
		
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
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

// Clent & CA data.
if ($err == '') {
	$sql= "SELECT cam.*, ca1.ca_name, ca1.ca_type, ca1.ca_inspections_enable "
		. "FROM cam LEFT JOIN ca1 ON cam.cam_id = ca1.ca_cam "
		. "WHERE cam_id = " . $ord_cam . " AND ca_id = " . $ord_ca;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Unable to retrieve supplemental info:\r\n  Err: " . mysqli_error($conn) 
			. "/r/n  SQL: " . $sql . "\r\n");
		$err = "Unable to retrieve needed info.  Please try completing your order later.  If the "
			 . "problem persists, contact Tech Support.";
			 
	} elseif (mysqli_num_rows($qry) == 0) {
		trigger_error("No cam and association info returned for new order being entered by user " 
			. $ord_entered_by . ":  SQL: " . $sql . "\r\n  CAM or CA code in home data may be bad");
		$err = "Could not retrieve association info. Please advise Tech Support.";
		mysqli_free_result($qry);
		
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		$camname = HTMLPrep($cam_name);
		$assnname = HTMLPrep($ca_name);
		mysqli_free_result($qry);
	}
}
	
// Get date of last inspection. (Default is set above.)
if ($err == '' && $cam_inspections_enable == "Y" && $ca_inspections_enable == "Y") {
	$sql =	"SELECT MAX(insp_done_date) AS last_insp FROM inspections "
		.  	"WHERE insp_home_id = " . $ord_home
		.	" AND insp_status <> 9";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		// Error is not critical, but show for testing.
		$txt = "Error retrieving last inspection. UID: " . $un
			 . "  HomeID:" . $ord_home . "\n  Error: " . mysqli_error($conn) 
			 . '\n  SQL: ' . $sql . "\n";
		trigger_error($txt);
	} else {
		if (mysqli_num_rows($qry) > 0) {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
			if (GoodDate($last_insp)) $last_insp = date('Y-m-d', strtotime($last_insp));
			else $last_insp = '2000-01-01';
		}
		mysqli_free_result($qry);
	}
}

// We need to get list of products here, so that any addendum can be shown on page.
//	Put list into array.

$prodAry = array();
if ($err == '') {
	$sql = "SELECT products.*, addendums.* FROM products "
		.	"LEFT JOIN addendums ON products.prod_adden_id = addendums.adden_id "
		.	"WHERE prod_cam = " . $ord_cam
		.	" AND prod_ca_types LIKE '%" . $ca_type . "%'";
	if ($ut == "Public User") {
		$sql .= ' AND (prod_avail_to = "Anyone" OR prod_avail_to LIKE "%' . $ur . '%") ';
	} else {
		$sql .= ' AND NOT prod_avail_to = "No One" ';
	}
	$sql .= 'ORDER BY prod_display_order, prod_display_name';
	$qry = mysqli_query($conn, $sql);

	if (!$qry) {
		trigger_error("Unable to retrieve list of available products: " . mysqli_error($conn) . '  SQL: ' . $sql);
		$err = "Unable to retrieve list of available products.  Cannot continue.  If the problem "
			. "persists, please contact Tech Support."; 

	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No products are currently available for this company. Please advise Tech Support.";
		mysqli_free_result($qry);
		
	} else {
		while ($row = mysqli_fetch_assoc($qry)) {
			if ($ord_home_state == "WA" && $row['prod_id'] == 5) continue;
			if ($ord_home_state != "WA" && $row['prod_id'] == 4) continue;
			if ($row['prod_adden_include'] == "N" || $row['prod_adden_id'] < 1) {
				// Addendum fields will be null.  Initialize.
				$row['adden_id'] = -1;
				$row['adden_name'] = '';
				$row['adden_pages'] = 0;
				
			} elseif ($row['prod_adden_include'] == "A" && strlen($row['prod_adden_sql']) > 0) {
				// If addendum is added "as needed", see if this order qualifies.
				$sqlA = "SELECT COUNT(*) AS recs FROM orders_temp "
					.	"WHERE ord_entered_by = " . $ord_entered_by . " AND "
					.	str_replace("'", '"', $row['prod_adden_sql']);
				$qryA = mysqli_query($conn, $sqlA);
				if (!$qryA) {
					trigger_error("Syntax error in the addendum select logic: "
						. mysqli_error($conn) . '  SQL: ' . $sql);
					$err = "Error retrieving needed info. If the problem persists, please contact Tech Support.";
				} else {
					$rowA = mysqli_fetch_row($qryA);
					if ($rowA[0] == 0) {
						// product does not get addendum
						$row['adden_id'] = -1;
						$row['adden_name'] = '';
						$row['adden_pages'] = 0;
					}
					mysqli_free_result($qryA);
				}
			}
			
			// See if special pricing applies.
	
			$sql2 = "SELECT spcl_price FROM special_pricing "
				  . 'WHERE spcl_ca = ' . $ord_ca
				  . ' AND spcl_prod = ' . $row['prod_id'];
			$qry2 = mysqli_query($conn, $sql2);
			if (!$qry2) {
				trigger_error("Failed when checking for special pricing: "
						. mysqli_error($conn) . '  SQL: ' . $sql);
				$err = "Error retrieving needed info. If the problem persists, please contact Tech Support.";
			} else {
				if (mysqli_num_rows($qry2) > 0) {
					$row2 = mysqli_fetch_row($qry2);
					$row['prod_retail'] = $row2[0];
				}
				mysqli_free_result($qry2);
			}
			$prodAry[] = $row;
		} // end of while
		
		mysqli_free_result($qry);
	} // end of good products query
} // end of no error before retrieving products list.

// The product, addendum and special price info are now loaded into the array.
//echo print_r($prodAry);

if ($err == '' && $action == 'selected' && $ut == "Public User") {
	if ($ord_ca == 53 && $prodAry[$selected]['prod_type'] == "Disclosure") {
		$err = "<b>Yarrow Hill Homeowners' Association</b><br><br>"
		. 'Yarrow Hill is a PUD (Planned Unit Development) for which a disclosure/resale report is not a requirement of sale.  The Association???s<br>'
		. 'documents are located on the Yarrow Hill website at <a href="www.cwdgroup.com">www.cwdgroup.com</a>.  Owners (Sellers) can download, print and deliver to a buyer<br>'
		. 'at their discretion.<br>'
		. 'Questions can be directed to CWD Group???s Escrow Team at <a href="mailto: escrow@cwdgroup.com">escrow@cwdgroup.com</a>.'; 
		$action = "blocked";
	
	} elseif($ord_home_blocked == "Y" && $prodAry[$selected]['prod_type'] != "CADocs" 
			&& $prodAry[$selected]['prod_blocked_allow'] == "N") {
		$msg = "There are issues with this home/unit that require that all orders be "
			 . "placed directly with management.  Please contact:<br>"
			 . "&emsp;" . $camname . "<br>"
			 . "&emsp;" . $cam_primary_name . "<br>"
			 . "&emsp;" . "Phone: " . $cam_primary_phone . "<br>"
			 . "&emsp;" . "Email: " . $cam_primary_email . "<br>"
			 . "Include the address, " . $addr;
		$action = "blocked";
	}
}

// Special Logic for CWD
if ($err == '' && $action == 'selected') {
	if ($ord_ca == 53 && $prodAry[$selected]['prod_type'] == "Disclosure") {
		$err = "<b>Yarrow Hill Homeowners' Association</b><br><br>"
		. 'Yarrow Hill is a PUD (Planned Unit Development) for which a disclosure/resale report is not a requirement of sale.  The Association???s<br>'
		. 'documents are located on the Yarrow Hill website at <a href="www.cwdgroup.com">www.cwdgroup.com</a>.  Owners (Sellers) can download, print and deliver<br>'
		. 'documents to a buyer at their discretion.<br><br>'
		. 'Questions can be directed to CWD Group???s Escrow Team at <a href="mailto: escrow@cwdgroup.com">escrow@cwdgroup.com</a>.'; 
		$action = "blocked";
	
	} elseif ($ord_ca == 1858 && $prodAry[$selected]['prod_type'] == "Disclosure") {
		$err = "<b>The Pointe, A Planned Unit Development</b><br><br>"
		. 'This association does not require a Resale Certificate for a sale. The Association???s '
		. "documents are located on The Pointe's website<br>"
		. 'at <a href="www.cwdgroup.com">www.cwdgroup.com</a>. Owners (Sellers) can download, print and '
		. 'deliver documents to a buyer at their discretion.<br><br>'
		. 'Questions can bedirected to CWD Group???s Escrow Team at <a href="mailto: escrow@cwdgroup.com">escrow@cwdgroup.com</a>.'; 
		$action = "blocked";
	}
}

$confirmMsg = '';
if ($err == '' && $action == 'selected') {
	
	// Test for a recent order for this home and report type.  
	$myDate = date('Y-m-d', strtotime(date('Y-m-d', time()) . " - 60 days"));
	
	$sql = "SELECT ord_number AS old_number, ord_update_for AS old_update_for, "
		 . "ord_entered_time AS old_entered_time, ord_rqstr_name AS old_rqstr_name, "
		 . "ord_rqstr_company AS old_rqstr_company "
		 . "FROM orders WHERE "
	     . "ord_home = " 	. $ord_home . " AND "
		 . "ord_prod_id = " . $prodAry[$selected]['prod_id'] . " AND "
		 . "NOT ord_status = 'Cancelled' AND "
		 . "ord_entered_time > '" 	. $myDate . "'";
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed checking for previous orders:\n  Err: " 
			. mysqli_error($conn) . '\n  SQL: ' . $sql . "\n");
		// this ignores the bad query
		$action = "confirmed";
		
	} else {
		$recs = mysqli_num_rows($qry);
		if ($recs > 0) {
			if ($recs == 1) $confirmMsg = "NOTE!!  An order for this report for this home has";
			else $confirmMsg = "NOTE!! Orders for this report for this home have";
			$confirmMsg .= " been entered in the past 60 days:\\n";
			while ($row = mysqli_fetch_assoc($qry)) {
				extract($row);
				if ($old_update_for > '') $confirmMsg .= " Update ";
				else $confirmMsg .= " Order ";
				$confirmMsg .= $old_number . " entered " . date('M d', strtotime($old_entered_time))
					  . " by " . $old_rqstr_name;
				if ($old_rqstr_company > '') $confirmMsg .= " of " . $old_rqstr_company;
				$confirmMsg .= "\\n";
			}
			if ($ord_cam == 12 && $prodAry[$selected]['prod_type'] == "Escrow") {
				$confirmMsg .= "\\nThis order may be downloaded or updated for 90 days following "
					. "original delivery.  If you need to update the information, please contact CMI.";
			}
			if ($ord_cam == 492 && $prodAry[$selected]['prod_type'] == "Disclosure") {
				$confirmMsg .= "\\nThis order may be updated at no charge for up to 90 days from the "
					. "date it was originally delivered.";
			}
			$confirmMsg .= "\\n\\nTo continue entering a new order, click OK. "
				. "To abort the new order, click Cancel.";
			// leave action set to "selected" to trigger correct message.
		} else {
			// no previous order found
			$action = "confirmed";
		}
		mysqli_free_result($qry);
	} // end of good query
} // end of no errors before multiple orders test

// If report was confirmed, needed data is in array.  Load into temp record.
if ($err == '' && $action == "confirmed" && $selected > -1 && array_key_exists($selected, $prodAry)) {
	
	$pages = $prodAry[$selected]['prod_pages'] + $prodAry[$selected]['adden_pages']	;
	if ($prodAry[$selected]['prod_hardcopy_offer'] == "N") {
		$prntit = "N";
	} else {
		$prntit = $ord_print;
	}
	
	$testtext = $escrowName . $escrowEmail . $escrowPhone;
	if (strlen($testtext) > 0) {
		$ord_notes = "Actual Title Company is:<br>" . $escrowName . '<br>' 
			. $escrowEmail . '<br>' . $escrowPhone;
		$ord_addl_emails = $escrowEmail;
	}
	
// Show owner balances on report? Y=Yes; N=No; A=n/a; C=Contact Agency; P=Yes, Payable to Agency
// Default is "A".  Reset to "Y" if closing_info is "Y".
				
	$sql = "UPDATE orders_temp SET "
		 . 'ord_prod_id = '			. $prodAry[$selected]['prod_id'] . ', '
		 . 'ord_report_type = "' 	. $prodAry[$selected]['prod_type'] . '", '
		 . 'ord_report_form = "' 	. $prodAry[$selected]['prod_form'] . '", '
		 . 'ord_print = "'			. $prntit . '", '
		 . 'ord_report_pages = '	. $pages . ', '
		 . 'ord_adden_id = '		. $prodAry[$selected]['adden_id'] . ', '
		 . 'ord_closing_info ="'	. $prodAry[$selected]['prod_closing_info'] . '", '
		 . 'ord_owner_balances = "' . $prodAry[$selected]['prod_owner_balances'] . '", '
		 . 'ord_advance_pmts ="'	. $prodAry[$selected]['prod_advance_pmts'] . '", '
		 . 'ord_fee_report = '		. $prodAry[$selected]['prod_retail'] . ', '
		 . 'ord_notes = "'			. $ord_notes . '", '
		 . 'ord_addl_emails = "'	. $ord_addl_emails . '", ';
		 
	if ($prodAry[$selected]['prod_closing_info'] == "Y") {
		$sql .= 'ord_show_closing_msg = "Y"';
	} else {
		$sql .= 'ord_show_closing_msg = "N" ';
	}
	
	$sql .= "WHERE ord_entered_by = " . $ord_entered_by;
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed when adding report selection to the order: " . mysqli_error($conn) 
			. '  SQL: ' . $sql);
		$err = "Unable to add your report selection to the order.  If the problem persists, "
				. "please contact Tech Support.";
	} else {
		// everything is OK.  set up to move on.
		$myprod = $prodAry[$selected]['prod_type'];
		if ($myprod == "Lender") {
			$lnk = "adiNewOrder2a.php";
		} elseif ($ord_cam ==  492 && $ord_home_state == 'NV' && $myprod == "Disclosure") {
			$lnk = "adiCMG_Disclosures.php";
		} else {
			$lnk = "adiNewOrder3.php";
		}
		$action = "goto";
		
		if ($myprod == "CAInfo" || $myprod == "Occupancy" || $myprod == "NC Realtor") {
			// these 3 require payment by requestor's credit card
			$txt = Chargebacks("NewOrder3[Rqstr]", $ord_rqstr_email, $ord_rqstr_phone); 
			$b = explode("|", $txt);
			if ($b[1] != 'N') {
				// card is blocked
				$err = "We regret that we cannot accept your order for this Report due to "
					. "unresolved payment issues.<br>Please contact Customer Service at "
					. "(877) 278-5188 to get this resolved.";
				$action = 'blocked';
				$lnk = '';
			}
		}	
	}
}
		
if ($action == "delete" || $action == "blocked") {
	// Delete the temp record.
	$sql = "DELETE FROM orders_temp WHERE ord_entered_by = " . $ord_entered_by;
	$qry = mysqli_query($conn, $sql);
	
	// Remove any uploaded form and its data.
	RemoveManualLenderForm($conn, $cam_code, $ord_cam, $un);
	
	$_SESSION['sn_new_order'] = "N";
	if ($action == "delete") {
		// Go to main page.
		$action = 'goto';
		$lnk = "adiMain.php";
	}
}

if ($action == "keep") {
	$_SESSION['sn_new_order'] = "N";
	$action = 'goto';
	$lnk = "adiMain.php";
}

if ($action == "newhome") {
	$action = 'goto';
	$lnk = "adiNewOrder1.php";
}

mysqli_close($conn);

$insp_flag = false;

if ($err > '') $_SESSION['sn_new_order'] = "N";
$sn_user_cam = $_SESSION['sn_user_cam'];

session_write_close();

?>


<!DOCTYPE HTML>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta http-equiv="Expires" content="0">
    <meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
    <meta http-equiv="Cache-control" content="no-cache">

<title>Select Report Type</title>

<style>
	p.top {margin-top:0px; margin-bottom:6px; line-height:97%;}
	p.middle{margin-top:6px; margin-bottom:6px; line-height:97%;}
	p.bottom{margin-top:6px; margin-bottom:15px; line-height:97%;}
	    a {
        color: #a00000 !important; /* Use !important to override Bootstrap */
    }
</style>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>
<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var msg = "<?php echo str_replace('"', "'", $msg);?>";

//alert("OK?");

if (msg > '') alert(msg);

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function Cancelled()
{
	var msg = "Are you sure that you want to abandon this order?  Click 'OK' to quit now or 'Cancel' to stay on this page.";
	if (confirm(msg)) {
		SubmitIt('delete');
	}
}

function Selected(id)
{
	document.getElementById("selected").value = id;
	SubmitIt('selected');
}

function ShowIncludedDocs(rpt)
{
	var url = "adiDocsIncluded.php?cam=<?php echo $ord_cam;?>&ca=<?php echo $ord_ca;?>&rpt=" + rpt;
	windowname = "whats_included";
	newwindow = window.open(url,"whats_included",'height=500,width=400,top=50,left=100,scrollbars=yes');
	if (window.focus) {newwindow.focus()}
	return false;

}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiNewOrder2);
	document.adiNewOrder2.submit();
}

function TestEscrow(idx)
{
	if (idx == undefined) {
		alert("No idx");
		return;
	}
	e1 = '';
	e2 = '';
	e3 = '';
	e1 = document.getElementById('escrowName').value;
	e2 = document.getElementById('escrowEmail').value;
	e3 = document.getElementById('escrowPhone').value;
	
	if (e1== '' || e2 == '' || e3 == '') {
		alert("You must provide all of the actual title company's contact information.");
		return;
	}
	
	Selected(idx);
}
	
</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
table {	border-style:none }

</style>

</head>
<body>

<form name="adiNewOrder2" action="adiNewOrder2.php" method="post">

<input type="hidden" name="action" 		id="action" 	value="<?php echo $action;?>" />
<input type="hidden" name="selected" 	id="selected" 	value="<?php echo $selected;?>" />

<?php PageHeader('Step 2-Select Report Type');?>

<?php
	if ($err > '') {
		echo '<br>' . $err . '<br><br>';
		echo '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
		die();
	}
?>

   <div class="modal fade" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Escrow/Demand</h5>
					<?php
                    // <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					$i = -1;
					foreach($prodAry as $i => $a) {
						if ($a['prod_type'] == 'Escrow') {
							break;
						}
					}?>
                </div>
                <div class="modal-body">
                    <h3>Are you a third party purchasing this report on behalf of an actual title company?</h3>
					<br>If so, click &quotYes&quot and provide the actual title company's information as requested.
					<br>If you are the actual title company, click &quotNo&quot.<br><br>
					<b>Important!</b><br>If you are a third-party purchaser and do not provide the title company
					information, your order is subject to cancellation WITHOUT any type of refund of the order fees. 
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="Selected('<?php echo $i;?>')" data-bs-dismiss="modal">No</button>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" 
                        data-bs-target="#escrowInformation">Yes</button>
                </div>
            </div>
        </div>
    </div>


    <!-- Escrow Information Modal -->
    <div class="modal fade" id="escrowInformation" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Escrow Information</h5>
                </div>
                <div class="modal-body">
                    <h3 class="text-center">IMPORTANT!</h3>
                    <p class="text-center"><strong>If an order is being placed by a third-party company on behalf of a title company, 
                    and the actual title company contact information is NOT provided below, that order is subject to 
                    cancellation WITHOUT any type of refund.</strong></p>
                    
                    <div class="mb-3">
                        <label class="form-label">Name of the ACTUAL title company facilitating the transaction</label>
                        <input type="text" class="form-control" name="escrowName" id="escrowName">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email Address of the ACTUAL title company</label>
                        <input type="email" class="form-control" name="escrowEmail" id="escrowEmail">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Phone Number of the ACTUAL title company</label>
                        <input type="tel" class="form-control" name="escrowPhone" id="escrowPhone">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" onclick="SubmitIt('keep')">Finish Order Later</button>
                    <button type="button" class="btn btn-primary" onclick="TestEscrow('<?php echo $i;?>')">Continue</button>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="container">
<div class="row mt-4">
            <div class="col-12">
 <table style="width:99%; margin-top:5px">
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
			</table>
        </td>
        
        <td style="text-align:right; vertical-align:top">
        	<table style="border-spacing:1px; float:right">
            	<tr>
            		<td style="text-align:left">
            			<a href="javascript: Cancelled()">Don't Enter This Order</a>
            		</td>
            	</tr>            				
            	<tr>
            		<td style="text-align:left">
            			<a href="javascript: SubmitIt('keep')">Finish This Order Later</a>
            		</td>
            	</tr><?php						
				if (!$ord_update_for > '') { ?>
                    <tr><td style="text-align:left; padding-top:8px">
                        <a href="javascript: SubmitIt('newhome')">Change Home/Association</a>
                    </td></tr><?php 
				} ?>
   			</table>
        </td>
    </tr>         
    <tr>
        <td colspan="2" class="adiblue" style="text-align:center; padding-top:10px">
        	<b>Please confirm above that you have selected the correct home and association, then click one of the buttons below to select your report.</b>
        </td>
    </tr>    
    <tr>
        <td colspan="2" class="smallnote" style="text-align:center; padding-top:2px">
        	If either the home or the association is <u><i>not</i></u> correct, click <a href="javascript: SubmitIt('newhome')">here</a>.
        </td>
    </tr><?php
	if ($ord_home_blocked == "Y" && $ut != "Public User") { ?>
    <tr>
        <td colspan="2" style="text-align:center; color:red; padding-top:10px">
            <b>This home is blocked from ordering by the public.</b>
        </td>
    </tr><?php
	} ?>

</table>

<table style="width:80%; margin-left:auto; margin-right:auto; margin-top:20px; margin-bottom:10px">
<?php
	foreach($prodAry as $idx => $row) {
		extract($row); ?> 
	<tr style="margin-top:10px; margin-bottom:10px; width:20%">
		<td style="text-align:center; vertical-align:middle; padding-bottom:20px">
			<?php
			if ($prod_type == "Escrow") { ?>
				<button type="button" data-bs-toggle="modal" 
					data-bs-target="#staticBackdrop"><?php echo $prod_display_name;?></button>
			
			<?php } else { ?>
				<input type="button" name="cmdSelect" id="cmdSelect" 
					style="border-style:solid; border-width:2px"
					value="<?php echo $prod_display_name;?>" 
					onclick="Selected('<?php echo $idx;?>')" />
			<?php } ?>
		</td>
		<td style="text-align:left; vertical-align:middle; padding-left:20px; padding-right:0px; 
			padding-bottom:20px; width:50%"><?php
			$txt = $prod_description;
			if ($adden_name > '') $txt .= '<br>(Includes ' . $adden_name . ' Addendum.)';
			if ($prod_type == "Lender") 
				$txt .= '<br><i>Your custom report can be added for an additional fee.</i>';
			echo $txt;?>
		</td>
	
		<td style="text-align:right; vertical-align:middle; padding-bottom:20px;
			padding-left:10px; padding-right:15px">
		<?php
			$price = $prod_retail;
			
			// If inspection is required, flag with asterisk and add that cost.
			$insp_amt = 0;
			$insp_msg = 'N';
			
			if ($cam_inspections_enable != 'N' 
			&& $ca_inspections_enable != 'N' 
			&& $prod_inspections_enable == 'R') {
					
				// Calculate days since last inspection.
				$mytime = (time() - strtotime($last_insp)) / 60 / 60 / 24;
				
				// If not recently enough, or inspections are forced, add the inspection.
				if ($mytime > $cam_inspections_days || $cam_inspections_force == "Y") {
					$insp_amt = $cam_inspections_cam + $cam_inspections_us;
					$insp_msg = "Y";
					$insp_flag = true;					
				}
			}
			
			$price = $price + $insp_amt;
			$price_txt = ''; 
			if ($prod_form == "RCW_64") $price_txt = "*";
			elseif ($insp_amt > 0) $price_txt = "*"; 
			$price_txt .= "$" . number_format($price, 2);
			$txt = $prod_type . "_price";
		?>
			
			<input type="text" name="<?php echo $txt;?>" id="<?php echo $txt;?>" size="6" 
				style="border:none; text-align:right; font-family:'Times New Roman', Times, serif; 
				font-size:16px" value="<?php echo $price_txt;?>" readonly />
		</td>

		<td style="vertical-align:middle; padding-bottom:20px">
			<a href="javascript: ShowIncludedDocs('<?php echo $prod_type;?>')">
				What's Included?</a>
		</td>
	</tr><?php			
	} 	// end of foreach ?>
</table><?php 

	if ($ord_home_state == "WA") { ?>
		<p style="text-align:center; margin-bottom:0px">
			*&nbsp;A $25.00 Processing is added to the price shown.
		</p><?php
	} 
		
	if ($insp_flag) {
		$insp_amt = $cam_inspections_cam + $cam_inspections_us;
		$insp_txt = strtolower(substr($cam_inspections_text, 0, 1)) 
			. substr($cam_inspections_text, 1);?>
		<p style="text-align:center; margin-bottom:0px">
			*&nbsp;Includes $<?php echo number_format($insp_amt, 2);?>&nbsp;for required <?php
			echo $insp_txt;?>
		</p><?php
	} ?>
	<p class="adiblue" style="text-align:center; font-weight:bold; margin-top:15px">
		Click the button for the report you need.
	</p>

<script type="text/javascript">

	var camtype = "<?php echo $cam_type;?>";
	var clntuser = "<?php if ($sn_user_cam > 0) echo 'Y'; else echo 'N';?>";
	if (clntuser == "Y" || camtype == "I") document.getElementById('CAMRow').style.display = "none";

	var confirmMsg = "<?php echo str_replace('"', "'", $confirmMsg);?>"
	var actn = "<?php echo $action;?>";
	
	if (confirmMsg > '') {
		if (confirm(confirmMsg)) {
			SubmitIt("confirmed");
		} else {
			actn = '';
		}
	}
	
	document.getElementById("action").value = '';
	
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
