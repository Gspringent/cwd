<?php

include_once("adiInclude.php");
SessionSet(false, "eUnifyTransactions.php");

/*
	Calculates aged balances and outstanding charges by type. Use -1 for AccountID to retrieve
	for entire association.  Entering AccountId retrieves for just that account.
	
	2021-08-24
		Added message that this version includes special assessments.
		The one used for Approve Order, eUnifyBalances, does NOT.
	2021-08-21
		Tested version.
*/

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

function GetTransactions($assn=-1, $acct=-1, $dte='')
{
	global $cam, $url, $token, $trans, $err, $msg, $returned, $used, $bads;
	
	$returned = 0;
	$used = 0;
	// holds balances and aging
	$trans = array();
	// holds charge types, counts, and balances for that type.
	$types = array();
	
	if ($assn == -1) {
		$msg = "Missing AssociationId";
		return false;
	}
	if (strlen($assn) != 5 || !is_numeric($assn)) {
		$msg = "Invalid AssociationId (" . $assn . ")";
		return false;
	}
	
	// value of -1 will indicate ALL accounts in association
	if ($acct == -1) {
		// let it go
	} elseif (strlen($acct) != 7 || !is_numeric($acct)) {
		$msg = "Invalid AccountId (" . $acct . ")";
		return false;
	}
	
	if (!GoodDate($dte)) {
		$msg = "Invalid SinceDate (" . $dte . ")";
		return false;
	}
	
	if (!eUnifyLogIn("Transactions")) {
		// errors handled by that function.
		$msg = "eUnify login failed";
		return false;
	}
	
	// retrieve violations.
	$get = "GetAccountTransactionByAssociationList?TokenId=$token&AssociationID=$assn&SinceDate=$dte";
	$api = $url . $get;
					
	if (!$res = file_get_contents($api)) {
		// if fetch error occurs, try logging in again
		if (!eUnifyLogIn("Violations - Retry")) {
			$msg = 'Login Retry failed<br>';			
			return false;
		}
		// logged back in. try fetch again with new token.
		$get = "GetAccountTransactionByAssociationList?TokenId=$token&AssociationID=$assn&SinceDate=$dte";
		$api = $url . $get;
		if (!$res = file_get_contents($api)) {
			$msg = 'Bad API Retry get';
			return false;
		}
	}

	$obj = SimpleXML_Load_String($res);
	
// FirmTransType
// OpenAmount
// TransDate if still open to do aging
	
	foreach ($obj->AccountAllTransactionList as $aobj) {
	    $e = (array) $aobj; // data for one transaction
	    $tst = '';
	    if (!array_key_exists("OpenAmount", $e)) $tst = "Amount, ";
	    if (!array_key_exists("TransDate", $e)) $tst .= "Date, ";
	    if (!array_key_exists("FirmTransType", $e)) $tst .= "Type, ";
	    if (strlen($tst) > 0) {
	    	$tst = trim($tst, ", ");
	    	echo "<br>Missing " . $tst;
	    	continue;
	    }
		$amt = $e['OpenAmount'];
		$dte = $e['TransDate'];
		$typ = $e['FirmTransType'];
		if (!is_numeric($amt)) 	$tst = 'Amount, ';
		if (!GoodDate($dte))	$tst = 'Date, ';
		if (strlen($typ) == 0)	$tst = 'Type';
	    if (strlen($tst) > 0) {
	    	$tst = trim($tst, ", ");
	    	echo "<br>Invalid " . $tst;
	    	continue;
	    }
	     
    	if ($acct == -1 || $e['AccountId'] == $acct) {
			$returned++;
    		
    		if ($amt != 0) {
    			$used++;
				$over30 = 0;
				$over60 = 0;
				$over90 = 0;
				if (!array_key_exists($acct, $trans)) {
					$trans[$acct] = 
						array('Balance'=>0, 'Over30'=>0, 'Over60'=>0, 'Over90'=>0, 'Types'=>array());
				}
				$trans[$acct]['Balance'] = $trans[$acct]['Balance'] + $amt;
				if ($typ != "Payment") {
	    			if (GoodDate($e['TransDate'])) {
	    				$transdte = date('Y-m-d', strtotime($e['TransDate']));
	    				$dtenow = date('Y-m-d', time());
						$date1=date_create($transdte);
						$date2=date_create($dtenow);
						$diff=date_diff($date1,$date2,true);
						$diff = $diff->format("%a");
						if ($diff > 30) $over30 = $amt;
						if ($diff > 60) $over60 = $amt;
						if ($diff > 90) $over90 = $amt;
					}
					$trans[$acct]['Over30']  = $trans[$acct]['Over30'] + $over30;
					$trans[$acct]['Over60']  = $trans[$acct]['Over60'] + $over60;
					$trans[$acct]['Over90']  = $trans[$acct]['Over90'] + $over90;
				} // end of type is not Payment
				
				$types = $trans[$acct]['Types'];
				if (array_key_exists($typ, $types)) {
					$types[$typ]['Cnt'] = $types[$typ]['Cnt'] + 1;
					$types[$typ]['Amt'] = $types[$typ]['Amt'] + $amt;
				} else {
					$types[$typ] = array('Amt' => $amt, 'Cnt' => 1);
				}
				$trans[$acct]['Types'] = $types;
    		} // end of non-zero open amount
    	} // end of capture this transaction
	} // end of foreach $obj
	if (count($trans) == 0) $msg = "No open transactions found.";
	return true;
} // end of GetViolations()

global $cam, $url, $token, $trans, $err, $msg, $returned, $used, $bads;
$cam = 6; // CWD
$cam_code = 'CWD';
$token = '';
$url = 'https://ws.eunify.net/v2/eunifyinfows.asmx/';
$trans = array();
$err = '';
$assn = -1;
$msg = '';
$returned = 0;
$used = 0;
$success = false;

if (isset($_GET['assn'])) $assn = $_GET['assn'];
else $assn = NullPost('assn', -1);
if (isset($_GET['acct'])) $acct = $_GET['acct'];
else $acct = NullPost('acct', -1);
if (isset($_GET['since'])) $since = $_GET['since'];
else $since = NullPost('since', '2021-01-01');

$action = NullPost('action');

if ($action == 'fetch') {
	// validate
	// acct of -1 means all accounts for association
	if ($acct == -1) {
		// it's OK
	} elseif (strlen($acct) != 7 || !is_numeric($acct)) {
		$msg  = "Invalid AccountId (" . $acct . ")";
		$acct = -1;
	} 

	if ($acct > 0) {
		if (strlen($assn) != 5 || !is_numeric($assn)) {
			$conn = ConnectDB();
			$sql = 'SELECT ca_clients_id '
				.	'FROM ca1 INNER JOIN homes ON home_ca = ca_id '
				.	'WHERE home_cam = ' . $cam . ' AND home_acct = ' . $acct;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Bad query for home's eUnify CA code:\r\n  Err: " . $mysqli_error($conn)
					. "\r\n  SQL: " . $sql . "\r\n");
				$msg = 'FAILED! - Bad query';
			} else {
				if (mysqli_num_rows($qry) == 0) {
					$msg = 'FAILED! - No home/ca data returned for Acct # ' . $acct;
				} else {
					$row = mysqli_fetch_row($qry);
					$assn = $row[0];
				}
				mysqli_free_result($qry);
			}
			mysqli_close($conn);
		} // end of no assn
	} // end of account is there
		
	if (!GoodDate($since)) $since = '2021-01-01';
	
	if (strlen($msg) == 0) {
		// no errors so far
		$success = (GetTransactions($assn, $acct, $since));
		if ($success) {
			$msg = "Success!";
			if (count($trans) == 0) {
				if ($acct > 0) {
					$prt = $acct;
				} else {
					$prt = -1;
				}
				$trans[$prt] = array('Balance'=>0,'Over30'=>0,'Over60'=>0,'Over90'=>0,'Types'=>array());
			} else {
				$conn = ConnectDB();
				foreach($trans as $i => $a) {
					$t = $a['Types'];
					foreach ($t as $txt => $x) {
						if ($txt != "Payment") {
							$sql = 'SELECT * FROM `eunify_trans_types` WHERE `eu_trans` = "' . $txt . '"';
							$qry = mysqli_query($conn, $sql);
							if (!$qry) {
								trigger_error("Failed to look for eUnify transaction type:\r\n  Err: "
									. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
							} elseif (mysqli_num_rows($qry) == 0) {
								$sql = 'INSERT INTO `eunify_trans_types` (eu_trans) VALUES ("' . $txt . '")';
								$qry2 = mysqli_query($conn, $sql);
								// don't report failure
							}
							mysqli_free_result($qry);
						} // end of not Payment
					} // end of foreach type
				} // end of foreach trans
				mysqli_close($conn);
			} // end of open transactions found
		} else {
			$msg = 'FAILED! - ' . $msg;
		}
	} // end of no previous error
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
<title>Get Transactions</title>

<script src="adiInclude.js"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var msg = "<?php echo $msg;?>";

if (msg > '') 	alert(msg.replace('<br>', "\n"));

function ChangedAcct()
{
	var acct = document.getElementById('acct').value;
	var assn = document.getElementById('assn').value;
	if (acct == '' || acct < 1) {
		document.getElementById('acct').value = -1;
	} else {
		document.getElementById('assn').value = -1;
	}
}

function ChangedAssn()
{
	var acct = document.getElementById('acct').value;
	var assn = document.getElementById('assn').value;
	if (assn == '' || assn < 1) {
		document.getElementById('assn').value = -1;
	} else {
		document.getElementById('acct').value = -1;
	}
}

function SubmitIt(val) 
{
	if (val == undefined) val="";
	document.getElementById('action').value = val;
	EnableAllControls(document.eUnifyTransactions);
	document.eUnifyTransactions.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>
<body>
<div class="container">

<form name="eUnifyTransactions" action="eUnifyTransactions.php" method="post">

<?php 
PageHeader('eUnify Transactions', "Y");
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
	<table>
		<tr>
			<td style="height:30px"><b>eUnify AssociationId:</b>&ensp;</td>
			<td>
				<input type="text" name="assn" id="assn" value="<?php echo $assn;?>"
					onchange="ChangedAssn()" />
			</td>
		</tr>
		<tr>
			<td style="height:30px"><b>eUnify AccountId:</b>&ensp;</td>
			<td>
				<input type="text" name="acct" id="acct" value="<?php echo $acct;?>"
					onchange="ChangedAcct()" />
			</td>
		</tr>
		<tr>
			<td style="height:30px"><b>Since Date:</b>&ensp;</td>
			<td>
				<input type="text" name="since" id="since" value="<?php echo $since;?>" />
			</td>
		</tr>
		<tr>
			<td colspan="2" style="padding-top:20px; text-align:center">
				<input type="button" value="Fetch Transactions" onclick="SubmitIt('fetch')"/>
			</td>
		</tr>
	</table><?php
	
	if ($success) { ?>
		<p style="color:red"><b>This version includes Special Assessments. The one used on Approve order does not.</b></p>
		<p class="adiblue" style="font-size:110%; margin-bottom:0px"><b>Results -</b></p>
		<p style="margin-left:30px; margin-top:5px; margin-bottom:2px">
		<?php echo $returned . " transactions found having " . $used . " open invoices.";
		if ($bads > 0) echo ' There were ' . $bads . ' bad transactions.'; ?></p>
		<table style="margin-top:10px">
			<tr>
				<td style="text-align:right; padding-right:20px"><b>Account</b></td>
				<td style="text-align:right; padding-right:20px"><b>Balance</b></td>
				<td style="text-align:right; padding-right:20px"><b>Over 30</b></td>
				<td style="text-align:right; padding-right:20px"><b>Over 60</b></td>
				<td style="text-align:right; padding-right:20px"><b>Over 90</b></td>
			</tr><?php
		
		foreach($trans as $i => $a) {
			$details = ''; 			
			echo '<tr style="margin-top:10px">';
			echo '<td style="text-align:right; padding-right:20px">';
			if ($i == -1) echo '(Assn)'; else echo $i;
			echo '</td>';
			echo '<td style="text-align:right; padding-right:20px">' 
				. number_format($a['Balance'], 2) . '</td>';
			echo '<td style="text-align:right; padding-right:20px">' 
				. number_format($a['Over30'], 2) . '</td>';
			echo '<td style="text-align:right; padding-right:20px">' 
				. number_format($a['Over60'], 2) . '</td>';
			echo '<td style="text-align:right; padding-right:20px">' 
				. number_format($a['Over90'], 2) . '</td></tr>';
				
			if (count($a['Types']) == 0) {
				$details = '<tr><td colspan="5" style="padding-top:5px">(No outstanding charges.)'
					. '</td></tr>';
			} else {
				echo '<tr><td colspan="5" style="height:5px; font-size:10%"></td></tr>';
				foreach($a['Types'] as $t => $types) {
					$details .= '<tr>'
						. '<td style="text-align:right; padding-right:20px">' . $types['Cnt'] . '</td>'
						. '<td colspan="2" style="padding-right:20px">' . $t . 's</td>'
						. '<td style="text-align:right; padding-right:20px">'
						. number_format($types['Amt'],2) . '</td></tr>';
				}
				echo $details;
			}
		} // end of foreach ?>
		</table><?php
	} // end of success is true ?>
	<br><br>
</div>

<script type="text/javascript">
//	document.getElementById('acct').value = '';
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>


