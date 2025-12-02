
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
<meta http-equiv="Refresh" content="600">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Cache-control" content="no-cache">

<title>Orders</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">
<!--hide

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";

if (actn == "goto" && lnk > '') window.location.replace(lnk);

if (actn == "Assign") {
	var lnk = "adiInspectionAssign.php";
	var params = "toolbar=0, location=0, directories=0, status=0, menubar=0, scrollbars=0, " +
				 "width=375, height=350, top=200, left=300, resizable=1"; 
	var dialog = window.open(lnk, "Assign Dialog", params);
}

if (actn == "Report") {
	var url = "adiFormUpload.php?type=I";
	var atr = "width=750, height=600, screenX=100, left=100, screenY=50, top=50, scrollbars=yes, toolbar=no, location=no, directories=no, status=no, menubar=no, copyhistory=no, resizable=yes";
	var test = window.open(url, "InspReportDiag", atr);
}

actn = '';

var msg = "<?php echo $msg;?>";
if (msg > '') alert(msg);

function Action(actnType, actnID)
{
	if (actnType == "Details" || actnType == "Enter" || actnType == "Assign") {
		document.getElementById("selectedInsp").value = actnID;
	} else if (actnType == "Assn") {
		document.getElementById("selectedAssn").value = actnID;
	} else if (actnType == "Home") {
		document.getElementById("selectedHome").value = actnID;
	} else if (actnType == "User") {
		document.getElementById("selectedUser").value = actnID;
	} else {
		document.getElementById("selectedOrder").value = actnID;
	}
	SubmitIt(actnType);	
}

function AdminFee(id)
{
	if (id == undefined) {
		alert("No order ID.  Can't open Admin Fee pop-up.");
		return;
	}
	var opts = "status=0, toolbar=0, location=0, menubar=0, directories=0, resizable=1, scrollbars=1, height=600, width=900, left=250, top=50";
	var url = "adiAdminFeeClose.php?id=" + id;
	adminwindow = window.open(url, "adminwindow", opts);
}

function CancelUnpaid()
{
	var opts = "status=0, toolbar=0, location=0, menubar=0, directories=0, resizable=1, scrollbars=1, height=600, width=700, left=100, top=50";
	var url = "adiCancelUnpaidOrders.php";
	cancelwindow = window.open(url, "cancelwindow", opts);
}

function ChangedOther()
{
	document.getElementById("page").value = 1;
	var sch = document.getElementById('searchType').value;
	var txt = document.getElementById('searchFor').value;
	SubmitIt('');
}

function ChangedCheck(ctlname)
{
	if (document.getElementById(ctlname + "Ck").checked) {
		document.getElementById(ctlname).value = "Y";
	} else {
		document.getElementById(ctlname).value = "N";
	}
	ChangedOther();
}

function ChangedFilter()
{
	var ord = document.getElementById("filter").value;
	var oldfilter = document.getElementById("oldfilter").value;
	
	if (ord.substr(0,1) == "-") {
		SelectSet(document.adiOrderList['filter'], oldfilter);
		return;
	}
	
	if (ord == "Pending" || ord == "Held" || ord == "Unclosed" || ord == "New" || ord == "Submitted"
	|| ord == "Approved" || ord == "Pick Docs" || ord == "Downloaded" || ord == "Printed"
	|| ord == "Ready" || ord == "Pickup" || ord == "Payment" || ord == "Inspection" 
	|| ord == "Bank Form" || ord == "On Hold" || ord == "Delivered but Unpaid" || ord == "Refund Due"
	|| ord == "Rush (Pending)") {
		document.getElementById('hidden').value = "N";
		document.getElementById('archived').value = "N";
//		document.getElementById('hiddenCk').checked = false;
//		document.getElementById('archivedCk').checked = false;
	}
	
	if (ord == "Cancelled") 		document.getElementById("sort").value = "Cancelled";
	else if (ord == "Delivered")	document.getElementById("sort").value = "Delivered";
	else if (ord == "Unclosed")		document.getElementById("sort").value = "Closing";
	else if (ord == "Chargebacks")  document.getElementById("sort").value = "Payor Name";
	else document.getElementById("sort").value = "Entered";
	
	if (ord == "Completed" || ord == "Cancelled" || ord == "Delivered" || ord == "Updates" 
	|| ord == "All" || ord == "Hardcopy" || ord == "Refund Due" || ord == "Rush" 
	|| ord.substr(0, 2) == "w/") {
		document.getElementById("direction").value = "Descending";
	} else {
		document.getElementById("direction").value = "Ascending";
	}
	
	if (ord == "All" || ord == "Cancelled" || ord == "Delivered" || ord.substr(0, 2) == "w/" 
	|| ord == "Hardcopy" || ord == "Completed" || ord == "Updates") {
		document.getElementById('dateFilterCol').style.display = "";
		if (!(ord == "Hardcopy") && !(ord == "Updates")) {
			dte = new Date();
			myYear = dte.getFullYear();
			document.getElementById('filterYear').value = myYear;
			document.getElementById('filterMonth').value = "All";
		}
		
	} else {
		document.getElementById('filterMonth').value = 0;
		document.getElementById('filterYear').value = 0;
		document.getElementById('dateFilterCol').style.display = "none";
	}
	
	if (ord == "Delivered but Unpaid") {
		document.getElementById("filterRpt").value = "All Reports";
		document.getElementById("sort").value = "Closing";
		document.getElementById("direction").value = "Ascending";
	}
	
	if (ord == "Critical Orders") {
		document.getElementById("filterRpt").value = "All Reports";
		document.getElementById("sort").value = "Due Date";
		document.getElementById("direction").value = "Ascending";
	}
			
	if (ord == "Pending") {
		document.getElementById("filterRpt").value = "All Reports";
		document.getElementById("sort").value = "Due Date";
		document.getElementById("direction").value = "Ascending";
	}
			
	document.getElementById("page").value = 1;
	if (ord == "Unclosed" && document.getElementById('limit').value < 100) {
		document.getElementById('limit').value = 100;
	}

	document.getElementById("oldfilter").value = ord;
	
	SubmitIt('');
}

function ChangedMonth()
{
	var y1 = document.getElementById('filterYear').value;
	var y2 = <?php echo date('Y', time());?>;
	if (y1 == 0) document.getElementById('filterYear').value = y2;
	document.getElementById("searchFor").value = '';
	SubmitIt('');
}

function ChangedSearchFor()
{
	var txt = document.getElementById("searchFor").value;
	txt = txt.replace('"','');
	document.getElementById("searchFor").value = txt;
	document.getElementById("page").value = 1;
	document.getElementById('filterMonth').value = 0;	
	document.getElementById('filterYear').value = 0;
	SubmitIt('');
}

function ChangedSearchType()
{
	var typ = document.getElementById('searchType').value;
	if (typ == "Last 4 of CC") {
		document.getElementById('filter').value = "All";
		document.getElementById('sort').value = "Entered";
		document.getElementById('direction').value = "Descending";	
	}
	if (document.getElementById('searchFor').value > '') {
		SubmitIt('');
	} else {
		document.getElementById('searchFor').focus()
	}
}

function ChangedSort()
{
	var txt = document.getElementById("sort").value;
	
	if (txt.substring(0, 1) == "-") return;
	
	if (txt == "Entered" || txt == "Delivered" || txt == "Cancelled" || txt == "Paid" || txt == "Cgbk Date") {
		document.getElementById("direction").value = "Descending";
	} else {
		document.getElementById("direction").value = "Ascending";
	}

	document.getElementById("page").value = 1;
	SubmitIt(''); 
}

function ChangedYear()
{
	var y = document.getElementById('filterYear').value;
	if (y == 0) {
		document.getElementById('filterMonth').value = 0;
		document.getElementById('filterMonth').disabled = true;
	} else {
		document.getElementById('filterMonth').disabled = false;
	}
	document.getElementById("searchFor").value = '';
	SubmitIt('');
}

function ClearDates()
{
	document.getElementById('filterMonth').value = 0;	
	document.getElementById('filterYear').value = 0;
	SubmitIt('');
}

function ClearSearch()
{
	if (document.getElementById('filter').value == "Chargebacks") {
		document.getElementById('searchFor').value = '';
		document.getElementById('searchType').value = "Order Number";
		SubmitIt('');
	}
	
	if (!(document.getElementById('searchFor').value > '')) {
		return;
	} else {
//		document.getElementById('searchType').value = "Order Number";
		document.getElementById('searchFor').value='';
		document.getElementById('filter').value = "Pending";
		document.getElementById('direction').value = "ASCD"; 
		if (!(document.getElementById('filterCk') == undefined)) {
			document.getElementById('filterCk').checked = false;
		}
		SubmitIt('');
	}
}

function EnterRefund(ord)
{
	var opts = "status=0, toolbar=0, location=0, menubar=0, directories=0, resizable=0, scrollbars=1, height=575, width=550";
	mywindow = window.open("adiOrderRefund.php?id=" + ord, "mywindow", opts);
	mywindow.moveTo(350, 125); 
}

function HeadingSort(key)
{
	if (key == undefined) key = '';
	if (key > "") {
		if (key == document.getElementById("sort").value) {
			// just change the direction
			if (document.getElementById('direction').value == "Descending") {
				document.getElementById('direction').value = "Ascending";
			} else {
				document.getElementById('direction').value = "Descending";
			}
			ChangedOther();
			
		} else {
			// load the new key and its default
			document.getElementById("sort").value = key;
			if (key == "Delivered" || key == "Cancelled" || key == "Closing" || key == "Paid"
				|| key == "Cgbk Date" || key == "Cgbk Repaid") {
				document.getElementById('direction').value = "Descending";
			} else {
				document.getElementById('direction').value = "Ascending";
			}	
			ChangedSort();
		}
	}	
}

function HideOrders()
{
	var opts = "status=0, toolbar=0, location=0, menubar=0, directories=0, resizable=0, scrollbars=1, height=575, width=900";
	hidewindow = window.open("adiOrdersHide.php", "hidewindow", opts);
	hidewindow.moveTo(350, 125); 
}

function RestoreDefaults()
{
	var ut = "<?php echo $ut;?>";
	if (ut == "Public User") {
		document.getElementById('direction').value 		= "Descending";
		document.getElementById('filter').value 		= "All";
		document.getElementById('filterRpt').value 		= "All Reports";

	} else {
		document.getElementById('direction').value 		= "Ascending";
		document.getElementById('filter').value 		= "Pending";
		document.getElementById('filterRpt').value 		= "All Reports";
	}
	
	document.getElementById('sort').value 			= "Entered";
	document.getElementById('area').value 			= "(All)";
	document.getElementById('hidden').value 		= "N";
	document.getElementById('archived').value 		= "N";
	document.getElementById('filterCA').value 		= 0;
//	document.getElementById('filterCAM').value		= 0;
	document.getElementById('searchType').value 	= "Order Number";
	document.getElementById('searchFor').value 		= '';
	document.getElementById('page').value			= 1;
	document.getElementById('limit').value			= 100;

	if (!(document.getElementById('filterCk') == undefined)) {
		document.getElementById('filterCk').checked	= false;
	}
	SubmitIt('');
}

function SaveSettings()
{
	document.getElementById("saveCookie").value = "Y";
	SubmitIt('');
}

function Selected(id)
{
	document.getElementById("selectedOrder").value = id;
	SubmitIt('selected');
}

function ShowHide(ord, cngto, num, orig)
{
	if (ord == undefined) {
		alert("Missing order ID.  Can't show/hide.  Please advise Tech Support.");
		return;
	}
	if (cngto == undefined) cngto = "H";
	if (num == undefined) 	num = "";
	if (orig == undefined)	orig = "";
	
	if (cngto == "H") {
		var txt = "";
		
		if (!(num > '')) {
			txt = "Hide this order?";
		} else {
			if (orig > '') txt = "Hide Update order " + num + " ?";
			else txt = "Hide order " + num + " ?";
		}
		
		if (confirm(txt)) {
			document.getElementById('selectedOrder').value = ord;
	
			if (orig > '') {
				if (confirm("Also hide original order " + orig + "," 
							+ "\nif not already hidden?")) {
					document.getElementById('updatedOrder').value = orig;
				}
			}
			SubmitIt('hide');
			
		} else {
			return;
		}
		
	} else {
		document.getElementById('selectedOrder').value = ord;
		SubmitIt('show');
	}
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiOrderList);
	document.adiOrderList.submit();
}

//-->
</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
	td.padleft {padding-left:5px}
</style>

</head>
<body>
<div class="container"> 

<form name="adiOrderList" action="adiOrderList.php" method="post">

<a id="top"></a>
<?php 
	$txt = '';
	if (isset($aryHeadings) && isset($filter) && substr($filter,0,1) != '-') {
		if (array_key_exists($filter, $aryHeadings)) {
			$txt = $aryHeadings[$filter];
			if ($hardcopy == "Y") $txt .= " - Hardcopy";
		} else {
			trigger_error("Filter '" . $filter . "' is missing from aryHeadings.");
			$txt = "Orders";
		}
	}
	PageHeader($txt);
	
	if ($err > '') {
		trigger_error(str_replace("<br>", "  ", $err));		
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: window.location.replace(' . "'adiMain.php'" .')">Main Menu</a>';
		die($err);
	}
	$action = '';
?>

<input type="hidden" name="saveCookie" 	id="saveCookie" value="<?php echo $saveCookie;?>" />
<input type="hidden" name="oldStatus"	id="oldStatus" />
<input type="hidden" name="newStatus"	id="newStatus" />
<input type="hidden" name="action" 		id="action" 	value="<?php echo $action;?>" />
<input type="hidden" name="selectedOrder" id="selectedOrder" value="0" />
<input type="hidden" name="updatedOrder"  id="updatedOrder" value="" />
<input type="hidden" name="selectedInsp"  id="selectedInsp" value="0" />
<input type="hidden" name="selectedAssn"  id="selectedAssn" value="0" />
<input type="hidden" name="selectedHome"  id="selectedHome" value="0" />
<input type="hidden" name="selectedUser"  id="selectedUser" value="0" />
<input type="hidden" name="hidden" 		id="hidden" 	value="<?php echo $hidden;?>" />
<input type="hidden" name="archived" 	id="archived" 	value="<?php echo $archived;?>" />
<input type="hidden" name="hardcopy" 	id="hardcopy" 	value="<?php echo $hardcopy;?>" />
<input type="hidden" name="oldfilter" 	id="oldfilter" 	value="<?php echo $oldfilter;?>" />

<?php
if ($specific_cam) { ?>
	<input type="hidden" name="filterCAM" value="<?php echo $filterCAM;?>" /><?php
} 
if ($specific_assn) { ?>
	<input type="hidden" name="filterCA" value="<?php echo $filterCA;?>" /><?php
} ?>

<table style="width:99%">
    <tr style="vertical-align:top">
    	<td style="width:60%; vertical-align:top">
    		<table style="margin-top:5px">
    	
<?php
	// left side table 
	if ($username > '') { ?>
			  	<tr>
			    	<td colspan="3" class="largerblue" style="padding-bottom:5px">
			        	<b>Orders Involving&nbsp;<?php echo $username;?></b>
			        </td>
			    </tr> 
<?php
	} 

	if (isset($_SESSION['sn_homes_addr']) && $_SESSION['sn_homes_addr'] > '') { ?>
			  	<tr>
	            	<td colspan="3" class="largerblue" style="padding-bottom:5px">
	                	<b><?php if ($username > '') echo '&nbsp;&nbsp;for&nbsp;';
	                		else echo 'Orders for&nbsp;';
	                		echo $_SESSION['sn_homes_addr'];?>
	                	</b>
	                </td>
	            </tr><?php            
	}
	 	
	if ($ut == "System Admin") {
		if ($cam > 0) {	?>
				<tr>
					<td colspan="3" style="padding-bottom:5px">
						<span class="largerblue"><?php echo $camalias;?></span>
						<input type="hidden" name="filterCAM" value="<?php echo $filterCAM;?>" />
					</td>
				</tr><?php
				
		} else { ?>
	            <tr id="camRow">
	                <td style="padding-bottom:5px">Client</td>
	                <td colspan="2" style="padding-bottom:5px">
	                    <select name="filterCAM" id="filterCAM" onchange="javascript: ChangedOther()" >
	                    	<option value = "0" <?php if ($filterCAM == 0) 
	                    		echo 'selected="selected"';?> >(All)</option><?php
					$SQLtx = "SELECT cam_id, cam_alias, IF(cam_active = 'N', 'Inactive', 'Active')"
						   . " FROM cam ORDER BY cam_active DESC, cam_alias ASC";
	                OptionGroupsFromQuery($SQLtx, 0, 1, $filterCAM, 2);	?>
	                    </select>
	                </td>
            	</tr><?php
        } // end of cam = 0			
	} // end of system admin
	
	if ($specific_assn) { ?>
				<tr>
					<td colspan="3" class="largerblue" style="padding-bottom:7px; height: 32px;">
						<?php echo $assnname;?>
					</td>
				</tr><?php
			
	} else { ?>
	            <tr id="assnRow">
	                <td style="padding-bottom:5px; padding-right:5px">Association</td>
	                <td colspan="2">
	                    <select name="filterCA" id="filterCA" onchange="javascript: ChangedOther()" >
	                        <option value = "0" <?php if ($filterCA == 0) echo 'selected="selected"';?> >(All)</option>           
    <?php
		if ($user > 0) {
			// orders shown are for a specific user of any type.
			$SQLtx = "SELECT DISTINCT orders.ord_ca, ca1.ca_alias "
				   . "FROM orders INNER JOIN ca1 ON orders.ord_ca = ca1.ca_id "
				   . "WHERE (orders.ord_rqstr_id = " . $user
				   . ' OR orders.ord_rqstr_email LIKE "' . $useremail . '"'
				   . ' OR orders.ord_ship_email LIKE "' . $useremail . '"'
				   . ' OR orders.ord_payor_email LIKE "' . $useremail . '")';
				   
			// if this is a specific client, limit to only orders associations managed by that client. 
			if ($filterCAM > 0) $SQLtx .= " AND orders.ord_cam = " . $filterCAM;
			$SQLtx .= " ORDER BY ca1.ca_alias";
			OptionsFromQuery($SQLtx, 0, 1, $filterCA);
			
		} elseif ($filterCAM > 0) {
			$SQLtx = "SELECT ca_id, ca1.ca_alias, IF(ca_active = 'N', 'Inactive', 'Active') AS Active "
					."FROM ca1 ";
			$whereCA = "";
			if ($filterCAM > 0) $whereCA = addWhere("ca_cam = " . $filterCAM, $whereCA);
			if ($ut == "Manager")
				$whereCA = addWhere("( ca_manager = 0 OR ca_manager = " . $un 
						. " OR ca_assistant = " . $un . " OR ca_assistant2 = " . $un . " )", 
						$whereCA);
			if ($ut == "Assistant")
				$whereCA = addWhere("(ca_assistant = 0 OR ca_assistant = " . $un 
					. " OR ca_assistant2 = " . $un . ")", $whereCA);
				
			$SQLtx .= $whereCA . " ORDER BY ca_active DESC, ca_alias ASC";
			OptionGroupsFromQuery($SQLtx, 0, 1, $filterCA, 2);	
		} ?>
		                    </select>
		                </td>
		            </tr>
<?php
	} ?>
    	
		            <tr>
		                <td style="height:25px; padding-right:5px">Show Me</td>
		                <td style="width: 47px">
		                    <select name="filter" id="filter" onchange="ChangedFilter()" >
		                    <?php //OptionsFromArray($aryFilter, $filter); ?>
		                    <?php 
		                    	$last = '';
		                    	foreach($aryShowMe as $i => $a) { 
		                    		if ($a[0] != $last) {
		                    			if ($last > '') echo '</optgroup>';
		                    			echo '<optgroup label="' . $a[0] . '">';
		                    			$last = $a[0];
		                    		}
		                    		echo '<option value="' . $a[1] . '"';
		                    		if ($a[1] == $filter) echo ' selected';
		                    		echo '>';
		                    		if (isset($a[2])) echo $a[2];
		                    		else echo $a[1];
		                    		echo '</option>';
		                    	} // end of loop
		                    	echo '</optgroup>'; ?>
		                    </select>
		                </td>	
						
		                <td class="padleft" id="dateFilterCol">For Year
		                	<select name="filterYear" id="filterYear" onchange="ChangedYear()" ><?php
								OptionsFromArray2($aryYear, $filterYear);?>
		                    </select>&nbsp;&nbsp;Month
		                	<select name="filterMonth" id="filterMonth" onchange="ChangedMonth()" ><?php
								OptionsFromArray2($aryMonth, $filterMonth);?>
		                    </select>&nbsp;&nbsp;
		                    <span style="font-size:smaller"><a href="javascript: ClearDates()">Clear Dates</a></span>
		                </td>
		            </tr>
            
<?php
		if ($ut != "Public User") { ?>
		            <tr>
		            	<td>Include:</td>
		                <td colspan="2" style="font-size:smaller">
		                	<input type="checkbox" name="hardcopyCk" id="hardcopyCk"<?php
		                    	if ($hardcopy == "Y") echo ' checked';
								?> onClick="ChangedCheck('hardcopy')" />Only Hardcopy
		
		                    &nbsp;&nbsp;
		                	<input type="checkbox" name="hiddenCk" id="hiddenCk" <?php
		                    	if ($hidden == "Y") echo 'checked ';?>onClick="ChangedCheck('hidden')" />Hidden Orders
		
		                    &nbsp;&nbsp;
		                	<input type="checkbox" name="archivedCk" id="archivedCk" <?php
		                    	if ($archived == "Y") echo 'checked ';?>onClick="ChangedCheck('archived')" />Archived Orders
		                </td>
		            </tr>
<?php	} ?>
            
		            <tr style="height:25px">
		            	<td style="padding-right:5px">Report Type&nbsp;</td>
		                <td style="width: 47px">
		                	<select name="filterRpt" id="filterRpt" onchange="SubmitIt('')" >
		                    	<?php OptionsFromArray($aryReports, $filterRpt);?>
		                    </select>
		                </td>
		                <td id="statescol" class="padleft">State:&nbsp;
		                    <select name="area" id="area" onchange="javascript: ChangedOther()" >
		                    <?php OptionsFromArray($aryArea, $area);?>
		                    </select>
		                </td>
		            </tr>
		                
		            <tr>
		                <td style="height:25px">Sort By&nbsp;</td>
		                <td style="width: 47px">
		                    <select name="sort" id="sort" onchange="javascript: ChangedSort()" >
		                    <?php OptionsFromArray3($arySort, $sort); ?>
		                    </select>&nbsp;&nbsp;
		                </td>
		                <td colspan="2" class="padleft">
		                    <select name="direction" id="direction" onchange="javascript: ChangedOther()" >
		                        <option value="Ascending"<?php 
		                        	if ($direction == "Ascending") echo ' selected="selected"';?>>
		                        	Ascd</option>
		                        <option value="Descending"<?php 
		                        	if ($direction == "Descending") echo ' selected="selected"';?>>
		                        	Desc</option>
		                    </select>&nbsp;&nbsp;
		<?php if ($filterCAM == 0) {	?>
		                	<input type="checkbox" name="CAMSort" id="CAMSort" 
		                		onclick="javascript: ChangedOther()" 
		                		<?php if ($CAMSort == 'Y') echo 'checked="checked" ';?> />
		                	Include Management Firm
		<?php }	?>                                
		                </td>
		            </tr>
		            <tr id="searchLine">
		                <td style="height:25px">Search&nbsp;</td>
		                <td style="width: 47px">
		                    <select name="searchType" id="searchType" onchange="ChangedSearchType()">
		                    <?php OptionsFromArray3($arySearch, $searchType); ?>
		                    </select>
		                </td>
		                <td class="padleft">
		                    <input type="text" name="searchFor" id="searchFor" size="20" 
		                    	value="<?php echo $searchFor;?>" onchange="ChangedSearchFor()" />
							<span style="font-size:smaller;float:right">&nbsp;&nbsp;
								<a href="javascript: ClearSearch()">Clear Search</a>
							</span>
		                </td>
		            </tr>
<?php if ($ut != "Public User") { ?>		            
		            <tr>
		            	<td>&nbsp;</td>
		            	<td colspan="2" class="adiblue" style="font-size:80%; padding-bottom:1px">
		            		<input type="checkbox" name="filterCk" id="filterCk"
		            			<?php if ($filterCk == "Y") echo ' checked ';?>
		            			onclick="SubmitIt()" />
		            		Include only orders matching other filters in search results.<br>
		            		<span style="padding-left:25px">
		            			(If not checked, all orders matching search will be returned.)
		            		</span>
		            	</td>
		            </tr>
<?php } ?>		            
		            <tr id="recsperpage">
		                <td style="height:25px">Recs/Page&nbsp;</td>
		                <td colspan="2">
		                    <select name="limit" id="limit" onchange="SubmitIt('')" >
		                    <?php OptionsFromArray($aryLimit, $limit);?>
		                    </select>
		                    <span style="padding-left:10px">
								Page&nbsp;
			                    <select name="page" id="page" onchange="SubmitIt('')" ><?php 
									foreach($aryPages as $key => $val) {
										echo '<option value="' . $val . '"';
										if ($val == $page) echo ' selected';
										echo '>' . $val . '</option>';
									} ?>
			                    </select>
			                </span>
			                <span style="font-size:smaller; float:right">
			                	<a href="javascript: SubmitIt('cookie')">Use My Default Settings</a>
			                </span>
		                </td>
		            </tr><?php
            
            if ($ut == "System Admin" && $searchFor > "" && ($filterCAM > 0 || $filterCA > 0)) { ?>
		            <tr>
		            	<td colspan="3" style="height:30px; text-align:center"><?php
		 				if ($filterCA > 0) {
							echo "Search results are limited to a single association.";
						} else {
							echo "Search results are limited to a single client.";
						}?>
						</td>
		           	</tr><?php
			} ?>
		        </table>
		    </td>
        
        <td style="width:25%; text-align:left; padding-top:2px">
        
<?php
		if ($showAdmin) { ?>
            <table id="flagsTbl" style="border-spacing: 0px; padding: 0px">
                <tr><td style="font-size: smaller"><b>Hide Codes:</b></td></tr><?php
				
			if ($filter != "Unclosed") { ?>
                <tr><td style="font-size: smaller">Click H to Hide order.</td></tr><?php
			}
			if ($hidden == "Y" || $searchFor > '') { ?>
                <tr><td style="font-size: smaller">Click U to Unhide order.</td></tr><?php
			}
			if ($filterCAM > 0 && $admintracking == "N") { 
				// don't display
			} elseif ($filter == "Closed") { 
				// don't display
			} else { ?>
                <tr><td style="font-size: smaller">Click C to Close order.</td></tr><?php
			} ?>
            </table>
<?php	} ?>
            
        </td>
        
<?php // end of middle column, beginning of right column. ?>        
        <td style="float:right">
        	<table>
        		<tr><td style="text-align:left"><a href="adiMain.php">Main Menu</a></td></tr>
        		<tr><td style="text-align:left"><a href="#" 
        			onclick="document.adiOrderList.submit(); return false;">Refresh List</a>
        		</td></tr>
        		<tr><td style="text-align:left"><a href="#" onclick="document.getElementById('saveCookie').value = 'Y'; document.adiOrderList.submit(); return false;">
        			Save Page Settings</a></td></tr>
        		<tr id="defaults"><td style="text-align:left">
        			<a href="#" onclick="javascript: RestoreDefaults()">Restore Defaults</a>
        		</td></tr>
<?php
	if ($filterCAM > 0 && $_SESSION['sn_can_edit'] == "Y" 
		&& ($filter == "Completed" || $filter == "All" || $filter == "Delivered")) { ?>                
				<tr>
					<td style="text-align:left; padding-top:10px">
                		<a href="javascript: HideOrders()">Hide Orders by Date</a>
                	</td>
                </tr><?php
	}
	
//	if ($filter != "Cancelled" && ($ut == "System Admin" || $ut == "Client Admin")) { 
//		if ($filterCAM == 8 || $filterCAM == 495) { 
	if ($filter != "Cancelled" && $ut == "System Admin") { ?>
				<tr>
					<td style="text-align:left; padding-top:10px">
                		<a href="javascript: CancelUnpaid()">Cancel Unpaid Orders</a>
                	</td>
                </tr><?php	//	}        
	}
	
	if (PagePrevGet() != "adiMain.php") { ?>
    			<tr>
    				<td style="text-align:left; padding-top:5px">
    					<a href="javascript: SubmitIt('cancel')">Back</a>
    				</td>
    			</tr><?php
    }
?>		
            </table>

			<span style="vertical-align:bottom">
	        	<table id="colors" style="padding:1px; padding-top:25px">
	                <tr>
	                	<td style="height:18px; text-align:left; font-size:smaller">
	                		<b>Color Key:</b>
	                	</td><?php
						if ($ut != "Public User") { ?>
	                    	<td style="height:30px; font-size:smaller">Pending</td><?php
						} ?>
	                </tr>
		<?php if ($pend['Normal'] > 0) { ?>	                
	                <tr>
	                	<td style="text-align:left; border:solid 1px; border-color:#999; font-size:smaller">
	                		Normal Order
	                	</td><?php
						if ($ut != "Public User") { ?>
	                    	<td style="text-align:center; font-size:smaller">
	                    		<b><?php echo $pend['Normal'];?></b>
	                    	</td><?php
						} ?>
	                </tr>
		<?php } 
			  if ($pend['Rush'] > 0) { ?>	       
	                <tr>
	                	<td style="text-align:left; background:#F9F; font-size:smaller">
	                		Rush Order
	                	</td><?php
						if ($ut != "Public User") { ?>
		                    <td style="text-align:center; font-size:smaller">
		                    	<b><?php echo $pend['Rush'];?></b>
		                    </td><?php
						} ?>
	                </tr><?php
			  }
			  if ($pend['Hardcopy'] > 0) { ?>	                
	                <tr>
	                	<td style="text-align:left; background:#6CF; font-size:smaller">
	                		Hardcopy Order
	                	</td><?php
						if ($ut != "Public User") { ?>
	                    	<td style="text-align:center; font-size:smaller">
	                    		<b><?php echo $pend['Hardcopy'];?></b>
	                    	</td><?php
						} ?>
	                </tr><?php
	          }
	          if ($pend['RushHardcopy'] > 0) { ?>
	                <tr>
	                	<td style="text-align:left; background:#C9F; font-size:smaller">
	                		Rush Hardcopy
	                	</td><?php
						if ($ut != "Public User") { ?>
	                    	<td style="text-align:center; font-size:smaller">
	                    		<b><?php echo $pend['RushHardcopy'];?></b>
	                    	</td><?php
						} ?>
	                </tr><?php
	           }
	           if ($ut != "Public User") { 
	           	 if ($pend['Old'] > 0) { ?>
	                <tr>
	                	<td style="background:#FF9; text-align:left; font-size:smaller">7+ Days Old</td>
	                    <td style="text-align:center; font-size:smaller">
	                    	<b><?php echo $pend['Old'];?></b>
	                    </td>
	                </tr><?php
	             }
	             if ($pend['Refunds'] > 0) { ?>
	                <tr>
	                	<td style="text-align:left; background:#9F3; font-size:smaller">
	                		Refund Due
	                	</td>
	                	<td style="text-align:center; font-size:smaller">
	                		<b><?php echo $pend['Refunds'];?></b>
	                	</td>
	                </tr><?php
	             }
	             if ($pend['Blocked'] > 0) { ?>
	                <tr>
	                	<td style="text-align:left; background:#FC9; font-size:smaller">
	                		Blocked Home
	                	</td>
	                	<td style="text-align:center; font-size:smaller">
	                		<b><?php echo $pend['Blocked'];?></b>
	                	</td>
	                </tr><?php
	             }
	           } ?>
            	</table>
	        </span>
	    </td>
    </tr>
</table>

<table id="navTop" style="width:99%; border-style:none">
	<tr>
        <td style="height:40px; width:25%; text-align:left; font-size:smaller">
	<?php	if ($totalrecs == 0) echo "(no records)";
            else {	?>
                Showing&nbsp;
        <?php	echo number_format($start + 1, 0);?>
                &nbsp;to&nbsp;
        <?php	$maxnum = $start + $limit;
                if($maxnum > $totalrecs) $maxnum = $totalrecs;
                echo number_format($maxnum,0);?>
                &nbsp;of&nbsp;
        <?php 	echo number_format($totalrecs,0);?>
                &nbsp;matches.
    <?php	}	?>
    	</td>
        <td style="width:50%; text-align:center; font-size:smaller"><i><?php
			if ($showAdmin) {
        		echo "Note: An order with active closing info cannot be hidden until the closing is recorded.";
			} else {
				echo "&nbsp;";
			} ?></i>
        </td>
        <td style="width:25%; text-align:right">
        	<input type="submit" name="cmdFirstTop" id="cmdFirstTop" 	value="|<" />&nbsp;
        	<input type="submit" name="cmdPrevTop" 	id="cmdPrevTop" 	value="<" />&nbsp;
        	<input type="submit" name="cmdNextTop" 	id="cmdNextTop" 	value="&gt;" />&nbsp;
        	<input type="submit" name="cmdLastTop" 	id="cmdLastTop" 	value="&gt;|" />
        </td>
    </tr>
</table>
<?php
if ($totalrecs == 0) { ?>
  <p style="text-align:center">There are no orders matching your search criteria.</p>
<?php
} else {	

	if ($ut == "Public User" && $filter == "Payment Due") { ?>
  <p style="text-align:center; color:red; font-weight:bold; font-size:120%; margin-top:5px">
  	No work can be done on these orders until payment is received.
  </p><?php
  	} ?>

<table class="main" style="width:99%">
	<tr>
		<th onclick="HeadingSort('Number')" style="height:25px">Order #</th>
        <th onclick="HeadingSort('Report')">Report</th>
<?php
	if ($filter != "Chargebacks") {	?>
        <th>Extras</th><?php
    } ?>
<?php
	if ($sort == "Credit Card" || $searchType == "Last 4 of CC") { ?>
    	<th onclick="HeadingSort('Order Status')">Status</th>
        <th style="width:65px" onclick="HeadingSort('Paid')">Trans Date</th>
		<th>Card Holder</th>
		<th style="width:30px; padding-right:5px; text-align:center">Last 4</th>
		<th style="padding-right:5px; text-align:right">Amount</th>
		<th style="width:75px">Charge Status</th>
		<th>Reference</th>
        <th onclick="HeadingSort('Home')">Home/Unit</th><?php

	} else { 
		// NOT last4 of credit card 
		if ($filter == "Payment Due" || $sort == "How Paid") { ?>
			<th style="padding-right:5px" onclick="HeadingSort('How Paid')">Payment By</th><?php
		}
		// The next columns shown are determined by $aryColumns
		if (!array_key_exists($filter, $aryColumns)) {
			trigger_error("Filter " . $filter . " is not in aryColumns.");
		} else {
			$a = $aryColumns[$filter];
			foreach($a as $i => $col) {
				switch($col) {
				case "Status": ?>				
			    	<th onclick="HeadingSort('Status')">Status</th><?php
			    	break;
			    case "Ordered": ?>	
			        <th style="width:65px" onclick="HeadingSort('Entered')">Ordered</th><?php
			        break;
			    case "Paid": ?>	
			        <th style="width:65px" onclick="HeadingSort('Paid')"><?php
			        if ($filter == "Chargebacks") echo "Charged";
			        else echo "Appr/Paid";?></th><?php
			        break;
			    case "Due": ?>
			        <th style="width:65px" onclick="HeadingSort('Due Date')">Due By</th><?php
			    	break;
			    case "Closing": ?>
			        <th style="width:65px" onclick="HeadingSort('Closing')">Closing</th><?php
			        break;
			    case "Delivered": ?>
			        <th style="width:65px" onclick="HeadingSort('Delivered')">Delivered</th><?php
			    	break;
			    case "Cancelled": ?>
			        <th style="width:65px" onclick="HeadingSort('Cancelled')">Cancelled</th><?php 
			        break;
			    case "Chargeback": ?>
			    	<th onclick="HeadingSort('Cgbk Case')">Case Number</th>
			    	<th style="width:65px" onclick="HeadingSort('Cgbk Date')">Cgbk Date</th>
			    	<th style="width:65px" onclick="HeadingSort('Cgbk Repaid')">Repaid</th><?php
			    	break;
			    case "Insp Status": ?>
			    	<th>Insp Status</th><?php
			    	break;
			    case "Card": ?>
					<th style="padding-right:5px; text-align:center">Last4/Ck#</th><?php
					break;
				case "Amt": ?>
					<th>Amount</th><?php
					break;
			    case "Critical": ?>
			        <th style="padding-right:5px">Critical</th><?php
			    	break;
				} // end switch
			} // end foreach col in array
		} // end of in aryColumns	
	
		// All selections get the ones that follow 
if ($filter != "Critical Orders" & !($filter == "Chargebacks" && $sort == "Requestor")) {	?>
		<th style="padding-right:5px" onclick="HeadingSort('Assn.')">Association</th><?php
} ?>
        <th onclick="HeadingSort('Home')">Home/Unit</th><?php
        
		if ($ut == "Public User") { ?>
			<th onclick="HeadingSort('My Role')">My Role</th><?php
		} else { 
			if ($filter == "Chargebacks") { ?>
	        	<th onclick="HeadingSort('Payor Name')">Cardholder</th><?php
	        	if (substr($searchType, 0, 5) == "Rqstr" || $sort == "Requestor") { ?>
	        		<th onclick="HeadingSort('Requestor')">Requestor</th><?php
	        	} 
			} else {
				if ($searchType == "Payor Name" || $sort == "Payor Name") { ?>      
	        		<th onclick="HeadingSort('Payor Name')">Payor Name</th><?php
	        	} elseif (substr($searchType, 0, 5) == "Rqstr" || $sort == "Requestor") { ?>
	        		<th onclick="HeadingSort('Requestor')">Requestor</th><?php
	        	} ?>
	    		<th style="text-align:center">Action</th><?php
				if ($showAdmin) { ?>
					<th><?php
		            	if ($filter == "Unclosed") echo 'Close';
						else echo 'Hide';?>
		            </th><?php
		        }
		    }
		} 
	} ?>
    </tr>
    
<?php    
    $conn = ConnectDB(); 
/*
	Create the chargebacks temp table.
	Table name is chargebacks_list. It contains pfp_ord, pfp_pnref, pfp_cgbk_code, pfp_cgbk_date,
	  and pfp_cgbk_paid.
	REMEMBER: temporary tables are dropped when connection is closed. This table must be
	  re-created when printing the list of orders.
*/
	$sql = 'DROP TEMPORARY TABLE IF EXISTS chargebacks_dates, chargeback_list';
	$qry = mysqli_query($conn, $sql);
	
	$sql = 'CREATE TEMPORARY TABLE chargebacks_dates AS '
		.	'SELECT pfp_ord AS pfp_ordID, MAX(pfp_time) AS pfp_dte FROM pfp_data '
		.	'WHERE pfp_cgbk_case > "" '
		.	'GROUP BY pfp_ord';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = "Unable to create chargebacks_dates table:\r\n"
			. " Err: " . mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n";
		trigger_error($txt);
		$err = "Failed to retrieve necessary data. Contact Tech Support.";
		
	} else {
		$sql = 'CREATE TEMPORARY TABLE chargebacks_list AS '
			.	'SELECT pfp_ord, pfp_cgbk_case, pfp_cgbk_date, pfp_cgbk_paid FROM pfp_data '
			.	'INNER JOIN chargebacks_dates ON pfp_ord = pfp_ordID AND pfp_time = pfp_dte '
			.	'ORDER BY pfp_ord';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$txt = "Unable to create chargebacks_list table:\r\n  Err: "
				. mysqli_error($conn) . "\r\n  SQL: " . $sql . "\r\n";
			trigger_error($txt);
			$err = "Failed to retrieve necessary data. Contact Tech Support.";
		}
	}

	// Create the create the critical_days table.
	// REMEMBER: temporary tables are dropped when connection is closed.
	$sql = "CALL CriticalDays_Create()";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = "Failed to create critical_days table for detail:\n  Error: "
			. mysqli_error($conn);
		trigger_error($txt);
		mysqli_close($conn);
		die("<br>Failed to retrieve necessary data. Contact Tech Support.");
	}
	
	$sql =	'SELECT orders.*, lender_forms.lender_short, lender_uploads.uploads_bank, '
		.	'inspections.*, addendums.adden_form, '
		.	'cam.cam_code, cam.cam_admin_fee_tracking, cam.cam_use_submit_step, '
		.	'pfp_cgbk_case, pfp_cgbk_date, pfp_cgbk_paid, '
		.	'products.prod_display_name, '
		.	'ca1.ca_name AS assnName, ca1.ca_alias as alias, '
		.	'users.user_last AS enteredbyname, users.user_email as enteredbyemail, '
		.	'lu_order_status.list_order AS statusOrder, '
		.	'IF(ord_rqstr_id = ' . $user . ' OR ord_rqstr_email = "' . $ue . '", 1,'
		.	 ' IF(ord_ship_email = "' . $ue . '", 2,'
		.	  ' IF(ord_payor_email = "' . $ue . '", 3,'
		.	   ' IF(INSTR(ord_addl_emails, "' . $ue . '") > 0, 4, 5'
		.	')))) AS user_role, '
		.	'IF(crit_days IS NULL, 999, IF(crit_days < 0, -1, IF(crit_days = 0, 0,'
		.	' IF(crit_days = 1, 1, 2)))) AS crit_days';
	
	$sql .=	' FROM orders '
		.	'LEFT JOIN lender_forms ON orders.ord_lender_id = lender_forms.lender_id '
		.   'LEFT JOIN lender_uploads ON orders.ord_id = lender_uploads.uploads_ord '
		.	'LEFT JOIN users ON orders.ord_rqstr_id = users.user_id '
		.	'LEFT JOIN inspections ON orders.ord_id = inspections.insp_ord_id '
		.	'LEFT JOIN addendums ON orders.ord_adden_id = addendums.adden_id '
		.	'INNER JOIN cam ON orders.ord_cam = cam.cam_id '
		.	'INNER JOIN ca1 ON orders.ord_ca = ca1.ca_id '
		.	'INNER JOIN products ON orders.ord_prod_id = products.prod_id '
		.	'LEFT JOIN lu_order_status ON orders.ord_status = lu_order_status.lu_value '
		.	'LEFT JOIN chargebacks_list ON orders.ord_id = pfp_ord '
		.	'LEFT JOIN critical_days ON ord_id = crit_id ';
		  
    $sql .= $where;
    
    $str = '';
    if ($CAMSort == 'Y') $str .= "cam_code ASC, ";
    if (!array_key_exists($sort, $arySort)) {
    	trigger_error("Key '" . $sort . "' is not in arySort");
    	$str .= "ord_entered_time";
    } else {
    	$str .= $arySort[$sort];
    }
    if ($direction == "Ascending") $str = str_replace(" DESC", " ASC", $str);
    else $str = str_replace(" ASC", " DESC", $str);
    
    $str = " ORDER BY " . $str;
    $sql .= $str;
    $sql .=	" LIMIT " . $start . "," . $limit;

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = mysqli_error($conn);
		mysqli_close($conn);
		trigger_error("Could not retrieve orders for list:\n  Error: " 
			. $txt . "\n  SQL: " . $sql . "\n");
		$err = "Could not retrieve orders.  Please try again later.<br>" 
			. "If the problem persists, please contact Tech Support.";
		die($err);
		
	} else {
		// Get the data.
		while ($row = mysqli_fetch_assoc($qry)) {
			extract($row); 
			if (is_null($pfp_cgbk_case)) $pfp_cgbk_case = '';
			$lend_there = true;
			$blank_there = true;
			$misc_there = true;
			$insp_there = true;
			$formspath = $siteroot . "/clients/" . $cam_code . "/" . $ord_ca . "/forms/"
				. str_pad($ord_id, 8, "0", STR_PAD_LEFT);
			if ($ord_lender_id > -1) {
				$lend_there = is_file($formspath . "_Lender.pdf");
				clearstatcache(true);
			}
			if ($ord_lender_id == 0) {
				$blank_there = is_file($formspath . "_BlankLender.pdf");
				clearstatcache(true);
			} 
			if ($ord_misc_id > -1) {
				$misc_there = is_file($formspath . "_Misc.pdf");
				clearstatcache(true);
			} 
			if ($ord_inspect_id > -1 && $insp_report == "Y") {
				$insp_there = is_file($formspath . "_Inspection.pdf");
				clearstatcache(true);
			} 
			$cgbk = strlen($pfp_cgbk_case) > 0;
			?>
<!-- NOTE:  Row background color should change based on specific criteria. 
			Rush, Hardcopy, -->
				
	<tr<?php 
			if ($ord_rush == 'Y') 						
				echo ' style="background-color:#F9F"';
			elseif ($ord_print == 'Y') 						
				echo ' style="background-color:#6CF"';
			elseif ($ord_rush == "Y" && $ord_print == "Y") 	
				echo ' style="background-color:#C9F"';
				
			elseif ($ut != "Public User") {
				if (strlen($ord_archive_file) > 0) 					
						echo ' style="background-color:#999"';
				elseif ($ord_status == "Refund Due") 			
					echo ' style="background-color:#9F3"';
				elseif ($ord_status != "Cancelled" 
					&& $ord_status != "Delivered" 
					&& date('Y-m-d', strtotime($ord_entered_time . " + 7 days")) 
						< date('Y-m-d', time()) )
					echo ' style="background-color:#FF9"';
				elseif ($ord_home_blocked == 'Y') 				
					echo ' style="background-color:#FC9"';
			}
	?>>
		<td style="height:22px; padding-right:5px">
        	<a href="javascript: Selected(<?php echo $ord_id;?>)"><?php echo $ord_number;?></a>
        </td>
        
        <td style="padding-right:5px"><?php
			$txt = '';
			if ($ord_report_type == "Custom") $txt .= $prod_display_name;
			else $txt .= $ord_report_type;
			if ($ord_update_for > '') $txt .= " Update";
			echo $txt;?>
        </td>

<?php
	if ($filter != "Chargebacks") { ?>
        <td style="padding-right:5px"><?php
			$txt = '';
			if ($ord_lender_id > -1) {
				if ($ord_lender_id == 0) {
					$txt = $uploads_bank;
					if (strlen($txt) > 23) $txt = substr($txt, 0, 22) . "..";
					$txt = "Manual Lender Form -<br>" . $txt;
				} else {
					$txt = $lender_short;
					if (strlen($txt) > 23) $txt = substr($txt, 0, 22) . "..";
					$txt = "Lender SmartForm -<br>" . $txt . " (" . $ord_lender_id . ")";
				}
			}
			if ($ord_adden_id > 0) {
				if ($txt > '') $txt .= '<br>';
				$txt .= $adden_form;	
			}
			if ($ord_misc_id > 0) {
				if ($txt > '') $txt .= '<br>';
				$txt .= "Special Doc";	
			}
			if ($ord_inspect != "N") {
				if ($txt > '') $txt .= '<br>';
				$txt .= 'Inspection';	
			}
			if ($ord_payment_method == "(No Charge)") {
				if ($txt > '') $txt .= '<br>';
				$txt .= 'No Charge';
			}
			echo $txt . '&nbsp;';?>
        </td><?php
	} ?>

<?php
			
	// If search is for last 4, show CC info and street address.  
	// Otherwise, show dates, association and street address.	
 	if ($sort == "Credit Card" || $searchType == "Last 4 of CC") { ?>
 		<td style="padding-right:5px"><?php
			if ($ord_status == "On Hold") {
				echo '<span style="color:red"><b>On Hold</b></span>';
			} elseif ($cgbk) {
				echo '<span style="color:red"><b>Chargeback</b></span>';
			} else {
				echo $ord_status;
			} ?>
 		</td>
		<td style="padding-right:5px"><?php
			if (GoodDate($ord_payment_time)) echo date('m-d-y', strtotime($ord_payment_time));
			else echo '&nbsp;'; ?>
		</td>
		<td style="padding-right:5px"><?php
       		if ($ord_payor_name > '') echo $ord_payor_name;
        	else echo $ord_rqstr_name;?>
        </td>	    
        <td style="text-align:center; padding-right:5px">
        	<?php echo "-" . $ord_cc_last4; ?>
        </td>
		<td style="padding-right:5px; text-align:right"><?php
			echo number_format($ord_fee_total, 2);?>
		</td>
		<td style="padding-right:5px"><?php
			if ($ord_cc_refund > '') {
				if ($ord_fee_refunded == ($ord_fee_paid * -1)) {
					echo "Full Refund";
				} else {
					echo "Partial Credit";
				}
			} elseif ($ord_cc_charge > '') {
				echo "Charged";
			} elseif ($ord_cc_hold > '') {
				echo "Approved";
			} else {
				echo '&nbsp;';
			} ?>
		</td>
		<td style="padding-right:5px"><?php
			if ($ord_cc_refund > '') echo $ord_cc_refund;
			elseif ($ord_cc_charge > '') echo $ord_cc_charge;
			elseif ($ord_cc_hold > '') echo $ord_cc_hold;
			else echo '&nbsp;'; ?>
		</td>
		
		<td style="padding-right:5px"><?php
			echo trim($ord_home_house . " " . $ord_home_street . " " . $ord_home_unit);?>			
		</td>
<?php
	} else { 
		// search_type NOT Last 4 of CC
		
		if ($filter == "Payment Due" || $sort == "How Paid") { ?>
			<td style="padding-right:5px">
				<?php echo $ord_payment_method; ?>
			</td><?php
		}

// The next columns shown are determined by $aryColumns
if (array_key_exists($filter, $aryColumns)) {
	$a = $aryColumns[$filter];
	foreach($a as $i => $col) {
		switch($col) {
		case "Status": ?>				
	    	<td style="padding-right:5px"><?php 
				if ($ut == "Public User") {
					if ($ord_status == "Payment") {
						echo '<span style="color:red; font-weight:bold">Payment Needed</span>';
					} elseif ($ord_status == "Cancelled") {
						echo '<b>Cancelled</b>';
					} elseif ($ord_status == "Delivered" || $ord_status == "Refund Due") {
						echo 'Completed';
					} elseif ($ord_status == "On Hold") {
						echo '<span style="color:red"><b>On Hold</b></span>';
					} elseif ($ord_status == "Inspection") {
						echo 'Awaiting Inspection';
					} elseif ($ord_status != "Bank Form" || $ord_lender_id > 0) {
						echo 'Processing';
					} else {
						if ($blank_there) echo 'Completing Manual Form';
						else echo '<span style="color:red; font-weight:bold">Need Bank Form</span>';
					}
				} else {
					if ($ord_status == "On Hold") {
						echo '<span style="color:red"><b>On Hold</b></span>';
					} elseif ($cgbk) {
						echo '<span style="color:red"><b>Chargeback</b></span>';
					} else {
						echo $ord_status;
					}
				} ?>
	        </td><?php
	    	break;
	    	
	    case "Ordered": ?>	
	        <td style="padding-right:5px">
	        	<?php echo date('m-d-y', strtotime($ord_entered_time));?>
	        </td><?php
	        break;
	        
	    case "Paid": ?>	
			<td style="padding-right:5px"><?php
				if (GoodDate($ord_payment_time)) echo date('m-d-y', strtotime($ord_payment_time)); 
				echo '&nbsp;'; ?>
			</td><?php
	        break;
	        
	    case "Due": ?>
	    	<td style="padding-right:5px"><?php
	    		if (GoodDate($ord_due_date)) echo date('m-d-y', strtotime($ord_due_date));
	    		else echo '&nbsp;'; ?>
	        </td><?php
	    	break;
	    	
	    case "Closing": ?>
			<td style="padding-right:5px"><?php	
				if (GoodDate($ord_closing_date)) echo date('m-d-y', strtotime($ord_closing_date));
				else echo '&nbsp;'; ?>
			</td><?php
			break;
			
	    case "Delivered": ?>
	        <td style="padding-right:5px"><?php
				if (GoodDate($ord_delivered_time)) echo date('m-d-y', strtotime($ord_delivered_time));
				else echo '&nbsp;';?>
	        </td><?php
	    	break;
	    	
	    case "Cancelled": ?>
	        <td style="padding-right:5px"><?php
				if (GoodDate($ord_cancelled_time)) echo date('m-d-y', strtotime($ord_cancelled_time));
				else echo '&nbsp;';?>
	        </td><?php
	        break;
	        
	    case "Chargeback": ?>
	    	<td><?php echo $pfp_cgbk_case;?></td>
	    	<td><?php if (GoodDate($pfp_cgbk_date)) echo date('m-d-y', strtotime($pfp_cgbk_date));
	    			else echo '&nbsp;'?></td>
	    	<td><?php if (GoodDate($pfp_cgbk_paid)) echo date('m-d-y', strtotime($pfp_cgbk_paid));
	    			else echo '--';?></td><?php
	    	break;
	    	
	    case "Insp Status": ?>
	    	<td><?php 
			if (strlen($insp_status) == 0) echo '&nbsp;';
			elseif ($insp_status == 0) echo 'Not Assigned';	    	
			elseif ($insp_status == 1) echo 'Assigned';
	    	elseif ($insp_status == 3) echo 'Awaiting Report';
	    	elseif ($insp_status == 5) echo 'Completed';
	    	elseif ($insp_status == 9) echo 'Cancelled';?>
	    	</td><?php
	    	break;
	    	
	    case "Card": ?>
			<td style="padding-right:5px; text-align:center"><?php
				if ($ord_cc_last4 > '') echo $ord_cc_last4;
				elseif ($ord_ck_number > '') echo $ord_ck_number;
				else echo '&nbsp;'; ?>
			</td><?php
			break;
			
		case "Amt": ?>
			<td style="text-align:right">
				<?php echo number_format($ord_fee_balance_due * -1, 2); ?>
			</td><?php
			break;
			
	    case "Critical": ?>
	        <td style="padding-right:5px"><?php
	        	if ($crit_days == 999) echo '&nbsp;';
	        	elseif ($crit_days == -1) echo
	        		'<span style="color:red"><b>Past Due</b></span>';
	        	elseif ($crit_days == 0) echo
	        		'<span style="color:red"><b>Today</b></span>';
	        	elseif ($crit_days == 1) echo
	        		'<span style="color:red"><b>Tomorrow</b></span>';
	        	else echo '--'; ?>
	        </td><?php
	    	break;
			
		} // end switch
	} // end foreach col in array
} // end of array key exists

if ($filter != "Critical Orders" && !($filter == "Chargebacks" && $sort == "Requestor")) { ?>
        <td style="padding-right:5px"><?php 
			if ($alias > '') $txt = $alias; else $txt = $assnName;
			if (strlen($txt) > 28) $txt = substr($txt, 0, 26) . "..";
			if ($ut == "Public User") {
				echo $txt;
			} else { ?>
            <a href="javascript: Action('Assn', '<?php echo $ord_ca;?>')"><?php echo $txt;?></a><?php
			} ?>
        </td><?php
} ?>       
       
        <td style="padding-right:5px"><?php 
			$txt = trim($ord_home_house . " " . $ord_home_street . " " . $ord_home_unit);			
			if ($ut == "Public User") {
				echo $txt;
			} else { ?>
            <a href="javascript: Action('Home', '<?php echo $ord_home;?>')"><?php echo $txt;?></a><?php
			} ?>
        </td><?php
        
		// Do not show last two columns for Public Users.
		if ($ut == "Public User") {	
			if ($user_role == 1)		$txt = "Requestor";
			elseif ($user_role == 2)	$txt = "Recipient";
			elseif ($user_role == 3)	$txt = "Payor";
			elseif ($user_role == 4)	$txt = "Cc:";
			else 						$txt = "&nbsp;"; ?>
	        <td style="padding-right:5px"><?php echo $txt;?></td>    
<?php
	    } else { 
	    	// not a public user 
	    	if ($filter == "Chargebacks") { ?>
		        <td style="padding-right:5px"><?php
	        		echo $ord_payor_name; ?>
		        </td><?php
		        if ($sort == "Requestor" || substr($searchType, 0, 5) == "Rqstr") { ?>
			        <td style="padding-right:5px"><?php
		        		echo $ord_rqstr_name; ?>
			        </td><?php
			    }
	    	
	    	} else {
	    		if ($searchType == "Payor Name" || $sort == "Payor Name") { ?>
		        <td style="padding-right:5px"><?php
	        		echo $ord_payor_name; ?>
		        </td><?php
	        	} elseif (substr($searchType, 0, 5) == "Rqstr" || $sort == "Requestor") { ?>
			        <td style="padding-right:5px"><?php
		        		echo $ord_rqstr_name; ?>
			        </td><?php
			    }
	        } 
	        
	        if ($filter != "Chargebacks") { ?>
	        
	        <td style="text-align:center"><?php		// Only certain user types can process orders.
			$txt = '--';
			$goto = 'N';
			$myID = $ord_id;
			
			switch ($ord_status) {
				case "New":	
					if ($cam_use_submit_step == "Y") {
						if ($_SESSION['sn_can_submit'] == 'Y') {
							$txt = "Submit";
							$goto = 'Y';
						}
					} elseif ($_SESSION['sn_can_approve'] == 'Y') {
						$txt = "Approve";
						$goto = 'Y';
					}
					break;
					
				case "Payment":
					$txt = 'Reminder';
					$goto = 'Y';
					break;
					
				case "Submitted":
					if ($_SESSION['sn_can_approve'] == 'Y') {
						$txt = "Approve";
						$goto = 'Y';
					}
					break;
					
				case "Approved":
					if ($_SESSION['sn_can_deliver'] == 'Y') {
						if ($ord_lender_id > -1 && !$lend_there) {
							$txt = "(lender)";
							$goto = "N";
						} elseif ($ord_misc_id > -1 && !$misc_there) {
							$txt = "(misc)";
							$goto = "N";
						} elseif ($ord_inspect_id > -1 && !$insp_there) {
							$txt = "(insp)";
							$goto = "N";
						} else {
							$txt = "Pick Docs";
							$goto = 'Y';
						}
					}
					break;
					
				case "Pick Docs":
					if ($ord_print == 'Y') {
						if ($_SESSION['sn_can_print'] == 'Y') {
							$txt = "Download";
							$goto = 'Y';
						}
					} elseif ($_SESSION['sn_can_deliver'] == 'Y') {
						$txt = "Deliver";
						$goto = 'Y';
					}
					break;
				
				case "Downloaded":
					if ($ord_print == 'Y' && $_SESSION['sn_can_print'] == 'Y') {
						$txt = "Print";
						$goto = 'Y';
					}
					break;
					
				case "Printed":
					if ($_SESSION['sn_can_ship'] == 'Y') {
						$txt = "Ready";
						$goto = "Y";
					}
					break;
					
				case "Ready":
					if ($ord_print == 'Y' && $_SESSION['sn_can_ship'] == 'Y') {
						$txt = "Ship";
						$goto = 'Y';
					} elseif ($ord_print == 'N' && $_SESSION['sn_can_deliver'] == 'Y') {
						$txt = "Deliver";
						$goto = 'Y';
					}
					break;
					
				case "Pickup":
					if ($ord_print == 'Y' && $_SESSION['sn_can_ship'] == 'Y') {
						$txt = "Deliver";
						$goto = 'Y';
					}
					break;
					
				case "Delivered":
					if ($ord_fee_balance_due > 0 && $_SESSION['sn_can_pay'] == 'Y') {
						$txt = "Receive";
						$goto = 'Y';
						
					} elseif ($_SESSION['sn_can_deliver'] == 'Y') {
						if ($ord_print == 'Y') $txt = "Email";
						else $txt = "Resend";
						$goto = 'Y';
					}
					break;
					
				case "On Hold":
					// Option removed 2020-08-28.
					$txt = '';
					$goto = '';
					break;
					
				case "Cancelled":
					// Don't allow restoring, at all.
					/*
					if ($_SESSION['sn_user_type'] == "System Admin" 
					|| $_SESSION['sn_user_type'] == "Client Admin") {
						// Can it be restored?  NOT if already refunded.
						if ($ord_fee_refunded == 0) { 
							$txt = "Restore";
							$goto = 'Y';
						}
					} */
					break;
					
				case "Inspection":
					if ($ord_inspect_id == -1) {
						$txt = 'ERROR';
						$goto = 'N';
					
					} elseif ($insp_status == 3 || 
						($insp_status != 9  && $insp_report == "P")) {
							$myID = $ord_id;
							$txt = "Report";
							$goto = "Y";
							
					} else {
						$myID = $ord_inspect_id;
						$txt = "Details";
						$goto = 'Y';
						
						if ($_SESSION['sn_can_inspect'] == 'Y') {
							if ($insp_status == 0) {
								$txt = "Assign";
							} elseif ($insp_status == 1) {
								$txt = "Enter";
							}
						}
					}
					break;
					
				case "Refund Due":
					if ($_SESSION['sn_can_pay'] == "Y") {
						$txt = "Pay";
						$goto = "javascript: EnterRefund(" . $ord_id . ")";
					}
					break;
			} // end of switch
			
			if (strlen($ord_archive_file) > 0) {
				$goto = "N";
				$txt = "(Archived)";
			}
			
			if ($goto == 'N') { 
				echo $txt;
				
			} elseif ($goto == 'Y') { 
				?><a href="javascript: Action('<?php 
					echo $txt . "'," . $myID;?>)"><?php echo $txt;?></a>

<?php		} else { 	
				?><a href="<?php echo $goto;?>"><?php echo $txt;?></a>
<?php		} ?>
		</td>
        
<?php
	} // end of not Chargebacks
	
	if ($showAdmin) { ?>
        
        <td style="text-align:center">
<?php			if (strlen($ord_archive_file) > 0) {
					echo '--';
				} elseif ($cam_admin_fee_tracking == "Y" && $ord_admin_xfer_flag == "P"
					&& $ord_status != "Cancelled") {
					?><a href="javascript: AdminFee('<?php echo $ord_id;?>')">C</a><?php
				} elseif ($ord_display == "N") {
					?><a href="javascript: ShowHide('<?php echo $ord_id;?>', 'S')">U</a><?php
					
				} elseif ($ord_status == "Cancelled" ||
						($ord_status == "Delivered" || $ord_fee_balance_due == 0 
						 && $ord_admin_xfer_flag != "P")) { 
					?><a href="javascript: ShowHide('<?php 
						echo $ord_id . "', 'H', '" . $ord_number . "', '" . $ord_update_for . "'";
					?>)">H</a><?php
				} else {
					echo '--';
				}
?>
		</td>
<?php
			} // end of if showadmin
		} // end of not public user 
    } // end of not last 4 of cc
?>
    </tr>
    
<?php	} // end of while records returned ?>
	</table>
<?php
	}	// end of good query
} // end of records > 0
?>

<table id="navBot" style="width:99%; border-style: none; border-spacing: 0px; padding: 0px">
    <tr style="vertical-align:bottom">
    	<td style="height:35px; width:25%; font-size:smaller">
		<?php	if ($totalrecs == 0) echo "(no records)";
				else {	?>
        			Showing&nbsp;
			<?php	echo number_format($start + 1, 0);?>
            		&nbsp;to&nbsp;
			<?php	$maxnum = $start + $limit;
					if($maxnum > $totalrecs) $maxnum = $totalrecs;
					echo number_format($maxnum,0);?>
                    &nbsp;of&nbsp;
			<?php 	echo number_format($totalrecs,0);?>
            		&nbsp;matches.
        <?php	}	?>
        </td>
    	<td style="width:25%; text-align: center"><a href="javascript: SubmitIt('cancel')">Back</a></td>
    	<td style="width:25%; text-align: center"><a href="#top">Top</a></td>
    	<td style="width:25%; text-align: right">
            <input type="submit" name="cmdFirstBottom" id="cmdFirstBottom" 	value="|<" />&nbsp;
            <input type="submit" name="cmdPrevBottom" 	id="cmdPrevBottom" 	value="<" />&nbsp;
            <input type="submit" name="cmdNextBottom" 	id="cmdNextBottom" 	value="&gt;" />&nbsp;
            <input type="submit" name="cmdLastBottom" 	id="cmdLastBottom" 	value="&gt;|" />
        </td>
    </tr>
</table>

</form>

<script type="text/javascript">

	var ret		= "<?php echo $return;?>";
	var beg 	= <?php echo $start;?>;
	var page	= <?php echo $page;?>;
	var pages	= <?php echo $pages;?>;
	var num 	= <?php if(isset($totalrecs)) echo $totalrecs; else echo 0;?>;
	var lim 	= <?php echo $limit;?>;
	var caID 	= <?php echo $assn;?>;
	var homeID 	= <?php echo $home;?>;
	var UID		= <?php echo $user;?>;
	var fltr	= "<?php echo $filter;?>";
	var ut		= "<?php echo $ut;?>";
	var cam		= <?php echo $cam;?>;
	var states	= "<?php if ($showStates) echo "Y"; else echo "N";?>";
	
//	if (ret > '') alert(ret);

	if (page == 1) {
		document.getElementById("cmdFirstTop").disabled = "disabled";
		document.getElementById("cmdFirstBottom").disabled = "disabled";
		document.getElementById("cmdPrevTop").disabled = "disabled";
		document.getElementById("cmdPrevBottom").disabled = "disabled";
	}
	
	if (page == pages) {
		document.getElementById("cmdLastTop").disabled = "disabled";
		document.getElementById("cmdLastBottom").disabled = "disabled";
		document.getElementById("cmdNextTop").disabled = "disabled";
		document.getElementById("cmdNextBottom").disabled = "disabled";
	}
	
	if (ut == "Public User") {
		document.getElementById('assnRow').style.display = "none";
		document.getElementById('recsperpage').style.display = "none";
	}
	
	if (num == 0) {
		document.getElementById("navTop").style.display = "none";
		document.getElementById("navBot").style.display = "none";
		
		var firstpass = "<?php echo $firstpass;?>";
		
		if (firstpass == "Y") {
			if (fltr == "All") {
				if (ut == "Public User")	alert("You have no previous orders.");
				else if (homeID > 0) 		alert("There are no orders for that home.");
				else if (caID > 0)			alert("There are no orders for that association.");
				else if (UID > 0)			alert("There are no orders for that user.");
				else if (cam > 0)			alert("There are no orders for your company."); 
				SubmitIt('cancel');
			}
			
		} else {
			alert("No orders meet your search criteria.");
		}
	}
	
	if (states == "N") {
		document.getElementById('statescol').style.display = "none";
	}
	
	if (document.getElementById("saveCookie").value == 'Y') {
		document.getElementById("saveCookie").value = 'N';
		alert ("Updated cookie has been sent.");
	}
	
	if (fltr == "All" || fltr == "Cancelled" || fltr == "Delivered" || fltr == "Hardcopy" 
	|| fltr == "Completed" || fltr == "Updates" || fltr.substr(0, 2) == "w/") {
		document.getElementById('dateFilterCol').style.display = "table-cell";
		if (document.getElementById('filterYear').value == 0) {
			document.getElementById('filterMonth').disabled = true;
		}
	} else {
		document.getElementById('filterMonth').value = 0;
		document.getElementById('filterYear').value = 0;
		document.getElementById('dateFilterCol').style.display = "none";
	}
	
	document.getElementById('searchFor').focus();	
	document.getElementById('action').value = '';
	
</script>

 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
