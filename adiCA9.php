<?php
include_once("adiInclude.php");
SessionSet(false, "adiCA9");
SessionTest("CA9");

/*
	2021-06-26
		Improper initialization of FHA & VA fields was causing "invalid date" message
		  on load and "unsaved changes" on exit when there were none.
		Table ca9 had mixed values for the ID and expire dates for these fields. Ran
		  queries to repair and fixed logic on this page to assure no further
		  incorrect values in table.
		If not condo, "A" values are forced for FHA & VA on load.
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2020-03-04
		Bug fix. Field ca_loan_VA_expire was being blanked upon save if (unknown).
	2020-03-02
		Link for VA no longer allows searching without registering in a complicated
		  manner. Removed the requirement for a date by allowing (unknown).
	2020-02-08
		Allowed for R (Rejected) for FHA Approved.
		Allowed for (unknown) and (rejected) for FHA expire date.
	2020-01-28
		Corrected minor logic/text issues.
		Per Cliff, removed the FNMA fields.
	2020-01-25
		Completed work on showing/hiding/defaulting GSE approval fields.
		Added call to open new dialog adiFHA_HUD_Dialog.
	2020-01-23
		Added show/hide logic for FHA rows when FHA Approval is changed.
	2019-12-11
		Added radio button for Allow FHA approval via HUD 9992?
	2018-10-08
		Fixed misleading message regarding required rental.
	2018-06-29
		Changed order of questions at bottom to better group.
	2018-06-23
		Added text explaining live-work unit requirements.
	2018-06-19
		Made changes for new Fannie Mae requirements:
		- Added new field ca_loan_land_trust
		- Added new field ca_loan_shared_equity
		- Added ability to auto-create new documents record for live-work unit list.
		- Auto set to 'Y' and disable ca_loan_ineligible2 (Hotel) if either restricted 
		  occupancy or rental pooling is 'Y'.  Show message accordingly.
	2017-11-12
		Added ChangedForeclosureMonths().
		If ca_loan_foreclosure is changed to Yes and months is None,
		 set months to (See statutes.)
	2017-11-08
		Added Interior Adjoining Doors and Vacation/Resort Property to 
		lu_hotel_services.
	2017-09-07
		Removed all logic for NC Realtor. That table is now never used.
	2017-09-06
		Removed duplicate ConnectDB().
		Reactivated link to NC Realtor.
	2017-08-02
		Added SessionSet(), verified/fixed all window.location.replace, removed
			any SessionLink due to using global $sid.
	2017-05-17
		Page not flagging "Changed" when FHA Expiration Date was changed. All of the GSE supplemental
		  fields were this way.  Fixed all.
	2016-11-16
		Removed field ca_loan_litigation.  It has been moved to CA5 as
		  ca_lit_safety.
	2016-04-04
		Display ca alias versus name.
	2016-05-15
		Added new fields ca_loan_deed_restrictions, ca_loan_deed_restrictions_text,
		ca_loan_memberships, ca_loan_memberships_text.
	2016-04-25
		Removed "more than one" fields.  (They went to CA3.)
	2016-04-21
		Added option for Rental Advertising in hotel list.
	2016-04-08
		Added new field ca_loan_live_work_list.
	2016-03-31
		Changed title of default comments.
	2016-02-18
		Added new field ca_loan_one_owns_multi_list and special checkbox.
	2016-01-31
		Added new field ca_loan_default_comments.
	2016-01-15
		Use special defaults for CMI for ca_loan_foreclosure fields.
	2015-09-17
		Changed text for foreclosure/deed-in-lieu question.
		Changed text box for foreclosure notes to text area to accomodate
			enlarging that field from VARCHAR(64) to MEDTEXT.
	2015-09-10
		Updated mysql_ functions.
	2015-08-03
		Needs review was being determined in wrong place.  Moved.
	2015-08-01
		Added old/no update message at top.
		Enhanced last update message at bottom.
	2015-07-31
		Automatically go to PA (if applicable) or back to Info when reviewing.
	2015-07-20
		Added checkbox and logic for verification of info.
	2015-06-23
		Session write close.
	2015-06-11
		Added "(See statutes.)" and "(See notes.)" to list of options for foreclosure months.
		Added field ca_loan_foreclosure_notes. Limited to 64 characters.
	2015-06-09
		Fixed bug where Prev/Next links were not showing on new association setup.
		Added link to go back to AssnInfo page when doing setup.
	2015-06-05
		Erroneous data validation error for 20% non-assessment income.  Due to control
			not being visible due to ca_fin_reporting not being "Y".
		Changed foreclosure_months from 0-6, 7+ to None,1,2,3,...6,9,,12,Unlimited.
		Added logic to get default months from new lu_states table.
	2015-06-03
		Added fields ca_loan_foreclosure and ca_loan_foreclosure_months.
	2015-03-06 00:03:43 - Processed by HTML_to_CSS.
*/

function Validate($vlu, $msg, $typ)
{
	$vlu .= '';
	if (strlen($vlu) > 0) {
		return '';
	} else {
		if ($typ == "select") $erm = " - You must make a selection for " . $msg . ".\\n";
		else $erm = " - You must enter a value for " . $msg . ".\\n";
		return $erm;
	}
}

/*
	Navigation is different for this group of pages.  Previous and Next refer to pages in the CAx group.  
	No PagePut is done.	Instead, PageGet is used to return the calling page.
	If CASetup is true, different navigation is shown.
*/	

$CASetup = in_array("adiAssnInfo.php", $_SESSION['sn_pages']);

if (PageGet() == "adiCA9.php") PagePop();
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
$assnname	= '';
$assncode	= '';
$cam		= 0;
$camname	= '';

$livework_id 	= -1;
$livework_file 	= "";
$livework_path 	= "";

$aryLienMonths = array("None", "1", "2", "3", "4", "5", "6", "9", "12",
	"Unlimited", "(See note.)", "(See statutes.)");
$default_months = "None";
$default_foreclosure = "N";

$conn = ConnectDB();

$PA = false;

$action = NullPost('action');
$saved  = NullPost('saved', 'Y');

if ($action <> 'reload' && isset($_POST['ca_id'])) {	// Load fields from form.

	$ca_id 						= $_POST['ca_id'];
	$ca_cam 					= $_POST['ca_cam'];
	$ca_last_update 			= $_POST['ca_last_update'];
	$ca_loan_FHA 				= NullPost('ca_loan_FHA', '');
	$ca_loan_FHA_id 			= NullPost('ca_loan_FHA_id');
	$ca_loan_FHA_via_HUD		= NullPost('ca_loan_FHA_via_HUD');
	$ca_loan_FHA_expire			= NullPost('ca_loan_FHA_expire');
	$ca_loan_VA 				= NullPost('ca_loan_VA', '');
	$ca_loan_VA_id 				= NullPost('ca_loan_VA_id');
	$ca_loan_VA_expire			= NullPost('ca_loan_VA_expire');
	$ca_loan_bankruptcy			= NullPost('ca_loan_bankruptcy', '');
	$ca_loan_bankruptcy_text	= $_POST['ca_loan_bankruptcy_text'];
	$ca_loan_foreclosure		= NullPost('ca_loan_foreclosure');
	$ca_loan_foreclosure_months	= NullPost('ca_loan_foreclosure_months');
	$ca_loan_foreclosure_notes	= NullPost('ca_loan_foreclosure_notes', "(n/a)");
	$ca_loan_ineligible1 		= NullPost('ca_loan_ineligible1', '');
	$ca_loan_ineligible2 		= NullPost('ca_loan_ineligible2', '');
	$ca_loan_ineligible3 		= NullPost('ca_loan_ineligible3', '');
	$ca_loan_ineligible4 		= NullPost('ca_loan_ineligible4', '');
	$ca_loan_ineligible5 		= NullPost('ca_loan_ineligible5', '');
	$ca_loan_ineligible6 		= NullPost('ca_loan_ineligible6', '');
	$ca_loan_ineligible7 		= NullPost('ca_loan_ineligible7', '');
	$ca_loan_ineligible8 		= NullPost('ca_loan_ineligible8', '');
	$ca_loan_ineligible9 		= NullPost('ca_loan_ineligible9', '');
	$ca_loan_hotel_services 	= NullPost('ca_loan_hotel_services', '');
	$ca_loan_restricted_occupancy = NullPost('ca_loan_restricted_occupancy', '');
	$ca_loan_bus_ownership 		= NullPost('ca_loan_bus_ownership', '');
	$ca_loan_bus_text 			= $_POST['ca_loan_bus_text'];
	$ca_loan_common_leased 		= NullPost('ca_loan_common_leased', '');
	$ca_loan_income_pct 		= NullPost('ca_loan_income_pct', '');
	$ca_loan_land_trust = NullPost('ca_loan_land_trust', '');
	$ca_loan_shared_equity 		= NullPost('ca_loan_shared_equity', '');
	$ca_loan_securities 		= NullPost('ca_loan_securities', '');
	$ca_loan_promotion 			= NullPost('ca_loan_promotion', '');
	$ca_loan_nonconforming 		= NullPost('ca_loan_nonconforming', '');
	$ca_loan_seller_excesses 	= NullPost('ca_loan_seller_excesses', '');
	$ca_loan_live_work_list		= NullPost('ca_loan_live_work_list', '');
	$ca_loan_memberships		= NullPost('ca_loan_memberships');
	$ca_loan_memberships_text	= NullPost('ca_loan_memberships_text');
	$ca_loan_deed_restrictions	= NullPost('ca_loan_deed_restrictions');
	$ca_loan_deed_restrictions_text = NullPost('ca_loan_deed_restrictions_text');
	$ca_loan_default_comments	= NullPost('ca_loan_default_comments');

} else {

	$action = '';
	$sql = "SELECT * FROM ca9 "
		 . "WHERE ca_id = " . $assn;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) $err = "Error retrieving association data:<br>" . mysqli_error($conn) . '<br>';
	else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		$saved = 'Y';
	}
}

if ($err == '') {
	$sql = "SELECT ca_name, cam_alias, ca_active, ca_clients_id, ca_type, ca_state, ca_fin_reporting, "
		. 	"ca_rental_required, "
		.	"cam_id, cam_code, cam_name, cam_auto_deliver_days, StateCondoMonths, StateHOAMonths "
		 . "FROM ca1 "
		 . "INNER JOIN ca2 ON ca1.ca_id = ca2.ca_id "
		 . "INNER JOIN ca6 ON ca1.ca_id = ca6.ca_id "
		 . "INNER JOIN cam ON ca1.ca_cam = cam_id "
		 . "INNER JOIN lu_states ON ca1.ca_state = lu_states.StateAbbr "
		 . "WHERE ca1.ca_id = " . $assn;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) $err = "Error retrieving association data:<br>" . mysqli_error($conn) . '<br>'
					. $sql;
	else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		
		$PA = $ca_state == "PA";

		if ($ca_type == "U") {
			$msg .= "You have not yet selected an association type on Association Settings 1."
				. " Please do so, then come back here to complete this page.\\n";
			$action = 'cancel';
		}
		if (!$ca_fin_reporting > '') {
			$ca_fin_reporting = "V";
			$msg .= "You have not yet selected a financial reporting method on Association Settings 6."
				. " Please do so, then come back here to complete this page.\\n";
			$action = 'cancel';
		}
		
		if ($ca_type == "C") $default_months = $StateCondoMonths;
		else $default_months = $StateHOAMonths;
		if ($default_months == "(n/a)") $default_months = "None";
		if ($default_months == "None") $default_foreclosure = "N";
		else $default_foreclosure = "Y";
		
		$camname 	= HTMLPrep($cam_alias);
		$assnname 	= HTMLPrep($ca_name);
		$assncode	= $ca_clients_id;
		$cam		= $cam_id;
	}
}

if ($err == '') {
	$sql = 'SELECT doc_id, doc_file FROM documents '
		.	'WHERE doc_ca = ' . $ca_id
		.	' AND doc_group = "X"'
		.	' AND doc_type = "Rosters"'
		.	' AND doc_name = "Live-Work Units"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = mysqli_error($conn);
		trigger_error("Error retrieving live-work document info:\n" 
		. "  Error: " . $err . "\n  SQL: " . $sql . "\n");
		$err = "Error retrieving live-work document info.";
	} else {
		if (mysqli_num_rows($qry) > 0) {
			$row = mysqli_fetch_row($qry);
			$livework_id = $row[0];
			$livework_file = "/clients/" . $cam_code . "/" . $ca_id . "/cadocs/" . ReadPrep($row[1]);
			$livework_path = $siteroot . $livework_file;
			if (!is_file($livework_path)) {
				$livework_file = '';
				$msg .= "\\nThe document with the list of live-work units is missing!";
			}
			clearstatcache();
		}
		mysqli_free_result($qry);
	}
}

// This to correct variance in data due allowed by previous versions.
if ($err == '' && $ca_loan_VA == 'Y' && GoodDate($ca_loan_VA_expire)) {
	$ca_loan_VA_expire = date('M d, Y', strtotime($ca_loan_VA_expire));
}

if (($action == 'save' || $action == 'reviewed') && $err == '') {
	
// validate data (All Validate() does is test for being blank.)
	$val .= Validate($ca_loan_FHA, "FHA approval", "select");
	if ($ca_loan_FHA == "Y" || $ca_loan_FHA == "R") {
		$val .= Validate($ca_loan_FHA_id, "FHA project ID", "enter");
		$val .= Validate($ca_loan_FHA_expire, "FHA expiration date", "enter");
/*
		The format should be X999999 999 or X999999 (without the 001, which is normal, at the end)
		The first character must be "P", "A", "D", or "S".
*/
		$good = true;
		$x = strlen($ca_loan_FHA_id);
		if ($x > 0) {
			if ($x != 7 && $x != 11) {
				$good = false;
			} else {
				$t = substr($ca_loan_FHA_id, 0, 1);
				if ($t != "P" && $t != "A" && $t != "D" && $t != "S") $good = false;
				for ($y=1; $y<$x; $y++) {
					$t = substr($ca_loan_FHA_id, $y, 1);
					if ($y == 7) {
						if ($t != ' ') {			
							$good = false;
							break;
						}
					} elseif (!is_numeric($t)) {
						$good = false;
						break;
					}
				} // end of for
			} // end of length test
			if (!$good) $val .= " - The FHA ID is not formatted correctly.\\n";
		} // end of > ''
		
		if (strlen($ca_loan_FHA_expire) > 0) {
			if ($ca_loan_FHA_expire == "(unknown)" || $ca_loan_FHA_expire == "(n/a)") {
				// it's OK
			} elseif ($ca_loan_FHA_expire == "Invalid" || !GoodDate(($ca_loan_FHA_expire))) {
				$val .= " - The FHA Expiration Date is invalid.\\n";
			}
		}
	} elseif ($ca_loan_FHA == 'N') {
		$val .= Validate($ca_loan_FHA_via_HUD, "FHA for HUD 9992", "select");
	}
	
	$val .= Validate($ca_loan_VA, "VA approval", "select");
	if ($ca_loan_VA == 'Y') {
		$val .= Validate($ca_loan_VA_id, "VA project ID", "enter");
		$val .= Validate($ca_loan_VA_expire, "VA expiration date", "enter");
		$tst = $ca_loan_VA_id;
		if (strlen($tst) > 0 && strlen($tst) != 6) {
			$val .= " - The VA ID is not formatted correctly.\\n";
		}
		if (strlen($ca_loan_VA_expire) > 0) {
			if ($ca_loan_VA_expire == "(unknown)") {
				// it's OK
			} elseif ($ca_loan_VA_expire == "Invalid" || !GoodDate(($ca_loan_VA_expire))) {
				$val .= " - The VA Expiration Date is invalid.\\n";
			}
		}
	}
		
	$val .= Validate($ca_loan_bankruptcy, "bankruptcy", "select");
	$val .= Validate($ca_loan_bankruptcy_text, "description of bankruptcy", "enter");
	$val .= Validate($ca_loan_foreclosure, "foreclosure", "select");
	$val .= Validate($ca_loan_foreclosure_months, "foreclosure months", "select");
	if (strlen($ca_loan_foreclosure_notes) == 0) $ca_loan_foreclosure_notes = "(n/a)";

	$val .= Validate($ca_loan_ineligible1, "timeshare", "select");
	$val .= Validate($ca_loan_ineligible2, "hotel/motel/condotel", "select");
	$val .= Validate($ca_loan_ineligible3, "common-interest apartment", "select");
	$val .= Validate($ca_loan_ineligible4, "continuting care community", "select");
	$val .= Validate($ca_loan_ineligible5, "multiple on single deed", "select");
	$val .= Validate($ca_loan_ineligible6, "manufactured housing", "select");
	$val .= Validate($ca_loan_ineligible7, "houseboat community", "select");
	$val .= Validate($ca_loan_ineligible8, "campground", "select");
	$val .= Validate($ca_loan_ineligible9, "live-work units", "select");
	if ($ca_loan_ineligible9 == "Y" && !$ca_loan_live_work_list > '') {
		$val .= " - Please enter the list of live-work units or upload a document.\\n";	
	}
	
	$val .= Validate($ca_loan_hotel_services, "hotel services", "select");
	$val .= Validate($ca_loan_restricted_occupancy, "restricted occupancy", "select");
	$val .= Validate($ca_loan_bus_ownership, "association business ownership", "select");
	$val .= Validate($ca_loan_bus_text, "description of association business ownership", "enter");
	$val .= Validate($ca_loan_common_leased, "leased common areas", "select");
	$val .= Validate($ca_loan_land_trust, "community land trust", "select");
	$val .= Validate($ca_loan_shared_equity, "shared equity from sale", "select");
	$val .= Validate($ca_loan_promotion, "promotion as an investment", "select");
	$val .= Validate($ca_loan_securities, "SEC registration", "select");
	$val .= Validate($ca_loan_promotion, "promotion as an investment", "select");
	$val .= Validate($ca_loan_nonconforming, "legal non-conforming condominium", "select");
	$val .= Validate($ca_loan_seller_excesses, "seller excesses", "select");
	$val .= Validate($ca_loan_memberships, "required memberships", "select");
	$val .= Validate($ca_loan_memberships_text, "description of required memberships", "enter");
	$val .= Validate($ca_loan_deed_restrictions, "deed resale restrictions", "select");
	$val .= Validate($ca_loan_deed_restrictions_text, "description of resale deed restrictions", "enter");

	if ($val > '') {
		$val = "You must correct the following before the changes can be saved:\\n" . $val
		     . "\\nPlease review these items and try again.  If a control is locked so that you can't "
			 . "change it, try changing its main category setting, then changing it back.";
		$action = '';
	}
}

if ($err == '' && ($action == 'save' || $action == 'reviewed' || $action == "editdoc")) {
	// post record.
	$tmpDate = date('Y-m-d H:i:s', time());
//	$conn = ConnectDB();
	
	if ($ca_type != "C") {
		$ca_loan_FHA = "A";
		$ca_loan_VA = "A";
	}
	
	if ($ca_loan_FHA != "Y") {
		if ($ca_loan_FHA == "R") {
			$ca_loan_FHA_expire = "(n/a)";
			$ca_loan_FHA_via_HUD = "Y";
		} else {
			$ca_loan_FHA_id = "(n/a)";
			$ca_loan_FHA_expire = "(n/a)";
			if ($ca_loan_FHA == "A") $ca_loan_FHA_via_HUD = "A";
		}
	}
	
	if ($ca_loan_VA == "N") {
		$ca_loan_VA_id = "(n/a)";
		$ca_loan_VA_expire = "(n/a)";
	} elseif ($ca_loan_VA == "U") {
		$ca_loan_VA_id = "(unknown)";
		$ca_loan_VA_expire = "(unknown)";
	}
	
	$sql = 'UPDATE `ca9` SET '
	  . "ca_last_update = '" 			. $tmpDate . "', "
	  . 'ca_loan_FHA = "' 				. $ca_loan_FHA . '", '
	  . 'ca_loan_FHA_id = "' 			. SavePrep($ca_loan_FHA_id) . '", '
	  . 'ca_loan_FHA_expire = "'		. SavePrep($ca_loan_FHA_expire) . '", '
	  . 'ca_loan_FHA_via_HUD = "'		. $ca_loan_FHA_via_HUD . '", '
	  . 'ca_loan_VA = "' 				. $ca_loan_VA . '", '
	  . 'ca_loan_VA_id = "' 			. SavePrep($ca_loan_VA_id) . '", '
	  . 'ca_loan_VA_expire = "' 		. SavePrep($ca_loan_VA_expire) . '", '
	  . 'ca_loan_bankruptcy	= "'		. $ca_loan_bankruptcy . '", '
	  . 'ca_loan_bankruptcy_text = "'	. SavePrep($ca_loan_bankruptcy_text, false) . '", '
	  . 'ca_loan_foreclosure = "'		. $ca_loan_foreclosure . '", '
	  . 'ca_loan_foreclosure_months = "'. $ca_loan_foreclosure_months . '", '
	  . 'ca_loan_foreclosure_notes = "' . SavePrep($ca_loan_foreclosure_notes, false) . '", '
	  . 'ca_loan_ineligible1 = "' 		. $ca_loan_ineligible1 . '", '
	  . 'ca_loan_ineligible2 = "' 		. $ca_loan_ineligible2 . '", '
	  . 'ca_loan_ineligible3 = "' 		. $ca_loan_ineligible3 . '", '
	  . 'ca_loan_ineligible4 = "' 		. $ca_loan_ineligible4 . '", '
	  . 'ca_loan_ineligible5 = "' 		. $ca_loan_ineligible5 . '", '
	  . 'ca_loan_ineligible6 = "' 		. $ca_loan_ineligible6 . '", '
	  . 'ca_loan_ineligible7 = "' 		. $ca_loan_ineligible7 . '", '
	  . 'ca_loan_ineligible8 = "' 		. $ca_loan_ineligible8 . '", '
	  . 'ca_loan_ineligible9 = "' 		. $ca_loan_ineligible9 . '", '
	  . 'ca_loan_live_work_list = "'	. SavePrep($ca_loan_live_work_list, false) . '", '
	  . 'ca_loan_restricted_occupancy = "' . $ca_loan_restricted_occupancy . '", '
	  . 'ca_loan_hotel_services = "' 	. $ca_loan_hotel_services . '", '
	  . 'ca_loan_bus_ownership = "' 	. $ca_loan_bus_ownership . '", '
	  . 'ca_loan_bus_text = "' 			. SavePrep($ca_loan_bus_text, false) . '", '
	  . 'ca_loan_common_leased = "' 	. $ca_loan_common_leased . '", '
	  . 'ca_loan_income_pct = "' 		. $ca_loan_income_pct . '", '
	  . 'ca_loan_land_trust = "' 		. $ca_loan_land_trust . '", '	
	  . 'ca_loan_shared_equity = "' 	. $ca_loan_shared_equity . '", '	
	  . 'ca_loan_securities = "' 		. $ca_loan_securities . '", '
	  . 'ca_loan_promotion = "' 		. $ca_loan_promotion . '", '
	  . 'ca_loan_nonconforming = "' 	. $ca_loan_nonconforming . '", '
	  . 'ca_loan_seller_excesses = "' 	. $ca_loan_seller_excesses . '", '
	  . 'ca_loan_memberships = "'		. $ca_loan_memberships . '", '
	  . 'ca_loan_memberships_text = "'	. SavePrep($ca_loan_memberships_text, false) . '", '
	  . 'ca_loan_deed_restrictions = "'	. $ca_loan_deed_restrictions . '", '
	  . 'ca_loan_deed_restrictions_text = "' . SavePrep($ca_loan_deed_restrictions_text, false) . '", '
	  . 'ca_loan_default_comments = "'	. SavePrep($ca_loan_default_comments, false) . '"';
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
		} elseif ($action == "newdoc" || $action == "editdoc") {
			// don't change action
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
if ($action == "newdoc") {
	PagePut("adiCA9.php");
	$lnk = "adiDocInfo.php?id=-1&newlist=liveworks";
	$action = "goto";
}

if ($action == "editdoc") {
	PagePut("adiCA9.php");
	$lnk = "adiDocInfo.php?id=" . $livework_id;
	$action = "goto";
}

if ($action == "cainfo") {
	$lnk = "adiAssnInfo.php";
	$action = "goto";
}

if ($action == "cancel") {
	$lnk = PageGet();
	$action = "goto";
}

if ($action == "previous") {
	$lnk = "adiCA8.php";
	$action = "goto";
}

if ($action == "next") {
	if ($PA) 	$lnk = "adiPAData.php";
	else		$lnk = "adiAssnInfo.php";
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

<title>Association Settings 9</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var edtr = "<?php echo $canEdit;?>";
var msg = "<?php echo $msg;?>";

// alert("OK?");

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

if (msg > '') alert(msg);
	
function Changed()
{
	document.getElementById('cmdSave').disabled = false;
	document.getElementById('cmdCancel').disabled = false;
	document.getElementById("cmdPrev").disabled = true;
	document.getElementById('cmdNext').disabled = true;
	document.getElementById('saved').value = 'N';
	ctlChanged = false;
	SetBackgroundColors();
}

function ChangedBankruptcy()
{
	var val = RadioGet(document.adiCA9["ca_loan_bankruptcy"]);
	var ctl = document.getElementById("ca_loan_bankruptcy_text");
	if (val == "N") {
		ctl.value = "(n/a)"
		ctl.disabled = true;
	} else {
		ctl.disabled = false;
		if (ctl.value == "(n/a)") ctl.value = '';
	}
	Changed();
}

function ChangedBusiness()
{
	var val = RadioGet(document.adiCA9["ca_loan_bus_ownership"]);
	var ctl = document.getElementById("ca_loan_bus_text");
	if (val == "N") {
		ctl.value = "(n/a)"
		ctl.disabled = true;
	} else {
		ctl.disabled = false;
		if (ctl.value == "(n/a)") ctl.value = '';
	}
	Changed();
}

function ChangedDeed()
{
	var val = RadioGet(document.adiCA9['ca_loan_deed_restrictions']);
	if (val == "Y") {
		document.getElementById('ca_loan_deed_restrictions_text').disabled = false;
		document.getElementById('ca_loan_deed_restrictions_text').value = "";
	} else {
		document.getElementById('ca_loan_deed_restrictions_text').value = "(n/a)";
		document.getElementById('ca_loan_deed_restrictions_text').disabled = true;
	}
	Changed();
}

function ChangedFHA(init)
{
	// control should only be visible if ca_type is C.
	if (init == undefined) init = false;
	
	var val = RadioGet(document.adiCA9["ca_loan_FHA"]);
	var HUD = RadioGet(document.adiCA9["ca_loan_FHA_via_HUD"])
	var ctl1 = document.getElementById("ca_loan_FHA_id");
	var ctl2 = document.getElementById("ca_loan_FHA_expire");

	if (val == "N") {
		if (init) {
			if (!(ctl1.value == "(n/a)")) initMsg = initMsg + "ca_loan_FHA_id (N)\n";
			if (!(ctl2.value == "(n/a)")) initMsg = initMsg + "ca_loan_FHA_expire (N)\n";
		}
		ctl1.value = "(n/a)"
		ctl2.value = "(n/a)"
		document.getElementById('FHA_ID').style.display="none";
		document.getElementById('FHA_Date').style.display="none";
		document.getElementById('FHA_HUD').style.display='';
		if (init) {
			if (!(HUD == "U")) initMsg = initMsg + "ca_loan_FHA_via_HUD (N)\n";
		} else {
			RadioSet(document.adiCA9['ca_loan_FHA_via_HUD'], "U");
		}
		
	} else if (val == "R") {
		if (init) {
			if (ctl1.value == "(n/a)") initMsg = initMsg + "ca_loan_FHA_id (R)\n";
			if (!(ctl2.value == "(n/a)")) initMsg = initMsg + "ca_loan_FHA_expire (R)\n";
		}
		document.getElementById('FHA_ID').style.display="";
		if (ctl1.value == "(n/a)") ctl1.value = '';
		ctl2.value = "(n/a)"
		document.getElementById('FHA_Date').style.display="none";
		if (init) {
			if (!(HUD == 'Y')) initMsg = initMsg + "ca_loan_FHA_via_HUD (R)\n";
		} else {
			RadioSet(document.adiCA9['ca_loan_FHA_via_HUD'], "Y");
		}
		document.getElementById('FHA_HUD').style.display='none';
		
	} else { // "Y"
		if (init) {
			if (ctl1.value == "(n/a)") initMsg = initMsg + "ca_loan_FHA_id (Y)\n";
			if (ctl2.value == "(n/a)") initMsg = initMsg + "ca_loan_FHA_expire (Y)\n";
		}
		document.getElementById('FHA_ID').style.display="";
		document.getElementById('FHA_Date').style.display="";
		if (ctl1.value == "(n/a)") ctl1.value = '';
		if (ctl2.value == "(n/a)") ctl2.value = '';
		if (init) {
			if (!(HUD == 'A')) initMsg = initMsg + "ca_loan_FHA_via_HUD (Y)\n";
		} else {
			RadioSet(document.adiCA9['ca_loan_FHA_via_HUD'], "A");
		}
		document.getElementById('FHA_HUD').style.display='none';
	} // end of FHA is Y
	if (!(init)) Changed();
}

function ChangedFHA_ID(init)
{
	
	if (init == undefined) init = false;
	
	var good = true;
	var ctl1 = document.getElementById("ca_loan_FHA_id");
	var tst = ctl1.value.toUpperCase();
	tst = trim(tst);
	ctl1.value = tst;
/*
		The format should be X999999 999 or X999999 (without the 001, which is normal, at the end)
		The first character must be "P", "A", "D", or "S".
*/
	if (tst > '') {
		tst = tst.replace("-"," ");
		ctl1.value = tst;
		if (tst.length == 7 || tst.length == 11) {
			// it's ok
		} else {
			good = false;
		}
		var c = tst.substr(0,1);
		if (c=='P' || c=='A' || c=='D' || c=='S') {
			// it's ok
		} else {
			good = false;
		}
		for (x=1; x<7; x++) {
			c = tst.substr(x,1);
			if (c < "0" || c > "9") {
				good = false;
				break;
			}
		}
		if (tst.length == 11) {
			if (!(tst.substr(7,1) == ' ')) {
				good = false;
			} else {
				for(x=8; x<11; x++) {
					c = tst.substr(x,1);
					if (c < "0" || c > "9") {
						good = false;
						break;
					}
				}
			}
		}
		if (good) {
			ctl1.backgroundColor = "white";
		} else {
			ctl1.backgroundColor = "yellow";
			alert("The FHA ID is not formatted correctly.\nIt should be formatted"
				+ ' "X999999" or "X999999 999"' + "\n"
				+ 'The first letter must be "P", "A", "D", or "S".');
			if (!(init)) ctl1.value = '';
		}
	} // end of > ''
	if (!(init)) Changed();
}

function ChangedFHA_Date()
{
	// allows for (unknown), (rejected), and (n/a)
	// only called when field on form is changed.
	
	var ctl = document.getElementById('ca_loan_FHA_expire');
	var val = ctl.value;
	if (val == '') return;
	var tst = val.toLowerCase();
	if (tst.indexOf("rejected") > -1) {
		ctl.value = "(rejected)";
		Changed();
		return;
	}
	
	if (tst.indexOf("n/a") > -1) return;
	
	if (tst.indexOf("ukn") > -1 || tst.indexOf("unk") > -1) {
		ctl.value = "(unknown)";
		Changed();
		return;
	}
	ChangedDate("ca_loan_FHA_expire", "FHA approval expiration");	
}

function ChangedFHA_HUD()
{
	var val = RadioGet(document.adiCA9["ca_loan_FHA_via_HUD"]);
	if (val == 'Y' || val == 'N') FHA_HUD_Message();
	Changed();
}

function FHA_HUD_Message()
{
	var specs = "width=550,height=400,top=150,left=250";
	var URL = "adiFHA_HUD_Dialog.html";
	var pop = window.open(URL, "mine", specs);
}

function ChangedDate(ctlname, calledby)
{
	// Is only called due to change on form.
	if (ctlname == undefined) {
		alert("ChangedDate: No control name.");
		return;
	}
	if (calledby == undefined) calledby = "(Not provided)";
	
	ctl = document.getElementById(ctlname);
	dte = ctl.value;
	
	if (dte > '') {
		dte = VerifyDate(dte);
		ctl.value = dte;
	}
	Changed();
	
	if (dte == "Invalid") alert("The date you entered for " + calledby + " is invalid.");
}

function ChangedForeclosure()
{
	var val = RadioGet(document.adiCA9["ca_loan_foreclosure"]);
	document.getElementById('D_Note').style.display = "none";
	
	if (val == "N") {
		SelectSet(document.adiCA9["ca_loan_foreclosure_months"],"None");
		document.getElementById('ca_loan_foreclosure_months').disabled = true;
		document.getElementById('ca_loan_foreclosure_notes').value = "(n/a)";
		document.getElementById('ca_loan_foreclosure_notes').disabled = true;
		
	} else {
		document.getElementById('ca_loan_foreclosure_months').disabled = false;
		document.getElementById('ca_loan_foreclosure_notes').disabled = false;
		document.getElementById('ca_loan_foreclosure_months').focus();
		if (val == "Y" && document.getElementById('ca_loan_foreclosure_months').value == "None") {
			document.getElementById('ca_loan_foreclosure_months').value = "(See statutes.)";
			ChangedForeclosureMonths();
			document.getElementById('ca_loan_foreclosure_months').focus();
		}
		if (val == "D") {
			document.getElementById('ca_loan_foreclosure_months').value = "(See note.)";
			document.getElementById('D_Note').style.display = "";
		}
	}
	Changed();
}

function ChangedForeclosureMonths()
{
	var val = document.getElementById('ca_loan_foreclosure_months').value;
	var notes = document.getElementById('ca_loan_foreclosure_notes').value;
	
	if (val == "None") {
		RadioSet(document.adiCA9['ca_loan_foreclosure'], "N");
		ChangedForeclosure();
		return;
	} 

	document.getElementById('ca_loan_foreclosure_notes').disabled = false;
	
	if (val == "(See statutes.)") {
		if (!(notes > '') || notes == "(n/a)") {
			document.getElementById('ca_loan_foreclosure_notes').value = "Refer to state statutes.";
		}
	} else if (val == "(See notes.)") {
		if (notes == "(n/a)") {
			document.getElementById('ca_loan_foreclosure_notes').value = "";
			document.getElementById('ca_loan_foreclosure_notes').focus();
		}
	} else if (!(notes > '') || notes == "(n/a)") {
		document.getElementById('ca_loan_foreclosure_notes').value = "(n/a)";
	} else {
		alert("Be sure that the lien notes are compatible with your selection.");
	}
	Changed();
}

function ChangedForeclosureNotes()
{
	var ctl = document.getElementById('ca_loan_foreclosure_notes');
	if (ctl.value.length == 0) ctl.value = "(n/a)";
	Changed();
}

function ChangedHotelServices(num)
{
	ctl = document.adiCA9["hotelservices"];
	if (ctl[num].value == "(None)") {
		if (ctl[num].checked == true) {
			DisableAll(ctl, "(None)", "Y");
		} else {
			EnableAll(ctl);
		}
		
	} else {
		// see if anything else is checked
		var noneChecked = 'Y';
		for(var i = 0; i < ctl.length; i++) {
			if (ctl[i].value == "(None)")
			    var ctlNone = ctl[i];
			else if (ctl[i].checked == true)
				noneChecked = 'N';
		}
		if (noneChecked == 'Y') {
			ctlNone.checked = true;
			DisableAll(ctl, "(None)", "Y");
		} else {
			ctlNone.checked = false; 
		}
	}

	ChecksValueSave(ctl, document.getElementById("ca_loan_hotel_services"));
	
	Changed();
}

function ChangedMemberships()
{
	var val = RadioGet(document.adiCA9['ca_loan_memberships']);
	if (val == "Y") {
		document.getElementById('ca_loan_memberships_text').disabled = false;
		document.getElementById('ca_loan_memberships_text').value = "";
	} else {
		document.getElementById('ca_loan_memberships_text').value = "(n/a)";
		document.getElementById('ca_loan_memberships_text').disabled = true;
	}
	Changed();
}

function ChangedMulti(which)
{
	if (which == undefined) return;
	if (which == 1) {
		var val = RadioGet(document.adiCA9['ca_loan_ineligible9']);
		ctl = document.getElementById('ca_loan_live_work_list');
	}
	if (val == "N") {
		ctl.value = "(n/a)";
		ctl.disabled = true;
	} else if (val == "U") {
		ctl.value = "(unknown)";
		ctl.disabled = true;
	} else {
		ctl.disabled = false;
		ctl.value = "";
		ctl.focus();
	}
	Changed();
}

function ChangedRestricted()
{
	SetHotelMsg();
	Changed();
}
	
function ChangedVA(init)
{
	if (init == undefined) init = false;
	
	// in case it's hidden
	if (document.getElementById('ca_loan_VA') == undefined) {
		return;
	}
	
	var val = RadioGet(document.adiCA9["ca_loan_VA"]);
	var ctl1 = document.getElementById("ca_loan_VA_id");
	var ctl2 = document.getElementById("ca_loan_VA_expire");
	
	if (val == "N" || val == "A") {
		if (init) {
			if (!(ctl1.value == "(n/a)")) initMsg = initMsg + "ca_loan_VA_id (N or A)\n";
			if (!(ctl2.value == "(n/a)")) initMsg = initMsg + "ca_loan_VA_expire (N or A)\n";
		}
		ctl1.value = "(n/a)";
		ctl2.value = "(n/a)";
		document.getElementById('VA_ID').style.display = "none";
		document.getElementById('VA_Date').style.display = "none";
		
	} else if (val == "U") {
		if (init) {
			if (!(ctl1.value == "(unknown)")) initMsg = initMsg + "ca_loan_VA_id (U)\n";
			if (!(ctl2.value == "(unknown)")) initMsg = initMsg + "ca_loan_VA_expire (U)\n";
		}
		ctl1.value = "(unknown)";
		ctl2.value = "(unknown)";
		document.getElementById('VA_ID').style.display = "none";
		document.getElementById('VA_Date').style.display = "none";
		
	} else {
		document.getElementById('VA_ID').style.display = "";
		document.getElementById('VA_Date').style.display = "";
		if (init) {
			if (!(ctl1.value > '')) initMsg = initMsg + "ca_loan_VA_id (Y)\n";
			if (!(ctl2.value > '')) initMsg = initMsg + "ca_loan_VA_expire (Y)\n";
		} else {
			ctl1.value = '';
			ctl2.value = '';
		}
	}
	if (!(init)) Changed();
}

function ChangedVA_Date()
{
	// allows for values of (unknown) or a valid date.
	// should only be called by page.
	if (init == undefined) init = false;
	
	var ctl = document.getElementById('ca_loan_VA_expire');
	var val = ctl.value;
	var tst = val.toLowerCase();
	
	if (tst.indexOf("n/a") > -1) return;
	
	if (tst == '') {
		// do nothing
	} else if (tst.indexOf("ukn") > -1 || tst.indexOf("unk") > -1) {
		ctl.value = "(unknown)";
	} else {
		ChangedDate("ca_loan_VA_expire", "VA approval expiration");
	}	
	Changed();
}

function ChangedVA_ID()
{
	var ctl = document.getElementById('ca_loan_VA_id');
	val = '' + ctl.value;  // in case it's all numbers.
	val = val.toUpperCase();
	
	var tst = val.toLowerCase();
	if (tst.indexOf("n/a") > -1) return;
	
	if (tst == '') {
		Changed();
		return;
	}
	
	if (tst.indexOf("ukn") > -1 || tst.indexOf("unk") > -1) {
		ctl.value = "(unknown)";
		Changed();
		return;
	}
	
	// ID may be all numeric with leading zeros OR one or two letters followed
	//	by a number with leading zeros. Add leading zeros to the number to fill
	//	to total of 6 characters.
	
	var pre = '';
	var num = '';
	var ary = val.split('');
	var nomore = false;
	var chr = '';
	var bad = false;
	
	for(x=0; x<ary.length; x++) {
		chr = ary[x];
		if (chr > "9") {
			// it's a letter
			if (nomore) {
				// letter after number
				bad = true;
				break;
			} else {
				pre = pre + chr;
			}
		} else {
			num = num + chr;
			nomore = true;
		}
	}
	
	if (!(bad)) {
		if ((pre.length + num.length) > 6) {
			bad = true;
		} else {
			var all = 6 - pre.length;
			for (x=num.length; x<all; x++) {
				num = "0" + num;
			}
			val = pre + num;
		}
	}
	
	if (bad) {
		alert("That ID is invalid.");
		ctl.value = '';
	} else {
		ctl.value = val;
	}
	Changed();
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
	var setup = "<?php if ($CASetup) echo 'Y'; else echo 'N';?>";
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

function LiveWorkUpload()
{
	RadioSet(document.adiCA9['ca_loan_ineligible9'], "Y");
	document.getElementById("ca_units_live_work_list").value = "(See included document.)";
	SubmitIt('newdoc');
}

function LiveWorkView()
{
	var rand = Math.floor((Math.random() * 1000) + 1);
	var url = "<?php echo $livework_file;?>" + "?r=" + rand;
	var opt = "location=0, status=0, toolbar=0, menubar=1, directories=0, width=750, height=900, resizable";
	window.open(url, "listdoc" + rand, opt);
}

function SetAllNo()
{
	var cam = "<?php echo $ca_cam;?>";
	var txt = "Are you sure?\n\n"
			+ "If you click OK, we will set all of the fields on this page to 'No' or the best "
			+ "appropriate value. All text boxes will be cleared of any messages and set to '(n/a)'.\n\n"
			+ "Click Cancel to abort.";
			
	if (confirm(txt)) {
		var str = '';
		var elem = document.getElementById('adiCA9').elements;
		for (var i = 0; i < elem.length; i++)
		{
			if (elem[i].id == "ca_loan_FHA_via_HUD") {
				OptionSet(elem, "U");
			} else if (elem[i].type == "radio") {
				OptionSet(elem, "N");
			} else if (elem[i].type == "textarea" || elem[i].type == "text") {
				elem[i].value = "(n/a)";
				elem[i].disabled = true;
			}
		} 	
		
		OptionSet(document.adiCA9['ca_loan_foreclosure'], "<?php echo $default_foreclosure;?>");
		document.getElementById('ca_loan_foreclosure_months').value = "<?php echo $default_months;?>";
		document.adiCA9['hotelservices'][0].checked = true;
		ChangedHotelServices(0);
		
		var fin = "<?php echo $ca_fin_reporting;?>";
		if (fin == "V") OptionSet(document.adiCA9['ca_loan_income_pct'], "N");
		else document.getElementById('ca_loan_income_pct').value = fin; 
		
		if (cam == "12") {
			OptionSet(document.adiCA9['ca_loan_foreclosure'], "D");
			document.getElementById('ca_loan_foreclosure_months').value = "(See statutes.)";
			document.getElementById('ca_loan_foreclosure_notes').value =
				"This is not a Yes or No answer.  See ORS 100.450 & ORS 100.465.";
		}
		
		ChangedForeclosure();
		
		alert("Be sure to read through all questions to verify this change.");
	}
}

function SetBackgroundColors()
{
	HighlightBlankControls(document.adiCA9);
	var val = RadioGet(document.adiCA9['ca_loan_FHA']);
	if (val == 'Y') {
		ctl = document.getElementById('ca_loan_FHA_expire');
		if (ctl.value == "Invalid" || ctl.value == '') ctl.style.backgroundColor = "yellow";
	}
	var val = RadioGet(document.adiCA9['ca_loan_VA']);
	if (val == 'Y') {
		ctl = document.getElementById('ca_loan_VA_expire');
		if (ctl.value == "Invalid" || ctl.value == '') ctl.style.backgroundColor = "yellow";
	}
	if (document.getElementById('ca_loan_default_comments').style.backgroundColor == "yellow") {
		document.getElementById('ca_loan_default_comments').style.backgroundColor = "lightblue";
	}
}	

function SetHotelMsg()
{
	var val1 = RadioGet(document.adiCA9['ca_loan_restricted_occupancy']);
	var val2 = "<?php echo $ca_rental_required;?>"; 
	var txt = '';
	if (val1 == 'Y') txt += "<br>&nbsp;&nbsp;- This association has restricted occupancy.";
	if (val2 == 'Y') txt += "<br>&nbsp;&nbsp;- This association requires making unit "
			+ "available for rental.";
		document.getElementById('hotelSpan').innerHTML = txt;
	if (txt > '') {
		RadioSet(document.adiCA9['ca_loan_ineligible2'], "Y");
		document.getElementById('ca_loan_ineligible2').disabled = true;
	} else {
		document.getElementById('ca_loan_ineligible2').disabled = false;
	}
}

function SetUnknown(fld)
{
	if (fld == undefined) return;
	if (document.getElementById(fld) == undefined) return;
	document.getElementById(fld).value = "(unknown)";
	Changed();
}
	 
function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiCA9);
	document.adiCA9.submit();
}

//-->
</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	th	{text-align:left; height:25px; vertical-align:bottom; padding-right:5px}
</style>

</head>
<body>
<div class="container">
<form name="adiCA9" id="adiCA9" action="adiCA9.php" method="post">

<?php 
	PageHeader("Association Settings 9");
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
<input type="hidden" name="ca_loan_hotel_services" id="ca_loan_hotel_services" 
	value="<?php echo $ca_loan_hotel_services;?>" />
<input type="hidden" name="ca_last_update" 	id="ca_last_update"	
	value="<?php echo $ca_last_update;?>" />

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
	            	<td class="largerblue" style="padding-top:5px">Selected Eligibility Information for FHA, FNMA, FHLMC &amp; VA</td>
                </tr>
           </table>
        </td>
                
      	<td class="noright" style="vertical-align: top">
	        
        	<table style="border-style: none; border-spacing: 0px; padding: 0px; float:right">
		<?php
            if ($CASetup) { ?>
            	<tr>
                	<td class="adiblue noright" style="height: 20px; vertical-align: top; text-align: center"><?php
                        if ($PA) {  ?>
	                        &larr;&nbsp;<a href="javascript:Cancelled('previous')">Prev</a>&nbsp;&nbsp;
                            <a href="javascript:Cancelled('next')">Next</a>&nbsp;&rarr;<?php
                        } else { ?>
	                        &larr;&nbsp;<a href="javascript:Cancelled('previous')">Prev</a>&nbsp;&nbsp;
                            <a href="javascript:Cancelled('cainfo')">Finished</a>&nbsp;&rarr;<?php
						} ?>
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
                </tr><?php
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

<table style="border-style:none; border-spacing:1px; padding:1px; margin-top:12px">
	<tr>
    	<td style="width: 10px; height: 1px"></td>
    	<td style="width: 10px; height: 1px"></td>
    	<td style="height: 1px"></td>
    	<td style="width: 50%; height: 1px"></td>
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
} else { ?>    
	<tr>
      	<td colspan="4" style="text-align: center; padding-bottom:5px">
			<a href="javascript: SetAllNo()">Default All Settings</a>
		</td>
    <tr><?php
} ?>

	<tr>
    	<td colspan="3" style="text-align: center; padding-bottom:10px">ResaleDocPro ID:&nbsp;<?php echo $ca_id;?></td>
    	<td style="text-align: center; padding-bottom:10px">Client ID:&nbsp;<?php echo $ca_clients_id;?></td>
    </tr>

    <tr id="ApprovalInfo">
        <td>&nbsp;</td>
        <td colspan="3">
        	<table style="width:100%">
        		<tr>	
        			<td style="width:40%">Is this association FHA approved?</td>
        			<td style="width:20%">
						<input type="radio" name="ca_loan_FHA" id="ca_loan_FHA" value="Y" 
						onclick="ChangedFHA()" <?php if ($ca_loan_FHA == "Y") echo "checked ";?>/>Yes  
						<input type="radio" name="ca_loan_FHA" id="ca_loan_FHA" value="N" 
						onclick="ChangedFHA()" <?php if ($ca_loan_FHA == "N") echo "checked ";?>/>No  
						<input type="radio" name="ca_loan_FHA" id="ca_loan_FHA" value="R" 
						onclick="ChangedFHA()" <?php if ($ca_loan_FHA == "R") echo "checked ";?>/>Rejected  
			        	<input type="radio" name="ca_loan_FHA" id="ca_loan_FHA" 
				        	value="A" style="display:none" 
				        	<?php if ($ca_loan_FHA == "A") echo ' checked';?> />
        			</td>
        			<td class="adiblue" style="font-size:80%">
						&nbsp;
		        		<!-- <a href="https://entp.hud.gov/idapp/html/condlook.cfm"
		        			target="_blank">FHA/HUD Lookup</a> -->
        			</td>
        		</tr>
			    <tr id="FHA_ID">
			        <td style="padding-left:10px; width: 50%;">FHA Project ID:</td>
			        <td style="padding-left:20px">
			        	<input type="text" name="ca_loan_FHA_id" id="ca_loan_FHA_id" size="10" 
			        	onchange="ChangedFHA_ID()" value="<?php echo $ca_loan_FHA_id;?>" />
			        </td>
		        	<td class="adiblue" style="font-size:80%">
		        		X999999[ 999] First letter A, D, P or S.
		        	</td>
			    </tr>
			    <tr id="FHA_Date">
			        <td style="padding-left:10px; width: 50%;">Expiration date:</td>
			        <td colspan="2" style="padding-left:20px">
			        	<input type="text" name="ca_loan_FHA_expire" id="ca_loan_FHA_expire" 
			        		size="10" onchange="ChangedFHA_Date()" 
			        		value="<?php echo $ca_loan_FHA_expire;?>" />
			        </td>
			    </tr>
			    <tr id="FHA_HUD">
			        <td style="padding-left:10px; width: 50%;">
			        	Does the Association allow FHA approval via HUD 9992?
			        </td>
			        <td>
			        	<input type="radio" name="ca_loan_FHA_via_HUD" id="ca_loan_FHA_via_HUD" 
				        	value="Y" onclick="ChangedFHA_HUD()" 
				        	<?php if ($ca_loan_FHA_via_HUD == "Y") echo ' checked';?> />Yes
			        	<input type="radio" name="ca_loan_FHA_via_HUD" id="ca_loan_FHA_via_HUD" 
				        	value="N" onclick="ChangedFHA_HUD()" 
				        	<?php if ($ca_loan_FHA_via_HUD == "N") echo ' checked';?> />No
			        	<input type="radio" name="ca_loan_FHA_via_HUD" id="ca_loan_FHA_via_HUD" 
				        	value="U" onclick="ChangedFHA_HUD()" 
				        	<?php if ($ca_loan_FHA_via_HUD == "U") echo ' checked';?> />Unknown
			        	<input type="radio" name="ca_loan_FHA_via_HUD" id="ca_loan_FHA_via_HUD" 
				        	value="A" style="display:none" onclick="ChangedFHA_HUD()" 
				        	<?php if ($ca_loan_FHA_via_HUD == "A") echo ' checked';?> />
			        </td>
		        	<td class="adiblue" style="font-size:80%">
		        		<a href="javascript:FHA_HUD_Message()">More Info</a>
		        	</td>
			    </tr>
    
			    <tr>
			        <td style="padding-top:10px; width: 50%;">Is this association VA approved?</td>
        			<td style="padding-top:10px">
			             <input type="radio" name="ca_loan_VA" id="ca_loan_VA" value="Y"
			             	onclick="ChangedVA()" 
			             	<?php if ($ca_loan_VA == "Y") echo "checked ";?>/>Yes  
			             <input type="radio" name="ca_loan_VA" id="ca_loan_VA" value="N"
			             	onclick="ChangedVA()" 
			             	<?php if ($ca_loan_VA == "N") echo "checked ";?>/>No  
			             <input type="radio" name="ca_loan_VA" id="ca_loan_VA" value="U"
			             	onclick="ChangedVA()" 
			             	<?php if ($ca_loan_VA == "U") echo "checked ";?>/>Unknown  
        				 <input type="radio" name="ca_loan_VA" id="ca_loan_VA" 
				        	value="A" style="display:none" 
				        	<?php if ($ca_loan_VA == "A") echo ' checked';?> />
</td>
		        	<td class="adiblue" style="font-size:80%; padding-top:10px">
		        		&nbsp;
		        	</td>
        		</tr>
			    <tr id="VA_ID">
			        <td style="padding-left:10px; width: 50%;">VA project ID:</td>
			        <td style="padding-left:20px">
			        	<input type="text" name="ca_loan_VA_id" id="ca_loan_VA_id" size="10" 
			        		onchange="ChangedVA_ID()" value="<?php echo $ca_loan_VA_id;?>" />
			        	<span style="padding-left:20px; font-size:80%"><?php if ($canEdit) { ?>
			        		<a href="javascript:SetUnknown('ca_loan_VA_id')">(unknown)</a><?php } ?>
			        	</span>
			        </td>
			        <td class="adiblue" style="font-size:80%">
			        		Max of 6 characters.
        			</td>
			    </tr>
			    <tr id="VA_Date">
			        <td style="padding-left:10px; width: 50%;">Expiration date:</td>
			        <td colspan="2" style="padding-left:20px">
			        	<input type="text" name="ca_loan_VA_expire" id="ca_loan_VA_expire" 
			        		size="10" onchange="ChangedVA_Date(false, 'Page')" 
			        		value="<?php echo $ca_loan_VA_expire;?>" />
			        	<span style="padding-left:20px; font-size:80%"><?php if ($canEdit) { ?>
			        		<a href="javascript:SetUnknown('ca_loan_VA_expire')">(unknown)</a><?php } ?>
			        	</span>
			        </td>
			    </tr>
    
			</table>
        </td>
    </tr>
    
    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="padding-top:15px">
        	Is this <b><i>project</i></b> in receivership / bankruptcy / deed-in-lieu of foreclosure / foreclosure?
        </td>
        <td rowspan="2" style="padding-top:15px">
             <input type="radio" name="ca_loan_bankruptcy" id="ca_loan_bankruptcy" value="Y" 
             onclick="ChangedBankruptcy()" <?php if ($ca_loan_bankruptcy == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_loan_bankruptcy" id="ca_loan_bankruptcy" value="N" 
             onclick="ChangedBankruptcy()" <?php if ($ca_loan_bankruptcy == "N") echo "checked ";?>/>No
             <br><?php TextAreaCreate("ca_loan_bankruptcy_text", $ca_loan_bankruptcy_text);?>
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td style="vertical-align: top">If so, explain here and include supporting documentation.<br>&nbsp;</td>
    </tr>

    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="padding-top:5px; padding-right:15px">
        	If a <b><i>home/unit</i></b> is taken over in foreclosure or deed-in-lieu, is the lender responsible by statute for any delinquent association dues?
        </td>
        <td style="padding-top:5px">
             <input type="radio" name="ca_loan_foreclosure" id="ca_loan_foreclosure" value="Y"<?php
             	if ($ca_loan_foreclosure == "Y") echo ' checked';?> 
             	onclick="ChangedForeclosure()" <?php if ($ca_loan_foreclosure == "Y") echo "checked ";?>/>
             Yes  
             <input type="radio" name="ca_loan_foreclosure" id="ca_loan_foreclosure" value="N"<?php
             	if ($ca_loan_foreclosure == "N") echo ' checked';?> 
             	onclick="ChangedForeclosure()" <?php if ($ca_loan_foreclosure == "N") echo "checked ";?>/>
             No
             <input type="radio" name="ca_loan_foreclosure" id="ca_loan_foreclosure" value="D"<?php
             	if ($ca_loan_foreclosure == "D") echo ' checked';?> 
             	onclick="ChangedForeclosure()" <?php if ($ca_loan_foreclosure == "D") echo "checked ";?>/>
             Don't Answer<span id="D_Note" class="adiblue" style="font-size:80%; padding-left:10px">
             (Notes will still appear on reports.)</span>
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>
        	If so, for how many months is the lender by statute responsible?
        </td>
        <td>
        	<select name="ca_loan_foreclosure_months" id="ca_loan_foreclosure_months" 
        		onchange="ChangedForeclosureMonths()"><?php
        		OptionsFromArray($aryLienMonths, $ca_loan_foreclosure_months);?>
        	</select>
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td style="padding-bottom:10px; vertical-align:top">
        	Foreclosure/Deed-In-Lieu notes to show on reports:
        </td>
        <td style="padding-top:5px; padding-bottom:10px">
        	<textarea name="ca_loan_foreclosure_notes" id="ca_loan_foreclosure_notes"
        		onchange="ChangedForeclosureNotes()" rows="3" cols="50"><?php echo $ca_loan_foreclosure_notes;?></textarea>
        </td>
    </tr>

    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="padding-top:5px">Is this project a timeshare or segmented ownership project?</td>
        <td style="padding-top:5px">
             <input type="radio" name="ca_loan_ineligible1" id="ca_loan_ineligible1" value="Y" onclick="Changed()" <?php if ($ca_loan_ineligible1 == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_loan_ineligible1" id="ca_loan_ineligible1" value="N" onclick="Changed()" <?php if ($ca_loan_ineligible1 == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Is this project a common-interest apartment or community apartment?</td>
        <td>
             <input type="radio" name="ca_loan_ineligible3" id="ca_loan_ineligible3" value="Y" onclick="Changed()" <?php if ($ca_loan_ineligible3 == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_loan_ineligible3" id="ca_loan_ineligible3" value="N" onclick="Changed()" <?php if ($ca_loan_ineligible3 == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Is this project a continuing care/assisted living community?</td>
        <td>
             <input type="radio" name="ca_loan_ineligible4" id="ca_loan_ineligible4" value="Y" onclick="Changed()" <?php if ($ca_loan_ineligible4 == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_loan_ineligible4" id="ca_loan_ineligible4" value="N" onclick="Changed()" <?php if ($ca_loan_ineligible4 == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Is this project a manufactured housing community?</td>
        <td>
             <input type="radio" name="ca_loan_ineligible6" id="ca_loan_ineligible6" value="Y" onclick="Changed()" <?php if ($ca_loan_ineligible6 == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_loan_ineligible6" id="ca_loan_ineligible6" value="N" onclick="Changed()" <?php if ($ca_loan_ineligible6 == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Is this project a houseboat community?</td>
        <td>
             <input type="radio" name="ca_loan_ineligible7" id="ca_loan_ineligible7" value="Y" onclick="Changed()" <?php if ($ca_loan_ineligible7 == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_loan_ineligible7" id="ca_loan_ineligible7" value="N" onclick="Changed()" <?php if ($ca_loan_ineligible7 == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Is this project a campground community?</td>
        <td>
             <input type="radio" name="ca_loan_ineligible8" id="ca_loan_ineligible8" value="Y" onclick="Changed()" <?php if ($ca_loan_ineligible8 == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_loan_ineligible8" id="ca_loan_ineligible8" value="N" onclick="Changed()" <?php if ($ca_loan_ineligible8 == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Is this project registered as a security with a state agency or the SEC?</td>
        <td>
             <input type="radio" name="ca_loan_securities" id="ca_loan_securities" value="Y" onclick="Changed()" <?php if ($ca_loan_securities == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_loan_securities" id="ca_loan_securities" value="N" onclick="Changed()" <?php if ($ca_loan_securities == "N") echo "checked ";?>/>No  
        </td>
    </tr>

    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="padding-top:10px">
        	Is this project a hotel/motel/condotel?
        	<span style="padding-left:20px; color:red; font-weight:bold; font-size:90%">
        		Check 'Yes' if <u>any</u> of the following apply:
        	</span>
        	<ul class="adiblue" style="margin-top:5px;margin-bottom:0px">
        		<li>The HOA is licensed as a hotel, motel, resort, or hospitality entity.</li>
        		<li>The HOA or project's legal documents restrict owners' ability to occupy the unit during any part of the year.</li>
        		<li>The HOA or project's legal documents require owners to make their units available for rental pooling (daily or otherwise).</li>
        		<li>The HOA or project's legal documents require unit owners to share profits from the rental of units with the HOA, management company, resort, or hotel rental company.</li>
        	</ul>
        </td>
        <td style="vertical-align:top;padding-top:10px">
             <input type="radio" name="ca_loan_ineligible2" id="ca_loan_ineligible2" value="Y" onclick="Changed()" <?php if ($ca_loan_ineligible2 == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_loan_ineligible2" id="ca_loan_ineligible2" value="N" onclick="Changed()" <?php if ($ca_loan_ineligible2 == "N") echo "checked ";?>/>No
             <br><span id="hotelSpan" style="color:red; font-weight:bold"></span>
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="padding-top:10px">
        	Check any hotel or hotel-like characteristics within the project, or check (None):
        </td>
        <td rowspan="2" style="padding-top:10px; padding-right:100px">
             <?php CheckboxTable("lu_hotel_services", $ca_loan_hotel_services,
             			 "HotelServices", 2, true); ?> 
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="font-size:80%; padding-top:5px; padding-left:10px; padding-right:20px; vertical-align:top">
        	<span class="adiblue">Note: 'Central TV System' does <u>not</u> refer to regular cable TV provided by the association. It refers to a system wherein the association controls the programming content and/or bills the resident for TV services. Likewise, 'Central Phone System' refers to phone service wherein the resident does not have his/her own phone number and/or the association charges the resident for local or long-distance calls.
        	</span>
        </td>
    </tr>
   <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="padding-top:10px">Does this project contain any live-work homes/units?</td>
        <td style="padding-top:10px">
             <input type="radio" name="ca_loan_ineligible9" id="ca_loan_ineligible9" value="Y" 
             	onclick="ChangedMulti(1)" <?php if ($ca_loan_ineligible9 == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_loan_ineligible9" id="ca_loan_ineligible9" value="N" 
             	onclick="ChangedMulti(1)" <?php if ($ca_loan_ineligible9 == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2" class="adiblue" style="font-size:80%; padding-top:0px; padding-left:10px; 
        	padding-right:20px; padding-bottom:5px; vertical-align:top">
        	To have live-work units, the project must be primarily residential in nature and be in compliance with all local zoning or development regulations for live-work projects.
        </td>
    </tr>
    <tr id="live-workRow">
    	<td colspan="2">&nbsp;</td>

    	<td style="vertical-align:top; line-height:50%">
    		If so, please list the unit numbers or upload a document with the list:<br><br>
    		<span class="adiblue" style="font-size:80%">
    			(To maintain owners' privacy, do not include owner names.)<br><br>
    		</span><br><?php
        		if ($livework_id > 0) { 
        			if ($livework_file > '') { ?>
        				<a href="javascript:LiveWorkView()">View Uploaded Document</a><?php
        			} else { ?>
        				<span style="color:red"><b>Document is missing!</b></span><?php
        			} ?>
        			<span style="padding-left:25px">
        				<a id="editlink" href="javascript: SubmitIt('editdoc')">Edit/Update Document</a>
        			</span><?php
        		} else { ?>	
					<a href="javascript: LiveWorkUpload()">Add List Document.</a><?php
				} ?>
    	</td>
    	<td style="vertical-align:top">
    		<textarea name="ca_loan_live_work_list" id="ca_loan_live_work_list" 
    			rows="3" cols="50" 
    			onchange="Changed()"><?php echo $ca_loan_live_work_list;?></textarea>
    	</td>
    </tr>

    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="padding-top:10px">Does the association own or operate any business located inside the project?</td>
        <td rowspan="2" style="padding-top:10px">
             <input type="radio" name="ca_loan_bus_ownership" id="ca_loan_bus_ownership" value="Y" 
             onclick="ChangedBusiness()" <?php if ($ca_loan_bus_ownership == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_loan_bus_ownership" id="ca_loan_bus_ownership" value="N" 
             onclick="ChangedBusiness()" <?php if ($ca_loan_bus_ownership == "N") echo "checked ";?>/>No
             <br><?php TextAreaCreate("ca_loan_bus_text", $ca_loan_bus_text);?>
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td style="vertical-align: top">If yes, describe.<br>&nbsp;</td>
    </tr>

    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Is the association subject to a Community Land Trust?</td>
        <td>
             <input type="radio" name="ca_loan_land_trust" id="ca_loan_land_trust" value="Y" onclick="Changed()" <?php if ($ca_loan_land_trust == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_loan_land_trust" id="ca_loan_land_trust" value="N" onclick="Changed()" <?php if ($ca_loan_land_trust == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="padding-bottom:15px">Is the sale of a unit subject to a Shared Equity Arrangement?</td>
        <td style="padding-bottom:15px">
             <input type="radio" name="ca_loan_shared_equity" id="ca_loan_shared_equity" value="Y" onclick="Changed()" <?php if ($ca_loan_shared_equity == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_loan_shared_equity" id="ca_loan_shared_equity" value="N" onclick="Changed()" <?php if ($ca_loan_shared_equity == "N") echo "checked ";?>/>No  
        </td>
    </tr>


    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Are there any restrictions on an owner's ability to occupy his/her unit, i.e. blackout days?</td>
        <td>
             <input type="radio" name="ca_loan_restricted_occupancy" id="ca_loan_restricted_occupancy" value="Y" onclick="ChangedRestricted()" <?php if ($ca_loan_restricted_occupancy == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_loan_restricted_occupancy" id="ca_loan_restricted_occupancy" value="N" onclick="ChangedRestricted()" <?php if ($ca_loan_restricted_occupancy == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Are any common areas or recreational facilities leased to <u>or</u> by the association?</td>
        <td>
             <input type="radio" name="ca_loan_common_leased" id="ca_loan_common_leased" value="Y" onclick="Changed()" <?php if ($ca_loan_common_leased == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_loan_common_leased" id="ca_loan_common_leased" value="N" onclick="Changed()" <?php if ($ca_loan_common_leased == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Is more than 20% of the association's income derived from sources other than homeowner assessments?</td>
        <td>
	<?php 
        if ($ca_fin_reporting == "V") { ?>
             <input type="radio" name="ca_loan_income_pct" id="ca_loan_income_pct" value="Y" 
             onclick="Changed()" <?php if ($ca_loan_income_pct == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_loan_income_pct" id="ca_loan_income_pct" value="N" 
             onclick="Changed()" <?php if ($ca_loan_income_pct == "N") echo "checked ";?>/>No
             <input type="radio" name="ca_loan_income_pct" id="ca_loan_income_pct" value="A" 
             	style="display:none" <?php if ($ca_loan_income_pct == "B") echo "checked ";?>/>  
             <input type="radio" name="ca_loan_income_pct" id="ca_loan_income_pct" value="A" 
             	style="display:none" <?php if ($ca_loan_income_pct == "F") echo "checked ";?>/><?php  
        } else {	?>
            <input type="hidden" name="ca_loan_income_pct" id="ca_loan_income_pct" 
            	value="<?php echo $ca_fin_reporting;?>" /><?php
            	if ($ca_fin_reporting == "F") echo '(See Financials.)'; 
            	elseif ($ca_fin_reporting == "B") echo "(See budget.)";
            	else echo $ca_fin_reporting;
 		}	?>
        </td>
    </tr>
    <tr>
        <td style="height: 24px"></td>
        <td colspan="2" style="height: 24px">Are purchases of the units promoted as an investment security or investment opportunity?</td>
        <td style="height: 24px">
             <input type="radio" name="ca_loan_promotion" id="ca_loan_promotion" value="Y" onclick="Changed()" <?php if ($ca_loan_promotion == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_loan_promotion" id="ca_loan_promotion" value="N" onclick="Changed()" <?php if ($ca_loan_promotion == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_loan_promotion" id="ca_loan_promotion" value="U" onclick="Changed()" <?php if ($ca_loan_promotion == "U") echo "checked ";?>/>(Unknown)  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Is the seller offering builder/developer contributions, sales concessions, association assessment or principal and interest payment abatements, or any contribution not disclosed on the HUD-1 Settlement Statement?</td>
        <td>
             <input type="radio" name="ca_loan_seller_excesses" id="ca_loan_seller_excesses" value="Y" onclick="Changed()" <?php if ($ca_loan_seller_excesses == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_loan_seller_excesses" id="ca_loan_seller_excesses" value="N" onclick="Changed()" <?php if ($ca_loan_seller_excesses == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_loan_seller_excesses" id="ca_loan_seller_excesses" value="U" onclick="Changed()" <?php if ($ca_loan_seller_excesses == "U") echo "checked ";?>/>(Unknown)
        </td>
    </tr>
    <tr>
        <td style="height: 24px"></td>
        <td colspan="2">Is this an attached, legal non-conforming condominium?</td>
        <td>
             <input type="radio" name="ca_loan_nonconforming" id="ca_loan_nonconforming" value="Y" onclick="Changed()" <?php if ($ca_loan_nonconforming == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_loan_nonconforming" id="ca_loan_nonconforming" value="N" onclick="Changed()" <?php if ($ca_loan_nonconforming == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Are there multiple homes/units on a single deed?</td>
        <td>
             <input type="radio" name="ca_loan_ineligible5" id="ca_loan_ineligible5" value="Y" onclick="Changed()" <?php if ($ca_loan_ineligible5 == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_loan_ineligible5" id="ca_loan_ineligible5" value="N" onclick="Changed()" <?php if ($ca_loan_ineligible5 == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Are there any mandatory fee-based memberships for use of project amenities or services?</td>
        <td>
             <input type="radio" name="ca_loan_memberships" id="ca_loan_memberships" value="Y" 
             	onclick="ChangedMemberships()" 
             	<?php if ($ca_loan_memberships == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_loan_memberships" id="ca_loan_memberships" value="N"
             	onclick="ChangedMemberships()" 
             	<?php if ($ca_loan_memberships == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td style="vertical-align:top">If so, please describe:</td>
        <td>
        	<textarea name="ca_loan_memberships_text" id="ca_loan_memberships_text"
        		rows="3" cols="50"
        		onchange="Changed()"><?php echo $ca_loan_memberships_text;?></textarea>
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="padding-top:5px">Are there any resale restrictions included in the deed?</td>
        <td>
             <input type="radio" name="ca_loan_deed_restrictions" id="ca_loan_deed_restrictions" 
	             value="Y" onclick="ChangedDeed()" 
	             <?php if ($ca_loan_deed_restrictions == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_loan_deed_restrictions" id="ca_loan_deed_restrictions" 
	             value="N" onclick="ChangedDeed()" 
	             <?php if ($ca_loan_deed_restrictions == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td style="vertical-align:top">If so, please describe:</td>
        <td>
        	<textarea name="ca_loan_deed_restrictions_text" id="ca_loan_deed_restrictions_text"
        		rows="3" cols="50"
        		onchange="Changed()"><?php echo $ca_loan_deed_restrictions_text;?></textarea>
        </td>
    </tr>
	<tr>
        <td>&nbsp;</td>
		<td colspan="3" style="padding-top:5px">
			Default comments for Automated Lender Form Cover Sheets:<br>
			<span class="adiblue" style="font-size:80%">
				You can edit the comments for each separate Automated Lender Form generated.
			</span>
		</td>
	</tr>
	<tr>
        <td>&nbsp;</td>
		<td colspan="3" style="padding-top:3px"> 
			<textarea name="ca_loan_default_comments" id="ca_loan_default_comments" rows="6" cols="90"
				onchange="Changed()"><?php echo $ca_loan_default_comments;?></textarea> 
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
<a id="btm"></a>
<p id="verified" style="margin-top:10px; font-weight:bold; font-size:105%; text-align:center">
      	<input type="checkbox" onclick="SubmitIt('reviewed')">&nbsp;
      	I have reviewed the settings on this page and they are correct.
</p>

<table style="width:99%; border-style:none; margin-top:25px; margin-bottom:10px">
	<tr>
		<td style="width:25%; text-align:center">
			<input type="button" name="cmdPrev" id="cmdPrev" value="&larr;&nbsp;Previous" 
				onclick="Cancelled('previous')" />
		</td>
		<td style="width:25%; text-align:center">
			<input type="button" name="cmdSave" id="cmdSave" value="Save" 
		    	onclick="SubmitIt('save')" />
		</td>
		<td style="width:25%; text-align:center">
			<input type="button" name="cmdCancel" id="cmdCancel" value="Cancel" 
		    	onclick="Cancelled('cancel')" />
		</td>
		<td style="width:25%; text-align:center">
<?php
	if ($PA) {  ?>
			<input type="button" name="cmdNext" id="cmdNext" value="Next&nbsp;&rarr;" 
				onclick="Cancelled('next')"/><?php
	} else { ?>
			<input type="button" name="cmdNext" id="cmdNext" value="Finished" 
				onclick="Cancelled('cancel')"/><?php
	} ?>
		</td>
	</tr>
</table>
<a id="lendmsg"></a>
<script type="text/javascript">

/* INITIALIZE CONTROLS
	If user is not allowed to edit, all controls are set "readOnly" but none of them
	are disabled.  This prevents having to watch changing values during the enabling/
	disabling process or setting values that should be changed based on other values.
*/

function Initialize(ctl, vlu)
{
	if (!(ctl.value == vlu)) {
		ctl.value = vlu;
		ctlChanged = true;
		initMsg = initMsg + ctl.name + "\n";
	}
}

// FHA/VA
var condo = <?php if ($ca_type == "C") echo 'true'; else echo 'false';?>;
if (condo) {
	ChangedFHA(true);
	ChangedVA(true);
} else {
	document.getElementById('ApprovalInfo').style.display = "none";
}

var allowEdits = "<?php echo $canEdit;?>";
ctlChanged = false;		// this is defined in adiInclude.js
var initMsg = '';

if (allowEdits == 'Y') {
	var val = RadioGet(document.adiCA9["ca_loan_bankruptcy"]);
	var ctl = document.getElementById("ca_loan_bankruptcy_text");
	if (val == "N") {
		Initialize(ctl, "(n/a)")
		ctl.disabled = true;
	} else {
		ctl.disabled = false;
		if (ctl.value == "(n/a)") {
			ctl.value = '';
			ctlChanged = true;
			initMsg = initMsg + "ca_loan_bankruptcy_text\n";			
		}
	}

	var val = RadioGet(document.adiCA9["ca_loan_foreclosure"]);
	if (val == "N") document.getElementById('ca_loan_foreclosure_months').disabled = true;

// Hotel Services
	SetHotelMsg();		
	ctl = document.adiCA9["hotelservices"];
	// see if anything other than None is checked
	var noneChecked = 'Y';
	for(var i = 0; i < ctl.length; i++) {
		if (ctl[i].value == "(None)")
		    var ctlNone = ctl[i];
		else if (ctl[i].checked == true)
			noneChecked = 'N';
	}
	if (noneChecked == 'Y') {
		ctlNone.checked = true;
		DisableAll(ctl, "(None)", "Y");
	} else {
		ctlNone.checked = false; 
	}

	var val = RadioGet(document.adiCA9["ca_loan_bus_ownership"]);
	var ctl = document.getElementById("ca_loan_bus_text");
	if (val == "N") {
		Initialize(ctl, "(n/a)")
		ctl.disabled = true;
	} else {
		ctl.disabled = false;
		if (ctl.value == "(n/a)") {
			ctl.value = '';
			initMsg = initMsg + "ca_loan_bus_ownership\n";			
			ctlChanged = true;
		}
	}

	var val1 = RadioGet(document.adiCA9['ca_loan_ineligible9']);
	var val2 = document.getElementById('ca_loan_live_work_list').value;
	var val3 = "<?php echo $livework_file;?>";
	if (val1 == "Y") {
		if (val2 == "(See included document.)" && val3 > '') {
			document.getElementById('ca_loan_live_work_list').disabled = true;
		}
			
	} else if (val1 == "N") {
		if (!(val2 == "(n/a)")) {
			document.getElementById('ca_loan_live_work_list').value = "(n/a)";
			initMsg = initMsg + "ca_loan_live_work_list\n";			
			ctlChanged = true;
		}
		document.getElementById('ca_loan_live_work_list').disabled = true;
	}	

	var val = RadioGet(document.adiCA9['ca_loan_memberships']);
	if (val == 'N') document.getElementById('ca_loan_memberships_text').disabled = true;
	
	var val = RadioGet(document.adiCA9['ca_loan_deed_restrictions']);
	if (val == 'N') document.getElementById('ca_loan_deed_restrictions_text').disabled = true;
	
	if (ctlChanged) {
		var firstpass = "<?php if (isset($_POST['action'])) echo 'N'; else echo 'Y';?>";
		if (firstpass == "Y") {
			alert ("We have set some defaults when loading this page.  Please review the page "
					+ "and save the changes before leaving.");
		}
		document.getElementById('saved').value = "N";
/*
For debugging:		
	alert(initMsg);
*/	
	}
	
	document.getElementById('cmdSave').disabled = true;
	document.getElementById('cmdCancel').disabled = true;
	if (document.getElementById('saved').value == "N") Changed();
	else SetBackgroundColors();

	// Set buttons
	var app = "<?php if ($Approving) echo 'Y'; else echo 'N';?>";
	if (app == "Y") {
		document.getElementById('cmdNext').style.display = 'none';
		document.getElementById('cmdPrev').style.display = 'none';
	}			
	
} else {
	// User can't edit.
	// Make all controls except buttons readOnly.
	ReadOnlyAllControls(document.adiCA9);
	// Hide Save & Cancel
	document.getElementById('cmdSave').style.display = "none";
	document.getElementById('cmdCancel').style.display = "none";
	// Hide verification line
	document.getElementById('verified').style.display = "none";
}

if (!(RadioGet(document.adiCA9['ca_loan_foreclosure']) == "D")) {
	document.getElementById('D_Note').style.display = "none";
}

var nextbtn = "<?php if ($PA) echo 'Y'; else echo 'N';?>";
if (nextbtn == "Y") document.getElementById('cmdNext').value = "Next ->";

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
