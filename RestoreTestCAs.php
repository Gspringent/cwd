<?php // demo/finfo_example.php

require_once("adiInclude.php");

// Copy all CA settings for test associations from selected db to test db.

$conn = ConnectDB();

$list = array(1074, 1075, 1275, 1412, 1413, 1414, 1415, 1416, 1417);

/*
// to copy from test_backup to test.
foreach($list as $ca) {
	echo $ca . ":<br>";
	for ($x = 1; $x < 10; $x++) {
		$sql = "REPLACE INTO aditest.ca" . $x 
			.	" SELECT * from aditest_backup.ca" . $x
			.	" WHERE aditest_backup.ca" . $x . ".ca_id = " . $ca;
		$qry = mysqli_query($conn, $sql);
		echo '&nbsp;&nbsp;CA' . $x . ": ";
		if (!$qry) {
			die(' Failed: ' . mysqli_error($conn));
		} else {
			echo ' Affected: ' . mysqli_affected_rows($conn);
		}
	} // end of for
	echo '<br><br>';
} // end of foreach
*/

// to copy from test to live
foreach($list as $ca) {
	echo $ca . ":<br>";
	for ($x = 1; $x < 10; $x++) {
		$sql = "REPLACE INTO adi.ca" . $x 
			.	" SELECT * from aditest.ca" . $x
			.	" WHERE aditest.ca" . $x . ".ca_id = " . $ca;
		$qry = mysqli_query($conn, $sql);
		echo '&nbsp;&nbsp;CA' . $x . ": ";
		if (!$qry) {
			die(' Failed: ' . mysqli_error($conn));
		} else {
			echo ' Affected: ' . mysqli_affected_rows($conn);
		}
	} // end of for
	echo '<br><br>';
} // end of foreach

mysqli_close($conn);

echo '<br><br>All done!';

?>