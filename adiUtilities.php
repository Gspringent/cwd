<?php
include_once("adiInclude.php");
include_once("adiIncludeIns.php");
SessionSet(false, "adiUtilities");

/*
	Allows for importing of delinquency info, importing of home fees and creation of 
	an insurance spreadsheet.  Only used by CMI right now.
	
	2024-08-11 - Removed all references to ADI.
*/

// Test for active session:
if (!isset($_SESSION['sn_user_type']))	die("Utilities: Restricted access.");

/* 
This page provides the admin "utility" functions for clients.  Included actions are:
	// no longer used
	delinquencies	- Import CMI delinquency info and post to CA6.
	paymentinfo		- Import CMI payments info and post to Homes.
	//

	spclasmts		- Update special assessment in last year field.
	insexport		- Export CMI insurance info to .csv file.
*/

// Navigation.
PagePut("adiUtilities.php");

// Get session vars.
$un		= $_SESSION['sn_user_id'];
$ut 	= $_SESSION['sn_user_type'];
$err 	= '';
$msg 	= '';
$lnk 	= '';
$cam_name 	= '';
$cam_alias 	= '';
$dowhat 	= NullPost('dowhat');
$action 	= NullPost('action');
$outfile 	= $siteroot . "/temp/";
$insdate 	= '';
$recs_read 	= 0;
$warns		= '';
$ins		= false;

if (isset($_SESSION['sn_client']) && $_SESSION['sn_client'] > 0) {
	$cam = $_SESSION['sn_client'];
} else {
	$cam = 0;
	$err = "No client selected.";
}

if ($action == "inssummary") header("location: adiInsurance.php");

$conn = ConnectDB();

// Get the cam info.
if ($cam > 0) {
	$sql = "SELECT cam_name, cam_alias, cam_code FROM cam WHERE cam_id = " . $cam;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed retrieving cam info for cam_id " . $cam;
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No cam info returned for cam_id " . $cam;
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);

		// finish outfile name
		$outfile .= $cam_code . "_InsuranceSettings.csv";
		// check the insurance settings
		$sql = 'SELECT COUNT(*) FROM ca7 INNER JOIN ca1 ON ca1.ca_id = ca7.ca_id '
			. 'WHERE ca1.ca_cam = ' . $cam . ' AND ca_active = "Y" AND ca_ins_reporting = "I"';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed retrieving insurance info for cam_id " . $cam;
		} else {
			$row = mysqli_fetch_row($qry);
			$ins = $row[0] > 0;
			mysqli_free_result($qry);
		}
	}
}

/*
if ($err == '' && ($action == "delinquencies" || $action == "paymentinfo")) {
	// Validate uploaded file.
	
//echo ' Inside files with action ' . $action . '<br>';
	
	if ($_FILES["inpFile"]["error"] > 0) {
		$msg = "File error: " . $_FILES["inpFile"]["error"] . ":\\n  ";
		switch($_FILES["inpFile"]["error"]) {
			case 1: $msg .= "upload_max_filesize exceeded";		break;
			case 2: $msg .= "MAX_FILE_SIZE exceeded";			break;
			case 3:	$msg .= "Incomplete file.";					break;
			case 4: $msg .= "No file.";							break;
			case 5: $msg .= "(Invalid error code.)";			break;
			case 6: $msg .= "Missing temporary folder.";		break;
			case 7: $msg .= "Could not write file to disk.";	break;
			case 8: $msg .= "Extension error. (Check phpinfo.)"; break;
			default: $msg .= "(Unknown reason.)";				break;
		}
	  
	} else {
		$filename = $_FILES["inpFile"]["name"];
		$filetype = $_FILES["inpFile"]["type"];
		$filesize = $_FILES["inpFile"]["size"];
		$filetemp = $_FILES["inpFile"]["tmp_name"];
		$filemax  = 25000000;  // limit is stored as meg.
		$filepath = $siteroot2 . "\\temp\\";
		  
		if ($filetype != "text/plain" && $filetype != "text/csv" && $filetype != "application/vnd.ms-excel") {
			$msg .= "The file type you are uploading (" . $filetype . ") is the wrong type.\\n";
		}
	
		if ($filesize > $filemax) {
			$msg .= "The file you are trying to upload is too large.  Check for the correct file "
					. "being selected and, if so, contact Tech Support for assistance.\\n";
		}
		
		if ($msg == '') {
			$newfullpath = $filepath . $cam_code . "_" . $action . ".csv";
			
//echo 'File=' . $newfullpath . '<br>';

			// Does the new file already exist on the server?
			if (file_exists($newfullpath)) unlink($newfullpath);
			clearstatcache(true);
		}
		
		if ($msg == '') {
			if (!move_uploaded_file($filetemp, $newfullpath)) {
				$msg .= "Unable to save uploaded file to server.  Please contact Tech Support.\\n";
			} else {
//				echo 'File ' . $newfullpath . ' successfully uploaded.<br>';
			}
		}
		clearstatcache(true);
		if ($msg > '') {
			$action = '';
			$msg = 'Upload failed. Error: ' . $msg;
		}
	}
}

if ($err == '' && $msg == '' && $action == 'delinquencies') {

	// NOTE: Delinquency ratios are not stored in ca6.  They are calculated each time they are presented.
	
	// Read then write (versus mySQL LOAD DATA INFILE) is used so that data can be validated before posting.
	// Fields are: clients_ca_id, delinquency count, total delinquency amount.

	$row = 0;
	$updates = 0;
	
//echo $newfullpath;
	
	if (($handle = fopen($newfullpath, "r")) !== FALSE) {
	    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
	    
	    	$row++;
	        $num = count($data);
	        if ($num != 3) {
		        $msg .= "Row " . $row . " has " . $num . " fields, not 3.  Skipping.\\n";
	        } else {
		        for ($c=0; $c < $num; $c++) {
		        	$data[$c] = str_replace('"','', $data[$c]);
		            $data[$c] = str_replace('$', '', $data[$c]);
		        }
		        $inperr = '';
		        if (!$data[0] > '') 		$inperr .= 'Row ' . $row . ": Client CA ID is missing.  Skipping.\\n";
		        if (!is_numeric($data[1])) 	$inperr .= 'Row ' . $row . ": Number of homes is invalid.  Skipping.\\n";
		        if (!is_numeric($data[2]))	$inperr .= 'Row ' . $row . ": Total delinquency amount is invalid.  Skipping.\\n";
		        if ($inperr > '') {
		        	$msg .= $inperr . "\\n";
		        } else {
		        	// Test for valid client ca_id.
		        	$sql = 'SELECT ca_id FROM ca1 WHERE'
		        	.	' ca_cam = ' . $cam . ' AND '
		        	.	' ca_clients_id = "' . $data[0] . '"';
			        $qry = mysqli_query($conn, $sql);
			        if (!$qry) {
			        	$err = "SQL failed when testing client's ID. Record " . $row . ". ID was '" . $data[0] . "'. Aborting.";
			        	break;
		        	} elseif (mysqli_num_rows($qry) == 0) {
		        		$msg .= "Client CA '" . $data[0] . "' is not set up in ResaleDocPro.\\n";
		        		mysqli_free_result($qry);
		        	} else {
		        		$tblrow = mysqli_fetch_row($qry);
		        		$ca = $tblrow[0];
		        		mysqli_free_result($qry);
		        		
				        // Update ca6.
				        $sql = "UPDATE ca6 SET "
			        		. "ca6.ca_fin_delinq_30_count = " . $data[1] . ', '
			        		. "ca6.ca_fin_delinq_30_amt = " . $data[2] . ', '
			        		. "ca6.ca_last_update = NOW() "
			        		. 'WHERE ca6.ca_id = ' . $ca;
				        $qry = mysqli_query($conn, $sql);
				        if (!$qry) {
				        	$err = "SQL update failed on record " . $row . ". Client ID was '" . $data[0] 
				        		. "'. Our ID was " . $ca . ". Aborting.";
				        	break;
				        } else {
				        	$updates = $updates + mysqli_affected_rows($conn);

					    } // end of update query
				    } // end of ca_id query
			    } // end of data validation
		    } // end of 3 columns found
	    } // end of read while
	    
	    fclose($handle);
	    if ($updates > 0) $msg = "Delinquency info successfully imported and updated.\\n\\n" . $msg;
	    else $msg = "Delinquency info update failed!\\n\\n" . $msg; 
		$msg .= "\\n" . number_format($row, 0) . " Rows read.  " . number_format($updates, 0) . " Records updated.";
	    
	} else {
		$err = 'Could not open imported file.  Job cancelled.';
	}
}

if ($err == '' && $msg == '' && $action == 'paymentinfo') {
	// Due to file size, mySQL LOAD DATA INFILE is used and the data is validated/removed by queries.
	// Fields are: clients_ca_id, home account number, first names, last names, reg asmt pmt, special asmt pmt,
	//	parking asmt, other, other pmt, billing cycle (interval).
	// For CMI, there is special interval for the following associations:
	//	clients_ca_id 129:  Reg asmt is annual, golf villa and master fee are semi-annual.
	//	clients_ca_id 183:  Reg asmt is quarterly, townnhome fee is monthly.
	

	$rows = 0;
	$badcahomes = 0;
	$updates = 0;
	$unmatched = 0;
	$msg = "Import fee amounts:\\n\\n";
	
	// verify file is there.
	if (($handle = fopen($newfullpath, "r")) === FALSE) {
		$err = "Could not locate uploaded file.";
	} else {
		fclose($handle);
		$newfullpath = str_replace("\\", "/", $newfullpath);
	}
	
	if ($err == '') {	
		// empty temp table.
		$sql = "TRUNCATE TABLE cmi_fees";
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Could not empty fees table:<br>" . mysqli_error($conn);
		} else {
			$sql = "LOAD DATA INFILE '" . $newfullpath . "' "
				.	'INTO TABLE cmi_fees '
				.	'FIELDS TERMINATED BY "," '
				.	"OPTIONALLY ENCLOSED BY '" . '"' . "' " 
				.	'IGNORE 1 LINES '
				.	'(prop, acct, first, last, reg_pmt, spec_pmt, pkg_pmt, oth_pmt, oth_desc, reg_int)' ;
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$err = "Bad LOAD DATA INFILE:<br>" . mysqli_error($conn) . '<br>' . $sql;
			} else {
				$rows = mysqli_affected_rows($conn);
			}
		}
	}
	
	if ($err == '') {	
		// remove blank lines - note that these are not included in total input.
		$sql = 'DELETE FROM cmi_fees WHERE prop IS NULL OR NOT prop > ""';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Query to remove blank lines failed:<br>" . mysqli_error($conn);
		} else {
			$rows = $rows - mysqli_affected_rows($conn);
		}
	}
	
	if ($err == '') {
		// force client ID to upper case for matching.
		$sql = 'UPDATE cmi_fees SET prop = UCASE(prop)';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Query to upper case property ID failed:<br>" . mysqli_error($conn);
		}
	}			
		
	if ($err == '') {				
		// Add cam and ca, truncate interval
		$sql = 'UPDATE cmi_fees '
			.	'INNER JOIN ca1 ON ca_clients_id = prop '
			.	'SET cam = ' . $cam . ', ca = ca_id, reg_int = LEFT(reg_int, 1) '
			.	'WHERE ca_cam = ' . $cam;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Query to add cam and ca failed:<br>" . mysqli_error($conn);
		}
	}			
					
	if ($err == '') {				
		// get count of homes for ca's not set up
		$sql = 'SELECT prop, COUNT(*) AS records FROM cmi_fees '
			.	'WHERE ca IS NULL GROUP BY prop ORDER BY LPAD(prop,3," ")';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Query to count not-set-up CAs failed:<br>" . mysqli_error($conn);
		} else {
		
			// create not-set-up message.
			$badcacount = mysqli_num_rows($qry);
			if ($badcacount > 0) {
				$msg .= number_format($badcacount,0) . ' CAs are not set up in ResaleDocPro:\\n';
				$badcahomes = 0;
				while ($row = mysqli_fetch_row($qry)) {
					$badcahomes = $badcahomes + $row[1];
					$msg .= '  CA ' . str_pad($row[0], 3, " ", STR_PAD_LEFT) 
						. str_pad(number_format($row[1],0),6, " ", STR_PAD_LEFT) . ' homes\\n';
				}
				$msg .= "\\n";
			}
			mysqli_free_result($qry);
		}
	}

	if ($err == '') {											
		// clean up names and payment amounts. First name can be just a period.  Change to blank.
		// last name can end in special characters.  Remove.
		// amount must have dollar signs and commas removed before intervals can be done.
		$sql = 'UPDATE cmi_fees SET '
			.	'acct = UCASE(acct), '
			.	'first = IF(first = ".", "", first), '
			.	'last = REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE('
			.	'last, "!", ""), "@", ""), "#", ""), "$", ""), "%", ""), "^", ""), "&", ""), "*", ""), '
			.	'reg_pmt = REPLACE(REPLACE(reg_pmt, "$", ""),",", ""), '
			.	'spec_pmt = REPLACE(REPLACE(spec_pmt, "$", ""),",", ""), '
			.	'pkg_pmt = REPLACE(REPLACE(pkg_pmt, "$", ""),",", ""), '
			.	'oth_pmt = REPLACE(REPLACE(oth_pmt, "$", ""),",", "") '
			.	'WHERE ca IS NOT NULL';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Query to clean up names and payment amounts failed:<br>" . mysqli_error($conn);							
		}
	}
								
	if ($err == '') {				
		// update the intervals
		$sql = 'UPDATE cmi_fees SET '
			.	'spec_int = IF(CONVERT(spec_pmt, DECIMAL) = 0, "X", reg_int), ' 
			.	'pkg_int  = IF(CONVERT(pkg_pmt,  DECIMAL) = 0, "X", reg_int), ' 
			.	'oth_int  = IF(CONVERT(oth_pmt,  DECIMAL) = 0, "X", reg_int)';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Query to set intervals failed:<br>" . mysqli_error($conn);
		}
	}
									
	if ($err == '') {				
		// apply special logic for CMI
		$sql = 'UPDATE cmi_fees SET '
			.	'oth_int = "S" '
			.	'WHERE cam = 12 AND prop = "129" AND oth_int = reg_int';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Special logic for CMI #129 failed:<br>" . mysqli_error($conn);
		} else {
			
			$sql = 'UPDATE cmi_fees SET '
				.	'oth_int = "M" '
				.	'WHERE cam = 12 AND prop = "183" AND oth_int = reg_int';
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$err = "Special logic for CMI #183 failed:<br>" . mysqli_error($conn);
			}
		}
	}
											
	if ($err == '') {				
		// update homes data.
		$sql = 'UPDATE homes INNER JOIN cmi_fees ON'
			.	' homes.home_cam = cmi_fees.cam AND'
			.	' homes.home_ca = cmi_fees.ca AND'
			.	' homes.home_acct = cmi_fees.acct '
			.	'SET matched = "Y",'
			.	' home_owner_first = first,'
			.	' home_owner_last = last,'
			.	' home_asmt_pmt = reg_pmt,'
			.	' home_asmt_int = reg_int,'
			.	' home_spcl_pmt = spec_pmt,'
			.	' home_spcl_int = spec_int,'
			.	' home_park_pmt = pkg_pmt,'
			.	' home_park_int = pkg_int,'
			.	' home_other_pmt = oth_pmt,'
			.	' home_other_int = oth_int,'
			.	' home_other_desc = oth_desc,'
			.	' home_last_update = NOW() '
			.	'WHERE cmi_fees.ca IS NOT NULL';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Homes update failed:<br>" . mysqli_error($conn) . '<br>'. $sql;
		} else {
			
			// complete msg info
			$sql = 'SELECT COUNT(*) FROM cmi_fees WHERE matched = "Y"';
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$err = "Query to count updated homes failed:<br>" . mysqli_error($conn) . '<br>'. $sql;
			} else {
			
				$row = mysqli_fetch_row($qry);
				$updates = $row[0];
				mysqli_free_result($qry);
				$badhomes = $rows - ($badcahomes + $updates);
				$msg .= str_pad(number_format($rows,0), 8, " ", STR_PAD_LEFT) 		. " Records read.\\n"
					.	str_pad(number_format($badcahomes,0), 8, " ", STR_PAD_LEFT)		. " Records for not-set-up CAs.\\n"
					.	str_pad(number_format($badhomes,0), 8, " ", STR_PAD_LEFT)	. " Unmatched account numbers.\\n\\n" 
					.	str_pad(number_format($updates,0), 8, " ", STR_PAD_LEFT)	. " Home Records Updated.\\n\\n"
					.	"The update completed successfully.";
			}
		}
	}
}
*/

$camname = HTMLPrep($cam_name);

if ($err == '' && $msg == '' && $action == 'insexport') {
	$result = ExportInsurance($cam, $outfile);
	if ($result == "success") {
		$msg = "The insurance information file was successfully created.\\n\\n"
			.	"Click the link to download the spreadsheet to your computer.";
		
	} else {
		$err = "The insurance file creation failed:<br><br>" . $result;
		$outfile = '';
		$action = '';
	}
}

// Insurance file time information.
if (is_file($outfile)) {
	$ins_exists = true;
	$insdate = "The current Insurance Spreadsheet was created " . date('M jS, Y \a\t g:i a', filemtime($outfile)) . " Eastern.";
} else {
	$ins_exists = false;
	$insdate = '(No insurance spreadsheet is available for downloading.)';
}
clearstatcache();

if ($err == '' && $msg == '' && $action == "insdates") {
	$sql = 'SELECT ca_alias, ca_clients_id, ca1.ca_id, ca_ins_prop_expires '
		. 'FROM ca7 INNER JOIN ca1 ON ca1.ca_id = ca7.ca_id '
		. 'WHERE ca1.ca_cam = ' . $cam . ' AND ca_active = "Y"'
		. ' AND ca_ins_reporting = "I" AND ca_ins_prop = "Y"'
		. ' AND (ca_ins_prop_expires IS NULL OR ca_ins_prop_expires < NOW()) '
		. 'ORDER BY ca_alias';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Failed to retrieve insurance details:\r\n  Err: " . mysqli_error($conn)
			. "\r\n  SQL: " . $sql . "\r\n");
		$err = "Failed when retrieving insurance details.";
	} else {
		if (mysqli_num_rows($qry) == 0) {
			$msg = "You have no associations that report insurance and have expired policies.";
		} else {
			$msg = "We found " . number_format(mysqli_num_rows($qry)) . " associations showing expired Property Insurance policies."
				. "\\n\\nThe dates should be updated as soon as possible.";
			$warns = '<br>';
			while($row = mysqli_fetch_assoc($qry)) {
				extract($row);
				$warns .= '<br><b>' . $ca_alias . '(' . $ca_clients_id . " / " . $ca_id . ")</b><br>&ensp;";
				if (strlen($ca_ins_prop_expires) > 0) {
					$warns .= 'Policy expired ' . date('M j, Y', strtotime($ca_ins_prop_expires)) . ".<br>";
				} else {
					$warns .= '(No expiration date has been entered.)<br>';
				}
			} // end of read while
		} // end of > 0 records
		mysqli_free_result($qry);
	} // end of good query
} // end of action = insdates

if ($err == '' && $msg == '' && $action == 'spclasmts') {
	$recs_read = 0;
	$warns = ''; // displayed on page
	$fixed1 = 0; // should be examined
	$fixed2 = 0; // were corrected
	$errs = false;

	$sql = 'SELECT ca6.ca_id, ca_clients_id, ca_alias, ca_fin_special_now, ca_fin_special_last_year, ca_fin_special_date_last '
		. 'FROM ca6 INNER JOIN ca1 on ca6.ca_id = ca1.ca_id '
		. 'WHERE ca6.ca_cam = ' . $cam . ' AND ca_active = "Y" AND ca_fin_special_last_year = "Y" '
		. 'ORDER BY ca_alias';  
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Query to retrieve special assessment info failed:\r\n  Err: " . mysqli_error($conn) 
			. "\r\n  SQL: " . $sql . "\r\n");
		$err = "Query to retrieve special assessment info failed.";
	} else {
		if (mysqli_num_rows($qry) == 0) {
			$msg = "No associations had special assessments that needed testing.";
		} else {
			while($row = mysqli_fetch_assoc($qry)) {
				$recs_read++;
				extract($row);
				if ($ca_fin_special_now == 'Y') {
					if (!GoodDate($ca_fin_special_date_last)) {
						$warns .= '<br><br><b>' . $ca_alias . " (" . $ca_clients_id . "/" . $ca_id . ')</b><br>'
							. "&ensp;Has an active SA but does not have a valid effective date."
							. "<br>&ensp;The effective date should be entered or active SA changed to 'No'.";
						$fixed2++;
					}
					if ($ca_fin_special_last_year == 'N') {
						$warns .= '<br><br><b>' . $ca_alias . " (" . $ca_clients_id . "/" . $ca_id . ')</b><br>'
							. "&ensp;Has an active SA but is showing no SA in last year.";
						$sqlU = 'UPDATE ca6 SET ca_fin_special_last_year = "Y" WHERE ca_id = ' . $ca_id;
						$qryU = mysqli_query($conn, $sqlU);
						if (!$qryU) {
							$errs = true;
							trigger_error("Update of special assessment payments in last year failed:\r\n  Err: "
								. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
							$warns = "<br><br><b>Update of special assessment payments in last year for "
								. $cam_alias . "</b><br>";
						} else {
							$warns .= "<br>&ensp;This has been fixed by setting SA in past year to 'Yes'.";
							$fixed1++;
						}
					}
				} else {
					// no active SA - these are not updated
					if (!GoodDate($ca_fin_special_date_last)) {
						if ($ca_fin_special_last_year == 'Y') {
							$fixed2++;
							$warns .= '<br><br><b>' . $ca_alias . " (" . $ca_clients_id . "/" . $ca_id . ')</b><br>'
								. "&ensp;No current SA but SA in past year. The effective date, however, is Invalid."
								. ".<br>&ensp;A valid effective date should be entered.";
						}
					} else {
						// no active SA, good last date
						$tst = date('Y-m-d', strtotime($ca_fin_special_date_last));
						$tst = strtotime($tst . " + 1 year");
						if ($tst < time()) {
							if ($ca_fin_special_last_year == 'Y') {
								$fixed2++;
								$warns .= '<br><br><b>' . $ca_alias . " (" . $ca_clients_id . "/" . $ca_id . ')</b><br>'
									. "&ensp;No current SA and showing SA in past year but the effective date of " 
									. $ca_fin_special_date_last . " is more than a year ago."
									. "<br>&ensp;The SA in past year setting should be verified.";
							}
						} else {
							// no active SA, less than one year.
							if ($ca_fin_special_last_year == 'N') {
								$warns .= '<br><br><b>' . $ca_alias . " (" . $ca_clients_id . "/" . $ca_id . ')</b><br>'
									. "&ensp;No current SA and showing no SA in past year, but last SA was effective " 
									. $ca_fin_special_date_last . ".";
								$sqlU = 'UPDATE ca6 SET ca_fin_special_last_year = "Y" WHERE ca_id = ' . $ca_id;
								$qryU = mysqli_query($conn, $sqlU);
								if (!$qryU) {
									$errs = true;
									trigger_error("Update of SA in past year failed:\r\n  Err: "
										. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n");
									$warns .= "<br>&ensp;<b>The attempt to fix this failed.</b>";
								} else {
									$warns .= "<br>&ensp;This has been fixed by changing the past year setting to 'Yes'.";
									$fixed1++;
								}
							} // end of last year = N
						} // end of last date test
					} // end of good last date
				} // end of test on current SA
			} // end of read while

			if (strlen($warns) == 0 && $err === false) {
				$msg = "The Special Assessment checks completed successfully.\\n  "
					. number_format($recs_read, 0) . " associations were examined and no issues were found.";
			} else {
				if ($errs) {
					$msg = "The Special Assessment checks were completed but some associations could not be updated.\\n  ";
				} else {
					$msg = "The Special Assessment checks were completed successfully:\\n  ";
				}
				$msg .= number_format($recs_read,0) . " associations were examined.\\n";
				if ($fixed1 > 0) $msg .= "  " . number_format($fixed1, 0) . " had the SA in last year field updated.\\n";
				if ($fixed2 > 0) $msg .= "  " . number_format($fixed2, 0) . " should have their SA settings reviewed/updated.\\n";
				$msg .= "\\nPlease see the notes provided.";
			}
		} // end of at least one row
		mysqli_free_result($qry);
	}
} // end of spclasmt

if ($action == "cancel") {
	$lnk = PagePop();
	$action = "goto";
}

mysqli_close($conn);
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

<title>Import/Export</title>


<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";

if (lnk > '' && actn == "goto") window.location.replace(lnk);


var msg = "<?php echo $msg;?>";
if (msg > '') alert(msg);

function ChangedWhat()
{
	var dowhat = RadioGet(document.adiUtilities["dowhat"]);
	document.getElementById('inpRow').style.display = "none";
	document.getElementById('expRow').style.display = "none";
	document.getElementById('notupdated').style.display = "none";
	document.getElementById('insRow').style.display = "none";
	document.getElementById('gobtn').style.display = "none";

	if (dowhat.length == 0) return;
	document.getElementById('gobtn').style.display = "";

/*
	if (dowhat == "delinquencies" || dowhat == "paymentinfo") {
		document.getElementById("inpRow").style.display = "table-row";
		document.getElementById("expRow").style.display = "none";
		document.getElementById("gobtn").value = "Import File";
		if (dowhat == "paymentinfo") {
			document.getElementById('notupdated').style.display = "block";
		} else {
			document.getElementById('notupdated').style.display = "none";
		}
*/
	if (dowhat == "spclasmts") {
		document.getElementById('gobtn').style.display = "";
		document.getElementById('gobtn').disabled = false;
		document.getElementById('gobtn').value = "Examine Special Assessments";

	} else if (dowhat == "insexport") {
		var filethere = <?php if ($ins_exists) echo "true"; else echo "false";?>;
		document.getElementById("insRow").style.display = "";
		document.getElementById('gobtn').disabled = false;
		document.getElementById('gobtn').value = "Create New File";
		if (filethere) {
			document.getElementById("expRow").style.display = "";
		} else {
			document.getElementById("expRow").style.display = "none";
		}

	} else if (dowhat == "insdates") {
		document.getElementById('gobtn').style.display = "";
		document.getElementById('gobtn').disabled = false;
		document.getElementById('gobtn').value = "Check Expiration Dates";

	} else if (dowhat == "inssummary") {
		document.getElementById('gobtn').style.display = "";
		document.getElementById('gobtn').disabled = false;
		document.getElementById('gobtn').value = "View Insurance Summary";	

	} else {
		alert("Invalid action value.");
	}
} // end of ChangedWhat()
	
function ProcessClick()
{
	// Validate Selections
	var dowhat = RadioGet(document.adiUtilities["dowhat"]);	
	if (!(dowhat > "")) {
		alert("Please select what you wish to do.");
		return;
	}
/*
	if (dowhat == "delinquencies" || dowhat == "paymentinfo") {
		var inpfile = document.getElementById("inpFile").value;
		if (!(inpfile > "")) {
			alert("You must select an input file.");
			return;
		}
	}
*/

	if (dowhat == "spclasmts") {
		var txt = 'If you click OK, the "Special Assessment in Last Year" info for all associations '
			+ "will be reviewed and, where necessary, updated.\n\n"
			+ "Click OK to continue or Cancel to abort.";
		if (!(confirm(txt))) return;
	}
	
	if (dowhat == "insdates") {
		var txt = "If you click OK, we'll show you a list of associations that have expired Property Insurance policies.\n\n"
			+ "Click OK to continue or Cancel to abort.";
		if (!(confirm(txt))) return;
	}
	SubmitIt(dowhat);
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	document.adiUtilities.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>
<body>
<div class="container">

<form enctype="multipart/form-data" name="adiUtilities" action="adiUtilities.php" method="post">
<input type="hidden" id="MAX_FILE_SIZE" name="MAX_FILE_SIZE" value="25000000">

<?php
	PageHeader('Client Utilities');
	if ($err > '') { 
		$err = '<br>' . $err . '<br><br>';
		$lnk = "'adiMain.php'";
		$txt = "Main Menu";
		$err .= '<a href="javascript: window.location.replace(' . $lnk . ')">' . $txt . '</a>';
		die($err);
	} 
?>

<input type="hidden" name="action" id="action" value="<?php echo $action;?>"  />
    
<table style="width:99%">
    <tr>
		<td class="bigblue"><?php echo $camname;?></td>
		<td style="text-align:right; height: 30px;"><a href="javascript: SubmitIt('cancel')">Main Menu&nbsp;</a></td>
    </tr>
<!--
    <tr>
    	<td colspan="2" style="color:red; height:42px; vertical-align:middle">
    		<b>Note! Imported files must be comma-delimited ASCII (.csv or .txt).<br>
    		If Excel (.xls or .xlsx), please save as .csv before uploading.</b>
    	</td>
    </tr>
-->
</table>

<table style="font-size:larger">
    <tr>
    	<td style="height:5px; width:10px"></td>
    	<td style="height:5px"></td>
    </tr>
    <tr>
		<td colspan="2" style="height:36px; vertical-align:top; font-size:large; color:rgb(#a00000)"><b>What do you want to do?</b></td>
	</tr>
<!--
    <tr>
		<td>&nbsp;</td>
		<td><input type="radio" name="dowhat" id="dowhat" value="delinquencies" 
			onclick="ChangedWhat()" 
			<?php // if ($dowhat == "delinquencies") echo 'checked ';?>>Import Association Delinquency Info
		</td>
    </tr>
    <tr>
		<td>&nbsp;</td>
		<td><input type="radio" name="dowhat" id="dowhat" value="paymentinfo" 
			onclick="ChangedWhat()" 
			<?php // if ($dowhat == "paymentinfo") echo 'checked ';?>>Import Home Fees Info
		</td>
    </tr>

	<tr id="insSum">
		<td>&nbsp;</td>
		<td><input type="radio" name="dowhat" id="dowhat" value="inssummary" 
			onclick="ChangedWhat()" 
			<?php if ($dowhat == "inssummary") echo 'checked ';?>>&nbsp;View Insurance Settings for All Associations
    </tr>
-->
    <tr id="cmiIns">
		<td>&nbsp;</td>
		<td><input type="radio" name="dowhat" id="dowhat" value="insexport" 
			onclick="ChangedWhat()" 
			<?php if ($dowhat == "insexport") echo 'checked ';?>>&nbsp;Create Insurance Spreadsheet for Downloading
		</td>
    </tr>

	<tr id="expIns">
		<td>&nbsp;</td>
		<td><input type="radio" name="dowhat" id="dowhat" value="insdates" 
			onclick="ChangedWhat()" 
			<?php if ($dowhat == "insdates") echo 'checked ';?>>&nbsp;Check for Expired Property Insurance Policies
    </tr>

    <tr id="spclAsmts">
		<td>&nbsp;</td>
		<td><input type="radio" name="dowhat" id="dowhat" value="spclasmts" 
			onclick="ChangedWhat()" 
			<?php if ($dowhat == "spclasmts") echo 'checked ';?>>&nbsp;Examine Special Assessments
		</td>
    </tr>
	<tr id="inpRow">
    	<td>&nbsp;<br>&nbsp;</td>
    	<td>&nbsp;<br>
        	<input type="file" name="inpFile" id="inpFile" size="80">
        </td>
    </tr>
	<tr id="insRow">
		<td>&nbsp;</td>
		<td colspan=2 class="adiblue" style="padding-top:15px; padding-bottom:10px; font-size:85%; text-align:center">
			<i><?php echo $insdate;?></i>
		</td>
	</tr>

	<tr id="expRow">
    	<td>&nbsp;</td>
    	<td>
			<a href="<?php echo str_replace($siteroot, "", $outfile);?>">Download Insurance Spreadsheet (.csv)</a>
        </td>
    </tr>

   	<tr>
    	<td colspan="2" style="text-align:center"><br>
    		<input type="button" name="gobtn" id="gobtn" value="Process File" onclick="ProcessClick()">
    	</td>
    </tr>
    <tr><td colspan="2" style="height:10px">&nbsp;</td></tr>
</table>

<?php 
	if ($action == "delinquencies") { 
		$conn = ConnectDB();
		$sql = "SELECT ca_clients_id, ca_alias, ca_fin_delinq_30_count,"
			.	" (ca_fin_delinq_30_count / ca_units_conveyed) "
			.	"FROM ca1 "
			.	"INNER JOIN ca3 ON ca1.ca_id = ca3.ca_id "
			.	"INNER JOIN ca6 ON ca1.ca_id = ca6.ca_id "
			.	"WHERE ca1.ca_cam = " . $cam
			.	' AND ca_active = "Y"'
			.	" AND ca_units_conveyed IS NOT NULL"
			.	" AND ca_units_conveyed > 0"
			.	" AND ca_fin_delinq_30_count IS NOT NULL"
			.	" AND NOT (ca_fin_delinq_30_count / ca_units_conveyed) < 0.15 "
			.	"ORDER BY ca_alias";
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			echo '<p style="color:red; font-weight:bold; margin-top:5px">Query to fetch delinquencies over 15 percent failed:<br>&nbsp;&nbsp;' . mysqli_error($conn) . '</p>';
		} elseif (mysqli_num_rows($qry) == 0) {
			echo '<p style="font-weight:bold; text-align:center">None of the imported associations have a delinquency rate of 15 percent or more.</p>';
			mysqli_free_result($qry);
		} else { ?>
			<p style="font-weight:bold; margin-top:0px; margin-bottom:10px"><?php 
				echo mysqli_num_rows($qry) . ' '; ?>
				associations have a 30-day delinquency rate of 15 percent or more:
			</p>
			<table>
				<tr>
					<th>ID</th>
					<th>Association</th>
					<th>Homes</th>
					<th>Rate</th>
				</tr><?php
				while($row = mysqli_fetch_row($qry)) {
					echo '<tr>'
						. '<td style="text-align:right">' . $row[0] . '&nbsp;</td>'
						. '<td>' . $row[1] . '&nbsp;</td>'
						. '<td style="text-align:right">' . number_format($row[2]) . '&nbsp;</td>'
						. '<td style="text-align:right">' . number_format($row[3] * 100, 1) . "%</td>"
						. '</tr>';
				} 
				echo '<tr><td colspan="2" style="height:20px">&nbsp;</td></tr>'; ?>
			 	
			</table><?php
			mysqli_free_result($qry);
		}
		mysqli_close($conn);
	}
?>

<table id="notupdated">
<?php 
	if ($action == "paymentinfo" && $updates != $rows) { 
		$total = 0;
		$conn = ConnectDB(); ?>
			<tr>
				<td colspan="5"><b>The following records did not get updated:</b></td>
			</tr>
			<tr>
				<th style="width:10px">&nbsp;</th><th>CA</th><th>Acct</th><th>Owner</th><th>Reason</th>
			</tr>
	<?php
			$sql = 'SELECT * FROM cmi_fees WHERE NOT matched = "Y" '
				.	'ORDER BY prop, acct';
			$qry = mysqli_query($conn, $sql);
			if (!$qry) { ?>
				<tr>
					<td colspan="4" style="color:red; text-align:center">
						<b>Query to list unmatched homes failed.</b>
					</td>
				</tr>
		<?php
				
			} else {
				while($row = mysqli_fetch_assoc($qry)) {
					$total++;
					extract($row); ?>
					<tr>
						<td>&nbsp;</td>
						<td><?php echo str_pad($prop,4," ",STR_PAD_LEFT);?></td>
						<td><?php echo $acct;?></td>
						<td><?php echo $last;?></td>
						<td><?php if (!$ca > "") echo "CA not set up."; else echo "No home record for that acct.";?></td>
					</tr>
				<?php
				} ?>
			<tr>
				<td colspan="3" style="height:30px; vertical-align:bottom; text-align:right"><?php echo number_format($total,0);?></td>
				<td colspan="2" style="vertical-align:bottom">Total homes not updated.</td>
			</tr>
				<?php
				
			} // end of good query 
	mysqli_close($conn);			
	} // end of test for payment info
?>
</table>

<?php
	if (strlen($warns) > 0) {
		echo '<br><span class="adiblue" style="font-size:110%">';
		if ($action == "insdates") {
			echo '<b>Please update the Property Insurance settings for the following associations:</b></span>';
		} elseif ($action == "spclasmts") {
			echo "<b>Please review the Special Assessment settings for the following associations:</b></span>";
		} else {
			echo "<b>Please review the following settings:</b></span>";
		}
		echo '<div style="padding-left:10px">' . substr($warns,4) . '</div>';
	}
?>

<script type="text/javascript">
	ChangedWhat();

	var ins = <?php if ($ins) echo 'true'; else echo 'false';?>;
	if (ins) {
		document.getElementById('cmiIns').style.display = "";
		document.getElementById('expIns').style.display = "";
		document.getElementById('insSum').style.display = "";
	} else {
		document.getElementById('cmiIns').style.display = "none"; 	
		document.getElementById('expIns').style.display = "none"; 
		document.getElementById('insSum').style.display = "none";
	}
</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
