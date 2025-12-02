<?php
include_once("adiInclude.php");
include_once("adiIncludeIns.php");
SessionSet(false, "adiAdminUtilities");

/*
	2024-08-08 - Replaced ADI emails with new one.
*/		

// Navigation.
PagePut("adiAdminUtilities.php");

// Get session vars.
$weekends = 0;
$blanks = 0;
$un		= $_SESSION['sn_user_id'];
$ut 	= $_SESSION['sn_user_type'];
$err 	= '';
$msg 	= '';
$lnk 	= '';
$cam_name 	= '';
$cam_alias 	= '';
$action 	= NullPost('action');
$missingDocsCk = CheckBoxPost('missingDocsCk');

if ($ut != "System Admin") {
	SessionKill("adiAdminUtilities");
	header("location: adiSessionExpired.php?why=unauthorized&caller=AdminUtilities");
	trigger_error("Redirect failed.");
	$txt = '<span style="color:red; font-size:120%; font-weight:bold">'
		. 'Redirect Failed<br></span><br>'
		. 'Please report this error by clicking '
		. '<a href="mailto: support@resaledocpro.com?subject=Redirect%20Failed: '
		. 'AdminUtilities - ' . date('Y-m-d H:i:s', time()) . '">here</a>. '
		. 'If you would like us to contact you, include your name and phone.';
	die($txt);
}

if ($action == "cancel") {
	$lnk = PagePop();
	$action = "goto";
}

if ($action == 'duedates') {
	$conn = ConnectDB();
	$sql = 'SELECT ord_number, ord_due_date FROM orders '
		. 'WHERE ord_due_date IS NOT NULL'
		. ' AND (DAYOFWEEK(ord_due_date) = 1 OR DAYOFWEEK(ord_due_date) = 7'
		. "  OR ord_due_date = '2021-12-24' OR ord_due_date = '2021-12-31')"
		. ' AND NOT ord_status = "Delivered" AND NOT ord_status = "Cancelled" '
		. 'ORDER BY ord_number';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Due Date query failed:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n");
		mysqli_close($conn);
		die('Due date query failed');
	}
	$weekends = mysqli_num_rows($qry);
	if ($weekends == 0) {
		echo '<br><br>No weekend dates found.';
	} else {
		echo '<br><br><b>Weekend Dates Found!</b>';
		while($row = mysqli_fetch_row($qry)) {
			echo '<br>&emsp;' . $row[0] . '&emsp;' . date('l', strtotime($row[1]));
		}
	}
	mysqli_free_result($qry);
	
	$sql = 'SELECT ord_number, ord_due_date, ord_status FROM orders '
		. "WHERE (ord_due_date IS NULL OR ord_due_date = '0000-00-00')"
		. ' AND (ord_status = "New" OR ord_status = "Submitted" OR ord_status = "Approved") '
		. 'ORDER BY ord_number';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Null/zero Due Date query failed:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n");
		mysqli_close($conn);
		die('Null/zero due date query failed');
	}
	$blanks = mysqli_num_rows($qry);
	if ($blanks == 0) {
		echo '<br><br>No null/zero dates found.';
	} else {
		echo '<br><br><b>Null/Zero Dates Found!</b>';
		while($row = mysqli_fetch_row($qry)) {
			$txt = '<br>&emsp;' . $row[0] . '&emsp;';
			if ($row[1] == '0000-00-00') $txt .= 'Zero';
			else $txt .= 'Null';
			$txt .= '&emsp;' . $row[2];
			echo $txt;
		}
		echo '<br><br>';
	}
	mysqli_free_result($qry);
	mysqli_close($conn);
}
if ($weekends > 0) {	
	echo '&emsp;<a href="javascript: SubmitIt(' . "'fixdates'" . ')">Fix Bad Orders</a><br><br>';
}

if ($action == 'fixdates') {
	$conn = ConnectDB();
	$sql = 'UPDATE orders SET ord_due_date = DATE_ADD(ord_due_date, INTERVAL 2 DAY) '
		.	'WHERE ord_due_date IS NOT NULL'
		.	' AND DAYOFWEEK(ord_due_date) = 7'
		.	' AND NOT ord_status = "Delivered"'
		.	' AND NOT ord_status = "Cancelled"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) die("<br>Saturday update failed!");
	echo '<br>' . mysqli_affected_rows($conn) . ' Saturday records fixed.';
	
	$sql = 'UPDATE orders SET ord_due_date = DATE_ADD(ord_due_date, INTERVAL 1 DAY) '
		.	'WHERE ord_due_date IS NOT NULL'
		.	' AND DAYOFWEEK(ord_due_date) = 1'
		.	' AND NOT ord_status = "Delivered"'
		.	' AND NOT ord_status = "Cancelled"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) die("<br>Sunday update failed!");
	echo '<br>' . mysqli_affected_rows($conn) . ' Sunday records fixed.';
	
	$sql = 'UPDATE orders SET ord_due_date = '
		.	"IF(ord_cam = 6, '2022-01-03', '2021-12-27') "
		.	'WHERE ord_due_date IS NOT NULL'
		.	" AND ord_due_date = '2021-12-24'"
		.	' AND NOT ord_status = "Delivered"'
		.	' AND NOT ord_status = "Cancelled"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) die("<br>Christmas Eve update failed!");
	echo '<br>' . mysqli_affected_rows($conn) . ' Christmas Eve records fixed.';
	
	mysqli_close($conn);
}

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



<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta http-equiv="Expires" content="0">
<meta http-equiv="Cache-control" content="no-cache">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">

<title>Admin Utilities</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>
<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";

if (lnk > '' && actn == "goto") window.location.replace(lnk);

var msg = "<?php echo $msg;?>";
if (msg > '') alert(msg);

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	document.adiAdminUtilities.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>
<body>
<div class="container">

<form enctype="multipart/form-data" name="adiAdminUtilities" action="adiAdminUtilities.php" method="post">

<?php
	PageHeader('Admin Utilities');
	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));		
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: window.location.replace(' 
			. "'adiMain.php'" .	')">Main Menu</a>';
		die($err);
	} 
?>

<input type="hidden" name="action" id="action" value="<?php echo $action;?>"  />

<p style="text-align:right; margin-right:10px; margin-bottom:0px">
	<a href="javascript: SubmitIt('cancel')">Back</a><br>
	<a href="javascript: SubmitIt('')">Clear Result</a>
</p>
<div id="selection" style="margin-bottom:20px; margin-left:10px">
	<table>
	    <tr>
			<td style="height:36px; vertical-align:top; font-size:large; color:rgb(#a00000)"><b>What do you want to do?</b></td>
		</tr>
		<tr>
			<td colspan="2" style="padding-left:20px; padding-bottom:10px">
				<a href="eUnify.php">Run CWD eUnify Update</a>
			</td>
		</tr>
		<tr>
			<td colspan="2" style="padding-left:20px; padding-bottom:10px">
				<a href="eUnifyTransactions.php">eUnify Transactions</a>
			</td>
		</tr>
		<tr>
			<td colspan="2" style="padding-left:20px; padding-bottom:10px">
				<a href="javascript: SubmitIt('duedates')">Check Due Dates</a>
			</td>
		</tr>
	    <tr>
			<td style="padding-left:20px">
				<a href="javascript: SubmitIt('Missing Docs')"<?php 
					if (stripos($siteroot, "test") !== false) echo ' style="pointer-events:none"';?>
				>List Missing Documents</a>
			</td>
			<td>
				<input type="checkbox" name="missingDocsCk" id="missingDocsCk" <?php
					if ($missingDocsCk == 'Y') echo 'checked';?> />Show Full Path
			</td><?php
			
		if (stripos($siteroot, "test") !== false) { ?>
			<td style="padding-left:25px; color:red">
				This report is disabled in the test system.
			</td><?php
		} ?>
	    </tr>
	</table>
</div>
<?php

$conn = ConnectDB();

if ($action == "Missing Docs") { ?>
	<div style="margin-left:5px">
		<p class="medblue" style="margin-top:5px">Missing Documents</p><?php
		
	$sql = 'SELECT cam_code, ca_id, ca_alias, doc_id, doc_cam, doc_name, doc_file, doc_uploaded '
		.	'FROM documents '
		.	'INNER JOIN cam ON doc_cam = cam_id '
		.	'INNER JOIN ca1 ON doc_ca = ca_id '
		.	'WHERE cam_active = "Y" AND ca_active = "Y" ';
	if ($missingDocsCk == 'Y') $sql .= 'ORDER BY cam_code, ca_id';
	else $sql .= 'ORDER BY cam_code, ca_alias, doc_name';
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Query for Missing Docs failed: " . mysqli_error($conn) . ' SQL: ' . $sql);
		mysqli_close($conn);
		die("Query for missing documents failed.");
	} 
	if (mysqli_num_rows($qry) == 0) { ?>
		<p class="warningmed" style="margin-left:20px">
			No association/document records returned!
		</p><?php
	} else { ?>
		<table class="main" style="width:auto; margin-left:20px">
			<tr>
				<th>CAM</th>
				<th style="text-align:right; padding-right:4px; width:35px">CA ID</th><?php
				
			if ($missingDocsCk != 'Y') { ?>
				<th>Association</th>
				<th>Name</th><?php
			} else { ?>
				<th>Uploaded</th><?php
			} ?>
				<th>File<?php
					if ($missingDocsCk != 'Y') { ?>
						<span style="font-size:80%; padding-left:30px">
						If blank, no file has been uploaded.</span><?php
					} ?>
				</th>
			</tr><?php
		$num = 0;
		while ($row = mysqli_fetch_assoc($qry)) { 
			extract($row);
			$path = $siteroot . "/clients/" . $cam_code . "/" . $ca_id . "/cadocs/" . $doc_file;
			if ($missingDocsCk == 'Y' && !$doc_file > '') {
				$docthere = true; // will not print
			} elseif ($doc_file > '') {
				$docthere = is_file($path);
				clearstatcache();
			} else {
				$docthere = false;
			}
			if (!$docthere) {
				$num++; ?>
				<tr>
					<td><?php echo $cam_code;?></td>
					<td style="text-align:right; padding-right:4px"><?php echo $ca_id;?></td><?php
				if ($missingDocsCk == 'Y') { ?>
					<td><?php if (GoodDate($doc_uploaded)) echo date('Y-m-d', strtotime($doc_uploaded));?></td>
					<td><?php echo $path;?></td><?php
				} else { ?>
					<td><?php echo $ca_alias;?></td>
					<td><?php echo $doc_name;?></td>
					<td><?php echo $doc_file;?></td><?php
				} ?>
				</tr><?php
			} // end doc not there
		} // end of while
		mysqli_free_result($qry);?>
	
		</table>
		<p class="adiblue" style="margin-top:10px; font-weight:bold"><?php
			echo number_format($num, 0) . " Missing Documents";?>
		</p><?php
	} // end of else records returned	?> 
	</div><?php

} // end of Missing Docs
		
mysqli_close($conn);

if ($action > '') { ?>
	<p style="text-align:center">
		<input type="button" value="Clear Results" onclick="SubmitIt('')" />
	</p><?php
} ?>

<script type="text/javascript">
	if (document.getElementById('action').value > '') {
		document.getElementById('selection').style.display = "none";
		document.getElementById('action').value = '';
	}
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
