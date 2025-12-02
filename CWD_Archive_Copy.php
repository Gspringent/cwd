<?php
include_once("adiInclude.php");
SessionSet(false, "CWD_ReportsCopy");
set_time_limit(0);

/* 
	Copies all CWD reports from two archives to a folder and creates a report listing the orders.
	
    2023-06-02
        Per Marshall, just pull the Disclosures. (Change other program to get all since 2020-01-01.)
    2023-06-01
        Created by Bruce from CWD_Reports_Copy.
*/

$last_home = -1;
$orders = 0;
$reports = 0;
$lenders = 0;
$others = 0;
$missing_reports = 0;
$missing_lenders = 0;
$missing_others = 0;
$total_lenders = 0;
$total_others = 0;

$outbase = "D:/WWWRoot/adi/CWD_Insignia";
$report = $outbase . "/Insignia Orders.txt";
$ca_id = 1302;
$ca_clients_id = "13110";
$ca_alias = "Insignia";
$assns = 1;

$missing = array();

$paths = array(
    "K:/ADI_Archive_to_2017-07-01/clients/CWD/1302",
    "K:/ADI_Archive_to_2018-01-01/clients/CWD/1302",
    "D:/WWWRoot/adi/clients/CWD/1302",
    "K:/CA1302"
);
foreach ($paths as $path) {
    if (!is_dir($path)) die("Input path " . $path . " was not found.");
}
clearstatcache();

if (!is_dir($outbase)) {
    if (!mkdir($outbase)) {
        die("Unable to create output folder " . $outbase);
    };
}
clearstatcache();

if (file_exists($report)) unlink($report);
clearstatcache();

$r = fopen($report, "w");
if (!$r) die("Could not open report file " . $report);

fwrite($r, "REPORTS ISSUED FOR INSIGINA (13110)\n\n");
fwrite($r, "KEY:\n");
fwrite($r, "  [Order Number]_[Ver].pdf is the data report. If [Ver] is > 1, multiple reports were\n"
    . "    created and delivered for the same order. The highest [Ver] was the final one.\n");
fwrite($r, "  File names ending in '_Misc.pdf' are miscellaneous documents included with an order.\n\n");

fwrite($r, "If you cannot find the file(s) for an order, check the list at the bottom of this report.\n\n");

$conn = ConnectDB();

// Fetch all orders.
$sql2 = "SELECT ord_id, ord_number, ord_report_type, ord_delivered_time, ord_status, ord_home,"
    .  " ord_home_house, ord_home_street, ord_home_unit, ord_lender_id, ord_misc_id "
    . "FROM orders "
    . "WHERE ord_ca = 1302 AND ord_report_type = 'Disclosure' AND ord_delivered_time IS NOT NULL "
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
    fwrite($r, " - No orders were returned by query.\n");
    fclose($r);
    mysqli_free_result($qry2);
    mysqli_close($conn);
    die("No orders were returned by query: <br><br>" . $sql);
}
$orders = mysqli_num_rows($qry2);

while($row2 = mysqli_fetch_assoc($qry2)) { 
    ReadPrep($row2);
    extract($row2);
    $docs_found = false;

    if ($ord_home != $last_home) {
        $txt = "\n" . $ord_home_house . ' ' . $ord_home_street . ' ' . $ord_home_unit . "\n";
        fwrite($r, $txt);
        $last_home = $ord_home;
    }

    fwrite($r, '  ' . str_pad($ord_report_type, 15, ' ') . $ord_number . '  ' . date('M d, Y', strtotime($ord_delivered_time)) . "\n");
/*
    if ($ord_lender_id > -1) {
        $total_lenders++;
        fwrite($r, "  - Included custom lender report.\n");
    }
*/
    if ($ord_misc_id > 0) {
        $total_others++;
        fwrite($r, "  - Included miscellaneous document.\n");
    }
    if ($ord_status == "Cancelled") {
        fwrite($r, "  - Order was cancelled after delivery.\n");
    }

    // Get reports
    foreach($paths as $path) {
        $glob_path = $path . "/reports/" . $ord_number . "*.pdf";
        $glob_files = glob($glob_path);
        if (count($glob_files) == 0) {
            clearstatcache();
            continue;
        } elseif (!$glob_files) {
            clearstatcache();
            fclose($r);
            mysqli_free_result($qry2);
            mysqli_close($conn);
            die("Reports glob failed.");
        } else {
            $docs_found = true;
            foreach ($glob_files as $file) {
                if (!copy($file, $outbase . "/" . basename($file))) {
                    fwrite($r, "  - REPORT COPY FAILED.\n");
                    echo '<br>Report copy failed:';
                    echo '<br>Input:  ' . $file;
                    echo '<br>Output: ' . $outbase . "/" . basename($file);
                } else {
                    $reports++;
                }
            }
        } 
        clearstatcache();
/*
        // copy lender form
        if ($ord_lender_id > -1) {
            $lend_file = $path . "/forms/" . substr($ord_number,4) . "_Lender.pdf";
            if (file_exists($lend_file)) {
                if (!copy($lend_file, $outbase . "/" . $ord_number . "_Lender.pdf")) {
                    fwrite($r, "  - CUSTOM LENDER REPORT COPY FAILED\n");
                    echo '<br>Lender copy failed:';
                    echo '<br>input:  ' . $lend_file;
                    echo '<br>output: ' . $outbase . "/" . $ord_number . "_Lender.pdf";
                } else {
                    $lenders++;
                }
            } else {
                fwrite($r, "  - Custom lender report is missing.\n");
                echo '<br>Missing Lender input:  ' . $lend_file;
                $missing_lenders++;
            }
            clearstatcache();
        }
*/
        if ($ord_misc_id > -1) {
            $lend_file = $path . "/forms/" . substr($ord_number,4) . "_Misc.pdf";
            if (file_exists($lend_file)) {
                if (!copy($lend_file, $outbase . "/" . $ord_number . "_Misc.pdf")) {
                    fwrite($r, "  - MISCELLEANOUS DOCUMENT COPY FAILED\n");
                    echo '<br>Misc copy failed:';
                    echo '<br>input:  ' . $lend_file;
                    echo '<br>output: ' . $outbase . "/" . $ord_number . "_Lender.pdf";
                } else {
                    $others++;
                }
            } else {
                fwrite($r, "  - Miscelleanous document is missing.\n");
                echo '<br>Missing Misc input:  ' . $lend_file;
                $missing_others++;
            }
            clearstatcache();
        }
        break;
    } // end of for each path

    if (!$docs_found) {
        fwrite($r, "  - No reports were available for this order.\n");
        $missing_reports++;
        $missing[$ord_number] = $ord_home_house . ' ' . $ord_home_street . ' ' . $ord_home_unit;
    }
} // END OF ORDERS WHILE

mysqli_free_result($qry2);
mysqli_close($conn);

fwrite($r, "\n\n" . str_pad($orders, 6, ' ', STR_PAD_LEFT) . " Disclosure orders found\n");
//fwrite($r, str_pad($total_lenders, 6, ' ', STR_PAD_LEFT) . " had custom lender reports\n");
fwrite($r, str_pad($total_others, 6, ' ', STR_PAD_LEFT) . " had miscelleanous documents\n\n");

fwrite($r, str_pad($reports, 6, ' ', STR_PAD_LEFT) . " Disclosure reports copied\n");
fwrite($r, str_pad($missing_reports, 6, ' ', STR_PAD_LEFT) . " Disclosure reports were missing\n\n");

//fwrite($r, str_pad($lenders, 6, ' ', STR_PAD_LEFT) . " custom lender reports copied\n");
//fwrite($r, str_pad($missing_lenders, 6, ' ', STR_PAD_LEFT) . " missing custom lender reports\n\n");

fwrite($r, str_pad($others, 6, ' ', STR_PAD_LEFT) . " Miscellaneous documents copied\n");
fwrite($r, str_pad($missing_others, 6, ' ', STR_PAD_LEFT) . " Missing miscellaneous documents\n\n");

$total = $reports + $others;
fwrite($r, str_pad($total, 6, ' ', STR_PAD_LEFT) . " Total Files Copied\n\n");

fwrite($r, count($missing) . " Orders did not have reports available:\n\n");
ksort($missing);
foreach ($missing as $ord => $addr) {
    fwrite($r, $ord . ' - ' . $addr . "\n");
}
fclose($r);
set_time_limit(1000);

die("<br><br>Finished");
?>