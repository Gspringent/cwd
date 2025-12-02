<?php // software/adiSpoolInspector.php
/**
 * This script is for maintenance visibility into the /spool/ directories.
 *
 * It traverses the /spool/ directory and makes a list of the empty sub-directories
 * Empty sub-directories (if over a few minutes old) are the ghosts of sent emails
 *
 * http://php.net/manual/en/recursivedirectoryiterator.construct.php
 * http://php.net/manual/en/recursiveiteratoriterator.construct.php
 * http://php.net/manual/en/splfileinfo.getpathname.php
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
    }
}

// Maybe used to restart a failed spool flush
$spoolpath = __DIR__ . DIRECTORY_SEPARATOR . 'spool' . DIRECTORY_SEPARATOR;

clearstatcache();
$now = time();
$old_age = date('Y-m-d H:i:s', time()-60*60*24);

$spools_by_name = [];
$spools_by_time = [];

// Collect the list of "spool" sub-directories
$directory = 'spool';
foreach (new DirectoryIterator($directory) as $subdir) {
    if (!$subdir->isDot()) {
        if ($subdir->isDir()) {
            $mtime = $subdir->getMtime();
            $fname = $subdir->getFileName();
            $fpath = $directory . DIRECTORY_SEPARATOR . $fname;
            $files = array_diff(scandir($fpath), ['..', '.']);
            $empty = NULL;
            $temp  = NULL;
            if (!empty($files)) {
                $empty = 'NOT EMPTY!';
            } else {

				$tpath = '../temp' . DIRECTORY_SEPARATOR . $fname;
				if (is_dir($tpath)) {
				    $tiles = array_diff(scandir($tpath), ['..', '.']);
                    if (!empty($tiles)) {
                        $temp = $tpath;
				    }
				}
            }

            $spooldata = new SpoolData($fpath, $mtime, $empty, $temp);
            $spools_by_name[$fname] = $spooldata;
            $spools_by_time[$mtime] = $spooldata;
        }
    }
}

ksort($spools_by_name);
krsort($spools_by_time);

echo '<pre>';

echo PHP_EOL . 'Spool sub-directories sorted by <b><i>reverse</i> time</b>';

$response = [];

foreach ($spools_by_time as $spooldata) {
    $nm = str_pad($spooldata->fpath, 14, ' ');
    echo PHP_EOL;
    echo " $nm $spooldata->mtime $spooldata->empty ";
    if (!empty($spooldata->temp)) echo "$spooldata->temp ";
    if ($spooldata->mtime < $old_age) echo " OLD, delete candidate";

    // Get information about spooled files "empty" is NOT NULL
    if ($spooldata->empty) {
        $files = array_diff(scandir($spooldata->fpath), ['..', '.']);
        foreach ($files as $file) {
            echo PHP_EOL . $file;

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

			$response[]['path'] = $spooldata->fpath . DIRECTORY_SEPARATOR . $file;
			$response[]['emails'] = $emails;
			$response[]['orders'] = $orders;

			echo PHP_EOL; print_r($response);
        }
    }
}
echo PHP_EOL;