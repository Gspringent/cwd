<?php
require('fpdf/fpdf.php');
require_once('adiInclude.php');
SessionSet(false, "adiReportCAInfo");

/*
	2024-08-11 - Removed references to ADI.

	Generates report of installed CA info.  Sections can be printed individually or as an entire report.  
	Supplemental data is printed if there, based upon query.
	
	This page is called by adiAssnInfo (for a single report) or by adiAssnList for all.  (After 2 warnings!)
	
	Only one pass is made.  The form is never resubmitted.  It does not show any text. If successful, 
	it opens the .pdf that is created in a new window.
	
	The printing of given field, and order in which it is printed, is controlled by table ca_report_fields.
	It lists the table, field name,	description, type of data, formatting, etc.  If a field is not printing, 
	that means that it is not in that table and should be added.
	
	Report is printed by looping through all fields in ca_report_fields, in order, and showing the data that
	is in the ca[x] record.  That data is loaded from the ca[x] table into $v (for 'values') array prior to
	beginning the printing.  $v array's key is the field name (ca_cam, ord_id, etc.) so that it can be related 
	to the data in ca_report_fields.
	
	Any supplemental data (e.g. the NJ or NCRealtor report) will only be added to the arrays when that
	association's state (1) indicates it is needed and (2) the data record is available for that assn.
	
	Data access errors are loaded into $_SESSION['sn_error'].  This should be tested for being > '' after
	calling each function.  The function will return whatever data it has when the first error occurs 
	and place the description of the error into sn_error. 
	
	These arrays could be huge, especially if there is a lot of text in the various notes fields.  Memory may
	be an issue, but has not been so far.
*/	


class PDF extends FPDF
{
	// Page header
	function Header()
	{
		global $d, $v, $caminfo;
		$this->SetFont('Arial', 'B', 12);
		$this->Cell(250, 14, "Association Settings");
		$this->SetFontSize('10');
		$this->Cell(0, 12, $caminfo['cam_name'], 0, 1, "R");
		$this->Ln(2);
		$this->Cell(400, 12, $_SESSION['rpt_ca_name']);
		$this->SetFontSize('8');
		
		// If sorted by manager, add this line.
		if ($_SESSION['rpt_ca_mgr'] > '') $txt = $_SESSION['rpt_ca_mgr'];
		else $txt = "";
		$this-> Cell(0, 12, $_SESSION['rpt_ca_mgr'], 0, 1, "R");
		$this->Ln(4);
		
		// If not the very first page for an association, print the continuing heading.	
		if ($_SESSION['sn_section'] > '') {
			$this->Cell(400, 12, "Continuing " . $_SESSION['sn_section'], 0, 0, "L", true);
			if ($_SESSION['rpt_ca'] == "blank") $txt = '';
			else $txt = "ResaleDocPro ID " . $_SESSION['rpt_ca'] . "   Client ID " . $_SESSION['rpt_ca_code']; 
			$this->Cell(0, 12, $txt, 0, 1, "R", true);
			$this->Ln(2);
		}
		$this->SetFont('', '', 8);
	}
	
	// Page footer
	function Footer()
	{
		// Position at 1.5 cm from bottom
		$this->SetY(-15);
		// Arial italic 8
		$this->SetFont('Arial','I',7);
		// Page number
		$this->Cell(20, 10, 'Page '.$this->PageNo(), 0, 0);
		$this->Cell(500, 10, "Copyright 2018 Association Data, Inc.  Public distribution of this document is prohibited.", 0, 0, "C");
		$this->Cell(0, 10, $_SESSION['sn_report_time'], 0, 0, "R"); 
	}

}	// End of class extension.

// FUNCTIONS OUTSIDE OF CLASS
// EXISTING DATABASE CONNECTION IS ASSUMED.

function GetCheckboxArray($tbl='')
{
	$myary = array();
	if (strlen($tbl) == 0) return $myary;
	
	global $conn;
	
	$sql2 = "SELECT lu_value FROM " . $tbl . " ORDER BY list_order";
	$qry2 = mysqli_query($conn, $sql2);
	if (!$qry2) {
		$_SESSION['sn_error'] = "GetCheckboxArray: Unable to retrieve data from table " 
			. $tbl . ".";
		return $myary;
	}
	if (mysqli_num_rows($qry2) == 0) {
		$_SESSION['sn_error'] = "GetCheckboxArray: No records returned from table " 
			. $tbl . ".";
		mysqli_free_result($qry2);
		return $myary;
	}
	while ($row2 = mysqli_fetch_row($qry2)) {
		$myary[] = "__  " . $row2[0];
	}
	return $myary;
}

function GetDataArray($tbl='', $key='', $keyval='')
{
	global $conn;
	
	$myary = array();	
	$sql2 = "SELECT * FROM " . $tbl . " WHERE " . $key . " = " . $keyval;
	$qry2 = mysqli_query($conn, $sql2);
	if (!$qry2) {
		$_SESSION['sn_error'] = "GetData: Unable to retrieve data from table " . $tbl . " for ID " . $keyval . ".";
		return $myary;
	}
	if (mysqli_num_rows($qry2) == 0) {
		if (substr($tbl, 0, 2) == "ca") {
			$_SESSION['sn_error'] = "GetData: No records returned from table " . $tbl . " for ID " . $keyval . ".";
		}
		mysqli_free_result($qry2);
		return $myary;
	}
	$myary = mysqli_fetch_assoc($qry2);
	$myary = ReadPrep($myary);
	mysqli_free_result($qry2);
	return $myary;
}
		
function GetLookupArray($str)
{
	$ary = array();
	while (strlen($str) > 0) {
		if (strpos($str, ":") === false) {
			// there has been an error.
			break;
		} else {
			$x = strpos($str, ":");
//			echo 'found : at ' . $x . '<br>';
			$key = substr($str, 0, $x);
//			echo 'key is: ' . $key . '<br>';
			$str = substr($str, $x + 1);
//			echo 'trimmed string is now: ' . $str . '<br>';
			if (strpos($str, "|") === false) {
				// there are no more entries
				$vlu = $str;
				$str = '';
			} else {
				$x = strpos($str, "|");
//				echo 'found | at: ' . $x . '<br>';
				$vlu = substr($str, 0, $x);
//				echo 'value is: ' . $vlu . '<br>';
				$str = substr($str, $x + 1);
//				echo 'trimmed string is now: ' . $str . '<br><br>';
			}
			$ary[$key] = $vlu;
		}
	}
	return $ary;
}

function PrintBlankPage($tbl='')
{
	global $pdf, $d;
	
	if ($tbl == '') {
		$_SESSION['sn_error'] = "PrintTableData: Missing table name parameter.";
		return;
	}
	
	if (count($d) == 0)	{
		$_SESSION['sn_error'] = "PrintTableData: No description fields in the array.";
		return;
	}
	
	// Clear the section name.
	$_SESSION['sn_section'] = '';
	
	// See if print is already too close to the bottom.  If so, go to new page.
	TestNewPage(65);
	
	// Print the section header.
	if ($tbl == "pa_data") {
		$_SESSION['sn_section'] = "PA Disclosure Data";
	} else {
		$_SESSION['sn_section'] = "Section " . substr($tbl, 2, 1);
	}
	
	// Get the table description.
	$ary = $d['ca_id'];
	$_SESSION['sn_section'] .= " " . $ary['fld_desc'];
	
	$pdf->Ln(6);
	$pdf->SetFont('Arial','B', 8);
	$pdf->Cell(0, 12, $_SESSION['sn_section'], 0, 1, "L", true);
	$pdf->SetFont('Arial','', 8);
	$pdf->Ln(4);
	
	// Loop through fields in table provided, beginning with FOURTH field.
	// This skips the ca_id and cam_id, which are redundant. ca_last_update doesn't apply.
	$item = 0;
	foreach ($d as $fldName => $fldData) {
		if ($item >= (count($d) - 1)) {		// this is the last item in this table.  suppress heading.
			$_SESSION['sn_section'] = '';
		}
				
		if ($item > 2) {		// ca_id and cam_id are bypassed
			BlankRow($fldName);
		}
		$item++;
	}
}

function PrintTableData($ca=0, $tbl='')
{
	global $pdf, $d, $v;

	if ($ca < 1) {
		$_SESSION['sn_error'] = "PrintTableData: Invalid association ID (" . $ca . ").";
		return;
	}
	if ($tbl == '') {
		$_SESSION['sn_error'] = "PrintTableData: Missing table name parameter.";
		return;
	}
	
	// See if there is data for this association and table.
	if (count($v) == 0) {
		$_SESSION['sn_error'] = "PrintTableData: No data fields in the array.";
		return;
	}
		
	if (count($d) == 0)	{
		$_SESSION['sn_error'] = "PrintTableData: No description fields in the array.";
		return;
	}
	
	// Clear the section name.
	$_SESSION['sn_section'] = '';
	
	// See if print is already too close to the bottom.  If so, go to new page.
	TestNewPage(65);
	
	// Print the section header.
	if ($tbl == "pa_data") {
		$_SESSION['sn_section'] = "PA Disclosure Data";
	} else {
		$pdf->Ln(5);
		$_SESSION['sn_section'] = "Section " . substr($tbl, 2, 1);
	}
	
	// Get the table description.
	$ary = $d['ca_id'];
	$_SESSION['sn_section'] .= " " . $ary['fld_desc'];
	
	$pdf->Ln(6);
	$pdf->SetFont('Arial','B', 8);
	$pdf->Cell(400, 12, $_SESSION['sn_section'], 0, 0, "L", true);
	$pdf->Cell(0, 12, "Our ID" . $_SESSION['rpt_ca'] . "  Client ID " . $_SESSION['rpt_ca_code'], 0, 1, "R", true);
	$pdf->SetFont('Arial','', 8);
	$pdf->Ln(4);
	
	// Loop through fields in table provided, beginning with THIRD field.
	// This skips the ca_id and cam_id, which are redundant.
	$item = 0;
	foreach ($d as $fldName => $fldData) {
		if ($item >= (count($d) - 1)) {		// this is the last item in this table.  suppress heading.
			$_SESSION['sn_section'] = '';
		}
				
		if ($item != 0 && $item != 1) {		// ca_id and cam_id are bypassed
			TableRow($fldName, $tbl);
		}
		$item++;
	}
}

function tab($n=1)
{
	global $pdf;
	$n = $n * 15;
	$loc = $pdf->GetX();
	$pdf->SetX($loc + $n);
}

function BlankRow($fldName='')
{

	global $pdf, $d, $conn;
	
	if ($fldName == '') return;
	
	// Extract the info.
	$ary = $d[$fldName];
	extract($ary);
	$txt = '';
	if (strlen($fld_indent) == 0) $fld_indent = 1;
	
	// Prepare title/question for printing.
	if (strlen($fld_desc) == 0) $fld_desc = $fldName;
	
	// future use fields are not printed.
	if (strpos(strtolower($fld_desc), "future use") !== false) return;
	
	// since there are no answers, and they will have to be written in, 
	// make all rows minimum of 20 tall. Answer area for memo and long
	// text is full width.

	if ($fld_format == "list") TestNewPage(60);
	else TestNewPage(25);
	
	// if field is a lookup/array, get the options and add them to the question.
	$aryOptions = array();
	$maxlength = 0;
	$totlength = 0;
	
	// Special logic for blank report fields.  Provides data that cannot be included
	//	in ca_report_fields table due to producing regular reports.
	
	if ($fldName == "ca_facilities_ownership") {
		$aryOptions = array("Association", "Developer", "Other", "(n/a)");
		$totlength = $pdf->GetStringWidth("Association    Developer    Other    (n/a)");
		$maxlength = $pdf->GetStringWidth("Association");
	}
		
	if ($fldName == "pa_association_voting_type") {
		$aryOptions = array("Cumulative", "Class");
		$totlength = $pdf->GetStringWidth("Cumulative    Class");
		$maxlength = $pdf->GetStringWidth("Cumulative");
	}
	
	$intervals = "M:Monthly|Q:Quarterly|S:Semi-Annually|A:Annually|1:Single Payment|O:Other|V:(Varies by Unit)|N:(n/a)";
	
	if ($fldName == "ca_asmt_reg_int") {
		$fld_lu_table = "array";
		$fld_lu_value = "";
		$fld_lu_return = str_replace("|1:Single Payment", "", $intervals);
		$fld_lu_return = str_replace("|N:(n/a)", "", $intervals);
	}
	if ($fldName == "ca_fin_special_int") {
		$fld_lu_table = "array";
		$fld_lu_value = "";
		$fld_lu_return = $intervals;
	}
	if ($fld_table == "ca8" && strrpos($fldName, "_int") !== false) {
		$fld_lu_table = "array";
		$fld_lu_value = "";
		$fld_lu_return = $intervals;
	}
	
	if ($fld_lu_table > "") {
		
		if ($fldName == "ca_fin_budget_beg_month") {
			// don't do that field.
		
		} elseif ($fld_lu_table == "users" || $fld_lu_table == "management_firms"
			|| $fld_lu_table == "attorneys") {
			// nothing is done because a key is required.
				
		} elseif ($fld_lu_table == "array" && $fld_lu_return > '') {
			$ary = explode("|", $fld_lu_return);
			foreach($ary as $val) {
				$colon = strpos($val, ":");
				$str = substr($val, $colon + 1);
				$aryOptions[] = $str;
				$howlong = $pdf->GetStringWidth($str);
				if ($howlong > $maxlength) $maxlength = $howlong + 3;	// +3 for 4 spaces,
				$totlength = $totlength + $howlong + 3;					//	if needed.
			}
			if ($fldName == "boa_master_type") $totlength = 9999;
		
		} elseif ($fld_lu_match > '' && $fld_lu_return > '') {
			$sql2 = "SELECT " . $fld_lu_return 
				.	" FROM " . $fld_lu_table
				.	" WHERE " . $fld_lu_match . ' > "0"';
			if (substr($fld_lu_table, 0, 3) == "lu_") {
				$sql2 .= " ORDER BY list_order";
			}
			$qry2 = mysqli_query($conn, $sql2);
			if (!$qry2) {
				// just skip adding the options.
				die("Option query failed:\\n" . mysqli_error($conn) . "\\n" . $sql2);
			} else {
				while ($row2 = mysqli_fetch_row($qry2)) {
					$str = $row2[0];
					$aryOptions[] = $str;
					$howlong = $pdf->GetStringWidth($str);
					if ($howlong > $maxlength) $maxlength = $howlong + 3;	// +3 for 4 spaces,
					$totlength = $totlength + $howlong + 3;					//	if needed.
				}
				mysqli_free_result($qry2);
			}					
		} // end of different field value types.
		
	} // end of lu_table has value.

	// end of descripton is 30 (margin) + 15 (tab) + 320 (width) = 365
	//	so left-most position of options is 365 + 10 (spacer) = 375.
	if ($fldName == "ca_facilities_list" || $fldName == "ca_facilities_security"
	||  $fldName == "ca_late_type") {
		$xOptions = 300;
		$maxOptions = 275;
		
	} elseif ($fldName == "ca_const_bldgs_height" || $fldName == "ca_parking_restrictions") {
		$xOptions = 325;
		$maxOptions = 250;

	} else {
		$xOptions = 375;
		$maxOptions = 200;
	}
	$options = "";
	$totlength = round($totlength);
	$maxlength = round($maxlength);
	$align = "L";	// all options will now start at left-most position.
	
	if (count($aryOptions) > 0) {

		if (($totlength / 2) > $maxOptions) {
			foreach($aryOptions as $val) {
				$options .= $val . chr(10);
			}
			
		} else {
			$linelen = 0;
			foreach($aryOptions as $val) {
				// to prevent line wrap within an option.
				$vallen = $pdf->GetStringWidth($val);
				if (($linelen + $vallen) > ($maxOptions - 10)) {
					$options = trim($options) . chr(10) . $val . "    ";
					$linelen = 0;
				} else {
					$options .= $val . "    ";
				}
				$linelen = $linelen + $pdf->GetStringWidth($val . "    ");
			} 
			$options = trim($options);
		} // end of while
	} // end of count($aryOptions) > 0
		
	// space before next row
	$pdf->Ln(2);
			
	// save current vertical position.
	$y1 = $pdf->GetY();
	
	// print description.

	tab($fld_indent);
if ($_SESSION['sn_user_id'] == 3) $txt = str_pad("[" . $fldName . ']', 20, ' ') . ' ' . $fld_desc;
else $txt = $fld_desc;
	
	// if text 255, print quesiton full width and add 20 below it.
	// if memo, print question full width and add 40 below it.
	if ($options == '' && $fld_format != "list" 
	&& ($fld_type == "memo" || ($fld_type == "text" && $fld_size == 255))) {
		$pdf->MultiCell(0, 9, $txt, 0);
		if ($fld_type == "memo") $pdf->SetY($pdf->GetY() + 40);
		else $pdf->SetY($pdf->GetY() + 20);
	
	} else {
		// not a memo or long text
		$pdf->MultiCell(320 - ($fld_indent * 15), 9, $txt, 0);
	}
	
	// save new vertical position.
	$y2 = $pdf->GetY();
	
	// if options are there, print them.
	// Begin with special-case checkbox lists.
	$aryCkbox = array();
	
	switch($fldName) {
		case "ca_facilities_list":
			$tblCkbox = "lu_facilities";
			break;
		
		case "ca_facilities_security":
			$tblCkbox = "lu_security";
			break;
			
		case "ca_utilities_included":
			$tblCkbox = "lu_utilities";
			break;
			
		case "ca_parking_types":
			$tblCkbox = "lu_parking_types";
			break;
			
		case "ca_parking_restrictions":
			$tblCkbox = "lu_parking_restrictions";
			break;
			
		case "ca_const_bldgs_height":
			$tblCkbox = "lu_bldg_height";
			break;
		
		default:
			$tblCkbox = '';
			break;
	}
	
	if ($tblCkbox > '') {
		$aryCkbox = GetCheckboxArray($tblCkbox);
		if (count($aryCkbox) > 0) {
			$ckMax = 0;
			// Get size of longest value.
			foreach($aryCkbox as $val) {
				$ckMax = max($pdf->GetStringWidth($val . "  "), $ckMax);
			}
			if ($ckMax > 0) {
				if ($ckMax > $maxOptions) $ckMax = $maxOptions;
				// Get max number of items per row.
				$ckNum = (int)($maxOptions / $ckMax); 
				$ckWidth = (int)($maxOptions / $ckNum);
				$ckWhich = 0;
				$y2 = $y1;
				
//				die("maxlen=" . $ckMax . "  Num/line=" . $ckNum . "  Width=" . $ckWidth);
				
				for($i = 0; $i < count($aryCkbox); $i++) {
					$val = $aryCkbox[$i];
					if ($ckWhich == 0) {
						// first one in this line.
						$pdf->SetXY($xOptions, $y2);
					}
					$ckWhich++;
					$pdf->Cell($ckWidth, 12, $val, 0, 0, "L");
					if ($ckWhich == $ckNum || stripos($val, "none") !== false) {
						$y2 = $y2 + 12;
						$ckWhich = 0;
					}
				}
			}
		}
			
			
	} elseif ($options > '') {
		$pdf->SetXY($xOptions, $y1);
		$pdf->MultiCell(0, 12, $options, 0, $align);
	}
	if ($pdf->GetY() < $y2) $pdf->SetY($y2);
	else $y2 = $pdf->GetY();
	
	if (($y2 - $y1) < 20) $y2 = ($y1 + 20);
	$pdf->SetY($y2 + 2);
	
	// print the line.
	$pdf->SetDrawColor(205,201,201);
	$pdf->Line(30+10, $pdf->GetY(), 580, $pdf->GetY());
	$pdf->SetDrawColor(0,0,0);
	
}

function TableRow($fldName='', $tblName='')
{

	global $pdf, $d, $v, $conn;
	
	if ($fldName == '') {
		trigger_error("No field name provided.");
		return;
	}
	if (!isset($v[$fldName])) {
		trigger_error($tblName . "." . $fldName . ": No such field in array v.");
		return;
	}
	if ($tblName == '') {
		trigger_error("No table name provided.");
		return;
	}
	$fldData = $v[$fldName];
	$ary = $d[$fldName];
	extract($ary);	
	
	// Prepare title/question for printing.
	if (strlen($fld_desc) == 0) $fld_desc = $fldName;
	
	// future use fields are not printed.
	if (stripos(strtolower($fld_desc), "future use") > -1) return;
	
	// Prepare value/text for printing.
	$txt = $fldData;
	
	if (strlen($txt) == 0) {
		$txt = "(No Data)";
		$fld_align = "L";
	} elseif ($txt == -1) {
		$txt = "(No Selection)";
	} else {
		// special logic by field
		if ($fldName == 'ca_new_management' || $fldName == 'ca_addl_assn_mgmt'
		 || $fldName == 'ca_closing_xfer_link' || $fldName == 'ca_master_mgmt_firm') {
		 	if ($fldData < -1) {
		 		$txt = "(Invalid Selection)";
			} elseif ($fldData < 1) {
				$txt = "(n/a)";
			}
		}	
		if ($fldName == 'ca_lit_judgements_amt' && $v['ca_lit_judgements'] == 'S') {
			$txt = "(See attached.)";
			$fld_type = "text";
			$fld_align = "L";
	
		} elseif ($tblName == "ca7" && $txt == "999999999" && stripos($fldName, "limit") !== false) {
			$txt = "(No Limit)";
			
		} elseif ($tblName == "ca8" && $txt == 0 && stripos($fldName, "_num") !== false) {
			$txt = "(n/a)";
			$fld_type = "text";
			$fld_align = "L";
		
		// regular field logic
		} elseif ($fld_lu_table == "array") {
			// retrieve value from array to print.
			$luAry = GetLookupArray($fld_lu_return);
			if (!array_key_exists($txt, $luAry)) {
				trigger_error("CA " . $v['ca_id'] . ", Field " . $fldName . ": No key of '" 
					. $txt . "' in '" . $fld_lu_return . "'.");
				$txt = "(Invalid Selection - " . $fldData . ")";
			} else {
				$txt = $luAry[$txt];
			}
			$fld_type = "text";
			
		} elseif ($fld_lu_table > '') {
			// lookup value from table.
			if ($fld_type == "int" && (!is_numeric($txt) || $txt < 1)) {
				if (!is_numeric($txt)) {
					// These should have been set above. Leave $txt as presented.
				} elseif ($txt == 0) {
					$txt = "(Any)";
				} else {
					$txt = "(Not selected.)";
				}
				$fld_type = "text";
			} else {
				$sql2 = 'SELECT ' . $fld_lu_return . ' FROM ' . $fld_lu_table
					  . ' WHERE ' . $fld_lu_match . ' = "' . $txt . '"';
				$qry2 = mysqli_query($conn, $sql2);
				if (!$qry2) {
					$txt = "(Bad lookup query.)";
					trigger_error("Query of lookup table failed:\r\n  Err: " . mysqli_error($conn)
						. "\r\n  SQL: " . $sql2 . "\r\n");
				} else {
					if (mysqli_num_rows($qry2) == 0) {
						trigger_error("No match found for '" . $txt . "' in field " . $fld_lu_match
							. " in table " . $fld_lu_table . ". CA was " . $v['ca_id']);
						$txt = "(No lookup match found.)";
					} else {
						$row2 = mysqli_fetch_row($qry2);
						if (strlen($row2[0]) == 0) {
							trigger_error("Blank return value found in field " . $fld_lu_match
								. " for value of '" . $txt . "' in table " . $fld_lu_table);
							$txt = "(No value.)";
						} else {
							$txt = $row2[0];
						}
					}
					mysqli_free_result($qry2);
				}
			}
			$fld_type = "text";
		}
		
		// Set format, if required.
		if ($fld_type == "text") {
			if ($fld_format == "list") {
				$txt = str_replace("|", ", ", $txt);
				if (substr($txt, strlen($txt) - 1) == ",") $txt = substr($txt, 0, strlen($txt) - 1);
			
			} elseif ($fld_format == "int" || $fld_format == "dollar" || $fld_format == "nocomma") {
				// This is a text field containing a possible numeric value.  If numeric, convert to
				//	proper format.  Otherwise, just print the value provided.
				$test = $txt;
				$test = str_replace("$", "", $test);
				$test = str_replace(",", "", $test);
				if (is_numeric($test)) {
					if ($fld_format == "int") {
						$txt = number_format($test, 0);
						$fld_type = "int";
					}
					if ($fld_format == "nocomma") {
						$txt = $test;
						$fld_type = "int";
					}
					if ($fld_format == "dollar") {
						$txt = "$" . number_format($test, 2);
						$fld_type = "dbl";
					}
				}
				
			} elseif (strlen($txt) == 1 && $fld_size == 1) {
				switch ($txt) {
					case "Y":	$txt = "Yes";	break;
					case "N":	$txt = "No";	break;
					case "U":	$txt = "No Representation";	break;
					case "A":	$txt = "(n/a)";	break;
				}
			}
			
		} elseif ($fld_type == "int") {
			if ($fld_format == "no comma") {
				// don't change
			} else {
				if (is_numeric($txt)) $txt = number_format($txt, 0);
			}
			
		} elseif ($fld_type == "dbl") {
			if ($fld_format == "1") 		$txt = number_format($txt, 1);
			elseif ($fld_format == "%") 	$txt = number_format($txt, 2) . "%";
			else 							$txt = "$" . number_format($txt, 2);
			
		} elseif ($fld_type == "date") {
			$txt = date($fld_format, strtotime($txt));
			$fld_align = "L";
		
		} elseif ($fld_type == "memo") {
			// remove any line feeds (versus carriage returns) from value.
			$txt = str_replace(chr(13), '', $txt);
			
			// replace any <br>, <br>, or \n with carriage return.
			$txt = str_replace('<br />', chr(10), $txt);
			$txt = str_replace('<br>', chr(10), $txt);
			$txt = str_replace('\\n', chr(10), $txt);
			
			// remove any leading or trailing carriage returns from value.
			$txt = trim($txt, chr(10));
					
			// change any triple carriage returns to double.
			$tst = chr(10) . chr(10) . chr(10);
			$rep = chr(10) . chr(10);
			$txt = str_replace($tst, $rep, $txt);
		}
	}
	
	
	// Default data alignment.  Changed 2014-01-23 by Bruce.
	if ($fld_type == "memo" || $txt == "(n/a)") {
		$align = "L";
	} elseif (strtolower($txt) == "(see financials.)" && $tblName == "ca6") {
		$align = "R";
	} elseif (strlen($fld_align) == 0) {
		$align = "R";
	} elseif ($fld_align != "L" && $fld_align != "R") {
		$align = "C";
	} else {
		$align = $fld_align;
	}
		
	// redone by Bruce 2014-01-23 to make description and data fields fixed width.
		
	TestNewPage(25);
		
	// space before next row
	$pdf->Ln(2);		
	
	// save current vertical position.
	$y1 = $pdf->GetY();
	
	// print description.
	$qWidth = 350;
	
	if ($fldName == "ca_notes" || $fldName == "ca_closing_msg" 
	|| $fldName == "ca_closing_proration" || $fldName == "ca_warning") {
		if (substr($txt, 0, 1) != "(") $qWidth = 150;
	}
	$pdf->SetX(30 + ($fld_indent * 15));
	$qWidth = $qWidth - ($fld_indent * 15);
	
	$pdf->MultiCell($qWidth, 9, $fld_desc, 0);
	
	// save new vertical position so that next row can be positioned below it.
	$y2 = $pdf->GetY();
	
	// set position for answer.
	$pdf->SetXY(30 + ($fld_indent * 15) + $qWidth + 10, $y1);
	
	// print the answer data.
	if ($align == "R" && strlen($txt) < 20) {
		$pdf->Cell(64, 9, $txt, 0, 1, "R");
	} else {
		$pdf->MultiCell(0, 9, $txt, 0, $align);
	}
	
	// Set the new vertical position.
	if ($y2 > $pdf->GetY()) $pdf->SetY($y2);
	$pdf->Ln(2);
	$pdf->SetDrawColor(205,201,201);
	$pdf->Line(30+10, $pdf->GetY(), 580, $pdf->GetY());
	$pdf->SetDrawColor(0,0,0);
}

function TestNewPage($needed=20)
{
	// Tests if new page is needed.
	global $pdf;
	$overrun = $pdf->GetY() + $needed;
	if ($overrun > 725) {
		$pdf->AddPage();
	}
}

// BEGIN REGULAR PAGE LOGIC.

// Test for active session:
if (!isset($_SESSION['sn_user_type']))	die("DocList: Restricted access.");

$_SESSION['sn_error'] = '';
$_SESSION['sn_report_time'] = date('D, M j, Y H:i:s T', time());
$_SESSION['sn_section'] = '';

$err = '';

if (isset($_GET['cam']))	$camid = $_GET['cam'];
else $err = "CA Report: Missing CAM parameter.\\n";

if (isset($_GET['assns'])) 	$assns = $_GET['assns'];
else $err .= "CA Report: Missing Association parameter.";

if (isset($_GET['tbls'])) 	$tbls = $_GET['tbls'];
else $tbls = "All";

if ($tbls == "All") {
	// Add other custom tables to the array as they are added to system.
	$tblList = array("ca1", "ca2", "ca3", "ca4", "ca5", "ca6", "ca7", "ca8", "ca9",	"pa_data");
} else {
	$tblList = array($tbls);
}
	
if (isset($_GET['sort'])) $sort = $_GET['sort'];
else $sort = "Mgr";

$caminfo = array();			// CAM data.
$assnlist = array();		// list of associations
$conn = ConnectDB();


// Get the CAM info.
if ($err == '') {
	$sql = "SELECT * FROM cam "
		 . "WHERE cam_id = " . $camid;
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Association Report: Failed when retrieving CAM info.\\nSQL was: " . $sql;
		
	} elseif (mysqli_num_rows($qry) == 0) {
		$err = "Association Report: No CAM data returned. Report aborted.";
		mysqli_free_result($qry);
		
	} else {
		$caminfo = mysqli_fetch_assoc($qry);
		$caminfo = ReadPrep($caminfo);
		$caminfo['cam_name'] = HTMLPrep($caminfo['cam_name']);
		mysqli_free_result($qry);
	}
}

if ($err == '') {
	if ($assns == "blank") {
		$ary = array("blank", "New Association", "", $caminfo['cam_states_serviced'], "", "");
		$assnlist[] = $ary;
		
	} else {
		// Retrieve primary association info and load into array.  (May only be 1 assn.)
		$sql = "SELECT ca1.ca_id, ca1.ca_name, ca1.ca_active, ca1.ca_state, "
			 . 'CONCAT(users.user_last, ", ", users.user_first, " ", users.user_middle) AS mgr, '
			 . 'ca1.ca_clients_id '
			 . "FROM ca1 "
			 . "LEFT JOIN users ON ca1.ca_manager = users.user_id "
			 . "WHERE ca1.ca_cam = " . $camid;
		
		if ($assns == "Active") $sql .= ' AND ca1.ca_active <> "N"';
		elseif (is_numeric($assns)) $sql .= " AND ca1.ca_id = " . $assns;
/*		
		if ($sort == "Mgr") $sql .= " ORDER BY users.user_last, users.user_middle, users.user_first, ca1.ca_name";
		elseif ($sort == "Clnt") $sql .= " ORDER BY ca1.ca_clients_id, ca1.ca_name";
		else $sql .= " ORDER BY ca1.ca_name";
*/	
		$sql .= " ORDER BY ca1.ca_name";
		
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Association Report:  Bad query for association list.\\nSQL was: " . $sql;
			
		} elseif (mysqli_num_rows($qry) == 0) {
			$err = "Association Report:  No associations match your selections.  Report aborted.\\n"
				. "SQL was " . $sql;
			mysqli_free_result($qry);
			
		} else {
			// Load array a with list of association id's, names, active status and manager name.
			while ($row = mysqli_fetch_row($qry)) {
				$row[1] = ReadPrep($row[1]);
				$row[1] = HTMLPrep($row[1]);
				$row[1] = html_entity_decode($row[1], ENT_QUOTES | ENT_HTML401);
				if ($assns == "All") {
					if ($row[2] == "N") $row[2] = "Not Active";
					else $row[2] = "Active";
				} else {
					$row[2] = "";
				}
				
				if (substr($row[3], 0, 1) == ",") $row[3] = substr($row[3], 1);
				$row[3] = trim($row[3]);
				if ($sort == "Mgr") {
					if ($row[4] == "") $row[3] = "(Manager not assigned.)";
				} else {
					$row[4] = "";
				}
				$assnlist[] = $row;
			}
			mysqli_free_result($qry);
		}
	}
}

// Initialize the report.
if ($err == '') {
	$pdf = new PDF('P', 'pt', 'Letter');
	$pdf->SetFont('Arial','',8);
	$pdf->SetDrawColor(0);
	$pdf->SetFillColor(200);
	$pdf->SetLineWidth(0.5);
}

for ($ii = 0; $ii < count($assnlist); $ii++) {
	// Test for bad return from previous report.
	if ($_SESSION['sn_error'] > '') {
		$err = $_SESSION['sn_error'];
		break;
	}
	
	$ca_details = $assnlist[$ii];
	$ca = $ca_details[0];
	$caState = $ca_details[3];
	
	// Start a new page for each association.
	$_SESSION['rpt_ca'] = $ca;
	$_SESSION['rpt_ca_name'] = $ca_details[1];
	$_SESSION['rpt_ca_active'] = $ca_details[2];
	$_SESSION['rpt_ca_mgr'] = $ca_details[4];
	$_SESSION['rpt_ca_code'] = $ca_details[5];
	$_SESSION['sn_section'] = '';
	$pdf->AddPage();
			
	for ($i = 0; $i < count($tblList); $i++) {
		// These must be set in the main code of the page.
		if (substr($tblList[$i], 0, 2) == "ca" 
		|| ($tblList[$i] == "pa_data" && strpos($caState, "PA") !== false)
		) {
			
			if ($ca != "blank") {
				$v = GetDataArray($tblList[$i], "ca_id", $ca);	// holds the data table fields and values.
				if ($_SESSION['sn_error'] > '') {
					$err = "Failed loading fields and values:\\n  " . $_SESSION['sn_error'];
					break;
				}
			}
			$d = array();									// holds the field names, descriptions & other info.
			$sql = 'SELECT * FROM ca_report_fields '
				.	'WHERE fld_table = "' . $tblList[$i] . '" '
				.	'ORDER BY fld_order, fld_name';
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				$err = "Failed loading field details:\\nError: " . mysqli_error($conn);
				break;
			}
			while($row = mysqli_fetch_assoc($qry)) {
				$row = ReadPrep($row);
				extract($row);
				$row['fld_desc'] = trim($row['fld_desc']);
				$d[$fld_name] = $row;
			}
			mysqli_free_result($qry);
			
			if ($ca == "blank") {
				PrintBlankPage($tblList[$i]);
				
			} elseif (count($v) > 0) {
				if ($tblList[$i] == "ca1") {
//					die(print_r($d, true));
				}
				PrintTableData($ca, $tblList[$i]);
			}
			
			if ($_SESSION['sn_error'] > '') {
				$err = "Failed when printing table info:\\n  " . $_SESSION['sn_error'];
				break;
			}		
			unset($d);
			unset($v);
		}
	}
}

$jPath = '';
$sPath = '';
mysqli_close($conn);

if (strlen($err) == 0) {
	if ($assns == "blank") 		$filename = "Blank CA Settings Form.pdf";
	elseif ($assns == "All")	$filename = "CA Settings - All Associations.pdf";
	elseif ($assns == "Active")	$filename = "CA Settings - All Active Associations.pdf";
	else $filename = "CA Settings - " . $_SESSION['rpt_ca_name'] . ".pdf";

// Close and output the report.  This sets it up for saving/opening.
	$sPath = $siteroot . "/software/temp/" . $filename;
	$jPath = "/temp/" . $filename;
	if (is_file($sPath)) unlink($sPath);
	if (is_file($filename)) unlink($filename);
	clearstatcache(true);
	unset($_SESSION['rpt_ca_name']);
	unset($_SESSION['rpt_ca']);
	unset($_SESSION['rpt_ca_active']);
	unset($_SESSION['rpt_ca_mgr']);
	unset($_SESSION['rpt_ca_code']);
	unset($_SESSION['sn_section']);
	
//	$pdf->Output("D", $filename, true);
	$pdf->Output("F", $filename);
	session_write_close();
	header("location: " . $filename);
	
} else {
	$err = str_replace('"', "'", $err);
	echo '<br><span style="color:red"><b>' . $err . '</b></span>';
	session_write_close();
	die();
}

?>

