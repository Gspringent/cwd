<?php session_start(); ?>

<?php

include_once("adiInclude.php");

$id = $_GET['id'];
$txt = '';
$txt = '';
$connAJAX = ConnectDB();

$sql = 'SELECT * FROM lender_forms '
	.	'WHERE lender_id = ' . $id;
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	$txt = 'JSON lender forms query failed: ' . mysqli_error($connAJAX) . " SQL: " . $sql;
		
} elseif (mysqli_num_rows($qry) == 0) {
	$txt = "JSON invalid lender form ID: " . $id;
	mysqli_free_result($qry);
	
} else {
	$row = mysqli_fetch_assoc($qry);
	foreach($row as $i => $v) {
		if (is_null($v)) $v = "";
		if ($i == "lender_pages" && $v == '') $v = 0;
		if ($i == "lender_id" || $i == "lender_pages") {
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
session_write_close();
exit();
?>
