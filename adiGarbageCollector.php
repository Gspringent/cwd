<?php // software/adiGarbageCollector.php
/**
 * This script is run after adiSwiftFlush has emptied the spool.
 *
 * It traverses the /spool/ directory and makes a list of the empty sub-directories
 * Empty sub-directories (if over a few minutes old) are the ghosts of sent emails
 *
 * Using the list of ghost emails, it can remove the corresponding ../temp files
 *
 * It also removes empty directories
 *
 * There is no browser output, however an error_log file may be created.
 *
 * http://php.net/manual/en/recursivedirectoryiterator.construct.php
 * http://php.net/manual/en/recursiveiteratoriterator.construct.php
 * http://php.net/manual/en/splfileinfo.getpathname.php
 */

// RAY error handlers
// ini_set('display_errors', FALSE);
// ini_set('log_errors', TRUE);
// ini_set('error_log', 'error_log.txt');
// error_reporting(E_ALL);


// Maybe started by POST, Allow this script to keep running after request is aborted
ignore_user_abort(TRUE);

// Used to restart a failed spool flush
$spoolpath = __DIR__ . DIRECTORY_SEPARATOR . 'spool' . DIRECTORY_SEPARATOR;

clearstatcache();
$now = time();
$old_age = 60*60*12; // 12 hours delay

$garbage_dirs = $garbage_paths = [];
$dead_dirs = $dead_files = [];
$zombie_paths = [];

// Collect the list of "spool" sub-directories that are empty
$directory = 'spool';
foreach (new DirectoryIterator($directory) as $subdir) {
    if (!$subdir->isDot()) {
        if ($subdir->isDir()) {
            $aged  = time() - $subdir->getMtime();
            if ($aged < $old_age) continue;

            $fname = $subdir->getFileName();
            $fpath = $directory . DIRECTORY_SEPARATOR . $fname;
            $files = array_diff(scandir($fpath), ['..', '.']);
            if (empty($files)) {
                $garbage_paths[] = $fpath;
                $garbage_dirs[] = $fname;
            } else {
                $zombie_paths[] = $fname;
            }
        }
    }
}

foreach ($garbage_paths as $path) {
    rmdir($path);
}
array_merge($dead_dirs, $garbage_paths);


// Collect the list of "temp" directories, check age of files, remove old ones
$directory = '../temp';
foreach (new DirectoryIterator($directory) as $subdir) {
    if (!$subdir->isDot()) {
        if ($subdir->isDir()) {
            $aged  = time() - $subdir->getMtime();
            $fname = $subdir->getFileName();

            // Check to see that the directory matches a deleted spool
            if (!in_array($fname, $garbage_dirs)) continue;

            $fpath = $directory . DIRECTORY_SEPARATOR . $fname;
            $files = array_diff(scandir($fpath), ['..', '.']);

            if (!empty($files)) {
                $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($fpath));
			    $list = dirToList($iterator);

			    foreach ($list as $filename => $fileMtime) {
			        // Test age here, unlink if old
			        $aged = $now - $fileMtime;
			        if ($aged > $old_age) {
			            $dead_files[] = $filename;
			            unlink($filename);
			        }
			    }
            }

            $files = array_diff(scandir($fpath), ['..', '.']);
            if (empty($files)) {
                $dead_dirs[] = $fpath;
                rmdir($fpath);
            }
        }
    }
}


// Restart the Zombies?

// If started by browser, show what we killed
if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    echo '<pre>';
    echo PHP_EOL . "Removed Directories: " . PHP_EOL;
    print_r($dead_dirs);
    echo PHP_EOL;
    echo PHP_EOL . "Removed Temp Files: " . PHP_EOL;
    print_r($dead_files);
    echo PHP_EOL;
    echo PHP_EOL . "Zombies: " . PHP_EOL;
    print_r($zombie_paths);
    echo PHP_EOL;
}


// Function to collect everything in an array with file path => file create time
function dirToList($dir)
{
    $contents = [];
    foreach ($dir as $path) {
        if ($path->isDir()) {
            dirToList($path);
        }
        else {
            $pathname = (string)$path->getPathName();
            $mtime = $path->getMtime();
            $contents[$pathname] = $mtime;
        }
    }
    return $contents;
}
