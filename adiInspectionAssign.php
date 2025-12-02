<?php

include_once("adiInclude.php");
SessionSet(false, "adiInspectionAssign");

// require_once 'Swift-4.2.2/lib/swift_required.php';
require_once 'swiftmailer-5.x/lib/swift_required.php';

include_once("adiIncludeInspEmails.php");

/* 
	Allows selection of inspector for an order.  Shown as a pop-up.
	For new order entry, the order ID is passed.  For an existing order
	the inspection ID is passed.

	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2020-02-25
		If order is On Hold or Payment, show pop-up to that effect and close.
	2017-08-01
		Added SessionSet(). No window.location's.
	2017-03-22
		PHP 7 changes reviewed by Bruce.
		Changed to Swiftmailer 5.
	2015-09-10
		Updated mysql_ functions.
		Changed format of names of inspectors in list.
	2015-09-06 - If sent, add assignment email info to history record.
	2015-06-24 - Session write close.
	2015-03-06 00:03:27 - Processed by HTML_to_CSS.

*/

// Test for active session:
if (!isset($_SESSION['sn_active']))	die ("Assign Inspector:  Restricted access.");

// Navigation (not needed due to page being popup which is closed.)
//PagePut("adiInspectionAssign.php");

// NOTE: $err is used differently on this page.

$err = '';
$assignee = NullPost('assignee', -1);
$action = NullPost('action');
$aryInspectors = array();
$insp = 0;

$conn = ConnectDB();

if (isset($_GET['insp']))				$insp = $_GET['insp'];
elseif (isset($_POST['insp']))			$insp = $_POST['insp'];
elseif (isset($_SESSION['sn_insp']))	$insp = $_SESSION['sn_insp'];
elseif (!isset($_GET['ord']))			$err = "No data to identify inspection.\\n";
else {
	$ord = $_GET['ord'];
	// Get the insp_id
	$sql = "SELECT insp_id FROM inspections WHERE insp_ord_id = " . $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve inspection based upon order ID.\\n";
	} else {
		$row = mysqli_fetch_row($qry);
		$insp = $row[0];
		mysqli_free_result($qry);
	}
}

if ($err == '') {
	if ($insp > 0) {
		$sql = "SELECT inspections.*, ca_alias, ord_number, ord_status, ord_home_house, "
			.	"ord_home_street, ord_home_unit, ord_home_city, ord_home_state, ord_home_zip "
			.	"FROM inspections "
			.	"INNER JOIN orders ON insp_ord_id = orders.ord_id "
			.	"INNER JOIN ca1 ON insp_ca = ca1.ca_id "
			.	"WHERE insp_id = " . $insp;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Error when retrieving inspection.  Please try again later.\\n";
			
		} elseif (mysqli_num_rows($qry) == 0) {
			$err = "No inspection data for ID " . $insp . ".";
			mysqli_free_result($qry);
			
		} else {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
			mysqli_free_result($qry);
			if ($ord_status == "On Hold") {
				$err = "This order is on Hold.\\n"
					. "An inspector cannot be assigned until the hold is removed.";
			} elseif ($ord_status == "Payment") {
				$err = "This order is awaiting payment.\\n"
					. "An inspector cannot be assigned until payment is received.";
			}
		}
		
	} else {
		$err = "Invalid inspection ID (0).";
	}
}


// Build inspectors' array.
if ($err == '') {
	$sql = "SELECT user_id AS id, user_first AS ufirst, user_middle AS umiddle, "
		.	"user_last AS ulast "
		.	'FROM users WHERE (user_insp = "Y" AND user_cam = ' . $insp_cam .')'
		.	' OR (user_type = "Inspector" AND user_state = "' . $ord_home_state . '") '
		.	'ORDER BY user_first, user_last';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to retrieve list of inspectors:"
			 . '<br>Error: ' . mysqli_error($conn) . "<br>SQL was: " . $sql;
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No inspectors found.  Please contact Tech Support with the following"
			.	" information:<br>SQL was: " . $sql;
		mysqli_free_result($qry);
		
	} else {
		while($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			$name = '';
			if (strlen($ufirst) < 3 && strlen($umiddle) < 3) 
				$name = trim($ufirst . $umiddle . " " . $ulast);
			elseif (strlen($ufirst) > 2)
				$name = trim($ufirst . ' ' . $ulast);
			else 
				$name = trim($umiddle . ' ' . $ulast);
			$aryInspectors[$id] = $name;
		}
		mysqli_free_result($qry);
	}
}

if (!isset($_POST['action'])) { 	// first pass
	$sendEmail = 'Y';
} else {
	$sendEmail = CheckBoxPost('sendEmail');
}

if ($assignee == 23) {	// Myles never wants emails.
	$sendEmail = 'N';
}

if ($err == "" && $action == "save" && $assignee > 0) {
	// Update the inspection record.
	$actiontime = date('Y-m-d H:i:s', time());
	
	$sql = "UPDATE inspections SET "
		 . 'insp_status = 1, insp_assigned_to = "' . $assignee . '", '
		 . "insp_assigned_date = '" . $actiontime . "' "
		 . "WHERE insp_id = " . $insp;
	$qry = mysqli_query($conn, $sql);
	
	if (!$qry) {
		$err = "Unable to update inspection record.  Please try again later.\\n";
	} else {
		
/*
	PER MYLES MALCOMB, DO NOT SEND ASSIGNMENT EMAILS!!!	
	PER CLIFF, PUT BACK	BECAUSE ASSIGNMENT IS MADE AUTOMATICALLY AT ORDER ENTRY.
	EMAIL NEEDED TO ADVISE OF CHANGE.
		// Send email to inspector.
*/
		$_SESSION['sn_email_id'] = -1;
		$err = "Inspection assigned.";
		if ($assignee == 23) {
			$err .= "  Per Myles, no email was sent.";
		} elseif ($sendEmail == 'N') {
			$err .= "  No email was sent.";
		} else {
			$err .= SendInspEmail("assign", $insp);
		}
		// Add history record.
		$sql = "INSERT INTO `orders_history` ( hist_ord_id, hist_time, hist_action, "
			.	"hist_user, hist_note, hist_email_id ) "
			 . "VALUES ( " 
			 . $insp_ord_id . ", "
			 . "'" . $actiontime . "', "
			 . "'Inspector Assigned', " 
			 . '"' . $_SESSION['sn_user_name'] . '", '
			 . '"Inspection assigned to ' . $aryInspectors[$assignee] . '", '
			 . $_SESSION['sn_email_id'] . ' )';
		$qry = mysqli_query($conn, $sql);
		
		if (!$qry) $err .= "\\n\\nUnable to add history record.  Please contact Tech Support.\\n";
		unset($_SESSION['sn_email_id']);
	}
	$action = "close";
}
	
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
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Cache-control" content="no-cache">

<title>Assign Inspector</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>
<script type="text/javascript">

err  = "<?php echo $err;?>";
actn = "<?php echo $action;?>";

if (err > '') {
	alert(err);
	actn = "close";
}

if (actn == "close") {
	self.opener.document.location = self.opener.document.location;
	window.close();
}

function SaveIt()
{
	document.getElementById("action").value = "save";
	document.adiInspectionAssign.submit();
}

function SetButton()
{
	document.getElementById("cmdSelect").disabled = !(document.getElementById("assignee").value > '');
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	.input { width: 50px; }
</style>

</head>
<body>
<div class="container">

<form name="adiInspectionAssign" action="adiInspectionAssign.php" method="post">

<div style="background-color:rgb(#a00000); color:#FFF">
	<table style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
		<tr><td style="height: 6px"></td></tr>
		<tr>
            <td style="height: 45px; vertical-align: middle; padding-left:10px">
				<span style="font-size: 24px"><b>Assign Inspector</b></span>
			</td>
        </tr>
		<tr><td style="height: 6px"></td></tr>
	</table>  
</div>

<input type="hidden" name="action" 	id="action" value="<?php echo $action;?>" />
<input type="hidden" name="insp" 	id="insp" 	value="<?php echo $insp;?>" />


<table style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
	<tr><td colspan="2" style="height: 20px">&nbsp;</td></tr>
	<tr>
    	<td style="width: 110px">Order Number:&nbsp;</td>
        <td><?php echo $ord_number;?></td>
    </tr>
	<tr>
    	<td>Association:&nbsp;</td>
        <td><?php echo $ca_alias;?></td>
    </tr>
    <tr>
    	<td rowspan="2" style="vertical-align: top">Home/Unit:</td>
        <td><?php echo trim($ord_home_house . ' ' . $ord_home_street . ' ' . $ord_home_unit);?></td>
    </tr>
    <tr>
    	<td><?php echo trim($ord_home_city . ' ' . $ord_home_state . ' ' . $ord_home_zip);?></td>
    </tr>
</table>
<br>
<table style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
	<tr>
    	<td colspan="2" style="font-size:18px; color:rgb(#a00000); text-align: center">
        	<b>Select Inspector:</b>&nbsp;
            <select name="assignee" id="assignee" onchange="javascript: SetButton()">
            <?php	
                if (!$assignee > '') {
                    echo '<option value="-1" selected="selected">(Select)</option>';
                }
				OptionsFromArray2($aryInspectors, $assignee);
            ?>
			</select>
		</td>
    </tr>
    <tr>
    	<td colspan="2" style="height: 36px; vertical-align: bottom; text-align: center">
        	<input type="checkbox" name="sendEmail" id="sendEmail"<?php 
				if ($sendEmail == "Y") echo ' checked';?> />
                &nbsp;Send Assignment Email
        </td>
    </tr>
    <tr><td colspan="2" style="height: 36px">&nbsp;</td></tr>
    <tr>
    	<td style="width: 50%; text-align: center">
        	<input type="button" name="cmdSelect" id="cmdSelect" value="Assign" onclick="javascript: SaveIt()" />
        </td>
        <td style="width: 50%; text-align: center">
        	<input type="button" name="cmdCancel" id="cmdCancel" value="Cancel" onclick="javascript: window.close()" />
        </td>
    </tr>
</table>

<script type="text/javascript">
	document.getElementById("cmdSelect").disabled = !(document.getElementById("assignee").value > '');
</script>
	
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>


</html>



