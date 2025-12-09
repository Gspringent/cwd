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

// Path information: Note "\" vs "/"
//	$_SERVER['REQUEST_URI'] returns "/adi/software/[page]"
//	$_SERVER['DOCUMENT_ROOT'] returns "D:\wwwroot"


// RAY-URLS 2021-11-10
$siteURL = "https://resales.cwdgroup.com/adi";
//echo 'siteURL: ' . $siteURL . '<br>';

// RAY-URLS 2021-11-10 path for PHP scripts (note no trailing slash)
$softURL = $siteURL . '/software';
//echo 'softURL: ' . $softURL . '<br>';

$siteroot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']) . "/adi";
$siteroot2 = str_replace('\\', '\\\\', $_SERVER['DOCUMENT_ROOT']) . "\\\\adi";

//die($siteroot . '<br>' . $siteroot2);
// Site administrator's email.
$adminemail = "bruce@resaledocpro.com";
$adminallow = "#Treerat!0357";

// Set Global for $browsername.
global $browsername;

// Used to determine the page type passed in encrypted link.
$aryEncrypt = array(0=>"", 2=>'rpts', 3=>"dlvy", 4=>"insp",
	5=>"emls", 6=>"clse", 7=>"pymt", 9=>"info");

// Used for source of blanking lender fields on Automated Lender Forms
$aryLenderBlankIf = array();
	$aryLenderBlankIf[] = array("--" 	=> '(Never blanked.)');
	$aryLenderBlankIf[] = array("(n/a)" => "Answer is '(n/a)'");
	$aryLenderBlankIf[] = array("(none)" => "Answer is '(none)'");
	$aryLenderBlankIf[] = array("Zero"	=> "Answer is Zero");
	$aryLenderBlankIf[] = array("Yes" => "Field x is 'Yes'");
	$aryLenderBlankIf[] = array("No"	=> "Field x is 'No'");

// monthAry is used on a lot of pages, so it is defined here.
$monthAry = array("Jan" => 1, "Feb" => 2, "Mar" => 3, "Apr" => 4, "May" => 5, "Jun" => 6,
	"Jul" => 7, "Aug" => 8, "Sep" => 9, "Oct" => 10, "Nov" => 11, "Dec" => 12, "???" => 0);

$monthNumAry = array(1 => "Jan", 2 => "Feb", 3 => "Mar", 4 => "Apr", 5 => "May", 6 => "Jun",
	7 => "Jul", 8 => "Aug", 9 => "Sep", 10 => "Oct", 11 => "Nov", 12 => "Dec");


// Credit card convenience fees.  These are constants that can be edited here as needed.
$convenienceMax1 = 50.01;
$convenienceMax2 = 100;
$convenienceMax3 = 150;
$convenienceFee1 = 4;
$convenienceFee2 = 6;
$convenienceFee3 = 7;
$convenienceFee4 = 8;

// Initially, we are using flat fees for ACH and PayPal.
// ACH and PayPal were never used.  Left here in case the variables still appear in the code.
$ACHFee			 = 5;
$PayPalFee		 = 5;

// Options for home EV charging stations.
$aryEV = array(
	"0" => "This unit does not have an EV charging station.",
	"1" => "It is unknown if this unit has an EV charging station.",
	"2" => "This unit has an EV charging station.",
	"3" => "This unit has applied for an EV charging station and is awaiting approval.",
	"4" => "This unit has been approved for an EV charging station but it is not yet installed."
);
?>