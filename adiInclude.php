<?php
// ini_set('display_errors', FALSE);
// ini_set('log_errors', TRUE);
// ini_set('error_log', 'error_log.txt');
// error_reporting(E_ALL);

/* THINGS TO REMEMBER:
	$qry = mysqli_query($conn, $sql);
	$row = mysqli_fetch_assoc($qry);
	extract($row);

-	Graphic paths are defined as $_SERVER['DOCUMENT_ROOT'] . "\\images\\boa_logo.gif"
	NullPost does not "clean" values, it only allows a default to be set.
	CleanPost removes dangerous characters and, by default, CR/LFs. To retain
		CR/LF, add "N" as 3rd parameter.

	2025-04-14 - Added function YNU;
	2024-10-25 - Made default database "cwd" versus "adi".
	2024-08-08 - Replaced ADI emails with new ones.
	2024-08-06 - Corrected query bug in function OrderCharges.
*/

// Include refactored files
require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/utils.php';
require_once 'includes/html_helpers.php';
require_once 'includes/business_logic.php';
require_once 'includes/session.php';
require_once 'includes/classes.php';

?>