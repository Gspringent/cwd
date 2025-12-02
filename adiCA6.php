<?php
include_once("adiInclude.php");
SessionSet(false, "adiCA6");
SessionTest("CA6");

/*
	Added 2 new fields, ca_fin_assn_delinq and ca_fin_over_budget.
*/

function Validate($vlu, $msg, $typ)
{
	$vlu .= '';
	if (strlen($vlu) == 0) {
		if ($typ == "select") $erm = " - You must make a selection for " . $msg . ".\\n";
		else $erm = " - You must enter a value for " . $msg . ".\\n";
		return $erm;
	} else {
		return '';
	}
}

/*
	Navigation is different for this group of pages.  Previous and Next refer to pages in the CAx group.  
	No PagePut is done.	Instead, PageGet is used to return the calling page.
	If CASetup is true, different navigation is shown.
*/	
if (array_search("adiAssnInfo.php", $_SESSION['sn_pages']) !== false) $CASetup = true;
else $CASetup = false;

if (PageGet() == "adiCA6.php") PagePop();
$Approving = PageGet() == "adiApproveOrder.php";

$ut 		= $_SESSION['sn_user_type'];
$assn		= $_SESSION['sn_assn'];
$canEdit	= $_SESSION['sn_can_edit'];

if (isset($_SESSION['sn_assn_new'])) $newCA	= $_SESSION['sn_assn_new'];
else $newCA  = 'N';

$err = '';
$lnk = '';
$val = '';
$assnname	= '';
$assncode	= '';
$cam		= 0;
$camname	= '';
$DelinquencyRate30 = '';
$DelinquencyRate60 = '';
$DelinquencyRate90 = '';

$conn = ConnectDB();

$action = NullPost('action');
$saved  = NullPost('saved', 'Y');

if ($action <> 'reload' && isset($_POST['ca_id'])) {	// Load fields from form.

	$ca_clients_id				= $_POST['ca_clients_id'];
	$ca_id 						= $_POST['ca_id'];
	$ca_cam 					= $_POST['ca_cam'];
	$ca_last_update 			= $_POST['ca_last_update'];
	$ca_fin_reporting 			= $_POST['ca_fin_reporting'];
	$ca_fin_as_of_date			= NullPost('ca_fin_as_of_date');
	$ca_fin_budget_beg_month 	= NullPost('ca_fin_budget_beg_month');
	$ca_fin_budget_annual 		= NullPost('ca_fin_budget_annual');
	$ca_fin_operating_bal		= NullPost('ca_fin_operating_bal');
	$ca_fin_bal_sheet_bal		= NullPost('ca_fin_bal_sheet_bal');
	$ca_fin_reserves_annual 	= NullPost('ca_fin_reserves_annual');
	$ca_fin_reserves_bal 		= NullPost('ca_fin_reserves_bal');
	$ca_fin_reserves_10_pct 	= NullPost('ca_fin_reserves_10_pct');
	$ca_fin_asmts_monthly 		= NullPost('ca_fin_asmts_monthly');
	$ca_fin_special_monthly 	= NullPost('ca_fin_special_monthly');
	$ca_fin_special_unpaid 		= NullPost('ca_fin_special_unpaid');
	$ca_fin_delinq_30_count 	= TextToNumber($_POST['ca_fin_delinq_30_count']);
	$ca_fin_delinq_30_amt 		= $_POST['ca_fin_delinq_30_amt'];
	$ca_fin_delinq_60_count 	= TextToNumber($_POST['ca_fin_delinq_60_count']);
	$ca_fin_delinq_60_amt 		= $_POST['ca_fin_delinq_60_amt'];
	$ca_fin_delinq_90_count 	= TextToNumber($_POST['ca_fin_delinq_90_count']);
	$ca_fin_delinq_90_amt 		= $_POST['ca_fin_delinq_90_amt'];
	$ca_fin_bank_stmts 			= NullPost('ca_fin_bank_stmts');
	$ca_fin_separate_accts 		= NullPost('ca_fin_separate_accts');
	$ca_fin_annual_exam_type	= $_POST['ca_fin_annual_exam_type'];
	$ca_fin_sigs_operating 		= TextToNumber($_POST['ca_fin_sigs_operating']);
	$ca_fin_funds_access 		= TextToNumber($_POST['ca_fin_funds_access']);
	$ca_fin_reserves_transfers	= NullPost('ca_fin_reserves_transfers');
	$ca_fin_reserves_2_sigs 	= NullPost('ca_fin_reserves_2_sigs');
	$ca_fin_reserves_study 		= NullPost('ca_fin_reserves_study', "N");
	$ca_fin_last_reserves_study = NullPost('ca_fin_last_reserves_study');
	$ca_fin_cap_exp_amt 		= NullPost('ca_fin_cap_exp_amt');
	$ca_fin_cap_exp_reason		= NullPost('ca_fin_cap_exp_reason');
	$ca_fin_loans				= NullPost('ca_fin_loans', "N");
	$ca_fin_loans_balance 		= NullPost('ca_fin_loans_balance');
	$ca_fin_loans_reason 		= NullPost('ca_fin_loans_reason');
	$ca_fin_loans_from 			= NullPost('ca_fin_loans_from');
	$ca_fin_loans_secured_by 	= NullPost('ca_fin_loans_secured_by');
	$ca_fin_loans_payment		= NullPost('ca_fin_loans_payment');
	$ca_fin_special_date_last 	= NullPost('ca_fin_special_date_last');
	$ca_fin_special_last_year	= NullPost('ca_fin_special_last_year');
	$ca_fin_special_now 		= NullPost('ca_fin_special_now', "N");
	$ca_fin_special_amt 		= NullPost('ca_fin_special_amt');
	$ca_fin_special_reason 		= NullPost('ca_fin_special_reason');
	$ca_fin_special_int 		= NullPost('ca_fin_special_int');
	$ca_fin_special_low 		= NullPost('ca_fin_special_low');
	$ca_fin_special_high 		= NullPost('ca_fin_special_high');
	$ca_fin_special_planned 	= NullPost('ca_fin_special_planned', "N");
	$ca_fin_special_planned_text = NullPost('ca_fin_special_planned_text');
	
	$ca_fin_non_incidental_YN	= NullPost('ca_fin_non_incidental_YN');
	$ca_fin_non_incidental_source = NullPost('ca_fin_non_incidental_source');
	$ca_fin_non_incidental_amt	= NullPost('ca_fin_non_incidental_amt');
	$ca_fin_non_incidental_pct	= NullPost('ca_fin_non_incidental_pct');

	$ca_units_conveyed			= NullPost('ca_units_conveyed');
	$cam_financial_info_default = NullPost('cam_financial_info_default');
	$orig_fin_reporting			= NullPost('orig_fin_reporting');

	// New fields 10-01-2017. Note that source fields are VARCHAR.
	$sa_int_orig				= NullPost('sa_int_orig');
	$sa_min_orig				= NullPost('sa_min_orig');
	$sa_max_orig				= NullPost('sa_max_orig');
	
	// New fields added 08-21-2025
	$ca_fin_assn_delinq			= NullPost('ca_fin_assn_delinq');
	$ca_fin_assn_delinq_text	= NullPost('ca_fin_assn_delinq_text');
	$ca_fin_over_budget			= NullPost('ca_fin_over_budget');
	$ca_fin_over_budget_text	= NullPost('ca_fin_over_budget_text');
			
} else {
	$action = '';
	$sql = "SELECT ca6.*, ca3.ca_units_conveyed, cam.cam_financial_info_default "
		 . "FROM ca6 "
		 . "LEFT JOIN ca3 ON ca6.ca_id = ca3.ca_id "
		 . "LEFT JOIN cam ON ca6.ca_cam = cam.cam_id "
		 . "WHERE ca6.ca_id = " . $assn;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) $err = "Error retrieving association data:<br>" . mysqli_error($conn) . '<br>';
	else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		
		$orig_fin_reporting = $ca_fin_reporting;
		$sa_int_orig		= $ca_fin_special_int;
		$sa_min_orig		= $ca_fin_special_low;
		$sa_max_orig		= $ca_fin_special_high;
		
		$saved = 'Y';
	}
}
	
if ($err == '') {
	$sql = "SELECT ca_name, ca_active, ca_clients_id, ca_type, ca_relationship, ca_state, "
		 . "cam_id, cam_name, cam_alias, cam_type, cam_auto_deliver_days, ca_non_residential_uses "
		 . "FROM ca1 "
		 . "LEFT JOIN cam ON ca_cam = cam_id "
		 . "WHERE ca_id = " . $assn;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) $err = "Error retrieving association data:<br>" . mysqli_error($conn) . '<br>'
					. $sql;
	else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
		$assncode	= $ca_clients_id;
		$cam		= $cam_id;
	}
}

if ($err == '') {
// Correct input.
	if (!strlen($ca_fin_budget_beg_month) > 0) $ca_fin_budget_beg_month = -1;
	
// Calculate the delinquency rate.
	$doors = $ca_units_conveyed;
	$delqt = NumberFromText($ca_fin_delinq_30_count, 'Y');
	if ($doors > 0) {
		$rate = $delqt / $doors;
		$DelinquencyRate30 = number_format($rate * 100,2) . '%';
	} else {
		$DelinquencyRate30 = "(n/a)";
	}
	
	$delqt = NumberFromText($ca_fin_delinq_60_count, 'Y');
	if ($doors > 0) {
		$rate = $delqt / $doors;
		$DelinquencyRate60 = number_format($rate * 100,1) . '%';
	} else {
		$DelinquencyRate60 = "(n/a)";
	}

	$delqt = NumberFromText($ca_fin_delinq_90_count, 'Y');
	if ($doors > 0) {
		$rate = $delqt / $doors;
		$DelinquencyRate90 = number_format($rate * 100,1) . '%';
	} else {
		$DelinquencyRate90 = "(n/a)";
	}
}

// calculate the non-incidental income percentage
if ($err == '') {
	if (strlen($ca_fin_non_incidental_YN) == 0 || strlen($ca_fin_reporting) == 0) {
		// don't change anything
	} elseif ($ca_fin_non_incidental_YN == 'N') {
		$ca_fin_non_incidental_amt = '(None)';
		$ca_fin_non_incidental_pct = '(n/a)';
		$ca_fin_non_incidental_source = '(n/a)';
	} else {
		if ($ca_fin_reporting == 'F') {
			$ca_fin_non_incidental_amt = '(See financials.)';
			$ca_fin_non_incidental_pct = '(See financials.)';
		} elseif ($ca_fin_reporting == 'B') {
			$ca_fin_non_incidental_amt = '(See budget.)';
			$ca_fin_non_incidental_pct = '(See budget.)';
		} else {
			// verify needed amounts are present
			$txt = '';
			if (strlen($ca_fin_budget_annual) == 0) 	 $txt .= " - Annual revenue is missing.\\n";
			if (strlen($ca_fin_non_incidental_amt) == 0) $txt .= " - Non-incidental revenue is missing.\\n";
			if (strlen($txt) == 0) {
				$annual = TextToNumber($ca_fin_budget_annual);
				$non_in = TextToNumber($ca_fin_non_incidental_amt);
				if ($annual == 0) $txt .= " - Annual revenue is zero.\\n";
				if ($non_in == 0) $txt .= " - Please enter the non-incidental annual revenue.\\n";
			}
			if (strlen($txt) > 0) {
			 	// percent can't be calculated
			 	$ca_fin_non_incidental_pct = '';
			 	$val .= $txt;
			} else {
				// calculate percentage
				$ca_fin_non_incidental_pct = 
					round($non_in / $annual * 100, 3);
				if ($ca_fin_non_incidental_pct > 100) {
					$val .= " - The non-incidental revenue is greater than the total revenue.\\n";
				} 
			}
		} // end of financial reporting type tests
	} // end of non-incidental is 'Y'
} // end of no errors

if (($action == 'save' || $action == 'reviewed') && $err == '') {
// validate data
	$val .= Validate($ca_fin_bank_stmts, "Monthly bank statements", "select"); 
	$val .= Validate($ca_fin_sigs_operating, "Number of signatures for operating account", "enter"); 
	$val .= Validate($ca_fin_funds_access, "Number of people with access to funds", "enter");

	$val2 = Validate($ca_fin_separate_accts, "Separate reserves account", "select");
	if ($val2 > '') $val .= $val2;
	else {
		$val .= Validate($ca_fin_reserves_transfers, "Transfers from reserves account", "select");
		$val .= Validate($ca_fin_reserves_2_sigs, "Two signatures for reserves", "select"); 
		$val .= Validate($ca_fin_reserves_bal, "Reserves balance", "enter");
	}
	$val .= Validate($ca_fin_annual_exam_type, "type of Annual Financials Examination", "select");
	
	if (strlen($ca_fin_non_incidental_YN) == 0) {
		$val .= " - Please select Yes or No for non-incidental income.\\n";
	} elseif ($ca_fin_non_incidental_YN == "Y") {
		if (strlen($ca_fin_non_incidental_pct) == 0) {
			$val .= " - The percentage of the non-incidental income is missing.\\n";
		}
		if (strlen($ca_fin_non_incidental_source) == 0 || $ca_fin_non_incidental_source == "(n/a)") {
			$ca_fin_non_incidental_source = "";
			$val .= " - The source of the non-incidental income is needed.\\n";
		}
	}
	if ($ca_fin_assn_delinq == "Y" && ($ca_fin_assn_delinq_text == "" || $ca_fin_assn_delinq_text == "(n/a)")) {
		$val .= " - Please explain the association's delinquency.\\n";
	}
	if ($ca_fin_over_budget == "Y" && ($ca_fin_over_budget_text == "" || $ca_fin_over_budget_text == "(n/a)")) {
		$val .= " - Please explain the item over budget.\\n";
	}
	
		
	$txt = $ca_fin_special_date_last;
	if ($txt == "(never)" || $txt == "(no info)") {
		// it's ok
	} elseif (strlen($txt) != 4 && strlen($txt) != 8) {	// YYYY or Mmm YYYY
		$val .= " - Please enter a valid last special assessment effective date.\\n";
	} 
	$val .= Validate($ca_fin_special_last_year, "Special assessment payments in last year", "select"); 

	$val2 = Validate($ca_fin_special_now, "Special assessment now", "select");
	if ($val2 > '') $val .= $val2;
	else {
		if ($ca_fin_special_int == "U") 
			$val .= " - You must select an interval for the Special Assessment.\\n";
		$val .= Validate($ca_fin_special_int, "Special assessment payment interval", "select"); 
		$val .= Validate($ca_fin_special_low, "Lowest special assessment payment", "enter"); 
		$val .= Validate($ca_fin_special_high, "Highest special assessment payment", "enter");
		$val .= Validate($ca_fin_special_monthly, "Monthly special assessment revenue", "enter"); 
		$val .= Validate($ca_fin_special_unpaid, "Outstanding special assessment amount", "enter");
	}
	$val .= Validate($ca_fin_special_amt, "Special assessment total dollars", "enter"); 
	$val .= Validate($ca_fin_special_reason, "Special assessment reason", "enter"); 
	$val .= Validate($ca_fin_special_planned, "Planned special assessment", "select"); 
	$val .= Validate($ca_fin_special_planned_text, "Planned special assessment reason", "enter");
	
	if ($ca_fin_loans == "Y") {
		$val .= Validate($ca_fin_loans_balance, "Loans balance", "enter"); 
		$val .= Validate($ca_fin_loans_reason, "Loans reason", "enter"); 
		$val .= Validate($ca_fin_loans_from, "Lender names", "enter"); 
		$val .= Validate($ca_fin_loans_secured_by, "Loans security", "enter"); 
		$val .= Validate($ca_fin_loans_payment, "Loan payments", "enter"); 
	}
	
	$val .= Validate($ca_fin_delinq_30_count, "Number of accounts over 30 days", "enter"); 
	$val .= Validate($ca_fin_delinq_30_amt, "30 Day delinquent dollar amount", "enter"); 
	if ($ca_fin_delinq_30_count > 0 && $ca_fin_delinq_30_amt == 0) {
		$val .= " - You must enter the total dollar amount of the 30-day delinquencies.\\n";
	}
	$val .= Validate($ca_fin_delinq_60_count, "Number of accounts over 60 days", "enter"); 
	$val .= Validate($ca_fin_delinq_60_amt, "60 Day delinquent dollar amount", "enter"); 
	if ($ca_fin_delinq_60_count > 0 && $ca_fin_delinq_60_amt == 0) {
		$val .= " - You must enter the total dollar amount of the 60-day delinquencies.\\n";
	}
	$val .= Validate($ca_fin_delinq_90_count, "Number of accounts over 90 days", "enter"); 
	$val .= Validate($ca_fin_delinq_90_amt, "90 Day delinquent dollar amount", "enter"); 
	if ($ca_fin_delinq_90_count > 0 && $ca_fin_delinq_90_amt == 0) {
		$val .= " - You must enter the total dollar amount of the 90-day delinquencies.\\n";
	}

	$val2 = Validate($ca_fin_reporting, "Reporting method", "select");
	if ($val2 > '') {
		$val .= $val2;
	} else { 
		if ($ca_fin_budget_beg_month == -1) {
			$val .= " - You must select a Budget beginning month.\\n"; 
		}
		if (!$ca_fin_as_of_date == "(See financials.)" && !$ca_fin_as_of_date == "(See budget.)") {
			// blank as_of date.
			$val2 = Validate($ca_fin_as_of_date, "As-of date", "enter");
			if ($val2 > '') {
				$val .= $val2;
			// invalid as-of date.
			} elseif (!GoodDate($ca_fin_as_of_date)) {
				$val .= " - The as-of date provided is invalid.\\n";
			// date range of as-of date.
			} else {
				$datetime1 = time();
				$datetime2 = strtotime($ca_fin_as_of_date);
				$val2 = $datetime1 - $datetime2;
				
				if ($val2 < 0) {
					$val .= " - The as-of date cannot be in the future.\\n";
				} else {
					$val2 = $val2 / 24 / 60 / 60;  // converts seconds to days.
					if ($val2 > 400) {
						$val .= " - The as-of date is too far in the past.\\n";
					} else {
						$ca_fin_as_of_date = date("M d, Y", strtotime($ca_fin_as_of_date));
					}
				}
			}
			
			$val .= Validate($ca_fin_budget_annual, "Annual budget", "enter");
			$val .= Validate($ca_fin_asmts_monthly, "Monthly assessment revenue", "enter");
			$val .= Validate($ca_fin_non_incidental_amt, "Annual non-incidental revenue", "enter");
			$val .= Validate($ca_fin_cap_exp_amt, "Capital expendures amount", "enter"); 
			$val .= Validate($ca_fin_cap_exp_reason, "Capital expendures reason", "enter"); 
			$val .= Validate($ca_fin_operating_bal, "Operating account balance", "enter"); 
			$val .= Validate($ca_fin_bal_sheet_bal, "Balance sheet balance", "enter");
			
			if (Validate($ca_fin_separate_accts, "Separate reserves account", "select") == '') {
				if ($ca_fin_separate_accts == "Y") { 
					$val .= Validate($ca_fin_reserves_annual, "Annual reserves contribution", "enter");
					$val .= Validate($ca_fin_reserves_10_pct, "Reserves at 10%", "select");
					$val .= Validate($ca_fin_reserves_bal, "Reserves account balance", "enter");
				}
			}
		}  // end of not See Financials and not See Budget.
	} // end of valid reporting method.
	
	$val .= Validate($ca_fin_reserves_study, "Reserves study", "select"); 
	$val .= Validate($ca_fin_last_reserves_study, "Year of last reserves study", "enter");
	 
	if ($val > '') {
		$val = "You must correct the following before the changes can be saved:\\n\\n" . $val
		     . "\\nPlease review these items and try again.  If a control is locked so that you can't "
			 . "change it, try changing its main category setting, then changing it back.";
		$action = '';
	}
}

if (($action == 'save' || $action == 'reviewed') && $err == '') {
	// post record.  Note that as-of date if validated above.
	$tmpDate = date('Y-m-d H:i:s', time());
	$sql = 'UPDATE `ca6` SET '
	  . "ca_last_update = '" 			. $tmpDate . "', "
	  . 'ca_fin_reporting = "' 			. $ca_fin_reporting . '", '
	  . "ca_fin_as_of_date = '"			. SavePrep($ca_fin_as_of_date) . "', "
	  . 'ca_fin_budget_beg_month = "' 	. $ca_fin_budget_beg_month . '", '
	  . 'ca_fin_budget_annual = "' 		. SavePrep($ca_fin_budget_annual) . '", '
	  . 'ca_fin_operating_bal = "'		. SavePrep($ca_fin_operating_bal) . '", '
	  . 'ca_fin_bal_sheet_bal = "'		. SavePrep($ca_fin_bal_sheet_bal) . '", '
	  . 'ca_fin_reserves_annual = "' 	. SavePrep($ca_fin_reserves_annual) . '", '
	  . 'ca_fin_reserves_bal = "' 		. SavePrep($ca_fin_reserves_bal) . '", '
	  . 'ca_fin_reserves_10_pct = "' 	. $ca_fin_reserves_10_pct . '", '
	  . 'ca_fin_asmts_monthly = "' 		. SavePrep($ca_fin_asmts_monthly) . '", '
	  . 'ca_fin_special_monthly = "' 	. SavePrep($ca_fin_special_monthly) . '", '
	  . 'ca_fin_special_unpaid = "' 	. SavePrep($ca_fin_special_unpaid) . '", '
	  . 'ca_fin_delinq_30_count = "' 	. SavePrep($ca_fin_delinq_30_count) . '", '
	  . 'ca_fin_delinq_30_amt = "' 		. TextToNumber('' . $ca_fin_delinq_30_amt) . '", '
	  . 'ca_fin_delinq_60_count = "' 	. SavePrep($ca_fin_delinq_60_count) . '", '
	  . 'ca_fin_delinq_60_amt = "' 		. TextToNumber('' . $ca_fin_delinq_60_amt) . '", '
	  . 'ca_fin_delinq_90_count = "' 	. SavePrep($ca_fin_delinq_90_count) . '", '
	  . 'ca_fin_delinq_90_amt = "' 		. TextToNumber('' . $ca_fin_delinq_90_amt) . '", '
	  . 'ca_fin_bank_stmts = "' 		. $ca_fin_bank_stmts . '", '
	  . 'ca_fin_separate_accts = "' 	. $ca_fin_separate_accts . '", '
	  . 'ca_fin_annual_exam_type = "'	. $ca_fin_annual_exam_type . '", '
	  . 'ca_fin_sigs_operating = "' 	. SavePrep($ca_fin_sigs_operating) . '", '
	  . 'ca_fin_funds_access = "' 		. SavePrep($ca_fin_funds_access) . '", '
	  . 'ca_fin_reserves_transfers = "'	. $ca_fin_reserves_transfers . '", '
	  . 'ca_fin_reserves_2_sigs = "' 	. $ca_fin_reserves_2_sigs . '", '
	  . 'ca_fin_reserves_study = "' 	. $ca_fin_reserves_study . '", '
	  . 'ca_fin_last_reserves_study = "' . SavePrep($ca_fin_last_reserves_study) . '", '
	  . 'ca_fin_cap_exp_amt = "' 		. SavePrep($ca_fin_cap_exp_amt) . '", '
	  . 'ca_fin_cap_exp_reason = "'		. SavePrep($ca_fin_cap_exp_reason) . '", '
	  . 'ca_fin_loans = "'				. $ca_fin_loans . '", '
	  . 'ca_fin_loans_balance = "' 		. SavePrep($ca_fin_loans_balance) . '", '
	  . 'ca_fin_loans_reason = "' 		. SavePrep($ca_fin_loans_reason) . '", '
	  . 'ca_fin_loans_from = "' 		. SavePrep($ca_fin_loans_from) . '", '
	  . 'ca_fin_loans_secured_by = "' 	. SavePrep($ca_fin_loans_secured_by) . '", '
	  . 'ca_fin_loans_payment = "' 		. SavePrep($ca_fin_loans_payment) . '", '
	  . 'ca_fin_special_date_last = "' 	. SavePrep($ca_fin_special_date_last) . '", '
	  . 'ca_fin_special_last_year = "'	. $ca_fin_special_last_year . '", '
	  . 'ca_fin_special_now = "' 		. $ca_fin_special_now . '", '
	  . 'ca_fin_special_amt = "' 		. SavePrep($ca_fin_special_amt) . '", '
	  . 'ca_fin_special_reason = "' 	. SavePrep($ca_fin_special_reason, false) . '", '
	  . 'ca_fin_special_int = "' 		. $ca_fin_special_int . '", '
	  . 'ca_fin_special_low = "' 		. SavePrep($ca_fin_special_low) . '", '
	  . 'ca_fin_special_high = "' 		. SavePrep($ca_fin_special_high) . '", '
	  . 'ca_fin_special_planned = "' 	. $ca_fin_special_planned . '", '
	  . 'ca_fin_special_planned_text = "' . SavePrep($ca_fin_special_planned_text, false) . '", '
	  . 'ca_fin_non_incidental_YN = "'	. $ca_fin_non_incidental_YN . '", '
	  . 'ca_fin_non_incidental_source = "' . SavePrep($ca_fin_non_incidental_source, false) . '", '
	  . 'ca_fin_non_incidental_amt = "'	. SavePrep($ca_fin_non_incidental_amt) . '", '
	  . 'ca_fin_non_incidental_pct = "'	. $ca_fin_non_incidental_pct . '",'
	  . 'ca_fin_assn_delinq = "'		. $ca_fin_assn_delinq . '", '
	  . 'ca_fin_assn_delinq_text = "'	. SavePrep($ca_fin_assn_delinq_text, false) . '", '
	  . 'ca_fin_over_budget = "'		. $ca_fin_over_budget . '", '
	  . 'ca_fin_over_budget_text = "'	. SavePrep($ca_fin_over_budget_text, false) . '"';
	$sql .= " WHERE ca_id = " . $ca_id;

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to update association data:<br>" . mysqli_error($conn)
			. '<br>SQL was: ' . $sql . '<br>Please contact Tech Support.';
		$action = "error";
	} else {
		$saved = 'Y';
		if ($action == 'reviewed') {
			$action = 'next';
		} else {
			$action = 'saved';
		}
		$ca_last_update = $tmpDate;
		$orig_fin_reporting = $ca_fin_reporting;
		
		if ($ca_fin_special_int != $sa_int_orig 
		||  $ca_fin_special_low != $sa_min_orig
		||  $ca_fin_special_high != $sa_max_orig) {
		
			if ($ca_fin_special_low == "(n/a)" || $ca_fin_special_high == "(n/a)") $newpmt = 0;
			elseif ($ca_fin_special_low != $ca_fin_special_high) $newpmt = 0;  
			else $newpmt = floatval($ca_fin_special_high);
			
			$sql = 'UPDATE ca8 SET '
				.	'ca_closing_spcl_int = "'	. $ca_fin_special_int . '", '
				.	'ca_closing_spcl_pmt = "'	. $newpmt . '"'
				.	' WHERE ca_id = ' . $ca_id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Failed to update CA8 with new special asmt data: " 
				. mysqli_error($conn) . "\n  SQL: " . $sql);
			} else {
				$sa_int_orig = $ca_fin_special_int; 
				$sa_min_orig = $ca_fin_special_low; 
				$sa_max_orig = $ca_fin_special_high;
			}
		}	
	}
}
	
$needsreview = false;
if ($err == '') {
	if (!GoodDate($ca_last_update)) {
		$needsreview = true;
	} elseif ($cam_auto_deliver_days > 0) {
		$tstdte = strtotime($ca_last_update . " + " . $cam_auto_deliver_days . " day");
		if ($tstdte < time()) {
			$needsreview = true;
		}
	}
} 

// Check for record that has not been reviewed.
if (!GoodDate($ca_last_update)) {
	$newCA = 'Y';
	$_SESSION['sn_assn_new'] = 'Y';
}

// Apply navigation.

if ($action == "cainfo") {
	$lnk = "adiAssnInfo.php";
	$action = "goto";
}

if ($action == "cancel") {
	$lnk = PageGet();
	$action = "goto";
}

if ($action == "previous") {
	$lnk = "adiCA5.php";
	$action = "goto";
}

if ($action == "next") {
	$lnk = "adiCA7.php";
	$action = "goto";
}

if ($action == "calist") {
	$_SESSION['sn_pages'] = array("adiMain.php", "adiAssnList.php");
	$lnk = "adiAssnList.php";
	$action = "goto";
}

if ($action == "home") {
	$lnk = "adiMain.php";
	$action = "goto";
}

$camname = HTMLPrep($cam_alias);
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



<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW" />
<meta http-equiv="Cache-control" content="no-cache">

<title>Association Settings 6</title>

<script src="adiInclude.js"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk  = "<?php echo $lnk;?>";
var edtr = "<?php echo $canEdit;?>";

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function Changed()
{
	document.getElementById('cmdSave').disabled = false;
	document.getElementById('cmdCancel').disabled = false;
	document.getElementById("cmdPrev").disabled = true;
	document.getElementById('cmdNext').disabled = true;
	document.getElementById('saved').value = 'N';
	ctlChanged = false;
	HighlightBlankControls(document.adiCA6);
}

function ChangedDelnq()
{
	var conveyed = NumInt(document.getElementById("ca_units_conveyed").value);
	var delinq30 = NumInt(document.getElementById("ca_fin_delinq_30_count").value);
	var dollars30 = NumFloat(document.getElementById("ca_fin_delinq_30_amt").value);
	var delinq60 = NumInt(document.getElementById("ca_fin_delinq_60_count").value);
	var dollars60 = NumFloat(document.getElementById("ca_fin_delinq_60_amt").value);
	var delinq90 = NumInt(document.getElementById("ca_fin_delinq_90_count").value);
	var dollars90 = NumFloat(document.getElementById("ca_fin_delinq_90_amt").value);
	
	document.getElementById("ca_fin_delinq_30_count").style.backgroundColor = "white";
	document.getElementById("ca_fin_delinq_30_amt").style.backgroundColor = "white";
	document.getElementById("ca_fin_delinq_60_count").style.backgroundColor = "white";
	document.getElementById("ca_fin_delinq_60_amt").style.backgroundColor = "white";
	document.getElementById("ca_fin_delinq_90_count").style.backgroundColor = "white";
	document.getElementById("ca_fin_delinq_90_amt").style.backgroundColor = "white";
	
//	document.getElementById("ca_units_conveyed").value = NumFormat(NumInt(conveyed), 0);
	document.getElementById("ca_fin_delinq_30_count").value = NumFormat(NumInt(delinq30), 0);
	document.getElementById("ca_fin_delinq_30_amt").value = NumFormat(NumFloat(dollars30));
	document.getElementById("ca_fin_delinq_60_count").value = NumFormat(NumInt(delinq60), 0);
	document.getElementById("ca_fin_delinq_60_amt").value = NumFormat(NumFloat(dollars60));
	document.getElementById("ca_fin_delinq_90_count").value = NumFormat(NumInt(delinq90), 0);
	document.getElementById("ca_fin_delinq_90_amt").value = NumFormat(NumFloat(dollars90));
	
	
	if (delinq30 == 0) { 
		document.getElementById("ca_fin_delinq_30_amt").value = "0.00";
		document.getElementById("ca_fin_delinq_30_amt").disabled = true;
	} else {
		document.getElementById("ca_fin_delinq_30_amt").disabled = false;
		if (delinq30 > conveyed) {
			document.getElementById("ca_fin_delinq_30_count").style.backgroundColor = "yellow";
			alert("Number delinquent cannot exceed number conveyed.");
			delinq30 = 0;
			document.getElementById("ca_fin_delinq_30_count").value = "";
		}
		if (dollars30 == 0)	{
			document.getElementById("ca_fin_delinq_30_amt").style.backgroundColor = "yellow";
		}
	}

	if (delinq60 == 0) { 
		document.getElementById("ca_fin_delinq_60_amt").value = "0.00";
		document.getElementById("ca_fin_delinq_60_amt").disabled = true;
	} else {
		document.getElementById("ca_fin_delinq_60_amt").disabled = false;
		if (delinq60 > conveyed) {
			document.getElementById("ca_fin_delinq_60_count").style.backgroundColor = "yellow";
			alert("Number delinquent cannot exceed number conveyed.");
			delinq60 = 0;
			document.getElementById("ca_fin_delinq_60_count").value = "";
		}
		if (dollars60 == 0)	{
			document.getElementById("ca_fin_delinq_60_amt").style.backgroundColor = "yellow";
		}
	}
	
	if (delinq90 == 0) { 
		document.getElementById("ca_fin_delinq_90_amt").value = "0.00";
		document.getElementById("ca_fin_delinq_90_amt").disabled = true;
	} else {
		document.getElementById("ca_fin_delinq_90_amt").disabled = false;
		if (delinq90 > conveyed) {
			document.getElementById("ca_fin_delinq_90_count").style.backgroundColor = "yellow";
			alert("Number delinquent cannot exceed number conveyed.");
			delinq90 = 0;
			document.getElementById("ca_fin_delinq_90_count").value = "";
		}
		if (dollars90 == 0)	{
			document.getElementById("ca_fin_delinq_90_amt").style.backgroundColor = "yellow";
		}
	}
	
/*	VALIDATION TURNED OFF PER CLIFF.		
		if (delinq60 > delinq30) {
			document.getElementById("ca_fin_delinq_60_count").style.backgroundColor = "yellow";
			alert("Number over 60 days cannot exceed number over 30 days.  Adjusting.");
			delinq60 = delinq30;
			document.getElementById("ca_fin_delinq_60_count").value = NumFormat(NumInt(delinq60), 0);			
		}
		
		if (dollars60 == 0)	{
			document.getElementById("ca_fin_delinq_60_amt").style.backgroundColor = "yellow";
		}

	VALIDATION TURNED OFF PER CLIFF.		
		if (dollars60 > dollars30) {
			document.getElementById("ca_fin_delinq_60_amt").style.backgroundColor = "yellow";
			alert("Dollars over 60 days cannot exceed dollars over 30 days.  Adjusting.");
			dollars60 = dollars30;
			document.getElementById("ca_fin_delinq_60_amt").value = NumFormat(NumFloat(dollars30));
		}
	}
	
*/		
	if (conveyed > 0) {
		var rate = (delinq30 / conveyed) * 100;
		rate = rate.toFixed(1);
		document.getElementById("DelinquencyRate30").value = rate + "%";
		
		rate = (delinq60 / conveyed) * 100;
		rate = rate.toFixed(1);
		document.getElementById("DelinquencyRate60").value = rate + "%";
		
		rate = (delinq90 / conveyed) * 100;
		rate = rate.toFixed(1);
		document.getElementById("DelinquencyRate90").value = rate + "%";
		
	} else {
		document.getElementById("DelinquencyRate30").value = "(n/a)";
		document.getElementById("DelinquencyRate60").value = "(n/a)";
		document.getElementById("DelinquencyRate90").value = "(n/a)";
	}
	
	Changed();
}

function ChangedDollars(ctlName)
{
	var cam = "<?php echo $ca_cam;?>";
	var ctl = document.getElementById(ctlName);

	// SPECIAL LOGIC FOR CMI - PORTLAND, OR
	if (cam == "12" && ctlName == 'ca_fin_special_unpaid') {
		// accept whatever is typed
	} else {	
		ctl.value = NumFormat(NumFloat(ctl.value));
	}
	
	if (ctlName == "ca_fin_cap_exp_amt") {
		if (ctl.value == "0.00") document.getElementById("ca_fin_cap_exp_reason").value = "(n/a)";
	}
	if (ctlName == 'ca_fin_budget_annual' || ctlName == 'ca_fin_non_incidental_amt') {
		SetNonIncidental();	
	}
	Changed();
}

function ChangedLoans()
{
	var val = RadioGet(document.adiCA6['ca_fin_loans']);
	if (val == "Y") {
		var rep = "<?php echo $ca_fin_reporting;?>";
		
		ctl = document.getElementById("ca_fin_loans_balance");
		if (rep == "V") {
			ctl.disabled = false;
			if (ctl.value == "(n/a)" || ctl.value == "(See financials.)" || ctl.value == "(See budget.)") { 
				ctl.value = '';
			}
			ctl.focus();
			
		} else {
			if (rep == "F") ctl.value = "(See financials.)";
			else ctl.value = "(Contact management.)";
			ctl.disabled = true;
		}
		
		ctl = document.getElementById("ca_fin_loans_reason");
		ctl.disabled = false;
		if (ctl.value == "(n/a)") ctl.value = '';
		
		ctl = document.getElementById("ca_fin_loans_from");
		ctl.disabled = false;
		if (ctl.value == "(n/a)") ctl.value = '';
		
		ctl = document.getElementById("ca_fin_loans_secured_by");
		ctl.disabled = false;
		if (ctl.value == "(n/a)") ctl.value = '';
				
		ctl = document.getElementById("ca_fin_loans_payment");
		ctl.disabled = false;
		if (rep == "V") {
			if (ctl.value == "(n/a)" || ctl.value == "(See financials.)" || ctl.value == "(See budget.)") { 
				ctl.value = '';
			}
		} else {
			if (rep == "F") ctl.value = "(See financials.)";
			else ctl.value = "(See budget.)";
			ctl.disabled = true;
		}
		
	} else {
		document.getElementById("ca_fin_loans_balance").value = "(n/a)";
		document.getElementById("ca_fin_loans_reason").value = "(n/a)";
		document.getElementById("ca_fin_loans_from").value = "(n/a)";
		document.getElementById("ca_fin_loans_secured_by").value = "(n/a)";
		document.getElementById("ca_fin_loans_payment").value = "(n/a)";
		
		document.getElementById("ca_fin_loans_balance").disabled = true;
		document.getElementById("ca_fin_loans_reason").disabled = true;
		document.getElementById("ca_fin_loans_from").disabled = true;
		document.getElementById("ca_fin_loans_secured_by").disabled = true;
		document.getElementById("ca_fin_loans_payment").disabled = true;
	}
	
	Changed();
}

function ChangedNonIncidental()
{
	// Only called when _YN is changed.
	
	noni = RadioGet(document.adiCA6['ca_fin_non_incidental_YN']);
	
	if (noni == 'N') {
		document.getElementById('ca_fin_non_incidental_source').value = '(n/a)';
		document.getElementById('ca_fin_non_incidental_source').backgroundColor = "white";
		document.getElementById('non_incidental_cell').style.display = 'none';
	} else {
		document.getElementById('non_incidental_cell').style.display = '';
		document.getElementById('ca_fin_non_incidental_source').value = '';
		document.getElementById('ca_fin_non_incidental_source').backgroundColor = "yellow";
		document.getElementById('ca_fin_non_incidental_source').focus;
	}
	SetNonIncidental();	// this sets the _amt & _pct fields.
	Changed();
}

function ChangedPayment()
{
	var val = document.getElementById("ca_fin_loans_payment").value;
	val = val.toLowerCase();
	val = NumFormat(NumFloat(val));
	document.getElementById("ca_fin_loans_payment").value = val;
	Changed();
}

function ChangedReportingType()
{
	if (document.getElementById("ca_fin_reporting").value == "F") {
		var txt = "Changing this setting will clear the Budget & Balances entries and replace \n" 
				+ "them with '(See financials.)' \n\n"
				  "Click OK to continue or Cancel to abort.";
		if (confirm(txt)) {
			Changed();
			document.getElementById("ca_fin_as_of_date").value = "(See financials.)";
			document.getElementById("ca_fin_budget_annual").value = "(See financials.)";
			document.getElementById("ca_fin_asmts_monthly").value = "(See financials.)";
			
			// Non-incidental revenue values are set by SetNonIncidental, below.
			
			document.getElementById("ca_fin_cap_exp_amt").value = "(See financials.)";
			document.getElementById("ca_fin_cap_exp_reason").value = "(See financials.)";
			document.getElementById("ca_fin_operating_bal").value = "(See financials.)";
			document.getElementById("ca_fin_reserves_bal").value = "(See financials.)";
			document.getElementById("ca_fin_bal_sheet_bal").value = "(See financials.)";
			document.getElementById("ca_fin_reserves_annual").value = "(See financials.)";
			DisableAll(document.adiCA6['ca_fin_reserves_10_pct'], "F");
			
			if (RadioGet(document.adiCA6["ca_fin_separate_accts"]) == 'Y') {
				document.getElementById("ca_fin_reserves_bal").value = "(See financials.)";
			} else {
				document.getElementById("ca_fin_reserves_bal").value = "(n/a)";
			}
			
			
			if (RadioGet(document.adiCA6["ca_fin_special_now"]) == 'Y') {
				document.getElementById("ca_fin_special_monthly").value = "(See financials.)";
				document.getElementById("ca_fin_special_unpaid").value = "(See financials.)";
				document.getElementById("ca_fin_special_amt").value = "(See financials.)";
			} else {
				document.getElementById("ca_fin_special_monthly").value = "(n/a)";
				document.getElementById("ca_fin_special_unpaid").value = "(n/a)";
				document.getElementById("ca_fin_special_amt").value = "(n/a)";
			}
			
			if (RadioGet(document.adiCA6["ca_fin_loans"]) == 'Y') {
				document.getElementById("ca_fin_loans_payment").value = "(See financials.)";
				document.getElementById("ca_fin_loans_balance").value = "(See financials.)";
			} else {
				document.getElementById("ca_fin_loans_payment").value = "(n/a)";
				document.getElementById("ca_fin_loans_balance").value = "(n/a)";
			}
			
			document.getElementById("ca_fin_as_of_date").disabled = true;
			document.getElementById("ca_fin_budget_annual").disabled = true;
			document.getElementById("ca_fin_asmts_monthly").disabled = true;
			document.getElementById("ca_fin_non_incidental_amt").disabled = true;
			document.getElementById("ca_fin_cap_exp_amt").disabled = true;
			document.getElementById("ca_fin_cap_exp_reason").disabled = true;
			document.getElementById("ca_fin_operating_bal").disabled = true;
			document.getElementById("ca_fin_reserves_bal").disabled = true;
			document.getElementById("ca_fin_bal_sheet_bal").disabled = true;
			document.getElementById("ca_fin_reserves_annual").disabled = true;
			document.getElementById("ca_fin_reserves_bal").disabled = true;
			document.getElementById("ca_fin_special_monthly").disabled = true;
			document.getElementById("ca_fin_special_unpaid").disabled = true;
			document.getElementById("ca_fin_special_amt").disabled = true;
			document.getElementById("ca_fin_loans_payment").disabled = true;
			document.getElementById("ca_fin_loans_balance").disabled = true;
			
		} else {
			SelectSet(document.adiCA6["ca_fin_reporting"], document.getElementById("orig_fin_reporting").value);
		}
		
	} else if (document.getElementById("ca_fin_reporting").value == "B") {
		var txt = "Using this setting will clear the Budget & Balances entries.  Budget-related fields will be \n"
				+ "set to '(See budget.)' and all balance-related fields will read '(Contact management.)'\n\n"
				+ "Click OK to continue or Cancel to abort.";
				
		if (confirm(txt)) {
			Changed();
			document.getElementById("ca_fin_as_of_date").value     = "(None included.)";
			document.getElementById("ca_fin_budget_annual").value  = "(See budget.)";
			document.getElementById("ca_fin_asmts_monthly").value  = "(See budget.)";
			
			// Non-incidental revenue values are set by SetNonIncidental, below.
			
			document.getElementById("ca_fin_cap_exp_amt").value    = "(See budget.)";
			document.getElementById("ca_fin_cap_exp_reason").value = "(Contact management.)";
			document.getElementById("ca_fin_operating_bal").value  = "(Contact management.)";
			document.getElementById("ca_fin_reserves_bal").value  = "(Contact management.)";
			document.getElementById("ca_fin_bal_sheet_bal").value  = "(Contact management.)";
			document.getElementById("ca_fin_reserves_annual").value = "(See budget.)";
			DisableAll(document.adiCA6['ca_fin_reserves_10_pct'], "B");
			
			if (RadioGet(document.adiCA6["ca_fin_separate_accts"]) == 'Y') {
				document.getElementById("ca_fin_reserves_bal").value = "(Contact management.)";
			} else {
				document.getElementById("ca_fin_reserves_bal").value = "(n/a)";
			}
			
			if (RadioGet(document.adiCA6["ca_fin_special_now"]) == 'Y') {
				document.getElementById("ca_fin_special_monthly").value = "(See budget.)";
				document.getElementById("ca_fin_special_unpaid").value = "(Contact management.)";
				document.getElementById("ca_fin_special_amt").value = "(Contact management.)";
			} else {
				document.getElementById("ca_fin_special_monthly").value = "(n/a)";
				document.getElementById("ca_fin_special_unpaid").value = "(n/a)";
				document.getElementById("ca_fin_special_amt").value = "(n/a)";
			}
			
			if (RadioGet(document.adiCA6["ca_fin_loans"]) == 'Y') {
				document.getElementById("ca_fin_loans_payment").value = "(See budget.)";
				document.getElementById("ca_fin_loans_balance").value = "(Contact management.)";
			} else {
				document.getElementById("ca_fin_loans_payment").value = "(n/a)";
				document.getElementById("ca_fin_loans_balance").value = "(n/a)";
			}
			
			document.getElementById("ca_fin_as_of_date").disabled = true;
			document.getElementById("ca_fin_budget_annual").disabled = true;
			document.getElementById("ca_fin_asmts_monthly").disabled = true;
			document.getElementById("ca_fin_non_incidental_amt").disabled = true;
			document.getElementById("ca_fin_cap_exp_amt").disabled = true;
			document.getElementById("ca_fin_cap_exp_reason").disabled = true;
			document.getElementById("ca_fin_operating_bal").disabled = true;
			document.getElementById("ca_fin_reserves_bal").disabled = true;
			document.getElementById("ca_fin_bal_sheet_bal").disabled = true;
			document.getElementById("ca_fin_reserves_annual").disabled = true;
			document.getElementById("ca_fin_reserves_bal").disabled = true;
			document.getElementById("ca_fin_special_monthly").disabled = true;
			document.getElementById("ca_fin_special_unpaid").disabled = true;
			document.getElementById("ca_fin_special_amt").disabled = true;
			document.getElementById("ca_fin_loans_payment").disabled = true;
			document.getElementById("ca_fin_loans_balance").disabled = true;
			
		} else {
			SelectSet(document.adiCA6["ca_fin_reporting"],
				document.getElementById("orig_fin_reporting").value);
		}

	} else {	// Reporting <> "F" and <> "B".
		var txt = "Using this setting will require you to enter actual values for all budget- and balance-related fields.\n\n"
			+ "If you do not have that information immediatey available, you should click 'Cancel' and return when you do.\n\n"
			+ "Otherwise, Click OK to continue.";
				
		if (confirm(txt)) {
			Changed();
			var ctlID = '';
			for (var x = 1; x < 10; x++) {
				switch (x)	{
					case 1:	ctlID = "ca_fin_as_of_date"; break;
					case 2: ctlID = "ca_fin_budget_annual"; break;
					case 3: ctlID = "ca_fin_asmts_monthly"; break;
					case 4: ctlID = "ca_fin_non_incidental_amt"; break;
					case 5: ctlID = "ca_fin_cap_exp_amt"; break;
					case 6: ctlID = "ca_fin_cap_exp_reason"; break;
					case 7: ctlID = "ca_fin_operating_bal"; break;
					case 8: ctlID = "ca_fin_reserves_bal"; break;
					case 9: ctlID = "ca_fin_bal_sheet_bal"; break;
				}
				var ctl = document.getElementById(ctlID);
				ctl.disabled = false;
				if (ctl.value == "(See financials.)" || ctl.value == "(See budget.)" || 
					ctl.value == "(Contact management.)" || ctl.value == "(None included.)") {
					ctl.value = '';
				}
			}
				
			document.getElementById("ca_fin_non_incidental_pct").value = '';

			RadioSet(document.adiCA6['ca_fin_reserves_10_pct'],"");
			EnableAll(document.adiCA6['ca_fin_reserves_10_pct']);
			DisableOne(document.adiCA6['ca_fin_reserves_10_pct'], "B");
			DisableOne(document.adiCA6['ca_fin_reserves_10_pct'], "F");
			
			if (RadioGet(document.adiCA6["ca_fin_separate_accts"]) == 'Y') {
				document.getElementById("ca_fin_reserves_bal").disabled = false;
				document.getElementById("ca_fin_reserves_bal").value = "";
				document.getElementById("ca_fin_reserves_annual").disabled = false;
				document.getElementById("ca_fin_reserves_annual").value = "";
				DisableOne(document.adiCA6['ca_fin_reserves_10_pct'], "A");
			} else {
				RadioSet(document.adiCA6['ca_fin_reserves_10_pct'], "A"); 
				DisableAll(document.adiCA6['ca_fin_reserves_10_pct']);
				document.getElementById("ca_fin_reserves_bal").value = "(n/a)";
				document.getElementById("ca_fin_reserves_bal").disabled = true;
				document.getElementById("ca_fin_reserves_annual").value = "(n/a)";
				document.getElementById("ca_fin_reserves_annual").disabled = true;
			}
				
			if (RadioGet(document.adiCA6["ca_fin_special_now"]) == 'Y') {
				document.getElementById("ca_fin_special_monthly").disabled = false;
				document.getElementById("ca_fin_special_unpaid").disabled = false;
				document.getElementById("ca_fin_special_monthly").value = "";
				document.getElementById("ca_fin_special_unpaid").value = "";
			} else {
				document.getElementById("ca_fin_special_monthly").value = "(n/a)";
				document.getElementById("ca_fin_special_unpaid").value = "(n/a)";
				document.getElementById("ca_fin_special_monthly").disabled = true;
				document.getElementById("ca_fin_special_unpaid").disabled = true;
			}
			
	    	var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
			var dte = new Date();
			document.getElementById('ca_fin_as_of_date').value = 
				months[dte.getMonth()] + ' ' + dte.getFullYear();
			document.getElementById('ca_fin_budget_annual').focus();
		}
	}
	SetNonIncidental();
	HighlightBlankControls(document.adiCA6);
}

function ChangedReserves()
{
	var val = RadioGet(document.adiCA6["ca_fin_reserves_study"]);
	var ctl = document.getElementById("ca_fin_last_reserves_study");
	if (val == 'Y') {
		ctl.disabled = false;
		if (ctl.value == "(n/a)") ctl.value = '';
		ctl.focus();
	} else {
		ctl.value = "(n/a)";
		ctl.disabled = true;
	}
	Changed();
}

function ChangedSAAmt(fld)
{
	Changed();
	var ctl = document.getElementById(fld);
	ctl.value = NumFormat(NumFloat(ctl.value));
	
	var low = document.getElementById('ca_fin_special_low').value;
	var hig = document.getElementById('ca_fin_special_high').value;
	
	if (low > '' && hig > '') {
		low = NumFloat(low);
		hig = NumFloat(hig);
		if (low > hig) alert("Special assessment payment range is invalid.");
	}
}

function ChangedSADate()
{
	var ctl = document.getElementById('ca_fin_special_date_last');
	var str = ctl.value.toLowerCase();
	var back = false;
	var now = RadioGet(document.adiCA6['ca_fin_special_now']);
	
	EnableAll(document.adiCA6['ca_fin_special_last_year']);
	
	str = trim(str);
	
	if (!(str > '')) back = true;
	
	if (str.indexOf("none") > -1 || str.indexOf("never") > -1
	 || str.indexOf("n/a") > -1) {
		ctl.value = "(never)";
		RadioSet(document.adiCA6['ca_fin_special_last_year'], "N");
		DisableAll(document.adiCA6['ca_fin_special_last_year']);
		back = true;
	}
	if (str.indexOf("no info") > -1 || str.indexOf("ukn") > -1
	 || str.indexOf("unk") > -1) {
	 	if (now == "Y") {
	 		ctl.value = "";
	 		alert("As a special assessment is in repayment now, the effective date is required.");
	 	} else {
			ctl.value = "(no info)";
		}
		back = true;
	}
	
	if (!(back)) {
		if (str.length == 4 && !(isNaN(parseInt(str)))) {
			alert("Please enter the month and year.  ('Mmm YYYY')");
			ctl.value = "";
			back = true;
		} else if (str.length < 8) {
			alert("Please enter a valid month and year.  ('Mmm YYYY')");
			ctl.value = "";
			back = true;
		}
	}
	
	if (back) {
		Changed();
		return;
	}
	
	// Split into 2 parts
	str = str.replace("/", " ");
	str = str.replace("-", " ");
	str = str.replace("  ", " ");
	
	var a = str.split(" ");
	
	// How many elements?
	if (a.length == 1 || a.length > 3) {
		ctl.value = '';
		alert("Please enter a valid date.  ('Mmm YYYY')");
		Changed()
		return;
	}
	
	// if 3 elements (day included), remove the day.
	if (a.length == 3) {
		b = new array[a[0], a[3]];
		a = b;
	}
	
	var m = a[0];
	var y = a[1];
	// is year 4 digits?
	if (!(y.length == 4) || isNaN(parseInt(y))) {
		ctl.value = '';
		alert("Year must be 4 digits.  ('Mmm YYYY')");
		Changed()
		return;
	}
	
	// if month is 1 or 2 characters, it must be numeric.
	// if it is 3 or more, it must be alpha.
	if (m.length == 1 || m.length == 2) {
		mnum = parseInt(m);
		if (isNaN(mnum) || mnum < 1 || mnum > 12) {
			ctl.value = '';
			alert("Please use a valid month. (1-12 or Jan-Dec)");
			Changed()
			return;
		}
		m = mnum;
		dte = new Date(m + "/01/2016");
		n = dte.toDateString();
		m = n.substr(4,3);
		
	} else {
		m = m.substr(0,1).toUpperCase() + m.substr(1,99).toLowerCase();
		m = m.substr(0,3);
		if (m == "Jan" || m == "Feb" || m == "Mar" || m == "Apr"
		 || m == "May" || m == "Jun" || m == "Jul" || m == "Aug"
		 || m == "Sep" || m == "Oct" || m == "Nov" || m == "Dec") {
			// it's OK
		} else {
			ctl.value = '';
			alert("Please use a valid month. (1-12 or Jan-Dec)");
			Changed()
			return;
		}
	}
	
	// output the corrected date
	ctl.value = m + ' ' + y;
	
	// blank out and enable the flags
	EnableAll(document.adiCA6['ca_fin_special_last_year']);
	EnableAll(document.adiCA6['ca_fin_special_now']);
	RadioSet(document.adiCA6['ca_fin_special_last_year'], "");
	RadioSet(document.adiCA6['ca_fin_special_now'], "");
	
	Changed();
}

function ChangedSANow()
{
	// total initial dollar amount and purpose are set by ChangedSAOld()

	if (RadioGet(document.adiCA6["ca_fin_special_now"]) == 'Y') {
		// changed from no to yes
		
		// Links
		document.getElementById('spanSALinks').style.display = "none";
		
		// Interval
		document.getElementById("ca_fin_special_int").disabled = false;
		SelectItemRemove(document.adiCA6["ca_fin_special_int"], "(n/a)");
		SelectItemRemove(document.adiCA6["ca_fin_special_int"], "(Select)");
		SelectItemAdd(document.adiCA6["ca_fin_special_int"], "(Select)", "U");
		document.getElementById("ca_fin_special_int").value = 'U';
		document.getElementById("spclAsmtVariesMsg").style.display = "";
		
		// low and high
		ctl = document.getElementById('ca_fin_special_low');
		ctl.disabled = false;
		if (ctl.value == "(n/a)") ctl.value = '';
		
		ctl = document.getElementById('ca_fin_special_high');
		ctl.disabled = false;
		if (ctl.value == "(n/a)") ctl.value = '';
		
		// amount
		ctl = document.getElementById('ca_fin_special_amt');
		ctl.disabled = false;
		if (ctl.value == "(n/a)") ctl.value = '';
		
		// reason
		ctl = document.getElementById('ca_fin_special_reason');
		ctl.disabled = false;
		if (ctl.value == "(n/a)") ctl.value = '';
		
		// last one
		ctl = document.getElementById('ca_fin_special_date_last');
		if (ctl.value == "(never)" || ctl.value == "(no info)") ctl.value = '';
		
		// in past year
		RadioSet(document.adiCA6['ca_fin_special_last_year'], "Y");
		DisableAll(document.adiCA6['ca_fin_special_last_year']);
		
		// Financial fields
		if (document.getElementById("ca_fin_reporting").value == "F") {
			document.getElementById("ca_fin_special_monthly").value = "(See financials.)";
			document.getElementById("ca_fin_special_unpaid").value = "(See financials.)";
			document.getElementById("ca_fin_special_monthly").disabled = true;
			document.getElementById("ca_fin_special_unpaid").disabled = true;
			
		} else if (document.getElementById("ca_fin_reporting").value == "B") {
			document.getElementById("ca_fin_special_monthly").value = "(See budget.)";
			document.getElementById("ca_fin_special_unpaid").value = "(Contact management.)";
			document.getElementById("ca_fin_special_monthly").disabled = true;
			document.getElementById("ca_fin_special_unpaid").disabled = true;

		} else {  // reporting = "V"
			ctl = document.getElementById("ca_fin_special_monthly");
			ctl.disabled = false;
			if (ctl.value == '(n/a)' || ctl.value == "(See budget.)" || ctl.value == "(See financials.)") {
				ctl.value = '';
			}
			ctl = document.getElementById("ca_fin_special_unpaid");
			ctl.disabled = false;
			if (ctl.value == '(n/a)' || ctl.value == "(Contact management.)" || ctl.value == "(See financials.)") {
				ctl.value = '';
			}
		}
			
	} else {
		// changed from yes to no
		
		// links
		document.getElementById('spanSALinks').style.display = "";
		
		// interval
		SelectItemRemove(document.adiCA6["ca_fin_special_int"], "(n/a)", "N");
		SelectItemAdd(document.adiCA6["ca_fin_special_int"], "(n/a)", "N");	
		SelectSet(document.adiCA6['ca_fin_special_int'], 'N');
		document.getElementById("ca_fin_special_int").disabled = true;
		document.getElementById("spclAsmtVariesMsg").style.display = "none";
		
		// low and high
		var ctl = document.getElementById("ca_fin_special_low");
		ctl.value = '(n/a)';
		ctl.disabled = true;
		var ctl = document.getElementById("ca_fin_special_high");
		ctl.value = '(n/a)';
		ctl.disabled = true;
		
		// amount
		ctl = document.getElementById('ca_fin_special_amt');
		ctl.value = "(n/a)";
		ctl.disabled = true;
		
		// reason
		ctl = document.getElementById('ca_fin_special_reason');
		ctl.value = "(n/a)";
		ctl.disabled = true;
		
		// in past year
		if (document.getElementById('ca_fin_special_date_last').value == "(never)") {
			RadioSet(document.adiCA6['ca_fin_special_last_year'], "N");
			DisableAll(document.adiCA6['ca_fin_special_last_year']);
		} else {
			EnableAll(document.adiCA6['ca_fin_special_last_year']);
		}
		// Financial fields
		document.getElementById("ca_fin_special_monthly").value = "(n/a)";
		document.getElementById("ca_fin_special_unpaid").value = "(n/a)";
		document.getElementById("ca_fin_special_monthly").disabled = true;
		document.getElementById("ca_fin_special_unpaid").disabled = true;
	}
	
	Changed();
}

function SALastYear()
{
	var val = RadioGet(document.adiCA6['ca_fin_special_last_year']);
	if (val == "Y") {
		var dte = document.getElementById('ca_fin_special_date_last').value;
		if (dte == "(no info)" || dte == "(never)") {
			document.getElementById('ca_fin_special_date_last').value = "";
			document.getElementById('ca_fin_special_date_last').focus();
		}
	}
	Changed();
}

function SANever()
{
	document.getElementById('ca_fin_special_date_last').value='(never)';
	RadioSet(document.adiCA6['ca_fin_special_last_year'], "N");
	RadioSet(document.adiCA6['ca_fin_special_now'], "N");
	DisableAll(document.adiCA6['ca_fin_special_last_year']);
	DisableAll(document.adiCA6['ca_fin_special_now']);
	ChangedSANow();
}

function SANoInfo()
{
	document.getElementById('ca_fin_special_date_last').value='(no info)';
	ChangedSADate();
}

function ChangedSAPlanned()
{
	var ctl = document.getElementById("ca_fin_special_planned_text");
	if (RadioGet(document.adiCA6["ca_fin_special_planned"]) == 'N') {
		ctl.value = "(n/a)";
		ctl.disabled = true;
	} else {
		ctl.disabled = false;
		if (ctl.value == "(n/a)") ctl.value = '';
	}
	Changed();
}

function ChangedSeparateAccounts()
{
	var val = RadioGet(document.adiCA6["ca_fin_separate_accts"]);
	var camtype = "<?php echo $cam_type;?>";
	
	if (val == 'N') {
		DisableAll(document.adiCA6["ca_fin_reserves_2_sigs"], 'A');
		DisableAll(document.adiCA6["ca_fin_reserves_transfers"], 'A');
		document.getElementById("ca_fin_reserves_bal").value = "(n/a)";
		document.getElementById("ca_fin_reserves_bal").disabled = true;
		DisableAll(document.adiCA6["ca_fin_reserves_10_pct"], 'A');
		document.getElementById('ca_fin_reserves_annual').value = '(n/a)';
		document.getElementById('ca_fin_reserves_annual').disabled = true;
				
	} else {	// separate accounts <> 'N'
	
		EnableAll(document.adiCA6["ca_fin_reserves_2_sigs"], 'A', 'none');
		if (camtype == "M") {
			EnableAll(document.adiCA6["ca_fin_reserves_transfers"], 'A', 'none');
		}
		var typ = document.getElementById("ca_fin_reporting").value;
		var bal = document.getElementById("ca_fin_reserves_bal").value;
		var amt = document.getElementById("ca_fin_reserves_annual").value;
		
		document.getElementById("ca_fin_reserves_bal").disabled = false;
		document.getElementById('ca_fin_reserves_annual').disabled = false;
		document.getElementById("ca_fin_reserves_bal").style.backgroundColor = 'white';
		document.getElementById("ca_fin_reserves_annual").style.backgroundColor = 'white';
		
		if (typ == "V") {
			if (bal == "(n/a)" || bal == "(See budget.)" || bal == "(See financials.)") {
				document.getElementById("ca_fin_reserves_bal").value = "";
				document.getElementById("ca_fin_reserves_bal").style.backgroundColor = 'yellow';
			}
			if (amt == "(n/a)" || amt == "(See budget.)" || amt == "(See financials.)") {
				document.getElementById("ca_fin_reserves_annual").value = "";
				document.getElementById("ca_fin_reserves_annual").style.backgroundColor = 'yellow';
			}
			
		} else if (typ == "F") {
			document.getElementById("ca_fin_reserves_bal").value = "(See financials.)";
			document.getElementById("ca_fin_reserves_bal").disabled = true;
			DisableAll(document.adiCA6["ca_fin_reserves_10_pct"], 'F');
			document.getElementById('ca_fin_reserves_annual').value = '(See financials.)';
			document.getElementById('ca_fin_reserves_annual').disabled = true;
			
		} else {
			document.getElementById("ca_fin_reserves_bal").value = "(Contact management.)";
			document.getElementById("ca_fin_reserves_bal").disabled = true;
			DisableAll(document.adiCA6["ca_fin_reserves_10_pct"], 'B');
			document.getElementById('ca_fin_reserves_annual').value = '(See budget.)';
			document.getElementById('ca_fin_reserves_annual').disabled = true;
		}
	}
	Changed();
}

function ChangedWithText(fld)
{
	if (fld == undefined) {
		alert("No field for ChangedWithText().");
		return;
	}
	var val = RadioGet(document.adiCA6[fld]);
	var txtfld = document.getElementById(fld + "_text");
	txtfld.disabled = false;
	if (val == 'N') {
		txtfld.value = "(n/a)";
		txtfld.disabled = true;
	} else {
		if (txtfld.value == "(n/a)") {
			txtfld.value = '';
		}
	}
	Changed();
}

function SetNonIncidental(ini)
{
	// Sets percent non_incidental value & text
	
	if (ini == undefined) ini = '';
	
	var type = document.getElementById('ca_fin_reporting').value;
	var y_n  = RadioGet(document.adiCA6['ca_fin_non_incidental_YN']);
	var bdgt = document.getElementById('ca_fin_budget_annual').value;
	var oldi = document.getElementById('ca_fin_non_incidental_amt').value;
	var oldp = document.getElementById('ca_fin_non_incidental_pct').value;
	var pct = '';
	var txt = '';
	
	if (y_n == 'N') {
		document.getElementById('ca_fin_non_incidental_source').value = "(n/a)";
		document.getElementById('ca_fin_non_incidental_source').style.backgroundColor = 'white';
		document.getElementById('non_incidental_cell').style.display = 'none';
	} else {
		document.getElementById('non_incidental_cell').style.display = '';
		if (document.getElementById('ca_fin_non_incidental_source').value == "(n/a)") {
			document.getElementById('ca_fin_non_incidental_source').value = "";
		}
		if (document.getElementById('ca_fin_non_incidental_source').value == "") {
			document.getElementById('ca_fin_non_incidental_source').style.backgroundColor = 'yellow';
		} else {
			document.getElementById('ca_fin_non_incidental_source').style.backgroundColor = 'white';
		}
	}
	
	document.getElementById('non_incidental_msg').style.display = "none";
	document.getElementById('non_incidental_pct').style.display = "none";
	document.getElementById('non_incidental_calc').style.display = "none";
	
	if (y_n == 'N') {
		noni = "(None)";
		pct = "(n/a)";
		
	} else if (type == 'B') {
		document.getElementById('non_incidental_cell').style.display = '';
		noni = "(See budget.)";
		pct = "(See budget.)";
				
	} else if (type == 'F') {
		noni = "(See financials.)";
		pct = "(See financials.)";
				
	} else {	
		// actual values are displayed.
		bdgt = NumberFromString(bdgt);
		noni = NumberFromString(oldi);
		if (!(bdgt > 0)) {
			document.getElementById('ca_fin_budget_annual').style.backgroundColor = 'yellow';
			document.getElementById('ca_fin_budget_annual').value = '';
			if (noni > 0) {
				txt = 'Enter a valid amount for the annual operating budget.';
			} else {
				noni = '';
				document.getElementById('ca_fin_non_incidental_amt').style.backgroundColor = 'yellow';
				txt = 'Enter valid amounts for annual budget and non-incidental revenue.';
			}
		} else {
			document.getElementById('ca_fin_budget_annual').style.backgroundColor = 'white';
			if (!(noni > 0)) {
				document.getElementById('ca_fin_non_incidental_amt').style.backgroundColor = 'yellow';
				noni = '';
				txt = 'Enter an amount greater than zero for the non-incidental revenue. If there<br>'
					+ 'is no such revenue, change the setting at the top of the page to "No".';
			
			} else {
				document.getElementById('ca_fin_non_incidental_amt').style.backgroundColor = 'white';
				pct = NumRound(noni / bdgt * 100, 3);
				noni = oldi;
				document.getElementById('non_incidental_calc').style.display = "";
			}
		}
	}

	document.getElementById('ca_fin_non_incidental_amt').value = noni;
	document.getElementById('ca_fin_non_incidental_pct').value = pct;
	document.getElementById('non_incidental_text').innerHTML = txt;

	if (txt > '') document.getElementById('non_incidental_msg').style.display = "";
	else document.getElementById('non_incidental_pct').style.display = "";

	if (!(pct == oldp)) ctlChanged = true;
}

function Cancelled(typ)
{
	//  This routine is also called by all navigation links and buttons.
	
	if (typ == undefined) {
		typ = "cancel";
	}

	var destn = "";
	var txt = "";
	var txt2 = "";
	var saved = document.getElementById('saved').value;
	var setup = "<?php if ($CASetup) echo "Y"; else echo "N";?>";
	var svdte = document.getElementById("ca_last_update").value;
	
	if (saved == "N") {
		if (typ == "cancel")	destn = " and go back to the previous page";
		if (typ == "prev") 		destn = " and go to the previous setup page";
		if (typ == "next") 		destn = " and go to the next setup page";
		if (typ == "calist")	destn = " and go to the list of associations";
		if (typ == "home")		destn = " and go to the Main Menu";
		if (typ == "cainfo")	destn = " and go to the Association Info page";
		
		txt = "You have unsaved changes. (The program may have made some changes automatically.)\n\nTo abort these changes" + destn + ", click OK.  Click Cancel to stay on this page so that you can save the changes.";
	}
	
	if (!(svdte > '')) {
		txt2 = "\n\nNOTE: You must review and save these settings before any orders are processed.";
	}
	
	if (txt > "") {
		if (!(confirm(txt + txt2))) {
			return;
		}
	} else if (txt2 > "") {
		alert(txt2);
	}
	
	SubmitIt(typ);
}

function SaveRec()
{
	var intnew = document.getElementById('ca_fin_special_int').value;
	var minnew = document.getElementById('ca_fin_special_low').value;
	var maxnew = document.getElementById('ca_fin_special_high').value;
	var intold = document.getElementById('sa_int_orig').value;
	var minold = document.getElementById('sa_min_orig').value;
	var maxold = document.getElementById('sa_max_orig').value;

	if (intnew == intold && minnew == minold && maxnew == maxold) {
		// don't show message
	} else {
		var txt = "The payment interval and/or payment amounts for the Special Assessment "
				+ "have been changed.  If you click OK, we will update those values in "
				+ "the Closing Information on page CA Settings 8 when we save any other changes.\n\n"
				+ "To not save any changes click Cancel.\n";
		if (!(confirm(txt))) return false;
	}
	SubmitIt('save');
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiCA6);
	document.adiCA6.submit();
}

//-->
</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	th	{text-align:left; padding-top:10px; font-weight:bold; color:rgb(#a00000)}
	tr	{vertical-align:top}
	td	{padding-right:5px; padding-top:2px}
</style>

</head>
<body>
<div class="container">
<form name="adiCA6" action="adiCA6.php" method="post">

<?php 
	PageHeader("Association Settings 6");
	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));		
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: window.location.replace(' 
			. "'adiMain.php'" .	')">Main Menu</a>';
		die($err);
	} 
?>


<input type="hidden" name="action" 	id="action" value="<?php echo $action;?>" />
<input type="hidden" name="saved" 	id="saved" 	value="<?php echo $saved;?>" />
<input type="hidden" name="ca_id" 	id="ca_id" 	value="<?php echo $ca_id;?>" />
<input type="hidden" name="ca_cam" 	id="ca_cam" value="<?php echo $ca_cam;?>" />
<input type="hidden" name="ca_last_update" 	id="ca_last_update"	value="<?php echo $ca_last_update;?>" />
<input type="hidden" name="ca_units_conveyed" id="ca_units_conveyed" value="<?php echo $ca_units_conveyed;?>" />
<input type="hidden" name="ca_clients_id" id="ca_clients_id" value="<?php echo $ca_clients_id;?>" />
<input type="hidden" name="orig_fin_reporting" id="orig_fin_reporting" value="<?php echo $orig_fin_reporting;?>" />
<input type="hidden" name="cam_financial_info_default" id="cam_financial_info_default" 
	value="<?php echo $cam_financial_info_default;?>" />
	
<input type="hidden" name="sa_int_orig" id="sa_int_orig" value="<?php echo $sa_int_orig;?>" />
<input type="hidden" name="sa_min_orig" id="sa_min_orig" value="<?php echo $sa_min_orig;?>" />
<input type="hidden" name="sa_max_orig" id="sa_max_orig" value="<?php echo $sa_max_orig;?>" />

<table style="width: 99%; border-style: none; border-spacing: 2px; padding: 1px; margin-top:5px">    
    <tr>
      	<td style="vertical-align:top">
        	<table style="border-style: none; border-spacing: 0px; padding: 0px">
	         	<tr>
	            	<td class="bigblack"><?php echo $assnname; ?></td>
	          	</tr>
        	<?php
        	if ($ut == "System Admin") { ?>
	          	<tr>
	            	<td style="padding-top:5px; font-size:110%; font-weight:bold">
	            		<?php echo $camname;?>
	            	</td>
	         	</tr><?php
	        } ?>
	          	<tr>
	            	<td class="largerblue" style="padding-top:5px">General Financial Info, Special Assessments, Loans, Delinquencies, Reserves Study</td>
                </tr>
           </table>
        </td>
                
      	<td class="noright" style="vertical-align: top">
        	<table style="border-style: none; border-spacing: 0px; padding: 0px; float:right">
<?php
	if ($CASetup) { ?>
				<tr> 
					<td class="adiblue noright" style="text-align: center">
				        &larr;&nbsp;<a href="javascript: Cancelled('previous')">Prev</a>&nbsp;&nbsp;
				        <a href="javascript: Cancelled('next')">Next</a>&nbsp;&rarr;
					</td>
				</tr>
				<tr>
					<td class="noright" style="text-align: center">
						<a href="javascript: Cancelled('cainfo')">Assn Info</a>
					</td>
				</tr><?php
	} else { ?>
                <tr>
                	<td class="noright" style="text-align: center">
                		<a href="javascript: Cancelled('cancel')">Back</a>
                	</td>
                </tr>
<?php
	} 
	
	if (!$Approving) { ?>          
	          	<tr>
	            	<td class="noright" style="text-align: center">
	            		<a href="javascript: Cancelled('calist')">Association List</a>
	            	</td>
	          	</tr>
                <tr>
                	<td class="noright" style="text-align: center">
                		<a href="javascript: Cancelled('home')">Main Menu</a>
                	</td>
              	</tr>  
<?php } ?>              
	        </table>
      	</td>
  	</tr>
</table>

<table style="border-style:none; margin-top:12px; border-spacing:2px; padding:2px">
	<tr>
    	<td style="width: 1%; height: 1px"></td>
    	<td style="width: 1%; height: 1px"></td>
    	<td style="width:50%; height: 1px"></td>
    	<td style="height: 1px"></td>
	</tr>
<?php 	  
if ($ca_active == "N") { ?>
	<tr>
      	<td colspan="4" style="text-align: center; font-size: larger; color: red; padding-bottom:5px">
        	<b>This association is not active.</b>
        </td>	  
    </tr><?php
}
if (!GoodDate($ca_last_update)) { ?>
	<tr>
      	<td colspan="4" class="warning" style="text-align:center; padding-top:5px; padding-bottom:5px">
        	The information on this page has never been reviewed!	
        </td>  
    </tr><?php
} elseif ($needsreview) { ?>
	<tr>
    	<td colspan="4" class="warning" style="text-align:center; padding-top:5px; padding-bottom:5px">
        	The information on this page needs to be reviewed.
    	</td>	  
    </tr><?php
}
if ($canEdit == 'N') { ?>
	<tr>
      	<td colspan="4" class="adiblue" style="text-align: center; padding-bottom:5px">
			See your supervisor if any of these settings need to be changed.
		</td>
    <tr><?php
} ?>

	<tr>
    	<td colspan="3" style="text-align: center; padding-bottom:5px">ResaleDocPro ID:&nbsp;<?php echo $ca_id;?></td>
    	<td style="text-align: center; padding-bottom:5px">Client ID:&nbsp;<?php echo $ca_clients_id;?></td>
    </tr>

    <tr>
      <th colspan="4">Reporting Type</th>
    </tr>
    
<?php
if ($cam_financial_info_default == "O") { ?>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Select the type of budget &amp; balances reporting to include in reports.</td>
        <td>
        	<select name="ca_fin_reporting" id="ca_fin_reporting" onchange="ChangedReportingType()" >
            <?php
			 	if ($ca_fin_reporting == '') echo '<option value="" selected="selected">Select</option>';
				$ary = array("B"=>"Print (See budget.)", "F"=>"Print (See financials.)", 
						"V"=>"Print values shown here.");
				OptionsFromArray2($ary, $ca_fin_reporting);?>
            </select>
        </td>
    </tr>
<?php
} else { ?>
	<tr>
    	<td>&nbsp;</td>
        <td colspan="3">
        	Your company requires that all associations<?php
				if ($cam_financial_info_default == "V") 
					echo ' report actual values for budget &amp; financial information.'; 
				elseif ($cam_financial_info_default == "B")
					echo ' use "(See budget.)" for budget &amp; financial information.'; 
				else
					echo ' use "(See financials.)" for budget &amp; financial information.'; 
				?>
            <input type="hidden" name="ca_fin_reporting" id="ca_fin_reporting" 
            	value="<?php echo $cam_financial_info_default;?>" />
        </td>
    </tr>
<?php
} ?>

    <tr><th colspan="4">General Financial Information</th></tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Type of annual independent examination of association's financial operations.</td>
        <td>
        	<select name="ca_fin_annual_exam_type" id="ca_fin_annual_exam_type" onchange="Changed()">
		<?php	if (!$ca_fin_annual_exam_type > '') {
                    echo '<option value="" selected="selected">(Select)</option>';
                }
                $ary = array("C"=>"Compilation", "R"=>"Review", "A"=>"Audit", "N"=>"(None)");
                OptionsFromArray2($ary, $ca_fin_annual_exam_type);
        ?>		
        	</select>
    	</td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Does the association receive copies of bank statements monthly?</td>
        <td>
             <input type="radio" name="ca_fin_bank_stmts" id="ca_fin_bank_stmts" value="Y" onclick="Changed()" <?php if ($ca_fin_bank_stmts == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_fin_bank_stmts" id="ca_fin_bank_stmts" value="N" onclick="Changed()" <?php if ($ca_fin_bank_stmts == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Number of signatures required on checks for operating account.</td>
        <td><input type="text" name="ca_fin_sigs_operating" id="ca_fin_sigs_operating" size="4" onchange="Changed()" value="<?php 
        	if (is_numeric($ca_fin_sigs_operating)) echo number_format($ca_fin_sigs_operating);
        	else echo '';?>" />
        </td>
    </tr>
	<tr>
        <td>&nbsp;</td>
        <td colspan="2">Number of people with access to the association's funds.</td>
        <td><input type="text" name="ca_fin_funds_access" id="ca_fin_funds_access" 
        	size="4" onchange="Changed()" value="<?php 
        	if (is_numeric($ca_fin_funds_access)) echo number_format($ca_fin_funds_access);
        	else echo "";?>" />
        </td>
    </tr>
    <tr>
        <td style="height: 28px"></td>
        <td colspan="2" style="padding-top:5px; height: 28px;">
        	Does the association maintain separate operating and reserves accounts?
		</td>
        <td style="padding-top:5px; height: 28px;">
             <input type="radio" name="ca_fin_separate_accts" id="ca_fin_separate_accts" value="Y" onclick="ChangedSeparateAccounts()" <?php if ($ca_fin_separate_accts == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_fin_separate_accts" id="ca_fin_separate_accts" value="N" onclick="ChangedSeparateAccounts()" <?php if ($ca_fin_separate_accts == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr id="reservesXfersRow">
        <td colspan="2">&nbsp;</td>
        <td>
        	Is the management company prohibited from drawing checks or transfering funds from reserve accounts without board approval?
        </td>
        <td>
             <input type="radio" name="ca_fin_reserves_transfers" id="ca_fin_reserves_transfers" 
             	value="Y" onclick="Changed()" <?php 
             	if ($ca_fin_reserves_transfers == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_fin_reserves_transfers" id="ca_fin_reserves_transfers" 
             	value="N" onclick="Changed()" <?php 
             	if ($ca_fin_reserves_transfers == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_fin_reserves_transfers" id="ca_fin_reserves_transfers" 
             	value="A" onclick="Changed()" <?php 
             	if ($ca_fin_reserves_transfers == "A") echo "checked ";?>/>(n/a)
        </td>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>
        	Are two or more members of the board of directors required to sign any checks drawn on the reserve account?
        	<a id="spclassmts"></a>
		</td>
        <td>
             <input type="radio" name="ca_fin_reserves_2_sigs" id="ca_fin_reserves_2_sigs" value="Y" onclick="Changed()" <?php if ($ca_fin_reserves_2_sigs == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_fin_reserves_2_sigs" id="ca_fin_reserves_2_sigs" value="N" onclick="Changed()" <?php if ($ca_fin_reserves_2_sigs == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_fin_reserves_2_sigs" id="ca_fin_reserves_2_sigs" value="A" onclick="Changed()" <?php if ($ca_fin_reserves_2_sigs == "A") echo "checked ";?>/>(n/a)
        </td>
    </tr>

    <tr>
      <td>&nbsp;</td>
      <td colspan="2">
      		Does the association have any Non-Incidental Business revenue?<br>
      </td>
      <td>
      	<input type="radio" name="ca_fin_non_incidental_YN" id="ca_fin_non_incidental_YN"
      		value="Y" onclick="ChangedNonIncidental()" <?php 
      		if($ca_fin_non_incidental_YN == "Y") echo 'checked ';?>/>Yes
      	<input type="radio" name="ca_fin_non_incidental_YN" id="ca_fin_non_incidental_YN"
      		value="N" onclick="ChangedNonIncidental()" <?php 
      		if($ca_fin_non_incidental_YN == "N") echo 'checked ';?>/>No
      </td>
    </tr>
    <tr>
    	<td colspan="1">&nbsp;</td>
    	<td colspan="2" style="padding-left:10px; padding-bottom:5px">
    		<span class="adiblue" style="font-size:90%">
      		This is any revenue not generated by assessments, fines, and 
			incidental items such as parking stickers or keys. It includes, but 
			is not limited to, revenue from businesses such as food/beverage 
			service, health club, spa, etc.; fees for use of facilities or 
			amenities that are not included in assessments; agreements with 
			telephone, cable or internet providers; and rent of association-owned 
			property.</span>
			<a id="spclasmts"></a> <!-- This is for focus location. -->
		</td>
		<td>&nbsp;</td>
	</tr>
	<tr id="non_incidental_cell">
    	<td colspan="1">&nbsp;</td>
		<td colspan="2" style="padding-top:5px; padding-left:10px">
			<span style="line-height:150%">List the source(s) of the revenue:<br></span>
        	<textarea name="ca_fin_non_incidental_source" id="ca_fin_non_incidental_source" 
        		rows="3" cols="70" 
        		onchange="Changed()"><?php echo $ca_fin_non_incidental_source;?></textarea>
      	</td>
		<td>&nbsp;</td>
    </tr>

    <tr>
      <td>&nbsp;</td>
      <td colspan="2">
      		Is the association past due more than 30 days on any financial obligation?
      </td>
      <td>
      	<input type="radio" name="ca_fin_assn_delinq" id="ca_fin_assn_delinq"
      		value="Y" onclick="ChangedWithText('ca_fin_assn_delinq')" <?php 
      		if($ca_fin_assn_delinq == "Y") echo 'checked ';?>/>Yes
      	<input type="radio" name="ca_fin_assn_delinq" id="ca_fin_assn_delinq"
      		value="N" onclick="ChangedWithText('ca_fin_assn_delinq')" <?php 
      		if($ca_fin_assn_delinq == "N") echo 'checked ';?>/>No
      </td>
    </tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
    	<td>If so, explain.</td>
        <td><textarea name="ca_fin_assn_delinq_text" id="ca_fin_assn_delinq_text" rows="3" cols="50" 
        	onchange="Changed()"><?php echo $ca_fin_assn_delinq_text;?></textarea>
        </td>
    </tr>
    <tr>
      <td>&nbsp;</td>
      <td colspan="2">
      		Is any expenditure or anticipated repair or replacement cost reasonably anticipated to be in excess of 5% of the board-approved annual budget?
      </td>
      <td>
      	<input type="radio" name="ca_fin_over_budget" id="ca_fin_over_budget"
      		value="Y" onclick="ChangedWithText('ca_fin_over_budget')" <?php 
      		if($ca_fin_over_budget == "Y") echo 'checked ';?>/>Yes
      	<input type="radio" name="ca_fin_over_budget" id="ca_fin_over_budget"
      		value="N" onclick="ChangedWithText('ca_fin_over_budget')" <?php 
      		if($ca_fin_over_budget == "N") echo 'checked ';?>/>No
      </td>
    </tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
    	<td>If so, explain.</td>
        <td><textarea name="ca_fin_over_budget_text" id="ca_fin_over_budget_text" rows="3" cols="50" 
        	onchange="Changed()"><?php echo $ca_fin_over_budget_text;?></textarea>
        </td>
    </tr>
		

    <tr><th colspan="4">Special Assessments</th></tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">
        	Month and Year the last special assessment was effective.
        	<span class="adiblue" style="padding-left:20px; font-size:80%">(Mmm YYYY)</span>
        </td>
        <td>
        	<input type="text" name="ca_fin_special_date_last" id="ca_fin_special_date_last" size="10"
            	value="<?php echo $ca_fin_special_date_last;?>" onchange="ChangedSADate()" />
        	<span id="spanSALinks">
                <span style="font-size: smaller; padding-left:10px">
                <a href="javascript: SANever()">None ever passed.</a></span>
                <span style="font-size: smaller; padding-left:10px">
                <a href="javascript: SANoInfo()">No info available.</a></span>
            </span>
        </td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
    	<td colspan="2">Have any special assessment payments been required in the last year?</td>
        <td>
             <input type="radio" name="ca_fin_special_last_year" id="ca_fin_special_last_year" 
             	value="Y" <?php if ($ca_fin_special_last_year == "Y") echo "checked ";?>
             	onclick="SALastYear()" />Yes  
             <input type="radio" name="ca_fin_special_last_year" id="ca_fin_special_last_year" 
             	value="N" <?php if ($ca_fin_special_last_year == "N") echo "checked ";?>
             	onclick="SALastYear()" />No 
        </td>
    </tr>
    
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Aside from past-due accounts, are there any special assessments in repayment now?</td>
        <td>
             <input type="radio" name="ca_fin_special_now" id="ca_fin_special_now" value="Y" 
             	onclick="ChangedSANow()" <?php if ($ca_fin_special_now == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_fin_special_now" id="ca_fin_special_now" value="N" 
             	onclick="ChangedSANow()" <?php if ($ca_fin_special_now == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td colspan="2">
        	<b>Repayment Information</b>
        	<ul class="adiblue" style="font-size:80%; margin-top:2px; margin-bottom:5px;
        		padding-left:30px">
        		<li style="padding-bottom:2px; padding-top:1px">
        			If payments are allowed over time, select the interval and enter lowest and highest recurring payment amounts. If the Interval varies by<br>owner, be sure that Lowest is the lowest Monthly amount and Highest is the highest Annual/Semi-Annual/Quarterly amount.</li>
        		<li>If the entire amount is due in one payment from all owners, select "Single Payment" and enter the lowest and highest <u>total</u> amount due.</li>
        	</ul>
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td style="padding-left:15px">Payment interval.</td>
        <td style="padding-bottom:1px">
        	<select name="ca_fin_special_int" id="ca_fin_special_int" onchange="Changed()" >
        	<?php
				if ($ca_fin_special_int == '') echo '<option value="" selected="selected">(Select)</option>';
				$sql = 'SELECT lu_value, lu_text FROM lu_interval '
				     . 'WHERE lu_value <> "X" '
					 . 'ORDER BY list_order';
				OptionsFromQuery($sql, 0, 1, $ca_fin_special_int);
			?>
            </select>
            <span id="spclAsmtVariesMsg"class="adiblue" style="font-size:80%; padding-left:10px">
            	If owners can have different repayment schedules, select "(Varies)".
            </span>
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td style="padding-left:15px">Lowest total payment amount.</td>
        <td>
        	<input type="text" name="ca_fin_special_low" id="ca_fin_special_low" 
            	size="20" style="text-align:right" onchange="ChangedSAAmt('ca_fin_special_low')" 
                value="<?php echo FormatDollars($ca_fin_special_low);?>" />
            <span class="adiblue" style="font-size: smaller; padding-left:15px">
            	Set to zero if some units are not required to pay.
            </span>
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td style="padding-left:15px">Highest total payment amount.</td>
        <td>
        	<input type="text" name="ca_fin_special_high" id="ca_fin_special_high" 
            	size="20" style="text-align:right" onchange="ChangedSAAmt('ca_fin_special_high')" 
                value="<?php echo FormatDollars($ca_fin_special_high);?>" />
            <span class="adiblue" style="font-size: smaller; padding-left:15px">
            	Cannot be zero.
            </span>
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Total of initial dollar amounts.</td>
        <td>
        	<input type="text" name="ca_fin_special_amt" id="ca_fin_special_amt" 
            	size="20" style="text-align:right" onchange="ChangedDollars('ca_fin_special_amt')" 
                value="<?php echo FormatDollars($ca_fin_special_amt);?>" />
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Reasons/uses of funds.</td>
        <td>
        	<textarea name="ca_fin_special_reason" id="ca_fin_special_reason" rows="5" cols="50" 
            	onchange="Changed()"><?php echo $ca_fin_special_reason;?></textarea>
       	</td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="padding-top:2px">Are any new special assessments planned, or has discussion of a possible new special assessment been recorded in the minutes in the last 90 days?</td>
        <td style="vertical-align: middle; padding-top:2px">
             <input type="radio" name="ca_fin_special_planned" id="ca_fin_special_planned" value="Y" 
             	onclick="ChangedSAPlanned()" <?php if ($ca_fin_special_planned == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_fin_special_planned" id="ca_fin_special_planned" value="N" 
             	onclick="ChangedSAPlanned()" <?php if ($ca_fin_special_planned == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_fin_special_planned" id="ca_fin_special_planned" value="S" 
             	onclick="ChangedSAPlanned()" <?php if ($ca_fin_special_planned == "S") echo "checked ";?>/>
                See Below
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>If Yes or See Below, please explain:</td>
        <td><textarea name="ca_fin_special_planned_text" id="ca_fin_special_planned_text" rows="5" cols="50" 
        	onchange="Changed()"><?php echo $ca_fin_special_planned_text;?></textarea>
        </td>
    </tr>
 
    <tr><th colspan="4">Loans</th></tr>
    <tr>
    	<td>&nbsp;</td>
    	<td colspan="2">Does the association have any outstanding loans?</td>
        <td>
        	<input type="radio" name="ca_fin_loans" id="ca_fin_loans" value="Y" onclick="ChangedLoans()" <?php 
				if($ca_fin_loans == "Y") echo 'checked ';?> />Yes
        	<input type="radio" name="ca_fin_loans" id="ca_fin_loans" value="N" onclick="ChangedLoans()" <?php 
				if($ca_fin_loans != "Y") echo 'checked ';?> />No
        </td>
    </tr>
  <tr>
        <td colspan="2">&nbsp;</td>
        <td>Total outstanding dollar amount.</td>
        <td>
        	<input type="text" name="ca_fin_loans_balance" id="ca_fin_loans_balance" onchange="ChangedDollars()" 
            	size="20" style="text-align:right" value="<?php echo $ca_fin_loans_balance;?>" />
   	  </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Purpose(s) of loan(s).</td>
        <td>
        	<input type="text" name="ca_fin_loans_reason" id="ca_fin_loans_reason" size="50" onchange="Changed()"
        		value="<?php echo $ca_fin_loans_reason;?>" />
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Lender(s).</td>
        <td>
        	<input type="text" name="ca_fin_loans_from" id="ca_fin_loans_from" size="50" onchange="Changed()" 
            	value="<?php echo $ca_fin_loans_from;?>" />
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Security for loan(s).</td>
        <td>
        	<input type="text" name="ca_fin_loans_secured_by" id="ca_fin_loans_secured_by" size="50" 
            	onchange="Changed()" value="<?php echo $ca_fin_loans_secured_by;?>" />
        </td>
    </tr>
    <tr>
        <td colspan="2"><a id="delinquencies"></a>&nbsp;</td>
        <td>Total loan payments due each year.</td>
        <td>
        	<input type="text" name="ca_fin_loans_payment" id="ca_fin_loans_payment" 
            	onchange="ChangedPayment()" size="20" style="text-align:right" 
                value="<?php echo $ca_fin_loans_payment;?>" />&nbsp;
        </td>
    </tr>
    
    <tr>
    	<td colspan="4">
    		<table style="width:100%; text-align:right; border-collapse:collapse">
    			<tr>
			    	<th colspan="2" style="height: 25px; text-align:left; vertical-align:middle">
			        	<b>Owner Delinquencies</b><!-- Note: FHA now allows using 60-Day values. -->
			        </th>
			        <td class="adiblue" style="vertical-align:bottom; font-size:smaller; padding-bottom:3px">
			        	<b>30+ Days</b>
			        </td>
			        <td class="adiblue" style="vertical-align:bottom; font-size:smaller; padding-bottom:3px">
			        	<b>60+ Days</b>
			        </td>
			        <td class="adiblue" style="vertical-align:bottom; font-size:smaller; padding-bottom:3px">
			        	<b>90+ Days</b>
			        </td>
			        <td>&nbsp;</td>
			    </tr>
			    <tr>
			        <td style="width:1%">&nbsp;</td>
			        <td style="width:50%; vertical-align:middle; text-align:left">
			        	Number of homes/units delinquent in assessment payments.
			        </td>
                	<td style="width:79px">
                        <input type="text" name="ca_fin_delinq_30_count" id="ca_fin_delinq_30_count" 
                        size="4" style="text-align:right" onchange="ChangedDelnq()" 
                        value="<?php echo $ca_fin_delinq_30_count;?>" />
                    </td>
                	<td style="width:100px">
                        <input type="text" name="ca_fin_delinq_60_count" id="ca_fin_delinq_60_count" 
                        size="4" style="text-align:right" onchange="ChangedDelnq()" 
                        value="<?php echo $ca_fin_delinq_60_count;?>" />
                    </td>
                	<td style="width:100px">
                        <input type="text" name="ca_fin_delinq_90_count" id="ca_fin_delinq_90_count" 
                        size="4" style="text-align:right" onchange="ChangedDelnq()" 
                        value="<?php echo $ca_fin_delinq_90_count;?>" />
                    </td>
                    <td>&nbsp;</td>
                </tr>
				<tr>
			        <td>&nbsp;</td>
			        <td style="vertical-align: middle; text-align:left">Dollar amount of those delinquencies.</td>
                	<td style="width:100px; text-align:right">
        				<input type="text" name="ca_fin_delinq_30_amt" id="ca_fin_delinq_30_amt" 
                        size="10" style="text-align:right" onchange="ChangedDelnq()"  
                		value="<?php echo FormatDollars($ca_fin_delinq_30_amt);?>" />
                    </td>
                	<td>
        				<input type="text" name="ca_fin_delinq_60_amt" id="ca_fin_delinq_60_amt" 
                        size="10" style="text-align:right" onchange="ChangedDelnq()"  
                		value="<?php echo FormatDollars($ca_fin_delinq_60_amt);?>" />
                    </td>
                	<td>
        				<input type="text" name="ca_fin_delinq_90_amt" id="ca_fin_delinq_90_amt" 
                        size="10" style="text-align:right" onchange="ChangedDelnq()"  
                		value="<?php echo FormatDollars($ca_fin_delinq_90_amt);?>" />
                    </td>
                    <td>&nbsp;</td>
                </tr>
			   	<tr>
			        <td><a id="capexpends"></a>&nbsp;</td>
			        <td style="vertical-align: middle; text-align:left">Calculated delinquency rate.</td>
                	<td>
        				<input type="text" name="DelinquencyRate30" id="DelinquencyRate30" size="10" 
                        style="text-align:right" disabled="disabled" value="<?php echo $DelinquencyRate30;?>" />
                    </td>
                	<td>
        				<input type="text" name="DelinquencyRate60" id="DelinquencyRate60" size="10" 
                        style="text-align:right" disabled="disabled" value="<?php echo $DelinquencyRate60;?>" />
                    </td>
                	<td>
        				<input type="text" name="DelinquencyRate90" id="DelinquencyRate90" size="10" 
                        style="text-align:right" disabled="disabled" value="<?php echo $DelinquencyRate90;?>" />
                    </td>
                    <td>&nbsp;</td>
                </tr>
            </table>
        </td>
    </tr>
	
    
    <tr>
      <th colspan="4">Budget &amp; Financial Statements</th>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Select budget beginning month.</td>
        <td>
          <select name="ca_fin_budget_beg_month" id="ca_fin_budget_beg_month" onchange="Changed()" >
        <?php
				$sql = "SELECT month_num, month_abbr "
					 . "FROM lu_month "
					 . "WHERE month_num <> 0 ORDER BY month_num";
				OptionsFromQuery($sql, 0, 1, $ca_fin_budget_beg_month);
		?>		
          </select>
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">The financial data provided is as of this date.</td>
   	  <td>
      	<input type="text" name="ca_fin_as_of_date" id="ca_fin_as_of_date" size="20" 
        	onchange="Changed()" value="<?php echo $ca_fin_as_of_date;?>" />
      </td>
    </tr>
    <tr>
        <td style="height: 25px"></td>
        <td colspan="2" style="height: 25px">Annual operating budget.</td>
        <td style="height: 25px">
        	<input type="text" name="ca_fin_budget_annual" id="ca_fin_budget_annual" 
            	size="20" style="text-align:right" onchange="ChangedDollars('ca_fin_budget_annual')" 
            	value="<?php echo FormatDollars($ca_fin_budget_annual);?>" />
        </td>
    </tr>
    <tr>
      <td colspan="2">&nbsp;</td>
      <td>Total average <u>monthly</u> assessment revenue from all owners.</td>
        <td>
        	<input type="text" name="ca_fin_asmts_monthly" id="ca_fin_asmts_monthly" 
            	size="20" style="text-align:right" onchange="ChangedDollars('ca_fin_asmts_monthly')" 
                value="<?php echo FormatDollars($ca_fin_asmts_monthly);?>" />
        </td>
    </tr>
    <tr>
      <td colspan="2">&nbsp;</td>
      <td>Total average <u>monthly</u> special assessment revenue from all owners.</td>
        <td>
        	<input type="text" name="ca_fin_special_monthly" id="ca_fin_special_monthly" 
            	size="20" style="text-align:right" onchange="ChangedDollars('ca_fin_special_monthly')" 
                value="<?php echo FormatDollars($ca_fin_special_monthly);?>" />
        </td>
    </tr>
    
    <tr id="non-incidental">
      <td colspan="2">&nbsp;</td>
      <td>
      		Total <u>annual</u> revenue from Non-Incidental business arrangements.<br>
      </td>
      <td>
        	<input type="text" name="ca_fin_non_incidental_amt" id="ca_fin_non_incidental_amt" 
            	size="20" style="text-align:right" onchange="ChangedDollars('ca_fin_non_incidental_amt')" 
                value="<?php echo FormatDollars($ca_fin_non_incidental_amt);?>" />
      </td>
    </tr>
    <tr id="non_incidental_pct">
    	<td colspan="2">&nbsp;</td>
    	<td style="padding-left:20px">Non-incidental business revenue as percentage of budget:</td>
    	<td style="padding-bottom:10px">
        	<input type="text" name="ca_fin_non_incidental_pct" id="ca_fin_non_incidental_pct" 
        		style="text-align:right" disabled="disabled"
                value="<?php echo $ca_fin_non_incidental_pct;?>" />
            <span id="non_incidental_calc" style="font-size:80%; color:gray; padding-left:20px">
            	(Calculated)
            </span>
    	</td>
    </tr> 
    <tr id="non_incidental_msg">
    	<td colspan="2">&nbsp;</td>
    	<td id="non_incidental_text" colspan="2" style="font-weight:bold; color:red; padding-bottom:10px">
    		&nbsp;
    	</td>
    </tr> 

    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Dollar amount of any reserve or major capital expenditures planned in the current fiscal year.</td>
        <td style="vertical-align: middle">
        	<input type="text" name="ca_fin_cap_exp_amt" id="ca_fin_cap_exp_amt" 
            	size="20" style="text-align:right" onchange="ChangedDollars('ca_fin_cap_exp_amt')" 
                value="<?php echo FormatDollars($ca_fin_cap_exp_amt);?>" />
       	</td>
    </tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
        <td style="height: 30px; vertical-align: top">Purpose(s) of capital expenditures.</td>
       	<td style="vertical-align: top">
        	<input type="text" name="ca_fin_cap_exp_reason" id="ca_fin_cap_exp_reason" size="50" value="<?php echo $ca_fin_cap_exp_reason;?>" onchange="Changed()" />
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="vertical-align: bottom">Annual amount allocated to replacement reserves by the budget:</td>
        <td>
        	<input type="text" name="ca_fin_reserves_annual" id="ca_fin_reserves_annual" 
            	size="20" style="text-align:right" onchange="ChangedDollars('ca_fin_reserves_annual')" 
                value="<?php echo FormatDollars($ca_fin_reserves_annual);?>" />
        </td>
    </tr>
    <tr>
      <td colspan="2">&nbsp;</td>
      <td style="padding-right:20px">Is the funding of replacement reserves for major repairs, capital expenditures and deferred maintenance in an amount representing at least 10% of the annual budget?</td>
        <td style="vertical-align: middle">
             <input type="radio" name="ca_fin_reserves_10_pct" id="ca_fin_reserves_10_pct" value="Y" onclick="Changed()" <?php if ($ca_fin_reserves_10_pct == "Y") echo "checked ";?>/>Yes&nbsp;  
             <input type="radio" name="ca_fin_reserves_10_pct" id="ca_fin_reserves_10_pct" value="N" onclick="Changed()" <?php if ($ca_fin_reserves_10_pct == "N") echo "checked ";?>/>No&nbsp; 
             <input type="radio" name="ca_fin_reserves_10_pct" id="ca_fin_reserves_10_pct" value="A" onclick="Changed()" <?php if ($ca_fin_reserves_10_pct == "A") echo "checked ";?>/>(n/a)
<br>
             <input type="radio" name="ca_fin_reserves_10_pct" id="ca_fin_reserves_10_pct" value="B" onclick="Changed()" <?php if ($ca_fin_reserves_10_pct == "B") echo "checked ";?>/>See Budget&nbsp;
             <input type="radio" name="ca_fin_reserves_10_pct" id="ca_fin_reserves_10_pct" value="F" onclick="Changed()" <?php if ($ca_fin_reserves_10_pct == "F") echo "checked ";?>/>
             See Financials
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="padding-top:5px">Operating account balance.</td>
        <td style="padding-top:5px">
        	<input type="text" name="ca_fin_operating_bal" id="ca_fin_operating_bal" 
            	size="20" style="text-align:right" onchange="ChangedDollars('ca_fin_operating_bal')" 
                value="<?php echo FormatDollars($ca_fin_operating_bal);?>" />
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Reserves account balance.</td>
        <td>
        	<input type="text" name="ca_fin_reserves_bal" id="ca_fin_reserves_bal" 
            	size="20" style="text-align:right" onchange="ChangedDollars('ca_fin_reserves_bal')" 
                value="<?php echo FormatDollars($ca_fin_reserves_bal);?>" />
        </td>
    </tr>
    <tr>
        <td style="height: 26px"></td>
        <td colspan="2" style="height: 26px">Balance Sheet balance.</td>
        <td style="height: 26px">
        	<input type="text" name="ca_fin_bal_sheet_bal" id="ca_fin_bal_sheet_bal" 
            	size="20" style="text-align:right" onchange="ChangedDollars('ca_fin_bal_sheet_bal')" 
                value="<?php echo FormatDollars($ca_fin_bal_sheet_bal);?>" />
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Total amount of unpaid special assessments due from all owners.</td>
        <td>
        	<input type="text" name="ca_fin_special_unpaid" id="ca_fin_special_unpaid" 
            	size="20" style="text-align:right" onchange="ChangedDollars('ca_fin_special_unpaid')" 
                value="<?php echo FormatDollars($ca_fin_special_unpaid);?>" />
        </td>
    </tr>
    
    <tr>
      <th colspan="4">Reserves Study</th>
    </tr>
    <tr>
        <td style="height: 24px"></td>
        <td colspan="2" style="height: 24px">Is there a reserves study or other reserves analysis?</td>
        <td style="height: 24px">
             <input type="radio" name="ca_fin_reserves_study" id="ca_fin_reserves_study" value="Y" 
             	onclick="ChangedReserves()" <?php if ($ca_fin_reserves_study == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_fin_reserves_study" id="ca_fin_reserves_study" value="N" 
             	onclick="ChangedReserves()" <?php if ($ca_fin_reserves_study == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Year of last reserves study or reserves analysis.</td>
        <td>
        	<input type="text" name="ca_fin_last_reserves_study" id="ca_fin_last_reserves_study" size="8" 
            	onchange="Changed()" value="<?php echo $ca_fin_last_reserves_study;?>" />
        </td>
    </tr>

    <tr>
        <td colspan="4" style="padding-top:10px"><?php
        	if (GoodDate($ca_last_update)) { ?>
        		<span class="adiblue"><b><i>The information on this page was last updated&nbsp;
				<?php echo date('Y-m-d H:i', strtotime($ca_last_update));?>.</i></b></span><?php
			} else { ?>
				<span class="warning">The information on this page has not been reviewed!</span><?php
			} ?>
        </td>
    </tr>
</table>

<p id="verified" style="margin-top:10px; font-weight:bold; font-size:105%; text-align:center">
      	<input type="checkbox" onclick="SubmitIt('reviewed')">&nbsp;
      	I have reviewed the settings on this page and they are correct.
</p>

<table style="width:99%; border-style:none; margin-top:25px; margin-bottom:10px">
	<tr>
		<td style="width:25%; text-align:center">
			<input type="button" name="cmdPrev" id="cmdPrev" value="&larr; Previous" 
				onclick="Cancelled('previous')" />
		</td>
		<td style="width:25%; text-align:center">
			<input type="button" name="cmdSave" id="cmdSave" value="Save" 
		    	onclick="SaveRec()" />
		</td>
		<td style="width:25%; text-align:center">
			<input type="button" name="cmdCancel" id="cmdCancel" value="Cancel" 
		    	onclick="Cancelled('cancel')" />
		</td>
		<td style="width:25%; text-align:center">
			<input type="button" name="cmdNext" id="cmdNext" value="Next &rarr;" 
				onclick="Cancelled('next')"/>
		</td>
	</tr>
</table>

<script type="text/javascript">

/* INITIALIZE CONTROLS
	If user is not allowed to edit, all controls are set "readOnly" but none of them
	are disabled.  This prevents having to watch changing values during the enabling/
	disabling process or setting values that should be changed based on other values.
*/

	function ControlCheck(fldName, fldValue, fldDisable, fldMsg)
	{
		if (fldName == undefined || fldValue == undefined) return;
		if (!(fldName > '') || !(fldValue) > '') return;
		if (fldDisable == undefined) fldDisable = '';
		if (fldMsg == undefined || !(fldMsg > '')) fldMsg = fldName;
		
		var ctl = document.getElementById(fldName);
		
//if (fldName == "ca_fin_reserves_bal") alert("reserves bal: " + ctl.value);
// (n/a)

		if (!(ctl.value == fldValue)) {
			ctl.value = fldValue;
			ctlChanged = true;
			dfltTxt += " - Set " + fldMsg + " to " + fldValue + ".\n";
		}
		
		if (fldDisable > '') ctl.disabled = true;
	}
	
	var allowEdits = "<?php echo $canEdit;?>";
	ctlChanged = false;		// this is defined in adiInclude.js
	dfltTxt = '';
	
	document.getElementById('spanSALinks').style.display = "none";
		
	if (allowEdits == 'Y') {
		// Special asmt links.
		if (RadioGet(document.adiCA6["ca_fin_special_now"]) == "N") {
			document.getElementById('spanSALinks').style.display = "";
		}
		
		
		// Separate Reserves Account
		var camtype = "<?php echo $cam_type;?>";
		if (RadioGet(document.adiCA6["ca_fin_separate_accts"]) == 'N') {
			DisableAll(document.adiCA6["ca_fin_reserves_transfers"], 'A');
			DisableAll(document.adiCA6["ca_fin_reserves_2_sigs"], 'A');
		} else {
			if (camtype == "M") {
				DisableOne(document.adiCA6["ca_fin_reserves_transfers"], 'A');
			}
			DisableOne(document.adiCA6["ca_fin_reserves_2_sigs"], 'A');
		}
		if (camtype == "M") {
			// don't hide
		} else {
			document.getElementById('reservesXfersRow').style.display = "none";
		}
		
		// Over budget & delinquent
		if (RadioGet(document.adiCA6["ca_fin_assn_delinq"]) == 'N') {
			document.getElementById('ca_fin_assn_delinq_text').disabled = true;
		}
		if (RadioGet(document.adiCA6["ca_fin_over_budget"]) == 'N') {
			document.getElementById('ca_fin_over_budget_text').disabled = true;
		}
		
		// Special Asmts.
		if (RadioGet(document.adiCA6["ca_fin_special_now"]) == 'N') {
			ControlCheck("ca_fin_special_reason", "(n/a)", "Y", "special assessment reason");
			ControlCheck("ca_fin_special_amt", "(n/a)", "Y", "special assessment amount");
			if (!(document.getElementById("ca_fin_special_int").value == "N")) {
				SelectSet(document.adiCA6["ca_fin_special_int"], "N");
				ctlChanged = true;
				dfltTxt += " - Set special assessment interval to '(n/a)'.\n";
			}
			document.getElementById("ca_fin_special_int").disabled = true;
			ControlCheck("ca_fin_special_low", "(n/a)", "Y", "special assessment low payment amount");
			ControlCheck("ca_fin_special_high", "(n/a)", "Y", "special assessment high payment amount");
			ControlCheck("ca_fin_special_monthly", "(n/a)", "Y", "special assessment monthly revenue");
			ControlCheck("ca_fin_special_unpaid", "(n/a)", "Y", "special assessment unpaid balance");
			document.getElementById("spclAsmtVariesMsg").style.display = "none";
			
		} else {
			var rep = "<?php echo $ca_fin_reporting;?>";
			if (rep == "F") {
				ControlCheck("ca_fin_special_amt", "(See financials.)", "Y", "special assessment total amount");
				document.getElementById('ca_fin_special_amt').disabled = true;
			} else if (rep == "B") {
				ControlCheck("ca_fin_special_amt", "(Contact management.)", "Y", "special assessment total amount");
				document.getElementById('ca_fin_special_amt').disabled = true;
			}
			ControlCheck("ca_fin_special_last_year", "Y", "special assessment payments in the past year");
			DisableAll(document.adiCA6['ca_fin_special_last_year']);
			document.getElementById("spclAsmtVariesMsg").style.display = "";
		}
		
		if (RadioGet(document.adiCA6["ca_fin_special_planned"]) == 'N') {
			ControlCheck("ca_fin_special_planned_text", "(n/a)", "Y", "reason for special assessment");
		}
		
		// Delinquencies
		var delinq = document.getElementById("ca_fin_delinq_30_count").value;
		if (delinq == "0") {
			if (document.getElementById('ca_fin_delinq_30_amt').value == "0.00") {
				document.getElementById('ca_fin_delinq_30_amt').disabled = true;
			} else {
				ctlChanged = true;
				dfltTxt += " - Set 30-day delinquency dollars to zero.\n";
			}
		}

		// Loans.
		var val = RadioGet(document.adiCA6['ca_fin_loans']);
		if (val == "N") {
			ControlCheck("ca_fin_loans_balance", "(n/a)", "Y", "loans balance");
			ControlCheck("ca_fin_loans_reason", "(n/a)", "Y", "loans reason");
			ControlCheck("ca_fin_loans_from", "(n/a)", "Y", "loans from");
			ControlCheck("ca_fin_loans_secured_by", "(n/a)", "Y", "loans secured by");
			ControlCheck("ca_fin_loans_payment", "(n/a)", "Y", "loans payment amount");
		} else {
			var rep = "<?php echo $ca_fin_reporting;?>";
			if (rep == "B") {
				ControlCheck("ca_fin_loans_balance", "(Contact management.)", "Y", "loans balance");	
				ControlCheck("ca_fin_loans_payment", "(See budget.)", "Y", "loans payment amount");
			} else if (rep == "F") {
				ControlCheck("ca_fin_loans_balance", "(See financials.)", "Y", "loans balance");	
				ControlCheck("ca_fin_loans_payment", "(See financials.)", "Y", "loans payment amount");
			}
		}

		// Reporting type.
		if (document.getElementById("ca_fin_reporting").value == "B") {
			ControlCheck("ca_fin_as_of_date", "(None included.)", "Y", "financials date");
			ControlCheck("ca_fin_budget_annual", "(See budget.)", "Y", "annual budget");
			ControlCheck("ca_fin_asmts_monthly", "(See budget.)", "Y", "monthly assessment revenue");
			var tst = RadioGet(document.adiCA6['ca_fin_non_incidental_YN']);
			if (tst == 'Y') {
				ControlCheck("ca_fin_non_incidental_amt", "(See budget.)", 
					"Y", "annual non-incidental revenue");
			} else if (tst == 'N') {
				ControlCheck("ca_fin_non_incidental_amt", "(None)", 
					"Y", "annual non-incidental revenue");
			}	
			ControlCheck("ca_fin_cap_exp_amt", "(See budget.)", "Y", "capital expenditures amount");
			ControlCheck("ca_fin_cap_exp_reason", "(Contact management.)", "Y", "capital expenditures reason")
			ControlCheck("ca_fin_operating_bal", "(Contact management.)", "Y", "operating account balance");
			
			ControlCheck("ca_fin_bal_sheet_bal", "(Contact management.)", "Y", "balance sheet balance");
			ControlCheck("ca_fin_reserves_annual", "(See budget.)", "Y", "annual reserves contribution");
			DisableAll(document.adiCA6["ca_fin_reserves_10_pct"], 'B', 'N', "10 percent reserves");
			
			if (RadioGet(document.adiCA6["ca_fin_separate_accts"]) == 'N') {
				ControlCheck("ca_fin_reserves_bal", "(n/a)", "Y", "reserves balance");
			} else {
				ControlCheck("ca_fin_reserves_bal", "(Contact management.)", "Y", "reserves balance");
			}
			
			if (RadioGet(document.adiCA6["ca_fin_special_now"]) == 'N') {
				ControlCheck("ca_fin_special_monthly", "(n/a)", "Y", "monthly special assessment revenue");
				ControlCheck("ca_fin_special_unpaid", "(n/a)", "Y", "unpaid special assessments");
			} else {
				ControlCheck("ca_fin_special_monthly", "(See budget.)", "Y", "monthly special assessment revenue");
				ControlCheck("ca_fin_special_unpaid", "(Contact management.)", "Y", "unpaid special assessments");
			}
		
		} else if (document.getElementById("ca_fin_reporting").value == "F") {
			ControlCheck("ca_fin_as_of_date", "(See financials.)", "Y", "financials as-of date");
			ControlCheck("ca_fin_budget_annual", "(See financials.)", "Y", "annual budget");
			ControlCheck("ca_fin_asmts_monthly", "(See financials.)", "Y", "monthly assessment revenue");
			var tst = RadioGet(document.adiCA6['ca_fin_non_incidental_YN']);
			if (tst == 'Y') {
				ControlCheck("ca_fin_non_incidental_amt", "(See financials.)", 
					"Y", "annual non-incidental revenue");
			} else if (tst == 'N') {
				ControlCheck("ca_fin_non_incidental_amt", "(None)", 
					"Y", "annual non-incidental revenue");
			}	
			ControlCheck("ca_fin_cap_exp_amt", "(See financials.)", "Y", "capital expenditures amount");
			ControlCheck("ca_fin_cap_exp_reason", "(See financials.)", "Y", "capital expenditures reason")
			ControlCheck("ca_fin_operating_bal", "(See financials.)", "Y", "operating account balance");
			
			
			if (RadioGet(document.adiCA6["ca_fin_separate_accts"]) == 'N') {
				ControlCheck("ca_fin_reserves_bal", "(n/a)", "Y", "reserves account balance");
			} else {
				ControlCheck("ca_fin_reserves_bal", "(See financials.)", "Y", "reserves account balance");
			}
			
			ControlCheck("ca_fin_bal_sheet_bal", "(See financials.)", "Y", "balance sheet balance");
			ControlCheck("ca_fin_reserves_annual", "(See financials.)", "Y", "annual reserves contribution");
			DisableAll(document.adiCA6["ca_fin_reserves_10_pct"], 'F', 'N');
			
			if (RadioGet(document.adiCA6["ca_fin_special_now"]) == 'N') {
				ControlCheck("ca_fin_special_monthly", "(n/a)", "Y", "monthly special assessment revenue");
				ControlCheck("ca_fin_special_unpaid", "(n/a)", "Y", "unpaid special assessments");
			} else {
				ControlCheck("ca_fin_special_monthly", "(See financials.)", "Y", "monthly special assessment revenue");
				ControlCheck("ca_fin_special_unpaid", "(See financials.)", "Y", "unpaid special assessments");
			}
			
		} else {	//Reporting type = "V".
			if (RadioGet(document.adiCA6["ca_fin_separate_accts"]) == 'N') {
				ControlCheck("ca_fin_reserves_bal", "(n/a)", "Y", "reserves account balance");
			}
			var tst = RadioGet(document.adiCA6['ca_fin_non_incidental_YN']);
			var amt = document.getElementById('ca_fin_non_incidental_amt');
			if (tst == 'Y') {
				if (amt == "(See budget.)" || amt == "(See financials.)") {
					document.getElementById('ca_fin_non_incidental_amt').value = "";
					dfltTxt += " - Set annual non-incidental revenue to blank.\n";
				}
			} else if (tst == 'N') {
				ControlCheck("ca_fin_non_incidental_amt", "(None)", 
					"Y", "annual non-incidental revenue");
			}	
		
			var annual = document.getElementById('ca_fin_reserves_annual').value;
			annual = StringToNumber(annual, 2);
			if (!(IsNumeric(annual))) {
				document.getElementById('ca_fin_reserves_annual').value = '';
				ControlChanged = "Y";
				dfltTxt += " - Cleared reserves annual contribution. (A dollar amount is required.)\n";
			}

			var pct = RadioGet(document.adiCA6["ca_fin_reserves_10_pct"]);
			if (pct == 'A' || pct == "B" || pct == "F") {	// bad
				OptionSet(document.adiCA6["ca_fin_reserves_10_pct"],'');
			}
			DisableOne(document.adiCA6["ca_fin_reserves_10_pct"], 'A');		
			DisableOne(document.adiCA6["ca_fin_reserves_10_pct"], 'B');	
			DisableOne(document.adiCA6["ca_fin_reserves_10_pct"], 'F');	
			
			var sanow = RadioGet(document.adiCA6["ca_fin_special_now"]);
			if (!(sanow == 'Y')) {
				ControlCheck("ca_fin_special_monthly", "(n/a)", "Y", "monthly special assessment revenue");
				ControlCheck("ca_fin_special_unpaid", "(n/a)", "Y", "unpaid special assessments");
			}
		}

		if (!(document.getElementById("ca_fin_reporting").value == "V")) {
			// Disable inputs.
			document.getElementById("ca_fin_as_of_date").disabled = true;
			document.getElementById("ca_fin_budget_annual").disabled = true;
			document.getElementById("ca_fin_asmts_monthly").disabled = true;
			document.getElementById("ca_fin_non_incidental_amt").disabled = true;
			document.getElementById("ca_fin_cap_exp_amt").disabled = true;
			document.getElementById("ca_fin_cap_exp_reason").disabled = true;
			document.getElementById("ca_fin_operating_bal").disabled = true;
			document.getElementById("ca_fin_reserves_bal").disabled = true;
			document.getElementById("ca_fin_bal_sheet_bal").disabled = true;
			document.getElementById("ca_fin_reserves_annual").disabled = true;
			document.getElementById("ca_fin_reserves_bal").disabled = true;
			document.getElementById("ca_fin_special_monthly").disabled = true;
			document.getElementById("ca_fin_special_unpaid").disabled = true;			
		}
		
		// Reserves Study
		if (RadioGet(document.adiCA6["ca_fin_reserves_study"]) == 'N') {
			ControlCheck("ca_fin_last_reserves_study", "(n/a)", "Y", "last reserves study"); 
		}
		
		// Non-incidental revenue.
		SetNonIncidental('ini');
		if (document.getElementById('non_incidental_pct').style.display == "none") {
		}
	
		HighlightBlankControls(document.adiCA6);
		
		// Set buttons
		var app = "<?php if ($Approving) echo 'Y'; else echo 'N';?>";
		if (app == "Y") {
			document.getElementById('cmdNext').style.display = 'none';
			document.getElementById('cmdPrev').style.display = 'none';
		}			
		document.getElementById('cmdSave').disabled = true;
		document.getElementById('cmdCancel').disabled = true;
		
		if (ctlChanged || document.getElementById('saved').value == "N") Changed();

		var firstpass = "<?php if (isset($_POST['action'])) echo 'N'; else echo 'Y';?>";
		if (firstpass == "Y") {
		
			if (dfltTxt > '') { 
				dfltTxt = "We set the following defaults when loading this page:\n" 
					+ dfltTxt + "\nPlease verify those items and save the changes before leaving.";
				alert (dfltTxt);
			} else if (ctlChanged) {
				alert ("We have set some defaults when loading this page.  Please review the page\n"
					+ "and save the changes before leaving.");
			}
			
			var elem = document.adiCA6.elements;
			for(var i = 0; i < elem.length; i++) {
				if (elem[i].style.backgroundColor == "yellow") {
					alert("There are missing required fields on this page that must be \n"
						+ "completed before it can saved.");
					break;
				}
			}
			
		}
		
		// Forces reload if reporting has changed on cam level.
		var camReporting = "<?php echo $cam_financial_info_default;?>";
		var caReporting = "<?php echo $ca_fin_reporting;?>";
		if (camReporting == "O") {
			// don't do anything
		} else {
			if (!(caReporting == camReporting)) SubmitIt('');
		}
								
		if (ctlChanged) alert("We set default values for some of the fields.  Please review and save the changes.");
	
	} else {
		// Make all controls except buttons readOnly.
		ReadOnlyAllControls(document.adiCA6);
		// Hide Save & Cancel
		document.getElementById('cmdSave').style.display = "none";
		document.getElementById('cmdCancel').style.display = "none";
		// Hide verification line
		document.getElementById('verified').style.display = "none";
	}
	
	var val = "<?php echo $val;?>";
	if (val > '') alert(val);
	
	var actn = document.getElementById("action").value;
	if (actn == "saved") alert("Your changes have been saved.");
	document.getElementById("action").value = '';
	ctlChanged = false;
	
</script>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
