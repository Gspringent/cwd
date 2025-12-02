<?php
include_once("adiInclude.php");
SessionSet(false, "adiSystemMaintenance");

/*
	2022-12-09
		Don't try to remove session files from temp folder.
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
*/

function RemoveTempLenders()
{
	// For removing lender temp tables from database
	// Returns message with results.
	global $siteroot;
	if (stripos($siteroot, 'test') !== false) $db = 'aditest';
	else $db = 'adi';
	$cnt = 0;
	$conn = ConnectDB();
	$sql = "SELECT table_name FROM information_schema.tables "
		.	"WHERE table_schema='" . $db . "'"
		.	" AND table_name LIKE 'lender%'"
		.	" AND INSTR(table_name, '_') = 0";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = 'Query for temp lender tables failed: <br>&ensp;&ensp;' . mysqli_error($conn);
		mysqli_close($conn);
		return $txt;
	} else {
		while($row = mysqli_fetch_row($qry)) {
			$sql = "DROP TABLE " . $row[0];
			$qry2 = mysqli_query($conn, $sql);
			if (!$qry2) {
				$txt = 'Failed to remove table ' . $row[0] . '<br>&ensp;&ensp;Error: ' 
					. mysqli_error($conn) . '<br>&ensp;&ensp;SQL: ' . $sql;
				mysqli_free_result($qry);
				mysqli_close($conn);
				return $txt;	
			} else {
				$cnt++;
			}
		}
		mysqli_free_result($qry);
	}
	mysqli_close($conn);
	if ($cnt == 0) return "There were no temp lender tables to remove.";
	else return "Success! " . $cnt . " old tables removed.";
} // end of RemoveTempLenders()

function RemoveTempFiles($mypath='')
{
	// removes all files from the passed folder that are more than 1 day old.
	// returns number of files deleted or error message.
		
	if (strlen($mypath) == 0) return "No path passed to function RemoveTempFiles.";
	// for safety
	if (strpos($mypath, "/temp/") === false) return $mypath . " is not a temp folder.";
	
	if (!is_dir($mypath)) {
		clearstatcache();
		return $mypath . " is not a valid folder path.";
	}
	clearstatcache();
	
	$dels = 0;
	$mytime = strtotime(date('Y-m-d', time()));
	if ($handle = opendir($mypath)) {
		while (false !== ($file = readdir($handle))) {
			if ($file == "." || $file == "..") {
				// skip it
			} else {
				$myfile = $mypath . $file;
				$filetime = filemtime($myfile);
				$filetime = strtotime(date('Y-m-d', $filetime));
				if ($filetime < $mytime) {
					if (is_dir($myfile)) {
						clearstatcache();
						// delete the files in the folder
						$fldrfiles = scandir($myfile);
						foreach ($fldrfiles as $fldrfile) {
							if ($fldrfile == "." || $fldrfile == "..") {
								//skip
							} elseif (is_dir($myfile. "/" . $fldrfile)) {
								clearstatcache();
								$txt = $myfile . " has a subfolder. Couldn't delete."
									. '<br>' . $dels . " other files were deleted.";
								return $txt;
							} elseif (!unlink($myfile . "/" . $fldrfile)) {
								$txt = 'Could not delete ' . $myfile . "/" . $fldrfile
									. '<br>' . $dels . " other files were deleted.";
								return $txt;
							}
						} // end of foreach file in folder	
						if (!rmdir($myfile)) {
							$txt = 'Failed to remove folder ' . $myfile;
							return $txt;
						} else {
							$dels++;
						}
						// end of it was a folder
					} elseif (strpos($myfile, "sess_") !== false) {
						// session file - don't remove
					} elseif (unlink($myfile)) {
						$dels++;
					} else {
						$txt = 'Could not delete ' . $myfile
							. '<br>' . $dels . " other files were deleted.";
						return $txt;
					}
				} // end of it was at least 1 day old
				clearstatcache();
			} // end of not . or ..
			clearstatcache();
		} // end of while
		closedir($handle);
	} else {
		// couldn't open folder
		return 'Could not open folder ' . $mypath;
	} // end of selected drive is not available.
	return $dels;
} // end of RemoveTempFiles().

if ($_SESSION['sn_user_type'] != "System Admin") {
	die("You are not allowed to access this page.");
}

$action = NullPost('action');
$msg = '';
$lnk = '';

if ($action == "db_prep") {
	$action = '';
	$testdb = ConnectDB("test");
	
	// Associations
	for ($x = 1; $x < 10; $x++) {
		$sql = "REPLACE INTO adi.ca" . $x . " SELECT * FROM aditest.ca" . $x
			. " WHERE aditest.ca" . $x . ".ca_cam = 999";
		$qry = mysqli_query($testdb, $sql);
		if (!$qry) die("Update of ca" . $x . " failed.");
		echo mysqli_affected_rows($testdb)/2 . " ca" . $x . " updated.<br>";
	}
	
	// Documents
	$sql = "DROP TABLE IF EXISTS bstemp";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Failed to drop temp table for documents.");
	
	$sql = "CREATE TABLE bstemp AS SELECT * FROM documents WHERE doc_cam = 999";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Failed to create temp docs table.");
	
	$sql = "ALTER TABLE bstemp DROP doc_id";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Failed to restructure temp docs table.");
	
	$sql = "DELETE FROM adi.documents WHERE adi.documents.doc_cam = 999";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Deletion of live system documents failed.");
	echo mysqli_affected_rows($testdb) . " document records deleted.<br>";
	
	$sql = "INSERT INTO adi.documents SELECT '', aditest.bstemp.* FROM aditest.bstemp";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Insert of docs into live database failed.");
	echo mysqli_affected_rows($testdb) . " document records added.<br>";
	
	// Homes
	$sql = "DROP TABLE IF EXISTS bstemp";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Failed to drop temp table for homes.");
	
	$sql = "CREATE TABLE bstemp AS SELECT * FROM homes WHERE home_cam = 999";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Failed to create temp homes table.");
	
	$sql = "ALTER TABLE bstemp DROP home_id";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Failed to restructure temp homes table.");
	
	$sql = "DELETE FROM adi.homes WHERE adi.homes.home_cam = 999";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Deletion of live system homes failed.");
	echo mysqli_affected_rows($testdb) . " home records deleted.<br>";
	
	$sql = "INSERT INTO adi.homes SELECT '', aditest.bstemp.* FROM aditest.bstemp";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Insert of homes into live database failed.");
	echo mysqli_affected_rows($testdb) . " home records added.<br>";
	
	// Products
	$sql = "DROP TABLE IF EXISTS bstemp";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Failed to drop temp table for products.");
	
	$sql = "CREATE TABLE bstemp AS SELECT * FROM products WHERE prod_cam = 999";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Failed to create temp products table.");
	
	$sql = "ALTER TABLE bstemp DROP prod_id";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Failed to restructure temp products table.");
	
	$sql = "DELETE FROM adi.products WHERE adi.products.prod_cam = 999";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Deletion of live system products failed.");
	echo mysqli_affected_rows($testdb) . " products records deleted.<br>";
	
	$sql = "INSERT INTO adi.products SELECT '', aditest.bstemp.* FROM aditest.bstemp";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Insert of products into live database failed.");
	echo mysqli_affected_rows($testdb) . " products records added.<br>";
	
	// Chargebacks
	$sql = "DELETE adi.chargebacks FROM adi.chargebacks "
		.	"INNER JOIN adi.orders ON cgbk_ord = ord_id "
		.	"WHERE ord_cam = 999";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) {
		echo mysqli_error($testdb) . '<br>';
		die("Deletion of live database chargebacks failed.");
	}
	echo mysqli_affected_rows($testdb) . " chargeback records deleted.<br>";
	
	// Deliveries
	$sql = "DELETE adi.deliveries FROM adi.deliveries "
		.	"INNER JOIN orders ON del_ord = ord_id "
		.	"WHERE ord_cam = 999";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Deletion of live database history failed.");
	echo mysqli_affected_rows($testdb) . " history records deleted.<br>";
	
	// Lender Answers
	$sql = "DELETE adi.lender_answers FROM adi.lender_answers "
		.	"INNER JOIN adi.orders ON ansr_ord = ord_id "
		.	"WHERE ord_cam = 999";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Deletion of live database lender answers failed.");
	echo mysqli_affected_rows($testdb) . " lender answer records deleted.<br>";
	
	// Lender HUD data
	$sql = "DELETE adi.lender_hud_data FROM adi.lender_hud_data "
		.	"INNER JOIN adi.orders ON HUD_ord = ord_id "
		.	"WHERE ord_cam = 999";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Deletion of live database lender HUD data failed.");
	echo mysqli_affected_rows($testdb) . " lender HUD data records deleted.<br>";
	
	// Lender Uploads
	$sql = "DELETE adi.lender_uploads FROM adi.lender_uploads "
		.	"INNER JOIN adi.orders ON uploads_ord = ord_id "
		.	"WHERE ord_cam = 999";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Deletion of live database lender uploads failed.");
	echo mysqli_affected_rows($testdb) . " lender uploads records deleted.<br>";
	
	// Misc Docs
	$sql = "DELETE adi.misc_forms FROM adi.misc_forms "
		.	"INNER JOIN adi.orders ON misc_ord_id = ord_id "
		.	"WHERE ord_cam = 999";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Deletion of live database misc forms failed.");
	echo mysqli_affected_rows($testdb) . " misc forms records deleted.<br>";
	
	// Orders History
	$sql = "DELETE adi.orders_history FROM adi.orders_history "
		.	"INNER JOIN adi.orders ON hist_ord_id = ord_id "
		.	"WHERE ord_cam = 999";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Deletion of live database history failed.");
	echo mysqli_affected_rows($testdb) . " history records deleted.<br>";
		
	// pfp data
	$sql = "DELETE adi.pfp_data FROM adi.pfp_data "
		.	"INNER JOIN adi.orders ON pfp_ord = ord_id "
		.	"WHERE ord_cam = 999";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Deletion of live pfp data failed.");
	echo mysqli_affected_rows($testdb) . " pfp_data records deleted.<br>";
	
	// Orders
	$sql = "DELETE FROM adi.orders WHERE ord_cam = 999";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Deletion of live database orders failed.");
	echo mysqli_affected_rows($testdb) . " orders records deleted.<br>";
	
	// Discounts
	$sql = "DELETE FROM adi.discounts WHERE dis_cam = 999";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Deletion of live database discount recs failed.");
	echo mysqli_affected_rows($testdb) . " discount records deleted.<br>";
	
	// Emails
	$sql = "DELETE FROM adi.emails WHERE email_cam = 999";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Deletion of live database emails failed.");
	echo mysqli_affected_rows($testdb) . " email records deleted.<br>";
	
	// Inspections
	$sql = "DELETE FROM adi.inspections WHERE insp_cam = 999";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Deletion of live database inspections failed.");
	echo mysqli_affected_rows($testdb) . " inspection records deleted.<br>";
	
	// Stats
	$sql = "DELETE FROM adi.orders_stats WHERE stats_cam = 999";
	$qry = mysqli_query($testdb, $sql);
	if (!$qry) die("Deletion of live database stats failed.");
	echo mysqli_affected_rows($testdb) . " stats records deleted.<br>";
	
	// Lender Forms & Questions under development
	// This saves the test database tables for copying back to aditest
	//	after the live database copy has been done.
	$a = array("forms", "formats", "questions");
	foreach ($a as $t) {
		$sql = "DROP TABLE IF EXISTS adi.test_db_lender_" . $t;
		$qry = mysqli_query($testdb, $sql);
		if (!$qry) die("Failed when dropping old test_db_lender_" . $t);
		
		$sql = "CREATE TABLE adi.test_db_lender_" . $t . " LIKE aditest.lender_" . $t; 	
		$qry = mysqli_query($testdb, $sql);
		if (!$qry) die("Failed when creating test_db_lender_" . $t);
		
		$sql = "INSERT INTO adi.test_db_lender_" . $t . " SELECT * FROM aditest.lender_" . $t; 	
		$qry = mysqli_query($testdb, $sql);
		if (!$qry) {
			echo mysqli_error($testdb) . '<br>' . $sql . '<br>';
			die("Failed when inserting recs into test_db_lender_" . $t);
		}
	}
	$msg = "Prep completed successfully. Now:<br>"
		.  "&emsp;1. Drop database aditest.<br>"
		.  "&emsp;2. Copy database adi to aditest.<br>"
		.  "&emsp;3. Copy adi.test_db_lender_forms, formats & questions to aditest.lender_forms, formats & questions.";
	
	mysqli_close($testdb);
	
} // end of db_prep

if ($action == "orders_temp") {
	$action = '';
	$conn = ConnectDB();
	$sql = "DELETE FROM orders_temp WHERE DATEDIFF(NOW(), ord_last_update) > 7";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$msg = "Query to remove old orders_temp records failed:<br>"
			. "  Error: " . mysqli_error($conn) . "<br>  SQL: " . $sql;
	} else {
		$dels = mysqli_affected_rows($conn);
		if ($dels == 0) $msg = "There were no unfinished orders more than 7 days old.";
		else $msg = "Deleted " . $dels . " old unfinished orders.";
	}
	mysqli_close($conn);
}

if ($action == "temps" || $action == "all") {
	// server root
	$x = RemoveTempFiles("D:/temp/");
	if (is_numeric($x)) {
		if ($x == 0) $msg .= "There were no server temp files that needed removing.<br>";
		else $msg .= "Removed " . $x . " files from server temp folder.<br>";
	} else {
		$msg .= $x . '<br>';
	}
	
	// site root
	$x = RemoveTempFiles($siteroot . "/temp/");
	if (is_numeric($x)) {
		if ($x == 0) $msg .= "There were no site root temp files that needed removing.<br>";
		else $msg .= "Removed " . $x . " files from site temp folder.<br>";
	} else {
		$msg .= $x . '<br>';
	}
	
	$x = RemoveTempFiles($siteroot . "/software/temp/");
	if (is_numeric($x)) {
		if ($x == 0) $msg .= "There were no site software temp files that needed removing.<br>";
		else $msg .= "Removed " . $x . " files from site software temp folder.<br>";
	} else {
		$msg .= $x . '<br>';
	}
	
	if ($action == "temps") $action = '';
}

if ($action == "lenders" || $action == "all") {
	$msg .= RemoveTempLenders();
	if ($action == "lenders") $action = '';
}

if ($action == "all") $action = '';

if ($action == "archive") {
	$lnk = 'adiArchive.php';
	$action = 'goto';
}

if (strlen($msg) > 0) {
	$msg = "<br><br><span class='adiblue' style='font-size:110%'><b>Results:</b></span>"
		. '<p style="margin-left:20px; margin-top:2px">' . $msg . '</p>';
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1">
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">



<meta content="text/html; charset=utf-8" http-equiv="Content-Type">
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Cache-control" content="no-cache">

<title>System Maintenance</title>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">
<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";

if (actn == "goto" && lnk > '') window.location.replace(lnk);

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	document.adiSystemMaintenance.submit();
}
</script>

</head>
<body>
<div class="container">
<form name="adiSystemMaintenance" action="adiSystemMaintenance.php" method="post">

<?php PageHeader('System Maintenance'); ?>

<input type="hidden" name="action" id="action" value="<?php echo $action;?>" />

<br><span class="bigblue">Choose Function:</span>
<span style="float:right"><a href="adiMain.php">Main Menu</a></span>

<table style="border-style:none; margin-left:20px">
	<tr><td style="text-align:center; padding-top:10px">
		<input type="button" style="font-weight:bold" value="Remove Temp Files"
			onclick="SubmitIt('temps')" />
	</td></tr>
	<tr><td style="text-align:center; padding-top:10px">
		<input type="button" style="font-weight:bold" value="Remove Lender Temps" 
			onclick="SubmitIt('lenders')" />
	</td></tr>
	<tr><td style="text-align:center; padding-top:10px">
		<input type="button" style="font-weight:bold" value="Remove Unfinished New Orders" 
			onclick="SubmitIt('orders_temp')" />
	</td></tr>
	<tr><td style="text-align:center; padding-top:10px">
		<input type="button" style="font-weight:bold" value="Prep for DB Backup" 
			onclick="SubmitIt('db_prep')" />
	</td></tr>
	<tr><td style="text-align:center; padding-top:10px">
		<input type="button" style="font-weight:bold" value="Archive Old Files"
			onclick="SubmitIt('archive')" />
	</td></tr>
</table>

<?php echo $msg;?>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
