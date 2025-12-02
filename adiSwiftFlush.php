<?php // software/adiSwiftFlush.php
/**
 * This script is started asynchronously after any script that
 * uses SwiftMailer message spooling.  It gets the messages from
 * the spool directories and sends them to SMTP for mailing.
 *
 * There is no browser output, however an error_log file may be created.
 *
 * RAY notes 03/12/2020:
 * I do not know what appropriate values should be injected into
 * setTimeout(), setMessageLimit(), setTimeLimit()
 * http://hackergarage.github.io/ThaFrame/Swift/Transport/Swift_Transport_EsmtpTransport.html#methodsetTimeout
 *
 * SEE: http://jrgns.net/blog/2012/12/20/setting-up-the-swiftmailer-spooler.html
 */

// RAY error handlers
// ini_set('display_errors', FALSE);
// ini_set('log_errors', TRUE);
// ini_set('error_log', 'error_log.txt');
// error_reporting(E_ALL);


// Allow this script to keep running after request is aborted
ignore_user_abort(TRUE); // IMPORTANT this script is started via a POST request that times out after 1 second

require_once("adiInclude.php");
require_once 'swiftmailer-5.x/lib/swift_required.php';


// The POST request that starts this script identifies the directory
$dir = $_POST['dir'];
// error_log($dir);


// If failures occur, they will be put here and get logged
$failures = [];


// Determine the time of day and if it is between hour:31:00 and hour:33:30 dither a bit to allow interfering processes to complete
function dither($seconds = 5){
    $limit = ini_get('max_execution_time');
    set_time_limit($limit);
    $time = date('is'); // MinutesSeconds with leading zeros
	if ( ($time < '3100') || ($time > '3330') ) return;
	sleep($seconds);
	dither();
}
dither();


// If there are "hung" messages (left in sending status) correct the names so they will get sent
$sdir = array_diff(scandir($dir), ['..', '.']);
foreach ($sdir as $filename) {
    if (preg_match('/sending$/i', $filename)) {
        error_log('Hung email, retrying: ' . $dir . DIRECTORY_SEPARATOR . $filename);
        $newname = str_replace('.sending', NULL, $filename);
        rename("$dir/$filename", "$dir/$newname");
    }
}


// An instance of the spool pointing to the path we got from the POST request
$spool = new Swift_FileSpool($dir);


// A new instance of Swift_SpoolTransport, inject Swift_FileSpool
$transport = Swift_SpoolTransport::newInstance($spool);


// An instance of the SMTP Transport (customized for ADI)
$host = '10.48.0.5';
$port = 25;
$security = NULL;
$SMTPtransport = Swift_SmtpTransport::newInstance($host, $port, $security)
  ->setTimeout(120)  // 120 seconds?
;


/**
 * It is possible, but unlikely, that two flushQueue operations can occur concurrently, and
 * both of them may attempt to send the same message.  When this race happens, PHP will
 * throw a warning about an attempt to unlink() a non-existent file.  This is OK.
 * We use this error handler to identify and suppress these unwanted warnings.
 * https://www.php.net/manual/en/function.set-error-handler.php
 */
function my_error_handler($errno, $errstr, $errfile, $errline) {
    $rgx
    = '/'                 // Regex delimiter
    . '.*?'               // Anything or nothing
    . 'unlink'            // Literal (function name)
    . '.*?'               // Anything or nothing
    . 'message\.sending'  // Literal (file name)
    . '/'                 // Regex delimiter
    . 'i'                 // flags: Case insensitive
    ;
    if (preg_match($rgx, $errstr)) return TRUE;
    return FALSE;
}
set_error_handler('my_error_handler');


// Fetch the spool and send the messages (not sure about MessageLimit and TimeLimit)
$spool = $transport->getSpool();
$spool->setMessageLimit(50);
$spool->setTimeLimit(100);

try {
    $sent = $spool->flushQueue($SMTPtransport, $failures);
}
catch (Swift_IoException $e) {
    error_log($e->getMessage());
}

restore_error_handler();

// Log the failures, if any
if (!empty($failures)) {
    foreach ($failures as $failure) {
        error_log($failure);
    }
}

