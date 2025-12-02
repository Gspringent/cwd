<?php
include_once("adiInclude.php");
SessionSet(false, "adiProductList");

/*
	2024-08-11 - Removed all references to ADI.
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser window and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("ProductList: Restricted access.");

// Navigation
PagePut("adiProductList.php");

// Clear any previous selection.
unset($_SESSION['sn_product']);

$cam = 0;
if (isset($_GET['cam'])) $cam = $_GET['cam'];
elseif (isset($_SESSION['sn_client'])) $cam = $_SESSION['sn_client'];
elseif (isset($_SESSION['sn_user_cam'])) $cam = $_SESSION['sn_user_cam'];

if (!isset($_SESSION['sn_client_alias'])) {
	$txt = "sn_client_alias not set. History:\r\n" . print_r($_SESSION['sn_pages'], true);
	$txt .= "\r\n";
	if (isset($_GET['action'])) $txt .= "Action from GET was " . $_GET['action'] . "\r\n";
	trigger_error($txt);
	$camname = '';
} else {
	$camname 	= $_SESSION['sn_client_alias'];
}
$un			= $_SESSION['sn_user_id'];
$ut   		= $_SESSION['sn_user_type'];

$statusMsg 	= '';
$lnk 		= '';
$totalrecs  = 0;

// set variables
if (isset($_GET['action']))						$action = $_GET['action'];
elseif (isset($_POST['action']))				$action = $_POST['action'];
else 											$action = '';

if ($cam > 0)									$filterCAM = $cam;
elseif (isset($_POST['filterCAM']))				$filterCAM = $_POST['filterCAM'];
elseif (isset($_SESSION['sn_products_cam']))	$filterCAM = $_SESSION['sn_products_cam'];
else											$filterCAM = 0;  // (All).

if (isset($_POST['sort'])) 						$sort = $_POST['sort'];
elseif (isset($_SESSION['sn_products_sort']))	$sort = $_SESSION['sn_products_sort'];
else											$sort = "List Order";

if (isset($_POST['direction'])) 				$direction = $_POST['direction'];
elseif (isset($_SESSION['sn_products_dir']))	$direction = $_SESSION['sn_products_dir'];
else											$direction = "Ascending";

$arySort = array();
	$arySort["Report"]		= "prod_display_name ASC, cam_code ASC";
	$arySort["Price"]		= "prod_retail ASC, cam_code ASC, prod_type ASC";
	$arySort["List Order"]	= "cam_code ASC, prod_display_order ASC, prod_display_name ASC";

$aryDir = array("Ascending", "Descending");

// Save session vars	
$_SESSION['sn_products_cam']	= $filterCAM;
$_SESSION['sn_products_sort'] 	= $sort;
$_SESSION['sn_products_dir']	= $direction;

if ($filterCAM == 0) $where = 'WHERE cam_active = "Y"';
else $where = "WHERE prod_cam = " . $filterCAM;

$txt = " ORDER BY " . $arySort[$sort];
if ($direction == "Ascending") $orderby = str_replace("DESC", "ASC", $txt);
else $orderby = str_replace("ASC", "DESC", $txt);
 
if ($action == "cancel") {
	unset($_SESSION['sn_products_cam']);
	unset($_SESSION['sn_products_sort']);
	unset($_SESSION['sn_products_dir']);
	$lnk = PagePop();
	$action = "goto";
	
} elseif ($action == "selected") {
	$_SESSION['sn_product'] = $_POST['selectedProduct'];
	$_SESSION['sn_product_cam'] = $_POST['selectedClient'];
	$lnk = "adiProductInfo.php";
	$action = "goto";

} elseif ($action == "new") {
	$lnk = "adiProductInfo.php";
	$action = "goto";
	$_SESSION['sn_product'] = -1;
	
} elseif ($action == "main") {
	$lnk = "adiMain.php";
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
 <style>
    a {
        color: #a00000 !important; /* Use !important to override Bootstrap */
    }
 </style>



<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">

<title>Offered Reports</title>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
table.blue
th 
{
	background-color:rgb(#a00000);
	border-color:rgb(#a00000);
	color:#FFF; 
	font-weight:bold;
	font-size:10px;
	text-align:center
}
</style>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">
<!--hide

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function Selected(id, cam)
{
	document.getElementById("selectedProduct").value = id;
	document.getElementById("selectedClient").value = cam;	
	SubmitIt('selected');
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiProductList);
	document.adiProductList.submit();
}

//-->
</script>

<style type="text/css">
</style>

</head>
<body>
<div class="container"> 

<form name="adiProductList" action="adiProductList.php" method="post">

<?php PageHeader('Offered Reports');?>

<a id="top"></a>
<input type="hidden" name="action" 		id="action" 	value="<?php echo $action;?>" />
<input type="hidden" name="selectedProduct" id="selectedProduct" />
<input type="hidden" name="selectedClient" id="selectedClient" />
 
<table style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
	<tr><td colspan="2" style="height: 5px"></td></tr>
    <tr><td>
    	<table>
            <tr id="camRow"><?php
	 	if ($cam < 1) {	?>
                <td>Client</td>
                <td colspan="2">
                    <select name="filterCAM" id="filterCAM" onchange="SubmitIt('')" >
                    	<option value = "0" <?php 
							if ($filterCAM == 0) echo 'selected="selected"';?> >(All)
                        </option><?php
						$mySQL = "SELECT cam_id, cam_name, IF(cam_active = 'N', 'Inactive', 'Active')"
						   	   . " FROM cam ORDER BY cam_active DESC, cam_name ASC";
                		OptionGroupsFromQuery($mySQL, 0, 1, $filterCAM, 2);?>							
                    </select>&nbsp;&nbsp;
                </td>
<?php	} else {	?>
				<td colspan="3" class="largerblue">
                    <span><b><?php echo $camname;?></b></span><br>
                    <input type="hidden" name="filterCAM" value="' . $filterCAM . '" />
				</td><?php
		} ?>
        	</tr>

            <tr><td colspan="3" style="height: 4px"></td></tr><?php
if ($cam > 0) { ?>
			<tr>
            	<td colspan="3">Contact ResaleDocPro if you would like to offer other products.
                	<input type="hidden" name="sort" id="sort" value="<?php echo $sort;?>" />
                	<input type="hidden" name="direction" id="direction" value="<?php echo $direction;?>" />
                </td>
            </tr><?php
} else { ?>
            <tr>
                <td style="height: 25px">Sort By&nbsp;</td>
                <td colspan="2">
                    <select name="sort" id="sort" onchange="SubmitIt('')" >
                    <?php OptionsFromArray3($arySort, $sort); ?>
                    </select>&nbsp;&nbsp;
                    
                    <select name="direction" id="direction" onchange="SubmitIt('')" >
                        <option value="Ascending"<?php 
							if ($direction == "Ascending") echo ' selected="selected"';?>>Ascd
                        </option>
                        <option value="Descending"<?php 
							if ($direction == "Descending") echo ' selected="selected"';?>>Desc
                        </option>
                    </select>&nbsp;&nbsp;
                </td>
            </tr><?php
} ?>
            </table>
        </td>
        
        <td>
        	<table style="float:right">
    			<tr><td style="text-align: left"><a href="javascript: SubmitIt('cancel')">Back</a></td></tr>
        		<tr><td style="text-align: left"><a href="javascript: SubmitIt('')">Refresh List</a></td></tr>
<?php
		if ($ut == "System Admin" && $filterCAM > 0) { ?>			
        		<tr><td style="text-align: left"><a href="javascript: SubmitIt('new')">Add New Product</a></td></tr>
<?php 	} ?>                
        		<tr><td style="text-align: left"><a href="javascript: SubmitIt('main')">Main Menu</a></td></tr>
            </table>
        </td>
    </tr>
    <tr>
        <td>&nbsp;&nbsp;          
        	<input type="text" size="2" style="background-color:#FF9; border: 1px solid #666" 
                readOnly />
            &nbsp;&nbsp;<span style="font-size: smaller; padding-right:30px">Deactivated product.</span>
            <input type="text" size="2" style="background-color:#66FFFF; border: 1px solid #666" readOnly />
            &nbsp;&nbsp;<span style="font-size:smaller">Only available to Management.</span>
        </td>
    	<td style="height: 32px"><span style="font-size: smaller">
	<sup>*</sup> Indicates that at least one association has special pricing for that product.</span>
    	</td>
    </tr>
</table>

<table class="table table-striped" style="spacing: 0px; padding: 0px">
	<tr>
    	<?php $cols = 7;?>
    	<th style="width: 50px">&nbsp;</th>
<?php 	if ($filterCAM < 1) {	
			$cols = 12; ?>
    	<th style="text-align:left; width: 60px">&nbsp;Client&nbsp;</th>
<?php	} ?>
        <th style="width: 250px; text-align:left">&nbsp;Report Name&nbsp;</th>
        <th style="width: 50px; text-align:center">&nbsp;Display&nbsp;<br>&nbsp;Order&nbsp;</th>
        <th style="width: 50px; text-align:center">
        	&nbsp;Allow&nbsp;<br>&nbsp;Blocked&nbsp;
        </th>
        <th style="width: 80px; text-align:center">&nbsp;Addendum&nbsp;</th>
        <th style="width: 90px; text-align:center">&nbsp;Offered To&nbsp;</th>
        <th style="width: 90px; text-align:center">
        	&nbsp;Download&nbsp;<br>Days
        </th>
        <th style="width: 80px; text-align:center">
        	&nbsp;Update&nbsp;<br>&nbsp;Days&nbsp;
        </th>
        <th style="text-align:right; width:90px">
        	&nbsp;Rush&nbsp;<br>&nbsp;Fee&nbsp;&nbsp;
        </th> 
        <th style="text-align:right; width: 90px">
        	&nbsp;Retail&nbsp;&nbsp;<br>&nbsp;Price&nbsp;&nbsp;
        </th>
<?php	if ($ut == "System Admin") {		
			$cols = $cols + 2; ?>
        	<th style="text-align:right; width: 90px">
            	&nbsp;CAM&nbsp;&nbsp;<br>&nbsp;Share&nbsp;
            </th>
        	<th style="text-align:right; width: 90px">
            	&nbsp;Our&nbsp;&nbsp;<br>&nbsp;Share&nbsp;
            </th>
<?php 	}	?>			
    </tr>
    
<?php    
    $conn = ConnectDB(); 
	$sql= 'SELECT products.*, cam.cam_id, cam.cam_code, '
		. 'IF(ISNULL(view_cam_special_prices.spcl_cam), "N", "Y") AS special_price '
		. 'FROM products '
		. 'INNER JOIN cam ON products.prod_cam = cam.cam_id '
		. 'LEFT JOIN view_cam_special_prices ON products.prod_cam = view_cam_special_prices.spcl_cam'
		. ' AND products.prod_id = view_cam_special_prices.spcl_prod ';
    $sql .= $where . $orderby;
    
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$txt = "Could not retrieve products.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;" 
		. mysqli_error($conn) . '<br>&nbsp;&nbsp;' . $sql . '<br><br>'
		. '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>'
		. '<br><br>';
		mysqli_close($conn);
		die($txt);
	} else {
		// Get the data.
		while ($row = mysqli_fetch_assoc($qry)) {
			extract($row);
            if (!isset($cng)) $cng = $cam_code;
//			if ($cng != $cam_code && $sort == "Client") {	
			if ($cng != $cam_code) {	
				$cng = $cam_code; ?>
	            <tr><td colspan="<?php echo $cols;?>" style="height: 5px"></td></tr>	
<?php		}	?>                
            <tr <?php if ($prod_avail_to == "No One") echo ' style="background-color: #FF9"';
            	if ($prod_avail_to == "Management Only") echo ' style="background-color:#66FFFF"';?>>
                <td>&nbsp;
                    <a href="javascript: Selected('<?php echo $prod_id . "', '" . $cam_id;?>')"><?php
                    	if ($ut == "System Admin" || $ut == "Client Admin") echo "Edit";
						else echo "View";?></a>&nbsp;        
                </td>
<?php 				if ($filterCAM < 1) {	?>
            			<td>&nbsp;<?php echo $cam_code;?>&nbsp;</td>
<?php				} ?>	
                <td>&nbsp;<?php echo $prod_display_name;?>&nbsp;</td>
                <td style="text-align: center"><?php echo $prod_display_order;?></td>
                <td style="text-align: center"><?php echo $prod_blocked_allow;?></td>
                <td style="text-align: center">&nbsp;<?php
					if ($prod_adden_include == "N") echo "Never";
					elseif ($prod_adden_include == "Y") echo "Always";
					else echo "As Needed";?>&nbsp;
                </td>
                <td style="text-align:center">&nbsp;
<?php				if ($prod_avail_to == "Anyone") echo "All Users";
					elseif ($prod_avail_to == "Management Only") echo "Mgmt Only"; 
					elseif ($prod_avail_to == "No One") echo "(Disabled)";
					else echo "(Selected)";?>&nbsp;
                </td>
                <td style="text-align: center">&nbsp;<?php
					if ($prod_download_days > 0) echo $prod_download_days; 
					else echo "(no limit)";?>&nbsp;
                </td>
                <td style="text-align: center">&nbsp;<?php
					if ($prod_update_offer == "Y" && $prod_update_days > 0) echo $prod_update_days;
					else echo "(n/a)";?>&nbsp;
                </td>
                <td style="text-align:right"><?php
                	echo number_format($prod_rush_upcharge, 2);?>
                </td>
                <td style="text-align: right">&nbsp;<?php 
					if ($special_price == "Y") echo '<b><sup>*</sup></b>';
					echo number_format($prod_retail, 2);?>&nbsp;
                </td>
<?php           if ($ut == "System Admin")  {   ?>
                    <td style="text-align: right">&nbsp;<?php echo number_format($prod_cam_share, 2);?>&nbsp;</td>
                    <td style="text-align: right">&nbsp;<?php echo number_format($prod_our_share, 2);?>&nbsp;</td>
        <?php 	}	?>			
            </tr>
<?php	}  // end while
		mysqli_free_result($qry);
		mysqli_close($conn);
	}	?>
    </table>
<br>    
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>


<!-- To prevent caching.  Must be at bottom for IE. -->
<head>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
 <style>
    a {
        color: #a00000 !important; /* Use !important to override Bootstrap */
    }
 </style>



<meta http-equiv="Cache-control" content="no-cache">
</head>

</html>


