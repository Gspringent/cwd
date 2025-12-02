<?php

define('FPDF_FONTPATH','fpdf/font/');
require('fpdf/fpdf.php');
require_once('adiInclude.php');
SessionSet(false, "ajax_report_generator");

$version_id = "12.0";

/* 
	REMEMBER TO UPDATE VERSION ID, ABOVE, WITH EVERY CODE CHANGE.		
		
	THIS VERSION CONTAINS THE CUSTOM DISCLOSURE REPORT FOR CWD.
	
	Generates reports.  Each different non-custom report will call standardized functions for the header, 
	included sections, and footer.  All report data is extracted at the beginning and loaded into an array.
	
	This page is called by adiReportCaller and is opened using javascript, then hidden.  If report generation 
	is successful, it sets the value of field 'action' on that page to 'success', then resubmits it.  If 
	unsuccessful, it sets 'action' to "cancel" and resubmits.
	
	Only one pass is made.  The form is never resubmitted.  It does not show any text. When complete, this page 
	closes itself.  If successful, it opens the .pdf that is created in a new window.
	
	All report data is stored in the $v (for 'values') array.  The array key is the field name (ca_cam, ord_id, etc.).
	
	Likewise, the field descriptions, taken from the Description of the tables, are in array $d.
	
	Any supplemental data (e.g. the NJ or NCRealtor report) will only be added to the arrays when that
	supplemental report is requested in the orders record.
	
	Data access errors are loaded into $_SESSION['sn_error'].  This should be tested for being > '' after
	calling each function.  The function will return whatever data it has when the first error occurs 
	and place the description of the error into sn_error. 
	
	These arrays could be huge, especially if there is a lot of text in the various notes fields.  Memory may
	be an issue. 
	
*/	

$err = '';
	
// Test for active session:
if (!isset($_SESSION['sn_user_type']))	$err = "Report Generator: Restricted access.";

// Navigation
// (None needed.)

class PDF extends FPDF
{
	// Page header
	function Header()
	{
		global $d, $v;
		if ($_SESSION['sn_header'] == "Y") {
			$this->SetFont('Arial','B', 16);
			$txt = $v['prod_display_name'];
			if ($v['ord_report_type'] == "Lender") {
				$txt = "Standard Lender Information Report";
			}
			if ($v['ord_update_for'] > '') $txt = "Updated " . $txt;
			
			$this->Cell(0, 20, $txt, "TB", 0);
			
			$txt = '';
			
			if (stripos($_SERVER['DOCUMENT_ROOT'], "test") !== false
			||  stripos($_SERVER['DOCUMENT_ROOT'], "adinew") !== false) {
				$txt = "* Sample Only - Not Valid Data *";
				$this->SetFont('','BI', 11);
				$this->SetTextColor(255,0,0);
				
			} elseif ($v['ord_update_for'] > '') {
				$this->SetFont('', '', 10);
				$txt = "(Update of Order " . $v['ord_update_for'] . ")";
				
			} elseif ($v['ord_transfer'] == 'N' 
					&& ($v['ord_report_type'] == "ACCert" 
					|| $v['ord_report_type'] == "Disclosure"
					|| $v['ord_report_type'] == "Escrow")) {
				$this->SetFont('', 'BI', 11);
				$txt = "Refinance";
			}
					
			$this->Cell(0, 20, $txt, "TB", 1, "R");
			$this->SetTextColor(0,0,0);
			$this->SetFont('', '', 10);
			
			if ($v['ord_update_by'] > '') {
				$this->SetFont('', 'B', 8);
				$txt = "Note!  This order was updated by Order " . $v['ord_update_by']
					 . ".  You should refer to that order for the most current information.";
				$this->MultiCell(0, 10, $txt, 0, "C");
			}
			$this->Ln(5);	
			$this->SetFont('Arial', 'BI', 7);
			$rpt = $v['ord_report_type'];
			if ($rpt == 'CAInfo' || $rpt == 'Occupancy' || $v['ord_report_form'] == "NCRealtor") {
				$txt = "The information in this report is provided as of the date and time appearing at the bottom of this page.";
			} else {
				$txt = "The information in this Report and in any attached documents is valid as of the date and time appearing at the bottom of this page. If the information in the Report differs from the information in the attachments, you should discuss the difference with the Preparer.";
			}
			$this->MultiCell(0, 8, $txt, 0, "C", false);
			
			$this->Ln(5);	
			$this->SetFont('Arial','',8);
			$this->Cell(100, 12, "Prepared By:", 0, 0);			
			$this->Cell(0, 12, $v['cam_name'], 0, 1);
			$this->Cell(100, 12, "Community Association:", 0, 0);			
			$this->Cell(0, 12, $v['ca_name'], 0, 1);
			
			if ($rpt != "CADocs" && $rpt != 'CAInfo' && $rpt != 'Occupancy') {
				$this->Cell(100, 12, "Home/Unit Address:", 0, 0);
				$addr = $v['home_full_address'];
				if (!$addr > '') $addr = $v['home_parcel_text'];
				if (!$addr > '') $addr = "(Not provided.)";
				$this->Cell(0, 12, $addr, 0, 1);
				
				$owner = $v['home_owner_last'] . ', ' . $v['home_owner_first'];
				$owner = trim($owner, ", ");
				if (strlen($owner) == 0) $owner = $v['ord_seller_name'];
				if (strlen($owner) == 0) $owner = "(Not available.)";
				$this->Cell(100, 12, "Current Owner(s):", 0, 0);
				$this->Cell(0, 12, $owner, 0, 1);
				
				if ($v['ord_report_type'] != "Lender") {
					$buyer = $v['ord_buyer_name'];
					if (strlen($buyer) == 0) $buyer = "(Not provided.)";
					if ($v['ord_transfer'] == 'Y') {
						$this->Cell(100, 12, "Buyer(s):", 0, 0);
						$this->Cell(0, 12, $buyer, 0, 1);
					}
				}

				if ($v['ord_escrow_num'] > '' || GoodDate($v['ord_closing_date'])) {
					if ($v['prod_escrow_number'] == "N" || !$v['ord_escrow_num'] > '') {
						// do nothing
					} else {
						if ($v['ord_report_type'] == "Lender") 	$txt = "Loan Number:";
						else $txt = "Escrow Number:";
						$this->Cell(100, 12, $txt, 0, 0);
						$this->Cell(200, 12, $v['ord_escrow_num'], 0, 0);
					}
					if ($v['prod_closing_date'] == "N" || !GoodDate($v['ord_closing_date'])) {
						// do nothing
					} else {
						$this->Cell(100, 12, "Anticipated Closing Date:", 0, 0);
						$this->Cell(100, 12, date("M j, Y", strtotime($v['ord_closing_date'])), 0, 0);
					}
					$this->Cell(0, 12, '', 0, 1);
				}
			} // end of not CADocs, CAInfo, or Occupancy
						
			$this->Cell(100, 12, "Order/Invoice Number:", 0, 0);
			$this->Cell(200, 12, $v['ord_number'], 0, 1);
			
			$this->Ln(5);
			if ($_SESSION['sn_report_type'] == "Submit") {
				$this->SetFont('Arial', 'B', 16);
				$this->SetTextColor(255,0,0);
				$this->Ln(5);
				$this->Cell(0, 18, "*  Draft Only - Not for Distribution  *", 0, 1, "C");
				$this->Ln(2);
				$this->SetTextColor(0,0,0);
				$this->SetFont('Arial','', 8);
			}
			
			if ($_SESSION['sn_section'] > '') {
				$this->Ln(2);
				$this->SetFont('Arial','B', 10);
				$this->Cell(0, 13, $_SESSION['sn_section'] . " (Cont.)", 0, 1, "L", true);
				$this->Ln(4);
				$this->SetFont('Arial','', 8);
			}

			if ($_SESSION['sn_subsection'] > '') {
				$this->SetFont('Arial','B', 9);
				tab();
				$this->Cell(0, 12, $_SESSION['sn_subsection'] . " (Cont.)", 0, 1, "L", true);
				$this->Ln(3);
				$this->SetFont('Arial','', 8);
			}

			if ($_SESSION['sn_group'] > '') {
				$this->SetFont('Arial','B', 8);
				tab(2);
				$this->Cell(0, 10, $_SESSION['sn_group'] . " (Cont.)", 0, 1, "L", true);
				$this->SetFont('Arial','', 8);
				$this->Ln(2);
			}
			
			if ($_SESSION['sn_section'] == '' && $_SESSION['sn_subsection'] == '' 
					&& $_SESSION['sn_group'] == '') {
				$txt = '';
				if ($v['uploads_bank'] > '')		$txt = $v['uploads_bank'];
				elseif ($v['lender_name'] > '')		$txt = $v['lender_name'];
				if ($txt > '') {
					$this->Ln();
					$txt = "A custom form for " . $txt
						. " is part of this order. It is provided as a separate document.";
					$this->SetFont('Arial', "BI", '10');
					$this->Cell(0, 12, $txt, 0, 1, "C");
					$this->SetFont('Arial', '', '8');
				}
			}
		}
		
		if ($_SESSION['sn_section'] == '' && $_SESSION['sn_subsection'] == '' 
				&& $_SESSION['sn_group'] == '' && GoodDate($v['ord_delivered_time'])) {
			NewSection('Changes since previous deliveries:', 100);
			tab(1);
			$this->MultiCell(0, 8, $v['ord_version_notes'], 0, "L", false);
			$this->Ln(2);								
		}
			
	} // end of function Header()
	
	// Page footer
	function Footer()
	{
		if ($_SESSION['sn_footer'] == "Y") {
//			// Position at 1.5 cm from bottom
//			$this->SetY(-15);
			$this->SetY(-20);
			// Arial italic 7
			$this->SetFont('Arial','I',7);
			// Page number
			$this->Cell(20, 10, 'Page '.$this->PageNo() . ' of {nb}', 0, 0);
			$this->Cell(0, 10, $_SESSION['sn_report_time'], 0, 0, "R"); 
		}
	} // end of function footer.
}	// End of class extension.

// Functions outside of class.

// REPORTS
function ACCert()
{
	global $d, $v, $pdf;
	$pdf->AddPage();
	
	if($v['cam_id'] == 10) {				// SPECIAL FOR FCM
		$pdf->SetFont('Arial','B','11');
		$pdf->SetTextColor(255,0,0);
		
		$txt = "THIS ESTOPPEL CERTIFICATE MAY BE CONSIDERED VALID THROUGH THE END OF THE MONTH ISSUED.";
		$pdf->Cell(0,14,$txt,0,1,"C");
	
		$txt = "Any charges applied or payments made after the date and time shown below are not reflected.";
		$pdf->Cell(0,14,$txt,0,1,"C");
		
		$pdf->SetFont('','',9);
		$pdf->SetTextColor(0,0,0);
	}
	SettlementPage("ACCert");
		
	NewSection("Association Information");
	
	NewGroup("General Information");
	tab(2);
	$pdf->Cell(125, 10, "Type of Association:", 0, 0);
	$txt = $v['ca_type'];
	if ($txt == "P") 		$txt = "Planned Community";
	elseif ($txt == "C") 	$txt = "Condominium";
	elseif ($txt == "L")	$txt = "Limited Purpose Association";
	elseif ($txt == "O")	$txt = "Cooperative";
	else 					$txt = "(Unknown)";
	$pdf->Cell(0, 10, $txt, 0, 1);
			
	tab(2);
	$pdf->Cell(125, 10, "Relationship:");
	$r = $v['ca_relationship'];
	switch ($r) {
		case "M":	$txt = "Master Association"; 		break;
		case "S":	$txt = "Sub-Association";			break;
		case "I":	$txt = "Independent Association";	break;
		default:	$txt = "(not provided)";			break;
	}
	$pdf->Cell(0, 10, $txt, 0, 1);
	if ($r == "S") {
		tab(2);
		$pdf->Cell(125, 10, "Master Association Name:");
		$txt = $v['ca_master_name'];
		if (!$txt > '') $txt = "(No Data)";
		$pdf->Cell(0, 10, $txt, 0, 1);
		$mstr = $v['ca_master_mgmt_firm'];
		if ($mstr > 0) {
			$conn2 = ConnectDB();
			$sql = "SELECT mgmt_company FROM management_firms WHERE mgmt_id = " . $mstr;
			$qry = mysqli_query($conn2, $sql);
			if ($qry) {	
				$row = mysqli_fetch_row($qry);
				tab(2);
				$pdf->Cell(125, 10, "Master Managed by:");
				$pdf->Cell(0, 10, $row[0], 0, 1);
				mysqli_free_result($qry);
			}
			mysqli_close($conn2);
		}
	}
	$pdf->Ln(5);
	
	$txt = '';
	if ($v['ca_relationship'] == 'S') $txt = "Aside from the Master Association, a";
	else $txt = "A";
	$txt .= "Are members of this association required to be members of another association?";
	TableRow('ca_addl_assn', 2, "C", '', 0, 'txt', 0, $txt);
	if ($v['ca_addl_assn'] == 'Y') {
		TableRow('ca_addl_assn_name', 3);
	}
	$pdf->Ln(5);
	
	$txt = $v['ca_notes'];
	if (strlen($txt) > 0) {
		$cnt = substr_count($txt, "<br");
		NewGroup("Notes For This Association", $cnt);
		tab(2);
		$pdf->MultiCell(0, 10, $txt, 0, "L");
		$pdf->Ln(5);
	}
	
	if($v['cam_id'] == 10) {				// SPECIAL FOR FCM
		NewGroup("Insurance Agency Contact Information");
		tab(2);
		$txt = "For copies of insurance-related documents, please contact:";
		$pdf->MultiCell(0, 18, $txt, 0, "L");
		CAInsuranceAgencyInfo(2);
		$pdf->Ln(5);
	}		
	
	HomeSpecificInfo("ACCert");
	
	ReportInfo();	
	RemittancePage();
}

function CADocs()
{
	global $d, $v, $pdf;
	$pdf->AddPage();
	
	// CMI wants the insurance agent contact info printed on the cover page for CA Docs.
	if ($v['ord_cam'] == 12) {
		NewSection("Insurance Agency Contact Information");
		tab(1);
		$txt = "For copies of insurance-related documents, please contact:";
		$pdf->MultiCell(0, 18, $txt, 0, "L");
		CAInsuranceAgencyInfo(2);
		$pdf->Ln(5);
	}
	
	DocsList("CADocs");
	if ($_SESSION['sn_error'] == '') ReportInfo();	
}

function ClosingStmt()
{
	global $d, $v, $pdf;
	$pdf->AddPage();
	SettlementPage("Escrow");
//	DocsList("Escrow");
	if ($_SESSION['sn_error'] == '') {	
		Disclaimer("Escrow");
		$pdf->AddPage();
		ReportInfo();
	}
	RemittancePage();
}

function Custom($form="")
{
	global $d, $v, $pdf;
	$pdf->AddPage();
	
	if ($form == "NCRealtor") {
		NCRealtor();
		$pdf->Ln(20);
	}	
		
	ReportInfo();
}

function CWD_Question($txt='', $sp=50)
{
	global $pdf;
	TestNewPage($sp);
	$pdf->Ln(10);
	$pdf->SetFont('', 'BI');
	$pdf->MultiCell(0,11,$txt,0,"L",false);
	$pdf->SetFont('', '');
	$pdf->Ln(2);
}

function CWD_Disclosure()
{
	global $d, $v, $pdf, $last_update, $conn;

	$pdf->AddPage();
	NewSection("RCW 64 90 640");
	$pdf->SetFont("Arial",'',10);

	$txt = "(a) A statement disclosing any right of first refusal or other restraint on the free alienability "
		. "of the unit contained in the declaration.";
	CWD_Question($txt);
//	CWD does not use applications.
	$txt = '';
	if ($v['ca_rules_refusal'] == 'Y') {
		$txt = "The association has the right of first refusal on units sold.";
	} else {
		$txt = "There is no right of first refusal or other restraint on the free alienability of the unit contained in the declaration.";
	}
	tab(1);
	$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	
	
	$txt = "(b) With respect to the selling unit owner's unit, a statement setting forth the amount of any "
		. "assessment currently due, any delinquent assessments, and a statement of any special assessments "
		. "that have been levied and have not been paid even though not yet due.";
	CWD_Question($txt);
		
	if ($v['ord_due_from_seller'] == 0) {
		$txt = "As of " . date('M-d-Y', strtotime($v['ord_balances_date'])) 
			. ", the selling unit owner has a zero "
			. "balance and is not delinquent on any assessment.";
		tab(1);
		$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	} else {
		$txt = "Selling unit owner's balance(s) as of " . date('M-d-Y', strtotime($v['ord_balances_date'])) . ":";
		tab(1);
		$pdf->MultiCell(0, 10, $txt, 0, "L", false);
		if ($v['ord_asmt_bal'] != 0) {
			tab(2);
			$pdf->Cell(200, 10, "Regular Assessment", 0, 0);
			$pdf->Cell(150, 10, number_format($v['ord_asmt_bal'], 2), 0, 1, "R");
		}
		if ($v['ord_spcl_bal'] != 0) {
			tab(2);
			$pdf->Cell(200, 10, "Special Assessment", 0, 0);
			$pdf->Cell(150, 10, number_format($v['ord_spcl_bal'], 2), 0, 1, "R");
		}
		if ($v['ord_park_bal'] > 0) {
			tab(2);
			$pdf->Cell(200, 10, "Parking", 0, 0);
			$pdf->Cell(150, 10, number_format($v['ord_park_bal'], 2), 0, 1, "R");
		}
		if ($v['ord_other_bal'] > 0) {
			tab(2);
			$pdf->Cell(200, 10, $v['ord_other_desc'], 0, 0);
			$pdf->Cell(150, 10, number_format($v['ord_other_bal'], 2), 0, 1, "R");
		}
		if ($v['ord_spcl_bal'] != 0) {
			tab(2);
			$pdf->Ln(4);
			$txt = "Note that any Special Assessment balance must be paid by the Seller at closing.";
			$pdf->MultiCell(0, 10, $txt, 0, "L", false);
		}
		
		$pdf->Ln(4);
		if ($v['home_delin_bal'] > 0) {
			$amttext = "$" . number_format($v['home_delin_bal'], 2);
			$txt = "The selling unit owner is past due " . $amttext . ".";
			tab(1);
			$pdf->MultiCell(0, 10, $txt, 0, "L", false);
		} else {
			$txt = "The selling unit owner is not delinquest on payments.";
			tab(1);
			$pdf->MultiCell(0, 10, $txt, 0, "L", false);
		}
	}	
		
	$txt = "(c) A statement, which must be current to within 45 days, of any assessments against any unit in "
		. "the condominium that are past due over 30 days.";
	CWD_Question($txt);
	$delc = $v['ca_fin_delinq_30_count'] + $v['ca_fin_delinq_60_count'];
	$dela = $v['ca_fin_delinq_30_amt'] + $v['ca_fin_delinq_60_amt'];
	$txt = "There are " . number_format($delc, 0)
		. " units 30 or more days past due on any assessment. The total amount past due is $"
		. number_format($dela, 2) . ".";
	tab(1);
	$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	
	$txt = "(d) A statement, which must be current to within 45 days, of any monetary obligation of the "
		. "association that is past due over 30 days.";
	CWD_Question($txt);
	$txt = "";
	$tst = $v['ca_fin_assn_delinq'];
	tab(1);
	if ($tst == 'N') {
		$txt = "The association is not past due more than 30 days on any monetary obligation.";
		$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	} else {
		$txt = "The association is past due more than 30 days on the following monetary obligations:";
		$pdf->MultiCell(0, 10, $txt, 0, "L", false);
		tab(2);
		$pdf->MultiCell(0, 10, $v['ca_fin_assn_delinq_text'], 0, "L", false);
	}

	$txt = "(e) A statement of any other fees payable to the association by unit owners.";
	CWD_Question($txt);
	$txt = "Fees payable to the association by a unit owner:";
	tab(1);
	$pdf->MultiCell(0, 10, $txt, 0, "L", false);

	tab(2);
	$pdf->Cell(200, 10, "Regular Assessment", 0, 0);
	$pdf->Cell(75, 10, GetInterval($v['ord_asmt_int']), 0);
	$pdf->Cell(75, 10, number_format($v['ord_asmt_pmt'], 2), 0, 1, "R");
	$cnt = 1;
	
	// True Master payments do not show here.
	if ($v['ord_mstr_int'] != "N" && $v['ord_mstr_int'] != "X" 
		  && $v['ord_mstr_int'] != "A") {
$txt = "Master Interval: " . $v['ord_mstr_int'];
$pdf->MultiCell(0, 10, $txt, 0, "L", false);
		tab(2);
		$pdf->Cell(200, 10, $v['ord_mstr_desc'], 0, 0);
		$pdf->Cell(75, 10, GetInterval($v['ord_mstr_int']), 0);
		if ($v['ord_mstr_pmt'] == 0) $amttext = "(Varies by unit.)";
		else $amttext = number_format($v['ord_mstr_pmt'], 2);
		$pdf->Cell(75, 10, $amttext, 0, 1, "R");
		$cnt++;
	}
	
	if($v['ord_addl_desc'] > '' && $v['ord_addl_desc'] != "(n/a)"
	  && $v['ord_addl_int'] != "A") {
		tab(2);
		$pdf->Cell(200, 10, $v['ca_closing_addl_desc'], 0, 0);
		$pdf->Cell(75, 10, GetInterval($v['ord_addl_int']), 0);
		if ($v['ord_addl_pmt'] == 0) $amttext = "(Varies by unit.)";
		else $amttext = number_format($v['ord_addl_pmt'], 2);
		$pdf->Cell(75, 10, $amttext, 0, 1, "R");
		$cnt++;
	}
		
	if($v['ord_park_int'] != "N" && $v['ord_park_int'] != "X"
	  && $v['ord_park_int'] != "A") {
		tab(2);
		$pdf->Cell(200, 10, "Parking Fee", 0, 0);
		$pdf->Cell(75, 10, GetInterval($v['ord_park_int']), 0);
		if ($v['ord_park_pmt'] == 0) $amttext = "(Varies by unit.)";
		else $amttext = number_format($v['ord_park_pmt'], 2);
		$pdf->Cell(75, 10, $amttext, 0, 1, "R");
		$cnt++;
	}
	
	if($v['ord_other_desc'] > '' && $v['ord_other_desc'] != "(n/a)"
	  && $v['ord_other_int'] != "N" && $v['ord_spcl_int'] != "A") {
		tab(2);
		$pdf->Cell(200, 10, $v['ord_other_desc'], 0, 0);
		$pdf->Cell(75, 10, GetInterval($v['ord_other_int']), 0);

		if ($v['ord_other_pmt'] == 0) $amttext = "(Varies by unit.)";
		else $amttext = number_format($v['ord_other_pmt'], 2);
		$pdf->Cell(75, 10, $amttext, 0, 1, "R");
		$cnt++;
	}
	
	if ($v['ca_relationship'] == 'S') {
		$pdf->Ln(4);
		tab(2);
		$txt = "Master association dues are included in the regular assessment.";
		$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	}
		
	// 2025-11-13 - Per CWD, even though any SA for this unit must be paid before 
	//	closing, if there is an active SA, show the general info such as interval, 
	//	amounts, reason, etc.
	// If there is a proposed SA, show that, too.
	// Note that this info should be pulled from CA6, not orders record.
	
	// 2025-11-17 - CWD said to not deploy these changes.
/*
	$pdf->Ln(3);
	if ($v['ca_fin_special_now'] == "Y") {
		tab(2);
		$pdf->MultiCell(0, 10, "There is a current Special Assessment:", 0, "L", false);
		$txt = "Payments are due " . GetInterval($v['ca_fin_special_int']);
		tab(3);
		$pdf->MultiCell(0, 10, $txt, 0, "L", false);
		if ($v['ca_fin_special_low'] == $v['ca_fin_special_high']) {
			$txt = "The payment amount is $" . $v['ca_fin_special_high'];
		} else {
			$txt = "The payment amounts vary from $" . $v['ca_fin_special_low']
				. " to $" . $v['ca_fin_special_high'];
		}
		tab(3);
		$pdf->MultiCell(0, 10, $txt, 0, "L", false);
		$txt = "The total amount was $" . $v['ca_fin_special_amt'];
		tab(3);
		$pdf->MultiCell(0, 10, $txt, 0, "L", false);
		$txt = "Purpose of Special Assessment:";
		tab(3);
		$pdf->MultiCell(0, 10, $txt, 0, "L", false);
		$txt = $v['ca_fin_special_reason'];
		tab(4);
		$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	} else {
		tab(3);
		$pdf->MultiCell(0, 10, "There is no current Special Assessment.", 0, "L", false);
	}

	$pdf->Ln(3);
	if ($v['ca_fin_special_planned'] == 'Y') {
		$txt = "There is a possible Special Assessment under consideration:";
		tab(2);
		$pdf->MultiCell(0, 10, $txt, 0, "L", false);
		$txt = $v['ca_fin_special_planned_text'];
		tab(3);
		$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	} else {
		$txt = "There are no new Special Assessments under consideration at this time.";
		tab(2);
		$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	}
*/
	if ($v['ord_spcl_int'] != "N" && $v['ord_spcl_int'] != "X"
	  && $v['ord_spcl_int'] != "A") {
		tab(2);
		$pdf->Cell(200, 10, $v['ord_spcl_desc'], 0, 0);
		$pdf->Cell(75, 10, GetInterval($v['ord_spcl_int']), 0);
		if ($v['ord_spcl_pmt'] == 0) $amttext = "(Varies by unit.)";
		else $amttext = number_format($v['ord_spcl_pmt'], 2);
		$pdf->Cell(75, 10, $amttext, 0, 1, "R");
		$cnt++;
	}

	$pdf->Ln(4);
	$txt = "Buyers are required to pay the following fees at closing:";
	tab(2);
	$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	
	if ($v['ord_admin_xfer_amt'] > 0) {
		$txt = "A Records Update fee of $" . number_format($v['ca_closing_xfer_fee'], 2);
		tab(3);
		$pdf->Cell(200, 10, $txt, 0, 1);		
	}
	if ($v['ord_capital_amt'] > 0) {
		$txt = $v['ord_capital_desc'] . " of $" . number_format($v['ord_capital_amt'], 2);
		tab(3);
		$pdf->Cell(200, 10, $txt, 0, 1);		
	}
	
	if ($v['ord_deposit_amt'] > 0) {
		$txt = $v['ord_deposit_desc'] . " of $" . number_format($v['ord_deposit_amt'], 2);
		tab(3);
		$pdf->Cell(200, 10, $txt, 0, 1);		
	}
	
	if ($v['ord_fixed_amt'] > 0) {
		$txt = $v['ord_fixed_desc'] . " of $" . number_format($v['ord_fixed_amt'], 2);
		tab(3);
		$pdf->Cell(200, 10, $txt, 0, 1);		
	}
	
	$txt = "\nNote that fees shown are subject to change by the board";
	if ($cnt > 1) $txt .= " and that, aside from the regular assessment, a fee may or may not apply to a specific unit.";
	else $txt .= ".";
	tab(2);
	$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	

	$txt = "(f) A statement of any expenditure or anticipated repair or replacement cost reasonably anticipated "
		. "to be in excess of five percent of the board-approved annual budget of the association, regardless "
		. "of whether the unit owners are entitled to approve such cost.";
	CWD_Question($txt);
	$txt = "";
	tab(1);
	$tst = $v['ca_fin_over_budget'];
	if ($tst == 'N') {
		$txt = "There are none at this time.";
		$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	} else {
		$txt = "The following are reasonably anticipated "
			. "to be in excess of five percent of the annual budget:";
		$pdf->MultiCell(0, 10, $txt, 0, "L", false);
		tab(2);
		$pdf->MultiCell(0, 10, $v['ca_fin_over_budget_text'], 0, "L", false);
	}

	$txt = "(g) A statement whether the association does or does not have a reserve study prepared in accordance "
		. "with RCW 64.90.545 and 64.90.550.";
	CWD_Question($txt, 60);
	$txt = '';
	tab(1);
	if ($v['ca_fin_reserves_study'] == 'Y') {
		$txt = "The association has a reserve study prepared in accordance with RCW 64.90.545 and 64.90.550.";
	} else {
		$txt = "The association does not have a reserve study prepared in accordance with RCW 64.90.545 and 64.90.550.";
	}
	$pdf->MultiCell(0, 10, $txt, 0, "L", false);

	$txt = "(h) The annual financial statement of the association, including the audit report if it has been "
		. "prepared, for the year immediately preceding the current year.";
	CWD_Question($txt);
	tab(1);
	$txt = "See the included documents.";
	$pdf->MultiCell(0, 10, $txt, 0, "L", false);

	$txt = "(i) The most recent balance sheet and revenue and expense statement, if any, of the association.";
	CWD_Question($txt);
	tab(1);
	$txt = "See the included documents.";
	$pdf->MultiCell(0, 10, $txt, 0, "L", false);

	$txt = "(j) The current operating budget of the association.";
	CWD_Question($txt);
	tab(1);
	$txt = "See the included documents.";
	$pdf->MultiCell(0, 10, $txt, 0, "L", false);

	$txt = "(k) A statement of any unsatisfied judgments against the association and the status of any legal "
		. "actions in which the association is a party or a claimant as defined in RCW 64.50.010.";
	CWD_Question($txt, 50);
	tab(1);
	$txt = '';
	$tst1 = $v['ca_lit_judgements'];
	$tst2 = $v['ca_lit_suits_filed'];
	if ($tst1 == 'N' && $tst2 == 'N') {
		$txt = "There are no unsatisfied judgments against the association and the association is not a party "
			. "to any legal actions aside from normal assessment collection liens and foreclosures, if any.";
		$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	} else {
		if ($tst1 == 'N') {
			$txt = "There are no unsatisfied judgments against the association.";
			$pdf->MultiCell(0, 10, $txt, 0, "L", false);
		} elseif ($tst1 == "S") {
			$txt = "See the included documents for information regarding judgements.";
			$pdf->MultiCell(0, 10, $txt, 0, "L", false);
		} else {
			$txt = "There are unsatisfied judgements against the association:";
			$pdf->MultiCell(0, 10, $txt, 0, "L", false);
			tab(2);
			$pdf->MultiCell(0, 10, $v['ca_lit_judgements_text'], 0, "L", false);
			if (is_numeric($v['ca_lit_judgements_amt']) && $v['ca_lit_judgements_amt'] > 0) {
				$txt .= "The amount of the judgement is $" . number_format($v['ca_lit_judgements_amt'], 2) . ".";
			}
		}
		$txt = '';
		tab(2);
		if ($tst2 == 'N') {
			$txt = "The association is not a party to any legal action.";
			$pdf->MultiCell(0, 10, $txt, 0, "L", false);
		} elseif ($tst2 == 'S') {
			$txt = "See the included document for information regarding any legal actions in which the "
				. "association may be involved.";
			$pdf->MultiCell(0, 10, $txt, 0, "L", false);
		} else {
			$txt = "The association is involved in legal actions:";	
			$pdf->MultiCell(0, 10, $txt, 0, "L", false);
			tab(3);
			$pdf->MultiCell(0, 10, $v['ca_lit_suits_filed_text'], 0, "L", false);
		}
	}
	
	$txt = "(l) A statement describing any insurance coverage carried by the association and contact information "
		. "for the association's insurance broker or agent.";
	CWD_Question($txt);
	tab(1);
	$txt = "(See below for coverages and agent.)";
	$pdf->MultiCell(0, 11, $txt, 0, "L", false);
	
	$txt = "(m) A statement as to whether the board has given or received notice in a record that any existing "
		. "uses, occupancies, alterations, or improvements in or to the seller's unit or to the limited common "
		. "elements allocated to the unit violate any provision of the governing documents.";
	CWD_Question($txt);
	tab(1);
	$txt = '';
	$tst = $v['home_ccr_vio'];
	if ($tst == 'Y') $txt = "The subject unit is in violation of the governing documents.";
	elseif ($tst == 'N') $txt = "The subject unit is not in violation of the governing documents.";
	else $txt = "The association makes no representation of possible violations of the governing documents for this unit.";
	$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	if ($v['home_ccr_vio'] == "Y" && $v['home_ccr_text'] > '') {
		tab(2);
		$pdf->MultiCell(0, 10, $v['home_ccr_text'], 0, "L", false);
	}
		
	
	$txt = "(n) A statement of the number of units, if any, still owned by the declarant, whether the declarant "
		. "has transferred control of the association to the unit owners, and the date of such transfer.";
	CWD_Question($txt);
	tab(1);
	$txt = '';
	$tst = $v['ca_units_declarant'];
	if (!is_numeric($tst)) $tst = 0;
	if ($tst == 0) {
		$txt = "No units are still owned by the declarant.";
	} else {
		$txt = "The declarant still owns " . number_format($tst, 0) . " units.";
	}
	$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	
	$txt='';
	if ($v['ca_control_turned_over'] == "N") $txt = "The declarant has not transferred control of the association to the unit owners.";
	else $txt = "The declarant transferred control of the association to the unit owners in "
	. $v['ca_control_turnover_month'] . ", " . $v['ca_control_turnover_year'] . ".";
	tab(1);
	$pdf->MultiCell(0, 10, $txt, 0, "L", false);

	
	$txt = "(o) A statement as to whether the board has received notice in a record from a governmental agency "
		. "of any violation of environmental, health, or building codes with respect to the seller's unit, the "
		. "limited common elements allocated to that unit, or any other portion of the common interest community "
		. "that has not been cured.";
	CWD_Question($txt);
	tab(1);
	$txt = "";
	$tst1 = $v['ca_lit_violations'];
	$tst2 = $v['ca_lit_environment'];
	$tst3 = $v['ca_lit_health'];
	if ($tst1 == "N" && $tst2 == "N" && $tst3 == "N") {
		$txt = "The association has no uncured notification of these types.";
		$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	} else {
		$txt = "The association has received notice of the following violations by the association that "
			. "have not been cured:";
		$pdf->MultiCell(0, 10, $txt, 0, "L", false);
		
		if ($tst2 == "Y") {
			$txt = "Environmental violation.";
			tab(2);
			$pdf->MultiCell(0, 10, $txt, 0, "L", false);
			if ($v['ca_lit_env_text'] > '') {
				tab(3);
				$pdf->MultiCell(0, 10, $v['ca_lit_env_text'], 0, "L", false);
			}	
		}
		if ($tst3 == "Y") {
			$txt = "Health violation.";
			tab(2);
			$pdf->MultiCell(0, 10, $txt, 0, "L", false);
			if ($v['ca_lit_health_text'] > '') {
				tab(3);
				$pdf->MultiCell(0, 10, $v['ca_lit_health_text'], 0, "L", false);
			}	
		}
		if ($tst1 == "Y") {
			$txt = "Building Code violation.";
			tab(2);
			$pdf->MultiCell(0, 10, $txt, 0, "L", false);
			if ($v['ca_lit_violations_text'] > '') {
				tab(3);
				$pdf->MultiCell(0, 10, $v['ca_lit_violations_text'], 0, "L", false);
			}	
		}
	}
		
	$tst = $v['home_code_vio'];
	if ($tst == 'Y') $txt = "The home has a violation of environmental, health, or building code.";
	elseif ($tst == "U") $txt = "The association makes no representation of any environmental, health, "
		. "or building code violations by the unit.";
	else $txt = "The association has not received any notice of an enviornmental, health, or "
		. "building code violation by the unit.";
	$pdf->Ln(4);
	tab(1);
	$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	if ($tst == 'Y' && $v['home_code_text'] > '') {
		tab(2);
		$pdf->MultiCell(0, 10, $v['home_code_text'], 0, "L", false);
	}	
		
	
	
	$txt = "(p) A statement of the remaining term of any leasehold estate affecting the common interest "
		. "community and the provisions governing any extension or renewal of the leasehold estate.";
	CWD_Question($txt);
	tab(1);
	$txt = "This community is not leasehold.";
	$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	
	$txt = "(q) A statement of any restrictions in the declaration affecting the amount that may be received by "
		. "a unit owner upon sale.";
	CWD_Question($txt);
	tab(1);
	$txt = "There are no such restrictions.";
	$pdf->MultiCell(0, 10, $txt, 0, "L", false);

	$txt = "(r) In a cooperative, an accountant's statement, if any was prepared, as to the deductibility for "
		. "federal income tax purposes by the unit owner of real estate taxes and interest paid by the association.";
	CWD_Question($txt);
	tab(1);
	$txt = "This property is not a cooperative.";
	$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	
	$txt = "(s) A statement describing any pending sale or encumbrance of common elements.";
	CWD_Question($txt);
	tab(1);
	if ($v['ca_facilities_pending_sale'] == 'Y') {
		$txt = "There is a pending sale or other encumbrance of the common elements:";
		$pdf->MultiCell(0, 10, $txt, 0, "L", false);
		tab(2);
		$pdf->MultiCell(0, 10, $v['ca_facilities_pending_sale_text'], 0, "L", false);
	} else {
		$txt = "There is no pending sale or other encumbrance of the common elements.";
		$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	}

	$txt = "(t) A statement disclosing the effect on the unit to be conveyed of any restriction on the right "
		. "to use or occupy the unit, including a restriction on a lease or other rental of the unit.";
	CWD_Question($txt,120);
	tab(1);
	$txt = "In the event one or more of the restrictions below apply, the use of the unit may be restricted:";
	$pdf->MultiCell(0, 11, $txt, 0, "L", false);
	$pdf->Ln(2);
	
	if ($v['ca_age_restricted'] == "Y") {
		tab(2);
		$txt = "An owner will be restricted from occupying the unit if "
			. "the age requirement is not met.";
		$pdf->MultiCell(0, 11, $txt, 0, "L", false);
		$pdf->Ln(4);
	}
	if ($v['home_land_use'] == "Y") {
		$pdf->Ln(4);
		$txt = "There are land use restrictions that apply to this unit:";
		tab(2);
		$pdf->MultiCell(0, 11, $txt, 0, "L", false);
		tab(3);
		$pdf->MultiCell(0, 11, $v['home_land_use_text'], 0, "L", false);
		$pdf->Ln(4);
	}
	
	$txt = '';
	if ($v['ca_rules_changes_ext'] == "Y") $txt .= "Permission is required to alter the exterior of the unit.\n";
	if ($v['ca_rules_changes_int'] == "Y") $txt .= "Permission is required to alter the interior of the unit.\n";
	if ($v['ca_rules_ev_charging'] == "Y") $txt .= "There are rules specific to EV Charging Stations.\n";
	if (is_null($v['ca_parking_restrictions']) || $v['ca_parking_restrictions'] == "") 
		$v['ca_parking_restrictions'] = '';
	if ($v['ca_parking_restrictions'] > '') {
		$v['ca_parking_restrictions'] = str_replace("No ", "", $v['ca_parking_restrictions']);
		$park = explode("|", $v['ca_parking_restrictions']);
		if (count($park) == 1) { 
			$parktext = $park[0];
		} elseif (count($park) == 2) {
			$parktext = $park[0] . " or " . $park[1];
		} else {
			$parktext = '';
			$x = 0;
			foreach($park as $val) {
				$x++;
				if ($x == count($park)) {
					$parktext .= " or " . $val;
				} elseif ($x == count($park) - 1) {
					$parktext .= " " . $val;
				} else {
					$parktext .= ", " . $val;
				}
			}
		}
		$txt .= "Owners may not park " . $parktext . " on the property.\n";
	}
	
	if ($v['ca_rental_prohibited'] == "Y") {
		$txt = "Rentals are prohibited. All units must be owner-occupied.\n";
	}
	tab(2);
	$pdf->MultiCell(0, 11, $txt, 0, "L", false);
	$pdf->Ln(4);

	if ($v['ca_rental_prohibited'] == "N") {
		tab(2);
		$pdf->MultiCell(0, 11, "Renting/Leasing:", 0, "L", false);
		$txt = '';
		if ($v['ca_rental_limited_num'] == "Y") $txt .= "The association limits the number of units that may be rented.\n";
		if ($v['ca_rental_limited_num'] == "N") $txt .= "The association does not limit the number of units that may be rented.\n";
		if ($v['ca_rental_limited_owner'] == "Y") $txt .= "The association limits the number of units that a single owner may rent.\n";
		if ($v['ca_rental_limited_owner'] == "N") $txt .= "The association does not limit the number of units that a single owner may rent.\n";
		if ($v['ca_rental_application'] == "Y") $txt .= "The association requires application/approval from prospective renters.\n";
		if ($v['ca_rental_daily'] == "N" && $v['ca_rental_weekly'] == "N") {
			$txt .= "Daily and weekly rentals are prohibited.\n";
		} else {
			if ($v['ca_rental_daily'] == "N") $txt .= "Daily rentals are not allowed.\n";
			if ($v['ca_rental_weekly'] == "N") $txt .= "Weekly rentals are not allowed.\n";
		}
		if ($v['ca_rental_required'] == "Y") $txt .= "There are requirements that an owner rent his unit at "
			. "some time or that he give a management firm control of the occupancy.\n";
		if ($v['ca_rental_services_provided'] == "Y") $txt .= "Rental services are provided by either the association or an "
			. "entity contracted by the association.\n";
		if ($v['ca_rental_desk'] == "Y") $txt .= "The association has a rental desk.\n";
		if ($v['ca_rental_pool'] == "Y") $txt .= "The associaiton has a rental pool.\n";
		if ($v['ca_rental_changes'] == "Y") $txt .= "The association is considering changing its rental rules.\n";
		if ($v['ca_rental_changes'] == "N") $txt .= "The association is not currently considering changing its rental rules.\n";

		tab(2);
		$pdf->MultiCell(0, 11, $txt, 0, "L", false);
		$pdf->Ln(4);
	}
	
	if ($v['ca_rental_prohibited'] == "N" && $v['ca_rental_notes'] > '') {
		tab(2);
		$pdf->MultiCell(0, 11, "Renting/Leasing Notes:", 0, "L", false);
		tab(2);
		$pdf->MultiCell(0, 11, $v['ca_rental_notes'], 0, "L", false);
		$pdf->Ln(4);
	}
	
	if ($v['ca_rules_restrictions'] > '') {
		$pdf->Ln(3);
		$txt = "Other things to consider:";
		tab(2);
		$pdf->MultiCell(0, 11, $txt, 0, "L", false);
		tab(2);
		$pdf->MultiCell(0, 11, $v['ca_rules_restrictions'], 0, "L", false);
	}	
		


	$txt = "(u) A copy of the declaration, the organizational documents, the rules or regulations of the "
		. "association, the minutes of board meetings and association meetings, except for any information "
		. "exempt from disclosure under RCW 64.90.495(3), for the last 12 months, a summary of the current "
		. "reserve study for the association, and any other information reasonably requested by mortgagees "
		. "of prospective purchasers of units. Information requested generally by the federal national "
		. "mortgage association, the federal home loan bank board, the government national mortgage association, "
		. "the veterans administration, or the department of housing and urban development is deemed "
		. "reasonable if the information is reasonably available to the association.";
	CWD_Question($txt,120);
	tab(1);
	$txt = "See the included documents for the organizational documents, rules, minutes, and, if a reserve "
		. "study is available, that study. Information needed by lenders and federal agencies is available by "
		. "ordering a separate report for the specific lender and unit.";
	$pdf->MultiCell(0, 10, $txt, 0, "L", false);

	$txt = "(v) A statement whether the units or common elements of the common interest community are covered "
		. "by a qualified warranty under chapter 64.35 RCW and, if so, a history of claims known to the "
		. "association as having been made under any such warranty.";
	CWD_Question($txt);
	tab(1);
	if ($v['ca_legal_warranty'] == "N") {
		$txt = "Neither the units nor the common areas are covered by a qualified warranty.";
		$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	} else {
		$txt = "The units and/or the common areas are covered by a qualified warranty. "
			. "Following is a history of claims known to the association:";
		$pdf->MultiCell(0, 10, $txt, 0, "L", false);
		tab(2);
		$pdf->MultiCell(0, 10, $v['ca_legal_warranty_text'], 0, "L", false);
	}	

	$txt = "(w) A description of any age-related occupancy restrictions affecting the common interest community.";
	CWD_Question($txt);
	tab(1);
	if ($v['ca_age_restricted'] == "Y") $pdf->MultiCell(0, 10, "This is an age-restricted community.", 0, "L", false);
	else $pdf->MultiCell(0, 10, "This is not an age-restricted community.", 0, "L", false);

	$txt = "(x) A statement describing any requirements related to electric vehicle charging stations located "
		. "in the unit or the limited common elements allocated to the unit, including application status, "
		. "insurance information, maintenance responsibilities, and any associated costs.";
	CWD_Question($txt,70);
	tab(1);
	if ($v['ca_rules_ev_charging'] == "N") {
		$txt = "There are no rules specific to electric vehicle charging stations. Note, however, that "
			. "the installation of such is considered a modification and must have prior approval.";
	} elseif ($v['ca_rules_ev_charging'] == "S") {
		$txt = "See the included documents.";
	} else {
		$txt = $v['ca_rules_ev_charging_text'];
	}
	$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	tab(1);
	$pdf->MultiCell(0, 10, $v['home_ev_charging'], 0, "L", false);	
	
	$txt = "(y) If the association does not have a reserve study that has been prepared in accordance with "
		. "RCW 64.90.545 and 64.90.550 or its governing documents, the following disclosure:";
	CWD_Question($txt,70);
	tab(1);
	$txt = '';
	if ($v['ca_fin_reserves_study'] == 'Y') {
		$txt = "(This association has a qualified reserve study.)";
	} else {
		$txt = "This association does not have a qualified reserve study. The lack of a "
			. "current reserve "
			. "study poses certain risks to you, the purchaser. Insufficient reserves may, under some circumstances, "
			. "require you to pay on demand as a special assessment your share of common expenses for the cost "
			. "of major maintenance, repair, or replacement of a common element.";
	}
	$pdf->MultiCell(0, 10, $txt, 0, "L", false);

//(z) 
	$txt = "(z) THIS UNIT IS LOCATED WITHIN A COMMON INTEREST COMMUNITY AND IS "
	.	"SUBJECT TO THE DECLARATION, BYLAWS, RULES, AND OTHER WRITTEN INSTRUMENTS "
	.	"GRANTING AUTHORITY TO THE ASSOCIATION AS ADOPTED (THE GOVERNING "
	.	"DOCUMENTS).\n"
	.	"THE PURCHASER OF THIS UNIT WILL BE REQUIRED TO BE A MEMBER OF THE ASSOCIATION "
	.	"AND WILL BE SUBJECT TO THE GOVERNING DOCUMENTS.\n"
	.	"THE GOVERNING DOCUMENTS WILL IMPOSE FINANCIAL OBLIGATIONS UPON THE OWNER OF "
	.	"THE UNIT, INCLUDING AN OBLIGATION TO PAY ASSESSMENTS TO THE ASSOCIATION "
	.	"WHICH MAY INCLUDE REGULAR AND SPECIAL ASSESSMENTS, FINES, FEES, INTEREST, "
	.	"LATE CHARGES, AND COSTS OF COLLECTION, INCLUDING REASONABLE ATTORNEY FEES.\n"
	.	"THE ASSOCIATION HAS A STATUTORY LIEN ON EACH INDIVIDUAL UNIT FOR ANY "
	.	"UNPAID ASSESSMENT FROM THE TIME IT IS DUE. FAILURE TO PAY ASSESSMENTS "
	.	"COULD RESULT IN THE FILING OF A LIEN ON THE UNIT AND LOSS OF THE UNIT "
	.	"THROUGH FORECLOSURE.\n"
	.	"THE GOVERNING DOCUMENTS MAY PROHIBIT OWNERS FROM MAKING CHANGES TO THE "
	.	"UNIT WITHOUT REVIEW AND THE APPROVAL OF THE ASSOCIATION, AND MAY ALSO "
	.	"IMPOSE RESTRICTIONS ON THE USE OF [THE] UNIT, DISPLAY OF SIGNS, "
	.	"CERTAIN BEHAVIORS, AND OTHER ITEMS.\n"
	.	"PURCHASERS OF THIS UNIT SHOULD CAREFULLY REVIEW THE FINANCIAL OBLIGATIONS "
	.	"OF MEMBERS OF THE ASSOCIATION, THE CURRENT STATE OF THE ASSOCIATION "
	.	"FINANCES, THE CURRENT RESERVE STUDY, IF ANY, THE GOVERNING DOCUMENTS, AND "
	.	"THE OTHER INFORMATION AVAILABLE IN THE RESALE CERTIFICATE. THE GOVERNING "
	.	"DOCUMENTS CONTAIN IMPORTANT INFORMATION AND CREATE BINDING LEGAL OBLIGATIONS. "
	.	"YOU SHOULD CONSIDER SEEKING THE ASSISTANCE OF LEGAL COUNSEL.";
	$pdf->Ln(10);
	TestNewPage(225);
	$pdf->SetFont('Arial', 'B', 10);
	$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	$pdf->SetFont('Arial', '', 10);

	if ($v['ca_notes'] > '') {
		$pdf->Ln(1);
		$txt = "Notes about this home/unit:";
		CWD_Question($txt,80);
		tab(1);
		$pdf->MultiCell(0, 10, $v['ca_notes'], 0, "L", false);
	}
	
	if ($v['home_notes'] > '') {
		$pdf->Ln(1);
		$txt = "Notes about this home/unit:";
		CWD_Question($txt,80);
		tab(1);
		$pdf->MultiCell(0, 10, $v['home_notes'], 0, "L", false);
	}
	
	if (!is_null($v['ca_fin_reporting']) && $v['ca_fin_reporting'] == "V") {
		$_SESSION['sn_section'] = '';
		$pdf->AddPage();
		CAFinances("Disclosure");
	}
	
	$_SESSION['sn_section'] = '';
	$pdf->AddPage();
	CAInsurance('Disclosure');

	$_SESSION['sn_group'] = '';	
	$_SESSION['sn_section'] = '';
	$pdf->AddPage();
	DocsList("Disclosure");
	ReportInfo();
}
// end of CWD_Disclosure

function Demand()
{	
	global $d, $v, $pdf;
	$pdf->AddPage();
	
	SettlementPage("Demand");
	
	$pdf->Ln(20);
	ClosingNotes();
	ReportInfo();
}

function Disclosure()
{
	global $d, $v, $pdf;
	// Note:  Page has already been added by the main routine.  If the Disclosure Summary
	//			was needed, it has been printed.

	if ($v['ord_closing_info'] == "Y") {
		SettlementPage("Disclosure");
	} else {
		ReportFees();
	}
	
	HomeSpecificInfo("Disclosure");
	NewSection("Association Information", 125);
	CADescription("Disclosure");
	CALegal("Disclosure");
//	CAConstruction("Disclosure");   // NOT ON DISCLOSURE
//  CAPhasing("Disclosure");		// NOT ON DISCLOSURE
	
	if ($v['ca_type'] == "L") {		// LMA
		SubSection("Landscape Maintenance Association", 50);
		tab(2);
		$pdf->SetFont('', 'B', 9);
		$txt = "This is a landscape maintenance association.  It has " 
			. number_format($v['ca_units_planned'], 0) . " members " 
			. "but no residential buildings, common areas, or facilities. "
			. "If further information is required, contact management.";
		$pdf->MultiCell(0, 12, $txt, 0, "L", false);
		$pdf->SetFont('', '', 8);
		
	} else {
		CADeveloper("Disclosure");
		CABuildings("Disclosure");
		CAOwnership();
		CAOccupancy("Disclosure");
		CANonResidential();
		CAFacilities("Disclosure");
//		CASecurity();
		CAUtilities("Disclosure");
		CARules("Disclosure");	
	}
	CALateFees("Disclosure");
	
	if ($v['ca_type'] != "L") CARenting("Disclosure");
	
	CAManagement("Disclosure");
	CALitigation("Disclosure");
	CAFinances("Disclosure");
	CAInsurance("Disclosure");
	
	if ($v['ord_closing_info'] != "Y") {
		NewSection("Closing/Settlement Information", 60);
		ClosingNotes();		
		SubSection("Settlement Statement");
		tab(2);
		$txt = 'A Settlement Statement (a.k.a. "Escrow/Demand", "Estoppel Letter", "Certificate of Assessment") is required '
			 . 'for closing and should be ordered from management beforehand.  ' 
			 . 'There is an additional charge for this service.  ';
		if ($v['cam_id'] == 12) {
			$txt .= "We try to process all Settlement Statements by the next business day.";
		} else {
			$txt .= "Standard " . $v['cam_reg_service_text'];
			if ($v['prod_rush_offer'] == "Y") $txt .= ' "Rush" service is available.';
		}
		
		$pdf->MultiCell(0, 9, $txt, "L");
		$pdf->Ln(3);
		$myType = $v['ca_relationship'];
		$txt = '';
		if ($myType == "S") 
			$txt = "A separate Disclosure/Resale Report and Settlement Statement must be ordered for the Master Association.";
		elseif ($myType == "M")
			$txt = "A separate Disclosure/Resale Report and Settlement Statement must be ordered for the Sub Association.";
		if ($txt > '') {
			$pdf->SetFont('Arial', 'B');
			tab(2);
			$pdf->MultiCell(0, 9, $txt, 0, "C", false);
			$pdf->Ln(3);
			$pdf->SetFont('');
		}
		$pdf->Ln(1);
		
		SubSection("Amounts Due from Buyer at Closing");
		tab(2);				
		if ($v['ca_closing_advance'] == "N") {
			$txt = "This association does not require advance assessment payments or deposits from a new owner.";
		} else {
			$txt = "This association requires advance payments and/or deposits from the new owner.  These amounts are shown on the Settlement Statement and may or may not be refundable.  Should you have questions, refer to the community's documents.";
		}
		$pdf->MultiCell(0, 9, $txt, 0, "L");
		$pdf->Ln(3);
		
		if ($v['ord_admin_xfer_amt'] > 0) {
			SubSection("Record Updating Fee");
			tab(2);
			$txt = "Management charges a fee of $" . number_format($v['ord_admin_xfer_amt'], 2)
				 . " for updating owner records after a property transfer.  ";
			if ($v['ord_cam'] == 6) $txt .= "The buyer pays this fee.";
			else $txt .= "The buyer typically pays this fee.";
			$pdf->MultiCell(0, 10, $txt, 0, "C", false);
			$pdf->Ln(3);
		}
		
		if (!$v['ord_buyer_name'] > '' || !$v['ord_buyer_addr'] > '' || !$v['ord_buyer_csz'] > '') {
			$txt = "After closing, management must be provided with contact information for the new owner(s) and a copy of the Warranty Deed.";
		} else {
			$txt = "After closing, management must be provided with a copy of the Warranty Deed.";
		}
		SubSection("Other Closing Information");
		tab(2);
		$pdf->MultiCell(0, 10, $txt, 0, "L", false);
		$_SESSION['sn_subsection'] = '';
	}

	if ($v['cam_id'] == 12) {
		DocsList();	
	}
	
	if ($_SESSION['sn_error'] == '') {
// Don't put buyer on a disclosure.	
//		if ($v['ord_buyer_name'] > "") BuyerInfo();
		Disclaimer("Disclosure");
		ReportInfo("Disclosure");
		
// SPECIAL FOR CMI WA CONDOS		
		if ($v['ca_cam'] == 12 && $v['ca_state'] == "WA" && $v['ca_type'] == "C") {
			$v['cam_disclosure_buyer_ack'] = 'Y';
		}
		
		if ($v['cam_disclosure_buyer_ack'] == "Y") {
			if ($v['ord_cam'] != 491 && $v['ord_home_state'] != "PA") {
				$pdf->AddPage();
				BuyerAcknowledgement();
			}
		}
	}
	if ($v['ord_closing_info'] == "Y") RemittancePage();
}

function Escrow()
{
	global $d, $v, $pdf;	// data array
	
	$pdf->AddPage();

	SettlementPage("Escrow");
	
	HomeSpecificInfo("Escrow");
	NewSection("Information About The Association");
	CARelationships("Escrow");
	CAAssessments("Escrow");
	CANonResidential();
	CAUtilities("Escrow");
	CAManagement("Escrow");
	CAGovernance("Escrow");
	CARules("Escrow");
	CANotes();
	CAInsurance("Escrow");
	BuyerInfo("Escrow");
	
	if ($_SESSION['sn_error'] == '') {	
		Disclaimer("Escrow");
		ReportInfo("Escrow");
	}
	
	RemittancePage();
}

function Lender()
{
	global $d, $v, $pdf;

	$pdf->AddPage();

	NewSection("Borrower Information", 100);
	if ($v['ord_transfer'] == "N") {
		$txt = "This report was requested for the current owner of the property.";
		$pdf->SetFont('Arial', "BI", '9');
		$pdf->Cell(0, 12, $txt, 0, 1, "C");
		$pdf->SetFont('Arial', '', '8');
	}
	if (strlen($v['ord_buyer_name']) == 0) {
		$txt = "No borrower information was provided for this order.";
		$pdf->SetFont('Arial', "BI", '9');
		$pdf->Cell(0, 12, $txt, 0, 1, "C");
		$pdf->SetFont('Arial', '', '8');
	} else {
		tab();
		$pdf->Cell(0, 12, $v['ord_buyer_name'], 0, 1);
		$ph = $v['ord_buyer_phone'];
		if (strlen($ph) > 0) {
			$txt = "Phone: " . $ph;
			tab();
			$pdf->Cell(0, 12, $txt, 0, 1);
		}
		$em = $v['ord_buyer_email'];
		if (strlen($em) > 0) {
			$txt = "Email: " . $em;
			tab();
			$pdf->Cell(0, 12, $txt, 0, 1);
		}
	}
	$pdf->SetFont('Arial', '', 8);
		
	if ($v['ord_closing_info'] == "Y") SettlementPage("Lender");
	
	// CWD does not want owner balances on Lender reports.
//	elseif ($v['ord_owner_balances'] == "Y") OwnerBalances("Lender");

	HomeSpecificInfo("Lender");
	NewSection("Association Information", 125);
	CADescription("Lender");
	CALegal("Lender");
	CAAssessments("Lender");
	
	if ($v['ca_type'] == "L") {		// LMA
		tab(1);
		$pdf->SetFont('', 'B', 9);
		$txt = "This is a landscape maintenance association.  It has no residential buildings or common area facilities.";
		$pdf->Cell(0, 12, $txt, 0, 0, "C");
		$pdf->SetFont('', '', 8);
		
	} else {
		CADeveloper("Lender");
		CAConstruction("Lender");   // NOT ON DISCLOSURE
		CAPhasing("Lender");		// NOT ON DISCLOSURE
		CABuildings("Lender");
//		CAOccupancy("Lender");
//		CANonResidential();
		CAUnits("Lender");
		CAFacilities("Lender");
//		CASecurity();
		CAUtilities("Lender");
		CARules("Lender");
	}
	
	if ($v['ca_type'] != "L") CARenting("Lender");
	CAManagement("Lender");
	CALitigation("Lender");
	CAFinances("Lender");
	CAInsurance("Lender");
	CALoanQualification();
	
	if ($v['cam_id'] == 12) {
		DocsList();	
	}
			
	if ($_SESSION['sn_error'] == '') {
		Disclaimer("Lender");
		ReportInfo("Lender");
	}
	if ($v['ord_closing_info'] == "Y") RemittancePage();
}

function CAInfo()
{
	// Generates the CAInfo form.
	global $d, $v, $pdf;	// data array
	
	$pdf->AddPage();
	$txt = "This Report does NOT qualify as a Disclosure/Resale Report or as a Lender/Cert Report.";
	$pdf->SetFont('','B', '9');
	$pdf->SetTextColor(255,0,0);
	$pdf->Cell(0, 14, $txt, 0, 1, 'C');
	$pdf->SetFont('','','8');
	$pdf->SetTextColor(0,0,0);
	
	NewSection("Association Information", 125);
	CADescription("CAInfo");
	
	if ($v['ca_type'] == "L") {		// LMA
		tab(1);
		$pdf->SetFont('', 'B', 9);
		$txt = "This is a landscape maintenance association.  It has no residential buildings or common area facilities.";
		$pdf->Cell(0, 12, $txt, 0, 0, "C");
		$pdf->SetFont('', '', 8);
		
	} else {
		CAFacilities("CAInfo");
		CAUtilities("CAInfo");
		CARules("CAInfo");
		if ($v['ca_type'] != "L") CARenting("CAInfo");
		CAAssessments("CAInfo");
		CASpecialAsmts("CAInfo");
		CADeveloper("CAInfo");
		CAConstruction("CAInfo"); 
		CAPhasing("CAInfo");
		CABuildings("CAInfo");
		CAUnits("CAInfo");
	}
	
	NewSection("Report Disclosures", 100);
	$txt = "This Report does NOT qualify as a Disclosure/Resale Report or as a Lender/Cert Report.";
	tab(1);
	$pdf->SetFont('','B', '9');
	$pdf->SetTextColor(255,0,0);
	$pdf->Cell(0, 14, $txt, 0, 1, 'C');
	
	$pdf->SetFont('','','8');
	$pdf->SetTextColor(0,0,0);
	$txt = $v['cam_name'] . " is providing this Report for those real estate professionals, appraisers, and others who want to obtain a better initial understanding of the association. " 
		. $v['cam_name'] . " is not providing this Report as a substitute for any information required by statute, regulation, or similar sources.  The information in this Report is subject to change without notice. "
		. $v['cam_name'] . " is not responsible for any inaccurate or omitted information. Questions regarding its content should be directed to:";
	tab(1);
	$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	
	$pdf->ln(8);
	tab(1);
	$pdf->Cell(0, 10, "Resale/Escrow Department", 0, 1, "C");
	tab(1);
	$pdf->Cell(0, 10, $v['cam_primary_phone'], 0, 1, "C");
	tab(1);
	$pdf->Cell(0, 10, $v['cam_primary_email'], 0, 1, "C");
	
	ReportInfo("CAInfo");
}

function Occupancy()
{
	// Generates the Occupancy Report.
	global $d, $v, $pdf;	// data array
	
	$pdf->AddPage();

	NewSection("Association Information", 125);
	
	CADescription("Occupancy");
	
	if ($v['ca_type'] == "L") {		// LMA
		tab(1);
		$pdf->SetFont('', 'B', 9);
		$txt = "This is a landscape maintenance association.  It has no residential buildings or common area facilities.";
		$pdf->Cell(0, 12, $txt, 0, 0, "C");
		$pdf->SetFont('', '', 8);
		
	} else {
		CAUnits("Occupancy");
//		CADeveloper("Occupancy");
//		CAConstruction("Occupancy");   // NOT ON DISCLOSURE
//		CAPhasing("Occupancy");		// NOT ON DISCLOSURE
//		CABuildings("Occupancy");
//		CAOccupancy("Occupancy");
//		CANonResidential("Occupancy");
	}
	
//	CAManagement("Occupancy");
//	Disclaimer("Occupancy");

	NewSection("Report Disclosures", 100);
	$txt = "This does NOT qualify as a Disclosure/Resale Report or as a Lender/Cert Report.";
	tab(1);
	$pdf->SetFont('','B', '9');
	$pdf->SetTextColor(255,0,0);
	$pdf->Cell(0, 14, $txt, 0, 1);
	
	$pdf->SetFont('','','8');
	$pdf->SetTextColor(0,0,0);
	$txt = $v['cam_name'] . " is providing this Report for those investors, real estate professionals, appraisers, and others who want to obtain a better initial understanding of the association. " 
		. $v['cam_name'] . " is not providing this Report as a substitute for any information required by statute, regulation, or similar sources.  The information in this Report is subject to change without notice. "
		. $v['cam_name'] . " is not responsible for any inaccurate or omitted information. Questions regarding its content should be directed to:";
	tab(1);
	$pdf->MultiCell(0, 10, $txt, 0, "L", false);
	
	$pdf->ln(8);
	tab(1);
	$pdf->Cell(0, 10, "Resale/Escrow Department", 0, 1, "C");
	tab(1);
	$pdf->Cell(0, 10, $v['cam_primary_phone'], 0, 1, "C");
	tab(1);
	$pdf->Cell(0, 10, $v['cam_primary_email'], 0, 1, "C");

	ReportInfo("Occupancy");
	
}

// CUSTOM & BANK FORMS

function LenderDisclaimer()
{
	// THIS IS BEING BYPASSED UNTIL THE COPY IS FINALIZED.
	global $pdf, $v;
	
	$_SESSION['sn_header'] = "";
	$pdf->SetMargins(60, 50, 60);
	$pdf->AddPage();
	$_SESSION['sn_footer'] = "";

	$pdf->SetY(80);
	$pdf->SetFont('Arial', "B", 13);
	$pdf->Cell(0,50,"* IMPORTANT NOTICE REGARDING CUSTOM LENDER FORMS *", 0, 1, "C");
	$pdf->SetFont('', '', 9);
	$txt = 'As the management company for the subject association, we have been contracted by its Board of Directors to provide "resale" information on their behalf.  In doing so, we are providing the enclosed forms, reports and documents at your request or that of another party.  Your use of this information means that you understand and agree to the following:';
	$pdf->MultiCell(0, 11, $txt, 0, "L", false);

	$pdf->SetY($pdf->GetY() + 10);
	$pdf->SetFont('', 'BI', 10);
	$txt = "Single Association Only";
	$pdf->Cell(0, 13, $txt, 0, 1);
	$pdf->SetFont('', '', 9);
	$txt = "The information provided on all included reports is for the single subject association only.  In cases where there are both Master and Sub associations, you must acquire a second report for the other association.  If we manage the second association, you can purchase that report from us.  If not, we can direct you to the other management firm or to someone that can provide the information.";
	tab();
	$pdf->MultiCell(0,10, $txt, 0, "L", false);

	$pdf->SetY($pdf->GetY() + 10);
	$pdf->SetFont('', 'BI', 10);
	$txt = "We Are Not the Developer";
	$pdf->Cell(0, 13, $txt, 0, 1);
	$pdf->SetFont('', '', 9);
	$txt = "We do not have access to information on phasing.  The subject association may be a stand-alone project, a single phase within a project, or part of a multi-association phase.  You should refer to public records or contact the developer for all developer-related information.";
	tab();
	$pdf->MultiCell(0,10, $txt, 0, "L");
	
	$pdf->SetY($pdf->GetY() + 10);
	$pdf->SetFont('', 'BI', 10);
	$txt = "We Are Not Attorneys";
	$pdf->Cell(0, 13, $txt, 0, 1);
	$pdf->SetFont('', '', 9);
	$txt = "It is illegal for us to offer legal opinions on the content of the association's documents or on any pending litigation involving the association.  We will include a brief description of any pending litigation and a complete set of documents with this report so that your legal counsel can do the research and render its own opinion on such matters.";
	tab();
	$pdf->MultiCell(0,10, $txt, 0, "L");
	
	$pdf->SetY($pdf->GetY() + 10);
	$pdf->SetFont('', 'BI', 10);
	$txt = "Restricted Owner Information";
	$pdf->Cell(0, 13, $txt, 0, 1);
	$pdf->SetFont('', '', 9);
	$txt = "We do not have access to the financial information of the owners.  We cannot tell you how many homes have FHA or other types of financing, nor can we provide any other personal or financial information about a specific owner.  We cannot divulge if a specific home, unit or lot has been liened/foreclosed by the association or if a specific owner is in arrears on assessment payments.  If such information is needed, consult the owner or public records.";
	tab();
	$pdf->MultiCell(0,10, $txt, 0, "L");
	
	$pdf->SetY($pdf->GetY() + 10);
	$pdf->SetFont('', 'BI', 10);
	$txt = "No Further Information Available";
	$pdf->Cell(0, 13, $txt, 0, 1);
	$pdf->SetFont('', '', 9);
	$txt = "For the reasons above, we may not have completed all of the information you request on your form.  If the information is stored in our system and we are allowed to include it, it has been provided.  If not, we have left that part blank or otherwise indicated that it is not available.  Please do not call us for more information.";
	tab();
	$pdf->MultiCell(0,10, $txt, 0, "L");
	
	$pdf->SetY($pdf->GetY() + 10);
	$pdf->SetFont('', 'BI', 10);
	$txt = "Our Form Shall Prevail";
	$pdf->Cell(0, 13, $txt, 0, 1);
	$pdf->SetFont('', '', 9);
	$txt = "Different lenders ask the same question in slightly different manners, with some including qualifications that others do not.  Our computer system may store the information in even another slightly different manner.  For this reason, we also provide you with our standard Lender Report.  In the event of a conflict between what is shown on your form and what is shown on our form, our form shall prevail.";
	tab();
	$pdf->MultiCell(0,10, $txt, 0, "L");

	$pdf->SetY($pdf->GetY() + 10);
	$pdf->SetFont('', 'BI', 10);
	$txt = "No Certification";
	$pdf->Cell(0, 13, $txt, 0, 1);
	$pdf->SetFont('', '', 9);
	$txt = 'The information included on these reports is provided from our "best knowledge". Due to variances in the data available and in the manner in which questions are asked, no certification of the accuracy of the information provided is made or should be implied, even if your form has been signed by one of our employees. ';
	tab();
	$pdf->MultiCell(0,10, $txt, 0, "L");
	
	$pdf->SetY($pdf->GetY() + 10);
	$pdf->SetFont('', 'BI', 10);
	$txt = "No Liability";
	$pdf->Cell(0, 13, $txt, 0, 1);
	$pdf->SetFont('', '', 9);
	$txt = "You use this information at your own risk and, by doing so, agree to waive any right to pursue damages of any kind from management, the subject association or Association Data, Inc. resulting from its use.";
	tab();
	$pdf->MultiCell(0, 10, $txt, 0, "L");
	
	$pdf->SetY($pdf->GetY() + 16);
	$pdf->Cell(0, 25, "Sincerely,", 0, 1);
	$pdf->SetFont('', 'BI', 12);
	$pdf->Cell(0, 14, $v['cam_name'], 0, 1);
	$pdf->SetFont('', '', 9);
	
	// NO underline.
	$pdf->Line(315, 553, 325, 553);
	$pdf->SetMargins(30, 30, 30);
}

// Components
function Acknowledgement()
{
	global $d, $v, $pdf;
	SubSection("Acknowledgement: Not yet defined.");
}

function BuyerAcknowledgement()
{
	global $d, $v, $pdf;
	$pdf->Ln(10);
	$pdf->SetFont('Arial', 'B', 14);
	$pdf->Cell(0, 16, 'Buyer Acknowledgement', 0, 1);
	$pdf->Ln(25);
	$pdf->SetFont('Arial', 'B', 10);
	$txt = "Buyer hereby acknowledges receipt of the " . $v['prod_display_name'] . " and related documents:";
	$pdf->Cell(0, 12, $txt, 0, 1);
	$pdf->SetFont('Arial', 'B', 8);	
	$pdf->Ln(50);
	$pdf->Line(30, $pdf->GetY(), 300, $pdf->GetY());
	$pdf->Ln(2);
	$pdf->Cell(0, 10, "Signature", 0, 1);
	$pdf->Ln(50);
	$pdf->Line(30, $pdf->GetY(), 300, $pdf->GetY());
	$pdf->Ln(2);
	$pdf->Cell(0, 10, "Printed Name", 0, 1);
	$pdf->Ln(50);
	$pdf->Line(30, $pdf->GetY(), 150, $pdf->GetY());
	$pdf->Ln(2);
	$pdf->Cell(0, 10, "Date", 0, 1);
	$pdf->SetFont('Arial', '', 8);
}

function BuyerInfo($rpt='')
{
	global $d, $v, $pdf;
	
	if (!$v['ord_buyer_name'] > '') return;
	
	// See how much space is needed.
	$sp = 50;
	if ($v['ord_buyer_addr'] > '')  $sp = $sp + 20;
	if ($v['ord_buyer_phone'] > '') $sp = $sp + 10;
	if ($v['ord_buyer_email'] > '') $sp = $sp + 10;
	NewSection("Buyer Information", $sp);
	
	tab();
	$pdf->Cell(75, 10, "Buyer(s) name(s):");
	$pdf->Cell(0, 10, $v['ord_buyer_name'], 0, 1);
	
	$txt = $v['ord_buyer_addr'];
	if ($txt > '') {
		tab();
		$pdf->Cell(75, 10, 'Address:');
		$pdf->Cell(0, 10, $v['ord_buyer_addr'], 0, 1);
		tab();
		$pdf->Cell(75, 10, 'City/State/Zip:');
		$pdf->Cell(0, 10, $v['ord_buyer_csz'], 0, 1);
	}
	$txt = $v['ord_buyer_phone'];
	if ($txt > '') {
		tab();
		$pdf->Cell(75, 10, 'Phone:');
		$pdf->Cell(0, 10, $v['ord_buyer_phone'], 0, 1);
	}
	$txt = $v['ord_buyer_email'];
	if ($txt > '') {	
		tab();
		$pdf->Cell(75, 10, 'Email:');
		$pdf->Cell(0, 10, $v['ord_buyer_email'], 0, 1);
	}
}

function CAAssessments($rpt='')
{
	global $d, $v, $pdf;
	SubSection("Regular Assessments & Late Charges");
	
	$how = $v['ca_asmt_how'];
	if (!$how > '') $how = "U";
	switch ($how) {
		case "E": $how = "Equal for All";				break;
		case "S": $how = "Square Footage";				break;
		case "P": $how = "Percentage Ownership";		break;
		case "T": $how = "Home/Unit Type";				break;
		case "O": $how = "Other";						break;
		case "U": $how = "(No Data)";					break;
		default:  $how = "(Method not provided.)";		break;
	}
		
	if ($rpt != "Escrow") TableRow('ca_asmt_how', 2, "C", $how);
	
	$low = $v['ca_asmt_reg_low'];
	$high = $v['ca_asmt_reg_high'];
	$int = $v['ca_asmt_reg_int'];
	if ($int > '') {
		$int = GetInterval($int);
	}

	if (strlen($low) == 0) 	$low = "(No Data)";
	else $low = "$" . number_format($low, 2);
	if (strlen($high) == 0) $high = "(No Data)";
	else $high = "$" . number_format($high, 2);
	
	if ($low == $high) $txt = $low . " " . $int;
	else $txt = $low . " to " . $high . " " . $int;
	
	TableRow('ca_asmt_range', 3, "C", $txt, 0, 'txt', 2, "Assessment Payment Range:");
	
	if ($v['ca_fin_special_now'] == "Y") {
		$low = $v['ca_fin_special_low'];
		$high = $v['ca_fin_special_high'];
		
		if (is_null($low) || !$low > '' || is_null($high) || !$high > '') {
			$txt = "(No Data)";
		} else {
			$low = str_replace("$", "", $low);
			$low = str_replace(",", "", $low);
			$high = str_replace("$", "", $high);
			$high = str_replace(",", "", $high);
			if (!is_numeric($low) || !is_numeric($high)) {
				$txt = $low;
			} else {
				$lownum = round(floatval($low), 2);
				$highnum = round(floatval($high), 2);
				if ($highnum == 0 || $lownum == $highnum) 	$txt = number_format($low, 2);
				else $txt = "$" . number_format($low, 2) . " to $" . number_format($high, 2);
			
				$int = $v['ca_fin_special_int'];
				if ($int > '') {
					$int = GetInterval($int);
					$txt .= " " . $int;
				}
			}
		}
		TableRow('ca_spcl_range', 3, "C", $txt, 0, 'txt', 2, "Special Assessment Payment Range:");
	}
	
	$txt = $v['ca_asmt_other_desc'];
	if (!$txt > '') $txt = "(none)";
	if (strlen($txt) > 25) {
		tab(3);
		$pdf->Cell(0, 10, $d['ca_asmt_other_desc'], 0, 1);
		tab(4);
		$pdf->Cell(0, 10, $txt, 0, 1);
	} else { 
		TableRow('ca_asmt_other_desc', 3, "C", $txt);
	}
	$pdf->Ln(2);

	$t = $v['ca_late_type'];
	if (!$t || $t == '') $t = "U";
	switch ($t) {
		case "B":	$txt = "Fixed Fee plus Percentage";				break;
		case "F":	$txt = "Fixed Fee";								break;
		case "G":	$txt = "Greater of Fixed Fee or Percentage";	break;
		case "N":	$txt = "(No Late Fee)";							break;
		case "P":	$txt = "Percentage of Payment";					break;
		case "U":	$txt = "(No Data)";								break;
		default:	$txt = "(Method not provided.)";				break;
	}
	TableRow('ca_late_type', 2, "C", $txt);
	if ($t != "C") {
		if ($t == "B" || $t == "G" || $t == "P") {
			$p = $v['ca_late_percent'];
			if (!$p || $p == '') 		$txt = "(No Data)";
			elseif (!is_numeric($p)) 	$txt = "ERROR";
			else $txt = number_format($p, 1) . "%";
			TableRow('ca_late_percent', 3, "C", $txt);
		}
		if ($t == "B" || $t == "F" || $t == "G") {
			$p = $v['ca_late_fixed'];
			if (!$p || $p == '') 		$txt = "(No Data)";
			elseif (!is_numeric($p)) 	$txt = "ERROR";
			else $txt = "$" . number_format($p, 2);
			TableRow('ca_late_fixed', 3, "C", $txt);
		}
		if ($t != "N") {
			$p = $v['ca_late_days'];
			if (!$p || $p == '') 		$txt = "(No Data)";
			elseif (!is_numeric($p)) 	$txt = "ERROR";
			else $txt = number_format($p, 0) . " Days";
			TableRow('ca_late_days', 3, "C", $txt);
		}
		if ($t != "N" && $t != "F") {
			$p = $v['ca_late_min'];
			if (!$p || $p == '') 		$txt = "(No Data)";
			elseif (!is_numeric($p)) 	$txt = "ERROR";
			elseif ($p == 0)			$txt = "No Minimum";
			else $txt = "$" . number_format($p, 2);
			TableRow('ca_late_min', 3, "C", $txt);
		}
		if ($t != "N" && $t != "F") {
			$p = $v['ca_late_max'];
			if (!$p || $p == '') 		$txt = "(No Data)";
			elseif (!is_numeric($p)) 	$txt = "ERROR";
			elseif ($p == 0)			$txt = "No Maximum";
			else $txt = "$" . number_format($p, 2);
			TableRow('ca_late_max', 3, "C", $txt);
		}
	}
		
	if ($t != "N") {	
		$pdf->Ln(3);
		$p = $v['ca_late_interest'];
		if (!$p || $p == '') 		$p = "(No Data)";
		TableRow('ca_late_interest', 2, "C", $p);
	}
	if ($v['ca_late_notes'] > '') {
		TableRow('ca_late_notes', 2, "C");
	}
	
	$_SESSION['sn_subsection'] = '';
}

function CABuildings($rpt='')
{
	global $d, $v, $pdf;
	SubSection("Buildings", 55);
	
	TableRow('ca_const_bldgs_qty', 2, "C", number_format($v['ca_const_bldgs_qty'], 0));
	if ($rpt != "CAInfo") {
		TableRow('ca_const_bldgs_2to4', 2, "C", $v['ca_const_bldgs_2to4'], 0);
	}
	TableRow('ca_const_bldgs_height', 2, "C", str_replace("|", ", ", $v['ca_const_bldgs_height']), 0);
	TableRow('ca_const_bldgs_max_stories', 2, "C");
	
	if ($v['ca_const_bldgs_qty'] == 0) $txt = "(n/a)";
	elseif ($v['ca_const_bldgs_sq_ft_not_HOA'] == 0) $txt = "(none)";
	else $txt = number_format($v['ca_const_bldgs_sq_ft_not_HOA'], 0) . ' sq ft';
	TableRow('ca_const_bldgs_sq_ft_not_HOA', 2, "C", $txt);

	$_SESSION['sn_subsection'] = '';
}

function CAConstruction($rpt='')
{
	// right cell should begin at 450.  Margin = 30.  Tabs = 15.
	
	global $d, $v, $pdf;
	
	SubSection("Construction");
	
	$txt = $v['ca_const_type'];
	
	if ($txt == "A") {
		tab(2);
		$pdf->Cell(0, 12, "(This association has no unit-containing buildings.)", 0, 1);
		$_SESSION['sn_subsection'] = '';
		return;
	}
	
	if ($rpt != "CAInfo") {
		TableRow('ca_facilities_complete', 2);
	}
	
	$txt = $v['ca_const_bldgs_attached'];
	if (!$txt > "") $txt = "(no data)";
	elseif ($txt == "A") $txt = "Attached";
	elseif ($txt == "D") $txt = "Detached";
	elseif ($txt == "B") $txt = "Both";
	elseif ($txt == "N") $txt = "(n/a)";
	else $txt = "ERROR!";
	TableRow('ca_const_bldgs_attached', 2, "C", $txt);
	
	$txt = $v['ca_const_bldgs_2to4'];
	if ($txt == 'Y') $txt = 'Yes';
	else $txt = 'No';
	TableRow('ca_const_bldgs_2to4', 2, "C", $txt);
	
	if ($rpt != "Lender") {
		TableRow('ca_const_400_or_less', 2);
	}
	
	$txt = $v['ca_const_type'];
	if (!$txt || $txt == '') $txt = "(No Data)";
	elseif ($txt == "N") $txt = "No";
	elseif ($txt == "C") $txt = "Yes";
	elseif ($txt == "A") $txt = "(n/a)";
	else ($txt = "ERROR!");
	
// function TableRow($fld="", $tabs=1, $algn="C", $vlu="", $wdth=425, $typ="txt", $dec=2, $titl="")
	
	TableRow('ca_const_type', 2, "C", $txt, 425, "txt", 0,
		"Is the project a conversion of an existing structure?");
	if ($txt == "Yes") {
		TableRow('ca_const_year_built', 3);
		TableRow('ca_const_year_converted', 3);
		TableRow('ca_const_previous_use', 3);
		TableRow('ca_const_substantial_rehab', 3);
		TableRow('ca_const_repairs_complete', 3);
		TableRow('ca_const_engineers_report', 3);
	} else {
		TableRow('ca_const_started', 2);
		TableRow('ca_const_finished', 2);
	}
	
	TableRow('ca_deferred_maint', 2, "C");
	if ($v['ca_deferred_maint'] == 'Y') {
		TableRow('ca_deferred_maint_text', 3, "L");
	}
	
	$_SESSION['sn_subsection'] = '';
}

function CADelinquencies()
{
	global $d, $v, $pdf;
	
	SubSection("Delinquencies");
	TableRow('ca_fin_delinq_30_count', 1, "C", '', 0, 'num', 0);
	TableRow('ca_fin_delinq_30_amt', 1, "C", '', 0, 'dol', 2);
/*
	$homes = $v['ca_units_conveyed'];
	$delin = $v['ca_fin_delinq_30_count'];
	if ($homes > 0) {
		$rate = round($delin / $homes, 4);
		$rate = $rate * 100;
		$v['delinq_ratio_30'] = number_format($rate, 2) . "%";
		$d['delinq_ratio_30'] = "Percentage of owners past due more than 30 days:";
		TableRow('delinq_ratio_30', 1, "C");
	}
*/	
	$_SESSION['sn_subsection'] = '';
}

function CADescription($rpt="")
{
	global $d, $v, $pdf, $conn;
	SubSection("General Description");
	tab(2);
	$pdf->Cell(125, 10, "Legal Name:");
	$pdf->Cell(0, 10, $v['ca_name'], 0, 1);
	
	$txt = $v['ca_description'];
	if ($txt > '') {
		tab(2);
		$pdf->Cell(125, 10, "Description:");
		$pdf->MultiCell(0, 10, $txt, 0, "L");
	}
	
	$txt = $v['ca_addr'];
	if ($txt > '') $txt .= ", ";
	$txt = trim($txt . $v['ca_city'] . ' ' . $v['ca_state']);
	$txt = trim($txt . " " . $v['ca_zip']);
	
	tab(2);
	$pdf->Cell(125, 10, "Location:");
	$pdf->Cell(0, 10, $txt, 0, 1);
	$cross = strtolower($v['ca_cross_streets']);
	if ($cross > '' 
	 && strpos($cross, "unk") !== false
	 && strpos($cross, "ukn") !== false 
	 && strpos($cross, "n/a") !== false) {
		tab(2);
		$pdf->Cell(125, 10, "Cross Streets:");
		$pdf->Cell(0, 10, $v['ca_cross_streets'], 0, 1);
	}
	if ($v['ca_county'] > '') {
		tab(2);
		$pdf->Cell(125, 10, "County:");
		$pdf->Cell(0, 10, $v['ca_county'], 0, 1);
	}
	
	$txt = $v['ca_URL'];
	if ($txt > '') {
		tab(2);
		$pdf->Cell(125, 10, "Association Website: ");
		$pdf->Cell(0, 10, $txt, 0, 1);
	}

	tab(2);
	$pdf->Cell(125, 10, "Type of Association:", 0, 0);
	$txt = $v['ca_type'];
	if ($txt == "P") 		$txt = "Planned Community";
	elseif ($txt == "C") 	$txt = "Condominium";
	elseif ($txt == "L")	$txt = "Limited Purpose Association";
	elseif ($txt == "O")	$txt = "Cooperative";
	else 					$txt = "(Unknown)";
	$pdf->Cell(0, 10, $txt, 0, 1);
			
	tab(2);
	$pdf->Cell(125, 10, "Relationship:");
	$r = $v['ca_relationship'];
	switch ($r) {
		case "M":	$txt = "Master Association"; 		break;
		case "S":	$txt = "Sub-Association";			break;
		case "I":	$txt = "Independent Association";	break;
		default:	$txt = "(not provided)";			break;
	}
	$pdf->Cell(0, 10, $txt, 0, 1);
	if ($r == "S") {
		tab(2);
		$pdf->Cell(125, 10, "Master Association Name:");
		$txt = $v['ca_master_name'];
		if (!$txt > '') $txt = "(No Data)";
		$pdf->Cell(0, 10, $txt, 0, 1);
		$mstr = $v['ca_master_mgmt_firm'];
		if ($mstr > 0) {
//			$conn = ConnectDB();
			$sql = "SELECT mgmt_company FROM management_firms WHERE mgmt_id = " . $mstr;
			$qry = mysqli_query($conn, $sql);
			if ($qry) {	
				$row = mysqli_fetch_row($qry);
				tab(2);
				$pdf->Cell(125, 10, "Master Managed by:");
				$pdf->Cell(0, 10, $row[0], 0, 1);
				mysqli_free_result($qry);
			}
//			mysqli_close($conn);
		}
	}
	
	$txt = $v['ca_specific_uses'];
	if ($txt == "R")		$txt = "Residential";
	elseif ($txt == "N")	$txt = "Non-Residential";
	elseif ($txt == "M")	$txt = "Mixed Use";
	else					$txt = "(Unknown)";
	tab(2);
	$pdf->Cell(125, 10, "Specific Uses:");
	$pdf->Cell(0, 10, $txt, 0, 1);
	
	$txt = str_replace("|", ", ", $v['ca_non_residential_uses']);
	tab(2);
	$pdf->Cell(125, 10, "Non-Residential Uses:");
	$pdf->MultiCell(0, 10, $txt, 0, "L");
	
	$txt = $v['ca_age_restricted'];
	if ($txt == "Y") $txt = "Yes"; else $txt = "No";
	tab(2);
	$pdf->Cell(125, 10, "Age Restricted:");
	$pdf->Cell(0, 10, $txt, 0, 1);
	
	if ($rpt == "CAInfo" || $rpt == "Occupancy") {
		$typ = $v['ca_land_ownership'];
		if ($typ == "F") 		$txt = "Fee Simple";
		elseif ($typ == "L")	$txt = "Leasehold";
		elseif ($typ == "B")	$txt = "Both Fee Simple and Leasehold";
		else 					$txt = "(unknown)";
		tab(2);
		$pdf->Cell(125, 10, "Land Ownership Type:");
		$pdf->Cell(0, 10, $txt, 0, 1);
	}
	
	$txt = $v['ca_notes'];
	if (strlen($txt) > 0) {
		$cnt = substr_count($txt, "\n");
		TestNewPage($cnt);
		if ($pdf->GetStringWidth($txt) < 325) {
			tab(2);
			$pdf->Cell(125, 10, "Notes:");
			$pdf->MultiCell(0, 10,$txt, 0, "L");
		} else {
			TableRow('ca_notes', 2, "L", $txt, 0, 'txt', 0, "Notes:");
		}
	}
	$_SESSION['sn_subsection'] = '';
}		

function CADeveloper($rpt='')
{
	global $d, $v, $pdf;
	SubSection("Developer Control");
	TableRow('ca_control_turned_over', 2);
	
	if ($v['ca_control_turned_over'] == "N") $q = "Anticipated turnover date:";
	else $q = "Date turned over:";
	$mon = $v['ca_control_turnover_month'];
	$yr = $v['ca_control_turnover_year'];
	if ($mon > '' && $yr > '') $txt = trim($mon . ", " . $yr);
	else $txt = trim($mon . " " . $yr);
	TableRow('ca_control_turned_over', 3, "C", $txt, 0, 'txt', 0, $q);
	
	if ($rpt == "Lender") {
		$units = $v['ca_units_declarant'];
		if (!$units > '') 	{
			if ($v['ca_units_planned'] == $v['ca_units_conveyed']) {
				$units = "No";
			}
		} elseif ($units > 0) {
			$units = "Yes";
		} else {
			$units = "No";
		}
		TableRow('ca_units_declarant', 2, "C", $units, 0, 'txt', 0, "Does the developer still own homes?");
		TableRow('ca_control_ownership_retained', 2, "C");
	}
	
	TableRow('ca_control_master', 2, "C");
	
	$tst1 = $v['ca_const_developer_name'];
	$tst2 = $v['ca_const_developer_phone'];
	$tst3 = $v['ca_const_developer_email'];
	if (strlen($tst1) > 0 && $tst1 != "(unknown)") {
		// print the developer info
		// one line or multi?
		if ($tst2 == "(unknown)" && $tst3 == "(unknown)") {
			// print on one line
			TableRow('ca_const_developer_name', 2, "C", '', '', 'txt', "Developer");
		} else {
			tab(2);
			$pdf->MultiCell(0, 10, "Developer:", 0, "L");
			tab(3);
			$pdf->MultiCell(0, 10, $tst1, 0, "L");
			if ($tst2 != "(unknown)") {
				tab(3);
				$pdf->MultiCell(0, 10, $tst2, 0, "L");
			}
			if ($tst3 != "(unknown)") {
				tab(3);
				$pdf->MultiCell(0, 10, $tst3, 0, "L");
			}
		} // end of more than just name	
	} // end of developer info there
	$_SESSION['sn_subsection'] = '';
}

function CAFacilities($rpt='')
{
	global $d, $v, $pdf;
	SubSection("Facilities & Services");
	
// FACILITIES
	$txt = str_replace("|", ", ", $v['ca_facilities_list']);
	if ($txt == "(None)") {	
		TableRow('ca_facilities_list',  2, "C");
	} else {
		tab(2);
		$pdf->Cell(0, 9, $d['ca_facilities_list'], 0, 1);
		tab(3);
		$pdf->MultiCell(0, 10, $txt, 0, "L");
		$pdf->Ln(2);
	}
	$txt = trim($v['ca_facilities_other']);
	if (!$txt > '') $txt = "(None)";
	if ($txt != "(None)") {
		tab(2);
		$pdf->Cell(0, 9, $d['ca_facilities_other'], 0, 1);
		tab(3);
		$pdf->MultiCell(0, 10, $txt, 0, "L");
		$pdf->Ln(2);
	}
	
	TableRow('ca_facilities_complete', 2);
	TableRow('ca_facilities_bond', 2);
	TableRow('ca_facilities_ownership', 2);
	TableRow('ca_facilities_sole_use', 2);
	TableRow('ca_facilities_required', 2);
//	TableRow('ca_facilities_security', 2);
	
	$d['ca_utilities_common'] = "Other services provided by the association:";
	$txt = $v['ca_utilities_common'];
	if (!$txt > '') $txt = "(No Data)";
	if (strlen($txt) < 25) {
		TableRow('ca_utilities_common', 2, "C", $txt);
	} else {
		tab(2);
		$pdf->Cell(0, 9, $d['ca_utilities_common'], 0, 1);
		tab(3);
		$pdf->MultiCell(0, 10, $txt, 0, "L");
		$pdf->Ln(2);
	}
	if ($v['ca_relationship'] == 'S') {
		$pdf->Ln(2);
		TableRow('ca_master_facilities', 2);
	}
	$_SESSION['sn_subsection'] = '';
	
// Maintenance
// function TableRow($fld="", $tabs=1, $algn="C", $vlu="", $wdth=425, $typ="txt", $dec=2, $titl="")
	if ($rpt == "Disclosure") {
		$pdf->ln(1);
		$txt = str_replace("|", ", ", $v['ca_maintenance_provided']);
		if (strlen($txt) > 30) {
			tab(2);
			$pdf->Cell(0, 9, $d['ca_maintenance_provided'], 0, 1);
			tab(3);
			$pdf->Cell(0, 9, $txt, 0, 1);
		} else {
			TableRow('ca_maintenance_provided', 2, "C" , $txt);
		}
	}
			
// SECURITY	
	CASecurity();
		
// PARKING
	SubSection("Parking", 75);
	TableRow('ca_parking_types', 2);
	if ($rpt != "Lender") { 
		TableRow('ca_parking_attached', 2);
	}
	TableRow('ca_parking_ownership', 2);
	TableRow('ca_parking_assigned', 2);
	
	if ($v['ca_parking_fee'] == "Y") {
		$amt = $v['ord_park_pmt'];
		if (!$amt > '') $txt = "(No Data)";
		elseif ($amt == 0) $txt = "No Fee";
		else $txt = "$" . number_format($amt, 2) . " " . GetInterval($v['ord_park_int']);
	} else {
		$txt = "(n/a)";
	}
	TableRow('ca_parking_fee', 2, "C", $txt, 0, "txt", 0, "Parking fee:");
	
	$txt = $v['ca_parking_restrictions'];
	$txt = str_replace("|", ", ", $txt);
	if (strlen($txt) > 25) {
		tab(2);
		$pdf->Cell(0, 10, $d['ca_parking_restrictions'], 0, 1);
		tab(3);
		$pdf->Cell(0, 10, $txt);
	} else {
		TableRow('ca_parking_restrictions', 2, "L", $txt);
	}
	$pdf->Ln(10);
	$_SESSION['sn_subsection'] = '';

}

function CAFinancials()
{
	global $d, $v, $pdf, $aryMonths;
	SubSection("Financial Information");
	TableRow('ca_fin_bank_stmts', 2);
	TableRow('ca_fin_sigs_operating', 2);
	TableRow('ca_fin_funds_access', 2);
	TableRow('ca_fin_separate_accts', 2);
	if ($v['ca_fin_separate_accts'] != "N") {
		TableRow('ca_fin_reserves_2_sigs', 3);
	}
	
	if ($v['ca_fin_reserves_study'] == "Y" && strlen($v['ca_fin_last_reserves_study']) > 0 
		&& is_numeric($v['ca_fin_last_reserves_study'])) {
		TableRow('ca_fin_last_reserves_study', 2);
	} else {
		TableRow('ca_fin_reserves_study', 2);
	}
	$txt = $v['ca_fin_annual_exam_type'];
	if (!$txt > '') 		$txt = "(No Data)";
	elseif ($txt == "C")	$txt = "Compilation";
	elseif ($txt == "R")	$txt = "Review";
	elseif ($txt == "A")	$txt = "Audit";
	elseif ($txt == "N")	$txt = "(None)";
	else					$txt = "ERROR!";
	TableRow('ca_fin_annual_exam_type', 2, "C", $txt);
	$pdf->Ln(5);
	
	if ($v['ca_fin_reporting'] == "F") {
		$pdf->SetFont('Arial', "B", 8);
		tab(2);
		$pdf->Cell(0, 14, "See included financial documents for all other budget and balance information.", 0, 1);
		$pdf->SetFont('Arial', '', 8);
		
	} elseif ($v['ca_fin_reporting'] == "B") {
		$pdf->SetFont('Arial', "B", 8);
		tab(2);
		$pdf->Cell(0, 14, "See included budget for budget information.  If balance information is required, contact management.", 0, 1);
		$pdf->SetFont('Arial', '', 8);
		
	} else {
		TableRow('ca_fin_as_of_date', 2);
		
		$val = $v['ca_fin_budget_beg_month'];
		if (!$val > '') 			$txt = "(No Data)";
		elseif (is_numeric($val)) 	$txt = $aryMonths[$val];
		else $txt = $val;
		
		TableRow('ca_fin_budget_beg_month', 2, "C", $txt);		
		TableRow('ca_fin_budget_annual', 2, "R", '', 0, 'dol', 2);
		TableRow('ca_fin_operating_bal', 2, "R", '', 0, 'dol', 2);
		TableRow('ca_fin_bal_sheet_bal', 2, "R", '', 0, 'dol', 2);
		TableRow('ca_fin_reserves_annual', 2, "R", '', 0, 'dol', 2);
		TableRow('ca_fin_reserves_bal', 2, "R", '', 0, 'dol', 2);
		TableRow('ca_fin_reserves_10_pct', 2);
		TableRow('ca_fin_asmts_monthly', 2, "R", '', 0, 'dol', 2);
		TableRow('ca_fin_special_monthly', 2, "R", '', 0, 'dol', 2);
		TableRow('ca_fin_special_unpaid', 2, "R", '', 0, 'dol', 2);
		TableRow('ca_fin_non_incidental_YN', 2);
		if ($v['ca_fin_non_incidental_YN'] == "Y") {
			TableRow('ca_fin_non_incidental_amt', 3, "R", '', 0, 'dol', 2);
			TableRow('ca_fin_non_incidental_pct', 3, "R", '', 0, 'pct', 2);
		}
	}
	$_SESSION['sn_subsection'] = '';
	
}

function CAFinances($rpt='')
{
	global $d, $v, $pdf, $aryMonths;
	
	// "F" and "V" are only options.
	
	if ($v['ca_fin_reporting'] == "F") $need = 30;
	else $need = 120;
	
	SubSection("Finances & Financial Controls", $need);
	
	if ($rpt == "Lender") {
		NewGroup("Financial Controls", 95);
		if ($v['ca_mgmt_type'] != "Self-Managed by Board of Directors") {
			TableRow('ca_mgmt_cam_monies', 3);
			TableRow('ca_mgmt_cam_reserves', 3);
			TableRow('ca_mgmt_cam_separate_accts', 3);
			TableRow('ca_fin_separate_accts', 3);
		}
		TableRow('ca_fin_bank_stmts', 3);
		TableRow('ca_fin_sigs_operating', 3);
		TableRow('ca_fin_reserves_2_sigs', 3);
		TableRow('ca_fin_funds_access', 3);
	}
	$_SESSION['sn_group'] = '';
	
	if ($v['ca_fin_reporting'] == "F") $need = 30;
	else $need = 65;
	
	NewGroup("Budget & Balances", 65);
	if ($v['ca_fin_reporting'] == "F") {
		$pdf->SetFont('Arial', "B", 8);
		tab();
		$pdf->Cell(0, 14, "See included financial documents for budget and balances information.", 0, 1, "C");
		$pdf->SetFont('Arial', '', 8);		
	
	} else	if ($v['ca_fin_reporting'] == "B") {
		$pdf->SetFont('Arial', "B", 8);
		tab();
		$pdf->Cell(0, 14, "See included budget for budget information.  If balance information is required, contact management.", 0, 1, "C");
		$pdf->SetFont('Arial', '', 8);		

	} else {
		$val = $v['ca_fin_budget_beg_month'];
		if (!$val > '') 			$txt = "(No Data)";
		elseif (is_numeric($val)) 	$txt = $aryMonths[$val];
		else $txt = $val;
		TableRow('ca_fin_budget_beg_month', 3, "C", $txt);
		TableRow('ca_fin_budget_annual', 3, "R", '', 0, 'dol', 2);
		
		TableRow('ca_fin_non_incidental_YN', 3);
		if ($v['ca_fin_non_incidental_YN'] == "Y") {
			$txt = $v['ca_fin_non_incidental_amt'];
			if (strlen($txt) == 0 || $txt == "(See financials.)" || $txt == "(See budget.)") {
				TableRow('ca_fin_non_incidental_amt', 4);
				TableRow('ca_fin_non_incidental_pct', 4);
			} else {
				TableRow('ca_fin_non_incidental_amt', 4, "R", '', 0, 'dol', 2);
				$txt = $v['ca_fin_non_incidental_pct'] . "%";
				TableRow('ca_fin_non_incidental_pct', 4, "C", $txt);
			}
		}
		
		$txt = $v['ca_fin_cap_exp_amt'];
		if (strlen($txt) == 0 || $txt == "(See financials.)" || $txt == "(See budget.)") {
			TableRow('ca_fin_cap_exp_amt', 3);
		} else {
			TableRow('ca_fin_cap_exp_amt', 3, "R", '', 0, "dol", 2);
			$txt = $v['ca_fin_cap_exp_reason'];
			if ($txt > '') {
				$txt = "Purpose: " . $txt;
				tab(4);
				$pdf->MultiCell(0, 9, $txt, 0, "L");
				$pdf->Ln(1);
			}
		}
		$pdf->Ln(3);
		$pdf->Ln(3);
		TableRow('ca_fin_as_of_date', 3);
		TableRow('ca_fin_operating_bal', 3, "R", '', 0, 'dol', 3);
		TableRow('ca_fin_reserves_bal', 3, "R", '', 0, 'dol', 3);
		
		if ($v['ca_fin_reserves_study'] == "Y" && strlen($v['ca_fin_last_reserves_study']) > 0 
			&& is_numeric($v['ca_fin_last_reserves_study'])) {
			TableRow('ca_fin_last_reserves_study', 3);
		} else {
			TableRow('ca_fin_reserves_study', 3);
		}
	}
	$_SESSION['sn_group'] = '';
	
	TestNewPage(30);
	NewGroup("Loans to the Association", 50);
	TableRow('ca_fin_loans', 3);
	if ($v['ca_fin_loans'] == "Y") {
		if ($v['ca_fin_reporting'] == "F") {
			TableRow('ca_fin_loans_balance', 3, "C", '(See financials.)');
		} elseif ($v['ca_fin_reporting'] == "B") {
			TableRow('ca_fin_loans_balance', 3, "C", '(See budget.)');
		} else {
			TableRow('ca_fin_loans_balance', 3, "R", '', 0, 'dol');
		}
		TableRow('ca_fin_loans_reason', 3);
		TableRow('ca_fin_loans_secured_by', 3);
	}
	$_SESSION['sn_group'] = '';
	
	NewGroup("Special Assessments", 55);
	TableRow('ca_fin_special_date_last', 3);
	TableRow('ca_fin_special_last_year', 3);
	TableRow('ca_fin_special_now', 3);
	if ($v['ca_fin_special_now'] == "Y") {
		$amt = $v['ca_fin_special_amt'];
		if (strlen($amt) == 0) {
			$amt = "(No Data)";
		} elseif (stripos($amt, "(") !== false || stripos($amt, "$") !== false) {
			// don't change
		} else {
			$amt = "$" . $amt;
		}
		TableRow('ca_fin_special_amt', 4, "C", $amt, 0, 'txt');
		tab(4);
		$txt = $v['ca_fin_special_reason'];
		if (strlen($txt) == 0) $txt = "(No Data)";
		$pdf->MultiCell(0, 9, "Purpose: " . $txt, 0, "L");
		$pdf->Ln(2);
	}
	TableRow('ca_fin_special_planned', 3);
	if ($v['ca_fin_special_planned'] != "N") {
		tab(4);
		$txt = $v['ca_fin_special_planned_text'];
		if (strlen($txt) == 0) $txt = "(No Data)";
		$pdf->MultiCell(0, 9, $txt, 0, "L");
		$pdf->Ln(2);
	}
	$_SESSION['sn_group'] = '';
	
	if ($rpt != "Escrow" && $v['ord_report_form'] != "RCW_64") {
		NewGroup("Delinquencies", 45);
		TableRow('ca_fin_delinq_30_count', 3, "C", '', 0, 'num', 0);
		TableRow('ca_fin_delinq_30_amt', 3, "C", '', 0, 'dol', 2);
		TableRow('ca_fin_delinq_60_count', 3, "C", '', 0, 'num', 0);
		TableRow('ca_fin_delinq_60_amt', 3, "C", '', 0, 'dol', 2);
//		TableRow('ca_fin_delinq_90_count', 3, "C", '', 0, 'num', 0);
//		TableRow('ca_fin_delinq_90_amt', 3, "C", '', 0, 'dol', 2);
	}
/*	
	$homes = $v['ca_units_conveyed'];
	$delin = $v['ca_fin_delinq_30_count'];
	if ($homes > 0) {
		$rate = round($delin / $homes, 4);
		$rate = $rate * 100;
		$v['delinq_ratio_30'] = number_format($rate, 2) . "%";
		$d['delinq_ratio_30'] = "Percentage of owners past due more than 30 days:";
		TableRow('delinq_ratio_30', 3, "C");
	}
*/		
	$_SESSION['sn_group'] = '';
	
	// Other info.
	if ($v['ca_fin_reporting'] == "F") {
		NewGroup("Reserves Study");
		if ($v['ca_fin_reserves_study'] == "Y" && strlen($v['ca_fin_last_reserves_study']) > 0 
			&& is_numeric($v['ca_fin_last_reserves_study'])) {
			TableRow('ca_fin_last_reserves_study', 3);
		} else {
			TableRow('ca_fin_reserves_study', 3);
		}
	}
	
	$_SESSION['sn_group'] = '';
	$_SESSION['sn_subsection'] = '';
	
}

function CAGovernance($rpt='')
{
	global $d, $v, $pdf;
	SubSection("Governance");
	TableRow('ca_legal_meeting_month', 2);
	$_SESSION['sn_subsection'] = '';
}

function CAInsuranceAgencyInfo($tabs=3)
{
	global $d, $v, $pdf;
	$pdf->SetFont('Arial', '', 8);
	$txt = $v['ca_ins_agency_contact'];
	if ($txt > '') {
		tab($tabs);
		$pdf->Cell(0, 10, $txt, 0, 1);
	}
	$txt = $v['ca_ins_agency_name'];
	if (!$txt > '') $txt = "(Agency name not available.)";
	tab($tabs);
	$pdf->Cell(0, 10, $txt, 0, 1);
	$txt = $v['ca_ins_agency_addr'];
	if (!$txt > '') $txt = "(Agency address not available.)";
	tab($tabs);
	$pdf->Cell(0, 10, $txt, 0, 1);
	$txt = $v['ca_ins_agency_csz'];
	if (!$txt > '') $txt = "(Agency city/state/zip not available.)";
	tab($tabs);
	$pdf->Cell(0, 10, $txt, 0, 1);
	
	$pdf->Ln(2);
	$txt = $v['ca_ins_agency_phone'];
	if ($txt > '') {
		tab($tabs);
		$pdf->Cell(35, 10, "Phone:");
		$pdf->Cell(0, 10, $txt, 0, 1);
	}
	$txt = $v['ca_ins_agency_fax'];
	if ($txt > '') {
		tab($tabs);
		$pdf->Cell(35, 10, "Fax:");
		$pdf->Cell(0, 10, $txt, 0, 1);
	}
	$txt = $v['ca_ins_agency_email'];
	if ($txt > '') {
		tab($tabs);
		$pdf->Cell(35, 10, "Email:");
		$pdf->Cell(0, 10, $txt, 0, 1);
	}
}

function CAInsurance($rpt='')
{
	global $d, $v, $pdf, $conn;
	
//	if ($ca_ins_reporting == "A") return;
	
	$numCerts = 0;
//	$conn = ConnectDB();
	$sql = "SELECT COUNT(doc_id) AS num_docs FROM documents "
		 . 'WHERE doc_ca = ' . $v['ord_ca'] 
		 . ' AND doc_name LIKE "Certificate of Insurance%"';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = mysqli_error($conn);
		mysqli_close($conn);
		$_SESSION['sn_error'] = "Failed checking insurance cert: ". $err;
		return;
	} else {
		$row = mysqli_fetch_row($qry);
		$numCerts = $row[0];
		mysqli_free_result($qry);
//		mysqli_close($conn);
	}

	$needed = 50;
	if ($v['ca_ins_reporting'] == "C") {
		$tb = 2;
		$needed += 9;
	} else {
		$tb = 3;
		$needed += 15;
		if ($rpt == "Lender") {
			$needed += 10;
			if ($v['cam_type'] != "S") $needed += 10;
		} elseif ($rpt == "Escrow") {
			$needed -= 40;
		}
	}
	if ($v['cam_id'] == 12) $needed += 30;
	
	$pdf->ln(5);
	SubSection("Insurance & Risk Management", $needed);
	
	if ($v['cam_id'] == 12) {
		$pdf->Ln(1);
		tab(2);
		$pdf->SetFont('', 'B');
		$txt = "Note: The Association may have policies that carry high deductibles for catastrophic losses, i.e earthquake, flood, wind damage, etc. The Association may borrow from reserves, raise assessments, pass a special assessment, seek federal disaster relief, etc., to meet the deductibles.  Please confirm all insurance information with insurance agent.";
		$pdf->MultiCell(0, 9, $txt, 0, "L");
		$pdf->Ln(2);
		$pdf->SetFont('');
	}
		
	if ($tb == 3) NewGroup("General Insurance Information");
	TableRow('ca_ins_owner_type', $tb, "C");
	
	if ($rpt != "Escrow") {
		TableRow('ca_ins_ded_owner', $tb, "C", YNUkn($v['ca_ins_ded_owner']));
		TableRow('ca_ins_ded_budgeted', $tb, "C", YNUkn($v['ca_ins_ded_budgeted']));
		TableRow('ca_ins_ded_large', $tb, "C", YNUkn($v['ca_ins_ded_large']));
		TableRow('ca_ins_ded_funds', $tb, "C");
	}
	
	if (($rpt == "Escrow" || $rpt == "Lender") && $v['ca_ins_reporting'] != "C") {
		if ($numCerts > 0) $txt = "Yes";
		else $txt = "No - Contact Agency for Copy";
		TableRow('', 3, "C", $txt, 0, 'txt', 0, "Is the Certificate of Insurance included?");
	}
		
	if ($v['cam_type'] != "S" && $rpt == "Lender") {
		TableRow('cam_fidelity_coverage', $tb, "C", '', 0, 'dol', 0);
	}
	
	if ($v['ca_ins_reporting'] == "C") {
		$pdf->SetFont('Arial', "B", 9);
		$pdf->Ln(3);
		if ($numCerts == 0) {
			$txt = "Contact management for a copy of the Certificate of Insurance.";
		} elseif ($numCerts == 1) {
			$txt = "See the included Insurance Certificate for the Association's insurance information.";
		} else {
			$txt = "See the included Insurance Certificates for the Association's insurance information.";
		}
		$pdf->Cell(0, 12, $txt, 0, 1, "C");
		$pdf->SetFont('Arial', '', 8);
		$_SESSION['sn_subsection'] = '';
		return;
	}
	
	$needed = 40;
	if ($v['ca_ins_agency_contact'] > '') $needed += 10;
	if ($v['ca_ins_agency_phone'] > '') $needed += 10;
	if ($v['ca_ins_agency_fax'] > '') $needed += 10;
	if ($v['ca_ins_agency_email'] > '') $needed += 10;
	
	if ($v['ca_ins_reporting'] == "A") {
		$pdf->Ln(2);
		TestNewPage($needed += 18);
		$pdf->SetFont('Arial', "B", 9);
		$pdf->Cell(0, 12, "Contact the agency below for all insurance information for this association.", 0, 1, "C");		
		$pdf->SetFont('Arial', '', 8);
		$pdf->Ln(4);
		CAInsuranceAgencyInfo(14);
		$_SESSION['sn_subsection'] = '';
		return;
	}
	
	// Insurance reporting is "I"
	NewGroup("Primary Insurance Agency", $needed += 14);
	CAInsuranceAgencyInfo();
	$pdf->Ln(2);
	
/*	
	if ($rpt == "Escrow" && $v['ca_ins_notes'] > '') {
		$txt = $v['ca_ins_notes'];
		NewGroup("Insurance Notes", 40);
		tab(3);
		$pdf->MultiCell(0, 10, $txt, 0, "L");
	}
	
	if ($rpt != "Disclosure" && $rpt != "Lender") {
		$_SESSION['sn_subsection'] = '';
		return;
	}
*/	
	NewGroup("Property Insurance", 80);
	TableRow('ca_ins_prop', 3, "C");
	if ($v['ca_ins_prop'] == "Y") {
		$typ = $v['ca_ins_prop_replacement'];
		if ($typ == "G") 		$txt = "Guaranteed Replacement Cost";
		elseif ($typ == "E")	$txt = "Extended Replacement Cost";
		elseif ($typ == "Y")	$txt = "100% of Insurable Replacement Cost";
		else 					$txt = "Rateable Limit";
		TableRow('ca_ins_prop_replacement', 3, "C", $txt);
		
		if ($typ == "G" || $v['ca_ins_prop_limit'] == 999999999) {
			TableRow('ca_ins_prop_limit', 3, "C", '(No Limit)', 0, 'txt');
		} else {
			TableRow('ca_ins_prop_limit', 3, "C", '', 0, 'dol', 0);
		}
		
		if ($v['ca_ins_prop_ded'] == 0) {
			TableRow('ca_ins_prop_ded', 3, "C", '(None)', 0, 'txt');
		} else {
			TableRow('ca_ins_prop_ded', 3, "C", '', 0, 'dol', 0);
		}
		
		$txt = $v['ca_ins_prop_blanket'];
		if ($txt == "Y") $txt = "Blanket";
		else $txt = "Individual Buildings";
		TableRow('ca_ins_prop_blanket', 3, "C", $txt);
		
		$expiresDate = $v['ca_ins_prop_expires'];
		if (GoodDate($expiresDate)) $txt = date('M j, Y', strtotime($expiresDate));
		else $txt = '';
		$v['ca_ins_prop_expires'] = $txt;
		
		TestNewPage(25);
		TableRow('ca_ins_prop_common_units', 3);
		if ($v['ca_ins_prop_common_units'] == "Y") {		
			TableRow('ca_ins_prop_walls_in', 4, "C", '', 0, 'txt', 0, 
			"What is the scope of this insurance with respect to the units?");
		}
		TableRow('ca_ins_prop_pooled', 3);
		TableRow('ca_ins_prop_coinsurance', 3);
		TableRow('ca_ins_prop_primary', 3);
		TableRow('ca_ins_prop_agreed_amt', 3);
		if ($v['ca_type'] == "O") {
			TableRow('ca_ins_prop_lost_rent', 3);
		}
	}
	
	NewGroup("General Liability Insurance", 60);
	TableRow('ca_ins_liability', 3, "C");
	if ($v['ca_ins_liability'] == "Y") {
		if ($v['ca_ins_liability_limit'] == 999999999) {
			TableRow('ca_ins_liability_limit', 3, "C", '(No Limit)', 0, 'txt');
		} else {
			TableRow('ca_ins_liability_limit', 3, "C", '', 0, 'dol', 0);
		}
		if ($v['ca_ins_liability_ded'] == 0) {
			TableRow('ca_ins_liability_ded', 3, "C", '(None)', 0, 'txt');
		} else {
			TableRow('ca_ins_liability_ded', 3, "C", '', 0, 'dol', 0);
		}
	}
	
	NewGroup("Directors & Officers Liability Insurance (D&O)");
	TableRow('ca_ins_directors', 3, "C");
	if ($v['ca_ins_directors'] == "Y") {
		if ($v['cam_type'] != "S") {
			TableRow('ca_ins_directors_cam_named', 3, "C");
		}
		if ($v['ca_ins_directors_limit'] == 999999999) {
			TableRow('ca_ins_directors_limit', 3, "C", '(No Limit)', 0, 'txt');
		} else {
			TableRow('ca_ins_directors_limit', 3, "C", '', 0, 'dol', 0);
		}
		if ($v['ca_ins_directors_ded'] == 0) {
			TableRow('ca_ins_directors_ded', 3, "C", '(None)', 0, 'txt');
		} else {
			TableRow('ca_ins_directors_ded', 3, "C", '', 0, 'dol', 0);
		}
	}
	
	NewGroup("Excess/Umbrella Liability Insurance", 60);
	TableRow('ca_ins_umbrella', 3, "C");
	if ($v['ca_ins_umbrella'] == "Y") {
		if ($v['ca_ins_umbrella_limit'] == 999999999) {
			TableRow('ca_ins_umbrella_limit', 3, "C", '(No Limit)', 0, 'txt');
		} else {
			TableRow('ca_ins_umbrella_limit', 3, "C", '', 0, 'dol', 0);
		}
		if ($v['ca_ins_umbrella_ded'] == 0) {
			TableRow('ca_ins_umbrella_ded', 3, "C", '(None)', 0, 'txt');
		} else {
			TableRow('ca_ins_umbrella_ded', 3, "C", '', 0, 'dol', 0);
		}
		TableRow('ca_ins_umbrella_extend', 3, "C");
	}
	
	NewGroup("Fidelity/Crime/Employee Dishonesty Insurance", 80);
	TableRow('ca_ins_fidelity', 3, "C");
	if ($v['ca_ins_fidelity'] == "Y") {
		if ($v['cam_type'] != "S") {
			TableRow('ca_ins_fidelity_cam_named', 3, "C");
		}
		TableRow('ca_ins_fidelity_state_law', 3, "C");
		TableRow('ca_ins_fidelity_state_law_met', 4, "C");
		if ($v['ca_ins_fidelity_limit'] == 999999999) {
			TableRow('ca_ins_fidelity_limit', 3, "C", 'Full ALS', 0, 'txt');
		} else {
			TableRow('ca_ins_fidelity_limit', 3, "C", '', 0, 'dol', 0);
		}
		if ($v['ca_ins_fidelity_ded'] == 0) {
			TableRow('ca_ins_fidelity_ded', 3, "C", '(None)', 0, 'txt');
		} else {
			TableRow('ca_ins_fidelity_ded', 3, "C", '', 0, 'dol', 0);
		}
	}

	NewGroup("Flood Insurance", 80);
	TableRow('ca_ins_flood_reqd', 3);
	TableRow('ca_ins_flood_policy', 3);
	$txt = $v['ca_ins_flood_policy'];
	if ($txt == "Y") {
		TableRow('ca_ins_flood_80_pct', 4);
		TableRow('ca_ins_flood_NFIP_max', 4);
	}
	
// function TableRow($fld="", $tabs=1, $algn="C", $vlu="", $wdth=425, $typ="txt", $dec=2, $titl="")
	NewGroup("Other Coverages", 50);
	TableRow('ca_ins_earthquake', 3);
	if ($v['ca_ins_earthquake'] == "Y") {
		if ($v['ca_ins_earthquake_ded'] > '') {
			$txt = number_format($v['ca_ins_earthquake_ded'], 2) . "%";
		} else {
			$txt = "(no data)";
		}
		TableRow('ca_ins_earthquake_ded', 4, "C", $txt);
		$txt = $v['ca_ins_earthquake_type'];
		if (!$txt > '') 		$txt = "(no data)";
		elseif ($txt == "A")	$txt = "(n/a)";
		elseif ($txt == "L")	$txt = "Percent of the loss.";
		elseif ($txt == "R")	$txt = "Percent of the rateable limit of all the association's real property.";
		else					$txt = "(invalid)";
		TableRow('ca_ins_earthquake_type', 4, "C", $txt);
	}
	TableRow('ca_ins_windstorm', 3);
	if (($v['ca_ins_windstorm'] == "Y" || $v['ca_ins_windstorm'] == "P") && $v['ca_ins_windstorm_ded'] > '') {
		TableRow('ca_ins_windstorm_ded', 4);
	}
	TableRow('ca_ins_mechanical', 3);
	TableRow('ca_ins_workers_comp', 3);

	$txt = $v['ca_ins_other'];
	if (!$txt > '' || $txt == "(None)" || $txt == "(n/a)") {
		// do nothing
	} else {
		TableRow('ca_ins_other', 3);
	}
	
	$txt = $v['ca_ins_notes'];
	if (!$txt > '' || $txt == "(None)" || $txt == "(n/a)") {
		// do nothing
	} else {
		NewGroup("Insurance Notes", 40);
		tab(3);
		$pdf->MultiCell(0, 10, $txt, 0, "L");
	}
	
	$_SESSION['sn_subsection'] = '';
}

function CALateFees()
{
	global $d, $v, $pdf;
	
	SubSection("Late Fees");
	$t = $v['ca_late_type'];
	if (!$t > '') $t = "U";
	switch ($t) {
		case "B":	$txt = "Fixed Fee plus Percentage";				break;
		case "C":	$txt = "(Contact management.)";					break;
		case "F":	$txt = "Fixed Fee";								break;
		case "G":	$txt = "Greater of Fixed Fee or Percentage";	break;
		case "N":	$txt = "(No Late Fee)";							break;
		case "P":	$txt = "Percentage of Payment";					break;
		case "U":	$txt = "(No Data)";								break;
		default:	$txt = "(Method not provided.)";				break;
	}
	TableRow('ca_late_type', 2, "C", $txt);
	
	if ($t == "B" || $t == "G" || $t == "P") {
		$p = $v['ca_late_percent'];
		if (is_null($p)) 			$txt = "(No Data)";
		elseif (!is_numeric($p)) 	$txt = "ERROR";
		else $txt = number_format($p, 1) . "%";
		TableRow('ca_late_percent', 3, "C", $txt);
	}
	if ($t == "B" || $t == "F" || $t == "G") {
		$p = $v['ca_late_fixed'];
		if (is_null($p)) 			$txt = "(No Data)";
		elseif (!is_numeric($p)) 	$txt = "ERROR";
		else $txt = "$" . number_format($p, 2);
		TableRow('ca_late_fixed', 3, "C", $txt);
	}
	if ($t != "N" && $t != "C") {
		$p = $v['ca_late_days'];
		if (is_null($p)) 			$txt = "(No Data)";
		elseif (!is_numeric($p)) 	$txt = "ERROR";
		else $txt = number_format($p, 0) . " Days";
		TableRow('ca_late_days', 3, "C", $txt);
	}
	
	if ($t != "N" && $t != "F" && $t != "C" && $t != "G") {
		$p = $v['ca_late_min'];
		if (is_null($p))			$txt = "(No Data)";
		elseif (!is_numeric($p)) 	$txt = "ERROR";
		elseif ($p == 0)			$txt = "(No Minimum)";
		else $txt = "$" . number_format($p, 2);
		TableRow('ca_late_min', 3, "C", $txt);

		$p = $v['ca_late_max'];
		if (is_null($p)) 			$txt = "(No Data)";
		elseif (!is_numeric($p)) 	$txt = "ERROR";
		elseif ($p == 0)			$txt = "(No Maximum)";
		else $txt = "$" . number_format($p, 2);
		TableRow('ca_late_max', 3, "C", $txt);
	}
	
	$p = $v['ca_late_interest'];
	if (!$p > '') $p = "(No Data)";
	$pdf->Ln(3);
	TableRow('ca_late_interest', 2, "L", $p);
	
	$txt = $v['ca_late_notes'];
	if ($txt > '' && $txt != "(n/a)") {
		TableRow('ca_late_notes', 2, "L", $txt);
	}
	
	$pdf->Ln(2);
	if ($t == "B" || $t == "F" || $t == "G" || $t == "P") {
		tab();
		$pdf->Cell(0, 12, "(If the association documents provide for lesser amounts, they shall prevail.)", 0, 1, "C");
	}
	
	$_SESSION['sn_subsection'] = '';
}

function CALegal($rpt)
{
	global $d, $v, $pdf;
	
	SubSection("Legal Information");
	$txt = $v['ca_type'];
	if ($txt == "P")		$txt = "Planned Community";
	elseif ($txt == "C")	$txt = "Condominium";
	elseif ($txt == "L")	$txt = "Limited Purpose Association";
	elseif ($txt == "O")	$txt = "Cooperative";
	else					$txt = "(Unknown)";
	
	TableRow('ca_type', 2, "C", $txt, 0, 'txt', 0, "Legal Type:");
	if ($v['ca_relationship'] == "S") $txt = "Yes";
	else $txt = "No";
	TableRow('ca_relationship', 2, "C", $txt, 0, 'txt', 0, "Does this association have a master association?");
	if ($txt == "Yes" && $v['ca_master_name'] > '') {
		TableRow('ca_master_name', 3);
	}
	$txt = '';
	if ($v['ca_relationship'] == 'S') $txt = "Aside from the Master Association, a";
	else $txt = "A";
	$txt .= "re members of this association required to be members of another association?";
	TableRow('ca_addl_assn', 2, "C", '', 0, 'txt', 0, $txt);
	if ($v['ca_addl_assn'] == 'Y') {
		TableRow('ca_addl_assn_name', 3);
	}
	
	TableRow('ca_legal_meeting_month', 2);
	$txt = $v['ca_land_ownership'];
	if (!$txt > '') 	$txt = "(No Data)";
	elseif ($txt == "F") $txt = "Fee Simple";
	elseif ($txt == "L") $txt = "Leasehold";
	else $txt = "Both Fee Simple & Leasehold";
	TableRow('ca_land_ownership', 2, "C", $txt, 0, 'txt', 0, "Land ownership type:");
	TableRow('ca_legal_lien_construction', 2);
	$pdf->Ln(2);
	TableRow('ca_const_multi_unit_deed', 2);
	$pdf->Ln(2);
	
	TableRow('ca_land_use_restricted', 2);
	if ($v['ca_land_use_restricted'] == "Y") {
		tab(3);
		$pdf->MultiCell(0, 9, $v['ca_land_use_restrictions'], 0, "L");
		$pdf->Ln(3);
	}
	$pdf->Ln(2);
	TableRow('ca_land_use_conforming', 2);
	$pdf->Ln(2);
	TableRow('ca_land_use_no_rebuild', 2);
	$pdf->Ln(2);
	
	if ($rpt == "Escrow") {
		TableRow('ca_const_phasing_legal', 2, "C");
		
		if ($data['ca_const_phasing_legal'] == 'Y') {
			$txt = $v['ca_const_phasing_type'];
			switch($txt) {
				case "C":	$txt = "(Contact developer.)";		break;
				case "N":	$txt = "No";		break;
				case "Y":	$txt = "Yes";		break;
				default:	$txt = "(No Data)";	break;
			}
			
			$pdf->Ln(2);
			TableRow('ca_const_phasing_type', 2, "C", $txt);
			
			if ($v['ca_const_phasing_type'] == "Y") {
				TableRow('ca_const_phasing_num', 3);
				TableRow('ca_const_phasing_cmpltd', 3);
				tab(3);
				$pdf->MultiCell(0, 9, $v['ca_const_phasing_text'], 0, "L");
				$pdf->Ln(2);
			}
			if ($v['ca_const_phasing_type'] == "C") {
				if (strlen($v['ca_const_developer_name']) > 0) 	TableRow('ca_const_developer_name', 3);
				if (strlen($v['ca_const_developer_phone']) > 0) TableRow('ca_const_developer_phone', 3);
				if (strlen($v['ca_const_developer_email']) > 0) TableRow('ca_const_developer_email', 3);
			}
		}
		$pdf->Ln(10);
	}
	
	TableRow('ca_legal_lien_subordinate', 2);
	if ($v['ca_legal_lien_subordinate'] == "N") TableRow('ca_legal_lien_assess_months', 3);

/*
	if months is "See Statutes" and notes are "(n/a)", answer #1 as "See Statutes".	
*/
	$txt1 = $v['ca_loan_foreclosure'];
	$txt2 = $v['ca_loan_foreclosure_months'];
	$txt3 = $v['ca_loan_foreclosure_notes'];
	if ($txt1 == "D") {
		if ($txt2 == "(See statutes.)") {
			TableRow('ca_loan_foreclosure', 2, "C", $txt2);
		} elseif ($txt2 == "(See note.)") {
			TableRow('ca_loan_foreclosure', 2, "C", "(See below.)");
		} else {
			TableRow('ca_loan_foreclosure', 2, "C", "(Not answered.)");
			TableRow('ca_loan_foreclosure_months', 3);
		}
		
	} elseif ($txt1 == "N" && $txt2 == "None") {
		TableRow('ca_loan_foreclosure', 2, "C", "No");
		
	} else {
		if ($txt1 == "Y") $txt = "Yes";
		elseif ($txt1 == "N") $txt = "No";
		else $txt = "(no data)";
		
//	$fld="", $tabs=1, $algn="C", $vlu="", $wdth=425, $typ="txt", $dec=2, $titl="")
		TableRow('ca_loan_foreclosure', 2, "C", $txt);
		TableRow('ca_loan_foreclosure_months', 3);
	}
	if ($txt3 > "" && $txt3 != "(n/a)" && $txt3 != "n/a") {
		tab(3);
		$pdf->MultiCell(470, 10, $v['ca_loan_foreclosure_notes'], 0, "L");
	}
	$pdf->Ln(3);
	
	$pdf->SetFont("","B");
//	$pdf->SetFont("","B","");
	$pdf->SetTextColor(255,0,0);
	$txt = "For any questions that involve liens for assessments, please see the applicable state statutes.";
	$pdf->MultiCell(0, 10, $txt, 0, "C");
	
	$pdf->SetTextColor(0,0,0);
	$pdf->Ln(4);
	 
/*
	TableRow('ca_legal_lien_construction', 2);
	TableRow('ca_legal_long_term_xfer', 2);
	$pdf->Ln(5);
	
	TableRow('ca_land_special_tax_district', 2);
*/	
	$_SESSION['sn_subsection'] = '';
}

function CALitigation($rpt='')
{
	global $d, $v, $pdf, $siteroot;

	SubSection("Litigation & Dispute Management", 120);

	TableRow('ca_lit_foreclosure', 2, "C");
	$pdf->Ln(2);
	
	$lit = $v['ca_lit_suits_filed'];
	$dev = $v['ca_lit_dev'];
	$saf = $v['ca_lit_safety'];
	$pln = $v['ca_lit_plaintiff'];
	$aty = $v['ca_lit_attorney'];
	
	if ($lit == 'N') 		$littxt = "No";
	elseif ($lit == 'Y') 	$littxt = "Yes";
	elseif ($lit == 'B') 	$littxt = "(See Note)";
	elseif ($lit == 'S') 	$littxt = "(See included document.)";
	else $littxt = "(Unknown)";

	if ($pln == 'P') 		$plntxt = "Plaintiff";
	elseif ($pln == 'D') 	$plntxt = "Defendant";
	elseif ($pln == 'H')	$plntxt = "(Both)";
	else $plntxt = '';
	
	if ($dev == 'N') 		$devtxt = "No";
	elseif ($dev == 'Y') 	$devtxt = "Yes";
	else $devtxt = '';
	
	if ($saf == 'N') 		$saftxt = "No";
	elseif ($saf == 'Y') 	$saftxt = "Yes";
	else $saftxt = '';
	  
// function TableRow($fld="", $tabs=1, $algn="C", $vlu="", $wdth=425, $typ="txt", $dec=2, $titl="")
	TableRow('ca_lit_suits_filed', 2, "C", $littxt);
	
	if ($lit != 'N' && $lit != 'S') {
		tab(3);
		$pdf->SetFont('Arial', 'B', 8);
		$pdf->MultiCell(0, 9, $v['ca_lit_suits_filed_text'], 0, "L");
		$pdf->SetFont('Arial', '', 8);
		$pdf->Ln(3);
		
		if ($lit == 'Y') {
			if ($plntxt > '') {
				TableRow('ca_lit_plaintiff', 3, "C", $plntxt);
				$pdf->Ln(1);
			}
			if ($devtxt > '') {
				TableRow('ca_lit_dev', 3, "C", $devtxt);
				$pdf->Ln(1);
			}
			if ($saftxt > '') {
				TableRow('ca_lit_safety', 3, "C", $saftxt);
				$pdf->Ln(1);
			}
			$atty = $v['ca_lit_attorney'];
			if ($atty > 0) {
				$connA = ConnectDB();
				$sqlA = 'SELECT * FROM attorneys WHERE atty_id = ' . $v['ca_lit_attorney'];
				$qryA = mysqli_query($connA, $sqlA);
				if ($qryA) {
					if (mysqli_num_rows($qryA) > 0) {
						$rowA = mysqli_fetch_assoc($qryA);
						$rowA = ReadPrep($rowA);
						if ($rowA['atty_state'] == "**") $rowA['atty_state'] = '';
						$rowA['atty_csz'] = trim($rowA['atty_city'] . ' ' 
							. $rowA['atty_state'] . ' ' . $rowA['atty_zip']);
						extract($rowA);
	// Cell(width, height, txt, border, linefeed, align, fill)					
	// MultiCell(width, height, txt, border, align, fill)
						if ($atty < 4) {
							TableRow('ca_lit_attorney', 3, "C", $atty_company);
						} else {
							$a = $atty_name;
							if ($atty_company > '') $a .= chr(13) . chr(10) . $atty_company;
							if ($atty_addr > '') $a .= chr(13) . chr(10) . $atty_addr;					
							if ($atty_csz > '') $a .= chr(13) . chr(10) . $atty_csz;					
							if ($atty_phone > '') $a .= chr(13) . chr(10) . $atty_phone;					
							if ($atty_email > '') $a .= chr(13) . chr(10) . $atty_email;					
							if ($atty_URL > '') $a .= chr(13) . chr(10) . $atty_URL;
							tab(3);
							$pdf->Cell(0,9,$d['ca_lit_attorney'],0,1);
							$pdf->Ln(1);
							tab(5);
							$pdf->MultiCell(0,9,$a, 0, "L");
						}				
						$pdf->Ln(3);	
					}
					mysqli_free_result($qryA);
					mysqli_close($connA);
				}
			}
		} // end of lit = 'Y'
	} // end of lit not = 'N' or 'S'			
				
		
	for($x = 1; $x < 4; $x++) {
		switch($x) {
			case 1: $fld = 'ca_lit_judgements';		break;
			case 2: $fld = 'ca_lit_violations';		break;
			case 3: $fld = 'ca_lit_environment';	break;
		}
		$val = $v[$fld];
		if ($val == 'Y') $valtxt = 'Yes';
		elseif ($val == 'N')	$valtxt = 'No';
		elseif ($val == 'S')	$valtxt = "(See included document.)";
		else $valtxt = '(No data.)';
		
		$txt = $v[$fld . "_text"];
		TableRow($fld, 2);
		if ($val != "N" && $val != "S") {
			if (!strlen($txt) > 0 || $txt == "(n/a)") $txt = "(Contact management for details.)";
			tab(3);
			$pdf->SetFont('Arial', 'B', 8);
			$pdf->MultiCell(0, 9, $txt, 0, "L");
			$pdf->SetFont('Arial', '', 8);
			if ($fld = 'ca_lit_judgements') {
				$pdf->Ln(1);
				TableRow('ca_lit_judgements_amt', 3, "C",
					 "$" . number_format($v['ca_lit_judgements_amt'],0));
			} 
			$pdf->Ln(4);
		} else {
			$pdf->Ln(1);
		}
	}
	
	$pdf->Ln(5);
	
	if ($rpt != "Escrow") {
		tab(2);
		$txt = str_replace("|", ", ", $v['ca_rules_grievance_method']);
		if (strlen($txt) > 40) {
			$pdf->MultiCell(0, 9, $d['ca_rules_grievance_method'], 0, "L");
			$pdf->Ln(1);
			tab(3);
			$pdf->Cell(0, 10, $txt, 0, 1);
		} else {
			TableRow('ca_rules_grievance_method', 2, "C", $txt);
		}
	}
	
	$_SESSION['sn_subsection'] = '';
	
}

function CALoanQualification()
{
	global $d, $v, $pdf;
	
	NewSection("Loan Qualification Information", 100);
	$txt = $v['ca_loan_FHA'];
	if ($txt == "Y") $txt = "Yes";
	elseif ($txt == "N") $txt = "No";
	elseif ($txt == "R") $txt = "Rejected by FHA";
	else $txt = "(n/a)";
	TableRow('ca_loan_FHA', 1, "C", $txt);
	TableRow('ca_loan_FHA_id', 2, "C");
	TableRow('ca_loan_FHA_expire', 2, "C");
	$pdf->Ln(2);
	TableRow('ca_loan_VA', 1, "C");
	TableRow('ca_loan_VA_id', 2, "C");
	TableRow('ca_loan_VA_expire', 2, "C");
	$pdf->Ln(2);
	TableRow('ca_loan_bankruptcy', 1, "C");
	if ($v['ca_loan_bankruptcy'] == "Y") {
		TableRow('ca_loan_bankruptcy_text', 2, "C");
	}
	
	$pdf->Ln(2);
	TestNewPage(45);
	$txt = str_ireplace("|", ", ", $v['ca_loan_hotel_services']);	
	TableRow('ca_loan_hotel_services', 1, "C", $txt);

	$pdf->Ln(2);
	TableRow('ca_const_400_or_less', 1);
	TableRow('ca_loan_bus_ownership', 1, "C");
	if ($v['ca_loan_bus_ownership'] == "Y") {
		tab(2);
		$pdf->MultiCell(0, 11, $v['ca_loan_bus_text'], 0, "L");
		$pdf->Ln(2);
	}
	TableRow('ca_loan_ineligible1', 1, "C");	
	TableRow('ca_loan_ineligible2', 1, "C");	
	TableRow('ca_loan_ineligible3', 1, "C");	
	TableRow('ca_loan_ineligible4', 1, "C");	
	TableRow('ca_loan_ineligible6', 1, "C");	
	TableRow('ca_loan_ineligible7', 1, "C");	
	TableRow('ca_loan_ineligible8', 1, "C");	
	TableRow('ca_loan_ineligible9', 1, "C");
	TableRow('ca_loan_restricted_occupancy', 1, "C");
	TableRow('ca_loan_common_leased', 1, "C");
	$txt = $v['ca_loan_income_pct'];
	if ($txt == "Y") $txt = "Yes";
	elseif ($txt == "N") $txt = "No";
	elseif ($txt == "F") $txt = "(See financials.)";
	elseif ($txt == "B") $txt = "(See budget.)";
	TableRow('ca_loan_income_pct', 1, "C", $txt);
	TableRow('ca_loan_securities', 1, "C");
	TableRow('ca_loan_promotion', 1, "C");
	TableRow('ca_loan_nonconforming', 1, "C");
	TableRow('ca_loan_seller_excesses', 1, "C");
/*
	TableRow('ca_units_multiple_owned', 1, "C");

	if ($v['ca_units_multiple_owned'] == 'Y') {
		$val = $v['ca_units_multiple_owned_text'];
		if ($val == "(See attached list.)") {
			TableRow('ca_units_multiple_owned_text', 2, "C");
		} else {
			tab(2);
			$pdf->Cell(200, 9, "Persons/entities owning more than one unit:", 0, 0); 
			$pdf->MultiCell(0, 9, $val, 0, "L");
			$pdf->Ln(2);
		}
	} 
*/	
	TableRow('ca_loan_ineligible5', 1, "C");	
		
	$_SESSION['sn_section'] = '';
	
}

function CALoans()
{
	global $d, $v, $pdf;
	
	SubSection("Loans to the Association");
	if ($v['ca_fin_loans_balance'] == "(None)") {
		tab(2);
		$pdf->Cell(0, 12, "(This association does not have any loans.)", 0, 1);
	} else {
		if ($v['ca_fin_reporting'] == "F") {
			TableRow('ca_fin_loans_balance', 2, "C", "(See financials.)");
			TableRow('ca_fin_loans_payment', 2, "C", "(See financials.)");
		} elseif ($v['ca_fin_reporting'] == "B") {
			TableRow('ca_fin_loans_balance', 2, "C", "(Contact management.)");
			TableRow('ca_fin_loans_payment', 2, "C", "(See budget.)");
		} else {
			TableRow('ca_fin_loans_balance', 2, "R", '', 0, 'dol', 2);
			TableRow('ca_fin_loans_payment', 2, "R", '', 0, 'dol', 2);
		}
		TableRow('ca_fin_loans_reason', 2);
		TableRow('ca_fin_loans_from', 2);
		TableRow('ca_fin_loans_secured_by', 2);	
	}	
	$_SESSION['sn_subsection'] = '';
}

function CAManagement($rpt='')
{
	global $d, $v, $pdf;
	
	SubSection("Management");
	TableRow('ca_mgmt_type', 2, "C");

	if ($v['ca_mgmt_type'] != "S") {
		TableRow('cam_name', 2, "C");	
		$y1 = $v['cam_year_founded'];
		if (strlen($y1) > 0) {
			$y2 = date('Y', time());
			$txt = "" . ($y2 - $y1);
			TableRow('cam_year_founded', 2, "C", $txt, 0, 'txt', 0, "Years in business:");
		}
	}
	
	TableRow('manager_name', 2, "C");
	if ($v['ca_manager'] > 0) {
		TableRow('manager_phone', 3, "C");
//		TableRow('manager_email', 3, "C");
	}
	TableRow('ca_mgmt_site', 2, "C");
	if ($rpt == "Lender") {
		$txt = $v['ca_mgmt_terminate_months'];
		if (!$txt > '') $txt = "(No Data)";
		elseif ($txt == "1") $txt = "1 month";
		else $txt .= " months";
		TableRow('ca_mgmt_terminate_months', 2, "C", $txt); 	// This is a text field.
	}
	
	$_SESSION['sn_subsection'] = '';
}

function CANonResidential()
{

// function TableRow($fld="", $tabs=1, $algn="C", $vlu="", $wdth=425, $typ="txt", $dec=2, $titl="")

	global $d, $v, $pdf;
	$plnd = $v['ca_units_planned_non'];
	$cptd = $v['ca_units_completed_non'];
	
	SubSection("Non-Residential/Commercial Use");
	if ($cptd == $plnd) {
		TableRow('ca_units_planned_non', 2, "C", $plnd, 425, "num", 0, 
			"Number of non-residential/commercial units:");
	} else { 
		TableRow('ca_units_planned_non', 2, "C");
		TableRow('ca_units_completed_non', 2, "C");
	}
	if ($cptd > 0) {
		$non_res_uses = $v['ca_non_residential_uses'];
		$a = explode("|", $non_res_uses);
		$txt = '';
		if (count($a) > 0) {
			$txt = '';
			foreach($a as $val) {
				if ($val > "") $txt .= ", " . $val;
			}
			$txt = substr($txt, 2);
			$v['non_residential_uses_txt'] = $txt;
			$d['non_residential_uses_txt'] = "Non-Residential Uses";
			TableRow('non_residential_uses_txt', 2, "C");
		}
	}
		
	TableRow('ca_units_pct_non_residential', 2, "C", 
		number_format($v['ca_units_pct_non_residential'], 2) . "%", 425, "txt", 2,
		"Percentage of square footage used for non-residential purposes:");

	$_SESSION['sn_subsection'] = '';
}


function CANotes()
{
	global $d, $v, $pdf;
	SubSection("Notes about this Association");
	$txt = $v['ca_notes'];
	$cnt = substr_count($txt, "\n");
	TestNewPage($cnt);
	tab(2);
	$pdf->MultiCell(0, 10, $txt, 0, "L");
	$_SESSION['sn_subsection'] = '';
}

function CAOccupancy($rpt='')
{
	global $d, $v, $pdf;
	
	// Special for HMC/PMC
	if ($v['ord_cam'] == 8 || $v['ord_cam'] == 495) {
		// don't print occupancy or declarant owned. Print "planned" as "total".
		SubSection("Homes/Units", 85);
		$d['ca_units_planned'] = "Total homes/units:";
		TableRow('ca_units_planned', 2, "C", number_format($v['ca_units_planned'], 0));
		$pdf->Ln(4);
		tab(2);
		$pdf->Cell(0, 9, "Contact management if more information is needed.", 0, 1);
		$_SESSION['sn_subsection'] = '';
		return;
	}	
	
	if ($rpt == "Lender") {
		SubSection("Ownership & Occupancy", 85);
		TableRow('ca_units_primary', 2, "C", '', 0, 'num', 0);
		TableRow('ca_units_secondary', 2, "C", '', 0, 'num', 0);
		TableRow('ca_units_investor', 2, "C", '', 0, 'num', 0);
		TableRow('ca_units_owner_occupancy', 2, "C", number_format($v['ca_units_owner_occupancy'], 2) . "%");
		TableRow('ca_units_declarant', 2, "C", '', 0, 'num', 0);
		TableRow('ca_units_10_percent', 2);
		$txt = $v['ca_units_10_percent_text'];
		if ($txt > "" && $txt != "(n/a)") {
			tab(3);
			$pdf->MultiCell(0, 10, $txt, 0, "L");
		}
		
	} else {
		SubSection("Owner Occupancy", 45);
		// Special for CWD
		if ($v['ca_id'] == 1344) {
			$pdf->SetTextColor(255,0,0);
			$pdf->SetFont('','BI');
			$txt = "**Due to the resort and daily rental nature of the community, the Association does" 
				. chr(10) . "not have information regarding the number of owner occupied units.**";
			tab(2);
			$pdf->MultiCell(0, 10, $txt, 0, "C");
			$pdf->Ln(3);
			$pdf->SetTextColor(0,0,0);
			$pdf->SetFont('');
			$txt = "(Ukn)";
		} else {
			$txt = number_format($v['ca_units_owner_occupancy'], 2) . "%";
		}
		
		TableRow('ca_units_owner_occupancy', 2, "C", $txt);
		TableRow('ca_units_planned', 2, "C", number_format($v['ca_units_planned'], 0));
		TableRow('ca_units_declarant', 2, "C", number_format($v['ca_units_declarant'], 0));
	}
	$_SESSION['sn_subsection'] = '';
}

function CAOwnership()
{
	global $d, $v, $pdf;
	
// Special for HMC/PMC
	if ($v['ord_cam'] == 8 || $v['ord_cam'] == 495) return;
	
	SubSection("Ownership", 75);
	TableRow('ca_units_10_percent', 2);
	if ($v['ca_units_10_percent'] == "Y") {
		$pdf->Ln(2);
		tab(2);
		$pdf->MultiCell(0,11,$v['ca_units_10_percent_text'],0,"L");
	}
}

function CAPhasing()
{
	global $d, $v, $pdf;
	SubSection("Phasing", 75);

	$val = $v['ca_const_phasing_legal'];
	if (strlen($val) > 0) {
		TableRow('ca_const_phasing_legal', 2);
		$pdf->Ln(2);
	}
	if ($val == 'N') {
		// don't print any more
	} else {
		$pt = $v['ca_const_phasing_type'];
		switch($pt) {
			case "C":	$txt = "Contact developer for all phasing information:";			
						break; 
			case "N":	$txt = "This project is not subject to phasing or annexation.";
						break;
			case "Y":	$txt = "This project is subject to phasing or annexation.";						
						break;
			default:	$txt = "(No Data)";													
						break;
		}
		tab(2);
		$pdf->Cell(0, 9, $txt, 0, 1);
		
		if ($pt == "Y") {
			$pdf->Ln(4);
			TableRow('ca_const_phasing_num', 3);
			TableRow('ca_const_phasing_cmpltd', 3);
			if (is_numeric($v['ca_const_phasing_num']) && is_numeric($v['ca_const_phasing_cmpltd'])) {
				$tst = $v['ca_const_phasing_num'] - $v['ca_const_phasing_cmpltd'];
				if ($tst > 0) { 
					$pdf->Ln(2);
					$v['ca_const_phasing_remaining'] = $tst;
					$d['ca_const_phasing_remaining'] = "Future/incomplete phases:";
					TableRow('ca_const_phasing_remaining', 3);
				}
			}
		}
		
		if ($pt == "Y") {
			$pdf->Ln(2);
			tab(2);
			$txt = "Notes regarding phasing:";
			$pdf->Cell(0, 9, $txt, 0, 1);
		}
		if ($pt == "C") {
			$pdf->Ln(2);
			if (strlen($v['ca_const_developer_name']) > 0)	TableRow('ca_const_developer_name', 3);
			if (strlen($v['ca_const_developer_phone']) > 0)	TableRow('ca_const_developer_phone', 3);
			if (strlen($v['ca_const_developer_email']) > 0)	TableRow('ca_const_developer_email', 3);
		}
	} // end of legally phased
	$_SESSION['sn_subsection'] = '';
}

function CARelationships()
{
	global $d, $v, $pdf;
	$addl = $v['ca_addl_assn'] == "Y";
	$txt = '';
	SubSection("Other Memberships");
	tab(2);
	if ($v['ca_type'] == "L") {
		$pdf->Cell(128, 10, "This is a Landscape Maintenance Association ('LMA'). Membership in this association "
			. "is required by another Master or Sub-Association.", 0, 1);
		$_SESSION['sn_subsection'] = '';
		return;
	}
	if ($v['ca_relationship'] == "I") {
		if (!$addl) {
			$pdf->Cell(128, 10, "Members of this association are not required to be members of another association.", 0, 1);
			$_SESSION['sn_subsection'] = '';
			return;
		}
		$pdf->Cell(128, 10, "Members of this association are required to be a member of another association, "
			. $v['ca_addl_assn_name'] . ".", 0, 1);
		$_SESSION['sn_subsection'] = '';
		return;
	}
	if ($v['ca_relationship'] == "M") {
		$txt = "This is a Master association. Members of this association are required to be a member of one of its "
			. "sub-associations.";	
			$pdf->Cell(128, 10, $txt, 0, 1);
	}
	if ($v['ca_relationship'] == "S") {
		$txt = "Members of this association are required to be a member of it's master association, " 
			. $v['ca_master_name'] . ".";
		$pdf->Cell(128, 10, $txt, 0, 1);
	}
	if ($addl) {
		tab(2);
		$txt = "Members of this association are also required to be a member of " . $v['ca_addl_assn_name'] . ".";
		$pdf->Cell(128, 10, $txt, 0, 1);
	}
	$_SESSION['sn_subsection'] = '';
	return;
}

function CARenting()
{
	global $d, $v, $pdf;
	SubSection("Renting & Leasing", 75);
	if ($v['ca_type'] == "L") {
		tab(2);
		$pdf->Cell(128, 10, "Renting/Leasing does not apply to Landscape Maintenance Associations.",
			0, 1);
		$_SESSION['sn_subsection'] = '';
		return;
	}
	if ($v['ca_rental_prohibited'] == "Yes") {
		$pdf->SetFont('', 'B');
		tab(2);
		$pdf->Cell(128, 10, "This association prohibits any renting/leasing of homes/units.",
			0, 1);
		$pdf->SetFont('');
			
		if ($v['ca_rental_changes'] == 'Yes' || $v['ca_rental_changes'] == 'No') {
			TableRow('ca_rental_changes', 2);
			if ($data['ca_rental_changes'] == "Yes") {
				$txt = $v['ca_rental_notes'];
				$cnt = substr_count($txt, "\n");
				TestNewPage($cnt);
				if ($pdf->GetStringWidth($txt) < 325) {
					tab(2);
					$pdf->Cell(125, 10, " Renting/Leasing Notes:");
					$pdf->MultiCell(0, 10, $txt, 0, "L");
				} else {
					TableRow('ca_rental_notes', 2, "L", $txt, 0, 'txt', 0, "Renting/Leasing Notes:");
				}
			}
		} else {
			tab(2);
			$pdf->Cell(128, 10, "It is unknown if the association is considering changes to that policy.",
				0, 1);
		}	
		$_SESSION['sn_subsection'] = '';
		return;
	}
		
	TableRow('ca_rental_limited_num', 2);
	TableRow('ca_rental_limited_owner', 2);
	TableRow('ca_rental_changes', 2);
	$txt = $v['ca_rental_notes'];
	if (strlen($txt) > 0 && $txt != "(n/a)" && $txt != "(none)") {
		$cnt = substr_count($txt, "\n");
		TestNewPage($cnt);
		if ($pdf->GetStringWidth($txt) < 325) {
			tab(2);
			$pdf->Cell(125, 10, " Renting/Leasing Notes:");
			$pdf->MultiCell(0, 10, $txt, 0, "L");
		} else {
// function TableRow($fld="", $tabs=1, $algn="C", $vlu="", $wdth=425, $typ="txt", $dec=2, $titl="")
			TableRow('ca_rental_notes', 2, "L", $txt, 0, 'txt', 0, "Renting/Leasing Notes:");
		}
	}
	
	TableRow('ca_rental_services_provided', 2);
	TableRow('ca_rental_desk', 2);
	TableRow('ca_rental_daily', 2);
	TableRow('ca_rental_weekly', 2);
	TableRow('ca_rental_pool', 2);
	if ($v['ca_rental_pool'] != "N") {
		TableRow('ca_rental_pool_mandatory', 3);
		if ($v['ca_rental_pool_mandatory'] != "Y") {
			TableRow('ca_rental_pool_number', 3);
		}
	}

	$_SESSION['sn_subsection'] = '';
}

function CARules($rpt='')
{
	global $d, $v, $pdf;
	
	SubSection("Important Rules");
	TableRow('ca_rules_application', 2);
	
	TableRow('ca_rules_refusal', 2);
	if ($rpt != "CAInfo" && $rpt != "Occupancy") {
		if ($v['ca_rules_refusal'] == "Y") {
			TableRow('ord_refusal_exercised', 3);
		}
	}
	
	TableRow('ca_rules_changes_ext', 2);
	TableRow('ca_rules_changes_int', 2);
	TableRow('ca_rules_lien_asmts', 2);
	TableRow('ca_rules_foreclose', 2);
	$txt = $v['ca_rules_restrictions'];
	if (!$txt > '' || $txt == "(n/a)" || $txt == "(none)") {
		$v['ca_rules_restrictions'] = "(None listed. Refer to documents.)";
		TableRow('ca_rules_restrictions', 2, "C", $txt);
	} else {
		tab(2);
		$pdf->Cell(0, 10, $d['ca_rules_restrictions'], 0, 1);
		tab(3);
		$pdf->MultiCell(0, 10, $txt, 0, "L");
	}
//	TableRow('ca_rules_grievance_method', 2, "C");
	
	$_SESSION['sn_subsection'] = '';
}

function CASpecialAsmts($type='')
{
	global $d, $v, $pdf;

	SubSection("Special Assessments", 50);
	TableRow('ca_fin_special_date_last', 2);
	TableRow('ca_fin_special_now', 2);
	
	if ($v['ca_fin_special_now'] == "Y") {
		if ($type != "CAInfo") {
			$amt = $v['ca_fin_special_amt'];
			if (strlen($amt) == 0) {
				$amt = "(No Data)";
			} elseif (stripos($amt, "(") !== false || stripos($amt, "$") !== false) {
				// don't change
			} else {
				$amt = "$" . $amt;
			}
			TableRow('ca_fin_special_amt', 3, "C", $amt, 0, 'txt');
		}
		$txt = $v['ca_fin_special_reason'];
		if ($txt > '') {
			tab(3);
			$txt = "Purpose: " . $txt;
			$pdf->MultiCell(0, 9, $txt, 0, "L");
		}
		$pdf->Ln(2);
	}
	
	TableRow('ca_fin_special_planned', 2);
	if ($v['ca_fin_special_planned'] != "N") {
		$txt = $v['ca_fin_special_planned_text'];
		if ($txt > '') {
			tab(3);
			$pdf->MultiCell(0, 9, $txt, 0, "L");
		}
	}
	$_SESSION['sn_subsection'] = '';
}

function CASecurity()
{
	global $d, $v, $pdf;
	SubSection("Security & Access");
	$txt = str_replace('|', ', ', $v['ca_facilities_security']);
	if (strlen($txt) > 30) {
		tab(2);
		$pdf->Cell(0, 9, $d['ca_facilities_security'], 0, 1);
		tab(3);
		$pdf->Cell(0, 9, $txt, 0, 1);
	} else {
		TableRow('ca_facilities_security', 2, $txt); 
	}
	
	$_SESSION['sn_subsection'] = '';
}

function PrepCount($val='', $typ='', $use="M")
{
	// $val is the value from the field.
	// $typ = "R" for Residential, "N" for non, "T"/blank for total;
	// $use = "M" for Mixed, "R" for Residential, "N" for non, "U" for unknown.
	if (!$typ > '') $typ = "T";
	
	if (!$val > '') {
		if (($typ == "R" && $use == "N") || ($typ == "N" && $use == "R")) return "--";
		else return "0"; 
	}
	if (!is_numeric($val)) return '';
	if ($val == 0) {
		if (($typ == "R" && $use == "N") || ($typ == "N" && $use == "R")) return "--";
		else return "0"; 
	}
	return number_format($val);
}

function CAUnits($rpt)
{
	global $d, $v, $pdf;
	SubSection("Homes/Units", 270);
	// Special for CWD
	if ($v['ca_id'] == 1344) {
		$pdf->Ln(2);
		$pdf->SetTextColor(255,0,0);
		$pdf->SetFont('','BI');
		$txt = "**Due to the resort and daily rental nature of the community, the Association does" 
			. chr(10) . "not have information regarding the number of owner occupied units.**";
		tab(2);
		$pdf->MultiCell(0, 10, $txt, 0, "C");
		$pdf->Ln(4);
		$pdf->SetTextColor(0,0,0);
		$pdf->SetFont('');
	}
	$use = $v['ca_specific_uses'];
	$pdf->Ln(2);
	tab(2);
	$pdf->SetFont('', 'B', 8);
	$pdf->Cell(275,10, "Description", 'B');
	$pdf->Cell(75,10, "Residential", 'B', 0, "C");
	$pdf->Cell(75,10, "Non-Residential", 'B', 0, "C");
	$pdf->Cell(75,10, "Total", 'B', 1, "C");
	$pdf->SetFont('', '', 8);
	$pdf->Ln(2);
	
	// Special for HMC and PMC
	if ($v['ord_cam'] == 8 || $v['ord_cam'] == 495) {
		// only print units planned as total units
		tab(2);
		$pdf->Cell(250,10, "Total Homes/Units");
		$pdf->Cell(75,10, PrepCount($v['ca_units_planned_res'], "R", $use), '', 0, "R");
		$pdf->Cell(75,10, PrepCount($v['ca_units_planned_non'], "N", $use), '', 0, "R");
		$pdf->SetFont('', 'B', 8);	
		$pdf->Cell(75,10, number_format($v['ca_units_planned']), '', 1, "R");
		$pdf->SetFont('', '', 8);
		$pdf->Ln(6);
		tab(2);
		$pdf->Cell(0, 9, "Contact management if more information is needed.", 0, 1);
		
	} else {
	// All except HMC/PMC.
		tab(2);
		$pdf->Cell(250,10, "Homes/Units Planned");
		$pdf->Cell(75,10, PrepCount($v['ca_units_planned_res'], "R", $use), '', 0, "R");
		$pdf->Cell(75,10, PrepCount($v['ca_units_planned_non'], "N", $use), '', 0, "R");
		$pdf->SetFont('', 'B', 8);	
		$pdf->Cell(75,10, number_format($v['ca_units_planned']), '', 1, "R");
		$pdf->SetFont('', '', 8);
	
		if ($rpt == "CAInfo") {
			$pdf->Ln(5);
			tab(2);
			$pdf->Cell(400,10, $d['ca_units_10_percent']);
			$txt = $v['ca_units_10_percent'];
			if ($txt == "Y") $txt = "Yes";
			elseif ($txt == "N") $txt = "No";
			elseif ($txt == "A") $txt = "(n/a)";
			else $txt = "(ukn)";
			$pdf->Cell(75, 10, $txt, '', 1, "R");
			return;
		}
		
		tab(2);
		$pdf->Cell(250,10, "Homes/Units Not Yet Completed");
		$res = $v['ca_units_planned_res'] - $v['ca_units_completed_res'];
		$non = $v['ca_units_planned_non'] - $v['ca_units_completed_non'];
		$tot = $v['ca_units_planned'] - $v['ca_units_completed'];
		$pdf->Cell(75,10, PrepCount($res, "R", $use), '', 0, "R");
		$pdf->Cell(75,10, PrepCount($non, "N", $use), '', 0, "R");
		$pdf->SetFont('', 'B', 8);	
		$pdf->Cell(75,10, number_format($tot), '', 1, "R");
		$pdf->SetFont('', '', 8);
	
		tab(2);
		$pdf->Cell(250,10, "Homes/Units Completed");
		$pdf->Cell(75,10, PrepCount($v['ca_units_completed_res'], "R", $use), '', 0, "R");
		$pdf->Cell(75,10, PrepCount($v['ca_units_completed_non'], "N", $use), '', 0, "R");
		$pdf->SetFont('', 'B', 8);	
		$pdf->Cell(75,10, number_format($v['ca_units_completed']), '', 1, "R");
		$pdf->SetFont('', '', 8);

		$pdf->Ln(6);
		tab(2);
		$pdf->SetFont('', 'B', 8);	
		$pdf->Cell(0, 10, "Ownership of the Completed Homes/Units:", "", 1);
	//	$pdf->Ln(2);
		
		tab(3);
		$pdf->SetFont('', '', 8);	
		$pdf->Cell(235,10, "Still Owned by Declarant");
		$pdf->Cell(75,10, PrepCount($v['ca_units_declarant_res'], "R", $use), '', 0, "R");
		$pdf->Cell(75,10, PrepCount($v['ca_units_declarant_non'], "N", $use), '', 0, "R");
		$pdf->SetFont('', 'B', 8);	
		$pdf->Cell(75,10, number_format($v['ca_units_declarant']), '', 1, "R");
		$pdf->SetFont('', '', 8);
	
		
		tab(3);	
		$pdf->Cell(235,10, "Coveyed to Owner");
		$pdf->Cell(75,10, PrepCount($v['ca_units_conveyed_res'], "R", $use), '', 0, "R");
		$pdf->Cell(75,10, PrepCount($v['ca_units_conveyed_non'], "N", $use), '', 0, "R");
		$pdf->SetFont('', 'B', 8);	
		$pdf->Cell(75,10, number_format($v['ca_units_conveyed']), '', 1, "R");
		$pdf->SetFont('', '', 8);
		
	/*	
		if ($v['ca_units_planned'] > 0 && is_numeric($v['ca_units_completed'])) {
			$tot = (round($v['ca_units_completed'] / $v['ca_units_planned'], 3, PHP_ROUND_HALF_UP)) * 100;
			if ($tot == 100) $txt = "All";
			else $txt = number_format($tot, 1) . "%";
			$txt .= " of the planned homes/units have been completed.";
			$pdf->SetFont('', 'B', 8);
			tab(2);
			$pdf->Cell(0,10, $txt, 0, 1);	
			$pdf->SetFont('', '', 8);
		}
		if ($v['ca_units_completed'] > 0 && is_numeric($v['ca_units_conveyed'])) {
			$tot = (round($v['ca_units_conveyed'] / $v['ca_units_completed'], 3, PHP_ROUND_HALF_UP)) * 100;
			if ($tot == 100) $txt = "All";
			else $txt = number_format($tot, 1) . "%";
			$txt .= " of the completed homes/units have been conveyed to an owner.";
			$pdf->SetFont('', 'B', 8);
			tab(2);
			$pdf->Cell(0,10, $txt, 0, 1);	
			$pdf->SetFont('', '', 8);
		}
	*/
	
		$pdf->Ln(6);
		tab(2);
		$pdf->SetFont('', 'B', 8);	
		$pdf->Cell(0, 10, "Of the Conveyed Homes/Units:", "", 1);
		
		$pdf->Ln(1);
		tab(3);	
		$pdf->Cell(235, 10, "Occupied by the Owner");
	
		// Special for CWD
		if ($v['ca_id'] == 1344) {
			$pdf->Cell(75, 10, "ukn", "R", 0, "R");
			$pdf->Cell(75, 10, "n/a", '', 0, "R");
			$pdf->Cell(75, 10, "ukn", '', 1, "R");
		} else {
			$pdf->Cell(75, 10, PrepCount($v['ca_units_owner_res'], "R", $use), '', 0, "R");
			$pdf->Cell(75, 10, PrepCount($v['ca_units_owner_non'], "N", $use), '', 0, "R");
			$pdf->Cell(75, 10, number_format($v['ca_units_owner']), '', 1, "R");
		}
		$pdf->SetFont('', '', 8);
		
		tab(4);	
		$pdf->Cell(220,10, "As primary residence");
		// Special for CWD
		if ($v['ca_id'] == 1344) {
			$pdf->Cell(75, 10, "ukn", '', 0, "R");
			$pdf->Cell(75, 10, 'n/a', '', 0, "R");
			$pdf->Cell(75, 10, 'ukn', '', 1, "R");
		} else {
			$pdf->Cell(75, 10, PrepCount($v['ca_units_primary'], "R", $use), '', 0, "R");
			$pdf->Cell(75, 10, 'n/a', '', 0, "R");
			$pdf->Cell(75, 10, number_format($v['ca_units_primary']), '', 1, "R");
		}
		tab(4);	
		$pdf->Cell(220,10, "As second home");
		// Special for CWD
		if ($v['ca_id'] == 1344) {
			$pdf->Cell(75, 10, "ukn", '', 0, "R");
			$pdf->Cell(75, 10, 'n/a', '', 0, "R");
			$pdf->Cell(75, 10, 'ukn', '', 1, "R");
		} else {
			$pdf->Cell(75,10, PrepCount($v['ca_units_secondary'], "R", $use), '', 0, "R");
			$pdf->Cell(75,10, 'n/a', '', 0, "R");
			$pdf->Cell(75, 10, number_format($v['ca_units_secondary']), '', 1, "R");
		}
		$pdf->Ln(3);
	
		tab(3);	
		$pdf->SetFont('', 'B', 8);	
		$pdf->Cell(235, 10, "Not Occupied by the Owner   (Investor Homes/Units)", 0);
		// Special for CWD
		if ($v['ca_id'] == 1344) {
			$pdf->Cell(75, 10, "ukn", '', 0, "R");
			$pdf->Cell(75, 10, 'n/a', '', 0, "R");
			$pdf->Cell(75, 10, 'ukn', '', 1, "R");
		} else {
			$pdf->Cell(75, 10, PrepCount($v['ca_units_investor_res'], "R", $use), '', 0, "R");
			$pdf->Cell(75, 10, PrepCount($v['ca_units_investor_non'], "N", $use), '', 0, "R");
			$pdf->Cell(75, 10, number_format($v['ca_units_investor']), '', 1, "R");
		}
		$pdf->SetFont('', '', 8);
		
		tab(4);	
		$pdf->Cell(220,10, "Rented/Leased by Owner");
		// Special for CWD
		if ($v['ca_id'] == 1344) {
			$pdf->Cell(75, 10, "ukn", '', 0, "R");
			$pdf->Cell(75, 10, 'n/a', '', 0, "R");
			$pdf->Cell(75, 10, 'ukn', '', 1, "R");
		} else {
			$pdf->Cell(75,10, PrepCount($v['ca_units_owner_rented_res'], "R", $use), '', 0, "R");
			$pdf->Cell(75,10, PrepCount($v['ca_units_owner_rented_non'], "N", $use), '', 0, "R");
			$pdf->Cell(75, 10, number_format($v['ca_units_owner_rented']), '', 1, "R");
		}
		tab(4);	
		$pdf->Cell(220,10, "REO/Bank owned");
		$pdf->Cell(75,10, PrepCount($v['ca_units_reo_res'], "R", $use), '', 0, "R");
		$pdf->Cell(75,10, PrepCount($v['ca_units_reo_non'], "N", $use), '', 0, "R");
		$pdf->Cell(75, 10, number_format($v['ca_units_reo']), '', 1, "R");
		
		tab(4);	
		$pdf->Cell(220,10, "Owned by a non-profit or governmental agency");
		$pdf->Cell(75,10, PrepCount($v['ca_units_nonprofit_res'], "R", $use), '', 0, "R");
		$pdf->Cell(75,10, PrepCount($v['ca_units_nonprofit_non'], "N", $use), '', 0, "R");
		$pdf->Cell(75, 10, number_format($v['ca_units_nonprofit']), '', 1, "R");
		
		tab(4);	
		$pdf->Cell(220,10, "Declarant owned but previously or now occupied");
		$pdf->Cell(75,10, PrepCount($v['ca_units_declarant_rented_res'], "R", $use), '', 0, "R");
		$pdf->Cell(75, 10, PrepCount($v['ca_units_declarant_rented_non'], "N", $use), '', 0, "R");
		$pdf->Cell(75, 10, number_format($v['ca_units_declarant_rented']), '', 1, "R");
		
		$pdf->Ln(3);
		
		tab(3);
		$pdf->SetFont('', 'B', 8);	
		$pdf->Cell(235, 10, "Other Information", 0, 1);
		$pdf->SetFont('', '', 8);
		tab(4);	
		$pdf->Cell(220, 10, "Conveyed but vacant");
		$pdf->Cell(75, 10, PrepCount($v['ca_units_vacant'], "R", $use), '', 0, "R");
		if ($v['ca_specific_uses'] == "R") $txt = "--";
		else $txt = "(no data)";
		$pdf->Cell(75, 10, $txt, '', 0, "R");
		$pdf->Cell(75, 10, number_format($v['ca_units_vacant']), '', 1, "R");
		tab(4);	
		$pdf->Cell(220, 10, "Affordable housing");
		$pdf->Cell(75, 10, PrepCount($v['ca_units_affordable'], "R", $use), '', 0, "R");
		$pdf->Cell(75, 10, "n/a", '', 0, "R");
		$pdf->Cell(75, 10, number_format($v['ca_units_affordable']), '', 1, "R");
		tab(4);	
		$pdf->Cell(220, 10, "Rent stabilized");
		$pdf->Cell(75, 10, PrepCount($v['ca_units_stabilized'], "R", $use), '', 0, "R");
		$pdf->Cell(75, 10, "n/a", '', 0, "R");
		$pdf->Cell(75, 10, number_format($v['ca_units_stabilized']), '', 1, "R");
	
		$pdf->Ln(6);
		
		// Special for CWD
		if ($v['ca_id'] == 1344) {
			$txt = "(ukn)";
		} elseif ($use == "N") {
			$txt = "(n/a)";
		} else {
			$x = $v['ca_units_owner_occupancy'];
			if (strlen($x) == 0)		$txt = "(No Data)";
			elseif (!is_numeric($x))	$txt = "ERROR!";
			else						$txt = number_format($x, 2) . "%";
		}
		TableRow('ca_units_owner_occupancy', 2, "C", $txt);
			
		if ($use == "R") {
			$txt = "(n/a)";
		} else {
			$x = $v['ca_units_pct_non_residential'];
			if (strlen($x) == 0)		$txt = "(No Data)";
			elseif ($v['ca_units_planned_non'] > 0 && $x == 0) $txt = "(No Data)";
			elseif (!is_numeric($x))	$txt = "ERROR!";
			else						$txt = number_format($x, 2) . "%";
		}
		TableRow('ca_units_pct_non_residential', 2, "C", $txt);
		TableRow('ca_units_10_percent', 2);
		if ($v['ca_units_10_percent'] == "Y") {
			tab(3);
			$pdf->MultiCell(0, 10, "List of multiple owners: " . $v['ca_units_10_percent_text'], 0, "L");
			$pdf->Ln(1);
		}
	} // end of not HMC or PMC
		
	$pdf->Ln(2);
	$_SESSION['sn_subsection'] = '';	
}

function CAUtilities($rpt='')
{
	global $d, $v, $pdf;
	SubSection("Utilities", 100);
	$txt = str_replace("|", ", ", $v['ca_utilities_included']);
	if (!$txt > '') $txt = "(None)";

	if (strlen($v['ca_utilities_included']) > 50) {
		tab(2);
		$pdf->Cell(0, 10, $d['ca_utilities_included'], 0, 1);
		tab(3);
		$pdf->MultiCell(0, 10, $txt, 0, "L");
		$pdf->ln(1);
	} else {
		TableRow('ca_utilities_included', 2, "C", $txt);
	}
	
	if ($rpt != "Escrow") {
		TableRow('ca_utilities_gas', 2);
		TableRow('ca_utilities_electricity', 2);
		TableRow('ca_utilities_water', 2);
	}
	
	$_SESSION['sn_subsection'] = '';
}

function ClosingNotes()
{
	
	global $d, $v, $pdf;
	
	if ($v['ord_show_closing_msg'] == "N") return;
	
	if ($v['ord_cam'] == 12 || $v['ord_closing_msg'] > '') {
	
		$x = strlen($v['ord_closing_msg']) / 50 * 10;
		if ($v['cam_id'] == 12) $x = $x + 35;
	
		SubSection("Closing Notes", $x);
		
		if ($v['ord_closing_msg'] > '') {
			tab(2);
			$txt = $v['ord_closing_msg'];
			$pdf->MultiCell(0, 9, $txt, 0, "L");
			$pdf->Ln(5);
		}
		
		if ($v['cam_id'] == 12) {
			tab(2);
			$txt = "PLEASE PROVIDE WELCOME LETTER TO THE BUYER AT CLOSING.";
			$pdf->Cell(0, 9, $txt, 0, 1);
			$pdf->Ln(5);
			
			tab(2);
			$txt = "THE CURRENT ACCOUNT BALANCE AND PAYOFF INFO IS HEREBY PROVIDED ON THE UNDERSTANDING AND EXPRESS AGREEMENT THAT IT IS BASED UPON CURRENT INFO IN THE DATA BASE OF CMI. THEREFORE, CMI AND THE HOA MAKES RELIANCES UPON THE FACT THAT ALL PAYMENTS WHICH HAVE BEEN RECEIVED AND CREDITED TO THE ACCOUNT ARE HONORED BY THE BANK OR OTHER FINANCIAL INSTITUTION; NEITHER CMI NOR THE HOA ARE REPONSIBLE IF A PAYMENT IS REVERSED AFTER CLOSING.";
			$pdf->SetFont('Arial', "B", 8);
			$pdf->MultiCell(0, 9, $txt, 0, "L");
			$pdf->Ln(5);
			$txt = "If the seller is making automatic payments, it is the seller's responsibility to stop those payments when the home is sold to prevent future payments. If a payment needs to be refunded, a refund fee may apply.";
			tab(2);
			$pdf->MultiCell(0, 9, $txt, 0, "L");
			$pdf->Ln(5);
			
			$pdf->SetFont('Arial', '', 8);
		}
 	}
}

function Disclaimer($rpt='')
{
	global $d, $v, $pdf;
	
	NewSection("Important Notices", 175);
	$bals = $v['ord_owner_balances'];
	$info = $v['ord_closing_info'];

	if ($rpt == "Disclosure") {
		tab();
		$txt = "Copies of Declaration and Documents:";
		$pdf->SetFont('', "B");
		$pdf->Cell(0, 9, $txt, 0, 1, "L", false);
		tab(2);
		if ($v['ca_state'] == "WA") {
			$txt = "RCW 64.34.425(q) requires the selling owner to provide a copy of the Declaration, Bylaws and Rules and other documents to a purchaser.";
		} else {
			$txt = "A selling owner is required by law upon request to provide a copy of the Declaration, Bylaws and Rules to the buyer.";
		}
		$pdf->SetFont('');
		$pdf->MultiCell(0, 9, $txt, 0, "L");
		$pdf->Ln(5);
		
		tab();
		$txt = "Notice to Buyer:";

		$pdf->SetFont('', "B");
		$pdf->Cell(0, 9, $txt, 0, 1);
		tab(2);

// SPECIAL FOR CMI WA CONDOS		
		if ($v['ca_cam'] == 12 && $v['ca_state'] == "WA" && $v['ca_type'] == "C") {
			$txt = "It is the responsibility of the purchaser before acquiring title to read the information in this Resale Report and all attachments including the Association's Declaration, Bylaws, Rules and all Restrictions. The Association and the management company are not parties to the transaction that prompted this Report.  The Association and management company are providing the information contained in this Report as required by statute.  The Association believes the information contained in this Report is accurate.";
		} else {
			$txt = "Before acquiring title, the buyer should read the information in this "
			. $v['prod_display_name'] . " and all attachments, as well as the Association's Declaration, Bylaws, Rules and all Restrictions. The Association and the management company are not parties to the above-referenced transaction and are providing the information contained in this Report in response to a specific request. The Association believes the information contained in this Report is accurate.";
		}

		$pdf->SetFont('');
		$pdf->MultiCell(0, 9, $txt, 0, "L");
		$pdf->Ln(2);

// SPECIAL FOR CMI WA CONDOS		
		if ($v['ca_cam'] == 12 && $v['ca_state'] == "WA" && $v['ca_type'] == "C") {
			$txt = "Information regarding deed restriction compliance for the home/unit may vary from day-to-day.  Compliance may be based on brief inspections occurring many days apart.  ";
		} else {		
			$txt = "Information regarding deed restriction compliance may vary from day-to-day and may be based on a cursory visual observation from a distance at regularly scheduled intervals, which may be as much as 30 days apart.  ";
		}
		
		if ($v['ord_inspect'] == "Y" || $v['ord_inspect'] == "I") {
			if (GoodDate($v['insp_done_date'])) {
				$txt .= "An on-site inspection was performed in the preparation of this Report.  ";
				if ($v['insp_report'] == "Y") {
					$txt .= "The Inspection Report is included in the available documents and should be reviewed.";
				} else {
					$txt .= "Any violations found are indicated above.";
				}
			} else {
				$txt .= "An onsite inspection has been requested but has not yet been completed.  Accordingly, a violation may exist at the premises in question of which the Owners' Association is not aware.  Contact management for further information regarding that inspection.";
			}
		} else {
			$txt .= "An onsite inspection was not conducted for this Report. Accordingly, a violation may exist at the premises in question of which the Owners' Association is not aware.";
		}
		tab(2);
		$pdf->MultiCell(0, 9, $txt, 0, "L");
		$pdf->Ln(2);

// SPECIAL FOR CMI WA CONDOS		
		if ($v['ca_cam'] == 12 && $v['ca_state'] == "WA" && $v['ca_type'] == "C") {
			$txt = "The Association's governing documents and other documents are not modified or amended in any way by this Report.";
		} else {		
			$txt = "The Association's dedicatory instruments, which may include Declaration of Covenants, Conditions and Restrictions (Deed Restrictions), Articles of Incorporation, By-Laws, Architectural Control Guidelines and Rules and Regulations which are the Association's operative documents, are available.  This Report should not be construed, under any circumstances, to affect these documents in any respect.";
		}
		tab(2);
		$pdf->MultiCell(0, 9, $txt, 0, "L");
		$pdf->Ln(5);
	}
	
	if ($bals == "Y" or $bals == "P") {
		TestNewPage();
		tab();
		$txt = "Balances:";
		$pdf->SetFont('','B');
		$pdf->Cell(0, 9, $txt, 0, 1);
		tab(2);
		$txt = "Balances shown may not reflect the next period due.";
		$pdf->SetFont('');
		$pdf->MultiCell(0, 9, $txt, 0, "L");
		$pdf->Ln(5);
	}
	
	if ($info == "Y" && $rpt != "Occupancy") {
		if (!$v['ord_buyer_name'] > '' || !$v['ord_buyer_addr'] > '' || !$v['ord_buyer_csz'] > '') {
			TestNewPage();
			$pdf->SetFont('', "B");
			tab();
			$pdf->Cell(0, 9, "Buyer Notification:", 0, 1);
			tab(2);
			$pdf->SetFont('');
			$txt = "After closing, buyer must notify the Association of the buyer's name(s) and mailing address.";
			$pdf->Cell(0, 9, $txt, 0, 1);
			$pdf->Ln(5);		
		}
	}
	
	TestNewPage();
	$txt = "Valid Information:";
	tab();

	$pdf->SetFont('', "B");
	$pdf->Cell(0, 9, $txt, 0, 1);
	
	// New field added 2013-07-30.  This initializes in case it's not there.
	if (!isset($v['prod_valid_info_text']) || !$v['prod_valid_info_text'] > '') 
		$v['prod_valid_info_text'] = $v['cam_valid_info_text'];
	
	$txt = "The information in this report is valid only for the date and time shown below.  ";
	
	if ($rpt != "CAInfo" && $rpt != "Occupancy") {
		// Don't print this message for CWD Disclosure reports.
		if ($v['ord_cam'] != 6 && $rpt != "Disclosure") {
			$txt .= "It may be used " . $v['prod_valid_info_text'] . ".";
			if ($v['ord_closing_info'] == "Y") {
				$txt .= "  If closing does not occur before that time, a new report must be obtained.";
			}
		}
	}
	tab(2);
	$pdf->SetFont('');
	$pdf->MultiCell(0, 9, $txt, 0, "L");
	$pdf->Ln(5);
	
	TestNewPage();
	if ($v['ord_ship_method'] == "Email" && $v['prod_download_days'] > 0) {
		$txt = "Access Time:";
		$pdf->SetFont('', "B");
		tab();
		$pdf->Cell(0, 9, $txt, 0, 1);
		
		$txt = "This report may be downloaded for " . $v['prod_download_days'] . " days after it was";
		if ($v['prod_download_base'] == "F") $txt .= " first";
		$txt .= " issued.";
		tab(2);
		$pdf->SetFont('');
		$pdf->Cell(0, 9, $txt, 0, 1);
		$pdf->Ln(5);
	}
	
	$pdf->SetFont('');
	TestNewPage();
	$payee = $v['ord_admin_xfer_payee'];
	if (!$payee > '' || $payee == "(n/a)") $payee = $v['cam_name'];
	
// SPECIAL FOR CMI WA CONDOS		
	if ($v['ca_cam'] == 12 && $v['ca_state'] == "WA" && $v['ca_type'] == "C") {
		$txt = "The Association(s) and Community Management, Inc. are not and shall not in any manner be considered an insurer or guarantor of security either within the Association(s) or within the home/unit that is the subject of this Report or any of the other homes in the Association.";
	} else {
		$txt = "THE ASSOCIATION(S) AND " . strtoupper($payee)
		 . " ARE NOT AND SHALL NOT IN ANY WAY BE CONSIDERED AN INSURER OR GUARANTOR OF SECURITY WITHIN THE ASSOCIATION(S) OR THE PROPERTY OF THE OWNER(S).";
	}
	$pdf->SetFont('', "B");
	tab();
	$pdf->MultiCell(0, 9, $txt, 0, "L");
	$pdf->SetFont('');

	$_SESSION['sn_section'] = '';
}

function DisclosureSummary()
{
	global $d, $v, $pdf;
	
	$pdf->SetFont('Arial', 'B', 16);
	$pdf->Ln(14);
	$pdf->Cell(0, 18, "Disclosure Report Summary", 0, 1, "C");
	$pdf->Ln(14);
	
	$pdf->SetFont('', 'B', 12);
	$pdf->Cell(0, 16, "Business Services", 0, 1);
	tab(2);
	$pdf->SetFont('');
	$pdf->Cell(400, 12, "Monies owed by Current Homeowner");
	$pdf->Cell(0, 12, "$" . number_format($v['ord_due_from_seller'], 2), 0, 1, "R");
	tab(2);
	$pdf->Cell(400, 14, "Monies owed by New Homeowner", 0, 0);
	$pdf->Cell(0, 14, "$" . number_format($v['ord_due_from_buyer'], 2), 0, 1, "R");
	
	// X = Left-Right, Y = Top-Bottom
	// $pdf->Line(x1, y1, x2, y2);
	
	$pdf->Line(520, $pdf->GetY(), 580, $pdf->GetY());
	
	$pdf->Ln(2);
	tab(2);
	$pdf->SetFont('', 'B');
	$pdf->Cell(400, 14, "Total monies owed to Association", 0, 0);
	$pdf->Cell(0, 14, "$" . number_format($v['ord_due_from_seller'] + $v['ord_due_from_buyer'], 2), 0, 1, "R");
	$pdf->Ln(2);
	tab(3);
	$pdf->SetFont('', '', '11');
	$txt = "Make check payable to: " . $v['ca_name'];
	$pdf->Cell(0, 12, $txt, 0, 1);
	$pdf->Ln(10);
	
	tab(2);
	$pdf->SetFont('', '', '12');
	$pdf->Cell(400, 14, "Administrative fee for changing records");
	$pdf->Cell(0, 14, "$" . number_format($v['ord_admin_xfer_amt'], 2), 0, 1, "R");
	
	if (OnlinePayment($v['ord_payment_method']) && $v['ord_cc_hold'] > '' 
			&& !$v['ord_cc_charge'] > '' &&	$v['ord_cc_refund'] == '') {
		// funds were "held" but have not been captured.  Print only the transfer fee.
		$tot = $v['ord_admin_xfer_amt'];
	} else {
		if ($v['ord_fee_balance_due'] >= 0) {
			tab(2);
			$pdf->Cell(400, 14, "Unpaid report charges", 0, 0);
			$pdf->Cell(0, 14, "$" . number_format($v['ord_fee_balance_due'], 2), 0, 1, "R");
		} else {
			// overpayment
			if (!OnlinePayment($v['ord_payment_method']) || $v['ord_cc_charge'] > '') {
				tab(2);
				$pdf->Cell(400, 14, "Overpayment for report", 0, 0);
				$pdf->Cell(0, 14, "$" . number_format($v['ord_fee_balance_due'], 2), 0, 1, "R");
			}
		}
		$tot = $v['ord_admin_xfer_amt'] + $v['ord_fee_balance_due'];
	}
	
	$pdf->Line(520, $pdf->GetY(), 580, $pdf->GetY());
	$pdf->Ln(2);
	tab(2);
	$pdf->SetFont('', 'B');
	if ($tot < 0) $txt = "Total to be refunded";
	else $txt = "Total fee due to management";
	$pdf->Cell(400, 14, $txt);
	$pdf->Cell(0, 14, "$" . number_format($tot, 2), 0, 1, "R");
	$pdf->Ln(2);
	
	if ($tot > 0) {
		tab(3);
		$pdf->SetFont('', '', '11');
		$txt = "Make check payable to: " . $v['ord_admin_xfer_payee'];
		$pdf->Cell(0, 12, $txt, 0, 1);
	}
	
	$pdf->Ln(18);
	$pdf->SetFont('', 'B', '12');
	$pdf->Cell(0, 16, "Governance Services", 0, 1);
	$pdf->SetFont('');
	tab(2);
	$pdf->Cell(425, 14, "Is there any litigation pending against the home?");
	$txt = $v['home_suits_filed'];
	if ($txt == "Y") $txt = "Yes";
	elseif ($txt == "N") $txt = "No";
	else $txt = "No Representation";
	$pdf->Cell(0, 14, $txt, 0, 1, "C");
	
	tab(2);
	$pdf->Cell(425, 14, "Does the association have the right of first refusal if I sell or rent my home?");
	$txt = $v['ca_rules_refusal'];
	if ($txt == "Y") $txt = "Yes";
	elseif ($txt == "N") $txt = "No";
	else $txt = "No Representation";
	$pdf->Cell(0, 14, $txt, 0, 1, "C");
	if ($v['ca_rules_refusal'] == "Y") {
		tab(3);
		$pdf->Cell(410, 14, "Is the association exercising the right of first refusal?");
		$txt = $v['ord_refusal_exercised'];
		if (!$txt > '') 		$txt = "(No Data)";
		elseif ($txt == "Y")	$txt = "Yes";
		elseif ($txt == "N")	$txt = "No";
		else $txt = "(n/a)";
		$pdf->Cell(0, 14, $txt, 0, 1, "C");
	}
	$pdf->Ln(18);
	
	$pdf->SetFont('', 'B', '12');
	$pdf->Cell(0, 16, "Community Services", 0, 1);
	$pdf->SetFont('');
	
	tab(2);
	$pdf->Cell(425, 14, "Name of Community Association Manager");
	$pdf->Cell(0, 14, $v['manager_name'], 0, 1, "R");
	if ($v['ca_manager'] > 0) {	
		tab(2);
		$pdf->Cell(425, 14, "Phone Number");
		$pdf->Cell(0, 14, $v['user_phone_pri'], 0, 1, "R");
		tab(2);
		$pdf->Cell(425, 14, "Email");
		$pdf->Cell(0, 14, $v['user_email'], 0, 1, "R");
	}
	
	$pdf->SetTextColor(255, 0, 0);
	$pdf->SetFont('', 'B', '14');
	$pdf->Ln(36);
	$pdf->Cell(0, 16, "Note!  Please review the entire Disclosure Report.", 0, 1, "C");
	$pdf->SetTextColor(0, 0, 0);
	$pdf->SetFont('', '', 12);
}

function DocsList($rpt='')
{
// NOTE! Delivery record not available when report is generated!!
// List all docs AVAILABLE for the report.

	global $d, $v, $pdf, $siteroot, $conn;
	$aryDocs 	= array();
	$totaldocs 	= 0;
	$totalpages = 0;
	$totalsize 	= 0;
	
// WE NEED TO COUNT THE LINES BEFORE CALLING THE NEW SECTION!
// Get doc data and put into array.
	
	// Text for INSTR
	if ($rpt == '') $rpt = $v['ord_report_type'];
	switch ($rpt) {
		case "(Unknown)":			$t = "||";		break;
		case "ACCert":				$t = "|A|";		break;
		case "CADocs":				$t = "|C|";		break;
		case "Closing Statement":	$t = "|S|";		break;
		case "Custom":				$t = "|X|";		break;
		case "Demand":				$t = "|B|";		break;
		case "Disclosure":			$t = "|D|";		break;
		case "Escrow":				$t = "|E|";		break;
		case "Lender":				$t = "|L|";		break;
		// CADocs and Custom cannot be updated.
		case "Updated ACCert":		$t = "|UA|";	break;
		case "Updated Closing":		$t = "|US|";	break;
		case "Updated Demand":		$t = "|UB|";	break;
		case "Updated Disclosure":	$t = "|UD|";	break;
		case "Updated Escrow":		$t = "|UE|";	break;
		case "Updated Lender":		$t = "|UL|";	break;
		default:					$t = "||";		break;
	}
	
//	$conn = ConnectDB();
	$sql =  'SELECT documents.doc_name, documents.doc_desc, documents.doc_pages, documents.doc_file '
		.	'FROM documents '
		.	'LEFT JOIN lu_document_groups ON documents.doc_group = lu_document_groups.lu_value '
		.	'WHERE doc_ca = "' . $v['ord_ca'] . '"'
		.	' AND INSTR(doc_include, "' . $t . '") > 0 '
		.	'ORDER BY lu_document_groups.list_order, documents.doc_type, documents.doc_name';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Error retrieving document list:\n"
			 . mysqli_error($conn) . "\n"
			 . "SQL was: " . $sql;
		$_SESSION['sn_error'] = $err;
		mysqli_close($conn);
		return;
	} else {
		$cnt = mysqli_num_rows($qry);
		if ($cnt > 0) {
			while ($row = mysqli_fetch_assoc($qry)) {
				$aryDocs[] = $row;
			}
		}
	}
//	mysqli_close($conn);
	
// Add space for the section header and totals line.
	$numdocs = count($aryDocs);
	$space = 40 + ($numdocs * 10);
	$txt = 'Association Documents';
	NewSection($txt, $space);
	$pdf->ln(2);
	
	if ($numdocs == 0) {
		// print "No docs" message.
		$pdf->Cell(0, 12, '(No documents are available with this report.)', 0, 1, "C"); 
	} else {
		// print message.
		$pdf->SetFont('Arial','B', 8);
		$txt = "The following documents are on file for this association. Note that, at management's";
		tab();
		$pdf->Cell(0, 10, $txt, 0, 1, "C");
		$txt = "discretion, a specific document may or may not be included with your order.";
		tab();
		$pdf->Cell(0, 10, $txt, 0, 1, "C");
		$pdf->ln(8);
		
		// print the table.
		// White text on black background for headings.
		tab();
		$pdf->SetFont('Arial','B', 8);
		$pdf->Cell(140, 10, 'Document', "B", 0, "L");
		$pdf->Cell(300, 10, 'Description', "B", 0, "L");
		$pdf->Cell(45, 10, 'Pages', "B", 0, "R");
		$pdf->Cell(0, 10, 'Size', "B", 1, "C");
		$pdf->SetFont('');
		$pdf->Ln(4);

		// Build path to documents.
		$docpath = $siteroot . "/clients/" . $v['cam_code'] . "/" . $v['ca_id'] . "/cadocs/";
		$goodpage = true;
		$goodsize = true;
		foreach($aryDocs as $ary) {
			$totaldocs++;
			// print name, pages and size, then go back and print description.
			extract($ary);
			$pdf->SetX(45);
			$pdf->Cell(140, 9, $doc_name);
			$pdf->SetX(185 + 300); // to allow for description, which is printed later.

			if (!is_numeric($doc_pages)) 	$txt = "";
			elseif ($doc_pages == 0) 		$txt = "";
			else {
				$txt = number_format($doc_pages, 0);
				$totalpages = $totalpages + $doc_pages;
			}
			if ($txt == '') $goodpage = false;
			$pdf->Cell(45, 9, $txt, 0, 0, "R");
			
			if (!$doc_file > '') {
				$txt = "no name";
				$goodsize = false;
			} else {
				$docfile = $docpath . $doc_file;
				if (is_file($docfile)) {
					$sz = filesize($docfile);
					if ($sz == 0) {
						$txt = "error";
						$goodsize = false;
					} else {
						$txt = number_format(round($sz / 1024, 0), 0) . " kb";
					}
					$totalsize = $totalsize + $sz;
				} else {
					$pdf->Ln();
					$pdf->Cell(400, 9, "Missing: " . $docfile, 0, 1);
					$txt = 'unknown';
					$goodsize = false;
				}
				clearstatcache(true);
			}
			$pdf->Cell(0, 9, $txt, 0, 0, "R");
			
			// Description gets printed last because it may be multiple lines.
			$pdf->SetX(185);
			$pdf->MultiCell(300, 9, $doc_desc, 0, "L");
			$pdf->ln(1);
		}
		
		// Print the totals
		tab();
		$pdf->Cell(0, 2, '', "B");
		$pdf->Ln(4);
		tab();
		$pdf->SetFont('', 'B');
		
		if ($goodpage) {
			$pdf->Cell(438, 10, $totaldocs . " Total Documents", 0, 0);
			if ($goodsize) {
				$pdf->Cell(45, 10, $totalpages, 0, 0);
				$pdf->Cell(0, 10, number_format(round($totalsize / 1024, 0), 0) . " kb", 0, 1, "R");
			} else {
				$pdf->Cell(45, 10, $totalpages, 0, 1);
			}
		} elseif ($goodsize) {
			// bad pages but good size
			$pdf->Cell(438, 10, $totaldocs . " Total Documents", 0, 0);
			$pdf->Cell(0, 10, number_format(round($totalsize / 1024, 0), 0) . " kb", 0, 1, "R");
		} else {
			// bad pages and bad size
			$pdf->Cell(438, 10, $totaldocs . " Total Documents", 0, 1);
		}	
				
		$pdf->SetFont('');
	}
	
	$_SESSION['sn_section'] = '';
}

function DueFromBuyer()
{
	global $d, $v, $pdf;
	
	if ($v['ord_transfer'] == "N") return;
	
	$pdf->SetFont('Arial', '', 8);
	
	SubSection("Amounts Due from Buyer at Closing", 32);
	if ($v['ca_closing_advance'] == "N") {		
		$txt = "(This association does not require advance payments or deposits from a new owner.)";
		$pdf->Cell(0, 14, $txt, 0, 1, "C");
		return;
	}

	tab(2);	
	$txt = "Advance payments and/or deposits are required from the new owner.  These amounts may or may not be refundable.  Should you have questions, refer to the community's documents.";
	$pdf->MultiCell(0, 9, $txt, 0, "L");
	$pdf->Ln();
	
	tab(2);
	$pdf->SetFont('Arial', 'B', 8);
	$pdf->Cell(200,10, "Type of Charge", 0, 0, "L", true);
	$pdf->Cell(70,10, "Collection Cycle", 0, 0, "L", true);
	$pdf->Cell(100,10, "Advance Payments", 0, 0, "R", true);
	$pdf->Cell(55,10, "Amount", 0, 0, "R", true);
	$pdf->Cell(75,10, "Item Total", 0, 1, "R", true);
	$pdf->SetFont('');
	$pdf->Ln(2);
	
// CONTAINS SPECIAL LOGIC FOR CMG	
	if ($v['ord_due_from_buyer'] == 0 && $v['ord_ca'] != 1117) {
		$pdf->Ln(2);
		tab(2);
		$pdf->Cell(0, 12, "(No amounts due from buyer for this transaction.)", 0, 1, "C");
		return;
	}
	
	if ($v['ord_asmt_total'] != 0) {
		tab(2);
		$pdf->Cell(200, 10, "Regular Assessment", 0, 0);
		$pdf->Cell(75, 10, GetInterval($v['ord_asmt_int']), 0);
		$pdf->Cell(75, 10, $v['ord_asmt_num'], 0, 0, "R");
		$pdf->Cell(75, 10, number_format($v['ord_asmt_pmt'], 2), 0, 0, "R");
		$pdf->Cell(75, 10, number_format($v['ord_asmt_total'], 2), 0, 1, "R");
	}
	
/*
CWD does not want to show advance payments for Special Asmts or Master Fees.
// Only print Special Asmt line if association does not require pmt at closing.
	if ($v['ord_spcl_total'] != 0) {
		tab(2);
		$pdf->Cell(200, 10, "Special Assessment", 0, 0);
		$pdf->Cell(75, 10, GetInterval($v['ord_spcl_int']), 0);
		$pdf->Cell(75, 10, $v['ord_spcl_num'], 0, 0, "R");
		$pdf->Cell(75, 10, number_format($v['ord_spcl_pmt'], 2), 0, 0, "R");
		$pdf->Cell(75, 10, number_format($v['ord_spcl_total'], 2), 0, 1, "R");
	}

// Only print Master line if so flagged for this association.
	if ($v['ca_master_balances'] == "Y" && $v['ord_mstr_total'] != 0) {
		tab(2);
		$pdf->Cell(200, 10, "Master Association", 0, 0);
		$pdf->Cell(75, 10, GetInterval($v['ord_mstr_int']), 0);
		$pdf->Cell(75, 10, $v['ord_mstr_num'], 0, 0, "R");
		$pdf->Cell(75, 10, number_format($v['ord_mstr_pmt'], 2), 0, 0, "R");
		$pdf->Cell(75, 10, number_format($v['ord_mstr_total'], 2), 0, 1, "R");
	}
*/

// Only print Additional Association line if payment > 0.
	if ($v['ord_addl_total'] != 0) {
		tab(2);
		if ($v['ord_addl_desc'] > '') $txt = $v['ord_addl_desc'];
		elseif ($v['ca_addl_assn_name'] > '') $txt = $v['ca_addl_assn_name'];
		else $txt = "Add'l./Other Association";
		$txt2 = $v['ca_addl_assn_type'];
		if ($txt2 == "(n/a)") $txt2 = '';
		if (strlen($txt2) > 0) {
			if ((strlen($txt) + strlen($txt2) + 3) < 45) {
				$txt .= " (" . $txt2 . ")";
				$txt2 = '';
			}
		}
		$pdf->Cell(200, 10, $txt, 0, 0);
		$pdf->Cell(75, 10, GetInterval($v['ord_addl_int']), 0);
		$pdf->Cell(75, 10, $v['ord_addl_num'], 0, 0, "R");
		$pdf->Cell(75, 10, number_format($v['ord_addl_pmt'], 2), 0, 0, "R");
		$pdf->Cell(75, 10, number_format($v['ord_addl_total'], 2), 0, 1, "R");
		
		if (strlen($txt2) > 0) {
			$txt2 = "(" . $txt2 . ")";
			tab(3);
			$pdf->Cell(200, 10, $txt2, 0, 1);
		}
	}
	
// Only print Parking line if payment > 0.
	if ($v['ord_park_total'] != 0) {	
		tab(2);
		$pdf->Cell(200, 10, "Parking Fees", 0, 0);
		$pdf->Cell(75, 10, GetInterval($v['ord_park_int']), 0);
		$pdf->Cell(75, 10, $v['ord_park_num'], 0, 0, "R");
		$pdf->Cell(75, 10, number_format($v['ord_park_pmt'], 2), 0, 0, "R");
		$pdf->Cell(75, 10, number_format($v['ord_park_total'], 2), 0, 1, "R");
	}
	
// Only print Other line if needed.
	if ($v['ord_other_total'] != 0) {
		tab(2);
		$pdf->Cell(200, 10, "Other: " . $v['ord_other_desc'], 0, 0);
		$pdf->Cell(75, 10, GetInterval($v['ord_other_int']), 0);
		$pdf->Cell(75, 10, $v['ord_other_num'], 0, 0, "R");
		$pdf->Cell(75, 10, number_format($v['ord_other_pmt'], 2), 0, 0, "R");
		$pdf->Cell(75, 10, number_format($v['ord_other_total'], 2), 0, 1, "R");
	}
	
// Same for Capital Contribution.	
	if ($v['ord_capital_amt'] != 0) {
		tab(2);
		$pdf->Cell(425, 10, $v['ord_capital_desc'], 0, 0);
		$pdf->Cell(75, 10, number_format($v['ord_capital_amt'], 2), 0, 1, "R");
	}

// And for Deposits.
	if ($v['ord_deposit_amt'] != 0) {
		tab(2);
		$pdf->Cell(425, 10, $v['ord_deposit_desc'], 0, 0);
		$pdf->Cell(75, 10, number_format($v['ord_deposit_amt'], 2), 0, 1, "R");
	}

// For other fixed amount.
	if ($v['ord_fixed_amt'] != 0) {
		tab(2);
		$pdf->Cell(425, 10, $v['ord_fixed_desc'], 0, 0);
		$pdf->Cell(75, 10, number_format($v['ord_fixed_amt'], 2), 0, 1, "R");
	}
		
// Totals line.
	$totalamt = $v['ord_due_from_buyer'];
	$pdf->Ln(2);
	tab(2);
	$pdf->Cell(450, 2, '');
	$pdf->Cell(50, 2, '', "T", 1);

	$pdf->SetFont('Arial', 'B', 8);
	$txt = '';

	$txt .= "Total advance payment due from buyer at closing:";
	tab(2);
	$pdf->Cell(425, 10, $txt, 0, 0);
	$pdf->Cell(75, 10, "$" . number_format($totalamt, 2), 0, 1, "R");
	$pdf->SetFont('Arial', '', 8);
		
// SPECIAL LOGIC FOR CMG
	if ($v['ord_ca'] == 1117) {
		$pdf->Ln(8);
		$pdf->SetFont('Arial', 'BI', 8);
		tab(2);
		$txt = "The amount shown as due from the buyer and the total shown as due to the association do NOT include the Capitalization fee of 1/3 of 1 percent of the Gross Selling Price as required by Section 8.5 of the Club Aliante HOA CC&Rs.  Title is responsible for computing this amount, collecting it from the buyer(s) and adding it to the amount remitted to the association.";
		$pdf->MultiCell(0,9,$txt,0,"L");
		$pdf->SetFont('Arial', '', 8);
		$pdf->Ln(8);
	}
}

function HomeSpecificInfo($rpt='')
{
	global $d, $v, $pdf, $aryMonths, $conn;
	NewSection("Home/Unit Information", 100);
	$pdf->SetFont('Arial', '', 8);
	
	if ($v['ord_report_type'] == "Lender") {
		SubSection("Fannie Mae Ownership Information");
		if ($v['ord_home_declarant'] == "Y") {
			$txt = "This home/unit is owned by the declarant and has never been occupied.";
			tab(2);
			$pdf->Cell(0, 10, $txt, 0, 1);
		} elseif ($v['ca_units_conveyed'] == 0) {
			$txt = "No homes/units have yet been conveyed by the declarant.";
			tab(2);
			$pdf->Cell(0, 10, $txt, 0, 1);
		} else {	
			$val = 0;
			$txt = "This home/unit is NOT owned by the declarant.";
			tab(2);
			$pdf->Cell(0, 10, $txt, 0, 1);
			$txt = '';
			if ($v['ord_seller_units'] == "(ukn)") $val = 0;
			else $val = intval($v['ord_seller_units']);
			
			if ($v['ord_seller_units'] == "(ukn)" || $v['ord_seller_units'] == "0") {
				$txt = "It is unknown how many homes/units are currently owned by the seller in this assocation.";
			} elseif ($val == 1) {
				$txt = "This is the only home/unit owned by the seller in this assocation.";
			} else {
				$pct = round($val / $v['ca_units_conveyed'] * 100,3);
				$txt = "The seller currently owns " . $val . " homes/units in this association, "
						. "representing " . $pct . "% of the conveyed homes/units.";
			}
			if ($txt > '') {
				tab(2);
				$pdf->Cell(0, 10, $txt, 0, 1);
			}
			
			$txt = '';
			if ($v['ord_seller_exempt'] == '(ukn)') {
				if ($val > 1) {
					$txt = "It is unknown how many homes/units owned by this seller are exempted "
						. "by Fannie Mae.";
				} else {
					$txt = "It is unknown if this home/unit is exempted by Fannie Mae.";
				}
			} else {
				$exm = intval($v['ord_seller_exempt']);
				if ($exm == 0) {
					if ($val > 1) {
						$txt = "None of the homes/units owned by the seller in this association "
							. "are exempted by Fannie Mae.";
					} else {
						$txt = "This home/unit is not exempted by Fannie Mae.";
					}
				} elseif ($exm == 1) {
					if ($val > 1) {
						$txt = "One of the homes/units owned by the seller in this association "
							. "is exempted by Fannie Mae.";
					} else {
						$txt = "This home/unit is exempted by Fannie Mae.";
					}
				} else {	// exempted cannot be > 1 if units is not greater than 1.
					$txt = "The seller owns " . $v['ord_seller_exempt'] 
						. " homes/units that are exempted by Fannie Mae.";
				}
			}
			if ($txt > '') {
				tab(2);
				$pdf->Cell(0, 10, $txt, 0, 1);
			}
			
			$cur = $v['ord_seller_current'];
			$txt = '';
			if ($cur == 'U') {
				if ($val > 1) {
					$txt = "It is unknown if the seller is current on all assessments "
						. "for all units owned.";
				} else {
					$txt = "It is unknown if the seller is current on all assessments.";
				}
			} elseif ($cur == 'Y') {
				if ($val > 1) {
					$txt = "The seller is current on all assessments for all "
						. "homes/units they own in this association.";
				} else {
					$txt = "The seller of this home/unit is current on all assessments."; 
				}
			} elseif ($cur == 'N') {
				if ($val > 1) {
					$txt = "The seller is NOT current on all assessments for all "
						. "homes/units they own in this association.";
				} else {
					$txt = "The seller of this home/unit is NOT current on all assessments."; 
				}
			}
			if ($txt > '') {
				tab(2);
				$pdf->Cell(0, 10, $txt, 0, 1);
			}
		}
	}
	
	SubSection("Assessments & Fees");
	tab(2);
	$pdf->Cell(390, 10, "Description", "B", 0);
	$pdf->Cell(50, 10, "Amount", "B", 0, "R");
	$pdf->Cell(0, 10, " Payable", "B", 1);
	$pdf->Ln(4);
	
	tab(2);
	$pdf->Cell(390, 10, "Regular Assessment:");
	$txt = "$" . number_format($v['ord_asmt_pmt'], 2);
	$pdf->Cell(50, 10, $txt, 0, 0, "R");
	$pdf->Cell(0, 10, " " . GetInterval($v['ord_asmt_int']), 0, 1);
	
	if ($v['ord_spcl_pmt'] > 0) {
		tab(2);
		$pdf->Cell(390, 10, "Special Assessment:");
		$txt = "$" . number_format($v['ord_spcl_pmt'], 2);
		$pdf->Cell(50, 10, $txt, 0, 0, "R");
		$pdf->Cell(0, 10, " " . GetInterval($v['ord_spcl_int']), 0, 1);
	}
	
	if ($v['ord_mstr_pmt'] > 0) {
		tab(2);
		$pdf->Cell(390, 10, "Master Assessment:");
		$txt = "$" . number_format($v['ord_mstr_pmt'], 2);
		$pdf->Cell(50, 10, $txt, 0, 0, "R");
		$pdf->Cell(0, 10, " " . GetInterval($v['ord_mstr_int']), 0, 1);
	}
			
	if ($v['ord_addl_pmt'] > 0) {
		tab(2);
		$txt = $v['ca_addl_assn_name'];
		if (!$txt > '') $txt = "Add'l./Other Assessment";
		$txt2 = $v['ca_addl_assn_type'];
		if (strlen($txt2) > 0 && $txt2 != "(n/a)") {
			$txt .= "  (" . $txt2 . ")";
		}
		$pdf->Cell(390, 10, $txt);
		$txt = "$" . number_format($v['ord_addl_pmt'], 2);
		$pdf->Cell(50, 10, $txt, 0, 0, "R");
		$pdf->Cell(0, 10, " " . GetInterval($v['ord_addl_int']), 0, 1);
	}
	if ($v['ord_park_pmt'] > 0) {
		tab(2);
		$pdf->Cell(390, 10, "Parking Fee:");
		$txt = "$" . number_format($v['ord_park_pmt'], 2);
		$pdf->Cell(50, 10, $txt, 0, 0, "R");
		$pdf->Cell(0, 10, " " . GetInterval($v['ord_park_int']), 0, 1);
	}
	if ($v['ord_other_pmt'] > 0) {
		tab(2);
		$pdf->Cell(390, 10, $v['ord_other_desc']);
		$txt = "$" . number_format($v['ord_other_pmt'], 2);
		$pdf->Cell(50, 10, $txt, 0, 0, "R");
		$pdf->Cell(0, 10, " " . GetInterval($v['ord_other_int']), 0, 1);
	}
	
	if ($v['ord_transfer'] == "Y") {
		if ($v['ord_capital_amt'] > 0) {
			tab(2);
			$pdf->Cell(390, 10, $v['ord_capital_desc'] . ":");
			$txt = "$" . number_format($v['ord_capital_amt'], 2);
			$pdf->Cell(50, 10, $txt, 0, 0, "R");
			$pdf->Cell(0, 10, " At Closing", 0, 1);
		}
		if ($v['ord_deposit_amt'] > 0) {
			tab(2);
			$pdf->Cell(390, 10, $v['ord_deposit_desc'] . ":");
			$txt = "$" . number_format($v['ord_deposit_amt'], 2);
			$pdf->Cell(50, 10, $txt, 0, 0, "R");
			$pdf->Cell(0, 10, " At Closing", 0, 1);
		}
		if ($v['ord_fixed_amt'] > 0) {
			tab(2);
			$pdf->Cell(390, 10, $v['ord_fixed_desc'] . ":");
			$txt = "$" . number_format($v['ord_fixed_amt'], 2);
			$pdf->Cell(50, 10, $txt, 0, 0, "R");
			$pdf->Cell(0, 10, " At Closing", 0, 1);
		}
		if ($v['ord_admin_xfer_amt'] > 0) {
			tab(2);
			$pdf->Cell(390, 10, "Management's fee for updating owner records:");
			$txt = "$" . number_format($v['ord_admin_xfer_amt'], 2);
			$pdf->Cell(50, 10, $txt, 0, 0, "R");
			$pdf->Cell(0, 10, " At Closing", 0, 1);
		}
	}
	
	if (($v['ca_addl_assn'] == "Y" && $v['ca_addl_assn_fees'] == "N") ||
		($v['ca_type'] == "S" && $v['ca_master_balances'] == "N")) {
		SubSection("Required Memberships");
		$txt = "A member of this association is also required to be a member of: ";
		tab(2);
		$pdf->Cell(0, 10, $txt, 0, 1);
		$pdf->Ln(3);
		$num = 0;
		if ($v['ca_type'] == "S" && $v['ca_master_balances'] == "N") {
			$num++;
			$txt = "A Master Association: ";
			tab(3);
			$pdf->Cell(250, 10, $txt, 0, 0);
			$pdf->Cell(0, 10, $v['ca_master_name'], 0, 1);
		}
		if ($v['ca_addl_assn'] == "Y" && $v['ca_addl_assn_fees'] == "N") {
			$num++;
			tab(3);
			$pdf->Cell(250, 10, 'Other Association(s):', 0, 0);
			$pdf->Cell(0, 10, $v['ca_addl_assn_name'], 0, 1, "R");
		}
		$pdf->Ln(3);
		if ($num > 1) $txt = "These associations "; 
		else $txt = "This association ";
		$txt .= "may or may not collect fees from the owner.  You should contact the association in question or its management for payment amounts, account balances and other information.";		
		tab(2);
		$pdf->MultiCell(0, 9, $txt, 0, "L");
	}
	
	if ($rpt == "ACCert" || $rpt == "Demand") {
		SubSection("Fiscal Year");
		$val = $v['ca_fin_budget_beg_month'];
		if (!$val > '') 			
			$txt = "(No Data)";
		elseif (is_numeric($val) && intval($val) > 0 && intval($val) < 13)
		 	$txt = $aryMonths[$val];
		else 
			$txt = $val;
		TableRow('ca_fin_budget_beg_month', 2, "C", $txt);
		CALateFees();
	}
	$pdf->Ln(5);
//		}

	if ($v['cam_id'] != 8 && $v['cam_id'] != 495) {		// DO NOT PRINT THIS SECTION FOR HAWTHORNE
		SubSection("Litigation, Alterations & Violations");
		
		TableRow("home_ccr_vio", 2);
		if ($v['home_ccr_vio'] == "Y") {
			$pdf->SetFont('', 'B');
			tab(3);
			$pdf->MultiCell(0, 9, $v['home_ccr_text'], 0, "L");
			$pdf->SetFont('');
			$pdf->Ln(2);
		}

// Special for CMG		
		if ($v['ord_cam'] == 492 || $v['ord_cam'] == 573) {
			// don't print this line
		} else {	
			$dt = $v['home_insp_date'];
			if (GoodDate($dt)) {
				$txt = date('M j, Y', strtotime($dt));
				TableRow('home_insp_date', 3, "C", $txt); 
				$pdf->Ln(1);
			}
		}
		
		if (!$v['home_code_vio'] > '') {
			$v['home_code_vio'] = "U";
		}
		TableRow("home_code_vio", 2);
		if ($v['home_code_vio'] == "Y") {
			$pdf->SetFont('', 'B');
			tab(3);
			$pdf->MultiCell(0, 9, trim($v['home_code_text']), 0, "L");
			$pdf->SetFont('');
			$pdf->Ln(2);
		}
		$pdf->Ln(1);
	
		TableRow("home_land_use", 2);
		if ($v['home_land_use'] == "Y") {
			$pdf->SetFont('', 'B');
			tab(3);
			$pdf->MultiCell(0, 9, $v['home_land_use_text'], 0, "L");
			$pdf->SetFont('');
			$pdf->Ln(2);
		}
		$pdf->Ln(1);
		
		TableRow("home_suits_filed", 2);	
		if ($v['home_suits_filed'] == "Y") {
			$pdf->SetFont('', 'B');
			tab(3);
			$pdf->MultiCell(0, 9, $v['home_suits_text'], 0, "L");
			$pdf->SetFont('');
			$pdf->Ln(2);
		}
		$pdf->Ln(1);
		
	} else {
		// HMC and PMC only get violations
		SubSection("Covenant Violations");
		
		TableRow("home_ccr_vio", 2);
		if ($v['home_ccr_vio'] == "Y") {
			$pdf->SetFont('', 'B');
			tab(3);
			$pdf->MultiCell(0, 9, $v['home_ccr_text'], 0, "L");
			$pdf->SetFont('');
			$pdf->Ln(2);
		}
	}

	SubSection("Other Information");
	if ($v['home_county'] > '') {
		tab(2);
		$pdf->Cell(75, 10, "County:"); 
		$pdf->Cell(0, 10, $v['home_county'], 0, 1);
	}
	if ($v['home_parcel_text'] > '') {
		tab(2);
		$pdf->Cell(75, 10, "Section/Parcel/Lot:"); 
		$pdf->Cell(0, 10, $v['home_parcel_text'], 0, 1);
	}
	if ($v['home_type'] > 0) {
//		$conn = ConnectDB();
		$sql = "SELECT lu_text FROM lu_home_type WHERE lu_value = " . $v['home_type'];
		$qry = mysqli_query($conn, $sql);
		if ($qry) {
			$row = mysqli_fetch_row($qry);
			$hometype = $row[0];
			mysqli_free_result($qry);
			tab(2);
			$pdf->Cell(75, 10, "Home/Unit Type:");
			$pdf->Cell(0, 10, $hometype, 0, 1);
		}
//		mysqli_close($conn);
	}
	if ($v['home_use'] > 0) {
//		$conn = ConnectDB();
		$sql = "SELECT lu_text FROM lu_home_use WHERE lu_value = " . $v['home_use'];
		$qry = mysqli_query($conn, $sql);
		if ($qry) {
			$row = mysqli_fetch_row($qry);
			$hometype = $row[0];
			mysqli_free_result($qry);
			tab(2);
			$pdf->Cell(75, 10, "Home/Unit Use:");
			$pdf->Cell(0, 10, $hometype, 0, 1);
		}
//		mysqli_close($conn);
	}
	if ($v['home_declarant'] == 'Y') {
		tab(2);
		$pdf->Cell(0, 10, "This home/unit is declarant owned.", 0, 1);
	}
	if ($v['home_affordable'] == 'Y') {
		tab(2);
		$pdf->Cell(0, 10, "This home/unit is affordable housing.", 0, 1);
	}
	if ($v['home_stabilized'] == 'Y') {
		tab(2);
		$pdf->Cell(0, 10, "This home/unit is rent stabilized.", 0, 1);
	}
	//	}
	
	$txt = $v['home_notes'];
	if ($v['home_notes'] > '') {
		SubSection("Notes about this Home");
		tab(2);
		$pdf->MultiCell(0, 10, $txt, 0, "L");
	}
	
	$_SESSION['sn_section'] = '';
	$_SESSION['sn_subsection'] = '';
}

function NCRealtor()
{
	/* All custom text */
	global $d, $v, $pdf, $last_update, $conn;
	
	if ($v['ord_cam'] == 8) $v['cam_addr'] = "PO Box 11906";
	
	$pdf->Ln(10);
	$pdf->SetFont('Arial', '', '9');
	$txt = 'The "Listing Information" below is to help you complete the OWNERS ASSOCIATION DISCLOSURE AND CONDOMINIUM RESALE STATEMENT ADDENDUM STATE OF NORTH CAROLINA RESIDENTIAL PROPERTY AND'
		. " OWNERS' ASSOCIATION DISCLOSURE STATEMENT (Standard Form 2A12-T, Revised 7/2015).";
	$pdf->MultiCell(0, 10, $txt, 0, "L");
	
	
	$pdf->Ln(15);
	$pdf->SetFont('', 'I');
	$txt = "This information was last reviewed " . $last_update . ".";
	$pdf->Cell(0, 10, $txt, 0, 1, "C");
	
	$pdf->SetFont('');
	
	// X is horizontal, Y is vertical
	
	// Print the question number at left, then the answer at right, then come back and 
	//	print the text.  This leaves you at the proper vertical location.
	$pdf->Ln(10);
	$x = $pdf->GetX();
	$y = $pdf->GetY();
	
	$pdf->Cell(20, 10, "1.", 0, 0); 
	$pdf->SetX(500);
	$pdf->Cell(0, 10, "Yes", 0, 0, "C"); 
	$pdf->SetXY($x, $y);
	tab(1);
	$txt = "Seller represents to Buyer that the Property is subject to the following owners' association(s):";
	$pdf->MultiCell(450, 10, $txt, 0, "L");
	
	$pdf->Ln(5);
	tab(1);
	$pdf->Cell(30, 10, "Name:", 0, 0);
	$pdf->Cell(0, 10, $v['ca_name'], 0, 1);
	tab(1);
	$pdf->Cell(30, 10, "Dues:", 0, 0);
	$txt = "$" . number_format($v['ord_asmt_pmt'], 2) . " " . GetInterval($v['ord_asmt_int']);
	$pdf->Cell(0, 10, $txt, 0, 1);
	tab(1);
	$pdf->Cell(30, 10, "Mgmt:", 0, 0);
	$txt = $v['cam_name'] . ", " . $v['cam_addr'] . ", " . $v['cam_city'] . ", " 
		. $v['cam_state'] . " " . $v['cam_zip'] . "  " . $v['cam_phone_main'];
	$pdf->Cell(0, 10, $txt, 0, 1);
	
	$mstr = $v['ca_master_mgmt_firm'];
	if ($mstr > 0) {
//		$conn = ConnectDB();
		$sql = "SELECT * FROM management_firms WHERE mgmt_id = " . $mstr;
		$qry = mysqli_query($conn, $sql);
		if ($qry) {	
			$row = mysqli_fetch_assoc($qry);
			extract($row);
			mysqli_free_result($qry);
//			mysqli_close($conn);
			
			$pdf->Ln(5);
			tab(1);
			$pdf->Cell(30, 10, "Name:", 0, 0);
			$pdf->Cell(0, 10, $v['ca_master_name'], 0, 1);
			tab(1);
			$pdf->Cell(30, 10, "Dues:", 0, 0);
			$txt = "$" . number_format($v['ord_mstr_pmt'], 2) . " " . GetInterval($v['ord_mstr_int']);
			$pdf->Cell(0, 10, $txt, 0, 1);
			tab(1);
			$pdf->Cell(30, 10, "Mgmt:", 0, 0);
			$txt = $v['mgmt_company'] . ", " . $v['mgmt_addr'] . ", " . $v['mgmt_city'] . ", " 
				. $v['mgmt_state'] . " " . $v['mgmt_zip'] . "  " . $v['mgmt_phone'];
			$pdf->Cell(0, 10, $txt, 0, 1);
		}
	}	
	
	if ($v['ca_addl_assn_name'] > "" && $v['ca_addl_assn_name'] != "(n/a)" ) {
		$pdf->Ln(5);
		tab(1);
		$pdf->Cell(30, 10, "Name:", 0, 0);
		$pdf->Cell(0, 10, $v['ca_addl_assn_name'], 0, 1);
		tab(1);
		$pdf->Cell(30, 10, "Dues:", 0, 0);
		$txt = "$" . number_format($v['ord_addl_pmt'], 2) . " " . GetInterval($v['ord_addl_int']);
		$pdf->Cell(0, 10, $txt, 0, 1);
		tab(1);
		$pdf->Cell(30, 10, "Mgmt:", 0, 0);
		$txt = $v['cam_name'] . ", " . $v['cam_addr'] . ", " . $v['cam_city'] . ", " 
			. $v['cam_state'] . " " . $v['cam_zip'] . "  " . $v['cam_phone_main'];
		$pdf->Cell(0, 10, $txt, 0, 1);
	}	
	


	$pdf->Ln(10);
	$x = $pdf->GetX();
	$y = $pdf->GetY();
	$pdf->Cell(20, 10, "2.", 0, 0); 

/*
	$maint = $v['ca_maintenance_provided'];
	$util = $v['ca_utilities_included'];
	$facl = $v['ca_facilities_list'];
	$sec = $v['ca_facilities_security'];
*/	
	$pdf->SetXY($x, $y);
	tab(1);
	$txt = "Which of the following services and amenities are paid for by the owners' association(s) "
		. "identified above out of the association's regular assessments " . '("dues")?'
		. " (Check all that apply.)";
	$pdf->MultiCell(450, 10, $txt, 0, "L");
	$pdf->Ln(5);
	
	PrintMaintItem("Management Fees");
	PrintMaintItem("Exteriors of Buildings");
	PrintMaintItem("Yard/Landscaping of Lots");
	PrintMaintItem("Common Areas");
	PrintMaintItem("Trash Service");
	
	$pdf->Ln(1);
	if ($v['ca_facilities_list'] == "(None)") $txt = "No";
	else $txt = "Yes";
	tab(1);
	$val = "Recreational Amenity Maintenance (specify amenities covered) ";
	while ($pdf->GetStringWidth($val) < 445) {
		$val .= ".";
	}
	$pdf->Cell(450, 10, $val, 0, 0);
	$pdf->Cell(0, 10, $txt, 0, 1, "C");
	
	if ($txt == "Yes") {
		tab(2);
		$txt = str_replace("|", ", ", $v['ca_facilities_list']);
		$pdf->MultiCell(450, 10, $txt, 0, "L");
	}
		
	PrintMaintItem("Pest Control");
	PrintMaintItem("Street Lights");
	PrintMaintItem("Water");
	PrintMaintItem("Sewer");
	PrintMaintItem("Storm Water/Drainage");
	PrintMaintItem("Internet");
	PrintMaintItem("Cable TV");
	PrintMaintItem("Private Roads");
	PrintMaintItem("Parking Areas");
	
	$pdf->Ln(1);
	if ($v['ca_facilities_security'] == "(None)") $txt = "No";
	else $txt = "Yes";
	$val = "Gate and/or Security ";
	while ($pdf->GetStringWidth($val) < 445) {
		$val .= ".";
	}
	tab(1);
	$pdf->Cell(450, 10, $val, 0, 0);
	$pdf->Cell(0, 10, $txt, 0, 1, "C");

	if ($v['ca_facilities_other'] == "(none)") $txt = "No";
	else $txt = "Yes";
	$val = "Other: (specify) ";
	while ($pdf->GetStringWidth($val) < 445) {
		$val .= ".";
	}
	tab(1);
	$pdf->Cell(450, 10, $val, 0, 0);
	$pdf->Cell(0, 10, $txt, 0, 1, "C");
	if ($txt == "Yes") {
		tab(2);
		$pdf->MultiCell(435, 10, $v['ca_facilities_other'], 0, "L");
	}
	
	$pdf->Ln(25);
	$pdf->Cell(0, 10, "Continued on next page.", 0, 1);
	$pdf->AddPage();

	$pdf->Ln(10);
	$x = $pdf->GetX();
	$y = $pdf->GetY();
	$pdf->Cell(20, 10, "3.", 0, 0); 
	$pdf->SetX(500);
	if ($v['ca_fin_special_now'] == "Y") $sa = "Yes";
	elseif ($v['ca_fin_special_now'] == "N") $sa = "No";
	else $sa = "No Representation";
	$pdf->Cell(0, 10, $sa, 0, 0, "C"); 
	
	$pdf->SetXY($x, $y);
	tab(1);
	$txt = "As of this date, there are no other dues, fees or Special Assessments, Confirmed or Proposed, payable by the Development's property owners, except:";
	$pdf->MultiCell(450, 10, $txt, 0, "L");
	
	if ($sa == "Yes") {
		$pdf->Ln(5);
		tab(1);
		$txt = "Reason: " . $v['ca_fin_special_reason'];
		$pdf->MultiCell(450, 10, $txt, 0, "L");
		tab(1);
		$txt = "Payable as ";
		if ($v['ord_spcl_pmt'] > 0) {
			$txt .= "$" . number_format($v['ord_spcl_pmt'], 2) . " " . GetInterval($v['ord_spcl_int']);
		} else {
			$txt .= "(Contact Management)";
		}
		$pdf->MultiCell(450, 10, $txt, 0, "R");
	}
	
	
	$pdf->Ln(10);
	$x = $pdf->GetX();
	$y = $pdf->GetY();
	$pdf->Cell(20, 10, "4.", 0, 0); 
	$pdf->SetX(500);
	if ($v['home_collection'] == "Y" || $v['home_lien'] == "Y" || $v['home_foreclosure'] == "Y" 
		|| $v['home_suits_filed'] == "Y") $sa = "Yes";
	elseif ($v['home_collection'] == "N" && $v['home_lien'] == "N" && $v['home_foreclosure'] == "N" 
		&& $v['home_suits_filed'] == "N") $sa = "No";
	else $sa = "No Representation";
	$pdf->Cell(0, 10, $sa, 0, 0, "C"); 
	
	$pdf->SetXY($x, $y);
	tab(1);
	$txt = "As of this date, there are no unsatisfied judgments against or pending lawsuits involving the Property, the Development and/or the owners'association, except:";
	$pdf->MultiCell(450, 10, $txt, 0, "L");
	
	if ($sa == "Yes") {
		$pdf->Ln(5);
		if ($v['home_collection'] == "Y") {
			tab(1);
			$pdf->Cell(0, 10, "Home is in collection by the association.", 0, 1);
		}
		if ($v['home_lien'] == "Y") {
			tab(1);
			$pdf->Cell(0, 10, "Home has been liened by the association.", 0, 1);
		}
		if ($v['home_foreclosure'] == "Y") {
			tab(1);
			$pdf->Cell(0, 10, "Home is being foreclosed by the association.", 0, 1);
		}
		if ($v['home_suits_filed'] == "Y") {
			tab(1);
			$pdf->MultiCell(450, 10, $v['home_suits_text'], 0, "L");
		}
		$pdf->Ln(2);
		tab(1);
		$pdf->Cell(0, 10, "Note: This is all of the information that can be released.", 0, 1);
	}
	
	$pdf->Ln(10);
	$x = $pdf->GetX();
	$y = $pdf->GetY();
	
	$pdf->Cell(20, 10, "5.", 0, 0); 
	$pdf->SetX(500);
	if ($v['ord_admin_xfer_amt'] > 0) $txt = "Yes";
	else $txt = "No";
	$pdf->Cell(0, 10, $txt, 0, 0, "C"); 
	$pdf->SetXY($x, $y);
	tab(1);
	$txt = "The fees charged by the association or management company in connection with the transfer of Property to a new owner (including but not limited to document preparation, move in/move out fees, preparation of insurance documents, statement of unpaid assessments, and transfer fees) are as follows:";

// NOTE: Must add query to get all of the different types.
	// Admin xfer
	// Disclosure Report
	// ACCert
	// Move In
	// Capital Cont.
	// What is "Preparation of insurance documents"?
	
	// Report charges
	$reporttypes = array("Disclosure", "ACCert", "Escrow", "Lender");
	$reportfees = array();
//	$conn = ConnectDB();
	foreach ($reporttypes as $i) {
		$sql = "SELECT prod_name, prod_retail FROM products "
			.	"WHERE prod_cam = " . $v['ord_cam'] . ' AND prod_type = "' . $i . '"';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("Failed when getting info for " . $i . " report: " . mysqli_error($conn) 
				. '  SQL: ' . $sql);
			mysqli_close($conn);
			die("Failed when getting info for " . $i);
		} else {
			if (mysqli_num_rows($qry) > 0) {
				$row = mysqli_fetch_row($qry);
				$reportfees[$row[0]] = '$' . number_format($row[1]);
			}
			mysqli_free_result($qry);
		}
	} // end of foreach
//	mysqli_close($conn);
		
	if ($v['ord_admin_xfer_amt'] > 0) $txt .= "  $" . number_format($v['ord_admin_xfer_amt'], 2);
	else $txt .= "  (n/a)";
	$pdf->MultiCell(450, 10, $txt, 0, "L");
	
}

function PrintMaintItem($testfor='')
{
	global $v, $pdf;
	$testin = "Management Fees" . "|" . $v['ca_maintenance_provided'] . "|" . $v['ca_facilities_list']  
		. "|" . $v['ca_facilities_other'] . "|" . $v['ca_utilities_included'];
		
	$a = array(
		"Management Fees"			=> "Management Fees",
		"Exteriors of Buildings" 	=> "Exterior Building Maintenance of Property to be Conveyed",
		"Yard/Landscaping of Lots"	=> "Exterior Yard/Landscaping Maintenance of Lot to be Conveyed",
		"Common Areas"				=> "Common Areas Maintenance",
		"Trash Service"				=> "Trash Removal",
		"Pest Control"				=> "Pest Treatment/Extermination",
		"Street Lights"				=> "Street Lights",
		"Water"						=> "Water",
		"Sewer"						=> "Sewer",
		"Storm Water/Drainage"		=> "Storm water Management/Drainage/Ponds",
		"Internet"					=> "Internet Service",
		"Cable TV"					=> "Cable",
		"Private Roads"				=> "Private Road Maintenance",
		"Parking Areas"				=> "Parking Area Maintenance"
// 		Security items require special logic, done above.
//		Other requires special logic, done above.		
	);
		
	if (stripos($testin, $testfor) === false) $txt = "No";
	else $txt = "Yes";
	
	$pdf->Ln(1);
	tab(1);
	$val = $a[$testfor] . " ";
	while ($pdf->GetStringWidth($val) < 445) {
		$val .= ".";
	}

	$pdf->Cell(450, 10, $val, 0, 0);
	$pdf->Cell(0, 10, $txt, 0, 1, "C");
}

function OwnerBalances()
{
	global $d, $v, $pdf;
	
	$txt = "Owner Balances Due & Payable as of ";
	if (!GoodDate($v['ord_balances_date'])) $txt .= date('M j, Y', time()); 
	else $txt .= date('M j, Y', strtotime($v['ord_balances_date']));

	if ($_SESSION['sn_section'] == "Closing/Settlement Information") {
		SubSection($txt);
		$st = 2;
	} else {
		NewSection($txt);
		$st = 1;
	}
	
	if ($v['ord_owner_balances'] == "C") {
		// atty info only
		$pdf->Ln(2);
		tab($st);
		$txt = "THIS HOME/UNIT IS IN LEGAL COLLECTION.  OBTAIN A PAYOFF STATEMENT FROM THE ATTORNEY/COLLECTION AGENCY:";
		$pdf->MultiCell(0, 9, $txt, 0, "L");
		$pdf->SetY($pdf->GetY() + 5);
	}
	if ($v['ord_owner_balances'] == "P") {
		// atty info only
		$pdf->Ln(2);
		tab($st);
		$txt = "THIS HOME/UNIT IS IN LEGAL COLLECTION.  ALL AMOUNTS DUE FROM THE CURRENT OWNER SHOULD BE DIRECTED TO:";
		$pdf->MultiCell(0, 9, $txt, 0, "L");
		$pdf->SetY($pdf->GetY() + 5);
	}
	$t = 14;
	if ($v['ord_owner_balances'] == "C" || $v['ord_owner_balances'] == "P") {
		if ($v['atty_name'] > '') {
			tab($t);
			$pdf->Cell(0, 9, $v['atty_name'], 0, 1);
		}
		tab($t);
		$pdf->Cell(0, 9, $v['atty_company'], 0, 1);		
		tab($t);
		$pdf->Cell(0, 9, $v['atty_addr'], 0, 1);		
		$txt = $v['atty_city'] . ", " . $v['atty_state'] . "  " . $v['atty_zip'];
		tab($t);
		$pdf->Cell(0, 9, $txt, 0, 1);	
		
		if ($v['atty_phone'] > '') {
			tab($t);
			$pdf->Cell(40, 9, "Phone:", 0, 0);
			$pdf->Cell(0, 9, $v['atty_phone'], 0, 1);
		}
		if ($v['atty_fax'] > '') {
			tab($t);
			$pdf->Cell(40, 9, "Fax:", 0, 0);
			$pdf->Cell(0, 9, $v['atty_fax'], 0, 1);
		}
		if ($v['atty_email'] > '') {
			tab($t);
			$pdf->Cell(40, 9, "Email:", 0, 0);
			$pdf->Cell(0, 9, $v['atty_email'], 0, 1);
		}
		if ($v['atty_URL'] > '') {
			tab($t);
			$pdf->Cell(40, 9, "Web Site:", 0, 0);
			$pdf->Cell(0, 9, $v['atty_URL'], 0, 1);
		}
		$pdf->Ln();
		if ($v['ord_owner_balances'] == "C") return;
				
	} else {
		tab($st);
		$txt = "These amounts may increase or decrease in the future according to additional charges being added or payments being applied. If there is any question regarding the amount required to settle the current owner's account, contact management immediately prior to closing.";
		$pdf->MultiCell(0, 9, $txt, 0, "L");
		$pdf->Ln(2);
	}
	
	$txt = '';
	if ($v['ord_transfer'] == "Y" && $v['ca_closing_spcl_asmt'] == "Y") {
		$txt = "This association requires that any existing special assessments be paid "
			. "in full prior to an ownership transfer.";
	}
	
	if ($txt > '') {
		$pdf->SetFont('Arial', 'B', 8);
		tab($st);
		$pdf->MultiCell(0, 10, $txt, 0, "C");
		$pdf->Ln(2);
	}
	
	$pdf->SetFont('Arial', '', 8);
	
	if ($v['home_acct'] > '') {
		tab(7);
		$pdf->Cell(0, 12, "Account Number:  " . $v['home_acct'], 0, 1);
		$pdf->Ln(2);
	}
	
	$rpt = $v['ord_report_type'];
	if ($rpt == "Demand") {
		$rptname = $v['prod_display_name'];
		if (stripos($rptname, "super") !== false || stripos($rptname, "priority") !== false) {
			$d['ord_asmt_bal'] = "Unpaid Super Priority Assessment Balance";
			$d['ord_fines_bal'] = "Demand or Intent to Lien Letter";
			$d['ord_late_fees_bal'] = "Notice of Delinquent Assessment";
			$d['ord_interest_bal'] = "Intent to Record a Notice of Default Letter";
			$d['ord_demand_fees_bal'] = "Notice of Default";
			$d['ord_atty_fees_bal'] = "TSG (not to exceed more than one)";
			// Total is hardcoded below.
		}
	}
		
	tab(7);
	$pdf->Cell(250, 11, $d['ord_asmt_bal']);
	$pdf->Cell(50, 11, number_format($v['ord_asmt_bal'], 2), 0, 1,"R");
	
	
	if ($rpt != "Demand" && $v['ord_spcl_bal'] != 0) {
		tab(7);
		$pdf->Cell(250, 11, $d['ord_spcl_bal']);
		$pdf->Cell(50, 11, number_format($v['ord_spcl_bal'], 2), 0, 1,"R");
	}

/*
	For CWD, any master fees are included in regular assessments.
	// Master is only printed when needed.
	if ($rpt != "Demand" && $v['ca_master_balances'] == "Y") {
		tab(7);
		$txt = "Due to Master Association";
		$pdf->Cell(250, 11, $txt);
		$pdf->Cell(50, 11, number_format($v['ord_mstr_bal'], 2), 0, 1,"R");
	}
*/
									
	// Addl Assoc is only printed if it is used.
	if ($rpt != "Demand" && $v['ord_addl_bal'] != 0) {
		tab(7);
		if ($v['ca_addl_assn_name'] > '') $txt = "Due to " . $v['ca_addl_assn_name'];
		else $txt = $d['ord_addl_bal'];
		$pdf->Cell(250, 11, $txt);
		$pdf->Cell(50, 11, number_format($v['ord_addl_bal'], 2), 0, 1,"R");
	}
	
	// Parking is only printed if it is used.
	if ($rpt != "Demand" && $v['ord_park_bal'] != 0) {
		tab(7);
		$pdf->Cell(250, 11, $d['ord_park_bal']);
		$pdf->Cell(50, 11, number_format($v['ord_park_bal'], 2), 0, 1,"R");
	}
	
	// Other is only printed if it is used.
	if ($rpt != "Demand" && $v['ord_other_bal'] != 0) {
		tab(7);
		$pdf->Cell(250, 11, $v['ord_other_desc']);
		$pdf->Cell(50, 11, number_format($v['ord_other_bal'], 2), 0, 1, "R");
	}

	// Exit fees are only printed if not zero.
	for ($i=1; $i<5; $i++) {
		$t = 'ord_exit' . $i . '_desc';
		$a = 'ord_exit' . $i . '_amt';
		if (isset($v[$a]) && $v[$a] != 0) {
			$txt = $v[$t];
			$amt = $v[$a];
			if ($rpt != "Demand") {
				tab(7);
				$pdf->Cell(250, 11, $txt);
				$pdf->Cell(50, 11, number_format($amt, 2), 0, 1, "R");
			}
		}
	}
		
	if ($v['ord_fines_bal'] != 0) {
		tab(7);
		$pdf->Cell(250, 11, $d['ord_fines_bal']);
		$pdf->Cell(50, 11, number_format($v['ord_fines_bal'], 2), 0, 1,"R");
	}
	if ($v['ord_late_fees_bal'] != 0) {
		tab(7);
		$pdf->Cell(250, 11, $d['ord_late_fees_bal']);
		$pdf->Cell(50, 11, number_format($v['ord_late_fees_bal'], 2), 0, 1,"R");
	}
	if ($v['ord_interest_bal'] != 0) {
		tab(7);
		$pdf->Cell(250, 11, $d['ord_interest_bal']);
		$pdf->Cell(50, 11, number_format($v['ord_interest_bal'], 2), 0, 1,"R");
	}
	if ($v['ord_demand_fees_bal'] != 0) {
		tab(7);
		$pdf->Cell(250, 11, $d['ord_demand_fees_bal']);
		$pdf->Cell(50, 11, number_format($v['ord_demand_fees_bal'], 2), 0, 1,"R");
	}
	if ($v['ord_atty_fees_bal'] != 0) {
		tab(7);
		$pdf->Cell(250, 11, $d['ord_atty_fees_bal']);
		$pdf->Cell(50, 11, number_format($v['ord_atty_fees_bal'], 2), 0, 1,"R");
	}
	
// Totals line.
/*
	$pdf->Ln(1);
	tab(7);
	$pdf->Cell(250, 2, '');
	$pdf->Cell(50, 2, '', "T", 1);
*/	
	$pdf->Ln(2);	
	tab(7);
	$pdf->SetFont('Arial', "B", 8);
	if (stripos($v['prod_display_name'], "super") !== false 
	 || stripos($v['prod_display_name'], "priority") !== false) {
		$txt = "Total Amount Due for Super Priority Lien";
	} else {
		$txt = "Total amount owed by the current homeowner";
	}
	$pdf->Cell(250, 11, $txt);
	$pdf->Cell(50, 11, "$" . number_format($v['ord_due_from_seller'], 2), 0, 1, "R");
	$pdf->SetFont('Arial', '', 8);
	$pdf->Ln(3);	
}

function RemittanceOrderInfo()
{
	global $d, $v, $pdf;
	
	$pdf->SetFont('Arial','',8);
	tab();
	$pdf->Cell(100, 10, "Association Name:");
	$pdf->Cell(0, 10, $v['ca_name'], 0, 1);
	
	tab();
	$pdf->Cell(100, 10, "Home/Unit Address:", 0, 0);
	$addr = trim($v['home_house'] . " " . $v['home_street']);
	$unit = $v['home_unit'];
	if ($unit > '') {
		if (substr(strtolower($unit), 0, 4) == "unit" ||
			substr(strtolower($unit), 0, 3) == "apt" ||
			substr($unit, 0, 1) == "#")
			$addr .= " " . $unit;
		else $addr .= " Unit " . $unit;
	}
	if ($v['home_city'] > '') $addr .= ", " . $v['home_city'];
	if ($v['home_state'] > '') $addr .= ", " . $v['home_state'];
	$addr = trim($addr . "  " . $v['home_zip']);
	if (!$addr > '') $addr = $v['home_parcel_text'];
	if (!$addr > '') $addr = "(Not provided.)";
	$pdf->Cell(0, 10, $addr, 0, 1);
	
	tab();
	if ($v['prod_seller_info'] != "N" && $v['ord_seller_name'] > '') {
		$pdf->Cell(100, 10, "Seller(s):", 0, 0);
		$pdf->Cell(0, 10, $v['ord_seller_name'], 0, 1);
	} else {
		$pdf->Cell(100, 10, "Current Owner(s):", 0, 0);
		$owner = $v['home_owner_last'];
		if ($v['home_owner_first'] > '') {
			if ($owner > '') $owner .= ', ' . $v['home_owner_first'];
			else $owner = $v['home_owner_first'];
		}
		if (!$owner > '') $owner = "(Not provided.)";
		$pdf->Cell(0, 10, $owner, 0, 1);
	}
	
	$txt = $v['ord_escrow_num'];
	if ($txt > '') {
		tab();
		$pdf->Cell(100, 10, "Escrow Number:", 0, 0);
		$pdf->Cell(0, 10, $txt , 0, 1);
	}
/*	
	tab();
	$pdf->Cell(100, 10, "Report Type:", 0, 0);
	$pdf->Cell(0, 10, $v['prod_display_name'], 0, 1);
*/
	tab();
	$pdf->Cell(100, 10, "Order/Invoice Number:", 0, 0);
	$pdf->Cell(0, 10, $v['ord_number'], 0, 1);

	$pdf->Ln(20);
}

function RemittancePage()
{
	global $d, $v, $pdf, $conn;
	
	// Should section be printed, at all?
	if ($v['ord_closing_info'] == "N") return;
	
	$coupcount = 0;
	$a = $v['ord_due_from_seller'];
	if ($v['ord_cam'] == 6 && $v['ord_report_type'] == 'Escrow' && $a < 0) $a = 0;
	$b = $v['ord_due_from_buyer'];
	$c = $v['ord_admin_xfer_amt'];
	$dx = $v['ord_fee_balance_due'];
	
	// NOTE!  "ms" is already included in due from seller and "mb" is already included in due from buyer.
	//	"a" and "b" are manipulated below as needed.
	$ms = $v['ord_mstr_bal'];
	$mb = $v['ord_mstr_total'];

	// If in collection, zero the amount due from seller. This forces any coupons to reflect only the
	//	buyer amounts.
	if ($v['ord_owner_balances'] == "C") {
		$a = 0;		// owed to assn
		$ms = 0;	// owed to master
	}
	
	// Orders with electronic payment that have not been delivered still show a balance due.  As the actual charge
	// is not done until the order is approved and delivered, which is AFTER this report is generated, we have to
	// assume that the charge/credit will go through.
	
	if (OnlinePayment($v['ord_payment_method']) && ($v['ord_cc_hold'] > '' || $v['ord_cc_charge'] > '')) {
		$dx = 0;
	}
	
	// If nothing is due and this is a refi, don't print.
	if ($a == 0 && $b == 0 && $c == 0 && $dx == 0 && $ms == 0 && $mb == 0 && $v['ord_transfer'] == "N") return;
	
	
	// If there is a master assn, get the management firm info.
	$master_mgmt_firm = '';
	$master_mgmt_addr = '';
	$master_mgmt_csz  = '';
	$master_mgmt_link = $v['ca_master_mgmt_firm'];
	
	if ($master_mgmt_link > 0) {
		// Fetch management address if it applies.
//		$conn = ConnectDB();
		$sql = "SELECT * FROM management_firms WHERE mgmt_id = " . $master_mgmt_link;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("adiReportGenerator - Master Management Firm Query "
				. " - ord_id " . $v['ord_id'] . ": " . mysqli_error($conn));
			
		} elseif (mysqli_num_rows($qry) == 0) {
			trigger_error("adiReportGenerator - Master Management Firm Query "
				. " - ord_id " . $v['ord_id'] . ": No record returned for mgmt_id " . $master_mgmt_link);
			mysqli_free_result($qry);
			
		} else {
			$row = mysqli_fetch_assoc($qry);
			extract ($row);
			$master_mgmt_firm = $mgmt_company;
			$master_mgmt_addr = $mgmt_addr;
			$master_mgmt_csz  = $mgmt_city . ", " . $mgmt_state . "  " . $mgmt_zip;
			mysqli_free_result($qry);
		}
//		mysqli_close($conn);
	}
	
	if ($master_mgmt_firm == '') $master_mgmt_addr = "(Management Unknown)";

	if (stripos($_SERVER['DOCUMENT_ROOT'], "test") !== false
	||  stripos($_SERVER['DOCUMENT_ROOT'], "adinew") !== false) $testrun = true;
	else $testrun = false;

	$start1 = 25;		// each is 3-1/2 inches, 252 px.
	$start2 = 277;
	$start3 = 529;
	$thisStart = $start1;
	
	$_SESSION['sn_section'] = '';
	$_SESSION['sn_subsection'] = '';
	$_SESSION['sn_group'] = '';
	$_SESSION['sn_header'] = 'N';
	
	$pdf->AddPage();
	$pdf->SetFont('Arial','B', 14);
	
	if ($v['ord_transfer'] != "N" && $a == 0 && $b == 0 && $c == 0 && $ms == 0 && $mb == 0 && $dx == 0) {
		// This is a simple transfer with nothing due.  (Rare, but could happen.)
		$pdf->SetY($thisStart);
		$pdf->SetFont('Arial','B', 14);
		$pdf->Cell(0, 20, "Warranty Deed Delivery", "TB", 1);
		$pdf->SetY($thisStart);
		$pdf->SetFont('Arial','B', 9);
		$pdf->Cell(0, 20, "Include this coupon for identification.", "TB", 1, "R");
		
		$pdf->Ln(10);	
		RemittanceOrderInfo();
		$pdf->SetFont('Arial','B', 9);
		tab();
		$pdf->Cell(0, 12, "Send copy of Warranty Deed to:", 0, 1);
		$pdf->SetFont('Arial','', 11);
		
		$pdf->SetY($thisStart + 126);	// 1-3/4 from top line
		tab(20);
		$pdf->Cell(0, 12, $v['ca_name'], 0, 1);
		tab(20);
		$pdf->Cell(0, 12, "c/o " . $v['cam_name'], 0, 1);
		tab(20);
		$pdf->Cell(0, 12, $v['cam_addr'], 0, 1);
		tab(20);
		$txt = $v['cam_city'] . ", " . $v['cam_state'] . "  " . $v['cam_zip'];
		$pdf->Cell(0, 12, $txt, 0, 1);

		if ($testrun) {
			$y = $pdf->GetY();
			$pdf->SetY($thisStart + 145);
			$pdf->SetTextColor(255,0,0);
			$pdf->SetFont('', 'B');
			tab(3);
			$txt = "* Sample Only - Not Valid *";
			$pdf->Cell(0, 10, $txt, 0, 1);
			$pdf->SetTextColor(0,0,0);
		}
			
		$pdf->SetY($thisStart + 185);
		tab();
		$pdf->SetFont('', "I", 4);
		$txt = $v['ord_id'] . " / " . $v['ca_id'] . " / " . $v['home_id'] . " / " . $coupcount;
		$pdf->Cell(0, 12, $txt, 0, 1);
	
		$pdf->SetY($thisStart + 216);
		CutLine();
		
		// set for next coupon
		if ($thisStart == $start1) 		$thisStart = $start2;
		elseif ($thisStart == $start2)  $thisStart = $start3;
		
		// coupon for Master association warranty deed, if needed.
		if ($master_mgmt_link > 0) {
			$pdf->SetY($thisStart);
			$pdf->SetFont('Arial','B', 14);
			$pdf->Cell(0, 20, "Master Association Warranty Deed", "TB", 1);
			$pdf->SetY($thisStart);
			$pdf->SetFont('Arial','B', 9);
			$pdf->Cell(0, 20, "Include this coupon for identification.", "TB", 1, "R");
			
			$pdf->Ln(10);	
			RemittanceOrderInfo();
			$pdf->SetFont('Arial','B', 9);
			tab();
			$pdf->Cell(0, 12, "Send second copy of Warranty Deed to:", 0, 1);
			$pdf->SetFont('Arial','', 11);
			
			$pdf->SetY($thisStart + 126);	// 1-3/4 from top line
			
			$txt1 = $v['ca_master_name'];
			if ($master_mgmt_firm > '') $txt2 = "c/o " . $master_mgmt_firm;
			else $txt2 = '';
			$txt3 = $master_mgmt_addr;
			$txt4 = $master_mgmt_csz;
			
			tab(20);		
			$pdf->Cell(0, 12, $txt1, 0, 1);
			tab(20);
			$pdf->Cell(0, 12, $txt2, 0, 1);
			tab(20);
			$pdf->Cell(0, 12, $txt3, 0, 1);
			tab(20);
			$pdf->Cell(0, 12, $txt4, 0, 1);

			if ($testrun) {
				$y = $pdf->GetY();
				$pdf->SetY($thisStart + 145);
				$pdf->SetTextColor(255,0,0);
				$pdf->SetFont('', 'B');
				tab(3);
				$txt = "* Sample Only - Not Valid *";
				$pdf->Cell(0, 10, $txt, 0, 1);
				$pdf->SetTextColor(0,0,0);
			}
			
			$pdf->SetY($thisStart + 185);
			tab();
			$pdf->SetFont('', "I", 4);
			$txt = $v['ord_id'] . " / " . $v['ca_id'] . " / " . $v['home_id'] . " / " . $coupcount;
			$pdf->Cell(0, 12, $txt, 0, 1);
			
			$pdf->SetY($thisStart + 216);
			CutLine();
		}
		
		return;
	}
		
	// Attorney/Collection Agency Coupon
	// 	Don't adjust "a" for amount in "ms".  Attorney gets it all.
	//  Zero "ms" so that it won't be included in seller's coupon.
	
	if ($v['ord_owner_balances'] == 'P' && $a > 0) {
		
		$coupcount++;
			
		// Owner balance due goes to attorney.  Buyer balance due printed on separate coupon(s).
		// 	Don't adjust "a" for amount in "ms".  Attorney gets it all.
		//  Zero "ms" so that it won't be included on the master coupon.
		$ms = 0;
		
		$pdf->SetY($thisStart);
		$pdf->SetFont('Arial','B', 14);
		$pdf->Cell(0, 20, "Remittance Advice", "TB", 1);
		$pdf->SetY($thisStart);
		$pdf->SetFont('Arial','B', 9);
		$pdf->Cell(0, 20, "Include this coupon for identification.", "TB", 1, "R");
		$pdf->Ln(10);				
	
		$txt = "Current Owner Balance Due";
		$pdf->SetFont('Arial','B', 12);
		tab();
		$pdf->Cell(250, 15, $txt, "TB", 0, "L", true);
		
		$txt = "Payment is for Seller only.  No Buyer amounts are included. ";
		
		$pdf->SetFont('Arial','BI', 10);
		$pdf->Cell(0, 15, $txt, "TB", 1, "R", true);
		$pdf->Ln(5);
		
		RemittanceOrderInfo();
		
		$pdf->SetFont('Arial','B', 9);
		$txt = "Make check for $" . number_format($a, 2) . " payable to:";
		tab();
		$pdf->Cell(0, 12, $txt, 0, 1);
		
		// mailing address
		$pdf->SetY($thisStart + 126);	// 1-3/4 from top line
		$pdf->SetFont('Arial', '', 11);
		if ($v['atty_name'] > '') {
			tab(20);
			$pdf->Cell(0, 12, $v['atty_name'], 0, 1);
		}
		tab(20);
		$pdf->Cell(0, 12, $v['atty_company'], 0, 1);
		tab(20);
		$pdf->Cell(0, 12, $v['atty_addr'], 0, 1);
		if ($v['atty_city'] > '') {
			tab(20);
			$txt = $v['atty_city'] . ", " . $v['atty_state'] . "  " . $v['atty_zip'];
			$pdf->Cell(0, 12, $txt, 0, 1);
		}

		// sample message
		if ($testrun) {
			$y = $pdf->GetY();
			$pdf->SetY($thisStart + 145);
			$pdf->SetTextColor(255,0,0);
			$pdf->SetFont('', 'B');
			tab(3);
			$txt = "* Sample Only - Not Valid *";
			$pdf->Cell(0, 10, $txt, 0, 1);
			$pdf->SetTextColor(0,0,0);
		}
			
		$pdf->SetY($thisStart + 185);
		tab();
		$pdf->SetFont('', "I", 4);
		$txt = $v['ord_id'] . " / " . $v['ca_id'] . " / " . $v['home_id'] . " / " . $coupcount;
		$pdf->Cell(0, 12, $txt, 0, 1);
		
		// this one will always be #1 out of a max of 4.
		// cut line
		$pdf->SetY($thisStart + 216);
		CutLine();
		// set for next coupon
		if ($thisStart == $start1) 		$thisStart = $start2;
		elseif ($thisStart == $start2)  $thisStart = $start3;
		
		// $a to zero to prevent further processing for seller amounts.
		$a = 0;
	
	}
	
	// Remove any master fees from the regular ones.
	if ($a >= $ms) $a = $a - $ms;
	if ($b >= $mb) $b = $b - $mb;
			
	// combine what's left of a & b for amount due to CA.
	$tot = $a + $b;
	
	if ($tot > 0) {
	
		$coupcount++;
		
		$pdf->SetY($thisStart);
		$pdf->SetFont('Arial','B', 14);
		$pdf->Cell(0, 20, "Remittance Advice", "TB", 1);
		$pdf->SetY($thisStart);
		$pdf->SetFont('Arial','B', 9);
		if ($v['ord_transfer'] != "N" && $c == 0 && $dx == 0) {
			$txt = "Include this coupon and copy of Warranty Deed."; 
		} else {
			$txt = "Include this coupon for identification.";
		}
		$pdf->Cell(0, 20, $txt, "TB", 1, "R");
		
		$pdf->Ln(10);				
		tab();
		
		$pdf->SetFont('Arial','B', 12);
		$pdf->Cell(250, 15, $txt, "TB", 0, "L", true);
		if ($v['ord_owner_balances'] == "C" || $v['ord_owner_balances'] == "P") {
			$txt = "Payment is for Buyer only.  No Seller amounts are included. ";
		} elseif ($a > 0 && $b > 0) {
			$txt = "Includes both Buyer and Seller amounts due.";
		} else {
			$txt = "";
		}
		$pdf->SetFont('Arial','BI', 10);
		$pdf->Cell(0, 15, $txt, "TB", 1, "R", true);
		
		$pdf->Ln(5);

		RemittanceOrderInfo();

		$pdf->SetFont('Arial','B', 9);
		tab();
		$txt = "Make check for $" . number_format($tot, 2);
		if ($v['ord_ca'] == 1117) $txt .= " + Capitalization Fee";
		$txt .= " payable to:";
		$pdf->Cell(0, 12, $txt, 0, 1);
		
		$pdf->SetY($thisStart + 126);	// 1-3/4 from top line
		$pdf->SetFont('Arial', '', 11);
		
		tab(20);
		$pdf->Cell(0, 12, $v['ca_name'], 0, 1);
		tab(20);
		$pdf->Cell(0, 12, "c/o " . $v['cam_name'], 0, 1);
		
		tab(20);
		$pdf->Cell(0, 12, $v['cam_addr'], 0, 1);
		
		tab(20);
		$txt = $v['cam_city'] . ", " . $v['cam_state'] . "  " . $v['cam_zip'];
		$pdf->Cell(0, 12, $txt, 0, 1);

		if ($testrun) {
			$y = $pdf->GetY();
			$pdf->SetY($thisStart + 145);
			$pdf->SetTextColor(255,0,0);
			$pdf->SetFont('', 'B', '');
			tab(3);
			$txt = "* Sample Only - Not Valid *";
			$pdf->Cell(0, 10, $txt, 0, 1);
			$pdf->SetTextColor(0,0,0);
		}
			
		$pdf->SetY($thisStart + 185);
		tab();
		$pdf->SetFont('', "I", 4);
		$txt = $v['ord_id'] . " / " . $v['ca_id'] . " / " . $v['home_id'] . " / " . $coupcount;
		$pdf->Cell(0, 12, $txt, 0, 1);

		// This one can only be 1 or 2 of 4.
		// cut line
		$pdf->SetY($thisStart + 216);
		CutLine();
		// Set vertical location for next coupon.
		if ($thisStart == $start1) 		$thisStart = $start2;
		elseif ($thisStart == $start2)  $thisStart = $start3;
	}
	
	// coupon for master association.
	$tot = $ms + $mb;
	if ($tot > 0) {
	
		$coupcount++;
		
		$pdf->SetY($thisStart);
		$pdf->SetFont('Arial','B', 14);
		$pdf->Cell(0, 20, "Remittance Advice", "TB", 1);
		$pdf->SetY($thisStart);
		$pdf->SetFont('Arial','B', 9);
		if ($v['ord_transfer'] == "N") $txt = "Include this coupon for identification.";
		else $txt = "Include this coupon and copy of Warranty Deed."; 
		$pdf->SetY($thisStart);
		$pdf->Cell(0, 20, $txt, "TB", 1, "R");
		
		$pdf->Ln(10);				
		tab();
		$txt = "Amount Due to Master Association";
		$pdf->SetFont('Arial','B', 12);
		$pdf->Cell(250, 15, $txt, "TB", 0, "L", true);
		if ($v['ord_owner_balances'] == "C" || $v['ord_owner_balances'] == "P") {
			$txt = "Payment is for Buyer only.  No Seller amounts are included. ";
		} elseif ($ms > 0 && $mb > 0) {
			$txt = "Includes both Buyer and Seller amounts due.";
		} else {
			$txt = "";
		}
		$pdf->SetFont('Arial','BI', 10);
		$pdf->Cell(0, 15, $txt, "TB", 1, "R", true);
		$pdf->Ln(5);
		
		RemittanceOrderInfo();

		tab();
		$pdf->SetFont('Arial', 'B', 9);
		$txt = "Make check for $" . number_format($tot, 2) . " payable to:";
		$pdf->Cell(0, 12, $txt, 0, 1);
		
		$pdf->SetY($thisStart + 126);	// 1-3/4 from top line
		$pdf->SetFont('Arial', '', 11);
		
		$txt1 = $v['ca_master_name'];
		if ($master_mgmt_firm > '') $txt2 = "c/o " . $master_mgmt_firm;
		else $txt2 = '';
		$txt3 = $master_mgmt_addr;
		$txt4 = $master_mgmt_csz;
		
		tab(20);		
		$pdf->Cell(0, 12, $txt1, 0, 1);
		tab(20);
		$pdf->Cell(0, 12, $txt2, 0, 1);
		tab(20);
		$pdf->Cell(0, 12, $txt3, 0, 1);
		tab(20);
		$pdf->Cell(0, 12, $txt4, 0, 1);

		if ($testrun) {
			$y = $pdf->GetY();
			$pdf->SetY($thisStart + 145);
			$pdf->SetTextColor(255,0,0);
			$pdf->SetFont('', 'B');
			tab(3);
			$txt = "* Sample Only - Not Valid *";
			$pdf->Cell(0, 10, $txt, 0, 1);
			$pdf->SetTextColor(0,0,0);
		}
			
		$pdf->SetY($thisStart + 185);
		tab();
		$pdf->SetFont('', "I", 4);
		$txt = $v['ord_id'] . " / " . $v['ca_id'] . " / " . $v['home_id'] . " / " . $coupcount;
		$pdf->Cell(0, 12, $txt, 0, 1);
		
	
		// This one could be 1, 2, or 3.
		// 1= No atty coupon, no regular fees to CA but master fees due.
		// 2= Either atty or assn, but not both.
		// 3= Atty, CA, and Master.
		
		if ($coupcount == 3) {
			// see if anything is due to management.  If so, another page is needed.
			// don't move down, don't print cut line.
			if ($c + $dx > 0) {
				$pdf->AddPage();
				$thisStart = $start1;
			}
			
		} else {
			// Not last one on this page.  Move down and add cut line.
			$pdf->SetY($thisStart + 216);
			CutLine();
			// Set vertical location for next coupon.
			if ($thisStart == $start1) 		$thisStart = $start2;
			elseif ($thisStart == $start2)  $thisStart = $start3;
		}
	}
	
	
	// Coupon for amounts due to management.
	$tot = $c + $dx;
	if ($tot > 0) {
	
		$coupcount++;
		
		$pdf->SetY($thisStart);
		$pdf->SetFont('Arial','B', 14);
		$pdf->Cell(0, 20, "Remittance Advice", "TB", 1);
		$pdf->SetY($thisStart);
		$pdf->SetFont('Arial','B', 9);
		if ($v['ord_transfer'] == "N") $txt = "Include this coupon for identification.";
		else $txt = "Include this coupon and copy of Warranty Deed."; 
		$pdf->SetY($thisStart);
		$pdf->Cell(0, 20, $txt, "TB", 1, "R");
		
		$pdf->Ln(10);				
		tab();
		$txt = "Amount Due to Management";
		$pdf->SetFont('Arial','B', 12);
		$pdf->Cell(0, 14, $txt, "TB", 1, "L", true);
		$pdf->Ln(5);
		
		RemittanceOrderInfo();

		tab();
		$pdf->SetFont('Arial', 'B', 9);
		$txt = "Make check for $" . number_format($tot, 2) . " payable to:";
		$pdf->Cell(0, 12, $txt, 0, 1);
		
		$pdf->SetY($thisStart + 126);	// 1-3/4 from top line
		$pdf->SetFont('Arial', '', 11);
		
		$txt1 = $v['ord_admin_xfer_payee'];
		if (strlen($txt1) < 3) $txt1 = $v['cam_name'];
		$txt2 = $v['cam_addr'];
		$txt3 = $v['cam_city'] . ", " . $v['cam_state'] . "  " . $v['cam_zip'];			

		if ($v['ca_closing_xfer_link'] > 0) {
			// Fetch management address if it applies.
//			$conn = ConnectDB();
			$sql = "SELECT * FROM management_firms WHERE mgmt_id = " . $v['ca_closing_xfer_link'];
			$qry = mysqli_query($conn, $sql);
			if (!$qry) {
				// do nothing
			} elseif (mysqli_num_rows($qry) != 1) {
				mysqli_free_result($qry);
			} else {
				$row = mysqli_fetch_assoc($qry);
				extract ($row);
				$txt1 = $mgmt_company;
				$txt2 = $mgmt_addr;
				$txt3 = $mgmt_city . ", " . $mgmt_state . "  " . $mgmt_zip;
				mysqli_free_result($qry);
			}
//			mysqli_close($conn);
		}
		tab(20);		
		$pdf->Cell(0, 12, $txt1, 0, 1);
		tab(20);
		$pdf->Cell(0, 12, $txt2, 0, 1);
		tab(20);
		$pdf->Cell(0, 12, $txt3, 0, 1);

		if ($testrun) {
			$y = $pdf->GetY();
			$pdf->SetY($thisStart + 145);
			$pdf->SetTextColor(255,0,0);
			$pdf->SetFont('', 'B');
			tab(3);
			$txt = "* Sample Only - Not Valid *";
			$pdf->Cell(0, 10, $txt, 0, 1);
			$pdf->SetTextColor(0,0,0);
		}
			
		$pdf->SetY($thisStart + 185);
		tab();
		$pdf->SetFont('', "I", 4);
		$txt = $v['ord_id'] . " / " . $v['ca_id'] . " / " . $v['home_id'] . " / " . $coupcount;
		$pdf->Cell(0, 12, $txt, 0, 1);
	
		// This one could be 1, 2, 3, or 4.
		// If 3, don't add cut line, don't reposition.
		if ($coupcount != 3) {
			// Not last one on this page.  Move down and add cut line.
			$pdf->SetY($thisStart + 216);
			CutLine();
		}
		
		$pdf->SetFont('Arial', '', 8);
	}
	
	$_SESSION['sn_header'] = 'Y';
}

function ReportFees()
{
	global $pdf, $d, $v;
	$amtDue = $v['ord_fee_balance_due'];
	if ($amtDue <= 0 || OnlinePayment($v['ord_payment_method'])) return;
	
	NewSection("Report Fee Required");
	tab();
	$txt = "There are unpaid charges for this report of $" . number_format($amtDue, 2)
		 . ".  Property transfer cannot take place until this fee has been paid.  Please "
		 . "remit using the coupon below.";
	$pdf->MultiCell(0, 9, $txt, 0, "L");
	$pdf->Ln(50);
	tab();
	$txt = "Amount Due to Management";
	$pdf->SetFont('Arial','B', 12);
	$pdf->Cell(0, 14, $txt, "TB", 1, "L", true);
	$pdf->Ln(5);
	
	RemittanceOrderInfo();

	tab(2);
	$pdf->SetFont('Arial', 'B', 9);
	$txt = "Make check for $" . number_format($amtDue, 2) . " payable to:";
	$pdf->Cell(0, 12, $txt, 0, 1);
	$pdf->Ln(5);
	
	$txt1 = $v['cam_name'];
	$txt2 = $v['cam_addr'];
	$txt3 = $v['cam_city'] . ", " . $v['cam_state'] . "  " . $v['cam_zip'];			
	$pdf->SetFont('Arial', '', 8);
	
	tab(5);
	$pdf->Cell(0, 10, $txt1, 0, 1);
	tab(5);
	$pdf->Cell(0, 10, $txt2, 0, 1);
	tab(5);
	$pdf->Cell(0, 10, $txt3, 0, 1);
	
	$pdf->SetFont('', "I", 4);
	$txt = $v['ord_id'] . " / " . $v['ca_id'] . " / " . $v['home_id'];
	$pdf->Cell(0, 10, $txt, 0, 1, "R");

	tab();
	$pdf->SetFont('Arial', "B", 8);
	$txt = "Include this coupon for identification.";
	$pdf->Cell(0, 10, $txt, 0, 1, "C");
	$pdf->SetFont('Arial', '', 8);
	$_SESSION['sn_section'] = '';
	$pdf->AddPage();			

}

function ReportInfo($rpt='')
{
	global $d, $v, $pdf, $version_id;
	NewSection("Report Information", 120);
	tab();
	$pdf->Cell(75, 10, 'Ordered By:');
	$pdf->Cell(210, 10, $v['ord_rqstr_name']);
	$pdf->Cell(50, 10, 'Phone:');
	$pdf->Cell(0, 10, $v['ord_rqstr_phone'], 0, 1);
	tab();
	$pdf->Cell(75, 10, 'Company:');
	$pdf->Cell(210, 10, $v['ord_rqstr_company']);
	$pdf->Cell(50, 10, 'Email:');
	$pdf->Cell(0, 10, $v['ord_rqstr_email'], 0, 1);
	
	$pdf->Ln(5);
	tab();
	$txt = $v['ord_ship_method'];
	$pdf->Cell(75, 10, 'Delivery Method:');
	$pdf->Cell(0, 10, $txt, 0, 1);
	$pdf->Ln(3);
	if ($txt == "Email") {
		tab();
		$txt = $v['ord_ship_email'];
		if (!$txt > '') $txt = $v['ord_rqstr_email'];
		if ($v['ord_addl_emails'] > '') $txt .= ';' . $v['ord_addl_emails'];
		$pdf->Cell(75, 10, 'Send To:');
		$pdf->MultiCell(0, 9, $txt, 0, "L");
		$pdf->Ln(2);
	} else {
		tab();
		if ($txt == "Office Pickup") $txt = "Hold For:";
		else $txt = "Ship To:";
		$pdf->Cell(75, 10, $txt);
		$myX = $pdf->GetX();
		$pdf->Cell(0, 10, $v['ord_ship_name'], 0, 1);
		$txt = $v['ord_ship_extra'];
		if ($txt > '') { 
			$pdf->SetX($myX);
			$pdf->Cell(0, 10, $txt, 0, 1);
		}
		$txt = $v['ord_ship_addr'];
		if ($txt > '') { 
			$pdf->SetX($myX);
			$pdf->Cell(0, 10, $txt, 0, 1);
		}
		$txt = $v['ord_ship_city'];
		if ($txt > '' && $v['ord_ship_state'] > '') $txt .= ", " . $v['ord_ship_state'];
		$txt = trim($txt .= "  " . $v['ord_ship_zip']);
		if ($txt > '') {
			$pdf->SetX($myX);
			$pdf->Cell(0, 10, $txt, 0, 1);
		}
		$txt = $v['ord_ship_country'];
		if ($txt > '') {
			$pdf->SetX($myX);
			$pdf->Cell(0, 10, $txt, 0, 1);
		}
		$txt = $v['ord_ship_phone'];
		if ($txt > '') {
			tab();
			$pdf->Cell(75, 10, "Phone:");
			$pdf->Cell(0, 10, $txt);
		}
		$txt = $v['ord_ship_email'];
		if ($txt > '') {
			tab();
			$pdf->Cell(75, 10, "Email:");
			$pdf->Cell(0, 10, $txt, 0, 1);
		}
		$txt = $v['ord_ship_tracking'];
		if ($txt > '') {
			tab();
			$pdf->Cell(75, 10, "Tracking #:");
			$pdf->Cell(0, 10, $txt, 0, 1);
		}
	}
	
	if ($rpt != "CAInfo" && $rpt != "Occupancy") {
		$pdf->Ln(5);
		TestNewPage(100);
		tab();
		$tst = $v['ca_name'];
		if (substr($tst, strlen($tst) - 1, 1) == ".") $tst = substr($tst, 0, strlen($tst) - 1);
		$txt = "This report was issued by " . $v['cam_name'] . " on behalf of " . $tst 
			 . ".  Questions regarding its content should be directed to:";
		$pdf->MultiCell(0, 9, $txt, 0, "L");
		$pdf->Ln(2);
		
	// CUSTOM LOGIC FOR CWD GROUP	
		$unfull = '';
		$uemail = '';
		$uphone = '';
	
		if ($v['ord_cam'] == 6 && $_SESSION['sn_user_type'] != "System Admin") {
			$unfull 	= $_SESSION['sn_user_short_name'];
			$uphone 	= $_SESSION['sn_user_phone_pri'];
			$uemail	= $_SESSION['sn_user_email'];
		}
		
		if (strlen($unfull) == 0) {
			$unfull = $v['cam_primary_name'];
			$uphone = $v['cam_primary_phone'];
			$uemail = $v['cam_primary_email'];
		}
		tab();
		$pdf->Cell(0, 10, $unfull, 0, 1, "C");
		tab();
		$pdf->Cell(0, 10, $uphone, 0, 1, "C");
		tab();
		$pdf->Cell(0, 10, $uemail, 0, 1, "C");
	} // end of not CAInfo or Occupancy
	
	$pdf->SetFont('', "I", 4);
	$pdf->Cell(50, 5, "Ver. " . $version_id);
	$txt = $v['ord_id'] . " / " . $v['ca_id'] . " / " . $v['home_id'];
	$pdf->Cell(0, 5, $txt, 0, 1, "R");
	
	tab();
	$pdf->SetFont('Arial', "I", 6);
	$txt = "Created using software provided by ResaleDocPro, (877) 278-5188.";
	$pdf->Cell(0, 10, $txt , 0, 0, "C");

	$pdf->SetFont('', '', 8);
	$_SESSION['sn_section'] = "";
	
}

function SettlementPage($rpt="")
{
	// Prints the Settlement Page and, if needed, the remittance page.
	
	global $d, $v, $pdf;
	
	// NOTE: You should not be here unless ord_closing_info == "Y".
	if ($v['ord_closing_info'] == "N") return;
	
	$a = $v['ord_due_from_seller'];
	$b = $v['ord_due_from_buyer'];
	$c = $v['ord_admin_xfer_amt'];
	$dx = $v['ord_fee_balance_due'];
	$ms = $v['ord_mstr_bal'];
	$mb = $v['ord_mstr_total'];
	
	// Adjust amounts due.
	
	// If refi, clear buyer amounts and admin xfer fee.
	if ($v['ord_transfer'] == "N") {
		$b = 0;
		$c = 0;
		$mb = 0;
	}
			
	// If in collection, any master bal due from buyer is sent to the attorney.
	//	It should not be included in other checks. Otherwise, subtract the
	//	master amounts from a & b so amount due to master is shown separately.
	if ($v['ord_owner_balances'] == "C" || $v['ord_owner_balances'] == "P") {
		$ms = 0;
	}
	
	// Master fees are already included in buyer and seller amounts. Separate them.	
	if ($a >= $ms) $a = $a - $ms;
	if ($b >= $mb) $b = $b - $mb;

	// Orders with electronic payment that have not been delivered still show a balance due.  As the actual charge
	// is not done until the order is approved and delivered, which is AFTER this report is generated, we have to
	// assume that the charge/credit will go through.
	if (OnlinePayment($v['ord_payment_method']) && ($v['ord_cc_hold'] > '' || $v['ord_cc_charge'] > '')) {
		$dx = 0;
	}
	
	$cam = $v['cam_id'];
	if ($cam == 6) {
		$txt = "Please be advised that CWD Group will not refund to sellers for 1) credits left on their former unit's account at closing, 2) in the event of a cessation of a special assessment in process, amounts paid in advance by the seller, or 3) any refunded portion of a prior special assessment.  Monthly and special assessments are assessments against the units, not the individual owners.  Credit amounts reported at the time of closing should be added to the Seller's proceeds; anticipated refunds should be negotiated via the Purchase and Sale Agreement.";
		$pdf->SetFont('Arial', "BI", 8);
		$pdf->MultiCell(0, 9, $txt, 0, "C");
		
		$txt = "Future and retroactive increases in monthly assessments approved after this Report is issued are the new owner's responsibility.";
		$pdf->Ln(8);
		$pdf->MultiCell(0, 9, $txt, 0, "C");
		
		$pdf->SetFont('Arial', '', 8);
	}
	
	if ($v['cam_type'] == "C") {
		$txt = "FDCPA SECTION 807, SUBSECTION (11):  This is an attempt to collect a debt, by a debt collector.  Any information obtained will be used for that purpose.";
		$pdf->SetFont('Arial', "BI", 9);
		$pdf->MultiCell(0, 9, $txt, 0, "C");
		$pdf->SetFont('Arial', '', 8);
	}
	
	if ($rpt == "Demand") {	
		OwnerBalances($rpt);
		return;
	} else {
		NewSection("Closing/Settlement Information");
	}
	
	if ($a == 0 && $b == 0 && $c == 0 && $dx == 0 && $v['ord_owner_balances'] == "Y") {
		$txt = "There are no amounts due from the ";
		if ($v['ord_transfer'] == "Y") $txt .= "seller or the buyer";
		else $txt .= "owner";
		$txt .= ", and no fees are due to management for this closing.";
		tab(1);
		$pdf->SetFont('Arial', 'B', 9);
		$pdf->Cell(0, 10, $txt, 0, 1);
		if ($v['ord_transfer'] == "Y") {
			$txt = "After closing, please use the coupon provided to forward a copy of the warranty deed to management.";
			tab(1);
			$pdf->Cell(0, 10, $txt, 0, 1);
		}
		$pdf->SetFont('Arial', '', 8);
		
		if ($v['ord_show_closing_msg'] == "Y") {
			ClosingNotes();
		}
	
		return;
	}
	
	if ($v['ord_show_closing_msg'] == "Y") {
		ClosingNotes();
	}
	
	if ($v['ord_owner_balances'] != "N") {
		OwnerBalances($rpt);
	}
	
	if (($rpt == "ACCert" || $rpt == "Demand") && $v['ord_owner_balances'] == "C") {
		// don't do anything
	} else {
		DueFromBuyer($rpt);
	}
	
	if ($v['ord_proration_text'] > '') {
		SubSection("Proration & Related Information");
		tab(2);
		$pdf->MultiCell(0, 9, $v['ord_proration_text'], 0, "L");
		$pdf->Ln(5);
	}

	if ($c > 0 || $dx > 0) {
		SubSection("Amounts Due to Management - Paid by Buyer");
		// Add "Amount" to section header.
		$y = $pdf->GetY();  // save postion
		$pdf->SetY($y - 13);
		$pdf->SetFont('Arial', 'B', 8);
		$pdf->SetX(485);
		$pdf->Cell(75, 10, "Amount", 0, 1, "R");
		$pdf->SetY($y);
		$pdf->SetFont('Arial', '', 8);
		if ($c > 0) {
			tab(2);
			$pdf->Cell(425, 10, "Management's fee for updating owner records:");
			$pdf->Cell(75, 10, "$" . number_format($c, 2), 0, 1, "R");
			$pdf->Ln(2);
		}
		if ($dx > 0) {
			tab(2);
			$pdf->Cell(425, 10, "Remaining balance due for report charges:");
			$pdf->Cell(75, 10, "$" . number_format($dx, 2), 0, 1, "R");
			$pdf->Ln(2);
		}
		
		$totalamt = $c + $dx;
		$pdf->Ln(2);
		tab(2);
		$pdf->Cell(450, 2, '');
		$pdf->Cell(50, 2, '', "T", 1);
	
		$pdf->SetFont('Arial', 'B', 8);
		$txt = '';
	
		$txt .= "Total due to management:";
		tab(2);
		$pdf->Cell(425, 10, $txt, 0, 0);
		$pdf->Cell(75, 10, "$" . number_format($totalamt, 2), 0, 1, "R");
		
		$pdf->Ln(3);
		$pdf->SetFont('Arial', '', 8);
	}
	
	
	SubSection("Settlement Payments Required");
/*
	THIS SECTION CONTAINS SPECIAL LOGIC FOR CMG (492).
	
	2019-08-03
		Removed special logic for AMS and RMI.
	2015-09-29
		Special text for CMG Club Aliante, CA 1117. 
	2015-06-22
		RMI: For Villages sub-associations (1121 & 1129-1132), do not show payments due 
			to master separately.		
	2015-01-15
		"(a)", "(b)", etc. are now incremented versus being assigned to a particular balance
			to allow for separate remittance for Master Association.
*/

// see if anything is due.
	$nothingdue = ($a <= 0 && $b <= 0 && $c <= 0 && $dx <= 0 && $ms <= 0 && $mb <= 0);
	
// Set ASCII code for starting letter (a);
	$item = 97;		

/*	
	ord_owner_balances:
		Y = Print balances payable to association.
		N = Don't print any balances
		P = Print payable to agency
		C = Contact agency
*/
		
// if in collection, due from buyer and due from seller are on separate lines with
//	due to atty (a) and due to CA (b) shown separately.  If not in collection, all
//	amounts due to CA are included on first line.
	$txt = '';
	
	$payee = $v['ca_name'];
	
	if ($nothingdue && $v['ord_ca'] != 1117) {
		// CMG ca 1117 needs to print even if nothing due
		if ($v['ord_owner_balances'] == "C") {
			$txt .= "Contact the attorney/collection agency for the amounts to remit to the association.";
		} elseif ($v['ord_owner_balances'] == "P") {
			$txt .= "Confirm the amounts due to the association with the collection agency/attorney just prior to closing.";
		} else {
			$txt .= "No payments are due to the association or management for this closing.";
		}
		
		if ($v['ord_transfer'] == "Y") {
			$txt .= " Use coupon to send copy of warranty deed.";
		}	

	} elseif ($v['ord_owner_balances'] == "C") {
		$txt .= "Contact the attorney/collection agency shown above for amounts due to the association from the seller.";
		
	} elseif ($v['ord_owner_balances'] == 'P') {
		if ($v['cam_type'] == "C") {
			$payee = $v['cam_name'];
		} else {
			$payee = $v['atty_company'];
		}
	} else {
		$a = $a + $b;
		$b = 0;
	}
	// remove any period from end of payee
	if (substr($payee, strlen($payee)-1) == ".") $payee = substr($payee, 0, strlen($payee) - 1);
	
	// build line to be printed.
	if ($txt == '' && ($a > 0 || ($v['ord_ca'] == 1117 && $b == 0))) {
		$txt = "Make check for $" . number_format($a, 2);
		if ($v['ord_ca'] == 1117 && $b == 0) $txt .= " + Capitalization Fee";
		$txt .= " payable to " . $payee . ".  Include the remittance coupon.";
		$txt = "(" . CHR($item) . "): " . $txt;
		$item++;
	}
	// print line if needed.
	if ($txt > '') {
		tab(2);
		$pdf->Cell(0, 12, $txt, 0, 1);
	}	

// b is only printed if separated from a, above.			
	if ($b > 0 || ($v['ord_ca'] == 1117 && $a == 0)) {
		$txtCA = $v['ca_name'];
		if (substr($txt, strlen($txt)-1) == ".") {
			$txt = substr($txt, 0, strlen($txt) - 1);
		}				
		$txt = "(" . CHR($item) . "): Make check for $" . number_format($b, 2);
		if ($v['ord_ca'] == 1117) $txt .= " + Capitalization Fee";
		$txt .= " payable to " . $txtCA . ".  Include the remittance coupon.";
		tab(2);
		$pdf->Cell(0, 12, $txt, 0, 1);
		$item++;
	}

// master line only printed if needed.
	$m = $ms + $mb;			
	if ($m > 0) {
		$txt = $v['ca_master_name'];
		if (substr($txt, strlen($txt)-1) == ".") {
			$txt = substr($txt, 0, strlen($txt) - 1);
		}				
		$txt = "(" . CHR($item) . "): Make check for $" . number_format($m, 2)
			 . " payable to " . $txt . ".";
		if ($v['ord_transfer'] == "Y") $txt .= " Include coupon and copy of the Warranty Deed.";
		tab(2);
		$pdf->Cell(0, 12, $txt, 0, 1);
		$item++;
	}	
			
// last line is for management fees.		
	$tot = $c + $dx;
	if ($tot > 0) {
		$txt = '';
		$txt2 = $v['ord_admin_xfer_payee'];
		if (substr($txt2, strlen($txt2)-1) == ".") {
			$txt2 = substr($txt2, 0, strlen($txt2) - 1);
		}				
		$head_mgmt = "(" . CHR($item) . ")";
		$item++;
		$txt = $head_mgmt . ": Make check for $" . number_format($tot, 2)
			. " payable to " . $txt2 . ".";
		if ($v['ord_transfer'] == "Y") $txt .= "  Include coupon and copy of the Warranty Deed.";
		tab(2);
		$pdf->Cell(0, 12, $txt, 0, 1);
	}
	
// add line about coupons.	
	if ($nothingdue && $v['ord_transfer'] == "N") {
		// don't print this line
	} else {
		$pdf->Ln(6);
		tab(2);
		$pdf->SetFont('', 'BI', '9');
		$pdf->Cell(0, 10, "See last page for remittance addresses and coupons.", 0, 0, "C");
	}
	
// reset everything and go to next page.	
	$pdf->SetFont('Arial', '', 8);
	$_SESSION['sn_section'] = '';
	$_SESSION['sn_subsection'] = '';
	$_SESSION['sn_group'] = '';
	$pdf->AddPage();
	
}
	
	
// UTILITY FUNCTIONS
function Box($size=9, $checked=false, $grey=false)
{
	global $pdf;
	
	if ($checked === true) $txt = "x";
	else $txt = "";
	
	$pdf->Cell($size, $size, $txt, 1, 0, "C", $grey);
	$pdf->SetX($pdf->GetX() + 3); 
	
}

function CutLine()
{		
	global $pdf;
	$pdf->SetFont('Arial', '', 6);
	$txt = '';
	for ($x=1; $x<72; $x++) { $txt .= "- ";	}
	$txt .= " Cut Here ";
	for ($x=1; $x<72; $x++) { $txt .= " -";	}
	$pdf->Ln(10);
	$pdf->Cell(0, 6, $txt, 0, 1, "C");
}

function GetDataArray($tbl='', $key='', $keyval='')
{
	global $conn;
	
	$myary = array();	

	if ($_SESSION['sn_error'] > '') return $myary;
	
	$sql2 = "SELECT * FROM " . $tbl . " WHERE " . $key . " = " . $keyval;
	$qry2 = mysqli_query($conn, $sql2);
	if (!$qry2) {
		$_SESSION['sn_error'] = "GetData: Unable to retrieve data from table " . $tbl . ". Key=" . $key . " Value=" . $keyval . "\n";
		
	} elseif (mysqli_num_rows($qry2) == 0) {
		$_SESSION['sn_error'] = "GetData: No record returned from table " . $tbl . ". Key=" . $key . " Value=" . $keyval . "\n";
		mysqli_free_result($qry2);
		
	} else {
		$myary = mysqli_fetch_assoc($qry2);
		mysqli_free_result($qry2);
	} 

	return $myary;
}
		
function GetDescArray($tbl='')
{
	global $conn;
	
	$myary = array();
	if ($_SESSION['sn_error'] > '') return $myary;
	
	$sql2 = 'SHOW FULL COLUMNS FROM ' . $tbl;
	$qry2 = mysqli_query($conn, $sql2);
	if (!$qry2) {
		$_SESSION['sn_error'] = "GetQuestionsAry: Error retrieving question list for table `" . $tbl . "`." ;

	} elseif (mysqli_num_rows($qry2) == 0) {
		$_SESSION['sn_error'] = "GetQuestionsAry: No records returned for table `" . $tbl . "`." ;

	} else {
		while ($row2 = mysqli_fetch_row($qry2)) {
			$myary[$row2[0]] = $row2[8];
		}
	}
//	mysqli_close($conn2);
	return $myary;
}

function GetInterval($int="Error!")
{
	global $conn, $aryInt;
	
	if ($int == "Error!") {
		$_SESSION['sn_error'] = "No interval code passed to GetInterval().";
		return $int;
	}
	if (!isset($aryInt)) {
		$aryInt = array();
//		$conn = ConnectDB();
		$sql = "SELECT lu_value, lu_text FROM lu_interval ORDER BY lu_value";
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			mysqli_close($conn);
			$_SESSION['sn_error'] = "Unable to get intervals.";
			return;
		}
		while($row = mysqli_fetch_row($qry)) {
			$aryInt[$row[0]] = $row[1];
		}
		mysqli_free_result($qry);
//		mysqli_close($conn);
	}
	if ($aryInt[$int] == "(Select)") return "(unknown)";
	return $aryInt[$int];
}

function GetOrderData($ordid=0)
{	
	global $d, $v, $lender_name, $upload_bank, $conn;
	
	$ary = GetDataArray("orders", "ord_id", $ordid);
	if ($_SESSION['sn_error'] > '') return;

	$v = array_merge($v, $ary);

	// assign values to fields used later in this function.
	$ord 	= $ary['ord_id'];
	$cam 	= $ary['ord_cam'];
	$ca  	= $ary['ord_ca'];
	$home	= $ary['ord_home'];
	$prod	= $ary['ord_prod_id'];
	$type   = $ary['ord_report_type'];
	$form	= $ary['ord_report_form'];
	$addn	= $ary['ord_adden_id'];
	$lendid = $ary['ord_lender_id'];
	$insp	= $ary['ord_inspect_id'];
	
	$ary = GetDescArray("orders");
	if ($_SESSION['sn_error'] > '') return;
	$d = array_merge($d, $ary);

	for ($x = 0; $x <= 17; $x++) {
		$tbl = '';
		$fld = '';
		$val = 0;
		switch ($x) {
			case 0:
				$tbl = "cam";
				$fld = "cam_id";
				$val = $cam;
				break;
			case ($x >= 1 && $x <= 9):
				$tbl = "ca" . $x;
				$fld = "ca_id";
				$val = $ca;
				break;
			case 10:
				$tbl = "products";
				$fld = "prod_id";
				$val = $prod;
				break;
			case 11:
				$tbl = "homes";
				$fld = "home_id";
				$val = $home;
				break;
			case 12:
				$val = $v['ca_collections'];
				if ($val < 1) {	// no attorney has been selected.
					$v['atty_company'] = "(No attorney/agency selected.)";
					$v['atty_addr'] = '(Contact management for more information.)';
					$v['atty_city'] = '';
					$v['atty_state'] = '';
					$v['atty_zip'] = '';
					$v['atty_phone'] = '';
					$v['atty_fax'] = '';
					$v['atty_email'] = '';
					$v['atty_URL'] = '';
				} else {
					$tbl = "attorneys";
					$fld = "atty_id";
				}
				break;
				
			case 13:
				$val = $v['ca_manager'];
				if ($val > 0) {
					$tbl = "users";
					$fld = "user_id";
				}
				break;
				
			case 14:
				if ($type == "Custom") {
					switch ($form) {
						// none right now
					default: break;
					}
				}
				break;
				
			case 15:
				if ($addn > '') {
					/* 
						Data for addendums is extracted as needed.
					*/
				}
				break;
				
			case 16:
				$v['lender_name'] = '';
				$v['uploads_bank'] = '';
				$v['lender_table'] = '';
				
				if ($lendid < 0) {
					// nothing to do.
					
				} elseif ($lendid == 0) {
					// manual form.
					$tbl = "lender_uploads";
					$fld = "uploads_ord";
					$val = $ord;
					
				} else {
					// automated or programmed forms.
					$tbl = "lender_forms";
					$fld = "lender_id";
					$val = $lendid;
				}
				break;
				
			case 17:
				if ($insp > -1) {
					$tbl = "inspections";
					$fld = "insp_id";
					$val = $insp;
				} else {
					$v['insp_done_date'] = '';
					$v['insp_report'] = "N";
				}
				break;
				
			default:
				// don't do anything
				break;
		}
		
		if ($x < 11 && $val < 1) {
			$_SESSION['sn_error'] = "Invalid record ID for table " . $tbl . ". Cannot continue.";
			return;
		}
		
		if ($x == 11 && $val < 1 && $v['ord_report_type'] != "CADocs") {
			$_SESSION['sn_error'] = "Missing/invalid home ID.";
			return;
		}
		
		if (!strlen($val) > 0) $val = 0;
		elseif (is_numeric($val) && $val < 1) $val = 0;
		
		if ($tbl > '' && $val > 0) {
			$ary = GetDataArray($tbl, $fld, $val);
			if ($_SESSION['sn_error'] > '') return;
			$v = array_merge($v, $ary);
	
			$ary = GetDescArray($tbl);
			if ($_SESSION['sn_error'] > '') return;
			$d = array_merge($d, $ary);
		}
	}

	// Build 10% text.
	$conv = $v['ca_units_conveyed'];
	$txt = "Does any single entity own more than ";
	if ($conv > 20) {
		$txt .= "20% ";
	} elseif ($conv > 4) {
		$txt .= "2 ";
	} else {
		$txt .= "1 ";
	}
	$txt .= "of the " . number_format($conv,0) . " conveyed homes/units?";
	$d['ca_units_10_percent'] = $txt;
	
	// translate HTML values.
	if (count($v) > 0) {
		foreach($v as $f => $val) {
			if (is_null($val)) $val = '';
			$v[$f] = str_ireplace("<br>", "\n", $val);
		}
	}
	$v = PDFPrep($v);

	// Change values for some products fields
	$d['prod_display_name'] = "Name of report:";
	$d['prod_download_days'] = "Download days:";
	
	// Build Manager's name:
	$txt = '';
	if ($v['ca_manager'] > 0) {
		$txt = trim($v['user_first'] . " " . $v['user_middle']);
		$txt = trim($txt . " " . $v['user_last']);
		if ($v['user_gen'] > '') $txt .= ", " . $v['user_gen'];
		if ($v['user_designations'] > '') $txt = $txt . ', ' . $v['user_designations'];
		$v['manager_phone'] = $v['user_phone_pri'];
		$v['manager_email'] = $v['user_email'];
	}
	$d['manager_name'] = "Manager:";
	$d['manager_phone'] = "Phone:";
	$d['manager_email'] = "Email:";
	
	if ($txt > '') {
		$v['manager_name'] = $txt;
	} else {
		$v['manager_name'] = "(No specific manager assigned.)";
	}
	
	// If association has an email address, replace the manager's email address with that one.
//	if ($v['ca_email'] > '') $v['manager_email'] = $v['ca_email'];
	
	// Build Home address:
	$txt = trim($v['ord_home_house'] . " " . $v['ord_home_street']);
	$u = $v['ord_home_unit'];
	if (strlen($u) > 0) {
		if (substr($u, 0, 1) == "#" || 
		    strtolower(substr($u, 0, 3)) == "apt" ||
			strtolower(substr($u, 0, 4)) == "unit") {
			$txt .= " " . $u;
		} else {
			$txt .= " #" . $u;
		}
	}
	$v['home_address'] = $txt;
	$d['home_address'] = "Home/Unit address:";
	
	$txt = $v['ord_home_state'];
	if ($txt == "??" || $txt == "--") $txt = "";
	if ($txt > '') $txt = $v['ord_home_city'] . ", " . $txt;
	else $txt = $v['ord_home_city'];
	$txt = trim($txt . "  " . $v['ord_home_zip']);
	$v['home_csz'] = $txt;
	$d['home_csz'] = "Home/Unit city/state/zip:";
	
	if ($txt > '' && $v['home_address'] > '') $txt = $v['home_address'] . ", " . $txt;
	else $txt = $v['home_address'];
	$v['home_full_address'] = $txt;
	$d['home_full_address'] = "Home/Unit address:";
	
	// Complete shipping address:
	if ($v['ord_ship_method'] != "Email") {
		if (strlen($v['ord_ship_name']) == 0) 		$v['ord_ship_name'] 	= $v['ord_rqstr_name'];
		if (strlen($v['ord_ship_company']) == 0) 	$v['ord_ship_company'] 	= $v['ord_rqstr_company'];
		if (strlen($v['ord_ship_phone']) == 0) 		$v['ord_ship_phone'] 	= $v['ord_rqstr_phone'];	
		if (strlen($v['ord_ship_email']) == 0) 		$v['ord_ship_email'] 	= $v['ord_rqstr_email'];
			
		if ($v['ord_rqstr_id'] > 0 && strlen($v['ord_ship_city']) == 0) {
			// Get requestor's address for shipping.
			$sql = "SELECT user_address AS rqstr_addr, user_extra AS rqstr_extra, "
				 . "user_city AS rqstr_city, user_state as rqstr_state, user_zip as rqstr_zip "
				 . "FROM users "
				 . "WHERE user_id = " . $v['ord_rqstr_id'] . " AND user_type == 'Public User'";
			$qry = mysqli_query($conn, $sql);
			if ($qry) {
				if (mysqli_num_rows($qry) > 0) {
					$row = mysqli_fetch_assoc($qry);
					extract($row);
					$v['ord_ship_addr'] 	= $rqstr_addr;
					$v['ord_ship_extra']	= $rqstr_extra;
					$v['ord_ship_city'] 	= $rqstr_city;
					$v['ord_ship_state'] 	= $rqstr_state;
					$v['ord_ship_zip'] 		= $rqstr_zip;
				}
				mysqli_free_result($qry);
			}
		}
		$csz = '' . $v['ord_ship_city'];
		$sta = '' . $v['ord_ship_state'];
		$zip = '' . $v['ord_ship_zip'];
		if ($sta == "??" || $sta = "--") $sta = '';
		if ($sta > '' && $csz > '') $csz .= ", " . $sta;
		$csz = trim($csz . "  " . $v['ord_ship_zip']);
		$v['ship_csz'] = $csz;
		$d['ship_csz'] = "Shipping city/state/zip:";
		
	} else {	
		$v['ship_csz'] = '(n/a)';
		$d['ship_csz'] = "Shipping city/state/zip:";
	}
	
	// Get first and last delivery dates for this order
	$v['first_delivery'] = '';
	$v['last_delivery'] = '';
	$d['first_delivery'] = "Date first issued:";
	$d['last_delivery'] = "Date last issued:";
	
	$sql= 'SELECT MIN(hist_time) AS first_delivery, MAX(hist_time) AS last_delivery '
		. 'FROM orders INNER JOIN orders_history ON ord_id = hist_ord_id '
		. 'WHERE ord_id = ' . $ord
		. ' AND ord_cancelled_time IS NULL '
		. ' AND (hist_action = "Delivered" OR hist_action = "Emailed"'
		. ' OR hist_action = "Shipped" OR hist_action = "Picked Up") '
		. 'ORDER BY hist_time ASC';
	$qry = mysqli_query($conn, $sql);
	
	if (!$qry) {
		trigger_error("Failed to retrieve first & last delivery dates of current order:\n"
			 . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
		$_SESSION['sn_error'] = "Unable to retrieve first delivery of original order.";
		return;
	}	 					 
		
	// due to joined query, there will always be at least one record returned.
	$row = mysqli_fetch_row($qry);
	// verify that the delivery date is valid.
	if (GoodDate($row[0])) {
		$v['first_delivery'] = $row[0];
		$v['last_delivery'] = $row[1];
	}
	mysqli_free_result($qry);
	
	// if this was an update, get the first delivery date for the original order.
	if (strlen($v['ord_update_for']) > 0) {
		$sql= 'SELECT MIN(hist_time) AS first_delivery, MAX(hist_time) AS last_delivery '
			. 'FROM orders INNER JOIN orders_history ON ord_id = hist_ord_id '
			. 'WHERE ord_number = "' . $v['ord_update_for'] . '"'
			. ' AND ord_cancelled_time IS NULL '
			. ' AND (hist_action = "Delivered" OR hist_action = "Emailed"'
			. ' OR hist_action = "Shipped" OR hist_action = "Picked Up") '
			. 'ORDER BY hist_time ASC';
		$qry = mysqli_query($conn, $sql);
		
		if (!$qry) {
			trigger_error("Failed to retrieve first delivery date of original order:\n"
				 . mysqli_error($conn) . "\n  SQL: " . $sql . "\n");
			$_SESSION['sn_error'] = "Unable to retrieve first delivery of original order.";
			return;
		}	 					 
		
		// Always at least 1 row.
		
		$row = mysqli_fetch_row($qry);
		mysqli_free_result($qry);
		if (GoodDate($row[0])) $v['first_delivery'] = $row[0];
		if (strlen($v['last_delivery']) == 0 && GoodDate($row[1])) $v['last_delivery'] = $row[1];
		
	} // end of this order is an update

	// If HMC/PMC, replace the cam contact info with the info of the user performing the action.
	if (!isset($v['cam_id'])) {
		trigger_error("Missing cam_id for HMC/PMC special logic.");
		die("No cam_id available.");
	}
	$cam_id = $v['cam_id'];
	if (!isset($_SESSION['sn_user_id'])) {
		trigger_error("Missing user ID for HMC/PMC special logic.");
		die("No user ID available.");
	}
	$usernow = $_SESSION['sn_user_id'];
	if (is_numeric($usernow) && $usernow > 1 && ($cam_id = 8 || $cam_id == 495)) {
		$sqlE = 'SELECT user_cam AS u_cam,'
			.	'CONCAT(user_first, " ", user_last) AS cam_primary_name,'
			.	' user_email AS cam_primary_email,'
			.	' user_phone_pri AS cam_primary_phone '
			.	'FROM users WHERE user_id = ' . $usernow;
		$qryE = mysqli_query($conn, $sqlE);
		if (!$qryE) {
			// post error, but let processing contine
			trigger_error('Fetch of HMC/PMC override data failed:\r\n  Err: '
				. mysqli_error($conn) . "\r\n  SQL: " . $sqlE . "\r\n");
		} else {
			if (mysqli_num_rows($qryE) == 0) {
				// use cam data as loaded
				trigger_error('No HMC/PMC employee override data found.');
			} else {
				$rowE = mysqli_fetch_assoc($qryE);
				if ($rowE['u_cam'] == 8 || $rowE['u_cam'] == 495) {
					$rowE = ReadPrep($rowE);
					extract($rowE);
					$v['cam_primary_name']  = $cam_primary_name;
					$v['cam_primary_email'] = $cam_primary_email;
					$v['cam_primary_phone'] = $cam_primary_phone;
				}
			}
			mysqli_free_result($qryE);
		}
	} // end of special HMC/PMC
	
} // end of function GetOrderData

function NewGroup($head, $needed=50)
{
	global $pdf;
	$overrun = $pdf->GetY() + $needed;
	if ($overrun > 750) {
		$_SESSION['sn_group'] = '';
		$pdf->AddPage();
	}
	$pdf->SetFont('Arial','B', 8);
	$pdf->Ln(3);
	tab(2);
	$pdf->Cell(0, 12, $head, 0, 1, "L", true);
	$pdf->SetFont('Arial','', 8);
	$pdf->Ln(2);
	$_SESSION['sn_group'] = $head;
}
	
function NewSection($head='', $minsize=100)
{
	global $pdf;
	if (!$head > '') return;
	$_SESSION['sn_subsection'] == '';
	$_SESSION['sn_group'] = '';
	
	$y = $pdf->GetY();
	if (($y + $minsize) > 725) {
		$_SESSION['sn_section'] = '';
		$pdf->AddPage();
	} else {
		$pdf->Ln(16);
	}
	$pdf->SetFont('Arial','B', 10);
	$pdf->Cell(0, 13, $head, 0, 1, "L", true);
	$pdf->SetFont('Arial','', 8);
	$pdf->Ln(3);
	$_SESSION['sn_section'] = $head;
}

function NullNum($val='', $dec=0)
{
	if (strlen($val) == 0) $rtn = "(No Data)";
	elseif (is_numeric($val)) $rtn = number_format($val, $dec);
	else $rtn = "INVALID";
	
	return $rtn;
}

function ReportYNU($fld='', $vPos=0, $hY=0, $hN=0, $hU=0, $uText="(no info)")
{
	global $pdf, $v;
	
	if ($fld=='' || $vPos==0 || $hY==0 || $hN==0 || $hU==0) {
		// ignore the request.
		return;
	}
	if (!array_key_exists($fld, $v)) return;
	
	$val = $v[$fld];
	if ($val == "Y") 		$pdf->Text($hY, $vPos, "x");
	elseif ($val == "N")	$pdf->Text($hN, $vPos, "x");
	elseif ($val == "A")	$pdf->Text($hU, $vPos, "(n/a)");
	else					$pdf->Text($hU, $vPos, $uText);
	return;
}
	
function SubSection($head='', $needed=50)
{
	global $pdf;
	$overrun = $pdf->GetY() + $needed;
	$_SESSION['sn_group'] = '';
	if ($overrun > 725) {
		$_SESSION['sn_subsection'] = '';
		$pdf->AddPage();
	}
	$pdf->Ln(5);
	tab();
	$pdf->SetFont('Arial','B', 9);
	$pdf->Cell(0, 12, $head, 0, 1, "L", true);
	$pdf->Ln(3);
	$pdf->SetFont('Arial','', 8);
	$_SESSION['sn_subsection'] = $head;
}

function tab($n=1)
{
	global $pdf;
	$n = $n * 15;
	$c = $pdf->GetX();
	$pdf->SetX($c + $n);
}

function TableRow($fld="", $tabs=1, $algn="C", $vlu="", $wdth=425, $typ="txt", $dec=2, $titl="")
{
/* 
	numeric values are aligned right, indented 50, unless centered.
	
	$tabs = tabs from left.  tab of 15 is assumed.  margin assumed to be 30.
	$algn = alignment within right cell.
	$vlu  = formatted value to print (versus getting from field)
	$wdth = stopping point of left column, beginning of right column.
	$typ  = data display type: txt, dol, num
	$dec  = decimals to display if numeric.
*/
	global $d, $v, $pdf;
	
	// Prepare title/question for printing.
	if ($titl > '') 		$ques = $titl;
	else 					$ques = $d[$fld];
	if (strlen($ques) == 0) $ques = "(Invalid Field Name)";
	
	// Prepare value/text for printing.
	if (strlen($vlu) > 0) 	$txt = $vlu;
	else $txt = $v[$fld];
	
	if (strlen($txt) == 0)	$txt = "(No Data)";
	elseif ($typ == "txt") {
		if ($txt == "Y") 	$txt = "Yes";
		if ($txt == "N") 	$txt = "No";
		if ($txt == "U") 	$txt = "No Representation";
		if ($txt == "A") 	$txt = "Not Applicable";
		if ($txt == "P")	$txt = "Yes";
		if ($fld = 'ca_lit_suits_filed' || $fld = 'ca_lit_dev' || $fld = 'ca_lit_judgements' || $fld = 'ca_lit_environment') {
			if ($txt == "B") $txt = "(See note.)";
			if ($txt == "S") $txt = "(See included document.)";
		}
		
		// bars are always converted to comma + space.
		$txt = trim(str_replace("|", ", ", $txt));
		if (substr($txt, strlen($txt) -1, 1) == ",") $txt = substr($txt, 0, strlen($txt) - 1);
		
	} elseif ($typ == "num") {
		$txt = number_format($txt, $dec);
		
	} elseif ($typ == "pct") {
		$txt = number_format($txt, $dec) . "%";
		
	} else {  // type is dol
		if (is_numeric($txt)) $txt = "$" . number_format($txt, $dec);
		else $txt = TextDollars($txt);
	}
	
	// Force centered for (No Data).
	if ($txt == "(No Data)" || $txt == "(n/a)" || $txt == "(No coverage.)") $algn = "C";
	
	// Set number of lines needed.
	$ln1 = 1;
	$ln2 = 0;
	
	// Set defualt width of left cell.

	if (!is_numeric($wdth)) $wdth = 425;
	if ($wdth == 0) $wdth = 425;
	
	// get width of question.
	$s1 = intval($pdf->GetStringWidth($ques) + 10);
	
	// compute the left starting horizontal position.
	$x1 = 30 + ($tabs * 15);
	
	// get the available width for the question.
	$w1 = $wdth - $x1;
	
	// see how many lines it will use.
	if ($s1 > $w1) $ln1 = 2;
	
	// get the available width for the answer.
	$w2 = 612 - 30 - $wdth;
	if ($typ != "txt" && $algn == "R") $w2 = $w2 - 55;
	
	// remove any line feeds (versus carriage returns) from value.
	$txt = str_replace(chr(13), '', $txt);
	
	// remove any leading or trailing carriage returns from value.
	while (ord(substr($txt, 0, 1)) == 10) {
		$txt = substr($txt, 1);
	}
	while (ord(substr($txt, strlen($txt) - 1, 1)) == 10) {
		$txt = substr($txt, 0, strlen($txt) - 2);
	}
			
	// change any triple carriage returns to double.
	$tst = chr(10) . chr(10) . chr(10);
	$rep = chr(10) . chr(10);
	$txt = str_replace($tst, $rep, $txt);
	
	// if text to be printed contains an imbedded CR, set s2 at length of longest line and force
	//  to be left justified.
	if (strpos($txt, chr(10)) === false) {
		$s2 = intval($pdf->GetStringWidth($txt) + 2);
	} else {
		$algn = "L";
		$s2 = 0;
		$tst = $txt . chr(10);
		while (strlen($tst) > 0) {
			for ($x=0; $x < strlen($tst); $x++) {
				$myChr = ord(substr($tst, $x, 1));
				if ($myChr == 10) {
					$s = $pdf->GetStringWidth(substr($tst, 0, $x));
					if ($s > $s2) $s2 = $s;
					$ln2++;
					if ($x == strlen($tst) - 1) $tst = '';
					else $tst = substr($tst, $x + 1); 
					break;
				}
			}
		}
	}
	
	// if answer is too long for available space, add one line to what is needed.
	if ($s2 > $w2) $ln2++;
	
	// See if there is enough vertical space for question and answer.
	if ($ln1 > $ln2) $lns = $ln1;
	else $lns = $ln2;
	TestNewPage($lns * 10);
	
	// save the starting vertical position.
	$y = $pdf->GetY();

	// set position for left cell
	$pdf->SetX($x1);
	
	if ($s1 < $w1 && $s2 < $w2) {	// use two regular cells (second must be multi or cr/lf won't work)
		$pdf->Cell($w1, 9, $ques);
		$pdf->MultiCell($w2, 9, $txt, 0, $algn);
		$newY = $pdf->GetY();
			
	} elseif ($s1 >= $w1) {			// question takes more than one line.
		// print question
		$pdf->MultiCell($w1, 9, $ques, 0, "L");
		$newY = $pdf->GetY();
		
		// position for right cell
		$pdf->SetXY($wdth, $y);
		if ($s2 >= $w2) {			// answer is too long to print at right.  Put on next line, indented.
			$pdf->Ln(10);
			tab($tabs + 1);
			$pdf->MultiCell(0, 9, $txt, 0, "L");
			
		} else {					// answer length is OK.
			$pdf->MultiCell($w2, 9, $txt, 0, $algn);
		}
		if ($pdf->GetY() > $newY) $newY = $pdf->GetY();
		
	} else {						// question OK, but answer is too long.
		// print 1st cell only as wide as needed.
		$pdf->Cell($s1, 9, $ques);
		$w2 = $w2 + ($wdth - $pdf->GetX());
		
		// will answer fit in remainder of line?		
		if ($s2 < $w2)	{			// there is enough room.  put on same line, right justified.
			if ($ln2 > 1) $algn = "L";
			else $algn = "R";
			$pdf->MultiCell(0, 9, $txt, 0, $algn);
		} else {					// not enough.  Put on next line, indented.
			$pdf->Ln(10);
			tab($tabs + 1);
			$pdf->MultiCell(0, 9, $txt, 0, "L", false);
		}
		$newY = $pdf->GetY();
	}
	
	// set proper vertical position. (Question and answer may be different number of lines.)
	$pdf->SetY($newY);
	// space before next row
	$pdf->Ln(2);	
}

function TestNewPage($needed=20)
{
	// Tests if new page is needed.
	global $pdf;
	$overrun = $pdf->GetY() + $needed;
	if ($overrun > 725) {
		$pdf->AddPage();
		$pdf->Ln(5);
	}
}

function TextDollars($vlu='')
{
	$txt = $vlu;
	
	if (strlen($txt) == 0) 		$txt = "(No Data)";
	elseif (strpos($txt, "$") === false) {
		if (is_numeric($txt)) { 	
			$txt = "$" . number_format($txt, 2);
		} else {
			$txt = "$" . $txt;
		}
	}
	
	if (substr($txt, 0, 6) == "ca_ins") {
		if ($txt == "(n/a)" || substr($txt, 0, 2) == "$0") $txt = "(No Coverage)";
	}
	return $txt;
}

function TextDollarsIns($vlu='')
{
	$txt = $vlu;
	
	if (strlen($txt) == 0) 		$txt = "(No Data)";
	elseif (strpos($txt, "$") === false) {
		if (is_numeric($txt)) {
			$txt = number_format($txt, 2); 	
			if ($txt == "0.00") $txt = "(No Coverage)";
			else $txt = "$" . $txt;
		} elseif ($txt == "(n/a)") {
			$txt = "(No Coverage)";
		}
	}
	return $txt;
}

function YNUkn($val='')
{
	if (strlen($val) == 0) return "(No Data)";
	
	switch ($val) {
		case "Y": return "Yes";
		case "N": return "No";
		case "U": return "(Unknown)";
		case "A": return "Not Applicable";
		default:  return "ERROR!";
	}
}

/*
	BEGIN PAGE LOGIC
*/

// REMOVE FOR LIVE SYSTEM USE!

$path = $siteroot . "/clients/";

// CHANGE BACK FOR LIVE SYSTEM!
//$jPath = "../adi/clients/";
$jPath = "../devtest/clients/";  

$d = array();
$v = array();
$aryMonths = array("Ukn", "Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec");
$_SESSION['sn_error'] = '';

if (isset($_SESSION['sn_oldest_update'])) {
	$last_update = $_SESSION['sn_oldest_update'];
	unset($_SESSION['sn_oldest_update']);
} else {
	$last_update = "(unknown)";
}

if ($err == '') {
	if (isset($_GET['ord']))  {
		$ord = $_GET['ord'];
		if (!$ord > '') {
			$err = "ReportGenerator: Missing order ID.  Cannot continue.";
		} elseif (!is_numeric($ord) || $ord < 1) {
			$err = "ReportGenerator: Invalid order ID.  Cannot continue.";
		}
	} elseif (isset($_POST['ord'])) {
		$ord = $_POST['ord'];
	} else {
		$err = "ReportGenerator: Order ID is missing but required.  Cannot continue.";
	}
}

if ($err == '') {
	if (isset($_GET['type'])) {
		$rpttype = $_GET['type'];
	} else {
		$rpttype = "Approve";
	} 
}

$conn = ConnectDB();

if ($err == "") {
	GetOrderData($ord);		
	$err = $_SESSION['sn_error'];
}

if ($err == "") {
	$type = $v['ord_report_type'];
	$form = $v['ord_report_form'];
	$addn = $v['ord_adden_id'];
	$lend = $v['ord_lender_id'];
	$pon  = $v['ord_number'];
	$ver  = $v['ord_report_version'];
	$cam  = $v['ord_cam'];
	$camcode = $v['cam_code'];
	$ca   = $v['ord_ca'];
	
	/*	Create the file name.  For approvals, the format is CCC[C|_]########_VV, where:
	 
		CCC[C|_]	= cam_code, right padded with underscores to a length of 4.
		#	 		= ord_id from orders table, left-padded with zeros to a length of 8.
		VV 			= Version ID, beginning with _01 and incrementing by 1 each time a user approves the order.
		NOTE: Version number in order record is only incremented by adiReportDialog after user approves the order.
		Value in record is retrieved and 1 is added for report generation and to build the file name, but it 
		is not changed in the record.
		
		For Drafts (Submit), the format is ########_DraftReport, where
		#	 		= ord_id from orders table, left-padded with zeros to a length of 8.
		
	*/
		
	if (!$cam > '') 			$err .= "Client ID<br>";
	if (!$ca > '')				$err .= "Association ID<br>";
	if (!$pon > '') 			$err .= "Order Number<br>";
	if ($ver == NULL || !is_numeric($ver))	$ver = 0;
	$ver = $ver + 1;
	if ($err > '') $err = "Missing file name component(s):<br>" . $err;
}

if ($err == "") {
	if (!is_numeric($cam)) 		$err .= "Client ID<br>";
	if (!is_numeric($ca)) 		$err .= "Association ID<br>";
	if ($err > '') $err = "Invalid file name component(s):<br>" . $err;
}

if ($err == "") {	
	$version = str_pad('' . $ver, 2, "0", STR_PAD_LEFT);
	
	// Format report file name.
	// As of 1/15/2015 the old order number format is no longer supported.
	if ($rpttype == "Submit") {
		$filename = str_pad($ord, 8, "0", STR_PAD_LEFT) . "_Draft.pdf";
	} else {
		$filename = $pon . "_" . $version . ".pdf";
	}
	
	$frmpath = $path . $camcode . "/" . $ca . "/forms";
	if (!is_dir($frmpath)) {
		if (!mkdir($frmpath, 0777, true)) {	// NOTE: MODE DOES NOT WORK FOR WINDOWS.
			$err = "Could not create forms directory '" . $frmpath . "'.";
		}
	}
	
	$path .= $camcode . "/" . $ca . "/reports";
	$jPath .= $camcode . "/" . $ca . "/reports";
	if (!is_dir($path)) {
		if (!mkdir($path, 0777, true)) {	// NOTE: MODE DOES NOT WORK FOR WINDOWS.
			$err = "Could not create report directory '" . $path . "'.";
		}
	}
}

if ($err == "") {
	$path .= "/" . $filename;	
	$jPath .= "/" . $filename;	
	clearstatcache(true);
	
	// If file already exists, it will be deleted.
	if (file_exists($path)) {
		if (!unlink($path)) $err = "Could not delete old file:<br>  " . $path;
	}
	clearstatcache(true);
}
	
if ($err == "") {
	// Header/footer is called automatically. Initialize the session var that controls them.
	$_SESSION['sn_header'] = "Y";
	$_SESSION['sn_footer'] = "Y";
	$_SESSION['sn_report_time'] = date('D, M j, Y H:i:s T', time());
	$_SESSION['sn_section'] = '';
	$_SESSION['sn_subsection'] = '';
	$_SESSION['sn_group'] = '';
	$_SESSION['sn_report_type'] = $rpttype;
	
	$pdf = new PDF('P', 'pt', 'Letter');
	$pdf->AliasNbPages();
	$pdf->SetFont('Arial','',8);
	$pdf->SetDrawColor(0);
	$pdf->SetFillColor(200);
	$pdf->SetLineWidth(0.5);
	
	// Generate form by calling correct routine.  No footer is printed (no end page) and file is not closed 
	// because it may have an addendum.
	switch ($form) {
		case "ACCERT":
			ACCert();
			break;
		case "CADOCS":
			CADocs();
			break;
		case "CLOSING":
			ClosingStmt();
			break;
		case "DEMAND":
			Demand();
			break;
		case "DISCLOSURE":
			if ($v['cam_disclosure_summary'] == "Y" && $v['ord_closing_info'] == "Y" && $v['ord_owner_balances'] == "Y") {
				$pdf->AddPage();
				DisclosureSummary();
			}
			$pdf->AddPage();
			Disclosure();
			break;
		case "RCW_64":
			CWD_DISCLOSURE();
			break;
		case "ESCROW":
			Escrow();
			break;
		case "LENDER":
			Lender();
			break;
		case "NCRealtor":
			Custom("NCRealtor");
			break;
		case "CAINFO":
			CAInfo();
			break;
		case "OCCUPANCY":
			Occupancy();
			break;
		default:
			$_SESSION['sn_error'] = "Report '". $form . "' is not set up!";
			break;
	}
	$err = $_SESSION['sn_error'];
}

// Add any Addendum needed.
if ($err == "") {
	If ($addn > -1) {
		// Expand as others are added.
		$_SESSION['sn_header'] = "N";
		$pdf->AddPage();
		PA_Cert();
	}
	$err = $_SESSION['sn_error'];
}

if ($err == "") {
	// Close and save the file.
	$pdf->Output($path, "F");
	$err = "success";
}

// Clear the session vars.
unset($_SESSION['sn_section']);
unset($_SESSION['sn_subsection']);
unset($_SESSION['sn_group']);
unset($_SESSION['sn_report_type']);

if ($err == "success") $_SESSION['sn_report_path'] = $path;
else $_SESSION['sn_report_path'] = '';

mysqli_close($conn);

session_write_close();

echo $err;

exit();

?>
