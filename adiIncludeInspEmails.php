<?php // software/adiIncludeInspEmails.php
require_once("adiInclude.php"); // RAY
require_once 'swiftmailer-5.x/lib/swift_required.php';

/*
	2024-08-08 - Replaced ADI emails with new ones.
	
*/

function SendInspEmail($type='', $id=0, $extra='')
{
/*
	Sends a HTML email to inspector to advise on assignment or cancellation.
	Returns BLANK on success, error message on failure.
	(This is unlike other email calls, which look for a return of "Success!".)

	REQUIRES PRE-EXISTING DATABASE CONNECTION AS $connI.

*/
	if (!$type > '') 	return "Missing inspection email type.  Please advise Tech Support.";
	if ($id < 1)		return "Missing inspection email record.  Please advise Tech Support.";

	if ($type == 'assign' && $extra > '') $type = "change";

	// NOTE: Inspector may not have been assigned.  Use LEFT join for users table.

	global $siteroot, $siteURL, $softURL; // RAY-URLS 2021-11-10

	$connI = ConnectDB();

	$sqlI= "SELECT inspections.*, orders.*, ca1.ca_alias, cam.cam_alias, "
		 . "cam.cam_code, cam.cam_primary_name, cam.cam_primary_email, "
		 . "users.user_id, users.user_first, users.user_middle, users.user_last, users.user_email, "
		 . "users.user_email_alt "
		 . "FROM inspections "
		 . "INNER JOIN orders ON inspections.insp_ord_id = orders.ord_id "
		 . "INNER JOIN ca1 ON inspections.insp_ca = ca1.ca_id "
		 . "INNER JOIN cam ON inspections.insp_cam = cam.cam_id "
		 . "LEFT JOIN users ON inspections.insp_assigned_to = users.user_id "
		 . "WHERE inspections.insp_id = " . $id;
	$qryI = mysqli_query($connI, $sqlI);
	if (!$qryI) {
		trigger_error("Failed when retrieving inspection data:\r\n  Err: " . mysqli_error($connI)
			. "\r\n  SQL: " . $sqlI . "\r\n");
		mysqli_close($connI);
		return "Could not retrieve data for email to inspector.  Please advise Tech Support.";
	}

	$rows = mysqli_num_rows($qryI);
	if ($rows == 0) {
		trigger_error("No inspection data returned by query:\r\n  SQL: " . $sqlI . "\r\n");
		mysqli_free_result($qryI);
		mysqli_close($connI);
		return "No data returned from inspector email query. Please advise Tech Support.";
	}

	$rowI = mysqli_fetch_assoc($qryI);
	extract($rowI);
	mysqli_free_result($qryI);

	// If inspection is being cancelled and has not yet been assigned, no email is needed.
	if ($type == 'cancel' && !$insp_assigned_to > 0) {
		mysqli_close($connI);
		return '';
	}

	// Path to email file
	$sitelink = $siteURL; // RAY-URLS 2021-11-10

	// Build assignee's name.
	if (strlen($user_middle) < 3) {
		if (strlen($user_first) < 3) $shortname = trim($user_first . " " . $user_middle);
		else $shortname = $user_first;
	} else {
		if (strlen($user_first) < 3) $shortname = $user_middle;
		else $shortname = $user_first;
	}
	$assignee = $shortname . " " . $user_last;

	// Get the old inspector's emails, if needed and if available.
	$emailOld = '';
	$emailOldAlt = '';
	$oldname = '';
	if ($type == 'change') {
		$sqlI = 'SELECT user_email, user_email_alt, user_first, user_middle, user_last '
			  . 'FROM users WHERE user_name = "' . $extra . '"';
		$qryI = mysqli_query($connI, $sqlI);
		if (!$qryI) {
			// Not fatal.
			$oldname = $extra;
			trigger_error("Failed to retrieve user info for old inspector:\r\n  Err: " . mysqli_error($connI)
				. "\r\n  SQL: " . $sqlI . "\r\n");

		} elseif (mysqli_num_rows($qryI) == 1) {
			$rowI = mysqli_fetch_row($qryI);
			$emailOld 		= $rowI[0];
			$emailOldAlt 	= $rowI[1];
			$oldfirst 		= $rowI[2];
			$oldmiddle 		= $rowI[3];
			$oldlast 		= $rowI[4];
			mysqli_free_result($qryI);
			if (strlen($oldmiddle) < 3) {
				if (strlen($oldfirst) < 3) $oldname = trim($oldfirst . " " . $oldmiddle) . " " . $oldlast;
				else $oldname = $oldfirst . " " . $oldlast;
			} else {
				if (strlen($oldfirst) < 3) $oldname = $oldmiddle . " " . $oldlast;
				else $oldname = $oldfirst . " " . $oldlast;
			}
		} else {
			// No return. Not fatal.
			mysqli_free_result($qryI);
			$oldname = $extra;
		}
	}

	// Insert a new email record and get its ID.  It will be conpleted later.
	$emailKey = 0;
	$sqlE = 'INSERT INTO emails ( email_type, email_rec, email_time, email_success ) '
			. 'VALUES ( "' . $type . '", ' . $id . ", '" . date('Y-m-d H:i:s', time()) . "', " . '"N" )';
	$qryE = mysqli_query($connI, $sqlE);
	if (!$qryE) {
		trigger_error("Insert of new emails record failed:\r\n  Err: " . mysqli_error($connI)
			. "\r\n  SQL: " . $sqlE . "\r\n");
		mysqli_close($connI);
		return "Could not add email record. The email was not sent.";
	}
	$emailKey = mysqli_insert_id($connI);
	$_SESSION['sn_email_id'] = $emailKey;

	// Build the components for the email.

	// Prepare To address.
	$to = array($user_email => $assignee);
	if ($user_email_alt > '') $to[$user_email_alt] = $assignee;

	// Prepare Cc address.
	$cc = array();
	if ($emailOld > '') 	$cc[$emailOld] = $oldname;
	if ($emailOldAlt > '') 	$cc[$emailOldAlt] = $oldname;

	// Prepare Bcc address.  (Only used in testing.)
	$bcc = array();

	// SUBJECT IS SET IN BODY CODE.
	$subj = '';

	// Prepare From and ReplyTo addresses.
	if (isset($_SESSION['sn_user_short_name']) && isset($_SESSION['sn_user_email'])) {
		$replyTo = array($_SESSION['sn_user_email'] => $_SESSION['sn_user_short_name']);
		$sentBy = array($_SESSION['sn_user_email'] => $_SESSION['sn_user_short_name']);
	} else {
		$replyTo = array("support@resaledocpro.com" => "Tech Support");
		$sentBy = array("support@resaledocpro.com" => "Tech Support");
	}

	// Importance/Priority.
	if ($ord_rush == "Y") $mailPriority = 1;
	else $mailPriority = 3;

	// Body Type
	$bodyType = "text/html";

	$body = '';

	if (!$ord_home_owner > '') $ownername = "(not provided)";
	else $ownername = $ord_home_owner;

	$homeaddr = trim($ord_home_house . ' ' . $ord_home_street);
	$maplink = $homeaddr;

	if ($ord_home_unit > '') $homeaddr .= " # " . $ord_home_unit;
	$homecsz = trim($ord_home_city . ", " . $ord_home_state . "  " . $ord_home_zip);
	$maplink .= ", " . $homecsz;
	$maplink = str_replace(" ", "+", $maplink);

	$maplink = "http://maps.google.com?q=" . $maplink;
	$viewstr= '<p style="font-size:80%">To view this email using your web browser click '
			. '<a href="' . $sitelink . '/software/adiLinkHandler.php?id=' . LinkEncrypt($emailKey, "emls")
			. '" target="_blank">here</a>.</p>';
	$body .= $viewstr;

	$body.= '<p>' . date('D, M j, Y g:i a T', time()) . "</p>"
		  . '<table width="400" border="0" cellpadding="0" cellspacing="0">'
		  . '<tr><td width="120" height="30">Order Number:</td><td>'
		  . '<a href="' . $sitelink . '/software/adiLinkHandler.php?id=' . LinkEncrypt($ord_id, "info")
		  . '&un=' . $user_id . '" target="_blank">'
		  . $ord_number . '</a></td></tr>'
		  . '<tr><td>Association:</td><td>' . $ca_alias .  "</td></tr>"
		  . '<tr><td>Home Address:</td><td>'. $homeaddr . "</td></tr>"
		  . '<tr><td>&nbsp;</td><td>' . $homecsz . "</td></tr>"
		  . '<tr><td>Current Owner:</td><td>' . $ownername . "</td></tr>";

	if (GoodDate($ord_closing_date)) {
		$body .= "<tr><td>Closing Date:</td><td>" . date('M j, Y', strtotime($ord_closing_date)) . '</td></tr>';
	}

	$url = $sitelink . "/software/adiLinkHandler.php?id=" . LinkEncrypt($id, 'insp') . "&un=" . $user_id;

	$body .='<tr><td colspan="2">&nbsp;</td></tr>'
		  . '<tr><td colspan="2" height="30">'
		  . '<a href="' . $url . '" target="_blank">View Inspection Details</a></td></tr>';
	if ($type != 'cancel') {
		$url = $sitelink . "/software/adiLinkHandler.php?id=" . LinkEncrypt($id, 'clse') . "&un=" . $user_id;
		$body .= '<tr><td colspan="2" height="30">'
			   . '<a href="' . $maplink . '" target="_blank">Map of Address</a></td></tr>'
			   . '<tr><td colspan="2" height="30">'
		       . '<a href="' . $url . '" target="_blank">Close This Inspection</a></td></tr>';
	}
	$body .= '</table>';

	$body .= "<p>Dear " . $shortname . ":</p>";

	if ($type == 'cancel') {
		$body = '<body>
<div class="container"><p style="font-size=115%; font-weight:bold; color:red">INSPECTION CANCELLED</p>' . $body
			  . "<p>This inspection has been cancelled.<br>"
			  . "&nbsp;&nbsp;Reason: " . $extra . '</p>';
		$subj = "Inspection Cancelled - " . $ord_number;

	} elseif ($type == 'assign') {
		$body = '<body>
<div class="container"><p style="font-size=115%; font-weight:bold; color:red">INSPECTION ASSIGNMENT</p>' . $body
			  . "<p>You have been assigned the above inspection.</p>";
		$subj = "Inspection Assignment - " . $ord_number;

	} elseif ($type == 'change') {
		$body = '<body>
<div class="container"><p style="font-size=115%; font-weight:bold; color:red">INSPECTOR CHANGE</p>' . $body
			  . "<p>You have been assigned the above inspection, replacing " . $oldname . ".</p>";
		$subj = "Assignment Change - " . $ord_number;

	} else {
		mysqli_close($connI);
		return "Invalid inspection email type.  Please advise Tech Support.";
	}

	if ($type != "cancel") {
		if ($insp_done_for == "E") {
			$body .= "<p>Inspection is required for the exterior only.</p>";
		} else {
			$body .= "<p>Inspection is required for BOTH the interior and exterior.</p>";
		}
		if ($ord_rush == "Y") {
			$body .= '<p style="color:#F00; font-weight:bold">'
			.	'NOTE! THIS IS A RUSH ORDER!</p>';
		}
	}

	$body .=  "<p>Contact me with any questions.</p>"
			. "<p>Thank you,</p>";

	if (!isset($_SESSION['sn_user_type']) || !isset($_SESSION['sn_user_short_name'])) {
		$body .= $cam_primary_name . '<br><a mailto:"' . $cam_primary_email . '">' . $cam_primary_email . '</a><br>';
	} elseif ($_SESSION['sn_user_type'] == "System Admin") {
		$body .= $cam_primary_name . '<br><a mailto:"' . $cam_primary_email . '>' . $cam_primary_email . '</a><br>';
	} else {
		$body .= $_SESSION['sn_user_short_name'] . "<br>"
			  . '<a mailto="' . $_SESSION['sn_user_email'] . '">' . $_SESSION['sn_user_email'] . '</a><br>';
	}

	$body .= ' <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>
</html>';

	// Special for test system.
	if (stripos($siteroot, "test") !== false || stripos($siteroot, "thenew") !== false || $cam_code == 'TST') {
		// only send to Bruce
		$to = array();
		$cc = array();
		$to['bruce@resaledocpro.com'] = "Bruce - ResaleDocPro";
	}

	// Create the message
	$message = Swift_Message::newInstance()

	  // Give the message a subject
	  ->setSubject($subj)

	  // Set the From address with an associative array
	  ->setFrom($sentBy)

	  // Set the Sender address.
	  ->setSender(array('emails@resaledocpro.com'))

	  // Set bounce notification.
	  ->setReturnPath('support@resaledocpro.com')

	  // Set the Reply To address with an associative array.
	  ->setReplyTo($replyTo)

	  // Set the To addresses with an associative array
	  ->setTo($to)

	  // Priority
	  ->setPriority($mailPriority)

	  // Give it a body
	  ->setBody($body, $bodyType)

	  // And optionally an alternative body
//	  ->addPart('<q>Here is the message itself</q>', 'text/html')
	  ;

	// if cc or bcc are there, add them.
	if (count($cc) > 0) $message->setCC($cc);
	if (count($bcc) > 0) $message->setBcc($bcc);

/**
 * Setup the transport and mailer
 */
	$transport = new Swift_SmtpTransport('127.0.0.1', 25);
	$mailer = Swift_Mailer::newInstance($transport);

	$msgsent = false;
	$emailErr = '';
	try {
		$msgsent = $mailer->send($message);
	} catch (Exception $e) {
		$emailErr = $e->getMessage();
		trigger_error('Inspection email send failed: ' . $e->getMessage());
	}

	if ($msgsent) {
		// successful email
		if ($type == 'cancel') {
			$type = 'InspCnl';
		} elseif ($type == 'change') {
			$type = 'InspCng';
		} else {
			$type = 'InspAsgn';
		}
		$sendtime = date('Y-m-d H:i:s', time());

		if (!isset($_SESSION['sn_user_id'])) $email_user = 1;
		else $email_user = $_SESSION['sn_user_id'];

		$email_to = '';
		foreach($to as $idx => $value) {
			$email_to .= ";" . $idx;
		}
		$email_to = substr($email_to, 1, 127);

		$email_cc = '';
		if (count($cc) > 0) {
			foreach($cc as $idx => $value) {
				$email_cc .= ";" . $idx;
			}
			$email_cc = substr($email_cc, 1, 254);
		}

		// Update the emails table.
		$sqlE = 'UPDATE emails SET '
			.	'email_type = "' . $type . '", '
			.	"email_time = '" . $sendtime . "', "
			.	'email_success = "Y", '
			.	'email_rec = ' . $id . ', '
			.	'email_cam = ' . $ord_cam . ', '
			.	'email_ca = ' . $ord_ca . ', '
			.	'email_order = ' . $ord_id . ', '
			.	'email_cam = ' . $ord_cam . ', '
			.	'email_user = ' . $email_user . ', '
			.	'email_to = "'	. $email_to . '", '
			.	'email_cc = "'	. $email_cc . '" '
			.	'WHERE email_id = ' . $emailKey;

		$qryE = mysqli_query($connI, $sqlE);
		if (!$qryE) {
			trigger_error("Update of emails table failed:\r\n  Err: " . mysqli_error($connI)
				. "\r\n  SQL: " . $sqlE . "\r\n");
			mysqli_close($connI);
			return "Email sent, but couldn't update emails table.  Please contact Tech Support.";
		}

		// Add To: and Cc: at top. (This requires first removing the opening <body> tag.)
//<div class="container">
		$body = substr($body, 6);
		$txt = '<body>
<div class="container"><p style="font-size:75%">Email sent by ResaleDocPro '
			 . date('D, M j, Y g:i a T', strtotime($sendtime)) . '<br>'
			 . "To:&nbsp;";
		foreach($to as $em => $val) {
			$txt .= $em . ";";
		}
		if (count($cc) > 0) {
			$txt .= "<br>Cc:&nbsp;";
			foreach($cc as $em => $val) {
				$txt .= $em . ";";
			}
		}
		$txt .= "<br>Subject:&nbsp;" . $subj;
		$txt .= "</p><br>";
		$body = $txt . $body;

		// Add HTML header to body.
		$hd =	'<!DOCTYPE HTML> '
			.	'<html lang="en">'
			.	'<head>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1">
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">


 '
			.	'<meta http-equiv="Content-Type" content="text/html; charset=utf-8" /> '
			.	'<title>Inspection Email</title>'
			.	'</head>';

		$body = $hd . $body . '</html>';

		// Write the HTML to a file.
		$emailfile = '' . $emailKey;
		$emailfile = $type . str_pad($emailfile, 8, "0", STR_PAD_LEFT) . ".html";
		$emailfile = $_SERVER['DOCUMENT_ROOT'] . '\\emails\\' . $emailfile;

		$f_err = '';
		$fh = fopen($emailfile, 'w');
		if ($fh) {
			if (!fwrite($fh, $body)) {
				$f_err = "Could not write output file.";
			}
			fclose($fh);
		} else {
			$f_err = "Could not open output file.";
		}
		if (strlen($f_err) > 0) {
			mysqli_close($connI);
			return "Email was sent & emails table updated, but could not save a copy of the email.\\n";
			trigger_error("Could not save copy of inspection email:\r\n  Reason: " . $f_err
					. "\r\n File was: " . $emailfile);
		}

	} else {
		mysqli_close($connI);
		return "Email to inspector failed!";
	}

	mysqli_close($connI);

	return '';
}
?>