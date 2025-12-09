<?php

include_once("adiInclude.php");

SessionSet(false, "adiMain");

$backcolor = "rgb(#a00000)";
$fontcolor = "white";
$linkcolor = "white";

$backcolor = "#66CCFF";
$fontcolor = "black";
$linkcolor = "blue";


$backcolor = "white";
$fontcolor = "rgb(#a00000)";
$linkcolor = "blue";

/*
*/

if (!isset($_SESSION['sn_user_cam']))
	die("Missing user info. Please close your browser and log in again.");

// This resets the navigation array.
$_SESSION['sn_pages'] = array("adiMain.php");

// Unset temporary session vars.
unset($_SESSION['sn_order']);
unset($_SESSION['sn_delID']);
unset($_SESSION['sn_goodorder']);
unset($_SESSION['sn_goodemail']);
unset($_SESSION['sn_goodinsp']);
unset($_SESSION['sn_terms']);

// Association info
unset($_SESSION['sn_assn_f0']);
unset($_SESSION['sn_assn_f1']);
unset($_SESSION['sn_assn_f2']);
unset($_SESSION['sn_assn_sort']);
unset($_SESSION['sn_assn_dir']);
unset($_SESSION['sn_assn_s1']);
unset($_SESSION['sn_assn_s2']);
unset($_SESSION['sn_assn_s3']);
unset($_SESSION['sn_assn_mgr_id']);
unset($_SESSION['sn_assn_mgr_name']);
unset($_SESSION['sn_email_to']);
unset($_SESSION['sn_email_msg']);

// Chargeback info
unset($_SESSION['cgbk']);
unset($_SESSION['sn_cgbk_data']);
unset($_SESSION['sn_cgbk_rqstr']);
unset($_SESSION['sn_cgbk_card']);
unset($_SESSION['sn_cgbk_agent']);
unset($_SESSION['sn_cgbk_emails']);
unset($_SESSION['sn_cgbk_order']);

// Homes info
unset($_SESSION['sn_homes_cam']);
unset($_SESSION['sn_homes_assn']);
unset($_SESSION['sn_homes_addr']);
unset($_SESSION['sn_homes_f0']);
unset($_SESSION['sn_homes_f1']);
unset($_SESSION['sn_homes_f2']);
unset($_SESSION['sn_homes_f3']);
unset($_SESSION['sn_homes_sort']);
unset($_SESSION['sn_homes_dir']);
unset($_SESSION['sn_homes_s1']);
unset($_SESSION['sn_homes_s2']);
unset($_SESSION['sn_homes_s3']);

// Orders list info
unset($_SESSION['sn_orders_cam']);
unset($_SESSION['sn_orders_ca']);
unset($_SESSION['sn_orders_filter']);
unset($_SESSION['sn_orders_area']);
unset($_SESSION['sn_orders_report']);
unset($_SESSION['sn_orders_sort']);
unset($_SESSION['sn_orders_dir']);
unset($_SESSION['sn_orders_sch_fld']);
unset($_SESSION['sn_orders_sch_for']);
unset($_SESSION['sn_orders_page']);
unset($_SESSION['sn_orders_limit']);
unset($_SESSION['sn_orders_month']);
unset($_SESSION['sn_orders_year']);
unset($_SESSION['sn_orders_archived']);
unset($_SESSION['sn_orders_hidden']);
unset($_SESSION['sn_orders_user']);
unset($_SESSION['sn_orders_hardcopy']);
unset($_SESSION['sn_orders_ck']);

// User info
unset($_SESSION['sn_user_filter']);

unset($_SESSION['sn_users_cam']);
unset($_SESSION['sn_users_type']);
unset($_SESSION['sn_users_area']);
unset($_SESSION['sn_users_relationship']);
unset($_SESSION['sn_users_sort']);
unset($_SESSION['sn_users_dir']);
unset($_SESSION['sn_users_s1']);
unset($_SESSION['sn_users_s2']);
unset($_SESSION['sn_users_status']);

// Documents info
unset($_SESSION['sn_docs_cam']);
unset($_SESSION['sn_docs_area']);
unset($_SESSION['sn_docs_ca']);
unset($_SESSION['sn_docs_filter']);
unset($_SESSION['sn_docs_filter2']);
unset($_SESSION['sn_docs_filter3']);
unset($_SESSION['sn_docs_filterNot']);
unset($_SESSION['sn_docs_sort']);
unset($_SESSION['sn_docs_dir']);
unset($_SESSION['sn_docs_s1']);
unset($_SESSION['sn_docs_s2']);
unset($_SESSION['sn_docs_s3']);

// Inspections info
unset($_SESSION['sn_insp_cam']);
unset($_SESSION['sn_insp_ca']);
unset($_SESSION['sn_insp_f0']);
unset($_SESSION['sn_insp_f1']);
unset($_SESSION['sn_insp_f2']);
unset($_SESSION['sn_insp_sort']);
unset($_SESSION['sn_insp_dir']);
unset($_SESSION['sn_insp_s1']);
unset($_SESSION['sn_insp_s2']);
unset($_SESSION['sn_insp_user']);
unset($_SESSION['sn_insp_name']);
unset($_SESSION['sn_inspector']);
unset($_SESSION['sn_new_inspector']);

unset($_SESSION['sn_product']);
unset($_SESSION['sn_products_cam']);
unset($_SESSION['sn_products_sort']);
unset($_SESSION['sn_products_dir']);

unset($_SESSION['sn_user_old_email']);
unset($_SESSION['sn_user_info_changed']);
unset($_SESSION['sn_user_filter']);
unset($_SESSION['sn_closing']);
unset($_SESSION['sn_new_assn']);
unset($_SESSION['sn_order_hold']);
unset($_SESSION['sn_prod_list']);
unset($_SESSION['upload_form']);
unset($_SESSION['upload_type']);
unset($_SESSION['upload_path']);
unset($_SESSION['upload_old']);
unset($_SESSION['sn_approve_return']);
unset($_SESSION['sn_new_order_user']);

// For archiving routine.
unset($_SESSION['arc_starttime']);
unset($_SESSION['arc_clientfilesbefore']);
unset($_SESSION['arc_clientsizebefore']);
unset($_SESSION['arc_clientfilesafter']);
unset($_SESSION['arc_clientsizeafter']);
unset($_SESSION['arc_emailfilesbefore']);
unset($_SESSION['arc_emailsizebefore']);
unset($_SESSION['arc_emailfilesafter']);
unset($_SESSION['arc_emailsizeafter']);
unset($_SESSION['arc_diskspacebefore']);
unset($_SESSION['arc_diskspaceafter']);
unset($_SESSION['arc_archivespacebefore']);
unset($_SESSION['arc_archivespaceafter']);
unset($_SESSION['arc_totalclientfiles']);
unset($_SESSION['arc_totalclientsize']);
unset($_SESSION['arc_totalemailfiles']);
unset($_SESSION['arc_totalemailsize']);
unset($_SESSION['arc_totaldeletedfiles']);
unset($_SESSION['arc_aryCAMs']);
unset($_SESSION['arc_aryCAs']);
unset($_SESSION['arc_next_record']);
unset($_SESSION['arc_good_archive']);
unset($_SESSION['arc_number_files']);
unset($_SESSION['arc_avg_size']);
unset($_SESSION['arc_bytes_so_far']);

// Chargebacks
unset($_SESSION['cgbk_filter']);
unset($_SESSION['cgbk_sortBy']);
unset($_SESSION['cgbk_sortDir']);
unset($_SESSION['cgbk_searchFor']);
unset($_SESSION['cgbk_searchFld']);

// Credit Card Payments
unset($_SESSION['cc_order']);
unset($_SESSION['cc_order_number']);
unset($_SESSION['cc_name']);
unset($_SESSION['cc_addr']);
unset($_SESSION['cc_city']);
unset($_SESSION['cc_state']);
unset($_SESSION['cc_zip']);
unset($_SESSION['cc_email']);
unset($_SESSION['cc_phone']);
unset($_SESSION['cc_agent_name']);
unset($_SESSION['cc_agent_company']);
unset($_SESSION['cc_agent_email']);
unset($_SESSION['cc_agent_phone']);
unset($_SESSION['cc_amount_due']);
unset($_SESSION['cc_pmt_fee_diff']);
unset($_SESSION['cc_addl_fee']);
ClearPaymentCookies(true);

//Reset maintained session vars.
// NOTE: assn variables need to be maintained, not unset, to prevent PHP warnings.
$_SESSION['sn_assn'] 		= 0;
$_SESSION['sn_assn_cam']	= 0;
$_SESSION['sn_assn_new']	= 'N';
$_SESSION['sn_doc']			= 0;
$_SESSION['sn_home'] 		= 0;
$_SESSION['sn_insp']		= 0;
$_SESSION['sn_order'] 		= 0;		// -1 = New order in progress.
$_SESSION['sn_new_order']	= "N";
$_SESSION['sn_return']		= "";
$_SESSION['sn_nosession']	= "N";
$_SESSION['sn_client_submit'] = "N";

// Get user info.
$ut 	= $_SESSION['sn_user_type'];
$un 	= $_SESSION['sn_user_id'];
$ur		= $_SESSION['sn_user_rel'];
$uname 	= $_SESSION['sn_user_name'];
$useremail = $_SESSION['sn_user_email'];

if ($ut == "System Admin" || $ut == "Client Admin" || $ut == "Principal") {
	$admin = true;
} else {
	$admin = false;
}

if ($ut == "Public User") 	$_SESSION['sn_user'] = $_SESSION['sn_user_id'];
else $_SESSION['sn_user'] = 0;

if (!isset($_SESSION['sn_user_mgmt_reports'])) $_SESSION['sn_user_mgmt_reports'] = "N";

if (isset($_SESSION['sn_via'])) 	$via = $_SESSION['sn_via'];
else $via = 6;

if (isset($_GET['back']))			$action = "backbtn";
elseif (isset($_POST['action'])) 	$action = $_POST['action'];
else $action = '';

if ($action == "gotoord") {
	$findord = NullPost('findord');
	if ($findord > '') {
		$_SESSION['sn_order'] = $findord;
		session_write_close();
		header("location: adiOrderInfo.php?ord=" . $findord);
	}
}

// These are to initialize the fields for unfinished order.
$oldOrder = 'N';
$ord_report_type = '';
$ord_home_house = '';
$ord_home_street = '';
$ord_home_unit = '';
$ord_home_city = '';
$ord_home_state = '';
$ord_home_zip = '';

// These are for the regular Main page.
$err = '';
$lnk = '';
$camname = '';
$jenark = false;
$software = '';
$cam_offices = '';
$aryOffices = array();
$cam_name_display = '';
$gotoord = '';

// dashboard defaults
$cam_collect_unclosed 	= "Y";
$cam_admin_fee_tracking = "Y";
$cam_use_submit_step 	= "Y";
$cam_doc_warning_days 	= 30;
$cam_inspections_enable = "N";
$cam_insurance_info_default = "I";
$showinsp = false;

// if office has changed, change values.
$newcam = NullPost('newcam', -1);
if ($newcam > 0) $_SESSION['sn_user_cam'] = $newcam;

// Get the client settings.
if ($via > 5) 							$cam	= $via;
elseif ($_SESSION['sn_user_cam'] > 0) 	$cam 	= $_SESSION['sn_user_cam'];
elseif ($_SESSION['sn_client'] > 0) 	$cam 	= $_SESSION['sn_client'];
elseif (isset($_POST['cam'])) 			$cam 	= $_POST['cam'];
else 									$cam 	= 6;

$conn = ConnectDB();

// Get client info.
if ($cam > 0) {
	$sql = "SELECT cam_name AS camname, cam_alias AS camalias, cam_software_acctng AS software, "
		.	"cam_alias AS camalias, cam_offices, cam_inspections_enable, cam_collect_unclosed, "
		.	"cam_admin_fee_tracking, cam_use_submit_step, "
		.	"cam_doc_warning_days, cam_insurance_info_default "
		.	"FROM cam WHERE cam_id = " . $cam;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to retrieve client info.  Error was:<br>" . mysqli_error($conn);

	} elseif (mysqli_num_rows($qry) == 0) {
		mysqli_free_result($qry);
		mysqli_close($conn);
		die("Invalid client ID.  Please email <a href="
			. '"mailto: support@resaledocpro.com">Tech Support</a>'
			. ' or phone (877) 278-5188 for assistance.');

	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		if ($software == "Jenark") $jenark = true;
		$_SESSION['sn_via'] 		= $cam;
		$_SESSION['sn_client'] 		= $cam;
		$_SESSION['sn_client_name'] = $camname;
		$_SESSION['sn_client_alias']= $camalias;
		mysqli_free_result($qry);
	}

} else {
	$camname = '';
	$camalias = '';
	$_SESSION['sn_via'] = -1;
	$_SESSION['sn_client'] = 0;
	$_SESSION['sn_client_name'] = '';
	$_SESSION['sn_client_alias'] = '';
}

// Get inspector flag.
if ($err == "") {
	$sql = "SELECT user_insp, user_offices "
		.	"FROM users WHERE user_id = " . $un;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed getting user settings: <br>" . mysqli_error($conn)
			.	"<br>SQL: " . $sql;
	} elseif (mysqli_num_rows($qry) > 0) {
		$row = mysqli_fetch_row($qry);
		if ($row[0] == "Y") {
			$showinsp = true;
			$_SESSION['sn_insp_user'] = $un;
		}
		$user_offices = $row[1];
		mysqli_free_result($qry);
	} else {
		mysqli_free_result($qry);
	}
}

if ($err == '' && $action == "killold") {
	$sql = "DELETE FROM orders_temp WHERE ord_rqstr_id = " . $_SESSION['sn_user_id'];
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to delete old order.  Please contact Tech Support for assistance."
			 . "Error: " . mysqli_error($conn) . '<br>SQL was: ' . $sql;
	} else {
		$lnk = "adiNewOrder1.php";
		$_SESSION['sn_order'] = -1;
		$action = "goto";
	}
}

if (isset($_POST['uid']) && $_POST['uid'] == 'Y') {
	$_SESSION['sn_user'] = $_SESSION['sn_user_id'];
	$lnk = "adiUserInfo.php";
	$action = "goto";
}

if ($err == '') {
	$sql = "SELECT ord_report_type, ord_lender_id, ord_home_house, ord_home_street, ord_home_unit, "
		 . "ord_home_city, ord_home_state, ord_home_zip, ord_escrow_num, ord_lender_spcl_data, "
		 . "ord_ca, cam_code AS temp_cam_code, lender_hud_data.* "
		 . "FROM orders_temp "
		 . "INNER JOIN cam ON ord_cam = cam_id "
		 . "LEFT JOIN lender_hud_data ON ord_entered_by = HUD_entered_by AND HUD_ord = -1 "
		 . "WHERE ord_entered_by = " . $_SESSION['sn_user_id'];
	$qry = mysqli_query($conn, $sql);

	if (!$qry) {
		$err = "Unable to check for pending order.  Please contact Tech Support for assistance."
			 . "Error: " . mysqli_error($conn) . '<br>SQL was: ' . $sql;
	} elseif (mysqli_num_rows($qry) == 0) {
		// no unfinished order
		mysqli_free_result($qry);
	} else {
		$oldOrder = 'Y';
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
	}
}

//echo 'offices- cam: ' . $cam_offices . ' user: ' . $user_offices . '<br>';

if ($cam_offices > '' && $user_offices > '') {
	// if key is found in both places, add to array.
	$a1 = explode(",", $cam_offices);
	$a2 = explode("|", $user_offices);
	foreach($a2 as $c) {
		if (in_array($c, $a1)) {
			$aryOffices[$c] = "";
		}
	}
	// add the alias to show.
	if (count($aryOffices) > 0) {
		foreach ($aryOffices as $i => $v) {
			$sql = 'SELECT cam_alias FROM cam WHERE cam_id = ' . $i;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error('CAM offices query failed: ' . mysqli_error($conn));
				$aryOffices = array();
				break;
			} elseif (mysqli_num_rows($qry) == 0) {
				trigger_error('No alias returned for cam_id ' . $i . ".");
				$aryOffices = array();
				mysqli_free_result($qry);
				break;
			} else {
				$row = mysqli_fetch_row($qry);
				$aryOffices[$i] = ReadPrep($row[0]);
				mysqli_free_result($qry);
			}
		} // end of foreach
	} // end of count > 0
}
//echo print_r($aryOffices, true);

if ($action == "goold") {
	$_SESSION['sn_order'] = -1;
	if (!$ord_report_type > '') {
		$lnk = "adiNewOrder2.php";

	} elseif ($ord_report_type == "Lender") {
		if ($ord_lender_id == -2) {
			// no form type selected
			$lnk = "adiNewOrder2a.php";
		} elseif ($ord_lender_id == -1) {
			// standard selected
			$lnk = "adiNewOrder2.php";
		} else {
			// see if special lender fields are there
			$goodlenderdata = true;
			if (strlen($ord_lender_spcl_data) == 0) {
				$lnk = "adiNewOrder2c.php";
			} else {
				$a = explode("|", $ord_lender_spcl_data);
				for ($x=0; $x<7; $x++) {
					if ($x != 5 && strlen($a[$x]) == 0) {
						$goodlenderdata = false;
						break;
					}
				}
				if (!$goodlenderdata) {
					$lnk = "adiNewOrder2c.php";
				} else {
					if ($ord_lender_id == 0) {
						// manual form
						$path = $siteroot . "/clients/" . $temp_cam_code . "/" . $ord_ca
							. "/forms/" . $_SESSION['sn_user_id'] . "_BlankLender.pdf";
						if (!is_file($path)) {
							$lnk = "adiNewOrder2a.php";
						} else {
							$lnk = "adiNewOrder3.php";
						}
						clearstatcache(true);
					} elseif ($ord_lender_id != 114 && $ord_lender_id != 115) {
						// not a HUD form
						$lnk = "adiNewOrder3.php";

					} else {
						// verify HUD data
						if (is_null($HUD_id) || strlen($lender_FAHC) != 10) {
							$lnk = "adiNewOrder2c.php";
						} else {
							$goodlenderdata = true;
							if ($ord_lender_id == 115) {	// HUD 9991
								if (strlen($HUD_Section3) == 0 || strlen($HUD_Section4) == 0
								 || strlen($HUD_FHA_Case) == 0) {
									$goodlenderdata = false;
								}
							} else { // HUD 9992
								if (strlen($HUD_Review) == 0 || strlen($HUD_Approval) == 0
								 || strlen($submitter_type) == 0 || strlen($submitter_email) == 0
								 || strlen($submitter_name) == 0 || strlen($submitter_company) == 0
								 || strlen($submitter_addr) == 0 || strlen($submitter_city) == 0
								 || strlen($submitter_state) == 0 || strlen($submitter_zip) == 0
								 || strlen($submitter_phone) == 0 || strlen($submitter_tax_ID) == 0
								 || strlen($submitter_FHA_ID) == 0) {
									$goodlenderdata = false;
								}
							}
							if ($goodlenderdata) {
								$lnk = "adiNewOrder3.php";
							} else {
								$lnk = "adiNewOrder2c.php";
							}
						} // end of HUD ID and FHA ID are there
					} // end of lender ID tests
				} // end of no missing special data fields
			} // end of special data is > ''
		} // end of lender ID not -1 or -2

	} else {
		// unfinished report is not a lender report
		$lnk = "adiNewOrder3.php";
	}
	$action = "goto";
}

if ($action == "neworder") {
	$_SESSION['sn_order'] = -1;
	$lnk = 'adiNewOrder1.php';
	$action = "goto";
}

if (count($aryOffices) > 0) $cam_name_display = HTMLPrep($camalias);
else $cam_name_display = HTMLPrep($_SESSION['sn_client_name']);

mysqli_close($conn);

if ($action == "goto" && $lnk > '') {
	session_write_close();
}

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
	.form-control:focus {
		  border-color: #a00000 !important;
		  hover-color: #a00000 !important;
		  focus-color: #a00000 !important;
    }
	input {
		border-color: #a00000 !important;
		hover-color: #a00000 !important;
		focus-color: #a00000 !important;
	}
    /* Simple Sidebar Styles */
    .sidebar {
        min-height: calc(100vh - 80px);
        box-shadow: inset -1px 0 0 rgba(0, 0, 0, .1);
    }
 </style>




<meta http-equiv="Content-Type" content="text/html; charset=utf-8" /><?php
if ($_SESSION['sn_user_type'] == "Public User") { ?>
	<meta http-equiv="Refresh" content="600;url=adiSessionExpired.php?why=expired&caller=adiMain"><?php
} else { ?>
	<meta http-equiv="Refresh" content="3600;url=adiSessionExpired.php?why=expired&caller=adiMain"><?php
} ?>
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Cache-control" content="no-cache">

<title>Main Menu</title>

<!-- Testing change to use enter for tab in order search box.
	Simply turning it off will, hopefully, make the form submit.
	<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>
-->

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
a { color:rgb(#a00000); text-decoration:none }
a:hover { color:rgb(#a00000); font-weight:bold; font-size:105%; text-decoration:underline }
a.red { color:#F00 }
a.black { color:#000 }
</style>

<script type="text/javascript">

var lnk = "<?php echo $lnk;?>";
var actn = "<?php echo $action;?>";

if (actn == "backbtn") {
	alert("Please do not use your browswer's Back button.  Navigate only by using the buttons and links we provide.");
}

if (lnk > '' && actn == "goto") {
//	alert(lnk);
	window.location.replace(lnk);
}

function Admins()
{
	window.location.replace("adiAdminUtilities.php");
}

function Maintenance()
{
	window.location.replace("adiSystemMaintenance.php");
}

function Attorneys()
{
	var url = 'adiAttorneys.php';
	var params = "toolbar=0, location=0, directories=0, status=0, menubar=0, scrollbars=1, resizable=1, width=675, height=520";
	var newWin = window.open(url, "Attys", params);
	newWin.moveTo(150, 75);
}

function ShowChargebacks()
{
	window.location.replace("adiChargebacksList.php");
}


function ClientSettings()
{
	var clnt = document.getElementById('cam').value;
	if (clnt == 0) {
		alert ("You must first select a CAM.");
	} else {
		MoveForward('clients');
	}
}

function HTMLCSS()
{
	window.open("HTML_To_CSS.php", "css", "width=1000, height=750, resizable=1, scrollbars=1");
}


function Logout()
{
//	if (confirm("Are you sure that you want to log out?"))
	var via = "<?php echo $_SESSION['sn_via'];?>";
	var lnk = "adiLogout.php?via=" + via;
	window.location.replace(lnk);
}

function MgmtFirms()
{
	var url = 'adiMgmtFirms.php';
	var params = "toolbar=0, location=0, directories=0, status=0, menubar=0, scrollbars=1, resizable=1, width=675, height=520";
	var newWin = window.open(url, "MgmtFirms", params);
	newWin.moveTo(150, 75);
}

function MoveForward(page)
{
	var url = '';
//	if (page == 'agent')	url = 'adiAgentCAs.php';
//	if (page == 'agents')	url = 'adiAgentList.php';
	if (page == 'assns') 	url = 'adiAssnList.php';
	if (page == 'billing')	url = 'adiBilling.php';
	if (page == 'clients')	url = 'adiClientInfo.php';
	if (page == 'docs')		url = 'adiDocList.php';
	if (page == 'homes') 	url = 'adiHomeList.php';

//	if (page == 'inspect') 	url = 'adiInspectionList.php?from=main';

	if (page == 'utilities')	url = 'adiUtilities.php';
//	if (page == 'insurance')	url = 'adiInsurance.php';

//	if (page == 'jenark')	url = 'adiJenarkImport.php';
//	if (page == 'jenarkinfo')	url = 'adiJenarkInfo.php';
	if (page == 'lenders')	url = 'adiLenderList.php';
	if (page == 'orders') 	url = 'adiOrderList.php';
	if (page == 'personal')	url = 'adiUserInfo.php';
	if (page == 'products') url = 'adiProductList.php';
	if (page == 'users') 	url = 'adiUserList.php';
	if (page == 'reports')	url = 'adiMgmtReports.php';
	if (page == 'billing2')	url = 'adiBilling2.php';

//	if (page == 'appraiser') url = 'adiInfoPage.php?type=appraiser';
//	if (page == 'realtor') 	url = 'adiInfoPage.php?type=realtor';

	if (url == '') {
		alert("That option is not available.");
	} else {
		window.location.replace(url);
	}
}

function MySQL()
{
	window.open("CreatePHP.php", "mysql", "width=1000, height=750, resizable=1, scrollbars=1");
}

function NewCAM(ctl)
{
	var select_list_field = ctl;
	var idx = ctl.selectedIndex;
	document.getElementById("camname").value = ctl.options[idx].text;
	SubmitIt('');
}

function NewOrder()
{
	var oldord = "<?php echo $oldOrder;?>";
	if (oldord == "Y") {
		var msg = "You have an order that you have started but not yet completed.  If you begin a " +
				  "new order, the earlier one will be deleted.\n\n" +
				  "Click 'OK' to delete the old order and begin a new one, or 'Cancel' to go back.";
		if (confirm(msg)) {
			SubmitIt('killold');
		}
	} else {
		SubmitIt('neworder');
	}
}

function OrderSearch()
{
	var ord = document.getElementById('findord').value;
	if (ord == '') return;
	if (ord.length > 8) ord = ord.substring(4);	// CWD_00000004

	// remove non-numeric
	ord = ord.replace(/[^0-9]/g, '');

	// remove leading zeros
	ord = ord.replace(/^0+/, '');

	if (isNaN(parseInt(ord))) {
		alert("Invalid: " + ord);
		document.getElementById('findord').value = '';
	} else {
		SubmitIt('gotoord');
	}
}

function Pages()
{
	window.open("Pages.php", "pages", "width=200, height=400");
}

function Personal()
{
	var ut = "<?php echo $_SESSION['sn_user_type'];?>";
	var un = "<?php echo $_SESSION['sn_user_name'];?>";
	if (ut == "Public User" && un > '') {
		alert("You cannot view/edit your user settings while logged in as a Public User.");
	} else {
		document.getElementById("uid").value = 'Y';
		SubmitIt('');
	}
}

function PHP()
{
	window.open("PHP.php", "php");
}

function Session()
{
	window.open("Session.php", "session", "width=350, height=650, scrollbars=1");
}

function ShowPrivacy()
{
	var rand = Math.floor((Math.random() * 1000) + 1);
	var url = "adiPrivacy.html?r=" + rand;
	var atr = "width=650, height=750, resizable=yes, scrollbars=yes, toolbar=no, location=no, directories=no, status=no, menubar=no";
	window.open(url,"privacy" + rand,atr);
}

function ShowRevenueDialog()
{
	var url = "adiRevenueDialog.html";
	var opt = "location=0, status=0, toolbar=0, menubar=0, directories=0, width=750, height=450, "
			+ "top=50, left=200, scrollbars=1";
	window.open(url, "revenueDlg", opt);
}

function ShowTerms()
{
	// Add logic to modify what is shown based upon user type.
	alert("Our terms of use are not available at this time.");
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
//	EnableAllControls(document.adiMain);
	document.adiMain.submit();
}

function SwitchCAMs(cam)
{
	document.getElementById('newcam').value = cam;
	SubmitIt('');
}

</script>

<style type="text/css">

td.dashspace {
	padding-top:8px;
}
td.dashind {
	padding-left:10px;
}
td.dashbold {
	font-weight:bold;
}
td.dashright {
	text-align:right;
}
td.dashred {
	color:red;
}
</style>

</head>

<body>
<div class="container-fluid">

<form name="adiMain" action="adiMain.php" method="post">
<?php PageHeader('Main Menu');?>

<nav class="navbar navbar-light bg-light d-md-none mb-3">
  <div class="container-fluid">
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <span class="navbar-brand mb-0 h1">Menu</span>
  </div>
</nav>
<input type="hidden" name="camname" id="camname" 	value="<?php echo $camname;?>" />
<input type="hidden" name="action"  id="action"  	value="<?php echo $action;?>" />
<input type="hidden" name="uid" 	id="uid" 	 	value="N" />
<input type="hidden" name="usertype" id="usertype" 	value="" />
<input type="hidden" name="newcam"	id="newcam"		value="-1" />

<?php
	if ($_SESSION['sn_user_type'] == "System Admin") {	?>
    <div class="row mt-2">
	<div class="col text-center">
            <input type="button" class="btn btn-outline-danger btn-sm" value="Billing"	onclick="MoveForward('billing')" />&nbsp;
            <input type="button" class="btn btn-outline-danger btn-sm" value="Admin Utilities" 	onclick="Admins()" />&nbsp;
            <input type="button" class="btn btn-outline-danger btn-sm" value="Chargebacks" onclick="ShowChargebacks()" />&nbsp;
            <?php if($un == 3) { ?>
	            <input type="button" class="btn btn-outline-danger btn-sm" value="Pages" 		onclick="Pages()" />&nbsp;
	            <input type="button" class="btn btn-outline-danger btn-sm" value="Session" 	onclick="Session()" />&nbsp;
	            <input type="button" class="btn btn-outline-danger btn-sm" value="PHP" 		onclick="PHP()" />&nbsp;
	            <input type="button" class="btn btn-outline-danger btn-sm" value="MySQL" 		onclick="MySQL()" />&nbsp;
	        <?php } ?>
		<input type="button" class="btn btn-outline-danger btn-sm" value="Maintenance"	onclick="Maintenance()" />&nbsp;
        </div>
	</div>
<?php
	}
?>

<div class="row mt-3">
    <!-- Sidebar Navigation -->
    <div id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
        <div class="position-sticky pt-3">
            <h5 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted d-none d-md-block">
              <span>Actions</span>
            </h5>
            <div class="list-group list-group-flush">
                <?php
                $c = count($aryOffices);
                $x = 1;
                if ($c > 0) {
                    foreach($aryOffices as $i => $v) { ?>
                        <a href="javascript: SwitchCAMs('<?php echo $i;?>')" class="list-group-item list-group-item-action">Switch to <?php echo $v;?></a><?php
                    }
                }

                if ($oldOrder == 'Y') {
                    $oldtext = '';
                    if ($ord_report_type > '') $oldtext .= $ord_report_type . " for ";
                    $oldtext .= trim($ord_home_house . " " . $ord_home_street);
                    if ($ord_home_unit > '') $oldtext .= " # " . $ord_home_unit;
                    if ($ord_escrow_num > '') {
                        if ($ord_report_type == "Escrow") $oldtext .= "<br>Escrow # ";
                        elseif ($ord_report_type == "Lender")	$oldtext .= "<br>Loan # ";
                        $oldtext .= $ord_escrow_num;
                    }
                    ?>
                    <a href="javascript: SubmitIt('goold')" class="list-group-item list-group-item-action list-group-item-warning">
                        <b>Finish Incomplete Order</b><br>
                        <small><?php echo $oldtext;?></small>
                    </a>
                <?php
                } ?>

                <a href="javascript: NewOrder()" class="list-group-item list-group-item-action text-danger fw-bold">Start a New Order</a>

                <?php
                if ($ut == "Public User") {	?>
                    <a href="javascript: MoveForward('orders')" class="list-group-item list-group-item-action">My Orders</a><?php
                } else { // everyone else

                    if ($ut != "Doc Admin" && $ut != "Inspector" && $ut != "Insurance Agent") { ?>
                        <a href="javascript: MoveForward('orders')" class="list-group-item list-group-item-action">Orders</a><?php
                    }

                    if ($ut != "Inspector") { ?>
                        <a href="javascript: MoveForward('assns')" class="list-group-item list-group-item-action">Associations</a><?php
                        if ($ut != "Doc Admin") { ?>
                            <a href="javascript: MoveForward('homes')" class="list-group-item list-group-item-action">Homes</a><?php
                        }
                    }
                    if ($_SESSION['sn_can_docs'] == "Y") { ?>
                        <a href="javascript: MoveForward('docs')" class="list-group-item list-group-item-action">Documents</a><?php
                    }
                    if ($admin || $ut == "Customer Service") { ?>
                        <a href="javascript: MoveForward('users')" class="list-group-item list-group-item-action">Users</a><?php

                    if ($admin || $ut == "Principal") { ?>
                        <a href="javascript: MoveForward('utilities')" class="list-group-item list-group-item-action">Client Utilities</a>
                        <a href="javascript: MoveForward('reports')" class="list-group-item list-group-item-action">Management Reports</a><?php

                        if ($cam > 0) { ?>
                            <a href="javascript: ClientSettings()" class="list-group-item list-group-item-action">Client Settings</a><?php
                        } ?>
                        <a href="javascript: MoveForward('products')" class="list-group-item list-group-item-action">Offered Reports</a><?php
                    } ?>

                        <a href="javascript: MoveForward('lenders')" class="list-group-item list-group-item-action">Automated Lender Forms</a>
                        <a href="javascript: Attorneys()" class="list-group-item list-group-item-action">Attorneys</a>
                        <a href="javascript: MgmtFirms()" class="list-group-item list-group-item-action">Other Management Firms</a><?php
                    }
                }
                // These 3 are for all users.
                ?>
                <a href="javascript: Personal()" class="list-group-item list-group-item-action">Edit Personal Settings</a>
                <a href="javascript: ShowPrivacy()" class="list-group-item list-group-item-action">Privacy Policy</a>
                <a href="javascript: Logout()" class="list-group-item list-group-item-action">Log Out</a>
            </div>
        </div>
    </div>

    <!-- Main Content Area -->
    <div class="col-md-9 col-lg-10 px-md-4">
        <!-- Top Info Row -->
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
            <div>
                <h1 class="h2 text-danger"><?php echo $_SESSION['sn_user_short_name'];?></h1>
                <?php if ($cam != 6) { ?>
                    <span class="adiblue fs-5"><b><?php echo $cam_name_display; ?></b></span>
                    <small class="text-muted">(Via = <?php echo $_SESSION['sn_via'];?>)</small>
                    <input type="hidden" name="cam" id="cam" value="<?php echo $cam;?>" />
                <?php } ?>
            </div>

            <?php if ($ut != "Public User") { ?>
            <div id="ordersearchRow" class="input-group mb-3" style="max-width: 300px;">
                <span class="input-group-text fw-bold adiblue">Go to Order:</span>
                <input type="text" class="form-control" name="findord" id="findord" value=""
                    onchange="OrderSearch()" placeholder="Order #" />
            </div>
            <?php } ?>
        </div>

        <div class="alert alert-warning text-center fw-bold" role="alert">
            Important! Do not use your browser's "Back" button. Navigate <u>only</u> by using the buttons and links we provide.
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="card mb-3 border-danger">
                    <div class="card-body">
                        <?php
                        if ($admin || $ut == "Customer Service") { ?>
                            <h4 class="card-title text-center">Welcome to Resale Doc Pro!</h4>
                            <p class="card-text">This new resale reports program is very similar to one you've used before. We hope it meets your needs and you find it easy to use.</p>
                            <p class="card-text"><small><b>Questions?</b> - We try to make all of our program features as self-explanatory as possible but, if you have any questions, or just need a "refresher", contact Tech Support. We can walk you through the process, and even show you how it's done using Microsoft Teams!</small></p>
                            <p class="card-text"><small><i>If you find issues with the program or just need a little assistance, help is available by calling Bruce Springthorpe at (336) 648-7218 or by emailing him at <a href="mailto: bruce@resaledocpro.com">bruce@resaledocpro.com</a>. Direct all public users to our voice mail line at (877) 278-5188 or have them email Tech Support at <a href="mailto:support@resaledocpro.com">support@resaledocpro.com</a>. Please do <u>not</u> provide the direct contact information to a public user unless specifically told it is OK to do so.</i></small></p>
                        <?php
                        } elseif ($ut == "Public User") { ?>
                            <h4 class="card-title text-center">Please Note!</h4>
                            <p class="card-text fs-5">It is <u>your</u> responsibility to ensure that you select the correct home/unit when placing your order. <b>NO</b> refunds will be made if you order for the wrong property.</p>

                            <?php if($_SESSION['sn_user_rel'] == "Lender") { ?>
                                <h5 class="mt-3">For Lenders...</h5>
                                <p class="card-text">The latest release of our Automated Lender Forms system makes it easier for you to find and select the correct Automated Form you need for your order. We show you a list of financial institutions where you select the correct one, then a list of the forms available for that institution. We offer FannieMae/HUD forms used by institutions from around the country, so please check the lists carefully <u>before</u> you upload a form to be manually completed. Using one of our Automated Lender Forms gets your order delivered more quickly <i>and</i> could save you money!</p>
                                <p class="card-text"><small>Links on the pages allow you to view the form you selected to be sure it's the correct one. You should do that and, if you have a newer version of a form than the one we offer, please <a href="mailto:support@resaledocpro.com?subject=Newer%20Version%20of%20Lender%20Form">email it to us</a> and we'll update the one in our system.</small></p>
                            <?php } ?>

                            <h5 class="mt-3">Your Orders Are Just a Click Away</h5>
                            <p class="card-text">The "Your Orders" dashboard to the right summarizes your orders. By clicking there, or on "My Orders" at the left, you can see all of the orders in which you are involved, not just those that you entered. As long as your email address was included in the order, the order will appear in your list. You can check the status of your orders there and even see all of the details.</p>
                            <p class="card-text"><small><i>Should you need help, call our toll-free Tech Support voice mail line and leave a message. The number is (877) 278-5188 and we return calls from 10:00 am until 7:00 pm Eastern time, M-F. You can also <u><a href="mailto:support@resaledocpro.com?subject=Need%20help%20with%20website">send an email to Tech Support</a></u>. Be sure to include your order number, if one has been assigned, and the best time and way to reach you.</i></small></p>
                        <?php
                        } else { // All other "client" users.
                            if ($ut == "Manager" || $ut == "Assistant") { ?>
                                <h4 class="card-title text-center">Budget Season</h4>
                                <p class="card-text">New budgets are being prepared! If your payment amounts are changing, you should update them here at least 30 days in advance so that the new amounts are disclosed to buyers.</p>
                                <p class="card-text">Remember that, if you have edit privileges, you can use the link in the "Assessments" section on page CA Settings 3 to update the payment amounts for all of the homes in an association. You can set all payments to a fixed amount, update existing payment amounts by "x" dollars, or update them by a percentage. Contact us if you have any questions using the page.</p>
                            <?php }

                            if ($_SESSION['sn_can_edit'] == "Y") { ?>
                                <h4 class="card-title text-center">Check Your Dashboard!</h4>
                                <p class="card-text mb-4">The System Status dashboard to the right shows everything going on with your associations. If you see a red number, it means that something needs your attention. It may be a rush order, associations with settings that need to be reviewed, or expired association documents. Just click the item heading and you'll be taken directly to the proper place.</p>
                            <?php } ?>

                            <p class="card-text"><b>Currently, your account allows you to:</b></p>
                            <ul>
                                <?php
                                if ($_SESSION['sn_can_enter'] == "Y") 	echo '<li>Enter new orders.</li>';
                                if ($_SESSION['sn_can_submit'] == "Y") 	echo '<li>Submit an order for approval.</li>';
                                if ($_SESSION['sn_can_approve'] == "Y") echo '<li>Approve an order for delivery.</li>';
                                if ($_SESSION['sn_can_deliver'] == "Y") echo '<li>Email a completed order to the customer.</li>';
                                if ($_SESSION['sn_can_print'] == "Y") 	echo '<li>Print hardcopy orders.</li>';
                                if ($_SESSION['sn_can_ship'] == "Y") 	echo '<li>Ship hardcopy orders.</li>';
                                if ($_SESSION['sn_can_inspect'] == "Y") echo '<li>Enter inspection results.</li>';
                                if ($_SESSION['sn_can_release'] == "Y") echo '<li>Release holds on orders.</li>';
                                if ($_SESSION['sn_can_pay'] == "Y") 	echo '<li>Accept and enter payments for orders.</li>';
                                if ($_SESSION['sn_can_docs'] == "Y") 	echo '<li>Manage, upload and delete association documents.</li>';
                                if ($_SESSION['sn_can_cancel'] == "Y") 	echo '<li>Cancel an order.</li>';
                                if ($_SESSION['sn_can_edit'] == "Y") 	echo '<li>Edit associations, homes and orders.</li>';
                                ?>
                            </ul>
                            <p class="card-text">Should you find that you need to perform other functions in the system, please contact your supervisor.</p>
                            <p class="card-text mt-3"><b>We're here to make your work easier!</b> But, if you need assistance, please contact our Tech Support department at <a href="mailto:support@resaledocpro.com">Tech Support Email</a>. We'll get back to you quickly.</p>
                        <?php } ?>
                    </div>
                </div>
            </div>

            <!-- Dashboard Column -->
            <div class="col-md-4">
                <div class="card mb-3 shadow-sm" id="dashboard">
                    <div class="card-header bg-danger text-white">System Status</div>
                    <div class="card-body">
                        Loading...
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php session_write_close(); ?>

<script type="text/javascript">
	var userid = "<?php echo $un;?>";
	var usercam = "<?php echo $cam;?>";
	var ut	= "<?php echo $ut;?>";

	var xmlhttp;
	xmlhttp = new XMLHttpRequest();
	xmlhttp.onreadystatechange=function() {
		if (xmlhttp.readyState==4 && xmlhttp.status==200) {
		    txt = xmlhttp.responseText;
		    if (txt.substring(0,4) == "JSON") {
			alert(txt);
			return;
		    }
			document.getElementById('dashboard').innerHTML = txt;
		}
	} // end of callback function

	var url = "ajax_dashboard.php?id=" + userid + "&cam=" + usercam + "&ut=" + ut;
	xmlhttp.open("GET", url, true);
	xmlhttp.send();

	var ut = "<?php echo $ut;?>";
	if (ut == "Public User") {
		var srch = document.getElementById('ordersearchRow');
		if (srch) srch.style.display = "none";
	} else {
		var findord = document.getElementById('findord');
		if (findord) findord.focus();
	}

</script>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
