<?php

include_once("adiInclude.php");
SessionSet(false, "adiNewOrder2");

/*
This page allows the user to select the report type.
For Updates, user is automatically forwarded to options page and this one is bypassed.

	2022-12-16
		Added, then moved to NewOrder1, logic to check for end-of-year holidays and show warning.
	2022-11-27
		Define ord_cam & ord_ca to prevent undefined variables in ShowIncludedDocs().
	2022-05-10
		Block disclosure reports for CWD association The Pointe, ID 1858. Also found that
		  similar blocks were not being displayed due to action being set to "goto". Changed
		  that to leave action set to "blocked" and putting message in $err versus $msg.
	2022-03-17
		Added error reporting when no CAM or CA data found.
	2021-06-18
		Added test for no cam/ca records returned.
	2021-06-17
		Use ord_entered_by for all retrievals and table updates except the initial one,
		  which uses $user. ($user is set to user's user_id if admin is completing an
		  order started by a customer. Otherwise it is set to uid.)
	2021-05-15
		Slight change to the blocked credit cards message.
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2021-05-01
		Added test for blocked requestor credit card when selected product is CAInfo,
		  Occupancy, or NC Realtor. If found, message is displayed and order is cancelled.
		This prevents no allowed payment methods on NewOrder3.
	2021-04-30
		Allowed for revised page adiCMG_Disclosures. It is now a regular page versus
		  a pop-up. User is taken there vs NewOrder3 if order is for a CMG Disclosure.
		Deleted misc old logic that had been commented out.
	2021-01-27
		Commented out special logic for Nexus (1692). Per Amber at CWD, CWD will now
		  process Lender reports for them.
	2020-12-26
		Trying to trap error in CWD special logic for Nexus (1692) that prevents Lender
		  reports from being ordered. Was getting invalid index.
	2020-11-09
		Corrected bugs where previous error was not being tested before testing for CMG
		  association Nexus and products key did not exist.
	2020-09-25
		Do not offer Lender report to CWD association 1692, Nexus.	
	2020-07-20
		Reset ord_lender_id to -2 (versus -1) upon arrival.
	2019-11-27
		Delete any existing HUD record on page load.
	2019-09-03
		For CMI, added "What's Included?" link to descripton.  This opens adiDocsIncluded
		  in a pop-up.
	2019-08-19
		Allowed for the finishing of an incomplete order by another user when user_id
		  is passed via session var 'sn_new_order_user'.
	2019-08-06
		Warning for prior orders was not continuing if OK was clicked.
	2019-08-01
		Added pop-up displayed when a Disclosure for CMG is selected. Requires confirming
		  the conditions attached to the report.
	2019-05-23
		Required inspection message was displaying when it should not.
	2019-04-28
		Don't default payment method for new orders.
	2019-03-19
		Use new field ord_entered_by to retrieve data instead of ord_rqstr_id.
	2018-07-12
		Don't list product if it's CA type is not included in new field prod_ca_types.
	2017-10-19
		Added special text for NV Disclosures for $20 electronic delivery charge.
	2017-08-21
		Removed all sid= in URLs.
	2017-08-04
		SessionSet had already been added.
		Removed all $sid.
		Removed all SessionLink.
		If lender was selected ord_lender_id was being set to 2 (select).  Changed
		 to select -1 (standard form). This is done on every load on this page.
	2016-08-19
		If Lender Form is selected, set lender_id to -2 ("Select" on New Order 2a).
		Otherwise, set to -1.
	2016-07-12
		Custom logic for CWD to block public users from ordering a Disclosure report
		 for Yarrow Hill, 53. Show message.
	2016-05-10
		Custom logic for AMS to not offer the Super Priority Lien report for the
		Palms associations, 941 and 942.
	2016-02-22
		Clear new field ord_lender_spcl_data upon reading data for this page.
		Save that field (blank as of this revision) when updating orders_temp.
	2015-12-20
		New session handler.
		Removed SQL from errors and put into trigger_errors.
	2015-09-10
		Updated mysql_ functions.
	2015-08-01
		Corrected bug in display of inspection text at bottom.
	2015-07-14
		Modified to allow selection of some options from NewOrder3 to remain if the user
		backs up to this page.  Any disallowed options based upon new product selected
		are cleared when the user returns to NewOrder3.
	2015-06-24
		Verified session write close.
	2015-05-22:
		Reset charges to zero and clear any custom reports when arriving.
		
	2015-03-06 00:03:53
		Processed by HTML_to_CSS.

	2014-12-12: 
		Added logic to remove uploaded lender form and associated data when order
			is cancelled.
		Replaced outdated HTML tags with CSS.

	A report can have up to 2 components:
	1) The report itself (Disclosure, Lender, etc.)
	2) An addendum, which is included in the base report price.  (Fee may be added later.)
	
	Addition of an addendum is controlled by the products data.  Field prod_adden_include
	says if it is added.  prod_adden_id identifies which one.  prod_adden_sql defines the
	SQL to use to see if it applies.

	SELECTION OF CUSTOM LENDER REPORT HAS BEEN MOVED TO NewOrder2a.
	
	2013-05-29
		Field cam_collections_order has been replaced by field prod_blocked_allow.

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
		 . 'ord_fee_report = '		. $prodAry[$selected]['prod_retail'] . ', ';
		 
	if ($prodAry[$selected]['prod_closing_info'] == "Y") {
		$sql .= 'ord_show_closing_msg = "Y" ';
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
    <title>Select Report Type</title>
    
    <script src="adiInclude.js?random=<?php echo rand();?>"></script>
    <link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">
    
    <style>
        .product-row {
            margin-bottom: 1.5rem;
            padding: 1rem;
            border-bottom: 1px solid #eee;
        }
        .price-display {
            border: none;
            text-align: right;
            font-family: 'Times New Roman', Times, serif;
            font-size: 16px;
            background: transparent;
        }
    </style>
</head>
<body>
<div class="container">
    <!-- Main Form -->
    <form name="adiNewOrder2" action="adiNewOrder2.php" method="post">
        <input type="hidden" name="action" id="action" value="<?php echo $action;?>" />
        <input type="hidden" name="selected" id="selected" value="<?php echo $selected;?>" />
        
        <?php PageHeader('New Order - Step 2<br>Select Report Type');?>
        
        <?php if ($err > ''): ?>
            <div class="alert alert-danger">
                <?php echo $err; ?>
                <br><br>
                <a href="adiMain.php">Main Menu</a>
            </div>
            <?php die(); ?>
        <?php endif; ?>

        <!-- Property Information -->
        <div class="row mt-4">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-body">
                        <div class="row mb-2" id="CAMRow">
                            <div class="col-md-4">
                                <?php echo ($cam_type == "C") ? "Collection Agency:" : "Management Firm:"; ?>
                            </div>
                            <div class="col-md-8">
                                <strong><?php echo $camname;?></strong>
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-md-4">Association Name:</div>
                            <div class="col-md-8">
                                <strong><?php echo $assnname;?></strong>
                            </div>
                        </div>
                        <div class="row mb-2">
                            <div class="col-md-4">Home Address:</div>
                            <div class="col-md-8">
                                <strong><?php echo $addr;?></strong>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4">City/State/Zip:</div>
                            <div class="col-md-8">
                                <strong><?php echo $csz;?></strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="d-grid gap-2">
                    <button type="button" class="btn btn-outline-danger" onclick="Cancelled()">Don't Enter This Order</button>
                    <button type="button" class="btn btn-outline-primary" onclick="SubmitIt('keep')">Finish This Order Later</button>
                    <?php if (!$ord_update_for > ''): ?>
                        <button type="button" class="btn btn-outline-secondary" onclick="SubmitIt('newhome')">Change Home/Association</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Product Selection -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="text-center mb-4">
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#staticBackdrop">
                        Escrow
                    </button>
                </div>

                <?php foreach($prodAry as $idx => $row): ?>
                    <div class="product-row">
                        <div class="row align-items-center">
                            <div class="col-md-3 text-center">
                                <button type="button" class="btn btn-primary" onclick="Selected('<?php echo $idx;?>')">
                                    <?php echo $row['prod_display_name'];?>
                                </button>
                            </div>
                            <div class="col-md-6">
                                <?php 
                                $txt = $row['prod_description'];
                                if ($row['adden_name'] > '') 
                                    $txt .= '<br>(Includes ' . $row['adden_name'] . ' Addendum.)';
                                if ($row['prod_type'] == "Lender")
                                    $txt .= '<br><i>Your custom report can be added for an additional fee.</i>';
                                echo $txt;
                                ?>
                            </div>
                            <div class="col-md-3 text-end">
                                <?php
                                $price = $row['prod_retail'];
                                $insp_amt = 0;
                                $insp_msg = 'N';
                                
                                if ($cam_inspections_enable != 'N' && $ca_inspections_enable != 'N' 
                                    && $row['prod_inspections_enable'] == 'R') {
                                    $mytime = (time() - strtotime($last_insp)) / 60 / 60 / 24;
                                    if ($mytime > $cam_inspections_days || $cam_inspections_force == "Y") {
                                        $insp_amt = $cam_inspections_cam + $cam_inspections_us;
                                        $insp_msg = "Y";
                                        $insp_flag = true;                    
                                    }
                                }
                                
                                $price = $price + $insp_amt;
                                $price_txt = '';  
                                if ($insp_amt > 0) $price_txt = "*"; 
                                $price_txt .= "$" . number_format($price, 2);
                                $txt = $row['prod_type'] . "_price";
                                ?>
                                <input type="text" name="<?php echo $txt;?>" id="<?php echo $txt;?>" 
                                    value="<?php echo $price_txt;?>" readonly class="price-display" />
                                <a href="javascript:ShowIncludedDocs('<?php echo $row['prod_type'];?>')" 
                                    class="ms-2">What's Included?</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </form>

    <!-- Escrow Modal -->
    <div class="modal fade" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Escrow</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <h3>Are you purchasing for an escrow company?</h3>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">No</button>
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
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <h3 class="text-center">IMPORTANT!</h3>
                    <p class="text-center"><strong>If the order is placed by a third-party company on behalf of a title company, 
                    and the requested title company contact information is NOT provided, that the order is subject to 
                    cancellation WITHOUT any type of refund of order fees.</strong></p>
                    
                    <div class="mb-3">
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="escrowAgree" id="escrowAgreeYes">
                            <label class="form-check-label" for="escrowAgreeYes">Yes</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="escrowAgree" id="escrowAgreeNo" checked>
                            <label class="form-check-label" for="escrowAgreeNo">No</label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Name of the ACTUAL title company facilitating the transaction</label>
                        <input type="text" class="form-control" id="escrowName">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email Address of the ACTUAL title company</label>
                        <input type="email" class="form-control" id="escrowEmail">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Phone Number of the ACTUAL title company</label>
                        <input type="tel" class="form-control" id="escrowPhone">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel Order</button>
                    <button type="button" class="btn btn-primary">Submit</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Original JavaScript functions remain the same
    var camtype = "<?php echo $cam_type;?>";
    var clntuser = "<?php if ($sn_user_cam > 0) echo 'Y'; else echo 'N';?>";
    if (clntuser == "Y" || camtype == "I") document.getElementById('CAMRow').style.display = "none";

    var confirmMsg = "<?php echo str_replace('"', "'", $confirmMsg);?>";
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

</body>
</html>