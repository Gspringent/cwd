<?php
include_once("adiInclude.php");
include_once("adiIncludeEmails.php");
SessionSet(false, "adiLenderConfirm.php");

/*
	Only shows for "badboys" (Corelogic, etc.) at each login.
	
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2017-08-03
		Removed $sid from all links.  (Now a global.)
		Verified all window.location.replace.
	2017-07-29
		Added .replace to all window.location.
	2017-03-22
		PHP 7 review by Bruce.
	2016-09-11
		Created by Bruce from adiLenderConfirm.html and adiUserInfo.php
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("User Info: Restricted access.");
if (!isset($_SESSION['sn_user_id']))	die("User Info: Restricted access.");

$err 	= "";
$msg	= "";
$lnk 	= '';
$action = NullPost('action');

if ($action == "accepted") 		$lnk = 'adiMain.php';
elseif ($action == "declined")	$lnk = 'adiLogout.php';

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

<title>Lender Acknowledgement</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var lnk = "<?php echo $lnk;?>";
if (lnk > '' ) window.location.replace(lnk);

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	// there are no controls to re-enable.
	document.adiLenderConfirm.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">
<style>
	li { margin-bottom:10px }
</style>
</head>

<body>
<div class="container">

<form name="adiLenderConfirm" action="adiLenderConfirm.php" method="post">

<?php PageHeader("User Certification"); ?>

<input type="hidden" name="action" id="action" value="" />

<div id="overlay" style="background-color:white">
	<div style="width:80%; height:80%; margin-left:auto; margin-right:auto; margin-top:75px;
		border-style:groove; border-width:thick; border-color:black; text-align:left">
		<p class="bigblue" style="text-align:center; margin-top:10px">
			User Certification
		</p>
		<div style="margin-left:10px; margin-right:10px">
			<p style="text-align:center; font-size:115%; margin-top:5px; margin-bottom:5px"><b>
					By ordering a Report using this website you are certifying that:</b>
			</p>
			<ol style="margin-right:10px">
				<li>You understand that <b><u>all</u></b> Reports provided through this website contain private information (data and documents) provided by a community association <b>solely for a single, specific property transfer and/or funding transaction</b>.</li>
				<li>You accept that <b><u>any</u></b> Report provided through this website cannot be used for any other purpose<b> except a single, specific property transfer and/or funding transaction</b> and cannot be provided to any other party <b>unless that party is directly related to that specific transaction</b>.</li>
				<li style="padding-bottom:5px">If ordering a <u><i>Lender Information Report:</i></u>
				<ol style="margin-top:5px; margin-bottom:0px; list-style-type:lower-alpha">
					<li style="margin-top:5px; margin-bottom:0px">You certify that you are a licensed lender or a licensed financial advisor in the state where the subject property is located.</li>
					<li style="margin-top:5px; margin-bottom:0px">You acknowledge that any custom lender form uploaded for completion as part of an order must show the name of the lending institution that will be funding the proposed transaction.</li>
				</ol>
			</ol>
		</div>
		<table style="width:100%; margin-left:auto; margin-right:auto">
			<tr>
				<td colspan="2" style="text-align:center; font-weight:bold; color:red">
					<i>If you cannot certify all of the above, you may not order Reports on this website and should log out immediately.</i>
				</td>
			</tr>
			<tr>
				<td colspan="2" style="text-align:center; font-weight:bold; color:red">
					<i>Otherwise, click the 'Continue' button to enter the website.</i>
				</td>
			</tr>
			<tr>
				<td style="width:50%; text-align:center; padding-top:30px; padding-bottom:10px">
					<input type="button" name="cmdContinue" id="cmdContinue" value="Continue"
						onclick="javascript: SubmitIt('accepted')" />
				</td>
				<td style="width:50%; text-align:center; padding-top:30px; padding-bottom:10px">
					<input type="button" name="cmdContinue" id="cmdDecline" value="Log Out"
						onclick="javascript: SubmitIt('declined')" />
				</td>
			</tr>
		</table>
	</div>
</div>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
