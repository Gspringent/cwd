<?php
include_once("adiInclude.php");
SessionSet(false, "adiProductInfo");

/*
	Shows details for a product (report), allows editing of the info, and set up of a new
	product if link from adiProductList tells it to.
	
	2024-09-19 - Corrected SQL ORDER BY due to SQL upgrade.
	2024-08-11 - Removed all references to ADI.
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("ProductInfo: Restricted access.");

// Set variables.

$prod = $_SESSION['sn_product'];

$cam 		= $_SESSION['sn_product_cam'];
$camname	= $_SESSION['sn_client_name'];
$camalias	= $_SESSION['sn_client_alias'];
$ut 		= $_SESSION['sn_user_type'];
$upt		= $_SESSION['sn_can_edit'];
$err 		= '';
$val		= '';
$alreadythere = "";
$lnk = '';
$aryRelationships = array();

// Navigation
PagePut("adiProductInfo.php");

if (isset($_POST['action']))	$action = $_POST['action'];
else 							$action = '';

if (isset($_POST['saved']))		$saved = $_POST['saved'];
else 							$saved = 'Y';

// NOTE! Public Users should never be on this page.
if ($ut == "Public User") {
	$err = "Restricted access.";
	$action = "main";
}

$conn = ConnectDB();

if ($err == '') {
	$sql = "SELECT cam_name, cam_alias, cam_convenience_fee, cam_upcharge_cash, "
			. "cam_upcharge_check, cam_upcharge_closing, cam_upcharge_moneyorder, "
			. "cam_inspections_enable, cam_inspections_days, "
			. "cam_ship_methods, cam_disclosure_summary, cam_disclosure_buyer_ack, "
			. "cam_valid_info_text, cam_print_who, cam_reg_service_text "
			. "FROM cam WHERE cam_id = " . $cam;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err .= "Could not retrieve client information.  Please try again later.<br>" 
			. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;" 
			. mysqli_error($conn) . '<br>' . $sql . '<br>';
		$cam_reg_service_text = '';
		
	} elseif (mysqli_num_rows($qry) == 0) {
		mysqli_free_result($qry);
		$err = "No CAM info returned. Advise Tech Support.";
		trigger_error("No CAM info returned for product:\n  SQL: " . $sql . "\n");
 		// To prevent undefined field errors.
		$_SESSION['sn_product'] = -1;
		$cam_reg_service_text = '';
		
	} else {
		// Get the data.
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		$camname = $cam_name; 
		$camalias = $cam_alias;
		mysqli_free_result($qry);
	}
}

// Initialize, Post or Fetch the data.
if (isset($_POST['prod_id'])) {
	$prod_id 			= $_POST['prod_id'];
	$prod_cam 			= $_POST['prod_cam'];
	$prod_type 			= NullPost('prod_type');
	$prod_display_name 	= NullPost('prod_display_name');
	$prod_display_order = NullPost('prod_display_order', 0);
	$prod_description 	= $_POST['prod_description'];
	$prod_ca_types		= NullPost('prod_ca_types', 'A');
	$prod_avail_to 		= NullPost('prod_avail_to');
	$prod_retail 		= NumPost('prod_retail', 0);
	$prod_our_share 	= NumPost('prod_our_share', 0);
	$prod_cam_share 	= NumPost('prod_cam_share', 0);
	$prod_ship_priority = NumPost('prod_ship_priority', 0);
	$prod_ship_express 	= NumPost('prod_ship_express', 0);
	$prod_ship_next_day = NumPost('prod_ship_next_day', 0);
	$prod_ship_2nd_day 	= NumPost('prod_ship_2nd_day', 0);
	$prod_reg_days		= NumPost('prod_reg_days', 10);
	$prod_reg_time		= NullPost('prod_reg_time', '0:00');
	$prod_reg_days_type	= NullPost('prod_reg_days_type');
	$prod_reg_text 		= NullPost('prod_reg_text');
	$prod_rush_days		= NumPost('prod_rush_days', 2);
	$prod_rush_time		= NullPost('prod_rush_time', '0:00');
	$prod_rush_days_type= NullPost('prod_rush_days_type');

	$prod_rush_offer	= NullPost('prod_rush_offer');
	$prod_rush_upcharge = NumPost('prod_rush_upcharge', 0);
	$prod_rush_text		= NullPost('prod_rush_text');
	$prod_hardcopy_offer = NullPost('prod_hardcopy_offer');
	$prod_printing_charge = NumPost('prod_printing_charge', 0);
	$prod_handling_charge = NumPost('prod_handling_charge', 0);
	$prod_update_offer 	= NullPost('prod_update_offer', "N");
	$prod_update_retail = NumPost('prod_update_retail', 0);
	$prod_update_us 	= NumPost('prod_update_us', 0);
	$prod_update_cam 	= NumPost('prod_update_cam', 0);
	$prod_update_days 	= NumPost('prod_update_days', 0);
	$prod_download_days = NumPost('prod_download_days', 0);
	$prod_download_base = NullPost('prod_download_base');
	
	$prod_form 			= NullPost('prod_form');
	$prod_layout 		= NullPost('prod_layout');
	$prod_adden_include = NullPost('prod_adden_include');
	$prod_adden_id 		= NullPost('prod_adden_id', -1);
	$prod_adden_sql		= NullPost('prod_adden_sql');
	$prod_pages 		= NumPost('prod_pages', 0);
	$prod_inspections_enable = NullPost('prod_inspections_enable');
	$prod_buyer_info 	= NullPost('prod_buyer_info');
	$prod_buyer_agent_allow = NullPost('prod_buyer_agent_allow');
	$prod_seller_info	= NullPost('prod_seller_info');
	$prod_closing_date 	= NullPost('prod_closing_date');
	$prod_escrow_number = NullPost('prod_escrow_number');
	$prod_closing_info	= NullPost('prod_closing_info');
	$prod_owner_balances= NullPost('prod_owner_balances');
	$prod_advance_pmts	= NullPost('prod_advance_pmts');
	$prod_blocked_allow = NullPost('prod_blocked_allow', "N");
	$prod_valid_info_text = NullPost('prod_valid_info_text');
	$prod_notes			= $_POST['prod_notes'];
	
	$txt = '';
	if (isset($_POST['eAtClosing'])) $txt .= "|At Closing";
	if (isset($_POST['eCash'])) $txt .= "|Cash";
	if (isset($_POST['eCheck'])) $txt .= "|Check";
	if (isset($_POST['eCreditCard'])) $txt .= "|Credit Card";
	if (isset($_POST['eMoneyOrder'])) $txt .= "|Money Order";
	if ($txt > '') $txt = substr($txt, 1);
	$prod_FPO_pmt_methods = $txt;
	
	$txt = '';
	if (isset($_POST['pAtClosing'])) $txt .= "|At Closing";
	if (isset($_POST['pCash'])) $txt .= "|Cash";
	if (isset($_POST['pCheck'])) $txt .= "|Check";
	if (isset($_POST['pCreditCard'])) $txt .= "|Credit Card";
	if (isset($_POST['pMoneyOrder'])) $txt .= "|Money Order";
	if ($txt > '') $txt = substr($txt, 1);
	$prod_SPO_pmt_methods = $txt;
	
	if (isset($_POST['dAtClosing']))	$prod_default_pmt_method = "At Closing";
	if (isset($_POST['dCash'])) 		$prod_default_pmt_method = "Cash";
	if (isset($_POST['dCheck'])) 		$prod_default_pmt_method = "Check";
	if (isset($_POST['dCreditCard'])) 	$prod_default_pmt_method = "Credit Card";
	if (isset($_POST['dMoneyOrder'])) 	$prod_default_pmt_method = "Money Order";
	
	$orig_prod_type = NullPost('orig_prod_type');
	
} elseif ($_SESSION['sn_product'] == -1) {
	// New record being created.
	$prod_id 				= "-1";
	$prod_cam 				= $cam;
	$prod_type 				= "";
	$prod_display_name 		= "";
	$prod_display_order 	= 0;
	$prod_description 		= "";
	$prod_ca_types			= '';
	$prod_avail_to 			= "Anyone";
	$prod_retail 			= 0;
	$prod_our_share 		= 0;
	$prod_cam_share 		= 0;
	
	$prod_ship_priority 	= 0;
	$prod_ship_express 		= 0;
	$prod_ship_next_day 	= 0;
	$prod_ship_2nd_day 		= 0;
	$prod_hardcopy_offer 	= "Y";
	$prod_printing_charge 	= 0;
	$prod_handling_charge 	= 0;
	$prod_reg_days			= 10;
	$prod_reg_time			= '0:00';
	$prod_reg_days_type		= '';
	$prod_reg_text 			= $cam_reg_service_text;
	$prod_rush_days			= 2;
	$prod_rush_time			= '0:00';
	$prod_rush_days_type	= 'B';

	$prod_update_offer 		= "Y";
	$prod_update_retail 	= 0;
	$prod_update_us 		= 0;
	$prod_update_cam 		= 0;
	$prod_update_days 		= 60;
	$prod_download_days 	= 30;
	$prod_download_base 	= "";
	$prod_rush_offer		= 'N';
	$prod_rush_upcharge 	= 0;
	$prod_rush_text			= 'Delivery within 2 working days.';
	
	$prod_form 				= "";
	$prod_layout 			= "";
	$prod_adden_include 	= "N";
	$prod_adden_id 			= "-1";
	$prod_adden_sql 		= "";
	$prod_pages = "0";
	$prod_inspections_enable = "N";
	$prod_buyer_info 		= "N";
	$prod_seller_info 		= "N";
	$prod_closing_date 		= "N";
	$prod_escrow_number		= "N";
	$prod_closing_info 		= "N";
	$prod_owner_balances 	= "N";
	$prod_advance_pmts 		= "N";
	$prod_blocked_allow 	= "N";
	$prod_valid_info_text 	= "";
	$prod_notes 			= '';
	
	$prod_FPO_pmt_methods = "Credit Card";
	$prod_SPO_pmt_methods = "Credit Card";
	$prod_default_pmt_method = "Credit Card";
	$orig_prod_type = "";
	$action = "prices";
	
} else {		// get from table.

	$sql= 'SELECT * FROM products '
		. 'WHERE prod_id = ' . $prod;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err .= "Could not retrieve product information.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;" 
		. mysqli_error($conn) . '<br>' . $sql . '<br>';
	} else {
		// Get the data.
		$row = mysqli_fetch_assoc($qry);
		
		// The prod_description and prod_adden_sql fields cannot be stripped of code, so
		//	so do ReadPrep on individual fields instead of on array.
		foreach($row as $i => $v) {
			if (is_numeric($v) || $i == "prod_description" || $i == "prod_adden_sql") {
				// don't prep
			} else {
				$row[$i] = ReadPrep($v);
			}
		}
		extract($row);
		mysqli_free_result($qry);
		$saved = 'Y';
		$orig_prod_type = $prod_type;
	}
}

// Check for associations with special pricing.
if ($err == '') {
	$sql = "SELECT Count(spcl_ca) AS spcl_prices "
		 . "FROM special_pricing "
		 . "WHERE spcl_prod = " . $prod_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err .= "Could not retrieve special pricing information.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;" 
		. mysqli_error($conn) . '<br>' . $sql . '<br>';
	} else {
		// Get the data.
		$row = mysqli_fetch_row($qry);
		$spcl_prices = $row[0];
		mysqli_free_result($qry);
	}
}

// Get info from CAM table.
// Build list of ca types
$aryCATypes = array();
if ($err == '') {
	$sql = 'SELECT DISTINCT lu_value, lu_text, list_order '
		.	'FROM ca1 INNER JOIN lu_ca_type ON ca_type = lu_value '
		.	'WHERE ca_cam = ' . $prod_cam 
		.	' AND ca_active = "Y" '
		.	'ORDER BY list_order';

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed to retrieve association types.";
		$txt = "Failed when retrieving association types:\n"
			.	"  Error: " . mysqli_error($conn) . "\n"
			.   "  SQL: " . $sql . "\n";
		trigger_error($txt);
	} else {
		if (mysqli_num_rows($qry) == 0) {
			$err = "No association types found. Contact Tech Support.";
			$txt = "No association types found for CAM " . $prod_cam
				. "\n  SQL: " . $sql . "\n";
			trigger_error($txt);
		} else {
			while ($row = mysqli_fetch_row($qry)) {
				$aryCATypes[] = array($row[0], $row[1]);
			}
		}
		mysqli_free_result($qry);
	}
}

// if no ca types are specified, load them all.
if ($err == '' && $prod_ca_types == '' && count($aryCATypes) > 0) {
	$prod_ca_types = "|";
	foreach ($aryCATypes as $i => $a) {
		$prod_ca_types .= $a[0] . "|";
	}
}	

// To initialize new field added 2013-07-30:
if ($err == '' && !$prod_valid_info_text > '') $prod_valid_info_text = $cam_valid_info_text;

// Load product arrays (only used by system admins)
if ($err == '') {
	$aryTypes = array();
	$sql = "SELECT prod_type, list_text, list_order FROM lu_product_type ORDER BY list_order";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err .= "Could not retrieve product list.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;" 
		. mysqli_error($conn) . '<br>' . $sql . '<br>';
	} else {
		while($row = mysqli_fetch_row($qry)) {
			$aryTypes[$row[0]] = $row[1];
		}
		mysqli_free_result($qry);
	}
}

if ($err == '') {
	// Load the user relationship array
	$sql = 'SELECT lu_value, list_order FROM lu_user_relationship '
		.	'WHERE prod_list = "Y" '
		.	'ORDER BY list_order';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		die('Failed retrieving user relationships list.  Contact Tech Support.');
	} else {
		while ($row = mysqli_fetch_row($qry)) {
			$aryRelationships[] = $row[0];
		}
	}
}
	
if ($err == '' && $action == "type") {
	// See if new type is already there for this client.
	$sql = 'SELECT COUNT(prod_id) AS alreadythere FROM products '
		 . 'WHERE prod_type = "' . $prod_type . '" AND prod_cam =' . $cam;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err .= "Could not get count of existing like products.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;" 
		. mysqli_error($conn) . '<br>' . $sql . '<br>';
	} else {
		$row = mysqli_fetch_row($qry);
		if ($row[0] > 0) {
			$alreadythere = $prod_type;
			$prod_type = $orig_prod_type;
			$action = '';
		}
		mysqli_free_result($qry);
	}
}

if ($err == '' && $action == "type") {
	// Load the defaults for the selected report.  THIS IS ONLY AVAILABLE TO SYSTEM ADMINS
	$sql = 'SELECT * FROM lu_product_type WHERE prod_type = "' . $prod_type . '"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err .= "Could not retrieve new product's info.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;" 
		. mysqli_error($conn) . '<br>' . $sql . '<br>';
	} else {
		$row = mysqli_fetch_assoc($qry);	
		extract($row);	
		// this automatically loads prod_type, prod_display_name, prod_pages & prod_description
		// Reset/load other fields:
		$prod_form 			= strtoupper($prod_type);
		$prod_layout		= $prod_form;
		$prod_avail_to		= "Anyone";
		$prod_update_offer 	= "Y";
		$prod_update_days 	= 60;
		$prod_download_days = 30;
		$prod_download_base = "";
		$prod_adden_include	= "N";
		$prod_adden_id 		= -1;
		$prod_adden_sql		= "";
		
		switch ($prod_type) {
			case "CADocs":		$prod_pages = 1;	break;
			case "Disclosure":	
				$prod_pages = 6;
				if ($cam_disclosure_summary == "Y") 	$prod_pages++;
				if ($cam_disclosure_buyer_ack == "Y") 	$prod_pages++;
				break;
			case "Lender":		
				$prod_pages = 5;	
				break;
			case "Occupancy":	$prod_pages = 2;	break;
				
			default:			$prod_pages = 3;	break;
		}
		
		$prod_FPO_pmt_methods = "Credit Card|Cash|Check|Money Order";
		$prod_SPO_pmt_methods = "Credit Card";
		$prod_default_pmt_method = "Credit Card";
		$prod_inspections_enable = $cam_inspections_enable;
		
		$prod_buyer_info 	= "Y";
		$prod_seller_info	= "N";
		$prod_closing_date 	= "N";
		$prod_escrow_number = "N";
		$prod_closing_info  = "N";
		$prod_owner_balances = "N";
		$prod_advance_pmts  = "N";
		
		if ($prod_type == "Escrow" || $prod_type == "Closing") {
			$prod_closing_date 	= "R";
			$prod_escrow_number = "Y";
			$prod_buyer_info = "R";
			$prod_closing_info = "Y";
			$prod_owner_balances = "Y";
			$prod_advance_pmts = "Y";
			$prod_seller_info = "Y";
		}
		if ($prod_type == "Lender") {
			$prod_buyer_info = "R";
			$prod_closing_date 	= "Y";
			$prod_escrow_number = "R";
			$prod_closing_info = "N";
			$prod_advance_pmts = "Y";
		}
		if ($prod_type == "ACCert" || $prod_type == "Demand") {
			$prod_closing_date = "Y";
			$prod_buyer_info = "N";
			$prod_closing_info = "Y";
			$prod_owner_balances = "Y";
		}
		if ($prod_type == "Occupancy" || $prod_type == "CAInfo") {
			$prod_buyer_info = "N";
			$prod_inspections_enable = "N";
			$prod_closing_info = "A";
			$prod_rush_offer = "N";
			$prod_rush_upcharge = 0;
			$prod_rush_text = "(n/a)";
			$prod_adden_include = "N";
			$prod_adden_id = -1;
			$prod_adden_sql = "";
		}
		
		$orig_prod_type = $prod_type;
		$saved = "N";
		$action = "prices";
	}
}

if ($prod_type == "Lender") {
	$prod_buyer_info = "R";
	$prod_buyer_agent_allow = 'N';
	$prod_closing_info = "N";
	$prod_advance_pmts = "Y";
}

if ($err == '' && $action == "prices") {
	// Now get the max charges for each dollar amount.
	$sql= "SELECT "
		. "MAX(prod_retail) AS prod_retail, "
		. "MAX(prod_our_share) AS prod_our_share, "
		. "MAX(prod_update_retail) AS prod_update_retail, "
		. "MAX(prod_update_us) AS prod_update_us, "
		. "MAX(prod_ship_priority) AS prod_ship_priority, "
		. "MAX(prod_ship_express) AS prod_ship_express, "
		. "MAX(prod_ship_next_day) AS prod_ship_next_day, "
		. "MAX(prod_ship_2nd_day) AS prod_ship_2nd_day, "
		. "MAX(prod_printing_charge) AS prod_printing_charge, "
		. "MAX(prod_handling_charge) AS prod_handling_charge "
		. "FROM products WHERE prod_cam = " . $prod_cam;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err .= "Could not retrieve new pricing info.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;" 
		. mysqli_error($conn) . '<br>' . $sql . '<br>';
	} else {
		$row = mysqli_fetch_assoc($qry);	
		extract($row);	
		$prod_cam_share = $prod_retail - $prod_our_share;
		$prod_update_cam = $prod_update_retail - $prod_update_us;
	}
	$saved = "N";
	$action = "";
}

if ($err == '') {
	
	// Build check box data from string fields.
	$txt = " " . $prod_FPO_pmt_methods;
	if (strpos($txt, "At Closing") > 0) $eAtClosing = "Y";
	else $eAtClosing = "N";
	if (strpos($txt, "Cash") > 0) $eCash = "Y";
	else $eCash = "N";
	if (strpos($txt, "Check") > 0) $eCheck = "Y";
	else $eCheck = "N";
	if (strpos($txt, "Credit Card") > 0) $eCreditCard = "Y";
	else $eCreditCard = "N";
	if (strpos($txt, "Money Order") > 0) $eMoneyOrder = "Y";
	else $eMoneyOrder = "N";
	
	$txt = " " . $prod_SPO_pmt_methods;
	if (strpos($txt, "At Closing") > 0) $pAtClosing = "Y";
	else $pAtClosing = "N";
	if (strpos($txt, "Cash") > 0) $pCash = "Y";
	else $pCash = "N";
	if (strpos($txt, "Check") > 0) $pCheck = "Y";
	else $pCheck = "N";
	if (strpos($txt, "Credit Card") > 0) $pCreditCard = "Y";
	else $pCreditCard = "N";
	if (strpos($txt, "Money Order") > 0) $pMoneyOrder = "Y";
	else $pMoneyOrder = "N";
	
	$shiperr = '';
	if ($prod_hardcopy_offer == "Y") {
		$txt = " " . $cam_ship_methods;
		if (strpos($txt, "Priority Mail") > 0 && $prod_ship_priority == 0)
			$shiperr .= " - Priority Mail \\n";
		if (strpos($txt, "Express Mail") > 0 && $prod_ship_express == 0)
			$shiperr .= " - Express Mail \\n";
		if (strpos($txt, "2nd Day Air") > 0 && $prod_ship_2nd_day == 0)
			$shiperr .= " - 2nd Day Air \\n";
		if (strpos($txt, "Next Day Air") > 0 && $prod_ship_next_day == 0)
			$shiperr .= " - Next Day Air \\n";
		if ($shiperr > '') {
			$shiperr = "NOTE!  You are providing shipping for free!  Please check:\\n\\n" 
					. $shiperr . "\\nTo prevent seeing this message again, enter the missing shipping amount."
					. "  If you want the shipping to be free, simply click Back.";
		}
	}
}

if ($action == 'save' && $err == '')	{	// Save the record.

// Validate input.
	if (!$prod_form > '')
		$val .= "<li>The form is required.</li>";
	if (!$prod_display_name > '') 	
		$val .= "<li>Please enter a name for the report.</li>";
	if (!$prod_description > '')
		$val .= "<li>You must enter a Description for this report.</li>";
	if ($prod_pages == 0)
		$val .= "<li>Please provide the number of pages in the report.</li>";
		
	if (!is_numeric($prod_reg_days) || $prod_reg_days == 0)
		$val .= "<li>You must enter the number of days for regular delivery.</li>";
	if (strlen($prod_reg_days_type) == 0)
		$val .= "<li>Please select either Business or Calendar days for regular delivery.</li>";
	if (strlen($prod_reg_time) != 5)
		$val .= "<li>Please enter a valid cutoff time for regular delivery.</li>";
	if (strlen($prod_reg_text) < 5) {
		$val .= "<li>You must provide a message detailing regular delivery service levels.</li>";
	}
		
	if ($prod_rush_offer == "Y") {
		if (!$prod_rush_upcharge > '' || !is_numeric($prod_rush_upcharge)) {
			$val .= "<li>Please enter the upcharge for rush orders.</li>";
		}
		if (strlen($prod_rush_days) == 0 || !is_numeric($prod_rush_days)
				|| $prod_rush_days < 0)
			$val .= "<li>You must enter the number of days for rush delivery.</li>";
		if (strlen($prod_rush_days_type) == 0)
			$val .= "<li>Please select either Business or Calendar days for rush delivery.</li>";
		if (strlen($prod_rush_time) != 5)
			$val .= "<li>Please enter a valid cutoff time for rush delivery.</li>";
		if (strlen($prod_rush_text) < 5) {
			$val .= "<li>You must provide a message detailing the rush service levels.</li>";
		}
	}	
		
	if (strlen($prod_ca_types) == 0)
		$val .= "<li>You must check at least one type of association that uses this report.</li>";
	if (strlen($prod_avail_to) < 4) {
		$prod_avail_to = "";
		$val .= "<li>You must check at least one box for who can order this report.</li>";
	}	
	if ($prod_hardcopy_offer == "Y" && $prod_printing_charge == 0)
		$val .= "<li>Please enter a printing fee for hardcopy output.</li>";
	if ($val > '') {
		$action = '';
	} else {
		
		if ($prod_id == -1) {		// insert a new record, then get it's id.
			$sql = 'INSERT INTO `products` ( prod_cam, prod_type, prod_display_name, prod_display_order, prod_description, prod_ca_types, prod_avail_to, prod_form, prod_layout, prod_download_days, prod_download_base, prod_retail, prod_our_share, prod_cam_share, prod_ship_priority, prod_ship_express, prod_ship_next_day, prod_ship_2nd_day, prod_rush_offer, prod_rush_upcharge, prod_rush_text,
prod_hardcopy_offer, prod_printing_charge, prod_handling_charge, prod_update_offer, prod_update_retail, prod_update_us, prod_update_cam, prod_update_days, prod_FPO_pmt_methods, prod_SPO_pmt_methods, prod_default_pmt_method, prod_adden_include, prod_adden_id, prod_adden_sql, prod_pages, prod_inspections_enable, prod_buyer_info, prod_buyer_agent_allow, prod_seller_info, prod_closing_date, prod_escrow_number, prod_closing_info, prod_owner_balances, prod_advance_pmts, prod_blocked_allow, prod_valid_info_text, prod_notes, prod_reg_days, prod_reg_time, prod_reg_days_type, prod_reg_text, prod_rush_days, prod_rush_time, prod_rush_days_type ) '
			  . 'VALUES ( '
			  . '"' . $prod_cam . '", '
			  . '"' . $prod_type . '", '
			  . '"' . SavePrep($prod_display_name) . '", '
			  . '"'	. $prod_display_order . '", '
			  . '"' . mysqli_real_escape_string($conn, $prod_description) . '", '
			  . '"' . $prod_ca_types . '", '
			  . '"' . $prod_avail_to . '", '
			  . '"' . $prod_form . '", '
			  . '"' . $prod_layout . '", '
			  . '"' . $prod_download_days . '", '
			  . '"' . $prod_download_base . '", '
			  . '"' . $prod_retail . '", '
			  . '"' . $prod_our_share . '", '
			  . '"' . $prod_cam_share . '", '
			  . '"' . $prod_ship_priority . '", '
			  . '"' . $prod_ship_express . '", '
			  . '"' . $prod_ship_next_day . '", '
			  . '"' . $prod_ship_2nd_day . '", '
			  . '"' . $prod_rush_offer . '", '
			  . '"' . $prod_rush_upcharge . '", '
			  . '"' . SavePrep($prod_rush_text) . '", '
			  . '"' . $prod_hardcopy_offer . '", '
			  . '"' . $prod_printing_charge . '", '
			  . '"' . $prod_handling_charge . '", '
			  . '"' . $prod_update_offer . '", '
			  . '"' . $prod_update_retail . '", '
			  . '"' . $prod_update_us . '", '
			  . '"' . $prod_update_cam . '", '
			  . '"' . $prod_update_days . '", '
			  . '"' . $prod_FPO_pmt_methods . '", '
			  . '"' . $prod_SPO_pmt_methods . '", '
			  . '"' . $prod_default_pmt_method . '", '
			  . '"' . $prod_adden_include . '", '
			  . '"' . $prod_adden_id . '", '
			  . '"' . SavePrep($prod_adden_sql) . '", '
			  . '"' . $prod_pages . '", '
			  . '"' . $prod_inspections_enable . '", '
			  . '"' . $prod_buyer_info . '", '
			  . '"' . $prod_buyer_agent_allow . '", '
			  . '"' . $prod_seller_info . '", '
			  . '"' . $prod_closing_date . '", '
			  . '"' . $prod_escrow_number . '", '
			  . '"' . $prod_closing_info . '", '
			  . '"' . $prod_owner_balances . '", '
			  . '"'	. $prod_advance_pmts . '", '
			  . '"' . $prod_blocked_allow . '", '
			  . '"' . SavePrep($prod_valid_info_text) . '", '
			  . '"' . SavePrep($prod_notes, false) . '", '
			  . $prod_reg_days . ', '
			  . "'" . date('H:i', strtotime($prod_reg_time)) . "', "
			  . '"' . $prod_reg_days_type . '", '
			  . '"' . SavePrep($prod_reg_text) . '", '
			  . $prod_rush_days . ", "
			  . "'" . date('H:i', strtotime($prod_rush_time)) . "', "
			  . '"' . $prod_rush_days_type . '" )';
			  
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$err .= "Could not save new record.  Please try again later.<br>" 
				. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;" 
				. mysqli_error($conn) . '<br>' . $sql . '<br>';
			} else {
				$prod_id = mysqli_insert_id($conn);
				$_SESSION['sn_product'] = $prod_id;
				$saved = 'Y';			
				$orig_prod_type = $prod_type;
			}
			
		} else {
		// Update an existing record.
			$sql = 'UPDATE `products` SET '
			  . 'prod_type = "' 			. $prod_type . '", '
			  . 'prod_display_name = "' 	. SavePrep($prod_display_name) . '", '
			  . 'prod_display_order = "'	. $prod_display_order . '", '
			  . 'prod_description = "' 		
			  . mysqli_real_escape_string($conn, $prod_description) . '", '
			  .	'prod_ca_types = "'			. $prod_ca_types . '", '
			  . 'prod_avail_to = "'		 	. $prod_avail_to . '", '
			  . 'prod_retail = "' 			. $prod_retail . '", '
			  . 'prod_our_share = "' 		. $prod_our_share . '", '
			  . 'prod_cam_share = "' 		. $prod_cam_share . '", '
			  . 'prod_ship_priority = "' 	. $prod_ship_priority . '", '
			  . 'prod_ship_express = "' 	. $prod_ship_express . '", '
			  . 'prod_ship_next_day = "' 	. $prod_ship_next_day . '", '
			  . 'prod_ship_2nd_day = "' 	. $prod_ship_2nd_day . '", '
			  
			  . 'prod_reg_days = '			. $prod_reg_days . ', '
			  . "prod_reg_time = '"			. date('H:i', strtotime($prod_reg_time)) . "', "
			  . 'prod_reg_days_type = "'	. $prod_reg_days_type . '", '
			  . 'prod_reg_text = "'			. SavePrep($prod_reg_text) . '", '
			  . 'prod_rush_days	= '			. $prod_rush_days . ", "
			  . "prod_rush_time = '"		. date('H:i', strtotime($prod_rush_time)) . "', "
			  . 'prod_rush_days_type = "'	. $prod_rush_days_type . '", '
			  
			  . 'prod_rush_offer = "'		. $prod_rush_offer . '", '
			  . 'prod_rush_upcharge = "'	. $prod_rush_upcharge . '", '
			  . 'prod_rush_text = "'		. SavePrep($prod_rush_text) . '", '
			  . 'prod_hardcopy_offer = "'	. $prod_hardcopy_offer . '", '
			  . 'prod_printing_charge = "' 	. $prod_printing_charge . '", '
			  . 'prod_handling_charge = "' 	. $prod_handling_charge . '", '
			  . 'prod_update_offer = "'		. $prod_update_offer . '", '
			  . 'prod_update_retail = "' 	. $prod_update_retail . '", '
			  . 'prod_update_us = "' 		. $prod_update_us . '", '
			  . 'prod_update_cam = "' 		. $prod_update_cam . '", '
			  . 'prod_update_days = "' 		. $prod_update_days . '", '
			  . 'prod_download_days = "' 	. $prod_download_days . '", '
			  . 'prod_download_base = "'	. $prod_download_base . '", '
			  . 'prod_form = "' 			. $prod_form . '", '
			  . 'prod_layout = "' 			. $prod_layout . '", '
			  . 'prod_FPO_pmt_methods = "' 	. $prod_FPO_pmt_methods . '", '
			  . 'prod_SPO_pmt_methods = "' 	. $prod_SPO_pmt_methods . '", '
			  . 'prod_default_pmt_method = "' . $prod_default_pmt_method . '", '
			  . 'prod_adden_include = "' 	. $prod_adden_include . '", '
			  . 'prod_adden_id = "' 		. $prod_adden_id . '", '
			  . 'prod_adden_sql = "'		. SavePrep($prod_adden_sql) . '", '
			  . 'prod_pages = "' 			. $prod_pages . '", '
			  . 'prod_inspections_enable = "' . $prod_inspections_enable . '", '
			  . 'prod_buyer_info = "'		. $prod_buyer_info . '", '
			  . 'prod_buyer_agent_allow = "'. $prod_buyer_agent_allow . '", '
			  . 'prod_seller_info = "'		. $prod_seller_info . '", '
			  . 'prod_closing_date = "'		. $prod_closing_date . '", '
			  . 'prod_escrow_number = "'	. $prod_escrow_number . '", '
			  . 'prod_closing_info = "'		. $prod_closing_info . '", '
			  . 'prod_owner_balances = "'	. $prod_owner_balances . '", '
			  . 'prod_advance_pmts = "'		. $prod_advance_pmts . '", '
			  . 'prod_blocked_allow = "'	. $prod_blocked_allow . '", '
			  . 'prod_valid_info_text = "'	. $prod_valid_info_text . '", '
			  . 'prod_notes = "'			. SavePrep($prod_notes, false) . '" '
			  . 'WHERE prod_id = ' . $prod_id;
			
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$err .= "Could not save your changes.  Please try again later.<br>" 
				. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;" 
				. mysqli_error($conn) . '<br>' . $sql . '<br>';
			} else {
				$saved = 'Y';			
				$orig_prod_type = $prod_type;
			}
		}
	} // end of errors test
} // end of test of cmdSave

if ($err == '' && $action == "delete") {
	// See if there have been any orders for this product.
	$sql = "SELECT COUNT(ord_id) AS orders FROM orders "
		.  "WHERE ord_cam = " . $cam . " AND ord_prod_id = " . $prod_id
		.  ' AND ord_status <> "Cancelled"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err .= "Could not check for previous orders.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;" 
		. mysqli_error($conn) . '<br>' . $sql . '<br>';
	} else {
		$row = mysqli_fetch_row($qry);
		if ($row[0] == 0) {
			mysqli_free_result($qry);
			$sql = "DELETE FROM products WHERE prod_id = " . $prod_id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$err .= "Could not delete this product.  Please try again later.<br>" 
				. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;" 
				. mysqli_error($conn) . '<br>' . $sql . '<br>';
				$action = '';
			} else {
				// deletion was successful. Leave action set to delete.
				$lnk = PagePop();
			}
		} else {
			// there are existing order records, the product can't be deleted.
			$action = "nodelete";
			mysqli_free_result($qry);
		}
	}
}
			
if ($err == '' && $action == "spclprices") {
	$action = "goto";	
	$lnk = "adiProductSpecialPricing.php";
}

if ($action == "cancel") {
	unset($_SESSION['sn_prod_list']);
	unset($_SESSION['sn_updates']);
	$action = "goto";
	$lnk = PagePop();
}

if ($action == "main") {
	unset($_SESSION['sn_prod_list']);
	unset($_SESSION['sn_updates']);
	$action = "goto";
	$lnk = "adiMain.php";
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
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Cache-control" content="no-cache">

<title>Report Information</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>
<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";

if (actn == "delete") {
	alert("The product has been deleted.");
	actn = "goto";
}

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function AskCancel()
{
	var saved = document.getElementById("saved").value;
	if (saved == "N") {
		if (!confirm("Abandon your changes?")) return;
	}
	SubmitIt('cancel');
}
			
function Changed()
{
	document.getElementById("saved").value = "N";
	document.getElementById("cmdCancel").value = "Cancel";
	document.getElementById("cmdSave").disabled = false;
	HighlightBlankControls(document.adiProductInfo);
	if (document.getElementById('prod_notes').style.backgroundColor == "yellow")
		document.getElementById('prod_notes').style.backgroundColor = "lightcyan";
}

function ChangedAdden()
{
	Changed();
	var typ = document.getElementById("prod_adden_include").value;
	var ut = "<?php echo $ut;?>";
	if (typ == "N") {
		SelectItemSetText(document.adiProductInfo['prod_adden_id'], "-1", "(n/a)")
		document.getElementById("prod_adden_id").value = "-1";
		document.getElementById("prod_adden_sql").value = "";
		document.getElementById("addenRow").style.display = "none";
		document.getElementById("addenSQL").style.display = "none";
	} else {
		SelectItemSetText(document.adiProductInfo['prod_adden_id'], "-1", "(Select)")
		document.getElementById("addenRow").style.display = "";
		if (typ == "A") {
			if (ut == "System Admin") document.getElementById("addenSQL").style.display = "";
			else document.getElementById("addenSQL").style.display = "none";
		} else {
			document.getElementById("prod_adden_sql").value = "";
			document.getElementById("addenSQL").style.display = "none";
		}
	}
}

function ChangedAllCATypes()
{
	var val = '|';
	var ctl = document.adiProductInfo['ca_type_ck'];

	if (ctl.length == undefined) {
		ctl.checked = true;
		val = val + ctl.value + "|";
	} else {
		for (var i=0; i<ctl.length; i++) {
			ctl[i].checked = true;
			val = val + ctl[i].value + "|";
		}
	}
	
	if (val == '|') val = '';
	document.getElementById('prod_ca_types').value = val;
	
	if (document.getElementById('all_ca_types').checked) {
		document.getElementById('catypesRow').style.display = "none";
	} else {
		document.getElementById('catypesRow').style.display = "";
	}
	
	Changed();
}

function ChangedAmt(ctlName)
{
	Changed();
	var ctl = document.getElementById(ctlName);
	var amt = ctl.value;
	if (!(amt > '')) amt = "0";
	ctl.value = NumFormat(NumFloat(amt));
	
	var amt1 = 0;
	var amt2 = 0;
	var amt3 = 0;
	switch(ctlName) {
		// Change to total adjusts CAM share, either up or down.
		case "prod_retail":
			amt1 = parseFloat(amt);
			amt2 = parseFloat(StringToNumber(document.getElementById("prod_our_share").value, 2, "N"));
			amt3 = amt1 - amt2;
			document.getElementById("prod_cam_share").value = NumFormat(NumFloat(amt3));
			break;
		case "prod_update_retail":
			amt1 = parseFloat(amt);
			amt2 = parseFloat(StringToNumber(document.getElementById("prod_update_us").value, 2, "N"));
			amt3 = amt1 - amt2;
			document.getElementById("prod_update_cam").value = NumFormat(NumFloat(amt3));
			break;
		
		// Change to share causes update to total.
		case "prod_our_share":
			amt1 = parseFloat(amt);
			amt2 = parseFloat(StringToNumber(document.getElementById("prod_cam_share").value, 2, "N"));
			amt3 = amt1 + amt2;
			document.getElementById("prod_retail").value = NumFormat(NumFloat(amt3));
			break;
		case "prod_cam_share":
			amt1 = parseFloat(amt);
			amt2 = parseFloat(StringToNumber(document.getElementById("prod_our_share").value, 2, "N"));
			amt3 = amt1 + amt2;
			document.getElementById("prod_retail").value = NumFormat(NumFloat(amt3));
			break;
		case "prod_update_us":
			amt1 = parseFloat(amt);
			amt2 = parseFloat(StringToNumber(document.getElementById("prod_update_cam").value, 2, "N"));
			amt3 = amt1 + amt2;
			document.getElementById("prod_update_retail").value = NumFormat(NumFloat(amt3));
			break;
		case "prod_update_cam":
			amt1 = parseFloat(amt);
			amt2 = parseFloat(StringToNumber(document.getElementById("prod_update_us").value, 2, "N"));
			amt3 = amt1 + amt2;
			document.getElementById("prod_update_retail").value = NumFormat(NumFloat(amt3));
			break;
		case "prod_rush_upcharge":
			if (amt == 0) {
				alert("You are providing rush service at no charge.\n"
					+ "Please verify that is your intention.");
			}
	}
}

function ChangedAvailableTo(item)
{
	if (item == undefined) {
		// this was called by form initialization.
		item = '';
	}
	
	var ctl = document.adiProductInfo['availableto'];
	if (ctl == undefined) {
		alert("Checkbox field is missing.");
		return;
	}
	if (ctl.length == undefined) {
		alert("Checkbox array is missing.");
		return;
	}
	
	if (item == "Anyone" || item == "No One" || item == "Management Only") {
		// see if the item was turned on.  If so, turn off all others.
	
		// find the index of the changed checkbox
		uncheck = false;
		for (x=0; x < ctl.length; x++) {
			box = ctl[x];
			if (box.value == item) {
				// this is the one that was changed
				if (box.checked == true) uncheck = true;
				break;
			}
		}
		
		// if checked, uncheck and disable all others
		if (uncheck) {
			for (x=0; x < ctl.length; x++) {
				box = ctl[x];
				if (!(box.value == item)) {
					box.checked = false;
				}
			}
		}
	}

	// enable/disable based upon new settings
	// see if any of the big 3 are checked
	var big3 = false;
	var others = false;
	for (x=0; x < ctl.length; x++) {
		box = ctl[x];
		var myitem = box.value;
		if (myitem == "Anyone" || myitem == "No One" || myitem == "Management Only") {
			if (box.checked) big3 = true;
		}
	}
	// if one is checked, disable individual items.
	for (x=0; x < ctl.length; x++) {
		box = ctl[x];
		var myitem = box.value;
		if (myitem == "Anyone" || myitem == "No One" || myitem == "Management Only") {
			// ignore
		} else {
			if (big3) {
				box.disabled = true;
			} else {
				box.disabled = false;
			}
		}
	}

	if (item > '') {	
		var txt = '';
		for (x=0; x < ctl.length; x++) {
			if (ctl[x].checked == true) txt += "|" + ctl[x].value;
		}
		if (txt > '') txt = txt.substr(1);
		document.getElementById('prod_avail_to').value = txt;
		Changed();
	}
}

function ChangedBals()
{
	// This option can only be changed for Custom, Disclosures.
	var bals = RadioGet(document.adiProductInfo['prod_closing_info']);
	
	if (bals == "A") {
		DisableAll(document.adiProductInfo['prod_advance_pmts'],"N", "N");
		DisableAll(document.adiProductInfo['prod_owner_balances'], "N", "N");
	} else {
		EnableAll(document.adiProductInfo['prod_advance_pmts']);
		EnableAll(document.adiProductInfo['prod_owner_balances']);
		OptionSet(document.adiProductInfo['prod_advance_pmts'], bals);
		OptionSet(document.adiProductInfo['prod_owner_balances'], bals);
	}
	Changed();
}

function ChangedBuyer(init)
{
	if (init == undefined) init = false;

	var buyer = document.getElementById('prod_buyer_info').value;
	if (buyer == 'N' || buyer == 'Y' || buyer == 'R') {
		RadioSet(document.adiProductInfo['prod_buyer_agent_allow'], 'Y');
		document.getElementById('agentCol').style.display = "none";
	} else {
		document.getElementById('agentCol').style.display = "";
	}
	if (!(init)) Changed();
}

function ChangedCAType(init)
{
	if (init == undefined) init = false;
	var val = '';
	
	// See if all available are now checked.
	var allchecked = true;
	ctl = document.adiProductInfo['ca_type_ck'];

	if (ctl.length == undefined) {
		// only one checkbox
		if (ctl.checked) {
			val = "|" + ctl.value + "|";
		} else {
			val = '';
			allchecked = false;
		}
		
	} else {
		val = "|";
		for (var i=0; i<ctl.length; i++) {
			if (ctl[i].checked == true) {
				val = val + ctl[i].value + "|";
			} else {
				allchecked = false;
			}
		}
		if (val == '|') val = "";
	}
	
	if (!(init) && val == "") {
		alert("You must choose at least one association type.");
	}
	document.getElementById('prod_ca_types').value = val;
	
	if (allchecked) {
		document.getElementById('all_ca_types').checked = true;
		document.getElementById('catypesRow').style.display = "none";
	} else {
		document.getElementById('all_ca_types').checked = false;
		document.getElementById('catypesRow').style.display = "";
	}
	
	if (!(init)) Changed();	
}

function ChangedDesc()
{
	var txt = document.getElementById('prod_description').value;
	while (txt.indexOf('"') > -1) {
		txt = txt.replace('"', "'");
	}
	document.getElementById('prod_description').value = txt;
	document.getElementById('HTMLDesc').innerHTML = txt;
	Changed();
//	SubmitIt('descng');
}

function ChangedDloadDays(fld)
{
	var val = document.getElementById(fld).value;
	if (!(val > '')) document.getElementById(fld).value = 0;
	if (val < 10) {
		alert("10 days is the minimum value.");
		document.getElementById(fld).value = 10;
	}
	if (val > 180) {
		alert("180 days is the maximum value.");
		document.getElementById(fld).value = 180;
	}
	Changed();
}

function ChangedHardcopy()
{
	var hc = RadioGet(document.adiProductInfo['prod_hardcopy_offer']);
	if (hc == "Y") {
		document.getElementById('prod_printing_charge').disabled = false;
		document.getElementById('prod_handling_charge').disabled = false;
		document.getElementById('noShipping').style.display = "none";
		if (document.getElementById('prod_ship_priority').type == "text")
			document.getElementById('prod_ship_priority').disabled = false;
		if (document.getElementById('prod_ship_express').type == "text")
			document.getElementById('prod_ship_express').disabled = false;
		if (document.getElementById('prod_ship_2nd_day').type == "text")
			document.getElementById('prod_ship_2nd_day').disabled = false;
		if (document.getElementById('prod_ship_next_day').type == "text")
			document.getElementById('prod_ship_next_day').disabled = false;
	} else {
		document.getElementById('noShipping').style.display = "";
		document.getElementById('prod_printing_charge').value = "0.00";
		document.getElementById('prod_handling_charge').value = "0.00";
		document.getElementById('prod_ship_priority').value = "0.00";
		document.getElementById('prod_ship_express').value = "0.00";
		document.getElementById('prod_ship_2nd_day').value = "0.00";
		document.getElementById('prod_ship_next_day').value = "0.00";
		document.getElementById('prod_printing_charge').disabled = true;
		document.getElementById('prod_handling_charge').disabled = true;
		if (document.getElementById('prod_ship_priority').type == "text")
			document.getElementById('prod_ship_priority').disabled = true;
		if (document.getElementById('prod_ship_express').type == "text")
			document.getElementById('prod_ship_express').disabled = true;
		if (document.getElementById('prod_ship_2nd_day').type == "text")
			document.getElementById('prod_ship_2nd_day').disabled = true;
		if (document.getElementById('prod_ship_next_day').type == "text")
			document.getElementById('prod_ship_next_day').disabled = true;
	}
	Changed();	
}

function ChangedInsp()
{
	Changed();
	var prodI = document.getElementById('prod_inspections_enable').value;	
	if (prodI == "R") {
		document.getElementById("inspYes2").style.display = "table-row";
	} else {
		document.getElementById("inspYes2").style.display = "none";
	}
}

function ChangedPmtDefault(ctl)
{
	if (document.getElementById(ctl).checked == true) {
		// a new default has been selected.  Turn off all other checks.
		if (!(ctl == "dAtClosing")) 	document.getElementById("dAtClosing").checked = false;
		if (!(ctl == "dCash")) 			document.getElementById("dCash").checked = false;
		if (!(ctl == "dCheck")) 		document.getElementById("dCheck").checked = false;
		if (!(ctl == "dCreditCard")) 	document.getElementById("dCreditCard").checked = false;
		if (!(ctl == "dMoneyOrder"))	document.getElementById("dMoneyOrder").checked = false;
		
	} else {
		// there is now no default.  Set to credit card if it is available.
		if (!(ctl == "dCreditCard")) {
			if (document.getElementById('pCreditCard').checked == true) {
				document.getElementById('dCreditCard').checked = true;
			}
		}
	}
	
	Changed();
}

function ChangedPublic(typ)
{
	if (document.getElementById('p' + typ).checked == true) {
		document.getElementById('d' + typ).disabled = false;
	} else {
		document.getElementById('d' + typ).checked = false;
		document.getElementById('d' + typ).disabled = true;

		// if credit card is available, set to that.
		if (document.getElementById('pCreditCard').checked == true) {
			document.getElementById('dCreditCard').checked = true;
		}
	}	
	Changed();
}

function ChangedRegText()
{
	var txt = document.getElementById('prod_reg_text').value;
	if (txt.length == 0) {
		document.getElementById('prod_reg_text').value = "<?php echo $cam_reg_service_text;?>";
	}
	Changed();
}
	
function ChangedRush()
{
	Changed();
	var val = RadioGet(document.adiProductInfo['prod_rush_offer']);
	if (val == "N") {
		document.getElementById('prod_rush_upcharge').value = '0.00';
		document.getElementById('prod_rush_days').value = 0;
		document.getElementById('prod_rush_days_type').value = 'B';
		document.getElementById('prod_rush_time').value = '00:00';
		document.getElementById('prod_rush_text').value = '(Rush service is not offered.)';
		
		document.getElementById('prod_rush_upcharge').disabled = true;
		document.getElementById('prod_rush_days').disabled = true;
		document.getElementById('prod_rush_days_type').disabled = true;
		document.getElementById('prod_rush_time').disabled = true;
		document.getElementById('prod_rush_text').disabled = true;
		
	} else {
		document.getElementById('prod_rush_upcharge').disabled = false;
		document.getElementById('prod_rush_days').disabled = false;
		document.getElementById('prod_rush_days_type').disabled = false;
		document.getElementById('prod_rush_time').disabled = false;
		document.getElementById('prod_rush_text').disabled = false;
		document.getElementById('prod_rush_text').value = '';
	}
}

function ChangedTime(cname)
{
	if (cname == "undefined") {
		alert("Function ChangedTime(): No control name.");
		return;
	}
	var idx = -1;
	var bad = false;
	var ampm = '';

	ctl = document.getElementById(cname);
	tm = ctl.value;
	tm = tm.toLowerCase();
	if (tm == "noon") {
		ctl.value = "12:00";
		return;
	} else if (tm == "midnight") {
		ctl.value = "00:00";
		return;
	}
	
    var timeParts = ctl.value.split(":");
    if (timeParts.length == 1) {
	   	timeParts = ctl.value.split(" ");
    	if (timeParts.length == 1) { 
	    	alert('Please enter hour and minutes separated by a colon, e.g. "16:30".');
	    	ctl.value = '';
	    	return;
	    }
    }
	var hours = parseInt(timeParts[0]);
	if (isNaN(hours)) {
		alert('Please enter a valid time of day, e.g. "16:30".');
    	ctl.value = '';
    	return;
	}	
	// is element 2 a number?
	var mins = timeParts[1];
	if (mins == "am" || mins == "a.m." || mins == "pm" || mins == "p.m.") {
		ampm = mins;
		mins = "00";
	} else if (mins.length > 2) {
		ampm = trim(mins.substring(2,99));
		mins = mins.substring(0,2);
	}
	
	if (hours == 12 && (ampm == "am" || ampm == "a.m.")) {
		hours = 0;
		ampm = '';
	}
	if ((ampm == "pm" || ampm == "p.m.") && hours < 12) {
		hours += 12;
	}
	if (hours == 24) hours = 0;
	hours = '' + hours;
	if (hours.length == 1) hours = "0" + hours;
	
	ctl.value = hours + ":" + mins;
}

function ChangedType()
{
	var type = document.getElementById("prod_type").value;
	var ut = "<?php echo $ut;?>";
	
	var txt = "If you change the Report Type, other values will be \n" +
			  "reset to the defaults for that product type.\n" +
			  "Click OK to continue or Cancel to abort.";
	if (!confirm(txt)) {
		SelectSet(document.adiProdInfo['prod_type'], "<?php echo $orig_prod_type;?>");
		return;
	} else {
		Changed();
		document.getElementById("prod_form").value = "";
/*		
		if (!(ut == "System Admin")) {
			if (type == "Disclosure" || type == "Lender") {
				document.getElementById('privacymsg').style.display = "";
			} else {
				document.getElementById('privacymsg').style.display = "none";
			}
		}
*/
		SubmitIt('type');
	}
}
	
function ChangedUpdateCk()
{
	var test = RadioGet(document.adiProductInfo["prod_update_offer"]);
	
	if (test == "Y") {
		var typ = document.getElementById("prod_type").value;
		if (typ == "CA Docs" || typ == "Custom" || typ == "Occupancy" || typ == "CAInfo") {
			document.getElementById("prod_update_offer").value = "N";
			alert("Updates are not available for CA Documents or Custom reports.");
		} else {
			document.getElementById("updates1").style.display = "table-row";
			document.getElementById("updates2").style.display = "table-row";
			var usr = "<?php echo $ut;?>";
			if (usr == "System Admin") {
				document.getElementById("shares2").style.display = "";
				document.getElementById("shares2a").style.display = "";
			}
			Changed();
		}
		
	} else {
		var txt = "If you click OK, you will clear all of the update fields and Updates will no \n" +
				  "longer be available for this report.  Click Cancel to abort.";
		if (confirm(txt)) {
			document.getElementById("prod_update_days").value = 0;
			document.getElementById("prod_update_retail").value = "0.00";
			document.getElementById("prod_update_us").value = "0.00";
			document.getElementById("prod_update_cam").value = "0.00";
			
			document.getElementById("updates1").style.display = "none";
			document.getElementById("updates2").style.display = "none";
			document.getElementById("shares2").style.display = "none";
			document.getElementById("shares2a").style.display = "none";
			Changed();
		} else {
			document.getElementById("prod_update_offer").value = "Y";
			document.getElementById("prod_update_days").value = document.getElementById("prod_update_days").defaultValue;
		}
	}
}

function ChangedUpdateDays()
{
	var days = document.getElementById("prod_update_days").value;
	if (!(days > '')) {
		document.getElementById("prod_update_days").value = 30;
		days = 30;
	}
	if (days < 30) {
		alert("30 days is the minimum value.");
		document.getElementById('prod_update_days').value = 30;
	} else if (days > 180) {
		alert("180 days is the maximum value.");
		document.getElementById('prod_update_days').value = 180;
	}
	Changed();
}

function DeleteProduct()
{
	if (confirm("Are you sure that you want to delete this product?\n\nClick OK to delete or Cancel to abort.")) {
		SubmitIt('delete');
	}
}

function PrivacyWarning()
{
	var opts = "height=370, width=350, menubar=0, resizable=0, scrollbars=0, status=0, toolbar=0, top=150, left=250";
	window.open("ClientPrivacyWarning.html", "Privacy", opts);
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	document.getElementById("inspYes").style.display = "table-row";
	document.getElementById("inspYes2").style.display = "table-row";
	document.getElementById("addenRow").style.display = "table-row";
	document.getElementById("addenSQL").style.display = "table-row";
	EnableAllControls(document.adiProductInfo);
	document.adiProductInfo.submit();
}

</script>


<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">
<style type="text/css">
td.grouphead {
	padding-top:12px;
}
</style>
</head>

<body>
<div class="container">

<form name="adiProductInfo" action="adiProductInfo.php" method="post">

<?php PageHeader('Report Information');

if ($err > '') {
	trigger_error(str_replace("<br>", "  ", $err));		
	echo '<br>' . $err 
		. '<br><a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Continue</a>';
	die();
}
?>


<input type="hidden" name="action" 			id="action" 		value="<?php echo $action;?>" />
<input type="hidden" name="saved"   		id="saved"  		value="<?php echo $saved;?>" />
<input type="hidden" name="prod_id" 		id="prod_id"  		value="<?php echo $prod_id;?>" />
<input type="hidden" name="prod_cam" 		id="prod_cam" 		value="<?php echo $prod_cam;?>" />
<input type="hidden" name="prod_avail_to" 	id="prod_avail_to" 	value="<?php echo $prod_avail_to;?>" />
<input type="hidden" name="orig_prod_type"	id="orig_prod_type" value="<?php echo $orig_prod_type;?>" />

<input type="hidden" name="prod_FPO_pmt_methods" 	id="prod_FPO_pmt_methods" 
	value="<?php echo $prod_FPO_pmt_methods;?>" />
<input type="hidden" name="prod_SPO_pmt_methods" 	id="prod_SPO_pmt_methods" 
	value="<?php echo $prod_SPO_pmt_methods;?>" />
<input type="hidden" name="prod_default_pmt_method"	id="prod_default_pmt_method" 
	value="<?php echo $prod_default_pmt_method;?>" />
<input type="hidden" name="prod_ca_types" id="prod_ca_types" 
	value="<?php echo $prod_ca_types;?>" />
	
<table style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
	<tr><td colspan="2" style="text-align: right; font-size:70%"><?php echo $prod_id;?></td></tr>
    <tr>
    	<td>
        	<table style="width: 100%; border-style: none; border-spacing: 0px; padding: 0px">
                <tr><td class="largerblue"><?php echo $camalias;?></td></tr>
                <tr><td style="height: 4px"></td></tr>
                <tr><td class="largerblue">Report Information - <?php 
					echo $prod_display_name;?></td></tr><?php
		if ($prod_avail_to == "N") { ?>
        		<tr>
                	<td style="height: 28px"><span style="font-size: larger; color: red"><b><i>&nbsp;
                	&nbsp;This product is disabled. No new orders may be placed.</i></b></span>
                    </td>
                </tr><?php
		} ?>
            </table>
        </td>
        <td style="text-align: right">
        	<table style="border-style: none; border-spacing: 0px; padding: 0px; float:right">
            	<tr><td style="text-align: left"><a href="javascript: AskCancel()">Back</a></tr>
                <tr><td style="text-align: left">
                	<a href="javascript: SubmitIt('main')">Main Menu</a>
                </td></tr>
                <tr><td>&nbsp;</td></tr><?php 
				if ($prod_id > 0 && $upt == "Y") {	?> 
                    <tr><td style="text-align: left">
                        <a href="javascript: DeleteProduct()">Delete This Product</a>
                    </td></tr><?php 
				} ?>                
            </table>
        </td>    
    </tr>
	<tr><td colspan="2" style="height: 5px"></td></tr>
</table>

<?php
	if($val > '') {	
		if ($saved == 'N') { ?>
            <p style="color: #FF0000; font-size:125%">
            	<b>Please correct the following input problems:</b>
            </p>
            <ul style="color: #FF0000"><b>
<?php		echo $val; ?>
			</b></ul>
<?php	} 
	}
?>
<table style="border-style: none; border-spacing: 1px; padding: 1px">
	<tr>
    	<td style="width: 10px; height: 1px"></td>
        <td style="width: 10px"></td>
        <td></td>
        <td></td>
        <td></td>
    </tr><?php
    
if ($ut == "System Admin") {	?>
	<tr>
    	<td>&nbsp;</td>
    	<td colspan="2" class="grouphead">Report Type:</td>
      	<td colspan="2">
            <select name="prod_type" id="prod_type" onchange="ChangedType()">
            <?php 
				if (strlen($prod_type) == 0) {
					echo "<option value='' selected>(Select)</option>";
				}
				OptionsFromArray2($aryTypes, $prod_type);
			?>
            </select>
        </td>
    </tr>
    
    <tr>
    	<td>&nbsp;</td>
        <td>&nbsp;</td>
        <td>Form:&nbsp;</td>
        <td colspan="2">
        	<input type="text" name="prod_form" id="prod_form" value="<?php echo $prod_form;?>" onchange="Changed()" />
            <input type="hidden" name="prod_layout" id="prod_layout" value="<?php echo $prod_layout;?>" />
        </td>
    </tr>
<?php
			
} else {	// Not system admin  ?>
	<tr>
    	<td>&nbsp;</td>
    	<td colspan="2" class="grouphead">Report Type:</td>
      	<td colspan="2">
            <b><?php echo $prod_type;?></b>
            <input type="hidden" name="prod_type" id="prod_type" value="<?php echo $prod_type;?>" />        </td>
    </tr>

    <tr>
    	<td>&nbsp;</td>
        <td>&nbsp;</td>
        <td>Form:&nbsp;</td>
        <td colspan="2"><?php echo $prod_form; ?>
        	<input type="hidden" name="prod_form" id="prod_form" value="<?php echo $prod_form;?>" />
		</td>
	</tr><?php
} ?>

    <tr>
    	<td colspan="2">&nbsp;</td>
        <td>Number Pages:</td>
        <td colspan="2">
        	<input type="text" name="prod_pages" id="prod_pages" value="<?php echo $prod_pages;?>" size="2" onchange="Changed()" style="text-align:center" />&emsp;<span class="smallnote">Not including any addendum.</span>
        </td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
    	<td colspan="3" class="grouphead">Addendum Information</td>
    </tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
        <td>Include Addendum with this report?&nbsp;</td>
        <td colspan="2">
        	<select name="prod_adden_include" id="prod_adden_include" onchange="ChangedAdden()">
            <?php $ary = array("N"=>"Never", "A"=>"As Needed", "Y"=>"With All Reports");
			OptionsFromArray2($ary, $prod_adden_include); ?>
            </select>
        </td>
    </tr>
    <tr id="addenRow">
    	<td colspan="2">&nbsp;</td>
        <td>Form to include:&nbsp;</td>
        <td>
        	<select name="prod_adden_id" id="prod_adden_id" onchange="Changed()">
            	<option value="-1"<?php	if ($prod_adden_id == -1) echo " selected";?>>(Select)</option>
        <?php 	$sql = "SELECT adden_id, adden_name FROM addendums ORDER BY adden_name";
				OptionsFromQuery($sql, 0, 1, $prod_adden_id); ?>
            </select>
        </td>
    </tr>
    <tr id="addenSQL">
    	<td colspan="2">&nbsp;</td>
        <td>SQL Where:&nbsp;</td>
        <td colspan="2">
        	<input type="text" name="prod_adden_sql" id="prod_adden_sql" size="42" 
        		value="<?php echo $prod_adden_sql;?>" onchange="Changed()" />
        </td> 
    </tr>    

    <tr>
    	<td>&nbsp;</td>
        <td colspan="4" class="grouphead">
        	Notes:&emsp;<span class="smallnote">For your reference only. Not required or printed on any report.</span>
        </td>
    </tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
        <td colspan="3">
        	<textarea name="prod_notes" id="prod_notes" row="2" cols="48" onchange="Changed()"><?php echo $prod_notes;?></textarea>
        </td>
    </tr>

    <tr>
        <td>&nbsp;</td>
        <td colspan="4" class="grouphead">Information Shown on the Web Site</td>
    </tr>
    <tr>
        <td colspan="2">&nbsp;</td>
        <td>Report Name:</td>
        <td colspan="2">
            <input type="text" name="prod_display_name" id="prod_display_name" value="<?php echo $prod_display_name;?>" size="48" onchange="Changed()" />
        </td>
    </tr>    
    <tr>
    	<td colspan="2">&nbsp;</td>
    	<td style="vertical-align:top; padding-top:5px">
    		Description:
    		<span class="smallnote" style="padding-left: 20px; font-size:85%">HTML is allowed.</span>
    	</td>
        <td colspan="2" style="padding-top:5px">
			<textarea name="prod_description" id="prod_description" rows="0" 
				cols="60" onchange="ChangedDesc()"><?php echo $prod_description;?></textarea>
		</td>
    </tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
    	<td style="vertical-align:top; padding-left:20px; padding-top:5px; padding-bottom:20px">
    		As it will appear on ResaleDocPro's site:
    	</td>
        <td colspan="2" id="HTMLDesc" style="vertical-align:top; padding-top:5px; padding-bottom:20px">
        	<?php echo $prod_description;?>
        </td>
    </tr>
    <tr>
	    <td colspan="2">&nbsp;</td>
        <td style="padding-top:5px">Display Order:</td>
        <td colspan="2" style="padding-top:5px">
        	<input type="text" name="prod_display_order" id="prod_display_order" size="1" onchange="Changed()"
        		value="<?php echo $prod_display_order;?>" style="text-align:center" />&nbsp;
                <span class="smallnote">
                	Sort will be by this key, then by product name.
                </span>
        </td>
    </tr>

	<tr>
    	<td>&nbsp;</td>
		<td colspan="4" class="grouphead">Regular Delivery Service &amp; Fees</td>
	</tr>

	<tr>
    	<td colspan="2">&nbsp;</td>
    	<td>Maximum days allowed for Regular delivery:</td>
    	<td colspan="3">
    		<input type="text" name="prod_reg_days" id="prod_reg_days" size="2" 
    			style="text-align:right" value="<?php echo $prod_reg_days;?>" />
    		&emsp;
			<select name="prod_reg_days_type" id="prod_reg_days_type"
				onchange="Changed()">
				<option value="B"<?php if ($prod_reg_days_type == "B") echo ' selected';?>
					>Business Days</option>
				<option value="C"<?php if ($prod_reg_days_type == "C") echo ' selected';?>
					>Calendar Days</option>
			</select>
    	</td>
    </tr>		
    <tr>
    	<td colspan="2">&nbsp;</td>
    	<td style="padding-left:10px; vertical-align:top">If order arrives before:</td>
		<td style="vertical-align:top">
			<input type="text" name="prod_reg_time" id="prod_reg_time" size="2"
				style="text-align:right"
				value="<?php echo date('H:i', strtotime($prod_reg_time));?>"
				onchange="ChangedTime('prod_reg_time')" />
			<span class="smallnote" style="padding-left:10px; vertical-align:middle">
				"Military" Time
			</span>
		</td>
		<td class="smallnote" style="padding-left:5px">
			If there is not a cutoff earlier in the day, enter the time your office closes.<br>
			If you count orders entered after hours as received that day, enter "00:00".
		</td>
	</tr>
    <tr style="vertical-align: top">
        <td>&nbsp;</td>
        <td>&nbsp;</td>
        <td style="vertical-align:top; padding-right:10px">
        	Message explaining Regular service level:<br>
        	<span class="smallnote">
        		<i>Example: "Delivery within 7 business days of receiving payment."</i>
        	</span>
        </td>
        <td colspan="2" style="vertical-align:top">
        	<?php TextAreaCreate("prod_reg_text", $prod_reg_text, 50, "ChangedRegText()");?>
        </td>
    </tr>

    <tr>
   	  	<td colspan="2">&nbsp;</td>
        <td>
        	<b>Pricing:</b>
        	<span class="smallnote" style="padding-left:20px">
            	All price changes must be made by ResaleDocPro.
            </span>
        </td>
        <td colspan="2" style="padding-top:8px">
        	Retail Price:&nbsp;
        	<input type="text" name="prod_retail" id="prod_retail" size="6" 
        		value="<?php echo number_format($prod_retail, 2);?>" 
        		onchange="ChangedAmt('prod_retail')" style="text-align:right" />
        	<span id="shares1">
        		&emsp;ResaleDocPro Share:&nbsp;
            	<input type="text" name="prod_our_share" id="prod_our_share" size="6" 
            		value="<?php echo number_format($prod_our_share, 2);?>" 
            		style="text-align:right" onchange="ChangedAmt('prod_our_share')" />
        	</span>
        	&emsp;Client Share:&nbsp;
            <input type="text" name="prod_cam_share" id="prod_cam_share" size="6" 
            	value="<?php echo number_format($prod_cam_share, 2);?>" 
            	style="text-align:right" onchange="ChangedAmt('prod_cam_share')" />
        </td>
    </tr>

<?php if ($prod != -1) { // Don't show this for new product being added. ?>
	<tr>
    	<td colspan="2">&nbsp;</td>
        <td colspan="3" style="padding-top:5px"><?php
         	if ($spcl_prices == 0) {
         		echo "There are no associations ";
         		$txt = "Add";
         	} else {
         		$txt = "View/Edit";
	        	if ($spcl_prices == 1) echo "There is 1 association "; 
	        	elseif ($spcl_prices == 0) echo "There are no associations ";
	        	else echo "There are " . $spcl_prices . " associations ";
	        } ?>
        	with special pricing for this product.&nbsp;&nbsp;
            <a href="javascript: SubmitIt('spclprices')"><?php echo $txt;?></a>
    	</td>
    </tr>
<?php } ?>
	
	<tr>
    	<td>&nbsp;</td>
		<td colspan="4" class="grouphead">Rush Service &amp; Fees</td>
	</tr>
	<tr>
		<td colspan="2">&nbsp;</td>
		<td>Offer rush service for this report?</td>
        <td colspan="2">
             <input type="radio" name="prod_rush_offer" id="prod_rush_offer" value="Y" onclick="ChangedRush()" <?php if ($prod_rush_offer == "Y") echo "checked ";?>/>Yes  
             <input type="radio" name="prod_rush_offer" id="prod_rush_offer" value="N" onclick="ChangedRush()" <?php if ($prod_rush_offer == "N") echo "checked ";?>/>No  
        </td>
    </tr>
    <tr id="rush1">
        <td colspan="2">&nbsp;</td>
        <td>Additional fee for rush service:</td>
        <td colspan="2"><input type="text" name="prod_rush_upcharge" id="prod_rush_upcharge" size="5" 
        	style="text-align:right"  onchange="ChangedAmt('prod_rush_upcharge')" 
            value="<?php echo number_format($prod_rush_upcharge, 2);?>" /></td>
    </tr>
    <tr id="rush2">
    	<td colspan="2">&nbsp;</td>
    	<td>Maximum days allowed for Rush delivery:</td>
    	<td>
    		<input type="text" name="prod_rush_days" id="prod_rush_days" size="2" 
    			style="text-align:right" onchange="Changed()"
    			value="<?php echo $prod_rush_days;?>" />
    		<span style="padding-left:5px">
    			<select name="prod_rush_days_type" id="prod_rush_days_type"
    				onchange="Changed()">
    				<option value="B"<?php if ($prod_rush_days_type == "B") echo ' selected';?>
    					>Business Days</option>
    				<option value="C"<?php if ($prod_rush_days_type == "C") echo ' selected';?>
    					>Calendar Days</option>
    			</select>
    		</span>
    	</td>
    	<td class="smallnote">
			Enter 0 days for same day delivery, 1 for next day.
    	</td>
    </tr>		
    <tr id="rush3">
    	<td colspan="2">&nbsp;</td>
    	<td style="padding-left:10px; vertical-align:top">
    		If order arrives before:
    	</td>
		<td style="vertical-align:top">
			<input type="text" name="prod_rush_time" id="prod_rush_time" size="2"
				style="text-align:right"
				value="<?php echo date('H:i', strtotime($prod_rush_time));?>"
				onchange="ChangedTime('prod_rush_time')" />
			<span class="smallnote" style="padding-left:10px; vertical-align:middle">
				"Military" Time
			</span>
		</td>
		<td class="smallnote">
			If there is not a cutoff earlier in the day, enter the time your office closes.<br>
			If you count orders entered after hours as received that day, enter "00:00".
		</td>
	</tr>
    <tr id="rush4" style="vertical-align: top">
    	<td colspan="2">&nbsp;</td>
        <td style="vertical-align:top; padding-right:10px">
        	Message explaining rush service level:<br>
        	<span class="smallnote">
        		<i>Example: "Delivery next business day if received before 2:00pm."</i>
        	</span>
        </td>
        <td colspan="2" style="vertical-align:top">
        	<?php TextAreaCreate("prod_rush_text", $prod_rush_text);?>
        </td>
    </tr>

    <tr>
    	<td>&nbsp;</td>
        <td colspan="4" class="grouphead">Operational Settings</td>
    </tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
    	<td style="vertical-align:top; padding-top:5px">
    		Offer this report for:
    	</td>
    	<td style="vertical-align:top; padding-top:5px; padding-left:5px">
			<input type="checkbox" name="all_ca_types" id="all_ca_types"
				onclick="ChangedAllCATypes()" />&nbsp;All association types.
		</td>
	</tr>
	<tr id="catypesRow">
		<td colspan="3" style="height: 25px"></td>
    	<td colspan="2" style="height: 25px">
    		<table style="border-style:none">
    			<tr>
    			<?php
		    		$items = 0;
		    		$totl = count($aryCATypes);
					foreach($aryCATypes as $k => $a) { 
						$v = $a[0];
						$t = $a[1]; 
				?>
					<td style="padding-left:20px">
						<input type="checkbox" name="ca_type_ck" id="ca_type_ck"
							<?php if(stripos($prod_ca_types, $v) !== false) echo ' checked ';?> 
							onclick="ChangedCAType()" 
							value="<?php echo $v;?>" />&nbsp;<?php echo $t;?>
					</td><?php
						$items++;
						if ($items > 1 && $items < $totl) { 
							$items = 0;
							echo '</tr><tr>';
						} 
					} // end of foreach ?>
				</tr>
			</table>
    	</td>
    </tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
    	<td style="padding-bottom:5px; padding-top:10px">
        	This report may be ordered by:
        </td>
        <td colspan="2" style="padding-bottom:5px; padding-top:10px">
			<table style="width:100%; border-style:none">
				<tr>
					<td style="width:25%">
						<input type="checkbox" name="availableto" id="availableto" value="Anyone"
							<?php if (stripos($prod_avail_to, "Anyone") !== false) echo "checked ";?>
							onclick="ChangedAvailableTo('Anyone')" />&nbsp;Anyone
					</td>
					<td style="text-align:center">
						<input type="checkbox" name="availableto" id="availableto" value="Management Only"
							<?php if (stripos($prod_avail_to, "Management Only") !== false) echo "checked ";?>
							onclick ="ChangedAvailableTo('Management Only')" />&nbsp;Management Only
					</td>
					<td style="width:25%; text-align:right">
						<input type="checkbox" name="availableto" id="availableto" value="No One"
							<?php if (stripos($prod_avail_to, "No One") !== false) echo "checked ";?>
							onclick="ChangedAvailableTo('No One')" />&nbsp;No One
					</td>
				</tr>
			</table>
		</td>
	</tr>
	<tr>
		<td>&nbsp;</td>
		<td colspan="2" class="smallnote" style="vertical-align:top; text-align:center; 
				padding-top:10px; padding-bottom:10px">
			Select one of the above<br><u>or</u><br>one or more of these:
		</td>
		<td colspan="2" style="padding-bottom:10px">
			<table style="width:100%; border-style:none">
				<tr>
					<td style="width:4%">&nbsp;</td>
					<td style="width:45%; padding-right:8px">
						<input type="checkbox" name="availableto" id="availableto" value="Attorney"
							<?php if (stripos($prod_avail_to, "Attorney") !== false) echo "checked ";?>
						 	onclick="ChangedAvailableTo('Attorney')" />&nbsp;Attorney
					</td>
					<td style="width:45%">
						<input type="checkbox" name="availableto" id="availableto" value="Escrow / Title Company" 
							<?php if (stripos($prod_avail_to, "Escrow / Title Company") !== false) echo "checked ";?>
							onclick="ChangedAvailableTo('Escrow / Title Company')" />&nbsp;Escrow / Title Company
					</td>
				</tr>
				<tr>
					<td style="width:4%">&nbsp;</td>
					<td style="width:45%; padding-right:8px">
						<input type="checkbox" name="availableto" id="availableto" value="Homeowner"
							<?php if (stripos($prod_avail_to, "Homeowner") !== false) echo "checked ";?>
						 	onclick="ChangedAvailableTo('Homeowner')" />&nbsp;Homeowner
					</td>
					<td style="width:45%">
						<input type="checkbox" name="availableto" id="availableto" value="Investor" 
							<?php if (stripos($prod_avail_to, "Investor") !== false) echo "checked ";?>
							onclick="ChangedAvailableTo('Investor')" />&nbsp;Investor
					</td>
				</tr>
				<tr>
					<td style="width:4%">&nbsp;</td>
					<td style="width:45%; padding-right:8px">
						<input type="checkbox" name="availableto" id="availableto" value="Lender"
							<?php if (stripos($prod_avail_to, "Lender") !== false) echo "checked ";?>
							onclick="ChangedAvailableTo('Lender')" />&nbsp;Lender
					</td>
					<td style="width:45%">
						<input type="checkbox" name="availableto" id="availableto" value="Prospective Buyer"
							<?php if (stripos($prod_avail_to, "Prospective Buyer") !== false) echo "checked ";?>
							onclick="ChangedAvailableTo('Prospective Buyer')" />&nbsp;Prospective Buyer
					</td>
				</tr>
				<tr>
					<td style="width:4%">&nbsp;</td>
					<td colspan="2">
						<input type="checkbox" name="availableto" id="availableto" 
							<?php if (stripos($prod_avail_to, "Real Estate Professional") !== false) 
								echo "checked ";?> value="Real Estate Professional" 
							onclick="ChangedAvailableTo('Real Estate Professional')" />&nbsp;Real Estate Professional
					</td>
				</tr>
			</table>       	
		</td>
    </tr>
    
    <tr>
    	<td colspan="2">&nbsp;</td>
    	<td colspan="3">
        	<table style="width: auto; border-style: none; border-spacing: 0px; padding-top:4px">
    			<tr>
			    	<td style="height:30px; vertical-align:top">
			    		Buyer Information:
			    		<span class="smallnote" style="padding-right:30px; float:right; vertical-align:top">
			        		Applies only to property transfers.
			        	</span>
			    	</td>
			        <td colspan="2" style="height:30px; vertical-align:top">
			            <select name="prod_buyer_info" id="prod_buyer_info" 
			            	onchange="ChangedBuyer()" ><?php
			            	$ary = array();
							$ary["N"] = "Do not request the Buyers' information.";
							$ary["Y"] = "Request, but don't require, the Buyers' information.";
							$ary["R"] = "Require entry of, at least, the Buyer's name.";
							$ary["E"] = "Require entry of the Buyer's name & email.";
							$ary["P"] = "Require entry of the Buyer's name, phone & email.";
							OptionsFromArray2($ary, $prod_buyer_info); ?>
			          </select>
			          <span id="agentCol" style="padding-left:25px; vertical-align:top">
			          	Allow Agent?&nbsp;
                        <input type="radio" name="prod_buyer_agent_allow" id="prod_buyer_agent_allow" 
                        	value="Y"<?php if ($prod_buyer_agent_allow == "Y") echo ' checked';?>                          							onclick="Changed()" />Yes&nbsp;
                        <input type="radio" name="prod_buyer_agent_allow" id="prod_buyer_agent_allow" 
                        	value="N"<?php if ($prod_buyer_agent_allow == "N") echo ' checked';?>                          							onclick="Changed()" />No
			          </span>
			        </td>
          		</tr>
    
			    <tr>
			    	<td style="height:30px; vertical-align:top">
			    		Seller Name:
			    		<span class="smallnote" style="padding-right:30px; float:right; vertical-align:top">
			        		Applies only to property transfers.
			        	</span>
			    	</td>
			        <td colspan="2" style="height:30px; vertical-align:top">
			            <select name="prod_seller_info" id="prod_seller_info" onchange="Changed()" ><?php
			            	$ary = array();
							$ary["N"] = "Do not request the Seller's name.";
							$ary["Y"] = "Request, but don't require, the Seller's name.";
							$ary["R"] = "Require entry of the Seller's name.";
							OptionsFromArray2($ary, $prod_seller_info); ?>
			          </select>
			       </td>
			    </tr>
			
  				<tr>
			    	<td style="height:30px; vertical-align:top">Closing Date:&nbsp;</td>
			        <td style="height:30px; vertical-align:top">
			            <select name="prod_closing_date" id="prod_closing_date" onchange="Changed()" ><?php
			            	$ary = array();
							$ary["N"] = "Do not request the anticipated closing date.";
							$ary["Y"] = "Request, but don't require, the closing date.";
							$ary["R"] = "Require entry of the anticipated closing date.";
							OptionsFromArray2($ary, $prod_closing_date); ?>
			            </select>
			        </td>
			    </tr>
    
			   	<tr>
			    	<td style="height:30px; vertical-align:top">Escrow/Loan #:&nbsp;</td>
			        <td style="height:30px; vertical-align:top">
			            <select name="prod_escrow_number" id="prod_escrow_number" onchange="Changed()" ><?php
			            	$ary = array();
							$ary["N"] = "Do not request the escrow/loan number.";
							$ary["Y"] = "Request, but don't require, the escrow/loan number.";
							$ary["R"] = "Require entry of the escrow/loan number.";
							OptionsFromArray2($ary, $prod_escrow_number); ?>
			            </select>
			        </td>
			    </tr>
                <tr>
                    <td style="vertical-align:top; height:30px;">
                    	Allow this report to be ordered for a blocked home?
                    </td>
                    <td style="height:30px; vertical-align:top">
                        <input type="radio" name="prod_blocked_allow" id="prod_blocked_allow" value="Y" 
                        	onclick="Changed()"<?php if ($prod_blocked_allow == "Y") echo ' checked';?>  />Yes&nbsp;
                        <input type="radio" name="prod_blocked_allow" id="prod_blocked_allow" value="N" 
                        	onclick="Changed()"<?php if ($prod_blocked_allow == "N") echo ' checked';?>  />No
                    </td>
                </tr>
       
            	<tr>
                	<td style="vertical-align:top; height:30px">
                		Show owner balance information on this Report?&nbsp;</td>
                    <td  style="vertical-align:top; height:30px">
                        <input type="radio" name="prod_owner_balances" id="prod_owner_balances" value="Y" 
                            onclick="Changed()"<?php if ($prod_owner_balances == "Y") echo ' checked';?> />Yes&nbsp;
                        <input type="radio" name="prod_owner_balances" id="prod_owner_balances" value="N" 
                            onclick="Changed()"<?php if ($prod_owner_balances == "N") echo ' checked';?> />No
                    </td>
                </tr>
                <tr>
                    <td style="vertical-align:top; height:30px">
                    	Show advance payments due from buyer on this Report?</td>
                    <td style="vertical-align:top; height:30px">
                        <input type="radio" name="prod_advance_pmts" id="prod_advance_pmts" value="Y" 
                            onclick="Changed()"<?php if ($prod_advance_pmts == "Y") echo ' checked';?> />Yes&nbsp;
                        <input type="radio" name="prod_advance_pmts" id="prod_advance_pmts" value="N" 
                            onclick="Changed()"<?php if ($prod_advance_pmts == "N") echo ' checked';?> />No
                    </td>
					<td class="smallnote" style="height:30px; padding-left:20px">
			          	If association setting allows doing so.
					</td>
                    
                </tr>
                <tr>
                    <td style="vertical-align:top; height:30px">
                    	Show closing/settlement information on this Report?&nbsp;
                    </td>
                    <td style="vertical-align: top">
                        <input type="radio" name="prod_closing_info" id="prod_closing_info" value="Y" 
                            onclick="ChangedBals()"<?php if ($prod_closing_info == "Y") echo ' checked';?> />Yes&nbsp;
                        <input type="radio" name="prod_closing_info" id="prod_closing_info" value="N" 
                            onclick="ChangedBals()"<?php if ($prod_closing_info == "N") echo ' checked';?> />No&nbsp;
                        <input type="radio" name="prod_closing_info" id="prod_closing_info" value="A" 
                            onclick="ChangedBals()"<?php if ($prod_closing_info == "A") echo ' checked';?> />(n/a)
                    </td>
					<td class="smallnote" style="height:30px; padding-left:20px">
			          	Funds due to association and/or management.                
					</td>
				</tr>
                <tr>
        			<td style="height: 45px; vertical-align: top">
                    	Text on report saying how long information is valid.<br>&emsp;
                        <span class="smallnote">
                        	Examples: 'for 30 days', 'until end of current month'.
                        </span>
        			</td>
        			<td colspan="2" style="vertical-align: top"><span style="font-size: smaller">
                    	<i>"The information in this report may be considered valid</i></span><br>
        				<input type="text" name="prod_valid_info_text" id="prod_valid_info_text" size="50"
                        style="font-style:italic; font-weight:bold" 
                        onchange="Changed()" value="<?php echo $prod_valid_info_text;?>" />
                    </td>
                </tr>
                <tr>
                    <td style="height:30px; padding-right:15px">
                    	Days after delivery this Report will be available for downloading.&nbsp;
                    </td>
                    <td>
                        <input type="text" name="prod_download_days" id="prod_download_days" 
                        value="<?php echo $prod_download_days;?>" onchange="ChangedDloadDays('prod_download_days')" 
                        style="text-align:center" size="2" />
                    </td>
                </tr>
                <tr>
                    <td style="height: 30px; padding-right:15px">
                    	Compute the download time from the first delivery of the order&nbsp;<br>or from the most recent delivery?
                    </td>
                    <td>
                    	<select name="prod_download_base" id="prod_download_base" onchange="Changed()" ><?php
						if (!$prod_download_base > '') { ?>
                        	<option value="" selected>(Select)</option><?php
						} ?>
                            <option value="F"<?php if ($prod_download_base == "F") echo ' selected';?>>First Delivery</option>
                            <option value="L"<?php if ($prod_download_base == "L") echo ' selected';?>>Most Recent Delivery</option>
                        </select>    
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    <tr>
    	<td>&nbsp;</td>
        <td colspan="3" class="grouphead">Inspections</td>
    </tr>
    <tr id="inspNo">
    	<td colspan="2">&nbsp;</td>
    	<td colspan="2" class="smallnote">Your company does not offer inspections.</td>
    </tr>
    <tr id="inspYes"><td colspan="2">&nbsp;</td>
    	<td colspan="3">
            <select name="prod_inspections_enable" id="prod_inspections_enable" onchange="ChangedInsp()" ><?php
                $ary = array();
                $ary["N"] = "Do not offer or include an Inspection.";
                $ary["Y"] = "Offer an Inspection for an additional fee.";
                $ary["R"] = "Require an Inspection for an additional fee.";
                $ary["I"] = "Include the Inspection in the cost of this Report.";
                OptionsFromArray2($ary, $prod_inspections_enable); ?>
            </select>
        </td>
    </tr>
    <tr id="inspYes2">
    	<td colspan="2">&nbsp;</td>
    	<td colspan="3" class="smallnote" style="text-align: center">
    		An inspection will not be required if one has been ordered for the same home/unit in the last <?php echo $cam_inspections_days;?> days.
        </td>
    </tr>
    
    <tr>
    	<td>&nbsp;</td>
        <td colspan="4" class="grouphead">
        	Updates
        	<span id="noupdates" style="padding-left:25px; font-size:80%; font-weight:normal">&nbsp;</span>
        </td>
    </tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
    	<td colspan="3">
    		<table>
			    <tr>
			    	<td>
			    	    Offer Updates for this report?&nbsp;&nbsp;
			    	</td>
			    	<td>
			       		<input type="radio" name="prod_update_offer" id="prod_update_offer" value="Y"
			       			onclick="ChangedUpdateCk()" <?php if ($prod_update_offer == "Y") echo "checked ";?> />Yes&nbsp;
			       		<input type="radio" name="prod_update_offer" id="prod_update_offer" value="N"
			       			onclick="ChangedUpdateCk()" <?php if ($prod_update_offer != "Y") echo "checked ";?> />No
			        </td>
			    </tr>
			    <tr id="updates1">
			      	<td>
			            Days after first delivery during which an Update can be ordered.&nbsp;
			        </td>
			        <td>
			            <input type="text" name="prod_update_days" id="prod_update_days" size="2" value="<?php echo $prod_update_days;?>" onchange="ChangedUpdateDays()" style="text-align:center" />
			        </td>
			    </tr>
			    <tr id="updates2">
			        <td>Update Price:</td>
			        <td>
			        	<input type="text" name="prod_update_retail" id="prod_update_retail" size="6" value="<?php echo number_format($prod_update_retail, 2);?>" style="text-align:right" onchange="ChangedAmt('prod_update_retail')" />
					<td class="smallnote" style="height:30px">
			            	(Price changes must be made by ResaleDocPro.)
			        </td>
			    </tr>
			    <tr id="shares2">
			        <td>ResaleDocPro Share:&nbsp;</td>
			        <td>
			            <input type="text" name="prod_update_us" id="prod_update_us" size="6" 
			            	value="<?php echo number_format($prod_update_us, 2);?>" 
			            	style="text-align:right" onchange="ChangedAmt('prod_update_us')" />
			        </td>
			    </tr>
			    <tr id="shares2a">
			    	<td>CAM Share:&nbsp;</td>
			    	<td>
			            <input type="text" name="prod_update_cam" id="prod_update_cam" size="6" 
			            	value="<?php echo number_format($prod_update_cam, 2);?>" 
			            	style="text-align:right" onchange="ChangedAmt('prod_update_cam')" />
			        </td>
			    </tr>
			</table>
		</td>
	</tr>
    <tr>
    	<td>&nbsp;</td>
        <td colspan="3" class="grouphead">
        	Payment Methods &amp; Fees
        	<span class="smallnote" style="padding-left:25px">Fees are set on the Client page.</span>
        </td>
    </tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
        <td colspan="3">
        	<table style="border-style: none; border-spacing: 1px; padding: 1px">
            	<tr>
                	<td style="width: 100px"><span style="font-size: smaller"><b>Method</b></span></td>
                    <td style="width: 100px; text-align: right">
                    	<span style="font-size: smaller"><b>Fee for Using</b></span>
                    </td>
                    <td style="width: 10px">&nbsp;</td>
                    <td style="width: 110px; text-align: center">
                    	<span style="font-size: smaller"><b>Allow Internally</b></span>
                    </td>
                    <td style="width: 110px; text-align: center">
                    	<span style="font-size: smaller"><b>Allow for Public</b></span>
                    </td>
                    <td style="width: 110px; text-align: center">
                    	<span style="font-size: smaller"><b>Default</b></span>
                    </td>
                </tr>
                <tr>
                	<td>At Closing</td>
                    <td style="text-align: right">
                    	<?php echo number_format($cam_upcharge_closing, 2);?>
                    </td>
                    <td>&nbsp;</td>
					<td style="text-align: center">
                    	<input type="checkbox" name="eAtClosing" id="eAtClosing" onclick="Changed()" 
                    		<?php if ($eAtClosing == "Y") echo 'checked ';?> />
                    </td>
					<td style="text-align: center">
                    	<input type="checkbox" name="pAtClosing" id="pAtClosing" 
                        	<?php if ($pAtClosing == "Y") echo 'checked ';?> 
                        	onclick="ChangedPublic('AtClosing')" />
                    </td>
                    <td style="text-align: center">
                    	<input type="checkbox" name="dAtClosing" id="dAtClosing"
	                    	<?php if ($prod_default_pmt_method == "At Closing") echo ' checked';?>
	                    	onclick="ChangedPmtDefault('dAtClosing')"  />
                    </td>
                </tr>
                <tr>
                	<td>Cash</td>
                    <td style="text-align: right">
                    	<?php echo number_format($cam_upcharge_cash, 2);?>
                    </td>
                    <td>&nbsp;</td>
					<td style="text-align: center">
                    	<input type="checkbox" name="eCash" id="eCash" onclick="Changed()" 
                    		<?php if ($eCash == "Y") echo 'checked ';?> />
                    </td>
					<td style="text-align: center">
                    	<input type="checkbox" name="pCash" id="pCash" onclick="ChangedPublic('Cash')" 
                    		<?php if ($pCash == "Y") echo 'checked ';?> />
                    </td>
                    <td style="text-align: center">
                    	<input type="checkbox" name="dCash" id="dCash" onclick="ChangedPmtDefault('dCash')" 
                    		<?php if ($prod_default_pmt_method == "Cash") echo ' checked';?>  />
                    </td>
                </tr>
                <tr>
                	<td>Check</td>
                    <td style="text-align: right">
                    	<?php echo number_format($cam_upcharge_check, 2);?>
                    </td>
                    <td>&nbsp;</td>
					<td style="text-align: center">
                    	<input type="checkbox" name="eCheck" id="eCheck" onclick="Changed()" 
                    		<?php if ($eCheck == "Y") echo 'checked ';?> />
                    </td>
					<td style="text-align: center">
                    	<input type="checkbox" name="pCheck" id="pCheck" onclick="ChangedPublic('Check')" 
                    		<?php if ($pCheck == "Y") echo 'checked ';?> />
                    </td>
                    <td style="text-align: center">
                    	<input type="checkbox" name="dCheck" id="dCheck"
                    		onclick="ChangedPmtDefault('dCheck')"
                    		<?php if ($prod_default_pmt_method == "Check") echo ' checked';?>  />
                    </td>
                </tr>
                <tr>
                	<td>Credit Card</td>
                    <td style="text-align: right"><?php 
						if ($cam_convenience_fee == "Y") echo "(calculated)";
						else echo "(no fee)";?>
                    </td>
                    <td>&nbsp;</td>
					<td style="text-align: center">
                    	<input type="checkbox" name="eCreditCard" id="eCreditCard" onclick="Changed()" 
                    		<?php if ($eCreditCard == "Y") echo 'checked ';?> />
                    </td>
					<td style="text-align: center">
                    	<input type="checkbox" name="pCreditCard" id="pCreditCard" 
                    		onclick="ChangedPublic('CreditCard')" 
                    		<?php if ($pCreditCard == "Y") echo 'checked ';?> />
                    </td>
                    <td style="text-align: center">
                    	<input type="checkbox" name="dCreditCard" id="dCreditCard" 
                    		onclick="ChangedPmtDefault('dCreditCard')"
                    		<?php if ($prod_default_pmt_method == "Credit Card") echo ' checked';?>  />
                    </td>
                </tr>
                <tr>
                	<td>Money Order</td>
                    <td style="text-align: right">
                    	<?php echo number_format($cam_upcharge_moneyorder, 2);?>
                    </td>
                    <td>&nbsp;</td>
					<td style="text-align: center">
                    	<input type="checkbox" name="eMoneyOrder" id="eMoneyOrder" onclick="Changed()" 
                    		<?php if ($eMoneyOrder == "Y") echo 'checked ';?> />
                    </td>
					<td style="text-align: center">
                    	<input type="checkbox" name="pMoneyOrder" id="pMoneyOrder" 
                        	onclick="ChangedPublic('MoneyOrder')" 
                        	<?php if ($pMoneyOrder == "Y") echo 'checked ';?> />
                    </td>
                    <td style="text-align: center">
                    	<input type="checkbox" name="dMoneyOrder" id="dMoneyOrder" 
                    		onclick="ChangedPmtDefault('dMoneyOrder')"
                    		<?php if ($prod_default_pmt_method == "Money Order") echo ' checked';?>  />
                    </td>
                </tr>
            </table>
        </td>
    </tr>

    <tr>
    	<td>&nbsp;</td>
        <td colspan="3" class="grouphead">Hardcopy</td>
    </tr>
    <tr id="noHardcopy">
    	<td colspan="2">&nbsp;</td>
    	<td colspan="3" class="smallnote">
        	Your company does not offer hardcopy output.&emsp;(ResaleDocPro can change this setting for you.)
        </td>
    </tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
		<td>Offer Hardcopy output for this report?</td>
        <td colspan="2">
        	<input type="radio" name="prod_hardcopy_offer" id="prod_hardcopy_offer" value="Y"<?php
				if ($prod_hardcopy_offer != "N") echo ' checked';?> onclick="ChangedHardcopy()" />Yes&nbsp;
        	<input type="radio" name="prod_hardcopy_offer" id="prod_hardcopy_offer" value="N"<?php
				if ($prod_hardcopy_offer == "N") echo ' checked';?> onclick="ChangedHardcopy()" />No
        </td>    
    </tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
        <td>Printing Fee:</td>
        <td colspan="2">
        	<input type="text" name="prod_printing_charge" id="prod_printing_charge" size="6" value="<?php echo number_format($prod_printing_charge, 2);?>" onchange="ChangedAmt('prod_printing_charge')" style="text-align:right" />&nbsp;&nbsp;
        	Handling Fee:
        	<input type="text" name="prod_handling_charge" id="prod_handling_charge" size="6" value="<?php echo number_format($prod_handling_charge, 2);?>" onchange="ChangedAmt('prod_handling_charge')" style="text-align:right" />
		</td>
    </tr>            
    
    <tr>
    	<td>&nbsp;</td>
        <td colspan="4" class="grouphead">Shipping Methods &amp; Fees</td>
    </tr>
    <tr id="noShipping">
    	<td colspan="2">&nbsp;</td>
    	<td colspan="3" class="smallnote">
    		Shipping does not apply because hardcopy is not offered.</span>
        </td>
    </tr>
    <tr>
    	<td colspan="2">&nbsp;</td>
        <td colspan="3">
            <table style="border-style: none; border-spacing: 1px; padding: 1px">
            	<tr>
                	<td style="width: 100px"><span style="font-size: smaller"><b>Method</b></span></td>
                    <td style="width: 100px; text-align: right"><span style="font-size: smaller"><b>Fee Amount</b></span></td>
                </tr>
                <tr>
                	<td>Priority Mail</td>
                    <td style="text-align: right"><?php
						if (strpos(" " . $cam_ship_methods, "Priority Mail") > 0) {  ?>
                        	<input type="text" name="prod_ship_priority" id="prod_ship_priority" size="6" value="<?php echo number_format($prod_ship_priority, 2);?>" onchange="ChangedAmt('prod_ship_priority')" style="text-align:right" />
<?php					} else {	
							echo '(not offered)';	?>
                            <input type="hidden" name="prod_ship_priority" id="prod_ship_priority" value="<?php echo $prod_ship_priority;?>" />
<?php					}	?>                            
                    </td>
                </tr>
                <tr>
                	<td>Express Mail</td>
                    <td style="text-align: right"><?php
						if (strpos(" " . $cam_ship_methods, "Express Mail") > 0) {  ?>
                        	<input type="text" name="prod_ship_express" id="prod_ship_express" size="6" value="<?php echo number_format($prod_ship_express, 2);?>" onchange="ChangedAmt('prod_ship_express')" style="text-align:right" />
<?php					} else {	
							echo '(not offered)';	?>
                            <input type="hidden" name="prod_ship_express" id="prod_ship_express" value="<?php echo $prod_ship_express;?>" />
<?php					}	?>                            
                    </td>
                </tr>
                <tr>
                	<td>2nd Day Air</td>
                    <td style="text-align: right"><?php
						if (strpos(" " . $cam_ship_methods, "2nd Day Air") > 0) {  ?>
                        	<input type="text" name="prod_ship_2nd_day" id="prod_ship_2nd_day" size="6" value="<?php echo number_format($prod_ship_2nd_day, 2);?>" onchange="ChangedAmt('prod_ship_2nd_day')" style="text-align:right" />
<?php					} else {	
							echo '(not offered)';	?>
                            <input type="hidden" name="prod_ship_2nd_day" id="prod_ship_2nd_day" value="<?php echo $prod_ship_2nd_day;?>" />
<?php					}	?>                            
                    </td>
                </tr>
                <tr>
                	<td>Next Day Air</td>
                    <td style="text-align: right"><?php
						if (strpos(" " . $cam_ship_methods, "Next Day Air") > 0) {  ?>
                        	<input type="text" name="prod_ship_next_day" id="prod_ship_next_day" size="6" value="<?php echo number_format($prod_ship_next_day, 2);?>" onchange="ChangedAmt('prod_ship_next_day')" style="text-align:right" />
<?php					} else {	
							echo '(not offered)';	?>
                            <input type="hidden" name="prod_ship_next_day" id="prod_ship_next_day" value="<?php echo $prod_ship_next_day;?>" />
<?php					}	?>                            
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
<br>    

<table style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
    <tr>
    	<td style="width: 50%; text-align: center">
    		<input type="button" name="cmdSave" id="cmdSave" value="Save" onclick="SubmitIt('save')"/>
        </td>
        <td style="width: 50%; text-align: center">
            <input type="button" name="cmdCancel" id="cmdCancel" value="Back" onclick="AskCancel()" />
    	</td>
    </tr>
    <tr><td colspan="2" style="height: 20px">&nbsp;</td></tr>
</table> 

</form>

<script type="text/javascript">
<!--hide
	ctlChanged = false;
	var ut = "<?php echo $ut;?>";
	
	var test = RadioGet(document.adiProductInfo["prod_update_offer"]);
	if (test == "N") {
		document.getElementById("updates1").style.display = "none";
		document.getElementById("updates2").style.display = "none";
		document.getElementById("shares2").style.display = "none";
		document.getElementById("shares2a").style.display = "none";
	}
	
	var typ = document.getElementById("prod_adden_include").value;
	if (typ == "N") {
		SelectItemSetText(document.adiProductInfo['prod_adden_id'], "-1", "(n/a)")
		document.getElementById("addenRow").style.display = "none";
		document.getElementById("addenSQL").style.display = "none";
	} else {
		SelectItemSetText(document.adiProductInfo['prod_adden_id'], "-1", "(Select)")
		if (typ == "A" && ut == "System Admin") {
			// leave alone
		} else {
			document.getElementById("addenSQL").style.display = "none";
		}
	}
	
// Hardcopy	
	var camH = "<?php echo $cam_print_who;?>";
	var prodH = "<?php echo $prod_hardcopy_offer;?>";
	if (camH == "N" || prodH == "N") {
		prnt = "<?php echo number_format($prod_printing_charge, 2);?>";
		hndl = "<?php echo number_format($prod_handling_charge, 2);?>";
		if (!(prodH == "N") || !(prnt == "0.00") || !(hndl == "0.00")) {
			OptionSet(document.adiProductInfo['prod_hardcopy_offer'], "N");
			prodH = "N";
			document.getElementById('prod_hardcopy_offer').value = "N"; 
			document.getElementById('prod_printing_charge').value = "0.00";
			document.getElementById('prod_handling_charge').value = "0.00";
			ctlChanged = true;
			alert("Hardcopy options have been changed.");
		}
		
		ship1 = "<?php echo number_format($prod_ship_priority, 2);?>";
		ship2 = "<?php echo number_format($prod_ship_express, 2);?>";
		ship3 = "<?php echo number_format($prod_ship_2nd_day, 2);?>";
		ship4 = "<?php echo number_format($prod_ship_next_day, 2);?>";
		if (!(ship1 == "0.00") || !(ship2 == "0.00") || !(ship3 == "0.00") || !(ship4 == "0.00")) {
			document.getElementById('prod_ship_priority').value = "0.00";
			document.getElementById('prod_ship_express').value = "0.00";
			document.getElementById('prod_ship_2nd_day').value = "0.00";
			document.getElementById('prod_ship_next_day').value = "0.00";
			ctlChanged = true;
		}
	}
	
	if (camH == "N") {
		DisableAll(document.adiProductInfo['prod_hardcopy_offer'], "N", "N");
	} else {
		document.getElementById("noHardcopy").style.display = "none";
	}
	
	if (prodH == "N") {
		document.getElementById('prod_printing_charge').disabled = true;
		document.getElementById('prod_handling_charge').disabled = true;
		if (document.getElementById('prod_ship_priority').type == "text")
			document.getElementById('prod_ship_priority').disabled = true;
		if (document.getElementById('prod_ship_express').type == "text")
			document.getElementById('prod_ship_express').disabled = true;
		if (document.getElementById('prod_ship_2nd_day').type == "text")
			document.getElementById('prod_ship_2nd_day').disabled = true;
		if (document.getElementById('prod_ship_next_day').type == "text")
			document.getElementById('prod_ship_next_day').disabled = true;
	} else {
		document.getElementById('noShipping').style.display = "none";
	}
	
// Inspections	
	var camI = "<?php echo $cam_inspections_enable;?>";
	var prodI = "<?php echo $prod_inspections_enable;?>";
	if (camI == "N") {
		document.getElementById("inspYes").style.display = "none";
		document.getElementById("inspYes2").style.display = "none";
	} else {
		document.getElementById("inspNo").style.display = "none";
		if (!(prodI == "R")) {
			document.getElementById("inspYes2").style.display = "none";
		}
	}
	
	var type = "<?php echo $prod_type;?>";
	var bals = RadioGet(document.adiProductInfo['prod_closing_info']);

/*
	if (!(ut == "System Admin")) {
		if (type == "Disclosure" || type == "Lender") {
			document.getElementById('privacymsg').style.display = "";
		} else {
			document.getElementById('privacymsg').style.display = "none";
		}
	}
*/	
	if (type == "CADocs" || type == "Occupancy" || type == "CAInfo") {
		// Don't allow addendums
		var tst = document.getElementById('prod_adden_include').value;
		if (!(tst == "N")) {
			document.getElementById('prod_adden_include').value = "N";
			document.getElementById('prod_adden_id').value = -1;
			document.getElementById('prod_adden_sql').value = '';
			ctlChanged = true;
		}
		// Force n/a for owner balances.
		var tst = RadioGet(document.adiProductInfo['prod_closing_info']);
		if (!(tst == "A")) {
//			alert("prod_closing_info (A): " + tst);
			OptionSet(document.adiProductInfo['prod_closing_info'], "A");
			ctlChanged = true;
		}
		var tst = RadioGet(document.adiProductInfo['prod_owner_balances']);
		if (!(tst == "N")) {
//			alert("prod_owner_balances (N): " + tst);
			OptionSet(document.adiProductInfo['prod_owner_balances'], "N");
			ctlChanged = true;
		}
		var tst = RadioGet(document.adiProductInfo['prod_advance_pmts']);
		if (!(tst == "N")) {
//			alert("prod_advance_pmts (N): " + tst);
			OptionSet(document.adiProductInfo['prod_advance_pmts'], "N");
			ctlChanged = true;
		}
		var tst = document.getElementById('prod_buyer_info').value;
		if (!(tst == "N")) {
//			alert("prod_buyer_info (N): " + tst);
			document.getElementById('prod_buyer_info').value = "N";
			ctlChanged = true;	
		}
		var tst = document.getElementById('prod_seller_info').value;
		if (!(tst == "N")) {
//			alert("prod_seller_info (N): " + tst);
			document.getElementById('prod_seller_info').value = "N";
			ctlChanged = true;	
		}
		var tst = document.getElementById('prod_closing_date').value;
		if (!(tst == "N")) {
//			alert("prod_closing_date (N): " + tst);
			document.getElementById('prod_closing_date').value = "N";
			ctlChanged = true;	
		}
		var tst = document.getElementById('prod_escrow_number').value;
		if (!(tst == "N")) {
//			alert("prod_escrow_number (N): " + tst);
			document.getElementById('prod_escrow_number').value = "N";
			ctlChanged = true;	
		}
		var tst = RadioGet(document.adiProductInfo['prod_blocked_allow']);
		if (!(tst == "Y")) {
			OptionSet(document.adiProductInfo['prod_blocked_allow'], "Y");
			ctlChanged = true;
		}		
		if (document.getElementById('eAtClosing').checked) {
			document.getElementById('eAtClosing').checked = false;
			ctlChanged = true;
		}
		if (document.getElementById('pAtClosing').checked) {
			document.getElementById('pAtClosing').checked = false;
			ctlChanged = true;
		}
		if (document.getElementById('dAtClosing').checked) {
			document.getElementById('dAtClosing').checked = false;
			ctlChanged = true;
		}
		document.getElementById('prod_adden_include').disabled = true;
		document.getElementById("addenRow").style.display = "none";
		document.getElementById("addenSQL").style.display = "none";
		document.getElementById('prod_buyer_info').disabled = true;
		document.getElementById('prod_closing_date').disabled = true;
		document.getElementById('prod_escrow_number').disabled = true;
		document.getElementById('prod_seller_info').disabled = true;
		DisableAll(document.adiProductInfo['prod_closing_info'], "A");
		DisableAll(document.adiProductInfo['prod_owner_balances'],"N");
		DisableAll(document.adiProductInfo['prod_advance_pmts'],"N");
		DisableAll(document.adiProductInfo['prod_blocked_allow']);
		document.getElementById('eAtClosing').disabled = true;
		document.getElementById('pAtClosing').disabled = true;			
		document.getElementById('dAtClosing').disabled = true;
		
		if (type == "Occupancy" || type == "CAInfo") {
			var tst = RadioGet(document.adiProductInfo['prod_rush_offer']);
			if (!(tst == "N")) {
				RadioSet(document.adiProductInfo['prod_rush_offer'], "N");
				ctlChanged = true;
			}
			var tst = document.getElementById('prod_inspections_enable').value;
			if (!(tst == "N")) {
				document.getElementById('prod_inspections_enable').value = "N";
				ctlChanged = true;	
			}
			var tst = RadioGet(document.adiProductInfo['prod_update_offer']);
			if (!(tst == "N")) {
				RadioSet(document.adiProductInfo['prod_update_offer'], "N");
				document.getElementById("prod_update_days").value = 0;
				document.getElementById("prod_update_retail").value = "0.00";
				document.getElementById("prod_update_us").value = "0.00";
				document.getElementById("prod_update_cam").value = "0.00";
				ctlChanged = true;
			}
			var tst = RadioGet(document.adiProductInfo['prod_hardcopy_offer']);
			if (!(tst == "N")) {
				RadioSet(document.adiProductInfo['prod_hardcopy_offer'], "N");
				ctlChanged = true;
				document.getElementById('noShipping').style.display = "";
				document.getElementById('prod_printing_charge').value = "0.00";
				document.getElementById('prod_handling_charge').value = "0.00";
				document.getElementById('prod_ship_priority').value = "0.00";
				document.getElementById('prod_ship_express').value = "0.00";
				document.getElementById('prod_ship_2nd_day').value = "0.00";
				document.getElementById('prod_ship_next_day').value = "0.00";
			}
			
			DisableAll(document.adiProductInfo['prod_rush_offer']);
			document.getElementById("rush1").style.display = "none";
			document.getElementById("rush2").style.display = "none";
			document.getElementById('prod_inspections_enable').disabled = true;
			DisableAll(document.adiProductInfo['prod_update_offer']);
			document.getElementById("updates1").style.display = "none";
			document.getElementById("updates2").style.display = "none";
			document.getElementById("shares2").style.display = "none";
			document.getElementById("shares2a").style.display = "none";
			DisableAll(document.adiProductInfo['prod_hardcopy_offer']);
			document.getElementById('prod_printing_charge').disabled = true;
			document.getElementById('prod_handling_charge').disabled = true;
			if (document.getElementById('prod_ship_priority').type == "text")
				document.getElementById('prod_ship_priority').disabled = true;
			if (document.getElementById('prod_ship_express').type == "text")
				document.getElementById('prod_ship_express').disabled = true;
			if (document.getElementById('prod_ship_2nd_day').type == "text")
				document.getElementById('prod_ship_2nd_day').disabled = true;
			if (document.getElementById('prod_ship_next_day').type == "text")
				document.getElementById('prod_ship_next_day').disabled = true;
			
		}
		// 	end of type == "CADocs" || type == "Occupancy" || type == "CAInfo"
	
	} else {
		// don't allow n/a
		if (bals == "A") {
			OptionSet(document.adiProductInfo['prod_closing_info'], "N");
			ctlChanged = true;
		}
		DisableOne(document.adiProductInfo['prod_closing_info'], "A");
		
		// force to Yes for ACCert, Demand, Escrow & Closing Statement.
		if (type == "ACCert" || type == "Demand" || type == "Escrow" || type == "Closing") {
			if (!(bals == "Y")) {
				OptionSet(document.adiProductInfo['prod_closing_info'], "Y");
				ctlChanged = true;
			}
			DisableAll(document.adiProductInfo['prod_closing_info'], "Y");
		}
	}
	
	// set/disable rush fields	
	var tst = RadioGet(document.adiProductInfo['prod_rush_offer']);
	if (tst == "N") {
		if (document.getElementById('prod_rush_upcharge').value > "0.00") {
			document.getElementById('prod_rush_upcharge').value = "0.00";
			ctlChanged = true;
		}
		if (!(document.getElementById('prod_rush_text').value == "(n/a)")) {
			document.getElementById('prod_rush_text').value = "(n/a)";
			ctlChanged = true;
		}
	}
	
	// Enable/Disable allow checkboxes.
	ChangedAvailableTo('');
	
	// Set default payment method checkboxes
	document.getElementById('dAtClosing').disabled = !document.getElementById('pAtClosing').checked;
	document.getElementById('dCash').disabled = !document.getElementById('pCash').checked;
	document.getElementById('dCheck').disabled = !document.getElementById('pCheck').checked;
	document.getElementById('dCreditCard').disabled = !document.getElementById('pCreditCard').checked;
	document.getElementById('dMoneyOrder').disabled = !document.getElementById('pMoneyOrder').checked;
	
	// Set visibility of Buyer Agent radios.
	ChangedBuyer(true);
	if (type == "Lender") {
//alert("Lender");
		document.getElementById('prod_buyer_info').disabled = true;
		DisableAll(document.adiProductInfo['prod_closing_info']);
		EnableAll(document.adiProductInfo['prod_advance_pmts']);
		RadioSet(document.adiProductInfo['prod_advance_pmts'], "Y")
		DisableAll(document.adiProductInfo['prod_advance_pmts']);
	}
	
	HighlightBlankControls(document.adiProductInfo);
	if (document.getElementById('prod_notes').style.backgroundColor == "yellow")
		document.getElementById('prod_notes').style.backgroundColor = "lightcyan";
		
	if (ctlChanged) Changed();
	
	var ut = "<?php echo $ut;?>";
	if (!(ut == "System Admin")) {
		document.getElementById("shares1").style.display = "none";
		document.getElementById("shares2").style.display = "none";
		document.getElementById("shares2a").style.display = "none";
		document.getElementById("prod_retail").disabled = true;
		document.getElementById("prod_update_retail").disabled = true;		
	}
	
	ChangedCAType(true);
	
	
	var saved = document.getElementById('saved').value;

	if (saved == 'Y') {
		document.getElementById("cmdCancel").value = "Back";
		document.getElementById("cmdSave").disabled = "disabled";
	} else {
		document.getElementById("cmdCancel").value = "Cancel";
		document.getElementById("cmdSave").disabled = false;
	}
	
	if (actn == 'nodelete') {
		var txt = "Orders for this product have already been processed, so it cannot be deleted.";
		alert(txt);
	}
	
//	if (actn == 'descng') document.getElementById('prod_display_order').focus();
	
    var actn = "<?php echo $action;?>";
    if (actn == 'save') alert("Your changes have been saved.");

	var id = "<?php echo $prod_id;?>";
	var ship = "<?php echo $shiperr;?>";
	if (ship > '' && !(actn == "nodelete") && !(id == "-1")) alert(ship);

	var there = "<?php echo $alreadythere;?>";
	if (there > '') {
		$txt = "This client already has the " + there + " product.  You cannot add a second one.";
		alert($txt);
	}
	
	document.getElementById("action").value = '';
	
</script>

 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
