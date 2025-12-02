<?php
//ini_set('memory_limit', '150M');

include_once("adiInclude.php");
include_once("eUnifyBalances.php");
SessionSet(false, "adiTestLenderPHP");

/*
	Opens as a dialog upon clicking a link on the LenderQuestion page. Processes the PHP code
	  snippet for Skip and Default and displays any PHP errors found. Is not called for the
	  PHP Override because that requires fetching different data.
	Uses data from order TST_00164028.
	  
	2022-04-31
		Created by Bruce.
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

function SA_Text($includePmts=false)
{
	global $aryInt2, $ca_fin_special_now, $ca_fin_special_planned, $ca_fin_special_reason,
		$ca_fin_special_planned_text, $ca_fin_special_amt, $ca_fin_special_low, 
		$ca_fin_special_high, $ca_fin_special_int, $ord_lender_id;
	$txt = '';
	if ($ca_fin_special_now == 'N' && $ca_fin_special_planned == "N") {
		$txt = "(n/a)";
	} else {
		if ($ca_fin_special_now == 'Y') {
			$txt = "Current:\r\n  Reason: " . $ca_fin_special_reason;
			if ($includePmts) {
				$txt .= "\r\n  Original Amount: ";
				if (!is_numeric($ca_fin_special_amt)) $txt .= $ca_fin_special_amt;
				else $txt .= "$" . number_format($ca_fin_special_amt, 2);
				$txt .= "\r\n  Repayment Terms: $" . number_format($ca_fin_special_low, 2);
				if ($ca_fin_special_low != $ca_fin_special_high) {
					$txt .= " - " . number_format($ca_fin_special_high, 2);
				}
				if ($ca_fin_special_int == 'V') {
					$txt .= " at intervals that vary by owner.";
				} else {
					$txt .= " " . $aryInt2[$ca_fin_special_int] . " per owner.";
				}
				if ($ord_lender_id == 78) {  // United Wholesale Condo
					$txt .= "\r\n  Unit Owner's Monthly Obligation: $";
					if ($ca_fin_special_low == $ca_fin_special_high && $ca_fin_special_int == "M") {
						$txt .= number_format($ca_fin_special_low, 2);
					}
				}
			}
		}
			
		if (strlen($txt) > 0 && $ca_fin_special_planned == 'Y') $txt .= "\r\n";
		if ($ca_fin_special_planned == 'Y') {
			$txt .= "Planned:\r\n  Reason: " . $ca_fin_special_planned_text;
			if ($includePmts) {
				$txt .= "\r\n  Original Amount: (not yet determined)";
				$txt .= "\r\n  Repayment Terms: (not yet determined)";
			}
		}
	}
	return $txt;
}

global $ord_last_update, $ca_facilities_complete, $ca_const_finished, $conn, $ord_asmt_bal, 
	$ord_mstr_bal, $ord_spcl_bal, $ord_addl_bal, $ord_other_bal, $ord_late_fees_bal, $ord_interest_bal, 	$ord_demand_fees_bal, $ord_atty_fees_bal, $ord_balances_date, $ca_const_type, $ca_const_finished,
	$ca_const_year_converted, $monthAry, $ca_fin_delinq_30_count, $ca_fin_delinq_60_count, 
	$ca_fin_delinq_90_count, $ca_fin_delinq_30_amt, $ca_fin_delinq_60_count, $ca_fin_delinq_90_count;

ini_set('display_errors', 1);
error_reporting(E_ALL);

// Get session vars.
$ut 	= $_SESSION['sn_user_type'];
$un		= $_SESSION['sn_user_name'];
if (isset($_SESSION['sn_order_id']) && $_SESSION['sn_order_id'] > 0) {
	$ord = $_SESSION['sn_order_id'];
} else {
	$ord = -1;
}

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
$showHome 	= true;
$showCA 	= true;
$oldest_msg = '';
$eUnify_bad = '';

// holds critical info found to be missing in set up
$missing_info = false;
$missing_text = '';

$intTerms = array(
	"1"=>"(One Payment)", "A"=>"Year", "M"=>"Month", "N"=>"(error)", "O"=>"(Special)",
	"Q"=>"Quarter", "S"=>"6 months", "U"=>"(error)", "V"=>"(error)", "X"=>"(error)"
);

$advNum = array(0=>"(none)", 1=>"1", 2=>"2", 3=>"3", 4=>"4", 5=>"5" ,6=>"6", 7=>"7", 8=>"8",
	9=>"9", 10=>"10", 11=>"11", 12=>"12");
$aryPmts = array("asmt", "spcl", "mstr", "addl", "other", "park");

$aryQuestions = array();
$action = "initialize";

// 	var url = "adiTestLenderPHP.php?frm=" + frm + "&ques=" + ques + "&type=" + type;

$test_form = $_GET['frm'];
$test_ques = $_GET['ques'];
$test_type = $_GET['type'];
$test_code = '';

$ret = "(No Return)";

$conn = ConnectDB();

if ($ord == -1) {
	$sql = 'SELECT MAX(ord_id) FROM orders WHERE ord_lender_id > 0';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = 'Query for last SmartForm order failed:<br>&emsp;' . $sql;
	} else {
		$row = mysqli_fetch_row($qry);
		$ord = $row[0];
		mysqli_free_result($qry);
	}
}

// Generate the Interval select list array.
// Lists will call with OptionsFromSubArray2($aryInt, $selValue='')
global $aryInt, $aryInt2;
$aryInt = array();
$aryInt2 = array();
$intSQL = "SELECT lu_value, lu_text FROM lu_interval "
		. "ORDER BY list_order";
$qry = mysqli_query($conn, $intSQL);
if (!$qry) die("Interval query failed. Contact Tech Support.");
while ($row = mysqli_fetch_row($qry)) {
	$aryInt[] = array($row[0] => $row[1]);
	$aryInt2[$row[0]] = $row[1];
}
mysqli_free_result($qry);

if ($action == "initialize") {
	// Get order data.
	$sql = "SELECT * FROM orders WHERE ord_id = " . $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		mysqli_close($conn);
		die("Failed query: <br>" . mysqli_error($conn) . "<br> SQL: " . $sql);
		
	} elseif (mysqli_num_rows($qry) == 0) {
		mysqli_free_result($qry);
		mysqli_close($conn);
		die("No order record returned for ID " . $ord);
	} else {
	
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);	
	} // end of good orders query
} // end of initialize

	
// Get any needed HUD data.
if ($ord_lender_id == 114 || $ord_lender_id == 115) {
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
			mysqli_free_result($qry);
		} else {
			mysqli_free_result($qry);
			mysqli_close($conn);
			die("No order data returned.");
		}
	}
}

// Home, cam, association and product data are not changed on this page, so retrieve it each time.
// Home data IS updated by code on this page, but not from the fields displayed.
if ($err == '') {
	if (!isset($ord_home) || $ord_home == -1) {
		mysqli_close($conn);
		die ("Missing/Invalid home ID in order.");
	}
	// Get home data.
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
		extract($row);
		foreach ($aryPmts as $f) {
			$b = "home_" . $f . "_bal";
			$p = "home_" . $f . "_pmt";
			$i = "home_" . $f . "_int";
			${$b} = floatval(${$b});
			if (strlen(${$i}) == 0) ${$i} = "U";
			${$p} = floatval(${$p});
		}
		$home_fines			= floatval($home_fines);
		$home_late_fees		= floatval($home_late_fees);
		$home_interest		= floatval($home_interest);
		$home_demand_fees	= floatval($home_demand_fees);
		$home_atty_fees		= floatval($home_atty_fees);
		mysqli_free_result($qry);
	} // end of good query for homes data
}

if ($err == '')	{	
	// New load.  Initialize the home fields used on this page.
	// This does NOT load the home's balances.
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
	$env_issue		= $home_env_issue;
	$env_text		= $home_env_text;
	$home_notes_inp = $home_notes;
	$ord_home_phase	= $home_phase;
	// ord_home_declarant is only loaded from homes on "initialize".
}

// CAM name & type.
if ($err == '') {
	$sql = "SELECT cam_type "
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

// CA data
// Fields in CA9 have to be validated individually, so it retrieved below.
$badPhasing = false;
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
		 . "collections.atty_company, collections.atty_phone, collections.atty_email, "
		 . "lit.atty_company AS lit_atty_name, lit.atty_addr AS lit_atty_addr, "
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
		
		// Lit Atty info
		if ($lit_atty_state == "**") $lit_atty_state = '';
		$lit_atty_csz = trim($lit_atty_city . ' ' . $lit_atty_state . ' ' . $lit_atty_zip);
		
		// 2 of the textbox fields are displayed as HTML, so they must be converted back.
		$ca_notes = SavePrep($ca_notes, false);
		$ca_warning = SavePrep($ca_warning, false);
		
		// This allows for updating the new value.
		$ca_units_max_owned = NullPost('ca_units_max_owned', $ca_units_max_owned);
		
		// These two are text fields.  Convert to numbers.
		if ($ca_fin_special_low == "(n/a)") $ca_fin_special_low = 0;
		if ($ca_fin_special_high == "(n/a)") $ca_fin_special_high = 0;
		
		$ca_fin_special_low = floatval(str_replace(",", "", $ca_fin_special_low));
		$ca_fin_special_high= floatval(str_replace(",", "", $ca_fin_special_high));
		
		// Assure number, interval and payment are valid.
		$ca_asmt_reg_low 	= floatval($ca_asmt_reg_low);
		$ca_asmt_reg_high 	= floatval($ca_asmt_reg_high);
		
		foreach ($aryPmts as $f) {
			$n = "ca_closing_" . $f . "_num";
			$i = "ca_closing_" . $f . "_int";
			$p = "ca_closing_" . $f . "_pmt";
			${$n} = intval(${$n});
			if (strlen(${$i}) == 0) ${$i} = "U";
			${$p} = floatval(${$p});
		} // end of foreach

		$ca_closing_capital_amt	= floatval($ca_closing_capital_amt);
		$ca_closing_deposit_amt	= floatval($ca_closing_deposit_amt);
		$ca_closing_fixed_amt	= floatval($ca_closing_fixed_amt);
		
		// Check asmt and spcl intervals from CA3 and CA6
		if ($err == '' && !isset($_POST['action'])) {
			$txt = '';
			if ($ord_asmt_int != $ca_asmt_reg_int && $ca_asmt_reg_int != "V") {
				$ord_asmt_int = $ca_asmt_reg_int;
				if ($ord_defaults_loaded == "Y") {
					$txt .= "Updated Regular Assessment payment interval to value on CA Settings 3.\\n";
				}
			}
			if ($ca_closing_spcl_asmt != "Y" && $ord_spcl_int != $ca_fin_special_int 
					&& $ca_fin_special_int != "V") {
				$ord_spcl_int = $ca_fin_special_int;
				if ($ord_defaults_loaded == "Y") {
					$txt .= "Updated Special Assessment payment interval to value on CA Settings 6.\\n";
				}
			}
			
			if (strlen($txt) > 0) {
				$txt = "\\n" . $txt . "\\n";
				$msg .= $txt;
			}
		} // end of $_POST['action'] is not there
						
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
			$badCANote .= " - No association attorney selected.\\n";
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
		if (!GoodDate($ins_last_review)) $ins_last_review = '2016-01-01';
		else $ins_last_review = date('Y-m-d', strtotime($ins_last_review));
		
		if (($ord_report_type == "Lender" || $ord_report_type == "Disclosure") 
		&& $ca_ins_reporting == "I" && strtotime($ins_last_review) < strtotime('2016-05-14')) {
			$badCA = "Y";
			$badCANote .= " - The new Flood Insurance settings must be reviewed and saved.\\n";
		}
		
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

// Lender form info
if ($err == '') {
	$sql = 'SELECT * FROM lender_forms WHERE lender_id = ' . $ord_lender_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = 'Failed to fetch lender form info:<br>&emsp;' . $sql . '<br>';
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = 'No lender form data returned:<br>&emsp;' . $sql . '<br>';
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
	}
}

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

if ($err == '' && $ord_lender_id > 0) {
	// get the question info.
	$sql = "SELECT ques_listorder, ques_field, ques_dflt_PHP, ques_skip_PHP FROM lender_questions"
		.	" WHERE ques_id = " . $test_ques;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to retrieve the special lender question.  "
			 . "Please try completing your order later.  If the "
			 . "problem persists, contact Tech Support with the following information:<br>"
			 . mysqli_error($conn) . '<br>' . $sql;
			 
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
		
		if ($test_type == "skip") $test_code = $ques_skip_PHP;
		else $test_code = $ques_dflt_PHP;

		$sql = "SELECT ansr_field, ansr_value FROM lender_answers "
			.	"WHERE ansr_ord = " . $ord_id 
			.	" AND ansr_lender = " . $ord_lender_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$txt = "Failed retrieving answers to a special lender questions:\r\n Err: "
				 . mysqli_error($conn) . '\r\n  SQL: ' . $sql . "\r\n";
			trigger_error($txt);
		
		} elseif (mysqli_num_rows($qry) == 0) {
			mysqli_free_result($qry);
			
		} else {
			// field is in answers table, use that value					
			while($row = mysqli_fetch_assoc($qry)) {
				extract($row);					
				${$ansr_field} = ReadPrep($ansr_value);
			}
			mysqli_free_result($qry);
		} // end of good query for answers.
	} // end of good query for question.
} // end of no errors & lender_id > 0.

// attorney/collection agency
if ($err == '') {
	if ($ca_collections > 0) {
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

//
// 	ALL NEEDED DATA HAS BEEN RETRIEVED
//

// Build interval arrays
if ($err == '') {
	foreach($aryPmts as $t) {
		$fld = "ca_closing_" . $t . "_int";
		$ary = "aryInt_" . $t;
		${$ary} = array();
		if (!strlen(${$fld}) > 0) ${$fld} = "U";
		if (${$fld} == "V") ${$fld} = "U";
		
		if ($t == 'other') {
			// allow all elements except Varies.
			// if something already loaded, remove Select.
			${$ary} = $aryInt;
			foreach (${$ary} as $i => $a) {
				if (key($a) == "V") unset(${$ary}[$i]);
				$ordint = 'ord_' . $t . '_int';
				if (${$ordint} != "U" && ${$ordint} != "V" && key($a) == "U") unset(${$ary}[$i]);
			}
			
		} else {
		
			if (${$fld} == "N") {
				// if closings int is (n/a), that's the only option.
				${$ary}[] = array("N" => "(n/a)");
				
			} elseif (${$fld} == "U") {
				// closings int is not set. Remove the (n/a) option
				//	and, if not spcl or other, remove the "1" option.
				${$ary} = $aryInt;
				foreach (${$ary} as $i => $a) {
					if (key($a)	== "N" || key($a) == "V") unset(${$ary}[$i]);
					$ordint = 'ord_' . $t . '_int';
					if (${$ordint} != "U" && ${$ordint} != "V" && key($a) == "U") unset(${$ary}[$i]);
					if (key($a) == "1" && $t != "spcl") unset(${$ary}[$i]);
				} // end of foreach
				
			} else {
				// closings int is set. Only add that one option and,
				//	if not asmt or mstr, None.
				${$ary}[] = array(${$fld} => $aryInt2[${$fld}]);
				if ($t != 'asmt' && $t != 'mstr') {
					${$ary}[] = array("X" => "None");
				}
			}
		} // end of not "other"
	} // end of foreach
} // end of no errors before intervals

// Set flags. (Defaulted to opposite value above.)
if ($ord_transfer == "N") $ord_advance_pmts = "N";
	
/*			
	This reloads all of the default settings from CA and product info.
	"initialize" is set above if order defaults have not been loaded.	
	
	ord_closing_info is set to prod_closing_info.
	if ord_report_type is "ACCert", "Escrow", or "Demand", ord_closing_info is set to "Y".
	
	ord_owner_balances is set to prod_owner_balances.
	ord_advance_pmts is set to prod_closing_advance.
	if ord_advance_pmts is now "Y" but ca_closing_advance is "N", set to "N".
	
	if home_collection, home_lien or home_foreclosure = "Y", and ord_owner_balances is "Y", 
		set ord_owner_balances to "P".
	If Lender Report and Refi, and ord_owner_balances is "N" (not C and not P), set to Y.

	if ord_closing_info = "N" ord_show_closing_msg is set to "N" (else "Y").

*/ 

if ($err == '' && $action == "initialize") {
	
	if (strlen($prod_closing_info) == 0) {
		$ord_closing_info = 'N';
	} else {
		$ord_closing_info = $prod_closing_info;
	}
	if (strlen($prod_owner_balances) == 0) {
		$ord_owner_balances = "N";		// This prevents owner balances from showing.
	} else {
		$ord_owner_balances = $prod_owner_balances;
	}
		
	// Override closing info and owner balances for certain reports.
	if ($home_collection == "Y" || $home_lien == "Y" || $home_foreclosure == "Y") {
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
		
	// show advance payments from buyer?
	if (!$ca_closing_advance > '') $ca_closing_advance = "Y";
	if (!$prod_advance_pmts > '') $prod_advance_pmts = "Y";
	
	// "N" prevents advance pmts from buyer from showing.
	if ($ca_closing_advance == "N" || $ord_transfer == "N") {
		$ord_advance_pmts = "N";		
	} else {
		$ord_advance_pmts = $prod_advance_pmts;
	}
	
	if ($home_phase > '') $ord_home_phase = $home_phase;
	
} // end of no errors and initialize only

if ($err == '' && $action == "initialize") {
	// NOTE: Amounts due from buyer and/or seller may not show on form but
	//	they are loaded here, anyway, in case values are needed on report.
	$ord_defaults_loaded = "Y";
	
	// Admin transfer and messages update.
	$ord_admin_xfer_amt		= $ca_closing_xfer_fee;
	$ord_proration_text 	= $ca_closing_proration;
	$ord_closing_msg		= $ca_closing_msg;

	// Exit fees paid by seller.
	$ord_exit1_amt = $ca_closing_exit1_amt;
	$ord_exit1_desc = $ca_closing_exit1_desc;
	$ord_exit2_amt = $ca_closing_exit2_amt;
	$ord_exit2_desc = $ca_closing_exit2_desc;
	$ord_exit3_amt = $ca_closing_exit3_amt;
	$ord_exit3_desc = $ca_closing_exit3_desc;
	$ord_exit4_amt = $ca_closing_exit4_amt;
	$ord_exit4_desc = $ca_closing_exit4_desc;
	
	if (!$ord_exit1_desc > '')	$ord_exit1_desc = "Missing!"; 
	if (!$ord_exit2_desc > '') 	$ord_exit2_desc = "Missing!"; 
	if (!$ord_exit3_desc > '')	$ord_exit3_desc = "Missing!"; 
	if (!$ord_exit4_desc > '') 	$ord_exit4_desc = "Missing!"; 

/*
	PAYMENT INTERVALS AND AMOUNTS	
	
	Payment amounts and intervals are needed for all reports except CADocs, even 
	if the report does not show advance payments, because they are used to 
	show the recurring payments that the buyer will have to make later.
	
	This sets new owner payment info according to advance payments in ca8 record. 
	If not defined in there or set to varies/zero, the homes value is loaded.
		
	If loaded interval does not appear in that item's select list, it will default 
	to "U" for "(Select)".
	
	This logic will need to be modified when Caliber software comes online to
	call their API for the info.
	
*/	

	// PAYMENT AMOUNTS AND INTERVALS ARE NOT USED BY COLLECTION AGENCIES
	if ($cam_type == "C" && $ord_report_type != "Closing" && $ord_report_type != "Escrow") {
		foreach($aryPmts as $f) {
			$ordnum		= "ord_" . $f . "_num";
			$ordpmt		= "ord_" . $f . "_pmt";
			$ordint		= "ord_" . $f . "_int";
			${$ordnum} = 0;
			${$ordpmt} = 0;
			${$ordint} = "A";
			
		} // end of foreach for collection agency
		
		$ord_other_desc = $ca_closing_other_desc;
		if (!$ord_other_desc > '' || $ord_other_desc == "(n/a)") $ord_other_desc = "Missing!";
		
		$ord_capital_amt	= floatval($ca_closing_capital_amt);
		$ord_deposit_amt	= floatval($ca_closing_deposit_amt);
		$ord_fixed_amt		= floatval($ca_closing_fixed_amt);
		
		$ord_capital_desc	= $ca_closing_capital_desc;
		if (!$ord_capital_desc > '')	$ord_capital_desc = "Missing!";
		
		$ord_deposit_desc	= $ca_closing_deposit_desc;
		if (!$ord_deposit_desc > '')	$ord_deposit_desc = "Missing!";
		
		$ord_fixed_desc		= $ca_closing_fixed_desc;
		if (!$ord_fixed_desc > '') 		$ord_deposit_desc = "Missing!";
			
	} else {
		// not collection agency. load pmts and intervals from ca8 and homes.
		foreach ($aryPmts as $f) {
			$ordnum		= "ord_" . $f . "_num";
			$canum		= "ca_closing_" . $f . "_num";
			$ordpmt		= "ord_" . $f . "_pmt";
			$capmt  	= "ca_closing_" . $f . "_pmt";
			$homepmt 	= "home_" . $f . "_pmt";
			$ordint		= "ord_" . $f . "_int";
			$caint		= "ca_closing_" . $f . "_int";
			$homeint 	= "home_" . $f . "_int";
			$from 		= $f . "_from";
			
			${$ordnum} = ${$canum};
			${$ordpmt} = ${$capmt};
			${$from} = "CA Settings 8";
			if (${$ordpmt} == 0 && ${$homepmt} > 0) {
				${$ordpmt} = ${$homepmt};
				${$from} = "Homes";
			}
			${$ordint} = ${$caint};
			if (${$ordint} == "V") ${$ordint} = ${$homeint};
			if (${$ordint} == "X")  ${$ordpmt} = 0;
			if (!${$ordint} > '')  ${$ordint} = 'U';
			
		} // end of foreach
		
		// If report shows payment info, verify payment amounts are within ranges set on CA3 and CA6.
		if ($ord_report_type != "CADocs" && $ord_report_type != "CAInfo" 
		 && $ord_report_type != "Occupancy") {
	
			$lowasmt = $ca_asmt_reg_low;
			$highasmt= $ca_asmt_reg_high;
	
			if ($ord_asmt_pmt > 0 && ($ord_asmt_pmt < $lowasmt || $ord_asmt_pmt > $highasmt)) {
				$msg .= "\\nThe payment amount of $" . number_format($ord_asmt_pmt, 2) 
					. " for the Regular Assessment, taken from the data in " . $asmt_from 
					. ", is outside of the range of $"
					.	number_format($lowasmt, 2) . " - $" . number_format($highasmt, 2) . " shown "
					.	"on CA Settings 3.\\n\\n";
				if ($asmt_from == "Homes") {
					$msg .= "If the payment for the home is incorrect, it will be auotmatically updated "
						. "to the new amount entered here when you save this order. ";
				} else {
					$msg .= "If CA Settings 8 has the wrong payment amount, it should be updated. ";
				}
				$msg .= "If the assessment range on CA Settings 3 is not correct, it should "
					.	"be corrected BEFORE you approve and deliver this report because it is part "
					.	"of the information reported for the association.\\n";
					
			} elseif ($lowasmt == $highasmt) {
				$ord_asmt_pmt = $highasmt;
			} // end of test for SA payment
		
			if ($ca_fin_special_now == "N" || $ca_closing_spcl_asmt == "Y") {
				$ord_spcl_int = "N";
				$ord_spcl_pmt = 0;
				$ord_spcl_num = 0;
			} else {
				$lowasmt = $ca_fin_special_low;
				$highasmt= $ca_fin_special_high;
				if ($ord_spcl_pmt > 0 && ($ord_spcl_pmt < $lowasmt || $ord_spcl_pmt > $highasmt)) {
					$msg .= "\\nThe payment amount of $" . number_format($ord_spcl_pmt, 2) 
						. " for the Special Assessment, taken from the data in " . $spcl_from 
						. ", is outside of the range of $"
						.	number_format($lowasmt, 2) . " - $" . number_format($highasmt, 2) . " shown "
						.	"on CA Settings 6.\\n\\n";
					if ($asmt_from == "Homes") {
						$msg .= "If the payment for the home is not correct, it will be auotmatically updated "
							. "to the new amount entered here when you save this order. ";
					} else {
						$msg .= "If CA Settings 8 has the wrong payment amount, it should be updated. ";
					}
					$msg .= "If the assessment range on CA Settings 6 is incorrect, it should "
						.	"be corrected BEFORE you approve and deliver this report because it is part "
						.	"of the information reported for the association.\\n";
						
				} elseif ($lowasmt == $highasmt) {
					$ord_spcl_pmt = $highasmt;
				} // end of SA test
			} // end of NOT $ca_fin_special_now == "N" || $ca_closing_spcl_asmt == "Y"
		} // end of report_type not "CADocs" & report type not "CAInfo" & report type not "Occupancy"

		
		if ($ca_relationship != "S" || $ca_master_balances == "N") {
			$ord_mstr_int = "N";
			$ord_mstr_pmt = 0;
			$ord_mstr_num = 0;
		}
		
		// An additional association may or may not apply to a specific home.  No
		//	default for interval or amount is set except on CA8.
		if ($ca_addl_assn == "N") {
			$ord_addl_int = "N";
			$ord_addl_pmt = 0;
			$ord_addl_num = 0;
			$ord_addl_desc = "(n/a)";
		} else {
			$ord_addl_desc = $ca_addl_assn_name;
			if (!$ord_addl_desc > '') 	$ord_addl_desc = $home_addl_desc;
			if (!$ord_addl_desc > '' || $ord_addl_desc == "(n/a)") 	$ord_addl_desc = "Missing!";
		}
	
		// Parking fee may or may not apply to a specific home.  There is no association
		//	default for interval or amount except what is on CA8.
		if ($ca_parking_fee == "N") {
			$ord_park_int = "N";
			$ord_park_pmt = 0;
			$ord_park_num = 0;
		}
		
		// Other recurring charge may or may not apply to a specific home. No home can have
		//	it, however, unless it is set up on CA8.
		if ($ca_closing_other_int == "N") {
			$ord_other_int = "N";
			$ord_other_pmt = 0;
			$ord_other_num = 0;
			$ord_other_desc = "(n/a)";

		} else {
			if ($home_other_desc > '' && $home_other_desc != "(n/a)") {
				$ord_other_desc = $home_other_desc;
			} else {
				$ord_other_desc = $ca_closing_other_desc;
			}
			if (!$ord_other_desc > '' || $ord_other_desc == "(n/a)") $ord_other_desc = "Missing!";
		} // end of other interval test
		
		$ord_capital_amt	= floatval($ca_closing_capital_amt);
		$ord_deposit_amt	= floatval($ca_closing_deposit_amt);
		$ord_fixed_amt		= floatval($ca_closing_fixed_amt);
		
		$ord_capital_desc	= $ca_closing_capital_desc;
		if (!$ord_capital_desc > '')	$ord_capital_desc = "Missing!";
		
		$ord_deposit_desc	= $ca_closing_deposit_desc;
		if (!$ord_deposit_desc > '')	$ord_deposit_desc = "Missing!";
		
		$ord_fixed_desc		= $ca_closing_fixed_desc;
		if (!$ord_fixed_desc > '') 		$ord_deposit_desc = "Missing!";
			
		// Number of advance payments to collect. 
		// These are in CA8 only, not in Home. Zero out if advance payments are not collected.
		if ($ord_advance_pmts == "N") {
			$ord_asmt_num 		= 0;
			$ord_spcl_num 		= 0;
			$ord_mstr_num 		= 0;
			$ord_addl_num 		= 0;
			$ord_park_num 		= 0;
			$ord_other_num		= 0;
		} // end of advance payments = N
		
		// Zero buyer values if Refi.
		if ($ord_transfer == "N") {
			$ord_asmt_num		= 0;
			$ord_spcl_num		= 0;
			$ord_mstr_num		= 0;
			$ord_addl_num		= 0;
			$ord_park_num		= 0;
			$ord_other_num		= 0;
			$ord_exit1_amt		= 0;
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
	
		if ($action == "initialize") $action = "balances";
		else $action = '';
	} // end of not collection agency		
} // end of initialize or defaults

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

// Compute current owner and buyer total due.
if ($err == '') {
	$ord_due_from_seller = 0;
	$ord_due_from_seller = $ord_asmt_bal + $ord_spcl_bal + $ord_park_bal + $ord_addl_bal 
		+ $ord_mstr_bal + $ord_other_bal + $ord_fines_bal + $ord_late_fees_bal + $ord_interest_bal 
		+ $ord_atty_fees_bal + $ord_demand_fees_bal + $ord_exit1_amt + $ord_exit2_amt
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
		if (strlen(${"ord_" . $f . "_num"}) == 0) ${"ord_" . $f . "_num"} = 0;
		if (strlen(${"ord_" . $f . "_pmt"}) == 0) ${"ord_" . $f . "_pmt"} = 0;
		${"ord_" . $f . "_total"} = ${"ord_" . $f . "_num"} * ${"ord_" . $f . "_pmt"};
		$ord_due_from_buyer = $ord_due_from_buyer + ${"ord_" . $f . "_total"};
	}
	
	$ord_due_from_buyer = $ord_due_from_buyer + $ord_capital_amt + $ord_deposit_amt	+ $ord_fixed_amt;	
} // end of no error before computing owner balance

// Default balances date.
if (!GoodDate($ord_balances_date)) $ord_balances_date = date('M j, Y', time());

if ($ca_const_phasing_type == "N" || GoodDate('$ca_const_finished')) $ord_home_phase == "(n/a)";

//
// ALL DATA FOR THE ORDER IS NOW LOADED. PROCESS ACTIONS.
//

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

<title>Test Lender PHP</title>

<link rel="stylesheet" href="adi.css" type="text/css">
</head>
<body>
<div class="container">
<form name="adiTestLenderPHP" action="adiTestLenderPHP.php" method="post">
<?php
	echo '<table style="width:100%; background-color:rgb(#a00000); color:white; border-style:none; '
		."font-weight:bold; font-family:'Georgia, Times, Times New Roman, serif'" . '">'
		.'<tr><td style="width:100%; height:75px; vertical-align:middle; padding-left:10px; font-size:165%">'
		. 'Test Lender PHP</td></tr></table>';
	
	if (strlen($err) > 0) {
		die($err);
	}
?>
<p class="adibold">Testing PHP snippet for <?php echo $test_type;?>:</p>
<table style="border-style:none; margin-left:15px">
	<tr>
		<td><b>Order:</b></td>
		<td style="padding-left:10px"><?php echo $ord_number;?></td>
	</tr>
	<tr>
		<td><b>SmartForm:</b></td>
		<td style="padding-left:10px"><?php echo $lender_short . " (" . $ord_lender_id . ")";?></td>
	</tr>
	<tr>
		<td><b>Field:</b></td>
		<td style="padding-left:10px"><?php echo $ques_field . " (#" . $ques_listorder. ")";?></td>
	</tr>
</table>
<?php
if (strlen($test_code) == 0) { ?>
	<p style="margin-left:15px; color:red"><b>There is no code to test.</b></p><?php
} else { ?>
	<p style="margin-left:15px"><?php echo $test_code;?></p>
<?php
	unset($ret);
	
	$test_code = ReadPrep($test_code);
	$ret = eval($test_code);
	?>
	<p>Return is: <b>
	<?php
		if (is_null($ret)) {
			echo "(No return.)";
		} elseif ($test_type == "skip") {
			if ($ret === true) echo 'True';
			else echo 'False';
		} elseif (is_array($ret)) {
			echo print_r($ret, true);
		} elseif (strlen($ret) == 0) {
			echo "(Blank)";
		} else {
			echo $ret;
		} ?>
	</b></p><?php
}
ini_set('display_errors', 0);
error_reporting(E_ALL);
?>

<p style="text-align:center; margin-top:30px">
	<input type="button" onclick="javascript: window.close()" value="Close">
</p>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
