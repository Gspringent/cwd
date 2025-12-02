<?php
include_once("adiInclude.php");
SessionSet(false, "adiChargebackInfo.php");

/*
	Per Vivian 6/5/2020:
	  Don't use "never block" logic any longer. The "A" ("always allow") entries have been
	    removed from table domains.
	  Include state when doing blocks/unblocks. Note that there is no state for the Agent
	    unless they are a registered user. If cardholder is not a registered user, we must
	    parse pfp_return to get the state. If no state is available, ALL users, regardless
	    of state, will be blocked/unblocked based upon domain or phone.
	This page allows viewing/editing of a chargeback.
	Note that 2 records are normally required.  One is the "D" record, which contains
	  the chargeback info, and the other is the most recent "A" record, which contains
	  the details on the cardholder and the agent, if any.
	The other alternative, which should rarely occur, is a single "S" (sale) record. It
	  will contain ALL of the info but will only be there if a payment at closing order
	  is paid by credit card versus check. THIS PAGE WON'T DISPLAY THAT DATA PROPERLY
	  AT THIS TIME.
	
	2023-04-14
		Made pop-up users list 1200 wide versus 1100.
	2021-09-15
		Don't destroy $_SESSION['cgbk'] on load so that it can be used by adiChargebackUsers.
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2020-07-13
		Final revisions for new chargeback system. Vivian will review.
	2020-06-22
		Made Order Number at top a link to Order Info page.
	2020-06-05
		Per Vivian, only block/unblock users with matching domain/phone that are in the 
		  same STATE. No longer allow "never block", so that has been removed from the 
		  domains table.
	2020-06-03
		Final revisions.
	2020-05-27
		Added element 'email' to session arrays.
	2020-04-24
		Users are not being unblocked. Fixed.
		Added links to display user info by email and list of users by phone.
	2020-01-08
		Corrected field name error (pdf_cgbk_notes => pfp_cgbk_notes).
	2019-11-19
		Allow selection of user types to unblock when flagging as paid or working with ADI.
	2019-11-18
		Only unblock user accounts if current status is "B".
	2019-11-13
		Final revisions.
	2019-11-04
		Created by Bruce.
		
*/

// Get/Set session vars.
$ut = $_SESSION['sn_user_type'];
$un	= $_SESSION['sn_user_id'];

if ($ut != "System Admin") {
	$txt = "You are not allowed to access this page.<br><br>"
		. '<a href="adiMain.php">Main Menu</a>';
	die($txt);
}

// $msg creates pop-up that shows when page loads.
$msg = '';
$lnk = '';
PagePut("adiChargebackInfo.php");

if (isset($_GET['cgbk'])) $_SESSION['cgbk'] = $_GET['cgbk'];
if (isset($_SESSION['cgbk'])) $pfp_id = $_SESSION['cgbk'];
else $pfp_id = -1;

$action 		= NullPost('action');
$userinfoemail	= NullPost('userinfoemail');
$userinfophone	= NullPost('userinfophone');

$rqstr_radio 	= NullPost('rqstr_radio', "N");
$card_radio 	= NullPost('card_radio', "N");
$agent_radio 	= NullPost('agent_radio', "N");

$pfp_amt		= NullPost('pfp_amt');
$pfp_cgbk_ck_num = NullPost('pfp_cgbk_ck_num');
$pfp_cgbk_notes = trim(NullPost('pfp_cgbk_notes'));

$workingcontact = trim(NullPost('workingcontact'));

if ($action == "useremail") {
	session_write_close();
	header("location: adiUserInfo.php?eml=" . urlencode($userinfoemail));
	exit();
}

if ($action == "userphone") {
	$_SESSION['sn_users_type'] = "All Users";
	$_SESSION['sn_users_area'] = "Anywhere";
	$_SESSION['sn_users_relationship'] = "Any";
	$_SESSION['sn_users_status'] = "Any";
	$_SESSION['sn_users_sort'] = "Email";
	$_SESSION['sn_users_s1'] = "Phone";
	$_SESSION['sn_users_s2'] = $userinfophone;
	session_write_close();
	header("location: adiUserList.php");
	exit();
}

unset($_SESSION['sn_users_type']);
unset($_SESSION['sn_users_area']);
unset($_SESSION['sn_users_relationship']);
unset($_SESSION['sn_users_status']);
unset($_SESSION['sn_users_sort']);
unset($_SESSION['sn_users_s1']);
unset($_SESSION['sn_users_s2']);

if ($action == "gotoorder") {
	$_SESSION['sn_order'] = $_SESSION['sn_cgbk_order'];
	$lnk = "adiOrderInfo.php";
	session_write_close();
	header("location: " . $lnk);
	exit();
}

$lnk = '';
if ($action == "main") $lnk = "adiMain.php";
if ($action == "back") $lnk = PagePop();
if (strlen($lnk) > 0) {
	unset($_SESSION['cgbk']);
	unset($_SESSION['sn_cgbk_rqstr']);
	unset($_SESSION['sn_cgbk_card']);
	unset($_SESSION['sn_cgbk_agent']);
	unset($_SESSION['sn_cgbk_emails']);
	unset($_SESSION['sn_cgbk_order']);
	session_write_close();
	header("location: " . $lnk);	
	exit();
}

if (isset($_SESSION['sn_cgbk_rqstr'])) {
	$load_arrays = false;
	$rqstr = $_SESSION['sn_cgbk_rqstr'];
	$card = $_SESSION['sn_cgbk_card'];
	$agent = $_SESSION['sn_cgbk_agent'];
	$aryEmails = $_SESSION['sn_cgbk_emails'];
	$pfp_ord = $_SESSION['sn_cgbk_order'];
} else {
	$rqstr = array(
		"show"			=> false, 
		"is_user"		=> false,
		"is_blocked"	=> false,
		"name"			=> '',
		"email"			=> '',
		"domain"		=> '',
		"phone"			=> '',
		"state"			=> '',
		"users"			=> array(),
		"related" 		=> 0,
		"blocked" 		=> 0,
		"chargebacks" 	=> 0,
		"unpaid"		=> 0
	);
	
	$card = $rqstr;
	$agent = $rqstr;
	$aryEmails = array();
}

// Note: For all 3, no _msg4 and msg5 uses row id.
$rqstr_header = '';		// user/blocked, same as previous
$rqstr_header2 = '';	// previous chargebacks, related users
$rqstr_msg1 = '';		// currently blocked users
$rqstr_msg2 = '';		// public domain msg
$rqstr_msg3 = '';		// no phone/matching phone

$card_header = '';
$card_header2 = '';
$card_msg1 = '';
$card_msg2 = '';
$card_msg3 = '';

$agent_header = '';
$agent_header2 = '';
$agent_msg1 = '';
$agent_msg2 = '';
$agent_msg3 = '';

$total_related = 0;
$total_blocked = 0;

$paid 			= false;
$working		= false;
$load_arrays	= true;
$focusField		= '';
$possible		= 0;

$conn = ConnectDB();

if ($action == "paid") {
	$paid = true;
	if ($pfp_cgbk_notes > '') $pfp_cgbk_notes .= "\n";
	$pfp_cgbk_notes .= date('M d, Y', time()) . " - Flagged as paid by " 
		. $_SESSION['sn_user_name'] . ', check # '. $pfp_cgbk_ck_num . ".";
}

if ($action == "working") {
	$working = true;
	if ($pfp_cgbk_notes > '') $pfp_cgbk_notes .= "\n";
	$pfp_cgbk_notes .= date('M d, Y', time()) . " - Flagged as Working with us by " 
		. $_SESSION['sn_user_name'] . ".";
}

if ($action == "paid" || $action == "working" || $action == "notes") {
	// This is used to save any changes called by 2 of the links, or to save changes to notes.
	
	$sql = 'UPDATE pfp_data SET';
	if ($working) $sql .= ' pfp_cgbk_work = "Y",';
	if ($paid) {
		$sql .= " pfp_cgbk_paid = '" . date('Y-m-d', time()) . "',"
			. ' pfp_cgbk_ck_num = "' . $pfp_cgbk_ck_num . '",';
	}
	$sql .= ' pfp_cgbk_notes = "' . SavePrep($pfp_cgbk_notes, false) . '"'
		. ' WHERE pfp_id = ' . $pfp_id;
		
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Update failed: \n  Error: " . mysqli_error($conn)
			. "\n  SQL: " . $sql . "\n");
		$msg = "Update failed. Your changes were not saved.";
	} else {
		$msg = "The credit card transaction record was updated.";
	}
	if ($action == "notes") $action = '';
	
	if ($action == "paid") {
		// add the history record
		$histnote = "$" . number_format($pfp_amt, 2) . ' Check # ' . $pfp_cgbk_ck_num;
		$hist = HistoryAdd($pfp_ord, 'Chargeback Repayment', $histnote, '', '', $pfp_amt);
		if ($hist == -1) $msg .= "\\n\\nFAILED TO ADD HISTORY RECORD.\\n";
		else $msg .= "\\nHistory record was added.";
	}	
} // end of action = paid, working or notes

if ($action == "unblock" || $action == "paid" || $action == 'working') {	
	$rqstr_possible  = 0;
	$card_possible   = 0;
	$agent_possible  = 0;
	$users_possible  = 0;
	
	$rqstr_unblocked = 0;
	$card_unblocked  = 0;
	$agent_unblocked = 0;
	$users_unblocked = 0;
	
	// build the email array.
	$emails = array();
	if ($rqstr_radio == "E" || $rqstr_radio == "R") {
		foreach ($rqstr['users'] as $e => $d) {
			if ($d == "B") {
				$emails[$e] = 'rqstr';
				$rqstr_possible++;
			}
		}
	}
	if (($rqstr_radio == "E" || $rqstr_radio == "J") 
	  && strlen($rqstr['email']) > 0 && $rqstr['is_blocked']) {
		$emails[$rqstr['email']] = 'rqstr';
		$rqstr_possible++;
	}
	
	if ($card_radio == "E" || $card_radio == "R") {
		foreach ($card['users'] as $e => $d) {
			if ($d == "B") {
				$emails[$e] = 'card';
				$card_possible++;
			}
		}
	}
	
	if (($card_radio == "E" || $card_radio == "J") 
	  && strlen($card['email']) > 0 && $card['is_user'] && $card['is_blocked']) {
		$emails[$card['email']] = "card";
		$card_possible++;
	}
	
	if ($agent_radio == "E" || $agent_radio == "R") {
		foreach ($agent['users'] as $e => $d) {
			if ($d == "B") {
				$emails[$e] = 'agent';
				$agent_possible++;
			}
		}
	}
	if (($agent_radio == "E" || $agent_radio == "J") 
	  && strlen($agent['email']) > 0 && $agent['is_user'] && $agent['is_blocked']) {
		$emails[$agent['email']] = 'agent';
		$agent_possible++;
	}

	$users_possible = $rqstr_possible + $card_possible + $agent_possible;
	
	if (count($emails) > 0) {
		// Run the unblock queries.
		foreach($emails as $e => $d) {
			$sql = 'UPDATE users SET user_status = "A" WHERE user_status = "B"'
					. ' AND user_email = "' . $e . '"';
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Failed to unblock user:\n  Error: " 
					. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
				mysqli_close($conn);
				die("Failed to unblock user with email " . $e . " Notify Bruce."
					. '<br><br><a href="adiMain.php">Main Menu</a>');
			}
			$a = mysqli_affected_rows($conn);
			if ($a == 1) {
				${$d . "_unblocked"}++;
				$users_unblocked++;
			} elseif ($a > 1) {
				$txt = $a . " users were unblocked for " . $d . " email " . $e;
				trigger_error($txt);
				mysqli_close($conn);
				die ($txt . '<br><span style="color:red"><b>Should have been only one. '
					. "Contact Bruce.</span>");
			}
		} // end of foreach
	} // end of rows in emails array
	
	if ($users_unblocked == 0) {
		if (count($emails) == 0) {
			$msg .= "\\nNo users were unblocked because none were selected.";
		} else {
			$msg .= "\\nNO USERS WERE UNBLOCKED.";
		}
	} elseif ($users_unblocked == 1) {
		$msg .= "\\nOnly a single ";
		if ($card_unblocked > 0) $msg .= "Cardholder";
		elseif ($agent_unblocked > 0) $msg .= "Agent";
		else $msg .= "Requestor";
		$msg .= " user was unblocked.";
	} else {
		if ($rqstr_unblocked > 0) $msg .= "\\n" . $rqstr_unblocked . " Requestor users were unblocked.";
		if ($card_unblocked > 0) $msg .= "\\n" . $card_unblocked . " Cardholder users were unblocked.";
		if ($agent_unblocked > 0) $msg .= "\\n" . $agent_unblocked . " Agent users were unblocked.";
	}
	
	$txt = '';
	if ($users_unblocked == 1) {
		if ($rqstr_unblocked == 1 && array_key_exists($rqstr['email'], $emails)) {
			$txt = " The Requestor was";
		} elseif ($card_unblocked == 1 && array_key_exists($card['email'], $emails)) {
			$txt = " The Cardholder was";
		} elseif ($agent_unblocked == 1 && array_key_exists($agent['email'], $emails)) {
			$txt = " The Agent was";
		} elseif ($rqstr_unblocked == 1) {
			$txt = " One user related to the Requestor was";
		} elseif ($card_unblocked == 1) {
			$txt = " One user related to the Cardholder was";
		} elseif ($agent_unblocked == 1) {
			$txt = " One user related to the Agent was";
		} else {
			$txt = " One user was";
		}
	}
		
	if ($paid || $working) {
		if ($users_possible == 0) $txt = "\n  There were no users that were still blocked.";
		elseif ($users_unblocked == 0) $txt = "\n  No users were unblocked.";
		elseif ($users_unblocked == 1) $txt = "\n " . $txt . " unblocked.";
		else $txt = "\n  " . $users_unblocked . " users were unblocked.";
		if ($working) $txt .= "\n  Contact person is " . $workingcontact . ".";
		
	} elseif ($users_unblocked > 0) {
		$pfp_cgbk_notes = trim($pfp_cgbk_notes);
		if (strlen($pfp_cgbk_notes) > 0) $pfp_cgbk_notes .= "\n";
		$txt = date('M d, Y', time()) . " - " . trim($txt);
		if ($users_unblocked > 1) {
			$txt .= $users_unblocked . " users were ";
		}
		$txt .= " manually unblocked by " . $_SESSION['sn_user_name'] . ".";
	}
	
	if ($txt > '') {
		$pfp_cgbk_notes = $pfp_cgbk_notes . $txt;
		$sql = 'UPDATE pfp_data SET pfp_cgbk_notes = "' . SavePrep($pfp_cgbk_notes, false) . '" '
			. 'WHERE pfp_id = ' . $pfp_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed to update notes after unblock:\n  Err: "
				. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
			mysqli_close($conn);
			die ("Failed to update notes after unblock. Contact Bruce.");
		}
	} else {
		trigger_error("No new text for notes update after unblocking for pfp_id " . $pfp_id);
	}
	if ($working) $focusField = 'pfp_cgbk_notes';	
	$paid = false;
	$working = false;
	$action = '';
} // end of unblock

// get the (possibly revised) data
$sql = 'SELECT * FROM pfp_data WHERE pfp_id = ' . $pfp_id;
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("First query failed: \n  Error: " . mysqli_error($conn)
		. "\n  SQL: " . $sql . "\n");
	mysqli_close($conn);
	die("Failed to retrieve credit card transaction data. Contact Bruce.<br><br>"
	. '<a href="adiMain.php">Main Menu</a>');
}
$row = mysqli_fetch_assoc($qry);
extract($row);
mysqli_free_result($qry);
$pfp_cgbk_notes = ReadPrep($pfp_cgbk_notes);	// data now contains \n versus <br>

// Get other info.
if ($pfp_ord < 1) {
	trigger_error("No ord_id in chargeback record");
	mysqli_close($conn);
	die("No order ID in this chargeback record.  Cannot continue.<br><br>"
	. '<a href="adiMain.php">Main Menu</a>');
} else {
	$sql = "SELECT cam.cam_alias, ca1.ca_alias, ord_number, "
		. "ord_home_house, ord_home_street, ord_home_unit, "
		. "ord_home_city, ord_home_state, ord_home_zip, "
		. "ord_rqstr_name, ord_rqstr_company, ord_rqstr_addr, "
		. "ord_rqstr_csz, ord_rqstr_email, ord_rqstr_phone "
		. "FROM orders "
		. "INNER JOIN cam ON ord_cam = cam_id "
		. "INNER JOIN ca1 ON ord_ca = ca_id "
		. "WHERE ord_id = " . $pfp_ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Unable to retrieve order/cam/ca info:\n  Error: " 
			. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		mysqli_close($conn);
		die("Query for CAM/CA/Order info failed.  Contact Bruce.<br><br>"
		. '<a href="adiMain.php">Main Menu</a>');
	}		 
	if (mysqli_num_rows($qry) == 0) {
		mysqli_close($conn);
		die("No CAM/CA/Order info returned for chargeback ID " . $cgbk_id
		. " Contact Bruce.<br><br>" . '<a href="adiMain.php">Main Menu</a>');	
	}	
	$row = mysqli_fetch_assoc($qry);
	extract($row);
	mysqli_free_result($qry);
	$camname = HTMLPrep($cam_alias);
	$assnname = HTMLPrep($ca_alias);
}

// Format home address for display.
$addr = trim($ord_home_house . " " . $ord_home_street);
if ($ord_home_unit > '') $addr .= " #" . $ord_home_unit;
if ($ord_home_city > '') $csz = $ord_home_city;
else $csz = '';
if ($csz > '') $csz .= ", ";
$csz .= $ord_home_state;
$csz = trim($csz . "  " . $ord_home_zip);

if ($load_arrays) {
/* 
	Domains and phones are used for both unblocking and for displayed counts.
	If domain is public, entire email is loaded.
	Complete emails are tested to see if person is a registered user.
	Phones are truncated to first 10 characters to eliminate extensions.
	Once values are determined, they are stored in a session array to prevent 
	  having to re-create each time. Arrays ARE recreated after any unblock.
	Here is the structure:
	$rqstr = array(
		"show"			=> false, 
		"is_user"		=> false,
		"is_blocked"	=> false,
		"name"			=> '',
		"email"			=> '',
		"domain"		=> '',
		"phone"			=> '',
		"state"			=> '',
		"users"			=> array(),
		"related" 		=> 0,
		"blocked" 		=> 0,
		"chargebacks" 	=> 0,
		"unpaid"		=> 0
	);	
*/
	$rqstr['email'] = $ord_rqstr_email;
	$card['email'] = $pfp_card_email;
	$agent['email'] = $pfp_agent_email;
	
	// is email a registered user?
	$a = array();
	if (strlen($ord_rqstr_email) > 0) 	$a['rqstr'] = $ord_rqstr_email;
	if (strlen($pfp_card_email) > 0)	$a['card'] = $pfp_card_email;
	if (strlen($pfp_agent_email) > 0)	$a['agent'] = $pfp_agent_email;
	
	foreach ($a as $t => $e) {
		// see if user is there and, if so, get status.
		$sql = 'SELECT user_status, user_state FROM users WHERE user_email = "' . $e . '"';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Query for " . $t . " user info failed:\n  Err: "
				. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
			mysqli_close($conn);
			die("Query for user info failed. Contact Bruce."
				. '<br><br><a href="adiMain.php">Main Menu</a>');
		}
		if (mysqli_num_rows($qry) == 0) {
			${$t}['is_user'] = false;
			${$t}['state'] = '';
			${$t}['is_blocked'] = false;
			$sql = 'SELECT COUNT(pfp_id) FROM pfp_data '
				.	'WHERE pfp_cgbk_date IS NOT NULL'
				.	' AND pfp_cgbk_paid IS NULL'
				.	' AND (pfp_card_email = "' . $e . '"'
				.	' OR pfp_agent_email = "' . $e . '")';
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Query for " . $t . " blocked non-user failed:\n  Err: "
					. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
				mysqli_close($conn);
				die("Query for blocked non-user failed. Contact Bruce."
					. '<br><br><a href="adiMain.php">Main Menu</a>');
			}
			$row = mysqli_fetch_row($qry);
			if ($row[0] > 0) {
				${$t}['is_blocked'] = true;
			}
			
		} else {
			${$t}['is_user'] = true;
			$row = mysqli_fetch_row($qry);
			if ($row[0]	== 'B') ${$t}['is_blocked'] = true;
			else ${$t}['is_blocked'] = false;
			${$t}['state'] = $row[1];
		}
		mysqli_free_result($qry);
		
		// check for public domain.
		$domain = substr(strrchr($e, "@"), 1);
		$sql = 'SELECT domain_type FROM domains WHERE domain = "' . $domain . '"';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed when querying for " . $t . " public domain:\n  Err: " 
				. $mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
			mysqli_close($conn);
			die($t . " public domain query failed. Contact Bruce."
				. '<br><br><a href="adiMain.php">Main Menu</a>');

		}
		if (mysqli_num_rows($qry) == 0) {
			// the domain is not public or temp. Unblock that domain.
			$domain = "@" . $domain;
		} else {
			// unblock only the specific email
			$domain = $e;
		}
		mysqli_free_result($qry);
		${$t}['domain'] = $domain;
	} // end of email foreach	

	// Phone numbers. (Only 1st 10 characters are used.)
	if (strlen($ord_rqstr_phone) > 0) $rqstr['phone'] = substr($ord_rqstr_phone, 0, 14);
	if (strlen($pfp_card_phone) > 0)  $card['phone']  = substr($pfp_card_phone, 0, 14);
	if (strlen($pfp_agent_phone) > 0) $agent['phone'] = substr($pfp_agent_phone, 0, 14);
/*
	Note: State in pfp_return is spelled out.  Example data:
		Ronald Morton<br>3001 Hackberry Road<br>Irving Texas 75063<br>United States
*/
	if (strlen($card['state']) == 0 && strlen($pfp_return) > 0) {	
		// the cardholder was not a user. Get phone from pfp_data.
		$lines = explode("<br>", $pfp_return);
		$cs = explode(" ", $lines[2]);
		// remember: state may have one, two, or three words.
		//	test in reverse unitl match is found.
		$newstate = '';
		for ($x=1; $x<4; $x++) {
			if ($x == 1 && count($cs) > 2) $tst = $cs[count($cs)-2];
			if ($x == 2 && count($cs) > 3) $tst = $cs[count($cs)-3] . " " . $cs[count($cs)-2];
 			if ($x == 3 && count($cs) > 4) $tst = 
 				$cs[count($cs)-4] . " " . $cs[count($cs)-3] . " " . $cs[count($cs)-2];

			$sql = 'SELECT StateAbbr FROM lu_states WHERE StateName = "' . $tst . '"';
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Query for state abbreviation failed:\n  Err: "
					. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
				mysqli_close($conn);
				die("Query for state abbreviation failed. Contact Bruce."
					. '<br><br><a href="adiMain.php">Main Menu</a>');

			}
			if (mysqli_num_rows($qry) > 0) {
				$row = mysqli_fetch_row($qry);
				$card['state'] = $row[0];
				mysqli_free_result($qry);
				break;
			}
			mysqli_free_result($qry);
		} // end of for
	} // end of no $card['state']
	
	// attempt to find missing agent state
	if (strlen($pfp_agent_email) > 0 && strlen($agent['state']) == 0) {
		if ($agent['domain'] == $rqstr['domain'] || $agent['phone'] == $rqstr['phone']) {
			$agent['state'] = $rqstr['state'];
		} elseif ($agent['domain'] == $card['domain'] || $agent['phone'] == $card['phone']) {
			$agent['state'] = $card['state'];
		}
	} // end of missing agent state
	
	// get related users	
	$a = array();
	if (strlen($ord_rqstr_email) > 0)
		$a['rqstr'] = array($ord_rqstr_email, $rqstr['domain'], $rqstr['phone'], $rqstr['state']);
	if (strlen($pfp_card_email) > 0) 
		$a['card'] = array($pfp_card_email, $card['domain'], $card['phone'], $card['state']);
	if (strlen($pfp_agent_email) > 0)
		$a['agent'] = array($pfp_agent_email, $agent['domain'], $agent['phone'], $agent['state']);
	
	foreach ($a as $t => $d) {
		$sql = 'SELECT user_email, user_status FROM users '
			.	'WHERE NOT user_email = "' . $d[0] . '"'
			.	' AND NOT user_status = "D"'
			.	' AND ( user_email LIKE "%' . $d[1] . '"';
		if (strlen($d[2]) > 0) {
			$sql .= ' OR user_phone_pri LIKE "' . $d[2] . '%" OR user_phone_alt LIKE "' . $d[2] . '%"';
		}
		$sql .= ' )';
		if (strlen($d[3]) > 0) $sql .= ' AND user_state = "' . $d[3] . '"';
 
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed when retrieving " . $t . "-related users:\n"
				. "  Err: " . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
			mysqli_close($conn);
			die("Failed when retrieving " . $t . "-related users. Contact Bruce."
				. '<br><br><a href="adiMain.php">Main Menu</a>');
			
		}
		while ($row = mysqli_fetch_row($qry)) {
			${$t}['users'][$row[0]] = $row[1];
		}
		mysqli_free_result($qry);
	} // end of foreach email

	// Remove duplicate emails and get counts.
	$rqstr['related'] = count($rqstr['users']);
	
	foreach($agent['users'] as $e => $d) {
		if (array_key_exists($e, $card['users']))  unset($agent['users'][$e]);
		if (array_key_exists($e, $rqstr['users'])) unset($agent['users'][$e]);
	}	
	$agent['related'] = count($agent['users']);
	
	foreach($card['users'] as $e => $d) {
		if (array_key_exists($e, $rqstr['users'])) unset($card['users'][$e]);
	}	
	$card['related'] = count($card['users']);
	
	$aryEmails = array_merge($rqstr['users'], $card['users'], $agent['users']);
	if (strlen($rqstr['domain']) > 0) {
		if ($rqstr['is_blocked']) $aryEmails[$ord_rqstr_email] = "B";
		else $aryEmails[$ord_rqstr_email] = "A";
	}
	if (strlen($card['domain']) > 0) {
		if ($card['is_blocked']) $aryEmails[$pfp_card_email] = "B";
		else $aryEmails[$pfp_card_email] = "A";
	}
	if (strlen($agent['domain']) > 0) {
		if ($agent['is_blocked']) $aryEmails[$pfp_agent_email] = "B";
		else $aryEmails[$pfp_agent_email] = "A";
	}
	
	// Blocked counts are done just before messages are created.
	
	// Other Chargebacks
	$a = array();
	if (strlen($rqstr['domain']) > 0) {
		$a['rqstr'] = array($ord_rqstr_email, $rqstr['phone']);
	}
	if (strlen($card['domain']) > 0 && strlen($pfp_card_email) > 0)	{
		$a['card'] = array($pfp_card_email, $card['phone']);
	}
	if (strlen($agent['domain']) > 0 && strlen($pfp_agent_email) > 0) {
		$a['agent'] = array($pfp_card_email, $agent['phone']);
	}
	foreach ($a as $t => $e) {
		$sql = 'SELECT pfp_id, pfp_cgbk_paid '
			.	'FROM pfp_data INNER JOIN orders ON pfp_ord = ord_id '
			.	'WHERE NOT pfp_id = ' . $pfp_id
			.	' AND pfp_cgbk_date IS NOT NULL'
			.	' AND ( ord_rqstr_email = "' . $e[0] . '"'
			.	' OR ord_payor_email = "' . $e[0] . '"'
			.	' OR pfp_card_email = "' . $e[0] . '"'
			.	' OR pfp_agent_email = "' . $e[0] . '"';
		if (strlen($e[1]) > 0) {
			$sql .= ' OR ord_rqstr_phone LIKE "' . $e[1] . '%"'
				. ' OR pfp_card_phone LIKE "' . $e[1] . '%"'
				. ' OR pfp_agent_phone LIKE "' . $e[1] . '%"';
		}
		$sql .= ' )';
			
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed when retrieving previous chargebacks for " . $t . ":\n"
				. "  Err: " . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
			mysqli_close($conn);
			die("Failed when retrieving previous chargebacks for " . $t . ". Contact Bruce."
				. '<br><br><a href="adiMain.php">Main Menu</a>');

		}
		${$t}['chargebacks'] = mysqli_num_rows($qry);
		$unpaid = 0;
		while($row = mysqli_fetch_row($qry)) {
			if (strlen($row[1]) == 0) $unpaid++;
		}
		mysqli_free_result($qry);
		${$t}['unpaid'] = $unpaid;
	} // end of previous chargebacks foreach
	
	// Names
	$rqstr['name'] = trim($ord_rqstr_name);
	if (strlen($pfp_return) > 0) {
		$a = explode("<br>", $pfp_return);
		$card['name'] = trim($a[0]);
	}
	if (strlen($pfp_agent_name) > 0) {
		$agent['name'] = $pfp_agent_name;
	}
} // end of load arrays

// get blocked counts	
$total_related = count($aryEmails);
$rqstr['blocked'] = 0;
$card['blocked'] = 0;
$agent['blocked'] = 0;
$total_blocked = 0;

// NOTE: aryEmails contains the rqstr, card, agent emails, if there.
$sql = 'SELECT user_email, user_status FROM users WHERE';

foreach($aryEmails as $e => $a) {
	$sql .= ' user_email = "' . $e . '" OR'; 
} // end of build email list
$sql = trim($sql, ' OR');

$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("Failed when getting user status from list after unblocking:\n"
		. '  Err: ' . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
	mysqli_close($conn);
	die("Failed when getting user status from list after unblocking. Contact Bruce."
		. '<br><br><a href="adiMain.php">Main Menu</a>');
}

while($row = mysqli_fetch_row($qry)) {
	$aryEmails[$row[0]] = $row[1];
	if ($row[1] == 'B') $total_blocked++;
	
	if ($row[0] == $ord_rqstr_email) $rqstr['is_blocked'] = $row[1] == 'B';
	if (array_key_exists($row[0], $rqstr['users'])) {
		$rqstr['users'][$row[0]] = $row[1];
		if ($row[1] == 'B') $rqstr['blocked']++;
	}
	if ($row[0] == $pfp_card_email) $card['is_blocked'] = $row[1] == 'B';
	if (array_key_exists($row[0], $card['users'])) {
		$card['users'][$row[0]] = $row[1];
		if ($row[1] == 'B') $card['blocked']++;
	}
	if ($row[0] == $pfp_agent_email) $agent['is_blocked'] = $row[1] == 'B';
	if (array_key_exists($row[0], $agent['users'])) {
		$agent['users'][$row[0]] = $row[1];
		if ($row[1] == 'B') $agent['blocked']++;
	}
} // end of while
mysqli_free_result($qry);

// Remove comments to display contents of arrays at top of page.
/*
echo 'Rqstr:<br>';
foreach ($rqstr as $n => $val) {
	if (is_array($val)) {
		echo '&ensp;' . $n . ':<br>';
		foreach($val as $e => $t) {
			echo '&emsp;' . $e . '&ensp;' . $t . '<br>';
		}
	} else {
		echo '&ensp;' . $n . ": " . $val . '<br>';
	}
}

echo '<br>Card:<br>';
foreach ($card as $n => $val) {
	if (is_array($val)) {
		echo '&ensp;' . $n . ':<br>';
		foreach($val as $e => $t) {
			echo '&emsp;' . $e . '&ensp;' . $t . '<br>';
		}
	} else {
		echo '&ensp;' . $n . ": " . $val . '<br>';
	}
}
echo '<br>Agent:<br>';
foreach ($agent as $n => $val) {
	if (is_array($val)) {
		echo '&ensp;' . $n . ':<br>';
		foreach($val as $e => $t) {
			echo '&emsp;' . $e . '&ensp;' . $t . '<br>';
		}
	} else {
		echo '&ensp;' . $n . ": " . $val . '<br>';
	}
}
*/

// Load messages.
/*
header 	// user/blocked
msg1 	// matching/blocked count
msg2	// public domain msg
msg3	// no phone/matching phone
there is no msg4
line5	// set by JS using innerHTML
*/

// Requestor Messages
$rqstr['show'] = true;
if (!$rqstr['is_user']) {
	$rqstr_header = "<b>The Requestor is <u>not</u> a registered user!</b>";
} elseif ($rqstr['is_blocked']) {
	$rqstr_header = "The Requestor is currently blocked.";
} else {
	$rqstr_header = "The Requestor is not currently blocked.";
}
if ($rqstr['chargebacks'] > 0) {
	$c = $rqstr['chargebacks'];
	$u = $rqstr['unpaid'];
	$txt =  '<span style="color:red">This user has ' . $c
					. ' other chargeback';
	if ($c > 1) $txt .= 's';
	if ($u == 0) {
		if ($c == 1) $txt .= '. It has been repaid.';
		else $txt .= '. All have been repaid.';
	} elseif ($u == 1) {
		if ($c == 1) $txt .= '. It has not been repaid.';
		else $txt .= '. One has not been repaid.';
	} else {
		$txt .= '. ' . $u . ' have not been repaid.';
	}
	$txt .= '</span><br>';
	$rqstr_header2 = $txt;
}

$r = $rqstr['related'];
if ($rqstr['is_user']) $r++;
$b = $rqstr['blocked'];
if ($rqstr['is_blocked']) $b++;
if ($r == 0) {
	$rqstr_header2 .= "There are no Requestor users.";
} elseif ($r == 1 && $rqstr['is_user']) {
	$rqstr_header2 .= "There are no other users related to the Requestor.";
} else {
	if ($r == 1) {
		$rqstr_header2 .= "There is one Requestor user. ";
	} else {
		$rqstr_header2 .= "There are " . $r . " Requestor users. ";
	}
	$rqstr_header2 .= '&emsp;<a href="javascript: ViewList(' . "'rqstr','Related'" 
		. ')">View List</a>';
}		

if ($r > 0) {
	if ($b == 0) {
		$rqstr_msg1 = "None of these are currently blocked.";
	} else {
		if ($b == 1) $rqstr_msg1 = "One Requestor user is currently blocked.";
		else $rqstr_msg1 = $b . " of these are currently blocked.";
		if ($b > 0) $rqstr_msg1 .= '&emsp;<a href="javascript: ViewList(' . "'rqstr','Blocked'" 
		. ')">View List</a>';	
	}
}

if (strlen($ord_rqstr_email) == 0) {
	$rqstr_msg2 = "(No email available.)";
} elseif ($rqstr['domain'] == $ord_rqstr_email) {
	$rqstr_msg2 = "(Public domain.)";
}
if (strlen($ord_rqstr_phone) == 0) $rqstr_msg3 = "(Not provided.)";

// Cardholder
if (strlen($pfp_card_email) == 0 && strlen($pfp_card_phone) == 0) {
	$card_header = "(No Cardholder info.)";
	$card['show'] = false;
} elseif ($pfp_card_email == $ord_rqstr_email) {
	if ($card['phone'] == $rqstr['phone'] && $card['name'] == $rqstr['name']) {
		$card_header = "(Same as Requestor.)";
		$card['show'] = false;
	} elseif ($card['phone'] == $rqstr['phone']) {
		$card_header = "(Different name from Requestor.)";
		$card['show'] = true;
	} else {
		$card_header = "(Different phone from Requestor.)";
		$card['show'] = true;
	}	
} else {
	$card['show'] = true;
	if ($card['is_user']) {
		if ($card['is_blocked']) $card_header .= "The Cardholder is currently blocked.";
		else $card_header .= "The Cardholder is <u>not</u> currently blocked.";
	} else {
		$card_header = "The Cardholder is not a registered user.";
		if ($card['is_blocked']) $card_header .= "<br>They are currently blocked.";
		else $card_header .= "<br>They are <u>not</u> currently blocked.";
	}
	if (strlen($pfp_card_email) > 0 && $pfp_card_email != $ord_rqstr_email 
	  && $card['chargebacks'] > 0) {
		$c = $card['chargebacks'];
		$u = $card['unpaid'];
		$txt =  '<span style="color:red">This user has ' . $c
						. ' other chargeback';
		if ($c > 1) $txt .= 's';
		if ($u == 0) {
			if ($c == 1) $txt .= '. It has been repaid.';
			else $txt .= '. All have been repaid.';
		} elseif ($u == 1) {
			if ($c == 1) $txt .= '. It has not been repaid';
			else $txt .= '. One has not been repaid';
		} else {
			$txt .= '. ' . $u . ' have not been repaid';
		}
		if ($u > 0) {
			if (!$card['is_user']) {
				$txt .= ', so they cannot be unblocked.';
			} else {
				$txt .= '.';
			}
		}

		$txt .= '</span><br>';
		$card_header2 = $txt;
	}
	
	$r = $card['related'];
	if ($card['is_user']) $r++;
	$b = $card['blocked'];
	if ($card['is_blocked']) $b++;
	if ($r == 0) {
		$card_header2 .= "There are no additional Cardholder users.";
	} elseif ($r == 1 && $card['is_user']) {
		$card_header2 .= "There are no other users related to the Cardholder.";
	} else {
		if ($r == 1) {
			$card_header2 .= "There is one Cardholder user. ";
		} else {
			$card_header2 .= "There are " . $r . " Cardholder users. ";
		}
		$card_header2 .= '&emsp;<a href="javascript: ViewList(' . "'card','Related'" 
			. ')">View List</a>';
	}		
	
	if ($r > 0) {
		if ($b == 0) {
			$card_msg1 = "None of these are currently blocked.";
		} else {
			if ($b == 1) $card_msg1 = "One Cardholder user is currently blocked.";
			else $card_msg1 = $b . " of these are currently blocked.";
			if ($b > 0) $card_msg1 .= '&emsp;<a href="javascript: ViewList(' . "'card','Blocked'" 
			. ')">View List</a>';	
		}
	}
	
	if (strlen($pfp_card_email) == 0) $card_msg2 = "(No email provided.)";
	elseif ($pfp_card_email == $card['domain']) $card_msg2 = "(Public domain.)";
	
	if ($pfp_card_phone == '') $card_msg3 = "(No phone provided.)";
}

// Agent
if (strlen($pfp_agent_email) == 0 && strlen($agent['phone']) == 0 && strlen($agent['name']) == 0) {
	$agent_header = "(No Agent.)";
	$agent['show'] = false;
} elseif ($pfp_agent_email == $ord_rqstr_email) {
	if ($agent['phone'] == $rqstr['phone'] && $agent['name'] == $rqstr['name']) {
		$agent_header = "(Same as Requestor.)";
		$agent_show = false;
	} elseif ($agent['phone'] == $rqstr['phone']) {
		$agent_header = "(Same as Requestor, but different name.)";
		$agent_show = true;
	} else {
		$agent_header = "(Same as Requestor, but different phone.)";
		$agent_show = true;
	}
} elseif ($pfp_agent_email == $pfp_card_email) {
	if ($agent['phone'] == $card['phone'] && $agent['name'] == $card['name']) {
		$agent_header = "(Same as Cardholder.)";
		$agent_show = false;
	} elseif ($agent['phone'] == $card['phone']) {
		$agent_header = "(Same as Cardholder, but different name.)";
		$agent_show = true;
	} else {
		$agent_header = "(Same as Cardholder, but different phone.)";
		$agent_show = true;
	}
} else {
	$agent['show'] = true;
	if ($agent['is_user']) {
		if ($agent['is_blocked']) $agent_header .= "The Agent is currently blocked.";
		else $agent_header .= "The Agent is <u>not</u> currently blocked.";
	} else {
		$agent_header = "The Agent is not a registered user.";
		if ($agent['is_blocked']) $agent_header .= "<br>They are currently blocked.";
		else $agent_header .= "They are <u>not</u> currently blocked.";
	}
	
	if (strlen($pfp_agent_email) > 0 && $pfp_agent_email != $ord_rqstr_email 
		&& $pfp_agent_email != $pfp_card_email && $agent['chargebacks'] > 0) {
		$c = $agent['chargebacks'];
		$u = $agent['unpaid'];
		$txt =  '<span style="color:red">This user has ' . $c
						. ' other chargeback';
		if ($c > 1) $txt .= 's';
		if ($u == 0) {
			if ($c == 1) $txt .= '. It has been repaid.';
			else $txt .= '. All have been repaid.';
		} elseif ($u == 1) {
			if ($c == 1) $txt .= '. It has not been repaid.';
			else $txt .= '. One has not been repaid.';
		} else {
			$txt .= '. ' . $u . ' have not been repaid.';
		}
		$txt .= '</span><br>';
		$agent_header2 = $txt;
	}
	
	$r = $agent['related'];
	if ($agent['is_user']) $r++;
	$b = $agent['blocked'];
	if ($agent['is_blocked']) $b++;
	if ($r == 0) {
		$agent_header2 .= "There are no additional Agent users.";
	} elseif ($r == 1 && $agent['is_user']) {
		$agent_header2 .= "There are no other users related to the Agent.";
	} else {
		if ($r == 1) {
			$agent_header2 .= "There is one Agent user. ";
		} else {
			$agent_header2 .= "There are " . $r . " Agent users. ";
		}
		$agent_header2 .= '&emsp;<a href="javascript: ViewList(' . "'agent','Related'" 
			. ')">View List</a>';
	}		
	
	if ($r > 0) {
		if ($b == 0) {
			$agent_msg1 = "None of these are currently blocked.";
		} else {
			if ($b == 1) $agent_msg1 = "One Agent user is currently blocked.";
			else $agent_msg1 = $b . " of these are currently blocked.";
			if ($b > 0) $agent_msg1 .= '&emsp;<a href="javascript: ViewList(' . "'agent','Blocked'" 
			. ')">View List</a>';	
		}
	}
	
	if (strlen($pfp_agent_email) == 0) $agent_msg2 = "(Not provided.)";
	elseif ($pfp_agent_email == $agent['domain']) $agent_msg2 = "(Public domain.)";
	
	if (strlen($pfp_agent_phone) == 0) $agent_msg3 = "(Not provided.)";
}

if (!$card['show'])  $card_radio = 'N';
if (!$agent['show']) $agent_radio = 'N';

// re-read pfp_data
$sql = 'SELECT * FROM pfp_data WHERE pfp_id = ' . $pfp_id;
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("Failed on re-read of data:\n  Err: " . mysqli_error($conn)
		. "\n  SQL: " . $sql . "\n");
	mysqli_close($conn);
	die("Failed on re-read of data. Contact Bruce."
		. '<br><br><a href="adiMain.php">Main Menu</a>');
}
$row = mysqli_fetch_assoc($qry);
extract($row);
mysqli_free_result($qry);

// Set number of rows for text box.
$rows = explode('<br>', $pfp_cgbk_notes);
$boxrows = count($rows) + 2;
if ($boxrows < 4) $boxrows = 4;
$pfp_cgbk_notes = ReadPrep($pfp_cgbk_notes);

mysqli_close($conn);

$_SESSION['sn_cgbk_rqstr'] = $rqstr;
$_SESSION['sn_cgbk_card'] = $card;
$_SESSION['sn_cgbk_agent'] = $agent;
$_SESSION['sn_cgbk_emails'] = $aryEmails;
$_SESSION['sn_cgbk_order'] = $pfp_ord;
  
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

<title>Chargeback Details</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var msg = "<?php echo $msg;?>";
if (msg > '') alert(msg);

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function AskCancel()
{
	var msg = "Are you sure you want to abandon your changes?  "
			+ "Click 'OK' to quit now or 'Cancel' to stay on this page.";
	if (confirm(msg)) {
		SubmitIt('back');
	}
}

function Changed()
{
	document.getElementById('buttonRow').style.display = '';
	document.getElementById('savebtn').focus();
}

function FlagAsPaid()
{
	var tot = <?php echo $total_blocked;?>;
	
	if (tot > 0
	 && RadioGet(document.adiChargebackInfo['rqstr_radio']) == "N"
	 && RadioGet(document.adiChargebackInfo['card_radio']) == "N"
	 && RadioGet(document.adiChargebackInfo['agent_radio']) == "N") {
		if (confirm("You have not checked any users to be unblocked.\n"
			+ "To continue without unblocking any users, click OK.\n"
			+ "To go back and pick users or groups, click Cancel.")) {
		// let it go through
		} else {
			return;
		}
	}
	
	var cknum = document.getElementById('pfp_cgbk_ck_num').value;
	if (!(cknum > '')) {
		var txt = "Please enter the check number received by the client.\n"
			+ 'If not known, enter "(unknown)".';
		alert(txt);
		return;
	}
	 
	var txt = "If you click OK, this chargeback will be flagged as Paid on "
			+	"today's date";
	if (tot == 0) txt = txt + ".";
	else txt = txt + " and credit cards will be allowed for any users you have selected.";
	txt = txt +	"\n\nClick Cancel to abort.";
	if (confirm(txt)) {
		SubmitIt('paid');
	}
}

function FlagAsWorking()
{
	var tot = <?php echo $total_blocked;?>;
	if (tot > 0
	 && RadioGet(document.adiChargebackInfo['rqstr_radio']) == "N"
	 && RadioGet(document.adiChargebackInfo['card_radio']) == "N"
	 && RadioGet(document.adiChargebackInfo['agent_radio']) == "N") {
		if (confirm("You have not checked any users to be unblocked.\n"
			+ "To continue without unblocking any users, click OK.\n"
			+ "To go back and pick users or groups, click Cancel.")) {
		// let it go through
		} else {
			return;
		}
	}
	
	var txt = "If you click OK, this chargeback will be updated to 'Working with us'.";
	if (tot == 0) txt = txt + ".";
	else tot = tot + " and credit cards will be allowed for any users you have checked.";
	
	txt = txt + "\n\nClick Cancel to abort.";
	
	if (!(confirm(txt))) return;
	
	var inp = '';
	for (x=1; x<3; x++) {
		inp = prompt("Enter your contact's information:");
		if (inp == null || !(inp > '')) {
			inp = '';
			if (!(confirm("The contact information is required.\n\n"
					+ "Click OK to try again or Cancel to abort flagging "
					+ "the order as Working with us."))) {
				return;	
			}
		} else {
			break;
		}
	}
	if (inp == '') {
		alert("Try flagging the chargeback later when you have the contact info.");
		return;	
	}
	document.getElementById('workingcontact').value = inp;
	SubmitIt('working');
}

function RadioChange(which)
{
	if (which == undefined) {
		alert("Not working properly. Contact Bruce.");
		return;
	}
	
	if (which == 'all') 	var ary = ['rqstr', 'card', 'agent'];
	if (which == 'rqstr')	var ary = ['rqstr'];
	if (which == 'card')	var ary = ['card'];
	if (which == 'agent')	var ary = ['agent'];
	
	// this sets the messages for individual types
	ary.forEach(SetMsg);
	
	// Get the totals for related, currently blocked, and to unblock
	var related = 0;
	var blocked = 0;
	var unblock = 0;

	var er = "<?php echo $ord_rqstr_email;?>";
	var ec = "<?php echo $pfp_card_email;?>";
	var ea = "<?php echo $pfp_agent_email;?>";
	
	var s = RadioGet(document.adiChargebackInfo['rqstr_radio']);
	var a = <?php if ($rqstr['is_user']) echo "1"; else echo "0";?>;
	var u = <?php if ($rqstr['is_blocked']) echo "1"; else echo "0";?>;
	var b = <?php echo $rqstr['blocked'];?>;
	var r = <?php echo $rqstr['related'];?>;
	
	related = related + a + r;
	blocked = blocked + u + b;
	if (s == 'E') unblock = unblock + u + b;
	else if (s == 'J') unblock = unblock + u;
	else if (s == 'R') unblock = unblock + b;
	
	var s = RadioGet(document.adiChargebackInfo['card_radio']);
	if (ec == "" || ec == er) {
		var a = 0;
		var u = 0; 
	} else {
		var a = <?php if ($card['is_user']) echo "1"; else echo "0";?>;
		var u = <?php if ($card['is_blocked']) echo "1"; else echo "0";?>;
	}
	var r = <?php echo $card['related'];?>;
	var b = <?php echo $card['blocked'];?>;
	
	related = related + a + r;
	blocked = blocked + u + b;
	if (s == 'E') unblock = unblock + u + b;
	else if (s == 'J') unblock = unblock + u;
	else if (s == 'R') unblock = unblock + b;
	
	var s = RadioGet(document.adiChargebackInfo['agent_radio']);
	if (ea == "" || ea == er || ea == ec) {
		var a = 0;
		var u = 0; 
	} else {
		var a = <?php if ($agent['is_user']) echo "1"; else echo "0";?>;
		var u = <?php if ($agent['is_blocked']) echo "1"; else echo "0";?>;
	}
	var r = <?php echo $agent['related'];?>;
	var b = <?php echo $agent['blocked'];?>;
	
	related = related + a + r;
	blocked = blocked + u + b;
	if (s == 'E') unblock = unblock + u + b;
	else if (s == 'J') unblock = unblock + u;
	else if (s == 'R') unblock = unblock + b;
	
// build "all" messages	
	document.getElementById('blocked_msg').innerHTML = "";
	document.getElementById('unblock_msg').innerHTML = "";
	document.getElementById('allRelatedCol').style.display = "none";
	var txt = '';
	
	if (related == 0) {
		txt = "There are no registered users related to this chargeback.";
	} else {
		document.getElementById('allRelatedCol').style.display = "";
		if (related == 1) {
			txt = "Only 1 user is related to this chargeback.&ensp;";
			if (blocked > 0) txt = txt + " That user is currently blocked.";
			else txt = txt + " That user is not blocked.";
		} else {
			txt = related + " total users are related to this chargeback.&ensp;";
			if (blocked == 0) txt = txt + " None are currently blocked.";
			else if (blocked == 1) txt = txt + " Only 1 is currently blocked.";
			else txt = txt + blocked + " are currently blocked.";
		}
		document.getElementById('blocked_msg').innerHTML = txt;

		var txt = '';
		if (blocked == 0) {
			// line is not shown
		} else if (unblock == 0) {
			txt = "No users are selected to be unblocked.";
		} else {
			if (unblock == 1) {
				txt = "Only one total user is selected to be unblocked.";
			} else {
				txt = "A total of " + unblock + " users are selected to be unblocked.";
			}
			txt = txt + '&emsp;<a href="javascript: ViewList(' + "'all', 'Unblock')" 
				+ '">View List</a>';
		}

		document.getElementById('unblock_msg').innerHTML = txt;
		if (txt > '') {
			if (unblock > 0) document.getElementById('unblockCol').style.display = '';
			else document.getElementById('unblockCol').style.display = 'none';
			document.getElementById('allUnblockRow').style.display = '';
		} else {
			document.getElementById('unblockCol').style.display = 'none';
			document.getElementById('allUnblockRow').style.display = 'none';
		}
	} // end of related > 0	
}

function SetMsg(item, index)
{
	var val = RadioGet(document.adiChargebackInfo[item + "_radio"]);
	var txt = '';
 
	if (val == 'N') {
		if (item == 'rqstr') txt = "No Requestor users will be unblocked.";
		if (item == 'card') txt =  "No Cardholder users will be unblocked.";
		if (item == 'agent') txt = "No Agent users will be unblocked.";
	} else if (val == 'J') {
		if (item == 'rqstr') txt = "Only the Requestor will be unblocked.";
		if (item == 'card') txt = "Only the Cardholder will be unblocked.";
		if (item == 'agent') txt = "Only the Agent will be unblocked.";
	} else {
		var cnt = 0;
		if (item == 'rqstr') {
			cnt = <?php echo $rqstr['blocked'];?>;
			blk = "<?php if ($rqstr['is_blocked']) echo 'Y'; else echo 'N';?>";
		}
		if (item == 'card')	{
			cnt = <?php echo $card['blocked'];?>;
			blk = "<?php if ($card['is_blocked']) echo 'Y'; else echo 'N';?>";
		}
		if (item == 'agent') {
			cnt = <?php echo $agent['blocked'];?>;
			blk = "<?php if ($agent['is_blocked']) echo 'Y'; else echo 'N';?>";
		}
		if (val == 'E' && blk == 'Y') cnt++;
		if (cnt == 0) {
			txt = "Your selection will not unblock any users.";
		} else {
			if (cnt == 1) txt = "Your selection will unblock one user.";
			else txt = "Your selection will unblock " + cnt + " users.";
			txt = txt + '&ensp;<a href="javascript: ViewList(' + "'" + item + "','Unblock')"
				+ '">View List</a>';
		}
	}
	document.getElementById(item + "_msg5").innerHTML = txt;
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiChargebackInfo);
	document.adiChargebackInfo.submit();
}

function UnblockOnly()
{
	if (RadioGet(document.adiChargebackInfo['rqstr_radio']) == "N"
	 && RadioGet(document.adiChargebackInfo['card_radio']) == "N"
	 && RadioGet(document.adiChargebackInfo['agent_radio']) == "N") {
		alert("You must check at least one user or group to unblock.");
		return;
	}
	
	var txt = "If you click OK, the users you have selected will again be allowed to use "
			+	"credit cards for payment, but no change will be made to the status of "
			+	"the chargeback.\n\n"
			+	"Click Cancel to abort.";
			
	if (confirm(txt)) SubmitIt('unblock');
}

function UserInfoEmail(eml)
{
	if (eml == undefined) {
		alert("No email provided. Cannot search for user.");
		return;
	}
	document.getElementById('userinfoemail').value = eml;
	SubmitIt("useremail");
}

function UserInfoPhone(phn)
{
	if (phn == undefined) {
		alert("No phone number provided. Cannot search for users.");
		return;
	}
	document.getElementById('userinfophone').value = phn;
	SubmitIt("userphone");
}

function ViewList(type, list)
{
	if (type == undefined) {
		alert("Function ViewList: Type is missing.");
		return;
	}
	if (list == undefined) list = "Related";
	
	var rs = RadioGet(document.adiChargebackInfo['rqstr_radio']);
	var cs = RadioGet(document.adiChargebackInfo['card_radio']);
	var as = RadioGet(document.adiChargebackInfo['agent_radio']);
	
	var url = "adiChargebackUsers.php?type=" + type + "&list=" + list 
			+ "&rs=" + rs + "&cs=" + cs + "&as=" + as;
	var opts = "status=0, toolbar=0, location=0, menubar=0, directories=0, resizable=1, scrollbars=1, height=525, width=1200";
	mywindow = window.open(url, "mywindow", opts);
	mywindow.moveTo(150, 100); 
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">
<style>
th {
	font-weight:bold;
	text-align:left;
	padding-right:15px;
	padding-top:2px;
	vertical-align:top;
}
td {
	padding-top:2px;
	vertical-align:top;
}

/* Tooltip container */
.tooltip {
  position: relative;
  display: inline-block;
}

/* Tooltip text */
.tooltip .tooltiptext {
  visibility: hidden;
  width: 150px;
  background-color: black;
  color: #fff;
  text-align: center;
  padding: 5px 0;
  border-radius: 6px;
 
  /* Position the tooltip text - see examples below! */
  position: absolute;
  z-index: 1;
}

/* Show the tooltip text when you mouse over the tooltip container */
.tooltip:hover .tooltiptext {
  visibility: visible;
}
</style>

</head>
<body>
<div class="container">
<form enctype="multipart/form-data" name="adiChargebackInfo" action="adiChargebackInfo.php" method="post">

<input type="hidden" name="action" 		  	id="action" 		value="<?php echo $action;?>" />
<input type="hidden" name="pfp_id" 		  	id="pfp_id" 		value="<?php echo $pfp_id;?>" />
<input type="hidden" name="pfp_amt" 		id="pfp_amt" 		value="<?php echo $pfp_amt;?>" />
<input type="hidden" name="userinfoemail" 	id="userinfoemail" 	value="<?php echo $userinfoemail;?>" />
<input type="hidden" name="userinfophone" 	id="userinfophone"	value="<?php echo $userinfophone;?>" />
<input type="hidden" name="workingcontact" 	id="workingcontact"	value="" />

<?php PageHeader('Chargeback Details');?>

<table style="border-style:none; width:99%">
    <tr>
    	<td style="padding-top:10px; width:75%">
        	<table style="border-style:none; margin-left:10px">
            	<tr>
                    <th>
                    	Order Number:
                    </th>
			        <td>
			        	<a href="javascript: SubmitIt('gotoorder')"><?php echo $ord_number;?></a>
			        </td>
                </tr>
            	<tr>
                    <th>
                    	Ordered From:
                    </th>
			        <td><?php echo $camname;?></td>
                </tr>
                <tr>
                    <th>Association:</th>
                    <td><?php echo $assnname;?></td>
                </tr>
                <tr>
                    <th>Home Address:</th>
                    <td><?php echo $addr;?></td>
                </tr>
                <tr>
                    <th>City/State/Zip:</th>
                    <td><?php echo $csz;?></td>
                </tr>
			</table>
        </td>
        <td style="padding-top:10px">
        	<table style="border-style:none; float:right">
            	<tr>
            		<td style="color:gray; font-size:75%; text-align:right">
            			<?php echo $pfp_id;?>
            		</td>
            	</tr>
             	<tr><td style="text-align:left; padding-bottom:5px">
            		<a href="javascript: SubmitIt('back')">Back</a>
            	</td></tr>            	
            	<tr><td style="text-align:left; padding-bottom:5px">
            		<a href="javascript: SubmitIt('main')">Main Menu</a>
            	</td></tr>
   			</table>
        </td>
    </tr>         
</table>

<p class="adiblue" style="text-align:center; margin-top:10px; margin-bottom:0px">
<b><i>Note: Even if selected, a non-user will only be unblocked when their chargeback is paid.</i></b>
</p>

<table style="border-style:none; margin-top:10px; margin-left:10px;width:99%">
	<tr>
		<td colspan="4" class="adiblue" style="text-align:left;font-size:24px; padding-bottom:10px">
    		<b>Chargeback Information</b>
        </td>
    </tr>
    <tr>
		<th>Case #</th>
		<td>
			<?php echo $pfp_cgbk_case;?>
		</td>
		<td style="width:60px">&nbsp;</td>
		<td id="blocked_msg" class="adiblue" style="font-weight:bold">
			(Loaded by JavaScript)
		</td>
	</tr>
	<tr>
		<th>Status</th>
		<td><?php 
			if (GoodDate($pfp_cgbk_paid)) echo 'Paid';
			elseif ($pfp_cgbk_work == 'Y') echo 'Working with us.';
			else echo 'Unpaid';?>
		</td>
		<td>&nbsp;</td>
		<td id="allRelatedCol" class="adiblue" style="padding-left:15px">
			<i>To view the list, click <a href="javascript:ViewList('all', 'Related')">here</a>.</i>
		</td>
	</tr>
	<tr>
		<th style="padding-top:5px">Charge Date</th>
		<td style="padding-top:5px">
			<?php echo date('M d, Y', strtotime($pfp_time));?>
		</td>
		<td>&nbsp;</td>
		<td id="unblockTitle" class="adiblue"  style="padding-top:5px; font-weight:bold"><?php
			if ($total_blocked == 0) {
				if (GoodDate($pfp_cgbk_paid)) {
					echo "This chargeback has been repaid and no users are currently blocked.";
				} else {
					if ($pfp_cgbk_work == 'Y') {
						echo "To flag as Paid, enter the check number and click the following link:";
					} else {
						echo "To update the status, click one of the following links:";
					}
				}
			} else {
				echo "Select the users to unblock below, then click one of the following links:";
			} ?>
		</td>
	</tr>
	<tr>
		<th>Cgbk Date</th>
		<td>
			<?php echo date('M d, Y', strtotime($pfp_cgbk_date));?>
		</td>
		<td>&nbsp;</td>
		<td rowspan="3" class="adiblue" style="line-height:133%; padding-top:0px">
			<span id="paidCol" style="padding-left:15px">
				<i><a href="javascript: FlagAsPaid()">Flag as Paid</a>
				&emsp;&emsp;Check # </i>
					<input type="text" name="pfp_cgbk_ck_num" id="pfp_cgbk_ck_num" 
						size="8" value="<?php echo $pfp_cgbk_ck_num;?>" />
				<br>
			</span>
			<span id="workingCol" style="padding-left:15px">
				<i><a href="javascript: FlagAsWorking()">Flag as Working with us</a></i><br>
			</span>
			<span id="unblockCol" style="padding-left:15px">
				<i><a href="javascript: UnblockOnly()">Unblock Selected Users Without Changing Flag</a></i>
			</span>
		</td>
	</tr>
	<tr>
		<th>Date Paid</th>
		<td><?php 
			if (GoodDate($pfp_cgbk_paid)) {
				echo date('M d, Y', strtotime($pfp_cgbk_paid));
				if (strlen($pfp_cgbk_ck_num) > 0) {
					echo '&ensp;Check # ' . $pfp_cgbk_ck_num;
				}
			} else {
				echo '(Not Paid)'; 
			} ?>
		</td>
		<td>&nbsp;</td>
	</tr>
	<tr>
		<th>Card Last 4</th>
		<td>
			<?php echo "-" . $pfp_last4;?>
		</td>
		<td>&nbsp;</td>
	</tr>
	<tr id="allUnblockRow">
		<td>&nbsp;</td>
		<td colspan="3" id="unblock_msg" style="padding-left:150px; font-weight:bold; 
			font-style:italic; color:red">
			(Loaded by JavaScript)
		</td>
	</tr>
	
	<tr>
		<th class="adiblue" style="padding-top:20px; font-size:110%; vertical-align:top">
			Requestor
		</th>
		<td colspan="2" class="adiblue" style="padding-top:24px; font-style:italic; 
			vertical-align:top">
			<?php echo $rqstr_header;?>
		</td>
		<td style="padding-top:24px; font-style:italic; font-weight:bold; 
			vertical-align:top; line-height:1.25">
			<?php echo $rqstr_header2;?>
		</td>
	</tr>
	<tr id="rqstr1">
		<th style="padding-left:10px">Name</th>
		<td class="tooltip">
			<?php echo $rqstr['name'];?>
			<span class="tooltiptext"><?php
				$txt = $ord_rqstr_name;
				if ($ord_rqstr_company > '') $txt .= '<br>' . $ord_rqstr_company;				
				if ($ord_rqstr_addr > '') $txt .= '<br>' . $ord_rqstr_addr;				
				if ($ord_rqstr_csz > '') $txt .= '<br>' . $ord_rqstr_csz;
				echo $txt; ?>
			</span>				
		</td>
		<td>&nbsp;</td>
		<td>
			<b><i><?php echo $rqstr_msg1;?></i></b>
		</td>
	</tr>
	<tr id="rqstr2">
		<th style="padding-left:10px; padding-right:3px">Email</th>
		<td><?php
			if ($rqstr['is_user']) { ?>
				<a href="javascript:UserInfoEmail('<?php echo $ord_rqstr_email;?>')">
					<?php echo $ord_rqstr_email;?></a><?php
			} else {
				echo $ord_rqstr_email;
			} ?>
		</td>
		<td>&nbsp;</td>
		<td id="rqstrMsg2" class="adiblue" style="font-style:italic"><?php echo $rqstr_msg2;?></td>
	</tr>
	<tr id="rqstr3">
		<th style="padding-left:10px; padding-right:3px">Phone</th>
		<td>
			<a href="javascript:UserInfoPhone('<?php echo $ord_rqstr_phone;?>')">
				<?php echo $rqstr['phone'];?></a>
		</td>
		<td>&nbsp;</td>
		<td style="font-style:italic"><b><?php echo $rqstr_msg3;?></b></td>
	</tr>
	
	<tr id="rqstr4">
		<th style="padding-left:10px; padding-right:3px">Unblock</th>
		<td colspan="3">
			<input type="radio" name="rqstr_radio" id="rqstr_radio" value="J"
				onclick="RadioChange('rqstr')"
				<?php if ($rqstr_radio == "J") echo ' checked';?> />
				Just the Requestor&emsp;
			<input type="radio" name="rqstr_radio" id="rqstr_radio" value="R"
				onclick="RadioChange('rqstr')"
				<?php if ($rqstr_radio == "R") echo ' checked';?> />
				Just those Related&emsp;
			<input type="radio" name="rqstr_radio" id="rqstr_radio" value="E"
				onclick="RadioChange('rqstr')"
				<?php if ($rqstr_radio == "E") echo ' checked';?> />
				Everyone&emsp;
			<input type="radio" name="rqstr_radio" id="rqstr_radio" value="N"
				onclick="RadioChange('rqstr')"
				<?php if ($rqstr_radio == "N") echo ' checked';?> />
				No One
		</td>
	</tr>
	<tr	id="rqstr5">
		<td>&nbsp;</td>
		<td id="rqstr_msg5" colspan="3" style="color:red; font-weight:bold; font-style:italic;
			padding-left:150px">&nbsp;
		</td>
	</tr>
				
	<tr>
		<th class="adiblue" style="padding-top:20px; font-size:110%; vertical-align:top">
			Cardholder
		</th>
		<td colspan="2" class="adiblue" style="padding-top:24px; font-style:italic; 
			vertical-align:top">
			<?php echo $card_header;?>
		</td>
		<td style="padding-top:24px; font-style:italic; font-weight:bold;
			vertical-align:top; line-height:1.25">
			<?php echo $card_header2;?>
		</td>
	</tr>
	
	<tr id="card1">
		<th style="padding-left:10px">Name</th>
		<td class="tooltip">
			<?php echo $card['name'];?>
			<span class="tooltiptext"><?php echo $pfp_return;?></span>
		</td>
		<td>&nbsp;</td>
		<td>
			<b><i><?php echo $card_msg1;?></i></b>
		</td>
	</tr>
	<tr id="card2">
		<th style="padding-left:10px">Email</th>
		<td><?php
			if ($card['is_user']) { ?>
				<a href="javascript:UserInfoEmail('<?php echo $pfp_card_email;?>')">
					<?php echo $pfp_card_email;?></a><?php
			} else {
				echo $pfp_card_email;
			} ?>
		</td>
		<td>&nbsp;</td>
		<td id="cardMsg2" class="adiblue" style="font-style:italic"><?php echo $card_msg2;?></td>
	</tr>
	<tr id="card3">
		<th style="padding-left:10px">Phone</th>
		<td>
			<a href="javascript:UserInfoPhone('<?php echo $pfp_card_phone;?>')">
				<?php echo $card['phone'];?></a>
		</td>
		<td>&nbsp;</td>
		<td class="adiblue" style="font-style:italic"><?php echo $card_msg3;?></td>
	</tr>
	<tr id="card4">
		<th style="padding-left:10px; padding-right:3px">Unblock</th>
		<td colspan="3">
			<input type="radio" name="card_radio" id="card_radio" value="J"
				onclick="RadioChange('card')"
				<?php if ($card_radio == "J") echo ' checked';?> />
				Just the Cardholder&emsp;
			<input type="radio" name="card_radio" id="card_radio" value="R"
				onclick="RadioChange('card')"
				<?php if ($card_radio == "R") echo ' checked';?> />
				Just those Related&emsp;
			<input type="radio" name="card_radio" id="card_radio" value="E"
				onclick="RadioChange('card')"
				<?php if ($card_radio == "E") echo ' checked';?> />
				Everyone&emsp;
			<input type="radio" name="card_radio" id="card_radio" value="N"
				onclick="RadioChange('card')"
				<?php if ($card_radio == "N") echo ' checked';?> />
				No One
		</td>
	</tr>
	<tr	id="card5">
		<td>&nbsp;</td>
		<td id="card_msg5" colspan="3" style="color:red; font-weight:bold; font-style:italic;
			padding-left:150px">&nbsp;
		</td>
	</tr>
	
	<tr>
		<th class="adiblue" style="padding-top:20px; font-size:110%; vertical-align:top">
			Agent
		</th>
		<td colspan="2" class="adiblue" style="padding-top:24px; font-style:italic;
			vertical-align:top; ">
			<?php echo $agent_header;?>
		</td>
		<td style="padding-top:24px; font-style:italic; font-weight:bold; vertical-align:top;
			line-height:1.25">
			<?php echo $agent_header2;?>
		</td>
	</tr>
	<tr id="agent1">
		<th style="padding-left:10px">Name</th>
		<td class="tooltip">
			<?php echo $agent['name'];?>
			<span class="tooltiptext"><?php echo $pfp_agent_name;
				if ($pfp_agent_company > '') echo '<br>' . $pfp_agent_company;?>
			</span>
		</td>
		<td>&nbsp;</td>
		<td>
			<b><i><?php echo $agent_msg1;?></i></b>
		</td>
	</tr>
	<tr id="agent2">
		<th style="padding-left:10px">Email</th>
		<td><?php
			if ($agent['is_user']) { ?>
				<a href="javascript:UserInfoEmail('<?php echo $pfp_agent_email;?>')">
					<?php echo $pfp_agent_email;?></a><?php
			} else {
				echo $pfp_agent_email;
			} ?>
		</td>
		<td>&nbsp;</td>
		<td id="agentMsg2" class="adiblue" style="font-style:italic"><?php echo $agent_msg2;?></td>
	</tr>
	<tr id="agent3">
		<th style="padding-left:10px">Phone</th>
		<td>
			<a href="javascript:UserInfoPhone('<?php echo $pfp_agent_phone;?>')">
				<?php echo $agent['phone'];?></a>
		</td>
		<td>&nbsp;</td>
		<td class="adiblue" style="font-style:italic"><?php echo $agent_msg3;?></td>
	</tr>
	<tr id="agent4">
		<th style="padding-left:10px; padding-right:3px">Unblock</th>
		<td colspan="3">
			<input type="radio" name="agent_radio" id="agent_radio" value="J"
				onclick="RadioChange('agent')"
				<?php if ($agent_radio == "J") echo ' checked';?> />
				Just the Agent&emsp;
			<input type="radio" name="agent_radio" id="agent_radio" value="R"
				onclick="RadioChange('agent')"
				<?php if ($agent_radio == "R") echo ' checked';?> />
				Just those Related&emsp;
			<input type="radio" name="agent_radio" id="agent_radio" value="E"
				onclick="RadioChange('agent')"
				<?php if ($agent_radio == "E") echo ' checked';?> />
				Everyone&emsp;
			<input type="radio" name="agent_radio" id="agent_radio" value="N"
				onclick="RadioChange('agent')"
				<?php if ($agent_radio == "N") echo ' checked';?> />
				No One
		</td>
	</tr>
	<tr	id="agent5">
		<td>&nbsp;</td>
		<td id="agent_msg5" colspan="3" style="color:red; font-weight:bold; font-style:italic;
			padding-left:150px">&nbsp;
		</td>
	</tr>
	
	<tr>
		<th class="adiblue" style="padding-top:30px; font-size:110%">
			Notes:
		</th>
		<td colspan="3" style="padding-top:30px">
			<textarea name="pfp_cgbk_notes" id="pfp_cgbk_notes"
				rows="<?php echo $boxrows;?>" cols="80"
				onchange="Changed()"><?php echo $pfp_cgbk_notes;?></textarea>
		</td>
	</tr>
	<tr><td style="height:20px">&nbsp;</td></tr>
	<tr id="buttonRow">
		<td colspan="2" style="padding-bottom:30px; text-align:right">
			<input type="button" name="savebtn" id="savebtn" value="Save"
				onclick="SubmitIt('notes')" />
		</td>
		<td colspan="2" style="padding-bottom:30px; text-align:center">
			<input type="button" name="cancelbtn" id="cancelbtn" value="Cancel"
				onclick="AskCancel()" />
		</td>
	</tr>
</table>

<script type="text/javascript">
// Initialize Form
	document.getElementById('workingCol').style.display = "none";
	document.getElementById('paidCol').style.display = "none";
	document.getElementById('buttonRow').style.display = "none";

	var status = "<?php if (GoodDate($pfp_cgbk_paid)) echo 'P'; elseif ($pfp_cgbk_work == 'Y') echo 'W'; else echo 'N';?>";
	
	if (!(status == "P")) {
		document.getElementById('paidCol').style.display = "";
		if (!(status == "W")) {	
			document.getElementById('workingCol').style.display = "";
		}
	}

	var ff = "<?php echo $focusField;?>";
	if (ff > '') document.getElementById(ff).focus();

// Hide unneeded lines & disable/enable radio buttons.
// Requestor (all lines are always shown)
	var re = "<?php echo $ord_rqstr_email;?>";
	var ru = "<?php if ($rqstr['is_blocked']) echo 'Y'; else echo 'N';?>"
	var rn = "<?php echo $rqstr['name'];?>";
	var rd = "<?php echo $rqstr['domain'];?>";
	var rp = "<?php echo $rqstr['phone'];?>";
	var rr = "<?php echo $rqstr['related'];?>";
	var rb = "<?php echo $rqstr['blocked'];?>";
	
	var setting = RadioGet(document.adiChargebackInfo['rqstr_radio']);
	EnableAll(document.adiChargebackInfo['rqstr_radio']);
	
	if (ru == 'N' && rb == 0) { 
		RadioSet(document.adiChargebackInfo['rqstr_radio'],"N");
		document.getElementById('rqstr4').style.display = "none";
		document.getElementById('rqstr5').style.display = "none";
	} else {
		if (ru == 'N') {
			if (setting == 'J') RadioSet(document.adiChargebackInfo['rqstr_radio'],"N");
			DisableOne(document.adiChargebackInfo['rqstr_radio'],"J");
		}	
		if (rb == 0) {
			if (setting == 'R') RadioSet(document.adiChargebackInfo['rqstr_radio'],"N");
			DisableOne(document.adiChargebackInfo['rqstr_radio'],"R");	
		}
	}

	var ce = "<?php echo $pfp_card_email;?>";
	var cu = "<?php if ($card['is_blocked']) echo 'Y'; else echo 'N';?>"
	var cn = "<?php echo $card['name'];?>";
	var cd = "<?php echo $card['domain'];?>";
	var cp = "<?php echo $card['phone'];?>";
	var cr = "<?php echo $card['related'];?>";
	var cb = "<?php echo $card['blocked'];?>";
	
	var setting = RadioGet(document.adiChargebackInfo['card_radio']);
	EnableAll(document.adiChargebackInfo['card_radio']);
	
	if ((cn == '' && cd == '' && cp == '') || (cn == rn && cd == rd && cp == rp)) {
		RadioSet(document.adiChargebackInfo['card_radio'], "N");
		document.getElementById('card1').style.display = "none";
		document.getElementById('card2').style.display = "none";
		document.getElementById('card3').style.display = "none";
		document.getElementById('card4').style.display = "none";
		document.getElementById('card5').style.display = "none";
		
	} else if ((cu == 'N' && cb == 0) || (ce == re && cp == rp)) {
		document.getElementById('card4').style.display = "none";
		document.getElementById('card5').style.display = "none";
	} else {
		if (cu == 'N') {
			if (setting == 'J') RadioSet(document.adiChargebackInfo['card_radio'],"N");
			DisableOne(document.adiChargebackInfo['card_radio'],"E");
		}	
		if (cb == 0) {
			if (setting == 'R') RadioSet(document.adiChargebackInfo['card_radio'],"N");
			DisableOne(document.adiChargebackInfo['card_radio'],"R");	
		}
	}

	var ae = "<?php echo $pfp_agent_email;?>";
	var au = "<?php if ($agent['is_blocked']) echo 'Y'; else echo 'N';?>"
	var an = "<?php echo $agent['name'];?>";
	var ad = "<?php echo $agent['domain'];?>";
	var ap = "<?php echo $agent['phone'];?>";
	var ar = "<?php echo $agent['related'];?>";
	var ab = "<?php echo $agent['blocked'];?>";

	var setting = RadioGet(document.adiChargebackInfo['agent_radio']);
	EnableAll(document.adiChargebackInfo['agent_radio']);
	
	if ((an == '' && ad == '' && ap == '') || (an == rn && ad == rd && ap == rp)
	  || (an == cn && ad == cd && ap == cp)) {
		RadioSet(document.adiChargebackInfo['agent_radio'], "N");
		document.getElementById('agent1').style.display = "none";
		document.getElementById('agent2').style.display = "none";
		document.getElementById('agent3').style.display = "none";
		document.getElementById('agent4').style.display = "none";
		document.getElementById('agent5').style.display = "none";
		
	} else if ((au == 'N' && ab == 0) || (ae == re && ap == rp) || (ae == ce && ap == cp)) {
		document.getElementById('agent4').style.display = "none";
		document.getElementById('agent5').style.display = "none";
			
	} else {
		if (au == 'N') {
			if (setting == 'J') RadioSet(document.adiChargebackInfo['agent_radio'],"N");
			DisableOne(document.adiChargebackInfo['agent_radio'],"J");
		}	
		if (ab == 0) {
			if (setting == 'R') RadioSet(document.adiChargebackInfo['agent_radio'],"N");
			DisableOne(document.adiChargebackInfo['agent_radio'],"R");	
		}
	}

	RadioChange("all");
			
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
