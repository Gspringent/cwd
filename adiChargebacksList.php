<?php
include_once("adiInclude.php");
include_once("adiIncludeEmails.php");
SessionSet(false, "adiChargebacksList");

/*
	This page shows a list of chargebacks that can be filtered by unpaid, working 
	  with ADI, paid, or all. Results can be sorted by various criteria and search
	  function is provided.
	No editing of a chargeback is done on this page. User can select a specific 
	  chargeback to view its details on page adiChargebackInfo. That page allows for 
	  changing status of the chargeback and unblocking any blocked users. 
	
	2022-09-22
		Format changes to make list less crowded.
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2020-06-11
		Corrected SessionSet page name. Added filter type to page header.
	2020-05-25
		Additional unset for sn_ckbk_order.
	2020-05-19
		Added unsets for chargeback session vars.
	2020-04-08
		Filters not working properly. Fixed.
	2019-11-08
		Final revisions.
	2019-11-04
		Created by Bruce.
*/

// Test for active session:
if (!isset($_SESSION['sn_user_type']) || $_SESSION['sn_user_type'] != "System Admin") {
	die("ChargebacksList: Restricted access.");
}

unset($_SESSION['cgbk']);
unset($_SESSION['sn_cgbk_rqstr']);
unset($_SESSION['sn_cgbk_card']);
unset($_SESSION['sn_cgbk_agent']);
unset($_SESSION['sn_cgbk_emails']);
unset($_SESSION['sn_cgbk_order']);

PagePut('adiChargebacksList.php');

$err = '';
$msg = '';
$numrecs = 0;

// Get the settings.
$action = NullPost('action');
$editrec = NullPost('editrec');

if (isset($_SESSION['cgbk_filter'])) 	$filter = $_SESSION['cgbk_filter'];
else $filter = NullPost('filter', 'Unpaid');

if (isset($_SESSION['cgbk_sortBy'])) 	$sortBy = $_SESSION['cgbk_sortBy'];
else $sortBy = NullPost('sortBy', 'Cgbk Date');	

if (isset($_SESSION['cgbk_sortDir'])) 	$sortDir = $_SESSION['cgbk_sortDir'];
else $sortDir = NullPost('sortDir', 'DESC');

if (isset($_SESSION['cgbk_searchFor']))	$searchFor = $_SESSION['cgbk_searchFor'];
else $searchFor = NullPost('searchFor');

if (isset($_SESSION['cgbk_searchFld'])) 	$searchFld = $_SESSION['cgbk_searchFld'];
else $searchFld = NullPost('searchFld', 'Order ID');

$aryFilter = array();
	$aryFilter['Unpaid'] = 'pfp_cgbk_paid IS NULL';
	$aryFilter['Working'] = 'pfp_cgbk_paid IS NULL AND pfp_cgbk_work = "Y"';
	$aryFilter['Paid'] = 'pfp_cgbk_paid IS NOT NULL';
	$aryFilter['All'] = '1 = 1';  	// pfp_result = 'Ok' AND pfp_cgbk_date IS NOT NULL 
									// is the default filter for all queries.
$arySort = array();
	$arySort['Order ID'] 	= 'pfp_ord ASC';
	$arySort['Charge Date'] = 'pfp_time ASC';
	$arySort['Cgbk Date'] 	= 'pfp_cgbk_date ASC';
	$arySort['Paid Date'] 	= 'pfp_cgbk_paid ASC, pfp_ord ASC';
	$arySort['Cardholder'] 	= 'pfp_return ASC, pfp_cgbk_date ASC';
	$arySort['Agent'] 		= 'pfp_agent_name ASC, pfp_cgbk_date ASC';
	$arySort['Requestor'] 	= 'ord_rqstr_name ASC, pfp_cgbk_date ASC';
	$arySort['Card Last 4'] = 'pfp_last4 ASC, pfp_cgbk_date ASC';
	$arySort['Case Number'] = 'pfp_cgbk_case ASC, pfp_cgbk_date ASC';

$arySearch = array();
	$arySearch['Order ID'] 		= 'pfp_ord LIKE "%' . $searchFor . '%"';
	$arySearch['Case Number'] 	= 'pfp_cgbk_case LIKE "%' . $searchFor . '%"';
	$arySearch['Card Last 4'] 	= 'pfp_last4 LIKE "%' . $searchFor . '%"';
	$arySearch['All Names'] 	= '(pfp_return LIKE "%' . $searchFor . '%"'
		. ' OR pfp_agent_name LIKE "%' . $searchFor . '%"'
		. ' OR ord_rqstr_name LIKE "%' . $searchFor . '%")';
	$arySearch['All Emails'] 	= '(pfp_card_email LIKE "%' . $searchFor . '%"'
		. ' OR pfp_agent_email LIKE "%' . $searchFor . '%"'
		. ' OR ord_rqstr_email LIKE "%' . $searchFor . '%")';
	$arySearch['All Phones'] 	= '(pfp_card_phone LIKE "%' . $searchFor . '%"'
		. ' OR pfp_agent_phone LIKE "%' . $searchFor . '%"'
		. ' OR ord_rqstr_phone LIKE "%' . $searchFor . '%")';

//$where = "WHERE pfp_result = 'Ok'"
//		.	" AND pfp_cgbk_date IS NOT NULL";
$where = "WHERE pfp_cgbk_date IS NOT NULL";


$where = AddWhere($aryFilter[$filter], $where);

if ($searchFor > '') {
	$where = AddWhere($arySearch[$searchFld], $where);
}

if (strlen($action) == 0) {
	// Get count of records.
	$sql = "SELECT COUNT(*) FROM pfp_data "
		.	"INNER JOIN orders ON pfp_ord = ord_id " . $where;
	$conn = ConnectDB();
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Unable to get count of chargeback records. Let Bruce know.";
		trigger_error("Unable to retrieve data:\n  Error: " . mysqli_error($conn) 
			. "\n  SQL: " . $sql . "\n");
	
	} else {
		$row = mysqli_fetch_row($qry);
		$numrecs = $row[0];
		mysqli_free_result($qry);
	}
	mysqli_close($conn);

} // end of action = ''

if ($action == "edit") {
	if (strlen($editrec) == 0) {
		$msg = "No rec ID passed to edit.";
	} else {
		$_SESSION['cgbk_filter'] = $filter;
		$_SESSION['cgbk_sortBy'] = $sortBy;
		$_SESSION['cgbk_sortDir'] = $sortDir;
		$_SESSION['cgbk_searchFor'] = $searchFor;
		$_SESSION['cgbk_searchFld'] = $searchFld;
		session_write_close();
		header("location: adiChargebackInfo.php?cgbk=" . $editrec);
	}
}

unset($_SESSION['cgbk_filter']);
unset($_SESSION['cgbk_sortBy']);
unset($_SESSION['cgbk_sortDir']);
unset($_SESSION['cgbk_searchFor']);
unset($_SESSION['cgbk_searchFld']);
session_write_close();

if ($action == "close") {
	header("location: adiMain.php");
}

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
<meta http-equiv="Cache-control" content="no-cache">

<title>Chargebacks</title>

<script type="text/javascript" src="adiInclude.js?r=<?php echo mt_rand();?>"></script>

<script type="text/javascript">

var msg = "<?php echo $msg;?>";
var actn = "<?php echo $action;?>";

if (msg > '') alert(msg);

function ClearSearch()
{
	document.getElementById('searchFor').value = '';
	SubmitIt();
}

function EditRec(id)
{
	if (id == undefined) return;
	document.getElementById('editrec').value = id;
	SubmitIt('edit');
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	document.adiChargebacksList.submit();
}
		
</script>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>
<body>
<div class="container">
<form name="adiChargebacksList" action="adiChargebacksList.php" method="post">

<?php 
	if ($filter == 'Working') $txt = "Working With us";
	elseif ($filter == 'Unpaid') $txt = "Unpaid Chargebacks";
	elseif ($filter == 'Paid') $txt = "Paid Chargebacks";
	else $txt = "Chargebacks";
	PageHeader($txt, "Y");
	if ($err > '') { 
		die($err);
	} 
?>

<input type="hidden" name="action" 	id="action"	value="<?php echo $action;?>" />
<input type="hidden" name="editrec"	id="editrec" />

<!-- Put search settings here. -->
<table style="width:99%; border-style:none; border-spacing:0px; padding:0px; margin-top:10px; 
	margin-left:10px; margin-bottom:20px">
	<tr>
		<td>
			<table style="border-style:none">
				<tr>
					<td style="padding-right:3px">Show Me:</td>
					<td>
						<select id="filter" name="filter" onchange="SubmitIt()">
							<?php OptionsFromArray3($aryFilter, $filter);?>
						</select>
					</td>
				</tr>
				<tr>
					<td>Sort:</td>
					<td>
						<select name="sortBy" id="sortBy" onchange="SubmitIt()">
							<?php OptionsFromArray3($arySort, $sortBy);?>
						</select>
						<input type="radio" name="sortDir" id="sortDir" value="ASC" onclick="SubmitIt()"
							<?php if ($sortDir == "ASC") echo ' checked';?>>Ascending
						<input type="radio" name="sortDir" id="sortDir" value="DESC" onclick="SubmitIt()"
							<?php if ($sortDir == "DESC") echo ' checked';?>>Descending
					</td>
				</tr>
				<tr>
					<td style="padding-top:10px">Search:</td>
					<td style="padding-top:10px">
						<select name="searchFld" id="searchFld" onchange="SubmitIt()">
							<?php OptionsFromArray3($arySearch, $searchFld);?>
						</select>&emsp;
						For:
						<input type="text" name="searchFor" id="searchFor" value="<?php echo $searchFor;?>"
							onchange="SubmitIt()" />
						&emsp;<a href="javascript: ClearSearch()">Clear Search</a>
					</td>
				</tr>
			</table>
		</td>
		<td style="vertical-align:top; text-align:right; padding-right:10px">
			<a href="javascript: SubmitIt('close')">Main Menu</a>
		</td>	
	</tr>
</table>

<?php if ($numrecs == 0) { ?>

<p id="norecs" style="text-align:center; color:red; font-weight:bold">
	No chargebacks match the selected criteria.
</p><?php

} else { 
	echo number_format($numrecs,0) . ' Records Found<br>'; ?>
<table id="details" class="main" style="margin-top:15px">
	<tr>
		<th>Order</th>
		<th>Case #</th>
		<th>Charge Date</th>
		<th style="text-align:right; padding-right:15px">Amount</th>
		<th>Cgbk Date</th>
		<th style="text-align:center">Working w/ us?</th>
		<th>Date Paid</th>
		<th style="padding-left:5px; padding-right:5px">Card #</th>
		<th>Cardholder</th>
		<th>Agent</th>
		<th>Requestor</th>
	</tr>
<?php

	$sort = $arySort[$sortBy];
	if ($sortDir == "ASC") {
		$sort = str_replace(" DESC", " ASC", $sort);
	} else {
		$sort = str_replace(" ASC", " DESC", $sort);
	}
	
	$conn = ConnectDB();
	$sql = 'SELECT pfp_data.*, ord_number, ord_rqstr_name FROM pfp_data '
		. 'INNER JOIN orders ON pfp_ord = ord_id '
		. $where . " ORDER BY " . $sort;
//echo $sql;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = "Unable to retrieve chargebacks list:\n  Error: "
			. mysqli_error($conn) . "\n  SQL: " . $sql . "\n";
		trigger_error($txt);
		mysqli_close($conn);
		$txt = "Unable to retrieve chargebacks. See error log.";
		die($txt);
	}
	while ($row = mysqli_fetch_assoc($qry)) {
		extract($row); ?>
	<tr>
		<td>
			<a href="javascript: EditRec(<?php echo $pfp_id;?>)"><?php echo $ord_number;?></a>
		</td>
		<td>
			<?php echo $pfp_cgbk_case;?>
		</td>
		<td>
			<?php echo date('m-d-y', strtotime($pfp_time));?>
		</td>
		<td style="text-align:right; padding-right:15px">
			<?php echo number_format($pfp_amt, 2);?>
		</td>
		<td style="text-align:center">
			<?php echo date('m-d-y', strtotime($pfp_cgbk_date));?>
		</td>
		<td style="text-align:center"><?php
			if (GoodDate($pfp_cgbk_paid)) echo "Paid"; 
			elseif ($pfp_cgbk_work == 'Y') echo 'Yes';
			else echo 'No';?>
		</td>
		<td style="text-align:center"><?php 
			if(GoodDate($pfp_cgbk_paid)) echo date('m-d-y', strtotime($pfp_cgbk_paid));
			else echo '&nbsp;';?>
		</td>
		<td style="padding-left:5px; padding-right:5px">
			<?php echo "-" . $pfp_last4;?>
		</td>
		<td><?php 
			$a = explode('<br>', $pfp_return);
			echo $a[0]; ?>
		</td>
		<td><?php 
			echo $pfp_agent_name;?>
		</td>
		<td>
			<?php echo $ord_rqstr_name;?>
		</td>
	</tr>		
<?php
	} // end of read while
	mysqli_free_result($qry);
	mysqli_close($conn);
?>	
</table><?php	
} // end of numrecs > 0 ?>	
	

<p style="width:99%; text-align:center; margin-top:20px; margin-bottom:40px">   
	<input type="button" id="cmdClose" onclick="SubmitIt('close')" value="Close" />
</p>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>

