<?php
include_once("adiInclude.php");
SessionSet(false, "adiChargebackUsers");

/* 
	Displays list of related or blocked users due to a chargeback. Can display all
	  related users or just those for requestor, cardholder, or agent.
	
	2023-04-18
		Added address to displayed list.
	2021-09-15
		Added ability to unblock checked users. 
		Added sort by CSZ. 
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2020-06-11
		Final revisions.
	2020-05-23
		Created by Bruce.
*/

// Test for active session:
if (!isset($_SESSION['sn_user_type']))	die("Chargeback Users: Restricted access.");
elseif ($_SESSION['sn_user_type'] != "System Admin") die("You are not allowed to view this page.");

if (!isset($_SESSION['sn_cgbk_order'])) die("No Chargeback Order Number in session. Contact Bruce.");
else $ord = $_SESSION['sn_cgbk_order'];

if (!isset($_SESSION['cgbk'])) die("No PFP ID in session. Contact Bruce.");

if (isset($_GET['type'])) $type = $_GET['type'];
else $type = NullPost('type', "all");

if (isset($_GET['list'])) $list = $_GET['list'];
else $list = NullPost('list', "Related");

if (isset($_GET['rs'])) $rs = $_GET['rs'];
else $rs = NullPost('rs', 'E');
if (isset($_GET['cs'])) $cs = $_GET['cs'];
else $cs = NullPost('cs', 'E');
if (isset($_GET['as'])) $as = $_GET['as'];
else $as = NullPost('as', 'E');

$a = array('rqstr', 'card', 'agent');
foreach ($a as $t) {
	if (!isset($_SESSION['sn_cgbk_' . $t])) {
		die("No sn_cgbk_" . $t . " array in session. Contact Bruce.");
	} elseif (!array_key_exists('users', $_SESSION['sn_cgbk_' . $t])) {
		die($t . ' session variable there, but no "users" element. Contact Bruce.');
	} else {
		${$t} = $_SESSION['sn_cgbk_' . $t];
	}
}

// Navigation.  None required.  Displayed as pop-up.
// Initialize.

$emails = array();
$load = array();

if ($type == 'all') $load = array('rqstr', 'card', 'agent');
else $load = array($type);

foreach ($load as $i) {
	$a = ${$i}['users'];
	if ($list == "Related") {
		$emails = array_merge($emails, $a);
		if (${$i}['is_blocked']) $b = 'B'; else $b = 'A';
		if (strlen(${$i}['email']) > 0) $emails[${$i}['email']] = $b;
		
	} elseif ($list == "Blocked") {
		if (${$i}['is_blocked'] && strlen(${$i}['email']) > 0) { 
			$emails[${$i}['email']] = "B";
		}
		foreach($a as $u => $s) {
			if ($s == "B") $emails[$u] = "B";
		}
		
	} else {	// Unblock
		if ($i == 'rqstr') {				
			if (($rs == "E" || $rs == "J") && strlen($rqstr['email']) > 0) {
				if ($rqstr['is_blocked']) $emails[$rqstr['email']] = "B";
			}
			if ($rs == "E" || $rs == "R") {
				foreach ($rqstr['users'] as $a => $s) {
					if ($s == "B") $emails[$a] = "B";
				}
			}
		}
			
		if ($i == 'card') {
			if (($cs == "E" || $cs == "J") && strlen($card['email']) > 0) {
				if ($card['is_blocked']) $emails[$card['email']] = "B";
			}
			if ($cs == "E" || $cs == "R") {
				foreach ($card['users'] as $a => $s) {
					if ($s == "B") $emails[$a] = "B";
				}
			}
		}
		
		if ($i == 'agent') {
			if (($as == "E" || $as == "J") && strlen($agent['email']) > 0) {
				if ($agent['is_blocked']) $emails[$agent['email']] = "B";
			}
			if ($as == "E" || $as == "R") {
				foreach ($agent['users'] as $a => $s) {
					if ($s == "B") $emails[$a] = "B";
				}
			}
		}
	} // end of All/Blocked/Unblocked	
} // end of foreach user type

$aryTypes = array(
	"all"	=> "All",
	"rqstr"	=> "Requestor",
	"card"	=> "Cardholder",
	"agent" => "Agent"
);

$aryList = array(
	"Related" => "Related",
	"Blocked" => "Currently Blocked",
	"Unblock" => "To be Unblocked"
);

$arySort = array(
	"Company" 		=> "user_company",
	"Address"		=> "user_address",
	"City/State/Zip"	=> "user_csz, user_address",
	"Last Name"		=> "user_last, user_first",
	"First Name"	=> "user_first, user_last",
	"Email"			=> "user_email",
	"Status"		=> "user_status"
);

$action = NullPost('action');
$sort1 = NullPost('sort1', "Address");
$sort2 = NullPost('sort2', "Last Name");
$num_checked = NullPost('num_checked', 0);

$cks = array();

if (isset($_POST)) {
	foreach ($_POST as $fld => $val) {
		if (substr($fld,0,2) == "ck") $cks[] = substr($fld,2);
	}
}

$num_checked = count($cks);
$num_unblocked = 0;
if ($num_checked > 0 && $action == "unblock") {
	$conn = ConnectDB();
	$txt = '<br>' . date('M d, Y', time()) . ' - Manually unblocked by ' . $_SESSION['sn_user_name'] . '.';
	foreach($cks as $u) {
		$sql = 'UPDATE users SET user_status = "A",'
			.	' user_notes = CONCAT(user_notes, "' . $txt . '") '
			.	'WHERE user_id = ' . $u . ' AND user_status = "B"';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed to unblock user:\r\n  Err: " . mysqli_error($conn)
				. "\r\n  SQL: " . $sql . "\r\n");
			mysqli_close($conn);
			die("Query to unblock user " . $u . " failed. See error log.");
		}
		if (mysqli_affected_rows($conn) == 0) {
			echo '<br>No change to user ' . $u;
		} else {
			$num_unblocked++;
		}
	} // end of foreach
	
	// add note to chargeback
	if ($num_unblocked > 0) {
		$txt = date('M d, Y', time()) . " - " . $_SESSION['sn_user_name'] 
			. " manually unblocked " . $num_unblocked . " user";
		if ($num_unblocked > 1) $txt .= "s.";
		else $txt .= ".";
		
		$sql = 'UPDATE pfp_data SET pfp_cgbk_notes = CONCAT(pfp_cgbk_notes, "<br>", "'
			. $txt . '") WHERE pfp_id = ' . $_SESSION['cgbk'];
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed to add to chargeback notes:\r\n  Err: " . mysqli_error($conn)
				. "\r\n  SQL: " . $sql . "\r\n");
			echo '<br>Failed to update chargeback notes.';
		}
	}
	
	mysqli_close($conn);
} // end of update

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

<title>Chargeback Users</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var numchecked = 0;
var numunblocked = <?php echo $num_unblocked;?>;

function ChangedCk(fld)
{
	if (fld == undefined) return;
	if (document.getElementById(fld).checked) numchecked++;
	else numchecked--;
	document.getElementById('num_checked').value = numchecked;
	if (numchecked == 0) document.getElementById('unblock_btn').disabled = true;
	else document.getElementById('unblock_btn').disabled = false;
}

function CloseMe()
{
	window.opener.location.reload();
	window.close();
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	document.adiChargebackUsers.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
td
{ 
	border:none;
	font-family:Verdana, Geneva, sans-serif;
	font-size:13px;
	padding-right:10px;
}
th 
{
	background-color:rgb(#a00000);
	color:#FFF; 
	font-size:smaller;
	font-weight:bold;
	border-style:solid;
	border-width:2px;
	border-color:rgb(#a00000);
	text-align:left;
}
</style>

</head>
<body>
<div class="container">
<form name="adiChargebackUsers" action="adiChargebackUsers.php" method="post">
<?php
	if ($list == 'Related') $txt = $aryTypes[$type] . " Related Users";
	elseif ($list == 'Unblock') $txt = $aryTypes[$type] . " Users That Will Be Unblocked";
	else $txt = $aryTypes[$type] . " Users Currently Blocked";
	PageHeader($txt, "N"); 	
?>

<input type="hidden" name="action" id="action" value="<?php echo $action;?>" />
<input type="hidden" name="rs" id="rs" value="<?php echo $rs;?>" />
<input type="hidden" name="cs" id="cs" value="<?php echo $cs;?>" />
<input type="hidden" name="as" id="as" value="<?php echo $as;?>" />

<p style="margin-left:20px; margin-bottom:5px">
	Show:&ensp;
	<select name="type" id="type" onchange="SubmitIt()">
		<?php OptionsFromArray2($aryTypes, $type);?>
	</select>&emsp;
	<select name="list" id="list" onchange="SubmitIt()">
		<?php OptionsFromArray2($aryList, $list);?>
	</select>
	<span style="float:right; padding-right:15px">
		<a href="javascript: window.close()">Close</a>
	</span>
</p>
<p style="margin-left:20px; margin-top:5px; margin-bottom:0px">
	Sort By:&ensp;
	<select name="sort1" id="sort1" onchange="SubmitIt()"><?php
		foreach ($arySort as $key => $value) {
			echo '<option value="'. $key . '"';
			if ($key == $sort1) echo ' selected';
			echo '>'. $key .'</option>';
		} ?>
	</select>
	&emsp;Then By:&ensp;
	<select name="sort2" id="sort2" onchange="SubmitIt()"><?php
		foreach ($arySort as $key => $value) {
			echo '<option value="'. $key . '"';
			if ($key == $sort2) echo ' selected';
			echo '>'. $key .'</option>';
		} ?>
	</select>
</p>

<p class="adiblue" style="margin-top:15px; margin-bottom:0px; font-size:80%">
	* (R)equestor, (C)ardholder, (A)gent
</p>

<?php if (!is_array($emails)) {
	echo '<span style="color:red; padding-top:10px">'
		. '<b>The email list is not an array. Contact Bruce.</b></span>';
	die();
} ?>

<table id="info" style="width:99%; border-style:none; border-spacing:2px; padding:0px; margin-top:5px">
	<tr>
    	<th style="text-align:center">Who*</th>
		<?php if ($list == "Related") echo '<th>Status</th>'; ?>
    	<th>Name</th>
    	<th>Company</th>
		<th>Address</th>
    	<th>City/State/Zip</th>
    	<th>Email</th>
    	<th style="padding-left:0px; padding-right:5px; text-align:center">Unblock</th>
    </tr>
<?php	// end of header row

$conn = ConnectDB();
$sql = "SELECT user_id, user_status, user_first, user_last, user_company, user_email, "
	.	"user_address, "
	.	"CONCAT (user_city, ' ', user_state, ' ', user_zip) AS user_csz "
	.	"FROM users WHERE ";
	
if (count($emails) == 0) {
	$sql .= '1 = 2';
} else {
	foreach($emails as $e => $s) {
		$sql .= 'user_email = "' . $e . '" OR ';
	}		
}
$sql = trim($sql, " OR ");

$sql .= ' ORDER BY ' . $arySort[$sort1];
if ($sort2 != $sort1) $sql .= ", " . $arySort[$sort2];

$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("Failed when retrieving users:\n  Err: " .  mysqli_error($conn) 
		. '\n  SQL: ' . $sql . "\n");
	mysqli_close($conn);
	die("Failed when retrieving users.  If problem persists, contact Bruce.");
}

if (mysqli_num_rows($qry) == 0) { ?>
	<tr>
		<td colspan="6" style="padding-top:20px; color:red; text-align:center">
			<b>No registered users match your selections.</b>
		</td>
	</tr><?php
} else {
	while ($row = mysqli_fetch_assoc($qry)) { 
		extract($row); ?>
	    <tr>
		    <td style="text-align:center"><?php 
		    	$txt = '';
		    	if ($user_email == $rqstr['email']) $txt .= 'R';
		    	if ($user_email == $card['email'])  $txt .= ' C';
		    	if ($user_email == $agent['email']) $txt .= ' A';
		    	if ($txt > '') echo trim($txt);
		    	else echo '&nbsp;'; ?>
		    </td>
	    	<?php 
	    		if ($list == "Related") echo '<td style="text-align: center">'
	    			. $user_status . '</td>';
	    	?>
		    <td><?php
		    	if ($sort1 == "First Name" || $sort2 == "First Name") {
		    		echo $user_first . " " . $user_last;
		    	} else {
		    		echo $user_last . ", " . $user_first;
		    	} ?>
		    </td> 
		    <td><?php echo $user_company;?></td>
			<td><?php echo $user_address;?></td>
		    <td><?php echo $user_csz;?></td>
		    <td><?php echo $user_email;?></td>
		    <td style="padding-left:0px; padding-right:5px; text-align:center"><?php
		    if ($user_status == 'B') { ?>
		    	<input type="checkbox" name="ck<?php echo $user_id;?>" id="ck<?php echo $user_id;?>" 
		    		onclick="ChangedCk('ck<?php echo $user_id;?>')" /><?php
		    } else {
		    	echo '&nbsp;';
		    } ?>
		    </td>
		</tr><?php
	} // end of read while
} // end of at least one record found

mysqli_free_result($qry);
mysqli_close($conn);

?>
</table>

<p style="margin-top:10px; margin-bottom:0px; margin-left:15px">
<b>Users to be unblocked:</b>&nbsp;
<input type="text" name="num_checked" id="num_checked" size="2" readonly
	style="font-weight:bold; border-style:none" value="<?php echo $num_checked;?>" />
</p>

<table style="width:99%; margin-top:25px; margin-bottom:15px">
	<tr>
		<td style="width:20%">&nbsp;</td>
		<td style="width:20%">
			<input type="button" name="unblock_btn" id="unblock_btn" value="Unblock" 
				onclick="SubmitIt('unblock')" disabled  />
		</td>
		<td style="width:20%">&nbsp;</td>
		<td style="width:20%">
			<input type="button" value="Close" onclick="CloseMe()"  />
		</td>
		<td style="width:20%">&nbsp;</td>
	</tr>
</table>

<script type="text/javascript">
	if (numunblocked > 0) {
		if (numunblocked == 1) var t = "One user was unblocked.";
		else var t = numunblocked + " users were unblocked.";
		alert(t);
		numunblocked = 0;
		CloseMe();
	}
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
