<?php session_start(); ?>

<?php
include_once("adiInclude.php");

$txt = '';

if (isset($_GET['ctry'])) {
	$ctry = $_GET['ctry'];
} else {
	$ctry = 840;
}

// Convert any numeric country to string.
$ctry = "" . $ctry;
if ($ctry == "840") $ctry = "USA";
if ($ctry == "124") $ctry = "Canada";
if ($ctry == "36")  $ctry = "Australia";

// in case case of string input is wrong.
if 		(stripos($ctry, "ca") !== false) 	$ctry = "Canada";
elseif	(stripos($ctry, "au") !== false) 	$ctry = "Australia";
elseif	(stripos($ctry, "us") !== false)	$ctry = "USA";
else {
	// country is invalid
	$txt = 'JSON states: Invalid country info of "' . $ctry . '".';
	trigger_error($txt);
	exit();
}

/*
	fltr is for US queries only.  It can be:
		All		-	Include all US state codes. (The default.)
		APO		-	Don't include APO states.
		Ter		-	Don't include US Territories (except DC)
		Both	-	Don't include either APO or Territories.
*/		

if (isset($_GET['fltr'])) {
	$fltr = $_GET['fltr'];
} else {
	$fltr = "All";
}

/*
	srt is for sorting by either abbreviation or name.
	 values are either "name" or "abbr".
	 default is "abbr" and is used unless "name" is specified.
*/
if (isset($_GET['srt'])) {
	$srt = strtolower($_GET['str']);
} else {
	$srt = "abbr";
}
if ($srt != "name") $srt = "abbr";


$connAJAX = ConnectDB();

$sql = 'SELECT DISTINCT StateAbbr, StateName, Country, Filter FROM lu_states WHERE Country = "' . $ctry . '" ';

if ($ctry == "USA") {
	if ($fltr != "All") {
		if ($fltr == "APO") 	$sql .= 'AND NOT filter = "Military" ';
		if ($fltr == "Ter") 	$sql .= 'AND NOT filter = "Territories" ';
		if ($fltr == "Both")	$sql .= 'AND filter = "States" AND NOT StateAbbr = "--" ';
	}
} else {
	$sql .= 'AND NOT StateAbbr = "--" ';
}

if ($srt == "name") $sql .= "ORDER BY Filter, StateName";
else $sql .= "ORDER BY Seqn";

$qry = mysqli_query($connAJAX, $sql);
if (!$qry) {
	$txt = 'JSON states query failed: ' . mysqli_error($connAJAX) . " SQL: " . $sql;
	trigger_error($txt);
		
} elseif (mysqli_num_rows($qry) == 0) {
	$txt = "JSON states: No records returned from query.";
	trigger_error($txt);
	mysqli_free_result($qry);
	
} else {
	$txt = '';
	while ($row = mysqli_fetch_assoc($qry)) {
		$rowtxt = '';
		foreach($row as $i => $v) {
			$rowtxt .= ', "' . $i . '":"' . $v . '"';
		}
		$rowtxt = '{ ' . substr($rowtxt, 2) . ' }';
		$txt .= "|" . $rowtxt;
	}
	mysqli_free_result($qry);
	$txt = substr($txt, 1);	
}
mysqli_close($connAJAX);
echo $txt;
session_write_close();	
exit();
?>
