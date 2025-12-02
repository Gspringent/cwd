<?php
include_once("adiInclude.php");
include_once("adiIncludeEmails.php");
SessionSet(false, "adiCA7");
SessionTest("CA7");

/*
	2025-01-26 - Added default for "used" in function PrepAmount.
*/

/* 
	Quick Summary:

	Display of most of the fields is determined by "ca_ins_reporting".  If "I" (show info), all fields 
	 are displayed and enabled for editing.  If "A" (contact agency), most but agency info are set to 
	"(Contact agency.)". If "C" (see certificate), most are set to "(See certificate.)" and agency info 
	fields are cleared.

	Radio button fields are Y (Yes), N (No), I (Included in Master Policy), and A (n/a).  U (Unknown) 
	  is not used for any of these settings.
	
	For Insurance Agent users, navigation and available links are limited.
*/


function PrepAmount($val='', $used='Y')
{
	// "used" of "Y" indicates that the coverage is printed on the report.
	if ($used == "Y") {
		if (!strlen($val) > 0)	return '';
		if (!is_numeric($val))	return '';
		if ($val == 0)			return '(None)';
		if ($val == 999999999)	return '(No Limit)';
		return "$" . number_format($val);
	} else {
		return "(n/a)";
	}
}

function TestNA($val, $used, $txt)
{
	global $saved, $infochanged;
	if ($used == "Y") {
		if ($val == "(n/a)") {
			$saved = "N";
			$infochanged .= " - Cleared " . $txt . ".\\n";
			return '';
		} else {
			return $val;
		}
	} else {
		if (!$val == "(n/a)") {
			$saved = "N";
			$infochanged .= " - Set " . $txt . " to '(n/a)'.\\n";
		}
		return "(n/a)";
	}
}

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

if (PageGet() == "adiCA7.php") PagePop();
$Approving = PageGet() == "adiApproveOrder.php";

$ut 		= $_SESSION['sn_user_type'];
$assn		= $_SESSION['sn_assn'];
$canEdit	= $_SESSION['sn_can_edit'];

if (PageGet() == "adiCA7.php") PagePop();

// These are used for DocInfo page.  Clear upon returning here.
unset($_SESSION['sn_docs_cam']);
unset($_SESSION['sn_docs_ca']);

if (isset($_SESSION['sn_assn_new'])) $newCA	= $_SESSION['sn_assn_new'];
else $newCA  = 'N';

$err = '';
$lnk = '';
$val = '';
$agent_name = '';
$agent_company = '';
$CertificateDate = '';
$CertificateNum = 0;
$CertificateFile = '';
$fullALS = "N";
$infochanged = "";
$assnname	= '';
$assncode	= '';
$cam		= 0;
$camname	= '';

$conn = ConnectDB();

$action = NullPost('action');
$saved  = NullPost('saved', 'Y');

if (isset($_POST['ca_id'])) {	// Load fields from form.
	$ca_clients_id				= $_POST['ca_clients_id'];
	$ca_id 						= $_POST['ca_id'];
	$ca_cam 					= $_POST['ca_cam'];
	$ca_last_update 			= $_POST['ca_last_update'];
	$ca_ins_owner_type 			= $_POST['ca_ins_owner_type'];
	$ca_ins_how_paid			= NullPost('ca_ins_how_paid');
	$ca_ins_ded_funds 			= NullPost('ca_ins_ded_funds');
	$ca_ins_ded_large 			= NullPost('ca_ins_ded_large');
	$ca_ins_ded_owner 			= NullPost('ca_ins_ded_owner');
	$ca_ins_ded_budgeted 		= NullPost('ca_ins_ded_budgeted');
	$ca_ins_reporting 			= NullPost('ca_ins_reporting');
	$ca_ins_agent_user_id		= $_POST['ca_ins_agent_user_id'];
	$ca_ins_agency_contact 		= NullPost('ca_ins_agency_contact');
	$ca_ins_agency_name 		= NullPost('ca_ins_agency_name');
	$ca_ins_agency_addr 		= NullPost('ca_ins_agency_addr');
	$ca_ins_agency_csz 			= NullPost('ca_ins_agency_csz');
	$ca_ins_agency_phone 		= NullPost('ca_ins_agency_phone');
	$ca_ins_agency_fax 			= NullPost('ca_ins_agency_fax');
	$ca_ins_agency_email 		= NullPost('ca_ins_agency_email');
	
	$ca_ins_prop				= NullPost('ca_ins_prop');
	$ca_ins_prop_expires		= NullPost('ca_ins_prop_expires');
	$ca_ins_prop_common_units 	= NullPost('ca_ins_prop_common_units');
	$ca_ins_prop_walls_in 		= NullPost('ca_ins_prop_walls_in');
	$ca_ins_prop_pooled			= NullPost('ca_ins_prop_pooled');
	$ca_ins_prop_coinsurance	= NullPost('ca_ins_prop_coinsurance');
	$ca_ins_prop_primary		= NullPost('ca_ins_prop_primary');
	$ca_ins_prop_lost_rent		= NullPost('ca_ins_prop_lost_rent');
	$ca_ins_prop_first_named 	= NullPost('ca_ins_prop_first_named');
	$ca_ins_prop_replacement 	= NullPost('ca_ins_prop_replacement');
	$ca_ins_prop_agreed_amt 	= NullPost('ca_ins_prop_agreed_amt');
	$ca_ins_prop_limit 			= NullPost('ca_ins_prop_limit');
	$ca_ins_prop_ded 			= NullPost('ca_ins_prop_ded');
	$ca_ins_prop_blanket 		= NullPost('ca_ins_prop_blanket');
	$ca_ins_prop_carrier		= NullPost('ca_ins_prop_carrier');
	$ca_ins_prop_premium		= NullPost('ca_ins_prop_premium');
	$ca_ins_prop_fincge			= NullPost('ca_ins_prop_fincge');
	
	$ca_ins_liability 			= NullPost('ca_ins_liability');
	$ca_ins_liability_limit 	= NullPost('ca_ins_liability_limit');
	$ca_ins_liability_ded 		= NullPost('ca_ins_liability_ded');
	
	$ca_ins_umbrella 			= NullPost('ca_ins_umbrella');
	$ca_ins_umbrella_limit 		= NullPost('ca_ins_umbrella_limit');
	$ca_ins_umbrella_ded 		= NullPost('ca_ins_umbrella_ded');
	$ca_ins_umbrella_extend		= NullPost('ca_ins_umbrella_extend');
	
	$ca_ins_directors 			= NullPost('ca_ins_directors');
	$ca_ins_directors_limit 	= NullPost('ca_ins_directors_limit');
	$ca_ins_directors_ded 		= NullPost('ca_ins_directors_ded');
	$ca_ins_directors_cam_named = NullPost('ca_ins_directors_cam_named');
	
	$ca_ins_fidelity 					= NullPost('ca_ins_fidelity');
	if (isset($_POST['fullALS'])) {
		$fullALS 						= "Y";
		$ca_ins_fidelity_limit			= "Full ALS";
	} else {
		$fullALS						= "N";
		$ca_ins_fidelity_limit 			= NullPost('ca_ins_fidelity_limit');
	}
	$ca_ins_fidelity_ded 				= NullPost('ca_ins_fidelity_ded');
	$ca_ins_fidelity_state_law 			= NullPost('ca_ins_fidelity_state_law');
	$ca_ins_fidelity_state_law_met 		= NullPost('ca_ins_fidelity_state_law_met');
	$ca_ins_fidelity_cam_named 			= NullPost('ca_ins_fidelity_cam_named');
	$ca_ins_fidelity_carrier			= NullPost('ca_ins_fidelity_carrier');
	$ca_ins_fidelity_premium			= NullPost('ca_ins_fidelity_premium');
	
	$ca_ins_flood_reqd 			= NullPost('ca_ins_flood_reqd');
	$ca_ins_flood_coverage		= NullPost('ca_ins_flood_coverage');
	$ca_ins_flood_policy 		= NullPost('ca_ins_flood_policy');
	$ca_ins_flood_80_pct 		= NullPost('ca_ins_flood_80_pct');
	$ca_ins_flood_100_pct		= NullPost('ca_ins_flood_100_pct');
	$ca_ins_flood_NFIP_max		= NullPost('ca_ins_flood_NFIP_max');
	$ca_ins_flood_amount		= NullPost('ca_ins_flood_amount');
	
	$ca_ins_earthquake 			= NullPost('ca_ins_earthquake');
	$ca_ins_earthquake_ded		= NullPost('ca_ins_earthquake_ded');
	$ca_ins_earthquake_type		= NullPost('ca_ins_earthquake_type');
	$ca_ins_windstorm 			= NullPost('ca_ins_windstorm');
	$ca_ins_windstorm_ded		= NullPost('ca_ins_windstorm_ded');
	$ca_ins_mechanical 			= NullPost('ca_ins_mechanical');
	$ca_ins_workers_comp 		= NullPost('ca_ins_workers_comp');
	$ca_ins_workers_comp_premium = NullPost('ca_ins_workers_comp_premium');
	$ca_ins_other 				= NullPost('ca_ins_other');
	$ca_ins_notes				= $_POST['ca_ins_notes'];
	
	$cam_insurance_info_default = $_POST['cam_insurance_info_default'];	
	$ca_type					= $_POST['ca_type'];
		
} else {
	$sql = "SELECT ca7.*, cam_insurance_info_default "
		 . "FROM ca7 "
		 . "LEFT JOIN cam ON ca7.ca_cam = cam.cam_id "
		 . "WHERE ca7.ca_id = " . $assn;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) $err = "Error retrieving association data:<br>" . mysqli_error($conn) . '<br>';
	else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		
		// Test for missing reporting type.
		if (!$ca_ins_reporting > '') {
			if (!$cam_insurance_info_default > '') {
				$err = "There is no client default set for insurance reporting, so you can't edit this page. " 
					 . "To fix, click Client Settings on the Main Menu and provide the default.  After saving, "
					 . "return to this page and complete the Insurance Information.";
					 
			} elseif ($cam_insurance_info_default != "O") {
				$ca_ins_reporting = $cam_insurance_info_default;
			} else {
				$ca_ins_reporting = '';
			}
		}
		
		// initialize values for display
		if ($err == '' && $ca_ins_reporting == 'I') {
			if (GoodDate($ca_ins_prop_expires)) $ca_ins_prop_expires = date('M j, Y', strtotime($ca_ins_prop_expires));
			$ca_ins_prop_limit 			= PrepAmount($ca_ins_prop_limit, $ca_ins_prop);
			$ca_ins_prop_ded 			= PrepAmount($ca_ins_prop_ded, $ca_ins_prop);
			$ca_ins_prop_premium		= PrepAmount($ca_ins_prop_premium, $ca_ins_prop);
			$ca_ins_prop_fincge			= PrepAmount($ca_ins_prop_fincge, $ca_ins_prop);
			
			$ca_ins_liability_limit 	= PrepAmount($ca_ins_liability_limit, $ca_ins_liability);
			$ca_ins_liability_ded 		= PrepAmount($ca_ins_liability_ded, $ca_ins_liability);
			
			$ca_ins_umbrella_limit 		= PrepAmount($ca_ins_umbrella_limit, $ca_ins_umbrella);
			$ca_ins_umbrella_ded 		= PrepAmount($ca_ins_umbrella_ded, $ca_ins_umbrella);
			
			$ca_ins_directors_limit 	= PrepAmount($ca_ins_directors_limit, $ca_ins_directors);
			$ca_ins_directors_ded 		= PrepAmount($ca_ins_directors_ded, $ca_ins_directors);
			
			if ($ca_ins_fidelity_limit == 999999999) {
				$fullALS = "Y";
				$ca_ins_fidelity_limit	= "Full ALS";
			} else {
				$fullALS = "N";
				$ca_ins_fidelity_limit 	= PrepAmount($ca_ins_fidelity_limit, $ca_ins_fidelity);
			}
			
			$ca_ins_fidelity_ded 		= PrepAmount($ca_ins_fidelity_ded, $ca_ins_fidelity);
			$ca_ins_fidelity_premium	= PrepAmount($ca_ins_fidelity_premium, $ca_ins_fidelity);
			$ca_ins_workers_comp_premium = 
				PrepAmount($ca_ins_workers_comp_premium, $ca_ins_workers_comp);
		}
	}
}

if ($err == '') {
	$sql = "SELECT ca_name, ca_active, ca_clients_id, ca_type, ca_relationship, ca_state, "
		.	"cam_id, cam_name, cam_alias, cam_auto_deliver_days "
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

// Change settings based upon reporting type.
if ($err == '') {
	$tst = $ca_ins_prop . $ca_ins_liability . $ca_ins_umbrella . $ca_ins_directors 
		. $ca_ins_fidelity . $ca_ins_flood_coverage . $ca_ins_earthquake 
		. $ca_ins_windstorm . $ca_ins_mechanical . $ca_ins_workers_comp;
		
	if ($ca_ins_reporting != "I") {
		$ca_ins_prop 			= "A";
		$ca_ins_liability		= "A";
		$ca_ins_umbrella 		= "A";
		$ca_ins_directors		= "A";
		$ca_ins_fidelity 		= "A";
		$ca_ins_flood_coverage	= $ca_ins_reporting;
		$ca_ins_flood_policy	= "A";
		$ca_ins_flood_80_pct	= "A";
		$ca_ins_flood_100_pct	= "A";
		$ca_ins_flood_NFIP_max	= "A";
		$ca_ins_flood_amount	= "";
		$ca_ins_earthquake 		= "A";
		$ca_ins_earthquake_type = "A";
		$ca_ins_windstorm		= "A";
		$ca_ins_mechanical 		= "A";
		$ca_ins_workers_comp	= "A";
		if ($tst != "AAAAAAAAAA") {
			$saved = "N";
			if ($ca_ins_reporting == "A") $txt = "(Contact agency.)";
			else $txt = "(See certificate.)";
			
			$infochanged .= " - Set all insurance coverages that were not '"
				. $txt . "' to '" . $txt;
		}
		
	} else {
		if ($ca_ins_prop == "A")			$ca_ins_prop 			= "N";
		if ($ca_ins_liability == "A")		$ca_ins_liability		= "N";
		if ($ca_ins_umbrella == "A")		$ca_ins_umbrella 		= "N";
		if ($ca_ins_directors == "A")		$ca_ins_directors		= "N";
		if ($ca_ins_fidelity == "A")		$ca_ins_fidelity 		= "N";
		if ($ca_ins_flood_coverage == "NA") {
			$ca_ins_flood_coverage	= "NONE";
			$ca_ins_flood_policy = "N";
			$ca_ins_flood_80_pct = "N";
			$ca_ins_flood_100_pct = "N";
			$ca_ins_flood_NFIP_max = "N";
			$ca_ins_flood_amount = '';
		}
		if ($ca_ins_earthquake == "A")		$ca_ins_earthquake 		= "N";
		if ($ca_ins_earthquake == "A")		$ca_ins_earthquake_type = "A";
		if ($ca_ins_windstorm == "A")		$ca_ins_windstorm		= "N";
		if ($ca_ins_mechanical == "A")		$ca_ins_mechanical 		= "N";
		if ($ca_ins_workers_comp == "A")	$ca_ins_workers_comp	= "N";
		$tst2 = $ca_ins_prop . $ca_ins_liability . $ca_ins_umbrella . $ca_ins_directors 
			. $ca_ins_fidelity . $ca_ins_flood_coverage . $ca_ins_earthquake 
			. $ca_ins_windstorm . $ca_ins_mechanical . $ca_ins_workers_comp;
		if ($tst2 != $tst) {
			$saved = "N";
			$infochanged .= " - Set all coverage types to 'No' due to reporting change.\\n";
		}
	}
}

if ($err == '' && $ca_ins_reporting == "I") {
	$ca_ins_prop_expires		= TestNA($ca_ins_prop_expires, $ca_ins_prop, "property expiration date");
	$ca_ins_prop_limit 			= TestNA($ca_ins_prop_limit, $ca_ins_prop, "property limit");
	$ca_ins_prop_ded 			= TestNA($ca_ins_prop_ded, $ca_ins_prop, "property deductible");
	$ca_ins_prop_carrier		= TestNA($ca_ins_prop_carrier, $ca_ins_prop, "property carrier");
	$ca_ins_prop_premium		= TestNA($ca_ins_prop_premium, $ca_ins_prop, "property premium");
	$ca_ins_prop_fincge			= TestNA($ca_ins_prop_fincge, $ca_ins_prop, "property finance charge");
	
	$ca_ins_liability_limit 	= TestNA($ca_ins_liability_limit, $ca_ins_liability, "liability limit");
	$ca_ins_liability_ded 		= TestNA($ca_ins_liability_ded, $ca_ins_liability, "liability deductible");
	
	$ca_ins_umbrella_limit 		= TestNA($ca_ins_umbrella_limit, $ca_ins_umbrella, "umbrella limit");
	$ca_ins_umbrella_ded 		= TestNA($ca_ins_umbrella_ded, $ca_ins_umbrella, "umbrella deductible");
	
	$ca_ins_directors_limit 	= TestNA($ca_ins_directors_limit, $ca_ins_directors, "directors limit");
	$ca_ins_directors_ded 		= TestNA($ca_ins_directors_ded, $ca_ins_directors, "directors deductible");
	
	$ca_ins_fidelity_limit 		= TestNA($ca_ins_fidelity_limit, $ca_ins_fidelity, "fidelity limit");
	$ca_ins_fidelity_ded 		= TestNA($ca_ins_fidelity_ded, $ca_ins_fidelity, "fidelity deductible");
	$ca_ins_fidelity_carrier	= TestNA($ca_ins_fidelity_carrier, $ca_ins_fidelity, "fidelity carrier");
	$ca_ins_fidelity_premium	= TestNA($ca_ins_fidelity_premium, $ca_ins_fidelity, "fidelity premium");
	$ca_ins_workers_comp_premium = TestNA($ca_ins_workers_comp_premium, $ca_ins_workers_comp,
"workers comp premium");
}

// Get list of insurance documents.
$docsAry = array();
if ($err == '') {
	$sql = "SELECT doc_id, doc_uploaded, doc_review, doc_name, doc_desc, doc_file, cam_code "
		.	'FROM documents INNER JOIN cam ON doc_cam = cam_id '
		.	'WHERE doc_ca = ' . $ca_id
		.	' AND (doc_name LIKE "%Insur%" OR doc_file LIKE "%Insur%" OR doc_desc LIKE "%Insur%") '
		.	' ORDER BY doc_uploaded';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) { 
		$err = "Failed to retrieve insurance documents list:<br>Error: ". mysqli_error($conn)
				. '<br>SQL: ' . $sql;
	} else {
		while($row = mysqli_fetch_assoc($qry)) { 
			$docsAry[] = $row;
		}
		mysqli_free_result($qry); 
	} 
}
if ($err == '' && count($docsAry) > 0) {
	foreach($docsAry as $idx => $a) {
		if ($a['doc_file'] > '' && $a['cam_code'] > '') {
			$path = $siteroot . "/clients/" . $a['cam_code'] . "/" . $ca_id . "/cadocs/" . $a['doc_file'];
			if (is_file($path)) {
				$docsAry[$idx]['HTML'] = htmlentities($docsAry[$idx]['doc_file'], ENT_QUOTES);
			} else {
				$docsAry[$idx]['doc_file'] = '<span style="color: red">(Missing document.)</span>';
				$docsAry[$idx]['HTML'] = "";
			}
		} else {
			$docsAry[$idx]['doc_file'] = '<span style="color: red">(Missing document.)</span>';
			$docsAry[$idx]['HTML'] = "";
		}
	}
}

if ($err == '') {
	// See if there are any insurance agents in the user table.
	$sql = 'SELECT COUNT(user_id) FROM users WHERE user_type = "Insurance Agent"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Error retrieving insurance agent count:<br>" . mysqli_error($conn) . '<br>';
		$agents = 0;
	} else {
		$row = mysqli_fetch_row($qry);
		$agents = $row[0];
		mysqli_free_result($qry);
		
		// Fetch the insurance agent's info, if applicable.
		if ($agents > 0 && $ca_ins_agent_user_id > 0) {
			$sql = 'SELECT user_first, user_middle, user_last, user_gen, user_company '
				 . 'FROM users WHERE user_id = ' . $ca_ins_agent_user_id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) $err = "Error retrieving insurance agent info:<br>" . mysqli_error($conn) . '<br>';
			else {
				$row = mysqli_fetch_assoc($qry);
				extract($row);
				mysqli_free_result($qry);
				$agent_name = trim($user_first . " " . $user_middle);
				$agent_name = trim($agent_name . " " . $user_last);
				if ($user_gen > '') $agent_name .= ", " . $user_gen;
				$agent_company = $user_company;
			}
		}
	}
}

if (($action == 'save' || $action == 'reviewed') && $err == '') {	
	// validate data
	if ($ut != "Insurance Agent") {
		$val .= Validate($ca_ins_owner_type, "type of home property insurance", "select");
		$val .= Validate($ca_ins_how_paid, "how the association's insurance premiums are paid", "select");
		$val .= Validate($ca_ins_flood_reqd, "flood insurance being required", "select");
		$val .= Validate($ca_ins_ded_owner, "owner being assessed for deductible", "select");
		$val .= Validate($ca_ins_ded_budgeted, "budgeting of deductibles", "select");
		$val .= Validate($ca_ins_ded_large, "large deductibles", "select");
		$val .= Validate($ca_ins_ded_funds, "sufficient funds for deductible", "select");
		$val .= Validate($ca_ins_reporting, "reporting type", "select");
	}
		
	if ($ca_ins_reporting == "A" || $ca_ins_reporting == "I") {	
		$val .= Validate($ca_ins_agency_name, "agency name", "enter");
		$val .= Validate($ca_ins_agency_addr, "agency address", "enter");
		$val .= Validate($ca_ins_agency_csz, "agency city/state/zip", "enter");
		$val .= Validate($ca_ins_agency_phone, "agency phone", "enter");
		if ($ca_ins_agency_name > '' && $ca_ins_agency_name == $ca_ins_agency_contact)
			$val .= " - There is duplicate information for the company name and the contact.\\n";
		if ($ca_ins_agency_phone > '') {
			if (!validPhone($ca_ins_agency_phone)) 
				$val .= " - The agency phone number is invalid.\\n";
		}
		if ($ca_ins_agency_fax > '') {
			if (!validPhone($ca_ins_agency_fax))
				$val .= " - The agency fax number is invalid.\\n";
		}
		if (!validEmail($ca_ins_agency_email, "adiCA7 - Ins Agent")) {
			$val .= " - The agency email address is invalid. ("
				. $_SESSION['sn_error'] . ")\\n";
			$_SESSION['sn_error'] = '';
		}
	}
	
	if ($ca_ins_reporting == "I") {
		$val .= Validate($ca_ins_prop, "property insurance", "select");
		if ($ca_ins_prop == "Y") {
			if (!$ca_ins_prop_expires > "") {
				$val .= " - You must enter the date the property insurance policy expires.\\n";
			} elseif (!GoodDate($ca_ins_prop_expires)) {
				$val .= " - The property insurance policy expiration date is invalid.\\n";
			} elseif (strtotime($ca_ins_prop_expires) < time()) {
				$val .= " - The property insurance policy expiration date cannot be in the past.\\n";
			}

			$val .= Validate($ca_ins_prop_common_units, "common/unit coverage", "select");
			if ($ca_ins_prop_common_units == "Y") {
				if ($ca_ins_prop_walls_in == "" || $ca_ins_prop_walls_in == "(n/a)") {
					$val .= " - Please select the scope of coverage.\\n";
				}
			}
			$val .= Validate($ca_ins_prop_pooled, "first-named insured", "select");
			$val .= Validate($ca_ins_prop_coinsurance, "coinsurance", "select");
			$val .= Validate($ca_ins_prop_primary, "primary for loss", "select");
			
			if ($ca_type == "O") {
				$val .= Validate($ca_ins_prop_lost_rent, "cooperative lost rent", "select");
			}
			
			$val .= Validate($ca_ins_prop_first_named, "first-named insured", "select");
			$val .= Validate($ca_ins_prop_agreed_amt, "Agreed Amount Endorsement", "select");
			
			if (!$ca_ins_prop_replacement > "" || $ca_ins_prop_replacement == "A" || $ca_ins_prop_replacement == "S") {
				$val .= " - You must make a selection for property insurance limit type.\\n";
			} elseif (!$ca_ins_prop_replacement == "E" && !$ca_ins_notes > "") {
				$val .= " - Please enter the extended replacement cost percentage into the Notes.\\n";
			} elseif (!$ca_ins_prop_replacement == "G" || $ca_ins_prop_replacement == "A") {
				// no further test required.
			} else {
				// make sure dollar amount was provided.
				$val .= Validate($ca_ins_prop_limit, "property insurance limit amount", "enter");
			}
			
			$val .= Validate($ca_ins_prop_ded, "property insurance deductible", "enter");
			$val .= Validate($ca_ins_prop_blanket, "blanket deductible", "select");
		}

		$val .= Validate($ca_ins_liability, "having liability insurance", "select");
		if ($ca_ins_liability == "Y") {
			$val .= Validate($ca_ins_liability_limit, "libility insurance limit", "enter");
			$val .= Validate($ca_ins_liability_ded, "liability insurance deductible", "enter");
		}
		
		$val .= Validate($ca_ins_umbrella, "having an umbrella policy", "select");
		if ($ca_ins_umbrella == "Y") {
			$val .= Validate($ca_ins_umbrella_limit, "umbrella limit", "enter");
			$val .= Validate($ca_ins_umbrella_ded, "umbrella SIR", "enter");
			$val .= Validate($ca_ins_umbrella_extend, "umbrella extension", "select");
		}
		
		$val .= Validate($ca_ins_directors, "carrying D&O insurance", "select");
		if ($ca_ins_directors == "Y") {
			$val .= Validate($ca_ins_directors_limit, "D&O limit", "enter");
			$val .= Validate($ca_ins_directors_ded, "D&O deductible", "enter");
			$val .= Validate($ca_ins_directors_cam_named, "D&O additional insured", "select");
		}
		
		$val .= Validate($ca_ins_fidelity, "carrying fidelity insurance", "select");
		if ($ca_ins_fidelity == "Y") {
			$val .= Validate($ca_ins_fidelity_limit, "fidelity limit", "enter");
			$val .= Validate($ca_ins_fidelity_ded, "fidelity deductible", "enter");
			$val .= Validate($ca_ins_fidelity_state_law, "fidelity state law", "select");
			$val .= Validate($ca_ins_fidelity_state_law_met, "fidelity state law met", "select");
			$val .= Validate($ca_ins_fidelity_cam_named, "fidelity additional insured", "select");
		}

		$val .= Validate($ca_ins_flood_coverage, "flood coverage", "select");
		if ($ca_ins_flood_coverage == "OTHER") {
			$val .= Validate($ca_ins_flood_amount, "flood coverage amount", "enter");
		}	
		
		$val .= Validate($ca_ins_earthquake, "earthquake insurance", "select");		
		if ($ca_ins_earthquake == "Y") {
			if (!$ca_ins_earthquake_ded > '' || !is_numeric($ca_ins_earthquake_ded) || !$ca_ins_earthquake_ded > 0) {
				$val .= " - You must provide the earthquake deductible.\\n";
			}
			if (!$ca_ins_earthquake_type > '' || $ca_ins_earthquake_type == "A") {
				$val .= " - Please select the earthquake deductible type.\\n";
			}
		}

		$val .= Validate($ca_ins_windstorm, "windstorm insurance", "select");
		if ($ca_ins_windstorm == "Y") {
			if (!$ca_ins_windstorm_ded > '' || $ca_ins_windstorm_ded == "(n/a)") {
				$ca_ins_windstorm_ded = '';
				$val .= " - You must provide the windstorm deductible.\\n";
			} else {
				if (stripos($ca_ins_windstorm_ded, "%") === false && stripos($ca_ins_windstorm_ded, "$") === false) {
					$val .= " - Please include either '$' or '%' in the windstorm deductible value.\\n";
				}
			}
		}
		
		$val .= Validate($ca_ins_workers_comp, "workers comp insurance", "select");
		
		$val .= Validate($ca_ins_mechanical, "mechanical insurance", "select");		
		$val .= Validate($ca_ins_other, "other insurance", "enter");
	}
	if ($val > '') {
		$val = "You must correct the following before the changes can be saved:\\n\\n" . $val
			 . "\\nPlease review these items and try again.  If a control is locked so that you can't"
			 . " change it, try changing its main category setting, then changing it back.";
		$action = '';
	}
}	// end of action = save

function PrepOutput($txt="")
{
	$tst = str_replace("$", "", $txt);
	$tst = str_replace(",", "", $tst);
	$tst = str_replace("<", "", $tst);
	$tst = str_replace(">", "", $tst);
	
	if (is_numeric($tst)) {
		$val = $tst;
	} elseif ($tst == "(None)") {
		$val = "0";
	} elseif ($tst == "Full ALS" || $tst == "(No Limit)") {
		$val = 999999999;
	} else {
		$val = "NULL";
	}
	return SavePrep($val);
}

if (($action == 'save' || $action == 'update' || $action == 'addagent' || $action == 'reviewed') && $err == '') {
	// prepare the dates and amounts.
	if ($ca_ins_reporting == "I" && $ca_ins_prop == "Y") {
		if (!GoodDate($ca_ins_prop_expires)) $prop_expires = "NULL";
		else $prop_expires = "'" . date('Y-m-d', strtotime($ca_ins_prop_expires)) . "'";
		
		$prop_limit 	= PrepOutput($ca_ins_prop_limit);
		$prop_ded 		= PrepOutput($ca_ins_prop_ded);
		$prop_premium 	= PrepOutput($ca_ins_prop_premium);
		$prop_fincge	= PrepOutput($ca_ins_prop_fincge);
		
	} else {
		$prop_expires 	= "NULL";
		$prop_limit		= "NULL";
		$prop_ded		= "NULL";
		$prop_premium	= "NULL";
		$prop_fincge	= "NULL";
	}
	
	if ($ca_ins_reporting == "I" && $ca_ins_liability == "Y") {
		$liability_limit	= PrepOutput($ca_ins_liability_limit);
		$liability_ded		= PrepOutput($ca_ins_liability_ded);
	} else {
		$liability_limit	= "NULL";
		$liability_ded		= "NULL";
	}
	
	if ($ca_ins_reporting == "I" && $ca_ins_umbrella == "Y") {
		$umbrella_limit		= PrepOutput($ca_ins_umbrella_limit);
		$umbrella_ded		= PrepOutput($ca_ins_umbrella_ded);
		$umbrella_ext		= $ca_ins_umbrella_extend;
	} else {
		$umbrella_limit		= "NULL";
		$umbrella_ded		= "NULL";
		$umbrella_ext		= "A";
	}
	
	if ($ca_ins_reporting == "I" && $ca_ins_directors == "Y") {
		$directors_limit	= PrepOutput($ca_ins_directors_limit);
		$directors_ded		= PrepOutput($ca_ins_directors_ded);
	} else {
		$directors_limit	= "NULL";
		$directors_ded		= "NULL";
	}
	
	if ($ca_ins_reporting == "I" && $ca_ins_fidelity == "Y") {
		$fidelity_limit 	= PrepOutput($ca_ins_fidelity_limit);
		$fidelity_ded 		= PrepOutput($ca_ins_fidelity_ded);
		$fidelity_premium 	= PrepOutput($ca_ins_fidelity_premium);
	} else {
		$fidelity_limit		= "NULL";
		$fidelity_ded		= "NULL";
		$fidelity_premium	= "NULL";
	}
	
	if ($ca_ins_reporting == "I" && $ca_ins_earthquake == "Y") {
		$earthquake_ded 	= PrepOutput($ca_ins_earthquake_ded);
	} else {
		$earthquake_ded 		= "NULL";
		$ca_ins_earthquake_type = "A";
	}
	if ($ca_ins_reporting == "I" && ($ca_ins_windstorm == "Y" || $ca_ins_windstorm == "P")) {
		// leave as-is
	} else {
		$ca_ins_windstorm_ded 	= "(n/a)";
	}
	
	if ($ca_ins_reporting == "I" && $ca_ins_workers_comp == "Y") {
		$workers_comp_premium 	= PrepOutput($ca_ins_workers_comp_premium);
	} else {
		$workers_comp_premium	= "NULL";
	}

	// post record.

	$tmpDate = date('Y-m-d H:i:s', time());
	$sql = 'UPDATE `ca7` SET '
	  . 'ca_id = "' 					. $ca_id . '", '
	  . 'ca_cam = "' 					. $ca_cam . '", '
	  .	"ca_last_update = '"			. date('Y-m-d H:i:s', time()) . "', " 
	  . 'ca_ins_owner_type = "' 		. $ca_ins_owner_type . '", '
	  . 'ca_ins_how_paid = "'			. $ca_ins_how_paid . '", '
	  . 'ca_ins_ded_funds = "' 			. $ca_ins_ded_funds . '", '
	  . 'ca_ins_ded_large = "' 			. $ca_ins_ded_large . '", '
	  . 'ca_ins_ded_owner = "' 			. $ca_ins_ded_owner . '", '
	  . 'ca_ins_ded_budgeted = "' 		. $ca_ins_ded_budgeted . '", '
	  . 'ca_ins_reporting = "' 			. $ca_ins_reporting . '", '
	  . 'ca_ins_agent_user_id = '		. $ca_ins_agent_user_id . ', '
	  . 'ca_ins_agency_contact = "' 	. SavePrep($ca_ins_agency_contact) . '", '
	  . 'ca_ins_agency_name = "' 		. SavePrep($ca_ins_agency_name) . '", '
	  . 'ca_ins_agency_addr = "' 		. SavePrep($ca_ins_agency_addr) . '", '
	  . 'ca_ins_agency_csz = "' 		. SavePrep($ca_ins_agency_csz) . '", '
	  . 'ca_ins_agency_phone = "' 		. SavePrep($ca_ins_agency_phone) . '", '
	  . 'ca_ins_agency_fax = "' 		. SavePrep($ca_ins_agency_fax) . '", '
	  . 'ca_ins_agency_email = "' 		. SavePrep($ca_ins_agency_email) . '", '
	  
	  . 'ca_ins_prop = "'				. $ca_ins_prop . '", '
	  . 'ca_ins_prop_expires = '		. $prop_expires . ', '
	  . 'ca_ins_prop_common_units = "' 	. $ca_ins_prop_common_units . '", '
	  . 'ca_ins_prop_walls_in = "' 		. $ca_ins_prop_walls_in . '", '
	  . 'ca_ins_prop_pooled = "'		. $ca_ins_prop_pooled . '", '
	  . 'ca_ins_prop_coinsurance = "'	. $ca_ins_prop_coinsurance . '", '
	  . 'ca_ins_prop_primary = "'		. $ca_ins_prop_primary . '", '
	  . 'ca_ins_prop_lost_rent = "'		. $ca_ins_prop_lost_rent . '", '
	  . 'ca_ins_prop_first_named = "' 	. $ca_ins_prop_first_named . '", '
	  . 'ca_ins_prop_replacement = "' 	. $ca_ins_prop_replacement . '", '
	  . 'ca_ins_prop_agreed_amt = "' 	. $ca_ins_prop_agreed_amt . '", '
	  . 'ca_ins_prop_limit = ' 			. $prop_limit . ', '
	  . 'ca_ins_prop_ded = '	 		. $prop_ded . ', '
	  .	'ca_ins_prop_blanket = "'		. $ca_ins_prop_blanket . '", '
	  . 'ca_ins_prop_carrier = "'	 	. SavePrep($ca_ins_prop_carrier) . '", '
	  .	'ca_ins_prop_premium = '		. $prop_premium . ', '
	  .	'ca_ins_prop_fincge = '			. $prop_fincge . ', '
	  
	  . 'ca_ins_liability = "' 			. $ca_ins_liability . '", '
	  . 'ca_ins_liability_limit = ' 	. $liability_limit . ', '
	  . 'ca_ins_liability_ded = ' 		. $liability_ded . ', '
	  
	  . 'ca_ins_umbrella = "' 			. $ca_ins_umbrella . '", '
	  . 'ca_ins_umbrella_limit = ' 		. $umbrella_limit . ', '
	  . 'ca_ins_umbrella_ded = ' 		. $umbrella_ded . ', '
	  . 'ca_ins_umbrella_extend = "'	. $umbrella_ext . '", '
	  
	  . 'ca_ins_directors = "' 			. $ca_ins_directors . '", '
	  . 'ca_ins_directors_limit = ' 	. $directors_limit . ', '
	  . 'ca_ins_directors_ded = ' 		. $directors_ded . ', '
	  . 'ca_ins_directors_cam_named = "' . $ca_ins_directors_cam_named . '", '
	  
	  . 'ca_ins_fidelity = "' 			. $ca_ins_fidelity . '", '
	  . 'ca_ins_fidelity_carrier = "'	. SavePrep($ca_ins_fidelity_carrier) . '", '
	  . 'ca_ins_fidelity_premium = '	. $fidelity_premium . ', '
	  . 'ca_ins_fidelity_limit = ' 		. $fidelity_limit . ', '
	  . 'ca_ins_fidelity_ded = ' 		. $fidelity_ded . ', '
	  . 'ca_ins_fidelity_state_law = "'	. $ca_ins_fidelity_state_law . '", '
	  . 'ca_ins_fidelity_state_law_met = "' . $ca_ins_fidelity_state_law_met . '", '
	  . 'ca_ins_fidelity_cam_named = "' . $ca_ins_fidelity_cam_named . '", '
	  
	  . 'ca_ins_flood_reqd = "' 		. $ca_ins_flood_reqd . '", '
	  . 'ca_ins_flood_coverage = "'		. $ca_ins_flood_coverage . '", '
	  . 'ca_ins_flood_policy = "' 		. $ca_ins_flood_policy . '", '
	  . 'ca_ins_flood_80_pct = "' 		. $ca_ins_flood_80_pct . '", '
	  . 'ca_ins_flood_100_pct = "'		. $ca_ins_flood_100_pct . '", '
	  . 'ca_ins_flood_NFIP_max = "'		. $ca_ins_flood_NFIP_max . '", '
	  . 'ca_ins_flood_amount = "'		. $ca_ins_flood_amount . '", '
	  
	  . 'ca_ins_earthquake = "' 		. $ca_ins_earthquake . '", '
	  . 'ca_ins_earthquake_ded = '		. $earthquake_ded . ', '
	  . 'ca_ins_earthquake_type = "'	. $ca_ins_earthquake_type . '", '
	  . 'ca_ins_windstorm = "' 			. $ca_ins_windstorm . '", '
	  . 'ca_ins_windstorm_ded = "'		. $ca_ins_windstorm_ded . '", '
	  . 'ca_ins_mechanical = "' 		. $ca_ins_mechanical . '", '
	  . 'ca_ins_workers_comp = "' 		. $ca_ins_workers_comp . '", '
	  . 'ca_ins_workers_comp_premium = ' . $workers_comp_premium . ', '
	  . 'ca_ins_other = "' 				. $ca_ins_other . '", '
	  . 'ca_ins_notes = "'				. SavePrep($ca_ins_notes, false) . '"';
	$sql .= " WHERE ca_id = " . $ca_id;

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to update association data:<br>" . mysqli_error($conn) 
			. '<br>SQL was: ' . $sql . '<br>Please contact Tech Support.';
		$action = "error";
	} else {
		$saved = 'Y';
		if ($action == 'addagent') {
			// don't change it
		} elseif ($action == 'reviewed') {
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

if ($action == "uploadcert") {
	$_SESSION['sn_doc'] = -1;
	$_SESSION['sn_docs_cam'] = $ca_cam;
	$_SESSION['sn_docs_ca'] = $ca_id;
	PagePut('adiCA7.php');
	$lnk = "adiDocInfo.php?new=yes";
	$action = "goto";
}

if ($action == "editcert") {
	$_SESSION['sn_doc'] = $_POST['doc_id'];
	$_SESSION['sn_docs_cam'] = $ca_cam;
	$_SESSION['sn_docs_ca'] = $ca_id;
	PagePut('adiCA7.php');
	$lnk = "adiDocInfo.php";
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
	$lnk = "adiCA6.php";
	$action = "goto";
}

if ($action == "next") {
	$lnk = "adiCA8.php";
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

<title>Association Settings 7</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">
<!--hide

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var edtr = "<?php echo $canEdit;?>";

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function Changed()
{
	document.getElementById('cmdSave').disabled = false;
	document.getElementById('cmdCancel').disabled = false;
	var ut = "<?php echo $ut;?>";
	if (!(ut == "Insurance Agent")) {
		document.getElementById("cmdPrev").disabled = true;
		document.getElementById('cmdNext').disabled = true;
		document.getElementById('saved').value = 'N';
	}
	
	HighlightBlankControls(document.adiCA7);
	NotRequired();
	
}

function ChangedCoverage(iType)
{
	var ctl = document.adiCA7["ca_ins_" + iType];
	var val = RadioGet(ctl);
	// turn controls on/off
	if (val == "Y") {
		document.getElementById("ca_ins_" + iType + "_limit").disabled = false;
		document.getElementById("ca_ins_" + iType + "_ded").disabled = false;
		if (document.getElementById("ca_ins_" + iType + "_limit").value == "(n/a)") {
			document.getElementById("ca_ins_" + iType + "_limit").value = "";
		}
		if (document.getElementById("ca_ins_" + iType + "_ded").value == "(n/a)") {
			document.getElementById("ca_ins_" + iType + "_ded").value = "";
		}
//		document.getElementById("ca_ins_" + iType + "_limit").focus();
		switch (iType) {
			case "prop":
				document.getElementById("ca_ins_prop_expires").disabled = false;
				document.getElementById("ca_ins_prop_carrier").disabled = false;
				document.getElementById("ca_ins_prop_premium").disabled = false;
				document.getElementById("ca_ins_prop_fincge").disabled = false;
				document.getElementById("ca_ins_prop_expires").value = "";
				document.getElementById("ca_ins_prop_carrier").value = "";
				document.getElementById("ca_ins_prop_premium").value = "";
				document.getElementById("ca_ins_prop_fincge").value = "";

				EnableAll(document.adiCA7["ca_ins_prop_common_units"],"A");
				
				document.getElementById("ca_ins_prop_walls_in").disabled = false;
				document.getElementById("ca_ins_prop_walls_in").options[0].value = "(n/a)";
				document.getElementById("ca_ins_prop_walls_in").options[0].text = "(n/a)";
				document.getElementById("ca_ins_prop_walls_in").value = "(n/a)";
				document.getElementById("ca_ins_prop_walls_in").disabled = true;

				EnableAll(document.adiCA7["ca_ins_prop_pooled"],"A");
				EnableAll(document.adiCA7["ca_ins_prop_coinsurance"],"A");
				EnableAll(document.adiCA7["ca_ins_prop_primary"],"A");
				
				var ca_type = "<?php echo $ca_type;?>";
				if (ca_type == "O") {
					EnableAll(document.adiCA7["ca_ins_prop_lost_rent"], "A");
				}
				EnableAll(document.adiCA7["ca_ins_prop_first_named"],"A");
				EnableAll(document.adiCA7["ca_ins_prop_agreed_amt"],"A");
				
				document.getElementById('ca_ins_prop_replacement').disabled = false;
				document.getElementById('ca_ins_prop_replacement').options[0].value = "S";
				document.getElementById('ca_ins_prop_replacement').options[0].text = "(Select)";
				document.getElementById("ca_ins_prop_replacement").value = "S";
				
				document.getElementById('extlimit').style.display = "none";
				document.getElementById('reglimit').style.display = "table-cell";
				
				EnableAll(document.adiCA7["ca_ins_prop_blanket"], "A");
				document.getElementById("ca_ins_prop_expires").focus();
				break;
				
			case "directors":
				EnableAll(document.adiCA7["ca_ins_directors_cam_named"], "A");
				break;
			
			case "umbrella":
				EnableAll(document.adiCA7["ca_ins_umbrella_extend"], "A");
				break;
					
			case "fidelity":
				document.getElementById("ca_ins_fidelity_carrier").disabled = false;
				document.getElementById("ca_ins_fidelity_premium").disabled = false;
				document.getElementById("ca_ins_fidelity_carrier").value = "";
				document.getElementById("ca_ins_fidelity_premium").value = "";

				document.getElementById("fullALS").disabled = false;
				document.getElementById("fullALS").checked = false;
				
				EnableAll(document.adiCA7["ca_ins_fidelity_state_law"], "A");
				DisableAll(document.adiCA7["ca_ins_fidelity_state_law_met"], "A");
				EnableAll(document.adiCA7["ca_ins_fidelity_cam_named"], "A");
				document.getElementById("ca_ins_fidelity_carrier").focus();
				break;
		}
				
	} else {
		// not "I"
		document.getElementById("ca_ins_" + iType + "_limit").value = "(n/a)";
		document.getElementById("ca_ins_" + iType + "_limit").disabled = true;
		document.getElementById("ca_ins_" + iType + "_ded").value = "(n/a)";
		document.getElementById("ca_ins_" + iType + "_ded").disabled = true;
		switch (iType) {
			case "prop":
				document.getElementById("ca_ins_prop_expires").value = "(n/a)";
				document.getElementById("ca_ins_prop_carrier").value = "(n/a)";
				document.getElementById("ca_ins_prop_premium").value = "(n/a)";
				document.getElementById("ca_ins_prop_fincge").value = "(n/a)";
				document.getElementById("ca_ins_prop_expires").disabled = true;
				document.getElementById("ca_ins_prop_carrier").disabled = true;
				document.getElementById("ca_ins_prop_premium").disabled = true;
				document.getElementById("ca_ins_prop_fincge").disabled = true;

				DisableAll(document.adiCA7["ca_ins_prop_common_units"],"A");
				
				document.getElementById("ca_ins_prop_walls_in").disabled = false;
				document.getElementById("ca_ins_prop_walls_in").options[0].value = "(n/a)";
				document.getElementById("ca_ins_prop_walls_in").options[0].text = "(n/a)";
				document.getElementById("ca_ins_prop_walls_in").value = "(n/a)";
				document.getElementById("ca_ins_prop_walls_in").disabled = true;
				
				document.getElementById('ca_ins_prop_replacement').disabled = false;
				document.getElementById('ca_ins_prop_replacement').options[0].value = "A";
				document.getElementById('ca_ins_prop_replacement').options[0].text = "(n/a)";
				document.getElementById('ca_ins_prop_replacement').value = "A";
				document.getElementById('ca_ins_prop_replacement').disabled = true;

				DisableAll(document.adiCA7["ca_ins_prop_pooled"],"A");
				DisableAll(document.adiCA7["ca_ins_prop_coinsurance"],"A");
				DisableAll(document.adiCA7["ca_ins_prop_primary"],"A");
				DisableAll(document.adiCA7["ca_ins_prop_lost_rent"],"A");
				DisableAll(document.adiCA7["ca_ins_prop_first_named"],"A");
				DisableAll(document.adiCA7["ca_ins_prop_agreed_amt"],"A");
				DisableAll(document.adiCA7["ca_ins_prop_blanket"],"A");
				break;
				
			case "directors":
				DisableAll(document.adiCA7["ca_ins_directors_cam_named"], "A");
				break;
			
			case "umbrella":
				DisableAll(document.adiCA7["ca_ins_umbrella_extend"], "A");
				break;
					
			case "fidelity":
				document.getElementById("ca_ins_fidelity_premium").value = "(n/a)";
				document.getElementById("ca_ins_fidelity_carrier").value = "(n/a)";
				document.getElementById("ca_ins_fidelity_premium").disabled = true;
				document.getElementById("ca_ins_fidelity_carrier").disabled = true;
				
				document.getElementById("fullALS").checked = false;
				document.getElementById("fullALS").disabled = true;
				
				DisableAll(document.adiCA7["ca_ins_fidelity_state_law"], "A");
				DisableAll(document.adiCA7["ca_ins_fidelity_state_law_met"], "A");
				DisableAll(document.adiCA7["ca_ins_fidelity_cam_named"], "A");
				break;
		}
	}

	Changed();
}

function ChangedDate(fld)
{
	ctl = document.getElementById(fld);
	txt = ctl.value;
	if (!(txt > "")) return "";
	
	if (isNaN(new Date(txt))) {
		alert("'" + txt + "' is not a valid date.");
		return;
	}
	var dte = new Date(txt);
	var dtenow = new Date();
	
	ynow = dtenow.getFullYear();
	mnow = dtenow.getMonth();
	ythen = dte.getFullYear();
	mthen = dte.getMonth();
	
	if (ynow > ythen || (ynow == ythen && mnow > mthen)) {
		alert("Date cannot be in the past.");
		if (ctl.name == "ca_ins_prop_expires") {
			document.getElementById('prop_expired').style.display = "";
		}
		return;
	}
	
	txt = dte.toDateString();
	txt = txt.substr(4);
	var x = txt.lastIndexOf(" ");
	txt = txt.substr(0,x) + "," + txt.substr(x);
	
	ctl.value = txt;
	if (ctl.name == "ca_ins_prop_expires") {
		document.getElementById('prop_expired').style.display = "none";
	}
	Changed();	
}

function ChangedEarthquake()
{
	if (RadioGet(document.adiCA7["ca_ins_earthquake"]) == "Y") {
		document.getElementById('eqinfo1').style.display = "";
		document.getElementById('eqinfo2').style.display = "";
	} else {
		document.getElementById('ca_ins_earthquake_ded').value = 0;
		RadioSet(document.adiCA7['ca_ins_earthquake_type'], "A");
		document.getElementById('eqinfo1').style.display = "none";
		document.getElementById('eqinfo2').style.display = "none";
	}
	Changed();
}

function ChangedEarthquakeDed()
{
	var val = document.getElementById('ca_ins_earthquake_ded').value;
	val = NumFloat(val);
	if (val == 0) {
		val = '';
	} else if (val > 50) {
		alert("Percentage of loss is too large.");
		val = '';
	} else {
		val = NumFormat(NumFloat(val));
	}
	document.getElementById('ca_ins_earthquake_ded').value = val;
	
	Changed();
}

function ChangedEmail()
{
	var ctl = document.getElementById("ca_ins_agency_email");
	var eml = ctl.value;
	eml = trim(eml.toLowerCase());
	ctl.value = eml;
	Changed();
	
	if (eml > '') {
		var r = verifyEmail(eml);
		if (r > '') {
			alert("That email address appears to be invalid.\n  Reason: " + r);
			ctl.value = '';
			return;
		}
		var xmlhttp;
		xmlhttp = new XMLHttpRequest();
		xmlhttp.onreadystatechange=function() {
			if (xmlhttp.readyState==4 && xmlhttp.status==200) {
			    txt = trim(xmlhttp.responseText);
			    if (txt.substring(0,4) == "JSON") return '';

				// User email was found. Clear/set the other fields for that email.	
				var U = JSON.parse(txt);
				
				if (U.user_type == "System Admin") {
					alert("That email cannot be used here.");
					ctl.value = '';
					return;		
				}
				
				if (U.user_relationship == "Client") {
					alert("That email cannot be used here.");
					ctl.value = '';
					return;	
				}
				
				// build user's full name.
				var fullname = trim(U.user_sal + " " + U.user_first);
				fullname = trim(fullname + " " + U.user_middle);
				fullname = trim(fullname + " " + U.user_last);
				if (U.user_gen > '') fullname = fullname + ", " + U.user_gen;

				var csz = U.user_city + ", " + U.user_state + " " + U.user_zip;
				
				document.getElementById('ca_ins_agency_name').value = U.user_company;
				document.getElementById('ca_ins_agency_contact').value = fullname;
				document.getElementById('ca_ins_agency_addr').value = U.user_address;
				document.getElementById('ca_ins_agency_csz').value = csz;
				document.getElementById('ca_ins_agency_phone').value = U.user_phone_pri;
				alert("Be sure to add the Fax Number, if you have it available.");
				
			} // end of good return
		} // end of callback function
	
		xmlhttp.open("GET","ajax_user_data.php?eml=" + eml, true);
		xmlhttp.send();

	} // end of email > ''.
	Changed();
}

function ChangedFidelityLaw()
{
	var fidlaw = RadioGet(document.adiCA7["ca_ins_fidelity_state_law"]);
	
	EnableAll(document.adiCA7["ca_ins_fidelity_state_law_met"]);
	if (fidlaw == "N") {
		OptionSet(document.adiCA7["ca_ins_fidelity_state_law_met"], "A");
		DisableAll(document.adiCA7["ca_ins_fidelity_state_law_met"], "A");
	} else {
		OptionSet(document.adiCA7["ca_ins_fidelity_state_law_met"], "");
		DisableOne(document.adiCA7["ca_ins_fidelity_state_law_met"], "A");
	}
	Changed();
}

function ChangedFloodCoverage()
{
	var val = document.getElementById('ca_ins_flood_coverage').value;
	
	if (!(val == "OTHER")) {
		document.getElementById('ca_ins_flood_amount').value = '';
		document.getElementById('floodAmt').style.display = "none";
	}
	if (val == "NONE") {
		document.getElementById('ca_ins_flood_policy').value = "N";
		document.getElementById('ca_ins_flood_100_pct').value = "N";
		document.getElementById('ca_ins_flood_80_pct').value = "N";
		document.getElementById('ca_ins_flood_NFIP_max').value = "N";
	} else if (val == "100") {
		document.getElementById('ca_ins_flood_policy').value = "Y";
		document.getElementById('ca_ins_flood_100_pct').value = "Y";
		document.getElementById('ca_ins_flood_80_pct').value = "Y";
		document.getElementById('ca_ins_flood_NFIP_max').value = "A";
	} else if (val == "80") {
		document.getElementById('ca_ins_flood_policy').value = "Y";
		document.getElementById('ca_ins_flood_100_pct').value = "N";
		document.getElementById('ca_ins_flood_80_pct').value = "Y";
		document.getElementById('ca_ins_flood_NFIP_max').value = "A";
	} else if (val == "NFIP") {
		document.getElementById('ca_ins_flood_policy').value = "Y";
		document.getElementById('ca_ins_flood_100_pct').value = "N";
		document.getElementById('ca_ins_flood_80_pct').value = "N";
		document.getElementById('ca_ins_flood_NFIP_max').value = "Y";
	} else if (val == "OTHER") {
		document.getElementById('ca_ins_flood_policy').value = "Y";
		document.getElementById('ca_ins_flood_100_pct').value = "N";
		document.getElementById('ca_ins_flood_80_pct').value = "N";
		document.getElementById('ca_ins_flood_NFIP_max').value = "N";
		document.getElementById('floodAmt').style.display = "";
	}
	Changed();
}

function ChangedFloodReqd(dochanged)
{	
	if (dochanged == undefined) dochanged = true;
			
	var fldreqd = RadioGet(document.adiCA7['ca_ins_flood_reqd']);
    var reptng = document.getElementById('ca_ins_reporting').value;
    
    if (reptng == "I") {
	    if (fldreqd == 'Y') { 
	    	document.getElementById('floodreqdmsg').innerHTML = 
	    		"<b>Flood insurance is required.</b>";
	    } else if (fldreqd == "N") {
	    	document.getElementById('floodreqdmsg').innerHTML = 
	    		"(Flood insurance is not required.)";
	   	} else { 
	    	document.getElementById('floodreqdmsg').innerHTML = 
	        	'<span style="color:red; font-weight:bold">'
	        	+ 'Please make a selection at the top of this page for flood insurance '
	        	+ 'being required.</span>';
	    }
	}
    ChangedReqd(dochanged);
}

function ChangedOther()
{
	var txt = document.getElementById('ca_ins_other').value;
	if (!(txt > '')) document.getElementById('ca_ins_other').value = "(None)";
	Changed();
}

function ChangedPhone(fld)
{
	if (fld == "phone") var ctl = document.getElementById("ca_ins_agency_phone");
	else var ctl = document.getElementById("ca_ins_agency_fax");
	if (ctl.value > "") ctl.value = verifyPhone(ctl.value);
	Changed();
}

function ChangedPropCoverage()
{
	var val = RadioGet(document.adiCA7["ca_ins_prop_common_units"]);
	var ctl = document.adiCA7["ca_ins_prop_walls_in"];
	ctl.disabled = false;
	
	if (val == "A" || val == "N") {
		ctl.options[0].value = "(n/a)";
		ctl.options[0].text = "(n/a)";
		ctl.value = "(n/a)";
		ctl.disabled = true;
		
	} else {
		ctl.options[0].value = "(Select)";
		ctl.options[0].text = "(Select)";
		ctl.value = "(Select)";
	}
	Changed();
}

function ChangedReplacement()
{
	document.getElementById('extlimit').style.display = "none";
	document.getElementById('reglimit').style.display = "table-cell";
	document.getElementById('ca_ins_prop_limit').disabled = false;
	
	var repl = document.getElementById('ca_ins_prop_replacement').value;
	if (repl == "A") {
		document.getElementById('ca_ins_prop_limit').value = "(n/a)";
		document.getElementById('ca_ins_prop_limit').disabled = true;
		
	} else if (repl == "G") {
		document.getElementById('ca_ins_prop_limit').value = "(No Limit)";
		document.getElementById('ca_ins_prop_limit').disabled = true;
		
	} else {
		if (document.getElementById('ca_ins_prop_limit').value == "(n/a)") {
			document.getElementById('ca_ins_prop_limit').value = "";
		}
		if (document.getElementById('ca_ins_prop_limit').value == "(No Limit)") {
			document.getElementById('ca_ins_prop_limit').value = "";
		}
		if (document.getElementById('ca_ins_prop_limit').value == "999999999") {
			document.getElementById('ca_ins_prop_limit').value = "";
		}
		if (repl == "E") {
			document.getElementById('reglimit').style.display = "none";
			document.getElementById('extlimit').style.display = "table-cell";
		}
	}
	if (document.getElementById('ca_ins_prop_limit').disabled === false) {
//		document.getElementById('ca_ins_prop_limit').focus();
	}
	Changed();
}

function ChangedReporting()
{
/*		
	$ary["I"] = "Print info entered here.";
	$ary["A"] = "Print '(Contact agency.)'";
	$ary["C"] = "Print '(See certificate.)'";
*/
	var val = document.getElementById("ca_ins_reporting").value;
	var newText = '';
	if (val == "C") {
		var msg = "Changing this value will clear all current limit and deductible settings and erase  \n" +
				  "any information now stored for the insurance agency.\n\n" +
				  "Click OK to continue or Cancel to abort.";
		if (confirm(msg)) newText = "(See certificate.)";
		else newText = "cancelled";
		
	} else if (val == "A") {
		var msg = "Changing this value will clear all limit and deductible settings, but you will need  \n" +
				  "the insurance agency contact information to save your changes.\n\n" +
				  "Click OK to continue or Cancel to abort.";
		if (confirm(msg)) newText = "(Contact agency.)"
		else newText = "cancelled";
			
	} else if (val == "I") {
		var msg = "To use this setting you will need to know all coverages, including limits and deductibles,  \n" +
				  "for this association.  If you have that information now, click OK to continue.  If not, \n" +
				  "click Cancel and return to this page after you have collected it.";
		if (!(confirm(msg))) newText = "cancelled";
		else newText = '';
		
	} else {
		var msg = "You must make a selection for the reporting type.";
		alert (msg);
		newText = 'cancelled';
	}
	
	if (newText == 'cancelled') {
		document.getElementById("ca_ins_reporting").value = oldReporting;
		return;
	}
	
	EnableAllControls(document.adiCA7);
	
	var ctls=new Array(); 
	ctls[0] = "prop";
	ctls[1] = "liability";
	ctls[2] = "directors";
	ctls[3] = "umbrella";
	ctls[4] = "fidelity";
	ctls[5] = "flood";
	ctls[6] = "earthquake";
	ctls[7] = "windstorm";
	ctls[8] = "mechanical";
	ctls[9] = "other";
	
	// Set all deductible and limit fields to blank.	
	for (x = 0; x < 9; x++) {
		if (!(x==5)) {
			var ctl = document.adiCA7["ca_ins_" + ctls[x]];
			OptionSet(ctl, "N");
		}
		if (x < 5) {
			ChangedCoverage(ctls[x]);
		}
	}
	
	OptionSet(document.adiCA7["ca_ins_flood_80_pct"], "A");
	OptionSet(document.adiCA7["ca_ins_flood_NFIP_max"], "A");
	OptionSet(document.adiCA7["ca_ins_flood_policy"], "A");
	document.getElementById("ca_ins_other").value = "(n/a)";
	document.getElementById('ca_ins_notes').value = "";
	
	if (val == "I") {
		OptionSet(document.adiCA7["ca_ins_flood_policy"], "N");
		document.getElementById("ca_ins_other").value = "(None)";
	}
		
	if (val == "C") {
		document.getElementById("ca_ins_agency_contact").value = '';
		document.getElementById("ca_ins_agency_name").value = '';
		document.getElementById("ca_ins_agency_addr").value = '';
		document.getElementById("ca_ins_agency_csz").value = '';
		document.getElementById("ca_ins_agency_phone").value = '';
		document.getElementById("ca_ins_agency_fax").value = '';
		document.getElementById("ca_ins_agency_email").value = '';
	}
	
	Changed();
	SubmitIt('');
}

function ChangedReqd(dochanged)
{
	if (dochanged == undefined) dochanged = true;
	
	if (RadioGet(document.adiCA7['ca_ins_flood_reqd']) > '')
		document.getElementById('floodmsg').style.display = "none";
	else document.getElementById('floodmsg').style.display = "";
	
	if (RadioGet(document.adiCA7['ca_ins_ded_budgeted']) > '')
		document.getElementById('budgetmsg').style.display = "none";
	else document.getElementById('budgetmsg').style.display = "";
	
	if (RadioGet(document.adiCA7['ca_ins_ded_owner']) > '')
		document.getElementById('dedmsg').style.display = "none";
	else document.getElementById('dedmsg').style.display = "";
	
	if (RadioGet(document.adiCA7['ca_ins_ded_large']) > '')
		document.getElementById('largemsg').style.display = "none";
	else document.getElementById('largemsg').style.display = "";
	
	if (dochanged) Changed();
}

function ChangedVal(ctlName)
{
/*
	Only output is blank, a valid number, "(None)" or "(No Limit)".
	If it can't be converted to one of these, an error results.
*/	
	var val = document.getElementById(ctlName).value;
	var hold = val;
	
	if (!(val > "")) {
		Changed();
		return;
	}
	
	// Correct text entries
	val = val.replace(" ", "");
	val = val.toLowerCase();
	
	val = val.replace(">", "");
	val = val.replace("<", "");
	val = val.replace(",", "");
	val = val.replace("$", "");
	val = val.replace("(", "");
	val = val.replace(")", "");
	val = val.replace("-", "");
	
	if (val == "00" || val == "0" || val == "0.00" || val == "00.00" || val == "0.0" || val == "0.") val = "zero";
	
	if (IsNumeric(val)) {
		var num = parseFloat(val);
		if (ctlName.indexOf("_limit") > -1 && num < 10000) {
			alert("That value seems low for a limit.");
		}
		if (ctlName.indexOf("_ded") > -1 && num < 500) {
			alert("That value seems low for a deductible.");
		}
		val = "$" + NumFormat(NumFloat(val));
		
	} else {
		if (val.indexOf("limit") > -1) 		val = "(No Limit)";
		if (val.indexOf("none") > -1) 		val = "(None)";
		if (val.indexOf("na") > -1) 		val = "(n/a)";
		if (val.indexOf("n/a") > -1) 		val = "(n/a)";
		if (val.indexOf("zero") > -1) 		val = "Zero";
		
		if (ctlName.indexOf("_limit") > -1 && (val == '(None)' || val == '(n/a)')) val = "(No Limit)";
		if (ctlName.indexOf("_ded") > -1 && (val == 'Zero' || val == '(n/a)')) val = "(None)";
				
		if (ctlName.indexOf("_premium") > -1 && (val == 'Zero' || val == '(n/a)')) val = "(None)";
				
		if (val == "(No Limit)" || val == "(None)" || val == "Zero") {
			// everything is OK.
		} else {
			alert("'" + hold + "' is not a valid entry here.");
			return;
		}
		 
		if (ctlName.indexOf("_limit") > -1) {
			if (val == "(None)" || val == "(n/a)") val = "(No Limit)";
			if (val == "Zero") {
				alert("Coverage limits must be greater than zero.");
				val = "";
			}
			if (ctlName == "ca_ins_prop_limit" && val == "(No Limit)") {
				alert("Please select 'Guaranteed Replacement Cost (no limit)' if no limit applies.");
				val = "";
				document.getElementById('ca_ins_prop_replacement').focus();
			}
			if (ctlName == "ca_ins_fidelity_limit" && val == "(No Limit)") {
				alert("If coverage is for the Full Actual Loss Sustained, please check the 'Full ALS' box.");
			}
		} else {
			if (val == "Zero") val = "(None)";
		}
		if (ctlName.indexOf("_ded") > -1) {
			if (val == "(No Limit)") {
				alert("'No Limit' does not apply to deductibles.");
				val = "";
			}
		}
		if (ctlName.indexOf("_premium") > -1) {
			alert("'" + hold + "' is not valid for a premium amount.");
			val = "";	
		}
		if (ctlName.indexOf("_fincge") > -1  && val == "(No Limit)") {
			alert("'No Limit' is not valid for a finance charge.");
			val = "";	
		}
	}
		
	document.getElementById(ctlName).value = val;
	Changed();
}

function ChangedWallsIn()
{
	var val = document.getElementById('ca_ins_prop_walls_in').value;
	if (val == "(Select)") document.getElementById('ca_ins_prop_walls_in').style.backgroundColor = "yellow";
	else document.getElementById('ca_ins_prop_walls_in').style.backgroundColor = "white";
	Changed(); 
}

function ChangedWindstorm()
{
	document.getElementById('wsinfo').style.display = "";
	if (RadioGet(document.adiCA7["ca_ins_windstorm"]) == "Y") {
		if (document.getElementById('ca_ins_windstorm_ded').value == "(n/a)") {
			document.getElementById('ca_ins_windstorm_ded').value = "";
		}

	} else if (RadioGet(document.adiCA7["ca_ins_windstorm"]) == "P") {
		if (RadioGet(document.adiCA7["ca_ins_prop"]) == "Y") {
			document.getElementById('ca_ins_windstorm_ded').value = "(See property policy.)";
			document.getElementById('ca_ins_windstorm_ded').disabled = true;
		} else {
			alert("Property insurance is required for that setting.");
			RadioSet(document.adiCA7["ca_ins_windstorm"], "N");
			document.getElementById('ca_ins_windstorm_ded').value = "(n/a)";
			document.getElementById('wsinfo').style.display = "none";
		}

	} else {
		document.getElementById('ca_ins_windstorm_ded').value = "(n/a)";
		document.getElementById('wsinfo').style.display = "none";
	}
	Changed();
}

function ChangedWindstormDed()
{
	var val = document.getElementById('ca_ins_windstorm_ded').value;
	if (!(val > '')) {
		val = '';
	} else if (NumFloat(val) == 0) {
		val = '';
	} else { 
		if (val.indexOf("$") > -1) {
			val = "$" + NumFormat(NumFloat(val), 0);
		} else if (val.indexOf("%") > -1) {
			val = NumFormat(NumFloat(val)) + "%";
		} else {
			val = NumFloat(val);
			if (val == 0) {
				val = '';
			} else if (val < 100) {
				val = NumFormat(val) + "%";		// val has already been through NumFloat()
			} else {
				val = "$" + NumFormat(val, 0);	// val has already been through NumFloat()
			}
		}
	}
	document.getElementById('ca_ins_windstorm_ded').value = val;	
	Changed();
}

function ChangedWorkersComp()
{
	if (RadioGet(document.adiCA7["ca_ins_workers_comp"]) == "Y") {
		document.getElementById('ca_ins_workers_comp_premium').disabled = false;		
		if (document.getElementById('ca_ins_workers_comp_premium').value == "(n/a)") {
			document.getElementById('ca_ins_workers_comp_premium').value = "";
		}
		
	} else {
		document.getElementById('ca_ins_workers_comp_premium').value = "(n/a)";
		document.getElementById('ca_ins_workers_comp_premium').disabled = true;		
	}
	Changed();
}

function FullALS()
{
	if (document.getElementById('fullALS').checked === true) {
		document.getElementById('ca_ins_fidelity_limit').value = "Full ALS";
		document.getElementById('ca_ins_fidelity_limit').disabled = true;
	} else {
		document.getElementById('ca_ins_fidelity_limit').disabled = false;
		document.getElementById('ca_ins_fidelity_limit').value = "";
	}
	Changed();
}

function NewAgent()
{
	var stats = "directories=0, fullscreen=0, height=500, width=900, left=200, top=100, location=0, " +
				"menubar=0, resizable=1, scrollbars=1, status=0, toolbar=0";
	var popup = window.open('adiAgentList.php?popup=Y', "Agents", stats);
}

function NoAgent()
{
	document.getElementById('ca_ins_agent_user_id').value = "-1";
	if (confirm("Clear agency info?  (OK = Yes  Cancel = No)")) {
		document.getElementById('ca_ins_agent_user_id').value = "-1";
		document.getElementById('ca_ins_agency_contact').value = "";
		document.getElementById('ca_ins_agency_name').value = "";
		document.getElementById('ca_ins_agency_addr').value = "";
		document.getElementById('ca_ins_agency_csz').value = "";
		document.getElementById('ca_ins_agency_phone').value = "";
		document.getElementById('ca_ins_agency_fax').value = "";
		document.getElementById('ca_ins_agency_email').value = "";
	}
	Changed();
	SubmitIt();
}

function NotRequired()
{
	var nr = new Array("ca_ins_agency_contact", "ca_ins_agency_fax", "ca_ins_agency_email", 
		"ca_ins_prop_carrier", "ca_ins_prop_premium", "ca_ins_prop_fincge",
		"ca_ins_fidelity_carrier", "ca_ins_fidelity_premium");
	
	for (x=0; x < nr.length; x++) {
		if (document.getElementById(nr[x]).style.backgroundColor == "yellow") {
			document.getElementById(nr[x]).style.backgroundColor = "LightCyan";
		}
	}
	
	if (!(document.getElementById('ca_ins_notes').value > "")) {
		
		if (document.getElementById('ca_ins_prop_replacement').value == "E") {
			document.getElementById('ca_ins_notes').style.backgroundColor = "yellow";
		} else {
			document.getElementById('ca_ins_notes').style.backgroundColor = "LightCyan";
		}
	}
}

function EditCert(id)
{
	if (id == "-1") return;
	document.getElementById('doc_id').value = id;
	SubmitIt('editcert');
}

function UploadCert()
{
	var svd = document.getElementById('saved').value;
	if (svd == "N") {
		var txt = "If you leave this page now, you will lose your changes.  \n"
				+ "Click OK to leave now or Cancel to stay on this page.";
		if (!(confirm(txt))) return;
	}
	SubmitIt('uploadcert');
}
	
function ViewCert(cam, fname)
{
	if (!(fname > '')) return;
	var ca = "<?php echo $ca_id;?>";
	var rand = Math.floor((Math.random() * 1000) + 1);
	var lnk = "../clients/" + cam + "/" + ca + "/cadocs/" + fname + "?r=" + rand;
	var opt = "location=0, status=0, toolbar=0, menubar=1, directories=0, width=750, height=900, resizable";
	window.open(lnk, "doc" + rand, opt);	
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
	SubmitIt('save');
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiCA7);
	document.adiCA7.submit();
}

//-->
</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">

td 	{padding-right:5px}
th	{text-align:left; padding-top:10px; font-weight:bold; color:rgb(#a00000)}
tr	{vertical-align: top}

td.reg
	{ 
		border:none;
		height:18px;
		vertical-align:middle;
		font-family:Verdana, Geneva, sans-serif;
		font-size:11px;
		padding-left:5px;
		padding-right:5px;
	}
	
th.blue
	{
		height:16px;
		vertical-align:middle;
		background-color:rgb(#a00000);
		color:#FFF; 
		font-weight:bold;
		font-size:10px;
		text-align:left;
		padding-left:5px;
		padding-right:5px;
		border-color:rgb(#a00000)
	}

</style>

</head>
<body>
<div class="container">
<form name="adiCA7" action="adiCA7.php" method="post">

<?php 
	PageHeader("Association Settings 7");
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
<input type="hidden" name="ca_type"	id="ca_type" value="<?php echo $ca_type;?>" />
<input type="hidden" name="ca_last_update" 	id="ca_last_update"	value="<?php echo $ca_last_update;?>" />
<input type="hidden" name="ca_clients_id" id="ca_clients_id" value="<?php echo $ca_clients_id;?>" />
<input type="hidden" name="winnum"  id="winnum" value="0" />
<input type="hidden" name="doc_id"	id="doc_id" value="-1" />

<input type="hidden" name="cam_insurance_info_default" id="cam_insurance_info_default" 
	value="<?php echo $cam_insurance_info_default;?>" />

<table style="width: 99%; border-style: none; border-spacing: 2px; padding: 1px; margin-top:5px">    
<tbody>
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
	            		Insurance Information, Types &amp; Coverages
	            	</td>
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
</tbody>    
</table>

<table style="width:99%; border-style:none; border-spacing:1px; padding:1px; margin-top:12px">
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
    	<td style="width:50%; text-align: center">ResaleDocPro ID:&nbsp;<?php echo $ca_id;?></td>
    	<td style="width:50%; text-align: center">Client ID:&nbsp;<?php echo $ca_clients_id;?></td>
    </tr>

</table>
    
<table id="generalinfo" style="border-style: none; border-spacing: 2px; padding: 1px">
<tbody>
	<tr>
    	<td style="width: 10px; height: 5px"></td>
    	<td style="width: 10px"></td>
        <td style="width: 605px"></td>
        <td></td>
    </tr>
    <tr><th colspan="4" style="padding-bottom:5px">General Insurance Information</th></tr>
<?php
	if ($ut != "Insurance Agent") {	?>    
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Type of property insurance needed for the home/unit?</td>
        <td>
        	<select name="ca_ins_owner_type" id="ca_ins_owner_type" onchange="Changed()" >
            <?php 
				if (!$ca_ins_owner_type > '') echo '<option value="" selected="selected">(Select)</option>';
				$sql = 'SELECT lu_value, lu_text FROM lu_insurance_policy ORDER BY list_order';
				OptionsFromQuery($sql, 0, 1, $ca_ins_owner_type);
			?>
            </select>	
        </td>
    </tr>
<?php
	} ?>
	<tr>
        <td>&nbsp;</td>
        <td colspan="2" style="padding-top:10px; vertical-align:top; padding-bottom:5px"> 
        	How are the association's common area insurance premiums paid by the owners?</td>
        <td style="padding-top:10px; vertical-align:top; padding-bottom:5px">
        	<input type="radio" name="ca_ins_how_paid" id="ca_ins_how_paid" value="I" 
             	onclick="Changed()" <?php if ($ca_ins_how_paid == "I") echo "checked ";?>/>Included in regular assessment.<br>  
            <input type="radio" name="ca_ins_how_paid" id="ca_ins_how_paid" value="B" 
             	onclick="Changed()" <?php if ($ca_ins_how_paid == "B") echo "checked ";?>/>Billed to owners separately.  
	</tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Is any part of any building in the association located in a flood zone?</td>
        <td>
             <input type="radio" name="ca_ins_flood_reqd" id="ca_ins_flood_reqd" value="Y" onclick="ChangedFloodReqd()" <?php if ($ca_ins_flood_reqd == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_ins_flood_reqd" id="ca_ins_flood_reqd" value="N" onclick="ChangedFloodReqd()" <?php if ($ca_ins_flood_reqd == "N") echo "checked ";?>/>No
             &nbsp;&nbsp;<span id="floodmsg" style="color:red"><b>* Missing! *</b></span>  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2" style="padding-top:3px">
        	Can an owner be responsible for paying the association's property insurance deductible?
        </td>
        <td style="padding-top:3px">
            <input type="radio" name="ca_ins_ded_owner" id="ca_ins_ded_owner" value="Y" onclick="ChangedReqd()" <?php if ($ca_ins_ded_owner == "Y") echo "checked ";?>/>Yes  
            <input type="radio" name="ca_ins_ded_owner" id="ca_ins_ded_owner" value="N" onclick="ChangedReqd()" <?php if ($ca_ins_ded_owner == "N") echo "checked ";?>/>No  
        	&nbsp;&nbsp;<span id="dedmsg" style="color:red"><b>* Missing! *</b></span>  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Does the association budget for insurance deductibles?</td>
        <td>
            <input type="radio" name="ca_ins_ded_budgeted" id="ca_ins_ded_budgeted" value="Y" 
            	onclick="ChangedReqd()" <?php if ($ca_ins_ded_budgeted == "Y") echo "checked ";?>/>Yes  
            <input type="radio" name="ca_ins_ded_budgeted" id="ca_ins_ded_budgeted" value="N" 
             	onclick="ChangedReqd()" <?php if ($ca_ins_ded_budgeted == "N") echo "checked ";?>/>No
            &nbsp;&nbsp;<span id="budgetmsg" style="color:red"><b>* Missing! *</b></span>  
		</td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">
        	Does the association have a large, special deductible such as for windstorm or flood?
        </td>
        <td style="vertical-align: middle">
             <input type="radio" name="ca_ins_ded_large" id="ca_ins_ded_large" value="Y" onclick="ChangedReqd()" <?php if ($ca_ins_ded_large == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_ins_ded_large" id="ca_ins_ded_large" value="N" onclick="ChangedReqd()" <?php if ($ca_ins_ded_large == "N") echo "checked ";?>/>No  
             &nbsp;&nbsp;<span id="largemsg" style="color:red"><b>* Missing! *</b></span>  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Does the association have sufficient funds to pay 100% of its insurance deductibles and/or can<br>funds be obtained from other sources if necessary?</td>
        <td>
        	<input type="radio" name="ca_ins_ded_funds" id="ca_ins_ded_funds" value="Y" 
             	onclick="Changed()" <?php if ($ca_ins_ded_funds == "Y") echo "checked ";?>/>Yes  
            <input type="radio" name="ca_ins_ded_funds" id="ca_ins_ded_funds" value="N" 
             	onclick="Changed()" <?php if ($ca_ins_ded_funds == "N") echo "checked ";?>/>No
            &nbsp;&nbsp;  
            <input type="radio" name="ca_ins_ded_funds" id="ca_ins_ded_funds" value="U" 
             	onclick="Changed()" <?php if ($ca_ins_ded_funds == "U") echo "checked ";?>/>(No Representation)  
        </td>
    </tr>

    <tr>
        <td style="height: 30px">&nbsp;</td>
        <td colspan="2" style="vertical-align: middle">
        	Select the type of insurance reporting to include with this association's reports.
        </td>
        <td style="vertical-align: middle">
             <select name="ca_ins_reporting" id="ca_ins_reporting" onchange="ChangedReporting()" 
			 <?php if ($cam_insurance_info_default != "O") echo ' disabled="disabled"';?> >
        <?php
				if ($ca_ins_reporting == '') echo '<option value="" selected="selected">(Select)</option>';
				$ary = array();
				$ary["I"] = "Print info entered here.";
				$ary["A"] = "Print '(Contact agency.)'";
				$ary["C"] = "Print '(See certificate.)'";
				OptionsFromArray2($ary, $ca_ins_reporting);
		?>
             </select>
        </td>
    </tr>
</tbody>    
</table>

<table id="notI" style="width: 99%">
<tbody>
	<tr><td style="height: 10px"></td></tr>
	<tr id="certificate">
    	<td style="line-height:25px; text-align: center"><span style="font-size: larger; color: #0000F2">
        	<b>Reports will print "(See certificate.)" instead of coverage values.</b></span>
        </td>
    </tr>
	<tr id="agency">
    	<td style="line-height:25px; text-align: center"><span style="font-size: larger; color: #0000F2">
        	<b>Reports will print "(Contact agency.)" instead of coverage values.</b></span>
        </td>
    </tr>    
</tbody>
</table>


<table id="certs">
<tbody>
	<tr>
    	<td style="width: 10px; height: 10px"></td>
    	<td style="width: 10px"></td>
        <td></td>
    </tr>
	<tr>
    	<th colspan="3"><b>Insurance Documents</b></th>
	</tr><?php
	if (count($docsAry) == 0) { ?>
    	<tr>
        	<td>&nbsp;</td>
            <td colspan="2"><?php
            	if ($ca_ins_reporting == "C") echo '<span style="color: red"><b>'; ?>
				No insurance documents are uploaded for this association.<?php
                if ($ca_ins_reporting == "C") echo '</b></span>'; ?>
            </td>
        </tr>
    	<tr>
        	<td colspan="2">&nbsp;</td>
            <td><a href="javascript:UploadCert()">Upload New Certificate of Insurance</a></td>
        </tr><?php

	} else { ?>
    	<tr>
        	<td>&nbsp;</td>
            <td colspan="2" style="height: 25px">
            	The following insurance documents have been uploaded for this association:
            </td>
        </tr>
        <tr>
        	<td colspan="2">&nbsp;</td>
            <td>
            	<table style="border-collapse:collapse">
                <thead>
                	<tr>
                        <th class="blue">Document Name</th>
                        <th class="blue">Description</th>
                        <th class="blue">Uploaded</th>
                        <th class="blue">Review</th>
                        <th class="blue">File Name</th>
                        <th class="blue" style="text-align:center">View</th>
                        <th class="blue" style="text-align:center">Edit</th>
                    </tr>
				</thead>
				<tbody><?php
		foreach($docsAry as $idx => $ary) { ?>
                    <tr>
                        <td class="reg"><?php echo $ary['doc_name'];?></td>
                        <td class="reg"><?php echo $ary['doc_desc'];?></td>
                        <td class="reg"><?php 
                            if (GoodDate($ary['doc_uploaded'])) echo date('M j, Y', strtotime($ary['doc_uploaded']));
                            else echo '(no info)'; ?>
                        </td>
                        <td class="reg"><?php 
                            if (GoodDate($ary['doc_review'])) {
								if (strtotime($ary['doc_review']) < time()) {
									echo '<span style="color: red"><b>'
										 . date('M j, Y', strtotime($ary['doc_review']))
										 . '</b></span>';
								} else {
									echo date('M j, Y', strtotime($ary['doc_review']));
								}
							} else {
								echo '(no info)'; 
							} ?>
                        </td>
                        <td class="reg"><?php echo $ary['doc_file'];?></td>
						<td class="reg" style="text-align:center"><?php
			if ($ary['HTML'] > '') {  
                          ?><a href="javascript: ViewCert('<?php 
						  	echo $ary['cam_code'] . "', '" . $ary['HTML'];?>')">View</a><?php
			} else {
				echo '--';
			} ?>
                        </td>
						<td class="reg" style="text-align:center">
                        	<a href="javascript: EditCert('<?php echo $ary['doc_id'];?>')">Edit</a>
                        </td>
                    </tr><?php
    	} // end of foreach ?>
        		</tbody>
        		</table>
            </td>
        </tr><?php
	} ?>
</tbody>
</table>

<table id="agent_editor" style="border-style: none; border-spacing: 2px; padding: 1px">
<tbody>
	<tr>
    	<td style="width: 10px; height: 10px"></td>
        <td style="width: 800px"></td>
    </tr>
    <tr><th colspan="2"><b>Agent Editor</b></th></tr>
    <tr id="agentmsg">
    	<td>&nbsp;</td>
        <td>
You may select a registered "Insurance Agent" user which will have access to this page so that they can edit the information for this association.&nbsp;&nbsp;The user must be set up in ResaleDocPro to select them and only a Client Admin can add an Insurance Agent user or change the agent selected for an association.&nbsp;&nbsp;Changing this selection will automatically update the Agency Information.&nbsp;&nbsp;<i>Selecting an agent will turn off the requirement that all fields be completed before saving.</i>
		</td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
    	<td style="height: 30px; vertical-align: middle; <?php if ($ut == "System Admin" || $ut == "Client Admin") echo ' text-align: center';?>">
    		<b>
<?php		if ($agents == 0) {
                echo "(No insurance agents are in the users table.";
            } elseif ($ca_ins_agent_user_id == -1) {
                echo "(No insurance agent has been selected to edit this page.)";
            } else {
                echo "Agent selected:&nbsp;&nbsp;" . $agent_name . " of " . $agent_company;
            } ?></b>
        </td>
    </tr>
    <tr id="agentbuttons">
    	<td>&nbsp;</td>
        <td style="height: 40px; vertical-align: middle; text-align: center"><?php 
		if ($ut == "System Admin" || $ut == "Client Admin") {
			if ($agents > 0) {  ?>
			<input type="button" name="cmdAgent" id="cmdAgent" value="<?php if ($ca_ins_agent_user_id == -1) echo "Select Agent"; else echo "Change Agent";?>" onclick="javascript: NewAgent()" />
<?php		}
			if ($ca_ins_agent_user_id > 0) {	?>
			&nbsp;&nbsp;
			<input type="button" name="cmdNoAgent" id="cmdNoAgent" value="Remove Agent" onclick="javascript: NoAgent()" />
<?php		}
		} ?>
        	<input type="hidden" name="ca_ins_agent_user_id" id="ca_ins_agent_user_id" value="<?php echo $ca_ins_agent_user_id;?>" />
        </td>   	
	</tr>
</tbody>
</table>
    
<table id="agencyinfo" style="border-style: none; border-spacing: 2px; padding: 1px">
<tbody>
	<tr>
    	<td style="width: 10px; height: 10px"></td>
    	<td style="width: 500px"></td>
        <td></td>
    </tr>
    <tr>
    	<th colspan="3"><?php
			if ($ca_ins_reporting == "I") echo "Primary Insurance Agency Information";
			else echo "Insurance Agency Contact Information";?>
		</th>
	</tr>
    <tr>
        <td>&nbsp;</td>
        <td>
        	Name of Insurance Agency<?php 
			if ($ca_ins_reporting == "A") {
				echo " or Company that can provide the insurance information";
			} ?>.
        </td>
        <td>
        	<input type="text" name="ca_ins_agency_name" id="ca_ins_agency_name" 
        		autocomplete="nope" size="48" 
        		onchange="Changed()" value="<?php echo $ca_ins_agency_name;?>" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td>Contact name.</td>
        <td><input type="text" name="ca_ins_agency_contact" id="ca_ins_agency_contact" 
        	autocomplete="nope" size="48" 
        	onchange="Changed()" value="<?php echo $ca_ins_agency_contact;?>" />
        </td>
    </tr>
    <tr>
        <td style="height: 26px"></td>
        <td style="height: 26px">Street address.</td>
        <td style="height: 26px">
        	<input type="text" name="ca_ins_agency_addr" id="ca_ins_agency_addr" 
        	autocomplete="nope" size="48" 
        	onchange="Changed()" value="<?php echo $ca_ins_agency_addr;?>" />
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td>City/state/zip.</td>
        <td>
        	<input type="text" name="ca_ins_agency_csz" id="ca_ins_agency_csz" 
        		autocomplete="nope" size="48" 
        		onchange="Changed()" value="<?php echo $ca_ins_agency_csz;?>" />
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td>Phone number.</td>
        <td>
        	<input type="text" name="ca_ins_agency_phone" id="ca_ins_agency_phone" 
        		autocomplete="nope" size="16" 
        		onchange="ChangedPhone('phone')" value="<?php echo $ca_ins_agency_phone;?>" />
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td>Fax number.</td>
        <td>
        	<input type="text" name="ca_ins_agency_fax" id="ca_ins_agency_fax" 
        		autocomplete="nope" size="16" 
        		onchange="ChangedPhone('fax')" value="<?php echo $ca_ins_agency_fax;?>" />
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td>Email address.</td>
        <td>
        	<input type="text" name="ca_ins_agency_email" id="ca_ins_agency_email" 
        		size="30" 
        		onchange="ChangedEmail()" value="<?php echo $ca_ins_agency_email;?>" />
        </td>
    </tr>
</tbody>    
</table>

<table id="coverages" style="border-style: none; border-spacing: 4px; padding: 0px">
<tbody>
	<tr>
    	<td style="width: 10px; height: 10px"></td>
    	<td style="width: 10px"></td>
        <td style="width: 605px"></td>
        <td></td>
    </tr>
    
    <tr><th colspan="4">Property Insurance</th></tr>
<?php
	if ($ut == "Insurance Agent") {	?>    
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Type of property insurance needed for the home/unit?</td>
        <td style="width:25%">
        	<select name="ca_ins_owner_type" id="ca_ins_owner_type" onchange="Changed()" >
            <?php 
				if (!$ca_ins_owner_type > '') echo '<option value="" selected="selected">(Select)</option>';
				$sql = 'SELECT lu_value, lu_text FROM lu_insurance_policy ORDER BY list_order';
				OptionsFromQuery($sql, 0, 1, $ca_ins_owner_type);
			?>
            </select>	
        </td>
    </tr>
<?php
	} ?>
    <tr>
        <td style="height: 24px"></td>
        <td colspan="2" style="height: 24px">Does the association carry property insurance?</td>
        <td style="height: 24px"><?php
		if ($ca_ins_reporting == "I") { ?>
            <input type="radio" name="ca_ins_prop" id="ca_ins_prop" value="Y" 
            	onclick="ChangedCoverage('prop')" <?php if ($ca_ins_prop == "Y") echo "checked ";?>/>Yes  
            <input type="radio" name="ca_ins_prop" id="ca_ins_prop" value="N" 
             	onclick="ChangedCoverage('prop')" <?php if ($ca_ins_prop == "N") echo "checked ";?>/>No <?php
		} else { ?>
        	<input type="hidden" name="ca_ins_prop" id="ca_ins_prop" value="A" /><?php
		} ?>
        </td>
    </tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
        <td>Policy expiration date:</td>
        <td>
        	<input type="text" name="ca_ins_prop_expires" id="ca_ins_prop_expires" size="12" 
            	value="<?php echo $ca_ins_prop_expires;?>" onchange="ChangedDate('ca_ins_prop_expires')" />
            	<span id="prop_expired" style="color: red; vertical-align:middle"><b>Expired!</b></span>
        </td>
    </tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
        <td>Carrier:</td>
        <td>
        	<input type="text" name="ca_ins_prop_carrier" id="ca_ins_prop_carrier" size="24" 
            	value="<?php echo $ca_ins_prop_carrier;?>" onchange="Changed()" />
        </td>
    </tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
        <td>Annual Premium:</td>
        <td>
        	<input type="text" name="ca_ins_prop_premium" id="ca_ins_prop_premium" size="12" style="text-align:right" 
            	value="<?php echo $ca_ins_prop_premium;?>" onchange="ChangedVal('ca_ins_prop_premium')" />
        </td>
    </tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
        <td>Finance Charge:</td>
        <td>
        	<input type="text" name="ca_ins_prop_fincge" id="ca_ins_prop_fincge" size="12" style="text-align:right"
            	value="<?php echo $ca_ins_prop_fincge;?>" onchange="ChangedVal('ca_ins_prop_fincge')" />
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Does this policy cover BOTH the common elements/areas AND the homes/units?</td>
        <td>
             <input type="radio" name="ca_ins_prop_common_units" id="ca_ins_prop_common_units" value="Y" onclick="ChangedPropCoverage()" <?php if ($ca_ins_prop_common_units == "Y") echo "checked ";?>/>Yes
             <input type="radio" name="ca_ins_prop_common_units" id="ca_ins_prop_common_units" value="N" onclick="ChangedPropCoverage()" <?php if ($ca_ins_prop_common_units == "N") echo "checked ";?>/>No
             <input type="radio" name="ca_ins_prop_common_units" id="ca_ins_prop_common_units" value="A" onclick="ChangedPropCoverage()" <?php if ($ca_ins_prop_common_units == "A") echo "checked ";?>/>(n/a)
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>If the property insurance provides coverage for both the common elements and the units, what is the scope of this insurance with respect to the units?&nbsp;</td>
        <td style="vertical-align: middle">
        	<select name="ca_ins_prop_walls_in" id="ca_ins_prop_walls_in" onchange="ChangedWallsIn()" >
        <?php
				$ary = array("(n/a)", "Bare Walls", "Single Entity", "All-in");
				OptionsFromArray($ary, $ca_ins_prop_walls_in);
		?>
            </select>
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Is the property insurance part of a pooled/group program?</td>
        <td>
             <input type="radio" name="ca_ins_prop_pooled" id="ca_ins_prop_pooled" value="Y" onclick="Changed()" <?php if ($ca_ins_prop_pooled == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_ins_prop_pooled" id="ca_ins_prop_pooled" value="N" onclick="Changed()" <?php if ($ca_ins_prop_pooled == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_ins_prop_pooled" id="ca_ins_prop_pooled" value="A" onclick="Changed()" <?php if ($ca_ins_prop_pooled == "A") echo "checked ";?>/>(n/a)
        </td>
    </tr>

    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Is there coinsurance for the property insurance?</td>
        <td>
             <input type="radio" name="ca_ins_prop_coinsurance" id="ca_ins_prop_coinsurance" value="Y" onclick="Changed()" <?php if ($ca_ins_prop_coinsurance == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_ins_prop_coinsurance" id="ca_ins_prop_coinsurance" value="N" onclick="Changed()" <?php if ($ca_ins_prop_coinsurance == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_ins_prop_coinsurance" id="ca_ins_prop_coinsurance" value="A" onclick="Changed()" <?php if ($ca_ins_prop_coinsurance == "A") echo "checked ";?>/>(n/a)
        </td>
    </tr>

    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Is the association's property insurance primary with respect to a loss if that loss is insured by both the association's policy and the unit owner's insurance?</td>
        <td style="vertical-align: middle">
             <input type="radio" name="ca_ins_prop_primary" id="ca_ins_prop_primary" value="Y" onclick="Changed()" <?php if ($ca_ins_prop_primary == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_ins_prop_primary" id="ca_ins_prop_primary" value="N" onclick="Changed()" <?php if ($ca_ins_prop_primary == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_ins_prop_primary" id="ca_ins_prop_primary" value="A" onclick="Changed()" <?php if ($ca_ins_prop_primary == "A") echo "checked ";?>/>(n/a)
        </td>
    </tr>
    
    <tr id="rowLossOfRents">
        <td colspan="2">&nbsp;</td>
        <td>If a Cooperative, does the policy cover Loss of Rents?</td>
        <td>
             <input type="radio" name="ca_ins_prop_lost_rent" id="ca_ins_prop_lost_rent" value="Y" onclick="Changed()" <?php if ($ca_ins_prop_lost_rent == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_ins_prop_lost_rent" id="ca_ins_prop_lost_rent" value="N" onclick="Changed()" <?php if ($ca_ins_prop_lost_rent == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_ins_prop_lost_rent" id="ca_ins_prop_lost_rent" value="A" onclick="Changed()" <?php if ($ca_ins_prop_lost_rent == "A") echo "checked ";?>/>(n/a)
        </td>
    </tr>
    
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Is the association the First Named Insured on its property insurance?</td>
        <td>
             <input type="radio" name="ca_ins_prop_first_named" id="ca_ins_prop_first_named" value="Y" onclick="Changed()" <?php if ($ca_ins_prop_first_named == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_ins_prop_first_named" id="ca_ins_prop_first_named" value="N" onclick="Changed()" <?php if ($ca_ins_prop_first_named == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_ins_prop_first_named" id="ca_ins_prop_first_named" value="A" onclick="Changed()" <?php if ($ca_ins_prop_first_named == "A") echo "checked ";?>/>(n/a)
        </td>
    </tr>
    
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Is there an Agreed Amount endorsement that waives coinsurance?</td>
        <td>
             <input type="radio" name="ca_ins_prop_agreed_amt" id="ca_ins_prop_agreed_amt" value="Y" onclick="Changed()" <?php if ($ca_ins_prop_agreed_amt == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_ins_prop_agreed_amt" id="ca_ins_prop_agreed_amt" value="N" onclick="Changed()" <?php if ($ca_ins_prop_agreed_amt == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_ins_prop_agreed_amt" id="ca_ins_prop_agreed_amt" value="A" onclick="Changed()" <?php if ($ca_ins_prop_agreed_amt == "A") echo "checked ";?>/>(n/a)
        </td>
    </tr>
    <tr><td colspan="4" style="height: 2px"></td></tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>The property insurance limit is specified as:</td>
        <td>
        	<select name="ca_ins_prop_replacement" id="ca_ins_prop_replacement" onchange="ChangedReplacement()" >
            <?php 
				// all options are loaded here, then unneeded ones are removed by javascript, below.
				$sql = 'SELECT lu_value, lu_text FROM lu_insurance_limit WHERE NOT lu_value = "S" ORDER BY list_order';
				OptionsFromQuery($sql, 0, 1, $ca_ins_prop_replacement);
			?>
            </select>	
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td id="extlimit">Enter limit here and also include coverage percentage in the Insurance Notes.</td>
        <td id="reglimit">Limit:</td>
        <td><input type="text" name="ca_ins_prop_limit" id="ca_ins_prop_limit" size="12" style="text-align:right"
        	value="<?php echo $ca_ins_prop_limit;?>" onchange="ChangedVal('ca_ins_prop_limit')" />
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Deductible for typical perils:</td>
        <td><input type="text" name="ca_ins_prop_ded" id="ca_ins_prop_ded" size="12" style="text-align:right"
        	value="<?php echo $ca_ins_prop_ded;?>" onchange="ChangedVal('ca_ins_prop_ded')" />
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>
        	Does the deductible apply to all buildings (Blanket) or to each individual building?
        </td>
        <td style="vertical-align: middle">
             <input type="radio" name="ca_ins_prop_blanket" id="ca_ins_prop_blanket" value="Y" onclick="Changed()" <?php 
			 	if ($ca_ins_prop_blanket == "Y") echo "checked ";?>/>Blanket  
             <input type="radio" name="ca_ins_prop_blanket" id="ca_ins_prop_blanket" value="N" onclick="Changed()" <?php 
			 	if ($ca_ins_prop_blanket == "N") echo "checked ";?>/>Individual  
             <input type="radio" name="ca_ins_prop_blanket" id="ca_ins_prop_blanket" value="A" onclick="Changed()" <?php 
			 	if ($ca_ins_prop_blanket == "A") echo "checked ";?>/>(n/a)  
        </td>
    </tr>
    
    <tr><th colspan="4">Commercial General Liability Insurance</th></tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Does the association have commercial general liability insurance?</td>
        <td><?php
		if ($ca_ins_reporting == "I") { ?>
             <input type="radio" name="ca_ins_liability" id="ca_ins_liability" value="Y" 
             	onclick="ChangedCoverage('liability')" <?php if ($ca_ins_liability == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_ins_liability" id="ca_ins_liability" value="N" 
             	onclick="ChangedCoverage('liability')" <?php if ($ca_ins_liability == "N") echo "checked ";?>/>No <?php
		} else { ?> 
             <input type="hidden" name="ca_ins_liability" id="ca_ins_liability" value="A" /> <?php
		} ?>
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Limit per occurrence:</td>
        <td><input type="text" name="ca_ins_liability_limit" id="ca_ins_liability_limit" size="12" 
        	style="text-align:right" value="<?php echo $ca_ins_liability_limit;?>" 
            onchange="ChangedVal('ca_ins_liability_limit')" /></td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Deductible:</td>
        <td><input type="text" name="ca_ins_liability_ded" id="ca_ins_liability_ded" size="12" 
        	style="text-align:right" value="<?php echo $ca_ins_liability_ded;?>" 
            onchange="ChangedVal('ca_ins_liability_ded')" /></td>
    </tr>

    <tr><th colspan="4">Directors&nbsp;&amp;&nbsp;Officers Liability Insurance</th></tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Does the association have Directors & Officers liability insurance?</td>
        <td><?php
		if ($ca_ins_reporting == "I") { ?>
             <input type="radio" name="ca_ins_directors" id="ca_ins_directors" value="Y" 
             	onclick="ChangedCoverage('directors')" <?php if ($ca_ins_directors == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_ins_directors" id="ca_ins_directors" value="N" 
             	onclick="ChangedCoverage('directors')" <?php if ($ca_ins_directors == "N") echo "checked ";?>/>No<?php
		} else { ?>
             <input type="hidden" name="ca_ins_directors" id="ca_ins_directors" value="A" /><?php
		} ?>
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Limit:</td>
        <td><input type="text" name="ca_ins_directors_limit" id="ca_ins_directors_limit" size="12" 
        	style="text-align:right" value="<?php echo $ca_ins_directors_limit;?>" 
            onchange="ChangedVal('ca_ins_directors_limit')" /></td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Deductible:</td>
        <td><input type="text" name="ca_ins_directors_ded" id="ca_ins_directors_ded" size="12" 
        	style="text-align:right" value="<?php echo $ca_ins_directors_ded;?>" 
            onchange="ChangedVal('ca_ins_directors_ded')" /></td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Is the management company named as an Additional Insured on this policy?</td>
        <td>
             <input type="radio" name="ca_ins_directors_cam_named" id="ca_ins_directors_cam_named" value="Y" onclick="Changed()" <?php if ($ca_ins_directors_cam_named == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_ins_directors_cam_named" id="ca_ins_directors_cam_named" value="N" onclick="Changed()" <?php if ($ca_ins_directors_cam_named == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_ins_directors_cam_named" id="ca_ins_directors_cam_named" value="A" onclick="Changed()" <?php if ($ca_ins_directors_cam_named == "A") echo "checked ";?>/>(n/a)
        </td>
    </tr>

    <tr><th colspan="4">Commercial Excess/Umbrella Liability Insurance</th></tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Does the association have commercial excess/umbrella liability insurance?</td>
        <td><?php
		if ($ca_ins_reporting == "I") { ?>
             <input type="radio" name="ca_ins_umbrella" id="ca_ins_umbrella" value="Y" 
             	onclick="ChangedCoverage('umbrella')" <?php if ($ca_ins_umbrella == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_ins_umbrella" id="ca_ins_umbrella" value="N" 
             	onclick="ChangedCoverage('umbrella')" <?php if ($ca_ins_umbrella == "N") echo "checked ";?>/>No<?php
		} else { ?>
             <input type="hidden" name="ca_ins_umbrella" id="ca_ins_umbrella" value="A" /><?php
		} ?>
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Limit:</td>
        <td><input type="text" name="ca_ins_umbrella_limit" id="ca_ins_umbrella_limit" size="12" 
        	style="text-align:right" value="<?php echo $ca_ins_umbrella_limit;?>" 
            onchange="ChangedVal('ca_ins_umbrella_limit')" /></td>
    </tr>
    <tr>
        <td colspan="2" style="height: 26px"></td>
        <td style="height: 26px">Self-Insured Retention (SIR) / Deductible:</td>
        <td style="height: 26px"><input type="text" name="ca_ins_umbrella_ded" id="ca_ins_umbrella_ded" size="12" 
        	style="text-align:right" value="<?php echo $ca_ins_umbrella_ded;?>" 
            onchange="ChangedVal('ca_ins_umbrella_ded')" /></td>
    </tr>
    
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>
        	Does the umbrella/excess policy extend over D&amp;O coverage?</td>
        <td>
             <input type="radio" name="ca_ins_umbrella_extend" id="ca_ins_umbrella_extend" 
             	value="Y" onclick="Changed()" <?php 
             	if ($ca_ins_umbrella_extend == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_ins_umbrella_extend" id="ca_ins_umbrella_extend" 
             	value="N" onclick="Changed()" <?php 
             	if ($ca_ins_umbrella_extend == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_ins_umbrella_extend" id="ca_ins_umbrella_extend" 
             	value="A" onclick="Changed()" <?php 
             	if ($ca_ins_umbrella_extend == "A") echo "checked ";?>/>(n/a)
        </td>
    </tr>

    <tr><th colspan="4">Fidelity/Crime/Employee Dishonesty ("Fidelity") Insurance</th></tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">
        	Does the association maintain its Fidelity insurance for all officers, directors, volunteers and employees of the association handling or responsible for funds administered by the association?
        </td>
        <td>
		<?php if ($ca_ins_reporting == "I") { ?>
             <input type="radio" name="ca_ins_fidelity" id="ca_ins_fidelity" value="Y" 
             	onclick="ChangedCoverage('fidelity')" <?php if ($ca_ins_fidelity == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_ins_fidelity" id="ca_ins_fidelity" value="N" 
             	onclick="ChangedCoverage('fidelity')" <?php if ($ca_ins_fidelity == "N") echo "checked ";?>/>No<?php
		} else { ?>
             <input type="hidden" name="ca_ins_fidelity" id="ca_ins_fidelity" value="A" /><?php
		} ?>
        </td>
    </tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
        <td>
        	Carrier:
        </td>
        <td>
        	<input type="text" name="ca_ins_fidelity_carrier" id="ca_ins_fidelity_carrier" size="24" 
            	value="<?php echo $ca_ins_fidelity_carrier;?>" onchange="Changed()" />
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Annual Premium:</td>
        <td><input type="text" name="ca_ins_fidelity_premium" id="ca_ins_fidelity_premium" size="12" 
        	style="text-align:right" value="<?php echo $ca_ins_fidelity_premium;?>" 
            onchange="ChangedVal('ca_ins_fidelity_premium')" />
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Limit:</td>
        <td style="vertical-align:middle"><input type="text" name="ca_ins_fidelity_limit" id="ca_ins_fidelity_limit" 
        	size="12" style="text-align:right" value="<?php echo $ca_ins_fidelity_limit;?>" 
            onchange="ChangedVal('ca_ins_fidelity_limit')" />&nbsp;&nbsp;
            <input type="checkbox" name="fullALS" id="fullALS" onclick="FullALS()"<?php
				if ($fullALS == "Y" || $ca_ins_fidelity_limit == "Full ALS") echo ' checked';?> /><span style="font-size: smaller">&nbsp;Full ALS</span>
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Deductible:</td>
        <td><input type="text" name="ca_ins_fidelity_ded" id="ca_ins_fidelity_ded" size="12" 
        	style="text-align:right" value="<?php echo $ca_ins_fidelity_ded;?>" 
            onchange="ChangedVal('ca_ins_fidelity_ded')" /></td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">
        	Is the limit of Fidelity Insurance set by state law?
        </td>
        <td>
             <input type="radio" name="ca_ins_fidelity_state_law" id="ca_ins_fidelity_state_law"
              value="Y" onclick="ChangedFidelityLaw()" <?php 
			  if ($ca_ins_fidelity_state_law == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_ins_fidelity_state_law" id="ca_ins_fidelity_state_law"
              value="N" onclick="ChangedFidelityLaw()" <?php
			  if ($ca_ins_fidelity_state_law == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_ins_fidelity_state_law" id="ca_ins_fidelity_state_law"
              value="A" onclick="ChangedFidelityLaw()" <?php
			  if ($ca_ins_fidelity_state_law == "A") echo "checked ";?>/>(n/a)  
        </td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>If Yes, does the Fidelity Insurance limit meet state requirements?</td>
        <td>
            <input type="radio" name="ca_ins_fidelity_state_law_met" id="ca_ins_fidelity_state_law_met"
                value="Y" onclick="Changed()" <?php if ($ca_ins_fidelity_state_law_met == "Y") echo "checked ";?>/>Yes  
            <input type="radio" name="ca_ins_fidelity_state_law_met" id="ca_ins_fidelity_state_law_met"
                  value="N" onclick="Changed()" <?php if ($ca_ins_fidelity_state_law_met == "N") echo "checked ";?>/>No  
            <input type="radio" name="ca_ins_fidelity_state_law_met" id="ca_ins_fidelity_state_law_met"
                  value="A" onclick="Changed()" <?php if ($ca_ins_fidelity_state_law_met == "A") echo "checked ";?>/>(n/a)  
        </td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">
Does the association's Fidelity/Crime Insurance policy specifically name the management company as an agent, designated agent or covered employee?
		</td>
        <td>
             <input type="radio" name="ca_ins_fidelity_cam_named" id="ca_ins_fidelity_cam_named" value="Y" onclick="Changed()" <?php if ($ca_ins_fidelity_cam_named == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_ins_fidelity_cam_named" id="ca_ins_fidelity_cam_named" value="N" onclick="Changed()" <?php if ($ca_ins_fidelity_cam_named == "N") echo "checked ";?>/>No  
             <input type="radio" name="ca_ins_fidelity_cam_named" id="ca_ins_fidelity_cam_named" value="A" onclick="Changed()" <?php if ($ca_ins_fidelity_cam_named == "A") echo "checked ";?>/>(n/a)
        </td>
    </tr>
    
    <tr>
    	<th colspan="4">Flood Insurance</th>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td id="floodreqdmsg" colspan="3">&nbsp;</td>
    </tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">What flood coverage is in place?</td>
        <td><?php
		if ($ca_ins_reporting == "I") { ?>
			<select name="ca_ins_flood_coverage" id="ca_ins_flood_coverage"
				onchange="ChangedFloodCoverage()">
			<option value=''<?php 
				if(!$ca_ins_flood_coverage > '') echo ' selected';?>>(Select)</option><?php
			$sql = "SELECT lu_value, lu_text FROM lu_flood_coverage WHERE "
					. "NOT lu_value = 'A' AND "
					. "NOT lu_value = 'C' AND "
					. "NOT lu_value = 'NA' "
					. "ORDER BY list_order";
			OptionsFromQuery($sql, 0, 1, $ca_ins_flood_coverage); ?>
			</select><?php
		} else { ?>
             <input type="hidden" name="ca_ins_flood_coverage" id="ca_ins_flood_coverage" 
             	value="<?php echo $ca_ins_reporting;?>" /><?php
		} ?>
			<input type="hidden" name="ca_ins_flood_policy" id="ca_ins_flood_policy" 
				value="<?php echo $ca_ins_flood_policy;?>" />
            <input type="hidden" name="ca_ins_flood_100_pct" id="ca_ins_flood_100_pct" 
            	value="<?php echo $ca_ins_flood_100_pct;?>" />
            <input type="hidden" name="ca_ins_flood_80_pct" id="ca_ins_flood_80_pct" 
            	value="<?php echo $ca_ins_flood_80_pct;?>" />
			<input type="hidden" name="ca_ins_flood_NFIP_max" id="ca_ins_flood_NFIP_max" 
				value="<?php echo $ca_ins_flood_NFIP_max;?>" />
        </td>
    </tr>
    <tr id="floodAmt">
        <td>&nbsp;</td>
        <td colspan="2">What specific amount/percentage is in place?</td>
        <td>
        	<input type="text" name="ca_ins_flood_amount" id="ca_ins_flood_amount"
        		value="<?php echo $ca_ins_flood_amount;?>" onchange="Changed()" />
        </td>
    </tr>   
    
    <tr><th colspan="4">Earthquake Insurance</th></tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Does the association have Earthquake insurance?</td>
        <td><?php
		if ($ca_ins_reporting == "I") { ?>
             <input type="radio" name="ca_ins_earthquake" id="ca_ins_earthquake" value="Y" 
             	onclick="ChangedEarthquake()" <?php if ($ca_ins_earthquake == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_ins_earthquake" id="ca_ins_earthquake" value="N" 
             	onclick="ChangedEarthquake()" <?php if ($ca_ins_earthquake == "N") echo "checked ";?>/>No<?php
		} else { ?>
             <input type="hidden" name="ca_ins_earthquake" id="ca_ins_earthquake" value="A" /><?php
		} ?>
        </td>
    </tr>

    <tr id="eqinfo1">
    	<td colspan="2">&nbsp;</td>
    	<td>
        	Earthquake insurance percent deductible:
        </td>
        <td>
        	<input type="text" name="ca_ins_earthquake_ded" id="ca_ins_earthquake_ded" size="3"
        		value="<?php if ($ca_ins_earthquake_ded > '' && is_numeric($ca_ins_earthquake_ded))
        						echo number_format($ca_ins_earthquake_ded, 2);
        					else echo '';?>"
        		style="text-align:right" onchange="ChangedEarthquakeDed()" />
        	<span style="vertical-align:top; font-size:larger">%</span>
        </td>
    </tr>
	<tr id="eqinfo2">
		<td colspan="2">&nbsp;</td>
		<td style="vertical-align:top">How does the Earthquake insurance percentage deductible apply?</td>
		<td>
			<input type="radio" name="ca_ins_earthquake_type" id="ca_ins_earthquake_type" 
				value="L" onclick="Changed()" <?php
				if ($ca_ins_earthquake_type == "L") echo 'checked ';?>/>Percent of the loss.&nbsp;
			<input type="radio" name="ca_ins_earthquake_type" id="ca_ins_earthquake_type" 
				style="display:none" value="A" <?php
				if ($ca_ins_earthquake_type == "A") echo 'checked ';?>/><br>
			<input type="radio" name="ca_ins_earthquake_type" id="ca_ins_earthquake_type" 
				value="R" onclick="Changed()" <?php
				if ($ca_ins_earthquake_type == "R") echo 'checked ';?>/>Percent of the rateable limit of all<br><span style="margin-left:22px">the association's real property.</span><br>

		</td>
	</tr>
    
    <tr><th colspan="4" style="padding-top:0px">Windstorm Insurance</th></tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Does the association have Windstorm/Hurricane insurance?</td>
        <td><?php
		if ($ca_ins_reporting == "I") { ?>
             <input type="radio" name="ca_ins_windstorm" id="ca_ins_windstorm" value="Y" 
             	onclick="ChangedWindstorm()" <?php if ($ca_ins_windstorm == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_ins_windstorm" id="ca_ins_windstorm" value="N" 
             	onclick="ChangedWindstorm()" <?php if ($ca_ins_windstorm == "N") echo "checked ";?>/>No
			<input type="radio" name="ca_ins_windstorm" id="ca_ins_windstorm" value="P" 
				onclick="ChangedWindstorm()" <?php if ($ca_ins_windstorm == "P") echo "checked ";?>/>Included in Property Policy
		<?php
		} else { ?>
             <input type="hidden" name="ca_ins_windstorm" id="ca_ins_windstorm" value="A" /><?php
		} ?>
        </td>
    </tr>
    <tr id="wsinfo">
    	<td colspan="2">&nbsp;</td>
        <td>
        	Deductible, either as percentage of loss (%) or as specific dollar amount ($):         
        </td>
        <td>
        	<input type="text" name="ca_ins_windstorm_ded" id="ca_ins_windstorm_ded" size="15"
        		value="<?php echo $ca_ins_windstorm_ded;?>"
        		style="text-align:right" onchange="ChangedWindstormDed()" />
        </td>
    </tr>

    <tr><th colspan="4">Workers' Comp</th></tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Does the association have Workers Compensation &amp; Employer's Liability insurance?</td>
        <td><?php
		if ($ca_ins_reporting == "I") { ?>
             <input type="radio" name="ca_ins_workers_comp" id="ca_ins_workers_comp" value="Y" onclick="ChangedWorkersComp()" <?php
             	if ($ca_ins_workers_comp == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_ins_workers_comp" id="ca_ins_workers_comp" value="N" onclick="ChangedWorkersComp()" <?php
             	if ($ca_ins_workers_comp == "N") echo "checked ";?>/>No<?php
		} else { ?>
             <input type="hidden" name="ca_ins_workers_comp" id="ca_ins_workers_comp" value="A" /><?php
		} ?>
        </td>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Annual Premium:</td>
        <td><input type="text" name="ca_ins_workers_comp_premium" id="ca_ins_workers_comp_premium" 
        	size="12" style="text-align:right" 
        	value="<?php echo $ca_ins_workers_comp_premium;?>" 
            onchange="ChangedVal('ca_ins_workers_comp_premium')" />
        </td>
    </tr>
     	   
    <tr><th colspan="4">Other Insurance Types</th></tr>
    <tr>
        <td>&nbsp;</td>
        <td colspan="2">Does the association have Mechanical Breakdown (Boiler &amp; Machinery) insurance?</td>
        <td><?php
		if ($ca_ins_reporting == "I") { ?>
             <input type="radio" name="ca_ins_mechanical" id="ca_ins_mechanical" value="Y" 
	             onclick="Changed()" <?php if ($ca_ins_mechanical == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="ca_ins_mechanical" id="ca_ins_mechanical" value="N" 
	             onclick="Changed()" <?php if ($ca_ins_mechanical == "N") echo "checked ";?>/>No<?php
		} else { ?>
             <input type="hidden" name="ca_ins_mechanical" id="ca_ins_mechanical" value="A" /><?php
		} ?>
        </td>
    </tr>
    
    <tr>
        <td>&nbsp;</td>
        <td colspan="3" style="padding-top:10px">
        	List other coverages, e.g. Hired/Non-Owned, Ordinance/Law, etc., carried by the association:
        </td>
    </tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
        <td colspan="2">
			<input type="text" name="ca_ins_other" id="ca_ins_other" size="90" onchange="ChangedOther()"
            	value="<?php echo $ca_ins_other;?>" />
        </td>
    </tr>
    <tr>
      	<th colspan="4">
            Insurance Notes&nbsp;&nbsp;-&nbsp;&nbsp;
            <i>This information is printed on the reports!</i>
      	</th>
    </tr>
    <tr>
    	<td>&nbsp;</td>
        <td colspan="3" style="vertical-align: top">
			<textarea name="ca_ins_notes" id="ca_ins_notes" rows="4" cols="80" 
				onchange="Changed()"><?php echo $ca_ins_notes;?></textarea>
        </td>
    </tr>
</tbody>    
</table>

<p style="margin-top:10px; margin-bottom:10px"><?php
	if (GoodDate($ca_last_update)) { ?>
		<span class="adiblue"><b><i>The information on this page was last updated&nbsp;<?php 
			echo date('Y-m-d H:i', strtotime($ca_last_update)); ?>.</i></b></span><?php
	} else { ?>
		<span style="color:red; font-weight:bold">The information on this page has not been reviewed!</span><?php
	} ?>
</p>
	
<p id="verified" style="margin-top:12px; font-weight:bold; font-size:105%; text-align:center">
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
	// Hide all sections. Listed top down.
	document.getElementById("generalinfo").style.display = "none";
	document.getElementById("certificate").style.display = "none";
	document.getElementById("agency").style.display = "none";
	document.getElementById('agentmsg').style.display = "none";
	document.getElementById('agentbuttons').style.display = "none";
	document.getElementById("agent_editor").style.display = "none";
	document.getElementById("agencyinfo").style.display = "none";
	document.getElementById("coverages").style.display = "none";
	
	var allowEdits = "<?php echo $canEdit;?>";
	var rptType = document.getElementById("ca_ins_reporting").value;
	ctlChanged = false;		// this is defined in adiInclude.js
	var cngs = '';
	dfltTxt = '';
	var ut = "<?php echo $ut;?>";
	var ca_type = "<?php echo $ca_type;?>";
	ChangedFloodReqd(false);

/*		
	$ary["I"] = "Print info entered here.";
	$ary["A"] = "Print '(Contact agency.)'";
	$ary["C"] = "Print '(See certificate.)'";
*/
	if (!(rptType > "")) {
		// if no reporting type has been selected, disable all controls but that one.
		if (ut == "Insurance Agent") {
			var txt = "Management has not selected an Insurance Reporting Type for this association, so  \n"
					+ "you cannot continue. Please contact them and ask them to do so.\n";
			alert(txt);
			SubmitIt('cancel');
			
		} else {
			document.getElementById('generalinfo').style.display = "block";
			if (allowEdits == "N") {
				var txt = "No Insurance Reporting Type has been selected so the Insurance data is not accurate.  \n"
						+ "Have your supervisor complete the data for this association, then you can view it. \n";
				alert(txt);
				SubmitIt('cancel');
			} else {
				alert("You must select an Insurance Reporting Type before you can continue.");
				document.getElementById("ca_ins_reporting").focus();
			}
		}

	} else {
		// The reporting type has been selected
		if (!(ut == "Insurance Agent")) {
			document.getElementById('generalinfo').style.display = "block";
		}

		if (rptType == "I") {
			if (!(ut == "Insurance Agent")) {
				document.getElementById('agent_editor').style.display = "block";
				if (ut == "System Admin" || ut == "Client Admin") {
					document.getElementById('agentmsg').style.display = "table-row";
					document.getElementById('agentbuttons').style.display = "table-row";
				}
			}

			document.getElementById("notI").style.display = "none";
			document.getElementById("agencyinfo").style.display = "block";
			document.getElementById("coverages").style.display = "block";
			
			if (RadioGet(document.adiCA7["ca_ins_prop"]) == "Y") {
				<?php 
					if (GoodDate($ca_ins_prop_expires)) {
						if (strtotime($ca_ins_prop_expires) > time()) $propexpired = "none";
						else $propexpired = "";
					} else {
						$propexpired = "none";
					}
				?>
				document.getElementById('prop_expired').style.display = "<?php echo $propexpired;?>";

				DisableOne(document.adiCA7["ca_ins_prop_common_units"],"A");
				DisableOne(document.adiCA7["ca_ins_prop_pooled"],"A");
				DisableOne(document.adiCA7["ca_ins_prop_coinsurance"],"A");
				DisableOne(document.adiCA7["ca_ins_prop_primary"],"A");
				if (ca_type == "O") {
					DisableOne(document.adiCA7["ca_ins_prop_lost_rent"],"A");
				} else {
					DisableAll(document.adiCA7["ca_ins_prop_lost_rent"],"A");
				}
				DisableOne(document.adiCA7["ca_ins_prop_first_named"],"A");
				
				
				var repl = document.getElementById('ca_ins_prop_replacement').value;
				document.getElementById('ca_ins_prop_replacement').options[0].text = "(Select)";
				document.getElementById('ca_ins_prop_replacement').options[0].value = "S";
				
				document.getElementById('extlimit').style.display = "none";
				if (repl == "A") {
					document.getElementById('ca_ins_prop_replacement').value = "S";
					ctlChanged = true;
					dfltTxt += " - Set property insurance replacement limit to '(Select)'. Please pick an option.\n";
				} else if (repl == "G") {
					document.getElementById('ca_ins_prop_limit').value = "(No Limit)";
					document.getElementById('ca_ins_prop_limit').disabled = true;
				} else if (repl == "E") {
					document.getElementById('reglimit').style.display = "none";
					document.getElementById('extlimit').style.display = "table-cell";
				}
	
				DisableOne(document.adiCA7["ca_ins_prop_agreed_amt"],"A");
				DisableOne(document.adiCA7["ca_ins_prop_blanket"],"A");
				
				var val = RadioGet(document.adiCA7["ca_ins_prop_common_units"]);
				if (val == "A" || val == "N") {
					if (!(document.getElementById("ca_ins_prop_walls_in").value == "(n/a)")) {
					// Option 0 is set to "(n/a)" when form is reloaded.
						document.getElementById("ca_ins_prop_walls_in").value = "(n/a)";
						ctlChanged = true;
						dfltTxt += " - Set walls-in to '(n/a)'.\n";
					}
					document.getElementById("ca_ins_prop_walls_in").disabled = true;
					
				} else {
					val = document.getElementById("ca_ins_prop_walls_in").value;
					document.getElementById("ca_ins_prop_walls_in").options[0].value = "(Select)";
					document.getElementById("ca_ins_prop_walls_in").options[0].text = "(Select)";
					
					if (val == "(n/a)") {
						document.getElementById("ca_ins_prop_walls_in").value == "(Select)";
						ctlChanged = true;
						dfltTxt += " - Set walls-in to '(Select)'.  Please select a value.\n";
					}
				}
				
			} else {
				// Type = "I", prop not "Y"
				document.getElementById('prop_expired').style.display = "none";

				DisableAll(document.adiCA7["ca_ins_prop_common_units"],"A");
				if (!(document.getElementById("ca_ins_prop_walls_in").value == "(n/a)")) {
					document.getElementById("ca_ins_prop_walls_in").value = "(n/a)";
					ctlChanged = true;
					dfltTxt += " - Set walls-in to '(n/a)'.\n";
				}
				document.getElementById("ca_ins_prop_walls_in").disabled = true;
				
				DisableAll(document.adiCA7["ca_ins_prop_pooled"],"A");
				DisableAll(document.adiCA7["ca_ins_prop_coinsurance"],"A");
				DisableAll(document.adiCA7["ca_ins_prop_primary"],"A");
				DisableAll(document.adiCA7["ca_ins_prop_lost_rent"],"A");
				DisableAll(document.adiCA7["ca_ins_prop_first_named"],"A");
				
				if (!(document.getElementById("ca_ins_prop_replacement").value == "A")) { 
					document.getElementById("ca_ins_prop_replacement").value = "A";
					ctlChanged = true;
					dfltTxt += " - Set replacement coverage to '(n/a)'.\n";
				}
				document.getElementById("ca_ins_prop_replacement").disabled = true;
				document.getElementById('extlimit').style.display = "none";
				document.getElementById('ca_ins_prop_limit').value = "(n/a)";
				
				DisableAll(document.adiCA7["ca_ins_prop_agreed_amt"],"A");
				DisableAll(document.adiCA7["ca_ins_prop_blanket"],"A");
				
				document.getElementById('ca_ins_prop_expires').disabled = true;
				document.getElementById('ca_ins_prop_carrier').disabled = true;
				document.getElementById('ca_ins_prop_premium').disabled = true;
				document.getElementById('ca_ins_prop_fincge').disabled = true;
				document.getElementById('ca_ins_prop_limit').disabled = true;
				document.getElementById('ca_ins_prop_ded').disabled = true;

				if (RadioGet(document.adiCA7['ca_ins_windstorm']) == "P") {
					dfltTxt += " - Changed setting for Windstorm from 'P' to 'Y'.\n";
					RadioSet(document.adiCA7['ca_ins_windstorm'], "Y");
				}
			}

			if (!(RadioGet(document.adiCA7["ca_ins_liability"]) == "Y")) {
				document.getElementById('ca_ins_liability_limit').disabled = true;
				document.getElementById('ca_ins_liability_ded').disabled = true;
			}

			if (!(RadioGet(document.adiCA7["ca_ins_directors"]) == "Y")) {
				document.getElementById('ca_ins_directors_limit').disabled = true;
				document.getElementById('ca_ins_directors_ded').disabled = true;
				DisableAll(document.adiCA7["ca_ins_directors_cam_named"], "A");
// ??			document.getElementById('fullALS').disabled = true;
			} else {
				DisableOne(document.adiCA7["ca_ins_directors_cam_named"], "A");
			}
			
			if (!(RadioGet(document.adiCA7["ca_ins_umbrella"]) == "Y")) {
				document.getElementById('ca_ins_umbrella_limit').disabled = true;
				document.getElementById('ca_ins_umbrella_ded').disabled = true;
				DisableAll(document.adiCA7['ca_ins_umbrella_extend'], "A");
			} else {
				DisableOne(document.adiCA7['ca_ins_umbrella_extend'], "A");
			}

			if (!(RadioGet(document.adiCA7["ca_ins_fidelity"]) == "Y")) {
				document.getElementById('ca_ins_fidelity_limit').disabled = true;
				document.getElementById('ca_ins_fidelity_ded').disabled = true;
				document.getElementById('ca_ins_fidelity_carrier').disabled = true;
				document.getElementById('ca_ins_fidelity_premium').disabled = true;
				DisableAll(document.adiCA7["ca_ins_fidelity_cam_named"], "A");
				DisableAll(document.adiCA7["ca_ins_fidelity_state_law"], "A");
				DisableAll(document.adiCA7["ca_ins_fidelity_state_law_met"], "A");
				if (document.getElementById('fullALS').checked) {
					document.getElementById('fullALS').checked = false;
					ctlChanged = true;
					dfltTxt += " - Unchecked Full ALS.\n";
				}
				document.getElementById('fullALS').disabled = true;
				
			} else {
				DisableOne(document.adiCA7["ca_ins_fidelity_cam_named"], "A");
				DisableOne(document.adiCA7["ca_ins_fidelity_state_law"], "A");
				
				var fidlaw = RadioGet(document.adiCA7["ca_ins_fidelity_state_law"]);
				if (fidlaw == "N") {
					DisableAll(document.adiCA7["ca_ins_fidelity_state_law_met"], "A");
				} else {
					DisableOne(document.adiCA7["ca_ins_fidelity_state_law_met"], "A");
				}
				if (document.getElementById('ca_ins_fidelity_limit').value == "Full ALS") {
					if (!(document.getElementById('fullALS').checked)) {
						document.getElementById('fullALS').checked = true;
						ctlChanged = true;
						dfltTxt += " - Checked Full ALS.\n";
					}
					document.getElementById('ca_ins_fidelity_limit').disabled = true;
				}
			}
			
			if (!(document.getElementById('ca_ins_flood_coverage').value == "OTHER")) {
				document.getElementById('floodAmt').style.display = "none";
			}
			
			if (!(RadioGet(document.adiCA7["ca_ins_earthquake"]) == "Y")) {
				document.getElementById('eqinfo1').style.display = "none";
				document.getElementById('eqinfo2').style.display = "none";
			} else {
				if (!(RadioGet(document.adiCA7['ca_ins_earthquake_type']) > '')) {
					dfltTxt += " - Set earthquake insurance deductible type to percent of rateable limit.\n";
					RadioSet(document.adiCA7['ca_ins_earthquake_type'], "R");
					ctlChanged = true;
				}
			}
			
			var val = RadioGet(document.adiCA7["ca_ins_windstorm"]);
			if (val == "Y" || val == "P") {
				document.getElementById('wsinfo').style.display = "";
				if (val == "P") {
					document.getElementById('ca_ins_windstorm_ded').disabled = true;
				}
			} else {
				document.getElementById('wsinfo').style.display = "none";
			}
			
			var val = document.getElementById("ca_ins_other").value;
			if (!(val > '')) {
				document.getElementById("ca_ins_other").value = "(None)";
				ctlChanged = true;	
				dfltTxt += " - Set other insurance to '(None)'.\n";
			}
			
		} else {
			// Reporting type not = "I"
			document.getElementById('eqinfo1').style.display = "none";
			document.getElementById('eqinfo2').style.display = "none";
			document.getElementById('wsinfo').style.display = "none";
			
			if (rptType == "C") {
				document.getElementById("notI").style.display = "block";
				document.getElementById("certificate").style.display = "table-row";
				
			} else {
				document.getElementById("notI").style.display = "block";
				document.getElementById("agency").style.display = "table-row";
				document.getElementById("agencyinfo").style.display = "block";
			}
		}
	}
	
	if (allowEdits == 'Y') {
		
		HighlightBlankControls(document.adiCA7);
		NotRequired();
		
		// Set buttons
		var app = "<?php if ($Approving) echo 'Y'; else echo 'N';?>";
		if (app == "Y") {
			document.getElementById('cmdNext').style.display = 'none';
			document.getElementById('cmdPrev').style.display = 'none';
		}			
		document.getElementById('cmdSave').disabled = true;
		document.getElementById('cmdCancel').disabled = true;
		
		if (ctlChanged || document.getElementById('saved').value == "N") {
			Changed();
		}
		
		var firstpass = "<?php if (isset($_POST['action'])) echo 'N'; else echo 'Y';?>";
		if (firstpass == "Y") {
			var phptest = "<?php if ($infochanged > '') echo 'Y'; else echo 'N';?>";
			
			if (dfltTxt > '' || phptest == "Y") {
				dfltTxt = "We set the following defaults when loading this page:\n"
					+ "<?php echo $infochanged;?>" 
					+ dfltTxt + "\nPlease verify those items and save the changes before leaving.";
				alert (dfltTxt);
				
			} else if (ctlChanged || phptest == "Y") {
				alert ("We have set some defaults when loading this page.  Please review the page\n"
					+ "and save the changes before leaving.");
			}
		}
	
	} else {
		// Make all controls except buttons readOnly.
		ReadOnlyAllControls(document.adiCA7);
		// Hide Save & Cancel
		document.getElementById('cmdSave').style.display = "none";
		document.getElementById('cmdCancel').style.display = "none";
		// Hide verification line
		document.getElementById('verified').style.display = "none";
	}
	
	var oldReporting = document.getElementById("ca_ins_reporting").value;
				
	var val = "<?php echo $val;?>";
	var agnt = <?php echo $ca_ins_agent_user_id;?>;
	
	if (val > '') {
		if (ut == "Insurance Agent" || agnt < 1) {
			// This forces the fields to be completed before saving.
			alert(val);
		} else {
			val = val + "\n\n" +
				  "Click OK to save your changes even though there is missing info.\n" +
				  "Click Cancel to not save and return to complete the information.";
			if (confirm(val)) {
				SubmitIt('update');
			}
		}
		// reset action to prevent multiple writes.	
		$action = '';
	}
	
	// Co-ops
	if (!(ca_type == "O")) document.getElementById('rowLossOfRents').style.display = "none";
		
	var actn = document.getElementById("action").value;
	if (actn == "newagent") {
		Changed();
		if (confirm("Send agent an email advising of the assignment? (OK = Yes, Cancel = No)")) {
			SubmitIt("emailagent");
		}
	}

	if (actn == "saved") alert("Your changes have been saved.");
	document.getElementById("action").value = '';
	
</script>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
