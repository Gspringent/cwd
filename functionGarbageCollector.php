<?php // software/functionGarbageCollector.php
/**
 * This script is for maintenance of the /spool/ directories.
 *
 * Empty /spool/ sub-directories (if over a few minutes old) are the ghosts of sent emails
 *
 * It removes old directories and their associated ../temp folders, and then removes
 * other ../temp folders that were used to create ZIP files
 *
 * $age is the number of hours old a file or directory must be to be eligible
 */

// RAY error handlers
// ini_set('display_errors', TRUE);
// ini_set('log_errors', TRUE);
// ini_set('error_log', 'error_log.txt');
// error_reporting(E_ALL);

Class SpoolData
{
    public function __construct($nm, $dt, $mt, $temp=NULL) {
        $this->fpath = $nm;
        $this->mtime = date('Y-m-d H:i:s', $dt);
        $this->empty = $mt;
        $this->temp  = $temp;
        $this->delet = NULL;
    }
}


function GarbageCollector(int $age=24) {

    $responses = [];

	clearstatcache();
	$old_age = date('Y-m-d H:i:s', time()-60*60*$age);

	$spools_by_name = [];
	$spools_by_time = [];

	// Collect the list of "spool" sub-directories
	$directory = 'spool';
	foreach (new DirectoryIterator($directory) as $subdir) {
	    if (!$subdir->isDot()) {
	        if ($subdir->isDir()) {
	            $empty = NULL;
	            $mtime = $subdir->getMtime();
	            $isold = date('Y-m-d H:i:s', $mtime);
	            if ($isold > $old_age) continue;

	            $fname = $subdir->getFileName();
	            $fpath = $directory . DIRECTORY_SEPARATOR . $fname;
	            $files = array_diff(scandir($fpath), ['..', '.']);
	            $temp  = NULL;
	            if (!empty($files)) {
	                $empty = 'NOT EMPTY!';
	            } else {
					rmdir($fpath);

					$tpath = '../temp' . DIRECTORY_SEPARATOR . $fname;
					if (is_dir($tpath)) {
					    $tiles = array_diff(scandir($tpath), ['..', '.']);
	                    foreach ($tiles as $tname) {
	                        $tname = $tpath . DIRECTORY_SEPARATOR . $tname;
	                        unlink($tname);
					    }
					    rmdir($tpath);
					}
	            }
	            if ($empty) { // NOT NULL if NOT EMPTY
	                $spooldata = new SpoolData($fpath, $mtime, $empty, $temp);
	                $spools_by_time[$mtime . '_' . $fname] = $spooldata;
	            }
	        }
	    }
	}

	krsort($spools_by_time);


	// Collect the list of "../temp" sub-directories NOT associated with /spool/ emails
	$directory = '../temp';
	$temps = [];
	foreach (new DirectoryIterator($directory) as $subdir) {
	    if (!$subdir->isDot()) {
	        if ($subdir->isDir()) {
	            $mtime = $subdir->getMtime();
	            $isold = date('Y-m-d H:i:s', $mtime);
	            if ($isold > $old_age) continue;

	            $fname = $subdir->getFileName();
	            $fpath = $directory . DIRECTORY_SEPARATOR . $fname;
	            $files = array_diff(scandir($fpath), ['..', '.']);

	            foreach ($files as $file) {
	                unlink($fpath . DIRECTORY_SEPARATOR . $file);
	            }
	            rmdir($fpath);
	            $temps[] = $fpath;
	        }
	    }
	}


	// If nothing in $spools_by_time, return an empty array
	if (empty($spools_by_time)) return $responses;

	foreach ($spools_by_time as $spooldata) {
        $response = [];
        $files = array_diff(scandir($spooldata->fpath), ['..', '.']);
        foreach ($files as $file) {
            $dat = file_get_contents($spooldata->fpath . DIRECTORY_SEPARATOR . $file);

			$emails = [];
			// A REGEX to capture the email addresses
			$rgx
			= '#'            // REGEX Delimiter
			. 'mailto:'      // String literal
			. '('            // Start capture group
			. '.*?'          // Anything
			. ')'            // Endof Capture group
			. '"'            // String literal
			. '#'            // REGEX Delimiter
			;
			preg_match_all($rgx, $dat, $mat);
			foreach ($mat[1] as $eml) {
			    $emails[$eml] = $eml;
			}
			$emails = array_values($emails);

			$orders = [];
			// A REGEX to capture the order number
			$onx
			= '#'            // REGEX Delimiter
			. '('            // Start capture group
			. '[A-Z]'        // Uppercase letters
			. '{3}'          // Exactly three
			. '_'            // Underscore
			. '{1}'          // Exactly one
			. '\d'           // Anything numeric
			. '{8}'          // Some more numbers
			. ')'            // Endof capture group
			. '#'            // REGEX Delimiter
			;
			preg_match_all($onx, $dat, $mat);
			foreach ($mat[1] as $ord) {
			    $orders[$ord] = $ord;
			}
			$orders = array_values($orders);

			$response['path'] = $spooldata->fpath . DIRECTORY_SEPARATOR . $file;
			$response['emails'] = $emails;
			$response['orders'] = $orders;

			$responses[] = $response;
        }
    }

	return $responses;


} // End function


/**
 * Activate this to see the garbage collector in action
 *
$gc = GarbageCollector(12);
print_r($gc);
 *
 */