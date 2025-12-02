<?php

include_once ("adiInclude.php");

echo '<br>Running query...';

$conn = ConnectDB();
$sql = 'SELECT ca_id, ca_loan_FHA_expire FROM ca9 '
	. 'WHERE ca_loan_FHA = "Y" OR ca_loan_FHA = "R"';
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	echo '<br><br>Query failed!<br>' . mysqli_error($conn) . '<br>' . $sql;
	mysqli_close($conn);
	die();
}
echo '<br>Found ' . mysqli_num_rows($qry) . ' records.';
$updated = 0;

while ($row = mysqli_fetch_assoc($qry)) {
	extract($row);
	$ca_loan_FHA_expire = date('M d, Y', strtotime($ca_loan_FHA_expire));
	$sql = 'UPDATE ca9 SET ca_loan_FHA_expire = "' . $ca_loan_FHA_expire . '" '
		. 'WHERE ca_id = ' . $ca_id;
	$qry2 = mysqli_query($conn, $sql);
	if (!$qry2) {
		mysqli_free_result($qry);
		mysqli_close($conn);
		die("Update query failed for ID " . $ca_id);
	}
	$updated++;
} // end of read while

mysqli_free_result($qry);
mysqli_close($conn);
echo '<br>Updated records: ' . $updated;
echo '<br>All done!';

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
<title>Update FHA expire dates</title>

<script type="text/javascript">
</script>

</head>
<body>
<div class="container">
<form name="Test7" action="Test7.php" method="post">
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
