<?php
include_once("adiInclude.php");
SessionSet(false, "adiDocsIncluded");

/* 
	Displays list of items (docs) included with an order, taken from table docs_included.
	It is called by adiNewOrder2.
	
	2021-06-15
		When built, CMI was the client with entries in the docs_included table. Left that,
		  but added query of documents table for all other clients.
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2019-09-03
		Created by Bruce.
*/

if (isset($_GET['cam'])) $cam = $_GET['cam'];
else $cam = NullPost('cam', -1);

if (isset($_GET['rpt'])) $rpt = $_GET['rpt'];
else $rpt = NullPost('rpt');

if (isset($_GET['ca'])) $ca = $_GET['ca'];
else $ca = NullPost('ca', -1);

$docs = array();
$err = $cam == -1;
if ($cam != 12 && $ca == -1) $err = true;
$nodocs = false;
$rpt_name = '';
$conn = ConnectDB();

if (!$err && $cam == 12) {
	$sql = "SELECT incl_doc FROM docs_included "
		.	"WHERE incl_cam = " . $cam
		.	" AND incl_report = '" . $rpt . "' "
		.	"ORDER BY incl_doc";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Query for included docs failed:\n  Error: " . mysqli_error($conn)
			. "\n  SQL: " . $sql . "\n");
		$err = true;
	} else {
		if (mysqli_num_rows($qry) == 0) {
			$nodocs = true;
		} else {
			while($row = mysqli_fetch_row($qry)) {
				$docs[] = $row[0];
			}
		}
		mysqli_free_result($qry);
	}
}

if (!$err && $cam != 12) {
	$code = '';
	switch ($rpt) {
		case "ACCert":		$code = "A";	break;
		case "CADocs":		$code = "C";	break;
		case "Disclosure":	$code = "D";	break;
		case "Escrow":		$code = "E";	break;
		case "Lender":		$code = "L";	break;
		case "Demand":		$code = "B";	break;
		case "Closing":		$code = "S";	break;
		case "Custom":		$code = "X";	break;
		default: $nodocs = true;
	}

	if (!$nodocs) {
		$sql = 'SELECT DISTINCT doc_name FROM documents WHERE '
			.	'doc_ca = ' . $ca
			.	' AND NOT doc_name = "(Select)"'
			. 	' AND NOT doc_include = "NONE"'
			.	' AND doc_include LIKE "%' . $code . '%" '
			.	'ORDER BY doc_name';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Error retrieving included docs:\r\n  Err: " . mysqli_error($conn)
				. "\r\n  SQL: " . $sql . "\r\n");
			$err = true;
		} else {
			if (mysqli_num_rows($qry) == 0) {
				$nodocs = true;
			} else {
				while($row = mysqli_fetch_row($qry)) {
					$docs[] = $row[0];
				}
			}
			mysqli_free_result($qry);
		}
	}
}

if (!$err) {
	// get the title of the report
	$sql = "SELECT prod_display_name FROM products "
		.	"WHERE prod_cam = " . $cam
		.	" AND prod_type = '" . $rpt . "' "
		.	" AND NOT prod_avail_to = 'No One'";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		// silent to user
		trigger_error("Query for report name failed:\n  Error: " . mysqli_error($conn)
			. "\n  SQL: " . $sql . "\n");
	} else {
		if (mysqli_num_rows($qry) > 0) {
			$row = mysqli_fetch_row($qry);
			$rpt_name = $row[0];
		}
		mysqli_free_result($qry);
	}
}
	
mysqli_close($conn);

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
<meta http-equiv="Cache-control" content="no-cache">

<title>Documents Included</title>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>
<script type="text/javascript">

</script>

</head>
<body>
<div class="container">
<form name="adiDocsIncluded" action="adiDocsIncluded.php" method="post">

<?php PageHeader("What comes with my order?", "N", "N", true, true); ?>

<input type="hidden" name="rpt" id="rpt" value="<?php echo $rpt;?>" />
<input type="hidden" name="cam" id="cam" value="<?php echo $cam;?>" />
<br>

<?php
	if ($err) { ?>
		<p><b>Sorry, but we were unable to retrieve the information. Please try again later.</b></p><?php
	} elseif ($nodocs) { ?>
		<p><b>You will receive our standard Report, only. No other documents will be included with your order.</b></p><?php
	} else {
		if ($rpt == "CADocs") { ?>
			<p><b>No &quot;report&quot; is included with this order, but you will receive the following documents:</b></p><?php
		} elseif ($rpt == "Lender") { ?>
			<p>This package includes our &quot;standard&quot; Lender Report and, if you select that option, the &quot;lender-specific&quot; custom report of your choosing. The following documents will also be provided:</p><?php
		} else { ?>
			<p>This package includes our standard <?php echo $rpt_name;?> and the following documents:</p><?php 
		} // end of report type tests. ?> 
		<table style="border-style:none; margin-left:30px"><?php
			foreach($docs as $doc) { ?>
				<tr><td><?php echo $doc;?></td></tr><?php
			} ?>
		</table><?php
	} // end of no error and not nodocs.
?>
<p style="text-align:center; margin-top:25px">
	<input type="button" name="cmdClose" id="cmdClose" value="Close" 
		onclick="window.close()"  />
</p>

<script type="text/javascript">

</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
