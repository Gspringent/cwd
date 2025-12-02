<?php
include_once("adiInclude.php");
SessionSet(false, "adiPaymentTerms");

/*
	Displays Terms & Conditions for using credit card and requires entry of
	 of cardholder's phone and email to proceed.  When completed, user is
	 sent to PayeezyLink, which sends them to card processor.
	 
	Is called from adiLinkHandler, adiOrderInfo, adiPaymentEntry, adiNewOrder4 (public users), 
	  and adiNewOrder5 (clients and admins).
	
	All of these pages set cookie 'cc_test' to 'terms'.
	Prior to going to PaymentLink, this page sets it to 'link'.
	Prior to going to processor's site, PayeezyLink sets it to 'return' and inserts
	  a record into table cc_sessions.
	On first load, all of these pages set it to 'used' to prevent page loading by 
	  using browser back button.
	
	Other cookies set here are cc_id & cc_session.
	  
	If called by Link Handler, pid parameter is decoded for order number. If
	 called by New Order or Payment Entry, order number should be in session.

	Parameter "new" is passed by adiNewOrder4 (public users) only. It sets
	 variable $neword, which changes the messages shown if terms are refused.

	Parameter "rqstr" is passed by both adiNewOrder4 & adiNewOrder5. If 'Y',
	 the requestor phone and email from the orders record are automatically
	 loaded by the page.

	WHEN BACK BUTTON IS USED ON THIS PAGE IT GOES TO BROWSER, NOT LINK HANDLER.
	WHEN BACK BUTTON IS CLICKED ON PROCESSOR'S PAGE IT COMES BACK HERE. ALL BUT AGREE 
	  CHECK BOX HAVE VALUES. CHECKING THAT BOX SHOWS INFO IN EMAIL AND PHONE FIELDS.
	CLICKING BACK ON PaymentReturn RETURNS TO PROCESSOR'S CARD PAGE. THEY CAN STILL ENTER
	  A SECOND APPROVAL ON THAT PAGE.
	IF 2ND SUBMISSION IS TRIED, PROCESSOR MESSAGE THEN SENDS BACK TO PaymentReturn. A SECOND 
	  PAYMENT EMAIL IS SENT. THERE ARE 2 HISTORY RECS FOR PAYMENT. CONF # IS THE SAME.

	2024-08-11 - Replaced references to ADI & ADI emails with new ones.
*/

// message text fields
$err 		= '';	// Only error is displayed at top of page with link to logout or orders list.
$msg		= '';	// Displayed as alert. Action set to blank when loaded.
$confmsg	= '';	// Displayed as confirm box. Action is set to 'confirm', then cleared after display.
$warn		= '';	// Displayed as alert. Used for bad emails or blocked credit cards. Action set to blank.
$savemsg	= '';	// Displayed separately as alert. Notifies customer that they are saving money by using 
					//	credit card. Action set to blank.
$cancelmsg	= '';	// Displayed as alert. Action is set to 'cancel'.

$lnk		= '';
$ord		= -1;
$lastday	= date('M j, Y', time());
$pastdue 	= false;
$camname	= '';
$blockedCC	= 'N';

// Initialize in case data fetch fails.
$cam_phone_main 		= '';
$cam_collect_unclosed 	= 'N';
$home_address			= '';
$ord_payor_phone 		= '';
$ord_payor_email 		= '';
$ord_3rd_party_pmt		= '';
$ord_delivered_time		= '';
$ord_rush 				= '';
$prod_reg_days			= 0;
$prod_rush_days			= 0;

// These are form fields.
$action 			= NullPost('action');
$agentName  		= NullPost('agentName');
$agentCompany		= NullPost('agentCompany');
$agentEmail 		= NullPost('agentEmail');
$agentPhone 		= NullPost('agentPhone');
$agreeCk			= CheckBoxPost('agreeCk');
$cardholderRadio 	= NullPost('cardholderRadio');
$newemail			= NullPost('newemail');
$newname			= '';
$newaddr			= '';
$newcity			= '';
$newstate			= '';
$newzip				= '';
$newphone			= '';
$newpmtfee			= NullPost('newpmtfee', 0);
$firstpass			= !isset($_POST['action']);

$charge_amt			= NullPost('charge_amt', 0);

// these are used to prevent subsequent initial caps.
$orig_agentName		= NullPost('orig_agentName');
$orig_agentCompany	= NullPost('orig_agentCompany');
$orig_newname		= NullPost('orig_newname');
$orig_newaddr		= NullPost('orig_newaddr');
$orig_newcity		= NullPost('orig_newcity');

/*
	Session should already exist when arriving at this page. If linked from email,
	 SessionSet() initializes the session but does not initialize sn_order. Instead,
	 it passes the ord_id as variable pid.
*/
// Other session vars should already be initialized. If not, SessionSet(), above,
//  failed and code will never reach here.
$ut 			= $_SESSION['sn_user_type'];
$un 			= $_SESSION['sn_user_id'];
$linked 		= $_SESSION['sn_vialink'] == 'Y';

$user_email 	= $_SESSION['sn_user_email'];
$user_name		= $_SESSION['sn_user_short_name'];
$user_company	= $_SESSION['sn_user_company'];
$user_phone 	= $_SESSION['sn_user_phone_pri'];

if ($_SESSION['sn_user_name'] > '') {
	$user = $_SESSION['sn_user_name'];
} elseif ($_SESSION['sn_user_short_name'] > '') {
	$user =	$_SESSION['sn_user_short_name'];
} else {
	$user = "(via Link)";
}

// Get source to track errors.
if (isset($_GET['pid'])) {
	// arrived here from Link Handler
	$ord = LinkDecrypt($_GET['pid']);
	$_SESSION['sn_order'] = $ord;
	$from = "param";

} elseif (isset($_SESSION['sn_order']) && $_SESSION['sn_order'] > 0) {
	$ord = $_SESSION['sn_order'];
	$from = "session";
	
} else {
	$ord = '';
	$from = "default";
}


// Verify order number.
if (strlen($ord) > 0 && is_numeric($ord) && $ord > 0) {
	// $ord is OK
} else {
	if (strlen($ord) == 0) 		$why = "Blank";
	elseif (!is_numeric($ord))	$why = "Non-numeric ('" . $ord . "')";
	else						$why = "Invalid (" . $ord . ")";

	if (isset($_POST['action'])) {
		$pass = "reload of page.";
		$parmsIn = '(n/a)';
	} else {
		$pass = "initial load of page.";
		$paramsIn = " URL Parameters: ";
		if (isset($_SERVER['QUERY_STRING'])) {
			if (strlen($_SERVER['QUERY_STRING']) > 0) {
				$parmsIn .= $_SERVER['QUERY_STRING'];
			} else {
				$parmsIn .= "(none)";
			}
		} else {
			$parmsIn = "(not set)";
		}
	}
	// Note that adiLinkHandler is not in sn_pages
	if ($from == "param") $caller = "adiLinkHandler";
	elseif (isset($_COOKIE['cc_from'])) $caller = $_COOKIE['cc_from'];
	elseif (isset($_SESSION['sn_pages'])) $caller = PageGet();
	else $caller = "(unknown)";

	if ($from == "default") $txt = "No order ID from GET or SESSION ";
	else $txt = $why . " order number from " . $from;
	$txt .= " on " . $pass . "\r\n  Called by " . $caller . " IP: " . UserIP() . " Params: " . $parmsIn;
	trigger_error($txt);
	
	$err = '<span style="color:red; font-size:125%">Invalid Request<br></span><br><br>'
		. 'Please email <a href="mailto: support@resaledocpro.com?subject=Missing%20or%20Invalid%20'
		. 'Order%20Number%20on%20Payment%20Terms%20Page&body=Link%20used:%20">Tech Support</a> '
		. 'if this error persists';
	if ($caller == "adiLinkHandler") {
		$err .= " and include the link you used to access this page";
	}
	$err .= '.';
}

// Cookie 'test' is written upon exiting the pages that	call this page: 
//	adiLinkHandler, adiNewOrder4, adiNewOrder5, adiOrderInfo, and adiPaymentEntry.
// Verify that it is there on initial load.

if ($err == '' && $firstpass) {
	if (!isset($_COOKIE) || !isset($_COOKIE['cc_test'])) {
		$txt = "No cc_test cookie.";
		if (isset($_COOKIE['cc_from'])) $txt .= " Called by " . $_COOKIE['cc_from'];
		else $txt .= " No cc_from cookie.";
		trigger_error($txt);
		$err = '<span class="medblue">Missing Cookie<br><br></span>'
			. 'A required cookie is missing. This normally occurs when the browser "back" button is '
			. 'used or you were provided with a bad payment link.<br><br>'
			. 'Only use the buttons and links we provide to navigate our site. If you did not use the '
			. 'browser Back button, please request a new payment link from Tech Support at (877) 278-5188.'
			. '<br>Be sure to have the Order Number, if known, or the address of the home when you call.';
		// end of no 'test' cookie
		
	} elseif ($_COOKIE['cc_test'] != "terms") {
/*
		$txt = "Navigation error by ";
		if ($from == "param") {
			$txt .= "linked user";
		} else {
			$txt .= $_SESSION['sn_user_name'] . " (UID " . $_SESSION['sn_user_id'] . ")";
		}
		$txt .= " caused by unexpected return to page. Cookie cc_test was '" . $_COOKIE['cc_test'] . "'";
		if (isset($_COOKIE['cc_from'])) $txt .= " Cookie cc_from was " . $_COOKIE['cc_from'];
		else $txt .= " No cc_from cookie.";		
		trigger_error($txt);
*/		
		$err = '<span class="medblue">Navigation Error</b></span><br><br>'
			. '<b>You have arrived at this page unexpectedly, possibly by using the Back button on '
			. 'your browser.<br><br>'
			. 'Only use the links and buttons we provide to navigate our site.';
			
	} else {
		// change the cookie to prevent returning to this page.
		setcookie('cc_test', 'used', time()+3600, "/");
		setcookie('cc_from', 'PaymentTerms', time()+3600, "/");
	}
} else {
	// not first pass
	if ($_COOKIE['cc_test'] != 'used') {
		trigger_error("Cookie cc_test was '" . $_COOKIE['cc_test'] . "', not 'used', on reload of page.");
		setcookie('cc_test', 'used', time()+3600, "/");
	}
}

// $neword and user type determine what message is displayed if terms are
//	refused and what text appears on Cancel button.
if (isset($_GET['new'])) {
	$neword = $_GET['new'];
} else {
	$neword = NullPost('neword', 'N');
}

// Do not do a PagePut() - Don't want user coming back here except
//	by clicking specific link.

//  Set calling page. This determines destination if cancelled.
$caller = PageGet();
if (stripos($caller,"NewOrder") !== false) $caller = "adiMain.php";
elseif ($linked) $caller = "adiLogout.php";

$conn = ConnectDB();

// Get the order data.
if ($ord > 0) {
	$sql = "SELECT orders.*, cam_name, cam_phone_main, cam.cam_collect_unclosed, "
		.	"prod_reg_days, prod_rush_days, prod_display_name "
		.	"FROM orders INNER JOIN cam ON ord_cam = cam_id "
		.	"INNER JOIN products ON ord_prod_id = prod_id "
		.	"WHERE ord_id = " . $ord;
	$qry = mysqli_query($conn, $sql);
	
	if (!$qry) {
		if ($err == '') {
			$err = '<span class="warning">Unable to retrieve order data.</span><br><br>';
			if ($_SESSION['sn_user_id'] > 0) {
				$err .= "You can return to the order by finding it in your orders list.<br>";
			}
			$err .= "If the problem persists, please contact Tech Support at (877) 278-5188.";
		}
		$txt = "Failed retrieving data for order " . $ord . ":\r\n  Err: "
			. mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n  Called by: ";
		if ($linked) $txt .= "Linked user.\r\n";
		else $txt .= $ut . ", ID " . $un . "\r\n";
		trigger_error($txt);
	
	} elseif (mysqli_num_rows($qry) == 0) {
		$txt = "No order data returned for order " . $ord . ":\r\n  SQL: " . $sql . "\r\n";
		trigger_error($txt);
		if ($err == '') $err = '<span class="warning">We could not locate your order.</span><br><br>'
			. "If problem persists, please contact Tech Support at (877) 278-5188.";
		mysqli_free_result($qry);
	
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		if ($ord_rush == 'Y') $prod_days = $prod_rush_days;
		else $prod_days = $prod_reg_days;
		$camname = HTMLPrep($cam_name);
		$lastday = date('M j, Y', strtotime($ord_entered_time . " + " . $prod_days . " days"));
		if ($ord_payment_method == "At Closing" && GoodDate($ord_delivered_time)) {
			$pastdueday = date('Y-m-d', strtotime($ord_delivered_time . " + 30 days"));
			$pastdue = strtotime($pastdueday) < time();
		}
		$home_address = trim($ord_home_house . ' ' . $ord_home_street);
		if (strlen($ord_home_unit) > 0) $home_address .= " # " . $ord_home_unit;
	} // end of good query
} // end of ord > 0

if ($firstpass && $err == '') {
// test for cannot accept payment.
	if (GoodDate($ord_cancelled_time)) {
		$err = '<span class="medblue">Cancelled Order</span><br><br>'
			. "This order, " . $ord_number . ", was cancelled by " . $ord_cancelled_by . " on "
			. date('M j, Y', strtotime($ord_cancelled_time)) . ".<br><br>"
			. "The reason given was '" . $ord_cancelled_reason . "'.<br><br>"
			. "If you still need this order, you must re-enter it as a new order.";
	
	} elseif ($ord_fee_refunded > 0) {
		// Don't process if a refund has already been issued.  The accounting is too complicated.
		$err = '<span class="medblue">Personal Attention Required</span><br><br>'
			. "The payment for this order requires personal attention. Please contact Customer "
			.	"Service toll-free at (877) 278-5188 for assistance.<br><br>"
			.	"Be sure to provide the order number, " . $ord_number . ", when calling.";
	
	} elseif (!$ord_fee_balance_due > 0) {
		if ($ord_payment_method == "(No Charge)") {
			$err = '<span class="medblue">No Charge Order</span><br><br>'
				. "There is no charge for this order, so no payment is needed.";
			
		} elseif (strlen($ord_cc_charge) > 0) {
			$err = '<span class="medblue">Already Paid</span><br><br>'
				. "This order has already been charged to " . $ord_payor_name . " using card number -" 
				. $ord_cc_last4 . ".<br><br>"
				. 'If that needs to be changed, please contact Customer Service toll-free at '
				. '(877) 278-5188.<br><br>'
				. "Be sure to have the order number, " . $ord_number . ", available when calling.";
				
		} else {
			$err = '<span class="medblue">Nothing Due</span><br><br>'
				. "There is nothing due at this time for this order.";
		}
	
	} elseif (strlen($ord_cc_hold) > 0) {
		$err = '<span class="medblue">Already Pre-Approved</span><br><br>'
			. "A card belonging to " . $ord_payor_name . " and ending in -" . $ord_cc_last4
			. " has already been pre-approved for this order.<br><br>"
			. "If you wish to use a different card, please contact Customer Service toll-free "
			. "at (877) 278-5188.<br>"
			. "Be sure to have your order number, " . $ord_number . ", available when calling.";
	} // end of payment already made tests.
} // end of firstpass & err = ''
	
if ($firstpass && $err == '') {
	// test for payment method change and/or additional charges.
	if ($ord_fee_paid < 0) {
		// this is an additional payment. calculate conv fee on amount now due
		$convfee = GetConvenienceFee($ord_fee_balance_due);
		$newpmtfee = $ord_fee_payment + $convfee;
	} else {
		// calculate on total goods
		$total_goods = $ord_fee_total - $ord_fee_payment;
		$convfee = GetConvenienceFee($total_goods);
		$newpmtfee = $convfee;
		$newcharges = $ord_fee_total + $convfee;
	}	
	$charge_amt = $ord_fee_balance_due - $ord_fee_payment + $newpmtfee;
	
	if ($ord_payment_method != "Credit Card") {
		$diff = $ord_fee_payment - $newpmtfee;
		if ($diff < 0) {
			$amt = number_format($newpmtfee - $ord_fee_payment, 2);
			if ($ord_payment_method == "At Closing") $txt2 = "at closing";
			else $txt2 = "by " . $ord_payment_method;

			if ($ord_fee_paid == 0) {
				$confmsg = "This order is currently marked for payment " . $txt2
					. ". Paying by credit card will result in an increase of $" . $amt
					. " in the charges for this order.\\n\\n"
					. "If this meets with your approval, click OK.  If not, click "
					. "Cancel and make the payment ";
				if ($ord_payment_method == "At Closing") $confmsg .= "by mailing a check.\\n";
				else $confmsg .= "by " . $ord_payment_method . ".\\n";

			} elseif ($ut == "Public User") {
				$confmsg = "A credit card convenience fee of $" . number_format($convfee, 2)
					. " will be added to the amount being paid.\\n"
					. "Click OK to accept the fee or Cancel to pay by a different method.\\n";
			}
			
		} elseif ($diff > 0 && $ut == "Public User" && $ord_fee_paid == 0) {
			$savemsg = "Congratulations! You are saving $" . number_format($diff, 2)
				. " by paying for this order online.";
		}
	} // end of not originally credit card
		
	// update session vars for changes
	$_SESSION['cc_new_balance_due'] = $charge_amt;
	$_SESSION['cc_new_payment_fee'] = $newpmtfee;
	$_SESSION['cc_new_total_cgs']	= $newcharges;

	if ($un > 0) {
		// verify user can enter credit cards
		// a blocked user cannot use their card or anyone else's.
		$r = explode("|", Chargebacks("Payment Terms[User]", $user_email, $user_phone));
		if ($r[1] != 'N') {
			$cancelmsg = "Due to unresolved payment issues, "
				. "we cannot allow you to enter credit card transactions. "
				. "You should contact Customer Service at (877) 278-5188 "
				. "for assistance.";
			if (
			 ($ord_3rd_party_pmt == 'N' && $user_email != $ord_rqstr_email) ||
			 ($ord_3rd_party_pmt == 'Y' && strlen($ord_payor_email) > 0 && $user_email != $ord_payor_email)
			) {
				$cancelmsg .= "\\n\\nPlease have the cardholder enter the payment.";
			}
			$action = "cancel";
		} // end of blocked user
	} // end of user is logged in (still first pass)
			
	// load default emails and phones - these will be tested for being blocked below
	if ($action != 'cancel') {
		if (!$linked) {
			// if linked, we don't know who is entering payment for whom so leave all 
			// fields blank.
			if ($ord_3rd_party_pmt == 'N') {
				$cardholderRadio = 'C';
//				$newemail = $ord_rqstr_email;
//				$newname = $ord_rqstr_name;
//				$newphone = $ord_rqstr_phone;
				
			} else {
				// these may be blank in the orders record
				$cardholderRadio = 'A';
//				$newemail 		= $ord_payor_email;
//				$newname  		= $ord_payor_name;
//				$newphone 		= $ord_payor_phone;
				$agentEmail		= $user_email;
				$agentName 		= $user_name;
				$agentCompany 	= $user_company;
				$agentPhone 	= $user_phone;
			}
		}
/*
	No longer needed
		if (strlen($newemail) > 0) {
			$sql = "SELECT user_address AS newaddr, user_city AS newcity, user_state AS newstate, "
				. "user_zip AS newzip "
				. 'FROM users WHERE user_email = "' . $newemail . '"';
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				// silent to user but record error.
				trigger_error("Failed retrieving payor info:\r\n  Err: " . mysqli_error($conn)
					. "\r\n  SQL: " . $sql . "\r\n");
			} elseif (mysqli_num_rows($qry) == 0) {
				mysqli_free_result($qry);
			} else {
				$row = mysqli_fetch_assoc($qry);
				extract($row);
				mysqli_free_result($qry);
			}
		} // end of payor email is there.
*/
	} // end of action != cancel
} // end of no errors and first pass

if ($err == '' && $action == 'agree') {
	// action should not be agree unless all required fields are completed.
	// test phones and emails
	// phone COULD be foreign, so if it is accepted by JavaScript, accept it here.
	// Format of email is verified by JavaScript when entered, but that routine
	// has let bad ones through because it doesn't test the domain. Re-verify here.

	// If used, check agent info.
	if (strlen($agentEmail) > 0) {
		if (!validEmail($agentEmail, "adiPaymentTerms - Agent")) {
			$warn .= "\\nYour email address does not appear to be valid.\\n"
					. "  Reason: " . $_SESSION['sn_error'] . "\\n"
					. "\\nPlease try again.";
			$_SESSION['sn_error'] = '';
			$agentEmail = '';

		} else {
			// validEmail will check bad domains so "Y" will not be code.
			$r = explode("|", Chargebacks("Payment Terms[Agent]", $agentEmail, $agentPhone));
			if ($r[1] != "N") {
				if ($r[1] == 'B') {
					$cancelmsg = "We regret we cannot allow you to be the agent for this transaction. "
						. "Contact Customer Service at (877) 278-5188 to get this resolved.";
				} else {
					if ($r[2] == "Company") {
						$cancelmsg .= "Due to unresolved payment issues with your office, "
							. "we cannot allow you to be the agent for this transaction. "
							. "Your office should contact Customer Service at (877) 278-5188 "
							. "for assistance.";
					} else {
						$cancelmsg .= "Due to unresolved payment issues, "
							. "we cannot allow you to be the agent for this transaction. "
							. "You should contact Customer Service at (877) 278-5188 "
							. "for assistance.";
					}
				}
				$cancelmsg .= "\n\nPlease have the cardholder make this payment.";
				$action = "cancel";
			}
		} // end of valid email
	} // end of check agent.

	// Check cardholder.
	if (strlen($newemail) > 0 && $action == 'agree') {
		$_SESSION['sn_error'] = '';
		if (!validEmail($newemail, "adiPaymentTerms - cardholder")) {
			$warn .= "\\n" . $newemail . " The Cardholder email address does not appear to be valid.\\n"
				. "  Reason: " . $_SESSION['sn_error'] . "\\nPlease try again.\\n";
			$_SESSION['sn_error'] = '';
			$newemail = '';

		} else {
			// validEmail will check bad domains so "Y" will not be code.
			$r = explode("|", Chargebacks("Payment Terms[Cardholder]", $newemail, $newphone));
			if ($r[1] != "N") {
				if ($cardholderRadio == 'C') {
					$cancelmsg = "\\nWe regret that we cannot accept your credit card for this order. "
						. "Please contact Customer Service at (877) 278-5188 to get this resolved.";
					$action = "cancel";
				} else {
					$warn .= "\\nWe regret that we cannot accept this person's credit card. Please "
						. "enter the info for a different person.\\n\\n"
						. "Should they have questions, have them contact Customer Service "
						. "at (877) 278-5188.\\n";
					$newemail = '';
					$newphone = '';
				}
			} // end of blocked CC
		} // end of good cardholder email
	} // end of cardholder email there.
} // end of email tests and no errors and action = 'agree'

if (strlen($err) > 0 || strlen($savemsg) > 0 || strlen($warn) > 0 
 || strlen($msg) > 0 || strlen($confmsg) > 0) {
	// note that $cancelmsg is not included.
	$action = '';
}

if (strlen($action) > 0) {
	if ($action == "back") {
		// only available if logged in
		// ClearPaymentCookies(true);
		$lnk = PageGet();
		if (stripos($lnk, "adiNewOrder") !== false) $lnk = "adiOrderList.php";
		
	} elseif ($action == "cancel") {
		// ClearPaymentCookies(true);
		if ($linked) $lnk = "adiLogout.php";
		else $lnk = "adiMain.php";
	
	} elseif ($action == 'agree') {
		
		// set cookie and add session vars
		setcookie('cc_test', 'link', time()+3600, "/");
		// this is the value expected by PaymentLink upon load.
		
		$_SESSION['cc_tries']			= 0;
//		$_SESSION['cc_name'] 			= $newname;
//		$_SESSION['cc_addr'] 			= $newaddr;
//		$_SESSION['cc_city'] 			= $newcity;
//		$_SESSION['cc_state'] 			= $newstate;
//		$_SESSION['cc_zip'] 			= $newzip;
		$_SESSION['cc_email'] 			= $newemail;
//		$_SESSION['cc_phone'] 			= $newphone;
		$_SESSION['cc_agent_name'] 		= $agentName;
		$_SESSION['cc_agent_company'] 	= $agentCompany;
		$_SESSION['cc_agent_email'] 	= $agentEmail;
		$_SESSION['cc_agent_phone'] 	= $agentPhone;
		$_SESSION['cc_order_number']	= $ord_number;
		$lnk = "adiPayeezyLink.php";
		
	} elseif (strlen($action) > 0) {
		$t = "Unhandled action of '" . $action . "'. Link was ";
		if (strlen($lnk) == 0) $t .= "blank.";
		else $t .= $lnk . ".";
		trigger_error($t);
		$err = '<span class="warning">Processing Error</span><br><br>'
			. 'An unexpected error has occurred. If this persists, please contact Tech Support '
			. 'at (877) 278-5188.';
		$action = '';
		$lnk = '';
	}
} // end of action > ''
	
if (strlen($err) > 0) {
	$lnk = '';
	$action = '';
	$savemsg = '';
	$warn = '';
	$msg = '';
	$confmsg = '';
	$cancelmsg = '';
	// ClearPaymentCookies(true);
	unset($_SESSION['cc_tries']);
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
}

if (strlen($lnk) > 0) {
	if ($action != "agree") {
		// ClearPaymentCookies(true);
		unset($_SESSION['cc_tries']);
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
	}
	$action = "goto";
}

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

<title>Payment Terms</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var cancelmsg = "<?php echo $cancelmsg;?>";
if (cancelmsg > '') alert(cancelmsg);

var savemsg = "<?php echo $savemsg;?>";
if (savemsg > '') {
	alert(savemsg);
}

var warn = "<?php echo $warn;?>";
if (warn > '') alert(warn);

var msg = "<?php echo $msg;?>";
if (msg > '') alert(msg);


function Changed(fld)
{
	if (fld == undefined) init = true;

	// If uid > 0, user is logged in. If not, they linked in.
	var uid = <?php echo $un;?>;

	var btn = document.getElementById('cmdContinue');
	var ctls = [];
	var ut = "<?php echo $ut;?>";
	var third = <?php if ($ord_3rd_party_pmt == 'Y') echo "true"; else echo "false";?>;
	var pubusr = ut == "Public User";
	var notpub = (!(ut == "Public User"));
	var payorthere = <?php if ($ord_payor_email > '') echo 'true'; else echo 'false';?>;

	if (notpub) {
		document.getElementById('agreeCk').checked = true;
		RadioSet(document.adiPaymentTerms['cardholderRadio'], "A")
	}

	var agreed = document.getElementById('agreeCk').checked;
	var setting = RadioGet(document.adiPaymentTerms['cardholderRadio']);

	// hide all tables except Agree.
	document.getElementById('cardholderRadiosTbl').style.display = "none";
	document.getElementById('cardholderInfoTbl').style.display = "none";
	document.getElementById('cardholderMsg').style.display = "none";
	document.getElementById('agentMsg').style.display = "none";
	document.getElementById('agentInfoTbl').style.display = "none";
	document.getElementById('correctinfo').style.display = "none";
	document.getElementById('emailMsg').style.display = "none";
	btn.disabled = true;

	if (!(agreed)) return;
	
	if (pubusr) {
		document.getElementById('cardholderRadiosTbl').style.display = "";
		if (setting == '') {
			return;
		}
	}

	document.getElementById('cardholderInfoTbl').style.display = "";
	
	if (pubusr) {
		if (setting == 'C') { // this is the cardholder.
			document.getElementById('cardholderMsg').style.display = "";
			document.getElementById('agentName').value = '';
			document.getElementById('agentCompany').value = '';
			document.getElementById('agentEmail').value = '';
			document.getElementById('agentPhone').value = '';

		} else { // This is an agent.
			document.getElementById('agentMsg').style.display = "";
			document.getElementById('agentInfoTbl').style.display = "";
			document.getElementById('emailMsg').style.display = "";
			ctls.push("agentName");
			ctls.push("agentEmail");
			ctls.push("agentPhone");
			ctl = document.getElementById('agentCompany');
			if (ctl.value > '') {
				ctl.style.backgroundColor = 'white';
			} else {
				ctl.style.backgroundColor = 'lightblue';
			}
		}
	}

	ctls.push("newemail");
/*
	These are now done on Payeezy's page
	ctls.push("newname");
	ctls.push("newaddr");
	ctls.push("newcity");
	ctls.push("newstate");
	ctls.push("newzip");
	ctls.push("newphone");
*/
	bad = false;
	ctlfocus = '';

	for (x=0; x<ctls.length; x++) {
		ctl = document.getElementById(ctls[x]);
		if (ctls[x] == "newstate") {
			if (RadioGet(document.adiPaymentTerms['newstate']) == "??") {
				document.getElementById('newstate').style.backgroundColor="yellow";
				if (ctlfocus == '') focusctl = ctl;
				bad = true;
			} else {
				document.getElementById('newstate').style.backgroundColor="white";
			}
		} else if (ctl.value > '') {
			ctl.style.backgroundColor = 'white';
		} else {
			ctl.style.backgroundColor = 'yellow';
			if (ctlfocus == '') focusctl = ctl;
			bad = true;
		}
	}
	
	document.getElementById('buttonsTbl').style.display = "";
	btn.disabled = bad; // true if bad
	if (bad) {
		document.getElementById('correctinfo').style.display = "none";
		if (ctlfocus > '') focusctl.focus();
	} else {
		document.getElementById('correctinfo').style.display = "";
	}

	// A non-public user is ALWAYS an agent, so hide agree and cardholder radios.
	// Fields should already be loaded with user info.
	if (notpub) {
		document.getElementById('agreeTbl').style.display = "none";
		document.getElementById('cardholderRadiosTbl').style.display = "none";
		document.getElementById('cardholderInfoTbl').style.display = "";
		document.getElementById('agentInfoTbl').style.display = "none";
		document.getElementById('agentMsg').style.display = "none";
	}
}

function ChangedAgree()
{
	var agreed = document.getElementById('agreeCk').checked;
	if (!(agreed)) {
		alert("You must agree to the Terms & Conditions to pay using a credit card.");
	}
	Changed();
}

function ChangedEmail(ctlname)
{
	var ctl = document.getElementById(ctlname);
	var email = ctl.value;
	var txt = '';
	

	email = trim(email.toLowerCase());
	ctl.value = email;
	if (email == '') {
		Changed();
		return;
	}

	if (email == "condosafeinfo@corelogic.com" || email == "condosafe@corelogic.com") {
		alert("That email address is not allowed here.");
		ctl.value = '';
		Changed();
		return;
	}

	var r = verifyEmail(email);
	if (r > '') {
		alert("That email address is invalid. Reason:\n  " + r);
		ctl.value = '';
		Changed();
		return;
	}

	// email addresses must be different
	var tst1 = document.getElementById('newemail').value;
	var tst2 = document.getElementById('agentEmail').value;
	if (tst1 > '' && tst2 > '') {
		if (tst1 == tst2) {
			alert("Cardholder and Authorized Person cannot have the same email address.");
			document.getElementById('newemail').value = '';
		}
		Changed();
		return;
	}
	
	var xmlhttp;
	xmlhttp = new XMLHttpRequest();
	xmlhttp.open("GET","ajax_user_data.php?eml=" + email, false);
	xmlhttp.send();
    txt = trim(xmlhttp.responseText);
    if (txt.substring(0,4) == "JSON") {
    	if (ctlname == "agentEmail") {
    		document.getElementById('agentName').value = '';
    		document.getElementById('agentCompany').value = '';
    		document.getElementById('agentPhone').value = '';
    	}
    	Changed();
    	return;
	}

	// User email was found. Clear/set the other fields for that email.
	var U = JSON.parse(txt);

	if (U.user_type == "System Admin") {
		alert("That email cannot be used here.");
		ctl.value = '';
		Changed();
		return;
	}

	if (U.user_relationship == "Client") {
		alert("That email cannot be used here.");
		ctl.value = '';
		Changed();
		return;
	}

	if (U.user_status == "B") {
    	if (ctlname == "agentEmail") {
			alert("We regret we cannot allow you to enter credit card transactions. "
				+ "Please contact Customer Service at (877) 278-5188 to get this resolved.");
			document.getElementById('agentName').value = '';
			document.getElementById('agentCompany').value = '';
			document.getElementById('agentPhone').value = '';

			if (document.getElementById('neword').value == 'Y') SubmitIt('cancel');
			else SubmitIt('back');
			return;
			
    	} else {
			alert("This person's credit card may not be used. Should they have questions, "
				+ "they should contact Customer Service at (877) 278-5188.");
		}
		ctl.value = '';
		Changed();
		return;
	}

	// build user's full name.
	if (ctlname == "agentEmail") {
		var fullname = trim(U.user_first + ' ' + U.user_middle);
		fullname = fullname + ' ' + U.user_last;
		if (U.user_gen > '') fullname = fullname + ", " + U.user_gen;
		document.getElementById('agentName').value = fullname;
		document.getElementById('agentCompany').value = U.user_company;
		document.getElementById('agentPhone').value = U.user_phone_pri;
	} else {
/*
	Now entered on Payeezy
		// max name length for cards is 30.
		var fullname = trim(U.user_first + ' ' + U.user_middle);
		fullname = fullname + ' ' + U.user_last;
		if (U.user_gen > '') fullname = fullname + " " + U.user_gen;
		
		if (fullname.length > 30 && U.user_first.length > 1 && U.user_middle_length > 1) {
			// use only middle initial
			fullname = U.user_first + ' ' + U.user_middle.substr(0,1) + ' ' + U.user_last;
			if (U.user_gen > '') fullname = fullname + " " + U.user_gen;
		}
		if (fullname.length > 30) {
			// use only initials
			fullname = U.user_first.substr(0,1) + ' ';
			if (U.user_middle > '') fullname = fullname +  ' ' + U.user_middle.substr(0,1) + ' ';
			fullname = fullname + U.user_last;
			if (U.user_gen > '') fullname = fullname + " " + U.user_gen;
		}
		if (fullname.length > 30 && U.user_gen.length > 0) {
			// drop the generation
			fullname = U.user_first.substr(0,1) + ' ';
			if (U.user_middle > '') fullname = fullname + ' ' + U.user_middle.substr(0,1) + ' ';
			fullname = fullname + U.user_last;
		}
		if (fullname.length > 30 && U.user_middle.length > 0) {
			// drop middle initial
			fullname = U.user_first.substr(0,1) + ' ' + U.user_last;
		}
		if (fullname.length > 30) {
			// truncate last name
			fullname = U.user_first.substr(0,1) + ' ' + U.user_last;
			fullname = fullname.substr(0,30);
		}
		document.getElementById('newname').value = fullname;
		document.getElementById('orig_newname').value = '';
		ChangedName('newname');
		
		// process address
		var addr = U.user_address;
		if (U.user_unit > '') addr = addr + ' ' + U.user_unit;
		document.getElementById('newaddr').value = addr;
		document.getElementById('orig_newaddr').value = '';
		ChangedName('newaddr'); // this tests for max length of 30
		
		city = U.user_city;
		if (city.length > 20) city = city.substr(0,20);
		document.getElementById('newcity').value = city;
		document.getElementById('orig_newcity').value = '';
		ChangedName('newcity');
		
		// These were validated when entered into user record.
		document.getElementById('newstate').value = U.user_state;
		document.getElementById('newzip').value = U.user_zip;
*/
		document.getElementById('newphone').value = U.user_phone_pri;
	}
	Changed();
	
} // end of ChangedEmail()

function ChangedName(ctlname)
{

	var oldctl = document.getElementById('orig_' + ctlname);
	var old = oldctl.value;

	var ctl = document.getElementById(ctlname);
	var nm = ctl.value;

	if (nm > '') {
		if (old.length == 0) {
			nm = PCase(nm);
			ctl.value = nm;
			oldctl.value = nm;
		}

		if (ctlname == 'newname') {
			a = nm.split(' ');
			if (a.length == 1) {
				alert("Please provide a complete name.");
			} else {
				nm = nm.replace(',', '');
				ctl.value = nm;
				if (nm.length > 30) {
					alert("Our card processor allows a maximum of 30 characters for the name.\n"
						+ "Please see if you can shorten your entry.");
				}
			}
		}
		if (ctlname == 'newaddr') {
			nm = nm.replace("#", "");
			nm = nm.replace(" Apt ", " ");
			nm = nm.replace(" apt ", " ");
			nm = nm.replace(" Unit ", " ");
			nm = nm.replace(" unit ", " ");
			ctl.value = nm;
			if (nm.length > 30) {
				alert("Our card processor allows only 30 characters for the address.\n"
					+ "Please see if you can abbreviate to shorten your entry.");
			}
		}
	}
	Changed();
}

function ChangedPhone(ctlname)
{
	ctl = document.getElementById(ctlname);
	phone = ctl.value;

	if (phone.length == 0) {
		// let it fall through
	} else if (phone.length < 10) {
		alert("That phone number appears to be incomplete. Please try again.");
		ctl.value = '';
	} else {
		checkedPhone = verifyPhone(phone);
		if (checkedPhone == "bad") {
			alert ("That phone number is not formatted correctly. Please try again.");
			ctl.value = '';
		} else {
			ctl.value = checkedPhone;
		}
	}
	Changed();
}

function ChangedZip()
{
	var val = document.getElementById('newzip').value;
	var bad = false;
	if (val == '') {
		// skip tests
		
	} else if (val.length == 9 && IsNumeric(val)) {
		val = val.substr(0,5) + "-" + val.substr(5,4);
		document.getElementById('newzip').value	= val;
		
	} else if (!(val.length == 5) && !(val.length == 10)) {
		bad = true;
		
	} else if (val.length == 5) {
		if (!(IsNumeric(val))) bad = true;
		
	} else {
		a = val.split('-');
		if (!(a.length == 2)) {
			bad = true;
		} else if (IsNumeric(a[0]) && IsNumeric(a[1])) {
			// it's ok
		} else {
			bad = true;
		}
	}	
	if (bad) {
		alert("The Zip Code was not valid. Please enter it again.");
		document.getElementById('newzip').value	= '';
	}
	Changed();
}	
		
function NotAgree(source)
{
	if (source == undefined) source = 'btn';
	var del = "<?php if ($ord_delivered_time > '') echo 'Y'; else echo 'N';?>";
	var ut = "<?php echo $ut;?>";
	var rush = "<?php echo $ord_rush;?>";
	var regdays = "<?php echo $prod_reg_days;?>";
	var rshdays = "<?php echo $prod_rush_days;?>";
	if (rush == 'Y') var days = rshdays;
	else var days = regdays;
	
	if (ut == "Public User") {
		if (source == "link") {
			var txt = "You must agree to these Terms and Conditions before you can enter your payment.\n\n"
					+ "Click OK to stay here to accept the terms or Cancel to abort your payment.\n\n"
					+ "Should you have questions or concerns regarding these Terms & Conditions or our "
					+ "policies relating to paying by credit card, please call us at (877) 278-5188.\n\n";
			if (confirm(txt)) return;
		}
		if (del == "Y") {
			txt = "IMPORTANT - "
			txt + "This order has been delivered so payment is due immediately. Please return "
				+ "here as soon as possible and make the payment.";
		} else {
			txt = "REMEMBER - "
				+ "No work can be done on this order until the payment information has been "
				+ "provided. It will remain pending for " + days + " days after it was entered, and "
				+ "afterward will be subject to automatic cancellation.";
		}
		alert(txt);
	}

	SubmitIt('cancel');
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	document.adiPaymentTerms.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	body { font-size:90% }
	li { margin-top:8px; margin-bottom:8px; line-height:16px }
	li.inner { padding-top:2px; padding-bottom:0; margin-top:2px; margin-bottom:0 }
	select option { background:white }
	select option[value="??"] { background:yellow }
</style>

</head>

<body>
<div class="container">
<form name="adiPaymentTerms" action="adiPaymentTerms.php" method="post">

<?php
	if ($err > '') $txt = "Cannot Accept Payment";
	elseif ($ut == "Public User") $txt = "Payment Terms";
	else $txt = "Cardholder Info";
	if ($linked) PageHeader($txt, "Y", "N");
	else PageHeader($txt, "Y", "Y");
	
	if ($err > '') {
		echo '<div style="margin-left:10px; margin-top:5px">';
		echo $err . '<br><br>';
		if (!$linked) {
			echo '&emsp;<a style="font-weight:bold; font-size:120%" href="adiMain.php">Main Menu</a>';
		} else {
			echo '&emsp;<a  style="font-weight:bold; font-size:120%" href="adiLogout.php">Exit</a>';
		}
		echo '</div>';
		die();
	}
?>

<input type="hidden" id="action"	name="action" 	value="<?php echo $action;?>" />
<input type="hidden" id="neword"	name="neword"	value="<?php echo $neword;?>" />
<input type="hidden" id="orig_agentName" 	name="orig_agentName"
	value="<?php echo $orig_agentName;?>" />
<input type="hidden" id="orig_agentCompany"	name="orig_agentCompany"
	value="<?php echo $orig_agentCompany;?>" />
<input type="hidden" id="orig_newname"	name="orig_newname"
	value="<?php echo $orig_newname;?>" />
<input type="hidden" id="orig_newaddr"	name="orig_newaddr"
	value="<?php echo $orig_newaddr;?>" />
<input type="hidden" id="orig_newcity"	name="orig_newcity"
	value="<?php echo $orig_newcity;?>" />
	
<input type="hidden" id="charge_amt" name="charge_amt" value="<?php echo $charge_amt;?>" />
<input type="hidden" id="newpmtfee" name="newpmtfee" value="<?php echo $newpmtfee;?>" />
<input type="hidden" name="newname" id="newname" value="<?php echo $newname;?>" />
<input type="hidden" name="newaddr" id="newaddr" value="<?php echo $newaddr;?>" />
<input type="hidden" name="newcity" id="newcity" value="<?php echo $newcity;?>" />
<input type="hidden" name="newstate" id="newstate" value="<?php echo $newstate;?>" />
<input type="hidden" name="newzip" id="newzip" value="<?php echo $newzip;?>" />
<input type="hidden" name="newphone" id="newphone" value="<?php echo $newphone;?>" />

<div id="content" style="margin-left:5px; margin-right:5px; margin-bottom:30px">

<table style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
	<tr>
		<td style="padding-bottom:5px; width:110px; font-weight:bold">
			Order Number:
		</td>
		<td style="padding-bottom:5px; width:150px; font-weight:bold">
			<?php echo $ord_number;?>
		</td>
    	<td style="vertical-align:top; text-align:right"><?php
        	if ($ut == "Public User") { ?>
        		<a href="javascript: window.print()">Print</a><?php
        	} else { ?>
        		<a href="javascript: SubmitIt('back')">Back</a><?php
        	} ?>
        </td>
	</tr>
	<tr>
		<td style="padding-bottom:5px; font-weight:bold">
			Report Type:
		</td>
		<td colspan="2" style="padding-bottom:5px; padding-right:5px; font-weight:bold">
			<?php echo $prod_display_name;?>
		</td>
	</tr>
	<tr>
		<td style="padding-bottom:5px; font-weight:bold">
			Home/Unit:
		</td>
		<td colspan="2" style="padding-bottom:5px; padding-right:5px; font-weight:bold">
			<?php echo $home_address;?>
		</td>
	</tr>
	
	<tr>
		<td style="padding-bottom:15px; font-weight:bold">
			Payment Amt:
		</td>
		<td colspan="2" style="padding-bottom:15px; padding-right:5px; font-weight:bold">
			<?php echo "$" . number_format($charge_amt, 2);?>
		</td>
	</tr>
</table>

<?php

$usingtestsystem = stripos($siteroot, "test") !== false || stripos($siteroot, "adinew") !== false;

if (!$usingtestsystem && ($ord_cam == 998 || $ord_cam == 999)) { ?>
	<p class="warningmed" style="margin-bottom:2px">
		Note!&nbsp;&nbsp;You are processing a "live" payment for a Demo Client order!
	</p>
	<p class="adiblue" style="margin-top:2px; margin-bottom:0px; font-weight:bold">
	Valid card info will be required and, if accepted, the card will be charged.<?php
	if ($ut != "Public User") { ?>
		&nbsp;To avoid this,<br>cancel this payment and change the Payment Method to something other than Credit Card.<?php
	} ?>
	</p><?php
}

if ($ut == "Public User") { ?>
    <p class="adiblue" style="font-size:150%"><b>Credit Card Payment Terms &amp; Conditions</b></p>

	<p class="adiblue" style="font-weight:bold; font-size:130%; margin-bottom:5px">
	We accept MasterCard<span style="vertical-align:super;font-size:70%">&reg;</span> and
	Visa<span style="vertical-align:super;font-size:70%">&reg;</span></p>
	<p style="font-size:140%; font-weight:bold; color:red; margin-top:0px">
	We do <b><u>NOT</u></b> accept American Express<span style="vertical-align:super;font-size:70%">&reg;</span> or Discover<span style="vertical-align:super;font-size:70%">&reg;</span>.</p>

	<span style="font-size: larger; padding-top:20px"><b>By submitting this debit/credit card transaction you:</b></span>
	<ol style="margin-top: 2px; margin-bottom: 20px">
	<li>Attest that you are the Cardholder or are legally authorized to use their card <i>for this specific purchase</i>.</li>
	<li>Certify that the information you provide here is complete, true, and accurate.</li>
	<li>If the Cardholder, agree to pay the total amount shown according to the Card Issuer Agreement.</li>
	<li>If <i>not</i> the Cardholder, acknowledge that you will be responsible for payment should the Cardholder dispute this charge.</li>
	<li>Understand that intentionally entering incorrect information here can result in being blocked from paying by credit card.</li>
	<li>Consent to the addition of a Convenience Fee for using this online payment service.</li>
	</ol><?php

	if ($ord_status != "Delivered") { ?>
		<span style="font-size: larger; padding-top:20px"><b>Changes &amp; Cancellations:</b></span>
		<ol style="margin-top: 2px; margin-bottom: 20px">
		<li>If changes are made to the services requested prior to the Order being emailed or shipped, a corresponding adjustment will be made to the final amount charged. You will be notified by email of any changes in the final charge amount.</li>
		<li>If additional services are requested for this specific Order after delivery, this transaction will be referenced and a second charge made to this account based upon the authorization given here.</li>
		<li>Should the Order be cancelled prior to delivery, this account may still be charged for any costs already incurred by the association or its management company. You will be notified by email of any such charges.</li>
		<li><b>ONCE AN ORDER HAS BEEN EMAILED OR SHIPPED, NO REFUNDS WILL BE MADE.</b></li></ol><?php
	}

} else { ?>
	<b><span class="adiblue" style="font-size:125%; padding-top:10px">When entering a payment for a customer:</span></b>
	<ul style="margin-top: 2px; margin-bottom: 20px">
		<li>Verify that you are speaking with the Cardholder. <b><u>If not</u></b>:</li>
			<ul>
				<li><u>Do not enter the payment</u>.</li>
				<li>Tell the customer to have the Cardholder call or go online to make payment.</li>
				<li>Offer to update the Payor information and send a new payment request.</li>
			</ul>
		<li>Confirm that the customer is using a MasterCard<span style="vertical-align:super;font-size:70%">&reg;</span>
			 or	Visa<span style="vertical-align:super;font-size:70%">&reg;</span>. We do <b><u>not</u></b> accept American Express<span style="vertical-align:super;font-size:70%">&reg;</span> or Discover<span style="vertical-align:super;font-size:70%">&reg;</span>.</li>
		<li>If you see a message saying "We cannot accept credit card payment from this person":</li>
			<ul>
				<li>The Cardholder has an unresolved chargeback.</li>
				<li><u>No</u> card for that person can be accepted.</li>
				<li>Have them contact ResaleDocPro at (877) 278-5188 to resolve the chargeback.
				<li>Until it is resolved, they may only pay by Cash, Cashier's Check, or Money Order.</li>
			</ul>
		<li>After the payment is approved, advise the Cardholder that they will receive a receipt via email<br>
and that the transaction will appear on their account as "<?php echo $cam_alias;?>".</li>
		<li>If the card is declined and you can't fix the problem based upon the message shown,<br><u>you cannot help them</u>.
&nbsp;They must contact their bank or use a different card.</li>
	</ul><?php
} ?>

<table id="agreeTbl" style="margin-left:5px; margin-top:20px">
	<tr>
		<td>
			<input type="checkbox" id="agreeCk" name="agreeCk" style="width:18px; height:18px"
				onclick="ChangedAgree()" <?php if ($agreeCk == "Y") echo "checked ";?> />
		</td>
		<td class="adiblue" style="font-size:120%; padding-left:5px">
			<b>I have read and agree to the above Terms &amp; Conditions.</b>
		</td>
	</tr>
	<tr id="notAgreed">
		<td></td>
		<td class="adiblue">
			<b><i>&nbsp;If you do NOT agree, click <a href="javascript:NotAgree('link')">here</a></i>.</b>
		</td>
	</tr>
</table>

<table id="cardholderRadiosTbl" style="border-style:none; margin-top:20px">
	<tr>
		<td class="adiblue" style="font-size:120%"><b>Please select one of the following:</b>
	</tr>
	<tr>
		<td style="padding-left:20px">
			<span id="radioC">
				<input type="radio" name="cardholderRadio" id="cardholderRadio" value="C"
				onclick="Changed()" <?php if ($cardholderRadio == 'C') echo 'checked ';?>/>
			</span>
			My name appears on the card.
		</td>
	</tr>
	<tr>
		<td style="padding-left:20px">
			<span id="radioA">
				<input type="radio" name="cardholderRadio" id="cardholderRadio" value="A"
				onclick="Changed()" <?php if ($cardholderRadio == 'A') echo 'checked ';?>/>
			</span>
			I am <b><u><i>not</i></u></b> the Cardholder, but have been authorized to use their card.
		</td>
	</tr>
</table>

<table id="agentInfoTbl" style="margin-top:20px">
	<tr>
		<td colspan="2" class="adiblue">
			<span style="font-size:120%"><b>Please provide <i><u>your</u></i> information:</b></span><br>
			<span style="padding-left:20px">
				<i>(All fields except Company are required.)</i>
			</span>
		</td>
	</tr>
	<tr>
		<td style="padding-left:20px; padding-right:5px">Your Email:</td>
		<td>
			<input type="text" size="30" name="agentEmail" id="agentEmail"
				 autocomplete="none" onchange="ChangedEmail('agentEmail')"
				value="<?php echo $agentEmail;?>" />
		</td>
	</tr>
	<tr>
		<td style="padding-left:20px; padding-right:5px">Your Name:</td>
		<td>
			<input type="text" size="30" name="agentName" id="agentName"
				autocomplete="none" onchange="ChangedName('agentName')"
				value="<?php echo $agentName;?>" />
		</td>
	</tr>
	<tr>
		<td style="padding-left:20px; padding-right:5px">Your Company:</td>
		<td>
			<input type="text" size="30" name="agentCompany" id="agentCompany"
				autocomplete="none" onchange="ChangedName('agentCompany')"
				value="<?php echo $agentCompany;?>" />
		</td>
	</tr>
	<tr>
		<td style="padding-left:20px; padding-right:5px">Your Phone:</td>
		<td>
			<input type="text" size="15" name="agentPhone" id="agentPhone"
				autocomplete="none" onchange="ChangedPhone('agentPhone')"
				value="<?php echo $agentPhone;?>" />
		</td>
	</tr>
</table>

<table id="cardholderInfoTbl" style="margin-top:20px">
	<tr id="cardholderMsg">
		<td colspan="3" class="adiblue">
			<span style="font-size:120%"><b>Please provide the following information:</b></span><br>
			<span style="padding-left:20px"><i>(This information is required.)</i></span>
		</td>
	</tr>
	<tr id="agentMsg">
		<td colspan="3" class="adiblue">
			<span style="font-size:120%"><b>Cardholder information:</b></span><br>
			<span style="padding-left:20px"><i>(This information is required.)</i></span>
		</td>
	</tr>
	<tr>
		<td style="padding-left:20px; padding-right:5px; padding-top:20px">Cardholder Email:</td>
		<td style="padding-top:20px">
			<input type="text" name="newemail" id="newemail" size="30"
				autocomplete="none" value="<?php echo $newemail;?>"
				onchange="ChangedEmail('newemail')"/>
		</td>
		<td style="width:250px">&nbsp;</td>
	</tr>
	<tr>
		<td id="emailMsg" colspan="2" class="adiblue" style="padding-left:20px; padding-top:10px; padding-bottom:20px">
			<b><i>Please be sure you put the CARDHOLDER???S email above, NOT your email,<br>so the caredholder knows their card has been used to pay for this Order.</i></b>
		</td>
	</tr>
</table>

<table id="buttonsTbl" style="width:650px; margin-top:20px; margin-left:10px;
		border-style:none; border-spacing:0px; padding:0px">
	<tr id="correctinfo">
		<td colspan="2" class="warningmed" style="padding-bottom:15px">
			Before continuing, make sure that you are paying for the correct order.<br>
			Verify the home address, report type and all information you entered.
		</td>
	</tr>
	<tr>
		<td colspan="3" class="medblue" style="padding-bottom:20px">
			The charges will appear on the card statement as <b>"<?php echo $cam_alias;?>".</b>
		</td>
	</tr>
	<tr id="btnsRow">
    	<td style="width: 50%; text-align:center">
			<input type="button" id="cmdContinue" value="Make Payment" onclick="SubmitIt('agree')" />
        </td>
    	<td style="width: 50%; text-align:center">
			<input type="button" value="<?php
				if ($ut == "Public User") echo 'Cancel Payment';
				elseif ($neword == 'Y') echo 'Skip Payment';
				else echo 'Back';?>"
			onclick="<?php
				if ($ut == "Public User") echo "NotAgree('btn')";
				elseif ($neword == 'Y') echo "SubmitIt('cancel')";
				else echo "SubmitIt('back')";?>" />
        </td>
	</tr>
</table>
</div>

<script type="text/javascript">

	var lnk = "<?php echo $lnk;?>";
	var actn = "<?php echo $action;?>";
	var conf = "<?php echo $confmsg;?>";
	
	if (conf > '') {
		if (!(confirm(conf))) SubmitIt('cancel');
	}
	if (actn == "goto" && lnk > '') {
		location.replace(lnk);
	}
	
	Changed();
	document.getElementById('action').value = '';

</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>