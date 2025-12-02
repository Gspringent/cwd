<?php

// Session is not started until after successful login or just before
// beginning registration.

// uncomment the following when doing maintenance:
// header("Location: maintenance.html");

include_once("adiInclude.php");
include_once("adiIncludeEmails.php");

$maxAttempts= 3;
$autologin	= 0;
$badboys	= "N";
$cam_header = '';
$disabled 	= '';
$success 	= '';
$err 		= '';
$msg 		= '';
$publicUser = true;
$publicText = "email address";
$nojs 		= false;
$user_relationship	= '';
$user_terms_accepted= '';


$action 	= NullPost('action');
$uname  	= NullPost('uname');
$qryname	= '';
$pwd    	= NullPost('pwd');
$attempts 	= NullPost('attempts', 0);
$ord_number = NullPost('ord_number');
$ord_id		= NullPost('ord_id', -1);

// Tells which client was used to link to our site. This is sent by the forwarding page.
if (isset($_GET['via'])) $via = $_GET['via'];
else $via = NullPost('via', -1);

// To check for invalid $via.
if ($via != 6 && $via != 999) $via = -1;

if ($action == 'register') {
	ini_set('session.gc_maxlifetime', 60 * 60);	// 1 hour
	SessionSet(true, 'adiLogin(register)');
	$_SESSION['sn_via'] = $via;
	session_write_close();
	header("location: adiRegister.php");
	die("Past redirect to registration page.");
}

try {
    $conn = ConnectDB();
}
catch (exception $e) {
    trigger_error("DB connection failed: " . $e);
	die($e);
}

// If Pay button was clicked and ord_id > -1, set session vars and go to adiPaymentTerms
// Note that cookie 'test' is set at end of PHP.
if ($action == 'pay') {
	if (strlen($ord_id) == 0 || $ord_id == -1) {
		$msg = "Please enter an order number.";
	} else {
		if (strlen($ord_number) == 12) {
			$orig_ord = $ord_number;
			$ord_number = '';
		} else {
			$orig_ord = '';
			$ord_number = '';
		}
		$sql = 'SELECT ord_payment_received, ord_cc_last4, ord_status, ord_status_next, '
			.	'ord_payment_method, ord_cancelled_time, ord_number '
			.	'FROM orders WHERE ord_id = ' . $ord_id;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed when searching for order to pay:\r\n  Err: " . mysqli_error($conn)
				. "\r\n  SQL: " . $sql . "\r\n");
			$err = "We could not retrieve the order's information. If this problem\\n"
				.	"persists, please contact Tech Support at (877) 278-5188.";
		} elseif (mysqli_num_rows($qry) == 0) {
			$msg = "We could not find an order with that number. Please try again.";
			$ord_number = '';
			$ord_id = -1;
			$action = 'noord';
		} else {
			$row = mysqli_fetch_assoc($qry);
			extract($row);

			if (strlen($orig_ord) == 12 && $orig_ord != $ord_number) {
				$msg = "That order number does not match our records. Please verify the "
					. "letters and numbers you entered and try again.";
				$ord_number = '';
				$ord_id = -1;
				$action = 'noord';
			} elseif ($ord_status == "Cancelled" || $ord_status_next == "Cancelled") {
				$msg = "Order " . $ord_number . " was cancelled on " 
					. date('m d, Y', strtotime($ord_cancelled_time))
					. ". If you have questions, please contact ADI Support at (877) 278-5188.";
				$ord_number = '';
				$ord_id = -1;
				$action = 'abort';
			} elseif ($ord_payment_method == "(No Charge)") {
				$msg = "There is no charge for that order so no payment is needed.";
				$ord_number = '';
				$ord_id = -1;
				$action = 'abort';
			} elseif ($ord_payment_received == 'Y') {
				$msg = "Order " . $ord_number . " has already been paid.";
				$ord_number = '';
				$ord_id = -1;
				$action = 'abort';
			} elseif ($ord_payment_received == "H") {
				$msg = "A credit card ending in -" . $ord_cc_last4 . " has already been pre-approved "
					. "for order " . $ord_number . ".\\n"
					. "If you wish to use a different card, please contact ADI Support at "
					. "(877) 278-5188.";
				$ord_number = '';
				$ord_id = -1;
				$action = 'abort';
			} else {
				// start session and set needed vars
				SessionSet(true, 'adiLogin(pay)');
				$_SESSION['sn_order'] = $ord_id;
				$_SESSION['sn_user_name'] = "(Pay only)";
				session_write_close();
				setcookie('cc_test', 'terms', time()+3600, "/");
				setcookie('cc_from', 'adiLogin', time()+3600, "/");
				// redirect occurs after page header
			}
		} // end of record returned.
	} // end of good ord_id
} // end of action = pay

// Rest of your PHP logic...

?>

<!DOCTYPE HTML>
<html lang="en">
<head>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1">
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">



<meta charset="utf-8">
<meta http-equiv="Refresh" content="300;url=adiLogout.php">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Expires" content="0">
<meta http-equiv="Cache-control" content="no-cache">

<title>Resale Log In</title>

<!-- Bootstrap CSS -->
<link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">
var actn = "<?php echo $action;?>";
var via = <?php echo $via;?>;
var msg = "<?php echo $msg;?>";

if (msg > '') alert(msg);
msg = '';

if (actn == "abort") window.location.replace("adiLogout.php");

<?php if ($attempts > $maxAttempts) { ?>
    alert("Max tries exceeded. Click OK to Exit.");
    var lnk = "adiLogout.php?via=" + via;
    window.location.replace(lnk);
<?php } ?>

var redir = "<?php echo $success;?>";	
// this is user_status
// A=Active P=Password D=Disabled B=Blocked

if (actn == 'login' && (redir == 'A' || redir == 'B')) {
	var ur = "<?php echo $user_relationship;?>";
	var dt = "<?php if (GoodDate($user_terms_accepted)) echo 'Y'; else echo 'N';?>";
	var bb = "<?php echo $badboys;?>";
	if (bb == "Y") {
		var lnk = "adiLenderConfirm.php";
	} else if (ur == "Lender" && dt == "N") {
		var lnk = "adiUserInfo.php?terms=Y";
	} else {
		var lnk = "adiMain.php?from=login";
	}
	alert("Forwarding to " + lnk);
	window.location.replace(lnk);
}

if (actn == 'login' && redir == 'P') {
	var lnk = "adiPwdChange.php?fwd=main&via=" + via;
	window.location.replace(lnk);
}

function CancelLogin() {
	var via = document.getElementById("via").value;
	var url="index.php?via=" + via; // go to page
	window.location.replace(url);
}

function ChangedInput() {
	var u = document.getElementById('uname').value;
	var p = document.getElementById('pwd').value;
	if (u > '') {
		document.getElementById('activateLink').href =
			"mailto: support@adi-smartsource.com?subject=Deactivated Account"
			+ "&body=Please re-activate the account for the following user: "
			+ document.getElementById('uname').value;
	} else {
		document.getElementById('activateLink').href = "";
		document.getElementById('uname').focus();
	}
}

function NewUser() {
	var via = document.getElementById("via").value;
	var url="adiRegister.php?via=" + via; // go to page
	window.location.replace(url);
}

function SendPwd() {
	var info = document.getElementById('uname').value;
	if (info == '') {
		alert("Please enter your email address, then click the link again.");
		document.getElementById('uname').focus();
	} else {
		var tst = verifyEmail(info);
		if (tst > '') {
			alert("The email address does not appear to be valid.\n"
				+ "Reason: " + tst + "\n\nPlease try again.");
		} else {
			SubmitIt('pwd');
		}
	}
}

function ShowPrivacy() {
	var rand = Math.floor((Math.random() * 1000) + 1);
	var url = "adiPrivacy.html?r=" + rand;
	var atr = "width=650, height=750, resizable=yes, scrollbars=yes, toolbar=no, location=no, directories=no, status=no, menubar=no";
	window.open(url,"privacy" + rand,atr);
}

function SubmitIt(actn) {
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	document.adiLogin.submit();
}

function VerifyOrderNum() {
	document.getElementById('ord_id').value = -1;
	document.getElementById('PayBtn').disabled = true;
	
	var ctl = document.getElementById('ord_number');
	var ord = ctl.value;
	ord = ord.trim().toUpperCase().replace("-", "_").replace(" ", "_");
	ctl.value = ord;
	
	if (ord.length == 12 || ord.length == 8 || ord.length == 6) {
		// it's OK
	} else {
		alert("That order number is not valid.\nPlease try again.");
		ctl.value = '';
		return;
	}

	if (ord.length == 12) {
		var tst = ord.substring(0,3);
		if (tst != "CWD" && tst != "TST") {
			alert("That order number is not valid.\nPlease try again.");
			ctl.value = '';
			return;
		}
	}
	
	while (ord.charAt(0) == "0") {
		ord = ord.substr(1);
	}
	if (isNaN(ord)) {	
		alert("That order number is not valid.\nPlease try again.");
		ctl.value = '';
		return;
	}
	document.getElementById('ord_id').value = ord;
	document.getElementById('PayBtn').disabled = false;
	document.getElementById('PayBtn').focus();
}
</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">
</head>

<body id="myBody" class="bg-light">

<form name="adiLogin" action="adiLogin.php" method="post">
	<input type="hidden" name="action" id="action" value="<?php echo $action;?>" />
	<input type="hidden" name="via" id="via" value="<?php echo $via;?>" />
	<input type="hidden" name="ord_id" id="ord_id" value="<?php echo $ord_id;?>" />

	<div class="container">
		<div class="row justify-content-center">
			<div class="col-md-6">
				<h1 class="text-center">Please Log In</h1>
				<?php if ($cam_header > '') { ?>
					<p class="text-center text-primary" style="font-size:150%;"><b><?php echo $cam_header;?></b></p>
				<?php } ?>
				<?php if ($err > '') {
					trigger_error(str_replace("<br>", "  ", $err));
					$err = '<br>' . $err . '<br><br>We can be reached by phone at (877) 278-5188 or '
						. 'by email at <a href="mailto:support@adi-smartsource.com">support@adi-smartsource.com</a>.';

					$err .= '<br><br><span style="font-size:larger">'
						. '<a href="javascript: window.location.replace(' . "'adiLogout.php?via=" . $via . "'" . ')">Exit</a>';
					die($err);
				} ?>

				<div class="card my-4">
					<div class="card-body">
						<h4 class="card-title">Login</h4>

						<div class="form-group">
							<label for="uname">Email Address:</label>
							<input type="text" class="form-control" name="uname" id="uname" autocomplete="off"
								value="<?php echo $uname;?>" onchange="ChangedInput()" />
						</div>
						<div class="form-group">
							<label for="pwd">Password:</label>
							<input type="password" class="form-control" autocomplete="off" maxlength="16" 
								name="pwd" id="pwd" value="<?php echo $pwd;?>" onchange="ChangedInput()" />
						</div>

						<button type="button" class="btn btn-primary btn-block" id="cmdSubmit" 
							onclick="SubmitIt('login')">Log In</button>

						<p class="text-center my-3">
							<b>Forgotten your password?</b><br>
							Enter your email address above and click
							<a href="javascript: SendPwd()">here</a>.
						</p>

						<p class="text-center">
							<b>Account Disabled?</b><br>
							Enter your email above, then click <a id="activateLink" href="mailto: support@adi-smartsource.com?subject=Deactivated Account&body=Please re-activate the account for the following email address: ">here</a>.
						</p>
						<p class="text-center">
							<a href="javascript: ShowPrivacy()">Privacy Policy</a>
						</p>
					</div>
				</div>

				<div class="card my-4">
					<div class="card-body">
						<h4 class="card-title">Pay for an Order</h4>
						<p class="card-text">
							There's no need to register or log in. Enter the order number in the box below and click the "Pay" button.
						</p>
						<div class="input-group">
							<input type="text" name="ord_number" id="ord_number" class="form-control" 
								placeholder="Order Number" value="<?php echo $ord_number;?>" 
								onchange="VerifyOrderNum()" />
							<div class="input-group-append">
								<button class="btn btn-success" type="button" id="PayBtn" 
									onclick="SubmitIt('pay')" disabled>Pay</button>
							</div>
						</div>
					</div>
				</div>

			</div>
		</div>
	</div>

<script type="text/javascript">
	var actn = "<?php echo $action;?>";

	if (actn == "pay") {
		window.location.replace("adiPaymentTerms.php");
	}
	
	var eml = document.getElementById('uname').value;
	var pwd = document.getElementById('pwd').value;
	if (eml > '' && pwd > '') document.getElementById('cmd_submit').disabled = false;
	ChangedInput();

	var disabled = "<?php if($disabled > '') echo "Y"; else echo "N";?>";

	if (disabled == "Y") {
		document.getElementById('cmdSubmit').style.display = "none";
	}

	if (actn == "warn") {
		if (confirm("If you log in using your email instead of your user name, "
				+	"the program will treat you as a 'Public User' and you will "
				+	"not have access to your normal functionality.\n\n"
				+	"Click OK to continue as a Public User or Cancel to try again.")) {
			SubmitIt('override');
		} else {
			document.getElementById('uname').value = '';
		}
	}
	
	document.getElementById('action').value = '';
	document.getElementById('cmdSubmit').disabled = false;
	document.getElementById('cmdSubmit').focus();
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>