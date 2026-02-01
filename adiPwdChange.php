<?php
include_once("adiInclude.php");
include_once("adiIncludeEmails.php");
SessionSet(false, "adiPwdChange");

/*
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2017-08-04
		SessionSet already there. Verified window.location.replace.
		No $sid or SessionLink.
	2017-02-03
		Made input text boxes longer.
		If user clicks on Confirm and New is blank, focus on new.
		Verify length of New when entered instead of waiting until saved.
	2015-12-18
		New session handler.
	2015-06-24
		Session write close.
	2015-04-27 10:04:28
		Processed by HTML_to_CSS.
	2013-07-02
		Added checkbox to prevent sending of email.
		Did away with "new" flag.
		Changed redirect logic to accommodate change to new user registration logic.
		- If opened by User Info, this window is closed.
		- If opened by Login, redirect is to Main.
		- Any other is redirected to Logout.
		
	This page is accessed from adiLogin or adiUserInfo. In either case, a session
	should already be established.
*/

// Test for active session:
if (!isset($_SESSION['sn_user_type']))		die("Password Change: Restricted access.");

// UID must be in session!
if (isset($_SESSION['sn_user_id'])) 	$uid = $_SESSION['sn_user_id'];
else die("Unauthorized access.");

// NOTE:  Do NOT add this page to the session page stack.

// Set variables.
$err = '';
$msg = '';
$cap = false;
$lc  = false;
$num = false;
$qte = false;

if (isset($_GET['fwd']))	$fwd = $_GET['fwd'];
else $fwd = NullPost('fwd', 'close');

if (isset($_GET['via']))	$via = $_GET['via'];
else if (isset($_SESSION['sn_via'])) $via = $_SESSION['sn_via'];
else $via = -1;
$_SESSION['sn_via'] = $via;

$action	= NullPost('action', '');
$pwd1 	= NullPost('pwd1', '');
$pwd2 	= NullPost('pwd2', '');
$noemail = CheckBoxPost('noemail');

// Test pwd.
if ($pwd1 > '') {
	if ($pwd2 == '') $msg = "You must re-type the password so that it can be confirmed.";
	elseif ($pwd1 != $pwd2) $msg = "The two passwords you entered do not match.";
	elseif (strlen($pwd1) < 6 || strlen($pwd1) > 16)
		$msg = "Passwords must be 6 to 16 characters in length.";
	else {
		for ( $counter = 0; $counter <= strlen($pwd1)-1; $counter++) {
			$c = substr ($pwd1, $counter,1);
			if ($c >= "A" && $c <= "Z") $cap = true;
			if ($c >= "a" && $c <= "z") $lc = true;
			if ($c >= "0" && $c <= "9") $num = true;
			if ($c == '"' || $c == "\\") $qte = true;
		}
		if (!$cap || !$lc || !$num) {
			$txt = '';
			if (!$cap) $txt = "one upper-case letter";
			if (!$lc) {
				if ($txt > '') {
					if ($num) $txt .= " and ";
					else $txt .= ", ";
				}
				$txt .= "one lower-case letter";
			}
			if (!$num) {
				if ($txt > '') $txt .= " and ";
				$txt .= "one number";
			}
			$msg = "Passwords must contain at least " . $txt . ".";
			
		} elseif ($qte) {
			$msg = 'Passwords may not contain a double quote ( " ) or backslash ( \\ ).';
		}
	}
}

$conn = ConnectDB();

// Data access.
if ($msg == '' && $pwd1 > '' && $pwd2 > '') {
	
	if (isset($_POST['cmdSubmit'])) {
		// Update the password.
		$sql = 'UPDATE users SET user_status = "A", user_pwd = "' 
			. CleanText($pwd1) . '" WHERE user_id = ' . $uid;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "We are unable to update the password at this time.  Please try again later.<br>" 
			. "If the problem persists, please contact Tech Support.";
			
		} else {
			$action = "success";
			if ($noemail == "N") {
				$msg = SendEmail('Pwd', $uid);
				if (!$msg == "Success!") {
					$err = "Your password was updated but we were unable to send a confirming email. Please "
						 . "advise Tech Support that the email routine returned:<br>" . $msg;
					$noemail = "Y";
				}
				$msg = '';
			}
		}
	}
	
} else {
	if (isset($_POST['cmdSubmit'])) {
		$msg = '<font color="red"><b>' . $msg . "&nbsp;&nbsp;Please try again.</b></font>";
	}
	$pwd1 = '';
	$pwd2 = '';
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

<title>Change Password</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">
<!--hide 

var actn = "<?php echo $action;?>";

if (actn == "success") {
	
	var fwd = "<?php echo $fwd;?>";
	var eml = "<?php echo $noemail;?>";
	
	var txt = "Your new password has been saved.";
	if (eml == "N") txt = txt + "  An email has been sent for your records.";
	alert(txt);
	
	if (fwd == "close") {
		window.close();
	} else { 
		if (fwd == "main") {
			window.location.replace('adiMain.php?via=<?php echo $via;?>');
		} else {
			window.location.replace('adiLogout.php?via=<?php echo $via;?>');
		}
	}
}

function Cancelled()
{
	window.close();
}

function ChangedPwd()
{
	var siz = document.getElementById("pwd1").value.length;
	if (siz < 6 || siz > 16) {
		alert("Passwords must have from 6 to 16 characters.  Please try again.\n\n");
		siz = document.getElementById("pwd1").value = "";
	}
}

function ConfirmChange()
{
	var p1 = document.getElementById("pwd1").value;
	var p2 = document.getElementById("pwd2").value;
	if (!(p1 == p2)) {
		alert ("The two entries do not match.");
		document.getElementById("pwd1").value = '';
		document.getElementById("pwd2").value = '';
		document.getElementById("pwd1").focus();
	}	
}

function ConfirmFocus()
{
	if (!(document.getElementById("pwd1").value > "")) {
		document.getElementById("pwd1").focus();
	}
}

//-->
</script>


<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
</style>

</head>

<body>
<div class="container">

<form name="adiPwdChange" action="adiPwdChange.php" method="post">


<input type="hidden" name="fwd" 	id="fwd" 	value="<?php echo $fwd;?>" />
<input type="hidden" name="action" 	id="action" value="<?php echo $action;?>" />           

<?php 
	PageHeader("Change Password", "N");
	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));		
		$err = '<br>' . $err . '<br><br>';
		// Where to go?
		$lnk = "'adiLogin.php'";
		$err .= '<a href="javascript: window.location.replace(' . $lnk . ')">Exit</a>';
		die($err);
	} 
?>
	
<p class="adiblue" style="margin-top:5px; margin-bottom:0px; font-size:105%; font-weight:bold">
	Password Requirements:
</p>
<ul style="margin-top:5px; margin-bottom:20px">
<li>Must contain at least 6 and no more than 16 characters.</li>
<li>Cannot contain spaces.</li>
<li>Must contain at least one upper-case letter.</li>
<li>Must contain at least one lower-case letter.</li>
<li>Must contain at least one number.</li>
<li>At least one special character is recommended but not required.</li>
<li>Do <u>not</u> use a double quote or backslash ( &quot; or \ ).</li>
<li>See <a href="/images/Best Practices for Creating a Password.pdf" 
		target="_blank">Best Practices for Creating a Password</a> from DHS for helpful info.</li> 
</ul>

<?php
	if ($msg > '') echo '<p style="error">' . $msg . '</p>';
	else echo '<p class="adiblue" style="font-size:105%; font-weight:bold">'
		. 'Please enter and confirm your password:</p>';
?>

<table id="pwds" style="text-align: left; border-style: none; border-spacing: 0px; padding: 0px">
	<tr>
    	<td style="width: 30px">&nbsp;</td>
        <td>
			<table style="text-align: center; border-style: none; border-spacing: 0px; padding: 0px">
                <tr>
                    <td style="width:50%; text-align:right; padding-right:10px">
                        <label for="pwd1"><b>New Password:</b></label>
                    </td>
                    <td style="width:50%; text-align: left">
                        <input type="password" size="16" name="pwd1" id="pwd1" onchange="ChangedPwd()" autocomplete="new-password"/>
                    </td>
                </tr>
                <tr>
                    <td style="text-align: right; padding-right:10px">
                        <label for="pwd2"><b>Confirm:</b></label>
                    </td>
                    <td style="text-align:left">
                        <input type="password" size="16" name="pwd2" id="pwd2"
				onchange="ConfirmChange()" onfocus="ConfirmFocus()" autocomplete="new-password"/>
                    </td>
                </tr>
                <tr>
                    <td colspan="2" style="text-align: center; padding-top:20px">
                        <input type="checkbox" name="noemail" id="noemail"<?php if ($noemail == "Y") echo ' checked';?> />
                        <label for="noemail">Do <u><b>not</b></u> send me an email with my new password.</label>
                    </td>
                </tr>
                <tr>
                    <td style="height: 60px; vertical-align: bottom">
                        &nbsp;<button type="submit" name="cmdSubmit" id="cmdSubmit" class="btn btn-outline-danger">Change Password</button>
                    </td>
                    <td colspan="2" style="vertical-align: bottom; text-align: right">
                        <button type="button" name="cmdCancel" id="cmdCancel" class="btn btn-outline-secondary" onclick="javascript: Cancelled()">Cancel</button>&nbsp;
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>


<script type="text/javascript">
<!--hide 
document.getElementById("pwd1").focus();

</script>
    
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
