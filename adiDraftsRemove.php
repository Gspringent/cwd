<?php 
include_once("adiInclude.php");
SessionSet(false, "adiDraftsRemove");

$version = "Ver. 2023-06-28";

/*
	adiDraftsRemove.php
	
	Removes drafts from clients/xxx/reports folders.		
*/

if (!isset($_SESSION['sn_user_type']) || $_SESSION['sn_user_type'] != "System Admin") {
	die("You do not have rights to access this page.");
}

set_time_limit(0);  // This should, supposedly, prevent FastCGI timeout.  It did not.

PagePut("adiDraftsRemove.php");

function GetSubFolders($dir)
// Return an array with the list of sub directories of $dir
{
    $subDir = array();
    // Get and add directories of $dir
    $directories = array_filter(glob($dir), 'is_dir');
    $subDir = array_merge($subDir, $directories);
/*
    // Foreach directory, recursively get and add sub directories
    foreach ($directories as $directory) {
    	$subDir = array_merge($subDir, GetSubFolders($directory.'/*'));
    }
*/
    // Return list of sub directories
    return $subDir;
} // end of GetSubFolders()

$folders = 0;
$files = 0;
$dirs = array_filter(glob("D:\WWWRoot\adi\clients\CWD\*"), 'is_dir');
echo '<br>There are ' . count($dirs) . " folders for the client.";
foreach($dirs as $f) {
    $tst = $f . "/forms";
    if (is_dir($tst)) {
        $folders++;
        foreach(glob($tst . "/*_Draft*.pdf") as $del) {
            if (!unlink($del)) die("<br>Delete of " . $del . " failed after " . $folders . " and " . $files . "files.");
            else $files++;
        }
    }
}

echo '<br>Processed ' . $folders . " folders and deleted " . $files . " _Draft files.";

?>
