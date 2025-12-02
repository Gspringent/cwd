<?php
include_once("adiInclude.php");
SessionSet(false, "adiChargebackEnter");

/* 
	Allows entry of credit card chargeback for an order. Displays list of related
	users so that those to be blocked, or not, can be selected.
	
	2022-09-20
		Removed echo of SQL statements.
		Corrected bad variable name $msgtext to $msg.
	2022-01-15
		Corrected double = in SQL query.
	2021-08-09
		Dropped use of ord_posted_time, which is being eliminated.
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2020-07-09
		Final revisions for new chargeback system. Vivian will review.
	2020-06-17
		Created by Bruce. Testing began.
*/

// Test for active session:
if (!isset($_SESSION['sn_user_type']))	die("Chargeback Users: Restricted access.");
elseif ($_SESSION['sn_user_type'] != "System Admin") die("You are not allowed to perform this function.");

if (!isset($_SESSION['sn_user_id'])) die("No user ID is session.");
else $uid = $_SESSION['sn_user_id'];

if (!isset($_SESSION['sn_user_name'])) die("No user name in session.");
else $un = $_SESSION['sn_user_name'];

if (!isset($_SESSION['sn_order'])) die("No order ID in session. Contact Bruce.");
else $ord = $_SESSION['sn_order'];

if (strlen($ord) == 0 || !is_numeric($ord) || $ord < 1)
die("Invalid order ID. Contact Bruce.");

// Navigation.
PagePut("adiChargebackEnter.php");

// Initialize vars

$block_table = 'chargeback_users_' . $un;
$blocked 	 = 0;
$toblock 	 = 0;
$noblock 	 = 0;
$msg 	 	 = '';
$focusID	 = '';
$action 	 = NullPost('action', 'load');
$pfp_id 	 = NullPost('pfp_id', -1);
$pfp_amt	 = NullPost('pfp_amt');
$update_id	 = NullPost('update_id');
$update_flag = NullPost('update_flag');
$conn 		 = ConnectDB();

if ($action == 'load' || $action == 'close' || $action == 'main') {
	$sql = 'DROP TABLE IF EXISTS ' . $block_table;
	$qry = mysqli_query($conn, $sql);
	if (!$qry && $action == 'load') {
		mysqli_close($conn);
		die("Could not drop temp table. Contact Bruce.<br><br><a href='adiOrderInfo.php'>Order Info</a>");
	}
}

if ($action == 'close') $p = PagePop();
if ($action == 'main')  $p = 'adiMain.php';
if ($action == 'close' || $action == 'main') {
	mysqli_close($conn);
	unset($_SESSION['sn_cgbk_array']);
	session_write_close();
	header("location: " . $p);
	exit();
}

$aryTypes = array(
	"All"	=> "All",
	"rqstr"	=> "Requestor",
	"card"	=> "Cardholder",
	"agent" => "Agent"
);

$aryList = array(
	"All" => "All",
	"Blocked" => "To Be Blocked",
	"NoBlock" => "Won't Be Blocked"
);

$arySort = array(
	"Company" 		=> "cgbk_company",
	"Last Name"		=> "cgbk_last, cgbk_first",
	"First Name"	=> "cgbk_first, cgbk_last",
	"Email"			=> "cgbk_email",
	"Phones"		=> "cgbk_phone1, cgbk_phone2",
	"To Be Blocked"	=> "cgbk_block",
	"Relationship"	=> "IF(cgbk_related_to = 'R', 1, IF(cgbk_related_to = 'rqstr', 2, "
		. "IF(cgbk_related_to = 'C', 3, IF(cgbk_related_to = 'card', 4, "
		. "IF(cgbk_related_to = 'A', 5, 6)))))"
);

// NOTE: column cgbk_related_to is defined as VARCHAR binary.
$aryFilter = array(
	"All"	=> "1=1",
	"rqstr"	=> "(cgbk_related_to = 'rqstr' OR cgbk_related_to LIKE '%R%')",
	"card"	=> "(cgbk_related_to = 'card' OR cgbk_related_to LIKE '%C%')",
	"agent" => "(cgbk_related_to = 'agent' OR cgbk_related_to LIKE '%A%')"
);

$aryFilter2 = array(
	"All" => "1=1",
	"Blocked" => "cgbk_block = 'Y'",
	"NoBlock" => "cgbk_block = 'N'"
);

$type  = NullPost('type', "All");
$sort1 = NullPost('sort1', "Company");
$sort2 = NullPost('sort2', "Last Name");
$list  = NullPost('list', "All");

$chargeback_reason = NullPost('chargeback_reason');
$chargeback_case = NullPost('chargeback_case');

// get the order info
$sql = 'SELECT * FROM orders WHERE ord_id = ' . $ord;
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("Orders query failed:\n  Err: " . mysqli_error($conn)
		. "\n  SQL: " . $sql . "\n");
	mysqli_close($conn);
	die("Query for order info failed.&emsp;<a href='adiMain.php'>Main Menu</a>");
}
if (mysqli_num_rows($qry) == 0) {
	trigger_error("No order record returned for ID " . $ord);
	mysqli_free_result($qry);
	mysqli_close($conn);
	die("No order record found.&emsp;<a href='adiMain.php'>Main Menu</a>");
}
$row = mysqli_fetch_assoc($qry);
extract($row);
mysqli_free_result($qry);

// validate order data
$txt = '';
if ($ord_payment_method != "Credit Card") $txt = "This order was not paid by credit card.";
if (strlen($ord_cc_charge) == 0) $txt = "No transaction code for charge. Cannot continue.";
if ($ord_fee_refunded > 0) $txt = "A refund has already been issued for this order, so "
	. "a chargeback may not be valid. Further research is needed.";
if (strlen($txt) > 0) {
	mysqli_close($conn);
	die($txt . "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
}

if ($action == 'load') {
	// Create the new table.
	$sql = 'CREATE TABLE `' . $block_table . '` LIKE chargeback_users';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Could not create chargebacks_users table:\n  Err: "
			. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		mysqli_close($conn);
		die("Could not create temp table. Contact Bruce.<br><br><a href='adiOrderInfo.php'>Order Info</a>");
	}
/*
	NOTE!
	The actual payor info can change from what is entered at order time and what is actually
	approved, then charged. The payor info in the orders record SHOULD be updated accordingly
	when the pre-approval happens, but ALWAYS use what is in the pfp_data record. If there 
	are multiple pre-approvals, the newest one should always be used.
	ALSO NOTE: 
	While the name and address in the pfp_data record should always be correct for the
	cardholder, the email and phone, often, are not. We have no choice, however, but to
	use what is in the pfp_data record. Do NOT overwrite the name and state from the pfp_data
	with info from the users table.
*/

// Get the pfp_data
	$sql = 'SELECT * FROM pfp_data WHERE pfp_ord = ' . $ord
		.	' AND (pfp_trx = "A" OR pfp_trx = "S") '
		.	'ORDER BY pfp_time DESC';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Query for pfp data failed:\n  Err: " . mysqli_error($conn)
			. "\n  SQL: " . $sql . "\n");
		mysqli_close($conn);
		die("Query for charge info failed.<br><br><a href='adiOrderInfo.php'>Order Info</a>");
	}
	if (mysqli_num_rows($qry) == 0) {
		trigger_error("No pfp_data record returned for ID " . $ord);
		mysqli_free_result($qry);
		mysqli_close($conn);
		die("No credit card record returned.<br><br><a href='adiOrderInfo.php'>Order Info</a>");
	}
	// only use the newest record, which was sorted to be first.
	$row = mysqli_fetch_assoc($qry);
	extract($row);
	mysqli_free_result($qry);
	
	if ($pfp_trx == "S") {
		if ($ord_cc_charge != $pfp_pnref) {
			trigger_error("Order/PFP code mis-match:\n Trans: " . $pfp_trx . " ord_cc_charge: "
				. $ord_cc_charge . " pfp_pnref: " . $pfp_pnref);
			mysqli_close($conn);
			die("Charge reference number in order data does not match that in charge."
			 . "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
		}
	} elseif ($pfp_trx == "A") {
		if ($ord_cc_hold != $pfp_pnref) {
			trigger_error("Order/PFP code mis-match:\n Trans: " . $pfp_trx . " ord_cc_hold: "
				. $ord_cc_hold . " pfp_pnref: " . $pfp_pnref);
			mysqli_close($conn);
			die("Hold reference number in order data does not match that in charge."
				. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
		}
	} // end of trx tests
	
// get data for query - email, domain, phone, and state are needed.
	$data = array();
	$users = array();

	$data['rqstr'] = array(
		'user'	 => false,
		'blocked'=> false,
		'status' => '',
		'name'	 => '',
		'company'=> '',
		'email'  => trim($ord_rqstr_email),
		'domain' => '',
		'phone1' => substr(trim($ord_rqstr_phone), 0, 14),
		'phone2' => '',
		'state'  => ''
	);
	$data['card'] = array(
		'user'	 => false,
		'blocked'=> false,
		'status' => '',
		'name'	 => '',
		'company'=> '',
		'email'  => trim($pfp_card_email),
		'domain' => '',
		'phone1' => substr(trim($pfp_card_phone), 0, 14),
		'phone2' => '',
		'state'  => ''
	);
	$data['agent'] = array(
		'user'	 => true,
		'blocked'=> false,
		'status' => '',
		'name'	 => '',
		'company'=> '',
		'email'  => trim($pfp_agent_email),
		'domain' => '',
		'phone1' => substr(trim($pfp_agent_phone), 0, 14),
		'phone2' => '',
		'state'  => ''
	);
	
// load names, companies, and states.
	// requestor
	if ($ord_rqstr_id < 1) {
		$data['rqstr']['user'] = false;
		$data['rqstr']['blocked'] = false;
		$data['rqstr']['status'] = "N";
		$data['rqstr']['name'] = $ord_rqstr_name;
		$data['rqstr']['company'] = $ord_rqstr_company;
		$data['rqstr']['email'] = $ord_rqstr_email;
		$phone = substr(trim($ord_rqstr_phone), 0, 14);
		$data['rqstr']['phone1'] = $phone;
		if (strlen($ord_rqstr_csz) > 0) { 	
			// csz may be blank for pre-2020 orders.
			$csz = explode(" ", $ord_rqstr_csz);
			if (count($csz) == 2) $s = $csz[1];
			else $s = $csz[count($csz) - 2];
			$data['rqstr']['state'] = $s;
		}
		$sql = 'SELECT pfp_id FROM pfp_data '
			.	'WHERE pfp_cgbk_date IS NOT NULL'
			.	' AND pfp_cgbk_paid IS NULL'
			.	' AND ( pfp_card_email = "' . $ord_rqstr_email . '"'
			.	' OR pfp_agent_email = "' . $ord_rqstr_email . '"';
		if (strlen($phone) > 0) 
			$sql .=	' OR pfp_card_phone LIKE "' . $phone . '%"'
				.	' OR pfp_agent_phone LIKE "' . $phone . '%"';
		$sql .= ' )';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Query for non-user requestor unpaid chargeback failed:\n  Err: "
				. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
			mysqli_close($conn);
			die("Query for non-user requestor unpaid chargeback failed. Contact Bruce."
				. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
		}
		$data['rqstr']['blocked'] = mysqli_num_rows($qry) > 0;
		mysqli_free_result($qry);
		
	} else {
		$sql = 'SELECT user_status, user_first, user_last, user_company, user_state, '
			.	'user_phone_pri, user_phone_alt, user_name '
			.	'FROM users WHERE user_id = ' . $ord_rqstr_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Query for requestor info failed:\n  Err: "
				. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
			mysqli_close($conn);
			die("Query for requestor info failed. Contact Bruce."
				. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
		}
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
		$data['rqstr']['user'] = true;
		$data['rqstr']['blocked'] = $user_status == 'B' || $user_status == 'D';
		$data['rqstr']['status'] = $user_status;
		$data['rqstr']['name'] = $user_first . ' ' . $user_last;
		$data['rqstr']['company'] = $user_company;
		$data['rqstr']['state'] = $user_state;
		$p1 = substr(trim($user_phone_pri), 0, 14);
		$p2 = substr(trim($user_phone_alt), 0, 14);
		if ($p1 == $data['rqstr']['phone1']) {
			$data['rqstr']['phone2'] = $p2;
		} else {
			$data['rqstr']['phone2'] = $p1;
		}
		if (strlen($user_name) > 0) $data['rqstr']['status'] = "C";
	}

	// cardholder - No company in pfp_data.
	// DON'T change name or state found in pfp_data!
	if (strlen($pfp_return) > 0) {
		$lines = explode("<br>", $pfp_return);
		$data['card']['name'] = $lines[0];
		$cs = explode(" ", $lines[2]);
		//  state is written out and may have one, two, or three words.
		//	test in reverse until match is found.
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
					. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
			}
			if (mysqli_num_rows($qry) > 0) {
				$row = mysqli_fetch_row($qry);
				$data['card']['state'] = $row[0];
				mysqli_free_result($qry);
				break;
			}
			mysqli_free_result($qry);
		} // end of for
		
		// if cardholder is a user (both email and last name match), load company,
		//	alt phone and status from user record.
		// this method is used because people entering data are bad to use their own
		//  email instead of cardholder's email.
		$n = $data['card']['name'];
		$str = SplitName($n);		// Returns bar-deliminated string: First|Middle|Last
		$name = explode("|", $str);
		$last = $name[2];
		$data['card']['user'] = false;
		$data['card']['status'] = 'N';

		if (strlen($last) > 0) {
			$sql = 'SELECT user_company, user_phone_pri, user_phone_alt, user_status, user_name '
				.	'FROM users '
				.	'WHERE user_email = "' . $data['card']['email'] . '"'
				.	' AND user_last = "' . $last . '"';
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Query for cardholder user info failed:\n  Err: "
					. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
				mysqli_close($conn);
				die("Query for cardholder user info failed. Contact Bruce."
					. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
			}
			if (mysqli_num_rows($qry) > 0) {
				$row = mysqli_fetch_assoc($qry);
				extract($row);
				$data['card']['user'] = true;
				$data['card']['blocked'] = $user_status == 'B' || $user_status == 'D';
				$data['card']['status'] = $user_status;
				// don't overwrite name
				$data['card']['company'] = $user_company;
				// don't overwrite state if already there
				if (strlen($data['card']['state']) == 0) $data['card']['state'] = $user_state;
				$p1 = substr(trim($user_phone_pri), 0, 14);
				$p2 = substr(trim($user_phone_alt), 0, 14);
				if ($p1 == $data['card']['phone1']) {
					$data['card']['phone2'] = $p2;
				} else {
					$data['card']['phone2'] = $p1;
				}
				if (strlen($user_name) > 0) $data['card']['status'] = "C";
			}
			mysqli_free_result($qry);
		} // end of last name there
		
		// if user was not found, see if they have unpaid chargeback.
		if (!$data['card']['user']) {		
			$sql = 'SELECT pfp_id FROM pfp_data '
				.	'WHERE pfp_cgbk_date IS NOT NULL'
				.	' AND pfp_cgbk_paid IS NULL'
				.	' AND ( pfp_card_email = "' . $pfp_card_email . '"'
				.	' OR pfp_agent_email = "' . $pfp_card_email . '"'
				.	' OR pfp_card_phone LIKE "' . $pfp_card_phone . '%"'
				.	' OR pfp_agent_phone LIKE "' . $pfp_card_phone . '%" )';
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Query for non-user cardholder unpaid chargeback failed:\n  Err: "
					. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
				mysqli_close($conn);
				die("Query for non-user cardholder unpaid chargeback failed. Contact Bruce."
					. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
			}
			$data['card']['blocked'] = mysqli_num_rows($qry) > 0;
			mysqli_free_result($qry);
		} // end of not user
	} // end of pfp_return > ''

	// agent - may or may not be in pfp_data.
	// if there, no state is available. company may or may not be included.
	if (strlen($pfp_agent_name) > 0) {
		$data['agent']['name'] = $pfp_agent_name;
		$data['agent']['company'] = $pfp_agent_company;
		
		// see if there is a user record. both email and last name must match.
		// if found, overwrite what is already in array.
		$n = $data['agent']['name'];
		$str = SplitFullName($n);
		$name = explode("|", $str);
		$last = $name[count($name) - 1];
		$data['agent']['user'] = false;
		$data['agent']['status'] = 'N';
		
		if (strlen($last) > 0) {
			$sql = 'SELECT user_first, user_last, user_company, user_state, '
				.	'user_phone_pri, user_phone_alt, user_status, user_name '
				.	'FROM users '
				.	'WHERE user_email = "' . $data['agent']['email'] . '"'
				.	' AND user_last = "' . $last . '"';
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Query for agent user info failed:\n  Err: "
					. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
				mysqli_close($conn);
				die("Query for agent user info failed. Contact Bruce."
					. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
			}
			if (mysqli_num_rows($qry) > 0) {
				$row = mysqli_fetch_assoc($qry);
				extract($row);
				$data['agent']['user'] = true;
				$data['agent']['blocked'] = $user_status == 'B' || $user_status == 'D';
				$data['agent']['status'] = $user_status;
				$data['agent']['name'] = $user_first . ' ' . $user_last;
				$data['agent']['company'] = $user_company;
				$data['agent']['state'] = $user_state;
				$p1 = substr(trim($user_phone_pri), 0, 14);
				$p2 = substr(trim($user_phone_alt), 0, 14);
				if ($p1 == $data['agent']['phone1']) {
					$data['agent']['phone2'] = $p2;
				} else {
					$data['agent']['phone2'] = $p1;
				}
				if (strlen($user_name) > 0) $data['agent']['status'] = "C";
			} // end of record returned
			mysqli_free_result($qry);
		} // end of last name > ''
		
		if (!$data['agent']['user']) {
			$sql = 'SELECT pfp_id FROM pfp_data '
				.	'WHERE pfp_cgbk_date IS NOT NULL'
				.	' AND pfp_cgbk_paid IS NULL'
				.	' AND ( pfp_card_email = "' . $pfp_agent_email . '"'
				.	' OR pfp_agent_email = "' . $pfp_agent_email . '"'
				.	' OR pfp_card_phone LIKE "' . $pfp_agent_phone . '%"'
				.	' OR pfp_agent_phone LIKE "' . $pfp_agent_phone . '%" )';
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Query for non-user agent unpaid chargeback failed:\n  Err: "
					. mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
				mysqli_close($conn);
				die("Query for non-user agent unpaid chargeback failed. Contact Bruce."
					. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
			}
			$data['card']['blocked'] = mysqli_num_rows($qry) > 0;
			mysqli_free_result($qry);
		} // end of agent not user
	} // end of agent info present
	
	// check for public domains
	foreach ($data as $rel => $ary) {	
		if (strlen($ary['email']) > 0) {
			$domain = substr(strrchr($ary['email'], "@"), 1);
			$sql = 'SELECT domain_type FROM domains WHERE domain = "' . $domain . '"';
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Failed when querying for " . $rel . " public domain:\n  Err: " 
					. $mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
				mysqli_close($conn);
				die($rel . " public domain query failed. Contact Bruce."
					. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
			}
			if (mysqli_num_rows($qry) == 0) {
				// the domain is not public or temp. Block that domain.
				$data[$rel]['domain'] = "@" . $domain;
			} else {
				$data[$rel]['domain'] = $ary['email'];
			}
			mysqli_free_result($qry);
		} // end of email > ''
	} // end of foreach $data

	// load primaries into array. combine any duplicates
	$er = $data['rqstr']['email'];
	$ec = $data['card']['email'];
	$ea = $data['agent']['email'];
	
	$n = explode("|", SplitName($data['rqstr']['name']));  // returns first|middle|last
	$nr1 = $n[0];
	$nr2 = $n[2];
	
	$n = explode("|", SplitName($data['card']['name']));  // returns first|middle|last
	$nc1 = $n[0];
	$nc2 = $n[2];
	
	$n = explode("|", SplitName($data['agent']['name']));  // returns first|middle|last
	$na1 = $n[0];
	$na2 = $n[2];
	
	$d = $data['rqstr']['domain'];
	$rel = "R ";
	if ($ec == $er && $na1 == $nr1 && $nc2 == $nr2) {
		$rel .= "C ";
		$data['card']['domain'] = '';
	}
	if ($ea == $er && $na1 == $nr1 && $na2 == $nr2) {
		$rel .= "A";
		$data['agent']['domain'] = '';
	}
	$rel = trim($rel);
		
	if ($data['rqstr']['user']) $user = 'Y'; else $user = 'N';
	if ($data['rqstr']['blocked']) $blocked_now = 'Y';
	else $blocked_now = 'N';
	if ($data['rqstr']['status'] == 'C') {
		$block = 'N';
		$never = 'Y';
	} else {
		$block = 'Y';
		$never = 'N';
	}
	
	$users[$er] = array(
		$user, $blocked_now, $never, $block, $rel, $nr1, $nr2, $data['rqstr']['company'],
			$data['rqstr']['state'], $data['rqstr']['phone1'], $data['rqstr']['phone2']
	);

// unique cardholder	
	if (strlen($data['card']['domain']) > 0) {
		
		$rel = 'C';
		if ($ea == $ec && $na2 == $nc2) {
			$rel .= " A";
			$data['agent']['domain'] = '';
		}
		
		if ($data['card']['user']) $user = 'Y'; else $user = 'N';
		if ($data['card']['blocked']) $blocked_now = 'Y';
		else $blocked_now = 'N';
		if ($data['card']['status'] == 'C') {
			$block = 'N';
			$never = 'Y';
		} else {
			$block = 'Y';
			$never = 'N';
		}
		
		$users[$ec] = array(
			$user, $blocked_now, $never, $block, $rel, $nc1, $nc2, $data['card']['company'],
				$data['card']['state'], $data['card']['phone1'], $data['card']['phone2']
		);
	
	} // end of unique cardholder

	// unique agent	
	if (strlen($data['agent']['domain']) > 0) {
		$d = $data['agent']['domain'];
		$rel = "A";

		if ($data['agent']['user']) $user = 'Y'; else $user = 'N';
		if ($data['agent']['blocked']) $blocked_now = 'Y';
		else $blocked_now = 'N';
		if ($data['agent']['status'] == 'C') {
			$block = 'N';
			$never = 'Y';
		} else {
			$block = 'Y';
			$never = 'N';
		}
		
		$users[$ea] = array(
			$user, $blocked_now, $never, $block, $rel, $na1, $na2, $data['agent']['company'],
				$data['agent']['state'], $data['agent']['phone1'], $data['agent']['phone2']
		);
	} // end of unique agent

	// primaries are now in array $users
	// fetch the related users & load into array.
	// Do NOT load related for user_status of "C". These are clients or ADI.
	
	$email1 = $data['rqstr']['email'];
	$email2 = $data['card']['email'];
	$email3 = $data['agent']['email'];
	
	// get rqstr users and add to table
	$domain = $data['rqstr']['domain'];
	$state = $data['rqstr']['state'];
	$phone1 = $data['rqstr']['phone1'];
	$phone2 = $data['rqstr']['phone2'];
	
	$sql = 'SELECT '
		.	'user_status, '
		.	'user_email, '
		.	'user_first, '
		.	'user_last, '
		.	'user_company, '
		.	'user_state, '
		.	'user_phone_pri, '
		.	'user_phone_alt '
		. 'FROM users WHERE'
		. ' NOT user_status = "D"'
		. ' AND NOT LENGTH(user_name) > 0';
		
	if (strlen($email1) > 0) $sql .= ' AND NOT user_email = "' . $email1 . '"';
	if (strlen($email2) > 0) $sql .= ' AND NOT user_email = "' . $email2 . '"';
	if (strlen($email3) > 0) $sql .= ' AND NOT user_email = "' . $email3 . '"';
	
	$sql .= ' AND ( (user_email LIKE "%' . $domain . '"';
	if (strlen($state) > 0) {
		$sql .= ' AND user_state = "' . $state . '"';
	}
	$sql .= ')';
	
	if (strlen($phone1) > 0) {
		$sql .= ' OR ( (user_phone_pri LIKE "' . $phone1 . '%"'
			. ' OR user_phone_alt LIKE "' . $phone1 . '%") ';
		if (strlen($state) > 0) {
			$sql .= ' AND user_state = "' . $state . '"';
		}
		$sql .= ' )';
	} 
	if (strlen($phone2) > 0) {
		$sql .= ' OR ( (user_phone_pri LIKE "' . $phone2 . '%"'
			. ' OR user_phone_alt LIKE "' . $phone2 . '%") ';
		if (strlen($ary['state']) > 0) {
			$sql .= ' AND user_state = "' . $state . '"';
		}
		$sql .= ' )';
	} // end of phone2 > ''
	$sql .= " )";
//echo 'requestor users:<br>' . $sql;

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed when retrieving Requestor-related users:\n"
			. "  Err: " . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		mysqli_close($conn);
		die("Failed when retrieving Requestor-related users. Contact Bruce."
			. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
	}
	while ($row = mysqli_fetch_assoc($qry)) {
		extract($row);
		if ($user_status == 'A' || $user_status == 'P') $blocked = 'N';
		else $blocked = 'Y';
		$users[$user_email] = array(
			'Y', $blocked, 'N', 'Y', 'rqstr', $user_first, $user_last, $user_company, 
				$user_state, $user_phone_pri, $user_phone_alt
		);
	} // end of read while
	mysqli_free_result($qry);
	
	// get card users and add to table
	if (strlen($data['card']['domain']) > 0) {
		$domain = $data['card']['domain'];
		$state = $data['card']['state'];
		$phone1 = $data['card']['phone1'];
		$phone2 = $data['card']['phone2'];
	
		$sql = 'SELECT '
			.	'user_status, '
			.	'user_email, '
			.	'user_first, '
			.	'user_last, '
			.	'user_company, '
			.	'user_state, '
			.	'user_phone_pri, '
			.	'user_phone_alt '
			. 'FROM users WHERE'
			. ' NOT user_status = "D"'
			. ' AND NOT LENGTH(user_name) > 0';
			
		if (strlen($email1) > 0) $sql .= ' AND NOT user_email = "' . $email1 . '"';
		if (strlen($email2) > 0) $sql .= ' AND NOT user_email = "' . $email2 . '"';
		if (strlen($email3) > 0) $sql .= ' AND NOT user_email = "' . $email3 . '"';
		
		$sql .= ' AND ( (user_email LIKE "%' . $domain . '"';
		if (strlen($state) > 0) {
			$sql .= ' AND user_state = "' . $state . '"';
		}
		$sql .= ')';
		
		if (strlen($phone1) > 0) {
			$sql .= ' OR ( (user_phone_pri LIKE "' . $phone1 . '%"'
				. ' OR user_phone_alt LIKE "' . $phone1 . '%") ';
			if (strlen($state) > 0) {
				$sql .= ' AND user_state = "' . $state . '"';
			}
			$sql .= ' )';
		} 
		if (strlen($phone2) > 0) {
			$sql .= ' OR ( (user_phone_pri LIKE "' . $phone2 . '%"'
				. ' OR user_phone_alt LIKE "' . $phone2 . '%") ';
			if (strlen($ary['state']) > 0) {
				$sql .= ' AND user_state = "' . $state . '"';
			}
			$sql .= ' )';
		} // end of phone2 > ''
		$sql .= " )";
//echo '<br><br>card users:<br>' . $sql;
		
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed when retrieving Cardholder-related users:\n"
				. "  Err: " . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
			mysqli_close($conn);
			die("Failed when retrieving Cardholder-related users. Contact Bruce."
				. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
		}
		while ($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			if (!array_key_exists($user_email, $users)) {
				if ($user_status == 'A' || $user_status == 'P') $blocked = 'N';
				else $blocked = 'Y';
				$users[$user_email] = array(
					'Y', $blocked, 'N', 'Y', 'card', $user_first, $user_last, $user_company, 
						$user_state, $user_phone_pri, $user_phone_alt
				);
			} // end of email not already in $users
		} // end of read while
		mysqli_free_result($qry);
	} // end of card domain > ''
	
	// get agent users and add to table
	if (strlen($data['agent']['domain']) > 0) {
		$domain = $data['agent']['domain'];
		$state = $data['agent']['state'];
		$phone1 = $data['agent']['phone1'];
		$phone2 = $data['agent']['phone2'];
	
		$sql = 'SELECT '
			.	'user_status, '
			.	'user_email, '
			.	'user_first, '
			.	'user_last, '
			.	'user_company, '
			.	'user_state, '
			.	'user_phone_pri, '
			.	'user_phone_alt '
			. 'FROM users WHERE'
			. ' NOT user_status = "D"'
			. ' AND NOT LENGTH(user_name) > 0';
			
		if (strlen($email1) > 0) $sql .= ' AND NOT user_email = "' . $email1 . '"';
		if (strlen($email2) > 0) $sql .= ' AND NOT user_email = "' . $email2 . '"';
		if (strlen($email3) > 0) $sql .= ' AND NOT user_email = "' . $email3 . '"';
		
		$sql .= ' AND ( (user_email LIKE "%' . $domain . '"';
		if (strlen($state) > 0) {
			$sql .= ' AND user_state = "' . $state . '"';
		}
		$sql .= ')';
		
		if (strlen($phone1) > 0) {
			$sql .= ' OR ( (user_phone_pri LIKE "' . $phone1 . '%"'
				. ' OR user_phone_alt LIKE "' . $phone1 . '%") ';
			if (strlen($state) > 0) {
				$sql .= ' AND user_state = "' . $state . '"';
			}
			$sql .= ' )';
		} 
		
		if (strlen($phone2) > 0) {
			$sql .= ' OR ( (user_phone_pri LIKE "' . $phone2 . '%"'
				. ' OR user_phone_alt LIKE "' . $phone2 . '%") ';
			if (strlen($ary['state']) > 0) {
				$sql .= ' AND user_state = "' . $state . '"';
			}
			$sql .= ' )';
		} // end of phone2 > ''
		$sql .= " )";
//echo '<br><br>agent users:<br>' . $sql;
		
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed when retrieving Agent-related users:\n"
				. "  Err: " . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
			mysqli_close($conn);
			die("Failed when retrieving Agent-related users. Contact Bruce."
				. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
		}
		while ($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			if (!array_key_exists($user_email, $users)) {
				if ($user_status == 'A' || $user_status == 'P') $blocked = 'N';
				else $blocked = 'Y';
				$users[$user_email] = array(
					'Y', $blocked, 'N', 'Y', 'agent', $user_first, $user_last, $user_company, 
						$user_state, $user_phone_pri, $user_phone_alt
				);
			} // end of email not already in $users
		} // end of read while
		mysqli_free_result($qry);
	} // end of agent domain > ''
		
// add the users from the array to the temp table.
	foreach($users as $email => $a) {
		$sql = 'INSERT INTO `' . $block_table . '` ( '
				. 'cgbk_user, '
				. 'cgbk_blocked_now, '
				. 'cgbk_never_block, '
				. 'cgbk_block, '
				. 'cgbk_related_to, '
				. 'cgbk_email, '
				. 'cgbk_first, '
				. 'cgbk_last, '
				. 'cgbk_company, '
				. 'cgbk_state, '
				. 'cgbk_phone1, '
				. 'cgbk_phone2 ) '
			. 'VALUES ( '
				. '"' . $a[0] . '", '
				. '"' . $a[1] . '", '
				. '"' . $a[2] . '", '
				. '"' . $a[3] . '", '
				. '"' . $a[4] . '", '
				. '"' . $email . '", '
				. '"' . $a[5] . '", '
				. '"' . $a[6] . '", '
				. '"' . $a[7] . '", '
				. '"' . $a[8] . '", '
				. '"' . $a[9] . '", '
				. '"' . $a[10] . '" )';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed when inserting user into temp table:\n  Err: "
				. mysqli_error($conn) . "\n SQL: " . $sql . "\n");
			mysqli_close($conn);
			die("Blocked table insert failed. Contact Bruce."
				. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
		}
	} // end of foreach

	$_SESSION['sn_cgbk_array'] = $data;
	$action = '';

} else {
	$data = $_SESSION['sn_cgbk_array'];
} // end of action == 'load'

if ($action == 'change') {
	// Javascript should prevent changes that are not allowed.
	
	if (strlen($update_id) == 0 || strlen($update_flag) == 0) {
		mysqli_close($conn);
		trigger_error("Missing update value(s):\n ID: " . $update_id
			. "\n Flag: " . $update_flag . "\n");
		die("Missing update values. Contact Bruce."
			. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
	}
	$sql = 'UPDATE ' . $block_table . ' SET cgbk_block = "' . $update_flag . '" '
		.	'WHERE cgbk_id = "' . $update_id . '"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed when updating block flag in temp table:\n  Err: "
			. mysqli_error($conn) . "\n SQL: " . $sql . "\n");
		mysqli_close($conn);
		die("Block flag update failed. Contact Bruce."
			. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
	}
	$focusID = $update_id;
	$action = '';			
}

if ($action == 'uncheckall') {
	$sql = 'UPDATE ' . $block_table . ' SET cgbk_block = "N" '
		. 'WHERE cgbk_blocked_now = "N"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed when unchecking all users:\n  Err: "
			. mysqli_error($conn) . "\n SQL: " . $sql . "\n");
		mysqli_close($conn);
		die("Uncheck all update failed. Contact Bruce."
			. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
	}
	$action = '';			
}

if ($action == 'checkall') {
	$sql = 'UPDATE ' . $block_table . ' SET cgbk_block = "Y"'
		. 'WHERE NOT cgbk_never_block = "Y"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed when checking all users:\n  Err: "
			. mysqli_error($conn) . "\n SQL: " . $sql . "\n");
		mysqli_close($conn);
		die("Check all update failed. Contact Bruce."
			. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
	}
	$action = '';			
}


// get revised counts
// total records
$totalrecs = 0;
$sql = 'SELECT COUNT(*) AS num FROM ' . $block_table;
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("Total count query failed:\n  Err: "
		. mysqli_error($conn) . "\n SQL: " . $sql . "\n");
	mysqli_close($conn);
	die("Total count query failed. Contact Bruce."
		. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
}
$row = mysqli_fetch_row($qry);
$totalrecs = $row[0];
mysqli_free_result($qry);

// block/don't block
$toblock = 0;
$noblock = 0;
$sql = 'SELECT cgbk_block, COUNT(*) AS num FROM ' . $block_table
	.	' GROUP BY cgbk_block';
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("Block/Don't Block counts query failed:\n  Err: "
		. mysqli_error($conn) . "\n SQL: " . $sql . "\n");
	mysqli_close($conn);
	die("Block/Don't Block counts query failed. Contact Bruce."
		. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
}
while($row = mysqli_fetch_row($qry)) {
	if ($row[0] == 'Y') $toblock = $row[1];
	if ($row[0] == 'N') $noblock = $row[1];
}
mysqli_free_result($qry);
if ($toblock + $noblock != $totalrecs) {
	// there is a discrepancy.
	trigger_error("Block/Don't Block counts don't total properly:\n"
		. "  Block: " . $toblock . "  Don't: " . $noblock . "  Total Recs: " . $totalrecs);
	mysqli_close($conn);
	die("Block/Don't Block counts don't total properly. Contact Bruce."
		. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
}

// get already blocked counts
$already = 0;
$notalready = 0;
$sql = 'SELECT cgbk_blocked_now, COUNT(*) AS num FROM ' . $block_table
	.	' GROUP BY cgbk_blocked_now';
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("Already blocked query failed:\n  Err: "
		. mysqli_error($conn) . "\n SQL: " . $sql . "\n");
	mysqli_close($conn);
	die("Already blocked query failed. Contact Bruce."
		. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
}
while($row = mysqli_fetch_row($qry)) {
	if ($row[0] == 'Y') $already = $row[1];
	if ($row[0] == 'N') $notalready = $row[1];
}
mysqli_free_result($qry);

if ($already + $notalready != $totalrecs) {
	// there is a discrepancy.
	trigger_error("Already/Not Already Blocked counts don't match:\n"
		. "  Already: " . $already . '  Not: ' . $notalready . '  Total Recs: ' . $totalrecs);
	mysqli_close($conn);
	die("Already/Not Already Blocked counts don't total properly. Contact Bruce."
		. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
}

// get can't be blocked count
$canbeblocked = 0;
$cantbeblocked = 0;
$sql = 'SELECT cgbk_never_block, COUNT(*) AS num FROM ' . $block_table
	.	' GROUP BY cgbk_never_block';
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("Can't be blocked query failed:\n  Err: "
		. mysqli_error($conn) . "\n SQL: " . $sql . "\n");
	mysqli_close($conn);
	die("Can't be blocked query failed. Contact Bruce."
		. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
}
while($row = mysqli_fetch_row($qry)) {
	if ($row[0] == 'Y') $cantbeblocked = $row[1];
	if ($row[0] == 'N') $canbeblocked = $row[1];
}
mysqli_free_result($qry);

if ($canbeblocked + $cantbeblocked != $totalrecs) {
	// there is a discrepancy.
	trigger_error("Can/Can't Be Blocked don't total properly:\n  Can: "
		. $canbeblocked . "  Can't: " . $cantbeblocked . '  Total Recs: ' . $totalrecs);
	mysqli_close($conn);
	die("Can/Can't Be Blocked counts don't total properly. Contact Bruce."
		. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
}

if ($action == 'save') {
	// update the pfp record
	$sql = 'UPDATE pfp_data SET '
		. 'pfp_cgbk_case = "' . $chargeback_case . '", '
		. 'pfp_cgbk_date = CURRENT_DATE(), '
		. 'pfp_cgbk_notes = "' . date('M d, Y', time()) . ' - Entered by ' . $un . '. ';
	
	if ($totalrecs == 1) $sql .= "Only one person was related. ";
	else $sql .= $totalrecs . " people were related. ";
		
	if ($toblock == 0) {
		$sql .= 'No one was blocked. ';
	} elseif ($toblock == 1) {
		if ($noblock == 0 && $already == 0) $sql .= 'That person was blocked. ';
		else $sql .= 'Only one person was blocked. ';
	} else {
		if ($toblock == $totalrecs) $sql .= "All were blocked. ";
		else $sql .= $toblock . " were blocked. ";
	}
	if ($noblock > 0) {
		if ($noblock == 1) {
			if ($cantbeblocked == 1) $sql .= " That person cannot be blocked.";
			elseif ($totalrecs == 1) $sql .= " That person was left unblocked.";
			else $sql .= " One person was left unblocked.";
		} else {
			$sql .= $noblock . " people were left unblocked.";
			if ($cantbeblocked > 0) {
				if ($cantbeblocked == 1) $sql .= " One of those cannot be blocked.";
				else $sql .= " " . $cantbeblocked . " of those cannot be blocked.";
			}
		}
	}
	if ($already > 0) {
		if ($already == 1) $sql .= " One was already blocked.";
		else $sql .= " " . $already . " were already blocked.";
	}
	
	$sql .= '" WHERE pfp_id = ' . $pfp_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Update of pfp record for chargeback failed:\n  Err: "
			. mysqli_error($conn) . "\n SQL: " . $sql . "\n");
		mysqli_close($conn);
		die("The update of the pfp record failed. <b>No users were blocked, no adjustments "
			. "were made to the client's account, and the order was not updated</b>."
			. "<br>Contact Bruce with the order number."
			. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
	}
	$msg = "The chargeback was entered into the credit card record.";
	
	// block any flagged users.
	if ($toblock > 0) {
		$sql = 'UPDATE users INNER JOIN ' . $block_table
			. ' ON user_email = cgbk_email '
			. 'SET user_status = "B",'
			. ' user_notes = CONCAT(user_notes, IF(LENGTH(user_notes) > 0, "<br>", ""), "'
			.		date('M d, Y', time()) . ' - Blocked due to chargeback on order ' 
			. 		$ord_number . '.") '
			. 'WHERE cgbk_block = "Y"'
			. ' AND NOT cgbk_never_block = "Y"'
			. ' AND NOT LENGTH(user_name) > 0';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Chargeback blocking query failed:\n  Err: "
				. mysqli_error($conn) . "\n SQL: " . $sql . "\n");
			mysqli_close($conn);
			die("The pfp record was updated but <b>no users were blocked, no adjustments "
				. "were made to the client's account, and the order was not updated</b>."
				. "<br>Contact Bruce with the order number."
				. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
		}
		$blocked = mysqli_affected_rows($conn);
		if ($blocked == 0) $msg .= "\\nNO USERS WERE BLOCKED.";
		elseif ($blocked == 1) $msg .= "\\nOne user was blocked.";
		else $msg .= "\\n" . $blocked . " users were blocked.";
		
		if ($already > 0) {
			if ($already == 1) $msg .= "\\nOne person was already blocked.";
			else $msg .= "\\n" . $already . " people were already blocked.";
		}
		if ($cantbeblocked > 0) {
			if ($cantbeblocked == 1) $msg .= "\\nOne user was a client/us.";
			else $msg .= "\\n" . $cantbeblocked . " users were clients/us.";
		}
	} else { 
		// toblock was 0
		$msg .= "\\nNo users were selected to be blocked.";
	}

	if (GoodDate($ord_billed_time)) {
		// Reduce what we owe the client with a transaction.
		$sql = 'INSERT INTO transactions ( '
			. 'trans_cam, trans_ca, trans_ord, trans_time, trans_by, trans_desc, '
			. 'trans_reference, trans_amount ) '
			. 'VALUES ( ' . $ord_cam . ", " . $ord_ca . ", " . $ord_id
			. ', CURRENT_TIMESTAMP, "' . $un . '", "Credit card chargeback.", '
			. '"' . $ord_number . '", ' . $ord_fee_paid * -1 . " )";
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed to add transaction:\n  Err: " . mysqli_error($conn)
				. "\n  SQL: " . $sql . "\n");
			mysqli_close($conn);
			die("The pfp record was updated and any selected users were blocked but "
				. "<b>the transaction to adjust the client's account failed and the "
				. "order was not updated</b>.<br>Contact Bruce with the order number."
				. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
		} else {
			$msg .= "\\nThe full chargeback amount of $" . number_format($ord_fee_paid * -1, 2)
				. " will be recovered from the client on the next statement.";
		}
		
		// values for orders update
		$new_share_cam = $ord_share_cam;
		$new_share_us = $ord_share_us;
		$new_net_amount = $ord_net_amount;
		
	} else {
		$msg .= "\\nADI's share of the charges will be billed to the client "
			. "on the next statement.";
		$new_share_cam = 0;
		$new_share_us = $ord_share_us;
		$new_net_amount = $ord_share_us * -1;
	} // end of billed/not billed
	
	// update the orders record
	
	$notes = $ord_notes;
	if (strlen($notes) > 0) $notes .= '<br>';
	$notes .= date('m/d/Y', time()) . " - Credit Card Chargeback.";
	
	$sql = 'UPDATE orders SET ord_status = "Cancelled", '
		.	"ord_cancelled_time = '" . date('Y-m-d H:i:s', time()) . "', "
		.	'ord_cancelled_by = "' . $un . '", '
		.	'ord_cancelled_reason = "Credit Card Chargeback", '
		.	'ord_share_cam = ' . $new_share_cam . ', '
		.	'ord_share_us = ' . $new_share_us . ', '
		.	'ord_net_amount = ' . $new_net_amount . ', '
		.	'ord_cc_refund = "Case # ' . $chargeback_case . '", '
		.	'ord_notes = "' . $notes . '" '
		.	'WHERE ord_id = ' . $ord_id;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to cancel the order:\n  Err: " . mysqli_error($conn)
			. "\n  SQL: " . $sql . "\n");
			mysqli_close($conn);
			die("The pfp record was updated, any selected users were blocked, and any "
				. "needed transaction to adjust the client's account was made, but "
				. "<b>the order record was not properly updated</b>."
				. "<br>Contact Bruce with the order number."
				. "<br><br><a href='adiOrderInfo.php'>Order Info</a>");
	} else {
		$msg .= "\\nThe order was cancelled.";
	}

	// add the history record
	$HistID = HistoryAdd($ord_id, "Chargeback", "Case # " . $chargeback_case, '', '', $pfp_amt);
	if ($HistID == -1) {
		trigger_error("Failed when adding 'Chargeback' history record for order "
			. $ord_number . ".");
		$msg .= "\\n\\nFAILED TO ADD HISTORY RECORD.";
	} else {
		$msg .= "\\nThe History record was added.";
	}
	
	$action = 'done';		
} // end of action = save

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

<title>Enter Chargeback</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var msg = "<?php echo $msg;?>";
if (msg > '') alert(msg);

function ChangedCheck(id)
{
	if (id == undefined) {
		alert("ID missing from call to ChangedCheck(). Advise Bruce.");
		return;
	}
	
	if (document.getElementById(id) == undefined) {
		alert("No checkbox with ID " + id + ". Advise Bruce.");
		return;
	}
	
	document.getElementById('update_id').value = id;
	if (document.getElementById(id).checked) {
		document.getElementById('update_flag').value = 'Y';
	} else {
		document.getElementById('update_flag').value = 'N';
	}
	SubmitIt('change');
}

function EnterChargeback()
{
	var reason = document.getElementById('chargeback_reason').value;
	var casenum = document.getElementById('chargeback_case').value;
	
	if (reason.length == 0) {
		alert("Please enter a reason for this chargeback, for example: \n"
			+ "    Customer did not recognize charge.\n"
			+ "    Cardholder would not return calls.\n"
			+ "    Cardholder did not authorize charge.\n\n"
			+ "When finished, click the Enter Chargeback button again.");
		document.getElementById("chargeback_reason").focus();
		return;
	}
	if (reason.length < 7) {
		alert("Please provide a more descriptive reason for the chargeback.\n"
			+ "When finished, click the Enter Chargeback button again.");
		document.getElementById("chargeback_reason").focus();
		return;
	}
	
	if (casenum.length == 0) {
		// CB893633161701
		alert("Please enter the Case Number assigned by Merchant Services.\n"
			+ "When finished, click the Enter Chargeback button again.\n");
		document.getElementById("chargeback_case").focus();
		return;
	}
	if (!(casenum.length == 14)) {
		// CB893633161701
		alert("The Case Number does not have the expected 14 characters.\n"
			+ "Please correct your entry and click the Enter Chargeback button again.\n\n"
			+ "If the Case Number really is not 14 characters, the program will have "
			+ "to be modified.");
		document.getElementById("chargeback_case").focus();
		return;
	}
	
	var txt = "ARE YOU SURE?\n\n"
			+ "A chargeback cannot be reversed except by manually editing the database.\n\n"
			+ "Click 'OK' to continue or 'Cancel' to abort.";
	
	if (confirm(txt)) {
		SubmitIt('save');
	}
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	document.adiChargebackEnter.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
td
{ 
	border:none;
	font-family:Verdana, Geneva, sans-serif;
	font-size:13px;
	padding-right:10px;
}
th 
{
	background-color:rgb(#a00000);
	border:none;
	color:#FFF; 
	font-size:smaller;
	font-weight:bold;
	text-align:left;
	padding-left:2px;
	padding-right:2px;
}
<?php
//	border-style:solid;
//	border-width:1px;
//	border-color:rgb(#a00000);
?>
</style>

</head>
<body>
<div class="container">
<form name="adiChargebackEnter" action="adiChargebackEnter.php" method="post">
<?php
	PageHeader("Enter Chargeback", "Y"); 	
?>

<input type="hidden" name="action" id="action" value="<?php echo $action;?>" />
<input type="hidden" name="pfp_id" id="pfp_id" value="<?php echo $pfp_id;?>" />
<input type="hidden" name="pfp_amt" id="pfp_amt" value="<?php echo number_format($pfp_amt, 2);?>" />
<input type="hidden" name="update_id" id="update_id" value="" />
<input type="hidden" name="update_flag" id="update_flag" value="" />

<div style="padding-left:10px; padding-right:5px">

<table style="padding-right:5px; padding-top:10px; width:99%">
	<tr>
		<td style="padding-right:10px; width:125px"><b>Order Number:</b></td>
		<td style="width:125px"><?php echo $ord_number;?></td>
		<td rowspan="3">
			<table style="float:right">
				<tr><td style="font-size:110%">
					<a href="javascript: SubmitIt('main')">Main Menu</a>
				</td></tr>
				<tr><td style="font-size:110%">
					<a href="javascript: SubmitIt('close')">Back</a>
				</td></tr>
			</table>		
		</td>
	</tr>
	<tr>
		<td style="padding-right:10px"><b>Charge Date:</b></td>
		<td><?php echo date('M d, Y', strtotime($ord_payment_time));?></td>
	</tr>
	<tr>
		<td style="padding-right:10px"><b>Dollar Amount:</b></td>
		<td><?php echo "$" . number_format($ord_fee_paid * -1, 2);?></td>
	</tr>
</table>

<p class="adiblue" style="margin-top:15px; margin-bottom:0px; font-size:120%">
	<b>To Enter a Chargeback</b>
</p>
<ol style="margin-top:2px; margin-bottom:2px">
	<li>Enter the reason the cardholder reversed the charges, e.g. "Did not recoginze charge.", "Never received order.", etc.</li>
	<li>Enter the Case Number assigned by Merchant Services.</li>
	<li>Uncheck any person below that should <b><u>not</u></b> be blocked due to this chargeback.</li>
		<ol style="list-style-type: lower-alpha; padding-bottom: 0;">
			<li>Non-users cannot be unchecked and will remain blocked until the chargeback is repaid.</li>
			<li style="padding-bottom:0">As Client and ResaleDocPro employees cannot be blocked, they cannot be checked.</li>
 		</ol>
	<li>Click the &quot;Enter Chargeback&quot; button.</li>
</ol> 
<p class="adiblue" style="margin-top:10px">
	<i>When the Chargeback is entered, the order will then be flagged as "cancelled" and we will recover the full amount of any billed credit card<br>losses from the client. If not already blocked, the users with a check in the list below will be blocked from using a credit card for payment.</i>
</p>
<table>
	<tr>
		<td class="adiblue"><b>Chargeback Reason:</b></td>
        <td>
        	<input type="text" name="chargeback_reason" id="chargeback_reason" size="50"
        		value="<?php echo $chargeback_reason;?>" />
        </td>
	</tr>
	<tr>
		<td class="adiblue"><b>Case Number:</b></td>
		<td>
        	<input type="text" name="chargeback_case" id="chargeback_case" size="20"
        		value="<?php echo $chargeback_case;?>" />
		</td>
	</tr>
    <tr>
    	<td colspan="2">
    		<table style="width:100%">
    			<tr>
			    	<td id="btn1" style="width:50%; height:50px; text-align:center">
			    		<input type="button" name="cmdCustRev" id="cmdCustRev" 
			            value="Enter Chargeback" onclick="EnterChargeback()" />
			        </td>
			    	<td style="width:50%; height:50px; text-align:center">
			    		<input type="button" name="cmdCancel" id="cmdCancel" 
			            value="Cancel" onclick="SubmitIt('close')" />
			        </td>
    			</tr>
    			<tr id="emailrow">
    				<td colspan="2" style="text-align:center"><?php
    					$to = $data['rqstr']['name'] . " (Requestor";
    					if ($data['card']['email'] == $data['rqstr']['email']) {
    						$to .= " %26 Cardholder";
    					} elseif ($data['agent']['email'] == $data['rqstr']['email']) {
    						$to .= " %26 Agent";
    					}
    					$to .= ")<" . $data['rqstr']['email'] . ">";
    					$cc = '';
    					if (strlen($data['card']['email']) > 0
    					 && $data['card']['email'] != $data['rqstr']['email']) {
    						$cc = $data['card']['name'] . " (Cardholder)"
    							. "<" . $data['card']['email'] . ">";
    					}
    					if (strlen($data['agent']['email']) > 0
    					 && $data['agent']['email'] != $data['rqstr']['email']
    					 && $data['agent']['email'] != $data['card']['email']) {
    						if ($cc > '') $cc .= ";";
    						$cc .= $data['agent']['name'] . " (Agent)"
    							. "<" . $data['agent']['email'] . ">";
    					} ?>
    					<a id="emaillink" href="mailto: <?php 
    						echo $to . "?";
    						if ($cc > '') echo 'cc=' . $cc . "&";
    						echo str_replace(" ", "%20", "subject=Order Number " . $ord_number
    							. " - Credit Card Chargeback");
    						$body = '';
    						$conn = ConnectDB();
    						$sql = 'SELECT * FROM ' . $block_table
    							. ' WHERE cgbk_block = "Y"'
    							. ' ORDER BY cgbk_last, cgbk_first';
    						$qry = mysqli_query($conn, $sql);
    						if (!$qry) {
    							// ignore
    						} else {
    							$body = "&body=The following accounts are now blocked from "
    								. " using credit cards:%0D%0A";
    							while($row = mysqli_fetch_assoc($qry)) {
    								extract($row);
    								$n = trim($cgbk_first . ' ' . $cgbk_last);
    								if (strlen($n) > 11) $t = "%09";
    								else $t = "%09%09";
    								$body .= "&emsp;" . $n . $t . trim($cgbk_email) . "%0D%0A";
    							}
    							mysqli_free_result($qry);
    							echo str_replace(" ", "%20", $body);
    						} 
    						mysqli_close($conn); ?>
    						">Create Email</a>
    				</td>
    			</tr>
    		</table>
    	</td>
    </tr>
</table>

<p style="margin-bottom:5px">
	Related To:&ensp;
	<select name="type" id="type" onchange="SubmitIt()">
		<?php OptionsFromArray2($aryTypes, $type);?>
	</select>&emsp;Blocking:&ensp;
	<select name="list" id="list" onchange="SubmitIt()">
		<?php OptionsFromArray2($aryList, $list);?>
	</select>
</p>
<p style="margin-top:5px; margin-bottom:0px">
	Sort By:&ensp;
	<select name="sort1" id="sort1" onchange="SubmitIt()"><?php
		foreach ($arySort as $key => $value) {
			echo '<option value="'. $key . '"';
			if ($key == $sort1) echo ' selected';
			echo '>'. $key .'</option>';
		} ?>
	</select>
	&emsp;Then By:&ensp;
	<select name="sort2" id="sort2" onchange="SubmitIt()"><?php
		foreach ($arySort as $key => $value) {
			echo '<option value="'. $key . '"';
			if ($key == $sort2) echo ' selected';
			echo '>'. $key .'</option>';
		} ?>
	</select>
</p>

<table id="info" style="width:99%; border-style:none; border-spacing:2px; padding:0px; margin-top:25px">
	<tr>
		<td colspan="9" class="adiblue" style="vertical-align:top; padding-top:0px; padding-bottom:15px; 
			height:20px; font-size:80%; font-weight:bold">
			<?php 
				echo '<b>Total Related Users: ' . $totalrecs;
				if ($already > 0) echo '&emsp;Already Blocked: ' . $already;
				echo '&emsp;To Be Blocked: ' . $toblock . "&emsp;Won't Be Blocked: " . $noblock; 
				if ($cantbeblocked > 0) echo "&emsp;Can't Be Blocked: " . $cantbeblocked; ?>
		</td>
	</tr>
	<tr class="adiblue">
		<td colspan="3" style="font-size:70%; padding-bottom:10px">
			<a href="javascript: SubmitIt('uncheckall')">Uncheck All</a>&emsp;
			<a href="javascript: SubmitIt('checkall')">Check All</a>
		</td>
		<td colspan="3" style="font-size:70%; padding-bottom:10px">
			Rel: Actual (R)equestor, (C)ardholder, (A)gent
		</td>
		<td colspan="4" style="font-size:70%; padding-bottom:10px">
			Now = Currently Blocked
		</td>
	</tr>
	<tr>
		<th style="text-align:center; padding-left:5px; padding-right:5px"><b>Block</b></th>
    	<th style="text-align:center; padding-left:5px; padding-right:5px">Rel</th>
    	<th style="text-align:center; padding-left:5px; padding-right:5px">User</th>
    	<th style="text-align:center; padding-left:5px; padding-right:5px">Now</th>
    	<th>Name</th>
    	<th>Company</th>
    	<th style="text-align:center; padding-left:5px; padding-right:5px">State</th>
    	<th>Email</th>
    	<th>Phone 1</th>
    	<th>Phone 2</th>
    </tr>
<?php	// end of header row

$conn = ConnectDB();
$sql = "SELECT * FROM " . $block_table . " WHERE " . $aryFilter[$type]
	. ' AND ' . $aryFilter2[$list]
	. ' ORDER BY ' . $arySort[$sort1];
if ($sort2 != $sort1) $sql .= ", " . $arySort[$sort2];

$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("Failed when retrieving related people list:\n  Err: " .  mysqli_error($conn) 
		. '\n  SQL: ' . $sql . "\n");
	mysqli_close($conn);
	echo $sql . '<br>';
	die("Failed when retrieving related people list.  If problem persists, contact Bruce.");
}

if (mysqli_num_rows($qry) == 0) { ?>
	<tr>
		<td colspan="5" style="padding-top:20px; color:red; text-align:center">
			<b>No matches for your selections.</b>
		</td>
	</tr><?php
} else {
	$x = 0;
	while ($row = mysqli_fetch_assoc($qry)) { 
		extract($row); ?>		
		<tr>	    
	    	<td style="padding-right:5px; padding-left:5px; text-align:center">
	    		<input type="checkbox" name="<?php echo $cgbk_id;?>" id="<?php echo $cgbk_id;?>"
	    			<?php if ($cgbk_never_block == 'Y' || $cgbk_blocked_now == 'Y' || $cgbk_user == 'N') 
	    				echo "disabled ";?>
	    			onclick="ChangedCheck('<?php echo $cgbk_id;?>')" 
	    			<?php if ($cgbk_block == 'Y') echo ' checked';?> />
	    	</td>
		    <td style="padding-right:5px; padding-left:5px; text-align:center">
		    	<?php echo $cgbk_related_to;?>
		    </td>
	    	<td style="padding-right:5px; padding-left:5px; text-align:center">
	    		<?php if ($cgbk_user == 'Y') echo 'x'; else echo '&nbsp;';?>
	    	</td>
	    	<td style="padding-right:5px; padding-left:5px; text-align:center; color:red">
	    		<b><?php if ($cgbk_blocked_now == 'Y') echo 'Yes'; else echo '&nbsp;';?></b>
	    	</td>
		    <td><?php
		    	if ($sort1 == "First Name" || $sort2 == "First Name") {
		    		echo $cgbk_first . " " . $cgbk_last;
		    	} else {
		    		echo $cgbk_last . ", " . $cgbk_first;
		    	} ?>
		    </td> 
		    <td><?php echo $cgbk_company;?></td>
		    <td style="padding-right:5px; padding-left:5px; text-align:center">
		    	<?php echo $cgbk_state;?>
		    </td>
		    <td><?php echo $cgbk_email;?></td>
		    <td><?php echo $cgbk_phone1;?></td>
		    <td><?php echo $cgbk_phone2;?></td>
		</tr>
<?php
	} // end of read while
} // end of at least one record found

mysqli_free_result($qry);
mysqli_close($conn);

?>
	<tr>
		<td colspan="10" style="border-top: 2px rgb(#a00000) solid; padding-top:10px">
			<span><a href="#top">Top</a></span>
		</td>
	</tr>
</table>
</div>

<script type="text/javascript">
	var f = "<?php echo $focusID;?>";
	if (f.length > 0) document.getElementById(f).focus();
	
	var actn = "<?php echo $action;?>";
	if (actn == "done") {
		document.getElementById('emailrow').style.display = '';
		document.getElementById('emaillink').click();
		SubmitIt('close');
	}
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
