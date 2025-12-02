<?php 
include_once("adiInclude.php");
SessionSet(false, "adiArchive");

$version = "Ver. 2023-06-28";

/*
	adiArchive.php
	
	Examines the selected website (adi or aditest, no matter which system runs the
	program) and displays a table on screen showing the file and space usage of each 
	CAM with a folder on the server, along with the files and space that qualify 
	for archiving.  Once examination is finished, the user is offered the option to 
	archive those files.
	
	As examinination is done, files that qualify for archiving are written into table
	archive_files, which is created in the database for the system being archived.
	Note that the cadocs subfolders are not examined unless that CA, or the entire CAM,
	has been deactivated and is being removed from the website. Inactive CAs and CAMs
	must have been deactivated before the archive date.
	
	This process is done as blocks of records, the number of which is determined by
	constant $filespercycle, to reduce the possibility of the page timing out. 
	
	A text file listing the files moved is also created in the root of the archive folder.
	
	All emails related to a specific CA are moved to a new subfolder named "emails" that 
	is created in the root of that CA's archive folder.  In the future, that folder will 
	be a subfolder for each CA and can be added to array $subfolders so that it is examined
	like all others.

	Other emails, e.g. for users, are placed into ~emails folder in the root of the
	archive folder.	
	
	NOTE: Multi-office CAMs, like CMG (492, 573) have all of their associations
	located in the same CAM folder (/CMG/, in this case).  This will be the same 
	structure used in the archive. IF ONLY ONE OF THE OFFICES IS DEACTIVATED, THIS
	MAY OR MAY NOT RESULT IN ALL OF THE OFFICES, INCLUDING AN ACTIVE ONE, BEING 
	ARCHIVED. If the lowest cam_id (492, 573) is deactivated, that will happen.  
	If it's one of the higher numbers, only the deactivated CAs for the deactivated 
	cam_id will be moved, assuming that those CAs have been individually deactivated.
	
	After all qualifying files are successfully moved to the archive, the folders
	for the deactivated associations (first) and clients (after) are removed from 
	the website.
	
	NOTE: Page may time out!  If so, restart archive with same output file name.
	Program will then append the remaining files to the first archive. If this 
	happens repeatedly, reduce the value of constant $filespercycle and copy the
	revised page to the servers.
	
	NOTE: If page errors out on a single move, it is normally because the permissions for  
	the website folder do not allow deleting files. Contact host to get that resolved.
	
	2023-06-27
		Modified to ignore test system.
		Reduced files per cycle to 750 due to server errors.
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2021-01-16
		Better calculate time remaining on file and bytes.
	2021-01-13
		Display estimated time remaining as page is refreshed after each cycle.
	2021-01-11
		Instead of updating archived date in individual orders and emails records just
		  after they are successfully copied, one update is done for each group (now 1000) 
		  after the group has been successfully copied.
	2021-01-10
		Files were being deleted but not copied to archive. Changed rename() to use copy,
		  then verify there, then delete.
		Modified the archive_files table to include the order number so that, once copied,
		  the orders record can be updated with the archive date. This required changing
		  the ord_archived field from VARCHAR(1) to ord_archive_file VARCHAR(16).
		The orders record will be updated when a file name ending in _01.pdf is found.
		Use the through date (part of the archive file name) for the email_archived date.
	2021-01-03
		Archive timed out. Changed filepercycle from 2500 to 1000.
	2019-08-01
		Final revisions. Still have issue with symbols being printed in front of right-
		  justified numbers at beginning of report lines.
	2019-07-27
		Reduced $filespercycle to 5,000 due to server timeout.
	2019-07-25
		Automatically copy the archive report to proper archivereports folder for the
		site being archived.
		Don't detail the files being copied or folders being removed on screen.
	2019-07-22
		Last report generated for the site selected can now be viewed by clicking the
		View Report link in upper right corner. The file is copied to the archivereports
		folder in site's root, overwriting any previous file of the same name, then copied
		to the running sites temp folder with the extension changed from ".log" to ".txt" 
		so that it can be opened by a browser. The temp folder file is then is then 
		automatically opened.
	2019-07-09
		Arrays created for client and emails files were far larger than expected, with
		  the 2 having over 100,000 entries.  Changed program to store the list in a table 
		  named `archive_files`, which is created in the database for the website being
		  archived. That table is then scanned in blocks of records and the files moved.
		  This also eliminates the need for indexes in the arrays.  The table has an
		  auto-increment index that begins with 1 versus 0, which actually easier to use.
	2019-07-02
		Added CAM table displayed on page to top of saved report.
	2019-06-24
		Added fields email_cam, email_ca, and email_archived to emails table. 
		Removed fields email_conn, email_trans_beg, email_trans_end, and email_end.
		For old records, cam and ca values were added by manual queries where applicable.
		Separate routine was run to update email_archived to 2019-05-31 if email was
		  previously archived. When archives are done from now own, email_archived will 
		  be updated to the archive date after each file is moved. 
	2019-06-21
		Screen presentation finished. Fixed fopen() systax error.
	2019-06-15
		Changed to do examine, then offer archiving.  This was necessary to confirm that  
		  the space available on the archive drive is sufficient to hold the files and
		  to eliminate the duplicate effort and time needed to do 2 examines. If not
		  enough space is available on the archive drive, the user is warned and 
		  archiving is not allowed.
	2019-06-08
		Examine logic is now complete and working correctly.
		To prevent timeouts, the Archive & Append functions now call the examine logic
		  first, as "analyze", which builds an array of files stored in the session.  
		  When that is complete, it tests for enough space on the output drive to hold 
		  the archived files. If not enough space, routine is halted. If enough, files 
		  are moved in groups of 10,000 with the page being submitted afterwards to 
		  process the next 10,000.
		If archive still times out, reduce constant $filespercycle.
	2019-06-07
		Redid way Examine is done.  It now includes deactivated CAMs and CAs, but does
		  not include that logic when calculating emails.
		The Archive logic is temporarily commented out to make degugging easier.
	2019-06-03
		Still timing out.  Added logging of files to a file versus the screen to see
		  if we can trap one producing problem.
		Allow for appending to already-existing archive file of same name.
	2019-06-01
		Never archive files in the cadocs association folder.  Exception is when entire
		  CAM or CA folder is archived.
	2019-05-22
		Modified routine so that unused folders could be removed after being archived.
	2019-05-10
		Corrected call to mysqli_select_db to include param for connection required
		  by upgrade to PHP 7.
	2017-08-02
		Removed	any SessionLink due to using global $sid.
	2017-07-30
		Added SessionSet(), SID to links, & fixed window.location's.
		Added adiInclude.js
	2017-04-13
		Made mysqli_ changes and added to new server.
	2017-04-11
		Working version deployed to test system.  Must be modified to be used
		on the new PHP 7 server by changing the mysql_ commands to mysqli_.
		
*/

if (!isset($_SESSION['sn_user_type']) || $_SESSION['sn_user_type'] != "System Admin") {
	die("You do not have rights to access this page.");
}

set_time_limit(0);  // This should, supposedly, prevent FastCGI timeout.  It did not.

PagePut("adiArchive.php");

/*
Credits: BitRepository.com
URL: http://www.bitrepository.com/web-programming/php/calculate-the-size-number-of-files-folders-of-a-directory.html
*/
class Directory_Calculator {
var $size_in;
var $decimals;
function calculate_whole_directory($directory)
{
	if (stripos($directory, "temp") !== false) {
		return array('size' => 0, 'files' => 0, 'folders' => 0);
	}
	if ($handle = opendir($directory)) {
		$size = 0;
		$folders = 0;
		$files = 0;
		while (false !== ($file = readdir($handle))) {
			if ($file != "." && $file != "..") {
				if(is_dir($directory.$file)) {
					$array = $this->calculate_whole_directory($directory.$file.'/');
					$size += $array['size'];
					$files += $array['files'];
					$folders += $array['folders'];
				} else {
					$size += filesize($directory.$file);
					$files++;
				}
			}
		}
		closedir($handle);
	}
	$folders++;
	return array('size' => $size, 'files' => $files, 'folders' => $folders);
}

function size_calculator($size_in_bytes)
{
	if($this->size_in == 'B') {
		$size = $size_in_bytes;
	} elseif($this->size_in == 'KB') {
		$size = (($size_in_bytes / 1024));
	} elseif($this->size_in == 'MB') {
		$size = (($size_in_bytes / 1024) / 1024);
	} elseif($this->size_in == 'GB') {
		$size = (($size_in_bytes / 1024) / 1024) / 1024;
	}
	$size = round($size, $this->decimals);
	return $size;
}

function size($directory)
{
	$array = $this->calculate_whole_directory($directory);
	$bytes = $array['size'];
	$size = $this->size_calculator($bytes);
	$files = $array['files'];
	$folders = $array['folders'] - 1; // exclude the main folder
	return array('size'    => $size,
	'files'   => $files,
	'folders' => $folders);
}
} // end of class

function AddFolderFiles($cam='')
{
	// Only called for CAMs that have a folder on the server.
	
	global $aryCAMs, $aryCAs, $camassns, $camdeact, $camfiles, $camfreed, 
		$syspath, $enddate, $subfolders, $dbc;
		
	if (strlen($cam) == 0) 	die("<br>** No CAM passed to function AddFolderFiles().");
	if (is_numeric($cam)) 	die("<br>** Numeric CAM Code (" . $cam . ") passed to AddFolderFiles().");

	$endtime = strtotime($enddate);
	
	// Set flag for old CAM. If true, ALL files for that cam will be archived.
	$camall = $aryCAMs[$cam]['cam_archive'] == 'Y';
	
	// Get array of all folders for this CAM.
	$campath = $syspath . $cam;
	$folders = GetSubFolders($campath);
	arsort($folders);
	foreach ($folders as $path) {
	// D:/wwwroot/aditest/clients/TST/1075/cadocs
		$ele = explode("/", $path);
		if (count($ele) > 5) {
			// there is a CA level folder
			$ca = $ele[5];
		} else {
			$ca = "(none)";
		}
		// see if CA is deactivated
		$caall = is_numeric($ca) && array_key_exists($ca, $aryCAs);
		if ($camall) $caall = true;
			
		if (count($ele) == 6 && is_numeric($ca)) {
			// this is a CA folder
			$camassns++;
			if ($caall) $camdeact++;
		}
		if (count($ele) > 6 && is_numeric($ca)) {
			// this is a CA subfolder
			$movefile = in_array($ele[6], $subfolders);
		} else {
			$movefile = false;
		}
		if ($caall) $movefile = true;
		if (count($ele) == 5 && !$camall) {
			// this is a file in the CAM root & CAM is not deactivated.
			$movefile = false;
		}
		$files = scandir($path);
		foreach ($files as $file) {
			if ($file == "." || $file == "..") {
				// skip these
			} elseif (is_dir($path . "/" . $file)) {
				// this is a subfolder entry. It already has, or will be,
				//	processed on another pass through the folders loop.
				clearstatcache();
			} else {
				// this is a file, not a folder.
				clearstatcache();
				// D:/wwwroot/adi/clients/1234/folder/...
				if (!$movefile) {
					// Logic above has determined this file is not supposed to be archived.
				} else {
					// process the file
					$file_time = filemtime($path . "/" . $file);
					clearstatcache();
					$old = $file_time < $endtime;
					if ($old || $caall || $camall) { 
						$file_size = filesize($path . "/" . $file);
						clearstatcache();
						$file_name = str_replace($syspath, '', $path) . "/" . $file;
						
						$ordnum = -1;
						if (stripos($file_name, "/reports/") !== false
						 || stripos($file_name, "/zips/") !== false) {
							// Get the order number. Match to pattern _99999999_
							$loc = strpos($file, "_");
							if ($loc !== false) { 
								$fn = substr($file, $loc);
								$loc = strrpos($fn, "_");
								if ($loc !== false) {
									$fn = substr($fn, 0, $loc + 1);
									if (strlen($fn) == 10 && substr($fn, 1, 1) == "0") {
										$fn = trim($fn, "_");
										$fn = ltrim($fn, "0");
										if (is_numeric($fn)) $ordnum = intval($fn);
									}
								}
							}
							
						} elseif (stripos($file_name, "/misc/") !== false) {
							// Misc docs are uploaded after order has been entered so
							//	they always have the order number in first 8 characters
							//	of the file name.
							$fn = substr($file, 0, 8);
							$fn = ltrim($fn, "0");
							if (is_numeric($fn)) $ordnum = intval($fn);
							
						} elseif (stripos($file_name, "/forms/") !== false) {
							// Blank Lender forms are uploaded with the user ID in front
							//	of "_BlankLender.pdf", but the user ID is not left padded
							//	with zeros. When the order is finalized, the file is 
							//	renamed to 8-digit order number.
							$loc = stripos($file, "_");
							if ($loc !== false && $loc == 8) {
								$fn = substr($file, 0, 8);
								$fn = ltrim($fn, "0");
								if (is_numeric($fn)) $ordnum = intval($fn);
							}
						} // end of path tests	
							
						AddToArchiveList($file_name, $cam, $ca, $ordnum, $file_size);				
						$camfiles++;
						$camfreed = $camfreed + $file_size;
					} // end of add to list.
				} // end of process the file.
			} // end of .., folder, or file.	
		} // end of foreach directory entry
	} // end of foreach for all folders
	
	// delete the arrays
	if (isset($folders))	unset($folders);
	if (isset($ele)) 		unset($ele);
	if (isset($files)) 		unset($files);
	
} // end of AddFolderFiles()

function AddToArchiveList($file='', $cam='', $ca=-1, $ord=-1, $size=0)
{
	global $dbc;
	
	// $cam will be blank for user emails.
	
	if (strlen($file) == 0) {
		echo '<br>** Function AddToArchiveList: No file name provided.';
		return;
	}
	
	$sql = 'INSERT INTO archive_files (file, cam, ca, ord, size) VALUES ('
		.	'"' . $file . '", "' . $cam . '", ' . $ca . ', ' . $ord . ', ' . $size . ' )';
	$qry = mysqli_query($dbc, $sql);
	if (!$qry) {
		echo '<br>Failed to insert ' . $file . ' into archive list. Job aborted.';
		$txt = "Function AddToArchiveList() - Failed to insert record into table archive_files:\r\n"
			. "  Error: " . mysqli_error($dbc) . "\r\n"
			. "  SQL: " . $sql . "\r\n";
		trigger_error($txt);
		mysqli_close($dbc);
		die();
	}
} // end of AddToArchiveList().

function ClearSessionVars()
{
	unset($_SESSION['arc_starttime']);
	unset($_SESSION['arc_clientfilesbefore']);
	unset($_SESSION['arc_clientsizebefore']);
	unset($_SESSION['arc_clientfilesafter']);
	unset($_SESSION['arc_clientsizeafter']);
	unset($_SESSION['arc_emailfilesbefore']);
	unset($_SESSION['arc_emailsizebefore']);
	unset($_SESSION['arc_emailfilesafter']);
	unset($_SESSION['arc_emailsizeafter']);
	unset($_SESSION['arc_diskspacebefore']);
	unset($_SESSION['arc_diskspaceafter']);
	unset($_SESSION['arc_archivespacebefore']);
	unset($_SESSION['arc_archivespaceafter']);
	unset($_SESSION['arc_totalclientfiles']);
	unset($_SESSION['arc_totalclientsize']);
	unset($_SESSION['arc_totalemailfiles']);
	unset($_SESSION['arc_totalemailsize']);
	unset($_SESSION['arc_totaldeletedfiles']);
	unset($_SESSION['arc_aryCAMs']);
	unset($_SESSION['arc_aryCAs']);
	unset($_SESSION['arc_next_record']);
	unset($_SESSION['arc_good_archive']);
	unset($_SESSION['arc_number_files']);
	unset($_SESSION['arc_avg_size']);
	unset($_SESSION['arc_bytes_so_far']);
}

function EndingStats()
{
	// Returns html string containing summary of archiving and space.

	global $syspath, $emailspath, $archiveto, $aryCAMs;

	// All sizes are stored in bytes until converted.
	
	$diskspaceafter = disk_free_space("D:");
	$_SESSION['arc_diskspaceafter'] = $diskspaceafter;
		
	$website = str_replace("clients/", "", $syspath);
	$txt = GetFolderStats($website);
	$a = explode("|", $txt);
	$websitesize = $a[1];
	unset($a);
	
	$archivespaceafter = disk_free_space(substr($archiveto, 0, 2));
	$_SESSION['arc_archivespaceafter'] = $archivespaceafter;
	
	$txt = GetFolderStats($syspath, "B");
	$a = explode("|", $txt);
	$clientfilesafter = $a[0];
	$clientsizeafter = $a[1];
	unset($a);
	$_SESSION['arc_clientfilesafter'] = $clientfilesafter;
	$_SESSION['arc_clientsizeafter'] = $clientsizeafter;
	
	$txt = GetFolderStats($emailspath, "B");
	$a = explode("|", $txt);
	$emailfilesafter = $a[0];
	$emailsizeafter = $a[1];
	unset($a);
	$_SESSION['arc_emailfilesafter'] = $emailfilesafter;
	$_SESSION['arc_emailsizeafter'] = $emailsizeafter;
	
	$txt = '';
	$filesmoved = 0;
	$filesdeleted = 0;
	$spacefreed = 0;
	foreach ($aryCAMs as $client => $a) {
		if ($client != "Emails") {
		
			if (!isset($aryCAMs[$client]['files_archived'])) {
				trigger_error('Bad index for files_archived: *' . $client . '*');
				echo '<br>* Bad index for files_archived for ~' . $client . '~ That total not accurate.';
			} else {
				$filesmoved = $filesmoved + $aryCAMs[$client]['files_archived'];
			}
			if (!isset($aryCAMs[$client]['files_deleted'])) {
				trigger_error('Bad index for files_deleted: *' . $client . '*');
				echo '<br>* Bad index for files_deleted for ~' . $client . '~ That total not accurate.';
			} else {
				$filesdeleted = $filesdeleted + $aryCAMs[$client]['files_deleted'];
			}
			if (!isset($aryCAMs[$client]['space_freed'])) {
				trigger_error('Bad index for space_freed: *' . $client . '*');
				echo '<br>* Bad index for space_freed for ~' . $client . '~ That total not accurate.';
			} else {	
				$spacefreed = $spacefreed + $aryCAMs[$client]['space_freed'];
			}
		}
	}
	
	$txt = "<b>Before Archiving:</b><br>"
		. "&ensp;&ensp;The server had " . FormatSize($_SESSION['arc_diskspacebefore']) 
			. " of free space.<br>"
		. "&ensp;&ensp;The client folders had " . number_format($_SESSION['arc_clientfilesbefore'],0)
			. " files using " . FormatSize($_SESSION['arc_clientsizebefore']) . " of space.<br>"
		. "&ensp;&ensp;The emails folder had " . number_format($_SESSION['arc_emailfilesbefore'],0)
			. " files using " . FormatSize($_SESSION['arc_emailsizebefore']) . " of space.<br>"
		. "&ensp;&ensp;The archive drive had " . FormatSize($_SESSION['arc_archivespacebefore']) 
			. " of space available.<br>";
	
	$emailsmoved = $aryCAMs['Emails']['files_archived'];
	$emailsdeleted = $aryCAMs['Emails']['files_deleted'];
	$emailsfreed = $aryCAMs['Emails']['space_freed'];
	$totalfilesmoved = $filesmoved + $emailsmoved + $filesdeleted + $emailsdeleted;
	$totalspacefreed = $spacefreed + $emailsfreed;
	
	$pmoved = number_format($filesmoved,0);
	$pdeleted = number_format($filesdeleted,0);
	$pemailsmoved = number_format($emailsmoved,0);
	$pemailsdeleted = number_format($emailsdeleted,0);
	$len = max(strlen($pmoved), strlen($pdeleted), strlen($pemailsmoved), strlen($pemailsdeleted));
	$len = $len + 2;
	
	$txt .= "<br><b>Affected Folders & Files:</b><br>"
		. FormatHTMLNumber($pmoved, $len)
		.	" Client files, including client emails, were moved.<br>"
		. FormatHTMLNumber($pdeleted, $len) 
		. " Client files were deleted, not archived. (Normally _Draft files.)<br>" 
		. FormatHTMLNumber($pemailsmoved, $len) 
		. " User emails were moved.<br>";
	if ($emailsdeleted > 0) {
		$txt .= FormatHTMLNumber($pemailsdeleted, $len) 
		. " User emails were deleted due to being previously archived.<br>";
	}
	$txt .= "<br>In total, " . number_format($totalfilesmoved, 0) 
		. " files were removed from the website freeing "
		. FormatSize($totalspacefreed) . " of space.<br>";
		
	$txt .= "<br><b>After Archiving:</b><br>"
		. "&ensp;&ensp;The client folders now have " . number_format($_SESSION['arc_clientfilesafter'],0)
			. " files using " . FormatSize($_SESSION['arc_clientsizeafter']) . " of space.<br>"
		. "&ensp;&ensp;The emails folder now has " . number_format($_SESSION['arc_emailfilesafter'],0)
			. " files using " . FormatSize($_SESSION['arc_emailsizeafter']) . " of space.<br>"
		. "&ensp;&ensp;The website now uses " . FormatSize($websitesize) . " of space.<br>"
		. "&ensp;&ensp;The website drive now has " . FormatSize($diskspaceafter) . " of free space.<br>"
		. "&ensp;&ensp;The archive drive now has " . FormatSize($archivespaceafter) 
			. " of space available.<br>";	
	return $txt;
} // end of EndingStats().

function FormatHTMLNumber($num, $len=11)
{
	// NOTE: if &nbsp; is used in combination with others, it will be ignored 
	//	leaving the line too short.
	// Otherwise, use a combination of &emsp; and &ensp;
	// &ensp; is a single-character width. &emsp is 2 characters wide.
	
	if (strlen($num) >= $len) return $num;
	
	$add = $len - strlen($num);

	while ($add > 0) {
		$num = '&ensp;' . $num;
		$add = $add - 1;
	}
	return $num;
} // end of FormatHTMLNumber

function GetFolderStats($fldr='', $fmt="B")
{		
/*
	Gets the current number of files and the total size of the folder.
	Returns bar delimited text of #files & size in $fmt.
	$fldr must be full, not relative, path.
	$fmt must be "B", "KB", "MB", or "GB".
*/
	// verify folder	
	if (strlen($fldr) == 0) {
		$txt = "Function GetFolderStats: No folder provided.";
		trigger_error($txt);
		die("<br>** " . $txt);
	} else {
		// Path must end in a "/". Following removes if there, then puts back.
		$fldr = trim($fldr, "/");
		$fldr .= "/";
		if (!is_dir($fldr)) {
			$txt = "Function GetFolderStats: Path provided is not a folder:\r\n"
				. "  " . $fldr . "\r\n";
			trigger_error($txt);
			$txt = str_replace("\r\n", '<br>', $txt);
			die("<br>** " . $txt);
		}
		clearstatcache();
	}
	
	// validate second param
	if ($fmt != "B" && $fmt != "KB" && $fmt != "MB" && $fmt != "GB") {
		$txt = "Function GetFolderStats: Invalid size type (" . $fmt . ")";
		trigger_error($txt);
		die("<br>** " . $txt);
	}
	
	$directory = $fldr;		// MUST end in "/"
	if ($fmt == "B") $decimals = 0;
	else $decimals = 2;
	$directory_size = new Directory_Calculator;
	$directory_size->size_in = $fmt;
	$directory_size->decimals = $decimals;
	
	// Get array containing stats.		
	$array = $directory_size->size($directory);
	$fsize = $array['size'];
	$ffiles = $array['files'];
	unset($array);
	clearstatcache();
	return $ffiles . "|" . $fsize;
} // end of GetFolderStats()

function FormatSize($size=0)
{
	// formats file size to KB, MB, or GB.
	if ($size > 1000000000) {
		$size = round($size/1000000000,2);
		return number_format($size,2) . " GB";
	}
	if ($size > 1000000) {
		$size = round($size/1000000,2);
		return number_format($size,2) . " MB";
	}
	$size = round($size/1000,2);
	return number_format($size,2) . " KB";
} // end of FormatSize()

function GetSubFolders($dir)
// Return an array with the list of sub directories of $dir
{
    $subDir = array();
    // Get and add directories of $dir
    $directories = array_filter(glob($dir), 'is_dir');
    $subDir = array_merge($subDir, $directories);
    // Foreach directory, recursively get and add sub directories
    foreach ($directories as $directory) {
    	$subDir = array_merge($subDir, GetSubFolders($directory.'/*'));
    }
    // Return list of sub directories
    return $subDir;
} // end of GetSubFolders()
    
function PrintReport()
{
	global $totals, $log;		
	
	if (strlen($totals) == 0) {
		echo "<br>** Function PrintReport() - No data in examination results.<br>";
		return;
	}
	
	$t = str_replace("<br>", "\r\n", $totals);
	$t = str_replace("<b>", "", $t);
	$t = str_replace("</b>", "", $t);
	$t = str_replace("&nbsp;", " ", $t);
	$t = str_replace("&thinsp;", " ", $t);
	$t = str_replace("&ensp;", " ", $t);
	$t = str_replace("&emsp;", "  ", $t);
	
	// Formatting for main table.
	$aryCells = array();
	$aryCells[0] = array( 6, STR_PAD_RIGHT);	// Code
	$aryCells[1] = array(30, STR_PAD_RIGHT);	// Name
	$aryCells[2] = array( 7, "center");			// Old CAM
	$aryCells[3] = array( 8, STR_PAD_LEFT);		// Assns In
	$aryCells[4] = array( 8, STR_PAD_LEFT);		// Files In
	$aryCells[5] = array(10, STR_PAD_LEFT);		// Space Used
	$aryCells[6] = array( 9, STR_PAD_LEFT);		// Old Assns
	$aryCells[7] = array( 9, STR_PAD_LEFT);		// Old Files
	$aryCells[8] = array(11, STR_PAD_LEFT);		// Space Avail
	
	// PrintTable() replaces everything between <table> tags with 
	//	formatted text.  Balance is left unchanged.
	$t = PrintTable($t, $aryCells, true);	
	
	// Correct line spacing before & after tables.
	$t = str_replace("Clients with folders now on server:",
		"Clients with folders now on server:\r\n", $t);
	$t = str_replace("Emails\r\n", "Emails", $t);
	$t = str_replace("Examination Summary -\r\n", "\r\nExamination Summary -\r\n", $t);
	$t = str_replace("&ensp;", " ", $t);
	$t = str_replace(chr(226) . chr(128) . chr(130), " ", $t);
	$t = str_replace(chr(226) . chr(128) . chr(131), " ", $t);
	$t = strip_tags($t);
	
	$t = html_entity_decode($t,ENT_QUOTES, "UTF-8");
	fwrite($log, $t);
	
} // end of PrintReport()

function PrintTable($t='', $a=array(), $lines=false)
{
/*
	Returns text in $t with next table converted from html to text.
	
	NO OTHER CHANGES ARE MADE TO $t.
	
	$a should contain ordered list of fields with width & alignment.
	If $lines is true, dashed lines are printed after first row and before last
	  row.  Width is determined by total of column sizes in $a, plus 2 blanks
	  between each column.
	NOTE: All colspans, styles, and any other formatting within a tag inside the 
	  table are ignored and stripped off. Cell width and right, left, or center 
	  padding is handled by info passed in $a.

	$a = array of cell specifications detailing width & alignment.
	$t = all remaining text
	$p = position (zero relative) in that text.
	$n = new position as text is being scanned from $p.
	$l = length of text being examined/replaced.
	$tbl = isolated table being formatted.
	$row = isolated table row.
	$cell = isolated row cell.
	$td = cell (<td>) being formatted.
	$w = width of cell being formatted.
*/	
	$first = $lines;	// used after first row is written to add dash line.
	$last = $lines;		// used before totals row is written to add dash line.
	
	// Test for no table.
	if (stripos($t, "<table") === false) {
		return $t;
	}
	
	// Determine width of dashed lines. (May or may not be used.)
	$w = 0;
	foreach ($a as $i => $ary) {
		$w = $w + $ary[0];
		if ($i != count($a) - 1) $w = $w + 2;
	}
	
	// isolate the first table encountered
	$p = stripos($t, "<table");
	$n = stripos($t, "</table>", $p+1);
	$tbl = substr($t, $p, $n-$p+8);
	
	// remove that table, replace with x's so that non-html info can be inserted there. 
	$t = str_replace($tbl, 'xxxx', $t);

	// remove text in isolated table to end of <table> tag
	$p = stripos($tbl, ">");
	$tbl = substr($tbl, $p+1);

	// set up loop to process rows
	$newtbl = "\r\n";	// rows are written here as created. Will replace 'xxxx' after creation.

	while (stripos($tbl, "</tr>") !== false) { 
		$p = stripos($tbl, "</tr>");
		$row = substr($tbl, 0, $p+5);  	// isolates the row.
		$tbl = substr($tbl, $p+5);		// removes that row from the current table
		
		// remove <tr> tags
		$p = stripos($row, ">");
		$row = substr($row, $p+1);
		$row = str_replace("</tr>", "", $row);
		
		// Cell (<td>) loop.
		$c = 0; 		// cell counter
		$newrow = '';	// this will be the cleaned data to print
		while (stripos($row, "</td>") !== false) {
			$p = stripos($row, "</td>") + 5;
			$cell = substr($row, 0, $p);				// isolates cell
			$row = substr($row, $p);					// removes that cell from the row.
			$p = stripos($cell, ">");					// finds end of <td>
			$cell = substr($cell, $p+1);				// removes <td> and style
			$cell = str_replace("</td>", "", $cell);	// removes </td>
			$cell = trim($cell);						// removes leading/trailing spaces.
			$cell = SavePrep($cell);					// converts text to html for replace
			$cell = str_replace('&nbsp;', ' ', $cell);	
			$cell = ReadPrep($cell);					// converts any html back to text.
			
			// Is this the last line?
			if ($last & stripos($tbl, "<tr") === false) {
				$newtbl .= str_repeat("-", $w) . "\r\n";
				$last = false;
			} 
			
			$s = $a[$c];
			
			// most numbers won't be > 10 in length, but names could be.
			if ($s[0] > 10) $cell = substr($cell, 0, $s[0]);

			if (strtolower($s[1]) == "center") {
				while (strlen($cell) < $s[0]) {
					$cell = ' ' . $cell . ' ';
				}
				$cell = substr($cell, 0, $s[0]);
			} else {			
				$cell = str_pad($cell, $s[0], " ", $s[1]);
			}
			
			$newrow = $newrow . $cell . "  ";
			$c++;
		} // end of td while
		
		$newtbl .= $newrow . "\r\n";
		if ($first) {
			$newtbl .= str_repeat("-", $w) . "\r\n";
			$first = false;
		}
	} // end of row while
	
	$t = str_replace('xxxx', $newtbl, $t);
	return $t;
}

function RemoveFolderTree($cam='', $ca='')
{
	// DO THE INDIVIDUAL DEACTIVATED CA FOLDERS FIRST, THEN THE DEACTIVATED CAMS!
	// If empty, removes $path and all its subfolders.  If a folder has files,
	//	it, and any folders above it, are left on server.
	// Load the list of folders and any subfolders for each element in the path
	//	to an array. Sort the array in descending order so that deepest paths
	//	are processed first.
	
	global $syspath;
	
	if (strlen($cam) == 0) {
		Report("** Function RemoveFolderTree: No CAM passed to function.", file);
		return false;
	}
	$path = $syspath . $cam;
	if (strlen($ca) > 0) $path .= "/" . $ca;
	
	if (!is_dir($path)) {
		clearstatcache();
		Report("** Function RemoveFolderTree: /" . $path . " is not a folder.", file);
		return false;
	}
	clearstatcache();

	$ok = true;
	$folders = GetSubFolders($path);
	arsort($folders);
	foreach ($folders as $fldr) {
		if (!rmdir($fldr)) {
			$prt = str_replace($syspath, "", $fldr);
			Report("<br>** Could not remove folder " . $prt, file);
			$ok = false;
		}
	}
	unset($folders);
	return $ok;				
} // end of RemoveFolderTree()

function Report($txt='', $to="page", $fail=false)
{
/* 
	Original reporting was to screen, so text lines contain '<br>'s and
	  '&nbsp;'s. These are replaced with "\r\n" and " " when written to file.
	$to determines if line is written to just file ("file"), just screen
	  ("page"), or to both ("both").
	if $fail is true, log and database are closed and die() is issued.
	It is assumed that log file already exists. It is opened at beginning
	  of the archive routine but NOT opened for examine.
*/
	global $logfile, $log, $dbc;
	
	if ($to == "page" || $to == "both") echo $txt;
	
	if ($to == "file" || $to == "both") {
		$rpt = str_replace("<br>", "\r\n", $txt);
		$rpt = str_replace("&nbsp;", " ", $rpt);
		$rpt = str_replace("&ensp;", " ", $rpt);
		$rpt = str_replace("&emsp;", "  ", $rpt);
		$rpt = str_replace(chr(226) . chr(128) . chr(130), " ", $rpt);
		$rpt = str_replace(chr(226) . chr(128) . chr(131), " ", $rpt);
		$rpt = strip_tags($rpt);
		fwrite($log, $rpt);
		if ($fail) fclose($log);
	}
	
	if ($fail) {
		mysqli_close($dbc);
		clearstatcache();
		die();
	}
} // end of Report()

$action = NullPost('action');

if ($action == "reset") {
	$action = '';
	unset($_POST);
	ClearSessionVars();
}
	
$sys 		= NullPost('sys', "adi");
$lnk 		= '';
$enddate 	= NullPost('enddate');
$reload		= NullPost('reload', 'N');
$msgtext 	= NullPost('msgtext');
$totals 	= NullPost('totals');
$firstpass	= NullPost('firstpass');
$archiveto	= NullPost('archiveto');
$oldarchive = NullPost('oldarchive');

// Must be Y for files to be moved. Hidden form field used
//	because JS must access and change.
$allowcopy	= NullPost('allowcopy');

if (strlen($enddate) == 0 || !GoodDate($enddate)) { 
	$y = date('Y', time()) - 2;
	$m = date('m', time());
	$enddate = $y . "-" . $m . "-01";
}

if (strlen($archiveto) == 0) {
	$archiveto = "K:/ADI_Archive_to_" . $enddate . "/";
}

$logfile = $archiveto . "Archive.log";
$emailarchive = $archiveto . "~Emails/";
$tempreport = '';

$aryOldArchives = array();

$archdrive = substr($archiveto, 0, 2);

if ($archdrive >= "K:") {
	$a = array();
	$drv = $archdrive;
	if ($handle = opendir($drv)) {
		while (false !== ($file = readdir($handle))) {
			if (is_dir($drv."/".$file)) {
				clearstatcache();
				if (substr($file,0,1) == "A") {
					if ($sys == "aditest" && substr($file, 0, 8) == "ADITest_") { 
						$a[] = $drv . "/" . $file;
					} elseif ($sys == "adi" && substr($file, 0, 4) == "ADI_") {
						$a[] = $drv . "/" . $file;
					}
				}
			} else {
				clearstatcache();
			}
		} // end of while
		closedir($handle);
		krsort($a);
		if (count($a) == 0) {
			$aryOldArchives[] = "(none)";
			$oldarchive = "(none)";
		} else {
			$aryOldArchives[] = "(Select)";
			foreach ($a as $f) {
				$aryOldArchives[] = $f;
			}
			if (strlen($oldarchive) == 0) $oldarchive = "(Select)";
		}
	} else {
		// couldn't open folder
		$action = "badarchdrive";
	} // end of selected drive is not available.
		
} else {
	$action = "badarchdrive";
} // end of archive drive test.
	
if (count($aryOldArchives) == 0) {
	$aryOldArchives[] = "(none)";
	$oldarchive = "(none)";
}

// after emails are moved to ca folders, add "emails" to this array.
$subfolders = array('forms', 'reports', 'zips');

$archerror = false;

$totclients = 0;
$totassns = 0;
$totdeact = 0;
$totfiles = 0;
$totspace = 0;
$totemails = 0;

$archivedCAMs = 0;

$syspath = "D:/wwwroot/" . $sys . "/clients/";
$emailspath = "D:/wwwroot/" . $sys . "/emails/";

// These are used for cycling files during archive.
$filespercycle = 750;		// Lower this value if timeouts still happen.

if (!isset($_SESSION['arc_clientfilesbefore'])) 	$_SESSION['arc_clientfilesbefore'] = 0;
if (!isset($_SESSION['arc_clientfilesafter'])) 		$_SESSION['arc_clientfilesafter'] = 0;
if (!isset($_SESSION['arc_clientsizebefore'])) 		$_SESSION['arc_clientsizebefore'] = 0;
if (!isset($_SESSION['arc_clientsizeafter'])) 		$_SESSION['arc_clientsizeafter'] = 0;
if (!isset($_SESSION['arc_emailfilesbefore'])) 		$_SESSION['arc_emailfilesbefore'] = 0;
if (!isset($_SESSION['arc_emailsizebefore'])) 		$_SESSION['arc_emailsizebefore'] = 0;
if (!isset($_SESSION['arc_emailfilesafter'])) 		$_SESSION['arc_emailfilesafter'] = 0;
if (!isset($_SESSION['arc_emailsizesafter'])) 		$_SESSION['arc_emailsizeafter'] = 0;

if (!isset($_SESSION['arc_diskspacebefore'])) 		$_SESSION['arc_diskspacebefore'] = 0;
if (!isset($_SESSION['arc_diskspaceafter'])) 		$_SESSION['arc_diskspaceafter'] = 0;
if (!isset($_SESSION['arc_archivespacebefore']))	$_SESSION['arc_archivespacebefore'] = 0;
if (!isset($_SESSION['arc_archivespaceafter'])) 	$_SESSION['arc_archivespaceafter'] = 0;

if (!isset($_SESSION['arc_totalclientfiles'])) 		$_SESSION['arc_totalclientfiles'] = 0;
if (!isset($_SESSION['arc_totalclientsize'])) 		$_SESSION['arc_totalclientsize'] = 0;
if (!isset($_SESSION['arc_totalemailfiles'])) 		$_SESSION['arc_totalemailfiles'] = 0;
if (!isset($_SESSION['arc_totalemailsize'])) 		$_SESSION['arc_totalemailsize'] = 0;
if (!isset($_SESSION['arc_totaldeletedfiles'])) 	$_SESSION['arc_totaldeletedfiles'] = 0;

if (!isset($_SESSION['arc_aryCAMs'])) 				$_SESSION['arc_aryCAMs'] = array();
if (!isset($_SESSION['arc_aryCAs'])) 				$_SESSION['arc_aryCAs'] = array();

if (!isset($_SESSION['arc_next_record'])) 			$_SESSION['arc_next_record'] = 1;
if (!isset($_SESSION['arc_number_files'])) 			$_SESSION['arc_number_files'] = 0;
if (!isset($_SESSION['arc_avg_size'])) 				$_SESSION['arc_avg_size'] = 0;
if (!isset($_SESSION['arc_bytes_so_far'])) 			$_SESSION['arc_bytes_so_far'] = 0;
if (!isset($_SESSION['arc_starttime'])) 			$_SESSION['arc_starttime'] = 0;

$clientfilesbefore = 	$_SESSION['arc_clientfilesbefore'];
$clientfilesafter = 	$_SESSION['arc_clientfilesafter'];
$clientsizebefore = 	$_SESSION['arc_clientsizebefore'];
$clientsizeafter = 		$_SESSION['arc_clientsizeafter'];
$emailfilesbefore = 	$_SESSION['arc_emailfilesbefore'];
$emailsizebefore = 		$_SESSION['arc_emailsizebefore'];
$emailsizeafter = 		$_SESSION['arc_emailsizeafter'];
$emailfilesafter = 		$_SESSION['arc_emailfilesafter'];
$diskspacebefore = 		$_SESSION['arc_diskspacebefore'];
$diskspaceafter = 		$_SESSION['arc_diskspaceafter'];
$archivespacebefore = 	$_SESSION['arc_archivespacebefore'];
$archivespaceafter = 	$_SESSION['arc_archivespaceafter'];
$totalclientfiles = 	$_SESSION['arc_totalclientfiles'];
$totalclientsize = 		$_SESSION['arc_totalclientsize'];
$totalemailfiles = 		$_SESSION['arc_totalemailfiles'];
$totalemailsize =		$_SESSION['arc_totalemailsize'];
$totaldeletedfiles = 	$_SESSION['arc_totaldeletedfiles'];
$next_record = 			$_SESSION['arc_next_record'];
$aryCAMs = 				$_SESSION['arc_aryCAMs'];
$aryCAs = 				$_SESSION['arc_aryCAs'];
$number_files = 		$_SESSION['arc_number_files'];
$starttime = 			$_SESSION['arc_starttime'];
$avg_size =				$_SESSION['arc_avg_size'];
$bytes_so_far =			$_SESSION['arc_bytes_so_far'];

$camassns = 0;
$camdeact = 0;
$camfiles = 0;
$camemails = 0;
$camspace = 0;

// Connect to correct database. Don't use normal ConnectDB() because
//  it selects the database based on system being used.
// Connection remains open until end of PHP code or error occurs.

$hostname	= '127.0.0.1';
$username	= 'remote';
$password	= 'wild&wooly';
$dbid 		= $sys;
$dbc = mysqli_connect($hostname, $username, $password);
if (!$dbc) die ("<br>Could not connect to database host.");
if (!mysqli_select_db($dbc, $dbid)) die('<br>Could not select ' . $dbid . ' database.');

/*
NOTE: 
	Variable action tells code what routine to run as it falls through the code.
	Variable reload causes page to be resubmitted at the bottom of the code. When
	  'N', this allows for user input, button clicks, etc.  If 'Y', page is 
	  resubmitted regardless of value of variable action. Value is set to 'Y' by
	  a button click (Examine or Archive) and is only set back to 'N' if user input 
	  is needed, an error occurrs, or the called routines have been executed.
	Variable firstpass is used for each routine to allow display of screen messages
	  before the code for that routine is actually executed.
*/

if ($action == "clear") {
	$msgtext = '';
	$totals = '';
	$action = '';
}

if ($action == "examine") {
	// This gets the totals for the various drives/main folders and builds the
	//	session data needed for processing.
	if ($firstpass == 'Y') {
		$firstpass = 'N';
		$txt = "<b>Examining ";
		$txt .= "Live System drives and folders...</b>";
		$msgtext = $txt;
		$totals = '';
		
	} else {
		$starttime = time();
		$_SESSION['arc_starttime'] = $starttime;
		
		// Get the file counts and total sizes of the clients folder and of the 
		//	emails folder.  All values are in bytes.
		$txt = GetFolderStats($syspath, "B");
		$a = explode("|", $txt);
		$clientfilesbefore = $a[0];
		$clientsizebefore = $a[1];
		$_SESSION['arc_clientfilesbefore'] = $clientfilesbefore;
		$_SESSION['arc_clientsizebefore'] = $clientsizebefore;
	
		$txt = GetFolderStats($emailspath, "B");
		$a = explode("|", $txt);
		$emailfilesbefore = $a[0];
		$emailsizebefore = $a[1];
		$_SESSION['arc_emailfilesbefore'] = $emailfilesbefore;
		$_SESSION['arc_emailsizebefore'] = $emailsizebefore;
		
		$diskspacebefore = disk_free_space("D:");
		$_SESSION['arc_diskspacebefore'] = $diskspacebefore;
					
		$archivespacebefore = disk_free_space(substr($archiveto, 0, 2));
		$_SESSION['arc_archivespacebefore'] = $archivespacebefore;
		
		// Create arrays for clients and associations.
		// Get list of CAMs and active status
		$sql = "SELECT cam_code, cam_alias, "
			.	"IF(cam_access_end IS NULL, 'N',"
			.	" IF(cam_access_end < '" . $enddate . "', 'Y', 'N'))"
			.	" AS cam_archive "
			.	"FROM cam ORDER BY cam_code";
		$qry = mysqli_query($dbc, $sql);
		if (!$qry) {
			$err = mysqli_error($dbc);
			$txt = "Query for CAMs failed:<br>&nbsp;&nbsp;" . $err 
				. "<br>&nbsp;&nbsp;SQL: " . $sql;
			Report($txt, "page", true);
		}
		while($row = mysqli_fetch_assoc($qry)) {
			$row = ReadPrep($row);
			extract($row);
			// There may be emails but no CAM files, or just a CAM folder,
			//	so add all CAMs.
			// Those without ANY files or folders will be deleted after emails
			//	have been processed.
			
			// Multi-office CAMs will have multiple entries returned by the 
			//	query. This prevents overwriting.
			if (!array_key_exists($cam_code, $aryCAMs)) {
				$aryCAMs[$cam_code] = array(
					'cam_alias'		=> $cam_alias, 
					'cam_there'		=> 'Y',
					'cam_archive'	=> $cam_archive,
					'assns_before'	=> 0,
					'files_before'	=> 0,
					'size_before'	=> 0,
					'deact_assns'	=> 0,
					'files_archived'=> 0,
					'files_deleted' => 0,
					'space_freed'	=> 0
				);
			}
		} // end of read while
		mysqli_free_result($qry);
		
		// Edit names of multi-office clients.
		foreach ($aryCAMs as $cam => $a) {
			$name = $a['cam_alias'];
			if (stripos($name, "-") !== false) {
				$name = trim(substr($name, 0, stripos($name, "-")));
				$name = $name . " (All)";
				$aryCAMs[$cam]['cam_alias'] = $name;
			}
		}
		
		$_SESSION['arc_aryCAMs'] = $aryCAMs;
	
		// Get list of deactivated CAs.
		$sql = "SELECT ca_id, cam_code FROM ca1 "
			.	"INNER JOIN cam ON ca_cam = cam_id "
			.	"WHERE ca_date_inactive IS NOT NULL"
			.	" AND ca_date_inactive < '" . $enddate . "'"
			.	"ORDER BY ca_id";
		$qry = mysqli_query($dbc, $sql);
		if (!$qry) {
			$err = mysqli_error($dbc);
			Report("Query for inactive CAs failed:<br>&nbsp;&nbsp;" . $err 
				. "<br>&nbsp;&nbsp;SQL: " . $sql, "page", true);
		}
		while($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			$aryCAs[$ca_id] = $cam_code;
		}
		mysqli_free_result($qry);
		$_SESSION['arc_aryCAs'] = $aryCAs;		
		
		$sql = 'DROP table IF EXISTS archive_files';
		$qry = mysqli_query($dbc, $sql);
		$sql = "CREATE table archive_files ( "
			. "`arc_id` INT NOT NULL AUTO_INCREMENT, "
			. "`file` VARCHAR(255) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL, "
			. "`cam` VARCHAR(8) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL, "
			. "`ca` INT NOT NULL DEFAULT -1, "
			. "`ord` INT NOT NULL DEFAULT -1, "
			. "`email` INT NOT NULL DEFAULT -1, "
			. "`size` BIGINT NOT NULL DEFAULT '0', "
			. "`success` VARCHAR(1) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL, "
			. "PRIMARY KEY (`arc_id`), INDEX (`file`), INDEX (`cam`), INDEX (`ca`), "
			. "INDEX (`ord`), INDEX (`email`), INDEX (`success`)) "
			. "ENGINE = InnoDB CHARSET=utf8 COLLATE utf8_general_ci";
		$qry = mysqli_query($dbc, $sql);
		if (!$qry) {
			echo '<br>** Unable to create the table needed for files to be archived. Job aborted.';
			$txt = "Unable to create table archive_files:\r\n"
				. "  Error: " . mysqli_error($dbc) . "\r\n"
				. "  SQL: " . $sql . "\r\n";
			trigger_error($txt);
			mysqli_close($dbc);
			die();
		}
		
		// Yes, we overwrite the current message ("Examining..") with this new one.
		$txt = "<b>Current Folders Stats:</b><ul style='margin-top:2px; margin-bottom:10px'>"
			. '<li>The server currently has ' . FormatSize($diskspacebefore) . ' of free space.</li>'
			. '<li>The clients folder currently has ' . number_format($clientfilesbefore, 0) 
				. ' files using ' . FormatSize($clientsizebefore) . ' of space.</li>'
			. '<li>The emails folder currently has ' . number_format($emailfilesbefore, 0)
				. ' files using ' . FormatSize($emailsizebefore) . ' of space.</li>'
			. '<li>The selected archive drive currently has ' . FormatSize($archivespacebefore) 
				. ' of free space.</li></ul>';
				
		$msgtext = $txt;
		$totals = '<b>Scanning for client files that qualify for archiving...</b>';
		$action = 'examine2';
		$firstpass = 'Y';
	} // end of firstpass = 'N'.
} // end of examine	

if ($action == 'examine2') {
	// This counts the files & folders, adds that info to $aryCAMs, 
	//	creates table archive_files, and adds the list of files to it.
	// Displays table with stats on screen.
	if ($firstpass == 'Y') {
		// messages are set above in examine. Just resubmit so that they show.
		$firstpass = 'N';
	} else {
		$totclients = 0;
		$totcamdeact = 0;
		$totassns = 0;
		$totdeact = 0;
		$totqualfiles = 0;
		$totspacefreed = 0;
		$totemails = 0;
		$totemailsspace = 0;
		$totspace = 0;

		foreach ($aryCAMs as $client => $ary) {
			// test for folder being on server.
			if (!is_dir($syspath . $client)) {
				// No CAM folder on server.
	 			clearstatcache();
	 			$aryCAMs[$client]['cam_there'] = "N";
	 			
	 		} else {
	 			// CAM folder is there.
				clearstatcache();
	 			$totclients++;
	 			$archiveCAM = $ary['cam_archive'] == 'Y';
	 			if ($archiveCAM) $archivedCAMs++;
	 			
				$txt = GetFolderStats($syspath . $client, "B");
				$a = explode("|", $txt);
	 			$aryCAMs[$client]['files_before'] = $a[0]; 
	 			$aryCAMs[$client]['size_before'] = $a[1];
				unset($a);
				
	 			$camassns = 0;
	 			$camdeact = 0;
	 			$camfiles = 0;
	 			$camfreed = 0;
	 			
				// AddFolderFiles() adds to the associations, deactivated CAs, files 
				//  quaifying for archiving, and space used by those files. It inserts
				//  a record for each qualifying file into table archive_files.
	 			AddFolderFiles($client);
	 			
	 			$aryCAMs[$client]['assns_before'] = $camassns;
	 			$aryCAMs[$client]['deact_assns'] = $camdeact;	 			
	 			$aryCAMs[$client]['files_before'] = $camfiles;
	 			$aryCAMs[$client]['space_before'] = $camfreed;  // Bytes
	 			
				if ($camassns == 0) $aryCAMs[$client]['cam_archive'] = "Y";
	 			
	 		} // end of cam folder there
		} // end of clients array foreach
		
		// add entry to array for emails.
		$aryCAMs['Emails'] = array(
			'cam_alias' 	=> 'User Emails', 
			'cam_there'		=> 'Y',
			'cam_archive' 	=> 'N',
			'assns_before' 	=> 0,
			'files_before' 	=> $emailfilesbefore,
			'size_before'	=> $emailsizebefore,
			'deact_assns'	=> 0,
			'files_archived'=> 0,
			'files_deleted' => 0,
			'space_freed'	=> 0
		);
		$_SESSION['arc_aryCAMs'] = $aryCAMs;
		$action = 'examine3';
		$firstpass = 'Y';
	} // end of firstpass = 'N'
}

if ($action == 'examine3') {
	if ($firstpass == 'Y') {
		$totals = "<b>Checking for emails that qualify for archiving...</b>";
		$firstpass = 'N';
		
	} else {
		// scan emails folder for files older than archive date.
		// break out ID from file name and use that to query table
		// and insert record into archive_files.
		$f = scandir($emailspath);
		if (!$f) {
			echo "<br>** Failed to get list of email files.<br>";
			mysqli_close($dbc);
			die($err);
		}
		if (count($f) == 0) {
			echo "<br>** No email files found.<br>";
		} else {
			foreach($f as $fn) {
				if ($fn != "." && $fn != "..") {
					$dte = filectime($emailspath.$fn);
					if ($dte === false) {
						mysqli_close($dbc);
						die("ctime failed for " . $emailspath . $fn);
						
					} elseif ($dte < strtotime($enddate)) {
						$eID = str_ireplace(".html", "", $fn);
						$loc = stripos($eID, "0");
						$typ = substr($eID, 0, $loc);
						$eID = substr($eID, $loc);
						$eID = ltrim($eID, "0");
						$eSize = filesize($emailspath . $fn);
						
						if ($typ == "Ins" || $typ == "Pwd" || $typ == "Reg" || $typ == "Usr") {
							$sql = "INSERT INTO archive_files (file, cam, email, size) "
								.	'SELECT "' . $fn . '", "Emails", ' . $eID . ', ' . $eSize;
						} else { 
							$sql = "INSERT INTO archive_files (file, cam, ca, ord, email, size) "
								.	'SELECT "' . $fn . '", '
								.	'IF(ISNULL(cam_code), "Emails", cam_code), email_ca, email_order, ' 
								. 	$eID . ', ' . $eSize
								.	" FROM emails"
								.	" LEFT JOIN cam ON cam_id = email_cam "
								.	"WHERE email_id = " . $eID;	
						}
						$qry = mysqli_query($dbc, $sql);
						if (!$qry) {
							$err = mysqli_error($dbc);
							trigger_error("Failed to insert archive info for email " . $fn . ":\r\n"
								. "  Err: " . $err . "\r\n  SQL: " . $sql . "\r\n");
							echo "<br>** Failed to insert archive info for email " . $fn . '<br>';
							mysqli_close($dbc);
							die();
						}					
					} // end of file date qualifies
				} // end of not . or ..
			} // end of foreach email file
		} // end of email files found
		
		// Query the archive_files table for summary of files and sizes
		$sql = 'SELECT cam AS aCAM, COUNT(arc_id) AS aFiles, SUM(size) AS aSize,'
			.	' SUM(IF(email > -1, 1, 0)) AS eFiles, SUM(IF(email > -1, size, 0)) AS eSize '
			.	'FROM archive_files GROUP BY cam';
		$qry = mysqli_query($dbc, $sql);
		if (!$qry) {
			trigger_error("Query to count files to be archived failed:\r\n"
				. "  Err: " . mysqli_error($dbc) . "\r\n  SQL: " . $sql . "\r\n");
			echo "<br>** Failed to get sum of files by client.<br>";
			mysqli_close($dbc);
			die();
		}
		
		while ($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			if ($aCAM == 'Emails') {
				$aryCAMs['Emails']['files_archived'] = $aryCAMs['Emails']['files_archived'] + $aFiles;
				$aryCAMs['Emails']['space_freed'] = $aryCAMs['Emails']['space_freed'] + $aSize;
			} else {
 				$aryCAMs[$aCAM]['files_archived']	= $aFiles - $eFiles; 
 				$aryCAMs[$aCAM]['space_freed'] 	= $aSize - $eSize;
 				$aryCAMs['Emails']['files_archived'] = $aryCAMs['Emails']['files_archived'] + $eFiles;
				$aryCAMs['Emails']['space_freed'] = $aryCAMs['Emails']['space_freed'] + $eSize;
 			}
		} // end of read while	
		mysqli_free_result($qry);
		
		// Scan array and flag entries that don't have any files.
		foreach ($aryCAMs as $cam => $a) {
			if ($a['cam_there'] == "N") 		$aryCAMs[$cam]['cam_archive'] = "X";
		}
		$_SESSION['arc_aryCAMs'] = $aryCAMs;
		$action = 'examine4';
		$firstpass = 'N';
			
	} // end of firstpass = 'N'		
} // end of examine3

if ($action == 'examine4') {
	// no need for firstpass test
	$totcams = 0;
	$totdcam = 0;
	$totassns = 0;
	$totfiles = 0;
	$totspace = 0;
	$totdeact = 0;
	$totarcvd = 0;
	$totfreed = 0;
	
	$msgtext = '';	// clears the "message" text.
		
	// create new totals section text
	$totals = date('D, M j, Y H:i:s T', time()) . '<br><br>';
	$totals .= "<b>Clients with folders now on server:</b>";
	$totals .= "<table style='margin-top:5px; margin-left:15px'>"
		."<tr style='font-weight:bold'>";
	$totals .= "<td style='border-bottom:2px solid black'>Code</td>"
		."<td style='border-bottom:2px solid black'>Name</td>"
		."<td style='text-align:center; border-bottom:2px solid black'>Old CAM</td>"
		."<td style='text-align:right;padding-right:5px;border-bottom:2px solid black'>Assns In</td>"
		."<td style='text-align:right;padding-right:5px;border-bottom:2px solid black'>Files In</td>"
		."<td style='text-align:right;padding-right:5px;border-bottom:2px solid black'>Space Used</td>"
		."<td style='text-align:right;padding-right:5px;border-bottom:2px solid black'>Old Assns</td>"
		."<td style='text-align:right;padding-right:5px;border-bottom:2px solid black'>Old Files</td>"
		."<td style='text-align:right;border-bottom:2px solid black'>Freed Space</td></tr>";
	
	foreach ($aryCAMs as $code => $a) {
		if ($a['files_before'] > 0) {
			$totals .= "<tr>"
				."<td style='padding-right:5px'>" . $code . "</td>"
				."<td>" . $a["cam_alias"] . "</td>"
				."<td style='text-align:center'>";
			if ($a["cam_archive"] == "Y") $totals .= "Y";
			else $totals .= "&nbsp;";
			$totals .= "</td>"
				."<td style='text-align:right;padding-right:5px'>";
				if ($code == 'Emails') $totals .= "--";
				else $totals .= number_format($a["assns_before"], 0);
			$totals .= "</td>"
				."<td style='text-align:right;padding-right:5px'>"
					. number_format($a["files_before"], 0) . "</td>"
				."<td style='text-align:right;padding-right:5px'>" 
					. FormatSize($a["size_before"]) . "</td>"
				."<td style='text-align:right;padding-right:5px'>";
				if ($code == 'Emails') $totals .= "--";
				else $totals .= number_format($a["deact_assns"], 0);
			$totals .= "</td>"
				."<td style='text-align:right;padding-right:5px'>" 
					. number_format($a["files_archived"], 0) . "</td>"
				."<td style='text-align:right'>" 
					. FormatSize($a["space_freed"]) . "</td></tr>";

			if ($code != 'Emails') $totcams++;
			if ($a["cam_archive"] == "Y") $totdcam++;
			$totassns = $totassns + $a['assns_before'];
			$totfiles = $totfiles + $a['files_before'];
			$totspace = $totspace + $a['size_before'];
			$totdeact = $totdeact + $a['deact_assns'];
			$totarcvd = $totarcvd + $a['files_archived'];
			$totfreed = $totfreed + $a['space_freed'];
		} // end of files_before > 0.		
	} // end of foreach for aryCAMs.
	
	$totals .= "<tr style='font-weight:bold'>";
	if ($totcams == 0) { 
		$totals .= "<td style='text-align:center;padding-top:5px;border-top:2px solid black'>" 
			. "--</td>";
	} else {
		$totals .= "<td style='text-align:right;padding-right:5px;padding-top:5px;border-top:2px "
			. "solid black'>" . $totcams . "</td>";
	}
	$totals .= "<td style='padding-top:5px;border-top:2px solid black'>Total CAMs Processed</td>"
		."<td style='text-align:center;padding-right:5px;padding-top:5px;border-top:2px solid black'>" 
			. number_format($totdcam,0) . "</td>"
		."<td style='text-align:right;padding-right:5px;padding-top:5px;border-top:2px solid black'>" 
			. number_format($totassns,0) . "</td>"
		."<td style='text-align:right;padding-right:5px;padding-top:5px;border-top:2px solid black'>" 
			. number_format($totfiles, 0) . "</td>"
		."<td style='text-align:right;padding-right:5px;padding-top:5px;border-top:2px solid black'>"
			. FormatSize($totspace) . "</td>"
		."<td style='text-align:right;padding-right:5px;padding-top:5px;border-top:2px solid black'>" 
			. number_format($totdeact, 0) . "</td>"
		."<td style='text-align:right;padding-right:5px;padding-top:5px;border-top:2px solid black'>" 
			. number_format($totarcvd, 0) . "</td>"
		."<td style='text-align:right;padding-top:5px;border-top:2px solid black'>"
			. FormatSize($totfreed) . "</td>";
	$totals .= "</tr></table><br>";
	
	$totals .= "<b>Examination Summary -</b><br>";
	$pdiskbefore = FormatSize($diskspacebefore);
	
	if ($totarcvd == 0 && $totdeact == 0) {
		$totals .= "&ensp;&ensp;"
			. '<b>There are no files that qualify for archiving or folders to be removed.</b><br>'
			. '&ensp;&ensp;The server has ' . $pdiskbefore . ' of free space.<br>';
		$msgtext .= "<b>There are no files to be archived or folders to be removed.</b>";
		$allowcopy = "X";
		
	} else {
		$ptotalfreed = FormatSize($totfreed);
		$parchivespace = FormatSize($archivespacebefore);
		$rpt = $totarcvd * 100;  	// Number of files times bytes used by each line.
		$freedplusreport = $totfreed + $rpt;
		$pfreedplusreport = FormatSize($freedplusreport);  // 123.45 GB
		$wid = max(strlen($ptotalfreed), strlen($parchivespace), 
			strlen($pfreedplusreport), strlen($pdiskbefore));
		$wid = $wid + 2;
		
		$pdiskbefore = FormatHTMLNumber($pdiskbefore, $wid);
		$ptotalfreed = FormatHTMLNumber($ptotalfreed, $wid);
		$parchivespace = FormatHTMLNumber($parchivespace, $wid);
		$pfreedplusreport = FormatHTMLNumber($freedplusreport, $wid);  // 123.45 GB

		$totals .= $pdiskbefore . " of free space now on the server.<br>"
			. $ptotalfreed . " of additional space will be available on the "
			. "server if this archive is done.<br>"
			. $parchivespace . " of free spaces is available on the archive drive.<br>";
		
		if ($freedplusreport > $archivespacebefore) {
			$totals .= '<span style="color:red; font-size:110%"><b>'
				. 'The archive drive does not have sufficient space for these files!</b></span><br>'
				. '<span style="color:red"><b>Contact host to get a new drive installed.'
				. '<b></span><br><br>';
			$allowcopy = 'N';
		} else {
			$allowcopy = 'Y';
		}
	} // end of not files = 0
	
	$starttime = $_SESSION['arc_starttime'];
	$thrutime = time();
	$elapsed = $thrutime - $starttime; // number of seconds used
	$hours = intval($elapsed / 60 / 60);
	$elapsed = $elapsed - ($hours * 60 * 60);
	$minutes = intval($elapsed / 60);
	$elapsed = $elapsed - ($minutes * 60);
	$seconds = $elapsed;
	$totals .= "<br>The examination took ";
	if ($hours > 0) $totals .= $hours . " hours ";
	$totals .= $minutes . " minutes " . $seconds . " seconds.<br>";
	
	if ($allowcopy == 'Y') {
		$projected_files = 11.78;
		$projected_bytes = 13783203;
		
		$totals .= '<br>Projected time to complete archiving:';
		$totals .= "<br>&emsp;Based upon " . $projected_files . " files per second: ";
		$elapsed = round($totarcvd / $projected_files, 0);
		$hours = intval($elapsed / 60 / 60);
		$elapsed = $elapsed - ($hours * 60 * 60);
		$minutes = round($elapsed / 60, 0);
		if ($hours > 0) {
			if ($hours == 1) $totals .= "1 hour and ";
			else $totals .= $hours . " hours and ";
		}
		$totals .= $minutes . " minutes";

		$totals .= "<br>&emsp;Based upon " . $projected_bytes . " bytes per second: ";
		$elapsed = round($totfreed / $projected_bytes, 0);
		$hours = intval($elapsed / 60 / 60);
		$elapsed = $elapsed - ($hours * 60 * 60);
		$minutes = round($elapsed / 60, 0);
		if ($hours > 0) {
			if ($hours == 1) $totals .= "1 hour and ";
			else $totals .= $hours . " hours and ";
		}
		$totals .= $minutes . " minutes";
	} // end of allow copy
	
	$totals .= '<br><br>';
	// This will result in waiting for user input.
	$action = 'examine_complete';	
	$reload = 'N';
} // end of examine4 

if ($action == 'archive' || $action == 'exists') {
	// Sets up the copy, initializes the log file, etc.
	
	if ($action == 'exists') {
		$action = 'archive';
		
	} elseif (is_dir($archiveto)) {
		clearstatcache();
		$action = 'exists';
	}
	
	if ($action == 'archive') {	
		if ($firstpass == 'Y') {
			// If archive folder is not there, create it.
			if (!is_dir($archiveto)) {
				// Create main archive folder.
				if (!mkdir($archiveto, 0777, true)) {
					Report('<br><br>** Could not create main archive folder.', "page", true);
				}
			}
			clearstatcache();
			
			// Open/create the log file.
			if (!file_exists($logfile)) {
				$log = fopen($logfile, "w");
			} else {
				$log = fopen($logfile, "a");
			}
			clearstatcache();
			if (!isset($log)) {
				mysqli_close($dbc);
				die("<br><b>Failed to open the log file for the archive. Archive aborted.</b>");
			}
						
			fwrite($log, $txt . "Live System Examination Results:\r\n");
			
			PrintReport();
	
			$starttime = time();
			$_SESSION['arc_starttime'] = $starttime;
			$_SESSION['arc_good_archive'] = true;
	
			fwrite($log, "\r\n" . $txt . " System archiving started at " 
				. date('Y-m-d H:i:s', $starttime) . "\r\n\r\n");
			
			// reset totals for cams
			foreach ($aryCAMs as $cam => $a) {
				$aryCAMs[$cam]['files_archived'] = 0;
				$aryCAMs[$cam]['files_deleted'] = 0;
				$aryCAMs[$cam]['space_freed'] = 0;
			}
			$_SESSION['arc_aryCAMs'] = $aryCAMs;
			
			$sql = "SELECT COUNT(*), SUM(`size`) FROM archive_files";
			$qry = mysqli_query($dbc, $sql);
			if (!$qry) {
				$txt = "Query to count files to be archived failed:\r\n"
					. "  Error: " . $mysqli_error . "\r\n";
				trigger_error($txt);
				Report("<br><br>** Query to count files to be archived failed. Archive aborted.",
					'both', true);
			}
			$row = mysqli_fetch_row($qry);
			$files = $row[0];
			$bytes = $row[1];
			mysqli_free_result($qry);
			$_SESSION['arc_number_files'] = $files;
			if ($files > 0) $avg = 0;
			else $avg = round($bytes / $files, 0);
			$_SESSION['arc_avg_size'] = $avg;
			
			if ($files == 0) {
				Report('<br>There are no files to archive.<br>', 'both');
				$firstpass = 'Y';
				$action = "archive3";
			} else {
				$firstpass = 'Y';
				$action = 'archive2';
				$totals = '';	// clears screen display of examination results.
			} // end of good query for number of files.
			
			fclose($log);
			
		} else {	
			mysqli_close($dbc);
			die("Firstpass should never be 'N' for action 'archive'.");
		}
	}
}

/*
	Moves files listed in table archive_files to archive drive.
	The initial screen message for files being processed is set when firstpass 
	  is 'Y', then updated by firstpass = 'N' just before it falls through to 
	  copy the next group. After all files have been copied, firstpass is changed
	  back to 'N' and action is set to archive3.
*/
if ($action == 'archive2') {
	$log = fopen($logfile, 'a');
	if (!$log) {
		mysqli_close($dbc);
		trigger_error($txt);
		echo "<br>** Could not open log file to record archived files. Archiving aborted.";
		die();
	}
	
	if ($firstpass == 'Y') {
		$files = $_SESSION['arc_number_files'];
		$end = $filespercycle;
		if ($end > $files) {
			$end = $files;
		} else {
			$msgtext = "Archiving can take a while, so please be patient.<br><br>";
		}
		$msgtext .= "Archiving files 1 - " . number_format($end,0) . " of " 
			. number_format($files, 0) . " files...";
		$firstpass = 'N';
	
	} else { 
		// firstpass is N 
		// After this pass is finished, $next_record is incremented by filespercycle
		$thru = $next_record + $filespercycle - 1;
		$files = $number_files;
		$email_count = 0;
		$err = '';
		$bytes_moved = 0;
		
		if ($thru >= $files) $thru = $files;
		
		if ($next_record == 1) {
			fwrite($log, "Archiving files older than " . $enddate . "...\r\n");
		}
		fwrite($log, "\r\n\r\nFiles " . number_format($next_record, 0)
			. " - " . number_format($thru, 0) . " of " . number_format($files, 0)
			. " files:");
		
		$sql = "SELECT * FROM archive_files "
			.	"WHERE arc_id >= " . $next_record . " AND arc_id <= " . $thru
			.	" ORDER BY arc_id";
		$qry = mysqli_query($dbc, $sql);
		if (!$qry) {
			$txt = "Failed when retrieving block of files to be archived:\r\n"
				. "  Error: " . mysqli_error($dbc) . "\r\n"
				. "  SQL: " . $sql . "\r\n";
			trigger_error($txt);
			$err = "<br>** Failed when retrieving block of files to be archived.<br>";
			
		} elseif (mysqli_num_rows($qry) == 0) {
			$txt = "No records returned by archive_files query:\r\n"
				. '  SQL: ' . $sql . "\r\n";
			trigger_error($txt);
			$err = "<br>** No records returned by archive_files query.<br>";
			
		} else {
			while($row = mysqli_fetch_assoc($qry)) {
				extract($row);
				$err = '';
				
				// Build path for infile.
				if ($email > 0) {
					$infile = $emailspath . $file;
				} else {
					$infile = $syspath . $file;
				}
				
				// Build path for outfile.
				if ($cam == "Emails") {
					// $emailarchive is K:/(folder)/~Emails/
					$path = $emailarchive;
					$outfile = $emailarchive . $file;
				} else {
					// $syspath is D:/wwwroot/(system)/clients/
					// $archiveto is K:/(folder)/	- NO "CLIENTS/"!
					// Table has CMG/1159/zips/CMG_00076650_01.zip
					// Infile is D:/wwwroot/(system)/clients/ + table entry.
					// For emails, $file contains only the file name, not the full path.
					if ($email > 0) {
						$outfile = $archiveto . "clients/" . $cam . "/" . $ca . "/emails/" . $file;
						
					} else {
						$outfile = $archiveto . "clients/" . $file;
					}
					$path = dirname($outfile);
					$path = str_replace("\\", "/", $path);
				}
	
				if (!is_dir($path)) {
					clearstatcache();
					if (!mkdir($path, 0777, true)) {
						$err = '<br>** Failed to create output folder ' . $path;
					} // end of not mkdir
				} // end of not is_dir
				clearstatcache();
				
				if (strlen($err) == 0) {
					// Qualifying "Draft" files are deleted, not moved.
					// Test below will also catch _DraftLender files.
					if (stripos($file, "_Draft") !== false) {
						if (!unlink($infile)) {
							$err = '<br>Could not delete Draft file ' . $inpath . "<br>";
						} else {
							$aryCAMs[$cam]['files_deleted'] = $aryCAMs[$cam]['files_deleted'] + 1;
							$aryCAMs[$cam]['space_freed'] = $aryCAMs[$cam]['space_freed'] + $size;
						}
					
					} elseif (file_exists($outfile)) {
						clearstatcache();
						Report("<br>** File " . $outfile . " already existed in archive.", 'file');
						if (!unlink($infile)) {
							$err = "<br>** Could not delete server copy of file already in archive: " 
								. $infile . "<br>";
						} else {
							$aryCAMs[$cam]['files_deleted'] = $aryCAMs[$cam]['files_deleted'] + 1;
							$aryCAMs[$cam]['space_freed'] = $aryCAMs[$cam]['space_freed'] + $size;
						}	
						
					} else {
						clearstatcache();
						if (!copy($infile, $outfile)) {
							$err = "<br>** Copy to archive failed for " . $infile 
								. " to " . $outfile . "<br>";
							clearstatcache();
						} else {
							clearstatcache();
							if (!is_file($outfile)) {
								$err = "<br>** No file in archive after copy of " . $infile 
									. " to " . $outfile . "<br>";
								clearstatcache();
							} else {
								if (!unlink($infile)) {
									$err = "<br>** Could not delete file " . $infile 
										. " after successful copy to archive.<br>";
									clearstatcache();
								} else {
									clearstatcache();
									$bytes_moved = $bytes_moved + $size;
									$aryCAMs[$cam]['files_archived'] = $aryCAMs[$cam]['files_archived'] + 1;
									$aryCAMs[$cam]['space_freed'] = $aryCAMs[$cam]['space_freed'] + $size;
									fwrite($log, "\r\n" . $file);
									
									// set the success flag
									$sql = 'UPDATE archive_files SET success = "Y" '
										. 'WHERE arc_id = ' . $arc_id;
									$qryA = mysqli_query($dbc, $sql);
									if (!$qryA) {
										$err = '<br>** Could not update success flag for item '
											.	$arc_id . ' in archive list.<br>';
										trigger_error("\r\n" . mysqli_error($dbc) . "\r\nSQL: " . $sql . "\r\n");
									} // end of good archive_list update query								
								} // end of good delete
							} // end of archive file is there
						} // end of good copy to archive
					} // end of not _Draft and file not already in archive
				} // end of no previous error
				
				if (strlen($err) > 0) break;
			} // end of read while
				
			mysqli_free_result($qry);
		} // end of good query
				
		$_SESSION['arc_aryCAMs'] = $aryCAMs;
		
		// Flag orders IN THIS GROUP as archived.
		// creating then loading the table, versus using select into, allows for an index.
		$sql2 = 'DROP TABLE IF EXISTS `archived_orders`';
		$qry2 = mysqli_query($dbc, $sql2);
		if (!$qry2) {
			trigger_error("Failed when dropping table for archived orders:\r\n"
				. "  Error: " . mysqli_error($dbc) . "\r\n"
				. "  SQL: " . $sql2 . "\r\n");
			$err = '<br>** Failed when dropping table for archived orders.<br>';
			mysqli_close($dbc);
			die();	
		}
		
		// allow this to happen even if there was an error above.
		$sql2 = 'CREATE TABLE `archived_orders` (`ordID` INT NOT NULL, PRIMARY KEY (`ordID`)) '
			. 	"ENGINE = InnoDB CHARSET=utf8 COLLATE utf8_general_ci";
		$qry2 = mysqli_query($dbc, $sql2);
		if (!$qry2) {
			trigger_error("Failed when creating table for archived orders:\r\n"
				. "  Error: " . mysqli_error($dbc) . "\r\n"
				. "  SQL: " . $sql2 . "\r\n");
			$err = '<br>** Failed when creating temp table for archived orders.<br>';
		} else {
			$sql2 = 'INSERT INTO `archived_orders` '
				.	'SELECT DISTINCT `ord` FROM archive_files '
				.	'WHERE arc_id >= ' . $next_record . ' AND arc_id <= ' . $thru
				.	' AND ord > -1 AND success = "Y"';
			$qry2 = mysqli_query($dbc, $sql2);
			if (!$qry2) {
				trigger_error("Failed when inserting archived orders into temp table:\r\n"
					. "  Error: " . mysqli_error($dbc) . "\r\n"
					. "  SQL: " . $sql2 . "\r\n");
				$err = '<br>** Failed when inserting archived orders into table.<br>';
			} else {
				$sql2 = 'UPDATE orders '
					.	'INNER JOIN archived_orders ON ord_id = ordID '
					.	"SET ord_archive_file = '" . date('Y-m-d', strtotime($enddate)) . "' ";
				$qry2 = mysqli_query($dbc, $sql2);
				if (!$qry2) {
					trigger_error("Failed when updating archived file dates for orders.\r\n"
						. "  Error: " . mysqli_error($dbc) . "\r\n"
						. "  SQL: " . $sql2 . "\r\n");
					$err = '<br>** Could not update archive date in orders.<br>';
				} // end of bad UPDATE
			} // end of good INSERT
		} // end of good CREATE TEMP
		
		// Flag emails in this group as archived.
		if (strlen($err) == 0) {
			// Flag emails in this group as archived.
			$sql2 = 'UPDATE emails '
				.	'INNER JOIN archive_files ON email_id = email '
				.	"SET email_archived = '" . date('Y-m-d', strtotime($enddate)) . "' "
				.	"WHERE arc_id >= " . $next_record . " AND arc_id <= " . $thru
				.	" AND success = 'Y'";
			$qry2 = mysqli_query($dbc, $sql2);
			if (!$qry2) {
				trigger_error("Failed when updating archived file dates for emails.\r\n"
					. "  Error: " . mysqli_error($dbc) . "\r\n"
					. "  SQL: " . $sql2 . "\r\n");
				$err = '<br>** Could not update archived date for emails.<br>';
			} // end of bad emails update query
		} // end of no errors before emails update
		
		// if error, show, log and abort
		if (strlen($err) > 0) {
			Report($err, 'both');
			$txt = EndingStats();
			echo $txt;
			
			$t = str_replace('&thinsp;', '&ensp;', $txt);
			$a = explode('<br>', $t);
			$out = '';
			foreach ($a as $l) {
				if (strpos($l, '&ensp;&ensp;&ensp;&ensp;&ensp;') !== false) $l = '&ensp;' . $l;
				$out .= $l . '<br>';
			}
			$rpt = str_replace("<br>", "\r\n", $out);
			$rpt = str_replace("&nbsp;", " ", $rpt);
			$rpt = str_replace("&ensp;", " ", $rpt);
			$rpt = str_replace("&emsp;", "  ", $rpt);
			$rpt = str_replace(chr(226) . chr(128) . chr(130), " ", $rpt);
			$rpt = str_replace(chr(226) . chr(128) . chr(131), " ", $rpt);
			$rpt = strip_tags($rpt);
//			$rpt = html_entity_decode($rpt,ENT_QUOTES, "UTF-8");
			fwrite($log, $rpt);
			fclose($log);
			mysqli_close($dbc);
			die();
		}
				
		// Is that all?
		if ($thru < $files) {
			$next_record = $thru + 1;
			$_SESSION['arc_next_record'] = $next_record;
			$bytes_moved = $_SESSION['arc_bytes_so_far'] + $bytes_moved;
			$_SESSION['arc_bytes_so_far'] = $bytes_moved;
			$timesofar = time() - $starttime;
			$msgtext = '<br>Time so far: ' . date("i:s", $timesofar) . '<br>';
			$thru = $thru + $filespercycle;
			if ($thru > $files) $thru = $files;
			$msgtext .= "<br>Archiving files " . number_format($next_record,0) . " - " 
				. number_format($thru, 0) . " of " . number_format($files,0) . "...";
				
			if ($next_record > 2) {
				$timeperfile = $timesofar / ($next_record - 1);
				$filesremaining = $files - $next_record;
				$timeremaining = intval($filesremaining * $timeperfile);
				$hoursremaining = intval($timeremaining / 60 / 60);
				$timeremaining = $timeremaining - ($hoursremaining * 60 * 60);
				$minsremaining = intval($timeremaining / 60);
				$txt = '<br>Estimated time to completion by Files remaining is ';
				if ($hoursremaining == 1) $txt .= "1 hour and ";
				elseif ($hoursremaining > 1) $txt .= $hoursremaining . " hours and ";
				$txt .= $minsremaining . " minutes.";
				$msgtext .= $txt;
				
				$total_bytes = $_SESSION['arc_totalclientsize'] + $_SESSION['arc_totalemailsize'];
				$bytes_remaining = $total_bytes - $bytes_moved;
				if ($bytes_moved > 0) {
					$bytes_per_sec = $timesofar / $bytes_moved;
					$timeremaining = intval($bytes_remaining * $bytes_per_sec);
					$hoursremaining = intval($timeremaining / 60 / 60);
					$timeremaining = $timeremaining - ($hoursremaining * 60 * 60);
					$minsremaining = intval($timeremaining / 60);
					$txt = '<br>Estimated time to completion by Bytes remaining is ';
					if ($hoursremaining == 1) $txt .= "1 hour and ";
					elseif ($hoursremaining > 1) $txt .= $hoursremaining . " hours and ";
					$txt .= $minsremaining . " minutes.<br>";
					$msgtext .= $txt;
				}
			}
		
			// leave action set to archive2
			// leave firstpass set to 'N'
		
		} else {
			Report("<br><br>The old files were archived successfully.<br>", 'file');
			$firstpass = 'Y';
			$action = 'archive3';
		}
	} // end of First Pass = 'N'
			
	fclose($log);
} // end of archive2		


if ($action == "archive3") {
	// remove any deactivated CAM and CA folders from the server.
	
	$log = fopen($logfile, 'a');
	if (!$log) {
		mysqli_close($dbc);
		echo "<br>** Could not open log file to record removed folders.";
		die();
	}
	
	if ($firstpass == 'Y') {
		// are there any folders to remove?
		$cams = 0;
		$cas = 0;
		$camary = array();
		foreach($aryCAMs as $client => $a) {
			if (!isset($aryCAMs[$client]['deact_assns'])) {
				trigger_error('Bad index for [deact_assns]: ' . $client);
			} else {
				$cas = $cas + $a['deact_assns'];
			}
			if (!isset($aryCAMs[$client]['cam_archive'])) {
				trigger_error('Bad index for [cam_archive]: ' . $client);
			} elseif ($a['cam_archive'] == 'Y') {
				$cams++;
			}
		}
		if ($cams + $cas == 0) {
			Report("<br>There were no old folders to be removed.<br>", "file");
			$cafolders = 0;
			$camfolders = 0;
			$firstpass = 'Y';
			$action = 'totals';
		} else {
			$msgtext .= "<br>Removing folders for deactivated clients and associations...<br>";
			$firstpass = 'N';
		} 
		
	} elseif ($firstpass == "N") {
		// firstpass is 'N'
		$camfolders = 0;
		$cafolders = 0;
		$msgtext = '';
		
		// Do CAs first.
		if (count($aryCAs) > 0) {
			Report("<br>Removing folders for deactivated CAs...<br>", "file");
			$msgtext = "<br>Removing folders for deactivated CAs...<br>";
			
			foreach ($aryCAs as $assn => $c) {
				$path = $syspath . $c . "/" . $assn;
				if (is_dir($path)) {
					clearstatcache();
					if (RemoveFolderTree($c, $assn)) {
						$cafolders++;
						$txt = "&nbsp;&nbsp;Removed folders for " . $c . " CA " 
							. $assn . " from server.<br>";
					} else {
						// RemoveFolderTree displays any error message.
						$_SESSION['arc_good_archive'] = false;
					}
					Report($txt, 'file');
				} else {
					clearstatcache();
				}
			} // end of CAs for each
		}
		
		// Now do the CAMs
		$camary = array();
		foreach($aryCAMs as $client => $a) {
		
			if (!isset($aryCAMs[$client]['cam_there'])) {
				trigger_error('Bad index for [cam_there]: ' . $client);
				$a['cam_there'] = 'Y';
			} 	
			if ($a['cam_there'] == 'Y' && $a['cam_archive'] == 'Y') {
				$camary[] = $client;
			}
		}
		if (count($camary) > 0) {
			Report("<br>Removing folders for deactivated CAMs...", "file");
			$msgtext .= "<br>Removing folders for deactivated CAMs...";
			foreach($camary as $client) {
				$path = $syspath . $client;
				if (is_dir($path)) {
					clearstatcache();
					if (RemoveFolderTree($client)) {
						$camfolders++;
						$txt = "<br>&nbsp;&nbsp;Removed folder for deactivated client " . $client;
					} else {
						// RemoveFolderTree displays any error message.
						$_SESSION['arc_good_archive'] = false;
					}
					$msgtext .= $txt;
					Report($txt, 'file');
				} else {
					clearstatcache();
				}
			} // end of foreach camary.
		}	
		
		$firstpass = 'Y';
		$action = "totals";
	} // end of Firstpass Y or N	
	fclose($log);	
} // end of archive3

if ($action == 'totals') {
	$log = fopen($logfile, "a");
	$txt = "<br><br><b>Summary -</b>";
	$txt .= "<br>&ensp;&ensp;Archiving was completed successfully";
	if ($_SESSION['arc_good_archive'] !== true) {
		$txt .= " but some of the old folders were not removed";
	}
	$txt .= ".";
	$msgtext = $txt;
	Report($txt, 'file');
	
	if ($cafolders == 0 && count($camary) == 0) {
		$txt = "<br>&ensp;&ensp;There were no old folders removed.";
	} else {
		if ($cafolders == 0) {
			$txt = "<br>&ensp;There were no deactivated CAs old enough to remove.";
		} elseif ($cafolders == 1) {
			$txt = "<br>&ensp;&ensp;Removed 1 deactivated CA folder.";
		} else {
			$txt = "<br>&ensp;&ensp;Removed " . number_format($cafolders,0) 
				. " folders for deactivated CAs.";
		}
		
		if (count($camary) > 0) {
			// Show/print totals for CAMs.
			if ($camfolders == 0) {
				$txt .= "<br>&ensp;&ensp;No CAM folders were removed.";
			} elseif ($camfolders == 1) {
				$txt .= "<br>&ensp;&ensp;Removed 1 deactivated CAM folder.";
			} else {
				$txt .= "<br>&ensp;&ensp;Removed " . $camfolders . " deactivated CAM folders.";
			}
		} else {
			// No deactivated CAMs
			$txt .= "<br>&ensp;&ensp;There were no deactivated CAMs.";
		} // end of no deactivated cams
	}
	Report($txt, 'file');
	$msgtext .= $txt;
	
	$starttime = $_SESSION['arc_starttime'];
	$thrutime = time();
	$elapsed = $thrutime - $starttime; // number of seconds used
	$hours = intval($elapsed / 60 / 60);
	$elapsed = $elapsed - ($hours * 60 * 60);
	$minutes = intval($elapsed / 60);
	$elapsed = $elapsed - ($minutes * 60);
	$seconds = $elapsed;
	$txt = "<br>&ensp;&ensp;Archiving took ";
	if ($hours > 0) $txt .= $hours . " hours ";
	$txt .= $minutes . " minutes " . $seconds . " seconds.<br>";
	
	// Following is used to collect stats to better predict time needed for archiving.
	$total_files = 0;
	$total_bytes = 0;
	foreach($aryCAMs as $client => $a) {
		$total_files = $total_files + $a['files_archived'] + $a['files_deleted'];
		$total_bytes = $total_bytes + $a['space_freed'];	
	} // end of foreach
	
	$elapsed = $thrutime - $starttime; // number of seconds used
	if ($elapsed > 0) {
		$files_per_sec = round($total_files / $elapsed, 2);
		$bytes_per_sec = round($total_bytes / $elapsed, 0);
		$bytes_per_sec = number_format($bytes_per_sec, 0);
		$txt .= '&ensp;&ensp;Files per second: ' . $files_per_sec . '<br>';
		$txt .= '&ensp;&ensp;Bytes per second: ' . $bytes_per_sec . '<br>';
	} else {
		$txt .= '&ensp;&ensp;(Cannot compute averages because elapsed time was zero.)<br>';
	}

	Report($txt, 'file');
	$msgtext .= $txt;

	$txt = EndingStats();
	$totals .= $txt;
	
	$t = str_replace('&thinsp;', '&ensp;', $txt);
	$a = explode('<br>', $t);
	$out = '';
	foreach ($a as $l) {
		if (strpos($l, '&ensp;&ensp;&ensp;&ensp;&ensp;') !== false) $l = '&ensp;' . $l;
		$out .= $l . '<br>';
	}
	$rpt = str_replace("<b>Before Archiving:", "\r\nBefore Archiving:", $out);
	$rpt = str_replace("<br>", "\r\n", $rpt);
	$rpt = str_replace("&nbsp;", " ", $rpt);
	$rpt = str_replace("&ensp;", " ", $rpt);
	$rpt = str_replace("&emsp;", "  ", $rpt);
	$rpt = str_replace(chr(226) . chr(128) . chr(130), " ", $rpt);
	$rpt = str_replace(chr(226) . chr(128) . chr(131), " ", $rpt);
	$rpt = strip_tags($rpt);
	$rpt = html_entity_decode($rpt,ENT_QUOTES, "UTF-8");
	fwrite($log, $rpt);

	fclose($log);
	
	// Resubmit the form to copy and display the report.
	$action = 'report';
	$reload = 'Y';
	$firstpass = 'N';
}

$tmpfile = '';
if ($action == 'report') {
	$infile = $archiveto . "Archive.log";
	$outfile = "D:/wwwroot/" . $sys . "/archivereports/" . substr($archiveto,3);
	$outfile = trim($outfile, "/") . ".log";
	$tmpfile = $siteroot . "/temp/Archive.txt";

	if (!is_file($infile)) {
		$msgtext = "<span style='color:red'>"
			. "<b>There is no archive report to view.</b></span><br><br>" . $msgtext;
		$action = '';
	}	
	clearstatcache();
	if ($action == 'report' && is_file($outfile)) {
		clearstatcache();
		if (!unlink($outfile)) {
			$txt = "<span style='color:red'><b>Could not delete the old report "
				. "from the ";
			if ($sys == 'adi') $txt .= "Live";
			else $txt .= "Test";
			$txt .= " System archivereports folder.</b></span><br><br>";
			$msgtext = $txt . $msgtext;
			$action = '';
		}
	}
	clearstatcache();
	if ($action == 'report' && is_file($tmpfile)) {
		clearstatcache();
		if (!unlink($tmpfile)) {
			$msgtext = "<span style='color:red'><b>Could not delete the old report "
				. "from the temp folder.</b></span><br><br>" . $msgtext;
			$action = '';
		}
	}
	clearstatcache();
	
	if ($action == 'report') {
		if (!copy($infile, $outfile)) {
			$txt = "<span style='color:red'><b>Could not copy the report to the ";
			if ($sys == 'adi') $txt .= "Live ";
			else $txt .= "Test ";
			$txt .= "archivereports folder.</b></span><br><br>";
			$msgtext = $txt . $msgtext;
			$action = '';
		}	
		if (!copy($infile, $tmpfile)) {
			$msgtext = "<br><span style='color:red'><b>Could not copy the report to "
				. "the temp folder.</b></span><br><br>" . $msgtext;
			$action = '';
		}
	}
}

if ($action == 'abort') {
	// This leaves the existing $_SESSION vars set in case they need examining.
	// It is only called when user cancels the archive in the dialog box.
	// JavaScript at bottom of page handles page logic.
	$totals .= "<b>Archiving was aborted by the user.</b><br><br>";
}

$camsthere = count($aryCAMs) > 0;
$filesthere = $_SESSION['arc_number_files'] > 0;
$logthere = is_file($logfile);
clearstatcache();
session_write_close();
mysqli_close($dbc);

if ($action == 'close') {
	// This unsets all session vars and returns to the Main Menu.
	ClearSessionVars();
	$lnk = 'adiMain.php';
	$action = 'goto';
}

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
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Cache-control" content="no-cache">

<title>Archive Files</title>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">
<script src="adiInclude.js"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>"

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function ChangedArchive()
{
	var archto = document.getElementById('archiveto').value;
	if (archto == '') {
		document.getElementById('examineBtn').enabled = false;
		return;
	}
	
	// force upper case for drive letter
	var drv = archto.substr(0,2);
	archto = drv.toUpperCase() + archto.substr(2);
	
	// force to end in /
	var len = archto.length;
	if (!(archto.substring(len-1) == '/')) {
		archto = archto + "/";
	}
	
	document.getElementById('archiveto').value = archto;
//	document.getElementById('totals').innerHTML = '';
	
	SubmitIt('clear');
	
} // end of ChangedArchive()

function ChangedDate()
{
	var msg = '';
	var good = true;
	var dte = document.getElementById('enddate').value;
	if (!(dte > '')) {
		document.getElementById('archiveto').value = '';
		document.getElementById('examineBtn').disabled = true;
		document.getElementById('archiveBtn').disabled = true;
		return;
	}
	
	dte = VerifyDate(dte, "yyyy-mm-dd", true, false);
	
	if (dte == "Invalid") {
		msg = "\nThat date is not valid.";
		good = false;
	} else if (dte == "Date is in the future") {
		msg = "\nThat date is in the future.";
		good = false;
	} else {
		var dtarc = new Date(dte);
		var dtmin = new Date();
		dtmin.setDate( dtmin.getDate() - 730 );
		if (dtarc > dtmin) {
			var txt = "\nWe do not normally archive files less than two years old.\n\n"
				+ "If you still wish to use the date you entered, click OK.\n"
				+ "Click cancel to choose a different date.";
			if (confirm(txt)) {
				alert("\nYou chose to use a date less than two years ago.");
			} else {
				msg = "\nPlease enter an earlier date.";
				good = false;
			}
		}
	}

	if (good) {
		document.getElementById('enddate').value = dte;
		var prev = document.getElementById('oldarchive').value;
		if (prev == '' || prev == "(none)" || prev == "(Select)") {
			document.getElementById('archiveto').value = '';
		}	
		SubmitIt();
	} else {
		alert(msg);
		document.getElementById('enddate').value = '';
		document.getElementById('archiveto').value = '';
		document.getElementById('examineBtn').disabled = true;
		document.getElementById('archiveBtn').disabled = true;
		document.getElementById('date_title').style.color="black";
		document.getElementById('date_title').style.fontWeight="normal";
	}
}

function ChangedOldArchive()
{	
	var arc = document.getElementById('oldarchive').value;
	
	if (arc.length == 0 || arc == "(Select)" || arc == "(none)") {
		document.getElementById('enddate').value = '';
		document.getElementById('archiveto').value = '';
	} else {
		document.getElementById('archiveto').value = arc + "/";
		var pos = arc.length - 10;
		var tst = arc.substr(pos, 99);
		tst = tst.replace("_", "-");
		tst = tst.replace("_", "-");
		document.getElementById('enddate').value = tst;
	}
	SubmitIt();
}

function ChangedSys()
{
	document.getElementById('totals').innerHTML = "";
	document.getElementById('enddate').value = "";
	document.getElementById('archiveto').value = "";
	document.getElementById('oldarchive').value = "";
	SubmitIt('clear');
}

function ConfirmArchive()
{
	var txt = "ARE YOU SURE?\n\n"
		+ "Archiving cannot be stopped or undone once it is started!\n\n"
		+ "Click 'OK' to continue or 'Cancel' to abort.\n";
	if (confirm(txt)) {
		document.getElementById('reload').value = 'Y';
		document.getElementById('firstpass').value = 'Y';
		document.getElementById('examineBtn').disabled = "disabled";
		document.getElementById('archiveBtn').disabled = "disabled";		
		document.getElementById('examineMsg').style.display = "none";		
		document.getElementById('archiveMsg').style.display = "none";		
		document.getElementById('blackmsg').innerHTML = '';
		SubmitIt('archive');
	} else {
		SubmitIt('abort');
	}
}

function StartExamine()
{
	document.getElementById('reload').value = 'Y';
	document.getElementById('firstpass').value = 'Y';
	document.getElementById('examineBtn').disabled = true;
	document.getElementById('archiveBtn').disabled = true;
	document.getElementById('oldlistrow').style.display = "none";
	document.getElementById('oldlisttxt').style.display = "none";
	document.getElementById('examineMsg').style.display = "none";		
	document.getElementById('archiveMsg').style.display = "none";		
	document.getElementById('blackmsg').innerHTML = "";		
	document.getElementById('totalsdiv').innerHTML = "";		
	SubmitIt('examine');
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;	
	document.adiArchive.submit();
}

</script>
</head>

<body>
<div class="container">
<form name="adiArchive" action="adiArchive.php" method="post">

<input type="hidden" name="action" 	 id="action" 	value="<?php echo $action;?>" />
<input type="hidden" name="logfile"  id="logfile" 	value="<?php echo $logfile;?>" />
<input type="hidden" name="msgtext"  id="msgtext" 	value="<?php echo $msgtext;?>" />
<input type="hidden" name="totals"   id="totals"	value="<?php echo $totals;?>" />
<input type="hidden" name="reload" 	 id="reload" 	value="<?php echo $reload;?>" />
<input type="hidden" name="allowcopy"id="allowcopy" value="<?php echo $allowcopy;?>" />
<input type="hidden" name="firstpass"id="firstpass" value="<?php echo $firstpass;?>" />

<table style="width:99%; margin-right:2px; margin-top:5px; border-style:none">
	<tr>
		<td>
			<table id="options" style="border-style:none">
				<tr>
					<td colspan="2" class="bigblue" style="padding-bottom:10px">
						Archive Old Files
					</td>
				</tr>
				<tr>
					<td style="width:125px; padding-right:20px">Select System:</td>
					<td>
						<select name="sys" id="sys" onchange="ChangedSys()">
							<option value="aditest"<?php if ($sys == "aditest") echo ' selected';?>>
								Test System</option>
							<option value="adi"<?php if ($sys == "adi") echo ' selected';?>>
								Live System</option>
						</select>
					</td>
				</tr>
				
				<tr>
					<td id="date_title" style="padding-right:20px<?php
						if (GoodDate($enddate)) {
							if (strtotime($enddate) > strtotime(date("Y-m-d", time()) . " - 2 years")) {
								echo '; color:red; font-weight:bold';
							}
						} ?>
						">Files Older Than:</td>
					<td>
						<input type="text" name="enddate" id="enddate" size="10" onchange="ChangedDate()"
							value="<?php echo $enddate;?>"<?php
							if (GoodDate($enddate)) {
								if (strtotime($enddate) > strtotime(date("Y-m-d", time()) . " - 2 years")) {
									echo ' style="color:red; font-weight:bold"';
								}
							} ?> />
						<span class="adiblue noprint" style="padding-left:25px; font-size:70%">
							<b>yyyy-mm-dd</b>
						</span>
					</td>
				</tr>
				
				<tr id="filerow">
					<td style="padding-right:20px"><?php
						if ($oldarchive . "/" == $archiveto) {
							echo '<span style="color:red; font-weight:bold">';
							echo 'Appending To:</span>';
						} else {
							echo 'Archive To:';
						} ?>
					<td>
						<input type="text" name="archiveto" id="archiveto" size="40" 
							onchange="ChangedArchive()" value="<?php echo $archiveto;?>" />
					</td>
				</tr>
				
				<tr id="oldlisttxt">
					<td colspan="2" class="adiblue" style="font-size:90%; 
						padding-top:15px">
						<b><i>To append to a previous archive select it here:</i></b>
					</td>
				</tr>
				<tr id="oldlistrow">
					<td style="padding-right:20px">Previous Archives:</td>
					<td>
						<select name="oldarchive" id="oldarchive" onchange="ChangedOldArchive()">
							<?php 
								foreach($aryOldArchives as $i => $val) {
									echo '<option value="' . $val . '"';
									if($val == $oldarchive) echo ' selected';
									echo '>' . $val . '</option>';
								}
							?>
						</select>
					</td>
				</tr>
				<tr>
					<td colspan="3" class="noprint" style="text-align:center; padding-top:25px">
						<table style="width:100%">
							<tr>
								<td style="width:33%; text-align:center">
									<input type="button"  id="examineBtn" value="Examine" 
										onclick="StartExamine()" />
								</td>
								<td style="width:33%; text-align:center">
									<input type="button" id="archiveBtn" value="Archive" 
										onclick="ConfirmArchive()" />
								</td>
								<td style="width:33%; text-align:center">
									<input type="button" id="printBtn" onclick="javascript: window.print();"
										value="Print Page" />
								</td>
							</tr>
						</table>
					</td>
				</tr>
		
				<tr id="examineMsg" class="noprint" style="display:none">
					<td colspan="2" class="adiblue" style="padding-left:10px; padding-top:20px">
						<b>Click Examine to get info on the files that qualify for archiving.<br>
						For the Live System, this will take from 2 to 5 minutes.&ensp;Once<br>
						that's completed, you'll have the option to archive the files.</b>
					</td>
				</tr>
				
				<tr id="archiveMsg" class="noprint" style="display:none">
					<td colspan="2" class="adiblue" style="padding-left:10px; padding-top:20px">
						<b>If you click "Archive" all standard reports, custom lender forms, <br>
						miscellaneous documents, inspection reports, .zip files, and emails <br>
						in the <?php if ($sys == "aditest") echo "Test "; else echo "Live ";?>
						system created before the date above will be moved to<br>
						the archive and will no longer be available to users online.</b>
					</td>
				</tr>
			</table>
		</td>
	
		<td class="noprint" style="float:right; vertical-align:top">
			<table style="border-style:none">
				<tr>
					<td style="font-size:80%"><?php echo $version;?></td>
				</tr>
				<tr>
					<td style="padding-top:7px">
						<a href="javascript: SubmitIt('close')">Main Menu</a>
					</td>
				</tr>
				<tr id="resetlnk">
					<td style="padding-top:3px">
						<a href="javascript: SubmitIt('reset')">Reset Form</a>
					</td>
				</tr>
				<tr id="report_link">
					<td style="padding-top:3px">
							<a href="javascript: SubmitIt('report')">View Report</a>
					</td>
				</tr>
			</table>
		</td>	
	</tr>
</table>

<p id="blackmsg" style="margin-top:20px"></p>

<div id="totalsdiv" style="margin-top:20px; margin-left:0px"></div>

<script type="text/javascript">

	var actn = document.getElementById('action').value;
	var allowcopy = document.getElementById('allowcopy').value;
	var reload = document.getElementById('reload').value;
	var camsthere = <?php if ($camsthere) echo 'true'; else echo 'false';?>;
	var filesthere = <?php if ($filesthere) echo 'true'; else echo 'false';?>;
	var logthere = <?php if ($logthere) echo 'true'; else echo 'false';?>;
	var firstpass = document.getElementById('firstpass').value;
	var msg = "<?php echo $msgtext;?>";
	var tot = "<?php echo $totals;?>";
	var numarchs = <?php echo count($aryOldArchives);?>;
	var archdrive = "<?php echo $archdrive;?>";
	
// Show/hide controls.
//	if (logthere) document.getElementById('report_link').style.display = '';
//	else document.getElementById('report_link').style.display = 'none';	document.getElementById('examineBtn').disabled = false;
	document.getElementById('archiveBtn').disabled = true;
	document.getElementById('examineMsg').style.display = '';
	document.getElementById('printBtn').disabled = !(camsthere);	
	document.getElementById('archiveMsg').style.display = 'none';	
	document.getElementById('blackmsg').style.display = 'none';
	document.getElementById('totalsdiv').style.display = 'none';

	if (actn == "badarchdrive") {
		if (archdrive == "D:") {
			var msg = "<b>D: drive cannot be used for archiving.</b><br>"
				+	"You can run the Examine routine to see how many files would be moved "
				+	"and how much space would be freed, but you will not be allowed to "
				+	"archive the files.<br>"
				+	"Check to see if a removeable drive, normally K:, is available. If not, "
				+	"you'll need to contact the host and have it installed before you can "
				+	"perform the archive.";
				
		} else if (archdrive < "K:") {
			var msg = "<span style='color:red'><b>Drive " + archdrive 
				+ 	" cannot be used for archiving.</b></span><br>"
				+	"<b>Please select a different drive for the archive.</b>";
			document.getElementById('examineBtn').disabled = true;
			document.getElementById('archiveBtn').disabled = true;

		} else {
			var msg = "<span style='color:red'><b>The drive you have selected, " 
				+ archdrive 
				+ 	", is either not mounted or cannot be used for archiving.</b></span><br>"
				+	"<b>Please select a different drive.</b><br>"
				+	"The normal archiving drive is K:. You can use D: drive to run the "
				+ 	"'Examine' routine, but won't be able to archive afterwards.";
			document.getElementById('examineBtn').disabled = true;
			document.getElementById('archiveBtn').disabled = true;
		}
		reload = 'N';
		actn = '';
	}
	
	if (actn == "examine_complete") {	// examining is finished
		// reload set to 'N' by PHP.
		actn = '';
		document.getElementById('action').value = '';
		document.getElementById('examineMsg').style.display = 'none';
		document.getElementById('printBtn').disabled = !(camsthere);	
		
		if (!(archdrive == 'K:')) {
			document.getElementById('examineBtn').disabled = false;
			document.getElementById('archiveBtn').disabled = true;
			msg = 'You may not archive to the selected drive, so that function is disabled.';
			
		} else if (allowcopy == 'Y') {
			document.getElementById('examineBtn').disabled = true;
			document.getElementById('archiveBtn').disabled = false;
			document.getElementById('archiveMsg').style.display = '';
			msg = '';
			
		} else if (allowcopy == 'N') {
			// not enough space on archive drive.
			var msg = "<span style='color:red'><b>"
				+	"There is not enough space on the archive drive to accomodate "
				+ 	"all of the files flagged for archiving.<br>"
				+	'You can try making the "Files older than" date earlier to reduce '
				+	"the number of files, then re-examine to see if there is sufficient "
				+	"space available.<br>"
				+	"Otherwise, you must contact the website's host and have a new "
				+	"archive drive installed.</b></span>";
			document.getElementById('examineBtn').disabled = false;
			document.getElementById('archiveBtn').disabled = true;
			
		} else if (allowcopy == "X") {
			// no files to be copied.
			var msg = "<span style='color:red'>"
				+	"<b>There are no files that qualify for archiving.</b></span>";
			document.getElementById('examineBtn').disabled = false;
			document.getElementById('archiveBtn').disabled = true;
		}
		
	} else if (actn.indexOf("examine") > -1) {	
		document.getElementById('examineBtn').disabled = true;
		document.getElementById('archiveBtn').disabled = true;
		document.getElementById('printBtn').disabled = true;	
		document.getElementById('oldlistrow').style.display = "none";
		document.getElementById('oldlisttxt').style.display = "none";
		document.getElementById('examineMsg').style.display = 'none';
		document.getElementById('archiveMsg').style.display = 'none';
		
	} // end of examine actions
	
	if (actn == 'abort') {
		actn = '';
		reload = 'N';
		document.getElementById('examineMsg').style.display = 'none';
		document.getElementById('archiveMsg').style.display = 'none';
		document.getElementById('oldlistrow').style.display = "";
		document.getElementById('oldlisttxt').style.display = "";
		// enable both buttons in case they're needed.
		document.getElementById('examineBtn').disabled = false;
		document.getElementById('archiveBtn').disabled = !(filesthere);
	}	
		
	if (actn == "exists") {
		var txt = "The archive folder you selected already exists.\n\n"
			+ "If you click OK the new "
			+ "files will be appended to that archive.\n\n"
			+ "If you want to create a new archive, click Cancel now, enter a "
			+ "new name for the folder, then click the Archive button again.";
		if (!(confirm(txt))) {
			actn = '';
			reload = 'N';
			document.getElementById('examineBtn').disabled = true;
			document.getElementById('archiveBtn').disabled = false;
			document.getElementById('examineMsg').style.display = 'none';	
			document.getElementById('archiveMsg').style.display = 'none';	
		} else {
			reload = 'Y';
			firstpass = 'Y';
		}
	} // end of action = "exists".
	
	if (actn.indexOf("archive") > -1) {
		document.getElementById('oldlistrow').style.display = "none";
		document.getElementById('oldlisttxt').style.display = "none";
		document.getElementById('examineBtn').disabled = true;
		document.getElementById('archiveBtn').disabled = false;
		document.getElementById('printBtn').disabled = true;	
		document.getElementById('examineMsg').style.display = 'none';	
		document.getElementById('archiveMsg').style.display = 'none';	
	} else if (numarchs == 1) {
		document.getElementById('examineMsg').style.display = 'none';	
		document.getElementById('archiveMsg').style.display = 'none';	
	}
		
	// only show reset link if some work has been finished.
	if (camsthere) document.getElementById('resetlnk').style.display = '';
	else document.getElementById('resetlnk').style.display = 'none';
	
	if (actn == 'report') {
		actn = '';
		reload = 'N';
		var sys = "<?php echo $sys;?>";
		var tmpfile = "/temp/Archive.txt";
		var ops = "height=500,width=900,left=50,top=50,menubar=yes,resizeable=yes,"
			+ "scrollbars=yes,status=no,toolbar=yes";
		window.open(tmpfile, "_blank", ops); 
	}
	
// Update the text displayed.		
// These 2 may have been changed by JavaScript, above.
// DO NOT USE A DOUBLE QUOTE INSIDE THE TEXT WHEN BUILDING THESE VALUES!
	if (msg > '') {
		document.getElementById('blackmsg').style.display = '';
		document.getElementById('blackmsg').innerHTML = msg;
	}
	if (tot > '') {
		document.getElementById('totalsdiv').style.display = '';
		document.getElementById('totalsdiv').innerHTML = tot;
	}
	
	document.getElementById('reload').value = reload;
	document.getElementById('firstpass').value = firstpass;
	
	if (reload == 'Y') {
		SubmitIt(actn);
	}
	document.getElementById('action').value = '';
	
</script>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
