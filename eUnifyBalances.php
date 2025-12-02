<?php

include_once("adiInclude.php");
//SessionSet(false, "eUnifyTransactions.php");

/*
	This page is an include file that holds functions for retrieving balances.
	Calculates aged balances and outstanding charges by type. 
	
	2021-08-24
		Tested version.
		Per CWD, do not include Special Assessments in any calculation.
*/

global $url, $token;
$token = '';
$url = 'https://ws.eunify.net/v2/eunifyinfows.asmx/';
	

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

function GetBalances($assn=-1, $acct=-1, $dte='')
{
	global $url, $token;
		
	if ($assn == -1) 
		return array('Err'=>"Missing AssociationId");
	if (strlen($assn) != 5 || !is_numeric($assn)) 
		return array('Err'=>"Invalid AssociationId (" . $assn . ")");
	
	// value of -1 will indicate ALL accounts in association
	if ($acct == -1) {
		// let it go
	} elseif (strlen($acct) != 7 || !is_numeric($acct)) {
		return array('Err'=>"Invalid AccountId (" . $acct . ")");
	}
	
	if (strlen($dte) == 0) {
		$dte = date('Y-m-d', time());
		$dte = date('Y-m-d', strtotime($dte . " - 2 years"));
	}
	
	if (!GoodDate($dte)) { 
		return array('Err'=>"Invalid SinceDate (" . $dte . ")");
	}
	
	if (!eUnifyLogIn('GetBalances()')) {
		// try one more time
		if (!eUnifyLogIn('GetBalances() retry')) {
			return array('Err'=>"eUnify login failed.");
		}
	}
	
	// holds balance, aging, and charge type/balance
	$trans = array('Balance'=>0,'Over30'=>0,'Over60'=>0,'Over90'=>0,'Types'=>array());
	
	// holds charge types, counts, and balances for that type.
	$types = array();
	
	// retrieve transactions.
	$get = "GetAccountTransactionByAssociationList?TokenId=$token&AssociationID=$assn&SinceDate=$dte";
	$api = $url . $get;
					
	if (!$res = file_get_contents($api)) {
		// if fetch error occurs, try logging in again
		if (!eUnifyLogIn("Balances - Fetch Retry")) {
			return array('Err'=>'Login Retry for fetch failed.');			
		}
		// logged back in. try fetch again with new token.
		$get = "GetAccountTransactionByAssociationList?TokenId=$token&AssociationID=$assn&SinceDate=$dte";
		$api = $url . $get;
		if (!$res = file_get_contents($api)) {
			return array('Err'=>"Bad API Fetch Retry");
		}
	}

	$obj = SimpleXML_Load_String($res);
	
// FirmTransType
// OpenAmount
// TransDate if still open to do aging
	
	foreach ($obj->AccountAllTransactionList as $aobj) {
	    $e = (array) $aobj; // data for one transaction

	    // skip this transaction if missing or invalid data.
	    $tst = '';
	    if (!array_key_exists("OpenAmount", $e)) $tst = "Amount, ";
	    if (!array_key_exists("TransDate", $e)) $tst .= "Date, ";
	    if (!array_key_exists("FirmTransType", $e)) $tst .= "Type, ";
	    if (strlen($tst) > 0) continue;

		$amt = $e['OpenAmount'];
		$dte = $e['TransDate'];
		$typ = $e['FirmTransType'];
		if (!is_numeric($amt)) 	$tst = 'Amount, ';
		if (!GoodDate($dte))	$tst = 'Date, ';
		if (strlen($typ) == 0)	$tst = 'Type';
	    if (strlen($tst) > 0) continue;
	     
    	if ($acct == -1 || $e['AccountId'] == $acct) {
    		// CWD specifically asked that Special Assessment balances not be included.
    		if ($amt != 0 && $typ != "Special Assessment") {
				$over30 = 0;
				$over60 = 0;
				$over90 = 0;
				$trans['Balance'] = $trans['Balance'] + $amt;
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
					$trans['Over30']  = $trans['Over30'] + $over30;
					$trans['Over60']  = $trans['Over60'] + $over60;
					$trans['Over90']  = $trans['Over90'] + $over90;
				
					$types = $trans['Types'];
					if (array_key_exists($typ, $types)) {
						$types[$typ] = $types[$typ] + $amt;
					} else {
						$types[$typ] = $amt;
					}
					$trans['Types'] = $types;
				} // end of type is not Payment
    		} // end of non-zero open amount
    	} // end of capture this transaction
	} // end of foreach $obj
	
// add any new charge types to table eUnify_trans_types
	$types = $trans['Types'];
	$conn = ConnectDB();
	
	foreach ($types as $t => $v) {
		$sql = 'SELECT * FROM `eunify_trans_types` WHERE `eu_trans` = "' . $t . '"';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed to look for eUnify transaction type:\r\n  Err: "
				. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
		} elseif (mysqli_num_rows($qry) == 0) {
			$sqls = 'INSERT INTO `eunify_trans_types` (eu_trans) VALUES ("' . $t . '")';
			$qry2 = mysqli_query($conn, $sqls);
			// don't report failure
		}
		mysqli_free_result($qry);
	} // end of types foreach
	mysqli_close($conn);
	return $trans;

} // end of GetBalances()
?>
