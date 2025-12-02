<?php
include_once("adiInclude.php");
SessionSet(false, "adiCA8");
SessionTest("CA8");
	
/*
	2025-04-11
		For CWD, do no show Spcl Asmts or Master Fees due from Buyer. All Spcl asmt
			balances are collected from Seller at closing and Master Fees are part
			of regular assessments.
	2022-11-21
		Test for no record returned to prevent undefined variables.
	2022-08-17
		Corrected initialization issues that forced changes where they were not needed.
		Enhanced messages shown at load for changed values to show the specific value changed.
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2018-09-25
		Added fields for exit3 and exit4.
		Pack exit fields upward.
	2017-11-02
		Home update query failing when no fields updated. (?)  Added logic to 
		  test string for being blank before calling query.
		Undefined index error when printing $aryInt[$ca_closing_asmt_int]. Added
		  test to display either Missing! or Invalid! with value.  
	2017-10-27
		Fixed bug in JS function ChangedAmt.
		Raised location of pmtinfo anchor so that amounts due from seller would show.
		Added anchors to GoTo links.
	2017-10-01
		Load Interval & Payment values for asmt and spcl from CA3 & CA6. If different
		  from here on CA8, show a popup. 
		CA8 fields were not removed.  They are updated when saved.
		Disabled Interval & Payment values for those 2. Text on page advises they
		  can't be changed.
	2017-09-23
		Added 2nd exit fee and description, ca_closing_exit2_amt and ca_closing_exit2_desc.
	2017-09-13
		Don't clear/(n/a)/disable "other" advance payment description when interval
		  is set to (n/a). It may now be used to provide the description for seller's 
		  "other" balance due.
	2017-08-02
		Added SessionSet(), verified/fixed all window.location.replace, removed
			any SessionLink due to using global $sid.
	2016-12-25
		Added optional update of homes data when "other" pmt is changed.
	2016-04-04
		Display ca alias versus name.
	2015-09-10
		Updated mysql_ functions.
	2015-08-03
		Needs review was being determined in wrong place.  Moved.
	2015-08-01
		Added old/no update message at top.
		Enhanced last update message at bottom.
	2015-07-31
		Automatically go to next page when reviewing.
	2015-07-20
		Added checkbox and logic for verification of info.
	2015-06-23
		Session write close.
	2015-06-09
		Fixed bug where Prev/Next links were not showing on new association setup.
		Added link to go back to AssnInfo page when doing setup.
	2015-06-03
		Fixed javascript error.
	2015-06-02
		Added SessionTest().	
	2015-03-06 00:03:27
		Processed by HTML_to_CSS.
*/

$monthsArray = array("0"=>"(none)", "1"=>"1", "2"=>"2", "3"=>"3", "4"=>"4", "5"=>"5", "6"=>"6", "12"=>"12");

function Validate($vlu, $msg, $typ)
{
	$vlu .= '';
	if (strlen($vlu) > 0) {
		return '';
	} else {
		if ($typ == "select") $erm = "- You must make a selection for " . $msg . ".\\n";
		else $erm = "- You must enter a value for " . $msg . ".\\n";
		return $erm;
	}
}

/*
	Navigation is different for this group of pages.  Previous and Next refer to pages in the CAx group.  
	No PagePut is done.	Instead, PageGet is used to return the calling page.
	If CASetup is true, different navigation is shown.
	This page allows the user to branch to any of several other pages.  When this happens, adiCA8 is 
	added to the page stack.  This allows the called page to return here.
	Logic below looks for this and removes it on return.
*/	
if (array_search("adiAssnInfo.php", $_SESSION['sn_pages']) !== false) $CASetup = true;
else $CASetup = false;

if (PageGet() == "adiCA8.php") PagePop();
$Approving = PageGet() == "adiApproveOrder.php";

$ut 		= $_SESSION['sn_user_type'];
$assn		= $_SESSION['sn_assn'];
$canEdit	= $_SESSION['sn_can_edit'];

if (isset($_SESSION['sn_assn_new'])) $newCA	= $_SESSION['sn_assn_new'];
else $newCA  = 'N';

$err = '';
$lnk = '';
$val = '';
$msg = '';

$action = NullPost('action');
$saved  = NullPost('saved', 'Y');

if (isset($_POST['goto'])) $goto = $_POST['goto'];
else $goto = '';

if ($action == "goto" && $goto > '') {
	PagePut("adiCA8.php");
	header("Location: " . $goto);
	die ("Past redirect to " . $goto . ".");
}

$conn = ConnectDB();

/*
	SQL used by Interval select lists.
	Option "N" (n/a) is not included due to PHP code that loads
	 only that option to the list, and selects it, when it applies. 
	Option "U" (Select) is removed by JS once a selection is made.
	
	For Other recurring fees, (n/a) is included in the list so
	that option can be turned off and on.
*/
// mstr, addl, park
$intQry  = "SELECT lu_value, lu_text FROM lu_interval "
		 . "WHERE lu_value <> '1' AND lu_value <> 'N' AND lu_value <> 'X' "
		 . "ORDER BY list_order";
// other recurring
$intQry2 = "SELECT lu_value, lu_text FROM lu_interval "
		 . "WHERE lu_value <> '1' AND lu_value <> 'U' AND lu_value <> 'X' "
		 . "ORDER BY list_order";
		 
// reg & spcl don't use a select list. Instead, they use an array to lookup
//	the value to be displayed.
$aryInt = array();
$sql = "SELECT lu_value, lu_text FROM lu_interval";
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	mysqli_close($conn);
	die ("Main intervals query failed.  Advise Tech Support.");
}
while ($row = mysqli_fetch_assoc($qry)) {
	extract($row);
	$aryInt[$lu_value] = $lu_text;
}
mysqli_free_result($qry);

if ($action <> 'reload' && isset($_POST['ca_id'])) {	// Load fields from form.
	$ca_clients_id			= $_POST['ca_clients_id'];
	$ca_id 					= $_POST['ca_id'];
	$ca_cam 				= $_POST['ca_cam'];
	$ca_last_update 		= $_POST['ca_last_update'];
	
	$ca_closing_spcl_asmt 	= NullPost('ca_closing_spcl_asmt');
	$ca_closing_exit1_amt	= NumberFromText($_POST['ca_closing_exit1_amt']);
	$ca_closing_exit1_desc 	= NullPost('ca_closing_exit1_desc', '(n/a)');
	$ca_closing_exit2_amt	= NumberFromText($_POST['ca_closing_exit2_amt']);
	$ca_closing_exit2_desc 	= NullPost('ca_closing_exit2_desc', '(n/a)');
	$ca_closing_exit3_amt	= NumberFromText($_POST['ca_closing_exit3_amt']);
	$ca_closing_exit3_desc 	= NullPost('ca_closing_exit3_desc', '(n/a)');
	$ca_closing_exit4_amt	= NumberFromText($_POST['ca_closing_exit4_amt']);
	$ca_closing_exit4_desc 	= NullPost('ca_closing_exit4_desc', '(n/a)');
	
	$ca_closing_advance 	= NullPost('ca_closing_advance');
	$ca_closing_asmt_num 	= NullPost('ca_closing_asmt_num', 0);
	$ca_closing_spcl_num 	= NullPost('ca_closing_spcl_num', 0);
	$ca_closing_mstr_num 	= NullPost('ca_closing_mstr_num', 0);
	$ca_closing_addl_num 	= NullPost('ca_closing_addl_num', 0);
	$ca_closing_park_num 	= NullPost('ca_closing_park_num', 0);
	$ca_closing_other_num 	= NullPost('ca_closing_other_num', 0);

	$ca_closing_asmt_int 	= $_POST['ca_closing_asmt_int'];
	$ca_closing_spcl_int	= $_POST['ca_closing_spcl_int'];
	$ca_closing_mstr_int 	= $_POST['ca_closing_mstr_int'];
	$ca_closing_addl_int	= $_POST['ca_closing_addl_int'];
	$ca_closing_park_int	= $_POST['ca_closing_park_int'];
	$ca_closing_other_int	= $_POST['ca_closing_other_int'];
	
	$ca_closing_asmt_pmt 	= NumberFromText(NullPost('ca_closing_asmt_pmt', 0));
	$ca_closing_spcl_pmt	= NumberFromText(NullPost('ca_closing_spcl_pmt', 0));
	$ca_closing_mstr_pmt 	= NumberFromText(NullPost('ca_closing_mstr_pmt', 0));
	$ca_closing_addl_pmt	= NumberFromText(NullPost('ca_closing_addl_pmt', 0));
	$ca_closing_park_pmt	= NumberFromText(NullPost('ca_closing_park_pmt', 0));
	$ca_closing_other_pmt	= NumberFromText(NullPost('ca_closing_other_pmt', 0));
	
	$ca_closing_addl_desc	= NullPost('ca_closing_addl_desc');
	$ca_closing_other_desc	= NullPost('ca_closing_other_desc');
	
	$ca_closing_capital_amt 	= NumberFromText($_POST['ca_closing_capital_amt']);
	$ca_closing_capital_desc	= NullPost('ca_closing_capital_desc');
	$ca_closing_deposit_amt 	= NumberFromText($_POST['ca_closing_deposit_amt']);
	$ca_closing_deposit_desc 	= NullPost('ca_closing_deposit_desc');
	$ca_closing_fixed_amt 		= NumberFromText($_POST['ca_closing_fixed_amt']);
	$ca_closing_fixed_desc	 	= NullPost('ca_closing_fixed_desc');
	$ca_closing_xfer_fee 		= NumberFromText($_POST['ca_closing_xfer_fee']);
	$ca_closing_xfer_link		= $_POST['ca_closing_xfer_link'];		
	$ca_closing_proration 		= $_POST['ca_closing_proration'];
	$ca_closing_msg 			= $_POST['ca_closing_msg'];
	$homes_update_info			= NullPost('homes_update_info');
	$changed					= NullPost('changed', "N");
	
} else {
	$action = '';
	$sql = "SELECT * FROM ca8 "
		 . "WHERE ca_id = " . $assn;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Error retrieving association data.";
		trigger_error("Failed to retrieve association data:\r\n  Err: " . mysqli_error($conn) 
			. "\r\n  SQL: " . $sql . "\r\n");
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No association with ID " . $assn;
		trigger_error("No association with ID " . $assn);
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		$saved = "Y";
		$changed = "N";
		$homes_update_info = '';
	}
}

if ($err == '') {
	// Get other data.
	$sql ="SELECT ca_name, ca_active, ca_clients_id, ca_type, ca_relationship, ca_state, "
		. "ca_master_balances, ca_addl_assn_fees, ca_addl_assn_name, ca_addl_assn_type, "
		. "ca2.ca_parking_fee, "
		. "ca3.ca_asmt_reg_int, ca_asmt_reg_low, ca_asmt_reg_high, "
		. "ca6.ca_fin_special_now, ca_fin_special_int, ca_fin_special_low, ca_fin_special_high, "
		. "cam_id, cam_name, cam_alias, cam_type, cam_state, cam_auto_deliver_days "
		. "FROM ca1 "
		. "INNER JOIN ca2 ON ca1.ca_id = ca2.ca_id "
		. "INNER JOIN ca3 ON ca1.ca_id = ca3.ca_id "
		. "INNER JOIN ca6 ON ca1.ca_id = ca6.ca_id "
		. "INNER JOIN cam ON ca1.ca_cam = cam.cam_id "
		. "WHERE ca1.ca_id = " . $assn;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) $err = "Error retrieving supplemental data:<br>" . mysqli_error($conn) . '<br>';
	else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry); 
		$assncode	= $ca_clients_id;
		$cam		= $cam_id;
		$ca_closing_addl_desc = $ca_addl_assn_type;
		
		// Assure that these 2 are not blank or null.
		$ca_asmt_reg_low = floatval($ca_asmt_reg_low);
		$ca_asmt_reg_high = floatval($ca_asmt_reg_high);
		
		// These 2 are text fields. Convert to numbers.
		if ($ca_fin_special_low == "(n/a)") $ca_fin_special_low = 0;
		if ($ca_fin_special_high == "(n/a)") $ca_fin_special_high = 0;
		if (!$ca_fin_special_low > '') $ca_fin_specoal_low = 0;
		if (!$ca_fin_special_high > '') $ca_fin_specoal_high = 0;		
		$ca_fin_special_low = floatval(str_replace(",", "", $ca_fin_special_low));
		$ca_fin_special_high = floatval(str_replace(",", "", $ca_fin_special_high));
		
	}
}

// Compare current settings for asmt and spcl intervals to what was 
//	read from CA3 and CA6.  If different, change in CA8, show a 
//	message, and set changed to Y.
if ($err == '' && !isset($_POST['action'])) {
	if ($ca_closing_asmt_int != $ca_asmt_reg_int) {
		$ca_closing_asmt_int = $ca_asmt_reg_int;
		$msg .= "Updated Regular Assessment payment interval from '" . $ca_closing_asmt_int
			. "' to '" . $ca_asmt_reg_int . "' from CA Settings 3.\\n";
		$saved = 'N';
	}
	if ($ca_asmt_reg_high == $ca_asmt_reg_low) $tstamt = $ca_asmt_reg_low;
	else $tstamt = 0;
	if ($ca_closing_asmt_pmt != $tstamt) {
		$ca_closing_asmt_pmt = $tstamt;
		$msg .= "Updated Regular Assessment payment amount to value on CA Settings 3.\\n";
		$saved = 'N';
	}

	if ($ca_closing_spcl_asmt == 'Y' || $ca_fin_special_now == 'N') {
		if ($ca_closing_spcl_num != 0 || $ca_closing_spcl_pmt != 0 || $ca_closing_spcl_int != 'N') {
			$saved = 'N';
			if ($ca_fin_special_now == 'N') {
				$msg .= "Special Assessment is no longer in collection. Those fields have been reset.\\n";
			} else {
				$msg .= "Special Assessment balance must be collected from seller at closing.\\n";
			}
		}
		$ca_closing_spcl_num = 0;
		$ca_closing_spcl_pmt = 0;
		$ca_closing_spcl_int = "N";
		
	} else {
		if ($ca_fin_special_low == $ca_fin_special_high) $tstamt = $ca_fin_special_high;
		else $tstamt = 0;
		if ($ca_closing_spcl_pmt != $tstamt) {
			$ca_closing_spcl_pmt = $tstamt;
			$msg .= "Updated Special Assessment payment amount to value on CA Settings 6.\\n";
			$saved = 'N';
		}
		if ($ca_closing_spcl_int != $ca_fin_special_int) {
			$msg .= "Updated Special Assessment payment interval from '" . $ca_closing_spcl_int
				. "' to '" . $ca_fin_special_int . "' from CA Settings 6.\\n";
			$ca_closing_spcl_int = $ca_fin_special_int;
			$saved = 'N';
		}
	}
	
	if ($ca_addl_assn_fees == 'N') {
		if ($ca_closing_addl_int != 'N' || $ca_closing_addl_pmt != 0 || $ca_closing_addl_num != 0) {
			$ca_closing_addl_int = 'N';
			$ca_closing_addl_pmt = 0;
			$ca_closing_addl_num = 0;
			$msg .= "There is no Additional Association so that payment info was cleared.\\n";
			$saved = 'N';
		}
	}
	
	if ($msg > '') $msg .= "\\nSave these changes to prevent seeing this message again.\\n";
}

if (($action == 'save' || $action == 'reviewed') && $err == '') {
	
// validate data
	$val .= Validate($ca_closing_spcl_asmt, "special assessment collection", "select");
	$val .= Validate($ca_closing_exit1_amt, "1st special fee due from seller", "enter");
	if ($ca_closing_exit1_amt > 0) {
		if (strlen($ca_closing_exit1_desc) == 0 || $ca_closing_exit1_desc == "(n/a)") {
			$val .= "- Please enter a description for the special fees due from Seller at closing.\\n";
		}
	}
	$val .= Validate($ca_closing_exit2_amt, "2nd special fee due from seller", "enter");
	if ($ca_closing_exit2_amt > 0) {
		if (strlen($ca_closing_exit2_desc) == 0 || $ca_closing_exit2_desc == "(n/a)") {
			$val .= "- Please enter a description for the 2nd special fee due from Seller at closing.\\n";
		}
	}
	$val .= Validate($ca_closing_exit3_amt, "3rd special fee due from seller", "enter");
	if ($ca_closing_exit3_amt > 0) {
		if (strlen($ca_closing_exit3_desc) == 0 || $ca_closing_exit3_desc == "(n/a)") {
			$val .= "- Please enter a description for the 3rd special fee due from Seller at closing.\\n";
		}
	}
	$val .= Validate($ca_closing_exit4_amt, "4th special fee due from seller", "enter");
	if ($ca_closing_exit4_amt > 0) {
		if (strlen($ca_closing_exit4_desc) == 0 || $ca_closing_exit4_desc == "(n/a)") {
			$val .= "- Please enter a description for the 4th special fee due from Seller at closing.\\n";
		}
	}
	
	$val .= Validate($ca_closing_xfer_fee, "admin transaction fee", "enter");
	if ($cam_type == "C" && $ca_closing_xfer_link < 1) {
		$val .= "- Please select the management company receiving the transfer fee.\\n";
	}
	$val .= Validate($ca_closing_advance, "payments from buyer at closing", "select");
	
	$val .= Validate($ca_closing_asmt_pmt, "regular assessment payment amount", "enter");	
	$val .= Validate($ca_closing_spcl_pmt, "special assessment payment amount", "enter");	
	$val .= Validate($ca_closing_mstr_pmt, "master association payment amount", "enter");	
	
	if ($ca_addl_assn_fees == "Y") {
		$val .= Validate($ca_closing_addl_pmt, "additional assessment payment amount", "enter");
		if (!$ca_closing_addl_desc > '' || $ca_closing_addl_desc == "(n/a)") {
			$val .= "- Please enter the type of the additional association on page CA Settings 1.\\n";
		}
	}
	$val .= Validate($ca_closing_park_pmt, "parking payment amount", "enter");	
	$val .= Validate($ca_closing_other_pmt, "other payment amount", "enter");	

	if ($ca_closing_other_pmt > 0) {
		if (!$ca_closing_other_desc > '' || $ca_closing_other_desc == "(n/a)") {
			$val .= "- Please enter a descripton for the 'other' periodic payment.\\n";
		}
	}
	
	if (!$ca_closing_asmt_int > '' || $ca_closing_asmt_int == "N" 
	|| $ca_closing_asmt_int == "X" || $ca_closing_asmt_int == "1")
		$val .= "- The regular assessment must have a valid payment interval.\\n";
	
	if ($ca_closing_advance == "Y") { 
	// NOTE: There can be advance payments without any recurring fees being collected.
	// Payment amounts and intervals are still needed even if there are no advance pmts.
		$txt = '';
		for ($x = 1; $x < 6; $x++) {
			switch ($x) {
				case 1: $fld = "spcl";	$t = "Special Assessment"; break;
				case 2: $fld = "mstr";	$t = "Master Association"; break;
				case 3: $fld = "addl";	$t = "Additional Association"; break;
				case 4: $fld = "park";	$t = "Parking"; break;
				case 5: $fld = "other";	$t = "Other"; break;
			}
			$int = ${"ca_closing_" . $fld . "_int"};
			$pmt = ${"ca_closing_" . $fld . "_pmt"};
			if ($int == "N" || $int == "X") {
				if ($pmt > 0) $txt .= "- A valid interval for the " . $t 
					. " payment is required if the amount is greater than zero.\\n";
			}
		}
		$val .= $txt;
		
		if (!$ca_closing_capital_amt > '') {
			$val .= "- Please enter a value for Capital Contribution.\\n";
		} elseif ($ca_closing_capital_amt != 0) {
			if (!$ca_closing_capital_desc > '' || $ca_closing_capital_desc == "(n/a)") { 
				$val .= "- You must enter a description for the Capital Contribution.\\n";
			}
		}
		
		if (!$ca_closing_deposit_amt > '') {
			$val .= "- Please enter a value for Deposit Amount.\\n";
		} elseif ($ca_closing_deposit_amt != 0) {
			if (!$ca_closing_deposit_desc > '' || $ca_closing_deposit_desc == "(n/a)") { 
				$val .= "- You must enter a description for the Deposit collected.\\n";
			}
		}
			
		if (!$ca_closing_fixed_amt > '') {
			$val .= "- Please enter a value for Other Fixed Amount.\\n";
		} elseif ($ca_closing_fixed_amt != 0) {
			if (!$ca_closing_fixed_amt > '' || $ca_closing_fixed_desc == "(n/a)") { 
				$val .= "- You must enter a description for the Other Fixed Amount.\\n";
			}
		}		
	}
	
	if ($val > '') {
		$val = "You must correct the following before the changes can be saved:\\n\\n" . $val . "\\n";
		$action = '';
	}
}

if ($err == '' && ($action == 'save' || $action == 'reviewed')) {
	// post record.
	$tmpDate = date('Y-m-d H:i:s', time());
	$sql = 'UPDATE `ca8` SET '
	  . "ca_last_update = '" 			. $tmpDate . "', "
	  . 'ca_closing_spcl_asmt = "' 		. $ca_closing_spcl_asmt . '", '
	  . 'ca_closing_exit1_amt = '		. $ca_closing_exit1_amt . ', '
	  . 'ca_closing_exit1_desc = "'		. SavePrep($ca_closing_exit1_desc) . '", '
	  . 'ca_closing_exit2_amt = '		. $ca_closing_exit2_amt . ', '
	  . 'ca_closing_exit2_desc = "'		. SavePrep($ca_closing_exit2_desc) . '", '
	  . 'ca_closing_exit3_amt = '		. $ca_closing_exit3_amt . ', '
	  . 'ca_closing_exit3_desc = "'		. SavePrep($ca_closing_exit3_desc) . '", '
	  . 'ca_closing_exit4_amt = '		. $ca_closing_exit4_amt . ', '
	  . 'ca_closing_exit4_desc = "'		. SavePrep($ca_closing_exit4_desc) . '", '
	  . 'ca_closing_advance = "' 		. $ca_closing_advance . '", '
	  . 'ca_closing_asmt_num = "' 		. $ca_closing_asmt_num . '", '
	  . 'ca_closing_spcl_num = "' 		. $ca_closing_spcl_num . '", '
	  . 'ca_closing_mstr_num = "' 		. $ca_closing_mstr_num . '", '
	  . 'ca_closing_addl_num = "' 		. $ca_closing_addl_num . '", '
	  . 'ca_closing_park_num = "' 		. $ca_closing_park_num . '", '
	  . 'ca_closing_other_num = "'		. $ca_closing_other_num . '", '
	  . 'ca_closing_asmt_int = "' 		. $ca_closing_asmt_int . '", '
	  . 'ca_closing_spcl_int = "' 		. $ca_closing_spcl_int . '", '
	  . 'ca_closing_mstr_int = "' 		. $ca_closing_mstr_int . '", '
	  . 'ca_closing_addl_int = "' 		. $ca_closing_addl_int . '", '
	  . 'ca_closing_park_int = "' 		. $ca_closing_park_int . '", '
	  . 'ca_closing_other_int = "'		. $ca_closing_other_int . '", '
	  . 'ca_closing_asmt_pmt = "' 		. SavePrep($ca_closing_asmt_pmt) . '", '
	  . 'ca_closing_spcl_pmt = "' 		. SavePrep($ca_closing_spcl_pmt) . '", '
	  . 'ca_closing_mstr_pmt = "' 		. SavePrep($ca_closing_mstr_pmt) . '", '
	  . 'ca_closing_addl_pmt = "' 		. SavePrep($ca_closing_addl_pmt) . '", '
	  . 'ca_closing_park_pmt = "' 		. SavePrep($ca_closing_park_pmt) . '", '
	  . 'ca_closing_other_pmt = "'		. SavePrep($ca_closing_other_pmt) . '", '
	  . 'ca_closing_addl_desc = "'		. SavePrep($ca_closing_addl_desc) . '", '
	  . 'ca_closing_other_desc = "'		. SavePrep($ca_closing_other_desc) . '", '
	  . 'ca_closing_capital_amt = "' 	. SavePrep($ca_closing_capital_amt) . '", '
	  . 'ca_closing_capital_desc = "'	. SavePrep($ca_closing_capital_desc) . '", '
	  . 'ca_closing_deposit_amt = "' 	. SavePrep($ca_closing_deposit_amt) . '", '
	  . 'ca_closing_deposit_desc = "' 	. SavePrep($ca_closing_deposit_desc) . '", '
	  . 'ca_closing_fixed_amt = "' 		. SavePrep($ca_closing_fixed_amt) . '", '
	  . 'ca_closing_fixed_desc = "' 	. SavePrep($ca_closing_fixed_desc) . '", '
	  . 'ca_closing_xfer_fee = ' 		. SavePrep($ca_closing_xfer_fee) . ', '
	  . 'ca_closing_xfer_link = '		. $ca_closing_xfer_link . ', '
	  . 'ca_closing_proration = "' 		. SavePrep($ca_closing_proration, false) . '", '
	  . 'ca_closing_msg = "' 			. SavePrep($ca_closing_msg, false) . '"';
	$sql .= " WHERE ca_id = " . $ca_id;

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to update association data:<br>" . mysqli_error($conn) 
			. '<br>SQL was: ' . $sql . '<br>Please contact Tech Support.';
		$action = "error";
	} else {
		$saved = 'Y';
		
		if ($homes_update_info > '') {
			$txt = '';
			$sql = '';
			
			if ($ca_closing_addl_int != "V" 
			&& stripos($homes_update_info, "Additional Association payment interval") !== false) {	
				$sql .= ' home_addl_int = "' . $ca_closing_addl_int . '",';
				$txt .= "  - Additional Association payment interval was set to '" 
					. $aryInt[$ca_closing_addl_int] . "'.\\n";
			}
			if ($ca_closing_addl_pmt > 0 
			&& stripos($homes_update_info, "Additional Association payment amount") !== false) {	
				$sql .= ' home_addl_pmt = "' . $ca_closing_addl_pmt . '",';
				$txt .= "  - Additional Association payment amount was set to $"  
					. number_format($ca_closing_addl_pmt, 2) . ".\\n";
			}
			if ($ca_closing_mstr_int != "V"  
			&& stripos($homes_update_info, "Master Association payment interval") !== false) {
				$sql .= ' home_mstr_int = "' . $ca_closing_mstr_int . '",';
				$txt .= "  - Master Association payment interval was set to '" 
					. $aryInt[$ca_closing_mstr_int] . "'.\\n";
			}
			if ($ca_closing_mstr_pmt > 0
			&& stripos($homes_update_info, "Master Association payment amount") !== false) {	
				$sql .= ' home_mstr_pmt = "' . $ca_closing_mstr_pmt . '",';
				$txt .= "  - Master Association payment amount was set to $"  
					. number_format($ca_closing_mstr_pmt, 2) . ".\\n";
			}
			if ($ca_closing_park_int != "V"
			&& stripos($homes_update_info, "Parking Fee payment interval") !== false) {
				$sql .= ' home_park_int = "' . $ca_closing_park_int . '",';
				$txt .= "  - Parking Fee payment interval was set to '" 
					. $aryInt[$ca_closing_park_int] . "'.\\n";
			}	
			if ($ca_closing_park_pmt > 0		
			&& stripos($homes_update_info, "Parking Fee payment amount") !== false) {
				$sql .= ' home_park_pmt = "' . $ca_closing_park_pmt . '",';
				$txt .= "  - Parking Fee payment amount was set to $"  
					. number_format($ca_closing_park_pmt, 2) . ".\\n";
			}
			if ($ca_closing_other_int != "V"
			&& stripos($homes_update_info, "Other Recurring Payment interval") !== false) {
			 	$sql .= ' home_other_int = "' . $ca_closing_other_int . '",';
				$txt .= "  - Other Recurring Payment interval was set to '" 
					. $aryInt[$ca_closing_other_int] . "'.\\n";
			}	
			if ($ca_closing_other_pmt > 0		
			&& stripos($homes_update_info, "Other Recurring Payment amount") !== false) {
				$sql .= ' home_other_pmt = "' . $ca_closing_other_pmt . '",';
				$txt .= "  - Other Recurring Payment amount was set to $"  
					. number_format($ca_closing_other_pmt, 2) . ".\\n";
			}	
			if (stripos($homes_update_info, "Other Recurring Payment description") !== false) {
				$sql .= ' home_other_desc = "' . SavePrep($ca_closing_other_desc) . '",';
				if ($ca_closing_other_desc == "(n/a)") {
					$txt .= "  - Other Recurring Payment description was set to '(n/a)'.\\n";
				} else {
					$txt .= "  - Other Recurring Payment description was changed.\\n";
				}
			}
			if ($sql > '') {
				$sql = 'UPDATE homes SET ' . trim($sql, ",") . ' WHERE home_ca = ' . $ca_id;
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					trigger_error("Update of homes data failed: " . mysqli_error($conn) . "\n SQL: " . $sql);
					$msg .= "\\nFailed to update homes data with new setting.  Advise Tech Support.\\n";
				} else {
					$txt = "\\nThe following edits were made to ALL homes in this association:\\n" . $txt . "\\n";
					$msg .= $txt;
				}
			}
		} // end of update home intervals and payments.

		$homes_update_info = '';
		 
		if ($action == 'reviewed') {
			$action = 'next';
		} else {
			$action = 'saved';
		}
		$ca_last_update = $tmpDate;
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
	$lnk = "adiCA7.php";
	$action = "goto";
}

if ($action == "next") {
	$lnk = "adiCA9.php";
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

<title>Association Settings 8</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk  = "<?php echo $lnk;?>";
var edtr = "<?php echo $canEdit;?>";

var msg = "<?php echo $msg;?>";
if (msg.length > 0) {
	alert(msg);
}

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
	HighlightBackgrounds();
}

function ChangedAmt(ctlName)
{
	var ctl = document.getElementById(ctlName);
	if (ctl == undefined) {
		alert("Invalid field: " + ctlName);
		return;
	}
	var ctlHomes = document.getElementById('homes_update_info');
	var valHomes = ctlHomes.value;
	
	if (IsNumeric(ctl.value)) {
		var amt = NumFloat(ctl.value);
		ctl.value = NumFormat(amt);
		if (amt > 0) {
			if (ctlName == "ca_closing_mstr_pmt") {
				if (valHomes.indexOf("Master Association payment amount") == -1) {
					ctlHomes.value = valHomes + "  - Master Association payment amount.\n";
				}
			}
			if (ctlName == "ca_closing_addl_pmt") {
				if (!(document.getElementById('ca_closing_addl_int').value == "V") 
				&& valHomes.indexOf("Additional Association payment amount") == -1) {
					ctlHomes.value = valHomes + "  - Additional Association payment amount.\n";
				}
			}
			if (ctlName == "ca_closing_park_pmt") {
				if (!(document.getElementById('ca_closing_park_int').value == "V") 
 				&& valHomes.indexOf("Parking Fee payment amount") == -1) {
					ctlHomes.value = valHomes + "  - Parking Fee payment amount.\n";
				}
			}
			
			if (ctlName == "ca_closing_other_pmt") {
				if (!(document.getElementById('ca_closing_other_int').value == "V") 
 				&& valHomes.indexOf("Other Recurring Payment amount") == -1) {
					ctlHomes.value = valHomes + "  - Other Recurring Payment amount.\n";
				}
			}
		}
		
	} else {
		ctl.value = '';
		alert("Value must be a number.");
		ctl.focus();
	}
	Changed();
}

function ChangedCapital()
{
	ChangedAmt('ca_closing_capital_amt');
	var amt = document.getElementById("ca_closing_capital_amt").value;
	if (amt == "0.00") {
		document.getElementById("ca_closing_capital_desc").value = "(n/a)";
	} else if (document.getElementById("ca_closing_capital_desc").value == "(n/a)") {
		document.getElementById("ca_closing_capital_desc").value = "";
	}
}

function ChangedDeposit()
{
	ChangedAmt('ca_closing_deposit_amt');
	var amt = document.getElementById("ca_closing_deposit_amt").value;
	if (amt == "0.00") {
		document.getElementById("ca_closing_deposit_desc").value = "(n/a)";
	} else if (document.getElementById("ca_closing_deposit_desc").value == "(n/a)") {
		document.getElementById("ca_closing_deposit_desc").value = "";
	}
	Changed();
}

function ChangedFees()
{
	// if no fees collected in advance, reset all related controls.
	// NOTE: Payment amounts and intervals should NOT be reset or disabled.
	//	They are required for assessment info.
	
	ChangedSpclAsmt();
	var val = RadioGet(document.adiCA8["ca_closing_advance"]);
	var ary = ["asmt", "spcl", "mstr", "addl", "park", "other"];
	
	if (val == 'N') {
		if(!(confirm("NOTE! This will clear the proration information and the descriptions and amounts for Capital Contribution, Security Deposit and One-Time Payment.\n\n"
			+	"Click 'OK' to continue or 'Cancel' to abort."))) {
			RadioSet(document.adiCA8['ca_closing_advance'], "Y");
			return;
		}	
		for(x = 0; x < ary.length; x++) {
			var fld = "ca_closing_" + ary[x];
			document.getElementById(fld + "_num").value = -1;
			document.getElementById(fld + "_num").disabled = true;
		}
		
		// These all get reset.
		document.getElementById("ca_closing_capital_amt").value = "0.00";
		document.getElementById("ca_closing_deposit_amt").value = "0.00";
		document.getElementById("ca_closing_deposit_desc").value = "(n/a)";
		document.getElementById("ca_closing_fixed_amt").value = "0.00";
		document.getElementById("ca_closing_fixed_desc").value = "(n/a)";
		document.getElementById("ca_closing_proration").value = "";
//		if (document.getElementById('ca_closing_other_int').value == "A") {
//			document.getElementById('ca_closing_other_desc').value = "(n/a)";
//		}
		document.getElementById("ca_closing_capital_amt").disabled = true;
		document.getElementById("ca_closing_deposit_amt").disabled = true;
		document.getElementById("ca_closing_deposit_desc").disabled = true;
		document.getElementById("ca_closing_fixed_amt").disabled = true;
		document.getElementById("ca_closing_fixed_desc").disabled = true;
		document.getElementById("proration1").style.display = "none";
		document.getElementById("proration2").style.display = "none";
		
		document.getElementById("advTitle").style.display = "none";
		document.getElementById("noadvTitle").style.display = "table-row";
		
	} else {
		for(x=0; x<6; x++) {
			var fld = "ca_closing_" + ary[x];
			document.getElementById(fld + "_num").disabled = false;
		}
		ctl = document.adiCA8["ca_closing_asmt_num"];
		if (ctl.value < 1) ctl.value = 1;

		document.getElementById("ca_closing_other_desc").disabled = false;
		document.getElementById("ca_closing_capital_amt").disabled = false;
		document.getElementById("ca_closing_deposit_amt").disabled = false;
		document.getElementById("ca_closing_deposit_desc").disabled = false;
		document.getElementById("ca_closing_fixed_amt").disabled = false;
		document.getElementById("ca_closing_fixed_desc").disabled = false;
		document.getElementById("proration1").style.display = "table-row";
		document.getElementById("proration2").style.display = "table-row";
			
		document.getElementById("advTitle").style.display = "table-row";
		document.getElementById("noadvTitle").style.display = "none";
		
		ChangedDeposit();
	}
	Changed();
}

function ChangedExitAmt(ctlName)
{
	ChangedAmt(ctlName);
	ctl = document.getElementById(ctlName);
	if (!(ctl.value == "0.00")) {
		var desc = ctlName.replace("amt", "desc");
		if (document.getElementById(desc).value == "(n/a)") { 
			document.getElementById(desc).value = '';
		}
		if (!(document.getElementById(desc).value > '')) {
			document.getElementById(desc).style.backgroundColor = "yellow";
			document.getElementById(desc).focus;
		}
	}
}

function ChangedExitDesc(ctlName)
{
	ctl = document.getElementById(ctlName);
	var cur = '';
	var curamt = '';
	var pre = '';
	var preamt = '';
	
	if (ctl.value == "(n/a)") {
		var amt = ctlName.replace("desc", "amt");
		document.getElementById(amt).value = "0.00";
	}
	for (x=4;x>1;x--) {
		cur = document.getElementById('ca_closing_exit' + x + "_desc");
		curamt = document.getElementById('ca_closing_exit' + x + "_amt");
		pre = document.getElementById('ca_closing_exit' + (x-1) + "_desc");
		preamt = document.getElementById('ca_closing_exit' + (x-1) + "_amt");

		if (!(cur.value == "(n/a)")
		&& pre.value == "(n/a)"
		&& preamt.value == "0.00") {
			pre.value = cur.value;	
			preamt.value = curamt.value;
			cur.value = "(n/a)";
			curamt.value = "0.00";
		}
	}
	Changed();
}

function ChangedFixed()
{
	ChangedAmt('ca_closing_fixed_amt');
	var amt = document.getElementById("ca_closing_fixed_amt").value;
	if (amt == "0.00") {
		document.getElementById("ca_closing_fixed_desc").value = "(n/a)";
	} else if (document.getElementById("ca_closing_fixed_desc").value == "(n/a)") {
		document.getElementById("ca_closing_fixed_desc").value = "";
	}
	Changed();	
}

function ChangedInt(fld)
{
	var ctlInt = document.adiCA8["ca_closing_" + fld + "_int"];
	var ctlNum = document.adiCA8["ca_closing_" + fld + "_num"];
	var ctlHomes = document.getElementById('homes_update_info');
	var valInt = ctlInt.value;
	var valHomes = ctlHomes.value;
	var txt = "";
	
	// Don't offer to update Homes if new interval is "V".
	
	if (fld == "mstr") {
		if (!(valInt == "V") && valHomes.indexOf("Master Association payment interval") == -1) {
			ctlHomes.value = valHomes + "  - Master Association payment interval.\n";
		}
	}
	if (fld == "addl") {
		if (!(valInt == "V") && valHomes.indexOf("Additional Association payment interval") == -1) {
			ctlHomes.value = valHomes + "  - Additional Association payment interval.\n";
		}
	}
	if (fld == "park") {
		if (!(valInt == "V") && valHomes.indexOf("Parking Fee payment interval") == -1) {
			ctlHomes.value = valHomes + "  - Parking Fee payment interval.\n";
		}
	}
	if (fld == "other") {
		if (!(valInt == "V") && valHomes.indexOf("Other Recurring Payment interval") == -1) {
			ctlHomes.value = valHomes + "  - Other Recurring Payment interval.\n";
		}
		if (valInt == "N") {
			ctlNum.value = 0;
			document.getElementById("ca_closing_other_pmt").value = "0.00";
			document.getElementById("ca_closing_other_desc").value = "(n/a)";
			ctlNum.disabled = true;
			document.getElementById("ca_closing_other_pmt").disabled = true;
			document.getElementById("ca_closing_other_desc").disabled = true;
			
		} else {
			ctlNum.disabled = false;
			document.getElementById("ca_closing_other_pmt").disabled = false;
			document.getElementById("ca_closing_other_desc").disabled = false;
			if (document.getElementById("ca_closing_other_desc").value == "(n/a)") {
				document.getElementById("ca_closing_other_desc").value = "";
			}
		}
	}
	Changed();
}

function ChangedOtherDesc()
{

	var ctlHomes = document.getElementById('homes_update_info');
	var valHomes = ctlHomes.value;

	if (valHomes.indexOf("Other Recurring Payments Description") == -1) {
		ctlHomes.value = valHomes + "  - Other Recurring Payment description.\n";
	}
	Changed();
}

function ChangedPmts(fld)
{
	var ctlInt = document.adiCA8["ca_closing_" + fld + "_int"];
	var ctlNum = document.adiCA8["ca_closing_" + fld + "_num"];
	var num = ctlNum.value;
	if (fld == "asmt") {
	} else {
		if (num < 0) ctlInt.value = "N";
		else if (num > 0 && ctlInt.value == "N") ctlInt.value = "";
	}

	Changed();
}

function ChangedSpclAsmt()
{
	// For special assessments, only the number of payments to collect from
	//	buyer can be edited.  Interval and amount are loaded from CA6 into
	//	hidden fields and echoed as text on the page.
		
	document.getElementById("spclRow").style.display = "none";
	document.getElementById("noSpcl").style.display = "none";
//	document.getElementById("balSpcl").style.display = "none";
	
	document.getElementById("ca_closing_spcl_num").disabled = true;

	var spclAdv = RadioGet(document.adiCA8["ca_closing_spcl_asmt"]);	
	var spclNow = "<?php echo $ca_fin_special_now;?>";
	
	if (spclNow == "N") {
		document.getElementById("ca_closing_spcl_num").value = -1;
		document.getElementById("ca_closing_spcl_int").value = "N";
		document.getElementById("ca_closing_spcl_pmt").value = "0.00";
		document.getElementById("noSpcl").style.display = "";
	
	} else {

		if (spclAdv == "Y") {	// Special assessments must be paid at closing.
			document.getElementById("ca_closing_spcl_num").value = 0;
			document.getElementById("ca_closing_spcl_int").value = "N";
			document.getElementById("ca_closing_spcl_pmt").value = "0.00";
			document.getElementById("balSpcl").style.display = "";
			document.getElementById("ca_closing_spcl_num").disabled=true;
			
		} else {
			// SA exists and buyer will make payments.
			var caInt = "<?php echo $ca_fin_special_int;?>";
			var caMin = <?php echo $ca_fin_special_low;?>;
			var caMax = <?php echo $ca_fin_special_high;?>;
			var caPmt = 0;
			if (caMin == caMax) caPmt = caMax;
		
			document.getElementById("ca_closing_spcl_num").disabled = false;
			document.getElementById("spclRow").style.display = "";
			if (document.getElementById("ca_closing_spcl_num").value == -1) 
				document.getElementById("ca_closing_spcl_num").value = 1;	
			document.getElementById("ca_closing_spcl_int").value = caInt;
			var intText = "<?php 
				if (array_key_exists($ca_fin_special_int, $aryInt)) echo $aryInt[$ca_fin_special_int];
				elseif (!$ca_fin_special_int > '') echo 'Missing!';
				else echo 'Invalid! (' . $ca_fin_special_int . ')';?>";
			document.getElementById("span_spcl_int").innerHTML = intText;
			
			if (intText.indexOf('!') > -1) {
				document.getElementById("span_spcl_int").style.color = "red";
				document.getElementById("span_spcl_int").style.fontWeight = "bold";
			} else {
				document.getElementById("span_spcl_int").style.color = "black";
				document.getElementById("span_spcl_int").style.fontWeight = "normal";
			}
			 
			document.getElementById("ca_closing_spcl_pmt").value = NumFormat(caPmt,2);
		}
	}
	Changed();
	SubmitIt('');
}

function ChangedTextarea(ctlname)
{
	if (ctlname == undefined || !(ctlname > '')) {
		alert("Function ChangedTextarea: Invalid field name.");
		return;
	}
	var ctl = document.getElementById(ctlname);
	var	val = ctl.value.toLowerCase();
	if (val == "(n/a)" || val == "n/a" || val == "(none)" || val == "none") {
		ctl.value = "";
	}
	Changed();
	
}

function ChangedXferPayee(ctlName)
{
	var mgmt = document.getElementById(ctlName).value;
	var url = '';
	if (mgmt > 0) {
		var url = "adiMgmtFirms.php?mgmt=" + mgmt + "&ctl=" + ctlName;
	} else if (mgmt == -2) {			// New was selected
		var url = "adiMgmtFirms.php?new=Y&ctl=" . ctlName;
	}
	if (url > '') {
		var params = "toolbar=0, location=0, directories=0, status=0, menubar=0, scrollbars=1, resizable=1, width=675, height=520"; 
		var newWin = window.open(url, "MgmtFirms", params);
		newWin.moveTo(150, 75);
	}
	Changed();
}

function ClearTextarea(ctlname)
{
	document.getElementById(ctlname).value = '';
}

function HighlightBackgrounds()
{
	HighlightBlankControls(document.adiCA8);
	
	var adv = RadioGet(document.adiCA8['ca_closing_advance']);
	if (adv == "Y") {
		if (document.getElementById("ca_closing_proration").style.backgroundColor == "yellow") {
			document.getElementById("ca_closing_proration").style.backgroundColor = "LightCyan";
		}
		if (document.getElementById('ca_closing_other_desc').style.backgroundColor == "yellow") {
			if (document.getElementById('ca_closing_other_int').value == "N") {
				document.getElementById('ca_closing_other_desc').style.backgroundColor = "LightCyan";
			}
		}
		if (document.getElementById('ca_closing_deposit_desc').style.backgroundColor == "yellow") {
			if (document.getElementById('ca_closing_deposit_amt').value == 0) {
				document.getElementById('ca_closing_deposit_desc').style.backgroundColor = "LightCyan";
			}
		}
		if (document.getElementById('ca_closing_fixed_desc').style.backgroundColor == "yellow") {
			if (document.getElementById('ca_closing_fixed_amt').value == 0) {
				document.getElementById('ca_closing_fixed_desc').style.backgroundColor = "LightCyan";
			}
		}
	}

	if (document.getElementById('ca_closing_msg').style.backgroundColor == "yellow") {
		document.getElementById('ca_closing_msg').style.backgroundColor = "LightCyan";
	}	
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

function GoTo(whichpage,anchor)
{
	if (anchor == undefined) anchor = '';
	var cngd = document.getElementById("changed").value;
	if (cngd == "Y") {
		var txt = "To abandon your changes and go directly to the page you selected, click 'OK'.\n"
				+ "If you want to save your changes first, click 'Cancel', then 'Save', then \n"
				+ "click the link again.";
		if (!(confirm(txt))) return;
	}
	var loc = "adi" + whichpage + ".php";
	if (anchor > '') loc = loc + "#" + anchor;
	document.getElementById('goto').value = loc;
	SubmitIt('goto');
}

function SaveRec(howtosave)
{
	if (howtosave == undefined) howtosave = 'save';
	var valHomes = document.getElementById('homes_update_info').value;
	if (valHomes > '') {
		var txt = "\nIMPORTANT!\n\n"
			+ "\nYou have changed fields that affect ALL homes for this association:\n"
			+ valHomes + "\nIf you click 'OK', ALL homes for this association will receive ALL "
			+ "of the changes shown above.\n\n"
			+ "Click 'Cancel' to not make ANY of these changes to ANY of the homes.\n";
		if (confirm(txt)) {
			var txt = "\nARE YOU SURE?\n\n"
				+ "If you click 'OK', ALL homes for this association will be updated. "
				+ "Click 'Cancel' to skip this update.\n";
			if (confirm(txt)) {
			// don't clear txt
			} else {
				document.getElementById('homes_update_info').value = '';
			}
		} else {
			document.getElementById('homes_update_info').value = '';
		}
	}
	SubmitIt(howtosave);
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	if (actn > ' ') document.getElementById('action').value = actn;
	else document.getElementById('action').value = "";
	EnableAllControls(document.adiCA8);
	document.adiCA8.submit();	
}

</script>


<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	th	{text-align:left; padding-top:12px; font-weight:bold; color:rgb(#a00000)}
	tr	{vertical-align: top}
</style>

</head>
<body>
<div class="container">
<form name="adiCA8" action="adiCA8.php" method="post">

<?php 
	PageHeader("Association Settings 8");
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
<input type="hidden" name="goto" 	id="goto"	value="" />
<input type="hidden" name="changed"	id="changed" value="<?php echo $changed;?>" />

<input type="hidden" name="ca_clients_id" 	id="ca_clients_id" 		
	value="<?php echo $ca_clients_id;?>" />
<input type="hidden" name="ca_last_update" 	id="ca_last_update"		
	value="<?php echo $ca_last_update;?>" />

<input type="hidden" name="homes_update_info" id="homes_update_info" 
	value="<?php echo $homes_update_info;?>" />
	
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
	            	<td class="largerblue" style="padding-top:5px">
	            		Amounts Due From Seller &amp; Buyer For Closings
	            	</td>
                </tr>
           </table>
        </td>
                
      	<td class="noright" style="vertical-align: top; width:200px">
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

<table style="width: 99%; border-style: none; border-spacing: 2px; padding: 1px; margin-top:5px">
<?php 	  
if ($ca_active == "N") { ?>
	<tr>
      	<td colspan="2" style="text-align: center; font-size: larger; color: red; padding-bottom:5px">
        	<b>This association is not active.</b>
        </td>	  
    </tr><?php
}
if (!GoodDate($ca_last_update)) { ?>
	<tr>
      	<td colspan="2" class="warning" style="text-align:center; padding-top:5px; padding-bottom:5px">
        	The information on this page has never been reviewed!	
        </td>  
    </tr><?php
} elseif ($needsreview) { ?>
	<tr>
    	<td colspan="2" class="warning" style="text-align:center; padding-top:5px; padding-bottom:5px">
        	The information on this page needs to be reviewed.
    	</td>	  
    </tr><?php
}
if ($canEdit == 'N') { ?>
	<tr>
      	<td colspan="2" class="adiblue" style="text-align: center; padding-bottom:5px">
			See your supervisor if any of these settings need to be changed.
		</td>
    <tr><?php
} ?>

	<tr>
    	<td style="width:50%; text-align: center; padding-bottom:5px">ResaleDocPro ID:&nbsp;<?php echo $ca_id;?></td>
    	<td style="width:50%; text-align: center; padding-bottom:5px">Client ID:&nbsp;<?php echo $ca_clients_id;?></td>
    </tr>
</table>

<table style="table-layout:fixed; border-style: none; border-spacing: 2px; padding: 1px">
	<tr>
    	<td style="width: 10px; height: 5px"></td>
    	<td style="width: 15px; height: 5px"></td>
        <td style="width: 600px; height: 5px"></td>
        <td style="height: 5px"></td>
        <td style="height: 5px"></td>
    </tr>
    
    <tr><td colspan="5" style="color:rgb(#a00000); height: 30px"><span style="font-size:115%"><b><i><u>Answer these two questions first</u>:</i></b></span></td></tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Does this association require payment in full for  special assessments before an ownership transfer?</td>
        <td colspan="2">
             <input type="radio" name="ca_closing_spcl_asmt" id="ca_closing_spcl_asmt" value="Y" onclick="ChangedSpclAsmt()" <?php if ($ca_closing_spcl_asmt == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_closing_spcl_asmt" id="ca_closing_spcl_asmt" value="N" onclick="ChangedSpclAsmt()" <?php if ($ca_closing_spcl_asmt == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Are <u>any</u> assessments, fees, deposits or other amounts <u>ever</u> collected in advance from a buyer?</td>
        <td colspan="2">
             <input type="radio" name="ca_closing_advance" id="ca_closing_advance" value="Y" 
             	onclick="ChangedFees()" <?php if ($ca_closing_advance == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_closing_advance" id="ca_closing_advance" value="N" 
             	onclick="ChangedFees()" <?php if ($ca_closing_advance == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr><td colspan="5"><a id="pmtinfo"></a></td></tr>
    <tr><th colspan="5">Amounts from Seller</th></tr>
    <tr>
    	<td>&nbsp;</td>
        <td colspan="4">
        	Special fees collected from <b><i><u>Seller</u></i></b> at closing, e.g. exit fees, inspections paid by seller, etc.
        </td>
	</tr>
	<tr>
    	<td>&nbsp;</td>
    	<td colspan="4" class="adiblue" style="font-size:80%; padding-left:20px">
If not applicable, enter "(n/a)" for the fee type and zero for the amount. If used, enter the description<br>
to be printed and the amount to collect. If the amount varies from 
		seller to seller, enter zero.
    	</td>
	</tr>
	<tr>
   		<td colspan="2">&nbsp;</td>
        <td>
        	<input type="text" name="ca_closing_exit1_desc" id="ca_closing_exit1_desc" size="60"
            	onchange="ChangedExitDesc('ca_closing_exit1_amt')" 
            	value="<?php echo $ca_closing_exit1_desc;?>" />
        </td>
        <td colspan="2">
        	<input type="text" name="ca_closing_exit1_amt" id="ca_closing_exit1_amt" size="8" 
            	style="text-align:right" onchange="ChangedExitAmt('ca_closing_exit1_amt')"
            	value="<?php echo number_format($ca_closing_exit1_amt, 2);?>" />
        </td>
    </tr>
	<tr>
   		<td colspan="2">&nbsp;</td>
        <td>
        	<input type="text" name="ca_closing_exit2_desc" id="ca_closing_exit2_desc" size="60"
            	onchange="ChangedExitDesc('ca_closing_exit2_desc')" 
            	value="<?php echo $ca_closing_exit2_desc;?>" />
        </td>
        <td colspan="2">
        	<input type="text" name="ca_closing_exit2_amt" id="ca_closing_exit2_amt" size="8" 
            	style="text-align:right" onchange="ChangedExitAmt('ca_closing_exit2_amt')"
            	value="<?php echo number_format($ca_closing_exit2_amt, 2);?>" />
        </td>
    </tr>
	<tr>
   		<td colspan="2">&nbsp;</td>
        <td>
        	<input type="text" name="ca_closing_exit3_desc" id="ca_closing_exit3_desc" size="60"
            	onchange="ChangedExitDesc('ca_closing_exit3_desc')" 
            	value="<?php echo $ca_closing_exit3_desc;?>" />
        </td>
        <td colspan="2">
        	<input type="text" name="ca_closing_exit3_amt" id="ca_closing_exit3_amt" size="8" 
            	style="text-align:right" onchange="ChangedExitAmt('ca_closing_exit3_amt')"
            	value="<?php echo number_format($ca_closing_exit3_amt, 2);?>" />
        </td>
    </tr>
	<tr>
   		<td colspan="2">&nbsp;</td>
        <td>
        	<input type="text" name="ca_closing_exit4_desc" id="ca_closing_exit4_desc" size="60"
            	onchange="ChangedExitDesc('ca_closing_exit4_desc')" 
            	value="<?php echo $ca_closing_exit4_desc;?>" />
        </td>
        <td colspan="2">
        	<input type="text" name="ca_closing_exit4_amt" id="ca_closing_exit4_amt" size="8" 
            	style="text-align:right" onchange="ChangedExitAmt('ca_closing_exit4_amt')"
            	value="<?php echo number_format($ca_closing_exit4_amt, 2);?>" />
        </td>
    </tr>
    
    <tr id="advTitle"><th colspan="5">Amounts to Collect from Buyer at Closing</th></tr>
    <tr id="noadvTitle"><th colspan="5">Recurring Payments Required of Owners 
		of Homes/Units</th></tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
        <td colspan="6">
            <table id="advPayments" style="border-style:none; border-spacing:2px; padding:0px">
            	<tr>   
                    <td colspan="5" style="vertical-align: top; text-align: center; font-size:85%; 
                    	padding-top:3px; padding-bottom:0px">
                        <b>What you enter here will be the default values for closings and payments 
                        for each home.</b>
                    </td>
                </tr>
                <tr>
                    <td colspan="5" class="adiblue" style="font-size:80%; text-align:center;
                    	padding-bottom:0px">
						If the payment amount is the same for all units, enter that amount.<br>
						If it varies from unit to unit, enter zero for the amount.
					</td>
                </tr>
                <tr>
                    <td colspan="5" style="vertical-align: top; text-align:center; 
                    	padding-top:0px; padding-bottom:5px">
                    	<span style="color:red; font-weight:bold; font-size:85%">
						You cannot change the interval or amount for assessments on this page.
						<br></span>
						<span style="font-size:80%">Use the links to the right of the item to make those changes.</span>
                    </td>
                </tr>
                <tr>
                    <td style="width: 20px; height: 25px">&nbsp;</td>
                    <td style="width: 175px"><span style="font-size: smaller"><b><u>Payment Type</u></b></span></td>
                    <td style="width: 100px; text-align: center"><span style="font-size: smaller"><b><u>Number</u></b></span></td>
                    <td style="width: 100px; text-align: center"><span style="font-size: smaller"><b><u>How Often</u></b></span></td>
                    <td style="width: 100px; text-align: center"><span style="font-size: smaller"><b><u>Amount</u></b></span></td>
                    <td style="font-size:smaller">&nbsp;&nbsp;<b><u>Item Not Correct?</u></b></td>
                </tr>
                <tr>
                    <td style="height: 25px">&nbsp;</td>
                    <td>Regular Assessment</td>
                    <td style="text-align: center">
                        <select name="ca_closing_asmt_num" id="ca_closing_asmt_num" onchange="ChangedPmts('asmt')" >
                            <?php OptionsFromArray2($monthsArray, $ca_closing_asmt_num); ?>
                        </select>
                    </td>
                    <td style="padding-left:5px; text-align:center; 
                    	font-family:Arial, Helvetica, sans-serif; font-size:80%"><?php 
                    		if (array_key_exists($ca_closing_asmt_int, $aryInt)) {
                    			echo $aryInt[$ca_closing_asmt_int];
                    		} else {
                    			echo '<span style="color:red">';
                    			if (!$ca_closing_asmt_int > '') echo '<b>Missing!</b>';
                    			else echo '<b>Invalid!</b> (' . $ca_closing_asmt_int . ')';
                    			echo '</span>';
                    		} ?>
                   		<input type="hidden" name="ca_closing_asmt_int" id="ca_closing_asmt_int" 
                    		value="<?php echo $ca_closing_asmt_int;?>" />
                    </td>
                    <td style="text-align:right; padding-right:15px; font-size:80%; 
                    	font-family:Arial, Helvetica, sans-serif"><?php
                    	if ($ca_closing_asmt_pmt == 0) echo '(Varies by Unit)'; 
                        else echo number_format($ca_closing_asmt_pmt, 2);?>
                        <input type="hidden" name="ca_closing_asmt_pmt" id="ca_closing_asmt_pmt" 
                        	value="<?php echo number_format($ca_closing_asmt_pmt, 2);?>" />
                    </td>
                    <td style="vertical-align: middle"><span style="font-size: smaller">&nbsp;&nbsp;
                    	See <a href="javascript: GoTo('ca3', 'assessments')">Assessments</a>.</span>
                    </td>
                </tr>
                      
                <tr id="noSpcl">
                    <td style="height: 25px">&nbsp;</td>
                    <td>Special Assessment</td>            
                    <td colspan="3" style="vertical-align: middle">
                        <span style="font-size: smaller">There is no special assessment currently in repayment.</span>
                    </td>
                    <td style="vertical-align: middle"><span style="font-size: smaller">&nbsp;&nbsp;
                    	See <a href="javascript: GoTo('ca6', 'spclasmts')">Financial Info</a>.</span>
                    </td>
                </tr>
                
                <tr id="balSpcl">
                    <td style="height: 25px">&nbsp;</td>
                    <td>Special Assessment</td>            
                    <td colspan="3" style="vertical-align: middle">
                        <span style="font-size: smaller">Special Assessment balance must be paid at closing.</span>
                    </td>
                    <td style="vertical-align: middle"><span style="font-size: smaller">&nbsp;&nbsp;
                    	See <a href="javascript: GoTo('ca6', 'spclasmts')">Financial Info</a>.</span>
                    </td>
                </tr>
                
                <tr id="spclRow">
                    <td style="height: 25px">&nbsp;</td>
                    <td>Special Assessment</td>
                    <td style="text-align:center">
                        <select name="ca_closing_spcl_num" id="ca_closing_spcl_num" onchange="ChangedPmts('spcl')" >
                            <?php OptionsFromArray2($monthsArray, $ca_closing_spcl_num); ?>
                        </select>
                    </td>
                    <td style="text-align:center; font-family:Arial, Helvetica, sans-serif; font-size:80%">
                    	<span id="span_spcl_int"<?php 
                    		if (!array_key_exists($ca_closing_spcl_int, $aryInt)) {
                    			echo ' style="color:red; font-weight:bold"';
                    		} ?>><?php 
	                    	if (!$ca_closing_spcl_int > '') 
	                    		echo 'Missing!';
	                    	elseif (array_key_exists($ca_closing_spcl_int, $aryInt))
	                    		echo $aryInt[$ca_closing_spcl_int];
	                    	else echo 'Invalid (' . $ca_closing_spcl_int . ')';?>
	                    </span>
                    	<input type="hidden" name="ca_closing_spcl_int" id="ca_closing_spcl_int" 
                        	value="<?php echo $ca_closing_spcl_int;?>" />
                    </td>
                    <td style="text-align:right; padding-right:15px; font-size:80%;
                    	font-family:Arial, Helvetica, sans-serif"><?php 
                    	if ($ca_closing_spcl_pmt == 0) echo '(Varies by Unit)'; 
                        else echo number_format($ca_closing_spcl_pmt, 2);?>
                        <input type="hidden" name="ca_closing_spcl_pmt" id="ca_closing_spcl_pmt" 
                        	value="<?php echo number_format($ca_closing_spcl_pmt, 2);?>" />
                    </td>
                    <td style="vertical-align: middle"><span style="font-size: smaller">&nbsp;&nbsp;
                    	See <a href="javascript: GoTo('ca6', 'spclasmts')">Financial Info</a>.</span>
                    </td>
                </tr>
                
                <tr id="noMstr">
                	<td style="height: 25px">&nbsp;</td>
                    <td style="vertical-align: middle">Master Association</td>
                    <td colspan="3" style="vertical-align: middle"><span style="font-size: smaller"><?php
						if ($ca_relationship == "S") {
							echo "Any Master fees are collected by the Master.";
						} else {
							echo "This association does not have a Master association.";
						} ?></span>
                    </td>
                    <td style="vertical-align: middle"><span style="font-size: smaller">&nbsp;&nbsp;
                    	See <a href="javascript: GoTo('ca1', 'relationships')">Relationships</a>.</span>
                    </td>
                </tr>
                      
                <tr id="mstrRow">
                    <td style="height: 25px">&nbsp;</td>
                    <td style="vertical-align: middle">Master Association</td>
                    <td style="text-align: center">
                        <select name="ca_closing_mstr_num" id="ca_closing_mstr_num" 
                        	onchange="ChangedPmts('mstr')" ><?php			
                        	OptionsFromArray2($monthsArray, $ca_closing_mstr_num); ?>
                        </select>
                    </td>
                    <td>
                        <select name="ca_closing_mstr_int" id="ca_closing_mstr_int" onchange="ChangedInt('mstr')" >
                        <?php 	if ($ca_master_balances == 'N') 
                            	echo '<option value="N" selected="selected">(n/a)</option>';
                            	else OptionsFromQuery($intQry, 0, 1, $ca_closing_mstr_int);?>
                        </select>
                    </td>
                    <td style="text-align: center">
                        <input type="text" name="ca_closing_mstr_pmt" id="ca_closing_mstr_pmt" size="8" 
                        	style="text-align:right" value="<?php echo number_format($ca_closing_mstr_pmt, 2);?>"
                        	 onchange="ChangedAmt('ca_closing_mstr_pmt')" />
                    </td>
                    <td style="vertical-align: middle"><span style="font-size: smaller">&nbsp;&nbsp;
                    	See <a href="javascript: GoTo('ca1', 'relationships')">Relationships</a>.</span>
                    </td>
                </tr>
                <tr>
                	<td>&nbsp;</td>
                	<td colspan="4" class="adiblue" style="font-size:80%; padding-top:10px; 
                		padding-bottom:5px; font-weight:bold; text-align:center">
                		For the following item(s), you must select "Varies by Unit" for the Interval<br>if some owners pay this fee and others do not.<br>Enter zero for the Amount if the payment amount varies for those that do pay the fee.
                	</td>
                </tr>
                <tr id="noAddl">
                    <td style="height: 25px">&nbsp;</td>
                    <td style="vertical-align: middle">Add'l. Associations</td>
                    <td colspan="3" style="vertical-align: middle"><span style="font-size: smaller">
                    	This association does not collect fees for another association.</span>
                    <td style="vertical-align: middle"><span style="font-size: smaller">&nbsp;&nbsp;
                    	See <a href="javascript: GoTo('ca1', 'relationships')">Relationships</a>.</span>
                    </td>
                </tr>
                      
                <tr id="addlAsmt1">
                    <td style="height: 25px">&nbsp;</td>
                    <td colspan="1" style="vertical-align: middle">
                    	Add'l. Associations
                    </td>
                    <td colspan="3" style="vertical-align: middle; font-size:smaller">
                    	<b>Owners here could also be required to be a member of:</b>
                    </td>
                    <td style="vertical-align: middle"><span style="font-size: smaller">&nbsp;&nbsp;
                    	See <a href="javascript: GoTo('ca1', 'relationships')">Relationships</a>.</span>
                    </td>
                </tr>
                <tr id="addlAsmt2">
                	<td style="height: 20px">&nbsp;</td>
                    <td style="vertical-align: middle">&nbsp;&nbsp;Association Name:</td>
                    <td colspan="4" style="font-size:80%; font-family:Arial, Helvetica, sans-serif"><b><?php
						if (!$ca_addl_assn_name > '') 
							echo '<span style=color:"red">(Name not provided. Fix on CA 1.)</span>';
						else echo $ca_addl_assn_name;?></b>
                	</td>
                </tr>
                <tr id="addlAsmt3">
                	<td>&nbsp;</td>
                    <td>&nbsp;&nbsp;Association Type:</td>
                    <td colspan="4" style="font-size:80%; font-family:Arial, Helvetica, sans-serif"><?php 
						if (!$ca_addl_assn_type > '') 
							echo '<span style=color:"red">(Type not provided. Fix on CA 1.)</span>';
                    	else echo $ca_closing_addl_desc;?>
                    	<input type="hidden" name="ca_closing_addl_desc" id="ca_closing_addl_desc"  
                        	value="<?php echo $ca_closing_addl_desc;?>" />                    	
                    </td>
                </tr>
                <tr id="addlAsmt4">
                	<td style="height: 25px">&nbsp;</td>
                    <td>&nbsp;&nbsp;Payment Information:
                    <td style="text-align: center">
                        <select name="ca_closing_addl_num" id="ca_closing_addl_num" 
                        	onchange="ChangedPmts('addl')" ><?php			
                        	OptionsFromArray2($monthsArray, $ca_closing_addl_num); ?>
                        </select>
                    </td>
                    <td>
                        <select name="ca_closing_addl_int" id="ca_closing_addl_int" onchange="ChangedInt('addl')">
                            <?php if ($ca_addl_assn_fees == 'Y')
                            	OptionsFromQuery($intQry, 0, 1, $ca_closing_addl_int);
                            	else echo '<option value="N" selected="selected">(n/a)</option>';?>
                        </select>
                    </td>
                    <td style="text-align: center">
                        <input type="text" name="ca_closing_addl_pmt" id="ca_closing_addl_pmt" size="8" 
                        	style="text-align:right" value="<?php echo number_format($ca_closing_addl_pmt, 2);?>"
                        	 onchange="ChangedAmt('ca_closing_addl_pmt')" />
                    </td>
                </tr>
                
                <tr id="noPark">
                    <td style="height: 25px">&nbsp;</td>
                    <td style="vertical-align: middle">Parking</td>
                	<td colspan="3" style="vertical-align: middle"><span style="font-size: smaller">
                    	This association does not collect a separate fee for parking.</span>
                    </td>
                    <td style="vertical-align: middle"><span style="font-size: smaller">&nbsp;&nbsp;
                    	See <a href="javascript: GoTo('ca2', 'parking')">Parking</a>.</span>
                    </td>
                </tr>
                      
                <tr id="parkRow">
                    <td style="height: 25px">&nbsp;</td>
                    <td style="vertical-align: middle">Parking</td>
                    <td style="text-align: center">
                        <select name="ca_closing_park_num" id="ca_closing_park_num" onchange="ChangedPmts('park')" >
            <?php			OptionsFromArray2($monthsArray, $ca_closing_park_num); ?>
                        </select>
                    </td>
                    <td>
                        <select name="ca_closing_park_int" id="ca_closing_park_int" 
                        	onchange="ChangedInt('park')" ><?php 
                        	if ($ca_parking_fee == "N") echo '<option value="N" selected="selected">(n/a)</option>';
                        	else OptionsFromQuery($intQry, 0, 1, $ca_closing_park_int);?>
                        </select>
                    </td>
                    <td style="text-align: center">
                        <input type="text" name="ca_closing_park_pmt" id="ca_closing_park_pmt" size="8" 
                        	style="text-align:right"  onchange="ChangedAmt('ca_closing_park_pmt')"
                        	value="<?php echo number_format($ca_closing_park_pmt, 2);?>" />
                    </td>
                    <td style="vertical-align: middle"><span style="font-size: smaller">&nbsp;&nbsp;
                    	See <a href="javascript: GoTo('ca2', 'parking')">Parking</a>.</span>
                    </td>
                </tr>
                      
                <tr id="otherRow">
                    <td>&nbsp;</td>
                    <td style="vertical-align: middle">
                    	Other Recurring Pmts</td>
                    <td style="text-align: center">
                        <select name="ca_closing_other_num" id="ca_closing_other_num"
                        	onchange="ChangedPmts('other')" ><?php
                         	OptionsFromArray2($monthsArray, $ca_closing_other_num); ?>
                        </select>
                    </td>
                    <td>
                        <select name="ca_closing_other_int" id="ca_closing_other_int"
                        	onchange="ChangedInt('other')" ><?php
                            	OptionsFromQuery($intQry2, 0, 1, $ca_closing_other_int);?>
                        </select>
                    </td>
                    <td style="text-align: center">
                        <input type="text" name="ca_closing_other_pmt" id="ca_closing_other_pmt" size="8"
                         style="text-align:right" value="<?php echo number_format($ca_closing_other_pmt, 2);?>"
                          onchange="ChangedAmt('ca_closing_other_pmt')" />
                    </td>
                    <td rowspan="3" style="vertical-align: top; padding-left:10px; line-height:90%">
                    	<span style="font-size: smaller">
                    	Show any other recurring fees collected by<br>this association and not included above.<br>If not applicable, set interval to '(n/a)'.
                        </span>
                    </td>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                    <td>&nbsp;&nbsp;Description:</td>
                    <td colspan="3">
                        <input type="text" name="ca_closing_other_desc" id="ca_closing_other_desc" size="46" value="<?php echo $ca_closing_other_desc;?>" onchange="ChangedOtherDesc()" />
                    </td>
                </tr>
			                
			    <tr>
			    	<th colspan="5"><a id="pmtinfo"></a>One-Time Payments to Collect from the Buyer</th>
			    <tr>
			                
                <tr>
                    <td>&nbsp;</td>
                    <td colspan="3">Amount of capital contribution to collect at closing.</td>
                    <td style="text-align: center">
                        <input type="text" name="ca_closing_capital_amt" id="ca_closing_capital_amt" style="text-align:right" 
                        size="8" onchange="ChangedCapital('ca_closing_capital_amt')" value="<?php echo number_format($ca_closing_capital_amt, 2);?>" />
                    </td>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                    <td colspan="1">&nbsp;&nbsp;Description:</td>
                    <td colspan="3">
                        <input type="text" name="ca_closing_capital_desc" id="ca_closing_capital_desc" size="46" 
                        onchange="Changed()" value="<?php echo $ca_closing_capital_desc;?>" />
                    </td>
                </tr>
                <tr><td colspan="5" style="height: 5px"></td></tr>
                
                <tr>
                    <td>&nbsp;</td>
                    <td colspan="3">Amount of security deposit to collect at closing.</td>
              		<td style="text-align: center">
                        <input type="text" name="ca_closing_deposit_amt" id="ca_closing_deposit_amt" style="text-align:right" 
                        size="8" onchange="ChangedDeposit()" value="<?php echo number_format($ca_closing_deposit_amt, 2);?>" />
                    </td>
                </tr>
                
                <tr>
                    <td>&nbsp;</td>
                    <td colspan="1">&nbsp;&nbsp;Description:</td>
                    <td colspan="3">
                        <input type="text" name="ca_closing_deposit_desc" id="ca_closing_deposit_desc" size="46" 
                        onchange="Changed()" value="<?php echo $ca_closing_deposit_desc;?>" />
                    </td>
                </tr>
                <tr><td colspan="5" style="height: 5px"></td></tr>
                
                <tr>
                    <td>&nbsp;</td>
                    <td colspan="3">Other one-time, non-recurring amount to collect from buyer.</td>
                    <td style="text-align: center">
                        <input type="text" name="ca_closing_fixed_amt" id="ca_closing_fixed_amt" size="8" 
                        style="text-align:right" onchange="ChangedFixed('ca_closing_fixed_amt')" value="<?php echo number_format($ca_closing_fixed_amt, 2);?>" />
                    </td>
            	</tr>
            
                <tr>
                    <td>&nbsp;</td>
                    <td colspan="1">&nbsp;&nbsp;Description:</td>
                    <td colspan="3">
                        <input type="text" name="ca_closing_fixed_desc" id="ca_closing_fixed_desc" size="46" 
                            onchange="Changed()" value="<?php echo $ca_closing_fixed_desc;?>" />
                    </td>
                </tr>
            </table>
        </td>
    </tr>  
      
    <tr><th colspan="5"><a id="admininfo"></a>Administrative Change Fee</th></tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="4">Administrative fee for changing owner records.&nbsp;
            <input type="text" name="ca_closing_xfer_fee" id="ca_closing_xfer_fee" style="text-align:right" 
            size="8" onchange="ChangedAmt('ca_closing_xfer_fee')" 
            value="<?php echo number_format($ca_closing_xfer_fee, 2);?>" />
        </td>    
	</tr>
    
    <tr id="payeeRow">
        <td>&nbsp;</td>
        <td colspan="4">
            Payable To:&nbsp;
            <select name="ca_closing_xfer_link" id="ca_closing_xfer_link" onchange="ChangedXferPayee('ca_closing_xfer_link')" >
                <option value="-1"<?php if ($ca_closing_xfer_link == -1) echo " selected";?>>(Select)</option>
                <option value="-2">(Add New Management Firm)</option>
        <?php   $sql = 'SELECT mgmt_id, mgmt_company FROM management_firms '
                     . 'WHERE mgmt_state = "' . $cam_state . '" '
                     . 'ORDER BY mgmt_company';
                OptionsFromQuery($sql, 0, 1, $ca_closing_xfer_link); ?>
            </select>
        </td>
    </tr>
    
    <tr>
    	<th colspan="5" style="height: 14px"><b>Closings Report Messages</b></th>
    </tr>
    <tr>
    	<td>&nbsp;</td>
        <td colspan="4">These fields will be initialized to what you enter here, but can be edited for each individual report.<br><span class="adiblue"><b>Leave totally blank if no message is desired or the message for each closing is vastly different.</b></span></td>
    </tr>

	<tr id="proration1">
        <td>&nbsp;</td>
        <td colspan="2" style="padding-top:5px">
        	<b>Proration text. </b><span style="font-size: smaller">(Optional.  <b>Use <u>only</u> for prorating dollars due from buyer and seller.</b>)</span>
        </td>
        <td id="colClearProration" colspan="2" style="padding-top:5px; font-size:smaller">
        	<a href="javascript: ClearTextarea('ca_closing_proration')">Clear Text</a>
        </td>
    </tr>
    <tr id="proration2">
        <td>&nbsp;</td>
        <td colspan="4" style="padding-left:10px; vertical-align:top">
        	<textarea name="ca_closing_proration" id="ca_closing_proration" rows="4" cols="72" 
            	onchange="ChangedTextarea('ca_closing_proration')"><?php echo $ca_closing_proration;?></textarea>
        </td>
    </tr>
    
    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="padding-top:5px"><b>Closing Message. </b><span style="font-size: smaller">(Optional. Additional text to be printed on all closing statements for this association.)</span>
        </td>
        <td colspan="2" style="padding-top:5px; font-size:smaller">         	
            <a href="javascript: ClearTextarea('ca_closing_msg')">Clear Text</a>
        </td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
        <td colspan="4" style="padding-left:10px">
        	<textarea name="ca_closing_msg" id="ca_closing_msg" rows="4" cols="72" 
            	onchange="ChangedTextarea('ca_closing_msg')"><?php echo $ca_closing_msg;?></textarea>
		</td>
    </tr>

    <tr>
        <td colspan="5" style="padding-top:10px"><?php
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
      	<input type="checkbox" onclick="SaveRec('reviewed')">&nbsp;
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
		    	onclick="SaveRec('save')" />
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

function Initialize(ctl, vlu, msg)
{
	if (ctl == undefined || !ctl > '') return;
	if (vlu == undefined) vlu = '';
	if (msg == undefined || !(msg > '')) msg = ctl;
	
	if (!(ctl.value == vlu)) {
		var oldvlu = ctl.value;
		ctl.value = vlu;
		if (vlu == "-1") vlu = "(none)";
		ctlChanged = true;
		dfltTxt += " - Set " + msg + " to '" + vlu + "'. (Was '" + oldvlu + "'.)\n";
	}
}

var allowEdits = "<?php echo $canEdit;?>";
ctlChanged = false;		// this is defined in adiInclude.js
var dfltTxt = '';

/* 
	As of 9/27/2017, intervals and payment amounts for regular and special
	assessments are loaded with values from CA 3 and CA 6, respectively,
	when the form is loaded. If values there are invalid, a pop-up
	is displayed advising the user to go to those pages and correct. Until
	they do, they cannot edit this page.
	The values are displayed as text on the page with 	hidden controls 
	holding the values for CA 8.
*/
 
var ca3int 	= "<?php echo $ca_asmt_reg_int;?>";
var ca3low 	= <?php echo $ca_asmt_reg_low;?>;
var ca3high = <?php echo $ca_asmt_reg_high;?>;
var advPmts = RadioGet(document.adiCA8['ca_closing_advance']);
var spclNow = "<?php echo $ca_fin_special_now;?>";
var spclAdv = RadioGet(document.adiCA8['ca_closing_spcl_asmt']);
var ca6int 	= "<?php echo $ca_fin_special_int;?>";
var ca6high = <?php echo $ca_fin_special_high;?>;
var txt = '';


if (ca3low == 0 || ca3high == 0) 
	txt += " - The regular assessment payment amount range on CA Settings 3 is invalid.\n";
if (ca3int == "N" || ca3int == "X") 
	txt += " - The regular assessment payment interval on CA Settings 3 is invalid.\n";
if (spclNow == "Y") {
	if (ca6high == 0)
		txt += " - The special assessment payment amount range on CA Settings 6 is invalid.\n";
	if (ca6int == "N" || ca6int == "X")
		txt += " - The special assessment payment interval on CA Settings 6 is invalid.\n";
}
if (txt > '') {
	txt = "\nYou must correct the following issues before you can make changes on this page:\n" + txt;
	alert(txt);
	allowEdits = "N";
}					

// Special assessment collect in advance row.
document.getElementById("noSpcl").style.display = "none";	
document.getElementById("spclRow").style.display = "none";
document.getElementById("balSpcl").style.display = "none";

if (spclNow == "N") {
	document.getElementById("noSpcl").style.display = "";
} else {
	// there is a current SA.	
	if (spclAdv == "Y") {
		// SA balance must be paid at closing.
		document.getElementById("balSpcl").style.display = "";
		document.getElementById("spclRow").style.display = "";
	}
}

var camType = "<?php echo $cam_type;?>";
if (!(camType == "C")) {
	document.getElementById("payeeRow").style.display = "none";
}

if (allowEdits == 'Y') {

	if (!(SelectItemThere(document.adiCA8["ca_closing_spcl_num"], -1))) {
		SelectItemAdd(document.adiCA8["ca_closing_spcl_num"], "(n/a)", -1);
	}
	// if no fees collected in advance, reset and disable all related controls.
	if (advPmts == 'N') {
		document.getElementById("advTitle").style.display = "none";
		
		Initialize(document.getElementById("ca_closing_asmt_num"), 0, "number of assessment payments");
		Initialize(document.getElementById("ca_closing_spcl_num"), 0, "number of special assessment payments");
		Initialize(document.getElementById("ca_closing_mstr_num"), 0, "number of master association payments");
		Initialize(document.getElementById("ca_closing_addl_num"), 0, "number of additional association payments");
		Initialize(document.getElementById("ca_closing_park_num"), 0, "number of parking payments");
		Initialize(document.getElementById("ca_closing_other_num"), 0, "number of other payments");

		Initialize(document.getElementById("ca_closing_capital_amt"), "0.00", "capital contribution amount");
		Initialize(document.getElementById("ca_closing_deposit_amt"), "0.00", "deposit amount");
		Initialize(document.getElementById("ca_closing_deposit_desc"), "(n/a)", "deposit description");
		Initialize(document.getElementById("ca_closing_fixed_amt"), "0.00", "fixed payment amount");
		Initialize(document.getElementById("ca_closing_fixed_desc"), "(n/a)", "fixed payment description");
		Initialize(document.getElementById("ca_closing_proration"), "", "proration text");

		document.getElementById("ca_closing_asmt_num").disabled = true;
		document.getElementById("ca_closing_spcl_num").disabled = true;
		document.getElementById("ca_closing_mstr_num").disabled = true;
		document.getElementById("ca_closing_addl_num").disabled = true;
		document.getElementById("ca_closing_park_num").disabled = true;
		document.getElementById("ca_closing_other_num").disabled = true;
		
		document.getElementById("ca_closing_capital_amt").disabled = true;
		document.getElementById("ca_closing_deposit_amt").disabled = true;
		document.getElementById("ca_closing_deposit_desc").disabled = true;
		document.getElementById("ca_closing_fixed_amt").disabled = true;
		document.getElementById("ca_closing_fixed_desc").disabled = true;
		document.getElementById("proration1").style.display = "none";
		document.getElementById("proration2").style.display = "none";
		
	} else {
		// Advance pmts from buyer are collected.
		document.getElementById("noadvTitle").style.display = "none";
		
		if (spclNow == "N") {
			Initialize(document.getElementById("ca_closing_spcl_num"), "0", "number of special assessment payments");
			Initialize(document.getElementById("ca_closing_spcl_int"), "N", "special assessment payment interval");
			Initialize(document.getElementById("ca_closing_spcl_pmt"), "0.00", "special assessment payment amount");
			document.getElementById('spclRow').style.display = "none";
			document.getElementById('balSpcl').style.display = "none";
			
		} else { 
			// There is a current special assessment			
			if (spclAdv == "Y") {	
				// Special assessments must be paid at closing.
				// Just hide fields, but don't change values from CA3.
/*
				if (camid == 6) {
					Initialize(document.getElementById("ca_closing_spcl_num"), "0", "number of special assessment payments");
					Initialize(document.getElementById("ca_closing_spcl_int"), "N", "special assessment payment interval");
					Initialize(document.getElementById("ca_closing_spcl_pmt"), "0.00", "special assessment payment amount");
				}
*/
				document.getElementById('spclRow').style.display = "none";
				document.getElementById('noSpcl').style.display = "none";
			
			} else {
				// New owner takes over special assessment payments.			
				sa_int = document.getElementById("ca_closing_spcl_int").value;
				if (sa_int == "N" || sa_int == "X") {
					document.getElementById("ca_closing_spcl_int").value = ca3int;
					ctlChanged = true;
					dfltTxt += " - Set special assessment payment interval to '"
						+ ca3int + "'. (Was '" + sa_int + "'.)\n";
				}
				document.getElementById('balSpcl').style.display = "none";
				document.getElementById('noSpcl').style.display = "none";
			}			
		}
	} // end of advance payments logic.
	
	var ctl = document.getElementById('ca_closing_proration');
	var	val = ctl.value.toLowerCase();
	var oldval = '';
	if (val == "(n/a)" || val == "n/a" || val == "(none)" || val == "none") {
		oldval = val;
		ctl.value = "";
		dfltTxt += " - Cleared proration text. (Was '" + oldval + "'.)\n";
	}
	
	var ctl = document.getElementById('ca_closing_msg');
	var	val = ctl.value.toLowerCase();
	var oldval = '';
	if (val == "(n/a)" || val == "n/a" || val == "(none)" || val == "none") {
		ctl.value = "";
		dfltTxt += " - Cleared closing message. (Was '" + oldval + "'.)\n";
	}

	HighlightBackgrounds();
	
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
	}

} else {
	// Make all controls except buttons readOnly.
	ReadOnlyAllControls(document.adiCA8);
	// Hide Save & Cancel
	document.getElementById('cmdSave').style.display = "none";
	document.getElementById('cmdCancel').style.display = "none";
	// Hide verification line
	document.getElementById('verified').style.display = "none";
}

var camid = "<?php echo $ca_cam;?>";
// Master association rows.
var rel = "<?php echo $ca_relationship;?>";
var bals = "<?php echo $ca_master_balances;?>";
if (camid == 6) {
	SelectSet(document.adiCA8['ca_closing_mstr_num'], "0");
	SelectSet(document.adiCA8['ca_closing_mstr_int'], "U");
	document.getElementById('ca_closing_mstr_pmt').value = 0;
	document.getElementById("noMstr").style.display = "none";
	document.getElementById("mstrRow").style.display = "none";
} else if (rel == "S") {
	if (bals == "Y") {
		document.getElementById("noMstr").style.display = "none";
		var ival = "<?php echo $ca_closing_mstr_int;?>";
		if (!(ival > '')) SelectSet(document.adiCA8['ca_closing_mstr_int'], "U");
		if (!(document.getElementById('ca_closing_mstr_int').value == "U")) {
			SelectItemRemove(document.adiCA8['ca_closing_mstr_int'], "U");
		}
	} else {
		document.getElementById("mstrRow").style.display = "none";
	}
} else {
	document.getElementById("mstrRow").style.display = "none";
}

// Special Asmt rows
var camid = <?php echo $ca_cam;?>;
if (camid == 6) {
	document.getElementById('noSpcl').style.display = "none";
	document.getElementById('spclRow').style.display = "none";
	document.getElementById('balSpcl').style.display = "none";
}

// Additional association rows.
var fees = "<?php echo $ca_addl_assn_fees;?>";
if (fees == "Y") {
	document.getElementById("noAddl").style.display = "none";
	var ival = "<?php echo $ca_closing_addl_int;?>";
	if (!(ival > '')) SelectSet(document.adiCA8['ca_closing_addl_int'], "U");
	if (!(document.getElementById('ca_closing_addl_int').value == "U")) {
		SelectItemRemove(document.adiCA8['ca_closing_addl_int'], "U");
	}
} else {
	document.getElementById("addlAsmt1").style.display = "none"; 
	document.getElementById("addlAsmt2").style.display = "none"; 
	document.getElementById("addlAsmt3").style.display = "none"; 
	document.getElementById("addlAsmt4").style.display = "none"; 
}

// Parking rows.
var park = "<?php echo $ca_parking_fee;?>";
if (park == "N") {
	document.getElementById("parkRow").style.display = "none";
} else {
	document.getElementById("noPark").style.display = "none";
	var ival = "<?php echo $ca_closing_park_int;?>";
	if (!(ival > '')) SelectSet(document.adiCA8['ca_closing_park_int'], "U");
	if (!(document.getElementById('ca_closing_park_int').value == "U")) {
		SelectItemRemove(document.adiCA8['ca_closing_park_int'], "U");
	}
}

// other row.
var interval = document.getElementById('ca_closing_other_int').value;
if (interval == "N") {
	document.getElementById('ca_closing_other_num').disabled = true;
	document.getElementById('ca_closing_other_pmt').disabled = true;
	document.getElementById('ca_closing_other_desc').disabled = true;
}

var val = "<?php echo $val;?>";
if (val > '') alert(val);

var actn = document.getElementById("action").value;
if (actn == "saved") alert("Your changes have been saved.");

document.getElementById("action").value = '';

</script>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
