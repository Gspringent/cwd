<?php
include_once("adiInclude.php");
include_once("adiIncludePayments.php");
require_once 'vendor/autoload.php';
require_once 'constants/SampleCodeConstants.php';
use net\authorize\api\contract\v1 as AnetAPI;
use net\authorize\api\controller as AnetController;

//define("AUTHORIZENET_LOG_FILE", "phplog");
SessionSet(false, "adiCheckout");

// Test for active session:
if (!isset($_SESSION['sn_active']))		header("location: adiSessionExpired.php");
if (!isset($_SESSION['sn_user_type']))	die("Checkout: Restricted access.");

global $ord_id, $ord_number, $cc_card, $cc_type, $cc_expM, $cc_expY, $cc_code, $cc_email, 
	$cc_phone, $cc_first, $cc_last, $cc_addr, $cc_city, $cc_state, $cc_zip, $cam_code,
	$assnname, $homeaddr, $transtype, $use_test_system, $ord_delivered_time, $reportname,
	$isAgent, $agentName, $agentCompany, $agentEmail, $agentPhone, $agentZip, 
	$ord_entered_time, $ord_rqstr_email, $err, $cam_cc_mode;

/*
	This page builds the fields required to link to AuthorieNet so that credit card info can
		be processed. It can be visited without logging in, but only via page adiPaymentTerms,
		which would be called by adiLinkHandler which sets the two required session variables,
		sn_user_id and sn_order.

	adiPaymentTerms is called from adiLinkHandler, adiOrderInfo, adiPaymentEntry, 
		adiNewOrder4 (public users), and adiNewOrder5 (clients and admins). If the
		user is a client or admin, order is automatically payment by Agent, the
		user's info is loaded into the "agent" fields and the user is automatically
		forwarded to this page. If a registered public user selects payment by
		Agent, their info is loaded into those fields.
		  
	When arriving at this page, all tests relating to if payment should be accepted and all changes
		to amount to be charged and charge details should have already been made. This is done and
		the orders record updated by adiPaymentTerms.

	An order ID, either from GET['pid'], GET['oid'], or $_SESSION['sn_order'] 
		is required.

	It will call either an Approval or a Delayed Capture, based upon if the order has been delivered.
*/

$action = NullPost('action');
if (isset($_SESSION['sn_user_id'])) {
	$un = $_SESSION['sn_user_id'];
} else {
	$un = -1;
}

// Navigation
if ($action == "cancel" || $action == "return") {
	if ($un == -1) {
		header("Location: adiLogout.php");
	} else {
		header("Location: adiOrderInfo.php");
	}
}
	
function authorizeCreditCard($pmtamt)
{
	// set cc_exp to cc_month - cc_year before calling
	
global $ord_id, $ord_number, $cc_card, $cc_type, $cc_expM, $cc_expY, $cc_code, $cc_email, 
	$cc_phone, $cc_first, $cc_last, $cc_addr, $cc_city, $cc_state, $cc_zip, $cam_code,
	$assnname, $homeaddr, $transtype, $use_test_system, $ord_delivered_time, $reportname,
	$isAgent, $agentName, $agentCompany, $agentEmail, $agentPhone, $agentZip, 
	$ord_entered_time, $ord_rqstr_email, $err, $cam_cc_mode;

	$transResult = '';
	$transID = '';
	$transCode = '';
	$transAuth = '';
	$transMsg =  '';
	$transMsgCode = '';
	$transAVS = '';
	$transCVV = '';
	
	if (strtotime($ord_entered_time . " + 10 minutes") < time()) {
		$pmtOld = "Old";
	} else {
		$pmtOld = "New";
	}

	if (isset($_SESSION['sn_user_name']) && $_SESSION['sn_user_name'] > '') {
		$pfpUser = $_SESSION['sn_user_name'];
	} elseif (isset($_SESSION['sn_user_short_name']) && $_SESSION['sn_user_short_name'] > '') {
		$pfpUser = $_SESSION['sn_user_short_name'];
	} elseif ($agentName > '') {
		$pfpUser = $agentName;
	} else {
		$pfpUser = "(unknown)";
	}

	$cardholder = $cc_first . ' ' . $cc_last;
	$cardnumber = str_replace(' ', '', $cc_card);
	$cardnumber = str_replace('-', '', $cc_card);
	$exp_date 	= $cc_expM . "-" . $cc_expY;
	$last4 		= substr($cardnumber, -4);
	$cc_country = "USA";
	
	$conn2 = ConnectDB();
	
	// add record to pfp_data 
	$sql = 'INSERT INTO pfp_data (pfp_ord, pfp_user, pfp_trx, pfp_amt, pfp_card, '
		. 'pfp_last4, pfp_card_holder, pfp_card_email, pfp_card_phone, pfp_card_zip, '
		. 'pfp_agent_email, pfp_agent_phone, pfp_agent_name, pfp_agent_company, '
		. 'pfp_agent_zip) '
		. 'SELECT ' . $ord_id . ', "' . $pfpUser . '" , "A", ' . $pmtamt . ', "' . $cc_type 
		. '", "'. $last4 . '", "' . $cardholder . '", "' . $cc_email . '", "' . $cc_phone 
		. '", "' . $cc_zip . '", "' . $agentEmail . '", "' . $agentPhone . '", "' . $agentName 
		. '", "' . $agentCompany . '", "' . $agentZip . '";';
	$qry = mysqli_query($conn2, $sql);
	if (!$qry) {
		trigger_error('Unable to add pfp record:\r\n  Error: ' . mysqli_error($conn2)
			. '\r\n  SQL:  ' . $sql . '\r\n');
		$err = 'Our Apologies<br><br>'
			. "We were unable to complete your transaction. If the problem persists, "
			. " please contact us at (877) 278-5188. Be sure to have your order number, "
			. $ord_number . ", available when you call.";
		$mysqli_close($conn2);
		return $err;
	}
	$pfpRec = mysqli_insert_id($conn2);
	
    /* Create a merchantAuthenticationType object with authentication details
       retrieved from the constants file */
    $merchantAuthentication = new AnetAPI\MerchantAuthenticationType();
    $merchantAuthentication->setName(\SampleCodeConstants::MERCHANT_LOGIN_ID);
    $merchantAuthentication->setTransactionKey(\SampleCodeConstants::MERCHANT_TRANSACTION_KEY);
    
    // Set the transaction's refId
    $refId = 'ref' . time();

    // Create the payment data for a credit card
    $creditCard = new AnetAPI\CreditCardType();
	$creditCard->setCardNumber($cardnumber);
	$creditCard->setExpirationDate($exp_date);
	$creditCard->setCardCode($cc_code);
	
    // Add the payment data to a paymentType object
    $paymentOne = new AnetAPI\PaymentType();
    $paymentOne->setCreditCard($creditCard);

    // Create order information
    $order = new AnetAPI\OrderType();
    $order->setInvoiceNumber($ord_number);
    $order->setDescription($reportname);

    // Set the customer's Bill To address
    $customerAddress = new AnetAPI\CustomerAddressType();
    $customerAddress->setFirstName($cc_first);
    $customerAddress->setLastName($cc_last);
    $customerAddress->setCompany("");
    $customerAddress->setAddress($cc_addr);
    $customerAddress->setCity($cc_city);
    $customerAddress->setState($cc_state);
    $customerAddress->setZip($cc_zip);
    $customerAddress->setCountry("USA");

    // Set the customer's identifying information
    $customerData = new AnetAPI\CustomerDataType();
    $customerData->setType("individual");
    $customerData->setId($_SESSION['sn_user_id']);
    $customerData->setEmail($cc_email);
	
    // Add values for transaction settings
    $duplicateWindowSetting = new AnetAPI\SettingType();
    $duplicateWindowSetting->setSettingName("duplicateWindow");
    $duplicateWindowSetting->setSettingValue("60");
	
/*
    // Add some merchant defined fields. These fields won't be stored with the transaction,
    // but will be echoed back in the response.
    $merchantDefinedField1 = new AnetAPI\UserFieldType();
    $merchantDefinedField1->setName("Association");
    $merchantDefinedField1->setValue($assnname);

    $merchantDefinedField2 = new AnetAPI\UserFieldType();
    $merchantDefinedField2->setName("Home Address");
    $merchantDefinedField2->setValue($homeaddr);
*/
    // Create a TransactionRequestType object and add the previous objects to it
    $transactionRequestType = new AnetAPI\TransactionRequestType();
	$transactionRequestType->setTransactionType("authOnlyTransaction"); 
    $transactionRequestType->setAmount($pmtamt);
    $transactionRequestType->setOrder($order);
    $transactionRequestType->setPayment($paymentOne);
    $transactionRequestType->setBillTo($customerAddress);
    $transactionRequestType->setCustomer($customerData);
    $transactionRequestType->addToTransactionSettings($duplicateWindowSetting);
//    $transactionRequestType->addToUserFields($merchantDefinedField1);
//    $transactionRequestType->addToUserFields($merchantDefinedField2);

    // Assemble the complete transaction request
    $request = new AnetAPI\CreateTransactionRequest();
    $request->setMerchantAuthentication($merchantAuthentication);
    $request->setRefId($refId);
    $request->setTransactionRequest($transactionRequestType);

    // Create the controller and get the response
    $controller = new AnetController\CreateTransactionController($request);
    $response = $controller->executeWithApiResponse(\net\authorize\api\constants\ANetEnvironment::PRODUCTION);

    if ($response == null) die('Response was null.');

    if ($response != null) {
		die($response);
		$transResult = $response->getMessages()->getResultCode();
if ($transResult == null) die("No transResult");
if ($transResult == "Error") {
    $tresponse = $response->getTransactionResponse();
			die($tresponse);
	$transCode = $tresponse->getResponseCode();
	die($transresult . ": " . $transCode);
// Fatal error: Uncaught Error: Call to a member function getResponseCode() on null in D:\wwwroot\adi\software\adiCheckout.php:214 
}
die($transResult);
        // Check to see if the API request was successfully received and acted upon
        if ($transResult == "Ok") {
            // Since the API request was successful, look for a transaction response
            // and parse it to display the results of authorizing the card
            $tresponse = $response->getTransactionResponse();
        
            if ($tresponse != null && $tresponse->getMessages() != null) {
				$transID = $tresponse->getTransId();
				$transCode = $tresponse->getResponseCode();
				$transAuth = $tresponse->getAuthCode();
				$transMsg =  $tresponse->getMessages()[0]->getDescription();
				$transMsgCode = $tresponse->getMessages()[0]->getCode();
				$transAVS = $tresponse->getavsResultCode();
				$transCVV = $tresponse->getcvvResultCode();
				if ($cam_cc_mode == "Test") {
					echo "<br> Successfully created transaction with Transaction ID: " . $tresponse->getTransId();
					echo "<br> Transaction Response Code: " . $tresponse->getResponseCode();
					echo "<br> Message Code: " . $tresponse->getMessages()[0]->getCode();
					echo "<br> Auth Code: " . $tresponse->getAuthCode();
					echo "<br> Description: " . $tresponse->getMessages()[0]->getDescription();
				}
				$err = "success";
				
				// Update orders with agent info. Only do this if transaction was successful.
				if ($ord_rqstr_email == $cc_email) {
					$thirdparty = 'N';
				} else {
					$thirdparty = 'Y';
				}
				$payorcomp = '';
				$payorname = $cardholder;
				$payoremail = $cc_email;
				$payorphone = $cc_phone;

				$sql = 'UPDATE orders SET ord_3rd_party_pmt = "' . $thirdparty . '", ord_payor_name = "'
						. $payorname . '", ord_payor_company = "' . $payorcomp . '", ord_payor_email = "'
						. $payoremail . '", ord_payor_phone = "' . $payorphone . '" '
						. 'WHERE ord_id = ' . $ord_id . ';';
				$qry = mysqli_query($conn2, $sql);
				if (!$qry) {
					trigger_error("Failed to update orders 3rd party info:\r\n  Err: " 
						. mysqli_error($conn2) . "\r\n  SQL: " . $sql . "\r\n");
				}
				
				// Post the payment.
/*	
	PostPayment() updates orders, adds stats record, adds history record, and sends email.

	function PostPayment($pmtOrd=0, $pmtType="Credit Card", $pmtAmt=0, $pmtNew='Old', 
				$pmtNum='', $pmtHold='Charge', $pmtAuth='', $pmtLast4='', $pmtTime='',
				$autodeliver=false)
		$pmtNew is 'Old' for orders entered earlier, 'New' for payment when entered.
			We allow 10 minutes from entry to be considered 'New'. Acknowledgement
			email is sent for 'New', Payment email for 'Old'.
		$pmtNum is the transaction ID just generated.
		$pmtHold is 'Hold' or 'Charge'. For pre-auths, it should be 'Hold'.
		$autodeliver should always be false.
		
		returns "success" or error message.
*/	
				$success = PostPayment($ord_id, "Credit Card", $pmtamt, $pmtOld,
					$transID, "Hold", $transAuth, $last4, date('m/d/Y H:i:s', time()), false); 
					
				if ($success != "success") {
					trigger_error("PostPayment() failed for order ID " . $ord_id
						. "\r\n  Reason: " . $success . "\r\n");
					if ($cam_cc_mode == "Test") echo '<br> PostPayment failed. Reason: ' . $success;
					$err = '<span style="color:red"><b>Important!</b></span><br><br>'
						. "The transaction was approved but we were not able to post "
						. "the payment to the order.<br><br>"
						. "You should contact us immediately at (877) 278-5188 so that "
						. "we can make the correction. Be sure to have your order number, "
						. $ord_number . ", available when you call.";
				}

			} else {
				// Return there but transresult was not OK
				if ($cam_cc_mode == "Test") echo "<br>Transaction Failed";
				if ($tresponse->getErrors() != null) {
					$transMsgCode = $tresponse->getErrors()[0]->getErrorCode();
					$transMsg = $tresponse->getErrors()[0]->getErrorText();
					echo "<br> Error Code  : " . $tresponse->getErrors()[0]->getErrorCode();
					echo "<br> Error Message : " . $tresponse->getErrors()[0]->getErrorText();
				}
				$err = 'Card Declined<br><br>'
					. "The reason given was: " . $transMsg;
			}		
		} else {
			// Or, print errors if the API request wasn't successful
			$err .= "<br>Transaction Failed.";
			$tresponse = $response->getTransactionResponse();
		
			if ($tresponse != null && $tresponse->getErrors() != null) {
				$transErrorCode = $tresponse->getErrors()[0]->getErrorCode();
				$transMsg = $tresponse->getErrors()[0]->getErrorText();
				if ($cam_cc_mode == "Test") {
					echo "<br> Error Code  : " . $tresponse->getErrors()[0]->getErrorCode();
					echo "<br> Error Message : " . $tresponse->getErrors()[0]->getErrorText();
				}
				$err .= "<br> Error Code  : " . $tresponse->getErrors()[0]->getErrorCode();
				$err .= "<br> Error Message : " . $tresponse->getErrors()[0]->getErrorText();
			} else {
//				$transErrorCode = $tresponse->getMessages()->getMessage()[0]->getCode();
//				$transMsg = $tresponse->getMessages()->getMessage()[0]->getText();
				$transErrorCode = 99;
				$transMsg = "(No return from API.)";
				if ($cam_cc_mode == "Test") {
					echo "<br> Error Code  : " . $response->getMessages()->getMessage()[0]->getCode();
					echo "<br> Error Message : " . $response->getMessages()->getMessage()[0]->getText();
				}
				$err = 'Our Apologies<br><br>'
				. "Our card processor encountered an error. If the problem persists, "
				. " please contact us at (877) 278-5188. Be sure to have your order number, "
				. $ord_number . ", available when you call.";
			}
		} // end of return there, trans was successful or not
		
    } else {
		if ($cam_cc_mode == "Test") echo  "<br>No response returned.";
		$transResult = "Error";
		$transMsg = "No response from card processor API.";
		$err .= 'Our Apologies<br><br>'
		. "We were unable to communicate with our card processor. If the problem persists, "
		. " please contact us at (877) 278-5188. Be sure to have your order number, "
		. $ord_number . ", available when you call.";
    } // end of response test

	// update the pfp record with the results.
	$sql = 'UPDATE pfp_data SET pfp_result = "' . $transResult . '", pfp_cvv_code = "'
		. $transCVV . '", pfp_avs_code = "' . $transAVS . '", pfp_pnref = "'
		. $transID . '", pfp_auth = "' . $transAuth . '", pfp_msg = "' . $transMsg .'" '
		. 'WHERE pfp_id = ' . $pfpRec . ';';
	$qry = mysqli_query($conn2, $sql);
	if (!$qry) {
		trigger_error("Failed to update pfp_data with transaction details:\r\n"
			. "  Error: " . mysqli_error($conn2) . "\r\n  SQL: " . $sql . "\r\n");
		echo "<br><br>pfp update failed.";
	}
	
	mysqli_close($conn2);
	
    return $err;	// This is "success" or html of error.
} // end of authorizeCreditCard()

if (!defined('DONT_RUN_SAMPLES')) {
//    authorizeCreditCard("2.23");
}

// ** END OF SAMPLE CODE

$bad = '';
$err = '';		// html - why?
$msg = '';
$txt = '';
$pmtamt = 0;
$focus = '';

// Verify needed session vars are present.
$ary = array(
	'sn_order', 
	'sn_user_type', 
	'sn_user_id',
	'sn_vialink',
	'cc_tries',
	'cc_agent_name',
	'cc_agent_company',
	'cc_agent_email',
	'cc_agent_phone',
	'cc_IsAgent'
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
	$bad .= "User was " . $_SESSION['sn_user_id'] . ". IP was " . UserIP();	
	trigger_error($bad);
	$err = "We're sorry, but we cannot process your payment at this time.<br>'
		. Please try your transaction later.";
	$action = "return";
}

if ($err == '') {
	// Initialize local variables.
	$oid 	 = $_SESSION['sn_order'];
	$ut 	 = $_SESSION['sn_user_type'];
	$linked  = $_SESSION['sn_vialink'] == 'Y';
	$isAgent = $_SESSION['cc_IsAgent'] == 'Y';
	$cc_tries= $_SESSION['cc_tries'];

	$agentName 		= $_SESSION['cc_agent_name'];
	$agentCompany 	= $_SESSION['cc_agent_company'];
	$agentEmail 	= trim($_SESSION['cc_agent_email']);
	$agentPhone 	= $_SESSION['cc_agent_phone'];
	$agentZip		= $_SESSION['cc_agent_zip'];

	$aryMonths = array("01", "02", "03", "04", "05", "06", "07", "08", "09", "10", "11", "12");
	$aryYears = array();
	for($x = date("Y", time()); $x < date("Y", time()) + 8; $x++) {
		$aryYears[] = $x;
	}

	// verify needed session vars are present.
	if (isset($_SESSION['sn_user_name']) && $_SESSION['sn_user_name'] > '') {
		$user = $_SESSION['sn_user_name'];
	} elseif (isset($_SESSION['sn_user_short_name']) && $_SESSION['sn_user_short_name'] > '') {
		$user =	$_SESSION['sn_user_short_name'];
	} else {
		$user = "(unknown)";
	}

	$cc_first 	= NullPost('cc_first');
	$cc_last 	= NullPost('cc_last');
	$cc_addr 	= NullPost('cc_addr');
	$cc_city	= NullPost('cc_city');
	$cc_state	= NullPost('cc_state');
	$cc_zip		= NullPost('cc_zip');
	$cc_type	= NullPost('cc_type');
	$cc_card	= NullPost('cc_card');
	$cc_expM	= NullPost('cc_expM');
	$cc_expY	= NullPost('cc_expY');
	$cc_code	= NullPost('cc_code');
	$cc_email	= NullPost('cc_email');
	$cc_phone	= NullPost('cc_phone'); 

	if ($cc_expM == "") $cc_expM = date("m", time());
	if ($cc_expY == "") $cc_expY = date("Y", time());

	$conn = ConnectDB();

		// Get the order data.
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
		$err = 'System Error<br><br>'
			. "We could not retrieve the information for this order. Please try again later.";
	
	} elseif (mysqli_num_rows($qry) == 0) {
	
		// Remember: Order has already been entered.
		trigger_error("Good query, but no order info returned for order ID " . $oid);
		mysqli_free_result($qry);
		$err = 'Order Not Found<br><br>'
			. "We could not retrieve the information for this order. Please try again later.";
	
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
	}
	mysqli_close($conn);
} // end of no errors before query
		
// REMOVE FOR LIVE PROCESSING
// $cam_cc_mode = "Test";

if ($err == '' && !isset($_POST['action']) && !$isAgent && $_SESSION['sn_user_id'] > 0) {
	// if error occurs here, ignore because user will enter info.
	$conn = ConnectDB();
	$sql = 'SELECT * FROM users WHERE user_id = ' . $_SESSION['sn_user_id'] . ';';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed when retrieving user info:\r\n  Error: "
			. mysqli_error($conn) . '\r\n  SQL:  ' . $sql . '\r\n');
	} else {
		if (mysqli_num_rows($qry) == 0) {
			trigger_error("No user record found:\r\n  SQL:  " . $sql . '\r\n');
		} else {
			$row = mysqli_fetch_assoc($qry);
			$row = ReadPrep($row);
			extract($row);
			$cc_first = trim($user_first . ' ' . $user_middle);
			$cc_last = $user_last;
			$cc_addr = $user_address;
			$cc_city = $user_city;
			$cc_state= $user_state;
			$cc_zip  = $user_zip;
			$cc_email= $user_email;
			$cc_phone= $user_phone_pri;
		}
		mysqli_free_result($qry);
	}
	mysqli_close($conn);
} // end of no errors
		
if ($err == '') {			
	$camname = HTMLPrep($cam_name);
	$assnname = HTMLPrep($ca_alias);

	// Format product name. This is passed to Payeezy as x_user_1.
	$reportname = $prod_display_name;
	$txt = '';
	if ($ord_adden_id > 0 || $ord_lender_id > 0) {
		if ($ord_adden_id > 0) {
			$txt = " with " . $adden_name . " Addendum";
		}
		if ($ord_lender_id > -1) {
			if ($txt > '') $txt .= " and ";
			else $txt .= " with ";
			if ($ord_lender_id == 0) $txt .= "Manual Form for ";
			else $txt .= " Automated Lender Form for ";
			if ($ord_lender_id == 0) $txt .= $uploads_bank;
			else $txt .= $lender_name;
		}
		$reportname .= $txt;
	}
	if ($ord_update_for > '') $reportname = "Updated " . $reportname;
	
	// Format home street address. This is passed to AuthorieNet as an aux field.
	$homeaddr = trim($ord_home_house . " " . $ord_home_street);
	if ($ord_home_unit > '') $homeaddr .= " " . $ord_home_unit;
	
	$pmtamt = $ord_fee_balance_due;
		
} // end of no errors

if ($err == '' && $action == 'process') {
	if ($cc_first == '' || $cc_last == '') {
		$msg .= " - Both first and last names are required.<br>";
		if ($cc_first == '') $focus = 'cc_first';
		else $focus = 'cc_last';
	}
	if ($cc_addr == '' || $cc_city == '' || $cc_state == ''
			|| $cc_zip == '') {
		$msg .= " - You must proviee a complete billing address.<br>";
		if ($focus == '') {
			if ($cc_addr == '') $focus = 'cc_addr';
			elseif ($cc_city == '') $focus = 'cc_city';
			elseif ($cc_state == '') $focus = 'cc_state';
			elseif ($cc_zip == '') $focus = 'cc_zip';
		}
	}

	if ($cc_email == '') {
		$msg .= " - The cardholder's email is required.<br>";
		if ($focus == '') $focus = 'cc_email';
	}

	if ($cc_phone == '') {
		$msg .= " - The cardholder's phone number is required.<br>";
		if ($focus == '') $focus = 'cc_phone';
	}
	
	if ($cc_type == '') {
		$msg .= " - Please tell us the type of card you are using.<br>";
		if ($focus == '' && $cc_type = '') $focus = 'cc_type';
	} elseif ($cc_card > '') {
		$cc_card = trim($cc_card);
		$cc_card = str_replace(" ", "", $cc_card);
		$cc_card = str_replace("-", "", $cc_card);
		$badcard = '';
		if (!is_numeric($cc_card)) {
			$msg .= " - The card number is invalid.<br>";
			$badcard = 'cc_card';
		} elseif ($cc_type == "A") {
			// AmEx
			if (strlen($cc_card) != 15 || substr($cc_card,0,1) != "3") {
				$msg .= " - The AmEx card number is not valid.<br>";
				$badcard = 'cc_card';
			} else {
				$cc_card = substr($cc_card,0,4) . " " . $cc_card = substr($cc_card,4,6)
					. $cc_card = substr($cc_card,10);
			}
			if (strlen($cc_code) != 4 || !is_numeric($cc_code)) {
				$msg .= " - The AmEx CVV is not valid.<br>";
				$badcard = 'cc_code';
			}
		} else {
			if (strlen($cc_card) != 16) {
				$msg .= " - The card number is not valid.<br>";
				$badcard = 'cc_card';
			} elseif ($cc_type == "V" && substr($cc_card,0,1) != "4") {
				$msg .= " - That is not a Visa card number.<br>";
				$badcard = 'cc_card';
			} elseif ($cc_type == "M" && substr($cc_card,0,1) != "5") {
				$msg .= " - That is not a Mastercard card number.<br>";
				$badcard = 'cc_card';
			} elseif ($cc_type == "D" && substr($cc_card,0,1) != "6") {
				$msg .= " - That is not a Discover card number.<br>";
				$badcard = 'cc_card';
			} else {
				$cc_card = substr($cc_card,0,4) . ' ' . substr($cc_card,4,4)
					. ' ' . substr($cc_card,8,4) . ' ' . substr($cc_card,12);
			}
			if (strlen($cc_code) != 3 || !is_numeric($cc_code)) {
				$msg .= " - The CVV is not valid.<br>";
				$badcard = 'cc_code';
			}
		}
	} else {
		$msg .= " - The card number is missing.<br>";
		if ($focus == '') $focus = 'cc_card';
	}
	if ($focus == '' && $badcard > '') $focus = $badcard;
	
	if (!is_numeric($cc_expM) || !is_numeric($cc_expY)) {
		$msg .= " - The expiration date is not valid.<br>";
		if ($focus == '') $focus = 'cc_expM';
	} else {
		$tst = strtotime($cc_expM . "/01/" . $cc_expY . " + 1 month");
		if ($tst < time()) {
			$msg .= " - The expiration date is in the past.<br>";
			if ($focus == '') $focus = 'cc_expM';
		}
	}
	
	if ($msg > '') {
		$msg = "Please correct the following:<br>" . $msg;
		$action = '';
	}
}	// end of no errors and action = process

if ($action == "process" && $msg == '' && $err == '') {
	$r = authorizeCreditCard($pmtamt);
	if ($r == "success") {
		$err = "The transaction was successful.<br>Thank you for making the payment.";
		$action = "return";
	} else {
		$cc_tries++;
		$_SESSION['cc_tries'] = $cc_tries;
		if ($cc_tries > 2) {
			$err = "The number of allowed attemps has been exceeded.<br>"
				. "Please come back when you have valid card information.";
			$action = "return";
		} else {
			$err = $r;
			$msg = '';
			$action = '';
		}
	}
} // end of process, no errors, no msg

// Save session vars	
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
 <style>
    a {
        color: #a00000 !important; /* Use !important to override Bootstrap */
    }
	.custom-radio {
		background-color: #999999;
		border:none;
	}
 </style>


<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">

<title>Order Checkout</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

function ChangedEmail()
{
	var email = document.getElementById("cc_email").value;
	var email = trim(email.toLowerCase());
	var email2 = "<?php echo $agentEmail;?>";
	if (email == "condosafeinfo@corelogic.com" || email == "condosafe@corelogic.com") {
		document.getElementById("cc_email").value = '';
		alert("Please enter the cardholder's email address.");
		return;
	}
	document.getElementById("cc_email").value = email;
	if (email > '') {
		var r = verifyEmail(email);
		if (r > '') {
			alert("That email address is invalid. Reason:\r  " + r);
			document.getElementById("cc_email").value = '';
		} else if (email == email2) {
			alert("As you are entering the payment for someone else, your email\rcannot be used here.\rEnter the cardholder's email.");
			document.getElementById("cc_email").value = '';
		}
	}
}

function ChangedPhone(ctl)
{
	var checkedPhone = verifyPhone(ctl.value);
	if (checkedPhone == "bad") alert ("Please correct the format of the phone number.");
	else ctl.value = checkedPhone;
}

function ChangedType()
{
	var txt = "CVV (3 digits on back)";
	if (RadioGet(document.adiCheckout['cc_type']) == "A") {
		txt = "CVV (4 digits on front)";
	}
	var label = document.querySelector("label[for=cc_code]");
	label.textContent = txt;
}

function SubmitIt(type) {
	if (type == undefined) {
		alert("No type for SubmitIt.");
		return;
	}
	document.getElementById('action').value = type;
	var msg = "<?php echo $msg;?>";
	if (type == 'cancel') {
		if (confirm("Are you sure that you want to cancel this payment?\n" +
			"Click OK to cancel this payment or Cancel to finish it.")) {
			var delivered = "<?php echo $ord_status;?>";
			if (delivered == "Delivered") {
				alert("Please return as soon as possible and make the payment.");
			} else {
				alert("Remember: No work will be done on the order until payment is received.");
			}
		}
	}
	document.adiCheckout.submit();
}

</script>

</head>
<body>

<div class="container">
<?php PageHeader('Checkout');?>
	<form name="adiCheckout" action="adiCheckout.php" method="post">
		<div class="row">
			<input type="hidden" name="action" id="action" value="<?php echo $action;?>">
		</div>
		<p id="diverr" style="color:red; font-weight:bold; display:none"></p>
	
	  <div id="inputfields">
		<div class="row" id="div10">
             <div class="col-md-12">
          		<h4 class="md-6 md-4">Cardholder Information</h4>
			 </div>
		</div>

		<div class="row" id="div1">
		  <div class="col-md-3">
			<label for="cc_first"><b>Name as it appears on card</b><br>First Name</label>
			<input type="text" class="form-control" id="cc_first" name="cc_first" placeholder="" 
				value="<?php echo $cc_first;?>">  
			<div class="invalid-feedback">
			  Valid first name is required.
			</div>
		  </div>
		  <div class="col-md-3">
			<label for="cc_last"><br>Last Name</label>
			<input type="text" class="form-control" id="cc_last" name="cc_last" placeholder="" 
				value="<?php echo $cc_last;?>">  
			<div class="invalid-feedback">
			  Valid last name is required.
			</div>
		  </div>
        </div>
		<div class="row" id="div2">
            <div class="col-md-6 md-4">
              <label for="cc_addr">Card Billing Address</label>
              <input type="text" class="form-control" id="cc_addr" name="cc_addr" 
					value="<?php echo $cc_addr;?>">  
              <div class="invalid-feedback">
                Please enter your billing address.
              </div>
            </div>
		</div>
		<div class="row" id="div3">
            <div class="col-md-2">
              <label for="cc_city">City</label>
              <input type="text" class="form-control" id="cc_city" name="cc_city" 
				value="<?php echo $cc_city;?>">  
              <div class="invalid-feedback">
                Please enter your billing address.
              </div>
            </div>
			 <div class="col-md-1">
                <label for="cc_state">State</label>
                <select class="custom-select d-block w-100" id="cc_state" name="cc_state">  
                    <option value=""<?php if ($cc_state == "") echo ' selected';?>></option>
                    <?php StatesList2 ($cc_state, "USA", false); ?>
				</select>
                <div class="invalid-feedback">
                  Please provide a valid state.
                </div>
             </div>
            <div class="col-md-2">
                <label for="cc_zip">Zip</label>
                <input type="text" class="form-control" id="cc_zip" name="cc_zip"
					placeholder="" value="<?php echo $cc_zip;?>">  
                <div class="invalid-feedback">
                  Zip code is required.
                </div>
            </div>
        </div>

		<div class="row" id="div4">
			<div class="col-md-3">
			  <label for="cc_email">Cardhoder's Email</label>
			  <input type="email" class="form-control" id="cc_email" name="cc_email"
					placeholder=""
					value="<?php echo $cc_email;?>" onchange="ChangedEmail()">
<!--
			  <div class="invalid-feedback">
				Please enter cardholder's email addresss.
			  </div>
-->
			</div>
			<div class="col-md-2">
			  <label for="cc_phone">Cardhoder's Phone</label>
			  <input type="text" class="form-control" id="cc_phone" name="cc_phone" 
				placeholder="" value="<?php echo $cc_phone;?>" 
				onchange="ChangedPhone(this)">  
			  <div class="invalid-feedback">
				Please enter cardholder's phone number.
			  </div>
			</div>
		</div>
		<hr class="mb-4">
		<hr class="mb-4">

		<h4 class="md-6 md-4" id="div5">Credit Card Information</h4>
		<hr class="mb-4">

        <div class="row" id="div6">
            <div class="col-md-8">
                <label for="cc-type">Credit Card Type</label><br>
				
                <div class="form-check">
                    <input class="form-check-input custom-radio" type="radio" id="cc_type" name="cc_type" 
						value="V"<?php if ($cc_type == "V") echo " checked";?>
						onclick="ChangedType()">
                    <label class="form-check-label" for="cc_visa">Visa</label>
				</div>
                <div class="form-check">
                    <input class="form-check-input custom-radio" type="radio" id="cc_type" name="cc_type" 
						value="M"<?php if ($cc_type == "M") echo " checked";?>
						onclick="ChangedType()">
                    <label class="form-check-label" for="cc-master">Mastercard</label>
				</div>
                <div class="form-check">
                    <input class="form-check-input custom-radio" type="radio" id="cc_type" name="cc_type" 
						value="D"<?php if ($cc_type == "D") echo " checked";?>
						onclick="ChangedType()">
                    <label class="form-check-label" for="cc-discover">Discover</label>
				</div>
                <div class="form-check">
                    <input class="form-check-input custom-radio" type="radio" id="cc_type" name="cc_type" 
						value="A"<?php if ($cc_type == "A") echo " checked";?>
						onclick="ChangedType()">
                    <label class="form-check-label" for="cc-amex">American Express</label>
				</div>
				<div class="invalid-feedback">You must select a card type.</div>
            </div>
        </div>
        <hr class="mb-4">
     	<div class="row"id="div7">
            <div class="col-md-6 md-4">
                <label for="cc_card">Card Number</label>
                <input type="text" class="form-control" id="cc_card" name="cc_card" placeholder="" 
					value="<?php echo $cc_card;?>">  
                <div class="invalid-feedback">
                  Credit card number is required
                </div>
            </div>
        </div>
		
		<div class="row" id="div8">
		  <div class="col-md-2">
			<label for="cc_expM">Expiration Month</label>
			<select class="custom-select d-block w-50" id="cc_expM" name="cc_expM">  
				<?php OptionsFromArray($aryMonths, $cc_expM); ?>
			</select>
		  </div>
		  <div class="col-md-2">
			<label for="cc_expY">Expiration Year</label>
			<select class="custom-select d-block w-50" id="cc_expY" name="cc_expY">  
				<?php OptionsFromArray($aryYears, $cc_expY); ?>
			</select>
		  </div>
		  <div class="col-md-2">
			<label for="cc_code">CVV (<?php if ($cc_type == "A")
				echo "4 digits on front"; else echo "3 digits on back";?>)</label>
			<input type="text" class="form-control" id="cc_code" name="cc_code" 
				placeholder="" value="<?php echo $cc_code;?>">  
			<div class="invalid-feedback">
			  Security code required
			</div>
		  </div>
		</div>
		
		<hr class="mb-4">
		<div class="row input-group" id="div9">
			<div class="col-md-2">    
				<button class="btn btn-danger"   // btn-block
					onclick="SubmitIt('process')">Make Payment</button>
			</div>
			<div class="col-md-3">
				<button class="btn btn-danger"
				onclick="SubmitIt('cancel')">Cancel</button>
			</div>
		</div>
	  </div>
	<div class="row input-group" id="altbtns" style="display:none; text-align:center">
		<div id='tryagain' class="col-md-2">    
			<button class="btn btn-danger"
				onclick="SubmitIt('')">Try Again</button>
		</div>
		<div id="returnbtn" class="col-md-3">    
			<button class="btn btn-danger"
				onclick="SubmitIt('return')">Return</button>
		</div>
	</div>
    </form>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>

<script type="text/javascript">

	var actn = "<?php echo $action;?>";
	var err = "<?php echo $err;?>";	// ususally html
	var msg = "<?php echo $msg;?>"; // html but converted to plain text below
	var tries = <?php echo $cc_tries;?>;
	
	if (actn == "return") {
		alert(err.replaceAll("<br>", "\n"));
		SubmitIt("return");
	}

	// Note: Message for action 'cancel' is handled by SubmitIt().
	
	if (err > '') {
		document.getElementById("inputfields").style.display="none";
		document.getElementById("diverr").style.display = "";
		document.getElementById("diverr").innerHTML = err;
		document.getElementById("altbtns").style.display = "";
		if (tries > 2) document.getElementById("tryagain").style.display = "none";
	} else {
		var fld = "<?php echo $focus;?>";
		if (fld > '') document.getElementById(fld).focus();
	}
	
	document.getElementById('action').value = actn;

	if (msg > "") {
		alert(msg.replaceAll("<br>", "\n"));
	}
	
</script>

</body>
</html>


