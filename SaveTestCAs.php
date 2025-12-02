<?php // demo/finfo_example.php

require_once("adiInclude.php");

/*
	2017-09-07
		Removed all logic relating to table nc_realtors. It is no longer used.
*/

$action = NullPost('action');

$action = 'droplenders';

if ($action == 'droplenders') {
	echo 'Removing Lender Fields working tables...<br>';
	$a = array();
	
	$conn = ConnectDB();
	$sql = "USE `adi`";
	$qry = mysqli_query($conn, $sql);
	
	$sql =	"SHOW TABLES";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = mysqli_error($conn);
		mysqli_close($conn);
		die('Listing of tables failed: ' . $txt . '<br>' . $sql);
	}
	if (mysqli_num_rows($qry) == 0) {
		mysqli_free_result($qry);
		mysqli_close($conn); 
		die("No tables.");
	}
	while ($row = mysqli_fetch_row($qry)) {
		$tbl = $row[0];
		if (substr($tbl, 0, 6) == 'lender' && substr($tbl, 0, 7) != 'lender_') {
			$a[] = $tbl;
		}
	}
	mysqli_free_result($qry);
	
	if (count($a) == 0) {
		echo 'No working tables to be removed.<br>';
	} else {
		echo 'Tables removed:';
		foreach($a as $tbl) {
			$sql = 'DROP TABLE `' . $tbl . '`';
			$qry = mysqli_query($conn, $sql);
			if (!$qry) echo '<br>Could not drop table ' . $tbl;
			else echo '<br>&nbsp;&nbsp;' . $tbl;
		}
	}
	mysqli_close($conn);
	$action = 'savelenderforms';
}

if ($action == 'savelenderforms') {
	// saves the lender_forms, lender_formats, and lender_questions
	//	tables from the test database to the live database.
	echo 'Saving lender forms info in test database to live database...';
	
	$conn = ConnectDB();
	$a = array('lender_forms', 'lender_formats', 'lender_questions');
	foreach ($a as $tbl) {
		$tst = 'test_db_' . $tbl;
		echo '<br>&nbsp;&nbsp;' . $tbl;
		
		$sql = 'DROP TABLE IF EXISTS adi.' . $tst;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			mysqli_close($conn);
			die('Could not drop ' . $tst);
		}
		
		$sql = 'CREATE TABLE adi.' . $tst . ' LIKE ' . $tbl; 
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			mysqli_close($conn);
			die('Could not create ' . $tst);
		}
		
		$sql = 'INSERT adi.' . $tst .  ' SELECT * FROM aditest.' . $tbl;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			mysqli_close($conn);
			die('Could not add info in ' . $tbl . ' to ' . $tst);
		}
	}
	mysqli_close($conn);
	$action = 'copytestassns';
}

if ($action == 'copytestassns') {
	// Copy all CA settings for test associations from aditest to adi.

	$conn = ConnectDB();

	$list = array(1074, 1075, 1275, 1412, 1413, 1414, 1415, 1416, 1417);

	echo 'Copying TST associations in test database to live database...<br><br>';
	
// to copy from test to live
	foreach($list as $ca) {
		echo $ca . ":<br>";
		// cax tables.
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
			echo '<br>';
		} // end of for
				
		// PA data
		$sql = "REPLACE INTO adi.pa_data" 
			.	" SELECT * from aditest.pa_data"
			.	" WHERE aditest.pa_data.ca_id = " . $ca;
		$qry = mysqli_query($conn, $sql);
		echo '&nbsp;&nbsp;PA Data: ';
		if (!$qry) {
			die(' Failed: ' . mysqli_error($conn));
		} else {
			echo ' Affected: ' . mysqli_affected_rows($conn);
		}
		echo '<br>';
		
		// Phases info
		$sql = "REPLACE INTO adi.phases" 
			.	" SELECT * from aditest.phases"
			.	" WHERE aditest.phases.phase_ca = " . $ca;
		$qry = mysqli_query($conn, $sql);
		echo '&nbsp;&nbsp;Phases: ';
		if (!$qry) {
			die(' Failed: ' . mysqli_error($conn));
		} else {
			echo ' Affected: ' . mysqli_affected_rows($conn);
		}
		echo '<br>';
		
		// Special pricing
		$sql = "REPLACE INTO adi.special_pricing" 
			.	" SELECT * from aditest.special_pricing"
			.	" WHERE aditest.special_pricing.spcl_ca = " . $ca;
		$qry = mysqli_query($conn, $sql);
		echo '&nbsp;&nbsp;Special Pricing: ';
		if (!$qry) {
			die(' Failed: ' . mysqli_error($conn));
		} else {
			echo ' Affected: ' . mysqli_affected_rows($conn);
		}
		echo '<br>';
	} // end of foreach
	
	mysqli_close($conn);

	echo '<br><br>All done!'
		. '<br>You may now drop the test database then copy live to test.'
		. '<br>When complete, restore the "test_db_" tables to their counterparts'
		. ' in the test database.';
}

?>