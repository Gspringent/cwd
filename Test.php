<?php

include_once ("adiInclude.php");
include_once ("adiIncludePaymentsNEW.php");
/*
echo '<br>Running query...';

$conn = ConnectDB();
$sql = 'SELECT doc_id, cam_code, ca_alias, doc_ca, doc_file '
	.	'FROM documents '
	.	'INNER JOIN cam ON doc_cam = cam_id '
	.	'INNER JOIN ca1 ON doc_ca = ca_id '
	.	'WHERE cam_active = "Y" AND ca_active = "Y" AND doc_pages = 0 '
	.	'ORDER BY cam_code, ca_alias, doc_ca';
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	echo '<br><br>Query failed!<br>' . mysqli_error($conn) . '<br>' . $sql;
	mysqli_close($conn);
	die();
}
echo '<br>Found ' . mysqli_num_rows($qry) . ' records.';

$missing = 0;
$fixed = 0;
$rf = $siteroot . "/software/temp/PagesReport.csv";
if (is_file($rf)) unlink($rf);
clearstatcache();
$r = fopen($rf, "w");

while ($row = mysqli_fetch_assoc($qry)) {
	extract($row);
	if (strlen($doc_file) > 0) {
		$f = $siteroot . "/clients/" . $cam_code . "/" . $doc_ca . "/cadocs/" . $doc_file;
		if (!is_file($f)) {
			clearstatcache();
			$missing++;
			$t = '"' . $cam_code . '", "' . $doc_ca . '", "' . $ca_alias . '", "' . $doc_file . '"';
			fwrite($r, $t . "\r\n");
			
		} else {
			clearstatcache();
			$pages = PDFPageCount($f);
			if ($pages > 0) {
				$sql2 = 'UPDATE documents SET doc_pages = ' . $pages
					. ' WHERE doc_id = ' . $doc_id;
				$qry2 = mysqli_query($conn, $sql2);
				if (!$qry2) {
					echo '<br><br>Update failed!<br>' . mysqli_error($conn)
						. '<br>' . $sql2;
					mysqli_close($conn);
					die();
				}
				$fixed++;
			} // end of got number of pages
		} // end of file is there
	} // end of file name is > ''		
} // end of read while

mysqli_free_result($qry);
mysqli_close($conn);
fclose($r);

echo '<br>All done!<br>' . $missing . ' were missing and ' . $fixed . ' were updated';
*/
die("done");

?>
<!DOCTYPE html>
<html lang="en">

<head>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1">
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">



<meta content="text/html; charset=utf-8" http-equiv="Content-Type">
<meta http-equiv="Cache-control" content="no-cache">
<title>Code Test</title>

<script type="text/javascript">
</script>

</head>
<body>
<div class="container">
<form name="Test" action="Test.php" method="post">
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
