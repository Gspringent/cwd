<?php
include_once("adiInclude.php");
include_once("eUnifyInclude.php");
SessionSet(false, "adiAssnInfo");

/*
	Provides links to use for editing association info, printing reports, or displaying
	homes, documents or orders for a specific association.
	
	2024-09-12 - Removed calls to table pa_data.

*/

// Clear the session vars for report.
unset($_SESSION['sn_error']);
unset($_SESSION['sn_section']);
unset($_SESSION['sn_subsection']);
unset($_SESSION['sn_group']);
unset($_SESSION['sn_report_time']);

// Navigation
PagePut("adiAssnInfo.php");

$err = '';
$lnk = '';
$msg = '';
$PA = false;

if (isset($_GET['id'])) $_SESSION['sn_assn'] = $_GET['id'];		

if (!isset($_SESSION['sn_assn']) || $_SESSION['sn_assn'] < 1) {
	$err = "No association ID in session.  Please provide Tech Support with the following info:<br>"
		. "History = " . print_r($_SESSION['sn_pages'], true);
} else {
	$assn = $_SESSION['sn_assn'];
}

if (isset($_GET['review'])) header("location: adiCA1.php");

$ut = $_SESSION['sn_user_type'];
$un = $_SESSION['sn_user_id'];

//if ($un == 3) echo "Top: " . $_SESSION['sn_assn'];

$conn = ConnectDB();

// Get info.
if ($err == '') {
	$sql =	"SELECT ca_clients_id, ca_name, cam_id, ca_state, ca_active, "
		.	"cam_name, cam_alias, cam_code, cam_type, cam_auto_deliver_days, "
		.	"ca1.ca_last_update AS dte1, ca2.ca_last_update AS dte2, ca3.ca_last_update AS dte3, "
		.	"ca4.ca_last_update AS dte4, ca5.ca_last_update AS dte5, ca6.ca_last_update AS dte6, "
		.	"ca7.ca_last_update AS dte7, ca8.ca_last_update AS dte8, ca9.ca_last_update AS dte9 "
		.	"FROM ca1 "
		.	"INNER JOIN cam ON ca1.ca_cam = cam.cam_id "
		.	"LEFT JOIN ca2 ON ca1.ca_id = ca2.ca_id "
		.	"LEFT JOIN ca3 ON ca1.ca_id = ca3.ca_id "
		.	"LEFT JOIN ca4 ON ca1.ca_id = ca4.ca_id "
		.	"LEFT JOIN ca5 ON ca1.ca_id = ca5.ca_id "
		.	"LEFT JOIN ca6 ON ca1.ca_id = ca6.ca_id "
		.	"LEFT JOIN ca7 ON ca1.ca_id = ca7.ca_id "
		.	"LEFT JOIN ca8 ON ca1.ca_id = ca8.ca_id "
		.	"LEFT JOIN ca9 ON ca1.ca_id = ca9.ca_id "
		.	"WHERE ca1.ca_id = " . $assn;
	$qry = mysqli_query($conn, $sql);
	
	if (!$qry) {
		$err = "Failed retrieving cam info:<br>Error: " . mysqli_error($conn) 
			. '<br>SQL: ' . $sql;
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "No CAM info returned for association ID " . $assn 
			. ".  If error persists, contact Tech Support.";
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		$cam 		= $cam_id;
		$camname	= HTMLPrep($cam_name);
		$camalias	= HTMLPrep($cam_alias);
		$assnname 	= HTMLPrep($ca_name);
		$assnclntid	= $ca_clients_id;
	
		mysqli_free_result($qry);
	}
}

if ($err == '' && $ca_state == "PA") 	$PA = true;

$action = NullPost('action');

if ($err == '' && $action == "cancel") {
	$lnk = PagePop();
	$action = "goto";
	$_SESSION['sn_assn'] = -1;
}

if ($err == '' && $action == "delete") {
	// See if there are any orders for this CA.
	$sql = "SELECT COUNT(ord_id) FROM orders WHERE ord_ca = " . $assn;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Error when checking for previous orders:<br>" . mysqli_error($conn);
		$action = '';
	} else {
		$row = mysqli_fetch_row($qry);
		if ($row[0] > 0) {
			$action = "";
			$msg = "This association already has orders, so it cannot be deleted.  You can 'deactivate'\\n"
				.	"it, however, on CA Settings 1.";
		} 
	}
}

if ($err == '' && $action == "delete") {
	// Delete document records.
	$sql = "DELETE FROM documents WHERE doc_ca = " . $assn;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err .= "Error deleting document records:<br>" . mysqli_error($conn)
				. '<br><br>Correct this error and try deleting the association again.';
		$action = '';
		
	} else {
		$msg .= "Any documents records were successfully deleted.\\n";
		
		// Delete home records.
		$sql = "DELETE FROM homes WHERE home_ca = " . $assn;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Error deleting home records:<br>" . mysqli_error($conn)
				.	'<br><br>Correct this error and try deleting the association again.';
			$action = '';
			
		} else {
			$msg .= "Any home records were successfully deleted.\\n";
			
			// Delete CA records.
			for ($x = 9; $x > 0; $x--) {
				$sql = "DELETE FROM ca" . $x . " WHERE ca_id = " . $assn;
				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					$err .= "Error deleting ca" . $x . " record.<br>";
					$action = '';
					break;
				} else {
					$msg .= "Deleted the ca" . $x . " record.\\n";
				}
			}
			if ($err == '') {
				$_SESSION['sn_assn_new'] = 'N';
				$_SESSION['sn_assn'] = -1;
				$lnk = PagePop();
				$action = "goto";
				$msg .= "\\nThe association's data was successfully deleted, however its "
					. "folders must still be manually deleted from the server.";
					
			} // end of no errors after delete routine.
		} // end of good homes records delete
	} // end of good documents records delete
} // end of err = ''

mysqli_close($conn);

//if ($un == 3) echo "<br>End of PHP: " . $_SESSION['sn_assn'];
$usercam = $_SESSION['sn_user_cam'];
$candocs = $_SESSION['sn_can_docs'];

$now = date_create(date('Y-m-d', time()));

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



<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta http-equiv="Expires" content="0">
<meta http-equiv="Cache-control" content="no-cache">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<title>Association Information</title>

<script src="adiInclude.js"></script>

<script type="text/javascript">

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var msg = "<?php echo $msg;?>";

if (msg > '') alert(msg);

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function Custom(form)
{
	if (form > "") {
		var url = "adi" + form + ".php";
		window.location.replace(url);
	}
}

function DeleteCA()
{
	var txt = "An association can only be deleted if no orders for it have been entered.  All homes " +
			  "and documents in the system for the association will also be deleted, and these " +
			  "actions cannot be 'undone'.  All data and documents will be permanently lost.\n\n"
			  "Click 'OK' to attempt to delete or 'Cancel' to abort.";
	if (confirm(txt)) {
		SubmitIt('delete');
	}
}

function Select(page)
{
	var url = "adiCA" + page + ".php";
	window.location.replace(url);
}

function Payments()
{
	var url = "adiAsmtUpdate.php";
	var params = "toolbar=0, location=0, directories=0, status=0, menubar=0, "
		+ "scrollbars=1, resizable=1, width=850, height=800, top=100; left=200"; 
	var newWin = window.open(url, "Payment Change", params);
	newWin.focus();
}

function PrintReport()
{
	var ca = "<?php echo $assn;?>";
	var cam = "<?php echo $cam;?>";
	
	var url = 'adiReportCAInfo.php?cam=' + cam + '&assns=' + ca + '&tbls=All&sort=Name';
//	var params = "toolbar=0, location=0, directories=0, status=1, menubar=0, scrollbars=1, resizable=1, " +
//				 "width=250, height=300, top=200, left=500";
	var params = "toolbar=0, location=0, directories=0, status=1, menubar=0, scrollbars=1, resizable=1"
	myHandle = window.open(url, "CASettingsReport", params);
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	EnableAllControls(document.adiAssnInfo);
	document.getElementById('action').value = actn;	
	document.adiAssnInfo.submit();
}

</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
</style>

</head>
<body>
<div class="container">
<form name="adiAssnInfo" action="adiAssnInfo.php" method="post">

<input type="hidden" name="action" 	id="action" value="<?php echo $action;?>" />


<?php 
	PageHeader('Association Settings');
	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));		
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: window.location.replace(' 
			. "'adiMain.php'" .	')">Main Menu</a>';
		die($err);
	} 
?>
<table style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px; margin-top:10px">
  	<tr>
    	<td>
        	<table style="border-style: none; border-spacing: 0px; padding: 0px"><?php
        		if ($usercam < 1) { ?>
  					<tr><td class="medblue" style="padding-bottom:2px"><?php echo $camalias;?></td></tr><?php
  				} ?>
              	<tr><td class="largerblue" style="padding-bottom:10px"><?php echo $assnname; ?></td></tr>
            </table>
        </td>
                
      	<td style="vertical-align: top">
        	<table style="border-style: none; border-spacing: 0px; padding: 0px; float:right">
            	<tr><td style="height: 20px; vertical-align: top; text-align: left"><a class="pop" href="javascript: SubmitIt('cancel')">Back</a></td></tr>
                <tr><td style="text-align: left"><a class="pop" 
                	href="javascript: window.location.replace('adiMain.php')">Main Menu</a>
                </td></tr>  
	        </table>
      	</td>
  	</tr>
    <tr><td colspan="2" style="height: 10px"></td></tr>
	<tr>
    	<td style="width: 50%; text-align: center">ResaleDocPro ID:&nbsp;<?php echo $assn;?></td>
        <td style="width: 50%; text-align: center">Client's ID:&nbsp;<?php echo $assnclntid;?></td>
    </tr>
<?php
	if ($ca_active == "N") { ?>
    <tr>
    	<td colspan="2" style="text-align: center">
        	<span style="font-size: larger; color: red"><b>This association is not active.</b></span>
        </td>
    </tr><?php
	}
?>
	
</table>
	
<table style="border-style:none; border-spacing:4px; padding:0px; margin-top:20px; margin-left:auto; margin-right:auto">
    <tr>
        <th style="width:200px; text-align:left; padding-bottom:5px; font-size:90%">Setting Type</th>
        <th style="width:50px; text-align:left; padding-bottom:5px; font-size:90%">Table</th>
        <th style="padding-bottom:5px; padding-right:12px; font-size:90%">Description</th>
        <th style="width:120px; padding-bottom:5px; font-size:90%; text-align:right">Last Updated</th>
    </tr>
    <tr>
        <td><a class="pop" href="javascript: Select('1')">Primary Settings</a></td>
        <td style="width: 50px"><span style="font-size: smaller">[CA 1]</span></td>
        <td style="padding-right:12px">- Name, Location, ID Codes, Relationship, Operational Setttings</td>
        <?php
        	$css = 'style="text-align:right';
        	$txt = '';
        	if (!GoodDate($dte1)) {
        		$css .= '; color:red; font-weight:bold';
        		$txt = "(never)";
        	} else {
        		$txt = date('Y-m-d', strtotime($dte1));
        		if ($cam_auto_deliver_days > 0 && $cam_type != "C") {
	        		$date = date_create($dte1);
					date_add($date, date_interval_create_from_date_string($cam_auto_deliver_days . ' days'));
					if ($date < $now) {
						$css .= '; color:red; font-weight:bold';
					}
				}
			} 
			echo '<td ' . $css . '">' . $txt . '</td>'; 
		?>
    </tr>
	<tr>
        <td><a class="pop" href="javascript: Select('2')">Facilities &amp; Rules</a></td>
        <td><span style="font-size: smaller">[CA 2]</span></td>
        <td style="padding-right:12px">- Facilities/Amenities, Services, Rules, Parking, Renting/Leasing</td> 
        <?php
        	$css = 'style="text-align:right';
        	$txt = '';
        	
        	if (!GoodDate($dte2)) {
        		if ($cam_type != "C") $css .= '; color:red; font-weight:bold';
        		$txt = "(never)";
        	} else {
        		$txt = date('Y-m-d', strtotime($dte2));
        		if ($cam_auto_deliver_days > 0 && $cam_type != "C") {
	        		$date = date_create($dte2);
					date_add($date, date_interval_create_from_date_string($cam_auto_deliver_days . ' days'));
					if ($date < $now && $cam_type != "C") {
						$css .= '; color:red; font-weight:bold';
					}
				}
			} 
			echo '<td ' . $css . '">' . $txt . '</td>'; 
		?>
    </tr>
	<tr>
        <td><a class="pop" href="javascript: Select('3')">Units &amp; Assessments</a></td>
        <td><span style="font-size: smaller">[CA 3]</span></td>
        <td style="padding-right:12px">- Home/Unit Counts, Ownership, Occupancy, Assessments, Late Fees</td> 
        <?php
        	$css = 'style="text-align:right';
        	$txt = '';
        	if (!GoodDate($dte3)) {
        		if ($cam_type != "C") $css .= '; color:red; font-weight:bold';
        		$txt = "(never)";
        	} else {
        		$txt = date('Y-m-d', strtotime($dte3));
        		$css .= "; text-align:right";
        		if ($cam_auto_deliver_days > 0 && $cam_type != "C") {
	        		$date = date_create($dte3);
					date_add($date, date_interval_create_from_date_string($cam_auto_deliver_days . ' days'));
					if ($date < $now && $cam_type != "C") {
						$css .= '; color:red; font-weight:bold';
					}
				}
			} 
			echo '<td ' . $css . '">' . $txt . '</td>'; 
		?>
    </tr>
	<tr>
        <td><a class="pop" href="javascript: Select('4')">Buildings &amp; Construction</a></td>
        <td><span style="font-size: smaller">[CA 4]</span></td>
        <td style="padding-right:12px">- Buildings &amp; Construction, Phasing, Developer Control, Land Use</td> 
        <?php
        	$css = 'style="text-align:right';
        	$txt = '';
        	if (!GoodDate($dte4)) {
        		if ($cam_type != "C") $css .= '; color:red; font-weight:bold';
        		$txt = "(never)";
        	} else {
        		$txt = date('Y-m-d', strtotime($dte4));
        		if ($cam_auto_deliver_days > 0 && $cam_type != "C") {
	        		$date = date_create($dte4);
					date_add($date, date_interval_create_from_date_string($cam_auto_deliver_days . ' days'));
					if ($date < $now && $cam_type != "C") {
						$css .= '; color:red; font-weight:bold';
					}
				}
			} 
			echo '<td ' . $css . '">' . $txt . '</td>'; 
		?>
    </tr>
	<tr>
        <td><a class="pop" href="javascript: Select('5')">Legal &amp; Management</a></td>
        <td><span style="font-size: smaller">[CA 5]</span></td>
        <td style="padding-right:12px">- Legal Structure, Management, Litigation</td> 
        <?php
        	$css = 'style="text-align:right';
        	$txt = '';
        	if (!GoodDate($dte5)) {
        		if ($cam_type != "C") $css .= '; color:red; font-weight:bold';
        		$txt = "(never)";
        	} else {
        		$txt = date('Y-m-d', strtotime($dte5));
        		if ($cam_auto_deliver_days > 0 && $cam_type != "C") {
	        		$date = date_create($dte5);
					date_add($date, date_interval_create_from_date_string($cam_auto_deliver_days . ' days'));
					if ($date < $now && $cam_type != "C") {
						$css .= '; color:red; font-weight:bold';
					}
				}
			} 
			echo '<td ' . $css . '">' . $txt . '</td>'; 
		?>
    </tr>
	<tr>
        <td><a class="pop" href="javascript: Select('6')">Financial</a></td>
        <td><span style="font-size: smaller">[CA 6]</span></td>
        <td style="padding-right:12px">- Budget, Delinquencies, Reserves, Loans, Special Assessments</td> 
        <?php
        	$css = 'style="text-align:right';
        	$txt = '';
        	if (!GoodDate($dte6)) {
        		if ($cam_type != "C") $css .= '; color:red; font-weight:bold';
        		$txt = "(never)";
        	} else {
        		$txt = date('Y-m-d', strtotime($dte6));
        		if ($cam_auto_deliver_days > 0 && $cam_type != "C") {
	        		$date = date_create($dte6);
					date_add($date, date_interval_create_from_date_string($cam_auto_deliver_days . ' days'));
					if ($date < $now && $cam_type != "C") {
						$css .= '; color:red; font-weight:bold';
					}
				}
			} 
			echo '<td ' . $css . '">' . $txt . '</td>'; 
		?>
    </tr>
	<tr>
        <td><a class="pop" href="javascript: Select('7')">Insurance</a></td>
        <td><span style="font-size: smaller">[CA 7]</span></td>
        <td style="padding-right:12px">- Insurance Types, Coverages, Providers</td> 
        <?php
        	$css = 'style="text-align:right';
        	$txt = '';
        	if (!GoodDate($dte7)) {
        		if ($cam_type != "C") $css .= '; color:red; font-weight:bold';
        		$txt = "(never)";
        	} else {
        		$txt = date('Y-m-d', strtotime($dte7));
        		if ($cam_auto_deliver_days > 0 && $cam_type != "C") {
	        		$date = date_create($dte7);
					date_add($date, date_interval_create_from_date_string($cam_auto_deliver_days . ' days'));
					if ($date < $now && $cam_type != "C") {
						$css .= '; color:red; font-weight:bold';
					}
				}
			} 
			echo '<td ' . $css . '">' . $txt . '</td>'; 
		?>
    </tr>
	<tr>
        <td><a class="pop" href="javascript: Select('8')">Closings</a></td>
        <td><span style="font-size: smaller">[CA 8]</span></td>
        <td style="padding-right:12px">- Amounts Due From Seller and Buyer For Closings</td> 
        <?php
        	$css = 'style="text-align:right';
        	$txt = '';
        	if (!GoodDate($dte8)) {
        		$css .= '; color:red; font-weight:bold';
        		$txt = "(never)";
        	} else {
        		$txt = date('Y-m-d', strtotime($dte8));
        		if ($cam_auto_deliver_days > 0 && $cam_type != "C") {
	        		$date = date_create($dte8);
					date_add($date, date_interval_create_from_date_string($cam_auto_deliver_days . ' days'));
					if ($date < $now) {
						$css .= '; color:red; font-weight:bold';
					}
				}
			} 
			echo '<td ' . $css . '">' . $txt . '</td>'; 
		?>
    </tr>
	<tr>
        <td><a class="pop" href="javascript: Select('9')">Lender Information</a></td>
        <td><span style="font-size: smaller">[CA 9]</span></td>
        <td style="padding-right:12px">- Selected Eligibility Information for FHA, FNMA, FHLMC &amp; VA</td> 
        <?php
        	$css = 'style="text-align:right';
        	$txt = '';
        	if (!GoodDate($dte9)) {
        		if ($cam_type != "C") $css .= '; color:red; font-weight:bold';
        		$txt = "(never)";
        	} else {
        		$txt = date('Y-m-d', strtotime($dte9));
        		if ($cam_auto_deliver_days > 0 && $cam_type != "C") {
	        		$date = date_create($dte9);
					date_add($date, date_interval_create_from_date_string($cam_auto_deliver_days . ' days'));
					if ($date < $now && $cam_type != "C") {
						$css .= '; color:red; font-weight:bold';
					}
				}
			} 
			echo '<td ' . $css . '">' . $txt . '</td>'; 
		?>
    </tr>

<?php
	if ($PA) { ?>
    <tr><td colspan="4" style="height: 5px"></td></tr>
	<tr>
        <td><a class="pop" href="javascript: Custom('PAData')">PA Disclosure Form</a></td>
        <td><span style="font-size: smaller">[PA]</span></td>
        <td style="padding-right:12px">- Custom addendum for PA Associations</td> 
        <?php
        	$css = 'style="text-align:right';
        	$txt = '';
        	if (!GoodDate($dtePA)) {
        		if ($cam_type != "C") $css .= '; color:red; font-weight:bold';
        		$txt = "(never)";
        	} else {
        		$txt = date('Y-m-d', strtotime($dtePA));
        		if ($cam_auto_deliver_days > 0 && $cam_type != "C") {
	        		$date = date_create($dtePA);
					date_add($date, date_interval_create_from_date_string($cam_auto_deliver_days . ' days'));
					if ($date < $now && $cam_type != "C") {
						$css .= '; color:red; font-weight:bold';
					}
				}
			} 
			echo '<td ' . $css . '">' . $txt . '</td>'; 
		?>
    </tr>
<?php
	}	?>  
    
    <tr><td colspan="4" style="height: 5px"></td></tr>
    <tr id="printing">
        <td><a class="pop" href="javascript: PrintReport()">Print All Settings</a></td>
        <td colspan="2">Produces PDF of all association settings.</td>
    </tr>
    <tr id="printingspace"><td colspan="4" style="height: 5px"></td></tr>
    
<?php if ($candocs == "Y") { ?>	
    <tr>
        <td><a class="pop" 
        href="javascript: window.location.replace('adiDocList.php')">Association Documents</a>
        </td>
        <td colspan="2">View the documents for this association.</td>
    </tr><?php
}	?>

    <tr>
        <td><a class="pop" 
        	href="javascript: window.location.replace('adiHomeList.php')">Homes</a>
        </td>
        <td colspan="2">View the homes for this association.</td>
    </tr>

    <tr>
        <td><a class="pop" 
        href="javascript: window.location.replace('adiOrderList.php')">Orders</a></td>
        <td colspan="2">View the orders for this association.</td>
    </tr>

    <tr><?php $url = "adiProductList.php?cam=" . $cam;?>
        <td><a class="pop" 
        	href="javascript: window.location.replace('<?php echo $url;?>')">Offered Reports</a>
        </td>
        <td colspan="2">View the reports offered for this association.</td>
    </tr>

<?php if($ut == "Client Admin" || $ut == "System Admin") { ?>	          	
	<tr>
		<td><a class="pop" 
		href="javascript:Payments()">Update Payment Amounts</a></td>
		<td colspan="2">Update payment amounts for all homes/units.</td>
	</tr><?php
}
	
	if ($ut == "System Admin") {	?>
    <tr><td colspan="4" style="height: 5px"></td></tr>

    <tr>
        <td colspan="3"><a class="pop" href="javascript: DeleteCA()">Delete This Association</a></td>
    </tr>

<?php
	}	?>
    <tr><td colspan="4" style="height: 10px"></td></tr>

</table>

<script type="text/javascript">

var actn = "<?php echo $action;?>"
if (actn == "orders") {
	var txt = "Orders have already been entered for this association, so it cannot be deleted. "
		+ "Instead, you can 'disable' the association by changing that setting in the "
		+ "'Identification' section."
	alert(txt);
	document.getElementById("action").value = '';
}

</script>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
