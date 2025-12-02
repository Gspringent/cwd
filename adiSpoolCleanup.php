<?php // software/adiSpoolCleanup.php
/**
 * This script is for maintenance of the /spool/ directories.
 *
 * Empty /spool/ sub-directories (if over a few minutes old) are the ghosts of sent emails
 *
 * It removes old directories and their associated ../temp folders, and then removes
 * other ../temp folders that were used to create ZIP files
 *
 */

// RAY error handlers
// ini_set('display_errors', TRUE);
// ini_set('log_errors', TRUE);
// ini_set('error_log', 'error_log.txt');
// error_reporting(E_ALL);

Class SpoolData
{
    public function __construct($nm, $dt, $mt, $temp=NULL) {
        $this->dirname = $nm;
        $this->mtime = date('Y-m-d H:i:s', $dt);
        $this->empty = $mt;
        $this->temp  = $temp;
        $this->delet = NULL;
    }
}

// Maybe used to restart a failed spool flush
$spoolpath = __DIR__ . DIRECTORY_SEPARATOR . 'spool' . DIRECTORY_SEPARATOR;

clearstatcache();
$old_age = date('Y-m-d H:i:s', time()-60*60*24);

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
            if (!empty($files)) {
                $empty = 'NOT EMPTY!';
            } else {
				rmdir($fpath);

				$temp  = NULL;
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

            $spooldata = new SpoolData($fname, $mtime, $empty, $temp);
            if ($spooldata->mtime < $old_age) $spooldata->delet = 'Old, was deleted: ';
            $spools_by_name[$fname] = $spooldata;
            $spools_by_time[$mtime] = $spooldata;
        }
    }
}

ksort($spools_by_name);
krsort($spools_by_time);

echo '<pre>';

echo PHP_EOL . '<p>Spool sub-directories sorted by <b><i>reverse</i> time</b></p>';
foreach ($spools_by_time as $spooldata) {
    if ($spooldata->mtime > $old_age) continue;
    $nm = str_pad($spooldata->dirname, 14, ' ');
    echo PHP_EOL;
    echo "$spooldata->delet";
    echo PHP_EOL . "$nm $spooldata->mtime $spooldata->empty ";
    if (!empty($spooldata->temp)) echo "$spooldata->temp ";
    echo PHP_EOL;
}

echo PHP_EOL . '<p>Spool sub-directories sorted by <b>name</b></p>';
foreach ($spools_by_name as $spooldata) {
    if ($spooldata->mtime > $old_age) continue;
    $nm = str_pad($spooldata->dirname, 14, ' ');
    echo PHP_EOL;
    echo "$spooldata->delet";
    echo PHP_EOL . "$nm $spooldata->mtime $spooldata->empty ";
    if (!empty($spooldata->temp)) echo "$spooldata->temp ";
    echo PHP_EOL;
}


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

echo PHP_EOL . '<p>Other ../temp sub-directories removed</p>';
foreach ($temps as $temp) {
    echo PHP_EOL . $temp;
}