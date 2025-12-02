<?php 
include_once("adiInclude.php");
SessionSet(false, "adiArchiveEmails");

$version = "Ver. 2023-06-29";

/*
	adiArchiveEmails.php

    Searches for orders archived in folder 2022-01-01 and moves any emails for those
    orders to that archive, placing them in the proper cam/ca/emails folder.
    File name is added to the archive report.

*/

$inpath = "D:/WWWRoot/adi/emails/";
$infile = '';
$outbase = "K:/ADI_Archive_to_2022-01-01/clients/";
$outfolder = '';
$outfile = '';
$rptpath = "K:/ADI_Archive_to_2022-01-01/Archive.log";
$last_ca = -1;
$limit = 2000;
$bads = 0;
if (!isset($_SESSION['no_email_file'])) $_SESSION['no_email_file'] = 0;

$log = fopen($rptpath,"a");
if (!$log) {
    die("Could not open report for appending info.");
}

if (isset($_GET['type'])) $type = $_GET['type'];
else $type = '';

$conn = ConnectDB();

if ($type == "client") {
    $sql = "SELECT email_id, email_cam, email_type, cam_code, email_ca, email_order "
            . "FROM emails INNER JOIN cam ON email_cam = cam_id "
            . "WHERE email_cam > 0 AND email_ca > 0 AND email_success = 'Y' AND email_archived IS NULL AND email_time < '2022-01-01' "
            . "ORDER BY cam_code, email_ca, email_type, email_id "
            . "LIMIT " . $limit;
    $qry = mysqli_query($conn, $sql);
    if (!$qry) {
        $err = "Could not fetch client email records:<br>" . mysqli_error($conn) . '<br>SQL: ' . $sql . '<br>';
        fclose($log);
        mysqli_close($conn);
        die($err);
    }
    $recs = mysqli_num_rows($qry);   
    if ($recs > 0) {
        fwrite($log, "\r\nArchiving " . number_format($recs,0) . " client emails...");

        // process return
        while($row = mysqli_fetch_assoc($qry)) {
            extract($row);
            $outfolder = $outbase . $cam_code . "/" . $email_ca . "/emails";
            if (!is_dir($outfolder)) {
                if (!mkdir($outfolder, 0777, true)) {
                    $err = "Could not create folder " . $outfolder;
                    mysqli_free_result($qry);
                    mysqli_close($conn);
                    fclose($log);
                    die($err);
                }
            }

            $filename = $email_type . str_pad($email_id, 8, "0", STR_PAD_LEFT) . ".html";
            $infile = $inpath . $filename;
            if (!is_file($infile)) {
                fwrite($log, "\r\nEmail " . $filename . " does not exist.");
                $bads++;
                if ($bads > 10) {
                    $err = "Too many missing files. Aborting. ";
                    mysqli_free_result($qry);
                    mysqli_close($conn);
                    fclose($log);
                    die($err);
                } else {
                    continue;
                }
            }
            clearstatcache();

            $outfile = $outbase . $cam_code . "/" . $email_ca . "/emails/" . $filename;
            if (is_file($outfile)) {
                fwrite($log, "\r\n" . $outfile . " was already in archive."); // Deleting from server.");
//                unlink($infile);
                $bads++;
                if($bads > 10) {
                    $err = "Too many existing files in archive. Aborting. ";
                    mysqli_free_result($qry);
                    mysqli_close($conn);
                    fclose($log);
                    die($err);
                }
            } elseif (!rename($infile, $outfile)) {
                $err = "Failed to move file " . $infile . " to " . $outfile;
                mysqli_free_result($qry);
                mysqli_close($conn);
                fclose($log);
                die($err);
            } else {
                fwrite($log, "\r\n  " . $cam_code . '/' . $email_ca . '/' . $filename);
            }
            clearstatcache();

            $sql2 = "UPDATE emails SET email_archived = '2022-01-01' WHERE email_id = " . $email_id;
            $qry2 = mysqli_query($conn, $sql2);
            if (!$qry2) {
                $err = "File " . $filename . " was moved to archive but update of table emails failed:<br>"
                    . "&ensp;Err: " . mysqli_error($conn) . '<br>&ensp;SQL: ' . $sql2;
                mysqli_free_result($qry);
                mysqli_close($conn);
                fclose($log);
                die($err);
            }
        } // end of read while

        // this re-submits the page so that the next batch can be processed
        mysqli_free_result($qry);
        mysqli_close($conn);
        fclose($log);
        header("location: adiArchiveEmails.php?type=client");
        die("Past client redirect.");

    } else {
        // no records remain
        mysqli_free_result($qry);
        $type = "user";
    } // end of 0 recs returned
} // end of type = client

if ($type == "fix") {
    $a = glob("K:/ADI_Archive_to_2022-01-01/user_emails/*.html");
    $x = 0;
    foreach ($a as $f) {
        $id = str_ireplace("K:/ADI_Archive_to_2022-01-01/user_emails/", '', $f);
        $id = substr($id,3);
        $id = trim($id,"0");
        $id = str_ireplace(".html", '', $id);
        $sql = "UPDATE emails SET email_archived = '2022-01-01' WHERE email_id = " . $id;
        $qry = mysqli_query($conn, $sql);
        if (!$qry) {
            $err = mysqli_error($conn);
            mysqli_close($qry);
            die('<br>' . $err . '<br>' . $sql);
        }
        $x++;
    } // end of foreach
    mysqli_close($conn);
    echo '<br>' . $x . ' records updated';
} // end of fix


if ($type == 'user') {
/*
    User Emails:
	Ins		Agent Assignment:	Sent when an Insurance Agent is assigned to an association.
								ID PASSED IS THE ca_id FOR ca7!
	Pwd		Password Email:		Sent upon request.  If $reason is "Reset", different text is used.
	Reg		Registration:		Sent to user upon registering.
	Usr		User Info Change:	Sent to old and, if changed, new email address on user update.
*/
    $outpath = "K:/ADI_Archive_to_2022-01-01/user_emails/"; 
    $sql = "SELECT email_id, email_type "
            . "FROM emails "
            . "WHERE email_success = 'Y' AND email_archived IS NULL AND email_time < '2022-01-01'"
            . " AND (email_type = 'Ins' OR email_type = 'Pwd' OR email_type = 'Reg' OR email_type = 'Usr') "
            . "ORDER BY email_type, email_rec "
            . "LIMIT " . $limit;
    $qry = mysqli_query($conn, $sql);
    if (!$qry) {
        $err = "Could not fetch user email records:<br>" . mysqli_error($conn) . '<br>SQL: ' . $sql . '<br>';
        mysqli_close($conn);
        die($err);
    }
    $recs = mysqli_num_rows($qry);   
    if ($recs > 0) {
        fwrite($log, "\r\nArchiving " . number_format($recs,0) . " user emails...");

        // process return
        while($row = mysqli_fetch_assoc($qry)) {
            extract($row);
            $filename = $email_type . str_pad($email_id, 8, "0", STR_PAD_LEFT) . ".html";
            $infile = $inpath . $filename;
            if (!is_file($infile)) {
                fwrite($log, "\r\nFile " . $infile . " does not exist.");
                $_SESSION['no_email_file'] = $_SESSION['no_email_file'] + 1; 
                continue;
            }
            clearstatcache();

            $outfile = $outpath . $filename;
            if (is_file($outfile)) {
                fwrite($log, "\r\n" . $filename . " was already in archive.");
                unlink($infile);
            } elseif (!rename($infile, $outfile)) {
                $err = "Failed to move user email " . $filename . " to archive.";
                mysqli_free_result($qry);
                mysqli_close($conn);
                fclose($log);
                die($err);
            } else {
                fwrite($log, "\r\n  " . $filename);                                
            }
            clearstatcache();
            $sql2 = "UPDATE emails SET email_archived = '2022-01-01' WHERE email_id = " . $email_id;
            $qry2 = mysqli_query($conn, $sql2);
            if (!$qry2) {
                $err = "<br>Update query failed:<br>Err: " . mysqli_error($conn) . 'Mbr>SQL: ' . $sql2;
                mysqli_free_result($qry);
                mysqli_close($conn);
                fclose($log);
                die($err);
            }
        } // end of read while
        mysqli_free_result($qry);
        mysqli_close($conn);
        fclose($log);
        header("location: adiArchiveEmails.php?type=user");
        die("Past user redirect.");

    } else {
        mysqli_free_result($qry);
        mysqli_close($conn);
        fwrite($log, "\r\n\r\nArchive of emails was successful.");
        fclose($log);
        die('Email archive is finished.');
    } // end of no recs returned
 } // end of type = user

 die("Past end of email archive logic.")
?>
