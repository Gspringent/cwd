<?php
include_once("adiInclude.php"); 
session_start();

/*
	2018-03-15
		For some reason, SessionSet was opening as public user.  
		Changed to session_start().
	2017-08-04
		Changed to SessionSet.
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



<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Pragma" content="no-cache">

<title>Session</title>
<script type="text/javascript" src="adiInclude.js"></script>
</head>

<body>
<div class="container">
<form name="Session" action="Session.php" method="post">

<div style="margin-left:5px">
	<p style="margin-bottom:10px">
		<span style="font-size:125%; font-weight:bold; vertical-align:top">
			Session Variables:
		</span>
		<span style="float:right; vertical-align:top">
			<input type="submit" id="btn" value="Reload" />
		</span>
	</p>

<?php 
	foreach ($_SESSION as $key => $value) {
		echo "  " . $key . " = ";
		if(is_array($value)) echo print_r($value, true);
		else echo $value;
		echo '<br>';
	}
?>
<br>
</div>

<script type="text/javascript">
document.getElementById("btn").focus();
</script>

<?php session_write_close(); ?>
</form>	
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>