<?php

// Session is not started until after successful login or just before
//	beginning registration.

// uncomment the following when doing maintenance:
// header("Location: maintenance.html");


include_once("adiInclude.php");

?>

<!DOCTYPE HTML>
<html lang="en">
<head>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1">
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">



<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta http-equiv="Refresh" content="300;url=adiLogout.php">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Expires" content="0">
<meta http-equiv="Cache-control" content="no-cache">

<title>Out of Business</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>
<body id="myBody">

<form name="adiLogin">

<?php
	PageHeader('No Longer Operating', 'Y', 'N');
?>

<div id="info" class="adiblue">
	<p style="color:red; font-size:130%; margin-top:8px; margin-bottom:0px; margin-left:10px"><b>
		We regret that ADI is no longer operating. If you need to place an order or have a
		question<br>regarding a previous order, contact the management company for the home involved.
	</p>
</div>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
