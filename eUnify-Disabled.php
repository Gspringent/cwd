<?php // eUnify.php

/**
 * Am I a CRON job or a Web Page?
 * CRON SCRIPT_NAME is like d:\wwwroot\aditest\software\ ...
 * Web  SCRIPT_NAME is like /software/ ...
 */
$signal = strtolower($_SERVER['SCRIPT_NAME']);
$signal = substr($signal, 0, 2);
if ($signal == 'd:') { // I am a CRON job, and I need a DOCUMENT_ROOT
    if (stripos($_SERVER['SCRIPT_NAME'], DIRECTORY_SEPARATOR . 'adi'     . DIRECTORY_SEPARATOR)) {
        $_SERVER['SERVER_NAME'] = 'adi-smartsource.com';
    }
	if (stripos($_SERVER['SCRIPT_NAME'], DIRECTORY_SEPARATOR . 'aditest' . DIRECTORY_SEPARATOR)) {
	    $_SERVER['SERVER_NAME'] = 'thenewais.com';
	}
    $droot = explode(DIRECTORY_SEPARATOR, $_SERVER['SCRIPT_NAME']);
    $droot = array_slice($droot, 0, 3);
    $_SERVER['DOCUMENT_ROOT'] = implode(DIRECTORY_SEPARATOR, $droot);
}
unset($signal, $droot);

include_once("adiInclude.php");
require_once 'swiftmailer-5.x/lib/swift_required.php';

SessionSet(true, "eUnify.php");

/*
Some notes:
	Function LogIt() adds a note to screen/file and optionally updates the eUnify jobs table.
		Params determine if database will be updated and, if so, notes will be appended.

	Function UpdateStats() updates the stats record for a single association. The note there
		is appended to previous ones.
		One records is inserted for each association read during CheckAssociations(). Those
		 records are updated by CheckHomes().

Login variables
	FirmId: 510
	Password: E2ITTQ4R9
	AuthCode: I6361NW
	Web Service Url: https://ws.eunify.net/v2/eUnifyInfoWS.asmx

	2024-08-08 - Replaced all ADI emails with new ones.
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
		LogIt('<br>No return from API log in. Called by ' . $calledby . '.<br>', true, true);
		return false;
	}
	$obj = SimpleXML_Load_String($res);

	$token = (string)$obj->TokenId;
	return true;
}

function LogIt($txt='', $db=false, $msg=false) {

	global $cam, $cam_code, $cam_primary_name, $cam_primary_email, $token, $url, $job,
		$log_file, $body,
		$total_adi_assns, $total_adi_used, $total_adi_bad, $total_adi_old, $total_adi_changed,
		$total_eU_assns, $total_eU_DNP, $total_eU_used, $total_eU_new,
		$total_eU_homes, $total_eU_skipped, $total_eU_lacking,
		$total_adi_homes, $total_accts, $total_addrs, $total_unmatched,	$total_added,
			$total_dropped, $total_changed, $notsetup,
		$eu_read, $eu_skip, $eu_bad, $eu_good,
		$adi_homes, $added, $accts, $addrs, $matched, $unmatched, $deactivated, $updated;

	if (strlen($txt) == 0) return;
	$mode = "log";

	if ($db) {
		// update the job table.
		$t2 = str_replace("\r\n", "", $txt);
		$t2 = str_replace("<br>", "", $t2);
		$t2 = str_replace("&nbsp;", " ", $t2);
		$t2 = str_replace("&ensp;", "  ", $t2);
		$t2 = str_replace("&emsp;", "   ", $t2);
		$connU = ConnectDB();
		$sqlU = 'UPDATE eunify_jobs SET'
			.	 ' job_ADI_total = ' 	. $total_adi_assns
			.	', job_ADI_bads = '		. $total_adi_bad
			.	', job_ADI_assns = ' 	. $total_adi_used
			.	', job_ADI_old = '		. $total_adi_old
			.	', job_ADI_changed = '	. $total_adi_changed
			.	', job_eU_total = '		. $total_eU_assns
			.	', job_eU_bads = '		. $total_eU_DNP
			.	', job_eU_assns = '		. $total_eU_used
			.	', job_eU_new = '		. $total_eU_new
			.	', job_eU_homes = ' 	. $total_eU_homes
			.	', job_eU_skipped = ' 	. $total_eU_skipped
			.	', job_eU_lacking = '	. $total_eU_lacking
			.	', job_ADI_homes = ' 	. $total_adi_homes
			.	', job_accts = '		. $total_accts
			.	', job_addrs = '		. $total_addrs
			.	', job_unmatched = '	. $total_unmatched
			.	', job_added = '		. $total_added
			.	', job_dropped = '		. $total_dropped
			.	', job_updated = '		. $total_changed;
		if ($msg) {
			$sqlU .=	', job_result = IF(LENGTH(job_result) > 0, '
				. 'CONCAT(job_result, "<br>", "' . $t2 . '"), "' . $t2 . '")';
		}
		$sqlU .= ' WHERE job_id = ' . $job;

		$qryU = mysqli_query($connU, $sqlU);
		if (!$qryU) {
			trigger_error("Function LogIt(): Failed to update job record:\r\n  Err: "
				. mysqli_error($connU) . "\r\n  SQL: " . $sqlU . "\r\n");
		}
		mysqli_close($connU);
	} // end of db update

	if ($mode == 'screen' || $mode == 'both') {
		// replace any text characters with html
		$t2 = str_replace("\r\n", "<br>", $txt);
		$t2 = str_replace("&emsp;", "   ", $t2);
		$t2 = str_replace("&ensp;", "  ", $t2);
		$t2 = str_replace("&nbsp;", " ", $t2);
		echo $t2;
	}
	if ($mode == 'log' || $mode == 'both') {
		// replace any html with text characters.
		$t2 = str_replace('<br>', "\r\n", $txt);
		$t2 = str_replace("&nbsp;", " ", $t2);
		$t2 = str_replace("&ensp;", "  ", $t2);
		$t2 = str_replace("&emsp;", "   ", $t2);
		// write to log file
		$f = fopen($log_file, 'a');
		fwrite($f, $t2);
		fclose($f);
	}
}

function RJust($n=0, $l=5) {
	$txt = str_pad($n, $l, " ", STR_PAD_LEFT);
	return str_replace(" ", "&nbsp;", $txt);
}

function Send_eUnify_Email($calledby='(unknown)', $body='', $subj='eUnify Updates',
		$pri=3, $support=false, $sys='live')
{
	// Sends email using parameters provided.
	// Returns 'success' if successful, error message if it fails.

	global $cam_code, $cam_primary_name, $cam_primary_email;

	if (strlen($body) == 0) return "No email body provided.";

	// margin is top right bottom left
	$head = '<!DOCTYPE HTML><html lang="en"><head>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1">
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">


'
		. '<style type="text/css"> '
		. 'div {margin: 3px 0px 10px 20px} '
		. 'table {border-style:none;'
		. ' cellspacing:0px;'
		. ' cellpadding:0px;'
		. ' border-collapse:collapse;'
		. ' margin: 0px 0px 0px 1px !important;} '
		. 'td {padding-left:0px; padding-top:0px; padding-bottom:0px; padding-right:10px;'
		. ' vertical-align:top} '
		. '</style></head><body>
<div class="container">';

	if ($support) {
		$To = array("support@resaledocpro.com" => "ADI Support");
		$Cc = array();
	} else {
		$body = "Dear " . $cam_primary_name . ":<br><br>" . $body;
	    $To = array($cam_primary_email => $cam_primary_name);
		$Cc = array("support@resaledocpro.com" => "ADI Support");
	}
	if ($sys == 'test') {
		$To = array("bruce@resaledocpro.com" => "Bruce - ADI");
		$Cc = array();
	}

/*  SWIFTMAILER LOGIC */
	// Create the message
	$message = Swift_Message::newInstance()

	  // Give the message a subject
	  ->setSubject($subj)

	  // Set the From address with an associative array
	  ->setFrom(array("emails@resaledocpro.com" => "ADI Support"))

	  // Set the Sender address.
	  ->setSender(array('emails@resaledocpro.com'))

	  // Set bounce notification.
	  ->setReturnPath('support@resaledocpro.com')

	  // Set the Reply To address with an associative array.
	  ->setReplyTo(array("support@resaledocpro.com" => "ADI Support"))

	  // Set the To addresses with an associative array
	    ->setTo($To)

	  // Set the Cc addresses with an associative array
	    ->setCc($Cc)

	  // Priority
	  ->setPriority($pri)

	  // Give it a body
	  ->setBody($body, "text/html")
	;

// Setup the transport and mailer
	$transport = new Swift_SmtpTransport('127.0.0.1', 25); // Use this on LiquidWeb
	$mailer = Swift_Mailer::newInstance($transport);

	// send the message
	$msgsent = false;
	$emailErr = '';
	try {
		$msgsent = $mailer->send($message);
	} catch (Exception $e) {
		trigger_error('Function Send_eUnify_Email() for ' . $calledby . ": Send failed:\r\n  "
			. $e->getMessage() . "\r\nTrying again...");
		try {
			$msgsent = $mailer->send($message);
		} catch (Exception $e) {
			trigger_error('Function Send_eUnify_Email() for ' . $calledby . ": Second attempt failed:\r\n"
				. $e->getMessage());
			return $e->getMessage();
		}
	}
	return 'success';
}

function CheckAssociations()
{
	// returns true if successful, false if not. Email not going out does not constitute fail.
	// this routine adds a record for each association (both adi and eU, if different) into
	//	table eunify_stats and updates eunify_jobs with association counts.

	// only a few of these globals are used in this routine, but are needed for LogIt().
	global $cam, $cam_code, $cam_primary_name, $cam_primary_email, $token, $url, $job,
		$log_file, $body,
		$total_adi_assns, $total_adi_used, $total_adi_bad, $total_adi_old, $total_adi_changed,
		$total_eU_assns, $total_eU_DNP, $total_eU_used, $total_eU_new,
		$total_eU_homes, $total_eU_skipped, $total_eU_lacking,
		$total_adi_homes, $total_accts, $total_addrs, $total_unmatched,	$total_added,
			$total_dropped, $total_changed, $notsetup,
		$eu_read, $eu_skip, $eu_bad, $eu_good,
		$adi_homes, $added, $accts, $addrs, $matched, $unmatched, $deactivated, $updated;

	$eU = array();				// keyed on UnitId
	$adi = array();				// keyed on UnitId
	$badadi = array();			// keyed on ca_id
	$notsetup = array();		// keyed on UnitId - originally defined at startup
	$dropped = array();			// keyed on ca_id
	$donotprocess = array();	// keyed on UnidId
	$changed = array();			// keyed on ca_alias
	$bad_managers = array();	// keyed on ca_id

	$conn = ConnectDB();

	LogIt('<br>Processing associations...<br>');


	if (!eUnifyLogIn("CheckAssociations")) {
		LogIt("Could not log in to eUnify API for associations.", true, true);
		mysqli_close($conn);
		return false;
	}

	// retrieve the association list from eUnify and put ID and name into array
	// use method GetAssociationList
	// if not successful, post error and return false;
	$get = "GetAssociationList?TokenId=$token";
	$api = $url . $get;
	if (!$res = file_get_contents($api)) {
		trigger_error("Function CheckAssociations(): Fetch of eUnify data failed.");
		LogIt("<br>Could not fetch eUnify associations. Aborted.", true, true);
		mysqli_close($conn);
		return false;
	}

	$obj = SimpleXML_Load_String($res);
	foreach ($obj->AssociationList as $aobj) {
	    // Convert object to array
	    $e = (array) $aobj;
	    // These fields are tested below, but may not have an element. If not, add it.
		$efields = array('AssociationName', 'FederalTaxId', 'ManagerEmail',	'Address1',
			'City', 'State', 'ZipCode');
		foreach($efields as $f) {
			if (!isset($e[$f])) $e[$f] = '';
		}
	    $eU[$e['AssociationId']] = $e;
	    $total_eU_assns++;
	}

	$t = str_pad($total_eU_assns, 3, " ", STR_PAD_LEFT);
	$t = str_replace(" ", "&nbsp;", $t);
	LogIt('<br>&ensp;' . $t . " eUnify associations returned.", true);

	// get the do not process list and remove any entries from eUnify array.
	$sql = 'SELECT client_ca_id FROM eUnify_donotprocess WHERE cam_id = ' . $cam;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Function CheckAssociations(): Failed to retrieve do not process list:\r\n"
			. '  Err: ' . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
		LogIt("<br>Failed to get Do Not Process list. Job aborted.", true, true);
		mysqli_close($conn);
		return false;
	}
	while ($row = mysqli_fetch_row($qry)) {
		unset($eU[$row[0]]);
		$total_eU_DNP++;
	}
	mysqli_free_result($qry);

	$t = str_pad($total_eU_DNP, 3, " ", STR_PAD_LEFT);
	$t = str_replace(" ", "&nbsp;", $t);
	LogIt('<br>&ensp;' . $t . " do-not-process associations.", true);

	// load the list of active ca's in ADI into an array, then compare to eUnify list.
	$sql = "SELECT ca_id, ca_clients_id, ca_alias, ca_TIN, ca_addr, ca_city, ca_state,"
		.	"ca_zip, ca_manager, user_email AS MgrEmail "
		.	"FROM ca1 LEFT JOIN users ON ca_manager = user_id "
		.	"WHERE ca_cam = $cam AND ca_active = 'Y'";
	$qry = mysqli_query($conn, $sql);

	if (!$qry) {
		trigger_error("Function CheckAssociations() - Query for ADI associations failed:\r\n"
			. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
		LogIt("Query for ADI associations failed. Aborted", true, true);
		mysqli_close($conn);
		return false;
	}

	$total_adi_assns = mysqli_num_rows($qry);
	$t = str_pad($total_adi_assns, 3, " ", STR_PAD_LEFT);
	$t = str_replace(" ", "&nbsp;", $t);
	LogIt('<br>&ensp;' . $t . " active ADI associations found.", true);

	if ($total_adi_assns == 0) {
		trigger_error("Function CheckAssociations() - No ADI associations returned by query:\r\n"
			. "  SQL: " . $sql . "\r\n");
		LogIt("<br><br>No ADI associations returned by query. Aborted.", true, true);
		mysqli_free_result($qry);
		mysqli_close($conn);
		return false;
	}

	while ($row = mysqli_fetch_assoc($qry)) {
		ReadPrep($row);
		extract($row);
		$ca_alias = str_replace("&#039;", "'", $ca_alias);
		if (strlen($MgrEmail) == 0 || $MgrEmail == 'NULL') $row['MgrEmail'] = '';
		if (strlen($ca_clients_id) != 5 || !is_numeric($ca_clients_id)) {
			$badadi[$ca_id] = $row;
			$total_adi_bad++;
			$notes = 'Missing or invalid client ID.';
		} else {
			$total_adi_used++;
			$adi[$ca_clients_id] = $row;
			$notes = '';
		}
		$sql = 'INSERT INTO eunify_stats ( estats_cam, estats_ca_id, estats_eu_id,'
			. ' estats_name, estats_notes ) '
			. "VALUES ( " . $cam . ", " . $ca_id . ', "' . $ca_clients_id . '", '
			. '"' . $ca_alias . '", "' . $notes . '" )';
		$qry2 = mysqli_query($conn, $sql);
		if (!$qry2) {
			trigger_error("Function Associations(): Failed to add stats record for ADI "
				. "association:\r\n  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
			LogIt("<br><br>Failed to add stats record for ADI association. Aborted.", true, true);
			mysqli_close($conn);
			return false;
		}
	} // end of read while
	mysqli_free_result($qry);

	$t = str_pad($total_adi_bad, 3, " ", STR_PAD_LEFT);
	$t = str_replace(" ", "&nbsp;", $t);
	LogIt("<br>&ensp;" . $t . " ADI associations had missing or invalid ca_clients_id.<br>", true);

	$t = str_pad($total_adi_used, 3, " ", STR_PAD_LEFT);
	$t = str_replace(" ", "&nbsp;", $t);
//	LogIt("<br>&ensp;" . $t . " ADI associations to be processed.<br>", true);

	// build array for not-set-up-in-ADI.
	foreach($eU as $id => $e) {
		if (!array_key_exists($id, $adi)) {
			$notsetup[$id] = $e;
			$total_eU_new++;
			$sql = 'INSERT INTO eunify_stats ( estats_cam, estats_eu_id, estats_name, estats_notes ) '
				.	'VALUES ( ' . $cam . ', ' . $id . ', "' . $e['AssociationName'] . '", '
				.	'"Not set up in ADI." )';
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Function Associations(): Failed to add stats record for not-set-up "
					. "association:\r\n  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
				LogIt("<br><br>Failed to add stats record for not-set-up association. Aborted.", true, true);
				mysqli_close($conn);
				return false;
			}
		}
	}

	$cnt = count($notsetup);
	if ($cnt > 0) {
		if ($cnt == 1) LogIt("<br>There was 1 new association in eUnify.", true);
		else LogIt("<br>There were " . $cnt . " new associations in eUnify.", true);
		foreach($notsetup as $id => $info) {
			LogIt("<br>&nbsp;&nbsp;" . $id . '&ensp;' . $info['AssociationName']);
		}
		LogIt('<br>');
	} else {
		LogIt("<br>There were no new associations in eUnify.");
	}

	// build array for no longer in eUnify
	// note that adi array is keyed on ca_clients_id
	foreach($adi as $id => $a) {
		if (!array_key_exists($id, $eU)) {
			$dropped[$a['ca_id']] = $a;
			$total_adi_old++;
			// get number of homes
			$sql = 'SELECT COUNT(*) FROM homes WHERE home_ca = ' . $a['ca_id']
				. ' AND home_active = "Y"';
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Function Associations(): Failed to get homes count for dropped "
					. "association:\r\n  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
				LogIt("<br><br>Failed to get homes count for dropped association. Aborted.", true, true);
				mysqli_close($conn);
				return false;
			}
			$row = mysqli_fetch_row($qry);
			$adi_homes = $row[0];
			mysqli_free_result($qry);

			// update stats record.
			if (!UpdateStats($a['ca_id'], "No longer in eUnify.")) {
				mysqli_free_result($qry);
				mysqli_close($conn);
				return false;
			}
		} // end of not in eUnify
	} // end of foreach $adi

	$total_adi_old = count($dropped);

	if ($total_adi_old > 0) {
		if ($total_adi_old == 1) LogIt("<br>One active association in ADI is no longer in eUnify.", true);
		else LogIt("<br>There were " . $total_adi_old . " active associations in ADI that are "
			. "no longer in eUnify.", true);

		// If more than 5 dropped, there is likely a problem.
		if ($total_adi_old > 5) {
			LogIt("<br><br>Too many dropped associations! Aborted.", true, true);
			trigger_error("TOO MANY DROPPED ASSOCIATIONS! " . $cnt . " would be dropped.");
			mysqli_close($conn);
			return false;
		}

		// drop the no longer in eUnify from adi.
		// dropped is keyed on ca_id, adi is keyed on ca_clients_id
		foreach ($dropped as $id => $a) {
			LogIt('<br>' . RJust($a['ca_id']) . '&ensp;' . $a['ca_alias']);
			unset($adi[$a['ca_clients_id']]);
		}
		LogIt('<br>');

	} else {
		// nothing dropped
		LogIt("<br>There were no active associations in ADI that were not in eUnify.");
	} // end of old associations.

	// Check for association data in eUnify being different from what is in ADI.
	// Compare the data for limited fields. If different, update ADI.
	// The required eUnify fields were set to blank if they were missing.
	foreach ($adi as $key => $a) {
		if (array_key_exists($key, $eU)) {
			$e = $eU[$key];
			$eTIN 	= $e['FederalTaxId'];
			$eMgr 	= strtolower($e['ManagerEmail']);
			$eAddr	= $e['Address1'];
			$eCity 	= $e['City'];
			$eState = $e['State'];
			$eZip 	= $e['ZipCode'];

			$aTIN 	= $a['ca_TIN'];
			$aMgr 	= $a['ca_manager']; 			// this is the user_id
			$aEmail = strtolower($a['MgrEmail']); 	// email from users table
			$aAddr 	= $a['ca_addr'];
			$aCity 	= $a['ca_city'];
			$aState	= $a['ca_state'];
			$aZip 	= $a['ca_zip'];

			$set = '';
			$upt = '';

			if (strlen($eTIN) > 0 && $aTIN != $eTIN) {
				$set = 'ca_TIN = "' . $eTIN . '"';
				$upt = 'TIN to ' . $eTIN;
			} // end of new TIN

			if (strlen($eAddr) > 0 && $aAddr != $eAddr) {
				if (strlen($set) > 0) $set .= ', ';
				$set .= 'ca_addr = "' . $eAddr . '"';
				if (strlen($upt) > 0) $upt .= ", ";
				$upt .= 'Address to ' . $eAddr;
			} // end of new address

			// all components of CSZ must be in eUnify to update
			if (strlen($eCity) > 0 && strlen($eState) > 0 && strlen($eZip) > 0) {
				if ($aCity != $eCity || $aState != $eState || $aZip != $eZip) {
					if (strlen($set) > 0) $set .= ', ';
					$set .= 'ca_city = "' . $eCity . '", ca_state = "' . $eState . '", '
						. 'ca_zip = "' . $eZip . '"';
					if (strlen($upt) > 0) $upt .= ", ";
					$upt .= 'CSZ to ' . $eCity . ' ' . $eState . ' ' . $eZip;
				}
			} // end of new CSZ

			if (strlen($eMgr) > 0 && $aEmail != $eMgr && $aMgr != 0) {
				// ADI being zero means "any manager". Don't change that.
				// Otherwise, see if ADI has a user with that email.
				$sql = 'SELECT user_id AS MgrID, user_first AS first, user_last AS last '
					. 'FROM users '
					. 'WHERE user_email = "' . $eMgr . '"'
					. ' AND user_cam = ' . $cam;
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					// not updated
					trigger_error("Query for new manager user_id failed:\r\n  Err:  "
						. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
				} else {
					if (mysqli_num_rows($qry) == 0) {
						// no user with that email - not updated
						// add to bad managers array
						$bad_managers[$a['ca_alias']] = $eMgr;
					} else {
						$row = mysqli_fetch_row($qry);
						$MgrID = $row[0];
						$MgrName = $row[1] . ' ' . $row[2];
						if ($MgrID != $aMgr) {
							// manager has changed or has been assigned.
							if (strlen($set) > 0) $set .= ", ";
							$set .= "ca_manager = " . $MgrID;
							if (strlen($upt) > 0) $upt .= ", ";
							$upt .= "Manager to " . $MgrName;
						}
					} // end of record found
					mysqli_free_result($qry);
				} // end of good query
			} // end of different manager emails

			if (strlen($set) > 0) {
				$changed[$a['ca_alias']] = array($set, $upt, $a['ca_id']);
			}
		} // end of array key exists
	} // end of foreach

	$total_adi_changed = count($changed);
	if (count($changed) > 0) {
		LogIt('<br>There were ' . $total_adi_changed. ' associations updated:', true);
		LogIt('<br>&nbsp;ADI ID&ensp;' . str_pad('Name', 30, ' ') . ' Change Made');
		foreach($changed as $name => $a) {
			$set = $a[0];
			$upt = $a[1];
			$id  = $a[2];

			$sql = 'UPDATE ca1 SET ' . $set . ' WHERE ca_id = ' . $id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Failed to update ca1 with new info:\r\n  Err: "
					. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
				LogIt("<br><br>Update of ca1 for ca_id " . $id . " failed. Aborted.", true, true);
				mysqli_close($conn);
				return false;
			} else {
				LogIt("<br>&nbsp;" . str_pad($id, 6, ' ', STR_PAD_LEFT) . "&ensp;" . str_pad($name, 30, ' ')
				. ' ' . $upt);
			}
			$sql = 'UPDATE eunify_stats SET estats_notes = "Updated ' . $upt . '" '
				. 'WHERE estats_ca_id = ' . $id;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				trigger_error("Failed to update stats with changes info:\r\n  Err: "
					. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
				LogIt("<br><br>Update of stats for ca_id " . $id . " failed. Aborted.", true, true);
				mysqli_close($conn);
				return false;
			}
		} // end of foreach
	} else {
		LogIt('<br>No association data was changed.');
	} // end of there were changes

	if (count($bad_managers) > 0) {
		LogIt("<br><br>"
			. "The managers listed in eUnify for the following associations are<br>"
			. "not registered users in ADI, so we cannot update that setting:<br>"
			. '&nbsp;&nbsp;' . str_pad("Association", 35, ' ') . '&ensp;Manager');
		foreach($bad_managers as $ca => $mgr) {
			LogIt("<br>&nbsp;&nbsp;" . str_pad($ca, 35, ' ') . "&ensp;" . $mgr);
		}
	}

	mysqli_close($conn);

	// send appropriate email
	$body = '';
	$subj = 'eUnify association updates processed ' . date('M d, Y H:i', time());
	if (count($notsetup) == 0) 	$body .= "There were no new associations in eUnify.<br>";
	if (count($dropped) == 0)	$body .= "There were no associations in ADI that are no longer "
		.	"in eUnify.<br>";
	if (count($changed) == 0)	$body .= "There were no changes to association data.<br>";
	if (count($bad_managers) == 0) $body .= "There are no managers who are not ADI users.<br>";

	if (count($notsetup) == 0 && count($dropped) == 0
			&& count($changed) == 0 && count($bad_managers) == 0) {
		$body .= '<br>';
		return true;
	} // end of no changes

	$body .= '<br>';
	if (count($notsetup) > 0) {
		// add text with list of missing associations
		if (count($notsetup) == 1) $body .= "The following association in eUnify is ";
		else $body .= "<b>The following associations in eUnify are ";
		$body .= "not set up in ADI:</b><br>";
		$body .= '<div><table>'
			. '<tr><td style="padding-right:10px; text-align:center"><b><u>ID</u></b></td>'
			. '<td><b><u>Name</u></b></td></tr>';
		foreach ($notsetup as $id => $e) {
			$body .= '<tr><td style="padding-right:10px">' . $id . '</td>'
				. '<td>' . $e['AssociationName'] . '</td></tr>';
		}
		$body .= '</table></div>Please add to ADI as soon as possible.<br>'
			. '<span style="color:red"><b>If ADI is not going to produce reports for '
			. 'an association, email ADI Support to '
			. 'put that association on the "Do Not Process" list.'
			. '</b></span><br><br>';
	} // end of there were not set up associations

	if (count($dropped) > 0) {
		// add text for associations to deactivate.
		if (count($dropped) == 1) $body .= "<b>The following association in ADI is ";
		else $body .= "<b>The following associations in ADI are ";
		$body .= "no longer in eUnify and should be deactivated in ADI:</b><br>";

		$body .= '<div><table><tr><td style="text-align:center"><b><u>ID</u></b></td>'
			. '<td><b><u>Name</u></b></td></tr>';
		foreach ($dropped as $id => $a) {
			$body .= '<tr><td style="padding-right:10px; text-align:right">' . $id . '</td>'
				. '<td>' . $a['ca_alias'] . '</td></tr>';
		}
		$body .= "</table></div>Please verify that these associations do, indeed, need to be "
			. "deactivated and, if so, "
			. "deactivate them in ADI on page CA Settings 1. Be sure select the new management firm "
			. "from the pull-down list.<br>"
			. '<span style="color:red"><b>If a listed association should not be deactivated, advise ADI '
			. "Support immediately.</b></span><br><br>";
	} // end of there are dropped

	if (count($changed) > 0) {
		$body .= "<b>The following ADI associations were updated from eUnify data:</b>";
		$body .= '<div><table>'
			. '<tr><td style="text-align:center"><b><u>ID</u></b></td>'
			. '<td><b><u>Name</u></b></td>'
			. '<td><b><u>Change</u></b></tr>';
		foreach($changed as $name => $a) {
			$body .= '<tr><td style="text-align:right; padding-right:10px">' . $a[2] . '</td>'
				.  '<td style="padding-right:10px">' . $name . '</td>'
				.  '<td>' . $a[1] . '</td></tr>';
		} // end of each change
		$body .= '</table></div>Please confirm these changes are correct.<br><span style="color:red"><b>'
			. 'If not correct, the information in eUnify should be updated.</b></span><br><br>';
	} // end of changes

	if (count($bad_managers) > 0) {
		$body .= "<b>The following associations have managers listed in eUnify that are not ADI "
			. "registered users:</b><br>";
		$body .= '<div><table>'
			. '<tr><td><b><u>Association</u></b></td>'
			. '<td><b><u>Email in eUnify</u></b></td>';
		foreach($bad_managers as $ca => $mgr) {
			$body .= '<tr><td style="padding-right:10px">' . $ca . '</td>'
				.  '<td style="padding-right:10px">' . $mgr . '</td></tr>';
		} // end of foreach
		$body .= '</table></div>In order for you to select these people as the manager for an association, '
			. 'they must have a user account in ADI under the email shown.<br>'
			. '<span style="color:red"><b>'
			. 'If the email shown is not correct, the information in eUnify should be updated.'
			. '</b></span><br><br>';
	} // end of changes
	LogIt('<br><br>The associations were successfully processed.<br>');
	return true;

} // end of CheckAssociations()


function CheckHomes()
{
/*
  Returns true if successful, false if not.
  Home data is too large to do all at one time, so each association is done seperately.
  In order to track what's happening, each run will put records into a new table named
 	`eUnifyUpdates` if anything in that record changes.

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
  Names come from single field LegalName. ADI normally stores as first and last but all
     attempts to parse reliably failed. In ADI, first name will be blanked and Legal Name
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

	// Some of these used here, but all are needed either for LogIt() or UpdateStats().
	global $cam, $cam_code, $cam_primary_name, $cam_primary_email, $token, $url, $job,
		$log_file, $body,
		$total_adi_assns, $total_adi_used, $total_adi_bad, $total_adi_old, $total_adi_changed,
		$total_eU_assns, $total_eU_DNP, $total_eU_used, $total_eU_new,
		$total_eU_homes, $total_eU_skipped, $total_eU_lacking,
		$total_adi_homes, $total_accts, $total_addrs, $total_unmatched,	$total_added,
			$total_dropped, $total_changed, $notsetup,
		$eu_read, $eu_skip, $eu_bad, $eu_good,
		$adi_homes, $added, $accts, $addrs, $matched, $unmatched, $deactivated, $updated;

	// the "totals" variables are initialized at beginning of run.

	// zeroed before each association is processed.
	$eu_read 	= 0;
	$eu_skip 	= 0;
	$eu_bad  	= 0;
	$eu_good 	= 0;
	$adi_homes	= 0;
	$added   	= 0;
	$accts	 	= 0;
	$addrs	 	= 0;
	$unmatched 	= 0;
	$matched	= 0;
	$deactivated= 0;
	$updated	= 0;
	$conn = ConnectDB();

//echo '<br>Checking homes...<br>';

	if (count($notsetup) > 0) {
		LogIt("<br>Updating stats for " . count($notsetup) . " not-set-up associations...");
		// get the number of homes for each not-set-up associations.

		if (!eUnifyLogIn("CheckHomes - NotSetUp")) {
			// errors handled by that function.
			mysqli_close($conn);
			LogIt('<br>Not-set-up eUnify login failed. Aborted.<br>', true, true);
			return false;
		}

		foreach($notsetup as $id => $ary) {
			// retrieve homes data from eUnify for this association and load specific values into array.
			// use the ca_clients_id field as the AssociationId parameter.
			$get = "GetAccountListAssoc?TokenId=$token&AssociationID=$id";
			$api = $url . $get;

			if (!$res = file_get_contents($api)) {
				// if fetch error occurs, abort
				LogIt('<br>Fetch of not-set-up homes for ID ' . $id . ' failed. Aborted.<br>', true, true);
				mysqli_free_result($qry);
				mysqli_close($conn);
				return false;
			}

			$obj = SimpleXML_Load_String($res);

			$eu_read 	= 0;
			$eu_skip 	= 0;
			$eu_good 	= 0;

			foreach ($obj->AccountListAssoc as $aobj) {
			    // convert the object to an array
			    $e = (array) $aobj;
				$eu_read++;

				// isFormerOwner values of 'true' are not processed.
			    if (!array_key_exists("isFormerOwner", $e)) $e['isFormerOwner'] = 'false';
			    if ($e['isFormerOwner'] == 'true') {
			    	$eu_skip++;
			    	continue;
			    } else {
			    	$eu_good++;
			    }
			} // end of foreach home

			// update stats
			// Stats record for each association was inserted by CheckAssociations().
			$sql = 'UPDATE eunify_stats SET estats_read = ' . $eu_read . ', '
				.	'estats_skipped = ' . $eu_skip . ', estats_good = ' . $eu_good
				.	' WHERE estats_eu_id = ' . $id;
			$qry2 = mysqli_query($conn, $sql);
			if (!$qry2) {
				trigger_error("Function CheckHomes() - Update of stats for not-set-up association "
					. $id . " failed:\r\n"
					. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
				LogIt('<br>Stats update of not-set-up association failed. Aborted.', true, true);
				mysqli_close($conn);
				return false;
			}
		} // end of foreach not set up
	} // end of there are not-set-up associations.
	LogIt('<br>Not-set-up stats successfully updated.<br>');
	LogIt('<br>Checking associations for home updates...<br>');

	if (!eUnifyLogIn("CheckHomes - Initial")) {
		// errors handled by that function.
		mysqli_close($conn);
		LogIt('<br>eUnify login for homes failed. Aborted.<br>', true, true);
		return false;
	}

	// Fetch list of associations. Our ca_clients_id is their AssociationId.
	$sql = 'SELECT ca_id, ca_clients_id, ca_alias, ca_city, ca_state, ca_zip, ca_county, cam_id '
			. 'FROM ca1 LEFT JOIN eunify_donotprocess ON ca_cam = cam_id'
			. ' AND ca_clients_id = client_ca_id '
			. 'WHERE ca_cam = ' . $cam . ' AND ca_active = "Y"'
			. ' AND cam_id IS NULL '
			. 'ORDER BY ca_clients_id';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Function CheckHomes() - Query for association list failed:\r\n"
			. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
		LogIt('<br>Query for ADI associations failed. Aborted.', true, true);
		mysqli_close($conn);
		return false;
	}

	if (mysqli_num_rows($qry) == 0) {
		trigger_error('Function CheckHomes(): No ADI associations were returned.');
		LogIt('<br>No ADI associations were returned by query. Aborted.', true, true);
		mysqli_free_result($qry);
		mysqli_close($conn);
		return false;
	}

// total returned, bad, and used are already in jobs table.
	while ($row = mysqli_fetch_assoc($qry)) {
		$row = ReadPrep($row);
		set_time_limit(300);

		$adi 	 = array();
		$eU  	 = array();
		$dropped = array();
		$useAcct = array();
		$useAddr = array();
		$skipped = array();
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

		extract($row);

		LogIt('<br>' . $ca_alias . ', ADI ' . $ca_id . ', eUnify ' . $ca_clients_id . '<br>');

		// Skip if bad ca_clients_id.
		if (strlen($ca_clients_id) != 5 || !is_numeric($ca_clients_id)) {
			LogIt('<br>&nbsp;&nbsp;The eUnify association ID in ADI is invalid!');
			UpdateStats($ca_id, "Invalid eUnify ID.");
			continue; // skips the adi association completely.
		}

		// retrieve homes data from eUnify for this association and load specific values into array.
		// use the ca_clients_id field as the AssociationId parameter.
		$get = "GetAccountListAssoc?TokenId=$token&AssociationID=$ca_clients_id";
		$api = $url . $get;

		if (!$res = file_get_contents($api)) {
			// if fetch error occurs, try logging in again
			if (!eUnifyLogIn("CheckHomes - Retry")) {
				LogIt('<br>eUnify login retry failed. Aborted.<br>', true, true);
				UpdateStats($ca_id, "Retry of eUnify login.");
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
				LogIt('<br>Second eUnify data fetch attempt failed. Aborted.<br>', true, true);
				UpdateStats($ca_id, "Second attempt to fetch eUnify homes failed.");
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
		    $eUacct = '';
		    $bad = false;
		    $fixedAddr = false;
		    $fixedName = false;

		    // convert the object to an array
		    $e = (array) $aobj;
		    if (count($e) == 0) {
		    	break;
		    }
			$total_eU_homes++;
			$eu_read++;

			// Validate & Prep data:

		    // eUnify primary key, so it must be there.
		    if (!array_key_exists("UnitId", $e) || !is_numeric($e['UnitId'])) {
		   		continue;
		   	}
			$eUacct = $e["AccountID"];
			
			// isFormerOwner values of 'true' are not processed.
		    if (!array_key_exists("isFormerOwner", $e)) $e['isFormerOwner'] = 'false';
		    if ($e['isFormerOwner'] == 'true') {
		    	$total_eU_skipped++;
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
				
				// some of the names have leading/trailing spaces. remove
				$eUname = ltrim($eUname);
				if ($eUname != $e['LegalName']) {
		    		if (strlen($whybad) > 0) $whybad .= ", ";
					$whybad .= "Removed leading space from name";
					$fixedName = true;
				}
				$eUname = rtrim($eUname);
				if ($eUname != $e['LegalName']) {
		    		if (strlen($whybad) > 0) $whybad .= ", ";
					$whybad .= "Removed trailing space from name";
					$fixedName = true;
				}
				
				// some of the names have double spaces. remove.
				$x = 0;
	    		$eUaddr = trim(str_replace("  ", " ", $eUaddr, $x));
	    		if ($x > 0) {
		    		if (strlen($whybad) > 0) $whybad .= ", ";
		    		$whybad .= "Double spaces in LegalName";
		    		$fixedName = true;
	    		}
	    		
				// some of the names have double quotes. remove.
	    		$x = 0;
				$eUname = trim( str_replace('"', "'", $eUname, $x) );
				if ($x > 0) {
		    		if (strlen($whybad) > 0) $whybad .= ", ";
					$whybad = "Double quotes in LegalName";
					$fixedName = true;
				}
			}

		    // Have already tested for duplicate UnitId's. None were found in 17,000 records.

		   	// We must have an address for the unit. The individual components in eUnity are
		   	//	not reliable, so we must parse from UnitAddress.
		   	// If UnitAddress is not there, don't process.
	    	$e['UnitStreetNumber'] = '';
	    	$e['UnitStreetName'] = '';
	    	$e['UnitDoor'] = '';

	    	$mybad = false;
		    if (!array_key_exists("UnitAddress", $e) || strlen(trim($e['UnitAddress'])) == 0) {
	    		$e['UnitAddress'] = '(missing)';
	    		$whybad = "No address provided.";
	    		$mybad = true;
	    	} else {
	    		// address must have at least 2 parts (house & street) and first part of
	    		//   address must contain at least 1 digit.
	    		$myaddr = $e['UnitAddress'];
	    		$mine = explode(' ', $myaddr);
	    		if (count($mine) < 2) {
	    			$whybad = 'Too few address components.';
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
	    			if (!$tst) {
	    				$mybad = true;
	    				$whybad = 'No digits in address street number.';
					}
	    		}
	    	}
	    	if ($mybad) {
//	    		if (strlen($whybad) > 0) $whybad .= ", ";
//	    		$whybad .= "Missing/Invalid UnitAddress";
//	    		$addr_text .= "&nbsp;&nbsp;&nbsp;&nbsp;Acct: " . $e['AccountId'] . '&emsp;'
//	    			. $e['LegalName'] . '<br>';
		    	$bad = true;
	    	} else {
	    		$eUaddr = $e['UnitAddress'];
	    		$x = 0;
	    		$eUaddr = trim(str_replace("  ", " ", $eUaddr, $x));
	    		if ($x > 0) {
		    		if (strlen($whybad) > 0) $whybad .= ", ";
		    		$whybad .= "Extra spaces in UnitAddress";
		    		$fixedAddr = true;
	    		}
	    		
				$commas = substr_count($eUaddr, ",");
				if ($commas > 1) {
		    		if (strlen($whybad) > 0) $whybad .= ", ";
		    		$whybad .= "Multiple commas in UnitAddress";
		    		
					// remove commas until only 1 left.
					$z = 1;
					for($x=$commas; $x > 1; $x--) {
						$y = strpos($eUaddr, ",");
						$eUaddr = substr($eUaddr, 0, $y) . substr($eUaddr, $y+1);
					}
					$fixedAddr = true;
				}

	    		// build components by parsing address
	    		$t = explode(' ', $eUaddr);
	    		// 1234	Any St, 987
	    		$e['UnitStreetNumber'] = $t[0];
	    		unset($t[0]);
	    		$s = implode(' ', $t);
	    		// s = Any St, 987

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
		    		$whybad .= " - No assn city";
		    	} else {
		    		$eUcity = $ca_city;
		    		$whybad .= " - Used assn city";
		    		$fixedAddr = true;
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
		    		$whybad .= " - No assn state";
		    	} else {
		    		$eUstate = $ca_state;
		    		$whybad .= " - Used assn state.";
		    		$fixedAddr = true;
		    	}
		    } else {
		    	$eUstate = $e['UnitState'];
		    	if ($eUstate == "XX") {
		    		if (strlen($whybad) > 0) $whybad .= ", ";
		    		$whybad .= "Invalid UnitState";
			    	if (strlen($ca_state) == 0) {
			    		$bad = true;
			    		$whybad .= " - No assn state";
			    	} else {
			    		$eUstate = $ca_state;
			    		$whybad .= " - Used assn state.";
			    		$fixedAddr = true;
			    	}
		    	}
		    }

		    if (!array_key_exists('UnitPostalCode', $e) || strlen(trim($e['UnitPostalCode'])) == 0) {
		    	$e['UnitPostalCode'] = "(missing)";
	    		if (strlen($whybad) > 0) $whybad .= ", ";
	    		$whybad .= "Missing UnitPostalCode";
		    	if (strlen($ca_zip) == 0) {
		    		$bad = true;
			    	$whybad .= " - No assn zip";
		    	} else {
		    		$eUzip = $ca_zip;
			    	$whybad .= " - Used assn zip";
			    	$fixedAddr = true;
		    	}
		    } else {
		    	$eUzip= $e['UnitPostalCode'];
		    	if ($eUzip == '99999') {
		    		if (strlen($whybad) > 0) $whybad .= ", ";
		    		$whybad .= "Invalid UnitPostalCode";
			    	if (strlen($ca_zip) == 0) {
			    		$bad = true;
				    	$whybad .= " - No assn zip";
			    	} else {
			    		$eUzip = $ca_zip;
				    	$whybad .= " - Used assn zip";
				    	$fixedAddr = true;
			    	}
		    	}
		    }

		    if ($bad) {
		    	$skipped[$e['UnitId']] = $e['AccountId'];
	    		$eu_lacking++;
	    		$total_eU_lacking++;
		    }

			// if changes were made, add record
			$eUcsz = trim($eUcity . ' ' . $eUstate . ' ' . $eUzip);
			$tst = trim($e['UnitCity'] . ' ' . $e['UnitState'] . ' ' . $e['UnitPostalCode']);

			if (strlen($whybad) > 0) {

				$sql = "INSERT INTO eunify_bad_info ( eu_ca, eu_acct, eu_name, fixed_name,"
					. " eu_addr, fixed_addr, eu_csz, fixed_csz, eu_note, name_fixed, addr_fixed ) "
					. "VALUES ( "
					. $ca_clients_id . ", " . $e['AccountId'] . ", ";
				if (strpos($e['LegalName'], '"') !== false) {
					$sql .= "'" . $e['LegalName'] . "', ";
				} else {
					$sql .= '"' . $e['LegalName'] . '", ';
				}
				$sql .= '"' . $eUname . '", "' . $e['UnitAddress'] . '", "' . $eUaddr . '", '
					. '"' . $tst . '", "' . $eUcsz . '", "' . $whybad . '", ';
				if ($fixedName) $sql .= '"Y", ';
				else $sql .= '"", ';
				if ($fixedAddr) $sql .= '"Y" )';
				else $sql .= '"" )';
				
				$qry2 = mysqli_query($conn, $sql);
				if (!$qry2) {
					trigger_error("Function CheckHomes(): Failed to insert bad eUnify info:\r\n"
						. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql2 . "\r\n");
					LogIt("<br>Failed to insert bad eUnify info into table. Aborted.<br>",
						true, true);
					mysqli_free_result($qry);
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

		UpdateStats($ca_id);

		if ($eu_read == 0) {
			LogIt('  No eUnify homes found for this association.<br>', true);
			continue; 	// go to next association. This prevents deactivation of all ADI units
		}

		LogIt(RJust(count($eU)) 	. ' eUnify current owner homes.<br>');
		
		if ($eu_lacking > 0) {
			LogIt(RJust($eu_lacking)	. ' eUnify homes with invalid address:<br>');
			$sql = 'SELECT * FROM eUnify_bad_info '
				.	'WHERE eu_ca = "' . $ca_clients_id . '" AND fixed_addr = "" '
				.	'ORDER BY eu_acct';
			$qry2 = mysqli_query($conn, $sql);
			if (!$qry2) {
				trigger_error("Function CheckHomes() - Failed to retrieve bad addresses:\r\n  Err: "
					. mysqli_error($conn) . "\r\n  SQL:  " . $sql . "\r\n");
				LogIt("<br>    Failed to retrieve bad addresses.<br>", true, true);
				mysqli_free_result($qry);
				mysqli_close($conn);
				return false;
			}
			while ($row2 = mysqli_fetch_assoc($qry2)) {
				extract($row2);
				LogIt('      ' . $eu_acct . '  ' .str_pad($eu_addr, 35, ' ') 
					. '  ' . str_pad($eu_note, 40, ' ') . '- Dropped<br>');
			}
			mysqli_free_result($qry2);
		}
		
		$sql = 'SELECT * FROM eUnify_bad_info '
			.	'WHERE eu_ca = "' . $ca_clients_id . '" AND addr_fixed = "Y" '
			.	'ORDER BY eu_acct';
		$qry2 = mysqli_query($conn, $sql);
		if (!$qry2) {
			trigger_error("Function CheckHomes() - Failed to retrieve addresses needing correction"
				. ":\r\n  Err: " . mysqli_error($conn) . "\r\n  SQL:  " . $sql . "\r\n");
			LogIt("<br>    Failed to retrieve addresses needing correction.<br>", true, true);
			mysqli_free_result($qry);
			mysqli_close($conn);
			return false;
		}
		$recs = mysqli_num_rows($qry2);
		if ($recs > 0) {
			LogIt(RJust($recs) 	. ' home addresses in eUnify need correcting:<br>');
			while($row2 = mysqli_fetch_assoc($qry2)) {
				extract($row2);
				LogIt('      ' . $eu_acct . '  ' . str_pad($eu_addr, 35, ' ') 
					. '  ' . str_pad($eu_note, 40, ' ') . '- Fixed in ADI<br>');
			}
		}
		mysqli_free_result($qry2);
		
		$sql = 'SELECT * FROM eUnify_bad_info '
			.	'WHERE eu_ca = "' . $ca_clients_id . '" AND name_fixed = "Y" '
			.	'ORDER BY eu_acct';
		$qry2 = mysqli_query($conn, $sql);
		if (!$qry2) {
			trigger_error("Function CheckHomes() - Failed to retrieve corrected names:"
				. "\r\n  Err: " . mysqli_error($conn) . "\r\n  SQL:  " . $sql . "\r\n");
			LogIt("<br>    Failed to retrieve corrected names.<br>", true, true);
			mysqli_free_result($qry);
			mysqli_close($conn);
			return false;
		}
		$recs = mysqli_num_rows($qry2);
		if ($recs > 0) {
			LogIt(RJust($recs) 	. ' owner names need correcting in eUnify:<br>');
			while($row2 = mysqli_fetch_assoc($qry2)) {
				extract($row2);
				LogIt('      ' . $eu_acct . '  ' .str_pad($eu_name, 35, ' ') 
					. '  ' . str_pad($eu_note, 40, ' ') . '- Fixed in ADI<br>');
			}
		}
		mysqli_free_result($qry2);
		
		// Insignia has 708 homes as of 7/19/21
		if (count($eU) > 750) {
			LogIt('&nbsp;&nbsp;Too many eUnify homes (' . count($eU) . '). Association skipped.<br>');
			$eu_skip = $eu_skip + count($eU);
			$total_eU_skipped = $total_eU_skipped + count($eU);
			UpdateStats($ca_id,
				"Too many eUnify homes (" . count($eU) . ") returned. Skipped.", true, true);
			continue; // this is for the adi associations read while
		}

		$eu_good = count($eU);
		UpdateStats($ca_id);

		// Load the active homes in ADI for this association into an array.
		$sql = 'SELECT home_id, home_cam, home_ca, home_acct, home_match_id, home_house, home_street, '
			.	'home_unit, home_city, home_state, home_zip, home_owner_first, home_owner_last, '
			.	'home_last_update, home_inactive_reason '
			.	'FROM homes '
			. 	'WHERE home_ca = ' . $ca_id . ' AND home_active = "Y"';
		$qry2 = mysqli_query($conn, $sql);
		if (!$qry2) {
			trigger_error("Function CheckHomes() - Failed to retrieve ADI homes for CA "
				. $ca_id . ":\r\n  Err: " . mysqli_error($conn) . "\r\n  SQL:  " . $sql . "\r\n");
			LogIt("<br>Failed to fetch ADI homes for CA " . $ca_id . "<br>", true, true);
			mysqli_free_result($qry);
			mysqli_close($conn);
			return false;
		}

		$adi_homes = mysqli_num_rows($qry2);
		UpdateStats($ca_id);
		$total_adi_homes = $total_adi_homes + $adi_homes;
		if ($adi_homes != $eU_good) 
			LogIt(RJust($adi_homes) . ' active homes in ADI before.<br>', true);

		if ($adi_homes > 0) {
			// load association's homes into array.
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
//		LogIt(RJust(count($adi)) 		. ' homes had valid eUnify UnitId.<br>');
		UpdateStats($ca_id);

		if (count($useAcct) > 0) {
			// update the home record and the adi array with the correct match id by
			//	scanning the eUnify array for a match to the account number.
			// if not found, add to array useAddr to be checked that way.

			foreach($useAcct as $adiacct => $a) {
				$found = false;
				foreach($eU as $key => $e) {
					if ($e['AccountId'] == $adiacct) {
						$accts++;
						$total_accts++;

						// don't add to adi array unless update is successful for only 1 record.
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
							trigger_error("Function CheckHomes(): Failed to update ADI home_match_id "
								. "with eUnify UnitId by home_acct:\r\n  Err: " . mysqli_error($conn)
								. "\r\n  SQL: " . $sql2 . "\r\n");
							LogIt("<br>Failed to update ADI home_match_id for account " . $adiacct . " to "
								. $key . '. Aborted.', true, true);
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
							LogIt($affected . ' Homes updated when adding match_id for account '
								. $adiacct . '. Aborted.', true);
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
						$total_addrs++;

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
							trigger_error("Function CheckHomes(): Failed to update ADI home info "
								. "with eUnify info using address match:\r\n  Err: "
								. mysqli_error($conn) . "\r\n  SQL: " . $sql2 . "\r\n");
							LogIt("<br>Failed to update ADI home info with eUnify info for account "
								. $e['AccountId'] . ". Aborted.<br>", true, true);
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
					 		.	'"Updated ADI home using address match." )';
					 	$qry3 = mysqli_query($conn, $sql);
					 	if (!$qry3) {
							trigger_error("Function CheckHomes() - Failed to insert changes record "
								. "for address match account and match ID update:\r\n"
								. '  Err: ' . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
							LogIt('<br>Failed to insert changes record for address match. Aborted.<br>',
								true, true);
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
						. $adiaddr . '<br>';
					$unmatched++;
					$total_unmatched++;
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
						LogIt('<br>Unmatched home record insert failed. Aborted.<br>', true, true);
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

//		LogIt(RJust($accts)		. ' homes were matched by account number.<br>');
//		LogIt(RJust($addrs) 	. ' homes were matched by address.<br>');
		if ($unmatched > 0)
			LogIt(RJust($unmatched) . ' homes could not be matched to ones in eUnify.<br>');
		UpdateStats($ca_id);
		if (strlen($unmatched_text) > 0) LogIt($unmatched_text);

		// records with the same UnitId/home_match_id are not examined for changes.

		// look for records in eUnify but not in ADI. If found, add to ADI.
		foreach($eU as $id => $e) {
			// If no eUnify address, do NOT add.
			if (!array_key_exists($id, $adi) && strlen($e['UnitAddress']) > 0) {
				$sql3 = 'INSERT INTO homes ( home_cam, home_ca, home_acct, home_match_id, '
					.	'home_owner_last, home_house, home_street, home_unit, '
					.	'home_city, home_state, home_zip, home_county, home_date_added ) '
					.	'VALUES ( '
					.	$cam . ', ' . $ca_id . ', '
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
					trigger_error("Function CheckHomes(): Failed to add new home to ADI:\r\n"
						. "  Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql3 . "\r\n");
					LogIt("<br>Failed to add new home to ADI. CA " . $ca_id . ", " . $e['AccountId']
						. '<br>', true, true);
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
			 		LogIt("<br>Failed to insert eunify_updates record for new home.<br>", true, true);
			 		mysqli_free_result($qry); // for CAs query
			 		mysqli_close($conn);
			 		return false;
			 	}
			 	$added++;
			 	$total_added++;
			} // end of not new record
		} // end of $eU foreach

		UpdateStats($ca_id);
		if ($added > 0)
			LogIt(RJust($added) . " new homes were added.<br>", true);

		// Check for dropped homes to be deactivated. They were in ADI but not in eU.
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
					LogIt('<br>Failed to deactivate home ' . $a['home_id'] . '. Aborted.', true);
			 		mysqli_free_result($qry); // for CAs query
					mysqli_close($conn);
					return false;
				}
				$deactivated++;
			 	$total_dropped++;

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
					LogIt('<br>Failed to add deactivated home to eunify_updates. Aborted.', true, true);
			 		mysqli_free_result($qry); // for CAs query
			 		mysqli_close($conn);
			 		return false;
			 	}
			} // end of foreach dropped
		}
		UpdateStats($ca_id);
		if ($deactivated > 0)
			LogIt(RJust($deactivated) . " were deactivated in ADI.<br>");

		// now look for owner changes - same UnitId/match_id, different account.
		// As homes in ADI have been added or deactivated, get a refreshed list.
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
			trigger_error("Function CheckHomes() - Failed to retrieve ADI homes for owner changes:\r\n"
				. "  Err: " . mysqli_error($conn) . "\r\n  SQL:  " . $sql . "\r\n");
			LogIt("<br>Failed to fetch ADI homes to test for ownership changes. Aborted.<br>", true);
			UpdateStats($ca_id, "Could not retrieve homes for updates.");
			mysqli_free_result($qry);
			mysqli_close($conn);
			return false;
		}
		while ($row2 = mysqli_fetch_assoc($qry2)) {
			$row2 = ReadPrep($row2);
			$adi[$row2['home_match_id']] = $row2;
		}
		LogIt(RJust(mysqli_num_rows($qry2)) . " homes active in ADI after processing.<br>");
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
						LogIt('<br>Failed to update home ID '
							. $homeID . ' for new owner. Aborted.<br>', true);
						UpdateStats($ca_id, "Update of home_id " . $homeID . " failed.", true, true);
						mysqli_free_result($qry);
						mysqli_close($conn);
						return false;
					}

					$updated++;
					$total_changed++;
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
						LogIt('<br>Failed to add updated record to eunify_updates. Aborted.', true, true);
						UpdateStats($ca_id, "Insert of changes record failed for home_id " . $homeID);
				 		mysqli_free_result($qry); // for CAs query
				 		mysqli_close($conn);
				 		return false;
				 	}
				} // end of account numbers don't match
			} // end of match to eUnify ID
		} // end of individual association
		// Update the stats record.
		UpdateStats($ca_id);
		if ($updated > 0)
			LogIt(RJust($updated) . " homes had owner updated.<br>");
	} // end of read while for all associations.

	$sql = 'SELECT COUNT(*) FROM eUnify_bad_info';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to get count of bad info records:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n");
		$total_eU_lacking = -1;
	} else {
		$row = mysqli_fetch_row($qry);
		$total_eU_lacking = $row[0];
		mysqli_free_result($qry);
	}

	if ($total_eU_lacking > 0) {
		LogIt("<br>There are " . $total_eU_lacking
			. " eUnify homes with missing or invalid information:<br>");
		LogIt("   Assn  Account  Owner/Address" . str_repeat(" ", 39) . "Problem<br>");
		LogIt("  " . str_repeat("-", 102) . '<br>');
		$sql = 'SELECT * FROM eUnify_bad_info';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed to get list of homes with bad info:\r\n  Err:"
				. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
			LogIt("  (Query to get list failed.)");
		} else {
			while($row = mysqli_fetch_assoc($qry)) {
				extract($row);
				$prtline = '  ' . $eu_ca . '  ' . $eu_acct . '  ';
				if (stripos($eu_note, 'address') !== false) {
					$prtline .= str_pad($eu_addr, 50, ' ', STR_PAD_RIGHT);
				} else {
					$prtline .= str_pad($eu_name, 50, ' ', STR_PAD_RIGHT);
				}
				$prtline .= '  ' . $eu_note . '<br>';
				LogIt($prtline);
			}
			mysqli_free_result($qry);
		}

		$body .= "<b>There are " . number_format($total_eU_lacking, 0) . " homes in eUnify that have "
			. "name or address information that needs to be corrected.</b><br>"
			. '<span style="color:red"><b>You should refer to the log for a list of the units involved '
			. 'and make the necessary changes in eUnify.</b></span><br>';
	}

	mysqli_close($conn);
	LogIt('<br>The homes update completed successfully.', true, true);
	return true;
} // end of CheckHomes()


function UpdateStats($ca=-1, $note='')
{
	if ($ca == -1) return false;

    global $siteURL, $softURL; // RAY-URLS 2021-11-10
	global $cam, $cam_code, $cam_primary_name, $cam_primary_email, $token, $url, $job,
		$log_file, $body,
		$total_adi_assns, $total_adi_used, $total_adi_bad, $total_adi_old, $total_adi_changed,
		$total_eU_assns, $total_eU_DNP, $total_eU_used, $total_eU_new,
		$total_eU_homes, $total_eU_skipped, $total_eU_lacking,
		$total_adi_homes, $total_accts, $total_addrs, $total_unmatched,	$total_added,
			$total_dropped, $total_changed, $notsetup,
		$eu_read, $eu_skip, $eu_bad, $eu_good,
		$adi_homes, $added, $accts, $addrs, $matched, $unmatched, $deactivated, $updated;

	$connU = ConnectDB();
	$sqlU = 'UPDATE eunify_stats SET'
		.  ' estats_read = ' 	. $eu_read
		. ', estats_skipped = ' . $eu_skip
		. ', estats_bad = '		. $eu_bad
		. ', estats_good = '	. $eu_good
		. ', estats_adi = '		. $adi_homes
		. ', estats_matched = '	. $matched
		. ', estats_acct = '	. $accts
		. ', estats_addr = '	. $addrs
		. ', estats_unmatched = ' . $unmatched
		. ', estats_deactivated = ' . $deactivated
		. ', estats_added = '	. $added
		. ', estats_updated = '	. $updated;

	if (strlen($note) > 0) {
		$sqlU .= ', estats_notes = IF(LENGTH(estats_notes) > 0, CONCAT( estats_notes, "<br>", '
			. '"' . $note . '" ), "' . $note . '")';
	}
	$sqlU .= ' WHERE estats_ca_id = ' . $ca;
	$qryU = mysqli_query($connU, $sqlU);

	// for testing only. failure is not critical afterwards.
	if (!$qryU) {
		LogIt('<br>Stats update query for ' . $ca . ' failed. Aborted.<br>', true);
		trigger_error("Function StatsUpdate(): Query failed:\r\n  Err: "
			. mysqli_error($connU) . "\r\n  SQL: " . $sqlU . "\r\n");
		mysqli_close($connU);
		return false;
	}
	mysqli_close($connU);
	return true;
} // end of UpdateStats()


// MAIN PAGE CODE

	global $cam, $cam_code, $cam_primary_name, $cam_primary_email, $token, $url, $job,
		$log_file, $body,
		$total_adi_assns, $total_adi_used, $total_adi_bad, $total_adi_old, $total_adi_changed,
		$total_eU_assns, $total_eU_DNP, $total_eU_used, $total_eU_new,
		$total_eU_homes, $total_eU_skipped, $total_eU_lacking,
		$total_adi_homes, $total_accts, $total_addrs, $total_unmatched,	$total_added,
			$total_dropped, $total_changed, $notsetup,
		$eu_read, $eu_skip, $eu_bad, $eu_good,
		$adi_homes, $added, $accts, $addrs, $matched, $unmatched, $deactivated, $updated;

$body = '';
$cam = 6; // CWD
$cam_code = 'CWD';
$cam_primary_name = '';
$cam_primary_email = '';
$token = '';
$url = 'https://ws.eunify.net/v2/eunifyinfows.asmx/';

// zero totals for job.
$total_adi_assns	= 0;	// Active ADI associations returned
$total_adi_bad		= 0;	// ADI associations with invalid ca_clients_id.
$total_adi_used		= 0;	// ADI associations processed
$total_adi_old		= 0;	// ADI associations not in eUnify.
$total_adi_changed	= 0;	// ADI associations updated from eUnify.

$total_eU_assns		= 0;	// eUnify associations fetched
$total_eU_DNP		= 0;	// eUnify associations skipped due to do not process.
$total_eU_used		= 0;	// eUnify associations processed.
$total_eU_new		= 0;	// eUnify associations not in ADI.

$total_eU_homes		= 0;	// eUnify homes returned
$total_eU_skipped	= 0;	// eUnify homes for previous owners
$total_eU_lacking	= 0;	// eUnify homes with missing required fields

$total_adi_homes	= 0;	// ADI homes returned
$total_accts		= 0;	// ADI homes with valid account number but invalid match_id
$total_addrs		= 0;	// ADI homes with invalid account number and match_id
$total_unmatched	= 0;	// ADI homes that could not be matched by either or address.
$total_added 		= 0;	// New homes added to ADI from eUnify.
$total_dropped 		= 0;	// ADI homes deactivated due to no longer being in eUnify
$total_changed 		= 0;	// ADI homes updated with new eUnify data.

// zeroed before homes for each association are processed.
$eu_read 	= 0;
$eu_skip 	= 0;
$eu_bad  	= 0;
$eu_good 	= 0;
$adi_homes	= 0;
$eu_lacking	= 0;
$added   	= 0;
$accts	 	= 0;
$addrs	 	= 0;
$unmatched 	= 0;
$matched	= 0;
$deactivated= 0;
$updated	= 0;
$sys		= "live";
$conn 		= ConnectDB();
$starttime 	= time();

// this array is loaded in CheckAssociations() but needed in CheckHomes().
$notsetup	= array();

//echo '<br>Starting job...<br>';

// set up log file
$log_file = $siteroot . "/clients/" . $cam_code . "/eUnifyLog.txt";

if (!$f = fopen($log_file,"w")) {
	trigger_error("Could not create eUnify log file " . $log_file . ". Program aborted.");
	echo '<br>Could not create log file. Aborted.';
	exit;
} elseif (!fclose($f)) {
	trigger_error("Initial close of eUnify log file failed. Program aborted.");
	echo '<br>Could not close log file after creating. Aborted.';
	exit;
}

LogIt('<br>New eUnify job started ' . date('Y-m-d H:i:s', $starttime) . '<br>');

// Add the job.
$sql = 'INSERT INTO eunify_jobs ( job_cam ) VALUES ( ' . $cam . ' )';
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("Failed to add new eUnify job record:\r\n  Err: "
		. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
	LogIt('<br>Failed to create job record. Aborted.');
	mysqli_close($conn);
	exit;
}
$job = mysqli_insert_id($conn);

// get client info.
$sql = 'SELECT cam_code, cam_primary_name, cam_primary_email FROM cam WHERE cam_id = ' . $cam;
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("Query for cam info failed:\r\n  Err: " . mysqli_error($conn)
		. "\r\n  SQL: " . $sql . "\r\n");
	LogIt('<br>Could not retrieve CAM info. Aborted.');
	mysqli_close($conn);
	exit;
} else {
	$row = mysqli_fetch_assoc($qry);
	$row = ReadPrep($row);
	extract($row);
	mysqli_free_result($qry);
}

// Reset the eUnify tables.
$sql = 'TRUNCATE TABLE `eUnify_updates`';
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("Failed to empty updates table:\r\n  Err: "
		. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
	LogIt('<br>Could not empty updates table. Aborted.', true, true);
	mysqli_close($conn);
	exit;
}
$sql = 'ALTER TABLE `eUnify_updates` AUTO_INCREMENT = 1';
$qry = mysqli_query($conn, $sql);

$sql = 'TRUNCATE TABLE `eUnify_stats`';
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("Failed to empty stats table:\r\n  Err: "
		. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
	LogIt('<br>Could not empty stats table. Aborted.', true, true);
	mysqli_close($conn);
	exit;
}
$sql = 'ALTER TABLE `eUnify_stats` AUTO_INCREMENT = 1';
$qry = mysqli_query($conn, $sql);

$sql = 'TRUNCATE TABLE `eUnify_bad_info`';
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("Failed to empty bad info table:\r\n  Err: "
		. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
	LogIt('<br>Could not empty bad info table. Aborted.', true, true);
	mysqli_close($conn);
	exit;
}
$sql = 'ALTER TABLE `eUnify_bad_info` AUTO_INCREMENT = 1';
$qry = mysqli_query($conn, $sql);

// this one is keyed on home_id. No auto-increment field.
$sql = 'TRUNCATE TABLE `eUnify_unmatched`';
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("Function CheckHomes(): Failed to empty unmatched table:\r\n  Err: "
		. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
	LogIt('<br>Could not empty unmatched table. Aborted.', true, true);
	mysqli_close($conn);
	exit;
}

mysqli_close($conn);
$rnd = mt_rand(1,100);

// RAY-URLS 2021-11-10
$logurl = $siteURL . "/clients/$cam_code/eUnifyLog.txt?rnd=$rnd";
$PHPlog = $softURL . "/PHP_Errors.txt";
if (stripos($siteURL, "thenewais") !== false) $sys = "test";

if (!CheckAssociations()) {
	trigger_error("Function CheckAssociations() for " . $cam_code . " failed. Program aborted.");
	LogIt("<br><br>The program did not complete successfully.<br>");
	$body = "The eUnify update started " . date("M d, Y H:i", $starttime) . " failed during "
		. 'function CheckAssociations().<br><br>Refer to the <a href="' . $logurl . '">'
		. 'Job Log</a> and the <a href="' . $PHPlog . '">PHP Error Log</a> for details.<br>';
	Send_eUnify_Email("Associations Error", $body, 'eUnify Associations Update Failed', 1, true, $sys);
	exit;
}

if (!CheckHomes()) {
	trigger_error("Function CheckHomes() for " . $cam_code . " failed. Program aborted.");
	LogIt("<br><br>The program did not complete successfully.<br>");
	$body = "The eUnify update started " . date("M d, Y H:i", $starttime) . " failed during "
		. 'function CheckHomes().<br><br>Refer to the <a href="' . $logurl . '">'
		. 'Job Log</a> and the <a href="' . $PHPlog . '">PHP Error Log</a> for details.<br>';
	Send_eUnify_Email("Homes Error", $body, 'eUnify Homes Update Failed', 1, true, $sys);
	exit;
}

$conn = ConnectDB();

$sql = 'SELECT COUNT(*) FROM homes WHERE home_cam = ' . $cam . ' AND home_active = "Y"';
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("Failed when getting new active homes count:\r\n  Err: " . mysqli_error($conn)
		. "\r\n  SQL: " . $sql . "\r\n");
	$active = -1;
} else {
	$row = mysqli_fetch_row($qry);
	$active = $row[0];
	mysqli_free_result($qry);
	mysqli_close($conn);
}

LogIt('<br><br>Update Summary<br>');
LogIt(RJust($total_adi_assns, 6) 	. ' Total Active Associations<br>');
LogIt(RJust($total_adi_used, 6) 	. ' Total Associations Processed<br>');
//LogIt(RJust($total_adi_homes, 6) 	. ' Total Active ADI Homes Processed<br>');
LogIt(RJust($total_changed, 6)		. ' Total New Owners<br>');
LogIt(RJust($total_added, 6) 		. ' Total New Homes Added<br>');
LogIt(RJust($total_dropped, 6) 		. ' Total Old Homes Deactivated<br>');
if ($active > -1) {
	LogIt(RJust($active, 6)			. ' Total Homes Active Now<br>');
}
LogIt(RJust($total_unmatched, 6)	. ' Total ADI Homes Unmatched in eUnify<br>');

$et = time() - $starttime;
$et = date("i:s", $et);
Logit('<br><br>Runtime was ' . $et);

// Send client email.
// Add the summary info. All previous bodies end in double <br>
$body .= '<br><b>Job Summary:</b>';
	$body .= '<div><table style="margin-left:5px">'
	.	'<tr><td style="text-align:right">'
	. number_format($total_adi_assns,0)
	.	'</td><td>Active Associations in ADI</td></tr>'
//	.	'<tr><td style="text-align:right">'
//	. number_format($total_adi_homes,0)
//	.	'</td><td>Active Homes in ADI Before</td></tr>'
	.	'<tr><td style="text-align:right">'
	. number_format($total_changed,0)
	.	'</td><td>New Owners for Current Homes</td></tr>'
	.	'<tr><td style="text-align:right">'
	. number_format($total_added,0)
	.	'</td><td>New Homes Added</td></tr>';

if ($total_unmatched > 0) {
	$body .= '<tr><td style="text-align:right">'
		. number_format($total_unmatched,0)
		. '</td><td>Total ADI Homes Without Matching Home in eUnify</td></tr>';
}

$body .= '<tr><td style="text-align:right">'
	. number_format($total_dropped,0)
	.	'</td><td>Old Homes Deactivated</td></tr>';

if ($active > -1) {
	$body .= '<tr><td style="text-align:right">'
		. number_format($active,0)
		.	'</td><td>Active Homes Now in ADI</td></tr>';
}

$body .= '</table></div><br>You can view the details of the results by clicking <a href="'
	. $logurl . '">here</a>.'
	. ' Note, however, that the log is overwritten each time an update is done. If you think you will '
	. 'need the information later, copy and paste it into a text file on your computer.'
	. '<br><br>Sincerely,<br>ADI Support<br>';

$subj = 'eUnify Update Processed ' . date('M d, Y H:i', time());

// function Send_eUnify_Email($calledby='(unknown)', $body='', $subj='eUnify Updates',
//		$pri=3, $support=false, $sys='live')

$txt = Send_eUnify_Email("Final To Client", $body, $subj, 3, false, $sys);
if ($txt != 'success') {
	$body = "The eUnify update completed " . date("M d, Y H:i", time()) . " completed but the email "
		. 'to the client failed due to "' . $txt . '".<br><br>Refer to the <a href="' . $logurl . '">'
		. 'Job Log</a> and the <a href="' . $PHPlog . '">PHP Error Log</a> for details.<br>';
	Send_eUnify_Email("Email Error", $body, 'eUnify Client Email Failed', 1, true, $sys);
	LogIt('<br>Client Email Failed<br>');
	exit;
}

LogIt("<br><br>The program completed successfully.");
//echo '<br>Program ran successfully.<br>';

?>