<?php
include_once("adiInclude.php");

/*
	Reads multiple archives and combines them into selected one.
	Corrects folder structure of archive to include /clients/.
	If no report exists, it creates a list of files and adds to Archive.log
	  in the selected archive.

	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
*/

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

$combined = "K:/ADI_Archive_thru_2017_07_01";
$rptfile = $combined . "/Archive.log";

if (!is_dir($combined)) die("Missing folder " . $combined);
if (!is_file($rptfile)) {
	$rpt = fopen($rptfile, "w");
	fclose($rpt);
}

$arcs = array();
if ($handle = opendir("K:/")) {
	while (false !== ($file = readdir($handle))) {
		if (is_dir("K:/" . $file)) {
			clearstatcache();
			if (substr($file,0,4) == "ADI_" && $file != "ADI_Archive_thru_2017_07_01") {
				$arcs[] = "K:/" . $file;
			}
		} else {
			clearstatcache();
		}
	} // end of while
	closedir($handle);
} else {
	// couldn't open drive to get folders.
	die("No K:/ drive.");
} // end of selected drive is not available.

$action = 'reports';
$aryFilelist = array();

// $arcs contains the list of archive files.
// $arcfolders contains the list of the folders in an individual archive.
// $arcfolders is scanned and the files in each folder are moved to the new archive. If
//	that is successful, the file info is written to the log. If not, the path/name is 
//	added to $arcbads.

// Examine archive for "Clients" folder.  If not there, create it and move all folders
//	in root to the new Clients folder.
if ($action == "reports") {
	foreach ($arcs as $i => $arc) {
		// open the report file
		$rpt = fopen($rptfile, "a");
		fwrite($rpt, "\n\nFiles in " . $arc . "\n");
		echo "Appending " . $arc . "...<br>";
		$cnt = 0;
		$arcbads = array();
		
		// Get the list of subfolders
		$fldrlist = GetSubFolders($arc);
		
		foreach($fldrlist as $i => $fldr) {
			$fldr .= "/";
			if ($handle = opendir($fldr)) {
				while (false !== ($file = readdir($handle))) {
					if ($file == "." || $file == ".." || $file == "Archive.log") {
						// skip
					} elseif (is_dir($fldr . $file)) {
						// skip - will be handled by another iteration							
					} else {
						clearstatcache();
						// move the file to the archive
						$outfldr = str_replace($arc, '', $fldr);
						$outfldr = $combined . $outfldr;
						
						$infile = $fldr . $file;
						$outfile = $outfldr . $file;
						if (!is_dir($outfldr)) mkdir($outfldr, 0777, true);
						clearstatcache();
						if (!rename($infile, $outfile)) {
							fwrite($rpt, "** Failed to move " . $infile . " to " . $outfile . "\n");
							$arcbads[] = $infile;
						} else {
							fwrite($rpt, "  " . str_replace($arc, "", $infile) . "\n");
							$cnt++;
						}
					}
					clearstatcache();
				} // end of while for files in folder
				closedir($handle);
			} else {
				die("<br><br>** Could not get handle for " . $fldr . " to list items.");
			}
		} // end of for each folder in that archive
		fwrite($rpt, "\nMoved " . $cnt . " files from " . $arc . ".");
		echo '<br>Moved ' . $cnt . " files from " . $arc . ".";
		$cnt = count($arcbads);
		if ($cnt > 0) {
			fwrite($rpt, "\nCould not move " . $cnt . " files.\n");
			echo "<br>Could not move " . $cnt . " files. Aborted job.";
			fclose($rpt);
			die();
		}
		// reverse order of folder list to remove folders.
		krsort($fldrlist);
		// remove the log file.
		unlink($arc . "/Archive.log");
		
		$cnt = 0;
		foreach($fldrlist as $i => $fldr) {
			if (!rmdir($fldr)) {
				echo "<br>Could not remove folder " . $fldr;
				$arcbads[] = $fldr;
			} else {
				$cnt++;
			}
			clearstatcache();
		}
		$bads = count($arcbads);
		if ($bads == 0) {
			fwrite($rpt, "\nThe folders were removed.\n");
			echo '<br>Removed ' . $cnt . " folders from " . $arc . ".";
		} else {
			fwrite($rpt, "\nCould not remove " . $bads . " folder.\n");
			echo "<br>Could not remove " . $bads . " folder.";
			fclose($rpt);
			die();
		}
		fclose($rpt);
//		die ("<br><br>End of next archive.");
	} // end of for each archive	
} // end of action = reports

die("<br>All finished.");

?>
<!DOCTYPE html>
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

<title>Combine Archives</title>
<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">
<script src="adiInclude.js"></script>

<script type="text/javascript">

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;	
	document.adiArchiveCombine.submit();
}
	
</script>
</head>
<body>
<div class="container">

<input type="hidden" name="action" 	 id="action" 	value="<?php echo $action;?>" />

<span class="bigblue">Combine Archives</span><br><br>

Combine Into:&ensp;
	<select name="combined" id="combined" onchange="SubmitIt()">
		<?php OptionsFromIndexedArray($allarcs, $combined); ?>
	</select> 
<br><br>
<input type="button" name="goBtn" id="goBtn" value="Go" onclick="SubmitIt()" />
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
