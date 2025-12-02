<?php
include_once("adiInclude.php");

session_start();

//SessionSet(true, "adiLogout");

/*
	2024-08-09 - Removed references to smartsource.
*/

$linked = true;

if (isset($_SESSION['sn_vialink'])) $linked = $_SESSION['sn_vialink'] == 'Y';
if (isset($_SESSION['sn_via'])) 	$via = $_SESSION['sn_via'];
$_SESSION = array();
session_destroy();

if (isset($_GET['via'])) $via = $_GET['via'];
else $via = -1;

if (isset($_GET['err'])) $err = $_GET['err'];
else $err = '';

if (isset($_COOKIE['ADISESSID'])) setcookie('ADISESSID', '', time() - 42000, '/');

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
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Expires" content="0">
<meta http-equiv="Cache-control" content="no-cache">

<title>Logged Out</title>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>
<body>
<div class="container">


<table style="width:99%; margin-top:5px; margin-right:5px; margin-left:5px; margin-bottom:10px">
	<tr><?php
		if ($err > '') { ?>
			<td style="font-weight:bold; color:red; vertical-align:top">
				<?php echo $err; ?>
			</td><?php
		} else { ?>
			<td style="font-size:160%; font-weight:bold; vertical-align:top">
				Thank you for using EscrowConnect!
			</td><?php
		} ?>
		<td></td>
	</tr>
	<tr>
		<td colspan="2" style="padding-top:20px">
			<b>Please completely close your browser (all tabs).</b>
		</td>
	</tr>
	<tr>
		<td colspan="2" style="padding-top:20px">
			<a href="adiLogin.php"><b>Log Back In</b></a>
		</td>
	</tr>
	<tr>
		<td colspan="2" style="vertical-align:top; padding-top:50px; font-size:75%">
			Powered by ResaleDocPro&reg;<br>
			<i>&quot;Everything you need to know about an association.&quot;&trade;</i>
		</td>
	</tr>
</table>

 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
