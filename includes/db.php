<?php

function ConnectDB($dbtype="")
{
	global $siteroot, $err;
	if (!isset($err)) $err = '';

	// Hard code host, user & pwd below.
	$hostname = 'localhost';
	$username= 'bruce';
	$password= 'Resales!23';

	// Select proper connection.
	if (strlen($dbtype) > 0) {
		if (stripos($dbtype, "adi") !== false) $dbtype = "adi";
		$dbid = strtolower($dbtype);
	} else {
		$dbid = "cwd";
	}

	// Connect to database.
	$dbc = mysqli_connect($hostname, $username, $password);
	if (!$dbc) {
		$err .= "Could not connect to database host. Please contact Tech Support.";
		return false;
	} elseif (mysqli_select_db($dbc, $dbid)) {
		return $dbc;
	} else {
		die('Could not select ' . $dbid . ' database.  Please contact Tech Support.');
	}
}
?>