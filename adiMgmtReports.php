<?php
include_once("adiInclude.php");
SessionSet(false, "adiMgmtReports");

/*
	Produces different management and financial reports based upon a date range that
	is selected or entered.  Reports available depend upon user type.
	
	THE COMBINED REPORT USES 2 DATE RANGES.  
	Most sections are "Last 2 Years".  Payments & Adjustments are only for the period being reported.
	The last 2 years must be recalculated based on the report period and cannot exceed the end of that 
	month or go back prior to 1/1/12.  Note:  Either can now be run as a period report.
	
	A special period selector is displayed when the Combined report	is selected.  At load, it's values
	are defaulted to the previous month.  When the combined report is selected, the following are done
	by function ChangedInput():
	
	1) The ca setting is forced to All and disabled.
	2) The regular Period is set to Last 2 Years, the radio buttons disabled and the dates recalculated.
	3) The special period pull-downs are displayed and loaded with the previous month.
		
	The report generating logic is ordered to produce the reports in the correct order for the Combined
	report.  The same action code of "generate" is used, with an additional test for "combined" as the 
	report type.

	2024-08-08 - Replaced all ADI emails with new ones.
*/

include_once("adiIncludeStats.php");

// Test for active session:
if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("Utilities: Restricted access.");

// Navigation.
PagePut("adiMgmtReports.php");

global $cam, $ca, $begDate, $thruDate, $endDate, $begComb, $endComb, $err;

// Get session vars.
$un		= $_SESSION['sn_user_id'];
$ut 	= $_SESSION['sn_user_type'];

if (isset($_SESSION['sn_client']) && $_SESSION['sn_client'] > 0) {
	$cam = $_SESSION['sn_client'];
} else {
	$_SESSION['sn_client'] = 0;
	$cam = NullPost('cam', 0);
}

$err = '';
$msg = '';
$lnk = '';
$cam_name = '';
$cam_alias = '';
$cam_code = '';
$cam_software_acctng = '';
$cam_tax_collect = "N";

$action 		= NullPost('action');				// values are '', 'cancel', 'generate'
$report			= NullPost('report', "select");		// see aryReport for values.
$invoiceID		= NullPost('invoiceID', 0);
$specificdate 	= NullPost('specificdate');
$specificdate2 	= NullPost('specificdate2');
$printwarn		= NullPost('printwarn', 'Y');
$ca				= NullPost('ca', -1);
$ca_alias		= '';
$ca_name		= '';
$adminType		= NullPost('adminType', 'Pending Now');	// see aryAdmin for values.

$thruDate 		= NullPost('thruDate', date('Y-m-d', time()));
$invoice		= NullPost('invoice', "* Select *");
$period			= NullPost('period', "This Month");

$pickedMonth 	= NullPost('pickedMonth', date('n', time()));
$pickedYear	 	= NullPost('pickedYear', date('Y', time()));

$sort			= NullPost('sort', "assn");

// These are the special period dates for the combined report.

$combMonth	= NullPost('combMonth', date('n', strtotime(date('Y-m-d', time()) . " -1 month")));
$combYear	= NullPost('combYear', date('Y', strtotime(date('Y-m-d', time()) . " -1 month")));
$conn = ConnectDB();

// Get the cam info.
if ($cam > 0) {
	$sql =	"SELECT cam_name, cam_alias, cam_code, cam_software_acctng, "
		.	"cam_tax_collect, cam_admin_fee_tracking "
		.	"FROM cam WHERE cam_id = " . $cam;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed retrieving cam info for cam_id " . $cam;
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No cam info returned for cam_id " . $cam;
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
	}
}

// Get the CA info.
if ($err == '' && $ca > 0) {
	$sql = "SELECT ca_name, ca_alias FROM ca1 WHERE ca_id = " . $ca;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed retrieving info for ca_id " . $ca;
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No info returned for ca_id " . $ca;
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
	}
}

$camname = HTMLPrep($cam_name);
$camalias = HTMLPrep($cam_alias);
$assnname = HTMLPrep($ca_name);

mysqli_close($conn);

if (!isset($_POST['begDate'])) {
	$m = date("M", time());
	$d = "-01-";
	$y = date("Y", time());
	$begDate 	= date('Y-m-d', strtotime($y . "-" . $m . "-01"));
} else {
	$begDate = date('Y-m-d', strtotime($_POST['begDate']));
}

if ($period == "Specific") {
	if (GoodDate($specificdate)) {
		if (date('Y-m-d', strtotime($specificdate)) > date('Y-m-d', time())) {
			$specificdate = date('Y-m-d', time());
		}
	} else {
		$specificdate = date('Y-m-d', time());
	}

	if (GoodDate($specificdate2)) {
		if (date('Y-m-d', strtotime($specificdate2)) > date('Y-m-d', time())) {
			$specificdate2 = date('Y-m-d', time());
		}
		if (date('Y-m-d', strtotime($specificdate2)) < date('Y-m-d', strtotime($specificdate))) {
			$specificdate2 = date('Y-m-d', strtotime($specificdate));
		}
	} else {
		$specificdate2 = date('Y-m-d', strtotime($specificdate));
	}
	$begDate = date('Y-m-d', strtotime($specificdate));
	$thruDate = date('Y-m-d', strtotime($specificdate2));
}

$thruDate 	= date('Y-m-d', strtotime($thruDate));
$endDate 	= date('Y-m-d', strtotime($thruDate . "+ 1 days"));

// Build arrays for lists.
$aryReports = array(
	"select"	=> "(Select)", 
	"--"		=> "--", 
	"addresses"	=> "Addresses for Reports",
	"activity"	=> "Annualized Activity",
	"buyers"	=> "Buyer Report", 
	"cacounts"	=> "CA Counts",
	"discounts"	=> "Discounts",
	"duporders" => "Duplicate Orders",
	"homecounts"=> "Home Counts",
	"daily"		=> "Orders Daily",
	"times"		=> "Processing Times",
	"stats"		=> "Production Stats");
	
if ($cam_software_acctng == "Jenark") $aryReports["delinquencies"] = "Delinquency Info";
            		
if ($ut == "System Admin" || $_SESSION['sn_user_mgmt_reports'] == "Y") { 
	$aryReports["---"] 			= "--";
	if ($cam == 8 || $cam == 494) {
		$aryReports["recap"] 	= "Account Recap";
	}
	$aryReports["adminfees"]	= "Admin Fees";
	$aryReports["revenue"]		= "Revenue By Month";
	$aryReports["carev"]		= "Revenue By Assn";
	$aryReports["sales"]		= "Sales By Month";
	$aryReports["payments"]		= "ADI Payments";
	$aryReports["adjustments"]	= "Adjustments";
	$aryReports["invoices"]	 	= "Statements";
	
	if ($ut == "System Admin") {
		$aryReports["----"] 	= "--";
		$aryReports["adirev"] 	= "ADI Revenue";
		$aryReports["combined"]	= "Supplemental Report";
	}
}
                
$aryAdmin = array(
	"Pending Now", 
//	"Pending at End of Period", 
	"Flagged During Period", 
//	"Flagged as Not Closing", 
//	"Flagged as Received",
//	"All Orders with Closing", 
//	"Totals for Period",
//	"Totals by Association"
);

if ($report == "addresses") {
	$arySort = array("delivery" => "Delivered Date", "address" => "Home Address");
	// First sort will always be association.
	
} elseif ($report == "buyers") {
	$arySort = array("assn" => "Association", "date" => "Order Date", "closing" => "Closing Date", 
			"report" => "Report Type", "buyer" => "Buyer Name");

} elseif ($report == "carev") {
	$arySort = array("assn" => "Association", "revup" => "Revenue ASC", "revdn" => "Revenue DESC");

} elseif ($report == "delinquencies") {
	$arySort = array("assn" => "Assn. Name", "code" => "Code", "cnt" => "Number Homes", "amtdn" => "Dollar Amount");

} elseif ($report == "duporders") {
	$arySort = array("assn" => "Assn. Name", "addr" => "Address", "count" => "Number Dups", "date" => "Order Date", 
		"delivery" => "Delivered Date", "closing" => "Closing Date", "cancelled" => "Cancelled Date");
			
} elseif ($report == "adminfees") {
	if ($adminType == "Totals by Association") {
		$arySort = array(
			"Association"	=> "Association",
			"Admin Fees"	=> "Admin Fees",
			"Pending"		=> "Pending",
			"Received"		=> "Received",
			"Not Closing"	=> "Not Closing",
			"Total"			=> "Total"
		);
		
	} elseif ($adminType == "Totals for Period") {
		$arySort = array(
			"Admin Fees"	=> "Admin Fees",
			"Pending"		=> "Pending",
			"Received"		=> "Received",
			"Not Closing"	=> "Not Closing",
			"Total"			=> "Total"
		);
		
	} elseif (stripos($adminType, "pending") !== false) {
		$arySort = array(
			"Account Number" 	=> "Account Number",
			"Address"			=> "Address",
			"Association"		=> "Association",
			"Delivered Date"	=> "Delivered Date",
			"Order Date"		=> "Order Date",
			"Order Number"		=> "Order Number"
		);
		
	} else {
		$arySort = array(
			"Account Number" 	=> "Account Number",
			"Address"			=> "Address",
			"Association"		=> "Association",
			"Closed Date"		=> "Closed Date",
			"Delivered Date"	=> "Delivered Date",
			"Order Date"		=> "Order Date",
			"Order Number"		=> "Order Number",
			"Status"			=> "Status"
		);
	}
	
} else {
	$arySort = array("assn" => "Association");
}

$aryInvoices = array("* Select *");

if ($report == "invoices") {
	$directory = $siteroot . '/billing/';
	$fileslist = glob($directory . "*.pdf");
	foreach($fileslist as $entry) {
		$entry = basename($entry, ".pdf");
		if ($cam_code > '') {
			if (substr($entry, 0, 3) == $cam_code) $aryInvoices[] = $entry;
		} else {
			$aryInvoices[] = $entry;
		}
	}
	rsort($aryInvoices);	
}

$aryMonths = array();
for ($m = 1; $m < 13; $m++) {
	$aryMonths[$m] = date('M', strtotime("2013-" . $m . "-10"));
}
$aryYears = array();
for ($y = date("Y", time()); $y >= 2025; $y--) {
	$aryYears[] = $y;
}
$aryYearsComb = array();
for ($y = date("Y", time()); $y >= 2013; $y--) {
	$aryYearsComb[] = $y;
}

//echo "beg=" . date('Y-m-d', strtotime($begDate)) . "  thru=" . date('Y-m-d', strtotime($thruDate));

if ($action == "cancelled") {
	$lnk = PagePop();
	$action = "goto";
}

session_write_close();

?>

<!DOCTYPE HTML>
<html lang="en">
<head>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1">
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">



<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW" />
<meta http-equiv="Cache-control" content="no-cache">

<title><?php if ($report == "select") echo 'Management Reports'; 
		else echo $aryReports[$report];?></title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>
<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";

if (lnk > '' && actn == "goto") window.location.replace(lnk);

var msg = "<?php echo $msg;?>";
if (msg > '') alert(msg);


function ChangedCombinedDate()
{
	// THESE TWO CONTROLS CAN ONLY BE CHANGED WHEN Combined IS THE SELECTED REPORT.
	var cm = document.getElementById('combMonth').value;
	var cy = document.getElementById('combYear').value;
	
	// Test for out of range.
	dtnow = new Date();
	yrnow = dtnow.getFullYear();
	monow = dtnow.getMonth() + 1;
	
	if (yrnow == cy && !(cm < monow)) {
		document.getElementById('combMonth').value = (monow - 1);
		document.getElementById('pickedMonth').value = (monow - 1);
		alert("Combined reports can only be run for past months. Set to last month.");
		return;
	}
	if (cy == 2013 && cm < 3) {
		document.getElementById('combMonth').value = (monow - 1);
		document.getElementById('combYear').value = yrnow;
		document.getElementById('pickedMonth').value = (monow - 1);
		document.getElementById('pickedYear').value = yrnow;
		alert("Combined reports can only be produced for months after February, 2013.");
		return;
	}	
	
	document.getElementById('pickedMonth').value = cm;
	document.getElementById('pickedYear').value = cy;
	
	bdt = new Date((cy - 1), 0, 1);	// beg is first day of previous year
	edt = new Date(cy, (cm - 1), 1);	// end set to first day of selected month
	edt.setMonth(edt.getMonth()+1);		// add one month to end.
	
	// for thru, copy that date, then go to last day of previous month.
	tdt = new Date((edt.getMonth()+1) + "/01/" + edt.getFullYear());
	tdt.setDate(0);
	
	var b = bdt.toDateString();
	var t = tdt.toDateString();
	var e = edt.toDateString();
	
	document.getElementById('begDate').value = b;
	document.getElementById('thruDate').value = t;
	document.getElementById('DateRange').value = LTrim(b + " through " + t);
	
	ChangedInput();
}

function ChangedInput(typ)
{
	
// hides/unhides all controls.  submits if needed.
// typ = 'loading' prevents loop when called after load
	
// Get all values.
	var act = document.getElementById('action').value;
	var ca  = document.getElementById('ca').value;
	var cam = <?php echo $cam;?>;
	var rpt = document.getElementById('report').value;
	var srt = document.getElementById('sort').value;
	var ut  = "<?php echo $ut;?>";

	// Set the controls.
	document.getElementById('adminCol').style.display = "none";
	if (rpt == 'combined' || rpt == 'recap') {
		document.getElementById('combCol').style.display = "";
		document.getElementById('sortCol').style.display = "none";
		document.getElementById('invCol').style.display = "none";	
		document.getElementById('fullRow').style.display = "";
		document.getElementById('timeRow').style.display = "";
		document.getElementById('ca').value = -1;
		document.getElementById('ca').disabled = true;
//		OptionSet(document.adiMgmtReports['period'], "Last 2 Years")
		DisableAll(document.adiMgmtReports['period'], "Last 2 Years", "N");
		document.getElementById('pickedMonth').disabled = true;
		document.getElementById('pickedYear').disabled = true;
		document.getElementById('specificdate').disabled = true;
		document.getElementById('specificdate2').disabled = true;
		
	} else {
		document.getElementById('combCol').style.display = "none";	
		EnableAll(document.adiMgmtReports['period']);
		document.getElementById('ca').disabled = false;
		document.getElementById('pickedMonth').disabled = false
		document.getElementById('pickedYear').disabled = false;
		document.getElementById('specificdate').disabled = false;
		document.getElementById('specificdate2').disabled = false;

		if (rpt == 'buyers' || rpt == 'carev' || rpt == 'delinquencies' 
				|| rpt == 'adminfees' || rpt == "addresses" || rpt == "duporders") {
			document.getElementById('sortCol').style.display = "";
			document.getElementById('invCol').style.display = "none";	
			document.getElementById('fullRow').style.display = "none";
			document.getElementById('timeRow').style.display = "none";
			if (rpt == 'adminfees') {
				document.getElementById('adminCol').style.display = "";
			}
			
		} else if (rpt == 'invoices') {
			document.getElementById('sortCol').style.display = "none";
			document.getElementById('invCol').style.display = "";	
			document.getElementById('fullRow').style.display = "none";
			document.getElementById('timeRow').style.display = "none";
			
		} else if (rpt == 'sales' || rpt == "revenue" || rpt == "daily" || rpt == "adjustments") {
			document.getElementById('sortCol').style.display = "none";
			document.getElementById('invCol').style.display = "none";	
			document.getElementById('fullRow').style.display = "table-row";
			document.getElementById('timeRow').style.display = "none";
			
		} else if (rpt == 'stats') {
			document.getElementById('sortCol').style.display = "none";
			document.getElementById('invCol').style.display = "none";	
			document.getElementById('fullRow').style.display = "";
			document.getElementById('timeRow').style.display = "";
			
		} else {
			document.getElementById('sortCol').style.display = "none";
			document.getElementById('invCol').style.display = "none";	
			document.getElementById('fullRow').style.display = "none";
			document.getElementById('timeRow').style.display = "none";
		}
	}
	
// Buttons
	if (rpt == 'invoices') {
		document.getElementById('generateRow').style.display = "none";
		document.getElementById('btnRow').style.display = "none";
		
	} else if (act == "generate") {
		document.getElementById('generateRow').style.display = "none";
		document.getElementById('btnRow').style.display = "";
		
	} else {
		document.getElementById('generateRow').style.display = "";
		document.getElementById('btnRow').style.display = "none";
		if (rpt == 'select' || rpt == "--") {
			document.getElementById('cmdGen').disabled = true;
		} else {
			document.getElementById('cmdGen').disabled = false;
		}
	}
	
	if (act == "generate" && !(typ == 'loading')) SubmitIt('generate');
}

function ChangedInvoice()
{
	var doc = document.getElementById('invoice').value;
	var inv = parseInt(document.getElementById('invoiceID').value);
	
	if (doc == "* Select *") return;
	
	var rand = Math.floor((Math.random() * 1000) + 1);
	var url = "/billing/" + document.getElementById('invoice').value + ".pdf?r=" + rand;
	
	pos = inv;
	while (pos >= 10) { pos = pos - 10; }
	pos = pos * 25;
	var posx = 50 + pos;
	var posy = 20 + pos;
	
	var opt = "status=0, menubar=1, toolbar=1, width=800, height=600, "
			+ "scrollbars=1, resizable=1, left=" + posx + ", top=" + posy;
	window.open (url, "docview" + inv, opt);
	
	document.getElementById('invoiceID').value = inv + 1;
}

function ChangedPeriod(typ)
{	
	// Adjust the dates according to what was selected.
	var p = RadioGet(document.adiMgmtReports['period']);
	var b = '';
	var t = '';
	
	// bd is for "beginning date".  td is for "thru date".
	var bd = new Date(); // create current date
	var td = new Date();
	
	var m = td.getMonth() + 1;
	var d = td.getDate();
	var y = td.getFullYear();
	
	switch(p) {
		case "This Week":
			// thru date is today
			// back up until previous Sunday.
			while (bd.getDay() != 0) {
				bd.setDate(bd.getDate() - 1);
			}
			break;
			
		case "Last Week":
			// back up until previous Sunday.
			while (td.getDay() != 0) {
				td.setDate(td.getDate() - 1);
			}
			// substract 6 days.
			bd = new Date(td.getFullYear(), td.getMonth(), td.getDate());
			bd.setDate(bd.getDate() - 6);
			break;
			
		case "This Month":
			// today's date for end.
			// current date with 01 for day for start.
			bd = new Date(td.getFullYear(), td.getMonth(), 1);
			break;
			
		case "Last Month":
			// use current month minus 1 day for end
			td.setDate(0);
			// that date with 1st of month for start
			bd = new Date(td.getFullYear(), td.getMonth(), 1);
			break;
			
		case "This Year":
			// today's date for end.
			// jan 1 of this year for beginning
			bd = new Date(td.getFullYear(), 0, 1);
			break;
			
		case "Last Year":
			// get year & substract 1
			y = y - 1;
			// make start 1/1/xxxx and end 12/31/xxxx
			td = new Date(y, 11, 31); 
			bd = new Date(y, 0, 1);
			break;
			
		case "Last 2 Years":
			// use current month minus 1 day for end
			td.setDate(0);			
			// get year & substract 1
			bd = new Date((td.getFullYear() -1), 0, 1);
			break;
			
		case "Last 60 Days":
			// use current date for end (already set)
			// that date minus 60 days for start
			bd.setDate(bd.getDate()-60);			
 			break;
			
		case "Last 90 Days":
			// use current date for end (already set)
			// that date minus 90 days for start
			bd.setDate(bd.getDate()-90);			
			break;
			
		case "Last 180 Days":
			// use current date for end (already set)
			// that date minus 180 days for start
			bd.setDate(bd.getDate()-180);			
			break;
			
		case "Last 12 Months":
			// use current month minus 1 day for end
			td.setDate(0);			
			// that date with 1st of month and minus one year for start
			bd = new Date((bd.getFullYear() - 1), bd.getMonth(), 1);
			break;
			
		case "Last 24 Months":
			// use current month minus 1 day for end
			td.setDate(0);			
			// that date with 1st of month minus 2 years for start
			bd = new Date((bd.getFullYear() - 2), bd.getMonth(), 1);
			break;
			
		case "Yesterday":
			// use current date minus 1 day for end
			td.setDate(td.getDate()-1);
			// use same date for beginning
			bd = td;
			break;
		
		case "Picked":
			var mon = document.getElementById('pickedMonth').value;
			var yr = document.getElementById('pickedYear').value;
			var yrnow = td.getFullYear();
			var monnow = td.getMonth();
			
			bd = new Date(yr, (mon - 1), 1);
			if (yr == yrnow) {
				while (bd.getMonth() > monnow) {
					bd.setMonth(bd.getMonth() - 1);
				}
			}
			if (yr == yrnow && document.getElementById('report').value == "combined") {
				while (!(bd.getMonth() < monnow)) {
					bd.setMonth(bd.getMonth() - 1);
				}
			}
			
			// that date + 1 month - 1 day for thru.
			td = new Date(bd.getFullYear(), bd.getMonth(), 1);
			td.setMonth(td.getMonth() +1);			
			td.setDate(0);
			
			// Force Combined Report Date.
			document.getElementById('combMonth').value = td.getMonth() + 1;
			document.getElementById('combYear').value = td.getFullYear();
	
			break;
				
		case "Specific":
			// Validation must be done here, as well, in case the radio button
			// is clicked before the dates have been entered.
			// Otherwise, if here, dates should have already been validated
			// by PHP.
			var dte = document.getElementById('specificdate').value;
			var dte2 = document.getElementById('specificdate2').value;
			
			if (!(dte > '')) {
				document.getElementById('specificdate').focus();
				return;
			}
			if (!(dte2 > '')) {
				document.getElementById('specificdate2').focus();
				return;
			}
			bd = new Date(dte);
			td = new Date(dte2);
			break;
				
		default:
			alert("Invalid period selection: " + p + ".");
			return;
	}

	var datemax = new Date();
	var datemin = new Date(2012, 0, 1);
	
	if (td > datemax) {
		td = datemax;
	} else if (td < bd) {
		td = bd;
	}
	if (bd > td) bd = td;
	if (bd < datemin) {
		bd = datemin;
	}

	t = td.toDateString(); 
	b = bd.toDateString();
	
	document.getElementById('begDate').value = b;
	document.getElementById('thruDate').value = t;
	document.getElementById('DateRange').value = LTrim(b + " through " + t);
	
	// DON'T SUBMIT
	ChangedInput(typ);
}

function ChangedPicked()
{
	OptionSet(document.adiMgmtReports['period'], "Picked", "N");
	ChangedPeriod('');
}

function ChangedReport()
{
	document.getElementById('action').value = '';
	
	var rpt = document.getElementById('report').value;	
	if (rpt == "--") {
		rpt = "select";
		document.getElementById('report').value = "select";
		
	} else if (rpt == "combined") {
		OptionSet(document.adiMgmtReports['period'], "Last 2 Years")
		ChangedPeriod('loading');
	
	} else if (rpt == "duporders") {
		OptionSet(document.adiMgmtReports['period'], "Last 60 Days")
		ChangedPeriod('loading');
		
	} else if (rpt == "recap") {
		OptionSet(document.adiMgmtReports['period'], "Picked")
		ChangedPeriod('loading');
		
	} else {
		ChangedInput('loading');
	}
	SubmitIt('');		
}

function ChangedSpecificDate(type)
{
	var dte = document.getElementById('specificdate').value;
	var dte2 = document.getElementById('specificdate2').value;
	
	if (!(dte > '')) {
		document.getElementById('specificdate').focus();
		return;
	}
	if (!(dte2 > '')) {
		document.getElementById('specificdate2').focus();
		return;
	}
	SubmitIt('');
}

function CloseRpt()
{
	document.getElementById('report').value = 'select';
	document.getElementById('ca').value = -1;
	
	SubmitIt('');
}

function Generate()
{
	document.getElementById('report').focus();
	document.getElementById('action').value = 'generate';
	ChangedInput();	
}

function PrintIt()
{
	var rpt = document.getElementById('report').value;
	var warn = document.getElementById('printwarn').value;
	
	if (!(rpt == "buyers") && !(rpt == "delinquencies")) {
		if (warn == "Y") {
			alert('For best results, select "Preferences" then "Landscape" when printing this report.');
			document.getElementById('printwarn').value = "N";
		}
	}
	window.print();	
}

function SetPeriodForSpecificDate()
{
	OptionSet(document.adiMgmtReports['period'], 'Specific');
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	EnableAllControls(document.adiMgmtReports);
	document.getElementById('action').value = actn;
	document.adiMgmtReports.submit();
}

function ViewOrder(id)
{
	var url = "adiOrderInfo.php?id=" + id;
	var opt = "status=0, menubar=1, toolbar=0, width=1200, height=800, scrollbars=1, resizable=1";
	window.open (url, "data", opt);
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">

@media print
{
	.noPrint
	{
		display:none
	}
}
@media screen
{
	.printOnly
	{
		display:none
	}
}

table.blue
td
{ 
	border:none;
	font-family:Verdana, Geneva, sans-serif;
	font-size:11px
}
td.padded
{
	padding-left:10px;
	padding-right:10px;
}
td.paddedtop
{
	padding-left:10px;
	padding-right:10px;
	padding-top:8px;
}
td.rght
{
	text-align:right;
	padding-right:5px;
}
td.totls
{ text-align:right; vertical-align:bottom; font-weight:bold; padding-right:5px; padding-left:5px }

th 
{
	background-color:rgb(#a00000);
	border-color:rgb(#a00000);
	color:#FFF; 
	font-weight:bold;
	font-size:10px;
	text-align:left;
	padding-left:5px
}
th.thrght
{
	text-align:right;
	padding-right:5px;
}
th.thcntr
{
	text-align:center;
	padding-right:5px;
	padding-left:5px;
}
</style>

</head>

<body>
<div class="container">
<form name="adiMgmtReports" action="adiMgmtReports.php" method="post">

<input type="hidden" name="printwarn" id="printwarn" value="<?php echo $printwarn;?>"  />

<div class="noPrint"><?php
	PageHeader('Management Reports');?>
</div>
<?php
	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));		
		$err = '<br>' . $err . '<br><br>';
		$lnk = "'adiMain.php'";
		$txt = "Main Menu";
		$err .= '<a href="javascript: window.location.replace(' . $lnk . ')">' . $txt . '</a>';
		die($err);
	} 
?>

<input type="hidden" name="action"   	id="action" 	value="<?php echo $action;?>"  />
<input type="hidden" name="invoiceID"	id="invoiceID" 	value="<?php echo $invoiceID;?>" />
<input type="hidden" name="begDate"  	id="begDate"	value="<?php echo date('D M j Y', strtotime($begDate));?>"  />
<input type="hidden" name="thruDate" 	id="thruDate"	value="<?php echo date('D M j Y', strtotime($thruDate));?>" />
    
<a name="top"></a>
<p class="noPrint" align="right" style="margin-top:10px; margin-bottom:0px">
	<a href="javascript: SubmitIt('cancelled')">Main Menu</a>&nbsp;
</p>

<table class="noPrint" style="<?php 
	if ($cam > 0) echo 'display:none; ';
	elseif ($ut != "System Admin") echo 'display:none; ';
	?>border-style:none; border-spacing:0px; padding:0px">
	<tr>
    	<td style="height: 40px; vertical-align: top">Client:&nbsp;&nbsp;
			<select name="cam" id="cam" onchange="SubmitIt('')">
				<option value="0"<?php if ($cam == 0) echo " selected";?>>(All Clients)</option>
				<?php $sql = "SELECT cam_id, cam_alias FROM cam ORDER BY cam_alias";
                      OptionsFromQuery($sql, 0, 1, $cam);
                ?>
			</select>
        </td>
    </tr>
</table>

<table class="printOnly" style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
    <tr>
    	<td style="vertical-align: bottom">
        	<span style="font-size: 100%"><b>Association Data, Inc.</b>&nbsp;&nbsp;</span>
        </td>
        <td style="vertical-align: bottom; text-align: right">
            <i><span style="font-size: 80%">The Smart Source for Home Resale Documents</span>
            <span style="font-size: 65%"><sup>TM</sup></span></i>
        </td>
    </tr>
    <tr>
		<td colspan="2" style="height: 30px">&nbsp;</td>
    </tr>
</table>

<table style="border-style: none; border-spacing: 0px; padding: 0px"><?php
    if ($report == "combined" && ($cam == 8 || $cam == 495)) {
		// don't print
	} else { ?>
    <tr id="clntName">
    	<td class="largerblue"><?php 
			if ($cam > 0) echo $camalias; else echo "All Clients";
			echo '<br>';
			if ($ca > 0) echo $assnname; else echo "All Associations";?>
        </td>
        <td>&nbsp;</td>
	</tr>
	<tr><td style="height: 20px"></td></tr><?php
	} ?>
</table>

<table class="noPrint" style="border-style: none; border-spacing: 0px; padding: 0px">
	<tr>
    	<td witdh="15" style="height: 5px"></td>
    	<td style="height: 5px"></td>
        <td style="height: 5px"></td>
        <td style="height: 5px"></td>
        <td style="height: 5px"></td>
        <td style="height: 5px"></td>
    </tr>
    <tr>
    	<td colspan="6"
 style="color:rgb(#a00000)"><span style="font-size: larger">
 			<b>Select a period and a report type, then click Generate Report.</b></span>
        </td>
    </tr>
    <tr>
    	<td colspan="6"
 style="color:red; height: 50px; text-align: center">
 			<b>Note! Available data begins February 1, 2025.</b>
        </td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
   	  	<td style="height: 36px; vertical-align: top">Period:&nbsp;&nbsp;</td>
        <td style="vertical-align: top">
        	<input type="radio" name="period" id="period" value="This Week" onclick="ChangedPeriod()"<?php
				if ($period == "This Week") echo " checked";?> />This Week&nbsp;<br>
        	<input type="radio" name="period" id="period" value="Last Week" onclick="ChangedPeriod()"<?php
				if ($period == "Last Week") echo " checked";?> />Last Week&nbsp;<br>
        	<input type="radio" name="period" id="period" value="Yesterday" onclick="ChangedPeriod()"<?php
				if ($period == "Yesterday") echo " checked";?> />Yesterday
        </td>
        <td style="vertical-align: top">
       	  	<input type="radio" name="period" id="period" value="This Month" onclick="ChangedPeriod()"<?php
				if ($period == "This Month") echo " checked";?> />This Month<br>
        	<input type="radio" name="period" id="period" value="Last Month" onclick="ChangedPeriod()"<?php
				if ($period == "Last Month") echo " checked";?> />Last Month<br>
       	  	<input type="radio" name="period" id="period" value="Last 12 Months" onclick="ChangedPeriod()"<?php
				if ($period == "Last 12 Months") echo " checked";?> />Last 12 Months
		</td>
        <td style="vertical-align: top">
       	  <input type="radio" name="period" id="period" value="Last 60 Days" onclick="ChangedPeriod()"<?php
				if ($period == "Last 60 Days") echo " checked";?> />Last 60 Days<br>
        	<input type="radio" name="period" id="period" value="Last 90 Days" onclick="ChangedPeriod()"<?php
				if ($period == "Last 90 Days") echo " checked";?> />Last 90 Days<br>
       	  	<input type="radio" name="period" id="period" value="Last 180 Days" onclick="ChangedPeriod()"<?php
				if ($period == "Last 180 Days") echo " checked";?> />Last 180 Days
		</td>
        <td style="vertical-align: top">                
        	<input type="radio" name="period" id="period" value="This Year" onclick="ChangedPeriod()"<?php
				if ($period == "This Year") echo " checked";?> />This Year<br>
        	<input type="radio" name="period" id="period" value="Last Year" onclick="ChangedPeriod()"<?php
				if ($period == "Last Year") echo " checked";?> />Last Year<br>
        	<input type="radio" name="period" id="period" value="Last 2 Years" onclick="ChangedPeriod()"<?php
				if ($period == "Last 2 Years") echo " checked";?> />Last 2 Years
		</td>              
    </tr>
    <tr>
    	<td colspan="2" style="height: 45px; text-align: center"><b><u>or</u></b></td>
        <td>
        	<input type="radio" name="period" id="period" value="Picked" onclick="ChangedPeriod()"<?php
				if ($period == "Picked") echo " checked";?> />Select Month
        </td>
        <td>&nbsp;Month
        	<select name="pickedMonth" id="pickedMonth" onchange="ChangedPicked()" ><?php
				OptionsFromArray2($aryMonths, $pickedMonth);?> 
            </select>
        </td>
        <td colspan="2">&nbsp;Year
        	<select name="pickedYear" id="pickedYear" onchange="ChangedPicked()" ><?php
            	OptionsFromArray($aryYears, $pickedYear);?>
            </select>
        </td>
    </tr>
    <tr>
    	<td colspan="2" style="text-align: center"><b><u>or</u></b></td>
        <td>
        	<input type="radio" name="period" id="period" value="Specific" onclick="ChangedPeriod()"<?php
				if ($period == "Specific") echo " checked";?> />
        	Specific Dates
        </td>
        <td colspan="3">
            <input type="text" name="specificdate" id="specificdate" size="11"  
            	value="<?php if (GoodDate($specificdate)) echo date('M d, Y', strtotime($specificdate));
					else echo '';?>" 
                onclick="javascript: SetPeriodForSpecificDate()" onchange="ChangedSpecificDate('beg')" 
            />
            &nbsp;&nbsp;thru&nbsp;
            <input type="text" name="specificdate2" id="specificdate2" size="11"  
            	value="<?php if (GoodDate($specificdate2)) echo date('M d, Y', strtotime($specificdate2));
					else echo '';?>" 
                onclick="javascript: SetPeriodForSpecificDate()" onchange="ChangedSpecificDate('thru')" 
            />
        </td>
    </tr>
    <tr><td colspan="6" style="height:12px"></td></tr>
    <tr>
    	<td>&nbsp;</td>
        <td colspan="5"><span style="font-size: 80%">
When typing in dates, you can use words like "last friday" and "yesterday" or dates like "5/25", "5/25/2013", or "May 25".</span>
        </td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
   	  	<td style="height: 42px">Dates:&nbsp;&nbsp;</td>
        <td colspan="4">
           	<input type="text" name="DateRange" id="DateRange" size="50" readonly 
            	style="border:none; font-weight:bold"  
                value="<?php echo date('D M d, Y', strtotime($begDate)) . " through "
					. date('D M d, Y', strtotime($thruDate));?>"  />
        </td>
    </tr>
    <tr id="caRow">
    	<td>&nbsp;</td>
   	  	<td>For:&nbsp;&nbsp;</td>
        <td colspan="4">
    		<select name="ca" id="ca" onchange="SubmitIt(document.getElementById('action'))">
				<option value="-1"<?php if ($ca == -1) echo " selected";?>>All Associations</option><?php
                $sql = "SELECT ca_id, ca_alias, "
                	.	"IF(ca_active = 'N', 'Inactive', 'Active') AS ca_active FROM ca1 "
					.	"WHERE ca_cam = " . $cam
					.	" ORDER BY ca_active DESC, ca_alias";
				OptionGroupsFromQuery($sql, 0, 1, $ca, 2);
//				OptionsFromQuery($sql, 0, 1, $ca);?>
        </select>
        </td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
        <td style="height: 45px">Report:&nbsp;&nbsp;</td>
        <td colspan="4">
        	<select name="report" id="report" onchange="ChangedReport()"><?php
				OptionsFromArray2($aryReports, $report);?>
             </select>&nbsp;&nbsp;
        
        <span id="adminCol" style="padding-left:20px">Type:&nbsp;&nbsp;
        	<select name="adminType" id="adminType" onchange="ChangedInput()"><?php
				OptionsFromArray($aryAdmin, $adminType);?>
            </select>
        </span>
        <span id="sortCol" style="padding-left:20px">Sort:&nbsp;&nbsp;
        	<select name="sort" id="sort" onchange="ChangedInput()"><?php
            	OptionsFromArray2($arySort, $sort);?>
            </select>
        </span>
        <span id="invCol" style="padding-left:20px">Select Statement:&nbsp;&nbsp;
        	<select name="invoice" id="invoice" onchange="ChangedInvoice()"><?php
            	OptionsFromArray($aryInvoices, $invoice);?>
            </select>
        </span>
        <span id="combCol" style="padding-left:20px">Period:&nbsp;&nbsp;Month
        	<select name="combMonth" id="combMonth" onchange="ChangedCombinedDate()" ><?php
				OptionsFromArray2($aryMonths, $combMonth);?> 
            </select>&nbsp;&nbsp;Year
        	<select name="combYear" id="combYear" onchange="ChangedCombinedDate()" ><?php
            	OptionsFromArray($aryYearsComb, $combYear);?>
            </select>
        </span>
        
    </tr>
    <tr id="fullRow">
        <td colspan="6"
 style="text-align: center">
        	<span style="font-size: smaller; color: #0000FF"><b><i>
            	This report is best viewed full-screen and printed landscape.
            </i></b></span>
        </td>
    </tr>
    <tr id="timeRow">
        <td colspan="6"
 style="text-align: center">
        	<span style="font-size: smaller; color: red"><b><i>
            	It takes a few seconds to generate this report, so please be patient.
            </i></b></span>
        </td>
    </tr>
    <tr id="generateRow">
    	<td colspan="6"
 style="height: 50px; vertical-align: bottom; text-align: center">
        	<input type="button" name="cmdGen" id="cmdGen" onclick="Generate()" 
            	value="Generate Report" />
        </td>
    </tr>
    <tr id="btnRow">
    	<td colspan="6"
 style="height: 50px; vertical-align: bottom; text-align: center">
        	<table style="width: 100%; border-style: none">
            	<tr>
                	<td style="width: 50%; vertical-align: bottom; text-align: center">
        	<input type="button" name="cmdClose" id="cmdClose" onclick="CloseRpt()" value="Close" />
            		</td>
                	<td style="width: 50%; vertical-align: bottom; text-align: center">
        	<input type="button" name="cmdPrint" id="cmdPrint" onclick="PrintIt()" value="Print" />
            		</td>
                </tr>
            </table>
        </td>
    </tr>
    <tr><td colspan="6"
 style="height: 20px"></td></tr>
</table>

<!-- MAIN TABLE  ONE ROW, 2 COLUMNS (LEFT MARGIN COLUMN AND REPORT TABLE -->
<table style="border-style: none; border-spacing: 0px; padding: 0px">
    <tr class="noPrint"><td style="height: 30px">&nbsp;</td></tr>
	<tr>
        <td style="width: 10px">&nbsp;</td>
        <td>
        	<!-- THE SELECTED TABLES WILL BE DISPLAYED HERE -->
<?php

if ($report == 'adirev' && $action == "generate") { 
	$a = ADIRevenue();
	$yr = '';
	$grp = '';
	$nohd = false;

// echo print_r($a, true);

	if ($err == '') { ?> 
			<table class="blue" style="border-style: none; border-spacing: 0px; padding: 0px">
            	<tr>
                	<td colspan="14" style="color:rgb(#a00000); height: 25px; vertical-align: top">
                    	<b><span style="font-size: larger">ADI Net Income By Month<?php
						if ($cam == 0) echo " - All Clients";
						else echo " - " . $cam_alias; ?></span></b>
                    </td>
                </tr>			
               	<tr>
                	<td colspan="14" style="color:rgb(#a00000); height: 20px; vertical-align: top"><i>
						&nbsp;&nbsp;For period of&nbsp;<?php
						echo date('M j, Y', strtotime($begDate)) . " - " 
							. date('M j, Y', strtotime($thruDate)); ?></i>
                    </td>
				</tr><?php
		
		if (count($a) == 0) { ?>
				<tr><td colspan="14" style="height: 25px"><b><i>&nbsp;&nbsp;There is no data to display.</i></b></td></tr><?php
			
		} else {
			foreach($a as $i => $v) {
				$ary = $v;
				if ($ary['Year'] != $yr) { 
					// print the new year ?>
				<tr>
					<td colspan="16" style="color:rgb(#a00000)">
						<span style="font-size: larger"><b><?php echo $ary['Year'];?></b></span>
					</td>
				</tr><?php
					// reset flag
					$yr = $ary['Year'];
				}
				
				if ($ary['Description'] != "ADI Net" && $ary['Description'] != "Total" && $ary['Description'] != $grp) {
					if ($cam > 0) {
						// don't print the group
					} else {
						// print the group heading. ?>
				<tr>
					<td colspan="16" style="color:rgb(#a00000); height: 25px">
						<b><?php echo $ary['Description'];?></b>
					</td>
				</tr><?php
					}
				} // end of print group heading if.
				
				// print the column headings. 
				if ($ary['Description'] != "ADI Net" && $ary['Description'] != "Total" 
					&& $ary['Description'] != $grp && !$nohd) { ?>
					
				<tr><?php
					foreach ($ary as $i=>$v) {
						if ($i == "Year") {
							// don't print.
	
						} elseif ($i == 'Client') {
							if ($cam == 0) { ?>
					<th style="text-align:left">&nbsp;<?php echo $i;?>&nbsp;&nbsp;</th><?php
							}
							
						} elseif ($i == 'Description') {
							if ($cam > 0) { ?>
					<th style="text-align:left">&nbsp;<?php echo $i;?>&nbsp;&nbsp;</th><?php
							}
							
						} else { ?>
					<th style="text-align:right; height: 18px">&nbsp;<?php echo $i;?>&nbsp;&nbsp;</th><?php
						
						} // end of heading tests
					} // end of headings for
					
					// set flag.
					if ($cam > 0) {
						// Set the no headings flag.
						$nohd = true;
					}
					$grp = $ary['Description']; 
					// close row ?>
				</tr><?php
				} // end of print column headings if. 
				
				if ($cam > 0 && $ary['Description'] == "Total") {
					// Don't print the group totals
				} else { 
					// print the data line (could be totals or net)
					// Totals have single line top border.  Net has double line top border.  Others are no border.
					if ($ary['Description'] == "Total") { 
						$h = 20; 
						$s = "; border-top:solid 1px";
					} elseif ($ary['Description'] == "ADI Net") { 
						$h = 25; 
						$s = "; border-top:double";
					} else { 
						$h = 18; 
						$s = '';
					} // end of style set ?>
					
				<tr><?php
					foreach ($ary as $i => $v) {
						if ($i == "Year") {
							// don't print.
	
						} elseif ($i == 'Client') {
							if ($cam == 0) { ?>
					<td style="text-align:left<?php echo $s;?>">&nbsp;<?php echo $v;?>&nbsp;</th><?php
							}
							
						} elseif ($i == 'Description') {
							if ($cam > 0) { ?>
					<td style="text-align:left<?php echo $s;?>">&nbsp;<?php echo $v;?>&nbsp;</th><?php
							}
							
						} else { ?>
					<td style="text-align:right<?php echo $s;?>; height: <?php echo $h;?>">&nbsp;<?php
							if (!is_numeric($v)) {
								echo $v;
							} else {
								if ($ary['Description'] == 'ADI Net' || $ary['Client'] == 'ADI Net') {
									echo '$';
								}
								echo number_format($v, 2);
							} 
							echo '&nbsp;';
						} ?>
					</td><?php
					} // end of data row for ?>
				</tr><?php
				
					if ($ary['Description'] == "Total") { 
						// add extra space below totals ?>
				<tr><td colspan="16" style="height: 5px"></td></tr><?php
					}
				} // end of print data line if 
			} // end of main foreach 
        } // end of data to print ?>  
        </table><?php
	
	} else {
		echo $err;
	} // end of no errors
} // end of ADIRevenue


if ($report == 'adminfees' && $action == "generate") {
	$sqlAdmin = '';
	$yr = '';
	$grp = '';
	$err = '';
	$a = AdminFees();

	if ($err == '') { ?>
			<table class="blue" style="border-style: none; border-spacing: 0px; padding: 0px">
            	<tr>
                	<td colspan="10" style="color:rgb(#a00000); height: 25px; vertical-align: top">
                    	<b><span style="font-size: larger">Admin Fees<?php
						if ($cam == 0) 		echo " - All Clients";
						elseif ($ca > 0) 	echo " - " . $ca_alias; 
						else 				echo " - All Associations";
						?></span></b>
                    </td>
                </tr>

               	<tr>
                	<td colspan="10" style="height:24px; font-size:14px; vertical-align:top"><b><?php
						if (stripos($adminType, "Pending") !== false) {
							echo "Closings Pending as of ";
							if ($adminType == "Pending Now") echo date("M j, Y", time());
							else echo date("M j, Y", strtotime($thruDate));
						} elseif (stripos($adminType, "Flagged") !== false) {
							echo "Orders " . $adminType;
						} else {
							echo $adminType;
						}
						?></b>
                    </td>
				</tr>
<?php	
		if (stripos($adminType, "Pending") === false) { ?>		                
               	<tr>
                	<td colspan="10" style="color:rgb(#a00000); height:20px; vertical-align:top; font-size:12px">
                        <b><i>
						&nbsp;&nbsp;<?php
						echo date('M j, Y', strtotime($begDate)) . " - " 
							. date('M j, Y', strtotime($thruDate)); ?></i></b>
                    </td>
				</tr>
<?php	}
		
		if (count($a) == 0) { ?>
				<tr>
                	<td colspan="10" style="height: 25px">
                    	<b><i>&nbsp;&nbsp;No orders meet the criteria selected.</i></b>
                    </td>
                </tr>
<?php		
		} else { 

			// initialize counters.
			$feesYear	= 0;
			$feesTotal	= 0;
			$feesCA		= 0;
			$countYear	= 0;
			$countTotal	= 0;
			$countCA	= 0;
			$paidYear	= 0;
			$paidTotal	= 0;
			$paidCA		= 0;
			$notYear	= 0;
			$notTotal	= 0;
			$notCA		= 0;
			
/*
	$a index is sequential number ($ii), one array for each record extracted ($c).
	$d index is the field name ($i), $d data is the field value.
*/			
			foreach($a as $ii => $d) {
				if ($d['Year'] != $yr) { 
					// test for printing previous year's totals.
					if ($yr > '') {
						// print the year totals line.
					}
					// reset counters
					$feesYear	= 0;
					$feesCA		= 0;
					$countYear	= 0;
					$countCA	= 0;
					$paidYear	= 0;
					$paidCA		= 0;
					$notYear	= 0;
					$notCA		= 0;
					
					// print the new year and headings 
					if (stripos($adminType, "Pending") !== false) { 
						// don't print
						
					} else { ?>
				<tr>
					<td colspan="10" style="color:rgb(#a00000)">
						<span style="font-size: larger"><b><?php echo $d['Year'];?></b></span>
					</td>
				</tr><?php
					}
					
					// reset flag
					$yr = $d['Year'];
				
				// print the column headings.?>
				<tr><?php
					foreach ($d as $i => $v) { 
						if (($cam > 0 && $i == "Client") || $i == "Year"
							|| ($ca > 0 && $i == "Association")) {
							// don't print the heading
						} else { 
							if ($i == "Pending" || $i == "Received" || $i == "Not Closing"
								|| $i == "Total" || $i == "Admin Fees") {
								$algn = "right";
							} elseif ($i == "Entered" || $i == "Delivered" || $i == "Closed") {
								$algn = "center";
							} else {
								$algn = "left";
							} ?>
					<th style="text-align:<?php echo $algn;?>; height:22px">&nbsp;<?php 
						echo $i;?>&nbsp;&nbsp;
                    </th>
					<?php
						} // end of test headings print
					} // end of headings for ?>
				</tr><?php
				} // end of new year
				
				// print one row for each element in $a. ?>
                <tr><?php
				// print one column for each element in $c
				foreach ($d as $i => $v) {
					if (($cam > 0 && $i == "Client") || $i == "Year"
						|| ($ca > 0 && $i == "Association")) {
						// don't print the column
						
					} else { 
						if ($i == "Entered" || $i == "Delivered" || $i == "Closed") { 
							$algn = "left";
							if (GoodDate($v)) $txt = date('m-d-Y', strtotime($v));
							else $txt = "";
						} elseif ($i == "Admin Fees") {
							$algn = "right";
							if (strlen($v) == 0) $txt = "--";
							else $txt = number_format(TextToNumber($v), 2);
						} elseif ($i == "Pending" || $i == "Received" 
								|| $i == "Not Closing" || $i == "Total") {
							$algn = "right";
							$txt = number_format(TextToNumber($v));
						} else {
							$txt = $v;
							$algn = "left";
						}
							
						// update totals
						if ($i == "Admin Fees" && is_numeric($v)) {
							$feesTotal = $feesTotal + $v;
							$feesYear = $feesYear + $v;
						} ?>
									
					<td style="text-align:<?php echo $algn;?>; height=21px; font-size:12px">
                    	&nbsp;&nbsp;<?php echo $txt;?>&nbsp;
                    </td><?php
					} // end of print the column
				} // end of columns for each ?>
				</tr><?php	
				
			} // end of $a loop 
        } // end of main array row count > 0 ?>  
        </table><?php
		
	} else {
		
		echo $err . '<br>' . $sqlAdmin;
	} // end of error creating data
	
} // end of Admin Fees

if ($report == 'addresses' && $action == "generate") { ?>
			<table id="buyers" class="blue" style="border-style: none; border-spacing: 0px; padding: 5px">
            	<tr>
                	<td colspan="4" style="color:rgb(#a00000); vertical-align: top">
                    	<b><span style="font-size: larger">Addresses for Reports<?php
						if ($cam == 0) echo " - All Clients";
						elseif ($ca > 0) echo " for " . $ca_alias; 
						else echo ' for All Associations';?></span></b>
                    </td>
                </tr>
                <tr>
                	<td colspan="3" style="color:rgb(#a00000); vertical-align: top"><i>
						&nbsp;&nbsp;For period of&nbsp;<?php
						echo date('M j, Y', strtotime($begDate)) . " - " 
							. date('M j, Y', strtotime($thruDate)); ?></i>
                    </td><?php
                    if (1 == 2) { ?>
                    <td style="color:rgb(#a00000); vertical-align: top; text-align: right">Sorted by <?php
						if ($ca < 0)				echo 'Association/';
						if ($sort == "delivery")	echo 'Order Delivered Date';
						else						echo 'Home Address'; ?>
					</td><?php
					} ?>               	
                </tr>
                
                <tr><?php
	if ($ca < 0) { ?>
                	<th>&nbsp;Association</th><?php
    } ?>
                    <th style="padding-left:10px">Delivered Date</th>
                    <th style="padding-left:10px">Home/Unit Address</th>
                    <th style="padding-left:10px">Report Type</th>
                    <th style="padding-left:10px">Order Status&nbsp;</th>
                </tr><?php
	$sql = "SELECT ca_alias, ord_delivered_time, ord_report_type, ord_status, "
		.	"ord_home_street, ord_home_house, ord_home_unit, ord_update_for "
		.	"FROM orders INNER JOIN ca1 ON ord_ca = ca_id ";

	$where = '';
	if ($cam > 0) $where = addWhere("ord_cam = " . $cam, $where);
	if ($ca > 0)  $where = addWhere("ord_ca = " . $ca, $where);
	$where = addWhere( "( "
		. "(ord_cancelled_time IS NOT NULL AND DATE(ord_cancelled_time) >= '" . $begDate . "'"
		.	" AND DATE(ord_cancelled_time) < '" . $endDate . "')"
		. " OR "
		. "(ord_delivered_time IS NOT NULL AND DATE(ord_delivered_time) >= '" . $begDate . "'"
		.	" AND DATE(ord_delivered_time) < '" . $endDate . "')"
		. " OR "
		. "(ord_delivered_time IS NULL AND DATE(ord_entered_time) >= '" . $begDate . "'"
		.	" AND DATE(ord_entered_time) < '" . $endDate . "' AND ord_cancelled_time IS NULL)"
		. " )", $where);
 	$sql .= $where;
 	
 	if ($sort == "delivery") {
 		$sql .= " ORDER BY ca_alias, ord_delivered_time, ord_home_street, ord_home_house, ord_home_unit";
 	} else {
 		$sql .= " ORDER BY ca_alias, ord_home_street, ord_home_house, ord_home_unit, ord_delivered_time";
 	}
 	
 	$conn = ConnectDB();
	$qry = mysqli_query($conn, $sql);
	if (!$qry) { ?>
                <tr>
                    <td colspan="4" style="height: 30px; text-align: center"><span style="color: red">
                        Query error when retrieving address/report info:<br>Error:&nbsp;<?php
                        echo mysqli_error($conn) . '<br>SQL was: ' . $sql;?></span>
                    </td>
                </tr><?php
	} elseif (mysqli_num_rows($qry) == 0) {
		$recs = 0; ?>
                <tr>
                    <td colspan="4" style="height: 30px; text-align: center">
                        There are no orders matching your selections.
                    </td>
                </tr><?php
	} else {
		$recs = mysqli_num_rows($qry);
		while ($row = mysqli_fetch_assoc($qry)) {
			$row = ReadPrep($row);
			extract($row);
			$homeaddr = trim($ord_home_house . ' ' . $ord_home_street);
			if ($ord_home_unit > '') $homeaddr .= " # " . $ord_home_unit;
			if ($ord_update_for > '' && stripos($ord_report_type, "update") === false) {
				$ord_report_type = "Updated " . $ord_report_type;
			} ?>
           
           	<tr><?php
			if ($ca < 0) { ?>
				<td>&nbsp;<?php echo HTMLPrep($ca_alias);?></td><?php
			} ?>
				<td style="padding-left:10px"><?php 
					if (GoodDate($ord_delivered_time)) echo date('M d, Y', strtotime($ord_delivered_time));
					else echo '&nbsp;';?>
				</td>
				<td style="padding-left:10px"><?php 
					echo $homeaddr;?>
				</td>
				<td style="padding-left:10px"><?php 
					echo $ord_report_type;?>
				</td>
				<td style="padding-left:10px"><?php 
					echo $ord_status;?>
				</td>	 				
			</tr><?php
		} // end of while
		mysqli_close($conn);
	} // end of else good data
    ?>
    		<tr>
    			<td colspan="3" style="padding-left:40px; padding-top:10px"><?php
					if (is_null($recs)) $recs = 0;
    				echo number_format($recs, 0) . "&nbsp;Total Orders";?>
    			</td>
    		</tr>
		</table><?php
} // end of is address report

if ($report == 'buyers' && $action == "generate") { ?>
			<table id="buyers" class="blue" style="border-style: none; border-spacing: 0px; padding: 5px">
            	<tr>
                	<td colspan="3" style="color:rgb(#a00000); vertical-align: top">
                    	<b><span style="font-size: larger">Buyers<?php
						if ($cam == 0) echo " - All Clients";
						elseif ($ca > 0) echo " for " . $ca_alias; 
						elseif ($report != 'combined') echo ' for All Associations';?></span></b>
                    </td>
                </tr>
                <tr>
                	<td colspan="2" style="color:rgb(#a00000); vertical-align: top"><i>
						&nbsp;&nbsp;For period of&nbsp;<?php
						echo date('M j, Y', strtotime($begDate)) . " - " 
							. date('M j, Y', strtotime($thruDate)); ?></i>
                    </td>
                    <td style="color:rgb(#a00000); vertical-align: top; text-align: right">Sorted by <?php
						if ($sort == "assn")		echo 'Association/Home Address';
						elseif ($sort == "date")	echo 'Order Entered Date';
						elseif ($sort == "closing")	echo 'Closing Date';
						elseif ($sort == "buyer")	echo 'Buyer Name';
						elseif ($sort == "report")	echo 'Report Type/Association/Home';?>
					</td>                	
                </tr>
                <tr>
                    <th style="padding-left:5px">
                    	Report Type&nbsp;<br>
                    	Order Number&nbsp;<br>
                        Date Entered&nbsp;<br>
                        Closing Date&nbsp;<br>
                    </th>
                    <th style="padding-left:25px">
                        Association&nbsp;<br>
                        Home/Unit Address&nbsp;
                    </th>
                    <th style="padding-left:25px">Buyer Information&nbsp;</th>
                </tr><?php
				
	$conn = ConnectDB();				
	$sql =	"SELECT ord_number, ord_report_type, ord_entered_time, ord_home_house, ord_home_street, " 
		.	"ord_home_unit, ord_home_city, ord_home_state, ord_home_zip, ord_buyer_name, ord_buyer_addr, "
		.	"ord_buyer_csz, ord_buyer_phone, ord_buyer_email, ord_closing_date, ca_alias, ca_clients_id, "
		.	"ord_update_for "
		.	"FROM orders INNER JOIN ca1 ON orders.ord_ca = ca1.ca_id "
		.	'WHERE '
		.	'NOT ord_status = "Cancelled"'
		.	' AND ord_buyer_name > ""'
		.	" AND DATE(ord_entered_time) >= '" . $begDate . "'"
		.	" AND DATE(ord_entered_time) < '" . $endDate . "'";
		
	if ($cam > 0) 	$sql .= ' AND ord_cam = ' . $cam;
	if ($ca > 0) 	$sql .= " AND ord_ca = " . $ca;
	
	if ($sort == "assn")		$sql .= " ORDER BY ca_alias, ord_home_street, ord_home_house, ord_home_unit";
	elseif ($sort == "date")	$sql .= " ORDER BY ord_entered_time";
	elseif ($sort == "closing")	$sql .= " ORDER BY ord_closing_date, ca_alias, ord_home_house, ord_home_unit";
	elseif ($sort == "buyer")	$sql .= " ORDER BY ord_buyer_name, ord_entered_time";
	elseif ($sort == "report")	$sql .= ' ORDER BY ord_report_type, IF(ord_update_for > "", 1, 0), ca_alias, ord_home_street, ord_home_house, ord_home_unit';

// echo '<tr><td colspan="3">' . $sql . '</td></tr>';

	$qry = mysqli_query($conn, $sql);
	if (!$qry) { ?>
                <tr>
                    <td colspan="3" style="height: 30px; text-align: center"><span style="color: red">
                        Query error when retrieving buyer info:<br>Error:&nbsp;<?php
                        echo mysqli_error($conn) . '<br>SQL was: ' . $sql;?></span>
                    </td>
                </tr><?php
	} elseif (mysqli_num_rows($qry) == 0) { ?>
                <tr>
                    <td colspan="3" style="height: 30px; text-align: center">
                        There are no buyers matching your selections.
                    </td>
                </tr><?php
	} else {
		$recs = mysqli_num_rows($qry);
		while ($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			$homeaddr = trim($ord_home_house . ' ' . $ord_home_street);
			if ($ord_home_unit > '') $homeaddr .= " # " . $ord_home_unit;
			$homecsz = $ord_home_city . ', ' . $ord_home_state . ' ' . $ord_home_zip;
			if ($ord_update_for > '' && stripos($ord_report_type, "update") === false) {
				$ord_report_type = "Updated " . $ord_report_type;
			}
?>           
                <tr>
                    <td style="vertical-align: top; padding-left:5px; padding-top:5px"><?php 
						echo $ord_report_type . '<br>'
							. $ord_number . '<br>' 
							. date('M j, Y', strtotime($ord_entered_time));
						if (GoodDate($ord_closing_date)) 
							echo '<br>' . date("M j, Y", strtotime($ord_closing_date));?>
                    </td>
                    <td style="vertical-align:top; padding-left:25px; padding-top:5px"><?php
						echo $ca_alias . '<br>' 
							. $homeaddr . '<br>' 
							. $homecsz;?>
                    </td>
                    <td style="vertical-align: top; padding-left:25px; padding-top:5px"><?php
						echo $ord_buyer_name;
						if ($ord_buyer_addr > '')	echo '<br>' . $ord_buyer_addr;
						if ($ord_buyer_csz > '')	echo '<br>' . $ord_buyer_csz;
						if ($ord_buyer_phone > '')	echo '<br>' . $ord_buyer_phone;
						if ($ord_buyer_email > '')	echo '<br>' . $ord_buyer_email;?>
                    </td>
                </tr><?php
		} ?>
				<tr><td colspan="3" style="height: 36px; vertical-align: bottom"><?php
					echo number_format($recs);?>&nbsp;Buyers found for the selected period.
                </td></tr><?php	
        mysqli_free_result($qry);
	}
	mysqli_close($conn);?>   
                
            </table>
<?php
} // end of buyer info 

if ($report == 'cacounts' && $action == "generate") { 
	$a = ActiveCAs();
	$yr = '';
	$groupname = '';
	$startDate = date('Y-m-d', strtotime($begDate . " - 1 day"));
	
	if ($err == '') { ?> 
			<table id="assns" class="blue" style="border-style: none; border-spacing: 0px; padding: 0px">
            	<tr>
                	<td colspan="14" style="color:rgb(#a00000); height: 25px; vertical-align: top">
                    	<b><span style="font-size: larger">Associations Added &amp; Lost<?php
						if ($cam == 0) echo " - All Clients";
						elseif ($ca > 0) echo " for " . $ca_alias;?></span></b> 
                    </td>
                </tr>
                <tr>
                	<td colspan="14" style="color:rgb(#a00000); vertical-align: top"><i>
						&nbsp;&nbsp;For period of&nbsp;<?php
						echo date('M j, Y', strtotime($begDate)) . " - " 
							. date('M j, Y', strtotime($thruDate)); ?></i>
                    </td>
				</tr><?php
				
		foreach($a as $ary) {
			if ($ary['Year'] != $yr) {
				
				// print the headings
				if ($yr > '') { ?>
                <tr><td colspan="17" style="height: 2px"></td></tr><?php
				}
				$yr = $ary['Year']; ?>
                <tr><td colspan="17" style="height: 15px"></td></tr>
                <tr>
                    <td colspan="17" style="color:rgb(#a00000); height: 25px">
                        <span style="font-size: larger"><b><?php echo $yr;?></b></span>
                    </td>
                </tr><?php
				
				// Get the starting count for associations.
				if (date('Y', strtotime($begDate)) == $yr) {
					$startDate = date('Y-m-d', strtotime($begDate . " - 1 day"));
				} else {
					$startDate = date('Y-m-d', strtotime($yr - 1 . '-12-31'));
				}
					
				$begCAs = GetCACount($startDate);?>
				<tr>
                	<td colspan="17" style="font-size:11px; font-weight:bold; height: 25px">
					Number of associations on <?php 
						echo date('M j, Y', strtotime($startDate)) . ':&nbsp;&nbsp;'
						. number_format($begCAs);?>
                    </td>
                </tr>
                <tr><?php
                    foreach ($ary as $i => $v) { 
                        if ($i != "Year" && $i != "Type") { ?>
                    <th style="<?php 
							if ($i == "Action") echo 'text-align:left; ';
							elseif ($i == "Total") echo 'width:50px; text-align:right; '; 
							else echo 'width:40px; text-align:right; ';
						?>height:20px"><i>&nbsp;&nbsp;<?php echo $i;?>&nbsp;&nbsp;</i>
                    </th><?php
                        } // end of heading not "Year" or "Type"
                    } // end of headings for ?>
				</tr><?php
                
			} // end of Year <> yr
            
			// print the rows for this year.
			?><tr><?php
			$lastforyear = false;
			foreach($ary as $i => $v) {
				if ($i != "Year" && $i != "Type") { ?>
                <td <?php 
					if ($i == "Action") echo 'align="left"';
					else echo 'align="right"';
					if ($ary['Action'] == "Net") {
						$lastforyear = true;
						echo ' height="18" valign="bottom" style="border-top: solid 1px"';
					} else {
						echo ' height="16"';
					}?>>&nbsp;<?php
					if ($i == "Action" || $v == "--") echo $v;
					else echo number_format($v); ?>&nbsp;&nbsp;
                </td><?php
				} // end of print column if 
			} // end of foreach for printing values ?>
            </tr><?php
			if ($lastforyear) {
				if (date('Y', strtotime($thruDate)) == $yr) {
					$qryDate = date('Y-m-d', strtotime($thruDate));
				} else {
					$qryDate = date('Y-m-d', strtotime($yr . '-12-31'));
				}
				$endCAs = GetCACount($qryDate);?>
				<tr>
                	<td colspan="17" style="font-size:11px; font-weight:bold; height: 25px">
					Number of associations on <?php 
						echo date('M j, Y', strtotime($qryDate)) . ':&nbsp;&nbsp;'
						. number_format($endCAs);?>
                    </td>
                </tr><?php
			}
		} // end of foreach for main array rows ?>
		</table><?php
    } // end of no errors
} // end of assn counts 	


if ($report == 'daily' && $action == "generate") { 
	$a = DailyStats();
	if ($err == '') { ?> 
        <table class="blue" style="border-style: none; border-spacing: 0px; padding: 0px">
            <tr>
                <td colspan="30" style="color:rgb(#a00000); vertical-align: top">
                    <b><span style="font-size: larger">Daily Entered Orders<?php
						if ($cam == 0) echo " - All Clients";
						elseif ($ca > 0) echo " for " . $ca_alias;
						else echo " for All Associations";?></span></b>
                </td>
            </tr>                
            <tr>
                <td colspan="30" style="color:rgb(#a00000); height: 20px"><b><i><?php
                    echo 'Month of ' . date('F', strtotime($begDate)) . ", " 
                        . date('Y', strtotime($begDate)); ?></i></b>
                </td>
            </tr>
            <tr>
                <td colspan="30" style="color:rgb(#a00000); height: 32px"><i>
                	Note: An order may have been cancelled after being entered.</i>
                </td>
            </tr>
            <tr>
				<th style="width: 80px; height: 15px"></th><?php
			// day of week line
			$ary = $a["Total"];
			foreach($ary as $i => $v) { 
				if ($i != "Total") { ?>
            	<th style="text-align:right; vertical-align:bottom; width: 30px; height: 15px"><?php
					$m = date("m", strtotime($begDate));
					$y = date("Y", strtotime($begDate)); 
					$txt = substr(date("D", strtotime($y . "-" . $m . "-" . $i)), 0, 1);
					echo $txt;?>
                </th><?php
				}
			} ?>
            	<th style="width: 50px; height: 15px"></th>
            </tr>
            <tr>
				<th style="height: 20px">&nbsp;&nbsp;Report</th><?php
			// print day number for headings.
			$ary = $a["Total"];
			foreach($ary as $i => $v) { 
				if ($i != "Total") { ?>
            	<th style="text-align:right; width: 30px"><?php echo $i;?></th><?php
				}
			} ?>
            	<th style="text-align:right">Total&nbsp;&nbsp;</th>
            </tr><?php
			
			foreach($a as $t => $ary) { ?>
            <tr><?php
				if ($t == "Total") { ?>
				<td style="border-top:solid 1px; border-bottom:solid 1px; width: 80px; height: 25px"><?php
				} else { ?>
				<td style="width: 80px; height: 20px"><?php
				} ?>
                &nbsp;<?php echo $t;?></td><?php
				foreach($ary as $i => $v) {
					if ($t == "Total") {
						if ($i == "Total") {
							echo '<td style="text-align:right; border-top:solid 1px; border-bottom:solid 1px; width: 50px">';
						} else {
							echo '<td style="text-align:right; border-top:solid 1px; border-bottom:solid 1px; width: 30px">';
						}
					} else {
						if ($i == "Total") {
							echo '<td style="text-align:right; width: 50px">';
						} else {
							echo '<td style="text-align:right; width: 30px">';
						}
					}
					if ($v == "-") echo "-";
					else echo number_format($v);
					if ($i == "Total") echo '&nbsp;';
					echo '</td>';
				} ?>
            </tr><?php
			} ?>
        </table><?php 
	}
} // end of daily report

if ($report == 'delinquencies' && $action == "generate") { ?>
	
		<table id="assns" class="blue" style="border-style: none; border-spacing: 0px; padding: 0px">
			<tr>
				<td colspan="4" style="color:rgb(#a00000); height: 25px; vertical-align: top">
					<b><span style="font-size: larger">Delinquency Info from Jenark<?php
					if ($ca == 0) echo " for All Active Associations";
					?></span></b>
				</td>
			</tr>                
			<tr>
				<td colspan="4" style="color:rgb(#a00000); height: 20px"><i>
					&nbsp;&nbsp;<?php
					echo "As of " . date('M j, Y', time());?></i>
				</td>
			</tr>
            <tr>
                <td colspan="4" style="color:rgb(#a00000); font-size:10px; height: 25px; text-align: center"><i>
                    &nbsp;&nbsp;(Includes only active associations and homes.)</i>
                </td>
            </tr>
			<tr>
                <th style="height: 20px">&nbsp;&nbsp;Code&nbsp;&nbsp;</th>
                <th>&nbsp;&nbsp;Association</th>
                <th style="text-align:right">&nbsp;&nbsp;Number Homes&nbsp;&nbsp;</th>
                <th style="text-align:right">&nbsp;&nbsp;Total Amount&nbsp;&nbsp;</th>
			</tr> 
    		<tr><td colspan="5" style="height: 5px"></td></tr><?php
			          
	$conn = ConnectDB(); 
	$sql =	"SELECT ca_id, ca_clients_id, ca_alias, COUNT(home_id), SUM(home_delin_bal) "
		.	"FROM ca1 INNER JOIN homes on ca_id = home_ca "
		.	'WHERE home_active = "Y"'
		.	' AND ca_active = "Y"'
		.	' AND home_delin_bal > 0';
	if ($cam > 0) 	$sql .= " AND ca_cam = " . $cam;
	if ($ca > 0)	$sql .= " AND ca_id = " . $ca;
	$sql .= " GROUP BY ca_alias";
	if ($sort == "assn") {
		// it's ok
	} elseif ($sort == "code") {
		$sql .= " ORDER BY ca_clients_id";
	} elseif ($sort == "cnt") {
		$sql .= " ORDER BY COUNT(home_id) DESC";
	} else {
		$sql .= " ORDER BY SUM(home_delin_bal) DESC";
	}
	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) { ?>
    		<tr>
                <td colspan="5">
                	An error occurred when trying to retrieve the delinquency info.  If the problem persists, contact Tech Support with the following information:<br>Error: <?php echo mysqli_error($conn) . '<br>SQL was: ' . $sql;?>
                </td>
            </tr><?php
	} elseif (mysqli_num_rows($qry) == 0) { ?>
    		<tr>
                <td colspan="5" style="text-align: center"><i>(No delinquency info was returned.)</i></td>
            </tr><?php
		
	} else {
		$cas = mysqli_num_rows($qry);
		$homes = 0;
		$amt = 0;
		while ($row = mysqli_fetch_row($qry)) { ?>
			<tr>
                <td style="height: 18px">&nbsp;&nbsp;<?php echo $row[1];?>&nbsp;&nbsp;</td>
            	<td>&nbsp;<?php echo $row[2];?>&nbsp;&nbsp;</td>
                <td style="text-align: right">&nbsp;&nbsp;<?php echo number_format($row[3]);?>&nbsp;&nbsp;</td>
                <td style="text-align: right">&nbsp;&nbsp;<?php echo number_format($row[4], 2);?>&nbsp;</td>                
            </tr><?php
			$homes = $homes + $row[3];
			$amt = $amt + $row[4];
		}
        mysqli_free_result($qry);?>
        
        <tr>
        	<td style="vertical-align: bottom; border-top: solid 1px; height: 25px">&nbsp;</td>
        	<td style="vertical-align: bottom; border-top: solid 1px">&nbsp;<b><?php 
				echo number_format($cas);?>&nbsp;Total Associations</b>&nbsp;&nbsp;
            </td>
            <td style="text-align:right; vertical-align: bottom; border-top: solid 1px">&nbsp;&nbsp;<b>
				<?php echo number_format($homes);?></b>&nbsp;&nbsp;
            </td>
            <td style="text-align:right; vertical-align: bottom; border-top: solid 1px">&nbsp;&nbsp;<b>$<?php 
				echo number_format($amt, 2);?></b>&nbsp;
            </td>
        </tr>
	</table><?php
	}	
} // end of delinquencies

if ($report == 'duporders' && $action == "generate") {
	$a = GetDuplicateOrdersData();
	if ($err > '') {
		echo $err;
	} else {
?>	
			<table id="duporders" class="blue" style="border-style: none; border-spacing: 0px; padding: 0px">
	        	<tr>
	            	<td colspan="12" style="color:rgb(#a00000); height: 25px; vertical-align: top">
	                	<b><span style="font-size: larger">Duplicate Orders<?php
						if ($cam == 0) echo " - All Clients";
						elseif ($ca > 0) echo " for " . $ca_alias; 
						else echo ' for All Associations';?></span></b>
	                </td>
	            </tr>                
	            <tr>
	            	<td colspan="12" style="color:rgb(#a00000); height: 20px"><i>
						&nbsp;&nbsp;<?php
						echo date('M j, Y', strtotime($begDate)) . " - " 
							. date('M j, Y', strtotime($thruDate)); ?></i>
	                </td>
	            </tr>
	
				<tr><?php
					if ($cam == 0) { ?>
	                <th style="height: 20px; text-align:center">CAM</th><?php
	                } ?>
	                <th style="height: 20px; text-align:center">Code</th>
	                <th style="text-align:center">Association</th>
	                <th style="text-align:center">Home</th>
	                <th style="text-align:center">Report</th>
	                <th style="text-align:center">Dups</th>
	                <th style="text-align:center">Order</th>
	                <th style="text-align:center">Status</th>
	                <th style="text-align:center">Closing</th>
	                <th style="text-align:center">Entered</th>
	                <th style="text-align:center">Delivered</th>
	                <th style="text-align:center">Cancelled</th>
				</tr> 
            <?php
        
		if (count($a) == 0) { ?>
				<tr class="adiblue">
					<td colspan="12" style="text-align:center; padding-top:5px; padding-bottom:5px">
						<i>There are no duplicate orders to display.</i>
					</td>
				</tr><?php
		} else {
			$oldhome = 0;
			$oldca	= 0;
			$oldrpt = "";
			$prtrpt = "";
			$prtcode = "";
			$prtca = "";
			$prtaddr = "";
	        foreach($a as $idx => $ary) { 
	        	extract($ary); ?>
		        <tr><?php
		        if ($ord_home != $oldhome || $ord_report_type != $oldrpt) {
		        	$cls = 'class="paddedtop"';
		        	$oldhome = $ord_home;
		        	$oldrpt = $ord_report_type;
		        	$prtrpt = $ord_report_type;
		        	$prtcode = $ca_clients_id;
		        	$prtca = $ca_alias;
		        	$prtaddr = trim($ord_home_house . ' ' . $ord_home_street);
	        		if ($ord_home_unit > '') {
	        			if (strtolower(substr($ord_home_unit, 0, 3)) == "ste" 
	        			||  strtolower(substr($ord_home_unit, 0, 3)) == "apt" 
	        			||  strtolower(substr($ord_home_unit, 0, 4)) == "unit" 
	        			||  strtolower(substr($ord_home_unit, 0, 5)) == "suite") {
	        			$prtaddr .= " " . $ord_home_unit;
		        		} else {
		        			$prtaddr .= ' #' . $ord_home_unit;
		        		}
		        	}

		        } else {
		        	$cls = 'class="padded"';
		        	$prtrpt = '&nbsp;';
		        	$prtcode = '&nbsp;';
		        	$prtca = '&nbsp;';
		        	$prtaddr = '&nbsp;';
		        }
	        	if ($cam == 0) { ?>
	        		<td <?php echo $cls;?> style="text-align:center"><?php echo $cam_code;?></td><?php
	        	} ?>
	        		<td <?php echo $cls;?> style="text-align:center"><?php echo $prtcode;?></td>
	        		<td <?php echo $cls;?>><?php echo $prtca;?></td>
	        		<td <?php echo $cls;?>><?php echo $prtaddr;?></td>
	        		<td <?php echo $cls;?>><?php echo $prtrpt;?></td>
	        		<td <?php echo $cls;?> style="text-align:right"><?php echo $list_count;?></td>
	        		<td <?php echo $cls;?>><?php echo $ord_number;?></td>
	        		<td <?php echo $cls;?>><?php echo $ord_status;?></td>
	        		<td <?php echo $cls;?> style="text-align:right"><?php
	        			if (GoodDate($ord_closing_date)) {
	        				echo date('Y-m-d', strtotime($ord_closing_date));
	        			} ?>
	        		</td>
	        		<td <?php echo $cls;?> style="text-align:right"><?php
	        			if (GoodDate($ord_entered_time)) {
	        				echo date('Y-m-d', strtotime($ord_entered_time));
	        			} else { ?>
	        				&nbsp; <?php
	        			} ?>
	        		</td>
	        		<td <?php echo $cls;?> style="text-align:right"><?php
	        			if (GoodDate($ord_delivered_time)) {
	        				echo date('Y-m-d', strtotime($ord_delivered_time));
	        			} else { ?>
	        				&nbsp; <?php
	        			} ?>
	        		</td>
	        		<td <?php echo $cls;?> style="text-align:right"><?php
	        			if (GoodDate($ord_cancelled_time)) {
	        				echo date('Y-m-d', strtotime($ord_cancelled_time));
	        			} else { ?>
	        				&nbsp; <?php
	        			} ?>
	        		</td>
	        	</tr><?php
	        } // end of loop ?>
	        	<tr><td colspan="12">&nbsp;</td></tr><?php
	    } // end of there is data to display 
	    ?>    
		</table><?php
	} // end of no errors
} // end of duplicate orders

if ($report == 'homecounts' && $action == "generate") { 
	$a = ActiveHomes();
	$yr = '';
	$groupname = '';
	$startDate = date('Y-m-d', strtotime($begDate . " - 1 day"));
	
	if ($err == '') { ?> 
			<table id="assns" class="blue" style="border-style: none; border-spacing: 0px; padding: 0px">
            	<tr>
                	<td colspan="14" style="color:rgb(#a00000); height: 25px; vertical-align: top">
                    	<b><span style="font-size: larger">Homes Added &amp; Dropped<?php
						if ($cam == 0) echo " - All Clients";
						elseif ($ca > 0) echo " for " . $ca_alias; 
						elseif ($report != 'combined') echo ' for All Associations';?></span></b>
                    </td>
                </tr>                
                <tr>
                	<td colspan="14" style="color:rgb(#a00000); height: 20px"><i>
						&nbsp;&nbsp;<?php
						echo date('M j, Y', strtotime($begDate)) . " - " 
							. date('M j, Y', strtotime($thruDate)); ?></i>
                    </td>
                </tr>
				<tr>
					<td colspan="14" style="color:rgb(#a00000); font-size:10px; height: 20px"><i>
						&nbsp;&nbsp;(Home dropped data is not available prior to December, 2012.)</i>
					</td>
				</tr><?php
				
		foreach($a as $ary) {
			if ($ary['Year'] != $yr) {
				
				// print the headings
				if ($yr > '') { ?>
                <tr><td colspan="14" style="height: 2px"></td></tr><?php
				}
				$yr = $ary['Year']; ?>
                <tr><td colspan="14" style="height: 15px"></td></tr>
                <tr>
                    <td colspan="14" style="color:rgb(#a00000); height: 25px">
                        <span style="font-size: larger"><b><?php echo $yr;?></b></span>
                    </td>
                </tr><?php
				// Get the starting count for associations.
				if (date('Y', strtotime($begDate)) == $yr) {
					$startDate = date('Y-m-d', strtotime($begDate . " - 1 day"));
				} else {
					$startDate = date('Y-m-d', strtotime($yr - 1 . '-12-31'));
				}
					
				$begCAs = GetHomeCount($startDate);?>
				<tr>
                	<td colspan="14" style="font-size:11px; font-weight:bold; height: 25px">
					Number of homes on <?php 
						echo date('M j, Y', strtotime($startDate)) . ':&nbsp;&nbsp;'
						. number_format($begCAs);?>
                    </td>
                </tr>
                <tr><?php
                    foreach ($ary as $i => $v) { 
                        if ($i != "Year" && $i != "Type") { ?>
                    <th style="<?php 
							if ($i == "Action") echo 'text-align:left; ';
							elseif ($i == "Total") echo 'width:65px; text-align:right; '; 
							else echo 'width:60px; text-align:right; ';
						?>height:20px"><i>&nbsp;&nbsp;<?php echo $i;?>&nbsp;&nbsp;</i>
                    </th><?php
                        } // end of heading not "Year" or "Type"
                    } // end of headings for ?>
				</tr><?php
                
			} // end of Year <> yr
            
			// print the rows for this year.
			?><tr><?php
			$lastforyear = false;
			foreach($ary as $i => $v) {
				if ($i != "Year" && $i != "Type") { ?>
                <td <?php 
					if ($i == "Action") echo 'align="left"';
					else echo 'align="right"';
					if ($ary['Action'] == "Net") {
						$lastforyear = true;
						echo ' height="18" valign="bottom" style="border-top: solid 1px"';
					} else {
						echo ' height="16"';
					}?>>&nbsp;<?php
					if ($i == "Action" || $v == "--") echo $v;
					else echo number_format($v); ?>&nbsp;&nbsp;
                </td><?php
				} // end of print column if 
			} // end of foreach for printing values ?>
            </tr><?php
			if ($lastforyear) {
				if (date('Y', strtotime($thruDate)) == $yr) {
					$qryDate = date('Y-m-d', strtotime($thruDate));
				} else {
					$qryDate = date('Y-m-d', strtotime($yr . '-12-31'));
				}
				$endCAs = GetHomeCount($qryDate);?>
				<tr>
                	<td colspan="14" style="font-size:11px; font-weight:bold; height: 25px">
					Number of homes on <?php 
						echo date('M j, Y', strtotime($qryDate)) . ':&nbsp;&nbsp;'
						. number_format($endCAs);?>
                    </td>
                </tr><?php
			}
		} // end of foreach for main array rows ?>
            <tr class="noPrint"><td colspan="5" style="height: 30px"></td></tr>
		</table><?php
    } // end of no errors
} // end of homes 	

//if (($report == 'recap' || $report == "combined") && $action == "generate" && ($cam == 8 || $cam == 495)) {
if (($report == 'recap' || $report == "combined") && $action == "generate") {
	
	$begComb = $combYear . "-" . str_pad($combMonth, 2, "0", STR_PAD_LEFT) . '-01';
	$endComb = date("Y-m-d", strtotime($begComb . " + 1 month"));
	
	if (strtotime($begComb) < strtotime("2013-03-17")) $begComb = "2013-03-17";
	$a = AccountRecap();
//echo print_r($a, true);
//die();

	if (strlen($err) == 0) { 
		$conn = ConnectDB();
		$sql = "SELECT cam_name AS cName, cam_owner_name AS cContact, cam_addr AS cAddr, "
			.	'CONCAT(cam_city, ", ", cam_state, "  ", cam_zip) AS cCSZ, '
			.	'cam_owner_phone AS cPhone, cam_owner_email AS cEmail '
			.	'FROM cam '
			.	'WHERE cam_id = ' . $cam;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed retrieving CAM info for Recap:<br>Error: " . mysqli_error($conn)
					. '<br>SQL: ' . $sql;
		} else {
			$row = mysqli_fetch_assoc($qry);
			extract($row);
			mysqli_free_result($qry);
		}
		mysqli_close($conn);
	} else {
		trigger_error($err);
	}
	
	if (strlen($err) == 0) {
		if ($report == "combined") { ?>
    
            <table style="border-style: none; border-spacing: 0px; padding: 0px">
                <tr>
                    <td style="color:rgb(#a00000); width: 95px">
                    	<span style="font-size: smaller"><b><i>Data Partner:&nbsp;&nbsp;</i></b></span>
                    </td>
                    <td style="width: 450px"><?php echo $cName;?></td>
                    <td rowspan="2" style="color:rgb(#a00000); text-align: center">
                    	<span style="font-size: smaller"><b><i>If payment is<br>due, remit to:</i></b></span>
                    </td>
                    <td style="width: 20px">&nbsp;</td>
                    <td>Association Data, Inc.</td>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                    <td>Attn:&nbsp;<?php echo $cContact;?></td>
                    <td>&nbsp;</td>
                    <td>Attn:&nbsp;Clifford J. Treese</td>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                    <td><?php echo $cAddr;?></td>
                    <td colspan="2">&nbsp;</td>
                    <td>720 N Marquis Way</td>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                    <td><?php echo $cCSZ;?></td>    	
                    <td colspan="2">&nbsp;</td>
                    <td>Mountain House, CA  95391</td>
                </tr>
                <tr><td colspan="5" style="height: 10px"></td></tr>
                <tr>
                    <td>&nbsp;</td>
                    <td><?php echo $cPhone;?></td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                    <td>(808) 341-9192</td>
                </tr>
                <tr>
                    <td>&nbsp;</td>
                    <td><i><?php echo $cEmail;?></i></td>
                    <td colspan="2">&nbsp;</td>
                    <td><i>cliff@resaledocpro.com</i></td>
                </tr>
                <tr><td colspan="5" style="height: 30px"></td></tr>
            </table><?php
		} ?>

			<table class="blue" style="<?php if ($report == "combined") echo 'page-break-after:always; ';
				?>border-style:none; border-spacing:0px; padding:0px">
            	<tr>
                	<td colspan="12" style="color:rgb(#a00000); height: 30px; vertical-align: top">
                    	<b><span style="font-size: larger">Account Recap &amp; Amounts Due</span></b>
                    </td>
                </tr>			
               	<tr>
                	<td colspan="12" style="color:rgb(#a00000); height: 30px; vertical-align: top"><b><i>
						&nbsp;&nbsp;For period of&nbsp;<?php
						echo date('M j, Y', strtotime($begComb)) . " - " 
							. date('M j, Y', strtotime($endComb . " - 1 day")); ?></i></b>
                    </td>
				</tr><?php
                
		if (strtotime($endDate) < strtotime('2013-03-02')) { ?>
        		<tr>
                	<td style="width: 20px">&nbsp;</td>
                	<td colspan="11" style="height: 35px">
                		<b><i>The Recap cannot be produced for periods prior to March, 2013.  Refer to the reports received from AIS.</i></b>
                    </td>
                </tr>                	
<?php
		} else { ?>
        		<tr>
                	<th colspan="2" style="text-align:left; padding-left:5px; font-family:Verdana, Geneva, sans-serif; font-size:12px; height: 25px">Prior Periods</th>
                    <th class="thrght">Orders</th>
                    <th class="thrght">Report Fee</th>
                    <th class="thrght">Add'l Charges</th>
                    <th class="thrght">Total Fees</th>
                    <th class="thrght">Discounts Given</th>
                    <th class="thrght">Total Collected</th>
                    <th class="thrght" style="width: 20px">&nbsp;</th>
                    <th class="thrght">Due From ADI to DP</th>
                    <th class="thrght">Due From DP to ADI</th>
                    <th class="thrght">Net Due To DP</th>
                </tr>

                <tr>
                	<td style="width: 15px; height: 20px">&nbsp;</td>
                    <td>Sales from Prior Periods&nbsp;&nbsp;</td>
                    <td class="rght"><?php echo number_format($a[0]['Number of Items']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[0]['Report Fees']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[0]['Additional Charges']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[0]['Total Charges']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[0]['Discounts Given']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[0]['Total Collected']);?></td>
                    <td>&nbsp;</td>
                    <td class="rght"><?php echo DollarAmount($a[0]['Due from ADI to CAM']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[0]['Due from CAM to ADI']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[0]['Net Due to CAM']);?></td>
                </tr>
                <tr>
                	<td style="height: 20px">&nbsp;</td>
                    <td>Prior Adjustments</td>
                    <td class="rght"><?php echo number_format($a[1]['Number of Items']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[1]['Report Fees']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[1]['Additional Charges']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[1]['Total Charges']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[1]['Discounts Given']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[1]['Total Collected']);?></td>
                    <td>&nbsp;</td>
                    <td class="rght"><?php echo DollarAmount($a[1]['Due from ADI to CAM']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[1]['Due from CAM to ADI']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[1]['Net Due to CAM']);?></td>
                </tr>
                
                <tr>
                	<td style="height: 20px">&nbsp;</td>
                    <td style="text-align:left; border-top:solid 1px; border-top-color:rgb(#a00000);vertical-align:bottom; font-weight:bold; padding-right:5px">
                    	Adjusted Prior Sales
                    </td>
                    <td class="totls" style="border-top:solid 1px; border-top-color:rgb(#a00000)">&nbsp;</td>
                    <td class="totls" style="border-top:solid 1px; border-top-color:rgb(#a00000)"><?php echo DollarAmount($a[2]['Report Fees']);?></td>
                    <td class="totls" style="border-top:solid 1px; border-top-color:rgb(#a00000)"><?php echo DollarAmount($a[2]['Additional Charges']);?></td>
                    <td class="totls" style="border-top:solid 1px; border-top-color:rgb(#a00000)"><?php echo DollarAmount($a[2]['Total Charges']);?></td>
                    <td class="totls" style="border-top:solid 1px; border-top-color:rgb(#a00000)"><?php echo DollarAmount($a[2]['Discounts Given']);?></td>
                    <td class="totls" style="border-top:solid 1px; border-top-color:rgb(#a00000)"><?php echo DollarAmount($a[2]['Total Collected']);?></td>
                    <td class="totls" style="border-top:solid 1px; border-top-color:rgb(#a00000)">&nbsp;</td>

                    <td class="totls" style="border-top:solid 1px; border-top-color:rgb(#a00000)"><?php echo DollarAmount($a[2]['Due from ADI to CAM']);?></td>
                    <td class="totls" style="border-top:solid 1px; border-top-color:rgb(#a00000)"><?php echo DollarAmount($a[2]['Due from CAM to ADI']);?></td>
                    <td class="totls" style="border-top:solid 1px; border-top-color:rgb(#a00000)"><?php echo DollarAmount($a[2]['Net Due to CAM']);?></td>
                </tr>
                   
				<tr><td colspan="12" style="height: 20px"></td></tr><?php
				
// Line added 2018-06-04 
	if ($a[2]['Misc Adjustments'] != 0) { ?>				
                <tr>
                	<td>&nbsp;</td>
                    <td colspan="10" style="color:rgb(#a00000); height: 20px">
                    	<b><i>Other charges/credits in prior periods</i></b>
                    </td>
                    <td style="color:rgb(#a00000); padding-right:5px; text-align: right"><b><i><?php
                    	echo DollarAmount($a[2]['Misc Adjustments']);?></i></b>
                    </td>
                </tr><?php
	} ?>
                <tr>
                	<td>&nbsp;</td>
                    <td colspan="10" style="color:rgb(#a00000); height: 20px">
                    	<b><i>Total paid by ADI to Data Partner in prior periods</i></b>
                    </td>
                    <td style="color:rgb(#a00000); padding-right:5px; text-align: right"><b><i><?php
                    	echo DollarAmount($a[2]['Paid By ADI']);?></i></b>
                    </td>
                </tr>
                <tr>
                	<td>&nbsp;</td>
                    <td colspan="10" style="color:rgb(#a00000); height: 20px">
                    	<b><i>Total paid by Data Partner to ADI in prior periods</i></b>
                    </td>
                    <td style="color:rgb(#a00000); padding-right:5px; text-align: right"><b><i><?php
                    	echo DollarAmount($a[2]['Paid By CAM']);?></i></b>
                    </td>
                </tr>
                <tr>
                	<td>&nbsp;</td>
                    <td colspan="10" style="color:rgb(#a00000); border-top:solid 2px; border-top-color:rgb(#a00000); vertical-align:bottom; height: 25px">
                    	<b><i>Current Period Beginning Balance</i></b>
                    </td>
                    <td style="color:rgb(#a00000); border-top:solid 2px; border-top-color:rgb(#a00000); vertical-align:bottom; padding-right:5px; text-align: right"><b><i><?php
						$curBal = $a[2]['Net Due to CAM'] + $a[2]['Paid By ADI'] + $a[2]['Paid By CAM'] + $a[2]['Misc Adjustments'];
                    	echo DollarAmount($curBal);?></i></b>
                    </td>
                </tr>
                
                <tr><td colspan="12" style="height: 20px"></td></tr>
        		<tr>
                	<th colspan="2" style="text-align:left; padding-left:5px; font-family:Verdana, Geneva, sans-serif; font-size:12px; height: 25px">Current Period</th>
                    <th class="thrght">Orders</th>
                    <th class="thrght">Report Fees</th>
                    <th class="thrght">Add'l Charges</th>
                    <th class="thrght">Total Fees</th>
                    <th class="thrght">Discounts Given</th>
                    <th class="thrght">Total Collected</th>
                    <th class="thrght" style="width: 20px">&nbsp;</th>
                    <th class="thrght">Due From ADI to DP</th>
                    <th class="thrght">Due From DP to ADI</th>
                    <th class="thrght">Net Due To DP</th>
                </tr>

                <tr>
                	<td style="width: 15px; height: 20px">&nbsp;</td>
                    <td>Sales This Period&nbsp;&nbsp;</td>
                    <td class="rght"><?php echo number_format($a[3]['Number of Items']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[3]['Report Fees']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[3]['Additional Charges']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[3]['Total Charges']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[3]['Discounts Given']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[3]['Total Collected']);?></td>
                    <td>&nbsp;</td>
                    <td class="rght"><?php echo DollarAmount($a[3]['Due from ADI to CAM']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[3]['Due from CAM to ADI']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[3]['Net Due to CAM']);?></td>
                </tr>
                <tr>
                	<td style="height: 20px">&nbsp;</td>
                    <td>Adjustments This Period</td>
                    <td class="rght"><?php echo number_format($a[4]['Number of Items']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[4]['Report Fees']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[4]['Additional Charges']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[4]['Total Charges']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[4]['Discounts Given']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[4]['Total Collected']);?></td>
                    <td>&nbsp;</td>
                    <td class="rght"><?php echo DollarAmount($a[4]['Due from ADI to CAM']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[4]['Due from CAM to ADI']);?></td>
                    <td class="rght"><?php echo DollarAmount($a[4]['Net Due to CAM']);?></td>
                </tr>
                
                <tr>
                	<td style="height: 20px">&nbsp;</td>
                    <td style="text-align:left; border-top:solid 1px; border-top-color:rgb(#a00000);vertical-align:bottom; font-weight:bold; padding-right:5px">Adjusted Current Sales
                    </td>
                    <td class="totls" style="border-top:solid 1px; border-top-color:rgb(#a00000)">&nbsp;</td>
                    <td class="totls" style="border-top:solid 1px; border-top-color:rgb(#a00000)"><?php echo DollarAmount($a[5]['Report Fees']);?></td>
                    <td class="totls" style="border-top:solid 1px; border-top-color:rgb(#a00000)"><?php echo DollarAmount($a[5]['Additional Charges']);?></td>
                    <td class="totls" style="border-top:solid 1px; border-top-color:rgb(#a00000)"><?php echo DollarAmount($a[5]['Total Charges']);?></td>
                    <td class="totls" style="border-top:solid 1px; border-top-color:rgb(#a00000)"><?php echo DollarAmount($a[5]['Discounts Given']);?></td>
                    <td class="totls" style="border-top:solid 1px; border-top-color:rgb(#a00000)"><?php echo DollarAmount($a[5]['Total Collected']);?></td>
                    <td class="totls" style="border-top:solid 1px; border-top-color:rgb(#a00000)">&nbsp;</td>
                    
                    <td class="totls" style="border-top:solid 1px; border-top-color:rgb(#a00000)"><?php echo DollarAmount($a[5]['Due from ADI to CAM']);?></td>
                    <td class="totls" style="border-top:solid 1px; border-top-color:rgb(#a00000)"><?php echo DollarAmount($a[5]['Due from CAM to ADI']);?></td>
                    <td class="totls" style="border-top:solid 1px; border-top-color:rgb(#a00000)"><?php echo DollarAmount($a[5]['Net Due to CAM']);?></td>
                </tr>
                   
				<tr><td colspan="12" style="height: 20px"></td></tr><?php
				
// Line added 2018-06-04 
	if ($a[5]['Misc Adjustments'] != 0) { ?>				
                <tr>
                	<td>&nbsp;</td>
                    <td colspan="10" style="color:rgb(#a00000); height: 20px">
                    	<b><i>Other charges/credits this period. (See page 1 of statement.)</i></b>
                    </td>
                    <td style="color:rgb(#a00000); padding-right:5px; text-align: right"><b><i><?php
                    	echo DollarAmount($a[5]['Misc Adjustments']);?></i></b>
                    </td>
                </tr><?php
	} ?>
                <tr>
                	<td>&nbsp;</td>
                    <td colspan="10" style="color:rgb(#a00000); height: 20px">
                    	<b><i>Total paid by ADI to Data Partner this period</i></b>
                    </td>
                    <td style="color:rgb(#a00000); padding-right:5px; text-align: right"><b><i><?php
                    	echo DollarAmount($a[5]['Paid By ADI']);?></i></b>
                    </td>
                </tr>
                <tr>
                	<td>&nbsp;</td>
                    <td colspan="10" style="color:rgb(#a00000); height: 20px">
                    	<b><i>Total paid by Data Partner to ADI this period</i></b>
                    </td>
                    <td style="color:rgb(#a00000); padding-right:5px; text-align: right"><b><i><?php
                    	echo DollarAmount($a[5]['Paid By CAM']);?></i></b>
                    </td>
                </tr>
                <tr>
                	<td>&nbsp;</td>
                    <td colspan="10" style="color:rgb(#a00000); border-top:solid 2px; border-top-color:rgb(#a00000); vertical-align:bottom; height: 25px">
                    	<b><i>Total Amount Due To (+) From (-) Data Partner</i></b>
                    </td>
                    <td style="color:rgb(#a00000); border-top:solid 2px; border-top-color:rgb(#a00000); vertical-align:bottom; padding-right:5px; text-align: right"><b><i><?php
						$newBal = $curBal + $a[5]['Net Due to CAM'] + $a[5]['Paid By ADI'] + $a[5]['Paid By CAM'] + $a[5]['Misc Adjustments'];
                    	echo DollarAmount($newBal);?></i></b>
                    </td>
                </tr>
                
				<tr class="printOnly">
					<td colspan="12" style="color:rgb(#a00000); height: 25px; vertical-align: bottom; text-align: center"><?php
						if ($newBal < 0) echo '<i>Please remit amount due within 15 days.</i>';
						elseif ($newBal > 0) echo '<i>Payment will be mailed within 10 days.</i>';
						else echo '<i>No payment is due to or from ADI.</i>'; ?>
					</td>
                </tr>
				<tr class="noPrint"><td colspan="12" style="height: 40px"></td></tr><?php
                
        } ?>
			</table>
	<?php
	} else {
		trigger_error($err);
	} // end of no errors after calling function.
} // end of Recap


if (($report == 'sales' || $report == "combined") && $action == "generate") {
	$a = SalesByMonth();
//	if (count($a) == 0) trigger_error("NO RECORDS RETURNED");

//die(print_r($a, true));
	$yr = '';
	if (strlen($err) == 0) { ?>
     
			<table class="blue" style="border-style: none; border-spacing: 0px; padding: 0px">
				<tr class="printOnly">
                	<td colspan="15" style="color:rgb(#a00000); height: 45px; vertical-align: top">
                    	<span style="font-size: 100%"><b><?php echo $cam_name;?></b></span>
                    </td>
                </tr>
            	<tr>
                	<td colspan="15" style="color:rgb(#a00000); height: 30px; vertical-align: top">
                    	<b><span style="font-size: larger">Associations &amp; Homes</span></b>
                    </td>
                </tr>
                <tr>
                    <td><span style="font-size: larger; color: rgb(#a00000)"><i>&nbsp;&nbsp;
                    	Active Associations as of <?php 
							echo date('M j, Y', time()) 
							. ':&nbsp;&nbsp;</span><span style="font-size: larger; color: black">' 
							. number_format($a['assns']);?>
                        </i></span>
                    </td>
                    <td style="width: 75px">&nbsp;</td>
                    <td style="text-align:right"><i><span style="font-size: larger; color: rgb(#a00000)">
                    	Number of Homes in those Associations:&nbsp;&nbsp;</span>
                        <span style="font-size: larger; color: black"><?php
							echo number_format($a['homes']);?></span></i>
                    </td>
                </tr>
				<tr><td colspan="3" style="height: 40px"></td></tr>
            </table>
            
			<table class="blue" style="page-break-after:always; border-style: none; border-spacing: 0px; padding: 0px">

            	<tr>
                	<td colspan="15" style="color:rgb(#a00000); height: 30px; vertical-align: top">
                    	<b><span style="font-size: larger">Sales By Month<?php
						if ($cam == 0) echo " - All Clients";
						elseif ($ca > 0) echo " for " . $ca_alias; 
						elseif ($report != 'combined') echo ' for All Associations';?></span></b>
                    </td>
                </tr><?php
				
		if ($report != "combined") { ?>
                <tr>
                	<td colspan="15" style="color:rgb(#a00000); height: 25px"><i>
						&nbsp;&nbsp;For period of&nbsp;<?php
						echo date('M j, Y', strtotime($begDate)) . " - " 
							. date('M j, Y', strtotime($thruDate)); ?></i>
                    </td>
                </tr><?php
		} else { ?>
				<tr>
                	<td colspan="15" style="color:rgb(#a00000); height: 20px; vertical-align: top"><span style="font-size: smaller">
                    	<i>Note: There may be slight differences in what is shown in the Account Recap due to adjustments made after an order is delivered.</i></span>
                    </td>
                </tr><?php
		}

		foreach($a as $i => $v) {
			if ($i == "assns" || $i == "homes") {
				// skip
			} else {
				if (substr($i, 0, 4) != $yr) {
					// print the headings
					$yr = substr($i, 0, 4);
					$printLine = true; ?>
                <tr>
                    <td colspan="15" style="color:rgb(#a00000); height: 25px">
                        <span style="font-size: larger"><b><?php echo $yr;?></b></span>
                    </td>
                </tr>
                <tr><?php
					foreach ($v as $ii => $d) { 
						if ($ii == "Year") {
							// don't print
						} elseif ($ii == 'Income Source') { ?>
                    <th style="text-align:left; width: 125px; height: 20px">&nbsp;Income Source</th><?php
						} else { ?>
                    <th style="text-align:right; height: 20px">
						<i>&nbsp;<?php echo $ii;?>&nbsp;&nbsp;</i>
                    </th><?php
						}
					} // end of headings for ?>
                </tr><?php
				} // end of print headings if 
				
				// Print the data row only if the total for the year > zero. 
				$val = $a[$yr . "-09"]['Total'];
				if ($printLine && ($val == "--" || $val == 0 )) { ?>
				<tr><td colspan="15" style="height: 20px; vertical-align: bottom">
                	<i>&nbsp;&nbsp;(Nothing to report for this year.)</i><?php
					$printLine = false;
				} elseif ($v['Total'] == "--" || $v['Total'] == 0) {
					// Skip the line
				
				} elseif ($printLine) { ?>
                <tr><?php
					// If Grand Totals, show border-top, align top, print in bold, add $ sign.
					// If Total, add $ sign and format with 2 decimal places.
					// If Pct, format with 1 decimal place and add % sign.
					// If not Income Source, align right.
					// If not Income Source or Pct, format with 2 decimals.
					$gt = false;	
					foreach($v as $ii => $d) { 
						// don't print the "Year" column.
						if ($ii != "Year") {?>
                	<td <?php
							if ($ii == "Income Source" && $d == "Grand Total") {
								$gt = true;
							}
							
							if ($ii != "Income Source") echo ' align="right"';
							
							if ($gt) echo ' height="20" '
								. 'style="vertical-align: bottom; border-top: solid 1px; border-color:rgb(#a00000);"';
							else echo ' height="18"'?>><?php
							
							if ($gt) {
								if ($ii == "Income Source") {
									echo 'Totals';
								} elseif ($ii == "Pct") {
									echo '&nbsp;' . number_format($d, 1) . "%";
								} elseif ($d == "--") {
									echo '--&nbsp;&nbsp;';
								} else {
									echo "&nbsp;$" . number_format($d, 2);
								}
							} elseif ($ii == "Income Source") {
								echo $d . "&nbsp;";
							} elseif ($ii == "Pct") {
								if (!is_numeric($d)) $d = TextToNumber($d);
								echo '&nbsp;' . number_format($d, 1) . "%";
							} elseif ($d == "--") {
								echo '--&nbsp;&nbsp;';
							} elseif ($ii == "Total") {
								echo '&nbsp;' . number_format($d, 2);
							} else {
								echo '&nbsp;' . number_format($d, 2);
							} ?>
                    </td><?php
						} 
	                } // end of cell for ?>
				</tr><?php
					if ($gt) { ?>
				<tr><td colspan="15" style="height: 30px"></td></tr><?php
					}
				} // end of 0 line total.
			} // end of not assns or homes
		} // end of main foreach ?>
                <tr class="noPrint"><td colspan="5" style="height: 40px"></td></tr>
			</table><?php
	} else {
		trigger_error($err);
	} // end of no errors
} // end of Sales By Month


if (($report == 'revenue' || $report == 'combined') && $action == "generate") { 
	$a = RevenueByMonth();
//	if (count($a) == 0) trigger_error("NO RECORDS RETURNED");

	$yr = '';
	if (strlen($err) == 0) { ?> 
			<table class="blue" style="page-break-after:always; border-style: none; border-spacing: 0px; padding: 0px">
            	<tr>
				<tr class="printOnly">
                	<td colspan="15" style="color:rgb(#a00000); height: 45px; vertical-align: top">
                    	<span style="font-size: 100%"><b><?php echo $cam_name;?></b></span>
                    </td>
                </tr>
                <tr>
                	<td colspan="14" style="color:rgb(#a00000); height: 30px; vertical-align: top">
                    	<b><span style="font-size: larger">Client Gross Revenue By Month<?php
						if ($cam == 0) echo " - All Clients";
						elseif ($ca > 0) echo " for " . $ca_alias; 
						elseif ($report != 'combined') echo ' for All Associations';?></span></b>
                    </td>
                </tr><?php
				
		if ($report != "combined") { ?>
                <tr>
                	<td colspan="14" style="color:rgb(#a00000); height: 25px">&nbsp;
                    	<i>For period of&nbsp;<?php
						echo date('M j, Y', strtotime($begDate)) . " - " 
							. date('M j, Y', strtotime($thruDate)); ?></i>
                    </td>
                </tr><?php
		} else { ?>
				<tr>
                	<td colspan="15" style="color:rgb(#a00000); height: 20px; vertical-align: top"><span style="font-size: smaller">
                    	<i>Note: There may be slight differences in what is shown in the Account Recap due to adjustments made after an order is delivered.</i></span>
                    </td>
                </tr><?php
		}
				
		foreach($a as $i => $v) {
			$rowname = $i;
			if (substr($i, 0, 4) != $yr) {
				// print the headings
				$yr = substr($i, 0, 4); ?>
			<tr>
				<td colspan="15" style="color:rgb(#a00000); height: 25px">
					<span style="font-size: larger"><b><?php echo $yr;?></b></span>
				</td>
			</tr>
			<tr><?php
				foreach ($v as $ii => $d) { 
					if ($ii != "Year") {?>
				<th style="text-align:<?php 
					if ($ii == "Description") echo "left"; else echo "right";?>; height: 20px">
					<i>&nbsp;<?php echo $ii;?>&nbsp;&nbsp;</i>
				</th><?php
					}
				} // end of headings for ?>
			</tr><?php
			} // end of print headings if 
			
			// Print all data rows even if zero total. 
			?>
			<tr><?php
			// If Grand Totals, show border-top, align top, print in bold, add $ sign.
			// If Total, add $ sign and format with 2 decimal places.
			// If not Description, align right and format with 2 decimals.
			$gt = false;	
//			echo "Line Total: " . $a[$rowname]['Total'] . '<br>';
			foreach($v as $ii => $d) { 
				// don't print the "Year" column.
				if ($ii != "Year") {?>
			<td <?php
					if ($ii == "Description" && $d == "Grand Total") {
						$gt = true;
					}
					
					if ($ii != "Description") echo ' align="right"';
					
					if ($gt) echo ' height="20" '
						. 'style="vertical-align: bottom; border-top: solid 1px; border-color:rgb(#a00000);"';
					else echo ' height="18"'?>><?php
					
					if ($gt) {
						if ($ii == "Description") {
							echo 'Totals&nbsp;&nbsp;';
						} elseif ($d == "--") {
							echo '--&nbsp;&nbsp;';
						} else {
							echo "&nbsp;&nbsp;$" . number_format($d, 2);
						}
					} elseif ($ii == "Description") {
						echo $d . "&nbsp;&nbsp;";
					} elseif ($ii == "Total") {
						echo '&nbsp;&nbsp;' . number_format($d, 2);
					} elseif ($d == "--") {
						echo '--&nbsp;&nbsp;';
					} else {
						echo '&nbsp;&nbsp;' . number_format($d, 2);
					} ?>
			</td><?php
				} 
			} // end of cell for ?>
			</tr><?php
			if ($gt) { ?>
			<tr><td colspan="15" style="height: 30px"></td></tr><?php
			}
		} // end of main foreach ?>       
            <tr class="noPrint"><td colspan="5" style="height: 40px"></td></tr>
        </table><?php
    } else {
    	trigger_error("RevenueByMonth() error: " . $err);
	} // end of no errors
} // end of Revenue By Month

if ($report == 'carev' && $action == "generate") { 
	$a = RevenueByAssn();
	$prevCAM = 0;

//echo print_r($a, true);

	if ($err == '') { ?> 
			<table class="blue" style="border-style: none; border-spacing: 0px; padding: 0px">
            	<tr>
                	<td colspan="5" style="color:rgb(#a00000); height: 25px; vertical-align: top">
                    	<b><span style="font-size: larger"><?php
                        $txt = "Client Revenue By Association";
						if ($cam == 0) $txt .= "&nbsp;-&nbsp;All Clients";
						elseif ($ca > 0) $txt = "Client Revenue for " . $ca_alias; 
						echo $txt; ?> 
						</span></b>
                    </td>
                </tr>
                <tr>
                	<td colspan="5" style="color:rgb(#a00000); vertical-align: top"><i>
						&nbsp;&nbsp;For orders billed&nbsp;<?php
						echo date('M j, Y', strtotime($begDate)) . " - " 
							. date('M j, Y', strtotime($thruDate)); ?></i>
                    </td>
                </tr>
                <tr><td colspan="4" style="height: 20px"></td></tr>
<?php
		if (array_key_exists("ERROR", $a)) {	?>
				<tr>
                	<td style="width: 20px">&nbsp;</td>
                	<td style="width: 25px">&nbsp;</td>
                	<td colspan="3" style="height: 20px">
                    	<span style="color: red"><b><i><?php echo $a["ERROR"];?></i></b></span>
                    </td>
                </tr><?php
		} else {
			foreach($a as $v) {
				if (!$cam > 0 && $v['ord_cam'] != $prevCAM && $v['ord_cam'] != -1) {
					// CAM name is needed. ?>
					<tr>
						<td colspan="4" style="color:rgb(#a00000); height: 30px"><b><?php
							echo $v['cam_alias'];?></b>
						</td>
					</tr><?php
				}
				if ($v['ord_cam'] != $prevCAM && $v['ord_cam'] != -1) {
					// print spacer, then headings.
					$prevCAM = $v['ord_cam']; ?>
					<tr><?php
					foreach ($v as $ii => $d) { 
						if ($ii == "ord_cam" || $ii == "cam_alias" || $ii == "ord_ca") {
							// skip the field
						} else { ?>
						<th style="text-align:<?php 
							if ($ii == "Association") echo "left"; 
							elseif ($ii == "ID" || $ii == "Active") echo "center";
							else echo "right";?>; height: 20px">
							<i>&nbsp;<?php echo $ii;?>&nbsp;&nbsp;</i>
						</th><?php
						} // end of headings name if
					} // end of headings for ?>
					</tr><?php
				} // end of print headings if 
				
				// Print all data rows even if zero total. 
				
				// determine if totals.
				if ($v["Association"] == "Client Total") 	$ct = true; else $ct = false;
				if ($v["Association"] == "All Clients") 	$gt = true; else $gt = false;
				
				?>
				<tr><?php
				// If Grand Totals, show border-top, align top, print in bold, add $ sign.
				// If Total, add $ sign and format with 2 decimal places.
				// If not Description, align right and format with 2 decimals.
	//			echo "Line Total: " . $a[$rowname]['Total'] . '<br>';
				foreach($v as $ii => $d) {
					// only print 5 columns.
					if ($ii == "ord_cam" || $ii == "cam_alias" || $ii == "ord_ca") { 
						// skip
					} else { ?>
					<td style="<?php
						
						if ($ct) { 
							echo 'height:20px; vertical-align:bottom; border-top:solid 1px; font-weight:bold; ';
						} elseif ($gt) {
							echo 'height:25px; border-top-style:double; font-weight:bold; ';
						} else {
							echo 'height:18px; ';
						}?>text-align:<?php
						
						if ($ii == "Association") echo "left"; 
						elseif ($ii == "Active" || $ii == "ID") echo "center";
						else echo "right"; ?>"><?php
						
						if ($ct) {
							if ($ii == "Association") {
								if ($cam > 0) echo 'Totals';
								else echo 'Total for ' . $v['cam_alias'];
							} elseif ($ii == "ID" || $ii == "Active") {
								echo '&nbsp;';
							} elseif ($ii == "Orders") {
								echo "&nbsp;" . number_format($d) . "&nbsp;";
							} else {
								echo "&nbsp;&nbsp;$" . number_format($d, 2) . '&nbsp;';
							}
						} elseif ($gt) {
							if ($ii == "Association") {
								echo 'Total for All Clients&nbsp;&nbsp;';
							} elseif ($ii == "ID" || $ii == "Active") {
								echo '&nbsp;';
							} elseif ($ii == "Orders") {
								echo "&nbsp;" . number_format($d) . "&nbsp;";
							} else {
								echo "&nbsp;&nbsp;$" . number_format($d, 2) . '&nbsp;';
							}
						} elseif ($ii == "Association") {
							echo $d . "&nbsp;&nbsp;";
						} elseif ($ii == "ID") {
							echo "&nbsp;" . $d . "&nbsp;";						
						} elseif ($ii == "Active") {
							echo "&nbsp;" . $d . "&nbsp;";
						} elseif ($ii == "Orders") {
							echo number_format($d) . '&nbsp;';
						} else {
							echo number_format($d, 2) . '&nbsp;';
						} ?>
					</td><?php
					}  // end of print column if 
				} // end of cell for ?>
				</tr><?php
				if ($ct) { ?>
					<tr><td colspan="4" style="height: 20px"></td></tr><?php
				}
			} // end of main foreach 
		} // end of good return from call	?>
                	<tr class="noPrint"><td colspan="5" style="height: 40px"></td></tr>
				</table><?php
	} // end of no errors
} // end of Revenue By Assn.

if (($report == 'payments' || $report == 'combined') && $action == "generate") { 

	$yr = '';
	if ($report == "combined") $combined = true;
	else $combined = false;
	
	if ($err == '') { ?> 
			<table class="blue" style="border-style: none; border-spacing: 0px; padding: 0px">
				<tr class="printOnly">
                	<td colspan="15" style="color:rgb(#a00000); height: 45px; vertical-align: top">
                    	<span style="font-size: 100%"><b><?php echo $cam_name;?></b></span>
                    </td>
                </tr>
            	<tr>
                	<td colspan="5" style="color:rgb(#a00000); height: 30px; vertical-align: top">
                    	<b><span style="font-size: larger">Payments By and To ADI<?php
						if ($cam == 0) echo " - All Clients"; ?></span></b>
                    </td>
                </tr><?php
				
		if (!$combined) { ?>
                <tr>
                	<td colspan="5" style="color:rgb(#a00000); height: 20px"><i>
						&nbsp;&nbsp;For period of&nbsp;<?php
						echo date('M j, Y', strtotime($begDate)) . " - " 
							. date('M j, Y', strtotime($thruDate)); ?></i>
                    </td>
                </tr>
                <tr>
                	<td colspan="5" style="color:red; height: 25px"><span style="font-size: smaller">
						&nbsp;&nbsp;Note: Payments posted prior to March 18, 2013 are not included.</span>
                    </td>
                </tr><?php
		} else { ?>
        		<tr><td colspan="8" style="height: 5px"></td></tr><?php
		}
        
		$begShort = date('Ymd', strtotime($begDate));
		$endShort = date('Ymd', strtotime($endDate));
		
		$conn = ConnectDB();        
		$sql =	"SELECT YEAR(trans_time) AS `Year`, cam_code, cam_alias, transactions.* "
			.	"FROM transactions "
			.	"INNER JOIN cam ON trans_cam = cam_id "
			.	'WHERE trans_desc LIKE "%payment%"'
			.	' AND NOT trans_desc = "Online payment after order was billed."'
			.	' AND trans_time IS NOT NULL';
			
		if ($combined) {
			$sql .=	" AND MONTH(trans_time) = " . $combMonth
				.	" AND YEAR(trans_time) = " . $combYear;
		} else {
			$sql .=	" AND trans_time >= " . $begShort
				.	" AND trans_time < " . $endShort;
		}
		if ($cam > 0) $sql .= " AND trans_cam = " . $cam;
		$sql .=	" ORDER BY YEAR(trans_time) DESC, cam_alias ASC, trans_time ASC";
		
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed retrieving payments data:<br>Error: " . mysqli_error($conn) . '<br>SQL was: ' . $sql;
		} else {
			
			$cnt = mysqli_num_rows($qry);
			if ($cnt == 0) { ?>
            	<tr>
                	<td colspan="5" style="color:rgb(#a00000); text-align:center; height: 30px; vertical-align: bottom">
                    	<b><i>There are no payments during the period to report.</i></b>
                    </td>
                </tr><?php
				
			} else {
				// print the headings.  If all cams, include cam code. ?>
				<tr>
					<th style="text-align:left; width: 120px; height: 20px">&nbsp;&nbsp;Posted Date&nbsp;</th>
					<th style="text-align:left">Client</th>
                	<th style="text-align:right; width: 100px">&nbsp;By ADI&nbsp;</th>
                    <th style="text-align:right; width: 100px">&nbsp;To ADI&nbsp;</th>
                    <th style="width: 20px"></th>
                    <th style="text-align:left">&nbsp;Memo&nbsp;</th>
                </tr><?php
				
				$byPmts = 0;
				$toPmts = 0;
				
				while($row = mysqli_fetch_assoc($qry)) {
					extract($row); 
					if ($trans_amount < 0) $byPmts = $byPmts + $trans_amount;
					else $toPmts = $toPmts + $trans_amount;?>
				<tr>
                	<td style="text-align:left; height: 20px">&nbsp;<?php 
						if (!GoodDate($trans_time)) echo "--";
						else echo date('M j, Y', strtotime($trans_time)); ?>&nbsp;
                    </td>
                    <td style="text-align:left">&nbsp;<?php
                    	echo $cam_alias;?>&nbsp;
                    </td>
                    <td style="text-align:right">&nbsp;<?php
						if ($trans_amount < 0) echo number_format($trans_amount * -1, 2);
						else echo '--'; ?>&nbsp;
					</td>
                    <td style="text-align:right">&nbsp;<?php
						if ($trans_amount < 0) echo "--";
						else echo number_format($trans_amount, 2); ?>&nbsp;
					</td>
                    <td>&nbsp;</td>
                    <td style="text-align:left">&nbsp;<?php echo $trans_reference;?>&nbsp;</td>
                </tr><?php
				} // end of while.
                
                mysqli_free_result($qry) ?>
                
                <tr>
                	<td>&nbsp;</td>
                	<td style="text-align:left; border-top:solid 1px; border-color:#00F; height: 20px; vertical-align: bottom">
                    	<i>&nbsp;Totals for Period</i>
                    </td>
                	<td style="text-align:right; border-top:solid 1px; border-color:#00F; vertical-align: bottom">$<?php 
						echo number_format($byPmts * -1, 2);?>&nbsp;
                    </td>
                	<td style="text-align:right; border-top:solid 1px; border-color:#00F; vertical-align: bottom">$<?php 
						echo number_format($toPmts, 2);?>&nbsp;
                    </td>
                	<td style="border-top:solid 1px; border-color:#00F; vertical-align: bottom">&nbsp;</td>
                	<td style="border-top:solid 1px; border-color:#00F; vertical-align: bottom">&nbsp;<?php 
						$tot = ($byPmts + $toPmts) * -1;
						if ($tot < 0) $txt = "($" . number_format($tot * -1, 2) . ")";
						else $txt = "$" . number_format($tot, 2);
						echo $txt;?>&nbsp;Net in Payments
                    </td>
                </tr>
				<?php
			} // end of count > 0
		} // end of good query
		?>
            <tr><td colspan="5" style="height: 40px"></td></tr>
        </table><?php
		
		mysqli_close($conn);
		
	} // end of no errors.
}	// end of Payments.

if (($report == 'adjustments' || $report == "combined") && $action == "generate") { 
	
	if ($report == 'combined') {
		$combined = true;
		$combdate = '' . str_pad($combMonth, 2, "0", STR_PAD_LEFT) . $combYear;
		$wid = 5;
		$camgroups = false;
	} else {
		$combined = false;
		$combdate = '';
		$wid = 6;
		if ($cam > 0) $camgroups = false;
		else $camgroups = true;
	}

	$a = Adjustments();
//if (count($a) == 0) trigger_error("No adjustments returned.");

//	echo '<br>Err=' . $err . '<br>';
//	echo print_r($a, true) . '<br>';
	$yr = '';
	$groupcam 	= '';
	$groupca	= '';
	$camcount 	= 0;
	$camtotal	= 0;
	$adicount 	= 0;
	$aditotal	= 0;
				
	
	if ($err == '') { ?> 
		<table class="blue" style="border-style: none; border-spacing: 0px; padding: 0px"><?php
			
		if ($combined) { ?>
            <tr>
                <td colspan="<?php echo $wid;?>" style="color:rgb(#a00000); height: 30px; vertical-align: top">
					<b><span style="font-size: larger">Adjustments This Period</span></b>
                </td>
            </tr><?php
		} else { ?>
            <tr>
                <td colspan="<?php echo $wid;?>" style="color:rgb(#a00000); height: 25px">
					<b><span style="font-size: larger">Adjustments to Account<?php
                    if ($ca > 0) echo " for " . $ca_alias;
                    elseif ($cam == 0) echo " - All Clients"; ?></span></b>
                </td>
            </tr>
            <tr>
                <td colspan="<?php echo $wid;?>" style="color:rgb(#a00000); height: 20px"><i>&nbsp;&nbsp;<?php
					echo date('M j, Y', strtotime($begDate)) . " - " 
                        . date('M j, Y', strtotime($thruDate));?></i>
                </td>
            </tr><?php
		} // end of combined test
		
		if (count($a) == 0) { 
			if ($combined) $txt = "There were no account adjustments this period.";
			else $txt = "There were no account adjustments during the selected period."?>
            <tr>
                <td colspan="<?php echo $wid;?>" style="color:rgb(#a00000); height: 30px"><i><b><?php 
					echo $txt;?></b></i>
                </td>
            </tr><?php
			
		} else { ?>

			<tr>
				<td colspan="<?php echo $wid;?>" style="color:red; height: 25px"><span style="font-size: smaller">
					&nbsp;&nbsp;Note: Adjustments posted prior to March 18, 2013 are not available.</span>
				</td>
			</tr><?php
			
			foreach($a as $ary) {
				if ($ary['Year'] != $yr) {
					// print the headings 
					if ($yr > '' && $report != 'combined') { 
						// separator between years ?>                
			<tr><td colspan="<?php echo $wid;?>" style="height: 20px"></td></tr><?php
					}
					$yr = $ary['Year']; 
					// reset cam and ca, if used later.
					$groupcam = '';
					$groupca = '';
					
					// separator between title or year, if year used. ?>
			<tr><td colspan="<?php echo $wid;?>" style="height: 10px"></td></tr><?php
					// only print year if not a combined report. 
					if (!$combined) { ?>
            <tr>
                <td colspan="<?php echo $wid;?>" style="color:rgb(#a00000); height: 25px">
                    <span style="font-size: larger"><b><?php echo $yr;?></b></span>
                </td>
            </tr><?php
					} 
					// first column is spacer ?>
            <tr>
				<th style="width: 10px; height: 20px"></th><?php
					foreach ($ary as $i => $v) {
						if ($i == "Year" || $i == "Client") {
							// don't print at all
						} else {
							if ($i == "Date") { ?>
				<th style="text-align:center; height: 20px"><i>&nbsp;<?php echo $i;?>&nbsp;&nbsp;</i></th><?php
                            
							} elseif ($i == "Billed") {
								if (!$combined) { ?>
				<th style="text-align:center; height: 20px"><i>&nbsp;<?php echo $i;?>&nbsp;&nbsp;</i></th><?php
                                }
                                
                            } elseif ($i == "Description" || $i == "Reference") { ?>
				<th style="text-align:left; height: 20px"><i>&nbsp;<?php echo $i;?>&nbsp;&nbsp;</i></th><?php
												
                            } else { ?>
				<th style="text-align:center; height: 20px"><i>&nbsp;<?php echo $i;?>&nbsp;</i></th><?php	
						
							} // end of these headings are print
						} // end of these headings get printed 
					} // end of headings for ?>
            </tr>
			<tr><td colspan="<?php echo $wid;?>" style="height: 5px"></td></tr><?php 
				} // end of changed Year test
				
				if ($ary["Client"] != $groupcam) {
					if ($camgroups && $groupcam > '') {
						// Print the total line. ?>
            <tr><td colspan="<?php echo $wid;?>" style="border-top:solid 1px; border-color:rgb(#a00000); height: 5px">&nbsp;</td></tr>
			<tr>
				<td>&nbsp;</td>
                <td colspan="<?php echo ($wid - 2);?>" style="text-align:left"><?php
                	echo number_format($camcount) . " Total Adjustments";?>
                </td>
                <td style="text-align:right">&nbsp;<?php echo paren_amount($camtotal); 	?>&nbsp;</td>
            </tr>
			<tr><td colspan="<?php echo $wid;?>" style="height: 25px"></td></tr><?php    
					}  // end of print cam totals.
					
                    if ($camgroups) {
						// print the cam heading. ?>
            <tr>
                <td colspan="<?php echo $wid;?>" style="text-align:left; color:rgb(#a00000); height: 25px">
                	<span style="font-size: larger"><b><?php
                    echo $ary["Client"];?></b></span>
                </td>
            </tr><?php
					} // end of print cam heading
					// reset the registers.
					$groupcam = $ary["Client"]; 
					$camcount 	= 0;
					$camtotal	= 0;
				} // end of changed client
				
				// Increment the CAM totals.
				$camcount++;
				$camtotal	= $camtotal + $ary["Amount"];
				$adicount++;
				$aditotal	= $aditotal + $ary["Amount"];
				 
				// Print the data row. ?>
			<tr style="vertical-align: top">
                <td>&nbsp;</td><?php  // spacer
				foreach ($ary as $i => $v) { 
					if ($i == "Year" || $i == "Client") {
						// don't print at all
					} else { 
				
						if ($i == "Description") { ?>
				<td style="text-align:left; height: 20px">&nbsp;<?php echo SplitLine($v, 48);?>&nbsp;&nbsp;</td><?php
				
						} elseif ($i == "Reference") { ?>
				<td style="text-align:left; height: 20px">&nbsp;<?php echo $v;?>&nbsp;&nbsp;</td><?php
                        
						} elseif ($i == "Date") { ?>
				<td style="text-align:center; height: 20px">&nbsp;<?php echo $v;?>&nbsp;&nbsp;</td><?php
						
						} elseif ($i == "Billed") {
							if (!$combined) { ?>
				<td style="text-align:center; height: 20px">&nbsp;<?php echo $v;?>&nbsp;&nbsp;</td><?php
                            }
                            
                        } else { ?>
				<td style="text-align:right; height: 20px">
                	&nbsp;<?php echo paren_amount($v, false, true);?>&nbsp;
                </td><?php
						}
					} // end of these items get printed */
				} // end of data columns foreach. ?>
			</tr><?php			
			} // end of main foreach 
			
			// PRINT THE CAM TOTALS ?>
            <tr><td colspan="<?php echo $wid;?>" style="border-top:solid 1px; border-color:rgb(#a00000); height: 5px">&nbsp;</td></tr>
			<tr>
				<td>&nbsp;</td>
                <td colspan="<?php echo ($wid - 2);?>" style="text-align:left"><?php
                	echo number_format($camcount) . " Total Adjustments";?>
                </td>
                <td style="text-align:right">&nbsp;<?php echo paren_amount($camtotal); 	?>&nbsp;</td>
            </tr>
			<tr><td colspan="<?php echo $wid;?>" style="height: 25px"></td></tr><?php    
			
			if ($cam == 0) { // print the grandtotals. ?>
			<tr><td colspan="<?php echo $wid;?>" style="height: 25px"></td></tr><?php  
			}
			
		} // end of more than 0 records returned. ?>
        	
            <tr><td colspan="<?php echo $wid;?>" style="height: 40px"></td></tr>
        
        </table><?php
	} // end of no error
} // end of Adjustments

if (($report == 'discounts' || $report == "combined") && $action == "generate") { 
	// WIDTH IS A PROBLEM WITH THIS REPORT.
	
	if ($report == 'combined') {
		$combined = true;
		$combdate = '' . str_pad($combMonth, 2, "0", STR_PAD_LEFT) . $combYear;
		$camgroups = false;
		$w = 16;
	} else {
		$combined = false;
		$combdate = '';
		if ($cam > 0) {
			$camgroups = false;
			$w = 16;
		} else {
			$camgroups = true;
			$w = 18;
		}
	}
	
	$cagroups = false;
	$a = Discounts();
//	if (count($a) == 0) trigger_error("No discounts returned.");

//	echo '<br>Err=' . $err . '<br>';
//	echo print_r($a, true) . '<br>';
	$yr = '';
	$groupcam 	= '';
	$groupca	= '';
	$grandtotal = 0;
	$totalcount = 0;
	$aditotal 	= 0;

	$camcount 	= 0;
	$camupdates	= 0;
	$camnocge	= 0;
	$camreports = 0;
	$cambanks	= 0;
	$caminspect = 0;
	$camrush	= 0;
	$campmtfees = 0;
	$camprint	= 0;
	$camhandle	= 0;
	$camship	= 0;
	$camtax		= 0;
	$camtotal	= 0;
	$camshare	= 0;				
	$adiforcam 	= 0;
	
	$adicount 	= 0;
	$adiupdates	= 0;
	$adinocge	= 0;
	$adireports = 0;
	$adibanks	= 0;
	$adiinspect = 0;
	$adirush	= 0;
	$adipmtfees = 0;
	$adiprint	= 0;
	$adihandle	= 0;
	$adiship	= 0;
	$aditax		= 0;
	$aditotal	= 0;
	$adishare	= 0;				
	
	if ($err == '') { ?> 
		<table class="blue" style="page-break-after:always; border-style: none; border-spacing: 0px; padding: 0px"><?php
		if ($combined) { ?>
            <tr>
                <td colspan="<?php echo $w;?>" style="color:rgb(#a00000); height: 30px; vertical-align: top">
					<b><span style="font-size: larger">Discounts This Period</span></b>
                </td>
            </tr><?php
		} else { ?>
            <tr>
                <td colspan="<?php echo $w;?>" style="color:rgb(#a00000); height: 25px">
					<b><span style="font-size: larger">Discounts<?php
                    if ($ca > 0) echo " for " . $ca_alias;
                    elseif ($cam == 0) echo " - All Clients"; ?></span></b>
                </td>
            </tr>
            <tr>
                <td colspan="<?php echo $w;?>" style="color:rgb(#a00000); height: 20px"><i>&nbsp;&nbsp;<?php
					echo date('M j, Y', strtotime($begDate)) . " - " 
                        . date('M j, Y', strtotime($thruDate));?></i>
                </td>
            </tr><?php
		} // end of combined test 
		
		if (count($a) == 0) { 
			$txt = "There were no discounts given during the selected period."?>
            <tr>
                <td colspan="<?php echo $w;?>" style="color:rgb(#a00000); height: 30px"><i><b><?php 
					echo $txt;?></b></i>
                </td>
            </tr><?php
			
		} else { ?>

 			<tr>
				<td colspan="<?php echo $w;?>" style="color:red; height: 25px"><span style="font-size: smaller">
					&nbsp;&nbsp;Note: Discounts given prior to March 18, 2013 are not available.</span>
				</td>
			</tr>			
           	<tr>
                <td colspan="<?php echo $w;?>" style="color:rgb(#a00000)">&nbsp;
                	<i>Amounts shown are reductions (increases) in revenue.</i>
                </td>
            </tr><?php
		
			foreach($a as $ary) {
				if ($ary['Year'] != $yr) {
					// print the headings 
					if ($yr > '') { 
						// separator between years ?>                
			<tr><td colspan="<?php echo $w;?>" style="height: 20px"></td></tr><?php
					}
					$yr = $ary['Year']; 
					// reset cam and ca, if used later.
					$groupcam = '';
					$groupca = '';
					
					// separator between title or year, if year used. ?>
			<tr><td colspan="<?php echo $w;?>" style="height: 10px"></td></tr><?php
					if (!$combined) { ?>
            <tr>
                <td colspan="<?php echo $w;?>" style="color:rgb(#a00000); height: 25px">
                    <span style="font-size: larger"><b><?php echo $yr;?></b></span>
                </td>
            </tr><?php
					} ?>
            <tr>
				<th style="width: 10px; height: 20px"></th><?php
					foreach ($ary as $i => $v) {
						if ($i == "Year" || $i == "Client" || $i == "ord_id") {
							// don't print at all
						} else {
							if ($i == "Order Number" || $i == "Report Type" || $i == "Reason") { ?>
				<th style="text-align:left; height: 20px"><i>&nbsp;<?php echo $i;?>&nbsp;&nbsp;</i></th><?php
				
							} elseif ($i == "No Cge" || $i == "Date Done") { ?>
				<th style="text-align:center; height: 20px"><i>&nbsp;<?php echo $i;?>&nbsp;</i></th><?php
				
							} elseif ($i == "Total") { ?>
 				<th style="text-align:right; height: 20px"><i>&nbsp;Total&nbsp;&nbsp;</i></th><?php
							
							} elseif ($i == "Client Share" || $i == "ADI Share") {
								if ($camgroups) { ?>
				<th style="text-align:center; height: 20px"><i>&nbsp;<?php echo $i;?>&nbsp;</i></th><?php
								}
								
							} elseif ($i == "Tax") {
								if ($cam_tax_collect == "Y") { ?>
				<th style="text-align:right; height: 20px"><i>&nbsp;<?php echo $i;?>&nbsp;</i></th><?php			
								}
								
                            } else { ?>
				<th style="text-align:center; height: 20px"><i>&nbsp;<?php echo $i;?>&nbsp;</i></th><?php			
							} 
						} // end of these headings get printed 
					} // end of headings for ?>
            </tr>
			<tr><td colspan="<?php echo $w;?>" style="height: 5px"></td></tr><?php 
				} // end of changed Year test
				
				if ($ary["Client"] != $groupcam) {
					if ($camgroups && $groupcam > '') {
						// Print the total line. ?>
            <tr><td colspan="<?php echo $w;?>" style="border-top:solid 1px; border-color:rgb(#a00000); height: 5px"></td></tr>
			<tr>
				<td>&nbsp;</td>
                <td colspan="2" style="text-align:left"><?php
                	echo number_format($camcount) . " Total Adjustments";?>
                </td>
               	<td style="text-align:center">&nbsp;<?php echo number_format($camnocge);?>&nbsp;</td>
                <td colspan="2">No Charged</td>
                <td style="text-align:right">&nbsp;<?php echo paren_amount($camreports);?>&nbsp;</td>
                <td style="text-align:right">&nbsp;<?php echo paren_amount($cambanks); ?>&nbsp;</td>
                <td style="text-align:right">&nbsp;<?php echo paren_amount($caminspect);?>&nbsp;</td>
                <td style="text-align:right">&nbsp;<?php echo paren_amount($camrush); 	?>&nbsp;</td>
                <td style="text-align:right">&nbsp;<?php echo paren_amount($campmtfees);?>&nbsp;</td>
                <td style="text-align:right">&nbsp;<?php echo paren_amount($camprint); ?>&nbsp;</td>
                <td style="text-align:right">&nbsp;<?php echo paren_amount($camhandle);?>&nbsp;</td>
                <td style="text-align:right">&nbsp;<?php echo paren_amount($camship); 	?>&nbsp;</td><?php
							if ($cam_tax_collect == "Y") { ?>
                <td style="text-align:right">&nbsp;<?php echo paren_amount($camtax); 	?>&nbsp;</td><?php
                			} ?>
                <td style="text-align:right">&nbsp;<?php echo paren_amount($camtotal); 	?></td><?php
							if ($camgroups) { ?>
                <td &nbsp; style="text-align:right">&nbsp;&nbsp;<?php echo paren_amount($camshare); ?></td>
                <td &nbsp; style="text-align:right">&nbsp;&nbsp;<?php echo paren_amount($adiforcam); ?></td><?php
							} ?>
            </tr>
			<tr><td colspan="<?php echo $w;?>" style="height: 25px"></td></tr><?php    
					}  // end of print cam totals.
					
                    if ($camgroups) {
						// print the cam heading. ?>
            <tr>
                <td colspan="<?php echo $w;?>" style="text-align:left; color:rgb(#a00000); height: 25px">
                	<span style="font-size: larger"><b><?php echo $ary["Client"];?></b></span>
                </td>
            </tr><?php
					} // end of print cam heading
					// reset the registers.
					$groupcam = $ary["Client"]; 
					$camcount 	= 0;
					$camnocge	= 0;
					$camreports = 0;
					$cambanks	= 0;
					$caminspect = 0;
					$camrush	= 0;
					$campmtfees = 0;
					$camprint	= 0;
					$camhandle	= 0;
					$camship	= 0;
					$camtax		= 0;
					$camtotal	= 0;
					$camshare	= 0;				
					$adiforcam 	= 0;
					$groupca 	= '';
				} // end of changed client
				
				if ($cagroups && $ary["Association"] != $groupca) {
					// Note: we don't show association totals.
					$groupca = $ary["Association"]; ?>
					
            <tr>
                <td colspan="<?php echo $w;?>" style="text-align:left; color:rgb(#a00000); height: 20px">
                	<i><b><?php echo $groupca;?></b></i>
                </td>
            </tr><?php
				} // end of cagroups and changed CA. 
                
				// Increment the CAM totals.
				$camcount++;
				if ($ary["No Cge"] == "Y") $camnocge++;
				$camreports = $camreports + $ary["Report Fees"];
				$cambanks	= $cambanks + $ary["Bank Form"];
				$caminspect = $caminspect + $ary["Inspection"];
				$camrush	= $camrush + $ary["Rush Fees"];
				$campmtfees = $campmtfees + $ary["Pmt Method"];
				$camprint	= $camprint + $ary["Printing"];
				$camhandle	= $camhandle + $ary["Handling"];
				$camship	= $camship + $ary["Shipping"];
				$camtax		= $camtax + $ary["Tax"];
				$camtotal	= $camtotal + $ary["Total"];
				$camshare	= $camshare + $ary["Client Share"];		
				$adiforcam 	= $adiforcam + $ary["ADI Share"];
				
				// Grand totals
				$adicount++;
				if ($ary["No Cge"] == "Y") $adinocge++;
				$adireports = $adireports + $ary["Report Fees"];
				$adibanks	= $adibanks + $ary["Bank Form"];
				$adiinspect = $adiinspect + $ary["Inspection"];
				$adirush	= $adirush + $ary["Rush Fees"];
				$adipmtfees = $adipmtfees + $ary["Pmt Method"];
				$adiprint	= $adiprint + $ary["Printing"];
				$adihandle	= $adihandle + $ary["Handling"];
				$adiship	= $adiship + $ary["Shipping"];
				$aditax		= $aditax + $ary["Tax"];
				$aditotal	= $aditotal + $ary["Total"];
				$adishare	= $adishare + $ary["Client Share"];		
				
				 
				// Print the data row. ?>
			<tr style="vertical-align: top">
                <td>&nbsp;</td><?php
				foreach ($ary as $i => $v) { 
					if ($i == "Year" || $i == "Client" || $i == "ord_id") {
						// don't print at all
					} else { 
					
						if ($i == "Order Number") { ?>
				<td style="text-align:left; height: 20px">&nbsp;<?php
                			if ($combined) {
								echo $v;
							} else {
					?><a href="javascript: ViewOrder('<?php echo $ary["ord_id"];?>')"><?php echo $v;?></a><?php
							} ?>&nbsp;&nbsp;
                </td><?php
				
						} elseif ($i == "Report Type" || $i == "Date Done") { ?>
				<td style="text-align:left; height: 20px">&nbsp;<?php echo $v;?>&nbsp;&nbsp;</td><?php
				
						} elseif ($i == "No Cge") { ?>
				<td style="text-align:center; height: 20px">&nbsp;&nbsp;<?php echo $v;?>&nbsp;&nbsp;</td><?php
				
						} elseif ($i == "Reason") { ?>
				<td style="text-align:left; height: 20px">&nbsp;<?php echo SplitLine($v, 36);?>&nbsp;&nbsp;</td><?php
				
						} elseif ($i == "Client Share" || $i == "ADI Share") {
							if ($camgroups) { ?>
				<td style="text-align:right; height: 20px">
                	&nbsp;<?php echo paren_amount($v, false, true);?>&nbsp;</td><?php
							}
							
						} elseif ($i == "Tax") {
							if ($cam_tax_collect == "Y") { ?>
				<td style="text-align:right; height: 20px">
                	&nbsp;<?php echo paren_amount($v, false, true);?>&nbsp;
                </td><?php			
							}
							
						} elseif ($i == "Total") { ?>
				<td style="text-align:right; height: 20px">
                	&nbsp;<?php echo paren_amount($v, false, false);?>&nbsp;
                </td><?php 
				  
                        } else { ?>
				<td style="text-align:right; height: 20px">
                	&nbsp;<?php echo paren_amount($v, false, true);?>&nbsp;
                </td><?php
						}
					} // end of these items get printed */
				} // end of data columns foreach. ?>
			</tr><?php			
			} // end of main foreach 
			
			// PRINT THE CAM TOTALS ?>
            <tr><td colspan="<?php echo $w;?>" style="border-top:solid 1px; border-color:rgb(#a00000); height: 5px"></td></tr>
			<tr>
 				<td>&nbsp;</td>
                <td colspan="2" style="text-align:left"><?php
                	echo number_format($camcount) . " Total Adjustments";?>
                </td>
               	<td style="text-align:center">&nbsp;<?php echo number_format($camnocge);?>&nbsp;</td>
                <td colspan="2">No Charged</td>
                <td style="text-align:right">&nbsp;<?php echo paren_amount($camreports);?>&nbsp;</td>
                <td style="text-align:right">&nbsp;<?php echo paren_amount($cambanks); ?>&nbsp;</td>
                <td style="text-align:right">&nbsp;<?php echo paren_amount($caminspect);?>&nbsp;</td>
                <td style="text-align:right">&nbsp;<?php echo paren_amount($camrush); 	?>&nbsp;</td>
                <td style="text-align:right">&nbsp;<?php echo paren_amount($campmtfees);?>&nbsp;</td>
                <td style="text-align:right">&nbsp;<?php echo paren_amount($camprint); ?>&nbsp;</td>
                <td style="text-align:right">&nbsp;<?php echo paren_amount($camhandle);?>&nbsp;</td>
                <td style="text-align:right">&nbsp;<?php echo paren_amount($camship); 	?>&nbsp;</td><?php
							if ($cam_tax_collect == "Y") { ?>
                <td style="text-align:right">&nbsp;<?php echo paren_amount($camtax); 	?>&nbsp;</td><?php
                			} ?>
                <td style="text-align:right">&nbsp;<?php echo paren_amount($camtotal); 	?></td><?php
							if ($camgroups) { ?>
                <td &nbsp; style="text-align:right">&nbsp;&nbsp;<?php echo paren_amount($camshare); ?></td>
                <td &nbsp; style="text-align:right">&nbsp;&nbsp;<?php echo paren_amount($adiforcam); ?></td><?php
							} ?>
            </tr><?php
			
			if ($cam == 0) { // print the grandtotals. ?>
			<tr><td colspan="<?php echo $w;?>" style="height: 25px"></td></tr><?php  
			}
			
		} // end of more than 0 records returned. ?>
        	<tr class="noPrint"><td colspan="<?php echo $w;?>" style="height: 40px"></td></tr>
        </table><?php
	} // end of no error
} // end of Adjustments

if (($report == 'activity') && $action == 'generate') {
	$a = ActivityRate();
	$yr = '';
	$groupname = '';
//	echo '<br>Err=' . $err . '<br>';
//	echo print_r($a, true) . '<br>';
	if ($err == '') { ?> 
			<table class="blue" style="border-style: none; border-spacing: 0px; padding: 0px">
            	<tr>
                	<td colspan="17" style="color:rgb(#a00000); height: 30px; vertical-align: top">
                    	<b><span style="font-size: larger">Annualized Activity Rate<?php
						if ($cam == 0) echo " - All Clients";
						elseif ($ca > 0) echo " for " . $ca_alias; 
						elseif ($report != 'combined') echo ' for All Associations';?></span></b>
                    </td>
                </tr><?php
		if ($report != "combined") { ?>
                <tr>
                	<td colspan="17" style="color:rgb(#a00000); vertical-align: top"><i>
						&nbsp;&nbsp;For period of&nbsp;<?php
						echo date('M j, Y', strtotime($begDate)) . " - " 
							. date('M j, Y', strtotime($thruDate)); ?></i>
                    </td>
                </tr><?php
		}

		foreach($a as $ary) {
			if ($ary['Year'] != $yr) {
				// print the headings
				if ($yr > '') { ?>
                <tr><td colspan="17" style="height: 25px"></td></tr><?php
				}
				$yr = $ary['Year']; ?>
                <tr><td colspan="17" style="height: 15px"></td></tr>
                <tr>
                    <td colspan="17" style="color:rgb(#a00000); height: 25px">
                        <span style="font-size: larger"><b><?php echo $yr;?></b></span>
                    </td>
                </tr>
                <tr><?php
                    foreach ($ary as $i => $v) {
						if ($i == "Group Heading" || $i == "Year") {
							// don't print at all
						} else {
							if ($i == "Item Name") { ?>
                    <th style="text-align:left; height: 20px"><i>&nbsp;Description&nbsp;</i><?php 
							} elseif ($i == "System Average") { ?>
                    <th style="text-align:center; height: 20px"><i>&nbsp;&nbsp;System&nbsp;&nbsp;</i><?php
							} elseif ($i == "Pct" || $i == "Total") { ?>
                    <th style="text-align:right; height: 20px"><i>&nbsp;&nbsp;<?php
								if ($i == "Pct") echo "Pct/Avg&nbsp;"; 
								else echo $i;?>&nbsp;</i><?php
							} else { ?>
                    <th style="text-align:right; width: 50px; height: 20px"><i>&nbsp;&nbsp;<?php
					echo $i;?>&nbsp;</i><?php			
							} ?>
                    </th><?php
                        } // end of Group Heading/Year test 
                    } // end of headings for ?>
                </tr><?php
                } // end of print headings if ?>
 
				<tr><?php
               
                // Print the data row only if the total for the year > zero. 
				foreach($ary as $i => $d) { 
					// don't print the "Year" column.
					if ($i != "Year" && $i != "Group Heading") { ?>
					<td style="height: 18px; <?php
						if ($i != "Item Name") echo ' text-align: right';?>"><?php
						
						if ($i == "Item Name") {
							echo $d . "&nbsp;&nbsp;";
						} elseif ($i == "Pct") {
							if (!is_numeric($d)) $d = floatval($d);
							echo '&nbsp;&nbsp;' . number_format($d, 1);
							if ($ary['Item Name'] == "Resales") echo '&nbsp;&nbsp;';
							else echo '%&nbsp;';
						 } elseif ($i == "System Average") {
							if (!is_numeric($d)) $d = floatval($d);
							echo '&nbsp;&nbsp;' . number_format($d, 1);
							if ($ary['Item Name'] == "Resales") echo '&nbsp;&nbsp;';
							else echo '%&nbsp;';
						} elseif ($i == "Total") {
							if ($ary['Item Name'] == "Annualized Rate") {
								echo '--&nbsp;';
							} else {
								if (!is_numeric($d)) $d = intval($d);
								echo '&nbsp;&nbsp;' . number_format($d);
							}
						} elseif ($d == "--") {
							echo '--&nbsp;&nbsp;';
						} elseif ($ary['Item Name'] == "Annualized Rate") {
							echo '&nbsp;&nbsp;' . number_format($d, 1) . '%&nbsp;';
						} else {
							echo '&nbsp;&nbsp;' . number_format($d) . '&nbsp;';
						} ?>
					</td><?php
					} // end of not year or group 
				} // end of cell foreach ?>
                </tr><?php
		} // end of main foreach ?>
        
				<tr class="noPrint"><td colspan="17" style="height: 40px"></td></tr>
			</table><?php
	} // end of no errors
} // end of activity

if (($report == 'stats' || $report == 'combined') && $action == "generate") {
	
// This one, only, is done in separate passes for each year.  Each one has a page break.
	$y1 = date('Y', strtotime($begDate));
	$y2 = date('Y', strtotime($thruDate));
	for ($y3 = $y2; $y3 >= $y1; $y3--) {
		$a = array();
		$a1 = ActivityRate($y3);
		$a2 = Stats($y3);
		$a = array_merge($a1, $a2);
		$yr = '';
		$groupname = '';
	//	echo '<br>Err=' . $err . '<br>';
	//	echo print_r($a, true) . '<br>';
		
		if ($err == '') { ?> 
				<table class="blue" style="page-break-after:always; border-style: none; border-spacing: 0px; padding: 0px">
				<tr class="printOnly">
                	<td colspan="15" style="color:rgb(#a00000); height: 45px; vertical-align: top">
                    	<span style="font-size: 100%"><b><?php echo $cam_name;?></b></span>
                    </td>
                </tr>
					<tr>
						<td colspan="17" style="color:rgb(#a00000); height: 30px; vertical-align: top">
							<b><span style="font-size: larger">Production Statistics<?php
						if ($cam == 0) echo " - All Clients";
						elseif ($ca > 0) echo " for " . $ca_alias; 
						elseif ($report != 'combined') echo ' for All Associations';?></span></b>
						</td>
 	               </tr><?php
			if ($report != "combined") { ?>
                   <tr>
                        <td colspan="17" style="color:rgb(#a00000); height: 25px"><i>
                            &nbsp;&nbsp;For period of&nbsp;<?php
                            echo date('M j, Y', strtotime($begDate)) . " - " 
                                . date('M j, Y', strtotime($thruDate)); ?></i>
                        </td>
                   </tr><?php
			}
	
			foreach($a as $ary) {
				if ($ary['Year'] != $yr) {
					// print the headings
					if ($yr > '') { ?>
					<tr><td colspan="17" style="height: 25px"></td></tr><?php
					}
					$yr = $ary['Year']; ?>
					<tr>
						<td colspan="17" style="color:rgb(#a00000); height: 25px">
							<span style="font-size: larger"><b><?php echo $yr;?></b></span>
						</td>
					</tr>
					<tr><?php
						foreach ($ary as $i => $v) {
							if ($i == "Year") {
								// ignore it.
							} else {
								if ($i == "Group Heading" || $i == "Item Name") { ?>
						<th style="width: 75px; height: 20px">&nbsp;<?php
								} elseif ($i == "Total") { ?>
						<th style="text-align:right; width: 75px; height: 20px"><i>&nbsp;Total&nbsp;&nbsp;</i><?php
								} elseif ($i == "Pct") { ?>
						<th style="text-align:right; width: 75px; height: 20px"><i>&nbsp;Client&nbsp;&nbsp;
                        	<br>Pct/Avg&nbsp;&nbsp;</i><?php
								} elseif ($i == "System Average") { ?>
						<th style="text-align:right; width: 75px; height: 20px"><i>&nbsp;System&nbsp;&nbsp;
                        	<br>Pct/Avg&nbsp;&nbsp;</i><?php
								} else { ?>
						<th style="text-align:right; width: 60px; height: 20px"><i>&nbsp;<?php echo $i;?>&nbsp;&nbsp;</i><?php
								} ?>
						</th><?php
							} // end of not "Year"
						} // end of headings for ?>
					</tr><?php
					} // end of print headings if 
	 
						// Test for change to group heading.
					if ($ary["Group Heading"] != $groupname) { ?>
					<tr>
						<td colspan="17" style="color:rgb(#a00000); height: 25px; vertical-align: bottom; text-align: left"><b><i><?php
							echo $ary['Group Heading']; ?></i></b>
						</td>
					</tr>
					<tr><td colspan="17" style="height: 3px"></td></tr><?php
						$groupname = $ary['Group Heading'];
					}
				   
					// Print the data row only if the total for the year > zero. (Always print Annualized Rate.)
					$val = $ary['Total'];
					if ($ary['Item Name'] != "Annualized Rate" && ($val == "--" || $val == 0)) { 
						// Skip the line
					
					} else { ?>
					<tr><?php // <td style="width: 10px">&nbsp;</td><?php  // indentation replaces Group
						// No grand totals used.
						// If Pct, format with 1 decimal place and add % sign.
						// If not first 2, align right.
						foreach($ary as $i => $d) { 
					
							// don't print the "Year" column.
							if ($i != "Year" && $i != "Group Heading") { ?>
						<td <?php
								if ($i == "Item Name") echo 'colspan="2" style="height:18px"';
								else echo 'style="text-align:right; height:18px"';?>>
								<?php
								
								if ($i == "Item Name") {
									echo $d . "&nbsp;&nbsp;";
								} elseif ($i == "Pct") {
									if (!is_numeric($d)) $d = floatval($d);
									echo '&nbsp;&nbsp;' . number_format($d, 1);
									if ($ary['Item Name'] == "Resales") echo '&nbsp;&nbsp;';
									else echo '%&nbsp;';
								} elseif ($i == "System Average") {
									if (!is_numeric($d)) $d = floatval($d);
									echo '&nbsp;&nbsp;' . number_format($d, 1);
									if ($ary['Item Name'] == "Resales") echo '&nbsp;&nbsp;';
									else echo '%&nbsp;';
								} elseif ($i == "Total") {
									if ($ary['Item Name'] == "Annualized Rate") {
										echo '--&nbsp;';
									} else {
										if (!is_numeric($d)) $d = intval($d);
										echo '&nbsp;&nbsp;' . number_format($d);
									}
								} elseif ($d == "--") {
									echo '--&nbsp;&nbsp;';
								} elseif ($ary['Item Name'] == "Annualized Rate") {
									echo '&nbsp;&nbsp;' . number_format($d, 1) . '%&nbsp;';
								} else {
									echo '&nbsp;&nbsp;' . number_format($d) . '&nbsp;&nbsp;';
								} ?>
						</td><?php
							} // end of not year or group 
						} // end of cell foreach ?>
					</tr><?php
				} // end of 0 line total.
			} // end of main foreach ?>
            	
					<tr class="noPrint"><td colspan="17" style="height: 30px"></td></tr>
				</table><?php
		} // end of no errors
	} // end of year for
} // end of stats

if (($report == 'times' || $report == "combined") && $action == "generate") {
	$a = ProcessingTimes();
//	if (count($a) == 0) trigger_error("No processing times returned.");

	$yr = '';
	$groupname = '';

//	echo '<br>Err=' . $err . '<br>';
//	echo print_r($a, true) . '<br>';
	
	if ($err == '') { ?> 
			<table class="blue" style="border-style: none; border-spacing: 0px; padding: 0px">
				<tr class="printOnly">
                	<td colspan="15" style="color:rgb(#a00000); height: 45px; vertical-align: top">
                    	<span style="font-size: 100%"><b><?php echo $cam_name;?></b></span>
                    </td>
                </tr>
            	<tr>
                	<td colspan="15" style="color:rgb(#a00000); height: 30px; vertical-align: top">
                    	<b><span style="font-size: larger">Processing Times<?php
						if ($cam == 0) echo " - All Clients";
						elseif ($ca > 0) echo " for " . $ca_alias; 
						elseif ($report != 'combined') echo ' for All Associations';?></span></b>
                    </td>
                </tr><?php
		if ($report != "combined") { ?>
                <tr>
                	<td colspan="15" style="color:rgb(#a00000); height: 25px"><i>
						&nbsp;&nbsp;For period of&nbsp;<?php
						echo date('M j, Y', strtotime($begDate)) . " - " 
							. date('M j, Y', strtotime($thruDate)); ?></i>
                    </td>
                </tr><?php
		}
		
		foreach($a as $ary) {
			if ($ary['Year'] != $yr) {
				// print the year and headings.
				if ($yr > '') { ?>
                <tr><td colspan="15" style="height: 15px"></td></tr><?php
				}
				$yr = $ary['Year']; ?>
                <tr>
                    <td colspan="15" style="color:rgb(#a00000); height: 25px">
                        <span style="font-size: larger"><b><?php echo $yr;?></b></span>
                    </td>
                </tr>
                <tr><?php
				foreach ($ary as $i => $v) { 
					if ($i != "Year") { ?>
				<th style="<?php
						if ($i == "Time Reported") echo 'text-align:left; ';
						else echo 'text-align:right; ';
						?>height:20px"><i>&nbsp;<?php 
						echo $i;?>&nbsp;&nbsp;</i>
				</th><?php
					} // end of not "Year"
				} // end of headings for ?>
                </tr><?php
            } // end of print headings if
			
			// print the data line ?>
                <tr><?php
			foreach($ary as $i => $d) { 
				// Set font color for client average.
				$cAvg = $ary["Client Average"];
				$sAvg = $ary["System Average"];
				if ($cAvg > $sAvg * 1.2) $fc = "red";
				elseif ($cAvg < $sAvg * 0.9) $fc = "#66CC00";
				else $fc = "black";
				
				// don't print the "Year" column.
				if ($i != "Year") { ?>
				<td style="height: 18px; <?php
						if ($i == "Time Reported") echo ' text-align: left';
						else echo ' text-align: right';?>"><?php
						
						if ($i == "Time Reported") {
							if ($d == "Days to Payment") $d .= "*";
							echo $d . "&nbsp;&nbsp;";
						} elseif ($d == "--") {
							echo '--&nbsp;&nbsp;';
						} elseif ($d == "n/a") {
							echo 'n/a&nbsp;&nbsp;';
						} elseif ($i == "Client Average") {
							echo '<span style="color: ' . $fc . '">';
							if ($fc != "black") echo '<b>';
							echo '&nbsp;&nbsp;' . number_format(round($d, 1), 1) . '&nbsp;&nbsp;';
							if ($fc != "black") echo '</b>';
							echo '</span>';
						} else {
							echo '&nbsp;&nbsp;' . number_format(round($d, 1), 1) . '&nbsp;&nbsp;';							
						} ?>
				</td><?php
				} // end of not year element 
			} // end of cell foreach ?>
                </tr><?php
		} // end of main foreach ?>
        		
                <tr><td colspan="15" style="height: 10px"></td></tr>
                <tr><td colspan="15">
                    <span style="font-size: 100%; color: red"><b>Red</b></span>
                    <span style="font-size: 100%"> indicates performance at least 20% worse than national average.</span>&nbsp;&nbsp;
                    <span style="font-size: 100%; color: #66CC00"><b>Green</b></span>
                    <span style="font-size: 100%"> indicates performance at least 10% better than national average.</span><br><br>
                    <span style="font-size: 100%">* Days to Payment does not include orders paid when entered or cancelled orders.  An average higher than the System Average may be a result<br>of requiring payment at closing.</span>
                </td></tr>
        
			</table>
			<br><br><?php
	} // end of no errors
}

// close the main table ?>
        </td>
    </tr>
</table>    
   
<table class="noPrint" style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
	<tr>
        <td style="width: 50%; height: 50px; vertical-align: bottom">
            <a href="#top">Top of Page</a>
        </td>
        <td style="width: 50%; height: 50px; vertical-align: bottom; text-align: right">
            <a href="javascript: SubmitIt('cancelled')">Main Menu&nbsp;</a>
        </td>
    </tr>
</table>

<script type="text/javascript">
//	document.getElementById('action').value = '';
	ChangedPeriod('loading');
	
</script>

<?php
	if ($err > '') { 
		$err = '<br>' . $err . '<br><br>';
		$lnk = "'adiMain.php'";
		$txt = "Main Menu";
		$err .= '<a href="javascript: window.location.replace(' . $lnk . ')">' . $txt . '</a>';
		die($err);
	} 
?>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
