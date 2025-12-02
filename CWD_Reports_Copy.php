<?php
include_once("adiInclude.php");
SessionSet(false, "CWD_Reports_Copy");
set_time_limit(0);

/* 
	Copies all CWD reports since 1/1/2020 to a folder and creates a report listing the orders.
	
    2023-06-26
        Moved output to K:/
    2023-06-01
        Added delivered and later cancelled orders.
    2023-05-31
        Due to server time-outs, had to change to do one association at a time so that
          program can be re-started.
        If restart is necessary, rename the .txt file to "_x" and delete the sub-folder for
          the last association processed. NOTE: Associations are processed in alpha order.
	2023-05-25
        Created by Bruce from adiDocsIncluded.
*/

$last_ca = -1;
$last_home = -1;
$assns = 0;
$orders = 0;
$reports = 0;
$lenders = 0;
$others = 0;
$inbase = "D:/WWWRoot/adi/clients/CWD/";
$outbase = "K:/CWD_Reports";
$report = "K:/CWD_Reports/ReportList.txt";

if (file_exists($report)) unlink($report);
clearstatcache();

if (!is_dir($outbase)) mkdir($outbase);
clearstatcache();

$r = fopen($report, "w");
if (!$r) die("Could not open report file " . $report);
fwrite($r, "CWD REPORTS ISSUED\n\n");
fwrite($r, "KEY:\n");
fwrite($r, "  [Order Number]_[Ver].pdf is the data report. If [Ver] is > 1, multiple reports were\n"
    . "    created and delivered for the same order. The highest [Ver] was the final one.\n");
fwrite($r, "  File names ending in '_Lender.pdf' are custom lender reports included with an order.\n");
fwrite($r, "  File names ending in '_Misc.pdf' are miscellaneous documents included with an order.\n\n");

$conn = ConnectDB();

// Print the list of orders by association, address.
// Begin by getting list of active associations.
$sql = "SELECT ca_id, ca_alias, ca_clients_id FROM ca1 "
    . "WHERE ca_cam = 6 AND ca_active = 'Y' "
    . "ORDER BY ca_alias";
$qry = mysqli_query($conn, $sql);
if (!$qry) {
    trigger_error("Query for association list failed:\n  Error: " . mysqli_error($conn)
        . "\n  SQL: " . $sql . "\n");
    mysqli_close($conn);
    fclose($r);
    die("Association query failed.");
}
if (mysqli_num_rows($qry) == 0) {
    mysqli_free_result($qry);
    mysqli_close($conn);
    fclose($r);
    die("No associations found.");
}

echo '<br>' . mysqli_num_rows($qry) . ' Active associations found<br>';

while($row = mysqli_fetch_assoc($qry)) {
    ReadPrep($row);
    extract($row);
    $ca_alias = str_ireplace("&#039;", "'", $ca_alias);
    fwrite($r, "\n" . $ca_alias . " (" . $ca_clients_id . ")\n");
    $assns++;
    $rpts_base = $inbase . $ca_id . "/reports/";
    $forms_base = $inbase . $ca_id . "/forms/";
    $ca_out = $outbase . "/" . $ca_clients_id;
    if (!is_dir($ca_out)) {
        if (!mkdir($ca_out)) {
            fwrite($r, "\n  COULD NOT CREATE OUTPUT FOLDER\n");
            mysqli_free_result($qry);
            mysqli_close($conn);
            fclose($r);
            die("Could not create folder " . $ca_out);
        }
    } else {
        clearstatcache();
        fwrite($r, " - Already processed. See previous report.\n");
        continue;
    }
    $last_home = -1;

    // Fetch the orders for that assn.
    $sql2 = "SELECT ord_id, ord_number, ord_report_type, ord_status, ord_home,"
        .  " ord_home_house, ord_home_street, ord_home_unit, ord_lender_id, ord_misc_id "
        . "FROM orders "
        . "WHERE ord_ca = " . $ca_id 
        . " AND ord_delivered_time IS NOT NULL AND ord_delivered_time >= '2020-01-01' "
        . "ORDER BY ord_home_street, ord_home_house, ord_home_unit, ord_delivered_time";
    $qry2 = mysqli_query($conn, $sql2);
    if (!$qry2) {
        trigger_error("Query for report data failed:\n  Error: " . mysqli_error($conn)
            . "\n  SQL: " . $sql2 . "\n");
        mysqli_close($conn);
        fclose($r);
        die("Reports query failed.");
    }
    if (mysqli_num_rows($qry2) == 0) {
        mysqli_free_result($qry2);
        fwrite($r, " - There are no reports for this association.\n");
        continue;
    }
    while($row2 = mysqli_fetch_assoc($qry2)) { 
        ReadPrep($row2);
        extract($row2);

        if ($ord_home != $last_home) {
            $txt = "  " . $ord_home_house . ' ' . $ord_home_street . ' ' . $ord_home_unit . "\n";
            fwrite($r, $txt);
            $last_home = $ord_home;
        }

        foreach (glob($rpts_base . $ord_number . "*.pdf") as $file) {
            fwrite($r, '    ' . str_pad($ord_report_type, 15, ' ') . str_pad(basename($file),22, ' '));
            if (!file_exists($file)) {
                fwrite($r, "  - Report file is missing.\n");
                echo '<br>Missing Report file: ' . $file;
            } elseif (!copy($file, $ca_out . "/" . basename($file))) {
                fwrite($r, "  - REPORT COPY FAILED.\n");
                echo '<br>Report copy failed:';
                echo '<br>Input:  ' . $file;
                echo '<br>Output: ' . $ca_out . "/" . basename($file);
            } else {
                $reports++;
                fwrite($r, date('M d Y', filemtime($file)) . "\n");
            }
        }
        clearstatcache();

        if ($ord_lender_id > -1) {
            $lend_file = $forms_base . substr($ord_number,4) . "_Lender.pdf";
            if (file_exists($lend_file)) {
                if (!copy($lend_file, $ca_out . "/" . substr($ord_number,4) . "_Lender.pdf")) {
                    fwrite($r, "  COULD NOT COPY CUSTOM LENDER REPORT " . $lend_file . "\n");
                    echo '<br>Lender copy failed:';
                    echo '<br>input:  ' . $lend_file;
                    echo '<br>output: ' . $ca_out . "/" . substr($ord_number,4) . "_Lender.pdf";
                } else {
                    $lenders++;
                    fwrite($r, "    - Included custom lender report " . substr($ord_number,4) . "_Lender.pdf\n");
                }
            } else {
                fwrite($r, "    - Custom lender report is missing.\n");
                echo '<br>Missing Lender input:  ' . $lend_file;
            }
            clearstatcache();
        }
 
        if ($ord_misc_id > -1) {
            $lend_file = $forms_base . substr($ord_number,4) . "_Misc.pdf";
            if (file_exists($lend_file)) {
                if (!copy($lend_file, $ca_out . "/" . substr($ord_number,4) . "_Misc.pdf")) {
                    fwrite($r, "  COULD NOT COPY MISCELLEANOUS DOCUMENT " . $lend_file . "\n");
                    echo '<br>Misc copy failed:';
                    echo '<br>input:  ' . $lend_file;
                    echo '<br>output: ' . $ca_out . "/" . substr($ord_number,4) . "_Lender.pdf";
                } else {
                    $others++;
                    fwrite($r, "    - Included miscelleanous document " . substr($ord_number,4) . "_Misc.pdf\n");
                }
            } else {
                fwrite($r, "    - Miscelleanous document is missing.\n");
                echo '<br>Missing Misc input:  ' . $lend_file;
            }
            clearstatcache();
        }
        if ($ord_status == "Cancelled") {
            fwrite($r, "  - This order was cancelled after delivery.\n");
        }
    } // END OF ORDERS WHILE

    mysqli_free_result($qry2);

} // END OF CAs WHILE

mysqli_free_result($qry);
mysqli_close($conn);

fwrite($r, "\n\n" . str_pad($assns, 6, ' ', STR_PAD_LEFT) . " active associations\n");
fwrite($r, str_pad($reports, 6, ' ', STR_PAD_LEFT) . " reports\n");
fwrite($r, str_pad($lenders, 6, ' ', STR_PAD_LEFT) . " custom lender reports\n");
fwrite($r, str_pad($others, 6, ' ', STR_PAD_LEFT) . " miscellaneous documents\n");

fclose($r);
set_time_limit(1000);

die("<br><br>Finished");
?>