<?php

include_once ("adiInclude.php");

	global $highest_status_allowed, $new_status, $new_status_next, $new_payment_received, 
		$new_due_date, $cancelled_status, $missing_emails, $siteroot;

$a = array(156272);

foreach ($a as $ord_id) {
	echo '<br>' . $ord_id . ":<br>";
	// function StatusSet($ord=-1, $calledby='(unknown)', $update=true)
	if (StatusSet($ord_id, "test", false)) {
		echo "Status: " . $new_status . "<br>Next: " . $new_status_next . '<br>';
		echo "Highest Allowed: " . $highest_status_allowed . '<br>';
		echo "New Payment Received: " . $new_payment_received . '<br>';
		echo "New Due Date: " . $new_due_date . '<br>';
	} else {
		echo "Failed:<br>";
		break;
	}
}
die();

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
<title>Test StatusSet</title>

<script type="text/javascript">
</script>

</head>
<body>
<div class="container">
<form name="Test5" action="Test5.php" method="post">
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
