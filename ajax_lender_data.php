<?php session_start(); ?>

<?php

include_once("adiInclude.php");

$ord = $_GET['ord'];
$txt = '';
$connAJAX = ConnectDB();

$sql = "CALL GetLenderData(" . $ord . ", " . $_SESSION['sn_user_id'] . ")";
$qry = mysqli_query($connAJAX, $sql);
if (!$qry) {
	$txt = "JSON bad query: " . mysqli_error($connAJAX);
	
} elseif (mysqli_num_rows($qry) == 0) {
	$txt = "JSON invalid order ID: " . $ord;
	mysqli_free_result($qry);
	
} else {
	$row = mysqli_fetch_assoc($qry);
	foreach($row as $i => $v) {
		$txt .= ', "' . $i . '":"' . ReadPrep($v) . '"';
	}
	$txt = '{ ' . substr($txt, 2) . ' }';
	mysqli_free_result($qry);	
}
mysqli_close($connAJAX);

// To create a test file:


// For normal use.
echo $txt;	
session_write_close();
exit();
?>
