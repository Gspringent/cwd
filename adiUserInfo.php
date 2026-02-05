<?php
include_once("adiInclude.php");
include_once("adiIncludeEmails.php");
SessionSet(false, "adiUserInfo");

/*
	PASSWORD IS DISPLAYED ONLY FOR SYSTEM ADMINS. IT CANNOT BE UPDATED HERE, BUT CAN BE 'RESET'.

	New user entry is directed as follows:
		if Public User, they are sent to adiLogout to await receipt of temporary password.
		if Client or Admin, they return to previous page.

	2024-08-11 - Replaced all ADI emails & references with new ones.

*/


if (!isset($_SESSION['sn_user_info_changed'])) 	$_SESSION['sn_user_info_changed'] = "N";
if (isset($_SESSION['sn_orders_user'])) 		unset($_SESSION['sn_orders_user']);
if (isset($_SESSION['sn_orders_archived']))		unset($_SESSION['sn_orders_archived']);
if (isset($_SESSION['sn_orders_hidden']))		unset($_SESSION['sn_orders_hidden']);
if (isset($_SESSION['sn_insp_user']))			unset($_SESSION['sn_insp_user']);

// Variables
$saved 			= NullPost('saved', "Y");
$ever_saved		= NullPost('ever_saved', "N");
$oldName 		= NullPost('oldName', '');
$oldEmail		= NullPost('oldEmail', "");
$newUserName	= NullPost('newUserName', "N");

$newPublicUser  = "N";
$insUpdateCount = 0;
$exitMsg		= '';

$err 	= "";
$msg	= "";
$lnk 	= '';
$bademail = '';
$sql 	= '';
$warn	= '';

$ord_report_type = '';
$ord_lender_id	 = -1;
$ord_lender_spcl_data = '';

// to prevent logging of unnecessary errors when user query fails:
$user_status 		= "";
$user_name 			= "";
$user_email			= "";
$user_type			= "";
$user_mgmt_reports	= '';
$user_relationship	= '';

// Get the GET/POST vars.
if (isset($_GET['action']))			$action = $_GET['action'];
else $action = NullPost('action', '');

if (isset($_GET['via']))			$via = $_GET['via'];
elseif (isset($_SESSION['sn_via'])) $via = $_SESSION['sn_via'];
else $via = -1;

if (isset($_GET['id']))	{
	$_SESSION['sn_user'] = $_GET['id'];
//	echo "ID: " . $_SESSION['sn_user'];
}

if (isset($_GET['eml']))			$eml = urldecode($_GET['eml']);
else $eml = '';

if (isset($_GET['phn']))			$phn = urldecode($_GET['phn']);
else $phn = '';

if (isset($_GET['terms']))			$terms = 'Y';
else								$terms = NullPost('terms', 'N');

if (isset($_GET['new'])) {
/*
	// Load defaults for new user.
	// Variable $new is only used on the first pass to initialize $user_type in the new record.
	// After that, refer to $user_type.
	// All newPublicUser does is to determine where to go when finished.
*/
	$new = $_GET['new'];
	$newUser = "Y";
	$user_id = -1;
	$_SESSION['sn_user'] = -1;

	if ($new == "Public") {
	 	$new = "Public User";
		if ($_SESSION['sn_user_id'] > 0) $newPubicUser = 'N';
		else $newPublicUser = 'Y';
	} else {
		$newPublicUser = "N";
		if ($new == "Agent") 			$new = "Insurance Agent";	// Admins only
		elseif ($new == "Inspector")	$new = "Inspector";			// Admins only
		else $new = "(Select)";
	}

} else {
	// Not a new user.
	// Other session vars should already be set.
	$newPublicUser 	= NullPost('newPublicUser', "N");
	$newUser 		= NullPost('newUser', "N");

	if (isset($_POST['user_id']))			$user_id = $_POST['user_id'];
	elseif (isset($_SESSION['sn_user']))	$user_id = $_SESSION['sn_user'];
	else $err = "No valid user ID available.  If the problem persists, contact Tech Support.";
}

if ($_SESSION['sn_client'] > 0) 		$snCAM = $_SESSION['sn_client'];
elseif ($_SESSION['sn_user_cam'] > 0)	$snCAM = $_SESSION['sn_user_cam'];
else $snCAM = -1;

// The "sn" variables are for the user OPENING this page.
// $user_id, user_type & user_relationship are for the user DISPLAYED on this page.
// They are only the same when (1) User is editing their own settings from "Edit Personal Settings"
//	or (2) a new "public" user is registering. ($newPublicUser = "Y")

$snUser = $_SESSION['sn_user_id'];
$snType = $_SESSION['sn_user_type'];
$snRel  = $_SESSION['sn_user_rel'];

if ($snType == "System Admin" || $snType == "Client Admin" || $snType == "Principal") {
	$admin = true;
} else {
	$admin = false;
}

// Navigation
if (!isset($_SESSION['sn_pages']) || count($_SESSION['sn_pages']) == 0) {
	$_SESSION['sn_pages'] = array("adiMain.php");
}
PagePut("adiUserInfo.php");				// This will be changed if new public user is registering.

if (isset($_POST['action'])) $firstpass = 'N';
else $firstpass = 'Y';

$neworder = 'N';

$conn = ConnectDB();

// Create new record, get data from post, or load from table.
if (isset($_GET['new']) && $err == '') {		// Create new user.
	$user_id				= -1;
	$user_type 				= $new;				// retrieved from $_GET['new'], above.
	$user_relationship 		= '(Select)';		// This will be forced to Client later, if needed.
	$user_name 				= '';
	$user_email 			= '';
	$user_email_alt			= '';
	$user_status 			= 'P';
	$user_esc_block			= 'N';
	$user_mgr 				= 'N';
	$user_asst				= 'N';
	$user_insp 				= 'N';
	$user_sal 				= '';
	$user_first 			= '';
	$user_middle 			= '';
	$user_last 				= '';
	$user_gen 				= '';
	$user_designations 		= '';
	$user_title				= '';
	$user_nickname			= '';
	$user_company 			= '';
	$user_extra 			= '';
	$user_address 			= '';
	$user_city 				= '';
	$user_state 			= '??';
	$user_zip 				= '';
	$user_country 			= 840;
	$user_phone_pri 		= '';
	$user_phone_alt 		= '';

	$user_last_login 		= '';
	$user_created			= '';
	$user_terms_accepted	= '';
	$user_notes 			= '';
	$user_cam 				= -1;			// This will be fixed if a new Client user is being added.
	$user_offices			= '';			// (same)
	$user_pwd				= '';
	$user_mgmt_reports		= 'N';

} elseif (isset($_POST['user_id'])) { 		// Get data from form.

	$user_id			= NullPost('user_id', -1);
	$user_cam 			= NullPost('user_cam', -1);
	$user_offices		= NullPost('user_offices');
	$user_name 			= NullPost('user_name');
	$user_status 		= NullPost('user_status');
	$user_email 		= NullPost('user_email');
	$user_email_alt		= NullPost('user_email_alt');
	$user_sal 			= NullPost('user_sal');
	$user_first 		= trim(NullPost('user_first'));
	$user_middle 		= trim(NullPost('user_middle'));
	$user_last 			= trim(NullPost('user_last'));
	$user_gen 			= NullPost('user_gen');
	$user_designations 	= trim(NullPost('user_designations'));
	$user_title			= trim(NullPost('user_title'));
	$user_nickname		= trim(NullPost('user_nickname'));
	$user_company 		= trim(NullPost('user_company'));
	$user_extra 		= trim(NullPost('user_extra'));
	$user_address 		= trim(NullPost('user_address'));
	$user_city 			= trim(NullPost('user_city'));
	$user_state 		= NullPost('user_state', '??');
	$user_zip 			= trim(NullPost('user_zip'));
	$user_country 		= NullPost('user_country');
	$user_phone_pri 	= NullPost('user_phone_pri');
	$user_phone_alt 	= NullPost('user_phone_alt');

	// Depending upon the user type and other selections, these two will be a hidden
	//	field or a select list.
	$user_type 			= NullPost('user_type', "(Select)");
	$user_relationship 	= NullPost('user_relationship', "Client");

	// A hidden field for the password is only added to the form if the user opening the
	//	page is a System Admin, and then only to use that value for display.  Its value
	//  is not updated except by a special query independent of the regular "save" query.
	if ($snType == "System Admin") $user_pwd = $_POST['user_pwd'];

	// This is hidden field, NOT a checkbox.  Value is set by special $action values.
	$user_esc_block		= $_POST['user_esc_block'];

	// These 3 ARE checkboxes.  If not needed, row is hidden.
	$user_mgr 	= CheckBoxPost('user_mgr');
	$user_asst 	= CheckBoxPost('user_asst');
	$user_insp 	= CheckBoxPost('user_insp');

	// This one is a radio button or a hidden field, as determined by user_type.
	$user_mgmt_reports	= NullPost('user_mgmt_reports');

	$user_created			= NullPost('user_created');
	$user_terms_accepted	= NullPost('user_terms_accepted');
	$user_last_login 		= NullPost('user_last_login');
	$user_notes 			= NullPost('user_notes');

	if ($saved == "N" && $user_status == "D") {
		if ($user_type == 'Manager' || $user_type == "Assistant") {
			$sql = 'UPDATE ca1 SET '
				.	'ca_manager = IF(ca_manager = ' . $user_id . ', -1, ca_manager), '
				.	'ca_assistant = IF(ca_assistant = ' . $user_id . ', ca_assistant2, -1), '
				.	'ca_assistant2 = IF(ca_assistant = ' . $user_id
				.	' OR ca_assistant2 = ' . $user_id . ', -1, ca_assistant2) '
				.	'WHERE ca_manager = ' . $user_id
				.	' OR ca_assistant = ' . $user_id
				.	' OR ca_assistant2 = ' . $user_id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$txt = "Could not remove deactivated manager/assistant from ca1 records. User ID was " . $user_id;
				$warn = "Failed to remove this " . $ut . " from their assigned associations. "
					.	"Please advise Tech Support.\\n\\n";
			} else {
				$cnt = mysqli_affected_rows($conn);
				if ($cnt == 0) $warn = "This " . $user_type . " was not assigned to any associations.\\n\\n";
				else $warn = "This " . $user_type . " was removed from " . $cnt . " associations.\\n\\n";
			}
		}
		// Don't save any changes other than status and notes.  Save button will be disabled
		//	by Javascript during initialization, below.
		$newnotes = SavePrep($user_notes);
		$sql = 'UPDATE users SET user_status = "D", user_notes = "'. $newnotes . '" '
			.	'WHERE user_id = ' . $user_id;
		$qry = mysqli_query($conn, $sql);
		$saved = 'Y';
		$user_status = "D";
		$warn .= "This user's account has been disabled. No further edits will be allowed until "
			.	"the account is re-activated.";
	}

} else {	// Get from existing database record.
	if (strlen($eml) > 0) {
		$sql = 'SELECT * FROM users WHERE user_email = "' . $eml . '"';
	} elseif (strlen($phn) > 0) {
		$sql = 'SELECT * FROM users WHERE user_phone_pri LIKE "' . $phn . '%"'
			. ' OR user_phone_alt LIKE "' . $phn . '%"';
	} else {
		$sql = 'SELECT * FROM users WHERE user_id = ' . $user_id;
	}
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve user information.  Please try again later.<br>"
		. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;"
		. mysqli_error($conn) . '<br>' . $sql;

	} elseif (mysqli_num_rows($qry) == 0) {		// Not found
		mysqli_free_result($qry);
		if (strlen($eml) > 0) $err = "There is no user with an email of " . $eml;
		else $err = "The User ID of " . $user_id . " is invalid";
		$err .= ". Cannot continue.";

	} else {
		// Get the data.
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
//		$user_notes = SavePrep($user_notes, false);
		$saved = "Y";

		// Forces users with "Other" relationship to change it.
		if ($user_type != "System Admin" && $user_relationship == "Other") {
			$user_relationship = "(Select)";
			$saved = "N";
		}
	}
}

if ($err == '' && $user_id > 0) {
	// See if user has unfinished order.
	$sql = 'SELECT orders_temp.*, cam_code, lender_uploads.* '
		.	'FROM orders_temp '
		.	'LEFT JOIN cam ON ord_cam = cam_id '
		.	'LEFT JOIN lender_uploads ON ord_entered_by = uploads_user '
		.	'WHERE ord_entered_by = ' . $user_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Query failed when checking for unfinished orders:\n  Error: "
			. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		$neworder = "N";
	} else {
		if (mysqli_num_rows($qry) == 0) {
			$neworder = 'N';
		} else {
			$neworder = 'Y';
			$row = mysqli_fetch_assoc($qry);
			$ord_cam			= $row['ord_cam'];
			$ord_ca				= $row['ord_ca'];
			$ord_report_type 	= $row['ord_report_type'];
			$ord_lender_id	 	= $row['ord_lender_id'];
			$ord_lender_spcl_data = $row['ord_lender_spcl_data'];

			if (isset($cam_code)) $cam_code = $row['cam_code'];
			else $cam_code = '';

			if (isset($uploads_id)) {
				$uploads_bank = $row['uploads_bank'];
				$uploads_pages = $row['uploads_pages'];
				$uploads_time = $row['uploads_time'];
			} else {
				$uploads_bank = '';
				$uploads_pages = '';
				$uploads_time = '';
			}
		}
		mysqli_free_result($qry);
	} // end of good orders_temp query
}

if ($user_status == "D") {
	if ($action == "orders" || $action == "mgrassns" || $action == "home" || $action == "cancel") {
		// let that action go through
	} else {
		$action = "disabled";
	}
}

$cam_name = '';
$cam_alias = '';
$cam_offices = '';
$aryOffices = array();
$officesText = '';

// if cam or relationship has changed, load corresponding fields.
if ($err == '' &&
	($action == "newcam") ||
	(isset($_GET['new']) && $_GET['new'] == "Client" && isset($_GET['via'])) ||
	($action == "relchange" && $user_relationship == "Client")
) {

	if ($action == "newcam")	$getCAM = $user_cam;
	elseif ($snCAM > -1)		$getCAM = $snCAM;
	elseif (isset($_GET['via'])) $getCAM = $_GET['via'];
	elseif ($via > -1)			$getCAM = $via;
	else $getCAM = -1;

	if ($getCAM > 0) {
		$sql = 'SELECT cam_name, cam_offices, cam_designations, '
			.	'cam_addr, cam_city, cam_state, cam_zip, cam_phone_main '
			.	'FROM cam WHERE cam_id = ' . $getCAM;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed to retrieve new cam info: " . mysqli_error($conn) . " IP: " . UserIP());
		} else {
			if (mysqli_num_rows($qry) != 1) {
				trigger_error("No cam info returned for client " . $user_cam . " IP: " . UserIP());
			} else {
				$row = mysqli_fetch_assoc($qry);
				$row = ReadPrep($row);
				extract($row);
				$user_company 		= $cam_name;
				$user_address		= $cam_addr;
				$user_city 			= $cam_city;
				$user_state 		= $cam_state;
				$user_zip 			= $cam_zip;
				$user_phone_pri		= $cam_phone_main;
				$user_cam			= $getCAM;
				$user_offices		= '' . $getCAM;
				if ($user_type == "(Select)") $user_type = "Manager";
				$user_relationship  = 'Client';
				$newPublicUser 		= 'N';
				$saved				= 'N';
			} // end of 1 record returned
			mysqli_free_result($qry);

		} // end of good query
	} // end of id > 0

	// Supposedly, one can no longer edit their own relationship.
	if ($user_id == $snUser) {
		$snRel == $user_relationship;
		$_SESSION['sn_user_rel'] = $snRel;
	}
	$action = '';
}

if ($err == '') {
	$uname = trim($user_first . " " . $user_middle);
	$uname = trim($uname . " " . $user_last);
	if ($user_gen > '') $uname .= " " . $user_gen;

	if ($user_cam > 0) {
		$sql = "SELECT cam_name, cam_alias, cam_offices FROM cam WHERE cam_id = " . $user_cam;
		$qry = mysqli_query($conn, $sql);
	 	if (!$qry) {
	 		// let it go
	 	} elseif (mysqli_num_rows($qry) == 0) {
	 		mysqli_free_result($qry);
	 	} else {
	 		$row = mysqli_fetch_assoc($qry);
	 		$row = ReadPrep($row);
	 		extract($row);
	 		mysqli_free_result($qry);
	 		$cam_name = HTMLPrep($cam_name);
	 		$aryOffices[$user_cam] = HTMLPrep($cam_alias);
	 		if ($snUser == $user_id) {
	 			$officesText = "You have ";
	 		} else {
	 			$officesText = "User has ";
	 		}
	 		$officesText .= "access to [" . $user_cam . "] " . $cam_alias;
	 	}
	}
}

if ($err == '' && $cam_offices > '') {
	$cams = explode(",", $cam_offices);
	$camwhere = "";
	foreach($cams as $v) {
		if ($camwhere > '') $camwhere .= " OR ";
		$camwhere .= 'cam_id =' . trim($v);
	}
	$sql = 'SELECT cam_id, cam_alias FROM cam WHERE ' . $camwhere
		. ' ORDER BY cam_alias';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = "Query for offices list failed: " . mysqli_error($conn)
			. "  SQL: " . $sql;
		trigger_error($txt . " IP: " . UserIP());
		$err = "Failed getting list of offices.";
	} else {
		while($row = mysqli_fetch_row($qry)) {
			$aryOffices[$row[0]] = HTMLPrep($row[1]);
			$officesText .= " and [" . $row[0] . "] " . HTMLPrep($row[1]);
		}
		mysqli_free_result($qry);
	}
}

$officesText .= ".";

// Set required fields based upon type and/or relationship.
$aryReqd = array("user_first", "user_last", "user_nickname", "user_address", "user_city", "user_zip",
	"user_phone_pri", "user_email");

if ($err == '') {
	if ($user_relationship == "Attorney" || $user_relationship == "Escrow / Title Company" ||
		$user_relationship == "Insurance Agent" || $user_relationship == "Lender" ||
		$user_relationship == "Real Estate Professional") {
			$aryReqd[] = "user_company";
	}
	if ($user_relationship == "Client" || $user_type == "System Admin") {
		$aryReqd[] = "user_company";
		$aryReqd[] = "user_name";
	}
}

// If initial load, store current user name and email for use later.  These will be
//	used to roll back invalid entries and, if the email changes, to copy the change
//	to the old email address, just in case.

if (!isset($_POST['user_id'])) {
	$oldName = $user_name;
	$oldEmail = $user_email;
}

// This forces "N" for financial reporting unless system admin, client admin or principal.
if ($user_type == "System Admin" || $user_type == "Client Admin" || $user_type == "Manager") {
	// Don't force - it can be either value

} elseif ($user_type == "Principal") {
	// Force to Y.  If previously "N", flag record for save.
	if ($user_mgmt_reports != "Y") {
		$user_mgmt_reports = "Y";
		$saved = "N";
	}
} else {
	// Force to N.  If previously "Y", flag record for save.
	if ($user_mgmt_reports != "N") {
		$user_mgmt_reports = "N";
		$saved = "N";
	}
}

if ($err == '' && $action == "pwdreset") {
	// Cannot be here unless any changes have been saved.
	$newPwd = GenerateRandomPassword();
	$sql = 'UPDATE users SET user_pwd = "' . $newPwd . '", user_status = "P" WHERE user_id = ' . $user_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not reset user's password.";
		$action = '';
	} else {
		$user_pwd = $newPwd;
	}
}

if ($err == '' && ($action == "pwdemail" || $action == "pwdreset") && $user_email > '') {
	// Cannot be here unless any changes have been saved.
	$try = SendEmail('Pwd', $user_id);
	if ($try == "Success!") $bademail = "good";
	else $bademail = "bad";
//	$action = '';
}

$lenderCert = NullPost('lenderCert');

if ($user_relationship == "Lender" && $lenderCert == "N") {
	$user_relationship = "(Select)";
}

// Initialize arrays for user type, relationship and status.
$aryUserType 		= array();
$aryRelationship	= array();
$aryUserStatus 		= array();

// User Type
if ($err == '') {
	$sql = "SELECT lu_value, lu_text FROM lu_user_type ";
	if ($snType != "System Admin") {
		$sql .= 'WHERE NOT lu_value = "System Admin"';
		if ($snType == "Client Admin" || $snType == "Principal") {
			if ($user_relationship == "Client") {
				$sql .= ' AND NOT lu_value = "Insurance Agent"'
					.	' AND NOT lu_value = "Public User"';
			}
		} else {
			$sql .= ' AND lu_value = "' . $user_type . '"';
		}
		if ($user_type > '' && $user_type != "(Select)") {
			$sql .= ' AND NOT lu_value = "(Select)"';
		}
	}
	$sql .= " ORDER BY list_order";

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not load user type list:<br>" . mysqli_error($conn);
	} else {
		while ($row = mysqli_fetch_row($qry)) {
			$aryUserType[$row[0]] = $row[1];
		}
		mysqli_free_result($qry);
	}
}

// User Relationship
$rel_old = $user_relationship;
if ($err == '') {
	if ($user_type == "Insurance Agent")	$user_relationship = "Insurance Agent";
	elseif ($user_type == "Inspector")		$user_relationship = "Inspector";
	elseif ($user_type == "System Admin")	$user_relationship = "Other";
	elseif ($user_type == "(Select)")		$user_relationship = "(Please select a User Type.)";
	elseif ($user_type != "Public User") 	$user_relationship = "Client";
	else {	// Public User
		if ($user_relationship == "Client" 		|| $user_relationship == "Insurance Agent"
		||  $user_relationship == "Inspector" 	|| $user_relationship == "Other") {
			$user_relationship = "(Select)";
		}
		$sql =	"SELECT lu_value FROM lu_user_relationship "
			.	'WHERE user_list = "Y" AND NOT lu_value = "Inspector" '
			.   "ORDER BY list_order";
		$qry = mysqli_query($conn, $sql);

		if (!$qry) {
			$err = "Failed getting list of relationships:<br>Err: "
				. mysqli_error($conn) . '<br>SQL: ' . $sql;
		} elseif (mysqli_num_rows($qry) == 0) {
			$err = "No user relationships returned by query for user type '"
				. $user_type . ":<br>SQL: " . $sql;
			mysqli_free_result($qry);
		} else {
			while($row = mysqli_fetch_row($qry)) {
				$aryRelationship[] = $row[0];
			}
			mysqli_free_result($qry);
		}
	} // end of user type tests
	if ($user_relationship != $rel_old) $saved = "N";
} // no errors

// User Status
if ($err == '') {
	$sql = "SELECT * FROM lu_user_status ORDER BY lu_value";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not load user status list:<br>" . mysqli_error($conn);
	} else {
		while ($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			$tmp = array();
			$tmp["text"] = $lu_text;
			$tmp["self"] = $lu_msg_public;
			$tmp["user"] = $lu_msg_client;
			$aryUserStatus[$lu_value] = $tmp;
		}
		mysqli_free_result($qry);
	}
}

if ($err == '' && $action == "update") {
	// Validate input.
	if ($user_address == '' && $user_extra > '') {
		$user_address = $user_extra;
		$user_extra = '';
		$msg .= "<li>Please verify corrected address lines.</li>";
	}

	if ($user_phone_pri == '' && $user_phone_alt > '') {
		$user_phone_pri = $user_phone_alt;
		$user_phone_alt = '';
		$msg .= "<li>Please verify corrected phone number.</li>";
	}

	if ($user_first == '' || $user_last == '')
		$msg .= "<li>Both first and last names are required.</li>";

	if ($user_nickname == '')
		$msg .= "<li>Please enter a nickname/salutation.</li>";

	if ($user_address == '')
		$msg .= "<li>A mailing address is required.</li>";

	if ($user_country == 840 || $user_country == 124) {
		if ($user_city == '' || $user_state == '??' || $user_state == '--' || $user_zip == '')
			$msg .= "<li>City, state/province and delivery code are required.</li>";
		else {
			if (!validZip($user_zip, $user_country))
			$msg .= "<li>The format of the postal code is not correct for the country selected.</li>";
		}
	} elseif ($user_city == '') {
		$msg .= "<li>The City is required, and the Province and Postal Code are recommended.</li>";
	} elseif ($user_state == '--' || $user_state == "??") {
		$msg .= "<li>Please enter a State/Province or blank that field.</li>";
	}

	if ($user_phone_pri == '') {
		$msg .= "<li>A primary phone number is required.</li>";
	} elseif ($user_country == 124 || $user_country == 840) {
		if (!validPhone($user_phone_pri)) {
			$msg .= "<li>The primary phone number is not properly formatted.</li>";
		}
	}

	if ($user_phone_alt > '') {
		if ($user_country == 124 || $user_country == 840) {
			if (!validPhone($user_phone_alt))
				$msg .= "<li>The alternate phone number is not properly formatted.</li>";
		}
	}
	if ($user_email == '') {
		$msg .= "<li>You must provide an email address.</li>";
	} elseif (!validEmail($user_email, "adiUserInfo - primary")) {
		$msg .= "<li>The primary email address does not appear to be valid.<br>"
			. "  Reason: " . $_SESSION['sn_error'] . "</li>";
		$_SESSION['sn_error'] = '';
		$user_email = '';
	}
	if ($user_email_alt > '' && !validEmail($user_email_alt, "adiUserInfo - alt")) {
		$msg .= "<li>The alternate email address does not appear to be valid.<br>"
			. "  Reason: " . $_SESSION['sn_error'] . "</li>";
		$_SESSION['sn_error'] = '';
		$user_email_alt = '';
	}

	if (!$user_type > '' || $user_type == "(Select)") {
		$msg .= "<li>Please select a user type.</li>";
	} elseif ($user_type == "Public User"
		|| $user_type == "Inspector" || $user_type == "Insurance Agent") {
		// don't test
	} elseif (!$user_name > '') {
		$msg .= "<li>A user name is required for this user type.</li>";
	}

	if ($user_relationship == '(Select)') {
		$msg .= "<li>Please select how you are related to home resale transactions.</li>";
	} elseif ($user_relationship <> 'Homeowner' && $user_relationship <> 'Prospective Buyer' &&
				!$user_company > '') {
		$msg .= "<li>Please provide the name of your business/company. If not for a business, select 'Homeowner' or 'Prospective Buyer' as the user type.</li>";
	}
	if ($user_relationship == "Client" && $user_cam <= 0) {
		$msg .= "<li>The management company is required for a Client user.</li>";
	}

	if ($msg > '') $action = '';
}

// If requested, add/save the record.
if ($err == '' && $msg == '' && $action == 'update')	{

	// First, see if user name already exists for a user other than the current one.
	if ($user_name > '') {
		$user_name = SavePrep($user_name);
		$sql = 'SELECT user_id FROM users '
				. 'WHERE NOT user_id = ' . $user_id
				. ' AND LCASE(user_name) = LCASE("' . $user_name . '")';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Unable to check for duplicate user name.  Please try again later.<br>" . mysqli_error($conn);
		} else {
			// See if a record was found.  If so, that name is already in use.
			if (mysqli_num_rows($qry) > 0) {
				$msg .= "<li>The user name you picked is already assigned to another user.  "
						. "Please choose a different one.</li>";
				$user_name = $oldName;
			}
			mysqli_free_result($qry);
		}
	}

	// Now check for email already existing for another user.
	if ($err == '' && $msg == '') {
		$sql = 'SELECT user_id FROM users '
				. 'WHERE user_email = "' . $user_email . '"'
				. ' AND NOT user_id = "' . $user_id . '"';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Unable to check for duplicate email address.  Please try again later.<br>" . mysqli_error($conn);
		} else {
			// See if a record was found.  If so, that name is already in use.
			if (mysqli_num_rows($qry) > 0) {
				$msg .= "<li>The email address you entered is already in use for another user.  "
						. "Please enter a different one.</li>";
				$user_email = $oldEmail;
			}
			mysqli_free_result($qry);
		}
	}

	if ($err == '' && $msg == '') {
		$user_first 		= SavePrep($user_first);
		$user_middle 		= SavePrep($user_middle);
		$user_last 			= SavePrep($user_last);
		$user_designations	= SavePrep($user_designations);
		$user_title			= SavePrep($user_title);
		$user_nickname		= SavePrep($user_nickname);
		$user_company		= SavePrep($user_company);
		$user_extra			= SavePrep($user_extra);
		$user_address		= SavePrep($user_address);
		$user_city			= SavePrep($user_city);
		$user_state			= SavePrep($user_state);
		$user_zip			= SavePrep($user_zip);
		$user_phone_pri		= SavePrep($user_phone_pri);
		$user_phone_alt		= SavePrep($user_phone_alt);
		$user_notes			= SavePrep($user_notes, false);

		if (GoodDate($user_terms_accepted)) {
			$accepted_time = "'" . date('Y-m-d H:i:s', strtotime($user_terms_accepted)) . "'";
		} else {
			$accepted_time = 'NULL';
		}

		if ($user_id < 1) {	// Add new user by inserting a new record.

			$user_pwd = GenerateRandomPassword();
			if ($via < 1) $via2 = 0;
			else $via2 = $via;
			$q = '", "';
			$sql = "INSERT INTO users ( "
				 . "user_name, user_email, user_email_alt, user_type, user_status, "
				 . "user_cam, user_offices, user_esc_block, user_mgr, user_asst, user_insp, "
				 . "user_sal, user_first, user_middle, user_last, user_gen, "
				 . "user_designations, user_title, user_nickname, user_company, "
				 . "user_extra, user_address, user_city, user_state, user_zip, user_country, "
				 . "user_phone_pri, user_phone_alt, user_relationship, user_via, "
				 . "user_created, user_terms_accepted, user_notes, user_pwd, user_mgmt_reports )"
				 . ' VALUES ( "'
				 . $user_name . $q
				 . $user_email . $q
				 . $user_email_alt . $q
				 . $user_type . $q
				 . 'P", '
				 . $user_cam . ', "'
				 . $user_offices . '", "'
				 . $user_esc_block . $q
				 . $user_mgr . $q
				 . $user_asst . $q
				 . $user_insp . $q
				 . $user_sal . $q
				 . $user_first . $q
				 . $user_middle . $q
				 . $user_last . $q
				 . $user_gen . $q
				 . $user_designations . $q
				 . $user_title . $q
				 . $user_nickname . $q
				 . $user_company . $q
				 . $user_extra . $q
				 . $user_address . $q
				 . $user_city . $q
				 . $user_state . $q
				 . $user_zip . $q
				 . $user_country . $q
				 . $user_phone_pri . $q
				 . $user_phone_alt . $q
				 . $user_relationship . $q
				 . $via2 . '", '
				 . "'" . date("Y-m-d H:i:s", time()) . "', "
				 . $accepted_time . ", "
				 . '"' . $user_notes . '", '
				 . '"' . $user_pwd . '", '
				 . '"' . $user_mgmt_reports . '" )' ;

			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$err = "Unable to add a new user at this time.  Please try again later.<br>"
					. mysqli_error($conn) . '<br>';
			} else {
				$user_id = mysqli_insert_id($conn);  	// This is the new id of the person just added.
				$saved = 'Y';
				$ever_saved = 'Y';				// Used to determine message to show.

				if ($newPublicUser == 'Y') {	// Change needed settings.  Could be public,
												//  Ins Agent, or Inspector.
					$action 						= "newpublic";
					$_SESSION['sn_pages'] 			= array("adiMain.php", "adiUserInfo.php");
					$_SESSION['sn_user']			= $user_id;
					$_SESSION['sn_user_id'] 		= $user_id;
					$_SESSION['sn_user_type']		= $user_type;
					$_SESSION['sn_user_rel']		= $user_relationship;
					$_SESSION['sn_user_cam']		= $user_cam;
					$_SESSION['sn_user_offices']		= $user_offices;
					$_SESSION['sn_user_email']		= $user_email;
					$oldEmail						= $user_email;
					$oldName						= $user_name;
				} else {
					$action 						= "newother";
				}
			}

		} else {		// User ID not < 1.  Update existing record.

		// Update an existing record.		if ($dup_email == 'N' && $dup_user == 'N') {
			// Note that password is not updated.  That can only be done at login.
			$sql = 'UPDATE users SET '
				. 'user_name = "' 			. $user_name . '", '
				. 'user_email = "' 			. $user_email . '", '
				. 'user_email_alt = "' 		. $user_email_alt . '", '
				. 'user_type = "' 			. $user_type . '", '
				. 'user_status = "' 		. $user_status . '", '
				. 'user_cam = '  			. $user_cam . ', '
				. 'user_offices = "'		. $user_offices . '", '
				. 'user_esc_block = "' 		. $user_esc_block . '", '
				. 'user_mgr = "' 			. $user_mgr . '", '
				. 'user_asst = "' 			. $user_asst . '", '
				. 'user_insp = "' 			. $user_insp . '", '
				. 'user_sal = "' 			. $user_sal . '", '
				. 'user_first = "' 			. $user_first . '", '
				. 'user_middle = "' 		. $user_middle . '", '
				. 'user_last = "' 			. $user_last . '", '
				. 'user_gen = "' 			. $user_gen . '", '
				. 'user_designations = "'	. $user_designations . '", '
				. 'user_title = "' 			. $user_title . '", '
				. 'user_nickname = "' 		. $user_nickname . '", '
				. 'user_company = "' 		. $user_company . '", '
				. 'user_extra = "' 			. $user_extra . '", '
				. 'user_address = "' 		. $user_address . '", '
				. 'user_city = "' 			. $user_city . '", '
				. 'user_state = "' 			. $user_state . '", '
				. 'user_zip = "' 			. $user_zip . '", '
				. 'user_country = '  		. $user_country . ', '
				. 'user_phone_pri = "' 		. $user_phone_pri . '", '
				. 'user_phone_alt = "' 		. $user_phone_alt . '", '
				. 'user_relationship = "'	. $user_relationship . '", '
				. 'user_mgmt_reports = "'	. $user_mgmt_reports . '", '
				. 'user_terms_accepted = '	. $accepted_time . ', '
				. 'user_notes = "' 			. $user_notes . '" '
				. "WHERE user_id = " 		. $user_id;

			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$err = "Could not update user information:<br>" . mysqli_error($conn) .'<br>';
			} else {
				$saved = 'Y';
				$ever_saved = 'Y';
				$_SESSION['sn_user_info_changed'] = "Y";
				if ($snUser == $user_id) {
					// reload user session vars
					$_SESSION['sn_user_type'] 		= $user_type;
					$_SESSION['sn_user_cam'] 		= $user_cam;
					$_SESSION['sn_user_offices']	= $user_offices;
					$_SESSION['sn_user_rel']		= $user_relationship;
					$_SESSION['sn_user_status']		= $user_status;
					$_SESSION['sn_user_name'] 		= $user_name;

					$_SESSION['sn_user_short_name']
						= trim($user_first . ' ' . $user_middle) . ' ' . $user_last;

					$_SESSION['sn_user_full_name']
						= trim($user_sal . ' ' . $_SESSION['sn_user_short_name']);
					if ($user_gen > '') $_SESSION['sn_user_full_name'] .= ', ' . $user_gen;

					$_SESSION['sn_user_nickname']	= $user_nickname;
					$_SESSION['sn_user_company']	= $user_company;
					$_SESSION['sn_user_address']	= $user_address;
					$_SESSION['sn_user_city']		= $user_city;

					// Originally, these 2 were blanked for system admins and public users.  (See below.)
					// These were added for orders pages.
					$_SESSION['sn_user_state']		= $user_state;
					$_SESSION['sn_user_zip']		= $user_zip;
					$_SESSION['sn_user_state2']		= $user_state;
					$_SESSION['sn_user_zip2']		= $user_zip;

					$_SESSION['sn_user_phone_pri']	= $user_phone_pri;
					$_SESSION['sn_user_email']		= $user_email;
					if ($user_type != "Insurance Agent") {
						$_SESSION['sn_user_state']		= '';
					}
					$_SESSION['sn_user_zip']			= '';
				}
			} // end of successful update

			if ($newUserName == "Y") {
				/* update the user name entry in all of the affected tables:
					cam
					deliveries
					discounts
					inspections (2 fields)
					orders_history
					transactions
				*/
				$sql = 'UPDATE orders_history SET hist_user = "' . $user_name . '" '
					.	'WHERE LCASE(hist_user) = LCASE("' . $oldName . '")';
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					$err = "Could not update orders history with new user name:<br>"
						. mysqli_error($conn) .'<br>' . $sql;
				}
				if ($err == '') {
					$sql = 'UPDATE transactions SET trans_by = "' . $user_name . '" '
						.	'WHERE LCASE(trans_by) = LCASE("' . $oldName . '")';
					$qry = mysqli_query($conn, $sql);
					if (!$qry) {
						$err = "Could not update transactions with new user name:<br>"
							. mysqli_error($conn) .'<br>' . $sql;
					}
				}
				if ($err == '') {
					$sql = 'UPDATE discounts SET dis_by = "' . $user_name . '" '
						.	'WHERE LCASE(dis_by) = LCASE("' . $oldName . '")';
					$qry = mysqli_query($conn, $sql);
					if (!$qry) {
						$err = "Could not update discounts with new user name:<br>"
							. mysqli_error($conn) .'<br>' . $sql;
					}
				}
				if ($err == '') {
					$sql = 'UPDATE deliveries SET del_by = "' . $user_name . '" '
						.	'WHERE LCASE(del_by) = LCASE("' . $oldName . '")';
					$qry = mysqli_query($conn, $sql);
					if (!$qry) {
						$err = "Could not update deliveries with new user name:<br>"
							. mysqli_error($conn) .'<br>' . $sql;
					}
				}
				if ($err == '') {
					$sql = 'UPDATE cam SET cam_update_by = "' . $user_name . '" '
						.	'WHERE LCASE(cam_update_by) = LCASE("' . $oldName . '")';
					$qry = mysqli_query($conn, $sql);
					if (!$qry) {
						$err = "Could not update cam with new user name:<br>"
							. mysqli_error($conn) .'<br>' . $sql;
					}
				}

				$newUserName = "N";
				if ($err > '') {
					$err .= "<br>PLEASE ADVISE TECH SUPPORT OF THIS ERROR.";
				}
			} // end of uname change

			if ($terms == 'Y') {
				$warn = "Your selection has been saved.";
				$action = "home";
			}
		} // end UID <> -1

		// reset "hold" values
		$oldEmail	= $user_email;
		$oldName	= $user_name;

	} // end of no errors before insert/update
} // end of test to save

if ($err == '' && $msg == '' && $action == "delete") {
	// See if this user has any orders.
	$sql = "SELECT COUNT(ord_id) AS ordcount FROM orders WHERE ord_rqstr_id = " . $user_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when checking order count prior to deleting user:<br>"
			. mysqli_error($conn) .'<br>SQL was: ' . $sql;
	} else {
		$row = mysqli_fetch_row($qry);
		if ($row[0] > 0) {
			$action = "nodelete";
		}
	}

	// See if this user is an insurance agent for any association.
	if ($err == '' && $user_type == "Insurance Agent") {
		$sql = "SELECT COUNT(ca_id) AS cacount FROM ca7 WHERE ca_ins_agent_user_id = " . $user_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed checking insurance agent association count prior to deleting user:<br>"
				. mysqli_error($conn) . '<br>SQL was: ' . $sql;
		} else {
			$row = mysqli_fetch_row($qry);
			if ($row[0] > 0) {
				$action = "nodeleteagent";
			}
			mysqli_free_result($qry);
		}
	}

	// See if this user is a manager for any association.
	if ($err == '' && $user_type == "Manager") {
		$sql = "SELECT COUNT(ca_id) AS cacount FROM ca1 "
			.	"WHERE ca_manager = " . $user_id . " OR ca_assistant = " . $user_id
			.	" OR ca_assistant2 = " . $user_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed checking manager association count prior to deleting user:<br>"
				. mysqli_error($conn) . '<br>SQL was: ' . $sql;
		} else {
			$row = mysqli_fetch_row($qry);
			if ($row[0] > 0) {
				$action = "nodeletemanager";
			}
			mysqli_free_result($qry);
		}
	}

	if ($err == '' && $user_type == "Assistant") {
		$sql = "SELECT COUNT(ca_id) AS cacount FROM ca1 "
			.	"WHERE ca_assistant = " . $user_id . " OR ca_assistant2 = " . $user_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed checking assistant association count prior to deleting user:<br>"
				. mysqli_error($conn) . '<br>SQL was: ' . $sql;
		} else {
			$row = mysqli_fetch_row($qry);
			if ($row[0] > 0) {
				$action = "nodeleteassistant";
			}
			mysqli_free_result($qry);
		}
	}

	// If neither case, delete the user.
	if ($action == "delete") {
		$sql = "DELETE FROM users WHERE user_id = " . $user_id;
		$qry = mysqli_query($conn, $sql);
		$action = "cancel";
	}
} // end of delete section

if ($action == "insnoupdate") {
	$_SESSION['sn_user_info_changed'] = "N";
	$action = "cancel";
}

if ($err == '' && $action == "insagentall" && $snCAM > 0) {
	// update all associations to use this agent.
	$name = trim(SavePrep($user_first) . " " . SavePrep($user_middle));
	$name = trim($name . " " . SavePrep($user_last));
	if ($user_gen > '') $name .= ", " . $user_gen;

	$csz = SavePrep($user_city);
	if ($user_state > '' && $user_state != "--") $csz .= ", " . SavePrep($user_state);
	$csz = trim($csz . '  ' . SavePrep($user_zip));

	$sql = 'UPDATE ca7 INNER JOIN ca1 ON ca7.ca_id = ca1.ca_id SET '
		 . 'ca_ins_agency_contact = "'	. $name . '", '
		 . 'ca_ins_agency_name = "' 	. SavePrep($user_company) . '", '
		 . 'ca_ins_agency_addr = "' 	. SavePrep($user_address) . '", '
		 . 'ca_ins_agency_csz = "' 		. $csz . '", '
		 . 'ca_ins_agency_phone = "' 	. SavePrep($user_phone_pri) . '", '
		 . 'ca_ins_agency_email = "'	. SavePrep($user_email) . '", '
		 . 'ca_ins_agent_user_id = '	. $user_id . ' '
		 . 'WHERE ca1.ca_cam = ' . $snCAM . ' AND ca_active = "Y" AND ca_ins_reporting <> "C"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when updating insurance agent contact info for all associations:<br>"
				. mysqli_error($conn) . '<br>SQL was: ' . $sql;
	} else {
		$insUpdateCount = mysqli_affected_rows();
		$_SESSION['sn_user_info_changed'] = "N";
		$action = "insupdated1";
	}
} // end of update all CAs insurance agency info.

if ($err == '' && $action == "inscaupdate") {
	// update all of this agent's associations.
	$name = trim(SavePrep($user_first) . " " . SavePrep($user_middle));
	$name = trim($name . " " . SavePrep($user_last));
	if ($user_gen > '') $name .= ", " . $user_gen;

	$csz = SavePrep($user_city);
	if ($user_state > '' && $user_state != "--") $csz .= ", " . SavePrep($user_state);
	$csz = trim($csz . '  ' . SavePrep($user_zip));

	$sql = 'UPDATE ca7 INNER JOIN ca1 ON ca7.ca_id = ca1.ca_id SET '
		 . 'ca_ins_agency_contact = "'	. $name . '", '
		 . 'ca_ins_agency_name = "' 	. SavePrep($user_company) . '", '
		 . 'ca_ins_agency_addr = "' 	. SavePrep($user_address) . '", '
		 . 'ca_ins_agency_csz = "' 		. $csz . '", '
		 . 'ca_ins_agency_phone = "' 	. SavePrep($user_phone_pri) . '", '
		 . 'ca_ins_agency_email = "'	. $user_email . '" '
		 . 'WHERE ca1.ca_active = "Y" AND ca_ins_agent_user_id = ' . $user_id;

	if ($snCAM > 0) $sql .= ' AND ca1.ca_cam = ' . $snCAM;

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when updating association insurance agent contact info:<br>"
			. mysqli_error($conn) . '<br>SQL was: ' . $sql;
	} else {
		$insUpdateCount = mysqli_affected_rows();
		$_SESSION['sn_user_info_changed'] = "N";
		$action = "insupdated2";
	}
} // End of update this agent's associations.

if ($action == "home") {
	$lnk = 'adiMain.php';
	unset($_SESSION['sn_old_email']);
	unset($_SESSION['sn_user_info_changed']);
	$action = "goto";
}

if ($action == "cancel") {
	if ($user_type == "Insurance Agent" && $_SESSION['sn_user_info_changed'] == "Y") {
		$action = "inschange";
	} else {
		$action = "goto";
		unset($_SESSION['sn_old_email']);
		unset($_SESSION['sn_user_info_changed']);
		if ($newPublicUser == "Y") $lnk = "adiLogout.php?via=" . $via;
		else $lnk = PagePop();
	}
}

if ($err == '' && $msg == '' && $action == "unfinished") {
	$_SESSION['sn_order'] = -1;
	$_SESSION['sn_new_order_user'] = $user_id;
	$lnk = '';
	if (strlen($ord_report_type) == 0) {
		$lnk = "adiNewOrder2.php";

	} elseif ($ord_report_type == "Lender") {
		if ($ord_lender_id == -1) {
			// no custom form selected
			$lnk = "adiNewOrder2a.php";

		} else {
			$lnk = "adiNewOrder2c.php";
		}
	} else {
		// report selected and not a lender report
		$lnk = "adiNewOrder3.php";
	}
	$action = "goto";
}

if ($err == '' && $msg == '' && $action == "continue") {	// New Public user finishing registration
	$lnk = "adiLogout.php";
	$success = SendEmail('Pwd', $user_id);
	if ($success != "Success!") {
		$exitMsg = "We were unable to email your temporary password.  For assistance, "
			.	"please contact Tech Support at (877) 278-5188 or support@resaledocpro.com.";
	} elseif ($newPublicUser && $user_relationship == "Insurance Agent") {
		$exitMsg = "If you are registering to edit an association's insurance information, you must contact management to be assigned as the agent for that association.";
	} elseif ($newPublicUser && $user_relationship == "Inspector") {
		$exitMsg = "If you are registering to perform inspections for an association, you must contact management to be assigned as the inspector for that association.";
	}
}

if ($action == "mgrassns") {
	$_SESSION['sn_assn_mgr_id'] = $user_id;
	$_SESSION['sn_assn_mgr_name'] = $uname;
	$lnk = "adiAssnList.php";
	$action = "goto";
}

if ($action == "orders") {			// View the orders by this user.
	$_SESSION['sn_orders_archived'] = "Y";
	$_SESSION['sn_orders_hidden'] = "Y";
	$_SESSION['sn_orders_user'] = $user_id;
	$lnk = "adiOrderList.php?fltr=All";
	$action = "goto";
}

if (isset($_SESSION['sn_client'])) $snclient = $_SESSION['sn_client'];
else $snclient = 0;

if ($snclient > 0) {
	$sql = 'SELECT cam_alias FROM cam WHERE cam_id = ' . $snclient;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$snclientname = '';
	} else {
		if (mysqli_num_rows($qry) > 0) {
			$row = mysqli_fetch_row($qry);
			$snclientname = $row[0];
		} else {
			$snclientname = '';
		}
		mysqli_free_result($qry);
	}
}


mysqli_close($conn);

if ($snUser != -1 && $snUser == $user_id) {
	// person is editing their own record.
	if (PagePrevGet() != "adiMain.php") {
		// they did not come here from the Main Page and cannot edit.
		$action = "self";
	}
}

if ($action == "self") $lnk = "adiMain.php";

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
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Cache-control" content="no-cache">

<title>User Information</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">
<!--hide

// alert("OK?");

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var uID = <?php echo $user_id;?>;

if (actn == "continue") { // this is a new user finishing
	if (uID == -1) {
		var txt = "INFORMATION NOT SAVED\n\n"
				+ "You have not yet saved your information.  If you click OK, you will be returned to the page "
				+ "so that you can finish registering.  If you click Cancel, you will not be registered "
				+ "and will have to register again to use our site.\n";
		if (confirm(txt)) {
			actn = "";
			lnk = "";
		} else {
			actn = "goto";
		}

	} else {
		var txt = "THANK YOU FOR REGISTERING!\n\n"
				+ "You will receive an email with a temporary password. Use it to log back in. At that "
				+ "time you can choose a new password. \n\n"
				+ "If you do not receive the email, please check your spam folder. If found there, be "
				+ "sure to mark it as 'Not Spam' so that future emails will be delivered properly. \n";

		var exitMsg = "<?php echo $exitMsg;?>";
		if (exitMsg > '') txt = txt + "\n" + exitMsg;
		alert(txt);
		actn = "goto";
	}
}

if (actn == "self") {
	var actn = "goto";
	alert("Please edit your own info only by clicking the 'Edit Personal Settings' link on the Main page.");
}

var warn = "<?php echo $warn;?>";
if (warn > '') alert (warn);

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function AgentAssignAll()
{
	var txt = '';
	var clnt = "<?php echo $snCAM;?>";
	var savd = "<?php echo $saved;?>";
	if (!(clnt > 0)) {
		txt = "Sorry, this can only be done for a specific client.";
		alert(txt);
		document.getElementById("action").value = "";
		return;
	} else if (savd == "N") {
		txt = "You must first save your changes.";
		alert(txt);
		document.getElementById("action").value = "";
		return;
	} else {
		txt = "Are You Sure?\n\n" +
		      "If you click OK, this insurance agent will be assigned to ALL of your active associations that \n" +
			  'have "Contact Agent" or "Print Information" selected for "Insurance Reporting".' + "\n\n" +
			  "If any associations do NOT use this agent, you will have to manually edit them to undo \n" +
			  "these changes.\n\n" +
			  "Click Cancel to abort this change.";
		if (confirm(txt)) {
			SubmitIt('insagentall');
		} else {
			document.getElementById("action").value = "";
		}
	}
}

function AskCancel()
{
	if (document.getElementById("saved").value == 'Y') {
		SubmitIt('cancel');
	} else {
		if (confirm("Click OK to abandon your changes or Cancel to return to the form"
				+	" so that you can save them.")) {
			SubmitIt('cancel');
		}
	}
}

function Changed()
{
	document.getElementById("saved").value = 'N';
	document.getElementById("cmdSave").disabled = false;
	document.getElementById("pwdRow").style.display = "none";
	document.getElementById("insAssign").style.display = "none";
	document.getElementById("mgrsRow").style.display = "none";
	document.getElementById("emailsList").style.display = "none";

	HighlightBlankControls(document.adiUserInfo, "Lavender");
	HighlightRequiredFields();

	var ever = "<?php echo $ever_saved;?>";
	var public = "<?php echo $newPublicUser;?>";
	var uid = "<?php echo $user_id;?>";
	if (uid == "-1") {
		document.getElementById('cmdCancel').value = "Cancel Registration";
		document.getElementById('cmdCont').disabled = false;
	} else {
		document.getElementById("cmdCancel").value = "Cancel";
	}
}

function ChangedCAM()
{
	val = document.getElementById('user_cam').value;
	if (val > 0) document.getElementById('user_offices').value = val;
	else document.getElementById('user_offices').value = '';
	Changed();
	SubmitIt('newcam');
}

function ChangedDesignations()
{
	Changed();
	old = document.getElementById('old_designations').value;
	now = document.getElementById('user_designations').value;
	if (!(old > '')) {
		now = now.toUpperCase();
		document.getElementById('user_designations').value = now;
		document.getElementById('old_designations').value = now;
	}
}

function ChangedEmail(whichone)
{
	Changed();

	if (whichone == "1") {
		var email = document.getElementById("user_email").value;
		var email = trim(email.toLowerCase());
		if (email == "condosafeinfo@corelogic.com" || email == "condosafe@corelogic.com") {
			document.getElementById("user_email").value = '';
			alert("Please enter an individual's email address.");
			return;
		}
		document.getElementById("user_email").value = email;
		if (email > '') {
			var r = verifyEmail(email);
			if (r > '') {
				alert("That email address is invalid. Reason:\n  " + r);
				document.getElementById("user_email").value = '';
			} else {
				document.getElementById("emailConfRow").style.display = "table-row";
				document.getElementById("email2").focus();
			}
		} else {
			alert ("An email address is required.");
		}

	} else {
		var email = document.getElementById("user_email_alt").value;
		var email = trim(email.toLowerCase());
		document.getElementById("user_email_alt").value = email;
		if (email > '') {
			var r = verifyEmail(email);
			if (r > '') {
				alert("That email is invalid. Reason:\n  " + r);
				document.getElementById("user_email_alt").value = '';
			} else {
				document.getElementById("emailInspConfCol").style.display = "table-cell";
				document.getElementById("emailInspConfCol").focus();
			}
		}
	}
}

function ConfirmedEmail(whichone)
{
	if (whichone == "1") {
		var email1 = document.getElementById("user_email").value;
		var email2 = document.getElementById("email2").value;
		var nu = document.getElementById("newUser").value;

		email2 = trim(email2.toLowerCase());
		document.getElementById("email2").value = email2;

		document.getElementById("user_email").focus();
		if (email1 == email2) {
			document.getElementById("email2").value = '';
			document.getElementById("emailConfRow").style.display = "none";
		} else {
			alert("The two email addresses do not match.  Please try again.");
			document.getElementById("user_email").value = '';
			document.getElementById("email2").value = '';
		}

	} else {
		var email1 = document.getElementById("user_email_alt").value;
		var email4 = document.getElementById("email4").value;

		email4 = trim(email4.toLowerCase());
		document.getElementById("email4").value = email4;

		if (email1 == email4) {
			document.getElementById("email4").value = '';
			document.getElementById("emailInspConfCol").style.display = "none";
		} else {
			alert("The two email addresses do not match.  Please try again.");
			document.getElementById("user_email_alt").value = '';
			document.getElementById("email4").value = '';
		}
	}
}

function ChangedCountry()
{
	document.getElementById("user_state").value = "??";
	document.getElementById("user_zip").value = '';
	SubmitIt('');
}

function ChangedEscrow()
{
	Changed();
	if (document.getElementById("user_esc_block").value == 'Y') {
		document.getElementById("user_esc_block").value = 'N';
	} else {
		document.getElementById("user_esc_block").value = 'Y';
	}
	SubmitIt('escrow');
}

function ChangedInsp()
{
	if (document.getElementById('user_insp').checked == true) {
		document.getElementById('emailInspRow').style.display = "table-row";
	} else {
		document.getElementById('emailInspRow').style.display = "none";
	}
	Changed();
}

function ChangedOffice()
{
	ChecksValueSave(document.adiUserInfo['OfficesCheck'], document.adiUserInfo['user_offices']);
	Changed();
}

function ChangedPhone(ctl)
{
	Changed();
	var cntry = document.getElementById('user_country').value;
	if (cntry == 124 || cntry == 840) {
		var checkedPhone = verifyPhone(ctl.value);
		if (checkedPhone == "bad") alert ("Please correct the format of the phone number.");
		else ctl.value = checkedPhone;
	}
}

function LenderButtonClick()
{
	if (document.getElementById('lenderCheck').checked) {
		document.getElementById('lenderCert').value = "Y";
		document.getElementById('user_relationship').value = "Lender";
		dte = new Date();
		var formatted = dte.getFullYear() + "-" + (dte.getMonth() + 1) + "-" + dte.getDate()
			+ " " + dte.getHours() + ":" + dte.getMinutes() + ":" + dte.getSeconds();
		document.getElementById('user_terms_accepted').value = formatted;

	} else {
		document.getElementById('user_relationship').value = "(Select)";
		document.getElementById('user_terms_accepted').value = "";
	}

	if (document.getElementById("terms").value == "Y") {
		SubmitIt('update');
	} else {
		SubmitIt('');
	}

}

function ChangedRel()
{
	Changed();

	var rel = document.getElementById("user_relationship").value;

	if (rel == "Lender") {
		var ut = "<?php echo $_SESSION['sn_user_type'];?>";
		if (ut == "Public User") {
			document.getElementById('lenderCert').value = "N";
			document.getElementById('user_relationship').value = "(Select)";
			document.getElementById('user_terms_accepted').value = "";
			document.getElementById('lenderCheck').checked = false;
			document.getElementById('overlay').style.visibility = "visible";
		}

	} else {
		// not lender
		document.getElementById('lenderCert').value = "N";
		document.getElementById('user_terms_accepted').value = "";
		document.getElementById('lenderCheck').checked = false;

		if (rel == "Inspector") {
			document.getElementById("user_insp").checked = true;
		}
		SubmitIt();
	}
}

function ChangedStatus()
{
	var stus = document.getElementById('user_status').value;
	var ut = document.getElementById('user_type').value;

	if (stus == "D") {
		if (ut == "Manager" || ut == "Assistant") {
			var txt = "\nDisabling this user will remove them as the manager or assistant for all "
					+ "associations to which they may be assigned.  If re-activated, "
					+ "their associations will have to be re-assigned manually.\n\n"
					+ "Once disabled, you cannot make further edits to this user unless you "
					+ "re-activate the account. Enter any needed "
					+ "notes or other changes before disabling this user.\n\n"
					+ "Click OK to disable this user now or Cancel to abort.";
			if (!(confirm(txt))) {
				document.getElementById('user_status').value = "A";
				return false;
			}
		}
	}

	Changed();
	SubmitIt('update');
}

function ChangedText(ctl)
{
	var old = ctl.defaultValue;
	if (old > '') {
		// Don't modify.  This allows users to make case corrections.
	} else {
		var txt = PCase(ctl.value);
		var fn = ctl.name;
		if (txt.length == 1 && fn.indexOf("name") > -1) txt += ".";
	}

	var tst1 = document.getElementById('user_first').value.toLowerCase();
	var tst2 = document.getElementById('user_last').value.toLowerCase();
	if (tst1 == "corelogic" || tst1 == "condosafe" || tst1 == "core logic" || tst1 == "condo safe"
	|| tst2 == "corelogic" || tst2 == "condosafe" || tst2 == "core logic" || tst2 == "condo safe"
	|| (tst1 == "core" && tst2 == "logic")
	|| (tst1 == "condo" && tst2 == "safe")) {
		alert("Please enter the name of a specific individual.");
		document.getElementById('user_first').value = '';
		document.getElementById('user_last').value = '';
	}

	Changed();
}

function ChangedType()
{
	var uType = document.getElementById("user_type").value;
	var uID = "<?php echo $user_id;?>";
	var sType = "<?php echo $snType;?>";
	var sID = "<?php echo $snUser;?>";
	var admin = "<?php if ($admin) echo 'Y'; else echo 'N';?>";

	if (uType == "Public User" || uType == "(Select)") {
		document.getElementById("user_cam").value = "-1";
		document.getElementById("user_offices").value = "";
		document.getElementById("user_relationship").value = "(Select)";
		document.getElementById("user_name").value = '';
		document.getElementById("user_mgr").checked = false;
		document.getElementById("user_asst").checked = false;
		document.getElementById("user_insp").checked = false;

	} else if (uType == "System Admin") {
		document.getElementById("user_cam").value = "-1";
		document.getElementById("user_offices").value = "";
		document.getElementById("user_relationship").value = "Other";
		document.getElementById("user_mgr").checked = false;
		document.getElementById("user_asst").checked = false;
		document.getElementById("user_insp").checked = false;
		document.getElementById("user_mgmt_reports").value = "Y";
		document.getElementById("user_company").value = "ResaleDocPro";

	} else if (uType == "Insurance Agent") {
		document.getElementById("user_cam").value = "-1";
		document.getElementById("user_offices").value = "";
		document.getElementById("user_relationship").value = "Insurance Agent";
		document.getElementById("user_name").value = '';
		document.getElementById("user_mgr").checked = false;
		document.getElementById("user_asst").checked = false;
		document.getElementById("user_insp").checked = false;

	} else if (uType == "Inspector") {
		document.getElementById("user_cam").value = "-1";
		document.getElementById("user_offices").value = "";
		document.getElementById("user_relationship").value = "Inspector";
		document.getElementById("user_name").value = '';
		document.getElementById("user_mgr").checked = false;
		document.getElementById("user_asst").checked = false;
		document.getElementById("user_insp").checked = true;

	} else {
		// Rest are all "Client" user types.
		document.getElementById("user_relationship").value = "Client";
		document.getElementById("user_cam").value = "<?php echo $snCAM;?>";
		document.getElementById("user_offices").value = "<?php echo $snCAM;?>";

		if (uType == "Assistant" || uType == "Manager" || uType == "Principal"
			|| uType == "Client Admin") {
			// any of these can be managers, assistants, or inspectors.
			document.getElementById('inclRow').style.display = "";
			document.getElementById('mgrsRow').style.display = "";

			if (uType == "Principal") {
				// this can only happen if System Admin editing
				RadioSet(document.adiUserInfo['user_mgmt_reports'], "Y");
			}
			if (uType == "Manager") {
				document.getElementById('user_mgr').checked = true;
			}
			if (uType == "Assistant") {
				// assistants can't be managers.
				document.getElementById('user_mgr').checked = false;
				document.getElementById('user_asst').checked = true;
				// When saving, any association with this user listed as "Manager"
				// will have ca_manager set to 0;
			}

		} else {
			document.getElementById("user_mgr").checked = false;
			document.getElementById("user_asst").checked = false;
			document.getElementById("user_insp").checked = false;

		} // end of else not Assistant, Manager, Client Admin or Principal

	} // end of else this is a client user type

	if (uType == "System Admin" || uType == "Principal"
	||  uType == "Client Admin"	|| uType == "Manager") {
		// don't do this
	} else {
		RadioSet(document.adiUserInfo['user_mgmt_reports'], "N");
	}

	Changed();
	SubmitIt('relchange');
}

function ChangedUserName()
{
	var val = trim(document.getElementById('user_name').value);
	var old = document.getElementById('oldName').value;
	var usernew = "<?php echo $newUser;?>";

	if (val.length == 0) {
		Changed();
		return;
	}

	var good = true;
	for (i=0; i< val.length; i++) {
		var ch = val.substr(i, 1);
		if (ch == "-" || ch == "." || ch == " " || (ch >= "0" && ch <= "9")
		|| (ch >= "A" && ch <= "Z") || (ch >= "a" && ch <= "z")) {
			// it's OK
		} else {
			var txt = "User names may only contain letters, numbers, embedded spaces, dashes and periods.  "
					+ "Please choose a different user name.";
			alert(txt);
			document.getElementById('user_name').value = old;
			return;
		}
	}
	document.getElementById('newUserName').value = "Y";
	Changed();
}

function ChangedZip()
{
	var cou = document.getElementById("user_country").value;
	var zip = document.getElementById("user_zip").value;
	if (cou == 840 || cou == 124) {
		zip = FormatZip(zip, cou);
		if (!verifyZip(zip, cou)) {
			document.getElementById("user_zip").value = '';
			alert("Invalid Postal Code.");
		}
	} else {	// Not US or Canada
		zip = zip.toUpperCase();
	}
	document.getElementById("user_zip").value = zip;
	Changed();
}

function DeleteUser()
{
	if (confirm("Click OK to permanently delete this user or Cancel to abort.")) {
		SubmitIt('delete');
	}
}

function HighlightRequiredFields()
{
	<?php
	foreach($aryReqd as $fld) { ?>
		var fld = document.getElementById("<?php echo $fld;?>");
		if (!(fld.value > '')) {
			fld.style.backgroundColor = "yellow";
		} <?php
	} ?>
	var val = document.getElementById('user_state').value;
	if (val == "" || val == "??" || val == "--") {
		document.getElementById('user_state').style.backgroundColor = "yellow";
	}
	var val = document.getElementById('user_relationship').value;
	if (val == "" || val == "(Select)") {
		document.getElementById('user_relationship').style.backgroundColor = "yellow";
	}
}

function PwdChange(type)
{
	var url = "adiPwdChange.php?fwd=close";
	var atr = "width=540, height=550, resizable=yes, scrollbars=yes, toolbar=no, location=no, directories=no, status=yes, menubar=no, copyhistory=no, top=50, left=50";
	window.open(url,"pwdchange",atr);
}

function PwdEmail()
{
	var saved = document.getElementById('saved').value;
	if (saved == "N") {
		alert("You must save your changes first.");
	} else if (document.getElementById("user_email").value > '') {
		SubmitIt('pwdemail');
	}
}

function PwdReset()
{
	var saved = document.getElementById('saved').value;
	if (saved == "N") {
		alert("You must save your other changes before you can reset the password.");
	} else if(confirm("Click OK to confirm that you want to reset this user's password or Cancel to abort.")) {
		SubmitIt('pwdreset');
	}
}

function ShowEmails()
{
	var usr = "<?php echo $user_id;?>";
	var atr = "width=750, height=500, screenX=100, left=100, screenY=50, top=50, scrollbars=yes, "
			+ "toolbar=no, location=no, directories=no, status=no, menubar=no, copyhistory=no, "
			+ "resizable=yes";
	var url = "adiEmailHistory.php?usr=" + usr;
	var emails = window.open(url, "emails", atr);
}

function ShowPrivacy()
{
	var url = "adiPrivacy.html";
	var atr = "width=650, height=750, resizable=yes, scrollbars=yes, toolbar=no, location=no, directories=no, status=yes, menubar=no, copyhistory=no";
	window.open(url,"privacy",atr);
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	EnableAllControls(document.adiUserInfo);
	document.getElementById('action').value = actn;
	document.adiUserInfo.submit();
}

//-->
</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
.input { width: 50px; }
table { border-style:none; padding:0px; border-spacing:0px }
td.ul
{
	border-bottom:solid 2px;
	border-bottom-color:#999;
}

ul {
	padding-top:0px;
	padding-bottom:0px;
}
li {
	margin-top:0px;
	margin-bottom:2px;
	padding-top:0px;
	padding-bottom:0px;
}
#overlay {
	visibility:hidden;
	position: fixed;
	left: 0px;
	top: 0px;
	width:100%;
	height:100%;
	text-align:center;
	z-index: 1000;
}

</style>

</head>

<body>
<div class="container">

<form name="adiUserInfo" action="adiUserInfo.php" method="post">
<?php
	PageHeader('User Information');
	if ($err > '') {
		$txt = str_replace("<br>", "  ", $err);
		$txt .= " IP: " . UserIP();
		trigger_error($txt);

		$err = '<br>' . $err . '<br><br>';
		// Where to go?
		if ($snType == "Public User" || $snType == "Insurance Agent") {
			$lnk = "'adiLogout.php?via=" . $via . "'";
			$txt = "Close";
		} else {
			$lnk = "'adiMain.php'";
			$txt = "Main Menu";
		}
		$err .= '<a href="javascript: window.location.replace(' . $lnk . ')">' . $txt . '</a>';
		die($err);
	}
?>
<input type="hidden" name="action" 	 		id="action" 		value="<?php echo $action;?>" />
<input type="hidden" name="saved"    		id="saved"			value="<?php echo $saved;?>" />
<input type="hidden" name="newUser"  		id="newUser"   		value="<?php echo $newUser;?>" />
<input type="hidden" name="oldName"	 		id="oldName" 		value="<?php echo $oldName;?>" />
<input type="hidden" name="ever_saved"    	id="ever_saved"		value="<?php echo $ever_saved;?>" />
<input type="hidden" name="user_created" 	id="user_created" 	value="<?php echo $user_created;?>" />
<input type="hidden" name="user_last_login" id="user_last_login" value="<?php echo $user_last_login;?>" />
<input type="hidden" name="newPublicUser" 	id="newPublicUser" 	value="<?php echo $newPublicUser;?>" />
<input type="hidden" name="user_id"			id="user_id"		value="<?php echo $user_id;?>" />
<input type="hidden" name="newUserName"		id="newUserName"	value="<?php echo $newUserName;?>" />
<input type="hidden" name="lenderCert"		id="lenderCert"		value="" />
<input type="hidden" name="terms"			id="terms"			value="<?php echo $terms;?>" />
<input type="hidden" name="user_offices" 	id="user_offices" 	value="<?php echo $user_offices;?>" />

<input type="hidden" name="user_terms_accepted" id="user_terms_accepted"
	value="<?php echo $user_terms_accepted;?>" />

<?php if ($snType == "System Admin") {	?>
	<input type="hidden" name="user_pwd" 	id="user_pwd" 		value="<?php echo $user_pwd;?>" />
<?php } ?>

<table style="width:99%; border-spacing:1px">
	<tr><td colspan="2" style="height:5px"></td></tr>
	<tr>
		<td>
        	<table>
        <?php 	if ($snclient > 0) {	?>
            	<tr><td class="adiblue" style="font-size:24px"><b><?php echo $snclientname;?></b></td></tr>
        <?php	} ?>
            	<tr><td class="adiblue" style="font-size:24px"><b><?php echo $uname;?></b></td></tr>
 		<?php	if ($snType == "System Admin") { ?>
            	<tr><td colspan="2" style="height:30px">User ID:&nbsp;&nbsp;<?php echo $user_id;?></td></tr>
        <?php	} ?>

                <tr><td colspan="2" style="height:10px"></td></tr>
                <tr>
                	<td colspan="2" style="color:rgb(#a00000)"><?php
					if ($msg > '') {
                        $saved = 'N';
                        echo '<span style="color:red; font-size:105%"><b>Please correct the following input problems:</b><ul>'
							. $msg . '</ul></span>';

                    } elseif ($user_id == -1) {
                         echo '<span style="font-size:110%"><b>Please complete the information below, then click Save.</b></span>';

                    } elseif ($newPublicUser == 'Y' && $saved	== 'Y') {
                         echo '<b>Please review your information for accuracy, then click Finish Registration '
                         	. 'button at the bottom.</b><br>'
                         	. '<span class="warning">If you do not click the button, you will not receive '
                         	. 'your password email.</span>';
                    } ?>
                    </td>
                </tr>
                <tr><td colspan="2" style="height:10px"></td></tr>
            </table>
        </td>

        <td style="vertical-align:top">
        	<table style="float:right">
            	<tr>
                	<td style="padding-bottom:14px; font-size:80%">
                    	<a href="javascript: ShowPrivacy()">Privacy Policy</a>&nbsp;&nbsp;
                    </td>
                </tr>
            	<tr id="backlink">
                	<td><a href="javascript: AskCancel()">Back</a>&nbsp;&nbsp;</td>
                </tr>
        		<tr id="orderslink">
                	<td><a href="javascript: SubmitIt('orders')">Orders Placed</a>&nbsp;&nbsp;</td>
                </tr>
                <tr id="unfinishedlink" style="display:none">
                	<td><a href="javascript: SubmitIt('unfinished')">Finish User's Order</a></td>
                </tr>
                <tr id="homelink">
                	<td><a href="javascript: SubmitIt('home')">Main Menu</a>&nbsp;&nbsp;</td>
                </tr>
            </table>
        </td>
	</tr>
</table>
<table style="border-spacing:1px">
	<tr>
        <td colspan="6" style="color:rgb(#a00000)">
			<b>Please check behind us on our auto-capitalization.  If it is wrong, you can correct it and your changes will remain.</b>
        </td>
    </tr>
	<tr>
        <td colspan="6" style="height:15px"></td>
    </tr>

	<tr>
        <td colspan="2">&nbsp;</td>
        <td style="font-size:smaller"><label for="user_first">*First</label></td>
        <td style="font-size:smaller">&nbsp;<label for="user_middle">Middle</label></td>
        <td style="font-size:smaller"><label for="user_last">*Last</label></td>
        <td style="font-size:smaller">&nbsp;&nbsp;<label for="user_designations">Designations/Honors/Degrees</label></td>
    </tr>
    <tr>
	<td><label for="user_sal">*Name:</label>&nbsp;</td>
        <td>
        	<select name="user_sal" id="user_sal" tabindex="0" onchange="Changed()">
        <?php
				$ary = array("","Mr.","Ms.","Mrs.","Dr.", "Rev.");
				OptionsFromArray($ary,$user_sal);
		?>
        	</select>&nbsp;
        </td>
    	<td>
        	<input type="text" name="user_first" id="user_first" value="<?php echo $user_first;?>"
            onfocus="this.defaultValue=this.value" onchange="ChangedText(this)" autocomplete="given-name" />
        </td>
        <td>
        	<input type="text" name="user_middle" id="user_middle" value="<?php echo $user_middle;?>"
            onfocus="this.defaultValue=this.value" onchange="ChangedText(this)" autocomplete="additional-name" />
        </td>
        <td>
        	<input type="text" name="user_last" id="user_last" value="<?php echo $user_last;?>"
            onfocus="this.defaultValue=this.value" onchange="ChangedText(this)" autocomplete="family-name" />&nbsp;

            <select name="user_gen" id="user_gen" onchange="Changed()" >
        <?php
				$ary = array("","Sr.","Jr.","I","II","III","IV","V");
				OptionsFromArray($ary,$user_gen);
		?>
			</select>
        </td>
        <td>&nbsp;
        	<input type="text" name="user_designations" id="user_designations" size="24"
		autocomplete="honorific-suffix" value="<?php echo $user_designations;?>"
            	 onchange="ChangedDesignations()" />
             <input type="hidden" name="old_designations" id="old_designations"
		autocomplete="off" value="<?php echo $user_designations;?>" />
        </td>
    </tr>
    <tr>
        <td colspan="6" style="height: 30px; vertical-align: bottom">&nbsp;
            <label for="user_nickname">How do you prefer to be addressed?</label>&nbsp;&nbsp;<span style="font-size: smaller">("Joe", "Ms. Jones", "Dr. Smith", "Betty Ann", etc.)</span>
            &nbsp;
        	<input type="text" name="user_nickname" id="user_nickname" value="<?php echo $user_nickname;?>"
            size="19" onfocus="this.defaultValue=this.value" onchange="ChangedText(this)" autocomplete="nickname" />
        </td>
    </tr>
</table>

<table style="border-spacing:1px">
    <tr>
    	<td style="width: 15%; height: 10px"></td>
        <td style="width: 30%"></td>
        <td style="width: 30%"></td>
        <td style="width: 25%"></td>
    </tr>
    <tr>
    	<td>
			<?php if($user_relationship <> "Homeowner" && $user_relationship <> "Prospective Buyer" && $user_relationship <> "(Select)") echo "*";
			else echo "&nbsp;&nbsp;"?><label for="user_company">Company:</label>
        </td>
        <td colspan="2">
        	<input type="text" name="user_company" id="user_company" size="42"
		autocomplete="organization" value="<?php echo $user_company;?>" onchange="ChangedText(this)"
            	onfocus="this.defaultValue=this.value"  />
			&nbsp;&nbsp;<label for="user_title">Title:</label>&nbsp;
        	<input type="text" name="user_title" id="user_title" onchange="Changed()" size="25"
		autocomplete="organization-title" value="<?php echo $user_title;?>" />
        </td>
    </tr>
    <tr>
	<td>&nbsp;&nbsp;<label for="user_extra">Dept/Floor/PRB:</label>&nbsp;&nbsp;</td>
        <td colspan="3">
        	<input type="text" name="user_extra" id="user_extra" size="42"
			autocomplete="address-line2" value="<?php echo $user_extra;?>"
            onfocus="this.defaultValue=this.value" onchange="ChangedText(this)" />&nbsp;&nbsp;
        	<span style="font-size:80%; color:rgb(#a00000); vertical-align:bottom">
            	Please place any apartment, unit or suite
            </span>
        </td>
	</tr>
    <tr>
	<td><label for="user_address">*Street Address:</label></td>
        <td colspan="3">
		<input type="text" name="user_address" id="user_address" size="42" autocomplete="address-line1"
            	value="<?php echo $user_address;?>" onchange="ChangedText(this)"
            	onfocus="this.defaultValue=this.value" />&nbsp;&nbsp;
        	<span style="font-size:80%; color:rgb(#a00000); vertical-align:top">
            	at the end of the street address line.
            </span>
        </td>
    </tr>
    <tr>
	<td><label for="user_city">*City:</label></td>
        <td colspan="3">
		<input type="text" name="user_city" id="user_city" size="27" autocomplete="address-level2"
        		value="<?php echo $user_city;?>"
            	onfocus="this.defaultValue=this.value" onchange="ChangedText(this)" />&nbsp;&nbsp;
			<?php
            if ($user_country == 124) {
				echo '<label for="user_state">*Province</label>&nbsp;';
				$cntry = "Canada";
			} elseif ($user_country == 840) {
				echo '<label for="user_state">*State</label>';
				$cntry = "USA";
			} elseif ($user_country == 36) {
				echo '<label for="user_state">*State</label>';
				$cntry = "Australia";
			} else {
				echo '<label for="user_state">Province</label>&nbsp;';
				$cntry = "--";
			}
			if ($cntry == "--") { ?>
            	<input type="text" name="user_state" id="user_state" size="8"
                onfocus="this.defaultValue=this.value" onchange="ChangedText(this)"
                value="<?php echo $user_state;?>" />&nbsp;&nbsp;<?php
			} else { ?>
                <select name="user_state" id="user_state" onchange="Changed()" >
                    <option value="??"<?php if ($user_state == "??") echo ' selected';?>>??</option><?php
                    StatesList2 ($user_state, $cntry, false); ?>
                </select>&nbsp;&nbsp;<?php
			}
			if ($user_country == 840) echo '<label for="user_zip">*Zip Code</label>';
			elseif ($user_country == 124) echo '<label for="user_zip">*Postal Code</label>';
			else echo '<label for="user_zip">Postal Code</label>';
			?>
			<input type="text" name="user_zip" id="user_zip" size="10"
		value="<?php echo $user_zip;?>" onchange="ChangedZip()" autocomplete="postal-code" />
        </td>
    </tr>
    <tr>
	    <td style="height:30px"><label for="user_country">*Country</label></td>
        <td colspan="3" style="height: 30px">
		<select name="user_country" id="user_country" onchange="ChangedCountry()" autocomplete="country">
    	<?php
				$sql = "SELECT * FROM lu_countries "
					.	'WHERE NOT lu_us_terr = "Y" '
					.   "ORDER BY list_order";
				OptionsFromQuery ($sql, 0, 2, $user_country);
		?>
			</select>
        </td>
    </tr>
    <tr><td colspan="4" style="height:5px"></td></tr>
    <tr style="vertical-align:bottom">
	<td style="height:25px"><label for="user_phone_pri">*Best Phone:</label></td>
        <td>
		<input type="text" name="user_phone_pri" id="user_phone_pri" size="24" value="<?php echo $user_phone_pri;?>" onchange="ChangedPhone(this)" autocomplete="tel" />
        </td>
        <td colspan="2"><label for="user_phone_alt">Alt. Phone:</label>&nbsp;
		<input type="text" name="user_phone_alt" id="user_phone_alt" size="24" value="<?php echo $user_phone_alt;?>" onchange="ChangedPhone(this)" autocomplete="tel" />
        </td>
    </tr>
    <tr>
	<td style="height:25px"><label for="user_email">*Email:</label></td>
    	<td>
        	<input type="text" name="user_email" id="user_email" size="40"
		value="<?php echo $user_email;?>" onchange="ChangedEmail(1)" autocomplete="email" />
        </td>
        <td><?php
			if ($user_email > '' && $newUser != "Y" && $user_id != $snUser) { ?>
            	<a href="mailto: <?php echo $user_email;?>">Send Email to User</a><?php
			} else { ?>
            	&nbsp;<?php
			} ?>
        </td>
        <td id="emailsList"><?php
			if ($admin && $newUser != "Y") { ?>
            	<a href="javascript: ShowEmails()">View System Emails</a><?php
			} else {
				echo '&nbsp;';
			} ?>
        </td>
    </tr>

    <tr id="emailConfRow">
	<td style="height:25px"><label for="email2">*Re-type Email:</label>&nbsp;</td>
        <td colspan="3">
		<input type="text" name="email2" id="email2" size="40" autocomplete="email"
        		onchange="ConfirmedEmail(1)" />
		</td>
    </tr>

	<tr id="emailInspRow" <?php if ($user_type != "Inspector")
		echo ' style="display:none"';?>>
	<td style="height:25px">&nbsp;&nbsp;<label for="user_email_alt">Mobile Email:</label>&nbsp;</td>
        <td colspan="1">
        	<input type="text" name="user_email_alt" id="user_email_alt" size="40"
		autocomplete="email" onchange="ChangedEmail('2')" />
        </td>
        <td id="emailInspConfCol" colspan="2" style="height: 25px">
		<label for="email4">Confirm:</label>&nbsp;
		<input type="text" name="email4" id="email4" size="40" autocomplete="email"
        		onchange="ConfirmedEmail(1)" />
        </td>
    </tr>

    <tr><td class="ul" colspan="4" style="height:9px"></td></tr>
    <tr><td colspan="4" style="height:8px"></td></tr><?php

	if (!$admin && $snUser == $user_id && $user_relationship == "Client") { ?>
	<tr>
    	<td colspan="4" style="height:24px; vertical-align:top; color:rgb(#a00000); font-size:80%">
			&nbsp;&nbsp;(Contact your supervisor if any of these settings need to be changed.)
		</td>
    </tr><?php
	} ?>

    <tr id="userRow">
    	<td><?php if ($admin) echo "*"; else echo "&nbsp;&nbsp;";?>User Name:</td>
    	<td>
	  <input type="text" name="user_name" id="user_name" size="12" autocomplete="username"
          	value="<?php echo $user_name;?>" onchange="ChangedUserName()"/>
        </td>

    	<td colspan="2">
<?php 	if ($snType == "System Admin") { ?>

        	*Client:&nbsp;
            <select name="user_cam" id="user_cam" onchange="ChangedCAM()" ><?php
				if ($user_type == "Public User"
				|| $user_type == "Insurance Agent"
				|| $user_type == "System Admin") {
                	echo '<option value="-1" selected>(n/a)</option>';
				} else { ?>
				<option value="-1"<?php if ($user_cam == -1) echo ' selected';?>>(Select)</option><?php
				$sql = "SELECT cam_id, cam_alias FROM cam WHERE cam_active = 'Y' ORDER BY cam_alias";
				OptionsFromQuery($sql, 0, 1, $user_cam);
				} ?>
            </select><?php

		} else { ?>
			<input type="hidden" name="user_cam" id="user_cam" value="<?php
			if ($user_type == "Public User"
			|| $user_type == "Insurance Agent"
			|| $user_type == "System Admin") {
				echo "-1";
			} else {
				echo $snCAM;
			} ?>" /><?php
		} ?>
        </td>
	</tr>

	<tr id="uTypeRow">
    	<td style="height:25px"><?php
        	if (count($aryUserType) == 1 || $snUser == $user_id) echo "&nbsp;&nbsp;";
			else echo "*";?>User Type:
        </td>
        <td colspan="3"><?php
			// NOTE: Options available are set by user type of active user.
			//		If not new user, and user is editing own record, it cannot be changed.
			if ($snType == "Public User" || $snUser == $user_id || !$admin
			|| count($aryUserType) < 2 || ($snType != "System Admin" && $user_type == "Public User")) {
				echo $user_type; ?>
            	<input type="hidden" name="user_type" id="user_type"
                	value="<?php echo $user_type; ?>" />
<?php		} else { ?>
            	<select name="user_type" id="user_type" onchange="ChangedType()" >
<?php				OptionsFromArray3($aryUserType, $user_type); ?>
				</select>
<?php		}

			if (array_key_exists($user_type, $aryUserType)) {
				echo '&nbsp;&nbsp;-&nbsp;&nbsp;' . $aryUserType[$user_type];
			} ?>
        </td>
    </tr>

    <tr id="officesRow" style="display:none"><?php
    	if (($snType == "System Admin" || $snType == "Client Admin")
    		&& $snUser != $user_id && count($aryOffices) > 1) { ?>
	    	<td>&nbsp;&nbsp;Access To:&nbsp;</td>
	    	<td colspan="3"><?php
				foreach($aryOffices as $i => $v) {
					echo '<input type="checkbox" name="OfficesCheck" id="OfficesCheck" '
						. 'value="' . $i . '" onclick="ChangedOffice(' . $i . ')" ';
					if ($user_offices == ''.$i ||
						stripos($user_offices, '|'.$i) !== false ||
						stripos($user_offices, $i.'|') !== false) echo 'checked ';
					echo '/>&nbsp;<span style="padding-right:30px">' . $v . '</span>';
				} ?>
			</td><?php

    	} else { ?>
    		<td>&nbsp;</td>
    		<td colspan="3"><?php
    			echo $officesText; ?>
    	    </td><?php
    	} ?>
    </tr>

    <tr id="relRow"><?php
    if (($user_id == -1 || $snType == "System Admin" || $user_relationship == "(Select)")
    		&& count($aryRelationship) > 1) { ?>
        <td style="height:25px">*Relationship:&nbsp;</td>
        <td colspan="2">
	        <select name="user_relationship" id="user_relationship" onchange="ChangedRel()">
        	<?php OptionsFromArray($aryRelationship, $user_relationship); ?>
   			</select><?php

		if ($_SESSION['sn_user_type'] == "System Admin" && $user_relationship == "Lender") {
			echo '&nbsp;&nbsp;-&nbsp;&nbsp;';
			if (GoodDate($user_terms_accepted)) {
				echo 'Lender accepted terms ' . date('M j, Y H:i:s', strtotime($user_terms_accepted)) . ".";
			} else {
				echo 'Lender has not accepted terms.';
			}
		} ?>
		</td><?php

    } else { ?>
        <td style="height:25px">&nbsp;&nbsp;Relationship:&nbsp;</td>
        <td colspan="2">
	       	<input type="hidden" name="user_relationship" id="user_relationship"
	            autocomplete="off" value="<?php echo $user_relationship;?>" />
	        <?php echo $user_relationship;
	        	if ($_SESSION['sn_user_type'] == "Public User") {
	        		echo '<span class="adiblue" style="padding-left:25px; font-size:80%">'
	        			. '(Contact Tech Support to change your relationship.)'
	        			. '</span>';
	        	} ?>
        </td><?php
	} ?>
    </tr>

	<tr id="inclRow">
    	<td style="height:25px">&nbsp;&nbsp;Include In:<a name="1259"></a></td>
    	<td>
            <input type="checkbox" name="user_mgr" id="user_mgr"
				<?php 	if ($user_mgr == "Y") echo ' checked';
						if (!$admin) echo ' disabled';
				?> onclick = "Changed()" />Manager List
        </td>
    	<td>
            <input type="checkbox" name="user_asst" id="user_asst"
				<?php 	if ($user_asst == "Y") echo ' checked';
						if (!$admin) echo ' disabled';
				?> onclick = "Changed()" />Assistant List
        </td>
        <td>
            <input type="checkbox" name="user_insp" id="user_insp"
				<?php 	if ($user_insp == "Y") echo ' checked';
						if (!$admin) echo ' disabled';
				?> onclick = "ChangedInsp()" />Inspector List
        </td>
    </tr>

	<tr id="mgrsRow">
		<td style="height:25px">&nbsp;</td>
		<td colspan="3">
			To view associations assigned to this manager/assistant, click <a href="javascript: SubmitIt('mgrassns')">here</a>.
		</td>
	</tr>

    <tr id="insAssign">
    	<td style="height:25px">&nbsp;</td>
        <td colspan="3">
        	To assign this insurance agent to ALL of your associations, click <a href="javascript: AgentAssignAll()">here</a>.
        </td>
    </tr>

	<tr id="princRow">
		<td>&nbsp;</td>
        <td id="princRadios" style="padding-bottom:2px">
       		Access to Financial Reporting&nbsp;
			<input type="radio" name="user_mgmt_reports" id="user_mgmt_reports" value="Y"<?php
			if ($user_mgmt_reports == "Y") echo ' checked';?> onclick="Changed()" />Yes
			<input type="radio" name="user_mgmt_reports" id="user_mgmt_reports" value="N"<?php
			if ($user_mgmt_reports == "N") echo ' checked';?> onclick="Changed()" />No
		</td>

		<td id="princMsg" colspan="2" style="padding-bottom:2px"><?php
			if ($user_mgmt_reports == "Y") echo 'Can access financial reports.';
			else echo 'No access to financial reports.';
			if ($snType != "System Admin") {
                echo '<span style="font-size:75%; padding-left:10px">'
              	  	. '(Contact ResaleDocPro to change this setting.)</span>';
			} ?>
        </td>
	</tr>

    <tr id="escrRow" style="display:none">
      	<td style="height:25px">&nbsp;&nbsp;Pmt via Escrow:</td>
      	<td colspan="3">
        	<input type="hidden" name="user_esc_block" id="user_esc_block"
            	value="<?php echo $user_esc_block;?>" /><?php

			if ($snUser == $user_id) {		// User is viewing his own info.
				if ($user_esc_block == 'N') 	echo "You may pay from escrow at closing <u>if</u> our client allows that method.";
				else 							echo "You may not pay from escrow at closing.";
			} else {
				if ($user_esc_block == 'N') 	echo "User may pay from escrow at closing if client allows.";
				elseif ($snUser == $user_id) 	echo "This user is blocked from paying from escrow at closing.";
			} ?>
            &nbsp;&nbsp;
<?php
			if ($snType == "System Admin") { ?>
            	<a href="javascript: ChangedEscrow()"><?php
				if ($user_esc_block == 'Y') {
					echo 'Allow';
				} else {
					echo 'Block';
				} ?> Payment at Closing</a>
<?php
			} ?>
        </td>
    </tr>

	<tr id="statusRow">
    	<td style="padding-top:10px"><?php
			if ($snType == "Client Admin" || $snType == "System Admin"
			|| $snType == "Customer Service") {
				echo "*";
			} else {
				echo "&nbsp;&nbsp;";
			} ?>Account Status:
        </td>
        <td id="status" colspan="2" style="padding-top:10px">
<?php   if (($admin || $user_type == "Customer Service")
		&& $snUser <> $user_id && $newUser != 'Y') { ?>
            <select name="user_status" id="user_status" onchange="ChangedStatus()" >
<?php			if ($snType == "System Admin")
					$sql = "SELECT lu_value, lu_text FROM lu_user_status ORDER BY lu_order";
				else
					$sql = "SELECT lu_value, lu_text FROM lu_user_status WHERE lu_value <> 'System Admin' ORDER BY lu_order";
				OptionsFromQuery ($sql, 0, 1, $user_status); ?>
			</select>
<?php	} else {
			$tmp = $aryUserStatus[$user_status];
			echo $tmp["text"]; ?>
            <input type="hidden" name="user_status" id="user_status"
            	value="<?php echo $user_status; ?>" />
<?php	} ?>
			&nbsp;&nbsp;-&nbsp;&nbsp;<?php
		$ary = $aryUserStatus[$user_status];
		if ($snUser == $user_id) {
			echo $ary["self"];
			if ($user_status == "B") { ?>
				<span class="adiblue" style="padding-left:5px; font-size:80%">
					<b><i>Contact ResaleDocPro at (877) 278-5188 to resolve.</i></b>
				</span><?php
			}
		} else {
			echo $ary["user"];
		} ?>
        </td>

        <td style="padding-top:10px"><?php
            if ($snType == "System Admin") {
				echo 'Password:&nbsp;&nbsp;'; ?>
					<span style="font-variant:small-caps; font-weight:bold"><?php
				if ($user_pwd > '') echo $user_pwd;
				else echo "(not set)";?></span><?php
			} else {
            	echo '&nbsp;';
			}
            ?>
        </td>
    </tr>

    <tr id="pwdRow" style="vertical-align: middle">
        <td style="height:25px">&nbsp;&nbsp;Password:</td>
        <td><?php
			if ($newUser == "Y") {
				echo '&nbsp;';
			} elseif ($snUser == $user_id) { ?>
            	<a href="javascript:PwdChange('old')">Change your password.</a><?php
			} else { ?>
            	<a href="javascript:PwdEmail()">Send password email.</a><?php
            } ?>
        </td>
        <td><?php
			if ($snUser != $user_id || $snType == "System Admin") { ?>
        		<a href="javascript:PwdReset()">Reset user's password.</a><?php
			} else { ?>
            	&nbsp;<?php
			} ?>
        </td>
        <td>
<?php 		if (($snType == "System Admin" || $snType == "Client Admin") && $snUser != $user_id) { ?>
        		<a href="javascript:DeleteUser()">Delete this user.</a>
<?php		} else {  ?>
				&nbsp;
<?php		}	?>
		</td>
    </tr>

    <tr id="datesRow">
    	<td style="padding-top:10px">&nbsp;&nbsp;History:</td>
    	<td style="padding-top:10px"><span style="color: #FFFFFF"></span>User Since:&nbsp;&nbsp;
<?php 		if (!$user_created > '') echo "(New user.)";
			else echo date("M j, Y", strtotime($user_created));?>
        </td>
    	<td style="padding-top:10px">Last Login:&nbsp;&nbsp;
   	  <?php
			if (!$user_last_login > '')	echo "(Never)";
			else echo date("M j, Y H:i:s", strtotime($user_last_login));
?>		</td>
		<td style="padding-top:10px"><?php
			if ($_SESSION['sn_user_type'] == "System Admin"	&& isset($user_last_IP)) {
				echo 'Last IP:&nbsp;&nbsp;';
				if ($user_last_IP > '') echo $user_last_IP;
				else echo '(not available)';
			} else {
				echo '&nbsp;';
			} ?>
		</td>
    </tr>

    <tr id="notesRow" style="padding-top:5px">
    	<td>&nbsp;&nbsp;Notes:</td>
    	<td colspan="3" style="padding-top:5px">
    		<?php TextAreaCreate("user_notes", $user_notes, 64);?>
    	</td>
    </tr>

    <tr>
	    <td>&nbsp;</td>
        <td style="height: 40px; vertical-align: bottom; text-align: center">
    		<input type="button" name="cmdSave" id="cmdSave" value="Save" onclick="javascript: SubmitIt('update')" />
        </td>
        <td style="vertical-align: bottom; text-align: center">
            <input type="button" name="cmdCancel" id="cmdCancel" value="Back"
            	onclick="AskCancel()" />
			<input type="button" name="cmdCont" id="cmdCont" value="Finish Registration"
            	onclick="SubmitIt('continue')" />
        </td>
        <td>&nbsp;</td>
    </tr>
</table>

<div id="overlay" style="background-color:white">
	<div style="width:80%; height:80%; margin-left:auto; margin-right:auto; margin-top:75px;
		border-style:groove; border-width:thick; border-color:black; text-align:left">
		<p class="bigblue" style="text-align:center">
			Lender's Acknowledgement
		</p>
		<div style="margin-left:10px; margin-right:10px">
			<p style="text-align:center; font-size:115%; margin-top:5px; margin-bottom:5px"><b><?php
				if ($newUser == 'Y') { ?>
					By selecting that you are a "Lender" you are verifying that:<?php
				} else { ?>
					To continue being registered as a "Lender" you must verify that:<?php
				} ?></b>
			</p>
			<ol style="margin-right:10px">
				<li>You are a licensed lender or a licensed financial advisor in the state where a property for which you order a <i><u>Lender Information Report</u></i> is located.</li>
				<li>You understand that a <i><u>Lender Information Report</u></i>, <b>or any other Report provided through this website</b>, contains private information (data and documents) provided by a community association <b>solely for a single, specific funding transaction</b>.</li>
				<li>You accept that the <i><u>Lender Information Report</u></i>, or any other Report provided through this website, cannot be used for any other purpose<b> except a single, specific funding transaction</b> and cannot be provided to any other party <b>unless that party is directly related to that specific funding transaction</b>.</li>
				<li style="padding-bottom:0px">You acknowledge that any custom lender form uploaded for completion as part of an order must show the name of the lending institution that will be funding the proposed transaction.</li>
			</ol>
		</div>
		<div style="text-align:center">
			<input type="checkbox" name="lenderCheck" id="lenderCheck" />
			<span class="adiblue" style="padding-left:2px; font-weight:bold">
				By checking this box you verify that you have read and agree to the conditions listed above.
			</span>
			<p style="text-align:center; font-weight:bold; color:red">
				<i>If you do not agree to these conditions, you may not <?php
					if ($newUser == "Y") echo 'register';
					else echo 'continue to be registered';?> as a "Lender".<br>
					For many of our clients, you must be registered as a Lender to order
					a <u>Lender Information Report</u></i>.
			</p>
			<p style="text-align:center; margin-top:30px">
				<input type="button" name="cmdContinue" id="cmdContinue" value="Continue"
					onclick="LenderButtonClick()" />
			</p>
		</div>
	</div>
</div>

<script type="text/javascript">

	var uID 	= "<?php echo $user_id;?>"
	var sID 	= "<?php echo $snUser;?>";
	var uType	= document.getElementById("user_type").value;
	var sType	= "<?php echo $snType;?>";

	var admin 	= "<?php if ($admin) echo 'Y'; else echo 'N';?>";

	var uRel	= document.getElementById("user_relationship").value;
	var sRel 	= "<?php echo $snRel;?>";
	var uStatus = document.getElementById("user_status").value;
	var svd 	= document.getElementById("saved").value;
	var newUser	= document.getElementById("newUser").value;
	var newPublic=document.getElementById("newPublicUser").value;
	var cou 	= document.getElementById("user_country").value;
	var esc 	= document.getElementById("user_esc_block").value;
	var nUser   = "<?php echo $newUser;?>";
	var first	= "<?php echo $firstpass;?>";
	var eml 	= "<?php echo $bademail;?>";

	if (first == "Y" && uType == "Public User" && sType == "Public User" && uRel == "Lender"
			&& !(document.getElementById('user_terms_accepted').value > '')) {
		ChangedRel();
	}

// Hide/Display controls. Do this top to bottom, left to right.


// Turn off all optional rows.
	document.getElementById('userRow').style.display = "none";
	document.getElementById('insAssign').style.display = "none";
	document.getElementById('inclRow').style.display = "none";
	document.getElementById('mgrsRow').style.display = "none";
	document.getElementById('princRow').style.display = "none";
	document.getElementById('escrRow').style.display = "none";
	document.getElementById('relRow').style.display = "none";
	document.getElementById("emailConfRow").style.display = "none";
	document.getElementById("emailInspConfCol").style.display = "none";
	document.getElementById("emailInspRow").style.display = "none";

// Make visible again if needed.

// Links
	if (nUser == "Y" || (uID == sID && sType != "System Admin")) {
		document.getElementById("backlink").style.display = "none";
	}
	if (uType == "Insurance Agent" || svd == "N" || nUser == "Y"
	|| (uID == sID && sType != "System Admin")) {
		document.getElementById("orderslink").style.display = "none";
	}
	if (nUser == "Y" || svd == "N") {
		document.getElementById("homelink").style.display = "none";
	}

	if (newPublic == "Y") {
		document.getElementById('user_type').value = "Public User";
		uType = "Public User";
	}

	if (uType == "(Select)") {
		// leave all not visible

	} else if (uType == "Insurance Agent") {
		// leave relationship not visible.
		// show assign to all line if passes tests
		if (admin == "Y") {
			document.getElementById("insAssign").style.display = "";
		}

	} else if (uType == "Inspector") {
		// leave relationship not visible.
		// show line for alt email.
		document.getElementById("emailInspRow").style.display = "";

	} else {
		// make access visible
		var multi = <?php if (count($aryOffices) > 1) echo 'true'; else echo 'false';?>;
		if (multi && uRel == "Client" && (sType == "System Admin" || sType == "Client Admin")) {
			document.getElementById('officesRow').style.display = "";
		}

		// show relationship line
		if (uType == "System Admin") {
			uRel = "Other";
		} else if (!(uType == "Public User")) {
			uRel = "Client";
		} else {
			document.getElementById('relRow').style.display = "";
		}
		if (uRel == "(Select)") {
			// don't show any of the other lines
		} else if (uType == "Public User") {
			// only show the escrow payment line if atty or title
			if (uRel == "Attorney" || uRel == "Escrow / Title Company") {
				document.getElementById('escrRow').style.display = "";
			}
		} else if (uType == "System Admin") {
			document.getElementById('userRow').style.display = "";
		} else {
			// only client user types left
			// show checkboxes row
			document.getElementById("userRow").style.display = "";
			document.getElementById("inclRow").style.display = "";

			// Manager's link line.
			if (uType == "Manager" || uType == "Assistant"
			||  uType == "Client Admin" || uType == "Principal") {

				if (document.getElementById('user_mgr').checked
				||  document.getElementById('user_asst').checked) {
					document.getElementById('mgrsRow').style.display = "";
				}
				if (sType == "System Admin" || sType == "Client Admin" || sType == "Principal") {
					// don't disable
				} else {
					document.getElementById('user_mgr').disabled = true;
					document.getElementById('user_asst').disabled = true;
					document.getElementById('user_insp').disabled = true;
				}
			}

		// Financial Reports
			if (sType == "System Admin" || uRel == "Client") {
				document.getElementById('princRow').style.display = "";

				if (sType == "System Admin") {
					document.getElementById('princMsg').style.display = "none";
				} else {
					document.getElementById('princRadios').style.display = "none";
				}
			}
		} // end of uRel, uType tests
	} // end of uType != (Select)

// Escrow Block
	if (uType == "Public User" && newUser == "N") {
		// only the escrow payment line if atty or title
		if (uRel == "Attorney" || uRel == "Escrow / Title Company") {
			document.getElementById('escrRow').style.display = "";
		}
	}

// Account Status
	if (admin == "Y" || sType == "Customer Service") {
		if (!uID == sID) document.getElementById("status").style.display = "";
	}

// Password row
	if (admin == "Y" || sType == "Customer Service" || uID == sID) {
		// don't do
	} else {
		document.getElementById("pwdRow").style.display = "none";
	}

// Hide specific visible links/lines if record is being edited.
	var neworder = "<?php echo $neworder;?>";
	var ut = "<?php echo $_SESSION['sn_user_type'];?>";
	if (uStatus == "N" || nUser == "Y" || newUser == "Y" || svd == "N") {
		document.getElementById("insAssign").style.display = "none";
		document.getElementById('mgrsRow').style.display = "none";
		document.getElementById("pwdRow").style.display = "none";
		document.getElementById("emailsList").style.display = "none";
		document.getElementById('unfinishedlink').style.display = "none";
	} else {
		if (!(ut == "Public User") && neworder == 'Y') {
			document.getElementById('unfinishedlink').style.display = "";
		} else {
			document.getElementById('unfinishedlink').style.display = "none";
		}
	}


// Dates
	if (newUser == 'Y') document.getElementById("datesRow").style.display = "none";

// Notes
	if (admin == "N" && sType != "Customer Service") {
		document.getElementById("notesRow").style.display = "none";
	}

// Buttons
	if (uStatus == "D") svd = "Y";
	var saveBtn = document.getElementById("cmdSave");
	var cnclBtn = document.getElementById("cmdCancel");
	var contBtn = document.getElementById("cmdCont");
	var uid = "<?php echo $user_id;?>"
	var ever = "<?php echo $ever_saved;?>";
	var newpublic = "<?php echo $newPublicUser;?>";
	contBtn.style.display = "none";

	if (uid == "-1") {
		cnclBtn.value = "Cancel Registration";
		cnclBtn.disabled = false;
		saveBtn.disabled = false;

	} else {
		if (nUser == 'Y') {
			if (svd == 'Y') {
				saveBtn.disabled = true;
				cnclBtn.style.display = "none";
				contBtn.style.display = "";
				contBtn.disabled = false;
			} else {
				saveBtn.disable = false;
				contBtn.style.display = "";
				contBtn.disabled = true;
				cnclBtn.disabled = false;
			}
		} else {
			contBtn.style.display = "none";
			cnclBtn.style.display = "";
			if (svd == 'Y') {
				saveBtn.disabled = true;
				cnclBtn.value = "Return";
				cnclBtn.style.display = "";
			} else {
				saveBtn.disabled = true;
				cnclBtn.disabled = false;
			}
		}
	}

	// After-Load messages.
	var act = document.getElementById("action").value;
	if (act == "escrow") {
		if (esc == 'Y')		alert ('This user is now blocked from paying from escrow at closing.');
		else				alert ('This user is no longer blocked from paying from escrow at closing.');
	}

	if (act == "nodelete")
		alert ("User has already entered orders.  They cannot be deleted.\n\nYou can deactivate, instead.");
	if (act == "nodeleteagent")
		alert ("User is assigned as insurance agent for at least one association.  They cannot be deleted.\n\nYou can deactivate, instead.");
	if (act == "nodeletemanager")
		alert ("User is assigned as manager or assistant for at least one association.  They cannot be deleted.\n\nYou can deactivate, instead.");
	if (act == "nodeleteassistant")
		alert ("User is assigned as assistant for at least one association.  They cannot be deleted.\n\nYou can deactivate, instead.");
	if (act == "update") alert ("Your changes have been saved.");
	if (act == "newpublic") {
		var txt = "Your new account has been created.  Please review the information and make and save any needed changes.\n\n"
		+ "DOUBLE-CHECK YOUR EMAIL ADDRESS FOR ACCURACY.\n\n"
		+ "Click the 'Finish Registration' button when complete.\n\n"
		+ "IF YOU DO NOT CLICK THE FINISH REGISTRATION BUTTON YOU WILL NOT RECEIVE YOUR PASSWORD EMAIL.";
		alert(txt);
	}
	var txt = '';

	if (act == "pwdemail" && eml > '') {
		if (eml == "good") 	txt = "An email with the password has been sent.";
		else txt = "Our attempt to send the password email failed.  Please try again.\n\n"
			+ "If this problem persists, contact Tech Support.";
	}

	if (act == "pwdreset" && eml > '') {
		if (eml == "good") txt = "The password has been reset and a new password has been emailed.";
		else txt = "This user's password has been reset, but we were unable to send them an email.\n\n"
			+ "Please try clicking the 'Email Password' link. If the problem persists, contact Tech Support.";
	}

	if (act == "newother" && eml > '') {
		var txt = "The new account has been created";
		if (eml == "good") txt += ".  An email has been sent to the new user.";
		else txt += ", but we were unable to send them an email.\n\n"
			+ "Please try clicking the 'Email Password' link. If the problem persists, contact Tech Support.";
	}

	if (txt > '') alert(txt);

	HighlightBlankControls(document.adiUserInfo, "Lavender");
	HighlightRequiredFields();
//	document.getElementById("user_first").focus();

	var txt = '';
	if (act == "inschange") {

		if (sType == "Insurance Agent") txt = "Do you want to update the contact info for all of your assigned associations?";
		else txt = "Do you want to update this agent's contact info for all of his/her assigned associations?";
		txt = txt + "\n\n" + "Click OK to update or Cancel to leave as-is.";

		if (confirm(txt)) document.getElementById("action").value = "inscaupdate";
		else document.getElementById("action").value = "insnoupdate";

		document.adiUserInfo.submit();
	}

	if (act == "insupdated1" || act == "insupdated2") {
		var cnt = "<?php echo $insUpdateCount;?>";
		if (cnt == "0") {
			txt = "No associations were updated.  If this does not seem correct,"
				+ " contact Tech Support.";
		} else {
			txt = cnt + " associations were updated.";
		}
		alert(txt);

		if (!(act == "insupdated1")) {
			SubmitIt('cancel');
		}
	}

	document.getElementById("action").value = '';


	if (uType == "Public User" && uStatus == "B") {
		if (!(ut == "System Admin")) {
			DisableAllControls(document.adiUserInfo);
			document.getElementById('pwdRow').style.display = "none";
			alert("Your account is blocked. Please contact Tech Support at (877) 278-5188 for assistance.");
		}
	}

</script>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
