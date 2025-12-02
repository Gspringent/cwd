<?php
require_once('adiInclude.php');
SessionSet(false, "adiLenderFieldsList");

/*
	Lists the CA fields from the database and provides filter from a search by a given word.
 */

// Test for active session:
//if (!isset($_SESSION['sn_active']))		die("Session expired.  Please close browser and log in again.");

if (!isset($_SESSION['sn_user_type'])) $ut = "System Admin";
else $ut = $_SESSION['sn_user_type'];

$err = '';
$action = NullPost('action');
$msg = '';
$matches = 0;
$order_number = '';
$lender_form_name = '';
$lender_code = '';
$v = array(); 					// just the field name and answer
$d = array(); 					// the standard question info 
$prntary = array();

if (isset($_SESSION['sn_order']) && $_SESSION['sn_order'] > 0) $ord = $_SESSION['sn_order'];
elseif (isset($_GET['ord']))	$ord = $_GET['ord'];
elseif (isset($_POST['ord'])) 	$ord = $_POST['ord'];
else $ord = -1;

if (!$ord > 0) {
    trigger_error("No order ID provided.");
    die("No order ID provided. Can't continue.<br><br>Hit your browser's back button to return "
            . "to the Order Info page.");
}

if (isset($_GET['lender'])) 		$lender = $_GET['lender'];
elseif (isset($_POST['lender'])) 	$lender = $_POST['lender'];
else $lender = -1;

if ($action == 'clearsettings') {
	setcookie('fields_filter', '', time()-3600, "/");
	$_POST['filter'] = "All";
	setcookie('fields_sort', $sort, time()+36000, "/");
	$_POST['sort'] = "Normal";
	setcookie('fields_dir', $directionr, time()+36000, "/");
	$_POST['direction'] = "Ascending";
	setcookie('fields_search_in', $searchIn, time()+36000, "/");
	$_POST['searchIn'] = "All 3";
	setcookie('fields_search_for', $searchFor, time()+36000, "/");
	$_POST['searchFor'] = "";
	$action = '';
}

if (isset($_POST['filter'])) 					$filter = $_POST['filter'];
elseif (isset($_COOKIE['fields_filter'])) 		$filter = $_COOKIE['fields_filter'];
else $filter = "All";

if (isset($_POST['sort'])) 						$sort = $_POST['sort'];
elseif (isset($_COOKIE['fields_sort'])) 		$sort = $_COOKIE['fields_sort'];
else $sort = "Normal";

if (isset($_POST['direction'])) 				$direction = $_POST['direction'];
elseif (isset($_COOKIE['fields_dir'])) 			$direction = $_COOKIE['fields_dir'];
else $direction = "Ascending";

if (isset($_POST['searchIn'])) 					$searchIn = $_POST['searchIn'];
elseif (isset($_COOKIE['fields_search_in']))	$searchIn = $_COOKIE['fields_search_in'];
else $searchIn = 'All 3';

if (isset($_POST['searchFor']))					$searchFor = $_POST['searchFor'];
elseif (isset($_COOKIE['fields_search_for']))	$searchFor = $_COOKIE['fields_search_for'];
else $searchFor = '';

if ($filter == 'spcl' && $lender < 1) $filter = "All";

$_SESSION['sn_fields_filter'] = $filter;
$_SESSION['sn_fields_sort'] = $sort;
$_SESSION['sn_fields_dir'] = $direction;
$_SESSION['sn_fields_search_in'] = $searchIn;
$_SESSION['sn_fields_search_for'] = $searchFor;

if ($action == 'setcookies') {
	setcookie('fields_filter', $filter, time()+36000, "/");
	setcookie('fields_sort', $sort, time()+36000, "/");
	setcookie('fields_dir', $direction, time()+36000, "/");
	setcookie('fields_search_in', $searchIn, time()+36000, "/");
	setcookie('fields_search_for', $searchFor, time()+36000, "/");
	$action = '';
}

$aryFilter = 
	array("All", "spcl", "prog", "orders", "ca1", "ca2", "ca3", "ca4", "ca5", "ca6", "ca7", "ca9", "cam", "misc");
if ($lender < 1) $aryFilter = array_diff($aryFilter, array('spcl', 'prog'));

$aryFilterMsg = array(
    "All" => "All available fields",
    "spcl" => "Special lender fields for this form.",
    "prog" => "Fields created as needed by Approve Order.",
    "orders" => "Data specific to this order.",
    "ca1" => "Name, Location, ID Codes, Relationship, Operational Setttings",
    "ca2" => "Facilities/Amenities, Services, Rules, Parking, Renting/Leasing",
    "ca3" => "Home/Unit Counts, Ownership, Occupancy, Assessments, Late Fees",
    "ca4" => "Buildings & Construction, Phasing, Developer Control, Land Use",
    "ca5" => "Legal Structure, Management, Litigation",
    "ca6" => "Budget, Delinquencies, Reserves, Loans, Special Assessments",
    "ca7" => "Insurance Types, Coverages, Providers",
    "ca9" => "Special information for lenders",
    "cam" => "Management company data.",
    "misc" => "Dates, master association."
);
if ($lender < 1) {
    unset($aryFilterMsg['spcl']);
    unset($aryFilterMsg['prog']);
}

$arySort = array(
    "Normal" => "Seqn ASC",
    "Table Name" => "TableName ASC, Seqn ASC",
    "Field Name" => "FieldName ASC",
    "Description" => "Description ASC",
    "Data Type" => "DataType ASC, TableName ASC, FieldName ASC",
    "Data Value" => "FieldValue ASC, TableName ASC, FieldName ASC"
);

if ($ut != "System Admin") unset($arySort["Field Name"]);

if ($ut == "System Admin") {
    $arySearch = array("Field Name", "Description", "Field Value", "All 3");
} else {
    $arySearch = array("All 3");
    $searchIn = "All 3";
}

if ($action == '') {
    // Get the regular data field names and values.
    // Returns a single row with a huge number of fields.

    $conn = ConnectDB();
    $sql = "CALL GetLenderData(" . $ord . ", " . $_SESSION['sn_user_id'] . ")";
    $qry = mysqli_query($conn, $sql);
    if (!$qry) {
        trigger_error("Call to GetLenderData failed: " . mysqli_error($conn));
        mysqli_close($conn);
        die("Failed to retrieve data.<br><br>Hit your browser's back button to return "
                . "to the Order Info page.");
    }
    $result = mysqli_fetch_assoc($qry);
    foreach ($result as $fld => $val) {
        $v[$fld] = $val;
    }
    mysqli_next_result($conn);// added by rob 7/27/2017
    $order_number = $v['ord_number'];
    $lender_form_name = $v['lender_form_name'];
    $lender_code = $v['ord_lender_id'];
    mysqli_free_result($qry);
    
// With a CALL, closing then re-opening connection resets cursor.  
// If it's not done, next query throws an error.
    mysqli_close($conn);
    $conn = ConnectDB();

    // Get the "standard" question information.
    $sql = 'SELECT ListOrder, TableName, FieldName, Description, DataType '
    		. 'FROM lender_fields '
            . 'WHERE NOT TableName = "prog"'
            . ' AND NOT TableName = "spcl"'
            . ' AND NOT TableName = "Setasign" '
            . 'ORDER BY ListOrder';
    $qry = mysqli_query($conn, $sql);
    if (!$qry) {
        trigger_error("Failed when retrieving lender questions: " . mysqli_error($conn));
        mysqli_close($conn);
        die("Failed to retrieve questions.<br><br>Hit your browser's back button to return "
                . "to the Order Info page.");
    }
    while ($row = mysqli_fetch_assoc($qry)) {
        extract($row);
        if (array_key_exists($FieldName, $v)) {
            $FieldValue = $v[$FieldName];
        } else {
            $FieldValue = "<span style='color:red'><b>No Lender Data value!</b></span>";
            $msg .= "Field " . $FieldName . " is not in the lender_fields table.\\n";
        }
        $d[$ListOrder] = array('TableName' => $TableName,
            'FieldName' => $FieldName,
            'Description' => $Description,
            'DataType' => $DataType,
            'FieldValue' => $FieldValue
        );
    }
    mysqli_free_result($qry);
    unset($v);

    // Add rows to $d for any lender_answers found.
    $sql = 'SELECT '
        . 'IF(ListOrder IS NOT NULL, ListOrder,'
        . ' IF(ques_listorder IS NOT NULL, CONCAT("spcl_", LPAD(ques_listorder, 2, "0")), ""))'
        . ' AS ListOrder, '
        . 'IF(TableName IS NOT NULL, TableName,'
        . ' IF(ques_id IS NOT NULL, "spcl", "prog")) AS TableName, '
        . 'ansr_field AS FieldName, '
        . 'IF(Description IS NOT NULL, Description,'
        . ' IF(ques_text IS NOT NULL, ques_text, "(No description.)")) AS Description, '
        . 'IF(DataType IS NOT NULL, DataType,'
        . ' IF(ques_format IS NULL, "(unknown)",'
        . '  IF(ques_format = "TL", "Longtext", "Text"))) AS DataType, '
        . 'ansr_value AS FieldValue '
        . 'FROM lender_answers '
        . 'LEFT JOIN lender_questions ON ansr_field = ques_field'
        . ' AND ques_lender = ' . $lender . ' '
        . 'LEFT JOIN lender_fields ON ansr_field = FieldName '
        . 'WHERE ansr_ord = ' . $ord . ' AND ansr_lender = ' . $lender
        . ' ORDER BY ques_listorder, ListOrder';
    $qry = mysqli_query($conn, $sql);
    if (!$qry) {
        trigger_error("Failed fetching lender answers & questions for ord_id " . $ord
                . ' ' . mysqli_error($conn) . '  SQL: ' . $sql);
        mysqli_close($conn);
        die("Failed to fetch special questions and answers.");
    }
    if (mysqli_num_rows($qry) > 0) {
	    $x = 1;
	    while ($row = mysqli_fetch_assoc($qry)) {
	        extract($row);
	        if (strlen($ListOrder) == 0) {
	            $ListOrder = 'prog_' . str_pad($x, 2, "0", STR_PAD_LEFT);
	            $x++;
	        }
	        $d[$ListOrder] = array('TableName' => $TableName,
	            'FieldName' => $FieldName,
	            'Description' => $Description,
	            'DataType' => $DataType,
	            'FieldValue' => $FieldValue
	        );
	    } // end of read while
	} // end of records returned
    mysqli_free_result($qry);

	// Create a temp table to use for sorting
	$sql = "DROP TEMPORARY TABLE IF EXISTS lender_fields_sort";
	$qry = mysqli_query($conn, $sql);
	
	$sql = "CREATE TEMPORARY TABLE lender_fields_sort ( "
		. '`Seqn` VARCHAR(16) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL , '
		. '`TableName` VARCHAR(64) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL , '
		. '`FieldName` VARCHAR(64) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL , '
		. '`Description` VARCHAR(256) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL , '
		. '`DataType` MEDIUMTEXT CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL, '
		. '`FieldValue` MEDIUMTEXT CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL ) '
		. 'ENGINE = InnoDB CHARSET=utf8 COLLATE utf8_general_ci';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
	    trigger_error("Failed to create temp table for sorts:\r\n  Err: " . mysqli_error($conn)
	    	. "\r\n  SQL: " . $sql . "\r\n");
	    mysqli_close($conn);
	    die("Failed to create table for sorting.");
	}
	
	foreach ($d as $i => $a) {
		$a['Seqn'] = $i;
		if ($filter == 'All') {
			// don't do filter test
		} else {
			if ($a['TableName'] != $filter) continue;
		}
		if (strlen($searchFor) > 0) {
			if ($searchIn == 'All 3') {
				if (stripos($a['FieldName'], $searchFor) === false 
				&& stripos($a['Description'], $searchFor) === false
				&& stripos($a['FieldValue'], $searchFor) === false) {
					continue;
				}
			}
			if ($ut == "System Admin") {  
				if ($searchIn == 'Field Name' && stripos($a['FieldName'], $searchFor) === false) continue;
				if ($searchIn == 'Description' && stripos($a['Description'], $searchFor) === false) continue;
				if ($searchIn == 'Field Value' && stripos($a['FieldValue'], $searchFor) === false) continue;
			}
		}
		$sql = 'INSERT INTO lender_fields_sort '
			. '( Seqn, TableName, FieldName, Description, FieldValue, DataType ) VALUES ( '
			. '"' . $a['Seqn'] . '", '
			. '"' . $a['TableName'] . '", '
			. '"' . $a['FieldName'] . '", '
			. '"' . $a['Description'] . '", ' 
			. '"' . $a['FieldValue'] . '", '
			. '"' . $a['DataType'] . '" )';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
		    trigger_error("Failed to insert record into temp table for sorts:\r\n  Err: " . mysqli_error($conn)
		    	. "\r\n  SQL: " . $sql . "\r\n");
		    mysqli_close($conn);
		    die("Failed to insert record for sorting.");
		}
	} // end of foreach
	
	$qrysort = $arySort[$sort];
	if ($direction == "Ascending") $qrysort = str_replace(" DESC", " ASC", $qrysort);
	else $qrysort = str_replace(" ASC", " DESC", $qrysort);
	
	// Read back table data sorted in order needed.
	$sql = 'SELECT * FROM lender_fields_sort '
		.	'ORDER BY ' . $qrysort;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
	    trigger_error("Failed to read back sorted data:\r\n  Err: " . mysqli_error($conn)
	    	. "\r\n  SQL: " . $sql . "\r\n");
	    mysqli_close($conn);
	    die("Failed to read back sorted data.");
	}
	
	if (mysqli_num_rows($qry) > 0) {
		while($ary = mysqli_fetch_assoc($qry)) {
			if (strlen($ary['DataType']) == 0) {
				if (strlen($ary['DataValue']) < 80) $ary['DataType'] = "Text";
				else $ary['DataType'] = "Textarea";
			}
			$prntary[] = $ary;
		}
	}
	
	$sql = "DROP TEMPORARY TABLE IF EXISTS lender_fields_sort";
	$qry = mysqli_query($conn, $sql);
	mysqli_close($conn);

} // end of action = ''

	
$matches = count($prntary);

if (isset($_SESSION['sn_order']) && $_SESSION['sn_order'] > 0) $backto = "Back";
else $backto = "Close";

if ($action == "back" || $action == "close") {
	unset($_SESSION['sn_fields_filter']);
	unset($_SESSION['sn_fields_sort']);
	unset($_SESSION['sn_fields_dir']);
	unset($_SESSION['sn_fields_search_in']);
	unset($_SESSION['sn_fields_search_for']);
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

        <title>Lender Report Fields</title>

		<script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>

        <script type="text/javascript">

            var err = "<?php echo $err; ?>";
            var actn = "<?php echo $action; ?>";
            var msg = "<?php echo $msg; ?>";

            if (err > '') {
                var txt = "An error occurred when generating this page.  " +
                        "Please contact Tech Support with the following message:  \n" + err;
                alert(txt);
            }

            if (actn == "back") window.location.replace("adiOrderInfo.php");
            if (actn == "home") window.location.replace("adiMain.php");
            if (msg > '') alert(msg);


            function ChangedSearchFor()
            {
                var txt = document.getElementById("searchFor").value;
                while (txt.indexOf('"') > -1) {
                    txt = txt.replace('"', '');
                }
                document.getElementById("searchFor").value = txt;
                SubmitIt('');
            }

            function ChangedSearchIn()
            {
            	var txt = document.getElementById("searchIn").value;
                var txt2 = document.getElementById("searchFor").value;
                if (txt == "Field Name") document.getElementById('sort').value = "Field Name";
                if (txt == "Description") document.getElementById('sort').value = "Description";
                if (txt == "Field Value") document.getElementById('sort').value = "Data Value";
                if (txt2 > '') SubmitIt('');
            }

            function ClearSearch()
            {
                document.getElementById('searchFor').value = '';
                document.getElementById('searchIn').value = "All 3";
                document.getElementById('sort').value = "Normal";
                SubmitIt('');
            }

            function SubmitIt(actn)
            {
                if (actn == undefined) actn = '';
                EnableAllControls(document.adiLenderFieldsList);
                document.getElementById('action').value = actn;
                document.adiLenderFieldsList.submit();
            }

        </script>
		<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

    </head>
    <body>
<div class="container">
        <form name="adiLenderFieldsList" action="adiLenderFieldsList.php" method="post">
            <?php PageHeader("Lender Form Data"); ?>
            <input type="hidden" name="action" 	id="action" value="<?php echo $action; ?>" />
            <input type="hidden" name="ord" 	id="ord" 	value="<?php echo $ord; ?>" />
            <input type="hidden" name="lender" 	id="lender"	value="<?php echo $lender; ?>" />

            <table style="margin-bottom:10px; margin-top:5px; width:99%">
                <tr>
                    <td>
                        <table>
                            <tr>
                                <td colspan="4" class="adiblue" 
                                    style="padding-bottom:10px; font-size:125%; font-weight:bold">
                                        <?php echo "Order " . $order_number;?>					
                                </td>
                            </tr>
                            <tr>
                                <td colspan="4" class="adiblue" 
                                    style="padding-bottom:20px; font-size:125%; font-weight:bold">
                                        <?php echo 'Form ID ' . $lender_code . " - " . $lender_form_name;?>
                                </td>
                            </tr>
                            <tr>
                                <td style="height: 25px">Show</td>
                                <td colspan="3">
                                    <select name="filter" id="filter" onchange="SubmitIt('')" >
                                        <?php OptionsFromArray($aryFilter, $filter); ?>
                                    </select>&nbsp;-&nbsp;<?php echo $aryFilterMsg[$filter]; ?>
                                </td>
                            </tr>

                            <tr>
                                <td style="height: 25px">Sort By</td>
                                <td>
                                    <select name="sort" id="sort" onchange="SubmitIt('')" >
                                        <?php OptionsFromArray3($arySort, $sort); ?>
                                    </select>&nbsp;&nbsp;
                                </td>
                                <td colspan="2">
                                    <select name="direction" id="direction" onchange="SubmitIt('')" >
                                        <option value="Ascending"
                                        <?php if ($direction == "Ascending") echo ' selected'; ?>>Ascd</option>
                                        <option value="Descending"
                                        <?php if ($direction == "Descending") echo ' selected'; ?>>Desc</option>
                                    </select>
                                </td>
                            </tr>

                            <tr>
                                <td style="height: 25px">Search&nbsp;&nbsp;</td>
                                <td id="searchCol">
                                    <select name="searchIn" id="searchIn" onchange="ChangedSearchIn()" >
                                        <?php OptionsFromArray($arySearch, $searchIn); ?>
                                    </select>&nbsp;
                                </td>
                                <td>
                                    <input type="text" name="searchFor" id="searchFor" size="20" 
                                    	value="<?php echo $searchFor; ?>" onchange="ChangedSearchFor()" />
                                    &nbsp;&nbsp;
                                </td>
                                <td>
                                    <a href="#" onclick="javascript: ClearSearch()">Clear Search</a>
                                </td>                    
                            </tr>
                        </table>
                    </td>
                    <td style="text-align:right; vertical-align:top">
                        <table style="float:right">
                            <tr>
                                <td style="text-align:left; line-height:125%">
                                	<?php if ($backto = "Back") { ?>
                                        <a href="javascript: SubmitIt('back')">Back</a><br>
                                        <a href="javascript: SubmitIt('home')">Main Menu</a>
                                    <?php } else { ?>
                                        <a href="adiLogout.php">Close</a>
                                    <?php } ?>
                                    <br>
                                    <a href="javascript: SubmitIt('setcookies')">Save Settings</a><br>
                                    <a href="javascript: SubmitIt('clearsettings')">Reset Defaults</a>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            <table style="width:99%; margin-top:10px; margin-bottom:10px; margin-left:5px">
                <tr>
                	<td class="adiblue" style="font-size:80%"><b>
                		<?php echo $matches . " Matches Found";?></b>
                	</td>
                    <td class="adiblue" style="text-align:right; font-size:80%; padding-right:5px">
                        <b>* Calculated field - Not in database.</b>
                    </td>
                </tr>
            </table>

            <table class="main">
                <tr>
                    <th>Seqn</th>
                    <th>Table</th>
            <?php if ($ut == "System Admin") { ?>
            		<th>Field</th>
            <?php } ?>
                    <th>Description</th>
            <?php if ($ord > 0) { ?>
                    <th>Value</th>
            <?php } ?>
                    <th>Type</th>
                </tr>
<?php
if ($matches == 0) { ?>
				<tr><td colspan="5" style="color:red; font-weight:bold">
					Sorry, your search did not return any matches.
				</td></tr><?php
			 
} else { 
    foreach($prntary as $i => $a) {
		extract($a); ?>
                <tr>
                    <td style="padding-right:10px"><?php echo $Seqn; ?></td>
                    <td style="padding-right:10px"><?php echo $TableName; ?></td>
	<?php if ($ut == "System Admin") { ?>
                    <td style="padding-right:10px"><?php echo $FieldName; ?></td>
    <?php } ?>
                    <td style="width:35%; padding-right:15px"><?php echo $Description; ?></td>
    <?php
    	  if ($DataType == "Longtext") { ?>
                    <td style="width:35%; padding-right:10px">
		<textarea style="width:100%" rows="4"><?php echo ReadPrep($FieldValue);?></textarea>
					</td>
	<?php } else { ?>
					<td style="width:35%; padding-right:10px">
						<?php echo ReadPrep($FieldValue);?>
					</td>
    <?php } ?>
                    <td>
                    	<?php echo $DataType;?> 
                    </td>
                </tr><?php
	} // end of foreach
} // end of matches > 0 
?>
            </table>

            <p style="margin-top:12px; margin-bottom:10px; margin-left:5px"><?php if ($backto = "Back") { ?>
                    <a href="javascript: SubmitIt('back')">Back</a><?php } else {
                    ?>
                    <a href="adiLogout.php">Close</a><?php }
                ?>
            </p>

            <script type="text/javascript">
                var ut = "<?php echo $ut; ?>";
                if (!(ut == "System Admin")) {
                    document.getElementById('searchCol').style.display = "none";
                }
            </script>
        </form>
     <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>

