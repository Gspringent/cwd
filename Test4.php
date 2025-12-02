<?php

include_once ("adiInclude.php");
function GetHoldDays($ord=-1, $calledby="(unknown)")
{
	// Returns the total number of days order was on hold or false if error.
	if (!$ord > 0) {
		trigger_error("Function GetHoldDays(): Invalid order ID passed by " . $calledby);
		return false;
	}
	$times = array();
	$conn = ConnectDB();
	$sql = 'SELECT * FROM orders_history '
		.	'WHERE hist_ord_id = ' . $ord
		.	' AND (hist_action = "Manual Hold" OR hist_action = "Hold Released")'
		.	'ORDER BY hist_time DESC';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error("Function GetHoldDays(): Error when retrieving history records:\n"
			. "  Err: " . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		mysqli_close($conn);
		return false;
	}
	if (mysqli_num_rows($qry) == 0) {
		mysqli_free_result($qry);
		mysqli_close($conn);
		return 0;
	}
	// this allows for last entry being a hold.
	$i = -1;
	$a = array();
	$last = '';
	$y = 1;
	$firstrec = true;
	while ($row = mysqli_fetch_assoc($qry)) {
		extract($row);
		echo 'Rec ' . $y . ':&emsp;' . $hist_action . '&emsp;' . date('Y-m-d H:i:s', strtotime($hist_time)) . '<br>';
		$y++;
		if ($hist_action == "Manual Hold") {
			if ($last == "Manual Hold") {
				// don't update time
			} elseif ($firstrec) {
				// the last action was to put the order on hold.
				// add an entry and use today as the release date.
				$i = 0;
				$a[$i] = array( date('Y-m-d H:i:s', strtotime($hist_time)), date('Y-m-d H:i:s', time()) );
			} else {
				// add hold date to array element
				$a[$i][0] = date('Y-m-d H:i:s', strtotime($hist_time));
			}
		} else {
			if ($last == "Hold Released") {
				// don't update
			} else {
				// create a new entry and add release time
				$i++;
				$a[$i] = array('', date('Y-m-d H:i:s', strtotime($hist_time)));
			}
		}
		$last = $hist_action;
		$firstrec = false;
	} // end of read while
	
	mysqli_free_result($qry);
	mysqli_close($conn);
	
	// scan array and compute how long on hold. If no release time, use time().
	$t = 0;
	echo '<br>';
	foreach($a as $i => $d) {
/*
		if (strlen($d[0]) == 0) {
			$txt = "Function GetHoldDays(): No Hold time for array entry:\n";
*/
		if (strlen($d[0]) == 0 || strlen($d[1]) == 0) {
			trigger_error("Function GetHoldDays(): Blank date found in array:\n"
				. " Element " . $i . "-  Held: " . $d[0] . " Released: " . $d[1] . "\n");
			return false;
die();
		}			 
		$item = strtotime($d[1]) - strtotime($d[0]);
		$t = $t + $item;
		$item = round($item / 60 / 60 / 24, 1);
		echo "[" . $i . "] Held: " . $d[0] . " Released: " . $d[1] . " Days: " . $item . "<br>";
	}
	$t = round($t / 60 / 60 / 24, 0);
	echo '<br>Total Days: ' . $t;	
}

function GetOrderID($fn)
{
	$loc = strpos($fn, "_");
	if ($loc === false) {
		// we can't get order number
		return "No leading underscore.";
	} else {
		$fn = substr($fn, $loc + 1);
		echo 'After removing first: ' . $fn;
		$fn = trim($fn, "0");
		echo '<br>After trimming: ' . $fn;
		$loc = strrpos($fn, "_");
		if ($loc === false) {
			return '<br>No trailing underscore.';
		} else {
			return '<br>Final: ' . substr($fn, 0, $loc);
		}
	}
}

echo GetOrderID("CMG_00123456_01.zip");

//GetHoldDays(120507, "Test");
die();

/*
$type = NullPost('type');
$prod = NullPost('prod');
$days = NullPost('days');
$dte  = date('Y-m-d H:i:s', time());
$tst = 'Not done.';

if ($prod > '') {
	$tst = CalcDueDate($dte, 'N', $prod, 'Test4');
	if (!$tst) $tst = "Failed";
} elseif ($type > '' && $days > 0) {
	$tst = CalcDueDate($dte, 'N', -1, 'Test4', $days, $type, $days_time="17:30", 0);
	if (!$tst) $tst = "Failed";
}
*/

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
<title>CalcDueDate Test</title>

<script type="text/javascript">
</script>

</head>
<body>
<div class="container">
<form name="Test4" action="Test4.php" method="post">
<br>
Calculation based upon current date/time:&ensp;<?php echo $tst;?>
<br><br>
# Days:
<input type="text" name="days" id="days" size="2" value="<?php echo $days;?>" />
<br><br>
Type:&nbsp;<select name="type" id="type">
	<option value=""<?php if($type=="") echo ' selected';?>>(select)</option>
	<option value="B"<?php if($type=="B") echo ' selected';?>>Business</option>
	<option value="C"<?php if($type=="C") echo ' selected';?>>Calendar</option>
</select><br><br>

<span style="font-size:120%"><b><u>OR</u></b></span>
<br><br>
Prod ID:&nbsp;<input type="text" name="prod" id="prod" size="3" value="<?php echo $prod;?>" />
<br><br>

<input type="button" value="Test It" onclick="document.Test4.submit()" />

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
