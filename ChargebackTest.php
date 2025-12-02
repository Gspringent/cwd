<?php
include_once("adiInclude.php");
SessionSet(false, "ChargebackTest");

/*
	Searches for user accounts blocked from paying at closing,
	 blocked from using a credit card, or having a chargeback.
	 Params are:
	 	calledby - the page calling the function.  If it contains
	 	  the substring "agent", and a chargeback has "Y" in the
	 	  pfp_chbk_work field, the return will indicate that the
	 	  email/phone used is not blocked.
	 	eml - The email address to use for searches.
	 	phn - The phone number to search. This may be blank.
	 		
	Returns bar-delimited list containing 3 elements:
		If any matches are blocked from paying at closing,
		If any matches are blocked from using credit card, and
		If any matches have a chargeback.
		
	The first element (at closing) will contain one of the following:
		"N" if no matches are found, 
		"U" if the user's account is blocked,
		"C" if someone at that company is blocked, but not the user.
	
	The second element (credit cards) will contain one of the following:
		"N" if no matches are found, 
		"U" if the user's account is blocked,
		"C" if someone at that company is blocked, but not the user.
	
	The last element returned will be:
		Blank if there are no blocks or chargebacks,
		"Blocked" if there is a credit card block but no chargebacks.
		"Cardholder" for an unpaid chargeback of that type,  
		"Agent" for an unpaid chargeback where they were the agent.
		(Cardholder is returned if both Cardholder and Agent have a chargeback.)
	   
	NOTE: All user emails are unique but the phone numbers may not be. If the
		email is NOT a public domain such as GMail,	Yahoo, etc., the domain
		(only) is searched. If a public domain, the exact email plus the 
		phone number is searched. Phone searches do not include any extension
		found in the number so that company numbers can be matched.
	 
	Query errors result post to error log but are otherwise ignored, 
	 resulting the defaults (no blocks) being returned.
*/

$_SESSION['sn_error'] = '';
$email = NullPost('email');
$phone = NullPost('phone');

if ($email > '') $txt = Chargebacks("ChargebackTest", $email, $phone);
else $txt = '';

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
<meta http-equiv="Cache-control" content="no-cache">
<title>Chargeback Test</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

function ChangedPhone()
{
	ctl = document.getElementById('phone');
	tst = ctl.value;
	if (tst > '') {
		tst = verifyPhone(tst);
		if (tst == "bad") {
			alert("That phone number does not appear to be valid.");
			tst = '';
		}
	}
	ctl.value = tst;
}

function SubmitIt()
{
	document.ChargebackTest.submit();
}
</script>

</head>
<body>
<div class="container">
<form name="ChargebackTest" action="ChargebackTest.php" method="post">

<span style="color:red; font-size:120%"><b>Test for Chargeback</b></span>
<br><br>
Email Address:&emsp;<input type="text" name="email" id="email" size="32" value="<?php echo $email;?>" />
<br><br>
Phone Number:&ensp; <input type="text" name="phone" id="phone" value="<?php echo $phone;?>"
onchange="ChangedPhone()"/>
<br><br>
<input type="button" value="Submit" onclick="SubmitIt()" />
<br><br>
Return: <?php echo $txt;?>
<br><br>
<?php 
	echo $_SESSION['sn_error'];
	session_write_close();
?>

<script type="text/javascript">
//document.getElementById('email').value = '';
</script>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
