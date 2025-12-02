<?php

include_once("adiInclude.php");

$msgs = array(
	'norulesmsg' => "There are no association rules regarding renting/leasing.",
	'cngYmsg' => "The association is currently considering changing its rental rules.",
	'cngNmsg' => "The association is not currently considering changing its rental rules.",
	'cngUmsg' => "It is unknown if the association is considering changes to its rental rules.",
	'addYmsg' => "The association is currently considering adding rental rules.",
	'addNmsg' => "The association is not currently considering adding rental rules.",
	'addUmsg' => "It is unknown if the association is considering adding rental rules.",
	'proYmsg' => "Renting/Leasing is prohibited by this association.",
	'numUmsg' => "It is unknown if there is a limit on the total number of rental units.",
	'numNmsg' => "There is no limit on the total number of rental units.",
	'ownUmsg' => "It is unknown if there is a limit on the number of rental units per owner.",
	'ownNmsg' => "There is no limit on the number of rental units per owner."
);

$notices = '';

$conn = ConnectDB();

$sql = "UPDATE ca2 INNER JOIN bs_rent ON ca_id = bs_id "
	.	"SET ca_rental_notes = old_msg";
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	$err = mysqli_error($conn);
	die("Reset failed: " . $err);
}

$sql = "TRUNCATE TABLE bs_rent";
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	$err = mysqli_error($conn);
	die("Empty failed: " . $err);
}
 
$sql = 'SELECT * FROM ca2';
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	mysqli_close($conn);
	die('Read query failed.');
}

while($row = mysqli_fetch_assoc($qry)) {
	extract($row);
	$hold = '';
	$t = $ca_rental_notes;
	$n = $t;
	$c1 = 0;
	$c2 = 0;
	$c3 = 0;
	$c4 = 0;
	$c5 = 0;
	if (strlen($t) > 0) {
		// remove all current standard messages.
		foreach($msgs as $msg) {
			$t = str_replace($msg, '', $t);
		}
		while(strpos($t, "\r\n") !== false) {
			$t = str_replace("\r\n", "<br>", $t);
			$c1++;
		}
		while(strpos($t, "\\n") !== false) {
			$t = str_replace("\\n", "<br>", $t);
			$c2++;
		}
		while(strpos($t, "\n") !== false) {
			$t = str_replace("\n", "<br>", $t);
			$c3++;
		}
/*		
		while(strpos($t, chr(13)) !== false) {
			$t = str_replace(chr(13), '<br>', $t);
			$c3++;
		}
		while(strpos($t, chr(10)) !== false) {
			$t = str_replace(chr(10), '<br>', $t);
			$c4++;
		}
*/
		while(strpos($t, "<br><br>") !== false) {
			$t = str_replace("<br><br>", "<br>", $t);
			$c4++;
		}
		$t = trim($t, '<br>');
		$t = trim($t);
/*		
if ($c1 > 0 || $c2 > 0 || $c3 > 0 || $c4 > 0 || $ca5 > 0) {
	$notices .= $ca_id . "- rn" . $c1 . "  nx2: " . $c2 . "  nx1: " . $c3 
			. "  brx2: " . $c4 . '<br>';
}
*/			
		// hold remaining part of message
		if ($ca_rental_changes == 'Y' || $ca_rental_limited_num == 'Y' || $ca_rental_limited_owner == 'Y') {
			$hold = $t;
		}
		$t = '';
	} // end of original message > ''
	
	// add needed messages in order
	if ($ca_rental_rules == 'N') {
													$t .= "<br>" . $msgs['norulesmsg'];
		if ($ca_rental_changes == 'N') 				$t .= "<br>" . $msgs['addNmsg'];
		else if ($ca_rental_changes == 'U')			$t .= "<br>" . $msgs['addUmsg'];
		else if ($ca_rental_changes == 'Y' && strlen($hold) == 0)
													$t .= "<br>" . $msgs['addYmsg'];
		
	} elseif ($ca_rental_rules == 'Y') {
	
		if ($ca_rental_prohibited == 'Y') {
														$t .= "<br>" . $msgs['proYmsg'];
			if ($ca_rental_changes == 'N') 				$t .= "<br>" . $msgs['cngNmsg'];
			else if ($ca_rental_changes == 'U')			$t .= "<br>" . $msgs['cngUmsg'];
			else if ($ca_rental_changes == 'Y' && strlen($hold) == 0)
														$t .= "<br>" . $msgs['cngYmsg'];
		
		} elseif ($ca_rental_prohibited == 'N') {
			if ($ca_rental_changes == 'N') 				$t .= "<br>" . $msgs['cngNmsg'];
			else if ($ca_rental_changes == 'U')			$t .= "<br>" . $msgs['cngUmsg'];
			else if ($ca_rental_changes == 'Y' && strlen($hold) == 0)
														$t .= "<br>" . $msgs['cngYmsg'];
														
			if ($ca_rental_limited_num == 'N') 			$t .= "<br>" . $msgs['numNmsg'];
			elseif ($ca_rental_limited_num == 'U') 		$t .= "<br>" . $msgs['numUmsg'];
			if ($ca_rental_limited_owner == 'N')		$t .= "<br>" . $msgs['ownNmsg'];
			elseif ($ca_rental_limited_owner == 'U')	$t .= "<br>" . $msgs['ownUmsg'];
		}
	}
	
	// add back any held part
	if (strlen($hold) > 0) $t .= '<br>' . $hold;
	$t = trim($t, '<br>');
	$t = trim($t);
	
	// insert the reset record
	$sql2 = "INSERT INTO bs_rent (bs_id, old_msg, new_msg) "
		.	'VALUES ( ' . $ca_id . ', "' . $n . '", "' . $t . '" )';
	$qry2 = mysqli_query($conn, $sql2);
	if (!$qry2) {
		mysqli_free_result($qry);
		$err = mysqli_error($conn);
		mysqli_close($conn);
		die("bs_rent insert failed for CA " . $ca_id . ": " . $err);
	}
	
	// update the association info
	$sql3 = 'UPDATE ca2 SET ca_rental_notes = "' . $t .'" '
		.	'WHERE ca_id = ' . $ca_id;
	$qry3 = mysqli_query($conn, $sql3);
	if (!$qry3) {
		$err = 'Update for CA ' . $ca_id . " failed:\r\n  " . mysqli_error($conn) . "\r\n";
		trigger_error($err);
		mysqli_free_result($qry);
		mysqli_close($conn);
		die("CA2 update failed.");
	}		
} // end of read while

mysqli_free_result($qry);
mysqli_close($conn);

//echo $notices;
die('<br>Completed.');
	
?>
