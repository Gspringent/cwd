<?php
require_once 'swiftmailer-5.x/lib/swift_required.php';
set_time_limit(60);

/*
	2024-08-08 - Replaced all ADI emails with new ones.

Some notes:
	Function AddToMsg() adds a note to field $eUmsg. If 2nd param is true, message is displayed.

	Login variables
		FirmId: 510
		Password: E2ITTQ4R9
		AuthCode: I6361NW
		Web Service Url: https://ws.eunify.net/v2/eUnifyInfoWS.asmx
*/

function AddToMsg($txt='', $show=false) {
	global $eUmsg;
	$eUmsg .= $txt;
	if ($show) {
//		echo '<script type="text/javascript">alert("' . $eUmsg . '");</script>';
//		echo $eUmsg;
	}
}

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
		AddToMsg('<br>No return from API log in. Called by ' . $calledby . '.', true);
		return false;
	}
	$obj = SimpleXML_Load_String($res);

	$token = (string)$obj->TokenId;
	return true;
}


function RJust($n=0, $l=5) {
	$txt = str_pad($n, $l, " ", STR_PAD_LEFT);
	return str_replace(" ", "&nbsp;", $txt);
}


function CheckHomes($ca_id=0, $ca_clients_id='')
{
/*
  Updates homes for an association. Returns true if successful, false if not.

  IT MAY BE THAT METHOD GetReSales WILL MAKE THIS EASIER.
  We'll have to see what data it contains when documentation is available.
  Even then, we'll have to check for new homes being added.

  Fields we use:
	AccountId
	UnitId
	LegalName
	isFormerOwner
	UnitAddress
	UnitStreetNumber
	UnitStreetName
	UnitDoor
	UnitCity
	UnitState
	UnitPostalCode
	ARType
	LastUpdate

  UnitId contains a key for each unique home/unit (address). That value will be placed
 	 into our home_match_id field and used for updating owner.
  Field isFormerOwner contains "true" or "false". We must be sure that we update only
 	 from the "false" values.
  WE CANNOT USE THE INDIVIDUAL ADDRESS COMPONENT FIELDS. UnitStreetAddress and UnitDoor
  	do not not contain reliable information. We must parse UnitAddress. If home has a
  	unit number, it is separated by a comma. If UnitAddress is not there, we can't match
  	or update.
  Names come from single field LegalName. We normally store as first and last but all
     attempts to parse reliably failed. In ResaleDocPro, first name will be blanked and Legal Name
     will be move to last name.
  eUnify does not provide the county. If adding a new home record, use value from ca1.

  Load the required data from homes table into an array $adi. This will reduce hits
 	on mySQL as only those homes changing will require an additional query to update,
 	versus fetching every one individually and then updating if changed.
  Field home_match_id is the eUnify unit key, so it must have a value and that value
 	must be a 7-digit number. If home_match_id is blank (or invalid), we must get it based
    upon the eUnify account number before trying the array matches. If the home's account
    number is also not valid (Jenark number), we try to match by address.
  Address matches were not completely reliable due to the bad data in eUnify's components.
    Modified on 7/30/2021 to use parsed UnitAddress.
*/

	if (!is_numeric($ca_id) || $ca_id < 1) {
		AddToMsg('<br>Association ca_id of ' . $ca_id . ' is invalid.', true);
		return false;
	}

	// Skip if bad ca_clients_id.
	if (strlen($ca_clients_id) != 5 || !is_numeric($ca_clients_id)) {
		AddToMsg('<br>The eUnify association ID in our database (' . $ca_clients_id . ') is invalid!', true);
		return false;
	}
	set_time_limit(60);
	
	global $eUmsg, $token, $url;
	$eUmsg = '';
	$token = '';
	$url = 'https://ws.eunify.net/v2/eUnifyInfoWS.asmx/';
	
	$adi 	= array();
	#eU		= array();
	$skipped = array();
	$dropped = array();
	$useAcct = array();
	$useAddr = array();
	
	$eu_read 	= 0;
	$eu_skip 	= 0;
	$eu_bad  	= 0;
	$eu_good 	= 0;
	$eu_lacking = 0;
	$adi_homes	= 0;
	$added   	= 0;
	$accts	 	= 0;
	$addrs	 	= 0;
	$unmatched 	= 0;
	$unmatched_text = '';
	$matched	= 0;
	$deactivated= 0;
	$updated	= 0;
	$addr_text 	= '';
	$conn = ConnectDB();

	AddToMsg('Checking association ' . $ca_clients_id . ' for home updates...<br>');

	$sql = "TRUNCATE TABLE eunify_bad_info";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Unable to empty bad info table:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n");
		AddToMsg("<br>Unable to empty bad info table. Aborted.", true);
		mysqli_close($conn);
		return false;
	}
	
	$sql = "TRUNCATE TABLE eunify_updates";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Unable to empty updates table:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n");
		AddToMsg("<br>Unable to empty updates table. Aborted.", true);
		mysqli_close($conn);
		return false;
	}
	
	$sql = "TRUNCATE TABLE eunify_unmatched";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Unable to empty unmatched table:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n");
		AddToMsg("<br>Unable to empty unmatched table. Aborted.", true);
		mysqli_close($conn);
		return false;
	}
	
	// Fetch association data. Our ca_clients_id is their AssociationId.
	$sql = 'SELECT ca_id, ca_cam, ca_alias, ca_city, ca_state, ca_zip, ca_county, ca_active, client_ca_id '
			. 'FROM ca1 LEFT JOIN eunify_donotprocess ON cam_id = 6'
			. ' AND ca_clients_id = client_ca_id '
			. 'WHERE ca_clients_id = "' . $ca_clients_id . '"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Function CheckHomes() - Query for association data failed:\r\n"
			. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
		AddToMsg('<br>Query for ResaleDocPro association data failed.', true);
		mysqli_close($conn);
		return false;
	}

	if (mysqli_num_rows($qry) == 0) {
		trigger_error('Function CheckHomes(): No association data returned for ca_id ' . $ca_id . '.');
		AddToMsg('<br>No ResaleDocPro association data found.', true);
		mysqli_free_result($qry);
		mysqli_close($conn);
		return false;
	}

	if (mysqli_num_rows($qry) > 1) {
		$txt = '';
		while ($row = mysqli_fetch_assoc($qry)) {
			ReadPrep($row);
			extract($row);
			$txt .= '  ' . $ca_id . ' - ' . $ca_alias . '\n';
		}
		trigger_error('Function CheckHomes(): Multiple associations found with ca_clients_id of "' . $ca_clients_id . '":\n' . $txt . '\n');
		AddToMsg('<br>Multiple associations found with eUnify ID of ' . $ca_clients_id . '.<br>' . $txt 
			. 'This must be fixed.', true);
		mysqli_free_result($qry);
		mysqli_close($conn);
		return false;
	}
	
	$row 	= mysqli_fetch_assoc($qry);
	$row 	= ReadPrep($row);
	extract($row);
	
	if (!is_null($client_ca_id) && strlen($client_ca_id) > 0) {
		AddToMsg('<br>This association is on the do-not-process list. The homes cannot be updated.', true);
		mysqli_free_result($qry);
		mysqli_close($conn);
		return false;
	}
	if ($ca_active == 'N') {
		AddToMsg('<br>This association is not active in ResaleDocPro. The homes cannot be updated.', true);
		mysqli_free_result($qry);
		mysqli_close($conn);
		return false;
	}
	
	// retrieve homes data from eUnify for this association and load specific values into array.
	// use the ca_clients_id field as the AssociationId parameter.

	if (!eUnifyLogIn("CheckHomes - Initial")) {
		// errors handled by that function.
//		AddToMsg('<br>eUnify login failed. Cannot update homes.', true);
		return false;
	}

	$get = "GetAccountListAssoc?TokenId=$token&AssociationID=$ca_clients_id";
	$api = $url . $get;
	$res = file_get_contents($api);
		
	// if fetch error occurs, try logging in again.
	if (!$res) {
		trigger_error("No return from eUnify for association " . $ca_clients_id . '. Logging in again.');
		if (!eUnifyLogIn("CheckHomes - Retry")) {
			trigger_error('Function CheckHomes() - Login retry failed.');
			AddToMsg('<br>Unify login retry failed. Update aborted.', true);
			mysqli_free_result($qry);
			mysqli_close($conn);
			return false;
		}
		
		// logged back in. try homes fetch again with new token.
		$get = "GetAccountListAssoc?TokenId=$token&AssociationID=$ca_clients_id";
		$api = $url . $get;
		if (!$res = file_get_contents($api)) {
			trigger_error("Function CheckHomes(): Second attempt to retrieve eUnify homes failed:\r\n"
				. "  CA ". $ca_id . ", " . $ca_alias . ", their code " . $ca_clients_id . "\r\n");
			AddToMsg('<br>Second eUnify data fetch attempt failed. Update aborted.', true);
			mysqli_free_result($qry);
			mysqli_close($conn);
			return false;
		}
	}

	$obj = SimpleXML_Load_String($res);
	foreach ($obj->AccountListAssoc as $aobj) {
		$whybad = '';
		// these will replace the $e[] fields
		$eUname = '';
		$eUaddr = '';
		$eUcity = '';
		$eUstate= '';
		$eUzip	= '';

		// convert the object to an array
		$e = (array) $aobj;
		if (count($e) == 0) {
			break;
		}
		
		$eu_read++;

		// Validate & Prep data:

		// eUnify primary key, so it must be there.
		if (!array_key_exists("UnitId", $e) || !is_numeric($e['UnitId'])) {
			continue;
		}

		// isFormerOwner values of 'true' are not processed.
		if (!array_key_exists("isFormerOwner", $e)) $e['isFormerOwner'] = 'false';
		if ($e['isFormerOwner'] == 'true') {
			$eu_skip++;
			continue;
		}

		// LegalName field is needed, even if blank.
		if (!array_key_exists('LegalName', $e)) $e['LegalName'] = '';
		if (strlen($e['LegalName']) == 0) {
			$e['LegalName'] = "(missing)";
			$whybad = "Missing LegalName";
		} else {
			$eUname = $e['LegalName'];
			// some of the names have double quotes. remove.
			$x = 0;
			$eUaddr = trim(str_replace("  ", " ", $eUaddr, $x));
			if ($x > 0) {
				if (strlen($whybad) > 0) $whybad .= ", ";
				$whybad .= "Extra spaces in LegalName";
			}
			$x = 0;
			$eUname = trim( str_replace('"', "'", $eUname, $x) );
			if ($x > 0) {
				if (strlen($whybad) > 0) $whybad .= ", ";
				$whybad = "Double quotes in LegalName";
			}
		}

		// We must have an address for the unit. The individual components in eUnity are
		//	not reliable, so we must parse from UnitAddress.
		// If UnitAddress is not there, don't process.
		$bad = false;
		$e['UnitStreetNumber'] = '';
		$e['UnitStreetName'] = '';
		$e['UnitDoor'] = '';

		$mybad = false;
		if (!array_key_exists("UnitAddress", $e) || strlen(trim($e['UnitAddress'])) == 0) {
			$e['UnitAddress'] = '(missing)';
			$mybad = true;
		} else {
			// address must have at least 2 parts (house & street) and first part of
			//   address must contain at least 1 digit.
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
		}
		if ($mybad) {
			if (strlen($whybad) > 0) $whybad .= ", ";
			$whybad .= "Missing/Invalid UnitAddress";
			$bad = true;
		} else {
			$eUaddr = $e['UnitAddress'];
			$x = 0;
			$eUaddr = trim(str_replace("  ", " ", $eUaddr, $x));
			if ($x > 0) {
				if (strlen($whybad) > 0) $whybad .= ", ";
				$whybad .= "Extra spaces in UnitAddress";
			}
			$commas = substr_count($eUaddr, ",");
			if ($commas > 1) {
				if (strlen($whybad) > 0) $whybad .= ", ";
				$whybad .= "Multiple commas in UnitAddress";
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
			}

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
				$whybad .= "Insufficient address";
				$e['UnitDoor'] = '';
				$e['UnitStreetName'] = '';
				$bad = true;
			}
		} // end of address there.

		// If city/state/zip not provided, use what's in CA record.
		if (!array_key_exists('UnitCity', $e) || strlen(trim($e['UnitCity'])) == 0) {
			$e['UnitCity'] = '(missing)';
			if (strlen($whybad) > 0) $whybad .= ", ";
			$whybad .= "Missing UnitCity";
			if (strlen($ca_city) == 0) {
				$bad = true;
			} else {
				$eUcity = $ca_city;
			}
		} else {
			$eUcity = $e['UnitCity'];
		}

		if (!array_key_exists('UnitState', $e) || strlen(trim($e['UnitState'])) == 0) {
			$e['UnitState'] = '(missing)';
			if (strlen($whybad) > 0) $whybad .= ", ";
			$whybad .= "Missing UnitState";
			if (strlen($ca_state) == 0) {
				$bad = true;
			} else {
				$eUstate = $ca_state;
			}
		} else {
			$eUstate = $e['UnitState'];
			if ($eUstate == "XX") {
				if (strlen($whybad) > 0) $whybad .= ", ";
				$whybad .= "Invalid UnitState";
				$eUstate = $ca_state;
			}
		}

		if (!array_key_exists('UnitPostalCode', $e) || strlen(trim($e['UnitPostalCode'])) == 0) {
			$e['UnitPostalCode'] = "(missing)";
			if (strlen($whybad) > 0) $whybad .= ", ";
			$whybad .= "Missing UnitPostalCode";
			if (strlen($ca_zip) == 0) {
				$bad = true;
			} else {
				$eUzip = $ca_zip;
			}
		} else {
			$eUzip= $e['UnitPostalCode'];
			if ($eUzip == '99999') {
				if (strlen($whybad) > 0) $whybad .= ", ";
				$whybad .= "Invalid UnitPostalCode";
				$eUzip = $ca_zip;
			}
		}

		if ($bad) {
			$skipped[$e['UnitId']] = $e['AccountId'];
			$eu_lacking++;
		}

		// if changes were made, add record
		$eUcsz = trim($eUcity . ' ' . $eUstate . ' ' . $eUzip);
		$tst = trim($e['UnitCity'] . ' ' . $e['UnitState'] . ' ' . $e['UnitPostalCode']);

		if (strlen($whybad) > 0 || $eUname != $e['LegalName']
				|| $eUaddr != $e['UnitAddress'] || $eUcsz != $tst ) {
			// there are differences between retrieved and fixed.
			$whybad = str_replace("Missing UnitCity, Missing UnitState, Missing UnitPostalCode",
				"Missing City/State/Zip", $whybad);
			if (strlen($whybad) == 0) $whybad = "Corrected input";

			$sql = "INSERT INTO eunify_bad_info ( eu_ca, eu_acct, eu_name, fixed_name,"
				. " eu_addr, fixed_addr, eu_csz, fixed_csz, eu_note ) VALUES ( "
				. $ca_clients_id . ", " . $e['AccountId'] . ", ";
			if (strpos($e['LegalName'], '"') !== false) {
				$sql .= "'" . $e['LegalName'] . "', ";
			} else {
				$sql .= '"' . $e['LegalName'] . '", ';
			}
			$sql .= '"' . $eUname . '", "' . $e['UnitAddress'] . '", "' . $eUaddr . '", '
				. '"' . $tst . '", "' . $eUcsz . '", "' . $whybad . '" )';
			$qry2 = mysqli_query($conn, $sql);
			if (!$qry2) {
				trigger_error("Function CheckHomes(): Failed to insert bad eUnify info:\r\n"
					. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql2 . "\r\n");
				AddToMsg("<br>Failed to insert bad eUnify info into table. Aborted.", true);
				mysqli_close($conn);
				return false;
			}
		}
		// add data to main array
		$e['LegalName']		= $eUname;
		$e['UnitAddress'] 	= $eUaddr;
		$e['UnitCity']		= $eUcity;
		$e['UnitState']		= $eUstate;
		$e['UnitPostalCode']= $eUzip;
		$eU[$e['UnitId']] = $e;
	} // end of foreach object

	if ($eu_read == 0) {
		AddToMsg('<br>No eUnify homes found. Cannot continue.', true);
		mysqli_close($conn);
		return false;
	} else {
		AddToMsg(RJust($eu_read) . ' eUnify homes found.<br>');
	}

	AddToMsg(RJust(count($eU)) 	. ' eUnify current owner homes.<br>');
	AddToMsg(RJust($eu_lacking)	. ' eUnify homes with invalid address.<br>');

	// Insignia has 708 homes as of 7/19/21
	if (count($eU) > 750) {
		AddToMsg("<br>Too many eUnify homes (" . count($eU) . ") returned. Aborting.", true);
		mysqli_close($conn);
		return false;
	}

	$eu_good = count($eU);

	// Load the active homes in ResaleDocPro for this association into an array.
	$sql = 'SELECT home_id, home_cam, home_ca, home_acct, home_match_id, home_house, home_street, '
		.	'home_unit, home_city, home_state, home_zip, home_owner_first, home_owner_last, '
		.	'home_last_update, home_inactive_reason '
		.	'FROM homes '
		. 	'WHERE home_ca = ' . $ca_id . ' AND home_active = "Y"';
	$qry2 = mysqli_query($conn, $sql);
	if (!$qry2) {
		trigger_error("Function CheckHomes() - Failed to retrieve ResaleDocPro homes for CA "
			. $ca_id . ":\r\n  Err: " . mysqli_error($conn) . "\r\n  SQL:  " . $sql . "\r\n");
		AddToMsg("<br>Failed to fetch ResaleDocPro homes for this association.", true);
		mysqli_close($conn);
		return false;
	}

	$adi_homes = mysqli_num_rows($qry2);
	AddToMsg(RJust($adi_homes) . " active homes in ResaleDocPro.<br>");

	if ($adi_homes > 0) {
		// load association homes into array.
		while ($row2 = mysqli_fetch_assoc($qry2)) {
			$row2 = ReadPrep($row2);
			$eUkey  = $row2['home_match_id'];
			$adiKey = $row2['home_acct'];
			$homeID = $row2['home_id'];

			// Both eUnify UnitId and AccountId are 7 digits.
			if (strlen($eUkey) == 7 && is_numeric($eUkey)) {
				// Needed update data is present.
				$adi[$eUkey] = $row2;
				$matched++;

			} else if (strlen($adiKey) == 7 && is_numeric($adiKey)) {
				// add eUkey using account number match
				$useAcct[$adiKey] = $row2;
			} else {
				// Must be matched by address.
				$useAddr[$homeID] = $row2;
			}
		} // end of while for homes array load
	} // end of there are homes.
	
	mysqli_free_result($qry2);

	if (count($useAcct) > 0) {
		// update the home record and the main array with the correct match id by
		//	scanning the eUnify array for a match to the account number.
		// if not found, add to array useAddr to be checked that way.

		foreach($useAcct as $adiacct => $a) {
			$found = false;
			foreach($eU as $key => $e) {
				if ($e['AccountId'] == $adiacct) {
					$accts++;

					// dont add to main array unless update is successful for only 1 record.
					$a['home_match_id'] = $key;
					$sql2 = 'UPDATE homes SET '
						. 'home_match_id = ' . $key;
					if (strlen($e['LegalName']) > 0) {
						$sql2 .= ', home_owner_first = "", home_owner_last = "' . $e['LegalName'] . '"';
					}
					$sql2 .= ' WHERE home_cam = ' . $a['home_cam']
						. ' AND home_ca = ' . $a['home_ca']
						. ' AND home_acct = "' . $adiacct . '" '
						. ' AND home_active = "Y"';
					$qry2 = mysqli_query($conn, $sql2);
					if (!$qry2) {
						trigger_error("Function CheckHomes(): Failed to update database home_match_id "
							. "with eUnify UnitId by home_acct:\r\n  Err: " . mysqli_error($conn)
							. "\r\n  SQL: " . $sql2 . "\r\n");
						AddToMsg("<br>Failed to update database home_match_id for account " . $adiacct . " to "
							. $key . '. Aborted.', true);
						mysqli_free_result($qry);
						mysqli_close($conn);
						return false;
					}

					// if more than 1 record was updated, there is a major problem
					$affected = mysqli_affected_rows($conn);
					if ($affected > 1) {
						$txt = "Function CheckHomes(): " . $affected . " HOMES UPDATED WHEN ADDING "
							. "MATCH ID:\r\n  SQL: " . $sql2 . "\r\n";
						trigger_error($txt);
						AddToMsg('<br>' . $affected . ' Homes updated when adding match_id of ' . $key 
							. ' for account ' . $adiacct . '. Aborted.', true);
						mysqli_free_result($qry);
						mysqli_close($conn);
						return false;

					} elseif ($affected == 0) {
						// should never happen, but just in case.
						// record not updated - will be matched by address (see below)
						break;

					} else {
						// single home record was successfully updated.
						// add element to adi array and go to next one.
						$adi[$key] = $a;
						$found = true;
						break;
					}
				} // end of account number match
			} // end of eU foreach

			if (!$found) {
				// add to address match list
				$useAddr[$a['home_id']] = $a;
			}
		} // end of foreach useAcct
	} // end of match by account > 0

	if (count($useAddr) > 0) {
		// There is no valid home_match_id or home_acct. We must lookup in eUnify data by address.
		// This is not terribly reliable, but we need to try.
		// If no eUnify address is available, it won't be matched.
		foreach ($useAddr as $i => $a) {
			$adiaddr = trim($a['home_house'] . ' ' . $a['home_street']);
			if (strlen(trim($a['home_unit'])) > 0) $adiaddr = $adiaddr . ', ' . trim($a['home_unit']);
			$adiaddr = str_replace("  ", " ", $adiaddr);
			$found = false;

			foreach ($eU as $id => $e) {
				// blank address were bypassed and problem addresses fixed
				//	when originally retrieved.
				$eUaddr = $e['UnitAddress'];

				if (strtoupper($eUaddr) == strtoupper($adiaddr)) {
					$addrs++;

					// update the home record.
					$sql2 = 'UPDATE homes SET '
						. 'home_acct = "' . $e['AccountId'] . '", '
						. 'home_match_id = "' . $id . '"';
					if (strlen($e['LegalName']) > 0) {
						$sql2 .= ', home_owner_first = "", home_owner_last = "' . $e['LegalName'] . '"';
					}
					$sql2 .= ' WHERE home_id = ' . $i;
					$qry2 = mysqli_query($conn, $sql2);
					if (!$qry2) {
						trigger_error("Function CheckHomes(): Failed to update our home info "
							. "with eUnify info using address match:\r\n  Err: "
							. mysqli_error($conn) . "\r\n  SQL: " . $sql2 . "\r\n");
						AddToMsg("<br>Failed to update our home info with eUnify info for account "
							. $e['AccountId'] . ". Aborted.", true);
						mysqli_free_result($qry);
						mysqli_close($conn);
						return false;
					}

					$found = true;
					// add to adi array
					$a['home_acct'] = $e['AccountId'];
					$a['home_match_id'] = $e['UnitId'];
					$a['home_owner_first'] = '';
					$a['home_owner_last'] = $e['LegalName'];
					$adi[$e['UnitId']] = $a;

					// add changes record
					$sql = 'INSERT INTO eunify_updates '
						.	'(eu_ca, eu_name, eu_home, eu_unit, eu_acct, eu_changes) '
						.	'VALUES (' . $ca_id . ', '
						.	'"' . $ca_alias . '", '
						.	$a['home_id'] . ', '
						.	$e['UnitId'] . ', '
						.	'"' . $e['AccountId'] . '", '
						.	'"Updated ResaleDocPro home using address match." )';
					$qry3 = mysqli_query($conn, $sql);
					if (!$qry3) {
						trigger_error("Function CheckHomes() - Failed to insert changes record "
							. "for address match account and match ID update:\r\n"
							. '  Err: ' . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
						AddToMsg('<br>Failed to insert changes record for address match. Aborted.', true);
						mysqli_free_result($qry); // for CAs query
						mysqli_close($conn);
						return false;
					}
					break;
				} // end of address match
			} // end of eU loop

			if (!$found) {
				// home will be deactivated.
				// insert into unmatched table.
				$unmatched_text .= RJust("", 4) . "Acct# " . $a['home_acct'] . '&emsp;'
					. $adiaddr . "\n";
				$unmatched++;
				$sql = 'INSERT INTO eunify_unmatched '
					. 'SELECT home_id, home_cam, ca_alias, home_ca, ca_clients_id, home_acct,'
					. ' home_match_id, home_owner_last, home_owner_first, home_house, home_street,'
					. ' home_unit, home_city, home_state, home_zip, "' . $adiaddr . '" '
					. 'FROM homes LEFT JOIN ca1 ON ca_id = home_ca '
					. 'WHERE home_id = ' . $a['home_id'];
				$qry2 = mysqli_query($conn, $sql);
				if (!$qry2) {
					trigger_error("Function CheckHomes(): Failed to insert unmatched home record:\r\n"
						. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
					AddToMsg('<br>Unmatched home record insert failed. Aborted.', true);
					mysqli_free_result($qry); // for CAs query
					mysqli_close($conn);
					return false;
				}

				// routine below updates home record and inserts changes record.
				$a['home_inactive_reason'] = "No match for account number or address.";
				$dropped[$i] = $a;
			} // end of not found
		} // end of foreach useAddr
	} // end of count($useAddr) > 0

//		AddToMsg(RJust($accts)		. ' homes were matched by account number.<br>');
//		AddToMsg(RJust($addrs) 	. ' homes were matched by address.<br>');
	AddToMsg(RJust($unmatched) . ' homes could not be matched to ones in eUnify.<br>');
	if (strlen($unmatched_text) > 0) AddToMsg($unmatched_text . '<br>');

	// records with the same UnitId/home_match_id are not examined for changes.

	// look for records in eUnify but not in ResaleDocPro. If found, add.
	foreach($eU as $id => $e) {
		// If no eUnify address, do NOT add.
		if (!array_key_exists($id, $adi) && strlen($e['UnitAddress']) > 0) {
			$sql3 = 'INSERT INTO homes ( home_cam, home_ca, home_acct, home_match_id, '
				.	'home_owner_last, home_house, home_street, home_unit, '
				.	'home_city, home_state, home_zip, home_county, home_date_added ) '
				.	'VALUES ( '
				.	$ca_cam . ', ' . $ca_id . ', '
				. 	'"' . $e['AccountId'] . '", '
				.	'"' . $e['UnitId'] . '", '
				.	'"' . $e['LegalName'] . '", '
				. 	'"' . $e['UnitStreetNumber'] . '", '
				.	'"' . $e['UnitStreetName'] . '", '
				. 	'"' . $e['UnitDoor'] . '", '
				.	'"' . $e['UnitCity'] . '", '
				. 	'"' . $e['UnitState'] . '", '
				.	'"' . $e['UnitPostalCode'] . '", '
				.	'"' . $ca_county . '", NOW() )';
			$qry3 = mysqli_query($conn, $sql3);
			if (!$qry3) {
				trigger_error("Function CheckHomes(): Failed to add new eUnify home:\r\n"
					. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql3 . "\r\n");
				AddToMsg("<br>Failed to add new eUnify home. CA " . $ca_id . ", " . $e['AccountId'], true);
				mysqli_free_result($qry);
				mysqli_close($conn);
				return false;
			}

			$rec = mysqli_insert_id($conn);
			// add the change to table eUnify_updates.
			$sql = 'INSERT INTO eunify_updates (eu_ca, eu_name, eu_home, eu_unit, eu_acct, eu_changes) '
				.	'VALUES (' . $ca_id . ', '
				.	'"' . $ca_alias . '", '
				.	$rec . ', '
				.	$id . ', '
				.	'"' . $e['AccountId'] . '", '
				.	'"Added" )';
			$qry3 = mysqli_query($conn, $sql);
			if (!$qry3) {
				trigger_error("Function CheckHomes() - Failed to insert changes record for new home:\r\n"
					. '  Err: ' . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");

				// this wouldn't be fatal for job, but continuing could put thousands of errors into log.
				AddToMsg("<br>Failed to insert eunify_updates record for new home.", true);
				mysqli_free_result($qry); // for CAs query
				mysqli_close($conn);
				return false;
			}
			$added++;
		} // end of not new record
	} // end of $eU foreach

	AddToMsg(RJust($added) . " new homes were added.<br>", true);

	// Check for dropped homes to be deactivated. They were in ResaleDocPro but not in eU.
	foreach($adi as $id => $a) {
		// if skipped due to eUnify missing fields, don't deactivate
		$found = false;
		foreach($skipped as $unitid => $acct) {
			if ($id == $unitid || $a['home_acct'] == $acct) {
				// don't deactivate
				$found = true;
				break;
			}
		}
		if ($found) continue;
		if (!array_key_exists($id, $skipped)) {
			if (!array_key_exists($id, $eU)) {
				// home no longer in eUnify
				if (strlen($a['home_inactive_reason']) == 0)
					$a['home_inactive_reason'] = "No longer in eUnify.";
				$dropped[$id] = $a;
			}
		}
	}
	if (count($dropped) > 0) {
		// deactivate those homes using query
		foreach($dropped as $id => $a) {
			$sql = 'UPDATE homes SET home_active = "N", home_inactive_date = NOW(),'
				.	' home_inactive_reason = "' . $a['home_inactive_reason'] . '" '
				.	'WHERE home_id = ' . $a['home_id'];
			$qry3 = mysqli_query($conn, $sql);
			if (!$qry3) {
				trigger_error("Function CheckHomes() - Query to deactivate home failed:\r\n"
					. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n"
					. "  CA: " . $a['home_ca'] . ', Acct: ' . $a['home_acct']);
				AddToMsg('<br>Failed to deactivate home ' . $a['home_id'] . '. Aborted.', true);
				mysqli_free_result($qry); // for CAs query
				mysqli_close($conn);
				return false;
			}
			$deactivated++;

			// add to changes table
			$sql = 'INSERT INTO eunify_updates (eu_ca, eu_name, eu_home, eu_acct, eu_changes) '
				.	'VALUES (' . $ca_id . ', '
				.	'"' . $ca_alias . '", '
				.	$id . ', '
				.	'"' . $a['home_acct'] . '", '
				.	'"Deactivated. ' . $a['home_inactive_reason'] . '" )';
			$qry3 = mysqli_query($conn, $sql);
			if (!$qry3) {
				trigger_error("Function CheckHomes() - Failed to insert changes record for "
					. "deactivated home:\r\n"
					. '  Err: ' . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n"
					. "  This was CA " . $ca_id . ", # " . $total_adi_used . " of " . $total_adi_used);
				// this wouldn't be fatal for job, but continuing could put thousands of errors into log.
				AddToMsg('<br>Failed to add deactivated home to eunify_updates. Aborted.', true);
				mysqli_free_result($qry); // for CAs query
				mysqli_close($conn);
				return false;
			}
		} // end of foreach dropped
	}
	AddToMsg(RJust($deactivated) . " were deactivated in ResaleDocPro.<br>");

	// now look for owner changes - same UnitId/match_id, different account.
	// As homes in database have been added or deactivated, get a refreshed list.
	// Changes only made if account numbers are different.
	$adi = array();

	$sql = 'SELECT home_id, home_acct, home_match_id, home_last_update,'
		.	' home_owner_first, home_owner_last, home_house, home_street, home_unit '
		.	'FROM homes '
		. 	'WHERE home_ca = ' . $ca_id
		.	' AND LENGTH(home_match_id) = 7'
		. 	' AND home_active = "Y"';
	$qry2 = mysqli_query($conn, $sql);
	if (!$qry2) {
		trigger_error("Function CheckHomes() - Failed to retrieve ResaleDocPro homes for owner changes:\r\n"
			. "  Err: " . mysqli_error($conn) . "\r\n  SQL:  " . $sql . "\r\n");
		AddToMsg("<br>Failed to fetch ResaleDocPro homes to test for ownership changes. Aborted.", true);
		mysqli_free_result($qry);
		mysqli_close($conn);
		return false;
	}
	while ($row2 = mysqli_fetch_assoc($qry2)) {
		$row2 = ReadPrep($row2);
		$adi[$row2['home_match_id']] = $row2;
	}
	AddToMsg(RJust(mysqli_num_rows($qry2)) . " homes now active.<br>");
	mysqli_free_result($qry2);

	foreach ($adi as $match => $a) {
		$found = false;
		foreach($skipped as $unitid => $acct) {
			if ($id == $unitid || $a['home_acct'] == $acct) {
				// don't deactivate
				$found = true;
				break;
			}
		}
		if ($found) continue;
		if (array_key_exists($match, $eU)) {
			$e = $eU[$match];
			if ($a['home_acct'] != $e['AccountId']) {
				// owner has changed
				$newacct = $e['AccountId'];
				$oldacct = $a['home_acct'];
				$oldowner = trim($a['home_owner_first'] . ' ' . $a['home_owner_last']);
				$oldaddr = trim($a['home_house'] . $a['home_street']);
				if (strlen(trim($a['home_unit'])) > 0) $oldaddr .= ', ' . trim($a['home_unit']);
				$homeID  = $a['home_id'];

				$sql = 'UPDATE homes SET '
					.	'home_acct = "' . $newacct . '", ';

				if (strlen($e['UnitStreetNumber']) > 0)
					$sql .= 'home_house = "' . $e['UnitStreetNumber'] . '", ';
				if (strlen($e['UnitStreetName']) > 0)
					$sql .= 'home_street = "' . trim($e['UnitStreetName'], ",") . '", ';

				$sql .= 'home_unit = "' . $e['UnitDoor'] . '", '
					.	'home_owner_first = "", '
					.	'home_owner_last = "' . $e['LegalName'] . '" '
					.	'WHERE home_id = ' . $homeID;

				$qry2 = mysqli_query($conn, $sql);
				if (!$qry) {
					trigger_error("Function CheckHomes(): Failed to update home for new owner:\r\n"
						. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
					AddToMsg('<br>Failed to update home ID '
						. $homeID . " for new owner. Aborted.", true);
					mysqli_free_result($qry);
					mysqli_close($conn);
					return false;
				}

				$updated++;

				// add to changes table
				$txt = "New owner. Old was " . $oldacct . '/' . $oldowner . '/' . $oldaddr;
				$sql = 'INSERT INTO eunify_updates (eu_ca, eu_name, eu_home, eu_unit, '
					.	'eu_acct, eu_changes) '
					.	'VALUES (' . $ca_id . ', '
					.	'"' . $ca_alias . '", '
					.	$homeID . ', '
					.	$id . ', '
					.	'"' . $newacct . '", '
					.	'"' . $txt . '" )';
				$qry3 = mysqli_query($conn, $sql);
				if (!$qry3) {
					trigger_error("Function CheckHomes() - Failed to insert changes record for "
						. "deactivated home:\r\n"
						. '  Err: ' . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
					AddToMsg('<br>Failed to add updated record to eunify_updates. Aborted.', true);
					mysqli_free_result($qry); // for CAs query
					mysqli_close($conn);
					return false;
				}
			} // end of account numbers don't match
		} // end of match to eUnify ID
	} // end of good fetces

	AddToMsg('<br>The homes update completed successfully.', true);
	return true;
} // end of CheckHomes()

?>