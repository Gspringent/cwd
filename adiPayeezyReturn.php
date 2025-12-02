<?php

include_once("adiInclude.php");
include_once("adiIncludePayments.php");
include_once("adiIncludeEmails.php");
include_once("adiIncludeInspEmails.php");

//SessionSet(false, "adiPayeezyReturn");

// NOT USED BY NEW SYSTEM.

/*
	This page is called by Payeezy after a transaction attempt.  Data is sent via a POST
	  to this page and contains the fields needed to update the database.
	  
	NO DATA IS RETURNED IF CUSTOMER CANCELS PAYMENT. In that case, session can be 
	  identified by using cookie cc_session.

	Credit Card cookie logic:
		adiPaymentTerms is called from adiLinkHandler, adiOrderInfo, adiPaymentEntry, 
		  adiNewOrder4 (public users), and adiNewOrder5 (clients and admins). All of these 
		  pages set cookie 'cc_test' to 'terms' prior to calling that page.
		Upon a page being loaded, a test is done to be sure the correct value is there, then the cookie 
		  is set to 'used'. If it has the wrong value, the user has used the browser's Back button.
    	If normal processing occurs (the payment is not cancelled), the cookie is set as follows:
  		  adiPaymentTerms sets the cookie to 'link' prior to calling adiPayeezyLink.
		  adiPayeezyLink sets the cookie to 'return' prior to sending user to Payeezy.
		  Payeezy returns the user to adiPayeezyReturn where it expects the cookie to be 'return'.

		Payeezy Link adds a record to table cc_sessions containing a carrot & bar delimited field
		  with the elements from $_SESSION. If there is no active session, this page uses cookie 
		  cc_id to retrieve that string and load the session variables. Info for cardholder and
		  agent are now session vars versus cookies.
	
	2024-08-08 - Replaced ADI emails with new ones.

Following is example return data for an approved transaction:
	x_response_code: 1
	x_response_subcode: S
	x_response_reason_code: 1
	x_response_reason_text: Transaction has been approved
	x_auth_code: ET135080
	x_avs_code: 2
	x_trans_id: 2231433524
	x_invoice_num: TST_00080062
	x_description:
	x_amount: 163.00
	x_fee_amount:
	x_method:
	x_type: AUTH_ONLY
	x_cust_id: ng2oqb8dstjb96h0hvleglngdl
	x_first_name:
	x_last_name:
	x_company:
	x_address: 23 Any St
	x_city: Anytown
	x_state: Alabama
	x_zip: 33333
	x_country: United States
	x_phone: (336) 719-2254
	x_fax:
	x_email: bruce@springthorpe.org
	x_ship_to_first_name:
	x_ship_to_last_name:
	x_ship_to_company:
	x_ship_to_address:
	x_ship_to_city:
	x_ship_to_state:
	x_ship_to_zip:
	x_ship_to_country:
	x_tax:
	x_duty:
	x_freight:
	x_tax_exempt:
	x_po_num: TST_00080062
	x_reference_3: Loan # 88564
	x_cvv2_resp_code: M
	x_cavv_response:
	x_ecommerce_flag:
	enable_level3_processing:
	tax_rate:
	discount_amount:
	alternate_tax:
	exact_ctr: ========== TRANSACTION RECORD ========== Association Data, Inc. DEMO0396 , AL United States TYPE: Pre-Authorization ACCT: Mastercard $ 163.00 USD CARDHOLDER NAME : Bruce Springthorpe CARD NUMBER : ############4444 DATE/TIME : 19 Nov 17 15:17:05 REFERENCE # : 03 000820 M AUTHOR. # : ET135080 TRANS. REF. : TST_00080062 Approved - Thank You 100 Please retain this copy for your records. Cardholder will pay above amount to card issuer pursuant to cardholder agreement. ========================================
	exact_wsp_version: 1.7
	x_MD5_Hash: eab8c9289d86d00df419bc0ef0762d55
	x_login: WSP-ASSOC-T9L1bABuBQ
	x_fp_sequence: 190865
	x_fp_timestamp: 1511122514
	x_currency_code: USD
	x_user1: Lender+Information
	x_user2: Sample+Condominium+Assn.
	x_user3: 9876+Condo+Ave+1402
	x_email_customer: FALSE
	x_show_form: PAYMENT_FORM
	Transaction_Type: 01
	DollarAmount: 163.0
	SurchargeAmount: 0
	Card_Number: ############4444
	Transaction_Tag: 2231433524
	Authorization_Num: ET135080
	Expiry_Date: 1020
	CardHoldersName: Bruce Springthorpe
	CVD_Presence_Ind: 1
	ZipCode:
	Tax1Amount:
	Tax1Number:
	Tax2Amount:
	Tax2Number:
	Secure_AuthRequired: 0
	Secure_AuthResult: 0
	Ecommerce_Flag:
	XID:
	CAVV_Algorithm: 0
	Reference_No: TST_00080062
	Customer_Ref: TST_00080062
	Reference_3: Loan # 88564
	Language: 0
	Client_IP: 173.94.156.156
	Client_Email: bruce@springthorpe.org
	Transaction_Error: false
	Transaction_Approved: YES
	EXact_Resp_Code: 00
	EXact_Message: Transaction Normal
	Bank_Resp_Code: 100
	Bank_Message: Approved
	Bank_Resp_Code_2:
	SequenceNo: 000820
	AVS: 2
	CVV2: M
	Retrieval_Ref_No: 6515544
	CAVV_Response:
	TransactionCardType: MASTERCARD
	MerchantName: Association Data, Inc. DEMO0396
	MerchantAddress:
	MerchantCity:
	MerchantProvince: Alabama
	MerchantCountry: United States
	MerchantPostal:
*/

function ExitCleanup($id=-1)
{
//	if (isset($_COOKIE['cc_id'])) DeletePaymentSession($_COOKIE['cc_id']);
//	ClearPaymentCookies(true);
//	if ($id > 0) DeletePaymentSession($id);
	if (isset($_SESSION)) {
		foreach($_SESSION as $i => $v) {
			if (substr($i, 0, 3) == "cc_") unset($_SESSION[$i]);
		}
	}
	unset($_SESSION['sn_inspector']);
	unset($_SESSION['sn_new_inspector']);
	unset($_SESSION['sn_email_to']);
}

$action 				= NullPost('action');
$nextpage				= NullPost('nextpage');

$err 					= '';
$errheading 			= '';
$err2					= ''; 		// these are used for multiple charges/pre-approvals
$errheading2			= ''; 		// they allow processing to continue but are displayed in page body.
$declined_but_approved	= false;	// used to advise that hold will appear on card.
$conn 					= ConnectDB();
$data 					= array();
$ip 					= UserIP();
$txt 					= "";
$msg 					= "";	// this is for alert boxes shown only to clients.  uses \\n.
$autodel 				= false;
$transtime				= date('Y-m-d H:i:s', time());
$cam_cc_mode			= "Test";
$cam_auto_deliver_days	= 0;
$newphone				= "";
$ord_payment_received 	= "";
$ord_number 			= "";
$ord_payment_method 	= "";
$ord_delivered_time 	= "";
$ord_status 			= "";
$camname 				= "";
$assnname 				= "";
$hold 					= "";	// Pre-approval or Charge transaction
$report_name 			= "";
$addr 					= "";
$csz 					= "";
$deleteDate 			= "";
$eml 					= false;
$cam_phone_main			= "";
$response				= "";
$tries					= 0;
$un 					= -1;
$ut						= "(unknown)";
$uname					= '';
$oid					= -1;
$return_there			= false;	// true if valid x_response_code was returned
$pfp_id					= -1;
$newemail				= '';
$agentName				= '';
$agentEmail				= '';
$agentPhone				= '';

$browser 				= BrowserVerify();

// Payeezy fields.
$Bank_Message			= "";
$EXact_Message			= "";
$Authorization_Num		= "";
$Bank_Resp_Code 		= "999";
$Card_Number			= '';
$CardHoldersName		= "";
$CVV2 					= '';
$EXact_Resp_Code		= "";
$Transaction_Tag		= '';
$Transaction_Type		= "99";
$TransactionCardType	= "";
$Reference_No			= "";
$trxtype				= "";
$x_amount				= 0;
$x_avs_code				= "";
$x_cvv2_resp_code 		= "";
$x_response_code		= 0;
$x_cust_id				= -1;

// These are used for building error emails.
$errBody				= "";
$errSubject				= "";

/*
RESPONSE CODES from x_response_code
-1 	= Cancelled (value set by us)
 1	= Approved
 2	= Declined
 3	= Payeezy System Error
*/

$cvv_codes = array(
	"M" => "CVV is OK.",
	"N" => "CVV is incorrect.",
	"P" => "CVV was not processed.",
	"S" => "CVV was not provided.",
	"U" => "Card issuer does not process CVV."
);

$avs_codes = array(
	"X" => "Exact match with 9 digit zip.",
	"Y" => "Exact match with 5 digit zip.",
	"A" => "Address match only.",
	"W" => "9 digit zip match only.",
	"Z" => "5 digit zip match only.",
	"N" => "No address or zip match.",
	"U" => "Address unavailable.",
	"G" => "Non-North American issuer, does not participate in AVS.",
	"R" => "Card issuer system unavailable.",
	"E" => "Not a Mail\Phone order.",
	"S" => "AVS service not supported.",
	"Q" => "Bill-to address did not pass edit checks.",
	"D" => "International street address and postal code match.",
	"B" => "International street address match, postal code not verified due to incompatable formats.",
	"C" => "International street address and postal code not verified due to incompatable formats.",
	"P" => "International postal code match, street address not verified due to incompatable format.",
	"1" => "Cardholder name matches.",
	"2" => "Cardholder name, billing address, and postal code match.",
	"3" => "Cardholder name and billing postal code match.",
	"4" => "Cardholder name and billing address match.",
	"5" => "Cardholder name incorrect, billing address and postal code match.",
	"6" => "Cardholder name incorrect, billing postal code matches.",
	"7" => "Cardholder name incorrect, billing address matches.",
	"8" => "Cardholder name, billing address, and postal code are all incorrect."
);

$bad_avs_codes = array(
	"N" => "No address or zip match.",
	"U" => "Address unavailable.",
	"G" => "Non-North American issuer, does not participate in AVS.",
	"R" => "Card issuer system unavailable.",
	"E" => "Not a Mail\Phone order.",
	"S" => "AVS service not supported.",
	"Q" => "Bill-to address did not pass edit checks.",
	"1" => "Billing address did not verify.",
	"5" => "Cardholder name incorrect, billing address and postal code match.",
	"6" => "Cardholder name incorrect, billing postal code matches.",
	"7" => "Cardholder name incorrect, billing address matches.",
	"8" => "Cardholder name, billing address, and postal code are all incorrect."
);

if (!isset($_POST['action'])) {
	// this is the first pass
	// capture the data from the Payeezy POST, if any.
	if (isset($_REQUEST) && count($_REQUEST) > 0) {
		$tries++;
		foreach($_REQUEST as $i => $v) {
			$data[$i] = urldecode($v);
		}
		// Clean up the elements.
		foreach($data as $i => $v) {
			// remove any double quotes from data.
			while (strpos($v, '"') !== false) {
				$v = str_replace('"', '', $v);
			}
			$data[$i] = $v;
		}
		extract($data);

		if (isset($data['Customer_Ref'])) {
			$oid = $data['Customer_Ref'];
			$oid = substr($oid, 4);
			$oid = trim($oid, "0");
		}
	
		// Validate the response.
		if (isset($data["x_response_code"]) && strlen($data["x_response_code"]) > 0
				&& is_numeric($data["x_response_code"]) && $data["x_response_code"] > 0) {
			$return_there = true;
		} 
	
	} else {
		// No return from Payeezy. 
		$x_response_code = "-1";
	}
	
	// Test the response code. If invalid, change to 3 (Payeezy system error.)
	if ($x_response_code != -1 && $x_response_code != 1 && $x_response_code != 2 && $x_response_code != 3) {
		// Unexpected response code. Build ary with field names.
		$txt = 'Unexpected response code from Payeezy - "' . $x_response_code . '": ';
		// Iteration of all fields can be eliminated once we know which specific ones to include.
		foreach ($data as $f => $v) {
			if ((strlen($txt) + strlen($f) + strlen($v)) > 1000) {	// limit is 1024
				trigger_error($txt .= "\r\n");
				$txt = 'Unexpected response code from Payeezy - Continued';
			}
			$txt .= "\r\n  [" . $f . '] => ' . $v;
		}
		trigger_error($txt .= "\r\n");
		$x_response_code = 3;
	} // end of invalid response code
	
	// Set $action.
	if 		($x_response_code == 1) 	$action = "approved";
	elseif 	($x_response_code == 2) 	$action = "declined";
	elseif 	($x_response_code == 3) 	$action = "syserror";
	elseif 	($x_response_code == -1)	$action = "cancelled";
	else 	$action = "";
} // end of first pass & load Payeezy data.

if (!isset($_POST['action'])) {
	// Still the first pass
	
	// Start Session and load variables.
	session_start();
	
	// If critical session variables are there, old session is still available.
	// If not, try to load that data from table.
	if (SessionVerify('adiPayeezyReturn')) {
		// all should be well
		$key_source = "existing session";
	} else {
		$key = -1;
		if (strlen($x_cust_id) > 0) {
			$key = $x_cust_id;
			$key_source = "Payeezy return";
		} elseif (isset($_COOKIE['cc_id'])) {
			$key = $_COOKIE['cc_id'];
			$key_source = "cookie";
		}
		if ($key < 0) {
			mysqli_close($conn);
			session_write_close();
//			trigger_error("Cancelled payment without session or cookie.");
			$err = '<span class="adiblue"><b>You cancelled the payment but we were unable to '
				. "retrieve a session or a cookie with the order information<br><br>"
				. "Please be sure that, for ADI, your browser settings "
				. "do not delete our site's cookies when you leave our site.</b></span>";
			$err = str_replace(" ", "%20", $err);
			header("location: adiLogout.php?err=" . $err);
			die("Past redirect for cancelled payment & no cookies.");
			
		} else {
			// Get session data from table.
			$sql = 'SELECT cc_session AS s FROM cc_sessions WHERE cc_id = ' . $key;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$txt = "Failed to retrieve session data from table:\r\n  Err: "
					. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n";
				$txt .= '  Key source was ' . $key_source . "\r\n";
				if ($Reference_No > '') $txt .= "  Order Number " . $Reference_No . "\r\n";
				if ($x_response_code == 1) {
					$txt .= "  TRANSACTION TYPE OF '" . $trxtype . "' WAS APPROVED!\r\n";
				}
				trigger_error($txt);
				$errheading = "System Error";
				
			} elseif (mysqli_num_rows($qry) == 0) {
				$txt = "No session data record returned from cc_sessions";
				if ($Reference_No > '') $txt .= " for Order Number " . $Reference_No;
				$txt .= ".\r\n  The record ID was " . $key . " and the key source was " . $key_source . "\r\n";
				trigger_error($txt);
				$errheading = "System Error";
				mysqli_free_result($qry);
				
			} else {
				$row = mysqli_fetch_row($qry);
				$t = $row[0];
				$t = str_replace("^", '&#039;', $t);
				$ary = json_decode($t, true);
//				echo print_r($ary, true) . '<br>';
				$_SESSION = $ary;
				mysqli_free_result($qry);
			} // end of good query
			
			if ($errheading > '') {
				$err = "We encountered an error when retrieving your session information.<br>";
				if ($x_response_code == 1) {
					$err .= "Without it, we can't properly apply the credit card ";
					if ($Transaction_Type == '00') $err .= "charge";
					else $err .= "pre-approval";
					$err .= " to the order.<br><br>";
					$err .= '<span class="warning">Please do not attempt the transaction again. '
							. "Contact ADI Support for assistance.</span>";
				} elseif ($x_response_code == 2) {
					$err .= "Note that your transaction was <u>NOT</u> approved, so it should not "
						. "appear on the account.<br>";
				} else {
					$err .= "Note that you cancelled the transaction so it should not "
						. "appear on the account.<br>";
				}
			} // end of error occurred
		} // end of good/bad query

		// Delete the cc_sessions record.
		if (!isset($_POST['action']) && $key > 0) {
			$sql = 'DELETE FROM cc_sessions WHERE cc_id = ' . $key;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Failed to delete old session record:\r\n  Err: " . mysqli_error($conn)
					. "\r\n  SQL: " . $sql . "\r\n");
			}
		}
	} // end of session did not verify (no old session data)
	
} else {
	session_start();
} // end of not 1st pass - session data should now be there.

if ($err == '') {
	// verify session vars are there and assign local values.
	$tst = array(
		'sn_order' 			=> array('oid', -1),
		'sn_user_id'		=> array('un', -1),
		'sn_user_type'		=> array('ut', 'Public User'),
		'sn_user_name'		=> array('uname', '(Linked)'),
		'cc_tries'			=> array('tries', 0),
		'cc_email'			=> array('newemail', ''),
		'cc_agent_email'	=> array('agentEmail', ''),
		'cc_agent_name'		=> array('agentName', ''),
		'cc_agent_phone'	=> array('agentPhone', ''),
		'cc_agent_company'	=> array('agentCompany', '')
	);
	$txt = '';
	foreach($tst as $i => $v) {
		if (!isset($_SESSION[$i])) {
			$txt .= $i . ', ';
			$_SESSION[$i] = $v[1];
		}
		${$v[0]} = $_SESSION[$i];
	}
	if ($txt > '') {
		$t = "Missing session variable(s) on ";
		if (isset($_POST['action'])) $t .= 'subsequent ';
		else $t .= 'first ';
		$t .= "pass:\r\n  " . trim($txt, ", ") . "\r\n";
		if ($oid > 0) $t .= 'Order ID was ' . $oid;
		else $t .= 'No order ID available.';
		if (isset($_SESSION['sn_pages'])) $t .= " Called by " . PageGet();
		else $t .= ' Called by (unknown).';
		trigger_error($t);
	}
}
if (isset($_SESSION['sn_pages'])) {	
	if (substr(PageGet(), 0, 11) == "adiNewOrder") $neworder = "Y";
	else $neworder = "N";
} else {
	$neworder = "N";
}

if (!isset($_POST['action'])) {
	// this is the first pass
	if (isset($_COOKIE['cc_test'])) {
		if ($_COOKIE['cc_test'] != 'return') {
			// Browser button used.
//			trigger_error("Cookie cc_test was '" . $_COOKIE['cc_test'] . "', not 'return', "
//				. "on page load");
			$errheading = 'Navigation Error';
			$err = "A navigation error has occurred. This was likely caused by using your browser's "
				.	"Back, Forward, or Refresh buttons."
				.	"<br>You should only use the buttons and links we provide to navigate our website.";
		}
	}
	setcookie('cc_test', 'used', time()+3600, "/");
	
} else {
	// not first pass
	if ($_COOKIE['cc_test'] != 'used') {
		// Browser button used.
//		trigger_error("Cookie cc_test was '" . $_COOKIE['cc_test'] . "', not 'used', "
//			. "on submitted page");
		setcookie('cc_test', 'used', time()+3600, "/");
	}
}	

if (!isset($_POST['action'])) {
			
	// Prep and insert the pfp_data record. This assures that we have a record
	//	of the transaction even if an error occurs later.
	if 	   ($Transaction_Type == "00") 	$trxtype = "S";
	elseif ($Transaction_Type == "01") 	$trxtype = "A";
	elseif ($Transaction_Type == "04") 	$trxtype = "R";
	elseif ($Transaction_Type == "13") 	$trxtype = "V";
	else $trxtype = "U";

	$cardtype = substr($TransactionCardType, 0, 1);
	
	$agent = '';
	if (strlen($agentName) > 0) {
		$agent = $agentName;
		if ($agentCompany > '') $agent .= '<br>' . $agentCompany;
		$agent .= '<br>' . $ut . " ";
		if ($_SESSION['sn_vialink'] == 'Y') $agent .= "(linked)";
		else $agent .= "(UID " . $un . ")";
	}

	if ($x_response_code == 1) {
		// approved
		if ($CardHoldersName > '')	$response = $CardHoldersName;
		if ($x_address > '') {
			$response .= "<br>" . $x_address . "<br>" . $x_city . " " . $x_state . " " . $x_zip;
			if ($x_country > '')	$response .= "<br>" . $x_country;
		}
		$response = trim($response);
	}
	if ($x_response_code == -1) {
		$Bank_Message 		= "Cancelled by user.";
		$EXact_Resp_Code 	= "99";
	}
	if ($x_response_code == 3) {
		$Bank_Message = "Card Processor Error";
		$response = trim($Exact_Message);
	}
	if ($x_response_code == 2) {
		// declined
		$response = "Exact_Resp_Code " . $EXact_Resp_Code . ': ' . $EXact_Message . '<br>'
			. "Bank_Resp_Code " . $Bank_Resp_Code . ': ' . $Bank_Message . '<br>'
			. "x_avs_code ";

		if ($x_avs_code > '') {
			$response .= " " . $x_avs_code . ": ";
			if (array_key_exists($x_avs_code, $avs_codes)) $response .= $avs_codes[$x_avs_code] . '<br>';
			else $response .= "(code not in list)<br>";
		} else {
			$response .= ": (blank)<br>";
		}

		$response .= "x_cvv2_resp_code";

		if ($x_cvv2_resp_code > '') {
			$response .=  " " . $x_cvv2_resp_code . ': ';
			if (array_key_exists($x_cvv2_resp_code, $cvv_codes)) $response .= $cvv_codes[$x_cvv2_resp_code];
			else $response .= "(code not in list)";
		} else {
			$response .= ": (blank)";
		}

		// A declined transaction with bank code of "00" means that an AVS error occurred.
		// This results in pre-approval on the card account but a decline from Payeezy with that record
		//	showing declined. They do not allow a declined transaction to be voided, so the declined
		//  pre-approval appears on the cardholder's account as approved.
		if ($EXact_Resp_Code == "00") {
			if ($Bank_Resp_Code > "200") {
				// Leave message as-is
			} elseif (array_key_exists($x_avs_code, $bad_avs_codes)) {
				$Bank_Message = $bad_avs_codes[$x_avs_code];
			} elseif (isset($x_cvv2_resp_code) && $x_cvv2_resp_code > '' && $x_cvv2_resp_code != "M") {
				$Bank_Message = $cvv_codes[$x_cvv2_resp_code];
			} else {
				$Bank_Message = "Address or CVV2 did not verify.";
			}
			$declined_but_approved = true;
		} else {
			$Bank_Message = $EXact_Message;
		}
	} // end of response code = 2

	// Even if multiple approvals have occurred, we must save the most recent one to be able to
	//	capture the payment or void the transaction.
	$sql = "INSERT INTO pfp_data "
		.	"( pfp_time, pfp_ord, pfp_user, pfp_trx, pfp_amt, pfp_card, pfp_last4, pfp_result, "
		.	"pfp_cvv_code, pfp_avs_code, pfp_pnref, pfp_auth, pfp_msg, pfp_return, "
		.	"pfp_card_email, pfp_card_phone, pfp_agent_email, pfp_agent_phone, pfp_agent_info ) "
		.	"VALUES ( "
		.	"'" . date('Y-m-d H:i:s', time()) . "', "
		.	'"' . $oid . '", '
		.	'"' . $uname . '", '
		.	'"' . $trxtype . '", '
		.	'"' . $x_amount . '", '
		.	'"' . substr($TransactionCardType, 0, 1) . '", '
		.	'"' . str_replace("#", "", $Card_Number) . '", '
		.	'"' . $EXact_Resp_Code . '", '
		.	'"' . $x_cvv2_resp_code . '", '
		.	'"' . $x_avs_code . '", '
		.	'"' . $Transaction_Tag . '", '
		.	'"' . $Authorization_Num . '", '
		.	'"' . $Bank_Message . '", '
		.	'"' . $response . '", '
		.	'"' . $newemail . '", '
		.	'"' . $newphone . '", '
		.	'"' . $agentEmail . '", '
		.	'"' . $agentPhone . '", '
		.	'"' . $agent . '" )';

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		// If transaction is declined, this is not a real issue.
		// If it was approved, it is, because we won't have pfp data to capture the pre-authorization
		//	or record of the charge.
		$txt = "Failed to insert card transaction record into pfp_data:\r\n"
			. '  Err: ' . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n";
		if ($x_response_code == 1) {
			$txt .= "  TRANSACTION TYPE OF '" . $trxtype . "' WAS APPROVED!\r\n";
			$errheading = "Recording Error";
			$err = "Your transaction was approved but we were unable to record that in our database.";
		}
		trigger_error($txt);
		$pfp_id = -1;
	} else {
		$pfp_id = mysqli_insert_id($conn);
	}
} // end of first pass

if ($oid < 1) {
//	$txt = "No order ID from session or from Payeezy Customer_Ref.";
	$txt = '';
	if ($err == '') {
		if ($x_response_code == 1) {
			$errheading = "System Error";
			$err = 'Your transaction was approved but we were unable to retrieve your order information.'
				. '<br><br><span class="warning">Do not attempt the transaction again. Contact Tech Support '
				. 'for assistance.</span>';
			$txt .= " THE TRANSACTION WAS APPROVED.";
		} else {
			$errheading = "Query Error";
			if ($x_response_code == 2) {
				$err = 'Your transaction was declined';
				$txt .= ' The transaction was declined.';
			} else {
				$err = 'You cancelled your transaction';
				$txt .= ' The transaction was cancelled.';
			}
			$err .= ' but we were unable to retrieve your order information.'
				.	'<br>Please try your payment again later.';
		}	
	}	
	if (strlen($txt) > 0) trigger_error($txt);
	
} else {
	// Good oid. Get the order data.
	$sql = "SELECT orders.*, "
		 . "cam_code, cam_name, cam_phone_main, cam_cc_mode, cam_auto_deliver_days, "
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
		$action = '';
		$txt = "Failed retrieving order data:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n";
		if ($x_response_code == 1) {
			$txt .= "  TRANSACTION TYPE OF '" . $trxtype . "' WAS APPROVED!\r\n";
		} elseif ($x_response_code == 2) {
			$txt .= "  Transaction was declined.";
		} else {
			$txt .= "  Transaction was cancelled by user.";
		}
		trigger_error($txt);
		
		if (strlen($err) == 0) {
			if ($x_response_code == 1) {
				$errheading = "System Error";
				$err = 'Your transaction was approved but we were unable to retrieve your order information.'
				. '<br><br><span class="warning">Do not attempt the transaction again. Contact Tech Support '
				. 'for assistance.</span>';
			} else {
				$errheading = "Query Error";
				if ($x_response_code == 2) {
					$err = 'Your transaction was declined';
				} else {
					$err = 'You cancelled your transaction';
				}
				$err .= ' but we were unable to retrieve your order information.'
					.	'<br>Please try your payment again later.';
			}	
		} // end of no previous error & query error	
		
	} elseif (mysqli_num_rows($qry) == 0) {
		mysqli_free_result($qry);
		$txt = "No orders record returned for order ID " . $oid . "\r\n";
		if ($x_response_code == 1) {
			$txt .= "  TRANSACTION TYPE OF '" . $trxtype . "' WAS APPROVED!\r\n";
		} elseif ($x_response_code == 2) {
			$txt .= "  Transaction was declined.";
		} else {
			$txt .= "  Transaction was cancelled by user.";
		}
		trigger_error($txt);
		
		if (strlen($err) == 0) {
			if ($x_response_code == 1) {
				$errheading = "No Order Data";
				$err = 'Your transaction was approved but we were unable to retrieve your order information '
					. 'to apply the payment.'
				. '<br><br><span class="warning">Do not attempt the transaction again. Contact Tech Support '
				. 'for assistance.</span>';
			} else {
				$errheading = "Order Data";
				if ($x_response_code == 2) {
					$err = 'Your transaction was declined';
				} else {
					$err = 'You cancelled your transaction';
				}
				$err .= ' but we were unable to retrieve your order information.'
					.	'<br>Please try your payment again later.';
			}
		} // end of no record returned and no previous error
				
	} else {
		// good query, record returned
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
	
		$camname = HTMLPrep($cam_name);
		$assnname = HTMLPrep($ca_name);
		$orig_payment_method = $ord_payment_method;
		
		// Format home address for display.
		$addr = trim($ord_home_house . " " . $ord_home_street);
		if ($ord_home_unit > '') $addr .= " #" . $ord_home_unit;
		if ($ord_home_city > '') $csz = $ord_home_city;
		else $csz = '';
		if ($csz > '') $csz .= ", ";
		$csz .= $ord_home_state;
		$csz = trim($csz . "  " . $ord_home_zip);
	
		// Format product name for display.
		$report_name = $prod_display_name;
		$txt = '';
		if ($ord_adden_id > 0 || $ord_lender_id > 0) {
			if ($ord_adden_id > 0) {
				$txt = " with " . $adden_name . " Addendum";
			}
			if ($ord_lender_id > -1) {
				if ($txt > '') $txt .= " and ";
				else $txt .= " with ";
				$txt .= " Custom Form for ";
				if ($ord_lender_id == 0) $txt .= $uploads_bank;
				else $txt .= $lender_name;
			}
			$report_name .= $txt;
		}
		if ($ord_update_for > '') $report_name = "Updated " . $report_name;
	
		if (GoodDate($ord_entered_time)) {
			$deleteDate = date('Y-m-d', strtotime($ord_entered_time));
		} else {
			$deleteDate = date('Y-m-d', time());
		}
		$deleteDate = date('M j, Y', strtotime($deleteDate . " + 7 days"));
	
		if (strlen($insp_assigned_to) == 0) $insp_assigned_to = -1;
	
		$_SESSION['sn_insp'] = $ord_inspect_id;
		if (!is_null($insp_assigned_to)) $_SESSION['sn_inspector'] = $insp_assigned_to;
	
		// See if order can be auto-delivered.
		// A failue of the function simply prevents auto payment.
		// Function loads $err with a message. If not a "review" message, log the error.
		if (strlen($err) == 0) {
			global $conn, $err;
			$autodel = AllowAutoDelivery($cam_auto_deliver_days, $ord_ca, $ord_report_type);
			if ($err > '') {
				$autodel = false;
				if (substr($err, 0, 20) != "Data for association") {
					trigger_error("Function AllowAutoDelivery() failed: " . $err . "\r\n"
						. "  Called by adiPayeezyReturn.");
				}
			}
			$err = '';
		}
	} // end of good query for order data
} // end of order ID > 0

/*
	Verify payment not already made. This can only happen if back button is used to return to Payeezy.
	
	For both pre-approvals and sales, we attempt to void the most recent transaction. If successful,
	  $err is set, preventing the update of the orders record. If not, $err2 is used, allowing the
	  update.
*/

if ($err == '') {	
	if ($action == "approved") {
	
		if ($trxtype == "S" && $ord_fee_balance_due <= 0) {
					
			$_SESSION['sn_error'] = '';
			$success = VoidTransaction($oid, "S", $x_amount, str_replace("#", "", $Card_Number), 
				$Transaction_Tag, $Authorization_Num, false, true, "adiPayeezyReturn - DupCharge");
			
			if (!$success) {
			
				// ADD EMAIL TO CUSTOMER TO ADVISE. COPY SUPPORT.
				
				// By using $err2 vs $err, the orders record will be updated.		
				$errheading2 = "Double Charge";
				$err2 = "By using your browser's Back, Forward, or Refresh button, you have caused a "
					. "double charge for this order.<br><br>";
				$err2 .= "We attempted to 'void' the second charge, but we were unsuccessful. This "
					. "means that <u>BOTH<u> charges will appear on the cardholder's account.<br><br>"
					. "Please contact us immediately to get this resolved.";
				trigger_error("Failed to void duplicate charge for order " . $ord_number
					. ". VoidTransaction() returned " . $_SESSION['sn_error']);
				$_SESSION['sn_error'] = '';
				
			} else {
				// By using err vs err2, the transaction will not be applied to the order.
				$errheading = "Double Charge";
				$err = "By using your browser's Back, Forward, or Refresh button, you have caused "
					. "a double charge for this order.<br><br>";
				$err .= "Fortunately, we were able to 'void' the second charge, so it should never appear "
					. "on the cardholder's account.<br><br>"
					. "Please, in the future, only use the buttons and links we provide to "
					. "navigate our website.";
				trigger_error("A duplicate charge for order " . $ord_number . " was successfully voided.");
			}
			
		} elseif ($trxtype == "A" && strlen($ord_cc_hold) > 0 
					&& $ord_payment_received == 'H' && strlen($ord_cc_charge) == 0) {
			
			$_SESSION['sn_error'] = '';
			$success = VoidTransaction($oid, "A", $x_amount, str_replace("#", "", $Card_Number), 
				$Transaction_Tag, $Authorization_Num, false, true, "adiPayeezyReturn - DupPre-Auth");
			
			if (!$success) {
			
				// ADD EMAIL TO CUSTOMER TO ADVISE. COPY SUPPORT.
				
				// By using $err2 vs $err, the orders record will be updated.		
				$errheading2 = "Multiple Pre-Approvals";
				$err2 = "By using your browser's Back, Forward, or Refresh button, you have caused " 
					. "multiple pre-approvals for this order.<br><br>";
				$err2 .= "We attempted to 'void' this last one, but we were unsuccessful. This "
					. "means that multiple pre-approvals will appear on the cardholder's account. Note that "
					. "these are <u>not</u> actual charges, just pre-approvals. Only one actual charge "
					. "will be made when the order is delivered. Any remaining "
					. "pre-approvals will drop off of the account automatically in 7-10 days.<br><br>"
					. "Please, in the future, only use the buttons and links we provide to "
					. "navigate our website.";
				trigger_error("Could not void additional pre-approval for order " . $ord_number
					. ". VoidTransaction() returned: " . $_SESSION['sn_error']);
				$_SESSION['sn_error'] = '';
				
			} else {
				$errheading = "Multiple Pre-Approvals";
				$err = "By using your browser's Back, Forward, or Refresh button, you have caused " 
					. "multiple credit card pre-approvals for this order.<br><br>";
				$err .= "Fortunately, we were able to 'void' this last one, so it should drop off of the "
					. "cardholder's statement overnight.<br><br>"
					. "Please, in the future, only use the buttons and links we provide to "
					. "navigate our website.";
				trigger_error("Successfully voided additional pre-approval for order " . $ord_number);
			}
						
		} // end of charge/pre-approval
	} // end of action = approved
} // end of no previous errors

/*
// DOES PROCESS CARD TRANSACTION ENTER THE RECORD INTO pfpdata?  - YES
	$return = array(
	'Transaction_Approved' => 'false',  
	'Transaction_Error' => 'true',  
	'EXact_Resp_Code' => '',
	'trxtype' => $trxtype,
	'EXact_Message' => 'Call to Payeezy failed.', 
	'Bank_Message' => '(Payeezy error.)',
	'Card_Number' => $last4, 
	'Transaction_Tag' => ''
	);
*/

if ($err == '') {	
	if ($action == "approved") {
		// Note that PostPayment(), below, updates fields not updated here.
		// It does NOT adjust shares. That is done by ChangeToCard() which is
		//	called in this section.
		
		// Update the payor info.
		$sql =	"UPDATE orders SET "
			.	'ord_payor_name = "' 	. $CardHoldersName . '", '
			.	'ord_payor_company = "", '
//			.	'ord_payor_phone = "'	. $newphone . '", '
			.	'ord_payor_email = "'	. $newemail . '" '
			.	'WHERE ord_id = ' . $oid;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			// silent to user
			$txt = "Error updating order " . $ord_number . " with cardholder info:\r\n" 
				. mysqli_error($conn) . "\r\n  SQL: " . $sql 
				. "\r\n  See pfp_data record " . $pfp_id . "\r\n";
			trigger_error($txt);
		}
		
		// If original payment method was not credit card, update the order with the new amounts.
		// This same function is called on adiPaymentTerms so amounts should be the same.
		if ($ord_payment_method != "Credit Card") {
			if (!ChangeToCard($ord_id, true, 'adiPayeezyReturn')) {
				$errheading = "Payment Method Change Failed";
				$err = 'Your transaction was approved but we were unable to update the order '
					. 'to reflect the change to payment by credit card.'
					. '<br><br><span class="warning">Do not attempt the transaction again. Contact Tech Support '
					. 'for assistance.</span>';
				$action = '';
	
				trigger_error("Failed when adjusting order " . $oid . " for change to credit card payment.\r\n"
					. "  CHARGES AND/OR BALANCE AND/OR SHARES MAY NOT BE CORRECT!\r\n  Err: "
					. mysqli_error($conn) . "\r\n  SQL: " . $sql 
					. "\r\n  See pfp_data record " . $pfp_id . "\r\n");
			}
		
			// Re-read order data updated by ChangeToCard().
			$sql = 'SELECT * FROM orders WHERE ord_id = ' . $ord_id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				// Don't think failure is critical. PostPayment() reads the data.
			} else {
				$row = mysqli_fetch_assoc($qry);
				extract($row);
				mysqli_free_result($qry);
			}
		} // end of payment method change
	} // end of action = approved
} // end of no errors	
		
if ($err == '') {	
	if ($action == "approved") {
		$pmtType = "Credit Card";
	
		if ($x_type == "AUTH_ONLY") $hold = "Hold";
		else 						$hold = "Charge";
	
		if (substr(PageGet(), 0, 11) == "adiNewOrder") 	$newText = "Yes";
		else 											$newText = "No";
	
		// Post the payment. This updates the orders record and calls StatusSet.
		$txt = PostPayment($ord_id, $pmtType, $DollarAmount, $newText, $x_trans_id,
			$hold, $x_auth_code, str_replace("#", "", $Card_Number), '', $autodel);
	
		if ($txt == "success" || $txt == "bademail") {
			$eml = $txt == "success";
			if ($hold == "Hold") $ord_payment_received = "H";
			else $ord_payment_received = "Y";
	
			// Test for inspection record needed but not there. Add if needed.
			if ($ord_inspect == "Y" && $ord_inspect_id < 1) {
				// function updates the orders record, but not the variables on this page.
				if (InspectionAdd($ord_id)) {
					// InspectionAdd does NOT send the assignment email.
					$ord_inspect_id = $_SESSION['sn_insp'];
					$insp_asssigned_to = $_SESSION['sn_inspector'];
					if ($insp_assigned_to > 0) $_SESSION['sn_new_inspector'] = 'Y';
	
					// Do NOT send inspection assignment emails for CMG!
					if ($ord_cam != 492 && $_SESSION['sn_new_inspector'] == 'Y') {
						$txt = SendInspEmail("assign", $_SESSION['sn_insp']);
						if ($txt > '') {
							trigger_error("Failed when sending inspection assignment email for "
								. "order " . $ord_id . ". Error was " . $txt);
							if ($ut != "Public User") {
								$msg = "We could not send the Inspection Assignment email "
									.	"to the inspector.  Please notify them manually.\\n\\n";
							}
						}
					} // end of cam not 492
	
				} else {
					trigger_error("Function InspectionAdd() failed.  Error was "
						. $_SESSION['sn_error'] . "  Order ID was " . $ord_id);
					if ($ut != "Public User") {
						$msg .= "System failed to assign the inspection for order " . $ord_id . "\\n\\n"
							. "Please assign the inspection manually and advise Tech Support if you see "
							. "this error again.";
					} // not public user
				} // inspection add failed.
			} // end of inspection without record
	
			if (GoodDate($ord_billed_time)) {
			//	If order has already been billed, we've settled with the client SO THE SHARES ARE NOT
			//	ADJUSTED. Client gets all money received for this transaction minus the convenience
			//	fee.  This is posted to the transctions table with the current date.
	
				// add the transaction.
				$NetAmt = $_SESSION['cc_new_balance_due'] - $_SESSION['cc_new_payment_fee'];
				if ($NetAmt <= 0) {
					$txt = "Zero or negative net amount to client for online payment after order " 
						. $ord_number . " was billed.\r\n  The transaction was NOT added.\r\n";
					trigger_error($txt);
				} else {
					$txt = TransactionAdd($ord_cam, $NetAmt, 
						"Online payment after order was billed.",
						$ord_number, 'SYSTEM', $transtime, $ord_ca, $ord_id);
					if ($txt != "success") {
						trigger_error("Failed when adding payment transaction for order already billed:\r\n"
							. "  TransactionAdd() returned '" . $txt . "'.\r\n");
					} // end of not success for TransactionAdd()
				} // end of not zero amount
			} // end of order already billed
	
		} else {
			// PostPayment() failed.
			trigger_error("Credit card transaction was not added to the orders record for order number "
				. $ord_number . ".\r\n  PostPayment returned '" . $txt . "'.\r\n");
			$errheading = "Problem Applying Payment";
			$err = 'Your transaction was approved, but there was a problem '
				.	'applying it to the order.'
				. '<br><br><span class="warning">Do not attempt the transaction again. Contact Tech Support '
				. 'for assistance.</span>';
		}  // end of good/bad PostPayment
		// end of approved
		
	} elseif ($action != "cancelled") {
		if ($tries > 2) $action = "toomany";
	} // end of return from Payeezy
} // end of no previous errors

// If button has been clicked, determine where to go. 
// PagePut is not used because we don't want user backing up to here.
// If auto delivery, that link will be used if payment was approved.
if ($action == "moveon" || $action == "cancel") {
	ExitCleanup();
	if ($err == '' && $autodel && $action == "moveon") {
		$nextpage = "adiAutoDelivery.php";
	} elseif (isset($_SESSION['sn_user_id']) && $_SESSION['sn_user_id'] > 0) {
		// return logged in user to proper page
		if (isset($_SESSION['sn_order']) && $_SESSION['sn_order'] > 0) {
			$nextpage = "adiOrderInfo.php";
		} else {
			$nextpage = "adiMain.php";
		}
	} else {
		// send linked user to logout page
		$nextpage = "adiLogout.php";
	}
	$action = "goto";
	
} elseif ($action == 'retry') {
	$action = "goto";
	setcookie('cc_test', 'link', time()+3600, "/");
	$nextpage = 'adiPayeezyLink.php';
	$_SESSION['cc_tries'] = $tries;
}

mysqli_close($conn);

session_write_close();

if ($err > '') {
/*
	Missing Cookie					unknown approval
	Navigation Error
	Session Error					unknown approval
	Recording Error					approved	
	System Error 					approved
	Query Error  					declined	<br>Please try your payment again later.'
	No Order Data					approved
	Order Data						declined
	Payment Method Change Failed	approved
	Could Not Post Transaction		approved
	Problem Applying Payment		approved
	Multiple Pre-Approvals			approved
	Double Charge					approved
*/
	if ($ord_number > '') $errSubject = 'Order: ' . $ord_number . ' - ';
	elseif ($oid > 0) $errSubject = 'Order: ' . $oid . ' - ';
	$errSubject .= $errheading;
	$errSubject = htmlentities($errSubject, ENT_QUOTES);

	$errBody = "Dear ADI:%0D%0A%0D%0A";
	if ($errheading == "Missing Cookie" || $errheading == "Session Error") {
		// none of these right now
		$errBody .= "The above error occurred when processing my payment.%0D%0A%0D%0A"
			. "IT IS UNKNOW IF MY PAYMENT WAS APPROVED.%0D%0A%0D%0A"
			. "The message displayed was:%0D%0A  " . $err;
			
	} elseif ($errheading == "Query Error" || $errheading == "Order Data") {
		$errBody .= "My transaction was declined but I continue to get the following error:%0D%0A  " . $err;

	} else {
		$errBody .= "My transaction was approved but was not properly recorded in your system. "
		.	"The message displayed was:%0D%0A%0D%0A    " . $err;
	}
	$errBody .= "%0D%0A%0D%0APlease call or email with assistance.%0D%0A%0D%0A"
		.	"Thank you,%0D%0AName: ";
	if (isset($_SESSION['cc_agentName']) && $_SESSION['cc_agentName'] > '') {
		$errBody .= $_SESSION['cc_agentName'];
	} elseif (isset($_SESSION['cc_name']) && $_SESSION['cc_name'] > '') {
		$errBody .= $_SESSION['cc_name'];
	}
	$errBody .= "%0D%0APhone: ";
	if (isset($_SESSION['cc_agentPhone']) && $_SESSION['cc_agentPhone'] > '') {
		$errBody .= $_SESSION['cc_agentPhone'];
	} elseif (isset($_SESSION['cc_phone']) && $_SESSION['cc_phone'] > '') {
		$errBody .= $_SESSION['cc_phone'];
	}
	
	$errBody = htmlentities($errBody, ENT_QUOTES);

	$err = '<span class="adiblue">' . $err . '</span>';
	if ($errheading == "Navigation Error") {
		// don't add any text
	} elseif ($errheading == "Query Error" || $errheading == "Order Data") {
		$err .= '<br><br><span class="adiblue">Please try your transaction again later. Let '
			. 'us know if you continue to see the error.</span>';
	} else {
		$err .= '<br><br><span class="warning">This means that the ';
		if ($hold == "Hold") {
			$err .= "pre-authorization ";
		} else {
			$err .= "charge ";
		}
		$err .= "will appear on the cardholder's account but will not be reflected on the order. "
			. "You should contact us <u>immediately</u>.</span>";
	}
	
	if ($errheading != "Navigation Error") { 
		$err .= '<br><br><span class="adiblue">'
			. 'You can leave a message for Tech Support at (877) 278-5188 or click '
			. '<a href="mailto: support@resaledocpro.com?subject=' . $errSubject . '&body=' . $errBody . '">'
			. 'here</a> to send us an email.';		
		if ($ord_number > '') {
			$err .= "<br>If you call, be sure to include your Order Number, " 
				. $ord_number . ', in your message.';
		} elseif ($oid > 0){
			$err .= "<br>If you call, be sure to include your Order ID, " . $oid . ', in your message.';
		}
		$err .= '</span>';
	}
	$action = '';
	ExitCleanup();
} // end of there was an error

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

<title>Online Payment Results</title>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk  = "<?php echo $nextpage;?>";

// alert("actn: " + actn + "  page: " + lnk);

if (actn == 'goto' && lnk > '') {
	location.replace(lnk);
}

function Cancelled()
{
	var neworder = "<?php echo $neworder;?>";
	var msg = "";
	var pd = "<?php echo $ord_payment_received;?>";
	var dte = "<?php echo $deleteDate;?>";
	var del = "<?php if (GoodDate($ord_delivered_time)) echo 'Y'; else echo 'N';?>";
	var ut  = "<?php echo $ut;?>";
	var sts = "<?php echo $ord_status;?>";

	if (ut == "Public User") {
		if (pd == "E") {
			msg = "You can come back and pay the report fees online, or you can include them with the "
				+ "settlement payments from closing.  If the sale is not going to close, please pay "
				+ "the report fees immediately either by check or by returning here.";
		} else if (pd == "N" && del == "Y") {
			msg = "As a courtesy, this order was delivered without requiring payment in advance.  Please "
				+ "return here as soon as possible and pay for your order or contact management and make "
				+ "other arrangements for payment.";
		} else if (neworder == "Y") {
			msg = "You will receive an Acknowledgement containing a link to use to make the "
				+ "payment for this order. ";
			if (dte > '') {
				msg = msg + "Payment must be made by " + dte + " or the order "
					+ "will be automatically cancelled.";
			}
			msg = msg + "\n\nNO WORK CAN BE DONE ON YOUR ORDER UNTIL PAYMENT IS RECEIVED.\n";
		} else {
			msg = "NO WORK CAN BE DONE ON THIS ORDER UNTIL PAYMENT IS RECEIVED.\n\n";
			if (dte > '') {
				msg = msg + "We will keep this order pending until " + dte + " so that you "
				+ "can return and make the payment. If payment is not received by "
				+ "by that time, the order will be automatically cancelled.\n"
			}
		}
	}
	if (msg > '') alert(msg);
	SubmitIt('cancel');
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	document.adiPayeezyReturn.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">
<style type="text/css">
	.adiblue { font-weight:bold }
</style>
</head>
<body>
<div class="container">
<form name="adiPayeezyReturn" action="adiPayeezyReturn.php" method="post">

<?php PageHeader('Online Payment Results', "Y", "N");

if (strlen($ord_number) > 0) { ?>
	<table style="border-style:none; padding:none; width:99%; margin-bottom:20px">
		<tr>
			<td style="width:70%; vertical-align:top">
				<table style="text-align:left; padding:0px; margin:0px">
					<tr>
						<td class="adiblue" style="font-size:larger; padding-right:2px">
							<b>Order Number:&nbsp;</b>
						</td>
						<td class="adiblue" style="font-size:larger">
							<b><?php echo $ord_number;?></b>
						</td>
				    </tr>
				    <tr>
				        <td>Report Type:</td>
				        <td><?php echo $report_name;?></td>
				    </tr>
				    <tr>
				        <td>Association:</td>
				        <td><?php echo $assnname;?></td>
				    </tr>
				    <tr>
				        <td style="text-align:left">Home Address:&nbsp;</td>
				        <td style="text-align:left"><?php echo $addr;?></td>
				    </tr>
				</table>
			</td>
			<td style="text-align:right; vertical-align:top">
				<a href="javascript:window.print();">Print This Page</a>
			</td>
		</tr>
	</table><?php
}

if (strlen($err) > 0) {
	echo $err;
	if (strlen($nextpage) == 0) $nextpage = "adiLogout.php";
	echo '<br><br><a style="font-size:125%" href="' . $nextpage . '">Exit</a>';
	die();
} ?>

<input type="hidden" name="action" 		id="action" 	value="<?php echo $action;?>" >
<input type="hidden" name="nextpage"	id="nextpage"	value="" >

<p id="usermsg1" style="color:red; font-weight:bold; font-size:120%; margin-left:10px; margin-bottom:10px">
	<?php echo $err;?>
</p>
<p id="usermsg2" class="adiblue" style="margin-left:10px; margin-top:0px"></p>

<table id="okonly" style="display:none; width:500px; margin-top:40px">
	<tr>
		<td style="width:100%; text-align:center"><?php
			if ($action == "approved") { ?>
				<input name="okbtn" id="okbtn" type="button" value="Finished" onclick="SubmitIt('moveon')" />
			<?php
				} else { ?>
				<input name="cancelbtn" id="cancelbtn" type="button" value="Exit" onclick="Cancelled()" />
			<?php
			} ?>
		</td>
	</tr>
</table>

<table id="tryagain" style="display:none; width:500px; margin-top:40px">
	<tr>
		<td style="width:50%; text-align:center">
			<input id="retrybtn" type="button" value="Try Again" onclick="SubmitIt('retry')" />
		</td>
		<td style="width:50%; text-align:center">
			<input id="abortbtn" type="button" value="Quit" onclick="Cancelled()" />
		</td>
	</tr>
</table>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk  = "<?php echo $nextpage;?>";
var un   = "<?php echo $un;?>";
var ut   = "<?php echo $ut;?>";
var msg  = "<?php echo $msg;?>";	// only contains notices for clients.
var hold = "<?php echo $hold;?>";
var txt1 = "";
var txt2 = "";
var btns = "";
var ord  = "<?php echo $ord_number;?>";
var eml  = <?php if ($eml) echo 'true'; else echo 'false';?>;
var rsn  = "<?php echo trim($Bank_Message, ".");?>"
var phone= "<?php echo $cam_phone_main;?>";
var esc  = <?php if ($ord_payment_method == "At Closing") echo "true"; else echo "false";?>;
var auto = <?php if ($autodel) echo 'true'; else echo 'false';?>;

if (actn == "approved") {
	btns = "okonly";
	if (auto) {
		document.getElementById('okbtn').value = "Continue ->";
		txt1 = '<span class="adiblue" style="font-size:115%">The payment was successful.<br><br>'
			+ 'This transaction will appear on the statement as &qte;ADI HOME RESALE INFO&qte:.</span>';
		txt2 = 'Click the Continue button to proceed.';
		
	} else if (hold == "Hold") {
		txt1 = '<span class="adiblue" style="font-size:115%">'
			+ 'Card -<?php echo str_replace("#", "", $Card_Number);?> was successfully pre-approved '
			+ 'for $<?php echo $x_amount;?>'
			+ '<br>Confirmation # <?php echo $Transaction_Tag;?></span>'
			+ '<span class="adiblue" style="font-size:80%; font-weight:normal"><br>'
			+ 'A pre-approval ("hold") will generally reduce available credit but not increase the balance.<br>'
			+ 'The card will not actually be charged until the order is shipped.<br><br>'
			+ 'This transaction will appear on the statement as &quot;<b>ADI HOME RESALE INFO</b>&quot;.'
			+ '<br<br>';
		if (ut == "Public User") {
			txt2 = 'Note that, if the order is cancelled before it '
				+ 'is completed, the hold can remain on the account for up to 10 days.<br>';
		}
		if (eml) txt2 += 'A confirming email was sent.';

	} else {
		// approved Charge
		if (ut == "Public User")  {
			txt1 = '<span class="adiblue" style="font-size:115%">Thank you for your payment!<br><br>';
			+ 'Card -<?php echo str_replace("#", "", $Card_Number);?> was successfully charged '
			+ 'for $<?php echo $x_amount;?>'
			+ '<br>Confirmation # <?php echo $Transaction_Tag;?></span><br><br>'
			+ 'This transaction will appear on the statement as &qte;ADI HOME RESALE INFO&qte:.</span>';
			if (eml) txt2 = 'We have emailed a receipt.';
			if (esc) txt2 += "<br><br><b>BE SURE TO INCLUDE A COPY OF THE RECEIPT WHEN MAILING "
				+ "THE WARRANTY DEED.";
		} else {
			txt1 = '<span class="adiblue">The payment transaction was successful.</span>';
			if (eml) txt2 = 'A confirming email was sent.';
		}
	}
// end of approved hold/charge

} else if (actn == "syserror") {
	txt1 = "We apologize, but our card processor encountered a system error.";
	txt2 = 'Please try making your payment at a later time.<br>'
		 + "If the error continues, please contact Tech Support at (877) 278-5188. Be sure to have "
		 + "your order number, " + ord + ", available when calling.";
	btns = "okonly";

} else if (actn == "cancelled") {
	txt1 = 'You cancelled the payment transaction.';
	txt2 = 'Click "Try Again" to attempt another transaction or click "Quit" to abort making the payment.';
	btns = "tryagain";

} else {
	// NOTE: Payeezy will return a bank message of "Approved" if THEY decline the transaction due to
	//	invalid AVS or CVV. In that case, we must use the message provided in [EXact_Message] or
	//	build our own message from [EXact_Resp_Code].

	if (actn == "toomany") {
		txt1 = 'Your transaction was again declined. The reason given was <i>"' + rsn + '"</i>.<br><br>';
		txt2 = 'For security reasons, we only allow three attemps for credit card payments.<br>Please return '
			 + 'after verifying the card information or to use a different card.';
		btns = "okonly";

	} else if (actn == "declined") {
		txt1 = 'The transaction was declined.&nbsp;&nbsp;The reason given was <i>"' + rsn + '"</i>.';
		txt2 = 'Please check the card information and billing address to verify that it was entered '
			 + 'correctly.<br><br>'
			 + "Note that, due to privacy laws, the card issuer cannot speak with us about this card.<br>"
			 + "If you feel that the decline is an error, you must contact them directly.<br><br>";
			 + 'Click "Try Again" to attempt the transaction again or click "Quit" to abort making the payment.';
		btns = "tryagain";

	} else {
		// action not handled.
		if (actn == '') actn = "(none)";
		txt1 = 'Bad action code: ' + actn;
		txt2 = 'Please notify Tech Support at (877) 278-5188. They will assist you.';
		btns = "okonly";
	}
} // end of action tests

document.getElementById('usermsg1').innerHTML = txt1;
document.getElementById('usermsg2').innerHTML = txt2;
document.getElementById(btns).style.display = "";

if (btns == "tryagain") {
	document.getElementById("tryagain").style.display = "";
	document.getElementById("okonly").style.display = "none";
} else {
	document.getElementById("tryagain").style.display = "none";
	document.getElementById("okonly").style.display = "";
}

// msg is only for admins and relates to unsuccessful inspection assignment or inspector email.
if (msg > '') alert(msg);

document.getElementById('action').value = '';

</script>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
