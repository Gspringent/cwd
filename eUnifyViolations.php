<?php

include_once("adiInclude.php");
SessionSet(true, "eUnify.php");

function eUnifyLogIn($calledby)
{
	// uses method LoginByFirm
	// set TokenId and return true if successful, false if not.
	
	// Set some credentials
	global $url, $token;
	
	$firm_id = '510';
	$password = 'E2ITTQ4R9';
	$authcode = 'I6361NW';
	$get = "LoginByFirm?FirmId=$firm_id&Password=$password&APIAuthCode=$authcode";
	$api = $url . $get;
	$res = file_get_contents($api);
	if (!$res) {
		trigger_error("Function eUnifyLogIn() for " . $calledby . ": No return from API.\r\n"
			. $api . "\r\n");
		return false;
	} 
	$obj = SimpleXML_Load_String($res);
	
	$token = (string)$obj->TokenId;
	return true;
}

function GetViolations($ca=-1, $acct=-1)
{
	global $url, $token, $vio, $err;
		
	if ($ca) == -1) {
		$err = "Missing AssociationId";
		return false;
	}
	if (strlen($ca) != 5 || !is_numeric($ca)) {
		$err = "Invalid AssociationId (" . $ca . ")";
		return false;
	}
	
	if (!eUnifyLogIn("Violations")) {
		// errors handled by that function.
		$err = "eUnify login failed";
		return false;
	}
	
	// retrieve violations.
	$get = "GetViolationsByAccount?TokenId=$token&AssociationID=$ca&AccountId=$acct";
	$api = $url . $get;
					
	if (!$res = file_get_contents($api)) {
		// if fetch error occurs, try logging in again
		if (!eUnifyLogIn("Violations - Retry")) {
			return 'Login Retry failed<br>';			
			mysqli_free_result($qry);
			mysqli_close($conn);
			return false;
		}
		// logged back in. try fetch again with new token.
		$get = "GetViolationsByAccount?TokenId=$token&AssociationID=$ca&AccountId=$acct";
		$api = $url . $get;
		if (!$res = file_get_contents($api)) {
			echo '<br>Bad API Retry get<br>';
			mysqli_free_result($qry);
			mysqli_close($conn);
			return false;
		}
	}

	$obj = SimpleXML_Load_String($res);
			
	foreach ($obj->AccountListAssoc as $aobj) {
	    $e = (array) $aobj; // data for one violation
	    
	} // end of foreach $obj
	return true;			
} // end of GetViolations()

global $cam, $cam_code, $url, $token, $vio, $err;
$cam = 6; // CWD
$cam_code = 'CWD';
$token = '';
$url = 'https://ws.eunify.net/v2/eunifyinfows.asmx/';
$vio = '';
$err = '';
$ca = -1;

if (isset($_GET['acct'])) $acct = $_GET['acct'];
else $acct = NullPost('acct', -1);

$action = NullPost('action');

if ($action = 'fetch') {
	// validate
	if ($acct > 0)
		if (strlen($acct) != 7 || !is_numeric($acct)) {
			echo "Invalid AccountId (" . $acct . ")";
			$acct = -1;
		} else {
			echo 'Started<br>';
			$conn = ConnectDB();
			$sql = 'SELECT home_acct, ca_clients_id FROM homes INNER JOIN ca1 ON home_ca = ca_id '
					'WHERE home_cam = ' . $cam . ' AND home_acct = ' . $acct;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Bad query for home's eUnify CA code:\r\n  Err: " . $mysqli_error($conn)
					. "\r\n  SQL: " . $sql . "\r\n");
				echo 'FAILED! - Bad query';
			} else {
				if (mysqli_num_rows($qry) == 0) {
					echo 'FAILED! - No home/ca data returned for Acct # ' . $acct;
				} else {
					if (GetViolations($ca, $acct)) {
						echo 'Success!<br>' . $vio;
					} else {
						echo 'FAILED! - ' . $err;
					}
				}
				mysqli_free_result($qry);
			}
			mysqli_close($conn);
		} // end of valid account number
	} // end of acct > 0
} // end of action = fetch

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
<title>Get Violations</title>

<script src="adiInclude.js"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var msg = "<?php echo $msg;?>";

if (msg > '') 	alert(msg);

function SubmitIt(val) 
{
	if (val == undefined) val="";
	document.getElementById('action').value = val;
	EnableAllControls(document.eUnifyViolations);
	document.eUnifyViolations.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>
<body>
<div class="container">

<form name="eUnifyViolations" action="eUnifyViolations.php" method="post">

<?php 
PageHeader('eUnify Violations', "N");
if ($err > '') { 
	trigger_error(str_replace("<br>", "  ", $err));		
	$err = '<br>' . $err . '<br><br>'
		. '<a href="javascript: window.close()">Close</a>';
	die($err);
} ?>

<input type="hidden" name="action"	id="action"	value="<?php echo $action;?>" />
<div style="margin-top:20px; margin-left:10px">
	<p style="text-align:right">
		<a href="adiMain.php">Main Menu</a>
	</p>
	<span style="vertical-align:middle"><b>Enter eUnify AccountId:</b></span>&ensp;
	<input type="text" name="acct" id="acct" value="<?php echo $acct;?>" />
	&emsp;<input type="button" value="Fetch Violations" onclick="SubmitIt('fetch')"/>
</div>

<script type="text/javascript">
	document.getElementById('acct').value = '';
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>


