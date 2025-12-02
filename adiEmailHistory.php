<?php
include_once("adiInclude.php");
SessionSet(false, "adiEmailHistory");

/*
	Displays list of system emails sent for a specific job.  Clicking link displays the email
	in a new window.
	
	2022-11-29
		Initialize undefined variables.
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2021-02-10
		Differentiated between missing and archived emails.
	2020-09-23
		Get camname from cam table versus session. This should prevent errors from being posted
		  when user emails are requested.
	2020-03-05
		Search for user emails by user_id as well as by email address. (Order and history IDs are
		  now above value of user_id.)
		Added order ID to list if not user emails and called by Order Info.
	2017-08-02
		Removed SID field. Now provided by global.
	2017-07-31
		Added hidden field for SID.
	2017-04-13
		Display "(archived)", instead of link, if email file is not found.
	2017-03-21
		Bruce checked for PHP 7 changes.  None needed.
	2016-02-24
		New session handler.
	2015-08-25
		Improved alignment of headings/data.
	2015-06-24
		Session write close.
	2015-03-06 00:03:42
		Processed by HTML_to_CSS.
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("Email History: Restricted access.");

$ut 		= $_SESSION['sn_user_type'];
$cam 		= $_SESSION['sn_client'];
$camname 	= '';
$uid		= $_SESSION['sn_user_id'];
$err		= '';

if ($ut == "Public User" || $ut == "Insurance Agent") {
	die("You are not allowed to view this page.");
}

$show = NullPost('show', "All");

if (isset($_GET['ord'])) $ord = $_GET['ord'];
else $ord = NullPost('ord', -1);

if (isset($_GET['usr'])) $usr = $_GET['usr'];
else $usr = NullPost('usr', -1);
if ($usr > -1) $show = NullPost('show', "User");

if ($ord == -1 && $usr == -1) $err = "Sorry, no order ID or user ID.  Can't show the emails.";

// Navigation.  None required.  Displayed as pop-up.
// No POST.
// Initialize.
$ord_number = '';
$ord_archive_file = '';
$camname = '';
$user_email = '';

$conn = ConnectDB();

// if retrieving emails for orders, get the order number for the order ID.
if ($err == '' && $ord > 0) {
	$sql = "SELECT orders.ord_number, orders.ord_archive_file, "
		.	"orders.ord_ca, cam.cam_code, cam.cam_name AS camname "
		. 	"FROM orders INNER JOIN cam on ord_cam = cam_id "
		.	"WHERE ord_id = " . $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when retrieving order info.  If problem persists, contact Tech Support.";
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No order info found.  If problem persists, contact Tech Support.";
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_assoc($qry);
		ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
	}
}

// If retrieving emails for a user, get the user's email address.
if ($err == '' && $usr > 0) {
	$sql = "SELECT user_email FROM users "
		.	"WHERE user_id = " . $usr;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when retrieving user info.  If problem persists, contact Tech Support.";
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No user with that ID found.  If problem persists, contact Tech Support.";
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
	}
}

$camname = HTMLPrep($camname);

mysqli_close($conn);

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



<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW" />
<meta http-equiv="Cache-control" content="no-cache">

<title>Emails</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

	var err = "<?php echo $err;?>";
	if (err > '') {
		alert(err);
		window.close();
	}
</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
td
{ 
	border:none;
	font-family:Verdana, Geneva, sans-serif;
	font-size:13px
}
th 
{
	background-color:rgb(#a00000);
	color:#FFF; 
	font-size:smaller;
	font-weight:bold;
	height:20px
}
</style>

</head>
<body>
<div class="container">
<form name="adiEmailHistory" action="adiEmailHistory.php" method="post">

<input type="hidden" name="ord" id="ord" value="<?php echo $ord;?>"  />
<input type="hidden" name="usr" id="usr" value="<?php echo $usr;?>"  />

<?php
	if ($ord > 0) $txt = "Order Emails";
	else $txt = "User Emails"; 
	PageHeader($txt, "N");
?>

<table id="emails" style="border-style:none; border-spacing:0px; padding:0px; margin-left:auto; margin-right:auto; margin-top:10px"><?php
	
if ($ord > 0) { ?>
    <tr><td colspan="6" style="text-align:left">Order:&nbsp;&nbsp;<b><?php echo $ord_number;?></b></td></tr><?php
} else { ?>
	<tr>
    	<td colspan="6" style="text-align: left">Show:&nbsp;&nbsp;
        	<input type="radio" name="show" id="show" value="All" onclick="this.form.submit()"<?php
				if ($show == "All") echo ' checked';?>  />All Emails
        	<input type="radio" name="show" id="show" value="Orders" onclick="this.form.submit()"<?php
				if ($show == "Orders") echo ' checked';?>  />Order Emails
        	<input type="radio" name="show" id="show" value="User" onclick="this.form.submit()"<?php
				if ($show == "User") echo ' checked';?>  />User Emails
		</td>
    </tr><?php
} ?>

	<tr><td colspan="6" style="height: 10px"></td></tr>
    <tr>
        <th>&nbsp;&nbsp;Type&nbsp;&nbsp;</th>
        <th style="text-align:left">&nbsp;&nbsp;Date/Time</th>
        <th>&nbsp;&nbsp;OK?&nbsp;&nbsp;</th>
        <th style="padding-left:12px; text-align:left">To:/Cc:</th>
<?php if ($show != 'User' && $ord == -1) { ?>
        <th style="padding-left:12px; text-align:left">Order</th>
<?php } ?>
        <th style="padding-left:12px; text-align:left">Sent By</th>
        <th style="padding-left:12px; padding-right:6px">View</th>
    </tr>
<?php

$conn = ConnectDB();
$sql = 'SELECT emails.*, IF(ISNULL(user_last), "(ukn)", '
	.   'IF(user_name > "", user_name, user_last)) AS SentBy '
	.	"FROM emails LEFT JOIN users ON emails.email_by = users.user_id ";

// for order emails	
if ($ord > 0) {
	$sql .= "WHERE email_order = " . $ord
		.	" ORDER BY email_time ASC";
} else {
	$sql .= "WHERE ";
	if ($show == "Orders") {
		$sql .= '( emails.email_type <> "Pwd"'
			.	' AND emails.email_type <> "Usr"'
			.	' AND emails.email_type <> "Reg"'
			.	' AND NOT emails.email_rec = ' . $usr . ') AND ( ';
			
	} elseif ($show == "User") {
		$sql .= '( emails.email_type = "Pwd"'
			.	' OR emails.email_type = "Usr"'
			.	' OR emails.email_type = "Reg" )'
			.	' AND ( emails.email_rec = ' . $usr . ' OR ';
	} else {
		$sql .= '(( emails.email_type = "Pwd"'
			.	' OR emails.email_type = "Usr"'
			.	' OR emails.email_type = "Reg" ) AND '
			.	' emails.email_rec = ' . $usr . ') OR '
			.	'(( emails.email_type <> "Pwd"'
			.	' AND emails.email_type <> "Usr"'
			.	' AND emails.email_type <> "Reg" )'
			.	' AND NOT emails.email_rec = ' . $usr . ') AND ( ';
	}
	$sql .= ' emails.email_to LIKE "%' . $user_email . '%" OR'
		.	' emails.email_cc LIKE "%' . $user_email . '%" ) ';

	$sql .=	"ORDER BY email_time DESC";

}

$qry = mysqli_query($conn, $sql);
if (!$qry) {
	$err = "Failed when retrieving emails.  If problem persists, contact Tech Support."
	. '<br>Error: ' . mysqli_error($conn) . '<br>SQL=' . $sql;
	die($err);
	
} elseif (mysqli_num_rows($qry) == 0) { ?>
	<tr>
		<td colspan="8" style="height: 30px; text-align: center">
			There are no emails to list.
		</td>
	</tr><?php
	mysqli_free_result($qry);
	
} else {
	while ($row = mysqli_fetch_assoc($qry)) { 
		extract($row); ?>
	<tr>
		<td style="padding-top:3px; vertical-align:top; text-align:center"><?php
			echo $email_type;?>
		</td>
		<td style="padding-top:3px; vertical-align:top">&nbsp;<?php
			if (GoodDate($email_time)) echo date('M d, Y H:i', strtotime($email_time));
			else echo '(not recorded)';?>
		</td>
		<td style="padding-top:3px; vertical-align:top; text-align:center"><?php 
			echo $email_success;?>
		</td>
		<td style="padding-top:3px; vertical-align:top; padding-left:12px; text-align:left"><?php
		if ($email_to > '') {
			$email_to = trim($email_to);
			$a = explode(";", $email_to);
			$x = 1;
			foreach($a as $eml) {
				$eml = trim($eml);
				if ($eml > '') {
					if ($x > 1) echo '<br>';
					echo trim($eml);
					$x++;
				}
			}
		}
		if ($email_cc > '') {
			$email_cc = trim($email_cc);
			if (strlen($email_cc) > 0) {
				$a = explode(";", $email_cc);
				foreach($a as $eml) {
					$eml = trim($eml);
					if ($eml > '') {
						echo '<br>'. trim($eml);
					}
				}
			}
		}?>
		</td>
<?php if ($show != 'User' && $ord == -1) { ?>
		<td style="padding-top:3px; vertical-align:top; padding-left:12px"><?php 
			if ($email_order == -1) echo '&emsp;&nbsp;--'; else echo $email_order;?>
		</td>
<?php } ?>
		<td style="padding-top:3px; vertical-align:top; padding-left:12px"><?php 
			echo $SentBy;?>
		</td>
		<td style="padding-top:3px; vertical-align:top; text-align:center; padding-left:12px; padding-right:6px"><?php 
			if ($email_success == "Y") {
				$efilename = $email_type . str_pad('' . $email_id, 8, "0", STR_PAD_LEFT) . '.html';
				$efile = $siteroot . '/emails/' . $efilename;
				if (is_file($efile)) {
					echo '<a href="emails/' . $efilename . '" target="_blank">View</a>';
					clearstatcache();
				} else {
					$efile = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/emails/" . $efilename;
					if (is_file($efile)) {
						echo '<a href="../clients/' . $cam_code . '/' . $ord_ca . '/emails/' . $efilename
							. '" target="_blank">View</a>';
					} elseif (strlen($ord_archive_file) > 0) {
						echo '(archived)';
					} else {
						echo '<span style="color:red"><b>Missing!</b></span>';
					}
					clearstatcache();
				}
			} else {
				echo '--';
			} ?>
		</td>
	</tr><?php
	}
	mysqli_free_result($qry);
}
mysqli_close($conn);

?>
	<tr>
    	<td colspan="8" style="height: 50px; vertical-align: bottom; text-align: center">
        	<input type="button" value="Close" onclick="javascript: window.close()"  />
        </td>
    </tr>
</table>

<script type="text/javascript">
	var err = "<?php echo $err;?>";
	if (err > '') {
		alert(err);
		window.close();
	}
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
