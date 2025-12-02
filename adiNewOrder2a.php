<?php
include_once("adiInclude.php");
SessionSet(false, "adiNewOrder2a");

/*
	This page allows the user to select standard, manual or automated Lender Reports.

	2021-12-01
		The "HUD" SmartForm bank name for the HUD-9991 was changed to "FHA/HUD". Required
		  adjusting some code accordingly.
		Changed some of the text in the paragraph about that form.
    2021-11-10
        Ray added PHP vars $siteURL and $softURL. Changes marked like // RAY-URLS 2021-11-10
	2021-06-24
		Due to changes for HUD-9992, the messages regarding FHA approval for the
		  association were not being displayed. This was fixed, and messages now
		  offer to change to HUD-9991 if FHA approval is not allowed or has been
		  rejected, or to change to standard report if allowed but no prior approval.
		For the HUD-9991, modified messages displayed based upon FHA approval.
	2021-06-21
		Changed page text regarding HUD forms.
		Added link in that text to make all selections for the 9991.
		Deactivated the HUD-9992 in both the test and live systems. The entry
		  for the 9992 is added programmatically.
		IT MUST REMAIN DEACTIVATED FOR THESE CHANGES TO WORK.
		Added pop-up if HUD-9992 is selected in list of forms. It offers to change
		  order to standard report or cancel order.
	2021-06-17
		When page is loaded, clear any old selected and/or uploaded forms.
		Verified that all loads/updates key on $ord_entered_by.
	2021-06-15
		Test for lender_id 9999 (The form I need is not listed) before fetching
		  bank name for ord_lender_spcl_data.
		Forgot to remove debugging line that prevented next page after upload.
	2021-06-14
		Removed degugging code that was throwing error.
	2021-05-31
		Corrected all HUD(space)999x to HUD-999x.
		Dropped options for manual & standard forms from the forms list.
		Replaced with "form/version not listed" and dialogs with instructions.
		HUD forms warning now only appears when custom form is selected.
		Test manual form bank name for HUD, URBAN, and 999. If found, show dialog
		  and clear selections.
	2021-05-21
		Added red message about HUD forms.
	2021-05-18
		Added red warning that custom form cannot be added after delivery.
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2020-08-02
		Major changes to Javascript to correctly display sections to be completed and
		  to allow for previous selections to be retained upon arrival to the page.
		Pages in uploaded doc are now counted after upload. Removed the pages control
		  and logic that tests for it being there before Upload can be clicked.
		Added field uploads_file to table lender_uploads. It will be updated with the
		  name of the file selected for upload.
	2020-02-08
		New messages if FHA approval was rejected.  (ca_loan_FHA = "R")
	2020-01-28
		More work on HUD forms. Changed some dialog text, removed other dialogs.
	2020-01-25
		Added info pop-ups for HUD-9991 & 9992.
	2019-11-27
		Remove any HUD data for cancelled order. Note that all previous new order
		  pages delete that data upon arrival.
	2019-11-25
		Added HUD-9991 (115) to list of forms to NOT add bank name.
	2019-11-23
		For Fannie Mae and HUD forms, load lender name into lender info if the user
		  is a lender. Otherwise, load bank name from lender form info.
	2019-10-01
		Gave user option to continue with form that is known to be wrong. If Home
		  Partners of America (110), Cancel cancels the order. If not, Cancel allows
		  them to select a different form.
	2019-09-30
		Changed forms query to allow all assn types, then added test with alert to
		  notify wrong type was selected.
		Added special tests for Home Partners of America, #110, to check for PUDs
		  only and that leasing is allowed.
	2019-09-16
		Changed wording in radio list.
	2019-08-19
		Allowed for the finishing of an incomplete order by another user when user_id
		  is passed via session var 'sn_new_order_user'.
	2019-03-26
		Show lender ID in list of lender forms for system admins and orders for cam 999.
	2019-03-19
		Use new field ord_entered_by to retrieve data instead of ord_rqstr_id.
	2019-01-08
		Commented out redirect to Quicken page adiNewOrder2b. No longer needed.
	2017-08-04
		SessionSet had already been added.
		Removed all $sid.
		Removed all SessionLink.
		Changed form text substantially to make less complex. Special instructions
		 are now shown in pop-ups.
	2017-07-26
		If order is for manual lender form OR SmartForm, and user is lender, load the
		requestor's info into ord_lender_special_data.
		All requests for non-standard lender forms will then be directed to NewOrder2c
		so that info can be verified.  (Quicken forms go to 2b. 2c is not used for them.)
	2017-07-19
		Group forms list by bank.
	2017-05-26
		Added pop-up when manual form is selected.
	2017-03-31
		If Fairway Full (29) is selected, and association is a PUD, show message and change
		  selection to Fairway Limited (32).
	2017-02-15
		Added red message to check list each time.
	2016-10-27
		If user is from corelogic (based on email) and report is Lender (of any kind),
		  test for lender-specific SmartForm.  If found, load ord_lender_spcl_info
		  with lender_name field (only). Always send them to adiNewOrder2c.
	2016-08-22
		For STARS: If customer places order for condo form (26) but Assn is PUD, change
		  the form to 28, and vice-versa.
	2016-08-18
		If manual form, and user is Lender, load their info into field ord_lender_spcl_data.
		If manual form and not lender, go to New Order 2c and collect lender info.
	2016-05-14
		For GSE forms, send the user to adiNewOrder2c.
		In the forms list, make the default (Select) instead of Standard Form.
		Put Standard Form and Manual Form at the bottom of the pull-down list.
	2016-03-31
		Add additional message for "only if form/version is not in the list below."
	2016-02-22
		Clear new field ord_lender_spcl_data upon reading data for this page.
		Save that field (blank as of this revision) when updating orders_temp.
		If Quicken Loans SmartForm is selected, go to adiNewOrder2b instead of 3.
	2016-02-08
		Get sample lender form from folder /samples/ instead of /lenderflattened/.
	2015-12-20
		New session handler.
		Moved SQL from error messages to trigger_errors.
	2015-11-20
		Use folder /lenderflattened/ for viewing auotmated forms.
	2015-10-26
		Added lender form version to pull-down list.
	2015-09-10
		Updated mysql_ functions.
	2015-08-03
		Bug Fix: should not have been testing on user relationship.
	2015-06-12
		Changed to JavaScript refresh.
		Write session at end of PHP.
	2015-05-23:
		Only the SouthData forms are now in the lender_forms table.  The table was restructured
		to hold only the ID, the bank name, the form name, the file name and number of pages.

		If the standard form is	selected (the default, ord_lender_id = -1), no changes are made
			to the orders_temp record.
		If automated, ord_lender_id is set to the lender_id for the form.
		If manual, ord_lender_id is set to 0 and the user uploads the form, which is stored
			in the /CAM/CA/forms/ folder as [user_id]_BlankLender until an order ID is assigned.
			It is then renamed to [ord_id]_BlankLender.  After the form is successfully uploaded,
			its info is stored in a new table, lender_uploads, which is accessed later
			for info on the form. When the form is completed and scanned, it stored as
			client/ca/forms/[ord_id]_Lender, as was the case prior to this change.

	2015-03-06 00:03:08
		Processed by HTML_to_CSS.

	2014-12-12:
		Added logic to upload manual lender form. (see below)
		Added logic to remove uploaded lender form and associated data when order
			is cancelled.
		Replaced outdated HTML tags with CSS.
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))			die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))		die("NewOrder: Restricted access.");
if ($_SESSION['sn_order'] != -1) 			die("You have reached NewOrder2a in error.  Please contact Tech Support.");

// Get/Set session vars.
$ut = $_SESSION['sn_user_type'];
$un	= $_SESSION['sn_user_id'];
$_SESSION['sn_new_order'] = "Y";
$_SESSION['sn_order'] = -1;

// This allows us or Client to complete an unfinished order for a customer.
if (isset($_SESSION['sn_new_order_user']) && $_SESSION['sn_new_order_user'] > 0) {
	$user = $_SESSION['sn_new_order_user'];
} else {
	$user = $un;
}

$ord_entered_by = $user;

// $err is fatal - back to main menu
// $msg creates pop-up that shows when page loads.
$err = '';
$msg = '';

// defaults
$manprice 	= 0;
$custprice	= 0;
$lnk 		= '';
$action 		= NullPost('action');

$ManualBank 	= NullPost('ManualBank');
$ManualPages	= NullPost('ManualPages');
$ManualFile		= NullPost('ManualFile');
$ManualPath		= '';
$SamplePath		= "/samples/";
$manual_there	= false;
$stdcust		= NullPost('stdcust');
$ord_cam		= NullPost('ord_cam', -1);
$ord_ca			= NullPost('ord_ca', -1);
$addr			= NullPost('addr');
$csz			= NullPost('csz');

$ord_lender_spcl_data 	= NullPost('ord_lender_spcl_data');
$selected_bank			= NullPost('selected_bank', '(Select)');
$selected_form 			= NullPost('selected_form', -2);
$uploaded_file			= NullPost('uploaded_file');

$conn = ConnectDB();

// load bank & lender arrays
$aryBanks = array();
$aryLender = array();
$aryLender[] = array(-2, "(Select a form.)", "Please select a form.", "", "", "A");

// Add the automated forms to the array.
if ($err == "") {
	$sql = 'SELECT lender_id, lender_name, lender_form, lender_file, '
		.	'lender_version, lender_ca_types '
		.	'FROM lender_forms '
		.	'WHERE NOT lender_active = "N" '
		.	'ORDER BY lender_name, lender_form, lender_version';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Error retrieving list of automated lender forms: "
			. mysqli_error($conn) . '  SQL: ' . $sql . "\n");
		$err = "Error retrieving list of automated lender forms. Please contact Tech Support.";

	} else {
		// Load the array.
		$lastBank = '';
		while ($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			$aryLender[] = array($lender_id, $lender_name, $lender_form,
				$lender_file, $lender_version, $lender_ca_types);
			if ($lender_name != $lastBank) {
				$aryBanks[] = $lender_name;
				$lastBank = $lender_name;
			}
		}
		mysqli_free_result($qry);
	}
}

/*
foreach ($aryForms as $i => $a) {
	echo '<br>' . $i . " - " . print_r($a, true);
}
*/

$aryLender[] = array(-1, "Standard", "Standard Lender Form (only)",
	"ExampleLenderForm.pdf", "", "A");
$aryLender[] = array(0, "Manual", "Uploaded Manual Lender Form", "", "", "A");

if (!isset($_POST['action'])) {
	// Get order data from orders_temp.
	// Note that $user is set to user's user_id if finishing their order.
	$sql = "SELECT orders_temp.*, lender_name, uploads_bank, uploads_file, uploads_pages "
		. "FROM orders_temp "
		. "LEFT JOIN lender_forms ON ord_lender_id = lender_id "
		. "LEFT JOIN lender_uploads ON ord_entered_by = uploads_user"
		. " AND uploads_ord = -1 "
		. "WHERE ord_entered_by = " . $user;
	$qry = mysqli_query($conn, $sql);

	if (!$qry) {
		trigger_error("Unable to retrieve order info: " . mysqli_error($conn) . '  SQL: ' . $sql);
		$err = "Unable to retrieve order info.  Please try completing your order later.  "
			.	"If the problem persists, contact Tech Support.";

	} elseif (mysqli_num_rows($qry) == 0) {
		$msg = "No incomplete order information found.  You must begin a new order.";
		mysqli_free_result($qry);
		$action = "delete";

	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);

		// build addr and csz
		$addr = trim($ord_home_house . " " . $ord_home_street);
		if ($ord_home_unit > '') $addr .= " #" . $ord_home_unit;
		if ($ord_home_city > '') $csz = $ord_home_city;
		else $csz = '';
		if ($csz > '') $csz .= ", ";
		$csz .= $ord_home_state;
		$csz = trim($csz . "  " . $ord_home_zip);

		// force values and clear any previously-selected forms & files.
		$ord_lender_id = -2;
		$ord_lender_spcl_data = '';
		$stdcust = "";
		$selected_bank = "(Select)";
		$selected_form = -2;
		$ManualBank = '';
		$ManualPages = '';
		$ManualFile = '';
	} // end of good orders_temp query
} // end of initial load


// Clent & CA data.  Load prices for manual and custom lender forms.
if ($err == '') {
	$sql= "SELECT cam.cam_id, cam.cam_code, cam.cam_name, cam.cam_alias, cam.cam_type, "
		. "cam.cam_lender_our_share, cam.cam_lender_cam_share, cam.cam_lender_manual, "
		. "ca1.ca_name, ca1.ca_type, ca2.ca_rental_prohibited, ca9.ca_loan_FHA, "
		. "ca9.ca_loan_FHA_via_HUD "
		. "FROM cam "
		. "LEFT JOIN ca1 ON cam.cam_id = ca1.ca_cam "
		. "LEFT JOIN ca2 ON cam.cam_id = ca2.ca_cam "
		. "LEFT JOIN ca9 ON cam.cam_id = ca9.ca_cam "
		. "WHERE cam_id = " . $ord_cam
		. " AND ca1.ca_id = " . $ord_ca
		. " AND ca2.ca_id = " . $ord_ca
		. " AND ca9.ca_id = " . $ord_ca;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Unable to retrieve supplemental info:\n"
			. mysqli_error($conn) . "\n  SQL: " . $sql);
		$err = "Unable to retrieve needed info.  Please try completing your order later.  "
			.  "If the problem persists, contact Tech Support.";
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No client info returned: CAM=" . $ord_cam . " CA=" . $ord_ca;
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		$camname = HTMLPrep($cam_name);
		$assnname = HTMLPrep($ca_name);
		$manprice = $cam_lender_manual;
		$custprice = $cam_lender_our_share + $cam_lender_cam_share;
	}
}

// Fetch info on standard lender form.
if ($err == "") {
	$sql = "SELECT * FROM products "
		.	"WHERE prod_cam = " . $ord_cam
		.	' AND prod_type = "Lender"'
		.	' AND NOT prod_avail_to = "N"';

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Error retrieving info for the standard lender form: " . mysqli_error($conn) . '  SQL: ' . $sql);
		$err = "Error retrieving info for the standard lender form. Please contact Tech Support.";

	} elseif (mysqli_num_rows($qry) == 0) {
		trigger_error("No info for the standard lender form was returned.");
		$err = "No info for the standard lender form was returned.  Please "
			.	"contact Tech Support at (877) 278-5188.";
		mysqli_free_result($qry);

	} elseif (mysqli_num_rows($qry) > 1) {
		trigger_error("Conflicting data was returned for the standard lender form.");
		$err = "Conflicting data was returned for the standard lender form.  "
			.	"Please contact Tech Support at (877) 278-5188.";
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
	}
}

if (!isset($_POST['action'])) {
	// Delete any manual form.
	RemoveManualLenderForm($conn, $cam_code, $ord_ca, $ord_entered_by);

	// Delete any HUD record.
	$sql = "DELETE FROM lender_hud_data "
		.	"WHERE HUD_ord = -1 AND HUD_entered_by = " . $ord_entered_by;
	$qry = mysqli_query($conn, $sql);
}

// Set path for manual forms.  If it doesn't already exist, create it.
// Remember to add $siteroot when using file system.
if ($err == '') {
	$ManualPath = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/forms";
	if (!is_dir($ManualPath)) mkdir($ManualPath, 0777, true);
	clearstatcache(true);
	$ManualPath .= "/";
}

// Unless manual is selected, remove any existing manual form.
if ($err == '' && $selected_form != 0) {
	RemoveManualLenderForm($conn, $cam_code, $ord_ca, $ord_entered_by);
}


// create the forminfo array.  (this one in lender_id order, not alpha)
// this is used by javascript to display the info when it is selected.
// $aryLender[] = array($lender_id, $lender_name, $lender_form,
//	$lender_file, $lender_version, $lender_ca_types);
$aryFormInfo = array();
foreach ($aryLender as $i => $ary) {
	$aryFormInfo[$ary[0]] = array($ary[1], $ary[2], $ary[3], $ary[4]);
}

// ACTIONS

if ($err == '' && $action == 'upload') {
	$action = "";
	// Validate uploaded file.
	$errNum = $_FILES["ManualFile"]["error"];
	if ($errNum > 0) {
		switch($errNum) {
			case 1: $txt = "File exceeded max_filesize in .ini file.";	break;
			case 2: $txt = "File exceeded MAX_FILE_SIZE for form.";		break;
			case 3: $txt = "Incomplete upload.";						break;
			case 4: $txt = "No file was uploaded.";						break;
			case 6: $txt = "Could not access temp upload folder.";		break;
			case 7: $txt = "Write failure.  Could not save file.";		break;
			case 8: $txt = "A PHP extension prevented the upload.";		break;
			default: $txt = "An undetermined file transfer error occurred.";	break;
		}
		trigger_error("File transfer error " . $errNum . ': ' . $txt);
		$err = "File upload error. If the error persists, please contact Tech Support.";

	} else {
		$filename = $_FILES["ManualFile"]["name"];
		$filetype = $_FILES["ManualFile"]["type"];
		$filesize = $_FILES["ManualFile"]["size"];
		$filetemp = $_FILES["ManualFile"]["tmp_name"];
		$filemax = 10 * 1024 * 1024;		// limiting to 10 meg.

		clearstatcache(true);
		if ($filetype != "application/pdf" && $filetype != "application/x-download") {
			$msg .= "Only PDF documents can be uploaded.  Please convert to .pdf and try again.\\n"
			. "Type discovered: " . $filetype . "\\n";
			$action = '';
		}

		if ($filesize > $filemax) {
			$msg .= "The file you are trying to upload is too large. Please re-scan at a lower resolution.\\n";
			$action = '';
		}

		if ($err == '' && $msg == '') {
			$outfile = $ManualPath . $ord_entered_by . "_BlankLender.pdf";
			if (move_uploaded_file($filetemp, $outfile)) {

				$ManualPages = PDFPageCount($outfile);
				// add record to lender_uploads table.
				if ($err == '') {
					$sql = "INSERT INTO lender_uploads"
					.	'( uploads_user, uploads_bank, uploads_file, uploads_pages, uploads_time ) '
					.	'VALUES ( '
					.		$ord_entered_by . ", "
					.		'"' . $ManualBank . '", '
					.		'"' . $uploaded_file . '", '
					.		$ManualPages
					. 		', NOW()'
					.	' )';
					$qry = mysqli_query($conn, $sql);
					if (!$qry) {
						trigger_error("Failed when inserting record for manual lender form:\r\n"
							. "  Err: " . mysqli_error($conn) . '\r\n  SQL: ' . $sql . "\r\n");
						$err = "Unable to add info for your form.  Please contact Tech Support.";
					} else {
						$msg = "Your file, '" . $uploaded_file . "', a " . $ManualPages . "-page "
						 	. "form, was uploaded successfully.\\n";
						$action = 'continue';
					}
				} // end of add record to uploads table.

			} else {
				trigger_error("Unable to save uploaded manual lender file.");
				$err = "We were unable to save the file you uploaded. "
					. "If the problem persists, contact Tech Support.";
			} // end of move uploaded file

		} // end of no errors or messages

		clearstatcache(true);
	} // end of uploaded file OK
} // end of action = upload

if ($action == "keep") {
	$_SESSION['sn_new_order'] = "N";
	$lnk = "adiMain.php";
}

if ($err == '' && $action == "replace") {
	$outfile = $ManualPath . $ord_entered_by . "_BlankLender.pdf";
	if (file_exists($outfile)) {
		clearstatcache(true);
		if (unlink($outfile)) {
			$msg .= "Your old form was deleted. Please upload the new one.\\n";
			$ManualPages = '';
			$action = "update";
		} else {
			$err = "We could not delete your old form. Please advise Tech Support.";
			trigger_error("Could not delete " . $outfile . " for replacement.");
			$action = '';
		}
		clearstatcache(true);
	} else {
		$msg .= "Please upload a manual form.\\n";
		clearstatcache(true);
		$action = '';
	}
}

if ($err == '' && ($action == "delete" || $action == "newhome" || $action == "newreport")) {
	// clear the form information, then go to the proper page.

	RemoveManualLenderForm($conn, $cam_code, $ord_ca, $ord_entered_by);
	$ManualBank = '';
	$ManualPages = '';
	$ManualFile = '';
	$selected_form = -2;

	if ($action == "newreport" || $action == "newhome") {
		// update the record.
		$sql = "UPDATE orders_temp SET "
			 . 'ord_report_type = "", '
			 . 'ord_report_form = "", '
			 . 'ord_lender_id = -2, '
			 . 'ord_lender_spcl_data = "" '
			 . "WHERE ord_entered_by = " . $ord_entered_by;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed to clear report info when backing up to previous pages: "
				. mysqli_error($conn) . '  SQL: ' . $sql);
			$err = "Failed when updating your order information. Please contact Tech Support.";
		}
		if ($action == "newhome") $lnk = "adiNewOrder1.php";
		elseif ($action == "newreport") $lnk = "adiNewOrder2.php";
		$action = "goto";
	}

	// Delete any HUD record.
	$sql = "DELETE FROM lender_hud_data "
		.	"WHERE HUD_ord = -1 AND HUD_entered_by = " . $ord_entered_by;
	$qry = mysqli_query($conn, $sql);

}

if ($err == '' && $action == "delete") {
	// Remove any manual form and data.  Set session var.
	$_SESSION['sn_new_order'] = "N";

	// Delete the orders_temp record.
	$sql = "DELETE FROM orders_temp WHERE ord_entered_by = " . $ord_entered_by;
	$qry = mysqli_query($conn, $sql);

	// Go to main page.
	$action = 'goto';
	$lnk = "adiMain.php";
}

if ($err == '' && $action == 'continue') {
	// validate input
	// check for conflict of manual form data.
	if ($selected_form == 0) {
		// manual form selected
		// verify that data & form have been saved
		$tst = $ManualPath . $ord_entered_by . "_BlankLender.pdf";
		if (!is_file($tst)) {
			$msg = "You have selected a manual form but it does not appear to have "
				.	"been uploaded.  Please try again.";
			$action = '';
			clearstatcache(true);
		} else {
			clearstatcache(true);
			// verify data is there
			$sql = 'SELECT * FROM lender_uploads '
				.	'WHERE uploads_user = ' . $ord_entered_by;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Failed when checking for manual lender upload record: "
					. mysqli_error($conn) . "  SQL: " . $sql);
				$err = "Failed when checking for information on the form you uploaded.\\n"
					. "Please advise Tech Support.";

			} elseif (mysqli_num_rows($qry) != 1) {
				RemoveManualLenderForm($conn, $cam_code, $ord_ca, $ord_entered_by);
				mysqli_free_result($qry);
				$msg = "You have selected a manual form but we cannot find its "
					.	"information.\\nPlease upload the form again.";
				$action = '';
				unset($tst);
			} else {
				mysqli_free_result($qry);
			}
		}

	} else {
		// either standard or automated.  Don't change what was selected.
		RemoveManualLenderForm($conn, $cam_code, $ord_ca, $ord_entered_by);
		if ($selected_form == -2) {
			$msg = "You must select a specific lender form.";
			$action = '';
		}
	}
} // end of action = continue

if ($err == '' && ($action == 'update' || $action == 'continue' || $action == 'keep')) {

/*		Update the order with the selected form's info.

	As of 2017-07-26, if not the standard form, this includes loading the
	form's bank (if any) and, if the user is a lender, the user's contact
	info from their user record.
	If the user is from Corelogic, the bank name from the selected form
	is loaded but NOT the contact info.
	If the Quicken form is selected, these fields are used for the form id
	and bar code, so skip this part.
*/
	if ($selected_form < 0 || $selected_form == 12) {
		// spcl data is not needed/used
		$ord_lender_spcl_data = '';
	} else {
		$newdata = true;
		if (strlen($ord_lender_spcl_data) > 0) {
			$bdata = explode("|", $ord_lender_spcl_data);
			if (count($bdata) == 7) {
				$c_bank = $bdata[0];
				$c_contact = $bdata[1];
				$c_addr = $bdata[2];
				$c_csz = $bdata[3];
				$c_phone = $bdata[4];
				$c_fax = $bdata[5];
				$c_email = $bdata[6];
				$newdata = false;
			}
		}

		if ($newdata) {
			// initialize the bank contact fields
			$c_bank = '';
			$c_contact = '';
			$c_addr = '';
			$c_csz = '';
			$c_phone = '';
			$c_fax = '';
			$c_email = '';
		}

		// load the bank name
		if ($selected_form == 0) {
			$c_bank = $ManualBank;
		} else {
			$sql = 'SELECT lender_name FROM lender_forms '
				.  'WHERE lender_id = ' . $selected_form;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				// not fatal
				$txt = "Could not retrieve bank's name for lender ID "
					. $selected_form . ": " . mysqli_error($conn);
				trigger_error($txt);
			} elseif (mysqli_num_rows($qry) != 1) {
				// again, not fatal
				$txt = "No bank name returned from lender_forms for ID " . $selected_form;
				trigger_error($txt);
				mysqli_free_result($qry);
			} else {
				$row = mysqli_fetch_row($qry);
				// don't load bank name if HUD or Fannie Mae form.
				if ($selected_form == 16
				 || $selected_form == 17
				 || $selected_form == 114
				 || $selected_form == 115) {
					$c_bank = '';
				} else {
					$c_bank = $row[0];
				}
				mysqli_free_result($qry);
			}
		} // end of load bank name

		// if user is a lender, and is not corelogic, load other data
		//	from the user info.

		if ($_SESSION['sn_user_rel'] == "Lender"
		 && stripos($_SESSION['sn_user_email'], "corelogic") === false) {
			if ($selected_form == 16 || $selected_form == 17 || $selected_form == 114) {
				$c_bank = $_SESSION['sn_user_company'];
			}
			$c_contact = $_SESSION['sn_user_short_name'];
			$c_addr = $_SESSION['sn_user_address'];
			$c_csz = $_SESSION['sn_user_city'] . ", " . $_SESSION['sn_user_state2']
				. ' ' . $_SESSION['sn_user_zip2'];
			$c_phone = $_SESSION['sn_user_phone_pri'];
			// fax not available
			$c_email = $_SESSION['sn_user_email'];
		}

		// Build the string.
		$ord_lender_spcl_data = $c_bank . "|" . $c_contact . "|" . $c_addr
			. "|" . $c_csz . "|" . $c_phone . "|" . $c_fax . "|" . $c_email;
	}

	// update the record.
	$sql = "UPDATE orders_temp SET "
		 . 'ord_lender_id = ' . $selected_form . ', '
		 . 'ord_lender_spcl_data = "' . $ord_lender_spcl_data . '" '
		 . "WHERE ord_entered_by = " . $ord_entered_by;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed when updating order with selected lender form & info: "
			. mysqli_error($conn) . '  SQL: ' . $sql);
		$err = "Failed when updating your order information. Please contact Tech Support.";

	} else {
		if ($action == "continue") {
			if ($selected_form == -1) {
				$lnk = "adiNewOrder3.php";
			} else {
				$lnk = "adiNewOrder2c.php";
			}
		} elseif ($action == "keep") {
			$lnk = "adiMain.php";
		}

		if ($lnk > '') $action = "goto";
	} // end of action type tests
} // end of no errors and action = "continue" or "update"

if ($err > '') {
	$action = '';
	$lnk = '';
}

// See if a manual file is there.
if ($err == '') {
	$testpath = $ManualPath . $ord_entered_by . "_BlankLender.pdf";
	if (!is_file($testpath)) {
		$manual_there = false;
		$uploaded_file = '';
	} else {
		$manual_there = true;
	}
	clearstatcache(true);
}

mysqli_close($conn);

if ($err > "") $_SESSION['sn_new_order'] = "N";
$sn_user_cam = $_SESSION['sn_user_cam'];	// used below

session_write_close();

//echo print_r($aryLender, true);

?>

<!DOCTYPE HTML>
<html lang="en">
<head>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
 <style>
    a {
        color: #a00000 !important; /* Use !important to override Bootstrap */
    }
 </style>



<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Cache-control" content="no-cache">

<title>Custom Lender Form</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var msg = "<?php echo $msg;?>";
if (msg > '') alert(msg);

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

var manual_messages_shown = false;
var filethere = <?php if ($manual_there) echo 'true'; else echo 'false';?>;

// build JavaScript array with form info for lookups.
var aryForms = []; // form name/ver
var aryBanks = []; // just bank name
var aryFiles = []; // just file name
var aryTypes = []; // just ca type
var aryLinks = []; // index is form name, value is bank|form.

<?php
// $aryLender[] = array($lender_id, $lender_name, $lender_form,
//	$lender_file, $lender_version, $lender_ca_types);

	foreach ($aryLender as $id => $ary) {
		$txt = $ary[2];
		if ($ary[4] > '') $txt .= ' ver ' . $ary[4];
		echo 'aryForms["' . $ary[0] . '"] = "' . $txt . '";';
	}
	foreach ($aryLender as $id => $ary) {
		echo 'aryBanks["' . $ary[0] . '"] = "' . $ary[1] . '";';
	}
	foreach ($aryLender as $id => $ary) {
		echo 'aryFiles["' . $ary[0] . '"] = "' . $ary[3] . '";';
	}
	foreach($aryLender as $id => $ary) {
		echo 'aryTypes["' . $ary[0] . '"] = "' . $ary[5] . '";';
	}
	foreach ($aryLender as $id => $ary) {
		$txt = $ary[2];
		if ($ary[4] > '') $txt .= ' ver ' . $ary[4];
		$txt = $ary[1] . "|" . $txt;
		$txt = ReadPrep($txt);
		echo 'aryLinks["' . $ary[0] . '"] = "' . $txt . '";';
	}
?>

function Cancelled()
{
	var msg = "Are you sure that you want to abandon this order?  "
			+ "Click 'OK' to quit now or 'Cancel' to stay on this page.";
	if (confirm(msg)) {
		SubmitIt('delete');
	}
}

function LoadItem(item, index)
{
	bank = document.getElementById('selected_bank').value;
	var items = item.split("|");
	if (items[0] == bank) {
		var types = document.adiNewOrder2a['selected_form'];
		var opt = document.createElement("option");
		opt.value = index;
		opt.text = items[1];
		types.add(opt);
	}
}

function ChangedBank(init)
{
	if (init == undefined) init = false;

	var man = <?php if ($cam_lender_manual == 0) echo 'false'; else echo 'true';?>;
	var banks = document.adiNewOrder2a['selected_bank'];
	var forms = document.adiNewOrder2a['selected_form'];
	var selected = banks.value;

	var HUD = selected == "HUD - US Dept. of Housing & Urban Development";

	var form_selected = document.getElementById('selected_form').value;
	if (form_selected == '') form_selected = -2;

// hide description and manual form info
	document.getElementById('forminfoRow').style.display = "none";
	document.getElementById('UploadedForm').style.display = "none";
	document.getElementById('notshown').style.display = "";

// disable button
	document.getElementById('cmdContinue').disabled = true;

// clear entries in form select list
	forms.disabled = false;
	forms.length = 0;

	if (selected == "(Select)"
	 || selected == "Send me only your Standard form."
	 || selected == "I'll upload a blank form.") {
		SelectItemAdd(forms,"(Select an institution first.)", -2);
		SelectItemAdd(forms,"Standard Form Only", -1);
		SelectItemAdd(forms,"Manually-Completed Form", 0);

		if (selected == "(Select)") {
			SelectSet(forms, -2);
			forms.disabled = true;
			return;
		}
		if (selected == "Send me only your Standard form.") {
			SelectSet(forms, -1);
			forms.disabled = true;
			RadioSet(document.adiNewOrder2a['stdcust'], "S");
			ChangedFormType(true);
			return;
		}

		if (selected == "I'll upload a blank form.") {
			SelectSet(forms, 0);
			forms.disabled = true;
			ManualSelected(init);
			return;
		}
	}

	// at this point, an institution has been selected
	SelectItemAdd(forms,"(Select a Form)",-2);

	aryLinks.forEach(LoadItem);

	if (forms.length == 1) {
		SelectSet(forms,-2);
		alert("No custom forms found for " + selected + ".");
		forms.disabled = true;
		return;
	}

	if (HUD) {
		document.getElementById('notshown').style.display = "none";
		SelectItemAdd(forms, "HUD-9992  Project Approval", -1);
	} else {
		SelectItemAdd(forms, "The form/version I need is not listed.", 0);
	}

	SelectSet(forms, form_selected);
	ChangedForm(init);
}

function ChangedForm(init)
{
	if (init == undefined) init = false;

	document.getElementById('cmdContinue').disabled = true;
/*
			$aryLender[] = array($lender_id, $lender_name, $lender_form,
				"/lenderforms/" . $lender_file, $lender_version);
*/
	var id = document.getElementById('selected_form').value;
	var manprice = <?php echo $manprice;?>;
	var custprice = <?php echo $custprice;?>;
	var catype   = "<?php echo $ca_type;?>";
	var cam 	 = "<?php echo $cam_code;?>";
	var norent	 = "<?php echo $ca_rental_prohibited;?>";
	var bank = document.getElementById('selected_bank').value;

	if (id == -2) {
		// nothing is selected
		document.getElementById('ManualBank').value = "";
		document.getElementById('ManualPages').value = "";
		document.getElementById('ManualFile').value = "";
		document.getElementById('forminfoRow').style.display = "none";
		document.getElementById('UploadedForm').style.display = "none";
		document.getElementById('cmdContinue').disabled = true;
		return;
	}

	if (id == -1) {		// This should only happen if HUD-9992 is selected.
		var FHA = "<?php echo $ca_loan_FHA;?>";
		var txt = '';
		if (FHA == "A") {
			txt = "This association is not a condominium, so the HUD-9992 is not appropriate.\n"
				+ "Please select a different institution & form for your order.";
			alert(txt);
			SelectSet(document.adiNewOrder2a['selected_bank'], "(Select)");
			ChangedBank();
			return;
		}

		var HUD = "<?php echo $ca_loan_FHA_via_HUD;?>";

		if (HUD == "U") {
			txt = "This association has not advised management if they will allow FHA approval "
				+ "via the HUD-9992. Getting a decision on this may take some time.\n\n"
				+ 'Click "OK" to change your selection to a HUD-9991 for a "spot" approval for this '
				+ 'unit, only, or "Cancel" to cancel this order so that you can contact '
				+ "management to have them approach the association for their approval.";
			if (!(confirm(txt))) {
				Cancelled();
				return;
			} else {
				SelectSet(document.adiNewOrder2a['selected_form'], 115);
				id = 115;
			}

		} else if (HUD == "N") {
			txt = "This association has specifically stated that they do NOT want FHA approval "
				+ "for the association.\n\n"
				+ 'Click "OK" to change your selection to a HUD-9991 for a "spot" approval for this '
				+ 'unit, only, or "Cancel" to cancel this order.';
			if (!(confirm(txt))) {
				Cancelled();
				return;
			} else {
				SelectSet(document.adiNewOrder2a['selected_form'], 115);
				id = 115;
			}
		}

		if (id == -1) {
			var txt = 'The HUD-9992 must be completed by an ???Eligible Submission Source." '
					+ "This Management Company, the Association, and Association Data, Inc. do "
					+ "not act as Eligible Submission Sources for the HUD-9992.\n\n"
					+ "If you click OK, we will change your order to provide only our Standard "
					+ "Lender Report. That report contains certain information that can be used to "
					+ "complete the HUD-9992.\n\n"
					+ "Click Cancel to cancel this order.";
			if (confirm(txt)) {
				RadioSet(document.adiNewOrder2a['stdcust'], "S");
				ChangedFormType();
				return;
			} else {
				SubmitIt('delete');
				return;
			}
		}
	}

	if (id == 0) {	// Manual is not available for HUD
		txt = "Click OK to upload your blank form or Cancel to choose something else.";
		if (confirm(txt)) {
			ManualSelected(init);
			return;
		} else {
			SelectSet(document.adiNewOrder2a['selected_form'], -2);
			document.getElementById('ManualBank').value = "";
			document.getElementById('ManualPages').value = "";
			document.getElementById('ManualFile').value = "";
			document.getElementById('forminfoRow').style.display = "none";
			document.getElementById('UploadedForm').style.display = "none";
			document.getElementById('cmdContinue').disabled = true;
			return;
		}
	} // end of id = 0

	// a Custom Lender Form was selected
	var txt = '';
	var bad = false;
	if (id == 110) {	// Home Partners of America
		if (catype == "C") {
			txt = "Home Partners of America will not purchase condominiums for leasing "
				+ "and this association is a condominium.";
		} else if (norent == "Y") {
			txt = "Home Partners of America requires that the association allow "
				+ "leasing, and this one does not.";
		}
		if (txt > '') {
			txt = txt + "\n\nClick OK to continue with this order, anyway, or Cancel "
				+ "to cancel this order.";
			if (!(confirm(txt))) SubmitIt('delete');
		}

	} else {
		// not HPA
		if (catype == "C" && aryTypes[id] == "P") {
			txt = "The form you have selected is for PUD/HOAs only, and this "
				+ "association is a condo.";
		} else if (catype == "P" && aryTypes[id] == "C") {
			txt = "The form you have selected is for Condos only, and this "
				+ "association is not a condominum.";
		}
		if (txt > '') {
			txt = txt + "\n\nClick OK to continue with this form, anyway, or Cancel "
				+ "to select a different form.";
			if (!(confirm(txt))) {
				SelectSet(document.adiNewOrder2a['selected_form'], -2);
				document.getElementById('ManualBank').value = "";
				document.getElementById('ManualPages').value = "";
				document.getElementById('ManualFile').value = "";
		//		document.getElementById('forminfo').innerHTML = "";
		//		document.getElementById('extracharge').innerHTML = "";
		//		document.getElementById('viewit').innerHTML = "";
				document.getElementById('forminfoRow').style.display = "none";
				document.getElementById('UploadedForm').style.display = "none";
				document.getElementById('cmdContinue').disabled = true;
				return;
			}
		}
	} // end of not HPA

	if (id == 115) {	// HUD-9991
		var FHA = "<?php echo $ca_loan_FHA;?>";
		if (FHA == "A") {
			var txt = 'The HUD-9991 is not appropriate for this association.';
			alert(txt);
			SelectSet(document.adiNewOrder2a['selected_bank'], "(Select)");
			ChangedBank();
			return;
		}
		if (FHA == "R") {
			var txt = "This association's approval has already been rejected by FHA.\n\n"
				+ "If you wish to continue with this order, anyway, click OK. Click Cancel "
				+ "to cancel this order.";
			if (!(confirm(txt))) SubmitIt('delete');
		}
		if (FHA == "Y") {
			var txt = "This association has already been approved by FHA, so the HUD-9991 is "
				+ "not needed unless that approval is about to expire.\n\n"
				+ "If you wish to continue with this order, anyway, click OK. Click Cancel "
				+ "to cancel this order.";
			if (!(confirm(txt))) SubmitIt('delete');
		}
	}

	// Even when page is initialized, we know at this point that a
	//	manual form has not been selected.
	document.getElementById('ManualBank').value = "";
	document.getElementById('ManualPages').value = "";
	document.getElementById('ManualFile').value = "";
	document.getElementById('forminfoRow').style.display = "";
	document.getElementById('forminfo').innerHTML = aryBanks[id] + '<br>' + aryForms[id];
	lnktxt = '<a href="javascript:ShowForm()">View an Example</a>';
	document.getElementById('viewit').innerHTML = '<br>You should ' + lnktxt
		+ " to verify that you have selected the correct form.";
	if (custprice > 0) {
		document.getElementById('extracharge').innerHTML =
			"Additional charge of $" + NumFormat(custprice);
	} else {
		document.getElementById('extracharge').innerHTML = "(No additional charge.)";
	}
	document.getElementById('UploadedForm').style.display = "none";
	document.getElementById('cmdContinue').disabled = false;

}

function ChangedFormType(init)
{
	if (init == undefined) init = false;
	var typ = RadioGet(document.adiNewOrder2a['stdcust']);
	var bnk = document.getElementById('selected_bank').value;
	var frm = document.getElementById('selected_form').value;

	document.getElementById('warnthem').style.display = '';

// hide all sections
	document.getElementById('listheader').style.display = 'none';
	document.getElementById('formslist').style.display = 'none';
	document.getElementById('forminfoRow').style.display = 'none';
	document.getElementById('UploadedForm').style.display = 'none';
	document.getElementById('cmdContinue').disabled = true;

	if (typ == '') {
		SelectSet(document.adiNewOrder2a['selected_bank'], "Select a Financial Institution");
		SelectSet(document.adiNewOrder2a['selected_form'], -2);
		document.getElementById('ManualBank').value = '';
		document.getElementById('ManualPages').value = '';
		document.getElementById('ManualFile').value = '';
		document.getElementById('uploaded_file').value = '';
		document.getElementById('ord_lender_spcl_data').value = '';
		if (!(init)) {
			// this will remove any uploaded form.
			SubmitIt();
		}
		return;
	}

	if (typ == 'S') {
		SelectSet(document.adiNewOrder2a['selected_bank'], "(Select)");
		var forms = document.adiNewOrder2a['selected_form'];
		forms.length = 0;
		SelectItemAdd(forms,"Standard Form", -1);
		SelectSet(forms, -1);
		document.getElementById('ManualBank').value = '';
		document.getElementById('ManualPages').value = '';
		document.getElementById('ManualFile').value = '';
		document.getElementById('uploaded_file').value = '';
		document.getElementById('ord_lender_spcl_data').value = '';
		document.getElementById('cmdContinue').disabled = false;
		if (!(init)) {
			alert("Your order will include only our Standard Lender Form.\n\n"
				+ "Click the 'Continue' button to proceed with your order.\n");
		}
		manual_messages_shown = false;
		return;
	}

	document.getElementById('warnthem').style.display = 'none';
	document.getElementById('listheader').style.display = '';
	document.getElementById('formslist').style.display = '';
	ChangedBank(init);

} // end of ChangedFormType

function HUD_9991()
{
	RadioSet(document.adiNewOrder2a['stdcust'], "C");
	ChangedFormType();
	SelectSet(document.adiNewOrder2a['selected_bank'], "FHA / HUD");
	ChangedBank(true);  // calls ChangedForm().
	SelectSet(document.adiNewOrder2a['selected_form'], 115);
	ChangedForm();
}

function ChangedManual(fld)
{
	// Called when a manual form field is changed.

	document.getElementById('ManualFile').disabled = true;
	document.getElementById('cmdUpload').disabled = true;
	document.getElementById('cmdContinue').disabled = true;

	if (fld == undefined) fld = "";
	if (fld > '') {
		ProperCase(fld);
		var val = document.getElementById(fld).value;
		val = val.replace('"', '');
		val = val.replace('  ', '');
		val = trim(val);
/*
		if (fld == "ManualPages") {
			val = val.replace(' ', '');
			val = val.replace(',', '');
			val = val.replace('.', '');
		}
*/
		document.getElementById(fld).value = val;
	}

	var bank = document.getElementById('ManualBank').value;
	var pages = document.getElementById('ManualPages').value;
	var uploaded = document.getElementById('uploaded_file').value;

	if (fld == "ManualBank") {
		var tst = bank.toUpperCase();
		if (tst.indexOf("HUD") > -1 || tst.indexOf("999") > -1 || tst.indexOf("URBAN") > -1) {
			alert("Do NOT upload a HUD-9991 or HUD-9992 form!\n\n"
				+ "If you upload a blank HUD-9991 or HUD-9992, your order will "
				+ "be cancelled. Instead, select HUD from the list of banks, then "
				+ "select the form you need.");
			document.getElementById('ManualBank').value = '';
			ManualClear();
			return;
		}
	}

	if (document.getElementById('ManualFile').value > "") {
		document.getElementById('cmdUpload').disabled = false;
	}

	if (bank > '') {
		document.getElementById('ManualFile').disabled = false;
		if (uploaded > '') {
			document.getElementById('cmdContinue').disabled = false;
		}
	}
}

function ManualClear()
{
	// can only be called when manual info is displayed
	if (filethere) {
		if (!(confirm("This will delete the form you uploaded.\nClick 'OK' to "
				+ "continue or 'Cancel' to abort."))) {
			return;
		}
	}
	document.getElementById('listheader').style.display = "";
	document.getElementById('formslist').style.display = "";
	if (document.getElementById('selected_bank').value == "I'll upload a blank form.") {
		SelectSet(document.adiNewOrder2a['selected_bank'], "(Select)");
	}
	SelectSet(document.adiNewOrder2a['selected_form'], -2);
	document.getElementById('ManualBank').value = '';
	document.getElementById('ManualPages').value = '';
	document.getElementById('ManualFile').value = '';
	document.getElementById('uploaded_file').value = '';
	SubmitIt();

} // end of function ManualClear.

function ManualReplace()
{
	if (filethere) {
		var txt = "If you click 'OK' we will delete the form you have uploaded so that "
				+ "you can upload a new form.  Click 'Cancel' to keep the current one.";
		if (confirm(txt)) {
			SubmitIt('replace');
		}
	}
}

function ManualSelected(init)
{
	// Called when a manual form is selected
	if (init == undefined) init = false;
	document.getElementById('viewit').style.display = "none";

	if (!(init) && !(manual_messages_shown)) {
		var txt = "Before uploading a manual form, please double-check to be sure "
			+ "that the form you need is not in our list of Automated Lender Forms. "
			+ "Selecting an automated form could save you money and result in faster "
			+ "delivery of your order.\n\n"
			+ "If you'd like another look at what's available, click 'Cancel'.\n"
			+ "To continue with your upload, click 'OK'.";
		if (!(confirm(txt))) {
			ManualClear();
			return;
		}

		var bank = document.getElementById('selected_bank').value;
		if (bank == "I'll upload a blank form.") {
			var txt = "Do NOT upload a HUD-9991 or HUD-9992 form to be completed manually. The "
				+ "HUD-9991 can only be prepared as an Automated Lender Form. Select it "
				+ "from the list. We will not complete a HUD-9992.\n\n"
				+ "If you were going to upload one of these forms, click 'Cancel'.\n"
				+ "To continue, click 'OK'.";
			if (!(confirm(txt))) {
				ManualClear();
				return;
			}
		}

		var txt = "Follow the instructions that appear below "
			+ "to upload your form. Only .PDF documents can be uploaded.\n\n"
			+ "Note that we will change your order to use an Automated Lender Form if we have one that "
			+ "matches what you upload or is a newer version of what you upload.";
		alert(txt);

		manual_messages_shown = true;
	}

	// when page is first loaded, selected_form has an option for manual form.
	// if a bank has been selected, load it into ManualBank.
	var manprice = <?php echo $manprice;?>;
	document.getElementById('forminfoRow').style.display = "";
	document.getElementById('UploadedForm').style.display = "";

	formdata = "Manually-Completed Custom Form";
	if (init && document.getElementById('ManualBank').value > '') {
		formdata = formdata + " for " + document.getElementById('ManualBank').value;
	}

	if (filethere) {
		document.getElementById('UploadInstructions').style.display="none";
		document.getElementById('ViewRow').style.display = "";
		var txt = 'The file you uploaded was "'
			+ document.getElementById('uploaded_file').value + '".';
		document.getElementById('theirfile').innerHTML = txt;
		document.getElementById('PDFonlyRow').style.display = "none";
		document.getElementById('BrowseRow').style.display = "none";
		document.getElementById('cmdContinue').disabled = false;
	} else {
		document.getElementById('UploadInstructions').style.display="";
		document.getElementById('ViewRow').style.display = "none";
		document.getElementById('PDFonlyRow').style.display = "";
		document.getElementById('BrowseRow').style.display = "";
		document.getElementById('cmdContinue').disabled = true;
	}

	document.getElementById('forminfo').innerHTML = formdata;
	document.getElementById('extracharge').innerHTML =
		"Additional Charge: $" + NumFormat(manprice);

	var bnk = document.getElementById('selected_bank').value;
	var bnktxt = document.getElementById('ManualBank').value;

	if (bnk == "I'll upload a blank form.") {
		// leave it that way
	} else if (bnktxt > '') {
		// See if that bank is in the list.
		if (SelectItemThere(document.adiNewOrder2a['selected_bank'],bnk)) {
			SelectSet(document.adiNewOrder2a['selected_bank'], bnk);
		} else {
			SelectSet(document.adiNewOrder2a['selected_bank'], "I'll upload a blank form.");
			document.getElementById('ManualBank').value = '';
		}
	} else if (bnk == "(Select)") {
		SelectSet(document.adiNewOrder2a['selected_bank'], "I'll upload a blank form.");
		document.getElementById('ManualBank').value = '';
	} else {
		document.getElementById('ManualBank').value = bnk;
	}

	SelectSet(document.adiNewOrder2a['selected_form'],0);

	document.getElementById('listheader').style.display = "none";
	document.getElementById('formslist').style.display = "none";

	if (!(init)) {
		document.getElementById('ManualPages').value = '';
		document.getElementById('ManualFile').value = '';
		document.getElementById('uploaded_file').value = '';
		document.getElementById('ViewRow').style.display = "none";
	}
} // end of ManualSelected

function ProperCase(fldName)
{
	fld = document.getElementById(fldName);
	if (!(fld.defaultValue > '')) {
		fld.value = PCase(fld.value);
		fld.defaultValue = fld.value;
	}
}

function ShowForm(forced)
{
	if (forced == undefined) forced = '';

	var key = document.getElementById('selected_form').value;
	if (forced > '') key = forced;

	if (key == -2) {
		alert("No form selected.");
		return;

	} else if (key == -1) {
		var url = "/samples/ExampleLenderForm.pdf";

	} else if (key == 0) {
		// see if the file has been uploaded
		var url = "<?php echo $ManualPath . $ord_entered_by . "_BlankLender.pdf";?>";
		url = url.replace("D:/WWWRoot/ADITest", "<?php echo $siteURL;?>"); // RAY-URLS 2021-11-10
		url = url.replace("D:/WWWRoot/ADI", "<?php echo $siteURL;?>");     // RAY-URLS 2021-11-10

	} else {
		var url = "/samples/" + aryFiles[key];
	}

	if (url > '') {
		var rand = Math.floor((Math.random() * 1000) + 1);
		url += "?r=" + rand
		var atr = "width=650, height=675, screenX=100, left=100, screenY=50, top=50, scrollbars=yes, toolbar=no, location=no, directories=no, status=no, menubar=no, copyhistory=no, resizable=yes";
		var frmview = window.open(url, "frm" + rand, atr);

	} else {
		alert("No form available.");
	}
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiNewOrder2a);
	document.adiNewOrder2a.submit();
}

function TestForUpload()
{
	if (!(document.getElementById('ManualFile').value > "")) {
		alert("Please browse for and select a PDF file before clicking Upload.");
	} else if (!(document.getElementById('ManualBank').value > "")) {
		alert("Please enter the financial institution before clicking Upload.");
//	} else if (!(document.getElementById('ManualPages').value > "0")) {
//		alert("Please provide the number of pages in your form before uploading.");
	} else {
		var txt = document.getElementById('ManualFile').value;
		document.getElementById('uploaded_file').value = txt.split("\\").pop();
		SubmitIt('upload');
	}
}
</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>
<body>
<div class="container">
<form enctype="multipart/form-data" name="adiNewOrder2a" action="adiNewOrder2a.php" method="post">
<input type="hidden" name="MAX_FILE_SIZE" value="<?php echo 10 * 1024 * 1024;?>" />

<input type="hidden" name="action" id="action" value="<?php echo $action;?>" />

<input type="hidden" name="ord_cam" id="ord_cam" value="<?php echo $ord_cam;?>" />
<input type="hidden" name="ord_ca" id="ord_ca" value="<?php echo $ord_ca;?>" />
<input type="hidden" name="ord_lender_spcl_data" id="ord_lender_spcl_data"
	value="<?php echo $ord_lender_spcl_data;?>" />

<input type="hidden" name="uploaded_file" id="uploaded_file"
	value="<?php echo $uploaded_file;?>" />
<input type="hidden" name="ManualPages" id="ManualPages" value="<?php echo $ManualPages;?>" />

<input type="hidden" name="addr" id="addr" value="<?php echo $addr;?>" />
<input type="hidden" name="csz" id="csz" value="<?php echo $csz;?>" />

<?php PageHeader('New Order - Lender Type');?>

<?php
	if ($err > '') {
		echo '<br>' . $err . '<br><br>';
		echo '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
		die();
	}
?>

<table style="width:99%; border-style:none">
    <tr><td colspan="2" style="height:15px"></td></tr>
    <tr>
    	<td>
        	<table style="border-style:none">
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
        <td style="vertical-align:top">
        	<table style="border-style:none; float:right">
            	<tr><td style="text-align:left; padding-bottom:5px">
            		<a href="javascript: Cancelled()">Cancel This Order</a>
            	</td></tr>
            	<tr><td style="text-align:left; padding-bottom:5px">
            		<a href="javascript: SubmitIt('keep')">Finish This Order Later</a>
            	</td></tr>
        		<tr><td style="text-align:left; padding-bottom:5px">
        			<a href="javascript: SubmitIt('newhome')">Start All Over</a>
        		</td></tr>
        		<tr><td style="text-align:left">
        			<a href="javascript: SubmitIt('newreport')">Change Report Type</a>
        		</td></tr>
   			</table>
        </td>
    </tr>
</table>

<table style="border-style:none; width:99%">
	<tr>
    	<td colspan="2" class="adiblue" style="text-align:center; font-size:140%; padding-top:10px">
    		<b><i>What type of Lender Form do you need?</i></b>
        </td>
    </tr>
	<tr id="warnthem">
		<td colspan="2" style="padding-top:10px; font-size:110%; text-align:center">
			<b>If you need your institution's custom form completed, select "Custom Form" to see if yours is available.<br>
			<i>It cannot be added after your order is delivered!</i></b>
		</td>
	</tr>
	<tr id="HUDwarning">
		<td colspan="2" class="warning" style="padding-top:10px; text-align:center; line-height:1.4">
    		If you need a FHA HUD-9991, click <a style="color:red" href="javascript: HUD_9991()">here</a>.
    		<br><i>If you upload a FHA HUD-9991 form to be completed manually your order will be cancelled.</i>
    		<br><span class="adiblue" style="font-size:smaller">
    			(The FHA HUD-9992 cannot be ordered through this website.)
    			</span>
    	</td>
	</tr>
    <tr>
    	<td colspan="2" style="padding-top:10px; text-align:center">
    		<table style="text-align:left; margin-left:auto; margin-right:auto">
    			<tr><td>
    				<input type="radio" name="stdcust" id="stdcust" value="S"
						<?php if ($stdcust == "S") echo " checked ";?>
						onclick="ChangedFormType()" />
	    			<b> The Standard Lender Form is sufficient.</b>
	    			<span style="padding-left:10px; font-size:80%">
	    				<a href="javascript: ShowForm('-1')">View Example</a>
	    			</span>
    			</td></tr>
    			<tr><td style="padding-top:10px">
	    			<input type="radio" name="stdcust" id="stdcust" value="C"
						<?php if ($stdcust == "C") echo " checked ";?>
						onclick="ChangedFormType()" />
	    			<b> I need a Custom Form for a specific institution.</b>
	    			<span style="padding-left:10px; font-size:80%">
	    				 (Extra charge.)
	    			</span>
    			</td></tr>
    		</table>
    	</td>
    </tr>
    <tr id="listheader">
    	<td colspan="2" style="padding-top:15px; padding-left:15px; padding-right:15px; text-align:center">
    		<table style="width:100%">
    			<tr>
    				<td class="adiblue" style="text-align:center; padding-top:10px; font-size:120%">
    					<b>Review the lists below to see if the form you need is included.</b>
    				</td>
    			</tr><?php
    			if ($cam_lender_manual > 0) { ?>
    			<tr id="notshown">
    				<td style="padding-top:10px; text-align:center">
						If the one you need is not shown, you can select to upload a blank form to be completed manually.
					</td>
    			</tr><?php
    			} ?>
    		</table>
    	</td>
    </tr>
    <tr id="formslist">
    	<td id="bankcol" style="width:50%; text-align:center; padding-top:5px; line-height:1.75">
    		<span class="adiblue"><b>First, select the Financial Institution:</b></span><br>
    		<select name="selected_bank" id="selected_bank" onchange="ChangedBank()">
    			<option value="(Select)"<?php if($selected_bank == "(Select)") echo ' selected'; ?>
    			 >(Select)</option>
    			<option value=""></option>
   				<optgroup label="Available Institutions"><?php
	    			$sql = 'SELECT DISTINCT lender_name FROM lender_forms '
	    				.	'WHERE lender_active = "Y" ORDER BY lender_name';
	    			OptionsFromQuery($sql, 0, 0, $selected_bank); ?>
	    		</optgroup>
    			<option value=" "></option>
    			<optgroup label="The institution I need is not listed:">
    				<option value="Send me only your Standard form."<?php
    					if ($selected_bank == "Send me only your Standard form.") echo ' selected';?>
    					>Send me only your Standard form.
    				</option><?php
    				if ($cam_lender_manual > 0) { ?>
    				<option value="I'll upload a blank form."<?php
    					if ($selected_bank == "I'll upload a blank form.") echo ' selected';?>
    					>I'll upload a blank form.
    				</option><?php
    				} ?>
    			</optgroup>
    		</select>
    	</td>
    	<td id="formcol" style="text-align:center; padding-top:5px; line-height:1.75">
    		<span class="adiblue"><b>Next, select their specific Automated Lender Form:</b></span><br>
            <select name="selected_form" id="selected_form" disabled onchange="ChangedForm()">
            	<option value="-2"<?php if($selected_form == -2) echo ' selected';?>>
            		(Select an Institution first.)</option>
            	<option value="-1"<?php if($selected_form == -1) echo ' selected';?>>
            		Standard Form</option>
            	<option value="0" style="font-weight:bold"<?php
            		if($selected_form == 0) echo ' selected';?>>The one I need is not listed.</option>
			</select>
       	</td>
	</tr>
	<tr id="forminfoRow">
		<td colspan="2" style="text-align:center; padding-top:10px; line-height:150%">
			<span class="adiblue" style="font-size:120%; font-weight:bold">
			You have selected:<br>
			</span>
			<span id="forminfo" style="padding-left:5px; font-weight:bold">
			</span><br>
			<span id="extracharge" style="padding-left:20px; font-weight:bold">
			</span>
			<span class="adiblue" id="viewit" style="color:red; font-weight:bold">
			</span>
		</td>
	</tr>

    <tr id="UploadedForm">
        <td colspan="3" style="padding-top:10px">
        	<table id="UploadInstructions" style="border-style:none; margin-left:auto; margin-right:auto">
        		<tr>
        			<td class="adiblue" style="font-size:120%; text-align:center">
        				<b>Instructions for Manual Forms:</b>
        			</td>
        		</tr>
        		<tr>
        			<td class="warning" style="text-align:center;
        				padding-bottom:10px; padding-top:10px">
        				Do <i><u>not</u></i> upload a HUD-9991 or HUD-9992 form.<br>
        				Those forms may only be ordered by selecting a Automated Lender Form.
        			</td>
        		</tr>
        		<tr>
        			<td>
        			<ol style="margin-top:0px; padding-top:0px">
        				<li style="padding-top:1px">Enter the name of the Bank/Financial Institution of the form.</li>
        				<li>Click the Choose File button and locate the .pdf form on your computer or network.</li>
        				<li>Once the file is selected, click the Upload button to upload your form.</li>
        				<li>When finished, click the Continue button.</li>
        				<li>If you'd like to check the list of available Automated Lender Forms again, click <a
        					href="javascript: ManualClear()">here</a>.
						</li>
        			</ol>
        			</td>
        		</tr>
        		<tr>
        			<td style="text-align:center">
        				Institution Name:&emsp;
        				<input type="text" name="ManualBank" id="ManualBank" size="36"
        					value="<?php echo $ManualBank;?>" onchange="ChangedManual('ManualBank')" />
        			</td>
        		</tr>

        		<tr id="PDFonlyRow">
        			<td style="text-align:center; height:36px; vertical-align:middle; font-size:larger; color:red">
        				<b>Only PDF documents may be uploaded.</b>
        			</td>
        		</tr>
        		<tr id="BrowseRow">
        			<td style="vertical-align:middle; text-align:center">
        				<input style="width:80" type="file" name="ManualFile" id="ManualFile"
        					accept="application/pdf" onchange="ChangedManual('')" />
        				&nbsp;&nbsp;
        				<input type="button" name="cmdUpload" id="cmdUpload"
        					value="Upload" onclick="TestForUpload()" />
        			</td>
        		</tr>
        	</table>
        	<br>
			<table id="ViewRow" style="border-style:none; margin-left:auto; margin-right:auto">
				<tr>
					<td style="text-align:center; line-height:1.5">
						<span id="theirfile" style="color:red; font-weight:bold">(Their file.)</span><br>
						<a href="javascript:ShowForm()">View Uploaded Form</a>
						<span style="padding-left:40px">
							<a href="javascript:ManualReplace()">Replace This Form</a>
						</span>
					</td>
				</tr>
        	</table>
       	</td>
    </tr>
</table>

<p style="text-align:center; margin-top:20px; margin-bottom:40px">
	<input type="button" name="cmdContinue" id="cmdContinue" onclick="javascript: SubmitIt('continue')"
    	value="Continue &gt;&gt;" />
</p>

<script type="text/javascript">
// Initialize Form
	var camtype = "<?php echo $cam_type;?>";
	var clntuser = "<?php if ($sn_user_cam > 0) echo 'Y'; else echo 'N';?>";
	if (clntuser == "Y" || camtype == "I") document.getElementById('CAMRow').style.display = "none";

	// Show/hide controls based upon previous selections.
	ChangedFormType(true);

	if (!(filethere)) document.getElementById('ViewRow').style.display = "none";
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
