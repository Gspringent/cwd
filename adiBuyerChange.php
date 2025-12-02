<?php
include_once("adiInclude.php");
include_once("adiIncludeEmails.php");
SessionSet(false, "adiBuyerChange");

/*
	This page allows for updating the buyer info on an order already entered.
	
	2022-09-23
		Initialize variables to prevent posting of errors on read failure.
	2021-08-02
		Don't allow "fidelitylv@yahoo.com" as buyer email.
	2021-06-14
		Text and formatting changes.
		For Lender reports, blank email and phone before saving.
	2021-06-13
		Final testing for StatusSet() and sending Hold Released emails. Note
		  that this page does not send the Manual Hold email because only an
		  admin can leave a required field blank.
	2021-06-11
		Allow admins to leave required fields blank.
	2021-06-06
		Allowed for StatusSet() now also setting due date.
	2021-05-22
		Changed StatusGet() to StatusSet().
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2021-04-28
		Allowed for new field prod_buyer_agent_allow.
		Added warning that name entered is what will appear on the reports.
		Removed the buyer_addr and buyer_csz fields. They are no longer used.
		Removed the agent checkboxes. They are no longer used.
		Allowed for display of "Buyer" or "Borrower".
		Moved function BuyerEmailAllowed() to adiInclude.php.
		Allow save by admins if required fields are missing.
	2021-02-14
		Allowed for new prod_buyer_info of "P". (Name, phone, and email required.)
	2021-01-31
		SendEmail() now does all status testing, addition of Hold Released history record,
		  and other processing needed to release order held due to missing email.
		Changed this page accordingly, and enhanced details used in Changed history
		  record and order notes.
		Allowed for Attorney users to be accepted when email is entered.
		If email is entered, auto set being Agent if user is Realtor or Attorney.
		Removed JS that set Buyer/Agent when form is loaded/refreshed. Now done by PHP.
		Added lookup of user info based upon buyer email when data is loaded.
	2021-01-01
		Removed email testing by calling StatusGet(). That logic is now included there.
	2020-11-15
		Make Buyer or Agent selection required.
		If on Hold, test for reason being bad buyer email. If so, and new email has
		  been entered, release hold.
	2019-09-22
		Test name against list of words not allowed.
	2019-09-15
		Added calledby param to validEmail().
		Added logic to load from user table if email found.
		Added autocomplete="nope" to all fields except email. This allows picking from
		  browser list for email without other fields being loaded.
	2019-09-14
		Test for 0 records returned by query to prevent ton of undefined variable errors.
	2019-09-06
		Modified ChangedEmail() to accomodate new text return vs true/false from verifyEmail().
	2019-08-21
		This page can now be accessed by Public Users for orders that have not 
		  yet been approved.
	2019-03-08
		Added display of reason for email being rejected.
	2017-07-30
		SessionSet already there. No links. No window.location's used.
	2017-03-21
		Bruce checked for PHP 7 changes.  None needed.
	2015-12-29
		New session handler.	
	2015-09-10
		Updated mysql_ functions.
	2015-09-04 - Require valid buyer email for CMI Disclosures and Escrows.
	2015-06-23 - Added session_write_close().
	2015-03-06 00:03:54 - Processed by HTML_to_CSS.
	2015-02-26 21:02:37 - Processed by HTML_to_CSS.
*/
	
// Test for active session:
if (!isset($_SESSION['sn_active']))			die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))		die("Change Buyer Info: Restricted access.");

// Get session vars.
if (isset($_SESSION['sn_order'])) {
	$ord = $_SESSION['sn_order'];
} else {
	$txt = '<span class="warning">The Order ID missing from your session.</span><br>'
		. "If this problem persists, contact Tech Support.<br>"
		. 'You should <a href="adiLogout.php">Log Out</a>, close your browser, then log back in.';
	die($txt);
}

$ut = $_SESSION['sn_user_type'];
$un	= $_SESSION['sn_user_id'];
$admin = $ut == "System Admin" || $ut == "Client Admin";

$err = '';
$msg = '';

$agent = false;
$newName = '';
$newEmail= '';
$newPhone= '';

// To prevent posting of errors when no data returned.
$ord_buyer_name		= '';
$ord_buyer_email	= '';
$ord_buyer_phone	= '';
$ord_status 		= '';
$prod_display_name	= '';
$prod_buyer_info	= '';
$ord_report_type 	= '';
$cam_name 			= '';
$ca_name 			= '';
$ord_home_house		= '';
$ord_home_street	= '';
$ord_home_unit		= '';
$action				= '';
$prod_buyer_agent_allow = '';


// Get the order data.
$conn2 = ConnectDB();

$sql2 = "SELECT orders.*, cam.cam_name, ca1.ca_name, "
	. "products.prod_display_name, products.prod_buyer_info, products.prod_buyer_agent_allow "
	  . "FROM orders "
	  . "INNER JOIN cam ON orders.ord_cam = cam.cam_id "
	  . "INNER JOIN ca1 ON orders.ord_ca = ca1.ca_id "
	  . "INNER JOIN products ON orders.ord_prod_id = products.prod_id "
	  . "WHERE ord_id = " . $ord;
$qry2 = mysqli_query($conn2, $sql2);
if (!$qry2) {
	$err = "Unable to retrieve the information for this order.  If the problem persists, "
		 . "contact Tech Support.";
	trigger_error("Failed when retrieving order & supplemental data:\n  Err: "
		 . mysqli_error($conn2) . "\n  SQL: " . $sql2 . "\n");

} else {
	if (mysqli_num_rows($qry2) > 0) {
		$row2 = mysqli_fetch_assoc($qry2);
		$row2 = ReadPrep($row2, true);
		extract($row2);
	} else {
		$err = "Could not retrieve the info for this order.  Please advise Tech Support.";
		trigger_error("No data returned by main query.  SQL was\n  " . $sql2 . "\n");
	}
	mysqli_free_result($qry2);
}
	
if ($err == '') {
	if (isset($_POST['action'])) {
		$action 	= $_POST['action'];
		$newName  	= NullPost('newName');
		$newEmail	= NullPost('newEmail');
		$newPhone	= NullPost('newPhone');
	} else {
		$action		= '';
		$newName  	= $ord_buyer_name;
		$newEmail	= $ord_buyer_email;
		$newPhone	= $ord_buyer_phone;
	} // end of first pass
} // end of no errors

$oldName  = NullPost('oldName', $ord_buyer_name);
$oldEmail = NullPost('oldEmail', $ord_buyer_email);
$oldPhone = NullPost('oldPhone', $ord_buyer_phone);
$oldStatus= NullPost('oldStatus', $ord_status);

// Set data dependent variables.
$report_name	= $prod_display_name;
$email_reqd 	= $prod_buyer_info == "E" || $prod_buyer_info == "P";
$name_reqd 		= $prod_buyer_info != 'N' && $prod_buyer_info != "Y";
$phone_reqd 	= $prod_buyer_info == 'P';

if ($ord_report_type == "Lender") {
	$b = "Borrower";
	$prod_buyer_agent_allow = 'N';
} else {
	$b = "Buyer";
}

// analyze action
if ($err == '' && $action == "continue") {
	if ($name_reqd && strlen($newName) == 0) {
		if (!$admin) $msg .= "The name of the " . $b . " is required for this order.\\n";
	}
	if ($prod_buyer_agent_allow == 'Y') $b .= "/Agent";
		
	if ($ord_report_type == "Lender") {
		// Lender reports only show name.
		$newEmail = '';
		$newPhone = '';
	} else {
		if (strlen($newEmail) == 0) {
			if (!$admin && $email_reqd) {
				$msg .= "You cannot save your changes without entering an email address "
				. "for the " . $b . ".\\n";
			}
		} else {
			if (!validEmail($newEmail, "adiBuyerChange")) {
				$msg .= "The email address is invalid.\\n"
					. "Reason: " . $_SESSION['sn_error'] . ")\\n";
				$_SESSION['sn_error'] = '';
				$newEmail = '';
				
			} else {
				$test = BuyerEmailAllowed($newEmail, $ord_rqstr_email, 
					$ord_rqstr_rel, $prod_buyer_agent_allow, 'adiBuyerChange');
				if ($test != 'OK') {
					$msg .= $test . "\\n";
					$newEmail = '';
				}
			}
		} // end of email is there
		
		if (!$admin && $phone_reqd && strlen($newPhone) == 0) {
			// phone is validated by JavaScript
			$msg .= "A phone number for the " . $b . " is required.\\n";
		}
	} // end of not Lender report
	
	if ($msg > '') $action = '';
} // end of no errors and continue

if ($err == '' && $action == "continue") {

	// build the order notes.
	$by = '';
	if (isset($_SESSION['sn_user_type'])) {
		if ($_SESSION['sn_user_type'] == "Public User") {
	 		if (isset($_SESSION['sn_user_short_name']) && strlen($_SESSION['sn_user_short_name']) > 0) {
				$by = $_SESSION['sn_user_short_name'];
			}
		} else {
			if (isset($_SESSION['sn_user_name']) && strlen($_SESSION['sn_user_name']) > 0) { 
				$by = $_SESSION['sn_user_name'];
			}
		}
	}
	
	$in = array($ord_buyer_name, $ord_buyer_email, $ord_buyer_phone);
	$out = array($newName, $newEmail, $newPhone);
	
	$added = '';
	$dropped = '';
	$changed = '';
	
	if (strlen($in[0]) == 0 && strlen($out[0]) > 0) $added .= "name, ";
	elseif (strlen($in[0]) > 0 && strlen($out[0]) == 0) $dropped .= "name, ";
	elseif ($in[0] != $out[0]) $changed .= "name, ";
	
	if (strlen($in[1]) == 0 && strlen($out[1]) > 0) $added .= "email, ";
	elseif (strlen($in[1]) > 0 && strlen($out[1]) == 0) $dropped .= "email, ";
	elseif ($in[1] != $out[1]) $changed .= "email, ";

	if (strlen($in[2]) == 0 && strlen($out[2]) > 0) $added .= "phone";
	elseif (strlen($in[2]) > 0 && strlen($out[2]) == 0) $dropped .= "phone";
	elseif ($in[2] != $out[2]) $changed .= "phone";

	if (strlen($added) > 0)   $added   = "Added "   . trim($added, ", ") . ". ";
	if (strlen($dropped) > 0) $dropped = "Dropped " . trim($dropped, ", ") . ". ";
	if (strlen($changed) > 0) $changed = "Changed " . trim($changed, ", ") . ". ";
		
	if (strlen($by) > 0) $by = " by " . $by;
	
	$tst = $added . $dropped . $changed;
	if (strlen($tst) > 0) {
		$txt = date('m-d-Y', time()) . " - Buyer Info updated" . $by . ":\r\n - ";
		$txt .= $tst;
		if (strlen($ord_notes) > 0) $ord_notes .= "\r\n";
		$ord_notes .= $txt;
	}
	
	if ($ord_report_type == "Lender") {
		$newEmail = '';
		$newPhone = '';
	}
	$sql2 = "UPDATE orders SET"
		.	' ord_buyer_name = "'	. SavePrep($newName) . '",'
		.	' ord_buyer_addr = "",'
		.	' ord_buyer_csz = "",'
		.	' ord_buyer_phone = "'	. SavePrep($newPhone) . '",'
		.	' ord_buyer_email = "'	. SavePrep($newEmail) . '",'
		.	' ord_notes = "'		. SavePrep($ord_notes, false) . '" '
		.	'WHERE ord_id = ' 		. $ord;
	$qry2 = mysqli_query($conn2, $sql2);
	if (!$qry2) {
		$err = "Failed when updating " . $b . " info. If the error persists, advise Tech Support.";
		trigger_error("Update of " . $b . " Info failed:\r\n  Err: " . mysqli_error($conn2) 
			. "\r\n  SQL: " . $sql2 . "\r\n");
		$action = '';

	} else {
		$msg = "The update was successful.\\n";
		
		// Add Changed history record.
		$txt = "Updated " . $b . " info.";
		
		$HistID = HistoryAdd($ord_id, "Change", $txt);
		if ($HistID == -1) {
			// not critical for user
			trigger_error("Failed to add Change record to history for order " . $ord_number);
		}
		
	} // end of good query affected rows > 0
} // end of no errors and continue

if ($err == '' && $action == "continue") {
	// Set the status.		
	$_SESSION['sn_error'] = '';

	if (!StatusSet($ord, 'adiBuyerChange', true)) {
		// StatusSet calls GetHoldDays.
		global $missing_emails;
		$missing_emails = '';
		$_SESSION['sn_error'] = '';
		if ($ord_status == "On Hold") {
			$msg = "Your updates were successful, but we were unable to determine "
				. "if the Hold could be released.\\n\\n"
				. "Please contact Tech Support with the order number, " . $ord_number . ", so "
				. "that they can review the order.\\n";
		}
		$err = '';
		
	} else {
		// read back the orders record
		$sql2 = 'SELECT * FROM orders WHERE ord_id = ' . $ord_id;
		$qry2 = mysqli_query($conn2, $sql2);
		if (!$qry2) {
			trigger_error("Read back of order data after setting status failed:\r\n" 
				. " Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
			if ($ord_status == "On Hold") {
				$err = "We could not determine if the Hold on this order could be released.<br>"
					. "Please contact Tech Support immediately with the order number, "
					. $ord_number . ", so that they can review this order.";
			}
			$action = '';
			
		} else {
			$row2 = mysqli_fetch_assoc($qry2);
			ReadPrep($row2);
			extract($row2);
			mysqli_free_result($qry2);
		
			if ($oldStatus == "On Hold" && $ord_status != "On Hold") {
				$msg .= "The Hold on the order was released";
				$reason = "Needed " . $b . " information provided.";
				
				$HistID = HistoryAdd($ord_id, "Hold Released", $reason);
				
				if ($HistID == -1) {
					// not critical for user
					trigger_error("Failed to add Hold Released history record for order " 
						. $ord_number . ". Issues may arise with further processing.\\n");
					if ($ut == "Public User") $msg .= ".\\n";
					else $msg .= " but we could not add the history record or notify the "
						. "customer by email.\\n";
					
				} else {
					$e = SendEmail('Rel', $ord_id);
					if ($e == "Success!") {
						// order was released
						if ($ut == "Public User") $msg .= ".\\n";
						else $msg .= " and the customer was notified by email.\\n";
					} else {
						if ($ut == "Public User") $msg .= ".\\n";
						else $msg .= " but the email notifying the customer failed.\\n";
					}
				} // end of good hold released history add
			
			} elseif ($oldStatus != "On Hold" && $ord_status == "On Hold") {
				// order is now on hold
				// this can only happen if admin dropped required field.
				$msg .= "\\nTHIS ORDER IS NOW ON HOLD.\\n\\n";
				$txt = '';
				$a = array();
				$info = $prod_buyer_info;
				if ($info == 'N' || $info == 'Y') {
					// None of the fields are required.
				} else {
					if (strlen($newName) == 0 && ($info == 'R' || $info == 'E' || $info == 'P')) {
						$a[] = 'name';
					}
					if (strlen($newEmail) == 0 && ($info == 'E' || $info == 'P')) {
						$a[] = 'email';
					}
					if (strlen($newPhone) == 0 && $info == 'P') {
						$a[] = 'phone';
					}
					if (count($a) == 1) 	$txt = $a[0];
					elseif (count($a) == 2) $txt = $a[0] . " and " . $a[1];
					elseif (count($a) == 3) $txt = $a[0] . ", " . $a[1] . ", and " . $a[2];
					if (strlen($txt) > 0) {
						$msg .= "It cannot be delivered until the " . $txt;
						if (count($a) == 1) $msg .= " has been entered.\\n";
						else $msg .= " have been entered.\\n";
					} // end of there are missing fields.		
				} // end of there are required fields.
				
				$HistID = HistoryAdd($ord_id, "Manual Hold", "Missing " . $b . " information.");
				
			} elseif ($oldStatus == "On Hold" && $ord_status == "On Hold") {
				$msg .= "This order remains on Hold.";
				
			} // end of Hold tests
			
			$action = 'cancel';
			
		} // end of good readback after status update
	} // end of good StatusSet()
} // end of no errors and continue

$camname = HTMLPrep($cam_name);
$assnname = HTMLPrep($ca_name);
$homeaddr = trim(HTMLPrep($ord_home_house) . ' ' . HTMLPrep($ord_home_street));
if (strlen($ord_home_unit) > 0) $homeaddr .= ' # ' . HTMLPrep($ord_home_unit);

mysqli_close($conn2);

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
<meta http-equiv="Cache-control" content="no-cache">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">

<title>Change <?php echo $b;?> Info</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<link rel="stylesheet" href="calendar.css">

<script type="text/javascript">

var msg = "<?php echo $msg;?>";
var actn = "<?php echo $action;?>";
var b = "<?php echo $b;?>";

if (msg > '') alert(msg);

if (actn == 'cancel') {
	self.opener.document.location = self.opener.document.location;
	window.close();
}

function CancelIt()
{
	window.close();
}

function Changed()
{
	
	HighlightBlankFields();
	
	var ok = true;
	var reqd = "<?php echo $prod_buyer_info;?>";
	var puser = <?php if ($admin) echo 'false'; else echo 'true';?>;
	
	if (reqd == 'N' || reqd == 'Y') {
		// no test
	} else if (document.getElementById('newName').value == '') {
		ok = false;
	} else if (reqd == 'E') {
		if (document.getElementById('newEmail').value == '') ok = false;
	} else if (reqd == 'P') {
		if (document.getElementById('newEmail').value == '') ok = false;
		if (document.getElementById('newPhone').value == '') ok = false;
	}
	
	if (ok) {
		document.getElementById('cmdPost').disabled = false;
	} else {
		if (puser) {
			document.getElementById('cmdPost').disabled = true;
		} else {
			var txt = '';
			var status = "<?php echo $ord_status;?>";
			if (status == "On Hold") txt = "remain on Hold.";
			else txt = "be put on Hold.";
			alert("If you save your changes without providing the required fields, the "
				+ "order will " + txt);
			document.getElementById('cmdPost').disabled = false;
		}
	}
}

function ChangedBuyerName()
{
	var ctl = document.getElementById('newName');
	buy = ctl.value;
	
	var reqd = "<?php echo $prod_buyer_info;?>";
	var agent = "<?php echo $prod_buyer_agent_allow;?>";
	
	buy = buy.toLowerCase();
	
	if (buy == '') {
		ctl.defaultValue = '';
		Changed();
		return;
	}
	
	var bads = [
		"agency",
		"agent",
		"anybody",
		"anyone",
		"betty doe",
		"buyer",
		"can't",
		"don't",
		"joe blow",
		"john doe",
		" know",
		"not provided",
		"not known",
		"realtor",
		"realty",
		"ukn",
		"unknown",
		"won't"
	];

	for (var i=0; i < bads.length; i++) {
		if (buy.indexOf(bads[i]) > -1) {
			var txt = "This MUST be the name(s) of the " + b + "(s).";
			alert(txt);
			ctl.value = '';
			ctl.defaultValue = '';
			return;
		}
	}
	
	ChangedText('newName');	
}

function ChangedEmail()
{	
	var allow = <?php if ($prod_buyer_agent_allow == 'Y') echo 'true'; else echo 'false';?>;
	var info = "<?php echo $prod_buyer_info;?>"
	var b = "<?php echo $b;?>";
	var ctl = document.getElementById('newEmail');
	var eml = ctl.value;

	eml = eml.toLowerCase();
	eml = trim(eml);
	if (eml == 'fidelitylv@yahoo.com') {
		ctl.value = '';
		alert("That email cannot be used for the Buyer.");
		return;
	} else {
		ctl.value = eml;
	}	

	if (eml > '') {
		var r = verifyEmail(eml);
		if (r > '') {
			alert("That email address appears to be invalid.\nReason: " + r);
			document.getElementById(fld).value = '';
			Changed();
			return;
		}
		
		var xmlhttp;
		xmlhttp = new XMLHttpRequest();
		xmlhttp.onreadystatechange=function() {
			if (xmlhttp.readyState==4 && xmlhttp.status==200) {
			    txt = trim(xmlhttp.responseText);
			    if (txt.substring(0,4) == "JSON") {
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
				
				// build user's full name.
				var fullname = trim(U.user_sal + " " + U.user_first);
				fullname = trim(fullname + " " + U.user_middle);
				fullname = trim(fullname + " " + U.user_last);
				if (U.user_gen > '') fullname += ", " + U.user_gen;

			    var rel = U.user_relationship;
			    if (rel == "Real Estate Professional") rel = "Realtor";
				var a = rel.substr(0,1).toUpperCase();
				if (a == "A" || a == "E" || a == "I" || a == "O" || a == "U") {
					var typ = "an " + rel;
				} else {
					var typ = "a " + rel;
				}
			    
				if (rel == "Prospective Buyer" || rel == "Homeowner" || rel == "Investor") {
					// it's OK
					document.getElementById('newName').value = fullname;
					document.getElementById('newPhone').value = U.user_phone_pri;
					
				} else if (allow) {
					if (rel == "Attorney" || rel == "Realtor") {
						// it's OK, but don't change name.
						document.getElementById('newPhone').value = U.user_phone_pri;
						var txt = "The email you entered is for " + typ
							+ ". That person will be responsible for forwarding to the "
							+ b + "(s) the <?php echo $prod_display_name;?> and any "
							+ "documents provided when they are delivered.\n"
							+ "YOU are responsible for notifying this person of that "
							+ "responsibility.";
						alert(txt);
					} else {
						var txt = "The email you entered is for " + typ
							+ ". Only an Attorney or a Realtor can act as a " + b + "'s Agent.\n"
							+ "Please enter a different email.";
						alert(txt);
						ctl.value = '';
					}
					
				} else {
					var txt = "The email you entered is for " + typ
						+ ".\nThis email MUST be for the " + b + "(s).";
					alert(txt);
					ctl.value = '';
				}
				Changed();
				return;
			} // end of good return
		} // end of callback function
	
		xmlhttp.open("GET","ajax_user_data.php?eml=" + eml, true);
		xmlhttp.send();
	} // end of email > ''
	Changed();
} // end of function

function ChangedPhone(fld)
{
	ctl = document.getElementById(fld);
	if (ctl.value > '') ctl.value = verifyPhone(ctl.value);
	if (ctl.value == '') {
		var reqd = "<?php echo $prod_buyer_info;?>";
		if (reqd == "P") {
			alert("Please remember that the " + b + "'s phone number is required to save your changes.");
		}
		Changed();
		return;
	}
	
	var xmlhttp;
	xmlhttp = new XMLHttpRequest();
	xmlhttp.onreadystatechange=function() {
		if (xmlhttp.readyState==4 && xmlhttp.status==200) {
		    txt = trim(xmlhttp.responseText);
		    if (txt.substring(0,4) == "JSON") return;

			// User email was found. Clear/set the other fields for that email.	
			var U = JSON.parse(txt);
			
			if (U.user_type == "System Admin") {
				alert("That phone number cannot be used here.");
				ctl.value = '';
				return;		
			}
			
			if (U.user_relationship == "Client") {
				alert("That phone number cannot be used here.");
				ctl.value = '';
				return;	
			}
			
		    var rel = U.user_relationship;
		    if (rel == "Real Estate Professional") rel = "Realtor";
			var a = rel.substr(0,1).toUpperCase();
			if (a == "A" || a == "E" || a == "I" || a == "O" || a == "U") {
				var typ = "an " + rel;
			} else {
				var typ = "a " + rel;
			}

			var allow = <?php if ($prod_buyer_agent_allow == 'Y') echo 'true'; else echo 'false';?>;
	
			if (rel == "Prospective Buyer" || rel == "Homeowner" || rel == "Investor") {
				// it's OK - no further changes
				
			} else if (allow) {
				if (rel == "Attorney" || rel == "Realtor") {
					// it's OK
				} else {
					var txt = "The phone number you entered is for " + typ
						+ ". Only an Attorney or a Realtor can act as a " + b + "'s Agent.\n"
						+ "Please enter a phone number for the " + b + "(s) or their Agent.";
					alert(txt);
					ctl.value = '';
				}
				
			} else {
				var txt = "The phone number you entered is for " + typ
					+ ".\nIt MUST be for the " + b + "(s).";
				alert(txt);
				ctl.value = '';
			}
			return;
		} // end of good return
	} // end of callback function
	
	var phn = ctl.value.substr(0,14);
	phn = phn.replace(' ', '%20');
	xmlhttp.open("GET","ajax_user_data.php?phn=" + phn, true);
	xmlhttp.send();

	Changed();
}

function ChangedText(fld)
{
	var ctl = document.getElementById(fld);
	var old = ctl.defaultValue;
	if (old == '') ctl.value = PCase(ctl.value);
	ctl.defaultValue = ctl.value;
	Changed();
}

function Continue()
{
	document.getElementById("action").value = "continue";
	document.adiBuyerChange.submit();
}

function HighlightBlankFields() 
{
	var reqd = "<?php echo $prod_buyer_info;?>";
	var rpt = "<?php echo $ord_report_type;?>";
	if (reqd == 'Y' || reqd == 'N') {
		return;
	}
	
	if (document.getElementById('newName').value == '') {
		document.getElementById('newName').style.backgroundColor = 'yellow';
	} else {
		document.getElementById('newName').style.backgroundColor = 'white';
	}
	if (!(rpt == "Lender")) {
		if (reqd == 'E') {		
			if (document.getElementById('newEmail').value == '') {
				document.getElementById('newEmail').style.backgroundColor = 'yellow';
			} else {
				document.getElementById('newEmail').style.backgroundColor = 'white';
			}
			return;
		}	
		// P
		if (document.getElementById('newEmail').value == '') {
			document.getElementById('newEmail').style.backgroundColor = 'yellow';
		} else {
			document.getElementById('newEmail').style.backgroundColor = 'white';
		}
		if (document.getElementById('newPhone').value == '') {
			document.getElementById('newPhone').style.backgroundColor = 'yellow';
		} else {
			document.getElementById('newPhone').style.backgroundColor = 'white';
		}
	}
	return;
}

</script>


<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
</style>

</head>
<body>
<div class="container">
<form name="adiBuyerChange" action="adiBuyerChange.php" method="post" autocomplete="nope">

<?php 
	PageHeader('Change ' . $b . ' Info', "N");
	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));		
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: self.opener.document.location = self.opener.document.location; '
			. 'window.close();">Close</a>';
		die($err);
	} 
?>

<input type="hidden" name="action" 		id="action"		value="<?php echo $action;?>" />
<input type="hidden" name="oldName" 	id="oldName"	value="<?php echo $oldName;?>" />
<input type="hidden" name="oldEmail" 	id="oldEmail"	value="<?php echo $oldEmail;?>" />
<input type="hidden" name="oldPhone" 	id="oldPhone"	value="<?php echo $oldPhone;?>" />
<input type="hidden" name="oldStatus" 	id="oldStatus"	value="<?php echo $oldStatus;?>" />

<table style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
    <tr><td colspan="3" style="height: 10px"></td></tr>
	<tr>
    	<td style="width: 10px">&nbsp;</td>
    	<td style="width: 175px">Management Company:</td>
        <td><b><?php echo $camname;?></b></td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
    	<td>Association Name:</td>
        <td><b><?php echo $assnname;?></b></td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
    	<td>Property Address:</td>
        <td><b><?php echo $homeaddr;?></b></td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
        <td>Report Type:</td>
        <td><b><?php echo $report_name;?></b></td>
    </tr>
    <tr><td colspan="3" style="height: 5px"></td></tr>
	
    <tr>
    	<td>&nbsp;</td>
        <td>Order Number:</td>
        <td><b><?php echo $ord_number;?></b></td>
    </tr>
    
</table>
<p class="warning" style="margin-top:10px; margin-bottom:2px; text-align:center">
	The name entered here will appear as the &quot;<?php echo $b;?>&quot; on the Report<?php 
		if ($ord_lender_id > -1) echo "s";?>!
</p>
<p class="smallnote" style="text-align:center; margin-top:0px; margin-bottom:2px">
	Do <u>NOT</u> enter the name of an agent, attorney, etc. - Only that of the actual <?php
		echo $b;?>(s).
</p>
<p id="notLender" class="smallnote" style="margin-top:0px; margin-bottom:2px; text-align:center">
	Only the Buyer's name is shown on the report. The email and phone are for management's use.
</p>

<?php
	if ($name_reqd || $email_reqd || $phone_reqd) { ?>	
	<p style="font-size:80%; color:red; margin-top:3px; margin-bottom:0px; text-align:center">
		<b><i>* Indicates a required field.</i></b>
	</p><?php
} ?>

<table style="border-spacing:5px; padding:0px; margin-top:5px; margin-left:auto; margin-right:auto">
    <tr>
    	<td style="color:red; font-weight:bold; width:5px; text-align:right"><?php
    		if ($name_reqd) echo "*"; else echo '&nbsp;'; ?>
    	</td>
        <td><?php echo $b;?>(s):</td>
        <td>
        	<input type="text" name="newName" id="newName" size="32" autocomplete="nope"
        		value="<?php echo $newName;?>" onchange="ChangedBuyerName()" />
        </td>
    </tr>
    <tr id="emailRow">
        <td style="color:red; font-weight:bold; width:5px; text-align:right"><?php
    		if ($email_reqd) echo "*"; else echo '&nbsp;'; ?>
        </td>
        <td>Email:</td>
        <td>
        	<input type="text" name="newEmail" id="newEmail" size="32" 
        		value="<?php echo $newEmail;?>"  
            	onchange="ChangedEmail()"/>
        </td> 
        <td id="buyer_email_col" class="smallnote" style="padding-left:10px">
        	This <u>MUST</u> be the email address of the <?php echo $b;?>(s).
        </td>
   		<td id="agent_email_col" class="smallnote" style="padding-left:10px">
    		<?php echo $b;?>(s) or the attorney/realtor acting as their agent.
    	</td>
    </tr>
    
    <tr id="phoneRow">
        <td style="color:red; font-weight:bold; width:5px; text-align:right"><?php
    		if ($phone_reqd) echo "*"; else echo '&nbsp;'; ?>
    	</td>
        <td>Phone:</td>
        <td>
        <input type="text" name="newPhone" id="newPhone" size="32" 
        	autocomplete="nope" value="<?php echo $newPhone;?>"  
            onchange="ChangedPhone('newPhone')"/>
        </td>                
        <td id="buyer_phone_col"class="smallnote" style="padding-left:10px; display:none">
        	This <u>MUST</u> be the phone number of the <?php echo $b;?>(s).
        </td>
    	<td id="agent_phone_col" class="smallnote" style="padding-left:10px">
    		<?php echo $b;?>(s) or the attorney/realtor acting as their agent.
    	</td>
    	<td id="optional_phone_col" class="smallnote" style="padding-left:10px">
    		Optional <?php echo $b;?> contact phone number.
    	</td>
    </tr>
</table>

<table style="width: 98%; border-style: none; border-spacing: 0px; padding: 0px">   
	<tr>
    	<td colspan="2" class="adiblue" style="padding-top:12px; padding-bottom:10px; text-align:center">
        	<b><i>Note! If the information you provide is incorrect, you must order a new report.</i></b>
        </td>
    </tr>
	<tr>
    	<td style="width: 50%; height: 60px; text-align: center">
    		<input type="button" id="cmdPost" onclick="javascript: Continue()" 
    			value="Update" disabled />
    	</td>
    	<td style="width: 50%; text-align: center">
    		<input type="button" id="cmdCancel" onclick="javascript: CancelIt()" value="Cancel" />
    	</td>
    </tr>
</table>    

<script type="text/javascript">

	HighlightBlankFields();
	
	var agent_allow = "<?php echo $prod_buyer_agent_allow;?>";
	var buyer_reqd = "<?php echo $prod_buyer_info;?>";
	var rpt = "<?php echo $ord_report_type;?>";
	
	if (agent_allow == 'N') {
		document.getElementById('buyer_email_col').style.display = '';
		document.getElementById('agent_email_col').style.display = 'none';
		if (buyer_reqd == 'P') {
			document.getElementById('optional_phone_col').style.display = 'none';
			document.getElementById('buyer_phone_col').style.display = '';
			document.getElementById('agent_phone_col').style.display = 'none';
		} else {
			document.getElementById('optional_phone_col').style.display = '';
			document.getElementById('buyer_phone_col').style.display = 'none';
			document.getElementById('agent_phone_col').style.display = 'none';
		}
		
	} else {
		document.getElementById('buyer_email_col').style.display = 'none';
		document.getElementById('agent_email_col').style.display = '';
		if (buyer_reqd == 'P') {
			document.getElementById('optional_phone_col').style.display = 'none';
			document.getElementById('buyer_phone_col').style.display = 'none';
			document.getElementById('agent_phone_col').style.display = '';
		} else {
			document.getElementById('optional_phone_col').style.display = '';
			document.getElementById('buyer_phone_col').style.display = 'none';
			document.getElementById('agent_phone_col').style.display = 'none';
		}
	}
	
	if (rpt == "Lender") {
		document.getElementById('notLender').style.display = "none";
		document.getElementById('emailRow').style.display = "none";
		document.getElementById('phoneRow').style.display = "none";
	}
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
