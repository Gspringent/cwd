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

function CheckHomes()
{
	global $cam, $cam_code, $url, $token;
		
	if (!eUnifyLogIn("CheckHomes - Initial")) {
		// errors handled by that function.
echo 'eU login failed<br>';		
		return false;
	}
	
	$conn = ConnectDB();
	$sql = 'SELECT home_acct, home_id, ca_clients_id '
		.	'FROM homes INNER JOIN ca1 ON home_ca = ca_id '
		.	'WHERE home_cam = 6 and home_active = "Y" and home_street = ""';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		echo 'Homes query failed<br>';
		mysqli_close($conn);
		return false;
	}	
	while($row = mysqli_fetch_assoc($qry)) {
		$row = ReadPrep($row);
		extract($row);
		echo $home_acct . '&ensp;';
		if (strlen($home_acct) != 7 || !is_numeric($home_acct)) {
			echo '&nbsp;&nbsp;INVALID!<br>';
			continue; // skips this home.
		}
	
		// retrieve homes data from eUnify for this association and load specific values into array.
		// use the ca_clients_id field as the AssociationId parameter.
		$get = "GetAccountListAssoc?TokenId=$token&AssociationID=$ca_clients_id";
		$api = $url . $get;
					
		if (!$res = file_get_contents($api)) {
			// if fetch error occurs, try logging in again
			if (!eUnifyLogIn("CheckHomes - Retry")) {
				echo '<br>Login Retry failed<br>';			
				mysqli_free_result($qry);
				mysqli_close($conn);
				return false;
			}
			// logged back in. try homes fetch again with new token.
			$get = "GetAccountListAssoc?TokenId=$token&AssociationID=$ca_clients_id";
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
			$mybad = false;
		    // convert the object to an array
		    $e = (array) $aobj; // data for one home
		    if ($home_acct == $e['AccountId']) {
		    	echo " - Matched";
	    		$myaddr = $e['UnitAddress'];
	    		$mine = explode(' ', $myaddr);
	    		if (count($mine) < 2) {
	    			$mybad = true;
	    		} else {
	    			$mine = str_split($mine[0]);
	    			$tst = false;
	    			foreach ($mine as $chr) {
	    				if (is_numeric($chr)) {
	    					$tst = true;
	    					break;
	    				}
	    			}
	    			if (!$tst) $mybad = true;
	    		}
	    		
		    	if ($mybad) {
		    		echo "<br>Missing/Invalid UnitAddress: ". $e['AccountId'] . '<br>'
		    			. "&nbsp;&nbsp;" . $e['UnitAddress'] . '<br>';
			    	break;
		    	} else {
		    		$eUaddr = $e['UnitAddress'];
		    		$x = 0;
		    		$eUaddr = trim(str_replace("  ", " ", $eUaddr, $x));
					$commas = substr_count($eUaddr, ",");
					if ($commas > 1) {
						// break into components
						$split = explode(" ", $eUaddr);
						// remove commas until only 1 left.
						while($commas > 1) {
							foreach ($split as $i => $tst) {
								$tst = str_replace(",", "", $tst, $x);
								$commas = $commas - $x;
							}
						}
						// put back together
						$eUaddr = implode(" ", $split);
					} // end of commas > 1
				
		    		// build components by parsing address
		    		$t = explode(' ', $eUaddr);
		    		$e['UnitStreetNumber'] = $t[0];
		    		unset($t[0]);
		    		$s = implode(' ', $t);
		    		if (strlen($s) > 0) {
			    		$pos = strpos($s, ",");
			    		if ($pos === false) {
			    			$e['UnitDoor'] = '';
			    			$e['UnitStreetName'] = $s;
			    		} else {
			    			$e['UnitDoor'] = trim(substr($s, $pos+2));
			    			$e['UnitStreetName'] = trim(substr($s, 0, $pos));
			    		}
			    	} else {
			    		if (strlen($whybad) > 0) $whybad .= ", ";
			    		echo "<br>Insufficient address: " . $e['UnitAddress'] . '<br>';
			    		break;
			    	}
					
					
					// update the home		
					$sql2 = 'UPDATE homes SET '
						. 'home_street = "' . $e['UnitStreetName'] . '" '
						. ' WHERE home_id = ' . $home_id;
					$qry2 = mysqli_query($conn, $sql2);
					if (!$qry2) {
						trigger_error("Function CheckHomes() - Update failed for AccountId "
							. $acct . ":\r\n  Err: " . mysqli_error($conn) 
							. "\r\n  SQL: " . $sql2 . "\r\n");
						mysqli_free_result($qry);
						mysqli_close($conn);
						return false;
					}
					echo " - Updated<br>";
					break;
			    } // end of good address.
			    break;
			} // end of account number match
		} // end of foreach $obj			
	} // end of read while for homes.
	mysqli_free_result($qry);
	mysqli_close($conn);
	return true;	
} // end of CheckHomes()

global $cam, $cam_code, $url, $token;
$cam = 6; // CWD
$cam_code = 'CWD';
$token = '';
$url = 'https://ws.eunify.net/v2/eunifyinfows.asmx/';

echo 'Started<br>';
if (CheckHomes()) echo 'Success';
else echo 'FAILED!';

?>

