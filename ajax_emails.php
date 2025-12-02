<?php
session_start();

require_once 'adiInclude.php';

// require_once 'Swift-4.2.2/lib/swift_required.php';
require_once 'swiftmailer-5.x/lib/swift_required.php';

if (!isset($_SESSION['sn_active'])) die("Unauthorized access.");

/*
	Ajax routine created from adiIncludeEmails.php.  Attempting to speed up
	creation of emails and reduce connection problems.

	NOTE: This page not being used as of 03/22/2017.
	THIS MAY NOT BE TRUE. FURTHER RESEARCH REQUIRED.

	2024-08-08 - Replaced all ADI emails with new ones.
    2021-11-10 - Ray added PHP vars $siteURL and $softURL. Changes marked like // RAY-URLS 2021-11-10


NOTE!! Paths to attachments MUST use the "\\" path separators or mailer will throw an error!

EMAIL TYPES:
ALL EXCEPT Del, Ins, Pwd, Reg and Usr require the orders_history record ID.

  Order Emails:
	Ack		Acknowledgement:	After new order is entered.  Contains receipt.
								Reason = info results in a very slightly different email.

	Cgs		Charges Change		When change of order options will result in a charge different from
								what the customer was originally told.

	Cnl		Cancel Order		After cancelling an order.  If already paid, include refund info.
	Del		Delivery:			Sent upon order delivery. (Emailed, Shipped, or Picked Up)
								ID PASSED IS THE deliveries RECORD! History record is
								added here versus being added in advance of calling this
								function.  Action and Note for history come from bar-delimited
								text passed in param reason.

	Frm		Send lender form	Email is generated when a new order with a manual lender form is
								is paid.  Goes to vivian@resaledocpro.com with the blank
								manual form attached.
								ID PASSED IS THE ORDER ID!

	Info	(Same as Ack)		Sent by Order Info page.
								Type is changed to 'Ack' after history data is retrieved.

	Pmt		Payment Received:	Sent when payment is applied.

	Rdy		Pickup Notice:		Sent when Office Pickup order is ready.

	Ref		Refund Sent:		Sent after management's refund check has been entered.

	Hold	Put on hold:		Requires last parameter, "reason".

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

	For Download email link, use ?delID= . delID

	For link in any orders email, use ?id= . ordID

	When process is started, a new record is inserted into table "emails" and its ID is retrieved.
	Upon completion, that record is updated and, normally, the order_history record is updated.
	A file containing the HTML of the email is written to folder "Emails".

*/

function SendEmail($type='', $id=0, $reason='', $addrs="")
{
	// reason is used for holds, changes, cancellations.
	// 2013-07-23 - Now also used for "additional" payment.

	global $err, $siteroot, $siteroot2, $siteURL, $softURL; // RAY-URLS 2021-11-10

	$thissite = $siteURL; // RAY-URLS 2021-11-10

	if (!$type > '') 						return "Missing email type.";
	if ($id < 1)    						return "Invalid email record ID.";

	if ($type == "Esc" || $type == "Rem") return "ajax_emails does not process type '" . $type . "'.";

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

	$sqlE = 'INSERT INTO emails ( email_type, email_rec, email_time, email_success, email_by ) '
			. 'VALUES ( ';

	if ($type == 'Ack' && $reason == "info") {
		$sqlE .= '"Info", ';
	} else {
		$sqlE .= '"' . $type . '", ';
	}

	$sqlE .= $id . ", "
			. "'" . $emailTime . "', "
			. '"N", '
			. $emailUser . ' )';
	$qryE = mysqli_query($connE, $sqlE);
	if (!$qryE) {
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
	$bccStr = '';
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
		$sqlE  = "SELECT ca7.ca_id, users.user_id, users.user_first, users.user_middle, users.user_last, users.user_gen, "
			   . "users.user_email, users.user_nickname, "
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
		if ($type == "Del") {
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

		} elseif ($type == "Frm") {
			// $id already contains the order ID.

		} else {
			// Get the order ID from the history record.
			$sqlE  = "SELECT * FROM orders_history WHERE hist_id = " . $id;
			$qryE  = mysqli_query($connE, $sqlE);
			if (!$qryE) {
				mysqli_close($connE);
				return "Could not retrieve order history record for hist_id " . $id;
			} elseif (mysqli_num_rows($qryE) == 0) {
				mysqli_free_result($qryE);
				mysqli_close($connE);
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
			mysqli_close($connE);
			return "Could not retrieve order info for ord_id " . $id;
		}
		if (mysqli_num_rows($qryE) == 0) {
			mysqli_free_result($qryE);
			mysqli_close($connE);
			return "No order record with ord_id " . $id;
		}
		$aryData = mysqli_fetch_assoc($qryE);
		extract ($aryData);
		mysqli_free_result($qryE);

		if (stripos($siteroot, "Test") !== false || stripos($siteroot, 'adinew') !== false)
			$cam_cc_mode = "Test";
	} // end of data retrieval.

	// Update the email record.  This update is not mandatory, so failure doesn't matter.
	if ($sqlType == "Order") {
		$sqlE = "UPDATE emails SET email_order = " . $ord_id . " WHERE email_id = " . $emailKey;
	} else {
		$sqlE = "UPDATE emails SET email_user = " . $user_id . " WHERE email_id = " . $emailKey;
	}
	$qryE = mysqli_query($connE, $sqlE);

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
		$ary = explode(";", $addrs);
		foreach ($ary as $txt) {
			$to[$txt] = '';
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
			$cc[$cam_primary_email] = $cam_primary_name;
		} else {
			if (isset($_SESSION['sn_user_old_email']) && $_SESSION['sn_user_old_email'] > '') {
			// This will have a value if the email address was changed.
				$cc[$_SESSION['sn_user_old_email']] = "(Previous email address.)";
			}
		}

	} elseif ($type == "Frm") {
		$to = array("vivian@resaledocpro.com" => "Vivian Walker");
		$cc = array();
		$cc = array("bruce@resaledocpro.com" => "Bruce Springthorpe");

	} elseif ($type == "Wel") {
		if ($ord_buyer_email > '') $to[$ord_buyer_email] = $ord_buyer_name;
		else return "No buyer email for Welcome package.";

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
					$cc[$rowE[0]] = $nm;
				}
			} // end of id > 0
		} // end of foreach
		mysqli_close($connE);

	} else {

		if (strlen($ord_rqstr_email) == 0) {
			return "Missing requestor email.";
		}
		$ord_payor_email = strtolower(trim($ord_payor_email));
		$ord_rqstr_email = strtolower(trim($ord_rqstr_email));
		$ord_ship_email  = strtolower(trim($ord_ship_email));
		$ord_addl_emails = strtolower(trim($ord_addl_emails));

		// For all types except Del, CC: are handled the same.
		if ($type != "Del" && strlen($ord_addl_emails) > 0) {
			$items = explode(";", $ord_addl_emails);
			foreach ($items as $emailaddress) {
				$emailaddress = trim($emailaddress);
				if (strlen($emailaddress) > 0) {
					$cc[$emailaddress] = '';
				}
			}
		}

		if ($type == "Ack" || $type == "Cnl") {
			$to[$ord_rqstr_email] = $ord_rqstr_name;
			if (strlen($ord_ship_email) > 0) 	$cc[$ord_ship_email] = $ord_ship_name;
			if (strlen($ord_payor_email) > 0)	$cc[$ord_payor_email] = $ord_payor_name;

			if ($type == "Ack") {
				if ($cam_order_email_cc == "A" || ($cam_order_email_cc == "R" && $ord_rush == "Y")) {
					$cc[$cam_primary_email] = $cam_primary_name;
				}
			} else {
				$cc[$cam_primary_email] = $cam_primary_name; // cam always emailed on cancellation.
			}

		} elseif ($type == "Del") {
			if (strlen($del_to) == 0) {
				return "No deliver to email address.";

			} else {
				$items = explode(";", $del_to);
				foreach ($items as $name) {
					$name = trim($name);
					if ($name > '') $to[$name] = '';
				}

				if (strlen($del_cc) > 0) {
					$items = explode(";", $del_cc);
					foreach ($items as $name) {
						$name = trim($name);
						if ($name > '') $cc[$name] = '';
					}
				}
			}

		} elseif ($type == "Rdy") {
			if (strlen($ord_ship_email) > 0) {
				$to[$ord_ship_email] = $ord_ship_name;
				if (strlen($ord_rqstr_email) > 0) $cc[$ord_rqstr_email] = $ord_rqstr_name;
			} elseif (strlen($ord_rqstr_email) > 0) {
				$to[$ord_rqstr_email] = $ord_rqstr_name;
			}

		} elseif ($type == "Pmt" || $type == "Ref" || $type == "Cgs") {
			if (strlen($ord_payor_email) > 0) {
				$to[$ord_payor_email] = $ord_payor_name;
				if (strlen($ord_rqstr_email) > 0) $cc[$ord_rqstr_email] = $ord_rqstr_name;
			} elseif (strlen($ord_rqstr_email) > 0) {
				$to[$ord_rqstr_email] = $ord_rqstr_name;
			}
			if ($type == "Pmt") {
				if ($cam_order_email_cc == "A" || ($ord_rush == "Y" && $cam_order_email_cc == "R")) {
					$cc[$cam_primary_email] = $cam_primary_name;
				}
			}

		} elseif ($type == "Hold") {
			if (strlen($ord_rqstr_email) > 0) {
				$to[$ord_rqstr_email] = $ord_rqstr_name;
				if (strlen($ord_ship_email) > 0) $cc[$ord_ship_email] = $ord_ship_name;
			} elseif (strlen($ord_ship_email) > 0) {
				$to[$ord_ship_email] = $ord_ship_name;
			}

		} else {
			return "Invalid email type when loading email addresses: " . $type;
		}

		if (count($to) == 0) {
			return "No 'To:' email address available.";
		}
	}

	// Remove any "to" email address from the "cc" addresses:
	foreach($to as $em => $nm) {
		if (array_key_exists($em, $cc)) unset($cc[$em]);
	}

	// Limit to only one of each unique email address.  Must be done this way because
	// there may or may not be a value associated with the email (key) and
	// array_unique will drop key if multiple values are blank.

	$aryKeys = array_keys($to);
	$aryNew = array();
	foreach ($aryKeys as $key) {
		$aryNew[$key] = $to[$key];
	}
	$to = $aryNew;

	$aryKeys = array_keys($cc);
	$aryNew = array();
	foreach ($aryKeys as $key) {
		$aryNew[$key] = $cc[$key];
	}
	$cc = $aryNew;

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
	$tolist = substr($tolist, 1);

	foreach ($cc as $idx => $nm) {
		$cclist .= ";" . $idx;
	}
	if (strlen($cclist) > 0) $cclist = substr($cclist, 1);

	$connE = ConnectDB();
	$sqlE = 'UPDATE emails SET email_to = "' . $tolist . '", email_cc = "' . $cclist . '" '
		.	"WHERE email_id = " . $emailKey;
	$qryE = mysqli_query($connE, $sqlE);

	$_SESSION['sn_email_to'] = $tolist;
	if ($cclist > '') $_SESSION['sn_email_to'] .= $cclist;

// Build components for body.

	// If this is a delivery, create HTML table containing document information.
	if ($type == "Del") {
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
		$deliveryTime = $row[0];
		mysqli_free_result($qryE);

		if (GoodDate($deliveryTime)) {
			$deliveryTime = date('M j, Y', strtotime($deliveryTime . " + " . $prod_download_days . " days"));
			$deliveryTime = "before " . $deliveryTime;
		} else {
			mysqli_close($connE);
			return "Invalid date returned for first/last delivery of order.";;
		}

		// Create the HTML table.
		$docstbl = '<table style="border-style:none; border-spacing:0px">';

/*
	12-18-2012: Code changed to use zip file instead of doc array.
	04-26-2015: Changed again to test $del_attch and modify accordingly.
*/
		// Build the paths and file names.
		$zipspathF = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/zips";
		$temppathF = $siteroot . "/temp/" . str_pad('' . $_SESSION['sn_user_id'], 6, "0", STR_PAD_LEFT);
		$formpathF = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/forms";
		$rptspathS = "../clients/" . $cam_code . "/" . $ord_ca . "/reports";
		$formpathS = "../clients/" . $cam_code . "/" . $ord_ca . "/forms";
		$zipspathS = "../clients/" . $cam_code . "/" . $ord_ca . "/zips";
		$temppathS = "../temp/" . str_pad('' . $_SESSION['sn_user_id'], 6, "0", STR_PAD_LEFT);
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
	"N" No attachment. Send email with download link.
	"Z" Send email with .zip file as attachment.
	"A" Send email with individual files as separate attachments.
	"Y" Send email with ONLY report attached.
*/
		if ($del_attch == "Y" && count($aryFiles) == 1) {
			// don't add the list.
		} else {
			// add the heading row.
			$docstbl .= '<tr><th style="text-align:left; padding-left:5px; padding-right:20px; padding-bottom:5px">'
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
					  . $docstotal . ' Total documents';
			if ($del_attch == "A") $docstbl .= " attached.";
			else $docstbl .= ' for this order.</th>';

			$docstbl .= '<th style="text-align:right; padding-top:5px; padding-right:5px">';
			if ($docssize >= 1024) {
				$docstbl .= number_format(round($docssize / 1024, 1), 1) . '&nbsp;Meg';
			} else {
				$docstbl .= number_format($docssize, 1) . '&nbsp;kb';
			}
			$docstbl .= '</th><th>&nbsp;</th></tr>';

			if ($del_attch == "A") {
				$docstbl .= '<tr><th colspan="3" style="padding-top:12px">';
				$docstbl .= "If the attachments were removed by your mail server, you can download "
						.	"your order by clicking "
						.	'<a href="' . $thissite . '/software/adiDownloadOrder.php?delID='
						.	$del_id . '" target="_blank">here</a>.'
						.	'</th></tr>';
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

	}  // End of Del data.

	// If order-related, build order and charge details.
	if ($type == "Usr" || $type == "Pwd" || $type == "Reg" || $type == "Ins") {
		// do nothing.

	} elseif ($type == "Wel") {
		// order_info is not used.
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
			return "Could not retrieve Welcome documents.";
		}
		$numdocs = mysqli_num_rows($qryE);
		if ($numdocs == 0) {
			mysqli_free_result($qryE);
			mysqli_close($connE);
			return "No Welcome documents found for CA " . $ord_ca . ".";
		}
		$attachments = array();
		$txt = '';
		while ($rowE = mysqli_fetch_assoc($qryE)) {
			extract($rowE);
			$welpath = $docspathS . $doc_file;
			$attachments[$welpath] = $doc_name . ".pdf";
		}

	} else {
		// Order info.
		// This will create HTML for a table containing the order information.
		$ordinfo = '<table>'
				 . '<tr><td style="font-size:87%; padding-top:2px"><strong>Order Number:&nbsp;</strong></td>'
				 . '<td>' . $ord_number . '</td></tr>'
				 . '<tr><td style="font-size:87%"><strong>Order Date:</strong></td><td>'
				 . date('D, M j, Y g:i a T', strtotime($ord_entered_time)) . '</td></tr>'
				 . '<tr><td style="font-size:87%"><strong>Report Type:</strong></font></td><td>' . $prod_display_name;

		// what about addendum?
		if ($ord_lender_id > -1) {
			$ordinfo .= ' w/ ';
		 	if ($ord_lender_id == 0) {
		 		$ordinfo .= $uploads_bank . " Form";
		 	} else {
		 		$ordinfo .= $lender_name . " Form";
		 	}
		}
		$ordinfo .= "</td></tr> ";

		$ordinfo .= '<tr><td colspan="2" style="height:8px"></td></tr>';

		$space = "N";
		if ($ord_escrow_num > '') {
			if ($ord_report_type == "Lender") $ordinfo .= '<tr><td style="font-size:87%"><strong>Loan Number:';
			else $ordinfo .= '<tr><td style="font-size:87%"><strong>Escrow Number:';
			$ordinfo .= '</strong></td><td>' . $ord_escrow_num . '</td></tr>';
			$space = "Y";
		}

		if (($ord_report_type == "Escrow" || $ord_report_type == "Lender")
			&& $type != 'Esc' && GoodDate($ord_closing_date)) {
			$ordinfo .= '<tr><td style="font-size:87%"><strong>Closing Date:</strong></td><td>'
				. date("M d, Y", strtotime($ord_closing_date)) . '</td></tr>';
			$space = "Y";
		}

		if (($ord_report_type == "Escrow" || $ord_report_type == "Lender") && $ord_buyer_name > '') {
			$ordinfo .= '<tr><td style="font-size:87%"><strong>Buyer(s):</strong></td><td>' . $ord_buyer_name . '</td></tr>';
			$space = "Y";
		}

		if ($space == "Y") {
			$ordinfo .= '<tr><td colspan="2" style="height:8px"></td></tr>';
		}

		$ordinfo .= '<tr><td style="font-size:87%"><strong>Association:</strong></td><td>' . $ca_name . '</td></tr>'
				 .  '<tr><td style="font-size:87%"><strong>Home Address:&nbsp;</strong></td><td>';
		$homeaddr = trim($ord_home_house . " " . $ord_home_street);
		$homeaddr = trim($homeaddr . " " . $ord_home_unit);
		$homecsz  = $ord_home_city;
		if ($ord_home_state > '' && $ord_home_state != "--")
			$homecsz .= ", " . $ord_home_state;
		$homecsz = trim($homecsz . " " . $ord_home_zip);

		if ($homeaddr > '') {
			$ordinfo .= $homeaddr . '</td></tr> <tr><td>&nbsp;</td><td>' . $homecsz . '</td></tr>';
		} else {
			$ordinfo .= "(n/a)</td></tr> ";
		}
		$ordinfo .= '<tr><td colspan="2" style="height:8px"></td></tr>'
				 .  '<tr><td style="font-size:87%"><strong>Purchased From:&nbsp;</strong></td><td>'
				 . $cam_name . '</td></tr>'
				 .  '<tr><td style="font-size:87%"><strong>Ordered By:</strong></td><td>' . $ord_rqstr_name . '</td></tr>';

		if ($ord_rqstr_company > '')
			$ordinfo .= '<tr><td>&nbsp;</td><td>' . $ord_rqstr_company . '</td></tr>';

		if ($type == "Ack" || $type == "Del") {
			if ($ord_print == "Y") {
				if (!$ord_delivered_time > '') {
					if ($ord_ship_method == "Office Pickup") $txt1 = "Hold For:";
					else $txt1 = "Ship To:";
				} else {
					if ($ord_ship_method == "Office Pickup") $txt1 = "Picked Up By:";
					else $txt1 = "Shipped To:";
				}
				if ($ord_ship_name > '') $txt2 = $ord_ship_name;
				else $txt2 = $ord_rqstr_name;
			} else {
				if (!$ord_delivered_time > '') {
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
			$ordinfo .= '<tr><td style="font-size:87%; vertical-align:top"><strong>'
				. $txt1 . '</strong></td><td style="vertical-align:top">' . $txt2 . '</td></tr>';
		}
		$ordinfo .= '</table>';

		// Build charges/payments info.
		// Again, an HTML table.
		if ($ord_fee_total == 0) {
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
				$txt = "Payments Received";
				if ($ord_ck_number > '') $txt .= " - Check #" . $ord_ck_number;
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

	} elseif ($type == "Wel") {
		if ($ord_buyer_name > '' && strpos($ord_buyer_name, " ") !== false) {
			$dearname = $ord_buyer_name;
		} else {
			$dearname = "New Homeowner";
		}

	} elseif ($type == "Cgs" || $type == "Pmt" || $type == "Ref") {
		if ($ord_payor_name > '') $dearname = $ord_payor_name;
		elseif ($user_nickname > '') $dearname = $user_nickname;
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
			else $dearname = "ADI Smart Source User";
		}

	} else {
		$dearname = "Customer";
	}

	if ($type != "Wel" && $addrs > '') {
		if (isset($_SESSION['sn_user_short_name']) && $_SESSION['sn_user_short_name'] > '') {
			$dearname = "(This email was sent via ADI by " . $_SESSION['sn_user_short_name'];
			if (isset($_SESSION['sn_user_company']) && $_SESSION['sn_user_company'] > '') {
				$dearname .= " of " . $_SESSION['sn_user_company'];
			}
			$dearname .= ".)";
		} else {
			$dearname = '';
		}
	} else {
		$dearname = "Dear " . $dearname . ":";
	}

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
			.	'This email was sent by ADI on behalf of <b>' . $cam_name
			.	'</b>, the association management firm for <b>' . $ca_name
			.	'</b>, where you are now a member.';
		$body .= '<br>&nbsp;</p>';

	} else {
		$body = '<html lang="en"><body>
<div class="container">';
		$body .= $viewstr;

		if ($type != "Ins" && $type != "Pwd" && $type != "Usr") {
			if (count($cc) > 0) {
				$body .= '<p style="background-color:#F0FFFF; font-size:87%"><br>'
					  . 'You have received this email because <strong>' . $ord_rqstr_name;

				if ($ord_rqstr_company > '') $body .= "</strong> of <strong>" . $ord_rqstr_company;

				$body .= '</strong> provided your email address when placing '
					  . 'an order with our company.&nbsp;&nbsp;';

				if ($type == "Cnl") {
					$body .= 'As this order has been cancelled, you will not receive further emails from ADI '
						   . 'unless you are a party to another order.';
				} elseif ($ord_status == "Delivered") {
					$body .= 'As this order has now been delivered, you should not receive further emails from '
						   . 'ADI unless you are a party to another order.';
				} else {
					$body .= 'Once this order has been completed, you will not receive further emails from ADI '
					  	   . 'unless you are a party to another order.';
				}
				$body .= '<br>&nbsp;</p>';

			}
		}
	}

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
					$body .=  '<p style="font-size:125%; color:red"><strong>'
							. 'Please Keep This Receipt For Your Records</strong></p>';
				} else {
					$body .=  '<p style="font-size:125%; color:red"><strong>Please Keep This Order Acknowledgement'
							. ' For Your Records</strong></font></p>';
				}
				$body .= $dearname;
				$body .= "<p><strong>Thank you for your order!</strong></p>"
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
				$body .= '<tr><td colspan="2"><strong>There is no charge for this order.</strong></td></tr>';
			} else {
				$body .= '<tr><td colspan="2"><strong>Summary of Charges:</strong></td></tr>'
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
						$body .= '<span style="font-weight:bold; font-size:110%">'
							.	"<u>The person placing "
							.	"this order is responsible for forwarding this email to the "
							.	"individual who will make the payment.</u></span><br><br>"
							.	"The cardholder can pay online by clicking the following link:"
							. '<p style="text-align:center; font-size:118%; font-weight:bold; '
							. 'margin-top:5px">'
							. '<a href="'. $thissite . '/software/adiLinkHandler.php?id=' . $code
							. '" target="_blank">Online Payments</a></p>';
					} else {
						$body .= "You may pay online by logging into ADI and "
							. "viewing your pending orders or by clicking the following link:"
							. '<p style="text-align:center; font-size:118%; font-weight:bold; '
							. 'margin-top:5px">'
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
					} else {
//						$body .= $ord_report_type . " for " . $ord_ca . '<br>';
						$body .= '<br><br>'
						. 'You may also <b><a href="'. $thissite . '/software/adiLinkHandler.php?id='
						. $code . '" target="_blank">pay online</a></b> using MasterCard'
						. '<span style="font-size:80%"><sup>&reg;</sup></span> or Visa'
						. '<span style="font-size:80%"><sup>&reg;</sup></span>.';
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
				$body .= '<p style="color:rgb(#a00000)"><font size="+1"><strong>Our transactions will show as "ADI HOME RESALE INFO" on the credit card statement.</strong></font></p>';
			}

			$body .= '<p>To assure that you receive our communications regarding your order, please add'
				   . ' "adi-smartsource.com" to your "always allow" or "safe senders" list.</p>';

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
			$body .= "Changes have been made to the above order that have resulted in an "
				.	"adjustment to the amount that will be charged to your credit card when "
				.	"this order is delivered.<br>";

			$body .= $reason
			.	"Following is a summary of the revised charges:"
			.	'<div style="margin-left:40px">'
			.	$ordcgs . '</div>';

			$body .= '<p style="color:rgb(#a00000); font-size:125%"><b>'
				. 'The charge will show as "ADI HOME RESALE INFO" on the credit '
				. 'card statement.</b></p>';

			break;

		case "Cnl":
			$subj .= "Order Cancellation Notice: " . $prod_display_name . " " . $ord_number;
			$body .= '<p style="font-size:125%; color:red"><strong>'
				   . 'Please Keep This Order Cancellation Notice For Your Records'
			       . '</strong></p>';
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
				$body .= 'The reason given was "' . $ord_cancelled_reason;
				if (substr($ord_cancelled_reason, strlen($ord_cancelled_reason) - 1, 1) != ".") {
					$body .= ".";
				}
				$body .= '"<br><br>';
			}

			$txt = '';
			if ($ord_fee_paid == 0) {
				if ($ord_cc_hold > '' && $ord_payment_received == "H") {
					$txt .= " It can take up to 10 days from the date of the order for the hold on ";
					if ($ord_cc_last4 > '') $txt .= "card <b>-" . $ord_cc_last4 . '</b>';
					else $txt .= "the account ";
					$txt .= " to be released.";
				} else {
					$txt = "No payment was made for this order, so no refund is due.";
				}

			} elseif ($ord_fee_refunded > 0) {
				if (OnlinePayment($ord_payment_method)) {
					if ($ord_cc_refund > '') {
						$txt = "<strong>A refund of $" . number_format($ord_fee_refunded, 2) . " has been issued to ";
						if ($ord_cc_last4 > '') $txt .= "card -" . $ord_cc_last4 . '.</strong>';
						else $txt .= "the " . $ord_payment_method . " account used for this purchase.</strong>";
						$txt .= "<br>The confirmation number is " . $ord_cc_refund . ".";
					}
					if ($txt > '') {
						$txt .= '<br><font color="#3300FF"><strong>The statement will show the transaction as "ADI HOME RESALE INFO".</strong></font>';
						$txt .= '<br>Note that it can take up to 7 days for the credit to appear on your account.';
					}
				} else {
					$txt = "A refund has been issued.";
				}

			} else {
				$txt = "A refund of $" . number_format($ord_fee_paid * -1, 2) . " will be issued by "
						. $cam_alias . ".";
			}

			if ($txt > '') $body .= $txt;

			break;

		case "Del":
			if ($del_attch != "N" || $ord_print == "Y") {
				$subj .= "Order Delivery: " . $prod_display_name . " - " . $ord_number;
			} else {
				$subj .= "Order Download Notice: " . $prod_display_name . " - " . $ord_number;
			}

			$txt = '';
			if ($del_how == "S") 		$txt = "Your Resale Document Order Has Been Shipped";
			elseif ($del_how == "P") 	$txt = "Your Resale Document Order Has Been Picked Up";
			elseif ($del_attch == "Y") 	$txt = "Your Resale Report Is Attached";
			elseif ($del_attch == "N") 	$txt = "Your Resale Document Order Is Ready For Downloading";
			else						$txt = "Your Resale Document Order Is Attached";
			$body .= '<p style="font-size:125%; color:red"><strong>' . $txt . '</strong></p>';

			$body .= $ordinfo . '<br>';
			$body .= $dearname;

			// Build shiptype, shipto and body text based upon delivery type.
			$shiptype = '';
			$shipto = '';
			$shiptime = '';

			if ($del_how == "S") {
				$body .= '<br><br>';
				$body .= "The above order has been completed and was shipped to the address shown "
						. "above on "
					  . date('D, M j, Y', time()) . " via ";
				if ($ord_ship_carrier > ''
				&& $ord_ship_method != "Priority Mail" && $ord_ship_method != "Express Mail")
					$body .= $ord_ship_carrier . " " . $ord_ship_method;
				else
					$body .= $ord_ship_method;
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
				}
				$body .= "<p>The following documents were included:</p>";

			} elseif ($del_how == "P") {
				$body .= "<p>This order was picked up " . date('D, M j, Y g:i a T', time()) . ' by '
					   . $ord_ship_name . ".  The following documents were included:</p>";

			} else {
				if ($del_attch == "N") {
					$body .= '<p>Your order above is ready and has been stored on our server.  '
							.'Clicking the link below will take you to a page that allows you to download '
							.'the Report and any supporting documents.</p>';
					$body .= '<p style="font-size:118%; text-align:center"><strong>'
						   . '<a href="' . $thissite . '/software/adiDownloadOrder.php?delID=' . $del_id
						   . '" target="_blank">Download Order</a></strong></p>';
					if ($prod_download_days > 0) {
						$txt = 'You must download your order ' . $deliveryTime . '.</strong></i>'
							   . '  After that time, the files for this order will not be available';
						if ($prod_update_offer == 'N' || !$ord_update_for > '' || $ord_update_by > '') {
							$txt .= ' and a new order must be placed';
						} elseif ($prod_update_offer == 'Y') {
							$txt .= ' and an Update Report must be ordered';
						}
						$body .= '<p style="color:red"><strong><i>' . $txt . '.</p>';
					}
					$body .= "The following documents are available for downloading:<br>";

				} elseif ($del_attch == "Z") {
					$body .= "<br><br>Your order has been prepared and the following documents are included in the attached .zip file:<br>";

				} elseif ($del_attch == "Y") {
					$body .="<br><br>Your order has been prepared and the report(s) are attached to this email.";
					if (count($aryFiles) > 0) {
						$body .= " Any additional documents available for this order are also listed below "
							. "and can be downloaded by clicking "
						   . '<a href="' . $thissite . '/software/adiDownloadOrder.php?delID=' . $del_id
						   . '" target="_blank">here</a>.';
						if ($prod_download_days > 0) {
							$body .= '<br><br><span style="color:red; font-weight:bold">'
								.	'You must download any files you need ' . $deliveryTime . '. '
							    . 'After that time ';
							if ($prod_update_offer == 'N' || !$ord_update_for > '' || $ord_update_by > '') {
								$body .= 'a new order must be placed.';
							} elseif ($prod_update_offer == 'Y') {
								$txt .= 'an Update Report must be ordered.';
							}
							$body .= '</span>';
						}
					}

				} else {
					$body .= "<br><br>Your order has been prepared and the following documents were attached to "
						   . "this email:<br>";
				}
			}

			$body .= '<table style="border-style:none">'
					. '<tr><td width="20" height="5"></td><td>&nbsp;</td></tr>'
					. '<tr><td>&nbsp;</td><td>' . $docstbl . '</td></tr>'
					. '</table><br>';

			if ($ord_fee_balance_due > 0) {
				$body .= '<strong>There is a balance due for this order of $' . number_format($ord_fee_balance_due, 2)
					   . '.</strong>';
				if ($ord_payment_received == "E") {
					$body .= '&nbsp;&nbsp;Please use the coupons included in the Report to remit payment immediately after closing.';
					if ($cam_collect_unclosed == "Y") {
						$body .= '&nbsp;&nbsp;Note that payment for the Report is due even if the sale does not close.';
					}
				} else {
					$code = LinkEncrypt($ord_id, "pymt");
					$body .= '&nbsp;&nbsp;<strong>Please pay this amount immediately by clicking '
						   . '<a href="' . $thissite . '/software/adiLinkHandler.php?id=' . $code
						   . '" target="_blank">here</a>.</strong>';
				}
			}
			break;

		case "Frm":
			$subj .= "Manual Lender Form Received - " . $ord_number;
			$body .= $ordinfo . '<br>';
			$body .= $dearname . '<br><br>';
			$body .= "Attached is the " . $uploads_bank . " manual lender form for order "
				. $ord_number . ".<br>";

			$path = "../clients/" . $cam_code . "/" . $ord_ca . "/forms/"
				. str_pad($ord_id, 8, "0", STR_PAD_LEFT) . "_BlankLender.pdf";
			if (!is_file($path)) {
				return "Manual lender form " . $path . " could not be found.";
			}
			$attachments = array($path => $uploads_bank);
			break;

		case "Hold":
			$subj .= "Order Placed on Hold";
			$body .= $ordinfo . '<br>';
			$body .= $dearname;
			$body .= 'The above order has been placed on "hold".'
				.	 '  The reason given was:<br><strong>&nbsp;&nbsp;&quot;' . $reason;
			if (substr($reason, strlen($reason) - 1, 1) != ".") $body .= ".";
			$body .= '</strong><br><br>This may delay the delivery of your order.';

			break;

		case "Ins":
			$subj .= $ca_alias . " - Insurance Access Granted";
			$body .= $dearname . "<br><br>";
			$body .= '<strong>' . $cam_name
			. '</strong> has granted you access to our system that allows you to view and edit the '
			. 'insurance coverages for <strong>' . $ca_name . '</strong><br><br>'
			. 'The information in question is used for the disclosure process required when a home or unit in this '
			. 'association is sold to a new owner, so it is important that the data be current and accurate.  Please '
			. 'take a few minutes at this time to log into ADI, review this association' . "'" . 's information '
			. 'and make any corrections needed.<br><br>'
			. 'You can log in by going to '
			. '<a href="' . $thissite . ' target="_blank">www.adi-smartsource.com</a> '
			. 'and entering your email address and password.  Your password was sent to you earlier but, if you '
			. 'have misplaced it, you can request it at our site.<br><br>';
			break;

		case "Pmt":
			/*
			NOTE! Credit card and PayPal holds are not added to ord_fee_paid until they are actually captured.
			If hold is used, messages must be changed.  Determine type using:
				ord_payment_received: Y,N,H,E
				$ord_fee_paid < $ord_fee_total
				$ord_cc_hold > '' and $ord_cc_charge = ''
			*/
			if ($ord_fee_paid >= 0 && $ord_payment_received == 'H') {
				// This is a hold.  Can only electronic payment.
				$subj .= 'Payment Approved: ';
			} else {
				$subj .= 'Payment Received: ';
			}
			$subj .= $prod_display_name . " - " . $ord_number;

			$body .= '<p style="font-size:125%; color:red"><strong>'
				   . 'Please Keep This Receipt For Your Records</strong></p>';

			$body .= $ordinfo . '<p>' . $dearname . '</p>';

			if ($reason > '') {
				$body .= 'Changes have been made to the above order.  '
					.	'The reason given was:&nbsp;&nbsp;"' . $reason;
				if (substr($reason, strlen($reason) - 1, 1) != ".") {
					$body .= ".";
				}
				$body .= '"<br>This resulted in additional charges to your credit card:';

			} else {
				$body .= 'Your payment on the above order has been ';
				if ($ord_fee_paid >= 0 && $ord_payment_received == 'H') $body .= "approved:";
				else $body .= "received:";
			}

			$body .= '<table border="0" cellpadding="0" cellspacing="0">'
				. '<tr><td height="10" width="15"></td><td></td></tr>'
				. '<tr><td>&nbsp;</td><td><strong>';

			$body .= '&nbsp;&nbsp;' . $hist_note . ' on ' . date('M j, Y', strtotime($hist_time));

			if ($ord_payment_method == "Credit Card") {
				$body .= " - Credit Card";
				if ($ord_cc_last4 > '') $body .= " -" . $ord_cc_last4;
				// Check # or conf # should already be in hist_note.
			}
			$body .= '</strong></td></tr>';

			if ($ord_cc_hold > '' || $ord_cc_charge > '' || $ord_cc_refund > '') {
				if 		($ord_payment_method == "ACH") 			$txt = "The account statement";
				elseif 	($ord_payment_method == "PayPal")		$txt = "PayPal";
				elseif 	($ord_payment_method == "Credit Card") 	$txt = "The credit card statement";
				else											$txt = "The statement";

				$body .=  '<tr><td colspan="2" height="16"></td></tr>'
						. '<tr><td>&nbsp;</td><td align="center" style="color:rgb(0,2,242); line-height:1.4">'
						. '<strong>' . $txt . ' will show this transaction as:</strong><br><font size="+1">'
						. '<strong>"ADI HOME RESALE INFO"</strong></font></td></tr>';
			}
			$body .= '</table><br>';

			$body .= '<strong>Summary of Charges &amp; Payments:</strong>'
				   . '<table style="border-style:none; border-collapse:collapse">'
				   . '<tr><td width="15">&nbsp;</td><td>' . $ordcgs . '</td></tr> </table><br>';

			if ($ord_fee_balance_due == 0) {
				if ($ord_status == "Delivered") {
					$body .= 'This order is now paid in full.';
				} else {
					$body .= 'Pending any further charges, this order is now paid in full.';
				}
				$body .= '<br><br>';

			} elseif ($ord_fee_balance_due > 0) {

				if ($ord_payment_received == "E") {
					$body .= 'Please use the coupons included in the Report to remit payment immediately '
							.'after closing.';
					if ($cam_collect_unclosed == "Y") {
						$body .= '&nbsp;&nbsp;Note that payment for the Report is due even if the sale '
								.'does not close.';
					}

				} elseif ($ord_payment_received == "H") {
					$body .= "<strong><i>The account will not actually be charged until the order is ";
					if ($ord_ship_method == "Email") 				$body .= "emailed.";
					elseif ($ord_ship_method == "Office Pickup")	$body .= 'ready to be picked up.';
					else											$body .= 'shipped.';
					$body .= '</i></strong>';

				} else {
					$body .= "<strong>Additional payment of $" . number_format($ord_fee_balance_due, 2)
						   . " is required before this order can be processed ";
					if ($ord_ship_method == "Email") $body .= "and delivered ";
					elseif ($ord_ship_method != "Office Pickup") $body .= "and shipped";
					$body .= ".</strong>&nbsp;&nbsp;";

					$code = LinkEncrypt($ord_id, 'pymt');
					$body .= "You may pay this amount online by logging into ADI and viewing your "
						   . 'pending orders or by clicking '
						   . '<a href="' . $thissite . '/software/adiLinkHandler.php?id=' . $code
						   . '" target="_blank">HERE</a>.';
				}
			}

			break;

		case "Ref":
			$subj .= "Refund Issued: " . $prod_display_name . " - " . $ord_number;
			$body .= '<p style="font-size:125%; color:red"><strong>'
				   . 'Please Keep This Notice For Your Records</strong></p>';

			$body .= $ordinfo . '<p>' . $dearname . '</p>';

			$txt = "Management has issued a ";
			if ($ord_fee_paid + $ord_fee_refunded != 0) $txt .= "partial ";
			$txt .= "refund for the above ";
			if ($ord_status == "Cancelled" || $ord_status_next == "Cancelled") $txt .= "cancelled ";
			$txt .= "order";

			if ($ord_cc_charge > '') {
				if ($ord_cc_last4 > '') $txt .= " to the credit card ending in <b>-" . $ord_cc_last4 .'</b>';
				else $txt .= " to the credit card used for the purchase";
			}

			$txt .= ":";

			$body .= '<p>' . $txt . '</p>'
					.'<table border="0" cellpadding="0" cellspacing="0">'
					.'<tr>'
						.'<td width="15" height="20">&nbsp;</td>'					// spacer
						.'<td>Date:</td>'
						.'<td>' . date('M j, Y', strtotime($hist_time)) . '</td>'
					.'</tr>'
					.'<tr>'
						.'<td height="20">&nbsp;</td>'
						.'<td>Amount:&nbsp;&nbsp;</td>'
						.'<td>' . DollarAmount(($hist_amt * -1)) . '</td>'
					.'</tr>';

			if ($hist_action == "Refund Mailed") {
				$ary = explode(" | ", $hist_note);
				$txt = substr($ary[0], 9);  		// Skipping 'Check # '
				$body .='<tr>'
							.'<td height="20">&nbsp;</td>'
							.'<td>Check #</td>'
							.'<td>' . $txt . '</td>'
						.'</tr>'
						.'<tr><td colspan="3" height="3"></td></tr>'	// Vertical space
						.'<tr>'
							.'<td>&nbsp;</td>'
							.'<td>Sent to:</td>'
							.'<td>' . $ary[1] . '</td>'
						.'</tr>';
				for ($x=2;$x<count($ary);$x++) {
					$body .= '<tr><td colspan="2">&nbsp;</td><td>' . $ary[$x] . '</td></tr>';
				}

			} else {
				// Hist action <> "Refund Mailed"

//	$note = DollarAmount($amt) . " - Conf # " . $pnref;

				if (stripos($hist_note, "Conf # ") === false) {
					$histnote = $hist_note;
				} else {
					$i = stripos($hist_note, "Conf # ");
					$histnote = substr($hist_note, $i + 7);
				}

				$body .= '<tr>'
							.'<td>&nbsp;</td>'
							.'<td>Conf #:</td>'
							.'<td>' . $histnote . '</td>'
						.'</tr>';
			}

			if ($ord_cc_refund > '') {
				$body .= '<tr><td colspan="3" height="10"></td></tr>';
				$body .= '<tr>'
					. '<td colspan="3" height="40" align="center" style="color:rgb(#a00000)"><b>'
						. 'The transaction will appear on your credit card statement as<br>'
						. 'ADI HOME RESALE INFO</b>'
					. '</td></tr>';
			}
			$body .= '</table>';

			if ($hist_action != "Refund Mailed" && $ord_payment_method != "PayPal") {
				$body .= '<p>Note that, depending upon the bank, it may take up to 7 days '
						.'for the credit to appear on the account.</p>';
			}
			break;

		case "Pwd":
			$subj .= "Login Information for ADI";
			$body .= $dearname . "<br><br>";
			if ($reason == "Reset") {
				$body .= 'Your password for accessing ADI Smart Source has been reset to:&nbsp;&nbsp;';
			} else {
				$body .= 'Per your request, your password for the ADI website is:&nbsp;&nbsp;';
			}
			$body .= '<span  style="font-family:Consolas,'
				. " 'Andale Mono', 'Lucida Console', 'Lucida Sans Typewriter', "
				. "Monaco, 'Courier New', monospace"
				. '; font-size: 20px; font-weight: bold">' . $user_pwd . '</span><br><br>';
			if ($reason == "Reset") {
				$body.= "Use this password the next time you log in.  You will then be prompted to "
					.	"enter and confirm a new password of your choosing.<br><br>";
			}
			break;

		case "Rdy":
			$subj .= "Order Ready for Pickup: " . $prod_display_name . " - " . $ord_number;
			$body .= '<p style="font-size:125%; color:red"><strong>Your Order Is Ready To Pick Up</strong></p>';
			$body .= $ordinfo . '<br>' . $dearname . '<br><br>';
			$body .= "The order shown above is ready and awaiting your pickup from:<br>";
			$body .= '<table border="0" cellpadding="0" cellspacing="0">'
				   . '<tr><td height="2" width="15"></td><td>&nbsp;</td></tr>'
				   . '<tr><td>&nbsp;</td><td>' . $cam_name . '</td></tr>'
				   . '<tr><td>&nbsp;</td><td>' . $cam_addr . '</td></tr>'
				   . '<tr><td>&nbsp;</td><td>' . $cam_city . ", " . $cam_state . "  " . $cam_zip . '</td></tr> </table><br>';

			if ($ord_fee_balance_due > 0) {
				if ($ord_payment_method == "At Closing") {
					$body .= "Payment of <strong>$"  . number_format($ord_fee_balance_due, 2) . '</strong> for this '
						   . 'report is expected from closing';
					if ($cam_collect_unclosed == "Y") {
						$body.= ', or as soon as it is evident that the closing is not going to occur';
					}
					$body .= ".<br><br>";

				} elseif ($ord_payment_method == "Credit Card" && $ord_cc_hold > '') {
					// dont' print a payment message.

				} else {
					$code = LinkEncrypt($ord_id, 'pymt');
					$body .= "There is a balance due on this order of <strong>$"
							. number_format($ord_fee_balance_due, 2)
							. '</strong> which must be paid at or before pickup.  '
							. 'You may pay this amount in advance of pickup by clicking <b>'
							. '<a href="' . $thissite
							. '/software/adiLinkHandler.php?id=' . $code
							. '" target="_blank">here</a></b>, or by ';
					if ($user_status != "Blocked") $body .=  "check or ";
					$body .= 'money order when you pick up your order.&nbsp;&nbsp;'
						   . '<strong><i>We do not accept cash at our office.</i></strong><br><br>';
				}
			}
			$body .= "For faster service, please print this email and bring it with you.<br><br>";

			break;

		case "Reg":		// THIS IS A PLAIN TEXT EMAIL.
			if ($user_type == "Insurance Agent") {
				$subj .= $cam_alias . " has established an account for you.";
				$body .= $dearname . "\n\n";
				$txt = "A user account with ADI has been established for you by " . $cam_alias . " so that you "
					.  "can enter our system to update insurance information for the associations that your "
					.  "policies insure.\n\n";
				$body .= wordwrap($txt, 70);
				$txt = "To log in and view your associations, go to wwww.adi-smartsource.com.  Log in by entering the "
					.  "email address above as the user name and your temporary password of\n\n";
				$body .= wordwrap($txt, 70);
				$body .= str_pad($user_pwd, 40, " ", STR_PAD_LEFT) . "\n\n";
				$txt = "You will be asked to enter and confirm a new password.  After arriving at the main user page "
					.  "you can click the 'Edit Association Insurance Data' link to view the list of associations to "
					.  "which you are assigned.\n\n";
				$body .= wordwrap($txt, 70);
			} else {
				$subj .= "Welcome to ADI Smart Source!";
				$body .= $dearname . "\n\n";
				$body .= "Thank you for registering to use ADI!\n\n";
				$txt = "To complete your registration, go to www.adi-smartsource.com.  Enter the email "
					 . "address above as the user name and your temporary password of\n\n";
				$body .= wordwrap($txt, 70);
				$body .= str_pad($user_pwd, 40, " ", STR_PAD_LEFT) . "\n\n";
				$txt .= "The system will then ask you to enter and confirm a new password of your choosing.  Be sure that "
					 . "you remember your password for later logins.\n\n";
				$body .= wordwrap($txt, 70);
			}
			$txt = "Once logged in, please click the 'Edit User Information' link and review your user settings, updating "
				 . "any errors you find in your profile.\n\n";
			$body .= wordwrap($txt, 70);
			$txt = 'To assure that you receive all of the emails relating to your orders, you should add '
				 . '"emails@resaledocpro.com"'
				 . ' to your "always allow", "friends", or "white" list.  Failure to do so could result in important '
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
			$body .= "A change has been made to your user profile with ADI.  "
					."Following is the information we now have on file:<br><br>";

			$body .=  '<table border="0" cellpadding="0" cellspacing="1">'
					. '<tr><td width="20">&nbsp;</td><td>'
					. '<table border="0" cellpadding="0" cellspacing="1">'
					. '<tr><td width="120">Name:</td><td>' 	. $name	. '</td></tr>'
					. '<tr><td>Nickname:</td><td>';

			if (!$user_nickname > '') $body .= '(not provided)</td></tr>';
			else $body .= $user_nickname . '</td></tr>';

			$body .= '<tr><td>Address:</td><td>' 		. $addr1		 	. '</td></tr>';
			if ($addr2 > '') $body .= '<tr><td>&nbsp;</td><td>' . $addr2 			. '</td></tr>';
			$body .=  '<tr><td>City/State/Zip:</td><td>' . $csz				. '</td></tr>';

			if ($user_country > '') $body .= '<tr><td>&nbsp;</td><td>' . $country . '</td></tr>';

			$body  .= '<tr><td height="5" colspan="2"></td></tr>'
					. '<tr><td>Email Address:</td><td>'	. $user_email		. '</td></tr>'
					. '<tr><td>Primary Phone:</td><td>'	. $user_phone_pri	. '</td></tr>'
					. '<tr><td>Alt. Phone:</td><td>'	. $user_phone_alt	. '</td></tr>'
					. '<tr><td height="5" colspan="2"></td></tr>'
					. '<tr><td>User Type:</td><td>'		. $user_type		. '</td></tr>';
			if ($user_relationship != $user_type)
				$body .= '<tr><td>Relationship:</td><td>'. $user_relationship . '</td></tr>';

			$body .= '<tr><td>User Since:</td><td>'	. date('D, M j, Y', strtotime($user_created)) . '</td></tr>';

			if (!$user_last_login > '') {
				$txt = "(never)";
			} else {
				$txt = date('D, M j, Y g:i a T', strtotime($user_last_login));
			}
			$body  .= '<tr><td>Last Login:</td><td>' . $txt . '</td></tr>'
					. '</table></td></tr> </table>';

			$body .= '<p style="font-size:120%; text-align:center><strong>'
					. 'If you did not make this change you should contact us immediately!</strong></p>';

			break;

		case "Wel":
			$homeaddr = trim($ord_home_house . " " . $ord_home_street);
			if ($ord_home_unit > '') $homeaddr .= " " . $ord_home_unit;
			$subj .= "Welcome to your new home!";
			$body .= "Re: " . $homeaddr . "<br><br>";
			$body .= $dearname . '<br><br>';
			$body .= "On behalf of " . $ca_name . ", we'd like to welcome you to your new home! "
				.	"Attached you will find important association documents that you should review "
				.	"as soon as possible.<br><br>"
				.	"Should you have any questions regarding these documents, please contact";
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
						. "Welcome email: " . mysqli_error($connE));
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
			if ($nomgr) {
				$body .= ' us at <b>' . $cam_phone_main . '</b>.<br>';
			} else {
				$body .= ' your association manager:<br><p style="margin-left:40px; '
					.	'margin-top:5px; margin-bottom:0px; font-weight:bold">'
					.	$mgr_name . '<br>Phone: '
					.	$mgr_phone . '<br>Email: <a href="mailto: '
					.	$mgr_email . '">' . $mgr_email . '</a></p>';
			}

			break;

		default:
			return "Invalid email type in body switch: " . $type;
			break;
	}

	if ($type == "Reg") {
		// Make Plain Text
		$txt = "For technical support for the web site, please call the ADI support message line at "
			 . "(877) 278-5188 or email us at support@resaledocpro.com.\n\n";
		$body .= wordwrap($txt, 70);
		$body .= "Thank you,\nADI Customer Service\n\n\n";
		$txt = "This email was automatically generated " . date('D, M j, Y g:i a T', time()) . " by ADI.\n";
		$body .= wordwrap($txt, 70);

	} else {
		if ($type == "Pwd" || $type == "Usr" || $type == "Ins" || $type == "Ref"
				|| $type == "Frm" || $type == "Wel") {
			// skip this text
		} else {
			$code = LinkEncrypt($ord_id, "info");
			$body .= "<p>You can view this order's information by clicking "
					. '<a href="' . $thissite . '/software/adiLinkHandler.php?id=' . $code
					. '" target="_blank">HERE</a>.<p>';
		}
		if ($type == "Ack") {
			$body .= 'Should you have questions regarding your order or with the information provided '
				   . 'as part of the order, please contact:';

		} elseif ($type == "Cgs") {
			$body .= 'If you did not authorize this change and/or do not want this adjustment made '
				.	'to the charges, please immediately contact:';

		} elseif ($type == "Cnl") {
			$body .= 'If this order should <strong><i>not</i></strong> have been cancelled, '
					. 'or if you have questions, please contact:';

		} elseif ($type == "Frm" || $type == "Wel") {
			// no text added

		} elseif ($type == "Hold") {
			$body .= 'If you have questions or can help with the problem or missing information, '
				   . 'please get in touch with management immediately:';

		} elseif ($type == "Ins" || $type == "Ref") {
			$body .= "Should you have any questions, please contact:";

		} elseif ($type != 'Pwd' && $type != "Usr") {
			$body .= "Should you have questions regarding this order, please contact:";
		}

		if ($type != "Pwd" && $type != "Usr" && $type != "Frm" && $type != "Wel") {
			$body .= '<br><div style="margin-left:40px; margin-top:5px; margin-bottom:5px">'
				.	 $cam_primary_name . '<br>'
				.	 $cam_name . '<br>';
			if ($type == 'Esc') {
				$body .= $cam_addr . '<br>'
					   . $cam_city . ', ' . $cam_state . '  ' . $cam_zip . '<br>';
			}
			$body  .= $cam_primary_phone . '<br>'
				.	 '<a href="mailto:' . $cam_primary_email . '">'. $cam_primary_email . '</a><br>'
				.	 '</div>';
		}

		$body .= '<br>';
		if ($type == "Del" && $del_how == "E") {
			if ($del_attch == "N") {
				$body .= 'For assistance with downloading your order or for technical support for our web site, please call '
					   . 'the ADI Tech Support voice message line at (877) 278-5188 '
					   . 'or email us at <a href="mailto:support@resaledocpro.com">support@resaledocpro.com</a>.<br>';
			} else {
				$body .= 'For technical support for our web site, please call '
					   . 'the ADI Tech Support voice message line at (877) 278-5188 '
					   . 'or email us at <a href="mailto:support@resaledocpro.com">support@resaledocpro.com</a>.<br>';
			}
		} elseif ($type == "Rdy") {
			if ($ord_fee_balance_due > 0 && $ord_payment_method != "At Closing") {
				$body .=  "For technical support for our web site, please call the ADI Tech Support voice message "
						. " line at (877) 278-5188 or email us at "
						. '<a href="mailto:support@resaledocpro.com">support@resaledocpro.com</a>.<br>';
			}
		} elseif ($type != "Cnl" && $type != "Hold" && $type != "Frm" && $type != "Wel") {
			$body  .= "For technical support for our web site, please call the ADI Tech Support voice message "
					. "line at (877) 278-5188 or email us at "
					. '<a href="mailto:support@resaledocpro.com">support@resaledocpro.com</a>.<br>';
		}

		$body .= '<br>Thank you,<br><br>';

		if ($type == "Wel") {
			$body .= '<b>' . $cam_name . '</b><br>';
		} else {
			$body .= '<span style="color:#3300CC; font-weight:bold">ADI Customer Service</span><br>';
		}

		$sendtime = date('D, M j, Y g:i a T', time());
		$body .= '<p style="font-size:87%; text-align:center; margin-top:20px">'
			.	'This is an automated email generated ' . $sendtime . ' by ADI.</p>';

		$body .= ' <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>
</html>';
	}

	// If client is in "Credit Card Test" mode or request is by the Training System,
	//	modify the subj line and clear non-ADI email addresses.
	if ($cam_cc_mode == "Test"
	|| stripos($siteroot, "test") !== false
	|| stripos($siteroot, 'adinew') !== false) {
		$subj = "Test - " . $subj;

		foreach($to as $eml => $ename) {
			if (stripos($eml, "adi-smartsource") === false) unset($to[$eml]);
		}
		if (count($to) == 0) $to["bruce@resaledocpro.com"] = "Bruce Springthorpe (ADI)";
		foreach($cc as $eml => $ename) {
			if (stripos($eml, "adi-smartsource") === false) unset($cc[$eml]);
		}
		foreach($cc as $eml =>$ename) {
			if (array_key_exists($eml, $to)) unset($cc[$eml]);
		}
	}
//die($txt . "After: To: " . print_r($to, true) . '<br>Cc: ' . print_r($cc, true));

	// Prepare From: and ReplyTo addresses.
	if ($sqlType == "User") {
		$replyTo = array("support@resaledocpro.com" => "ADI Support");
		$sentBy = array("support@resaledocpro.com" => "ADI");
	} else {
		$replyTo = array($cam_primary_email => $cam_primary_name);
		$sentBy = array("emails@resaledocpro.com" => $cam_alias);
	}

	// ReturnTo:
	// Return to cannot be to an individual, so we don't use.

	// Importance/Priority.
	$mailPriority = 3;
	if ($type == "Ack" || $type == "Del" || $type == "Rdy") {
		if ($ord_rush == "Y" || $ord_status == "Payment") $mailPriority = 1;
	}

	// Body Type
	if ($type == "Reg")	$bodyType = "text/plain";
	else $bodyType = "text/html";

/*  SWIFTMAILER LOGIC

echo 'Email parameters:<br>';
echo "Subject:" . $subj . '<br>';
echo $body . '<br>';
echo "From:" . print_r($sentBy, true) . '<br>';
echo "ReplyTo" . print_r($replyTo, true) . '<br>';
echo "To:" . print_r($to, true) . '<br>';
echo "Cc:" . print_r($cc, true) . '<br>';
echo "Pri:" . $mailPriority	. '<br>';
echo "before mail<br>";
*/

//die("Emails: " . print_r($to, true) . '<br>Attachments: ' . print_r($attachments, true));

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

	  // Set the Cc addresses with an associative array
//	  ->setCc($cc)

	  // Priority
	  ->setPriority($mailPriority)

	  // Give it a body
	  ->setBody($body, $bodyType)

	  // And optionally an alternative body
//	  ->addPart('<q>Here is the message itself</q>', 'text/html')
	  ;

	if (count($cc) > 0) $message->setCC($cc);

	if (count($bcc) > 0) $message->setBcc($bcc);

//die("after create message");

/*  RESTORE THIS AFTER TESTING EMAIL W/0 ATTACHMENT
	// You can alternatively use method chaining to build the attachment
	$attachment = Swift_Attachment::newInstance()
	  ->setFilename('my-file.pdf')
	  ->setContentType('application/pdf');

	$message->attach($attachment);
*/
	// Attachments.
//	if ($_SESSION['sn_user_id'] == 3 && $type == "Wel") die("Attachments: " . print_r($attachments, true));
	if ($type == "Frm" || $type == "Wel") {
		foreach($attachments as $filepath => $name) {
			$message->attach(
			  Swift_Attachment::fromPath($filepath, "application/pdf")->setFilename($name)
			);
		}

	} elseif ($type == "Del" && $del_attch != "N") {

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

//			trigger_error("Other: " . $filepath . ' ' . $name);
			$message->attach(
			  Swift_Attachment::fromPath($filepath, $mimetype)->setFilename($name)
			);
		}

		// Cleanup - remove the extracted files and folder.
//		KillFolder($temppathF);
//		clearstatcache(true);

	} // end of delivery with attachments.

/*
	PER DWIGHT, try creating the complete email BEFORE opening the SMTP connection.
	This should elminate the FastCGI errors we've been seeing.
*/
//create a transport mail, smtp or sendmail as far as I know

	// Update record with connection start time.
	$connE = ConnectDB();
	$sqlE = "UPDATE emails SET email_conn = NOW() WHERE email_id = " . $emailKey;
	$qryE = mysqli_query($connE, $sqlE);
	if (!$qryE) trigger_error("Failed to update email record with connection start time: "
					. mysqli_error($connE) );

	try {
		$transport = Swift_SmtpTransport::newInstance('127.0.0.1', 25)
		  ->setTimeout(60)  // 1 Minutes
		  ;
	} catch (Exception $e) {
		trigger_error("Failed when creating new instance of transport: " . $e->getMessage()
			.	" Trying one more time...");
		try {
		$transport = Swift_SmtpTransport::newInstance('127.0.0.1', 25)
		  ->setTimeout(60)  // 1 Minutes
		  ;
		} catch (Exception $e) {
			trigger_error("Failed on second try to create new instance of transport: "
				. $e->getMessage() . " Aborting.");
			mysqli_close($connE);
			return('Email failed:  Could not connect to transport.');
		}
	}


	$sqlE = "UPDATE emails SET email_trans_beg = NOW() WHERE email_id = " . $emailKey;
	$qryE = mysqli_query($connE, $sqlE);
	if (!$qryE) trigger_error("Failed to update email record with trans start time: "
					. mysqli_error($connE) );

	// Create the Mailer using your created Transport
	try {
		$mailer = Swift_Mailer::newInstance($transport);
	} catch (Exception $e) {
		trigger_error('Failed creating new instance of mailer: ' . $e->getMessage()
			. " Trying one more time...");
		try {
			$mailer = Swift_Mailer::newInstance($transport);
		} catch (Exception $e) {
			trigger_error('Failed on second try to create new instance of mailer: '
				. $e->getMessage() . " Aborting.");
			mysqli_close($connE);
			return('Email failed:  Could not create new instance of mailer.');
		}
	}

	$sqlE = "UPDATE emails SET email_trans_end = NOW() WHERE email_id = " . $emailKey;
	$qryE = mysqli_query($connE, $sqlE);
	if (!$qryE) trigger_error("Failed to update email record with trans end time: "
					. mysqli_error($connE) );

	// send the message
	$msgsent = false;
	$emailErr = '';
	try {
		$msgsent = $mailer->send($message);
	} catch (Exception $e) {
		trigger_error('Email send failed: ' . $e->getMessage() . " Trying again...");
		try {
			$msgsent = $mailer->send($message);
		} catch (Exception $e) {
			trigger_error('Second email attempt failed: ' . $e->getMessage());
			$emailErr = $e->getMessage();
		}
	}

	// Update the emails table.
	$toStr = '';
	foreach ($to as $key => $value) {
		$toStr .= ";" . $key;
	}
	$toStr = substr($toStr, 1, 127);
	$toStr = str_replace(";;", ";", $toStr);

	$ccStr = '';
	foreach ($cc as $key => $value) {
		$ccStr .= ";" . $key;
	}
	if ($ccStr > '') {
		$ccStr = substr($ccStr, 1, 255);
		$ccStr = str_replace(";;", ";", $ccStr);
	}

	if ($msgsent) {
		$success = "Y";
	} else {
		$success = "N";
	}

	$sqlE = 'UPDATE emails SET '
		. 'email_success = "' . $success . '", '
		. 'email_to = "' . $toStr . '", '
		. 'email_cc = "' . $ccStr . '", '
		. 'email_end = NOW() '
		. 'WHERE email_id = ' . $emailKey;
	$qryE = mysqli_query($connE, $sqlE);
	if (!$qryE) {
		if ($success == "Y") {
			$err = "Include Emails: The " . $type . " email for order ID " . $ord_id
				. " was sent but we could not update the email record with the success flag or "
				. "the email addresses. The email addresses will "
				. "not show in the order history. Error was: " . mysqli_error($connE)
				. "  SQL was: " . $sqlE;
 			trigger_error($err);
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

	if ($type == "Del") {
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
				$err = "Include Emails: We could not update the history record for the delivery of order "
					.	"ID " . $ord_id . ". You "
					.	"can view the email by clicking 'Order Emails' on the Order Info page.";
			} else {
				$err = "The delivery email failed. The message returned was '" . $emailErr . "' "
					.  "Also, we could not update the history record with the success or email "
					.  "addresses.  The order ID was "
					.  $ord_id . ". Error: " . mysqli_error($connE) . ". SQL: " . $sqlE;
				trigger_error($err);
				mysqli_close($connE);
				return $err;
			}
		}
	}

	// Remove the emails record for Frm emails.
	if ($type == "Frm") {
		$sqlE = "DELETE FROM emails WHERE email_id = " . $emailKey;
		$qryE = mysqli_query($connE, $sqlE);
	}

	mysqli_close($connE);

	if (!$msgsent) {
		trigger_error('Email send failed. Email ID was ' . $emailID
			. ". The email routine returned '" . $emailErr . "'");
		return("Email failed. The email routine returned '" . $emailErr . "'");
	}

	// Frm emails are not saved to the server.
	if ($type == "Frm") {
		return "Success!";
	}

	// Remove link to html doc.
	$body = str_replace($viewstr, '', $body);

	// Add To: and Cc: at top. (This requires first removing the opening <body>
<div class="container"> tag.)
	$body = substr($body, 6);
	$txt = '<body>
<div class="container"><p style="font-size:75%">Email sent by ADI ' . $sendtime . '<br>'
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
		.	'<title>Email From ADI</title> '
		.	'</head>';

	$body = $hd . $body;

	// Write the HTML to a file.
	$emailfile = '' . $emailKey;
	if ($type == 'Ack' && $reason == "info") $emailtype = "Info";
	else $emailtype = $type;
	$emailfile = $emailtype . str_pad($emailfile, 8, "0", STR_PAD_LEFT) . ".html";

	// NOTE!  THE DOUBLE-BACKSLASH MUST BE USED.  YOU CANNOT USE 'D:/WWWRoot/...'
	$emailfile = $siteroot2 . '\\emails\\' . $emailfile;

	$fh = fopen($emailfile, 'w');
	if ($fh) {
		fwrite($fh, $body);
		fclose($fh);
//			if (!is_file($emailfile)) echo "No email file created!<br>";
		clearstatcache(true);
		return "Success!";
	} else {
		clearstatcache(true);
		return "Email sent, but could not save copy to server.";
	}
}

$err = '';

if (!isset($_GET['type'])) 	$err .= "Missing email type.\\n";
else $type = $_GET['type'];

if (!isset($_GET['id']))	$err .= "Missing email record ID.\\n";
else $id = $_GET['id'];

if (isset($_GET['reason']))	$reason = $_GET['reason'];
else $reason = '';

if (isset($_GET['addrs']))	$addrs = $_GET['addrs'];
else $addrs = '';

if ($err > '') $txt = $err;
else $txt = SendEmail($type, $id, $reason, $addrs);

echo $txt;

session_write_close();
exit();

?>
