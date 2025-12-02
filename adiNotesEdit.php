<?php
include_once("adiInclude.php");
SessionSet(false, "adiNotesEdit");

/* 
	This page allows user to edit order notes.  Called from adiOrderInfo.
	
	2024-08-08 - Replaced all ADI emails with new ones.

*/


// Test for active session:
if (!isset($_SESSION['sn_active']))			die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))		die("NotesEdit: Restricted access.");

// Get/Set session vars.
$ut = $_SESSION['sn_user_type'];
$un	= $_SESSION['sn_user_id'];
$ord = $_SESSION['sn_order'];
$msg = '';
$saved = NullPost('saved', "Y");
$action = NullPost('action');

$conn = ConnectDB();

// Get the data.
if (!isset($_POST['action'])) {
	// get the data.
	$sql = "SELECT ord_number, ord_notes FROM orders WHERE ord_id = " . $ord;
	$qry = mysqli_query($conn, $sql);
	
	if (!$qry) {
		$msg = "Unable to retrieve order info.  If the problem persists, contact Tech Support.";
		$action = "cancel";	 
		
	} elseif (mysqli_num_rows($qry) > 0) {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		mysqli_free_result($qry);
		$ord_notes = ReadPrep($ord_notes);

	} else {
		$msg = "No order information returned.  Cannot edit notes.";
		mysqli_free_result($qry);
		$action = "cancel";
	}
	
} else {
	$ord_notes  = $_POST['ord_notes'];
	$ord_number = $_POST['ord_number'];
}
	
if ($action == "save") {
	$sql = 'UPDATE orders SET ord_notes = "' . SavePrep($ord_notes, false) . '" '
		.	'WHERE ord_id = ' . $ord;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$msg = "Failed to update notes.  If problem persists, contact Tech Support.";
		$action = "cancel";
	} else {
		$action = 'cancel';
		$saved = "Y";
	}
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

<title>Edit Order Notes</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var msg = "<?php echo $msg;?>";

if (msg > '') alert(msg);

if (actn == "cancel") {
	window.opener.location = window.opener.location;
	window.close();
}

function Changed()
{
	document.getElementById('cmdSave').disabled = false;
	document.getElementById('cmdSave').focus();
	document.getElementById('saved').value = "N";
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	// there are no controls to re-enable.
	document.adiNotesEdit.submit();
}

</script>

<!--  Add CSS file here. -->

<!-- <link href="templates/ja_bellatrix/css/template_css.css" rel="stylesheet" type="text/css" /> -->

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
</style>

</head>
<body>
<div class="container">
<form name="adiNotesEdit" action="adiNotesEdit.php" method="post">

<?php PageHeader('Edit Order Notes', "N"); ?>

<input type="hidden" name="action" 	id="action" value="<?php echo $action;?>" />
<input type="hidden" name="saved" 	id="saved" value="<?php echo $saved;?>" />
<input type="hidden" name="ord_number" 	id="ord_number" value="<?php echo $ord_number;?>" />

<div style="padding-left:10px">
<p style="margin-top:5px; margin-bottom:10px"><span style="color:rgb(#a00000)">
	<b>Order Number:&nbsp;&nbsp;</b></span><b><?php echo $ord_number;?></b>
</p>
<p class="adiblue" style="margin-top:0px; margin-bottom:20px">Order Notes are not viewable by the public and do not print on a report.</p>
<textarea name="ord_notes" id="ord_notes" cols="72" rows="10"><?php 
	echo $ord_notes;?>
</textarea>

<table style="width:99%">
	<tr>
    	<td style="width:50%; padding-top:30px; text-align:center">
        	<input type="button" name="cmdSave" id="cmdSave" value="Save" onclick="SubmitIt('save')"  />
        </td>
    	<td style="width:50%; padding-top:30px; text-align:center">
        	<input type="button" name="cmdClose" id="cmdClose" value="Close" onclick="javascript:window.close()"  />
        </td>
    </tr>
</table>
</div>
<script type="text/javascript">

//var savd = document.getElementById('saved').value;
//if (savd == "Y") document.getElementById('cmdSave').disabled = true;

</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
