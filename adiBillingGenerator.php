<?php
include_once("adiInclude.php");
SessionSet(false, "adiBillingGenerator");

/*
	08-08-2024 - Updated ADI email addresses.
*/

require('fpdf/fpdf.php');

if (!isset($_SESSION['sn_active']) || !isset($_SESSION['sn_user_type'])) die("Restricted access.");
if (!$_SESSION['sn_user_type'] == "System Admin") die("Restricted access.");

/*
  NOTE:	Critical vars come from the session.  Only single pass is made.  Form is not re-submitted.
  		When finished, session vars are loaded with proper values and the dialog is re-submitted.
		$cam will be zero for ADI-only reports, > 0 for invoices, -1 for missing.
*/

class PDF extends FPDF
{
	// Page header
	function Header()
	{
		global $rpt, $begn, $thru;

		$x = $this->GetX();
		$y = $this->GetY();
		$this->SetFillColor(0);
		$this->SetTextColor(255,255,255);
		$this->SetFont('Times', 'B', 16);
		$this->Cell(0, 40, " ADI - Association Data, Inc.", 0, 0, "L", true);

		$this->SetXY($x, $y + 4);					// Return to start position.
		$this->SetFont('', '', 9);
		$this->Cell(0, 11, $_SESSION['rpt_cam_code'] . ' ', 0, 1, 'R');
		$this->SetFont('', '', '');
		$txt = 'Period of  ' . date('M j, Y', strtotime($begn)) . ' ';
		$this->Cell(0, 11, $txt, 0, 1, 'R');
		$txt = 'Through   ' . date('M j, Y', strtotime($thru)) . ' ';
		$this->Cell(0, 11, $txt, 0, 1, 'R');
		$this->SetXY($x, $y + 1);				// Return to just below start position.
		$this->SetFont('', 'BI', '16');
		$this->Cell(0, 24, $_SESSION['rpt_cam_name'], 0, 1, 'C');
		$this->SetFont('', 'BI', '11');
		$this->Cell(0, 12, "Financial Performance & Business Process Management", 0, 1, 'C');
		$this->SetTextColor(0,0,0);
		$this->Ln(10);

		if ($_SESSION['rpt_section'] > '') {
			$this->SetFont('', 'BI', '16');
			$this->SetTextColor(0,0,0);
			$this->Cell(0, 24, $_SESSION['rpt_section'], 0, 1);
			if (stripos($_SESSION['rpt_section'], "cancel") !== false) {
				if ($thru == "2013-03-31") {
					$txt = "Note: Previously-billed orders cancelled prior to 03/18/2013 were settled with AIS.";
				} else {
					$txt = "Note: Orders entered and cancelled in the same period do not affect client balance.";
				}
				$this->SetFont('', 'I', '10');
				$this->Cell(0, 14, $txt, 0, 1);
			}
			if (stripos($_SESSION['rpt_section'], "pending") !== false) {
				$txt = "All orders not yet delivered or cancelled.";
				$this->SetFont('', 'I', '10');
				$this->Cell(0, 14, $txt, 0, 1);
			}
			if (stripos($_SESSION['rpt_section'], "revenue") !== false) {
				$txt = "All orders billed this period and not later cancelled.";
				$this->SetFont('', 'I', '10');
				$this->Cell(0, 14, $txt, 0, 1);
			}
			$this->SetTextColor(0,0,0);
			$this->SetFont('', '', '10');
		}

		if ($_SESSION['rpt_headings'] == "Y") {
			$w0 = 15;
			$w1 = 250;
			$w2	= 85;
			$w3 = 95;
			$w4 = 65;
			$w5 = 65;
			$w6 = 65;
			$w7 = 50;
			$w8 = 50;
			$this->Ln(10);
			$this->SetTextColor(0,0,0);
			$this->SetFont('', 'B', '10');

			if(strpos($_SESSION['rpt_section'], "Cancelled") !== false) {
				// add line for "Previously"
				$wid = $w0 + $w1 + $w2 + $w3 + $w4 + $w5 + $w6;
				$this->Cell($wid, 10, "");
				$this->Cell($w7, 10, "Previously", 0, 1, "C");
			}
			$this->Cell($w0, 12, "", 0, 0);
			$this->Cell($w1, 12, "Home/Unit Address", 0, 0);
			$this->Cell($w2, 12, "Order Number", 0, 0);
			$this->Cell($w3, 12, "Report Type", 0, 0);
			$this->Cell($w4, 12, "How Paid", 0, 0);
			$this->Cell($w5, 12, "Entered", 0, 0);

			if (strpos($_SESSION['rpt_section'], "Cancelled") !== false) $txt = "Cancelled";
			elseif (strpos($_SESSION['rpt_section'], "Pending") !== false) $txt = "Status";
			elseif (strpos($_SESSION['rpt_section'], "Not Yet Paid") !== false) $txt = "Delivered";
			else $txt = "Delivered";
			$this->Cell($w6, 12, $txt, 0, 0);

			if(strpos($_SESSION['rpt_section'], "Cancelled") !== false) {
				$this->Cell($w7, 12, "Billed", 0, 0, "C");
			} else {
				$this->Cell($w7, 12, "Charges", 0, 0, "R");
			}
			$this->Cell($w8, 12, "Net Amt.", 0, 1, "R");
			$y = $this->GetY();
			$this->Line(15, $y + 2, 745, $y + 2);

			$this->Ln(5);

			if ($_SESSION['rpt_ca'] > '') {
				$this->Ln(5);
				$this->SetFont('', 'I', '10');
				$this->SetTextColor(0,0,0);
				$this->Cell(0, 12, $_SESSION['rpt_ca'], 0, 1);
				$this->Ln(2);
			}

			$this->SetTextColor(0,0,0);
			$this->SetFont('', '', '10');
		}
	}

	// Page footer
	function Footer()
	{
		// Position at 15 px from bottom
		$this->SetY(-15);
		// Arial italic 8
		$this->SetFont('Times', 'I', 8);
		// Page number
		$this->Cell(100, 10, 'Page '. $this->PageNo() . ' of {nb}', 0, 0, "L");
		$this->Cell(0, 10, $_SESSION['rpt_time'], 0, 0, "R");
		$this->SetFont('', 'I', 9);
		$this->Ln(-1);
		$this->Cell(0, 10, "* Proprietary Information of ADI *", 0, 0, "C");

	} // End of footer.

}	// End of class extension.

function Invoices()
{
	global $pdf, $conn, $siteroot, $err, $begn, $thru, $bfor, $rpt;

	// cell widths
	$w0 = 15;
	$w1 = 250;
	$w2	= 85;
	$w3 = 95;
	$w4 = 65;
	$w5 = 65;
	$w6 = 65;
	$w7 = 50;
	$w8 = 50;

	// Get the client data for the first page.
	$sql = "SELECT * FROM cam WHERE cam_id = " . $_SESSION['rpt_cam'];
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed when retrieving client data:<br>" . mysqli_error($conn) . '<br>SQL: ' . $sql;
		return 'error';
	} elseif (mysqli_num_rows($qry) <> 1) {
		$err = "No client data returned for cam_id " . $_SESSION['rpt_cam'] . ".";
		mysqli_free_result($qry);
		return 'error';
	} else {
		$row = mysqli_fetch_assoc($qry);
		$row = ReadPrep($row);
		extract($row);
		mysqli_free_result($qry);
		$_SESSION['rpt_cam_code'] = $cam_code;
		$_SESSION['rpt_cam_name'] = $cam_name;
	}

	// Print the CAM info.
	$pdf->SetTitle($cam_code . "-Billing for " . $thru);
	$pdf->AddPage();

	$x = 80;  	// indent for client info.
	$w = 425;	// width of client info.  Sets position of ADI info.
	$pdf->Ln(20);
	$pdf->SetFont('Times', 'BI', '10');
	$pdf->SetTextColor(0,0,0);
	$y = $pdf->GetY();
	$pdf->Cell(0, 14, "Data Partner:", 0, 0);
	$pdf->SetXY(425,$y);
	$pdf->MultiCell(65, 13, "If payment is due, remit to:", 0);

	$pdf->SetXY($x, $y);
	$pdf->SetFont('Times', '', '11');
	$pdf->SetTextColor(0,0,0);
	$pdf->Cell($w, 14, $cam_name, 0, 0);
	$pdf->Cell(0, 14, "Association Data, Inc.", 0, 1);
	$pdf->SetX($x);
	$pdf->Cell($w, 14, 'Attn: ' . $cam_owner_name, 0, 0);
	$pdf->Cell(0, 14, "Attn: Clifford J. Treese", 0, 1);
	$pdf->SetX($x);
	$pdf->Cell($w, 14, $cam_addr, 0, 0);
	$pdf->Cell(0, 14, "720 N Marquis Way", 0, 1);
	$pdf->SetX($x);
	$pdf->Cell($w, 14, $cam_city . ", " . $cam_state . '  ' . $cam_zip, 0, 0);
	$pdf->Cell(0, 14, "Mountain House, CA  95391", 0, 1);
	$pdf->Ln(3);
	$pdf->SetX($x);
	$pdf->Cell($w, 14, $cam_owner_email, 0, 0);
	$pdf->Cell(0, 14, "cliff@resaledocpro.com", 0, 1);
	$pdf->SetX($x);
	$pdf->Cell($w, 14, $cam_owner_phone, 0, 0);
	$pdf->Cell(0, 14, "(808) 341-9192", 0, 1);

	$pdf->Ln(20);
	$pdf->SetFont('', 'BI', '14');
	$pdf->SetTextColor(0,0,0);
	$pdf->Cell(0, 24, "Period Financial Summary", 0, 1);
	$pdf->Ln(10);
	$pdf->SetFont('', 'BI', '10');
	$pdf->SetX($x);
	$pdf->Cell(100, 18, "Date", 0, 0);
	$pdf->Cell(250, 18, "Description", 0, 0);
	$pdf->Cell(150, 18, "Reference", 0, 0);
	$pdf->Cell(100, 18, "Amount", 0, 1, "R");
	$pdf->SetLineWidth(2);
	$pdf->SetDrawColor(0,0,0);
	$pdf->Line($x, $pdf->GetY(), $x + 600, $pdf->GetY());
	$pdf->SetTextColor(0,0,0);

	// Validate no null states in CA1.
	if ($err == '' && $_SESSION['rpt_cam'] > 0) {
		$sql = "SELECT ca_cam, ca_id, ca_name FROM ca1 "
			.	"WHERE ca_state IS NULL AND ca_cam = " . $_SESSION['rpt_cam'];
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err .= "Error when checking for missing association states:<br>"
					. mysqli_error($conn) . '<br>SQL: ' . $sql;
			return 'error';

		} elseif (mysqli_num_rows($qry) == 0) {
			// everything is fine.
			mysqli_free_result($qry);

		} else {
			$err .= "The following associations do not have a state entered:<br>";
			while($row = mysqli_fetch_assoc($qry)) {
				extract($row);
				$err .= '&nbsp;&nbsp;CAM ' . $ca_cam . '&nbsp;&nbsp;CA_ID ' . $ca_id
					. '&nbsp;&nbsp;' . $ca_name . '<br>';
			}
			$err .= '<br>Reports cannot be generated until this is fixed.';
			return 'error';
			mysqli_free_result($qry);
		}
	}

	// Get the beginning balance.  Last record for cam will be ending balance for this
	//	period.  Next to last will be beginning balance.

	$balFetchDate = date('Y-m-d', strtotime($begn . " - 1 Days"));

	$sql = "SELECT * FROM cam_balances "
		.	"WHERE bal_cam = " . $_SESSION['rpt_cam']
		.	" AND bal_date < '" . $bfor . "' "
		.	"ORDER BY bal_date DESC";
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed retrieving previous balance:<br>" . mysqli_error($conn) . "<br>SQL: " . $sql;
		return 'error';
	} elseif (mysqli_num_rows($qry) == 0) {
		// Message about no records.
		$err = "No " . $balFetchDate . " balance record found for client " . $_SESSION['rpt_cam'] . ".";
		return 'error';
		mysqli_free_result($qry);
	} else {
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		$endBalDate = date('m-d-Y', strtotime($bal_date));
		$endBalAmt = $bal_amt;
		$row = mysqli_fetch_assoc($qry);
		extract($row);
		$begBalDate = date('m-d-Y', strtotime($bal_date . " + 1 day"));
		$begBalAmt = $bal_amt;

		$crosscheck = $bal_amt;

		mysqli_free_result($qry);
	}

	// Beginning balance
	$pdf->Ln(3);
	$pdf->SetTextColor(0,0,0);
	$pdf->SetFont('', '', 12);
	$pdf->SetX($x);
	$pdf->Cell(100, 14, $begBalDate, 0, 0);
	$pdf->Cell(400, 14, "Beginning Balance", 0, 0);
	$pdf->Cell(100, 14, "$" . number_format($begBalAmt, 2), 0, 1, "R");

	// Get any unbilled transactions.  (Net of reports, adjustments, payments by and to)
	$sql = "SELECT * FROM transactions "
		.	"WHERE trans_cam = " . $_SESSION['rpt_cam']
		.	" AND trans_billed_date = '" . $thru . "'"
		.	" AND trans_amount <> 0 "
		.	"ORDER BY trans_time";
	$qry = mysqli_query($conn, $sql);

	if (!$qry) {
		$err = "Failed retrieving transactions:<br>" . mysqli_error($conn) . "<br>SQL: " . $sql;
		return 'error';
	} else {
		// print the individual transactions.
		while($row = mysqli_fetch_assoc($qry)) {
			extract($row);
			$pdf->SetX($x);
			$pdf->Cell(100, 14, date('m-d-Y', strtotime($trans_time)), 0, 0);
			$pdf->Cell(250, 14, $trans_desc, 0, 0);
			$pdf->Cell(150, 14, $trans_reference, 0, 0);
			$pdf->Cell(100, 14, number_format($trans_amount, 2), 0, 1, "R");

			$crosscheck = $crosscheck + $trans_amount;
		}
		mysqli_free_result($qry);
	}

	// Print closing blaance.
	$pdf->Ln(3);
	$pdf->SetLineWidth(1);
	$pdf->Line($x, $pdf->GetY(), $x + 600, $pdf->GetY());
	$pdf->SetLineWidth(2);
	$pdf->Ln(3);
	$pdf->SetX($x);
	$pdf->Cell(100, 14, $endBalDate, 0, 0);
	$pdf->Cell(250, 14, "Ending Balance", 0, 0);
	$pdf->Cell(150, 14, "", 0, 0);
	$pdf->Cell(100, 14, "$" . number_format($endBalAmt, 2), 0, 1, "R");

//	$pdf->Cell(0, 12, "Cross check is " . number_format($crosscheck, 2), 0, 1);

	// Production statistics will have to wait...

	// Get count of different states serviced.
/*
	$sql = "SELECT ca_state, count(ord_id) "
		.	"FROM orders INNER JOIN ca1 on ord_ca = ca_id "
		.	"WHERE ord_cam = " . $_SESSION['rpt_cam']
		.	" AND (ord_billed_time IS NULL"
		.	" OR ord_billed_time = '" . $thru . " 00:00:00') "
		.	"GROUP BY ca_state";

	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed retrieving states for report:<br>" . mysqli_error($conn) . "<br>SQL: " . $sql;
		return 'error';
	} elseif (mysqli_num_rows($qry) == 0) {
		// it will be zero if no records are to be printed.
		$cam_states = array($cam_state);
	} else {
		$cam_states = array();
		while ($row = mysqli_fetch_row($qry)) {
			if ($row[1] > 0) {
				if ($row[0] > '') $cam_states[] = $row[0];
				else $cam_states[] = "??";
			}
		}
		if (count($cam_states) == 0) $cam_states = array($cam_state);
	}
*/
	$cam_states = explode(",", $cam_states_serviced);

	// cycle once for each different state
	$numstates = count($cam_states);
	foreach ($cam_states as $stateabbr) {
		if ($numstates == 1) $stateheader = '';
		else $stateheader = $stateabbr . " - ";

		// Set up permanent SQL.
		$sqlp = "SELECT ca_name, ca_state, "
			.	"ord_id, ord_number, ord_cam, ord_ca, ord_payment_method, "
			.	"ord_discounted, ord_status, ord_home_house, ord_home_street, ord_home_unit, "
			.	"ord_entered_time, ord_delivered_time, ord_payment_time, ord_cancelled_time, "
			.	"ord_fee_total, ord_fee_paid, ord_share_cam, ord_net_amount, "
			.	'IF(ord_update_for IS NOT NULL AND ord_update_for > "",'
			.	' IF (LEFT(ord_report_type, 2) = "Up", ord_report_type, CONCAT("Updated ", ord_report_type)),'
			.	' ord_report_type) AS ord_report_type '
			.	"FROM orders "
			.	"INNER JOIN ca1 ON ord_ca = ca_id ";

		$sort = " ORDER BY ca_state, ca_name, ord_home_street, ord_home_house, ord_home_unit";

		// Get the data for the completed orders.
		$_SESSION['rpt_section'] = $stateheader . "Orders Billed This Period";
		$_SESSION['rpt_headings'] = "Y";
		$pdf->AddPage();
		$ca = '';
		$_SESSION['rpt_ca'] = '';
		$totlCount = 0;
		$totlTotal = 0;
		$totlNet  = 0;

//	INCLUDE ORDERS THAT WERE BILLED THIS PERIOD BUT NOT CANCELLED UNTIL AFTER THIS PERIOD.

		$sql = $sqlp
			.	"WHERE ord_cam = " . $_SESSION['rpt_cam']
			.	' AND ca_state = "' . $stateabbr . '"'
			.	" AND DATE(ord_billed_time) = '" . $thru . "' AND ( "
			.	"(ord_delivered_time IS NOT NULL AND ord_cancelled_time IS NULL) "
			.	'OR '
			.	"(ord_cancelled_time IS NOT NULL AND DATE(ord_cancelled_time) >= '" . $bfor . "')"
			.	" ) "
			.	$sort;

		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed retrieving billed orders:<br>" . mysqli_error($conn) . "<br>SQL: " . $sql;
			return 'error';
		} elseif (mysqli_num_rows($qry) == 0) {
			// Display message about no records.
			$pdf->Ln(30);
			$pdf->SetFont('', "I", '');
			$pdf->Cell(0, 18, "(There were no orders to bill for this period.)", 0, 1, "C");
			$pdf->SetFont('', '', '');
			mysqli_free_result($qry);

		} else {

			while($row = mysqli_fetch_assoc($qry)) {
				extract($row);
				//print each row, breaking for changed assn.
				if ($ca_name != $ca) {
					$ca = $ca_name;
					$_SESSION['rpt_ca'] = $ca_name;

					if ($pdf->GetY() > 530) {
						$pdf->AddPage();
					} else {
						$pdf->Ln(5);
						$pdf->SetFont('', 'I', '10');
						$pdf->SetTextColor(0,0,0);
						$pdf->Cell(0, 12, $ca_name, 0, 1);
						$pdf->SetTextColor(0,0,0);
						$pdf->SetFont('', '', '10');
						$pdf->Ln(2);
					}
				}
				$home_addr = trim($ord_home_house . ' ' . $ord_home_street . ' ' . $ord_home_unit);
				$pdf->Cell($w0, 12, "", 0, 0);
				$pdf->Cell($w1, 12, $home_addr, 0, 0);
				$pdf->Cell($w2, 12, $ord_number, 0, 0);
				$pdf->Cell($w3, 12, $ord_report_type, 0, 0);
				$pdf->Cell($w4, 12, $ord_payment_method, 0, 0);
				$pdf->Cell($w5, 12, date('m-d-Y', strtotime($ord_entered_time)), 0, 0);
				$pdf->Cell($w6, 12, date('m-d-Y', strtotime($ord_delivered_time)), 0, 0);
				$pdf->Cell($w7, 12, number_format($ord_fee_total, 2), 0, 0, "R");
				$pdf->Cell($w8, 12, number_format($ord_net_amount, 2), 0, 1, "R");

				$totlCount++;
				$totlTotal = $totlTotal + $ord_fee_total;
				$totlNet = $totlNet + $ord_net_amount;
			}
			mysqli_free_result($qry);
			// Print totals
			$_SESSION['rpt_ca'] = '';
			if ($pdf->GetY() > 540) $pdf->AddPage();
			$y = $pdf->GetY();
			$pdf->Line(15, $y + 2, 745, $y + 2);
			$pdf->Ln(10);
			$wid = $w0 + $w1 + $w2 + $w3 + $w4 + $w5 + $w6;
			$pdf->SetFont('', 'B', '');
			$pdf->Cell($wid, 12, number_format($totlCount) . ' Total Billed Orders', 0, 0);
			$pdf->Cell($w7, 12, number_format($totlTotal, 2), 0, 0, "R");
			$pdf->Cell($w8, 12, number_format($totlNet, 2), 0, 1, "R");
			$pdf->SetFont('', '', '');

		}

		// Get the data for delivered but unpaid.
		// Check this one before printing page.
		// INCLUDE ORDERS NOT PAID UNTIL AFTER THE END OF THE PERIOD.

		$beforeDate = date('Y-m-d', strtotime($thru . " + 1 day"));
		$sql = "SELECT COUNT(ord_id) AS qty "
			.	"FROM orders INNER JOIN ca1 ON ord_ca = ca_id "
			.	"WHERE ord_cam = " . $_SESSION['rpt_cam']
			.	" AND ord_billed_time IS NULL"
			.	" AND ord_delivered_time IS NOT NULL"
			.	" AND ord_delivered_time < '" . $beforeDate . " 00:00:00'"
			.	" AND (ord_payment_time IS NULL OR ord_payment_time >= '" . $beforeDate . " 00:00:00')"
			.	' AND ord_status = "Delivered"'
			.	' AND ca_state = "' . $stateabbr . '"'
			.	' AND ord_payment_method <> "(No Charge)"';
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed retrieving count of payment at closing orders:<br>"
				. mysqli_error($conn) . "<br>SQL: " . $sql;
			return 'error';
		} else {
			$row = mysqli_fetch_row($qry);
			$qty = $row[0];
			mysqli_free_result($qry);
			if ($qty > 0) {
				$_SESSION['rpt_section'] = $stateheader . "Delivered But Not Yet Paid";
				$_SESSION['rpt_headings'] = "Y";
				$pdf->AddPage();
				$ca = '';
				$_SESSION['rpt_ca'] = '';
				$totlCount = 0;
				$totlTotal = 0;
				$totlNet  = 0;

				// INCLUDE ORDERS NOT PAID UNTIL AFTER THE END OF THE PERIOD.
				$sql = $sqlp
					.	"WHERE ord_cam = " . $_SESSION['rpt_cam']
					.	" AND ord_billed_time IS NULL"
					.	" AND ord_delivered_time IS NOT NULL"
					.	" AND ord_delivered_time < '" . $beforeDate . " 00:00:00'"
					.	" AND (ord_payment_time IS NULL OR ord_payment_time >= '" . $beforeDate . " 00:00:00')"
					.	' AND ord_status = "Delivered"'
					.	' AND ca_state = "' . $stateabbr . '"'
					.	' AND ord_payment_method <> "(No Charge)"'
					.	$sort;

				$qry = mysqli_query($conn, $sql);
				if (!$qry) {
					$err = "Failed retrieving payment at closing orders:<br>"
					. mysqli_error($conn) . "<br>SQL: " . $sql;
					return 'error';

				} elseif (mysqli_num_rows($qry) == 0) {
					// Display message about no unpaid orders.
					$pdf->Ln(30);
					$pdf->SetFont('', "I", '');
					$pdf->Cell(0, 18, "(There are no orders delivered by the closing date that remain unpaid.)", 0, 1, "C");
					$pdf->SetFont('', '', '');
					mysqli_free_result($qry);

				} else {
					while($row = mysqli_fetch_assoc($qry)) {
						extract($row);
						//print each row, breaking for changed assn.
						if ($ca_name != $ca) {
							$ca = $ca_name;
							$_SESSION['rpt_ca'] = $ca_name;

							if ($pdf->GetY() > 525) {
								$pdf->AddPage();
							} else {
								$pdf->Ln(5);
								$pdf->SetFont('', 'I', '10');
								$pdf->SetTextColor(0,0,0);
								$pdf->Cell(0, 12, $ca_name, 0, 1);
								$pdf->SetTextColor(0,0,0);
								$pdf->SetFont('', '', '10');
								$pdf->Ln(2);
							}
						}

						$home_addr = trim($ord_home_house . ' ' . $ord_home_street . ' ' . $ord_home_unit);
						$pdf->Cell($w0, 12, "", 0, 0);
						$pdf->Cell($w1, 12, $home_addr, 0, 0);
						$pdf->Cell($w2, 12, $ord_number, 0, 0);
						$pdf->Cell($w3, 12, $ord_report_type, 0, 0);
						$pdf->Cell($w4, 12, $ord_payment_method, 0, 0);
						$pdf->Cell($w5, 12, date('m-d-Y', strtotime($ord_entered_time)), 0, 0);
						$pdf->Cell($w5, 12, date('m-d-Y', strtotime($ord_delivered_time)), 0, 0);
						$pdf->Cell($w7, 12, number_format($ord_fee_total, 2), 0, 0, "R");
						$pdf->Cell($w8, 12, number_format($ord_net_amount, 2), 0, 1, "R");

						$totlCount++;
						$totlTotal = $totlTotal + $ord_fee_total;
						$totlNet = $totlNet + $ord_net_amount;
					}
					mysqli_free_result($qry);

					// Print totals
					$_SESSION['rpt_ca'] = '';
					if ($pdf->GetY() > 540) $pdf->AddPage();
					$y = $pdf->GetY();
					$pdf->Line(15, $y + 2, 745, $y + 2);
					$pdf->Ln(10);
					$wid = $w0 + $w1;
					$pdf->SetFont('', 'B', '');
					$pdf->Cell($wid, 12, number_format($totlCount) . ' Total Delivered But Unpaid Orders', 0, 0);
					$wid = $w2 + $w3 + $w4 + $w5 + $w6;
					$pdf->Cell($wid, 12, "Potential Revenue If / When Orders Are Paid:    ", 0, 0, "R");
					$pdf->Cell($w7, 12, number_format($totlTotal, 2), 0, 0, "R");
					$pdf->Cell($w8, 12, number_format($totlNet, 2), 0, 1, "R");
					$pdf->SetFont('', '', '');

				} // end of good items query.
			} // end count > 0
		} // end of good count query

		// Get the data for the cancelled orders.
		$_SESSION['rpt_section'] = $stateheader . "Orders Cancelled This Period";
		$_SESSION['rpt_headings'] = "Y";
		$pdf->AddPage();
		$ca = '';
		$_SESSION['rpt_ca'] = '';
		$totlCount = 0;
		$totlTotal = 0;
		$totlNet   = 0;

		$sql = "SELECT ca_name, ca_state, "
			.	"ord_id, ord_number, ord_cam, ord_ca, ord_payment_method, "
			.	"ord_discounted, ord_status, ord_home_house, ord_home_street, ord_home_unit, "
			.	"ord_entered_time, ord_delivered_time, ord_payment_time, ord_cancelled_time, "
			.	"ord_billed_time, ord_fee_total, ord_fee_paid, ord_share_cam, "
			.	'IF(ord_update_for IS NOT NULL AND ord_update_for > "",'
			.	' IF (LEFT(ord_report_type, 2) = "Up", ord_report_type, CONCAT("Updated ", ord_report_type)),'
			.	' ord_report_type) AS ord_report_type, '
			.	"IF (ord_billed_time < '" . $thru . " 00:00:00',"
			.	' IF (ord_payment_method = "Credit Card", ord_share_cam * -1, ord_share_us),'
			.	' ord_net_amount) AS ord_net_amount '
			.	"FROM orders "
			.	"INNER JOIN cam ON ord_cam = cam_id "
			.	"INNER JOIN ca1 ON ord_ca = ca_id ";

		$mywhere = "WHERE ord_cam = " . $_SESSION['rpt_cam']
			.	' AND ca_state = "' . $stateabbr . '"'
			.	' AND (ord_status = "Cancelled" OR ord_status = "Refund Due") '
			.	" AND ord_billed_time IS NOT NULL"
			.	" AND ord_cancelled_time IS NOT NULL"
			.	" AND ord_cancelled_time >= '" . $begn . " 00:00:00'"
			.	" AND ord_cancelled_time < '" . $bfor . " 00:00:00'";

		$sql .= $mywhere . $sort;
/*
echo 'Cancelled WHERE: ' . $mywhere . '<br><br>';
echo 'Cancelled SORT: ' . $sort . '<br><br>';
echo $sql . '<br><br>';
*/
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed retrieving cancelled orders:<br>" . mysqli_error($conn) . "<br>SQL: " . $sql;
			return 'error';
		} elseif (mysqli_num_rows($qry) == 0) {
			// Display message about no cancelled orders.
			$pdf->Ln(30);
			$pdf->SetFont('', "I", '');
			$pdf->Cell(0, 18, "(There were no orders cancelled during this period.)", 0, 1, "C");
			$pdf->SetFont('', '', '');
			mysqli_free_result($qry);
		} else {
			while($row = mysqli_fetch_assoc($qry)) {
				extract($row);
				//print each row, breaking for changed assn.
				if ($ca_name != $ca) {
					$ca = $ca_name;
					$_SESSION['rpt_ca'] = $ca_name;

					if ($pdf->GetY() > 525) {
						$pdf->AddPage();
					} else {
						$pdf->Ln(5);
						$pdf->SetFont('', 'I', '10');
						$pdf->SetTextColor(0,0,0);
						$pdf->Cell(0, 12, $ca_name, 0, 1);
						$pdf->SetTextColor(0,0,0);
						$pdf->SetFont('', '', '10');
						$pdf->Ln(2);
					}
				}
				$home_addr = trim($ord_home_house . ' ' . $ord_home_street . ' ' . $ord_home_unit);
				$pdf->Cell($w0, 12, "", 0, 0);
				$pdf->Cell($w1, 12, $home_addr, 0, 0);
				$pdf->Cell($w2, 12, $ord_number, 0, 0);
				$pdf->Cell($w3, 12, $ord_report_type, 0, 0);
				$pdf->Cell($w4, 12, $ord_payment_method, 0, 0);
				$pdf->Cell($w5, 12, date('m-d-Y', strtotime($ord_entered_time)), 0, 0);
				$pdf->Cell($w6, 12, date('m-d-Y', strtotime($ord_cancelled_time)), 0, 0);
				if (strtotime($ord_billed_time) < strtotime($thru . " 00:00:00")) {
					$txt = "Y";
				} else {
					$txt = "N";
				}
//				echo 'Billed: ' . $ord_billed_time . ' Begin: ' . $begn . '<br>';

				$pdf->Cell($w7, 12, $txt, 0, 0, "C");
//				$pdf->Cell($w7, 12, "", 0, 0, "R");
				$pdf->Cell($w8, 12, number_format($ord_net_amount, 2), 0, 1, "R");

				$totlCount++;
				$totlTotal = $totlTotal + $ord_fee_total;
				$totlNet = $totlNet + $ord_net_amount;
			}
			mysqli_free_result($qry);

			// Print totals
			$_SESSION['rpt_ca'] = '';
//			$pdf->Cell(0, 12, $pdf->GetY(),0,1);
			if ($pdf->GetY() > 540) $pdf->AddPage();

			$y = $pdf->GetY();
			$pdf->Line(15, $y + 2, 747, $y + 2);
			$pdf->Ln(10);
			$wid = $w0 + $w1 + $w2 + $w3 + $w4 + $w5 + $w6;
			$pdf->SetFont('', 'B', '');
			$pdf->Cell($wid, 12, number_format($totlCount) . ' Total Cancelled Orders', 0, 0);
			$pdf->Cell($w7, 12, '', 0, 0, "R");
			$pdf->Cell($w8, 12, number_format($totlNet, 2), 0, 1, "R");
			$pdf->SetFont('', '', '');
		}

		// Get the data for the pending orders.
		$_SESSION['rpt_section'] = $stateheader . "Orders Pending at End of Period";
		$_SESSION['rpt_headings'] = "Y";
		$pdf->AddPage();
		$ca = '';
		$_SESSION['rpt_ca'] = '';
		$totlCount = 0;
		$totlTotal = 0;
		$totlNet  = 0;

		$sql = "SELECT ord_status, cam_name, ca_name, ca_state, "
			.	"ord_id, ord_number, ord_cam, ord_ca, ord_payment_method, "
			.	"ord_discounted, ord_home_house, ord_home_street, ord_home_unit, "
			.	"ord_entered_time, ord_fee_total, ord_net_amount, "
			.	'IF(ord_update_for IS NOT NULL AND ord_update_for > "",'
			.	' IF (LEFT(ord_report_type, 2) = "Up", ord_report_type, CONCAT("Updated ", ord_report_type)),'
			.	' ord_report_type) AS ord_report_type '
			.	"FROM orders "
			.	"INNER JOIN cam ON ord_cam = cam.cam_id "
			.	"INNER JOIN ca1 ON ord_ca = ca1.ca_id "
			.	"WHERE ord_cam = " . $_SESSION['rpt_cam']
			.	' AND ca_state = "' . $stateabbr . '"'
			.	" AND ord_billed_time IS NULL"
			.	" AND (ord_cancelled_time IS NULL OR ord_cancelled_time >= '" . $beforeDate . " 00:00:00')"
			.	" AND (ord_delivered_time IS NULL OR ord_delivered_time >= '" . $beforeDate . " 00:00:00')"
			.	$sort;

		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			$err = "Failed retrieving pending orders:<br>" . mysqli_error($conn) . "<br>SQL: " . $sql;
			return 'error';

		} elseif (mysqli_num_rows($qry) == 0) {
			// Display message about no cancelled orders.
			$pdf->Ln(30);
			$pdf->SetFont('', "I", '');
			$pdf->Cell(0, 18,
				"(There are no orders entered before the closing date that are still pending.)", 0, 1, "C");
			$pdf->SetFont('', '', '');
			mysqli_free_result($qry);

		} else {
			while($row = mysqli_fetch_assoc($qry)) {
				//print each row, breaking for changed assn.
				$row = ReadPrep($row);
				extract($row);
				$cam_name = HTMLPrep($cam_name);
				$ca_name = HTMLPrep($ca_name);
				if ($ca_name != $ca) {
					$ca = $ca_name;
					$_SESSION['rpt_ca'] = $ca_name;

					if ($pdf->GetY() > 525) {
						$pdf->AddPage();
					} else {
						$pdf->Ln(5);
						$pdf->SetFont('', 'I', '10');
						$pdf->SetTextColor(0,0,0);
						$pdf->Cell(0, 12, $ca_name, 0, 1);
						$pdf->SetTextColor(0,0,0);
						$pdf->SetFont('', '', '10');
						$pdf->Ln(2);
					}
				}

				$home_addr = trim($ord_home_house . ' ' . $ord_home_street . ' ' . $ord_home_unit);
				$pdf->Cell($w0, 12, "", 0, 0);
				$pdf->Cell($w1, 12, $home_addr, 0, 0);
				$pdf->Cell($w2, 12, $ord_number, 0, 0);
				$pdf->Cell($w3, 12, $ord_report_type, 0, 0);
				$pdf->Cell($w4, 12, $ord_payment_method, 0, 0);
				$pdf->Cell($w5, 12, date('m-d-Y', strtotime($ord_entered_time)), 0, 0);
				$pdf->Cell($w6, 12, $ord_status, 0, 0);
				$pdf->Cell($w7, 12, number_format($ord_fee_total, 2), 0, 0, "R");
				$pdf->Cell($w8, 12, number_format($ord_net_amount, 2), 0, 1, "R");

				$totlCount++;
				$totlTotal = $totlTotal + $ord_fee_total;
				$totlNet = $totlNet + $ord_net_amount;
			} // end of detail while

			mysqli_free_result($qry);
			// Print totals
			$_SESSION['rpt_ca'] = '';
			if ($pdf->GetY() > 540) $pdf->AddPage();
			$y = $pdf->GetY();
			$pdf->Line(15, $y + 2, 745, $y + 2);
			$pdf->Ln(10);
			$wid = $w0 + $w1 + $w2 + $w3 + $w4 + $w5 + $w6;
			$pdf->SetFont('', 'B', '');
			$pdf->Cell($wid, 12, number_format($totlCount) . ' Total Pending Orders', 0, 0);
			$pdf->Cell($w7, 12, number_format($totlTotal, 2), 0, 0, "R");
			$pdf->Cell($w8, 12, number_format($totlNet, 2), 0, 1, "R");
			$pdf->SetFont('', '', '');
		} // end of good query and more than 0 orders
	} // end of state loop

	// Create Revenue by Product Chart
	$_SESSION['rpt_section'] = "Report Counts & Revenue";
	$_SESSION['rpt_headings'] = "N";
	$pdf->AddPage();
	$pdf->Ln(20);

	$sql = "SELECT ord_report_type AS 'Report', COUNT(*) AS 'Number', SUM(ord_net_amount) AS 'Revenue' "
		.	"FROM orders "
		.	"WHERE ord_cam = " . $_SESSION['rpt_cam']
		.	" AND DATE(ord_billed_time) = '" . $thru . "'"
		.	' AND (ord_status = "Delivered" OR ord_status = "Refund Due") '
		.	'GROUP BY ord_report_type';
	$qry = mysqli_query($conn, $sql);
	if (!$qry) {
		$err = "Failed retrieving report counts and revenue:<br>" . mysqli_error($conn) . "<br>SQL: " . $sql;
		return 'error';

	} elseif (mysqli_num_rows($qry) == 0) {
		// Display message about no cancelled orders.
		$pdf->Ln(30);
		$pdf->SetFont('', "I", '');
		$pdf->Cell(0, 18,
			"(There are no orders to summarize for the reporting period.)", 0, 1, "C");
		$pdf->SetFont('', '', '');
		mysqli_free_result($qry);

	} else {
		$pdf->SetFont('', "B", '');
		$pdf->SetTextColor(0,0,0);
		$pdf->Cell(20, 12, "", 0, 0, "L");
		$pdf->Cell(40, 12, "Report", "B", 0, "L");
		$pdf->Cell(75, 12, "Count", "B", 0, "R");
		$pdf->Cell(75, 12, "Revenue", "B", 1, "R");
		$pdf->SetFont('', "", '');
		$pdf->SetTextColor(0,0,0);


		$pdf->Ln(5);
		$rpts = 0;
		$rev = 0;
		while($row = mysqli_fetch_assoc($qry)) {
			//print each row, breaking for changed assn.
			extract($row);
			$rpts += $Number;
			$rev += $Revenue;
			$pdf->Cell(20, 10, "", 0, 0, "L");
			$pdf->Cell(40, 10, $Report, 0, 0, "L");
			$pdf->Cell(75, 10, number_format($Number, 0), 0, 0, "R");
			$pdf->Cell(75, 10, number_format($Revenue, 2), 0, 1, "R");
		}
		$pdf->Ln(5);
		$pdf->SetFont('', "B", '');
		$pdf->Cell(20, 20, "", 0, 0, "L");
		$pdf->Cell(40, 20, "Totals", "T", 0, "L");
		$pdf->Cell(75, 20, number_format($rpts, 0), "T", 0, "R");
		$pdf->Cell(75, 20, "$" . number_format($rev, 2), "T", 1, "R");

		$pdf->SetFont('', "", '');
	}

	return 'success';

}  // end of invoices function


/* BEGIN REGULAR PAGE LOGIC */

// Initialize
// Dates in session vars are strings formatted 'yyyy-mm-dd'

$err = '';
$action = $_SESSION['rpt_action'];
$begn	= $_SESSION['rpt_begn'];
$thru	= $_SESSION['rpt_thru'];
$bfor	= $_SESSION['rpt_bfor'];	// this is "endDate"
$cam	= $_SESSION['rpt_cam'];
$rpt	= $_SESSION['rpt_rpt'];

$_SESSION['rpt_time'] = date('M j, Y h:i', time());
$_SESSION['rpt_section'] = '';
$_SESSION['rpt_headings'] = 'N';
$_SESSION['rpt_ca'] = '';
$_SESSION['rpt_cam_code'] = '';
$_SESSION['rpt_cam_name'] = '';

//echo 'CAM = ' . $cam;

$pdf = new PDF("L", "pt", "Letter");
$pdf->SetMargins(10,10,10);
$pdf->SetAutoPageBreak(true, 35);
$pdf->AliasNbPages();

$conn 	= ConnectDB();
$action = Invoices();

mysqli_close($conn);

if ($action == 'error') {
	$pdf->Ln(10);
	$pdf->SetTextColor(0,0,0);
	$pdf->SetFont('Times', 'B', 10);
	$pdf->MultiCell(0, 12, $err, 0);
}

// Set path for output.
$path = $siteroot . "/billing";

if (!is_dir($path)) {
	if (!mkdir($path, 0777, true)) {	// NOTE: MODE DOES NOT WORK FOR WINDOWS.
		$err = "Could not create billing report directory: '" . $path . "'.";
		return 'error';
	}
}

$path .= $_SESSION['rpt_cam_code'] . " Statement - " . $thru;

$pdf->Output();

// Load results
$_SESSION['rpt_err'] 	= $err;
$_SESSION['rpt_action'] = $action;

session_write_close();

/*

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
<meta http-equiv="Cache-control" content="no-cache">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">

<title>Billing Generator</title>

FIX NEXT LINE IF COMMENTS ARE REMOVED - ADD BACK END OF PHP
<link rel="stylesheet" href="adi.css?random=<?php echo rand();" type="text/css">

</head>
<body>
<div class="container">
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

<script type="text/javascript">
	window.close();
</script>
</html> */
?>
