<?php
include_once("adiInclude.php");

/*
	2021-04-26 - Added ability to search by phone number.
*/

if (isset($_GET['id'])) $id = $_GET['id'];
else $id = -1;
if (isset($_GET['eml'])) $eml = $_GET['eml'];
else $eml = '';
if (isset($_GET['phn'])) $phn = $_GET['phn'];
else $phn = '';

$txt = '';
$connAJAX = ConnectDB();

if ($id > 0) {
	$sql = 'SELECT * FROM users WHERE user_id = ' . $id;
} elseif (strlen($eml) > 0) {
	$sql = 'SELECT * FROM users WHERE user_email = "' . $eml . '"';
} elseif (strlen($phn) > 0) {
	$sql = 'SELECT * FROM users WHERE user_phone_pri LIKE "' . $phn . '%"'
		.	'OR user_phone_alt LIKE "' . $phn . '%" '
		.	'ORDER BY user_last_login DESC, user_id DESC';
} else {
	$sql = '';
}

if ($sql == '') {
	$txt = 'JSON users: Missing required parameter.';
	trigger_error($txt . " Email and phone were blank and User ID < 1."); 
	echo $txt;
	exit();
}

$qry = mysqli_query($connAJAX, $sql);

if (!$qry) {
	$txt = 'JSON users query failed: ' . mysqli_error($connAJAX) . " SQL: " . $sql;
	trigger_error($txt); 
		
} elseif (mysqli_num_rows($qry) == 0) {
	$txt = "JSON users query: No record returned for ";
	if ($id > 0) $txt .= "user ID " . $id . ".";
	elseif (strlen($eml) > 0) $txt .= "email " . $eml . ".";
	else $txt .= "phone " . $phn . ".";
	mysqli_free_result($qry);
	
} else {
	// There may be multiple matches for the phone number search.
	// The person last logging in will be used.
	$row = mysqli_fetch_assoc($qry);
	$row = ReadPrep($row);
	foreach($row as $i => $v) {
		if ($i == "user_id" || $i == "user_cam" || $i == "user_country" || $i == "user_via") {
			$txt .= ', "' . $i . '":' . $v . '';
		} else {
			$txt .= ', "' . $i . '":"' . $v . '"';
		}
	}
	$txt = '{ ' . substr($txt, 2) . ' }';
	
	mysqli_free_result($qry);	
}
mysqli_close($connAJAX);
echo $txt;	
exit();
?>
