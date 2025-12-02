<?php
include_once("adiInclude.php");
SessionSet(false, "adiProductSpecialPricing");

/*
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2018-02-07
		Corrected bug where, if CA already had one special price, it did not
		appear in the pull-down list of associations.
	2017-08-04
		Added SessionSet. Verified window.location. No $sid or SessionLink.
	2015-09-10
		Updated mysql_ functions.
	2015-06-21 - Session write close.
	2015-04-27 10:04:03 - Processed by HTML_to_CSS.
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser window and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("Special Pricing: Restricted access.");

if (!isset($_SESSION['sn_product']))		die("Special Pricing: Restricted access.");
else $prod = $_SESSION['sn_product'];

if (!isset($_SESSION['sn_product_cam']))	die("Special Pricing: Restricted access.");
else $cam = $_SESSION['sn_product_cam'];

// Navigation - Only accessed from adiProductInfo.php.  Do not store in stack.
// PagePut("adiProductSpecialPricing.php");

$un		= $_SESSION['sn_user_id'];
$ut   	= $_SESSION['sn_user_type'];

$err	= '';
$lnk 	= '';
$msg	= '';

// set variables
$action 	= NullPost('action', '');
$newCA 		= NullPost('newCA', -1);
$newPrice 	= NullPost('newPrice', 0);
$selected	= NullPost('selected', -1);
$sort		= NullPost('sort', "Association");
$direction	= NullPost('direction', "Ascending");

$arySort = array();
	$arySort["Association"]	= "ca_alias ASC";
	$arySort["Price"]		= "spcl_price ASC, ca_alias ASC";

$aryDir = array("Ascending", "Descending");

$conn = ConnectDB();

// Get the product info.
$sql = "SELECT products.*, cam.cam_name "
	 . "FROM products INNER JOIN cam on products.prod_cam = cam.cam_id "
	 . "WHERE prod_id = " . $prod;
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	$err = "Could not retrieve the product data.<br>"
		 . "Error was: " . mysqli_error($conn);
} else {
	$row = mysqli_fetch_assoc($qry);
	extract($row);
}

// Respond to actions.
if ($err == '') {
	if ($action == "drop" && $selected > 0) {
		$action = "";
		$sql = "DELETE FROM special_pricing WHERE spcl_id = " . $selected;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed to delete special pricing for the selected association.<br>"
				 . "Error: " . mysqli_error($conn);
		} elseif ($action == "drop") {
			$action = "";		 
			$msg = "Special pricing for the selected association has been removed.  Please note: \\n\\n"
				 . " - Orders that have already been delivered will not be affected.\\n"
				 . " - Entered orders that have not been shipped must be manually recomputed\\n"
				 . "   for the default price to take effect.  Use Adjust Fees to do this.\\n"
				 . " - Orders entered after this point will use the default price.";
		}
	}

	if ($action == "add") {
		$action = "";	
		$sql = "DELETE FROM special_pricing "
			 . "WHERE spcl_ca = " . $newCA . " AND spcl_prod = " . $prod;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Test for existing special pricing for the selected association failed.<br>"
				 . "Error: " . mysqli_error($conn);
		} else {
			$sql = "INSERT INTO special_pricing ( spcl_ca, spcl_cam, spcl_prod, spcl_price ) "
				 . "VALUES ( "
				 . $newCA . ", " . $cam . ", " . $prod . ", " . $newPrice . " )";
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$err = "Failed when adding special pricing for the selected association.<br>"
					 . "Error: " . mysqli_error($conn);
			} else {
				$msg = "The special pricing for the selected association has been recorded.  Please note: \\n\\n"
					 . " - Orders that have already been delivered will not be affected.\\n"
					 . " - If you adjust the fees for an order that has been entered but not shipped,\\n"
					 . "   the new fee will be used.\\n"
					 . " - New orders entered after this point will use the new price.";
				$newCA = -1;
			}
		}
		
	} elseif ($action == "cancel") {
		$lnk = "adiProductInfo.php";
		$action = "goto";
	
	} elseif ($action == "main") {
		unset($_SESSION['sn_product']);
		unset($_SESSION['sn_product_cam']);
		$lnk = "adiMain.php";
		$action = "goto";
	}
} // end of no errors

$camname = HTMLPrep($cam_name);

mysqli_close($conn);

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
<meta http-equiv="Cache-control" content="no-cache">

<title>Special Pricing</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">
<!--hide

var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";
var msg = "<?php echo $msg;?>";

if (msg > '') alert(msg);

if (actn == "goto" && lnk > '') {
	window.location.replace(lnk);
}

function AddOne()
{
	if (document.getElementById('newCA').value < 1) {
		alert("You must select an association.");
		return;
	}
	if (document.getElementById('newPrice').value < 0) {
		alert("Special price cannot be less than zero.");
		return;
	}
	var share = <?php echo $prod_our_share;?>;
	if (document.getElementById('newPrice').value < share) {
		var txt = "The price you have entered is less than your company's cost for this \n"
				+ "report, so you will be selling it at a loss for this association. \n\n"
				+ "Click OK to accept this price or Cancel to try again.";
		if (!(confirm(txt))) return;
	}
	document.getElementById('selected').value = 0;
	SubmitIt('add');	
}

function ChangedPrice()
{
	document.getElementById('newPrice').value = 
		NumFormat(NumFloat(document.getElementById('newPrice').value));
}

function Remove(recid)
{
	if (confirm("Are you sure that you want to remove the special price for this association?")) {
		document.getElementById('selected').value = "" + recid;
		SubmitIt('drop');
	}
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	document.getElementById('action').value = actn;
	EnableAllControls(document.adiProductSpecialPricing);
	document.adiProductSpecialPricing.submit();
}

//-->
</script>

<!--  Add CSS file here. -->

<!-- <link href="templates/ja_bellatrix/css/template_css.css" rel="stylesheet" type="text/css" /> -->


<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

<style type="text/css">
</style>

</head>
<body>
<div class="container"> 

<form name="adiProductSpecialPricing" action="adiProductSpecialPricing.php" method="post">

<?php 
	PageHeader('Special Pricing - ' . $prod_type);
	if ($err > '') {
		trigger_error(str_replace("<br>", "  ", $err));		
		echo '<br>' . $err 
			. '<br><a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Continue</a>';
		die();
	}
?>

<a id="top"></a>
<input type="hidden" name="action" 		id="action" 	value="<?php echo $action;?>" />
<input type="hidden" name="selected"	id="selected" 	value="<?php echo $selected;?>" />

<table style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
	<tr><td colspan="2" style="height: 5px"></td></tr>
    <tr><td>
    	<table>
        	<tr><td class="largerblue"><?php echo $camname;?></td></tr>
        	<tr><td class="largerblue"><?php echo $prod_type;?></td></tr>
        	<tr>
            	<td style="height: 40px"><b>
                	The normal price for this product is $<?php echo number_format($prod_retail,2);?></b>
                </td>
            </tr>
            <tr>
                <td style="height: 25px">Sort List By&nbsp;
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
            </tr>
            
            </table>
        </td>
        
        <td style="text-align: right">
        	<table style="float:right">
    			<tr><td style="text-align: left"><a href="javascript: SubmitIt('cancel')">Back</a></td></tr>
        		<tr><td style="text-align: left"><a href="javascript: SubmitIt('')">Refresh List</a></td></tr>
        		<tr><td style="text-align: left"><a href="javascript: SubmitIt('main')">Main Menu</a></td></tr>
            </table>
        </td>
    </tr>
</table>

<?php
	$mySort = $arySort[$sort];
	if ($direction == "Descending") $mySort = str_replace(" ASC", " DESC", $mySort);
	  
    $conn = ConnectDB(); 
	$sql= 'SELECT special_pricing.*, ca1.ca_alias '
		. 'FROM special_pricing '
		. 'INNER JOIN ca1 ON special_pricing.spcl_ca = ca1.ca_id '
		. 'WHERE spcl_prod = ' . $prod
		. ' ORDER BY ' . $mySort;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		
		$txt = '</table><br>Could not retrieve special pricing data.<br>'
		. "If the problem persists, please contact Tech Support with this message:<br>" 
		. "Error: " . mysqli_error($conn) . '<br>SQL was: ' . $sql . '<br><br>'
		. '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
		mysqli_close($conn);
		die($txt);
		
	} else {
		$recCount = mysqli_num_rows($qry);
		if ($recCount == 0) { ?>
        
<p>There are no associations with special pricing for this product.</p><?php

		} else { ?>
        
<p>The following associations have special pricing for this product:</p>

<table class="main" style="margin-left:20px; width:auto">
	<tr>
        <th>&nbsp;Association&nbsp;</th>
        <th style="text-align: right">&nbsp;Special Price&nbsp;</th>
        <th>&nbsp;</th>
    </tr><?php

			// Get the data.
			while ($row = mysqli_fetch_assoc($qry)) {
				extract($row);                 
		//				echo '<tr><td colspan="4">' . $ca_alias . '</td></tr>';?>
		<tr>
            <td>&nbsp;<?php echo $ca_alias;?>&nbsp;</td>
			<td style="text-align: right"><?php echo number_format($spcl_price,2)?>&nbsp;</td>
			<td>
				&nbsp;&nbsp;<a href="javascript: Remove('<?php echo $spcl_id;?>')">Remove</a>&nbsp;&nbsp;
			</td>
		</tr>	
<?php
			}  // end while ?>
</table><?php

		} // end of recs > 0
		
	mysqli_free_result($qry);
	mysqli_close($conn);
	
	} // end of good query ?>

<table id="newone" style="border-style:none; border-spacing:2px; padding:0px; margin-top:20px">
    <tr>
        <td colspan="4"><?php 
			if ($recCount > 0) { ?>
                To remove special pricing for an association, click the &quot;Remove&quot; link.<br>
                To change a current special price, just add the association again with the new price.<br>
	<?php 	} ?>
        	To add special pricing for an association, select it, enter the price, then click 
            the &quot;Add&quot; button.
        </td>
    </tr>
    <tr>
    	<td style="width:20px">&nbsp;</td>
        <td class="adiblue" style="font-size:80%; padding-top:10px">
        	<b>Association</b>
        </td>
        <td class="adiblue" style="font-size:80%; padding-top:10px; padding-left:20px">
        	<b>Price</b>
        </td>
        <td>&nbsp;</td>
    </tr>
    <tr>
    	<td>&nbsp;</td>
        <td>
            <select name="newCA" id="newCA" >
                <option value = "-1"<?php if ($newCA == -1) echo ' selected';?>>Select</option><?php
				$mySQL = "SELECT DISTINCT ca_id, ca_alias FROM ca1 "
					. "LEFT JOIN special_pricing ON ca_id = spcl_ca "
					. "WHERE ca_cam = " . $cam 
					. " AND ca_active = 'Y' "
					. "ORDER BY ca_alias";
				OptionsFromQuery($mySQL, 0, 1, $newCA);?>
            </select>
        </td>
        <td style="padding-left:20px">
        	<input type="text" name="newPrice" id="newPrice" size="6" style="text-align:right" 
            	onchange="javascript: ChangedPrice()" />&nbsp;
        </td>
        <td style="padding-left:40px">
        	<input type="button" name="cmdNew" id="cmdNew" value="Add" 
        		onclick="javascript: AddOne()" />
        </td>
	</tr>
</table>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
