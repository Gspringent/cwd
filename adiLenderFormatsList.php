<?php
require_once('adiInclude.php');
SessionSet(false, "adiLenderFormatsList");

/*
	Displays a list of the Automated Lender Form fields that have special formatting.  Allows
	  for editing and adding via adiLenderFormatInfo.
*/	

// Test for active session:
if (!isset($_SESSION['sn_user_type'])) die("LenderFormatsList: No session.");
elseif (!$_SESSION['sn_user_type'] == "System Admin") 
	die("LenderFormatsList: Only admins may access this page.");

if (!isset($_SESSION['sn_lender']))		die("Lender ID missing from session.");
else $lender = $_SESSION['sn_lender'];

if (isset($_POST['sort'])) 							$sort = $_POST['sort'];
elseif (isset($_SESSION['sn_formats_sort']))		$sort = $_SESSION['sn_formats_sort'];
else 												$sort = "Question";

if (isset($_POST['direction']))						$direction = $_POST['direction'];
elseif (isset($_SESSION['sn_formats_dir']))			$direction = $_SESSION['sn_formats_dir'];
else												$direction = "Ascending";

$_SESSION['sn_formats_sort'] = $sort;
$_SESSION['sn_formats_dir'] = $direction;

$err = '';
$filelink = '';
$lnk = '';
$msg = '';
$conn = ConnectDB();
$action = NullPost('action');
$selected = NullPost('selected');

$aryBlankIf = array();
foreach ($aryLenderBlankIf as $i => $a) {
	foreach ($a as $i => $v) {
		$aryBlankIf[$i] = $v;
	}
}

$arySort = array(
	"Question" 		=> "fmt_ques ASC",
	"Field Name" 	=> "fmt_field ASC",
);

// get the form info
$sql = 'SELECT * FROM lender_forms WHERE lender_id = ' . $lender;
$qry = mysqli_query($conn, $sql);
if (!$qry) {
	trigger_error("Failed when retrieving lender form info: " . mysqli_error($conn));
	mysqli_close($conn);
	die("Failed to retrieve lender form info.<br><br>Hit your browser's back button to return "
		. "to the Order Info page.");
} else {
	$row = mysqli_fetch_assoc($qry);
	$row = ReadPrep($row);
	extract($row);
	mysqli_free_result($qry);
}

$filelink = "/lenderforms/" . $lender_file;

// no need to get count.

mysqli_close($conn);

PagePut('adiLenderFormatsList.php');

if(isset($_GET['new'])) $action = "new";

if ($action == '') {
	// stay on this page
	
} elseif ($action == "selected" && $selected > '') {
	$lnk = "adiLenderFormatInfo.php?id=" . $selected;
 
} elseif ($action == "new") {
	$lnk = "adiLenderFormatInfo.php?id=-1";

} else {
	unset($_SESSION['sn_formats_search']);
	unset($_SESSION['sn_formats_sort']);
	unset($_SESSION['sn_formats_dir']);

	if ($action == "cancel" || $action == "back") $lnk = PagePop();
	else $lnk = "adiMain.php";
}

if ($lnk > '') $action = "goto";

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

<title>Lender Fields Special Formats</title>

<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

<script type="text/javascript">

var err = "<?php echo $err;?>"; 
var actn = "<?php echo $action;?>";
var lnk = "<?php echo $lnk;?>";

if (err > '') {
	var txt = "An error occurred when generating this page.  " +
			  "Please contact Tech Support with the following message:  \n" + err;
	alert(txt);
}

if (actn == "goto" && lnk > '') window.location.replace(lnk);

function ChangedSearchFor()
{
	var txt = document.getElementById("search").value;
	while (txt.indexOf('"') > -1) {
		txt = txt.replace('"', '');
	}
	document.getElementById("search").value = txt;
	SubmitIt('');
}
	
function ClearSearch()
{
	document.getElementById('search').value='';
	SubmitIt('');
}

function Selected(id)
{
	if (id == undefined) return;
	document.getElementById('selected').value = id;
	SubmitIt('selected');
}

function SubmitIt(actn)
{
	if (actn == undefined) actn = '';
	EnableAllControls(document.adiLenderFormatsList);
	document.getElementById('action').value = actn;
	document.adiLenderFormatsList.submit();	
}

function ViewForm()
{
	var rand = Math.floor((Math.random() * 1000) + 1);
	var url = "<?php echo $filelink;?>";
	var opt = "location=0, status=0, toolbar=0, menubar=1, directories=0, width=750, height=900, resizable=1";
	window.open(url, "doc" + rand, opt);
}

</script>
<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>
<body>
<div class="container">
<form name="adiLenderFormatsList" action="adiLenderFormatsList.php" method="post">
<a id="top"></a>

<?php
	PageHeader("Automated Lender Form Formats");
?>
<input type="hidden" name="action" 	id="action" 	value="<?php echo $action;?>" />
<input type="hidden" name="selected"id="selected"	value="" />


<p class="adiblue" style="margin-top:0px; margin-bottom:0px; font-size:150%; font-weight:bold">
	<?php echo $lender_short . " - " . $lender_form . '&nbsp;&nbsp;(' . $lender . ')'; ?>
</p>

<table style="margin-bottom:0px; margin-top:5px; width:99%">
	<tr>
		<td>
			<span style="color:red; font-weight:bold">
				NOTE! Special Formats are <i>only</i> for regular Lender fields.&nbsp;&nbsp;Set formats for Special Questions on that question's page.<br>
			</span>
			<table style="margin-top:10px">
			    <tr>
			        <td>Sort by:</td>
			        <td>
			            <select name="sort" id="sort" onchange="SubmitIt('')" >
			            <?php OptionsFromArray3($arySort, $sort); ?>
			            </select>
			        </td>
			        <td colspan="2" style="padding-left:10px">In&nbsp;
			            <select name="direction" id="direction" onchange="SubmitIt('')" >
			                <option value="Ascending"<?php 
			                    if ($direction == "Ascending") echo ' selected';?>>Ascd</option>
			                <option value="Descending"<?php 
			                    if ($direction == "Descending") echo ' selected';?>>Desc</option>
			            </select>&nbsp;Order
			        </td>
			    </tr>
			</table>
		</td>
		<td style="text-align:right; vertical-align:top">
			<table style="float:right">
				<tr>
					<td style="text-align:left; line-height:150%">
						<a href="javascript: SubmitIt('back')">Back</a><br>
						<a href="javascript: ViewForm()">View Lender Form</a><br>
						<a href="javascript: SubmitIt('new')">Add New Format</a><br>
						<a href="javascript: SubmitIt('home')">Main Menu</a>
					</td>
				</tr>
			</table>
		</td>
	</tr>
</table>

<table class="main" style="width:auto">
	<tr>
		<th>&nbsp;</th>
		<th style="padding-right:20px">Question</th>
		<th>Field</th>
		<th style="text-align:center; padding-right:10px">Lines</th>
		<th style="text-align:center; padding-right:10px">Width</th>
		<th style="padding-right:10px">Blank If</th>
		<th style="padding-right:10px">Blank Field</th>
		<th style="text-align:center; padding-right:10px">PHP Override</th>
	</tr>
<?php

	$conn = ConnectDB();
	$where = "WHERE fmt_lender = " . $lender;

	if (!array_key_exists($sort, $arySort)) $sort = "Question";
	$sortstr = $arySort[$sort];

	if ($direction == "Ascending") $sortstr = str_replace(' DESC', ' ASC', $sortstr);
	else $sortstr = str_replace(' ASC', ' DESC', $sortstr);

	$sql = 'SELECT * FROM lender_formats ' . $where . ' ORDER BY ' . $sortstr;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		trigger_error('Failed retrieving list data: ' . mysqli_error($conn)
			. '  SQL: ' . $sql);
		mysqli_close($conn);
		die('<br><span style="color:red; font-weight:bold">'
			. "Failed when getting list of formats.</span><br><br>"
			. "Hit your browser's back button to return "
			. "to the Lender Info page.<br><br>");
	}
	if (mysqli_num_rows($qry) == 0) { ?>
		<tr>
			<td class="adiblue" colspan="7" style="text-align:center; padding-top:10px; 
				padding-bottom:10px; padding-left:10px; padding-right:10px">
				<b>No special formats were found for this Automated Lender Form.  Click 
				the link at upper right to add one.</b>
			</td>
		</tr><?php
	} else {
		while ($row = mysqli_fetch_assoc($qry)) { 
		extract($row); ?>
		<tr>
			<td style="padding-right:10px; padding-left:10px; text-align:center; height: 17px;">
				<a href="javascript: Selected('<?php echo $fmt_id;?>')">Edit</a>
			</td>
			<td style="padding-right:10px; height: 17px;"><?php echo $fmt_ques;?></td>
			<td style="padding-right:10px; height: 17px;"><?php echo $fmt_field;?></td>
			<td style="text-align:center; padding-right:10px; height: 17px;"><?php echo $fmt_lines;?></td>
			<td style="text-align:center; padding-right:10px; height: 17px;"><?php echo $fmt_width;?></td>
			<td style="padding-right:10px; height: 17px;"><?php echo $aryBlankIf[$fmt_blanked];?></td>
			<td style="height: 17px;"><?php echo $fmt_blanked_field; ?></td>
			<td style="text-align:center; padding-right:10px; height: 17px;">
				<?php if(strlen($fmt_forced) > 0) echo 'Yes'; else echo 'No';?>
			</td>
		</tr><?php
	} // end of while
	mysqli_free_result($qry);
	mysqli_close($conn);
} // end of matches > 0 ?>
</table>
<p style="margin-top:20px; margin-bottom:20px; font-size:80%">
	<a href="#top">Top of Page</a>
</p>
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>

