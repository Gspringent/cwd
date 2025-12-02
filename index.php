<?php

/*
	Send via as parameter to login page, e.g. ?via=<?php echo $via;
*/

$via = (!empty($_GET['via'])) ? $_GET['via'] : -1;
$via = urlencode($via);
header("Location: https://www.adi-smartsource.com/software/adiLogin.php?via=$via");
die();

$html = <<<HTML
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
<meta http-equiv="Pragma" content="no-cache">

<title>Index</title>
<script type="text/javascript" src="adiInclude.js"></script>
</head>
<body>
<div class="container">
<form>
<div style="margin-top:10px; margin-left:15px">
<span style="font-size:150%; font-weight:bold; color:rgb(#a00000)">Welcome to ADI SmartSource!</span>
<br><br>
You are being redirected to our Login page...<br><br>
<script type="text/javascript">
	window.location = "https://www.adi-smartsource.com/software/adiLogin.php?via=$via"
</script>
<input type="hidden" name="via" id="via" value="$via" />
<noscript>
<br><br>This site requires that JavaScript be enabled on your browser. If you are not redirected to the Login page, you need to enable JavaScript in your browser.<br><br>To learn more, see <a href="http://www.google.com/support/bin/answer.py?answer=23852">Instructions by Google</a>.
</noscript>
</div>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>

HTML;

// echo $html;