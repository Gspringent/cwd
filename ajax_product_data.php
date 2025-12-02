<?php session_start(); ?>

<?php

include_once("adiInclude.php");

$id = $_GET['id'];
$txt = '';
$txt = '';
$connAJAX = ConnectDB();

$sql = 'SELECT products.*, addendums.* FROM products '
	.	'LEFT JOIN addendums on prod_adden_id = addendums.adden_id '
	.	'WHERE prod_id = ' . $id;
$qry = mysqli_query($connAJAX, $sql);
if (!$qry) {
	$txt = 'JSON products query failed: ' . mysqli_error($connAJAX) . " SQL: " . $sql;
		
} elseif (mysqli_num_rows($qry) == 0) {
	$txt = "JSON invalid product ID: " . $id;
	mysqli_free_result($qry);
	
} else {
	$row = mysqli_fetch_assoc($qry);
	foreach($row as $i => $v) {
		if (is_null($v)) $v = "";
		if (($i == "prod_pages" || $i == "adden_pages") && $v == '') $v = 0;
		if (($i == "prod_adden_id" || $i == "adden_id") && $v == '') $v = -1;
		if ($i == "prod_id" || $i == "prod_adden_id" || $i == "prod_pages" ||
				$i == "adden_id" || $i == "adden_pages") {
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
