<?php
//ini_set('memory_limit', '150M');

include_once("adiInclude.php");
include_once("eUnifyBalances.php");
SessionSet(false, "adiApproveOrder");

// Set lender question debugging:
$ques_debugging = false;

// var_dump($_POST);

/*
	2025-04-16
		Changed all "SmartForm" to "Automated Lender Form".
	2025-04-11
		Per CWD, only show SA Balance for Demands. Remove SA Payment Info from page.
		Master fees are included in regular assessments, so don't show them, either.

	This page allows entry of the home's closing information, and displays (but does not edit) the assocition's
	critical items.  User is warned if any CA critical items are missing and, if so, is blocked from continuing.
	Home data is saved when user continues.

	There are 4 special fields that control balances, advance payments, printing of "make check payable to":
	
		ord_closing_info 		- If no, no "make check payable to" or remittance coupons are printed.
		ord_show_closing_msg	- If yes, closing notes are printed even if ord_closing_info is No. If No, this 
									info is NOT printed.  (Proration is printed ONLY if closing info is printed.)
		ord_advance_pmts		- Print or don't print the advance payments section.  If "N", the "recurring payments"
									are printed.
		ord_owner_balances		- Controls if and what type of owner balance or attorney info is printed:
									N = No owner balances are printed, at all.
									Y = Print normal owner balances.
									C = Contact attorney or collection agency (shows agency info)
									P = Print balance, but check is payable to collection agency or attorney.
										(Also shows attorney info and, if closing info, provides coupon for this putpose.)
										
	If ord_defaults_loaded <> "Y", the defaults for the fields above are loaded:
	
		ord_closing_info is set to prod_closing_info.
		if the report type is "ACCert", "Escrow", or "Demand", ord_closing_info is set to "Y".
		
		ord_owner_balances is set to prod_owner_balances if post is blank.
		ord_advance_pmts is set to prod_closing_advance.
		if ord_advance_pmts is now "Y" but ca_advance_pmts is "N", set to "N".
		
		if home_collection, home_lien or home_foreclosure = "Y", and ord_owner_balances is "Y", set ord_owner_balances to "P".
		If Lender Report and Refi, and ord_owner_balances is "N" (not C and not P), set to Y.

		if ord_closing_info = "N" ord_show_closing_msg is set to "N" (else "Y").
*/

/* 
	ACTION SUMMARY
		balances	- Reload balances (only) from Home record.
		cainfo 		- Go to appropriate ca settings page, determined by value of capage.
		cancel		- Don't save.  Just return to order list.  (See above.)
		closemsg	- Just reloads closing message.
	*	continue	- Save data, update status, then, if needed, generate & display report.
		defaults	- Reload closing default info from ca8, products & homes.  (Does not refresh balances.)
		homeinfo 	- Go to HomeInfo page.
		initialize	- Load orders record with all settings from other tables.
		proration	- Just reloads the proration message.
	*	saveonly	- Just save data.  Don't go anywhere.  Used by cainfo and homeinfo.
		update		- Save data and return to previous page.
		specials	- Clears lender_answers for this order so that defaults are reloaded.
		
		USED BY LOGIC:
		generate	- Generate and display the report.
		status		- Update order status.
		refresh		- Causes reload of BOTH balances AND defaults.  (Only used if ord_defaults_loaded is N.)

*/

function ConstCompletedAll()
{
	global $ca_facilities_complete, $ca_const_finished;
	
	if ($ca_facilities_complete != 'Y' && $ca_facilities_complete != 'A') {
		return false;
	}
	if (strlen($ca_const_finished) < 4 || $ca_const_finished == '(unknown)' 
	 || $ca_const_finished == '(Not completed.)') {
	 	return false;
	}
	return true;
}

function LoadBalances($home)
{
	global $conn, $ord_asmt_bal, $ord_mstr_bal, $ord_spcl_bal, $ord_addl_bal, $ord_other_bal,
		$ord_late_fees_bal, $ord_interest_bal, $ord_demand_fees_bal, $ord_atty_fees_bal, 
		$ord_balances_date;
		
// ADD LOGIC HERE FOR CWD TO FETCH FROM eUnify, then update home record.
		
	$sql = "SELECT homes.*, ca_closing_exit1_amt, ca_closing_exit2_amt,"
		.	"ca_closing_exit3_amt, ca_closing_exit4_amt "
		.	"FROM homes INNER JOIN ca8 ON home_ca = ca_id "
		.	"WHERE home_id = " . $home;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = "Function LoadBalances(): " . mysqli_error($conn) . "\n  SQL: " . $sql;
		mysqli_close($conn);
		trigger_error($txt);
		ErrorPage("Failed when retrieving homes balances.", "", PagePop());
		exit;
	}
	if (mysqli_num_rows($qry) == 0) {
		$txt = "Function LoadBalances(): No record returned for home_id " . $home;
		mysqli_free_result($qry);
		mysqli_close($conn);
		trigger_error($txt);
		
		$err = "The record for this home has been deleted or replaced.  To fix:"
			. '<ol style="margin-bottom:0px">'
			.	"<li>&nbsp;Return to the Order Info page.</li>"
			.	"<li>&nbsp;Click the 'Change Order Options' link.</li>"
			.	"<li>&nbsp;In the upper right corner of that page is a link for 'Change Home'.</li>"
			.	"<li>&nbsp;Clicking that link will show a pull-down list for the home on the left side.</li>"
			.	"<li>&nbsp;Re-select the home and save your changes.<br>"
			.	'<li style="margin-bottom:0px">&nbsp;Return to the Approve Order page to complete the order.</li>'
			.	'</ol>';
			
		ErrorPage($err, "", PagePop());
		exit;
	}
	$row = mysqli_fetch_assoc($qry);
	extract($row);
	
	// NumberFromText assures that 0 is returned if field is blank or text.
	$ord_asmt_bal 		= NumberFromText($home_asmt_bal);
	$ord_spcl_bal		= NumberFromText($home_spcl_bal);
	$ord_mstr_bal		= NumberFromText($home_mstr_bal);
	$ord_addl_bal		= NumberFromText($home_addl_bal);
	$ord_park_bal		= NumberFromText($home_park_bal);
	$ord_other_bal		= NumberFromText($home_other_bal);
	$ord_fines_bal		= NumberFromText($home_fines);
	$ord_late_fees_bal	= NumberFromText($home_late_fees);
	$ord_interest_bal	= NumberFromText($home_interest);
	$ord_demand_fees_bal= NumberFromText($home_demand_fees);
	$ord_atty_fees_bal	= NumberFromText($home_atty_fees);
	$ord_balances_date 	= $home_balances_date;
	
	mysqli_free_result($qry);
}

function GetIntWord($val)
{
	global $aryInt;
	foreach ($aryInt as $ary) {
		foreach ($ary as $v => $txt) {
			if ($v == $val) {
				$t = $txt;
				return $t;
			}
		}
	}
	return "Invalid";
}

function NewProject()
{
	global $ca_units_planned, $ca_units_completed, $ca_units_conveyed, $ca_control_turned_over;
	
	$planned = $ca_units_planned;
	$completed = $ca_units_completed;
	$conveyed = $ca_units_conveyed;
	$turned = $ca_control_turned_over == 'Y';
	
	if ($planned == 0 || $completed == 0 
	 || $conveyed == 0 || $planned > $completed 
	 || $conveyed / $completed < .9 || !$turned)
	return true;
	return false;
}

function RecentlyConverted()
{
	// Is this a conversion less than 3 years old?
	global $ca_const_type, $ca_const_finished, $ca_const_year_converted;
	
	if ($ca_const_type != 'C') 					return false;
	if (substr($ca_const_finished,0,1) == "(") 	return true;
	if ($ca_const_year_converted == "(n/a)") 	return false;
	if (strlen($ca_const_year_converted) != 4) 	return true;
	if (!is_numeric($ca_const_year_converted)) 	return true;
	$yrs = date('Y', time());
	$yrs = $yrs - $ca_const_year_converted;
	if ($yrs > 3)								return false;
	return true;
}

function SA_last_year($dte = '')
{
	// returns 'Yes', 'No', '' if last special assessment was within the past year.
	// if only year is recorded, month is not considered.
	
	global $monthAry;
	
	if ($dte == "(never)") return 'No';
	if (substr($dte,0,1) == "(") return '';
	
	$l = strlen($dte);
	if ($l < 4 || $l > 8) return '';
	if ($l == 4) {
		$y = $dte;
		$m = '';
	} elseif ($l == 8) {
		$y = substr($dte,4);
		$m = substr($dte,0,3);
	}
	if (!is_numeric($y)) return '';
	$ynow = date('Y', time());
	if ($ynow - $y > 1) return 'No';
	if ($ynow == $y) return 'Yes';
	// anything left was in previous year.
	if ($m == '') return 'Yes';
	$m = $monthAry[$m];
	$mnow = date('n',time());
	if ($m < $mnow) return 'No';
	return 'Yes';
}

function SA_Text($includeReason=true, $includeAmt=true, $includePmts=true)
{
	global $aryInt, $ca_fin_special_now, $ca_fin_special_planned, $ca_fin_special_reason,
		$ca_fin_special_planned_text, $ca_fin_special_amt, $ca_fin_special_low, 
		$ca_fin_special_high, $ca_fin_special_int, $ord_lender_id;
		
	if ($ca_fin_special_now == 'N' && $ca_fin_special_planned == "N") return "(n/a)";
	
	$txt = '';
	if ($ca_fin_special_now == 'Y') {
		$txt = "Current -\r\n";
		if ($includeReason) $txt .= "  Reason: " . $ca_fin_special_reason . "\r\n";
		if ($includeAmt) {
			$txt .="  Original Amount: ";
			if (!is_numeric($ca_fin_special_amt)) $txt .= $ca_fin_special_amt;
			else $txt .= "$" . number_format($ca_fin_special_amt, 2);
			$txt .= "\r\n";
		}
		if ($includePmts) {
			$txt .= "  Repayment Terms: $" . number_format($ca_fin_special_low, 2);
			if ($ca_fin_special_low != $ca_fin_special_high) {
				$txt .= " - " . number_format($ca_fin_special_high, 2);
			}
			if ($ca_fin_special_int == 'V' || $ca_fin_special_int == 'U') {
				$txt .= " at intervals that vary by owner.";
			} else {
				$txt .= " " . $aryInt[$ca_fin_special_int] . " per owner.";
			}
			if ($ord_lender_id == 78) {  // United Wholesale Condo
				$txt .= "\r\n  Unit Owner's Monthly Obligation: $";
				if ($ca_fin_special_low == $ca_fin_special_high && $ca_fin_special_int == "M") {
					$txt .= number_format($ca_fin_special_low, 2);
				}
			}
		}
	} // end of there is current special assessment
		
	if (strlen($txt) > 0 && $ca_fin_special_planned == 'Y') $txt .= "\r\n";
	if ($ca_fin_special_planned == 'Y') {
		$txt .= "Pending -\r\n";
		if ($includeReason) $txt .= "  Reason: " . $ca_fin_special_planned_text . "\r\n";
		if ($includeAmt) $txt .= "  Original Amount: (not yet determined)\r\n";
		if ($includePmts) $txt .= "  Repayment Terms: (not yet determined)";
	}

	return $txt;
}

// BEGIN PAGE CODE 

// Test for active session:
if (!isset($_SESSION['sn_order'])) {
	die("Approve Order: Order ID unavailable.");
	exit;
}

// Get session vars.
$ut 	= $_SESSION['sn_user_type'];
$un		= $_SESSION['sn_user_name'];
$ord	= $_SESSION['sn_order'];

// Working variables.
$err 		= "";
$msg 		= "";
$warn		= "";		// shows pop-up then cancels
$success	= "";
$lnk 		= "";
$action 	= "";
$badCA9 	= false;
$badCA		= "N";
$badCANote	= "";
$badFacilities = false;
$badRentals	= false;
$established = true;
$ins_last_review = date('Y-m-d', time());
$showAtty 	= "N";
$showHome 	= true;
$showCA 	= true;
$oldest_msg = '';
$eUnify_bad = '';

$misc_id		= -1;
$misc_ord_id	= -1;
$misc_name		= '';
$misc_desc		= '';
$misc_pages		= 0;
$misc_updated	= '';
$lender_name 	= '';
$lender_form 	= '';
$lender_phasing = 'N';
$uploads_bank 	= '';
$lender_active 	= 'N';
$lender_file	= '';
$uploads_bank 	= '';
$badPhasing 	= false;
$oldest_update	= '';

$adden_id 		= -1;
$adden_name 	= '';
$adden_form 	= '';
$adden_layout 	= '';
$adden_pages 	= 0;

$blank_needed	= false;
$blank_there	= false;
$lend_needed 	= false;
$auto_there		= false;
$manual_there 	= false;
$lend_draft_there = false;
$misc_needed	= false;
$misc_there		= false;
$insp_needed	= false;
$insp_there		= false;

//Litigation settings.
$lit_data_needed = false;
$lit_data_complete = false;
$lit_doc_needed = false;
$lit_doc_there = false;
$lit_doc_path = '';
$lit_doc_file = '';
$lit_doc_date = '';

if (isset($_POST['gotopmts'])) {
	$gotopmts	= $_POST['gotopmts'];
} elseif (isset($_SESSION['sn_approve_return'])) {
	$gotopmts = $_SESSION['sn_approve_return'];
	unset($_SESSION['sn_approve_return']);
} else {
	$gotopmts = '';
}

// holds critical info found to be missing in set up
$missing_info = false;
$missing_text = '';

// Navigation.
PagePut("adiApproveOrder.php");
$_SESSION['sn_closing'] = "Y";		// Unset this before leaving page EXCEPT when going to CA pages.

// This is needed only when returning from editing association/home/insp info.
if (isset($_SESSION['sn_action'])) {
	$_GET['action'] = $_SESSION['sn_action'];
	unset($_SESSION['sn_action']);	
	$_SESSION['sn_assn'] = 0;
	$_SESSION['sn_home'] = -1;
	$_SESSION['sn_home_assn'] = -1;
	$_SESSION['sn_home_assn_name'] = '';
	$_SESSION['sn_home_cam'] = -1;
	$_SESSION['sn_home_cam_name'] = '';
	$_SESSION['sn_insp'] = -1;
} 

if (isset($_GET['action'])) {
	$action = $_GET['action'];
} elseif (isset($_POST['action'])) {
	$action = $_POST['action'];
} else {
	unset($_SESSION['sn_closing']);
	$_SESSION['sn_assn'] = 0;
	$_SESSION['sn_home'] = 0;
	$_SESSION['sn_order'] = 0;
	
	$msg = 'Action missing from input.';
	trigger_error($msg);
	header("location: adiMain.php");
	exit;
}

$aryInt = array();
$advNum = array(0=>"(none)", 1=>"1", 2=>"2", 3=>"3", 4=>"4", 5=>"5" ,6=>"6", 7=>"7", 8=>"8",
	9=>"9", 10=>"10", 11=>"11", 12=>"12");
$aryPmts = array("asmt", "spcl", "mstr", "addl", "other", "park");
$aryQuestions = array();

global $ord_last_update, $ca_facilities_complete, $ca_const_finished, $conn, $ord_asmt_bal, 
	$ord_mstr_bal, $ord_spcl_bal, $ord_addl_bal, $ord_other_bal, $ord_late_fees_bal, 
	$ord_interest_bal, $ord_demand_fees_bal, $ord_atty_fees_bal, $ord_balances_date, 
	$ca_const_type, $ca_const_finished, $ca_const_year_converted, $ca_fin_delinq_30_count, 
	$ca_fin_delinq_60_count, $ca_fin_delinq_90_count, $ca_fin_delinq_30_amt, 
	$ca_fin_delinq_60_count, $ca_fin_delinq_90_count, $monthAry, $aryInt;
	
if (isset($_GET['action'])) {		
	// Page was called from another page.  This is the initial load.
	$useraction 	= $_GET['action'];		// Submit or Approve
	$changed		= 'N';
	$capage			= '';
	$anchor			= '';
	$warning_shown	= 'N';

	if ($useraction == "Submit" && $_SESSION['sn_can_submit'] == "N") {
		$err = "You are not authorized to submit an order.";
	}
	if ($useraction == "Approve" && $_SESSION['sn_can_approve'] == "N") {
		$err = "You are not authorized to approve an order.";
	}
	
	if ($err > '') {
		ErrorPage($err, "Access Denied", PagePop());
		exit();
	} else {
		$action = "initialize";
	}
	
} else {
	// this is not a first load
	$useraction = NullPost('useraction');
	$action 	= NullPost('action', "initialize");
	$changed	= NullPost('changed');
	$capage		= NullPost('capage');
	$anchor		= NullPost('anchor');
	$warning_shown	= NullPost('warning_shown', 'N');
} // end of GET action test.

$conn = ConnectDB();

// Generate the Interval select list array.
// Lists will call with OptionsFromSubArray2($aryInt, $selValue='')
$intSQL = "SELECT lu_value, lu_text FROM lu_interval "
		. 'WHERE lu_value <> "1" AND lu_value <> "N" AND lu_value <> "O" AND lu_value <> "V" '
		. "ORDER BY list_order";
$qry = mysqli_query($conn, $intSQL);
if (!$qry) {
	mysqli_close($conn);
	die("Interval query failed. Contact Tech Support.");
	exit;
}
while ($row = mysqli_fetch_row($qry)) {
	$aryInt[] = array($row[0] => $row[1]);
}
mysqli_free_result($qry);


/*
	FETCH NEEDED DATA
	Load association and home data each pass.
	This is done so that NullPosts can have defaults.
	Get oldest association updates only if not in $_POST value.
	Orders data should only be retrieved on first pass or after a save.
*/

if ($action == "initialize" || $action == "reload") {
	// Get order data.
	$sql = "SELECT orders.* FROM orders "
			. "WHERE ord_id = " . $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to retrieve order data.<br>You can return to the order by finding it in your "
			. "orders list.";
		$msg = "Failed query: " . mysqli_error($conn) . "\n SQL:" . $sql . "\n";
		
	} elseif (mysqli_num_rows($qry) == 0) {
		mysqli_close($conn);
		$msg = "No order record returned for ID " . $ord;
		trigger_error($msg);
		$err = $msg . ".";
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		
		$action = '';
		
	} // end of good orders query
	
	if ($err > '') {
		mysqli_close($conn);
		trigger_error($msg);
		ErrorPage($err, "", PagePop());
		exit;
	}
}

if (isset($_POST['action'])) {
	// Not a fresh load. Get from $_POST.
	// All dollar amounts are forced to numbers below.	

	foreach ($aryPmts as $f) {
		${'ord_' . $f . '_pmt'}		= NullPost('ord_' . $f . '_pmt');
		${'ord_' . $f . '_total'}	= NullPost('ord_' . $f . '_total');
		${'ord_' . $f . '_bal'}		= NullPost('ord_' . $f . '_bal');
	}

	$a = array("fines", "late_fees", "interest", "demand_fees", "atty_fees");
	foreach ($a as $f) {
		${'ord_' . $f . '_bal'}	= NullPost('ord_' . $f . '_bal');
	}

	$ord_id				= NumPost('ord_id');
	$ord_number			= NullPost('ord_number');
	$ord_cam			= NumPost('ord_cam', -1);
	$ord_ca				= NumPost('ord_ca', -1);
	$ord_prod_id		= NumPost('ord_prod_id', -1);
	$ord_home			= NumPost('ord_home', -1);
	$ord_status			= NullPost('ord_status');
	$ord_entered_time	= NullPost('ord_entered_time');
	$ord_delivered_time = NullPost('ord_delivered_time');
	$ord_home_acct		= NullPost('ord_home_acct');
	$ord_home_owner		= NullPost('ord_home_owner');
	$ord_home_house		= NullPost('ord_home_house');
	$ord_home_street	= NullPost('ord_home_street');
	$ord_home_unit		= NullPost('ord_home_unit');
	$ord_home_city		= NullPost('ord_home_city');
	$ord_home_state		= NullPost('ord_home_state');
	$ord_home_zip		= NullPost('ord_home_zip');
	$ord_home_phase		= NullPost('ord_home_phase');
	
	$ord_report_type	= NullPost('ord_report_type');
	$ord_report_form	= NullPost('ord_report_form');
	$ord_report_version	= NumPost('ord_report_version');
	$ord_adden_id		= NullPost('ord_adden_id', -1);
	$ord_lender_id		= NullPost('ord_lender_id', -1);
	$ord_misc_id		= NullPost('ord_misc_id', -1);
	$ord_inspect		= NullPost('ord_inspect');
	$ord_inspect_id		= NullPost('ord_inspect_id', -1);
	$ord_defaults_loaded = NullPost('ord_defaults_loaded');
	$ord_update_for		= NullPost('ord_update_for');
	
	// These order fields can be changed on this page.	
	$ord_closing_date		= NullPost('ord_closing_date');
	$ord_escrow_num			= NullPost('ord_escrow_num');
	
	$ord_seller_name		= NullPost('ord_seller_name');
	$ord_seller_units		= NullPost('ord_seller_units');
	$ord_seller_exempt		= NullPost('ord_seller_exempt');
	$ord_seller_current		= NullPost('ord_seller_current');
	
	$ord_home_declarant		= NullPost('ord_home_declarant');
	$ord_buyer_name			= NullPost('ord_buyer_name');
	$ord_closing_info		= NullPost('ord_closing_info', "Y");
	
	// Value for payee is extracted each time page is loaded.  
	// It can't be changed on this page. 
	$ord_admin_xfer_payee 	= NullPost('ord_admin_xfer_payee');  
	$ord_admin_xfer_amt 	= NumPost('ord_admin_xfer_amt',0);
	
	$ord_owner_balances 	= NullPost('ord_owner_balances');
	$ord_advance_pmts		= NullPost('ord_advance_pmts', "Y");
	$ord_show_closing_msg 	= NullPost('ord_show_closing_msg', "Y");
	$ord_transfer			= NullPost('ord_transfer', "Y");
	$ord_refusal_exercised 	= NullPost('ord_refusal_exercised', "N");
	
	foreach($aryPmts as $f) {
		${'ord_' . $f . '_num'} = NumPost('ord_' . $f . '_num');
		${'ord_' . $f . '_pmt'} = NumberFromText(NumPost('ord_' . $f . '_pmt'));
		${'ord_' . $f . '_total'} = NumberFromText(NumPost('ord_' . $f . '_total'));
		${'ord_' . $f . '_int'} = NullPost('ord_' . $f . '_int');
	}

	$ord_capital_amt	= NullPost('ord_capital_amt', '0.00');
	$ord_deposit_amt	= NullPost('ord_deposit_amt', '0.00');
	$ord_fixed_amt		= NullPost('ord_fixed_amt', '0.00');
	// Other advance payment totals are recalculated below.

	$ord_capital_desc	= NullPost('ord_capital_desc', "Missing!");
	$ord_deposit_desc	= NullPost('ord_deposit_desc', "Missing!");
	$ord_fixed_desc 	= NullPost('ord_fixed_desc', "Missing!");
	$ord_addl_desc		= NullPost('ord_addl_desc', "Missing!");
	$ord_other_desc		= NullPost('ord_other_desc', "Missing!");
	
	// Balance fields may not be visible.
	$ord_delin_bal		= NullPost('ord_delin_bal');
	$ord_due_from_buyer = NullPost('ord_due_from_buyer');
	$ord_due_from_seller= NullPost('ord_due_from_seller');
	$ord_balances_date	= NullPost('ord_balances_date', date('M j, Y', time()));
	$ord_exit1_amt		= NullPost('ord_exit1_amt', '0.00');
	$ord_exit1_desc		= NullPost('ord_exit1_desc', "Missing!");
	$ord_exit2_amt		= NullPost('ord_exit2_amt', '0.00');
	$ord_exit2_desc		= NullPost('ord_exit2_desc', "Missing!");
	$ord_exit3_amt		= NullPost('ord_exit3_amt', '0.00');
	$ord_exit3_desc		= NullPost('ord_exit3_desc', "Missing!");
	$ord_exit4_amt		= NullPost('ord_exit4_amt', '0.00');
	$ord_exit4_desc		= NullPost('ord_exit4_desc', "Missing!");
	
	$ord_rqstr_id		= NullPost('ord_rqstr_id');	
	$ord_rqstr_name		= NullPost('ord_rqstr_name');	
	$ord_rqstr_company	= NullPost('ord_rqstr_company');	
	$ord_rqstr_phone	= NullPost('ord_rqstr_phone');	
	$ord_rqstr_email	= NullPost('ord_rqstr_email');
		
	$ord_lender_spcl_data = NullPost('ord_lender_spcl_data');
	
	// textarea fields - don't use CleanPost on them
	$ord_notes			= NullPost('ord_notes');
	$ord_version_notes	= NullPost('ord_version_notes');
	
	// These two may not be visible.
	$ord_proration_text = NullPost('ord_proration_text');
	$ord_closing_msg = NullPost('ord_closing_msg');
	
} // end of $_POST['action'] is there.

// Home, CAM, association and product data are not changed on this page, so retrieve it each time.
// Home data IS updated by code on this page, but not from the fields in the record.

if ($err == '') {
	if (!isset($ord_home) || $ord_home == -1) {
		die ("No home ID in order.");
		exit;
	}

	$sql = "SELECT * FROM homes WHERE home_id = " . $ord_home;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to retrieve home info for ID " . $ord_home
			 .  ". Please try completing your order later.  If the "
			 . "problem persists, contact Tech Support with the following information:<br>"
			 . mysqli_error($conn);
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "The record for this home has been deleted or replaced.  To fix:<br>"
			.	"1. Return to the Order Info page.<br>"
			.	"2. Click the 'Change Order Options' link.<br>"
			.	"3. In the upper right corner of that page is a link for 'Change Home'.<br>"
			.	"4. Clicking that link will show a pull-down list for the home on the left side.<br>"
			.	"5. Re-select the home and save your changes.<br>"
			.	"6. Return to the Approve Order page to complete the order.<br>";
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		foreach ($aryPmts as $f) {
			$b = "home_" . $f . "_bal";
			$p = "home_" . $f . "_pmt";
			$i = "home_" . $f . "_int";
			${$b} = NumberFromText(${$b});
			${$p} = NumberFromText(${$p});
			if (strlen(${$i}) == 0) ${$i} = "U";
		}
		$home_fines			= NumberFromText($home_fines);
		$home_late_fees		= NumberFromText($home_late_fees);
		$home_interest		= NumberFromText($home_interest);
		$home_demand_fees	= NumberFromText($home_demand_fees);
		$home_atty_fees		= NumberFromText($home_atty_fees);
		
		// fields not in record.
		// only load from record if first pass.
		if (!isset($_POST['action'])) {
			$in_collection 	= $home_collection;
			$in_lien 		= $home_lien;
			$in_foreclosure = $home_foreclosure;
			$ccr_vio		= $home_ccr_vio;
			$ccr_text		= $home_ccr_text;
			$code_vio		= $home_code_vio;
			$code_text		= $home_code_text;
			$land_use		= $home_land_use;
			$land_use_text  = $home_land_use_text;
			$suits_filed	= $home_suits_filed;
			$suits_text 	= $home_suits_text;
			$home_notes_inp = $home_notes;
			$ord_home_phase	= $home_phase;
			
		} else {
			// load from $_POST
			$in_collection 	= CheckBoxPost('in_collection');
			$in_lien 		= CheckBoxPost('in_lien');
			$in_foreclosure = CheckBoxPost('in_foreclosure');
			$ccr_vio		= NullPost('ccr_vio');
			$code_vio		= NullPost('code_vio');
			$land_use		= NullPost('land_use');
			$suits_filed	= NullPost('suits_filed');
			$ev_charging	= NullPost('ev_charging', "This unit does not have an EV charging station.");
			$ccr_text		= NullPost('ccr_text');
			$code_text		= NullPost('code_text');
			$land_use_text  = NullPost('land_use_text');
			$suits_text 	= NullPost('suits_text');
			$env_text		= NullPost('env_text');
			$home_notes_inp	= NullPost('home_notes_inp');
		}
		mysqli_free_result($qry);
	} // end of good query for homes data
}	

// CAM name & type.
if ($err == '') {
	$sql = "SELECT cam_name, cam_addr, cam_city, cam_state, cam_zip, cam_phone_main,"
		 . " cam_type, cam_code, cam_use_submit_step, cam_manager_review,"
		 . " cam_fidelity_coverage "
		 . "FROM cam WHERE cam_id = " . $ord_cam;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to retrieve client info.  Please try completing your order later.  If the "
			 . "problem persists, contact Tech Support with the following information:<br>"
			 . mysqli_error($conn) . '<br>' . $sql;
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		$camname = HTMLPrep($cam_name);
	} // end of good cams query
} // end of no errors before cam

// Product name.
if ($err == '') {
	$sql = "SELECT prod_display_name, prod_closing_info, prod_owner_balances, "
		.	"prod_advance_pmts, prod_seller_info "
		.	"FROM products WHERE prod_id = " . $ord_prod_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to retrieve product info.  Please try completing your order later.  If the "
			 . "problem persists, contact Tech Support with the following information:<br>"
			 . mysqli_error($conn) . '<br>' . $sql;
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
	} // end of good products query
} // end of no errors before products

// Addendum data.  
// Using the LEFT JOIN assures that the field names are returned even if no record exists.
if ($err == '' && $ord_adden_id > 0) {
	$sql = 	"SELECT ord_id, addendums.* "
		.	"FROM orders LEFT JOIN addendums ON ord_adden_id = addendums.adden_id "
		.	"WHERE ord_id = " . $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to retrieve addendum info.  Please try completing your order later.  If the "
			 . "problem persists, contact Tech Support with the following information:<br>"
			 . mysqli_error($conn) . '<br>' . $sql;
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No data from addendum info request for order " . $ord . ". Advise Tech Support.";
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		if (is_null($adden_name)) $adden_name = '';
		mysqli_free_result($qry);
	} // end of good addendums query
} // end of no errors before addendums

// Misc Document.
if ($err == '' && $ord_misc_id > 0) {
	// Using LEFT JOIN assures that the field names are returned even if no record exists.
	$sql = 	"SELECT ord_id, misc_forms.* "
		.	"FROM orders LEFT JOIN misc_forms ON ord_misc_id = misc_id "
		.	"WHERE ord_id = " . $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to retrieve special document info.  Please try completing your order later.  If the "
			 . "problem persists, contact Tech Support with the following information:<br>"
			 . mysqli_error($conn) . '<br>' . $sql;
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No data from special document info request for order " . $ord . ".  Advise Tech Support.";
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
		if (is_null($misc_name)) $misc_name = '(unknown document)';
		if (is_null($misc_desc)) $misc_desc = "(no description)";
	} // end of good misc forms query
} // end of no errors before misc

// Lender Form data.
if ($err == '' && $ord_lender_id > -1) {
	// including orders.ord_id means one record should always be returned.
	$sql = 	"SELECT orders.ord_id, lender_forms.*, lender_uploads.uploads_bank "
		.	"FROM orders "
		.	"LEFT JOIN lender_forms ON ord_lender_id = lender_forms.lender_id "
		.	"LEFT JOIN lender_uploads ON ord_id = lender_uploads.uploads_ord "
		.	"WHERE ord_id = " . $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to retrieve lender form info.  Please try completing your order later.  If the "
			 . "problem persists, contact Tech Support with the following information:<br>"
			 . mysqli_error($conn) . '<br>' . $sql;
			 
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No data from lender form info request for order " . $ord 
			. ".  Advise Tech Support of the order ID.";
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
		if (is_null($lender_name)) 		$lender_name = '';
		if (is_null($lender_form))		$lender_form = '';
		if (is_null($lender_phasing))	$lender_phasing = 'N';
		if (is_null($uploads_bank)) 	$uploads_bank = '';
		if (is_null($lender_active)) 	$lender_active = '';
		
		if ($lender_active == "N") {
			$warn = "The Automated Lender Form selected for this order is no longer active.  You must "
				. "use Change Order Options to select a different one before you can "
			. $useraction . " the order.";
		}
	} // end of good lender_forms query
}

// Get any needed HUD data.
if ($err == '' && ($ord_lender_id == 114 || $ord_lender_id == 115)) {
	$sql = 'SELECT * FROM lender_hud_data WHERE HUD_ord = ' . $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed to retrieve special HUD data. Contact Tech Support.";
		trigger_error("Failed to retrieve special HUD data:\n  Error: " . mysqli_error($conn)
			. "\n  SQL: " . $sql . "\n");
	} else {
		if (mysqli_num_rows($qry) > 0) {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
		}
		mysqli_free_result($qry);
	}
}

// CA data
// Fields in CA9 have to be validated individually, so it is retrieved below.
if (strlen($err) == 0) {

	$sql = "SELECT ca1.*, "
		 . "ca2.*, "
		 . "ca3.*, "
		 . "ca4.*, "
		 . "ca5.*, "
		 . "ca6.*, "
		 . "ca7.*, ca7.ca_last_update AS ins_last_review, "
		 . "ca8.*, "
		 . "management_firms.*, "
		 . "collections.atty_name, collections.atty_company, collections.atty_phone, collections.atty_email, "
		 . "lit.atty_name AS lit_atty_contact, lit.atty_company AS lit_atty_name, lit.atty_addr AS lit_atty_addr, "
		 . "lit.atty_city AS lit_atty_city, lit.atty_state AS lit_atty_state, "
		 . "lit.atty_zip AS lit_atty_zip, lit.atty_phone AS lit_atty_phone, "
		 . "lit.atty_email AS lit_atty_email, lit.atty_URL AS lit_atty_URL, "
		 . "lu_late_charge.lu_text AS LateType "
		 . "FROM ca1 "
		 . "INNER JOIN ca2 ON ca1.ca_id = ca2.ca_id "
		 . "INNER JOIN ca3 ON ca1.ca_id = ca3.ca_id "
		 . "INNER JOIN ca4 ON ca1.ca_id = ca4.ca_id "
		 . "INNER JOIN ca5 ON ca1.ca_id = ca5.ca_id "
		 . "INNER JOIN ca6 ON ca1.ca_id = ca6.ca_id "
		 . "INNER JOIN ca7 ON ca1.ca_id = ca7.ca_id "
		 . "INNER JOIN ca8 ON ca1.ca_id = ca8.ca_id "
		 . "LEFT JOIN management_firms ON ca1.ca_master_mgmt_firm = management_firms.mgmt_id "
		 . "LEFT JOIN attorneys AS collections ON ca1.ca_collections = collections.atty_id "
		 . "LEFT JOIN attorneys AS lit ON ca5.ca_lit_attorney = lit.atty_id "
		 . "LEFT JOIN lu_late_charge ON ca3.ca_late_type = lu_late_charge.lu_value "
		 . "WHERE ca1.ca_id = " . $ord_ca;
	$qry = mysqli_query($conn, $sql);
	
	if (!$qry) {
		$err = "Unable to retrieve association info.  Please try completing your order later.  If the "
			 . "problem persists, contact Tech Support with the following information:<br>"
			 . mysqli_error($conn) . '<br>' . $sql;
			 
	} elseif (mysqli_num_rows($qry) != 1) {
		$err = "Failed when retrieving the CA data for this order: " . mysqli_num_rows($qry) 
			.  " records returned.<br>SQL was: " . $sql . '<br>'
			.  "Please advise Tech Support of this message and the order number.";
		mysqli_free_result($qry);
			
	} else {
		$row = mysqli_fetch_assoc($qry);
		ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		
		// Prep the CA data.
		
		// This allows for updating the new value.
		$ca_units_max_owned = NullPost('ca_units_max_owned', $ca_units_max_owned);
		
		// These two are text fields.  Convert to numbers.
		if ($ca_fin_special_low == "(n/a)") $ca_fin_special_low = 0;
		if ($ca_fin_special_high == "(n/a)") $ca_fin_special_high = 0;
		
		$ca_fin_special_low = NumberFromText($ca_fin_special_low);
		$ca_fin_special_high= NumberFromText($ca_fin_special_high);
		
		// Assure number, interval and payment are valid.
		$ca_asmt_reg_low 	= NumberFromText($ca_asmt_reg_low);
		$ca_asmt_reg_high 	= NumberFromText($ca_asmt_reg_high);
		
		foreach ($aryPmts as $f) {
			$n = "ca_closing_" . $f . "_num";
			$i = "ca_closing_" . $f . "_int";
			$p = "ca_closing_" . $f . "_pmt";
			${$n} = intval(${$n});
			${$p} = NumberFromText(${$p});
		} // end of foreach

		$ca_closing_capital_amt	= NumberFromText($ca_closing_capital_amt);
		$ca_closing_deposit_amt	= NumberFromText($ca_closing_deposit_amt);
		$ca_closing_fixed_amt	= NumberFromText($ca_closing_fixed_amt);
								
		// Load info for any additional association.		
		if ($ca_addl_assn_fees != "Y") {
			$ord_addl_desc = "(n/a)";
			$ord_addl_int	= "N";
			$ord_addl_num	= 0;
			$ord_addl_pmt	= 0;
		}
	
		$assnname = HTMLPrep($ca_name);
		
		if ($ca_collections == -1) {
			$badCA = "Y";
			$badCANote .= " - No collections attorney selected.\\n";
		} else {
			if (!$atty_company > '') 	$atty_company = '';
			if (!$atty_phone > '') 		$atty_phone = '';
			if (!$atty_email > '') 		$atty_email = '';
		}

		// Facilities settings
		if (!$ca_facilities_complete > '' || $ca_facilities_complete == 'A'
		||  !$ca_facilities_sole_use > '' || $ca_facilities_sole_use == 'A'
		||  !$ca_facilities_required > '' || !$ca_facilities_incomplete_note > ''
		||  !$ca_facilities_sole_use_note > '' || !$ca_facilities_list > '') {
			$badFacilities = true;
		} elseif ($ca_facilities_complete == "N" && $ca_facilities_incomplete_note == "(n/a)") {
			$badFacilities = true;
		} elseif ($ca_facilities_sole_use == "N" && $ca_facilities_sole_use_note == "(n/a)") {
			$badFacilities = true;		
		}
		
		// Rental Settings
		if (strlen($ca_rental_rules) == 0 || strlen($ca_rental_prohibited) == 0
		 || strlen($ca_rental_changes) == 0 || strlen($ca_rental_limited_num) == 0
		 || strlen($ca_rental_limited_owner) == 0 || strlen($ca_rental_application) == 0	
		 || strlen($ca_rental_daily) == 0 || strlen($ca_rental_weekly) == 0
		 || strlen($ca_rental_required) == 0 || strlen($ca_rental_desk) == 0
		 || strlen($ca_rental_pool) == 0 || strlen($ca_rental_pool_mandatory) == 0
		 || strlen($ca_rental_pool_number) == 0 || strlen($ca_rental_services_provided) == 0 	
		) {
			$badRentals = true;
		}
		if (strlen($ca_const_phasing_legal) == 0) {
			$warn = "You must select if this association was originally phased on page CA Settings 4 "
				. "before you can process this order.\\n"
				. "Click OK and we'll take you there.";
			$badPhasing = true;
		} else {
			$typ = $ca_const_phasing_type;
			if (($typ == "N" || $typ == "C" || $typ == "Y") 
			 && strlen('' . $ca_const_phasing_num) > 0 
			 && strlen('' . $ca_const_phasing_cmpltd) > 0) {
				// phasing is OK
			} else {
				$badPhasing = true;
			}
		}
		
		// Insurance info
		if (!GoodDate($ins_last_review)) $ins_last_review = '2025-01-01';
		else $ins_last_review = date('Y-m-d', strtotime($ins_last_review));
		
		if (($ord_report_type == "Lender" || $ord_report_type == "Disclosure") 
		&& $ca_ins_reporting == "I" && $ins_last_review > '' 
		&& strtotime($ins_last_review) < strtotime('2025-07-01')) {
			$badCA = "Y";
			$badCANote .= " - The new Flood Insurance settings must be reviewed and saved.\\n";
		}
		
		// Convert 1-character values to words.
		if ($ca_ins_flood_reqd == "Y") $ca_ins_flood_reqd_text = "Yes";
		elseif ($ca_ins_flood_reqd == "N") $ca_ins_flood_reqd_text = "No";
		else $ca_ins_flood_reqd_text = '<span style="color:red; font-weight:bold">Missing!</span>';
		
		if ($ca_ins_ded_budgeted == "Y") $ca_ins_ded_budgeted = "Yes";
		elseif ($ca_ins_ded_budgeted == "N") $ca_ins_ded_budgeted = "No";
		else $ca_ins_ded_budgeted = '<span style="color:red; font-weight:bold">Missing!</span>';
		
		if ($ca_ins_ded_large == "Y") $ca_ins_ded_large = "Yes";
		elseif ($ca_ins_ded_large == "N") $ca_ins_ded_large = "No";
		else $ca_ins_ded_large = '<span style="color:red; font-weight:bold">Missing!</span>';
		
		if ($ca_ins_ded_owner == "Y") $ca_ins_ded_owner = "Yes";
		elseif ($ca_ins_ded_owner == "N") $ca_ins_ded_owner = "No";
		else $ca_ins_ded_owner = '<span style="color:red; font-weight:bold">Missing!</span>';
		
		if ($ca_ins_ded_funds == "Y") $ca_ins_ded_funds = "Yes";
		elseif ($ca_ins_ded_funds == "N") $ca_ins_ded_funds = "No";
		elseif ($ca_ins_ded_funds == "U") $ca_ins_ded_funds = "No Representation";
		else $ca_ins_ded_funds = '<span style="color:red; font-weight:bold">Missing!</span>';
		
		if ($ca_ins_prop_replacement == "A") 
			$ca_ins_prop_replacement = "(n/a)";
		elseif ($ca_ins_prop_replacement == "E") 
			$ca_ins_prop_replacement = "Extended Replacement Cost";
		elseif ($ca_ins_prop_replacement == "G") 
			$ca_ins_prop_replacement = "Guaranteed Replacement Cost<br>(no limit)";
		elseif ($ca_ins_prop_replacement == "N") 
			$ca_ins_prop_replacement = "Rateable Limit<br>(specific dollar amount)";
		elseif ($ca_ins_prop_replacement == "Y") 
			$ca_ins_prop_replacement = "100% of Insurable<br>Replacement Cost";
		else
			$ca_ins_prop_replacement = "(Unknown)";
			
		if ($ca_ins_prop_blanket == "N") $ca_ins_prop_blanket = "Individual Buildings";
		elseif ($ca_ins_prop_blanket == "Y") $ca_ins_prop_blanket = "Blanket";
		elseif ($ca_ins_prop_blanket == "A") $ca_ins_prop_blanket = "(n/a)";
	} // end of good query for CA data
	
/*
	$established is initialized to true above. Change to false if:
*/
	// Not 90% conveyed.
	if (!is_numeric($ca_units_planned) || $ca_units_planned == 0) {
		$err = "The number of homes/units planned for this association is missing or zero.<br>"
			. "Please go to CA Settings 3 and enter that number.";
	}
	if ($ca_units_conveyed / $ca_units_planned < .9) {
		$established = false;
	}
	// Not fully completed.
	if (is_null($ca_const_finished)) {
		$established = false;
	} elseif (!GoodDate($ca_const_finished)) {		
		if (!is_numeric($ca_const_finished) || $ca_const_finished < 1900) {
			$established = false;
		} else {
			// recently converted (last 2 years)
			if ($ca_const_type == 'C') {
				if (!is_numeric($ca_const_year_converted)) {
					$established = false;
				} else {
					if (date('Y', time()) - $ca_const_year_converted < 3) {
						$established = false;
					}
				}
			}
		}		
	} // end of good ca_const_finished
	
	// phasing
	if ($ca_const_phasing_type != 'N') $established = false;
	
	// developer control
	if ($ca_control_turned_over != 'Y') $established = false;
	
} // end of no error before fetching CA data.

// Get CA9 data.
if ($err == '') {
	$sql = 'SELECT * FROM ca9 WHERE ca_id = ' . $ord_ca;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		// log error but keep going.
		trigger_error("No data returned when validating CA9 entries: " . mysqli_error($conn));
		$err = "Failed when retrieving data from CA 9.";
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
		
		// If lender report, verify that all CA9 fields are complete.
 		if ($ord_report_type == "Lender") {
			foreach($row as $f => $v) {
				if ($f != 'ca_loan_default_comments' && !$v > '') {
					$badCA9 = true;
					break;
				}
			}
		}
	} // end of good query for CA9 data
} // end of no error before fetching CA9 data

// Verify litigation settings and, if needed check for litigation document.
if (strlen($err) == 0 &&
($ord_report_type == "Disclosure" || $ord_report_type == "Escrow" || $ord_report_type == "Lender")) {
	
	$lit_data_needed = true;
	
	if (strlen($ca_lit_suits_filed) > 0
	 && strlen($ca_lit_suits_filed_text) > 0
	 && strlen($ca_lit_plaintiff) > 0
	 && strlen($ca_lit_dev) > 0
	 && strlen($ca_lit_safety) > 0
	 && $ca_lit_attorney != -1) {
		$lit_data_complete = true;
	}
	 
 	if ($ca_lit_suits_filed == "S") {
 		$lit_doc_needed = true;
 		$lit_doc_path = $siteroot . "/clients/" . $cam_code . "/" . $ca_id . "/cadocs";
		if (!is_dir($lit_doc_path)) {
			$lit_doc_path = '';
			clearstatcache(true);
		} else {
			// Check for document with "Litigation" in its name for this association.
			$sql = 'SELECT doc_uploaded, doc_file FROM documents '
				.	'WHERE doc_ca = ' . $ca_id . ' AND doc_name LIKE "%litigation%" '
				.	'ORDER BY doc_uploaded DESC';
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Query for Litigation document failed:\n  Err: "
					. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
				// doc will be considered missing
				
			} elseif (mysqli_num_rows($qry) == 0) {
				// there is no documents record.
				mysqli_free_result($qry);
				
			} else {
				$row = mysqli_fetch_row($qry);
				$most_recent = $row[0];
				$lit_doc_file = $row[1];
				mysqli_free_result($qry);
				
				if (GoodDate($most_recent)) {
					$lit_doc_date = date('M j, Y', strtotime($most_recent));
				} else {
					$lit_doc_date = "(Unknown)";
				}
				$lit_doc_file = $lit_doc_path . "/" . $lit_doc_file;
				if (!is_file($lit_doc_file)) {
					$lit_doc_file = "";
				} else {
					$lit_doc_there = true;
				}
				clearstatcache(true);
			} // end of good query
		} // end of path is there
	} // end of lit = "S"
} // end of Lit data needed.

// set Fannie "Unknown" checkboxes
if ($err == '') {	
	if ($ord_seller_exempt == "(ukn)")	$uknExemptCk = 'Y';
	else $uknExemptCk = 'N';
	if ($ord_seller_units == "(ukn)")	$uknSellerCk = 'Y';
	else $uknSellerCk = 'N';
}

// if not already loaded, get the developer info.
// Note that the CA4 data was retrieved above.
if ($err == '') {
	$ca_const_developer_name = NullPost('ca_const_developer_name', $ca_const_developer_name);
	$ca_const_developer_phone = NullPost('ca_const_developer_phone', $ca_const_developer_phone);
	$ca_const_developer_email = NullPost('ca_const_developer_email', $ca_const_developer_email);
} // end of no error before fetching developer info	

/*
	Special Lender Questions & Answers
	1. Get all fields from lender_questions.
	2. Add 'comment' field info if not already there.
		(default for comment comes from ca9 so CA data query must be done first.
	3. If initial load, first check for existing answers.
		a. If found, load from that.
		b. If not found, load from retrieved default.
	4. If not initial load, get from POST.
*/

if ($err == '' && $action == 'specials') {
	$sql = "DELETE FROM lender_answers WHERE ansr_ord = " . $ord_id
		. " AND INSTR(ansr_field, 'subject_phase') = 0";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error('Failed when clearing lender_answers: ' . mysqli_error($conn)
			. '  SQL: ' . $sql);
		// silent to user
	}
}

if ($err == '' && $ord_lender_id > 0) {
	// get the list of questions for this form.
	$sql = "SELECT * FROM lender_questions"
		.	" WHERE ques_lender = " . $ord_lender_id
		.	" ORDER BY ques_listorder";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to retrieve any special lender questions.  "
			 . "Please try completing your order later.  If the "
			 . "problem persists, contact Tech Support with the following information:<br>"
			 . mysqli_error($conn) . '<br>' . $sql;
			 
	} else {
		// load the questions into the array.
		while ($row = mysqli_fetch_assoc($qry)) {
			foreach($row as $i => $v) {
				if ($i == "ques_text" || $i == "ques_title") {
					// Can contain HTML - don't prep
				} elseif ($i == "ques_dflt_PHP" || $i == "ques_skip_PHP" || $i == "ques_forced") {
					//only fix cr/lf
					$row[$i] = ReadText($v);
				} else {
					$row[$i] = ReadPrep($v);
				}
			}
			if (strlen($row['ques_dflt_PHP']) > 0) {
				try {
				    $tst = eval($row['ques_dflt_PHP']);
				} catch (ParseError $e) {
				    trigger_error('Form ' . $ord_lender_id . ', Field ' . $row['ques_field'] 
				    	. '- PHP error in default: ' . $e->getMessage());
				}		
			}
			if (strlen($row['ques_skip_PHP']) > 0) {
				try {
				    $tst = eval($row['ques_skip_PHP']);
				} catch (ParseError $e) {
				    trigger_error('Form ' . $ord_lender_id . ', Field ' . $row['ques_field'] 
				    	. '- PHP error in skip logic: ' 
				    	. $e->getMessage());
				}		
			}
			
			// ques_forced cannot be tested here because fields only exists in includeSetasign.
						
			$aryQuestions[$row['ques_listorder']] = $row;
		}
		mysqli_free_result($qry);

// ADD PROGRAMMED QUESTIONS

		// special for Freedom Full & Limited
		// the HTML for this one is so complicated that it is here instead of
		//	being a Special Question with the form.
		if ($ord_lender_id == 25 || $ord_lender_id == 27) {
			if ($ca_loan_ineligible9 == "Y") {
				if ($ord_lender_id == 25) $tit = "Question 8-a";
				else $tit = "Question 9-a";
				$aryQuestions[1] = array('ques_id' => -1, 'ques_lender' => $ord_lender_id,
				'ques_listorder' => '1', 'ques_field' => 'ff_8a', 
				'ques_title' => '', 
				'ques_text' => '<span class="adiblue" style="line-height:1.3">'
					. '<b>This association contains Live-Work units.</b></span>'
					. '<br><b>' . $tit . '</b> - Are all of the following requirements met?'
					. '<ul style="margin-top:5px; margin-bottom:5px">'
					. '<li>The overall character of the project is residential.</li>'
					. '<li>Live-Work units are limited to residential units; occupied by '
					. 'primary residences and unit owner/operator of the small business.</li>'
					. '<li>Live-Work units are primarily residential in nature with minimal space '
					. 'designated to or modifications made to accomodate commercial activity.</li>'
					. '<li>Commercial use is consistent with residential nature.</li>'
					. '<li>Project documents permit commercial use and state what types of commercial '
					. 'use is acceptable.</li>'
					. '<li>Project conforms to any applicable local ordinaces governing the structure '
					. 'and operation of live-work projects including any limits to the number of '
					. 'live-work units or the percentage of live-work space permitted.</li>'
					. '</ul>',
				'ques_format' => 'R', 'ques_options' => 'Yes|No', 'ques_indent' => 1, 
				'ques_width' => 0, 'ques_dflt' => '', 'ques_reqd' => 'N',  
				'ques_disable' => 'N', 'ques_dflt_PHP' => '',
				'ques_skip' => 'N', 'ques_skip_PHP' => '', 'ques_submit' => 'N');			
			}
		}
		// Always add balances questions.
		$aryQuestions[701] = array('ques_id' => 179, 'ques_lender' => $ord_lender_id,
				'ques_listorder' => 701, 'ques_field' => 'operating_account_balance', 
				'ques_title' => '', 'ques_text' => 'Current Operating Account Balance:',
				'ques_format' => 'D', 'ques_options' => '', 'ques_indent' => 1,
				'ques_width' => 30, 'ques_lines' => 1, 'ques_blanked' => 'N', 
				'ques_forced' => '', 'ques_disable' => 'N', 'ques_dflt_PHP' => '',
				'ques_dflt' => $ca_fin_operating_bal, 'ques_reqd' => 'N', 
				'ques_skip' => 'N', 'ques_skip_PHP' => '', 'ques_submit' => 'N');
				
		if ($ca_fin_separate_accts == "N") $myanswer = "(No account.)";
		else $myanswer = $ca_fin_reserves_bal;
		$aryQuestions[702] = array('ques_id' => 181, 'ques_lender' => $ord_lender_id,
				'ques_listorder' => 702, 'ques_field' => 'reserves_account_balance', 
				'ques_title' => '', 'ques_text' => 'Current Reserves Account Balance:',
				'ques_format' => 'D', 'ques_options' => '', 'ques_indent' => 1, 
				'ques_width' => 30, 'ques_lines' => 1, 'ques_blanked' => 'N', 
				'ques_forced' => '', 'ques_disable' => 'N', 'ques_dflt_PHP' => '',
				'ques_dflt' => $myanswer, 'ques_reqd' => 'N', 
				'ques_skip' => 'N', 'ques_skip_PHP' => '', 'ques_submit' => 'N');

		
		// If the form has "subject_phase" questions, add them for this order.
		if ($lender_phasing == "Y" && $ca_const_phasing_type != 'N') {
		
			if ($ca_facilities_complete == "Y") $myanswer = "Yes";
			else $myanswer = '';
			$aryQuestions[900] = array('ques_id' => 917, 'ques_lender' => $ord_lender_id,
					'ques_listorder' => 917, 
					'ques_field' => 'subject_phase_facilities_completeYN', 
					'ques_title' => '', 'ques_width' => 0, 
					'ques_text' => 'Is the subject phase substantially complete?',
					'ques_format' => 'R', 'ques_options' => 'Yes|No', 'ques_indent' => 1,
					'ques_disable' => 'N', 'ques_dflt_PHP' => '',
					'ques_dflt' => $myanswer, 'ques_reqd' => 'N', 'ques_skip' => '');
					
			if ($ca_facilities_complete == "Y") $myanswer = "All are complete.";
			else $myanswer = '';
			$aryQuestions[901] = array('ques_id' => 900, 'ques_lender' => $ord_lender_id,
					'ques_listorder' => 900, 'ques_field' => 'subject_phase_facilities_complete', 
					'ques_title' => '', 'ques_width' => 30, 'ques_lines' => 1, 
					'ques_blanked' => 'N', 'ques_forced' => '', 
					'ques_text' => 'If all of the common elements and/or recreational facilities '
						. 'associated with the subject phase are NOT complete, please explain:',
					'ques_format' => 'TL', 'ques_options' => '', 'ques_indent' => 1,
					'ques_disable' => 'N', 'ques_dflt_PHP' => '',
					'ques_dflt' => $myanswer, 'ques_reqd' => 'N', 'ques_skip' => '');
			$aryQuestions[902] = array('ques_id' => 901, 'ques_lender' => $ord_lender_id,
					'ques_listorder' => 901, 'ques_field' => 'subject_phase_planned', 
					'ques_title' => '', 'ques_width' => 30, 'ques_lines' => 1, 
					'ques_blanked' => 'N', 'ques_forced' => '', 
					'ques_text' => 'Total Number of Residential Units:',
					'ques_format' => 'TS', 'ques_options' => '', 
					'ques_disable' => 'N', 'ques_dflt_PHP' => '',
					'ques_dflt' => '', 'ques_reqd' => 'N', 'ques_skip' => '');
			$aryQuestions[903] = array('ques_id' => 902, 'ques_lender' => $ord_lender_id,
					'ques_listorder' => 902, 'ques_field' => 'subject_phase_completed', 
					'ques_title' => '', 'ques_width' => 30, 'ques_lines' => 1, 
					'ques_blanked' => 'N', 'ques_forced' => '', 
					'ques_text' => 'Residential Units Completed:',
					'ques_format' => 'TS', 'ques_options' => '', 
					'ques_disable' => 'N', 'ques_dflt_PHP' => '',
					'ques_dflt' => '', 'ques_reqd' => 'N', 'ques_skip' => '');
			$aryQuestions[904] = array('ques_id' => 915, 'ques_lender' => $ord_lender_id,
					'ques_listorder' => 915, 'ques_field' => 'subject_phase_declarant', 
					'ques_title' => '', 'ques_width' => 30, 'ques_lines' => 1, 
					'ques_blanked' => 'N', 'ques_forced' => '', 
					'ques_text' => 'Completed Residential Units Owned by Developer:',
					'ques_format' => 'TS', 'ques_options' => '', 
					'ques_disable' => 'N', 'ques_dflt_PHP' => '',
					'ques_dflt' => '', 'ques_reqd' => 'N', 'ques_skip' => '');
			$aryQuestions[905] = array('ques_id' => 903, 'ques_lender' => $ord_lender_id,
					'ques_listorder' => 903, 'ques_field' => 'subject_phase_conveyed', 
					'ques_title' => '', 'ques_width' => 30, 'ques_lines' => 1, 
					'ques_blanked' => 'N', 'ques_forced' => '', 
					'ques_text' => 'Completed Residential Units Conveyed to an Owner:',
					'ques_format' => 'TS', 'ques_options' => '', 
					'ques_disable' => 'N', 'ques_dflt_PHP' => '',
					'ques_dflt' => '', 'ques_reqd' => 'N', 'ques_skip' => '');
			$aryQuestions[906] = array('ques_id' => 906, 'ques_lender' => $ord_lender_id,
					'ques_listorder' => 906, 'ques_field' => 'subject_phase_owner', 
					'ques_title' => '', 'ques_width' => 30, 'ques_lines' => 1, 
					'ques_blanked' => 'N', 'ques_forced' => '', 
					'ques_text' => 'Total Owner Occupied Homes:',
					'ques_format' => 'TS', 'ques_options' => '', 
					'ques_disable' => 'N', 'ques_dflt_PHP' => '',
					'ques_dflt' => '', 'ques_reqd' => 'N', 'ques_skip' => '');
			$aryQuestions[907] = array('ques_id' => 904, 'ques_lender' => $ord_lender_id,
					'ques_listorder' => 904, 'ques_field' => 'subject_phase_primary', 
					'ques_title' => '', 'ques_width' => 30, 'ques_lines' => 1, 
					'ques_blanked' => 'N', 'ques_forced' => '',  
					'ques_text' => 'Primary Residences:',
					'ques_format' => 'TS', 'ques_options' => '', 
					'ques_disable' => 'N', 'ques_dflt_PHP' => '',
					'ques_dflt' => '', 'ques_reqd' => 'N', 'ques_skip' => '');
			$aryQuestions[908] = array('ques_id' => 905, 'ques_lender' => $ord_lender_id,
					'ques_listorder' => 905, 'ques_field' => 'subject_phase_secondary', 
					'ques_title' => '', 'ques_width' => 30, 'ques_lines' => 1, 
					'ques_blanked' => 'N', 'ques_forced' => '', 
					'ques_text' => 'Second/Vacation Homes:',
					'ques_format' => 'TS', 'ques_options' => '', 
					'ques_disable' => 'N', 'ques_dflt_PHP' => '',
					'ques_dflt' => '', 'ques_reqd' => 'N', 'ques_skip' => '');
			$aryQuestions[909] = array('ques_id' => 907, 'ques_lender' => $ord_lender_id,
					'ques_listorder' => 907, 'ques_field' => 'subject_phase_investor', 
					'ques_title' => '', 'ques_width' => 30, 'ques_lines' => 1, 
					'ques_blanked' => 'N', 'ques_forced' => '', 
					'ques_text' => 'Rented by Individual Owners:',
					'ques_format' => 'TS', 'ques_options' => '', 
					'ques_disable' => 'N', 'ques_dflt_PHP' => '',
					'ques_dflt' => '', 'ques_reqd' => 'N', 'ques_skip' => '');
			$aryQuestions[910] = array('ques_id' => 915, 'ques_lender' => $ord_lender_id,
					'ques_listorder' => 915, 'ques_field' => 'subject_phase_assn_owned', 
					'ques_title' => '', 'ques_width' => 30, 'ques_lines' => 1, 
					'ques_blanked' => 'N', 'ques_forced' => '', 
					'ques_text' => 'Owned by the Association:',
					'ques_format' => 'TS', 'ques_options' => '', 
					'ques_disable' => 'N', 'ques_dflt_PHP' => '',
					'ques_dflt' => '', 'ques_reqd' => 'N', 'ques_skip' => '');
			$aryQuestions[911] = array('ques_id' => 908, 'ques_lender' => $ord_lender_id,
					'ques_listorder' => 908, 'ques_field' => 'subject_phase_declarant_rented', 
					'ques_title' => '', 'ques_width' => 30, 'ques_lines' => 1, 
					'ques_blanked' => 'N', 'ques_forced' => '', 
					'ques_text' => 'Rented by Developer/HOA:',
					'ques_format' => 'TS', 'ques_options' => '', 
					'ques_disable' => 'N', 'ques_dflt_PHP' => '',
					'ques_dflt' => '', 'ques_reqd' => 'N', 'ques_skip' => '');
			if ($ca_const_bldgs_qty == 0) $dflt = "0";
			else $dflt = "1";
			$aryQuestions[912] = array('ques_id' => 917, 'ques_lender' => $ord_lender_id,
					'ques_listorder' => 917, 'ques_field' => 'subject_phase_bldgs', 
					'ques_title' => '', 'ques_width' => 30, 'ques_lines' => 1, 
					'ques_blanked' => 'N', 'ques_forced' => '', 
					'ques_text' => 'Number of buildings:',
					'ques_format' => 'TS', 'ques_options' => '', 
					'ques_disable' => 'N', 'ques_dflt_PHP' => '',
					'ques_dflt' => $dflt, 'ques_reqd' => 'N', 'ques_skip' => '');
			$aryQuestions[913] = array('ques_id' => 918, 'ques_lender' => $ord_lender_id,
					'ques_listorder' => 918, 'ques_field' => 'subject_phase_offsite', 
					'ques_title' => '', 'ques_width' => 30, 'ques_lines' => 1, 
					'ques_blanked' => 'N', 'ques_forced' => '', 
					'ques_text' => 'Number of offsite mailing addresses:',
					'ques_format' => 'TS', 'ques_options' => '', 
					'ques_disable' => 'N', 'ques_dflt_PHP' => '',
					'ques_dflt' => '0', 'ques_reqd' => 'N', 'ques_skip' => '');
			$aryQuestions[914] = array('ques_id' => 909, 'ques_lender' => $ord_lender_id,
					'ques_listorder' => 909, 'ques_field' => 'subject_phase_for_sale', 
					'ques_title' => '', 'ques_width' => 30, 'ques_lines' => 1, 
					'ques_blanked' => 'N', 'ques_forced' => '', 
					'ques_text' => 'Currently For Sale:',
					'ques_format' => 'TS', 'ques_options' => '', 
					'ques_disable' => 'N', 'ques_dflt_PHP' => '',
					'ques_dflt' => '(ukn)', 'ques_reqd' => 'N', 'ques_skip' => '');
			$aryQuestions[915] = array('ques_id' => 910, 'ques_lender' => $ord_lender_id,
					'ques_listorder' => 910, 'ques_field' => 'subject_phase_for_sale_project', 
					'ques_title' => '', 'ques_width' => 30, 'ques_lines' => 1, 
					'ques_blanked' => 'N', 'ques_forced' => '', 
					'ques_text' => 'Currently For Sale:',
					'ques_format' => 'TS', 'ques_options' => '', 
					'ques_disable' => 'N', 'ques_dflt_PHP' => '',
					'ques_dflt' => $ca_units_declarant, 'ques_reqd' => 'N', 'ques_skip' => '');				
			$aryQuestions[916] = array('ques_id' => 911, 'ques_lender' => $ord_lender_id,
					'ques_listorder' => 911, 'ques_field' => 'subject_phase_sales_90', 
					'ques_title' => '', 'ques_width' => 30, 'ques_lines' => 1, 
					'ques_blanked' => 'N', 'ques_forced' => '', 
					'ques_text' => 'Sold in Last 90 Days',
					'ques_format' => 'TS', 'ques_options' => '', 
					'ques_disable' => 'N', 'ques_dflt_PHP' => '',
					'ques_dflt' => '(ukn)', 'ques_reqd' => 'N', 'ques_skip' => '');
			$aryQuestions[917] = array('ques_id' => 912, 'ques_lender' => $ord_lender_id,
					'ques_listorder' => 912, 'ques_field' => 'subject_phase_sales_90_project', 
					'ques_title' => '', 'ques_width' => 30, 'ques_lines' => 1, 
					'ques_blanked' => 'N', 'ques_forced' => '', 
					'ques_text' => 'Sold in Last 90 Days',
					'ques_format' => 'TS', 'ques_options' => '', 
					'ques_disable' => 'N', 'ques_dflt_PHP' => '',
					'ques_dflt' => '(ukn)', 'ques_reqd' => 'N', 'ques_skip' => '');
			$aryQuestions[918] = array('ques_id' => 913, 'ques_lender' => $ord_lender_id,
					'ques_listorder' => 913, 'ques_field' => 'subject_phase_contract', 
					'ques_title' => '', 'ques_width' => 30, 'ques_lines' => 1, 
					'ques_blanked' => 'N', 'ques_forced' => '', 
					'ques_text' => 'Currently Under Contract:',
					'ques_format' => 'TS', 'ques_options' => '', 
					'ques_disable' => 'N', 'ques_dflt_PHP' => '',
					'ques_dflt' => '(ukn)', 'ques_reqd' => 'N', 'ques_skip' => '');				
			$aryQuestions[919] = array('ques_id' => 914, 'ques_lender' => $ord_lender_id,
					'ques_listorder' => 914, 'ques_field' => 'subject_phase_contract_project', 
					'ques_title' => '', 'ques_width' => 30, 'ques_lines' => 1, 
					'ques_blanked' => 'N', 'ques_forced' => '', 
					'ques_text' => 'Currently Under Contract:',
					'ques_format' => 'TS', 'ques_options' => '', 
					'ques_disable' => 'N', 'ques_dflt_PHP' => '',
					'ques_dflt' => '(ukn)', 'ques_reqd' => 'N', 'ques_skip' => '');	
		} // end of lender_phasing = 'Y'
				
		// Always add field 'comments'			
		$aryQuestions[999] = array('ques_id' => -1, 'ques_lender' => $ord_lender_id, 
				'ques_listorder' => 999, 'ques_field' => 'comments', 
				'ques_title' => '', 'ques_width' => 0, 
				'ques_text' => '<b>Comments:</b>',
				'ques_format' => 'TL', 'ques_options' => '', 
				'ques_disable' => 'N', 'ques_dflt_PHP' => '',
				'ques_dflt' => $ca_loan_default_comments, 'ques_reqd' => 'N', 'ques_skip' => '');
				
		// if HUD-9991 and Loan Level versus Single Unit, the required fields beginning
		//	with 'huds_4' are not shown. Change the required flag to 'N'.
		if ($ord_lender_id == 115 && isset($HUD_Section4) && $HUD_Section4 == 'N') {
			foreach ($aryQuestions as $i => $a) { 
				if (substr($a['ques_field'], 0, 6) == 'huds_4') {
					$aryQuestions[$i]['ques_reqd'] = 'N';
				}
			} // end of for
		}
		
		// now get the answers, if any.
		foreach($aryQuestions as $i => $a) {
			extract($a);
			
			// Get from POST unless defaults are being reloaded.
			if (isset($_POST[$ques_field]) && $action != 'specials') {
				if ($action == "subjectphase" && stripos($ques_field, "subject_phase") !== false) { 
					${$ques_field} = '';
				} else {
					${$ques_field} = $_POST[$ques_field];
				}
			} else {
				// otherwise, try to get from answers table.
				$sql = "SELECT ansr_value FROM lender_answers "
					.	"WHERE ansr_ord = " . $ord_id 
					.	" AND ansr_lender = " . $ord_lender_id
					.	" AND ansr_field = '" . $a['ques_field'] . "'";
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					$txt = "Failed retrieving answer to a special lender question: "
						 . mysqli_error($conn) . '  SQL: ' . $sql;
					trigger_error($txt);
					break;
					
				} elseif (mysqli_num_rows($qry) > 0) {
					// field is in answers table, use that value					
					$row = mysqli_fetch_row($qry);					
					${$ques_field} = ReadPrep($row[0]);
					mysqli_free_result($qry);
					
				} else {
					// no $POST and not in answers table. load the default from the questions table.
					mysqli_free_result($qry);
					if (strlen($ques_dflt_PHP) > 0) {

//trigger_error("Calculating default for " . $ques_field);
					
						$txt = ''; // ?? why is this line here?
						${$ques_field} = eval($ques_dflt_PHP);
					} elseif (strlen($ques_dflt) > 0) {
						${$ques_field} = $ques_dflt;
					} else {
						${$ques_field} = '';
					}
				} // end of load from defaults in questions table
				
			} // end of get from table/default.
			
		} // end of foreach aryQuestions.
	} // end of good query for questions.

	// FORCE VALUES FOR SPECIFIC FIELDS

	// edit resulting values for best display
	
	${$ques_field} = str_replace("$", '', ${$ques_field});	
					
	// compute total for owner occupied.
	if ($lender_phasing == "Y") {
		if ($ca_const_phasing_type == "N") {
			$subject_phase_owner = "(n/a)";
		} elseif ($ca_const_phasing_type == "C") {
			$subject_phase_owner = "(ukn)";
		} else {
			$x = 0;
			$y = 0;
			if (strlen($subject_phase_primary) > 0 && is_numeric($subject_phase_primary)) {
				$x = intval($subject_phase_primary);
			}
			if (strlen($subject_phase_secondary) > 0 && is_numeric($subject_phase_secondary)) {
				$y = intval($subject_phase_secondary);
			}
			$subject_phase_owner = $x + $y;
		}
	} // end of lender_phasing is Y
	
	if ($action == "specials") $action = '';
	
	ksort($aryQuestions);	

} // end of $err == '' && $ord_lender_id > 0.

// inspections data
$insp_done_date = '';
if ($err == '' && $ord_inspect_id > 0) {
	$sql = "SELECT * FROM inspections WHERE insp_id = " . $ord_inspect_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when retrieving inspection info for order " . $ord 
			. ". Inspection ID was " . $ord_inspect_id;
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
		if (is_null($insp_done_date)) $insp_done_date = '';
		if (!$insp_violation_found > '') $ccr_vio = "U";
		elseif ($insp_violation_found == "N") $ccr_vio = "N";
		else $ccr_vio = "Y";
	} // end of good inspections query
} // end of no error and has inspection

// attorney/collection agency
if ($err == '') {
	if ($ca_collections > 0 && ($home_lien == 'Y' || $home_foreclosure == 'Y'
		|| $home_collection == 'Y')) {
		$sql = "SELECT * FROM attorneys WHERE atty_id = " . $ca_collections;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$atty_company = "<b>ERROR!</b>";
			$atty_addr = "";
			$atty_city = "";
			$atty_state = "";
			$atty_zip = "";
			$atty_phone = "";
			$atty_fax = "";
			$atty_email = "";
			$atty_URL = "";
			
		} elseif (mysqli_num_rows($qry) == 0) {
			$atty_company = "(No longer valid.)";
			$atty_addr = "";
			$atty_city = "";
			$atty_state = "";
			$atty_zip = "";
			$atty_phone = "";
			$atty_fax = "";
			$atty_email = "";
			$atty_URL = "";
			mysqli_free_result($qry);
			$msg .= "\\nThe attorney for this association is no longer valid. "
				. "Please re-select an attorney on page CA Settings 1.";
		} else {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
			mysqli_free_result($qry);
		} // end of good attorney query
		
	} else {
		$ca_collections = -1;
		// ca_collections 0 or less
		$atty_company = '<b><span style="color: #FF0000">No attorney/collection agency selected!</b></span>';
		$atty_addr = "";
		$atty_city = "";
		$atty_state = "";
		$atty_zip = "";
		$atty_phone = "";
		$atty_fax = "";
		$atty_email = "";
		$atty_URL = "";
	}  // end of $ca_collections test
} // end of no error before collections test

// if collection agency, get management firm.
if ($err == '') {
	if ($cam_type == "C") {
		if ($ca_closing_xfer_link > 0) {
			$sql = "SELECT mgmt_company FROM management_firms WHERE mgmt_id = " . $ca_closing_xfer_link;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$err = "Unable to retrieve transfer fee payee info.  Please try completing your order later.  If the "
					 . "problem persists, contact Tech Support with the following information:<br>"
					 . mysqli_error($conn) . '<br>' . $sql;
			} elseif (mysqli_num_rows($qry) != 1) {
				$ord_admin_xfer_payee = '';
				mysqli_free_result($qry);
			} else {
				$row = mysqli_fetch_row($qry);
				$ord_admin_xfer_payee = ReadPrep($row[0]);
				mysqli_free_result($qry);
			}
		} else {
			$ord_admin_xfer_payee = '';
		}
	} else {
		$ord_admin_xfer_payee = $cam_name;
	} // end of cam_type test
} // end of no error before cam_type test

// If insurance reporting is "I", verify fields are complete.
$badIns = false;
if ($err == '' && ($ord_report_type == "Disclosure" || $ord_report_type == "Lender")) {
	$sql = 	"SELECT * FROM ca7 "
		.	"WHERE ca_id = " . $ord_ca . " AND ( "
		.	"ca_last_update IS NULL OR "
		.	'NOT ca_ins_flood_reqd > "" OR '
		.	'NOT ca_ins_owner_type > "" OR '
		.	'NOT ca_ins_ded_owner > "" OR '
		.	'NOT ca_ins_ded_budgeted > "" OR '
		.	'NOT ca_ins_ded_large > "" OR '
		.	'NOT ca_ins_ded_funds > "" ';
	
	if ($ca_ins_reporting != "C") {
		$sql .= "OR "
			.	'NOT ca_ins_agency_name > "" OR '
			.	'NOT ca_ins_agency_addr > "" OR '
			.	'NOT ca_ins_agency_csz > "" ';
	} // end of ins reporting is C
	
	if ($ca_ins_reporting == "I") {
		$sql .= "OR "	
			.	'(ca_ins_prop = "Y" AND (ca_ins_prop_ded IS NULL OR ca_ins_prop_limit IS NULL)) OR '
			.	'(ca_ins_liability = "Y" AND (ca_ins_liability_ded IS NULL OR ca_ins_liability_limit IS NULL)) OR '
			.	'(ca_ins_umbrella = "Y" AND (ca_ins_umbrella_ded IS NULL OR ca_ins_umbrella_limit IS NULL)) OR '
			.	'(ca_ins_directors = "Y" AND (ca_ins_directors_ded IS NULL OR ca_ins_directors_limit IS NULL)) OR '
			.	'(ca_ins_fidelity = "Y" AND (ca_ins_fidelity_ded IS NULL OR ca_ins_fidelity_limit IS NULL)) OR '
			.	'NOT ca_ins_flood_coverage > "" OR '
			.	"NOT ca_last_update > '2016-05-14' OR "
			.	'NOT ca_ins_earthquake > "" OR '
			.	'NOT ca_ins_earthquake_ded > "" OR '
			.	'NOT ca_ins_earthquake_type > "" OR '
			.	'NOT ca_ins_windstorm > "" OR '
			.	'NOT ca_ins_windstorm_ded > "" OR '
			.	'NOT ca_ins_mechanical > "" OR '
			.	'NOT ca_ins_workers_comp > "" OR '
			.	'NOT ca_ins_other > "" ';
	} // end of ins reporting is I
	
	$sql .=	")"; 
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when validating insurance information:<br>" . mysqli_error($conn) . '<br>SQL: ' . $sql;
	} else {
		$badIns = mysqli_num_rows($qry) > 0;
		mysqli_free_result($qry);
	} // end of good query for insurance verification
} // end of verify insurance needed

// test and prepare the delinquency info.
if ($err == '') {
	$ca_units_conveyed = intval($ca_units_conveyed);
	$a = array("30", "60", "90");
	foreach ($a as $d) {
		$cnt = "ca_fin_delinq_" . $d . "_count";
		$amt = "ca_fin_delinq_" . $d . "_amt";
		$rto = "DelinquencyRate" . $d;
		${$cnt} = NumPost($cnt, ${$cnt});
		${$amt} = NumPost($amt, ${$amt});
		
		if(!$ca_units_conveyed > 0) {
			${$rto} = '<span style="color:red"><b>Invalid</b></span>';
		} elseif (${$cnt} == 0) {
			${$rto} = "(n/a)";
		} else {
			$rate = ${$cnt} / $ca_units_conveyed;
			${$rto} = number_format($rate * 100, 2) . '%';
		} 
	} // end of foreach
} // end of no error before delinquency info

if (strlen($oldest_update) == 0) {
	// Get the oldest update.
	$sql =
		'SELECT ca1.ca_state AS oldest_state, '
		.	'ca1.ca_last_update AS last1, ca2.ca_last_update AS last2, '
		.	'ca3.ca_last_update AS last3, ca4.ca_last_update AS last4, ca5.ca_last_update AS last5, '
		.	'ca6.ca_last_update AS last6, ca7.ca_last_update AS last7, ca8.ca_last_update AS last8, '
		.	'ca9.ca_last_update AS last9 '
		.	'FROM ca1 '
		.	'INNER JOIN ca2 ON ca1.ca_id = ca2.ca_id '
		.	'INNER JOIN ca3 ON ca1.ca_id = ca3.ca_id '
		.	'INNER JOIN ca4 ON ca1.ca_id = ca4.ca_id '
		.	'INNER JOIN ca5 ON ca1.ca_id = ca5.ca_id '
		.	'INNER JOIN ca6 ON ca1.ca_id = ca6.ca_id '
		.	'INNER JOIN ca7 ON ca1.ca_id = ca7.ca_id '
		.	'INNER JOIN ca8 ON ca1.ca_id = ca8.ca_id '
		.	'INNER JOIN ca9 ON ca1.ca_id = ca9.ca_id '
		.	'WHERE ca1.ca_id = ' . $ord_ca;

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to retrieve oldest update:\n  " 
			. mysqli_error($conn) . "\n  SQL:" . $sql . "\n");
		$oldest_update = "(unknown)";
	
	} elseif (mysqli_num_rows($qry) == 0) {
		$oldest_update = "(unknown)";
		mysqli_free_result($qry);
		trigger_error("No oldest updates record returned for " . $ord_number);
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		$a = array("1", "2", "3", "4", "5", "6", "7", "8", "9");
		$oldest = time();
		foreach($a as $t) {
			$fld = "last" . $t;							
			if (is_null(${$fld}) || strlen(${$fld}) == 0) {
				$d = 0;
			} else {
				$d = strtotime(${$fld});
			}
			if ($d < $oldest) $oldest = $d;
		}
		if ($oldest == 0) $oldest_update = "(unknown)";
		else $oldest_update = date("M j, Y", $oldest);
		
		mysqli_free_result($qry);
	} // end of good query for oldest update
	
	$tstdate = $oldest + (180 * 60 * 60 * 24);
	if ($tstdate < time() && $ut != "Public User") {
		$txt = 'Some of the data for this association has ';
		if ($oldest_update == "(unknown)") {
			$txt .= '<u>never</u> been reviewed.';
		} else {
			$txt .= 'not been reviewed since ' . $oldest_update . '.';
		}
		$oldest_msg = $txt;
	}
} // end of blank oldest update

//
// 	ALL NEEDED DATA HAS BEEN RETRIEVED
//

if ($action == "defaults") {
	$ord_due_from_seller = 0;
	foreach ($aryPmts as $t) {
		${'ord_' . $t . '_pmt'} = ${'ca_closing_' . $t . '_pmt'};
		${'ord_' . $t . '_int'} = ${'ca_closing_' . $t . '_int'};
		${'ord_' . $t . '_num'} = ${'ca_closing_' . $t . '_num'};
		${'ord_' . $t . '_total'} = 
			${'ord_' . $t . '_num'} * ${'ord_' . $t . '_pmt'};
		$ord_due_from_buyer = $ord_due_from_buyer + ${'ord_' . $t . '_total'};
	}
	$a = array("capital", "deposit", "fixed");
	foreach($a as $f) {
		${'ord_' . $f . '_amt'} = NumberFromText(${'ca_closing_' . $f . '_amt'});
		${'ord_' . $f . '_desc'} = ${'ca_closing_' . $f . '_desc'};
		$ord_due_from_buyer = $ord_due_from_buyer + ${'ord_' . $f . '_amt'};
	}
}

if ($action == "balances") {
	$ord_due_from_seller = 0;
	foreach ($aryPmts as $f) {
		${'ord_' . $t . '_bal'} = ${'home_' . $t . '_bal'};
		$ord_due_from_buyer = $ord_due_from_buyer + ${'ord_' . $t . '_bal'};
	}
	$a = array("fines", "late_fees", "interest", "demand_fees", "atty_fees");
	foreach ($a as $f) {
		${'ord_' . $f . '_bal'}	= ${'home_' . $f};
		$ord_due_from_buyer = $ord_due_from_buyer + ${'ord_' . $f . '_bal'};
	}
	for ($x=1; $x<5; $x++) {
		${'ord_exit' . $x . '_amt'} = ${'ca_closing_exit' . $x . '_amt'};
		${'ord_exit' . $x . '_desc'} = ${'ca_closing_exit' . $x . '_desc'};
		$ord_due_from_buyer = $ord_due_from_buyer + ${'ord_exit' . $x . '_amt'};
	}
	$changed = 'Y';
	$action = '';
}

// Set variables used by form.
if ($err == '') {	
	if ($prod_advance_pmts == '')	$prod_advance_pmts = "Y";
	if ($ca_closing_advance == '') 	$ca_closing_advance = $prod_advance_pmts;
	if ($ord_advance_pmts == '')	$ord_advance_pmts = $ca_closing_advance;
	
	if ($prod_owner_balances == '')	$prod_owner_balances = "Y";
	if ($ord_owner_balances == '') 	$ord_owner_balances = $prod_owner_balances;
	
	if ($prod_closing_info == '')	$prod_closing_info = "Y";
	if ($ord_closing_info == '')	$ord_closing_info = $prod_closing_info;
	
	if ($ord_transfer == "N") 		$ord_advance_pmts = "N";
	
	// Format home address for display.
	$addr = trim($ord_home_house . " " . $ord_home_street);
	if ($ord_home_unit > '') $addr .= " #" . $ord_home_unit;
	if ($ord_home_city > '') $csz = $ord_home_city;
	else $csz = '';
	if ($csz > '') $csz .= ", ";
	$csz .= $ord_home_state;
	$csz = trim($csz . "  " . $ord_home_zip);
	
	// Format product name for display.
	$txt = '';
	if ($ord_lender_id < 1) {
		if ($ord_lender_id == 0) 	$txt = "Manual";
		$report_name = BuildProductName($prod_display_name, $adden_name, $lender_name, 
			$uploads_bank, $ord_update_for, $txt);
	} else {
		$txt = $prod_display_name . " with ";		
		if ($adden_name > '') $txt .= $adden_name . " Addendum and ";
		$txt .= $lender_short . " Automated Lender Form";
		if ($ord_update_for > '') $txt = "Updated " . $txt;
		$report_name = $txt;
	}
	if ($ord_report_type == "CADocs" || $ord_report_type == "ACCert" 
			|| $ord_report_type == "Closing" || $ord_report_type == "CAInfo" 
			|| $ord_report_type == "Occupancy" || $ord_report_type == "Demand" ) {
		$showCA = false;
	}
	if ($ord_report_type == "CADocs" || $ord_report_type == "Closing"
	 || $ord_report_type == "CAInfo" || $ord_report_type == "Occupancy") {
	 	$showHome = false;
	}	
	if ($ord_report_type == "Escrow" || $ord_report_type == "Closing" 
	 || $ord_report_type == "ACCert" || $ord_report_type == "Demand") {
		$ord_closing_info = "Y";
		$ord_owner_balances = "Y";			
	} elseif ($home_collection == "Y" || $home_lien == "Y" || $home_foreclosure == "Y") {
		$ord_owner_balances = "P";
	}
	
	if ($ord_closing_info == "N") {
		$ord_show_closing_msg = "N";
	} else {
		$ord_show_closing_msg = "Y";
	}
		
	// Show balances on Lender Reports if refi.
	if ($ord_report_type == "Lender" && $ord_transfer == "N" && $ord_owner_balances == "N") {
		$ord_owner_balances = "Y";
	}
		
	if ($cam_type == "C") $ord_owner_balances = "C";  

	// show advance payments from buyer?
	if ($ord_report_type == "ACCert" || $ord_report_type == "CADocs" 
	 || $ord_report_type == "Demand" || $ord_report_type == "Custom") {
		$ord_advance_pmts = "N";  // This prevents advance payments from showing.		
	}
	
	// "N" prevents advance pmts from buyer from showing.
	if ($ca_closing_advance == "N" || $ord_transfer == "N") {
		$ord_advance_pmts = "N";		
	}
	
	// special for demands
	if ($ord_report_type == "Demand") {
		$ord_transfer = "N";
		$ord_show_closing_msg = "Y";
		$ord_advance_pmts = "N";
		$ord_owner_balances = "P";	
	} // end of report type is Demand	

	if ($home_phase > '') $ord_home_phase = $home_phase;
	
} // end of no errors before other variables

// If first pass, load the balance & payment info from ca8.
// ONLY DO THIS IF ord_defaults_loaded is N

if ($err == '' && !isset($_POST['action']) && $ord_defaults_loaded != "Y") {
	// NOTE: Amounts due from buyer and/or seller may not show on form but
	//	they are loaded here, anyway, in case values are needed on report.
	
	// Admin transfer and messages update.
	$ord_admin_xfer_amt		= $ca_closing_xfer_fee;
	$ord_proration_text 	= $ca_closing_proration;
	$ord_closing_msg		= $ca_closing_msg;

	if ($cam_type == "C" && $ord_report_type != "Closing"
	  && $ord_report_type != "Escrow") {
		$ord_advance_pmts = "N";
	}
	
	foreach ($aryPmts as $t) {
		${'ord_' . $t . '_pmt'} = ${'ca_closing_' . $t . '_pmt'};
		${'ord_' . $t . '_int'} = ${'ca_closing_' . $t . '_int'};
		${'ord_' . $t . '_num'} = ${'ca_closing_' . $t . '_num'};
		${'ord_' . $t . '_bal'} = ${'home_' . $t . '_bal'};
		
		if (${'ord_' . $t . '_int'} == "V") {
			${'ord_' . $t . '_int'} = "U";
		}
		if ($cam_type == "C" && $ord_report_type != "Closing"
		  && $ord_report_type != "Escrow") {
			${"ord_" . $t . "_num"} = 0;
			${"ord_" . $t . "_pmt"} = 0;
			${"ord_" . $t . "_int"} = "A";
			${"ord_" . $t . "_total"} = 0;
		}
	} // end of for
	
	// Exit fees paid by seller.
	for ($x=1; $x < 5; $x++) {
		${'ord_exit' . $x . '_amt'} = ${'ca_closing_exit' . $x . '_amt'};
		${'ord_exit' . $x . '_desc'} = ${'ca_closing_exit' . $x . '_desc'};
		if (!${'ord_exit' . $x . '_desc'} > '') {
			${'ord_exit' . $x . '_desc'} = "Missing!";
		}
	} // end of for
	
	$ord_capital_amt	= $ca_closing_capital_amt;
	$ord_deposit_amt	= $ca_closing_deposit_amt;
	$ord_fixed_amt		= $ca_closing_fixed_amt;	
	$ord_capital_desc	= $ca_closing_capital_desc;
	$ord_deposit_desc	= $ca_closing_deposit_desc;
	$ord_fixed_desc 	= $ca_closing_fixed_desc;
	$ord_addl_desc		= $ca_closing_addl_desc;
	
	$ord_fines			= $home_fines;
	$ord_late_fees		= $home_late_fees;
	$ord_interest		= $home_interest;
	$ord_demand_fees	= $home_demand_fees;
	$ord_atty_fees		= $home_atty_fees;
	$ord_delin_bal		= $home_delin_bal;
		
	// An additional association may or may not apply to a specific home.  No
	//	default for interval or amount is set except on CA8.
	if ($ca_addl_assn == "N") {
		$ord_addl_int = "N";
		$ord_addl_pmt = 0;
		$ord_addl_num = 0;
		$ord_addl_bal = 0;
		$ord_addl_desc = "(n/a)";
	} else {
		$ord_addl_desc = $ca_addl_assn_type;
		if (!$ord_addl_desc > '' || $ord_addl_desc == "(n/a)") { 	
			$ord_addl_desc = "Missing!";
		}
	}

	// Parking fee may or may not apply to a specific home.  There is no association
	//	default for interval or amount except what is on CA8.
	if ($ca_parking_fee == "N") {
		$ord_park_int = "N";
		$ord_park_pmt = 0;
		$ord_park_num = 0;
		$ord_park_bal = 0;
	}
	
	// Other recurring charge may or may not apply to a specific home. No 
	// home can have it, however, unless it is set up on CA8.
	$ord_other_desc	= $ca_closing_other_desc;
	if ($ord_other_desc == '' || $ord_other_desc == '(n/a)') {
		$ord_other_desc = "Missing!";
	}		
	if ($ca_closing_other_int == "N") {
		$ord_other_int = "N";
		$ord_other_pmt = 0;
		$ord_other_num = 0;
		$ord_other_desc = "(n/a)";
		$ord_other_bal = 0;
	}
		
	if (GoodDate($home_balances_date)) $ord_balances_date = $home_balances_date;

	$ord_defaults_loaded = "Y";
	$action = '';

} // end of first pass and defaults not loaded

// prep all pmt, bal, amt, and total fields.
// this assures that numbers, not strings, are in those fields.
if ($err == '') {
	foreach ($aryPmts as $f) {
		${'ca_closing_' . $f . '_pmt'} = NumberFromText(${'ca_closing_' . $f . '_pmt'});
		${'ord_' . $f . '_bal'} = NumberFromText(${'ord_' . $f . '_bal'});
		${'ord_' . $f . '_pmt'} = NumberFromText(${'ord_' . $f . '_pmt'});
		${'ord_' . $f . '_total'} = NumberFromText(${'ord_' . $f . '_total'});
		${'home_' . $f . '_pmt'} = NumberFromText(${'home_' . $f . '_pmt'});
		${'home_' . $f . '_bal'} = NumberFromText(${'home_' . $f . '_bal'});
	}

	$a = array("capital", "deposit", "fixed");
	foreach($a as $f) {
		${'ord_' . $f . '_amt'} = NumberFromText(${'ord_' . $f . '_amt'});
		${'ca_closing_' . $f . '_amt'} = NumberFromText(${'ca_closing_' . $f . '_amt'});
	}

	for ($x=1; $x<5; $x++) {
		${'ord_exit' . $x . '_amt'} = NumberFromText(${'ord_exit' . $x . '_amt'});
	}

	$a = array("fines", "late_fees", "interest", "demand_fees", "atty_fees");
	foreach ($a as $f) {
		${'home_' . $f} = NumberFromText(${'home_' . $f});
		${'ord_' . $f . '_bal'} = NumberFromText(${'ord_' . $f . '_bal'});
	}

	$home_delin_bal		 = NumberFromText($home_delin_bal);
	$ord_due_from_seller = NumberFromText($ord_due_from_seller);
	$ord_due_from_buyer  = NumberFromText($ord_due_from_buyer);
	$ord_delin_bal 		 = NumberFromText($ord_delin_bal);
	$ca_closing_xfer_fee = NumberFromText($ca_closing_xfer_fee);
	
} // end of prepping amount fields

// These tests are run every pass.

if ($ca_relationship == "I" || $ca_relationship == "M") {
	$ca_master_balances = "A";
	$ca_mster_mgmt_firm = 0;
	$ord_mstr_bal = 0;
	$ord_mstr_int = "A";
	$ord_mstr_num = 0;
	$ord_mstr_pmt = 0;
	$ord_mstr_total = 0;
	$showMstr = "N";
} else {
	if ($ca_master_balances == "N") {
		$ord_mstr_bal = 0;
		$ord_mstr_int = "A";
		$ord_mstr_num = 0;
		$ord_mstr_pmt = 0;
		$ord_mstr_total = 0;
		$showMstr = "I"; // Included in payment
	} else {
		$showMstr = "Y";
	}
}
		

if ($err == '') {
	if ($ord_report_form == "RCW_64") {
		$ord_advance_pmts = "Y";
		$ord_owner_balances = "Y";
	}

	// If report shows payment info, verify payment amounts are within ranges set on CA3 and CA6.
	if ($ord_report_type != "CADocs" && $ord_report_type != "CAInfo" 
	 && $ord_report_type != "Occupancy") {

		$lowasmt = $ca_asmt_reg_low;
		$highasmt= $ca_asmt_reg_high;

		if ($ord_asmt_pmt > 0 && ($ord_asmt_pmt < $lowasmt || $ord_asmt_pmt > $highasmt)) {
			$msg .= "\\nThe payment amount of $" . number_format($ord_asmt_pmt, 2) 
				. " for the Regular Assessment, is outside of the range of $"
				.	number_format($lowasmt, 2) . " - $" . number_format($highasmt, 2) 
				. " shown on CA Settings 3.\\n\\n";
			$msg .= "If the assessment range on CA Settings 3 is not correct, it should "
				.	"be corrected BEFORE you approve and deliver this report because it is part "
				.	"of the information reported for the association.\\n";
				
		} // end of test for out-of-range asmt payment
	} // end of form test
	
	if ($ca_fin_special_now == "Y" || $ca_fin_special_last_year = "Y") {
		$lowasmt = $ca_fin_special_low;
		$highasmt= $ca_fin_special_high;
		if ($ord_spcl_pmt > 0 && ($ord_spcl_pmt < $lowasmt || $ord_spcl_pmt > $highasmt)) {
			$msg .= "\\nThe payment amount of $" . number_format($ord_spcl_pmt, 2) 
				. " for the Special Assessment is outside of the range of $"
				.	number_format($lowasmt, 2) . " - $" . number_format($highasmt, 2) . " shown "
				.	"on CA Settings 6.\\n\\n";
			$msg .= "If the assessment range on CA Settings 6 is incorrect, it should "
				.	"be corrected BEFORE you approve and deliver this report because it is part "
				.	"of the information reported for the association.\\n";
		} // end of SA out-of-range payment test.
	} // end of current SA
	
	// Zero out if advance payments are not collected.
	// Don't zero balances or payments.
	// (These settings can be changed on the page.)

	if ($ord_advance_pmts == "N") {
		foreach ($aryPmts as $f) {
			${'ord_' . $f . '_num'} = 0;
			${'ord_' . $f . '_amt'} = 0;
			${'ord_' . $f . '_total'} = 0;
			if ($ord_owner_balances <> "Y") {
				${'ord_' . $f . '_pmt'} = 0;
			}
		}
		$ord_capital_amt	= 0;
		$ord_capital_desc	= "(n/a)";
		$ord_deposit_amt	= 0;
		$ord_deposit_desc	= "(n/a)";
		$ord_fixed_amt 		= 0;
		$ord_fixed_desc		= "(n/a)";
		$ord_due_from_buyer = 0;
	} // end of advance payments = N
		
	// Zero buyer-only values if Refi.
	if ($ord_transfer == "N") {
		foreach ($aryPmts as $f) {
			${'ord_' . $f . '_num'} = 0;
			${'ord_' . $f . '_pmt'} = 0;
			${'ord_' . $f . '_int'} = 'N';
			${'ord_' . $f . '_amt'} = 0;
			${'ord_' . $f . '_total'} = 0;
		}
		$ord_capital_desc	= "(n/a)";
		$ord_deposit_amt	= 0;
		$ord_deposit_desc	= "(n/a)";
		$ord_fixed_amt 		= 0;
		$ord_fixed_desc		= "(n/a)";
		$ord_exit1_desc		= "(n/a)";
		$ord_exit2_amt		= 0;
		$ord_exit2_desc		= "(n/a)";
		$ord_exit3_amt		= 0;
		$ord_exit3_desc		= "(n/a)";
		$ord_exit4_amt		= 0;
		$ord_exit4_desc		= "(n/a)";
		$ord_capital_amt 	= 0;
		$ord_capital_desc	= "(n/a)";
		$ord_deposit_amt	= 0;
		$ord_deposit_desc	= "(n/a)";
		$ord_fixed_amt 		= 0;
		$ord_fixed_desc		= "(n/a)";
		$ord_admin_xfer_amt = 0;
		$ord_admin_xfer_payee = '';
	} // end of transfer = N
} // end of no error before setting flags

// If linking to another page, set the session and link values.
if ($err == '') {	
	if ($action == "cainfo" || $action == "homeinfo" || $action == "inspinfo" 
		|| $action == "lenderinfo") {
		// Set needed session vars and go to requested page.
		$_SESSION['sn_assn'] 			= $ord_ca;
		$_SESSION['sn_action'] 			= $useraction;
		$_SESSION['sn_home']			= $ord_home;
		$_SESSION['sn_home_assn']		= $ord_ca;
		$_SESSION['sn_home_assn_name']	= $ca_name;
		$_SESSION['sn_home_cam'] 		= $ord_cam;
		$_SESSION['sn_home_cam_name'] 	= $camname;
		$_SESSION['sn_approve_return']	= $gotopmts;
		
		if ($action == "cainfo") {
			$pg = NullPost('capage');
			if (!$pg > '') {
				$action = '';
			} elseif ($pg == "all") {
				$lnk = "adiAssnInfo.php";
			} elseif ($pg == "review") {
				$lnk = "adiAssnInfo.php?review=Y";
			} else {
				$lnk = "adiCA" . $pg . ".php";
				if (NullPost('anchor') > '')	$lnk .= "#" . $_POST['anchor'];
			}
		} elseif ($action == "homeinfo") {
			$lnk = "adiHomeInfo.php";
			if ($gotopmts > '') $lnk .= "#acctinfo";
		} elseif ($action == "lenderinfo") {
			$_SESSION['sn_lender'] = $lender_id;
			$lnk = "adiLenderInfo.php";
		} else {
			$lnk = '';
		}
		$action = "goto";
	} // end of which actions qualify for going to another page and coming back
} // end of no errors before other-page actions

if (isset($_POST['action'])) {
// Load misc values using NullPost

// Operational
	$showLates = CheckBoxPost('showLates', "N");
	$oldest_update		= NullPost('oldest_update');
	$oldest_msg			= NullPost('oldest_msg');

// CA Data
	$oldest_update = NullPost('oldest_update');
	
	// Attorneys info
	if ($lit_atty_state == "**") $lit_atty_state = '';
	$lit_atty_csz = trim($lit_atty_city . ' ' . $lit_atty_state . ' ' . $lit_atty_zip);
		
	if ($home_collection == "Y" || $home_lien == "Y" || $home_foreclosure == "Y") {
		$showAtty = "Y";
		if ($ca_collections < 1) {
			if ($cam_type == "C") {
				$atty_name 		= '';
				$atty_company 	= $cam_name;
				$atty_addr 		= $cam_addr;
				$atty_city 		= $cam_city;
				$atty_state 	= $cam_state;
				$atty_zip 		= $cam_zip;
				$atty_phone 	= $cam_phone_main;
				$atty_email		= "";
			} else {
				$atty_name 		= $lit_atty_contact;
				$atty_company 	= $lit_atty_name;
				$atty_addr 		= $lit_atty_addr;
				$atty_city 		= $lit_atty_city;
				$atty_state 	= $lit_atty_state;
				$atty_zip 		= $lit_atty_zip;
				$atty_phone 	= $lit_atty_phone;
				$atty_email		= $lit_atty_email;
			}
		}	
	}
	
} // end of load all values using NullPost

$_SESSION['sn_assn'] = $ord_ca;

if ($err == '' && $action == "balances") {
	// Refresh balance fields from Home record.
	LoadBalances($ord_home);
	if (!GoodDate($ord_balances_date)) $ord_balances_date = '';
	$action = '';
}

if ($err == '' && ($ord_owner_balances == "N" || $ord_owner_balances == "C")) {
	// Balances will not be saved to the home record if ord_owner_balances is "N" or "C".
	$ord_asmt_bal 		= 0;
	$ord_spcl_bal		= 0;
	$ord_mstr_bal		= 0;
	$ord_addl_bal		= 0;
	$ord_park_bal		= 0;
	$ord_other_bal		= 0;
	
	$ord_fines_bal		= 0;
	$ord_late_fees_bal	= 0;
	$ord_interest_bal	= 0;
	$ord_demand_fees_bal= 0;
	$ord_atty_fees_bal	= 0;
} // end of test to zero out owner balances

// if CADocs order, zero unneeded order fields.  
// (Test in home UPDATE will prevent these fields in the home record from being updated.)
if ($err == '' && $ord_report_type == "CADocs") {
	$ord_balances_date	= "";
	$ord_asmt_bal 		= 0;
	$ord_spcl_bal		= 0;
	$ord_mstr_bal		= 0;
	$ord_addl_bal		= 0;
	$ord_park_bal		= 0;
	$ord_other_bal		= 0;
	$ord_fines_bal		= 0;
	$ord_late_fees_bal	= 0;
	$ord_interest_bal	= 0;
	$ord_demand_fees_bal= 0;
	$ord_atty_fees_bal	= 0;
	$ord_exit1_amt		= 0;
	$ord_exit1_desc		= '(n/a)';
	$ord_exit2_amt		= 0;
	$ord_exit2_desc		= '(n/a)';
	$ord_exit3_amt		= 0;
	$ord_exit3_desc		= '(n/a)';
	$ord_exit4_amt		= 0;
	$ord_exit4_desc		= '(n/a)';
	
	$ord_asmt_num 		= 0;
	$ord_spcl_num 		= 0;
	$ord_mstr_num 		= 0;
	$ord_addl_num 		= 0;
	$ord_park_num 		= 0;
	$ord_other_num		= 0;
	
	$ord_capital_amt	= 0;
	$ord_deposit_amt	= 0;
	$ord_fixed_amt		= 0;

	$ord_capital_desc	= "(n/a)";
	$ord_deposit_desc	= "(n/a)";
	$ord_fixed_desc		= "(n/a)";
		
	$ord_asmt_int 		= 'N';
	$ord_spcl_int 		= 'N';
	$ord_mstr_int 		= 'N';
	$ord_addl_int 		= 'N';
	$ord_park_int 		= 'N';
	$ord_other_int		= 'N';
		
	$ord_asmt_pmt 		= 0;
	$ord_spcl_pmt 		= 0;
	$ord_mstr_pmt 		= 0;
	$ord_addl_pmt 		= 0;
	$ord_park_pmt 		= 0;
	$ord_other_pmt		= 0;
	
	$ord_owner_balances		= "N";
	$ord_advance_pmts		= "N";
	$ord_admin_xfer_payee	= "";
	$ord_admin_xfer_amt		= 0;
	$ord_proration_text 	= "";

// Closing message may be usefull on this report later.
	$ord_closing_info		= "N";
	$ord_show_closing_msg	= "N";		
	$ord_closing_msg		= "";
} // end of CADocs report

// Compute current owner and buyer total due.
if ($err == '') {
	$ord_due_from_seller = $ord_asmt_bal + $ord_spcl_bal + $ord_park_bal + $ord_addl_bal 
		+ $ord_mstr_bal + $ord_other_bal + $ord_fines_bal + $ord_late_fees_bal 
		+ $ord_interest_bal + $ord_atty_fees_bal + $ord_exit1_amt + $ord_exit2_amt
		+ $ord_exit3_amt + $ord_exit4_amt;
		
	// Recompute amount due from buyer.
	$ord_due_from_buyer = 0;
	for ($x = 1; $x < 7; $x++) {
		switch ($x) {
			case 1:	$f = "asmt";	break;
			case 2: $f = "spcl";	break;
			case 3: $f = "mstr";	break;
			case 4: $f = "addl";	break;
			case 5: $f = "park";	break;
			case 6: $f = "other";	break;
		}
		${"ord_" . $f . "_total"} = ${"ord_" . $f . "_num"} * ${"ord_" . $f . "_pmt"};
		$ord_due_from_buyer = $ord_due_from_buyer + ${"ord_" . $f . "_total"};
	}
	
	$ord_due_from_buyer = $ord_due_from_buyer + NumberFromText($ord_capital_amt)
		+ NumberFromText($ord_deposit_amt)	+ NumberFromText($ord_fixed_amt);	
} // end of no error before computing owner balance

// Default balances date.
if (!GoodDate($ord_balances_date)) $ord_balances_date = date('M j, Y', time());

// Verify uploaded documents and set flags.
$ordstr = str_pad('' . $ord_id, 8, '0', STR_PAD_LEFT);
$capath = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/forms/" . $ordstr;

// lender forms.
if ($ord_lender_id > -1) {
	$lend_needed = true;
	
	if ($ord_lender_id == 0) {
		$blank_needed = true;
		$blankfile = $capath . "_BlankLender.pdf";
		$blank_there = file_exists($blankfile);
		clearstatcache(true);
		$compfile = $capath . "_Lender.pdf";
		$manual_there = file_exists($compfile);
		clearstatcache(true);
		
	} else { 
		$compfile = $capath . "_Lender.pdf";
		$auto_there = file_exists($compfile);
		clearstatcache(true);
	}
} // end of lender id > -1

// insp report.
if ($ord_inspect_id > 0 && $insp_report != "N") {
	$insp_needed = true;
	$inspfile = $capath . "_Insp.pdf";
	$insp_there = file_exists($inspfile);
	clearstatcache(true);
}

// misc file.
if ($ord_misc_id > 0) {
	$misc_needed = true;
	$miscfile = $capath . "_Misc.pdf";
	$misc_there = file_exists($miscfile);
	clearstatcache(true);
}	

if ($ca_const_phasing_type == "N" || GoodDate('$ca_const_finished')) $ord_home_phase == "(n/a)";

//
// ALL DATA FOR THE ORDER IS NOW LOADED. PROCESS ACTIONS.
//

// Refresh TextAreas
if ($err == '' && $action == "closemsg") {
	$ord_closing_msg = $ca_closing_msg;
	$action = '';
	$changed = "Y";
}

if ($err == '' && $action == "proration") {
	$ord_proration_text = $ca_closing_proration;
	$action = '';
	$changed = "Y";
}

$lendtxt = '';

// Validate input unless CADocs, CAInfo or Occupancy report.
if ($err == '' && $action == "continue" && $ord_report_type != "CADocs"
 && $ord_report_type != "CAInfo" && $ord_report_type != "Occupancy") {

	// All lender reports.
	if ($ord_lender_id > -1) {
		$bad = false;
		if ($ca_units_conveyed == 0) {
			$ord_home_declarant = 'Y';
		} elseif (strlen($ca_units_max_owned) == 0) {
			$bad = true;
		} elseif ($ca_units_max_owned == "(n/a)" || $ca_units_max_owned == "(ukn)") {
			// it's ok
		} elseif (!is_numeric($ca_units_max_owned) || $ca_units_max_owned < 1) {
			$bad = true;
		}
		if ($bad) {
			$msg .= "You MUST correct the maximum number of homes owned by any single "
				. "entity on CA Settings 3 before you can continue with this order.\\n";
		} else {	
			if (!strlen($ord_home_declarant) > 0) {
				$msg .= "Check 'Yes' or 'No' for the unit being developer owned.\\n";
			} elseif ($ord_home_declarant == 'Y'
				   || $ca_units_conveyed == 0
				   || $ca_units_max_owned == "(n/a)") {
				$ord_seller_units = "(n/a)";
				$ord_seller_exempt = "(n/a)";
				$ord_seller_current = "A";
			} else {
				// not declarant owned
				if (strlen($ord_seller_units) == 0) {
					$msg .= "You must enter the number of units owned by this seller "
						. "or check 'Unknown'.\\n";
				} elseif ($ord_seller_units == "(ukn)") {
					$ord_seller_exempt = "(ukn)";
					$ord_seller_current = "U";
				} elseif ($ord_seller_units == '(n/a)') {
					$ord_seller_exempt = "(n/a)";
					$ord_seller_current = "A";
				} elseif (!is_numeric($ord_seller_units) || intval($ord_seller_units) < 1) {
					$msg .= "You must enter a valid number of units owned by this seller "
						. "or check 'Unknown'.\\n";
				} else {
					// seller units is a valid number
					if ($ord_seller_units > $ca_units_max_owned) {
						$msg .= "The number of units owned by the seller cannot exceed "
							. "the max owned by any single entity.";
					}
					if (strlen($ord_seller_exempt) == 0) { 
						$msg .= "You must enter the number of exempt units owned by this seller "
							. "or check 'Unknown'.\\n";
					} elseif ($ord_seller_exempt == "(n/a)" || $ord_seller_exempt == "(ukn)") {
						// it's ok
					} elseif (!is_numeric($ord_seller_exempt)) {
						$msg .= "The number of exempt units owned by this seller is invalid.\\n";
					} elseif ($ord_seller_exempt > $ord_seller_units) {
						$msg .= "The number of exempt units owned by this seller cannot exceed "
							. "the total units owned by this seller.\\n";
					}
				} // end of valid seller units
				
				if (!strlen($ord_seller_current) > 0) {
					$msg .= "Please check 'Yes', 'No', or 'Unknown' for seller being current "
						. "on all assessments.\\n";
				} 
			} // end of not declarant owned
		} // end of good ca_units_max_owned
	} // end of lender id > -1
	
	// Automated Lender Forms
	if ($ord_lender_id > 0) {
		$lendtxt = '';		
		foreach($aryQuestions as $i => $q) {
			if ($q['ques_reqd'] == "Y") {
				$fld = $q['ques_field'];
				if (!isset(${$fld})) ${$fld} = '';
				if (strlen(${$fld}) == 0) {
					if ($q['ques_title'] > '') 		$lendtxt .= '  ' . $q['ques_title'] . "\\n";
					elseif ($q['ques_text'] > '')	$lendtxt .= '  ' . $q['ques_text'] . "\\n";
					else 							$lendtxt .= '  ' . $q['ques_field'] . "\\n";
				}
			}
		}
		if ($lendtxt > '') {
			$lendtxt = trim($lendtxt);
			$lendtxt = "There are missing required Automated Lender Form answers:\\n  "
				. strip_tags($lendtxt);
		}
	}  // end of lender id > 0
	
	if (($ca_fin_delinq_30_count > 0 && !$ca_fin_delinq_30_amt > 0)
	 || (!$ca_fin_delinq_30_count > 0 && $ca_fin_delinq_30_amt > 0)) {
		$msg .= "The 30-day delinquencies information is incomplete.\\n";
	}
	if (($ca_fin_delinq_60_count > 0 && !$ca_fin_delinq_60_amt > 0) 
	 || (!$ca_fin_delinq_60_count > 0 && $ca_fin_delinq_60_amt > 0)) {
		$msg .= "The 60-day delinquencies information is incomplete.\\n";
	}
	if (($ca_fin_delinq_90_count > 0 && !$ca_fin_delinq_90_amt > 0) 
	 || (!$ca_fin_delinq_90_count > 0 && $ca_fin_delinq_90_amt > 0)) {
		$msg .= "The 90-day delinquencies information is incomplete.\\n";
	}
	if ($showCA && $ca_rules_refusal == "Y") {
		if (!$ord_refusal_exercised > '' || $ord_refusal_exercised == "A") {
			$msg .= "Please make a selection for exercising the right of first refusal. \\n";
		}
	}
	
	if ($ord_report_type == "Lender" || $ord_report_type == "Disclosure") {
		if (!$ca_fin_special_now > '' || !$ca_fin_special_planned > '' 
				|| !$ca_fin_special_date_last > '' 
				|| !$ca_fin_special_last_year > '') {
			$msg .= "Required Special Assessment information is missing. \\n";
		}
	}
		
	if ($ord_report_type == "Lender" && $ord_lender_id > -1) {
		if ($ca_parking_types == "(None)" || $ca_parking_types == "None" || $ca_parking_types == "(n/a)" 
		|| $ca_parking_spaces_unknown == "Y") {
			// don't show message
		} elseif (is_null($ca_parking_spaces_total) || $ca_parking_spaces_total == 0) {
			$msg .= "The counts of the parking spaces are required for a custom Lender report. \\n";
		}
	}
	
	// don't do these tests for collection agencies or closing statements.  
	if ($cam_type != "C" && $showHome) {
		if ($ord_lender_id > -1 && $ca_const_phasing_type == "Y" && !$ord_home_phase > '') {
			if ($ord_lender_id == 0 || $lender_phasing == "N") {
				$msg .= "Please enter the home's phase. \\n";
			} else {
				$msg .= "Please enter the phase Name/Number/ID. \\n";
			}
		}
		if ($home_ccr_vio == "Y") {
			if (!$home_ccr_text > "" || $home_ccr_text == "(n/a)")
				$msg .= "You must provide the details of the CCR violations. \\n";
		}
		if ($home_code_vio == "Y") {
			if (!$home_code_text > "" || $home_code_text == "(n/a)")
				$msg .= "You must provide the details of the Code violations. \\n";
		}
		if ($home_land_use == "Y") {
			if (!$home_land_use_text > "" || $home_land_use_text == "(n/a)")
				$msg .= "You must provide the details of the Land Use issues. \\n";
		}
	} // end of cam type not C and showhome
	
	if ($ord_closing_date > '') {
		if (!GoodDate($ord_closing_date)) {
			$msg .= "The closing date is invalid. Proper format is mm/dd/yyyy. \\n";
		}
	}
	
	if ($ord_owner_balances != "N" && $ord_owner_balances != "C") {
		$txt = $ord_addl_desc;
		if ($ord_addl_bal != 0 && (!$txt > '' || $txt == "(n/a)" || $txt == "Missing!")) {
			$msg .= "Please enter a description for the Addl Association balance due "
				. "from the seller. \\n";
		}
		$txt = $ord_other_desc;
		if ($ord_other_bal != 0 && (!$txt > '' || $txt == "(n/a)" || $txt == "Missing!")) {
			$msg .= "Please enter a description for the 'Other Recurring Charges' "
				. "balance due from the seller. \\n";
		}
		
		$txt = $ord_exit1_desc;
		if ($ord_exit1_amt != 0 && (!$txt > '' || $txt == "(n/a)" || $txt == "Missing!")) {
			$msg .= "Please enter a description for the 1st Exit charges due from the seller. \\n";
		}
		$txt = $ord_exit2_desc;
		if ($ord_exit2_amt != 0 && (!$txt > '' || $txt == "(n/a)" || $txt == "Missing!")) {
			$msg .= "Please enter a description for the 2nd Exit charges due from the seller. \\n";
		}
		$txt = $ord_exit3_desc;
		if ($ord_exit3_amt != 0 && (!$txt > '' || $txt == "(n/a)" || $txt == "Missing!")) {
			$msg .= "Please enter a description for the 3rd Exit charges due from the seller. \\n";
		}
		$txt = $ord_exit4_desc;
		if ($ord_exit4_amt != 0 && (!$txt > '' || $txt == "(n/a)" || $txt == "Missing!")) {
			$msg .= "Please enter a description for the 4th Exit charges due from the seller. \\n";
		}
	} // end of $ord_owner_balances != "N" && $ord_owner_balances != "C"
	
	if ($ord_report_type == "CADocs") {
		// no testing is done		
	} else {
		// Payment data is needed.
		if ($ord_advance_pmts == "Y" || $ord_owner_balances == "Y") {
			for ($x=1; $x < 7; $x++) {
				switch ($x) {
					case 1:
						$t = "asmt";
						$d = "Regular Assessments";
						$v = "Y";
						break;
					case 2:
						$t = "spcl";
						$d = "Special Assessments";
						if ($ca_closing_spcl_asmt == 'Y') $v = 'N'; 
						else $v = $ca_fin_special_now;
						break;
					case 3:
						$t = "mstr";	
						$d = "Master Association Fees";
						$v = $ca_master_balances;
						break;
					case 4:
						$t = "addl";	
						$d = "Other Association Fees";
						$v = $ca_addl_assn_fees;
						break;
					case 5:
						$t = "park";	
						$d = "Parking Fees";
						$v = $ca_parking_fee;
						break;
					case 6:
						$t = "other";	
						$d = "Other Advance Payments";
						$v = "Y";
						break;
				} // end of switch
				
				$num = intval(${"ord_" . $t . "_num"});
				$pmt = NumberFromText(${"ord_" . $t . "_pmt"});
				$int = ${"ord_" . $t . "_int"};
				
				// None of these 3 may be blank.
				// pmt & int may be present with num = 0.
				// If int is "U" (Select) or "V" (Varies) it is invalid.
				// If int is "A" (n/a) the pmt and num don't matter.
				// Otherwise, if $v is "Y", it must have, at least, 
				//	int & pmt. Field num may be zero.

				if ($v == "Y") {
					if ($int == '') {
						$msg .= "The " . $t . " interval is missing.\\n";
						trigger_error("Order " . $ord . " - The " . $t . " interval is blank.");
					} elseif ($int == "N" || $int == "X" || $int == "A") {
						$pmt = 0;
						$num = 0;
					} elseif ($int == "U" || $int == "V") {
						$msg .= "The " . $t . " interval of " . $int . " is invalid.\\n";
						trigger_error("Order " . $ord . " - The " . $t . " interval of " . $int . " is invalid.");
					} else {
						// valid Interval
						$caPmt = NumberFromText(${'ca_closing_' . $t . '_pmt'});
						$caInt = ${'ca_closing_' . $t . '_int'};
						if ($pmt == 0) {
							if ($caPmt > 0) {
								$pmt = $caPmt;
								trigger_error("Order " . $ord . " - Payment for " . $t 
									. " was zero. Used payment from CA8.");
							} else {
								$msg .= "The " . $t . " payment is blank or zero.\\n";
								trigger_error("Order " . $ord . " - Both the " . $t 
									. " payment in the order and in CA8 were zero."
									. "\r\n  The interval was " . $int);
							}
						}
					}
					${'ord_' . $t . '_int'} = $int;
					${'ord_' . $t . '_pmt'} = $pmt;
					
				} // end of tests are needed
			} // end of for		
				
			if ($ord_asmt_pmt < $ca_asmt_reg_low || $ord_asmt_pmt > $ca_asmt_reg_high) {
				$msg .= "The Regular Assessment payment amount is out of range. \\n";
			}
			if ($ca_fin_special_now == "Y" && $ca_closing_spcl_asmt == "N") {
				if ($ord_spcl_pmt < $ca_fin_special_low || $ord_spcl_pmt > $ca_fin_special_high) {
					$msg .= "The Special Assessment payment amount is out of range. \\n";
				}
			}
		} // end of payment data is needed.
	} // end of not CADocs

	if (trim($msg) > '') {
		$msg = "Please make the following corrections:\\n\\n" . $msg;
		$action = '';
	}
	if ($lendtxt > '') {
		$msg .= "\\n" . $lendtxt;
		$action = '';
	}
} // end of data validation

// VERSION NUMBER IS UPDATED BY adiReportDialog.php AFTER REPORT IS APPROVED BY USER.
// NO CA INFO IS UPDATED BY THIS PAGE.
$q = '", ';
$c = ', ';
	
if ($err == '' && ($action == "continue" || $action == "update" || $action == "saveonly")) {
	// Prep amount fields for saving. Function removes all "$" and ",";

	foreach($aryPmts as $f) {
		${'ord_' . $f . '_pmt'} = NumberFromText(${'ord_' . $f . '_pmt'}, 'ord_'. $f . '_pmt');
		${'ord_' . $f . '_total'} = NumberFromText(${'ord_' . $f . '_total'}, 'ord_'. $f . '_total');
		${'ord_' . $f . '_bal'} = NumberFromText(${'ord_' . $f . '_bal'}, 'ord_'. $f . '_bal');
	}

	for ($x=1; $x<5; $x++) {
		${'ord_exit' . $x . '_amt'} = NumberFromText(${'ord_exit' . $x . '_amt'}, 'ord_exit'. $x . '_amt');
	}
	$a = array('deposit', 'capital', 'fixed');
	foreach ($a as $f) {
		${'ord_' . $f . '_amt'} = NumberFromText(${'ord_' . $f . '_amt'}, 'ord_' . $f . '_amt');
	}
	
	if ($ord_report_type != "CADocs" && $ord_report_type != "CAInfo" 
	 && $ord_report_type != "Occupancy" && $ord_report_type != "Demand") { 

	// Don't update home, at all, if CADocs, CAInfo, Occupancy, or Demand.
	// Certain fields in Homes will always be updated.
	// Do NOT update home_phase unless Lender report. (Not shown otherwise.)  
	// Do NOT update balances if balances are not shown on this report.  (They will be zero.)
	// Do NOT update advance payment info if not shown on this report.  (Same reason.)

		$sql = 'UPDATE homes SET ';
		if ($ord_advance_pmts == "Y") {
			$sql .= 'home_asmt_pmt = ' 	. $ord_asmt_pmt		. $c
			. 'home_mstr_pmt = ' 		. $ord_mstr_pmt		. $c
			. 'home_park_pmt = ' 		. $ord_park_pmt		. $c
			. 'home_addl_pmt = ' 		. $ord_addl_pmt		. $c
			. 'home_other_pmt = ' 		. $ord_other_pmt	. $c
			. 'home_asmt_int = "'		. $ord_asmt_int		. $q
			. 'home_addl_int = "'		. $ord_addl_int		. $q
			. 'home_mstr_int = "'		. $ord_mstr_int		. $q
			. 'home_park_int = "'		. $ord_park_int		. $q
			. 'home_other_int = "'		. $ord_other_int	. $q
			. 'home_addl_desc = "'		. SavePrep($ord_addl_desc) . $q
			. 'home_other_desc = "'		. SavePrep($ord_other_desc)	. $q	 		 
			. 'home_declarant = "' 		. SavePrep($ord_home_declarant) . $q
			. 'home_spcl_pmt = ' 		. $ord_spcl_pmt		. $c
			. 'home_spcl_int = "'		. $ord_spcl_int		. $q
			. 'home_asmt_bal = ' 		. $ord_asmt_bal		. $c
			. 'home_spcl_bal = ' 		. $ord_spcl_bal		. $c
			. 'home_mstr_bal = '		. $ord_mstr_bal		. $c
			. 'home_park_bal = ' 		. $ord_park_bal		. $c
			. 'home_addl_bal = ' 		. $ord_addl_bal		. $c
			. 'home_other_bal = ' 		. $ord_other_bal	. $c
			. 'home_fines = '			. $ord_fines_bal	. $c
			. 'home_late_fees = ' 		. $ord_late_fees_bal	. $c
			. 'home_interest = '		. $ord_interest_bal 	. $c
			. 'home_demand_fees = ' 	. $ord_demand_fees_bal 	. $c
			. 'home_atty_fees = ' 		. $ord_atty_fees_bal	. $c
			. 'home_delin_bal = '		. $ord_delin_bal		. $c;
			if (GoodDate($ord_balances_date)) { 
				$sql .= "home_balances_date = '" . date('Y-m-d', strtotime($ord_balances_date)) . "', ";
			} else { 
				$sql .= "home_balances_date = '" . date('Y-m-d', time()) . "', ";
			}
		} // end of show owner balances
		
		if ($ord_report_type != "Closing Statement") {
			$sql .= ''
			. 'home_notes = "' 			. SavePrep($home_notes_inp, false) . $q 
			. 'home_collection = "' 	. $in_collection  	. $q 
			. 'home_lien = "' 			. $in_lien  		. $q 
			. 'home_foreclosure = "' 	. $in_foreclosure 	. $q
			. 'home_ccr_vio	 = "' 		. $ccr_vio			. $q
			. 'home_ccr_text	 = "' 	. $ccr_text 		. $q
			. 'home_code_vio	 = "' 	. $code_vio			. $q
			. 'home_code_text	 = "' 	. $code_text		. $q
			. 'home_land_use	 = "' 	. $land_use			. $q
			. 'home_land_use_text = "' 	. SavePrep($land_use_text)	. $q
			. 'home_suits_filed = "' 	. $suits_filed				. $q
			. 'home_suits_text	 = "' 	. SavePrep($suits_text)		. $q
			. 'home_ev_charging = "'	. $ev_charging 		. $q;
			
			if ($ord_report_type == "Lender" && $ord_lender_id > -1) {
				$sql .=  'home_phase = "'	. SavePrep($ord_home_phase) . '", ';
			}
		}  // end of not closing statement
			
		$sql .= "home_last_update = '"	. date('Y-m-d H:i:s', time()) . "' "
			 . "WHERE home_id = " 		. $ord_home;
		
		// updating the home record.	 
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			// failure not critical, but post error to log.
			trigger_error("Home record update failed when approving order " . $ord_number . ": " 
				. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		}
	} // end of update home data
} // end of goto, continue, update, saveonly

if ($err == '' && ($action == "goto" || $action == "continue" 
		|| $action == "update" || $action == "saveonly")) {
	// Save the changed Order Record;			
	if (GoodDate($ord_closing_date)) {
		$closing_date = "'" . date('Y-m-d', strtotime($ord_closing_date)) . "'";
	} else {
		$closing_date = "NULL";
	}
	if (GoodDate($ord_balances_date)) {
		$balances_date = "'" . date('Y-m-d', strtotime($ord_balances_date)) . "'";
	} else {
		$balances_date = "'" . date('Y-m-d', time()) . "'";
	}
	
	$addl_desc 		= SavePrep($ord_addl_desc);
	$other_desc 	= SavePrep($ord_other_desc);
	$exit1_desc 	= SavePrep($ord_exit1_desc);
	$exit2_desc		= SavePrep($ord_exit2_desc);
	$exit3_desc 	= SavePrep($ord_exit3_desc);
	$exit4_desc		= SavePrep($ord_exit4_desc);
	$capital_desc	= SavePrep($ord_capital_desc);
	$deposit_desc	= SavePrep($ord_deposit_desc);
	$fixed_desc		= SavePrep($ord_fixed_desc);
	
	if ($action == "continue") {
		// versus just save without continuing
		if ($ord_addl_bal == 0 && $ord_addl_pmt == 0) {
			$ord_addl_num = 0;
			$addl_desc = "(n/a)";
			$changed = 'Y';
		}
		if ($ord_other_bal == 0 && $ord_other_pmt == 0)	{
			$ord_other_num = 0;
			$other_desc = "(n/a)";
			$changed = 'Y';
		}
		if ($ord_exit1_amt == 0) { 						
			$exit1_desc = "(n/a)";
			$changed = 'Y';
		}
		if ($ord_exit2_amt == 0) { 						
			$exit2_desc = "(n/a)";
			$changed = 'Y';
		}
		if ($ord_exit3_amt == 0) { 						
			$exit3_desc = "(n/a)";
			$changed = 'Y';
		}
		if ($ord_exit4_amt == 0) { 						
			$exit4_desc = "(n/a)";
			$changed = 'Y';
		}
		if ($ord_capital_amt == 0) {						
			$capital_desc = "(n/a)";
			$changed = 'Y';
		}
		if ($ord_deposit_amt == 0) {
			$deposit_desc = "(n/a)";
			$changed = 'Y';
		}
		if ($ord_fixed_amt == 0) {
			$fixed_desc = "(n/a)";
			$changed = 'Y';
		}
	} // end of action = continue

	$sql = 'UPDATE orders SET '
		.  'ord_home_owner = "'			. $ord_home_owner . '", '
		.  'ord_home_phase = "'			. $ord_home_phase . '", '
		 . "ord_closing_date = "		. $closing_date . ", "
		 . 'ord_escrow_num = "'			. $ord_escrow_num . '", '
		 . 'ord_seller_name = "'		. SavePrep($ord_seller_name) . '", '
		 . 'ord_seller_units = "'		. $ord_seller_units . '", '
		 . 'ord_seller_exempt = "'		. $ord_seller_exempt . '", '
		 . 'ord_seller_current = "'		. $ord_seller_current . '", '
		 . 'ord_home_declarant = "'		. $ord_home_declarant . '", '
		 . 'ord_refusal_exercised = "'	. $ord_refusal_exercised . '", '
		 . 'ord_proration_text = "'		. SavePrep($ord_proration_text, false) . '", '
		 . 'ord_closing_msg = "'		. SavePrep($ord_closing_msg, false) . '", '
		 . 'ord_notes = "'				. SavePrep($ord_notes, false) . '", '
		 . 'ord_version_notes = "'		. SavePrep($ord_version_notes, false) . '", '
		 . 'ord_admin_xfer_payee = "' 	. SavePrep($ord_admin_xfer_payee) . '", '
		 . 'ord_admin_xfer_amt = '		. $ord_admin_xfer_amt . ', '
		 . 'ord_defaults_loaded = "Y", '
		 . 'ord_transfer = "'			. $ord_transfer . '", '
		 . 'ord_closing_info = "'		. $ord_closing_info . '", '
		 . 'ord_owner_balances = "'		. $ord_owner_balances . '", '
		 . 'ord_advance_pmts = "'		. $ord_advance_pmts . '", '
		 . 'ord_show_closing_msg = "'	. $ord_show_closing_msg . '", '
		 . "ord_balances_date = "		. $balances_date . ", "
		 . 'ord_asmt_bal = '			. NumberFromText($ord_asmt_bal) . ', '
		 . 'ord_spcl_bal = '			. NumberFromText($ord_spcl_bal) . ', '
		 . 'ord_mstr_bal = '			. NumberFromText($ord_mstr_bal) . ', '
		 . 'ord_addl_bal = '			. NumberFromText($ord_addl_bal) . ', '
		 . 'ord_addl_desc = "'			. SavePrep($addl_desc) . '", '
		 . 'ord_park_bal = '			. NumberFromText($ord_park_bal) . ', '
		 . 'ord_other_bal = '			. NumberFromText($ord_other_bal) . ', '
		 . 'ord_other_desc = "'			. SavePrep($other_desc) . '", '
		 . 'ord_late_fees_bal = '		. NumberFromText($ord_late_fees_bal) . ', '
		 . 'ord_interest_bal = '		. NumberFromText($ord_interest_bal) . ', '
		 . 'ord_demand_fees_bal = '		. NumberFromText($ord_demand_fees_bal) . ', '
		 . 'ord_fines_bal = '			. NumberFromText($ord_fines_bal) . ', '
		 . 'ord_atty_fees_bal = '		. NumberFromText($ord_atty_fees_bal) . ', '
		 . 'ord_exit1_amt = '			. NumberFromText($ord_exit1_amt) . ', '
		 . 'ord_exit1_desc = "'			. SavePrep($exit1_desc) . '", '
		 . 'ord_exit2_amt = '			. NumberFromText($ord_exit2_amt) . ', '
		 . 'ord_exit2_desc = "'			. SavePrep($exit2_desc) . '", '
		 . 'ord_exit3_amt = '			. NumberFromText($ord_exit3_amt) . ', '
		 . 'ord_exit3_desc = "'			. SavePrep($exit3_desc) . '", '
		 . 'ord_exit4_amt = '			. NumberFromText($ord_exit4_amt) . ', '
		 . 'ord_exit4_desc = "'			. SavePrep($exit4_desc) . '", '
		 . 'ord_due_from_seller = '		. NumberFromText($ord_due_from_seller) . ', '
		 . 'ord_asmt_num = '			. $ord_asmt_num . ', '
		 . 'ord_spcl_num = '			. $ord_spcl_num . ', '
		 . 'ord_mstr_num = '			. $ord_mstr_num . ', '
		 . 'ord_addl_num = '			. $ord_addl_num . ', '
		 . 'ord_park_num = '			. $ord_park_num . ', '
		 . 'ord_other_num = '			. $ord_other_num . ', '
		 . 'ord_asmt_int = "'			. $ord_asmt_int . '", '
		 . 'ord_spcl_int = "'			. $ord_spcl_int . '", '
		 . 'ord_mstr_int = "'			. $ord_mstr_int . '", '
		 . 'ord_addl_int = "'			. $ord_addl_int . '", '
		 . 'ord_park_int = "'			. $ord_park_int . '", '
		 . 'ord_other_int = "'			. $ord_other_int . '", '
		 . 'ord_asmt_pmt = '			. NumberFromText($ord_asmt_pmt) . ', '
		 . 'ord_spcl_pmt = '			. NumberFromText($ord_spcl_pmt) . ', '
		 . 'ord_mstr_pmt = '			. NumberFromText($ord_mstr_pmt) . ', '
		 . 'ord_addl_pmt = '			. NumberFromText($ord_addl_pmt) . ', '
		 . 'ord_park_pmt = '			. NumberFromText($ord_park_pmt) . ', '
		 . 'ord_other_pmt = '			. NumberFromText($ord_other_pmt) . ', '
		 . 'ord_asmt_total = '			. NumberFromText($ord_asmt_total) . ', '
		 . 'ord_spcl_total = '			. NumberFromText($ord_spcl_total) . ', '
		 . 'ord_mstr_total = '			. NumberFromText($ord_mstr_total) . ', '
		 . 'ord_addl_total = '			. NumberFromText($ord_addl_total) . ', '
		 . 'ord_park_total = '			. NumberFromText($ord_park_total) . ', '
		 . 'ord_other_total = '			. NumberFromText($ord_other_total) . ', '
		 . 'ord_capital_amt = '			. NumberFromText($ord_capital_amt) . ', '
		 . 'ord_deposit_amt = '			. NumberFromText($ord_deposit_amt) . ', '
		 . 'ord_fixed_amt = '			. NumberFromText($ord_fixed_amt) . ', '
		 . 'ord_due_from_buyer = '		. NumberFromText($ord_due_from_buyer) . ', '
		 . 'ord_capital_desc = "'		. SavePrep($capital_desc) . '", '
		 . 'ord_deposit_desc = "'		. SavePrep($deposit_desc) . '", '
		 . 'ord_fixed_desc = "'			. SavePrep($fixed_desc) . '" '
		 . 'WHERE ord_id = '			. $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when updating order info.  Please try completing your order later.  If the "
			 . "problem persists, contact Tech Support.";
		trigger_error("Failed when updating order info: " . mysqli_error($conn) 
			. '  SQL: ' . $sql);
			 
	} elseif ($ord_report_type != "CADocs") {

		$sql = "UPDATE ca6 SET "
			.	"ca_fin_delinq_30_count = "	. $ca_fin_delinq_30_count . ', '
			.	"ca_fin_delinq_30_amt = " 	. $ca_fin_delinq_30_amt . ', '
			.	"ca_fin_delinq_60_count = "	. $ca_fin_delinq_60_count . ', '
			.	"ca_fin_delinq_60_amt = " 	. $ca_fin_delinq_60_amt . ', '
			.	"ca_fin_delinq_90_count = "	. $ca_fin_delinq_90_count . ', '
			.	"ca_fin_delinq_90_amt = " 	. $ca_fin_delinq_90_amt . ' '
			.	"WHERE ca_id = " . $ord_ca;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed when updating delinquency info.  Please try completing your order later.  If the "
				 . "problem persists, contact Tech Support.";
			trigger_error("Failed when updating delinquency info: " . mysqli_error($conn) 
				. '  SQL: ' . $sql);
		} 
		
		// update the developer info from this page.
		$sql = 'UPDATE ca4 SET '
			.	'ca_const_developer_name = "' . SavePrep($ca_const_developer_name) . '", '
			.	'ca_const_developer_phone = "' . SavePrep($ca_const_developer_phone) . '", '
			.	'ca_const_developer_email = "' . SavePrep($ca_const_developer_email) . '" '
			.	'WHERE ca_id = ' . $ord_ca;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed when updating developer info: " . mysqli_error($conn) 
				. '  SQL: ' . $sql);
		}
		
		if ($err == '' && $ord_lender_id > 0) {	 
			// update the standard Special Lender Answers
			$sql = "DELETE FROM lender_answers WHERE ansr_ord = " . $ord_id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Failed to delete old lender_answers for order " . $ord_id . ": " 
					. mysqli_error($conn) . " SQL: " . $sql);
				$err = "Failed to clear old answers to special lender questions.  Cannot continue.";
				
			} else {

			// Save the answers to the Special Questions
				foreach ($aryQuestions as $i => $q) {
					
					$fldname = $q['ques_field'];
					if (!isset(${$fldname})) {
						${$fldname} = '';
						$answer = '';
					} elseif ($q['ques_format'] == "TL" || $q['ques_field'] == "comments") {
						$answer = SavePrep(${$fldname}, false);
					} else {
						$answer = SavePrep(${$fldname}, true);
					}
					
					// don't add the record unless it has an answer.
					if (strlen($answer) > 0) {
						$sql = "INSERT INTO lender_answers ( "
							.  "ansr_ord, ansr_lender, ansr_field, ansr_value ) "
							.  "VALUES ( "
							.	$ord_id . ", " . $ord_lender_id . ", "
							.	'"' . $q['ques_field'] . '", '
							.	'"' . $answer . '" )';
						$qry = mysqli_query($conn, $sql);
						if (!$qry) {
							// failure not critical, but post error to log.
							trigger_error("Failed to insert new lender answer for " . $ord_id . ": " 
								. mysqli_error($conn) . " SQL: " . $sql);
							$err = 'Could not save one of the special lender form answers.';
							$action = '';
							break;
						}
					} // end of answer > ''.
				} // end of special questions foreach.
			} // end of delete did not fail

			foreach ($a as $i => $v) {
				$sql = "INSERT INTO lender_answers ( "
					.  "ansr_ord, ansr_lender, ansr_field, ansr_value ) "
					.  "VALUES ( "
					.	$ord_id . ", " . $ord_lender_id . ", "
					.	'"' . $i . '", "' . $v . '" )';
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					// failure IS critical.
					trigger_error("Failed to insert new lender answer for " . $ord_id . ": " 
						. mysqli_error($conn) . " SQL: " . $sql);
					$err = "Failed when adding record for Quicken barcode.  Cannot continue.";
					$action = '';
					break;
				}
			} // end of foreach for lender_answers insert
						
			/* 
				This part builds an array of field names & answers to be added to 
				the lender_answers table.  The questions affected do not appear to
				the user on Approve Order. Quicken is done separately above because
				a failure for it means that the form cannot be produced.
			*/	
			$answers = array();
			
			// Add the GSE fields for lender info.
			$answers['GSE_lender_company'] 	= "";
			$answers['GSE_lender_contact'] 	= "";
			$answers['GSE_lender_address']	= "";
			$answers['GSE_lender_csz'] 		= "";
			$answers['GSE_lender_phone']	= "";
			$answers['GSE_lender_fax']		= "";
			$answers['GSE_lender_email'] 	= "";
			
			if ($ord_lender_spcl_data > '') {
				$numfields = count(explode("|", $ord_lender_spcl_data));
				if ($numfields == 7) {
					$GSEdata = explode("|", $ord_lender_spcl_data);
				} else {
					trigger_error("Count of lender fields was " . $numfields . ", not 7, "
						."for order " . $ord_number . ".");
					$GSEdata = array("","","","","","","");
				} // end of count != 7
				
				$GSEfields = array("name", "contact", "address", "csz", "phone", "fax", "email");
				
				for ($i = 0; $i < 7; $i++) {
					$answers['GSE_lender_' . $GSEfields[$i]] = $GSEdata[$i];
				} // end of for
			
			} else {
				// fetch user info for requestor, if any.
				$sql = 'SELECT * FROM users WHERE user_id = ' . $ord_rqstr_id;
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					trigger_error('Failed retrieving requestor info for order ' . $ord_number 
						. '  Error: ' . mysqli_error($conn) . ' SQL: ' . $sql );
					// data is loaded from rqstr fields, below.
					
				} else {
					if (mysqli_num_rows($qry) > 0) {
						$row = mysqli_fetch_assoc($qry);
						extract($row);
						
						if ($user_type == "Public User") {
							$answers['GSE_lender_name'] 	= $user_company;
							$txt = trim($user_first . ' ' . $user_middle);
							$txt .= ' ' . $user_last;
							if ($user_gen > '') $txt .= ', ' . $user_gen;
							$answers['GSE_lender_contact'] 	= $txt;
							$answers['GSE_lender_address']	= $user_address;
							$answers['GSE_lender_csz'] 		= $user_city . ', ' 
								. $user_state . '  ' . $user_zip;
							$answers['GSE_lender_phone']	= $user_phone_pri;
							$answers['GSE_lender_email'] 	= $user_email;
						} // end of is a public user
					} // end of records returned
					mysqli_free_result($qry);
				} // end of good user query
							
				if (!$answers['GSE_lender_contact'] > '') {
					// load from requestor fields
					$answers['GSE_lender_name'] 	= $ord_rqstr_company;
					$answers['GSE_lender_contact'] 	= $ord_rqstr_name;
					$answers['GSE_lender_phone']	= $ord_rqstr_phone;
					$answers['GSE_lender_email'] 	= $ord_rqstr_email;
				}
				
				// update the orders record
				$txt = $answers['GSE_lender_name'] . "|" . $answers['GSE_lender_contact'] . "|"
					. $answers['GSE_lender_address'] . "|" . $answers['GSE_lender_csz'] . "|"
					. $answers['GSE_lender_phone'] . "||" . $answers['GSE_lender_email'];
				$sql = 'UPDATE orders SET ord_lender_spcl_data = "' . $txt . '" '
					.  'WHERE ord_id = ' . $ord;
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					trigger_error("Unable to update orders record with new GSE_lender data: "
						. mysqli_error($conn) );
				}	
			} // end of else no GSE info in orders record
			
			foreach ($answers as $i => $v) {
				$sql = "INSERT INTO lender_answers ( "
					.  "ansr_ord, ansr_lender, ansr_field, ansr_value ) "
					.  "VALUES ( "
					.	$ord_id . ", " . $ord_lender_id . ", "
					.	'"' . $i . '", "' . $v . '" )';
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					// failure not critical.
					trigger_error("Failed to insert lender answer for " . $ord_id . ": " 
						. mysqli_error($conn) . " SQL: " . $sql);
				}
			} // end of for
		} // end of lender id > 0
	} // end of not CADocs

	if ($err == '') {
	
		$changed = "N";
		$success = "Any changes have been saved.";
	
		if ($action == "saveonly") {
			$action = '';
			$lnk = '';
		
		} elseif ($action == "goto") {
			if ($lnk > '') {
				$success = '';
			} else {
				$action = '';
			}
				
		} elseif ($action == "update") {
			$lnk = PagePop();
			$action = 'goto';
			
		} elseif ($action == "continue") {
			// NOTE!! Status, history and stats are now updated by adiReportDialog.php 
			//	AFTER report is approved.

			$action = "generate";
			$lnk = '';				// Prevents redirect.
			$success = '';			// Prevents "changes saved" dialog.
		} // end of elseif action = continue
		
	} // end of err == '' after all updates and processing.
} // endof action = continue, update or saveonly

// Query CA2 and CA3 to be sure they have been updated after 8/21/2006.
if ($err == '' && $cam_type != "C") {
	$sql = "SELECT ca2.ca_last_update AS update2, ca3.ca_last_update AS update3, "
		. "ca_asmt_other_desc AS other "
		. "FROM ca2 INNER JOIN ca3 ON ca2.ca_id = ca3.ca_id "
		. "WHERE ca2.ca_id = " . $ca_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed when retrieving last updates for CA2 and CA3: " . mysqli_error($conn)
			. " SQL: " . $sql);
	} else {
		$txt = "";
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		if (is_null($update2) || date('Y-m-d', strtotime($update2)) < '2016-08-20') {
			$txt = "CA Settings 2";
		}
		if ((is_null($update3) || date('Y-m-d', strtotime($update3)) < '2016-08-20') 
		 && $other != "(none)") {
			if ($txt > '') $txt .= " and ";
			$txt .= "CA Settings 3";
		}
		if ($txt > '') {
			$msg .= "You must review the settings on " . $txt 
				. " before approving this order.\\n\\n"
				. "If OK, check the 'I have reviewed..' check box at the bottom of the page. "
				. "If not, make the needed changes and click 'Save'.\\n\\n"
				. "You can use the links on this page to access the Settings pages.\\n\\n";
		} 
	} // end of good query for last updates of CA2 & CA3
} // end of CA2 CA3 test
		
mysqli_close($conn);

if ($action == "deliver" && $_SESSION['sn_can_deliver'] == "N") {
	$action = "cancel";
}

if ($action == "submitted") {
	// this action is posted by adiReportDialog upon approval of the submitted report.
	$emails = '';
	$msg = "The order has been submitted.";
	$lnk = PagePop();	// done just to remove Approve Order from the stack.
	$lnk = "adiOrderInfo.php";
	$action = "goto";
	
	if ($cam_manager_review == "Y") {
		$msg .= "\\n\\nUse the link on the Order Info page to email the manager.";
	}
} // end of action = submitted.

if ($action == "cancel") {
	// Return to the previous page.
	$lnk = PagePop();
	$action = "goto";
}

if ($action == "deliver") {
	// This is sent by adiReportDialog when order is approved.
	// Pop this page to remove it from the stack, then goto adiPickDocuments.
	// 05/18/2015: Go back if custom lender form has not been saved/uploaded.
	// 12/09/2012: Go to PickDocuments.
	$lnk = PagePop();
	if ($ord_lender_id > -1 && !$manual_there) {
		// don't change the link.
		if ($ord_lender_id == 0) {
			$success .= "\\nYou must print, complete and upload the Manual Lender Form "
				. "before you can deliver this order.";
		} else {
			$success .= "\\nThe Automated Lender Form is missing. Please try approving the "
				. "order again.";
		} 
	} else {
		// go to pick docs
		$lnk = "adiPickDocuments.php";
	}
	$action = "goto";
}

if ($action == "main") {
	// Return to the previous page.
	$lnk = "adiMain.php";
	$action = "goto";
}

if ($action == "list") {
	// Go to orders list.
	$lnk = "adiOrderList.php";
	$action = "goto";
}

if ($action == "goto" && $lnk > '') {
	unset($_SESSION['sn_oldest_update']);
	unset($_SESSION['sn_closing']);
	unset($_SESSION['sn_oldest_update']);
	
	if (stripos($lnk, "adiHome") === false) $_SESSION['sn_home'] = 0;
	
	// don't clear sn_order unless going home or to list.
	if ($lnk == "adiMain.php" || $lnk == "adiAssnList.php") {
		$_SESSION['sn_order'] = 0;
	}
	if (stripos($lnk, "adiCA") === false && stripos($lnk, "adiAssnInfo") === false) {
		$_SESSION['sn_assn'] = 0;
	}
	session_write_close();
} // end of goto & link > ''

if ($useraction == "Approve") {
	$tabtitle = "Approve Order"; 
} else {
	$tabtitle = "Submit Order";
}
$tabtitle .= " - " . $ord_number;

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

<title><?php echo $tabtitle;?></title>

<script src="adiInclude.js"></script>
<script src="calendar_db.js"></script>
<link rel="stylesheet" href="calendar.css">

<script type="text/javascript">

var success = "<?php echo trim($success);?>";
var lnk = "<?php echo trim($lnk);?>";
var actn = "<?php echo trim($action);?>";
var eU = "<?php echo $eUnify_bad;?>";
if (eU > '') {
	eU = eU.replace('<br>', "\n");
	eU = eU.replace('<br>', "\n");
	alert(eU);
}
if (success > '') alert(success);

//alert("Action: " + actn + "\nLink: " + lnk);

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function AssnInfoOff()
{
	document.getElementById("occupancyRow").style.display = "none";
	document.getElementById("delinquencyRow").style.display = "none";
	document.getElementById("constructionRow").style.display = "none";
	document.getElementById("constructionRow2").style.display = "none";
	document.getElementById("controlRow").style.display = "none";
	document.getElementById("refusalRow1").style.display = "none";
	document.getElementById("refusalRow2").style.display = "none";
	document.getElementById("capitalRow").style.display = "none";
	document.getElementById("collectionsRow").style.display = "none";
	for(x=1; x<14; x++) {
		ctl = document.getElementById("ai" + x);
		if (ctl == undefined) {
			// skip
		} else {
			ctl.style.display = "none";
		}
	}
	document.getElementById('ai3a').style.display = "none";	
	document.getElementById('ai3b').style.display = "none";	
//	document.getElementById('ai3c').style.display = "none";	
	document.getElementById('ai4a').style.display = "none";	
	document.getElementById('ai4b').style.display = "none";	
}

function CASettings(page, anchor, ReturnToPayments)
{
	if (anchor == undefined) anchor = '';
	if (ReturnToPayments == undefined) ReturnToPayments = '';
	document.getElementById("capage").value = page;
	document.getElementById("anchor").value = anchor;
	document.getElementById("gotopmts").value = ReturnToPayments;
	SubmitIt('cainfo');
}

function Changed()
{	
	document.getElementById("changed").value = "Y";
}

function ChangedSubmit()
{
	Changed();
	SubmitIt();
}

function ChangedAdminXferAmt()
{
	var newamt = document.getElementById('ord_admin_xfer_amt').value;
	// format changed value.
	document.getElementById('ord_admin_xfer_amt').value = NumFormat(NumFloat(newamt));
	Changed();
}

function ChangedAdv(fld)
{
	// Used when buyer advance payment info is changed.
	
	// get changed value.
	var newamt = document.getElementById(fld).value;
	
	// format changed value.
	document.getElementById(fld).value = NumFormat(NumFloat(newamt));

	// retotal all.
	var amt = 0;
	amt = amt + NumFloat(document.getElementById("ord_asmt_total").value);
	amt = amt + NumFloat(document.getElementById("ord_spcl_total").value);
	amt = amt + NumFloat(document.getElementById("ord_mstr_total").value);
	amt = amt + NumFloat(document.getElementById("ord_addl_total").value);
	amt = amt + NumFloat(document.getElementById("ord_park_total").value);
	amt = amt + NumFloat(document.getElementById("ord_other_total").value);
	amt = amt + NumFloat(document.getElementById("ord_capital_amt").value);
	amt = amt + NumFloat(document.getElementById("ord_deposit_amt").value);
	amt = amt + NumFloat(document.getElementById("ord_fixed_amt").value);
	
	// convert to string before formatting
	var tot = NumFormat(NumFloat(amt));
	document.getElementById('ord_due_from_buyer').value = tot;
}

function ChangedAdvancePmts(reload)
{
	if (reload == undefined) reload = true;
	var show = RadioGet(document.adiApproveOrder['ord_advance_pmts']);
	if (show == 'Y') show = "";
	else show = "none";
	
	for (x=0;x<7;x++) {
		if (!(document.getElementById('num' + x) == undefined)) {
			document.getElementById('num' + x).style.display = show;
		}
		if (!(document.getElementById('tot' + x) == undefined)) {
			document.getElementById('tot' + x).style.display = show;
		}
	}
	for (x=1; x<4; x++) {
		document.getElementById('buy' + x).style.display = show;
	}
	if (show == "none") {
		var a = ["asmt", "mstr", "spcl", "addl", "park", "other"];
		for (x=0; x<a.length; x++) {
			document.getElementById("ord_" + a[x] + "_num").value = 0;
			document.getElementById("ord_" + a[x] + "_total").value = 0;
		}
		document.getElementById('ord_due_from_buyer').value = 0;
		document.getElementById('rowTotalAdv').style.display = "none";
	}
	if (reload) {
		Changed();
		SubmitIt('');
	}
}

function ChangedAmt(ctlname)
{
	if (ctlname == undefined) return;
	var ctl = document.getElementById(ctlname);
	var val = ctl.value;
	val = NumFloat(val);
	val = val * 100;
	val = Math.round(val);
	val = val / 100;
		
	if (!(val > 0)) {
		alert("Invalid amount.");
		ctl.value = '';
		return;
	}
	ctl.value = NumFormat(NumFloat(val));	
	Changed();
}

function ChangedBalance(fld)
{
	// Used when a seller balance due is changed.
	
	var uid = "<?php echo $_SESSION['sn_user_id'];?>";
	
	// format and retotal all balance fields.
	var amt = 0;
	var val = 0;
	var bals = ["ord_asmt_bal", "ord_spcl_bal", "ord_mstr_bal", "ord_addl_bal", "ord_park_bal", 
		"ord_other_bal", "ord_fines_bal", "ord_late_fees_bal", "ord_interest_bal", 
		"ord_demand_fees_bal", "ord_atty_fees_bal", "ord_exit1_amt", "ord_exit2_amt", 
		"ord_exit3_amt", "ord_exit4_amt"];
	
	var x;
	for (x = 0; x < bals.length; x++) {
		val = document.getElementById(bals[x]).value;
		val = NumFloat(val);
		val = val * 100;
		val = Math.round(val);
		val = val / 100;
		
		if (val < 0) {
			document.getElementById(bals[x]).style.color = "red";
			document.getElementById(bals[x]).style.fontWeight = "bold";
		} else {
			document.getElementById(bals[x]).style.color = "black";
			document.getElementById(bals[x]).style.fontWeight = "normal";
		}
		document.getElementById(bals[x]).value = NumFormat(NumFloat(val));
		amt = amt + val;
	}
	amt = amt * 100;
	amt = Math.round(amt);
	amt = amt / 100;
	
	// convert to string
	var ctl = document.getElementById('ord_due_from_seller');
	ctl.value = NumFormat(NumFloat(amt));
	if (amt < 0) {
		ctl.style.color = "red";
		ctl.style.backgroundColor = "lightgray";
		ctl.style.fontWeight = "bold";
	} else {
		ctl.style.color = "black";
		ctl.style.backgroundColor = "lightblue";
		ctl.style.fontWeight = "normal";
	}
	
	if (fld == "ord_other_bal") 	ChangedDesc('ord_other_bal');
	if (fld == "ord_addl_bal")		ChangedDesc('ord_addl_bal');
	if (fld == "ord_exit1_amt") 	ChangedDesc('ord_exit1_desc');
	if (fld == "ord_exit2_amt") 	ChangedDesc('ord_exit2_desc');
	if (fld == "ord_exit3_amt") 	ChangedDesc('ord_exit3_desc');
	if (fld == "ord_exit4_amt") 	ChangedDesc('ord_exit4_desc');
	
	tday = new Date();
	td = tday.toDateString();	// removes the time part
	ary = td.split(" ");
	txt = ary[1] + " " + ary[2] + ", " + ary[3];
	document.getElementById('ord_balances_date').value = txt;

	Changed();
}

function ChangedCollections()
{
	if (document.getElementById('in_collection').checked == true ||
		document.getElementById('in_lien').checked == true ||
		document.getElementById('in_foreclosure').checked == true) {
		OptionSet(document.adiApproveOrder['ord_owner_balances'], "P");
	}
	ChangedOwnerBalances();
}

function ChangedDate(ctlname)
{
	// As of 2019-10-01, used only for FL estoppels.
	// Teri at FCM wants paid thru to be formatted Mmm YYYY
	
	if (ctlname == undefined) return;
	var ctl = document.getElementById(ctlname);
	var val = trim(ctl.value);
	
	if (val == '') return;
	var dte = new Date();
	var yr = dte.getFullYear();
	
	if (val.length == 3) val = val + ' 1 ' + yr;
	if (val.length == 4) val = val + "-12-31";
	
	dte = new Date(val);
	
	var mon = dte.getMonth();		// 0 to 11
	var yr = dte.getFullYear();
	
	Changed();
}

function ChangedDeclarantOwned(init)
{
	if (init == undefined) init = false;
	
	var setting = RadioGet(document.adiApproveOrder['ord_home_declarant']);
	if (!(setting > '')) return;
	
	var prev = "<?php echo $ord_home_declarant;?>";
	var ownr = document.getElementById('ord_seller_units').value;
	var declr = "<?php echo $home_declarant;?>";
	var curr = RadioGet(document.adiApproveOrder['ord_seller_current']);
	var exempt = document.getElementById('ord_seller_exempt').value;
	var txt = '';

	var max = parseInt(document.getElementById('ca_units_max_owned').value);
	var bal = parseFloat("<?php echo $home_delin_bal;?>");
	var num = parseInt("<?php echo $ca_units_declarant;?>");
	
	if (setting == 'Y') {
		if (isNaN(num) || num == 0) {
			txt = txt + "CA Settings 3 is showing zero units are owned by the declarant, so "
				+	"your selection conflicts with that setting.  Please go to CA Settings 3 "
				+	"and enter the correct number of declarant-owned units, then return "
				+	"here to work on this order.\n\n";
			alert(txt);
			RadioSet(document.adiApproveOrder['ord_home_declarant'], "N");
			return;
			
		} else {
			// home is owned by declarant.
			document.getElementById('ord_seller_units').value = "(n/a)";
			document.getElementById('ord_seller_exempt').value = "(n/a)";
			RadioSet(document.adiApproveOrder['ord_seller_current'], 'A');
			document.getElementById('seller_units_row').style.display = "none";
			document.getElementById('seller_exempt_row').style.display = "none";
			document.getElementById('seller_current_row').style.display = "none";
		}
		
	} else {
		if (prev > '') {
			document.getElementById('seller_units_row').style.display = "";
			document.getElementById('seller_exempt_row').style.display = "";
			document.getElementById('seller_current_row').style.display = "";
		}
		if (setting > '' && !(setting == declr)) {
			txt = txt + "The setting for declarant-owned is different from the home's data. "
				+ "The home will be updated accordingly when you continue.\n\n";
		}
		
		if (!(isNaN(bal))) {
			if (curr == 'Y' && bal > 0) {
				txt = txt + "The data for this home/unit shows that the owner is delinquent, "
					+ "so we have made that setting for you.\n";
				RadioSet(document.adiApproveOrder['ord_seller_current'], 'N');
				DisableAll(document.adiApproveOrder['ord_seller_current']);
			} else {
				RadioSet(document.adiApproveOrder['ord_seller_current'], 'Y');
				EnableAll(document.adiApproveOrder['ord_seller_current']);
			}
		}
	}
	if (!(init) && txt > '') alert(txt);
	
	if (
		!(max == document.getElementById('ca_units_max_owned').value)
	 || !(ownr == document.getElementById('ord_seller_units').value)
	 || !(setting == RadioGet(document.adiApproveOrder['ord_home_declarant']))
	 || !(curr == RadioGet(document.adiApproveOrder['ord_seller_current'])) 
	 || !(exempt == document.getElementById('ord_seller_exempt').value) ) {
		Changed();
	}
}

function ChangedDelinqAmt(fld)
{
	var ctl = document.getElementById('ca_fin_delinq_' + fld + '_amt');
	ctl.value = NumFormat(ctl.value, 2);
	Changed();
}

function ChangedDelinqCount(fld)
{
	var conveyed = <?php echo $ca_units_conveyed;?>;
	if (conveyed < 1) {
		document.getElementById('ca_fin_delinq_30_count').value = 0;		
		document.getElementById('ca_fin_delinq_60_count').value = 0;		
		document.getElementById('ca_fin_delinq_90_count').value = 0;
		document.getElementById('ca_fin_delinq_30_amt').value = "0.00";		
		document.getElementById('ca_fin_delinq_60_amt').value = "0.00";		
		document.getElementById('ca_fin_delinq_90_amt').value = "0.00";
		document.getElementById('ca_fin_delinq_30_ratio').innerHTML = "(n/a)";		
		document.getElementById('ca_fin_delinq_60_ratio').innerHTML = "(n/a)";		
		document.getElementById('ca_fin_delinq_90_ratio').innerHTML = "(n/a)";		
		alert("There are no conveyed units.\n\nPlease enter corrections on CA Settings 3 before approving.");
		Changed();
		return;
	}
	
	var c30 = NumInt(document.getElementById('ca_fin_delinq_30_count').value);
	var c60 = NumInt(document.getElementById('ca_fin_delinq_60_count').value);
	var c90 = NumInt(document.getElementById('ca_fin_delinq_90_count').value);
	var txt = '';
	if (c60 > c30) {
		txt += "Over 60 count cannot exceed Over 30 count.\n";
		document.getElementById('ca_fin_delinq_60_count').value = 0;
	} else if (c90 > c30) {
		txt += "Over 90 count cannot exceed Over 30 count.\n";
		document.getElementById('ca_fin_delinq_90_count').value = 0;
	} else if (c90 > c60) {
		txt += "Over 90 count cannot exceed Over 60 count.\n";
		document.getElementById('ca_fin_delinq_90_count').value = 0;
	}
	if (txt > '') {
		alert("Delinquency error: \n" + txt);
		Changed();
		return;
	}
		
	var ctl = document.getElementById('ca_fin_delinq_' + fld + '_count');
	var delinq = NumInt(ctl.value);
	var rate = 0;
	var cell = document.getElementById('rate' + fld);
	
	ctl.value = NumFormat(NumInt(delinq), 0);
	
	if (delinq == 0) {
		cell.innerHTML = "(n/a)";
	} else {
		rate = (delinq / conveyed) * 100;
		rate = rate.toFixed(2);
		cell.innerHTML = rate + "%";
	}
	
	Changed();
}

function ChangedDesc(fld)
{
	if (fld == undefined) {
		alert("ChangedDesc: Missing field name.");
		return;
	}
	var ctl = document.getElementById(fld);
	if (ctl == undefined) {
		alert("ChangedDesc: No field named '" + fld + "'.");
		return;
	}
	
	// determine payment field name.
	var typ = '';
	let list=["ord_asmt", "ord_mstr", "ord_addl", "ord_spcl", "ord_other"];
	for (let i = 0; i < list.length; i++) {
		if (list[i].indexOf(fld) > -1) {
			type = "_pmt";
			break;
		}
	}
	if (typ == '') typ = "_amt";
	var amtfldname = fld.replace("_desc", typ);
	var amtctl = document.getElementById(amtfldname);
		
	var amt = amtctl.value;
	var txt = document.getElementById(fld).value;
	txt = trim(txt);
	while(txt.indexOf('"') > -1) {
		txt = txt.replace('"', '');
	}
	ctl.value = txt;
	
	// left blank
	if (txt == '' || txt == "Missing!") {
		alert('Please enter a description or "(n/a)".');
		ctl.value = "Missing!";
		ctl.style.color = "red";
		return;
	}
	
	ctl.style.color = "black";
	
	// name was changed to (n/a)
	if (txt == "(n/a)") {
		amtctl.value = "0.00";
		if (amtfldname.indexOf("_pmt") > -1) {
			amtfldname = amtfldname.Replace("ord_", "");
			amtfldname = amtfldname.Replace("_pmt", "");
			Recalc(amtfldname);
		} else if (amtfldname.indexOf("exit") > -1) {
			ChangedBalance(amtfldname);
		} else if (amtfldname.indexOf("_amt") > -1) {
			ChangedAdv(amtfldname);
		} else {
			ChangedBalance(amtfldname);
		}
		return;
	}
	
	if (txt == 'Missing!') {
		ctl.style.color = "red";
	} else {
	 	ctl.style.color = "black";
	}
	return;
} // end of ChangedDesc

function ChangedDevEmail()
{
	var ctl = document.getElementById('ca_const_developer_email');
	ctl.value = ctl.value.toLowerCase();
	var val = verifyEmail(ctl.value);
	if (val > '') {
		ctl.value = "";
		alert(val);
	}
	Changed();
}

function ChangedInt(fld)
{
	var interval = document.getElementById("ord_" + fld + "_int").value;
	var pmt = parseFloat(document.getElementById("ord_" + fld + "_pmt").value);
	
	if (interval == "N" || interval == "X") {
		document.getElementById("ord_" + fld + "_num").value = 0;
		document.getElementById("ord_" + fld + "_pmt").value = "0.00";
		document.getElementById("ord_" + fld + "_num").readOnly = true;
		document.getElementById("ord_" + fld + "_pmt").readOnly = true;
	} else {
		document.getElementById("ord_" + fld + "_num").readOnly = false;
		if (pmt == 0) { 
			var capmt = 0;
			var homepmt = 0;
			switch(fld) {
				case "asmt":
					capmt = <?php echo NumberFromText($ca_closing_asmt_pmt);?>;
					homepmt = <?php echo NumberFromText($home_asmt_pmt);?>;
					break;
				case "spcl":
					capmt = <?php echo NumberFromText($ca_closing_spcl_pmt);?>;
					homepmt = <?php echo NumberFromText($home_spcl_pmt);?>;
					break;
				case "mstr":
					capmt = <?php echo NumberFromText($ca_closing_mstr_pmt);?>;
					homepmt = <?php echo NumberFromText($home_mstr_pmt);?>;
					break;
				case "addl":
					capmt = <?php echo NumberFromText($ca_closing_addl_pmt);?>;
					homepmt = <?php echo NumberFromText($home_addl_pmt);?>;
					break;
				case "park":
					capmt = <?php echo NumberFromText($ca_closing_park_pmt);?>;
					homepmt = <?php echo NumberFromText($home_park_pmt);?>;
					break;
				case "other":
					capmt = <?php echo NumberFromText($ca_closing_other_pmt);?>;
					homepmt = <?php echo NumberFromText($home_other_pmt);?>;
					break;
			}
			if (capmt > 0) {
				document.getElementById("ord_" + fld + "_pmt").value = capmt.toFixed(2);
				document.getElementById("ord_" + fld + "_pmt").readOnly = true;
			} else {
				document.getElementById("ord_" + fld + "_pmt").value = homepmt.toFixed(2);
				document.getElementById("ord_" + fld + "_pmt").readOnly = false;
			}
		} else {
			// if pmt is not zero, pmt field is left enabled/disabled per what was already there.
		}
	}
	// if something besides U is selected, remove U if it is there.
	if (interval == "U") {
		document.getElementById('ord_' + fld + '_int').style.backgroundColor = "yellow";
	} else {
	 	SelectItemRemove(document.adiApproveOrder['ord_' + fld + '_int'], "(Select)", "U");
		document.getElementById('ord_' + fld + '_int').style.backgroundColor = "white";
	}
	Recalc(fld);
	Changed();	
}

function ChangedOneTime(fld)
{
	if (fld == undefined) {
		alert("ChangedOneTime: Missing field name.");
		return;
	}
	ctl = document.getElementById(fld);
	if (ctl == undefined) {
		alert("ChangedOneTime: No field named '" + fld + "'.");
		return;
	}
	
	ctl.value = NumFormat(NumFloat(ctl.value));
	Changed();
}
 
function ChangedName(ctlname)
{
	if (ctlname == undefined) return;
	ctl = document.getElementById(ctlname);
	oldval = ctl.defaultValue;
	newval = ctl.value;
	if (oldval == '') ctl.value = PCase(newval);
}

function ChangedOwnerBalances(init)
{
	if (init == undefined) init = false;

	var baltype = RadioGet(document.adiApproveOrder["ord_owner_balances"]);
	document.getElementById("rowAttyBalances").style.display = "none";
	document.getElementById("rowAgencyContact").style.display = "none";
	document.getElementById("rowNoBalances").style.display = "none";
	document.getElementById("rowBalancesDetail").style.display = "none";
	document.getElementById("rowAttyInfo").style.display = "none";
	
	if (baltype == "A") {
		// no balance info of any kind.
		document.getElementById("divBalancesInfo").style.display = "none";
	} else if (baltype == "N") {
		// show only header with message
		document.getElementById("divBalancesInfo").style.display = "";
		document.getElementById("rowNoBalances").style.display = "";
	} else if (baltype == "C") {
		// show header and atty info only
		document.getElementById("divBalancesInfo").style.display = "";
		document.getElementById("rowAgencyContact").style.display = "";
		document.getElementById("rowAttyInfo").style.display = "";
	} else if (baltype == "P") {
		// show header, balances and atty info
		document.getElementById("divBalancesInfo").style.display = "";
		document.getElementById("rowAttyBalances").style.display = "";
		document.getElementById("rowBalancesDetail").style.display = "";
		document.getElementById("rowAttyInfo").style.display = "";
	} else {	// baltype == "Y"
		// show header and balance info only 
		document.getElementById("divBalancesInfo").style.display = "";
		document.getElementById("rowBalancesDetail").style.display = "";
	}
	if (!(init)) Changed();
}

function ChangedPhase()
{
	var val = document.getElementById('ord_home_phase').value;
	p = val.toLowerCase();
	if (p.indexOf("n/a") > -1) val = "(n/a)";
	if (p.indexOf("unk") > -1 || p.indexOf("ukn") > -1) val = "(Ukn)";
	val = val.substr(0,1).toUpperCase() + val.substr(1);
	document.getElementById('ord_home_phase').value = val; 
}

function ChangedPhone(ctlname)
{
	if (ctlname == undefined) return;
	var ctl = document.getElementById(ctlname);
	ctl.value = verifyPhone(ctl.value);
	Changed();
}

function ChangedPmt(fld)
{
	// Used when amount of advance payment from buyer changes.
	Changed();
	ctl = document.getElementById("ord_" + fld + "_pmt");
	ctl.value = NumFormat(NumFloat(ctl.value));
	
	var cam = "<?php echo $ord_cam;?>";
	if (fld == "asmt") {
		var low =  "<?php echo '' . $ca_asmt_reg_low;?>";
		var high = "<?php echo '' . $ca_asmt_reg_high;?>";
		var low =  NumFloat(low);
		var high = NumFloat(high);
		var pmt =  NumFloat(document.getElementById("ord_asmt_pmt").value);
		if (pmt < low || pmt > high) {
			var txt = "The regular assessment payment amount you entered is out of range for "
				+	"what is shown on CA Settings 3. ";
			if (low == high) {
				txt = txt + "It shows all owners pay $" + NumFormat(low, 2) + ". ";
			} else {
				txt = txt + "It shows the payments to be between $" + NumFormat(low, 2)
					+ " and $" + NumFormat(high, 2) + ". ";
			}
			txt = txt + "\n\nPlease verify the amount before continuing with this order. "
				+ "If CA Settings 3 is incorrect, you can avoid seeing this message "
				+ "again by updating it with the correct payment amounts.\n";
			alert(txt);
		}
	}
	if (fld == "spcl") {
		var low =  "<?php echo '' . $ca_fin_special_low;?>";
		var high = "<?php echo '' . $ca_fin_special_high;?>";
		var low =  NumFloat(low);
		var high = NumFloat(high);
		var pmt =  NumFloat(document.getElementById("ord_spcl_pmt").value);
		if (pmt < low || pmt > high) {
			var txt = "The Special Assessment payment amount you entered is out of range for "
				+	"what is shown on CA Settings 6. ";
			if (low == high) {
				txt = txt + "It shows all owners pay $" + NumFormat(low, 2) + ". ";
			} else {
				txt = txt + "It shows the payments to be between $" + NumFormat(low, 2)
					+ " and $" + NumFormat(high, 2) + ". ";
			}
			txt = txt + "\n\nPlease verify the amount before continuing with this order. "
				+ "If CA Settings 6 is incorrect, you can avoid seeing this message "
				+ "again by updating it with the correct payment amounts.\n";
			alert(txt);
		}
	}
}

function ChangedSellerExempt(init)
{
	if (init == undefined) init = false;
	
	var ctl = document.getElementById('ord_seller_units');
	var units = parseInt(ctl.value);
	if (isNaN(units)) units = 0;
	
	var cadata = parseInt("<?php echo $ca_units_nonprofit;?>");
	if (isNaN(cadata)) cadata = 0;
	
	var exempt = parseInt(document.getElementById('ord_seller_exempt').value);
	if (isNaN(exempt)) exempt = 0;
	
	var txt = '';
	
	if (exempt > cadata) {
		document.getElementById('ord_seller_exempt').value = cadata;
		exempt = cadata;
		if (!(init)) {
			txt = "The number of exempt homes/units you entered for the Seller exceeds the "
				+	"number for the entire association.  We adjusted the Seller's exempt "
				+	"homes/units accordingly.\n\n"
				+	"You must increase the number of exempt units on CA Settings 3 to enter "
				+	"a larger value.\n";
		}
	}
	
	if (exempt > units) {
		document.getElementById('ord_seller_exempt').value = units;
		if (!(init)) {
			txt += "\nThe number of the Seller's exempt units cannot exceed the Seller's total "
				+	"units. We adjusted the exempt units accordingly.\n";
		}
	}
	
	if (!(init)) {
		if (txt > '') alert(txt);
		Changed();	
	}
}


function ChangedSellerUnits(init)
{
	// If there are no conveyed homes, Fannie Mae div does not show but
	//	this is called on load to set values and hide that div.
	
	if (init == undefined) init = false;
	
	var cnv = "<?php echo $ca_units_conveyed;?>";
	var max = document.getElementById('ca_units_max_owned').value;
	if (cnv == 0 || max == "(n/a)") {
		RadioSet(document.adiApproveOrder['ord_home_declarant'], "Y");
		document.getElementById('ord_seller_units').value = "(n/a)";
		document.getElementById('uknSellerCk').checked = false;
		document.getElementById('ord_seller_exempt').value = "(n/a)";
		document.getElementById('uknExemptCk').checked = false;
		RadioSet(document.adiApproveOrder['ord_seller_current'], "A");
		document.getElementById('divSellerUnits').style.display = "none";
		return;
	}

	document.getElementById('divSellerUnits').style.display = "";
	var slr = document.getElementById('ord_seller_units').value;
	
	if (slr == "(ukn)") {
		document.getElementById('uknSellerCk').checked = true;
		document.getElementById('ord_seller_exempt').value = "(ukn)";
		document.getElementById('uknExemptCk').checked = true;
		RadioSet(document.adiApproveOrder['ord_seller_current'], "U");
		document.getElementById('ord_seller_exempt').readOnly = true;
		DisableAll(document.adiApproveOrder['ord_seller_current']);
		Changed();
		return;
	}
	
	slr = parseInt(slr); 
	// (n/a) and (ukn) are covered above. Any other non-numeric is invalid.
	if (isNaN(slr) || slr == 0) {
		if (!(init)) {
			alert("Please enter a value greater than zero for units owned by the seller. If "
				+ "unknown, check that box.");
		}
		document.getElementById('ord_seller_units').value = '';
		Changed();
		return;
	}
	
	if (max == "(ukn)") {
		// We cannot do other calculations.
		Changed();
		return;
	}
	
	var exm = document.getElementById('ord_seller_exempt').value;
	max = parseInt(max);
	cnv = parseInt(cnv);
	if (isNaN(max)) max = 0;
	if (isNaN(cnv)) cnv = 0;
	if (slr > max) {
		if (!(init)) {
			alert("The homes/units owned by this Seller cannot exceed the maximum "
				+ "number owned by any entity. We've adjusted the number owned by Seller "
				+ "accordingly.\n\n"
				+ "If the max number owned by a single entity is incorrect, click the "
				+ "link to the right of that field and correct the value on CA Settings 3.\n"
				+ "(Be sure to update the list of multiple owners while there.)");
		}
		document.getElementById('ord_seller_units').value = max;
		units = max;
		Changed();
	}
	
	if (exm == "(ukn)") {
		document.getElementById('uknExemptCk').checked = true;
		return;
	}
	exm = parseInt(document.getElementById('ord_seller_exempt').value);
	if (isNaN(exm)) {
		document.getElementById('ord_seller_exempt').value = 0;		
		exm = 0;
		Changed();
	}
	
	if (exm > slr) {
		document.getElement('ord_seller_exempt').value = slr;
		if (!(init)) {
			alert("Seller's exempt units cannot exceed units owned by the Seller. Adjusted "
				+ "the exempt units accordingly.");
		}
		Changed();
	}
	
	if (!(init)) Changed();	
}

function ChangedSettlement()
{
	var hold = RadioGet(document.adiApproveOrder['ord_advance_pmts']);
	
	if (RadioGet(document.adiApproveOrder["ord_closing_info"]) == "Y") {
		EnableAll(document.adiApproveOrder["ord_owner_balances"], "none", "Y");
		DisableAll(document.adiApproveOrder['ord_show_closing_msg'], "Y", "N");
		
		if (RadioGet(document.adiApproveOrder['ord_transfer']) == 'N') {
			RadioSet(document.adiApproveOrder['ord_advance_pmts'], "N");
			DisableAll(document.adiApproveOrder['ord_advance_pmts']);
		} else {
			RadioSet(document.adiApproveOrder['ord_advance_pmts'], "Y");
		}			
				
	} else {
		DisableAll(document.adiApproveOrder["ord_owner_balances"],"N", "N");
		EnableAll(document.adiApproveOrder['ord_show_closing_msg'], "none", "N");	
		RadioSet(document.adiApproveOrder['ord_advance_pmts'], "N");
		DisableAll(document.adiApproveOrder['ord_advance_pmts']);
	}
	
	if (!(hold = RadioGet(document.adiApproveOrder['ord_advance_pmts']))) {
		SubmitIt('');
	}
	
	ChangedOwnerBalances();
	ChangedShowNotes()
}

function ChangedShowNotes(init)
{
	if (init == undefined) init = false;
	if (!(init)) Changed();
	var show = RadioGet(document.adiApproveOrder['ord_show_closing_msg']);
	var clos = RadioGet(document.adiApproveOrder['ord_closing_info']);
	
	if (show == "N" && clos == "N") {
		document.getElementById('ord_proration_text').value = "";
		document.getElementById('ord_closing_msg').value = "";
		document.getElementById("divClosingMsgs").style.display = "none";
	} else {
		document.getElementById("divClosingMsgs").style.display = "";
		if (show == "N") {
			document.getElementById('ord_closing_msg').value = "";
			document.getElementById('closingMsg').style.display = "none";
		}
		if (clos == "N") {
			document.getElementById('prorationRow').value = '';
			document.getElementById('prorationRow').style.display = "none";
		} else {
			document.getElementById('prorationRow').style.display = "";
		}
	}		
}

function SetToday()
{
	var today = "<?php echo date('M j, Y', time());?>";
	document.getElementById('ord_balances_date').value = today;
}

function SubjectPhaseMessages()
{
	var fphasing = "<?php echo $lender_phasing;?>";
	var aphasing = "<?php echo $ca_const_phasing_type;?>";
	
	if (fphasing == "Y" && aphasing == "Y") {
//		if ($ca_const_phasing_type == "Y" && $lender_phasing == "Y") {
		// keep going
	} else {
		return;
	}
	
	f = new Array("planned", "completed", "conveyed", "declarant", "primary", "secondary",
			"owner", "investor", "assn_owned", "declarant_rented", "bldgs", "offsite");
	
	for (i=0; i<f.length; i++) {
		var myctl = document.getElementById('sp_' + f[i]);
		if (myctl == undefined) {
			alert("No field for " + f[i] + ". Advise Tech Support.");
			return;
			
		} else {
			document.getElementById('sp_' + f[i]).innerHTML = "";
		
			ctl1 = document.getElementById("subject_phase_" + f[i]);
			if (f[i] == "primary" || f[i] == "secondary") {
				ctl2 = document.getElementById("ca_units_" + f[i]);
			} else if (f[i] == "bldgs") {
				ctl2 = document.getElementById("ca_const_bldgs_qty");
			} else if (f[i] == "offsite") {
				ctl2 = document.getElementById("ca_units_off_site_mail");
			} else {
				ctl2 = document.getElementById("ca_units_" + f[i] + "_res");
			}
			val = ctl1.value;
			
			var tst = val.toLowerCase();
			if (tst == "n/a") {
				val = "(n/a)";
				ctl1.value = val;
			}		
			tst = tst.substr(0,3);
			if (tst == "ukn" || tst == "(uk" || tst == "(un" || tst == "unk") {
				val = "(Ukn)";
				ctl1.value = val;
			}
			
			if (isNaN(parseInt(val))) val = 0;
			else val = parseInt(val);
			
			eval("var " + f[i] + " = val");
	
			if (val > ctl2.value) {
				var msgtext = "&larr;&nbsp;Should not exceed project";
				if (f[i] == "bldgs") msgtext += " buildings.";
				else msgtext += " units.";
				document.getElementById('sp_' + f[i]).innerHTML = msgtext;
			}	
		}
	}
	
	owner = primary + secondary;
	document.getElementById('subject_phase_owner').value = owner;
	
	if (completed > planned && document.getElementById('sp_completed').innerHTML == "") {
		document.getElementById('sp_completed').innerHTML = "&larr;&nbsp;Should not exceed planned units.";
	}
		
	if (conveyed > completed && document.getElementById('sp_conveyed').innerHTML == "") {
		document.getElementById('sp_conveyed').innerHTML = "&larr;&nbsp;Should not exceed completed units.";
	}
	
	if (declarant > completed && document.getElementById('sp_declarant').innerHTML == "") {
		document.getElementById('sp_declarant').innerHTML = "&larr;&nbsp;Should not exceed completed units.";
	}
	
	if (primary > conveyed && document.getElementById('sp_primary').innerHTML == "") {
		document.getElementById('sp_primary').innerHTML = "&larr;&nbsp;Should not exceed conveyed units.";
	}
		
	if (secondary > conveyed && document.getElementById('sp_secondary').innerHTML == "") {
		document.getElementById('sp_secondary').innerHTML = "&larr;&nbsp;Should not exceed conveyed units.";
	}
		
	if (owner > conveyed && document.getElementById('sp_owner').innerHTML == "") {
		document.getElementById('sp_owner').innerHTML = "&larr;&nbsp;Should not exceed conveyed units.";
	}
	
	if ((owner + investor + assn_owned) > conveyed && document.getElementById('sp_investor').innerHTML == "") {
		document.getElementById('sp_investor').innerHTML = 
			"&larr;&nbsp;Owner + rented + assn > conveyed.";
	}
	
	if ((declarant + conveyed) > completed && document.getElementById('sp_declarant').innerHTML == "") {
		document.getElementById('sp_declarant').innerHTML = 
			"&larr;&nbsp;Declarant owned + conveyed > completed.";
	}

	if (declarant_rented > declarant && document.getElementById('sp_declarant_rented').innerHTML == "") {
		document.getElementById('sp_declarant_rented').innerHTML = 
			"&larr;&nbsp;Should not exceed declarant owned.";
	}
	
	var mytotal = owner + investor;
	if (!(mytotal == conveyed) && document.getElementById('sp_conveyed').innerHTML == "") {
		document.getElementById('sp_conveyed').innerHTML = "The conveyed unit counts do not total properly.";	
	}
}

function ChangedSpcl(ctlname, fmt)
{
	if (ctlname == undefined) {
		alert("ChangedSpcl: Undefined control.");
		return;
	}
	if (fmt == undefined) {
		alert("ChangedSpcl: Undefined format.");
		return;
	}
	if (!(ctlname > '')) {
		alert("ChangedSpcl: No control name.");
		return;
	}

	// no need to test text fields unless for subject_phase.
	if (fmt == "TM" || fmt == "TL") return;
	if (fmt == "TS" && !(ctlname.substr(0, 13) == "subject_phase")) return; 
	
	var ctl = document.getElementById(ctlname);
	var val = ctl.value;
		
	var tst = val.toLowerCase();
	if (tst == "n/a") val = "(n/a)";
	tst = tst.substr(0,3);
	if (tst == "ukn" || tst == "(uk" || tst == "(un" || tst == "unk") val = "(Ukn)";
	
	if (!(NumTest(val))) {
		ctl.value = val;
		return;
	}
	
	val = NumPrep(val);
	val = NumFloat(val);
	
	if (fmt == "D") 		val = "$" + NumFormat(val, 2);
	else if (fmt == "I") 	val = NumFormat(val, 0);
	else if (fmt == "P")	val = NumFormat(val, 2) + "%";
	else if (fmt == "N1")	val = NumFormat(val, 1);
	else if (fmt == "N2")	val = NumFormat(val, 2);
	else if (fmt == "N3")	val = NumFormat(val, 3);
	
	ctl.value = val;	
}

function ChangedText(fld)
{
	// used when one of the non-payment, non-balance text fields is changed.
	ctl = document.getElementById(fld);
	if (ctl == undefined) {
		alert("ChangedText: No such field as '" + fld + "'.");
	} else {
		ctl.value = ctl.value.replace('"', "'");
	}
	Changed();
}

function ChangedXfer()
{
	Changed();
	var xfer = RadioGet(document.adiApproveOrder['ord_transfer']);
	if (xfer == "N") {
		document.getElementById('ord_asmt_num').value = 0;
		document.getElementById('ord_spcl_num').value = 0;
		document.getElementById('ord_mstr_num').value = 0;
		document.getElementById('ord_addl_num').value = 0;
		document.getElementById('ord_park_num').value = 0;
		document.getElementById('ord_other_num').value = 0;
		document.getElementById('ord_capital_amt').value = 0;
		document.getElementById('ord_deposit_amt').value = 0;
		document.getElementById('ord_fixed_amt').value = 0;
		document.getElementById('ord_exit1_amt').value = 0;
		document.getElementById('ord_exit2_amt').value = 0;
		document.getElementById('ord_exit3_amt').value = 0;
		document.getElementById('ord_exit4_amt').value = 0;
		document.getElementById('ord_admin_xfer_amt').value = 0;
		document.getElementById('ord_capital_desc').value = "(n/a)";
		document.getElementById('ord_deposit_desc').value = "(n/a)";
		document.getElementById('ord_fixed_desc').value = "(n/a)";
		document.getElementById('ord_exit1_desc').value = "(n/a)";
		document.getElementById('ord_exit2_desc').value = "(n/a)";
		document.getElementById('ord_exit3_desc').value = "(n/a)";
		document.getElementById('ord_exit4_desc').value = "(n/a)";
		document.getElementById('ord_admin_xfer_payee').value = "";
		RadioSet(document.adiApproveOrder['ord_advance_pmts'], "N");
	}

	SubmitIt('');
}

function ClickedExempt(init)
{
	if (init == undefined) init = false;
	
	// checkbox is only visible if seller units is number > 0
	if (document.getElementById('uknExemptCk').checked == true) {
		document.getElementById('ord_seller_exempt').value = "(ukn)";
		document.getElementById('ord_seller_exempt').readOnly = true;
	} else {
		if (!(init)) document.getElementById('ord_seller_exempt').value = "";
		document.getElementById('ord_seller_exempt').readOnly = false;
	}
}

function ClickedSeller(init)
{
	if (init == undefined) init = false;
	
	// checkbox is always visible
	if (document.getElementById('uknSellerCk').checked == true) {
		document.getElementById('ord_seller_units').value = "(ukn)";
		document.getElementById('ord_seller_exempt').value = "(ukn)";
		document.getElementById('uknExemptCk').checked = true;
		RadioSet(document.adiApproveOrder['ord_seller_current'], "U");
		
		document.getElementById('ord_seller_units').readOnly = true;
		document.getElementById('ord_seller_exempt').readOnly = true;
		document.getElementById('uknExemptCk').readOnly = true;
		document.getElementById('ord_seller_ukn').style.display = '';
		document.getElementById('ord_seller_na').style.display = 'none';
		DisableAll(document.adiApproveOrder['ord_seller_current']);
		
	} else {
		if (!(init)) document.getElementById('ord_seller_units').value = "";
		document.getElementById('ord_seller_units').readOnly = false;
		document.getElementById('uknExemptCk').readOnly = false;
		document.getElementById('ord_seller_ukn').style.display = '';
		document.getElementById('ord_seller_na').style.display = 'none';
		EnableAll(document.adiApproveOrder['ord_seller_current']);
		
		if (document.getElementById('ord_seller_exempt').value == "(ukn)") {
			document.getElementById('ord_seller_exempt').readOnly = true;
		} else {
			document.getElementById('ord_seller_exempt').readOnly = false;
		}
	}
	Changed();
}

function MoveFocus(fld)
{
	document.getElementById(fld).focus();
}

function NextCell(fld)
{
	// focus on the next active field down when user clicks on a total field.
	// The value passed is the total field's "_pmt" field, not the total field itself.
	
	if (fld == undefined) {
		document.getElementById('ord_admin_xfer_amt').focus();
		return;	
	}
	
	// load array with list of possible destinations, in order.
	a = new Array();
	var i = 0;
	a[i] = 'ord_asmt_pmt';
	if (!(document.getElementById('rowSpclAdv').style.display == 'none')) {
		i++; 
		a[i] = 'ord_spcl_pmt';
	}	
	if (!(document.getElementById('rowMstrAdv').style.display == 'none')) {
		i++; 
		a[i] = 'ord_mstr_pmt';
	}	
	if (!(document.getElementById('rowAddlAdv').style.display == 'none')) {
		i++; 
		a[i] = 'ord_addl_pmt';
	}	
	if (!(document.getElementById('rowParkAdv').style.display == 'none')) {
		i++; 
		a[i] = 'ord_park_pmt';
	}	
	if (!(document.getElementById('rowOtherAdv').style.display == 'none')) {
		i++; 
		a[i] = 'ord_other_pmt';
	}	
	if (!(document.getElementById('rowCapAdv').style.display == 'none')) {
		i++; 
		a[i] = 'ord_capital_amt';
	}	
	if (!(document.getElementById('rowDepositAdv').style.display == 'none')) {
		i++; 
		a[i] = 'ord_deposit_amt';
	}	
	if (!(document.getElementById('rowFixedAdv').style.display == 'none')) {
		i++; 
		a[i] = 'ord_fixed_amt';
	}	
	i++; 
	a[i] = 'ord_admin_xfer_amt';
	
	// locate the calling field in the list, then
	//	focus on the NEXT field in the list and get out.
	for (i=0; i < a.length; i++) {
		if (fld == a[i]) {
			document.getElementById(a[i+1]).focus();
			return;
		}
	}

}

function PhaseFacilitiesComplete()
{
	var valYN = RadioGet(document.adiApproveOrder['subject_phase_facilities_completeYN']);
	var valtxt= document.getElementById('subject_phase_facilities_complete').value;
	if (valYN == "Yes") {
		document.getElementById('subject_phase_facilities_complete').value = "All are complete.";
	} else if (valtxt == "All are complete." || valtxt == "(n/a)") {
		document.getElementById('subject_phase_facilities_complete').value = "";
	}
	Changed();	
}

function Recalc(fld)
{
	Changed();
	var amtctl = document.getElementById('ord_' + fld + '_pmt');
	
	// get values of changed field.
	var num = document.getElementById('ord_' + fld + '_num').value;
	var amt = document.getElementById('ord_' + fld + '_pmt').value;
	var int = document.getElementById('ord_' + fld + '_int').value;
	
	// update dollars field.
	var txt = NumFormat(NumFloat(amt));
	document.getElementById('ord_' + fld + '_pmt').value = txt;
	
	// update subtotal.
	var numamt = NumFloat(txt);
	var numnum = parseInt(num);	
	var subt = Math.round(numnum * numamt * 100) / 100;

	document.getElementById("ord_" + fld + "_total").value = NumFormat(NumFloat(subt));
	
	var cam = "<?php echo $ord_cam;?>";
	if (fld == "asmt") {
		var low =  "<?php echo '' . $ca_asmt_reg_low;?>";
		var high = "<?php echo '' . $ca_asmt_reg_high;?>";
		var low =  NumFloat(low);
		var high = NumFloat(high);
		var pmt =  NumFloat(document.getElementById("ord_asmt_pmt").value);
		if (pmt < low || pmt > high) {
			amtctl.style.backgroundColor = "mistyrose";			
			var txt = "The regular assessment payment amount you entered is out of range for "
				+	"what is shown on CA Settings 3. ";
			if (low == high) {
				txt = txt + "It shows all owners pay $" + NumFormat(low, 2) + ". ";
			} else {
				txt = txt + "It shows the payments to be between $" + NumFormat(low, 2)
					+ " and $" + NumFormat(high, 2) + ". ";
			}
			txt = txt + "\n\nPlease verify the amount before continuing with this order. "
				+ "If CA Settings 3 is incorrect, you can avoid seeing this message "
				+ "again by updating it with the correct payment amounts.\n";
			alert(txt);
		} else {
			amtctl.style.backgroundColor = "white";
		}
	} else if (fld == "spcl") {
		var low =  "<?php echo '' . $ca_fin_special_low;?>";
		var high = "<?php echo '' . $ca_fin_special_high;?>";
		var low =  NumFloat(low);
		var high = NumFloat(high);
		var pmt =  NumFloat(document.getElementById("ord_spcl_pmt").value);
		if (pmt < low || pmt > high) {
			amtctl.style.backgroundColor = "mistyrose";			
			var txt = "The Special Assessment payment amount you entered is out of range for "
				+	"what is shown on CA Settings 6. ";
			if (low == high) {
				txt = txt + "It shows all owners pay $" + NumFormat(low, 2) + ". ";
			} else {
				txt = txt + "It shows the payments to be between $" + NumFormat(low, 2)
					+ " and $" + NumFormat(high, 2) + ". ";
			}
			txt = txt + "\n\nPlease verify the amount before continuing with this order. "
				+ "If CA Settings 6 is incorrect, you can avoid seeing this message "
				+ "again by updating it with the correct payment amounts.\n";
			alert(txt);
		} else {
			amtctl.style.backgroundColor = "white";
		}
	} else {
		amtca = document.getElementById('ca_closing_' + fld + '_pmt').value;
		amt = NumFloat(amt);
		if (amtca > 0 && !(amtca == amt)) amtctl.style.backgroundColor = "mistyrose";
		else amtctl.style.backgroundColor = "white";
	}
	
	if (!(subt == 0) && (int == "X" || int == "N")) {
		alert("Please select a collection cycle for this payment, as well.");
	}
	
	ChangedAdv('ord_' + fld + "_total");
}

function ReloadBalances()
{
	// This reloads the balances from the Home table and exit fees from ca8.
	Changed();
	SubmitIt('balances');
}

function ReloadDefaults()
{
	// This reloads the CA Defaults AND the balances.
	Changed();
	document.getElementById('gotopmts').value = 'Y';
	SubmitIt('defaults');
}

function ReloadHomeSettings()
{
	// Loads Interval and Payment Amount from Home record.
	Changed();
	document.getElementById('gotopmts').value = 'Y';
	SubmitIt('homedata');
}

function ShowHideLates(init)
{
	document.getElementById('finesBalRow').style.display = "";
	document.getElementById('lateBalRow').style.display = "";
	document.getElementById('interestBalRow').style.display = "";
	document.getElementById('demandBalRow').style.display = "";
	document.getElementById('attyBalRow').style.display = "";
	
	var bal = 0;
	bal = bal + NumberFromString(document.getElementById('ord_fines_bal').value);
	bal = bal + NumberFromString(document.getElementById('ord_late_fees_bal').value);
	bal = bal + NumberFromString(document.getElementById('ord_interest_bal').value);
	bal = bal + NumberFromString(document.getElementById('ord_demand_fees_bal').value);
	bal = bal + NumberFromString(document.getElementById('ord_atty_fees_bal').value);
	
	if (bal > 0 && document.getElementById('showLates').checked == false) {
		if (!(init)) {
			alert("You cannot hide these balances if all are not zero.");
		}
		document.getElementById('showLates').checked = true;
		return;
	}
		
	if (document.getElementById('showLates').checked == false) {
		document.getElementById('finesBalRow').style.display = "none";
		document.getElementById('lateBalRow').style.display = "none";
		document.getElementById('interestBalRow').style.display ="none";
		document.getElementById('demandBalRow').style.display = "none";
		document.getElementById('attyBalRow').style.display = "none";
	}
}
		
function SpecialFieldsDefaults()
{
	var phased = "<?php echo $lender_phasing;?>";
	
	var txt = "ARE YOU SURE?\n\n"
			+ "If you click OK, all of the Lender Special Fields";
	if (phased == 'Y') txt = txt + ", except the subject phase unit counts,";
	txt = txt + " will be reset to their default values.\n\n"
			+ "Click Cancel to keep the current values.";
	if (confirm(txt)) SubmitIt('specials');
}

function ClearSubjectPhaseData()
{
	var txt = "ARE YOU SURE?\n\n"
			+ "If you click OK, all of the Subject Phase data fields "
			+ " will be cleared.\n\n"
			+ "Click Cancel to keep the current values.";
	if (confirm(txt)) SubmitIt('subjectphase');
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
//	EnableAllControls(document.adiApproveOrder);
	document.getElementById('action').value = actn;
	document.adiApproveOrder.submit();
}

function UpdateHome(ReturnToPayments)
{
	if (ReturnToPayments == undefined) ReturnToPayments = '';
	if (document.getElementById("changed").value == "Y") {
		var msg = "You have unsaved changes.  If you want to save them, click 'Cancel' here, then "
				+ "'Save & Stay' at the bottom, THEN click the link again.\n\n"
				+ "To abort your changes and go directly to the home information page, click 'OK'.";
		if (!(confirm(msg))) {
			return;
		}
	}
	document.getElementById('gotopmts').value = ReturnToPayments;
	
	SubmitIt('homeinfo');
}

function ViewInspection(id)
{
	if (id == undefined) id = "<?php echo $home_insp_link;?>";
	var num = parseInt(id);
	if (num > 0) {
		SubmitIt('inspinfo');
	} else {
		alert("Inspection data is unavailable.");
	}
}

function ViewLender()
{
	var rand = Math.floor((Math.random() * 1000) + 1);
	url = "../samples/<?php echo $lender_file;?>?r=" + rand;
	var opt = "status=0, menubar=1, toolbar=0, width=800, height=750, "
			+ "scrollbars=1, resizable=1";
	window.open (url, "blanklender" + rand, opt);
}

function ZeroBalances()
{
	document.getElementById('ord_asmt_bal').value = "0.00";
	document.getElementById('ord_spcl_bal').value = "0.00";
	document.getElementById('ord_mstr_bal').value = "0.00";
	document.getElementById('ord_addl_bal').value = "0.00";
	document.getElementById('ord_park_bal').value = "0.00";
	document.getElementById('ord_other_bal').value = "0.00";
	document.getElementById('ord_fines_bal').value = "0.00";
	document.getElementById('ord_late_fees_bal').value = "0.00";
	document.getElementById('ord_atty_fees_bal').value = "0.00";
	document.getElementById('ord_interest_bal').value = "0.00";
	document.getElementById('ord_demand_fees_bal').value = "0.00";
	document.getElementById('ord_exit1_amt').value = "0.00";
	document.getElementById('ord_exit2_amt').value = "0.00";
	document.getElementById('ord_exit3_amt').value = "0.00";
	document.getElementById('ord_exit4_amt').value = "0.00";
	document.getElementById('ord_due_from_seller').value = "0.00";
	
	var monthNames = [
	  "Jan", "Feb", "Mar","Apr", "May", "Jun", "Jul",
	  "Aug", "Sep", "Oct", "Nov", "Dec"
	];
	var date = new Date();
	var day = date.getDate();
	var monthIndex = date.getMonth();
	var year = date.getFullYear();
	document.getElementById('ord_balances_date').value = 
		monthNames[monthIndex] + " " + day + ", " + year;
}

// var baltype = "<?php echo $ord_owner_balances;?>";
// alert(baltype);

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	input[type=text].totls {
		background-color:aqua;
		text-align:right
	}
	td { border: 1px solid; padding-left:5px; padding-right:5px; padding-bottom:2px; padding-top:2px }
	td.tdarial { font-size:80%; font-family:Arial, Helvetica, sans-serif }
	
	table.header { border-style:none; margin-top:5px }
	table.header td { padding:0px; border-style: none }
	table.embedded { width:100%; border-style:none }
	table.embedded td { border-style:solid; border-width:1px; border-bottom-color:silver; 
		border-left-color:#333333; border-right-color:silver; border-top-color:#333333 
	}
</style>

</head>
<body>
<div class="container">
<form name="adiApproveOrder" action="adiApproveOrder.php" method="POST"
	onsubmit=EnableAllControls(document.adiApproveOrder) >
<?php
	if ($useraction == "Approve") PageHeader("Approve Order"); 
	else PageHeader("Submit Order");
	
	if (strlen($err) > 0) {
		$err2 = str_replace("<br>", "  ", $err);
		trigger_error($err2);		
		
		$echo = '<br>' . $err . '<br><br>'; ?>
		<a href="javascript: window.location.replace('adiMain.php')">Main Menu</a><?php
		die();
		exit;
	}
?>

<input type="hidden" name="action" 				id="action" 			value="<?php echo $action;?>">
<input type="hidden" name="useraction"			id="useraction" 		value="<?php echo $useraction;?>">
<input type="hidden" name="changed"				id="changed"	 		value="<?php echo $changed;?>">
<input type="hidden" name="capage"				id="capage"				value="">
<input type="hidden" name="anchor"				id="anchor"				value="">
<input type="hidden" name="warning_shown"		id="warning_shown"		value="<?php echo $warning_shown;?>">
<input type="hidden" name="ca_warning"			id="ca_warning"			value="<?php echo $ca_warning;?>">
<input type="hidden" name="oldest_update"		id="oldest_update"		value="<?php echo $oldest_update;?>">
<input type="hidden" name="oldest_msg"			id="oldest_msg"			value="<?php echo $oldest_msg;?>">
 
<input type="hidden" name="ord_number"			id="ord_number"			value="<?php echo $ord_number;?>">
<input type="hidden" name="ord_cam"				id="ord_cam"			value="<?php echo $ord_cam;?>">
<input type="hidden" name="ord_ca"				id="ord_ca"				value="<?php echo $ord_ca;?>">
<input type="hidden" name="ord_prod_id"			id="ord_prod_id"		value="<?php echo $ord_prod_id;?>">
<input type="hidden" name="ord_buyer_name"		id="ord_buyer_name"		value="<?php echo $ord_buyer_name;?>">
<input type="hidden" name="ord_home"			id="ord_home"			value="<?php echo $ord_home;?>">
<input type="hidden" name="ord_home_acct"		id="ord_home_acct"		value="<?php echo $ord_home_acct;?>">
<input type="hidden" name="ord_home_owner"		id="ord_home_owner" 	value="<?php echo $ord_home_owner;?>">
<input type="hidden" name="ord_home_house"		id="ord_home_house" 	value="<?php echo $ord_home_house;?>">
<input type="hidden" name="ord_home_street"		id="ord_home_street" 	value="<?php echo $ord_home_street;?>">
<input type="hidden" name="ord_home_unit"		id="ord_home_unit" 		value="<?php echo $ord_home_unit;?>">
<input type="hidden" name="ord_home_city"		id="ord_home_city" 		value="<?php echo $ord_home_city;?>">
<input type="hidden" name="ord_home_state"		id="ord_home_state" 	value="<?php echo $ord_home_state;?>">
<input type="hidden" name="ord_home_zip"		id="ord_home_zip" 		value="<?php echo $ord_home_zip;?>">
<input type="hidden" name="ord_inspect"			id="ord_inspect" 		value="<?php echo $ord_inspect;?>">
<input type="hidden" name="ord_inspect_id"		id="ord_inspect_id"		value="<?php echo $ord_inspect_id;?>">
<input type="hidden" name="ord_defaults_loaded" id="ord_defaults_loaded" 
	value="<?php echo $ord_defaults_loaded;?>">
<input type="hidden" name="ord_report_type"		id="ord_report_type"	value="<?php echo $ord_report_type;?>">
<input type="hidden" name="ord_report_form"		id="ord_report_form"	value="<?php echo $ord_report_form;?>">
<input type="hidden" name="ord_report_version"	id="ord_report_version"	value="<?php echo $ord_report_version;?>">
<input type="hidden" name="ord_update_for"		id="ord_update_for"		value="<?php echo $ord_update_for;?>">
<input type="hidden" name="ord_adden_id"		id="ord_adden_id"		value="<?php echo $ord_adden_id;?>">
<input type="hidden" name="ord_lender_id"		id="ord_lender_id"		value="<?php echo $ord_lender_id;?>">
<input type="hidden" name="ord_misc_id"			id="ord_misc_id"		value="<?php echo $ord_misc_id;?>">
<input type="hidden" name="ord_status"			id="ord_status"			value="<?php echo $ord_status;?>">

<input type="hidden" name="ord_rqstr_id"		id="ord_rqstr_id"		value="<?php echo $ord_rqstr_id;?>">
<input type="hidden" name="ord_rqstr_name"		id="ord_rqstr_name"		value="<?php echo $ord_rqstr_name;?>">
<input type="hidden" name="ord_rqstr_company"	id="ord_rqstr_company"	value="<?php echo $ord_rqstr_company;?>">
<input type="hidden" name="ord_rqstr_phone"		id="ord_rqstr_phone"	value="<?php echo $ord_rqstr_phone;?>">
<input type="hidden" name="ord_rqstr_email"		id="ord_rqstr_email"	value="<?php echo $ord_rqstr_email;?>">
<input type="hidden" name="ord_entered_time"	id="ord_entered_time"	value="<?php echo $ord_entered_time;?>">
<input type="hidden" name="ord_delivered_time"	id="ord_delivered_time"	value="<?php echo $ord_delivered_time;?>">

<input type="hidden" name="ord_lender_spcl_data" id="ord_lender_spcl_data"
	value="<?php echo $ord_lender_spcl_data;?>">
	
<input type="hidden" name="rpt_error"			id="rpt_error"			value="">
<input type="hidden" name="home_ev_charging"	id="home_ev_charging"	
	value="<?php echo $home_ev_charging;?>">

<input type="hidden" name="home_id" 		id="home_id" 		value="<?php echo $home_id;?>")>
<input type="hidden" name="home_declarant" 	id="home_declarant" value="<?php echo $home_declarant;?>")>
<input type="hidden" name="home_insp_link" 	id="home_insp_link" value="<?php echo $home_insp_link;?>")>
<input type="hidden" name="home_blocked" 	id="home_blocked" 	value="<?php echo $home_blocked;?>")>
<input type="hidden" name="home_last_update" id="home_last_update" value="<?php echo $home_last_update;?>")>
<input type="hidden" name="home_insp_date" 	id="home_insp_date" value="<?php echo $home_insp_date;?>")>
<input type="hidden" name="home_collection" id="home_collection" value="<?php echo $home_collection;?>")>
<input type="hidden" name="home__lien" 		id="home_lien" 		value="<?php echo $home_lien;?>")>
<input type="hidden" name="home_foreclosure" id="home_foreclosure" value="<?php echo $home_foreclosure;?>")>
<input type="hidden" name="home_ccr_vio" 	id="home_ccr_vio" 	value="<?php echo $home_ccr_vio;?>")>
<input type="hidden" name="home_ev_charging" id="home_ev_charging"	
	value="<?php echo $home_ev_charging;?>">
	
<!-- These are here so that JavaScript can use them. -->
<input type="hidden" name="ca_closing_asmt_pmt"	id="ca_closing_asmt_pmt" value="<?php echo $ca_closing_asmt_pmt;?>">
<input type="hidden" name="ca_closing_spcl_pmt"	id="ca_closing_spcl_pmt" value="<?php echo $ca_closing_spcl_pmt;?>">
<input type="hidden" name="ca_closing_mstr_pmt"	id="ca_closing_mstr_pmt" value="<?php echo $ca_closing_mstr_pmt;?>">
<input type="hidden" name="ca_closing_addl_pmt"	id="ca_closing_addl_pmt" value="<?php echo $ca_closing_addl_pmt;?>">
<input type="hidden" name="ca_closing_park_pmt"	id="ca_closing_park_pmt" value="<?php echo $ca_closing_park_pmt;?>">
<input type="hidden" name="ca_closing_other_pmt" id="ca_closing_other_pmt" value="<?php echo $ca_closing_other_pmt;?>">

<?php
/* HIDDEN FIELDS
	
	Field home_phase is always somewhere on this page.  It is hidden here if
		(1) The order is not a lender form, defaulted to its current value, or
		(2) The project is not subject to phasing, defaulted to "(n/a)". 
	Otherwise, it is shown either
		(1) With subject phase info if the Automated Lender Form has phasing info, or
		(2) With the home info.
		
	Possible values for ca_const_phasing_type are "Y", "N" and "C" (contact developer).
	Show the fields unless it is "N". If "N" and lender report, make home_phase.
*/

if ($ord_report_type != "Lender") { ?>
	    <input type="hidden" name="ord_home_phase" 	id="ord_home_phase" 
	    	value="<?php echo $ord_home_phase;?>" /><?php
} ?>
	    	
<table class="header" style="width:100%">
    <tr>
 <!--       <td style="width: 5px">&nbsp;</td> -->
    	<td>
        	<table style="border-style:none; width:75%">
            	<tr>
                    <td style="height:21px; width:150px; padding-bottom:5px">Order Number:</td>
                    <td style="height: 21px; padding-bottom:5px">
                    	<b><?php echo $ord_number;?></b>&nbsp;&nbsp;<span style="font-size:80%"><?php
                        if ($ord_report_version > 0) {
							echo '(Creating version ' . ($ord_report_version + 1) . ')';
						} else {
							echo '(First approval.)';
						} ?></span>
                    </td>
                </tr>
                <tr>
                    <td style="padding-bottom:5px">Report Type:</td>
                    <td style="padding-bottom:5px"><b><?php echo $report_name;?></b></td>
                </tr>
                
            <?php
                if ($ord_home_acct > '') {	?>
                    <tr>
                        <td style="padding-bottom:5px">Account Number:&emsp;</td>
                        <td style="padding-bottom:5px"><b><?php echo $ord_home_acct;?></b></td>
                    </tr>
            <?php
                }	?>
            <?php
                if ($ord_home_owner > '') {	?>
                    <tr>
                        <td style="padding-bottom:5px">Current Owner(s):&emsp;</td>
                        <td style="padding-bottom:5px"><b><?php echo $ord_home_owner;?></b></td>
                    </tr>
            <?php
                }	?>

                <tr>
                    <td style="padding-bottom:5px">Association:</td>
                    <td style="padding-bottom:5px"><b><?php echo $ca_name;?></b></td>
                </tr>
                <tr>
                    <td style="padding-bottom:5px">Home Address:</td>
                    <td style="padding-bottom:5px"><b><?php echo $addr . ", " . $csz;?></b>
                </tr>
                <tr>
                	<td>
                		Order Notes:
                	</td>
					<td>
						(Order Notes are <u>not</u> printed on the report.)                 
					</td>
				</tr>
            </table>
        </td>
        <td style="vertical-align: top">
        	<table style="border-style:none; float:right">
            	<tr><td style="padding-bottom:5px">
            		<a href="javascript: SubmitIt('cancel')">Back</a>
            	</td></tr>
            	<tr id="listlink"><td style="padding-bottom:5px">
            		<a href="javascript: SubmitIt('list')">Orders List</a>
            	</td></tr>
                <tr><td>
                	<a href="javascript: SubmitIt('main')">Main Menu</a>
                </td></tr><?php
                if ($_SESSION['sn_user_id'] == 3) { ?>
                	<tr><td style="padding-top:25px">
                		<a href="javascript: SubmitIt('continue')">Process</a>
                	</td></tr>
					<tr><td style="padding-top:5px">
                		<a href="javascript: SubmitIt('saveonly')">Save Only</a>
					</td></tr><?php
                } ?>
            </table>
        </td>
    </tr>
	<tr>
		<td colspan="2" style="padding-top:5px; padding-bottom:0px">
			<textarea name="ord_notes" id="ord_notes" onchange="ChangedText('ord_notes')" 
				rows="4" cols="135"><?php echo $ord_notes;?></textarea>
		</td>
	</tr>
   
<?php if ($home_blocked == "Y") {  ?>
    <tr>    
        <td colspan="3" style="text-align: center">
            <span style="color: #FF0000"><b>Note! This home is blocked from public ordering.</b></span>
        </td>
    </tr>
<?php } ?>
    
<?php 
	if ($ord_report_type == "CADocs") { ?>
	<tr>
		<td colspan="3" style="text-align:center; font-weight:bold; padding-top:10px">
		Verify that association and home shown above are correct, then click Save &amp; Continue. 
		</td>
	</tr><?php
	} 
	if ($oldest_msg > '') { ?>
	<tr>
		<td colspan="3" style="text-align:center; padding-top:10px; padding-bottom:0px">
			<span class="warningmed"><?php	echo $oldest_msg;?></span><br>
			<b><a href="javascript: CASettings('review')">Review Association Settings</a></b>
		</td>
	</tr><?php
	} ?>
	
    <tr>
        <td colspan="3" style="text-align: right; padding-top:0px; padding-bottom:1px">
        	<span style="font-size: 75%; color: #666666">&nbsp;<?php	
        		echo $ord . "&nbsp;&nbsp;" . $ord_cam . "&nbsp;&nbsp;" . $ord_ca . "&nbsp;&nbsp;" 
				. $ord_prod_id . "&nbsp;&nbsp;" . $ord_home . "&nbsp;&nbsp;" . $ord_lender_id;?>
			</span>
        </td>
    </tr>
</table>

<?php 
if ($ca_warning > '') { ?>   
	<table style="width: 100%; border: 2px solid">
	    <tr>
	        <td style="width: 200px; height: 30px; text-align: center"><b>Special Handling</b></td>
	        <td><?php echo $ca_warning;?></td>
	    </tr>
	</table>
	<br>
<?php	
} ?>


<div id="divReportInfo" style="width:100%">

<table style="width:100%; border:2px solid">
	<tr>
    	<td colspan="5" style="text-align: center">
        	<span style="font-size: larger; color: #0033FF"><b>Report Information</b></span>
        </td>
    </tr>
    <tr id="loaninfoRow">
    	<td style="width: 200px; text-align: center"><b>Closing Date &amp;<br><?php
    		if ($ord_report_type == "Lender") echo 'Loan'; else echo 'Escrow';?>&nbsp;Number</b>
        </td>
        <td style="text-align: center">Anticipated Closing Date:<br>
        	<span style="font-size:80%">(If available.)</span>
        </td>
        <td style="text-align: center">
        	<input type="text" name="ord_closing_date" id="ord_closing_date" style="text-align:center"
            	onchange="ChangedText('ord_closing_date')" value="<?php 
					if (GoodDate($ord_closing_date)) echo date("m/d/Y", strtotime($ord_closing_date));
					else echo '';?>" />
        </td>
        <td style="text-align: center"><?php 
			if ($ord_report_type == "Lender") echo 'Loan'; else echo 'Escrow';?>&nbsp;Number:<br>
          		<span style="font-size:80%">(If available.)</span>
        </td>
        <td style="text-align: center">
        	<input type="text" name="ord_escrow_num" id="ord_escrow_num" style="text-align:center" 
            	onchange="ChangedText('ord_escrow_num')" value="<?php echo $ord_escrow_num;?>" />			
        </td>
    </tr>
	
    <tr id="sellerRow">
        <td style="width:200px; height:35px; text-align:center"><b>Seller Name(s)</b></td>
        <td colspan="1" style="text-align:center">
            <input type="text" name="ord_seller_name" id="ord_seller_name" 
            	style="width:95%"
                value="<?php echo $ord_seller_name;?>" onchange="Changed()" />
        </td>
        <td style="text-align:center; font-weight:bold">
        	Buyer Names(s)
        </td>
        <td colspan="2" style="text-align:left"><?php
            if (!$ord_buyer_name > '') echo "(No buyer was provided.)";
            else echo $ord_buyer_name;?>
        </td>
    </tr>

<?php
	if ($lend_needed) { 
		if ($ord_lender_id == 0) {
			$txt1 = "a Manually-Completed";
			$txt2 = $uploads_bank;
		} else {
			$txt1 = "an Automated";
			$txt2 = $lender_name;
		} ?>
        <tr>
            <td colspan="2" style="height:30px; text-align:center">
            	This order includes <?php echo $txt1;?> Lender Form.
            </td>
            <td style="text-align:center">
            	<?php if ($txt2 == '') echo "(unknown institution)"; else echo $txt2;?>
            </td>
			<td colspan="2" style="text-align:center">
				<?php echo $lender_form;?>
			</td>
		</tr>

	<?php 
		if($ord_lender_id == 0) { ?>
		<tr>
            <td colspan="5" style="text-align:center"><?php
				if (!$blank_there) { 
					?><span style="color:red"><b>The blank lender form has not been uploaded!</b></span><?php
				} elseif ($manual_there) { 
					?><span class="adiblue">Be sure to verify the completed lender form against the data in the report.</span><?php
				} else { 
					?><span class="adiblue"><b>You must upload the completed manual form before the order can be delivered.</b></span><?php
				} ?>
			</td>
		</tr><?php 
		} // end of manual
		if ($ord_lender_id > 0) { ?>
		<tr>
            <td colspan="5" style="text-align:center"><?php
				if ($auto_there) { ?>
					<b>The current lender form will be overwritten when you <?php echo $useraction;?> this order.</b><?php
				} else {
					?>The lender form will be automatically generated when you <?php echo $useraction;?> this order.<?php
                } ?>
            </td>
        </tr><?php
		} // end of auto
	} // end of lender needed
	
	if ($misc_needed) { ?>
    <tr>
    	<td colspan="2" style="height:30px; text-align:center">This order includes a Special Document.</td>
        <td style="text-align:center"><?php 
        	if ($misc_name == '') {
        		echo "(unknown document)"; 
        	} else {
        		echo $misc_name;
        	} ?>
        </td>
        <td colspan="2" style="text-align:center"><?php
			if ($misc_there) { 
				echo $misc_desc;
			} else {
				?><span style="color:red"><b>The Special Document has not been uploaded!</b></span><?php
			} ?>
    	</td>
    </tr><?php
	} // end of misc needed

	if ($insp_needed) { ?>
    <tr>
    	<td colspan="2" style="height:30px; text-align:center">This order includes an inspection report.</td>
    	<td style="text-align:center"><?php
    		if (GoodDate($insp_done_date)) {
    			echo "Completed " . date("M d, Y", strtotime($insp_done_date));
    		} else {
    			?><span style="color:red"><b>(Not yet completed.)</b></span><?php
    		} ?>	
    	</td>
        <td colspan="2" style="text-align:center"><?php
			if ($insp_there) { 
				?>The report has been uploaded.<?php
			} elseif (GoodDate($insp_done_date)) { 
				?><span style="color:red"><b>The inspection report has not been uploaded!</b></span><?php
			} else {
				?><span style="color:red"><b>This order cannot be approved until the inspection has been completed.</b></span><?php
			} ?>
		</td>
    </tr><?php
	} // end of inspection needed ?>
</table>
<br>
<?php 
if (GoodDate($ord_delivered_time)) { ?>
<table style="width:100%; border:2px solid">
	<tr>
        <td style="text-align:center; font-size:larger; border-bottom-style:hidden; color:#0033FF">
			<b>Changes Since Previous Deliveries</b>
		</td>
	</tr>
	<tr>
		<td padding-top:0px; padding-bottom:0px; padding-left:0px; padding-right:0px; 
				border-top-style:hidden; text-align:"center">
			<textarea name="ord_version_notes" id="ord_version_notes" rows="4" cols="145" 
				onchange="ChangedText('ord_version_notes')"><?php echo $ord_version_notes;?></textarea>
		</td>
	</tr>
</table>
<br><?php 
} ?>
</div>

<div id="divSellerUnits" style="width:100%">
<table style="width: 100%; border: 2px solid">
	<tr>
    	<td colspan="3" style="text-align: center">
			<span style="font-size: larger; color: #0033FF">
				<b>Information for Fannie Mae</b>
			</span><br>
		    <span style="font-size:80%">
		    	Lenders are now required to provide this information to Fannie Mae.
		    </span><br>
		    <span style="font-size:90%; color:red; font-weight:bold">
		    	Answers to these questions are required.
		    </span>
        </td>
    </tr>
    
	<tr>
		<td style="height:35px; width:45%; padding-left:15px;padding-right:15px">
			Maximum number of <b><i>conveyed</i></b> homes/units in this association owned by any <b><i>single</i></b> person/entity:
		</td>
		<td style="width:10%; text-align:center">
			<input type="text" name="ca_units_max_owned" id="ca_units_max_owned"
				size="4" style="text-align:center" readOnly
				value="<?php echo $ca_units_max_owned;?>" />
		</td>
		<td style="text-align:center; font-size:80%; width:45%">
			<span class="adiblue">
				If this value is incorrect, update it on 
				<a href="javascript: CASettings(3, 'single_entity')">CA Settings 3</a> before 
				<?php if ($useraction == "Submit") echo "Submitting ";
				else echo "Approving ";?>this order. 
			</span>
		</td>
	</tr>
	<tr>
		<td style="height:35px; padding-left:15px;padding-right:15px">
			Is this home (1) currently owned by the developer <b>AND</b> (2) never rented/occupied?
		</td>
		<td id="declarant_owned_cell" style="text-align:center">
			<input type="radio" name="ord_home_declarant" id="ord_home_declarant" value="Y"
				onclick="ChangedDeclarantOwned()"<?php if ($ord_home_declarant == "Y") echo ' checked';?> />Yes
			<input type="radio" name="ord_home_declarant" id="ord_home_declarant" value="N"
				onclick="ChangedDeclarantOwned()"<?php if ($ord_home_declarant == "N") echo ' checked';?> />No
		</td>
		<td style="text-align:center; font-size:80%">
			<span class="adiblue">Home record will be updated with this value.</span><br>
		</td>
	</tr>
	<tr id="seller_units_row">
		<td style="height:35px; padding-left:15px;padding-right:15px">
			<b><u>Total</u></b> number of homes/units in this association currently owned by the <u>Seller</u>:
			<a name="4406"></a>
		</td>
		<td id="seller_units_cell" style="text-align:center">
			<input type="text" name="ord_seller_units" id="ord_seller_units" size="4" 
				style="text-align:center"
				value="<?php echo $ord_seller_units;?>" onchange="ChangedSellerUnits()" />
			<span id="sellerownedspan"><br>
				<input type="checkbox" name="uknSellerCk" id="uknSellerCk"<?php
					if ($uknSellerCk == 'Y') echo ' checked';?> onclick="ClickedSeller()" />(Unknown)
			</span>
		</td>
		<td style="font-size:80%; text-align:center">
			<span class="adiblue">Include <u>ALL</u> homes/units currently deeded to this Seller.</span><br>
		</td>
	</tr>
	<tr id="seller_exempt_row">
		<td style="height:35px; padding-left:15px;padding-right:15px">
			Number of <b><u>exempt</u></b> homes/units in this association currently owned by the <u>Seller</u>:
		</td>
		<td id="seller_units_cell" style="text-align:center">
			<input type="text" name="ord_seller_exempt" id="ord_seller_exempt" size="4" 
				style="text-align:center"
				value="<?php echo $ord_seller_exempt;?>" onchange="ChangedSellerExempt()" />
			<span id="sellerexemptspan"><br>
				<input type="checkbox" name="uknExemptCk" id="uknExemptCk"<?php
					if ($uknExemptCk == 'Y') echo ' checked';?> onclick="ClickedExempt()"/>(Unknown)
			</span>
		</td>
		<td style="font-size:80%; text-align:center">
			<span class="adiblue">Exempt homes/units are (1) Affordable Housing owned by a non-profit entity, (2) held in an Affordable Housing program, or (3) workforce housing units owned by a higher-education institution.</span>
		</td>
	</tr>
	<tr id="seller_current_row">
		<td style="height:35px; padding-left:15px;padding-right:15px">
			Is the Seller current on <u>all</u> assessments for <u>all</u> homes they own in this association?
		</td>
		<td id="seller_current_cell" style="text-align:center">
			<input type="radio" name="ord_seller_current" id="ord_seller_current" value="Y"
				onclick="ChangedSellerUnits()"<?php if ($ord_seller_current == "Y") echo ' checked';?> />Yes
			<input type="radio" name="ord_seller_current" id="ord_seller_current" value="N"
				onclick="ChangedSellerUnits()"<?php if ($ord_seller_current == "N") echo ' checked';?> />No
			<span id="ord_seller_na" style="display:none">
				<input type="radio" name="ord_seller_current" id="ord_seller_current" value="A"
				<?php if ($ord_seller_current == "A") echo ' checked';?> />(n/a)
			</span>
			<span id="ord_seller_ukn"><br>
				<input type="radio" name="ord_seller_current" id="ord_seller_current" value="U"
				<?php if ($ord_seller_current == "U") echo ' checked';?> />(Unknown)
			</span>
		</td>
		<td style="font-size:80%; text-align:center">
			<span class="adiblue">
				If currently owned by the Declarant and ever occupied, base answer upon only the developer-rented units. If locked as 'No', this specific home/unit is delinquent and you must <a href="javascript: UpdateHome()">update the Home data</a> to change.
			</span>
		</td>
	</tr>
</table>
<br>
</div>

<div id="divLender" style="width:100%">
<table style="width: 100%; border: 2px solid">
	<tr>
    	<td colspan="3" style="text-align: center">
			<span style="font-size: larger; color: #0033FF"><?php
			if($ut == "System Admin") { ?>
				<b><a href="javascript: SubmitIt('lenderinfo')">Automated Lender Form Setup</a></b><?php
			} else { ?>
				<b>Special Lender Form Questions</b><?php
			} ?></span><br>
		    <span style="font-size:80%">
		    	Please answer the following supplemental questions that appear on the Automated Lender Form.<br>
		    	Answers marked with <span style="color:red"><b>*</b></span> are required.
		    </span><br>
		    <span style="font-size:110%"><a href="javascript: ViewLender()">View Blank Form</a></span>
        </td>
    </tr>
    <tr>
    	<td>
    		<table style="width:100%; border-style:none"><?php
	
$print_phasing_title = true;
$print_title = true;

// USBHM and STARS have their own special questions for Litigation.
if ($ord_lender_id == 10 || $ord_lender_id == 38 
 || $ord_lender_id == 26 || $ord_lender_id == 28) $print_lit = false;
else $print_lit = true;

$print_conv = true;
$print_phased = true;
$print_sa = true;
$chase4 = true;

foreach($aryQuestions as $i => $a) {
	extract($a); 
	$heading = '';
	if ($print_title) { ?>
			<tr>
				<td colspan="3" class="adiblue" style="padding-top:5px; padding-bottom:0px;
					border-style:none; font-weight:bold; font-size:110%">
					Special Questions for <?php echo $lender_name;?>
				</td>
			</tr>
			<tr>
				<td colspan="2" class="adiblue" 
					style="padding-top:0px; padding-bottom:5px; padding-left:15px; border-style:none">
					<b><?php echo $lender_form;?> Custom Lender Form</b>
				</td>
				<td style="text-align:right; border-style:none">
					<a href="javascript: SpecialFieldsDefaults()">Reload Defaults for Special Questions</a>
				</td>
			</tr><?php
		$print_title = false;
	}			
	
	// Only show the special phasing questions if phasing = "Y". 
	if (substr($ques_field, 0, 13) == "subject_phase" && $ques_listorder > 700) {
		if ($ca_const_phasing_type == "Y" && $lender_phasing == "Y") {
			if ($print_phasing_title) { ?>
				<tr>
					<td colspan="3" style="padding-top:15px; padding-bottom:5px; border-style:none">
						<span style="font-weight:bold; font-size:110%">
							Subject Phase Information
						</span>
						<span style="font-size:80%; padding-left:50px">
							<a href="javascript: CASettings(4, 'phasinginfo')">View/Edit Phasing Info</a>
						</span>
						<span style="font-size:80%; padding-left:50px">
							<a href="javascript: ClearSubjectPhaseData()">Clear Subject Phase Data</a>
						</span>
					</td>
				</tr>
				<tr>
					<td style="border-style:none; padding-left:15px; width:50%">Subject Phase Name/Number/ID:</td>
					<td colspan="2" style="border-style:none">
						<span style="color:red; font-size:125%"><b>* </b></span>
						<input type="text" name="ord_home_phase" id="ord_home_phase"
							size="4" style="text-align:center" value="<?php echo $ord_home_phase;?>"
							onchange="ChangedPhase()" />
					</td>
				</tr><?php
				
				if ($badFacilities) { ?>
				<tr>
					<td style="border-style:none; padding-left:15px; line-height:125%">
						<span style="color:red; font-weight:bold">
							You must complete this association's common areas/amenities section before you can process this order.
						</span><br>
						<a href="javascript: CASettings(2)">Edit Facilities &amp; Amenities</a>
					</td>
					<td colspan="2" style="border-style:none; padding-left:18px; font-size:80%">
						<input type="hidden" name="subject_phase_facilities_complete" 
							id="subject_phase_facilities_complete" value="" />&nbsp;
						<input type="hidden" name="subject_phase_facilities_completeYN" 
							id="subject_phase_facilities_completeYN" value="" />
					</td>
				</tr><?php
				
				} elseif ($ca_facilities_complete == 'Y') { ?>
				<tr>
					<td style="border-style:none; padding-left:15px; line-height:120%">
						All common areas, facilities and amenities for the project are complete.
					</td>
					<td colspan="2" style="border-style:none; padding-left:18px; 
						font-size:80%; vertical-align:top">
						<a href="javascript: CASettings(2)">View/Edit Facilities &amp; Amenities</a>
						<input type="hidden" name="subject_phase_facilities_complete" 
							id="subject_phase_facilities_complete" value="All are complete." />
						<input type="hidden" name="subject_phase_facilities_completeYN" 
							id="subject_phase_facilities_completeYN" value="Yes" />
					</td>
				</tr><?php
				
				} else { 
					// facilities Not complete ?>
				<tr>
					<td style="border-style:none; padding-left:15px; padding-top:5px">
						<b><i>Not all of the common areas/elements and/or facilities/amenities for this project are complete.</i></b>
					</td>
					<td colspan="2" style="border-style:none; padding-left:18px; 
						font-size:80%; vertical-align:top; padding-top:5px">
						<a href="javascript: CASettings(2)">View/Edit Facilities &amp; Amenities</a>
					</td>
				</tr>
				<tr>
					<td style="border-style:none; padding-left:30px; vertical-align:top">
						Are all of the common elements and facilities <i><u>in the subject phase</u></i> complete?
					</td>
					<td colspan="2" style="border-style:none; vertical-align:top; 
						padding-left:18px">
						<input type="radio" name="subject_phase_facilities_completeYN"
							id="subject_phase_facilities_completeYN" 
							onclick ="PhaseFacilitiesComplete()" value="Yes"<?php
							if ($subject_phase_facilities_completeYN == "Yes")
							echo ' checked';?> />Yes&nbsp;
						<input type="radio" name="subject_phase_facilities_completeYN"
							id="subject_phase_facilities_completeYN" 
							onclick="PhaseFacilitiesComplete()" value="No"<?php
							if ($subject_phase_facilities_completeYN == "No")
							echo ' checked';?> />No
					</td>
				</tr>
				<tr>
					<td style="border-style:none; padding-left:30px; vertical-align:top; padding-top:5px">
						If any of the common areas/elements and amenities/recreational facilities <i><u>associated with the subject phase</u></i> are not complete, please explain:<br>
					</td>
					<td colspan="2" style="border-style:none; vertical-align:top; 
						padding-left:18px; padding-top:5px">
						<textarea name="subject_phase_facilities_complete"
							id="subject_phase_facilities_complete"
							rows="4" cols="72" 
							onchange="Changed()"><?php echo $subject_phase_facilities_complete;?></textarea>
					</td>
				</tr><?php
				} // end of facilities not complete ?>
				
				<tr>
					<td style="border-style:none; padding-top:15px; padding-left:18px; font-size:90%">
						<b><u>Requested Unit Count</u></b>
						<span style="padding-left:100px">
							<a href="javascript: CASettings('3')">Edit Project Unit Counts</a>
						</span>
					</td>
					<td style="border-style:none; font-size:90%; font-weight:bold; padding-top:15px; padding-left:18px">
						<u>Entire Project</u>
					</td>
					<td style="border-style:none; font-size:90%; font-weight:bold; padding-top:15px; padding-left:18px">
						<u>Subject Phase</u>
					</td>
				</tr><?php
				$print_phasing_title = false;
			} // end of print first subject phase rows 
			
			if (stripos($ques_field, "project") === false && stripos($ques_field, "facilities") === false) { ?>
			
				<tr>
					<td style="border-style:none; <?php
						if ($ques_field == "subject_phase_primary" 
						|| $ques_field == "subject_phase_secondary") {
							echo 'padding-left:45px';
						} elseif ($ques_field == "subject_phase_owner" 
						|| $ques_field == "subject_phase_investor"
						|| $ques_field == "subject_phase_assn_owned") {
							echo 'padding-left:30px';
						} else {
							echo 'padding-left:15px';
						} ?>"><?php echo $ques_text;?></td>
					<td style="border-style:none; padding-left:18px; width:100px">
	<?php
				if ($ques_field == "subject_phase_planned") 			{
					$unitsfld = "ca_units_planned_res";
					$spanid = "sp_planned";
				} elseif 	($ques_field == "subject_phase_completed") 	{
					$unitsfld = "ca_units_completed_res";
					$spanid = "sp_completed";			
				} elseif 	($ques_field == "subject_phase_conveyed") 	{
					$unitsfld = "ca_units_conveyed_res";	
					$spanid = "sp_conveyed";	
				} elseif 	($ques_field == "subject_phase_primary") 	{
					$unitsfld = "ca_units_primary";		
					$spanid = "sp_primary";	
				} elseif 	($ques_field == "subject_phase_secondary") 	{
					$unitsfld = "ca_units_secondary";
					$spanid = "sp_secondary";	
				} elseif 	($ques_field == "subject_phase_owner") 		{
					$unitsfld = "ca_units_owner_res";		
					$spanid = "sp_owner";
				} elseif 	($ques_field == "subject_phase_investor") 	{
					$unitsfld = "ca_units_investor_res";	
					$spanid = "sp_investor";	
				} elseif 	($ques_field == "subject_phase_assn_owned") 	{
					$unitsfld = "ca_units_assn_owned_res";	
					$spanid = "sp_assn_owned";	
				} elseif 	($ques_field == "subject_phase_declarant") {
					$unitsfld = "ca_units_declarant_res";
					$spanid = "sp_declarant";
				} elseif 	($ques_field == "subject_phase_declarant_rented") {
					$unitsfld = "ca_units_declarant_rented_res";
					$spanid = "sp_declarant_rented";
				} elseif	($ques_field == "subject_phase_bldgs") {
					$unitsfld = "ca_const_bldgs_qty";
					$spanid = "sp_bldgs";
				} elseif	($ques_field == "subject_phase_offsite") {
					$unitsfld = "ca_units_off_site_mail";
					$spanid = "sp_offsite";
				} elseif	($ques_field == "subject_phase_sales_90")	{
					$unitsfld = "subject_phase_sales_90_project";
					$spanid = "sp_sales90";
				} elseif	($ques_field == "subject_phase_contract")	{
					$unitsfld = "subject_phase_contract_project";
					$spanid = "sp_contract";
				} elseif	($ques_field == "subject_phase_for_sale")	{
					$unitsfld = "subject_phase_for_sale_project";
					$spanid = "sp_forsale";
				} else {
					die("Unprogrammed Subject Phase field: " . $ques_field . " Contact Tech Support.");
					exit;
				}
	?>	
						<input type="text" name="<?php echo $unitsfld;?>" id="<?php echo $unitsfld;?>"
							value="<?php echo ${$unitsfld};?>"<?php
							
				if ($ques_field == "subject_phase_sales_90" || $ques_field == "subject_phase_contract") {
					echo ' style="text-align:right; width:80px" onchange="SubjectPhaseMessages()"';
					
				} elseif ($unitsfld == "subject_phase_for_sale_project") {
					echo ' style="text-align:right; width:80px" ';
					
				} else {
					echo ' style="text-align:right; width:83px; background-color:#66CCFF" ';
					if ($ques_field == "subject_phase_owner") {
						echo 'onfocus="javascript: MoveFocus(' . "'subject_phase_primary'" . ')"';
					} else {
						echo 'onfocus="javascript: MoveFocus(' . "'" . $ques_field . "'" . ')"';
					}
				} ?> />
					</td>
					<td style="border-style:none<?php
						if ($ques_reqd != "Y") {
							echo "; padding-left:18px";
						} ?>"><?php
				
						if ($ques_reqd == "Y") {
							echo '<span style="color:red; font-size:125%"><b>* </b></span>';
						} ?>
					
						<input type="text" id="<?php echo $ques_field;?>"
							name="<?php echo $ques_field;?>"  
							onchange="SubjectPhaseMessages()"
							value="<?php echo ${$ques_field};?>" <?php
							if($ques_field == "subject_phase_owner") {
								echo 'style="text-align:right; background-color:#66CCFF; '
									. 'width:83px" '
									. 'onfocus="javascript: MoveFocus(' 
									. "'subject_phase_primary'" . ')"';
							} else {
								echo 'style="width:80px; text-align:right"';
							} ?> />
						<span id="<?php echo $spanid;?>" 
							style="padding-left:10px; font-weight:bold; color:red; font-size:90%">
						</span>
					</td>
				</tr><?php
			} // end of subject_phase field name test.
		} // end of ca_const_phasing_type == "Y" & lender_phasing == "Y"
				
	// end of field begins with "subject_phase_"
						
	} elseif ($ques_field == "comments") { ?>
				<tr>
					<td style="border-style:none; padding-top:15px; vertical-align:top; width:50%">
						<span style="font-size:110%; font-weight:bold">
							Comments for Cover Sheet of Automated Lender Form:
						</span><br>
					</td>
					<td colspan="2" rowspan="2" style="border-style:none; padding-top:15px; 
						padding-left:18px; vertical-align:top">
						<textarea id="<?php echo $ques_field;?>" name="<?php echo $ques_field;?>"
							rows="8" cols="72" 
							onchange="Changed()"><?php echo ${$ques_field};?></textarea>
					</td>
				</tr>
				<tr>
					<td style="border-style:none; vertical-align:top; width:50%; font-size:85%; 
						padding-left:15px; padding-top:10px">
						<span style="color:red"><b>Other comments will be added by the print program. Be sure to view the report to verify what is shown. If duplicated information appears, delete it here.</b></span><br><br>
						<a href="javascript: CASettings(9, 'lendmsg')">Edit Default Comments</a><br>
						
						If you change the default on CA Settings 9, you must click the "Reload Defaults for Special Questions" link, above, for your changes to be loaded here.
					</td>
				</tr>	
	<?php
	// end of field = comments.
		
// BYPASS ANY SPECIAL QUESTIONS THAT DON'T REQUIRE AN ANSWER.
/*
	} elseif ($ques_forced > '') {
		// if the answer is forced there is no need to display the question.
*/	
	} elseif ($ques_skip == 'A') {
		// always skip this question. (Answer provided by default.)
			
	} elseif ($ques_skip == 'C' && $ca_const_type != "C") {
		// don't show conversion sub-question if new construction.
		
	} elseif ($ques_skip == 'L' && $ca_lit_suits_filed != 'Y') {
		// don't show litigation sub-question if no litigation.

	} elseif ($ques_skip == 'P' && $ca_const_phasing_type == 'N') {
		// don't show phasing sub-question if not subject to phasing.
		
	} elseif ($ques_skip == 'S' && $ca_fin_special_now == 'N' && $ca_fin_special_planned == 'N') {
		// don't show special assessment sub-question if no special assessment.
		
	} elseif ($ques_skip_PHP > '' && eval($ques_skip_PHP)) {
		// don't show this field
		
	} else { 
		// The question/heading should be shown.		
		
		// SKIP-IF HEADINGS
		// Litigation
		if ($print_lit && $ques_skip == "L") { ?>
				<tr>
					<td class="adiblue" style="padding-top:15px; padding-left:15px; border-style:none; 
						font-weight:bold">
						This association is currently involved in litigation...
					</td>
					<td colspan="2" class="adiblue" 
						style="border-style:none; padding-top:17px; font-size:85%; padding-left:20px">
							(Not correct? Edit on 
							<a href="javascript: CASettings(5,'lit')">CA Settings 5</a>.)
					</td>
				</tr><?php
			$print_lit = false;
		} 

		// Conversion
		if ($print_conv && $ques_skip == "C" && $ca_const_type == 'C') { ?>
				<tr>
					<td class="adiblue" style="padding-top:15px; padding-left:15px; border-style:none; 
						font-weight:bold">
						This association is a conversion versus new construction...
					</td>
					<td colspan="2" class="adiblue" 
						style="border-style:none; padding-top:17px; font-size:85%; padding-left:20px">
							(Not correct? Edit on 
							<a href="javascript: CASettings(4,'spclassmts')">CA Settings 4</a>.)
					</td>
				</tr><?php
			$print_conv = false;
		} 
		
		// Special Assessment	
		if ($print_sa && $ques_skip == "S" && ($ca_fin_special_now == 'Y' || $ca_fin_special_planned == 'Y')) { ?>
				<tr>
					<td class="adiblue" style="padding-top:15px; padding-left:15px; border-style:none; 
						font-weight:bold">
							This association has a current or planned Special Assessment...
					</td>
					<td colspan="2" class="adiblue" 
						style="border-style:none; padding-top:17px; font-size:85%; padding-left:20px">
							(Not correct? Edit on 
							<a href="javascript: CASettings(6,'spclassmts')">CA Settings 6</a>.)
					</td>
				</tr><?php
			$print_sa = false;
		} 

		// Phased
		if ($print_phased && $ques_skip == "P" && $ca_const_phasing_type == 'Y') { ?>
				<tr>
					<td class="adiblue" style="padding-top:15px; padding-left:15px; border-style:none; 
						font-weight:bold">
							This association is still subject to Phasing...
					</td>
					<td colspan="2" class="adiblue" 
						style="border-style:none; padding-top:17px; font-size:85%; padding-left:20px">
							(Not correct? Edit on 
							<a href="javascript: CASettings(4,'phaseinfo')">CA Settings 4</a>.)
					</td>
				</tr><?php
			$print_phased = false;
		} // end of ques_skip = P
		
		// END OF SKIP-IF HEADINGS
		
		if ($ques_format == "H") { 
		// print the heading - nothing else ?>
			<tr>
				<td colspan="3" <?php
					if ($ques_indent == 1) {
						echo 'class="adiblue" style="padding-top:10px; font-weight:bold; ';
					} elseif ($ques_indent == 2) {
						echo 'style="padding-top:5px; font-weight:bold; ';
					} elseif ($ques_indent == 3) {
						echo 'style="padding-top:2px; ';
					} ?>
					padding-left:<?php echo number_format($ques_indent * 15, 0);?>px;
					border-style:none">
					<?php echo $ques_text;?>
				</td>
			</tr><?php
		// end format = H
		
		} else {
		
			// not skipped, not ques_format = H (Special Question heading)
			if ($ques_field == "operating_account_balance") { ?>
					<tr>
						<td colspan="3" style="padding-top:20px; padding-left:5px; 
							font-size:110%; border-style:none">
							<b>Current Account Balances</b><?php
				if ($ca_fin_reporting == "B" || $ca_fin_reporting == "F") { ?>
							<span class="adiblue" style="font-size:75%; padding-left:40px">
								(The text shown will be printed instead of an amount.)
							</span><?php
				} ?>					</td>
					</tr><?php
			
			} // end of balances heading
						
			// Create the table row for the question and answer. ?>
				<tr>
					<?php // column for question text // ?>
					<td style="vertical-align:top; border-style:none; padding-left:<?php
						// set indention 
						echo number_format(15 * $ques_indent, 0) . 'px'; 
						// if first level, add padding above.  
						if ($ques_indent == 1) echo '; padding-top:5px';?>">
						
						<?php
						// if title is present, print it in bold before question text. 
						if ($ques_title > '') echo '<b>' . $ques_title . '</b> - ';
						echo $ques_text; 
						if ($ques_format == 'TL') {
							if (substr_count(${$ques_field}, "\n") > 3
							 || substr_count(${$ques_field}, "chr(10)") > 3) {
								echo '<br><span class="smallnote">'
								 . '<b>Be sure to scroll down and review/edit all of the text.</b>'
								 . '</span>';
							}
						} 
						?>
					</td>
					
					<?php // column for input control // ?>
					<td colspan="2" style="vertical-align:top; border-style:none<?php
						// if answer is not required, add padding because red * is not printed.
						if ($ques_reqd != "Y") {
							echo "; padding-left:18px";
						}
						// if first level, add padding above.  
						if ($ques_indent == 1) echo '; padding-top:5px';?>">
						
						<?php
						// if answer IS required, print red *
						if ($ques_reqd == "Y") {
							echo '<span style="color:red; font-size:125%"><b>* </b></span>';
						}
						
						// if anwer is blank and a default is available, load answer with default.
						$dflt = '';
						if ($ques_dflt_PHP > '') {
							try { 
								$dflt = eval($ques_dflt_PHP);
							}
							catch (ParseError $e) { 
								trigger_error("Form " . $ord_lender_id . "  Field: " . $ques_field
									. " PHP error in default: " . $e->getMessage());
							}
						} elseif ($ques_dflt > '') {
							$dflt = $ques_dflt;
						}
						
						if (!isset(${$ques_field}) || strlen(${$ques_field}) == 0) {
							${$ques_field} = $dflt;
						}
						
						// if so flagged, disable if answer is 'Yes'. 
						if ($ques_disable == 'Y' && $dflt == 'Yes') {
							$lockit = true;
						} else {
							$lockit = false;
						}

						switch ($ques_format) {
							case 'R':
								$x = 0; 
								$o = explode("|", $ques_options);
								foreach ($o as $opt) {
									// Insert line feed after every 4th option.
									if ($x == 4) {
										echo '<br>';
										$x = 0;
									}
									$x++;
									
									echo '<input type="radio" id="' . $ques_field 
										. '" name="' . $ques_field . '" '
										. 'value="' . $opt. '" onclick=';
									if ($ques_submit == 'Y') echo '"ChangedSubmit()"';
									else echo '"Changed()"';
									if (${$ques_field} == $opt) echo ' checked';
									if ($lockit) echo ' readOnly'; 
									echo ' />' . $opt . '&nbsp;';
								}
								break;
								
							case 'L':
								echo '<select id="' . $ques_field . '" name="' . $ques_field . '" '
									. 'onchange=';
								if ($ques_submit == 'Y') echo '"ChangedSubmit()"';
								else echo '"Changed()"';
								echo '>';
								$o = explode("|", $ques_options);
								foreach ($o as $opt) {
									echo '<option value="' . $opt . '"';
									if (${$ques_field} == $opt) echo ' selected';
									echo '>' . $opt . '</option>'; 
								}
								echo '</select>';
								break;
							case 'TL':
								echo '<textarea id="' . $ques_field . '" name="' . $ques_field . '" '
									. 'rows="4" cols="72" onchange="Changed()"'
									. '>' . ${$ques_field} . '</textarea>';
								break;
								
							default:
								echo '<input type="text" id="' . $ques_field . '" name="' 
									. $ques_field . '" ';
								if ($ques_format == "TM") {
									echo 'size="72" ';
								} elseif ($ques_format == "TS") {
									echo 'size="20" ';
								} elseif ($ques_format == "TT") {
									echo 'size="4" ';
								} else {
									echo 'size="10" style="text-align:right" ';
								}
								
								if ($ca_fin_reporting == "B" || $ca_fin_reporting == "F") {
									if ($ques_field == 'operating_account_balance' 
									|| $ques_field == 'reserves_account_balance') {
										echo 'readOnly ';
									}
								}
								echo 'value="' . ${$ques_field} . '" onchange="javascript: ';
								echo 'ChangedSpcl(' . "'" . $ques_field . "', '" 
									. $ques_format . "'" . ')';
								if ($ques_submit == 'Y') echo '; ChangedSubmit()';
								echo '" />';
								break;
						} // end of switch that prints input control.
						
						// if control has been locked due to database answer, print message.
						if ($lockit) {
							echo '<br><span class="adiblue" style="font-size:80%; padding-left:20px">'
								. 'To change this setting you must first '
								. 'change the related CA Settings. (Links below.)</span>';
						} ?>
					</td>
				</tr><?php
		} // end of not skipped & not ques_format = H (heading)
	} // end of not skipped
} // end of foreach ?>

    		</table>
    	</td>
    </tr>
</table>
<br>
</div>

<div id="divAssnInfo" style="width:100%">
<table style="width: 100%; border: 2px solid">
	<tr>
    	<td colspan="3" style="text-align: center">
			<span style="font-size: larger; color: #0033FF"><b>Critical Association Information</b></span><br>
		    <span style="font-size: 90%; font-weight:bold">If any of this information is missing or incorrect, click the links provided to edit that section or click <a href="javascript:CASettings('all')">here</a> for all settings.</span>
        </td>
    </tr>

	<tr id="occupancyRow">
    	<td style="width: 200px; height:35px; text-align:center; vertical-align:middle">
    		<b><a href="javascript: CASettings(3, 'owner_occupancy')">Owner Occupancy</a></b>
    	</td>
        <td style="text-align:left; padding-left:30px; vertical-align:middle; font-weight:bold"><?php 
			if (strlen($ca_units_owner_occupancy) == 0) {
				echo '<span style="color: red">Missing owner occupancy.</span>';
				if ($showCA) {
					$badCA = "Y";
					$badCANote .= " - Owner Occupancy Rate\\n";
				}
			} else {
				echo number_format($ca_units_owner_occupancy, 1) . "%";
				if ($ca_units_multiple_owned == 'Y') echo '<br>' . $ca_units_multiple_owned_text;
			}	?>
        </td>
        <td style="width:200px">&nbsp;</td>
    </tr>
    <tr id="delinquencyRow">
    	<td style="width: 200px; height: 35px; text-align: center"><b><a href="javascript: CASettings(6, 'delinquencies')">Delinquencies</a></b></td>
		<td style="text-align: center">
   			<table class="header" style="margin-top:5px; margin-left:auto; margin-right:auto">
				<tr>
					<td class="adiblue" style="width:30%; vertical-align:middle; text-align:center; 
						padding-right:20px; padding-left:10px; font-size:80%">
						You can now enter delinquency information here.<br><br>
						The association's settings are updated to<br> 
						these values when changes are saved.
					</td>
					<td style="vertical-align:middle; text-align:center">
						<table style="border-bottom-style:none; margin-left:auto; margin-right:auto">
							<tr>
								<td class="adiblue" style="text-align:center; padding-left:5px">
									<span style="font-size:80%"><b><u>Days</u></b></span>
								</td>
								<td class="adiblue" style="text-align:right">
									<span style="font-size:80%"><b><u>Units</u></b></span>
								</td>
								<td class="adiblue" style="text-align:right">
									<span style="font-size:80%"><b><u>Dollars</u></b></span>
								</td>
								<td class="adiblue" style="padding-left:10px; text-align:right">
									<span style="font-size:80%"><b><u>Ratio</u></b></span>
								</td>
							</tr>
			                <tr>
			                	<td class="adiblue" style="height:25px; text-align:right; font-size:80%">
			                		<b>30+</b>
			                	</td>
			                    <td style="padding-left:10px; text-align:right; height:25px;">
			                    	<input type="text" name="ca_fin_delinq_30_count" id="ca_fin_delinq_30_count"
			                    		size="4" style="text-align:right" onchange="ChangedDelinqCount('30')"
			                    		value="<?php echo number_format($ca_fin_delinq_30_count,0)?>" />
			                    </td>
			                    <td style="padding-left:10px; text-align:right; height:25px;">
			                    	<input type="text" name="ca_fin_delinq_30_amt" id="ca_fin_delinq_30_amt"
			                    		size="8" style="text-align:right" onchange="ChangedDelinqAmt('30')"
			                    		value="<?php echo number_format($ca_fin_delinq_30_amt, 2)?>" />
			                    </td>
			                    <td id="rate30" style="padding-left:20px; text-align:right; height:25px; 
			                    		font-family:Arial, Helvetica, sans-serif; font-size:80%">
									<?php echo $DelinquencyRate30;?>
								</td>
			                </tr>
			                <tr>
			               		<td class="adiblue" style="height:25px; text-align:right; font-size:80%">
			                		<b>60+</b>
			                	</td>
			                    <td style="padding-left:10px; text-align:right; height:25px;">
			                    	<input type="text" name="ca_fin_delinq_60_count" id="ca_fin_delinq_60_count"
			                    		size="4" style="text-align:right" onchange="ChangedDelinqCount('60')"
			                    		value="<?php echo number_format($ca_fin_delinq_60_count,0)?>" />
			                    </td>
			                    <td style="padding-left:10px; text-align:right; height:25px;">
			                    	<input type="text" name="ca_fin_delinq_60_amt" id="ca_fin_delinq_60_amt"
			                    		size="8" style="text-align:right" onchange="ChangedDelinqAmt('60')"
			                    		value="<?php echo number_format($ca_fin_delinq_60_amt, 2)?>" />
			                    </td>
			                    <td id="rate60" style="padding-left:20px; text-align:right; height:25px; 
			                    		font-family:Arial, Helvetica, sans-serif; font-size:80%">
									<?php echo $DelinquencyRate60;?>
								</td>
			                </tr>
			                <tr>
			               	<td class="adiblue" style="height:25px; text-align:right; font-size:80%">
			                		<b>90+</b>
			                	</td>
			                    <td style="padding-left:10px; text-align:right; height:25px;">
			                    	<input type="text" name="ca_fin_delinq_90_count" id="ca_fin_delinq_90_count"
			                    		size="4" style="text-align:right" onchange="ChangedDelinqCount('90')"
			                    		value="<?php echo number_format($ca_fin_delinq_90_count,0)?>" />
			                    </td>
			                    <td style="padding-left:10px; text-align:right; height:25px;">
			                    	<input type="text" name="ca_fin_delinq_90_amt" id="ca_fin_delinq_90_amt"
			                    		size="8" style="text-align:right" onchange="ChangedDelinqAmt('90')"
			                    		value="<?php echo number_format($ca_fin_delinq_90_amt, 2)?>" />
			                    </td>
			                    <td id="rate90" style="padding-left:20px; text-align:right; height:25px; 
			                    		font-family:Arial, Helvetica, sans-serif; font-size:80%">
									<?php echo $DelinquencyRate90;?>
								</td>
                			</tr>
						</table>
					</td>
					<td class="adiblue" style="width:30%; vertical-align:middle; text-align:center; 
						padding-left:20px; padding-right:10px; font-size:80%">
						The "Over 30" numbers should include "Over 60" and "Over 90".<br><br>"Over 60" should include "Over 90".<br><br>
						If the lender's form requests it differently, we will make that adjustment.
					</td>
				</tr>
            </table>
		</td>
		<td style="width:200px; text-align:center; vertical-align:middle; font-size:80%">
			Ratios are based upon <?php echo number_format($ca_units_conveyed,0);?> conveyed homes/units
				and are recalculated when the unit counts are changed.
		</td>
    </tr> 

	<tr id="developerRow">
    	<td style="width:200px; height:35px; text-align:center; vertical-align:middle"><b>
    		<a href="javascript: CASettings(4, 'conststatus')">Developer</a></b>
    	</td>
		<td style="text-align:center">
			<table style="border-style:none; margin-left:auto; margin-right:auto">
				<tr>
					<td style="text-align:left; border-style:none; padding-top:10px">
						Name:
					</td>
					<td style="text-align:left; border-style:none; padding-top:10px">
						<input type="text" name="ca_const_developer_name" id="ca_const_developer_name"
							size="24" value="<?php echo $ca_const_developer_name;?>" 
							onchange="Changed()" />
					</td>
					<td rowspan="3" style="vertical-align:middle; text-align:center; 
						padding-left:30px; font-size:80%; border-style:none">
						<span class="adiblue">
							This information will appear on the<br>
							Cover Sheet of the Automated Lender Form.<br>
							An entry is not required, but could save<br>
							a phone call from the lender.
						</span>
					</td>
				</tr>
				<tr>
					<td style="text-align:left; border-style:none; padding-bottom:10px">
						Phone:
					</td>
					<td style="text-align:left; border-style:none; padding-bottom:10px">
						<input type="text" name="ca_const_developer_phone" id="ca_const_developer_phone"
							size="12" value="<?php echo $ca_const_developer_phone;?>" 
							onchange="ChangedPhone('ca_const_developer_phone')" />
					</td>
				</tr>
				<tr>
					<td style="text-align:left; border-style:none; padding-bottom:10px">
						Email:
					</td>
					<td style="text-align:left; border-style:none; padding-bottom:10px">
						<input type="text" name="ca_const_developer_email" id="ca_const_developer_email"
							size="36" value="<?php echo $ca_const_developer_email;?>" 
							onchange="ChangedDevEmail()" />
					</td>
				</tr>
			</table>
		</td>
		<td style="text-align:center; vertical-align:middle; line-height:90%">
			<span style="font-size:80%">
				The association's settings are<br>
				updated to these values when<br>
				your changes are saved.
			</span>
		</td>
	</tr>
	
    <tr id="constructionRow">
    	<td style="width:200px; height:35px; text-align:center"><b>
    		<a href="javascript: CASettings(4, 'conststatus')">Construction Status</a></b>
    	</td>
    	<td><?php
			if ($ca_const_finished > '') {
				echo 'Year construction completed:';
				if ($ca_const_finished == "(Not completed.)") {
					echo '<br>Year completion is anticipated:';
				}
			} else {
				echo '<b><span style="color: red">Year construction completed is missing!</span></b>';
				if ($showCA) {
					$badCA = "Y";
					$badCANote .= " - Construction completed year.\\n";
				}
			} ?>
        </td>
        <td style="text-align: center"><?php
			echo $ca_const_finished; 
			if ($ca_const_finished == "(Not completed.)") {
				echo '<br>';
				if (!$ca_const_finished_future > '') {
					echo '<span style="color:red">Missing!';
					if ($showCA) {
						$badCA = "Y";
						$badCANote .= " - Anticipated completion year.\\n";
					}
				} else {
					echo $ca_const_finished_future;
				}
			} ?>
        </td>
    </tr>   
    <tr id="constructionRow2">
    	<td style="width:200px; height:35px; text-align:center"><b>
    		<a href="javascript: CASettings(4, 'phaseinfo')">Phasing</a></b>
    	</td>
		<td><?php
			if (($ord_report_type == "Disclosure" || $ord_report_type == "Lender") && $badPhasing) {
				echo '<span style="color: red"><b>Phasing information is missing!</b></span>';
				$badCA = "Y";
				$badCANote .= " - Phasing information.\\n";
			} else {
				if ($ca_const_phasing_type == "N") {
					echo "This association is <u>not</u> subject to phasing or annexation.";
				} elseif ($ca_const_phasing_type == "Y") {
					echo "This association <u>is</u> subject to phasing or annexation.";
					if (is_numeric($ca_const_finished) && $ca_const_finished > "0") {
						echo '<br><span style="color:red; font-weight:bold">'
							. "This association is showing that construction has been finished "
							. "but it is still subject to phasing.</span>";
					}
					if ($ca_const_phasing_cmpltd == $ca_const_phasing_num) {
						echo '<br><span style="color:red; font-weight:bold">'
							. "This association is showing that all phases have been completed "
							. "but it is still subject to phasing.</span>";
					}
					if ($ca_const_phasing_text > '') {
						echo "<br>Notes:";
						if (stripos($ca_const_phasing_text, "\n") === false) echo "&nbsp;&nbsp;";
						else echo "<br>&nbsp;&nbsp;";
						echo str_replace("\n", '<br>&nbsp;&nbsp;', $ca_const_phasing_text);
					}
						
				} elseif ($ca_const_phasing_type == "C") {
					echo 'Contact developer for all phasing information:<br>&nbsp;&nbsp;' 
						. str_replace("\n", '<br>&nbsp;&nbsp;', $ca_const_phasing_text);
					
				} else {
					echo '<span style="color:red; font-weight:bold">'
						. "Invalid phasing setting!</span>";
				}
			} ?>
        </td>
        <td style="text-align: center"><?php 
        	if ($ca_const_phasing_type == "Y") {
        		echo $ca_const_phasing_cmpltd . "&nbsp;of&nbsp;&nbsp;" . $ca_const_phasing_num 
        			. "<br>Phases Completed";
        	} else {
        		echo '&nbsp;';
        	} ?>
        </td>
    </tr>
    
    <tr id="controlRow">
    	<td style="width: 200px; height: 35px; text-align: center">
    		<b><a href="javascript: CASettings(4, 'devcontrol')">Developer Control</a></b>
    	</td>
<?php
	$txt1 = '';
	$txt2 = '';
	if (!$ca_control_turned_over > '') {
		$txt1 = '<b><span style="color: red">Turnover information is missing!</span></b>';
		if ($showCA) {
			$badCA = "Y";
			$badCANote .= " - Control turnover information.\\n";
		}
	} elseif ($ca_control_turned_over == "N") {
		$txt1 = 'Still under developer control. Anticipated turnover date &rarr;';
	} else {
		$txt1 = 'Control turnover date &rarr;';
	}
			
	if (!$ca_control_turnover_year > '') {
		$txt2 = '<b><span style="color: red">Missing!</span></b>';
		if ($showCA) {
			$badCA = "Y";
			$badCANote .= " - Turnover year.\\n";
		}
	} else {
		if ($ca_control_turnover_month > '') $txt2 = $ca_control_turnover_month . ", ";
		$txt2 .= $ca_control_turnover_year;
	} ?>
		<td><?php echo $txt1;?></td>
        <td style="text-align:center"><?php echo $txt2;?></td>
    </tr>
    
    <tr id="refusalRow1">
    	<td rowspan="2" style="height: 35px; text-align: center">
        	<b><a href="javascript: CASettings(2, 'firstrefusal')">First Refusal</a></b>
        </td>
        <td>Does this association have the right of first refusal?</td>
		<td style="text-align: center"><?php 
			if (!$ca_rules_refusal > "") {
				echo '<b><span style="color: red">Missing!</span></b>';
				if ($showCA) {
					$badCA = "Y";
					$badCANote .= " - Right of first refusal.\\n";
				}
			} elseif ($ca_rules_refusal == "Y") echo '<b>Yes</b>';
			else echo "No";?>
        </td>
    </tr>
    <tr id="refusalRow2">
    	<td>If so, is the association exercising that right for this sale?</td>
		<td style="text-align: center">
<?php		if ($ca_rules_refusal != "Y") {	?>
				(n/a)
				<input type="hidden" name="ord_refusal_exercised" id="ord_refusal_exercised" value="A" />
<?php		} else { ?>
				<input type="radio" name="ord_refusal_exercised" id="ord_refusal_exercised" 
                	value="Y"<?php if ($ord_refusal_exercised == "Y") echo ' checked';?> />Yes&nbsp;
				<input type="radio" name="ord_refusal_exercised" id="ord_refusal_exercised" 
                	value="N"<?php if ($ord_refusal_exercised == "N") echo ' checked';?>/>No
<?php       }	?>
		</td>
	</tr>
	
    <tr id="capitalRow">
    	<td style="width: 200px; height: 35px; text-align: center">
        	<b><a href="javascript: CASettings(6, 'capexpends')">Capital Expenditures</a></b>
        </td>
        <td>Dollar amount of any reserve or major capital expenditures planned in the current budget year:</td>
    	<td style="text-align: center"><?php
			if ($ca_fin_reporting == "F") echo '(See financials.)';
			elseif ($ca_fin_reporting == "B") echo '(See budget.)';
        	elseif (strlen($ca_fin_cap_exp_amt) === 0) {
				echo '<b><span style="color: red">Missing!</span></b>';
				if ($showCA) {
					$badCA = "Y";
					$badCANote = " - Financial reporting option.\\n";
				}
			} else echo "$" . $ca_fin_cap_exp_amt; ?>
        </td>
    </tr>
       
    <tr id="ai1"><?php
    	if ($ca_fin_special_now == "N" && $ca_fin_special_last_year == "N") { 
    	 	$rows = 2; // for reg and planned
		} elseif ($ca_fin_special_now == "Y") {
			$rows = 6; // to include inital amount & reason.
		} else {
			$rows = 4; // to include last SA and sa now lines.
		} 
		if ($showCA) {
			if (strlen($ca_fin_special_now) == 0
			 || strlen($ca_fin_special_date_last) == 0
			 || strlen($ca_fin_special_last_year) == 0) {
				$rows = $rows + 1;
				if ($ord_report_type == "Disclosure" || $ord_report_type == "Lender") {
					$badCA = "Y";
					$badCANote .= " - Missing special assessment info.\\n";
				}
			}
		} ?>
		
    	<td rowspan="<?php echo $rows;?>" style="width: 200px; height: 35px; text-align: center">
        	<b><a href="javascript: CASettings(6, 'spclassmts')">Special Assessments</a></b>
        </td>
		<td>
    		Date last Special Assessment was effective:
    	</td>
    	
		<td style="width:200px; text-align:center"><?php
			if (!$ca_fin_special_date_last > '') {
				echo '<span style="color:red; font-weight:bold">* Missing *</span>';
			} else { 
				echo $ca_fin_special_date_last;
			} ?>
		</td>
	</tr>

<!-- These are addl rows shown if there has been a special assessment. -->
	<tr id="ai1b">
		<td>
			Have Special Assessment payments been required in the last year?
		</td>
		<td style="text-align:center"><?php 
			if ($ca_fin_special_last_year == "Y") echo "Yes";
			else echo "No"; ?> 
		</td>
	</tr>

	<tr id="ai1c">
		<td>
			Is there a Special Assessment <b>currently</b> in repayment?
		</td>
		<td style="text-align:center"><?php 
			if ($ca_fin_special_now == "Y") echo "<b>Yes</b>";
			else echo "No"; ?> 
		</td>
	</tr>
	
	<tr id="ai1d">
		<td style="padding-left:25px">
			Initial Amount:
		</td>
		<td style="text-align:center"><?php
			if ($ca_fin_reporting == "B") echo "(See Budget)";
			elseif ($ca_fin_reporting == "F")	echo "(See Financials.)";
			else echo number_format(NumberFromText($ca_fin_special_amt, "Y"), 2); ?>
		</td>
	</tr>
	<tr id="ai1e">
		<td style="padding-left:25px">
			Purpose: <?php echo $ca_fin_special_reason; ?>
		</td>
		<td>&nbsp;</td>
	</tr>

    <tr id="ai2"><?php
if (strlen($ca_fin_special_planned) == 0) { ?>
		<td colspan="2" style="text-align:center">
			<b><span style="color: red">Planned Special Assessment info is missing!</span></b><?php
				if ($showCA) {
					$badCA = "Y";
					$badCANote = " - Info on any planned Special Assessment.\\n";
				} ?>
		</td><?php
} else { ?>

		<td>
			Has a new Special Assessment been passed but is not yet effective, or has one been discussed by the Board in the last 90 days?<?php
				if ($ca_fin_special_planned == "Y") {
					echo '<br><span style="padding-left:20px">Purpose: '
						. $ca_fin_special_planned_text . '</span>';
				} ?>
		</td>
		<td style="text-align:center; vertical-align:middle"><?php		
			if ($ca_fin_special_planned == "Y") { ?>
				<b>Yes</b><?php
			} elseif ($ca_fin_special_planned == "S") { ?>
				(See notes.)<?php
			} else { ?>
				No<?php
			} ?>
    	</td><?php
} ?>
	</tr>
	<tr id="ai1a1">
        <td colspan="2" style="text-align:center; color:red; font-weight:bold">
        		Some required Special Assessment info is missing!
        </td>
	</tr>
 
    <tr id="ai3">
    	<td rowspan="<?php
    		if ($ca_lit_suits_filed == 'Y') echo '10';
    		elseif ($ca_lit_attorney == 2) echo '6';
    		else echo '7';
    		?>" style="text-align: center">
    		<b><a href="javascript: CASettings(5, 'lit')">Legal Matters</a></b>
    	</td>
        <td style="padding-top:10px;padding-bottom:10px">
        	Is the association currently foreclosing on any owner's home/unit?
        </td>
        <td style="text-align:center; padding-top:10px; padding-bottom:10px"><?php 
			if (!$ca_lit_foreclosure > '') {
				echo '<b><span style="color: red">Missing!</span></b>';
				if ($showCA) {
					$badCA = "Y";
					$badCANote .= " - No selection homeowner foreclosure.\\n";
				}
			} elseif ($ca_lit_foreclosure == "Y") {
				echo '<b>Yes</b>';
			} else {
				echo 'No'; 
			}?>
        </td>
    </tr>
    <tr id="ai3a">
        <td>Is the association currently engaged in litigation or administrative action <b><i>other than</i></b> assessment collection or a related foreclosure?<?php
        
        	if ($ca_lit_suits_filed == "Y" || $ca_lit_suits_filed == "B") { 
				echo '<p style="margin-left:20px; margin-top:0px; margin-bottom:0px"><b>' 
					. $ca_lit_suits_filed_text . '</b></p>';
			} elseif ($lit_doc_needed) {
				if ($lit_doc_there) {
					echo '<br>&emsp;<b>The most recent Litigation document was uploaded on ' 
						. $lit_doc_date . '.</b>';
				} else {
					echo '<br><span style="color:red; font-size:110%">'
						. '<b>&emsp;No Litigation document was found!</b></span>';
				}
			} ?>
        </td>
        <td style="text-align: center"><?php
        	if ($showCA) {
        		if (strlen($ca_lit_suits_filed) == 0) { 
					echo '<b><span style="color: red">Missing!</span></b>';
					$badCA = "Y";
					$badCANote .= " - No selection association lawsuits.\\n";
				} elseif ($ca_lit_suits_filed == "Y") echo '<b>Yes</b>';
				elseif ($ca_lit_suits_filed == "S") echo '(See included document.)';
				elseif ($ca_lit_suits_filed == "B") echo '(See note.)';
				elseif ($ca_lit_suits_filed == "N") echo 'No'; 
				else echo '<span style="color:red"><b>Invalid Setting!</b></span>';
			} ?>
        </td>
    </tr>
    <tr id="ai3b">
        <td style="padding-left:25px">Is the association the Plaintiff or the Defendant?</td>
        <td style="text-align: center"><?php 
			if ($ca_lit_plaintiff == "P") echo 'Plaintiff';
			elseif ($ca_lit_plaintiff == "S") echo '(See included document.)';
			elseif ($ca_lit_plaintiff == "D") echo 'Defendant';
			elseif ($ca_lit_plaintiff == "H") echo 'Both';
			elseif ($ca_lit_plaintiff == "A") echo '(n/a)'; 
			else echo '<span style="color:red"><b>Invalid Setting!</b></span>';?>
        </td>
    </tr>

    <tr id="ai4">
    	<td style="padding-left:25px">
    		Is the litigation between the developer and the association?
    	</td>
        <td style="text-align: center"><?php
        	if ($showCA) { 
        		if (strlen($ca_lit_dev) == 0) {
					echo '<b><span style="color: red">Missing!</span></b>';
					$badCA = "Y";
					$badCANote .= " - No selection for developer litigation.\\n";
				} elseif ($ca_lit_dev == "Y") echo '<b>Yes</b>';
				elseif ($ca_lit_dev == "S") echo '(See included document.)';
				elseif ($ca_lit_dev == "N") echo 'No';
				elseif ($ca_lit_dev == "A") echo '(n/a)';
				else echo '<span style="color:red"><b>Invalid Setting!</b></span>';
			} ?>
        </td>
    </tr>
    <tr id="ai4a">
    	<td style="padding-left:25px">
    		Is the litigation related to the safety, structural soundness or habitability of the project?
    	</td>
        <td style="text-align: center"><?php 
        	if ($showCA) { 
        		if (strlen($ca_lit_safety) == 0) {
					echo '<b><span style="color: red">Missing!</span></b>';
					$badCA = "Y";
					$badCANote .= " - No selection for safety litigation.\\n";
				} elseif ($ca_lit_safety == "Y") echo '<b>Yes</b>';
				elseif ($ca_lit_safety == "S") echo '(See included document.)';
				elseif ($ca_lit_safety == "N") echo 'No';
				elseif ($ca_lit_safety == "A") echo '(n/a)';
				else echo '<span style="color:red"><b>Invalid Setting!</b></span>';
			} ?>
        </td>
    </tr>
    <tr id="ai4b">
    	<td style="padding-left:25px">
    		Attorney representing the association:<?php
    			if ($ca_lit_attorney < 4) {
    				echo '</td><td style="text-align:center">';
		        	if ($showCA && $ca_lit_suits_filed == "Y") { 
		        		if ($ca_lit_attorney == -1) {
								echo '<b><span style="color: red">Missing!</span></b>';
								$badCA = "Y";
								$badCANote .= " - No litigation attorney selected.\\n";
						} else {
							echo trim($lit_atty_contact . ' ' .$lit_atty_name);
						}
					} 
    			} else {
					if (strlen($lit_atty_contact) > 0)
						echo '<br><span style="padding-left:20px">' . $lit_atty_contact . '</span>';
					if (strlen($lit_atty_name) > 0)
						echo '<br><span style="padding-left:20px">' . $lit_atty_name . '</span>';
    				if (strlen($lit_atty_addr) > 0)
    					echo '<br><span style="padding-left:20px">' . $lit_atty_addr . '</span>';
    				if (strlen($lit_atty_csz) > 0)
    					echo '<br><span style="padding-left:20px">' . $lit_atty_csz . '</span>';
    				if (strlen($lit_atty_phone) > 0)
    					echo '<br><span style="padding-left:20px">' . $lit_atty_phone . '</span>';
    				if (strlen($lit_atty_email) > 0)
    					echo '<br><span style="padding-left:20px">' . $lit_atty_email . '</span>';
    				if (strlen($lit_atty_URL) > 0)
    					echo '<br><span style="padding-left:20px">' . $lit_atty_URL . '</span>';
    				echo '</td><td style="text-align:center">&nbsp;';
    			} ?>
    	</td>
    </tr>
    
    <tr id="ai5">
    	<td>Are there any unsatisfied judgments against the association?<?php
        	if ($ca_lit_judgements == "Y" || $ca_lit_judgements == "B") { 
				echo '<br><b>&emsp;' . $ca_lit_judgements_text . '</b>';
			}?>
        </td>
        <td style="text-align: center"><?php
        	if ($showCA) {
        		if (strlen($ca_lit_judgements) == 0) { 
					echo '<b><span style="color: red">Missing!</span></b>';
					$badCA = "Y";
					$badCANote .= " - No selection for judgements against the association.\\n";
				} elseif ($ca_lit_judgements == "Y") echo '<b>Yes</b>';
				elseif ($ca_lit_judgements == "S") echo '(See included document.)';
				elseif ($ca_lit_judgements == "B") echo '(See note.)';
				else echo 'No';
				if (strlen($ca_lit_judgements_amt) > 0 && is_numeric($ca_lit_judgements_amt)
				 && $ca_lit_judgements_amt > 0) {
					echo '<br><b>$' . number_format($ca_lit_judgements_amt,2) . '</b>';
				} 
			} ?>
        </td>
    </tr>
    <tr id="ai6">
    	<td>Are there any violations of statute or code which remain uncorrected?<?php
        	if ($ca_lit_violations == "Y" || $ca_lit_violations == "B") 
				echo '<br><b>&emsp;' . $ca_lit_violations_text . '</b>';?>
        </td>
        <td style="text-align: center"><?php 
        	if ($showCA) {
        		if (strlen($ca_lit_violations) == 0) {
					echo '<b><span style="color: red">Missing!</span></b>';
					$badCA = "Y";
					$badCANote .= " - No selection for statute/code violations.\\n";
				} elseif ($ca_lit_violations == "Y") echo '<b>Yes</b>';
				elseif ($ca_lit_violations == "S") echo '(See included document.)';
				elseif ($ca_lit_violations == "B") echo '(See note.)';
				else echo 'No'; 
			} ?>
        </td>
    </tr>
    <tr id="ai7">
    	<td>Are there any unresolved adverse environmental issues affecting the project as a whole or individual units?<?php
        	if ($ca_lit_environment == "Y" || $ca_lit_environment == "B") 
				echo '<br><b>&emsp;' . $ca_lit_environment_text . '</b>';?>
        </td>
        <td style="text-align: center"><?php
        	if ($showCA) {
        		if (strlen($ca_lit_environment) == 0) {
					echo '<b><span style="color: red">Missing!</span></b>';
					$badCA = "Y";
					$badCANote .= " - No selection for environmental violations.\\n";
				} elseif ($ca_lit_environment == "Y") echo '<b>Yes</b>';
				elseif ($ca_lit_environment == "S") echo '(See included document.)';
				elseif ($ca_lit_environment == "B") echo '(See note.)';
				else echo 'No'; 
			} ?>
        </td>
    </tr>
	
    <tr id="aiHealth">
    	<td>Are there any uncorrected health violations that affect the association as a whole or any individual units?<?php
        	if ($ca_lit_health == "Y" || $ca_lit_health == "B") 
				echo '<br><b>&emsp;' . $ca_lit_health_text . '</b>';?>
        </td>
        <td style="text-align: center"><?php
        	if ($showCA) {
        		if (strlen($ca_lit_health) == 0) {
					echo '<b><span style="color: red">Missing!</span></b>';
					$badCA = "Y";
					$badCANote .= " - No selection for environmental violations.\\n";
				} elseif ($ca_lit_health == "Y") echo '<b>Yes</b>';
				elseif ($ca_lit_health == "S") echo '(See included document.)';
				elseif ($ca_lit_health == "B") echo '(See note.)';
				else echo 'No'; 
			} ?>
        </td>
    </tr>
    
    <tr id="aiWarranty">
    	<td>Are the units or common elements of the association covered by a qualified warranty?<?php
        	if ($ca_legal_warranty == "Y") { 
				echo '<br>&emsp;History of claims known to the association as having been made under the warranty:';
				echo '<br><b>&emsp;' . $ca_legal_warranty_text . '</b>';
			}?>
        </td>
        <td style="text-align: center"><?php
        	if ($showCA) {
        		if (strlen($ca_legal_warranty) == 0) {
					echo '<b><span style="color: red">Missing!</span></b>';
					$badCA = "Y";
					$badCANote .= " - No selection for environmental violations.\\n";
				} elseif ($ca_legal_warranty == "Y") echo '<b>Yes</b>';
				elseif ($ca_legal_warranty == "S") echo '(See included document.)';
				else echo 'No'; 
			} ?>
        </td>
    </tr>
    
    <tr id="amenities">
    	<td style="width: 200px; height: 35px; text-align: center; line-height:120%"><b>
    	<a href="javascript: CASettings(2, '')">Maintenance, Amenities,<br>Services &amp; Rules</a></b>
        </td><?php
        if ($badFacilities) { 
        	if ($showCA && ($ord_report_type == "CAInfo" || $ord_report_type == "Disclosure"
        	 || $ord_report_type == "Custom" || $ord_report_type == "Lender")) {
				$badCA = "Y";
				$badCANote .= " - Missing info for common areas/amenities.\\n";
			} ?>
        	<td style="text-align:center">
        		<span style="color:red; font-weight:bold">
        			Some of the facilities fields have not been completed.
        			<br>Click the link at left and make the corrections.
        		</span>
        	</td><?php
        } else { ?>
        
	        <td style="border-bottom-style:none">
	        	The following are provided by the association and paid from dues:
	        	<?php
	        		$para = '<p style="text-indent:-20px; margin-left:30px; margin-top:2px; '
	        			. 'margin-bottom:0px">';

	        		if ($ca_facilities_list == "(n/a)") 	$ca_facilities_list = "(None)";
	        		if ($ca_facilities_other == "(n/a)")	$ca_facilities_other = "(None)";
	        		if ($ca_utilities_included == "(n/a)")	$ca_facilities_included = "(None)";
	        		if ($ca_utilities_common == "(n/a)")	$ca_facilities_common = "(None)";
	        		
	        		if ($ca_facilities_list == "Other") $ca_facilities_list = '(none)';
	        		$ca_facilities_list = str_ireplace("|Other", '', $ca_facilities_list);
	        		$facilities1 = str_replace("|",", ", $ca_facilities_list);
	        		$facilities2 = str_replace("|",", ", $ca_facilities_other);
	        		if (strtolower($facilities1) == "(none)" && strtolower($facilities2) == "(none)") {
	        			$facilities = "(None)";
	        		} elseif (strtolower($facilities1) == "(none)") {
	        			$facilities = $facilities2;
	        		} elseif (strtolower($facilities2) == "(none)") {
	        			$facilities = $facilities1;
	        		} else {
	        			$facilities = $facilities1 . ", " . $facilities2;
	        		}
	        		
	        		$utilities1 = str_replace("|",", ", $ca_utilities_included);
	        		$utilities2 = str_replace("|",", ", $ca_utilities_common);
	        		if (strtolower($utilities1) == "(none)" && strtolower($utilities2) == "(none)") {
	        			$utilities = "(None)";
	        		} elseif (strtolower($utilities1) == "(none)") {
	        			$utilities = $utilities2;
	        		} elseif (strtolower($utilities2) == "(none)") {
	        			$utilities = $utilities1;
	        		} else {
	        			$utilities = $utilities1 . ", " . $utilities2;
	        		}
	        		
	        		echo $para .'<b>Maintenance of:</b> ' 
	        			. str_replace("|", ", ", $ca_maintenance_provided) . '</p>';
	        		echo $para . "<b>Amenities:</b> " . $facilities . '</p>'; 
					echo $para . "<b>Utilities:</b> " . $utilities . '</p>';
					echo $para . "<b>Security:</b> " 
						. str_replace("|", ", ", $ca_facilities_security) . '</p>';
				?>
	        </td><?php
	    } ?>
		<td></td>
    </tr>

	<tr id="deferredRow">
    	<td style="width: 200px; height: 35px; text-align: center; line-height:120%">
    		<b><a href="javascript: CASettings(4, 'defmaint')">Deferred Maintenance</a></b>
    	</td>
		<td>Does this association have any deferred maintenance?
			<?php if ($ca_deferred_maint == 'Y') {
				echo '<p style="margin-top:0px; margin-bottom:0px; margin-left:20px">Please describe:</p>';
				echo '<p style="margin-top:0px; margin-left:40px; margin-bottom:0px">' 
					. $ca_deferred_maint_text . '</p>';
			} ?>
		</td>
		<td style="vertical-align:top; text-align:center">
			<?php echo YNU($ca_deferred_maint);?>
		</td>
	</tr>
		
    <tr id="rentalsRow">
    	<td style="width: 200px; height: 35px; text-align: center; line-height:120%">
    		<b><a href="javascript: CASettings(2, 'rentinganchor')">Renting &amp; Leasing</a></b>
    	</td>
<?php
if ($badRentals) { ?>
		<td style="color:red; text-align:center; font-weight:bold">
			Some of the renting/leasing fields have not been completed.<br> 
			Click the link at left and make the corrections. 
		</td>
<?php    	
	if ($ord_report_type == 'Disclosure' || $ord_report_type == 'Lender') {
		$badCA = "Y";
		$badCANote .= " - Missing info for renting/leasing.\\n";
	}
} else {
	if ($ca_rental_rules == "N") { ?>
		<td colspan="2" style="padding-left:5px">
			All rentals are prohibited.<br><?php 
			if ($ca_rental_changes == "Y") {
				echo "The association is considering changing its rental rules.<br>";
			} else {
				echo "The association is not considering changing its rental rules.<br>";
			} ?>
		</td><?php 
	} elseif ($ca_rental_prohibited == "Y") { ?>
		<td colspan="2" style="padding-left:5px">
			All rentals are prohibited.<br><?php 
			if ($ca_rental_changes == "Y") {
				echo "The association is considering changing its rental rules.";
			} else {
				echo "The association is not considering changing its rental rules.";
			} ?>
		</td><?php 
	} else { ?> 
		<td colspan="1" style="padding-left:5px"><?php 
			if ($ca_rental_limited_num == "Y") 
				echo "The number of rentals is limited.<br>";
			else echo "There is no limit on the number of rentals.<br>";
			if ($ca_rental_limited_owner == "Y")
				echo "The number of rentals per owner is limited.<br>";
			else echo "There is no limit on the number of rentals per owner.<br>";
			if ($ca_rental_application == "Y")
				echo "Application and approval is required of all tenants.<br>";
			if ($ca_rental_daily == "N")
				echo "Daily rentals are prohibited.<br>";
			if ($ca_rental_weekly == "N")
				echo "Weekly rentals are prohibited.<br>";
			if ($ca_rental_required == "Y")
				echo "Owners may be required to rent their unit.<br>";
			if ($ca_rental_services_provided == "Y")
				echo "Rental services are provided by the association or a third party.<br>";
			if ($ca_rental_desk == "Y")
				echo "There is a rental desk.<br>";
			if ($ca_rental_pool == "Y")
				echo "There is a rental pool.<br>";
			if ($ca_rental_changes == "Y") {
				echo "The association is currently considering changing its rental rules.<br>";
			} else {
				echo "The association is not currently considering changing its rental rules.<br>";
			}			
			if ($ca_rental_notes > '')
				echo $ca_rental_notes;?>
		</td>
		<td style="vertical-align:middle; text-align:center">
			<b>If there are duplicate entries use the link at left to edit the rental notes.</b>
		</td><?php 
	} ?>
    </tr><?php 
} ?>
    
<?php
	// determine insurance info to print.
	$txt = "&nbsp;Click the link at left to review the Insurance Information settings.";
	$rows = 1;
	if ($ord_report_type == "Disclosure" || $ord_report_type == "Lender") {
		if ($badIns) {
			if ($ord_report_type == "Lender" && $ord_lender_id > 0) {
	            $badCA = "Y";
	            $badCANote .= " - Some of the required insurance information is missing.\\n";
	        }
			$txt = '&nbsp;<span style="color: red"><b>Some of the Insurance Information is not complete or must be reviewed.<br>Please update by clicking the link at left.</b></span>';
		} elseif ($ca_ins_reporting == "I" && $ca_ins_prop == "Y" 
				&& GoodDate($ca_ins_prop_expires) 
				&& strtotime($ca_ins_prop_expires) < time()) { 
			$txt = '&nbsp;<span style="color: red"><b>The Property Insurance policy has expired.</b></span>';
		} else {
			$rows = 3;
		}
	}
	if ($rows == 1) { ?>
    <tr id="ai8">
    	<td style="height: 40px; text-align: center">
        	<b><a href="javascript: CASettings(7)">Insurance Information</a></b>
        </td>
		<td style="text-align:center"><?php echo $txt; ?></td>
        <td>&nbsp;</td>
	</tr><?php
	
	} else { ?>
    <tr id="ai9">
    	<td rowspan="5" style="text-align: center">
            <b><a href="javascript: CASettings(7)">Insurance Information</a></b><br>
        </td>
		<td>Is any part of any building in the association located in a flood zone?</td>
        <td style="text-align: center"><?php echo $ca_ins_flood_reqd_text;?></td>
	</tr>
    <tr id="ai10">
    	<td>Does the association budget for insurance deductibles?</td>
        <td style="text-align: center"><?php echo $ca_ins_ded_budgeted;?></td>
    </tr>
    <tr id="ai11">
    	<td>Can an owner be responsible for paying the association's property insurance deductible?</td>
        <td style="text-align: center"><?php echo $ca_ins_ded_owner;?></td>
    </tr>
    <tr id="ai12">
    	<td>Does the association have a large, special deductible such as for windstorm or flood?</td>
        <td style="text-align: center"><?php echo $ca_ins_ded_large;?></td>
    </tr>
	<tr id="ai13">
    	<td style="height: 46px">Does the association have sufficient funds to pay 100% of its insurance deductibles and/or can funds be obtained from other sources if necessary?
        </td>
        <td style="height: 46px; text-align: center"><?php echo $ca_ins_ded_funds;?></td>
	</tr><?php
	} ?>

	<tr id="latefees">
    	<td style="width: 200px; text-align: center">
        	<b><a href="javascript: CASettings(3, 'latefeeinfo')">Late Fee Calculations</a></b>
        </td>
        <td colspan="2" style="padding:0px; vertical-align:top">
        	<table class="embedded">
        		<tr>
                	<td>Calculation Method</td>
                    <td style="text-align:center; width:197px"><?php
						if (!$LateType > '') {
                            echo '<span style="color: red"><b>Missing!</b></span>';
                            $badCA = "Y";
                            $badCANote .= " - No selection for late charge calculation.\\n";
                        } else {
                            echo $LateType;
                        } ?>
                    </td>
                </tr>
                
<?php	if ($ca_late_type != "N" && $ca_late_type != "C") { 
			if ($ca_late_type == "B" || $ca_late_type == "F" || $ca_late_type == "G") { ?>
				<tr>
                	<td>Fixed Late Fee</td>
                    <td style="text-align:center"><?php 
						if (!strlen($ca_late_fixed) > 0 || $ca_late_fixed == 0) { 
							echo '<span style="color: red"><b>Missing!</b></span>';
							$badCA = "Y";
							$badCANote .= " - No amount for fixed late charge.\\n";
						} else {
							echo "$" . number_format($ca_late_fixed, 2); 
						} ?>
					</td>
                </tr><?php
			} // end of "B" or "F" or "G"
			
			if ($ca_late_type == "B" || $ca_late_type == "G" || $ca_late_type == "P") { ?>
            	<tr>
                	<td>Percentage Late Fee</td>
                    <td style="text-align: center"><?php
						if (!strlen($ca_late_percent) > 0 || $ca_late_percent == 0) { 
							echo '<span style="color: red"><b>Missing!</b></span>';
							$badCA = "Y";
							$badCANote .= " - No late charge percentage.\\n";
						} else {
							echo number_format($ca_late_percent, 3) . "%"; 
						} ?>
					</td>
                </tr>
				<tr>
					<td>Minimum Amount</td>
					<td style="text-align: center"><?php
						if (!strlen($ca_late_min) > 0 || $ca_late_min == 0) echo 'No minimum.';
						else echo "$" . number_format($ca_late_min, 2); ?>
                    </td>
                </tr>
                <tr>
                	<td>Maximum Amount</td>
                    <td style="text-align: center"><?php
						if (!strlen($ca_late_max) > 0 || $ca_late_max == 0) echo 'No maximum.';
						else echo "$" . number_format($ca_late_max, 2); ?>
					</td>
                </tr><?php
			} // end of "B" or "G" or "P"
			?>
				<tr>
                	<td>Grace Period</td>
                    <td style="text-align: center"><?php
						if (!strlen($ca_late_days) > 0 || $ca_late_days == 0) {
							echo '<span style="color: red"><b>Missing!</b></span>';
							$badCA = "Y";
							$badCANote .= " - No grace period for late charge.\\n";
						} else {
							echo $ca_late_days . " Days"; 
						} ?>
                    </td>
                </tr><?php

		} // end of <> "N" and <>"C".
		if ($ca_late_interest > '' && !$ca_late_interest == "(None)") { ?>
				<tr>
					<td>Interest on Unpaid Balances</td>
					<td style="text-align: center"><?php echo $ca_late_interest;?></td>
				</tr><?php
		}
		
		if ($ca_late_notes > '' && $ca_late_notes != "n/a") { ?>
				<tr>
					<td colspan="2">
						Late Charge Notes:&nbsp;&nbsp;<?php echo $ca_late_notes;?>
					</td>
				</tr><?php
		} ?>
			</table>
        </td>
    </tr>
    
<?php 
if($ord_report_type == "Lender") { 
	if ($ord_lender_id > -1 && $ca_parking_types != "(None)" && $ca_parking_types != "None" 
			&& $ca_parking_types != "(n/a)") { ?>
	<tr id="parkingRow">
    	<td style="width: 200px; height: 35px; text-align: center; vertical-align:middle">
        	<b><a href="javascript: CASettings(2, 'parking')">Parking</a></b>
        </td><?php
        
        if ($ca_parking_spaces_unknown == "Y") { ?>
	        <td style="vertical-align:middle">
	   			The parking space counts for this association are flagged as "unknown".
	       	</td>
	       	<td>&nbsp;</td><?php
	       	
        } elseif ($ca_parking_spaces_total == 0) { ?>
	        <td style="vertical-align:middle; font-weight:bold; text-align:center">
	   			<span style="color:red">
	   				The parking space counts for this association have not been completed. Click the link at left to update.
	   			</span>
	       	</td>
	       	<td>&nbsp;</td><?php
	       	
	    } else { ?>
	    	<td style="padding:0px; vertical-align:top; text-align:left">
	        	<table class="embedded" style="width:100%">
	        		<tr>
	        			<td>
	        				Total parking/garage spaces owned by homeowners and/or controlled by the association:
	        			</td>
	        		</tr>
	        		<tr>
	        			<td>
	        				Parking/garage spaces owned by homeowners or reserved for them by the association:
	        			</td>
	        		</tr>
	        		<tr>
	        			<td>
	        				Visitor/guest/unassigned parking/garage spaces within the association:
	        			</td>
	        		</tr>
	        	</table>
	        </td>
	        <td style="padding:0px; vertical-align:top; text-align:center">
	        	<table class="embedded" style="width:100%">
	        		<tr>
	        			<td>
	        				<?php echo $ca_parking_spaces_total;?>
	        			</td>
	        		</tr>
	        		<tr>
	        			<td>
	        				<?php echo $ca_parking_spaces_owner;?>
	        			</td>
        			</tr>
        			<tr>
        				<td>
        					<?php echo $ca_parking_spaces_guest;?>
        				</td>
        			</tr>
	        	</table>
        	</td><?php
        } ?>
    </tr><?php
    } ?>
    	
    <tr id="lenderinfo">
    	<td style="width: 200px; height: 35px; text-align: center">
        	<b><a href="javascript: CASettings(9, '')">Standard Lender Data</a></b>
        </td>
        <td colspan="2" style="text-align:left"><?php
			if ($badCA9) { ?>
				$badCA = 'Y';
				$badCANote .= " - Some of the standard lender questions have not been answered.\\n"; ?>
				<span style="color:red; font-weight:bold">
				Some of the standard lender questions have not been answered.<br></span>
				Click the link at left to review/edit the standard lender questions and answers.<?php 
			} else { ?>
				Please be sure you have reviewed the standard lender questions. Click the link at left to do so. <?php 
			} ?>
        </td>
    </tr><?php
} ?>

    <tr id="assnnotes">
    	<td style="width: 200px; text-align: center">
        	<b><a href="javascript: CASettings(1, 'assnnotes')">Association Notes</a></b><br>
            <span style="font-size:80%">(Appears on  report.)</span>
        </td>
        <td colspan="2"><?php echo $ca_notes;?></td>
    </tr>   
</table>	
</div> <!-- end of main assn info div -->


<div id="divHomeInfo" style="width:100%">
<br>
<table style="width: 100%; border: 2px solid">
	<tr>
   	  	<td colspan="3" style="text-align:center">
        	<span style="font-size:larger; color:#0033FF">
        		<b>Critical Home/Unit Information</b></span><br>
        	<span style="font-size:80%">
        		<b>Changes made here will be automatically saved to the home record in the database when you continue.</b></span>
      	</td>
    </tr>
    <tr>
    	<td style="width: 200px; text-align: center; padding-top:5px; padding-bottom:5px">
    		<b><a href="javascript: UpdateHome()">View/Update Home Info</a></b>
    	</td>
    	<td style="text-align:center">
			The information for this home/unit was last updated <?php
				if (GoodDate($home_last_update)) echo date('M j, Y H:i:s', strtotime($home_last_update));  
				else echo '(never)'; ?>.
    	</td> 
    	<td style="width: 200px; text-align: center">&nbsp;</td>
    </tr><?php
    
    /*
    	Home phase should only show here if Lender report and it is not included with the
    	 Special Fields. It is only included with the special fields if the custom form 
    	 includes phasing info and the association is still subject to phasing.
    */
   		
    	if ($ord_lender_id > 0 && $lender_phasing == "Y" && $ca_const_phasing_type == "Y") { 
    		// Already shown above.  Don't create again. 
    	} else { ?>
    	<tr id="phaseRow">
    		<td style="width:200px; height:35px; vertical-align:middle; text-align:center">
    			<b>Home's Phase</b>
    		</td>
    		<td style="vertical-align:middle; text-align:center">
    			Name/Number/ID of the phase in which this home is located:&nbsp;
    			<input type="text" name="ord_home_phase" id="ord_home_phase" size="9"
    				value="<?php echo $ord_home_phase;?>" onchange="Changed()" />
    		</td>
        	<td style="width:200px">&nbsp;</td>
    	</tr><?php
    	} // does show ?>
    	
    <tr id="collectionsRow">
    	<td style="width: 200px; text-align: center"><b>Collection Actions</b></td>
        <td style="text-align:center; padding-top:5px; padding-bottom:5px">
        	<input type="checkbox" name="in_collection" id="in_collection" onclick="ChangedCollections()" <?php
				if ($in_collection == "Y") echo "checked ";?>/>&nbsp;In collection by association.
			<span style="padding-left:30px"></span>
        	<input type="checkbox" name="in_lien" id="in_lien"  onclick="ChangedCollections()" <?php 
				if ($in_lien == "Y") echo "checked ";?>/>&nbsp;Liened by association.
			<span style="padding-left:30px"></span>
        	<input type="checkbox" name="in_foreclosure" id="in_foreclosure"  onclick="ChangedCollections()" <?php 
				if ($in_foreclosure == "Y") echo "checked ";?>/>&nbsp;In foreclosure by association.<br>
                <span style="font-size:80%"><b>Checking one of these boxes will set owner balances to be payable to the association's attorney/collection agency.</b></span>
        </td>
        <td style="width:200px">&nbsp;</td>
    </tr>
    
    <tr id="violationsRow">
        <td style="width: 200px; text-align: center"><b>Covenant Violations</b></td>
        <td style="line-height:150%">
        	Is the home or lot in violation of any provision of the association's CCRs or rules?<br>
    		&nbsp;&nbsp;If so, explain:&nbsp;
        	<input type="text" name="ccr_text" id="ccr_text" size="72" onchange="ChangedText('ccr_text')"
            	value="<?php if ($ord_inspect == "Y" && !$ccr_text > '') echo $insp_notes;
            		else echo $ccr_text;?>" />
            <?php	
				if ($ord_inspect == "Y") { ?>
					&nbsp;&nbsp;<a href="javascript: ViewInspection(<?php echo $ord_inspect_id;?>)">View Inspection</a>

					<br>An on-site covenant inspection was requested with this order.&nbsp;&nbsp;<?php
					if (!GoodDate($insp_done_date)) {
						echo '<span style="color:red"><b>It has <u>NOT</u> been completed.</b>';
						$ccr_vio = '';
						
					} else {
						echo 'It was completed on ' . date('M d, Y', strtotime($insp_done_date)) . ".";
						if ($insp_violation_found == "N") {
							echo '<br>&nbsp;No violations were found.';
							$ccr_vio = "N";
						} else {
							echo '<br>&nbsp;Violations were found.';
							$ccr_vio = "Y";
						}
						echo '&nbsp;&nbsp;';
						if ($insp_report == "Y") {
							echo 'A report has been uploaded.'; 
                        } elseif ($insp_report == "N") {
							echo 'No report was included.';
						} else {
							echo 'The report has not yet been uploaded.';
						} 
					} 
					
				} elseif (GoodDate($home_insp_date)) { ?>
					<br>The last on-site covenant inspection was done <?php 
					echo date('M d, Y', strtotime($home_insp_date))?>.&nbsp;&nbsp;<?php
					if ($home_insp_link > '') { ?>
						<a href="javascript: ViewInspection()">View Inspection</a>&nbsp;&nbsp;
			<?php	}
				}
			?>
        </td>
        <td style="width: 200px; text-align: center"><?php OptYN('ccr_vio', $ccr_vio);?></td>
 	</tr>
    
    <tr>
    	<td style="text-align: center"><b>Code Violations</b></td>
        <td style="line-height:150%">
        	Is the home or lot in violation of any state/county/municpal code?<br>
            &nbsp;&nbsp;If so, explain:&nbsp;
            <input type="text" name="code_text" id="code_text" size="72" onchange="ChangedText('code_text')"
            	value="<?php echo $code_text;?>" />
        </td>
        <td style="text-align: center"><?php OptYN('code_vio', $code_vio);?></td>
 	</tr>
    
    <tr id="landUseRow">
    	<td style="text-align: center"><b>Land Use Restrictions</b></td>
        <td style="line-height:150%">
        	Is this specific home/unit or lot subject to any land use restrictions?<br>
            &nbsp;&nbsp;If so, explain:&nbsp;
            <input type="text" name="land_use_text" id="land_use_text" size="72" onchange="ChangedText('land_use_text')"
            	value="<?php echo $land_use_text;?>" />
    	</td>        
    	<td style="text-align: center"><?php OptYN('land_use', $land_use);?></td>
	</tr>
    
    <tr>
    	<td style="text-align: center"><b>Litigation</b></td>
        <td style="line-height:150%">
        	Is the home/unit now involved in any litigation, aside from liens or foreclosures by the association?<br>
            &nbsp;&nbsp;If so, explain:&nbsp;
            <input type="text" name="suits_text" id="suits_text" size="72" onchange="ChangedText('suits_text')"
            	value="<?php echo $suits_text;?>" />
        </td>
        <td style="text-align: center"><?php OptYN('suits_filed', $suits_filed);?></td>
 	</tr>
    
    <tr>
    	<td style="text-align:center; vertical-align:middle"><b>EV Charging</b></td>
        <td style="padding-top:5px; padding-bottom:5px">
			Description of the status of any EV charging station for this home:<br>
			<select style="font-weight:bold; font-style:italic" name="ev_charging" id="ev_charging" onchange="Changed()"><?php
				OptionsFromIndexedArray($aryEV, $home_ev_charging, "EV");?>
			</select>
        </td>
        <td>&ensp;</td>
 	</tr>
    
    <tr id="homeNotesRow">
    	<td style="text-align: center">
        	<b>Notes About This Home</b><br><span style="font-size:80%">(Appears on reports.)</span></td>
        <td>
        	<textarea name="home_notes_inp" id="home_notes_inp" rows="3" cols="80" 
            	onchange="ChangedText('home_notes_inp')"><?php echo $home_notes_inp;?></textarea>
        </td>
        <td>&nbsp;</td>
 	</tr>
</table>
</div>

<div id="divSettlementInfo" style="width:100%">
<br>
<table style="width: 100%; border: 2px solid">	<!-- Not shown if CADocs -->
	<tr>
    	<td colspan="2" style="height: 30px; text-align: center">
        	<span style="font-size: larger; color: #0033FF"><b>Balances &amp; Advance Payments</b></span>
        </td>
    </tr>

    <tr>
        <td style="width: 50%; text-align: center">
        	<b>Is this report for a transfer of ownership or a refinance?</b>
        </td>
        <td>
            <input type="radio" name="ord_transfer" id="ord_transfer" value="Y" onclick="javascript: ChangedXfer()" <?php if ($ord_transfer =="Y") echo 'checked ';?>/>Transfer&nbsp;
            <input type="radio" name="ord_transfer" id="ord_transfer" value="N" onclick="javascript: ChangedXfer()" <?php if ($ord_transfer == "N") echo 'checked ';?>/>Refinance
        </td>
    </tr>
    
    <tr>
    	<td style="text-align: center">
        	<b>Include Closing/Settlement page with this report?</b>
        </td>
        <td>
            <input type="radio" name="ord_closing_info" id="ord_closing_info" value="Y" onclick="ChangedSettlement()" <?php
				if ($ord_closing_info == "Y") echo 'checked ';?>/>Yes&nbsp;
            <input type="radio" name="ord_closing_info" id="ord_closing_info" value="N" onclick="ChangedSettlement()" <?php
				if ($ord_closing_info == "N") echo 'checked ';?>/>No&nbsp;&nbsp;
				    <span style="font-size:80%">
                	(Must be included with all reports used for closings.)
                </span>

        </td>        
    </tr>
    
    <tr>
    	<td style="text-align: center">
        	<b>Show closing message?</b>
        </td>
        <td style="vertical-align: middle">
            <input type="radio" name="ord_show_closing_msg" id="ord_show_closing_msg" value="Y" 
				onclick="ChangedShowNotes()" <?php
				if ($ord_show_closing_msg == "Y") echo 'checked ';?>/>Yes&nbsp;
            <input type="radio" name="ord_show_closing_msg" id="ord_show_closing_msg" value="N" 
				onclick="ChangedShowNotes()" <?php
				if ($ord_show_closing_msg == "N") echo 'checked ';?>/>No&nbsp;&nbsp;
                <span style="font-size:80%">
                	(Can only be changed if Closing/Settlement page is not included.)
                </span>
        </td>        
    </tr>

    <tr id="rowBalanceRadios">
    	<td style="text-align: center">
        	<b>Include current owner balances on report?</b><span style="font-size:80%"><br>
            (Only shown if Closing/Settlement page is used.)</span>
        </td>
        <td>
            &nbsp;&nbsp;<input type="radio" name="ord_owner_balances" id="ord_owner_balances" value="N" 
            	onclick="ChangedOwnerBalances()" <?php if ($ord_owner_balances == "N") echo "checked ";?>/>
            No.<br>
            &nbsp;&nbsp;<input type="radio" name="ord_owner_balances" id="ord_owner_balances" value="Y" 
            	onclick="ChangedOwnerBalances()" <?php if ($ord_owner_balances == "Y") echo "checked ";?>/>
        	Yes, payable to the association.<br>
        	&nbsp;&nbsp;<input type="radio" name="ord_owner_balances" id="ord_owner_balances" value="P" 
            	onclick="ChangedOwnerBalances()" <?php if ($ord_owner_balances == "P") echo "checked ";?>/>
        	Yes, payable to the association's attorney/collection agency.<br>
        	&nbsp;&nbsp;<input type="radio" name="ord_owner_balances" id="ord_owner_balances" 
        	value="C" onclick="ChangedOwnerBalances()" <?php 
        	if ($ord_owner_balances == "C") echo "checked ";?>/>
            No, instead print message to contact attorney for balance due.
        </td>
    </tr>
    
    <tr>
    	<td style="text-align: center">
        	<b>Show payments due in advance from Buyer at closing?</b><span style="font-size:80%"><br><?php
			if ($ca_closing_advance == "Y") echo '(This association normally collects monies in advance from a buyer.)';
			else echo '(This association normally does <u>not</u> collect monies in advance from a buyer.)';?></span>
        </td>
        <td>
            <input type="radio" name="ord_advance_pmts" id="ord_advance_pmts" value="Y" onclick="ChangedAdvancePmts()" <?php
				if ($ord_advance_pmts == "Y") echo 'checked ';?>/>Yes&nbsp;
            <input type="radio" name="ord_advance_pmts" id="ord_advance_pmts" value="N" onclick="ChangedAdvancePmts()" <?php
				if ($ord_advance_pmts == "N") echo 'checked ';?>/>No&nbsp;&nbsp;<?php
			if ($cam_type != "C") { ?>
            	<span style="font-size:80%">(Any funds from Buyer(s) will be payable to the association.)</span><?php
			} ?>
        </td>        
    </tr>    
</table>
</div>

<div id="divBalancesInfo" style="width:100%; margin-top:10px">

<table style="width: 100%; border: 2px solid">
	<tr>
    	<td id="colBalancesHeader" colspan="3" style="text-align: center; padding-bottom:5px; padding-top:2px">
        	<span style="font-size: larger; color: #0033FF"><b>Current Owner Balances</b></span><?php
			if ($ord_closing_info == "Y" && $ca_closing_spcl_asmt == "Y") { ?>
        		<br><b>This association requires that any special assessment balances be paid when the property is transferred.</b><?php
			} ?>
		</td>
	</tr>

	<tr id="rowNoBalances">
		<td colspan="3" style="text-align:center; padding-bottom:5px; padding-top:2px">
			<b>No owner balance information will appear in the report.</b>
        </td>
    </tr>
    
    <tr id="rowBalancesDetail">
    	<td style="width: 200px; text-align: center">
        	<b><span style="font-size: larger">Current Owner:</span>
        	<br>Fees &amp; Charges<br>Due To Association</b>
        </td>
    	<td style="vertical-align:middle">

        	<table class="header" style="padding:1px; margin-left:auto; margin-right:auto">
        		<tr>
        			<td colspan="3" class="adiblue" style="text-align:center; font-weight:bold; 
        				padding-bottom:10px; font-size:90%">
        				Home balances will be updated to these values when you save changes or generate the report.
        			</td>
        		</tr>
                <tr>
                	<td style="text-align:right; font-weight:bold">As-Of Date</td>
                    <td style="padding-bottom: 10px; text-align: right">
                    	<input type="text" name="ord_balances_date" id="ord_balances_date" size="9" 
                        	style="text-align:center" value="<?php
                        if (is_null($ord_balances_date)) echo ""; 
						else echo date('M j, Y', strtotime($ord_balances_date));?>" onchange="Changed()" />
                    </td>
                    <td style="padding-bottom: 10px; text-align:left; padding-left:10px">
                        <script type="text/javascript">
                        new tcal ({
                            'formname': 'adiApproveOrder',
                            'controlname': 'ord_balances_date',
                            'id': 'deactivate'
                        });
                        </script>
                        <?php $t = date('M j, Y', time());?>
                        <span style="padding-left:15px; font-size:80%">
                        	<a href="javascript: SetToday()">Set to Today</a>
                        </span>        
                    </td>
                </tr>
                
                <tr>
                	<td id="asmtBalTitle" style="text-align:right; padding-right:5px; font-weight:bold">
                		Regular Assessment
                	</td>
                    <td style="text-align: right">
                    	<input type="text" name="ord_asmt_bal" id="ord_asmt_bal" 
                    	size="9" style="text-align:right" 
                    	value="<?php echo number_format($ord_asmt_bal, 2);?>"
                    	onchange="ChangedBalance('ord_asmt_bal')" />
                    </td>
                	<td style="text-align:center">&nbsp;</td>
                </tr>
                
            	<tr id="rowMstrBal">
                	<td style="text-align: right; padding-right:5px"><b>Master Association Account Balance</b></td>
                    <td style="text-align: right">
                    	<input type="text" name="ord_mstr_bal" id="ord_mstr_bal" 
                    		size="9" style="text-align:right" 
                    		value="<?php echo number_format($ord_mstr_bal, 2);?>"
                    		onchange="ChangedBalance('ord_mstr_bal')" />
                    </td>
                	<td class="tdarial" style="padding-left:15px"><?php echo $ca_master_name;?></td>
                </tr>
                
            	<tr id="rowAddlBal">
                  	<td id="addlDesc" style="text-align:right; padding-right:5px; font-weight:bold">
                  		<?php echo $ord_addl_desc;?>
                  	</td>
                    <td style="text-align: right">
                    	<input type="text" name="ord_addl_bal" id="ord_addl_bal" size="9" 
                        style="text-align:right" 
                        value="<?php echo number_format($ord_addl_bal, 2);?>" 
                        onchange="ChangedBalance('ord_addl_bal')" />
                    </td>
                    <td class="adiblue" style="padding-left:15px; font-size:80%">
                    	&nbsp;
                    </td>
                </tr>
                
            	<tr id="rowSpclBal">
                	<td style="text-align:right; padding-right:5px">
						<b>Special Assessments</b>
					</td>
                    <td style="text-align:right">
                    	<input type="text" name="ord_spcl_bal" id="ord_spcl_bal" 
                    		size="9" style="text-align:right" 
                    		value="<?php echo number_format($ord_spcl_bal, 2);?>"
                    		onchange="ChangedBalance('ord_spcl_bal')" />
                    </td>
                	<td>&nbsp;</td>
                </tr>
                
            	<tr id="rowParkBal">
                	<td style="text-align: right; padding-right:5px"><b>Parking Fees Account Balance</b></td>
                    <td style="text-align: right">
                    	<input type="text" name="ord_park_bal" id="ord_park_bal" 
                    		size="9" style="text-align:right" 
                    		value="<?php echo number_format($ord_park_bal, 2);?>"
                    		onchange="ChangedBalance('ord_park_bal')" />
                    </td>
                    <td>&nbsp;</td>
                </tr>
                
            	<tr id="rowOtherBal">
                    <td id="otherDesc" style="text-align:right; padding-right:5px; font-weight:bold">
						<?php echo $ord_other_desc;?>
					</td>
                    <td style="text-align:right">
                   	  	<input type="text" name="ord_other_bal" id="ord_other_bal" size="9" 
                        style="text-align:right" onchange="ChangedBalance('ord_other_bal')" 
                        value="<?php echo number_format($ord_other_bal, 2);?>" />
                    </td>
                    <td style="padding-left:15px; font-size:80%">
                    	&nbsp;
                    </td>
                </tr>
             	<tr id="finesBalRow">
                	<td id="finesBalTitle" style="text-align: right; padding-right:5px; font-weight:bold">
                		Unpaid Compliance Charges
                	</td>
                    <td style="text-align: right">
                    	<input type="text" name="ord_fines_bal" id="ord_fines_bal" 
                    	size="9" style="text-align:right" 
                    	value="<?php echo number_format($ord_fines_bal, 2);?>"
                    	onchange="ChangedBalance('ord_fines_bal')" />
                    </td>
                    <td>&nbsp;</td>
                </tr>
            	<tr id="lateBalRow">
                	<td id="lateBalTitle" style="text-align:right; padding-right:5px; font-weight:bold">
                		Unpaid Late Fees
                	</td>

                    <td style="text-align: right">
                    	<input type="text" name="ord_late_fees_bal" id="ord_late_fees_bal" 
                    		size="9" style="text-align:right" 
                    		value="<?php echo number_format($ord_late_fees_bal, 2);?>"
                    		onchange="ChangedBalance('ord_late_fees_bal')" />
                    </td>
                    <td>&nbsp;</td>
                </tr>
            	<tr id="interestBalRow">
                	<td id="interestBalTitle" style="text-align:right; padding-right:5px; font-weight:bold">
                		Unpaid Interest
                	</td>

                    <td style="text-align: right">
                    	<input type="text" name="ord_interest_bal" id="ord_interest_bal" 
                    		size="9" style="text-align:right" 
                    		value="<?php echo number_format($ord_interest_bal, 2);?>"
                    		onchange="ChangedBalance('ord_interest_bal')" />
                    </td>
                    <td>&nbsp;</td>
                </tr>
            	<tr id="demandBalRow">
                	<td id="demandBalTitle" style="text-align:right; padding-right:5px; font-weight:bold">
                		Unpaid Demand Letter Fees
                	</td>

                    <td style="text-align: right">
                    	<input type="text" name="ord_demand_fees_bal" id="ord_demand_fees_bal" 
                    		size="9" style="text-align:right" 
                    		value="<?php echo number_format($ord_demand_fees_bal, 2);?>" 
                        	onchange="ChangedBalance('ord_demand_fees_bal')" />
                    </td>
                    <td>&nbsp;</td>
                </tr>
            	<tr id="attyBalRow">
                	<td id="attyBalTitle" style="text-align:right; padding-right:5px; font-weight:bold"><?php
                		if ($ord_cam == 10) echo 'Unpaid Attorney Fees';
                		else echo 'Collection Fees/Costs';?>
                	</td>

                    <td style="text-align:right">
                    	<input type="text" name="ord_atty_fees_bal" id="ord_atty_fees_bal" size="9" 
                    		style="text-align:right" 
                    		value="<?php echo number_format($ord_atty_fees_bal, 2);?>"
                    		onchange="ChangedBalance('ord_atty_fees_bal')" />
                    </td>
                    <td>&nbsp;</td>
                </tr>
				<tr>
					<td colspan="3" style="padding-top:10px; padding-left:7px">
						<b>Exit Fees &amp; One-Time Payments from Seller</b>
					</td>
				</tr>
            	<tr id="rowExit1Bal">
                    <td style="text-align:right; padding-right:5px; font-weight:bold">
						<input type="text" name="ord_exit1_desc" id="ord_exit1_desc" size="36"
							style="font-weight:bold"
							onchange="ChangedDesc('ord_exit1_desc')"
							value="<?php echo $ord_exit1_desc;?>"/>
                    </td>
                    <td style="text-align: right">
                    	<input type="text" name="ord_exit1_amt" id="ord_exit1_amt" 
                    		size="9" style="text-align:right" 
                        	value="<?php echo number_format($ord_exit1_amt, 2);?>" 
                            onchange="ChangedBalance('ord_exit1_amt')" />
                    </td>
                    <td class="tdarial" style="padding-left:15px; color:red; font-weight:bold">
                    	&nbsp;
                    </td>
                </tr>
                
            	<tr id="rowExit2Bal">
                	<td style="text-align:right; padding-right:5px; font-weight:bold">
						<input type="text" name="ord_exit2_desc" id="ord_exit2_desc" size="36"
							style="font-weight:bold"
							onchange="ChangedDesc('ord_exit2_desc')"
							value="<?php echo $ord_exit2_desc;?>"/>
                	</td>
                    <td style="text-align: right">
                    	<input type="text" name="ord_exit2_amt" id="ord_exit2_amt" 
                    		size="9" style="text-align:right" 
                        	value="<?php echo number_format($ord_exit2_amt, 2);?>" 
                            onchange="ChangedBalance('ord_exit2_amt')" />
                    </td>
                    <td class="tdarial" style="padding-left:15px; color:red; font-weight:bold">
                    	&nbsp;
                    </td>
                </tr>
                
            	<tr id="rowExit3Bal">
                    <td style="text-align:right; padding-right:5px; font-weight:bold">
						<input type="text" name="ord_exit3_desc" id="ord_exit3_desc" size="36"
							style="font-weight:bold"
							onchange="ChangedDesc('ord_exit3_desc')"
							value="<?php echo $ord_exit3_desc;?>"/>
                    </td>
                    <td style="text-align: right">
                    	<input type="text" name="ord_exit3_amt" id="ord_exit3_amt" 
                    		size="9" style="text-align:right" 
                        	value="<?php echo number_format($ord_exit3_amt, 2);?>" 
                            onchange="ChangedBalance('ord_exit3_amt')" />
                    </td>
                    <td class="tdarial" style="padding-left:15px; color:red; font-weight:bold">
                    	&nbsp;
                    </td>
                </tr>
                
            	<tr id="rowExit4Bal">
                	<td style="text-align:right; padding-right:5px; font-weight:bold">
						<input type="text" name="ord_exit4_desc" id="ord_exit4_desc" size="36"
							style="font-weight:bold"
							onchange="ChangedDesc('ord_exit4_desc')"
							value="<?php echo $ord_exit4_desc;?>"/>
                	</td>
                    <td style="text-align: right">
                    	<input type="text" name="ord_exit4_amt" id="ord_exit4_amt" 
                    		size="9" style="text-align:right" 
                        	value="<?php echo number_format($ord_exit4_amt, 2);?>" 
                            onchange="ChangedBalance('ord_exit4_amt')" />
                    </td>
                    <td class="tdarial" style="padding-left:15px; color:red; font-weight:bold">
                    	&nbsp;
                    </td>
                </tr>
                                
            	<tr>
                	<td id="totalBalTitle" style="text-align: right; padding-right:5px; padding-top:5px; font-weight:bold">
                		Amount Owed by the Current Homeowner               						
                	</td>
                	
                    <td style="border-top:1px black solid; text-align:right; padding-top:5px">
                    	<input type="text" name="ord_due_from_seller" id="ord_due_from_seller" size="9"
                    		style="text-align:right; font-weight:bold; background-color:lightblue" 
                    		value="<?php echo number_format($ord_due_from_seller, 2);?>"
                    		onfocus="javascript: document.getElementById('ord_asmt_pmt').focus();" />
                    </td>
 					<td style="padding-left:10px; text-align:center">
						<input type="checkbox" name="showLates" id="showLates" onclick="ShowHideLates(false)">
						&nbsp;Show Fines, etc. 
					</td>
                </tr>
				<tr>
					<td style="text-align: right; padding-right:5px; padding-top:5px">
						<b>Amount Considered Delinquent</b>
					</td>
					<td style="text-align:right; padding-top:5px">
						<input type="text" name="ord_delin_bal" id="ord_delin_bal" size="9"
							style="text-align:right; font-weight:bold"
							value="<?php echo number_format($ord_delin_bal, 2);?>"
							onchange="ChangedAmt('ord_delin_bal')" />
					</td>
				</tr>
            </table></td>
			
		</td>
		<td style="width:200px; text-align:center; padding-top:10px; padding-bottom:10px; 
			font-size:80%">
            <a href="javascript: ZeroBalances()">Zero All Balances</a><br><br>
            <a href="javascript: SubmitIt('balances')">Reload Home Balances</a> 
	        <br><br>
        	If a balance description is missing<br>or incorrect<br> 
			<a href="javascript: CASettings(8, 'pmtinfo', 'B')">Change Association Defaults</a>
			<br><br>
			<span style="color:red; font-size:120%">
				<b>If you make any changes to the defaults</b></span><br>
			<span style="font-size:120%">
				<a href="javascript: SubmitIt('balances')">Reload Default Settings</a>
			</span><br>
			<span style="color:red; font-size:120%"><b>upon returning here.</b></span>
		</td>
	</tr>
	
	<tr id="rowAttyInfo">
		<td style="width: 200px; text-align:center; vertical-align:middle; font-size:larger; font-weight:bold">
        	<b>Association's<br>Attorney or<br>Collection Agency</b>
		</td>
		<td style="text-align:center; vertical-align:top">
        	<table class="header" style="width: 100%; padding: 1px; vertical-align: top">
				<tr id="rowAttyBalances">
					<td colspan="2" style="text-align:center; padding-bottom:5px; padding-top:0px">
						<span style="color:rgb(#a00000)">
							<b>Owner balances due will be directed to the association's attorney/collection agency.</b>
						</span>
					</td>
				</tr>
				<tr id="rowAgencyContact">
					<td colspan="2" style="text-align:center; padding-bottom:5px; padding-top:0px">
						<span style="color:rgb(#a00000)">
							<b>The report will direct the reader to contact the association's attorney/collection agency for balance information.</b>
						</span>
					</td>
				</tr>
				<tr>
			        <td style="text-align: right; height: 27px;">Attorney/Agency:&nbsp;&nbsp;</td>
			        <td style="text-align: left; height: 27px;"><?php echo $atty_company;?></td>
				</tr>
			    <tr>
			        <td style="text-align: right">Address:&nbsp;&nbsp;</td>
			        <td style="text-align: left"><?php echo $atty_addr;?></td>
			    </tr>
			    <tr>
			        <td>&nbsp;</td>
			        <td style="text-align: left"><?php echo $atty_city . ", " . $atty_state . "  " . $atty_zip;?></td>
			    </tr>
			    <tr>
			        <td style="padding-top: 5px; text-align: right">Phone:&nbsp;&nbsp;</td>
			        <td style="padding-top:5px; text-align: left"><?php echo $atty_phone;?></td>
			    </tr>
			    <tr>
			        <td style="text-align: right">Fax:&nbsp;&nbsp;</td>
			        <td style="text-align: left"><?php echo $atty_fax;?></td>
			    </tr>
			    <tr>
			        <td style="text-align: right">Email:&nbsp;&nbsp;</td>
			        <td style="text-align: left"><?php echo $atty_email;?></td>
			    </tr>
			    <tr>
			        <td style="text-align: right">Web Site:&nbsp;&nbsp;</td>
			        <td style="text-align: left"><?php echo $atty_URL;?></td>
			    </tr>
			
			</table>
		</td>
        <td style="width: 200px; text-align: center; vertical-align:middle">
        	<a href="javascript: CASettings(1)">Change Attorney/Agency</a>
        </td>
    </tr>
</table>
</div>

<input type="text" name="gotobals"	id="gotobals" 
	style="width:2px; height:2px; font-size:1px; border-style:none"
	value="" />
	
<div id="divPaymentInfo" style="width:100%; margin-top:0px">
<table style="width:99%; border:2px solid">
	<tr>
    	<td colspan="3" style="text-align: center; border-bottom-style: none">
        	<span style="font-size: larger; color: #0033FF"><b><?php
            if ($ord_advance_pmts == "Y" && $ord_transfer == "Y")
				echo 'Advance Payments Due From Buyers';
			else
				echo 'Payment Amounts &amp; Intervals';
			?></b></span>
        </td>
    </tr>
    <tr>
    	<td colspan="3" style="text-align: center; border-top-style: none"><b><?php
		if ($ord_advance_pmts == "Y") {
			if ($ord_transfer == "N") {
				echo 'This report is for a refi/payoff.&nbsp;&nbsp;Advance payments are not normally required.<br>';
			}
			echo 'Please verify the collection cycles and the number and dollar amount of the payments to collect from the buyer.';
					
		} else { 
			if ($ord_report_type == "CADocs") {
				echo '(Neither Advance Payments nor Payment Amounts are not applicable to this Report.)';
			} else {	
				echo 'Please verify the collection cycles and payment amounts shown below for this home/unit.';
			}
		} ?></b>
        </td>
    </tr>

<?php $advpmts = $ord_advance_pmts == "Y"; ?>
	<tr>
    	<td style="width: 200px; text-align: center"><?php
    		if ($advpmts) { ?>
   	    		<b><span style="font-size: larger">Buyer:</span><br>Amounts Due At Closing</b><?php
   	    	} else { ?>
       			<b><span style="font-size: larger">Assessments &amp; Fees</span><br>For This Home/Unit</b><?php
       		} ?>
   	    	<br>        
        </td>
        <td style="text-align:center; vertical-align:top">
        	<table class="header" style="margin-left:auto; margin-right:auto; padding:1px; vertical-align:top">
                <tr>
                	<td colspan="5" class="adiblue" style="text-align:center; padding-top:5px"><?php
                		if ($advpmts) { ?><b>Recurring Payments Due in Advance</b><?php
                		} else { ?><b>Recurring Payments Expected of an Owner in this Association</b><?php } ?>
                	</td>
                </tr>
            	<tr>
					<td colspan="5" style="text-align:center; font-size:90%; 
						padding-top:5px; padding-bottom:10px">
							If a fee does not apply to this specific home/unit, set the Payment to zero.<br>
							If you cannot change a Collection Cycle or Payment, it is fixed on CA Settings 8.<?php
							if ($ca_closing_spcl_asmt == "Y" && $ca_fin_special_now == "Y") { ?>
							<br>Special Assessment balance must be paid at closing so no SA payment info is listed.<?php
							} ?>
							<br>The home's payment descriptions, intervals &amp; amounts will be updated when you Continue.</span>
					</td>
                </tr>
            	<tr class="adiblue" style="font-size:80%">
                	<td style="text-align:left; padding-right:5px; padding-bottom:2px">
						<b>Description of Charge</b>
					</td>
                    <td style="text-align:left; padding-left:5px; padding-right:5px; padding-bottom:2px">
						<b>Collection Cycle</b>
					</td>
                    <td id="num0" style="text-align:center; padding-right:5px; padding-left:5px; padding-bottom:2px">
                    	<b>Num Pmts</b>
                    </td>
                    <td style="text-align:right; padding-left:5px; padding-right:5px; padding-bottom:2px">
                    	<b>Payment</b>
                    </td>
                    <td id="tot0" style="text-align:right; padding-left:5px; padding-right:5px; padding-bottom:2px">
						<b>Sub-Total</b>
					</td>
                </tr>
                
            	<tr>
                	<th style="height: 25px; text-align:left">Regular Assessment</th>
                    <td style="text-align:left; padding-left:5px; padding-right:5px"><?php 
						if ($ca_closing_asmt_int == "V" || $ca_closing_asmt_int == "U") { ?>
							<select name="ord_asmt_int" id="ord_asmt_int" onchange="ChangedInt('asmt')" > 
								<?php OptionsFromSubArray2($aryInt, $ca_closing_asmt_int);?>	
							</select><?php 
						} else { 
							echo GetIntWord($ca_closing_asmt_int);?>
							<input type="hidden" name="ord_asmt_int" id="ord_asmt_int"
								value="<?php echo $ca_closing_asmt_int;?>" /><?php 
						} ?>
                    </td>
                    <td id="num1" style="text-align:left; padding-left:5px; padding-right:5px">
                    	<select name="ord_asmt_num" id="ord_asmt_num" onchange="Recalc('asmt')" >
                        <?php OptionsFromArray2($advNum, $ord_asmt_num);?>
                        </select>
                    </td>
                    <td style="text-align:right; padding-left:5px"><?php
                    	if ($ca_asmt_reg_low == $ca_asmt_reg_high) {
                    		$txt = "Everyone pays $" . number_format($ca_asmt_reg_high, 2);
                    	} else {
                    		$txt = "Range is $" . number_format($ca_asmt_reg_low, 2) . " - $"
                    			. number_format($ca_asmt_reg_high, 2);
                    	} ?>
                    	<span title="<?php echo $txt;?>"><?php 
						if ($ca_closing_asmt_pmt == 0) { ?>
							<input type="text" name="ord_asmt_pmt" id="ord_asmt_pmt" size="9" 
								style="text-align:right" onchange="Recalc('asmt')" 
								value="<?php echo number_format(NumberFromText($ord_asmt_pmt), 2);?>" /><?php
						} else {
							$ca_closing_asmt_pmt = NumberFromText($ca_closing_asmt_pmt);
							echo number_format($ca_closing_asmt_pmt, 2);?>
							<input type="hidden" name="ord_asmt_pmt" id="ord_asmt_pmt"
								value="<?php echo NumberFromText($ca_closing_asmt_pmt);?>"/><?php 
						} ?>
						</span>
                    </td>
                    <td id="tot1" style="text-align:right; padding-left:5px">
                    	<input type="text" class="totls" name="ord_asmt_total" id="ord_asmt_total"
                    	size="9" value="<?php echo number_format(NumberFromText($ord_asmt_total), 2);?>"
                    	onfocus="javascript: NextCell('ord_asmt_pmt')" />
                    </td>
                </tr>

            	<tr id="rowMstrAdv">
                	<th style="height: 25px; text-align:left">Master Association</th>
                    <td style="text-align:left; padding-left:5px; padding-right:5px"><?php 
						if ($ca_closing_mstr_int == "U" || $ca_closing_mstr_int == "V") {?>
							<select name="ord_mstr_int" id="ord_mstr_int" onchange="ChangedInt('mstr')" > 
								<?php OptionsFromSubArray2($aryInt, $ca_closing_mstr_int);?>	
							</select><?php 
						} else {
							echo GetIntWord($ord_mstr_int);?>
							<input type="hidden" name="ord_mstr_int" id="ord_mstr_int" 
								value="<?php echo $ca_closing_mstr_int;?>"/><?php 
						}?>
					</td>
                    <td id="num3" style="text-align:left; padding-left:5px; padding-right:5px">
                    	<select name="ord_mstr_num" id="ord_mstr_num" onchange="Recalc('mstr')" >
                        <?php OptionsFromArray2($advNum, $ord_mstr_num);?>
                        </select>
                    </td>
                    <td style="text-align: center"><?php
                    	if ($ca_closing_mstr_pmt == 0) $txt = "Amount varies.";
                    	else $txt = "Fixed fee of $" . number_format($ca_closing_mstr_pmt, 2);?>
                    	<span title="<?php echo $txt;?>"><?php 
						if ($ca_closing_mstr_pmt == 0) { ?>
	                    	<input type="text" name="ord_mstr_pmt" id="ord_mstr_pmt" 
	                    	size="9" style="text-align:right" onchange="Recalc('mstr')"
	                    	value="<?php echo number_format($ord_mstr_pmt, 2);?>"/><?php
						} else {
							echo number_format($ca_closing_mstr_pmt, 2); ?>
							<input type="hidden" name="ord_mstr_pmt" id="ord_mstr_pmt"
								value="<?php echo $ca_closing_mstr_pmt;?>" /><?php
						} ?>
	                    </span>
                    </td>
                    <td id="tot3" style="text-align:right; padding-left:5px">
                    	<input type="text" class="totls" name="ord_mstr_total" id="ord_mstr_total"
                    		size="9" value="<?php echo number_format($ord_mstr_total, 2);?>"
                    		onfocus="javascript: NextCell('ord_mstr_pmt')" />
                    </td>
                </tr>
										              
            	<tr id="rowAddlAdv">
                	<td style="height:25px; text-align:left"><?php 
						echo $ca_addl_assn_type; ?>
						<input type="hidden" name="ord_addl_desc" id="ord_addl_desc"
							value="<?php echo $ca_addl_assn_type;?>" />
                	</td>
                    <td style="text-align:left; padding-left:5px; padding-right:5px"><?php 
						if ($ca_closing_addl_int == "U" || $ca_closing_addl_int == "V") { ?>
							<select name="ord_addl_int" id="ord_addl_int" onchange="ChangedInt('addl')" >
								<?php OptionsFromSubArray2($aryInt, $ord_addl_int);?>	
							</select><?php 
						} else { 
							echo GetIntWord($ca_closing_addl_int); ?>
							<input type="hidden" name="ord_addl_int" id="ord_addl_int" 
								value="<?php echo $ca_closing_addl_int;?>" /><?php 
						} ?>
                    </td>
                    <td id="num4" style="text-align:left; padding-left:5px; padding-right:5px">
                    	<select name="ord_addl_num" id="ord_addl_num" onchange="Recalc('addl')" >
                        <?php OptionsFromArray2($advNum, $ord_addl_num);?>
                        </select>
                    </td>
                    <td style="text-align: center"><?php
                    	if ($ca_closing_addl_pmt == 0) $txt = "Amount varies.";
                    	else $txt = "Fixed fee of $" . number_format($ca_closing_addl_pmt, 2);?>
                    	<span title="<?php echo $txt;?>"><?php 
						if ($ca_closing_addl_pmt == 0) { ?>
	                    	<input type="text" name="ord_addl_pmt" id="ord_addl_pmt" size="9"
	                    		style="text-align:right" onchange="Recalc('addl')"
	                    		value="<?php echo number_format($ord_addl_pmt, 2);?>" /><?php 
						} else {
							echo number_format($ca_closing_addl_pmt, 2); ?>
							<input type="hidden" name="ord_addl_pmt" id="ord_addl_pmt"
								value="<?php echo $ca_closing_addl_pmt;?>" /><?php 
						} ?>
	                    </span>
                    </td>
                    <td id="tot4" style="text-align:right; padding-left:5px">
                    	<input type="text" class="totls" name="ord_addl_total" id="ord_addl_total"
                    		size="9" style="text-align:right" 
                    		value="<?php echo number_format($ord_addl_total, 2);?>"
                    		onfocus="javascript: NextCell('ord_addl_pmt')" />
                    </td>
                </tr>
                
             	<tr id="rowSpclAdv">
                	<th style="height: 25px; text-align:left">Special Assessments</th>
                    <td style="text-align:left; padding-left:5px; padding-right:5px"><?php 
						if ($ca_closing_spcl_int == "U" || $ca_closing_spcl_int == "V") { ?>
							<select name="ord_spcl_int" id="ord_spcl_int" onchange="ChangedInt('spcl')" >
								<?php OptionsFromSubArray2($aryInt, $ord_spcl_int);?>	
							</select><?php 
						} else {
							echo number_format($ca_closing_spcl_pmt, 2);?>
							<input type="hidden" name="ord_spcl_int" id="ord_spcl_int"
								value="<?php echo $ca_closing_spcl_int;?>" /><?php 
						} ?>
                    </td>
                    <td id="num2" style="text-align:left; padding-left:5px; padding-right:5px">
                    	<select name="ord_spcl_num" id="ord_spcl_num" onchange="Recalc('spcl')" >
                        <?php OptionsFromArray2($advNum, $ord_spcl_num);?>
                        </select>
                    </td>
                    <td style="text-align: center"><?php
                        if ($ca_fin_special_low == $ca_fin_special_high) {
                    		$txt = "Everyone pays $" . number_format($ca_fin_special_high, 2);
                    	} else {
                    		$txt = "Range is $" . number_format($ca_fin_special_low, 2) . " - $"
                    			. number_format($ca_fin_special_high, 2);
                    	} ?>
                    	<span title="<?php echo $txt;?>"><?php 
						if ($ca_closing_spcl_pmt == 0) { ?>
							<input type="text" name="ord_spcl_pmt" id="ord_spcl_pmt" size="9" 
								style="text-align:right" onchange="Recalc('spcl')"  
								value="<?php echo number_format($ord_spcl_pmt, 2);?>" /><?php 
						} else {
							echo number_format($ca_closing_spcl_pmt, 2);?>
							<input type="hidden" name="ord_spcl_pmt" id="ord_spcl_pmt"
								value="<?php echo $ca_closing_spcl_pmt;?>" /><?php 
						} ?>
                    	</span>
                    </td>
                    <td id="tot2" style="text-align:right; padding-left:5px">
                    	<input type="text" class="totls" name="ord_spcl_total" id="ord_spcl_total"
                    	size="9" value="<?php echo number_format($ord_spcl_total, 2);?>"
                    	onfocus="javascript: NextCell('ord_spcl_pmt')" />
                    </td>
                </tr>
                
				<tr id="rowParkAdv">
                	<th style="height: 25px; text-align:left"><?php echo "Parking Fees";?></th>					
                    <td style="text-align:left; padding-left:5px; padding-right:5px"><?php 
						if ($ca_closing_park_int == "U" || $ca_closing_park_int == "V") {?>
							<select name="ord_park_int" id="ord_park_int" onchange="ChangedInt('park')" > 
								<?php OptionsFromSubArray2($aryInt, $ord_park_int);?>	
							</select><?php 
						} else {
							echo GetIntWord($ord_park_int);?>
							<input type="hidden" name="ord_park_int" id="ord_park_int" 
								value="<?php echo $ca_closing_park_int;?>"/><?php 
						}?>
                    </td>
                    <td id="num5" style="text-align:left; padding-left:5px; padding-right:5px">
                    	<select name="ord_park_num" id="ord_park_num" onchange="Recalc('park')" >
                        <?php OptionsFromArray2($advNum, $ord_park_num);?>
                        </select>
                    </td>
                    <td style="text-align:right"><?php
                    	if ($ca_closing_park_pmt == 0) $txt = "Amount varies.";
                    	else $txt = "Fixed fee of $" . number_format($ca_closing_park_pmt, 2);?>
                    	<span title="<?php echo $txt;?>"><?php 
						if ($ca_closing_park_pmt == 0) { ?>
	                    	<input type="text" name="ord_park_pmt" id="ord_park_pmt" size="9"
								 style="text-align:right" onchange="Recalc('park')" 
								 value="<?php echo number_format($ord_park_pmt, 2);?>" /><?php 
						} else {
							echo number_format($ca_closing_park_pmt, 2); ?>
							<input type="hidden" name="ord_park_pmt" id="ord_park_pmt"
								value="<?php echo $ca_closing_park_pmt;?>" /><?php 
						} ?>
	                    </span>
                    </td>
                    <td id="tot5" style="text-align:right; padding-left:5px">
                    	<input type="text" class="totls" name="ord_park_total" id="ord_park_total"
                    		size="9" style="text-align:right" 
                    		value="<?php echo number_format($ord_park_total, 2);?>"
	                    	onfocus="javascript: NextCell('ord_park_pmt')" />
                    </td>
				</tr>
				
            	<tr id="rowOtherAdv">
                	<td style="height: 25px; text-align:left">
						<b><?php echo $ord_other_desc;?></b>
						<input type="hidden" name="ord_other_desc" id="ord_other_desc" 
							value="<?php echo $ord_other_desc;?>" />
                	</td>
                    <td style="text-align:left; padding-left:5px; padding-right:5px"><?php
						if ($ca_closing_other_int == "U" || $ca_closing_other_int == "V") {?>
							<select name="ord_other_int" id="ord_other_int" onchange="ChangedInt('other')" > 
								<?php OptionsFromSubArray2($aryInt, $ord_other_int);?>	
							</select><?php 
						} else {
							echo GetIntWord($ca_closing_other_int);?>
							<input type="hidden" name="ord_other_int" id="ord_other_int" 
								value="<?php echo $ca_closing_other_int;?>"/><?php 
						}?>
                    </td>
                    <td id="num6" style="text-align: center">
                    	<select name="ord_other_num" id="ord_other_num" onchange="Recalc('other')" >
                        <?php OptionsFromArray2($advNum, $ord_other_num);?>
                        </select>
                    </td>
                    <td style="text-align:right"><?php
                    	if ($ca_closing_other_pmt == 0) $txt = "Amount varies.";
                    	else $txt = "Fixed fee of $" . number_format($ca_closing_other_pmt, 2);?>
	                 	<span title="<?php echo $txt;?>"><?php 
						if ($ca_closing_other_pmt == 0) { ?>
							<input type="text" name="ord_other_pmt" id="ord_other_pmt" size="9" 
								style="text-align:right" onchange="Recalc('other')" 
								value="<?php echo number_format($ord_other_pmt, 2);?>" /><?php 
						} else {
							echo number_format($ca_closing_other_pmt, 2);?>
							<input type="hidden" name="ord_other_pmt" id="ord_other_pmt"
								value="<?php echo $ca_closing_other_pmt;?>"/><?php 
						} ?>
						</span>
                    </td>
                    <td id="tot6" style="text-align:right; padding-left:5px">
                    	<input type="text" class="totls" name="ord_other_total" id="ord_other_total"
                    		size="9" style="text-align:right" 
                    		value="<?php echo number_format($ord_other_total, 2);?>"
	                    	onfocus="javascript: NextCell('ord_other_pmt')" />
                    </td>
                </tr>
                
<!-- From ca8 table -->
                <tr>
                	<td colspan="5" class="adiblue" style="text-align:center; padding-top:10px">
                		<b>One-Time Payments Due from a Buyer at Closing</b>
                	</td>
                </tr>
                <tr style="padding-bottom:2px">
                	<td colspan="5" class="adiblue" style="text-align:center; padding-bottom:2px; font-size:80%">
                		(Not printed on the report unless the amount is greater than zero.)
                	</td>
                </tr>
            	<tr id="rowCapAdv">
                	<td colspan="3" style="text-align:left; height:25px; padding-right:2px">
						<input type="text" name="ord_capital_desc" id="ord_capital_desc" size="36"
							style="font-weight:bold<?php
							if ($ord_capital_desc == 'Missing!') echo '; color:red';?>"
							onchange="ChangedDesc('ord_capital_desc')" 
							value="<?php echo $ord_capital_desc;?>" />
                    </td>
                    <td id="buy1">&nbsp;</td>
                    <td style="text-align:right; padding-left:5px">
                    	<input type="text" name="ord_capital_amt" id="ord_capital_amt" size="9"
                    		style="text-align:right" 
                    		value="<?php echo number_format($ord_capital_amt, 2);?>"
                    		onchange="ChangedAdv('ord_capital_amt')" />
                    </td>
                </tr>
                
            	<tr id="rowDepositAdv">
                	<td colspan="3" style="text-align:left; height:25px">
						<input type="text" name="ord_deposit_desc" id="ord_deposit_desc" size="36"
							style="font-weight:bold<?php
							if ($ord_deposit_desc == 'Missing!') echo '; color:red';?>"
							onchange="ChangedDesc('ord_deposit_desc')" 
							value="<?php echo $ord_deposit_desc;?>" />
                    </td>
                    <td id="buy2">&nbsp;</td>
                    <td style="text-align:right; padding-left:5px">
                    	<input type="text" name="ord_deposit_amt" id="ord_deposit_amt" size="9"
                    		style="text-align:right" 
                    		value="<?php echo number_format($ord_deposit_amt, 2);?>"
                    		onchange="ChangedAdv('ord_deposit_amt')" />
                    </td>
                </tr>
                
            	<tr id="rowFixedAdv">
                	<td colspan="3" style="text-align:left; height:25px">
						<input type="text" name="ord_fixed_desc" id="ord_fixed_desc" size="36"
							style="font-weight:bold<?php
							if ($ord_fixed_desc == 'Missing!') echo '; color:red';?>"
							onchange="ChangedDesc('ord_fixed_desc')" 
							value="<?php echo $ord_fixed_desc;?>" />
                    </td>
                    <td id="buy3">&nbsp;</td>
                    <td style="text-align:right; padding-left:5px"><?php 
							$ord_fixed_amt = NumberFromText($ord_fixed_amt);?>
                    	<input type="text" name="ord_fixed_amt" id="ord_fixed_amt" size="9" 
                    		style="text-align:right" value="<?php echo number_format($ord_fixed_amt, 2);?>"
                    		onchange="ChangedAdv('ord_fixed_amt')" />
                    </td>
                </tr>
            	<tr id="rowTotalAdv">
                	<th colspan="4" colspan="2" style="padding-top:5px; text-align:left">
                		Total Due from Buyer at Closing
                	</th>
	                <td style="padding-top:5px; text-align:right; padding-left:5px; border-top:1px solid black">
                    	<input type="text" class="totls" name="ord_due_from_buyer"
                    		id="ord_due_from_buyer" size="9" 
                    		style="text-align:right; font-weight:bold" 
                    		value="<?php echo number_format($ord_due_from_buyer, 2);?>"
							onfocus="javascript: document.getElementById('ord_admin_xfer_amt').focus()" />
                    </td>
                </tr>
            </table>
        </td>
        
        <td style="width:200px; text-align:center; padding-bottom:5px; 
        	padding-top:5px;font-size:80%">
            If a description is missing you can type it in for this one order. To make the change permanent:<br> 
			<a href="javascript: CASettings(8, 'pmtinfo', 'Y')">Change Association Defaults</a><br>
			and/or<br>
			<a href="javascript: UpdateHome('Y')">Edit Home Payment Info</a><br><br>
			If the Regular Assessment payment range needs adjusting:<br>
			<a href="javascript: CASettings(3, 'assessments', 'Y')">Assessment Range</a><br><br><?php
		if ($ca_closing_spcl_asmt == 'N' && $ca_fin_special_now == 'Y') { ?>
			If the Special Assessment payment range needs adjusting:<br>
			<a href="javascript: CASettings(6, 'spclassmts', 'Y')">Special Assessments</a><br><br><?php
		} ?>
			<span style="color:red; font-size:120%">
				<b>If you make any changes to the settings</b></span><br>
			<span style="font-size:120%">
				<a href="javascript: SubmitIt('defaults')">Reload Default Settings</a>
			</span><br>
			<span style="color:red; font-size:120%"><b>upon returning here.</b></span>
        </td>
    </tr>
</table>
</div>

<input type="text" name="gotopmts"	id="gotopmts" 
	style="width:2px; height:2px; font-size:1px; border-style:none"
	value="<?php echo $gotopmts;?>" />
	
<div id="divAdminXfer" style="width:100%;margin-top:0px">

<table style="width:100%; border:2px solid">
	<tr>
		<td colspan="5" style="text-align:center; padding: 2px">
			<span style="color: #0033FF; font-size: larger">
				<b>Administrative Change Fee Information</b>
			</span>
		</td>
	</tr>
	<tr>
    	<td style="width: 200px; text-align: center">
        	<b><a href="javascript: CASettings(8, 'admininfo', 'Y')">Edit Fee Info</a></b>
        </td>
        
        <td style="width: 100px; text-align: center">
        
<?php if (!is_numeric($ord_admin_xfer_amt) || $ord_admin_xfer_amt < 0) { 
			$badCA = "Y";
			$badCANote .= " - Missing/invalid admin transfer fee.\\n";	?>
			<span style="color: red"><b>Missing!</b></span>
            <input type="hidden" name="ord_admin_xfer_amt" id="ord_admin_xfer_amt" value="0" />
<?php } else {	?>
            <input type="text" name="ord_admin_xfer_amt" id="ord_admin_xfer_amt" size="9" 
            	style="text-align:right" onchange="ChangedAdminXferAmt()" 
                value="<?php echo number_format($ord_admin_xfer_amt, 2);?>" />
<?php }	?>
        </td>
        <td>Payable To:&nbsp;
			<b><?php 
			if ($ord_closing_info == "Y" && $ord_admin_xfer_payee == '' 
					&& $ord_admin_xfer_amt > 0 && $ord_report_type != "Demand") {
				$badCA = "Y";
				$badCANote .= " - Missing payee for admin transfer fee.\\n";
				echo '<span style="color: red">Missing!</span>';
			} else {
				echo $ord_admin_xfer_payee;
			} ?>&nbsp;</b>
        	<input type="hidden" name="ord_admin_xfer_payee" id="ord_admin_xfer_payee" 
            	value="<?php echo $ord_admin_xfer_payee;?>" />
        </td>
        <td style="width: 200px; vertical-align: middle; text-align:right; font-size:80%; color:gray"><?php
        	echo $ord_number;?>
        </td>
    </tr>
</table>    
</div>

<div id="divClosingMsgs" style="width:100%">
<br>
<table style="width: 100%; border: 2px solid">
	<tr>
		<td colspan="2" style="text-align:center; padding-bottom:2px">
			<span style="font-size: larger; color: #0033FF"><b>Closing Messages</b></span>
			<br><span style="font-size:80%">Initialized with association defaults. Text will appear exactly as shown. Edit as needed for this specific closing.</span>
		</td>
	</tr>
	<tr id="prorationRow">
    	<td style="width: 200px; text-align: center">
        	<b>Proration Text</b><br><span style="font-size:80%"><a href="javascript: SubmitIt('proration')">Refresh</a></span>

        </td>
        <td style="text-align:left">
        	<textarea name="ord_proration_text" id="ord_proration_text" rows="4" cols="80" 
        		onchange="ChangedText('ord_proration_text')"><?php 
        		echo br2nl($ord_proration_text);?></textarea>
        </td>
    </tr>
	<tr id="closingMsg">
    	<td style="width: 200px; text-align: center">
        	<b>Closing Message</b><br><span style="font-size:80%"><a href="javascript: SubmitIt('closemsg')">Refresh</a></span>
        </td>
		<td style="text-align:left">
        	<textarea name="ord_closing_msg" id="ord_closing_msg" rows="4" cols="80" 
        		onchange="ChangedText('ord_closing_msg')"><?php 
        		echo br2nl($ord_closing_msg);?></textarea>
        </td>
    </tr>
</table>
</div>


<table class="header" style="width: 100%; margin-top:20px; margin-bottom:20px"><?php

if ($ord_report_type == "CADocs") { ?>
	<tr>
    	<td style="width: 50%; text-align: center">
        	<input type="button" id="cmdCancel" onclick="javascript: SubmitIt('cancel')" 
            	value="<< Cancel &amp; Go Back" />
        </td>
    	<td style="width: 50%; text-align: center">
        	<input type="button" id="cmdContinue" onclick="javascript: SubmitIt('continue')" 
            	value="Save &amp; Continue &gt;&gt;" />
        </td>
    </tr><?php
	
} else { ?>
	<tr>
    	<td style="width: 25%; text-align: center">
        	<input type="button" id="cmdCancel" onclick="javascript: SubmitIt('cancel')" 
            	value="<< Cancel &amp; Go Back" />
        </td>
    	<td style="width: 25%; text-align: center">
        	<input type="button" id="cmdSaveBack" onclick="javascript: SubmitIt('update')" 
            	value="Save &amp; Go Back" />
        </td>
    	<td style="width: 25%; text-align: center">
        	<input type="button" id="cmdSaveOnly" onclick="javascript: SubmitIt('saveonly')" 
            	value="Save &amp; Stay Here" />
        </td>
    	<td style="width: 25%; text-align: center">
        	<input type="button" id="cmdContinue" onclick="javascript: SubmitIt('continue')" 
            	value="Save &amp; Continue &gt;&gt;" />
        </td>
    </tr><?php
} ?>
</table> 
   
<script type="text/javascript">	

function PrepIntervals(fld, show, caint, capmt)
{
	var intfld = "ord_" + fld + "_int";
	var numfld = "ord_" + fld + "_num";
	var pmtfld = "ord_" + fld + "_pmt";
	var totfld = "ord_" + fld + "_total";
	
	if (document.adiApproveOrder[intfld] == undefined) { 
		alert("PrepIntervals: Field '" + intfld + "' is undefined.");
		return;
	} else {
		intctl = document.adiApproveOrder[intfld];
	}
	if (document.adiApproveOrder[numfld] == undefined) {
		alert("PrepIntervals: Field '" + numfld + "' is undefined.");
		return;
	} else {
		numctl = document.adiApproveOrder[numfld];
	}
	if (document.adiApproveOrder[pmtfld] == undefined) {
		alert("PrepIntervals: Field '" + pmtfld + "' is undefined.");
		return;
	} else {
		pmtctl = document.adiApproveOrder[pmtfld];
	}
	if (document.adiApproveOrder[totfld] == undefined) {
		alert("PrepIntervals: Field '" + totfld + "' is undefined.");
		return;
	} else {
		totctl = document.adiApproveOrder[totfld];
	}
	if (caint == undefined) {
		alert("PrepIntervals: CA8 interval is undefined.");
		return;
	}
	if (capmt == undefined) {
		alert("PrepIntervals: CA8 payment amount is undefined.");
		return;
	}
	
	// NOTE: Interval arrays are built by PHP above.
	var intval = document.getElementById(intfld).value;
	if (!(show == "Y") || intval == "A" || intval == "X") {
		// Item does not apply to this home and is not shown for
		//	advance payments.
		numfld.value = "0";
		// set payment amount to zero.
		pmtfld.value = "0.00";
		// set amount due to zero
		totfld.value = "0.00";
	
	} else {
		
		// if interval is blank, set to (Select).
		var oldval = intctl.value;
		if (!(oldval > '')) SelectSet(intctl, "U");
				
		// calculate amount due from buyer
		pmtamt = NumFloat(pmtctl.value);
		pmtctl.value = NumFormat(pmtamt, 2);
		amtdue = numctl.value * pmtamt;
		totctl.value = NumFormat(amtdue, 2);
		capmt = NumFloat(capmt);
		
		// disable asmt & mstr fields if value is set on CA8.
		// Leave others active. If interval is set on CA8, limit selection
		//	to that value & "None". For spcl, also allow "1".
			
		if (fld == "asmt" || fld == "mstr") {
			if (!(caint == "U") && !(caint == "V")) intctl.readOnly = true;
			if (!(capmt == 0)) pmtctl.readOnly = true;	
		} 

		if (!(pmtctl.readOnly == true)) {
			if (capmt != 0 && pmtamt != capmt) pmtctl.style.backgroundColor = "mistyrose";
			else pmtctl.style.backgroundColor = "white";	
		}
	
		// highlight interval if it is "U"
		if (intctl.value == "U") intctl.style.backgroundColor = 'yellow';
		
	} // end of show this item.
	
	// if interval is "None", disable payments and amount.
	if (intctl.value == "X") {
		numctl.readOnly = true;
		pmtctl.readOnly = true;
	}
} // end of function PrepIntervals

function PrepAtty()
{
	var camtype = "<?php echo $cam_type;?>";
	document.getElementById('rowAttyInfo').style.display = "";
	if (camtype == "C") {
		document.getElementById('rowAgencyContact').style.display = "";
		document.getElementById('rowAttyBalances').style.display = "none";
	} else {
		document.getElementById('rowAttyBalances').style.display = "";
		document.getElementById('rowAgencyContact').style.display = "none";
	}	
}

var warn = "<?php echo $warn;?>";
if (warn > '') {
	alert(warn);
	if (warn.indexOf("phas") > -1) {
		CASettings(4, "phasinginfo");
	} else {
		SubmitIt('cancel');
	}
}

// Initialize form.
ctlChanged = false;

PrepIntervals('asmt', "Y", "<?php echo $ca_closing_asmt_int;?>", <?php echo $ca_closing_asmt_pmt;?>);

var spclVals = "<?php if ($ca_closing_spcl_asmt == 'Y') echo 'N'; else echo $ca_fin_special_now;?>";
var spclBals = "<?php if ($ca_fin_special_now == 'Y' || $ord_spcl_bal != 0) echo 'Y'; else echo 'N';?>";
PrepIntervals('spcl', spclVals, "<?php echo $ca_closing_spcl_int;?>", <?php echo $ca_closing_spcl_pmt;?>);

var lnk = "<?php echo PageGet();?>";
if (lnk == "adiOrdersList.php") document.getElementById("listlink").style.display = "none";
else document.getElementById("listlink").style.display = "";

if (spclVals == "N") {
	document.getElementById('rowSpclAdv').style.display = "none";
	if (document.getElementById('ord_spcl_bal').value == "0.00") 
		document.getElementById('rowSpclBal').style.display = "none";
}
if (spclBals == "Y") {
	document.getElementById('rowSpclBal').style.display = '';
}
	
document.getElementById('rowMstrAdv').style.display = "none";

var showMstr = "<?php echo $showMstr;?>";

if (showMstr == "N") {
	// No master - rows were hidden above
} else {
	document.getElementById('rowMstrAdv').style.display = "";
	var mstrVals = "<?php echo $ca_master_balances;?>";
	var mstrBals = "<?php if ($ca_master_balances == 'Y' || $ord_mstr_bal != 0) echo 'Y'; else echo 'N';?>";
	PrepIntervals('mstr', showMstr, "<?php echo $ca_closing_mstr_int;?>", <?php echo $ca_closing_mstr_pmt;?>);
}

var addlVals = "<?php echo $ca_addl_assn_fees;?>";
var addlBals = "<?php if ($ca_addl_assn_fees == 'Y' || $ord_addl_bal != 0) echo 'Y'; else echo 'N';?>";
PrepIntervals('addl', addlVals, "<?php echo $ca_closing_addl_int;?>", <?php echo $ca_closing_addl_pmt;?>);

if (addlVals != "Y") {
	document.getElementById('rowAddlAdv').style.display = "none";
	if (addlBals == "N") {
		document.getElementById('rowAddlBal').style.display = "none";
	}
}

// note that bals test on this one is different.
var otherVals = "<?php if ($ca_closing_other_int == 'N') echo 'N'; else echo 'Y';?>";
var otherBals = "<?php if ($ca_closing_other_int == 'N' && $ord_other_bal == 0) echo 'N'; else echo 'Y';?>";
PrepIntervals('other', otherVals, "<?php echo $ca_closing_other_int;?>", <?php echo $ca_closing_other_pmt;?>);

if (otherVals == "N") {
	document.getElementById('rowOtherAdv').style.display = "none";
	if (otherBals == "N") document.getElementById('rowOtherBal').style.display = "none";
}

var parkVals = "<?php echo $ca_parking_fee;?>";
var parkBals = "<?php if ($ca_parking_fee == 'Y' || $ord_park_bal != 0) echo 'Y'; else echo 'N';?>";
PrepIntervals('park', parkVals, "<?php echo $ca_closing_park_int;?>", <?php echo $ca_closing_park_pmt;?>);

if (parkVals == "N") {
	document.getElementById('rowParkAdv').style.display = "none";
	if (parkBals == "N") document.getElementById('rowParkBal').style.display = "none";
}

// lock desc and possibly amount in seller advance payments
var depdesc = "<?php echo $ca_closing_deposit_desc;?>";
var depamt = <?php echo $ca_closing_deposit_amt;?>;
var capdesc = "<?php echo $ca_closing_capital_desc;?>";
var capamt = <?php echo $ca_closing_capital_amt;?>;
var fixdesc = "<?php echo $ca_closing_fixed_desc;?>";
var fixamt = <?php echo $ca_closing_fixed_amt;?>;

/*
This will prevent editing on this page.
if (!(depdesc == "(n/a)")) document.getElementById('ord_deposit_desc').readOnly = true;
if (!(capdesc == "(n/a)")) document.getElementById('ord_capital_desc').readOnly = true;
if (!(fixdesc == "(n/a)")) document.getElementById('ord_fixed_desc').readOnly = true;
if (!(depamt == 0)) document.getElementById('ord_deposit_amt').readOnly = true;
if (!(capamt == 0)) document.getElementById('ord_capital_amt').readOnly = true;
if (!(fixamt == 0)) document.getElementById('ord_fixed_amt').readOnly = true;

// if descriptions do not match defaults, change font color to blue.
ary = new Array("ord_addl_desc", "ord_other_desc", "ord_capital_desc",
			"ord_deposit_desc", "ord_fixed_desc", "ord_exit1_desc", 
			"ord_exit2_desc", "ord_exit3_desc", "ord_exit4_desc");
for(x=0; x<ary.length; x++) {
	ChangedDesc(ary[x]);					
}
*/
// Do not hide exit fields. This allows manual Update
/*
for(x=1; x<5; x++) {
	if (document.getElementById("ord_exit" + x + "_desc").value == "(n/a)") {
		document.getElementById("rowExit" + x + "Bal") . style.display = "none";
	}
}
*/

var reptype = "<?php echo $ord_report_type;?>";
var promsg = "Y";
var showAtty = <?php if ($showAtty == "Y") echo "true"; else echo "false";?>;

document.getElementById('divLender').style.display = "none";
document.getElementById('divSellerUnits').style.display = "none";
document.getElementById("rowAttyInfo").style.display = "none";

if (reptype == "CADocs") {
	document.getElementById("divReportInfo").style.display = "none";
	document.getElementById("divAssnInfo").style.display = "none";
	document.getElementById("divHomeInfo").style.display = "none";
	document.getElementById("divSettlementInfo").style.display = "none";
	document.getElementById("divBalancesInfo").style.display = "none";
	document.getElementById("rowAttyInfo").style.display = "none";
	document.getElementById("divPaymentInfo").style.display = "none";
	document.getElementById("divAdminXfer").style.display = "none";
	document.getElementById("divClosingMsgs").style.display = "none";
	promsg = "N";

} else if (reptype == "CAInfo" || reptype == "Occupancy") {
	document.getElementById("divReportInfo").style.display = "none";
//	document.getElementById("divAssnInfo").style.display = "none";
	document.getElementById("divHomeInfo").style.display = "none";
	document.getElementById("divSettlementInfo").style.display = "none";
	document.getElementById("divBalancesInfo").style.display = "none";
	document.getElementById("rowAttyInfo").style.display = "none";
	document.getElementById("divPaymentInfo").style.display = "none";
	document.getElementById("divAdminXfer").style.display = "none";
	document.getElementById("divClosingMsgs").style.display = "none";
	promsg = "N";

} else if (reptype == "ACCert" || reptype == "Demand") {
	AssnInfoOff();
	if (showAtty) PrepAtty();

} else if (reptype == "Closing") {
	document.getElementById("divAssnInfo").style.display = "none";
	document.getElementById("divHomeInfo").style.display = "none";	
	if (showAtty) PrepAtty();

} else if(reptype == "Disclosure") {
	if (showAtty) PrepAtty();

} else if (reptype == "Lender") {
	if (showAtty) PrepAtty();
	ChangedDeclarantOwned(true);
	ChangedSellerUnits(true);
	ClickedSeller(true);
	ClickedExempt(true);	
	var ques = "<?php if (count($aryQuestions) > 0) echo 'Y'; else echo 'N';?>";
	var plend = "<?php echo $lender_phasing;?>";

	if (ques == "Y") {
		document.getElementById('divLender').style.display = "";
		if (plend == "Y") SubjectPhaseMessages();
	}
}

if (!(reptype == "CADocs")) {
	
	// Seller name.
	var seller = "<?php echo $prod_seller_info;?>";
	if (!(seller == "N")) document.getElementById("sellerRow").style.display = "";

	// Owner balances.
	// ord_closing_info:	Y/N/A
	// ord_owner_balances:	Y/N/A + C=Contact Agency; P=Yes, Payable to Agency
	var closing = RadioGet(document.adiApproveOrder['ord_closing_info']);
	
	if (closing == "N" || closing == "A") {
		// no balance details printed.
		document.getElementById('divBalancesInfo').style.display = "none";
		DisableAll(document.adiApproveOrder['ord_owner_balances'], "N", "N");
		if (closing == "A") document.getElementById('rowBalanceRadios').style.display = "none";
		
	} else {
		// closing is Y
		ChangedOwnerBalances(true);
	} 
	
	// Ownership transfer
	var xfer = "<?php echo $ord_transfer;?>";	// "N" = Refi.	
	var rpt = "<?php echo $ord_report_type;?>";
	
	if (reptype == "ACCert" || reptype == "Escrow" || reptype == "Demand") {
		RadioSet(document.adiApproveOrder["ord_closing_info"], "Y");
		DisableAll(document.adiApproveOrder["ord_closing_info"]);
	}		
	
	var closeinfo = RadioGet(document.adiApproveOrder["ord_closing_info"]);				
	if (xfer == "N") {
		document.getElementById("divAdminXfer").style.display = "none";
		DisableAll(document.adiApproveOrder['ord_advance_pmts'], "N");		
	} else {
		if (closeinfo == "N") {
			document.getElementById("divClosingMsgs").style.display = "none";
		}
	}

	// Turn off sections not used by collection agencies.
	var camtype = "<?php echo $cam_type;?>";
	if (camtype == "C") {
		document.getElementById("divAssnInfo").style.display = "none";
		document.getElementById("divHomeInfo").style.display = "none";
		var btn = "N";
	} else {
		var btn = "<?php echo $badCA;?>";
	}
	
	if ("<?php echo $ord_closing_info;?>" == "Y") {
		if ("<?php echo $ord_show_closing_msg;?>" == "Y") {
			DisableAll(document.adiApproveOrder['ord_show_closing_msg'], "Y", "N");
		}
	}
	
	// Turn off closing & proration messages, if req'd.
	var show = "<?php echo $ord_show_closing_msg;?>";
	if (show == "N" && promsg == "N") {
		document.getElementById("divClosingMsgs").style.display = "none";
	} else {
		if (show == "N") document.getElementById('closingMsg').style.display = "none";
		if (promsg == "N") document.getElementById('prorationRow').style.display = "none";
	}
	
	// Test-display missing data message.
	if (btn == "Y") {
		document.getElementById("cmdContinue").readOnly = true;
		var warn = "<?php echo $warn;?>";
		if (warn > '') {
			// don't show the alert
		} else {
			var txt = "<?php echo $badCANote;?>";
			var txt = "You cannot continue with this order until the required missing association "
					+ "data has been added:\n" + txt;
			alert(txt);
		}
		
	} else {
		var errMsg = "<?php echo trim($msg);?>";
		if (errMsg > "") {
			alert(errMsg);
			document.getElementById("cmdContinue").value = "Try Again";
		}
	}
	
} // end of not CADocs

// Display forms warning pop-up
var shown = document.getElementById('warning_shown').value;
var there = "<?php if ($ca_warning > '') echo 'Y'; else echo 'N';?>";
if (there == "Y" && shown == "N") {
	alert("Check the Special Handling at the top of this page before approving this order.");
	document.getElementById('warning_shown').value = "Y";
}

ChangedShowNotes(true);

var lend = "<?php echo $ord_lender_id;?>";

var cam = "<?php echo $ord_cam;?>";
if (reptype == "Lender" && lend > 0) {
	// leave row displayed
} else {
	document.getElementById('developerRow').style.display = "none";
}

if (reptype == "Demand") {
	// Zero and hide all "optional" balances.
	document.getElementById("ord_spcl_bal").value = "0.00";
	document.getElementById("ord_addl_bal").value = "0.00";
	document.getElementById("ord_park_bal").value = "0.00";
	document.getElementById("ord_other_bal").value = "0.00";
	document.getElementById("ord_exit1_amt").value = "0.00";
	document.getElementById("ord_exit2_amt").value = "0.00";
	document.getElementById("ord_exit3_amt").value = "0.00";
	document.getElementById("ord_exit4_amt").value = "0.00";
	
	// Special Assessment description is hardcoded on form.
	document.getElementById("ord_addl_desc").value = "";
	// Parking description is hardcoded on form.
	document.getElementById("ord_other_desc").value = "";
	document.getElementById("ord_exit1_desc").value = "";
	document.getElementById("ord_exit2_desc").value = "";
	document.getElementById("ord_exit3_desc").value = "";
	document.getElementById("ord_exit4_desc").value = "";
	document.getElementById('rowSpclBal').style.display = "none";
	document.getElementById('rowAddlBal').style.display = "none";
	document.getElementById('rowParkBal').style.display = "none";
	document.getElementById('rowOtherBal').style.display = "none";
	document.getElementById('rowExit1Bal').style.display = "none";
	document.getElementById('rowExit2Bal').style.display = "none";
	document.getElementById('rowExit3Bal').style.display = "none";
	document.getElementById('rowExit4Bal').style.display = "none";
	
	// assign new titles to remaining balances.
	document.getElementById('asmtBalTitle').innerHTML = 
		"Unpaid Super Priority Assessment Balance :&nbsp;";
	document.getElementById('finesBalTitle').innerHTML = 
		"Demand or Intent to Lien Letter :&nbsp";
	document.getElementById('lateBalTitle').innerHTML = 
		"Notice of Delinquent Assessment :&nbsp;";
	document.getElementById('interestBalTitle').innerHTML = 
		"Intent to Record a Notice of Default Letter :&nbsp;";
	document.getElementById('demandBalTitle').innerHTML = 
		"Notice of Default :&nbsp;";
	document.getElementById('attyBalTitle').innerHTML = 
		"TSG (not to exceed more than one) :&nbsp;";
	document.getElementById('totalBalTitle').innerHTML = 
		"Total Amount Due for Super Priority Lien :&nbsp;";
		
	// Hide sections not wanted.
	document.getElementById("divReportInfo").style.display = "none";
	document.getElementById("divAssnInfo").style.display = "none";
	document.getElementById("divHomeInfo").style.display = "none";
	document.getElementById("divSettlementInfo").style.display = "none";
	document.getElementById("divPaymentInfo").style.display = "none";
	document.getElementById("divAdminXfer").style.display = "none";
	document.getElementById("divClosingMsgs").style.display = "";
	document.getElementById("prorationRow").style.display = "none";
	document.getElementById("colBalancesHeader").style.display = "none";
	document.getElementById("rowNoBalances").style.display = "none";
}

if (reptype == "Occupancy") {
	document.getElementById("constructionRow").style.display = "none";
	document.getElementById("constructionRow2").style.display = "none";
	document.getElementById("controlRow").style.display = "none";
	document.getElementById("refusalRow1").style.display = "none";
	document.getElementById("refusalRow2").style.display = "none";
	document.getElementById("capitalRow").style.display = "none";
	for(x=1; x<14; x++) {
		if (!(document.getElementById("ai" + x) == undefined)) {
			document.getElementById("ai" + x).style.display = "none";
		}
	}
	document.getElementById("ai3a").style.display = "none";
	document.getElementById("ai3b").style.display = "none";
	document.getElementById("ai4a").style.display = "none";
	document.getElementById("ai4b").style.display = "none";
	document.getElementById("latefees").style.display = "none";
}

if (reptype == "CAInfo" || reptype == "Occupancy") {
	document.getElementById('divClosingMsgs').style.display = "none";
	document.getElementById('divBalancesInfo').style.display = "none";
}

if (!(reptype == "Lender")) {
	document.getElementById("constructionRow2").style.display = "none";
}

if (reptype == "Lender" || reptype == "Disclosure") {
	document.getElementById("delinquencyRow").style.display = "";
	document.getElementById("rentalsRow").style.display = "";
} else {
	document.getElementById("delinquencyRow").style.display = "none";
	document.getElementById("rentalsRow").style.display = "none";
}

var repform = "<?php echo $ord_report_form;?>";

if (reptype == "Lender" || reptype == "Disclosure") {
	// leave it visible
} else {
	document.getElementById('amenities').style.display = "none";			
}

// hide/display litigation rows
var val = "<?php echo $ca_lit_suits_filed;?>"
if (val == "N" || val == "B") {
	document.getElementById('ai3b').style.display = "none";
	document.getElementById('ai4').style.display = "none";
	document.getElementById('ai4a').style.display = "none";
	document.getElementById('ai4b').style.display = "none";
	
} else if (val == "S") {
	document.getElementById('ai3b').style.display = "none";
	document.getElementById('ai4').style.display = "none";
	document.getElementById('ai4a').style.display = "none";
	var atty = <?php echo $ca_lit_attorney;?>;
	if (atty == 2) document.getElementById('ai4b').style.display = "none";
	
} else {
	// "Y" - leave all rows showing
}

// hide/display SA rows
/* ids:
	1=bad 1a=lasteff 1b=val for lasteff
	2=lastyear (hide if never)
	3=ineffect now (hide if never)
	4=amt (hide if not now)	
	5=purpose (hide if not now)	
*/
document.getElementById('ai1a1').style.display = "none";
var shown = document.getElementById('ai1').style.display;
if (shown == "none") { 
	// No SA info shown. Hide all SA rows.
	document.getElementById('ai1b').style.display = "none";
	document.getElementById('ai1c').style.display = "none";
	document.getElementById('ai1d').style.display = "none";
	document.getElementById('ai1e').style.display = "none";
	document.getElementById('ai2').style.display = "none";

} else {
	var datelast = "<?php echo $ca_fin_special_date_last;?>";
	if (datelast == "(never)") {
		// only show the planned line (ai2) plus main one.
		document.getElementById('ai1b').style.display = "none";
		document.getElementById('ai1c').style.display = "none";
		document.getElementById('ai1d').style.display = "none";
		document.getElementById('ai1e').style.display = "none";

	} else {
		var spclnow = "<?php echo $ca_fin_special_now;?>";
		var lastyear = "<?php echo $ca_fin_special_last_year;?>";
		if (spclnow == "N") {
			// hide inital amount and Reason
			document.getElementById('ai1d').style.display = "none";
			document.getElementById('ai1e').style.display = "none";
		}
		document.getElementById('ai2').style.display = ""; // planned
	}
}

// SPECIAL FOR RCW 64
var frm = "<?php echo $ord_report_form;?>";
if (frm == "RCW_64") {
	document.getElementById('constructionRow').style.display = "none";
	document.getElementById('constructionRow2').style.display = "none";
	document.getElementById('occupancyRow').style.display = "none";
	document.getElementById('developerRow').style.display = "none";
/* SA ids:
	ai1=title line, including last effective date
	ai1ai=Missing Info (now the last item)
	ai1b=in lastyear (hide if never)
	ai1c=in effect now (hide if never)
	ai1d=initial amt (hide if not now)	
	ai1e=purpose (hide if not now)	
	ai2=planned 
*/
	document.getElementById('ai1').style.display = "none";
	document.getElementById('ai1a1').style.display = "none";
	document.getElementById('ai1b').style.display = "none";
	document.getElementById('ai1c').style.display = "none";
	document.getElementById('ai1d').style.display = "none";
	document.getElementById('ai1e').style.display = "none";
	document.getElementById('ai2').style.display = "none";
//	document.getElementById('ai3').style.display = "";
	document.getElementById('ai3a').style.display = "";
	document.getElementById('ai3b').style.display = "none";
	document.getElementById('ai4').style.display = "none";
	document.getElementById('ai4a').style.display = "none";
	document.getElementById('ai4b').style.display = "none";
	document.getElementById('ai5').style.display = "";
	document.getElementById('ai6').style.display = "";
	document.getElementById('ai7').style.display = "";
	document.getElementById('aiHealth').style.display = "";
	
	document.getElementById('capitalRow').style.display = "none";
	document.getElementById('amenities').style.display = "none";
	document.getElementById('deferredRow').style.display = "none";
	document.getElementById('latefees').style.display = "none";
	document.getElementById('phaseRow').style.display = "none";
	document.getElementById('collectionsRow').style.display = "none";
	document.getElementById('divBalancesInfo').style.display = "";
	document.getElementById('rowNoBalances').style.display = "none";
	document.getElementById('rowBalancesDetail').style.display = "";
	document.getElementById('divSettlementInfo').style.display = "none";
	document.getElementById('divClosingMsgs').style.display = "none";
}
	
ChangedAdvancePmts(false);

var data_needed = <?php if ($lit_data_needed) echo 'true'; else echo 'false';?>;
var complete = <?php if ($lit_data_complete) echo 'true'; else echo 'false';?>;
if (data_needed && !(complete)) {
	var appr = <?php if ($useraction == "Approve") echo 'true'; else echo 'false';?>;
	if (appr) {
		alert("You must complete the missing Lititgation information before you can Approve "
			+ "this order. When you click OK, you will be taken to CA Settings 5 so that "
			+ "you can do so.");
		CASettings(5, 'lit');	
	} else {
		alert("You can Submit this order, but you cannot Approve or deliver it until the "
			+ "missing Litigation information has been provided. Click the link in that "
			+ "section to go to CA Settings 5 when ready to do so.");
	}
}
var doc_needed = <?php if ($lit_doc_needed) echo 'true'; else echo 'false';?>;
var doc_there = <?php if ($lit_doc_there) echo 'true'; else echo 'false';?>;
if (doc_needed && !(doc_there)) {
	alert("CA Settings 5 indicates that a Litigation document should be included, but we "
		+ "don't find that one has been uploaded for this association.\n\n"
		+ "You should upload that document before delivering this order.");
}

var cam = "<?php echo $ord_cam;?>";
if (cam == 6) {
	document.getElementById('rowSpclAdv').style.display = "none";
	document.getElementById('rowMstrAdv').style.display = "none";
	document.getElementById('rowMstrBal').style.display = "none";
}

// show/hide late fees, fines, etc.
ShowHideLates(true);

var actn = document.getElementById("action").value;

if (actn == "generate") {
/*
	Here's the theory:
	This page opens the "please wait" dialog. 	(adiReportDialog.php)
	
	The dialog displays any error or opens the completed PDF report(s) for viewing.
	After opening the report, it submits itself again with buttons to approve/submit
	  the order or not.
*/	  
	document.getElementById("action").value = '';
	var lnk = "adiReportDialog.php?ord=<?php echo $ord;?>&lend=<?php echo $ord_lender_id;?>"
			+ "&type=<?php echo $useraction;?>&form=<?php echo $ord_report_form;?>";
	var params = "toolbar=0, location=0, directories=0, status=0, menubar=0, scrollbars=1, " +
				 "width=375, height=300, top=300, left=300, resizable=1"; 

	var dialog = window.open(lnk, "ReportDialog", params);
//	dialog.focus();

}

document.getElementById("action").value = '';

var pmts = document.getElementById("gotopmts").value;
if (pmts == 'Y') {
	window.onload = function() {
		document.getElementById("gotopmts").focus();
	};
} else if (pmts == 'B') {
	window.onload = function() {
		document.getElementById("gotobals").focus();
	};
}
document.getElementById("gotopmts").value = '';

</script>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
