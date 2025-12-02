<?php
require_once("adiInclude.php"); // RAY
//require_once ('assets/mailer/PHPMailer.Pro.php');
//require ("assets/mailer/phpmailer.inc.php");

require_once 'assets/mailer/PHPMailer.Pro.php';
class_alias('codeworxtech\PHPMailerPro\PHPMailerPro','PHPMailerPro');
/*
	When testing, this is a form.  Session is started in this case.
	In actual use, it is an include file so no new session is needed.
	
	Attachment options:
	
		"N" No attachment. Send email with download link.
		"Z" Send email with .zip file as attachment.
		"A" Send email with individual files as separate attachments.
		"Y" Send email with ONLY report attached.  (removed 5/11/2015)

		For "A", the zip file is extracted to /temp/[userid], then the files
			are attached from there.
		For "Y", the attachments are the report from cam/assn/reports/ and any
			files from cam/assn/forms/ with the order ID, e.g. 00035005.*,
			except for *_BlankLender.pdf and *_Misc.pdf files.


NOTE!! Paths to attachments MUST use the "\\" path separators or mailer will throw an error!

EMAIL TYPES:
	FOR TYPE Ins, $id is ca_id.
	FOR TYPES Frm and Rel, $id is ord_id.
	FOR TYPES Usr, Pwd, and Reg, $id is user_id.
	FOR TYPES Del, Hard $id is del_id
	FOR ALL OTHER TYPES, $id is hist_id

  Order Emails:
	Ack		Acknowledgement:	After new order is entered.  Contains receipt.
								Reason = info results in a very slightly different email.

	BadCC	Bounced CC: email:	Uses same logic as Hold, but with text change.
	
	BadByr	Bounced Buyer:		Reason field holds client code, now only CMI or CWD.

	Byr		Buyer's Delivery:	Uses same logic as "Del", but with text changes at very top.

	Cgs		Charges Change		When change of order options will result in a charge different from
								what the customer was originally told.

	Cnl		Cancel Order		After cancelling an order.  If already paid, include refund info.

	Del		Delivery:			Sent upon order delivery. (Emailed, Shipped, or Picked Up)
								ID PASSED IS THE deliveries RECORD! History record is
								added here versus being added in advance of calling this
								function.  Action and Note for history come from bar-delimited
								text passed in param reason.

	Frm		Send lender form	Email is generated when a new order with a manual lender form is
								is paid.  Goes to Bruce.
								ID PASSED IS THE ORDER ID!

	Hard	Hardcopy delivery:	Sent upon hardcopy order delivery. (Shipped, or Picked Up)
								ID PASSED IS THE deliveries RECORD! History record is
								added here versus being added in advance of calling this
								function.  Action and Note for history come from bar-delimited
								text passed in param reason.

	Hold	Put on hold:		Requires last parameter, "reason".

	Info	(Same as Ack)		Sent by Order Info page.
								Type is changed to 'Ack' after history data is retrieved.

	Pmt		Payment Received:	Sent when payment is applied.

	Rdy		Pickup Notice:		Sent when Office Pickup order is ready.

	Ref		Refund Sent:		Sent after management's refund check has been entered or
								credit card is credited.

	Rel		Hold Release:		Called when Manual Hold is released. $reason, if provided,
								is the reason the order was put on hold. As of 1/26/2021,
								routine fetches the reason if not provided, adds the
								Hold Released history record and fetches the days on hold.

	Void	Voided Trans:		Advises of voided credit card transaction.

	Wel		For CMI.			Sends all "Welcomes" documents to new owner.

  User Emails:
	Ins		Agent Assignment:	Sent when an Insurance Agent is assigned to an association.
								ID PASSED IS THE ca_id FOR ca7!
	Pwd		Password Email:		Sent upon request.  If $reason is "Reset", different text is used.
	Reg		Registration:		Sent to user upon registering.
	Usr		User Info Change:	Sent to old and, if changed, new email address on user update.

	The Registration email is plain text.  ALL OTHERS ARE HTML.

	If rush order, send email with Importance = High.
	Separate multiple addresses with COMMA not semi-colon.

	When process is started, a new record is inserted into table "emails" and its ID is retrieved.
	Upon completion, that record is updated and, normally, the order_history record is updated.
	A file containing the HTML of the email is written to folder "Emails".

	
	2024-08-08 - Replaced ADI emails with new ones.
	
*/

function KillTempFolder($src) {
    // If source is not a directory stop processing
    if(!is_dir($src)) {
    	clearstatcache();
		$txt = 'Function KillTempFolder(): Source is not a folder - ' . $src;
		trigger_error($txt);
    	return false;
	}
	clearstatcache();

	if (!$handle = @opendir($src)) {
		$txt = 'Function KillTempFolder(): Could not open folder ' . $src;
		trigger_error($txt);
		return false;
	}

	while (($file = readdir($handle)) !== false) {
		// if $file is a file, delete it.  If it is a folder, call again for that folder.
		if ($file != "." && $file != "..") {
			if (is_dir($src . $file)) {
				clearstatcache();
				$goodkill = KillTempFolder($src . $file . "/");
				clearstatcache();
				if (!$goodkill) {
					$txt =  'function KillTempFolder(): Failed to delete subfolder '
						. $src . $file . "/";
					trigger_error($txt);
					return false;
				}
			} else {
				clearstatcache();
				$goodkill = unlink($src . $file);
				clearstatcache();
				if (!$goodkill) {
					$txt = "Function KillTempFolder(): Failed to delete file ' . $src . $file";
					trigger_error($txt);
					return false;
				}
			} // end of file is not folder.
		} // end of file is not "." or ".."
	} // end of while reading file names.

	closedir($handle);	// closedir does not return true or false

	if (!rmdir($src)) {
		$txt = "Function KillTempFolder(): Failed when removing folder " . $src;
		trigger_error($txt);
		return false;
	}
	return true;
}

function SendEmail($type='', $id=0, $reason='', $addrs='', $voided='N', $calledby='(unknown)', $mailed='')
{
/*
	Reason is used for holds, changes, refunds, and cancellations.
	Voided indicates if this email replaces a previous one.
	2013-07-23 - Now also used for "additional" payment.
*/
	global $err, $header, $body, $attach, $siteroot, $siteroot2, $emailoid;

	if (stripos($siteroot, "Test") !== false) {
		$thissite = "https://www.thenewais.com";
	} elseif (stripos($siteroot, "adinew") !== false) {
		$thissite = "http://208.6.48.16";
	} else {
		$thissite = "https://www.resaledocpro.com";
	}
    $thissite = ( ($_SERVER['HTTPS'] == 'on') ? 'https://' : 'http://') . $_SERVER['SERVER_NAME']; // RAY-URLS 2021-11-10

	if (!$type > '') 						return "Missing email type.";
	if (!$id > '' && !$emailoid > '')    	return "Missing record ID.";

	if ($type == "Esc" || $type == "Rem") return "IncludeEmails no longer processes type '" . $type . "'.";

	if (!isset($_SESSION['sn_user_type'])) 					$uid = 1;
	elseif ($_SESSION['sn_user_type'] == "Public User") 	$uid = 1;
	elseif ($_SESSION['sn_user_type'] == "Insurance Agent")	$uid = 1;
	elseif (!isset($_SESSION['sn_user_id']))				$uid = 1;
	else $uid = $_SESSION['sn_user_id'];

	if (isset($_SESSION['sn_user_name']) && $_SESSION['sn_user_name'] > '') {
		$un = $_SESSION['sn_user_name'];
	} else {
		$un = UserIP();
	}

	$deliveryTime = '';

	// Insert a new email record and get its ID.  It will be completed later.
	$connE = ConnectDB();

	$emailKey = 0;
	$emailTime = date('Y-m-d H:i:s', time());
	$emailUser = $uid;

	$sqlE = 'INSERT INTO emails ( email_type, email_rec, email_time, email_success, email_by, email_note ) '
			. 'VALUES ( ';

	if ($type == 'Ack' && $reason == "info") {
		$sqlE .= '"Info", ';
	} else {
		$sqlE .= '"' . $type . '", ';
	}

	if ($emailoid > '') $sqlE .= $emailoid; else $sqlE .= $id;

	$sqlE .=  ", "
			. "'" . $emailTime . "', "
			. '"N", '
			. '"' . $emailUser . '", '
			. '"")';
	$qryE = mysqli_query($connE, $sqlE);
	if (!$qryE) {
		trigger_error("Failed adding email record:\r\n  Err: " . mysqli_error($connE)
			. "\r\n  SQL: " . $sqlE . "\r\n");
		mysqli_close($connE);
		return "Could not add email record.";
	}
	$emailKey = mysqli_insert_id($connE);

	$attachments = array();
	$body = '';
	$to = array();
	$cc = array();
	$bcc = array();
	$toStr = '';
	$ccStr = '';
	$statustext = '';
	$ordinfo = '';
	$ordcgs = '';
	$dearname = '';
	$subj = '';
	$ord_cam = 0;
	$del_id = -1;
	$hist_id = -1;
	$user_id = -1;
	$cam_cc_mode = "Live";
	$blockedCC = "N";

	if ($type == "Usr" || $type == "Pwd" || $type == "Reg") {
		// Get the user data.
		$sqlType = "User";
		$sqlE  = "SELECT users.*, lu_text AS country FROM users "
				."LEFT JOIN lu_countries ON users.user_country = lu_countries.lu_value "
				."WHERE user_id = " . $id;
		$qryE = mysqli_query($connE, $sqlE);
		if (!$qryE) {
			mysqli_close($connE);
			return "Could not retrieve user info for ID " . $id;
		}
		if (mysqli_num_rows($qryE) == 0) {
			mysqli_free_result($qryE);
			mysqli_close($connE);
			return "No user record with ID " . $id;
		}
		$rowE = mysqli_fetch_assoc($qryE);
		extract($rowE);
		// Change ID to order id.
		$id = $user_id;
		mysqli_free_result($qryE);

	} elseif ($type == "Ins") {
		// Get the ca, cam and user info.
		$sqlType = "Agent";
		$sqlE  = "SELECT ca7.ca_id, users.user_id, users.user_first, users.user_middle, "
			   . "users.user_last, users.user_gen, users.user_email, users.user_nickname, "
			   . "ca1.ca_alias, ca1.ca_name, ca1.ca_city, ca1.ca_state, "
			   . "cam.cam_alias, cam.cam_name, cam.cam_addr, cam.cam_city, cam.cam_state, cam.cam_zip, "
			   . "cam.cam_primary_name, cam.cam_primary_phone, cam.cam_primary_email "
			   . "FROM ca7 "
			   . "INNER JOIN ca1 ON ca7.ca_id = ca1.ca_id "
			   . "INNER JOIN cam ON ca7.ca_cam = cam.cam_id "
			   . "INNER JOIN users ON ca7.ca_ins_agent_user_id = users.user_id "
			   . "WHERE ca7.ca_id = " . $id;
		$qryE = mysqli_query($connE, $sqlE);
		if (!$qryE) {
			mysqli_close($connE);
			return "Could not retrieve insurance info for ca_id " . $id;
		}
		if (mysqli_num_rows($qryE) == 0) {
			mysqli_free_result($qryE);
			mysqli_close($connE);
			return "No insurance info returned for ca_id " . $id;
		}
		$rowE = mysqli_fetch_assoc($qryE);
		extract($rowE);
		// Change ID to order id.
		$id = $ca_id;
		mysqli_free_result($qryE);

	} else {
		// not a user type email.
		// If this is a delivery, get the delivery info.  This will allow retrieving the order data.
		if ($type == "Del" || $type == "Byr") {
			$sqlE  = "SELECT * FROM deliveries WHERE del_id = " . $id;
			$qryE  = mysqli_query($connE, $sqlE);
			if (!$qryE) {
				mysqli_close($connE);
				return "Could not retrieve delivery info for del_id " . $id;
			}
			if (mysqli_num_rows($qryE) == 0) {
				mysqli_free_result($qryE);
				mysqli_close($connE);
				return "No delivery record with del_id " . $id;
			}
			$rowE = mysqli_fetch_assoc($qryE);
			extract($rowE);
			// Change ID to order id.
			$id = $del_ord;
			mysqli_free_result($qryE);

			// NOTE: del_to and del_cc contain the email address to use.  Do not overwrite.

		} elseif ($type == "Frm" || $type == "Rel") {
			// $id already contains the order ID.

		} elseif ($emailoid > '') {
			// order id was passed instead of hist_id
			$id = $emailoid;
			$hist_note = "Testing email.";
			$hist_time = date('Y-m-d', time());

		} else {
			// Get the order ID from the history record.
			$sqlE  = "SELECT * FROM orders_history WHERE hist_id = " . $id;
			$qryE  = mysqli_query($connE, $sqlE);
			if (!$qryE) {
				trigger_error("Failed when retrieving history record:\r\n  Err: " . mysqli_error($connE)
					. "\r\n  SQL: " . $sqlE . "\r\nCalled by " . $calledby);
				mysqli_close($connE);
				return "Could not retrieve order history record for hist_id " . $id;
			} elseif (mysqli_num_rows($qryE) == 0) {
				mysqli_free_result($qryE);
				mysqli_close($connE);
				trigger_error("No history record returned for hist_id" . $id . " Called by " . $calledby);
				return "No history record returned for hist_id " . $id;
			}
			$rowE = mysqli_fetch_assoc($qryE);
			extract($rowE);
			mysqli_free_result($qryE);
			// Change ID to order id.
			$hist_hold = $hist_id;
			$id = $hist_ord_id;
			if ($type == "Info") $type = "Ack";
		}

		// Get the order data.
		$sqlType = "Order";
		$sqlE  = "SELECT orders.*, cam.*, ca1.ca_name, ca1.ca_manager, ca1.ca_assistant, "
			   . "ca1.ca_assistant2, products.*, users.user_nickname, users.user_status, "
			   . "lender_forms.*, lender_uploads.*, lu_text as order_status_text "
			   . "FROM orders "
			   . "LEFT JOIN users ON orders.ord_rqstr_id = users.user_id "
			   . "LEFT JOIN cam ON cam.cam_id = orders.ord_cam "
			   . "LEFT JOIN ca1 ON ca1.ca_id = orders.ord_ca "
			   . "LEFT JOIN lender_forms ON orders.ord_lender_id = lender_forms.lender_id "
			   . "LEFT JOIN lender_uploads ON orders.ord_id = lender_uploads.uploads_ord "
			   . "LEFT JOIN products ON products.prod_id = orders.ord_prod_id "
			   . "LEFT JOIN lu_order_status ON ord_status = lu_value "
			   . "WHERE ord_id = " . $id;
		$qryE  = mysqli_query($connE, $sqlE);
		if (!$qryE) {
			$err = mysqli_error($connE);
			mysqli_close($connE);
			trigger_error("Failed to retrieve order info for ord_id " . $id . ":\r\n  Err: " . $err
				. "\r\nCalled by" . $calledby);
			return "Unable to retrieve order info for ord_id " . $id . ".";
		}
		if (mysqli_num_rows($qryE) == 0) {
			mysqli_free_result($qryE);
			mysqli_close($connE);
			trigger_error("No orders record with ID " . $id . ". Called by " . $calledby);
			return "No order record with ord_id " . $id;
		}
		$aryData = ReadPrep(mysqli_fetch_assoc($qryE));
		extract ($aryData);
		mysqli_free_result($qryE);

/*		
		// for HMC & PMC, replace $cam_primary_email & name with that of person performing task.
		if (isset($_SESSION['sn_user_rel']) && isset($_SESSION['sn_user_cam']) 
				&& $_SESSION['sn_user_rel'] == "Client" 
				&& ($_SESSION['sn_user_cam'] == 8 || $_SESSION['sn_user_cam'] == 495)) {
			$cam_primary_name = $_SESSION['sn_user_short_name'];
			$cam_primary_email = $_SESSION['sn_user_email'];
			$cam_primary_phone = $_SESSION['sn_user_phone_pri'];
		} // end of special HMC/PMC
*/		
		if (stripos($siteroot, "Test") !== false
		||  stripos($siteroot, "adinew") !== false) $cam_cc_mode = "Test";

		// See if either requestor or payor is blocked from using credit card.
		// return is blocked at closing, blocked credit card, who is blocked
		$r1 = explode("|", Chargebacks('IncludeEmails[Rqstr]', $ord_rqstr_email, $ord_rqstr_phone));
		$r2 = explode("|", Chargebacks('IncludeEmails[Payor]', $ord_payor_email, $ord_payor_phone));
		if ($r1[1] != "N" || $r2[1] != "N") {
			$blockedCC = 'Y';
		} else {
			$blockedCC = 'N';
		}
	} // end of data retrieval.

	// Update the email record.  This update is not mandatory, so failure doesn't matter.
	if ($sqlType == "Order") {
		$sqlE = "UPDATE emails "
		.	"SET email_order = " . $ord_id . ", email_cam = " . $ord_cam . ", email_ca = " . $ord_ca
		.	" WHERE email_id = " . $emailKey;
	} else {
		$sqlE = "UPDATE emails SET email_user = " . $user_id . " WHERE email_id = " . $emailKey;
	}
	$qryE = mysqli_query($connE, $sqlE);
	if (!$qryE) {
		trigger_error("Update of emails table for ord, cam, & ca failed:\r\n  Err: " . mysqli_error($connE)
			. "\r\n  SQL: " . $sqlE . "\r\nCalled by " . $calledby);
	}

	// Close the DB connection.  Will be re-opened when needed.
	mysqli_close($connE);

	// Validate that needed order data is present.
	if ($sqlType == "Order") {
		if (strlen($ca_name) == 0) 	$ca_name = "(Deleted Association)";
		if (strlen($cam_name) == 0) {
			return "No client data for order " . $id;
		}
		if (strlen($prod_type) == 0) {
			return "No product data for order " . $id;
		}
	}

	// Create the email addresses lists:  (arrays are defined above)

	if ($addrs > '') {					// added 2015-05-06
		// This forces the use of the passed email list.
		// The first one listed is used for to:, others go to cc:
		$a = explode(";", $addrs);
		$to = EmailArray(trim($a[0]), $to);
		if (count($a) > 1) {
			for ($x=1;$x<count($a);$x++) {
				$e = trim($a[$x]);
				$cc = EmailArray($e, $cc);
			}
		}
		if ($type == "Hold" || $type == "BadCC") {
			// add primary contact and user if not already there
			if (!in_array($cam_primary_email, $a)) {
				$cc = EmailArray($cam_primary_email, $cc, $cam_primary_name);
				$cc = EmailArray("support@resaledocpro.com", $cc, "Tech Support");
			}
		}

	} elseif ($type == "BadByr") {
		if ($reason == "CMI") {
			$to = EmailArray($cam_primary_email, $to, $cam_primary_name);
			$cc = EmailArray("support@resaledocpro.com", $cc, "Tech Support");
		} elseif ($reason == "CMG") {
			$to = EmailArray($ord_rqstr_email, $to, $ord_rqstr_name);
			$cc = EmailArray($cam_primary_email, $cc, $cam_primary_name);
			$cc = EmailArray("support@resaledocpro.com", $cc, "Tech Support");
		} else {
			return "Invalid CAM code for bounced buyer email.";
		}	
		
	} elseif ($type == "Usr" || $type == "Pwd" || $type == "Reg" || $type == "Ins") {
		// Do NOT copy CAM on user emails (except Ins).

		if (strlen($user_email) == 0) {
			return "No user email found.";
		}
		$username = trim($user_first . ' ' . $user_middle);
		$username = trim($username . ' ' . $user_last);
		if ($user_gen > '') $username .= ", " . $user_gen;

		$to[$user_email] = $username;
		if ($type == "Ins") {
			$cc = EmailArray($cam_primary_email, $cc, $cam_primary_name);
		} else {
			if (isset($_SESSION['sn_user_old_email']) && $_SESSION['sn_user_old_email'] > '') {
			// This will have a value if the email address was changed.
				$cc[$_SESSION['sn_user_old_email']] = "(Previous email address.)";
			}
		}

	} elseif ($type == "Frm") {
		$to = array("bruce@resaledocpro.com" => "Bruce Springthorpe");
		$cc = array();

	} elseif ($type == "Wel") {
		if (strlen($ord_buyer_email) > 0) {
			$to = EmailArray($ord_buyer_email, $to, $ord_buyer_name);
			$connE = ConnectDB();
			$mgrs = array($ca_manager, $ca_assistant, $ca_assistant2);
			foreach ($mgrs as $id) {
				if ($id > 0) {
					$sqlE = "SELECT user_email, user_first, user_middle, user_last, user_gen "
						.	"FROM users WHERE user_id = " . $id;
					$qryE = mysqli_query($connE, $sqlE);
					if (!$qryE) {
						// ignore
					} elseif (mysqli_num_rows($qryE) == 0) {
						mysqli_free_result($qryE);
					} else {
						$rowE = mysqli_fetch_row($qryE);
						mysqli_free_result($qryE);
						// format the name
						$nm = trim($rowE[1] . ' ' . $rowE[2]);
						$nm = trim($nm . ' ' . $rowE[3]);
						if ($rowE[4] > '') $nm .= ", " . $rowE[4];
						$cc = EmailArray($rowE[0], $cc, $nm);
					}
				} // end of id > 0
			} // end of foreach
			mysqli_close($connE);		

		} else {
			return "No buyer email for Welcome package.";
		}

	} else {

		if (strlen($ord_rqstr_email) == 0) {
			return "Missing requestor email.";
		}

		// For all types except Del, CC: is handled the same way.
		if ($type != "Del" && strlen($ord_addl_emails) > 0) {
			$cc = EmailArray($ord_addl_emails, $cc);
		}

		if ($type == "Ack" || $type == "Cnl") {
			$to = EmailArray($ord_rqstr_email, $to, $ord_rqstr_name);
			$cc = EmailArray($ord_ship_email, $cc, $ord_ship_name);
			$cc = EmailArray($ord_payor_email, $cc, $ord_payor_name);

			if ($type == "Ack") {
				if ($cam_order_email_cc == "A" || ($cam_order_email_cc == "R" && $ord_rush == "Y")) {
					$cc = EmailArray($cam_primary_email, $cc, $cam_primary_name);
//					$cc = EmailArray("support@resaledocpro.com", $cc, "Tech Support");
				}
			} else {
				// cam always emailed on cancellation.
				$cc = EmailArray($cam_primary_email, $cc, $cam_primary_name);
			}

		} elseif ($type == "Del" || $type == "Byr") {
			if (strlen($del_to) == 0) {
				return "No deliver to email address.";
			} else {
				$to = EmailArray($del_to, $to);
				$cc = EmailArray($del_cc, $cc);
			}

		} elseif ($type == "Rdy") {
			if (strlen($ord_ship_email) > 0) {
				$to = EmailArray($ord_ship_email, $to, $ord_ship_name);
				$cc = EmailArray($ord_rqstr_email, $cc, $ord_rqstr_name);
			} else {
				$to = EmailArray($ord_rqstr_email, $to, $ord_rqstr_name);
			}
/*
	Don't notify Buyer when hardcopy is ready. They should receive email when order is picked up.
			if ($ord_cam == 492 && $ord_report_type == "Disclosure" && strlen($ord_buyer_email > 0)) {
				if ($ord_buyer_email != $ord_rqstr_email && $ord_buyer_email != $ord_payor_email
				 && !in_array($ord_buyer_email, $cc)) {
				 	$cc = EmailArray($ord_buyer_email, $cc, $ord_buyer_name);
				}
			}
*/
		} elseif ($type == "Pmt" || $type == "Ref" || $type == "Cgs" || $type == "Void") {
			if (strlen($ord_payor_email) > 0) {
				$to = EmailArray($ord_payor_email, $to, $ord_payor_name);
				$cc = EmailArray($ord_rqstr_email, $cc, $ord_rqstr_name);
			} else {
				$to = EmailArray($ord_rqstr_email, $to, $ord_rqstr_name);
			}
			if ($type == "Pmt") {
				if ($cam_order_email_cc == "A" || ($ord_rush == "Y" && $cam_order_email_cc == "R")) {
					$cc = EmailArray($cam_primary_email, $cc, $cam_primary_name);
				}
			}

		} elseif ($type == "Hold" || $type == "Rel" || $type == "BadCC") {
			if (strlen($ord_rqstr_email) > 0) {
				$to = EmailArray($ord_rqstr_email, $to, $ord_rqstr_name);
				$cc = EmailArray($ord_ship_email, $cc, $ord_ship_name);
				$cc = EmailArray($ord_payor_email, $cc, $ord_payor_name);
			} elseif (strlen($ord_ship_email) > 0) {
				$to = EmailArray($ord_ship_email, $to, $ord_ship_name);
				$cc = EmailArray($ord_payor_email, $cc, $ord_payor_name);
			} elseif (strlen($ord_payor_email) > 0) {
				$to = EmailArray($ord_payor_email, $to, $ord_payor_name);
			}
			// Per Vivian, put client in BCC instead of CC to prevent them replying to
			//	client instead of ADI.
			$bcc = EmailArray($cam_primary_email, $bcc, $cam_primary_name);
			$cc = EmailArray("support@resaledocpro.com", $cc, "Tech Support");

		} else {
			return "Invalid email type of '" . $type . "' when loading email addresses.";
		}

		if (count($to) == 0) {
			return "No 'To:' email address found.";
		}
	}

	// Remove any "to" email address from the "cc" addresses:
	foreach($to as $em => $nm) {
		if (array_key_exists($em, $cc)) unset($cc[$em]);
	}

	if (count($to) == 0) {
		if (count($cc) > 0) {
			$to = $cc;
			$cc = array();
		} else {
			return "No email addresses after removing duplicates.";
		}
	}

	$tolist = '';
	$cclist = '';
	foreach ($to as $idx => $nm) {
		$tolist .= ";" . $idx;
	}
	$tolist = trim($tolist, ";");

	foreach ($cc as $idx => $nm) {
		$cclist .= ";" . $idx;
	}
	$cclist = trim($cclist, ";");

	$connE = ConnectDB();
	$sqlE = 'UPDATE emails SET email_to = "' . $tolist . '", email_cc = "' . $cclist . '" '
		.	"WHERE email_id = " . $emailKey;
	$qryE = mysqli_query($connE, $sqlE);
	if (!$qryE) {
		trigger_error("Update of emails table for to: & cc: addresses failed:\r\n  Err: " . mysqli_error($connE)
			. "\r\n  SQL: " . $sqlE . "\r\nCalled by " . $calledby);
	}

	$_SESSION['sn_email_to'] = $tolist;
	if ($cclist > '') $_SESSION['sn_email_to'] .= ";" . $cclist;

// Build components for body.

	// If this is a delivery, create HTML table containing document information.
	if ($type == "Del" || $type == "Byr") {
		if ($prod_download_base == "L") $sqlE = "SELECT MAX(del_time)";
		else $sqlE = "SELECT MIN(del_time)";
		$sqlE .= " FROM deliveries WHERE del_ord = " . $ord_id;

		$qryE = mysqli_query($connE, $sqlE);
		if (!$qryE) {
			trigger_error("IncludeEmails: Failed getting first/last delivery dates. Error: "
				. mysqli_error($connE) . "  SQL: " . $sqlE);
			mysqli_close($connE);
			return "Could not retrieve first/last delivery date of order.";
		}
		$row = mysqli_fetch_row($qryE);
		$workingTime = $row[0];
		mysqli_free_result($qryE);

		if (GoodDate($workingTime)) {
			$deliveryTime = date('M j, Y', strtotime($workingTime . " + " . $prod_download_days . " days"));
			if (strtotime($deliveryTime) > strtotime('June 30, 2023')) $deliveryTime = "June 30, 2023";
			$deliveryTime = "no later than " . $deliveryTime;
			$updateTime = date('M j, Y', strtotime($workingTime . " + " . $prod_update_days . " days"));
			$updateTime = "before " . $updateTime;
		} else {
			mysqli_close($connE);
			return "Invalid date returned for first/last delivery of order.";;
		}

		// Create the HTML table.
		$docstbl = '<table style="border-style:none; border-spacing:0px; margin-top:5px">';

/*
	12-18-2012: Code changed to use zip file instead of doc array.
	04-26-2015: Changed again to test $del_attch and modify accordingly.
	04-23-2020: Changed to make $temppathF & $temppathS unique for each email - RAY
*/
		// Build the paths and file names.
		$zipspathF = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/zips";
		$temppathF = $siteroot . "/temp/" . str_pad('' . $_SESSION['sn_user_id'], 6, "0", STR_PAD_LEFT) . "_$emailKey";
		$formpathF = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/forms";
		$rptspathS = "../clients/" . $cam_code . "/" . $ord_ca . "/reports";
		$formpathS = "../clients/" . $cam_code . "/" . $ord_ca . "/forms";
		$zipspathS = "../clients/" . $cam_code . "/" . $ord_ca . "/zips";
		$temppathS = "../temp/" . str_pad('' . $_SESSION['sn_user_id'], 6, "0", STR_PAD_LEFT) . "_$emailKey";

		$docssize = 0;
		$docstotal = 0;
		$docspages = 0;
		$infothere = false;

		$forms_base = str_pad($ord_id, 8, "0", STR_PAD_LEFT);
		$report_file = $ord_number . "_" . str_pad($ord_report_version, 2, "0", STR_PAD_LEFT);
		$zip_file = $report_file . ".zip";
		$report_file = $report_file . ".pdf";

		// Create the array for the doc list.
		$aryFiles = array();

		// Verify the zip file exists and extract it to temp.
		$path = $zipspathF . "/" . $zip_file;

		$flag = ZipExtract($path, $temppathF, true);
		if (!$flag) {
			if (!$err > '') $err = "ZipExtract failed, but no error message was provided.";
			mysqli_close($connE);
			return $err;
		}

		// Load the array.
		$files = glob($temppathF . '/*'); 	// get all file names
		foreach($files as $file) { 			// iterate files
		  	if (is_file($file)) {
				$aryFiles[] = array(basename($file), filesize($file));
			}
		}
		clearstatcache(true);

		if (count($aryFiles) == 0) {
			mysqli_close($connE);
			return "No files found after extracting " . $path . " to " . $temppathF;
		}
/*
	del_attch is a field in the deliveries record.
	"N" No attachment. Send email with download link.
	"Z" Send email with .zip file as attachment.
	"A" Send email with individual files as separate attachments.
	"Y" Send email with ONLY report attached.
*/
		if ($del_attch == "Y" && count($aryFiles) == 1) {
			// don't add the list.
		} else {
			// add the heading row.
			$docstbl .= '<tr><th style="text-align:left; padding-left:5px; padding-right:20px; '
				. 'padding-bottom:10px">'
				.	'<u>File Name</u></th>'
				.	'<th style="text-align:right; padding-right:10px; padding-bottom:5px"><u>Size</u></th>'
				.	'<th style="width:150px">&nbsp;</th>';
			// add the file list
			$docssize = 0;
			foreach($aryFiles as $i=>$ary) {
				$docstbl .= '<tr>'
					. '<td style="height:12px; padding-left:5px; padding-right:20px">' . $ary[0] . '</td>'
					. '<td style="height:12px; text-align:right; padding-right:5px">'
					. number_format($ary[1]/1024, 1) . ' kb</td>'
					. '<td>&nbsp;</td></tr>';

				$docssize = $docssize + ($ary[1] / 1024);
				$docstotal++;

				// add the attachments based on the unzipped file.
				if ($del_attch == "A") {
					$path = $temppathS . "/" . $ary[0];
					if (!is_file($path)) {
						mysqli_close($connE);
						return "Attachment " . $path . " could not be found.";
					}
					$attachments[$path] = $ary[0];
				}
			} // end of foreach

			// add totals line
			$docstbl .= '<tr>'
					  . '<th style="padding-top:5px; padding-left:5px; padding-right:20px">'
					  . $docstotal . ' Item(s) Total</th>';

			$docstbl .= '<th style="text-align:right; padding-top:5px; padding-right:5px">';
			if ($docssize >= 1024) {
				$docstbl .= number_format(round($docssize / 1024, 1), 1) . '&nbsp;Meg';
			} else {
				$docstbl .= number_format($docssize, 1) . '&nbsp;kb';
			}

		} // end of add the list

		$docstbl .= '</table>';
/*
	"N" No attachment. Send email with download link.
	"Z" Send email with .zip file as attachment.
	"A" Send email with individual files as separate attachments.
	"Y" Send email with ONLY report attached.

		$formpathF = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/forms";
		$forms_base = str_pad($ord_id, 8, "0", STR_PAD_LEFT);
*/
		// NOTE: Attachment paths MUST use the "../" file name!
		if ($del_attch == "Z") {
			$path = $zipspathS . "/" . $zip_file;
			$attachments[$path] = $zip_file;
		}

	}  // End of Del/Byr data.

	// If order-related, build order and charge details.
	if ($type == "Usr" || $type == "Pwd" || $type == "Reg" || $type == "Ins") {
		// do nothing.

	} elseif ($type == "Wel") {
		// ordinfo is not used.
		$ordinfo = '';

		$docspathS = "../clients/" . $cam_code . "/" . $ord_ca . "/cadocs/";
		$sqlE = "SELECT doc_name, doc_file FROM documents "
			.	"WHERE doc_ca = " . $ord_ca
			.	" AND doc_type = 'Welcomes'"
			.	" AND (doc_expires IS NULL OR doc_expires > NOW())";
		$qryE = mysqli_query($connE, $sqlE);
		if (!$qryE) {
			$txt = mysqli_error($connE);
			mysqli_close($connE);
			trigger_error("IncludeEmails: Failed when retrieving Welcome documents for order "
				. $ordID . ": " . $txt . "  Order ID was " . $ord_id);
			$sqlE = "UPDATE orders_history SET hist_note = '(Documents query failed.)' "
				.	"WHERE hist_id = " . $hist_hold;
			$qry = mysqli_query($connE, $sqlE);
			mysqli_close($connE);
			return "Could not retrieve Welcome document from docs table.";
		}
		$numdocs = mysqli_num_rows($qryE);
		if ($numdocs == 0) {
			mysqli_free_result($qryE);
			$sqlE = "UPDATE orders_history SET hist_note = '(No Welcome document.)' "
				.	"WHERE hist_id = " . $hist_hold;
			$qry = mysqli_query($connE, $sqlE);
			mysqli_close($connE);
			return "No Welcome documents found for CA " . $ord_ca . ".";
		}
		$attachments = array();
		$txt = '';
		while ($rowE = mysqli_fetch_assoc($qryE)) {
			extract($rowE);
			$testpath = $siteroot . "/clients/CMI/" . $ord_ca . "/cadocs/" . $doc_file;
			if (file_exists($testpath)) {
				clearstatcache(true);
				$welpath = $docspathS . $doc_file;
				$attachments[$welpath] = $doc_name . ".pdf";
			} else {
				clearstatcache(true);
				$sqlE = "UPDATE orders_history SET hist_note = '(File not found.)' "
					.	"WHERE hist_id = " . $hist_hold;
				$qry = mysqli_query($connE, $sqlE);
				mysqli_close($connE);
				return "File " . $doc_file . " was not found on the server.";
			}
		}

	} else {
		// Order info.
		// This will create HTML for a table containing the order information.
		$ordinfo = '<table>'
				 . '<tr><td style="font-size:87%; padding-top:2px"><b>Order Number:&nbsp;</b></td>'
				 . '<td>' . $ord_number . '</td></tr>'
				 . '<tr><td style="font-size:87%"><b>Order Date:</b></td><td>'
				 . date('D, M j, Y g:i a T', strtotime($ord_entered_time)) . '</td></tr>'
				 . '<tr><td style="font-size:87%"><b>Report Type:</b></font></td><td>';
		if ($ord_update_for > '') $ordinfo .= "Updated ";
		$ordinfo .= $prod_display_name;

		// what about addendum?
		if ($ord_lender_id > -1) {
			$ordinfo .= ' w/ ';
		 	if ($ord_lender_id == 0) {
		 		$ordinfo .= $uploads_bank . " Manual Form";
		 	} else {
		 		$ordinfo .= $lender_name . " Custom Lender Form";
		 	}
		}
		$ordinfo .= "</td></tr> ";

		$ordinfo .= '<tr><td colspan="2" style="height:8px"></td></tr>';

		$space = "Y";
		if ($ord_escrow_num > '') {
			if ($ord_report_type == "Lender") $txt = "Loan Number:";
			elseif ($ord_report_type == "Escrow") $txt = "Escrow Number:";
			else $txt = "Closing Number:";
			$ordinfo .= '<tr><td style="font-size:87%; padding-top:8px"><b>'
				. $txt . '</td>';
			$ordinfo .= '<td style="padding-top:8px">' . $ord_escrow_num . '</td></tr>';
			$space = "N";
		}
		if (GoodDate($ord_closing_date)) {
			if ($space == "Y") {
				$ordinfo .= '<tr><td style="font-size:87%; padding-top:8px">';
			} else {
				$ordinfo .= '<tr><td style="font-size:87%">';
			}
			$ordinfo .= '<b>Closing Date:</b></td><td>'
			. date("M d, Y", strtotime($ord_closing_date)) . '</td></tr>';
		}

		$ordinfo .= '<tr><td style="font-size:87%; padding-top:8px"><b>'
				. 'Association:</b></td>'
				. '<td style="padding-top:8px">' . $ca_name . '</td></tr>';

		$addr = BuildHomeAddress("SendEmail(ordinfo)", $ord_home_house, $ord_home_street, $ord_home_unit, 
			$ord_home_city, $ord_home_state, $ord_home_zip);
			
		if (strlen($addr) > 0 && strpos($addr, "|") !== false) {
			$a = explode("|", $addr);
			$homeaddr = $a[0];
			if (isset($a[1]) && strlen($a[1]) > 0) $homeaddr .= '<br>' . $a[1];
			$ordinfo .=  '<tr><td style="font-size:87%; padding-top:8px; vertical-align:top">'
				.	'<b>Home/Unit Address:&nbsp;</b></td>'
				.	'<td style="padding-top:8px">' . $homeaddr . '</td></tr>';

		} else {
			trigger_error("BuildHomeAddress() returned " . $addr);
		}

		$ordinfo .= '<tr><td style="font-size:87%; padding-top:8px"><b>'
				. 'Purchased From:&nbsp;</b></td>'
				. '<td style="padding-top:8px">' . $cam_name . '</td></tr>';

		$ordinfo .= '<tr><td style="font-size:87%; padding-top:8px"><b>'
				. 'Ordered By:&nbsp;</b></td>'
				. '<td style="padding-top:8px">' . $ord_rqstr_name . '</td></tr>';

		if ($ord_rqstr_company > '')
			$ordinfo .= '<tr><td style="font-size:87%; padding-top:0px"><b>'
				. 'Company:&nbsp;</b></td>'
				.'<td style=padding-top:0px>' . $ord_rqstr_company . '</td></tr>';

		if ($type == "Ack" || $type == "Del") {
			if ($ord_print == "Y") {
				if (!GoodDate($ord_delivered_time)) {
					if ($ord_ship_method == "Office Pickup") $txt1 = "Hold For:";
					else $txt1 = "Ship To:";
				} else {
					if ($ord_ship_method == "Office Pickup") $txt1 = "Picked Up By:";
					else $txt1 = "Shipped To:";
				}
				if ($ord_ship_name > '') $txt2 = $ord_ship_name;
				else $txt2 = $ord_rqstr_name;
			} else {
				if (!GoodDate($ord_delivered_time)) {
					$txt1 = "Email Order To:";
				} else {
					$txt1 = "Emailed To:";
				}
				if ($ord_ship_email > '') $txt2 = $ord_ship_email;
				else $txt2 = $ord_rqstr_email;
			}

			if ($ord_print == "Y" && $ord_ship_method != "Office Pickup") {
				if ($ord_ship_company > '')	$txt2 .= '<br>' . $ord_ship_company;
				if ($ord_ship_extra > '')	$txt2 .= '<br>' . $ord_ship_extra;
				if ($ord_ship_addr > '')	$txt2 .= '<br>' . $ord_ship_addr;
				$csz = $ord_ship_city;
				if ($ord_ship_state > '' && $ord_ship_state != "--") $csz .= ", " . $ord_ship_state;
				$csz = trim($csz . "  " . $ord_ship_zip);
				if ($csz > '')				$txt2 .= '<br>' . $csz;
				if ($ord_ship_country > '')	$txt2 .= '<br>' . $ord_ship_country;
			}
			$ordinfo .= '<tr><td style="font-size:87%; padding-top:8px; vertical-align:top">'
					. '<b>' . $txt1 . '&nbsp;</b></td>'
					. '<td style="padding-top:8px">' . $txt2 . '</td></tr>';
		}
		$ordinfo .= '</table>';
		// End of build order info table.

		// Now build charges/payments info.
		// Again, an HTML table.
		if ($ord_fee_total == 0 || $type == "Byr" || $type == "Rel" || $type == "BadByr") {
			$ordcgs = "";
		} else {
			$ordcgs .= '<table style="width:500px; border-style:none; border-collapse:collapse">'
				 . '<tr><td style="width:400px; padding-top:2px">Report Charge</td>'
				 . '<td style="width:100px; text-align:right; padding-top:2px">$'
				 . number_format($ord_fee_report, 2) . '</td></tr>';

			if ($ord_lender_id > -1) {
				if ($ord_lender_id == 0) {
					$txt = "Manually-Completed Bank Form";
				} else {
					$txt = "Custom Bank Form";
				}
				$ordcgs .= '<tr><td>' . $txt . '</td><td style="text-align:right">'
						. number_format($ord_fee_lender, 2) . '</td></tr>';
			}

			if ($ord_inspect_id > 0 || $ord_fee_inspection > 0) {
				$ordcgs .= '<tr><td>On-site Inspection</td><td style="text-align:right">'
						. number_format($ord_fee_inspection, 2) . '</td></tr>';
			}
			if ($ord_rush == "Y") {
				$ordcgs .= '<tr><td>Rush Processing</td><td style="text-align:right">'
						. number_format($ord_fee_rush, 2) . '</td></tr>';
			}
			if ($ord_fee_payment != 0) {
				if ($ord_payment_method == "At Closing") 		$pmt = "Payment At Closing Fee";
				elseif (OnlinePayment($ord_payment_method))		$pmt = "Convenience Fee";
				else $pmt = "Payment By " . $ord_payment_method . " Fee";
				$ordcgs .= '<tr><td>' . $pmt . '</td><td style="text-align:right">'
						. number_format($ord_fee_payment, 2) . '</td></tr>';
			}
			if ($ord_fee_printing != 0) {
				$ordcgs .= '<tr><td>Printing Charge</td><td style="text-align:right">'
						. number_format($ord_fee_printing, 2) . '</td></tr>';
			}

			$pmt = $ord_fee_handling + $ord_fee_shipping;
			if ($pmt != 0) {
				$ordcgs .= '<tr><td>';
				if (!GoodDate($ord_delivered_time)) $ordcgs .= "Estimated ";
				$ordcgs .= 'Shipping &amp; Handling</td><td style="text-align:right">'
						. number_format($pmt, 2) . '</td></tr>';
			}

			$tax = $ord_fee_tax_state + $ord_fee_tax_county + $ord_fee_tax_local + $ord_fee_tax_fed;
			if ($tax != 0) {
				$ordcgs .= '<tr><td>Sales Tax</td><td style="text-align:right">' . number_format($tax, 2)
					. '</td></tr>';
			}

			// Total Charges always prints.
			$ordcgs .= '<tr><td style="padding-bottom:10px;padding-top:10px;border-top-style:solid;border-top-width:1px">Total Charges</td>'
					 . '<td style="padding-bottom:10px;padding-top:10px;border-top-style:solid;border-top-width:1px;text-align:right">'
					 . number_format($ord_fee_total, 2) . '</td></tr>';

			if ($ord_fee_paid < 0) {
				// Handle multiple payment methods.
				// If both ck# and card# are there, multiple methods have been used.
				// If payment method is now credit card, we don't know if paper payment
				//	was check, money order, or cash. We'll default to check.
				$ptxt = '';
				if ($ord_payment_method == "Credit Card") {
					$ptxt = "Credit Card";
					if ($ord_cc_last4 > '') $ptxt .= " -" . $ord_cc_last4;
					if ($ord_ck_number > '') {
						$ptxt .= " & Ck/MO #" . $ord_ck_number;
					}
				} else {
					$ptxt = $ord_payment_method;
					if ($ord_ck_number > '') $ptxt .= " #" . $ord_ck_number;
					if ($ord_cc_last4 > '') {
						$ptxt .= " & Credit Card -" . $ord_cc_last4;
					}
				}
				$txt = "Payments Received - " . $ptxt;
				$ordcgs .= '<tr><td>' . $txt . '</td><td style="text-align:right">'
						. number_format($ord_fee_paid, 2) . '</td></tr>';
			}

			if ($ord_fee_credits != 0) {
				$ordcgs .= '<tr><td>Credits Applied</td><td style="text-align:right">'
						. number_format($ord_fee_credits, 2) . '</td></tr>';
			}

			if ($ord_fee_refunded != 0) {
				$ordcgs .= '<tr><td>Refunds Made</td><td style="text-align:right">'
						. number_format($ord_fee_refunded, 2) . '</td></tr>';
				if ($ord_cc_refund > '') {
					$ordcgs .= '<tr><td colspan="2">&nbsp;&nbsp;Conf. # ' . $ord_cc_refund . '</td></tr>';
				}
			}

			// Total line always prints.
			$ordcgs .= '<tr><td style="padding-top:10px;border-top-style:solid;border-top-width:1px;font-weight:bold">';
			if ($ord_fee_balance_due > 0) {
				if ($ord_payment_received == "H") {
					if ($type == "Cgs") {
						$ordcgs .= "To be charged to credit card -" . $ord_cc_last4 . " at delivery";
					} else {
						$ordcgs .= 'Held on Credit Card -' . $ord_cc_last4;
					}
				} else {
					$ordcgs .= 'Balance Due';
				}

				if ($ord_payment_received == "H") {
					// done above
				} elseif ($ord_payment_method == "At Closing") {
					$ordcgs .= '&nbsp;(To be paid at closing.)';
				} else {
					$ordcgs .= '&nbsp;(Due now.)';
				}
			} elseif ($ord_fee_balance_due < 0) {
				$ordcgs .= '&nbsp;Refund Due';
			} elseif ($ord_fee_balance_due == 0 && $ord_status == "Delivered") {
				$ordcgs .= '&nbsp;Paid In Full';
			} else {
				$ordcgs .= 'Balance';
			}
			$ordcgs .= '</td>'
				. '<td style="padding-top:10px;border-top-style:solid;border-top-width:1px;font-weight:bold;text-align:right">$'
				. number_format($ord_fee_balance_due, 2) . '</td></tr>'
				. '</table>';
		}	// end of nocharge or amount due/refund.

		// Build current status line.
		if ($type == "Ack") {
			switch ($ord_status) {
				case "On Hold":
					$statustext = 'This order is on "hold". Please contact management to provide needed information.';
					break;

				case "Delivered":
					if ($ord_print == "Y") {
						if ($ord_ship_method == "Office Pickup") {
							$statustext = "This order was picked up at our office on ";
						} else {
							if ($ord_ship_method == "Priority Mail" || $ord_ship_method == "Express Mail") {
								$statustext = "This order was shipped via " . $ord_ship_method . " on ";
							} else {
								$statustext = trim("This order was shipped via " . $ord_ship_carrier)
									. " " . $ord_ship_method . " on ";
							}
						}
						$statustext .= date('D, M j, Y', strtotime($ord_delivered_time)) . ".";
						if ($ord_ship_tracking > '') {
							$statustext .= "  The tracking number was " . $ord_ship_tracking . ".";
						}
					} else {
						$statustext = "A delivery email was sent for this order on "
							. date('D, M j, Y g:i a T', strtotime($ord_delivered_time)) . ".";
					}
					break;

				default:
					$statustext = $order_status_text;
					break;
			} // end of status switch
		}  // end of type = 'Ack';
	} // end of not user email type.  (Builds order info, charges/payments and status info.)

	mysqli_close($connE);

	// Set "Dear " name.
	if ($type == "Frm") {
		$dearname = "Vivian";

	} elseif ($type == "BadByr") {
		if ($reason == "CMI") {
			$x = strpos($cam_primary_name, ' ');
			$dearname = substr($cam_primary_name, 0, $x);
		} elseif ($reason == "CMG") {
			if (strlen($user_nickname) > 0) {
				$dearname = $user_nickname;
			} else {
				$dearname = $ord_rqstr_name;
			}
		} else {
			$dearname = "User";
		}
		
	} elseif ($type == "Byr") {
		if ($ord_buyer_name > '' && strpos($ord_buyer_name, " ") !== false) {
			$dearname = $ord_buyer_name;
		} else {
			$dearname = "Prospective Home Buyer";
		}

	} elseif ($type == "Wel") {
		if ($ord_buyer_name > '' && strpos($ord_buyer_name, " ") !== false) {
			$dearname = $ord_buyer_name;
		} else {
			$dearname = "New Homeowner";
		}

	} elseif ($type == "Cgs" || $type == "Pmt" || $type == "Ref" || $type == "Void") {
		if ($ord_payor_name > '') $dearname = $ord_payor_name;
		elseif ($user_nickname > '') $dearname = $user_nickname;
		elseif ($ord_payment_method == "Credit Card") $dearname = "Cardholder";
		else $dearname = "Customer";

	} elseif ($user_nickname > '') {
		$dearname = $user_nickname;

	} elseif ($type == "Usr" || $type == "Pwd" || $type == "Reg" || $type == "Ins") {

		if ($user_sal > '') {
			$dearname = $user_sal . " " . $user_last;
		} else {
			$f = str_replace(".", "", $user_first);
			$m = str_replace(".", "", $user_middle);
			if (strlen($f) == 1 && strlen($m > 1)) $dearname = $user_middle;
			else $dearname = $user_first;
		}
		if ($dearname == '') {
			if ($type == "Ins")	$dearname = "Insurance Agent";
			else $dearname = "ResaleDocPro User";
		}

	} else {
		$dearname = "Customer";
	}

	$dearname = "Dear " . $dearname . ":";

	// create the "view" line.
	$code = LinkEncrypt($emailKey, 'emls');
	$viewstr= '<p style="font-size:80%">To view this email using your web browser click '
			. '<a href="' . $thissite . '/software/adiLinkHandler.php?id=' . $code
			. '" target="_blank">here</a>.</p>';

	// Create opening of body.
	if ($type == "Reg") {
		$body = '';

	} elseif ($type == "Frm") {
		$body = '<html lang="en"><body>
<div class="container">';

	} elseif ($type == "Wel") {
		$body = '<html lang="en"><body>
<div class="container">';
		$body .= $viewstr;
		$body .= '<p style="background-color:#F0FFFF; font-size:87%"><br>'
			.	'This email was sent to you by ResaleDocPro on behalf of <b>' . $cam_name
			.	'</b>, the association management firm for <b>' . $ca_name
			.	'</b>, where you are now a member.';
		$body .= '<br>&nbsp;</p>';

	} else {
		$body = '<html lang="en"><body>
<div class="container">';
		$body .= $viewstr;

		if ($type != "Ins" && $type != "Pwd" && $type != "Usr") {
			if ($type == "Byr") {
				$agent = stripos($ord_buyer_addr, "agent") !== false;
				$body .= '<p style="background-color:#F0FFFF; font-size:90%"><br>'
					  . 'This email was sent to you by ResaleDocPro on behalf of <b>' . $cam_name
					  . '</b> because <b>' . $ord_rqstr_name;
				if (strlen($ord_rqstr_company) > 0) {
					$body .= " of " . $ord_rqstr_company;
				}
				$body .= "</b> provided your email address as being the ";
				if ($agent) $body .= "Buyers' Agent";
				else $body .= "Buyer";
				$body .= ' for the home shown above. You will not receive further '
					  . 'emails from us unless the information in this package is updated '
					  . 'prior to the closing.<br>&nbsp;</p>';

			} elseif ($type == "BadByr") {
				// nothing added to top of body
				
			} elseif (count($cc) > 0) {
				$body .= '<p style="background-color:#F0FFFF"><br>'
					  . 'This email was sent to you by ResaleDocPro on behalf of <b>' . $cam_name
					  . '</b> because <b>' . $ord_rqstr_name;

				if ($ord_rqstr_company > '') $body .= "</b> of <b>" . $ord_rqstr_company;

				$body .= '</b> provided your email address when placing '
					  . 'an order with our company.&nbsp;&nbsp;';

				if ($type == "Cnl") {
					$body .= 'As this order has been cancelled, you will not receive further emails '
						   . 'from us unless you are a party to another order.';
				} elseif ($voided == 'Y') {
					// don't add further text
				} elseif ($ord_status == "Delivered") {
					$body .= 'As this order has now been delivered, you should not receive further '
						   . 'emails from us unless you are a party to another order.';
				} else {
					$body .= 'Once this order has been completed, you will not receive further '
					  	   . 'emails from us unless you are a party to another order.';
				}
				$body .= '<br>&nbsp;</p>';

			} else {
				$body .= '<p style="background-color:#F0FFFF"><br>'
					  . 'This email was sent to you by ResaleDocPro on behalf of <b>' . $cam_name
					  . '</b> and is related to a resale document order you placed for a '
					  . 'home/unit managed by that company.<br>&nbsp;</p>';
			}
		} // end of not not Reg, not Frm, not Wel, & not BadByr + CMI
	} // end of opening of body tests

	// Add special text for Hold email.
	if ($type == "Hold") {
		$subj .= "Order Placed on Hold - " . $ord_number;
		$body .= '<p style="color:red; font-size:130%; text-align:center">'
			.	 '<b>This order has been placed on "Hold".</b></p>'
			.	 '<p style="text-align:center">'
			.	 '<b>The reason given was: ' . $reason;

// note that what is here is a continuation of the "reason" paragraph.
		if (stripos($reason, "email") !== false) {
			$a = array();
			// Requestor
			if (strpos($reason, "Requestor") !== false) {
				$a[] = "Requestor";
				$body .= '<br><br>We must be able to contact the person placing this order, so '
					.	'a valid email is required.';
			}

			// Payor
			$payor = false;
 			if (stripos($reason, "Cardholder") !== false) {
				$payor = true;
				$a[] = "Cardholder";
				$body .= '<br><br>Visa & MasterCard require that we directly notify the cardholder '
					. 'of all transactions to their account, so a valid email for that '
					. 'person is required.';

			} elseif (stripos($reason, "Billing") !== false) {
				$payor = true;
				$a[] = "Billing";
				$body .= '<br><br>We must be able to contact the person responsible for payment, so '
					.	'a valid email is required.';

			} elseif (stripos($reason, "Payor") !== false) {
				$payor = true;
				$a[] = "Payor";
				$body .= '<br><br>We must be able to contact the person responsible for payment, so '
					.	'a valid email is required.';
			}
			if ($payor) {
				if ($ord_payment_received == 'N') {
					$body .= '<br><br><i>Note that the person designated to make the payment is unaware '
						. 'that payment is needed.</i>';
				} elseif ($ord_payment_received == 'H') {
					$body .= '<br><br><i>They may not have received the card pre-approval email we '
						. 'sent them.</i>';
				}
			} // end of payor

			// Buyer
			if (strpos($reason, "Buyer") !== false && $ord_transfer == 'Y') {
				if (strpos($reason, "Agent") !== false) $b = "Buyer's Agent";
				else $b = "Buyer";
				$a[] = $b;
				if (($ord_cam == 8 && $ord_report_type == "Disclosure")
				 || ($ord_cam == 495 && $ord_report_type == "Disclosure")) {
					$body .= '<br><br>Management requires a valid email address for the '
						. $b . '.';

				} elseif ($ord_cam == 12 && $ord_report_type == "Escrow") {
					$body .= '<br><br>Management requires a valid email address for the '
						. $b
						. ' so that they can deliver important information to the new owner.';

				} elseif ($ord_cam == 492 && $ord_report_type == "Disclosure") {
					$body .= '<br><br>Nevada law places the responsibility of delivering the '
						. 'Resale Package to the Buyer upon the association, so management '
						. 'requires a valid email address for the Buyer or their Agent.';
				} else {
					$body .= '<br><br>A valid email address is required for the Buyer or their Agent.';
				}
			} // end of buyer

			// Ship To
			if (strpos($reason, "Ship") !== false) {
				if ($ord_ship_method == "Office Pickup") {
					$a[] = "Order Ready";
					$body .= '<br><br>We need a valid email address for the person picking '
						. 'up the order so we can advise them when it is ready.';
				} else {
					$a[] = "Ship To";
					$body .= '<br><br>We need a valid email address for the person receiving the shipment.';
				}
			}

			// Cc:
			// If only CC: emails are bad, SendEmail('BadCC') is used.
			$c = substr_count($reason, "Cc:");
			if ($c == 1) $a[] = "Cc";
			elseif ($c > 1) $a[] = "Cc's";

//			$body .= '</b></p><p style="color:red; font-size:120%; text-align:center">'
//				. '<b><i>You <u>MUST</u> reply to this email with a valid email address for '
//				.	'this person before your order can be processed!</i></b></p>';


			$multi = count($a) > 1;
			$elink = '<a href="mailto:support@resaledocpro.com?cc=' . $cam_primary_email;
			if (strlen($ord_rqstr_email) > 0) $elink .= ";" . $ord_rqstr_email;
			if (strlen($ord_payor_email) > 0 && $ord_payor_email != $ord_rqstr_email) {
				$elink .= ";" . $ord_payor_email;
			}
			if (strlen($ord_ship_email) > 0 && $ord_ship_email != $ord_rqstr_email
			 && $ord_ship_email != $ord_payor_email) {
				$elink .= ";" . $ord_ship_email;
			}
			if (strlen($ord_addl_emails) > 0) $elink .= ";" . $ord_addl_emails;

			if ($multi) $elink .= "&subject=Corrections%20To%20Emails";
			else $elink .= "&subject=Correction%20To%20Email";
			$elink .= " - Order " . $ord_number;

			$elink .= '&body=Dear%20ADI:%0D%0A%0D%0AFollowing%20';
			if ($multi) {
				$elink .= 'are%20the%20correct%20email%20addresses';
			} else {
				$elink .= 'is%20the%20correct%20email%20address';
			}
			$elink .= '%20for%20the%20above%20order:%0D%0A%0D%0A';

			foreach ($a as $b) {
				$elink .= '%20%20' . $b . ':%20%0D%0A%0D%0A';
			}

			$elink .= "Please%20update%20the%20order%20accordingly.%0D%0A%0D%0A";
			$elink .= "Thank%20you,%0D%0A%0D%0A";
			$elink .= '">here</a>';

			$body .= '</b></p><p style="color:red; font-size:120%; text-align:center; margin-bottom:5px">'
				. '<b><i>We cannot process your order until the corrected email address';
			if ($multi) $body .= 'es are';
			else $body .= ' is';
			$body .= ' received!</i></b></p>';
			$body .= '<p style="margin-top:0px; text-align:center"><b>To provide us with the '
				. 'correction(s), click ' . $elink . '.</b></p>';

			$tst = substr_count($reason, "Cc:");
			if ($tst > 0) {
				if ($tst == 1) {
					$body .= '<p style="text-align:center">'
						. 'The bad Cc: email was dropped from the order. If you wish to add '
						. 'it back to the order, provide a corrected address when you reply.<br>'
						. '(Correcting this address is not required to release the order.)</p>';
				} elseif ($tst > 1) {
					$body .= '<p style="text-align:center>'
						. 'The bad Cc: emails were dropped from the order. If you wish to add '
						. 'them back to the order, provide corrected addresses when you reply.<br>'
						. '(Correcting these addresses is not required to release the order.)</p>';
				}
			} // end of bad Cc: found

		} else {
			$body .= '</p><p style="color:red; text-align:center">'
				. '<b>The order cannot be processed and/or delivered until this is resolved.</b></p>';

		} // end of test for "email" found in reason

		$body .= '<p style="color:rgb(#a00000); text-align:center; padding-top:5px">'
			.    '<b>Note that, due to this delay, the promised delivery date may not be met.</b></p>';
		
		$code = LinkEncrypt($ord_id, "info");
		$body .= '<p style="text-align:center"><b>You can view the details of this order by clicking '
			.	'<a href="' . $thissite . '/software/adiLinkHandler.php?id=' . $code
			. 	'" target="_blank">here</a>.</b>';
				
		$body .= $ordinfo;
	} // end of Hold special text

	if ($type == "BadCC") {
		$multi = stripos($reason, " and ") !== false;
		$elink = '<a href="mailto:support@resaledocpro.com;' . $cam_primary_email . '?';
		$thiscc = '';
		if (strlen($ord_rqstr_email) > 0) {
			$thiscc .= $ord_rqstr_email . ";";
		}
		if (strlen($ord_payor_email) > 0 && $ord_payor_email != $ord_rqstr_email) {
			$thiscc .= $ord_payor_email . ";";
		}
		if (strlen($ord_ship_email) > 0 && $ord_ship_email != $ord_rqstr_email
				&& $ord_ship_email != $ord_payor_email) {
			$thiscc .= $ord_ship_email . ";";
		}
		if (strlen($ord_addl_emails) > 0) $thiscc .= $ord_addl_emails;

		if (strlen($thiscc) > 0) $elink .= "cc=" . trim($thiscc, ";") . "&";

		if ($multi) $elink .= "subject=Corrections%20to%20Cc:%20Emails";
		else $elink .= "subject=Correction%20to%20Cc:%20Email";
		$elink .= " - Order " . $ord_number;

		$elink .= "&body=Please%20add%20the%20following%20Cc:%20email(s)%20to%20the%20order%20above:"
			. "%0D%0A%0D%0A%20%20(Enter%20the%20corrected%20Cc:%20email%20address(es)%20here.)"
			. "%0D%0A%0D%0AThank%20you,%0D%0A%0D%0A";
		$elink .= '">here</a>';

		if ($multi) {
			$subj .= "Undeliverable Emails Dropped From Order - " . $ord_number;
			$body .= '<p style="color:red; font-size:120%; text-align:center">'
				.	 '<b>Cc: email addresses you provided were invalid and our emails were returned.</b></p>'
				.	 '<p style="text-align:center"><b>' . $reason . '</b></p>'
				.	 '<p style="color:red;font-size:120%;text-align:center"><b><i><u>'
				.	 'These email addresses have been dropped from the order</u>.</i></b></p>'
				.	 '<p style="text-align:center; margin-bottom:0px">'
					.	 'Should you wish to have us add back corrected Cc: email addresses, '
					.	 'click ' . $elink . '.</p>';
		} else {
			$subj .= "Undeliverable Email Dropped From Order - " . $ord_number;
			$body .= '<p style="color:red; font-size:120%; text-align:center">'
				.	 '<b>A Cc: email address you provided was invalid and our email was returned.</b></p>'
				.	 '<p style="text-align:center"><b>' . $reason . '</b></p>'
				.	 '<p style="color:red;font-size:120%;text-align:center"><b><i><u>'
					.	 'This email address has been dropped from the order</u>.</i></b></p>'
				.	 '<p style="text-align:center; margin-bottom:0px">'
					.	 'Should you wish to have us add back a corrected email address, '
					.	 'click ' . $elink . '.</p>';
		}
		$body .= '<p style="text-align:center; margin-top:5px">'
			.	'<b>Note that any corrections must arrive prior to the order being delivered.</b></p>';
		$body .= $ordinfo;

	} // end of BadCC

	if ($type == "Byr") {
		$homeaddr = trim($ord_home_house . " " . $ord_home_street . " " . $ord_home_unit);
		$subj = "Resale Package for " . $homeaddr . strtoupper(" - Download " . $deliveryTime);

		if ($agent) {
			if ($del_attch == "N") {
				$txt = 'This email gives you access to the Resale Package for your '
				.	 "client's home purchase.";
			} else {
				$txt = "This email contains the Resale Package for your client's home purchase.";
			}
		} else {
			if ($del_attch == "N") {
				$txt = 'This email gives you access to the Resale Package for your upcoming '
				.	 'home purchase.';
			} else {
				$txt = 'This email contains the Resale Package for your upcoming home purchase.';
			}
		}
		$body .= '<p style="font-size:125%; color:red; text-align:center"><b>' . $txt . '</b></p>';
		if ($del_attch == "N") {
			$body .= '<p style="margin-top:4px; font-size:120%; color:red; text-align:center">'
			. '<b><i><u>You must download these documents ' . $deliveryTime . '</u>.</i></b>'
			. '<br>They will not be available after that date.</p>';
		}

		$body .= $ordinfo . '<br>';
		$body .= $dearname . '<br><br>';

		$body .= 'The documents provided by this email include important information regarding the ';
		if ($ca_type = "C") $body .= "Condominium ";
		elseif ($ca_type == "P") $body .= "Homeowners' ";
		$body .= "Association for the above home/unit.";

		if ($agent) {
			$body .= "<br><br>As the Buyers' agent, <b><i><u>you</u></i></b> are responsible for delivering "
					.'these documents to the Buyer(s). Otherwise, the Buyer(s) will not receive the Resale '
					.'Package. Please be sure that they understand the rules '
					.'of the Association and their responsibilities as a member.<br><br>'
					.'You may forward this email to the Buyer(s)';
			if ($del_attch == "N") $body .= " to give them access to the documents";
			$body .= '.<br><br>';
		} else {
			$body .= ' You should review these documents prior to the closing and be sure that you '
					.'understand your rights and responsibilities as a member of the Association. '
					.'The document titled "Resale Package.pdf" provides a summary of the more important '
					.'information, with the details being provided by the other documents.<br><br>'
					.'Should you have questions regarding the information provided, you should '
					.'contact your real estate professional or attorney. Neither ResaleDocPro nor '
					. $cam_name . ' can provide guidance relating to your home purchase.<br><br>';
		}
		if ($del_attch == "N") {
			$body .= 'The following documents are available for downloading:';
		} else {
			$body .= 'The following documents are attached to this email:';
		}
		$body .= '<table style="border-style:none; margin-left:30px">'
				. '<tr><td>&nbsp;</td><td>' . $docstbl . '</td></tr>'
				. '</table><br>';

	// Add the download link.
		if ($del_attch == "N") {
			$txt = 'Click the link below to retrieve the Resale Package:';
		} else if ($del_attch == "Z" || $del_attch == "Y") {
			$txt = "If the attachment was removed by your mail server, you can "
				. "download it by clicking this link:";
		} elseif ($del_attch == "A") {
			$txt = "If the attachments were removed by your mail server, you can "
					. "download the Resale Package by clicking this link:";
		}
		$body .= '<p style="margin-top:0px; margin-bottom:0px">' . $txt . "</p>";

		$body .= '<p style="font-size:118%; margin-top:8px; margin-left:105px; '
			. 	'margin-bottom:8px"><b>'
			.	'<a href="' . $thissite . '/software/adiLinkHandler.php?id='
			.	LinkEncrypt($del_id, "dlvy") . '" target="_blank">'
			.	'Download Order</a></b></p>';

		if ($prod_download_days > 0) {
			$body .= '<p style="margin-top:0px; margin-bottom:0px; font-size:120%; color:red; text-align:center">'
			. '<b><i><u>You must download your order ' . $deliveryTime . '</u>.</i></b>'
			. '<br>It will not be available after that date.</p>';
		}
	}

	// Special for specific credit card emails.
	// Test on sqlType eliminates user emails.
	if ($sqlType == "Order" && $ord_payment_method == "Credit Card" && $ord_payment_received != "N") {
		// This eliminates emails that don't need message.
		if ($type != 'Byr' && $type != 'Frm' && $type != 'Hold' && $type != "BadCC"
		 && $type != 'Rel' && $type != 'Rdy' && $type != 'Wel' && $type != 'BadByr') {
			$body .= '<p style="text-align:center; font-weight:bold; line-height:1.5; font-size:110%">'
				. 'Credit card transactions for this order will appear on the statement as<br>'
				. '<span style="color:rgb(#a00000); font-size:130%">'
				. 'HOME RESALE INFORMATION</span></p>';
		} // end of type test
	} // end of credit card info there

	if ($type == "BadByr") {
		// Add the text to the body.
		$body .= '<p style="margin-top:0px; margin-bottom:2px">This email is regarding:</p>'
			. '<p style="margin-left:10px; font-weight:bold">';
		if ($reason == "CMG") $body .= "Order Number ";
		$body .= $ord_number . '<br>'
			. $ord_home_house . ' ' . $ord_home_street . ' ' . $ord_home_unit . '<br>'
			. $ord_home_city . ' ' . $ord_home_state . ' ' . $ord_home_zip . '</b></p>';
		$body .= $dearname . '<br>';
		if ($reason == "CMI") {
			$body .= '<p style="margin-bottom:0px">'
					. 'When we attempted to send the buyer(s), ' . $ord_buyer_name 
					. ', the Welcome email for the above order, that email was returned to us '
					. 'as undeliverable. The email address used was ' . $ord_buyer_email . '.<br><br>'
					. 'Please acquire a corrected email address and re-send the Welcome email.</p>';
		} elseif ($reason == "CMG") {
			$body .= '<p>'
					. 'When we attempted to send the buyer(s), ' . $ord_buyer_name 
					. ', their copy of the Resale Package for the above order, that email '
					. 'was returned to us as undeliverable.<br><br>'
					. 'As the email address you provided, ' . $ord_buyer_email . ', was invalid, '
					. 'you are now responsible for delivering the Resale Package to the buyer or '
					. 'their real estate agent within the timeframe specified by Nevada law.<br><br>'
					. '<span style="color:red"><b>Failure to do so can result in financial penalties.</b>'
					. '</span><br><br>'
					. 'Please get a corrected email address for the buyer and forward the "Delivery" '
					. 'email you received to that address.</p>';
		}
	}
	
	// Print the Order Info link.
	if ($type == "Pwd" || $type == "Usr" || $type == "Ins" || $type == "Ref"
			|| $type == "Frm" || $type == "Wel" || $type == "Hold" || $type == "Byr" || $type == "BadByr") {
		// skip this text (Byr & Hold are done in special text at top of email.)
	} else {
		$code = LinkEncrypt($ord_id, "info");
		$body .= '<p style="text-align:center; font-size:110%"><b>';
		$body .= "You can view the details of this order by clicking ";
		$body .= '<a href="' . $thissite . '/software/adiLinkHandler.php?id=' . $code
			. '" target="_blank">HERE</a>.</b></p>';
	} // end of type test

	// Set subject line and add remainder of body.
	switch($type) {
		case "Ack":

			if ($reason == "info") {
				$subj .= "Order Information: " . $prod_display_name . " " . $ord_number;
				$body .= $dearname . '<br><br>';
				$body .= "Following is the information for this order:<br>";

			} else {
				if ($ord_fee_paid == 0)
					$subj .= "Order Acknowledgement: ";
				else
					$subj .= "Acknowledgement/Receipt: ";
				$subj .= $prod_display_name . " " . $ord_number;
				if ($ord_fee_paid < 0) {
					$body .=  '<p style="font-size:125%; color:red; text-align:center"><b>'
							. 'Please Keep This Receipt For Your Records</b></p>';
				} else {
					$body .=  '<p style="font-size:125%; color:red"><b>Please Keep This Order Acknowledgement'
							. ' For Your Records</b></font></p>';
				}
				$body .= $dearname;
				$body .= "<p><b>Thank you for your order!</b></p>"
					   . "Following are the details of your purchase:<br>";
			}

			$body .= '<table style="border-style:none; border-collapse:collapse">'
			   . '<tr><td width="15" height="5"></td><td width="500"></td></tr>'
			   . '<tr><td>&nbsp;</td><td>' . $ordinfo . '</td></tr>'
			   . '<tr><td colspan="2">&nbsp;</td></tr>';

			if ($ord_status != "Payment") {
				$body .= '<tr><td colspan="2">&nbsp;</td></tr>';
				$body .= '<tr><td colspan="2">' . $statustext . '</td></tr>'
				       . '<tr><td colspan="2">&nbsp;</td></tr>';
			}
			$body .= '<tr><td colspan="2" height="10"></td></tr>';
			if ($ord_payment_method == "(No Charge)") {
				$body .= '<tr><td colspan="2"><b>There is no charge for this order.</b></td></tr>';
			} else {
				$body .= '<tr><td colspan="2"><b>Summary of Charges:</b></td></tr>'
					   . '<tr><td>&nbsp;</td><td>' . $ordcgs . '</td></tr>';
			}
			$body .= ' </table>';

			if ($ord_status == "Payment" && $ord_fee_balance_due > 0
			&& $ord_payment_received != "H" && $ord_payment_received != "E") {

				$body .= '<br><span style="color:red; font-weight:bold; font-size:110%">'
					.	'This order cannot be processed ';
				if ($ord_ship_method == "Email") {
					$body .= "and emailed ";
				} elseif ($ord_ship_method != "Office Pickup") {
					$body .= "and shipped ";
				}
				$body .=  "until payment in full has been received.</span><br><br>";

				$code = LinkEncrypt($ord_id, "pymt");
				if ($ord_payment_method == "Credit Card") {
					if ($ord_3rd_party_pmt == "Y") {
						if ($ord_payor_email > '') {
							$body .= 'The person listed as being responsible for payment';
							if ($ord_payor_name > '') $body .= ', ' . $ord_payor_name . ',';
							$body .= ' was copied on this email. '
								.	"They can pay online by clicking the following link:"
								. '<p style="text-align:center; font-size:118%; font-weight:bold; '
								. 'margin-top:10px">'
								. '<a href="'. $thissite . '/software/adiLinkHandler.php?id=' . $code
								. '" target="_blank">Online Payments</a></p>';
						} else {
							$body .= '<span style="font-weight:bold; font-size:110%">'
								.	"<u>The person placing "
								.	"this order is responsible for forwarding this email to the "
								.	"individual who will make the payment.</u></span><br><br>"
								.	"The cardholder can pay online by clicking the following link:"
								. '<p style="text-align:center; font-size:118%; font-weight:bold; '
								. 'margin-top:10px">'
								. '<a href="'. $thissite . '/software/adiLinkHandler.php?id=' . $code
								. '" target="_blank">Online Payments</a></p>';
						}
					} else {
						$body .= "Click the link below to make the payment. If you are registered with ResaleDocPro, "
							. "you may also pay by logging into our and viewing your pending orders."
							. '<p style="margin-left:40px; font-size:118%; font-weight:bold; '
							. 'margin-top:10px">'
							. '<a href="'. $thissite . '/software/adiLinkHandler.php?id=' . $code
							. '" target="_blank">Online Payments</a></p>';
					}

				} else {
					$body .= 'Make check/money order payable to ' . $cam_name
						. ' and deliver to:<br>'
						. '<div style="margin-left:40px; margin-top:5px; margin-bottom:5px">'
						. 'Resale Department<span><br>'
						. $cam_name . '<br>'
						. $cam_addr . '<br>'
						. $cam_city . ', ' . $cam_state . ' ' . $cam_zip . '</div>';

					$body .= 'Include a copy of this email with your payment. Do <u>not</u> mail cash.';


					if (($ord_ca == 1121 || ($ord_ca >= 1129 && $ord_ca <= 1132))
							&& $ord_report_type == "Disclosure") {
						// don't show credit card payment line for RMI Villages on the Lakes.
					} elseif ($blockedCC == 'Y') {
						// don't show, either
					} else {
						$body .= '<br><br>'
						. 'You may also <b><a href="'. $thissite . '/software/adiLinkHandler.php?id='
						. $code . '" target="_blank">pay online</a></b> using MasterCard'
						. '<span style="font-size:70%"><sup>&reg;</sup></span> or Visa'
						. '<span style="font-size:70%"><sup>&reg;</sup></span>.';
					}
				} // end of not credit card

				if ($ord_rush == "Y") {
					$body .= "<p><b><i>As rush processing was requested for this order, "
					.	"payment should be made immediately.</i></b> The timeframe for "
					.	"rush delivery does not begin until payment has been received.</p>";
				}

			} elseif ($ord_fee_balance_due > 0) {
				if ($ord_payment_method == "At Closing") {
					$body .= "<p>Payment is expected within 30 days or immediately after closing, whichever is earlier.";
					if ($cam_collect_unclosed == "Y") {
						$body .= '&nbsp;&nbsp;Note that payment for this Report is required even if '
							   . 'the closing does not occur.';
					}
					$body .= "</p>";

				} elseif ($ord_payment_received == "H" && $ord_cc_hold > '') {
					$body .= '<p>The amount shown above, adjusted for any changes to the order, will be charged when the order is ';
					if ($ord_ship_method == "Email") $body .= "emailed.";
					elseif ($ord_ship_method == "Office Pickup") $body .= "ready for pickup.";
					else $body .= "shipped.";
					$body .= "</p>";

				} else {
					$code = LinkEncrypt($ord_id, 'pymt');
					$body .= '<p>Please pay the amount due immediately by clicking '
						. '<a href="' . $thissite . '/software/adiLinkHandler.php?id=' . $code
						.  '" target="_blank">HERE</a>.</p>';
				}
			}

			if ($ord_cc_hold > '' || $ord_cc_charge > '' || $ord_cc_refund > '') {
				$body .= '<p style="color:rgb(#a00000)"><b>Our transactions will show as "<?php echo $cam_alias;?>" on the credit card statement.</b></font></p>';
			}

			$body .= '<p>To assure that you receive our communications regarding your order, please add'
				   . ' "resaledocpro.com" to your "always allow" or "safe senders" list.</p>';
			break;
		
		case "BadByr":
			if ($reason == 'CMI') {
				$subj = 'Bounced Welcome Email';
			} elseif ($reason == 'CMG') {
				$subj = 'Buyer(s) Did Not Receive Resale Package';
			} else {
				$subj = 'Bounced Email to Buyer(s)';
			}
			break;
			
		case "Byr":
			// already done above
			break;

		case "Cgs":
			$subj .= "Order Change Notice: " . $prod_display_name . " " . $ord_number;
			$body .= '<p style="font-size:125%; color:red"><b>'
				   . 'Please Keep This Email For Your Records'
			       . '</b></p>'
			       . '<p style="font-size:120%; color:rgb(#a00000)">'
			       . '<b>Changes to Your Order</b></p>'
			       . $ordinfo . '<br>';
			$body .= $dearname . '<br><br>';

			$body .= "Changes have been made to the above order that have resulted in "
				.	"a change to the charges for the order. ";
				
			if ($ord_payment_method == "Credit Card") {
				if ($ord_cc_charge > '' && $voided == "Y") {
					$body .= "The previous card transaction was voided and the new amount was "
						. "charged to the credit card.";
				} elseif ($ord_cc_charge > '' && $voided == "N") {
					$body .= "An additional transaction to the credit card was made for the difference.";
				} else {
					$body .= "The new amount will be charged to the credit card "
						.	"when this order is delivered.";
				}
			}

			$body .= '<br><br><span style="padding-left:10px">Reason:&nbsp;&nbsp;'
					. $reason . '</span>';

			if ($ord_cc_charge > '' && $voided == "N") {
				$body .= '<br><br>Here is the information on the additional transaction:<br>'
					. '<span style="padding-left:15px; padding-top:10px; font-weight:bold">'
					. $hist_note . ' on ' . date('M j, Y', strtotime($hist_time))
					. " - Credit Card";
				if ($ord_cc_last4 > '') $body .= " -" . $ord_cc_last4;
				$body .= '</span>';
			}

			$body .= "<br><br>Following is a summary of the revised total charges:"
			.	'<div style="margin-left:40px">'
			.	$ordcgs . '</div>';

			if ($ord_fee_balance_due > 0) {
				$body .= '<p style="color:rgb(#a00000); font-size:110%"><b>'
					.	'No work can be done on this order until payment is received.</b></p>';
			}

			if ($ord_payment_method == "Credit Card") {
				$code = LinkEncrypt($ord_id, 'pymt');
				$body .= "<p>You may pay the amount due online by clicking "
					   . '<a href="' . $thissite . '/software/adiLinkHandler.php?id=' . $code
					   . '" target="_blank">HERE</a>.</p>';
				$body .= '<p style="color:rgb(#a00000)"><b>'
					. 'The transactions will show as "<?php echo $cam_alias;?>" on the credit '
					. 'card statement.</b></p>';
			} else {
				$body .= '<p style="margin-bottom:0px">';
				if ($ord_payment_method == "Cash") {
					$body .= '<b>Bring your payment to:</b></p>';
				} elseif ($ord_payment_method == "Check") {
					$body .= 'Make the check payable to <b>' . $cam_name . '</b> and deliver it to:</p>';
				} else {
					$body .= 'Make the money order payable to <b>' . $cam_name . '</b> and deliver it to:</p>';
				}
				$body .= '<p style="margin-left:40px; margin-top:0px">'
					.	$cam_name . '<br>' . $cam_addr . '<br>' . $cam_city . ', ' 
					.	$cam_state . ' ' . $cam_zip . '</p>';
			}
			break;

		case "Cnl":
			$subj .= "Order Cancellation Notice: " . $prod_display_name . " " . $ord_number;
			$body .= '<p style="font-size:125%; color:red"><b>'
				   . 'Please Keep This Order Cancellation Notice For Your Records'
			       . '</b></p>';
			$body .= $dearname . '<br><br>';
			$body .= "The following order was cancelled";
			if (GoodDate($ord_cancelled_time)) $body .= ' ' . date('D, M j, Y g:i a T', strtotime($ord_cancelled_time));
			if ($ord_cancelled_by > '')   $body .= ' by ' . $ord_cancelled_by;
			$body .= ':<br>'
				   . '<table border="0" cellpadding="0" cellspacing="0">'
				   . '<tr><td colspan="2" height="5"></td></tr>'
				   . '<tr><td width="12">&nbsp;</td><td>' . $ordinfo . '</td></tr>'
				   . '</table><br>';

			if ($ord_cancelled_reason > '') {
				$body .= 'The reason given was "' . $ord_cancelled_reason . '"<br><br>';
			}

			$txt = '';
			if ($ord_fee_paid == 0) {
				if ($ord_cc_hold > '' && $ord_payment_received == "H") {
					if ($voided == "Y") {
						$txt .= " We were able to 'void' the hold placed on the card, so your account"
							. " should not be affected.";
					} else {
						$txt .= " It can take up to 10 days from the date of the hold for the hold on ";
						if ($ord_cc_last4 > '') $txt .= "card <b>-" . $ord_cc_last4 . '</b>';
						else $txt .= "the account ";
						$txt .= " to be released.";
					}
				} else {
					$txt = "No payment was made for this order, so no refund is due.";
				}

			} elseif ($ord_fee_refunded > 0) {
				if (OnlinePayment($ord_payment_method)) {
					if ($ord_cc_refund > '') {
						$txt = "<b>A refund of $" . number_format($ord_fee_refunded, 2) . " has been issued to ";
						if ($ord_cc_last4 > '') $txt .= "card -" . $ord_cc_last4 . '.</b>';
						else $txt .= "the " . $ord_payment_method . " account used for this purchase.</b>";
						$txt .= "<br>The confirmation number is " . $ord_cc_refund . ".";
					}
					if ($txt > '') {
						$txt .= '<br><style="color=#3300FF"><b>The statement will show the transaction as "<?php echo $cam_alias;?>".</b></style>';
						$txt .= '<br>Note that it can take up to 7 days for the credit to appear on your account.';
					}
				} else {
					$txt = "A refund has been issued.";
				}

			} elseif ($ord_cc_charge > '' && !GoodDate($ord_delivered_time) && $ord_fee_paid < 0
					&& $ord_fee_credits < 0 && $ord_fee_refunded == 0) {
				// This is a partial charge (probably for an inspection) for work completed before
				//	an undelivered order was cancelled.
				$txt = "A charge of $" . number_format($ord_fee_paid * -1, 2) . " was made to card -"
					. $ord_cc_last4 . " for services completed prior to this order being cancelled. "
					. "The confirmation number for the charge was " . $ord_cc_charge . ".";

			} else {
				$txt = "A refund of $" . number_format($ord_fee_paid * -1, 2) . " will be issued by "
						. $cam_alias . ".";
			}

			if ($txt > '') $body .= $txt . '<br><br>';

			break;

		case "Del":
			if ($del_attch != "N" || $ord_print == "Y") {
				$subj .= "Order Delivery: " . $prod_display_name . " - " . $ord_number;
			} else {
				$subj .= "Order Download Notice: ";
				if ($ord_update_for > '') $subj .= "Updated ";
				$subj .= $prod_display_name . " - " . $ord_number . strtoupper(" - Download " . $deliveryTime);
			}

			$txt = '';
			if ($ord_print == 'Y') {
				if ($ord_ship_method == "Picked Up") {
					$txt = "Your Resale Document Order Has Been Picked Up";
				} else {
					$txt = "Your Resale Document Order Has Been Shipped";
				}
			} elseif ($del_attch == "Y") {
			 	$txt = "Your Resale Report Is Attached";
			} elseif ($del_attch == "N") {
				$txt = "Your Resale Document Order Is Ready For Downloading";
			} else {
				$txt = "Your Resale Document Order is Attached";
			}

			$body .= '<p style="font-size:125%; color:red; text-align:center"><b>' . $txt . '</b></p>';
			if ($del_attch == "N") {
				$body .= '<p style="margin-top:4px; font-size:120%; color:red; text-align:center">'
				. '<b><i><u>You must download your order ' . $deliveryTime . '</u>.</i></b>'
				. '<br>It will not be available after that date.</p>';
			}

			if (isset($_SESSION['sn_email_msg']) && strlen($_SESSION['sn_email_msg']) > 0) {
				$body .= '<p style="font-size:125%; color:red; font-weight:bold">' 
					. HTMLPrep($_SESSION['sn_email_msg']) . '</p>';
			}
			
			$body .= $ordinfo . '<br>';
			
			$body .= $dearname;

			// Build shiptype, shipto and body text based upon delivery type.
			$shiptype = '';
			$shipto = '';
			$shiptime = '';

			if ($ord_print == "Y") {
				if ($ord_ship_method == "Picked Up") {
					$body .= "<br><br>This order has been completed and was picked up "
						. date('D, M j, Y g:i a T', time()) . ' by ' . $ord_ship_name . ".";

				} else {
					$body .= "<br><br>The above order has been completed and was shipped to the "
							. "address shown above on " . date('D, M j, Y', time()) . " via ";
					if ($ord_ship_carrier > ''
					&& $ord_ship_method != "Priority Mail"
					&& $ord_ship_method != "Express Mail") {
						$body .= $ord_ship_carrier . " " . $ord_ship_method;
					} else {
						$body .= $ord_ship_method;
					}
					$body .= ".";

					if ($ord_ship_tracking > '') {
						$body .= "&nbsp;&nbsp;The tracking number is " . $ord_ship_tracking . ".";
						$link = '';
						if ($ord_ship_carrier == "UPS") {
							$link = "http://www.ups.com/tracking/tracking.html";
						} elseif ($ord_ship_carrier == "FedEx") {
							$link = "http://www.fedex.com/Tracking";
						} elseif ($ord_ship_carrier == "US Mail") {
							$link = "https://tools.usps.com/go/TrackConfirmAction_input";
						}
						if ($link > '') {
							$body .='<br><br>You may track your shipment by clicking '
							. '<a href="' . $link . '" target="_blank">here</a>.'; // tracking
						}
					}	// end of tracking number there
				} // end of shipped vs picked up

				if ($del_attch == "Z") {
					$body .= '<br>For your convenience, we have attached to this '
						. 'email a "zip" file containing the files for your order.';
				} elseif ($del_attch == "Y") {
					$body .= '<br>For your convenience, we have attached a copy '
						. 'of the Report to this email.';
				} elseif ($del_attch == "A") {
					$body .= '<br>For your convenience, we have attached to this email '
						. 'copies of the Report and any other documents for this order.';
				}

			} else {
				// not hardcopy
				if ($del_attch == "N") {
					$body .= '<br><br>Your order has been completed and is ready for downloading.';

				} elseif ($del_attch == "Z") {
					$body .= '<br><br>Your order has been prepared and is available in the '
							. 'attached "zip" file.';

				} elseif ($del_attch == "A") {
					$body .="<br><br>Your order has been prepared and the report "
						. "and the related documents are attached to this email.";

				} else {
					$body .="<br><br>Your report has been prepared and is attached to "
						. "this email.";
				}
			} // end of not hardcopy

		// Add the download link.
			$body .= '<br><br>The following document(s) ';
			if ($ord_ship_method == "Email") $body .= "are";
			else $body .= "were";
			$body .= ' included:'
					. '<table style="border-style:none">'
					. '<tr><td>&nbsp;</td><td>' . $docstbl . '</td></tr>'
					. '</table><br>';

			if ($del_attch == "N") {
				if ($ord_print == "Y") {
					$body .= "If needed, you can also download the files for your order "
						. "by clicking this link:<br>";
				} else {
					$body .= '<p style="text-align:center; margin-top:0px; margin-bottom:0px">'
						. 'Click the link below to retrieve your order.<p>';
				}
			} else if ($del_attch == "Z" || $del_attch == "Y") {
				$body .= "If the attachment was removed by your mail server, you can "
					. "download it by clicking this link:<br>";
			} elseif ($del_attch == "A") {
					$body .= "If the attachments were removed by your mail server, you can "
						. "download the report and any other documents that are part of this "
						. "order by clicking this link:<br>";
			}

			$body .= '<p style="font-size:118%; text-align:center; margin-top:5px; '
				. 	'margin-bottom:0px"><b>'
				.	'<a href="' . $thissite . '/software/adiLinkHandler.php?id='
				.	LinkEncrypt($del_id, "dlvy") . '" target="_blank">'
				.	'Download Order</a></b></p>';

			if ($prod_download_days > 0) {
				$body .= '<p style="margin-top:4px; margin-bottom:0px; font-size:120%; color:red; text-align:center">'
				. '<b><i><u>You must download your order ' . str_ireplace("by", "no later than", $deliveryTime) . '</u>.</i></b>'
				. '<br>It will not be available after that date.</p>';
			}
		
			if ($prod_update_offer == 'Y' && strlen($ord_update_for) == 0) {
				$body .= '<p style="text-align:center; color:red; font-size:110%; '
					. 'margin-bottom:2px">'
					. '<b>Keep this Email</b></p>'
					. '<p style="margin-top:0px">';
// SPECIAL FOR CMG
				if ($ord_cam == 492 && $ord_report_type == "Disclosure") {
					$body .= 'Updates for this Resale Package, for the same buyer and seller, '
					.	'may be orderd at no charge until June 15, 2023. ';
				} else {
					$body .= 'An Update for this report may be ordered until June 15, 2023. ';
				}
				$body .= 'After that date, you should contact management to order an update.</p>';

			} elseif ($ord_cam == 492 && $ord_report_type == "Disclosure" && $ord_update_for > '') {
				$body .= '<p>Additional updates to this Resale Package, for the same buyer '
					. 'and seller, may be ordered at no charge until June 15, 2023'
					. '. The Order Number of the <i><u>original</u></i> Resale Package (not this '
					. 'update) will be required.</p>';
			}

			if ($ord_fee_balance_due > 0) {
				$body .= '<b>There is a balance due for the Report of $'
					. number_format($ord_fee_balance_due, 2) . '.</b>';
				if ($ord_payment_received == "E") {
					if ($cam_collect_unclosed == "Y") {
						$body .= '&nbsp;&nbsp;<b>Payment for this order is due even if the '
							. 'sale does not close.</b>';
					}
					$etxt = 'Dear ' . $cam_alias . ':%0d%0dWe have determined that the sale '
						. 'for order ' . $ord_number . ' is not going to close. ';
					if ($cam_collect_unclosed != "Y") $etxt .= "Please cancel this order.";
					else $etxt .= "We will remit payment for the Report immediately.";
					$etxt .='%0d%0dThank you,%0d%0d' . $ord_rqstr_name . '%0d' . $ord_rqstr_company;
					$etxt = str_replace(' ', '%20', $etxt);

					$eccs = $ord_rqstr_email;
					if ($ord_payor_email > '' && $ord_payor_email != $ord_rqstr_email)
						$eccs .= ";" . $ord_payor_email;
					if ($ord_ship_email > '' && $ord_ship_email != $ord_rqstr_email
					&& $ord_ship_email != $ord_payor_email) $eccs .= ";" . $ord_payor_email;
					if ($ord_addl_emails > '') $eccs .= ";" . $ord_addl_emails;

					$body .= '&nbsp;&nbsp;Please use the coupons included in the Report to remit '
						. 'payment immediately after closing. If this sale is not going to close, '
						. 'click <a href="mailto: ' . $cam_primary_email
						. '?subject=Sale%20for%20' . $ord_number
						. '%20not%20closing.&cc=' . $eccs
						. '&body=' . $etxt . '">here</a> to notify management.';

					$code = LinkEncrypt($ord_id, "pymt");
					$body .= '<br><br>';
					$body .= "If you prefer, you can pay the charges for the report (only) "
						. 'with your credit card by clicking '
					   	. '<a href="' . $thissite . '/software/adiLinkHandler.php?id=' . $code
						. '" target="_blank">here</a>. Other amounts from the settlement must be '
						. 'mailed to management using the coupons provided.';

				} else {
					$code = LinkEncrypt($ord_id, "pymt");
					$body .= '&nbsp;&nbsp;<b>Please pay this amount immediately by clicking '
						   . '<a href="' . $thissite . '/software/adiLinkHandler.php?id='
						   . $code . '" target="_blank">here</a>.</b>';
				}

			} elseif ($ord_fee_balance_due == 0) {
				// order has been paid in full
				if ($ord_payment_method == "(No Charge)") {
					$body .= '<p>There was no charge for this order.</p>';

				} elseif ($ord_payment_method == "Credit Card") {
					$body .= '<p style="margin-bottom:0px">The fees for this order of $'
						. number_format($ord_fee_paid * -1, 2) . ' were charged to the '
						. 'credit card ending in -' . $ord_cc_last4 . '. The confirmation '
						. 'number was ' . $ord_cc_charge . '.</p>'
						.	'<p style="color:rgb(#a00000); margin-top:5px; margin-bottom:0px;'
						.	'text-align:center; font-size:110%"><b>'
						.	'The credit card statement will show the charge as "<?php echo $cam_alias;?>".</b></p>';

				} elseif ($ord_payment_method == "At Closing") {
					$body .= '<p style="margin-bottom:0px">The charges for this order of $'
						. number_format($ord_fee_paid * -1, 2) . ' were paid by check # '
						. $ord_ck_number . '.</p>';

				} else {
					if ($ord_ck_number > '') $txthow =
					$body .= '<p style="margin-bottom:0px">The charges for this order of $'
						. number_format($ord_fee_paid * -1, 2) . ' were paid by '
						. $ord_payment_method;
					if ($ord_ck_number > '') {
						if ($ord_payment_method == "Cash") $body .= ", reciept # ";
						else $body .= " # ";
						$body .= $ord_ck_number;
					}
					$body .= ".</p>";
				}
			}
			break;

		case "Frm":
			$subj .= "Manual Lender Form Received - " . $ord_number;
			$body .= $ordinfo . '<br>';
			$body .= $dearname . '<br><br>';
			$body .= "Attached is the " . $uploads_bank . " manual lender form for order "
				. $ord_number . ".<br><br>";
			if ($ord_rush == "Y") $body .= '<span style="color:red; font-weight:bold">THIS IS A RUSH ORDER.</span><br>';
			else $body .= "This is NOT a rush order.<br>";

			$path = "../clients/" . $cam_code . "/" . $ord_ca . "/forms/"
				. str_pad($ord_id, 8, "0", STR_PAD_LEFT) . "_BlankLender.pdf";
			if (!is_file($path)) {
				return "Manual lender form " . $path . " could not be found.";
			}
			$attachments = array($path => trim($uploads_bank, ".com") . ".pdf");
			break;

		case "Hold":
			// already done above
			break;

		case "BadCC":
			// already done above
			break;

		case "Ins":
			$subj .= $ca_alias . " - Insurance Access Granted";
			$body .= $dearname . "<br><br>";
			$body .= '<b>' . $cam_name
			. '</b> has granted you access to our system that allows you to view and edit the '
			. 'insurance coverages for <b>' . $ca_name . '</b><br><br>'
			. 'The information in question is used for the disclosure process required when a home or unit in this '
			. 'association is sold to a new owner, so it is important that the data be current and accurate.  Please '
			. 'take a few minutes at this time to log into ResaleDocPro, review this association' . "'" . 's information '
			. 'and make any corrections needed.<br><br>'
			. 'You can log in by going to '
			. '<a href="' . $thissite . ' target="_blank">www.resaledocpro.com</a> '
			. 'and entering your email address and password.  Your password was sent to you earlier but, if you '
			. 'have misplaced it, you can request it at our site.<br><br>';
			break;

		case "Pmt":
			/*
			NOTE! Credit card holds are not added to ord_fee_paid until they are actually captured.
			If hold is used, messages must be changed.  Determine type using:
				ord_payment_received: Y,N,H,E
				$ord_fee_paid < $ord_fee_total
				$ord_cc_hold > '' and $ord_cc_charge = ''
			*/
			if ($ord_payment_method == "Credit Card") {
				if ($ord_payment_received == 'H') {
					// This is a hold.  Can only be electronic payment.
					$subj .= 'Credit Card Approval: ';
				} else {
					$subj .= 'Credit Card Charge: ';
				}
			} else {
				$subj .= 'Payment Received: ';
			}
			$subj .= $prod_display_name . " - " . $ord_number;

			$body .= '<p style="font-size:125%; color:red; text-align:center"><b>'
				   . 'Please Keep This Receipt For Your Records</b></p>';

			$body .= $ordinfo . '<p>' . $dearname . '</p>';

			if ($ord_payment_method == "Credit Card") {
				if ($reason > '') {
					if ($voided == "Y") {
						$body .= 'Changes have been made to the above order that resulted in our '
							.	'having to re-charge your credit card.  The original charge was '
							.	'"voided", meaning that it was not applied to your account '
							.	'and should never appear on your statement.'
							.	'<br><br><span style="font-size:110%">'
							.	'<b><i>You are <u>not</u> being charged twice for this order.</i></b>'
							.	'</span>';
					} else {
						$body .= 'Changes have been made to the above order that resulted in additional '
						. 'charges to your credit card.';
					}
					$body .= '<br><br>The reason given for the change was "' . $reason . '"'
						.	'<br><br>Following is the information for the new transaction:';

				} else {  // no "reason"
					$body .= "The credit card used for this order";
					if ($ord_payment_received == 'H') {
						$body .= " has been pre-approved:";
					} else {
						$body .= " has been charged as follows:";
					}
				}

			} else {
				// not credit card
				$body .= "The following payment for this order has been received:";
			}

			$body .= '<br><br><table style="border:none">'
				. '<tr><td style="width:15px">&nbsp;</td><td><b>';

			$body .= $hist_note . ' on ' . date('M j, Y h:i a T', strtotime($hist_time));

			$body .= '</b></td></tr>';

			if ($ord_cc_hold > '' || $ord_cc_charge > '' || $ord_cc_refund > '') {
				if 		($ord_payment_method == "ACH") 			$txt = "The account statement";
				elseif 	($ord_payment_method == "PayPal")		$txt = "PayPal";
				elseif 	($ord_payment_method == "Credit Card") 	$txt = "The credit card statement";
				else											$txt = "The statement";

				$body .=  '<tr><td colspan="2" height="16"></td></tr>'
						. '<tr><td>&nbsp;</td><td align="center" style="color:rgb(0,2,242); line-height:1.4">'
						. '<b>' . $txt . ' will show this transaction as:</b><br>'
						. '<span style="font-size:130%">'
						. '<b>"<?php echo $cam_alias;?>".</b></span></td></tr>';
			}
			$body .= '</table><br>';

			$body .= '<b>';
			if ($voided == "Y") $body .= "Revised ";
			$body .= 'Summary of Charges &amp; Payments:</b>'
				   . '<table style="border-style:none; border-collapse:collapse">'
				   . '<tr><td width="15">&nbsp;</td><td>' . $ordcgs . '</td></tr>'
				   . '<tr><td>&nbsp;</td><td style="text-align:center; padding-top:5px; font-size:90%">';

			if ($ord_fee_balance_due == 0) {
				if ($ord_status == "Delivered") {
					$body .= 'This order is now paid in full.';
				} else {
					$body .= 'Pending any further charges, this order is now paid in full.';
				}

			} elseif ($ord_fee_balance_due > 0) {

				if ($ord_payment_received == "E") {
					$body .= 'Please use the coupons included in the Report to remit payment immediately '
							.'after closing.';
					if ($cam_collect_unclosed == "Y") {
						$body .= '&emsp;Note that payment for the Report is due <u>even if the sale '
								.'does not close</u>.';
					}

				} elseif ($ord_payment_received == "H") {
					$body .= '<span style="color:rgb(#a00000); font-size:larger">'
						. '<b><i>This is a pre-approval <u>only</u>.<br>The card will not '
						. 'actually be charged until the order is ';
					if ($ord_ship_method == "Email") 				$body .= "emailed.";
					elseif ($ord_ship_method == "Office Pickup")	$body .= 'ready to be picked up.';
					else											$body .= 'shipped.';
					$body .= '</i></b></span>';

				} else {
					$body .= '<span style="color:red">'
						. '<b>Additional payment of $' . number_format($ord_fee_balance_due, 2)
						. " is required before this order can be processed";
					if ($ord_ship_method == "Email") $body .= " and delivered";
					elseif ($ord_ship_method != "Office Pickup") $body .= " and shipped";
					$body .= ".</b></span>";

					$code = LinkEncrypt($ord_id, 'pymt');
					$body .= "<br>You may pay this amount online by clicking "
						   . '<a href="' . $thissite . '/software/adiLinkHandler.php?id=' . $code
						   . '" target="_blank">HERE</a>.';
				}
			} // end of still balance due
			$body .= '</td></tr></table><br>';
			break;

		case "Rel":
			// This one is passed the ord_id, not the hist_id.
			// Param $reason is not used. It is taken from the Manual Hold record.
			// Both Manual Hold and subsequent Hold Released history records are required.
			// Order status cannot be On Hold. Due Date must be already calculated.

			if ($ord_status == "On Hold") {
				trigger_error("Order " . $ord_number . " is still on Hold. The Hold Released "
					. "email cannot be sent. SendEmail('rel') was called by " . $calledby);
				return("This order is still on Hold. The Hold Released email cannot be sent.");
			}

			$connE = ConnectDB();
			// See if history shows that most recent Hold has been released.
			$sqlE = 'SELECT hist_id AS h_id, hist_action AS h_action, hist_time AS h_time, '
				.	'hist_note AS h_note FROM orders_history '
				.	'WHERE hist_ord_id = ' . $ord_id
				.	' AND (hist_action = "Manual Hold" OR hist_action = "Hold Released") '
				.	'ORDER BY hist_time DESC';
			$qryE = mysqli_query($connE, $sqlE);

			if (!$qryE) {
				trigger_error("Query for hold/released records failed:\r\n  Err: "
					. mysqli_error($connE) . "\r\n  SQL: " . $sqlE . "\r\n");
				mysqli_close($connE);
				return "Unable to retrieve the Hold's history. Please advise "
					. 'Tech Support of the order number, ' . $ord_number . '.';
			}
			$rowsE = mysqli_num_rows($qryE);
			if ($rowsE == 0) {
				trigger_error("No hold/released history records were found for "
					. "order " . $ord_number . ". Cannot send Rel email.");
				mysqli_close($connE);
				return "No hold/released history records were found for this order. "
					. "Please advise Tech Support of the order number, " . $ord_number . '.';
			}

			$held_time = '';
			$held_reason = '';
			$rel_id = '-1';
			$rel_time = '';
			$mytime = date('Y-m-d', time());
			$h_action = '';
			$h_time = '';
			$h_note = '';

			// Read the first record. It should be a release. If not, add one.
			$rowE = mysqli_fetch_assoc($qryE);
			extract($rowE);
			if ($h_action == "Manual Hold") {
				$hist_id = HistoryAdd($ord_id, "Hold Released", "Needed information provided.", "System");
				if ($hist_id > -1) $rel_id = $hist_id;
				$rel_time = $mytime;

				$held_time = $h_time;
				$held_reason = $h_note;

			} else {
				$rel_time = $h_time;
				$hist_id = $h_id;
				if ($rowsE == 1) {
					// There is no hold record.
					$hold_time = $mytime;
					$hold_reason = "missing critical information";
				} else {
					$rowE = mysqli_fetch_assoc($qryE);
					extract($rowE);
					if ($h_action != "Manual Hold") {
						// should be a hold record
						$hold_time = $mytime;
						$hold_reason = "missing critical information";
					} else {
						$held_time = $h_time;
						$held_reason = $h_note;
					}
				}
			} // end of first rec was Hold Released
			mysqli_free_result($qryE);
			mysqli_close($connE);

			$held_days = strtotime($rel_time) - strtotime($held_time);
			$held_days = round($held_days / 60 / 60 / 24, 0);

			$code = LinkEncrypt($ord_id, "pymt");
			$pmts = '<a href="'. $thissite . '/software/adiLinkHandler.php?id=' . $code
								. '" target="_blank">Enter Credit Card Information</a>';
			$subj .= "Hold Released" . " - Order " . $ord_number;
			$body .= '<p style="color:rgb(#a00000); margin-top:0px; font-size:150%; text-align:center; '
				.	'font-weight:bold">Hold Released';
			if ($ord_payment_received == "N") {
				$body .= '<br>Payment Still Needed';
			}
			$body .= '</p>';
			$body .= $ordinfo . '<p>' . $dearname . '</p>';

			$body .= '<p>The "Hold" placed on the above order due to ';
			if ($held_reason == 'missing critical information') {
				$body .= $held_reason . ' ';
			} else {
				$body .= '"' . $held_reason . '" ';
			}
			$body .= 'has been removed';
			if ($ord_payment_received == "N") {
				$body .= '.</p>';
				$body .= '<p style="color:red; font-size:110%">';
				$body .= "<b>Note, however, that no further work can be done on the order until ";
				if ($ord_payment_method == "Credit Card") {
					$body .= "the credit card information has been entered.";
				} else {
					$body .= "payment has been received.";
				}
				$body .= '</b></p>';
				if ($ord_payment_method == "Credit Card") {
					$body .= '<p style="margin-top:2px; margin-left:40px; font-size:110%">'
						. '<b>' . $pmts . '</b></p>';
				}

			} else {
				$body .= ' and the order has been released for processing.</p>';
				if ($held_days > 0 && GoodDate($ord_due_date)) {
					$body .= "Due to the Hold, the anticipated delivery date for your order is now "
						. date('M j, Y', strtotime($ord_due_date)) . ".<br><br>";
				}
			} // end of payment received

			break;
			// end of case 'Rel'

		case "Ref":
			$subj .= "Refund Issued: " . $prod_display_name . " - " . $ord_number;
			$body .= '<p style="color:rgb(#a00000); font-size:150%">'
					. '<b>Notice of Refund</b></p>';
			$body .= '<p style="font-size:125%; color:red"><b>'
				   . 'Please Keep This Email For Your Records</b></p>';

			$body .= $ordinfo . '<p>' . $dearname . '</p>';

			$reasontext = '';
			$reasonconf = '';
			$reasonlast = '';
			$reasonaddr = array();

			// $reason is a bar-delimited field containing the following:
			//	reason for change, conf/check, last4 and, if a check was mailed,
			//	up to 4 lines of name and address.  (See adiOrderRefund.php.)
			
			if (strlen($reason) == 0) return '"Reason" parameter was missing.';

			$aryReason = explode("|", $reason);
			if (!is_array($aryReason)) {
				return '"Reason" parameter was invalid.';
			}
			if (isset($aryReason[0])) 		$reasontext = $aryReason[0];	// reason for the refund
			if (isset($aryReason[1])) 		$reasonconf = $aryReason[1];	// could be check or transaction ID	
			elseif ($ord_cc_refund > '') 	$reasonconf = $ord_cc_refund;	
			if (isset($aryReason[2]))		$reasonlast = $aryReason[2];	// last4 of the card number or blank
			
			// check name & mailing address lines - min of 3 required on adiOrderRefund
			// not provided for credit card card refunds
			if (isset($aryReason[3]) && $aryReason[3] > '')		$reasonaddr[] = $aryReason[3];
			if (isset($aryReason[4]) && $aryReason[4] > '')		$reasonaddr[] = $aryReason[4];
			if (isset($aryReason[5]) && $aryReason[5] > '')		$reasonaddr[] = $aryReason[5];
			if (isset($aryReason[6]) && $aryReason[6] > '')		$reasonaddr[] = $aryReason[6];

			$txt = '<p style="margin-bottom:0px">A ';
			if ($ord_fee_paid + $ord_fee_refunded != 0) $txt .= "partial ";
			$txt .= "refund";
			if ($hist_amt != 0) {
				$amt = abs($hist_amt);
				$txt .= " of $" . number_format($amt, 2);
			}
			$txt .= " for the above order";

			if ($ord_payment_method == "Credit Card") {
				$txt .= " has been issued to the credit card ";
				if ($reasonlast > '') $txt .= "ending in <b>-" . $reasonlast .'</b>';
				else $txt .= "used for this order. ";
				if (strlen($reasonconf) > 0) {
					$txt .= "The Confirmation # is " . $reasonconf . ".";
				}
				
				$txt .= '<br><br><span class="adiblue" style="text-align:center">'
					 .	'<b>The transaction will appear on your credit card statement as<br>'
					 .  $cam_alias .'</b></span>';
				$txt .= '<br><br>Note that, depending upon the bank, it may take up to 7 days '
					 .  'for the credit to appear on the account.</p>';
					
			} else {
				$txt .= " has been approved. Management's check";
				if (strlen($reasonconf) > 0) $txt .= " #" . $reasonconf;
				if (!GoodDate($mailed)) {
					$txt .= " will be mailed to";
				} elseif (strtotime(date('Y-m-d', time())) > strtotime($mailed)) {
					$txt .= " was mailed on " . date('M j, Y', strtotime($mailed)) . " to";
				} else {
					$txt .= " will be mailed on " . date('M j, Y', strtotime($mailed)) . " to";
				}

				if (count($reasonaddr) == 0) {
					$txt .= " the person that paid for this order.</p>";
				} else {
					$txt .= ":</p>";
					$txt .= '<table style="margin-left:40px; margin-top:0px; margin-bottom:0px;'
						. ' border:none; border-collapse:collapse; padding:0px">';
					foreach ($reasonaddr as $i => $ln) {
						$txt .= '<tr><td style=border:none; border-collapse:separate">' . $ln . '</td></tr>';
					}
					$txt .= '</table>';
				}
			}
			
			if (strlen($reasontext) > 0) {
				$txt .= '<p><b>The reason given for the refund was "' . $reasontext . '"</b></p>';
			}
			
			$body .= $txt;
			
			$code = LinkEncrypt($ord_id, "info");
			$body .= '<p>You can view the details of this order by clicking '
				.	'<a href="' . $thissite . '/software/adiLinkHandler.php?id=' . $code
				. 	'" target="_blank">here</a>.</p>';
			break;

		case "Pwd":
			if (GoodDate($user_last_login)) $subj .= "Login Information for ResaleDocPro";
			else $subj .= "Welcome to ResaleDocPro!";

			$body .= $dearname . "<br><br>";
			if ($reason == "Reset") {
				$body .= 'Your password for accessing ResaleDocPro has been reset to:&nbsp;&nbsp;';
			} else {
				$body .= 'Per your request, your password for the ResaleDocPro website is:&nbsp;&nbsp;';
			}
			$body .= '<span  style="font-family:Consolas,'
				. " 'Andale Mono', 'Lucida Console', 'Lucida Sans Typewriter', "
				. "Monaco, 'Courier New', monospace"
				. '; font-size: 20px; font-weight: bold">' . $user_pwd . '</span><br><br>';

			if ($user_status == "P") {
				$body .= 'You will need to enter and confirm a new password the next time you log in.'
					. '<br><br>';
			}

			$body .= 'To log into ResaleDocPro, come to the '
				.	'<a href="https://www.resaledocpro.com/software/adiLogin.php">'
				.	'ResaleDocPro Log In Page</a> and enter ';

			if ($user_type == "Public User") $body .= "your email address and the password above.";
			else $body .= "your user name and the password above.";

			if ($reason == "Reset") {
				$body.= "  You will then be prompted to "
					.	"enter and confirm a new password of your choosing.";
			}
			$body .= "<br>";
			break;

		case "Rdy":
			$subj .= "Order Ready for Pickup: " . $prod_display_name . " - " . $ord_number;
			$body .= '<p style="font-size:125%; color:red"><b>Your Order Is Ready To Pick Up</b></p>';
			$body .= $ordinfo . '<br>' . $dearname . '<br><br>';
			$body .= "The order shown above is ready and awaiting your pickup from:<br>";
			$body .= '<table border="0" cellpadding="0" cellspacing="0">'
				   . '<tr><td height="2" width="15"></td><td>&nbsp;</td></tr>'
				   . '<tr><td>&nbsp;</td><td>' . $cam_name . '</td></tr>'
				   . '<tr><td>&nbsp;</td><td>' . $cam_addr . '</td></tr>'
				   . '<tr><td>&nbsp;</td><td>' . $cam_city . ", " . $cam_state . "  "
				   . $cam_zip . '</td></tr> </table><br>';

			if ($ord_fee_balance_due > 0) {
				if ($ord_payment_method == "At Closing") {
					$body .= "Payment of <b>$"  . number_format($ord_fee_balance_due, 2)
						. '</b> for this report is expected from closing';
					if ($cam_collect_unclosed == "Y") {
						$body.= ', or as soon as it is evident that the closing is not going to occur';
					}
					$body .= ".<br><br>";

				} elseif ($ord_payment_method == "Credit Card" && $ord_cc_hold > '') {
					// dont' print a payment message.

				} else {
					$code = LinkEncrypt($ord_id, 'pymt');
					$body .= "There is a balance due on this order of <b>$"
							. number_format($ord_fee_balance_due, 2)
							. '</b> which must be paid at or before pickup.  '
							. 'You may pay this amount in advance of pickup by clicking <b>'
							. '<a href="' . $thissite
							. '/software/adiLinkHandler.php?id=' . $code
							. '" target="_blank">here</a></b>, or by ';
					if ($user_status != "Blocked") $body .=  "cashier's check or ";
					$body .= 'money order when you pick up your order.&nbsp;&nbsp;'
						   . '<b><i>We do not accept cash at our office.</i></b><br><br>';
				}
			}
			$body .= "For faster service, please print this email and bring it with you.<br><br>";

			break;

		case "Reg":		// THIS IS A PLAIN TEXT EMAIL.
			if ($user_type == "Insurance Agent") {
				$subj .= $cam_alias . " has established an account for you.";
				$body .= $dearname . "\n\n";
				$txt = "A user account with ResaleDocPro has been established for you by " . $cam_alias
					. " so that you can enter our system to update insurance information for "
					. "the associations that your policies insure.\n\n";
				$body .= wordwrap($txt, 70);
				$txt = "To log in and view your associations, go to wwww.resaledocpro.com.  "
					.  "Log in by entering the "
					.  "email address above as the user name and your temporary password of\n\n";
				$body .= wordwrap($txt, 70);
				$body .= str_pad($user_pwd, 40, " ", STR_PAD_LEFT) . "\n\n";
				$txt = "You will be asked to enter and confirm a new password.  After arriving "
					.  "at the Main Menu page you can click the 'Edit Association Insurance Data' "
					.  "link to view the list of associations to which you are assigned.\n\n";
				$body .= wordwrap($txt, 70);
			} else {
				$subj .= "Welcome to ResaleDocPro!";
				$body .= $dearname . "\n\n";
				$body .= "Thank you for registering to use EscrowConnect, powered by ResaleDocPro!\n\n";
				$txt = "To complete your registration, go to www.resaledocpro.com.  Enter the email "
					 . "address above and your temporary password of\n\n";
				$body .= wordwrap($txt, 70);
				$body .= str_pad($user_pwd, 40, " ", STR_PAD_LEFT) . "\n\n";
				$txt .= "The system will then ask you to enter and confirm a new password of your "
					 . "choosing.  Be sure that you remember your password for later logins.\n\n";
				$body .= wordwrap($txt, 70);
			}
			$txt = "Once logged in, please click the 'Edit User Information' link and review your "
				.	"user settings, updating any errors you find in your profile.\n\n";
			$body .= wordwrap($txt, 70);
			$txt = 'To assure that you receive all of the emails relating to your orders, you '
				.  'should add "emails@resaledocpro.com" to your "always allow", "friends", '
				.  'or "white" list.  Failure to do so could result in important '
				 . "emails from us being rejected or sent to your spam folder.\n\n";
			$body .= wordwrap($txt, 70);
			break;

		case "Usr":
			$subj .= "Your Account Information has been changed.";
			$name = trim($user_sal . ' ' . $user_first . ' ' . $user_middle);
			$name = trim($name . ' ' . $user_last);
			if ($user_gen > '') $name .= ", " . $user_gen;
			$name = trim($name . ' ' . $user_designations);

			if ($user_extra > '') {
				$addr1 = $user_extra;
				$addr2 = $user_address;
			} else {
				$addr1 = $user_address;
				$addr2 = '';
			}

			$csz = $user_city;
			if ($user_state > '' && $user_state != "--") $csz .= ", " . $user_state;
			$csz = trim($csz . ' ' . $user_zip);

			$body .= $dearname . '<br><br>';
			$body .= "A change has been made to your user profile with ResaleDocPro.  "
					."Following is the information we now have on file:<br><br>";

			$body .=  '<table border="0" cellpadding="0" cellspacing="1">'
					. '<tr><td width="20">&nbsp;</td><td>'
					. '<table border="0" cellpadding="0" cellspacing="1">'
					. '<tr><td width="120">Name:</td><td>' 	. $name	. '</td></tr>'
					. '<tr><td>Nickname:</td><td>';

			if (!$user_nickname > '') $body .= '(not provided)</td></tr>';
			else $body .= $user_nickname . '</td></tr>';

			$body .= '<tr><td>Address:</td><td>' . $addr1 . '</td></tr>';
			if ($addr2 > '') $body .= '<tr><td>&nbsp;</td><td>' . $addr2 . '</td></tr>';
			$body .=  '<tr><td>City/State/Zip:</td><td>' . $csz	. '</td></tr>';

			if ($user_country > '') $body .= '<tr><td>&nbsp;</td><td>' . $country . '</td></tr>';

			$body  .= '<tr><td height="5" colspan="2"></td></tr>'
					. '<tr><td>Email Address:</td><td>'	. $user_email		. '</td></tr>'
					. '<tr><td>Primary Phone:</td><td>'	. $user_phone_pri	. '</td></tr>'
					. '<tr><td>Alt. Phone:</td><td>'	. $user_phone_alt	. '</td></tr>'
					. '<tr><td>Relationship:</td><td>'	. $user_relationship . '</td></tr>'
					. '<tr><td>User Since:</td><td>'	. date('D, M j, Y', strtotime($user_created))
						. '</td></tr>';

			if (!$user_last_login > '') {
				$txt = "(never)";
			} else {
				$txt = date('D, M j, Y g:i a T', strtotime($user_last_login));
			}
			$body  .= '<tr><td>Last Login:</td><td>' . $txt . '</td></tr>'
					. '</table></td></tr> </table>';

			$body .= '<p style="font-size:120%; text-align:center><b>'
					. 'If you did not make this change you should contact us immediately!'
					. '</b></p>';

			break;

		case "Void":
			if (!is_array($voided)) 	return "Voids list was not an array.";
			if (count($voided) == 0) 	return "No voided transactions in list.";

			if (count($voided) == 1) $subj .= "Voided Credit Card Transaction for Order " . $ord_number;
			else $subj .= "Voided Credit Card Transactions for Order " . $ord_number;

			$body .= '<p style="font-size:125%; color:red"><b>'
				   . 'Please Keep This Email For Your Records'
			       . '</b></p>';
			$body .= '<p style="margin-top:10px; margin-bottom:10px; '
					.'font-weight:bold; font-size:110%; color:rgb(#a00000)">';

			if (count($voided) == 1) $body .= 'CREDIT CARD TRANSACTION VOIDED</p>';
			else $body .= 'CREDIT CARD TRANSACTIONS VOIDED</p>';

			$body .= $ordinfo . '<br>' . $dearname . '<br><br>';
			$body .= '<p style="margin-top:0px; margin-bottom:0px; font-weight:bold">';

			if (count($voided) == 1) $body .= 'The following credit card transaction has been voided:</p>';
			else $body .= 'The following credit card transactions have been voided:</p>';

			$body .= '<table style="margin-top:10px; margin-left:20px; margin-bottom:25px"><tr>'
				. '<td style="font-weight:bold; padding-right:20px; padding-bottom:5px"><u>Type</u></td>'
				. '<td style="font-weight:bold; padding-right:20px; padding-bottom:5px"><u>Conf #</u></td>'
				. '<td style="font-weight:bold; text-align:right; padding-bottom:5px"><u>Amount</u></td></tr>';

			foreach($voided as $i => $a) {
				$body .= '<tr><td style="padding-right:20px">';
				if ($a[0] == 'C') 		$body .= "Credit";
				elseif ($a[0] == 'A')	$body .= "Approval";
				else $body .= "Charge";
				$body .= '</td>'
						. '<td style="padding-right:20px">' . $a[2] . '</td>'
						. '<td style="text-align:right">$' . number_format($a[1], 2) . '</td>'
						. '</tr>';
			}
			$body .= '</table>'
					. '<p style="margin-top:0px; margin-bottom:20px">';

			if (count($voided) == 1) {
				$body .= 'You should disregard the email sent earlier today showing the '
						. 'Confirmation Number above.  That transaction was "voided" before '
						. 'final processing. This means that it was not applied to your account '
						. 'and should not appear on your statement. If it currently appears '
						. 'when you view your account online, please allow '
						. '24 hours for it to be removed.';
			} else {
				$body .= 'You should disregard any emails sent earlier today showing the '
						. 'Confirmation Numbers above.  Those transactions were "voided" before '
						. 'final processing. This means that they were not applied to your '
						. 'account and should not appear on your statement. If they currently '
						. 'appear when you view your account online, please allow '
						. '24 hours for them to be removed.';
			}

			$body .= '<br><br>Should another charge or credit be necessary, you will be notified '
					. 'via a separate email.<br><br>'
					.'If you have questions or concerns, please contact Customer Service '
					.'at (877) 278-5188 or email us at <a href="mailto: support@resaledocpro.com"'
					.'>Customer Service</a>.</p>';
			break;

		case "Wel":
			$homeaddr = trim($ord_home_house . " " . $ord_home_street);
			if ($ord_home_unit > '') $homeaddr .= " " . $ord_home_unit;
			$subj .= "Welcome to " . $homeaddr . " !  (" . $ord_number . ")";
			$nomgr = true;
			$mgr_name = '';
			$mgr_phone = '';
			$mgr_email = '';

			if ($ca_manager > 0) {
				$connE = ConnectDB();
				$sqlE = "SELECT user_first AS mgr_first, user_middle AS mgr_middle, "
					.	"user_last AS mgr_last, user_gen AS mgr_gen, user_phone_pri AS mgr_phone, "
					.	"user_email AS mgr_email "
					.	"FROM users WHERE user_id = " . $ca_manager;
				$qryE = mysqli_query($connE, $sqlE);
				if (!$qryE) {
					trigger_error("IncludeEmails: Failed when retrieving manager info for "
						. "Welcome email:\n  Err: " . mysqli_error($connE)
						. "\n  SQL: " . $sqlE . "\n");
				} elseif (mysqli_num_rows($qryE) == 0) {
					mysqli_free_result($qryE);
				} else {
					$nomgr = false;
					$rowE = mysqli_fetch_assoc($qryE);
					extract($rowE);
					mysqli_free_result($qryE);
					$mgr_name = trim($mgr_first . " " . $mgr_middle);
					$mgr_name = trim($mgr_name . " " . $mgr_last);
					if ($mgr_gen > '') $mgr_name .= ", " . $mgr_gen;
				}
				mysqli_close($connE);
			}
			if ($ca_assistant > 0) {
				$connE = ConnectDB();
				$sqlE = "SELECT user_first AS asst_first, user_middle AS asst_middle, "
					.	"user_last AS asst_last, user_gen AS asst_gen, user_phone_pri AS asst_phone, "
					.	"user_email AS asst_email "
					.	"FROM users WHERE user_id = " . $ca_assistant;
				$qryE = mysqli_query($connE, $sqlE);
				if (!$qryE) {
					trigger_error("IncludeEmails: Failed when retrieving assistant info for "
						. "Welcome email:\n  Err: " . mysqli_error($connE)
						. "\n  SQL: " . $sqlE . "\n");
				} elseif (mysqli_num_rows($qryE) == 0) {
					mysqli_free_result($qryE);
				} else {
					$nomgr = false;
					$rowE = mysqli_fetch_assoc($qryE);
					extract($rowE);
					mysqli_free_result($qryE);
					$asst_name = trim($asst_first . " " . $asst_middle);
					$asst_name = trim($asst_name . " " . $asst_last);
					if ($asst_gen > '') $asst_name .= ", " . $asst_gen;
				}
				mysqli_close($connE);
			}

			$body .= $dearname . '<br><br>';
			$body .= "On behalf of " . $ca_name . ", we'd like to welcome you to your new home! "
				.	"Attached you will find important association documents that you should review "
				.	"as soon as possible.<br><br>";
				
			if ($ord_cam == 12) {	// special for CMI
				$body .= "We are currently processing the closing paperwork received by the Title company. Once "
				. "the ownership has been updated in our system you will receive a follow-up Welcome with information "
				. "about your account number and how to access a Web Portal where owners can view their account "
				. "balance, download HOA documents, and communicate with CMI and the HOA.<br><br>"

				. "The Web Portal will also have a link to our payment processor ClickPay ("
				. '<a href="https://login.clickpay.com/cmi">https://login.clickpay.com/cmi</a>) '
				. "where you can register as a new user. Once you have your account number you will be able to "
				. "link it to your ClickPay profile to make electronic payments with a bank account or "
				. "credit/debit card, including setting up automatic payments.<br><br>"

				. "To learn more about CMI, the community management firm retained by your homeowners??? association???s "
				. "board of directors, please visit "
				. '<a href="https://www.communitymgt.com/">https://www.communitymgt.com/</a> '
				. "for useful information and additional support.<br><br>"

				. "Should you have any questions regarding these documents or our website, please contact";
				if ($nomgr) {
					$body .= " us at <b>" . $cam_phone_main . "</b>.<br>";
				} else {
					$body .= ' your association manager:<p style="margin-top:5px; margin-left:20px">' . $mgr_name . '<br>Phone:&emsp;'
					. $mgr_phone . '<br>Email:&emsp;<a href="mailto: cmi@communitymgt.com">cmi@communitymgt.com</a></p>';
				}
				$body .= "Thank you,<br><b>Community Management, Inc.</b><br>";

			} else {		
				$body .= "Should you have any questions regarding these documents, please contact";
				if ($nomgr) {
					$body .= " us at <b>" . $cam_phone_main . "</b>.<br>";
				} else {
					$body .= ' your association manager:'
					. '<p style="margin-top:5px; margin-left:20px">' . $mgr_name . '<br>Phone:&emsp;'
					. $mgr_phone . '<br>Email:&emsp;<a href="mailto: ' . $mgr_email . '">' . $mgr_email . '</a></p>'
					. 'Thank you,<br><b>' . $cam_name . '</b><br>';
				}
			}
			$body .= '<p style="font-size:80%">' . $ord_number . '</p>';
			break;

		default:
			return "Invalid email type in body switch: " . $type;
			break;
	}

	if ($type == "Reg") {
		// Make Plain Text
		$txt = "For technical support for the web site, please call our support message line at "
			 . "(877) 278-5188 or email us at support@resaledocpro.com.\n\n";

		$body .= wordwrap($txt, 70);
		$body .= "Thank you,\nEscrowConnect Customer Service\n\n\n";
		$txt = "This email was automatically generated " . date('D, M j, Y g:i a T', time()) . " by ResaleDocPro.\n";
		$body .= wordwrap($txt, 70);

	} else {
		if ($type == "Ack") {
			$body .= 'Should you have questions regarding your order or with the information provided '
				   . 'as part of the order, please contact:';

		} elseif ($type == "BadByr") {
			if ($reason == "CMG") {
				$s = "Bounced Buyer Email Reply - Order " . $ord_number;
				$s = str_replace(" ", "%20", $s);
				$body .= 'Should you have questions, please contact '
				. '<a href="mailto:support@resaledocpro.com?subject=' . $s . '">Tech Support</a>.';
			}
				
		} elseif ($type == "Cgs") {
			$body .= 'If you did not authorize these additional charges please immediately contact:';

		} elseif ($type == "Cnl") {
			$body .= 'If this order should <b><i>not</i></b> have been cancelled, '
					. 'or if you have questions, please contact:';

		} elseif ($type == "Frm" || $type == "Wel") {
			// no text added

		} elseif ($type == "Hold") {
			$body .= '<br>If you have questions or can help with the problem or missing information, '
				   . 'please reply to this email immediately.';

		} elseif ($type == "Ins" || $type == "Ref" || $type == "Rel") {
			$body .= "Should you have any questions, please contact:";

		} elseif ($type != 'Pwd' && $type != "Usr" && $type != "Void"
			&& $type != "Byr" && $type != "BadCC") {
			$body .= 'Should you have questions regarding the information in the report, '
				. 'please contact:';
		}

		if ($type != "Pwd" && $type != "Usr" && $type != "Frm" && $type != "Wel"
		 && $type != "Void" && $type != "Hold" && $type != "BadCC" && $type != "Byr" && $type != "BadByr") {
			$body .= '<p style="margin-left:40px; margin-top:4px; margin-bottom:0px">'
				.	 $cam_primary_name . '<br>'
				.	 $cam_name . '<br>';
			if ($type == 'Esc') {
				$body .= $cam_addr . '<br>'
					   . $cam_city . ', ' . $cam_state . '  ' . $cam_zip . '<br>';
			}
			$body  .= $cam_primary_phone . '<br>'
				.	 '<a href="mailto:' . $cam_primary_email . '">'. $cam_primary_email . '</a><br>'
				.	 '</p>';
		}

		if ($type != "Void") $body .= '<br>';

		if ($type == "Byr") {
			$body .= 'For assistance with downloading, please call '
				   . 'our Tech Support voice message line '
				   . 'at (877) 278-5188 or email us at '
				   . '<a href="mailto:support@resaledocpro.com">'
				   . 'support@resaledocpro.com</a>.<br>';

		} elseif ($type == "Del") {
			if ($del_attch == "N") {
				$body .= 'For assistance with downloading your order or for technical support '
					   . 'for our web site, please call our Tech Support voice message line '
					   . 'at (877) 278-5188 or email us at '
					   . '<a href="mailto:support@resaledocpro.com">'
					   . 'support@resaledocpro.com</a>.<br>';
			} else {
				$body .= 'For technical support for our web site, please call '
					   . 'our Tech Support voice message line at (877) 278-5188 '
					   . 'or email us at <a href="mailto:support@resaledocpro.com">'
					   . 'support@resaledocpro.com</a>.<br>';
			}
		} elseif ($type == "Rdy") {
			if ($ord_fee_balance_due > 0 && $ord_payment_method != "At Closing") {
				$body .=  "For technical support for our web site, please call our Tech "
						. "Support voice message line at (877) 278-5188 or email us at "
						. '<a href="mailto:support@resaledocpro.com">'
						. 'support@resaledocpro.com</a>.<br>';
			}
		} elseif ($type != "Cnl" && $type != "Hold" && $type != "BadCC" && $type != "Frm"
			  && $type != "Wel" && $type != "Void" && $type != "BadByr") {
			$body  .= "For technical support for our web site, please call our Tech Support "
					. "voice message line at (877) 278-5188 or email us at "
					. '<a href="mailto:support@resaledocpro.com">'
					. 'support@resaledocpro.com</a>.<br>';
		}

		if ($type == "Wel") {
			// done above
		} else {
			$body .= '<br>Thank you,<br><br>';
			$body .= '<span style="color:#3300CC; font-weight:bold">ResaleDocPro Customer Service</span><br>';
		}

		$sendtime = date('D, M j, Y g:i a T', time());
		$body .= '<p style="font-size:87%; text-align:center; margin-top:20px">'
			.	'This is an automated email generated ' . $sendtime . ' by ResaleDocPro.</p>';

		$body .= ' <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>
</html>';
		
	} // end of type != Reg

	// If client is in "Credit Card Test" mode or request is by the Training System,
	//	modify the subj line and clear non-ResaleDocPro email addresses.
	if ($cam_cc_mode == "Test") {
		$subj = "Test - " . $subj;

		// clear all email arrays.
		$to = array();
		$cc = array();
		$bcc = array();
		// add back only support
		$to["support@resaledocpro.com"] = "Tech Support";
	}

	// Prepare From: and ReplyTo addresses.
	// NOTE! If To: and ReplyTo: are the same, email will NOT be delivered.
	if ($sqlType == "User") {
		$replyTo = array("support@resaledocpro.com" => "Tech Support");
		$sentBy = array("emails@resaledocpro.com" => "ResaleDocPro");

	} elseif ($type == "Hold") {
		$replyTo = array(
			$cam_primary_email => $cam_primary_name,
			"support@resaledocpro.com" => "Tech Support"
		);
		$sentBy = array("emails@resaledocpro.com" => "ResaleDocPro");

	} elseif ($type == "Wel") {
		$replyTo = array($cam_primary_email => $cam_primary_name);
		$sentBy = array("emails@resaledocpro.com" => "ResaleDocPro");	
		
	} else {
		$replyTo = array(
			$cam_primary_email => $cam_alias,
			"support@resaledocpro.com" => "Tech Support"
		);
		$sentBy = array("emails@resaledocpro.com" => "ResaleDocPro");
	}

	// ReturnTo:
	// Return to cannot be to an individual, so we don't use.

	// Importance/Priority.
	$mailPriority = 3;
	if ($type == "Ack" || $type == "Del" || $type == "Rdy" || $type == "Frm" || $type == "Byr") {
		if ($ord_rush == "Y" || $ord_status == "Payment") $mailPriority = 1;
	}
	if ($type == "BadByr") $mailPriority = 1;
	
	// Body Type
	if ($type == "Reg")	$bodyType = "text/plain";
	else $bodyType = "text/html";

/*
	For error trapping:
	if (isset($_SESSION['sn_user_id']) && $_SESSION['sn_user_id'] == 3) {
		$txt = $type . " Email parameters:\n";
		$txt .= "  To:" . print_r($to, true) . "\n";
		$txt .= "  Cc:" . print_r($cc, true) . "\n";
		$txt .= "  From:" . print_r($sentBy, true) . "\n";
		$txt .= "  ReplyTo" . print_r($replyTo, true) . "\n";
		$txt .= "  Pri:" . $mailPriority	. "\n";
		$txt .= "  Subject:" . $subj . "\n\n";
		$txt .= $body . "\n";
		$myfile = $siteroot . "/software/temp/" . $type . " Email.log";
		if (is_file($myfile)) unlink($myfile);
		$f = fopen($myfile, "w");
		fwrite($f, $txt);
		fclose($f);
	} */

//die("Emails: " . print_r($to, true) . '<br>Attachments: ' . print_r($attachments, true));

/*  PHPMailerPro LOGIC */
	// Create the message
//	$mail = new PHPMailerPro();
	$mailer = new PHPMailerPro();

	$mailer -> SetSender(['escrowservices@cwdgroup.com' => "CWD Resales"]);
	$mailer -> smtpHost = "mail.cwdgroup.com";
	$mailer -> SetSMTPAccount( [ "escrowservices@cwdgroup.com" => "M!398323230758ob" ] );

	foreach ($to as $eaddr => $ename) {
		$mailer -> AddRecipient( [$eaddr => $ename] );
	}
	foreach ($cc as $eaddr => $ename) {
		$mailer -> AddCC( [$eaddr => $ename] );
	}
	foreach ($bcc as $eaddr => $ename) {
		$mailer -> AddBCC( [$eaddr => $ename] );
	}
	foreach ($replyTo as $eaddr => $ename) {
		$mailer -> AddReplyTo( [$eaddr => $ename] );
	}
	
	$mailer -> subject = $subj;
	
	$mailer -> messageHTML = $body;
	
	$mailer -> Set("X-Priority", $mailPriority);

/*
	// Attachments.
	if ($type == "Frm" || $type == "Wel") {
		foreach($attachments as $filepath => $name) {
			$message->attach(
			  Swift_Attachment::fromPath($filepath, "application/pdf")->setFilename($name)
			);
		}

	} elseif (($type == "Del" || $type == "Byr") && $del_attch != "N") {

		// Create a copy of the attachments array and fix any duplicate file names.
		// Only affects name.  Creates "Doc(1)", "Doc(2)", etc.
		// This prevents one attachment from overwriting a subsequent one.

		$files = $attachments;
		foreach($files as $key => $value) {
			$ary = array_keys($files, $value);
			$x = count($ary);
			if ($x > 1) {
				$y = 1;
				foreach($attachments as $key2 => $value2) {
					if ($value2 == $value) {
						$attachments[$key2] = $value2 . "(" . $y . ")";
						$y++;
					}
				}
			}
		}
		unset($files);

		foreach($attachments as $filepath => $name) {
			$ext = strtolower(substr(strrchr($filepath,'.'),1));

			if ($ext == "pdf")							$mimetype = "application/pdf";
			elseif ($ext == "zip")						$mimetype = "application/zip";
			elseif ($ext == "txt")						$mimetype = "text/plain";
			elseif ($ext == "png")						$mimetype = "image/png";
			elseif ($ext == "gif")						$mimetype = "image/gif";
			elseif ($ext == "jpg" || $ext == "jpeg")	$mimetype = "image/jpeg";
			elseif ($ext == "tif" || $ext == "tiff")	$mimetype = "image/tiff";
			elseif ($ext == "doc" || $ext == "docx")	$mimetype = "application/vnd.ms-word.document";
			elseif ($ext == "xls" || $ext == "xlsx")	$mimetype = "application/vnd.ms-excel";
			else 										$mimetype = "application/octet-stream";

			$message->AddAattachment ( $file, $name, "utf-8", $mimetype );
		}
	} // end of delivery with attachments.
*/
/**
 * Setup the transport and mailer
 */
// OFFICE 365
//	$transport = new Swift_SmtpTransport('smtp.office365.com',587);
//	$transport
//	->setAuthMode('LOGIN')
//	->setEncryption('tls')
//	->setUsername('bruce@springthorpe.org')
//	->setPassword('BuzzingBee!123');
	
trigger_error("Testing beginning of emails.");

	// send the message
	$msgsent = false;
	$emailErr = '';
	try {
		$msgsent = $mailer->Send();
	} catch (Exception $e) {
		trigger_error('Email send failed: ' . $e->getMessage() . " Trying again...");
		try {
			$msgsent = $mailer->Send();
		} catch (Exception $e) {
			trigger_error('Second email attempt failed: ' . $e->getMessage());
			$emailErr = $e->getMessage();
		}
	}

	// Cleanup - remove the extracted files and folder.
	if ($type == "Del" && $del_attch != "N") {
		if (!KillTempFolder($temppathF . "/")) {
			trigger_error("Include Emails: Could not remove temp folder " . $temppathF
				. '/ for order ' . $ord_number);
		}
	}

	// Update the emails table.
	$toStr = '';
	foreach ($to as $key => $value) {
		$toStr .= ";" . $key;
	}
	$toStr = substr($toStr, 1, 127);
	$toStr = trim($toStr, ";");

	$ccStr = '';
	foreach ($cc as $key => $value) {
		$ccStr .= ";" . $key;
	}
	if ($ccStr > '') {
		$ccStr = substr($ccStr, 1, 255);
		$ccStr = trim($ccStr, ";");
	}

	if ($msgsent) {
		$success = "Y";
	} else {
		$success = "N";
	}

	$connE = ConnectDB();
	$sqlE = 'UPDATE emails SET '
		. 'email_success = "' . $success . '", '
		. 'email_to = "' . $toStr . '", '
		. 'email_cc = "' . $ccStr . '" '
		. 'WHERE email_id = ' . $emailKey;
	$qryE = mysqli_query($connE, $sqlE);
	if (!$qryE) {
		if ($success == "Y") {
			$err = "The " . $type . " email for order ID " . $ord_id
				. " was sent but we could not update the email record with the success flag or "
				. "the email addresses. The email addresses will "
				. "not show in the order history.";
			$txt = $err . "\n  Err: " . mysqli_error($connE) . "\n  SQL: " . $sqlE . "\n";
 			trigger_error($txt);
		} else {
			$err = "Include Emails: The " . $type . " email for order ID " . $ord_id . " failed. "
				. "The email routine returned '" . $emailErr . "'  "
			 	. "We could not update the email table with the success flag or the email addresses. ";
			if ($type == "Del") {
				$err .= "No history record was written. ";
			} elseif ($type == "Ins" || $type == "Pwd" || $type == "Reg" || $type == "Usr") {
				// don't add any text.
			} else {
				$err .= "We did not update the history record with the email info. ";
			}
			$err .= "The query error was: " . mysqli_error($connE) . "  SQL was: " . $sqlE;
			trigger_error($err);
			mysqli_close($connE);
			return $err;
		}
 	}

	if ($type == "Del" || $type == "Byr") {
		// ADD a history record
		if (!$reason > '') return "Missing delivery method.";

		$histInfo = explode("|", $reason);
		$histAction = $histInfo[0];
		$histNote = $histInfo[1];

		if ($success == "N") {
			$emailKey = -1;
			if ($histNote > '') $histNote .= "<br>";
			$histNote .= "(Email failed.)";
		}

		$sqlE = "INSERT INTO orders_history ( hist_ord_id, hist_time, hist_user, hist_action, "
			.	"hist_note, hist_email_id ) "
			.	"VALUES ( " . $ord_id . ", '" . $emailTime . "', '" . $un . "', "
			.	'"' . $histAction . '", "' . $histNote . '", ' . $emailKey . ' )';
		$qryE = mysqli_query($connE, $sqlE);
		if (!$qryE) {
			if ($success == "Y") {
				$err = "Include Emails: We could not add the history record for the delivery of order "
					.	"ID " . $ord_id . ". This delivery will not show in the order's history. You "
					.	"can view the email by clicking 'Order Emails' on the Order Info page.  "
					.	"Error was: " . mysqli_error($connE) . "  SQL: " . $sqlE;
			} else {
				$err = "The delivery email failed. The message returned was '" . $emailErr . "' "
					.  "Also, we could not add the history record for the failure.  The order ID was "
					.  $ord_id . ". Error: " . mysqli_error($connE) . ". SQL: " . $sqlE;
				trigger_error($err);
				mysqli_close($connE);
				return $err;
			}
		}

	} elseif ($hist_id > 0) {
		// UPDATE the history record. (Applies only to other non-user emails.)
		$sqlE = 'UPDATE orders_history SET ';
		if ($msgsent) {
			$sqlE .= 'hist_email_id = ' . $emailKey;
		} else {
			$sqlE .= "hist_email_id = -1, hist_note = '(Email Failed)'";
		}
		$sqlE .= ' WHERE hist_id = ' . $hist_id;

		$qryE = mysqli_query($connE, $sqlE);
		if (!$qryE) {
			if ($success == "Y") {
				$err = "Include Emails: We could not update the history record with the email's "
					.	"information. You "
					.	"can view the email by clicking 'Order Emails' on the Order Info page.";
			} else {
				$err = "The email failed. The message returned was '" . $emailErr . "'.";
				$txt = $err . " The order ID was "
					.  $ord_id . ". Error: " . mysqli_error($connE) . ". SQL: " . $sqlE;
				trigger_error($txt);
				mysqli_close($connE);
				return $err;
			}
		}
	}

/*
	Per Vivian, record and keep.
	// Remove the emails record for Frm emails.
	if ($type == "Frm") {
		$sqlE = "DELETE FROM emails WHERE email_id = " . $emailKey;
		$qryE = mysqli_query($connE, $sqlE);
	}
*/

	if (!$msgsent) {
		trigger_error('Email send failed. Email ID was ' . $emailKey
			. ". The email routine returned '" . $emailErr . "'");
		mysqli_close($connE);
		return("Email failed. The email routine returned '" . $emailErr . "'");
	}

/*
	Per Vivian, record and keep.
	// Frm emails are not saved to the server.
	if ($type == "Frm") {
		return "Success!";
	}
*/
	// Remove link to html doc.
	$body = str_replace($viewstr, '', $body);
	// remove old body tag.
	$body = str_replace('<body>
<div class="container">', '', $body);

	// Add To: and Cc: at top.
	$txt = '<body>
<div class="container"><p style="font-size:75%">Email sent by ResaleDocPro ' . $sendtime . '<br>'
		 . "To:&nbsp;" . $toStr;
	$txt .= '<br>Cc:&nbsp;' . $ccStr;
	$txt .= "<br>Subject:&nbsp;" . $subj;
	$txt .= "</p><br>";
	$body = $txt . $body;

	// Add HTML header to body.
	$hd =	'<!DOCTYPE HTML> '
		.	'<head>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1">
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">


 '
		.	'<meta http-equiv="Content-Type" content="text/html; charset=utf-8" /> '
		.	'<title>Email From ResaleDocPro</title> '
		.	'</head>';

	$body = $hd . $body;

	// Write the HTML to a file.
	$emailfile = '' . $emailKey;
	if ($type == 'Ack' && $reason == "info") $emailtype = "Info";
	else $emailtype = $type;
	$emailfile = $emailtype . str_pad($emailfile, 8, "0", STR_PAD_LEFT) . ".html";

	// NOTE!  THE DOUBLE-BACKSLASH MUST BE USED.  YOU CANNOT USE 'D:/WWWRoot/...'
	// User emails go to /emails/ folder. Order emails go to adi/clients/[cam_code]/[ca]/emails.
	if ($type == 'Usr' || $type == 'Pwd') {
		$emailfolder = $siteroot2 . '\\adi\\emails';
	} else {
		$emailfolder = $siteroot2 . '\\adi\\clients\\' . $cam_code . '\\' . $ord_ca . '\\emails';
	}
	if (!is_dir($emailfolder)) mkdir($emailfolder);
	if (!is_dir($emailfolder)) {
		mysqli_close($connE);
		return "Email sent but unable to create copy folder.";
	}
	
	$fh = fopen($emailfolder . '\\' . $emailfile, 'w');
	if ($fh) {
		fwrite($fh, $body);
		fclose($fh);
//			if (!is_file($emailfile)) echo "No email file created!<br>";
		clearstatcache(true);
		$sqlE = 'UPDATE emails SET email_file = "' . str_replace('\\', '/', $emailfolder . '\\' . $emailfile) . '" '
			. 'WHERE email_id = ' . $emailKey;
		$qryE = mysqli_query($connE, $sqlE);
		if (!$qry) {
			mysqli_close($connE);
			return "Email sent but could not add path to emails table.";
		} else {
			mysqli_close($connE);
			return "Success!";
		}
	} else {
		clearstatcache(true);
		mysqli_close($connE);
		return "Email sent, but could not save copy to server.";
	}


}

/*
	To test an email:
	1. Remove comments from code below.
	2. Log into ResaleDocPro.
	3. In the address bar, type:
		www.[test or live].com/software/adiIncludeEmails.php?type=[type]&id=[rec]
		Optional params are &reason=[reason]&addrs=[addrs]&voided=[Y/N]
	4. A param of "oid=" may be used to pass the order ID for testing.
	5. Be sure to restore comments after testing.
*/

SessionSet(false, "adiIncludeEmails");
global $emailoid;
$id = '';
$emailoid = '';
$reason = '';
$addrs = '';
$voided = '';

trigger_error("Testing email:<br>");

if (isset($_GET['type'])) $type = $_GET['type'];
else die("No type.");

if (isset($_GET['oid'])) $id = $_GET['oid'];
elseif (isset($_GET['id'])) $id	= $_GET['id'];
else die("No id.");

if (isset($_GET['reason']))	$reason = $_GET['reason'];
if (isset($_GET['addrs']))	$addrs = $_GET['addrs'];
if (isset($_GET['voided']))	$voided = $_GET['voided'];

trigger_error("Type is " . $type . "  ID is " . $id);

$txt = SendEmail($type, $id, $reason, $addrs, $voided);
echo "<br>SendEmail returned " . $txt . '<br>';

?>