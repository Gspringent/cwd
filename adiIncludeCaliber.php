<?php

/*
	2017-04-21
		Added development system to siteroot tests.
	2017-03-22
		PHP 7 changes by Bruce.
*/

function CaliberCall($call="Time", $mode="Test")
{
	// move code below here
}
$gateway = "";
$mode = '';
$APICode = "";
$APIUser = "";
$APIPwd = "";
$apptype = '';
$SecurityStrTxt = '';
$SecurityStr64 = '';
$SecurityStr = '';

if (isset($_POST['call'])) $call = $_POST['call'];
else $call = '';

if ($call > '') {
	echo "call: " . $call . '<br><br>';
//	if (stripos($siteroot, "test") !== false || stripos($siteroot, "adinew") !== false)
		$mode = "Test";

	if ($mode == "Live") {
		$gateway = ""; 
		$APICode = "";
		$APIUser = "";
		$APIPwd = "";
	} else {
		$gateway = "https://asp.reefpt.com/capi2_APISandbox/api/v2"; 
		$APICode = "adiss";
		$APIUser = "bspring";
		$APIPwd = "ADIcliff$1";	
	}

	$gateway .= "/" . $call;
	
	$apptype = "application/json";
	if (stripos($call, "logo") !== false) $apptype = "application/octet-stream";
	
	$SecurityStrTxt = $APICode . ":" . $APIUser . ":" . $APIPwd;
	$SecurityStr64 = base64_encode($SecurityStrTxt);
	$SecurityStr = "basic " . $SecurityStr64;
//	curl_setopt($ch, CURLINFO_HEADER_OUT, TRUE);
	
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, $gateway); 
	curl_setopt($ch, CURLOPT_HTTPHEADER, array(
		"Accept: " . $apptype , 
		"Content-Type: " . $apptype,	
		"Authorization: " . $SecurityStr)
	);
	curl_setopt($ch, CURLOPT_HEADER, 1);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
	$result = curl_exec($ch);

// First, see if there is a "Content-Length:"  If there, trap location.
//  If not there, return is bad.
	$beg = stripos($result, "Content-Length");
	if (!$beg) {
		echo 'Bad return.';
	} else {
		// Find the first "[" and first "{". Use whichever is less as
		//  start of usable string.
		$square = strpos($result, "[", $beg);
		$curly = strpos($result, "{", $beg);
		if (!$square) {
			$beg = $curly;
		} elseif (!$curly) {
			$beg = $square;
		} elseif ($square < $curly) {
			$beg = $square;
		} else {
			$beg = $curly;
		}
		$data = substr($result, $beg);
//		$result = trim($result, "]");
//		echo $result . '<br>';
		$thing = json_decode($data, true);
	
		if (!$thing) 
		{
			echo $result . '<br><br>';
		    switch (json_last_error())
		    {
		        case JSON_ERROR_NONE:
		            echo ' - No errors';
		        break;
		        case JSON_ERROR_DEPTH:
		            echo ' - Maximum stack depth exceeded';
		        break;
		        case JSON_ERROR_STATE_MISMATCH:
		            echo ' - Invalid or malformed JSON';
		        break;
		        case JSON_ERROR_CTRL_CHAR:
		            echo ' - Unexpected control character found';
		        break;
		        case JSON_ERROR_SYNTAX:
		            echo ' - Syntax error, malformed JSON';
		        break;
		        case JSON_ERROR_UTF8:
		            echo ' - Malformed UTF-8 characters, possibly incorrectly encoded';
		        break;
		        default:
		            echo ' - Unknown error';
		        break;
		    }
		}
		else
		{
		    foreach($thing as $i => $d) {
		    	if (is_array($d)) {
		    		echo '<br>' . $i . ":";
		    		foreach($d as $i2 => $d2) {
		    			if (is_array($d2)) {
	    					echo '<br>&nbsp;&nbsp;'. $i2 . ":";
	    					foreach($d2 as $i3 => $d3) {
	    						if (is_array($d3)) {
	    							echo '<br>&nbsp;&nbsp;&nbsp;&nbsp;' . $i3 . ":";
	    							foreach($d3 as $i4 => $d4) {
	    								echo '<br>&nbsp;&nbsp;&nbsp;&nbsp;' . $i4 . ": " . $d4;
	    							}
	    						} else {
	    							echo '<br>&nbsp;&nbsp;&nbsp;&nbsp;' . $i3 . ": " . $d3;
	    						}
	    					}
		    			} else {
		    				echo '<br>&nbsp;&nbsp;' . $i2 . ": " . $d2;
		    			}
		    		}
		    	} else {
		    		echo '<br>' . $i . ": " . $d;
		    	}
		    }
		}
	}
	curl_close($ch);
	
//	echo '<br><br>Raw return:<br>' . $result;
//	$return = json_decode($result,true);
//	echo '<br><br>Decoded Data:<br> ' . $return;

//	echo '<br>Testing documentation example: ' . base64_encode("myAPICode:myUsername:myPassword");
//	echo '<br><br>gateway: ' . $gateway;
//	echo '<br>mode: ' . $mode;
//	echo '<br>APICode: ' . $APICode;
//	echo '<br>APIUser: ' . $APIUser;
//	echo '<br>APIPwd: ' . $APIPwd;
//	echo '<br>apptype: ' . $apptype;
//	echo '<br>SecurityStrTxt: ' . $SecurityStrTxt;
//	echo '<br>SecurityStr64: ' . $SecurityStr64;
//	echo '<br>SecurityStr: ' . $SecurityStr;
//	echo '<br><br>Headers: ' . print_r($headers, true);
//	$headers = curl_getinfo($ch);
//	$result = str_replace(chr(10), ' ', $result);
//	$return = json_encode($result);
//	$return = json_decode($return,true);
}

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
<title>Caliber Test</title>
<script type="text/javascript">

function Rqst(fld)
{
	var xmlhttp;
	xmlhttp = new XMLHttpRequest();
	xmlhttp.onreadystatechange=function() {
		if (xmlhttp.readyState==4 && xmlhttp.status==200) {
		    txt = trim(xmlhttp.responseText);
		    if (txt.substring(0,4) == "JSON") {
		    	alert("JSON failed.");
			}
		}
	} // end of callback function
	xmlhttp.open("GET","ajax_user_data.php?eml=" + tst, true);
	xmlhttp.send();
}

</script>
</head>
<body>
<div class="container">
<form name="adiIncludeCaliber" action="adiIncludeCaliber.php" method="post" accept-charset="utf-8">
<br>
<br>

<input type="text" name="call" id="call" value="" />
<input type="submit" value="Test" />

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
