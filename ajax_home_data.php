<?php
include_once("adiInclude.php");

/*
	2017-08-04
		No session variables used, so removed start/close of session.
		No $sid or SessionLink.
*/

$id = $_GET['id'];
$txt = '';
$txt = '';
$connAJAX = ConnectDB();

$sql = 'SELECT home_id, home_house, home_street, home_unit, home_parcel_text, '
	.	'home_city, home_state, home_zip, home_owner_first, home_owner_last, '
	.	'home_blocked, home_insp_date, home_acct '
	.	'FROM homes '
	.	'WHERE home_id = ' . $id;

$qry = mysqli_query($connAJAX, $sql);

if (!$qry) {
	$txt = 'JSON homes query failed: ' . mysqli_error($connAJAX) . " SQL: " . $sql;
		
} elseif (mysqli_num_rows($qry) == 0) {
	$txt = "JSON invalid home ID: " . $id;
	mysqli_free_result($qry);
	
} else {
	$row = mysqli_fetch_assoc($qry);
	foreach($row as $i => $v) {
		if ($i == "home_id") {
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
