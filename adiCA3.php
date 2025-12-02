<?php
include_once("adiInclude.php");
SessionSet(false, "adiCA3");
SessionTest("CA3");

/*
	2022-11-21
		Test for no record returned to prevent undefined variables.
	2022-09-08
		Changed "no homes" message from "We could not retrieve the active homes count for this 
		  association. Please advise Tech Support." to "There are no active homes in ADI for this association."
	2022-07-27
		Corrected bad var name in JS function ChangedNonResidentialSqFt(cngtype).
	2021-12-27
		Corrected bad var name ($txt to $tst) at line 511.
	2021-06-23
		When max units owned was changed to 1, notes were not being updated to (n/a).
		Show only applicable links for uploaded document.
		Added option to remove uploaded document.
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2020-02-15
		Added link above multi-unit ownership section to allow indexing from 
		  Approve Order.
	2019-06-20
		"Unknown" checkbox for mult-owned could not be unchecked due to
		  = vs == in test. Fixed.
	2018-07-19
		Emphasized "other than the developer" for multi-owned.
	2018-07-18
		Changed ca_units_max_owned from INT to VARCHAR(8) to allow for
			entry of "(ukn)".
	2018-07-15
		New text for "non-profit" units and for "single-entity ownership", 
		  and "Exempt" homes, including links to Fannie Mae's Selling Guide.
		Cleaned up other text.
	2018-06-25
		Per Cliff, changed the format of the "special" Fannie Mae exempt
		  units text.
	2018-06-23
		Modified param newlist in link to adiDocInfo so that DocInfo can handle
		  multiple list types.
		Add new field ca_units_max_owned.  Validate for save.
		Hid 10% ownership fields. Data is still loaded from other fields or 
		  calculated, then saved. Calculation is based upon new Fannie Mae
		  criteria for 2-4, 5-20, and 20+ units.
	2018-06-12
		Added new field ca_units_max_owned.
		Allow for uploading of document versus just a reminder to do so.
	2018-04-21
		Corrected bug where active homes/units/lots was not showing.
	2017-10-27
		Made Payments pop-up shorter so it fits on screen.
	2017-10-23
		Moved "assessments" anchor further down so section would appear at top.
	2017-10-01
		Allowed for new item "U" "(Select)" for reg asmt interval. It is
		 now the default for a new record. It is removed from the list
		 if there is some other setting on page load.
	2017-08-21
		Removed all sid= in URLs.
	2017-08-02
		Added SessionSet(), verified/fixed all window.location.replace, removed
			any SessionLink due to using global $sid.
	2017-03-15
		Redid % non-res square footage calculation.
		Added logic to handle square footage of associations that don't have 
		  any, e.g. Landscape Maint, Boat Slips, Water/Sewer.
	2016-08-21
		Added link to set asmt other desc to '(none)'.
	2016-07-29
		Changed text for additional payments and added links to various pages.
	2016-04-04
		Display ca alias versus name.
	2016-05-12
		Added new fields ca_units_assn_owned, _res, and _non.
	2016-05-02
		Fixed bug in initialization where non-res units not being set properly.
		(Used wrong variable.)
	2016-04-18
		Added fields ca_units_multiple_owned and ca_units_multiple_owned_text.
		These are tied logically to ca_unit_10_percent and 10_percent_text.
		Both were placed into a special section with instructions.
		Added link to homes list.
		Added test for uploaded lists of more than 1 and more than 10%.
	2016-04-15
		Changed text and pop-ups for affordable housing and rent control.
	2016-02-21
		Added "don't reveal owner names" text, per Vivian.
	2016-02-18
		Added "person or" before "entity" for field ca_units_10_percent.
	2016-02-14
		Added fields ca_units_sq_ft_non, ca_units_sq_ft_total,  
			ca_units_floors_non, ca_units_off_site_mail.
	2015-09-10
		Updated mysql_ functions.
-	2015-08-03
		Needs review was being determined in wrong place.  Moved.
	2015-08-01
		Added old/no update message at top.
		Enhanced last update message at bottom.
	2015-07-31
		Automatically go to next page when reviewing.
	2015-07-20
		Added checkbox and logic for verification of info.
	2015-06-23
		Added session write close.
	2015-06-09
		Fixed bug where Prev/Next links were not showing on new association setup.
		Added link to go back to AssnInfo page when doing setup.
	2105-05-27
		Fixed bug: Save button not saving.
	2015-03-06 00:03:35
		Processed by HTML_to_CSS.
		
	Navigation is different for this group of pages.  Previous and Next refer to pages in the CAx group.  
	No PagePut is done.	Instead, PageGet is used to return the calling page.
	If CASetup is true, different navigation is shown.
	This page allows the user to branch to various "adiCA" pages.  When this happens, adiCA3 is 
	added to the page stack.  This allows the called page to return here.
	Logic below looks for this and removes it on return.
*/	
if (array_search("adiAssnInfo.php", $_SESSION['sn_pages']) !== false) $CASetup = true;
else $CASetup = false;

if (PageGet() == "adiCA3.php") PagePop();
$Approving = PageGet() == "adiApproveOrder.php";

$ut 		= $_SESSION['sn_user_type'];
$assn		= $_SESSION['sn_assn'];
$canEdit	= $_SESSION['sn_can_edit'];

if (isset($_SESSION['sn_assn_new'])) $newCA	= $_SESSION['sn_assn_new'];
else $newCA  = 'N';

$err = '';
$lnk = '';
$val = '';
$warn = '';
$msg = '';
$active_homes = 0;
$countserror = '';
$assnname	= '';
$assncode	= '';
$cam		= 0;
$camname	= '';
$gotopage	= '';
$listid		= 0;
$listlink	= '';
$list_morethan1 = '';
$list_10percent = '';	// no longer used but needed to prevent PHP errors.

$conn = ConnectDB();
$badary = array();
$action = NullPost('action');
$saved  = NullPost('saved', 'Y');

if ($action != 'reload' && isset($_POST['ca_id'])) {	// Load fields from form.
	$ca_id 						= $_POST['ca_id'];
	$ca_last_update 			= $_POST['ca_last_update'];
	$ca_clients_id				= $_POST['ca_clients_id'];
	$ca_specific_uses			= $_POST['ca_specific_uses'];
	
	$ca_units_planned_res 		= NumberFromText(NullPost('ca_units_planned_res'), "Y");
	$ca_units_planned_non 		= NumberFromText(NullPost('ca_units_planned_non'), "Y");
	$ca_units_planned 			= NumberFromText(NullPost('ca_units_planned'), "Y");
	$ca_units_conveyed_res 		= NumberFromText(NullPost('ca_units_conveyed_res'), "Y");
	$ca_units_conveyed_non 		= NumberFromText(NullPost('ca_units_conveyed_non'), "Y");
	$ca_units_conveyed 			= NumberFromText(NullPost('ca_units_conveyed'), "Y");
	$ca_units_declarant_res 	= NumberFromText(NullPost('ca_units_declarant_res'), "Y");
	$ca_units_declarant_non 	= NumberFromText(NullPost('ca_units_declarant_non'), "Y");
	$ca_units_declarant 		= NumberFromText(NullPost('ca_units_declarant'), "Y");
	$ca_units_completed_res 	= NumberFromText(NullPost('ca_units_completed_res'), "Y");
	$ca_units_completed_non 	= NumberFromText(NullPost('ca_units_completed_non'), "Y");
	$ca_units_completed 		= NumberFromText(NullPost('ca_units_completed'), "Y");
	$ca_units_owner_res 		= NumberFromText(NullPost('ca_units_owner_res'), "Y");
	$ca_units_owner_non 		= NumberFromText(NullPost('ca_units_owner_non'), "Y");
	$ca_units_owner 			= NumberFromText(NullPost('ca_units_owner'), "Y");
	$ca_units_investor_res 		= NumberFromText(NullPost('ca_units_investor_res'), "Y");
	$ca_units_investor_non 		= NumberFromText(NullPost('ca_units_investor_non'), "Y");
	$ca_units_investor 			= NumberFromText(NullPost('ca_units_investor'), "Y");
	$ca_units_assn_owned_res 	= NumberFromText(NullPost('ca_units_assn_owned_res'), "Y");
	$ca_units_assn_owned_non 	= NumberFromText(NullPost('ca_units_assn_owned_non'), "Y");
	$ca_units_assn_owned 		= NumberFromText(NullPost('ca_units_assn_owned'), "Y");
	$ca_units_reo_res 			= NumberFromText(NullPost('ca_units_reo_res'), "Y");
	$ca_units_reo_non 			= NumberFromText(NullPost('ca_units_reo_non'), "Y");
	$ca_units_reo 				= NumberFromText(NullPost('ca_units_reo'), "Y");
	$ca_units_nonprofit_res 	= NumberFromText(NullPost('ca_units_nonprofit_res'), "Y");
	$ca_units_nonprofit_non 	= NumberFromText(NullPost('ca_units_nonprofit_non'), "Y");
	$ca_units_nonprofit 		= NumberFromText(NullPost('ca_units_nonprofit'), "Y");
	$ca_units_declarant_rented_res = NumberFromText(NullPost('ca_units_declarant_rented_res'), "Y");
	$ca_units_declarant_rented_non = NumberFromText(NullPost('ca_units_declarant_rented_non'), "Y");
	$ca_units_declarant_rented 	= NumberFromText(NullPost('ca_units_declarant_rented'), "Y");
//	$ca_units_vacant_res 		= NumberFromText(NullPost('ca_units_vacant_res'), "Y");
//	$ca_units_vacant_non 		= NumberFromText(NullPost('ca_units_vacant_non'), "Y");
	$ca_units_off_site_mail 	= NumberFromText(NullPost('ca_units_off_site_mail'), "Y");
	$ca_units_vacant 			= NumberFromText(NullPost('ca_units_vacant'), "Y");
	$ca_units_owner_rented_res 	= NumberFromText(NullPost('ca_units_owner_rented_res'), "Y");
	$ca_units_owner_rented_non 	= NumberFromText(NullPost('ca_units_owner_rented_non'), "Y");
	$ca_units_owner_rented 		= NumberFromText(NullPost('ca_units_owner_rented'), "Y");
	$ca_units_primary 			= NumberFromText(NullPost('ca_units_primary'), "Y");
	$ca_units_secondary			= NumberFromText(NullPost('ca_units_secondary'), "Y");
	$ca_units_affordable 		= NumberFromText(NullPost('ca_units_affordable'), "Y");
	$ca_units_stabilized 		= NumberFromText(NullPost('ca_units_stabilized'), "Y");
	$ca_units_floors_non		= NullPost('ca_units_floors_non');
	
	$ca_units_sq_ft_total 		= NumberFromText(NullPost('ca_units_sq_ft_total'), "Y");
	$ca_units_sq_ft_non 		= NumberFromText(NullPost('ca_units_sq_ft_non'), "Y");
	$ca_units_pct_non_residential = NumberFromText(NullPost('ca_units_pct_non_residential'), "Y");
	
	$ca_units_owner_occupancy 	= NumberFromText(NullPost('ca_units_owner_occupancy'), "Y");
	$ca_units_multiple_owned	= NullPost('ca_units_multiple_owned');
	$ca_units_multiple_owned_text = NullPost('ca_units_multiple_owned_text');
	$ca_units_max_owned			= NullPost('ca_units_max_owned');  // don't convert to number - blank is needed
	$ca_units_10_percent 		= NullPost('ca_units_10_percent');
	$ca_units_10_percent_text 	= NullPost('ca_units_10_percent_text');
	$ca_asmt_how 				= NullPost('ca_asmt_how');
	$ca_asmt_reg_int 			= NullPost('ca_asmt_reg_int');
	$ca_asmt_reg_low 			= NumberFromText(NullPost('ca_asmt_reg_low'), "Y");
	$ca_asmt_reg_high 			= NumberFromText(NullPost('ca_asmt_reg_high'), "Y");
	$ca_asmt_declarant			= NullPost('ca_asmt_declarant');
	$ca_asmt_declarant_reserves = NullPost('ca_asmt_declarant_reserves', "");
	$ca_asmt_other_desc 		= $_POST['ca_asmt_other_desc'];
	$ca_late_type 				= NullPost('ca_late_type');
	$ca_late_percent 			= NumberFromText(NullPost('ca_late_percent'), "Y");
	$ca_late_fixed 				= NumberFromText(NullPost('ca_late_fixed'), "Y");
	$ca_late_days 				= NumberFromText(NullPost('ca_late_days'), "Y");
	$ca_late_min 				= NumberFromText(NullPost('ca_late_min'), "Y");
	$ca_late_max 				= NumberFromText(NullPost('ca_late_max'), "Y");
	$ca_late_interest 			= NullPost('ca_late_interest');
	$ca_late_notes				= $_POST['ca_late_notes'];
	
	$gotopage					= NullPost('gotopage');

} else {
	$action = '';
	$sql = "SELECT ca3.*, ca_specific_uses "
		 . "FROM ca3 "
		 . "LEFT JOIN ca1 ON ca3.ca_id = ca1.ca_id "
		 . "WHERE ca3.ca_id = " . $assn;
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
		if (!strlen($ca_specific_uses) > 0) $ca_specific_uses = "";
	}
}

if ($err == '') {
	$sql = "SELECT ca_name, ca_clients_id, ca_active, ca_type, ca_relationship, ca_state, "
		.	"ca_non_residential_uses, cam_id, cam_code, cam_name, cam_alias, cam_auto_deliver_days "
		 . "FROM ca1 "
		 . "LEFT JOIN cam ON ca_cam = cam_id "
		 . "WHERE ca_id = " . $assn;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Error retrieving CAM & CA1 data.";
		trigger_error("Failed to retreive supplemental data:\r\n  Err: " . mysqli_error($conn) 
			. "\r\n  SQL: " . $sql . "\r\n");
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No supplemental data returned for ID " . $assn . ".";
		trigger_error("No supplemental returned for ID " . $assn);
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
		$assncode	= $ca_clients_id;
		$cam		= $cam_id;
	}
}

if ($err == '') {
	$sql = "SELECT * FROM view_ca_homes_count_check "
		.	"WHERE counts_ca = " . $assn;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed query for active homes:<br>" . mysqli_error($conn)
			.	"<br>SQL: " . $sql;
	} else {
		$recs = mysqli_num_rows($qry);
		if ($recs > 0) {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
			if (strlen($active_homes) == 0) {
				trigger_error("Active homes from view_ca_homes_count_check was blank for CA " . $assn);
				$active_homes = 0;
			}
			$countserror = '';
			foreach($row as $f => $v) {
				if (substr($f, 0, 6) != "counts" && $f != "active_homes") {
					if ($v > '') {
						$countserror .= ", " . $f;
					}
				}
			}
			if ($countserror > '') {
				$countserror = substr($countserror, 2);
				$countserror = "The following totals are off and need attention:<br>"
					. $countserror . '<br>';
			}
		} else {
			$active_homes = 0;
			$countserror = "There are no active homes in ResaleDocPro for this association.";
		}
		mysqli_free_result($qry);
	}
}
		
if ($err == '' && ($action == 'lowest' || $action == 'highest')) {
	if ($action == 'lowest') $sql = "SELECT MIN(";
	else $sql = "SELECT MAX(";
	$sql .= 'home_asmt_pmt) '
		.	'FROM homes '
		.	'WHERE home_ca = ' . $ca_id
		.	' AND home_asmt_pmt IS NOT NULL'
		.	' AND home_asmt_pmt > 0';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when retrieving " . $action . " payment amount:<br>" . mysqli_error($conn)
			.	'<br>SQL was: ' . $sql;
	} elseif (mysqli_num_rows($qry) == 0) {
		$msg = "No payment amount record returned.  Can't update. \\n";
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_row($qry);
		if (!$row[0] > '') {
			$msg = "No payment amounts have been entered for a home.  You must update the value manually. \\n";
		}
		if ($action == 'lowest') $ca_asmt_reg_low = floatval($row[0]);
		else $ca_asmt_reg_high = floatval($row[0]);
		mysqli_free_result($qry);
	}
}

// See if there is a multi-owner list document.
if ($err == '') {
	$sql = 'SELECT doc_id, doc_file FROM documents '
		.	'WHERE doc_ca = ' . $ca_id
		.	' AND doc_name = "Multiple Unit Owners"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		//ignore
	} else {
		if (mysqli_num_rows($qry) > 0) {
			$row = mysqli_fetch_row($qry);
			$listid = $row[0];
			$list_morethan1 = $row[1];
			$listlink = "/clients/" . $cam_code . "/" . $ca_id . "/cadocs/" . $row[1];
		}
		mysqli_free_result($qry);
	}
}
if ($err == '' && $list_morethan1 > '') {
	$listthere = is_file($siteroot . $listlink);
	clearstatcache();
} else {
	$listthere = false;
}

if ($err == '' && ($action == "dropdoc" || $action == "dropdoc2")) {
	if ($listthere) {
		if (!unlink($siteroot . $listlink)) {
			$msg .= "\\nCould not remove the multiple-unit owners document.";
			$action = ''; // this prevents the dropdoc2 logic, below, from firing.
		} else {
			$listthere = false;
			$list_morethan1 = '';
			$listlink = '';
			$ca_units_multiple_owned_text = '';
		}
		clearstatcache();
	}
	if (!$listthere && $listid > 0) {
		$sql = 'DELETE FROM documents WHERE doc_id = ' . $listid;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Query to remove multiple owners document record failed:\r\n  Err: "
				. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
			$msg .= "\\nCould not remove the multiple owners document record.";
		} else {
			$listid = 0;
			$msg .= "\\nThe document with the list of multiple-unit owners was deleted.";
		}
	}
	if ($action == 'dropdoc2') {
		$ca_units_max_owned = "(ukn)";
		$ca_units_multiple_owned_text = "(No information available.)";
	} elseif (strlen($ca_units_max_owned) == 0) {
		$ca_units_max_owned = 1;
	}
	$action = '';	
}

// set nosqft
$nosqft = false;
if ($err == '' && $ca_specific_uses == "N") {
	$txt = $ca_non_residential_uses;
	if ($txt == "Boat Slips/Docs" || $txt == "Landscape Maintenance" || $txt == "Water / Sewer") {
		$nosqft = true;
	}
}

// trap bad fields for highlighting.

/*		
if ($ca_units_10_percent == "Y" && !$ca_units_10_percent_text > "") {
	$badary[] = "ca_units_10_percent_text";
}
*/

if ($ca_asmt_reg_low <= 0 || $ca_asmt_reg_high < 0
|| $ca_asmt_reg_low > $ca_asmt_reg_high) {	
	$badary[] = "ca_asmt_reg_low";
	$badary[] = "ca_asmt_reg_high";
}	
if ($ca_late_type > "" && $ca_late_type != "N" && $ca_late_type != "C") {
	if ($ca_late_days > '' && $ca_late_days <= 0) $badary[] = "ca_late_days";
	if (($ca_late_type == "P" || $ca_late_type == "B" || $ca_late_type == "G") &&
			($ca_late_percent > '' && $ca_late_percent <= 0)) 	
		$badary[] = "ca_late_percent";
	if (($ca_late_type == "F" || $ca_late_type == "B" || $ca_late_type == "G") &&
			($ca_late_fixed > '' && $ca_late_fixed <= 0))
		$badary[] = "ca_late_fixed";
	if ($ca_late_min > '' && $ca_late_min <= 0) $badary[] = "ca_late_min";
	if ($ca_late_max > '' && $ca_late_max < $ca_late_min)  $badary[] = "ca_late_max";
}

//echo 'Before val:' . $ca_units_investor_res . ", action=" . $action . ', err= ' . $err;

if (($action == 'save' || $action == 'SAyes' || $action == 'reviewed' || $action == 'settings') && $err == '') {
// validate data

	// commercial square footage
	if ($ca_specific_uses == "M") {
		if (!$ca_units_sq_ft_total > 0 || !$ca_units_sq_ft_non > 0) {
			$val .= " - The total and non-residential square footage must be greater than zero.\\n";
		}
	}
	if (!$nosqft && $ca_specific_uses == "N") {
		if (!$ca_units_sq_ft_total > 0) {
			$val .= " - The total square footage must be greater than zero.\\n";
		}
	}
		 	
	// All blank unit counts are forced to zero on the first post.
	
	// Multiple Unit ownership
	if (($ca_units_max_owned == "0" && $ca_units_conveyed == 0)
	|| $ca_units_max_owned == "(ukn)") {
		// it's OK
	} else {
		if (!is_numeric($ca_units_max_owned) || !$ca_units_max_owned > 0) {
			$val .= " - Please enter the maximum number of units owned by a single entity.\\n";
		} elseif ($ca_units_max_owned > 1 && !$ca_units_multiple_owned_text	> '') {
			$val .= " - Please provide details of any entities owning more than one home/unit.\\n";
		}
	}
	
	// Assessments
	if (!$ca_asmt_reg_low > "" || !$ca_asmt_reg_high > "" 
	|| $ca_asmt_reg_low <= 0 || $ca_asmt_reg_high < 0) {
			$val .= " - Low & high assessments must be zero or greater.\\n";
	} elseif ($ca_asmt_reg_low > $ca_asmt_reg_high) {	
			$val .= " - Lowest assessment cannot be more than highest assessment.\\n";
	}	
	if (!$ca_asmt_how > "") {
		$val .= " - Please select how assessments are calculated.\\n";
	}
	if (!$ca_asmt_reg_int > "") {
		$val .= " - Please select the normal payment interval for the regular assessments.\\n";
	}
	
	if ($ca_units_declarant > 0) {
		if (!$ca_asmt_declarant > '') 
			$val .= " - Make a selection for developer paying assessments.\\n";
		if (!$ca_asmt_declarant_reserves > '') 
			$val .= " - Make a selection for developer paying reserves.\\n";
	}
	
	// Late Fees
	if ($ca_late_type > "" && $ca_late_percent > "" && $ca_late_fixed > "" && $ca_late_days > "" &&
		$ca_late_min > "" && $ca_late_max > "" && $ca_late_interest > "") {
		if ($ca_late_type != "N" && $ca_late_type != "C") {
			if ($ca_late_days <= 0) $val .= " - You must provide the late days.\\n"; 
			
			elseif (($ca_late_type == "P" || $ca_late_type == "B" || $ca_late_type == "G") &&
					$ca_late_percent <= 0) 	$val .= " - Late charge percentage must be greater than zero.\\n";
					
			elseif (($ca_late_type == "F" || $ca_late_type == "B" || $ca_late_type == "G") &&
					$ca_late_fixed <= 0)	$val .= " - Late charge amount must be greater than zero.\\n";
		}
	} else $val .= " - Part of the late charge information is missing.\\n";

	// Interest on unpaid balances.
	if (strlen($ca_late_interest) == 0) {
		$val .= " - Please describe any interest charged on unpaid balances.\\n";
	}
	
	if ($val > '') {
		$val = "You must correct the following errors before the changes can be saved:\\n\\n" . $val
		     . "\\nPlease review those sections and try again.";
		$action = '';
	}
}

if ($err == '' && ($action == "save" || $action == 'reviewed' || $action == "SAyes" 
		|| $action == 'settings' || $action == 'newdoc' || $action == "editdoc")) {
	
	if ($ca_units_max_owned == '(ukn)') {
		$ca_units_multiple_owned = "U";
		$ca_units_10_percent = "U";
		$ca_units_multiple_owned_text = "(unknown)";
		
	} elseif (!is_numeric($ca_units_max_owned)) {
		$ca_units_multiple_owned = "U";
		$ca_units_10_percent = "U";
			
	} else {
		$tst = intval($ca_units_max_owned);
		if ($tst < 2 || $ca_units_conveyed == 0) {
			$ca_units_multiple_owned = "N";
			$ca_units_10_percent = "N";
			$ca_units_multiple_owned_text = "(n/a)";
		} else {
			$ca_units_multiple_owned = 'Y';
			$flag = 'N';
			if ($ca_units_conveyed < 4 && $tst > 1) 		$flag = 'Y';
			elseif ($ca_units_conveyed < 21 && $tst > 2) 	$flag = 'Y';
			elseif ($tst / $ca_units_conveyed > .2) 		$flag = 'Y';
			$ca_units_10_percent = $flag;
		}
	}
	if ($listthere) $ca_units_multiple_owned_text = "(See included document.)";
	$ca_units_10_percent_text = $ca_units_multiple_owned_text;
	
	$tmpDate = date('Y-m-d H:i:s', time());
	$sql = 'UPDATE `ca3` SET '
	  . "ca_last_update = '" 			. $tmpDate . "', "
	  . 'ca_units_planned_res = "' 		. SavePrep($ca_units_planned_res) . '", '
	  . 'ca_units_planned_non = "' 		. SavePrep($ca_units_planned_non) . '", '
	  . 'ca_units_planned = "' 			. SavePrep($ca_units_planned) . '", '
	  . 'ca_units_conveyed_res = "' 	. SavePrep($ca_units_conveyed_res) . '", '
	  . 'ca_units_conveyed_non = "' 	. SavePrep($ca_units_conveyed_non) . '", '
	  . 'ca_units_conveyed = "' 		. SavePrep($ca_units_conveyed) . '", '
	  . 'ca_units_declarant_res = "' 	. SavePrep($ca_units_declarant_res) . '", '
	  . 'ca_units_declarant_non = "' 	. SavePrep($ca_units_declarant_non) . '", '
	  . 'ca_units_declarant = "' 		. SavePrep($ca_units_declarant) . '", '
	  . 'ca_units_completed_res = "' 	. SavePrep($ca_units_completed_res) . '", '
	  . 'ca_units_completed_non = "' 	. SavePrep($ca_units_completed_non) . '", '
	  . 'ca_units_completed = "' 		. SavePrep($ca_units_completed) . '", '
	  . 'ca_units_owner_res = "' 		. SavePrep($ca_units_owner_res) . '", '
	  . 'ca_units_owner_non = "' 		. SavePrep($ca_units_owner_non) . '", '
	  . 'ca_units_owner = "' 			. SavePrep($ca_units_owner) . '", '
	  . 'ca_units_investor_res = "' 	. SavePrep($ca_units_investor_res) . '", '
	  . 'ca_units_investor_non = "' 	. SavePrep($ca_units_investor_non) . '", '
	  . 'ca_units_investor = "' 		. SavePrep($ca_units_investor) . '", '
	  . 'ca_units_assn_owned_res = "' 	. SavePrep($ca_units_assn_owned_res) . '", '
	  . 'ca_units_assn_owned_non = "' 	. SavePrep($ca_units_assn_owned_non) . '", '
	  . 'ca_units_assn_owned = "' 		. SavePrep($ca_units_assn_owned) . '", '
	  . 'ca_units_reo_res = "' 			. SavePrep($ca_units_reo_res) . '", '
	  . 'ca_units_reo_non = "' 			. SavePrep($ca_units_reo_non) . '", '
	  . 'ca_units_reo = "' 				. SavePrep($ca_units_reo) . '", '
	  . 'ca_units_nonprofit_res = "' 	. SavePrep($ca_units_nonprofit_res) . '", '
	  . 'ca_units_nonprofit_non = "' 	. SavePrep($ca_units_nonprofit_non) . '", '
	  . 'ca_units_nonprofit = "' 		. SavePrep($ca_units_nonprofit) . '", '
	  . 'ca_units_declarant_rented_res = "' . SavePrep($ca_units_declarant_rented_res) . '", '
	  . 'ca_units_declarant_rented_non = "' . SavePrep($ca_units_declarant_rented_non) . '", '
	  . 'ca_units_declarant_rented = "' . SavePrep($ca_units_declarant_rented) . '", '
//	  . 'ca_units_vacant_res = "' 		. SavePrep($ca_units_vacant_res) . '", '
//	  . 'ca_units_vacant_non = "' 		. SavePrep($ca_units_vacant_non) . '", '
	  . 'ca_units_off_site_mail = "' 	. SavePrep($ca_units_off_site_mail) . '", '
	  . 'ca_units_vacant = "' 			. SavePrep($ca_units_vacant) . '", '
	  . 'ca_units_owner_rented_res = "' . SavePrep($ca_units_owner_rented_res) . '", '
	  . 'ca_units_owner_rented_non = "' . SavePrep($ca_units_owner_rented_non) . '", '
	  . 'ca_units_owner_rented = "' 	. SavePrep($ca_units_owner_rented) . '", '
	  . 'ca_units_primary = "' 			. SavePrep($ca_units_primary) . '", '
	  . 'ca_units_secondary = "' 		. SavePrep($ca_units_secondary) . '", '
	  . 'ca_units_affordable = "' 		. SavePrep($ca_units_affordable) . '", '
	  . 'ca_units_stabilized = "' 		. SavePrep($ca_units_stabilized) . '", '
	  . 'ca_units_floors_non = "'		. SavePrep($ca_units_floors_non) . '", '
	  . 'ca_units_sq_ft_total = "'		. SavePrep($ca_units_sq_ft_total) . '", '
	  . 'ca_units_sq_ft_non = "'		. SavePrep($ca_units_sq_ft_non) . '", '
	  . 'ca_units_pct_non_residential = "' . SavePrep($ca_units_pct_non_residential) . '", '
	  . 'ca_units_owner_occupancy = "' 	. $ca_units_owner_occupancy . '", '
	  . 'ca_units_max_owned = "'		. $ca_units_max_owned . '", '
	  . 'ca_units_multiple_owned = "' 	. $ca_units_multiple_owned . '", '
	  . 'ca_units_multiple_owned_text = "' 	. SavePrep($ca_units_multiple_owned_text, false) . '", '
	  . 'ca_units_10_percent = "' 		. $ca_units_10_percent . '", '
	  . 'ca_units_10_percent_text = "' 	. SavePrep($ca_units_10_percent_text, false) . '", '
	  . 'ca_asmt_how = "' 				. $ca_asmt_how . '", '
	  . 'ca_asmt_reg_int = "' 			. $ca_asmt_reg_int . '", '
	  . 'ca_asmt_reg_low = "' 			. SavePrep($ca_asmt_reg_low) . '", '
	  . 'ca_asmt_reg_high = "' 			. SavePrep($ca_asmt_reg_high) . '", '
	  . 'ca_asmt_declarant = "' 		. $ca_asmt_declarant . '", '
	  . 'ca_asmt_declarant_reserves = "' . $ca_asmt_declarant_reserves . '", '
	  . 'ca_asmt_other_desc = "' 		. SavePrep($ca_asmt_other_desc, false) . '", '
	  . 'ca_late_type = "' 				. $ca_late_type . '", '
	  . 'ca_late_percent = "' 			. SavePrep($ca_late_percent) . '", '
	  . 'ca_late_fixed = "' 			. SavePrep($ca_late_fixed) . '", '
	  . 'ca_late_days = "' 				. SavePrep($ca_late_days) . '", '
	  . 'ca_late_min = "' 				. SavePrep($ca_late_min) . '", '
	  . 'ca_late_max = "' 				. SavePrep($ca_late_max) . '", '
	  . 'ca_late_interest = "' 			. SavePrep($ca_late_interest) . '", '
	  . 'ca_late_notes = "' 			. SavePrep($ca_late_notes, false) . '" '
	  . 'WHERE ca_id = ' . $ca_id;

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to update association data:<br>" . mysqli_error($conn) 
			. '<br>SQL was: ' . $sql . '<br>Please contact Tech Support.';
		$action = '';
	} else {
		$saved = 'Y';
		if ($action == 'reviewed') {
			$action = 'next';
		} elseif ($action == "SAyes") {
			$action = "SAno";
		} elseif ($action == "settings" || $action == "newdoc" || $action == "editdoc") {
			// don't change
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

// Verify that ca_specific_uses has been set.
if ($action == "CA1") {
	PagePut("adiCA3.php");
	$lnk = "adiCA1.php";
	$action = "goto";
}

if ($action == "newdoc") {
	PagePut("adiCA3.php");
	$lnk = "adiDocInfo.php?id=-1&newlist=multiowners";
	$action = "goto";
}

if ($action == "editdoc") {
	PagePut("adiCA3.php");
	$lnk = "adiDocInfo.php?id=" . $listid;
	$action = "goto";
}

// Apply navigation.

if ($action == "settings") {
	if ($gotopage > '') {
		PagePut("adiCA3.php");
		$lnk = "adi" . $gotopage . ".php";
		$action = "goto";
	} else {
		$action = "";
	}
}

if ($action == "cainfo") {
	$lnk = "adiAssnInfo.php";
	$action = "goto";
}

if ($action == "calist") {
	for ($i = count($_SESSION['sn_pages']) - 1; $i > 0; $i--) {
		if ($_SESSION['sn_pages'][$i] == "adiAssnList.php") {
			unset($_SESSION['sn_pages'][$i]);
			break;
		} else {
			unset($_SESSION['sn_pages'][$i]);
		}
	}
	$lnk = "adiAssnList.php";
	$action = "goto";
}

if ($action == "SAno") {
	PagePut("adiCA3.php");
	$lnk = "adiCA6.php";
	$action = "goto";
}

if ($action == "homes") {
	PagePut("adiCA3.php");
	$lnk = "adiHomeList.php?limit=1000";
	$action = "goto";
}

if ($action == "cancel") {
	$lnk = PageGet();
	$action = "goto";
}

if ($action == "previous") {
	$lnk = "adiCA2.php";
	$action = "goto";
}

if ($action == "next") {
	$lnk = "adiCA4.php";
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
<title>Association Settings 3</title>

<script src="adiInclude.js"></script>

<script type="text/javascript">
<!--hide

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var msg  = "<?php echo $msg;?>";
var edtr = "<?php echo $canEdit;?>";

// alert("OK?");

if (actn == "goto" && lnk > '') {
	if (msg > "") alert(msg);
	window.location.replace(lnk);
}

function Changed(flag)
{
	document.getElementById('cmdSave').disabled = false;
	document.getElementById('cmdCancel').disabled = false;
	document.getElementById("cmdPrev").disabled = true;
	document.getElementById('cmdNext').disabled = true;
	document.getElementById('saved').value = 'N';
	ctlChanged = true;
	if (!(flag > '')) {
		HighlightBlankControls(document.adiCA3);
		if (document.getElementById('ca_late_notes').style.backgroundColor == "yellow")
			document.getElementById('ca_late_notes').style.backgroundColor = "#CFF";
	}
	document.getElementById('calcfld').style.backgroundColor = "#09F";
}

function ChangedAffordable()
{
	var tst = Zero('ca_units_affordable');
	document.getElementById('ca_units_affordable').value = tst;
	if (tst > 0) {
		var txt = "If not already included in the association documents, be sure to upload a "
				+ "document showing the Affordable Housing agreement and a list of the units affected. \n";
		alert(txt);
	}
//	Units('aford');
	Changed();
}

function ChangedAsmtHow()
{
	var val = document.getElementById("ca_asmt_how").value;
	if (val == "E") {
		document.getElementById("ca_asmt_reg_high").value = document.getElementById("ca_asmt_reg_low").value;
		document.getElementById("ca_asmt_reg_high").disabled = true;
	} else {
		document.getElementById("ca_asmt_reg_high").disabled = false;
	}
	Changed();
}

function ChangedAsmtRegLow()
{
	var val = document.getElementById("ca_asmt_how").value;
	ChangedNum('ca_asmt_reg_low', 2);
	if (val == "E") {
		document.getElementById("ca_asmt_reg_high").disabled = false;
		document.getElementById("ca_asmt_reg_high").value = document.getElementById("ca_asmt_reg_low").value;
		document.getElementById("ca_asmt_reg_high").disabled = true;
	}
	Changed();
}

function ChangedDevAsmt()
{
	var dev = RadioGet(document.adiCA3['ca_asmt_declarant']);
	if (dev == "N" || dev == "A") {
		DisableAll(document.adiCA3['ca_asmt_declarant_reserves'], "A", "N");
	} else if (dev == "U") {
		RadioSet(document.adiCA3['ca_asmt_declarant_reserves'], "U");
		DisableAll(document.adiCA3['ca_asmt_declarant_reserves']);
	} else {
		EnableAll(document.adiCA3['ca_asmt_declarant_reserves'], "A", "");
	}
	Changed();
}

function ChangedOtherFees()
{
	var ctl = document.getElementById("ca_asmt_other_desc");
	if (!(ctl.value > '')) ctl.value = "(none)";
	Changed();
}
	
function ChangedInvestor10()
{
	var val = RadioGet(document.adiCA3["ca_units_10_percent"]);
	var ctl = document.getElementById("ca_units_10_percent_text");
	if (val == 'Y') {
		ctl.disabled = false;
		ctl.value = '';
		ctl.focus();
		
	} else if (val == "N") {
		ctl.value = '(n/a)';
		ctl.disabled = true;
	} else {
		ctl.value = '(Unknown)';
		ctl.disabled = true;
	}
	
	Changed();
}

function ChangedInvestor10Text()
{
	var ctl1 = document.getElementById('ca_units_multiple_owned_text');
	var ctl2 = document.getElementById('ca_units_10_percent_text');
	var cmp = Zero('ca_units_completed');
	
	if (cmp > 10 && !(RadioGet(document.adiCA3['ca_units_multiple_owned']) == 'Y')) {
		ctl1.disabled = false;
		RadioSet(document.adiCA3['ca_units_multiple_owned'], 'Y');
		ctl1.value = ctl2.value;
	}
	Changed();
}

function ChangedMultiOwner()
{
	// not used as of 2018-06-13
	var val = RadioGet(document.adiCA3["ca_units_multiple_owned"]);
	var ctl = document.getElementById('ca_units_multiple_owned_text');

	if (val == 'Y') {
		ctl.disabled = false;
		ctl.value = '';
		ctl.focus();
		
	} else if (val == 'N') {
		ctl.value = '(n/a)';
		ctl.disabled = true;
	}
	
	Changed();
}
		
function ChangedMultiOwnerText()
{
	var ctl1 = document.getElementById('ca_units_multiple_owned_text');
	var ctl2 = document.getElementById('ca_units_10_percent_text');
	var multi = RadioGet(document.adiCA3['ca_units_10_percent']);
	if (multi == "N") ctl2.value = "(n/a)";
	else ctl2.value = ctl1.value;

	if (ctl1.value > '') ctl1.style.backgroundColor = "white";
	else ctl1.style.backgroundColor = "yellow";

	Changed();
}
		
function ChangedLate()
{
// Late charge fields.
	var val = document.getElementById("ca_late_type").value;
	document.getElementById("ca_late_days").disabled = false;
	
	switch (val) {
		case "C":	// Contact Management
			document.getElementById("ca_late_percent").value = "0.000";
			document.getElementById("ca_late_fixed").value = "0.00";
			document.getElementById("ca_late_days").value = "0";
			document.getElementById("ca_late_min").value = "0.00";
			document.getElementById("ca_late_max").value = "0.00";
			document.getElementById('ca_late_interest').value = "(Contact management.)";
			
			document.getElementById("latePct").style.display = "none";
			document.getElementById("lateFixed").style.display = "none";
			document.getElementById("lateMin").style.display = "none";
			document.getElementById("lateMax").style.display = "none";
			document.getElementById("lateDays").style.display = "none";
			break;
		
		case "P":	// Percentage
			document.getElementById("ca_late_fixed").value = "0.00"
			
			document.getElementById("latePct").style.display = "";
			document.getElementById("lateFixed").style.display = "";
			document.getElementById("lateMin").style.display = "";
			document.getElementById("lateMax").style.display = "";
			document.getElementById("lateDays").style.display = "";;
			break;
			
		case "F":	// Fixed
			document.getElementById("ca_late_percent").value = "0.000";
			document.getElementById("ca_late_min").value = "0.00";
			document.getElementById("ca_late_max").value = "0.00";
			
			document.getElementById("latePct").style.display = "none";
			document.getElementById("lateFixed").style.display = "";
			document.getElementById("lateMin").style.display = "none";
			document.getElementById("lateMax").style.display = "none";
			document.getElementById("lateDays").style.display = "";
			break;	
					
		case "N":	// No Late Fee
			document.getElementById("ca_late_percent").value = "0.000";
			document.getElementById("ca_late_fixed").value = "0.00";
			document.getElementById("ca_late_days").value = "0";
			document.getElementById("ca_late_min").value = "0.00";
			document.getElementById("ca_late_max").value = "0.00";
			
			document.getElementById("latePct").style.display = "none";
			document.getElementById("lateFixed").style.display = "none";
			document.getElementById("lateMin").style.display = "none";
			document.getElementById("lateMax").style.display = "none";
			document.getElementById("lateDays").style.display = "none";
			break;
			
		case "G":	// Greater of Fixed or Percentage
			document.getElementById("ca_late_min").value = "0.00";
			document.getElementById("ca_late_max").value = "0.00";
			
			document.getElementById("latePct").style.display = "";
			document.getElementById("lateFixed").style.display = "";
			document.getElementById("lateMin").style.display = "";
			document.getElementById("lateMax").style.display = "";
			document.getElementById("lateDays").style.display = "";
			break;
			
		default:
			document.getElementById("latePct").style.display = "";
			document.getElementById("lateFixed").style.display = "";
			document.getElementById("lateMin").style.display = "";
			document.getElementById("lateMax").style.display = "";
			document.getElementById("lateDays").style.display = "";
			break;
	}
	if (!(val == "C") && document.getElementById('ca_late_interest').value == "(Contact management.)") {
			document.getElementById('ca_late_interest').value = "";
	}

	Changed();
}

function ChangedLateNotes()
{
	var notes = document.getElementById('ca_late_notes');
	var val = notes.value.toLowerCase();
	if (val == "(n/a)" || val == "n/a" || val == "(none)" || val == "none") {
		notes.value = "";
	}
	Changed();
}

function ChangedMaxOwned()
{
	// NOTE: Should not be here if conveyed = 0 or max owned is "(ukn)".
	
	var val = parseInt(document.getElementById('ca_units_max_owned').value);
	if (isNaN(val)) val = 0;
	
	if (val == 0) {
		alert("Please enter a number greater than zero for Maximum Units Owned.");
		document.getElementById('ca_units_max_owned').value = '';
		Changed();
		return;
	}
	
	document.getElementById('doclinks1').style.display = "none";
	document.getElementById('doclinks2').style.display = "none";
	document.getElementById('doclinks3').style.display = "none";
	
	var doc = <?php echo $listid;?>;
	var docthere = <?php if ($listthere) echo 'true'; else echo 'false';?>
	
	if (val == 1) {
		// No one owns more than one unit. Adjust the other controls accordingly,
		//	then hide them.
		if (doc > 0) {
			document.getElementById('MultipleOwnedTextRow').style.display = "";
			var txt = 'There is a "multiple unit owners list" document '
			+ "that has been uploaded for this association.\n\n"
			+ "Click OK to remove it or Cancel to abort.";
			if (!(confirm(txt))) {
				document.getElementById('ca_units_max_owned').value =
					document.getElementById('ca_units_max_owned').defaultValue;
				SubmitIt();
				return;
			} else {
				SubmitIt('dropdoc');
			}
		} else {
			document.getElementById('MultipleOwnedTextRow').style.display = "none";
		}	
// ??	RadioSet(document.adiCA3['ca_units_multi_owned'], "N");
		document.getElementById('ca_units_multiple_owned_text').value = "(n/a)";
		RadioSet(document.adiCA3['ca_units_10_percent'], "N");
		document.getElementById('ca_units_10_percent_text').value = "(n/a)";
		document.getElementById('max_unknown').checked = false;
		
	} else {
		// multi-owners > 1
		if (doc > 0) {
			var txt = "(See included document.)";
			document.getElementById('ca_units_multiple_owned_text').value = txt;
			document.getElementById('ca_units_multiple_owned_text').disabled = true;
			if (docthere) {
				alert("Be sure to upload a corrected list.");
				document.getElementById('doclinks1').style.display = "";
			} else {
				document.getElementById('doclinks2').style.display = "";
			}
			
		} else {
			document.getElementById('ca_units_multiple_owned_text').disabled = false;
			var curtext = document.getElementById('ca_units_multiple_owned_text').value;
			if (curtext == "(n/a)" || curtext == "(See included document.)") {
				document.getElementById('ca_units_multiple_owned_text').value = '';
			}
			document.getElementById('ca_units_multiple_owned_text').focus();
			document.getElementById('doclinks3').style.display = "";
		}
		document.getElementById('MultipleOwnedTextRow').style.display = "";
	}
	document.getElementById('ca_units_max_owned').defaultValue = val;
	Changed();
}

function ChangedMaxUnknown()
{
	if (document.getElementById('max_unknown').checked == true) {
		var doc = <?php echo $listid;?>;
		if (doc > 0) {
			document.getElementById('MultipleOwnedTextRow').style.display = "";
			var txt = 'There is a "multiple unit owners list" document '
			+ "that has been uploaded for this association.\n\n"
			+ "Click OK to remove it or Cancel to abort.";
			if (!(confirm(txt))) {
				document.getElementById('max_unknown').checked = false; 			
				return;
			} else {
				SubmitIt('dropdoc2');
				return;
			}
		}
		document.getElementById('ca_units_max_owned').value = "(ukn)";
		document.getElementById('ca_units_max_owned').disabled = true;
		document.getElementById('ca_units_multiple_owned_text').value 
			= "(No information available.)";
		document.getElementById('ca_units_multiple_owned_text').disabled = true;
		document.getElementById('doclinks1').style.display = "none";
		document.getElementById('doclinks2').style.display = "none";
		document.getElementById('doclinks3').style.display = "none";
				
	} else {
		document.getElementById('doclinks1').style.display = "none";
		document.getElementById('doclinks2').style.display = "none";
		document.getElementById('doclinks3').style.display = "";
		document.getElementById('ca_units_max_owned').value = "";
		document.getElementById('ca_units_max_owned').disabled = false;
		document.getElementById('ca_units_multiple_owned_text').value = '';
		document.getElementById('ca_units_multiple_owned_text').disabled = false;
	}
	Changed();
}

function ChangedNonResidentialSqFt(cngtype)
{
	if (cngtype == undefined) return;
	
	ChangedNum('ca_units_sq_ft_non', 0, 'N');		// converts string to number
	ChangedNum('ca_units_sq_ft_total', 0, 'N');

	var non = document.getElementById('ca_units_sq_ft_non').value;
	var tot = document.getElementById('ca_units_sq_ft_total').value;
	var pct = 0;
	var spuse = document.getElementById('ca_specific_uses').value;
	var nosqft = <?php if ($nosqft) echo 'true'; else echo 'false';?>;
	document.getElementById('badPctSqFt').style.display = "none";

	if (spuse == "R") {
		document.getElementById('ca_units_sq_ft_non').value = "0";
		document.getElementById('ca_units_pct_non_residential').value = "0.00";
		document.getElementById('ca_units_floors_non').value = "(n/a)";
		return;
	}
	
	if (nosqft) {		
		document.getElementById('ca_units_sq_ft_total').value = "0";
		document.getElementById('ca_units_sq_ft_non').value = "0";
		document.getElementById('ca_units_pct_non_residential').value = "100.00";
		document.getElementById('ca_units_floors_non').value = "(n/a)";
		return;
	}
	
	if (spuse == "N") {
		document.getElementById('ca_units_floors_non').value = "(All)";
		if (cngtype == "total" && tot == 0) {
			document.getElementById('ca_units_pct_non_residential').value = "100.00";
			alert("The total square footage in the association is required.");
			return
		}
		if (cngtype == "non") tot = non;
		else non = tot;
		pct = "100.00";
		
	} else {
		// spuse = "M"
		if (non == 0 || tot == 0) {
			pct = "(error)"
			document.getElementById('badPctSqFt').style.display = "";
			if (cngtype == "non") { 
				alert("As this is a mixed-use association, it must have non-residential square footage.\n");
			} else {
				alert("The total square footage in the association is required.");
			}
				
		} else {
			pct1 = non/tot*100;
			pct2 = NumRound(pct1, 2);
			pct = NumFormat(pct2, 2);
		}
		if (cngtype == "non") document.getElementById('ca_units_floors_non').focus();			
	}

	document.getElementById('ca_units_sq_ft_non').value = NumFormat(non, 0);
	document.getElementById('ca_units_sq_ft_total').value = NumFormat(tot, 0);
	document.getElementById('ca_units_pct_non_residential').value = pct;
	
//alert("Total: " + tot + "\nNon: " + non + "\n1: " + pct1 + "\n2: " + pct2 + "\n3: " + pct);

}

function ChangedNonResidentialUse()
{

// Allow this to be changed manually?  (No, as of 2016-02-14.)

	ChangedNum('ca_units_pct_non_residential', 2, 'N');
	
	if (document.getElementById('ca_units_pct_non_residential').value == "0.00") {
		// See if there are any non-residential units.
		var x = StringToNumber(document.getElementById('ca_units_non_residential').value, 0, "N");
		if (x > 0) alert("Invalid entry.  There are non-residential units/lots.");
	}
}

function ChangedNum(ctlName, dcmls, blank)
{
	ctl = document.getElementById(ctlName);
	ctl.value = StringToNumber(ctl.value, dcmls, blank);
	Changed();
}

function ChangedStabilized()
{
	Changed();
	var tst = Zero('ca_units_stabilized');
	document.getElementById('ca_units_stabilized').value = tst;
	if (tst > 0) {
		var txt = "If not already included in the association documents, be sure to upload a "
				+ "document detailing the Rent Stabilization and including a list of the units affected. \n";
		alert(txt);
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

function FocusMove(tofld)
{
	if (tofld == undefined || tofld == '') return;
	ctl = document.getElementById(tofld + "_res");
	
	if (ctl == undefined) alert("Undefined: " + tofld + "_res.");
	
	if (ctl.disabled || ctl.readOnly) {
		ctl = document.getElementById(tofld + "_non");
		if (ctl == undefined) alert("Undefined " + tofld + "_non.");
		
		if (ctl.disabled || ctl.readOnly) {
			return;
		} else {
			ctl.focus();
		}
	} else {
		ctl.focus();
	}
}

function GetPmt(typ)
{
	Changed();
	SubmitIt(typ);
}

function NoInterest()
{
	document.getElementById('ca_late_interest').value = '(None)';
	Changed();
}

function Occupancy()
{
	Changed();
	var con = Zero('ca_units_conveyed_res');
	var inv = Zero('ca_units_investor_res');
	var non = Zero('ca_units_nonprofit_res');
	
	if (con == 0) {
		// can't calculate
		document.getElementById("occupancyGood").style.display = "none";
		document.getElementById("occupancyBad").style.display = "";
		document.getElementById("ca_units_owner_occupancy").value = "0.00";
	} else {
		var own = con - inv + non;
		var occ = own / con * 100;
		var txt = occ.toFixed(2);
		document.getElementById("occupancyGood").style.display = "";
		document.getElementById("occupancyBad").style.display = "none";
		document.getElementById("ca_units_owner_occupancy").value = txt;	
	}
}

function Payments()
{
	var params = "toolbar=0, location=0, directories=0, status=0, menubar=0, "
		+ "scrollbars=1, resizable=1, width=850, height=600, top=50; left=200"; 
	var newWin = window.open("adiAsmtUpdate.php", "Payment Change", params);
	newWin.focus();
}

function ShowHomes()
{
	if (document.getElementById('saved').value == "N") {
		if (!(confirm("You will lose your unsaved changes.\n\n"
					+ "Click OK to leave, anyway, or Cancel to stay here."))) {
			return;
		}
	}
	SubmitIt('homes');					
}

function SpclAsmts()
{
	if (document.getElementById('saved').value == "N") {
		if (confirm("Save changes before leaving?")) {
			SubmitIt('SAyes');
		} else {
			SubmitIt('SAno');
		}
	} else {
		SubmitIt('SAno');
	}
}

function Settings(pg)
{
	document.getElementById('gotopage').value = pg;
	SubmitIt('settings');
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiCA3);
	document.adiCA3.submit();
}

function Units(fld)
{
	// Scans all units fields and verifies/recalculates data.
		
	// load component variables and test for negative.
	neg = false;
	badfld = "";
	for (x = 1; x < 23; x++) {
		var val = 0;
		switch(x)	{
			case 1:	ctl = 'ca_units_planned_res';		
					var planres = Zero(ctl);
					val = planres;
					break;
			case 2: ctl = 'ca_units_completed_res';		
					var compres = Zero(ctl);
					val = compres;
					break;
			case 3: ctl = 'ca_units_conveyed_res';
					var convres = Zero(ctl);
					val = convres;
					break;
			case 4: ctl = 'ca_units_owner_res';			
					var ownrres = Zero(ctl);
					val = ownrres;
					break;
			case 5: ctl = 'ca_units_primary';
					var primary = Zero(ctl);
					val = primary;
					break;
			case 6: ctl = 'ca_units_secondary';
					var secondary = Zero(ctl);
					val = secondary;
					break;
			case 7: ctl = 'ca_units_investor_res';
					var invres = Zero(ctl); 			
					val = invres; 
					break;
			case 8: ctl = 'ca_units_reo_res';
					var reores = Zero(ctl);
					val = reores; 
					break;
			case 9: ctl = 'ca_units_nonprofit_res';
					var nonres = Zero(ctl);
					val = nonres; 
					break;
			case 10: ctl = 'ca_units_declarant_rented_res';	
					var decres = Zero(ctl);
					val = decres; 
					break;
			case 11: ctl = 'ca_units_owner_rented_res';
					var rentres = Zero(ctl);
					val = rentres; 	
					break;
			case 12: ctl = 'ca_units_planned_non';		
					var plannon = Zero(ctl);
					val = plannon;
					break;
			case 13: ctl = 'ca_units_completed_non';		
					var compnon = Zero(ctl);
					val = compnon;
					break;
			case 14: ctl = 'ca_units_conveyed_non';
					var convnon = Zero(ctl);
					val = convnon;
					break;
			case 15: ctl = 'ca_units_owner_non';			
					var ownrnon = Zero(ctl);
					val = ownrnon;
					break;
			case 16: ctl = 'ca_units_investor_non';
					var invnon = Zero(ctl); 			
					val = invnon; 
					break;
			case 17: ctl = 'ca_units_reo_non';
					var reonon = Zero(ctl);
					val = reonon; 
					break;
			case 18: ctl = 'ca_units_nonprofit_non';
					var nonnon = Zero(ctl);
					val = nonnon; 
					break;
			case 19: ctl = 'ca_units_declarant_rented_non';	
					var decnon = Zero(ctl);
					val = decnon; 
					break;
			case 20: ctl = 'ca_units_owner_rented_non';
					var rentnon = Zero(ctl);
					val = rentnon; 	
					break;
			case 21: ctl = 'ca_units_assn_owned_res';
					var assnres = Zero(ctl);
					val = assnres; 	
					break;
			case 22: ctl = 'ca_units_assn_owned_non';
					var assnnon = Zero(ctl);
					val = assnnon; 	
					break;
		}
		
		document.getElementById(ctl).style.backgroundColor = "white";
		if (val < 0) {
			neg = true;
			document.getElementById(ctl).style.backgroundColor = "yellow";
			if (badfld == "") badfld = ctl;
		}
	}
	
	if (neg) {
		Changed("x");
		alert("Value with yellow background cannot be less than zero.");
		document.getElementById(badfld).select();
		return;
	}
	
	// This initializes other values for a new record.
	if (fld == "planres" && compres == 0 && convres == 0) {
		compres = planres;
		convres = planres;
		ownrres = planres;
		primary = planres;
	}
	if (fld == "plannon" && compnon == 0 && convnon == 0) {
		compnon = plannon;
		convnon = plannon;
		ownrnon = plannon;
	}
	
	// Test validity of main fields.
	badfld = '';	
	if (compres > planres) {
		badfld = 'ca_units_completed_res';
		document.getElementById('ca_units_completed_res').style.backgroundColor = "yellow";
	}
	if (convres > compres) {
		if (badfld == '') badfld = 'ca_units_conveyed_res';
		document.getElementById('ca_units_conveyed_res').style.backgroundColor = "yellow";
	}
	if (compnon > plannon) {
		if (badfld == '') badfld = 'ca_units_completed_non';
		document.getElementById('ca_units_completed_non').style.backgroundColor = "yellow";
	}
	if (convnon > compnon) {
		if (badfld == '') badfld = 'ca_units_conveyed_non';
		document.getElementById('ca_units_conveyed_non').style.backgroundColor = "yellow";
	}
	if (badfld > '') {
		Changed("x");
		alert("Value with yellow background is too large.");
		document.getElementById(badfld).select();
		return;
	}
	
	// Compute new totals.
	var plantot = planres + plannon;
	var comptot = compres + compnon;
	var convtot = convres + convnon;
	var active = <?php echo $active_homes;?>;
	
	// Display/hide counts off message.
	if (active == comptot) document.getElementById('CountsOff').style.display = "none";
	else document.getElementById('CountsOff').style.display = "";

	// Compute unconveyed.
	var unconres = compres - convres;
	var unconnon = compnon - convnon;
	var uncontot = unconres + unconnon;
	
	// Load corrected values back to fields.
	document.getElementById('ca_units_planned_res').value = planres;
	document.getElementById('ca_units_planned_non').value = plannon;
	document.getElementById('ca_units_completed_res').value = compres;
	document.getElementById('ca_units_completed_non').value = compnon;
	document.getElementById('ca_units_conveyed_res').value = convres;
	document.getElementById('ca_units_conveyed_non').value = convnon;
	document.getElementById('ca_units_planned').value = plantot;
	document.getElementById('ca_units_completed').value = comptot;
	document.getElementById('ca_units_conveyed').value = convtot;
	document.getElementById('ca_units_declarant_res').value = unconres;
	document.getElementById('ca_units_declarant_non').value = unconnon;
	document.getElementById('ca_units_declarant').value = uncontot;
	
	document.getElementById('future_units_res').value = planres - compres;
	document.getElementById('future_units_non').value = plannon - compnon;
	document.getElementById('future_units').value = plantot - comptot;
		
	// Top section is now complete.
	if (fld == "planres" || fld == "plannon" || fld == "compres" || fld == "compnon") {
		Changed("x");
		return;
	}

	if (fld == "primary" || fld == "secondary") {
		if (primary > ownrres) {
			document.getElementById('ca_units_primary').style.backgroundColor = "yellow";
			Changed("x");
			alert("Value with yellow background is too large.");
			document.getElementById('ca_units_primary').focus();
			return;
		}
		if (secondary > ownrres) {
			document.getElementById('ca_units_secondary').style.backgroundColor = "yellow";
			Changed("x");
			alert("Value with yellow background is too large.");
			document.getElementById('ca_units_secondary').focus();
			return;
		}
		if (fld == "primary") secondary = ownrres - primary;
		if (fld == "secondary") primary = ownrres - secondary;	
		document.getElementById("ca_units_primary").value = primary;
		document.getElementById("ca_units_secondary").value = secondary;
		Changed("x");
		return;
	}
	
	if (fld == "convres") {
		ownrres = convres - invres;
		if (ownrres < 0) {
			ownrres = 0;
			invres = convres;
		}
		fld = "invres";
	}
	if (fld == "convnon") {
		ownrnon = convnon - invnon;
		if (ownrnon < 0) {
			ownrnon = 0;
			invnon = convnon;
		}
		fld = "invnon";
	}
	
	if (fld == "invres") {
		if (invres > convres) {
			document.getElementById('ca_units_investor_res').style.backgroundColor = "yellow";
			Changed("x");
			alert("Value with yellow background is too large.");
			document.getElementById('ca_units_investor_res').focus();
			return true;
		}
		ownrres = convres - invres;
		fld = "ownrres";
	}
	if (fld == "ownrres") {
		if (ownrres > convres) {
			document.getElementById('ca_units_owner_res').style.backgroundColor = "yellow";
			Changed("x");
			alert("Value with yellow background is too large.");
			document.getElementById('ca_units_owner_res').focus();
			return true;
		}
		primary = ownrres - secondary;
		if (primary < 0) {
			primary = 0;
			secondary = ownrres;
		}
		invres = convres - ownrres;
	}
	
	if (fld == "invnon") ownrnon = convnon - invnon;
	if (fld == "ownrnon") invnon = convnon - ownrnon;
		
	var ownrtot = ownrres + ownrnon;
	
	// Load the values back to the fields.
	document.getElementById('ca_units_owner_res').value = ownrres;
	document.getElementById('ca_units_owner_non').value = ownrnon;
	document.getElementById('ca_units_owner').value = ownrtot;
	document.getElementById('ca_units_primary').value = primary;
	document.getElementById('ca_units_secondary').value = secondary;

	// Owner fields are now complete.
	
// Investor Fields
	// Residential.	
	ctl = '';
	if (assnres > invres) {
		document.getElementById('ca_units_assn_owned_res').style.backgroundColor = "yellow";
		Changed("x");
		alert("Value with yellow background is too large.");
		return;
	}
	if (reores > invres) {
		document.getElementById('ca_units_reo_res').style.backgroundColor = "yellow";
		Changed("x");
		alert("Value with yellow background is too large.");
		return;
	}
	if (nonres > invres) {
		document.getElementById('ca_units_nonprofit_res').style.backgroundColor = "yellow";
		Changed("x");
		alert("Value with yellow background is too large.");
		return;
	}
	if (decres > invres) {
		document.getElementById('ca_units_declarant_rented_res').style.backgroundColor = "yellow";
		Changed("x");
		alert("Value with yellow background is too large.");
		return;
	}
	if (rentres > invres) {
		document.getElementById('ca_units_owner_rented_res').style.backgroundColor = "yellow";
		Changed("x");
		alert("Value with yellow background is too large.");
		return;
	}
	
	bad = false;	
	diff = invres - (assnres + reores + nonres + decres + rentres);
	
	// One of the residential investor fields has been changed.
	// Owner rented is adjusted first.
	if (!(fld == "rentres")) {
		rentres = rentres + diff;
		if (rentres < 0) {
			diff = rentres;
			rentres = 0;
		} else {
			diff = 0;
		}
	}
	// Assn owned is adjusted second.
	if (!(fld == "assnres")) {
		assnres = assnres + diff;
		if (assnres < 0) {
			diff = assnres;
			assnres = 0;
		} else {
			diff = 0;
		}
	}
	
	// REO is next.
	if (!(fld == "reores")) {
		reores = reores + diff;
		if (reores < 0) {
			diff = reores;
			reores = 0;
		} else {
			diff = 0;
		}
	}
	// Non-Profit follows.
	if (!(fld == "nonres")) {
		nonres = nonres + diff;
		if (nonres < 0) {
			diff = nonres;
			nonres = 0;
		} else {
			diff = 0;
		}
	}
	// Declarant Rented is last.
	if (!(fld == "decres")) {
		decres = decres + diff;
		if (decres < 0) {
			// There is an error.
			diff = decres;
			decres = 0;
		} else {
			diff = 0;
		}
	}
	// If anything is left over, there is a math error.
	if (diff != 0) {
		document.getElementById('ca_units_investor_res').style.backgroundColor = "yellow";
		document.getElementById('ca_units_assn_owned_res').style.backgroundColor = "yellow";
		document.getElementById('ca_units_reo_res').style.backgroundColor = "yellow";
		document.getElementById('ca_units_nonprofit_res').style.backgroundColor = "yellow";
		document.getElementById('ca_units_declarant_rented_res').style.backgroundColor = "yellow";
		document.getElementById('ca_units_owner_rented_res').style.backgroundColor = "yellow";
		alert("A system math error has occurred. Check the yellow fields. \n"
			+ "Contact Tech Support if the error continues.");
		Changed("x");
		return
	}
	
	// Non-Residential.
	diff = invnon - (assnnon + reonon + nonnon + decnon + rentnon);

	// One of the non-residential investor fields has changed.
	// Owner rented is adjusted first.
	if (!(fld == "rentnon")) {
		rentnon = rentnon + diff;
		if (rentnon < 0) {
			diff = rentnon;
			rentnon = 0;
		} else {
			diff = 0;
		}
	}
	// Assn owned is second.
	if (!(fld == "assnnon")) {
		assnnon = assnnon + diff;
		if (assnnon < 0) {
			diff = assnnon;
			assnnon = 0;
		} else {
			diff = 0;
		}
	}
	// REO is next.
	if (!(fld == "reonon")) {
		reonon = reonon + diff;
		if (reonon < 0) {
			diff = reonon;
			reonon = 0;
		} else {
			diff = 0;
		}
	}
	// Non-Profit follows.
	if (!(fld == "nonnon")) {
		nonnon = nonnon + diff;
		if (nonnon < 0) {
			diff = nonnon;
			nonnon = 0;
		} else {
			diff = 0;
		}
	}
	// Declarant Rented is last.
	if (!(fld == "decnon")) {
		decnon = decnon + diff;
		if (decnon < 0) {
			// There is an error.
			diff = decnon;
			decnon = 0;
		} else {
			diff = 0;
		}
	}
	
	// If anything is left over, there is a math error.
	if (diff != 0) {
		document.getElementById('ca_units_investor_non').style.backgroundColor = "yellow";
		document.getElementById('ca_units_assn_owned_non').style.backgroundColor = "yellow";
		document.getElementById('ca_units_reo_non').style.backgroundColor = "yellow";
		document.getElementById('ca_units_nonprofit_non').style.backgroundColor = "yellow";
		document.getElementById('ca_units_declarant_rented_non').style.backgroundColor = "yellow";
		document.getElementById('ca_units_owner_rented_non').style.backgroundColor = "yellow";
		alert("A system math error has occurred. Check the yellow fields. \n"
			+ "Contact Tech Support if the error continues.");
		Changed("x");
		return
	}
	
	// Update fields.
	document.getElementById('ca_units_reo_res').value = reores;
	document.getElementById('ca_units_nonprofit_res').value = nonres;
	document.getElementById('ca_units_declarant_rented_res').value = decres;
	document.getElementById('ca_units_owner_rented_res').value = rentres;
	document.getElementById('ca_units_assn_owned_res').value = assnres;
	
	document.getElementById('ca_units_reo_non').value = reonon;
	document.getElementById('ca_units_nonprofit_non').value = nonnon;
	document.getElementById('ca_units_declarant_rented_non').value = decnon;
	document.getElementById('ca_units_owner_rented_non').value = rentnon;
	document.getElementById('ca_units_assn_owned_non').value = assnnon;

	// Update the totals fields.
	document.getElementById('ca_units_reo').value = reores + reonon;
	document.getElementById('ca_units_nonprofit').value = nonres + nonnon;
	document.getElementById('ca_units_declarant_rented').value = decres + decnon;
	document.getElementById('ca_units_owner_rented').value = rentres + rentnon;
	document.getElementById('ca_units_assn_owned').value = assnres + assnnon;
	
	document.getElementById('ca_units_investor_res').value = invres;
	document.getElementById('ca_units_investor_non').value = invnon;
	document.getElementById('ca_units_investor').value = invres + invnon;
	
	Occupancy();
}

function ViewUpload()
{	
	var rand = Math.floor((Math.random() * 1000) + 1);
	var url = "<?php echo $listlink;?>" + "?r=" + rand;
	var opt = "location=0, status=0, toolbar=0, menubar=1, directories=0, width=750, height=900, resizable";
	window.open(url, "listdoc" + rand, opt);
}

function WillUpload()
{
	RadioSet(document.adiCA3['ca_units_multiple_owned'], "Y");
	RadioSet(document.adiCA3['ca_units_10_percent'], "Y");
	document.getElementById("ca_units_multiple_owned_text").value = "(See included document.)";
	document.getElementById("ca_units_10_percent_text").value = "(See included document.)";
	SubmitIt('newdoc');
}

function Zero(strFld)
{
	var val = document.getElementById(strFld).value;
	if (!(val > '')) return 0;
	val = '' + val;
	val = val.replace(",", "");
	if (isNaN(val)) return 0;
	return parseInt(val);
}

//-->
</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	.infoNote { color:rgb(#a00000); font-size:80%; padding-left:10px }
	td { vertical-align:middle; padding-right:5px }
	td.smallnote { font-size:80%; padding-left:10px }
	th	{text-align:left; padding-top:10px; font-weight:bold; color:rgb(#a00000)}
	tr	{vertical-align: top}
	
	.inpBlue { 	
		background-color:#9CF;
		border-style:solid;
		border-width:1px;
		border-color:#9CF; 
		text-align:right; 
		font-weight:bold;
		height:18px;
		padding-right:4px;
	}
	.inpWhite { 
		background-color:#FFF; 
		border-style:solid;
		border-width:1px;
		border-color:#9CF; 
		text-align:right;
		padding-right:4px;
		height:18px;
	}
</style>

</head>
<body>
<div class="container">
<form name="adiCA3" action="adiCA3.php" method="post">

<?php 
	PageHeader("Association Settings 3");
	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));		
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: window.location.replace('
			. "'" . SessionSet('adiMain.php') . "'" . ')">Main Menu</a>';
		die($err);
	} 
?>


<input type="hidden" name="action" 	id="action" value="<?php echo $action;?>" />
<input type="hidden" name="saved" 	id="saved" 	value="<?php echo $saved;?>" />
<input type="hidden" name="ca_id" 	id="ca_id" 	value="<?php echo $ca_id;?>" />
<input type="hidden" name="ca_specific_uses"	id="ca_specific_uses"	value="<?php echo $ca_specific_uses;?>" />
<input type="hidden" name="ca_last_update" 		id="ca_last_update"		value="<?php echo $ca_last_update;?>" />
<input type="hidden" name="ca_clients_id" 		id="ca_clients_id" 		value="<?php echo $ca_clients_id;?>" />
<input type="hidden" name="gotopage" 			id="gotopage" 			value="" />

  <table style="width: 99%; border-style: none; border-spacing: 2px; padding: 1px; margin-top:5px">    
    <tr>
      	<td style="vertical-align:top">
        	<table style="border-style: none; border-spacing: 0px; padding: 0px">
	         	<tr>
	            	<td class="bigblack" style="height: 28px"><?php echo $assnname; ?></td>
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
	            	<td class="largerblue" style="padding-top:5px">Home/Unit Counts, Ownership, Occupancy, Assessments, Late Fees</td>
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

<table style="width: 99%; border-spacing: 0px; padding: 0px">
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
        <td style="width: 50%; padding-top:5px; padding-bottom:5px; text-align: center">ResaleDocPro ID:&nbsp;<?php echo $ca_id;?></td>
        <td style="width: 50%; padding-top:5px; padding-bottom:5px; text-align: center">Client ID:&nbsp;<?php echo $ca_clients_id;?></td>
    </tr>
    <tr>
    	<td colspan="2" style="padding-bottom:5px; text-align: center"><i><?php
			$txt = '<span style="color: red"><b>Specific Uses Error - Correct on CA 1 before continuing.</b></span>';
			if ($ca_specific_uses == "R") $txt = "This association should have only Residential homes/units.";
			if ($ca_specific_uses == "N") $txt = "This association should have only Non-Residential units.";
			if ($ca_specific_uses == "M") $txt = "This is a Mixed-Use association and should have both Residential and Non-Residential units.";
			if ($ca_specific_uses == "U") $txt = '<span style="color: red"><b>The Specific Uses for this association was marked as "Unknown".  It must be corrected before continuing.</b></span>'; 
			echo $txt; ?>
            </i>
        </td>
    </tr>
<?php
	$txt = '';
	$u = $ca_specific_uses;
	if ($u == "R" && $ca_units_planned_non > 0) $txt = "Non-Residential units";
	if ($u == "N" && $ca_units_planned_res > 0) $txt = "Residential homes/units";
	if ($u == "M") {
		if ($ca_units_planned_non == 0) $txt = "No Non-Residential units";
		elseif ($ca_units_planned_res == 0)	$txt = "No Residential homes/units";
	}
	if ($txt > '') { ?>
    <tr>
    	<td colspan="2" style="color:#F00; font-weight:bold; font-size:larger; padding-bottom:1px; text-align: center">
        	<?php echo $txt . " were found!"; ?>
        </td>
    </tr><?php
	} ?>
	
    <tr>
    	<td colspan="2" style="padding-bottom:5px; text-align: center; font-size: smaller">
        	Note: &quot;Non-Residential Use&quot; is any use other than as a person's home.
        </td>
    </tr>
<?php
	if ($countserror > '') { ?>
	<tr>
		<td colspan="2" style="color:#F00; padding-bottom:5px; text-align: center">
        	<b><?php echo $countserror;?></b>
        </td>
	</tr><?php
} ?>

    <tr>
        <td style="text-align:right; padding-right:50px; padding-top:10px; font-size:80%">
        	<input type="text" id="calcfld" name="calcfld" class="inpBlue" 
        		style="height:10px; width:10px" value="" readonly />
        	&nbsp;= Calculated value that cannot be edited.
        </td>
        <td style="text-align:left; padding-left:50px; padding-top:10px; font-size:80%">
        	<input type="text" id="calcfld" name="calcfld" class="inpBlue" 
        		style="height:10px; width:10px; background-color:yellow" 
        		value="" readonly />
        	&nbsp;= Invalid value that must be corrected.
        </td>
	</tr>

</table>

<table style="width:99%; border-spacing:2px; padding: 1px">
    <tr>
        <td style="width:10px; height:10px">&nbsp;</td>
        <td style="width:10px; height:10px">&nbsp;</td>
        <td style="width:420px;height:10px">&nbsp;</td>
        <td style="width:50px; height:10px">&nbsp;</td>
        <td style="width:50px; height:10px">&nbsp;</td>
        <td style="width:50px; height:10px">&nbsp;</td>
        <td style="width:500px;height:10px">&nbsp;</td>
    </tr>
    <tr>
    	<td class="adiblue" colspan="7" style="text-align:center; padding-bottom:5px">
    		<b><i>The values entered here should reflect the homes/units/lots in all phases for this specific association <u>only</u>.</i></b>
    	</td>
    </tr>
    <tr>
        <th colspan="3" style="padding-top:5px">
            Home/Unit Counts for This Association
        </th>
        <td style="font-size:smaller; text-align:right; padding-right:6px; padding-bottom:2px; vertical-align:bottom"><b>Residential</b></td>
        <td style="text-align: right; font-size: smaller; padding-right:6px; padding-bottom:2px; vertical-align:bottom">
        	<b>Non-Res</b>
        </td>
        <td style="text-align: right; font-size: smaller; padding-right:8px; padding-bottom:2px; vertical-align:bottom">
        	<b>Total</b>
        </td>
        <td>&nbsp;</td>
  	</tr>
    <tr>
        <td>&nbsp;</td>
		<td colspan="2">Total Planned Homes/Units at Buildout:</td>
        <td style="text-align: right">
            <input type="text" name="ca_units_planned_res" id="ca_units_planned_res" 
            size="4" class="inpWhite" style="font-weight:bold" onchange="Units('planres')"
            value="<?php echo NumberPrint($ca_units_planned_res, 0, "Y");?>" />
        </td>
        <td style="text-align: right">
            <input type="text" name="ca_units_planned_non" id="ca_units_planned_non" 
            size="4" class="inpWhite" style="font-weight:bold" onchange="Units('plannon')"
            value="<?php echo NumberPrint($ca_units_planned_non, 0, "Y");?>" />
        </td>
        <td style="text-align: right">
            <input type="text" name="ca_units_planned" id="ca_units_planned" size="4" 
            class="inpBlue" readonly
            onfocus="FocusMove('ca_units_completed')"
            value="<?php echo NumberPrint($ca_units_planned, 0, "Y");?>" />
        </td>
        <td>&nbsp;</td>
    </tr>
    <tr>
        <td>&nbsp;</td>
      	<td colspan="2">Planned But Not Yet Completed:</td>
        <td style="text-align: right">
            <input class="inpBlue" readonly
            type="text" name="future_units_res" id="future_units_res" 
            onfocus="FocusMove('ca_units_completed')"
            size="4" style="font-weight:bold" value="<?php 
            	echo NumberPrint($ca_units_planned_res - $ca_units_completed_res, 0, "Y");?>" />
        </td>
        <td style="text-align: right">
            <input class="inpBlue" readonly
            type="text" name="future_units_non" id="future_units_non" 
            onfocus="FocusMove('ca_units_completed')"
            size="4" style="font-weight:bold" value="<?php 
            	echo NumberPrint($ca_units_planned_non - $ca_units_completed_non, 0, "Y");?>" />
        </td>
        <td style="text-align: right">
            <input type="text" name="future_units" id="future_units" size="4" 
            class="inpBlue" readonly 
            onfocus="FocusMove('ca_units_completed')"
            value="<?php echo NumberPrint($ca_units_planned - $ca_units_completed, 0, "Y");?>" />
        </td>
        <td>&nbsp;</td>
    </tr>

    <tr>
        <td>&nbsp;</td>
      	<td colspan="2">Completed Homes/Units:</td>
        <td style="text-align: right">
            <input type="text" name="ca_units_completed_res" id="ca_units_completed_res" 
            size="4" class="inpWhite" style="font-weight:bold" onchange="Units('compres')"
            value="<?php echo NumberPrint($ca_units_completed_res, 0, "Y");?>" />
        </td>
        <td style="text-align: right">
            <input type="text" name="ca_units_completed_non" id="ca_units_completed_non" 
            size="4" class="inpWhite" style="font-weight:bold" onchange="Units('compnon')"
            value="<?php echo NumberPrint($ca_units_completed_non, 0, "Y");?>" />
        </td>
        <td style="text-align: right">
            <input type="text" name="ca_units_completed" id="ca_units_completed" size="4" 
            class="inpBlue" readonly 
            onfocus="FocusMove('ca_units_conveyed')"
            value="<?php echo NumberPrint($ca_units_completed, 0, "Y");?>" />
        </td>
        <td style="padding-left:20px; font-size:80%">
        	<a href="javascript:ShowHomes()">Go to Homes list.</a>
        </td>
    </tr>
    
    <tr id="CountsOff">
    	<td colspan="3">&nbsp;</td>
    	<td colspan="4" style="font-size:80%; color:red; font-weight:bold">
	    	There are <?php
  			if ($active_homes == 0) {
  				echo 'no'; 
			} else {
				if ($active_homes < $ca_units_completed) echo 'only ';
				echo number_format($active_homes);
			}?> active homes/units/lots in ResaleDocPro.
    	</td>
    </tr>
    
    <tr>
    	<th colspan="7">Completed Homes/Units</th>
    </tr>
    <tr>
        <td>&nbsp;</td>
      	<td colspan="2">
        	Conveyed to an Owner:<br>
        	<span class="infoNote">
        		Include any &quot;developer owned but rented&quot; homes in this value.
        	</span>
      	</td>
        <td style="text-align: right">
            <input type="text" name="ca_units_conveyed_res" id="ca_units_conveyed_res" 
            size="4" class="inpWhite" style="font-weight:bold" onchange="Units('convres')"
            value="<?php echo NumberPrint($ca_units_conveyed_res, 0, "Y");?>" />
        </td>
        <td style="text-align: right">
            <input type="text" name="ca_units_conveyed_non" id="ca_units_conveyed_non" 
            size="4" class="inpWhite" style="font-weight:bold" onchange="Units('convnon')"
            value="<?php echo NumberPrint($ca_units_conveyed_non, 0, "Y");?>" />
        </td>
        <td style="text-align: right">
            <input type="text" name="ca_units_conveyed" id="ca_units_conveyed" size="4" 
            class="inpBlue" readonly 
            onfocus="FocusMove('ca_units_owner')"
            value="<?php echo NumberPrint($ca_units_conveyed, 0, "Y");?>" />
        </td>
        <td>&nbsp;</td>
    </tr>
    <tr>
        <td>&nbsp;</td>
		<td colspan="2">Not Conveyed - Still Developer Owned:<br>
			<span class="infoNote">
				Finished homes/units that have never been transferred to an owner.
			</span>
		</td>
        <td style="text-align: right">
            <input type="text" name="ca_units_declarant_res" id="ca_units_declarant_res" 
            size="4" class="inpBlue" readonly 
            onfocus="FocusMove('ca_units_owner')"
            value="<?php echo NumberPrint($ca_units_declarant_res, 0, "Y");?>" />
        </td>
        <td style="text-align: right">
            <input type="text" name="ca_units_declarant_non" id="ca_units_declarant_non" 
            size="4" class="inpBlue" readonly
            onfocus="FocusMove('ca_units_owner')"
            value="<?php echo NumberPrint($ca_units_declarant_non, 0, "Y");?>" />
        </td>
        <td style="text-align: right">
            <input type="text" name="ca_units_declarant" id="ca_units_declarant" size="4" 
            class="inpBlue" readonly 
            onfocus="FocusMove('ca_units_owner')"
            value="<?php echo NumberPrint($ca_units_declarant, 0, "Y");?>" />
        </td>
        <td></td>
    </tr>
    <tr>
    	<th colspan="3"><a id="owner_occupancy"></a>Conveyed Homes/Units</th>
        <td class="adiblue" colspan="5" style="vertical-align:bottom; padding-bottom:2px; font-size: 80%">
        	Enter the totals on the top line first, then adjust the breakdowns as necessary.
        </td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
      	<td colspan="2" style="height: 25px"><b>Occupied by the Owner:</b></td>
        <td style="text-align: right">
            <input type="text" name="ca_units_owner_res" id="ca_units_owner_res" 
            size="4" class="inpWhite" style="font-weight:bold" onchange="Units('ownrres')" 
            value="<?php echo NumberPrint($ca_units_owner_res, 0, "Y");?>" />
        </td>
        <td style="text-align: right">
            <input type="text" name="ca_units_owner_non" id="ca_units_owner_non" 
            size="4" class="inpWhite" style="font-weight:bold" onchange="Units('ownrnon')"
            value="<?php echo NumberPrint($ca_units_owner_non, 0, "Y");?>" />
        </td>
        <td style="text-align: right">
            <input type="text" name="ca_units_owner" id="ca_units_owner" size="4" 
            class="inpBlue" readonly 
            onfocus="document.getElementById('ca_units_primary').select()"
            value="<?php echo NumberPrint($ca_units_owner, 0, "Y");?>" />
        </td>
        <td>&nbsp;</td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
  		<td>
            Primary Residences:<br>
        </td>
        <td style="text-align: right">
            <input type="text" name="ca_units_primary" id="ca_units_primary" size="2"
            class="inpWhite" onchange="Units('primary')" 
            value="<?php echo NumberPrint($ca_units_primary, 0, "Y");?>" />
        </td>
        <td colspan="3" class="smallnote">
        	Owner residing at least 6 months per year and home is never rented.
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
  		<td>
            Second Homes:<br>
        </td>
        <td style="text-align: right">
            <input type="text" name="ca_units_secondary" id="ca_units_secondary" 
            size="2" class="inpWhite" onchange="Units('secondary')" 
            value="<?php echo NumberPrint($ca_units_secondary, 0, "Y");?>" />
        </td>
        <td colspan="3" class="smallnote">
        	Owner residing less than 6 months per year but home is never rented.
        </td>
    </tr>

    <tr>
    	<td colspan="3">&nbsp;</td>
        <td class="adiblue" colspan="5" style="padding-top:5px; padding-bottom:2px; font-size: 80%">
        	Enter the totals on the top line first, then adjust the breakdowns as necessary.
        </td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
		<td colspan="2">
			<b>Not Owner Occupied:</b>
			<span class="infoNote">(&quot;Investor&quot; homes/units.)</span>
		</td>
        <td style="text-align: right">
            <input type="text" name="ca_units_investor_res" id="ca_units_investor_res" 
                size="4" class="inpWhite" style="font-weight:bold" onchange="Units('invres')"
                value="<?php echo NumberPrint($ca_units_investor_res, 0, "Y");?>" />
        </td>
        <td style="text-align: right">
            <input type="text" name="ca_units_investor_non" id="ca_units_investor_non" 
                size="4" class="inpWhite" style="font-weight:bold" onchange="Units('invnon')" 
                value="<?php echo NumberPrint($ca_units_investor_non, 0, "Y");?>" />
        </td>
        <td style="text-align: right">
            <input type="text" name="ca_units_investor" id="ca_units_investor" size="4" 
            class="inpBlue" readonly 
            onfocus="FocusMove('ca_units_owner_rented')"
            value="<?php echo NumberPrint($ca_units_investor, 0, "Y");?>" />
        </td>
        <td class="smallnote"></td>
    </tr>

    <tr>
        <td colspan="2">&nbsp;</td>
      	<td>Rented/Leased by individual Owner
      		<span class="smallnote"><br>&ensp;Excepting those listed below.</span>
      	</td>
        <td style="text-align: right">
            <input type="text" name="ca_units_owner_rented_res" id="ca_units_owner_rented_res" 
                size="2" class="inpWhite" onchange="Units('rentres')" 
                value="<?php echo NumberPrint($ca_units_owner_rented_res, 0, "Y");?>" />
        </td>
        <td style="text-align: right">
            <input type="text" name="ca_units_owner_rented_non" id="ca_units_owner_rented_non" 
                size="2" class="inpWhite" onchange="Units('rentnon')"
                value="<?php echo NumberPrint($ca_units_owner_rented_non, 0, "Y");?>" />
        </td>
        <td style="text-align: right">
            <input type="text" name="ca_units_owner_rented" id="ca_units_owner_rented" size="2" 
            class="inpBlue" readonly 
            onfocus="FocusMove('ca_units_assn_owned')"
            value="<?php echo NumberPrint($ca_units_owner_rented, 0, "Y");?>" />
        </td>
        <td>&nbsp;</td>
    </tr>

    <tr>
        <td colspan="2">&nbsp;</td>
      	<td>Owned by the Association:</td>
        <td style="text-align: right">
            <input type="text" name="ca_units_assn_owned_res" id="ca_units_assn_owned_res" 
                size="2" class="inpWhite" onchange="Units('assnres')" 
                value="<?php echo NumberPrint($ca_units_assn_owned_res, 0, "Y");?>" />
        </td>
        <td style="text-align: right">
            <input type="text" name="ca_units_assn_owned_non" id="ca_units_assn_owned_non" 
                size="2" class="inpWhite" onchange="Units('assnnon')"
                value="<?php echo NumberPrint($ca_units_assn_owned_non, 0, "Y");?>" />
        </td>
        <td style="text-align: right">
            <input type="text" name="ca_units_assn_owned" id="ca_units_assn_owned" size="2" 
            class="inpBlue" readonly 
            onfocus="FocusMove('ca_units_reo')"
            value="<?php echo NumberPrint($ca_units_assn_owned, 0, "Y");?>" />
        </td>
        <td>&nbsp;</td>
    </tr>

    <tr>
        <td colspan="2">&nbsp;</td>
      	<td>REO - Bank Owned:</td>
        <td style="text-align: right">
            <input type="text" name="ca_units_reo_res" id="ca_units_reo_res" 
                size="2" class="inpWhite" onchange="Units('reores')" 
                value="<?php echo NumberPrint($ca_units_reo_res, 0, "Y");?>" />
        </td>
        <td style="text-align: right">
            <input type="text" name="ca_units_reo_non" id="ca_units_reo_non" 
                size="2" class="inpWhite" onchange="Units('reonon')"
                value="<?php echo NumberPrint($ca_units_reo_non, 0, "Y");?>" />
        </td>
        <td style="text-align: right">
            <input type="text" name="ca_units_reo" id="ca_units_reo" size="2" 
            class="inpBlue" readonly 
            onfocus="FocusMove('ca_units_nonprofit')"
            value="<?php echo NumberPrint($ca_units_reo, 0, "Y");?>" />
        </td>
        <td>&nbsp;</td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
  		<td>
            Owned by declarant but occupied at some point in time.
        </td>
        <td style="text-align: right">
            <input type="text" name="ca_units_declarant_rented_res" 
                id="ca_units_declarant_rented_res" size="2" class="inpWhite"
                onchange="Units('decres')" 
                value="<?php echo NumberPrint($ca_units_declarant_rented_res, 0, "Y");?>" />
        </td>
        <td style="text-align: right">
            <input type="text" name="ca_units_declarant_rented_non" 
                id="ca_units_declarant_rented_non" size="2" class="inpWhite"
                onchange="Units('decnon')"
                value="<?php echo NumberPrint($ca_units_declarant_rented_non, 0, "Y");?>" />
        </td>
        <td style="text-align: right">
            <input type="text" name="ca_units_declarant_rented" 
            id="ca_units_declarant_rented" size="2" 
            class="inpBlue" readonly 
            onfocus="document.getElementById('ca_units_vacant').select()"
            value="<?php echo NumberPrint($ca_units_declarant_rented, 0, "Y");?>" />
        </td>
        <td>&nbsp;</td>
    </tr>                

    <tr>
        <td colspan="2">&nbsp;</td>
      	<td>
      		Exempt Homes/Units:<br>
      		<span class="adiblue" style="font-size:85%">
      		"Exempt" homes/units are those that are:
      		<ul style="margin-top:2px;margin-bottom:2px">
      			<li>Controlled by or owned by a non-profit entity for the prupose of providing affordable housing,</li>
    			<li>Held in affordable housing programs (including units subject to non-eviction rent regulation codes),</li>
    			<li>Held by higher-education institutions for a workplace housing program.</li>
    		</ul>
    		Do <b><u>not</u></b> include any homes/units that are occupied by the owner.
    		</span>
      	</td>
        <td style="text-align: right; vertical-align:top">
            <input type="text" name="ca_units_nonprofit_res" id="ca_units_nonprofit_res" 
                size="2" class="inpWhite" onchange="Units('nonres')"  
                value="<?php echo NumberPrint($ca_units_nonprofit_res, 0, "Y");?>" />
        </td>
        <td style="text-align: right; vertical-align:top">
            <input type="text" name="ca_units_nonprofit_non" id="ca_units_nonprofit_non" 
                size="2" class="inpWhite" onchange="Units('nonnon')"
                value="<?php echo NumberPrint($ca_units_nonprofit_non, 0, "Y");?>" />
        </td>
        <td style="text-align: right; vertical-align:top">
            <input type="text" name="ca_units_nonprofit" id="ca_units_nonprofit" size="2" 
            class="inpBlue" readonly 
            onfocus="FocusMove('ca_units_declarant_rented')"
            value="<?php echo NumberPrint($ca_units_nonprofit, 0, "Y");?>" />
        </td>
        <td style="padding-left:15px;font-size:80%;color:red; vertical-align:top">
        	Units in these categories are treated differently<br>
        	 by Fannie Mae when underwriting loans.
        </td>
    </tr>
    <tr><td colspan="7" style="height: 10px"></td></tr>
    <tr id="occupancyGood" style="vertical-align: middle">
        <td>&nbsp;</td>
        <td colspan="2"><b>Calculated owner occupancy:</b></td>
        <td style="text-align: right">
        	<input type="text" id="ca_units_owner_occupancy" name="ca_units_owner_occupancy" size="4"
            class="inpBlue" readonly 
            onfocus="document.getElementById('ca_units_sq_ft_total').select()"
            value="<?php echo number_format($ca_units_owner_occupancy, 2);?>" />
        </td>
        <td><span style="font-size: larger">%</span></td>
        <td class="smallnote" colspan="2">Owner Occupied divided by Total Conveyed<br>
            (Only applies to Residential homes/units.)
        </td>
    </tr>
	<tr id="occupancyBad">
        <td>&nbsp;</td>
        <td colspan="2">Owner occupancy:</td>
		<td colspan="4"><span style="color: #FF0000"><b>(Cannot calculate.)</b></span></td>
    </tr>    	

    <tr id="commercialInfo">
        <th colspan="7">Non-Residential Space
        	<span style="font-size:80%; padding-left:20px">(Both conveyed and not conveyed.)</span></th>
    </tr>
    <tr>
        <td colspan="7" class="adiblue" style="font-size:80%; padding-left:20px; padding-top:5px; padding-bottom:5px">
        Per Fannie Mae, non-residential square footage includes:
        <ul style="margin-top:0px; margin-bottom:2px">
	        <li>retail and commercial space</li>
	        <li>space that is non-residential in nature and owned by a private individual or entity outside of the HOA structure.</li>
        </ul>
        Examples include, but are not limited to:
        <ul style="margin-top:0px; margin-bottom:2px">
        	<li>rental apartments,</li>
        	<li>hotels,</li>
        	<li>restaurants, and</li>
        	<li>private membership-based fitness facilities.</li>
        </ul>
        Do not include amenities that are:
        <ul style="margin-top:0px; margin-bottom:2px">
        	<li>residential in nature;</li>
        	<li>designated for the exclusive use of the residential unit owners, such as, but not limited to, a fitness facility, pool, community room, and laundry facility; and</li>
        	<li>owned by the unit owners or HOA.</li>
        </ul>
        Do not include:
        <ul style="margin-top:0px; margin-bottom:2px">
        	<li>Square footage of commercially-owned or operated parking facilities.</li>
        </ul>
        For details, see page 633 of the <a href="https://www.fanniemae.com/content/guide/sel060518.pdf#page=653">Fannie Mae Selling Guide</a>.
 
    </tr>
    <tr>
    	<td>&nbsp;</td>
      	<td colspan="2" style="height: 25px">
        	Total Square Footage of Association:
      	</td>
        <td style="text-align:right">
            <input type="text" name="ca_units_sq_ft_total" id="ca_units_sq_ft_total" 
            size="8" style="text-align:right" onchange="ChangedNonResidentialSqFt('total')" 
            value="<?php echo NumberPrint($ca_units_sq_ft_total, 0, "Y");?>" />
        </td>
        <td colspan="3" id="mixed_use_message" class="smallnote" colspan="3">
            &nbsp;
        </td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
      	<td colspan="2" style="height: 25px">
        	Non-Residential Square Footage of Association:
      	</td>
        <td style="text-align:right">
            <input type="text" name="ca_units_sq_ft_non" id="ca_units_sq_ft_non" 
            size="8" style="text-align:right" onchange="ChangedNonResidentialSqFt('non')" 
            value="<?php echo NumberPrint($ca_units_sq_ft_non, 0, "Y");?>" />
        </td>
        <td colspan="3" style="font-size:80%; color:red; font-weight:bold; padding-left:10px">
            Do <u>NOT</u> include commercially owned or operated parking square footage in this number.
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="height: 25px">
        	Percentage of square footage devoted to non-residential use:
        </td>
        <td id="non_res_pct_col" style="text-align:right">
        	<input type="text" id="ca_units_pct_non_residential" name="ca_units_pct_non_residential" 
        	style="text-align:right" size="4" class="inpBlue" readonly 
            onfocus="document.getElementById('ca_units_vacant').select()"
            value="<?php echo number_format($ca_units_pct_non_residential, 2);?>" />
        </td>
        <td id="non_res_no_pct">(n/a)</td>
        <td id="non_res_pct_sign">%</td>
        <td colspan="2" id="badPctSqFt" style="color:red; padding-left:10px; display:none">
        	<b>(Cannot Calculate)</b>
        </td>
    </tr>

    <tr>
    	<td>&nbsp;</td>
      	<td colspan="2" style="height: 25px">
        	On what floor(s) is the commercial space located?
      	</td>
        <td colspan="4">
            <input type="text" name="ca_units_floors_non" id="ca_units_floors_non" 
            size="30" onchange="Changed()" 
            value="<?php echo $ca_units_floors_non;?>" />
        </td>
    </tr>
    
    <tr>
        <th colspan="7">Other Information</th>
    </tr>

    <tr>
    	<td>&nbsp;</td>
      	<td colspan="2" style="height: 25px">
        	Number of Off-Site Mailing Addresses:
      	</td>
        <td>
            <input type="text" name="ca_units_off_site_mail" id="ca_units_off_site_mail" 
            size="4" style="text-align:right" onchange="Changed()" 
            value="<?php echo NumberPrint($ca_units_off_site_mail, 0, "Y");?>" />
        </td>
        <td class="smallnote" colspan="3">
            &nbsp;
        </td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
      	<td colspan="2" style="height: 25px">
        	Vacant Homes/Units:
      	</td>
        <td>
            <input type="text" name="ca_units_vacant" id="ca_units_vacant" 
            size="4" style="text-align:right" onchange="Changed()" 
            value="<?php echo NumberPrint($ca_units_vacant, 0, "Y");?>" />
        </td>
        <td class="smallnote" colspan="3">
            Do not include homes/units still owned by Declarant.
        </td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
        <td colspan="2" style="height: 25px"><u>Total</u> number of Homes/Units that are Affordable Housing, including both owner-occupied and investor-owned:</td>
        <td>
            <input type="text" name="ca_units_affordable" id="ca_units_affordable" 
            size="4" style="text-align:right" onchange="ChangedAffordable()" 
            value="<?php echo NumberPrint($ca_units_affordable, 0, "Y");?>" />
        </td>
        <td class="smallnote" colspan="3">
            If any, be sure that uploaded documents include the agreement and a list of the units.
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="height: 25px">Number of Homes/Units that are Rent-Stabilized:</td>
        <td>
            <input type="text" name="ca_units_stabilized" id="ca_units_stabilized" size="4" 
            style="text-align:right" onchange="ChangedStabilized()" 
            value="<?php echo NumberPrint($ca_units_stabilized, 0, "Y");?>" />
        </td>
        <td class="smallnote" colspan="3">
            If any, be sure that uploaded documents include the details and a list of the units.
            <a id="single_entity"></a>
        </td>
    </tr>
    <tr>
        <th colspan="7">Single-Entity Ownership</th>
    </tr>
    <tr>
     	<td>&nbsp;</td>
   		<td colspan="7" class="adiblue" style="font-size:80%">
			"Single-Entity Ownership" is Fannie Mae's term for multiple homes/units owned by the same person.    	<ul style="margin-top:0px; margin-bottom:10px">
    		<li><b>Completed units still owned by the developer, but never occupied, should <u>not</u> be counted when answering this question.</b></li>
    			<li>We now only require the maximum number of units owned by any single person or entity, and</li>
    			<li>A list of any persons/entities owning more than one unit.<ul>
   					<li><b><i>We recommend that you <u>not</u> reveal the owners' names in the list.</i></b></li>
   					<li>Simply list them as "Owner 1 - 8 units, Owner 2 - 3 units", or "One person owns 2 units."  This helps to maintain the owners' privacy.</li>
    			<li>Instead of typing in the list on this page, you may find it easier to upload a document. If so, click the link below.</li></ul>
    		</ul>
    	</td>
    </tr>
	
	<tr>
		<td>&nbsp;</td>
		<td colspan="2" style="padding-right:5x">
			What is the maximum number of units owned by any single person or entity <b><i>other than the developer</i></b>?
		</td>
		<td colspan="4">
			<input type="text" name="ca_units_max_owned" id="ca_units_max_owned" onchange="ChangedMaxOwned()" 
				size="5" value="<?php echo $ca_units_max_owned;?>" />
			<span id="noneconveyed" class="adiblue" style="padding-left:20px; font-size:80%;
				display:none">
				(No units have been conveyed.)
			</span>
			<span id="maxunknown" style="padding-left:20px">
				<input type="checkbox" name="max_unknown" id="max_unknown" 
					onclick="ChangedMaxUnknown()" />&nbsp;(Unknown)
			</span>
		</td>
	</tr>
	
    <tr id="multipleOwnedRow" style="display:none">
        <td>&nbsp;</td>
        <td colspan="2" style="padding-top:5px">Does any single person or entity own more than one home/unit?</td>
        <td id="units_multiple" colspan="4" style="padding-top:5px">
             <input type="radio" name="ca_units_multiple_owned" id="ca_units_multiple_owned" 
             value="Y" onclick="ChangedMultiOwner()" <?php 
			 if ($ca_units_multiple_owned == "Y") echo "checked ";?>/>Yes 
              
             <input type="radio" name="ca_units_multiple_owned" id="ca_units_multiple_owned" 
             value="N" onclick="ChangedMultiOwner()" <?php 
			 if ($ca_units_multiple_owned == "N") echo "checked ";?>/>No
			 
             <input type="radio" name="ca_units_multiple_owned" id="ca_units_multiple_owned" 
             value="S" onclick="ChangedMultiOwner()" <?php 
			 if ($ca_units_multiple_owned == "S") echo "checked ";?>/>See included document.
			 
             <input type="radio" name="ca_units_multiple_owned" id="ca_units_multiple_owned" 
             value="U" onclick="ChangedMultiOwner()" <?php 
			 if ($ca_units_multiple_owned == "U") echo "checked ";?>/>(Unknown)
        </td>
    </tr>
    <tr id="MultipleOwnedTextRow" style="vertical-align:top; padding-top:2px">
        <td colspan="2">&nbsp;</td>
        <td style="vertical-align:top; line-height:150%">
        	List the owners/entities and number of units owned.<br>
        	<span id="doclinks1">
				<a href="javascript:ViewUpload('multiple_owned')">View Document</a>
				&emsp;<a href="javascript: SubmitIt('editdoc')">Update Document</a>
				&emsp;<a href="javascript: SubmitIt('dropdoc')">Remove Document</a>
			</span>
			<span id="doclinks2">
				<b>Document is missing!</b>
				&emsp;<a href="javascript: SubmitIt('editdoc')">Upload Document</a>
			</span>
			<span id="doclinks3">
				<a href="javascript: WillUpload('multiple_owned')">Add List Document.</a>
			</span>
		</td>
        <td colspan="4" style="vertical-align:top; padding-top:2px">
			<textarea name="ca_units_multiple_owned_text" id="ca_units_multiple_owned_text" rows="3" cols="48"
            onchange="ChangedMultiOwnerText()"><?php echo $ca_units_multiple_owned_text;?></textarea>
        </td>
    </tr>

    <tr id="percent10Row" style="display:none">
        <td>&nbsp;</td>
        <td colspan="2" style="padding-top:10px">Does any single person or entity own 10% or more of the homes/units?</td>
        <td id="units_10_percent" colspan="4" style="padding-top:10px">
             <input type="radio" name="ca_units_10_percent" id="ca_units_10_percent" 
             value="Y" onclick="ChangedInvestor10()" <?php 
			 if ($ca_units_10_percent == "Y") echo "checked ";?>/>Yes 
              
             <input type="radio" name="ca_units_10_percent" id="ca_units_10_percent" 
             value="N" onclick="ChangedInvestor10()" <?php 
			 if ($ca_units_10_percent == "N") echo "checked ";?>/>No
              
             <input type="radio" name="ca_units_10_percent" id="ca_units_10_percent" 
             value="S" onclick="ChangedInvestor10()" <?php 
			 if ($ca_units_10_percent == "S") echo "checked ";?>/>See included document.
              
             <input type="radio" name="ca_units_10_percent" id="ca_units_10_percent" 
             value="U" onclick="ChangedInvestor10()" <?php 
			 if ($ca_units_10_percent == "U") echo "checked ";?>/>(Unknown)
        </td>
    </tr>
    <tr id="percent10text"style="display:none; vertical-align:top; padding-top:2px">
        <td colspan="2">&nbsp;</td>
        <td style="vertical-align:top; line-height:150%">
        	If so, list the owner entities and percentages owned.<br><?php
        		if ($list_10percent > '') { ?>
        			<a href="javascript: ViewUpload('10_percent')">View Uploaded Document</a><?php
        		} else { ?>	
					<a href="javascript: WillUpload('10_percent')">I will upload a document.</a><?php
				} ?>
		</td>
        <td colspan="4" style="vertical-align:top; padding-top:2px">
			<textarea name="ca_units_10_percent_text" id="ca_units_10_percent_text" rows="3" cols="48"
            onchange="ChangedInvestor10Text()"><?php echo $ca_units_10_percent_text;?></textarea>
        </td>
    </tr>
	<tr><td colspan="3"><a id="assessments"></a></td></tr>
    <tr>
    	<th colspan="3">Assessments &amp; Fees</th>
		<td class="adiblue" colspan="4" style="font-size:80%; vertical-align:bottom; padding-bottom:2px">
			Click <a href="javascript:Payments()">here</a> to update the payment amounts for all homes in this association.
		</td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">How are regular assessments calculated?</td>
        <td colspan="4">
        	<select name="ca_asmt_how" id="ca_asmt_how" onchange="ChangedAsmtHow()">
        <?php
				if ($ca_asmt_how == '') echo '<option value="" selected="selected">(Select)</option>';
				$ary = array("E"=>"Equal for All", "S"=>"Square Footage", "T"=>"Home/Unit Type", 
					"P"=>"Percentage Ownership", "O"=>"Other");
				OptionsFromArray2($ary, $ca_asmt_how);
		?>
            </select>
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>What is the schedule for regular assessment payments?</td>
        <td colspan="4">
              	<select name="ca_asmt_reg_int" id="ca_asmt_reg_int" onchange="Changed()">
        <?php 
				if (!($ca_asmt_reg_int > '')) echo '<option value="" selected="selected">Select</option>';
				$sql = "SELECT lu_value, lu_text FROM lu_interval "
					 . 'WHERE lu_value <> "1" AND lu_value <> "X" AND lu_value <> "N" '
					 . 'ORDER BY list_order';
				OptionsFromQuery($sql, 0, 1, $ca_asmt_reg_int);
		?>
        	</select>
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Dollar amount of lowest regular assessment payments:</td>
        <td colspan="4">
        	<input type="text" name="ca_asmt_reg_low" id="ca_asmt_reg_low" size="6" 
        	style="text-align:right" onchange="ChangedAsmtRegLow()" 
        	value="<?php echo NumberPrint($ca_asmt_reg_low, 2, "Y");?>" />&nbsp;&nbsp;
            <span class="adiblue" style="font-size: smaller; padding-right:20px">
            	(Cannot be zero.)
            </span>
            <span style="font-size: smaller">
            	<a href="javascript: GetPmt('lowest')">Get Lowest Amount from Homes</a>
            </span>
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Dollar amount of highest regular assessment payment:</td>
        <td colspan="4">
        	<input type="text" name="ca_asmt_reg_high" id="ca_asmt_reg_high" size="6" 
            style="text-align:right" onchange="ChangedNum('ca_asmt_reg_high', 2)"
         	value="<?php echo NumberPrint($ca_asmt_reg_high, 2);?>" />&nbsp;&nbsp;
            <span class="adiblue" style="font-size: smaller; padding-right:20px">
            	(Cannot be zero.)
            </span>
            <span style="font-size: smaller">
            	<a href="javascript: GetPmt('highest')">Get Highest Amount from Homes</a>
            </span>
        </td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
        <td colspan="2">
        	Does the developer pay assessments for the homes/units/lots it still owns?
        </td>
        <td id="asmt_declarant" colspan="4">
             <input type="radio" name="ca_asmt_declarant" id="ca_asmt_declarant" value="Y" onclick="ChangedDevAsmt()" <?php if ($ca_asmt_declarant == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_asmt_declarant" id="ca_asmt_declarant" value="N" onclick="ChangedDevAsmt()" <?php if ($ca_asmt_declarant == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_asmt_declarant" id="ca_asmt_declarant" value="U" onclick="ChangedDevAsmt()" <?php if ($ca_asmt_declarant == "U") echo "checked ";?>/>(unknown)  
             <input type="radio" name="ca_asmt_declarant" id="ca_asmt_declarant" value="A" onclick="ChangedDevAsmt()" <?php if ($ca_asmt_declarant == "A") echo "checked ";?>/>(n/a)  
        </td>
    </tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
        <td>If so, do those fees include contributions to reserves?</td>
        <td id="asmt_declarant_reserves" colspan="4">
             <input type="radio" name="ca_asmt_declarant_reserves" id="ca_asmt_declarant_reserves" value="Y" onclick="Changed()" <?php if ($ca_asmt_declarant_reserves == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_asmt_declarant_reserves" id="ca_asmt_declarant_reserves" value="N" onclick="Changed()" <?php if ($ca_asmt_declarant_reserves == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_asmt_declarant_reserves" id="ca_asmt_declarant_reserves" value="U" onclick="Changed()" <?php if ($ca_asmt_declarant_reserves == "U") echo "checked ";?>/>(unknown)  
             <input type="radio" name="ca_asmt_declarant_reserves" id="ca_asmt_declarant_reserves" value="A" onclick="Changed()" <?php if ($ca_asmt_declarant_reserves == "A") echo "checked ";?>/>(n/a)  
        </td>
    </tr>
    
    <tr>
        <td style="vertical-align:top">&nbsp;</td>
        <td colspan="6" style="padding-top:10px">
	       	<span class="adiblue"><b>Notes and descriptions of fees required of the owners that are <u>not</u> inlcuded in the reqular assessment for this association:</b></span>
	       	<ul style="margin-top:5px; margin-bottom:5px; padding-left:20px">
	       		<li>Special Cases:&nbsp;&nbsp;Include notes below about any fees paid only by certain homes/units, or those reduced for developers/builders.</li>
	       		<li>Recreation Fees:&nbsp;&nbsp;Show below only if not paid to a separate <?php if($ca_relationship == "S") echo "master/";?>recreation association.</li>
		       	<li>Association-provided utilities/services. If they <u>are</u> included in the regular assessments, enter them on page <a href="javascript: Settings('CA2')">CA Settings 2</a>.</li>
		       	<li>If insurance is billed separately from assessments, note that below and flag accordingly on <a href="javascript: Settings('CA7')">CA Settings 7</a>.</li>
	       	<li>Do <b><u>not</u></b> include any of the following payments below. Instead, set them up on the pages indicated:
	       	<ul style="margin-top:0px; margin-bottom:0px; padding-left:20px">
	       	<li>Special Assessments:&nbsp;&nbsp;Set up on <a href="javascript: Settings('CA6')">CA Settings 6</a>.</li>
	       	<?php if ($ca_relationship == "S") { ?>
		       		<li>Master Association:&nbsp;&nbsp;Set up on 
		       		<a href="javascript: Settings('CA1')">CA Settings 1</a> and <a href="javascript: Settings('CA6')">CA Settings 6</a>.</li><?php
       		} ?>
		       		<li>Other Associations:&nbsp;&nbsp;Set up on page <a href="javascript: Settings('CA1')">CA Settings 1</a>.</li>
		       		<li>Parking Fees:&nbsp;&nbsp;If not included in regular assessment, flag accordingly on page <a href="javascript: Settings('CA2')">CA Settings 2</a>.</li>
		       		<li>One-Time Fees from Buyer/Seller:&nbsp;&nbsp;Enter Move-In/Out Fees, Capital Contributions, etc., on page <a href="javascript: Settings('CA8')">CA Settings 8</a>.</li>
	       		</ul></li> 
	       		<li>If nothing applies, 
<a href="javascript: document.getElementById('ca_asmt_other_desc').value='(none)'; Changed()">set to '(none)'</a>.
				</li>      	
		    </ul>
       	</td>
    </tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
        <td colspan="4" style="vertical-align:top">
			<textarea name="ca_asmt_other_desc" id="ca_asmt_other_desc" rows="4" cols="80"
            onchange="ChangedOtherFees()"><?php echo $ca_asmt_other_desc;?></textarea>
        </td>
        <td>&nbsp;</td>
    </tr>

    <tr><th colspan="7">Late Fees</th></tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">How are late fees calculated?</td>
        <td colspan="4">
        	<select name="ca_late_type" id="ca_late_type" onchange="ChangedLate()" >
        <?php 
			if ($ca_late_type == "") echo '<option value="" selected="selected">Select</option>';
			$sql = "SELECT lu_value, lu_text FROM lu_late_charge ORDER BY list_order";
			OptionsFromQuery($sql, 0, 1, $ca_late_type);
		?>
        	</select>
        </td>
    </tr>
    <tr id="latePct">
        <td colspan="2">&nbsp;</td>
        <td>Late charge percentage:</td>
        <td colspan="4">
        	<input type="text" name="ca_late_percent" id="ca_late_percent" size="4" 
            style="text-align:right" onchange="ChangedNum('ca_late_percent', 3)" 
            value="<?php echo NumberPrint($ca_late_percent, 3, "Y");?>" />&nbsp;% of payment amount
        </td>
    </tr>
    <tr id="lateFixed">
        <td colspan="2">&nbsp;</td>
        <td>Fixed late fee:</td>
        <td colspan="4">
        	<input type="text" name="ca_late_fixed" id="ca_late_fixed" size="4" 
            style="text-align:right" onchange="ChangedNum('ca_late_fixed', 2)" 
            value="<?php echo NumberPrint($ca_late_fixed, 2, "Y");?>" />
        </td>
    </tr>
    <tr id="lateDays">
        <td>&nbsp;</td>
        <td colspan="2">Number of days after due date when late fee is applied:</td>
        <td colspan="4">
        	<input type="text" name="ca_late_days" id="ca_late_days" size="4" 
        	style="text-align:right" onchange="ChangedNum('ca_late_days', 0)" 
            value="<?php echo NumberPrint($ca_late_days, 0, "Y");?>" />
        </td>
    </tr>
    <tr id="lateMin">
        <td>&nbsp;</td>
        <td colspan="2">Minimum dollar amount of late charge:</td>
        <td colspan="4">
        	<input type="text" name="ca_late_min" id="ca_late_min" size="4" 
            style="text-align:right" onchange="ChangedNum('ca_late_min', 2)" 
            value="<?php echo NumberPrint($ca_late_min, 2, "Y");?>" />
        </td>
    </tr>
    <tr id="lateMax">
        <td>&nbsp;</td>
        <td colspan="2">Maximum dollar amount of late charge:</td>
        <td colspan="4">
        	<input type="text" name="ca_late_max" id="ca_late_max" size="4" 
            style="text-align:right" onchange="ChangedNum('ca_late_max', 2)" 
            value="<?php echo NumberPrint($ca_late_max, 2, "Y");?>" />&nbsp;&nbsp;
        	<span style="font-size: smaller">(Zero = no maximum.)</span>
        </td>
    </tr>
    <tr id="lateInt">
        <td>&nbsp;</td>
        <td colspan="2">Describe any interest charged on unpaid balances:</td>
        <td colspan="4">
        	<input type="text" name="ca_late_interest" id="ca_late_interest" size="48" 
            onchange="Changed()" value="<?php echo $ca_late_interest;?>" />           
        </td>
    </tr>
    <tr id="lateInt2">
    	<td colspan="2">&nbsp;</td>
        <td colspan="5" style="vertical-align:top">
        	<span style="font-size: smaller">Example: "1% per month after 30 days".&nbsp;&nbsp;If no interest is charged, click <a href="javascript: NoInterest()">here</a>.</span>
        </td>
    </tr>
    <tr><td colspan="7" style="height: 3px"></td></tr>
    <tr id="lateNotes">
        <td>&nbsp;</td>
        <td colspan="2" style="vertical-align:top">
        	Describe any special late charge policies:<span style="font-size: smaller">
            	<br>&nbsp;&nbsp;(Not required. If not blank, item is printed on reports.)</span>
        </td>
        <td colspan="4">
        	<textarea name="ca_late_notes" id="ca_late_notes" rows="2" cols="48" 
            	onchange="ChangedLateNotes()"><?php echo $ca_late_notes;?></textarea> 
        </td>
    </tr>
    <tr>
        <td colspan="7" style="padding-top:10px"><?php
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
		    	onclick="SubmitIt('save')" />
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

// INITIALIZE CONTROLS
	var allowEdits = "<?php echo $canEdit;?>";
	ctlChanged = false;		// this is defined in adiInclude.js
	dfltTxt = '';
	
	// Non-residential
	var nonres = StringToNumber(document.getElementById('ca_units_completed_non').value, 0, "N");
	if (nonres == 0) document.getElementById('ca_units_pct_non_residential').disabled = true;

	// Owner occupancy fields.
	// Note: If there are zero conveyed and zero investor and zero owner, don't flag.
	var bad = "N";
	var ctl = document.getElementById("ca_units_conveyed_res");
	var units = Zero("ca_units_conveyed_res");
	var owner = Zero("ca_units_owner_res");
	
	// To prevent divide by zero error.
	if (units == 0 && owner > 0) {
		ctl.value = "Invalid";
		ctl.style.color = 'red';
		bad = "Y";
	} else {
		ctl.style.color = 'black';
	}
	
	if (bad == "Y") {
		document.getElementById("occupancyGood").style.display = "none";
	} else {
		document.getElementById("occupancyBad").style.display = "none";
	} 
	
	if (allowEdits == 'Y') {
	// Verify specific use.
		var specuse = "<?php echo $ca_specific_uses;?>";
		var plannedres = StringToNumber(document.getElementById('ca_units_planned_res').value, 0, "N");
		var plannednon = StringToNumber(document.getElementById('ca_units_planned_non').value, 0, "N");
	
		if (!(specuse > '') || specuse == "U") {
			var txt = "The Specific Uses for this association has not been set on Association Settings 1.  This \n"
					+ "must be done before you can edit this page.\n\n"
					+ "Click OK to go to Association Settings 1 or Cancel to remain on this page.";
			if (confirm(txt)) {
				alert("After saving your changes on Settings 1, click Cancel/Back on that page to return here.");
				SubmitIt('CA1');
			} else {
				allowEdits = 'N';
			}
			
		} else if (specuse == "N") {
			if (plannedres > 0) {
				var txt = "The Specific Uses for this association is set to 'Non-Residential', but there are residential units. \n"
						+ "If you click OK, we will take you to Association Settings 1 where you can adjust the Specific Uses.  \n"
						+ "Click Cancel to remain on this page and make corrections to the unit counts."
				if (confirm(txt)) {
					alert("After saving your changes on Settings 1, click Cancel/Back on that page to return here.");
					SubmitIt('CA1');
				}
			} else {
				document.getElementById('ca_units_planned_res').disabled = true;
				document.getElementById('ca_units_completed_res').disabled = true;
				document.getElementById('ca_units_conveyed_res').disabled = true;
				document.getElementById('ca_units_owner_res').disabled = true;
				document.getElementById('ca_units_investor_res').disabled = true;
				document.getElementById('ca_units_owner_rented_res').disabled = true;
				document.getElementById('ca_units_reo_res').disabled = true;
				document.getElementById('ca_units_nonprofit_res').disabled = true;
				document.getElementById('ca_units_declarant_rented_res').disabled = true;
			}
			
		} else if (specuse == "R") {
			if (plannednon > 0) {
				var txt = "The Specific Uses for this association is set to 'Residential', but there are non-residential units. \n"
						+ "If you click OK, we will take you to Association Settings 1 where you can adjust the Specific Uses.  \n"
						+ "Click Cancel to remain on this page and make corrections to the unit counts."
				if (confirm(txt)) {
					alert("After saving your changes on Settings 1, click Cancel/Back on that page to return here.");
					SubmitIt('CA1');
				}
			} else {
				document.getElementById('ca_units_planned_non').disabled = true;
				document.getElementById('ca_units_completed_non').disabled = true;
				document.getElementById('ca_units_conveyed_non').disabled = true;
				document.getElementById('ca_units_owner_non').disabled = true;
				document.getElementById('ca_units_investor_non').disabled = true;
				document.getElementById('ca_units_owner_rented_non').disabled = true;
				document.getElementById('ca_units_assn_owned_non').disabled = true;
				document.getElementById('ca_units_reo_non').disabled = true;
				document.getElementById('ca_units_nonprofit_non').disabled = true;
				document.getElementById('ca_units_declarant_rented_non').disabled = true;
			}
		}
	}
		
	if (allowEdits == 'Y') {
	// Verify initial totals.
		// Residential.
		var con = Zero('ca_units_conveyed_res');
		var res = Zero('ca_units_owner_res');
		var inv = Zero('ca_units_investor_res');
		var cmp = Zero('ca_units_completed_res');
		var con2 = con;
		var res2 = res;
		var inv2 = inv;
		var cmp2 = cmp;
		if (!(con == res + inv)) {
			res2 = con - inv;
			if (res2 < 0) {
				res2 = 0;
				inv2 = con;
			}
		}
		document.getElementById('ca_units_conveyed_res').value = con2;
		document.getElementById('ca_units_owner_res').value = res2;
		document.getElementById('ca_units_investor_res').value = inv2;
		document.getElementById('ca_units_completed_res').value = cmp2;
		if (con == con2 && res == res2 && inv == inv2) {
			// It's OK
		} else {
			Units('ca_units_owner_res');
			ctlChanged = true;
			dfltTxt += " - Adjusted residential owner/investor totals.\n";
		}
			
		// Non-Residential.
		var con = Zero('ca_units_conveyed_non');
		var res = Zero('ca_units_owner_non');
		var inv = Zero('ca_units_investor_non');
		var cmp = Zero('ca_units_completed_non');
		var con2 = con;
		var res2 = res;
		var inv2 = inv;
		var cmp2 = cmp;
		if (!(con == res + inv)) {
			res2 = con - inv;
			if (res2 < 0) {
				res2 = 0;
				inv2 = con;
			}
		}
		document.getElementById('ca_units_conveyed_non').value = con2;
		document.getElementById('ca_units_owner_non').value = res2;
		document.getElementById('ca_units_investor_non').value = inv2;
		document.getElementById('ca_units_completed_non').value = cmp2;
		if (con == con2 && res == res2 && inv == inv2) {
			// It's OK
		} else {
			Units('ca_units_owner_non');
			ctlChanged = true;
			dfltTxt += " - Adjusted non-residential owner/investor totals.\n";
		}

	// Test against homes in database.
		var active = <?php echo $active_homes;?>;
		var completed = Zero("ca_units_completed");
		if (active == completed) document.getElementById('CountsOff').style.display = "none";
					
	// Non-residential.
		var nonres = document.getElementById('ca_units_completed_non').value;
		if (!(nonres > "") || isNaN(nonres)) {
			document.getElementById('ca_units_completed_non').value = "0";
			nonres = 0;
			ctlChanged = true;
			dfltTxt += " - Changed non-residential units completed from blank to zero.\n";
		} else {
			nonres = StringToNumber(document.getElementById('ca_units_completed_non').value, 0, "N");
		}
		
	// Non-residential square footage & percent non-residential.
		var non = document.getElementById('ca_units_sq_ft_non').value;
		var tot = document.getElementById('ca_units_sq_ft_total').value;
		var pct = document.getElementById('ca_units_sq_ft_total').value;
		var flrs = document.getElementById('ca_units_floors_non').value;
		var spuse = document.getElementById('ca_specific_uses').value;
		var nosqft = <?php if ($nosqft) echo 'true'; else echo 'false';?>;
		
		document.getElementById('badPctSqFt').style.display = "none";
		document.getElementById('non_res_pct_col').style.display = "";
		document.getElementById('non_res_no_pct').style.display = "none";
		document.getElementById('non_res_pct_sign').innerHTML = "%";
		document.getElementById('badPctSqFt').style.display = "none";
		
		document.getElementById('ca_units_sq_ft_non').disabled = false;
		document.getElementById('ca_units_sq_ft_total').disabled = false;
		document.getElementById('ca_units_floors_non').disabled = false;
		
		if (spuse == "R") {
			non = 0;
			pct = "0.00";
			flrs = "(n/a)";
			document.getElementById('ca_units_sq_ft_non').disabled = true;
			document.getElementById('ca_units_floors_non').disabled = true;
			document.getElementById('mixed_use_message').innerHTML =
				"(Not required, but helpful.)"
		
		} else if (nosqft) {
			tot = 0;
			non = 0;
			pct = "100.00";
			flrs = "(n/a)";
			document.getElementById('ca_units_sq_ft_total').disabled = true;
			document.getElementById('ca_units_sq_ft_non').disabled = true;
			document.getElementById('ca_units_floors_non').disabled = true;
			document.getElementById('mixed_use_message').innerHTML =
				"This association type has no square footage."
			document.getElementById('non_res_pct_col').style.display = "none";
			document.getElementById('non_res_no_pct').style.display = "";
			document.getElementById('non_res_pct_sign').innerHTML = "";
									
		} else if (spuse == "N") {
			non = tot;
			pct = "100.00";
			flrs = "(n/a)";
			document.getElementById('ca_units_sq_ft_non').disabled = true;
			document.getElementById('ca_units_floors_non').disabled = true;
			document.getElementById('mixed_use_message').innerHTML =
				"The total square footage is required."
			
		} else {
			// spuse = "M"
			non = StringToNumber(non, 0);
			tot = StringToNumber(tot, 0);
			if (non == 0 || tot == 0) {
				pct = "(error)"
				document.getElementById('badPctSqFt').style.display = "";
				dfltTxt += " - We could not calculate the percentage of non-residential space.\n";	
			} else {
				pct = non/tot*100;
				pct = pct.toFixed(2);
				pct = NumFormat(pct, 2);
			}
			non	= NumFormat(non, 0);
			tot = NumFormat(tot, 0);
			document.getElementById('mixed_use_message').innerHTML =
				"These fields are required."
		}

		if (!(tot == document.getElementById('ca_units_sq_ft_total').value)) {
			document.getElementById('ca_units_sq_ft_non').value	= tot;
			ctlChanged = true;
			dfltTxt += " - Set total square footage to '" + tot + "'.\n";
		}
		if (!(non == document.getElementById('ca_units_sq_ft_non').value)) {
			document.getElementById('ca_units_sq_ft_non').value	= non;
			ctlChanged = true;
			dfltTxt += " - Set non-residential square footage to '" + non + "'.\n";
		}
		
		if (!(pct == document.getElementById('ca_units_pct_non_residential').value)) {
			document.getElementById('ca_units_pct_non_residential').value = pct;
			ctlChanged = true;
			if (!(pct == "(error)")) {
				dfltTxt += " - Set percentage non-residential square footage to '" + pct + "'.\n";
			}
		}
		
		if (!(flrs == document.getElementById('ca_units_floors_non').value)) {
			document.getElementById('ca_units_floors_non').value = flrs;
			ctlChanged = true;
			dfltTxt += " - Set non-residential floors to '" + flrs + "'.\n";
		}
		
	// Multiple units owned & 10% or more
	// NOTE: ca_units_multiple_owned, ca_units_10_percent & ca_units_10_percent_text
	//		will be set when record is saved.
		var units = document.getElementById('ca_units_max_owned').value;
		var conveyed = document.getElementById('ca_units_conveyed').value;
		var doc = "<?php echo $listid;?>";
		var listthere = <?php if ($listthere) echo 'true'; else echo 'false';?>;
		var ctl = document.getElementById("ca_units_multiple_owned_text");
		var txt = ctl.value;
		
		var links1 = document.getElementById('doclinks1');
		var links2 = document.getElementById('doclinks2');
		var links3 = document.getElementById('doclinks3');
		
		// hide all document links
		links1.style.display = "none";
		links2.style.display = "none";
		links3.style.display = "none";
		
		document.getElementById('noneconveyed').style.display = "none";
		document.getElementById('maxunknown').style.display = "";
		ctl.disabled = false;
		
		conveyed = parseInt(conveyed);
		if (isNaN(conveyed) || conveyed == 0) {
			ctl.value = "(None yet conveyed.)";
			ctl.disabled = true;
			document.getElementById('ca_units_max_owned').value = 0;
			document.getElementById('ca_units_max_owned').disabled = true;
			document.getElementById('noneconveyed').style.display = "";
			document.getElementById('max_unknown').checked = false;
			document.getElementById('maxunknown').style.display = "none";
			
		} else if (units == "(ukn)") {
			document.getElementById('max_unknown').checked = true;
			document.getElementById('ca_units_max_owned').disabled = true;
			ctl.value = "(No information available.)";
			ctl.disabled = true;
			
		} else {
			units = parseInt(units);
			if (isNaN(units) || units == 0) {
				document.getElementById('ca_units_max_owned').value = '';
			
			} else if (units == 1) {
				if (!(txt == "(n/a)")) {
					ctl.value = "(n/a)";				
					dfltTxt = " - No multiple-unit ownership. Set list to '(n/a)'.\n";
					ctlChanged = true;
				}
				ctl.disabled = true;		
				if (doc > 0) {
					dfltTxt = " - There is a document listing multiple-unit owners that should be removed.\n";
					links2.style.display = '';
				} else {	
					document.getElementById('MultipleOwnedTextRow').style.display = "none";
				}
			
			} else {
				if (doc > 0) {
					if (!(ctl.value == "(See included document.)")) {
						dfltTxt += " - Set multiple owners text to '(See included document.).'\n";
						ctl.value = "(See included document.)";
						ctlChanged = true;
					}
					if (!(listthere)) {
						dfltTxt += " - The document listing the multiple-unit owners is missing.\n";
						links2.style.display = '';
					} else {
						links1.style.display = '';
					}
					ctl.disabled = true;
				} else {
					links3.style.display = '';
				}	
			}
		} // end of max units is a number
				
	// Set assessment fields.
		var val = document.getElementById("ca_asmt_how").value;	
		if (val == "E") {
			document.getElementById("ca_asmt_reg_high").disabled = true;
		}
	
		var ctl = document.getElementById("ca_asmt_other_desc");
		if (!(ctl.value > '')) {
			ctl.value = "(none)";
			ctlChanged = true;
			dfltTxt += " - Set other assessment description to '(none)'.\n";
		}
		
		var declar = "<?php echo $ca_units_declarant;?>";
		var dev = RadioGet(document.adiCA3['ca_asmt_declarant']);
		var devres = RadioGet(document.adiCA3['ca_asmt_declarant_reserves']);
		
		if (!(declar > '')) declar = 0;
		if (declar == 0) {
			DisableAll(document.adiCA3['ca_asmt_declarant'], "A", "N");
			DisableAll(document.adiCA3['ca_asmt_declarant_reserves'], "A", "N");
			
			if (!(dev == "A")) {
				document.getElementById('ca_asmt_declarant').value = "A";
				ctlChanged = true;
				dfltTxt += " - Set declarant pays assessments to '(n/a)'.\n";			
			}			
			if (!(devres == "A")) {
				document.getElementById('ca_asmt_declarant_reserves').value = "A";
				ctlChanged = true;
				dfltTxt += " - Set declarant pays into reserves to '(n/a)'.\n";			
			}			
			
		} else {
		
			EnableAll(document.adiCA3['ca_asmt_declarant'], "A");
			EnableAll(document.adiCA3['ca_asmt_declarant_reserves']);
		
			if (dev > '') {
				if (dev == "A") {
					// invalid selection
					document.getElementById('ca_asmt_declarant').value = "";
					document.getElementById('ca_asmt_declarant_reserves').value = "";
					ctlChanged = true;
					dfltTxt += " - Cleared '(n/a)' from declarant pays assessments. Please make selections\n"
							+  "     it and for developer contributing to reserves.\n";
					
				} else if (dev == "U") {
					if (!(devres == "U")) {
						document.getElementById('ca_asmt_declarant_reserves').value = "U";	
						ctlChanged = true;
						dfltTxt += " - Set declarant contributes to reserves to '(unknown)'.\n"
					}
					DisableAll(document.adiCA3['ca_asmt_declarant_reserves']);
					
				} else if (dev == "N") {
			
					if (!(devres == "A")) {
						document.getElementById('ca_asmt_declarant_reserves').value = "A";	
						ctlChanged = true;
						dfltTxt += " - Set declarant contributes to reserves to '(n/a)'.\n"
					}
					DisableAll(document.adiCA3['ca_asmt_declarant_reserves']);
					
				} else if (dev == "Y") {
					if (devres == "A") {
						document.getElementById('ca_asmt_declarant_reserves').value = "";	
						ctlChanged = true;
						dfltTxt += " - Cleared '(n/a)' from declarant contributes to reserves. Please\n"
								+  "     make a selection.\n"
					}
					DisableOne(document.adiCA3['ca_asmt_declarant_reserves'], "A");
				}
			} // end of dev > ''.
		} // end of there are developer units.

	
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
				alert ("We have set some defaults when loading this page.  Please review the page "
					+ "and save the changes before leaving.");
			}
			
//			} else if (dfltTxt > '') { alert(dfltTxt);
		}
			

	} else {
		// Allow Edits is N
		// Make all controls except buttons readOnly.
		ReadOnlyAllControls(document.adiCA3);
		// Hide Save & Cancel
		document.getElementById('cmdSave').style.display = "none";
		document.getElementById('cmdCancel').style.display = "none";
		// Hide verification line
		document.getElementById('verified').style.display = "none";
	} // end of Allow Edits Y/N
					
// Late charge fields.
	var val = document.getElementById("ca_late_type").value;
	
	switch (val) {
		case "P":	// Percentage
			document.getElementById("lateFixed").style.display = "none";
			break;
			
		case "F":	// Fixed
			document.getElementById("latePct").style.display = "none";
			document.getElementById("lateMin").style.display = "none";
			document.getElementById("lateMax").style.display = "none";
			break;
						
		case "N":	// No Late Fee
			document.getElementById("latePct").style.display = "none";
			document.getElementById("lateFixed").style.display = "none";
			document.getElementById("lateMin").style.display = "none";
			document.getElementById("lateMax").style.display = "none";
			document.getElementById("lateDays").style.display = "none";
			break;
			
		case "C":	// Contact Management
			document.getElementById("latePct").style.display = "none";
			document.getElementById("lateFixed").style.display = "none";
			document.getElementById("lateMin").style.display = "none";
			document.getElementById("lateMax").style.display = "none";
			document.getElementById("lateDays").style.display = "none";
			break;
	}
	
	HighlightBlankControls(document.adiCA3);
	if (document.getElementById('ca_late_notes').style.backgroundColor == "yellow")
		document.getElementById('ca_late_notes').style.backgroundColor = "#CFF";
		
<?php 
	// This highlights fields that are not blank but are invalid.
	if (count($badary) > 0) {
		foreach($badary as $fld) { ?>
			document.getElementById('<?php echo $fld;?>').style.backgroundColor = "orange";<?php
		}
	} 
	// Makes sq ft fields yellow when needed.
	if ($ca_specific_uses == "M") {
		if ($ca_units_sq_ft_total == 0) { ?>
			document.getElementById('ca_units_sq_ft_total').style.backgroundColor = "yellow";<?php
		}
		if ($ca_units_sq_ft_non == 0) { ?>
			document.getElementById('ca_units_sq_ft_non').style.backgroundColor = "yellow";<?php
		}
	}
?>
	document.getElementById('calcfld').style.backgroundColor = "#09F";

	var val = "<?php echo $val;?>";
	if (val > '') alert(val);
	
	var actn = document.getElementById("action").value;
	if (actn == "saved") alert("Your changes have been saved.");
	document.getElementById("action").value = '';
	
	var warn = "<?php echo $warn;?>";
	if (warn > '') {
		var txt = "Please double-check the following:\n\n" + warn +
			"\nIf correct as-is, disregard this warning.";
		alert(txt);
	}

</script>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
