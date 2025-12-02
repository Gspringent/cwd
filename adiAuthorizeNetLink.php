<?php

include_once("adiInclude.php");
SessionSet(false, "adiAuthorizeNetLink");
require 'vendor/autoload.php';
require_once 'constants/SampleCodeConstants.php';
use net\authorize\api\contract\v1 as AnetAPI;
use net\authorize\api\controller as AnetController;

define("AUTHORIZENET_LOG_FILE", "phplog");


/*
	This page builds the fields required to link to AuthorieNet so that credit card info can
		be entered.	It can be visited without logging in, but only via page adiPaymentTerms,
		which would be called by adiLinkHandler which sets the session.

	Credit Card cookie logic:
		adiPaymentTerms is called from adiLinkHandler, adiOrderInfo, adiPaymentEntry, 
		  adiNewOrder4 (public users), and adiNewOrder5 (clients and admins). All of 
		  these pages set cookie 'cc_test' to 'terms' prior to calling that page.
		Upon a page being loaded, a test is done to be sure the correct value is there, 
		  then the cookie is set to 'used'. If it has the wrong value upon load, the user 
		  has used the browser's Back button and is kicked back to proper page.
		If normal processing occurs (the payment is not cancelled), the cookie is set as follows:
		  adiPaymentTerms sets the cookie to 'link' prior to calling adiAuthorizeNetLink.
		  adiAuthorizeNetLink sets the cookie to 'return' prior to sending user to Authorize.et.
		  Authorize.et returns the user to adiAuthorizeNetReturn, where it expects the cookie to be 'return'.
		  
	This page inserts a record into new table cc_session that contains a field, keyed by cc_id,
	  containing all of the user's session variables. If the session is lost, it is reloaded
	  from that table by adiAuthorizeNetReturn. That record is deleted upon completing or cancelling 
	  the transaction by calling DeletePaymentSession(), as are the 4 cc_ cookies.

	When arriving at this page, all tests relating to if payment should be accepted and all changes
		to amount to be charged and charge details should have already been made. This is done and
		the orders record updated by adiPaymentTerms.

	Unfortunately, this means that a new order must be have already been committed even though the
		payment info has not been submitted. That is now done on New Order 4 (public users) and
		New Order 5 (others).  (New Order 5 was already that way.)

	An order ID, either from GET['pid'], GET['oid'], $COOKIE['cc_order'] or $_SESSION['sn_order'] 
		is required.

	It will call either an Approval or a Delayed Capture, based upon if the order has been delivered.
	
	2024-08-08 - Replaced ADI emails with new ones.
*/


function authorizeCreditCard($amount)
{
	// set cc_exp to cc_month - cc_year before calling
	
	global $ord_id, $ord_number, $cc_card, $cc_exp, $cc_code, $cc_email, $cc_phone, 
		$cc_first, $cc_last, $cc_addr, $cc_city, $cc_state, $cc_zip;
		
    /* Create a merchantAuthenticationType object with authentication details
       retrieved from the constants file */
    $merchantAuthentication = new AnetAPI\MerchantAuthenticationType();
    $merchantAuthentication->setName(\SampleCodeConstants::MERCHANT_LOGIN_ID);
    $merchantAuthentication->setTransactionKey(\SampleCodeConstants::MERCHANT_TRANSACTION_KEY);
    
    // Set the transaction's refId
    $refId = 'ref' . time();

    // Create the payment data for a credit card
    $creditCard = new AnetAPI\CreditCardType();
    $creditCard->setCardNumber("4111111111111111");
    $creditCard->setExpirationDate("2038-12");
    $creditCard->setCardCode("123");
/*
    $creditCard->setCardNumber($cc_card);
    $creditCard->setExpirationDate($cc_exp);
    $creditCard->setCardCode($cc_code;
*/
    // Add the payment data to a paymentType object
    $paymentOne = new AnetAPI\PaymentType();
    $paymentOne->setCreditCard($creditCard);

    // Create order information
    $order = new AnetAPI\OrderType();
    $order->setInvoiceNumber("10101");
    $order->setDescription("Golf Shirts");
/*
    $order->setInvoiceNumber($ord_number);
    $order->setDescription($report_name);
*/
    // Set the customer's Bill To address
    $customerAddress = new AnetAPI\CustomerAddressType();
    $customerAddress->setFirstName("Ellen");
    $customerAddress->setLastName("Johnson");
    $customerAddress->setCompany("Souveniropolis");
    $customerAddress->setAddress("14 Main Street");
    $customerAddress->setCity("Pecan Springs");
    $customerAddress->setState("TX");
    $customerAddress->setZip("44628");
    $customerAddress->setCountry("USA");
	
/*  $customerAddress->setFirstName($cc_first);
    $customerAddress->setLastName($cc_last);
//    $customerAddress->setCompany("Souveniropolis");
    $customerAddress->setAddress($cc_addr);
    $customerAddress->setCity($cc_city);
    $customerAddress->setState($cc_state);
    $customerAddress->setZip($cc_zip);
    $customerAddress->setCountry("USA");
*/
    // Set the customer's identifying information
    $customerData = new AnetAPI\CustomerDataType();
    $customerData->setType("individual");
    $customerData->setId("99999456654");
    $customerData->setEmail("EllenJohnson@example.com");

    // Add values for transaction settings
    $duplicateWindowSetting = new AnetAPI\SettingType();
    $duplicateWindowSetting->setSettingName("duplicateWindow");
    $duplicateWindowSetting->setSettingValue("60");

    // Add some merchant defined fields. These fields won't be stored with the transaction,
    // but will be echoed back in the response.
    $merchantDefinedField1 = new AnetAPI\UserFieldType();
    $merchantDefinedField1->setName("customerLoyaltyNum");
    $merchantDefinedField1->setValue("1128836273");

    $merchantDefinedField2 = new AnetAPI\UserFieldType();
    $merchantDefinedField2->setName("favoriteColor");
    $merchantDefinedField2->setValue("blue");

    // Create a TransactionRequestType object and add the previous objects to it
    $transactionRequestType = new AnetAPI\TransactionRequestType();
    $transactionRequestType->setTransactionType("authOnlyTransaction"); 
    $transactionRequestType->setAmount($amount);
    $transactionRequestType->setOrder($order);
    $transactionRequestType->setPayment($paymentOne);
    $transactionRequestType->setBillTo($customerAddress);
    $transactionRequestType->setCustomer($customerData);
    $transactionRequestType->addToTransactionSettings($duplicateWindowSetting);
    $transactionRequestType->addToUserFields($merchantDefinedField1);
    $transactionRequestType->addToUserFields($merchantDefinedField2);

    // Assemble the complete transaction request
    $request = new AnetAPI\CreateTransactionRequest();
    $request->setMerchantAuthentication($merchantAuthentication);
    $request->setRefId($refId);
    $request->setTransactionRequest($transactionRequestType);

    // Create the controller and get the response
    $controller = new AnetController\CreateTransactionController($request);
    $response = $controller->executeWithApiResponse(\net\authorize\api\constants\ANetEnvironment::SANDBOX);


    if ($response != null) {
        // Check to see if the API request was successfully received and acted upon
        if ($response->getMessages()->getResultCode() == "Ok") {
            // Since the API request was successful, look for a transaction response
            // and parse it to display the results of authorizing the card
            $tresponse = $response->getTransactionResponse();
        
            if ($tresponse != null && $tresponse->getMessages() != null) {
                echo " Successfully created transaction with Transaction ID: " . $tresponse->getTransId() . "\n";
                echo " Transaction Response Code: " . $tresponse->getResponseCode() . "\n";
                echo " Message Code: " . $tresponse->getMessages()[0]->getCode() . "\n";
                echo " Auth Code: " . $tresponse->getAuthCode() . "\n";
                echo " Description: " . $tresponse->getMessages()[0]->getDescription() . "\n";
            } else {
                echo "Transaction Failed \n";
                if ($tresponse->getErrors() != null) {
                    echo " Error Code  : " . $tresponse->getErrors()[0]->getErrorCode() . "\n";
                    echo " Error Message : " . $tresponse->getErrors()[0]->getErrorText() . "\n";
                }
            }
            // Or, print errors if the API request wasn't successful
        } else {
            echo "Transaction Failed \n";
            $tresponse = $response->getTransactionResponse();
        
            if ($tresponse != null && $tresponse->getErrors() != null) {
                echo " Error Code  : " . $tresponse->getErrors()[0]->getErrorCode() . "\n";
                echo " Error Message : " . $tresponse->getErrors()[0]->getErrorText() . "\n";
            } else {
                echo " Error Code  : " . $response->getMessages()->getMessage()[0]->getCode() . "\n";
                echo " Error Message : " . $response->getMessages()->getMessage()[0]->getText() . "\n";
            }
        }      
    } else {
        echo  "No response returned \n";
    }

    return $response;
}

if (!defined('DONT_RUN_SAMPLES')) {
    authorizeCreditCard("2.23");
}

// ** END OF SAMPLE CODE
$err = '';

// verify needed session vars are present.
if (isset($_SESSION['sn_user_name']) && $_SESSION['sn_user_name'] > '') {
	$user = $_SESSION['sn_user_name'];
} elseif (isset($_SESSION['sn_user_short_name']) && $_SESSION['sn_user_short_name'] > '') {
	$user =	$_SESSION['sn_user_short_name'];
} else {
	$user = "(unknown)";
}

$bad = '';
$ary = array(
	'sn_order', 
	'sn_user_type', 
	'sn_user_id', 
	'sn_vialink',
);

foreach($ary as $fld) {
	if (!isset($_SESSION[$fld])) {
		$bad .= "Missing " . $fld . ', ';
	} elseif (substr($fld, 0, 8) != 'cc_agent' && strlen($_SESSION[$fld]) == 0) {
		$bad .= "Blank " . $fld . ', ';
	} elseif ($fld == 'sn_order') {
		if (!is_numeric($_SESSION['sn_order'])) $bad .= 'sn_order was not numeric (' 
			. $_SESSION['sn_order'] . '), ';
		elseif ($_SESSION['sn_order'] < 1) $bad .= 'sn_order was invalid (' . $_SESSION['sn_order'] . '), ';
	} elseif ($fld == 'sn_user_id') {
		if (!is_numeric($_SESSION['sn_user_id'])) $bad .= 'sn_user_id was not numeric ('
			. $_SESSION['sn_user_id'] . '), ';
	}
}

if (strlen($bad) > 0) {
	$bad = trim($bad, ', ') . ". ";
	$bad .= "User was " . $user . ". IP was " . UserIP();	
	trigger_error($bad);
	$err = '<span class="medblue">Our Apologies</span><br><br>'
	.	"We're sorry, but we cannot process your payment at this time. Please try your "
	.	"transaction later.";
}

// Only cookie cc_test is required. All other needed data is in session.
// Note that cookies being allowed by browser is tested by adiLinkHandler or adiLogin.
if ($err == '') {
	if (!isset($_COOKIE['cc_test'])) {
		$bad .= "Cookie cc_test is missing. "
		.	"Order " . $_SESSION['sn_order']
		. ". User was a " . $_SESSION['sn_user_type'] . " who was ";
		if ($_SESSION['sn_user_id'] > -1) $bad .= "logged in with ID of " . $_SESSION['sn_user_id'];
		else $bad .= "linked with IP of " . UserIP();
		trigger_error($bad);
		$err = '<span class="medblue">Missing Cookie</span><br><br>'
		.	"We cannot send you to our credit card processor because a cookie needed to "
		.	"process your payment is missing or invalid.<br>"
		.	"Please try your transaction later.";
	}
}

if ($err == '') {
	if (!isset($_POST['action'])) {
		if ($_COOKIE['cc_test'] != 'link') {
			$err = '<span class="medblue">Navigation Error</span><br><br>'
				. '<b>You have arrived at this page unexpectedly, possibly by using the Back button on '
				. 'your browser.<br><br>'
				. 'Only use the links and buttons we provide to navigate our site.';
		}
	}
}
	
// Initialize local variables.
$oid 	= $_SESSION['sn_order'];
$ut 	= $_SESSION['sn_user_type'];
$un 	= $_SESSION['sn_user_id'];
$linked = $_SESSION['sn_vialink'] == 'Y';

$txt = '';
$actnpage = "adiAuthorizeNetLink.php";
$pmtamt = 0;

$cc_first 	= NullPost('cc_first');
$cc_last 	= NullPost('cc_last');
$cc_addr 	= NullPost('cc_addr');
$cc_city	= NullPost('cc_city');

// These are here to prevent them from being blanked later.
$x_first_name			= "";	// Max is 30 for BOTH first and last names.
$x_middle				= "";	// NOT an output field. Used when building name.
$x_last_name			= "";	//
$x_address				= "";	// Max of 30
$x_city					= "";	// Max of 20
$x_state				= "";	// Max of 2
$x_zip					= "";	// Max of 10
$x_country				= "";	// ??? Documentation says this must be submitted as full name, i.e.
								//   United States, China, Canada, but Max. Field Length is shown as
								//   2, which is a country code.
$x_phone				= "";
$x_email				= "";

// Navigation: PagePut is not used because we don't want user backing up to this page.

// Set default for credit card mode.
//$cam_cc_mode= "Test";
$conn = ConnectDB();

// If cookie cc_id is present, this is a retry of the payment transaction. Delete the record
//	and the cookie. New ones will be created when leaving this page for Authorize.et.
if (isset($_COOKIE['cc_id'])) {
	$id = $_COOKIE['cc_id'];
	if (is_numeric($id)) {
		$sql = 'DELETE FROM cc_sessions WHERE cc_id = ' . $id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed to delete old cc_sessions record:\r\n  Err: " . mysqli_error($conn)
				. "\r\n  SQL: " . $sql . "\r\n");
		}
	}
}

// new cc_id & cc_session are assigned below
// ClearPaymentCookies(false);

// Get the order data.
if ($err == '') {
	$sql = "SELECT orders.*, "
		 . "cam_code, cam_name, cam_cc_mode, cam_convenience_fee, cam_auto_deliver_days, "
		 . "ca_name, ca_alias, ca_rules_changes_int, "
		 . "prod_display_name, prod_seller_info, adden_name, "
		 . "lender_name, uploads_bank, insp_assigned_to "
		 . "FROM orders "
		 . "INNER JOIN cam ON ord_cam = cam.cam_id "
		 . "INNER JOIN ca1 ON ord_ca = ca1.ca_id "
		 . "INNER JOIN ca2 ON ord_ca = ca2.ca_id "
		 . "INNER JOIN products ON ord_prod_id = products.prod_id "
		 . "LEFT JOIN inspections ON ord_inspect_id = inspections.insp_id "
		 . "LEFT JOIN addendums ON ord_adden_id = addendums.adden_id "
		 . "LEFT JOIN lender_forms ON ord_lender_id = lender_forms.lender_id "
		 . "LEFT JOIN lender_uploads ON ord_id = lender_uploads.uploads_ord "
		 . "WHERE ord_id = " . $oid;
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Query failed:\r\n  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
		$err = '<span class="medblue">System Error</span><br><br>'
			. "We could not retrieve the information for this order. Please try again later.";
	
	} elseif (mysqli_num_rows($qry) == 0) {
	
		// Remember: Order has already been entered.
		trigger_error("Good query, but no order info returned for order ID " . $oid);
		mysqli_free_result($qry);
		$err = '<span class="medblue">Order Not Found</span><br><br>'
			. "We could not retrieve the information for this order. Please try again later.";
	
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
	}
} // end of no errors before query

if ($err == '') {			
	$camname = HTMLPrep($cam_name);
	$assnname = HTMLPrep($ca_alias);

	// Format product name. This is passed to Payeezy as x_user_1.
	$report_name = $prod_display_name;
	$txt = '';
	if ($ord_adden_id > 0 || $ord_lender_id > 0) {
		if ($ord_adden_id > 0) {
			$txt = " with " . $adden_name . " Addendum";
		}
		if ($ord_lender_id > -1) {
			if ($txt > '') $txt .= " and ";
			else $txt .= " with ";
			if ($ord_lender_id == 0) $txt .= "Manual Form for ";
			else $txt .= " SmartForm for ";
			if ($ord_lender_id == 0) $txt .= $uploads_bank;
			else $txt .= $lender_name;
		}
		$report_name .= $txt;
	}
	if ($ord_update_for > '') $report_name = "Updated " . $report_name;
	
	// Format home street address. This is passed to AuthorieNet as x_user_3.
	$addr = trim($ord_home_house . " " . $ord_home_street);
	if ($ord_home_unit > '') $addr .= " " . $ord_home_unit;
	
	$pmtamt = $_SESSION['cc_new_balance_due'];
		
} // end of no errors after query

/*
This is now entered on AuthorieNet's page.
if ($err == '') {
	// Load cardholder fields.
	// Cardholder name - cleanup and size limit are done by adiPaymentTerms.
	$bars = SplitFullName ($_SESSION['cc_name']);
	$ary = explode("|", $bars);
	$x_first_name = $ary[1];
	$x_middle	  = $ary[2];
	$x_last_name  = $ary[3];
	
	// Cardholder Address - Max of 30. Again, cleanup is done by adiPaymentTerms
	$x_address = $_SESSION['cc_addr'];
	$x_city		= $_SESSION['cc_city'];
	$x_state	= $_SESSION['cc_state'];
	$x_zip		= $_SESSION['cc_zip'];
}
*/

// If test system.

if (stripos($siteroot, "test") !== false || stripos($siteroot, "adinew") !== false) {
	$usetestsystem = true;
} else {
	$usetestsystem = false;
}

// Payeezy required fields.
$x_login 		= "";
$x_fp_sequence 	= -1;
$x_fp_timestamp = -1;
$x_amount		= "0.00";
$x_fp_hash		= "";
$x_show_form	= "";
$transaction_key= "";

// Payeezy optional fields.
$x_test_request	= "";			// TRUE / FALSE
$x_type			= "";			// AUTH_CAPTURE / AUTH_ONLY
$x_gateway_id	= "";			// not used by ADI
$x_currency_code= "";			// Set to USD.

// Payeezy Receipt Page fields.
$x_receipt_link_method	= "";	// LINK / GET / POST / AUTO-GET / AUTO-POST
$x_receipt_link_text	= "";	// set to "Return to ADI."
$x_receipt_link_url		= "";	// Don't use.  Set up at Payeezy website.
$x_logo_url				= "";	// Add later to show our logo.  Be sure to test.
$x_color_background		= "";	// Use to override default background color.
$x_email_customer		= "FALSE";	// TRUE / FALSE		We send email, so set to false.
$x_merchant_email		= "";	// Don't use;

$x_cust_id				= "-1";	// Key to session data.
$x_invoice_num			= "";	// Our order number.  (Payeezy "Ref Num".)
$x_line_item			= "";	// Build for each charge type. "<|>" is a delimiter.
/*
	Item ID<|>Item Title<|>Item Description<|>Quantity<|>Unit Price<|>Taxable (Y or N)<|>Product Code<|>
	Commodity Code<|>Unit of Measure<|>Tax Rate<|>Tax Type<|>Tax Amount<|>Discount Indicator<|>
	Discount Amount<|>Line Item Total
*/
$x_po_num				= "";	// THIS IS REQUIRED FOR APPROVAL WITH LATER CAPTURE. USE ord_number.
$x_description			= "";	// Optional.  Not displayed to customer.
$x_reference_3			= "";	// Does not show on receipt but is included in their saved transaction info.
								// Don't know if it shows on the entry page, or not.

if ($err == '') {
	// If order has been delivered, this is a Sale.  If not, an Approval/Hold.
	if (GoodDate($ord_delivered_time) && $ord_status == "Delivered") $x_type = "AUTH_CAPTURE";
	else $x_type = "AUTH_ONLY";
	
	// Live or test transaction.
	if ($usetestsystem) {
		$actnpage = "https://demo.globalgatewaye4.firstdata.com/pay";
		$x_login = "HCO-ADI-S-870"; 			// Take from Payment Page ID in Payment Pages interface
		$transaction_key = "SQDTiWwmC9fharO1ggcZ"; 	// Take from Payment Pages configuration interface
	
	} else {
		$actnpage = "https://globalgatewaye4.firstdata.com/pay";
		$x_login = "WSP-ADI-H-Sl1@MACJDQ";
		$transaction_key = "9f69mSV7PKnrOA0lfX3W";
	}
	
	// Prepare card data for submission.
	$x_amount= number_format($pmtamt, 2, ".", "");		// pmtamt is ord_fee_balance_due adjusted for any
														//  change in payment method. 
														//  Source is $_SESSION['cc_new_balance_due'].
	$x_currency_code = "USD"; 							// Needs to agree with the currency of the payment page
	srand(time()); 										// initialize random generator for x_fp_sequence
	$x_fp_sequence = rand(1000, 100000) + 123456;
	
	$x_fp_timestamp = time(); 							// needs to be in UTC. Make sure webserver produces UTC.
	
	// The values that contribute to x_fp_hash
	$hmac_data = $x_login . "^" . $x_fp_sequence . "^" . $x_fp_timestamp . "^" . $x_amount . "^" 
		. $x_currency_code;
	$x_fp_hash = hash_hmac('MD5', $hmac_data, $transaction_key);
	
	$x_invoice_num	= $ord_number;						// Our order number.  (Payeezy "Ref Num".)
	$x_po_num		= $ord_number;						// Ties related transactions together in Payeezy.
//	$x_cust_id		= session_id();
	$x_user1		= $report_name;	// NOTE: allows more than 30 characters
	$x_user2		= $assnname;
	$x_user3		= $addr;
	
	if (!$ord_escrow_num > '') $x_reference_3 = "(Not provided.)";
	elseif ($ord_report_type == "Escrow") $x_reference_3 = "Escrow # " . $ord_escrow_num;
	elseif ($ord_report_type == "Lender") $x_reference_3 = "Loan # " . $ord_escrow_num;
	else $x_reference_3 = "Closing # " . $ord_escrow_num;
	// Can't be more than 30!
	if (strlen($x_reference_3) > 30) {
		$p = strpos($x_reference_3, "#");
		$x_reference_3 = trim(substr($x_reference_3, $p+1));
		if (strlen($x_reference_3) > 30) $x_reference_3 = substr($x_reference_3, 0, 30);
	}
} // end of no errors

session_write_close();

if ($err == '') {
	// add record to cc_sessions and set cookies.
	// replace all apostrophes with carrots
	$a = $_SESSION;
	foreach ($a as $i => $v) {
		if (is_array($v)) {
			foreach($v as $e) {
				while(strpos($e, "'") !== false) {
					$e = str_replace("'", "^", $e);
				}
			}
		} else {
			while(strpos($v, "'") !== false) {
				$v = str_replace("'", "^", $v);
			}
		}
	}
	$t = json_encode($a);
	while(strpos($t, '&#039;') !== false) {
		$t = str_replace('&#039;', '^', $t);
	}
	$sql = "INSERT INTO cc_sessions (cc_id, cc_session) SELECT '', '" . $t . "'";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		if (strpos($sql, "cc_") !== false) {
			$loc = strpos($sql, "cc_");
		} else {
			$loc = 0;
		}
		$txt = substr($sql, $loc);
		trigger_error("Failed to add record to cc_sessions:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: .." . $txt . "\r\n");
		$err = '<span class="medblue">Our Apologies</span><br><br>'
		.	"We're sorry, but a system error has occurred and we cannot process your payment at "
		.	"this time. Please try again later.";
	} else {
		$id = mysqli_insert_id($conn);
		$x_cust_id = '' . $id;
		setcookie('cc_id', $id, time()+3600, "/");
//		setcookie('cc_session', session_id(), time()+3600, "/");
		setcookie('cc_test', 'return', time()+3600, "/");
	}
}
mysqli_close($conn);

?>

<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN" "http://www.w3.org/TR/html4/loose.dtd" >
<html lang="en">
<head>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1">
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">



<meta http-equiv="Content-Type" content="text/html; charset=utf-8" >
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Cache-control" content="no-cache">

<title>Credit Card Payments</title>
<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>
<body>
<div class="container">

<form name="adiAuthorizeNetLink" id="adiAuthorizeNetLink" method="post" action="<?php echo $actnpage;?>" >

<?php
PageHeader('Credit Card Payments', "Y", "Y");
if (strlen($err) > 0) {
	echo $err;
	if (isset($un) && $un > 0) {
		echo '<br><br><a style="font-size:110%" href="adiMain.php">Main Menu</a>';
	} else {
		echo '<br><br>Please click '
		.	'<a href="adiLogout.php">here</a>, then completely close your browser (not just this '
		.	"tab or window). Next, either log back in or click the payment link in the email again.<br><br>"
		.	'If you still encounter problems, <a href="mailto: support@resaledocpro.com?subject='
		.	'Problem making payment';
		if (isset($ord_number) && strlen($ord_number) > 0) {
			echo ' for order ' . $ord_number;
		}
		$newbody = "The following error occurred when attempting to link to card processor:<br>" 
			. HTMLtoPlainText($err, "AuthorieNetLink");
		$newbody = str_replace('<br>', chr(13) . chr(10), $newbody);
		$newbody = str_replace(' ', '%20', $newbody);
		echo '&body=' . $newbody;
		
		echo '">email Tech Support</a> or call us at (877) 278-5188.';
	}
	if (isset($_COOKIE['cc_id']) && is_numeric($_COOKIE['cc_id'])) {
		DeletePaymentSession($_COOKIE['cc_id'], 'adiPayeezyLink (error occurred)');
	}
	// ClearPaymentCookies(true);
	die();
}

if ($cam_cc_mode != "Live") { ?>
	<p style="padding-top:20px;text-align:center;font-size:24px;color:red">
		<b>Payment system is in &quot;Test&quot; mode.</b>
	</p><?php
}

if ($actnpage != "adiAuthorizeNetLink.php") { ?>
	<p style="color:rgb(#a00000); font-size:130%">Connecting to credit card processor.</p>
	<p style="color:rgb(#a00000); font-size:120%">Please Wait...</p>
	<?php
}

echo ('<input name="x_login" value="' . $x_login . '" type="hidden">' );
echo ('<input name="x_amount" value="' . $x_amount . '" type="hidden">' );
echo ('<input name="x_fp_sequence" value="' . $x_fp_sequence . '" type="hidden">' );
echo ('<input name="x_fp_timestamp"	value="' . $x_fp_timestamp . '" type="hidden">' );
echo ('<input name="x_fp_hash" value="' . $x_fp_hash . '" size="50" type="hidden">' );
echo ('<input name="x_currency_code" value="' . $x_currency_code . '" type="hidden">');
echo ('<input name="x_type" value="' . $x_type . '" type="hidden">');
echo ('<input name="x_invoice_num" value="' . $x_invoice_num . '" type="hidden">');
echo ('<input name="x_po_num" value="' . $x_po_num . '" type="hidden">');
echo ('<input name="x_reference_3" value="' . $x_reference_3 . '" type="hidden">');
echo ('<input name="x_cust_id" value="' . $x_cust_id . '" type="hidden">');
echo ('<input name="x_user1" value="' . $x_user1 . '" type="hidden">');
echo ('<input name="x_user2" value="' . $x_user2 . '" type="hidden">');
echo ('<input name="x_user3" value="' . $x_user3 . '" type="hidden">');
echo ('<input name="x_first_name" value="' . $x_first_name . '" type="hidden">');
echo ('<input name="x_last_name" value="' . $x_last_name . '" type="hidden">');
echo ('<input name="x_address" value="' . $x_address . '" type="hidden">');
echo ('<input name="x_city" value="' . $x_city . '" type="hidden">');
echo ('<input name="x_state" value="' . $x_state . '" type="hidden">');
echo ('<input name="x_zip" value="' . $x_zip . '" type="hidden">');
echo ('<input name="x_country" value="' . $x_country . '" type="hidden">');
echo ('<input name="x_phone" value="' . $x_phone . '" type="hidden">');
echo ('<input name="x_email" value="' . $x_email . '" type="hidden">');
echo ('<input name="x_email_customer" value="FALSE" type="hidden">');

// create parameters input in html
foreach ($_POST as $a => $b) {
	echo "<input type='hidden' name='".htmlentities($a)."' value='".htmlentities($b)."'>";
}
?>

<input type="hidden" name="x_show_form" value="PAYMENT_FORM" >

</form>

<script type='text/javascript'>document.adiAuthorizeNetLink.submit();</script>

 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
