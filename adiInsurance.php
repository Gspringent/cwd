<?php
include_once("adiInclude.php");
SessionSet(false, "adiInsurance.php");

/*
	Presents page with spreadsheet-type grid that allows editing of individual items
	directly on the page.  Only available to clients that enter insurance details.
	
	2023-04-03
		Changed "Main" link to "Back".
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2017-08-15
		Added existing field ca_ins_workers_comp and new field ca_ins_workers_comp_premium
		 to spreadsheet.
	2017-08-02
		Added SessionSet(), verified/fixed all window.location.replace.
	2017-05-26
		Modified for new paths/files from DHTMLX.
	2017-03-22
		PHP 7 changes reviewed.
	2015-09-10
		Updated mysql_ functions.
	2015-08-12
		Added logic to support new field ca_assistant2.
	2015-06-20
		Cleaned up some CSS errors.
		Added session_write_close before HTML.
		
	2015-03-06 00:03:39
		Processed by HTML_to_CSS.
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("Insurance Info: Restricted access.");

// Navigation
PagePut("adiInsurance.php");

// Initialize
$action		= NullPost('action', '');
$lnk 		= '';
$err 		= '';
$msg 		= '';
$sql   		= '';
$join  		= '';
$where 		= '';
$totalrecs 	= 0;
$update_ca 	= NullPost('update_ca', 0);
$update_value = '';

if (isset($_GET['fltr'])) $filter = $_GET['fltr'];
else $filter = NullPost('filter');

$ut 		= $_SESSION['sn_user_type'];
$un			= $_SESSION['sn_user_id'];

$cam 		= $_SESSION['sn_client'];
$cam_code	= '';
$camname	= '';

if ($ut != "System Admin" && $ut != "Client Admin" && $ut != "Manager" 
	&& $ut != "Assistant" && $ut != "Insurance Agent" && $ut != "Principal") {
	die("You are not allowed to view this page.");
}

//if (!$cam > 0) $err = "Please select a client, then come back to this page.";

if ($action == "gotoIns" && $update_ca > 0) {
	$_SESSION['sn_assn'] = $update_ca;
	header("location: adiCA7.php");
} else {
	$_SESSION['sn_assn'] = 0;
}

// SET THIS VALUE TRUE/FALSE IF USER CAN UPDATE INFO ON THIS PAGE.
if ($ut == "System Admin") $can_change = true;
else $can_change = false;

if ($action == "cancel") {
	$lnk = PagePop();
	$action = "goto";
		
} elseif ($action == "back") {
	$lnk = PagePop();
	header("location: ". $lnk);	
}
	
$conn = ConnectDB();

if ($err == '' && $action == '') {
	// Get total number of records in set.
	
	// Build the SQL statement.	
	$sql = 'SELECT COUNT(*) FROM ca7'
		 . ' INNER JOIN ca1 ON ca7.ca_id = ca1.ca_id'
		 . ' LEFT JOIN users ON ca1.ca_manager = users.user_id ';
	
	// Build WHERE statement.
	$where = addWhere('ca1.ca_active = "Y"', $where);
	$where = addWhere('(ca_ins_reporting IS NULL OR ca_ins_reporting = "I")', $where);

	if ($cam > 0) {
		$where = addWhere("ca7.ca_cam = " . $cam, $where);
	}
	if ($ut == "Manager") { 	
		$where = addWhere('( ca_manager = 0 OR ca_manager = ' . $un 
			. ' OR ca_assistant = ' . $un . ' OR ca_assistant2 = ' . $un . ' )', $where);
	}
	if ($ut == "Assistant") {
		$where = addWhere('(ca_assistant = 0 OR ca_assistant = ' . $un 
			. ' OR ca_assistant2 = ' . $un . ')', $where) ;
	}
	if ($ut == "Insurance Agent") {
		$where = addWhere('ca_ins_agent_user_id = ' . $un, $where);
	}	
	if ($filter == "Expired") {
		$where = addWhere('ca_ins_prop = "Y" AND '
			.	'ca_ins_prop_expires IS NOT NULL AND '
			.	'ca_ins_prop_expires < NOW()', $where);
	}
	if ($filter == "Expiring") {
		$where = addWhere('ca_ins_prop = "Y" AND '
			.	'ca_ins_prop_expires IS NOT NULL AND '
			.	'ca_ins_prop_expires > NOW() AND '
			.	'ca_ins_prop_expires < NOW() + INTERVAL 1 MONTH', $where);
	}

	$sql .= $where;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = mysqli_error($conn);
		$err = "Could not retrieve insurance info record count.  Please try again later.<br>" 
		. "If the problem persists, contact Tech Support with this message:<br>&nbsp;&nbsp;" 
		. $txt . '<br>' . $sql;
	} else {
		// Get the data.
		$row = mysqli_fetch_row($qry);
		$totalrecs = $row[0];
		mysqli_free_result($qry);
	}
} 
	
if ($err == '' && $action == '') {
	$sql = 'SELECT cam_name AS camname, cam_code FROM cam WHERE cam_id = ' . $cam;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to retrieve client information.  Please advise Tech Support.";
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No client information returned.  Please advise Tech Support.";
		mysqli_free_result($qry);
		$camname = '';
		$cam_code = '';
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		$camname = HTMLPrep($camname);
		mysqli_free_result($qry);
	}	
}

mysqli_close($conn);

// heading, width, alignment, type, sorting, field name, update
// load elements in display order
$colsAry = array();
$colsAry[] = array("ResaleDocPro ID",			 	 60, "right",	"ro",	"int",	"ca_id", false);
if ($can_change) {
	$colsAry[] = array("Edit",			 	 45, "center",	"ro",	"str",	"link", false);
} else {
	$colsAry[] = array("View",			 	 45, "center",	"ro",	"str",	"link", false);
}
$colsAry[] = array($cam_code . " ID",	 60, "center", 	"ro", 	"int", 	"ca_clients_id", false);
$colsAry[] = array("Association Name", 	200, "left", 	"ro", 	"str", 	"alias", false);
$colsAry[] = array("Manager", 			100, "left", 	"ro", 	"str",	"manager", false);
$colsAry[] = array("Prop", 				 50, "center", 	"ro", 	"str",	"ca_ins_prop", true);
$colsAry[] = array("Prop Expires", 		 85, "right",	"ed",	"date",	"ca_ins_prop_expires", true);
$colsAry[] = array("Limit Type",		 50, "center", 	"ed", 	"str",  "ca_ins_prop_replacement", true);
$colsAry[] = array("Prop Limit",		 80, "right",	"edn",	"int",	"ca_ins_prop_limit", true);
$colsAry[] = array("Prop Ded",			 75, "right",	"edn",	"int",	"ca_ins_prop_ded", true);
$colsAry[] = array("Prop Prem",			 80, "right",	"edn", 	"int",	"ca_ins_prop_premium", true);
$colsAry[] = array("Fin Cge",			 65, "right",	"edn",	"int",	"ca_ins_prop_fincge", true);
$colsAry[] = array("Property Carrier",	200, "left",	"ed",	"str",	"ca_ins_prop_carrier", true);
$colsAry[] = array("EQ",				 50, "center",	"ro",	"str",	"ca_ins_earthquake", true);
$colsAry[] = array("Fld",				 50, "center",	"ro",	"str",	"ca_ins_flood_policy", true);
$colsAry[] = array("Umb",				 50, "center",	"ro",	"str",	"ca_ins_umbrella", true);
$colsAry[] = array("Umb Limit",			 80, "right",	"edn",	"int",	"ca_ins_umbrella_limit", true);
$colsAry[] = array("Umb D&O",			 80, "center",	"ed",	"str",	"ca_ins_umbrella_extend", true);
$colsAry[] = array("Fid",				 40, "center",	"ro",	"str",	"ca_ins_fidelity", true);
$colsAry[] = array("Fid Limit",			 80, "right",	"edn",	"int",	"ca_ins_fidelity_limit", true);
$colsAry[] = array("Fid Prem",			 80, "right",	"edn",	"int",	"ca_ins_fidelity_premium", true);
$colsAry[] = array("Fidelity Carrier",	200, "left",	"ed",	"str",	"ca_ins_fidelity_carrier", true);
$colsAry[] = array("Fid CAM Named",		120, "center",	"ed",	"str",	"ca_ins_fidelity_cam_named", true);
$colsAry[] = array("D&O",				 50, "center",	"ro",	"str",	"ca_ins_directors", true);
$colsAry[] = array("D&O CAM Named",		120, "center",	"ed",	"str",	"ca_ins_directors_cam_named", true);
$colsAry[] = array("Comp",				 50, "center",	"ro",	"str",	"ca_ins_workers_comp", true);
$colsAry[] = array("Comp Prem",			100, "right",	"edn",	"int",	"ca_ins_workers_comp_premium", true);
$colsAry[] = array("Insurance Agent",	175, "left",	"ed",	"str",	"ca_ins_agency_contact", true);
$colsAry[] = array("Telephone",			100, "left",	"ed",	"str",	"ca_ins_agency_phone", true);
$colsAry[] = array("Fax",				100, "left",	"ed",	"str",	"ca_ins_agency_fax", true);
$colsAry[] = array("Email",				175, "left",	"ed",	"str",	"ca_ins_agency_email", true);

// initialize output
$gridheaders	= "";
$gridwidths 	= "";
$gridaligns 	= "";
$gridtypes 		= "";
$gridsorts 		= "";
$gridfields 	= "";
$gridupdate		= "";

// load strings
foreach ($colsAry as $ary) {
	$gridheaders	.= ',<b>' . $ary[0] . '</b>';
	$gridwidths  	.= ',' . $ary[1];
	$gridaligns 	.= ',' . $ary[2];
	$gridtypes		.= ',' . $ary[3];
	$gridsorts		.= ',' . $ary[4];
	$gridfields		.= ','  . $ary[5];
	if ($ary[6] === true) $gridupdate .= ',' . $ary[5];
}

// remove leading commas and add beginning and ending quotes
$gridheaders	= '"' . substr($gridheaders, 1) . '"';
$gridwidths		= '"' . substr($gridwidths, 1) . '"';
$gridaligns 	= '"' . substr($gridaligns, 1) . '"';
$gridtypes 		= '"' . substr($gridtypes, 1) . '"';
$gridsorts 		= '"' . substr($gridsorts, 1) . '"';

$qryfields		= substr($gridfields, 1);
$qryfields		= str_replace(",", ", ", $qryfields);
$gridfields		= '"' . substr($gridfields, 1) . '"';

$gridupdate		= substr($gridupdate, 1);
$gridupdate		= str_replace(",", ", ", $gridupdate);

//echo $gridupdate;

// set the session vars for grid data connector.
$_SESSION['gridFields'] = $qryfields;
$_SESSION['gridUpdate'] = $gridupdate;		
$_SESSION['gridTable'] = "ca7";
$_SESSION['gridIndex'] = "ca7.ca_id";

// Changed to use SQL for update var.
$tx = "UPDATE ca7 SET "
	. "ca_ins_prop_expires = '{ca_ins_prop_expires}', "
	. 'ca_ins_prop_replacement = UCASE(SUBSTR("{ca_ins_prop_replacement}", 1, 1)), '
	. 'ca_ins_prop_limit = "{ca_ins_prop_limit}", '
	. 'ca_ins_prop_ded = "{ca_ins_prop_ded}", '
	. 'ca_ins_prop_premium = "{ca_ins_prop_premium}", '
	. 'ca_ins_prop_fincge = "{ca_ins_prop_fincge}", '
	. 'ca_ins_umbrella_limit = "{ca_ins_umbrella_limit}", '
	. 'ca_ins_umbrella_extend = UCASE(SUBSTR("{ca_ins_umbrella_extend}", 1, 1)), '
	. 'ca_ins_fidelity_limit = "{ca_ins_fidelity_limit}", '
	. 'ca_ins_fidelity_premium = "{ca_ins_fidelity_premium}", '
	. 'ca_ins_fidelity_carrier = "{ca_ins_fidelity_carrier}", '
	. 'ca_ins_fidelity_cam_named = UCASE(SUBSTR("{ca_ins_fidelity_cam_named}", 1, 1)), '
	. 'ca_ins_directors_cam_named = UCASE(SUBSTR("{ca_ins_directors_cam_named}", 1, 1)), '
	. 'ca_ins_prop_carrier = "{ca_ins_prop_carrier}", '
	. 'ca_ins_workers_comp = UCASE(SUBSTR("{ca_ins_workers_comp}", 1, 1)), '
	. 'ca_ins_workers_comp_premium = "{ca_ins_workers_comp_premium}", '
	. 'ca_ins_agency_contact = "{ca_ins_agency_contact}", '
	. 'ca_ins_agency_phone = "{ca_ins_agency_phone}", '
	. 'ca_ins_agency_fax = "{ca_ins_agency_fax}", '
	. 'ca_ins_agency_email = LCASE("{ca_ins_agency_email}") '
	. 'WHERE ca_id = "{ca_id}"';

$_SESSION['gridUpdate'] = $tx;
	
//echo 'Fields for Grid: ' . $_SESSION['gridFields'] . '<br><br>';
//echo 'Update: ' . $_SESSION['gridUpdate'] . '<br><br>';

// DO NOT CHANGE ORDER OF FIELDS - CAUSES BLANK SCREEN.
$_SESSION['gridSQL'] = '' 
	. 'SELECT ca7.*, '
	. '"" AS link, '
	. 'IF(ISNULL(users.user_last), "(not assigned)",'
	. ' CONCAT(users.user_last, ", ",' 
	. '  IF(users.user_first > "", CONCAT(LEFT(users.user_first, 1), "."), ""),'
	. '  IF(users.user_middle > "", CONCAT(LEFT(users.user_middle, 1), "."), "")'
	. ')) AS manager, '
	. 'ca_clients_id, '
	. 'ca_alias AS alias '
	. 'FROM ca7 '
	. 'INNER JOIN ca1 ON ca7.ca_id = ca1.ca_id '
	. 'LEFT JOIN users ON ca1.ca_manager = users.user_id '
	. $where
	. ' ORDER BY ca_alias ASC';	

//echo $_SESSION['gridSQL'];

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
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">

<title>Insurance Info</title>

<link rel="STYLESHEET" type="text/css" href="DHTMLX/dhtmlxgrid/skins/skyblue/dhtmlxgrid.css">

<script src="adiInclude.js"></script>

<script src="DHTMLX/dhtmlxGrid/sources/dhtmlxCommon/codebase/dhtmlxcommon.js"></script>

<script src="DHTMLX/dhtmlxGrid/sources/dhtmlxGrid/codebase/dhtmlxgrid.js"></script>
<!-- also in DHTMLX/dhtmlxGrid/codebase/ -->

<!-- 
NOT FOUND IN NEW FILES.  Commented out to see if it will work without it.
<script src="codebase/dhtmlxgridcell.js"></script>
-->

<script src="DHTMLX/dhtmlxGrid/sources/dhtmlxGrid/codebase/ext/dhtmlxgrid_splt.js"></script>

<script src="DHTMLX/dhtmlxGrid/sources/dhtmlxCommon/codebase/dhtmlxdataprocessor.js"></script>

<script src="DHTMLX/dhtmlxGrid/sources/dhtmlxCommon/codebase/connector.js"></script>

<script type="text/javascript">

var msg = "<?php echo $msg;?>";
if (msg > '') alert(msg);

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
if (actn == "goto") {
	window.location.replace(lnk);
}

function GoTo7(ca)
{
	if (ca == undefined || !(ca > '')) {
		alert("No ca_id passed.");
		return;
	}
	document.getElementById('update_ca').value = ca;
	SubmitIt('gotoIns');
}

function SubmitIt(actn)
{
//	EnableAllControls(document.adiInsurance);
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;	
	document.adiInsurance.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
div.gridbox table.obj tr.rowselected td {
	background-color:#6CF !important;
}
</style>

</head>
<body>
<div class="container"> 

<!--
div.gridbox table.obj tr.rowselected td{
	background-color:#e1e0d7 !important;
-->
<form name="adiInsurance" action="adiInsurance.php" method="post">

<?php 
	if ($filter == "Expiring") 		$txt = "Expiring Property Insurance";
	elseif ($filter == "Expired")	$txt = "Expired Property Insurance";
	else $txt = "Insurance Information";
	PageHeader($txt, "Y");
	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));		
		$err .= '<br><br>'
			. '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
		die($err);
	} 
?>

<a id="top"></a>
<input type="hidden" name="action" 		id="action" 	value="<?php echo $action;?>" />
<input type="hidden" name="update_ca" 	id="update_ca" 	value="" />
<input type="hidden" name="filter" 		id="filter" 	value="<?php echo $filter;?>" />

<table style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
	<tr><td colspan="3" style="height: 5px"></td></tr>
    <tr>
        <td style="vertical-align:top; color:rgb(#a00000); font-size:24px; font-weight:bold">
            <?php if ($camname > '') echo $camname; 
			else echo "Associations Reporting Insurance";?>
        </td>
        <td style="vertical-align: top">
        	<table style="float:right; margin-right:5px">
                <tr><td style="height: 20px; vertical-align: top; text-align: left"><a href="javascript: SubmitIt('back')">Back</a></td></tr>
                <tr><td style="vertical-align: top; text-align: left"><a href="javascript: SubmitIt('')">Refresh List</a></td></tr>
            </table>
        </td>
    </tr>
</table>

<?php
if ($totalrecs == 0) { ?>
  <p style="text-align:center; margin-top:0px"><span style="color: red"><b><i>No association insurance records were found.</i></b></span></p><?php
  
} else { 
	if ($can_change) { ?>
    	<b><span style="color:rgb(#a00000)">Instructions:</span></b><br>
        <table style="width: 99%">
        	<tr>
            	<td style="width: 50%; vertical-align: top">
		<ol style="margin-top:0px; margin-bottom: 10px; color:rgb(#a00000); line-height:1.3; font-size: smaller; font-weight:bold">
            <li>To edit a value, double-click the cell or tab into it.  Changes are saved when you exit the field.</li>
            <li>To change the sort order, click a heading.  To sort in the opposite direction, click it again.</li>
        	<li>To add or remove a coverage type, or to edit information not shown on this page, click the Details link.</li>
        	<li>Coverage Types: Y=Coverage of that type is in place, N=No coverage in place. (Can't change on this page.)</li>
            <li>If policy has no limit, enter 999999999 (9 nines) for the limit amount.  If no deductible applies, enter 0.</li>
        </ol>
        		</td>
                <td style="width: 48%; vertical-align: top">
                	<table style="border-style: none; border-spacing: 0px; padding: 0px">
                		<tr><td>
		<ol style="margin-top:0px; margin-bottom:0px; color:rgb(#a00000); line-height:1.3; font-size:smaller; font-weight:bold" start="6">
            <li>Property Insurance Limit Types: A=(n/a), G=Guaranteed Replacement Cost, E=Extended Replacement Cost, Y=100% of Insurable Replacement Cost, N=Specific Dollar Limit</li>
            <li>Enter only numbers in Coverage, Limit, Deductible, and Fin Cge fields or leave them totally blank.  Do <u>not</u> enter 'n/a', 'none', 'unknown', etc.</li>
            <li>Format all dates YYYY-MM-DD, or clear field entirely.  No alpha characters should be used.</li>
        </ol></td>
        				</tr>
                        <tr>
                            <td style="height:24px; vertical-align:bottom; text-align:center; color:rgb(#a00000); font-size:smaller"><?php
                                echo number_format($totalrecs) . ' Associations';
                                if ($filter == "Expired" || $filter == "Expiring") {
                                    echo '&nbsp;with ' . $filter . ' Property Insurance'; 
                                } ?>
                            </td>
                        </tr>
                    </table>
				</td>
			</tr>
		</table>
<?php

	} else { ?>
		<p style="text-align:center; margin-top:0px; color:rgb(#a00000)">
        	<b><i>To view all insurance details for an association, click the Details link.</i>
            </b><br>(You are not authorized to make changes on this page.)
		</p><?php
	}
	
?>    
    
    <div id="insGrid" style="width:1320px; height:380px; font-family:Arial, Helvetica, sans-serif; font-size:12px; color:black"></div>
    <script>
		
		mygrid = new dhtmlXGridObject('insGrid');
		mygrid.setImagePath("DHTMLX/dhtmlxGrid/skins/skyblue/imgs/");
		
	// load with values created by PHP.	
		mygrid.setHeader(<?php echo $gridheaders;?>);
		mygrid.setInitWidths(<?php echo $gridwidths;?>);
		mygrid.setColAlign(<?php echo $gridaligns;?>);
		mygrid.setColTypes(<?php echo $gridtypes;?>);
		mygrid.setColSorting(<?php echo $gridsorts;?>);
		
		mygrid.setNumberFormat("0,000",7,".",",");
		mygrid.setNumberFormat("0,000",8,".",",");
		mygrid.setNumberFormat("0,000",9,".",",");
		mygrid.setNumberFormat("0,000",10,".",",");
		mygrid.setNumberFormat("0,000",15,".",",");
		mygrid.setNumberFormat("0,000",18,".",",");
		mygrid.setNumberFormat("0,000",19,".",",");
//		mygrid.setSkin("skyblue");
//		mygrid.enableEditEvents(true, false, true);

		mygrid.init();
		mygrid.load("adiGridConnector.php");		
		mygrid.splitAt(4);
		mygrid.setColumnHidden(0,true);
		var dp = new dataProcessor("adiGridConnector.php");
		dp.init(mygrid);

	</script>	
    
<?php    
}  // end of else there are records.
?>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
