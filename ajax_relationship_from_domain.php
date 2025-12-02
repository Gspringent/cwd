<?php
include_once("adiInclude.php");

/*
	2021-05-10 - Created by Bruce from ajax_user_info.
	
	Routine validates that domain of the email passed is not a public domain and,
	  if so, searches for users with the same domain and/or phone number.
	If found, it returns a bar-delimited string containing the relationship with the largest
	  count for the matches and codes for blocked credit cards and blocked payment at closing.
	If no matches are found, it returns "Unknown|U|U".
	If a public domain, it returns "Public" and any codes found using the phone number.
*/

if (isset($_GET['eml'])) $eml = $_GET['eml'];
else $eml = '';
if (isset($_GET['phn'])) $phn = $_GET['phn'];
else $phn = '';
if (isset($_GET['caller'])) $caller = $_GET['caller'];
else $caller = "(unknown)";

$txt = '';
$dom = '';
$rel = '';
$cc  = '';
$esc = '';

if (strlen($eml) == 0 && strlen($phn) == 0) {
	$txt = 'JSON relationships from domain: Email and phone were blank.';
	trigger_error($txt . " Called by " . $caller); 
	echo $txt;
	exit();
}

if (strlen($eml) > 0) {
	// isolate the domain of the passed email
	// format of email should have been verified before calling.
	$pos = stripos($eml, "@");
	$dom = substr($eml, $pos+1);
}

if (strlen($phn) > 0) {
	// remove any extension.
	$phn = substr($phn, 0, 14);
}

$connAJAX = ConnectDB();

if (strlen($dom) > 0) {
	$sql = 'SELECT COUNT(*) FROM domains WHERE domain = "' . $dom . '"'
			. ' AND NOT domain_type = "A"';
	$qry = mysqli_query($connAJAX, $sql);
	if (!$qry) {
		// silent to user - if phone is there, only that will be used.
		trigger_error("Failed when querying for domain:\n  Error: " 
			. mysqli_error($connAJAX) . "\n  SQL: " . $sql . "\n");
	} else {
		$row = mysqli_fetch_row($qry);
		$cnt = $row[0];
		mysqli_free_result($qry);
		
		if ($cnt > 0) {
			// it is a public domain
			$dom = "";
			$rel = "Public";
		}
	}
}

if ($rel == "Public" && strlen($phn) == 0) {
	mysqli_close($connAJAX);	
	echo 'Public|U|U';
	exit();
}

// it was not a public domain and/or phone is there
$where = '';
if (strlen($dom) > 0) $where = 'user_email LIKE "%' . $dom . '" ';
if (strlen($phn) > 0) {
	if (strlen($where) > 0) $where .= "OR ";
	$where .= '(user_phone_pri LIKE "' . $phn . '%" OR user_phone_alt LIKE "' . $phn . '%") ';
}

// query for relationship
$sql = 'SELECT COUNT(user_relationship), user_relationship AS rel FROM users '
	.  'WHERE ' . $where 
	.  'GROUP BY user_relationship '
	.  'ORDER BY COUNT(user_relationship) DESC';
$qry = mysqli_query($connAJAX, $sql);

if (!$qry) {
	// silent to user
	trigger_error("Failed when querying for relationships:\n  Err: " 
		. mysqli_error($connAJAX) . "\n  SQL: " . $sql . "\nCalled by " . $caller);
	mysqli_close($connAJAX);
	echo 'JSON Query failed.';
	exit();
}
	
if (mysqli_num_rows($qry) == 0) {
	mysqli_close($connAJAX);
	echo 'Unknown|U|U';
	exit();
}

// use the relationship with the highest count
$row = mysqli_fetch_row($qry);
$rel = $row[1];
mysqli_free_result($qry);

// now get blocking flags
$sql = 'SELECT DISTINCT user_status AS status, user_esc_block AS escrow FROM users '
	.  'WHERE ' . $where;
$qry = mysqli_query($connAJAX, $sql);
if (!$qry) {
	$txt = 'JSON blocked query failed: ' . mysqli_error($connAJAX) . " SQL: " . $sql;
	trigger_error($txt); 
	mysqli_close($connAJAX);
	echo $rel . "|U|U";
	exit();
}
if (mysqli_num_rows($qry) == 0) {
	mysqli_free_result($qry);
	mysqli_close($connAJAX);
	echo $rel . "|U|U";
	exit();
}

$status = 'N';
$escrow = 'N';

while ($row = mysqli_fetch_row($qry)) {
	if ($row[0] == 'B') $status = 'Y';
	if ($row[1] == 'Y') $escrow = 'Y';
}
mysqli_free_result($qry);
mysqli_close($connAJAX);
echo $rel . "|" . $status . "|" . $escrow;
exit();
?>
