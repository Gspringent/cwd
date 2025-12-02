<?php
include_once("adiInclude.php");
SessionSet(false, "adiAgentList");
/*
	2021-05-12
		Updated calls to include.js and adi.css so that they are updated every load.
	2017-08-21
		Removed all sid= in URLs.
	2017-08-01
		Added SessionSet(), verified/fixed all window.location.replace, removed
			any SessionLink due to using global $sid.
	2017-07-17
		Altered function StatesList2 so it did not include APO/FPO.
	2017-03-21
		Bruce checked for PHP 7 changes.  None needed.
	2015-09-10
		Updated mysql_ functions.
// 2015-06-23 - Added session_write_close().
// 2015-02-26 - Processed by HTML_to_CSS.
*/

// Test for active session:
if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser and log in again.");
if (!isset($_SESSION['sn_user_type']))	die("AgentList: Restricted access.");

$ut	= $_SESSION['sn_user_type'];
if ($ut != "System Admin" && $ut != "Client Admin") die("AgentList is only available to admins.");

// Navigation. (Special navigation, below, handles windows opened by javascript.)

$opener	= NullPost('opener', PagePrevGet());
if (isset($_GET['popup'])) $notpopup = "N";
else $notpopup = NullPost('notpopup', "Y");

// set default values
$action 		= NullPost('action');
$sort 			= NullPost('sort', "Last Name");
$direction 		= NullPost('direction', "Ascending");
$searchType 	= NullPost('searchType', "Last Name");
$searchFor 		= NullPost('searchFor');
$selectedUser 	= NullPost('selectedUser', 0);
$totalrecs		= 0;
$company 		= '';
$name 			= '';
$addr 			= '';
$csz 			= '';
$phone 			= '';
$fax			= '';
$email 			= '';
$user 			= 0;
$err			= '';
$conn 			= ConnectDB();

if (isset($_POST['state']))						$state = $_POST['state'];
elseif ($_SESSION['sn_user_state'] > '')		$state = $_SESSION['sn_user_state'];
else 											$state = "(All)";

// Include only Active accounts!

$arySort = array();
	$arySort["Company"]		  	= "user_company ASC, user_last ASC, user_first ASC, user_middle ASC";
	$arySort["Last Name"] 		= "user_last ASC, user_first ASC, user_middle ASC";
	$arySort["First Name"]  	= "user_first ASC, user_middle ASC, user_last ASC";
	$arySort["Email Domain"]	= 'MID(user_email,INSTR(user_email, "@") + 1) ASC, ' 
									. "user_last ASC, user_first ASC";
	
$aryDir	= array("Ascending", "Descending");

$arySearch = array();
	$arySearch["Company"] 		= "user_company";
	$arySearch["Email"]			= "user_email";
	$arySearch["Last Name"]		= "user_last";
	$arySearch["First Name"]	= "user_first";

$aryLimit = array(25, 50, 100, 500, 1000);

$lnk = '';

if ($action == '') {
	// Get total number of records in set.
	$sql = 'SELECT COUNT(user_id) AS RecCount FROM users ';
	
	$where = 'WHERE user_type = "Insurance Agent" AND user_status <> "Disabled"';
	
	if ($state != "(All)") 	$where = addWhere("user_state = '" . $state . "'", $where);
	 
	if ($searchFor > '') 
		$where = addWhere($arySearch[$searchType] . ' LIKE "%' . CleanText($searchFor) . '%"', $where);
		
	$sql .= $where;	
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve record count.  Please try again later.<br>" 
		. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;" 
		. mysqli_error($conn) . '<br>' . $sql;
	} else {
		// Get the data.
		$rec = mysqli_fetch_row($qry);
		$totalrecs = $rec[0];
		mysqli_free_result($qry);
	}
	
} elseif ($action == "newagent") {
	$lnk = "adiUserInfo.php?new=Agent";
	$action = "goto";
	
} elseif ($action == "cancelled") {
	$lnk = PagePop();
	if ($lnk != "adiCA7.php") {
		$_SESSION['sn_user'] = 0;
		$action = "goto";
	}
	
} elseif ($action == "selected" && $selectedUser > 0) {
	if ($notpopup == "Y") {
		$_SESSION['sn_user'] = $selectedUser;
		PagePut("adiAgentList.php");
		$lnk = "adiUserInfo.php";
		$action = "goto";
		
	} else {
		$sql = 'SELECT * FROM users WHERE user_id = ' . $selectedUser;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Query error trying to retrieve user info for selected user:<br>"
				. mysqli_error($conn) . "<br>SQL was: " . $sql;
		} else {
			$cnt = mysqli_num_rows($qry);
			if ($cnt != 1) {
				if ($cnt == 0) $err = "No record returned for selected user:<br>SQL was: " . $sql;
				else $err = $cnt . " records returned for selected user:<br>SQL was: " . $sql;
			} else {
				$row = mysqli_fetch_assoc($qry);
				extract($row);
				$user = $user_id;
				$company = $user_company;
				$name = trim($user_first . " " . $user_middle);
				$name = trim($name . " " . $user_last);
				if ($user_gen > '') $name .= ", " . $user_gen;
				$addr = $user_address;
				$csz = $user_city . ", " . $user_state;
				$csz = trim($csz . "  " . $user_zip);
				$phone = $user_phone_pri;
				$email = $user_email;
			}
			mysqli_free_result($qry);
		}
	}
}

if (isset($_SESSION['sn_user_state']) && $_SESSION['sn_user_state'] > '') {
	$snstate = $_SESSION['sn_user_state'];
} else {
	$snstate = "(All)"; 
}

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
 <style>
    a {
        color: #a00000 !important; /* Use !important to override Bootstrap */
    }
 </style>



<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
<meta http-equiv="Expires" content="0">
<meta http-equiv="Cache-control" content="no-cache">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<title>Insurance Agents</title>

<script src="adiInclude.js"></script>

<script type="text/javascript">
<!--hide

var actn = "<?php echo $action;?>";

if (actn == "selected") {
	// Insert values onto ca7 page and submit it, then close this page.
	usr = "<?php echo $user;?>";
	if (usr > "0") {
		opener.document.forms['adiCA7'].ca_ins_agent_user_id.value 	= usr;
		opener.document.forms['adiCA7'].ca_ins_agency_name.value 	= "<?php echo $company;?>";
		opener.document.forms['adiCA7'].ca_ins_agency_contact.value = "<?php echo $name;?>";
		opener.document.forms['adiCA7'].ca_ins_agency_addr.value 	= "<?php echo $addr;?>";
		opener.document.forms['adiCA7'].ca_ins_agency_csz.value 	= "<?php echo $csz;?>";
		opener.document.forms['adiCA7'].ca_ins_agency_phone.value 	= "<?php echo $phone;?>";
		opener.document.forms['adiCA7'].ca_ins_agency_fax.value		= "";
		opener.document.forms['adiCA7'].ca_ins_agency_email.value 	= "<?php echo $email;?>";
		opener.document.forms['adiCA7'].saved.value = "N";	
		opener.document.forms['adiCA7'].action.value = "newagent";
		EnableAllControls(opener.document.forms['adiCA7']);
		opener.document.forms['adiCA7'].submit();
		window.close();
	}
}

if (actn == 'cancelled') {
	window.close();
}

var lnk = "<?php echo $lnk;?>";
if (actn == "goto" && lnk > "") {
	window.location.replace(lnk);
}

function ChangedSearch()
{
	var txt = document.getElementById("searchFor").value;
	var typ = document.getElementById("searchType").value;
	
	txt = txt.replace('"','');
	document.getElementById("searchFor").value = txt;
	if (txt > '') SubmitIt('');
}

function RestoreDefaults()
{
	document.getElementById('state').value = "<?php echo $snstate;?>"; 	
	document.getElementById('sort').value 		= "Last Name";
	document.getElementById('direction').value 	= "Ascending";
	document.getElementById('searchType').value = "Last Name";
	document.getElementById('searchFor').value 	= '';
	
	SubmitIt('');
	
	return false;
}

function SelectedUser(uid)
{
	document.getElementById("selectedUser").value = uid;
	SubmitIt('selected');
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	EnableAllControls(document.adiAgentList);
	document.getElementById('action').value = actn;	
	document.adiAgentList.submit();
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
<form name="adiAgentList" action="adiAgentList.php" method="post">

<?php 
	PageHeader("Insurance Agents", $notpopup);
	if ($err > '') { 
		trigger_error(str_replace("<br>", "  ", $err));	
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: window.location.replace(' 
			. "'adiMain.php'" .	')">Main Menu</a>';
		die($err);
	} 
?>

<input type="hidden" name="action" 			id="action"			value="<?php echo $action;?>" />
<input type="hidden" name="opener" 			id="opener"			value="<?php echo $opener;?>" />
<input type="hidden" name="notpopup" 		id="notpopup"		value="<?php echo $notpopup;?>" />
<input type="hidden" name="selectedUser"	id="selectedUser" 	value="<?php echo $selectedUser;?>" />

<a id="top"></a>
<table id="settings" style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px; margin-top:5px">
    <tr style="vertical-align: top"><td>
    <table>
    <tr><td colspan="4" style="height: 5px"></td></tr>
    <tr>
    	<td style="height: 25px">State</td>
        <td colspan="3">
        	<select name="state" id="state" onchange="javascript: SubmitIt('')" >
<?php 			echo '<option value="(All)"';
				if ($state == "(All)") echo ' selected';
				echo '>(All)</option>';
				StatesList2($state);?>
  	  		</select>
        </td>
    </tr>
    <tr>
    	<td style="height: 25px">Sort</td>
        <td>
            <select name="sort" id="sort" onchange="javascript: SubmitIt('')" >
            <?php OptionsFromArray3($arySort, $sort); ?>
            </select>&nbsp;&nbsp;
        </td>
        <td colspan="2">
         	<select name="direction" id="direction" onchange="javascript: SubmitIt('')" >
            	<option value="Ascending"<?php if ($direction == "Ascending") echo ' selected="selected"';?>>Ascd</option>
            	<option value="Descending"<?php if ($direction == "Descending") echo ' selected="selected"';?>>Desc</option>
            </select>
        </td>
    </tr>
    <tr>
        <td style="height: 25px">Search&nbsp;&nbsp;</td>
        <td>
        	<select name="searchType" id="searchType" onchange="javascript: ChangedSearch()" >
            <?php OptionsFromArray3($arySearch, $searchType); ?>
            </select>
        </td>
        <td>
            <input type="text" name="searchFor" id="searchFor" size="20" value="<?php echo $searchFor; ?>" onchange="javascript: ChangedSearch()" />&nbsp;&nbsp;
        </td>
        <td>
            <a href="#" onclick="javascript: document.getElementById('searchFor').value='';ChangedSearch();">Clear Search</a>
	    </td>
    </tr>
    </table>
    </td>
    <td style="vertical-align: top">
        <table style="float:right"><?php
        if ($notpopup == "Y") { ?>
            <tr><td style="text-align: left"><a href="javascript: SubmitIt('cancelled')">Back</a></td></tr>
            <tr><td style="text-align: left"><a href="javascript: SubmitIt('')">Refresh List</a></td></tr>
            <tr><td style="text-align: left"><a href="javascript: RestoreDefaults()">Restore Defaults</a></td></tr>
            <tr><td style="text-align: left"><a href="javascript: SubmitIt('newagent')">Add New Agent</a></td></tr><?php
        } else { ?>
            <tr><td style="text-align: left"><a href="javascript: window.close()">Close This Window</a></td></tr><?php
        } ?>
        </table>
    </td>
    </tr>
</table>
<?php
	if ($notpopup == "N") { ?>
		<p style="margin-bottom:0px; font-weight:bold; color:rgb(#a00000); font-style:italic; text-align:center">
			If the agent you need is not in the list, add them as a user then return here.</p><?php
	}

if ($totalrecs == 0) { ?>
	<p align="center">There are no insurance agents matching your settings.</p>
<?php
} else {	?>
<br>
<table class="table table-striped" style="width: 99%; border-style:none">
	<tr>
		<td>&nbsp;</td>
        <td><span style="font-size: smaller">&nbsp;<b><u>Name</u></b></span>&nbsp;</td>
        <td><span style="font-size: smaller">&nbsp;<b><u>Company</u></b></span>&nbsp;</td>
        <td><span style="font-size: smaller">&nbsp;<b><u>City</u></b></span>&nbsp;</td>
        <td><span style="font-size: smaller">&nbsp;<b><u>Email</u></b></span>&nbsp;</td>
    </tr>
<?php    
    
	$err = '';
	$conn = ConnectDB();
    $sql = 'SELECT user_id, user_email, user_last, user_first, user_middle, user_gen, '
		 . 'user_city, user_state, user_company '
         	. 'FROM users ' . $where;
			
    $str = " ORDER BY " . $arySort[$sort] . ' ';
    if ($direction == "Ascending") $str = str_replace(" DESC", " ASC", $str);
    else $str = str_replace(" ASC", " DESC", $str);
    
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Could not retrieve user list.  Please try again later.<br>" 
			. "If the problem persists, please contact Tech Support with this message:<br>&nbsp;&nbsp;" 
			. mysqli_error($conn) . '<br>' . $sql;
		$err = '<br>' . $err . '<br><br>'
			. '<a href="javascript: window.location.replace("adiMain.php")>Main Menu</a>';
		mysqli_close($conn);
		die($err);
		
	} else {
		// Get the data.
		while ($row = mysqli_fetch_assoc($qry)) {
			extract($row); ?>

	<tr>
		<td><span style="font-size: smaller">&nbsp;
        	<a href="javascript: SelectedUser(<?php echo $user_id;?>)">Select</a></span>&nbsp;
        </td>
        <td>&nbsp;<?php 
			if ($sort == "First Name") {
				$txt = trim($user_first . " " . $user_middle);
				$txt = trim($txt . " " . $user_last);
				if ($user_gen > '') $txt = $txt . ", " . $user_gen;
			} else {
				$txt = trim($user_last . ", " . $user_first . " " . $user_middle);
				if ($user_gen > '') $txt = $txt . ", " . $user_gen;
			}
			echo $txt;	?>&nbsp;
        </td>
        <td>&nbsp;<?php echo $user_company;?>&nbsp;</td>
        <td>&nbsp;
			<?php if ($state == "(All)") echo $user_city . ", " . $user_state; else echo $user_city;?>&nbsp;
        </td>
        <td>&nbsp;<a href="mailto: <?php echo $user_email;?>"><?php echo $user_email;?></a>&nbsp;</td>
    </tr>
    
<?php
		}		// end of while
		mysqli_free_result($qry);
	}			// end of good query
	mysqli_close($conn);
}				// end of total_recs > 0
?>
</table>
<br>
<table style="width: 99%; border-style: none; border-spacing: 0px; padding: 0px">
	<tr>
    	<td style="width: 50%; text-align: center"><a href="javascript: SubmitIt('cancelled')">Back</a></td>
    	<td style="width: 50%; text-align: center"><a href="#top">Top</a></td>
	</tr>		
</table>

<script type="text/javascript">
	document.getElementById("action").value = '';
</script>

</form>

 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
