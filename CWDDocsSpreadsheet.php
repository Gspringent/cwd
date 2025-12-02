<?php
include_once("adiInclude.php");
SessionSet(false, "adiCMIDocs");

set_time_limit(0);

/*
	Created from CMIDocs. Creates a table containing doc info and a link to the doc
    file on our server. That table can then be exported as a spreadsheet.

	2023-05-17
		Created by Bruce.
*/

$last_ca = -1;
$bads = array();
$outbase = "D:\WWWRoot\adi\CWD_Docs";
if (!is_dir($outbase)) mkdir($outbase);

$conn = ConnectDB();
/*
$sql = 'DROP TABLE IF EXISTS cwd_doc_list;';
$qry = mysqli_query($conn, $sql);

// Get list of documents.
$sql = "CREATE TABLE cwd_doc_list AS "
    . "SELECT doc_id, ca_active AS `Active`, doc_ca AS `ADI`, ca_clients_id AS `eUnify`, ca_name AS `Assn Name`, lu_text AS `Group`,"
    . " doc_type AS `Type`, doc_name AS `Doc Name`, doc_desc AS `Description`, doc_file AS 'File', "
    . " CONCAT('https://www.adi-smartsource.com/clients/CWD/', doc_ca, '/cadocs/', doc_file) AS `Link`, "
    . " CONCAT('D:/WWWRoot/adi/clients/CWD/', doc_ca, '/cadocs/', doc_file) AS `Test` "
    . "FROM documents INNER JOIN ca1 ON doc_ca = ca_id "
    . "LEFT JOIN lu_document_groups ON doc_group = lu_value "
	. "WHERE doc_cam = 6 AND ca_active = 'Y' AND NOT doc_include = 'NONE' AND NOT doc_id = 37831 "
	. "ORDER BY ca_name, doc_group, doc_type, doc_name, doc_file";

$qry = mysqli_query($conn, $sql);
if (!$qry) {
	echo "Unable to create doc data table:<br>Error was: " . mysqli_error($conn) . '<br>'
		 . 'SQL was: ' . $sql;
    mysqli_close($conn);
    die();
}

$count = mysqli_affected_rows($conn);
if ($count == 0) {
    echo 'No records found.';
    mysqli_close($conn);
    die();
} else {
    echo $count . ' docs found<br>';
}
*/

// Copy doc to new folder
$sql = 'SELECT * FROM cwd_doc_list '
    . 'WHERE eUnify >= "13955" '
    . 'ORDER BY `eUnify`, `Group`, `Type`, `File`';
$qry = mysqli_query($conn, $sql);
if (!$qry) {
    echo 'Readback query failed:&ensp;Err: ' . mysqli_error($conn) . '<br>&ensp;SQL: ' . $sql;
    mysqli_close($conn);
    die();
}
if (mysqli_num_rows($qry) == 0) {
    echo 'No recs returned on readback.';
    mysqli_free_result($qry);
    mysqli_close($conn);
    die();
}

while ($row = mysqli_fetch_assoc($qry)) {
    ReadPrep($row);
    extract($row);

    $Test = trim($Test);

    if (strlen($Test) == 0) {
        $sql2 = 'UPDATE cwd_doc_list SET doc_file = "(No doc uploaded to ADI.)" WHERE doc_id = ' . $doc_id;
        $qry2 = mysqli_query($conn, $sql2);
        continue;
    }
    if (is_file($Test)) {
        $outpath = $outbase . '/' . $eUnify;
        if (!is_dir($outpath)) mkdir($outpath);
        if (!copy($Test, $outpath . "/" . $File)) {
            echo 'File copy failed: <br>Input: ' . $Test . '<br>Output: ' . $outpath . "/" . $File;
            mysqli_free_result($qry);
            mysqli_close($conn);
            die();
        }
    } else {
        $bads[] = $doc_id;
        $sql2 = 'REPLACE INTO cwd_not_found VALUES (' . $doc_id . ', ' . $ADI . ', "' . $File . '")';
        $qry2 = mysqli_query($conn, $sql2);
        if (!$qry2) {
            echo 'Missing doc update failed: <br>Err: ' . mysqli_error($conn) . '<br>SQL: ' . $sql2 . '<br>';
        }
        echo 'CA ' . $ADI . '  ' . $eUnify . ' Missing File: ' . $Test . '<br>';
    }
}
mysqli_free_result($qry);
mysqli_close($conn);
session_write_close();
set_time_limit(1000);
die("<br>Finished");
?>