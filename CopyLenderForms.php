<?php 
include_once("adiInclude.php");

/*
	Copies blank manual lender forms from /lenderforms to order forms folder
*/

session_start();

$un = $_SESSION['sn_user_name'];
if ($un != "Bruce") die("You can't access this page.");

$missing = array();
$infile = '';
$outfile = '';
$action = NullPost('action');
$totalrecs = 0;

if ($action > '') {

	$conn = ConnectDB();
	
	// old ord_lender_id of 1 = Bank of America, 2 = Wells Fargo.
	// There are no blank forms for those to copy.
	
	$sql = "SELECT ord_id, ord_cam, ord_ca, ord_lender_id, cam_code, lender_name, lender_file "
		.	"FROM orders "
		.	"INNER JOIN cam ON ord_cam = cam_id "
		.	"LEFT JOIN lender_forms ON ord_lender_id = lender_id "
		.	"WHERE NOT ord_status = 'Cancelled' AND ord_lender_id > 2 "
		.	"ORDER BY lender_name, ord_lender_id";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = mysqli_error($conn);
		mysqli_close($conn);
		die($txt);
	}
	
	$totalrecs = mysqli_num_rows($qry);
	if ($totalrecs == 0) {
		mysqli_free_result($qry);
		mysqli_close($conn);
		die ("No records.");
	}
	
	while($row = mysqli_fetch_assoc($qry)) {
		extract($row);
		if (is_null($lender_file)) $lender_file = '';
		if (is_null($lender_name)) $lender_name = '';
		
		if (!$lender_file > '') {	// no lender info
			$missing[] = array("No data", $ord_lender_id, "", "");
			
		} else {
			$infile = "D:/wwwroot/adi/lenderforms/" . $lender_file;
			if (!is_file($infile)) {
				$missing[] = array("No input file", $ord_lender_id, $lender_name, $lender_file);
				clearstatcache();
				
			} else {
				clearstatcache();
				// if running in test system, this will copy from live system folder
				//	to test system folders.
				$outpath = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/forms";
				if (!is_dir($outpath)) {
					if (!mkdir($outpath, 0777, true)) {
						$missing[] = array("No CA folder", $cam_code . "/" . $ord_ca, 
							"Order " . $ord_id, $lender_file);
					}
					clearstatcache();
				}
				
				if (is_dir($outpath)) {
					clearstatcache();
					$ord = "" . $ord_id;
					$pad = str_pad($ord_id, 8, "0", STR_PAD_LEFT);
					$outfile = $outpath . "/" . $pad . "_BlankLender.pdf";
					if (is_file($outfile)) {
						// already there - don't overwrite.
					} elseif (!copy($infile, $outfile)) {
						$missing[] = array("Bad copy", $ord_lender_id, " In: " . $infile, 
							" Out: " . $outfile);
					} // end of else file not already there, so copy.
					clearstatcache();
				} // end of output folder is there
			} // end of form file is there
		} // end of file name > ''
	} // end of while
	mysqli_free_result($qry);
	mysqli_close($conn);
	
	echo '<br>Done<br><br>';
	echo $totalrecs . " Total Orders<br>";
	echo count($missing) . " Bad Records";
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



<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Pragma" content="no-cache">
<title>Copy Lender Forms</title>
</head>

<body>
<div class="container">
<form name="CopyLenderForms" action="CopyLenderForms.php" method="post">
<input type="hidden" name="action" id="action" value="" />

<br>
<input type="button" value="Run" onclick="javascript: document.getElementById('action').value='go'; document.forms['CopyLenderForms'].submit();" />

<p style="color:rgb(#a00000); font-size:150%; font-weight:bold">Copy Lender Forms</p>

<?php
	foreach($missing as $ary) {
		echo $ary[0] . ": " . $ary[1] . " * " . $ary[2] . " * " . $ary[3] . '<br>';
	}
?>

<br>
</form>	
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>