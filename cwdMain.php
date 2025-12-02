<?php

include_once("adiInclude.php");

SessionSet(false, "adiMain");


if (!isset($_SESSION['sn_user_cam']))
    die("Missing user info. Please close your browser and log in again.");

// This resets the navigation array.
$_SESSION['sn_pages'] = array("adiMain.php");

// Unset temporary session vars.
unset($_SESSION['sn_delID']);
unset($_SESSION['sn_goodorder']);
unset($_SESSION['sn_goodemail']);
unset($_SESSION['sn_goodinsp']);
unset($_SESSION['sn_terms']);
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

unset($_SESSION['cgbk']);
unset($_SESSION['sn_cgbk_data']);
unset($_SESSION['sn_cgbk_rqstr']);
unset($_SESSION['sn_cgbk_card']);
unset($_SESSION['sn_cgbk_agent']);
unset($_SESSION['sn_cgbk_emails']);
unset($_SESSION['sn_cgbk_order']);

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

if ($ut == "Public User") 	$_SESSION['sn_user'] 	= $_SESSION['sn_user_id'];
else	$_SESSION['sn_user'] 	= 0;

if (!isset($_SESSION['sn_user_mgmt_reports'])) $_SESSION['sn_user_mgmt_reports'] = "N";

if (isset($_GET['via'])) 				$via = $_GET['via'];
elseif (isset($_SESSION['sn_via'])) 	$via = $_SESSION['sn_via'];
else $via = -1;

if (isset($_GET['back']))			$action = "backbtn";
elseif (isset($_POST['action'])) 	$action = $_POST['action'];
else $action = '';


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
if ($_SESSION['sn_user_cam'] > 0) 		$cam 	= $_SESSION['sn_user_cam'];
// next allows system admin to change cam
elseif (isset($_POST['cam'])) 			$cam 	= $_POST['cam'];
elseif ($_SESSION['sn_client'] > 0) 	$cam 	= $_SESSION['sn_client'];
elseif ($via > 4) 						$cam	= $via;
else 									$cam 	= 0;

// To prevent invalid via code from causing error.
if ($cam < 5) {
    $cam = 0;
    $_SESSION['sn_client'] 		= 0;
    $_SESSION['sn_user_cam']	= 0;
}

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
            . '"mailto: support@adi-smartsource.com">Tech Support</a>'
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


<!DOCTYPE html>
<html data-bs-theme="light" lang="en">

<head>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1">
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">



    <meta charset="utf-8">
    <?php
    if ($_SESSION['sn_user_type'] == "Public User") { ?>
        <meta http-equiv="Refresh" content="600;url=adiSessionExpired.php?why=expired&caller=adiMain"><?php
    } else { ?>
        <meta http-equiv="Refresh" content="3600;url=adiSessionExpired.php?why=expired&caller=adiMain"><?php
    } ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <title>Main Menu</title>
    <link rel="stylesheet" href="assets/bootstrap/css/bootstrap.min.css?h=a549af2a81cd9900ee897d8bc9c4b5e9">
    <link rel="stylesheet" href="assets/css/bs-theme-overrides.css?h=5665e94270b15ec8539b485ceba1fff8">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/metisMenu/2.7.4/metisMenu.min.css">
    <link rel="stylesheet" href="assets/css/MetisMenu-metisComponent.css?h=83c79788236678a5e95346b298dde131">
    <link rel="stylesheet" href="assets/css/MetisMenu.css?h=8a36d69545a336a76a6b9cc59d9f3c7e">
    <link rel="stylesheet" href="assets/css/Navbar-Right-Links-icons.css?h=befd8a398792e305b7ffd4a176b5b585">
    <meta http-equiv="Expires" content="0">
    <meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
    <meta http-equiv="Cache-control" content="no-cache">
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
            if (page == 'agent')	url = 'adiAgentCAs.php';
            if (page == 'agents')	url = 'adiAgentList.php';
            if (page == 'assns') 	url = 'adiAssnList.php';
            if (page == 'billing')	url = 'adiBilling.php';
            if (page == 'clients')	url = 'adiClientInfo.php';
            if (page == 'docs')		url = 'adiDocList.php';
            if (page == 'homes') 	url = 'adiHomeList.php';

            if (page == 'inspect') 	url = 'adiInspectionList.php?from=main';

            if (page == 'utilities')	url = 'adiUtilities.php';
//	if (page == 'insurance')	url = 'adiInsurance.php';

            if (page == 'test')		url = '';

            if (page == 'jenark')	url = 'adiJenarkImport.php';
            if (page == 'jenarkinfo')	url = 'adiJenarkInfo.php';
            if (page == 'lenders')	url = 'adiLenderList.php';
            if (page == 'orders') 	url = 'adiOrderList.php';
            if (page == 'personal')	url = 'adiUserInfo.php';
            if (page == 'products') url = 'adiProductList.php';
            if (page == 'users') 	url = 'adiUserList.php';
            if (page == 'reports')	url = 'adiMgmtReports.php';
            if (page == 'billing2')	url = 'adiBilling2.php';

            if (page == 'appraiser') url = 'adiInfoPage.php?type=appraiser';
            if (page == 'realtor') 	url = 'adiInfoPage.php?type=realtor';

            if (url == '') {
                alert("That option is not yet available.");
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
            if (ord.length == 12) ord = ord.substring(6);
            if (ord.length == 8)  ord = ord.substring(2);
            if (!(ord.length == 6) || isNaN(parseInt(ord))) {
                alert("Invalid: " + ord);
                document.getElementById('findord').value = '';
            } else {
                window.location.replace("adiOrderInfo.php?ord=" + ord);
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
</head>

<body>
<div class="container">
<form name="adiMain" action="adiMain.php" method="post">
    <input type="hidden" name="camname" id="camname" 	value="<?php echo $camname;?>" />
    <input type="hidden" name="action"  id="action"  	value="<?php echo $action;?>" />
    <input type="hidden" name="uid" 	id="uid" 	 	value="N" />
    <input type="hidden" name="usertype" id="usertype" 	value="" />
    <input type="hidden" name="newcam"	id="newcam"		value="-1" />
    <?php
    if ($_SESSION['sn_user_type'] == "System Admin") {	?>
    <nav class="navbar navbar-expand-md bg-body py-3">
        <div class="container"><a class="navbar-brand d-flex align-items-center" href="#"><img src="assets/img/CWD-Group-Logo-RGB.png?h=4c4ae6b0f6c875727b1ba4b65c875397" width="102" height="52"></a><button data-bs-toggle="collapse" class="navbar-toggler" data-bs-target="#navcol-2"><span class="visually-hidden">Toggle navigation</span><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="navcol-2" style="margin-left: 33px;">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"></li>
                    <li class="nav-item"></li>
                    <li class="nav-item"></li>
                </ul><a class="btn btn-primary ms-md-2" role="button" href="#">Logout</a>
            </div>
        </div>
    </nav>
    <div class="container">
        <div class="row">
            <div class="col-md-3"><?php echo $_SESSION['sn_user_short_name'];?></div>
            <div class="col-md-3"><?php
                if ($ut != "Public User" && $ut != "System Admin" && $ut != "Insurance Agent") { ?></div>
            <div class="col-md-3"><?php
                echo $cam_name_display; ?><input type="hidden" name="cam" id="cam" value="<?php echo $cam;?>" /></div>
            <div class="col-md-3"><?php		} elseif ($ut == "System Admin") { ?>
                    <tr>
                        <td style="padding-bottom:10px">&nbsp;Select Client:&nbsp;
                            <select name="cam" id="cam" onchange="NewCAM(this)" >
                                <option value="0"<?php if ($cam == 0) echo ' selected="selected"';?>>(All)</option>
                                <?php
                                $sql = 'SELECT cam_id, cam_alias, IF(cam_active = "N", "Inactive", "Active")'
                                    . ' FROM cam ORDER BY cam_active DESC, cam_alias ASC';
                                OptionGroupsFromQuery($sql, 0, 1, $cam, 2);
                                ?>
                            </select>
                            <span style="font-size: smaller">&nbsp;(Via = <?php echo $_SESSION['sn_via'];?>)</span>
                        </td>
                    </tr>
                <?php   	} ?>
                </td>
                <td style="vertical-align: top">
                    <table style="border-style: none; border-spacing: 0px; padding: 0px; float: right">
                        <tr>
                            <td style="font-size: smaller; padding-right:5px">
                                <a href="javascript: ShowPrivacy()">Privacy Policy</a>
                            </td>
                        </tr>
                        <tr id="ordersearchRow">
                            <td style="text-align:right; padding-top:20px">
                                <span class="adiblue" style="font-size:80%">Show Order:&nbsp;</span>
                                <input type="text" name="findord" id="findord" value=""
                                       size="10" onchange="OrderSearch()" />
            </div>
        </div>
    </div>
    <div class="container">
        <p style="text-align: center;margin-top: 18px;font-size: 23px;">Do Not Use Your Browser's BACK Button To Naviagte!&nbsp; Only use the on screen navigation within the system.</p>
    </div>
    <div class="container">
        <div class="row">
            <div class="col-auto col-md-4 col-xxl-3">
                <ul class="list-unstyled border rounded-0 metismenu" id="mm-example-1">
                    <li class="active"><a class="has-arrow" aria-expanded="true" href="#">New Orders</a>
                        <ul class="list-unstyled" aria-expanded="true">
                            <li><a href="#">Start a New Order</a></li>
                            <li></li>
                            <li></li>
                            <li></li>
                        </ul>
                    </li>
                    <li><a class="has-arrow" aria-expanded="false" href="#">Main Menu</a>
                        <ul class="list-unstyled border rounded-0" aria-expanded="false">
                            <li><a href="#">Orders</a></li>
                            <li><a href="javascript: MoveForward('assns')">Associations</a></li>
                                <?php
                                    if ($ut != "Doc Admin") { ?>
                            <li><a href="javascript: MoveForward('homes')">Homes</a></li><?php
                                    }
                                }
                                if ($_SESSION['sn_can_docs'] == "Y") { ?>
                            <li><a href="javascript: MoveForward('docs')" >Documents</a></li><?php
                                }
                                if ($admin || $ut == "Customer Service") { ?>
                            <li><a href="javascript: MoveForward('users')">Users</a></li>
                        </ul>
                    </li>
                    <li><a class="has-arrow" aria-expanded="false" href="#">Tools</a>
                        <ul class="list-unstyled" aria-expanded="false">
                            <li><a href="#">Client Utilities</a></li>
                            <li><a href="#">Management Reports</a></li>
                            <li></li>
                            <li></li>
                        </ul><a class="has-arrow" aria-expanded="false" href="#">Other</a>
                        <ul class="list-unstyled" aria-expanded="false">
                            <li><a href="#">Offered Reports</a></li>
                            <li><a href="#">Lender Forms</a></li>
                            <li><a href="#">Attorneys &amp; Collections</a></li>
                            <li><a href="#">Other Management Firms</a></li>
                        </ul><a class="has-arrow" aria-expanded="false" href="#">Settings</a>
                        <ul class="list-unstyled" aria-expanded="false">
                            <li><a href="#">Personal Settings</a></li>
                            <li><a href="#">Log Out</a></li>
                            <li></li>
                            <li></li>
                        </ul>
                    </li>
                </ul>
            </div>
            <div class="col-md-4 col-xxl-6">
                <p class="text-center"><img src="assets/img/CWD-Group-Logo-RGB.png?h=4c4ae6b0f6c875727b1ba4b65c875397"><br><br>This new resale reports program is very similar to one you've used before. We hope it meets your needs and you find it easy to use.<br><br><strong>Questions?</strong>&nbsp;<br>We try to make all of our program features as self-explanatory as possible, but if you have any questions, or just need a "refresher", contact Tech Support. We can walk you through the process, and even show you how it???s done using Microsoft Teams!<br><br>If you find issues with the program or just need a little assistance, help is available by calling Bruce Springthorpe at (386) 648-7218 or by emailing them at&nbsp;<a href="mailto:support@resaledocpro.com"><span style="color: rgba(var(--bs-link-color-rgb),var(--bs-link-opacity,1));">support@resaledocpro.com</span></a>.<br><br></p>
            </div>
            <div class="col-md-4 col-xxl-3" style="margin-left: -2px;">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Critical Orders</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-center card-text"><br>LATE being delivered: 1<br>Should be delivered Today: --<br>Deliver by Tomorrow: --<br>Pending Orders: 1<br>Assns Needing Review:&nbsp;<span style="color: rgba(var(--bs-danger-rgb),var(--bs-text-opacity));">13</span>Expired Assn Docs:&nbsp;<span style="color: rgba(var(--bs-danger-rgb),var(--bs-text-opacity));">343</span>Expiring Assn Docs: 1<br>Expired Prop Ins Policies:&nbsp;<span style="color: rgba(var(--bs-danger-rgb),var(--bs-text-opacity));">160</span>Cash Required: 0<br>Unbilled Charges: 0<br>Our YTD Revenue: --<br>Our Total Revenue: --<br><br></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <footer class="text-center">
        <div class="container text-muted py-4 py-lg-5">
            <p class="mb-0">Copyright ?? 2024 SpringSoft LLC</p>
        </div>
    </footer>
    <footer></footer>
    <script src="assets/bootstrap/js/bootstrap.min.js?h=374d178d651fa0eaf680a1fa7b40c788"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/metisMenu/2.7.4/metisMenu.min.js"></script>
    <script src="assets/js/MetisMenu-metisComponent.js?h=d8f5a1f48370723d8aa9a99ab2cd79d7"></script>
    <script src="assets/js/Vertical-menu-VerticalMenu.js?h=27a10aa73c0dcacf48e98003a149c5dc"></script>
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

        var uid = <?php echo $un;?>;
        if (uid == 3 || uid == 5 || uid == 223 || uid == 19200) {
            document.getElementById('findord').focus();
        } else {
            document.getElementById('ordersearchRow').style.display = "none";
        }
        }
        }
    </script>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>


</html>