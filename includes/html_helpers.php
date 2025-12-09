<?php

function CheckBoxPost($fld='')
{
	if ($fld > '') {
		if (isset($_POST[$fld])) return "Y";
		else return "N";
	} else {
		return '';
	}
}

function CheckboxTable($lookuptbl, $fldvalue, $changename, $cols, $nonebyitself)
{
	// Generates a table of checkboxes for standard lu_xxxxxx tables.

// CheckboxTable("lu_facilities", $ca_facilities_list, "Amenity", 3, true);
	$ckname = strtolower($changename);
	$wdth = round(100 / $cols, 0);

	echo '<table style="width:100%; border-style:none">';
	$sql2 = "SELECT lu_value, list_order FROM " . $lookuptbl . " ORDER BY list_order";

	$conn2 = ConnectDB();
	$qry2 = mysqli_query($conn2, $sql2);
	if (!$qry2) {
		mysqli_close($conn2);
		die("Unable to retrieve list from " . $lookuptbl . ".");
	}
	$cnt = 0;
	$idx = 0;
	while ($row2 = mysqli_fetch_row($qry2)) {
		if ($cnt == 0) echo '<tr>';
		echo '<td style="width:' . $wdth . '%; padding-right:8px">'
			. '<input type="checkbox" name="' . $ckname . '" id="' . $ckname
			. '" value="' . $row2[0] . '" onclick="Changed' . $changename . '(' . $idx . ')" ';
		if (stripos($fldvalue, $row2[0]) !== false) echo 'checked ';
		echo '/>&nbsp;' . $row2[0] . '</td>';
		$cnt++;
		$idx++;
		if ($cnt == $cols || ($nonebyitself && $row2[0] == "(None)")) {
			echo '</tr>';
			$cnt = 0;
		}
	}
	mysqli_free_result($qry2);
	mysqli_close($conn2);

	if ($cnt > 0) echo '</tr>';

	echo '</table>';
}

function ErrorPage($msg='', $head='', $goto='')
{
	// Displays error with continue link to either Main or Logout.

	if (!$msg > '') return;

	if ($goto > '') {
		$lnk = $goto;
	} elseif (isset($_SESSION['sn_vialink'])) {
		if ($_SESSION['sn_vialink'] == "N") $lnk = "adiMain.php";
		else $lnk = "adiLogout.php";
	} elseif (isset($_SESSION['sn_nosession'])) {
		if ($_SESSION['sn_nosession'] == "N") $lnk = "adiMain.php";
		else $lnk = "adiLogout.php";
	} else {
		$lnk = "adiLogout.php";
	}

	$txt = '<div style="margin-top:20px; margin-left:10px">';

	if ($head > '') {
		$txt .=	'<span style="color:red; font-size:140%; font-weight:bold">'
			. $head . '</span><br><br>';
	}

	$txt .= '<span style="color:rgb(0,0,248); font-weight:bold; font-size:110%">' . $msg . '</span>'
		. '<br><br>If this error persists, contact Tech Support.<br><br>'
		. 'Click <a href="' . $lnk . '">here</a> to continue.</div>';

	die($txt);
}

function OptYN($fld, $value)
{
	echo '&nbsp;&nbsp;';
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="Y" ';
	if ($value == 'Y') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />Yes&nbsp;&nbsp;';
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="N" ';
	if ($value == 'N') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />No&nbsp;&nbsp;';
}

function OptYNU($fld, $value)
{
	echo '&nbsp;&nbsp;';
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="Y" ';
	if ($value == 'Y') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />Yes&nbsp;&nbsp;';
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="N" ';
	if ($value == 'N') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />No&nbsp;&nbsp;';
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="U" ';
	if ($value == 'U') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />Unknown&nbsp;&nbsp;';
}

function OptYNURep($fld, $value)
{
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="Y" ';
	if ($value == 'Y') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />Yes&nbsp;&nbsp;';
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="N" ';
	if ($value == 'N') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />No<br>';
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="U" ';
	if ($value == 'U') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />No Representation';
}

function OptYNUA($fld, $value)
{
	echo '&nbsp;&nbsp;';
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="Y" ';
	if ($value == 'Y') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />Yes&nbsp;&nbsp;';
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="N" ';
	if ($value == 'N') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />No&nbsp;&nbsp;';
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="U" ';
	if ($value == 'U') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />Unknown&nbsp;&nbsp;';
	echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="N" ';
	if ($value == 'N') echo 'checked="checked" ';
	echo 'onclick="ChangedRadio(' . "'" . $fld . "'" . ')" />(n/a)&nbsp;&nbsp;';
}

function OptionsFromArray($aryIn,$arySelected)
{
	// Creates option list from single-dimensional array with array element as both
	// option value and text.
	foreach ($aryIn as $value) {
		echo '<option value="'. $value . '"';
		if ($value == $arySelected) echo ' selected="selected"';
		echo '>'.$value.'</option>';
	}
}

function OptionsFromArray2($aryIn, $arySelected)
{
	// Creates option list from mulit-dimensional array with array key as option value and array value as option text.
	foreach ($aryIn as $key => $value) {
		echo '<option value="'. $key . '"';
		if ($key == $arySelected) echo ' selected="selected"';
		echo '>'.$value.'</option>';
	}
}

function OptionsFromArray3($aryIn, $arySelected)
{
	// Creates option list from multi-dimensional array that uses array key for both option text and value.
	foreach ($aryIn as $key => $value) {
		echo '<option value="'. $key . '"';
		if ($key == $arySelected) echo ' selected="selected"';
		echo '>'.$key.'</option>';
	}
}

function OptionsFromIndexedArray($aryIn, $arySelected)
{
	// Creates option list from indexed array with array value as both option and text.
	foreach ($aryIn as $key => $value) {
		echo '<option value="'. $value . '"';
		if ($value == $arySelected) echo ' selected="selected"';
		echo '>'.$value.'</option>';
	}
}

function OptionsFromSubArray($aryIn='', $aryPos='0', $selValue='')
{
	// Creates option list from multi-dimensional array in which that array's value is a second array.
	// aryPos can be index (number) or text value.
	foreach ($aryIn as $key => $ary) {
		$txt = $ary[$aryPos];
		echo '<option value="'. $key . '"';
		if ($key == $selValue) echo ' selected="selected"';
		echo '>'.$txt.'</option>';
	}
}

function OptionsFromSubArray2($aryIn='', $selValue='')
{
	// Creates option list from multi-dimensional array in which that array's value is an associative array.
	// The key for the sub array is used as the option value and the key's value as the text.  This allows
	// for the options appearing in a predefined order instead of key order.
	foreach ($aryIn as $key => $ary) {
		$val = key($ary);
		$txt = $ary[$val];
		echo '<option value="'. $val . '"';
		if ($val == $selValue) echo ' selected';
		echo '>'.$txt.'</option>';
	}
}

function OptionsFromSubArray3($aryIn='', $selValue='', $key=0, $display=1)
{
	// Creates option list from multi-dimensional array in which that array's value is an array.
	// The last two parameters are the elements in the subarray to use for the value and text.
	foreach ($aryIn as $listorder => $ary) {
		$val = $ary[$key];
		$txt = $ary[$display];
		echo '<option value="'. $val . '"';
		if ($val == $selValue) echo ' selected';
		echo '>'. $txt . '</option>';
	}
}

function OptionsFromQuery($qryStr, $qryValueField, $qryDisplayField, $qrySelected)
{
	// Creates option list from provided query.
	$qryDBC = ConnectDB();
	$qryRst = mysqli_query($qryDBC, $qryStr);
	if (!$qryRst) {
		$err = mysqli_error($qryDBC);
		mysqli_close($qryDBC);
		echo '<option value="SQL ERROR">'.$err.'</option>';
		return;
	}
	while ($qryRow = mysqli_fetch_row($qryRst)) {
		$value = $qryRow[$qryValueField];
		$display = $qryRow[$qryDisplayField];
		if (strlen($value) > 0 && strlen($display) > 0) {
			echo '<option value="'.$value.'"';
			if ($value == $qrySelected) echo ' selected="selected"';
			echo '>'.$display.'</option>';
		}
	}
	mysqli_free_result($qryRst);
	mysqli_close($qryDBC);
}

function OptionGroupsFromQuery ($qryStr, $qryValueField, $qryDisplayField, $qrySelected, $qryGroupOn)
{
	// Creates option list with option groups from provided query.
	$qryDBC = ConnectDB();
	$qryRst = mysqli_query($qryDBC, $qryStr);
	if (!$qryRst) {
		$err = mysqli_error($qryDBC);
		mysqli_close($qryDBC);
		echo '<option value="ERROR">'.$qryStr.'</option>';
		return;
	}
	$oldGroup = '';
	$first = 'Y';
	while ($qryRow = mysqli_fetch_row($qryRst)) {
		$value = $qryRow[$qryValueField];
		$display = $qryRow[$qryDisplayField];
		$group = $qryRow[$qryGroupOn];

		if ($group != $oldGroup) {	// This is a new Group.
			echo '<option value=""></option>';
			if ($first == 'N') echo '</optgroup>';
			else $first = 'N';
			echo '<optgroup label="' . $group . '">';
			$oldGroup = $group;
		}
		if (strlen($value) > 0 && strlen($display) > 0) {
			echo '<option value="'.$value.'"';
			if ($value == $qrySelected) echo ' selected="selected"';
			echo '>'.$display.'</option>';
		}
	}
	if ($first == 'N') echo '</optgroup>';
	mysqli_close($qryDBC);
}

function PageError($pg='', $err='(unknown)', $sub='Error on Web Page', $diag=false)
{
	$txt = str_replace("<br />", "  ", $err);
	$txt = str_replace("<br/>", "  ", $txt);
	$txt = str_replace("<br>", "  ", $txt);
	trigger_error($txt);

	if ($sub == "") $sub = 'Error on Web Page';
	$eml = str_replace("<br />", "%0D%0A", $err);
	$eml = str_replace("<br>", "%0D%0A", $eml);
	$eml = htmlentities($eml);

	$htm = $err . '<br><br>'
		. 'If the error persists, <a href="mailto: support@resaledocpro.com?subject=' . $sub
		. '&body=Re: Page ' . $pg . '%0D%0A%0D%0ADear Tech Support,%0D%0A%0D%0AI was shown the following '
		. 'error message:%0D%0A%0D%0A' . $eml . '%0D%0A%0D%0APlease call or email with '
		. 'assistance.%0D%0A%0D%0AThank you,%0D%0A%0D%0AName:%20%0D%0APhone:%20%0D%0A%0D%0A">Email Tech Support</a>'
		. '<br><br>';
	if ($diag) {
		$htm .= '<a href="javascript: window.opener.location.replace(' . "'adiMain.php'" . '); window.close()">Main Menu</a>';
	} else {
		$htm .= '<a href="javascript: window.location.replace(' . "'adiMain.php'" . ')">Main Menu</a>';
	}
	echo $htm;
}

function PageHeader($prtText='', $cw="Y", $logout="Y", $title_only=false, $nologo=false)

{

    global $siteroot;


    if ($title_only) {
        echo '<style> a{ color: #a00000 !important; } </style>'
			. '<div class="container border-bottom border-danger-subtle">'
            . '<div class="row align-items-center">'
			. '<div class="col text-start">'
		    . '<h2><b>' . htmlspecialchars($prtText) . '</h2></b>'
            . '</div>'
			. '</div>'
            . '</div>';
    } elseif ($cw == "Y") {
        echo '<div class="container border-bottom border-danger-subtle">'
            . '<div class="row align-items-center">'
			. '<div class="col text-start">'
		    . '<h2><b>' . htmlspecialchars($prtText) . '</h2></b>'
			. '</div>';
        if ($nologo) {
            echo '<div class="col p-4 text-center"></div>';
        } else {
            echo '<div class="col p-4 text-center"><img src="images/logo.png" alt="Logo"></div>';
        }
        if ($prtText != "Please Log In" && $logout != "N") {
            echo '<div class="col text-end"><a class="btn btn-outline-danger" href="adiLogout.php">Log Out</a></div>';
        }
        echo '</div></div>';
    } else {
        echo '<div class="container border-bottom border-danger-subtle">'
		. '<div class="row align-items-center">'
		. '<div class="col text-start">'
		. '<h2><b>' . htmlspecialchars($prtText) . '</h2></b>'
		. '</div>'
		. '</div>'
		. '</div>';
		if ($nologo) {
            echo '<div class="col p-4 text-center"></div>';
        } else {
            echo '<div class="col p-4 text-center"><img src="images/logo.png" alt="Logo"></div>'
			. '<div class="col text-end"></div>';
        }
        echo '</div></div>';
    }


    if (stripos($siteroot, "aditest") !== false) {

        echo '<p style="font-size:200%; color:#a00000; margin-top:10px; margin-bottom:10px">'

            . '<b>Test System - Do not use for live processing!</b></p>';

    } elseif (stripos($siteroot, "adinew") !== false) {

        echo '<p style="font-size:200%; color:#a00000; margin-top:10px; margin-bottom:16px">'

            . '<b>Development System - Not for live processing!</b></p>';

    }

}

function RadiosFromQuery($sqlR, $fld, $value)
{
	$connR = ConnectDB();
	$qryR = mysqli_query($connR, $sqlR);
	if (!$qryR) {
		mysqli_close($connR);
		die("Radio query for " . $fld . " failed.");
	}

	while ($rowR = mysqli_fetch_row($qryR)) {
		echo '<input type="radio" name="' . $fld . '" id="' . $fld . '" value="' . $rowR[0] . '" ';
		if ($rowR[0] == $value) echo 'checked ';
		echo '/>' . $rowR[0] . '&nbsp;&nbsp;';
	}
	mysqli_free_result($qryR);
	mysqli_close($connR);
}

function StatesList ($qrySelected="??", $excludeCanada=false)
{
	// Creates states option list with groups for type and country.
	$first = 'Y';
	$qryDBC = ConnectDB();
	$qryStr = "SELECT DISTINCT StateAbbr, StateName FROM lu_states "
			. "WHERE NOT Country = 'Australia' ";
	if ($excludeCanada) $qryStr .= "AND NOT Country = 'Canada' ";
	$qryStr .= "ORDER BY Seqn";
	$qryRst = mysqli_query($qryDBC, $qryStr);
	if (!$qryRst) {
		$err = mysqli_error($qryDBC);
		mysqli_close($qryDBC);
		echo '<option value="ERROR - Contact Tech Support">ERROR - Contact Tech Support</option>';
		return;
	}
	while ($qryRow = mysqli_fetch_row($qryRst)) {
		$value = $qryRow[0];
		$group = $qryRow[1];

		if ($value == "--") {	// This is a new group.
			if ($first == 'N') echo '</optgroup>';
			else $first = 'N';
			echo '<optgroup label="' . $group . '">';
		} else {
			echo '<option value="'.$value.'"';
			if ($value == $qrySelected) echo ' selected="selected"';
			echo '>'.$value.'</option>';
		}
	}
	mysqli_close($qryDBC);
	echo '</optgroup>';
}

function StatesList2 ($qrySelected='??', $cntry='USA', $noAPO=true)
{
	// Creates states option list with NO groups.
	$qryDBC = ConnectDB();
	$qryStr = "SELECT DISTINCT StateAbbr, StateName, Seqn FROM lu_states "
			. "WHERE 1 = 1 ";
	if ($noAPO) {
		$qryStr .= "AND StateAbbr <> 'AA' AND StateAbbr <> 'AE' AND StateAbbr <> 'AP' "
				. "AND StateName <> 'US Military' AND StateName <> 'US States' ";
	}
	if ($cntry == "Canada") {
		$qryStr .= 'AND Country = "Canada" AND StateAbbr <> "--" ';
	} elseif ($cntry == "USA") {
		$qryStr .= 'AND Country = "USA" AND StateName <> "US States" ';
	} elseif ($cntry == "Australia") {
		$qryStr .= 'AND Country = "Australia" AND StateName <> "Australia" ';
	}

	$qryStr .= "ORDER BY Seqn";
	$qryRst = mysqli_query($qryDBC, $qryStr);
	if (!$qryRst) {
		$err = mysqli_error($qryDBC);
		mysqli_close($qryDBC);
		echo '<option value="ERROR - Contact Tech Support">ERROR - Contact Tech Support</option>';
		return;
	}
	while ($qryRow = mysqli_fetch_row($qryRst)) {
		$value = $qryRow[0];
		echo '<option value="'.$value.'"';
		if ($value == $qrySelected) echo ' selected';
		echo '>'.$value.'</option>';
	}
	mysqli_close($qryDBC);
}

function SystemError($type, $desc, $sql, $err)
{
	// Send email to admin describing error.
}

function TextAreaCreate($taFld='', $taValue='', $taCols=50, $taOnCng="Changed()", $taLines=5)
{
	if (strlen($taFld) == 0) return;
	echo '<textarea name="' . $taFld . '" id="' . $taFld . '" rows="'
		. TextAreaRows($taValue, $taCols, $taLines)
		.'" cols="' . $taCols . '" onchange="' . $taOnCng . '">' . $taValue . '</textarea>';
}

function TextAreaFormatText($value='')
{
	// DO THIS AFTER RETRIEVING DATA FROM TABLE.

	$value = trim($value);
	if (strlen($value) == 0) return '';

//	$value = str_replace(array('<br>', '<br/>', '<br />'), '', $value);
	$value = htmlspecialchars_decode($value, ENT_QUOTES);

	// Remove multiple single quotes.
	while (!strpos($value, "''") === false) {
		$value = str_replace("''", "'", $value);
	}
	if ($value == '') return '';

	// replace any 3 embedded consequtive spaces with 2.
	while (strpos($value, "   ") !== false) {
		$value = str_replace("   ", "  ", $value);
	}

	// Replace any triple CRs with double CRs.
	while (strpos($value, "\r\n\r\n\r\n") !== false) {
		$value = str_replace("\r\n\r\n\r\n", "\r\n\r\n", $value);
	}
//	while (strpos($value, "\r\n") !== false) {
//		$value = str_replace("\r\n", "\r", $value);
//	}
	return trim($value);
}

function TextAreaForHTML($txt='')
{
	if (!$txt > '') return '';
	return strtr($txt, array("\r\n" => '<br>', "\r" => '<br>', "\n" => '<br>'));
}

function TextAreaForVarchar($value='', $fldsize=255, $allowCR=false)
{
	if ($value == '') return '';
	if ($allowCR) $value = CleanText($value, "Y");
	else $value = CleanText($value, "N");
	if (strlen($value) > $fldsize) $value = substr($value, 0, $fldsize - 1);
	return $value;
}

function TextAreaPrepForSave($txt='')
{
	if ($txt == '') return '';
	$txt = strtr($txt, array("\r\n" => '<br>', "\r" => '<br>', "\n" => '<br>'));
	$txt = htmlspecialchars($txt);
	return $txt;
}


function TextAreaRows($v='', $width=50, $maxlines=5)
{	// Counts number of lines in input.  Returns string of lines needed.
	if (strlen($v) == 0) return '2';
	if ($width < 2) return '2';
	$v = nl2br($v);
	$a = explode('<br />', $v);
	$x = count($a) + 2;
	foreach ($a as $l) {
		if (strlen($l) > $width -1) {
			$w = strlen($l);
			$e = intval($w / $width -1);
			$x = $x + $e;
		}
	}
	if ($x > $maxlines) $x = $maxlines;
	return '' . $x;
}

function validRadio($name, $selected)
// Returns " - You must make a selection for xxx.\\n" if there is no selection.
{
	if (!$selected > '') return " - You must make a selection for " . $name . ".\\n";
	else return '';
}

function LoadStatesArray($country="USA", $filter="Select, States")
{
	// country & filter can be comma-delimited lists.
	$cWhere = '';
	$whereS = '';
	$filter = str_replace(" ", "", $filter);

	global $conn;

	$sqlS = "SELECT StateAbbr FROM lu_states ";
	$whereS = addWhere('StateAbbr <> "--"', $whereS);

	if (strtoupper($country) != "ALL") {
		$aryC = explode(",", $country);
		$cWhere = '';
		foreach($aryC as $c) {
			$cWhere = ' OR Country = "' . $c . '"';
		}
		if ($cWhere > '') {
			$cWhere = "(" . substr($cWhere, 4) . ")";
			$whereS = addWhere($cWhere, $whereS);
		}
	}

	if (strtoupper($filter) != "ALL") {
		$aryC = explode(",", $filter);
		$cWhere = '';
		foreach($aryC as $c) {
			$cWhere .= ' OR Filter = "' . $c . '"';
		}
		if ($cWhere > '') {
			$cWhere = "(" . substr($cWhere, 4) . ")";
			$whereS = addWhere($cWhere, $whereS);
		}
	}

	$sqlS .= $whereS . " ORDER BY seqn";

//die($sqlS);

	$qryS = mysqli_query($conn, $sqlS);
	if (!$qryS) {
		$err = mysqli_error($conn);
		return "Bad Query: " . $err . "  " . $sqlS;
	}
	if (mysqli_num_rows($qryS) == 0) return $sqlS;

	$ary = array();
	while ($rowS = mysqli_fetch_row($qryS)) {
		$ary[] = $rowS[0];
	}

	return $ary;
}

?>