<?php // https://thenewais.com/software/unlock.php
/**
 * This script is started manually in case the SwiftMailer
 * message spooling lock gets "stuck."  This MUST be in the
 * same directory as the adiInclude.php script.
 */

// RAY error handlers
ini_set('display_errors', TRUE);
ini_set('log_errors', TRUE);
ini_set('error_log', 'error_log.txt');
error_reporting(E_ALL);

// This is the locking mechanism.
$lock = 'spool_lock';
rmdir($lock);
