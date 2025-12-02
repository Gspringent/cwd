<?php

/*
  Setasign.php
  Created 2015-10-03.

  2017-04-21
  Added development system to siteroot tests.
  2016-07-17
  Changed IP for database connection.
  2017-03-26
  $siteroot not defined after PHP 7/Setasign upgrade.  Added global.
  This resulted in SQL procedure GetLenderData not being not found.

  Functions needed for automated forms handling.

  NOTES:

  We have two different sites, "Live" (subfolder \adi\) and "Test" (subfolder \aditest\).
  For file paths, be sure that you use "$_SERVER['DOCUMENT_ROOT']", not "D:\wwwroot\...",
  in the code.

  There is a "special" order in the live system, ID 36537, to be used for testing.  It is
  coded for the lender form pdf that has the fields assigned. That form is loaded into the
  proper path for retrieval.

  The array returned by function GetLenderData() contains the information about the
  blank form to use and where the completed form is written.

  The file name of the blank form is in field "lender_file".
  The path to that file is always $_SERVER['DOCUMENT_ROOT'] . "\\lenderforms\\" . $lender_file;

  The output file name is built from field ord_id, which is hidden on the form:
  str_pad($ord_id, 8, "0", STR_PAD_LEFT) . "_Lender.pdf";

  The output path varies by two variables, fields cam_code and ca_id:
  $_SERVER['DOCUMENT_ROOT'] . "\\clients\\" . $cam_code . "\\" . $ca_id . "\\forms";

  $output_file = $output_path . "\\" . $output_name;

  The output folder may not already exist.  Make sure that it does before writing:
  if (!is_dir($output_path)) mkdir($output_path, 0777, true);

 */

function SetAsignConnectDB() {
    // returns a database connection

	return ConnectDB();
    global $siteroot;

    // Hard code host, user & pwd below.
    $hostname = '127.0.0.1';
    $username = 'remote';
    $password = 'wild&wooly';

    // Select proper connection.
    if (stripos($siteroot, "aditest") !== false) {
        $dbid = 'aditest';
    } elseif (stripos($siteroot, "adinew") !== false) {
        $dbid = "adinew";
    } else {
        $dbid = 'adi';
    }

    // Connect to database.
    $dbc = mysqli_connect($hostname, $username, $password);
    if (!$dbc) {
        $err .= "Could not connect to database host.";
        return false;
    } elseif (mysqli_select_db($dbc, $dbid)) {
        return $dbc;
    } else {
        die('Could not select ' . $dbid . ' database.  Please contact Tech Support.');
    }
}

function GetCustomData($ord = -1, $uid = -1) {
    // returns an associative array containing the custom form data.

    if (!$ord > -1)
        die("GetCustomData: Invalid order ID: " . $ord);
    if (!$uid > -1)
        die("GetCustomData: Invalid user ID: " . $uid);

    $conn = ConnectDB();
    $sql = "CALL GetCustomData(" . $ord . ", " . $uid . ")";
    $qry = mysqli_query($conn, $sql);
    if (!$qry)
        die("Function GetCustomData: Query for custom data failed: " . mysqli_error($conn));
    $result = mysqli_fetch_assoc($qry);
    mysqli_next_result($conn); // added by rob 7/27/2017
    mysqli_free_result($qry);
    mysqli_close($conn);
    return $result;
}

function GetLenderData($ord = -1, $uid = -1) {
    // returns an associative array containing the lender form data.

    if (!$ord > -1)
        die("GetLenderData: Invalid order ID: " . $ord);
    if (!$uid > -1)
        die("GetLenderData: Invalid user ID: " . $uid);

    $conn = SetAsignConnectDB();
    $sql = "CALL GetLenderData(" . $ord . ", " . $uid . ")";
    $qry = mysqli_query($conn, $sql);
    if (!$qry) {
        die("Function GetLenderData: Query for lender data failed: " . mysqli_error($conn));
    }
    $result = mysqli_fetch_assoc($qry);
    mysqli_next_result($conn);// added by rob 7/27/2017
    mysqli_free_result($qry);
    mysqli_close($conn);
    return $result;
}
